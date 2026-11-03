<?php
/**
  * @author: rizal@terakorp.com
  * @last modified: 2009-01-07 12:59:48 PM
**/  

class farmasi_setup extends modules
{
  var $tpl = '';

  function farmasi_setup(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("farmasi_setup: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("farmasi_setup: no submenu '$submenu' function");
    return $this;
  }/*}}}*/

  function sub_controller($base)/*{{{*/
  {
    $submenu = $this->get_var('cmd');
    //echo( "HERE submenu=$submenu <br>\r\n");
    if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else return;
  }/*}}}*/

  function sub_setup_coa ($base)/*{{{*/
  {
  	$cari = $this->get_var('cari');	
  	$search = $this->get_var('search');
  	$is_log = $this->get_var('is_log');
	$mod=$this->get_var('mod');
	#$base->db->debug = true;
	$xls = $this->get_var('xls');
    $tpl = $base->_get_tpl('farmasi_setup_coa.html');
		if($xls == 'yes'){
			header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=farmasi_setup_coa.xls');
      $tpl = $base->_get_tpl('farmasi_setup_coa_xls.html');
		}
	$tpl->defineDynamicBlock('row');

	$header_excel = $this->temp_kop_excel($base);
        $tpl->assign(array(
	  	'header_excel' => $header_excel,
        ));

	$sql_log = "SELECT 'Logistik' as name , 1 as id UNION ALL SELECT 'Farmasi' as name , 2 as id ORDER BY id ASC";
	$rs_log = $base->dbQuery($sql_log);
	$cb_log = $rs_log->getMenu2('is_log',$is_log,true,0,false,'class="textbox"');

	$tpl->assign(array(
		'KATEGORI'			=>$base->getLang('KATEGORI'),						   
		'COA_ID_INVENTORY'	=> $base->getLang('COA ID INVENTORY'),
		'COA_ID_INPATIENT'	=> $base->getLang('COA ID INPATIENT'),
		'COA_ID_OUTPATIENT'	=> $base->getLang('COA ID OUTPATIENT'),
		'COA_ID_UNBILL'		=> $base->getLang('COA ID UNBILL'),
		'COA_ID_COGS'		=> $base->getLang('COA ID COGS'),
		'COA_ID_COGS_INPATIENT'		=> $base->getLang('COA ID COGS INPATIENT'),
		'COA_ID_ADJUSTMENT'	=> $base->getLang('COA ID ADJUSTMENT MEDIS'),
		'COA_ID_ADJUSTMENT_NON_MEDIS'	=> $base->getLang('COA ID ADJUSTMENT NON MEDIS'),
		'IS_COST_CENTER'	=> $base->getLang('IS COST CENTER'),
        'IS_COSIGNE'	    => $base->getLang('IS CONSIGNEE'),
		'IS_FIXED_ASSET'	    => $base->getLang('IS FIXED ASSET'),
		'Chart of Account'	=> $base->getLang('Chart of Account'),
		'Nama'	=> $base->getLang('Nama'),
		'KEYVALUE'			=> $this->get_var('search'),
		'FUNGSI'			=> $base->getLang('FUNGSI'),
		'CARI'				=> $base->getLang('CARI'),
		'TAMBAH'			=> $base->getLang('Tambah Kategori'),
		'MOD'				=> $mod,
		'CB_LOG'			=> $cb_log,
		'vis_log'			=> ($is_log == 't') ? 'checked="checked"' : '',
		'is_log'			=> $is_log,
		'FORMACT'			=> $_SERVER['PHP_SELF']."?mod=farmasi_setup&cmd=setup_coa"
	));
	
	
	
	if ($cari == "CARI" && !empty($search)) 
	{
		$kondisi  = "AND lower(mst_kel_brg.kel_brg) LIKE '%".strtolower($search)."%'";
		///$kondisi .= "OR lower(mst_kel_brg.kel_brg) LIKE '".strtoupper($search)."%' ";
	}

	if($is_log != ''){
		if($is_log == 1){
			$addlog = " AND mst_kel_brg.is_log IS TRUE"; 
		}else{
			$addlog = " AND mst_kel_brg.is_log IS NOT TRUE";	
		}
	}else{
		$addlog = "";
	}
	
	$sql = "SELECT 
				mst_kel_brg.kel_brg,mst_kel_brg.is_log,mst_kel_brg.karakter_kode_brg,
				mst_kel_brg.is_cost_center, 
				a.coacode as inventory, a.coaname as ninventory,
				b.coacode as inpatient, b.coaname as ninpatient,
				c.coacode as outpatient, c.coaname as noutpatient,
	--			d.coacode as unbill, d.coaname as nunbill,
				d.coacode as cogs_inpatient, d.coaname as ncogs_inpatient,
				e.coacode as cogs, e.coaname as ncogs,
				f.coacode as adjustment, f.coaname as nadjustment,
				l.coacode as adjustment_non_medis, l.coaname as nadjustment_non_medis,
                g.coacode as coa_ap_konsinyasi, g.coaname as ncoa_ap_konsinyasi,
                h.coacode as coa_cogs_inpatient, h.coaname as ncoa_cogs_inpatient_konsinyasi,
                i.coacode as coa_cogs_outpatient, i.coaname as ncoa_cogs_inpatient_konsinyasi,
                is_consignee,is_fixed_asset
				, j.coacode AS ciu, j.coaname AS nciu
				, k.coacode AS ciu_non_medis, k.coaname AS nciu_non_medis
			FROM mst_kel_brg
			LEFT JOIN gl_coa a								
				ON mst_kel_brg.coa_inv = a.coaid 
            LEFT JOIN gl_coa b								
				ON mst_kel_brg.coa_sales_inpatient = b.coaid
            LEFT JOIN gl_coa c								
				ON mst_kel_brg.coa_sales_outpatient = c.coaid 
            LEFT JOIN gl_coa d								
				ON mst_kel_brg.coa_cogs_inpatient = d.coaid    
				--ON mst_kel_brg.coa_unbill = d.coaid    
            LEFT JOIN gl_coa e								
				ON mst_kel_brg.coa_cogs = e.coaid
			LEFT JOIN gl_coa f								
				ON mst_kel_brg.coa_adjustment = f.coaid
            LEFT JOIN gl_coa g								
				ON mst_kel_brg.coa_cogs_ap_konsinyasi = g.coaid
            LEFT JOIN gl_coa h								
				ON mst_kel_brg.coa_cogs_inpatient_konsinyasi = h.coaid
            LEFT JOIN gl_coa i								
				ON mst_kel_brg.coa_cogs_outpatient_konsinyasi = i.coaid
						LEFT JOIN gl_coa j
				ON mst_kel_brg.coa_ciu = j.coaid
						LEFT JOIN gl_coa k
				ON mst_kel_brg.coa_ciu_non_medis = k.coaid
						LEFT JOIN gl_coa l
				ON mst_kel_brg.coa_adjustment_non_medis = l.coaid
			WHERE 1=1
			".$kondisi."
			".$addlog."
			--ORDER BY mst_kel_brg.coa_cogs,a.coacode
			ORDER BY mst_kel_brg.is_log,mst_kel_brg.kel_brg
	";	
	//echo "<pre>$sql</pre>"; 
	if (!empty($this->P))
	{
		$arr = $this->P ;
		foreach ($arr as $k => $v)
		{
			if( $k != 'row' && $k != 'mod') $add_link .= "&".$k."=".$v;
		} 
	}		
	
	if (!empty($this->Q))
	{
		$arr = $this->Q;
		foreach ($arr as $k => $v)
		{
			if( $k != 'row' && $k != 'mod') $add_link .= "&".$k."=".$v;
		} 
	}	
	
	$link .= $add_link;
	global $QUERY_STRING;
	$QUERY_STRING = $link; 
	
	$p = new TeraNavbar($base,'row');
	$maxnum = 30;
	if($xls == 'yes'){
		$rs = $base->dbQuery($sql);
	}else{
		$rs = $p->Execute($sql,$maxnum,$maxnum);
	}
	
	$l = "";
	$links = $p->getlinks("all", "on");
	
	for ($y = 0; $y < count($links); $y++)
	{
		$l .= $links[$y] . "&nbsp;&nbsp;";
	}
	$tpl->assign('PREVNEXT',$l);
	
	$no = 1 * $arr['row'] * 30;
	if($rs->EOF) $tpl->assign('row','<tr><td colspan="13">Data tidak ditemukan</td></tr>');
	//$det = 0;
	while(!$rs->EOF)
	{			
		$no++;
		$det++;
		$fungsi  = "<input name=\"edit\" type=\"image\" src=\"images/icns/edit.gif\" alt=\"EDIT\" />";
		
		$tpl->assignDynamic('row',array(
			'FORMEDIT'		=> $_SERVER['PHP_SELF']."?mod=".$mod."&cmd=setup_coa_edit",
			'VNO'			=> $no,			
			'VKATEGORI'		=> ($xls == 'yes') ? $rs->fields['kel_brg'] : "<a href='".$_SERVER['PHP_SELF']."?mod=".$mod."&cmd=setup_coa_edit&nkategori={$rs->fields['kel_brg']}' alt='Edit'>".$rs->fields['kel_brg']."</a> ",
			'CIDINVENTORY'	=> $rs->fields['inventory'] ? $rs->fields['inventory']." :: ".$rs->fields['ninventory'] : "",
			'CIDINPATIENT'	=> $rs->fields['inpatient'] ? $rs->fields['inpatient']." :: ".$rs->fields['ninpatient'] : "",
			'CIDOUTPATIENT'	=> $rs->fields['outpatient'] ? $rs->fields['outpatient']." :: ".$rs->fields['noutpatient'] : "",
			'CIDUNBILL'		=> $rs->fields['unbill'] ? $rs->fields['unbill']." :: ".$rs->fields['nunbill'] : "",
			'CIDCOGS'		=> $rs->fields['cogs'] ? $rs->fields['cogs']." :: ".$rs->fields['ncogs'] : "",
			'CIDCOGS_INPATIENT'		=> $rs->fields['cogs_inpatient'] ? $rs->fields['cogs_inpatient']." :: ".$rs->fields['ncogs_inpatient'] : "",
			'CIDADJUSTMENT'	=> $rs->fields['adjustment'] ? $rs->fields['adjustment']." :: ".$rs->fields['nadjustment'] : "",
			'CIDADJUSTMENT_NON_MEDIS'	=> $rs->fields['adjustment_non_medis'] ? $rs->fields['adjustment_non_medis']." :: ".$rs->fields['nadjustment_non_medis'] : "",
			'ISCENTER'		=> $rs->fields['is_cost_center'],
            'COA_AP_KONSINYASI' => ($rs->fields['coa_ap_konsinyasi']!='')?$rs->fields['coa_ap_konsinyasi'].' :: '.$rs->fields['ncoa_ap_konsinyasi']:'',
            'COA_COGS_INPATIENT_KONSINYASI' => ($rs->fields['coa_cogs_inpatient']!='')?$rs->fields['coa_cogs_inpatient'].' :: '.$rs->fields['ncoa_cogs_inpatient_konsinyasi']:'',
            'COA_COGS_OUTPATIENT_KONSINYASI' => ($rs->fields['coa_cogs_outpatient']!='')?$rs->fields['coa_cogs_outpatient'].' :: '.$rs->fields['ncoa_cogs_outpatient_konsinyasi']:'',
            'ISCOSIGNE'		=> $rs->fields['is_consignee'],
			'ISFIXED'		=> $rs->fields['is_fixed_asset'],
			'VKARAKTER'		=> $rs->fields['karakter_kode_brg'],
			'VFUNGSI'		=> $fungsi,
			'VBG'			=> ($rs->fields['is_log'] != 't') ? '#BBDEFB' : '#F8BBD0',
			'CIDCIU'	=> $rs->fields['ciu'] ? $rs->fields['ciu']." :: ".$rs->fields['nciu'] : "",
			'CIDCIU_NON_MEDIS'	=> $rs->fields['ciu_non_medis'] ? $rs->fields['ciu_non_medis']." :: ".$rs->fields['nciu_non_medis'] : "",
		));
		$tpl->parseConcatDynamic('row');
		$rs->movenext();
	}

    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_setup_coa_edit ($base)/*{{{*/
  {
  		// if ($this->S['userdata']->pid == 1) $base->db->debug=true;
    	$tpl = $base->_get_tpl('farmasi_setup_coa_edit.html');
		$mod=$this->get_var('mod');
		//$tpl->defineDynamicBlock('row');
		
        if ($this->get_var('nkategori'))
        {
    		$sql = "SELECT 
    					mst_kel_brg.kel_brg,mst_kel_brg.karakter_kode_brg,
    					mst_kel_brg.is_cost_center,
    					mst_kel_brg.is_consignee,
                        mst_kel_brg.is_service,
    					a.coacode as inventory, a.coaname as ninventory, a.coaid as idinventory,
    					b.coacode as inpatient, b.coaname as ninpatient, b.coaid as idinpatient,
    					c.coacode as outpatient, c.coaname as noutpatient,  c.coaid as idoutpatient,
    					d.coacode as unbill, d.coaname as nunbill, d.coaid as idcogsinpatient,
    					e.coacode as cogs, e.coaname as ncogs, e.coaid as idcogs,
    					f.coacode as adjustment, f.coaname as nadjustment,  f.coaid as idadjustment,
    					l.coacode as adjustment_non_medis, l.coaname as nadjustment_non_medis,  l.coaid as idadjustment_non_medis,
                        g.coacode as coa_ap_konsinyasi, g.coaname as ncoa_ap_konsinyasi, g.coaid as id_ap_konsinyasi,
                        h.coacode as coa_cogs_inpatient, h.coaname as ncoa_cogs_inpatient_konsinyasi, h.coaid as idcogs_inpatient_konsinyasi,
                        i.coacode as coa_cogs_outpatient, i.coaname as ncoa_cogs_inpatient_konsinyasi, i.coaid as idcogs_outpatient_konsinyasi,
						is_freeze,is_fixed_asset, is_log,  j.coaid as iciu, k.coaid as iciu_non_medis
    				FROM mst_kel_brg
    				LEFT JOIN gl_coa a								
    					ON mst_kel_brg.coa_inv = a.coaid 
    				LEFT JOIN gl_coa b								
    					ON mst_kel_brg.coa_sales_inpatient = b.coaid
    				LEFT JOIN gl_coa c								
    					ON mst_kel_brg.coa_sales_outpatient = c.coaid 
    				LEFT JOIN gl_coa d								
    					ON mst_kel_brg.coa_cogs_inpatient = d.coaid    
    				LEFT JOIN gl_coa e								
    					ON mst_kel_brg.coa_cogs = e.coaid
    				LEFT JOIN gl_coa f								
    					ON mst_kel_brg.coa_adjustment = f.coaid
                    LEFT JOIN gl_coa g								
        				ON mst_kel_brg.coa_cogs_ap_konsinyasi = g.coaid
                    LEFT JOIN gl_coa h								
        				ON mst_kel_brg.coa_cogs_inpatient_konsinyasi = h.coaid
                    LEFT JOIN gl_coa i								
        				ON mst_kel_brg.coa_cogs_outpatient_konsinyasi = i.coaid
        			LEFT JOIN gl_coa j
        				ON mst_kel_brg.coa_ciu = j.coaid
        			LEFT JOIN gl_coa k
        				ON mst_kel_brg.coa_ciu_non_medis = k.coaid
							LEFT JOIN gl_coa l
								ON mst_kel_brg.coa_adjustment_non_medis = l.coaid
    				WHERE mst_kel_brg.kel_brg='".$this->get_var('nkategori')."'
    				ORDER BY kel_brg			
    		";
    		$rs = $base->dbquery($sql);                  
		}
		
        /** cek barang **/  
        $cek_coa[1] = "c.coa_inv";              $pesan[1] = "CEK_INVENTORY";
        $cek_coa[2] = "c.coa_sales_inpatient";  $pesan[2] = "CEK_INPATIENT";
        $cek_coa[3] = "c.coa_sales_outpatient"; $pesan[3] = "CEK_OUTPATIENT";
        //$cek_coa[4] = "c.coa_unbill";         $pesan[4] = "CEK_UNBILL";
        $cek_coa[4] = "c.coa_cogs_inpatient";   $pesan[4] = "CEK_COGS_INPATIENT";
        $cek_coa[5] = "c.coa_cogs";             $pesan[5] = "CEK_COGS";
        $cek_coa[6] = "c.coa_adjustment";       $pesan[6] = "CEK_ADJ";
        $cek_coa[7] = "c.coa_ciu";       		$pesan[7] = "CEK_CIU_MEDIS";
        $cek_coa[10] = "c.coa_ciu_non_medis";       		$pesan[10] = "CEK_CIU_NON_MEDIS";
        $cek_coa[11] = "c.coa_adjustment_non_medis"; $pesan[11] = "CEK_ADJ_NON_MEDIS";
        
        for ($i=1; $i<=11; $i++)  
        {
						if (!$cek_coa[$i]) continue;
            if($i==2 OR $i==3)
            {
                $sql_cek = "SELECT a.kode_brg AS gltdid FROM transaksi_d a
                            INNER JOIN mst_barang b ON(a.kode_brg=b.kode_brg AND b.kel_brg='".$this->get_var('nkategori')."')
                            LIMIT 1";
            }
            else if ($cek_coa[$i] != '')
            {
                $sql_cek = "SELECT a.gltdid 
                            FROM gl_transdetail a, mst_barang b, mst_kel_brg c
                            WHERE 
                                a.kode_brg=b.kode_brg 
                                AND b.kel_brg=c.kel_brg 
                                AND a.coaid=".$cek_coa[$i]."
                                AND c.kel_brg='".$this->get_var('nkategori')."' 
                            LIMIT 1";
            }
            
            $result_cek = $base->dbquery($sql_cek);
            
            if ($result_cek->fields['gltdid'])
            {
                $disabled[$i] = "style='pointer-events:none'";
                $tpl->assign($pesan[$i],"Sudah ada data");
            }
            else
            {
                $tpl->assign($pesan[$i],"");
            }
        }
        /** end cek **/
        
                
        $sql_comb_inventory =  "SELECT COALESCE(coacode || ' :: ' || coaname), coaid
								FROM gl_coa
								WHERE (coacode LIKE '1%' OR coacode LIKE '2%' OR coacode LIKE '5%') AND allow_post=TRUE AND is_del = 'f'
								ORDER BY coacode ";
                                
		$comb_inventory=$base->dbQuery($sql_comb_inventory);
        
        $sql_comb_inventory_con =  "SELECT COALESCE(coacode || ' :: ' || coaname), coaid
								FROM gl_coa
								WHERE (coacode LIKE '1%' OR coacode LIKE '2%') AND allow_post=TRUE AND is_del = 'f'
								ORDER BY coacode ";
                                
		$comb_inventory_con=$base->dbQuery($sql_comb_inventory_con);
        
        if ($disabled[1])
        {  
		    $comb_inventory=$comb_inventory->getMenu2('null',$rs->fields['idinventory'],true,0,true,'class="textbox" id="coaid_inventory"'.$disabled[1]);
            $comb_inventory.="<input type='hidden' name='inventory' value='{$rs->fields['idinventory']}' id='coaid_inventory' />";
            
            $comb_inventory_con=$comb_inventory_con->getMenu2('null',$rs->fields['idinventory'],true,0,true,'class="textbox" '.$disabled[1]);
            $comb_inventory_con.="<input type='hidden' name='inventory_con' value='{$rs->fields['idinventory']}' />";
		}
        else
        {
            $comb_inventory=$comb_inventory->getMenu2('inventory',$rs->fields['idinventory'],true,0,true,'class="textbox"  id="coaid_inventory"'.$disabled[1]);
            $comb_inventory_con=$comb_inventory_con->getMenu2('inventory_con',$rs->fields['idinventory'],true,0,true,'class="textbox" '.$disabled[1]);
        }
        
		$sql_comb_inpatient =  "SELECT coalesce(coacode || ' :: ' || coaname), coaid 
								FROM gl_coa
								WHERE coacode LIKE '4%' AND allow_post=TRUE AND is_del = 'f'
								ORDER BY coacode ";
		$comb_inpatient = $base->dbQuery($sql_comb_inpatient);
        
        if ($disabled[2])
        { 
		  $comb_inpatient = $comb_inpatient->getMenu2('null',$rs->fields['idinpatient'],true,0,true,'class="textbox"  id="coaid_inpatient"'.$disabled[2]);
          $comb_inpatient.= "<input type='hidden' name='inpatient' value='{$rs->fields['idinpatient']}' id='coaid_inpatient' />";
		}
        else
        {
          $comb_inpatient = $comb_inpatient->getMenu2('inpatient',$rs->fields['idinpatient'],true,0,true,'class="textbox"  id="coaid_inpatient"'.$disabled[2]);
        }
        
		$sql_comb_outpatient = "SELECT coalesce(coacode || ' :: ' || coaname),coaid 
								FROM gl_coa
								WHERE coacode LIKE '4%' AND allow_post=TRUE AND is_del = 'f'
								ORDER BY coacode ";
		$comb_outpatient = $base->dbQuery($sql_comb_outpatient); 
        
        if ($disabled[3])
        { 
		  $comb_outpatient = $comb_outpatient->getMenu2('null',$rs->fields['idoutpatient'],true,0,true,'class="textbox"  id="coaid_outpatient"'.$disabled[3]);
          $comb_outpatient.= "<input type='hidden' name='outpatient' value='{$rs->fields['idoutpatient']}' id='coaid_outpatient' />";
		}
        else
        {
          $comb_outpatient = $comb_outpatient->getMenu2('outpatient',$rs->fields['idoutpatient'],true,0,true,'class="textbox" id="coaid_outpatient"'.$disabled[3]);
        }
		
		
		/*$sql_comb_unbill = "SELECT coalesce(coacode || ' :: ' || coaname),coaid
							FROM gl_coa
							WHERE coacode LIKE '2%'
							ORDER BY coacode ";
		$comb_unbill = $base->dbQuery($sql_comb_unbill);
        if ($disabled[4])
        { 
		  $comb_unbill = $comb_unbill->getMenu2('null',$rs->fields['idunbill'],true,0,true,'class="textbox" '.$disabled[4]);
          $comb_unbill.= "<input type='hidden' name='unbill' value='{$rs->fields['idunbill']}' />";
		}
        else
        {
          $comb_unbill = $comb_unbill->getMenu2('unbill',$rs->fields['idunbill'],true,0,true,'class="textbox" '.$disabled[4]);
        }*/
		
		$sql_comb_cogs_inpatient = "SELECT coalesce(coacode || ' :: ' || coaname),coaid
							FROM gl_coa
							WHERE (coacode >= '50000'  OR coacode LIKE '6%' OR  coacode LIKE '7%' OR coacode LIKE '8%' OR coacode='211120') AND allow_post=TRUE AND is_del = 'f'
							ORDER BY coacode ";
		$comb_cogs_inpatient = $base->dbQuery($sql_comb_cogs_inpatient);
        if ($disabled[4])
        { 
		  $comb_cogs_inpatient = $comb_cogs_inpatient->getMenu2('null',$rs->fields['idcogsinpatient'],true,0,true,'class="textbox" id="coaid_cogs_inpatient"'.$disabled[4]);
          $comb_cogs_inpatient.= "<input type='hidden' name='coa_cogs_inpatient' value='{$rs->fields['idcogsinpatient']}' id='coaid_cogs_inpatient' />";
		}
        else
        {
          $comb_cogs_inpatient = $comb_cogs_inpatient->getMenu2('coa_cogs_inpatient',$rs->fields['idcogsinpatient'],true,0,true,'class="textbox" id="coaid_cogs_inpatient"'.$disabled[4]);
        }		
		
		$sql_comb_cogs = "SELECT coalesce(coacode || ' :: ' || coaname),coaid
						  FROM gl_coa
						  WHERE (coacode >= '50000'  OR coacode LIKE '6%' OR  coacode LIKE '7%' OR coacode LIKE '8%' OR coacode='211120') AND allow_post=TRUE AND is_del = 'f'
						  ORDER BY coacode ";
		$comb_cogs = $base->dbQuery($sql_comb_cogs);
        if ($disabled[5])
        { 
		  $comb_cogs = $comb_cogs->getMenu2('null',$rs->fields['idcogs'],true,0,true,'class="textbox" id="coaid_cogs_outpatient"'.$disabled[5]);
          $comb_cogs.= "<input type='hidden' name='cogs' value='{$rs->fields['idcogs']}' id='coaid_cogs_outpatient' />";
		}
        else
        {
          $comb_cogs = $comb_cogs->getMenu2('cogs',$rs->fields['idcogs'],true,0,true,'class="textbox" id="coaid_cogs_outpatient"'.$disabled[5]);
        } 
		
		
		$sql_comb_adjustment = "SELECT coalesce(coacode || ' :: ' || coaname),coaid
								FROM gl_coa
								WHERE coacode >= '50000' AND allow_post=TRUE AND is_del = 'f'
								ORDER BY coacode ";
		$comb_adjustment = $base->dbQuery($sql_comb_adjustment); 
				$comb_adjustment_non_medis = $comb_adjustment;
        if ($disabled[6])
        { 
		  $comb_adjustment = $comb_adjustment->getMenu2('null',$rs->fields['idadjustment'],true,0,true,'class="textbox" id="coaid_adjustment"'.$disabled[6]);
          $comb_adjustment.= "<input type='hidden' name='adjustment' value='{$rs->fields['idadjustment']}' id='coaid_adjustment' />";
		}
        else
        {
          $comb_adjustment = $comb_adjustment->getMenu2('adjustment',$rs->fields['idadjustment'],true,0,true,'class="textbox" id="coaid_adjustment"'.$disabled[6]);
        } 						

				$comb_adjustment_non_medis->moveFirst();
				if ($disabled[11])
				{ 
					$comb_adjustment_non_medis = $comb_adjustment_non_medis->getMenu2('null',$rs->fields['idadjustment_non_medis'],true,0,true,'class="textbox" id="coaid_adjustment_non_medis"'.$disabled[11]);
					$comb_adjustment_non_medis .= "<input type='hidden' name='adjustment_non_medis' value='{$rs->fields['idadjustment_non_medis']}' id='coaid_adjustment_non_medis' />";
				}
				else
				{
					$comb_adjustment_non_medis = $comb_adjustment_non_medis->getMenu2('adjustment_non_medis',$rs->fields['idadjustment_non_medis'],true,0,true,'class="textbox" id="coaid_adjustment_non_medis"'.$disabled[11]);
				} 						
	    
        $sql_ap_konsinyasi = "SELECT coalesce(coacode || ' :: ' || coaname),coaid
								FROM gl_coa
								WHERE coacode >= '50000' AND allow_post=TRUE AND is_del = 'f'
								ORDER BY coacode ";
		$comb_ap_konsinyasi = $base->dbQuery($sql_ap_konsinyasi); 
        if ($disabled[7])
        { 
		  $comb_ap_konsinyasi = $comb_ap_konsinyasi->getMenu2('null',$rs->fields['id_ap_konsinyasi'],true,0,true,'class="textbox" '.$disabled[7]);
          $comb_ap_konsinyasi.= "<input type='hidden' name='ap_konsinyasi' value='{$rs->fields['id_ap_konsinyasi']}' />";
		}
        else
        {
          $comb_ap_konsinyasi = $comb_ap_konsinyasi->getMenu2('ap_konsinyasi',$rs->fields['id_ap_konsinyasi'],true,0,true,'class="textbox" '.$disabled[7]);
        }
        
        $cogs_ip_konsinyasi = "SELECT coalesce(coacode || ' :: ' || coaname),coaid
								FROM gl_coa
								WHERE coacode >= '50000' AND allow_post=TRUE AND is_del = 'f'
								ORDER BY coacode ";
		$comb_cogs_ip_konsinyasi = $base->dbQuery($cogs_ip_konsinyasi); 
        if ($disabled[8])
        { 
		  $comb_cogs_ip_konsinyasi = $comb_cogs_ip_konsinyasi->getMenu2('null',$rs->fields['idcogs_inpatient_konsinyasi'],true,0,true,'class="textbox" '.$disabled[8]);
          $comb_cogs_ip_konsinyasi.= "<input type='hidden' name='cogs_ip_konsinyasi' value='{$rs->fields['idcogs_inpatient_konsinyasi']}' />";
		}
        else
        {
          $comb_cogs_ip_konsinyasi = $comb_cogs_ip_konsinyasi->getMenu2('cogs_ip_konsinyasi',$rs->fields['idcogs_inpatient_konsinyasi'],true,0,true,'class="textbox" '.$disabled[8]);
        }
        
        $cogs_op_konsinyasi = "SELECT coalesce(coacode || ' :: ' || coaname),coaid
								FROM gl_coa
								WHERE coacode >= '50000' AND allow_post=TRUE AND is_del = 'f'
								ORDER BY coacode ";
		$comb_cogs_op_konsinyasi = $base->dbQuery($cogs_op_konsinyasi); 
        if ($disabled[9])
        { 
		  $comb_cogs_op_konsinyasi = $comb_cogs_op_konsinyasi->getMenu2('null',$rs->fields['idcogs_outpatient_konsinyasi'],true,0,true,'class="textbox" '.$disabled[9]);
          $comb_cogs_op_konsinyasi.= "<input type='hidden' name='cogs_op_konsinyasi' value='{$rs->fields['idcogs_outpatient_konsinyasi']}' />";
		}
        else
        {
          $comb_cogs_op_konsinyasi = $comb_cogs_op_konsinyasi->getMenu2('cogs_op_konsinyasi',$rs->fields['idcogs_outpatient_konsinyasi'],true,0,true,'class="textbox" '.$disabled[9]);
        }

				$sql_comb_ciu = "SELECT coalesce(coacode || ' :: ' || coaname),coaid
					FROM gl_coa
					WHERE (coacode >= '50000' OR coacode IN('211120','211155')) AND allow_post=TRUE
					ORDER BY coacode ";
				$rs_ciu = $base->dbQuery($sql_comb_ciu); 

				if ($disabled[7])
				{ 
					$comb_ciu_medis = $rs_ciu->getMenu2('null',$rs->fields['iciu'],true,0,true,'class="textbox" '.$disabled[7]);
					$comb_ciu_medis.= "<input type='hidden' name='ciu' value='{$rs->fields['iciu']}' />";
				}
				else
				{
					$comb_ciu_medis = $rs_ciu->getMenu2('ciu_medis',$rs->fields['iciu'],true,0,true,'class="textbox" '.$disabled[7]);
				}

				$rs_ciu->moveFirst();
				if ($disabled[10])
				{ 
					$comb_ciu_non_medis = $rs_ciu->getMenu2('null',$rs->fields['iciu_non_medis'],true,0,true,'class="textbox" '.$disabled[10]);
					$comb_ciu_non_medis.= "<input type='hidden' name='ciu' value='{$rs->fields['iciu_non_medis']}' />";
				}
				else
				{
					$comb_ciu_non_medis = $rs_ciu->getMenu2('ciu_non_medis',$rs->fields['iciu_non_medis'],true,0,true,'class="textbox" '.$disabled[10]);
				}

		$iscost = $this->get_var("is_cost") ? "t" : "f";
		$iscosigne = $this->get_var("is_cosigne") ? "t" : "f";
		$isservice = $this->get_var("is_service") ? "t" : "f";
		$isfreeze = $this->get_var("isfreeze") ? "t" : "f";
		$is_fixed = $this->get_var("is_fixed") ? "t" : "f";
		$is_log = $this->get_var("is_log") ? "t" : "f";
		$karakter_kode_brg = $this->get_var("karakter_kode_brg");
    
    if ($this->get_var("is_cosigne"))
    {
        $coa_inv = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account='MY_KONSINYASI'"); //$this->get_var('inventory_con') ? $this->get_var('inventory_con') : "Null";
    }
    else
    {
        $coa_inv = $this->get_var('inventory') ? $this->get_var('inventory') : "Null";;
    }

		if ($this->get_var('simpan') && ($this->get_var('edit')=="edit") )
		{	                       
			$base->db->beginTrans();
			$sql = "UPDATE mst_kel_brg SET
					coa_inv=".$coa_inv.", 
					coa_sales_inpatient=".($this->get_var('inpatient', '', 'int') ? $this->get_var('inpatient', '', 'int') : "Null").",
					coa_sales_outpatient=".($this->get_var('outpatient', '', 'int') ? $this->get_var('outpatient', '', 'int') : "Null").",
					coa_cogs_inpatient=".($this->get_var('coa_cogs_inpatient', '', 'int') ? $this->get_var('coa_cogs_inpatient', '', 'int') : "Null").",
					coa_cogs=".($this->get_var('cogs', '', 'int') ? $this->get_var('cogs', '', 'int') : "Null").",
					coa_ciu=".($this->get_var('ciu_medis', '', 'int') ? $this->get_var('ciu_medis', '', 'int') : "Null").",
					coa_ciu_non_medis=".($this->get_var('ciu_non_medis', '', 'int') ? $this->get_var('ciu_non_medis', '', 'int') : "Null").",
					coa_adjustment=".($this->get_var('adjustment', '', 'int') ? $this->get_var('adjustment', '', 'int') : "Null").",
					coa_adjustment_non_medis=".($this->get_var('adjustment_non_medis', '', 'int') ? $this->get_var('adjustment_non_medis', '', 'int') : "Null").",
					coa_cogs_ap_konsinyasi=".($this->get_var('ap_konsinyasi', '', 'int') ? $this->get_var('ap_konsinyasi', '', 'int') : "Null").",
					coa_cogs_inpatient_konsinyasi=".($this->get_var('cogs_ip_konsinyasi', '', 'int') ? $this->get_var('cogs_ip_konsinyasi', '', 'int') : "Null").",
					coa_cogs_outpatient_konsinyasi=".($this->get_var('cogs_op_konsinyasi', '', 'int') ? $this->get_var('cogs_op_konsinyasi', '', 'int') : "Null").",
					is_cost_center='".$iscost."',
					is_consignee='".$iscosigne."',
					is_freeze='".$isfreeze."',
					is_service='".$isservice."' ,
					is_fixed_asset='".$is_fixed."',
					is_log='".$is_log."',
					karakter_kode_brg = '".$karakter_kode_brg."'
				WHERE kel_brg='".$this->get_var('kategori', '', 'txt')."'"	;

			//echo $sql;
			$result = $base->dbQuery($sql);

			if ($base->db->debug) {
				$base->db->rollbackTrans();
				die('D.E.B.U.G');
			}

			if ($result)
			{ 
				$base->db->commitTrans();
				die("<script language='javascript'>
							window.alert('Data Berhasil Disimpan...');
							location.replace('?mod={$mod}&cmd=setup_coa');                                  
						</script>");

			}
			else
			{
				$base->db->rollbackTrans();
				die("<script language='javascript'>
						window.alert('Data Gagal Disimpan...');
						location.replace('?mod={$mod}&cmd=setup_coa');                                  
						</script>");
			}
		}
    else if ($this->get_var('simpan'))
    {
			$base->db->beginTrans();
			$sql = "INSERT INTO mst_kel_brg
				(kel_brg, coa_inv, coa_sales_inpatient, coa_sales_outpatient,
				 coa_cogs_inpatient, coa_cogs, coa_ciu, coa_ciu_non_medis, coa_adjustment, coa_adjustment_non_medis, coa_cogs_ap_konsinyasi, coa_cogs_inpatient_konsinyasi, coa_cogs_outpatient_konsinyasi,
				 is_cost_center,
				 is_consignee,is_freeze,is_fixed_asset, is_log,karakter_kode_brg)
				VALUES(
						'".$this->get_var('kategori', '', 'txt')."',
						".$coa_inv.", 
						".($this->get_var('inpatient', '', 'txt') ? $this->get_var('inpatient', '', 'txt') : "Null").",
						".($this->get_var('outpatient', '', 'txt') ? $this->get_var('outpatient', '', 'txt') : "Null").",
						".($this->get_var('coa_cogs_inpatient', '', 'int') ? $this->get_var('coa_cogs_inpatient', '', 'int') : "Null").",
						".($this->get_var('cogs', '', 'int') ? $this->get_var('cogs', '', 'int') : "Null").",
						".($this->get_var('ciu', '', 'int') ? $this->get_var('ciu', '', 'int') : "Null").",
						".($this->get_var('ciu_non_medis', '', 'int') ? $this->get_var('ciu_non_medis', '', 'int') : "Null").",
						".($this->get_var('adjustment', '', 'int') ? $this->get_var('adjustment', '', 'int') : "Null").",
						".($this->get_var('adjustment_non_medis', '', 'int') ? $this->get_var('adjustment_non_medis', '', 'int') : "Null").",
						".($this->get_var('ap_konsinyasi', '', 'int') ? $this->get_var('ap_konsinyasi', '', 'int') : "Null").",
						".($this->get_var('cogs_ip_konsinyasi', '', 'int') ? $this->get_var('cogs_ip_konsinyasi', '', 'int') : "Null").",
						".($this->get_var('cogs_op_konsinyasi', '', 'int') ? $this->get_var('cogs_op_konsinyasi', '', 'int') : "Null").",
						'".$iscost."',
						'".$iscosigne."','".$isfreeze."','".$is_fixed."','".$is_log."','".$karakter_kode_brg."'
					)";
			$result = $base->dbQuery($sql);

			if ($base->db->debug) {
				$base->db->rollbackTrans();
				die('D.E.B.U.G');
			}

			if ($result)
			{ 
				$base->db->commitTrans();
				die("<script language='javascript'>
						window.alert('Data Berhasil Disimpan...');
						location.replace('?mod={$mod}&cmd=setup_coa');                                  
						</script>");
			}
			else
			{
				$base->db->rollbackTrans();
				die("<script language='javascript'>
						window.alert('Data Gagal Disimpan...');
						location.replace('?mod={$mod}&cmd=setup_coa');                                  
						</script>");
			}

		}
    
    if ($this->get_var('nkategori'))
    {
        $readonly = "readonly";
        $edit = "edit";
    }

    $kode_brg = $base->dbGetOne("SELECT kode_brg FROM mst_barang WHERE kel_brg = '".$rs->fields['kel_brg']."' LIMIT 1");
    $kode_brg =  substr($kode_brg, 0, 3);
    

    $tpl->assign(array(
            'READONLY'  => $readonly,
            'EDIT'  => $edit,
			'COA'				=>$base->getLang('CHART OF ACCOUNT'),
			'KATEGORI'			=>$base->getLang('Kategori'),						   
			'COA_ID_INVENTORY'	=> $base->getLang('COA INVENTORY'),
			'COA_ID_INPATIENT'	=> $base->getLang('COA INPATIENT'),
			'COA_ID_OUTPATIENT'	=> $base->getLang('COA OUTPATIENT'),
			//'COA_ID_UNBILL'		=> $base->getLang('COA UNBILL'),
			'COA_COGS_INPATIENT' => $base->getLang('COA COGS INPATIENT'),
		    'KATEGORI'			=>$base->getLang('KATEGORI'),
			'COA_ID_COGS'		=> $base->getLang('COA COGS OUTPATIENT'),
			'COA_ID_ADJUSTMENT'	=> $base->getLang('COA ADJUSTMENT MEDIS'),
			'COA_ID_ADJUSTMENT_NON_MEDIS'	=> $base->getLang('COA ADJUSTMENT NON MEDIS'),
			'IS_COST_CENTER'	=> $base->getLang('IS COST CENTER'),
			'SIMPAN'			=> $base->getLang('Simpan'),
			'BATAL'				=> $base->getLang('Batal'),
			'VKATEGORI'			=> $rs->fields['kel_brg'],
			'VKODEBRG'			=> $rs->fields['karakter_kode_brg'],
			'COMB_INVENTORY'	=> $comb_inventory,
            'COMB_INVENTORY_CON'	=> $comb_inventory_con,
			'COMB_INPATIENT'	=> $comb_inpatient,
			'COMB_OUTPATIENT'	=> $comb_outpatient,
			//'COMB_UNBILL'		=> $comb_unbill,
			'COMB_COGS_INPATIENT' => $comb_cogs_inpatient,
			'COMB_COGS'			=> $comb_cogs,
			'COMB_ADJUSTMENT'	=> $comb_adjustment,
			'COMB_ADJUSTMENT_NON_MEDIS'	=> $comb_adjustment_non_medis,
			'VINVENTORY'		=> $rs->fields['inventory'] ? $rs->fields['inventory']." :: ".$rs->fields['ninventory'] : "",
			'VINPATIENT'		=> $rs->fields['inpatient'] ? $rs->fields['inpatient']." :: ".$rs->fields['ninpatient'] : "",
			'VOUTPATIENT'		=> $rs->fields['outpatient'] ? $rs->fields['outpatient']." :: ".$rs->fields['noutpatient'] : "",
			'VUNBILL'			=> $rs->fields['unbill'] ? $rs->fields['unbill']." :: ".$rs->fields['nunbill'] : "",
			'VCOGS'				=> $rs->fields['cogs'] ? $rs->fields['cogs']." :: ".$rs->fields['ncogs'] : "",
			'VADJUSTMENT'		=> $rs->fields['adjustment'] ? $rs->fields['adjustment']." :: ".$rs->fields['nadjustment'] : "",
			'ACT'				=> $_SERVER['PHP_SELF']."?mod=".$mod."&cmd=setup_coa_edit",
			'MOD_V'				=> $mod,
			'VISCOSIGNE'		=> ($rs->fields['is_consignee']=='t')?'checked':'',
			'VISFIXED'			=> ($rs->fields['is_fixed_asset']=='t')?'checked':'',
			'VISFREEZE'			=> ($rs->fields['is_freeze']=='t')?'checked':'',
            'visservice'  => ($rs->fields['is_service'] == 't') ? 'checked' : '',
            'VISLOG'  => ($rs->fields['is_log'] == 't') ? 'checked' : '',
	  		'untuk_jenis_barang_berupa_jasa_pelayanan'=>'untuk jenis barang berupa jasa/pelayanan',
			'enabled_stock_take'=>'enabled stock take',
			'apakah_barang_dapat_dilakukan_stock_take'=>'apakah barang dapat dilakukan stock take',
            'COMB_AP_KONSINYASI' => $comb_ap_konsinyasi,
            'COMB_COGS_INPATIENT_KONSINYASI' => $comb_cogs_ip_konsinyasi,
            'COMB_COGS_OUTPATIENT_KONSINYASI' => $comb_cogs_op_konsinyasi,
            'COMB_CIU_MEDIS' => $comb_ciu_medis,
            'COMB_CIU_NON_MEDIS' => $comb_ciu_non_medis,
		));
	 
	$this->tpl = $tpl;
  }/*}}}*/
    
  function sub_setup_rop ($base) /*{{{*/
  	{
	    #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

	    $tpl = $base->_get_tpl('setup_rop.html');

	    $tpl->defineDynamicBlock('row');
    	$keyword = $this->get_var('keyword');
	$jenis_barang = $this->get_var('jenis_barang');

    	$addSQL = "";
    	if ($keyword)
	      	$addSQL .= "AND LOWER(a.kode_brg || b.nama_brg) LIKE LOWER('%$keyword%')";

	if ($jenis_barang)
	    	$addSQL .= "AND b.is_logistik = '$jenis_barang'";

	    $sql = "SELECT a.*, b.nama_brg
	    		FROM mst_barang_rop a, mst_barang b
	    		WHERE b.kode_brg = a.kode_brg $addSQL
	    		ORDER BY b.nama_brg";
    	$rs = $base->dbQuery($sql);

    	if ($rs->EOF)
    		$tpl->assign('row', '<tr><td align="center" colspan="8">Data Tidak Ditemukan</td></tr>');

    	$no = 1;
    	while (!$rs->EOF) {
      		$tpl->assignDynamic('row', array(
				'VNO'   		=> $no++,
				'VKODE_BRG'     => $rs->fields['kode_brg'],
				'VNAMA_BRG'     => $rs->fields['nama_brg'],
				'VTOT_REQ' 		=> $rs->fields['tot_req'],
				'VJUM_DAY_WORK'	=> $rs->fields['jum_day_work'],
				'VLEAD_TIME' 	=> $rs->fields['lead_time'],
				'VROP' 			=> $rs->fields['rop'],
        	));

        	$tpl->parseConcatDynamic('row');
      		$rs->MoveNext();
    	}

	$sqljb = "SELECT 'ALL' AS name, '' AS id UNION
    			SELECT 'Obat / Alkes' AS name, 'f' AS id UNION
    			SELECT 'Logistik' AS name, 't' AS id
    			ORDER BY name";
    	$rsjb = $base->dbQuery($sqljb);

	    $tpl->assign(array(
	      	'TITLE'			=> $base->getLang('Setup Reorder Point'),
	      	'VKEYWORD'		=> $keyword,
		'CBJB'			=> $rsjb->getMenu2('jenis_barang', $jenis_barang, false, false, 0, 'class="textbox" id="jenis_barang"'),
	      	'TOT_REQ'		=> $base->getLang('Total Permintaan Barang Dalam 1 Tahun'),
	      	'JUM_DAY_WORK'	=> $base->getLang('Jumlah Hari Kerja Dalam 1 Tahun'),
	      	'SID'			=> MYSID,
	    ));

	    $this->tpl = $tpl;
  	} /*}}}*/

  	function sub_setup_rop_add ($base) /*{{{*/
  	{
	    #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

	    $tpl = $base->_get_tpl('setup_rop_add.html');

	    $kode_brg = $this->get_var('kode_brg');
	    $act = $this->get_var('act');
	    $userid = $_SESSION['userdata']->pid;

	    if ($act == 'yes') {
	    	$base->db->BeginTrans();

			$record = array();
			$record['kode_brg'] = $kode_brg;
			$record['kode_satuan'] = $this->get_var('kode_satuan');
			$record['tot_req'] = $this->get_var('tot_req');
			$record['jum_day_work'] = $this->get_var('jum_day_work');
			$record['lead_time'] = $this->get_var('lead_time');
			$record['rop'] = $this->get_var('rop');

			$cek_rop = $base->dbGetOne("SELECT kode_brg FROM mst_barang_rop WHERE kode_brg = '$kode_brg'");

			if ($cek_rop != '') {
        		$record['modify_id'] = $userid;
        		$record['modify_time'] = 'NOW()';

        		$sql = "SELECT * FROM mst_barang_rop WHERE kode_brg = '$kode_brg'";
        		$rs = $base->dbQuery($sql);
        		$newsql = $base->db->GetUpdateSQL($rs, $record);
        		$ok = $base->dbQuery($newsql);
      		} else {
        		$record['input_by'] = $record['create_id'] = $record['modify_id'] = $userid;

		        $sql = "SELECT * FROM mst_barang_rop WHERE 1 = 2";
		        $rs = $base->dbQuery($sql);
		        $newsql = $base->db->GetInsertSQL($rs, $record);
		        $ok = $base->dbQuery($newsql);
       		}

			if ($base->db->debug) {
        		$base->db->RollBackTrans();
        		die('DEBUG SYSTEM');
      		}

      		if ($ok) {
        		$base->db->CommitTrans();
        		die('<script language="javascript">window.alert(\'Data Berhasil Disimpan !!!\');window.close();window.opener.location.reload();</script>');
      		} else {
        		$base->db->RollBackTrans();
        		die('<script language="javascript">window.alert(\'Data Gagal Disimpan !!!\');window.history.back();</script>');
      		}
	    }

	    $sql = "SELECT a.*, b.nama_brg
	    		FROM mst_barang_rop a, mst_barang b
	    		WHERE b.kode_brg = a.kode_brg AND a.kode_brg = '$kode_brg'";
		$rs = $base->dbQuery($sql);

		if (!$rs->EOF) {
			$nama_brg = $rs->fields['nama_brg'];
			$kode_satuan = $rs->fields['kode_satuan'];
			$tot_req = $rs->fields['tot_req'];
			$jum_day_work = $rs->fields['jum_day_work'];
			$lead_time = $rs->fields['lead_time'];
			$rop = $rs->fields['rop'];
		}

	    $tpl->assign(array(
	      	'TITLE'			=> $base->getLang('Tambah Setup Reorder Point'),
	      	'VKODE_BRG'		=> $kode_brg,
	      	'VNAMA_BRG'		=> $nama_brg,
	      	'VKODE_SATUAN'	=> $kode_satuan,
	      	'VTOT_REQ'		=> $tot_req,
	      	'VJUM_DAY_WORK'	=> $jum_day_work,
	      	'VLEAD_TIME'	=> $lead_time,
	      	'VROP'			=> $rop,
	      	'SID'			=> MYSID,
	    ));

	    $this->tpl = $tpl;
  	} /*}}}*/

  	function sub_search_item($base) /*{{{*/
	{
		$q = $this->get_var('q');

		$sql = "SELECT kode_brg, nama_brg FROM mst_barang WHERE is_aktif = 't' AND LOWER(kode_brg || nama_brg) LIKE LOWER('%$q%') ORDER BY nama_brg";
		$rs  = $base->dbQuery($sql);

		while (!$rs->EOF)
		{
			echo $rs->fields['nama_brg'].'|'.$rs->fields['kode_brg']."\n";

			$rs->MoveNext();
		}

		die();
	} /*}}}*/

	function sub_getItem($base) /*{{{*/
    {
    	#if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

        $kode_brg = $this->get_var('kode_brg');
	$from = $this->get_var('from');

        if ($from == 'eoq')
        	$sql = "SELECT a.nama_brg, a.kode_brg, a.kode_satuan, b.tot_req, b.jum_day_work, b.lead_time, b.rop
				FROM mst_barang a
				LEFT JOIN mst_barang_rop b ON a.kode_brg = b.kode_brg
				WHERE a.kode_brg = '$kode_brg' AND a.is_aktif = 't'";
	elseif ($from == 'dis_eoq')
        	$sql = "SELECT a.kode_brg, a.nama_brg, a.kode_satuan, COALESCE(c.eoq, c.eoq_first) AS eoq,
						COALESCE(b.eoq_rev, c.eoq_rev) AS eoq_rev, COALESCE(b.rop, d.rop) AS rop,
						b.ss, b.rop_ss
					FROM mst_barang a
					LEFT JOIN mst_barang_rop_eoq b ON a.kode_brg = b.kode_brg
					LEFT JOIN mst_barang_eoq c ON a.kode_brg = c.kode_brg
					LEFT JOIN mst_barang_rop d ON a.kode_brg = d.kode_brg
					WHERE a.kode_brg = '$kode_brg' AND a.is_aktif = 't'";
        else
        	$sql = "SELECT a.nama_brg, a.kode_brg, a.kode_satuan, b.kebutuhan_barang, b.kebutuhan_barang_old,
        				b.biaya_pemesanan, b.biaya_pemesanan_old, b.biaya_penyimpanan, b.biaya_penyimpanan_old,
        				b.eoq, b.eoq_old
				FROM mst_barang a
				LEFT JOIN mst_barang_eoq b ON a.kode_brg = b.kode_brg
				WHERE a.kode_brg = '$kode_brg' AND a.is_aktif = 't'";

	$rs = $base->dbQuery($sql);

        $dtJSON = array();
        if ($rs->EOF)
            $dtJSON[] = array('status' => '0');
        else {
            $dtJSON[] = array('status' => '1');
            while (!$rs->EOF)
            {
                $dtJSON[] = $rs->fields;

                $rs->MoveNext();
            }
        }

        die(json_encode($dtJSON));
    } /*}}}*/

    function sub_setup_pareto ($base) /*{{{*/
  	{
	    #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

	    $tpl = $base->_get_tpl('setup_pareto.html');

	    $tpl->defineDynamicBlock('row');
    	$keyword = $this->get_var('keyword');
	$jenis_barang = $this->get_var('jenis_barang');

    	$addSQL = "";
    	if ($keyword)
	      	$addSQL .= "AND LOWER(a.kode_brg || b.nama_brg) LIKE LOWER('%$keyword%')";

	if ($jenis_barang)
	    	$addSQL .= "AND b.is_logistik = '$jenis_barang'";

	    $sql = "SELECT a.kode_brg, b.nama_brg, a.kebutuhan_barang, a.biaya_pemesanan,
	    			a.biaya_penyimpanan, (CASE WHEN a.eoq_first = 0 THEN a.eoq ELSE a.eoq_first END) AS eoq, a.eoq_rev
				FROM mst_barang_eoq a
				INNER JOIN mst_barang b ON b.kode_brg = a.kode_brg
				WHERE 1 = 1 $addSQL
				ORDER BY b.nama_brg";
    	$rs = $base->dbQuery($sql);

    	if ($rs->EOF)
    		$tpl->assign('row', '<tr><td align="center" colspan="9">Data Tidak Ditemukan</td></tr>');

    	$no = 1;
    	while (!$rs->EOF) {
      		$tpl->assignDynamic('row', array(
				'VNO'   		=> $no++,
				'VKODE_BRG'     => $rs->fields['kode_brg'],
				'VNAMA_BRG'     => $rs->fields['nama_brg'],
				'VKEB_BRG' 		=> $rs->fields['kebutuhan_barang'],
				'VCOST_PESAN'	=> $rs->fields['biaya_pemesanan'],
				'VCOST_SAVE' 	=> $rs->fields['biaya_penyimpanan'],
				'VEOQ' 			=> $rs->fields['eoq'],
				'VEOQ_REV'		=> $rs->fields['eoq_rev'],
        	));

        	$tpl->parseConcatDynamic('row');
      		$rs->MoveNext();
    	}

	$sqljb = "SELECT 'ALL' AS name, '' AS id UNION
    			SELECT 'Obat / Alkes' AS name, 'f' AS id UNION
    			SELECT 'Logistik' AS name, 't' AS id
    			ORDER BY name";
    	$rsjb = $base->dbQuery($sqljb);

	    $tpl->assign(array(
	      	'TITLE'			=> $base->getLang('Perhitungan EOQ'),
	      	'VKEYWORD'		=> $keyword,
		'CBJB'			=> $rsjb->getMenu2('jenis_barang', $jenis_barang, false, false, 0, 'class="textbox" id="jenis_barang"'),
	      	'KEB_BRG'		=> $base->getLang('Kebutuhan Barang Per Tahun'),
	      	'COST_PESAN'	=> $base->getLang('Biaya Pemesanan Per Sekali Pesan'),
	      	'COST_SAVE'		=> $base->getLang('Biaya Penyimpanan Baran Per Unit'),
	      	'SID'			=> MYSID,
	    ));

	    $this->tpl = $tpl;
  	} /*}}}*/

  	function sub_setup_pareto_add ($base) /*{{{*/
  	{
	    #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

	    $tpl = $base->_get_tpl('setup_pareto_add.html');

	    $kode_brg = $this->get_var('kode_brg');
	    $act = $this->get_var('act');
	    $userid = $_SESSION['userdata']->pid;

	    if ($act == 'yes') {
	    	$base->db->BeginTrans();

	    	$record = array();
			$record['kode_brg'] = $kode_brg;
			$record['kode_satuan'] = $this->get_var('kode_satuan');
			$record['kebutuhan_barang'] = $this->get_var('kebutuhan_barang');
			$record['biaya_pemesanan'] = $this->get_var('biaya_pemesanan');
			$record['biaya_penyimpanan'] = $this->get_var('biaya_penyimpanan');
			$record['eoq'] = $this->get_var('eoq');
			$record['eoq_rev'] = $this->get_var('eoq_rev') ? $this->get_var('eoq_rev') : NULL;

			$sql = "SELECT * FROM mst_barang_eoq WHERE kode_brg = '$kode_brg'";
			$rs = $base->dbQuery($sql);

			$record['kebutuhan_barang_old'] = $rs->fields['kebutuhan_barang'];
			$record['biaya_pemesanan_old'] = $rs->fields['biaya_pemesanan'];
			$record['biaya_penyimpanan_old'] = $rs->fields['biaya_penyimpanan'];
			$record['eoq_old'] = $rs->fields['eoq'];

			if ($rs->fields['kode_brg'] != '') {
        		$record['modify_id'] = $userid;
        		$record['modify_time'] = 'NOW()';

        		$rs = $base->dbQuery($sql);
        		$newsql = $base->db->GetUpdateSQL($rs, $record);
        		$ok = $base->dbQuery($newsql);

        		if ($ok) {
	        		$newsql = "INSERT INTO mst_barang_eoq_history SELECT *, $userid, NOW() FROM mst_barang_eoq WHERE kode_brg = '$kode_brg'";
			        $ok = $base->dbQuery($newsql);
	      		}
      		} else {
      			$record['eoq_first'] = $this->get_var('eoq');
        		$record['input_by'] = $record['create_id'] = $record['modify_id'] = $userid;

		        $rs = $base->dbQuery($sql);
		        $newsql = $base->db->GetInsertSQL($rs, $record);
		        $ok = $base->dbQuery($newsql);
       		}

			if ($base->db->debug) {
        		$base->db->RollBackTrans();
        		die('DEBUG SYSTEM');
      		}

      		if ($ok) {
        		$base->db->CommitTrans();
        		die('<script language="javascript">window.alert(\'Data Berhasil Disimpan !!!\');window.close();window.opener.location.reload();</script>');
      		} else {
        		$base->db->RollBackTrans();
        		die('<script language="javascript">window.alert(\'Data Gagal Disimpan !!!\');window.history.back();</script>');
      		}
	    }

	    $sql = "SELECT a.*, b.nama_brg
	    		FROM mst_barang_eoq a, mst_barang b
	    		WHERE b.kode_brg = a.kode_brg AND a.kode_brg = '$kode_brg'";
		$rs = $base->dbQuery($sql);

		if (!$rs->EOF) {
			$nama_brg = $rs->fields['nama_brg'];
			$kode_satuan = $rs->fields['kode_satuan'];
			$kebutuhan_barang = $rs->fields['kebutuhan_barang'];
			$biaya_pemesanan = $rs->fields['biaya_pemesanan'];
			$biaya_penyimpanan = $rs->fields['biaya_penyimpanan'];
			$eoq = $rs->fields['eoq'];
			$eoq_rev = $rs->fields['eoq_rev'];
		}

	    $tpl->assign(array(
	      	'TITLE'				=> $base->getLang('Tambah Perhitungan EOQ'),
	      	'VKODE_BRG'			=> $kode_brg,
	      	'VNAMA_BRG'			=> $nama_brg,
	      	'VKODE_SATUAN'		=> $kode_satuan,
	      	'VKEB_BRG' 			=> $kebutuhan_barang,
			'VCOST_PESAN'		=> $biaya_pemesanan,
			'VCOST_SAVE' 		=> $biaya_penyimpanan,
			'VEOQ' 				=> $eoq,
			'VEOQ_REV'			=> $eoq_rev,
	      	'SID'				=> MYSID,
	    ));

	    $this->tpl = $tpl;
  	} /*}}}*/

	function sub_display_rop ($base) /*{{{*/
  	{
	    #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

	    $tpl = $base->_get_tpl('display_rop.html');

	    $tpl->defineDynamicBlock('row');
    	$keyword = $this->get_var('keyword');
    	$jenis_barang = $this->get_var('jenis_barang');

    	$addSQL = "";
    	if ($keyword)
	      	$addSQL .= "AND LOWER(a.kode_brg || b.nama_brg) LIKE LOWER('%$keyword%')";

	    if ($jenis_barang)
	    	$addSQL .= "AND b.is_logistik = '$jenis_barang'";

	    $sql = "SELECT *,(CASE WHEN a.eoq = 0 THEN c.eoq ELSE c.eoq END) as eoq_new,c.eoq_rev as new
				FROM mst_barang_rop_eoq a
				INNER JOIN mst_barang b ON b.kode_brg = a.kode_brg
				LEFT JOIN mst_barang_eoq c on a.kode_brg = c.kode_brg
				WHERE 1 = 1 $addSQL
				ORDER BY a.input_time";
    	$rs = $base->dbQuery($sql);

    	if ($rs->EOF)
    		$tpl->assign('row', '<tr><td align="center" colspan="9">Data Tidak Ditemukan</td></tr>');

    	$no = 1;
    	while (!$rs->EOF) {
      		$tpl->assignDynamic('row', array(
				'VNO'		=> $no++,
				'VKODE_BRG'	=> $rs->fields['kode_brg'],
				'VNAMA_BRG'	=> $rs->fields['nama_brg'],
				'VEOQ'		=> $rs->fields['eoq_new'],
				'VEOQ_REV'	=> $rs->fields['eoq_rev'],
				'VROP'		=> $rs->fields['rop'],
				'VSS'		=> $rs->fields['ss'],
				'VROP_SS'	=> ($rs->fields['ss'] == '' || $rs->fields['ss'] == 0 )? '' : $rs->fields['rop_ss'],
        	));

        	$tpl->parseConcatDynamic('row');
      		$rs->MoveNext();
    	}

    	$sqljb = "SELECT 'ALL' AS name, '' AS id UNION
    			SELECT 'Obat / Alkes' AS name, 'f' AS id UNION
    			SELECT 'Logistik' AS name, 't' AS id
    			ORDER BY name";
    	$rsjb = $base->dbQuery($sqljb);

	    $tpl->assign(array(
	      	#'TITLE'			=> $base->getLang('Hasil Inputan ROP'),
		'TITLE'			=> $base->getLang('Perhitungan ROP'),
	      	'VKEYWORD'		=> $keyword,
	      	'CBJB'			=> $rsjb->getMenu2('jenis_barang', $jenis_barang, false, false, 0, 'class="textbox" id="jenis_barang"'),
	      	'SID'			=> MYSID,
	    ));

	    $this->tpl = $tpl;
  	} /*}}}*/

  	function sub_display_rop_add ($base) /*{{{*/
  	{
	    #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

	    $tpl = $base->_get_tpl('display_rop_add.html');

	    $kode_brg = $this->get_var('kode_brg');
	    $act = $this->get_var('act');
	    $userid = $_SESSION['userdata']->pid;

	    if ($act == 'yes') {
			$kode_satuan = $this->get_var('kode_satuan');
			$eoq = $this->get_var('eoq', 'NULL');
			$eoq_rev = $this->get_var('eoq_rev', 'NULL');
			$tot_req = $this->get_var('tot_req', 'NULL');
			$jum_day_work = $this->get_var('jum_day_work', 'NULL');
			$lead_time = $this->get_var('lead_time', 'NULL');
			$rop = $this->get_var('rop', 'NULL');
			$ss = $this->get_var('ss', 'NULL');
			$rop_ss = $this->get_var('rop_ss', 'NULL');

			$cek_rop = $base->dbGetOne("SELECT kode_brg FROM mst_barang_rop WHERE kode_brg = '$kode_brg'");
			if ($cek_rop == '')
				$sqli[] = "INSERT INTO mst_barang_rop (kode_brg, kode_satuan, tot_req, jum_day_work, lead_time, rop, input_by, create_id, modify_id)
							VALUES ('$kode_brg', '$kode_satuan', $tot_req, $jum_day_work, $lead_time, $rop, $userid, $userid, $userid)";
			else
				$sqli[] = "UPDATE mst_barang_rop 
							SET kode_satuan = '$kode_satuan',
								tot_req = $tot_req,
								jum_day_work = $jum_day_work,
								lead_time = $lead_time,
								rop = $rop,
								modify_id = $userid,
								modify_time = NOW()
							WHERE kode_brg = '$kode_brg'";

			$cek_eoq_rop = $base->dbGetOne("SELECT kode_brg FROM mst_barang_rop_eoq WHERE kode_brg = '$kode_brg'");
			if ($cek_eoq_rop == '')
				$sqli[] = "INSERT INTO mst_barang_rop_eoq (kode_brg, kode_satuan, eoq, eoq_rev, rop, ss, rop_ss, input_by, create_id, modify_id)
							VALUES ('$kode_brg', '$kode_satuan', $eoq, $eoq_rev, $rop, $ss, $rop_ss, $userid, $userid, $userid)";
			else
				$sqli[] = "UPDATE mst_barang_rop_eoq 
							SET kode_satuan = '$kode_satuan',
								eoq = $eoq,
								eoq_rev = $eoq_rev,
								rop = $rop,
								ss = $ss,
								rop_ss = $rop_ss,
								modify_id = $userid,
								modify_time = NOW()
							WHERE kode_brg = '$kode_brg'";

			$ret = $base->array_trans_execute($sqli);

			if ($base->db->debug) {
        		$base->db->RollBackTrans();
        		die('DEBUG SYSTEM');
      		}

      		if ($ret == '') {
        		$base->db->CommitTrans();
        		die('<script language="javascript">window.alert(\'Data Berhasil Disimpan !!!\');window.close();window.opener.location.reload();</script>');
      		} else {
        		$base->db->RollBackTrans();
        		die('<script language="javascript">window.alert(\'Data Gagal Disimpan !!!\');window.history.back();</script>');
      		}
	    }

	    $sql = "SELECT a.*, b.nama_brg, c.tot_req, c.jum_day_work, c.lead_time,d.eoq as eoq_asli,d.eoq_rev as eoq_asli_rev
	    		FROM mst_barang_rop_eoq a
	    		INNER JOIN mst_barang b ON b.kode_brg = a.kode_brg
	    		LEFT JOIN mst_barang_rop c ON b.kode_brg = c.kode_brg
	    		LEFT JOIN mst_barang_eoq d ON b.kode_brg = d.kode_brg
	    		WHERE a.kode_brg = '$kode_brg'";
		$rs = $base->dbQuery($sql);

		if (!$rs->EOF) {
			$nama_brg = $rs->fields['nama_brg'];
			$kode_satuan = $rs->fields['kode_satuan'];
			$eoq = $rs->fields['eoq_asli'];
			$eoq_rev = $rs->fields['eoq_asli_rev'];
			$tot_req = $rs->fields['tot_req'];
			$jum_day_work = $rs->fields['jum_day_work'];
			$lead_time = $rs->fields['lead_time'];
			$rop = $rs->fields['rop'];
			$ss = $rs->fields['ss'];
			$rop_ss = $rs->fields['rop_ss'];
		}

	    $tpl->assign(array(
	      	#'TITLE'			=> $base->getLang('Tambah Inputan ROP'),
		'TITLE'			=> $base->getLang('Tambah Setup Reorder Point'),
	      	'VDIPS'			=> $kode_brg ? 'none' : '',
	      	'VKODE_BRG'		=> $kode_brg,
	      	'VNAMA_BRG'		=> $nama_brg,
	      	'VKODE_SATUAN'	=> $kode_satuan,
	      	'VEOQ'			=> $eoq,
			'VEOQ_REV'		=> $eoq_rev,
			'VTOT_REQ'		=> $tot_req,
			'VJUM_DAY_WORK'	=> $jum_day_work,
			'VLEAD_TIME'	=> $lead_time,
			'VROP'			=> $rop,
			'VSS'			=> $ss,
			'VROP_SS'		=> $rop_ss,
	      	'SID'			=> MYSID,
	    ));

	    $this->tpl = $tpl;
  	} /*}}}*/

	function sub_setup_pareto_updol ($base) /*{{{*/
  	{
	    $tpl = $base->_get_tpl('setup_pareto_updol.html');

	    $mode = $this->get_var('mode');
	    $jenis_barang = $this->get_var('jenis_barang');
	    $arr_jenis_barang = array();
	    $arr_jenis_barang['f'] = 'Obat / Alkes';
	    $arr_jenis_barang['t'] = 'Logistik';

	    /*-- download : to file xls --*/
		if ($mode == 'download')
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=form_upload_setup_pareto.xls');
			$tpl = $base->_get_tpl('form_upload_setup_pareto.html');

			// CSS. dadan 2006-08-31
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			$tpl->assign('STYLE.CSS', $css);

			$tpl->defineDynamicBlock('row');

			$sql = "SELECT a.nama_brg, a.kode_brg, a.kode_satuan, b.kebutuhan_barang, b.biaya_pemesanan,
						b.biaya_penyimpanan, b.eoq, b.eoq_rev
					FROM mst_barang a
					LEFT JOIN mst_barang_eoq b ON a.kode_brg = b.kode_brg
					WHERE a.is_aktif = 't' AND a.is_logistik = '$jenis_barang'
					ORDER BY a.nama_brg";
			$rs = $base->dbQuery($sql);

			if ($rs->EOF)
    			$tpl->assign('row', '<tr><td align="center" colspan="9">Data Tidak Ditemukan</td></tr>');

	    	$no = 1;
	    	while (!$rs->EOF) {
	      		$tpl->assignDynamic('row', array(
					'VNO'   		=> $no++,
					'VKODE_BRG'     => $rs->fields['kode_brg'],
					'VNAMA_BRG'     => $rs->fields['nama_brg'],
					'VKODE_SAT'     => $rs->fields['kode_satuan'],
					'VKEB_BRG' 		=> $rs->fields['kebutuhan_barang'],
					'VCOST_PESAN'	=> $rs->fields['biaya_pemesanan'],
					'VCOST_SAVE' 	=> $rs->fields['biaya_penyimpanan'],
					'VEOQ' 			=> $rs->fields['eoq'],
					'VEOQ_REV'		=> $rs->fields['eoq_rev'],
	        	));

	        	$tpl->parseConcatDynamic('row');
	      		$rs->MoveNext();
	    	}
		} elseif ($mode == 'upload') {
			#if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

			loadClass('Spreadsheet_Excel_Reader');
			$xls = new Spreadsheet_Excel_Reader;
			$xls->read($_FILES['file']['tmp_name']);
			$data = $xls->sheets[0]['cells'];
			$remove_header = true;
			$auto_exit = false;
			$proses = false;
			$msgerror = '';
			$recbrg = '';
			$ok	= true;
			$userid = $_SESSION['userdata']->pid;
			$base->db->BeginTrans();

			foreach ($data as $key => $row) {
				if (!$ok) break;

				if ($key > 2) {
					if ($row[2] <> '' || $row[4] <> '') {
						$record = array();
						$record['kode_brg'] = $row[2] ? $row[2] : 'NULL';
						$record['kode_satuan'] = $row[4] ? $row[4] : 'NULL';
						$record['kebutuhan_barang'] = $row[5] ? $row[5] : 'NULL';
						$record['biaya_pemesanan'] = $row[6] ? $row[6] : 'NULL';
						$record['biaya_penyimpanan'] = $row[7] ? $row[7] : 'NULL';

						$hitung_eoq = intval($record['biaya_penyimpanan']) == 0 ? 0 : floatval(sqrt((2 * $record['kebutuhan_barang'] * $record['biaya_pemesanan']) / $record['biaya_penyimpanan']));
						$eoq = round($hitung_eoq, 4);
						$record['eoq'] = $eoq;
						$record['eoq_rev'] = $row[8] ? $row[8] : 'NULL';

						$sql = "SELECT * FROM mst_barang_eoq WHERE kode_brg = '".$record['kode_brg']."'";
						$rs = $base->dbQuery($sql);

						$record['kebutuhan_barang_old'] = $rs->fields['kebutuhan_barang'];
						$record['biaya_pemesanan_old'] = $rs->fields['biaya_pemesanan'];
						$record['biaya_penyimpanan_old'] = $rs->fields['biaya_penyimpanan'];
						$record['eoq_old'] = $rs->fields['eoq'];

						if ($rs->fields['kode_brg'] != '') {
			        		$record['modify_id'] = $userid;
			        		$record['modify_time'] = 'NOW()';

			        		$newsql = $base->db->GetUpdateSQL($rs, $record);
			        		$ok = $base->dbQuery($newsql);

			        		if ($ok) {
				        		$newsql = "INSERT INTO mst_barang_eoq_history SELECT *, $userid, NOW() FROM mst_barang_eoq WHERE kode_brg = '".$record['kode_brg']."'";
						        $ok = $base->dbQuery($newsql);
				      		}
			      		} else {
			      			$record['eoq_first'] = $eoq;
			        		$record['input_by'] = $record['create_id'] = $record['modify_id'] = $userid;

					        $newsql = $base->db->GetInsertSQL($rs, $record);
					        $ok = $base->dbQuery($newsql);
			       		}
					}
				}
			}

			if ($base->db->debug) {
				$base->db->rollBackTrans();
				die('DEBUG');
			}

			if ($ok) {
				$base->db->CommitTrans();
				die("<script>
						alert('Upload Berhasil');
						window.opener.location.reload();
						window.close();
					</script>");
			} else {
				$base->db->RollBackTrans();
				die("<script>
						alert('Upload Gagal');
						window.location.replace('?mod=farmasi_setup_nh&cmd=setup_pareto_updol&".MYSID."');
					</script>");
			}
		}

    	$sqljb = "SELECT 'ALL' AS name, '' AS id UNION
    			SELECT 'Obat / Alkes' AS name, 'f' AS id UNION
    			SELECT 'Logistik' AS name, 't' AS id
    			ORDER BY name";
    	$rsjb = $base->dbQuery($sqljb);

	    $tpl->assign(array(
	      	'TITLE'			=> $base->getLang('Upload / Download Perhitungan EOQ'),
	      	'CBJB'			=> $rsjb->getMenu2('jenis_barang', $jenis_barang, false, false, 0, 'class="textbox" id="jenis_barang"'),
	      	'KEB_BRG'		=> $base->getLang('Kebutuhan Barang Per Tahun'),
	      	'COST_PESAN'	=> $base->getLang('Biaya Pemesanan Per Sekali Pesan'),
	      	'COST_SAVE'		=> $base->getLang('Biaya Penyimpanan Baran Per Unit'),
	      	'SID'			=> MYSID,
	    ));

	    $this->tpl = $tpl;
  	} /*}}}*/

  	function sub_setup_display_rop_updol ($base) /*{{{*/
  	{
	    $tpl = $base->_get_tpl('setup_display_rop_updol.html');

	    $mode = $this->get_var('mode');
	    $jenis_barang = $this->get_var('jenis_barang');
	    $arr_jenis_barang = array();
	    $arr_jenis_barang['f'] = 'Obat / Alkes';
	    $arr_jenis_barang['t'] = 'Logistik';

	    /*-- download : to file xls --*/
		if ($mode == 'download')
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=form_upload_setup_display_rop.xls');
			$tpl = $base->_get_tpl('form_upload_setup_display_rop.html');

			// CSS. dadan 2006-08-31
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			$tpl->assign('STYLE.CSS', $css);

			$tpl->defineDynamicBlock('row');

			$sql = "SELECT a.kode_brg, a.nama_brg, a.kode_satuan, COALESCE(c.eoq, c.eoq_first) AS eoq,
						COALESCE(b.eoq_rev, c.eoq_rev) AS eoq_rev, COALESCE(b.rop, d.rop) AS rop,
						b.ss, b.rop_ss, d.tot_req, d.jum_day_work, d.lead_time
					FROM mst_barang a
					LEFT JOIN mst_barang_rop_eoq b ON a.kode_brg = b.kode_brg
					LEFT JOIN mst_barang_eoq c ON a.kode_brg = c.kode_brg
					LEFT JOIN mst_barang_rop d ON a.kode_brg = d.kode_brg
					WHERE a.is_aktif = 't' AND a.is_logistik = '$jenis_barang'
					ORDER BY a.nama_brg";
			$rs = $base->dbQuery($sql);

			if ($rs->EOF)
    			$tpl->assign('row', '<tr><td align="center" colspan="12">Data Tidak Ditemukan</td></tr>');

	    	$no = 1;
	    	while (!$rs->EOF) {
	      		$tpl->assignDynamic('row', array(
					'VNO'   		=> $no++,
					'VKODE_BRG'     => $rs->fields['kode_brg'],
					'VNAMA_BRG'     => $rs->fields['nama_brg'],
					'VKODE_SAT'     => $rs->fields['kode_satuan'],
					'VEOQ' 			=> $rs->fields['eoq'],
					'VEOQ_REV'		=> $rs->fields['eoq_rev'],
					'VTOT_REQ'		=> $rs->fields['tot_req'],
					'VJUM_DAY_WORK'	=> $rs->fields['jum_day_work'],
					'VLEAD_TIME'	=> $rs->fields['lead_time'],
					'VROP'			=> $rs->fields['rop'],
					'VSS'			=> $rs->fields['ss'],
					'VROP_SS'		=> $rs->fields['rop_ss'],
	        	));

	        	$tpl->parseConcatDynamic('row');
	      		$rs->MoveNext();
	    	}
		} elseif ($mode == 'upload') {
			#if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

			loadClass('Spreadsheet_Excel_Reader');
			$xls = new Spreadsheet_Excel_Reader;
			$xls->read($_FILES['file']['tmp_name']);
			$data = $xls->sheets[0]['cells'];
			$remove_header = true;
			$auto_exit = false;
			$proses = false;
			$msgerror = '';
			$recbrg = '';
			$ok	= true;
			$userid = $_SESSION['userdata']->pid;
			$base->db->BeginTrans();

			foreach ($data as $key => $row) {
				if (!$ok) break;

				if ($key > 2) {
					if ($row[2] <> '' || $row[4] <> '') {
						$kode_brg = $row[2];
						$kode_satuan = $row[4];
						$eoq = $row[5] ? $row[5] : 'NULL';
						$eoq_rev = $row[6] ? $row[6] : 'NULL';
						$tot_req = $row[7] ? $row[7] : 'NULL';
						$jum_day_work = $row[8] ? $row[8] : 'NULL';
						$lead_time = $row[9] ? $row[9] : 'NULL';

						$hitung_rop = intval($tot_req) == 0 || intval($jum_day_work) == 0 ? 0 : floatval(($tot_req / $jum_day_work) * $lead_time);
						$rop = round($hitung_rop, 4);
						$ss = $row[11] ? $row[11] : 'NULL';

						$hitung_rop_ss = floatval($hitung_rop + $ss);
						$rop_ss = round($hitung_rop_ss, 4);

						$cek_rop = $base->dbGetOne("SELECT kode_brg FROM mst_barang_rop WHERE kode_brg = '$kode_brg'");
						if ($cek_rop == '')
							$sqli[] = "INSERT INTO mst_barang_rop (kode_brg, kode_satuan, tot_req, jum_day_work, lead_time, rop, input_by, create_id, modify_id)
										VALUES ('$kode_brg', '$kode_satuan', $tot_req, $jum_day_work, $lead_time, $rop, $userid, $userid, $userid)";
						else
							$sqli[] = "UPDATE mst_barang_rop 
										SET kode_satuan = '$kode_satuan',
											tot_req = $tot_req,
											jum_day_work = $jum_day_work,
											lead_time = $lead_time,
											rop = $rop,
											modify_id = $userid,
											modify_time = NOW()
										WHERE kode_brg = '$kode_brg'";

						$cek_eoq_rop = $base->dbGetOne("SELECT kode_brg FROM mst_barang_rop_eoq WHERE kode_brg = '$kode_brg'");
						if ($cek_eoq_rop == '')
							$sqli[] = "INSERT INTO mst_barang_rop_eoq (kode_brg, kode_satuan, eoq, eoq_rev, rop, ss, rop_ss, input_by, create_id, modify_id)
										VALUES ('$kode_brg', '$kode_satuan', $eoq, $eoq_rev, $rop, $ss, $rop_ss, $userid, $userid, $userid)";
						else
							$sqli[] = "UPDATE mst_barang_rop_eoq 
										SET kode_satuan = '$kode_satuan',
											eoq = $eoq,
											eoq_rev = $eoq_rev,
											rop = $rop,
											ss = $ss,
											rop_ss = $rop_ss,
											modify_id = $userid,
											modify_time = NOW()
										WHERE kode_brg = '$kode_brg'";
					}
				}
			}

			$ret = $base->array_trans_execute($sqli);

			if ($base->db->debug) {
				$base->db->rollBackTrans();
				die('DEBUG');
			}

			if ($ret == '') {
				$base->db->CommitTrans();
				die("<script>
						alert('Upload Berhasil');
						window.opener.location.reload();
						window.close();
					</script>");
			} else {
				$base->db->RollBackTrans();
				die("<script>
						alert('Upload Gagal');
						window.location.replace('?mod=farmasi_setup_nh&cmd=setup_display_rop_updol&".MYSID."');
					</script>");
			}
		}

    	$sqljb = "SELECT 'ALL' AS name, '' AS id UNION
    			SELECT 'Obat / Alkes' AS name, 'f' AS id UNION
    			SELECT 'Logistik' AS name, 't' AS id
    			ORDER BY name";
    	$rsjb = $base->dbQuery($sqljb);

	    $tpl->assign(array(
	      	'TITLE'	=> $base->getLang('Upload / Download Reorder Point'),
	      	'CBJB'	=> $rsjb->getMenu2('jenis_barang', $jenis_barang, false, false, 0, 'class="textbox" id="jenis_barang"'),
	      	'SID'	=> MYSID,
	    ));

	    $this->tpl = $tpl;
  	} /*}}}*/
}
?>
