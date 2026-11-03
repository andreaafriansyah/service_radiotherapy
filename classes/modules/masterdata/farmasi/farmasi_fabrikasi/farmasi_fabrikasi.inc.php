<?php

/**
 * @author hasancx 2010
 * Fabrikasi Item
 */

class farmasi_fabrikasi extends farmasi
{
    var $tpl ="";
    
    function farmasi_fabrikasi(&$base,$submenu="") /*{{{*/
    {
        if(!defined("BASE_LOADED")) die ("Farmasi Fabrikasi : base class not loaded");
        
        $this->modules();
        
        if(method_exists($this,"sub_$submenu"))
        {
            $func = "sub_$submenu";
            $this->$func($base);
        }
        else
        {
            htmldie("Farmasi Fabrikasi : No submenu '$submenu' function");
        }
        
        return $this;   
    }/*}}}*/
    
    function sub_controller($base) /*{{{*/
    {
        $submenu = $this->get_var('cmd');
        
        if((method_exists($this,"sub_$submenu")) && (!eregi("controller",$submenu)))
        {
            $func = "sub_$submenu";
            
            $this->$func($base);
        }
        else
        {
            return;
        }
    }/*}}}*/
    
    function sub_fabrikasi_item($base) /*{{{*/
    {
        $tpl = $base->_get_tpl("fabrikasi_item.html");
        $tpl->defineDynamicBlock('row');
        
	$kode_gk  = $this->get_var('kode_gk');
	if($_SESSION['userdata']->is_admin != 't')
                {
                       $usergudang = $base->dbgetone("SELECT gudang FROM web_users WHERE login_id = ".$_SESSION['userdata']->login_id);
                        $usergudang = @implode(",",unserialize($usergudang));
                        $sql_where = " AND kode_otoritas_d IN (".$usergudang.")"; 
                }
	
        #$rs_gudang =$base->dbQuery("SELECT otoritas_d, kode_otoritas_d FROM mst_otoritas_d WHERE kode_otoritas_d IN(1,3,31,2)");  
        $rs_gudang = $base->dbQuery("SELECT otoritas_d, kode_otoritas_d FROM mst_otoritas_d WHERE is_show IS TRUE $sql_where");
        
        $tpl->assign(array(
              'TITLE'             => $base->getLang("Fabrikasi Item"),
              'Item Produce'      => $base->getLang("Item Produce"),
              'Quantity'          => $base->getLang("Quantity"),
              'Expire Date'       => $base->getLang("Expire Date"),
              'Boxed Costs'       => $base->getLang("Boxed Costs"),
              'Item Price'        => $base->getLang("Item Price"),
              'Ingredient List'   => $base->getLang("Ingredient List"),
              'Kode Item'         => $base->getLang("Kode Item"),
              'Nama Item'         => $base->getLang("Nama Item"),
              'Jumlah'            => $base->getLang("Jumlah"),
              'Harga Rata-Rata'   => $base->getLang("Harga Rata-Rata"),
              'Add Items'         => $base->getLang("Add Items"),
              'Stok Gudang'       => $base->getLang('Stok Gudang'),
              'Minimal Stok'      => $base->getLang('Minimal Stok'),
              'Produksi Per Unit' => $base->getLang('Produksi Per Unit'),
              'Notes'             => $base->getLang('Notes'),
              'Action'            => $base->getLang("Action"),
              'Warehouse'         => $base->getLang('Warehouse'),
              'CB_GUDANG'         => $rs_gudang->getMenu2('kode_gk',$kode_gk,false,false,0,"class='textbox' id='kode_gk' onchange='clearList();'"),
              'SID'               => MYSID
              
        ));
        
        $this->tpl = $tpl;
    }/*}}}*/
    
