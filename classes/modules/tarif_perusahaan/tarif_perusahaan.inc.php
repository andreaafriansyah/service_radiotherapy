<?php
/**
  * @author: luki@terakorp.com
  * @last modified: 2009-01-07 12:59:48 PM
**/  

loadClass('navbar.teranavbar');
loadClass('dateparse');
class tarif_perusahaan extends modules
{
  var $tpl = '';
  var $lock_sql = 'LOCK TABLE gl_transdetail IN SHARE ROW EXCLUSIVE MODE';

  function tarif_perusahaan(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("transaksi_farmasi: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("transaksi_farmasi: no submenu '$submenu' function");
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
	
	//-------- List tarif perusahaan List --------//
	function sub_tarif_perusahaan_list($base,$bedaharga=NULL)/*{{{*/
	{
		// if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$tpl = $base->_get_tpl('tarif_perusahaan_list.html');
		$tpl->defineDynamicBlock('row');  


		if($bedaharga && is_array($bedaharga) && count($bedaharga) > 0)
			{				
				$this->Q['fgid'] = 1; // dibuat ke standard							
				$tpl->assign('bedaharga', $bedaharga[0]['no_po']);
			} else $tpl->assign('bedaharga','');

		$key       = trim($this->get_var('key'));
		$fgid      = $this->get_var('fgid');
		$hcid      = $this->get_var('hcid',0);
		$principal = $this->get_var('principal');
		$update_hna=$this->get_var('update_hna','');//icep
           
		   
		$curr_periode_id = $base->dbgetone("select MAX(periode_id) FROM periode_tarif WHERE periode_start <= now()");	
		$periode_id = $this->get_var('periode_id',$curr_periode_id);	
		$sql4 = "SELECT periode_name||' [Start : '||to_char(periode_start,'dd-Mon-yyyy hh24:mi:ss')||']',periode_id 
			 	FROM periode_tarif ORDER BY periode_start DESC";
		$rs4  = $base->dbQuery($sql4);
		$cmb_periode =  $rs4->getMenu2('periode_id',$periode_id,false,false,0, 'id="periode_id" class="textbox" onchange="viewItemsGroup();"');		
		
		$tpl->Assign(array(
			'Periode' => $base->getLang('Periode'),
			'CMBPERIODE' => $cmb_periode,
			'PERIODE_ID' => $periode_id,
		));

		$rt        = $base->dbQuery("select fgname,fgid from firm_group order by fgid");
		$tipe      = $rt->getMenu2('fgid', $fgid, true, false, '', 'id="fgid" class="textbox" onchange="viewItemsGroup();"');
		#$rs_kelas  = $base->dbQuery("SELECT 'INPATIENT ONLY' AS class_name, -1 AS hcid UNION ALL SELECT class_name, hcid FROM hotel_class WHERE is_delete='f' OR is_delete IS NULL ORDER BY class_name");
		//$rs_kelas  = $base->dbQuery("SELECT class_name, hcid FROM hotel_class WHERE is_delete='f' OR is_delete IS NULL ORDER BY urutan");
		//$kelas     = $rs_kelas->getMenu2('hcid',$hcid,false, false,'', 'id="hcid" class="textbox" onchange="viewItemsGroup();"');
		$rs_kelas  = $base->dbQuery("SELECT 'INPATIENT ONLY' AS class_name, -1 AS hcid UNION ALL SELECT class_name, hcid FROM hotel_class WHERE is_delete='f' OR is_delete IS NULL ORDER BY hcid");
		// myprint_r($hcid);
		$kelas="<select id=\"hcid\" class=\"textbox\"  name=\"hcid[]\" multiple>"; //onchange="viewItemsGroup();"
    $hcid_arr = explode(",", $hcid);
    while (!$rs_kelas->EOF) {
      $selected = '';
      if(!empty($hcid_arr)){
        foreach ($hcid_arr as $k => $v) {
          if($v == $rs_kelas->fields['hcid']){
            $selected = 'selected';
          }
        }
        $kelas .= "<option value=".$rs_kelas->fields['hcid']." ".$selected.">".$rs_kelas->fields['class_name']."</option>";
      }else{
        $kelas .= "<option value=".$rs_kelas->fields['hcid'].">".$rs_kelas->fields['class_name']."</option>";
      }
      $rs_kelas->movenext();
    }
    $kelas     .="</select>";

		$rharga1   = $this->get_var('rharga1');
		$rharga2   = $this->get_var('rharga2');  
		$rs_principal    = $base->dbQuery("SELECT nama_pabrik, kode_pabrik FROM mst_pabrik ORDER BY nama_pabrik");
		$combo_principal = $rs_principal->getMenu2('principal',$principal,true,false,'',"id='principal' class='textbox'");
		
		$tpl->assign(array(
			'TITLE'              => $base->getLang('Setup Harga Jual'),  
			'TIPE'               => $tipe,
			'VKEY'	           => $key,
			'Group Tarif'        => $base->getLang('Group Tarif'), 
			'Kelas'              => $base->getLang('Kelas'),
			'Range Harga'        => $base->getLang('Range Harga'),
			'CB_KELAS'           => $kelas,
			'SEARCH'             => $base->getLang('Cari Item'),
			'Views'              => $base->getLang('Views'),
			'Update Items'       => $base->getLang('Update Items'),
			'Tambah Item'        => $base->getLang('Tambah Item'), 
			'HIDE'               => ($fgid=='')?"style='display: none;'":"",
			'HIDE2'              => "style='display: none;'",
			'KODE ITEM'          => $base->getLang('Kode Item'), 
			'NAMA ITEM'          => $base->getLang('Nama Item'),
			'SATUAN'             => $base->getLang('SATUAN'),
			'HARGA STANDAR'      => $base->getLang('HARGA STANDAR'),
			'Principal'          => $base->getLang('Principal'),
			'VRHARGA1'           => $rharga1,
			'VRHARGA2'           => $rharga2, 
			'COMBO_PRINCIPAL'    => $combo_principal,
			'Apply To All Items In Group' => $base->getLang('Apply To All Items In Group'),
			'Update HNA'         => $base->getLang('Update HNA'),
			'Tampilkan update HNA yang belum disesuaikan' => $base->getLang('Tampilkan harga standar yang belum disesuaikan dengan harga standar terbaru'),
			'CHKHNA'             => ($update_hna=='t')? 'checked' : '',
			'SID'                => MYSID
		));
		
		if($bedaharga && is_array($bedaharga) && count($bedaharga) > 0)
			{				
				$arrkode_brg = "";
				foreach($bedaharga as $k => $v)
				{					
					foreach($v as $kk => $vv)
					{
						if($kk=='kode_brg')
						{
							$arrkode_brg .= ",'{$vv}',";
						}
					}
					$arrkode_brg = trim($arrkode_brg,',');
				}
				
				$addSQL = " AND b.kode_brg IN ($arrkode_brg)";
			}
			else
		$addSQL = ($key!='')?" AND (lower(b.nama_brg) LIKE lower('%{$key}%') OR lower(b.kode_brg) LIKE lower('%{$key}%'))":"";
		if($update_hna=='t') $addSQL .= " AND round(h.hna::numeric,0) <> round(b.hna::numeric,0)";//icep
            
		if(($rharga1!='') && ($rharga2!=''))
		{
			$addSQL .= " AND (h.hna>={$rharga1} AND h.hna<={$rharga2})";
		}
		if($principal!='')
		{
			$addJOIN = " INNER JOIN mst_pabrik c ON(c.kode_pabrik=b.kode_pabrik AND c.kode_pabrik='$principal')";
		}

		// Setting PPN Menambah Margin Atau Tidak, Jika True Maka Nambah Jika False Maka Tidak
		$cek_ppn_op = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'ppn_margin_rj'");
		$cek_ppn_ip = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'ppn_margin_ri'");

		if ($cek_ppn_op == 't')
			$addSELPPNOP = 'persenop';
		else
			$addSELPPNOP = '0';

		if ($cek_ppn_ip == 't')
			$addSELPPNIP = 'persenip';
		else
			$addSELPPNIP = '0';

		// if ($hcid == '-1')
  //           $addSQL .= " AND h.hcid <> 0 ";
  //       else
//            $addSQL .= " AND h.hcid = ".$hcid;

		if($hcid == -1){
      $addHCID = " AND h.hcid <> 0";
    }else{
      $addHCID = " AND h.hcid IN (".$hcid.") ";
    }

            
		if($fgid!='')
		{
			$sql = "SELECT h.*,b.nama_brg,b.kode_satuan, b.hna AS harga_baru, --(CASE WHEN h.hcid=0 THEN persenop ELSE persenip END) AS ppn_persen
						(CASE WHEN h.hcid=0 THEN $addSELPPNOP ELSE $addSELPPNIP END) AS ppn_persen, hc.class_name
						-- PF-252797-penyesuaian_tombol_update_HNA_agar_margin_auto_mengikuti_settingan_margin[AI] START
						, b.skid AS skid_barang
						-- PF-252797-penyesuaian_tombol_update_HNA_agar_margin_auto_mengikuti_settingan_margin[AI] END
					FROM mst_harga_perusahaan h
						INNER JOIN mst_barang b ON(h.kode_brg=b.kode_brg)
						INNER JOIN mst_golongan g ON (b.kode_golbrg=g.kode_golongan)
						LEFT JOIN hotel_class hc ON (h.hcid = hc.hcid)
						{$addJOIN}
					WHERE b.is_aktif=true and h.fgid={$fgid} {$addSQL} {$addHCID} AND h.periode_id = ".$periode_id."
					ORDER BY b.nama_brg";
			
			if(!empty($this->P))	$arr=$this->P;
			else if(!empty($this->Q))	$arr=$this->Q;
			foreach($arr as $k => $v){
					if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
			}  
			$link .= $add_link;
			// echo "<pre>".$sql."</pre>";
			//print_r($link);
			
			global $QUERY_STRING;
			$QUERY_STRING = $link; 
			
			$p = new TeraNavbar($base,'row');
			$p->show_page_num=false;
			$maxnum = 20;
			$rs = $p->Execute($sql,$maxnum,$maxnum);
			$l = "";
			$links = $p->getlinks("all", "on");
			for ($y = 0; $y < count($links); $y++)
			{
				$l .= $links[$y] . "&nbsp;&nbsp;";
			}
			$tpl->assign('PREVNEXT',$l);
			if($rs->EOF)
			{
				$tpl->assign(array(
					  'row'   => '<tr><td align="left" colspan="8">Tidak ada data</td></tr>',
					  'HIDE2' => 'style="display: none;"'));
			}
			else
			{
				$tpl->assign('HIDE2','');
			}
			
			// PF-252797-penyesuaian_tombol_update_HNA_agar_margin_auto_mengikuti_settingan_margin[AI] START
			// Master margin jual (Setup Margin Jual) untuk periode & group tarif terpilih, dikelompokkan per tipe tarif & kelas
			$range_margin_master = array();
			$rs_margin_master = $base->dbQuery("SELECT a.skid, a.hcid, a.margin, b.batas_bawah, b.batas_atas
					FROM mst_margin_obat_kelas a
						INNER JOIN range_harga b ON (a.rhid = b.rhid)
					WHERE a.periode_id = ".intval($periode_id)." AND a.fgid = ".intval($fgid)."
					ORDER BY a.skid, a.hcid, b.batas_bawah");
			while(!$rs_margin_master->EOF)
			{
				$range_margin_master[$rs_margin_master->fields['skid']][$rs_margin_master->fields['hcid']][] = array(
					'batas_bawah' => $rs_margin_master->fields['batas_bawah'],
					'batas_atas'  => $rs_margin_master->fields['batas_atas'],
					'margin'      => $rs_margin_master->fields['margin'],
				);
				$rs_margin_master->moveNext();
			}
			// PF-252797-penyesuaian_tombol_update_HNA_agar_margin_auto_mengikuti_settingan_margin[AI] END

			$no=1*$arr['row']*20;
			$id=0;
			$nobedaharga = 0;
			while(!$rs->EOF)
			{
				// PF-252797-penyesuaian_tombol_update_HNA_agar_margin_auto_mengikuti_settingan_margin[AI] START
				$harga_standar_baru = $bedaharga[$nobedaharga]['kode_brg']==$rs->fields['kode_brg'] ? number_format(($bedaharga[$nobedaharga]['harga_beli']*$rs->fields['persenhna']/100)+$bedaharga[$nobedaharga]['harga_beli'],0,'','') : number_format($rs->fields['harga_baru'],0,'','');

				// Margin master sesuai tipe tarif item, kelas baris, dan range Harga Standar Terbaru (kosong = belum disetting)
				$margin_master = '';
				if(isset($range_margin_master[$rs->fields['skid_barang']][$rs->fields['hcid']]))
				{
					foreach($range_margin_master[$rs->fields['skid_barang']][$rs->fields['hcid']] as $range_margin)
					{
						if(floatval($harga_standar_baru) >= floatval($range_margin['batas_bawah']) && floatval($harga_standar_baru) <= floatval($range_margin['batas_atas']))
						{
							$margin_master = floatval($range_margin['margin']);
							break;
						}
					}
				}
				// PF-252797-penyesuaian_tombol_update_HNA_agar_margin_auto_mengikuti_settingan_margin[AI] END
				$harga_margin = $rs->fields['hna']+$rs->fields['margin_rp'];
				$nama_user = $base->dbGetOne("SELECT name_real from person where pid=".$rs->fields['modify_id']);
				$tpl->assignDynamic('row',array(
					'VNO' 	       => "<img src='images/mark1.gif' border='0' style='cursor :pointer;' onclick='removeItem(".$rs->fields['mhpid'].",$id);'>",  
					'VID'            => $id++, 
					'VKODE'	       => $rs->fields['kode_brg'],
					'VMHPID'         => $rs->fields['mhpid'],
					'VITEM_NAME'     => $rs->fields['nama_brg'],
					'VSATUAN'	       => $rs->fields['kode_satuan'],
					'VHARGADSR'      => number_format($rs->fields['hna'],0,'',''),
					// PF-252797-penyesuaian_tombol_update_HNA_agar_margin_auto_mengikuti_settingan_margin[AI] START
					'VHARGA_STANDAR_BARU' => $harga_standar_baru,
					'VMARGIN_MASTER'      => $margin_master,
					// PF-252797-penyesuaian_tombol_update_HNA_agar_margin_auto_mengikuti_settingan_margin[AI] END
					//'VHARGA_STANDAR_BARU' => number_format($rs->fields['harga_baru'],0,'',''),
					'VMARGIN_PERSEN' => $rs->fields['margin_persen'],
					'VMARGIN_RP'     => $rs->fields['margin_rp'],
					'VSELLING'       => $rs->fields['selling'],
					'VCLASSNAME'     => $rs->fields['class_name'],
					'VHARGA_MARGIN'  => $harga_margin,
					'VPPN_PERSEN'    => $rs->fields['ppn_persen'],
					'VUSER'    => $nama_user."<br>".$rs->fields['modify_time'],
					'VPPN_RP'        => ($rs->fields['ppn_persen']/100)*$harga_margin,
					'LEGEND'         => (number_format($rs->fields['hna'],0,'','')!=number_format($rs->fields['harga_baru'],0,'',''))?'class="red"':($bedaharga[$nobedaharga]['kode_brg']==$rs->fields['kode_brg'] ? 'class="red"' : ""),
					//'LEGEND'         => (number_format($rs->fields['hna'],0,'','')!=number_format($rs->fields['harga_baru'],0,'',''))?'class="red"':"",
				));
				$nobedaharga++;
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		else
		{
			$tpl->assign(array('row'=>'<tr><td colspan="8">&nbsp;</td></tr>','PREVNEXT'=>''));
			
		}    
		//print_r($tpl);// $tpl; 
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_list_tarif_perusahaan ($base) /*{{{*/
    {
        #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

        $tpl = $base->_get_tpl('list_tarif_perusahaan.html');

        $fgid        = $this->get_var('fgid', -1);
        $hcid        = $this->get_var('hcid', -1);
		$kode_obat   = $this->get_var('kode_obat');
        $tampil      = $this->get_var('tampil');
        $is_log      = $this->get_var('is_log');

        // Setting PPN Menambah Margin Atau Tidak, Jika True Maka Nambah Jika False Maka Tidak
		$cek_ppn_op = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'ppn_margin_rj'");
		$cek_ppn_ip = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'ppn_margin_ri'");

		if ($cek_ppn_op == 't')
			$addSELPPNOP = 'persenop';
		else
			$addSELPPNOP = '0 AS persenop';

		if ($cek_ppn_ip == 't')
			$addSELPPNIP = 'persenip';
		else
			$addSELPPNIP = '0 AS persenip';

        $sql_brg     = "SELECT nama_brg, kode_satuan, hna, $addSELPPNOP, $addSELPPNIP, marginop, marginip FROM mst_barang WHERE kode_brg = '{$kode_obat}' LIMIT 1";
        $rs_brg      = $base->dbQuery($sql_brg);

        $nama_obat   = $rs_brg->fields['nama_brg'];
        $kode_satuan = $rs_brg->fields['kode_satuan'];
        $harga_standar = $rs_brg->fields['hna'];
        $harga_standar = number_format($harga_standar, 0, '', '');

        $curr_periode_id = $base->dbgetone("SELECT MAX(periode_id) FROM periode_tarif WHERE periode_start <= NOW()");
		$periode_id = $this->get_var('periode_id', $curr_periode_id);
		$sql4 = "SELECT periode_name || ' [Start : ' || TO_CHAR(periode_start, 'dd-Mon-yyyy hh24:mi:ss') || ']', periode_id
			 	FROM periode_tarif
			 	ORDER BY periode_start DESC";
		$rs4  = $base->dbQuery($sql4);
		$cmb_periode = $rs4->getMenu2('periode_id', $periode_id, false, false, 0, 'id="periode_id" class="textbox" onchange="tampil_data();"');

        $rs_group = $base->dbQuery("(SELECT 'ALL' AS fgname, -1 AS fgid) UNION ALL (SELECT fgname, fgid FROM firm_group ORDER BY fgname)");
        $tipe     = $rs_group->getMenu2('fgid', $fgid, false, false, '', 'id="fgid" class="textbox" onChange="tampil_data();"');

        $rs_kelas = $base->dbQuery("((SELECT 'ALL' AS class_name, -1 AS hcid) UNION ALL
        							(SELECT 'INPATIENT ONLY' AS class_name, -2 AS hcid)) UNION ALL
        							(SELECT class_name, hcid FROM hotel_class WHERE is_delete='f' OR is_delete IS NULL ORDER BY class_name)");
        $kelas    = $rs_kelas->getMenu2('hcid', $hcid, false, false, '', 'id="hcid" class="textbox" onChange="tampil_data();"');

        $tpl->assign(array(
              'TITLE'            	=> $base->getLang('Setup Harga Perusahaan'),
              'Periode' 		 	=> $base->getLang('Periode'),
			  'CMBPERIODE' 		 	=> $cmb_periode,
			  'PERIODE_ID' 		 	=> $periode_id,
              'Group Perusahaan'	=> $base->getLang('Group Perusahaan'),
              'Kelas'            	=> $base->getLang('Kelas'),
              'Kode Obat'        	=> $base->getLang('Kode Barang'),
              'Nama Obat'        	=> $base->getLang('Nama Barang'),
              'Kode Satuan'      	=> $base->getLang('Kode Satuan'),
              'Principal'        	=> $base->getLang('Principal'),
              'Harga Dasar'      	=> $base->getLang('Harga Dasar'),
              'Save'             	=> $base->getLang('Save'),
              'CB_GROUP'         	=> $tipe,
              'CB_KELAS'         	=> $kelas,
              'VKODE_OBAT'       	=> $kode_obat,
              'VNAMA_OBAT'       	=> $nama_obat,
              'VKODE_SATUAN'     	=> $kode_satuan,
              'VHARGA_DASAR'     	=> $harga_standar,
              'VMARGIN_PERSEN'   	=> 0,
              'VMARGIN_RP'       	=> 0,
              'VSELLING_OP'      	=> (($rs_brg->fields['persenop'] / 100) * $harga_standar) + $harga_standar,
              'VSELLING_IP'      	=> (($rs_brg->fields['persenip'] / 100) * $harga_standar) + $harga_standar,
              'VHARGA_MARGIN'    	=> $harga_standar,
              'VPPN_OP_PERSEN'   	=> $rs_brg->fields['persenop'],
              'VPPN_IP_PERSEN'   	=> $rs_brg->fields['persenip'],
              'VPPN_OP_RP'       	=> ($rs_brg->fields['persenop'] / 100) * $harga_standar,
              'VPPN_IP_RP'       	=> ($rs_brg->fields['persenip'] / 100) * $harga_standar,
              'SID'       		 	=> MYSID,
              'ISLOG'				=> $is_log,
        ));

        if ($tampil == 'yes') {
            if (($fgid != '-1') && ($hcid != '-1') && ($hcid != '-2')) {
                $sql_view = "SELECT * FROM mst_harga_perusahaan WHERE fgid = {$fgid} AND hcid = {$hcid} AND kode_brg = '{$kode_obat}' AND periode_id = {$periode_id} LIMIT 1";
                $rs_view  = $base->dbQuery($sql_view);

                if (!$rs_view->EOF) {
                    if ($harga_standar == $rs_view->fields['hna'])//jika tidak terjadi perubahan harga maka tampilkan margin,
                    { //jika tidak maka margin diset nol agar user tahu margin harga baru blum diset
                        $tpl->assign(array(
                          	'VHARGA_DASAR'   	=> $rs_view->fields['hna'],
                          	'VMARGIN_PERSEN'	=> $rs_view->fields['margin_persen'],
                          	'VMARGIN_RP'     	=> $rs_view->fields['margin_rp'],
                          	'VSELLING_IP'    	=> ($hcid == '0') ? '0' : $rs_view->fields['selling'],
                          	'VSELLING_OP'    	=> ($hcid == '0') ? $rs_view->fields['selling'] : '0',
                    	));
                    }
                }
            }
        }

        $this->tpl = $tpl;
    } /*}}}*/

	function sub_html_result($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('tarif_perusahaan_list_ajax.html');
		$this->_static_vars_penjamin($tpl,$base);
		$tpl->DefineDynamicBlock('row');

		$tpl->assign(array(
			'SID'   => MYSID,
            'SEARCH'    =>$base->getLang('Cari Barang'),
            'GRUPID'    => $this->get_var('fgid')
			));
		
		$hcid = $this->get_var('fgid');

		if($this->get_var('fgid')!="")
		{				
			$groupid = $this->get_var('fgid');
			$sql = "SELECT h.*,b.nama_brg,b.kode_satuan,b.harga_dasar 
							FROM mst_harga_perusahaan h
									JOIN firm_group f ON(h.fgid=f.fgid)
									LEFT JOIN mst_barang b ON(h.kode_brg=b.kode_brg)
							WHERE h.fgid=$groupid ";
			#echo $sql;
			
			$rss= $base->db->Execute($sql);
			$count_row= $rss->RecordCount();
			
			$p = new TeraNavbar($base);
			$base->kcfg['maxnum'] = 30;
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
			
			$num = $this->Q['row']*($base->kcfg['maxnum']+3);			
			$no = '1';

			if($rs->EOF)
			{
				$tpl->assign('row','<input type="hidden" name="r_kosong" id="r_kosong" value="1" />');
			}
			$parent_name = '';
			
			while(!$rs->EOF)
			{			
					$nomin = $no - 1;			
					$tpl->assignDynamic('row',array(
						  'SID'   		  => MYSID,
						  'VNO' 		  => "<img src='images/mark1.gif' border='0' style='cursor :pointer;' onclick=''>",
						  'VKODE'		  => $rs->fields['kode_brg'],
						  'VITEM_NAME'	  => $rs->fields['nama_brg'],
						  'VSATUAN'		  => $rs->fields['kode_satuan'],
						  'VHARGADSR'	  => '<input type="text" name="harga_dasar[]" id="harga_dasar" size="6" value="'.$rs->fields['harga_dasar'].'" style="text-align:right;" readonly/>',
						  'VMARGIN_OP'	  => '<input type="text" name="persenop[]" size="6" id="persenop" value="'.$rs->fields['persenop'].'" style="text-align:right;" onkeyup="UbahMargOP('.$nomin.')"/>',
						  'VMARGIN_IP'	  => '<input type="text" name="persenip[]" size="6" id="persenip" value="'.$rs->fields['persenip'].'" style="text-align:right;"  onkeyup="UbahMargIP('.$nomin.')"/>',
						  'VMARGIN_OP_RP' => '<input type="text" name="hargaop[]" size="6" id="hargaop" value="'.$rs->fields['hargaop'].'" style="text-align:right;"  onkeyup="UbahHargOP('.$nomin.')"/>',
						  'VMARGIN_IP_RP' => '<input type="text" name="hargaip[]" size="6" id="hargaip" value="'.$rs->fields['hargaip'].'" style="text-align:right;"  onkeyup="UbahHargIP('.$nomin.')"/>',
						  'VSELLING_OP'	  => '<input type="hidden" name="kode_brg[]" id="kode_brg" value="'.$rs->fields['kode_brg'].'" /><input type="hidden" name="hsellingop[]" id="hsellingop" value="'.$rs->fields['sellingop'].'"/><input type="text" name="sellingop[]" size="6" id="sellingop" value="'.$rs->fields['sellingop'].'" style="text-align:right;" onkeyup="UbahSellOP('.$nomin.')"/>',
						  'VSELLING_IP'	  => '<input type="hidden" name="hsellingip[]" id="hsellingip" value="'.$rs->fields['sellingip'].'"/><input type="text" name="sellingip[]" size="6" id="sellingip" value="'.$rs->fields['sellingip'].'" style="text-align:right;" onkeyup="UbahSellIP('.$nomin.')"/>',
						));
					$tpl->parseConcatDynamic('row');
					$rs->moveNext();
					$no++;
			}
		}
        else
        {
            $tpl->assign('row','<tr><td colspan="10">&nbsp;</td></tr>');
        }
        //print_r($tpl);
        //die;
		$this->tpl = $tpl;
	}/*}}}*/
    
    function sub_cari_barang($base)/*{{{*/
	{
	   $tpl = $base->_get_tpl('tarif_perusahaan_list_cari_brg.html');
	   $tpl->DefineDynamicBlock('row');
        
       if($this->get_var('fgid')!="")
			{				
				$groupid = $this->get_var('fgid');
                $namabrg = $this->get_var('namabrg');
				$sql = "SELECT h.*,b.nama_brg,b.kode_satuan,b.harga_dasar FROM mst_harga_perusahaan h
									JOIN firm_group f ON(h.fgid=f.fgid)
									LEFT JOIN mst_barang b ON(h.kode_brg=b.kode_brg)
									WHERE h.fgid=$groupid
                                    AND b.nama_brg ILIKE '%{$namabrg}%'";
				#echo $sql;
				
				/*$rss= $base->db->Execute($sql);
                
				$count_row= $rss->RecordCount();
				
				$p = new TeraNavbar($base);
				$base->kcfg['maxnum'] = 30;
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
				
				$num = $this->Q['row']*($base->kcfg['maxnum']+3);*/			
				$no = 1;
                
                $rs = $base->dbquery($sql); 
	
				if($rs->EOF)
				{
					$tpl->assign('row','<input type="hidden" name="r_kosong" id="r_kosong" value="1" />');
				}
				$parent_name = '';
				
				while(!$rs->EOF)
				{						
						/*$tpl->assignDynamic('row',array(
									'SID'   			=> 	MYSID,
									'VNO' 				=>	$no,
									'VKODE'		=>  $rs->fields['kode_brg'],
									'VITEM_NAME'		=>	$rs->fields['nama_brg'],
									'VSATUAN'				=>	$rs->fields['kode_satuan'],
									'VHARGADSR'			=> '<input type="text" name="harga_dasar[]" id="harga_dasar" size="6" value="'.$rs->fields['harga_dasar'].'" style="text-align:right;" readonly/>',
									'VSELLING_OP'				=>	'<input type="hidden" name="kode_brg[]" id="kode_brg" value="'.$rs->fields['kode_brg'].'" /><input type="hidden" name="hsellingop[]" id="hsellingop" value="'.$rs->fields['sellingop'].'"/><input type="text" name="sellingop[]" size="6" id="sellingop" value="'.$rs->fields['sellingop'].'" style="text-align:right;"/>',
									'VSELLING_IP'		=>	'<input type="hidden" name="hsellingip[]" id="hsellingip" value="'.$rs->fields['sellingip'].'"/><input type="text" name="sellingip[]" size="6" id="sellingip" value="'.$rs->fields['sellingip'].'" style="text-align:right;"/>',
									'VMARGIN_OP'				=>	'<input type="text" name="persenop[]" size="6" id="persenop" value="'.$rs->fields['persenop'].'" style="text-align:right;"/>',
									'VMARGIN_IP'		=>	'<input type="text" name="persenip[]" size="6" id="persenip" value="'.$rs->fields['persenip'].'" style="text-align:right;"/>',
									'VMARGIN_OP_RP'				=>	'<input type="text" name="hargaop[]" size="6" id="hargaop" value="'.$rs->fields['hargaop'].'" style="text-align:right;"/>',
									'VMARGIN_IP_RP'		=>	'<input type="text" name="hargaip[]" size="6" id="hargaip" value="'.$rs->fields['hargaip'].'" style="text-align:right;"/>',
                                    
									
							));
						$tpl->parseConcatDynamic('row');*/
                        
                        //$rs->fields['nama_brg'] = str_($namabrg, "<b>".$namabrg."</b>", $namabrg);
                        
                        $VNO           = $no;
						$VKODE		   =  $rs->fields['kode_brg'];
						$VITEM_NAME	   =	$rs->fields['nama_brg'];
						$VSATUAN	   =	$rs->fields['kode_satuan'];
						$VHARGADSR	   = '<input type="text" name="harga_dasar[]" id="harga_dasar" size="6" value="'.$rs->fields['harga_dasar'].'" style="text-align:right;" readonly/>';
						$VSELLING_OP   = '<input type="hidden" name="kode_brg[]" id="kode_brg" value="'.$rs->fields['kode_brg'].'" /><input type="hidden" name="hsellingop[]" id="hsellingop" value="'.$rs->fields['sellingop'].'"/><input type="text" name="sellingop[]" size="6" id="sellingop" value="'.$rs->fields['sellingop'].'" style="text-align:right;"/>';
						$VSELLING_IP   = '<input type="hidden" name="hsellingip[]" id="hsellingip" value="'.$rs->fields['sellingip'].'"/><input type="text" name="sellingip[]" size="6" id="sellingip" value="'.$rs->fields['sellingip'].'" style="text-align:right;"/>';
						$VMARGIN_OP	   = '<input type="text" name="persenop[]" size="6" id="persenop" value="'.$rs->fields['persenop'].'" style="text-align:right;"/>';
						$VMARGIN_IP	   = '<input type="text" name="persenip[]" size="6" id="persenip" value="'.$rs->fields['persenip'].'" style="text-align:right;"/>';
						$VMARGIN_OP_RP = '<input type="text" name="hargaop[]" size="6" id="hargaop" value="'.$rs->fields['hargaop'].'" style="text-align:right;"/>';
						$VMARGIN_IP_RP = '<input type="text" name="hargaip[]" size="6" id="hargaip" value="'.$rs->fields['hargaip'].'" style="text-align:right;"/>';
                        
                        $html .= "
                        <tr> 
                            <td align=\"center\">{$VNO}&nbsp;</td>
                            <!--td align=\"center\">{$VKODE}&nbsp;</td-->
                            <td align=\"left\">{$VITEM_NAME}&nbsp;</td>
                            <td align=\"center\">{$VSATUAN}</a>&nbsp;</td>
        		            <td align=\"right\">{$VHARGADSR}</td>					
                            
                            <td align=\"right\">{$VMARGIN_OP}&nbsp;</td>
                            <td align=\"right\">{$VMARGIN_IP}&nbsp;</td>
                            <td align=\"right\">{$VMARGIN_OP_RP}&nbsp;</td>
                            <td align=\"right\">{$VMARGIN_IP_RP}&nbsp;</td>	
                            <td align=\"right\">{$VSELLING_OP}&nbsp;</td>
                            <td align=\"right\">{$VSELLING_IP}&nbsp;</td>	
                        </tr>";
						
                        $rs->moveNext();
						$no++;
				}
			} 
       
       //$this->tpl = $tpl;
       die($html);
	}/*}}}*/
    
	function sub_addnew_group($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('group_perusahaan_add.html');
		$tpl->assign(array(
			'SID'   => MYSID,
			'tambah_firm' =>$base->getLang('Tambah Group Perusahaan'),
			'firm_name' =>$base->getLang('Nama Group'),
			'price_notes' =>$base->getLang('Catatan Harga'),
			'SIMPAN' =>$base->getLang('Simpan'),
			'DISABLE' => '',
			'ONE' => ''
		));
		
		if($this->get_var('ok')=='1')
		{
			$sql = "SELECT fgname,create_id,modify_id,price_notes FROM firm_group WHERE 2=1";
			$rs = $base->dbquery($sql);
	
			$record = array();
			$record['fgname'] = $this->get_var('fgname');
			$record['create_id'] = $_SESSION['userdata']->pid;
			$record['modify_id'] = $record['create_id'];
			$record['price_notes'] = $this->get_var('price_notes');
			
			$sqli = $base->db->getInsertSQL($rs,$record);
	
			//echo $sqli;exit;
			$ret = $base->array_trans_execute(array($sqli));
	
			if ($ret == '')
			{
				$tpl->assign('ONE','OK. Please wait ...<script>window.opener.location.replace(\'index.php?mod=tarif_perusahaan&cmd=tarif_perusahaan_list&'.MYSID.'\')</script><script>window.close();</script>');
			}
			else //error
			{
				$tpl->assign('ONE',$ret);
			}	
		}		
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_addnew_item($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('item_perusahaan_add.html');
		$tpl->DefineDynamicBlock('row');
		//$base->db->debug =true;
        $kel_brg       = $this->get_var('kel_brg', -1);
		$kode_golongan = $this->get_var('kode_golongan', -1);
        $kode_pabrik   = $this->get_var('kode_pabrik',-1);
		$nama          = $this->get_var('nama');
		$periode_id		= $this->get_var('periode_id');
        $fgid          = $this->get_var('fgid');
        $hcid          = $this->get_var('hcid'); 
		$ci            = $base->dbQuery("(select 'ALL' as kel_brg, '-1' as coa_inv) UNION ALL (SELECT kel_brg, REPLACE(kel_brg, '&', '||') AS coa_inv FROM mst_kel_brg ORDER BY kel_brg)");                        
		$cat           = $ci->getMenu2('kel_brg', $kel_brg, false, false, '-1', 'id="kel_brg" class="textbox"');
	    $rharga1       = $this->get_var('rharga1');
        $rharga2       = $this->get_var('rharga2');
        $askes         = $this->get_var('askes');

        $gi = $base->dbQuery("(select 'ALL' as golongan, '-1' as kode_golongan) 
                              UNION ALL 
                              (SELECT golongan,kode_golongan FROM mst_golongan WHERE is_log='f' OR is_log IS NULL ORDER BY golongan)"); // kategori item
		$gol = $gi->getMenu2('kode_golongan', $kode_golongan, false, false, '-1', 'id="kode_golongan" class="textbox"');
		
        $principal = $base->dbQuery("(SELECT 'ALL' AS nama_pabrik, '-1' AS kode_pabrik)
                                      UNION ALL 
                                     (SELECT nama_pabrik, kode_pabrik FROM mst_pabrik ORDER BY nama_pabrik)");
        
		$tpl->assign(array(
				'SID'              => MYSID,
				'KATEGORI'         => $cat,
				'GOLONGAN'         => $gol,
                'CB_PRINCIPAL'     => $principal->getMenu2('kode_pabrik',$kode_pabrik,false,false,'id="kode_pabrik"'),
                'TIPE'	           => $tipe,
                'kel_brg'	       => $kel_brg,
                'kode_golongan'	   => $kode_golongan,
				'VPERIODE_ID'	   => $periode_id,
                'VFGID'            => $fgid,
                'VHCID'            => $hcid, 
                'VKEY'             => $nama,
                'VRHARGA1'         => $rharga1,
                'VRHARGA2'         => $rharga2, 
                'CENTANG'          => ($askes=='on')?"checked='checked'":"", 
				'TITLE_ITEM_LIST'  => $base->getLang('Tambah & Setting Harga Jual'),
                'Margin Persen'    => $base->getLang('Margin Persen'),
				'kategori_item'    => $base->getLang('Kategori Item'),
				'golongan_item'    => $base->getLang('Golongan Item'),
                'Range Harga'      => $base->getLang('Range Harga'),
                'Principal'        => $base->getLang('Principal'),
                'All Selected Items' => $base->getLang('All Selected Items'),
				'item_name'        => $base->getLang('Nama Item'),
				'Save'             => $base->getLang('save'),
				'close_window'     => $base->getLang('Tutup')." Window",
				'KODE'             => $base->getLang('Kode'),
                'KODE ITEM'        => $base->getLang('KODE ITEM'), 
				'NAMA ITEM'        => $base->getLang('Nama Item'),
				'SATUAN'           => $base->getLang('Satuan'),
				'HARGA STANDAR'    => $base->getLang('Harga Standar'),				
				'PREVNEXT'         => '',
				'set'              => $base->getLang('Set'),
				'reset'            => $base->getLang('Reset'),
				'CHECK'            => '',
				'VNO'              => '',
				'VKODE'            => '',
				'VITEM_NAME'       => '',
				'VSATUAN'          => '',
				'VHARGADSR'        => '',
                'Apply To All Items' => $base->getLang('Apply To All Items')
		));
		
		if($this->get_var('bview')=='ok')
		{
			$addsql = '';
            $addsql2 = '';
			if($kel_brg!='-1' && $kel_brg!='')
			{
				$kel_brg = str_replace('||', '&', $kel_brg);
				$addsql .= " AND c.kel_brg='$kel_brg'";
			}
			
			if($kode_golongan!='-1' && $kode_golongan!='')
			{
				$addsql .= " AND g.kode_golongan='$kode_golongan'";
			}
			
			if($nama!='')
			{
				$addsql .= " AND lower(b.nama_brg) LIKE lower('%".$nama."%')";
			}
            
           /* if($askes=='on') 
            {
                $addsql .=" AND is_askes='t'";
            }
            else
            {
                $addsql .=" AND (is_askes='f' OR is_askes IS NULL)";
            }*/
            
            if($kode_pabrik!='-1') 
            {
                $addsql .=" AND b.kode_pabrik='{$kode_pabrik}'";
            }
            
            
            if(($rharga1!='') && ($rharga2!=''))
            {
                $addsql2 = " AND ((CASE WHEN {$hcid}=0 THEN b.hna+((b.persenop/100)*b.hna) ELSE b.hna+((b.persenip/100)*b.hna) END) BETWEEN {$rharga1} AND {$rharga2}+1)";
            }
            
			
			$sql = "SELECT b.kode_brg,b.nama_brg,b.kode_satuan,b.hna, b.persenop, b.persenip, b.hna,
                            (CASE WHEN {$hcid}=0 THEN b.persenop ELSE b.persenip END) AS ppn,
                           (CASE WHEN {$hcid}=0 THEN b.hna+((b.persenop/100)*b.hna) ELSE b.hna+((b.persenip/100)*b.hna) END) AS harga_standar1
                    FROM mst_barang b
						LEFT JOIN mst_kel_brg c ON (b.kel_brg=c.kel_brg)
					    INNER JOIN mst_golongan g ON (b.kode_golbrg=g.kode_golongan) 
                    WHERE b.kode_brg <> 'OBT00000' AND 
							b.kode_brg NOT IN (SELECT kode_brg FROM mst_harga_perusahaan WHERE fgid=$fgid AND hcid=$hcid AND periode_id = ".$periode_id.") 
							$addsql $addsql2
                    ORDER BY b.nama_brg";
				
				if(!empty($this->P))	$arr=$this->P;
        		else if(!empty($this->Q))	$arr=$this->Q;
        		foreach($arr as $k => $v){
        	      		if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
        	  	}
        		$link .= $add_link;
        	 	
        		//print_r($link);
        		
        		global $QUERY_STRING;
        	 	$QUERY_STRING = $link; 
        		
        		$p = new TeraNavbar($base,'row');
        		$p->show_page_num=false;
        	    $maxnum = 50;
        		$rs = $p->Execute($sql,$maxnum,$maxnum);
        		$l = "";
        		$links = $p->getlinks("all", "on");
        		for ($y = 0; $y < count($links); $y++)
        		{
        			$l .= $links[$y] . "&nbsp;&nbsp;";
        		}
        		$tpl->assign('PREVNEXT',$l);
        	
        		$no=1*$arr['row']*50;
				if($rs->recordCount()<1)
				{
					$tpl->assign('row','<tr><td colspan="8">'.$base->getLang('Data tidak ditemukan').'</td></tr>');
				}
				$parent_name = '';
				
				$id = 0;
				if($hcid == 0){
					$cek_ppn = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'ppn_margin_rj'");
				}else{
					$cek_ppn = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'ppn_margin_ri'");
				}
//				echo $cek_ppn.'tes';
				while(!$rs->EOF)
				{				
				    if($hcid=='0')
                    {
                        $harga_standar = $rs->fields['harga_standar1'];
                        $harga_standar = number_format($harga_standar,0,'','');
                    }
                    else
                    {
                        $harga_standar = $rs->fields['hna']+(($rs->fields['persenip']/100)*$rs->fields['hna']);
                        $harga_standar = number_format($harga_standar,0,'','');
                    }
				    
                    $selling       = $harga_standar;
                    $harga_standar = $rs->fields['hna'];
                    $harga_standar = number_format($harga_standar,0,'','');
                    
					$tpl->assignDynamic('row',array(
							'SID'   	 => MYSID,
							'VNO' 		 => $no,
                            'VID'        => $id++,   
							'VKODE_BRG'	 => trim($rs->fields['kode_brg']),
							'VITEM_NAME' => $rs->fields['nama_brg'],
							'VSATUAN'	 => $rs->fields['kode_satuan'],
							'VHARGADSR'	 => $harga_standar,
                            'VSELLING'   => $selling,
                            'VPPN'       => ($cek_ppn == 't') ? $rs->fields['ppn'] : 0,
						));
					$tpl->parseConcatDynamic('row');
					$rs->moveNext();
					$no++;
				}

			$tpl->assign(array('JML' => $jml));

			}
            else
            {
                $tpl->assign('row','');
            }
		$this->tpl = $tpl;
	}/*}}}*/
    
    function sub_act_add_items($base)/*{{{*/
    {
        $pid              = $_SESSION['userdata']->pid;
		
        $periode_id			= $this->get_var('periode_id');		
		$periode_start 		= $base->dbgetone("SELECT periode_start FROM periode_tarif WHERE periode_id = ".$periode_id);
		$is_active 			= $base->dbgetone("SELECT is_active FROM periode_tarif WHERE periode_id = ".$periode_id);

        $fgid             = $this->get_var('fgid');
        $hcid             = $this->get_var('hcid',0);
        $kode_brg         = $this->get_var('kode_brg');
        $nama_brg         = $this->get_var('nama_brg');
        $is_cek           = $this->get_var('is_cek');
        $all_data         = $this->get_var('all_data');
        $all_selected     = $this->get_var('all_selected2');
        $rharga1          = $this->get_var('rharga_1');
        $rharga2          = $this->get_var('rharga_2');
        $harga_dasar      = $this->get_var('harga_dasar');
        $margin_persen    = $this->get_var('margin_persen');
        $margin_rp        = $this->get_var('margin_rp');
        $selling          = $this->get_var('selling');
        $hmargin_persen   = $this->get_var('hmargin_persen2','0');
        $hmargin_rp       = $this->get_var('hmargin_rp2','0');
        $askes            = $this->get_var('is_askes');
        //$base->db->debug  = true;
        $base->db->beginTrans();
        $ok = true;
      
        if($all_data=='yes')
        {
            $addsql2 = "";
            if($askes=='on')
            {
                $addsql2 = " AND is_askes='t'";
            }
            else
            {
                $addsql2 = " AND (is_askes='f' OR is_askes IS NULL)";
            }
            $sql = "SELECT b.kode_brg, b.hna,
                           (CASE WHEN {$hcid}=0 THEN b.persenop ELSE b.persenip END) AS ppn, 
                           (CASE WHEN {$hcid}=0 THEN b.hna+((b.persenop/100)*b.hna) ELSE b.hna+((b.persenip/100)*b.hna) END) AS harga_dasar
                    FROM mst_barang b
						LEFT JOIN mst_kel_brg c ON (b.kel_brg=c.kel_brg)
					    INNER JOIN mst_golongan g ON (b.kode_golbrg=g.kode_golongan AND (g.is_log='f' OR g.is_log IS NULL)) 
                    WHERE b.kode_brg<> 'OBT00000' AND b.kode_brg NOT IN(SELECT kode_brg FROM mst_harga_perusahaan WHERE fgid=$fgid AND hcid=$hcid) {$addsql2}
                    ORDER BY b.nama_brg";
            
            $rs = $base->dbQuery($sql);
            
            while(!$rs->EOF)
            {
                if(!$ok) break;
                //selling IP
                if(($hmargin_persen=='0') && ($hmargin_rp=='0'))
                {
                    $selling       = number_format($rs->fields['harga_dasar'],0,'','');
                    $persen_margin = 0;
                    $rp_margin     = 0;
                }
                elseif($hmargin_persen=='0')
                {
                    $harga_margin  = $rs->fields['hna']+$hmargin_rp;
                    $persen_margin = number_format(($hmargin_rp/$rs->fields['hna'])/100,2,'.','');
                    $rp_margin     = $hmargin_rp;
                    $selling       = $harga_margin + ($harga_margin * ($rs->fields['ppn']/100));
                    $selling       = number_format($selling,0,'','');
                }
                else
                {
                    $persen_margin = $hmargin_persen;
                    $rp_margin     = ($hmargin_persen/100)*$rs->fields['hna'];
                    $harga_margin  = $rs->fields['hna']+(($hmargin_persen/100)*$rs->fields['hna']);
                    $rp_margin     = number_format($rp_margin,0,'','');
                    $selling       = $harga_margin + ($harga_margin * ($rs->fields['ppn']/100));
                    $selling       = number_format($selling,0,'','');
                }
                
                $sql="INSERT INTO mst_harga_perusahaan(fgid, hcid, modify_id, create_id, kode_brg, 
														periode_id, periode_start, is_active,
														hna, selling, margin_persen, margin_rp) 
 					  VALUES ({$fgid},{$hcid},{$pid},{$pid},'".$rs->fields['kode_brg']."',
					  			".$periode_id.", '".$periode_start."', '".$is_active."',
					  			".number_format($rs->fields['harga_dasar'],0,'','').",".$selling.",".$persen_margin.",".$rp_margin.")"; 
	            $ok=$base->dbQuery($sql);
                $rs->movenext();
            }
         
        }
        elseif($all_selected=='yes')
        {
            $addsql2 = "";
            
            if($askes=='on')
            {
                $addsql2 = " AND is_askes='t'";
            }
            else
            {
                $addsql2 = " AND (is_askes='f' OR is_askes IS NULL)";
            }
            
            if(($rharga1!='') && ($rharga2!=''))
            {
                $addsql2 .= " AND ((CASE WHEN {$hcid}=0 THEN b.hna+((b.persenop/100)*b.hna) ELSE b.hna+((b.persenip/100)*b.hna) END) BETWEEN {$rharga1} AND {$rharga2}+1)";
            }
			
			$sql = "SELECT b.kode_brg, b.hna, 
                           (CASE WHEN {$hcid}=0 THEN b.persenop ELSE b.persenip END) AS ppn,
                           (CASE WHEN {$hcid}=0 THEN b.hna+((b.persenop/100)*b.hna) ELSE b.hna+((b.persenip/100)*b.hna) END) AS harga_dasar
                    FROM mst_barang b
						LEFT JOIN mst_kel_brg c ON (b.kel_brg=c.kel_brg)
					    INNER JOIN mst_golongan g ON (b.kode_golbrg=g.kode_golongan AND (g.is_log='f' OR g.is_log IS NULL)) 
                    WHERE b.kode_brg NOT IN(SELECT kode_brg FROM mst_harga_perusahaan WHERE fgid=$fgid AND hcid=$hcid) $addsql2
                    ORDER BY b.nama_brg";
            
            $rs = $base->dbQuery($sql);
            
            while(!$rs->EOF)
            {
                if(!$ok) break;
                //selling IP
                if(($hmargin_persen=='0') && ($hmargin_rp=='0'))
                {
                    $selling       = number_format($rs->fields['harga_dasar'],0,'','');
                    $persen_margin = 0;
                    $rp_margin     = 0;
                }
                elseif($hmargin_persen=='0')
                {
                    $harga_margin  = $rs->fields['hna']+$hmargin_rp;
                    $persen_margin = number_format(($hmargin_rp/$rs->fields['hna'])/100,2,'.','');
                    $rp_margin     = $hmargin_rp;
                    $selling       = $harga_margin + ($harga_margin * ($rs->fields['ppn']/100));
                    $selling       = number_format($selling,0,'','');
                }
                else
                {
                    $persen_margin = $hmargin_persen;
                    $rp_margin     = ($hmargin_persen/100)*$rs->fields['hna'];
                    $harga_margin  = $rs->fields['hna']+(($hmargin_persen/100)*$rs->fields['hna']);
                    $rp_margin     = number_format($rp_margin,0,'','');
                    $selling       = $harga_margin + ($harga_margin * ($rs->fields['ppn']/100));
                    $selling       = number_format($selling,0,'','');
                }
                
                $sql="INSERT INTO mst_harga_perusahaan(fgid, hcid, modify_id, create_id, kode_brg, 
														periode_id, periode_start, is_active,
														hna, selling, margin_persen, margin_rp) 
						VALUES ({$fgid},{$hcid},{$pid},{$pid},'".$rs->fields['kode_brg']."',
					  			".$periode_id.", '".$periode_start."', '".$is_active."',
								".number_format($rs->fields['harga_dasar'],0,'','').",".$selling.",".$persen_margin.",".$rp_margin.")"; 
	            $ok=$base->dbQuery($sql);
                $rs->movenext();
            }
        }
        else
        {
            foreach($kode_brg as $id => $value)
            {  
                if($is_cek[$id]=='yes')
                {
                    if(!$ok) break;
                    
                    $sql="INSERT INTO mst_harga_perusahaan(fgid, hcid, modify_id, create_id, kode_brg, 
														periode_id, periode_start, is_active,
														hna, selling, margin_persen, margin_rp) 
						  VALUES ({$fgid},{$hcid},{$pid},{$pid},'{$value}',
					  			".$periode_id.", '".$periode_start."', '".$is_active."',
								".$harga_dasar[$id].",".$selling[$id].",".$margin_persen[$id].",".$margin_rp[$id].")"; 
		            $ok=$base->dbQuery($sql);    
                }
                
            }    
        }
        
        if($base->db->debug)
        {
            $base->db->rollBackTrans();
            die("DEBUG CX");
        }
        if($ok)
        {
       	    $base->db->commitTrans();
            //$base->db->rollBackTrans();
            
            echo "<script language='javascript'>
                          window.alert('Data Berhasil Disimpan...');  
                          window.opener.location.replace('?mod=tarif_perusahaan&cmd=tarif_perusahaan_list&periode_id=".$periode_id."&fgid={$fgid}&hcid={$hcid}&".MYSID."');
                          window.close();                               
                  </script>";
            
        }
        else
        {
            $base->db->rollBackTrans();
            echo "<script language='javascript'>
                          window.alert('Data GAGAL Disimpan...'); 
                          window.location.replace('popupW.php?mod=addnew_item_perusahaan&periode_id=".$periode_id."&fgid={$fgid}&hcid={$hcid}&".MYSID."');                         
                  </script>";
        }

    }/*}}}*/
    
    function sub_act_add_items_rev($base)/*{{{*/
    {
        $pid              = $_SESSION['userdata']->pid;
        $fgid             = $this->get_var('fgid');
        $hcid             = $this->get_var('hcid',0);
        $kode_brg         = $this->get_var('kode_brg');
        $nama_brg         = $this->get_var('nama_brg');
        $is_cek           = $this->get_var('is_cek');
        $all_data         = $this->get_var('all_data');
        $all_selected     = $this->get_var('all_selected');
        $rharga1          = $this->get_var('rharga1');
        $rharga2          = $this->get_var('rharga2');
        $harga_dasar      = $this->get_var('harga_dasar');
        $margin_persen    = $this->get_var('margin_persen');
        $margin_rp        = $this->get_var('margin_rp');
        $selling          = $this->get_var('selling');
        $hmargin_persen   = $this->get_var('hmargin_persen2','0');
        $hmargin_rp       = $this->get_var('hmargin_rp2','0');
        //$base->db->debug  = true;
        $base->db->beginTrans();
        $ok = true;
        //var_dump($all_data,$fgid,$hcid,$hmargin_persen,$hmargin_rp);
        if($all_data=='yes')
        {
            $sql = "SELECT b.kode_brg,b.hna AS harga_dasar 
                    FROM mst_barang b
						LEFT JOIN mst_kel_brg c ON (b.kel_brg=c.kel_brg)
					    INNER JOIN mst_golongan g ON (b.kode_golbrg=g.kode_golongan AND (g.is_log='f' OR g.is_log IS NULL)) 
                    WHERE b.kode_brg NOT IN(SELECT kode_brg FROM mst_harga_perusahaan WHERE fgid=$fgid AND hcid=$hcid)
                    ORDER BY b.nama_brg";
            
            $rs = $base->dbQuery($sql);
            
            while(!$rs->EOF)
            {
                if(!$ok) break;
                //selling IP
                if(($hmargin_persen=='0') && ($hmargin_rp=='0'))
                {
                    $selling       = number_format($rs->fields['harga_dasar'],0,'','');
                    $persen_margin = 0;
                    $rp_margin     = 0;
                }
                elseif($hmargin_persen=='0')
                {
                    $selling       = $rs->fields['harga_dasar']+$hmargin_rp;
                    $persen_margin = number_format(($hmargin_rp/$rs->fields['harga_dasar'])/100,2,'.','');
                    $rp_margin     = $hmargin_rp;
                    $selling       = number_format($selling,0,'','');
                }
                else
                {
                    $persen_margin = $hmargin_persen;
                    $rp_margin     = ($hmargin_persen/100)*$rs->fields['harga_dasar'];
                    $selling       = $rs->fields['harga_dasar']+(($hmargin_persen/100)*$rs->fields['harga_dasar']);
                    $rp_margin     = number_format($rp_margin,0,'','');
                    $selling       = number_format($selling,0,'','');
                }
                
                $sql="INSERT INTO mst_harga_perusahaan(fgid, hcid, modify_id, create_id, kode_brg, hna, selling, margin_persen, margin_rp) 
	                          VALUES 
                              ({$fgid},{$hcid},{$pid},{$pid},'".$rs->fields['kode_brg']."',".number_format($rs->fields['harga_dasar'],0,'','').",".$selling.",".$persen_margin.",".$rp_margin.")"; 
	            $ok=$base->dbQuery($sql);
                $rs->movenext();
            }
         
        }
        elseif($all_selected=='yes')
        {
			
			$sql = "SELECT b.kode_brg,b.nama_brg,b.kode_satuan,b.hna, b.persenop, b.persenip,
                           (CASE WHEN {$hcid}=0 THEN b.hna+((b.persenop/100)*b.hna) ELSE b.hna+((b.persenip/100)*b.hna) END) AS harga_dasar
                    FROM mst_barang b
						LEFT JOIN mst_kel_brg c ON (b.kel_brg=c.kel_brg)
					    INNER JOIN mst_golongan g ON (b.kode_golbrg=g.kode_golongan AND (g.is_log='f' OR g.is_log IS NULL)) 
                    WHERE b.kode_brg NOT IN(SELECT kode_brg FROM mst_harga_perusahaan WHERE fgid=$fgid AND hcid=$hcid) 
                          AND ((CASE WHEN {$hcid}=0 THEN b.hna+((b.persenop/100)*b.hna) ELSE b.hna+((b.persenip/100)*b.hna) END) BETWEEN {$rharga1} AND {$rharga2})
                    ORDER BY b.nama_brg";
            
            $rs = $base->dbQuery($sql);
            
            while(!$rs->EOF)
            {
                if(!$ok) break;
                //selling IP
                if(($hmargin_persen=='0') && ($hmargin_rp=='0'))
                {
                    $selling       = number_format($rs->fields['harga_dasar'],0,'','');
                    $persen_margin = 0;
                    $rp_margin     = 0;
                }
                elseif($hmargin_persen=='0')
                {
                    $selling       = $rs->fields['harga_dasar']+$hmargin_rp;
                    $persen_margin = number_format(($hmargin_rp/$rs->fields['harga_dasar'])/100,2,'.','');
                    $rp_margin     = $hmargin_rp;
                    $selling       = number_format($selling,0,'','');
                }
                else
                {
                    $persen_margin = $hmargin_persen;
                    $rp_margin     = ($hmargin_persen/100)*$rs->fields['harga_dasar'];
                    $selling       = $rs->fields['harga_dasar']+(($hmargin_persen/100)*$rs->fields['harga_dasar']);
                    $rp_margin     = number_format($rp_margin,0,'','');
                    $selling       = number_format($selling,0,'','');
                }
                
                $sql="INSERT INTO mst_harga_perusahaan(fgid, hcid, modify_id, create_id, kode_brg, hna, selling, margin_persen, margin_rp) 
	                          VALUES 
                              ({$fgid},{$hcid},{$pid},{$pid},'".$rs->fields['kode_brg']."',".number_format($rs->fields['harga_dasar'],0,'','').",".$selling.",".$persen_margin.",".$rp_margin.")"; 
	            $ok=$base->dbQuery($sql);
                $rs->movenext();
            }
        }
        else
        {
            foreach($kode_brg as $id => $value)
            {  
                if($is_cek[$id]=='yes')
                {
                    if(!$ok) break;
                    
                    $sql="INSERT INTO mst_harga_perusahaan(fgid, hcid, modify_id, create_id, kode_brg, hna, selling, margin_persen, margin_rp) 
		                          VALUES 
                                  ({$fgid},{$hcid},{$pid},{$pid},'{$value}',".$harga_dasar[$id].",".$selling[$id].",".$margin_persen[$id].",".$margin_rp[$id].")"; 
		            $ok=$base->dbQuery($sql);    
                }
                
            }    
        }
        
        if($ok)
        {
       	    //$base->db->commitTrans();
            $base->db->rollBackTrans();
            
            echo "<script language='javascript'>
                          window.alert('Data Berhasil Disimpan...');  
                          //window.opener.location.replace('?mod=tarif_perusahaan&cmd=tarif_perusahaan_list&fgid={$fgid}&hcid={$hcid}&".MYSID."');
                          //window.close();                               
                  </script>";
            
        }
        else
        {
            $base->db->rollBackTrans();
            echo "<script language='javascript'>
                          //window.alert('Data GAGAL Disimpan...'); 
                          //window.location.replace('popupW.php?mod=addnew_item_perusahaan&fgid={$fgid}&hcid={$hcid}&".MYSID."');                         
                  </script>";
        }

    }/*}}}*/

    function sub_act_add_item_new ($base) /*{{{*/
    {
    	//if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

        $pid              = $_SESSION['userdata']->pid;
        $periode_id		  = $this->get_var('periode_id', 0);
        $fgid             = $this->get_var('fgid');
        $hcid             = $this->get_var('hcid');
        $kode_obat        = $this->get_var('kode_obat');
        $harga_dasar      = $this->get_var('harga_dasar');
        $margin_persen    = $this->get_var('margin_persen', 0);
        $margin_rp        = $this->get_var('margin_rp', 0);
        $selling_ip       = $this->get_var('selling_ip');
        $selling_op       = $this->get_var('selling_op');

        if ($hcid != '-1') {
            if ($hcid == '0') $selling = $selling_op;
            else $selling = $selling_ip;
        }

        $base->db->BeginTrans();

        $sqlp = "SELECT * FROM periode_tarif WHERE periode_id = ".$periode_id;
        $rsp = $base->dbQuery($sqlp);

        if ($periode_id == 0 || $rsp->EOF)
        	die('<script language="javascript">
        			alert(\'Pilih Dahulu Periode Tarif !!!\');
        			window.location.replace(\'?mod=tarif_perusahaan&cmd=list_tarif_perusahaan&kode_obat='.$kode_obat.'&'.MYSID.'\');
        		</script>');

        $periode_tarif['periode_id'] 	= $rsp->fields['periode_id'];
        $periode_tarif['periode_start']	= $rsp->fields['periode_start'];
        $periode_tarif['is_active'] 	= $rsp->fields['is_active'];

        if (($fgid != '-1') && ($hcid != '-1') && ($hcid != '-2')) //group tertentu & kelas tertentu
        { //echo"tertentu";
            $mhpid = $base->dbGetOne("SELECT mhpid FROM mst_harga_perusahaan WHERE fgid = {$fgid} AND hcid = {$hcid} AND kode_brg = '{$kode_obat}' AND periode_id = ".$periode_tarif['periode_id']);

            if ($mhpid == '') {
                $sql = "INSERT INTO mst_harga_perusahaan (fgid, hcid, modify_id, create_id, kode_brg, hna, selling, margin_persen, margin_rp, periode_id, periode_start, is_active)
                       	VALUES ({$fgid}, {$hcid}, {$pid}, {$pid}, '{$kode_obat}', {$harga_dasar}, {$selling}, {$margin_persen}, {$margin_rp}, {$periode_tarif['periode_id']},
                       		'{$periode_tarif['periode_start']}', '{$periode_tarif['is_active']}')";
                $ok = $base->dbQuery($sql);
            } else {
                $ok = $base->dbQuery("INSERT INTO mst_harga_perusahaan_history SELECT *, ".$selling.", ".$pid." FROM mst_harga_perusahaan WHERE mhpid = ".$mhpid);

				$sql = "UPDATE mst_harga_perusahaan
                      	SET modify_id = {$pid},
                          	modify_time = NOW(),
							hna = {$harga_dasar},
                          	selling = {$selling},
                          	margin_persen = {$margin_persen},
                          	margin_rp = {$margin_rp}
                      	WHERE mhpid = {$mhpid}";

                if ($ok)
                	$ok = $base->dbQuery($sql);
            }
        }
        elseif (($fgid == '-1') && ($hcid == '-1')) //Set harga semua group & semua kelas
        {//echo"semua g&k";
            $rs_group = $base->dbQuery("SELECT fgid FROM firm_group");

            while (!$rs_group->EOF) {
                $rs_kelas = $base->dbQuery("SELECT hcid FROM hotel_class WHERE is_delete = 'f' OR is_delete IS NULL");

                while (!$rs_kelas->EOF) {
                    $selling = ($rs_kelas->fields['hcid'] == '0') ? $selling_op : $selling_ip;
                    $mhpid = $base->dbGetOne("SELECT mhpid FROM mst_harga_perusahaan WHERE fgid = ".$rs_group->fields['fgid']." AND hcid = ".$rs_kelas->fields['hcid']." AND kode_brg = '{$kode_obat}' AND periode_id = ".$periode_tarif['periode_id']);

                    if ($mhpid == '') {
	                    $sql = "INSERT INTO mst_harga_perusahaan (fgid, hcid, modify_id, create_id, kode_brg, hna, selling, margin_persen, margin_rp, periode_id, periode_start, is_active)
                            	VALUES (".$rs_group->fields['fgid'].", ".$rs_kelas->fields['hcid'].", {$pid}, {$pid}, '{$kode_obat}', {$harga_dasar}, {$selling}, {$margin_persen}, {$margin_rp},
                            		{$periode_tarif['periode_id']}, '{$periode_tarif['periode_start']}', '{$periode_tarif['is_active']}')";
                    	$ok = $base->dbQuery($sql);
                    } else {
                        $ok = $base->dbQuery("INSERT INTO mst_harga_perusahaan_history SELECT *, ".$selling.", ".$pid." FROM mst_harga_perusahaan WHERE mhpid = ".$mhpid);

						$sql = "UPDATE mst_harga_perusahaan
                              	SET modify_id = {$pid},
                                  	modify_time = NOW(),
                                  	hna = {$harga_dasar},
                                  	selling = {$selling},
                                  	margin_persen = {$margin_persen},
                                  	margin_rp = {$margin_rp}
                              	WHERE mhpid = {$mhpid}";

                        if ($ok)
							$ok = $base->dbQuery($sql);
						else
							break;
                    }

                    $rs_kelas->MoveNext();
                }

                $rs_group->MoveNext();
            }
        }
        elseif (($fgid == '-1') && ($hcid != '-1') && ($hcid != '-2')) //set harga semua group & kelas tertentu
        {//echo"semua g & k tertentu";
            $rs_group = $base->dbQuery("SELECT fgid FROM firm_group");

            while (!$rs_group->EOF) {
                $mhpid = $base->dbGetOne("SELECT mhpid FROM mst_harga_perusahaan WHERE fgid = ".$rs_group->fields['fgid']." AND hcid = {$hcid} AND kode_brg = '{$kode_obat}' AND periode_id = ".$periode_tarif['periode_id']);

                if ($mhpid == '') {
                	$sql = "INSERT INTO mst_harga_perusahaan (fgid, hcid, modify_id, create_id, kode_brg, hna, selling, margin_persen, margin_rp, periode_id, periode_start, is_active)
                           	VALUES (".$rs_group->fields['fgid'].", {$hcid}, {$pid}, {$pid}, '{$kode_obat}', {$harga_dasar}, {$selling}, {$margin_persen}, {$margin_rp},
                           		{$periode_tarif['periode_id']}, '{$periode_tarif['periode_start']}', '{$periode_tarif['is_active']}')";
                	$ok = $base->dbQuery($sql);
                } else {
                    $ok = $base->dbQuery("INSERT INTO mst_harga_perusahaan_history SELECT *, ".$selling.", ".$pid." FROM mst_harga_perusahaan WHERE mhpid = ".$mhpid);

					$sql = "UPDATE mst_harga_perusahaan
                           	SET modify_id = {$pid},
                            	modify_time = NOW(),
                                hna = {$harga_dasar},
                                selling = {$selling},
                                margin_persen = {$margin_persen},
                                margin_rp = {$margin_rp}
                            WHERE mhpid = {$mhpid}";

                    if ($ok)
						$ok = $base->dbQuery($sql);
					else
						break;
                }

                $rs_group->MoveNext();
            }
        }
        elseif (($fgid != '-1') && ($hcid == '-1')) //group tertentu & semua kelas
        { #echo"g tertentu & semua k";
            $rs_kelas = $base->dbQuery("SELECT hcid FROM hotel_class WHERE is_delete = 'f' OR is_delete IS NULL");

            while (!$rs_kelas->EOF)
            {
                $selling = ($rs_kelas->fields['hcid'] == '0') ? $selling_op : $selling_ip;
                $mhpid = $base->dbGetOne("SELECT mhpid FROM mst_harga_perusahaan WHERE fgid = {$fgid} AND hcid = ".$rs_kelas->fields['hcid']." AND kode_brg = '{$kode_obat}' AND periode_id = ".$periode_tarif['periode_id']);

                if ($mhpid == '') {
                	$sql = "INSERT INTO mst_harga_perusahaan (fgid, hcid, modify_id, create_id, kode_brg, hna, selling, margin_persen, margin_rp, periode_id, periode_start, is_active)
                         	VALUES ({$fgid}, ".$rs_kelas->fields['hcid'].", {$pid}, {$pid}, '{$kode_obat}', {$harga_dasar}, {$selling}, {$margin_persen}, {$margin_rp},
                         		{$periode_tarif['periode_id']}, '{$periode_tarif['periode_start']}', '{$periode_tarif['is_active']}')";
                	$ok = $base->dbQuery($sql);
                } else {
                    $ok = $base->dbQuery("INSERT INTO mst_harga_perusahaan_history SELECT *, ".$selling.", ".$pid." FROM mst_harga_perusahaan WHERE mhpid = ".$mhpid);

					$sql = "UPDATE mst_harga_perusahaan
                           	SET modify_id = {$pid},
                            	modify_time = NOW(),
                                hna = {$harga_dasar},
                                selling = {$selling},
                                margin_persen = {$margin_persen},
                                margin_rp = {$margin_rp}
                            WHERE mhpid = {$mhpid}";

                    if ($ok)
						$ok = $base->dbQuery($sql);
					else
						break;
                }

                $rs_kelas->MoveNext();
            }
        }
        elseif (($fgid == '-1') && ($hcid == '-2')) //Set harga semua group & semua kelas inpatient
        { #echo"semua g & semua k inpatient";
            $rs_group = $base->dbQuery("SELECT fgid FROM firm_group");

            while (!$rs_group->EOF)
            {
                $rs_kelas = $base->dbQuery("SELECT hcid FROM hotel_class WHERE hcid <> 0 AND (is_delete = 'f' OR is_delete IS NULL)");

                while (!$rs_kelas->EOF) {
                    $mhpid = $base->dbGetOne("SELECT mhpid FROM mst_harga_perusahaan WHERE fgid = ".$rs_group->fields['fgid']." AND hcid = ".$rs_kelas->fields['hcid']." AND kode_brg = '{$kode_obat}' AND periode_id = ".$periode_tarif['periode_id']);

                    if ($mhpid == '') {
                    	$sql = "INSERT INTO mst_harga_perusahaan (fgid, hcid, modify_id, create_id, kode_brg, hna, selling, margin_persen, margin_rp, periode_id, periode_start, is_active)
                                VALUES (".$rs_group->fields['fgid'].", ".$rs_kelas->fields['hcid'].", {$pid}, {$pid}, '{$kode_obat}', {$harga_dasar}, {$selling}, {$margin_persen},
                                	{$margin_rp}, {$periode_tarif['periode_id']}, '{$periode_tarif['periode_start']}', '{$periode_tarif['is_active']}')";
                    	$ok = $base->dbQuery($sql);
                    } else {
                        $ok = $base->dbQuery("INSERT INTO mst_harga_perusahaan_history SELECT *, ".$selling.", ".$pid." FROM mst_harga_perusahaan WHERE mhpid = ".$mhpid);

						$sql = "UPDATE mst_harga_perusahaan
                              	SET modify_id = {$pid},
                                  	modify_time = NOW(),
                                  	hna = {$harga_dasar},
                                  	selling = {$selling},
                                  	margin_persen = {$margin_persen},
                                  	margin_rp = {$margin_rp}
                              	WHERE mhpid = {$mhpid}";

                        if ($ok)
							$ok = $base->dbQuery($sql);
						else
							break;
                    }

                    $rs_kelas->MoveNext();
                }

                $rs_group->MoveNext();
            }
        }
        elseif (($fgid != '-1') && ($hcid == '-2')) //set harga group tertentu & semua kelas inpatient
        { //echo"g tertentu & semua k inpatient";
            $rs_kelas = $base->dbQuery("SELECT hcid FROM hotel_class WHERE hcid <> 0 AND (is_delete = 'f' OR is_delete IS NULL)");

            while (!$rs_kelas->EOF) {
                $mhpid = $base->dbGetOne("SELECT mhpid FROM mst_harga_perusahaan WHERE fgid = {$fgid} AND hcid = ".$rs_kelas->fields['hcid']." AND kode_brg = '{$kode_obat}' AND periode_id = ".$periode_tarif['periode_id']);

                if ($mhpid == '') {
                	$sql = "INSERT INTO mst_harga_perusahaan(fgid, hcid, modify_id, create_id, kode_brg, hna, selling, margin_persen, margin_rp, periode_id, periode_start, is_active)
                            VALUES ({$fgid}, ".$rs_kelas->fields['hcid'].", {$pid}, {$pid}, '{$kode_obat}', {$harga_dasar}, {$selling}, {$margin_persen}, {$margin_rp}, {$periode_tarif['periode_id']},
                            	'{$periode_tarif['periode_start']}', '{$periode_tarif['is_active']}')";
                	$ok = $base->dbQuery($sql);
                } else {
                    $ok = $base->dbQuery("INSERT INTO mst_harga_perusahaan_history SELECT *, ".$selling.", ".$pid." FROM mst_harga_perusahaan WHERE mhpid = ".$mhpid);

					$sql = "UPDATE mst_harga_perusahaan
                            SET modify_id = {$pid},
                                modify_time = NOW(),
                                hna = {$harga_dasar},
                                selling = {$selling},
                                margin_persen = {$margin_persen},
                            	margin_rp = {$margin_rp}
                            WHERE mhpid = {$mhpid}";

                       	if ($ok)
							$ok = $base->dbQuery($sql);
						else
							break;
                }

                $rs_kelas->MoveNext();
            }
        }

        if ($base->db->debug) {
            $base->db->RollBackTrans();
            die("DEBUG CX");
        }

        if ($ok) {
       	    $base->db->CommitTrans();

            echo "<script language='javascript'>
                	window.alert('Data Berhasil Disimpan...');
                    window.location.replace('?mod=tarif_perusahaan&cmd=list_tarif_perusahaan&kode_obat={$kode_obat}&".MYSID."');
                </script>";
        } else {
            $base->db->RollBackTrans();

            echo "<script language='javascript'>
	               	window.alert('Data GAGAL Disimpan...');
	                window.location.replace('?mod=tarif_perusahaan&cmd=list_tarif_perusahaan&kode_obat={$kode_obat}&".MYSID."');
               	</script>";
        }
    } /*}}}*/

    function sub_act_add_item_new_only_hna ($base) /*{{{*/
    {
    	//if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

        $pid              = $_SESSION['userdata']->pid;
        $periode_id		  = $this->get_var('periode_id', 0);
        $fgid             = $this->get_var('fgid');
        $hcid             = $this->get_var('hcid');
        $kode_obat        = $this->get_var('kode_obat');
        $harga_dasar      = $this->get_var('harga_dasar');
        $margin_persen    = $this->get_var('margin_persen', 0);
        $margin_rp        = $this->get_var('margin_rp', 0);
        $ppn_op_persen        = $this->get_var('ppn_op_persen', 0);
        $ppn_ip_persen        = $this->get_var('ppn_ip_persen', 0);
        $selling_ip       = $this->get_var('selling_ip');
        $selling_op       = $this->get_var('selling_op');

        if ($hcid != '-1') {
            if ($hcid == '0') $selling = $selling_op;
            else $selling = $selling_ip;
        }

        $base->db->BeginTrans();

        $sqlp = "SELECT * FROM periode_tarif WHERE periode_id = ".$periode_id;
        $rsp = $base->dbQuery($sqlp);

        if ($periode_id == 0 || $rsp->EOF)
        	die('<script language="javascript">
        			alert(\'Pilih Dahulu Periode Tarif !!!\');
        			window.location.replace(\'?mod=tarif_perusahaan&cmd=list_tarif_perusahaan&kode_obat='.$kode_obat.'&'.MYSID.'\');
        		</script>');

        $periode_tarif['periode_id'] 	= $rsp->fields['periode_id'];
        $periode_tarif['periode_start']	= $rsp->fields['periode_start'];
        $periode_tarif['is_active'] 	= $rsp->fields['is_active'];

        if (($fgid != '-1') && ($hcid != '-1') && ($hcid != '-2')) //group tertentu & kelas tertentu
        { //echo"tertentu";
            $rs_mhp = $base->dbquery("SELECT * FROM mst_harga_perusahaan WHERE fgid = {$fgid} AND hcid = {$hcid} AND kode_brg = '{$kode_obat}' AND periode_id = ".$periode_tarif['periode_id']);
            $mhpid = $rs_mhp->fields['mhpid'];

            $margin_persen = $rs_mhp->fields['margin_persen'];
            $margin_rp = ($margin_persen / 100 ) * $harga_dasar;
			$margin_rp = round($margin_rp);

            if($hcid==0) $ppn = $ppn_op_persen;
            else $ppn = $ppn_ip_persen;
            $ppn_rp = ($ppn / 100 ) * ($harga_dasar + $margin_rp);
			$ppn_rp = round($ppn_rp);

            $selling = $harga_dasar + $margin_rp + $ppn_rp;

            if ($mhpid == '') {
                $sql = "INSERT INTO mst_harga_perusahaan (fgid, hcid, modify_id, create_id, kode_brg, hna, selling, margin_persen, margin_rp, periode_id, periode_start, is_active)
                       	VALUES ({$fgid}, {$hcid}, {$pid}, {$pid}, '{$kode_obat}', {$harga_dasar}, {$selling}, {$margin_persen}, {$margin_rp}, {$periode_tarif['periode_id']},
                       		'{$periode_tarif['periode_start']}', '{$periode_tarif['is_active']}')";
                $ok = $base->dbQuery($sql);
            } else {
                $ok = $base->dbQuery("INSERT INTO mst_harga_perusahaan_history SELECT *, ".$selling.", ".$pid." FROM mst_harga_perusahaan WHERE mhpid = ".$mhpid);

				$sql = "UPDATE mst_harga_perusahaan
                      	SET modify_id = {$pid},
                          	modify_time = NOW(),
							hna = {$harga_dasar},
                          	selling = {$selling},
                          	margin_persen = {$margin_persen},
                          	margin_rp = {$margin_rp}
                      	WHERE mhpid = {$mhpid}";

                if ($ok)
                	$ok = $base->dbQuery($sql);
            }
        }
        elseif (($fgid == '-1') && ($hcid == '-1')) //Set harga semua group & semua kelas
        {//echo"semua g&k";
            $rs_group = $base->dbQuery("SELECT fgid FROM firm_group");

            while (!$rs_group->EOF) {
                $rs_kelas = $base->dbQuery("SELECT hcid FROM hotel_class WHERE is_delete = 'f' OR is_delete IS NULL");

                while (!$rs_kelas->EOF) {

                    $rs_mhp = $base->dbquery("SELECT * FROM mst_harga_perusahaan WHERE fgid = ".$rs_group->fields['fgid']." AND hcid = ".$rs_kelas->fields['hcid']." AND kode_brg = '{$kode_obat}' AND periode_id = ".$periode_tarif['periode_id']);

                    $mhpid = $rs_mhp->fields['mhpid'];
		            $margin_persen = $rs_mhp->fields['margin_persen'];
		            $margin_rp = ($margin_persen / 100 ) * $harga_dasar;
	            	$margin_rp = round($margin_rp);

		            if($rs_kelas->fields['hcid']==0) $ppn = $ppn_op_persen;
		            else $ppn = $ppn_ip_persen;
		            $ppn_rp = ($ppn / 100 ) * ($harga_dasar + $margin_rp);
								$ppn_rp = round($ppn_rp);

		            $selling = $harga_dasar + $margin_rp + $ppn_rp;

                    if ($mhpid == '') {
	                    $sql = "INSERT INTO mst_harga_perusahaan (fgid, hcid, modify_id, create_id, kode_brg, hna, selling, margin_persen, margin_rp, periode_id, periode_start, is_active)
                            	VALUES (".$rs_group->fields['fgid'].", ".$rs_kelas->fields['hcid'].", {$pid}, {$pid}, '{$kode_obat}', {$harga_dasar}, {$selling}, {$margin_persen}, {$margin_rp},
                            		{$periode_tarif['periode_id']}, '{$periode_tarif['periode_start']}', '{$periode_tarif['is_active']}')";
                    	$ok = $base->dbQuery($sql);
                    } else {
                        $ok = $base->dbQuery("INSERT INTO mst_harga_perusahaan_history SELECT *, ".$selling.", ".$pid." FROM mst_harga_perusahaan WHERE mhpid = ".$mhpid);

						$sql = "UPDATE mst_harga_perusahaan
                              	SET modify_id = {$pid},
                                  	modify_time = NOW(),
                                  	hna = {$harga_dasar},
                                  	selling = {$selling},
                                  	margin_persen = {$margin_persen},
                                  	margin_rp = {$margin_rp}
                              	WHERE mhpid = {$mhpid}";

                        if ($ok)
							$ok = $base->dbQuery($sql);
						else
							break;
                    }

                    $rs_kelas->MoveNext();
                }

                $rs_group->MoveNext();
            }
        }
        elseif (($fgid == '-1') && ($hcid != '-1') && ($hcid != '-2')) //set harga semua group & kelas tertentu
        {//echo"semua g & k tertentu";
            $rs_group = $base->dbQuery("SELECT fgid FROM firm_group");

            while (!$rs_group->EOF) {
                $rs_mhp = $base->dbquery("SELECT mhpid FROM mst_harga_perusahaan WHERE fgid = ".$rs_group->fields['fgid']." AND hcid = {$hcid} AND kode_brg = '{$kode_obat}' AND periode_id = ".$periode_tarif['periode_id']);

                $mhpid = $rs_mhp->fields['mhpid'];
	            $margin_persen = $rs_mhp->fields['margin_persen'];
	            $margin_rp = ($margin_persen / 100 ) * $harga_dasar;
	            $margin_rp = round($margin_rp);

	            if($hcid==0) $ppn = $ppn_op_persen;
	            else $ppn = $ppn_ip_persen;
	            $ppn_rp = ($ppn / 100 ) * ($harga_dasar + $margin_rp);
				$ppn_rp = round($ppn_rp);

	            $selling = $harga_dasar + $margin_rp + $ppn_rp;

                if ($mhpid == '') {
                	$sql = "INSERT INTO mst_harga_perusahaan (fgid, hcid, modify_id, create_id, kode_brg, hna, selling, margin_persen, margin_rp, periode_id, periode_start, is_active)
                           	VALUES (".$rs_group->fields['fgid'].", {$hcid}, {$pid}, {$pid}, '{$kode_obat}', {$harga_dasar}, {$selling}, {$margin_persen}, {$margin_rp},
                           		{$periode_tarif['periode_id']}, '{$periode_tarif['periode_start']}', '{$periode_tarif['is_active']}')";
                	$ok = $base->dbQuery($sql);
                } else {
                    $ok = $base->dbQuery("INSERT INTO mst_harga_perusahaan_history SELECT *, ".$selling.", ".$pid." FROM mst_harga_perusahaan WHERE mhpid = ".$mhpid);

					$sql = "UPDATE mst_harga_perusahaan
                           	SET modify_id = {$pid},
                            	modify_time = NOW(),
                                hna = {$harga_dasar},
                                selling = {$selling},
                                margin_persen = {$margin_persen},
                                margin_rp = {$margin_rp}
                            WHERE mhpid = {$mhpid}";

                    if ($ok)
						$ok = $base->dbQuery($sql);
					else
						break;
                }

                $rs_group->MoveNext();
            }
        }
        elseif (($fgid != '-1') && ($hcid == '-1')) //group tertentu & semua kelas
        { #echo"g tertentu & semua k";
            $rs_kelas = $base->dbQuery("SELECT hcid FROM hotel_class WHERE is_delete = 'f' OR is_delete IS NULL");

            while (!$rs_kelas->EOF)
            {
                //$selling = ($rs_kelas->fields['hcid'] == '0') ? $selling_op : $selling_ip;
                $rs_mhp = $base->dbQuery("SELECT * FROM mst_harga_perusahaan WHERE fgid = {$fgid} AND hcid = ".$rs_kelas->fields['hcid']." AND kode_brg = '{$kode_obat}' AND periode_id = ".$periode_tarif['periode_id']);

                $mhpid = $rs_mhp->fields['mhpid'];
	            $margin_persen = $rs_mhp->fields['margin_persen'];
	            $margin_rp = ($margin_persen / 100 ) * $harga_dasar;
	            $margin_rp = round($margin_rp);

	            if($rs_kelas->fields['hcid']==0) $ppn = $ppn_op_persen;
	            else $ppn = $ppn_ip_persen;
	            $ppn_rp = ($ppn / 100 ) * ($harga_dasar + $margin_rp);
				$ppn_rp = round($ppn_rp);

	            $selling = $harga_dasar + $margin_rp + $ppn_rp;

                if ($mhpid == '') {
                	$sql = "INSERT INTO mst_harga_perusahaan (fgid, hcid, modify_id, create_id, kode_brg, hna, selling, margin_persen, margin_rp, periode_id, periode_start, is_active)
                         	VALUES ({$fgid}, ".$rs_kelas->fields['hcid'].", {$pid}, {$pid}, '{$kode_obat}', {$harga_dasar}, {$selling}, {$margin_persen}, {$margin_rp},
                         		{$periode_tarif['periode_id']}, '{$periode_tarif['periode_start']}', '{$periode_tarif['is_active']}')";
                	$ok = $base->dbQuery($sql);
                } else {
                    $ok = $base->dbQuery("INSERT INTO mst_harga_perusahaan_history SELECT *, ".$selling.", ".$pid." FROM mst_harga_perusahaan WHERE mhpid = ".$mhpid);

					$sql = "UPDATE mst_harga_perusahaan
                           	SET modify_id = {$pid},
                            	modify_time = NOW(),
                                hna = {$harga_dasar},
                                selling = {$selling},
                                margin_persen = {$margin_persen},
                                margin_rp = {$margin_rp}
                            WHERE mhpid = {$mhpid}";

                    if ($ok)
						$ok = $base->dbQuery($sql);
					else
						break;
                }

                $rs_kelas->MoveNext();
            }
        }
        elseif (($fgid == '-1') && ($hcid == '-2')) //Set harga semua group & semua kelas inpatient
        { #echo"semua g & semua k inpatient";
            $rs_group = $base->dbQuery("SELECT fgid FROM firm_group");

            while (!$rs_group->EOF)
            {
                $rs_kelas = $base->dbQuery("SELECT hcid FROM hotel_class WHERE hcid <> 0 AND (is_delete = 'f' OR is_delete IS NULL)");

                while (!$rs_kelas->EOF) {
                    $rs_mhp = $base->dbQuery("SELECT mhpid FROM mst_harga_perusahaan WHERE fgid = ".$rs_group->fields['fgid']." AND hcid = ".$rs_kelas->fields['hcid']." AND kode_brg = '{$kode_obat}' AND periode_id = ".$periode_tarif['periode_id']);

	                $mhpid = $rs_mhp->fields['mhpid'];
		            $margin_persen = $rs_mhp->fields['margin_persen'];
		            $margin_rp = ($margin_persen / 100 ) * $harga_dasar;
	            	$margin_rp = round($margin_rp);

		            if($rs_kelas->fields['hcid']==0) $ppn = $ppn_op_persen;
		            else $ppn = $ppn_ip_persen;
		            $ppn_rp = ($ppn / 100 ) * ($harga_dasar + $margin_rp);
					$ppn_rp = round($ppn_rp);

		            $selling = $harga_dasar + $margin_rp + $ppn_rp;

                    if ($mhpid == '') {
                    	$sql = "INSERT INTO mst_harga_perusahaan (fgid, hcid, modify_id, create_id, kode_brg, hna, selling, margin_persen, margin_rp, periode_id, periode_start, is_active)
                                VALUES (".$rs_group->fields['fgid'].", ".$rs_kelas->fields['hcid'].", {$pid}, {$pid}, '{$kode_obat}', {$harga_dasar}, {$selling}, {$margin_persen},
                                	{$margin_rp}, {$periode_tarif['periode_id']}, '{$periode_tarif['periode_start']}', '{$periode_tarif['is_active']}')";
                    	$ok = $base->dbQuery($sql);
                    } else {
                        $ok = $base->dbQuery("INSERT INTO mst_harga_perusahaan_history SELECT *, ".$selling.", ".$pid." FROM mst_harga_perusahaan WHERE mhpid = ".$mhpid);

						$sql = "UPDATE mst_harga_perusahaan
                              	SET modify_id = {$pid},
                                  	modify_time = NOW(),
                                  	hna = {$harga_dasar},
                                  	selling = {$selling},
                                  	margin_persen = {$margin_persen},
                                  	margin_rp = {$margin_rp}
                              	WHERE mhpid = {$mhpid}";

                        if ($ok)
							$ok = $base->dbQuery($sql);
						else
							break;
                    }

                    $rs_kelas->MoveNext();
                }

                $rs_group->MoveNext();
            }
        }
        elseif (($fgid != '-1') && ($hcid == '-2')) //set harga group tertentu & semua kelas inpatient
        { //echo"g tertentu & semua k inpatient";
            $rs_kelas = $base->dbQuery("SELECT hcid FROM hotel_class WHERE hcid <> 0 AND (is_delete = 'f' OR is_delete IS NULL)");

            while (!$rs_kelas->EOF) {
                $rs_mhp = $base->dbQuery("SELECT mhpid FROM mst_harga_perusahaan WHERE fgid = {$fgid} AND hcid = ".$rs_kelas->fields['hcid']." AND kode_brg = '{$kode_obat}' AND periode_id = ".$periode_tarif['periode_id']);

                $mhpid = $rs_mhp->fields['mhpid'];
	            $margin_persen = $rs_mhp->fields['margin_persen'];
	            $margin_rp = ($margin_persen / 100 ) * $harga_dasar;
	            $margin_rp = round($margin_rp);

	            if($rs_kelas->fields['hcid']==0) $ppn = $ppn_op_persen;
	            else $ppn = $ppn_ip_persen;
	            $ppn_rp = ($ppn / 100 ) * ($harga_dasar + $margin_rp);
	            $ppn_rp = round($ppn_rp);

	            $selling = $harga_dasar + $margin_rp + $ppn_rp;

                if ($mhpid == '') {
                	$sql = "INSERT INTO mst_harga_perusahaan(fgid, hcid, modify_id, create_id, kode_brg, hna, selling, margin_persen, margin_rp, periode_id, periode_start, is_active)
                            VALUES ({$fgid}, ".$rs_kelas->fields['hcid'].", {$pid}, {$pid}, '{$kode_obat}', {$harga_dasar}, {$selling}, {$margin_persen}, {$margin_rp}, {$periode_tarif['periode_id']},
                            	'{$periode_tarif['periode_start']}', '{$periode_tarif['is_active']}')";
                	$ok = $base->dbQuery($sql);
                } else {
                    $ok = $base->dbQuery("INSERT INTO mst_harga_perusahaan_history SELECT *, ".$selling.", ".$pid." FROM mst_harga_perusahaan WHERE mhpid = ".$mhpid);

					$sql = "UPDATE mst_harga_perusahaan
                            SET modify_id = {$pid},
                                modify_time = NOW(),
                                hna = {$harga_dasar},
                                selling = {$selling},
                                margin_persen = {$margin_persen},
                            	margin_rp = {$margin_rp}
                            WHERE mhpid = {$mhpid}";

                       	if ($ok)
							$ok = $base->dbQuery($sql);
						else
							break;
                }

                $rs_kelas->MoveNext();
            }
        }

        if ($base->db->debug) {
            $base->db->RollBackTrans();
            die("DEBUG CX");
        }

        if ($ok) {
       	    $base->db->CommitTrans();

            echo "<script language='javascript'>
                	window.alert('Data Berhasil Disimpan...');
                    window.location.replace('?mod=tarif_perusahaan&cmd=list_tarif_perusahaan&kode_obat={$kode_obat}&".MYSID."');
                </script>";
        } else {
            $base->db->RollBackTrans();

            echo "<script language='javascript'>
	               	window.alert('Data GAGAL Disimpan...');
	                window.location.replace('?mod=tarif_perusahaan&cmd=list_tarif_perusahaan&kode_obat={$kode_obat}&".MYSID."');
               	</script>";
        }
    } /*}}}*/

    function sub_act_hapus_item($base)/*{{{*/
    {
        $mhpid = $this->get_var('mhpid');
        $periode_id  = $this->get_var('periode_id');
        $fgid  = $this->get_var('fgid');
        $hcid  = $this->get_var('hcid');
        
        $ok = $base->dbQuery("DELETE FROM mst_harga_perusahaan WHERE mhpid={$mhpid}");
        
        if($ok)
        {
            echo "<script language='javascript'>
                          window.alert('Data Berhasil Dihapus...');  
                          window.location.replace('?mod=tarif_perusahaan&cmd=tarif_perusahaan_list&periode_id=".$periode_id."&fgid={$fgid}&hcid={$hcid}&".MYSID."');                               
                  </script>";
        }
        else
        {
            echo "<script language='javascript'>
                          window.alert('Data GAGAL Dihapus...');  
                          window.location.replace('?mod=tarif_perusahaan&cmd=tarif_perusahaan_list&periode_id=".$periode_id."&fgid={$fgid}&hcid={$hcid}&".MYSID."');                               
                  </script>";
        }
 
    }/*}}}*/
    
    function sub_act_update_item($base)/*{{{*/
    {
        //$base->db->debug = true;

        $pid              = $_SESSION['userdata']->pid;
        $periode_id		  = $this->get_var('periode_id');
        $fgid             = $this->get_var('fgid');
        $hcid             = $this->get_var('hcid',0);
        $kode_brg         = $this->get_var('kode_brg');
        $mhpid            = $this->get_var('mhpid');
        $all_data         = $this->get_var('all_item');
        $harga_dasar      = $this->get_var('harga_dasar');
        $margin_persen    = $this->get_var('margin_persen');
        $margin_rp        = $this->get_var('margin_rp');
        $selling          = $this->get_var('selling');
        $hmargin_persen   = $this->get_var('hmargin_persen','0');
        $hmargin_rp       = $this->get_var('hmargin_rp','0');
        $rharga1          = $this->get_var('rharga1');
        $rharga2          = $this->get_var('rharga2');
        $principal        = $this->get_var('principal');
    
				$arr_hcid = implode(",", $hcid);
        $base->db->beginTrans();
        $ok = true;
       
        if($all_data=='on')
        {
            if(($rharga1!='') AND ($rharga2!=''))
            $addSQL = " AND b.hna BETWEEN $rharga1 AND $rharga2 ";
            
            if($principal!='')
            {
                $addJOIN = " INNER JOIN mst_pabrik p ON(p.kode_pabrik=b.kode_pabrik AND p.kode_pabrik='$principal')";
            }

         //    if ($hcid == '-1')
	        //     $addHCID = " AND d.hcid <> 0 ";
	        // else
//	            $addHCID = " AND d.hcid = ".$hcid;

					if ($arr_hcid == '-1')
              $addHCID = " AND d.hcid <> 0 ";
            else
              $addHCID = " AND d.hcid IN (".$arr_hcid.")";


	        // Setting PPN Menambah Margin Atau Tidak, Jika True Maka Nambah Jika False Maka Tidak
			$cek_ppn_op = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'ppn_margin_rj'");
			$cek_ppn_ip = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'ppn_margin_ri'");

			if ($cek_ppn_op == 't')
				$addSELPPNOP = 'persenop';
			else
				$addSELPPNOP = '0';

			if ($cek_ppn_ip == 't')
				$addSELPPNIP = 'persenip';
			else
				$addSELPPNIP = '0';
            
						// pakainya hna yang ada di mst_harga_perusahaan, karena tidak ada perintah update hna baru pada saat Apply To All Items In Group

            $sql = "SELECT d.mhpid, b.kode_brg, d.hna, d.hcid,
                        -- (CASE WHEN {$hcid}=0 THEN b.persenop ELSE b.persenip END) AS ppn, 
                        -- (CASE WHEN {$hcid}=0 THEN b.hna+((b.persenop/100)*b.hna) ELSE b.hna+((b.persenip/100)*b.hna) END) AS harga_dasar
                        (CASE WHEN {$hcid} = 0 THEN $addSELPPNOP ELSE $addSELPPNIP END) AS ppn,
                        (CASE WHEN {$hcid} = 0 THEN b.hna + (($addSELPPNOP / 100) * b.hna) ELSE b.hna + (($addSELPPNOP / 100) *d.hna) END) AS harga_dasar
                    FROM mst_barang b
                        INNER JOIN mst_harga_perusahaan d ON (b.kode_brg=d.kode_brg AND d.fgid={$fgid} $addHCID AND periode_id =".$periode_id.")
						INNER JOIN mst_kel_brg c ON (b.kel_brg=c.kel_brg)
					    INNER JOIN mst_golongan g ON (b.kode_golbrg=g.kode_golongan)
                        $addJOIN
                    WHERE 1=1 $addSQL                        
                    ORDER BY b.nama_brg";
            
            $rs = $base->dbQuery($sql);
            
            while(!$rs->EOF)
            {
                if(!$ok) break;
				
								$mhpid = $rs->fields['mhpid'];
				
                //selling IP
                if(($hmargin_persen=='0') && ($hmargin_rp=='0'))
                {
                    $selling       = number_format($rs->fields['hna'],0,'','');
                    $persen_margin = 0;
                    $rp_margin     = 0;
                }
                elseif($hmargin_persen=='0')
                {
                    $harga_margin  = $rs->fields['hna']+$hmargin_rp;
                    $persen_margin = number_format(($hmargin_rp/$rs->fields['hna'])/100,2,'.','');
                    $rp_margin     = $hmargin_rp;
                    $selling       = $harga_margin + ($harga_margin * ($rs->fields['ppn']/100));
                    $selling       = number_format($selling,0,'','');
                }
                else
                {
                    $persen_margin = $hmargin_persen;
                    $rp_margin     = ($hmargin_persen/100)*$rs->fields['hna'];
                    $harga_margin  = $rs->fields['hna']+(($hmargin_persen/100)*$rs->fields['hna']);
                    $rp_margin     = number_format($rp_margin,0,'','');
                    $selling       = $harga_margin + ($harga_margin * ($rs->fields['ppn']/100));
                    $selling       = number_format($selling,0,'','');
                }
         		
				//============================
				
				$ok=$base->dbQuery("INSERT INTO mst_harga_perusahaan_history SELECT *,".$selling.",".$pid.",NOW(),".$harga_margin.",".$persen_margin.",".$rp_margin." FROM mst_harga_perusahaan where mhpid=".$mhpid);	
				
				//============================
				
				
			    $sql="UPDATE mst_harga_perusahaan
                      SET modify_id =($pid),
                          modify_time=now(),
                          hna=".number_format($rs->fields['hna'],0,'','').", 
                          selling={$selling}, 
                          margin_persen=($persen_margin),
                          margin_rp={$rp_margin}
                      WHERE fgid={$fgid} AND hcid={$rs->fields['hcid']} AND periode_id = ".$periode_id." AND kode_brg='".$rs->fields['kode_brg']."'";
	            $ok=$base->dbQuery($sql);
                $rs->movenext();
            }
         
        }
        else
        {
            foreach($kode_brg as $id => $value)
            {  
             
							if(!$ok) break;
              if($this->get_var('bedaharga'))
      				{
      					// hna_new, margin_persen_new, margin_rp_new
      					$ok=$base->dbQuery("INSERT INTO mst_harga_perusahaan_history SELECT *,".$selling[$id].",".$pid.",now(),'".$this->get_var('bedaharga')."' FROM mst_harga_perusahaan where mhpid=".$mhpid[$id]);	
      					
      					if(!$ok) break;
      					$ok=$base->dbQuery("UPDATE mst_barang 
																		SET harga_dasar=(CASE WHEN hna=0 THEN {$harga_dasar[$id]} ELSE ({$harga_dasar[$id]}/(100+persenhna)*100) END),
																				harga_beli=(CASE WHEN hna=0 THEN {$harga_dasar[$id]} ELSE ({$harga_dasar[$id]}/(100+persenhna)*100) END),
																				hna={$harga_dasar[$id]}
																		WHERE kode_brg='{$value}'");
      				}
							else
      				{
      					$ok=$base->dbQuery("INSERT INTO mst_harga_perusahaan_history SELECT *,".$selling[$id].",".$pid.", now(), ".$harga_dasar[$id].", ".$margin_persen[$id].", ".$margin_rp[$id]." FROM mst_harga_perusahaan where mhpid=".$mhpid[$id]);	
      				}
				
							$sql="UPDATE mst_harga_perusahaan 
										SET modify_id= {$pid},
										modify_time=now(),
												hna=".$harga_dasar[$id].",
												selling=".$selling[$id].", 
												margin_persen=".$margin_persen[$id].", 
												margin_rp=".$margin_rp[$id]."
										WHERE mhpid=".$mhpid[$id]; 
	            if($ok) $ok=$base->dbQuery($sql);    
            }    
        }
        if($this->get_var('bedaharga'))
		{
			$ok = $base->dbQuery("UPDATE spb_gudang_besar SET bedaharga='t' WHERE kode_spbgb='{$this->get_var('bedaharga')}'");
		}
        if($base->db->debug==true) die("DEBUG");
        if($ok)
        {
       	    $base->db->commitTrans();
            //$base->db->rollBackTrans();
            
            echo "<script language='javascript'>
                          window.alert('Data Berhasil Disimpan...');  
                          window.location.replace('?mod=tarif_perusahaan&cmd=tarif_perusahaan_list&fgid={$fgid}&hcid={$arr_hcid}&".MYSID."');                              
                  </script>";
            
        }
        else
        {
            $base->db->rollBackTrans();
            echo "<script language='javascript'>
                          window.alert('Data GAGAL Disimpan...'); 
                          //window.location.replace('?mod=tarif_perusahaan&cmd=tarif_perusahaan_list&fgid={$fgid}&hcid={$arr_hcid}&".MYSID."');                         
                  </script>";
        }

    }/*}}}*/
    
	function sub_simpan_items($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('one_var.html');
		$kode_brg = $this->get_var('kode_brg');
		$fgid = $this->get_var('fgid');
		$hna = $this->get_var('hna');		
		$sellingip = $this->get_var('sellingip');
		$sellingop = $this->get_var('sellingop');
		$marginip = $this->get_var('marginip');
		$marginop = $this->get_var('marginop');
		$persenip = $this->get_var('persenip');
		$persenop = $this->get_var('persenop');
		$hargaop = $this->get_var('hargaop');
		$hargaip = $this->get_var('hargaip');
			
		if($this->get_var('save')=='ok')
		{			
			$sql = "SELECT fgid,kode_brg,hna,sellingip,sellingop,marginip,marginop,persenip,persenop,create_id,modify_id,hargaop,hargaip
	FROM mst_harga_perusahaan WHERE 2=1";
			$rs = $base->dbquery($sql);
			$sqli = array();
			foreach($kode_brg as $key => $value)
			{
				$record = array();
				$record['fgid'] = $fgid;
				$record['kode_brg'] = $value;
				$record['hna'] = $hna[$key];
				$record['sellingip'] = $sellingip[$key];
				$record['sellingop'] = $sellingop[$key];
				$record['marginip'] = $marginip[$key];
				$record['marginop'] = $marginop[$key];
				$record['persenip'] = $persenip[$key];
				$record['persenop'] = $persenop[$key];						
				$record['create_id'] = $_SESSION['userdata']->pid;
				$record['modify_id'] = $record['create_id'];
				$record['hargaop'] = $hargaop[$key];
				$record['hargaip'] = $hargaip[$key];
				
				// check apabila data sudah ada.
				if($this->is_bexists($base, $value,$fgid))
				{
						$sql2 = "SELECT fgid,kode_brg,hna,sellingip,sellingop,marginip,marginop,persenip,persenop,create_id,modify_id,hargaop,hargaip
	FROM mst_harga_perusahaan WHERE kode_brg='$value' AND fgid=$fgid";
						$rs2 = $base->dbquery($sql2);
					$sqli[] = $base->db->getUpdateSQL($rs2,$record);
				}
				else
				{
					$sqli[] = $base->db->getInsertSQL($rs,$record);
				}	
			}
			
			//var_dump($sqli);
			$ret = $base->array_trans_execute($sqli);
			//$ret='';
			if ($ret == '')
			{
				echo json_encode(array('status'=>'ok'));
				die;
			}
			else //error
			{
				echo json_encode(array('status'=>'failed'));
				die;
			}
		}
	}/*}}}*/
	
	function sub_delete_group($base)/*{{{*/
	{
		$fgid = $this->get_var('fgid');
		// check dahulu apakah group di pakai oleh penjamin
		$sql = "SELECT fgid FROM insurance_firm WHERE fgid=$fgid";
		$rs = $base->dbquery($sql);

		if($rs->numRows()>0)
		{
			echo json_encode(array('error' => 1, 'message' => $base->getLang('Error: Ada perusahaan yang memakai group ini.')));
		}
		else
		{
			$sqli[0] = "DELETE FROM mst_harga_perusahaan WHERE fgid=$fgid";
			//$sqli[1] = "DELETE FROM firm_group WHERE fgid=$fgid";
			
			$ret = $base->array_trans_execute($sqli);
			//$ret='';
			if ($ret == '')
			{
				echo json_encode(array('error' => 0, 'message' => $base->getLang('Record Deleted')));
			}
			else //error
			{
				echo json_encode(array('error' => 1, 'message' => $base->getLang($ret)));
			}

		}
		die;
	}/*}}}*/
	
	function is_bexists($base,$kode_brg, $fgid)/*{{{*/
	{
		$sql ="SELECT fgid,kode_brg	FROM mst_harga_perusahaan WHERE kode_brg='$kode_brg' AND fgid=$fgid";
		$rs = $base->dbquery($sql);
		
		if($rs->numRows()>0)
		{
			return true; // sudah ada
		}
		return false;
	}/*}}}*/
	
	function _static_vars_penjamin(&$tpl,&$base)/*{{{*/
	{
			$tpl->assign(array(
					'SID'   => MYSID,
					'NO' =>$base->getLang('NO'),
					'TITLE_PENJAMIN' =>$base->getLang('Data Perusahaan'),
					'TITLE_PENJAMIN_LIST' =>$base->getLang('Group Harga Perusahaan'),
					'TITLE_PENJAMIN_DETAIL' =>$base->getLang('Detail Data Penjamin'),
					'KODE' =>$base->getLang('Kode'),
					'ITEM_NAME' =>$base->getLang('Nama Item'),
					'SATUAN'=>$base->getLang('Satuan'),
					'SELLING_OP'=>$base->getLang('Selling Op'),
					'SELLING_IP'=>$base->getLang('Selling Ip'),
					'Tambah Item'=>$base->getLang('Tambah Item'),
					'Simpan Item'=>$base->getLang('Simpan Item'),
					'BATAL'		=>$base->getLang('Batal'),
					'TUTUP'		=>$base->getLang('Tutup')." Window",
					'FIRM_ANAK'		=>	$base->getLang('Anak Perusahaan'),
					'group_perusahaan'=>	$base->getLang('Group Harga Perusahaan'),
					'Pengali_Harga_Obat'=>$base->getLang('Pengali Harga Obat'),
					'Sebagai_pengali_harga_obat_untuk_perusahaan'=>$base->getLang('Sebagai pengali harga obat untuk perusahaan'),
					'Ya'	=>$base->getLang('ya'),
					'Tidak'=>$base->getLang('tidak'),
					'VHIDE' => '',
					'MARGIN_OP' => $base->getLang('Margin Op'),
					'MARGIN_IP' => $base->getLang('Margin Ip'),
					'MARGIN_OP_RP' => $base->getLang('Margin Op RP'),
					'MARGIN_IP_RP' => $base->getLang('Margin Ip RP'),
					'margin_op_persen' =>$base->getLang('Margin OP'),
					'margin_op_rp' =>$base->getLang('Margin OP RP'),
					'margin_ip_persen' =>$base->getLang('Margin IP'),
					'margin_ip_rp'=>$base->getLang('Margin IP RP'),
					'set' => $base->getLang('Set'),
					'reset' => $base->getLang('Reset'),	
					'HARGADSR' => $base->getLang('Harga Dasar'),
			));
		}/*}}}*/	
		
	function sub_info_harga_obat($base)/*{{{*/
	{
		// if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;
			$tpl = $base->_get_tpl('info_harga_obat.html');

			$is_excel = $this->get_var('is_excel');
			$is_print = $this->get_var('is_print');
			$kat = $this->get_var('kat');
            if ($is_excel == 'yes') {
                header('content-type: application/vnd.ms-excel');
                header('Content-Disposition: attachment; filename=info_harga_obat.xls');
                $tpl = $base->_get_tpl('info_harga_obat_prn.html');

                // CSS. dadan 2006-08-31
                $filename   = $base->kcfg['basedir']."/images/style.css";
                $fd         = fopen ($filename, "r");
                $css        = fread ($fd, filesize ($filename));
                fclose ($fd);
                $tpl->assign('STYLE.CSS', $css);

		$tpl->defineDynamicBlock('XLSHIDE');
                $tpl->assign('XLSHIDE', '');

                $this->no_format_money = true;
            } elseif ($is_print == 'yes')
                $tpl = $base->_get_tpl('info_harga_obat_prn.html');

            $tpl->defineDynamicBlock('row');   
            //$base->db->debug =true;
			$key       = trim($this->get_var('key'));
			$fgid      = $this->get_var('fgid',1);
			$hcid      = $this->get_var('hcid',0);
            $principal = $this->get_var('principal');
            $def_per = $base->dbGetOne("SELECT periode_id FROM periode_tarif WHERE is_active = 't' ORDER BY periode_start DESC LIMIT 1");
            $periode_id = $this->get_var('periode_id',$def_per);


            $per = $base->dbQuery("SELECT periode_name||' :: '||periode_start as name,periode_id FROM periode_tarif WHERE is_active = 't' ORDER BY periode_start DESC");
            $CBPERIODE      = $per->getMenu2('periode_id', $periode_id, false, false, '', 'id="periode_id" class="textbox"');

           
            $rt        = $base->dbQuery("select fgname,fgid from firm_group order by fgname");
			$tipe      = $rt->getMenu2('fgid', $fgid, false, false, '', 'id="fgid" class="textbox" onchange="viewItemsGroup();"');
			$rs_kelas  = $base->dbQuery("SELECT class_name, hcid FROM hotel_class WHERE is_delete='f' OR is_delete IS NULL ORDER BY class_name");
            $kelas     = $rs_kelas->getMenu2('hcid',$hcid,false, false,'', 'id="hcid" class="textbox" onchange="viewItemsGroup();"');
            $rharga1   = $this->get_var('rharga1');
            $rharga2   = $this->get_var('rharga2');  
            $rs_principal    = $base->dbQuery("SELECT nama_pabrik, kode_pabrik FROM mst_pabrik ORDER BY nama_pabrik");
            $combo_principal = $rs_principal->getMenu2('principal',$principal,true,false,'',"id='principal' class='textbox'");
            
            //add icep 120612
            $menu      = $this->get_var('menu',0);
            if($menu=='1'){
                $mod = "info_harga_obat_farmasi";
            }else{
                $mod = "info_harga_obat";
            }
            //echo $menu." ".$mod;


            $sql_kat_barang = "select distinct kel_brg as name,kel_brg as id from mst_kel_brg ORDER BY kel_brg";
		$rs_kat_barang=$base->dbQuery($sql_kat_barang); 
		$comb_kat=$rs_kat_barang->getMenu2('kat',$kat,true,0,true,'class="textbox"');
            
            $tpl->assign(array(
                  'TITLE'              => $base->getLang('Informasi Harga Obat/Alkes'),  
                  'TIPE'               => $tipe,
                  'VKEY'	           => $key,
                  'COMBO_KAT'			=> $comb_kat,
                  'CBPERIODE'		=> $CBPERIODE,
                  'Group Tarif'        => $base->getLang('Grup Tarif'), 
                  'Kelas'              => $base->getLang('Kelas'),
                  'Range Harga'        => $base->getLang('Range Harga'),
                  'CB_KELAS'           => $kelas,
                  'SEARCH'             => $base->getLang('Cari Item'),
                  'Views'              => $base->getLang('View'),
                  'Update Items'       => $base->getLang('Update Items'),
                  'Tambah Obat'        => $base->getLang('Tambah Obat'), 
                  'HIDE'               => ($fgid=='')?"style='display: none;'":"",
                  'HIDE2'              => "style='display: none;'",
                  'KODE OBAT'          => $base->getLang('Kode Obat'), 
                  'NAMA OBAT'          => $base->getLang('NAMA OBAT'),
                  'SATUAN'             => $base->getLang('SATUAN'),
                  'HARGA STANDAR'      => $base->getLang('HARGA STANDAR'),
                  'Principal'          => $base->getLang('Principal'),
				  'GOLONGAN'          => $base->getLang('Golongan'),
                  'VRHARGA1'           => $rharga1,
                  'VRHARGA2'           => $rharga2, 
                  'COMBO_PRINCIPAL'    => $combo_principal,
                  'Apply To All Items In Group' => $base->getLang('Apply To All Items In Group'),
                  'SID'                => MYSID,
                  'MOD'                => $mod,//add icep 120612
                  'MENU'               => $menu,//add icep 120612
            ));
            
            //$addSQL = ($key!='')?" AND (lower(b.nama_brg) LIKE lower('%{$key}%') OR lower(b.kode_brg) LIKE lower('%{$key}%'))":"";
            $addSQL = ($key!='')?" AND (lower(b.kode_brg||b.nama_brg) LIKE lower('%{$key}%'))":"";
            if(($rharga1!='') && ($rharga2!=''))
            {
                $addSQL .= " AND (h.hna>={$rharga1} AND h.hna<={$rharga2})";
            }
            if($principal!='')
            {
                $addJOIN = " INNER JOIN mst_pabrik c ON(c.kode_pabrik=b.kode_pabrik AND c.kode_pabrik='$principal')";
            }
            
            if($kat != '')
            {
            	$addSQL .= " AND b.kel_brg = '".$kat."'";
            }

            if($periode_id != '')
            {
            	$addSQL .= " AND h.periode_id = '".$periode_id."'";
            }

            if($fgid!='')
            {
                $sql = "SELECT h.*,b.nama_brg,b.kode_satuan, golongan,d.class_name
						FROM mst_harga_perusahaan h
						INNER JOIN mst_barang b ON(h.kode_brg=b.kode_brg)
                        INNER JOIN mst_golongan c ON(c.kode_golongan=b.kode_golbrg)
                        LEFT JOIN hotel_class d ON d.hcid = h.hcid
                        LEFT JOIN periode_tarif f ON f.periode_id = h.periode_id
                        {$addJOIN}
						WHERE h.fgid={$fgid} AND h.hcid={$hcid} AND f.is_active = 't' AND b.is_aktif IS TRUE {$addSQL}
                        ORDER BY b.nama_brg";
                
                if(!empty($this->P))	$arr=$this->P;
        		else if(!empty($this->Q))	$arr=$this->Q;
        		foreach($arr as $k => $v){
        	      		if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
        	  	}  
        		$link .= $add_link;
        	 	
        		//print_r($link);
        		
        		global $QUERY_STRING;
        	 	$QUERY_STRING = $link; 
        		
        		$p = new TeraNavbar($base,'row');
        		$p->show_page_num=false;
        	    $maxnum = 30;

			if ($is_excel == 'yes' || $is_print == 'yes')
				$rs = $base->dbQuery($sql); //ngga ada paging
			else
				$rs = $p->Execute($sql, $maxnum, $maxnum);

        		$l = "";
        		$links = $p->getlinks("all", "on");
        		for ($y = 0; $y < count($links); $y++)
        		{
        			$l .= $links[$y] . "&nbsp;&nbsp;";
        		}
        		$tpl->assign('PREVNEXT',$l);
        		if($rs->EOF)
        		{
        			$tpl->assign(array(
                          'row'   => '<tr><td align="left" colspan="8">Tidak ada data</td></tr>',
                          'HIDE2' => 'style="display: none;"'));
        		}
                else
                {
                    $tpl->assign('HIDE2','');
                }
                
        		$no=1*$arr['row']*30;
                $id=0;
        		while(!$rs->EOF)
        		{
                    $tpl->assignDynamic('row',array(
                          'VNO' 	       => "<img src='images/mark1.gif' border='0' style='cursor :pointer;' onclick='removeItem(".$rs->fields['mhpid'].",$id);'>",  
                          'VID'            => $id++, 
						  'VKODE'	       => $rs->fields['kode_brg'],
                          'VMHPID'         => $rs->fields['mhpid'],
						  'VITEM_NAME'     => $rs->fields['nama_brg'],
						  'VSATUAN'	       => $rs->fields['kode_satuan'],
						  'VKELAS'	       => $rs->fields['class_name'],
						  'VPERIODE'			=> $rs->fields['periode_start'],
						  'VHARGADSR'      => number_format($rs->fields['hna'],0,'',''),
						  'VMARGIN_PERSEN' => $rs->fields['margin_persen'],
						  'VMARGIN_RP'     => $rs->fields['margin_rp'],
						  'VSELLING'       => $this->format_money($base,$rs->fields['selling']),
                          'VGOL'           => $rs->fields['golongan']
						));
					$tpl->parseConcatDynamic('row');
					$rs->moveNext();
      		    }
            }
            else
            {
                $tpl->assign(array('row'=>'<tr><td colspan="8">&nbsp;</td></tr>','PREVNEXT'=>''));
                
            }         
			
			$this->tpl = $tpl;
	}/*}}}*/	
	
//	CRONJOBS Tarif Obat===================================
	
	function sub_tarif_perusahaan_list_cronjobs($base)/*{{{*/
	{
			$tpl = $base->_get_tpl('tarif_perusahaan_list_cronjobs.html');
            $tpl->defineDynamicBlock('row');
			$dp = new dateparse();   
           # $base->db->debug =true;
			
			$key       = trim($this->get_var('key'));
			$fgid      = $this->get_var('fgid');
			$hcid      = $this->get_var('hcid',0);
            $principal = $this->get_var('principal');
           
            $rt        = $base->dbQuery("select fgname,fgid from firm_group order by fgname");
			$tipe      = $rt->getMenu2('fgid', $fgid, true, false, '', 'id="fgid" class="textbox" onchange="viewItemsGroup();"');
			$rs_kelas  = $base->dbQuery("SELECT class_name, hcid FROM hotel_class WHERE is_delete='f' OR is_delete IS NULL ORDER BY class_name");
            $kelas     = $rs_kelas->getMenu2('hcid',$hcid,false, false,'', 'id="hcid" class="textbox" onchange="viewItemsGroup();"');
            $rharga1   = $this->get_var('rharga1');
            $rharga2   = $this->get_var('rharga2');  
            $rs_principal    = $base->dbQuery("SELECT nama_pabrik, kode_pabrik FROM mst_pabrik ORDER BY nama_pabrik");
            $combo_principal = $rs_principal->getMenu2('principal',$principal,true,false,'',"id='principal' class='textbox'");
            
			$rsh    = $base->dbQuery("SELECT date(tanggal_berlaku) as tgl, * FROM mst_harga_perusahaan_cronjobs_header where is_update=false");
			$tmp_date=explode("-", $rsh->fields['tgl']);
			$tanggal = "$tmp_date[2]-$tmp_date[1]-$tmp_date[0]";
			$tanggal =($tanggal=='--')?date('d-m-Y'):$tanggal;
			
            $tpl->assign(array(
                  'TITLE'              => $base->getLang('Setup Harga Jual Periode Tertentu'),  
                  'TIPE'               => $tipe,
                  'VKEY'	           => $key,
                  'Group Tarif'        => $base->getLang('Group Tarif'), 
                  'Kelas'              => $base->getLang('Kelas'),
                  'Range Harga'        => $base->getLang('Range Harga'),
                  'CB_KELAS'           => $kelas,
                  'SEARCH'             => $base->getLang('Cari Item'),
                  'Views'              => $base->getLang('Views'),
                  'Update Items'       => $base->getLang('Update Items'),
                  'Tambah Item'        => $base->getLang('Tambah Item'), 
                  'HIDE'               => ($fgid=='')?"style='display: none;'":"",
                  'HIDE2'              => "style='display: none;'",
                  'KODE ITEM'          => $base->getLang('Kode Item'), 
                  'NAMA ITEM'          => $base->getLang('Nama Item'),
                  'SATUAN'             => $base->getLang('SATUAN'),
                  'HARGA STANDAR'      => $base->getLang('HARGA STANDAR'),
                  'Principal'          => $base->getLang('Principal'),
                  'VRHARGA1'           => $rharga1,
                  'VRHARGA2'           => $rharga2, 
                  'COMBO_PRINCIPAL'    => $combo_principal,
                  'Apply To All Items In Group' => $base->getLang('Apply To All Items In Group'),
                  'SID'                => MYSID,
				  'VNAMA'			   => ($fgid=='')?'':$base->dbGetOne("select fgname from firm_group where fgid=".$fgid),	
				  'VNAMAKELAS'		   => ($hcid=='')?'':$base->dbGetOne("select class_name from hotel_class where hcid=".$hcid),
				  'Tanggal Berlaku'		=> $base->getLang('Tanggal Berlaku'),
				  'tgl1'				=> $tanggal,
				  'vmhpchid'			=> $rsh->fields['mhpchid'],
            ));
            
            $addSQL = ($key!='')?" AND (lower(b.nama_brg) LIKE lower('%{$key}%') OR lower(b.kode_brg) LIKE lower('%{$key}%'))":"";
            
            if(($rharga1!='') && ($rharga2!=''))
            {
                $addSQL .= " AND (h.hna>={$rharga1} AND h.hna<={$rharga2})";
            }
            if($principal!='')
            {
                $addJOIN = " INNER JOIN mst_pabrik c ON(c.kode_pabrik=b.kode_pabrik AND c.kode_pabrik='$principal')";
            }
            
            if($fgid!='')
            {
                $sql = "SELECT h.*,b.nama_brg,b.kode_satuan, b.hna AS harga_baru, (CASE WHEN h.hcid=0 THEN persenop ELSE persenip END) AS ppn_persen
						FROM mst_harga_perusahaan_cronjobs h
						INNER JOIN mst_barang b ON(h.kode_brg=b.kode_brg)
                        INNER JOIN mst_golongan g ON (b.kode_golbrg=g.kode_golongan AND (g.is_log='f' OR g.is_log IS NULL))
                        {$addJOIN}
						WHERE b.is_aktif=true and h.fgid={$fgid} AND h.hcid={$hcid} {$addSQL}
                        ORDER BY b.nama_brg";
                
                if(!empty($this->P))	$arr=$this->P;
        		else if(!empty($this->Q))	$arr=$this->Q;
        		foreach($arr as $k => $v){
        	      		if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
        	  	}  
        		$link .= $add_link;
        	 	
        		//print_r($link);
        		
        		global $QUERY_STRING;
        	 	$QUERY_STRING = $link; 
        		
        		$p = new TeraNavbar($base,'row');
        		$p->show_page_num=false;
        	    $maxnum = 30;
        		$rs = $p->Execute($sql,$maxnum,$maxnum);
        		$l = "";
        		$links = $p->getlinks("all", "on");
        		for ($y = 0; $y < count($links); $y++)
        		{
        			$l .= $links[$y] . "&nbsp;&nbsp;";
        		}
        		$tpl->assign('PREVNEXT',$l);
        		if($rs->EOF)
        		{
        			$tpl->assign(array(
                          'row'   => '<tr><td align="left" colspan="8">Tidak ada data</td></tr>',
                          'HIDE2' => 'style="display: none;"'));
        		}
                else
                {
                    $tpl->assign('HIDE2','');
                }
                
        		$no=1*$arr['row']*30;
                $id=0;
        		while(!$rs->EOF)
        		{
  		            $harga_margin = $rs->fields['hna']+$rs->fields['margin_rp'];
                    $tpl->assignDynamic('row',array(
                          'VNO' 	       => "<img src='images/mark1.gif' border='0' style='cursor :pointer;' onclick='removeItem(".$rs->fields['mhpcid'].",$id);'>",  
                          'VID'            => $id++, 
						  'VKODE'	       => $rs->fields['kode_brg'],
                          'VMHPID'         => $rs->fields['mhpcid'],
						  'VITEM_NAME'     => $rs->fields['nama_brg'],
						  'VSATUAN'	       => $rs->fields['kode_satuan'],
						  'VHARGADSR'      => number_format($rs->fields['hna'],0,'',''),
                          'VHARGA_STANDAR_BARU' => number_format($rs->fields['harga_baru'],0,'',''),
						  'VMARGIN_PERSEN' => $rs->fields['margin_persen'],
						  'VMARGIN_RP'     => $rs->fields['margin_rp'],
						  'VSELLING'       => $rs->fields['selling'],
                          'VHARGA_MARGIN'  => $harga_margin,
                          'VPPN_PERSEN'    => $rs->fields['ppn_persen'],
                          'VPPN_RP'        => ($rs->fields['ppn_persen']/100)*$harga_margin,
                          'LEGEND'         => (number_format($rs->fields['hna'],0,'','')!=number_format($rs->fields['harga_baru'],0,'',''))?'style="color:red;"':"",
						  
						));
					$tpl->parseConcatDynamic('row');
					$rs->moveNext();
      		    }
            }
            else
            {
                $tpl->assign(array('row'=>'<tr><td colspan="8">&nbsp;</td></tr>','PREVNEXT'=>''));
                
            }       
			$this->tpl = $tpl;
	}/*}}}*/
	
	
	function sub_act_update_item_cronjobs($base)/*{{{*/
    {
        #$base->db->debug = true;
        $pid              = $_SESSION['userdata']->pid;
        $fgid             = $this->get_var('fgid');
        $hcid             = $this->get_var('hcid',0);
        $kode_brg         = $this->get_var('kode_brg');
        $mhpid            = $this->get_var('mhpid');
        $all_data         = $this->get_var('all_item');
        $harga_dasar      = $this->get_var('harga_dasar');
        $margin_persen    = $this->get_var('margin_persen');
        $margin_rp        = $this->get_var('margin_rp');
        $selling          = $this->get_var('selling');
        $hmargin_persen   = $this->get_var('hmargin_persen','0');
        $hmargin_rp       = $this->get_var('hmargin_rp','0');
        $rharga1          = $this->get_var('rharga1');
        $rharga2          = $this->get_var('rharga2');
        $principal        = $this->get_var('principal');
		$tanggal_berlaku  = $this->get_var('tgl1');
		$mhpchid		  = $this->get_var('mhpchid');	 
        
        $base->db->beginTrans();
        $ok = true;
         $sql="UPDATE mst_harga_perusahaan_cronjobs_header
                      SET modify_id =($pid),
                          modify_time=now(),
                          tanggal_berlaku='".$tanggal_berlaku."'
                      WHERE mhpchid={$mhpchid} ";
	            $ok=$base->dbQuery($sql);
        if($all_data=='on')
        {
            if(($rharga1!='') AND ($rharga2!=''))
            $addSQL = " AND b.hna BETWEEN $rharga1 AND $rharga2 ";
            
            if($principal!='')
            {
                $addJOIN = " INNER JOIN mst_pabrik p ON(p.kode_pabrik=b.kode_pabrik AND p.kode_pabrik='$principal')";
            }
            
            $sql = "SELECT b.kode_brg, b.hna, 
                            (CASE WHEN {$hcid}=0 THEN b.persenop ELSE b.persenip END) AS ppn, 
                           (CASE WHEN {$hcid}=0 THEN b.hna+((b.persenop/100)*b.hna) ELSE b.hna+((b.persenip/100)*b.hna) END) AS harga_dasar 
                    FROM mst_barang b
                        INNER JOIN mst_harga_perusahaan_cronjobs d ON (b.kode_brg=d.kode_brg AND d.fgid={$fgid} AND d.hcid={$hcid})
						INNER JOIN mst_kel_brg c ON (b.kel_brg=c.kel_brg)
					    INNER JOIN mst_golongan g ON (b.kode_golbrg=g.kode_golongan)
                        $addJOIN
                    WHERE 1=1 $addSQL                        
                    ORDER BY b.nama_brg";
            
            $rs = $base->dbQuery($sql);
            
            while(!$rs->EOF)
            {
                if(!$ok) break;
                //selling IP
                if(($hmargin_persen=='0') && ($hmargin_rp=='0'))
                {
                    $selling       = number_format($rs->fields['harga_dasar'],0,'','');
                    $persen_margin = 0;
                    $rp_margin     = 0;
                }
                elseif($hmargin_persen=='0')
                {
                    $harga_margin  = $rs->fields['hna']+$hmargin_rp;
                    $persen_margin = number_format(($hmargin_rp/$rs->fields['hna'])/100,2,'.','');
                    $rp_margin     = $hmargin_rp;
                    $selling       = $harga_margin + ($harga_margin * ($rs->fields['ppn']/100));
                    $selling       = number_format($selling,0,'','');
                }
                else
                {
                    $persen_margin = $hmargin_persen;
                    $rp_margin     = ($hmargin_persen/100)*$rs->fields['hna'];
                    $harga_margin  = $rs->fields['hna']+(($hmargin_persen/100)*$rs->fields['hna']);
                    $rp_margin     = number_format($rp_margin,0,'','');
                    $selling       = $harga_margin + ($harga_margin * ($rs->fields['ppn']/100));
                    $selling       = number_format($selling,0,'','');
                }
         
                $sql="UPDATE mst_harga_perusahaan_cronjobs
                      SET modify_id =($pid),
                          modify_time=now(),
                          hna=".number_format($rs->fields['harga_dasar'],0,'','').", 
                          selling={$selling}, 
                          margin_persen=($persen_margin),
                          margin_rp={$rp_margin}
                      WHERE fgid={$fgid} AND hcid={$hcid} AND kode_brg='".$rs->fields['kode_brg']."'";
	            $ok=$base->dbQuery($sql);
				$rs->movenext();
            }
         
        }
        else
        {
            foreach($kode_brg as $id => $value)
            {  
             
                if(!$ok) break;
                
                $sql="UPDATE mst_harga_perusahaan_cronjobs 
                      SET modify_id= {$pid},
                          hna=".$harga_dasar[$id].",
                          selling=".$selling[$id].", 
                          margin_persen=".$margin_persen[$id].", 
                          margin_rp=".$margin_rp[$id]."
                      WHERE mhpcid=".$mhpid[$id]; 
	            $ok=$base->dbQuery($sql);    
            }    
        }
        
        if($base->db->debug==true) die("DEBUG");
        if($ok)
        {
       	    $base->db->commitTrans();
            //$base->db->rollBackTrans();
            
            echo "<script language='javascript'>
                          window.alert('Data Berhasil Disimpan...');  
                          window.location.replace('?mod=tarif_perusahaan&cmd=tarif_perusahaan_list_cronjobs&fgid={$fgid}&hcid={$hcid}&".MYSID."');                              
                  </script>";
            
        }
        else
        {
            $base->db->rollBackTrans();
            echo "<script language='javascript'>
                          window.alert('Data GAGAL Disimpan...'); 
                          //window.location.replace('?mod=tarif_perusahaan&cmd=tarif_perusahaan_list_cronjobs&fgid={$fgid}&hcid={$hcid}&".MYSID."');                         
                  </script>";
        }

    }/*}}}*/
	
	function sub_addnew_item_cronjobs($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('item_perusahaan_add_cronjobs.html');
		$tpl->DefineDynamicBlock('row');
		#$base->db->debug =true;
        $kel_brg       = $this->get_var('kel_brg', -1);
		$kode_golongan = $this->get_var('kode_golongan', -1);
        $kode_pabrik   = $this->get_var('kode_pabrik',-1);
		$nama          = $this->get_var('nama');
        $fgid          = $this->get_var('fgid');
        $hcid          = $this->get_var('hcid'); 
		$ci            = $base->dbQuery("(select 'ALL' as kel_brg, '-1' as coa_inv) UNION ALL (SELECT kel_brg,kel_brg FROM mst_kel_brg ORDER BY kel_brg)");                        
		$cat           = $ci->getMenu2('kel_brg', $kel_brg, false, false, '-1', 'id="kel_brg" class="textbox"');
	    $rharga1       = $this->get_var('rharga1');
        $rharga2       = $this->get_var('rharga2');
        $askes         = $this->get_var('askes');

        $gi = $base->dbQuery("(select 'ALL' as golongan, '-1' as kode_golongan) 
                              UNION ALL 
                              (SELECT golongan,kode_golongan FROM mst_golongan WHERE is_log='f' OR is_log IS NULL ORDER BY golongan)"); // kategori item
		$gol = $gi->getMenu2('kode_golongan', $kode_golongan, false, false, '-1', 'id="kode_golongan" class="textbox"');
		
        $principal = $base->dbQuery("(SELECT 'ALL' AS nama_pabrik, '-1' AS kode_pabrik)
                                      UNION ALL 
                                     (SELECT nama_pabrik, kode_pabrik FROM mst_pabrik ORDER BY nama_pabrik)");
        
		$tpl->assign(array(
				'SID'              => MYSID,
				'KATEGORI'         => $cat,
				'GOLONGAN'         => $gol,
                'CB_PRINCIPAL'     => $principal->getMenu2('kode_pabrik',$kode_pabrik,false,false,'id="kode_pabrik"'),
                'TIPE'	           => $tipe,
                'kel_brg'	       => $kel_brg,
                'kode_golongan'	   => $kode_golongan,
                'VFGID'            => $fgid,
                'VHCID'            => $hcid, 
                'VKEY'             => $nama,
                'VRHARGA1'         => $rharga1,
                'VRHARGA2'         => $rharga2, 
                'CENTANG'          => ($askes=='on')?"checked='checked'":"", 
				'TITLE_ITEM_LIST'  => $base->getLang('Tambah & Setting Harga Jual Periode Tertentu'),
                'Margin Persen'    => $base->getLang('Margin Persen'),
				'kategori_item'    => $base->getLang('Kategori Item'),
				'golongan_item'    => $base->getLang('Golongan Item'),
                'Range Harga'      => $base->getLang('Range Harga'),
                'Principal'        => $base->getLang('Principal'),
                'All Selected Items' => $base->getLang('All Selected Items'),
				'item_name'        => $base->getLang('Nama Item'),
				'Save'             => $base->getLang('save'),
				'close_window'     => $base->getLang('Tutup')." Window",
				'KODE'             => $base->getLang('Kode'),
                'KODE ITEM'        => $base->getLang('KODE ITEM'), 
				'NAMA ITEM'        => $base->getLang('Nama Item'),
				'SATUAN'           => $base->getLang('Satuan'),
				'HARGA STANDAR'    => $base->getLang('Harga Standar'),				
				'PREVNEXT'         => '',
				'set'              => $base->getLang('Set'),
				'reset'            => $base->getLang('Reset'),
				'CHECK'            => '',
				'VNO'              => '',
				'VKODE'            => '',
				'VITEM_NAME'       => '',
				'VSATUAN'          => '',
				'VHARGADSR'        => '',
                'Apply To All Items' => $base->getLang('Apply To All Items')
		));
		
		if($this->get_var('bview')=='ok')
		{
			$addsql = '';
            $addsql2 = '';
			if($kel_brg!='-1' && $kel_brg!='')
			{
				$addsql .= " AND c.kel_brg='$kel_brg'";
			}
			
			if($kode_golongan!='-1' && $kode_golongan!='')
			{
				$addsql .= " AND g.kode_golongan='$kode_golongan'";
			}
			
			if($nama!='')
			{
				$addsql .= " AND lower(b.nama_brg) LIKE lower('%".$nama."%')";
			}
            
            if($askes=='on') 
            {
                $addsql .=" AND is_askes='t'";
            }
            else
            {
                $addsql .=" AND (is_askes='f' OR is_askes IS NULL)";
            }
            
            if($kode_pabrik!='-1') 
            {
                $addsql .=" AND b.kode_pabrik='{$kode_pabrik}'";
            }
            
            
            if(($rharga1!='') && ($rharga2!=''))
            {
                $addsql2 = " AND ((CASE WHEN {$hcid}=0 THEN b.hna+((b.persenop/100)*b.hna) ELSE b.hna+((b.persenip/100)*b.hna) END) BETWEEN {$rharga1} AND {$rharga2}+1)";
            }
            
			
			$sql = "SELECT b.kode_brg,b.nama_brg,b.kode_satuan,b.hna, b.persenop, b.persenip, b.hna,
                            (CASE WHEN {$hcid}=0 THEN b.persenop ELSE b.persenip END) AS ppn,
                           (CASE WHEN {$hcid}=0 THEN b.hna+((b.persenop/100)*b.hna) ELSE b.hna+((b.persenip/100)*b.hna) END) AS harga_standar1
                    FROM mst_barang b
						LEFT JOIN mst_kel_brg c ON (b.kel_brg=c.kel_brg)
					    INNER JOIN mst_golongan g ON (b.kode_golbrg=g.kode_golongan) 
                    WHERE b.kode_brg NOT IN(SELECT kode_brg FROM mst_harga_perusahaan_cronjobs WHERE fgid=$fgid AND hcid=$hcid) $addsql $addsql2
                    ORDER BY b.nama_brg";
				
				if(!empty($this->P))	$arr=$this->P;
        		else if(!empty($this->Q))	$arr=$this->Q;
        		foreach($arr as $k => $v){
        	      		if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
        	  	}
        		$link .= $add_link;
        	 	
        		//print_r($link);
        		
        		global $QUERY_STRING;
        	 	$QUERY_STRING = $link; 
        		
        		$p = new TeraNavbar($base,'row');
        		$p->show_page_num=false;
        	    $maxnum = 50;
        		$rs = $p->Execute($sql,$maxnum,$maxnum);
        		$l = "";
        		$links = $p->getlinks("all", "on");
        		for ($y = 0; $y < count($links); $y++)
        		{
        			$l .= $links[$y] . "&nbsp;&nbsp;";
        		}
        		$tpl->assign('PREVNEXT',$l);
        	
        		$no=1*$arr['row']*50;
				if($rs->recordCount()<1)
				{
					$tpl->assign('row','<tr><td colspan="8">'.$base->getLang('Data tidak ditemukan').'</td></tr>');
				}
				$parent_name = '';
				
				$id = 0;
				while(!$rs->EOF)
				{				
				    if($hcid=='0')
                    {
                        $harga_standar = $rs->fields['harga_standar1'];
                        $harga_standar = number_format($harga_standar,0,'','');
                    }
                    else
                    {
                        $harga_standar = $rs->fields['hna']+(($rs->fields['persenip']/100)*$rs->fields['hna']);
                        $harga_standar = number_format($harga_standar,0,'','');
                    }
				    
                    $selling       = $harga_standar;
                    $harga_standar = $rs->fields['hna'];
                    $harga_standar = number_format($harga_standar,0,'','');
                    
					$tpl->assignDynamic('row',array(
							'SID'   	 => MYSID,
							'VNO' 		 => $no,
                            'VID'        => $id++,   
							'VKODE_BRG'	 => trim($rs->fields['kode_brg']),
							'VITEM_NAME' => $rs->fields['nama_brg'],
							'VSATUAN'	 => $rs->fields['kode_satuan'],
							'VHARGADSR'	 => $harga_standar,
                            'VSELLING'   => $selling,
                            'VPPN'       => $rs->fields['ppn']
						));
					$tpl->parseConcatDynamic('row');
					$rs->moveNext();
					$no++;
				}

			$tpl->assign(array('JML' => $jml));

			}
            else
            {
                $tpl->assign('row','');
            }
		$this->tpl = $tpl;
	}/*}}}*/
	
	 function sub_act_add_items_cronjobs($base)/*{{{*/
    {
        $pid              = $_SESSION['userdata']->pid;
        $fgid             = $this->get_var('fgid');
        $hcid             = $this->get_var('hcid',0);
        $kode_brg         = $this->get_var('kode_brg');
        $nama_brg         = $this->get_var('nama_brg');
        $is_cek           = $this->get_var('is_cek');
        $all_data         = $this->get_var('all_data');
        $all_selected     = $this->get_var('all_selected2');
        $rharga1          = $this->get_var('rharga_1');
        $rharga2          = $this->get_var('rharga_2');
        $harga_dasar      = $this->get_var('harga_dasar');
        $margin_persen    = $this->get_var('margin_persen');
        $margin_rp        = $this->get_var('margin_rp');
        $selling          = $this->get_var('selling');
        $hmargin_persen   = $this->get_var('hmargin_persen2','0');
        $hmargin_rp       = $this->get_var('hmargin_rp2','0');
        $askes            = $this->get_var('is_askes');
		$tanggal_berlaku  = $this->get_var('tgl1');
        //$base->db->debug  = true;
        $base->db->beginTrans();
        $ok = true;
		$mhpchid=$base->dbGetOne("select nextval('mst_harga_perusahaan_cronjobs_header_mhpchid_seq') as kode");
        $sql="INSERT INTO mst_harga_perusahaan_cronjobs_header(mhpchid,fgid, hcid,modify_id,create_id,tanggal_berlaku) VALUES 
		({$mhpchid},{$fgid},{$hcid},{$pid},{$pid},'{$tanggal_berlaku}')"; 
		$ok=$base->dbQuery($sql);    

        if($all_data=='yes')
        {
            $addsql2 = "";
            if($askes=='on')
            {
                $addsql2 = " AND is_askes='t'";
            }
            else
            {
                $addsql2 = " AND (is_askes='f' OR is_askes IS NULL)";
            }
            $sql = "SELECT b.kode_brg, b.hna,
                           (CASE WHEN {$hcid}=0 THEN b.persenop ELSE b.persenip END) AS ppn, 
                           (CASE WHEN {$hcid}=0 THEN b.hna+((b.persenop/100)*b.hna) ELSE b.hna+((b.persenip/100)*b.hna) END) AS harga_dasar
                    FROM mst_barang b
						LEFT JOIN mst_kel_brg c ON (b.kel_brg=c.kel_brg)
					    INNER JOIN mst_golongan g ON (b.kode_golbrg=g.kode_golongan AND (g.is_log='f' OR g.is_log IS NULL)) 
                    WHERE b.kode_brg NOT IN(SELECT kode_brg FROM mst_harga_perusahaan_cronjobs WHERE fgid=$fgid AND hcid=$hcid) {$addsql2}
                    ORDER BY b.nama_brg";
            
            $rs = $base->dbQuery($sql);
            
            while(!$rs->EOF)
            {
                if(!$ok) break;
                //selling IP
                if(($hmargin_persen=='0') && ($hmargin_rp=='0'))
                {
                    $selling       = number_format($rs->fields['harga_dasar'],0,'','');
                    $persen_margin = 0;
                    $rp_margin     = 0;
                }
                elseif($hmargin_persen=='0')
                {
                    $harga_margin  = $rs->fields['hna']+$hmargin_rp;
                    $persen_margin = number_format(($hmargin_rp/$rs->fields['hna'])/100,2,'.','');
                    $rp_margin     = $hmargin_rp;
                    $selling       = $harga_margin + ($harga_margin * ($rs->fields['ppn']/100));
                    $selling       = number_format($selling,0,'','');
                }
                else
                {
                    $persen_margin = $hmargin_persen;
                    $rp_margin     = ($hmargin_persen/100)*$rs->fields['hna'];
                    $harga_margin  = $rs->fields['hna']+(($hmargin_persen/100)*$rs->fields['hna']);
                    $rp_margin     = number_format($rp_margin,0,'','');
                    $selling       = $harga_margin + ($harga_margin * ($rs->fields['ppn']/100));
                    $selling       = number_format($selling,0,'','');
                }
                
                $sql="INSERT INTO mst_harga_perusahaan_cronjobs(fgid, hcid, modify_id, create_id, kode_brg, hna, selling, margin_persen, margin_rp,mhpchid) 
	                          VALUES 
                              ({$fgid},{$hcid},{$pid},{$pid},'".$rs->fields['kode_brg']."',".number_format($rs->fields['harga_dasar'],0,'','').",".$selling.",".$persen_margin.",".$rp_margin.",{$mhpchid})"; 
	            $ok=$base->dbQuery($sql);
                $rs->movenext();
            }
         
        }
        elseif($all_selected=='yes')
        {
            $addsql2 = "";
            
            if($askes=='on')
            {
                $addsql2 = " AND is_askes='t'";
            }
            else
            {
                $addsql2 = " AND (is_askes='f' OR is_askes IS NULL)";
            }
            
            if(($rharga1!='') && ($rharga2!=''))
            {
                $addsql2 .= " AND ((CASE WHEN {$hcid}=0 THEN b.hna+((b.persenop/100)*b.hna) ELSE b.hna+((b.persenip/100)*b.hna) END) BETWEEN {$rharga1} AND {$rharga2}+1)";
            }
			
			$sql = "SELECT b.kode_brg, b.hna, 
                           (CASE WHEN {$hcid}=0 THEN b.persenop ELSE b.persenip END) AS ppn,
                           (CASE WHEN {$hcid}=0 THEN b.hna+((b.persenop/100)*b.hna) ELSE b.hna+((b.persenip/100)*b.hna) END) AS harga_dasar
                    FROM mst_barang b
						LEFT JOIN mst_kel_brg c ON (b.kel_brg=c.kel_brg)
					    INNER JOIN mst_golongan g ON (b.kode_golbrg=g.kode_golongan AND (g.is_log='f' OR g.is_log IS NULL)) 
                    WHERE b.kode_brg NOT IN(SELECT kode_brg FROM mst_harga_perusahaan_cronjobs WHERE fgid=$fgid AND hcid=$hcid) $addsql2
                    ORDER BY b.nama_brg";
            
            $rs = $base->dbQuery($sql);
            
            while(!$rs->EOF)
            {
                if(!$ok) break;
                //selling IP
                if(($hmargin_persen=='0') && ($hmargin_rp=='0'))
                {
                    $selling       = number_format($rs->fields['harga_dasar'],0,'','');
                    $persen_margin = 0;
                    $rp_margin     = 0;
                }
                elseif($hmargin_persen=='0')
                {
                    $harga_margin  = $rs->fields['hna']+$hmargin_rp;
                    $persen_margin = number_format(($hmargin_rp/$rs->fields['hna'])/100,2,'.','');
                    $rp_margin     = $hmargin_rp;
                    $selling       = $harga_margin + ($harga_margin * ($rs->fields['ppn']/100));
                    $selling       = number_format($selling,0,'','');
                }
                else
                {
                    $persen_margin = $hmargin_persen;
                    $rp_margin     = ($hmargin_persen/100)*$rs->fields['hna'];
                    $harga_margin  = $rs->fields['hna']+(($hmargin_persen/100)*$rs->fields['hna']);
                    $rp_margin     = number_format($rp_margin,0,'','');
                    $selling       = $harga_margin + ($harga_margin * ($rs->fields['ppn']/100));
                    $selling       = number_format($selling,0,'','');
                }
                
                $sql="INSERT INTO mst_harga_perusahaan_cronjobs(fgid, hcid, modify_id, create_id, kode_brg, hna, selling, margin_persen, margin_rp,mhpchid) 
	                          VALUES 
                              ({$fgid},{$hcid},{$pid},{$pid},'".$rs->fields['kode_brg']."',".number_format($rs->fields['harga_dasar'],0,'','').",".$selling.",".$persen_margin.",".$rp_margin.",{$mhpchid})"; 
	            $ok=$base->dbQuery($sql);
                $rs->movenext();
            }
        }
        else
        {
            foreach($kode_brg as $id => $value)
            {  
                if($is_cek[$id]=='yes')
                {
                    if(!$ok) break;
                    
                    $sql="INSERT INTO mst_harga_perusahaan_cronjobs(fgid, hcid, modify_id, create_id, kode_brg, hna, selling, margin_persen, margin_rp,mhpchid) 
		                          VALUES 
                                  ({$fgid},{$hcid},{$pid},{$pid},'{$value}',".$harga_dasar[$id].",".$selling[$id].",".$margin_persen[$id].",".$margin_rp[$id].",{$mhpchid})"; 
		            $ok=$base->dbQuery($sql);    
                }
                
            }    
        }
        
        if($base->db->debug)
        {
            $base->db->rollBackTrans();
            die("DEBUG CX");
        }
        if($ok)
        {
       	    $base->db->commitTrans();
            //$base->db->rollBackTrans();
            
            echo "<script language='javascript'>
                          window.alert('Data Berhasil Disimpan...');  
                          window.opener.location.replace('?mod=tarif_perusahaan&cmd=tarif_perusahaan_list_cronjobs&fgid={$fgid}&hcid={$hcid}&".MYSID."');
                          window.close();                               
                  </script>";
            
        }
        else
        {
            $base->db->rollBackTrans();
            echo "<script language='javascript'>
                          window.alert('Data GAGAL Disimpan...'); 
                          window.location.replace('popupW.php?mod=addnew_item_perusahaan_cronjobs&fgid={$fgid}&hcid={$hcid}&".MYSID."');                         
                  </script>";
        }

    }/*}}}*/
	
	function sub_get_harga_default($base)
	{
	 		
			$ok = true;
			#$base->db->debug=true;
			$pid 		= $_SESSION['userdata']->pid;
			$fgid   	= $this->get_var('fgid');
        	$hcid   	= $this->get_var('hcid',0);
			$allclass  	= $this->get_var('allclass');
			$tanggal_berlaku   = $this->get_var('tgl1');
			
			
			$addsql=($allclass==1)?"where fgid=$fgid ": "where fgid=$fgid and hcid=$hcid ";
		    $base->db->beginTrans();
			$ok=$base->dbQuery("delete from mst_harga_perusahaan_cronjobs $addsql ");
			
			if ($ok) $ok=$base->dbQuery("delete from mst_harga_perusahaan_cronjobs_header where is_update=false and date(tanggal_berlaku)='".$tanggal_berlaku."'");
			
			$mhpchid=$base->dbGetOne("select nextval('mst_harga_perusahaan_cronjobs_header_mhpchid_seq') as kode");
			if ($ok) $ok=$base->dbQuery("INSERT INTO mst_harga_perusahaan_cronjobs_header(mhpchid,fgid, hcid,modify_id,create_id,tanggal_berlaku) VALUES 
			({$mhpchid},{$fgid},{$hcid},{$pid},{$pid},'{$tanggal_berlaku}')"); 
		
		    if ($ok) $ok=$base->dbQuery("INSERT INTO mst_harga_perusahaan_cronjobs SELECT *,".$mhpchid." as mhpchid FROM mst_harga_perusahaan $addsql");
				
			if(!$ok || $base->db->debug==true)
        		{
					$base->db->rollBackTrans();
					die('ERROR<br>'.$sql);
				}
			else
			{
				$base->db->commitTrans();
				 die( "<script language='javascript'>
                          window.alert('Data Berhasil Disimpan...');  
                          window.location.replace('?mod=tarif_perusahaan&cmd=tarif_perusahaan_list_cronjobs&fgid={$fgid}&hcid={$hcid}&".MYSID."');
                          window.close();                               
                  </script>");
			}	
			
	}
	
	
	
	/// fungsi iki yang dijalanakan sama cronjobs nya...
	
	function sub_act_update_harga($base)
	{
	 		
			$ok = true;
			$pid = $_SESSION['userdata']->pid;
			$fgid   	= $this->get_var('fgid');
        	$hcid   	= $this->get_var('hcid');
			$addsql =" where 1=1 ";
			if ($fgid!='') {$addsql .="  AND a.fgid=$fgid";}
			if ($hcid!='') {$addsql .="  AND a.hcid=$hcid";}
			
			$sql = "SELECT a.mhpcid,a.hna,a.selling,a.margin_persen,a.margin_rp,a.fgid,a.hcid,a.kode_brg,b.mhpid
					from mst_harga_perusahaan_cronjobs a 
					LEFT JOIN mst_harga_perusahaan b 
						on a.kode_brg=b.kode_brg AND a.fgid=b.fgid and a.hcid=b.hcid $addsql ";
		    $rs = $base->dbQuery($sql);
           
			#$base->db->debug  = true;
        	$base->db->beginTrans();
			
            while(!$rs->EOF)
            {
                
				if (is_null($rs->fields['mhpid']))
				{
				 $sql="INSERT INTO mst_harga_perusahaan(fgid, hcid, modify_id, create_id, kode_brg, hna, selling, margin_persen, margin_rp) 
	                          VALUES 
                              (".$rs->fields['fgid'].",".$rs->fields['hcid'].",{$pid},{$pid},'".$rs->fields['kode_brg']."'
							  ,".number_format($rs->fields['hna'],0,'','').",".number_format($rs->fields['selling'],0,'','')."
							  ,".number_format($rs->fields['margin_persen'],0,'','').",".number_format($rs->fields['margin_rp'],0,'','').")"; 
				}
				else
				{
				$sql="UPDATE mst_harga_perusahaan
                      SET modify_id =($pid),
                          modify_time=now(),
                          hna=".number_format($rs->fields['hna'],0,'','').", 
                          selling=".number_format($rs->fields['selling'],0,'','').", 
                          margin_persen=".number_format($rs->fields['margin_persen'],0,'','').",
                          margin_rp=".number_format($rs->fields['margin_rp'],0,'','')."
                      WHERE fgid=".$rs->fields['fgid']." AND hcid=".$rs->fields['hcid']." AND kode_brg='".$rs->fields['kode_brg']."'";
				}	  
	            $ok=$base->dbQuery($sql);
				if (!$ok)
				{
					die('ERROR<br>'.$sql);
				}
				#die('ERROR<br>'.$sql);
			    $rs->movenext();
            }
			
			if ($ok) $ok=$base->dbQuery("INSERT INTO mst_harga_perusahaan_cronjobs_history SELECT * FROM mst_harga_perusahaan_cronjobs a $addsql ");
			if ($ok) $ok=$base->dbQuery("delete from mst_harga_perusahaan_cronjobs a $addsql;");
			if ($ok) $ok=$base->dbQuery("update mst_harga_perusahaan_cronjobs_header set is_update=true where is_update=false");
			
			if(!$ok || $base->db->debug==true)
        		{
					$base->db->rollBackTrans();
					die('ERROR<br>'.$sql);
				}
			else
			{
				$base->db->commitTrans();
				die('wokeh mas bro');
			}	
			
	}

	function sub_list_margin_jual($base)
	{
		if($this->S['userdata']->pid == 1)
			$base->db->debug = true;
		$is_excel = $this->get_var('is_excel');
		if ($is_excel == 1) {
			header('Content-Type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=margin_jual_list_excel.xls');
			$tpl = $base->_get_tpl('list_margin_jual_excel.html');

			$filename = $base->kcfg['basedir'] . "/styles/style.css";
			$fd = fopen($filename, "r");
			$css = fread($fd, filesize($filename));
			fclose($fd);
			$tpl->assign('STYLE.CSS', $css);

			$tpl->defineDynamicBlock('XLSHIDE');
			$tpl->assign('XLSHIDE', '');
		} else {
			$tpl = $base->_get_tpl('list_margin_jual_pc.html');
		}
		
		$tpl->defineDynamicBlock('row');

		$periode_id = $this->get_var('periode_id', $base->dbgetone("select periode_id FROM periode_tarif WHERE periode_start <= now() ORDER BY periode_start DESC LIMIT 1"));
		$fgid = $this->get_var('fgid');
		$hcid = $this->get_var('hcid');
	  $skid = $this->get_var('skid');	
	  $rhid = $this->get_var('rhid'); 
 
		$rs_periode = $base->dbQuery("SELECT periode_name||' [Start : '||to_char(periode_start,'dd-Mon-yyyy hh24:mi:ss')||']', periode_id
			FROM periode_tarif ORDER BY periode_start DESC");
		$rs_fgid = $base->dbQuery("SELECT fgname,fgid FROM firm_group ORDER BY fgname");
		$rs_hcid = $base->dbQuery("SELECT class_name,hcid FROM hotel_class WHERE is_delete <> 't' AND is_temp_closed <> 't' AND is_aktif = 't' ORDER BY urutan");
		$rs_tipe_tarif = $base->dbQuery("SELECT skname,skid FROM sub_kategori ORDER BY skid ASC");
		$rs_range_harga = $base->dbQuery("SELECT batas_bawah || ' - ' || batas_atas AS range, rhid FROM range_harga ORDER BY batas_bawah");


      	$tpl->assign(array(			
			'cb_periode' => $rs_periode->getMenu2('periode_id',$periode_id,false,false,1,'id="periode_id"'),
			'cb_fgid' => $rs_fgid->getMenu2('fgid',$fgid,true,false,1,'id="fgid"'),
			'cb_hcid' => $rs_hcid->getMenu2('hcid',$hcid,true,false,1,'id="hcid"'),
			'cb_tipe_tarif' => $rs_tipe_tarif->getMenu2('skid',$skid,true,false,1,'id="skid"'),
			'cb_range_harga' => $rs_range_harga->getMenu2('rhid', $rhid, true, false, 1, 'id="rhid"')
		));

      	$add_filter = '';      	
				if($periode_id!='') $add_filter .=" AND b.periode_id='$periode_id'";
      	if($hcid!='') $add_filter .=" AND a.hcid='$hcid'";		
			  if($fgid!='') $add_filter .=" AND b.fgid='$fgid'";
			  if($skid!='') $add_filter .=" AND b.skid='$skid'";
			  if($rhid!='') $add_filter .=" AND b.rhid='$rhid'";
		

      	$rs = $base->dbQuery("SELECT a.hcid, a.class_name, COALESCE(b.margin,0) AS margin, c.batas_bawah || ' - ' || c.batas_atas AS range ,
									c.batas_bawah, c.batas_atas, d.fgname,e.skname
								FROM hotel_class a
									LEFT JOIN mst_margin_obat_kelas b ON a.hcid=b.hcid
									LEFT JOIN range_harga c ON b.rhid=c.rhid
									LEFT JOIN firm_group d ON (b.fgid = d.fgid)
									LEFT JOIN sub_kategori e ON (b.skid = e.skid)
								WHERE 1=1 $add_filter
								ORDER BY a.urutan, d.fgname, c.batas_bawah, e.skid");
      	if($rs->EOF) $tpl->assign('row','<tr><td colspan="4">Data tidak ditemukan !</td></tr>');
		$no = 1;            
		while(!$rs->EOF)
		{			
			// $range = $rs->fields['range'];
			$batas_bawah = $this->format_money($base,$rs->fields['batas_bawah']);
			$batas_atas = $this->format_money($base,$rs->fields['batas_atas']);
			$range = ($rs->fields['batas_bawah']!='' && $rs->fields['batas_atas'] != '' ) ?  $batas_bawah.' - '.$batas_atas : '';
			
			$tpl->assignDynamic('row',array(
				'vno' 				=> $no++,
				'vkelas'       		=> $rs->fields['class_name'],
				'vmargin'         	=> $rs->fields['margin'],				
				'vgroup_tarif'  	=> $rs->fields['fgname'],
				'vtipe_tarif'   	=> $rs->fields['skname'],
				'vrange'          	=> $range
			));
			
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}

		$this->tpl = $tpl;
    }

    function sub_proses_margin_jual_barang($base)
	{
		$tpl = $base->_get_tpl('proses_margin_jual_barang_pc.html');
		#$base->db->debug =true;
		$rs_periode = $base->dbQuery("SELECT periode_name||' [Start : '||to_char(periode_start,'dd-Mon-yyyy hh24:mi:ss')||']', periode_id
			FROM periode_tarif ORDER BY periode_start DESC");
		$rs_hcid = $base->dbQuery("SELECT class_name,hcid FROM hotel_class WHERE is_delete <> 't' AND is_temp_closed <> 't' AND is_aktif = 't' ORDER BY urutan");
		$rs_fgid = $base->dbQuery("SELECT fgname,fgid, 2 urutan FROM firm_group ORDER BY fgname");
		$rs_range = $base->dbQuery("SELECT batas_bawah || ' - ' || batas_atas AS range, rhid FROM range_harga ORDER BY batas_bawah");
		$rs_tipe_tarif = $base->dbQuery("SELECT skname,skid FROM sub_kategori ORDER BY skid ASC");
		
		$tpl->assign(array(
			'cb_periode' => $rs_periode->getMenu2('periode_id',$rs_periode->fields['periode_id'],false,false,1,'id="periode_id" onchange="ganti_kategori();"'),
			'cb_hcid' => $rs_hcid->getMenu2('hcid',$hcid,true,false,1,'id="hcid" onchange="ganti_kategori();"'),
			'cb_range'    => $rs_range->getMenu2('rhid',$rhid,false,false,1,'id="rhid" onchange="ganti_kategori();"'),
			'cb_fgid' 		=> $rs_fgid->getMenu2('fgid',$fgid,true,false,1,'id="fgid" onchange="ganti_kategori();"'),
			'cb_tipe_tarif' => $rs_tipe_tarif->getMenu2('skid',$skid,true,false,1,'id="skid"')
		));
		
		$this->tpl = $tpl;
	}

	function sub_get_margin_jual_barang($base)
	{		
		$margin = $base->dbGetOne("SELECT margin FROM mst_margin_obat_kelas WHERE hcid='".$this->get_var('hcid')."' AND rhid=".$this->get_var('rhid')."  AND fgid=".$this->get_var('fgid','0')." AND periode_id = ".$this->get_var('periode_id'));
		
		die($margin);
	}

	function sub_save_margin_jual_barang($base)
	{
		//$base->db->debug = true;
		$hcid     = $this->get_var('hcid');
		$tipe_update = $this->get_var('tipe_update');
		$margin      = $this->get_var('margin');
		$rhid        = $this->get_var('rhid');
		$fgid        = $this->get_var('fgid');
		$skid        = $this->get_var('skid');
		$periode_id  = $this->get_var('periode_id');
		$pid         = $_SESSION['userdata']->pid;
		$base->db->beginTrans();
		
		if($tipe_update=='1')
		{			
				$addSqlFgid = "";
				$addSqlFgid .= ($fgid !='' ) ? " AND fgid=$fgid " : "";
				
				$sql_fgid = "SELECT fgid FROM firm_group WHERE 1=1 $addSqlFgid ";
				$rs_fgid = $base->dbQuery($sql_fgid);
				
				$ok = true;
				
				while(!$rs_fgid->EOF)
				{
					if(!$ok) break;
					
					$fgid2 = $rs_fgid->fields['fgid'];
					
					$mmokid  =$base->dbGetOne("SELECT mmokid FROM mst_margin_obat_kelas WHERE hcid='$hcid' AND fgid=$fgid2 AND rhid=$rhid AND periode_id = $periode_id");
					
					if($mmokid!='')
					$ok = $base->dbQuery("UPDATE mst_margin_obat_kelas SET margin=$margin, rhid=$rhid, modify_id=$pid, modify_time='now()' WHERE mmokid=$mmokid");
					else
					$ok = $base->dbQuery("INSERT INTO mst_margin_obat_kelas (hcid, fgid , margin, skid, rhid, periode_id, create_id) VALUES($hcid,$fgid2,$margin, $skid, $rhid, $periode_id, $pid)");
					
					$rs_fgid->moveNext();
				}
		}
		else if($tipe_update=='2')
		{
				$rs = $base->dbQuery("SELECT hcid FROM hotel_class WHERE is_delete <> 't' AND is_temp_closed <> 't' AND is_aktif = 't'");
				
				$addSqlFgid = "";
				$addSqlFgid .= ($fgid !='' ) ? " AND fgid=$fgid " : "";				
				$sql_fgid = "SELECT fgid FROM firm_group WHERE 1=1 $addSqlFgid ";
				$rs_fgid = $base->dbQuery($sql_fgid);			
			
				$ok = true;
				
				while(!$rs->EOF)
				{
						if(!$ok) break;
						
						$rs_fgid->movefirst();
						
						while(!$rs_fgid->EOF)
						{
							if(!$ok) break;
							
							$fgid2 = $rs_fgid->fields['fgid'];
							
							$mmokid = $base->dbGetOne("SELECT mmokid FROM mst_margin_obat_kelas WHERE hcid=".$rs->fields['hcid']." AND fgid=$fgid2 AND rhid=$rhid AND periode_id = $periode_id");
							
							if($mmokid=='')
							$ok = $base->dbQuery("INSERT INTO mst_margin_obat_kelas (hcid, fgid, rhid, margin, periode_id, create_id) VALUES(".$rs->fields['hcid'].",$fgid2,$rhid, $margin, $periode_id, $pid)");
							else
							$ok = $base->dbQuery("UPDATE mst_margin_obat_kelas SET margin=$margin, modify_id=$pid, modify_time='now()' WHERE mmokid=$mmokid");
						
							$rs_fgid->movenext();
						}
						
						$rs->movenext();
				}	
		}
		else if($tipe_update=='3' && $fgid!='') //per group tarif
		{			
			$sql = "SELECT hcid FROM hotel_class WHERE is_delete <> 't' AND is_temp_closed <> 't' AND is_aktif = 't'";
			$rs = $base->dbQuery($sql);
			
			$ok = true;
			
			while(!$rs->EOF)
			{
				if(!$ok) break;
				
				$mmokid = $base->dbGetOne("SELECT mmokid FROM mst_margin_obat_kelas WHERE hcid=".$rs->fields['hcid']." AND rhid=$rhid AND fgid=$fgid AND periode_id = $periode_id");
				
				if($mmokid=='')
					$ok = $base->dbQuery("INSERT INTO mst_margin_obat_kelas (hcid,fgid,skid, rhid, margin, periode_id, create_id) 
															VALUES(".$rs->fields['hcid'].",$fgid, $skid, $rhid, $margin, $periode_id, $pid)");
				else
					$ok = $base->dbQuery("UPDATE mst_margin_obat_kelas SET margin=$margin, modify_id=$pid, modify_time = 'now()', hcid=".$rs->fields['hcid']." WHERE mmokid=$mmokid");
				
				$rs->movenext();
			}
		}

		else if($tipe_update=='4' && $skid!='') //per sub kategori
        {

                $add = "";

                if($hcid != ''){
                        $add = " AND hcid = $hcid";
                }

                $sql = "SELECT hcid FROM hotel_class WHERE is_delete <> 't' AND is_temp_closed <> 't' AND is_aktif = 't' $add ";
                $rs = $base->dbQuery($sql);

                $ok = true;

                while(!$rs->EOF)
                {
                        if(!$ok) break;
                        $mmokid = $base->dbGetOne("SELECT mmokid FROM mst_margin_obat_kelas WHERE hcid=".$rs->fields['hcid']." AND rhid=$rhid AND fgid=$fgid AND skid=$skid AND periode_id = $periode_id");

                        if($mmokid=='')
                                $ok = $base->dbQuery("INSERT INTO mst_margin_obat_kelas (hcid,fgid,skid, rhid, margin, periode_id, create_id)
                                                                                                                VALUES(".$rs->fields['hcid'].",$fgid,$skid, $rhid, $margin, $periode_id, $pid)");
                        else
                                $ok = $base->dbQuery("UPDATE mst_margin_obat_kelas SET margin=$margin, modify_id=$pid, modify_time = 'now()', hcid=".$rs->fields['hcid']." WHERE mmokid=$mmokid");

                        $rs->movenext();
                }
        }

		
		if($base->db->debug)
		{
				$base->db->rollbackTrans();
				die("DEBUG CX");
		}
		if($ok)
		{
				$base->db->commitTrans();
				
				echo"<script>alert('data berhasil diupdate !');
						 window.location.replace('?mod=tarif_perusahaan&cmd=list_margin_jual');
						</script>";
		}
		else
		{
				$base->db->rollbackTrans();
				
				echo"<script>alert('data GAGAL diupdate !');
						 window.location.replace('?mod=tarif_perusahaan&cmd=proses_margin_jual_barang');
						</script>";
		}
	}
	
	function sub_list_margin_jual_versi_kedoya($base){			
		$tpl = $base->_get_tpl('list_margin_jual.html');
		$tpl->defineDynamicBlock('row');
		#$base->db->debug = true;
		$kel_brg = $this->get_var('kel_brg');
		$fgid = $this->get_var('fgid');
		$is_logistik = $this->get_var('is_logistik');
		
		$rs_kategori = $base->dbQuery("SELECT kel_brg, kel_brg FROM mst_kel_brg ORDER BY kel_brg");
		
		$rs_fgid = $base->dbQuery("SELECT fgname,fgid FROM firm_group ORDER BY fgname");
		
		$tpl->assign(array(
			'cb_kategori' => $rs_kategori->getMenu2('kel_brg',$kel_brg,true,false,1,'id="kel_brg"'),
			'cb_fgid' 		=> $rs_fgid->getMenu2('fgid',$fgid,true,false,1,'id="fgid"'),
			'sel1'        => ($is_logistik=='f')?'selected="selected"':'',
			'sel2'        => ($is_logistik=='t')?'selected="selected"':'',
		));
		
		if($kel_brg!='') $add_filter =" AND a.kel_brg='$kel_brg'";
		
		if($is_logistik!='') $add_filter .=" AND a.is_log='$is_logistik'";
		
		if($fgid!='') $add_filter .=" AND b.fgid='$fgid'";
		
		$rs = $base->dbQuery("SELECT a.kel_brg, COALESCE(b.margin,0) AS margin, a.is_log, c.batas_bawah || ' - ' || c.batas_atas AS range ,
														c.batas_bawah, c.batas_atas, d.fgname
													FROM mst_kel_brg a
														LEFT JOIN mst_margin_obat b ON a.kel_brg=b.kel_brg
														LEFT JOIN range_harga c ON b.rhid=c.rhid
														LEFT JOIN firm_group d ON (b.fgid = d.fgid)
													WHERE 1=1 $add_filter
													ORDER BY kel_brg, d.fgname, c.batas_bawah");
		
		if($rs->EOF) $tpl->assign('row','<tr><td colspan="4">Data tidak ditemukan !</td></tr>');
		$no = 1;            
		while(!$rs->EOF)
		{
			if($rs->fields['is_log']=='f') $tipe_kategori = 'FARMASI';
			
			if($rs->fields['is_log']=='t') $tipe_kategori = 'LOGISTIK';
			
			// $range = $rs->fields['range'];
			$batas_bawah = $this->format_money($base,$rs->fields['batas_bawah']);
			$batas_atas = $this->format_money($base,$rs->fields['batas_atas']);
			$range = ($rs->fields['batas_bawah']!='' && $rs->fields['batas_atas'] != '' ) ?  $batas_bawah.' - '.$batas_atas : '';
			
			$tpl->assignDynamic('row',array(
				'vno' => $no++,
				'vkategori'       => $rs->fields['kel_brg'],
				'vmargin'         => $rs->fields['margin'],
				'vtipe_kategori'  => $tipe_kategori,
				'vgroup_tarif'  	=> $rs->fields['fgname'],
				'vrange'          => $range
			));
			
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}
		
		$this->tpl = $tpl;
	}
	
	function sub_proses_margin_jual_barang_versi_kedoya($base)
	{
		$tpl = $base->_get_tpl('proses_margin_jual_barang.html');
		#$base->db->debug =true;
		$rs_kategori = $base->dbQuery("SELECT kel_brg, kel_brg FROM mst_kel_brg ORDER BY kel_brg");
		$rs_fgid = $base->dbQuery("SELECT fgname,fgid, 2 urutan FROM firm_group ORDER BY fgname");
		$rs_range = $base->dbQuery("SELECT batas_bawah || ' - ' || batas_atas AS range, rhid FROM range_harga ORDER BY batas_bawah");
		
		$tpl->assign(array(
			'cb_kategori' => $rs_kategori->getMenu2('kel_brg',$kel_brg,true,false,1,'id="kel_brg" onchange="ganti_kategori();"'),
			'cb_range'    => $rs_range->getMenu2('rhid',$rhid,false,false,1,'id="rhid" onchange="ganti_kategori();"'),
			'cb_fgid' 		=> $rs_fgid->getMenu2('fgid',$fgid,true,false,1,'id="fgid" onchange="ganti_kategori();"'),
		));
		
		$this->tpl = $tpl;
	}
	
	function sub_get_margin_jual_barang_versi_kedoya($base)
	{
		
		// $addSql = ($this->get_var('fgid') != '' ) ? " AND fgid=".$this->get_var('fgid') : "";
		
		$margin = $base->dbGetOne("SELECT margin FROM mst_margin_obat WHERE kel_brg='".$this->get_var('kel_brg')."' AND rhid=".$this->get_var('rhid')."  AND fgid=".$this->get_var('fgid','0'));
		
		die($margin);
	}
	
	function sub_save_margin_jual_barang_versi_kedoya($base)
	{
		// $base->db->debug = true;
		$kel_brg     = $this->get_var('kel_brg');
		$is_logistik = $this->get_var('is_logistik');
		$tipe_update = $this->get_var('tipe_update');
		$margin      = $this->get_var('margin');
		$rhid        = $this->get_var('rhid');
		$fgid        = $this->get_var('fgid');
		$pid         = $_SESSION['userdata']->pid;
		$base->db->beginTrans();
		
		if($tipe_update=='1')
		{			
				$addSqlFgid = "";
				$addSqlFgid .= ($fgid !='' ) ? " AND fgid=$fgid " : "";
				
				$sql_fgid = "SELECT fgid FROM firm_group WHERE 1=1 $addSqlFgid ";
				$rs_fgid = $base->dbQuery($sql_fgid);
				
				$ok = true;
				
				while(!$rs_fgid->EOF)
				{
					if(!$ok) break;
					
					$fgid2 = $rs_fgid->fields['fgid'];
					
					$mmoid  =$base->dbGetOne("SELECT mmoid FROM mst_margin_obat WHERE kel_brg='$kel_brg' AND fgid=$fgid2 AND rhid=$rhid");
					
					if($mmoid!='')
					$ok = $base->dbQuery("UPDATE mst_margin_obat SET margin=$margin, rhid=$rhid, modify_id=$pid, modify_time='now()' WHERE mmoid=$mmoid");
					else
					$ok = $base->dbQuery("INSERT INTO mst_margin_obat (kel_brg, fgid , margin, rhid, create_id) VALUES('$kel_brg',$fgid2,$margin, $rhid, $pid)");
					
					$rs_fgid->moveNext();
				}
		}
		else if($tipe_update=='2')
		{
				$rs = $base->dbQuery("SELECT kel_brg FROM mst_kel_brg WHERE is_log='$is_logistik'");
				
				$addSqlFgid = "";
				$addSqlFgid .= ($fgid !='' ) ? " AND fgid=$fgid " : "";				
				$sql_fgid = "SELECT fgid FROM firm_group WHERE 1=1 $addSqlFgid ";
				$rs_fgid = $base->dbQuery($sql_fgid);			
			
				$ok = true;
				
				while(!$rs->EOF)
				{
						if(!$ok) break;
						
						$rs_fgid->movefirst();
						
						while(!$rs_fgid->EOF)
						{
							if(!$ok) break;
							
							$fgid2 = $rs_fgid->fields['fgid'];
							
							$mmoid = $base->dbGetOne("SELECT mmoid FROM mst_margin_obat WHERE kel_brg='".$rs->fields['kel_brg']."' AND fgid=$fgid2 AND rhid=$rhid");
							
							if($mmoid=='')
							$ok = $base->dbQuery("INSERT INTO mst_margin_obat (kel_brg, fgid, rhid, margin, create_id) VALUES('".$rs->fields['kel_brg']."',$fgid2,$rhid, $margin, $pid)");
							else
							$ok = $base->dbQuery("UPDATE mst_margin_obat SET margin=$margin, modify_id=$pid, modify_time='now()' WHERE mmoid=$mmoid");
						
							$rs_fgid->movenext();
						}
						
						$rs->movenext();
				}	
		}
		else if($tipe_update=='3' && $fgid!='') //per group tarif
		{
			$addSql = "";
			$addSql .= ($is_logistik != '' ) ? " AND is_log='$is_logistik' " : "";
			$addSql .= ($kel_brg != '' ) ? " AND kel_brg='$kel_brg' " : "";
			
			$sql = "SELECT kel_brg FROM mst_kel_brg WHERE 1=1 $addSql";
			$rs = $base->dbQuery($sql);
			
			$ok = true;
			
			while(!$rs->EOF)
			{
				if(!$ok) break;
				
				$mmoid = $base->dbGetOne("SELECT mmoid FROM mst_margin_obat WHERE kel_brg='".$rs->fields['kel_brg']."' AND rhid=$rhid AND fgid=$fgid");
				
				if($mmoid=='')
						$ok = $base->dbQuery("INSERT INTO mst_margin_obat (kel_brg,fgid, rhid, margin, create_id) 
																	VALUES('".$rs->fields['kel_brg']."',$fgid,$rhid, $margin, $pid)");
						else
						$ok = $base->dbQuery("UPDATE mst_margin_obat SET margin=$margin, modify_id=$pid, modify_time='now()' WHERE mmoid=$mmoid");
				
				$rs->movenext();
			}
		}
		
		if($base->db->debug)
		{
				$base->db->rollbackTrans();
				die("DEBUG CX");
		}
		if($ok)
		{
				$base->db->commitTrans();
				
				echo"<script>alert('data berhasil diupdate !');
						 window.location.replace('?mod=tarif_perusahaan&cmd=list_margin_jual');
						</script>";
		}
		else
		{
				$base->db->rollbackTrans();
				
				echo"<script>alert('data GAGAL diupdate !');
						 window.location.replace('?mod=tarif_perusahaan&cmd=proses_margin_jual_barang');
						</script>";
		}
	}
	
	function sub_tarif_perusahaan_bedaharga_list($base) /*{{{*/
	{
		// $base->db->debug = true;
		$gltid = $this->get_var('gltid');
		$is_log = $this->get_var('is_log');
		$is_inpatient = $this->get_var('is_inpatient');
		$fgid = $this->get_var('fgid','1'); //default yg ditampilkan fgid =1 saja (group tarif standard)
		$hcid = $this->get_var('hcid','0'); //default yg ditampilkan hcid =0 saja (kelas rajal)
		
		$tpl = $base->_get_tpl("list_tarif_perusahaan_bedaharga.html");
		$tpl->defineDynamicBlock("row");
		
		// Setting PPN Menambah Margin Atau Tidak, Jika True Maka Nambah Jika False Maka Tidak
		$cek_ppn_op = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'ppn_margin_rj'");
		$cek_ppn_ip = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'ppn_margin_ri'");

		if ($cek_ppn_op == 't')
			$addSELPPNOP = 'b.persenop';
		else
			$addSELPPNOP = '0';

		if ($cek_ppn_ip == 't')
			$addSELPPNIP = 'b.persenip';
		else
			$addSELPPNIP = '0';
		
		//yg dimunculkan = hna_baru > hna_lama;
		//harga baru = (debet/vol)+disc_rp;		
		$sql = "SELECT d.mhpid,a.kode_brg, b.nama_brg,b.kel_brg,b.harga_beli,
							(CASE WHEN d.hcid=0 THEN $addSELPPNOP ELSE $addSELPPNIP END) AS ppn_persen,
							b.persenhna, a.debet, a.other_value AS disc_rp_peritem,
							(a.vol*c.isikecil) vol,b.kode_satuan, b.harga_beli AS hna_lama,d.hna AS hna_ppn,
							(a.debet+(a.other_value*a.vol))/(a.vol*c.isikecil) AS hna_baru,
							d.margin_persen AS margin_old, e.margin AS margin_new,d.selling AS selling_old,
							f.batas_bawah,f.batas_atas,g.golongan
						FROM gl_transdetail a
							LEFT JOIN mst_barang b ON (a.kode_brg=b.kode_brg)
							LEFT JOIN barang_satuan c ON (a.kode_brg=c.kode_brg AND a.kode_satuan=c.kode_satuan)
							LEFT JOIN mst_harga_perusahaan d ON (a.kode_brg=d.kode_brg AND d.hcid=$hcid AND d.fgid=$fgid)
							LEFT JOIN mst_margin_obat e ON (b.kel_brg=e.kel_brg AND e.fgid=$fgid)
							LEFT JOIN range_harga f ON (e.rhid=f.rhid)
							LEFT JOIN mst_golongan g ON g.kode_golongan = b.kode_golbrg
						WHERE a.gltid=$gltid 
							AND a.vol IS NOT NULL AND a.kode_brg IS NOT NULL
							AND a.kode_satuan IS NOT NULL AND a.reff_date IS NOT NULL
							AND a.gttid = 5 AND a.gttid_type = 1
						ORDER BY a.gltdid";
		
		$sql = "select * 
						from (
							$sql
						) x
						where x.hna_baru <> x.harga_beli
							--and (x.hna_baru*(100+x.persenhna)/100) between x.batas_bawah and x.batas_atas";
						
		$rs = $base->dbQuery($sql);
		
		if($rs->EOF) {
			$tpl->assign("row","");
		} else {
			$no = 1 ;
			while(!$rs->EOF) {
				
				//cari PPn = ((hna_ppn-hna_lama)/hna_lama)* 100;
				// $ppn_persen = round((($rs->fields['hna_ppn']-$rs->fields['hna_lama']) / $rs->fields['hna_lama']) * 100);
				$ppn_persen = $rs->fields['persenhna'];
				
				// $hna_ppn_new = round($rs->fields['hna_baru']+($rs->fields['hna_baru']*($ppn_persen/100)));
				// $hna_ppn_new = round($rs->fields['hna_baru']+($rs->fields['hna_baru']*($ppn_persen/100)));
				$hna_ppn_new = round($rs->fields['hna_baru']*(100+$ppn_persen)/100); //hna + ppn
				$selling_new = round($hna_ppn_new * (100+$rs->fields['margin_new'])/100); //hna + ppn + margin
				$selling_new = round($selling_new * (100+$rs->fields['ppn_persen'])/100); // hna + ppn + margin + ppn op/ip
				
				$selling_old = $rs->fields['selling_old'];
				$hnaPpnMargin_old = $rs->fields['hna_ppn']*(100+$rs->fields['margin_old'])/100;
				$ppn_opip_old = round((($selling_old-$hnaPpnMargin_old)/$hnaPpnMargin_old)*100);
				
				$tpl->assignDynamic('row',array(
					'VNO'				=> $no++,
					'KEL_BRG'	=> $rs->fields['kel_brg'],
					'KODE_ITEM'	=> $rs->fields['kode_brg'],
					'NAMA_ITEM'	=> $rs->fields['nama_brg'],
					'SATUAN'	=> $rs->fields['kode_satuan'],
					'GOLONGAN'	=> $rs->fields['golongan'],
					
					// 'RP_HNA_PPN_OLD'	=> $this->format_money($base,$rs->fields['hna_ppn']),
					'RP_HNA_PPN_OLD'	=> $this->format_money($base,$rs->fields['hna_lama']),
					'RP_MARGIN_OLD'	=> $this->format_money($base,$rs->fields['margin_old']),
					'RP_SELLING_OLD'	=> $this->format_money($base,$selling_old),
					// 'RP_HNA_PPN_NEW'	=> $this->format_money($base,$hna_ppn_new),
					'RP_HNA_PPN_NEW'	=> $this->format_money($base,$rs->fields['hna_baru']),
					'RP_MARGIN_NEW'	=> $this->format_money($base,$rs->fields['margin_new']),
					'RP_SELLING_NEW'	=> $this->format_money($base,$selling_new),
					
					'HNA_PPN_OLD'	=> $rs->fields['hna_ppn'],
					'MARGIN_OLD'	=> $rs->fields['margin_old'],
					'PPN_OPIP_OLD'	=> $ppn_opip_old,
					'SELLING_OLD'	=> $selling_old,
					'HNA_PPN_NEW'	=> $hna_ppn_new,
					'PPN_OPIP_NEW'	=> $rs->fields['ppn_persen'],
					'MARGIN_NEW'	=> $rs->fields['margin_new'],
					'SELLING_NEW'	=> $selling_new,
					'HNA_NEW'			=> $rs->fields['hna_baru'],
					
					'PPN_OP'	=> $addSELPPNOP,
					'PPN_IP'	=> $addSELPPNIP,
				));
				$tpl->parseConcatDynamic('row');
				
				$rs->moveNext();
			}
		}
		
		$tpl->assign(array(
			'GLTID'		=> $gltid,
			'is_log'	=> $is_log,
			'VIS_INPATIENT'	=> $is_inpatient,
			'class'		=> $base->dbGetOne("SELECT class_name FROM hotel_class WHERE hcid = $hcid"), 
			'fgname'	=> $base->dbGetOne("SELECT fgname FROM firm_group WHERE fgid = $fgid"),
			'disp_btn'	=> $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'show_btn_hna'") == 't' ? '' : 'none',
			'SID'			=> MYSID,
		));
		
		$this->tpl = $tpl;
	} /*}}}*/
	
	function sub_act_update_bedaharga_item($base)/*{{{*/
	{		
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		// $base->db->debug = true;
		$gltid = $this->get_var('gltid');
		$is_log = $this->get_var('is_log');
		$is_inpatient = $this->get_var('is_inpatient');
		$kode_brg = $this->get_var('kode_brg');
		$kate_brg = $this->get_var('kate_brg');
		$hna = $this->get_var('hna'); //hna saja
		$hrg_stndr = $this->get_var('hrg_stndr'); //hna+ppn
		$ppn_op = $this->get_var('ppn_op'); //ppn_op
		$ppn_ip = $this->get_var('ppn_ip'); //ppn_ip
		
		$ok = false;
		
		if (is_array($kode_brg)) {
			$ok = true;
			
			$periode_id = $base->dbgetone("select periode_id FROM periode_tarif WHERE periode_start <= now() ORDER BY periode_start DESC LIMIT 1");	
			$periode_start = $base->dbgetone("SELECT periode_start FROM periode_tarif WHERE periode_id = ".$periode_id);
			$is_active = $base->dbgetone("SELECT is_active FROM periode_tarif WHERE periode_id = ".$periode_id);
			
			foreach($kode_brg as $id=>$value) {
				$hrg_stndr2 = $hrg_stndr[$id];
				$hna2 = $hna[$id];
				$ppn_op1 = explode(".",$ppn_op[$id]);
				$ppn_ip1 = explode(".",$ppn_ip[$id]);				
				$ppn_op2 = ($ppn_op1[1] == '' OR $ppn_op1[1] == '0') ? 0 : $ppn_op1[1];
				$ppn_ip2 = ($ppn_ip1[1] == '' OR $ppn_ip1[1] == '0') ? 0 : $ppn_ip1[1];
				
				$rs_group = $base->dbQuery("SELECT fgid, fgname FROM firm_group");
				
				$rs_kelas = $base->dbQuery("SELECT hcid FROM hotel_class");

				$hna_lama_mst = $base->dbGetOne("SELECT harga_dasar FROM mst_barang WHERE kode_brg = '".$value."'");
				
				$sqlin="INSERT INTO 
										mst_barang_history 
								SELECT kode_brg,kode_benbrg,kode_pabrik,kode_satuan,kode_golbrg,kel_brg,
										nama_brg,harga_dasar,generik,ketbrg,thnproduksi,no_batch,harga_jual,min_stok,is_standar, is_fast, 
										minfm, hna, harga_askes, harga_kesepakatan, judul, level, konversi, komposisi, harga_dasar_old,harga_jual_old,
										create_id, create_time,modify_id, modify_time,
										persen,persen_jaminan,persenhna,
										signa,signa_tambahan,expire,peringatan,
										hargaratarata,jenis_barang, kode_gk,persenip,persenop,marginop,marginip,
										sellingop,sellingip,harga_beli,moving, mbid,discount,kode_supp, is_aktif,kode_lokasi, 
										is_askes,modify_id_kodesatuan, modify_time_kodesatuan,is_logistik, 
										'OLD',nextval('mst_barang_history_mbhid_seq'),".$_SESSION['userdata']->pid.",'now()', satuan_dosis, 
										dosis, is_pembulatan, is_oot
			      	 			, route, instruksi_tambahan, jenis_penjamin
								FROM mst_barang WHERE kode_brg='$value' ";
				$ok = $base->dbQuery($sqlin);
				
				if($ok){
						$sql="SELECT harga_dasar,harga_jual_old FROM mst_barang WHERE kode_brg='".$value."'";
						$rs=$base->dbQuery($sql);
						$hrg_dsr_old=$rs->fields['harga_dasar'];
						$harga_jual_old=$rs->fields['harga_jual_old'];
						
						$sql="UPDATE mst_barang
									SET harga_dasar_old=".$hrg_dsr_old.",
											harga_jual_old=".$harga_jual_old.",
											modify_id='".$_SESSION['userdata']->pid."',
											modify_time=now(),
											hna=".$hrg_stndr2.",
											harga_dasar = ".$hna2.",
											harga_beli=".$hna2."
									WHERE kode_brg='$value'
								 ";
						$ok = $base->dbQuery($sql);
				}
			
				while(!$rs_group->EOF)
				{
					$fgid = $rs_group->fields['fgid'];
					$fgname = strtoupper($rs_group->fields['fgname']);
					
					// $sql = "SELECT margin FROM mst_margin_obat a, range_harga b 
					// 				WHERE a.kel_brg='{$kate_brg[$id]}' AND a.rhid=b.rhid AND fgid=$fgid
					// 					--AND {$hrg_stndr2} BETWEEN b.batas_bawah AND b.batas_atas";
					// $sql = "SELECT margin_persen FROM mst_harga_perusahaan 
					// 				WHERE a.kel_brg='{$kate_brg[$id]}' AND a.rhid=b.rhid AND fgid=$fgid";
					// $margin_jual_persen = $base->dbGetOne($sql);
					// if (!$margin_jual_persen) {
					// 	$margin_jual_persen = 0;
					// }
					
					// if($margin_jual_persen=='' OR $margin_jual_persen=='0')
					// {
					// 	$ok = false;
					// 	$base->db->rollbackTrans();
					// 	die();
					// 	die("<script>
					// 					alert('Margin harga jual untuk kategori {$kate_brg[$id]} dan group tarif $fgname belum disetting.".
					// 								"\\nSilakan Hubungi Bagian Keuangan !');
					// 					window.location.replace('?mod=tarif_perusahaan&cmd=tarif_perusahaan_bedaharga_list&gltid=$gltid&".MYSID."');
					// 			</script>");
					// }
					
					// $margin_rp = $hrg_stndr2 * ($margin_jual_persen) / 100;
					// $selling = $hrg_stndr2 * ($margin_jual_persen+100) / 100;
					
					$rs_kelas->movefirst();
					
					while(!$rs_kelas->EOF)
					{
						if(!$ok) break;
						
						$hcid = $rs_kelas->fields['hcid'];

						$sql = "SELECT margin_persen FROM mst_harga_perusahaan 
									WHERE fgid = $fgid AND hcid = $hcid AND kode_brg = '".$value."'";
						$margin_jual_persen = $base->dbGetOne($sql);
						if (!$margin_jual_persen) {
							$margin_jual_persen = 0;
						}

						$margin_rp = $hrg_stndr2 * ($margin_jual_persen) / 100;
						$selling = $hrg_stndr2 * ($margin_jual_persen+100) / 100;

						
						//cari PPn OP/IP kalo PPN OP/IP Menambah Margin 
						$ppn_opip = $base->dbGetOne("SELECT (CASE WHEN ($hcid=0) THEN $ppn_op2 ELSE $ppn_ip2 END) FROM mst_barang WHERE kode_brg='$value'");
						$selling = ($ppn_opip/100 * $selling) + $selling;
						
						$mhpid = $base->dbgetOne("SELECT mhpid FROM mst_harga_perusahaan WHERE fgid=$fgid AND hcid=$hcid AND kode_brg='".$value."'");
						
						if($mhpid=='')
						{
								$ok= $base->dbQuery("INSERT INTO mst_harga_perusahaan 
																		(fgid, hcid, kode_brg, hna, selling, margin_persen, margin_rp, create_id, modify_id,
																			periode_id, periode_start, is_active)
																		VALUES 
																		(".$fgid.",".$hcid.",'{$value}', {$hrg_stndr2},{$selling}, {$margin_jual_persen}, {$margin_rp},".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",
																			".$periode_id.", '".$periode_start."', '".$is_active."')");
						}
						else
						{
							//cek margin khusus atau bukan
							$margin_persen = $margin_jual_persen;
							/*
							$is_margin_khusus = $base->dbGetOne("SELECT is_margin_khusus
																									 FROM mst_harga_perusahaan 
																									 WHERE fgid=".$rs_group->fields['fgid']." AND 
																											hcid=".$rs_kelas->fields['hcid']." AND 
																											kode_brg='".$id."' AND
																											periode_id = ".$periode_id."
																									 LIMIT 1");
							if($is_margin_khusus) //kalau margin khusus cek ke mst_harga_perusahaan
							{
									$margin_persen = $base->dbgetOne("SELECT margin_persen 
																	FROM mst_harga_perusahaan 
																	WHERE fgid= $fgid AND 
																		hcid=$hcid AND
																		kode_brg='".$value."' AND
																		periode_id = ".$periode_id." ");
																		
							}
							else // kalau bukan margin khusus lihat ke setup mastering margin
							{
								$margin_persen = $margin_jual_persen;
							}
							*/


							$margin_rpp = $hrg_stndr2 * ($margin_persen)/100;
							$selling_new =  $hrg_stndr2 * ($margin_persen+100) / 100;
							$selling_new = ($ppn_opip/100 * $selling_new) + $selling_new;
								
							$ok=$base->dbQuery("INSERT INTO mst_harga_perusahaan_history SELECT *,".number_format($selling_new,0,'','').",".$this->S['userdata']->pid.",'NOW()',".number_format($hrg_stndr2,0,'','').",".$margin_persen.",".$margin_rpp.",".$gltid.",".$hna2.",".$hna_lama_mst." FROM mst_harga_perusahaan where mhpid=".$mhpid);
              				if(!$ok) break;

							$ok = $base->dbQuery("UPDATE mst_harga_perusahaan 
																		SET hna=$hrg_stndr2, 
																				selling=$selling_new, 
																				margin_persen=$margin_persen, 
																				margin_rp=$margin_rpp, 
																				modify_time='now()' ,
																				modify_id=".$_SESSION['userdata']->pid."
																		WHERE kode_brg='".$value."' AND 
																				fgid=".$fgid." AND 
																				hcid=".$hcid." AND
																				periode_id >= ".$periode_id." ");
						}
						
						$rs_kelas->movenext();
					} //end of $rs_kelas
						
					$rs_group->moveNext();
				} //end of $rs_group
				
			} //end of foreach($kode_brg as $id=>$value)
			
		} //end of if (is_array($kode_brg))
		
		if ($base->db->debug) {
			$base->db->rollBackTrans();
			die('D E B U G');
		}
		
		if ($ok) {
			$base->db->commitTrans();
			die("<script type='text/javascript' >alert('Proses Update Berhasil.');window.location.replace('?mod=farmasi_list_penerimaan_obat_alkes&is_log=$is_log&is_inpatient=$is_inpatient&".MYSID."');</script>");
		} else {
			$base->db->rollBackTrans();
			die("<script type='text/javascript' >alert('Proses Update Gagal.');window.location.replace('?mod=farmasi_list_penerimaan_obat_alkes&is_log=$is_log&is_inpatient=$is_inpatient&".MYSID."');</script>");
		}
	} /*}}}*/

	function sub_laporan_perubahan_tarif_grn($base)/*{{{*/
  {
    // if($this->S['userdata']->pid==1)$base->db->debug=true;
    $dp = new dateparse;
    $is_inp = $this->get_var('is_inp', 't', 'txt');
    $xls = $this->get_var('xls', '', 'txt');
    $is_print = $this->get_var('is_print', '', 'txt');

    if ($xls == 't')
    {
      //set_time_limit(0);
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=laporan_perubahan_tarif.xls');
      $tpl=$base->_get_tpl('laporan_perubahan_tarif_grn_excel.html');

    }
    elseif($is_print == 1)
    {
      $tpl=$base->_get_tpl('laporan_perubahan_tarif_grn_prn.html');
    }
    else
    {
      $tpl=$base->_get_tpl('laporan_perubahan_tarif_grn.html');
    }
    //$this->info_rs($base, $tpl);
    $tpl->defineDynamicBlock('row');
    $dp = new dateparse;

    $start  = $this->get_var('tgl1',date('d-m-Y'));
    $end  = $this->get_var('tgl2',date('d-m-Y'));
    $periode_id = $this->get_var('periode_id', '', 'int');
    $fgid = $this->get_var('fgid', '', 'int');
    $hcid = $this->get_var('hcid', '', 'int');
    $key  = $this->get_var('key', '', 'txt');
    $nama  = $this->get_var('nama', '', 'txt');
    $kode  = $this->get_var('kode', '', 'txt');
    $coid  = $this->get_var('coid', '', 'int');
    $tipe  = $this->get_var('tipe', 0, 'txt');
    $dso  = $this->get_var('dso', 0, 'txt');
    $bid  = $this->get_var('bid',$this->S['userdata']->bid);

    // $rsPeriode = $base->dbquery("SELECT COALESCE(periode_name, '') || ' - ' || COALESCE(TO_CHAR(periode_start,'DD-MM-YYYY')::varchar, '') as periode_name, periode_id FROM periode_tarif ORDER BY periode_id");
    // $cbPeriodeTarif = $rsPeriode->getMenu2('periode_id', $this->get_var('periode_id', '', 'int'), true, false, 0, '.id="periode_id"');
    $rsGroup = $base->dbquery("SELECT fgname, fgid FROM firm_group ORDER BY fgid");
    $cbGroup = $rsGroup->getMenu2('fgid', $this->get_var('fgid', '', 'int'), true, false, 0, 'id="fgid"');
    $rsClass = $base->dbquery("SELECT class_name, hcid class_name FROM hotel_class WHERE hcid IN (0,1) ORDER BY urutan");
    $cbClass = $rsClass->getMenu2('hcid', $this->get_var('hcid', '', 'int'), true, false, 0, 'id="hcid"');

    $sql_supp = "SELECT nama_supp, coid FROM mst_supplier WHERE coid>0 ORDER BY nama_supp";
    $rs_supp  = $base->dbQuery($sql_supp);
    $cbsupp = $rs_supp->getMenu2('coid', $coid, true, false, 0, 'class="textbox" id="coid"');

    $rs_tipe = $base->dbQuery("SELECT 'All','0' UNION ALL SELECT 'Harga Naik','1' UNION ALL SELECT 'Harga Turun','2'");
    $cbtipe = $rs_tipe->getMenu2('tipe', $tipe, true, false, 0, 'class="textbox" id="tipe"');

    $rs_dso = $base->dbQuery("SELECT 'All','0' UNION ALL SELECT 'DSO','1' UNION ALL SELECT 'Non DSO','2'");
    $cbdso = $rs_dso->getMenu2('dso', $dso, true, false, 0, 'class="textbox" id="dso"');

    $tpl->assign(array(
      'tgl1' => $start,
      'tgl2' => $end,
      'CBBRANCH' => $cmbbranch,
      'cbPeriodeTarif' => $cbPeriodeTarif,
      'cbGroup' => $cbGroup,
      'cbClass' => $cbClass,
      'CBSUPP'  => $cbsupp,
      'CBTIPE'  => $cbtipe,
      'CBDSO'  => $cbdso,
      'key' => $key,
      'nama' => $nama,
      'kode' => $kode,
    ));

    $addsql = "";

    if($fgid!=''){
      $addsql .= " AND a.fgid = $fgid";
    }
    if($hcid!=''){
      $addsql .= " AND a.hcid = $hcid";
    }
    if($key!=''){
      $addsql .= " AND (e.kode_brg = '{$key}' OR UPPER(e.nama_brg) LIKE UPPER('%{$key}%'))";
    }
    if($nama!=''){
      $addsql .= " AND UPPER(e.nama_brg) LIKE UPPER('%{$nama}%')";
    }
    if($kode!=''){
      $addsql .= " AND e.kode_brg = '{$kode}'";
    }
    if($coid!=''){
      $addsql .= " AND g.coid = $coid";
    }
    if($tipe!='0'){
      if ($tipe=='1') {
        $addsql .= " AND a.hna_new > a.hna";
      }elseif ($tipe=='2') {
        $addsql .= " AND a.hna_new < a.hna";
      }
    }
    if($dso!='0'){
      if ($dso=='1') {
        $addsql .= " AND e.is_dsopensi = 't'";
      }elseif ($dso=='2') {
        $addsql .= " AND e.is_dsopensi = 'f'";
      }
    }
    $sql = "SELECT e.kode_brg, e.nama_brg,
            c.fgname, d.class_name, a.hna, a.margin_persen, a.margin_rp, a.selling, a.selling_new, f.name_real as userby, TO_CHAR(a.create_time_edit,'DD-MM-YYYY HH24:MI:SS') as createtime
            , a.hna_new, a.margin_persen_new, a.margin_rp_new,a.gltid,g.trans_date,g.other_code,h.nama_supp,i.otoritas_d,
            a.hna_mst_barang,a,hna_mst_barang_old
        FROM mst_harga_perusahaan_history a
          -- INNER JOIN periode_tarif b ON b.periode_id = a.periode_id
          INNER JOIN firm_group c ON c.fgid = a.fgid
          INNER JOIN hotel_class d ON d.hcid = a.hcid
          INNER JOIN mst_barang e ON e.kode_brg = a.kode_brg
          LEFT JOIN person f ON f.pid = a.create_id_edit
          LEFT JOIN gl_trans g ON a.gltid = g.gltid
          LEFT JOIN mst_supplier h ON h.coid = g.coid
          LEFT JOIN mst_otoritas_d i ON i.kode_otoritas_d = g.kode_gk
	WHERE DATE(a.create_time_edit) BETWEEN '{$start}' AND '{$end}' 
	--AND (a.gltid IS NOT NULL OR a.gltid <> 0)
        AND a.fgid = 1 AND a.hcid = 0 AND a.hna <> a.hna_new
        ".$addsql."
        ORDER BY a.create_time_edit DESC, a.kode_brg";
    // echo "<pre>".$sql."</pre>";
    if ($xls == 't')
    {
      $rs = $base->dbQuery($sql);
    }
    else
    {
      foreach($this->P as $k => $v)
      {
        $add_link .= "&".$k."=".$v;
      }

      foreach($this->Q as $k => $v)
      {
        if($k!='row' && $k!='mod' && $k!='cmd')
        $add_link .= "&".$k."=".$v;
      }

      $link = '&mod='.$this->get_var('mod', '', 'txt').'&cmd='.$this->get_var('cmd', '', 'txt').''.$add_link;
      global $QUERY_STRING;
      $QUERY_STRING = $link;
      $p = new TeraNavbar($base);
      $p->show_page_num=false;
      $rs = $p->Execute($sql,'25','25');
      $l = "";
      $links = $p->getlinks("all", "on");
      for ($y = 0; $y < count($links); $y++)
      {
         $l .= $links[$y] . "&nbsp;&nbsp;";
      }

      $tpl->assign('PREVNEXT', $l);
    }

    if($rs->EOF)
      $tpl->assign('row','<tr><td colspan="14">'.$base->getLang('Data Tidak Ada').'</td></tr>');
    else
    {
      $no = ($this->get_var('row', 0, 'txt') * 25) + 1;
      while(!$rs->EOF)
      {

        // if ($rs->fields['gltid']) {
        //   $det = $base->dbQuery("SELECT a.trans_date,a.other_code,b.nama_supp,c.otoritas_d
        //                           FROM gl_trans a
        //                           LEFT JOIN mst_supplier b ON a.coid = b.coid
        //                           LEFT JOIN mst_otoritas_d c ON c.kode_otoritas_d = a.kode_gk
        //                           WHERE a.gltid = ".$rs->fields['gltid']);
        // }

        $tpl->assignDynamic('row', $rs->fields);
        $tpl->assignDynamic('row', array(
          'no'      => $no++,
          'tgl_beli'  => $rs->fields['gltid'] ? date('d-m-Y',strtotime($rs->fields['trans_date'])) : '-',
          'no_faktur'  => $rs->fields['gltid'] ? $rs->fields['other_code'] : '-',
          'supp'  => $rs->fields['gltid'] ? $rs->fields['nama_supp'] : '-',
          'apotek'  => $rs->fields['otoritas_d'],
          'hna'     => $rs->fields['hna_mst_barang_old'] > 0 ? number_format($rs->fields['hna_mst_barang_old'],0,'','') : number_format($rs->fields['hna'],0,'',''),
          'margin_rp'     => number_format($rs->fields['margin_rp'],0,'',''),
          'selling'     => number_format($rs->fields['selling'],0,'',''),
          'hna_new'     => $rs->fields['hna_mst_barang'] > 0 ? number_format($rs->fields['hna_mst_barang'],0,'','') : number_format($rs->fields['hna_new'],0,'',''),
          'margin_rp_new'     => number_format($rs->fields['margin_rp_new'],0,'',''),
          'selling_new'     => number_format($rs->fields['selling_new'],0,'',''),
        ));

        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
      }
    }

    $save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'print_no_style.php?mod=report_vk&tgl1='.$start.'&tgl2='.$end.'&is_excel=1&is_inp='.$is_inp.'&'.MYSID.'\');"  class="buttons">';

    $city    =  $base->dbGetOne("select data from configs where confname='city'");

    $tpl->assign(array(
      'CITY' => $city,
      'NOW' => date('d F Y'),
      'SAVE_TO_EXCEL' =>  $save_to_excel,
    ));

    $this->tpl=$tpl;
  }/*}}}*/

	function sub_laporan_perubahan_tarif_grn_old($base)/*{{{*/
  {
    // $base->db->debug=true;
    $dp = new dateparse;
    $is_inp = $this->get_var('is_inp', 't');
    $xls = $this->get_var('xls');
    $is_print = $this->get_var('is_print');

    if ($xls == 't') 
    {     
      //set_time_limit(0);
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=laporan_perubahan_tarif.xls');
      $tpl=$base->_get_tpl('laporan_perubahan_tarif_grn_excel.html');
      
    }
    elseif($is_print == 1)
    {
      $tpl=$base->_get_tpl('laporan_perubahan_tarif_grn_prn.html');
			$this->info_rs($base, $tpl);
    }
    else
    {
      $tpl=$base->_get_tpl('laporan_perubahan_tarif_grn.html');
    }
    //$this->info_rs($base, $tpl);
    $tpl->defineDynamicBlock('row');
    $dp = new dateparse;
    
    $start  = $this->get_var('tgl1',date('d-m-Y'));   
    $end  = $this->get_var('tgl2',date('d-m-Y')); 
    $periode_id = $this->get_var('periode_id');
    $fgid = $this->get_var('fgid');
    $hcid = $this->get_var('hcid');
    $key  = $this->get_var('key');
    $nama  = $this->get_var('nama');
    $kode  = $this->get_var('kode');
    $coid  = $this->get_var('coid');
    $tipe  = $this->get_var('tipe',0);
    $dso  = $this->get_var('dso',0);
    $bid  = $this->get_var('bid',$this->S['userdata']->bid);

    // $rsPeriode = $base->dbquery("SELECT COALESCE(periode_name, '') || ' - ' || COALESCE(TO_CHAR(periode_start,'DD-MM-YYYY')::varchar, '') as periode_name, periode_id FROM periode_tarif ORDER BY periode_id");
    // $cbPeriodeTarif = $rsPeriode->getMenu2('periode_id', $this->get_var('periode_id'), true, false, 0, '.id="periode_id"');
    $rsGroup = $base->dbquery("SELECT fgname, fgid FROM firm_group ORDER BY fgid");
    $cbGroup = $rsGroup->getMenu2('fgid', $this->get_var('fgid'), true, false, 0, 'id="fgid"');
    $rsClass = $base->dbquery("SELECT class_name, hcid class_name FROM hotel_class WHERE hcid IN (0,1) ORDER BY urutan");
    $cbClass = $rsClass->getMenu2('hcid', $this->get_var('hcid'), true, false, 0, 'id="hcid"');

    $sql_supp = "SELECT nama_supp, coid FROM mst_supplier WHERE coid>0 ORDER BY nama_supp";
    $rs_supp  = $base->dbQuery($sql_supp);
    $cbsupp = $rs_supp->getMenu2('coid', $coid, true, false, 0, 'class="textbox" id="coid"'); 

    $rs_tipe = $base->dbQuery("SELECT 'All','0' UNION ALL SELECT 'Harga Naik','1' UNION ALL SELECT 'Harga Turun','2'");
    $cbtipe = $rs_tipe->getMenu2('tipe', $tipe, true, false, 0, 'class="textbox" id="tipe"'); 

    $rs_dso = $base->dbQuery("SELECT 'All','0' UNION ALL SELECT 'DSO','1' UNION ALL SELECT 'Non DSO','2'");
    $cbdso = $rs_dso->getMenu2('dso', $dso, true, false, 0, 'class="textbox" id="dso"'); 

    $tpl->assign(array(
      'tgl1' => $start,
      'tgl2' => $end,
      'CBBRANCH' => $cmbbranch,
      'cbPeriodeTarif' => $cbPeriodeTarif,
      'cbGroup' => $cbGroup,
      'cbClass' => $cbClass,
      'CBSUPP'  => $cbsupp,
      'CBTIPE'  => $cbtipe,
      'CBDSO'  => $cbdso,
      'key' => $key,
      'nama' => $nama,
      'kode' => $kode,
    )); 

    $addsql = "";
    
    if($fgid!=''){
      $addsql .= " AND a.fgid = $fgid"; 
    }
    if($hcid!=''){
      $addsql .= " AND a.hcid = $hcid"; 
    }
    if($key!=''){
      $addsql .= " AND (e.kode_brg = '{$key}' OR UPPER(e.nama_brg) LIKE UPPER('%{$key}%'))";
    } 
    if($nama!=''){
      $addsql .= " AND UPPER(e.nama_brg) LIKE UPPER('%{$nama}%')";
    } 
    if($kode!=''){
      $addsql .= " AND e.kode_brg = '{$kode}'";
    } 
    if($coid!=''){
      $addsql .= " AND g.coid = $coid"; 
    }
    if($tipe!='0'){
      if ($tipe=='1') {
        $addsql .= " AND a.hna_new > a.hna";    
      }elseif ($tipe=='2') {
        $addsql .= " AND a.hna_new < a.hna";    
      }
    }
    if($dso!='0'){
      if ($dso=='1') {
        $addsql .= " AND e.is_dsopensi = 't'";    
      }elseif ($dso=='2') {
        $addsql .= " AND e.is_dsopensi = 'f'";    
      }
    }
    $sql = "SELECT e.kode_brg, e.nama_brg, 
            c.fgname, d.class_name, a.hna, a.margin_persen, a.margin_rp, a.selling, a.selling_new, f.name_real as userby, TO_CHAR(a.create_time_edit,'DD-MM-YYYY HH24:MI:SS') as createtime
            , a.hna_new, a.margin_persen_new, a.margin_rp_new,a.gltid,g.trans_date,g.other_code,h.nama_supp,i.otoritas_d,
            a.hna_mst_barang,a,hna_mst_barang_old
        FROM mst_harga_perusahaan_history a 
          -- INNER JOIN periode_tarif b ON b.periode_id = a.periode_id
          INNER JOIN firm_group c ON c.fgid = a.fgid
          INNER JOIN hotel_class d ON d.hcid = a.hcid
          INNER JOIN mst_barang e ON e.kode_brg = a.kode_brg
          INNER JOIN person f ON f.pid = a.create_id_edit
          LEFT JOIN gl_trans g ON a.gltid = g.gltid
          LEFT JOIN mst_supplier h ON h.coid = g.coid
          LEFT JOIN mst_otoritas_d i ON i.kode_otoritas_d = g.kode_gk
        WHERE DATE(a.create_time_edit) BETWEEN '{$start}' AND '{$end}' AND (a.gltid IS NOT NULL OR a.gltid <> 0)
        AND a.fgid = 1 AND a.hcid = 0 AND a.hna <> a.hna_new
        ".$addsql."
        ORDER BY a.create_time_edit DESC, a.kode_brg";
    // echo "<pre>".$sql."</pre>";
    if ($xls == 't' || $is_print == 1)
    {
      $rs = $base->dbQuery($sql);
    }
    else
    {
      foreach($this->P as $k => $v)
      {
        $add_link .= "&".$k."=".$v;
      } 
          
      foreach($this->Q as $k => $v)
      {
        if($k!='row' && $k!='mod' && $k!='cmd')
        $add_link .= "&".$k."=".$v;
      } 
          
      $link = '&mod='.$this->get_var('mod').'&cmd='.$this->get_var('cmd').''.$add_link;
      global $QUERY_STRING;
      $QUERY_STRING = $link; 
      $p = new TeraNavbar($base);
      $p->show_page_num=false;
      $rs = $p->Execute($sql,'25','25');
      $l = "";
      $links = $p->getlinks("all", "on");
      for ($y = 0; $y < count($links); $y++)
      {
         $l .= $links[$y] . "&nbsp;&nbsp;";
      }

      $tpl->assign('PREVNEXT', $l);
    }   
    
    if($rs->EOF) 
      $tpl->assign('row','<tr><td colspan="14">'.$base->getLang('Data Tidak Ada').'</td></tr>');
    else 
    {     
      $no = ($this->get_var('row', 0) * 25) + 1;
      while(!$rs->EOF) 
      { 

        // if ($rs->fields['gltid']) {
        //   $det = $base->dbQuery("SELECT a.trans_date,a.other_code,b.nama_supp,c.otoritas_d
        //                           FROM gl_trans a
        //                           LEFT JOIN mst_supplier b ON a.coid = b.coid
        //                           LEFT JOIN mst_otoritas_d c ON c.kode_otoritas_d = a.kode_gk
        //                           WHERE a.gltid = ".$rs->fields['gltid']);
        // }

        $tpl->assignDynamic('row', $rs->fields);      
        $tpl->assignDynamic('row', array(
          'no'      => $no++,
          'tgl_beli'  => $rs->fields['gltid'] ? date('d-m-Y',strtotime($rs->fields['trans_date'])) : '-',
          'no_faktur'  => $rs->fields['gltid'] ? $rs->fields['other_code'] : '-',
          'supp'  => $rs->fields['gltid'] ? $rs->fields['nama_supp'] : '-',
          'apotek'  => $rs->fields['otoritas_d'],
          'hna'     => $rs->fields['hna_mst_barang_old'] > 0 ? number_format($rs->fields['hna_mst_barang_old'],0,'','') : number_format($rs->fields['hna'],0,'',''),
          'margin_rp'     => number_format($rs->fields['margin_rp'],0,'',''),
          'selling'     => number_format($rs->fields['selling'],0,'',''),
          'hna_new'     => $rs->fields['hna_mst_barang'] > 0 ? number_format($rs->fields['hna_mst_barang'],0,'','') : number_format($rs->fields['hna_new'],0,'',''),
          'margin_rp_new'     => number_format($rs->fields['margin_rp_new'],0,'',''),
          'selling_new'     => number_format($rs->fields['selling_new'],0,'',''),
        ));
        
        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
      }
    }
    
    $save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'print_no_style.php?mod=report_vk&tgl1='.$start.'&tgl2='.$end.'&is_excel=1&is_inp='.$is_inp.'&'.MYSID.'\');"  class="buttons">';

    $city    =  $base->dbGetOne("select data from configs where confname='city'");
        
    $tpl->assign(array(
      'CITY' => $city,
      'NOW' => date('d F Y'),
      'SAVE_TO_EXCEL' =>  $save_to_excel,
    ));
    
    $this->tpl=$tpl;
  }/*}}}*/
	
}
?>