   function sub_popup_select_item($base)/*{{{*/
   {
  	#$base->db->debug = true;
    
    $target = $this->get_var('target');
    $is_log = $this->get_var('is_log');
	$keyw   = trim($this->get_var('keyw',''));
    $cmd    = $this->get_var('cmd');
    $mod    = $this->get_var('mod');
     
$sql =  "SELECT a.kode_brg, a.nama_brg, a.kode_satuan, c.coa_inv, a.satuan_dosis, a.dosis
                 FROM mst_barang a
                 INNER JOIN mst_golongan b ON (b.kode_golongan=a.kode_golbrg)
                 INNER JOIN mst_kel_brg c ON (a.kel_brg=c.kel_brg)
                 WHERE a.is_aktif='t' and (UPPER(a.kode_brg) LIKE UPPER('%".trim($keyw)."%') OR UPPER(a.nama_brg) LIKE UPPER('%".trim($keyw)."%'))
                     ORDER BY nama_brg ";
        $tpl = $base->_get_tpl('select_mst_barang3.html');
    /*
    if($target=='bahan')
    {
        $sql =  "SELECT a.kode_brg, a.nama_brg, a.kode_satuan, c.coa_inv
                 FROM mst_barang a
                 INNER JOIN mst_golongan b ON (b.kode_golongan=a.kode_golbrg AND (b.is_log='f' OR b.is_log IS NULL))
                 INNER JOIN mst_kel_brg c ON (a.kel_brg=c.kel_brg)
                 WHERE UPPER(a.kode_brg) LIKE UPPER('%".trim($keyw)."%') OR UPPER(a.nama_brg) LIKE UPPER('%".trim($keyw)."%')
    		     ORDER BY nama_brg ";
        $tpl = $base->_get_tpl('select_mst_barang3.html');
    
    }

    else
    {
        $sql = "SELECT
                      aa.kode_brg, cc.nama_brg, cc.kode_satuan,  cc.min_stok AS stok_min, ee.coa_inv,
                      SUM(aa.vol*bb.isikecil) AS stok,
                      SUM(CASE WHEN date(aa.reff_date) <= date(now()) THEN (aa.vol*bb.isikecil) ELSE 0 END) AS volume_expired,
                      SUM(CASE WHEN date(aa.reff_date) <= date(now()) THEN 0 ELSE (aa.vol*bb.isikecil) END) AS volume_sisa 
                FROM gl_transdetail aa
                INNER JOIN barang_satuan bb ON (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan)
                INNER JOIN mst_barang cc ON (aa.kode_brg=cc.kode_brg)
                INNER JOIN mst_golongan gol ON(gol.kode_golongan=cc.kode_golbrg AND (gol.is_log='f' OR gol.is_log IS NULL))
                INNER JOIN mst_kel_brg ee ON (ee.kel_brg=cc.kel_brg AND ee.coa_inv=aa.coaid)
                LEFT JOIN mst_setup_minimal dd ON(aa.kode_brg=dd.kode_brg AND aa.kode_gk=dd.kode_gk)
                WHERE 1=1 AND aa.kode_gk=1
                      AND aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL 
                      AND aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL
                      AND aa.gttid IS NOT NULL 
                      AND (UPPER(aa.kode_brg) LIKE UPPER('%".trim($keyw)."%') OR UPPER(cc.nama_brg) LIKE UPPER('%".trim($keyw)."%'))
                GROUP BY aa.kode_brg, cc.nama_brg,  cc.min_stok,  cc.kode_satuan, ee.coa_inv
                ORDER BY cc.nama_brg";
                
        $tpl = $base->_get_tpl('select_mst_bahan_fabrikasi.html');
    } */
    if($target!='bahan') $tpl = $base->_get_tpl('select_mst_barang3.html'); 
    else $tpl = $base->_get_tpl('select_mst_bahan_fabrikasi.html');
    $tpl->defineDynamicBlock(array('row'));        
    
    $tpl->assign(array(
                 'IS_LOG'    => $is_log, 
                 'VKEY'      => $keyw,
                 'VKEYW'     => $keyw,
                 'VMOD'      => $mod,
                 'VCMD'      => $cmd,
                 'VTARGET'   => $target,
                 'TITLE'     => $base->getLang("List Bahan"),
                 'Nama Item' => $base->getLang('Nama Bahan'),
                 'Search'    => $base->getLang('Search'),
                 'Stok'      => $base->getLang('Stok'),
                 'Tutup'     => $base->getLang('Tutup'),
                 'Satuan'    => $base->getLang('Satuan'),
                 'Action'    => $base->getLang('Action'),
                 'Pilih'     => $base->getLang('Pilih')
            ));
               
	if(!empty($this->P))  $arr=$this->P;
    else if(!empty($this->Q)) $arr=$this->Q;
    
    foreach($arr as $k => $v)
    {
      if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
    }
    $link .= $add_link;

    global $QUERY_STRING;
    $QUERY_STRING = $link;  
      
    $p = new TeraNavbar($base,'row');
    $p->show_page_num = false;
    $rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));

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

    if ($rs->EOF)
    {
      $tpl->assign('row','');
    }
    
    $no=1*$arr['row']*$base->kcfg['maxnum'];
    $id =0;
    while (!$rs->EOF)
    {
      //$harga  = $base->dbGetOne("SELECT get_avg_value('".$rs->fields['kode_brg']."','".$rs->fields['kode_satuan']."')");
      $nm_brg = $rs->fields['nama_brg'];

      $cb_sat_fabrikasi = '<select name="kode_satuan[]" id="kode_satuan[]">';
      $cb_sat_fabrikasi .= '<option value="'.$rs->fields['kode_satuan'].'|0">'.$rs->fields['kode_satuan'].'</option>';
      if($rs->fields['satuan_dosis']!='' && $rs->fields['dosis'] > 0) $cb_sat_fabrikasi .= '<option value="'.$rs->fields['satuan_dosis'].'|'.$rs->fields['dosis'].'">'.$rs->fields['satuan_dosis'].'</option>';
      $cb_sat_fabrikasi .= '</select>';

      $tpl->AssignDynamic('row', array(
        'VKODE'     => $rs->fields['kode_brg'],
        'VKODES'    => "'".$rs->fields['kode_brg']."','".htmlentities($nm_brg)."','".$rs->fields['kode_satuan']."','".$rs->fields['coa_inv']."'",
        'VCOA'      => $rs->fields['coa_inv'],
        'VITEM'     => $nm_brg,
        'VSAT'      => $rs->fields['kode_satuan'],
        'VSAT_FABRIKASI' => $cb_sat_fabrikasi,
        'VDOSIS'    => $rs->fields['dosis'],
        'VSTOK'     => $rs->fields['volume_sisa'],
        'VHARGA'    => number_format($harga,0,'.',''),
        'VNO'       => ++$no,
        'VID'       => $id++,
        
      ));
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }
    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_popup_select_item_produce($base)/*{{{*/
   {
    //if($this->S['userdata']->pid==1)$base->db->debug = true;
    
		$tpl = $base->_get_tpl('select_mst_item_produce.html');
    $tpl->defineDynamicBlock(array('row'));

	  $from = $this->get_var('from');  
		$keyw    = trim($this->get_var('keyw',''));
    $kode_gk = $this->get_var('kode_gk');
    $cmd     = $this->get_var('cmd');
    $mod     = $this->get_var('mod');
            
    $tpl->assign(array(
                 'IS_LOG'    => $is_log, 
                 'VKEY'      => $keyw,
                 'VKEYW'     => $keyw,
                 'VMOD'      => $mod,
                 'VCMD'      => $cmd,
                 'VTARGET'   => $target,
                 'TITLE'     => $base->getLang("Item Produce"),
                 'Nama Item' => $base->getLang('Nama Bahan'),
                 'Search'    => $base->getLang('Search'),
                 'Stok'      => $base->getLang('Stok'),
                 'Tutup'     => $base->getLang('Tutup'),
                 'Satuan'    => $base->getLang('Satuan'),
                 'Action'    => $base->getLang('Action'),
                 'Pilih'     => $base->getLang('Pilih'),
                 'VKODE_GK'  => $kode_gk,
	 ));
		$addsql = "";
    if($keyw!=''){
    	$addsql .= " AND upper(b.nama_brg) like '%".strtoupper($keyw)."%'";
    }
   
		if($from != 'list'){
				$addsql .= " AND a.is_aktif IS TRUE"; 
		}
 
    $sql = "SELECT a.*, b,nama_brg FROM fabrikasi a
            INNER JOIN mst_barang b ON(a.kode_brg=b.kode_brg) WHERE 1=1 $addsql ORDER BY b.nama_brg";
                       
	if(!empty($this->P))  $arr=$this->P;
    else if(!empty($this->Q)) $arr=$this->Q;
    
    foreach($arr as $k => $v)
    {
      if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
    }
    $link .= $add_link;

    global $QUERY_STRING;
    $QUERY_STRING = $link;  
      
    $p = new TeraNavbar($base,'row');
    $p->show_page_num = false;
    $rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));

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

    if ($rs->EOF)
    {
      $tpl->assign('row','');
    }
    
    $no=1*$arr['row']*$base->kcfg['maxnum'];
    $id =0;
    while (!$rs->EOF)
    {
      $harga  = $base->dbGetOne("SELECT get_avg_value_new('".$rs->fields['kode_brg']."','".$rs->fields['kode_satuan']."')");
   
			if($from == 'list'){
				if($rs->fields['is_aktif'] == 't'){
					$disp2 = '';	
					$disp3 = 'none';	
				}else{
					$disp2 = 'none';
					$disp3 = '';
				}
 			}else{
					$disp2 = 'none';
          $disp3 = 'none';
			}
      $tpl->AssignDynamic('row', array(
        'VKODE'     => $rs->fields['kode_brg'],
        'VCOA'      => $rs->fields['coaid'],
        'VITEM'     => $rs->fields['nama_brg'],
        'VSAT'      => $rs->fields['kode_satuan'],
        'VSTOK'     => $rs->fields['volume_sisa'],
        'VHARGA'    => number_format($harga,0,'.',''),
        'VNO'       => ++$no,
				'VDISP'			=> ($from == 'list') ? 'none' : '',
				'VDISP2'    => $disp2,
				'VDISP3'    => $disp3,
        'VID'       => $id++,
        
      ));
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }
    $this->tpl = $tpl;
  }/*}}}*/
 
	function sub_set_status_fabrikasi($base){
		$status = $this->get_var('status');
		$kode_brg = $this->get_var('kode_brg');

		$ok = $base->dbQuery("UPDATE fabrikasi SET is_aktif ='".$status."' WHERE kode_brg = '".$kode_brg."' ");
		if(!$ok){
    	$dtJSON[] = array('status'=>'0');
    }else{
       $dtJSON[] = array('status'=>'1');
    }
		
		die(json_encode($dtJSON));

  }
 
  function _get_batch_number($base) /*{{{*/
  {
    $thn = date('Y');
    $bln = date('m');
    $batch_no = $base->dbGetOne("SELECT MAX(SUBSTRING(other_text FROM '...$')) FROM gl_transdetail WHERE gttid=60 AND debet>0 AND SUBSTRING(other_text,1,2)='".$thn."' AND SUBSTRING(other_text,3,2)='".$bln."'");
    
    if($batch_no=='')
        $batch_no = 'PHAR'.$thn.$bln.'001';
    else
    {
        $batch_no = 'PHAR'.$thn.$bln.$batch_no+1;
    }    
    
    return $batch_no;
  }/*}}}*/
  
  function sub_act_add_fabrikasi_old($base) /*{{{*/
  {
    $kode_produce = $this->get_var('kode_produce');
    $coa_produce  = $this->get_var('coa_produce');
    $tgl_expired  = $this->get_var('tgl_expired');
    $uom          = $this->get_var('uom');
    $quantity     = $this->get_var('quantity');
    $biaya_kemas  = $this->get_var('biaya_kemas');
    $harga_item   = $this->get_var('harga_item');
    $keterangan   = $this->get_var('keterangan');
    $kode_gk      = $this->get_var('kode_gk');
    $pid          = $_SESSION['userdata']->pid;
    //detail bahan
    $kode_brg     = $this->get_var('kode_brg');
    $nama_brg     = $this->get_var('nama_brg');
    $coa_inv      = $this->get_var('coa_inv');
    $kode_satuan  = $this->get_var('kode_satuan');
    $jumlah       = $this->get_var('jumlah');
    $record       = array();
    $msg_error    = 'Proses Fabrikasi Item GAGAL !';
    #$base->db->debug = true;
    
    if(is_array($this->get_var('kode_brg')))
    {
        $base->db->beginTrans();
        
        $base->dbquery($this->lock_sql);
 
        $record['gttid']       = 60;
        $record['description'] = $keterangan;
        $record['modify_id']   = $_SESSION['userdata']->pid;
        $record['create_id']   = $_SESSION['userdata']->pid;
        $record['trans_date']  = date('Y-m-d H:i:s');
        $record['gcid']        = 1;
        $record['is_posted']   = "true";
        $record['kode_gk']     = 1;                 
        
        $sql = "SELECT * FROM gl_trans WHERE gltid=-999";
        $rs  = $base->dbquery($sql);
        $sql = $base->db->getInsertSQL($rs,$record);
        
        $ok = $base->dbquery($sql);
        $tot_debet      = 0;
        $tot_debet_curr = 0;
        
        $gltid = $base->dbGetOne("SELECT currval('gl_trans_gltid_seq') as kode");
        foreach($kode_brg as $id=>$value)
        {
            if(!$ok) break;
            
            //cek stok real
            $stok =$base->dbGetOne("SELECT
                                        SUM(aa.vol*bb.isikecil) AS stok
                                    FROM gl_transdetail aa
                                    INNER JOIN barang_satuan bb ON (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan)
                                    INNER JOIN mst_barang cc ON (aa.kode_brg=cc.kode_brg)
                                    INNER JOIN mst_kel_brg ee ON (ee.kel_brg=cc.kel_brg AND ee.coa_inv=aa.coaid)
                                    WHERE aa.kode_gk=".$kode_gk." AND aa.kode_brg='".$kode_brg[$id]."' AND aa.vol IS NOT NULL AND 
                                          aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL AND 
                                          aa.gttid IS NOT NULL");
            
            if((floatval($stok) < floatval($jumlah[$id])) || ($stok=='0') || ($stok==''))
            {
                $ok        = false;
                $msg_error = 'Stok item ['.$nama_brg[$id].'] tidak mencukupi. Stok tersedia = '.$stok;
                //echo $msg_error;
                break;
            }
            
            $sql_ex  = "SELECT get_avg_value_new('".$kode_brg[$id]."','".$kode_satuan[$id]."')";
            $wacost  = $base->dbGetOne($sql_ex);
            
            $list_data = array();
            unset($list_data);
            
            $sql_stok = "SELECT 
                             (CASE WHEN aa.vol<0 THEN aa.reff_id ELSE aa.gltdid END) AS stock_id, aa.kode_brg,
                             SUM(aa.vol*bb.isikecil) AS volume_sisa,  max(aa.debet) AS debet, max(aa.debet_curr) AS debet_curr,
                             max(aa.gcid) AS gcid, max(aa.curr_rate) AS curr_rate, aa.reff_date, max(aa.other_text) AS no_batch
                         FROM gl_transdetail aa , barang_satuan bb, mst_kel_brg cc, mst_barang dd
                         WHERE 
                             aa.kode_brg='".$kode_brg[$id]."' AND
                             aa.kode_gk={$kode_gk} AND dd.kode_brg=aa.kode_brg AND dd.kel_brg=cc.kel_brg AND aa.coaid=cc.coa_inv AND
                             aa.vol NOTNULL AND
                             aa.reff_date NOTNULL AND aa.kode_satuan NOTNULL AND 
                             aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan AND 
                             date(aa.reff_date) >= date(now())
                         GROUP BY aa.kode_brg, (CASE WHEN aa.vol<0 THEN aa.reff_id ELSE aa.gltdid END), aa.reff_date
                         HAVING SUM(aa.vol*bb.isikecil) > 0
                         {$addORDER_BY}";
            $rs_stok = $base->dbQuery($sql_stok);
            
            $temp_jum = $jumlah[$id];
            $rs_stok->movefirst();
            while(!$rs_stok->EOF)
            {
                if(!$ok) break;
                
                if($temp_jum <=0) break;
                $temp     = $temp_jum;
                $temp_jum = $temp_jum - $rs_stok->fields['volume_sisa'];

                if ($temp_jum<=0)
                    $kirim = $temp;
                else 
                    $kirim = $rs_stok->fields['volume_sisa'];
                
                $subtot      = $wacost * $kirim;
                $subtot_curr = $subtot/($rs_stok->fields['curr_rate']==''?1:$rs_stok->fields['curr_rate']); 
                $tot_debet   = $tot_debet + $subtot;
                $tot_debet_curr = $tot_debet_curr + $subtot_curr;
                
                $list_data["gltid"]        = $gltid;
                $list_data["gttid"]        = 60;
                $list_data["coaid"]        = $coa_inv[$id];
                $list_data["kode_satuan"]  = $kode_satuan[$id];
                $list_data["detailnote"]   = "FABRIKASI#".$kode_produce." ". $keterangan;
                $list_data["modify_id"]    = $pid;
                $list_data["create_id"]    = $pid;
                $list_data["trans_date"]   = date('Y-m-d H:i:s');
                $list_data["kode_brg"]     = $kode_brg[$id];
                $list_data["vol"]          = -($kirim);
                $list_data["debet"]        = 0;
                $list_data["debet_curr"]   = 0;
                $list_data["credit"]       = $subtot;
                $list_data["credit_curr"]  = $subtot_curr;
                $list_data["kode_gk"]      = $kode_gk;
                $list_data["reff_id"]      = $rs_stok->fields["stock_id"];
                $list_data["reff_date"]    = $rs_stok->fields['reff_date'];
                $list_data["other_text"]   = $rs_stok->fields['no_batch'];
                $list_data["gcid"]         = $rs_stok->fields['gcid'];
                                    
                $sql = "SELECT * FROM gl_transdetail WHERE gltdid=-999";
                $rs  = $base->dbquery($sql);
                $sql = $base->db->getInsertSQL($rs,$list_data);
                $ok  = $base->dbquery($sql);

                $rs_stok->movenext();
            }
        }
        
        if($ok)
        {
            $list_data = array();
            unset($list_data);
        
            $list_data["gltid"]        = $gltid;
            $list_data["gttid"]        = 60;
            $list_data["coaid"]        = $coa_produce;
            $list_data["kode_satuan"]  = $uom;
            $list_data["detailnote"]   = "FABRIKASI#".$kode_produce." ". $keterangan;
            $list_data["modify_id"]    = $pid;
            $list_data["create_id"]    = $pid;
            $list_data["trans_date"]   = date('Y-m-d H:i:s');
            $list_data["kode_brg"]     = $kode_produce;
            $list_data["vol"]          = $quantity;
            $list_data["debet"]        = $tot_debet;
            $list_data["debet_curr"]   = $tot_debet_curr;
            $list_data["credit"]       = 0;
            $list_data["credit_curr"]  = 0;
            $list_data["kode_gk"]      = $kode_gk;
            $list_data["reff_date"]    = $tgl_expired;
            $list_data["other_text"]   = $this->_get_batch_number($base);
            $list_data["gcid"]         = 1;
            $list_data["curr_rate"]    = 1;
            
            $sql = "SELECT * FROM gl_transdetail WHERE gltdid=-999";
            $rs  = $base->dbquery($sql);
            $sql = $base->db->getInsertSQL($rs,$list_data);
            $ok  = $base->dbquery($sql);
        }
        
        //$base->db->rollbackTrans();
        //die("DEBUG");
        
        if($ok)
        {
            $base->db->commitTrans();
            //$base->db->rollBackTrans();
            echo "<script language='javascript'>
                        window.alert('Fabrikasi barang berhasil'); 
                        location.replace('?mod=fabrikasi&cmd=list_fabrikasi');
                  </script>";
        }
        else
        {
            $base->db->rollBackTrans();
            echo "<script language='javascript'>
                        window.alert('".$msg_error."');  
                        location.replace('?mod=fabrikasi&cmd=fabrikasi_item');
                  </script>";
        }
        
    }
    else
    {
        echo "<script language='javascript'>
                    window.alert('Data-data belum diisi...');  
                    location.replace('?mod=fabrikasi&cmd=fabrikasi_item');
              </script>";
    }
  }/*}}}*/

  function sub_act_add_fabrikasi($base) /*{{{*/
{
    // $base->db->debug = true; // (dibiarkan seperti aslinya, tetap nonaktif)
 
    // ------------------------------------------------------------------
    // 1. Ambil input
    // ------------------------------------------------------------------
    $kode_produce = $this->get_var('kode_produce');
    $coa_produce  = $this->get_var('coa_produce');
    $tgl_expired  = $this->get_var('tgl_expired');
    $uom          = $this->get_var('uom');
    $quantity     = $this->get_var('quantity');
    $keterangan   = $this->get_var('keterangan');
    $kode_gk      = $this->get_var('kode_gk');
    $pid          = $_SESSION['userdata']->pid;
 
    // detail bahan baku
    $kode_brg     = $this->get_var('kode_brg');
    $nama_brg     = $this->get_var('nama_brg');
    $coa_inv      = $this->get_var('coa_inv');
    $kode_satuan  = $this->get_var('kode_satuan');
    $jumlah       = $this->get_var('jumlah');
 
    $msg_error = 'Proses Fabrikasi Item GAGAL !';
 
    myprint_r($_POST);
 
    // Guard clause: kalau data bahan tidak berbentuk array, langsung keluar.
    // (identik dengan blok else di kode asli, hanya dibalik urutannya lewat return)
    if (!is_array($kode_brg)) {
        echo "<script language='javascript'>
                    window.alert('Data-data belum diisi...');  
                    location.replace('?mod=fabrikasi&cmd=fabrikasi_item');
              </script>";
        return;
    }
 
    // ------------------------------------------------------------------
    // 2. Mulai transaksi & kunci stok
    // ------------------------------------------------------------------
    $base->db->beginTrans();
    $this->inventory_lock_system($base, $kode_gk, $kode_brg);
 
    // ------------------------------------------------------------------
    // 3. Insert header transaksi (gl_trans)
    // ------------------------------------------------------------------
    $record = array();
    $record['gttid']       = 60;
    $record['description'] = $keterangan;
    $record['modify_id']   = $pid;
    $record['create_id']   = $pid;
    $record['trans_date']  = date('Y-m-d H:i:s');
    $record['gcid']        = 1;
    $record['is_posted']   = "true";
    $record['kode_gk']     = 1; // FLAG: hardcoded ke 1 di kode asli (bukan pakai $kode_gk) — dipertahankan apa adanya
 
    $sql = "SELECT * FROM gl_trans WHERE gltid=-999";
    $rs  = $base->dbquery($sql);
    $sql = $base->db->getInsertSQL($rs, $record);
    $ok  = $base->dbquery($sql);
 
    $gltid          = $base->dbGetOne("SELECT currval('gl_trans_gltid_seq') as kode");
    $tot_debet      = 0;
    $tot_debet_curr = 0;
    $kode_brgs      = ''; // FLAG: di kode asli variabel ini tidak diinisialisasi sebelum dipakai; di sini diinisialisasi eksplisit tanpa mengubah hasil akhirnya
 
    // ------------------------------------------------------------------
    // 4. Proses tiap bahan baku: cek stok, konsumsi FIFO per batch
    // ------------------------------------------------------------------
    foreach ($kode_brg as $id => $value) {
        $kode_brgs .= "'{$kode_brg[$id]}',";
 
        if (!$ok) break;
 
        // --- cek stok real ---
        $sql_stok_check = "SELECT SUM(aa.vol*bb.isikecil) AS stok
				FROM gl_transdetail aa
				INNER JOIN barang_satuan bb ON (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan)
				INNER JOIN mst_barang cc ON (aa.kode_brg=cc.kode_brg)
				INNER JOIN mst_kel_brg ee ON (ee.kel_brg=cc.kel_brg AND ee.coa_inv=aa.coaid)
				WHERE aa.kode_gk={$kode_gk} AND aa.kode_brg='{$kode_brg[$id]}' AND aa.vol IS NOT NULL AND
				      aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL AND
				      aa.gttid IS NOT NULL";
        // FLAG: query di-build lewat concatenation langsung dari input (tidak diparameterisasi/escape) — sama seperti kode asli
        $stok = $base->dbGetOne($sql_stok_check);
 
        if ((floatval($stok) < floatval($jumlah[$id])) || ($stok == '0') || ($stok == '')) {
            $ok        = false;
            $msg_error = 'Stok item [' . $nama_brg[$id] . '] tidak mencukupi. Stok tersedia = ' . $stok;
            break;
        }
 
        // --- harga rata-rata (weighted average cost) ---
        $wacost = $base->dbGetOne(
            "SELECT get_avg_value_new('{$kode_brg[$id]}','{$kode_satuan[$id]}')"
        );
 
        // --- ambil batch-batch stok yang tersedia (FIFO by query order) ---
        // FLAG: {$addORDER_BY} tidak pernah didefinisikan di kode asli -> selalu string kosong,
        // artinya ORDER BY efektif TIDAK ADA (urutan batch bergantung urutan default DB).
        // Dipertahankan sebagai string kosong literal agar perilaku identik.
        $addORDER_BY = '';
        $sql_stok = "
SELECT 
    MAX(aa.gltdid) AS stock_id, aa.kode_brg,
    SUM(aa.vol*bb.isikecil) AS volume_sisa, max(aa.debet) AS debet, max(aa.debet_curr) AS debet_curr,
    max(aa.gcid) AS gcid, max(aa.curr_rate) AS curr_rate, aa.reff_date, max(aa.other_text) AS no_batch
FROM gl_transdetail aa , barang_satuan bb, mst_kel_brg cc, mst_barang dd
WHERE 
    aa.kode_brg='{$kode_brg[$id]}' AND
    aa.kode_gk={$kode_gk} AND dd.kode_brg=aa.kode_brg AND dd.kel_brg=cc.kel_brg AND aa.coaid=cc.coa_inv AND
    aa.vol NOTNULL AND
    aa.reff_date NOTNULL AND aa.kode_satuan NOTNULL AND 
    aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan AND 
    date(aa.reff_date) >= date(now())
GROUP BY aa.kode_brg, aa.reff_date
HAVING SUM(aa.vol*bb.isikecil) > 0
{$addORDER_BY}";
        $rs_stok = $base->dbQuery($sql_stok);
 
        // --- konsumsi batch satu per satu sampai jumlah kebutuhan terpenuhi ---
        $temp_jum = $jumlah[$id];
        $rs_stok->movefirst();
 
        while (!$rs_stok->EOF) {
            if (!$ok) break;
            if ($temp_jum <= 0) break;
 
            $temp     = $temp_jum;
            $temp_jum = $temp_jum - $rs_stok->fields['volume_sisa'];
 
            $kirim = ($temp_jum <= 0) ? $temp : $rs_stok->fields['volume_sisa'];
            $kirim = ceil($kirim); // pembulatan ke atas untuk QTY item bahan
 
            $subtot         = $wacost * $kirim;
            $curr_rate      = ($rs_stok->fields['curr_rate'] == '' ? 1 : $rs_stok->fields['curr_rate']);
            $subtot_curr    = $subtot / $curr_rate;
            $tot_debet      += $subtot;
            $tot_debet_curr += $subtot_curr;
 
            $list_data = array();
            $list_data["gltid"]       = $gltid;
            $list_data["gttid"]       = 60;
            $list_data["coaid"]       = $coa_inv[$id];
            $list_data["kode_satuan"] = $kode_satuan[$id];
            $list_data["detailnote"]  = "FABRIKASI#" . $kode_produce . " " . $keterangan;
            $list_data["modify_id"]   = $pid;
            $list_data["create_id"]   = $pid;
            $list_data["trans_date"]  = date('Y-m-d H:i:s');
            $list_data["kode_brg"]    = $kode_brg[$id];
            $list_data["vol"]         = -($kirim);
            $list_data["debet"]       = 0;
            $list_data["debet_curr"]  = 0;
            $list_data["credit"]      = $subtot;
            $list_data["credit_curr"] = $subtot_curr;
            $list_data["kode_gk"]     = $kode_gk;
            $list_data["reff_id"]     = $rs_stok->fields["stock_id"];
            $list_data["reff_date"]   = $rs_stok->fields['reff_date'];
            $list_data["other_text"]  = $rs_stok->fields['no_batch'];
            $list_data["gcid"]        = $rs_stok->fields['gcid'];
 
            $sql = "SELECT * FROM gl_transdetail WHERE gltdid=-999";
            $rs  = $base->dbquery($sql);
            $sql = $base->db->getInsertSQL($rs, $list_data);
            $ok  = $base->dbquery($sql);
 
            $rs_stok->movenext();
        }
    }
 
    // ------------------------------------------------------------------
    // 5. Catat hasil produksi (barang jadi) sebagai penambahan stok
    // ------------------------------------------------------------------
    if ($ok) {
        $kode_brgs .= "'{$kode_produce}',";
 
        $list_data = array();
        $list_data["gltid"]       = $gltid;
        $list_data["gttid"]       = 60;
        $list_data["coaid"]       = $coa_produce;
        $list_data["kode_satuan"] = $uom;
        $list_data["detailnote"]  = "FABRIKASI#" . $kode_produce . " " . $keterangan;
        $list_data["modify_id"]   = $pid;
        $list_data["create_id"]   = $pid;
        $list_data["trans_date"]  = date('Y-m-d H:i:s');
        $list_data["kode_brg"]    = $kode_produce;
        $list_data["vol"]         = $quantity;
        $list_data["debet"]       = $tot_debet;
        $list_data["debet_curr"]  = $tot_debet_curr;
        $list_data["credit"]      = 0;
        $list_data["credit_curr"] = 0;
        $list_data["kode_gk"]     = $kode_gk;
        $list_data["reff_date"]   = $tgl_expired;
        $list_data["other_text"]  = $this->_get_batch_number($base);
        $list_data["gcid"]        = 1;
        $list_data["curr_rate"]   = 1;
 
        $sql = "SELECT * FROM gl_transdetail WHERE gltdid=-999";
        $rs  = $base->dbquery($sql);
        $sql = $base->db->getInsertSQL($rs, $list_data);
        $ok  = $base->dbquery($sql);
    }
 
    $kode_brgs = trim($kode_brgs, ',');
 
    // ------------------------------------------------------------------
    // 6. Refresh ringkasan inventory harian
    // ------------------------------------------------------------------
    if ($ok) {
        $ok = $base->dbquery(
            "SELECT refresh_inventory_daily(DATE(NOW()), DATE(NOW()), $kode_gk, ARRAY[$kode_brgs])"
        );
    }
 
    // ------------------------------------------------------------------
    // 7. Commit / rollback
    // ------------------------------------------------------------------
    if ($ok && ($base->db->debug != true)) {
        $base->db->commitTrans();
        echo "<script language='javascript'>
                    window.alert('Fabrikasi barang berhasil'); 
                    location.replace('?mod=fabrikasi&cmd=list_fabrikasi');
              </script>";
    } else {
        $base->db->rollBackTrans();
        if ($base->db->debug == true) {
            die("DEBUG ..");
        }
        echo "<script language='javascript'>
                    window.alert('" . $msg_error . "');  
                    location.replace('?mod=fabrikasi&cmd=fabrikasi_item');
              </script>";
    }
} /*}}}*/ 

  function sub_act_add_template_fabrikasi_21agustus2020($base) /*{{{*/
  {
    $kode_produce   = $this->get_var('kode_produce');
    $uom            = $this->get_var('uom');
    $keterangan     = $this->get_var('keterangan');
    $pid            = $_SESSION['userdata']->pid;
    $coa_produce    = $this->get_var('coa_produce');
    //detail bahan
    $kode_brg       = $this->get_var('kode_brg');
    $fdid           = $this->get_var('fdid');
    $fdid_exist     = implode(',',$fdid);
    $kode_satuan    = $this->get_var('kode_satuan');
    $jumlah         = $this->get_var('jumlah');
    $coa_inv        = $this->get_var('coa_inv');
    $dosis        = $this->get_var('dosis');
    
    $fid_exist      = $base->dbGetOne("SELECT fid FROM fabrikasi WHERE kode_brg='$kode_produce'");

    #$base->db->debug = true;
    if(is_array($this->get_var('kode_brg')))
    {
        $base->db->beginTrans();
        
        if($fid_exist=='')
        {
            $fid = $base->dbGetOne("SELECT nextval('fabrikasi_fid_sec')");
            $sql_m = "INSERT INTO fabrikasi (fid, kode_brg, kode_satuan,notes,create_id,modify_id, coaid) VALUES($fid,'$kode_produce','$uom','$keterangan',$pid,$pid,$coa_produce)";
            
            $ok = $base->dbQuery($sql_m);
            foreach($kode_brg as $id=>$value)
            {
                if(!$ok) break;
                
                $sql_d = "INSERT INTO fabrikasi_d (kode_brg,kode_satuan,jumlah,fid,coaid,dosis) VALUES('".$kode_brg[$id]."','".$kode_satuan[$id]."',".$jumlah[$id].",$fid,".$coa_inv[$id].",".$dosis[$id].")";
                
                $ok = $base->dbQuery($sql_d);
            }
        }
        else
        {
            $ok = $base->dbQuery("DELETE FROM fabrikasi_d WHERE fid=".$fid_exist." AND fdid NOT IN($fdid_exist)");
            
            foreach($kode_brg as $id=>$value)
            {
                if(!$ok) break;
                
                if($fdid[$id]=='-1')
                {
                    $sql_d = "INSERT INTO fabrikasi_d (kode_brg,kode_satuan,jumlah,fid,coaid,dosis) VALUES('".$kode_brg[$id]."','".$kode_satuan[$id]."',".$jumlah[$id].",$fid_exist,".$coa_inv[$id].",".$dosis[$id].")";
                }
                else
                {
                    $sql_d = "UPDATE fabrikasi_d SET jumlah=".$jumlah[$id]." WHERE fid=".$fid_exist." AND fdid=".$fdid[$id];
                }
                
                $ok = $base->dbQuery($sql_d);
            }
        }
        
        
        //$base->db->rollbackTrans();
        //die("DEBUG");
            
        if($ok)
        {
            $base->db->commitTrans();
            //$base->db->rollBackTrans();
            echo "<script language='javascript'>
                        window.alert('Template fabrikasi barang berhasil disimpan !'); 
                        location.replace('?mod=fabrikasi&cmd=list_fabrikasi');
                  </script>";
        }
        else
        {
            $base->db->rollBackTrans();
            echo "<script language='javascript'>
                        window.alert('Template fabrikasi barang GAGAL disimpan !');  
                        location.replace('?mod=fabrikasi&cmd=template_fabrikasi');
                  </script>";
        }
        
    }
    else
    {
        echo "<script language='javascript'>
                    window.alert('Data-data belum diisi...');  
                    location.replace('?mod=fabrikasi&cmd=template_fabrikasi');
              </script>";
    }
  }/*}}}*/
  
  function sub_list_fabrikasi($base) /*{{{*/
  {
    //$base->db->debug =true;
    $tpl = $base->_get_tpl("farmasi_list_fabrikasi.html");
    $tpl->defineDynamicBlock(array('row'));
    
    $tgl1     = $this->get_var("tgl1",date('01-m-Y'));
    $tgl2     = $this->get_var("tgl2",date('d-m-Y'));
    $kode_brg = $this->get_var("kode_brg");
    $nama_brg = $this->get_var("nama_brg");
    $user     = $this->get_var("user");
      
    $tpl->assign(array(
          'TITLE'       => $base->getLang("List Item Fabrikasi"),
          'tgl_awal'    => $base->getLang("Tanggal Awal"),
          'tgl_akhir'   => $base->getLang("Tanggal Akhir"),
          'Kode Barang' => $base->getLang("Kode Barang"),
          'Nama Barang' => $base->getLang("Nama Barang"),
          'User'        => $base->getLang("User"),
          'tgl1'        => $tgl1,
          'tgl2'        => $tgl2,
          'kode_brg'    => $kode_brg,
          'nama_brg'    => $nama_brg,
          'user'        => $user,
          'SID'         => MYSID
    ));
    
    if($kode_brg!='')
    {
        $addSQL = " AND a.kode_brg='{$kode_brg}'";
    }
    
    if($nama_brg!='')
    {
        $addSQL .= " AND UPPER(b.nama_brg) LIKE UPPER('%$nama_brg%')";
    }
    
    if($user!='')
    {
        $addSQL .= " AND UPPER(c.name_real) LIKE UPPER('%$user%') ";
    }
    
    $sql = "SELECT a.*, b.nama_brg, c.name_real 
            FROM gl_transdetail a
            INNER JOIN mst_barang b ON(a.kode_brg=b.kode_brg) 
            LEFT JOIN person c ON(a.create_id=c.pid)
            WHERE a.gttid=60 AND a.vol>0 {$addSQL} AND date(a.trans_date) BETWEEN date('$tgl1') AND date('$tgl2')
            ORDER BY b.nama_brg";
    
    if(!empty($this->P))  
        $arr=$this->P;
    else if(!empty($this->Q)) 
        $arr=$this->Q;
  
    // add---------------
    $p = new TeraNavbar($base,'row');
    $p->show_page_num = false; 
    if ($this->get_var('xls') == 'yes')
    {
      $rs = $base->dbquery($sql); //ngga ada paging
    }
    else
    {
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
    
    if ($rs->EOF) 
        $tpl->assign('row',"<tr><td colspan='7'>".$base->getLang('Data tidak ditemukan')."</td></tr>");
    
    
    while(!$rs->EOF)
    {
      # myTask : label barcode fabrikasi
      $url = "cetak.php?mod=fabrikasi_nh&cmd=print_barcode&id=".base64_encode($rs->fields['gltid'])."&exp=".base64_encode($rs->fields['reff_date']);
      $label = "<img src='images/icon/tb_print.png' onclick='NewWindow(\"".$url."\",\"view\",450,450,\"auto\")' style='cursor:pointer;' title='Print Barcode' />";

			$url_p = "cetak.php?mod=fabrikasi_nh&cmd=print_fabrikasi&id=".$rs->fields['gltid'];
      $print = "<img src='images/print.png' onclick='NewWindow(\"".$url_p."\",\"view\",1450,1450,\"auto\")' style='cursor:pointer;width:30px;height:30px;margin-top:-8px' title='Print Fabrikasi' />";

        $tpl->assignDynamic('row',array(
              'VLABEL'       => $label, # myTask : label barcode fabrikasi
							'VPRINT'			 => $print,
              'VKODE_FAB'       => $rs->fields['gltid'],
              'VKODE'       => $rs->fields['kode_brg'],
              'VNAMA_ITEM'  => $rs->fields['nama_brg'],
              'VSATUAN'     => $rs->fields['kode_satuan'],
              'VJUM'        => $rs->fields['vol'],
              'VHARGA'      => number_format($rs->fields['debet']/$rs->fields['vol'],2,',','.'),
              'VUSER'       => $rs->fields['name_real'],
              'VTGL_PRODUKSI' => date('d-m-Y',strtotime($rs->fields['trans_date'])),
              'VKET'        => $rs->fields['detailnote']
        ));
        
        $tpl->parseConcatDynamic('row');
        $rs->movenext();
    }
    $this->tpl = $tpl;
  }/*}}}*/

  # myTask : label barcode fabrikasi
  function sub_print_barcode($base)
  {
    $id  = $this->get_var('id');
    $exp = $this->get_var('exp');

    if ( $id ) $id  = base64_decode($id);
    if ( $id ) $exp = base64_decode($exp);

    $tpl = $base->_get_tpl('fabrikasi_print_barcode.html');

    $tpl->assign(array(
      'id'  => $id,
      'exp' => $exp,
    ));

    $this->tpl = $tpl;
  }

	function sub_print_fabrikasi($base)
  {
    $id  = $this->get_var('id');

    $tpl = $base->_get_tpl('fabrikasi_print.html');
		$tpl->defineDynamicBlock('row');
		$sql = "SELECT a.kode_brg,b.nama_brg,a.kode_satuan,a.vol as vol,a.credit,c.otoritas_d,DATE(a.trans_date) as tgl_trans
						FROM gl_transdetail a 
						JOIN mst_barang b ON (a.kode_brg = b.kode_brg)
						JOIN mst_otoritas_d c ON (a.kode_gk = c.kode_otoritas_d)
						WHERE a.gltid = $id
						";
		$rs = $base->dbQuery($sql);
		$this->info_rs($base,$tpl);
		if(!$rs->EOF){
			$no = 1;
			$tots = 0;
			while(!$rs->EOF){

				if($rs->fields['credit'] == 0){
					$nama_brg =  $rs->fields['nama_brg'];
					$gudang = $rs->fields['otoritas_d'];
					$jumlah = $rs->fields['vol'];
					$satuan = $rs->fields['kode_satuan'];
					$tgl_trans = $rs->fields['tgl_trans'];
					$rs->moveNext();
				}else{
					$tpl->assignDynamic('row',array(
						'VNO' 			=> $no++,
						'VKODE'			=> $rs->fields['kode_brg'],
						'VNAMA_BRG' => $rs->fields['nama_brg'],
						'VJUMLAH'		=> $rs->fields['vol'] * -1,
						'VSATUAN'   => $rs->fields['kode_satuan'],
						'VHARGA'    => $this->format_money($base,$rs->fields['credit']),
					));

					$tots += $rs->fields['credit'];
        	$tpl->parseConcatDynamic('row');
					$rs->moveNext();
				}
			}
		}

		$dp = New Dateparse;

    $tpl->assign(array(
      'id'  			=> $id,
      'NAMA' 			=> $nama_brg,
			'GUDANG'		=> $gudang,
			'JUMLAH'		=> $jumlah,
			'SATUAN'		=> $satuan,
			'VCOST'			=> $this->format_money($base,$cost),
			'VTOTAL'		=> $this->format_money($base,$tots),
			'VGRAND'    => $this->format_money($base,$tots+$cost),
			'TGL_TRANS' => $dp->dbtstamp2string($tgl_trans),
			'VUSER'			=> $base->dbGetOne("SELECT name_real FROM person WHERE pid = ".$this->S['userdata']->pid),
    ));

    $this->tpl = $tpl;
  }


  function sub_template_fabrikasi($base) /*{{{*/
    {
        $tpl = $base->_get_tpl('fabrikasi_template.html');

        $kode_brg = $this->get_var('kode_brg','');

        if($kode_brg){
          $sql = "SELECT a.*,b.nama_brg,c.coa_inv FROM fabrikasi a
          JOIN mst_barang b ON (a.kode_brg = b.kode_brg)
          INNER JOIN mst_kel_brg c ON (b.kel_brg=c.kel_brg)
          WHERE a.kode_brg = '{$kode_brg}' ";
          $rs = $base->dbQuery($sql);

          $nama_brg = $rs->fields['nama_brg'];
          $uom = $rs->fields['kode_satuan'];
          $coa_inv = $rs->fields['coa_inv'];
          $ket = $rs->fields['notes'];
        }
        // echo $ket."test";
        $tpl->assign(array(
              'VDISADD'         => ($kode_brg) ? 'none' : '',
              'VKODE_BRG'       => $kode_brg,
              'VNAMA_BRG'       => $nama_brg,
              'VUOM'            => $uom,
              'VCOA_INV'        => $coa_inv,
              'VKET'            => $ket,
              'TITLE' => $base->getLang('Template Fabrikasi'),
              'Item Produce' => $base->getLang('Item Produce'),
              'Notes'        => $base->getLang('Notes'),
              'Ingredient List' => $base->getLang('Ingredient List'),
              'Kode Item'       => $base->getLang('Kode Item'),
              'Nama Item'       => $base->getLang('Nama Item'),
              'Kode Satuan'     => $base->getLang('Kode Satuan'),
              'Jumlah'          => $base->getLang('Jumlah'),
              'Action'          => $base->getLang('Action'),
              'Add Items'       => $base->getLang('Add Items'),
              'target'          => $target
        ));

        $this->tpl = $tpl;
    }/*}}}*/

    function sub_act_add_template_fabrikasi($base) /*{{{*/
    {
      $kode_produce   = $this->get_var('kode_produce');
      $uom            = $this->get_var('uom');
      $keterangan     = $this->get_var('keterangan');
      $pid            = $this->S['userdata']->pid;
      $coa_produce    = $this->get_var('coa_produce');
      //detail bahan
      $kode_brg       = $this->get_var('kode_brg');
      $kode_brg_pemicu       = $this->get_var('kode_brg_pemicu');
      $fdid           = $this->get_var('fdid');
      $fdid_exist     = implode(',',$fdid);
      $kode_satuan    = $this->get_var('kode_satuan');
      $jumlah         = $this->get_var('jumlah');
      $coa_inv        = $this->get_var('coa_inv');
      $jumjum         = $this->get_var('jumjum');
      $fid_exist      = $base->dbGetOne("SELECT fid FROM fabrikasi WHERE kode_brg='$kode_produce'");

//      $base->db->debug = true;
      if(is_array($this->get_var('kode_brg')))
      {
          $base->db->beginTrans();

          if($fid_exist=='')
        {
            $fid = $base->dbGetOne("SELECT nextval('fabrikasi_fid_sec')");
            $sql_m = "INSERT INTO fabrikasi (fid, kode_brg, kode_satuan,notes,create_id,modify_id, coaid, def_jum_produce) VALUES($fid,'$kode_produce','$uom','$keterangan',$pid,$pid,$coa_produce,$jumjum)";

            $ok = $base->dbQuery($sql_m);
            foreach($kode_brg as $id=>$value)
            {
                if(!$ok) break;

                $sql_d = "INSERT INTO fabrikasi_d (kode_brg,kode_satuan,jumlah,fid,coaid) VALUES('".$kode_brg[$id]."','".$kode_satuan[$id]."',".$jumlah[$id].",$fid,".$coa_inv[$id].")";

                $ok = $base->dbQuery($sql_d);
            }
        }
        else
        {
            $ok = $base->dbQuery("UPDATE fabrikasi SET def_jum_produce = $jumjum, notes = '".$keterangan."' WHERE kode_brg = '".$kode_produce."'");
            $ok = $base->dbQuery("DELETE FROM fabrikasi_d WHERE fid=".$fid_exist." AND fdid NOT IN($fdid_exist)");

            foreach($kode_brg as $id=>$value)
            {
                if(!$ok) break;

                if($fdid[$id]=='-1')
                {
                    $sql_d = "INSERT INTO fabrikasi_d (kode_brg,kode_satuan,jumlah,fid,coaid) VALUES('".$kode_brg[$id]."','".$kode_satuan[$id]."',".$jumlah[$id].",$fid_exist,".$coa_inv[$id].")";
                }
                else
                {
                    $sql_d = "UPDATE fabrikasi_d SET jumlah=".$jumlah[$id]." WHERE fid=".$fid_exist." AND fdid=".$fdid[$id];
                }

                $ok = $base->dbQuery($sql_d);
            }
        }


          // $base->db->rollbackTrans();
          // die("DEBUG");

          if($ok)
          {
              $base->db->commitTrans();
              //$base->db->rollBackTrans();

              // if($kode_brg_pemicu){
                echo "<script language='javascript'>
                            window.alert('Template fabrikasi barang berhasil disimpan !');
                            window.close();
                            window.opener.location.replace('?mod=fabrikasi&cmd=list_fabrikasi_template');
                      </script>";
              // }else{
              //   echo "<script language='javascript'>
              //               window.alert('Template fabrikasi barang berhasil disimpan !');
              //               location.replace('?mod=fabrikasi&cmd=list_fabrikasi');
              //         </script>";
              // }
          }
          else
          {
              $base->db->rollBackTrans();
              // if($kode_brg_pemicu){
                echo "<script language='javascript'>
                            window.alert('Template fabrikasi barang GAGAL disimpan !');
                            window.close();
                            window.opener.location.replace('?mod=fabrikasi&cmd=list_fabrikasi_template');
                      </script>";
              // }else{
              //   echo "<script language='javascript'>
              //             window.alert('Template fabrikasi barang GAGAL disimpan !');
              //             location.replace('?mod=fabrikasi&cmd=template_fabrikasi');
              //       </script>";
              // }
          }

      }
      else
      {
            // if($kode_brg_pemicu){
                echo "<script language='javascript'>
                      window.alert('Data-data belum diisi...');
                      window.close();
                      window.opener.location.replace('?mod=fabrikasi&cmd=list_fabrikasi_template');
                </script>";
              // }else{
              //   echo "<script language='javascript'>
              //         window.alert('Data-data belum diisi...');
              //         location.replace('?mod=fabrikasi&cmd=template_fabrikasi');
              //   </script>";
              // }
      }
    }/*}}}*/

  function sub_template_fabrikasi_21agustus2020($base) /*{{{*/
  {
      $tpl = $base->_get_tpl('fabrikasi_template.html');
      
      $tpl->assign(array(
            'TITLE' => $base->getLang('Template Fabrikasi'),
            'Item Produce' => $base->getLang('Item Produce'),
            'Notes'        => $base->getLang('Notes'),
            'Ingredient List' => $base->getLang('Ingredient List'),
            'Kode Item'       => $base->getLang('Kode Item'),
            'Nama Item'       => $base->getLang('Nama Item'),
            'Kode Satuan'     => $base->getLang('Kode Satuan'),
            'Jumlah'          => $base->getLang('Jumlah'),
            'Action'          => $base->getLang('Action'),
            'Add Items'       => $base->getLang('Add Items'),
            'target'          => $target
      ));
      
      $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_get_template_item($base) /*{{{*/
    {
        $kode_brg   = $this->get_var('kode_brg');
        $kode_gk    = $this->get_var('kode_gk');
        #$base->db->debug=true;
        $sql = "SELECT b.kode_brg, d.nama_brg, b.kode_satuan, d.kode_satuan as kode_satuan_barang, b.dosis, b.coaid, b.jumlah, (SELECT round(get_avg_value_new(b.kode_brg,d.kode_satuan))) AS harga, COALESCE(st.stok,0) AS stok ,a.def_jum_produce
                FROM fabrikasi a
                INNER JOIN fabrikasi_d b ON(a.fid=b.fid)
                INNER JOIN mst_barang d ON(d.kode_brg=b.kode_brg)
                INNER JOIN mst_golongan e ON(e.kode_golongan=d.kode_golbrg)
                INNER JOIN mst_kel_brg f ON(d.kel_brg=f.kel_brg AND f.coa_inv=b.coaid)
                /*LEFT JOIN (SELECT aa.kode_brg, SUM(CASE WHEN date(aa.reff_date) <= date(now()) THEN 0 ELSE (aa.vol*bb.isikecil) END) AS stok  
                           FROM gl_transdetail aa 
                           INNER JOIN barang_satuan bb ON(aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan)
                           WHERE aa.kode_gk={$kode_gk} AND aa.kode_brg NOTNULL AND aa.kode_satuan NOTNULL AND aa.reff_date NOTNULL AND aa.vol NOTNULL
			   GROUP BY aa.kode_brg) st ON(st.kode_brg=b.kode_brg)*/
                LEFT JOIN (SELECT SUM(aa.vol) AS stok, aa.kode_brg
                                  FROM inventory_daily aa
                                  WHERE aa.kode_gk={$kode_gk}
                                  group by aa.kode_brg) st ON (st.kode_brg=b.kode_brg)
                WHERE a.kode_brg='{$kode_brg}'";
        $rs = $base->dbQuery($sql);
        
        $dtJSON = array();
        if($rs->EOF)
        {
            $dtJSON[] = array('status'=>'0');
        }
        else
        {   
            $dtJSON[] = array('status'=>'1');
            while(!$rs->EOF)
            {
                if($rs->fields['dosis'] > 0) $rs->fields['jumlah'] = $rs->fields['jumlah'] / $rs->fields['dosis'];

                $dtJSON[] = $rs->fields;
                $rs->movenext();
            }
        }
            
        die(json_encode($dtJSON));
    }/*}}}*/
    
    function sub_get_template_item_exsist($base) /*{{{*/
    {
        $kode_brg   = $this->get_var('kode_brg');
        $kode_gk    = $this->get_var('kode_gk');
        #$base->db->debug=true;
        $sql = "SELECT b.*, c.nama_brg ,COALESCE(a.def_jum_produce,0) as def_jum_produce
                FROM fabrikasi a
                INNER JOIN fabrikasi_d b ON(a.fid=b.fid)
                INNER JOIN mst_barang c ON(b.kode_brg=c.kode_brg)
                WHERE a.kode_brg='{$kode_brg}'";
        $rs = $base->dbQuery($sql);
        
        $dtJSON = array();
        if($rs->EOF)
        {
            $dtJSON[] = array('status'=>'0');
        }
        else
        {   
            $dtJSON[] = array('status'=>'1');
            while(!$rs->EOF)
            {
                $dtJSON[] = $rs->fields;
                $rs->movenext();
            }
        }
            
        die(json_encode($dtJSON));
    }/*}}}*/
}
?>
