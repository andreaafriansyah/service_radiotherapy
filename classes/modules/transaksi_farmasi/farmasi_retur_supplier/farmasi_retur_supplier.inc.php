<?php

loadClass('navbar.teranavbar');
loadClass('dateparse');
/**
 * farmasi_retur_supplier
 * 
 * @package teramedik
 * @copyright 2010
 * @version $Id$
 * @access public
 */
class farmasi_retur_supplier extends transaksi_farmasi
{
  var $tpl     = "";
  var $modname = "";
	var $errmsg  = "";

  //
  /**
   * farmasi_retur_supplier::farmasi_retur_supplier()
   * parameter 'base' is a caller class that extends base class
   * @param mixed $base
   * @param string $submenu
   * @return
   */
  function farmasi_retur_supplier(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("farmasi_retur_supplier : base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("farmasi_retur_supplier: no submenu '$submenu' function");
    return $this;
  }/*}}}*/

  function sub_retur_supplier_old(&$base,$submenu="")/*{{{*/
  {
    	$base->db->debug = true;
		$tpl = $base->_get_tpl('farmasi_list_retur_supplier.html');
		$tpl->defineDynamicBlock('row');
		//$tpl2->defineDynamicBlock('row2');
		$cari = $this->get_var('search');
        $xls = $this->get_var('xls');
        $tgl1 		= $this->get_var('tgl1',date('d-m-Y'));
        $tgl2		= $this->get_var('tgl2',date('d-m-Y'));
        $pemesan    = $this->get_var('pemesan');
        $brg  		= $this->get_var('brg');
        $coid  		= $this->get_var('coid');
        				
        $tpl->assign("ALERTS","");
        
        if ($this->get_var('xls') == 'yes')
        {
          $tpl->defineDynamicBlock(array('row','xlshide'));
          $tpl->Assign('xlshide','');
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename=retur_tukar_ke_supplier.xls');
    
          $filename   = $base->kcfg['basedir']."/images/style.css";
          $fd     = fopen ($filename, "r");
          $css    = fread ($fd, filesize ($filename));
          fclose ($fd);
          $filename   = $base->kcfg['basedir']."assets/styles/reset.css";
          $fd     = fopen ($filename, "r");
          $css    .= fread ($fd, filesize ($filename));
          fclose ($fd);
          $filename   = $base->kcfg['basedir']."assets/styles/frame.css";
          $fd     = fopen ($filename, "r");
          $css    .= fread ($fd, filesize ($filename));
          fclose ($fd);
          $newtpl = $base->_get_tpl('one_var.html');
          $newtpl->assign('ONE'  , '<html><head><style>'.$css.'</style></head><body>');
          $newtpl->parseConcat();
        }
        else if ($this->get_var('delete') == 'delete')
        {
            $gltid = $this->get_var('gltid');
            $kdbrg = $this->get_var('kodebrg');
            $gk = $this->get_var('kode_gk');
            
            $sql_1 = "SELECT * from
                         gl_transdetail a JOIN gl_transdetail b
                          ON (b.kode_brg='{$kdbrg}' AND b.vol<0 AND b.kode_gk={$gk} 
                          		AND b.reff_id=a.gltdid
                        		AND b.kode_satuan IS NOT NULL 
                                AND b.reff_date IS NOT NULL 
                                AND b.kode_brg IS NOT NULL
                        		AND b.kode_gk IS NOT NULL 
                                AND b.kode_satuan IS NOT NULL)
                        WHERE a.kode_brg='{$kdbrg}' AND a.kode_gk={$gk}
                        	AND a.gltid={$gltid}
                            AND a.vol >= 0
                            AND a.reff_date IS NOT NULL  AND a.kode_brg IS NOT NULL
                            AND b.kode_gk IS NOT NULL AND a.kode_satuan IS NOT NULL
                        LIMIT 1
                        ";
            $rs_1 = $base->dbquery($sql_1);

            if ($rs_1->fields["gltdid"])
            {
                $ada = true;
            }

            if ($ada)
            {            
                $alert = "alert('Transaksi tidak bisa dihapus.\\nKarena stok barang sudah terpakai');";
                $alert .= "location.replace(\"?mod=farmasi_transfer_obat_alkes&cmd=farmasi_list_transfer_obat_alkes&xls=&tgl1={$tgl1}&tgl2={$tgl2}&brg={$brg}&pemesan={$pemesan}&search=Search&".MYSID."\")";
                $tpl->assign("ALERTS",$alert);
            }
            else
            {
				$base->dbQuery("SELECT reverse_journal_by_gltid($gltid)");
				/*
                $base->dbquery("BEGIN");
                $base->dbquery($this->lock_sql);
                
                $sql = "DELETE FROM gl_transdetail
                        WHERE gltid={$gltid}
                        AND kode_brg='{$kdbrg}'";
                $result=$base->dbquery($sql);
                
                $sql_s = "SELECT gltid FROM gl_transdetail WHERE gltid={$gltid} LIMIT 1";
                $rs_s = $base->dbquery($sql_s);
                
                if ($rs_s->fields['gltid']=="")
                {
                    $sql = "DELETE FROM gl_trans
                            WHERE gltid={$gltid}";
                    $result=$base->dbquery($sql);
                }                
								
                $base->dbquery("COMMIT");
                
                if ($result)
                {
                    header("Location:".$_SERVER["HTTP_REFERER"]);
                }
				*/
            }
        }
        else
        {
          $tpl->defineDynamicBlock(array('row'));
        }
        
        
        $title = "Retur Tukar Barang ke Supplier";
        
        $sql_supp = "SELECT  nama_supp, coid
                     FROM mst_supplier
										 ORDER BY nama_supp";
        $rs_supp = $base->dbquery($sql_supp);
        
        $tpl->assign("COMBOSUPP", $rs_supp->getMenu2('coid',$coid,true,false,0,"class='textbox' id='coid' ") );   
		
				$tpl->assign(array(
							 'VCAMP' =>$vcamp,
							 'VCPR' =>$vcpr,
							 'VMOD' => $vmod,
							 'VFROM' => $from,
							 'barang' => $base->getLang('Barang'),
							 'tanggal' => $base->getLang('Tanggal'),
							 'tgl1'   => $tgl1,
							 'tgl2'   => $tgl2,
							 'brg'    => $brg,
							 'pemesan'=> $pemesan,
							 'nama_user' => $base->getLang('Nama Petugas'),
							 'TITLE' => $base->getLang($title),
							 'ITEM' => $base->getLang('Nama barang'),
							 'TANGGAL' => $base->getLang('Tanggal Retur'),
							 'ITEM' => $base->getLang('Nama barang'),
							 'Faktur' => $base->getLang('Faktur'),
							 'KODE' => $base->getLang('Kode Retur'),
							 'PETUGAS' => $base->getLang('Petugas'),
							 'JUMLAH' => $base->getLang('Jumlah<br>Retur'),
							 'JMLREQ' => $base->getlang('Jumlah<br>permintaan'),
							 'PENGIRIM' => $base->getLang('Pengirim'),
							 'Supplier' => $base->getLang('Supplier'),
							 'PENERIMA' => $base->getLang('Supplier'),
							 'NO' => $base->getLang('no'),
							 'FUNGSI' => $base->getLang('Fungsi'),
							 'ONCLICK' => 'onClick="location.replace(\'?mod=farmasi_retur_supplier&cmd=farmasi_new_retur_supplier&mode=firstload&from='.$from.'&'.MYSID.'\')"',
							 'ONCLICKOR' => 'onClick="location.replace(\'?mod=farmasi_retur_supplier&cmd=farmasi_outstanding_retur_supplier&mode=firstload&from='.$from.'&'.MYSID.'\')"',
							 'PRINT' => $base->getLang('Print'),
                                         
        ));
        

            if ($tgl1 != '' && $tgl2 != '')
            {
              $addsql .= " AND DATE(a.trans_date) BETWEEN '$tgl1' AND '$tgl2'";
            }
            elseif ($tgl1 != '')
            {
              $addsql .= " AND DATE(a.trans_date) = '$tgl1'";
            }
            
            if ($pemesan != "")
            {
                $addsql .= " AND e.login_name LIKE '%$pemesan%'";
            }
            
            if ($brg != "")
            {
                $addsql .= " AND (lower(b.kode_brg) LIKE lower('%$brg%') OR lower(b.nama_brg) LIKE lower('%$brg%'))";
            }
						
            if ($coid != "")
            {
                $addsql .= " AND a.coid = ".$coid." ";
            }
        
    
        
                              
            $sql = "	SELECT a.kode_brg,a.gltid,a.reff_kode_gk,
								a.kode_satuan,a.reff_code,a.trans_date,
								b.nama_brg, 
								c.otoritas_d as pengirim, 
								d.otoritas_d as penerima,
								g.coid,g.nama_supp as supplier,
								a.other_code,
								a.other_text,
								e.login_name, f.reff_code as kode_spbgk,
								SUM(a.vol) as vol                            
						FROM gl_transdetail a
										LEFT JOIN mst_otoritas_d c	ON a.kode_gk = c.kode_otoritas_d
										LEFT JOIN mst_otoritas_d d	ON a.reff_kode_gk = d.kode_otoritas_d,
								mst_barang b,
								web_users e,
								gl_trans f,
								mst_supplier g
						WHERE a.vol<0
								AND a.gttid=52
								AND a.kode_brg=b.kode_brg
								AND a.modify_id=e.pid
								AND a.gltid = f.gltid						
								AND a.coid = g.coid
								--AND a.kode_gk = 1 
								AND a.reff_kode_gk = -2						
								{$addsql}
						GROUP BY a.kode_brg,a.gltid,
								a.kode_satuan,a.reff_code,a.trans_date,
								b.nama_brg, 
								pengirim, 
								penerima,g.nama_supp,f.reff_code,
								e.login_name, a.reff_kode_gk,a.other_code,
								a.other_text,g.coid
						ORDER BY a.trans_date DESC";
					
		//	$this->myprint_r($sql);
            
    		if(!empty($this->P))	$arr=$this->P;
    		else if(!empty($this->Q))	$arr=$this->Q;
    		foreach($arr as $k => $v){
    	      		if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
    	  	}  
    		$link .= $add_link;
    	 	global $QUERY_STRING;
    	 	$QUERY_STRING = $link; 
    		
    		$p = new TeraNavbar($base,'row');
    		$p->show_page_num=false;
				$maxnum = $base->kcfg['maxnum'];
            
			if ($this->get_var('xls') == 'yes')
			{
					 $rs = $base->dbquery($sql); //ngga ada paging
			}
			else
			{
					$rs = $p->Execute($sql,($maxnum),($maxnum));
			}
            
    		$l = "";
    		$links = $p->getlinks("all", "on");
    		for ($y = 0; $y < count($links); $y++)
    		{
    			$l .= $links[$y] . "&nbsp;&nbsp;";
    		}
    		$tpl->assign('PREVNEXT',$l);
    		if($rs->EOF)
    		{
    			$tpl->assign('row','<tr><td align="left" colspan="11">Tidak ada data</td></tr>');
    		} 
    		$no=1*$arr['row']*$maxnum;
    		$det=0;
    		$i = 0;
            $d = new dateparse;
			
			$tmp_gltid = '';
    		while(!$rs->EOF)
    		{
    			$fungsi="<a href='#'><img border='0' src='images/icns/edit.gif' onClick=\"confirm_fungtion('?mod=farmasi_add_penerimaan_obat_alkes&act=2&id=".$rs->fields['gltid']."','2');\"></a>";
    			$fungsi='';
    			$no++;
    			
                $det++;
                
    			if ($rs->fields['coaid_ap']!="")$coa_name=$base->dbGetOne(" select coaname from gl_coa a where coaid=".$rs->fields['coaid_ap']);
    			
                $del = "?mod=farmasi_retur_supplier&cmd=retur_supplier&delete=delete&gltid={$rs->fields['gltid']}&kodebrg=".($rs->fields['kode_brg'])."&kode_gk={$rs->fields['reff_kode_gk']}&brg={$brg}&tgl1={$tgl1}&tgl2={$tgl2}&pemesan={$pemesan}&".MYSID;
                $del = "<a id=\"del\" href='{$del}'>[delete]</a>";
                
                $print = "<a id=\"print\" href='#' onclick=\"viewprint('{$rs->fields['coid']}','{$rs->fields['trans_date']}','{$rs->fields['kode_brg']}','{$rs->fields['login_name']}');\">[print]</a>"; 
                
                $checkbox = '<input type="checkbox" class="'.$rs->fields['coid'].','.$rs->fields['kode_brg'].'" name="print" id="print'.$i.'">';
				
				
				if ($tmp_gltid != $rs->fields['gltid'] ) {
					$tanggal = $d->dbtstamp2string($rs->fields['trans_date']);
					$faktur = $rs->fields['other_code'];
					$penerima = $rs->fields['supplier'];
					$kode = $rs->fields['reff_code']."-RSEDELWEISS";
					$petugas = $rs->fields['login_name'];
					$print_trx = "<a id='print' href='' onclick='window.open(\"print.php?mod=farmasi_retur_supplier_no_menu&cmd=print_retur_tukar&gltid=".$rs->fields['gltid']."\",\"Window1\",\"menubar=no,,,toolbar=no\");'><img border='0' title='Remove item' src='images/print.gif'></a>";
				} else {
					$tanggal = '';
					$faktur = '';
					$penerima = '';
					$kode = '';
					$petugas = '';
					$print_trx = '';
					$del = '';
				}
				
				$tmp_gltid = $rs->fields['gltid'] ;
				
                $tpl->assignDynamic('row',array(
                    'VNO'   => $no,
                    'GLTID' => $rs->fields['gltid'],
                    'VKODE' => $kode,
                    'VSPBGK' => $rs->fields['kode_spbgk'],
                    'VPETUGAS' => $petugas,
    				'VTANGGAL'     => $tanggal,
                    'VSPB'     => $rs->fields['kode_brg']." :: ".$rs->fields['nama_brg'],
                    'VPENERIMA'   => $penerima,
                    'VPENGIRIM' => $rs->fields['pengirim'],
                    'VJUMLAH'  => trim($rs->fields['vol'], "-")."&nbsp;".$rs->fields['kode_satuan'],
                    'VJMLREQ' => $rs->fields['banyak'] ? $rs->fields['banyak']." ".$rs->fields['kode_satuan'] : "", 
                    'VFAKTUR' => $faktur,
                    'VBATCH' => $rs->fields['other_text'],
                    'VFUNGSI' => $del,
                    //'SID'  => MYSID,
                    'VCHECKBOX' => $checkbox,
                    'VPRINT_TRX' => $print_trx,
                    'I' => $i,
                  ));
          
    			$tpl->parseConcatDynamic('row');
    			$rs->movenext();
    			$i++;
    		}
        
        
       /* else
        {
            $tpl->assign('row','');
            $tpl->assign("PREVNEXT"," ");
        }
        */
         if ($this->get_var('xls') == 'yes')
        {
              $tpl->assign("PREVNEXT"," ");  
              $newtpl->assign("PREVNEXT"," ");  
              $newtpl->assign('ONE',$tpl,'template');
              $newtpl->parseConcat();
              $newtpl->assign('ONE','</body></html>');
              $newtpl->parseConcat();
              $newtpl->echoParsedPage();
              exit;
        }
        
		$tpl->assign('JUM',$det);
		$this->tpl = $tpl;
  }/*}}}*/

  function sub_retur_supplier(&$base,$submenu="")/*{{{*/
  {
    	//$base->db->debug = true;
		$tpl = $base->_get_tpl('farmasi_list_retur_supplier.html');
		$tpl->defineDynamicBlock('row');
		//$tpl2->defineDynamicBlock('row2');
		$cari = $this->get_var('search');
        $xls = $this->get_var('xls');
        $tgl1 		= $this->get_var('tgl1',date('d-m-Y'));
        $tgl2		= $this->get_var('tgl2',date('d-m-Y'));
        $pemesan    = str_replace("'","''",$this->get_var('pemesan'));
        $brg  		= str_replace("'","''",$this->get_var('brg'));
        $coid  		= $this->get_var('coid');
        				
        $tpl->assign("ALERTS","");
        
        if ($this->get_var('xls') == 'yes')
        {
          $tpl->defineDynamicBlock(array('row','xlshide'));
          $tpl->Assign('xlshide','');
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename=retur_tukar_ke_supplier.xls');
    
          $filename   = $base->kcfg['basedir']."/images/style.css";
          $fd     = fopen ($filename, "r");
          $css    = fread ($fd, filesize ($filename));
          fclose ($fd);
          $filename   = $base->kcfg['basedir']."assets/styles/reset.css";
          $fd     = fopen ($filename, "r");
          $css    .= fread ($fd, filesize ($filename));
          fclose ($fd);
          $filename   = $base->kcfg['basedir']."assets/styles/frame.css";
          $fd     = fopen ($filename, "r");
          $css    .= fread ($fd, filesize ($filename));
          fclose ($fd);
          $newtpl = $base->_get_tpl('one_var.html');
          $newtpl->assign('ONE'  , '<html><head><style>'.$css.'</style></head><body>');
          $newtpl->parseConcat();
        }
        else if ($this->get_var('delete') == 'delete')
        {
            $from_terima_retur = $this->get_var('from_terima');
            $gltid = $this->get_var('gltid');
            $kdbrg = $this->get_var('kodebrg');
            $gk = $this->get_var('kode_gk');
            //check dan cari kemungkinan minus hari per hari bila ada yg di hapus
            $sql = "SELECT trans_date, kode_gk,kode_brg,reff_date,kode_satuan,sum(vol) AS vol, MIN(reff_kode_gk) AS reff_kode_gk
              FROM gl_transdetail WHERE vol>0 and gltid=$gltid
              GROUP BY trans_date,kode_gk,kode_brg,reff_date,kode_satuan";
            $rs = $base->dbquery($sql);
            if ($rs->EOF)
            {
              die("<script language=\"javascript\">location.replace('?mod=farmasi_retur_supplier&cmd=terima_retur_supplier');</script>");
            }
            $inkdbrg = '';
            while (!$rs->EOF)
            {
              $inkdbrg .= "'". $rs->fields['kode_brg'] . "'," ;
              $rs->moveNext();
            }
            $rs->moveFirst();
            $inkdbrg = trim($inkdbrg,',');

            $sql = "SELECT get_minus_date('{$rs->fields['kode_brg']}','{$rs->fields['kode_satuan']}',{$rs->fields['kode_gk']},'{$rs->fields['reff_date']}',{$rs->fields['vol']},'{$rs->fields['trans_date']}', DATE(NOW()))";
            $cek = $base->dbGetOne($sql);
            if ($cek != '')
            {
                $ada = true;
            }

            if ($ada)
            {            
                $alert = "alert(' (".str_replace("'",'',$sql).") Transaksi tidak bisa dihapus.\\nKarena stok akan minus pada ".$cek."');";
                $tpl->assign("ALERTS",$alert);
            }
            else
            {
              $base->db->beginTrans();
              $base->kcfg['soft_error'] = true;
      				$ok = $base->dbQuery("SELECT reverse_journal_by_gltid($gltid)");
              if ($ok)
              {
                $rs->fields['reff_kode_gk'] = intval($rs->fields['reff_kode_gk']);
                $this->_lock_sql($base, $rs->fields['kode_gk']);
                $this->_lock_sql($base, intval($rs->fields['reff_kode_gk']));
                $sql = "SELECT refresh_inventory_daily(DATE('{$rs->fields['trans_date']}'), DATE(NOW()), {$rs->fields['kode_gk']}, ARRAY[{$inkdbrg}])";
                $ok = $base->dbquery($sql);
                if ($ok)
                {
                  $sql = "SELECT refresh_inventory_daily(DATE('{$rs->fields['trans_date']}'), DATE(NOW()), {$rs->fields['reff_kode_gk']}, ARRAY[{$inkdbrg}])";
                  $ok = $base->dbquery($sql);
                }
              }
              if ($ok)
              {
                if ($base->db->debug)
                {
                  $base->db->rollbackTrans();
                  die('DEBUG');
                }
                else
                {
                  $base->db->commitTrans();
                  //
                  if ($from_terima_retur != '')
                  {
                    die("<script language=\"javascript\">location.replace('?mod=farmasi_retur_supplier&cmd=terima_retur_supplier');</script>");
                  }
                }
              }
              else
              {
                $base->db->rollbackTrans();
                $alert = "alert('Transaksi tidak bisa dihapus.\\n".$base->db->errmsg."');";
                $tpl->assign("ALERTS",$alert);
              }
            }
        }
        else
        {
          $tpl->defineDynamicBlock(array('row'));
        }
        
        
        $title = "Retur Tukar Barang ke Supplier";
        
        $sql_supp = "SELECT  nama_supp, coid
                     FROM mst_supplier
										 ORDER BY nama_supp";
        $rs_supp = $base->dbquery($sql_supp);
        
        $tpl->assign("COMBOSUPP", $rs_supp->getMenu2('coid',$coid,true,false,0,"class='textbox' id='coid' ") );   
		
				$tpl->assign(array(
							 'VCAMP' =>$vcamp,
							 'VCPR' =>$vcpr,
							 'VMOD' => $vmod,
							 'VFROM' => $from,
							 'barang' => $base->getLang('Barang'),
							 'tanggal' => $base->getLang('Tanggal'),
							 'tgl1'   => $tgl1,
							 'tgl2'   => $tgl2,
							 'brg'    => $this->get_var("brg"),
							 'pemesan'=> $this->get_var("pemesan"),
							 'nama_user' => $base->getLang('Nama Petugas'),
							 'TITLE' => $base->getLang($title),
							 'ITEM' => $base->getLang('Nama barang'),
							 'TANGGAL' => $base->getLang('Tanggal Retur'),
							 'ITEM' => $base->getLang('Nama barang'),
							 'Faktur' => $base->getLang('Faktur'),
							 'KODE' => $base->getLang('Kode Retur'),
							 'PETUGAS' => $base->getLang('Petugas'),
							 'JUMLAH' => $base->getLang('Jumlah<br>Retur'),
							 'JMLREQ' => $base->getlang('Jumlah<br>permintaan'),
							 'PENGIRIM' => $base->getLang('Pengirim'),
							 'Supplier' => $base->getLang('Supplier'),
							 'PENERIMA' => $base->getLang('Supplier'),
							 'NO' => $base->getLang('no'),
							 'FUNGSI' => $base->getLang('Fungsi'),
							 'ONCLICK' => 'onClick="location.replace(\'?mod=farmasi_retur_supplier&cmd=farmasi_new_retur_supplier&mode=firstload&from='.$from.'&'.MYSID.'\')"',
							 'ONCLICKOR' => 'onClick="location.replace(\'?mod=farmasi_retur_supplier&cmd=farmasi_outstanding_retur_supplier&mode=firstload&from='.$from.'&'.MYSID.'\')"',
							 'PRINT' => $base->getLang('Print'),
                                         
        ));
        

            if ($tgl1 != '' && $tgl2 != '')
            {
              $addsql .= " AND DATE(a.trans_date) BETWEEN '$tgl1' AND '$tgl2'";
            }
            elseif ($tgl1 != '')
            {
              $addsql .= " AND DATE(a.trans_date) = '$tgl1'";
            }
            
            if ($pemesan != "")
            {
                $addsql .= " AND e.login_name LIKE '%$pemesan%'";
            }
            
            if ($brg != "")
            {
                $addsql .= " AND (lower(b.kode_brg) LIKE lower('%$brg%') OR lower(b.nama_brg) LIKE lower('%$brg%'))";
            }
						
            if ($coid != "")
            {
                $addsql .= " AND a.coid = ".$coid." ";
            }
        
    
        
                              
            $sql = "	SELECT a.kode_brg,a.gltid,a.reff_kode_gk,
								a.kode_satuan,a.reff_code,a.trans_date,
								b.nama_brg, 
								c.otoritas_d as pengirim, 
								d.otoritas_d as penerima,
								g.coid,g.nama_supp as supplier,
								a.other_code,
								a.other_text,
								e.login_name, f.reff_code as kode_spbgk,
								SUM(a.vol) as vol                            
						FROM gl_transdetail a
										LEFT JOIN mst_otoritas_d c	ON a.kode_gk = c.kode_otoritas_d
										LEFT JOIN mst_otoritas_d d	ON a.reff_kode_gk = d.kode_otoritas_d,
								mst_barang b,
								web_users e,
								gl_trans f,
								mst_supplier g
						WHERE a.vol<0
								AND a.gttid=52
								AND a.kode_brg=b.kode_brg
								AND a.modify_id=e.pid
								AND a.gltid = f.gltid						
								AND a.coid = g.coid
								--AND a.kode_gk = 1 
								AND a.reff_kode_gk = -2						
								{$addsql}
						GROUP BY a.kode_brg,a.gltid,
								a.kode_satuan,a.reff_code,a.trans_date,
								b.nama_brg, 
								pengirim, 
								penerima,g.nama_supp,f.reff_code,
								e.login_name, a.reff_kode_gk,a.other_code,
								a.other_text,g.coid
						ORDER BY a.trans_date DESC";
					
		//	$this->myprint_r($sql);
            
    		if(!empty($this->P))	$arr=$this->P;
    		else if(!empty($this->Q))	$arr=$this->Q;
    		foreach($arr as $k => $v){
    	      		if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
    	  	}  
    		$link .= $add_link;
    	 	global $QUERY_STRING;
    	 	$QUERY_STRING = $link; 
    		
    		$p = new TeraNavbar($base,'row');
    		$p->show_page_num=false;
				$maxnum = $base->kcfg['maxnum'];
            
			if ($this->get_var('xls') == 'yes')
			{
					 $rs = $base->dbquery($sql); //ngga ada paging
			}
			else
			{
					$rs = $p->Execute($sql,($maxnum),($maxnum));
			}
            
    		$l = "";
    		$links = $p->getlinks("all", "on");
    		for ($y = 0; $y < count($links); $y++)
    		{
    			$l .= $links[$y] . "&nbsp;&nbsp;";
    		}
    		$tpl->assign('PREVNEXT',$l);
    		if($rs->EOF)
    		{
    			$tpl->assign('row','<tr><td align="left" colspan="11">Tidak ada data</td></tr>');
    		} 
    		$no=1*$arr['row']*$maxnum;
    		$det=0;
    		$i = 0;
            $d = new dateparse;
			
			$tmp_gltid = '';
    		while(!$rs->EOF)
    		{
    			$fungsi="<a href='#'><img border='0' src='images/icns/edit.gif' onClick=\"confirm_fungtion('?mod=farmasi_add_penerimaan_obat_alkes&act=2&id=".$rs->fields['gltid']."','2');\"></a>";
    			$fungsi='';
    			$no++;
    			
                $det++;
                
    			if ($rs->fields['coaid_ap']!="")$coa_name=$base->dbGetOne(" select coaname from gl_coa a where coaid=".$rs->fields['coaid_ap']);
    			
                $del = "?mod=farmasi_retur_supplier&cmd=retur_supplier&delete=delete&gltid={$rs->fields['gltid']}&kodebrg=".($rs->fields['kode_brg'])."&kode_gk={$rs->fields['reff_kode_gk']}&brg={$brg}&tgl1={$tgl1}&tgl2={$tgl2}&pemesan={$pemesan}&".MYSID;
                $del = "<a id=\"del\" href='{$del}'>[delete]</a>";
                
                $print = "<a id=\"print\" href='#' onclick=\"viewprint('{$rs->fields['coid']}','{$rs->fields['trans_date']}','{$rs->fields['kode_brg']}','{$rs->fields['login_name']}');\">[print]</a>"; 
                
                $checkbox = '<input type="checkbox" class="'.$rs->fields['coid'].','.$rs->fields['kode_brg'].'" name="print" id="print'.$i.'">';
				
				
				if ($tmp_gltid != $rs->fields['gltid'] ) {
					$tanggal = $d->dbtstamp2string($rs->fields['trans_date']);
					$faktur = $rs->fields['other_code'];
					$penerima = $rs->fields['supplier'];
					$kode = $rs->fields['reff_code']."-RSEDELWEISS";
					$petugas = $rs->fields['login_name'];
					$print_trx = "<a id='print' href='' onclick='window.open(\"print.php?mod=farmasi_retur_supplier_no_menu&cmd=print_retur_tukar&gltid=".$rs->fields['gltid']."\",\"Window1\",\"menubar=no,,,toolbar=no\");'><img border='0' title='Remove item' src='images/print.gif'></a>";
				} else {
					$tanggal = '';
					$faktur = '';
					$penerima = '';
					$kode = '';
					$petugas = '';
					$print_trx = '';
					$del = '';
				}
				
				$tmp_gltid = $rs->fields['gltid'] ;
				
                $tpl->assignDynamic('row',array(
                    'VNO'   => $no,
                    'GLTID' => $rs->fields['gltid'],
                    'VKODE' => $kode,
                    'VSPBGK' => $rs->fields['kode_spbgk'],
                    'VPETUGAS' => $petugas,
    				'VTANGGAL'     => $tanggal,
                    'VSPB'     => $rs->fields['kode_brg']." :: ".$rs->fields['nama_brg'],
                    'VPENERIMA'   => $penerima,
                    'VPENGIRIM' => $rs->fields['pengirim'],
                    'VJUMLAH'  => trim($rs->fields['vol'], "-")."&nbsp;".$rs->fields['kode_satuan'],
                    'VJMLREQ' => $rs->fields['banyak'] ? $rs->fields['banyak']." ".$rs->fields['kode_satuan'] : "", 
                    'VFAKTUR' => $faktur,
                    'VBATCH' => $rs->fields['other_text'],
                    'VFUNGSI' => $del,
                    //'SID'  => MYSID,
                    'VCHECKBOX' => $checkbox,
                    'VPRINT_TRX' => $print_trx,
                    'I' => $i,
                  ));
          
    			$tpl->parseConcatDynamic('row');
    			$rs->movenext();
    			$i++;
    		}
        
        
       /* else
        {
            $tpl->assign('row','');
            $tpl->assign("PREVNEXT"," ");
        }
        */
         if ($this->get_var('xls') == 'yes')
        {
              $tpl->assign("PREVNEXT"," ");  
              $newtpl->assign("PREVNEXT"," ");  
              $newtpl->assign('ONE',$tpl,'template');
              $newtpl->parseConcat();
              $newtpl->assign('ONE','</body></html>');
              $newtpl->parseConcat();
              $newtpl->echoParsedPage();
              exit;
        }
        
		$tpl->assign('JUM',$det);
		$this->tpl = $tpl;
  }/*}}}*/


  function sub_print_retur($base)/*{{{*/
  {
	$tpl = $base->_get_tpl('print_retur.html');
    $tpl->defineDynamicBlock('row');
    		//$base->db->debug = true;
		
		$tgl 		= $this->get_var('tgl',date('d-m-Y'));        
        $pemesan    = $this->get_var('pemesan');
        $kode_brg  		= $this->get_var('kode_brg');
        $coid  		= $this->get_var('coid');
		
		
		$tpl->assign(array(
            'RETUR SUPPLIER'	=> $base->getLang('Retur Tukar Barang ke Supplier'),            
            'Nama Supplier'     => $base->getLang('Nama Supplier'),
            'Tgl Pengiriman'    => $base->getLang('Tgl Pengiriman'),
            'Alamat'            => $base->getLang('Alamat'),
            'Keterangan'        => $base->getLang('Keterangan'),
            'NAMA ITEM'         => $base->getLang('NAMA BARANG'),
            'TANGGAL'	        => $base->getLang('TANGGAL'),
            'JML'	        => $base->getLang('JUMLAH'),
            'KODE'            => $base->getLang('KODE RETUR'),
            'PETUGAS'             => $base->getLang('PETUGAS'),            
            'DOT'              => $base->getLang('.....................................................'),
            'KOTA'              => $base->dbGetOne("SELECT data FROM configs WHERE confname='city'"),
            'TANGGAL_LENGKAP'   => date('d F Y'),
            'No Telp' => $base->getLang('No. Telp'),
            'SUBTOTAL' => $base->getLang('SUB TOTAL'),
		));
		
		
		//info supplier
		$sql = "SELECT * FROM mst_supplier WHERE coid=$coid";
		$rs = $base->dbquery($sql);
		
		$tpl->assign(array(
			'VNAMA_SUPP' => $rs->fields['nama_supp'],
			'VALAMAT' => $rs->fields['alamat_supp'],
			'VNO_TELP' => $rs->fields['tlp'],
			'VKETERANGAN' => $rs->fields['ket'],			
		));
		
		if ($tgl1 != '' && $tgl2 != '')
        {
			$addsql .= " AND DATE(a.trans_date) BETWEEN '$tgl1' AND '$tgl2'";
        }
        elseif ($tgl1 != '')
        {
            $addsql .= " AND DATE(a.trans_date) = '$tgl1'";
        }
            
        if ($pemesan != "")
        {
            //$addsql .= " AND e.login_name LIKE '%$pemesan%'";
        }
            
        if ($kode_brg != "")
        {
            $kode = explode(",",$kode_brg);			
			$brg = '';
			for($i=0;$i<count($kode)-1;$i++)
			{
				$brg .= "'".$kode[$i]."',";
			}
			$brg .= "''";
			
            $addsql .= " AND b.kode_brg IN ($brg)";
        }
						
        if ($coid != "")
        {
            $addsql .= " AND a.coid = ".$coid." ";
        }
				
		$sql = "SELECT a.kode_brg,a.gltid,a.reff_kode_gk,
                            a.kode_satuan,a.reff_code,a.trans_date,
                            b.nama_brg, 
                           c.otoritas_d as pengirim, 
                            d.otoritas_d as penerima,
							g.nama_supp as supplier,
                            e.login_name, f.reff_code as kode_spbgk,
                            SUM(a.vol) as vol,SUM(a.vol*a.credit) as subtotal
                    FROM gl_transdetail a
                        LEFT JOIN mst_otoritas_d c	ON a.kode_gk = c.kode_otoritas_d
                         LEFT JOIN mst_otoritas_d d	ON a.reff_kode_gk = d.kode_otoritas_d,
                         mst_barang b,
                         web_users e,
												 gl_trans f,
												 mst_supplier g
                    WHERE a.vol<0
                        AND a.gttid=52
                        AND a.kode_brg=b.kode_brg
                        AND a.modify_id=e.pid
												AND a.gltid = f.gltid						
												AND a.coid = g.coid
												AND a.kode_gk = 1 
												AND a.reff_kode_gk = -2						
                        {$addsql}
                    GROUP BY a.kode_brg,a.gltid,
                            a.kode_satuan,a.reff_code,a.trans_date,
                            b.nama_brg, 
                           pengirim, 
                            penerima,g.nama_supp,f.reff_code,
                            e.login_name, a.reff_kode_gk
                    ORDER BY a.trans_date DESC";

			$rs = $base->dbquery($sql);
			
			if($rs->EOF)
			{
				$tpl->assign('row','');				
			}

    		$det=0;
    		$total = 0;
            $d = new dateparse;
    		while(!$rs->EOF)
    		{
    			$no++;    			
                $det++;
                $total += $rs->fields['subtotal'];
                
    			if ($rs->fields['coaid_ap']!="")$coa_name=$base->dbGetOne(" select coaname from gl_coa a where coaid=".$rs->fields['coaid_ap']);
    			                
                $tpl->assignDynamic('row',array(
                    'VNO'   => $no,
                    'VKODE' => $rs->fields['reff_code'],
                    'VSPBGK' => $rs->fields['kode_spbgk'],
                    'VPETUGAS' => $rs->fields['login_name'],
    				'VTGL'     => $d->dbtstamp2string($rs->fields['trans_date']),
                    'VNAMA_ITEM'     => $rs->fields['nama_brg'],
                    'VPENERIMA'   => $rs->fields['supplier'],
                    'VPENGIRIM' => $rs->fields['pengirim'],
                    'VJUMLAH'  => trim($rs->fields['vol'], "-")."&nbsp;".$rs->fields['kode_satuan'],
                    'VJMLREQ' => $rs->fields['banyak'] ? $rs->fields['banyak']." ".$rs->fields['kode_satuan'] : "",                                        
                    'VSUBTOTAL' => $this->format_money($base,trim($rs->fields['subtotal'],"-"),2,'.',''),
                  ));
          
    			$tpl->parseConcatDynamic('row');
    			$rs->movenext();
    		}
    		
    		$tpl->assign(array(
				'VTOTAL'       => number_format(trim($total,"-"),2,'.',''),
				'VPPN'         => number_format($ppn,2,'.',''),
				'VGRAND_TOTAL' => number_format(trim($total,"-")+$ppn,2,'.','')
			));

    $this->tpl = $tpl;
  }/*}}}*/
	
  function sub_farmasi_new_retur_supplier($base) /*{{{*/
	{
	    $tpl = $base->_get_tpl('farmasi_new_retur_supplier.html');
    	$tpl->defineDynamicBlock('row');
        
        
        $mode = $this->get_var("mode");
        $num = $this->get_var("num");
				
        $coid = $this->get_var("coid");
				
        $tgl1 = $this->get_var('tgl1',date('d-m-Y'));
        $ket = $this->get_var("keterangan");
        $jml_kirim = $this->get_var("jml_kirim");
        $kode_gk_asal = $this->get_var('kode_gk_asal','1');
        $kode_brg = $this->get_var("kode_brg");
        $gltdid = $this->get_var("gltdid");
        
        $title = "Tambah Retur Tukar Barang ke Supplier";
			
				$from = $this->get_var('from');
				
				$vmod = 'farmasi_retur_supplier';		
				$disp = '';		
				
        if ($_SESSION['userdata']->is_admin)
        {
            $tpl->assign("READONLY", "readonly");
            $tpl->assign("DATEPICK" , "<img src=\"images/date_picker.gif\" width=\"16\"  align=\"top\" onclick=\"return showCalendar('tgl1', 'dd-mm-y')\" />");
        }
        else
        {
            $tpl->assign("READONLY", "");
            $tpl->assign("DATEPICK" , "");
        }
        
        $rs_gudang = $base->dbQuery("SELECT otoritas_d, kode_otoritas_d FROM mst_otoritas_d WHERE kode_otoritas=1");
        
        $tpl->assign(array(
							'SID'=>MYSID,
						 'VFROM'   => $from,
						 'VMOD'   => $vmod,
						 'VNONE'   => $disp,
							'TITLE' =>$base->getLang($title),
							'TGL' => $base->getLang('Tanggal'),
						 'LISTBRG' => $base->getLang("List Obat/Alkes"),
						 'KET' => $base->getLang("keterangan"),
						 'KODE_ITEM' => $base->getLang("kode item"),
						 'NAMA_ITEM' => $base->getLang("nama item"),
						 'NO SJ/Faktur' => $base->getLang("No.SJ/Faktur"),
						 'BATCH' => $base->getLang("Batch"),
						 'JUMLAHSEND' => $base->getLang("Jumlah Retur"),
						 'HARGA' => $base->getLang("Harga"),
						 'SATUAN' => $base->getLang("satuan"),
						 'Terima' =>  $base->getLang("Terima"),
						 'tgl1'   => $tgl1,
						 'tgl2'   => $tgl2,
						 'brg'    => $brg,
						 'SUPPLIER' => 'Supplier',
						 'VKET' => $ket,
						 'INSERT' => $base->getLang("insert data"),
						 'SAVE' => $base->getLang("SIMPAN DATA"),
						 'OPTION'=> "<option value=\"".$kode_spbgk."\" selected>".$kode_spbgk."</option>",
						 'ONCLICK' => "onclick=\"NewWindow('?mod=farmasi_list_transfer_gudang&cmd=popup_select_gudang&kel_brg=".$kel_brg."&kode_gk=".$kode_gk."&kode_brg=".$rs->fields['kode_brg']."&from=".$from."&".MYSID."','detail_stok','600','600','yes');\"",
						 'ONCLICKADD' => "onclick=\"popUpAddBrg();\"",
                         'VGUDANG_UTAMA' => $rs_gudang->getMenu2('kode_gk_asal',$kode_gk_asal,false,false,0,"class='textbox' id='kode_gk_asal' onchange='window.location.replace(\"?mod=farmasi_retur_supplier&cmd=farmasi_new_retur_supplier&mode=firstload&kode_gk_asal=\"+this.value+\"&coid=\"+document.getElementById(\"coid\").value+\"&".MYSID."\")' "),
        ));
                       
        $sql_supp = "SELECT nama_supp, coid FROM mst_supplier ORDER BY nama_supp";
        $rs_supp = $base->dbquery($sql_supp);
        
        $tpl->assign("COMBOSUPP", $rs_supp->getMenu2('coid',$coid,true,false,0,"class='textbox' id='coid' onchange='window.location.replace(\"?mod=farmasi_retur_supplier&cmd=farmasi_new_retur_supplier&mode=firstload&coid=\"+this.value+\"&kode_gk_asal=\"+document.getElementById(\"kode_gk_asal\").value+\"&".MYSID."\")' ") );        
        
        if ($mode=="remove")
        {
            if (is_array($_SESSION['input_brg']))
            {
          	     $_SESSION['input_brg'][$num] = '';
          		 unset($_SESSION['input_brg'][$num]);
      		}
        }
        
        if ($mode=="firstload")
        {
            $_SESSION['input_brg'] = '';
     		unset($_SESSION['input_brg']);
        }
        
        if ($mode=="update")
        {
            if (is_array($_SESSION['input_brg']))
            {
                 $_SESSION['input_brg'][$num]['jumlah_kirim'] = (int)$jml_kirim;
                 $kdbrg = $_SESSION['input_brg'][$num]['kode_brg'];
                 $kdsatuan = $_SESSION['input_brg'][$num]['kode_satuan'];
                 
                 /*$sql_ex = "SELECT get_avg_value('".$kdbrg."','".$kdsatuan."') as rata";
                 $rs_ex = $base->dbquery($sql_ex);
                 
                 $_SESSION['input_brg'][$num]['harga_rata2'] = $rs_ex->fields["rata"];*/
                 $rata2 = $_SESSION['input_brg'][$num]['harga_rata2'];
                 
                 $jml_kirim = $_SESSION['input_brg'][$num]['jumlah_kirim'];
                 $_SESSION['input_brg'][$num]['subtotal'] = $rata2 * $jml_kirim ;   
            }
        }
        
        if ($mode=="additem")
        {
            $kode_exist = false;
            
            $sql_additem = "SELECT a.* 
                            FROM mst_barang a
                            WHERE a.kode_brg='{$kode_brg}'";
                            
            $rs_additem = $base->dbquery($sql_additem);
                        
			if (count($_SESSION["input_brg"])==0)
			{
                $count = 1;
			}
			else
			{
                $count = count($_SESSION["input_brg"]) + 1;
			}
			
			$exist = true;
			
			while ($exist)
			{
				if ($_SESSION['input_brg'][$count])
				{
				    $count++;
				}
				else
				{
				    $exist = false;
				}
			}
			
            if (is_array($_SESSION['input_brg']))
            {
                $ada = false;
                foreach($_SESSION['input_brg'] as $key => $v)
                {
                    if($v['gltdid']==$this->get_var("gltdid"))
                    {
                        $ada  =true;
                        break;
                    }
                }
            }
            
            if(!$ada)
            {
				$_SESSION['input_brg'][$count]['jumlah_kirim'] = 0;
				$_SESSION['input_brg'][$count]['kode_brg'] = $rs_additem->fields["kode_brg"];
				$_SESSION['input_brg'][$count]['kode_satuan'] = $rs_additem->fields["kode_satuan"];
				$_SESSION['input_brg'][$count]['nama_brg'] = $rs_additem->fields["nama_brg"];
				$_SESSION['input_brg'][$count]['banyak'] = 0;
				$_SESSION['input_brg'][$count]['jumlah_kirim'] = 0;
				$_SESSION['input_brg'][$count]['kode_spbgk'] = "" ;
                $_SESSION['input_brg'][$count]['gltdid'] = $this->get_var("gltdid");
                $_SESSION['input_brg'][$count]['volretur'] = $this->get_var("volretur");
				$_SESSION['input_brg'][$count]['stok_brg'] = $this->get_var("stok");
				$_SESSION['input_brg'][$count]['faktur'] = $this->get_var("faktur");
				$_SESSION['input_brg'][$count]['batch'] = $this->get_var("batch");
				$_SESSION['input_brg'][$count]['harga'] = $this->get_var("harga");
				
				$sql_ex = "SELECT get_avg_value_new('".$rs_additem->fields["kode_brg"]."','".$rs_additem->fields["kode_satuan"]."') as rata";
				$rs_ex = $base->dbquery($sql_ex);
								 
				$_SESSION['input_brg'][$count]['harga_rata2'] = $rs_ex->fields["rata"] ? $rs_ex->fields["rata"] : 0;
								 
				$jml_kirim = $_SESSION['input_brg'][$i]['jumlah_kirim'];
				$_SESSION['input_brg'][$count]['subtotal'] = $rs_ex->fields["harga"] * $jml_kirim;
            }
        }
        
	    $i = 0;					
								
        if ((is_array($_SESSION["input_brg"]) && (count($_SESSION["input_brg"]) > 0)))
        {
			if (is_array($_SESSION["input_brg"]))
			{
				foreach ($_SESSION['input_brg'] as $key=>$val)
				{
					if ($val['stok_brg']<=0)
					{
					   $stokstyle = " style=\"background-color:rgb(255,150,150)\" ";
					}
					else
					{
					   $stokstyle = "";
					}
					
					$i++;
					$tpl->assignDynamic('row',array(
									"VNORM" => $i,
									"VNUM" => $key,
									"VITEM" => $val["nama_brg"],
									"VTERIMA" => $val["stok_brg"],
									"VFAKTUR" => $val["faktur"],
									"VBATCH" => $val["batch"],
									"VKODEASLI" => $val["kode_brg"],
									"VJUMLAHREQ" =>  $val["banyak"],
									"VSAT" =>  $val["kode_satuan"],
									"VJUMLAHSEND" => (int)$val["jumlah_kirim"],
                  "VHARGA" => $val['harga'],
									"VHARGA2" => $this->format_money($base, $val['harga'], false, 2),
									"VRATA2" => $val['harga_rata2'],
									"VSTOKSTYLE" => $stokstyle,
                                    "VGLTDID" => $val['gltdid'],
                                    "VVOLRETUR" => $val['volretur']
						));
					$tpl->parseConcatDynamic('row'); 
							
				}
                $tpl->assign('VJML_ROW',$i);
			}
        }
        else
        {
            $tpl->assign('row'," ");
        }              
        
        $tpl->assign(array('MAXROW'=> $i));
				
        $this->tpl = $tpl;
    } /*}}}*/
		
	
	function sub_popup_select_barang($base) /*{{{*/
	{
	    //$base->db->debug = true;
	    $tpl = $base->_get_tpl('popup_select_barang_retur.html');
    	$tpl->defineDynamicBlock('row'); 
        
        $cari = $this->get_var("keyw");
        $no_faktur = $this->get_var("no_faktur");
        $no_batch = $this->get_var("no_batch");
		$from = $this->get_var('from');
        
        $kode_gk = $this->get_var("kode_gk");
        $coid = $this->get_var("coid");
        				
				$tpl->assign(array(
						'Nama Item' => $base->getLang('Nama Item'),
						'No Surat Jalan / Faktur' => $base->getLang('No Surat Jalan / Faktur'),
						'No SJ / Faktur' => $base->getLang('No SJ / Faktur'),
						'No Batch' => $base->getLang('No Batch'),
						'Terima' => $base->getLang('Terima'),
						'Satuan' => $base->getLang('Satuan'),
						'Cari' => $base->getLang('Cari'),
						'coid' => $coid,
						'VKODEGK' => $kode_gk,
                        'VFROM'    => $from  
				));
         											        
        if ($cari != "")
        {
            $addsql = " AND (b.kode_brg||b.nama_brg) ILIKE '%{$cari}%'";
        }
        else
        {
            $addsql = " AND 1=1";
        } 
        
				if($no_faktur != '')
				{
					$sql_cari = " AND lower(a.other_code) LIKE lower('%".$no_faktur."%') ";
				}
				
				if($no_batch != '')
				{
					$sql_cari .= " AND lower(a.other_text) LIKE lower('%".$no_batch."%') ";
				}
				
        if ($cari != "" or $no_faktur != '' or $no_batch != '')
        {
            $gttid = ($from=='retur_tukar')?52:56;    
            //sfii tambah a.reff_code AS kode_penerimaan
            $sql_getstok = "SELECT a.*,b.nama_brg,b.kode_satuan,b.kel_brg,b.min_stok
                                FROM   (SELECT a.reff_code AS kode_penerimaan, a.other_code as no_faktur, a.other_text as no_batch, a.kode_brg,a.kode_gk,
													 (a.debet / (a.vol*get_isikecil(a.kode_brg,a.kode_satuan))) as harga_satuan,
													 a.vol*b.isikecil AS akhir, a.gltdid, ABS(COALESCE(c.vol_retur,0)) AS vol_retur,x.reff_name as kode_po
										FROM gl_transdetail a
                                        INNER JOIN barang_satuan b ON(a.kode_brg=b.kode_brg AND a.kode_satuan=b.kode_satuan)
                                        LEFT JOIN 
                                              (SELECT SUM(vol) as vol_retur, kode_brg, subid FROM gl_transdetail 
                                               WHERE kode_brg NOTNULL AND kode_satuan NOTNULL AND kode_gk NOTNULL AND 
                                               		 reff_date NOTNULL AND vol NOTNULL AND gttid IN(52,56)
                                               GROUP BY kode_brg, subid
                                              ) c ON(a.gltdid=c.subid AND a.kode_brg=c.kode_brg)
                                              JOIN gl_trans x ON (a.gltid = x.gltid)
										WHERE a.gttid IS NOT NULL AND a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL 
													AND a.reff_date IS NOT NULL 
													AND a.kode_satuan IS NOT NULL
													AND a.other_code IS NOT NULL
													AND a.gttid = 5
													AND a.kode_gk='".$kode_gk."' 
													and a.coid = ".$coid."
													".$sql_cari."
                                        ) a, mst_barang b
							WHERE a.kode_brg=b.kode_brg ".$addsql."
							ORDER BY b.nama_brg";
                                  
						//echo '<pre>'.$sql_getstok.'</pre>';
    		
            $p = new TeraNavbar($base);
            $p->show_page_num=false;
            $rs = $p->Execute($sql_getstok,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
            $l= "";
            $links = $p->getlinks("all","on");
        
            if(!$rs->EOF)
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
            
            $d = new dateparse;
            $no = 1;
            while (!$rs->EOF)
            {

                $get_gltid_app = $base->dbGetone("SELECT gltid FROM gl_transdetail WHERE other_reff_code = '".$rs->fields['kode_po']."' AND gttid=6 ");
                if($get_gltid_app != '')
                {
                  $ambil_faktur_app = $base->dbGetone("SELECT other_text FROM gl_trans WHERE gltid = ".$get_gltid_app);
                }
                else
                {
                  $ambil_faktur_app = "";
                }

                $tpl->assignDynamic('row',array(
                                            "VKODE" => $rs->fields["kode_brg"],
                                            "VNAMA" => $rs->fields["nama_brg"],
                                            "VFAKTUR" => $rs->fields["no_faktur"],
                                            "VBATCH" => $rs->fields["no_batch"],
                                            "VSAT" => $rs->fields["kode_satuan"],
                                            "VSTOK" => $rs->fields["akhir"],
                                            "VHARGA" => $rs->fields["harga_satuan"],
                                            "VGLTDID" => $rs->fields["gltdid"],
                                            'VRETUR'    => $rs->fields['vol_retur'],
                                            'FAKTUR_APP'=> $ambil_faktur_app,
                                            //sfii
                                            'VKODE_PENERIMAAN' => $rs->fields['kode_penerimaan']
                ));
                
                $tpl->parseConcatDynamic('row');
                $no++;
                $rs->movenext();
            }
        
        }
        else
        {
            $tpl->assign('row','');
            $tpl->assign('PREVNEXT','');
        }
     
        $this->tpl = $tpl;
    } /*}}}*/
		
  function sub_retur_tukar_act_newdata_old($base) /*{{{*/
	{
      	loadclass('dateparse');
		#$base->db->debug = true;						
		$vmod = 'farmasi_retur_supplier';
        
        $kode_gk = $this->get_var("kode_gk");
        $kode_gk_asal = $this->get_var("kode_gk_asal");
				
        $kode_spbgk = $this->get_var("kode_spbgk");
        $tgl1 = $this->get_var('tgl1',date('01-m-Y'));
        if (dateparse::iddate2unixtime($tgl1) == dateparse::iddate2unixtime(date('d-m-Y')))
        {
          $tgl1 = date('Y-m-d H:i:s');
        }
        $ket = $this->get_var("keterangan");
				
        $sendnum = $this->get_var("sendnum");
        $faktur = $this->get_var("faktur");
        $batch = $this->get_var("batch");
        $ket = $this->get_var("keterangan");
        
				//untuk retur tukar barang ke supplier pasti dari gudang (1) ke supplier (-2) 
				
        $gk = $base->dbgetOne("SELECT otoritas_d as gk 
                                FROM mst_otoritas_d  
                                WHERE kode_otoritas_d=2");
        $gk_asal = $base->dbgetOne("SELECT otoritas_d as gk 
                                FROM mst_otoritas_d  
                                WHERE kode_otoritas_d=1");
        
        if (is_array($_SESSION['input_brg']))
        {
				
            $base->db->beginTrans();
            
//            $base->dbquery($this->lock_sql);
		$this->_lock_sql($base,$kode_gk_asal);
     
            $record['gttid'] = 52;
            $record['description'] = "GTRN FROM {$gk_asal} TO {$gk}";
            $record['modify_id'] = $_SESSION['userdata']->pid;
            $record['create_id'] = $_SESSION['userdata']->pid;
            $record['trans_date'] = $tgl1;
            $record['gcid'] = 1;
            $record['is_posted'] = "false";
            $record['kode_gk'] = $kode_gk_asal;
            $record["coid"] = $this->get_var('coid');
			$record["recurring_note"] = $ket;
            $record['reff_code'] = "GTRN0001";               // dibuatnya di triger         
            
            $sql = "SELECT * FROM gl_trans WHERE gltid=-999";
            $rs = $base->dbquery($sql);
            $sql = $base->db->getInsertSQL($rs,$record);
            
            $ok = $base->dbquery($sql);
            
            $gltid = $base->dbGetOne("select currval('gl_trans_gltid_seq') as kode");
            
            foreach($_SESSION['input_brg'] as $key=>$val)
            {
                $inkdbrg .= "'".$val["kode_brg"]."',";
            }
            
            $inkdbrg = trim($inkdbrg, ",");

            $sql_stok = "SELECT a.kode_brg,c.coa_inv,c.kode_satuan,
															 (CASE WHEN a.vol<0 THEN a.reff_id ELSE a.gltdid END) AS stock_id , a.reff_date,
															 SUM(a.vol*b.isikecil) AS volume_sisa
                         FROM barang_satuan b, 
                              gl_transdetail a 
                                LEFT JOIN (SELECT a.coa_inv,b.kode_brg,b.kode_satuan 
                                        FROM mst_kel_brg a, mst_barang b
                                        WHERE b.kel_brg=a.kel_brg 
                       					) c ON (a.kode_brg=c.kode_brg)                
                         WHERE 
                            a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL 
                            AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL
                            AND a.kode_brg=b.kode_brg AND a.kode_satuan=b.kode_satuan
                            AND a.kode_brg IN (".$inkdbrg.") AND kode_gk={$kode_gk_asal} 
                         GROUP BY a.kode_brg,(CASE WHEN a.vol<0 THEN a.reff_id ELSE a.gltdid END),
                             a.reff_date,c.coa_inv,c.kode_satuan
                         			HAVING SUM(a.vol*b.isikecil)>0
                         ORDER BY a.kode_brg, a.reff_date";  	
			//die($sql_stok);
            $rs_stok = $base->dbquery($sql_stok);
            
            $arr_stok = array();
            while (!$rs_stok->EOF)
            {
                if ($tmp_kdbrd != $rs_stok->fields["kode_brg"])
                {
                    $tmp_kdbrd = $rs_stok->fields["kode_brg"];
                    $tmp_stok = 0;
                }
                
                $tmp_stok += $rs_stok->fields["volume_sisa"];
                
                $arr_stok[$tmp_kdbrd][] = array("reff_date"=>$rs_stok->fields["reff_date"],
												"vol"=>$rs_stok->fields["volume_sisa"],
												"stock_id"=>$rs_stok->fields["stock_id"],
												"coa_inv"=>$rs_stok->fields["coa_inv"],
												"kode_satuan"=>$rs_stok->fields["kode_satuan"],
												"stok"=>$tmp_stok    
                );
                
                $rs_stok->MoveNext();
            }
            
            //print_r($arr_stok);
            
            foreach($_SESSION['input_brg'] as $key=>$val)
            {
                if (!$ok) 
                {
                    break;
                }                                
                
                $val["jumlah_kirim"] = $sendnum[$key];
                
                $val["jumlah_kirim"] = $base->dbgetOne("SELECT ({$val['jumlah_kirim']} * get_isikecil('{$val['kode_brg']}','{$val['kode_satuan']}')) as jml ");
								
                $val["kode_satuan"] = $arr_stok[$val["kode_brg"]][0]["kode_satuan"];
                
                $rec["subid"] = $val["gltdid"];//Simpan gltdid penerimaan, biar bisa trace penerimaannya sudah ada retur sebelumnya atau tidak brooo
												
                $stok = 0;   
                $stok = $arr_stok[$val["kode_brg"]][count($arr_stok[$val["kode_brg"]])-1]["stok"];
																
                if ($val["jumlah_kirim"] > $stok)
                {
                    $ok=false;
                    $base->db->rollbackTrans();
					echo "<script>alert('Stok ".$val["nama_brg"]." tidak mencukupi. Stok yang tersisa = ".(($stok=='') ? 0 : '' )." ".$val["kode_satuan"]."');</script>";
                    return $this->sub_farmasi_new_retur_supplier($base);
                }
																
                $coaid = $arr_stok[$val["kode_brg"]][0]["coa_inv"];         
                
                //1 = dari pengirim bray!!!!! 2 = dari penerima bray!!!!!
                for ($stat = 1; $stat <=2; $stat++)
                {                    
                    unset($jumlah_kirim);
                    $jumlah_kirim = $val["jumlah_kirim"];
                    
                    $rec["gltid"] = $gltid;
                    //$base->dbGetOne("select nextval('spb_gudang_kecil_d_kode_po_d_seq') as kode");
                    $rec["gttid"] = 52;
                    
                    $rec["coaid"] = $coaid ? $coaid : 0;
                                                            
                    $rec["kode_satuan"] = $val["kode_satuan"];
                        
                    $rec["detailnote"] ="GTRN BRG#{$val["kode_brg"]} {$ket}";
                    $rec["modify_id"] = $_SESSION['userdata']->pid;
                    $rec["create_id"] = $_SESSION['userdata']->pid;
                    $rec["trans_date"] = $tgl1;
                    $rec["gcid"] = 1;
                    $rec["kode_brg"] = $val["kode_brg"];
                                            
                    $rec["reff_code"] = $record['reff_code'];
                    $rec["coid"] = $this->get_var('coid');						
					$rec["other_code"] = $faktur[$key];
				    
                    $rec["other_reff_code"] = $val["kode_spbgk"] ? $val["kode_spbgk"] : 0;
										
                    foreach ($arr_stok[$val["kode_brg"]] as $key2=>$val2)
                    {
                        if (!$ok) 
                        {
                            $this->page_msg = str_replace("\n","",addslashes("Error: ".$base->db->errorMsg()." $sql"));
                            $base->db->rollbackTrans();
                            return $this->sub_farmasi_new_retur_supplier($base);
                            
                            break;
                        }
                        
                        if ($jumlah_kirim <= 0)
                        {
                            break;
                        }
                    
                        $temp = $jumlah_kirim;
                        $jumlah_kirim = $jumlah_kirim - $val2["vol"];
                        
                        if ($jumlah_kirim<=0)
                        {
                            $kirim = $temp;
                        }           
                        else
                        {
                            $kirim = $val2["vol"];
                        }                                                         
                        
                        $val["subtotal"] = $val["harga"] * $kirim;
                        $rec["reff_date"] = $val2["reff_date"];
                        
                        if ($stat==1)
                        {
                            $rec["vol"] = -($kirim);
                            $rec["credit"] = $val["subtotal"];
                            $rec["credit_curr"] = $val["subtotal"];
                            $rec["kode_gk"] = $kode_gk_asal;
                            $rec["reff_kode_gk"] = $kode_gk;
                            $rec["reff_id"] = $val2["stock_id"];
                        }
                        else if($stat==2)
                        {
                            $rec["vol"] = ($kirim);
                            $rec["debet"] = $val["subtotal"];
                            $rec["debet_curr"] = $val["subtotal"];
                            $rec["reff_kode_gk"] = $kode_gk_asal;
                            $rec["kode_gk"] = $kode_gk;
                            $rec["reff_id"] = $val2["stock_id"];
                        }                       
                        
                        $sql = "SELECT * FROM gl_transdetail WHERE gltdid=-999";
                        $rs = $base->dbquery($sql);
                        $sql = $base->db->getInsertSQL($rs,$rec);
                        $ok = $base->dbquery($sql);                                                   
                    }                    
                    
                    $rec="";
                    unset($rec);                                                        
                }
			
            }	
            
            $sql_posted = "UPDATE gl_trans SET is_posted = 't' WHERE gltid = ".$gltid;
            if($ok) $ok = $base->dbquery($sql_posted);
		
			if($base->db->debug == true)
			{
                $base->db->rollbackTrans();
				die('DEBUG : TEST');
			}
						
            if ($ok)
            {
                
                $base->db->commitTrans();
									
                $tpl = $base->getMessagePage($base->getLang('Pemesanan Sudah Diproses. Please Wait...'));
                $_SESSION['input_brg'] = '';
                unset($_SESSION['input_brg']);
                return $this->sub_retur_supplier($base);
            }
            else
            {
                $this->page_msg = str_replace("\n","",addslashes("Error: ".$base->db->errorMsg()." $sql"));
                $base->db->rollbackTrans();
                return $this->sub_farmasi_new_retur_supplier($base);
            }
            
            $this->tpl = $tpl;		
        }
        else
        {
                    return $this->sub_farmasi_new_retur_supplier($base);
        }
        
    } /*}}}*/
	
  //1. cek minus per hari per transaksi
  function sub_retur_tukar_act_newdata($base, $from_internal=false) /*{{{*/
	{
    loadclass('dateparse');
		//$base->db->debug = true;						
		$vmod = 'farmasi_retur_supplier';
        
        $kode_gk = $this->get_var("kode_gk");
        $kode_gk_asal = $this->get_var("kode_gk_asal");
				
        $kode_spbgk = $this->get_var("kode_spbgk");
        /*
        $tgl1 = $this->get_var('tgl1',date('01-m-Y'));//ga bisa backdate!!
        if (dateparse::iddate2unixtime($tgl1) == dateparse::iddate2unixtime(date('d-m-Y')))
        {
          $tgl1 = date('Y-m-d H:i:s');
        }
        */
        $tgl1 = date('Y-m-d H:i:s'); //ga bisa backdate!!
        $ket = $this->get_var("keterangan");
				
        $sendnum = $this->get_var("sendnum");
        $faktur = $this->get_var("faktur");
        $batch = $this->get_var("batch");
        $ket = $this->get_var("keterangan");
        
				//untuk retur tukar barang ke supplier pasti dari gudang (1) ke supplier (-2) 
				
        $gk = $base->dbgetOne("SELECT otoritas_d as gk 
                                FROM mst_otoritas_d  
                                WHERE kode_otoritas_d=2");
        $gk_asal = $base->dbgetOne("SELECT otoritas_d as gk 
                                FROM mst_otoritas_d  
                                WHERE kode_otoritas_d=1");
        
        if (is_array($_SESSION['input_brg']))
        {
				
            $base->db->beginTrans();
            
//            $base->dbquery($this->lock_sql);
        		# $this->_lock_sql($base,$kode_gk_asal);
            $list_lock_barang = [];

            foreach($this->S['input_brg'] as $key=>$val)
            {
                $list_lock_barang[] = $val['kode_brg'];
            }
            
            $this->inventory_lock_system($base,$kode_gk_asal,$list_lock_barang);
     
            $record['gttid'] = 52;
            $record['description'] = "GTRN FROM {$gk_asal} TO {$gk}";
            $record['trans_date'] = $tgl1;
            $record['kode_gk'] = $kode_gk_asal;
            $record["coid"] = $this->get_var('coid');
			      $record["recurring_note"] = $ket;
            $record['reff_code'] = "GTRN0001";               // dibuatnya di triger         
            $record['modify_id'] = $_SESSION['userdata']->pid;
            $record['create_id'] = $_SESSION['userdata']->pid;
            $record['gcid'] = 1;
            $record['is_posted'] = "false";


            
            $sql = "SELECT * FROM gl_trans WHERE gltid=-999";
            $rs = $base->dbquery($sql);
            $sql = $base->db->getInsertSQL($rs,$record);
            
            $ok = $base->dbquery($sql);
            
            $gltid = $base->dbGetOne("select currval('gl_trans_gltid_seq') as kode");

            require_once($base->kcfg['basedir'] . 'templates/v5/modules/inventory/inventory_transaction/inventory_transaction.php');
            $app = new inventory_transaction($base);

        $data = array();
        $data['tipe'] = 'out_transfer'; //penting!!!
        $data['gttid'] = 52;
        $data['insert_cogs'] = false;
        $data['reff_code'] = "GTRN0001";
        $data['gltid'] = $gltid;
        $data['check_pid'] = false;
        $data['items'] = array();

            foreach($_SESSION['input_brg'] as $key=>$val)
            {
              if (!$ok) 
              {
                break;
              }                                

              $val["jumlah_kirim"] = $base->dbgetOne("SELECT ({$sendnum[$key]} * get_isikecil('{$val['kode_brg']}','{$val['kode_satuan']}')) as jml ");
              //cek stok real
              $rscc = $base->dbquery("SELECT SUM(aa.vol) AS stok, get_avg_value_new('{$val['kode_brg']}', bb.kode_satuan) as myavg,
                                      bb.kode_satuan
                                      FROM inventory_daily aa, mst_barang bb
                                      WHERE aa.kode_brg=bb.kode_brg AND aa.kode_gk=".$kode_gk_asal." AND aa.kode_brg='".$val['kode_brg']."'
                                      GROUP BY bb.kode_satuan");
              $stok = $rscc->fields['stok'];
              $avg = $rscc->fields['myavg'];
              $kode_satuan0 = $rscc->fields['kode_satuan'];

              if((floatval($stok) < floatval($val["jumlah_kirim"])) || ($stok=='0') || ($stok==''))
              {
                  $ok        = false;
                  $base->db->rollbackTrans();
					        echo "<script>alert('Stok ".$val["nama_brg"]." tidak mencukupi. Stok yang tersisa = ".(($stok=='') ? 0 : '' )." ".$kode_satuan0."');</script>";
                  if (!$from_internal)
                    return $this->sub_farmasi_new_retur_supplier($base);
                  else
                    return $this->sub_terima_retur_supplier($base);

              }
                
              //gudang asal
              $myrec = array();
              $myrec['kode_brg'] = $val['kode_brg'];
              $myrec['nama_brg'] = $val["nama_brg"];
              $myrec['kode_gk']  = $kode_gk_asal;
              $myrec['avg']  = $avg;
              $myrec['qty'] = -1 * $val["jumlah_kirim"];
              $myrec["kode_satuan"]     = $kode_satuan0; //selalu terkecil
              $myrec["reff_kode_gk"] = $kode_gk;
              $myrec['other_value'] = 0;
              $myrec['other_subtotal'] = 0;
              $myrec["subid"] = $val["gltdid"];//Simpan gltdid penerimaan, biar bisa trace penerimaannya sudah ada retur sebelumnya atau tidak brooo
              $myrec["detailnote"] ="GTRN BRG#{$val["kode_brg"]} {$ket}";
              $myrec["reff_code"] = $record['reff_code'];
              $myrec["coid"] = $this->get_var('coid');						
					    $myrec["other_code"] = $faktur[$key];
              $myrec["other_reff_code"] = $val["kode_spbgk"] ? $val["kode_spbgk"] : 0;
              $myrec["coid"] = $this->get_var('coid');

              //print_r($myrec);


              $data['items'] = null;
              $data['items'] = array();
              $data['items'][] = $myrec;
              //create gl_transdetail & update inventory_daily
              if ($ok)
              {
                $ok = $app->inventory_min($base, $data,'boolean');
                if (!$ok)
                {
                  die($app->errmsg);
                }
              }


            }


            /**
            foreach($_SESSION['input_brg'] as $key=>$val)
            {
                $inkdbrg .= "'".$val["kode_brg"]."',";
            }
            
            $inkdbrg = trim($inkdbrg, ",");

            $sql_stok = "SELECT a.kode_brg,c.coa_inv,c.kode_satuan,
															 (CASE WHEN a.vol<0 THEN a.reff_id ELSE a.gltdid END) AS stock_id , a.reff_date,
															 SUM(a.vol*b.isikecil) AS volume_sisa
                         FROM barang_satuan b, 
                              gl_transdetail a 
                                LEFT JOIN (SELECT a.coa_inv,b.kode_brg,b.kode_satuan 
                                        FROM mst_kel_brg a, mst_barang b
                                        WHERE b.kel_brg=a.kel_brg 
                       					) c ON (a.kode_brg=c.kode_brg)                
                         WHERE 
                            a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL 
                            AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL
                            AND a.kode_brg=b.kode_brg AND a.kode_satuan=b.kode_satuan
                            AND a.kode_brg IN (".$inkdbrg.") AND kode_gk={$kode_gk_asal} 
                         GROUP BY a.kode_brg,(CASE WHEN a.vol<0 THEN a.reff_id ELSE a.gltdid END),
                             a.reff_date,c.coa_inv,c.kode_satuan
                         			HAVING SUM(a.vol*b.isikecil)>0
                         ORDER BY a.kode_brg, a.reff_date";  	
			//die($sql_stok);
            $rs_stok = $base->dbquery($sql_stok);
            
            $arr_stok = array();
            while (!$rs_stok->EOF)
            {
                if ($tmp_kdbrd != $rs_stok->fields["kode_brg"])
                {
                    $tmp_kdbrd = $rs_stok->fields["kode_brg"];
                    $tmp_stok = 0;
                }
                
                $tmp_stok += $rs_stok->fields["volume_sisa"];
                
                $arr_stok[$tmp_kdbrd][] = array("reff_date"=>$rs_stok->fields["reff_date"],
												"vol"=>$rs_stok->fields["volume_sisa"],
												"stock_id"=>$rs_stok->fields["stock_id"],
												"coa_inv"=>$rs_stok->fields["coa_inv"],
												"kode_satuan"=>$rs_stok->fields["kode_satuan"],
												"stok"=>$tmp_stok    
                );
                
                $rs_stok->MoveNext();
            }
            
            //print_r($arr_stok);
            
            foreach($_SESSION['input_brg'] as $key=>$val)
            {
                if (!$ok) 
                {
                    break;
                }                                
                
                $val["jumlah_kirim"] = $sendnum[$key];
                
                $val["jumlah_kirim"] = $base->dbgetOne("SELECT ({$val['jumlah_kirim']} * get_isikecil('{$val['kode_brg']}','{$val['kode_satuan']}')) as jml ");
								
                $val["kode_satuan"] = $arr_stok[$val["kode_brg"]][0]["kode_satuan"];
                
                $rec["subid"] = $val["gltdid"];//Simpan gltdid penerimaan, biar bisa trace penerimaannya sudah ada retur sebelumnya atau tidak brooo
												
                $stok = 0;   
                $stok = $arr_stok[$val["kode_brg"]][count($arr_stok[$val["kode_brg"]])-1]["stok"];
																
                if ($val["jumlah_kirim"] > $stok)
                {
                    $ok=false;
                    $base->db->rollbackTrans();
					echo "<script>alert('Stok ".$val["nama_brg"]." tidak mencukupi. Stok yang tersisa = ".(($stok=='') ? 0 : '' )." ".$val["kode_satuan"]."');</script>";
                    return $this->sub_farmasi_new_retur_supplier($base);
                }
																
                $coaid = $arr_stok[$val["kode_brg"]][0]["coa_inv"];         
                
                //1 = dari pengirim bray!!!!! 2 = dari penerima bray!!!!!
                for ($stat = 1; $stat <=2; $stat++)
                {                    
                    unset($jumlah_kirim);
                    $jumlah_kirim = $val["jumlah_kirim"];
                    
                    $rec["gltid"] = $gltid;
                    //$base->dbGetOne("select nextval('spb_gudang_kecil_d_kode_po_d_seq') as kode");
                    $rec["gttid"] = 52;
                    
                    $rec["coaid"] = $coaid ? $coaid : 0;
                                                            
                    $rec["kode_satuan"] = $val["kode_satuan"];
                        
                    $rec["detailnote"] ="GTRN BRG#{$val["kode_brg"]} {$ket}";
                    $rec["modify_id"] = $_SESSION['userdata']->pid;
                    $rec["create_id"] = $_SESSION['userdata']->pid;
                    $rec["trans_date"] = $tgl1;
                    $rec["gcid"] = 1;
                    $rec["kode_brg"] = $val["kode_brg"];
                                            
                    $rec["reff_code"] = $record['reff_code'];
                    $rec["coid"] = $this->get_var('coid');						
					$rec["other_code"] = $faktur[$key];
				    
                    $rec["other_reff_code"] = $val["kode_spbgk"] ? $val["kode_spbgk"] : 0;
										
                    foreach ($arr_stok[$val["kode_brg"]] as $key2=>$val2)
                    {
                        if (!$ok) 
                        {
                            $this->page_msg = str_replace("\n","",addslashes("Error: ".$base->db->errorMsg()." $sql"));
                            $base->db->rollbackTrans();
                            return $this->sub_farmasi_new_retur_supplier($base);
                            
                            break;
                        }
                        
                        if ($jumlah_kirim <= 0)
                        {
                            break;
                        }
                    
                        $temp = $jumlah_kirim;
                        $jumlah_kirim = $jumlah_kirim - $val2["vol"];
                        
                        if ($jumlah_kirim<=0)
                        {
                            $kirim = $temp;
                        }           
                        else
                        {
                            $kirim = $val2["vol"];
                        }                                                         
                        
                        $val["subtotal"] = $val["harga"] * $kirim;
                        $rec["reff_date"] = $val2["reff_date"];
                        
                        if ($stat==1)
                        {
                            $rec["vol"] = -($kirim);
                            $rec["credit"] = $val["subtotal"];
                            $rec["credit_curr"] = $val["subtotal"];
                            $rec["kode_gk"] = $kode_gk_asal;
                            $rec["reff_kode_gk"] = $kode_gk;
                            $rec["reff_id"] = $val2["stock_id"];
                        }
                        else if($stat==2)
                        {
                            $rec["vol"] = ($kirim);
                            $rec["debet"] = $val["subtotal"];
                            $rec["debet_curr"] = $val["subtotal"];
                            $rec["reff_kode_gk"] = $kode_gk_asal;
                            $rec["kode_gk"] = $kode_gk;
                            $rec["reff_id"] = $val2["stock_id"];
                        }                       
                        
                        $sql = "SELECT * FROM gl_transdetail WHERE gltdid=-999";
                        $rs = $base->dbquery($sql);
                        $sql = $base->db->getInsertSQL($rs,$rec);
                        $ok = $base->dbquery($sql);                                                   
                    }                    
                    
                    $rec="";
                    unset($rec);                                                        
                }
			
            }	
            ***/
            
            $sql_posted = "UPDATE gl_trans SET is_posted = 't' WHERE gltid = ".$gltid;
            if($ok) $ok = $base->dbquery($sql_posted);
		
			if($base->db->debug == true)
			{
        $base->db->rollbackTrans();
				die('DEBUG : TEST');
			}
						
            if ($ok)
            {
                
                $base->db->commitTrans();
									
                $tpl = $base->getMessagePage($base->getLang('Pemesanan Sudah Diproses. Please Wait...'));
                $_SESSION['input_brg'] = '';
                unset($_SESSION['input_brg']);
                if (!$from_internal)
                  return $this->sub_retur_supplier($base);
                else
                  return $this->sub_terima_retur_supplier($base);
            }
            else
            {
                $this->page_msg = str_replace("\n","",addslashes("Error: ".$base->db->errorMsg()." $sql"));
                $base->db->rollbackTrans();
                if (!$from_internal)
                  return $this->sub_farmasi_new_retur_supplier($base);
                else
                  return $this->sub_terima_retur_supplier($base);

            }
            
            $this->tpl = $tpl;		
        }
        else
        {
                if (!$from_internal)
                  return $this->sub_farmasi_new_retur_supplier($base);
                else
                  return $this->sub_terima_retur_supplier($base);

        }
        
    } /*}}}*/
		
		
	function sub_terima_retur_supplier($base) /*{{{*/
	{
		
    	//$base->db->debug = true;
		$tpl = $base->_get_tpl('farmasi_list_penerimaan_retur_supplier.html');
		$tpl->defineDynamicBlock('row');
		//$tpl2->defineDynamicBlock('row2');
		$cari = $this->get_var('search');
        $xls = $this->get_var('xls');
        $tgl1 		= $this->get_var('tgl1',date('d-m-Y'));
        $tgl2		= $this->get_var('tgl2',date('d-m-Y'));
        $pemesan    = str_replace("'","''",$this->get_var('pemesan'));
        $brg  		= str_replace("'","''",$this->get_var('brg'));
        $coid  		= $this->get_var('coid');
        				
        $tpl->assign("ALERTS","");
        
        if ($this->get_var('xls') == 'yes')
        {
          $tpl->defineDynamicBlock(array('row','xlshide'));
          $tpl->Assign('xlshide','');
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename=penerimaan_retur_tukar_ke_supplier.xls');
    
          $filename   = $base->kcfg['basedir']."/images/style.css";
          $fd     = fopen ($filename, "r");
          $css    = fread ($fd, filesize ($filename));
          fclose ($fd);
          $filename   = $base->kcfg['basedir']."assets/styles/reset.css";
          $fd     = fopen ($filename, "r");
          $css    .= fread ($fd, filesize ($filename));
          fclose ($fd);
          $filename   = $base->kcfg['basedir']."assets/styles/frame.css";
          $fd     = fopen ($filename, "r");
          $css    .= fread ($fd, filesize ($filename));
          fclose ($fd);
          $newtpl = $base->_get_tpl('one_var.html');
          $newtpl->assign('ONE'  , '<html><head><style>'.$css.'</style></head><body>');
          $newtpl->parseConcat();
        }
        else if ($this->get_var('delete') == 'delete')
        {
          return $this->sub_retur_supplier($base,true);
        }
        else
        {
          $tpl->defineDynamicBlock(array('row'));
        }
        
        
        $title = "Penerimaan Retur Tukar Barang dari Supplier";
        
        $sql_supp = "SELECT  nama_supp, coid
                     FROM mst_supplier
										 ORDER BY nama_supp";
        $rs_supp = $base->dbquery($sql_supp);
        
        $tpl->assign("COMBOSUPP", $rs_supp->getMenu2('coid',$coid,true,false,0,"class='textbox' id='coid' ") );   
		
				$tpl->assign(array(
							 'VCAMP' =>$vcamp,
							 'VCPR' =>$vcpr,
							 'VMOD' => $vmod,
							 'VFROM' => $from,
							 'barang' => $base->getLang('Barang'),
							 'tanggal' => $base->getLang('Tanggal'),
							 'tgl1'   => $tgl1,
							 'tgl2'   => $tgl2,
							 'brg'    => $this->get_var("brg"),
							 'pemesan'=> $this->get_var("pemesan"),
							 'nama_user' => $base->getLang('Nama penerima'),
							 'TITLE' => $base->getLang($title),
							 'ITEM' => $base->getLang('Nama barang'),
							 'TANGGAL' => $base->getLang('Tanggal'),
							 'ITEM' => $base->getLang('Nama barang'),
							 'KODE' => $base->getLang('Kode Terima'),
							 'PETUGAS' => $base->getLang('Petugas<br>Terima'),
							 'JUMLAH' => $base->getLang('Jumlah<br>Terima'),
							 'JMLREQ' => $base->getlang('Jumlah<br>permintaan'),
							 'Supplier' => $base->getLang('Supplier'),
							 'PENERIMA' => $base->getLang('Supplier'),
							 'NO' => $base->getLang('no'),
							 'FUNGSI' => $base->getLang('Fungsi'),
							 'ONCLICK' => 'onClick="location.replace(\'?mod=farmasi_retur_supplier&cmd=add_terima_retur_supplier&mode=firstload&from='.$from.'&'.MYSID.'\')"',
							 'PRINT' => $base->getLang('Print'),
                                         
        ));
        
        if ($cari == "Search" || $xls == 'yes')
        {
            if ($tgl1 != '' && $tgl2 != '')
            {
              $addsql .= " AND DATE(a.trans_date) BETWEEN '$tgl1' AND '$tgl2'";
            }
            elseif ($tgl1 != '')
            {
              $addsql .= " AND DATE(a.trans_date) = '$tgl1'";
            }
            
            if ($pemesan != "")
            {
                $addsql .= " AND e.login_name LIKE '%$pemesan%'";
            }
            
            if ($brg != "")
            {
                $addsql .= " AND (lower(b.kode_brg) LIKE lower('%$brg%') OR lower(b.nama_brg) LIKE lower('%$brg%'))";
            }
						
            if ($coid != "")
            {
                $addsql .= " AND a.coid = ".$coid." ";
            }
        }
    
        
        if ($cari == "Search" || $xls == 'yes')
        {                                
            $sql = "SELECT a.kode_brg,a.gltid,a.reff_kode_gk,
                            a.kode_satuan,a.reff_code,a.trans_date,
                            b.nama_brg, 
                           c.otoritas_d as pengirim, 
                            d.otoritas_d as penerima,
														g.coid,g.nama_supp as supplier,
                            e.login_name, f.reff_code as kode_spbgk,
                            SUM(a.vol) as vol                            
                    FROM gl_transdetail a
                        LEFT JOIN mst_otoritas_d c	ON a.kode_gk = c.kode_otoritas_d
                         LEFT JOIN mst_otoritas_d d	ON a.reff_kode_gk = d.kode_otoritas_d,
                         mst_barang b,
                         web_users e,
												 gl_trans f,
												 mst_supplier g
                    WHERE a.vol<0
                        AND a.gttid=52
                        AND a.kode_brg=b.kode_brg
                       AND a.modify_id=e.pid
												AND a.gltid = f.gltid						
												AND a.coid = g.coid
												AND a.kode_gk = -2 
												-- AND a.reff_kode_gk = 1
												AND d.kode_otoritas = 1
                        {$addsql}
                    GROUP BY a.kode_brg,a.gltid,
                            a.kode_satuan,a.reff_code,a.trans_date,
                            b.nama_brg, 
                           pengirim, 
                            penerima,g.nama_supp,f.reff_code,
                            e.login_name, a.reff_kode_gk,g.coid
                    ORDER BY a.trans_date DESC";
           	
//	$this->myprint_r($sql);
		 
    		if(!empty($this->P))	$arr=$this->P;
    		else if(!empty($this->Q))	$arr=$this->Q;
    		foreach($arr as $k => $v){
    	      		if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
    	  	}  
    		$link .= $add_link;
    	 	global $QUERY_STRING;
    	 	$QUERY_STRING = $link; 
    		
    		$p = new TeraNavbar($base,'row');
    		$p->show_page_num=false;
				$maxnum = $base->kcfg['maxnum'];
            
				if ($this->get_var('xls') == 'yes')
				{
						 $rs = $base->dbquery($sql); //ngga ada paging
				}
				else
				{
						$rs = $p->Execute($sql,($maxnum),($maxnum));
				}
            
    		$l = "";
    		$links = $p->getlinks("all", "on");
    		for ($y = 0; $y < count($links); $y++)
    		{
    			$l .= $links[$y] . "&nbsp;&nbsp;";
    		}
    		$tpl->assign('PREVNEXT',$l);
    		if($rs->EOF)
    		{
    			$tpl->assign('row','<tr><td align="left" colspan="11">Tidak ada data</td></tr>');
    		} 
    		$no=1*$arr['row']*$maxnum;
    		$det=0;
            $d = new dateparse;
            $i=0;
    		while(!$rs->EOF)
    		{
    			$fungsi="<a href='#'><img border='0' src='images/icns/edit.gif' onClick=\"confirm_fungtion('?mod=farmasi_add_penerimaan_obat_alkes&act=2&id=".$rs->fields['gltid']."','2');\"></a>";
    			$fungsi='';
    			$no++;
    			
                $det++;
                
    			if ($rs->fields['coaid_ap']!="")$coa_name=$base->dbGetOne(" select coaname from gl_coa a where coaid=".$rs->fields['coaid_ap']);
    			
                $del = "?mod=farmasi_retur_supplier&cmd=retur_supplier&from_terima=yes&delete=delete&gltid={$rs->fields['gltid']}&kodebrg=".($rs->fields['kode_brg'])."&kode_gk={$rs->fields['reff_kode_gk']}&brg={$brg}&tgl1={$tgl1}&tgl2={$tgl2}&pemesan={$pemesan}&".MYSID;
                $del = "<a id=\"del\" href='{$del}'>[delete]</a>";
                               
                $print = "<a id=\"print\" href='#' onclick=\"viewprint('{$rs->fields['coid']}','{$rs->fields['trans_date']}','{$rs->fields['kode_brg']}','{$rs->fields['login_name']}');\">[print]</a>"; 
                
                $checkbox = '<input type="checkbox" class="'.$rs->fields['coid'].','.$rs->fields['kode_brg'].'" name="print" id="print'.$i.'">';
	//	echo '<br>'.$rs->fields['gltid'];                

                $tpl->assignDynamic('row',array(
                    'VNO'   => $no,
                    'VKODE' => $rs->fields['reff_code'],
                    'VSPBGK' => $rs->fields['kode_spbgk'],
                    'VPETUGAS' => $rs->fields['login_name'],
    				'VTANGGAL'     => $d->dbtstamp2string($rs->fields['trans_date']),
                    'VSPB'     => $rs->fields['kode_brg']." :: ".$rs->fields['nama_brg'],
                    'VPENERIMA'   => $rs->fields['supplier'],
                    'VPENGIRIM' => $rs->fields['pengirim'],
                    'VJUMLAH'  => trim($rs->fields['vol'], "-")."&nbsp;".$rs->fields['kode_satuan'],
                    'VJMLREQ' => $rs->fields['banyak'] ? $rs->fields['banyak']." ".$rs->fields['kode_satuan'] : "", 
                    'VFUNGSI' => $del,
                    'VCHECKBOX' => $checkbox,
                    'VGUDANG' => $rs->fields['penerima'],
                    'I' => $i,
                    //'SID'  => MYSID,
                  ));
          
    			$tpl->parseConcatDynamic('row');
    			$rs->movenext();
    			$i++;
    		}
        
        }
        else
        {
            $tpl->assign('row','');
            $tpl->assign("PREVNEXT"," ");
        }
        
         if ($this->get_var('xls') == 'yes')
        {
              $tpl->assign("PREVNEXT"," ");  
              $newtpl->assign("PREVNEXT"," ");  
              $newtpl->assign('ONE',$tpl,'template');
              $newtpl->parseConcat();
              $newtpl->assign('ONE','</body></html>');
              $newtpl->parseConcat();
              $newtpl->echoParsedPage();
              exit;
        }
        
		$tpl->assign('JUM',$det);
		$this->tpl = $tpl;
	} /*}}}*/
	
	// print terima_retur_supplier
	function sub_print_retur_supplier($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('print_retur_supplier.html');
		$tpl->defineDynamicBlock('row');
		
		//$base->db->debug = true;
		
		$tgl 		= $this->get_var('tgl',date('d-m-Y'));        
        $pemesan    = $this->get_var('pemesan');
        $brg  		= $this->get_var('brg');
        $kode_brg  		= $this->get_var('kode_brg');
        $coid  		= $this->get_var('coid');
		
		
		$tpl->assign(array(
            'RETUR SUPPLIER'	=> $base->getLang('Penerimaan Retur Tukar Barang dari Supplier'),            
            'Nama Supplier'     => $base->getLang('Nama Supplier'),
            'Tgl Pengiriman'    => $base->getLang('Tgl Pengiriman'),
            'Alamat'            => $base->getLang('Alamat'),
            'Keterangan'        => $base->getLang('Keterangan'),
            'NAMA ITEM'         => $base->getLang('NAMA BARANG'),
            'TANGGAL'	        => $base->getLang('TANGGAL'),
            'JML'	        => $base->getLang('JUMLAH'),
            'KODE'            => $base->getLang('KODE TERIMA'),
            'PETUGAS'             => $base->getLang('PETUGAS TERIMA'),            
            'DOT'              => $base->getLang('.....................................................'),
            'KOTA'              => $base->dbGetOne("SELECT data FROM configs WHERE confname='city'"),
            'TANGGAL_LENGKAP'   => date('d F Y'),
            'No Telp' => $base->getLang('No. Telp'),
            'SUBTOTAL' => $base->getLang('SUB TOTAL'),
		));
		
		
		//info supplier
		$sql = "SELECT * FROM mst_supplier WHERE coid=$coid";
		$rs = $base->dbquery($sql);
		
		$tpl->assign(array(
			'VNAMA_SUPP' => $rs->fields['nama_supp'],
			'VALAMAT' => $rs->fields['alamat_supp'],
			'VNO_TELP' => $rs->fields['tlp'],
			'VKETERANGAN' => $rs->fields['ket'],			
		));
		
		if ($tgl1 != '' && $tgl2 != '')
        {
			$addsql .= " AND DATE(a.trans_date) BETWEEN '$tgl1' AND '$tgl2'";
        }
        elseif ($tgl1 != '')
        {
            $addsql .= " AND DATE(a.trans_date) = '$tgl1'";
        }
            
        if ($pemesan != "")
        {
            //$addsql .= " AND e.login_name LIKE '%$pemesan%'";
        }
            
        if ($kode_brg != "")
        {
			$kode = explode(",",$kode_brg);			
			$brg = '';
			for($i=0;$i<count($kode)-1;$i++)
			{
				$brg .= "'".$kode[$i]."',";
			}
			$brg .= "''";
			
            $addsql .= " AND b.kode_brg IN ($brg)";
        }
						
        if ($coid != "")
        {			
            $addsql .= " AND a.coid = $coid";
        }
				
		$sql = "SELECT a.kode_brg,a.gltid,a.reff_kode_gk,
                            a.kode_satuan,a.reff_code,a.trans_date,
                            b.nama_brg, 
                           c.otoritas_d as pengirim, 
                            d.otoritas_d as penerima,
							g.nama_supp as supplier,
                            e.login_name, f.reff_code as kode_spbgk,
                            SUM(a.vol) as vol,SUM(a.vol*a.credit) as subtotal,
			    (SELECT b.other_reff_code AS nopo FROM gl_transdetail aa, gl_transdetail b WHERE b.gltdid=aa.reff_id AND aa.gttid=52 AND b.gttid=5 AND aa.gltdid=a.reff_id) AS nopo
                    FROM gl_transdetail a
                        LEFT JOIN mst_otoritas_d c	ON a.kode_gk = c.kode_otoritas_d
                         LEFT JOIN mst_otoritas_d d	ON a.reff_kode_gk = d.kode_otoritas_d,
                         mst_barang b,
                         web_users e,
												 gl_trans f,
												 mst_supplier g
                    WHERE a.vol<0
                        AND a.gttid=52
                        AND a.kode_brg=b.kode_brg
                        AND a.modify_id=e.pid
												AND a.gltid = f.gltid						
												AND a.coid = g.coid
												AND a.kode_gk = -2 
												AND a.reff_kode_gk = 1						
                        {$addsql}
                    GROUP BY a.kode_brg,a.gltid,
                            a.kode_satuan,a.reff_code,a.trans_date,
                            b.nama_brg, 
                           pengirim, 
                            penerima,g.nama_supp,f.reff_code,
                            e.login_name, a.reff_kode_gk, a.reff_id
                    ORDER BY a.trans_date DESC";
			
			$rs = $base->dbquery($sql);
			
			if($rs->EOF)
			{
				$tpl->assign('row','');				
			}

    		$det=0;
    		$total = 0;
            $d = new dateparse;
    		while(!$rs->EOF)
    		{
    			$no++;    			
                $det++;
                $total += $rs->fields['subtotal'];
                
    			if ($rs->fields['coaid_ap']!="")$coa_name=$base->dbGetOne(" select coaname from gl_coa a where coaid=".$rs->fields['coaid_ap']);
    			                
                $tpl->assignDynamic('row',array(
                    'VNO'   => $no,
                    'VKODE' => $rs->fields['reff_code']."-RSGK",
                    'VSPBGK' => $rs->fields['kode_spbgk'],
                    'VPETUGAS' => $rs->fields['login_name'],
    				'VTGL'     => $d->dbtstamp2string($rs->fields['trans_date']),
                    'VNAMA_ITEM'     => $rs->fields['nama_brg'],
                    'VPENERIMA'   => $rs->fields['supplier'],
                    'VPENGIRIM' => $rs->fields['pengirim'],
                    'VJUMLAH'  => trim($rs->fields['vol'], "-")."&nbsp;".$rs->fields['kode_satuan'],
                    'VJMLREQ' => $rs->fields['banyak'] ? $rs->fields['banyak']." ".$rs->fields['kode_satuan'] : "",                                        
                    'VSUBTOTAL' => $this->format_money($base,trim($rs->fields['subtotal'],"-"),2,'.',''),
		    'VNOPO' => $rs->fields['nopo'],
                  ));
          
    			$tpl->parseConcatDynamic('row');
    			$rs->movenext();
    		}
    		
    		$tpl->assign(array(
				'VTOTAL'       => number_format(trim($total,"-"),2,'.',''),
				'VPPN'         => number_format($ppn,2,'.',''),
				'VGRAND_TOTAL' => number_format(trim($total,"-")+$ppn,2,'.','')
			));
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_add_terima_retur_supplier($base) /*{{{*/
	{
        $tpl = $base->_get_tpl('farmasi_add_penerimaan_retur_supplier.html');
	    $tpl->defineDynamicBlock('row');
        
        $mode = $this->get_var("mode");
        $num = $this->get_var("num");
				
        $coid = $this->get_var("coid");
				$nofaktur = $this->get_var("nofaktur");
				
        $tgl1 = $this->get_var('tgl1',date('d-m-Y'));
        $tgl2 = $this->get_var('tgl2',date('d-m-Y'));
				$yy = (int)(date('Y'));				
        $exp = $this->get_var('exp',date('d-m')."-".($yy+3));
				
        $ket = $this->get_var("keterangan");
        $jml_kirim = $this->get_var("jml_kirim");
        
        $kode_brg = $this->get_var("kode_brg");
        $kode_gk  = $this->get_var('kode_gk');
         
        $title = "Tambah Penerimaan Retur Tukar Barang dari Supplier";
			
				$from = $this->get_var('from');
				
				$vmod = 'farmasi_retur_supplier';		
				$disp = '';		
				
        if ($_SESSION['userdata']->is_admin)
        {
            $tpl->assign("READONLY", "readonly");
            $tpl->assign("DATEPICK" , "<img src=\"images/date_picker.gif\" width=\"16\"  align=\"top\" onclick=\"return showCalendar('tgl1', 'dd-mm-y')\" />");
            $tpl->assign("DATEPICK2" , "<img src=\"images/date_picker.gif\" width=\"16\"  align=\"top\" onclick=\"return showCalendar('tgl2', 'dd-mm-y')\" />");
        }
        else
        {
            $tpl->assign("READONLY", "");
            $tpl->assign("DATEPICK" , "");
        }
        
				$rs_gudang = $base->dbQuery("SELECT otoritas_d, kode_otoritas_d FROM mst_otoritas_d WHERE kode_otoritas=1");
				$cb_gudang = $rs_gudang->GetMenu2('kode_gk', $kode_gk, true, false, 0, 'id="kode_gk" required');
        $tpl->assign(array(
				         'SID'=>MYSID,
						 'CB_GUDANG' => $cb_gudang,
						 'VFROM'   => $from,
						 'VMOD'   => $vmod,
						 'VNONE'   => $disp,
				         'TITLE' =>$base->getLang($title),
				         'NOFAKTUR' => $base->getLang('No. Surat Jalan / Faktur'),
				         'TGL' => $base->getLang('Tanggal Terima'),
				         'TGLFAKTUR' => $base->getLang('Tanggal Surat Jalan / Faktur'),
						 'LISTBRG' => $base->getLang("List Obat/Alkes"),
						 'KET' => $base->getLang("keterangan"),
						 'KODE_ITEM' => $base->getLang("kode item"),
						 'NAMA_ITEM' => $base->getLang("nama item"),
						 'BATCH' => $base->getLang("Batch"),
						 'JUMLAHSEND' => $base->getLang("Jumlah Terima"),
						 'HARGA' => $base->getLang("Harga"),
						 'SATUAN' => $base->getLang("satuan"),
						 'Retur' =>  $base->getLang("Retur"),
						 'EXPDATE' =>  $base->getLang("EXPDATE"),
						 'nofaktur'   => $nofaktur,
						 'tgl1'   => $tgl1,
						 'tgl2'   => $tgl2,
						 'brg'    => $brg,
						 'SUPPLIER' => 'Supplier',
						 'VKET' => $ket,
						 'INSERT' => $base->getLang("insert data"),
						 'SAVE' => $base->getLang("SIMPAN DATA"),
						 'OPTION'=> "<option value=\"".$kode_spbgk."\" selected>".$kode_spbgk."</option>",
						 'ONCLICK' => "onclick=\"NewWindow('?mod=farmasi_list_transfer_gudang&cmd=popup_select_gudang&kel_brg=".$kel_brg."&kode_gk=".$kode_gk."&kode_brg=".$rs->fields['kode_brg']."&from=".$from."&".MYSID."','detail_stok','600','600','yes');\"",
						 'ONCLICKADD' => "onclick=\"popUpAddBrg();\"",
        ));
                       
        $sql_supp = "SELECT  nama_supp, coid FROM mst_supplier ORDER BY nama_supp";
        $rs_supp = $base->dbquery($sql_supp);
        
        $tpl->assign("COMBOSUPP", $rs_supp->getMenu2('coid',$coid,true,false,0,"class='textbox' id='coid' onchange='window.location.replace(\"?mod=farmasi_retur_supplier&cmd=add_terima_retur_supplier&mode=firstload&coid=\"+this.value+\"&".MYSID."\")' ") );        
        
        if ($mode=="remove")
        {
            if (is_array($_SESSION['input_brg']))
            {
          	     $_SESSION['input_brg'][$num] = '';
          		 unset($_SESSION['input_brg'][$num]);
      		}
        }
        
        if ($mode=="firstload")
        {
            $_SESSION['input_brg'] = '';
     				unset($_SESSION['input_brg']);
        }
        
        if ($mode=="update")
        {
            if (is_array($_SESSION['input_brg']))
            {
                 $_SESSION['input_brg'][$num]['jumlah_kirim'] = (int)$jml_kirim;
                 $kdbrg = $_SESSION['input_brg'][$num]['kode_brg'];
                 $kdsatuan = $_SESSION['input_brg'][$num]['kode_satuan'];
                 
                 /*$sql_ex = "SELECT get_avg_value('".$kdbrg."','".$kdsatuan."') as rata";
                 $rs_ex = $base->dbquery($sql_ex);
                 
                 $_SESSION['input_brg'][$num]['harga_rata2'] = $rs_ex->fields["rata"];*/
                 $rata2 = $_SESSION['input_brg'][$num]['harga_rata2'];
                 
                 $jml_kirim = $_SESSION['input_brg'][$num]['jumlah_kirim'];
                 $_SESSION['input_brg'][$num]['subtotal'] = $rata2 * $jml_kirim ;   
            }
        }
        
        if ($mode=="additem")
        {            
            $kode_exist = false;
            
            $sql_additem = "SELECT a.* 
                            FROM mst_barang a
                            WHERE a.kode_brg='{$kode_brg}'";
                            
            $rs_additem = $base->dbquery($sql_additem);
                        
						if (count($_SESSION["input_brg"])==0)
						{
								$count = 1;
						}
						else
						{
								$count = count($_SESSION["input_brg"]) + 1;
						}
						
						$exist = true;
						
						while ($exist)
						{
								if ($_SESSION['input_brg'][$count])
								{
										$count++;
								}
								else
								{
										$exist = false;
								}
						}
						
						$_SESSION['input_brg'][$count]['jumlah_kirim'] = 0;
						
						$_SESSION['input_brg'][$count]['kode_brg'] = $rs_additem->fields["kode_brg"];
						$_SESSION['input_brg'][$count]['kode_satuan'] = $rs_additem->fields["kode_satuan"];
						$_SESSION['input_brg'][$count]['nama_brg'] = $rs_additem->fields["nama_brg"];
						$_SESSION['input_brg'][$count]['banyak'] = 0;
						$_SESSION['input_brg'][$count]['jumlah_kirim'] = 0;
						$_SESSION['input_brg'][$count]['kode_spbgk'] = "" ;
						$_SESSION['input_brg'][$count]['stok_brg'] = $this->get_var("stok");
						$_SESSION['input_brg'][$count]['faktur'] = $this->get_var("faktur");
						$_SESSION['input_brg'][$count]['batch'] = $this->get_var("batch");
						$_SESSION['input_brg'][$count]['harga'] = $this->get_var("harga");
						
						$sql_ex = "SELECT get_avg_value_new('".$rs_additem->fields["kode_brg"]."','".$rs_additem->fields["kode_satuan"]."') as rata";
						$rs_ex = $base->dbquery($sql_ex);
										 										 
						$jml_kirim = $_SESSION['input_brg'][$i]['jumlah_kirim'];
						$_SESSION['input_brg'][$count]['subtotal'] = $rs_ex->fields["harga"] * $jml_kirim;
        }
                
				$i = 0;					
								
        if ((is_array($_SESSION["input_brg"]) && (count($_SESSION["input_brg"]) > 0)))
        {
						if (is_array($_SESSION["input_brg"]))
						{
								foreach ($_SESSION['input_brg'] as $key=>$val)
								{
										if ($val['stok_brg']<=0)
										{
												$stokstyle = " style=\"background-color:rgb(255,150,150)\" ";
										}
										else
										{
												$stokstyle = "";
										}
										
										$i++;
										$tpl->assignDynamic('row',array(
														"VNORM" => $i,
														"VNUM" => $key,
														"EXP" => $exp,
														"DATEPICKEXP"=>"<img src=\"images/date_picker.gif\" width=\"16\" align=\"top\" onclick=\"return showCalendar('exp".$key."', 'dd-mm-y')\" />",
														"VITEM" => $val["nama_brg"],
														"VRETUR" => $val["stok_brg"],
														"VFAKTUR" => $val["faktur"],
														"VBATCH" => $val["batch"],
														"VKODEASLI" => $val["kode_brg"],
														"VJUMLAHREQ" =>  $val["banyak"],
														"VSAT" =>  $val["kode_satuan"],
														"VJUMLAHSEND" => (int)$val["jumlah_kirim"],
														"VHARGA" => $val['harga'],
														"VHARGA2" => $this->format_money($base,$val['harga']),
														"VRATA2" => $val['harga_rata2'],
														"VSTOKSTYLE" => $stokstyle      
											));
										$tpl->parseConcatDynamic('row'); 
											
								}
						}
        }
        else
        {
            $tpl->assign('row'," ");
        }              
        
        $tpl->assign(array(
							'MAXROW'=> $i,
				));
				
        $this->tpl = $tpl;
    
	} /*}}}*/
	
	
	function sub_popup_select_barang_terima_retur($base) /*{{{*/
	{
			// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
	    $tpl = $base->_get_tpl('popup_select_barang_terima_retur.html');
    	$tpl->defineDynamicBlock('row'); 
        
        $cari = $this->get_var("keyw");
        $no_faktur = $this->get_var("no_faktur");
        $no_batch = $this->get_var("no_batch");
				
        $kode_gk = $this->get_var("kode_gk");
        $coid = $this->get_var("coid");
        				
				$tpl->assign(array(
						'Nama Item' => $base->getLang('Nama Item'),
						'No Surat Jalan / Faktur' => $base->getLang('No Surat Jalan / Faktur'),
						'No SJ / Faktur' => $base->getLang('No SJ / Faktur'),
						'No Batch' => $base->getLang('No Batch'),
						'Retur' => $base->getLang('Retur'),
						'Terima' => $base->getLang('Terima'),
						'Satuan' => $base->getLang('Satuan'),
						'Cari' => $base->getLang('Cari'),
						'coid' => $coid,
						'VKODEGK' => $kode_gk
				));
         											        
        if ($cari != "")
        {
            $addsql = " AND (b.kode_brg||b.nama_brg) ILIKE '%{$cari}%'";
        }
        else
        {
            $addsql = " AND 1=1";
        } 
        
				if($no_faktur != '')
				{
					$sql_cari = " AND a.other_code ILIKE '%".$no_faktur."%' ";
				}
				
				if($no_batch != '')
				{
					$sql_cari .= " AND lower(a.other_text) LIKE '%".$no_batch."%' ";
				}
				
        if ($cari != "" or $no_faktur != '' or $no_batch != '')
        {
        
            $sql_getstok = "SELECT a.*,b.nama_brg,b.kode_satuan,b.kel_brg,b.min_stok
                                FROM   (SELECT a.other_code as no_faktur, a.other_text as no_batch, a.kode_brg,a.kode_gk,
																							 MAX(a.debet / a.vol) as harga_satuan,
																							 SUM(a.vol*get_isikecil(a.kode_brg,a.kode_satuan)) AS akhir
																				FROM gl_transdetail a
																				WHERE a.gttid IS NOT NULL AND a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL 
																							AND a.reff_date IS NOT NULL 
																							AND a.kode_satuan IS NOT NULL
																							AND a.other_code IS NOT NULL
																							AND a.kode_gk='".$kode_gk."' 
																							and a.coid = ".$coid."
																							".$sql_cari."
																				GROUP BY a.other_code,a.kode_brg,a.kode_gk,a.other_text ) a, mst_barang b
														WHERE a.kode_brg=b.kode_brg ".$addsql." AND a.akhir > 0
														ORDER BY b.nama_brg";
                                  
						//echo '<pre>'.$sql_getstok.'</pre>';
    		
            $p = new TeraNavbar($base);
            $p->show_page_num=false;
            $rs = $p->Execute($sql_getstok,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
            $l= "";
            $links = $p->getlinks("all","on");
        
            if(!$rs->EOF)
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
            
            $d = new dateparse;
            $no = 1;
            while (!$rs->EOF)
            {
                $tpl->assignDynamic('row',array(
                                            "VKODE" => $rs->fields["kode_brg"],
                                            "VNAMA" => $rs->fields["nama_brg"],
                                            "VFAKTUR" => $rs->fields["no_faktur"],
                                            "VBATCH" => $rs->fields["no_batch"],
                                            "VSAT" => $rs->fields["kode_satuan"],
                                            "VSTOK" => $rs->fields["akhir"],
                                            "VHARGA" => $rs->fields["harga_satuan"],
                ));
                
                $tpl->parseConcatDynamic('row');
                $no++;
                $rs->movenext();
            }
        
        }
        else
        {
            $tpl->assign('row','');
            $tpl->assign('PREVNEXT','');
        }
     
        $this->tpl = $tpl;
    } /*}}}*/
		
  function sub_terima_retur_tukar_act_newdata_old($base) /*{{{*/
	{
      	loadclass('dateparse');
								
				//$base->db->debug = true;					
								
				$vmod = 'farmasi_retur_supplier';
        
        $kode_gk = $this->get_var("kode_gk");
        $kode_gk_asal = $this->get_var("kode_gk_asal");
        $exp = $this->get_var("exp");
				
        $kode_spbgk = $this->get_var("kode_spbgk");
        $tgl1 = $this->get_var('tgl1',date('01-m-Y'));
        if (dateparse::iddate2unixtime($tgl1) == dateparse::iddate2unixtime(date('d-m-Y')))
        {
          $tgl1 = date('Y-m-d H:i:s');
        }
        $ket = $this->get_var("keterangan");
				
        $sendnum = $this->get_var("sendnum");
        $nofaktur = $this->get_var("nofaktur");
        $batch = $this->get_var("batch");
        
				//untuk retur tukar barang ke supplier pasti dari gudang (1) ke supplier (-2) 
				
        $gk = $base->dbgetOne("SELECT otoritas_d as gk 
                                FROM mst_otoritas_d  
                                WHERE kode_otoritas_d=-2");
        $gk_asal = $base->dbgetOne("SELECT otoritas_d as gk 
                                FROM mst_otoritas_d  
                                WHERE kode_otoritas_d=1");
        
        if (is_array($_SESSION['input_brg']))
        {
				
            $base->db->beginTrans();
            
            //$base->dbquery($this->lock_sql);
     
            $record['gttid'] = 52;
            $record['description'] = "GTRN FROM {$gk_asal} TO {$gk}";
            $record['modify_id'] = $_SESSION['userdata']->pid;
            $record['create_id'] = $_SESSION['userdata']->pid;
            $record['trans_date'] = $tgl1;
            $record['gcid'] = 1;
            $record['is_posted'] = "false";
            $record['kode_gk'] = $kode_gk_asal;
            $record["coid"] = $this->get_var('coid');
            $record['reff_code'] = "GTRN0001";               // dibuatnya di triger         
            
            $sql = "SELECT * FROM gl_trans WHERE gltid=-999";
            $rs = $base->dbquery($sql);
            $sql = $base->db->getInsertSQL($rs,$record);
            
            $ok = $base->dbquery($sql);
            
            $gltid = $base->dbGetOne("select currval('gl_trans_gltid_seq') as kode");
            
            foreach($_SESSION['input_brg'] as $key=>$val)
            {
                $inkdbrg .= "'".$val["kode_brg"]."',";
            }
            
            $inkdbrg = trim($inkdbrg, ",");

            $sql_stok = "SELECT a.other_code, a.other_text, a.kode_brg,c.coa_inv,c.kode_satuan,
															 (CASE WHEN a.vol<0 THEN a.reff_id ELSE a.gltdid END) AS stock_id , a.reff_date,
															 SUM(a.vol*b.isikecil) AS volume_sisa
                         FROM barang_satuan b, 
                              gl_transdetail a 
                                LEFT JOIN (SELECT a.coa_inv,b.kode_brg,b.kode_satuan 
                                        FROM mst_kel_brg a, mst_barang b
                                        WHERE b.kel_brg=a.kel_brg 
                       					) c ON (a.kode_brg=c.kode_brg)                
                         WHERE 
                            a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL 
                            AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL
                            AND a.kode_brg=b.kode_brg AND a.kode_satuan=b.kode_satuan
                            AND a.kode_brg IN (".$inkdbrg.") AND kode_gk={$kode_gk_asal} 
                         GROUP BY a.other_code, a.other_text,a.kode_brg,(CASE WHEN a.vol<0 THEN a.reff_id ELSE a.gltdid END),
                             a.reff_date,c.coa_inv,c.kode_satuan
                         HAVING SUM(a.vol*b.isikecil)>0
                         ORDER BY a.reff_date";          
            $rs_stok = $base->dbquery($sql_stok);
            
            $arr_stok = array();
            while (!$rs_stok->EOF)
            {
                if ($tmp_kdbrd != $rs_stok->fields["kode_brg"])
                {
                    $tmp_kdbrd = $rs_stok->fields["kode_brg"];
                    $tmp_stok = 0;
                }
                
                $tmp_stok += $rs_stok->fields["volume_sisa"];
                
                $arr_stok[$tmp_kdbrd][] = array(
									"other_code"=>$rs_stok->fields["other_code"],
									"other_text"=>$rs_stok->fields["other_text"],
									"reff_date"=>$rs_stok->fields["reff_date"],
									"vol"=>$rs_stok->fields["volume_sisa"],
									"stock_id"=>$rs_stok->fields["stock_id"],
									"coa_inv"=>$rs_stok->fields["coa_inv"],
									"kode_satuan"=>$rs_stok->fields["kode_satuan"],
									"stok"=>$tmp_stok    
                );
                
                $rs_stok->MoveNext();
            }
            
            //print_r($arr_stok);
            
            foreach($_SESSION['input_brg'] as $key=>$val)
            {
                if (!$ok) 
                {
                    $this->page_msg = str_replace("\n","",addslashes("Error: ".$base->db->errorMsg()." $sql"));
                    $base->db->rollbackTrans();
                    return $this->sub_add_terima_retur_supplier($base);
                }                                
                
                $val["jumlah_kirim"] = $sendnum[$key];
                
                $val["jumlah_kirim"] = $base->dbgetOne("SELECT ({$val['jumlah_kirim']} * get_isikecil('{$val['kode_brg']}','{$val['kode_satuan']}')) as jml ");
								
                $val["kode_satuan"] = $arr_stok[$val["kode_brg"]][0]["kode_satuan"];
								
                $stok = 0;   
                $stok = $arr_stok[$val["kode_brg"]][count($arr_stok[$val["kode_brg"]])-1]["stok"];
																			
																
                if ($val["jumlah_kirim"] > $stok)
                {
                    $ok=false;
                    break;
                }
																
                $coaid = $arr_stok[$val["kode_brg"]][0]["coa_inv"];         
                
                //1 = dari pengirim bray!!!!! 2 = dari penerima bray!!!!!
                for ($stat = 1; $stat <=2; $stat++)
                {                    
                    unset($jumlah_kirim);
                    $jumlah_kirim = $val["jumlah_kirim"];
                    
										// untuk mengurangi stok di gudang supplier										
                    $rec["gltid"] = $gltid;
                    //$base->dbGetOne("select nextval('spb_gudang_kecil_d_kode_po_d_seq') as kode");
                    $rec["gttid"] = 52;
                    
                    $rec["coaid"] = $coaid ? $coaid : 0;
                                                            
                    $rec["kode_satuan"] = $val["kode_satuan"];
                        
                    $rec["detailnote"] ="GTRN BRG#{$val["kode_brg"]} {$ket}";
                    $rec["modify_id"] = $_SESSION['userdata']->pid;
                    $rec["create_id"] = $_SESSION['userdata']->pid;
                    $rec["trans_date"] = $tgl1;
                    $rec["gcid"] = 1;
                    $rec["kode_brg"] = $val["kode_brg"];
                                            
                    $rec["reff_code"] = $record['reff_code'];
                    $rec["coid"] = $this->get_var('coid');
																				
                    $rec["other_reff_code"] = $val["kode_spbgk"] ? $val["kode_spbgk"] : 0;
										
										// untuk menambah stok di gudang farmasi cukup 1 row aja, jgn lupa tanggal exp nya baru sesuai inputan
										
										$rec_in_gd = array();
										$rec_in_gd = $rec;
										$exp_baru = $exp[$key];
										
                    foreach ($arr_stok[$val["kode_brg"]] as $key2=>$val2)
                    {
                        if (!$ok) 
                        {
                            $this->page_msg = str_replace("\n","",addslashes("Error: ".$base->db->errorMsg()." $sql"));
                            $base->db->rollbackTrans();
                            return $this->sub_add_terima_retur_supplier($base);
                            
                            break;
                        }
                        
                        if ($jumlah_kirim <= 0)
                        {
                            break;
                        }
                    
                        $temp = $jumlah_kirim;
                        $jumlah_kirim = $jumlah_kirim - $val2["vol"];
                        
                        if ($jumlah_kirim<=0)
                        {
                            $kirim = $temp;
                        }           
                        else
                        {
                            $kirim = $val2["vol"];
                        }                                                         
                        
                        $val["subtotal"] = $val["harga"] * $kirim;
                        $rec["reff_date"] = $val2["reff_date"];
                        
                        if ($stat==1)
                        {
                            $rec["vol"] = -($kirim);
                            $rec["credit"] = $val["subtotal"];
                            $rec["credit_curr"] = $val["subtotal"];
                            $rec["kode_gk"] = $kode_gk_asal;
                            $rec["reff_kode_gk"] = $kode_gk;
                            $rec["reff_id"] = $val2["stock_id"];
														$rec["other_code"] = $val2["other_code"];
														$rec["other_text"] = $val2["other_text"];
                        }
                        else if($stat==2)
                        {
                            $rec_in_gd["vol"] += ($kirim);
                            $rec_in_gd["debet"] += $val["subtotal"];
                            $rec_in_gd["debet_curr"] += $val["subtotal"];
                            $rec_in_gd["reff_kode_gk"] = $kode_gk_asal;
                            $rec_in_gd["kode_gk"] = $kode_gk;
                            $rec_in_gd["reff_id"] = $val2["stock_id"];
														$rec_in_gd["reff_date"] = $exp_baru;
														$rec_in_gd["other_code"] = $nofaktur;
														$rec_in_gd["other_text"] = $batch[$key];
                        }                       
                        
												if($stat==1)
												{
													$sql = "SELECT * FROM gl_transdetail WHERE gltdid=-999";
													$rs = $base->dbquery($sql);
                        	$sql = $base->db->getInsertSQL($rs,$rec);																										
                        	$ok = $base->dbquery($sql);
												}
                    }                    
                    
										if($stat==2)
										{
											$sql = $base->db->getInsertSQL($rs,$rec_in_gd);			
											$ok = $base->dbquery($sql); 		
										}	       
										
                    $rec="";
                    unset($rec);   
										$rec_in_gd = "";
                    unset($rec_in_gd);                                                        
                }
			$sql_posted = "UPDATE gl_trans SET is_posted = 't' WHERE gltid = ".$gltid;
                        if($ok) $ok = $base->dbquery($sql_posted);
																
								if($base->dg->debug == true)
								{
                    $base->db->rollbackTrans();
										die('DEBUG : TEST PENERIMAAN');
								}
								
                if ($ok)
                {
                    
                    $base->db->commitTrans();
										
                    $tpl = $base->getMessagePage($base->getLang('Pemesanan Sudah Diproses. Please Wait...'));
                    $_SESSION['input_brg'] = '';
                    unset($_SESSION['input_brg']);
                    return $this->sub_terima_retur_supplier($base);
                }
                else
                {
                    $this->page_msg = str_replace("\n","",addslashes("Error: ".$base->db->errorMsg()." $sql"));
                    $base->db->rollbackTrans();
                    return $this->sub_add_terima_retur_supplier($base);
                }
                
                $this->tpl = $tpl;
            }
        }
        else
        {
                    return $this->sub_farmasi_new_retur_supplier($base);
        }
        
    } /*}}}*/
		
  function sub_terima_retur_tukar_act_newdata(&$base) /*{{{*/
	{
    //$base->db->debug = true;
    //
    //echo "<pre>";
    //print_r($_SESSION);
    //print_r($this->P);
    //print_r($this->Q);
    //exit;
    return $this->sub_retur_tukar_act_newdata($base, true);
        
    } /*}}}*/
		
		
	function sub_farmasi_outstanding_retur_supplier($base) /*{{{*/
	{
			$dt = new dateparse;
	   //$base->db->debug = true;
	    $tpl = $base->_get_tpl('farmasi_outstanding_retur_supplier.html');
    	$tpl->defineDynamicBlock('row'); 
        
        $cari = $this->get_var("keyw");
        $no_faktur = $this->get_var("no_faktur");
        $no_batch = $this->get_var("no_batch");
				
        $coid = $this->get_var("coid");
        				
        $sql_supp = "SELECT  nama_supp, coid
                     FROM mst_supplier
										 ORDER BY nama_supp";
        $rs_supp = $base->dbquery($sql_supp);
        
        $tpl->assign("COMBOSUPP", $rs_supp->getMenu2('coid',$coid,true,false,0,"class='textbox' id='coid' ") );  
				
				$tpl->assign(array(
						'TITLE' => $base->getLang('Outstanding Retur Supplier'),
						'Nama Item' => $base->getLang('Nama Item'),
						'SUPPLIER' =>$base->getLang('Supplier'),
						'No Surat Jalan / Faktur' => $base->getLang('No Surat Jalan / Faktur'),
						'Tanggal' => $base->getLang('Tanggal<br>Retur'),
						'Kode Item' => $base->getLang('Kode Item'),
						'Nama Item' => $base->getLang('Nama Item'),
						'Retur' => $base->getLang('Retur'),
						'No SJ / Faktur' => $base->getLang('No SJ / Faktur'),
						'No Batch' => $base->getLang('No Batch'),
						'JUMLAH' => $base->getLang('Jumlah'),
						'Retur' => $base->getLang('Retur'),
						'Terima' => $base->getLang('Terima'),
						'Sisa' => $base->getLang('Sisa'),
						'Satuan' => $base->getLang('Satuan'),
						'Cari' => $base->getLang('Cari'),
						'KEYW' => $cari,
						'OFAKTUR' => $no_faktur,
						'OBATCH' => $no_batch,
						
				));
         											        
        if ($cari != "")
        {
            $addsql = " AND (b.kode_brg||b.nama_brg) ILIKE '%{$cari}%'";
        }
        
				if($no_faktur != '')
				{
					$sql_cari = " AND lower(a.other_code) LIKE '%".$no_faktur."%' ";
				}
				
				if($no_batch != '')
				{
					$sql_cari .= " AND lower(a.other_text) LIKE '%".$no_batch."%' ";
				}
				
				if($coid!='')
					$sql_cari .= " AND a.coid = ".$coid." ";
				
        if ($cari != "" or $no_faktur != '' or $no_batch != '' or $coid != '')
        {
        
            $sql_getstok = "SELECT a.*,b.nama_brg,b.kode_satuan, c.nama_supp
                             FROM   (SELECT    a.coid,MIN(a.trans_date) as trans_date,a.other_code as no_faktur, a.other_text as no_batch, a.kode_brg,a.kode_gk,
																							 MAX(a.debet / a.vol) as harga_satuan,
                                                                                             SUM(CASE WHEN a.vol > 0 THEN
                            																 				(a.vol * get_isikecil(a.kode_brg,a.kode_satuan))
																									 ELSE
																									 		0
																									 END) AS retur,
																							 SUM(CASE WHEN a.vol < 0 THEN
																							 				(-1 * a.vol * get_isikecil(a.kode_brg,a.kode_satuan))
																									 ELSE
																									 		0
																									 END) AS terima,
																							 SUM(a.vol*get_isikecil(a.kode_brg,a.kode_satuan)) AS sisa
																				FROM gl_transdetail a
																				WHERE a.gttid IS NOT NULL AND a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL 
																							AND a.reff_date IS NOT NULL 
																							AND a.kode_satuan IS NOT NULL
																							AND a.other_code IS NOT NULL
																							AND a.kode_gk='-2' 
																							".$sql_cari."
																				GROUP BY a.coid,a.other_code,a.kode_brg,a.kode_gk,a.other_text) a, 
																				mst_barang b,
																				mst_supplier c
														WHERE a.kode_brg=b.kode_brg  
																	AND a.coid = c.coid
																	".$sql_add."
																	and a.sisa > 0
														ORDER BY b.nama_brg";
                                  
						//echo '<pre>'.$sql_getstok.'</pre>';
    		
            $p = new TeraNavbar($base);
            $p->show_page_num=false;
            $rs = $p->Execute($sql_getstok,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
            $l= "";
            $links = $p->getlinks("all","on");
        
            if(!$rs->EOF)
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
            
            $d = new dateparse;
            $no = 1;
            while (!$rs->EOF)
            {
                $tpl->assignDynamic('row',array(
					"VTRANSDATE" => $dt->dbtstamp2string($rs->fields["trans_date"]),
					"VSUPPLIER" => $rs->fields["nama_supp"],
					"VKODE" => $rs->fields["kode_brg"],
					"VNAMA" => $rs->fields["nama_brg"],
					"VFAKTUR" => $rs->fields["no_faktur"],
					"VBATCH" => $rs->fields["no_batch"],
					"VSAT" => $rs->fields["kode_satuan"],
					"VRETUR" => $rs->fields["retur"],
					"VTERIMA" => $rs->fields["terima"],
					"VSISA" => $rs->fields["sisa"],
					"VHARGA" => $rs->fields["harga_satuan"],
                ));
                
                $tpl->parseConcatDynamic('row');
                $no++;
                $rs->movenext();
            }
        
        }
        else
        {
            $tpl->assign('row','');
            $tpl->assign('PREVNEXT','');
        }
     
        $this->tpl = $tpl;
    } /*}}}*/
	
	
	function sub_retur_potong_utang_old($base) /*{{{*/
	{
		
    	#$base->db->debug = true;
		$tpl = $base->_get_tpl('farmasi_list_retur_potong_utang.html');
		$tpl->defineDynamicBlock('row');
		//$tpl2->defineDynamicBlock('row2');
		$cari = $this->get_var('search');
        $xls = $this->get_var('xls');
        $tgl1 		= $this->get_var('tgl1',date('d-m-Y'));
        $tgl2		= $this->get_var('tgl2',date('d-m-Y'));
        $pemesan    = $this->get_var('pemesan');
        $brg  		= $this->get_var('brg');
        $coid  		= $this->get_var('coid');
        				
        $tpl->assign("ALERTS","");
        
        if ($this->get_var('xls') == 'yes')
        {
          $tpl->defineDynamicBlock(array('row','xlshide'));
          $tpl->Assign('xlshide','');
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename=retur_potong_utang.xls');
    
          $filename   = $base->kcfg['basedir']."/images/style.css";
          $fd     = fopen ($filename, "r");
          $css    = fread ($fd, filesize ($filename));
          fclose ($fd);
          $filename   = $base->kcfg['basedir']."assets/styles/reset.css";
          $fd     = fopen ($filename, "r");
          $css    .= fread ($fd, filesize ($filename));
          fclose ($fd);
          $filename   = $base->kcfg['basedir']."assets/styles/frame.css";
          $fd     = fopen ($filename, "r");
          $css    .= fread ($fd, filesize ($filename));
          fclose ($fd);
          $newtpl = $base->_get_tpl('one_var.html');
          $newtpl->assign('ONE'  , '<html><head><style>'.$css.'</style></head><body>');
          $newtpl->parseConcat();
        }
        else if ($this->get_var('delete') == 'delete')
        {
            $gltid = $this->get_var('gltid');
            
            $kdbrg = $this->get_var('kodebrg');
            
            $gk = $this->get_var('kode_gk','1');
            
            $gltdid = trim($base->dbGetOne("SELECT array(SELECT gltdid FROM gl_transdetail WHERE gltid=$gltid)"),'{}');
            
			 $sql_1 = "SELECT * from gl_transdetail a WHERE  
						a.gttid_type=20
						--AND a.kode_brg='{$kdbrg}' 
						AND a.gttid IN(6,28) 
						--AND a.reff_id={$gltdid} 
						AND a.reff_id IN ({$gltdid}) 
						LIMIT 1"; 
			/*		
            $sql_1 = "SELECT * from
                         gl_transdetail a JOIN gl_transdetail b
                          ON (b.kode_brg='{$kdbrg}' AND b.vol<0 AND b.kode_gk={$gk} 
                          		AND b.reff_id=a.gltdid
                        		AND b.kode_satuan IS NOT NULL 
                                AND b.reff_date IS NOT NULL 
                                AND b.kode_brg IS NOT NULL
                        		AND b.kode_gk IS NOT NULL 
                                AND b.kode_satuan IS NOT NULL)
                        WHERE a.kode_brg='{$kdbrg}' AND a.kode_gk={$gk}
                        	AND a.gltid={$gltid}
                            AND a.vol >= 0
                            AND a.reff_date IS NOT NULL  AND a.kode_brg IS NOT NULL
                            AND b.kode_gk IS NOT NULL AND a.kode_satuan IS NOT NULL
                        LIMIT 1
                        ";*/
						
			//die($sql_1);
            $rs_1 = $base->dbquery($sql_1);

            if ($rs_1->fields["gltdid"])
            {
                $ada = true;
            }

            if ($ada)
            {       
                $alert = "alert('Transaksi tidak bisa dihapus.\\nKarena stok barang sudah digunakan untuk pemotong hutang');";
                $alert .= "location.replace(\"?mod=farmasi_retur_supplier&cmd=retur_potong_utang&xls=&tgl1={$tgl1}&tgl2={$tgl2}&brg={$brg}&pemesan={$pemesan}&search=Search&".MYSID."\")";
                $tpl->assign("ALERTS",$alert);
            }
            else
            {
                $base->dbquery("BEGIN");
                $base->dbquery($this->lock_sql);
                
				/*
                $sql = "DELETE FROM gl_transdetail
                        WHERE gltid={$gltid}
                        AND kode_brg='{$kdbrg}'";
                $result=$base->dbquery($sql);
                
                $sql_s = "SELECT gltid FROM gl_transdetail WHERE gltid={$gltid} LIMIT 1";
                $rs_s = $base->dbquery($sql_s);
                
                if ($rs_s->fields['gltid']=="")
                {
                    $sql = "DELETE FROM gl_trans
                            WHERE gltid={$gltid}";
                    $result=$base->dbquery($sql);
                } */
				
				$base->dbquery("SELECT reverse_journal_by_gltid($gltid)");                
								
                $base->dbquery("COMMIT");
                
                if ($result)
                {
                    header("Location:".$_SERVER["HTTP_REFERER"]);
                }
            }
        }
        else
        {
          $tpl->defineDynamicBlock(array('row'));
        }
        
        
        $title = "Retur Potong Utang";
        
        $sql_supp = "SELECT  nama_supp, coid
                     FROM mst_supplier
					 ORDER BY nama_supp";
        $rs_supp = $base->dbquery($sql_supp);
        
        $tpl->assign("COMBOSUPP", $rs_supp->getMenu2('coid',$coid,true,false,0,"class='textbox' id='coid' ") );   
		
				$tpl->assign(array(
							 'VCAMP' =>$vcamp,
							 'VCPR' =>$vcpr,
							 'VMOD' => $vmod,
							 'VFROM' => $from,
							 'barang' => $base->getLang('Barang'),
							 'tanggal' => $base->getLang('Tanggal'),
							 'tgl1'   => $tgl1,
							 'tgl2'   => $tgl2,
							 'brg'    => $brg,
							 'pemesan'=> $pemesan,
							 'nama_user' => $base->getLang('Petugas Retur'),
							 'TITLE' => $base->getLang($title),
							 'ITEM' => $base->getLang('Nama barang'),
							 'TANGGAL' => $base->getLang('Tanggal'),
							 'ITEM' => $base->getLang('Nama barang'),
							 'KODE' => $base->getLang('Kode Retur'),
							 'PETUGAS' => $base->getLang('Petugas<br>Retur'),
							 'JUMLAH' => $base->getLang('Jumlah<br>Retur'),
							 'Supplier' => $base->getLang('Supplier'),
							 'PENERIMA' => $base->getLang('Supplier'),
							 'NO' => $base->getLang('no'),
							 'FUNGSI' => $base->getLang('Fungsi'),
							 'ONCLICK' => 'onClick="location.replace(\'?mod=farmasi_retur_supplier&cmd=add_retur_potong_utang&mode=firstload&from='.$from.'&'.MYSID.'\')"',
                                         
        ));
        
        if ($cari == "Search" || $xls == 'yes')
        {
            if ($tgl1 != '' && $tgl2 != '')
            {
              $addsql .= " AND DATE(a.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2')";
            }
            elseif ($tgl1 != '')
            {
              $addsql .= " AND DATE(a.trans_date) = DATE('$tgl1')";
            }
            
            if ($pemesan != "")
            {
                $addsql .= " AND e.name_real LIKE '%$pemesan%'";
            }
            
            if ($brg != "")
            {
                $addsql .= " AND (lower(b.kode_brg) LIKE lower('%$brg%') OR lower(b.nama_brg) LIKE lower('%$brg%'))";
            }
						
            if ($coid != "")
            {
                $addsql .= " AND a.coid = ".$coid." ";
            }
        }
    
        
        if ($cari == "Search" || $xls == 'yes')
        {                                
            $sql = "SELECT a.kode_brg,a.gltid,a.reff_kode_gk, a.gltdid,
                            a.kode_satuan,a.reff_code,a.trans_date,
                            b.nama_brg, 
							g.nama_supp as supplier,
                            e.name_real as login_name, f.reff_code as kode_spbgk,
                            SUM(a.vol) as vol
                    FROM gl_transdetail a, 
                         mst_barang b,
                         person e,
						 gl_trans f,
						 mst_supplier g
                     WHERE a.vol>0
                        AND a.gttid=56
                        AND a.kode_brg=b.kode_brg
                        AND a.modify_id=e.pid
						AND a.gltid = f.gltid						
						AND a.coid = g.coid
						/*AND a.kode_gk = 1*/
                        {$addsql}
                    GROUP BY a.kode_brg,a.gltid,a.reff_kode_gk, a.gltdid, 
                            a.kode_satuan,a.reff_code,a.trans_date,
                            b.nama_brg, 
							g.nama_supp,
                            e.name_real, f.reff_code
                    ORDER BY a.trans_date DESC";
            //echo($sql);
    		if(!empty($this->P))	$arr=$this->P;
    		else if(!empty($this->Q))	$arr=$this->Q;
    		foreach($arr as $k => $v){
    	      		if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
    	  	}  
    		$link .= $add_link;
    	 	global $QUERY_STRING;
    	 	$QUERY_STRING = $link; 
    		
    		$p = new TeraNavbar($base,'row');
    		$p->show_page_num=false;
				$maxnum = $base->kcfg['maxnum'];
            
				if ($this->get_var('xls') == 'yes')
				{
						 $rs = $base->dbquery($sql); //ngga ada paging
				}
				else
				{
						$rs = $p->Execute($sql,($maxnum),($maxnum));
				}
            
    		$l = "";
    		$links = $p->getlinks("all", "on");
    		for ($y = 0; $y < count($links); $y++)
    		{
    			$l .= $links[$y] . "&nbsp;&nbsp;";
    		}
    		$tpl->assign('PREVNEXT',$l);
    		if($rs->EOF)
    		{
    			$tpl->assign('row','<tr><td align="left" colspan="11">Tidak ada data</td></tr>');
    		} 
    		$no=1*$arr['row']*$maxnum;
    		$det=0;
            $d = new dateparse;
    		$reff_code ='';	
			
            /*Koding opoooo iki le.... le, piye tohhh, masa semua yg ada dilist ga boleh dihapus kalo ada salah satu yg dah dipake, btw byk looping coyy :P
            $arr_gltdid = '';
			
			while(!$rs->EOF) {
				$arr_gltdid = $rs->fields['gltdid'].','.$arr_gltdid;
				$rs->moveNext();
			}
			$rs->moveFirst();
			$arr_gltdid = $arr_gltdid.'0';
			*/
    		while(!$rs->EOF)
    		{
    			$fungsi="<a href='#'><img border='0' src='images/icns/edit.gif' onClick=\"confirm_fungtion('?mod=farmasi_add_penerimaan_obat_alkes&act=2&id=".$rs->fields['gltid']."','2');\"></a>";
    			$fungsi='';
				$no++;
    			
                $det++;
    			if ($rs->fields['coaid_ap']!="")$coa_name=$base->dbGetOne(" select coaname from gl_coa a where coaid=".$rs->fields['coaid_ap']);
    	
				//var_dump($reff_code.'='.$rs->fields['reff_code']);				
				
				
				if ($reff_code == $rs->fields['reff_code']) {
					$del = "";
				}
				elseif ($reff_code != $rs->fields['reff_code']){ 
					$del = "?mod=farmasi_retur_supplier&cmd=retur_potong_utang&delete=delete&gltid={$rs->fields['gltid']}&kodebrg=".($rs->fields['kode_brg'])."&kode_gk={$rs->fields['reff_kode_gk']}&brg={$brg}&tgl1={$tgl1}&tgl2={$tgl2}&pemesan={$pemesan}&gltdid={$arr_gltdid}&".MYSID;
					$del = "<a id=\"del\" href='{$del}'>[delete]</a>"; 
				}
				 $reff_code = $rs->fields['reff_code'];
                $tpl->assignDynamic('row',array(
                    'VNO'       => $no,
					'GLTID'     => $rs->fields['gltid'],
                    'VKODE'     => $rs->fields['reff_code']."-RSGK",
                    'VSPBGK'    => $rs->fields['kode_spbgk'],
                    'VPETUGAS'  => $rs->fields['login_name'],
					'VTANGGAL'  => $d->dbtstamp2string($rs->fields['trans_date']),
                    'VSPB'      => $rs->fields['kode_brg']." :: ".$rs->fields['nama_brg'],
                    'VPENERIMA' => $rs->fields['supplier'],
                    'VPENGIRIM' => $rs->fields['pengirim'],
                    'VJUMLAH'   => trim($rs->fields['vol']*1, "-")."&nbsp;".$rs->fields['kode_satuan'],
                    'VJMLREQ'   => $rs->fields['banyak'] ? $rs->fields['banyak']." ".$rs->fields['kode_satuan'] : "", 
                    'VFUNGSI'   => $del,
                    //'SID'  => MYSID,
                  ));
				  
				 
          
    			$tpl->parseConcatDynamic('row');
    			$rs->movenext();
    		}
        
        }
        else
        {
            $tpl->assign('row','');
            $tpl->assign("PREVNEXT"," ");
        }
        
         if ($this->get_var('xls') == 'yes')
        {
              $tpl->assign("PREVNEXT"," ");  
              $newtpl->assign("PREVNEXT"," ");  
              $newtpl->assign('ONE',$tpl,'template');
              $newtpl->parseConcat();
              $newtpl->assign('ONE','</body></html>');
              $newtpl->parseConcat();
              $newtpl->echoParsedPage();
              exit;
        }
        
		$tpl->assign('JUM',$det);
		$this->tpl = $tpl;
	} /*}}}*/
	
	function sub_retur_potong_utang($base) /*{{{*/
	{
		
    	//$base->db->debug = true;
		$tpl = $base->_get_tpl('farmasi_list_retur_potong_utang.html');
		$tpl->defineDynamicBlock('row');
		//$tpl2->defineDynamicBlock('row2');
		$cari = $this->get_var('search');
        $xls = $this->get_var('xls');
        $tgl1 		= $this->get_var('tgl1',date('d-m-Y'));
        $tgl2		= $this->get_var('tgl2',date('d-m-Y'));
        $pemesan    = str_replace("'","''",$this->get_var('pemesan'));
        $brg  		= str_replace("'","''",$this->get_var('brg'));
        $coid  		= $this->get_var('coid');
        				
        $tpl->assign("ALERTS","");
        
        if ($this->get_var('xls') == 'yes')
        {
          $tpl->defineDynamicBlock(array('row','xlshide'));
          $tpl->Assign('xlshide','');
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename=retur_potong_utang.xls');
    
          $filename   = $base->kcfg['basedir']."/images/style.css";
          $fd     = fopen ($filename, "r");
          $css    = fread ($fd, filesize ($filename));
          fclose ($fd);
          $filename   = $base->kcfg['basedir']."assets/styles/reset.css";
          $fd     = fopen ($filename, "r");
          $css    .= fread ($fd, filesize ($filename));
          fclose ($fd);
          $filename   = $base->kcfg['basedir']."assets/styles/frame.css";
          $fd     = fopen ($filename, "r");
          $css    .= fread ($fd, filesize ($filename));
          fclose ($fd);
          $newtpl = $base->_get_tpl('one_var.html');
          $newtpl->assign('ONE'  , '<html><head><style>'.$css.'</style></head><body>');
          $newtpl->parseConcat();
        }
        else if ($this->get_var('delete') == 'delete')
        {
            $gltid = $this->get_var('gltid');
            
            $kdbrg = $this->get_var('kodebrg');
            
            $gk = $this->get_var('kode_gk','1');
            
            $gltdid = trim($base->dbGetOne("SELECT array(SELECT gltdid FROM gl_transdetail WHERE gltid=$gltid)"),'{}');
            
			 $sql_1 = "SELECT * from gl_transdetail a WHERE  
						a.gttid_type=20
						--AND a.kode_brg='{$kdbrg}' 
						AND a.gttid IN(6,28) 
						--AND a.reff_id={$gltdid} 
						AND a.reff_id IN ({$gltdid}) 
						LIMIT 1"; 
			/*		
            $sql_1 = "SELECT * from
                         gl_transdetail a JOIN gl_transdetail b
                          ON (b.kode_brg='{$kdbrg}' AND b.vol<0 AND b.kode_gk={$gk} 
                          		AND b.reff_id=a.gltdid
                        		AND b.kode_satuan IS NOT NULL 
                                AND b.reff_date IS NOT NULL 
                                AND b.kode_brg IS NOT NULL
                        		AND b.kode_gk IS NOT NULL 
                                AND b.kode_satuan IS NOT NULL)
                        WHERE a.kode_brg='{$kdbrg}' AND a.kode_gk={$gk}
                        	AND a.gltid={$gltid}
                            AND a.vol >= 0
                            AND a.reff_date IS NOT NULL  AND a.kode_brg IS NOT NULL
                            AND b.kode_gk IS NOT NULL AND a.kode_satuan IS NOT NULL
                        LIMIT 1
                        ";*/
						
			//die($sql_1);
            $rs_1 = $base->dbquery($sql_1);

            if ($rs_1->fields["gltdid"])
            {
                $ada = true;
            }

            if ($ada)
            {       
                $alert = "alert('Transaksi tidak bisa dihapus.\\nKarena stok barang sudah digunakan untuk pemotong hutang');";
                $alert .= "location.replace(\"?mod=farmasi_retur_supplier&cmd=retur_potong_utang&xls=&tgl1={$tgl1}&tgl2={$tgl2}&brg={$brg}&pemesan={$pemesan}&search=Search&".MYSID."\")";
                $tpl->assign("ALERTS",$alert);
            }
            else
            {
              $sql = "SELECT DISTINCT kode_brg,kode_gk,DATE(trans_date) AS trans_date FROM gl_transdetail WHERE gltid=$gltid AND vol<0";
              $rs = $base->dbquery($sql);
              $inkdbrg = '';
              while (!$rs->EOF)
              {
                if ($inkdbrg != '') $inkdbrg .= ",";

                $inkdbrg .= "'". $rs->fields['kode_brg'] . "'";
                if ($rs->fields['kode_gk'] != '') $kode_gk = $rs->fields['kode_gk'];
                $trans_date = $rs->fields['trans_date'];
                $rs->moveNext();
              }

              $base->db->beginTrans();
              # $this->_lock_sql($base, $kode_gk);
              $base->dbquery($this->_new_lock_sql_gk($base,$kode_gk));
				      $ok = $base->dbquery("SELECT reverse_journal_by_gltid($gltid)");                
              if ($ok) $base->dbquery("SELECT refresh_inventory_daily('$trans_date','$trans_date',$kode_gk, ARRAY[$inkdbrg])");
              if ($ok && ($base->db->debug == false)) $base->db->commitTrans();
              else
              {
                $base->db->rollbackTrans();
                die($base->db->errorMsg());
              }
								
                
                if ($result)
                {
                    header("Location:".$_SERVER["HTTP_REFERER"]);
                }
            }
        }
        else
        {
          $tpl->defineDynamicBlock(array('row'));
        }
        
        
        $title = "Retur Potong Utang";
        
        $sql_supp = "SELECT  nama_supp, coid
                     FROM mst_supplier
					 ORDER BY nama_supp";
        $rs_supp = $base->dbquery($sql_supp);
        
        $tpl->assign("COMBOSUPP", $rs_supp->getMenu2('coid',$coid,true,false,0,"class='textbox' id='coid' ") );   
		
				$tpl->assign(array(
							 'VCAMP' =>$vcamp,
							 'VCPR' =>$vcpr,
							 'VMOD' => $vmod,
							 'VFROM' => $from,
							 'barang' => $base->getLang('Barang'),
							 'tanggal' => $base->getLang('Tanggal'),
							 'tgl1'   => $tgl1,
							 'tgl2'   => $tgl2,
							 'brg'    => $this->get_var("brg"),
							 'pemesan'=> $this->get_var("pemesan"),
							 'nama_user' => $base->getLang('Petugas Retur'),
							 'TITLE' => $base->getLang($title),
							 'ITEM' => $base->getLang('Nama barang'),
							 'TANGGAL' => $base->getLang('Tanggal'),
							 'ITEM' => $base->getLang('Nama barang'),
							 'KODE' => $base->getLang('Kode Retur'),
							 'PETUGAS' => $base->getLang('Petugas<br>Retur'),
							 'JUMLAH' => $base->getLang('Jumlah<br>Retur'),
							 'Supplier' => $base->getLang('Supplier'),
							 'PENERIMA' => $base->getLang('Supplier'),
							 'NO' => $base->getLang('no'),
							 'FUNGSI' => $base->getLang('Fungsi'),
							 'ONCLICK' => 'onClick="location.replace(\'?mod=farmasi_retur_supplier&cmd=add_retur_potong_utang&mode=firstload&from='.$from.'&'.MYSID.'\')"',
                                         
        ));
        
        if ($cari == "Search" || $xls == 'yes')
        {
            if ($tgl1 != '' && $tgl2 != '')
            {
              $addsql .= " AND DATE(a.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2')";
            }
            elseif ($tgl1 != '')
            {
              $addsql .= " AND DATE(a.trans_date) = DATE('$tgl1')";
            }
            
            if ($pemesan != "")
            {
                $addsql .= " AND e.name_real LIKE '%$pemesan%'";
            }
            
            if ($brg != "")
            {
                $addsql .= " AND (lower(b.kode_brg) LIKE lower('%$brg%') OR lower(b.nama_brg) LIKE lower('%$brg%'))";
            }
						
            if ($coid != "")
            {
                $addsql .= " AND a.coid = ".$coid." ";
            }
        }
    
        
        if ($cari == "Search" || $xls == 'yes')
        {                                
            $sql = "SELECT a.kode_brg,a.gltid,a.reff_kode_gk, a.gltdid,
                            a.kode_satuan,a.reff_code,a.trans_date,
                            b.nama_brg, 
							g.nama_supp as supplier,
                            e.name_real as login_name, f.reff_code as kode_spbgk,
                            SUM(a.vol) as vol
                    FROM gl_transdetail a, 
                         mst_barang b,
                         person e,
						 gl_trans f,
						 mst_supplier g
                     WHERE a.vol>0
                        AND a.gttid=56
                        AND a.kode_brg=b.kode_brg
                        AND a.modify_id=e.pid
						AND a.gltid = f.gltid						
						AND a.coid = g.coid
						/*AND a.kode_gk = 1*/
                        {$addsql}
                    GROUP BY a.kode_brg,a.gltid,a.reff_kode_gk, a.gltdid, 
                            a.kode_satuan,a.reff_code,a.trans_date,
                            b.nama_brg, 
							g.nama_supp,
                            e.name_real, f.reff_code
                    ORDER BY a.trans_date DESC";
            //echo($sql);
    		if(!empty($this->P))	$arr=$this->P;
    		else if(!empty($this->Q))	$arr=$this->Q;
    		foreach($arr as $k => $v){
    	      		if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
    	  	}  
    		$link .= $add_link;
    	 	global $QUERY_STRING;
    	 	$QUERY_STRING = $link; 
    		
    		$p = new TeraNavbar($base,'row');
    		$p->show_page_num=false;
				$maxnum = $base->kcfg['maxnum'];
            
				if ($this->get_var('xls') == 'yes')
				{
						 $rs = $base->dbquery($sql); //ngga ada paging
				}
				else
				{
						$rs = $p->Execute($sql,($maxnum),($maxnum));
				}
            
    		$l = "";
    		$links = $p->getlinks("all", "on");
    		for ($y = 0; $y < count($links); $y++)
    		{
    			$l .= $links[$y] . "&nbsp;&nbsp;";
    		}
    		$tpl->assign('PREVNEXT',$l);
    		if($rs->EOF)
    		{
    			$tpl->assign('row','<tr><td align="left" colspan="11">Tidak ada data</td></tr>');
    		} 
    		$no=1*$arr['row']*$maxnum;
    		$det=0;
            $d = new dateparse;
    		$reff_code ='';	
			
            /*Koding opoooo iki le.... le, piye tohhh, masa semua yg ada dilist ga boleh dihapus kalo ada salah satu yg dah dipake, btw byk looping coyy :P
            $arr_gltdid = '';
			
			while(!$rs->EOF) {
				$arr_gltdid = $rs->fields['gltdid'].','.$arr_gltdid;
				$rs->moveNext();
			}
			$rs->moveFirst();
			$arr_gltdid = $arr_gltdid.'0';
			*/
    		while(!$rs->EOF)
    		{
    			$fungsi="<a href='#'><img border='0' src='images/icns/edit.gif' onClick=\"confirm_fungtion('?mod=farmasi_add_penerimaan_obat_alkes&act=2&id=".$rs->fields['gltid']."','2');\"></a>";
    			$fungsi='';
				$no++;
    			
                $det++;
    			if ($rs->fields['coaid_ap']!="")$coa_name=$base->dbGetOne(" select coaname from gl_coa a where coaid=".$rs->fields['coaid_ap']);
    	
				//var_dump($reff_code.'='.$rs->fields['reff_code']);				
				
				
				if ($reff_code == $rs->fields['reff_code']) {
					$del = "";
				}
				elseif ($reff_code != $rs->fields['reff_code']){ 
					$del = "?mod=farmasi_retur_supplier&cmd=retur_potong_utang&delete=delete&gltid={$rs->fields['gltid']}&kodebrg=".($rs->fields['kode_brg'])."&kode_gk={$rs->fields['reff_kode_gk']}&brg={$brg}&tgl1={$tgl1}&tgl2={$tgl2}&pemesan={$pemesan}&gltdid={$arr_gltdid}&".MYSID;
					$del = "<a id=\"del\" href='{$del}'>[delete]</a>"; 
				}
				 $reff_code = $rs->fields['reff_code'];
                $tpl->assignDynamic('row',array(
                    'VNO'       => $no,
					'GLTID'     => $rs->fields['gltid'],
                    'VKODE'     => $rs->fields['reff_code']."-RSGK",
                    'VSPBGK'    => $rs->fields['kode_spbgk'],
                    'VPETUGAS'  => $rs->fields['login_name'],
					'VTANGGAL'  => $d->dbtstamp2string($rs->fields['trans_date']),
                    'VSPB'      => $rs->fields['kode_brg']." :: ".$rs->fields['nama_brg'],
                    'VPENERIMA' => $rs->fields['supplier'],
                    'VPENGIRIM' => $rs->fields['pengirim'],
                    'VJUMLAH'   => trim($rs->fields['vol']*1, "-")."&nbsp;".$rs->fields['kode_satuan'],
                    'VJMLREQ'   => $rs->fields['banyak'] ? $rs->fields['banyak']." ".$rs->fields['kode_satuan'] : "", 
                    'VFUNGSI'   => $del,
                    //'SID'  => MYSID,
                  ));
				  
				 
          
    			$tpl->parseConcatDynamic('row');
    			$rs->movenext();
    		}
        
        }
        else
        {
            $tpl->assign('row','');
            $tpl->assign("PREVNEXT"," ");
        }
        
         if ($this->get_var('xls') == 'yes')
        {
              $tpl->assign("PREVNEXT"," ");  
              $newtpl->assign("PREVNEXT"," ");  
              $newtpl->assign('ONE',$tpl,'template');
              $newtpl->parseConcat();
              $newtpl->assign('ONE','</body></html>');
              $newtpl->parseConcat();
              $newtpl->echoParsedPage();
              exit;
        }
        
		$tpl->assign('JUM',$det);
		$this->tpl = $tpl;
	} /*}}}*/
	
  function sub_add_retur_potong_utang($base) /*{{{*/
	{
	    $tpl = $base->_get_tpl('farmasi_add_retur_potong_utang.html');
    	$tpl->defineDynamicBlock('row');
        #$base->db->debug =1;        
        $mode = $this->get_var("mode");
        $num = $this->get_var("num");
				
        $coid = $this->get_var("coid");
				
        $tgl1 = $this->get_var('tgl1',date('d-m-Y'));
        $ket = $this->get_var("keterangan");
        $jml_kirim = $this->get_var("jml_kirim");
        
        $kode_brg = $this->get_var("kode_brg");
        $gltdid = $this->get_var("gltdid");
        $kode_gk = $this->get_var('kode_gk','1');
        
        $title = "Tambah Retur Potong Utang ke Supplier";
			
				$from = $this->get_var('from');
				
				$vmod = 'farmasi_retur_supplier';		
				$disp = '';		
				
        if ($_SESSION['userdata']->is_admin)
        {
            $tpl->assign("READONLY", "readonly");
            $tpl->assign("DATEPICK" , "<img src=\"images/date_picker.gif\" width=\"16\"  align=\"top\" onclick=\"return showCalendar('tgl1', 'dd-mm-y')\" />");
        }
        else
        {
            $tpl->assign("READONLY", "");
            $tpl->assign("DATEPICK" , "");
        }
        
        $rs_gudang = $base->dbQuery("SELECT otoritas_d, kode_otoritas_d FROM mst_otoritas_d WHERE kode_otoritas=1");
        
        $tpl->assign(array(
						 'SID'=>MYSID,
						 'VFROM'   => $from,
						 'VMOD'   => $vmod,
						 'VNONE'   => $disp,
						 'TITLE' =>$base->getLang($title),
						 'TGL' => $base->getLang('Tanggal'),
						 'LISTBRG' => $base->getLang("List Obat/Alkes"),
						 'KET' => $base->getLang("keterangan"),
						 'KODE_ITEM' => $base->getLang("kode item"),
						 'NAMA_ITEM' => $base->getLang("nama item"),
						 'NO SJ/Faktur' => $base->getLang("No.SJ/Faktur"),
						 'BATCH' => $base->getLang("Batch"),
						 'JUMLAHSEND' => $base->getLang("Jumlah Retur"),
						 'HARGA' => $base->getLang("Harga"),
						 'SATUAN' => $base->getLang("satuan"),
						 'Terima' =>  $base->getLang("Terima"),
						 'tgl1'   => $tgl1,
						 'tgl2'   => $tgl2,
						 'brg'    => $brg,
						 'SUPPLIER' => 'Supplier',
						 'VKET' => $ket,
						 'INSERT' => $base->getLang("insert data"),
						 'SAVE' => $base->getLang("SIMPAN DATA"),
						 'OPTION'=> "<option value=\"".$kode_spbgk."\" selected>".$kode_spbgk."</option>",
						 'ONCLICKADD' => "onclick=\"popUpAddBrg();\"",
                         'VGUDANG_UTAMA' => $rs_gudang->getMenu2('kode_gk',$kode_gk,false,false,0,"class='textbox' id='kode_gk' onchange='window.location.replace(\"?mod=farmasi_retur_supplier&cmd=add_retur_potong_utang&mode=firstload&kode_gk=\"+this.value+\"&coid=\"+document.getElementById(\"coid\").value+\"&".MYSID."\")' "),
        ));
                       
        $sql_supp = "SELECT  nama_supp, coid
                     FROM mst_supplier
										 ORDER BY nama_supp";
        $rs_supp = $base->dbquery($sql_supp);
        
        $tpl->assign("COMBOSUPP", $rs_supp->getMenu2('coid',$coid,true,false,0,"class='textbox' id='coid' onchange='window.location.replace(\"?mod=farmasi_retur_supplier&cmd=add_retur_potong_utang&mode=firstload&coid=\"+this.value+\"&kode_gk=\"+document.getElementById(\"kode_gk\").value+\"&".MYSID."\")' ") );        
        
        if ($mode=="remove")
        {
            if (is_array($_SESSION['input_brg']))
            {
          	     $_SESSION['input_brg'][$num] = '';
          		 unset($_SESSION['input_brg'][$num]);
      		}
        }
        
        if ($mode=="firstload")
        {
            $_SESSION['input_brg'] = '';
     		unset($_SESSION['input_brg']);
        }
        
        if ($mode=="update")
        {
            if (is_array($_SESSION['input_brg']))
            {
                 $_SESSION['input_brg'][$num]['jumlah_kirim'] = (int)$jml_kirim;
                 $kdbrg = $_SESSION['input_brg'][$num]['kode_brg'];
                 $kdsatuan = $_SESSION['input_brg'][$num]['kode_satuan'];
                 
                 /*$sql_ex = "SELECT get_avg_value('".$kdbrg."','".$kdsatuan."') as rata";
                 $rs_ex = $base->dbquery($sql_ex);
                 
                 $_SESSION['input_brg'][$num]['harga_rata2'] = $rs_ex->fields["rata"];*/
                 $rata2 = $_SESSION['input_brg'][$num]['harga_rata2'];
                 
                 $jml_kirim = $_SESSION['input_brg'][$num]['jumlah_kirim'];
                 $_SESSION['input_brg'][$num]['subtotal'] = $rata2 * $jml_kirim ;   
            }
        }
        
        if ($mode=="additem")
        {            
            $kode_exist = false;
            
            $sql_additem = "SELECT a.* 
                            FROM mst_barang a
                            WHERE a.kode_brg='{$kode_brg}'";
                            
            $rs_additem = $base->dbquery($sql_additem);
                        
			if (count($_SESSION["input_brg"])==0)
			{
					$count = 1;
			}
			else
			{
					$count = count($_SESSION["input_brg"]) + 1;
			}
						
			$exist = true;
			
			while ($exist)
			{
				if ($_SESSION['input_brg'][$count])
				{
					$count++;
				}
				else
				{
					$exist = false;
				}
			}
			
            if (is_array($_SESSION['input_brg']))
            {
                $ada = false;
                foreach($_SESSION['input_brg'] as $key => $v)
                {
                    if($v['gltdid']==$this->get_var("gltdid"))
                    {
                        $ada  =true;
                        break;
                    }
                }
            }
            
            if(!$ada)
            {
                $_SESSION['input_brg'][$count]['jumlah_kirim'] = 0;
			
    			$_SESSION['input_brg'][$count]['kode_brg'] = $rs_additem->fields["kode_brg"];
    			$_SESSION['input_brg'][$count]['kode_satuan'] = $rs_additem->fields["kode_satuan"];
    			$_SESSION['input_brg'][$count]['nama_brg'] = $rs_additem->fields["nama_brg"];
    			$_SESSION['input_brg'][$count]['banyak'] = 0;
    			$_SESSION['input_brg'][$count]['jumlah_kirim'] = 0;
    			$_SESSION['input_brg'][$count]['kode_spbgk'] = "" ;
    			$_SESSION['input_brg'][$count]['stok_brg'] = $this->get_var("stok");
    			$_SESSION['input_brg'][$count]['faktur'] = $this->get_var("faktur");
				  $_SESSION['input_brg'][$count]['kodegrn'] = $this->get_var("kodegrn");
    			$_SESSION['input_brg'][$count]['batch'] = $this->get_var("batch");
    			$_SESSION['input_brg'][$count]['harga'] = $this->get_var("harga");
    			$_SESSION['input_brg'][$count]['gltdid'] = $this->get_var("gltdid");
    			$_SESSION['input_brg'][$count]['volretur'] = $this->get_var("volretur");
    			$sql_ex = "SELECT get_avg_value_new('".$rs_additem->fields["kode_brg"]."','".$rs_additem->fields["kode_satuan"]."') as rata";
    			$rs_ex = $base->dbquery($sql_ex);
    							 
    			$_SESSION['input_brg'][$count]['harga_rata2'] = $rs_ex->fields["rata"] ? $rs_ex->fields["rata"] : 0;
    							 
    			$jml_kirim = $_SESSION['input_brg'][$i]['jumlah_kirim'];
    			$_SESSION['input_brg'][$count]['subtotal'] = $rs_ex->fields["harga"] * $jml_kirim;
            }
			
        }
                
		$i = 0;					
								
        if ((is_array($_SESSION["input_brg"]) && (count($_SESSION["input_brg"]) > 0)))
        {
			if (is_array($_SESSION["input_brg"]))
			{
				foreach ($_SESSION['input_brg'] as $key=>$val)
				{
					if ($val['stok_brg']<=0)
					{
							$stokstyle = " style=\"background-color:rgb(255,150,150)\" ";
					}
					else
					{
							$stokstyle = "";
					}
					
					$i++;
					$tpl->assignDynamic('row',array(
									"VNORM" => $i,
									"VNUM" => $key,
									"VITEM" => $val["nama_brg"],
									"VTERIMA" => $val["stok_brg"],
									"VFAKTUR" => $val["faktur"],
									"VKODEGRN" => $val["kodegrn"],
									"VBATCH" => $val["batch"],
									"VKODEASLI" => $val["kode_brg"],
									"VJUMLAHREQ" =>  $val["banyak"],
									"VSAT" =>  $val["kode_satuan"],
									"VJUMLAHSEND" => (int)$val["jumlah_kirim"],
									"VHARGA" => $val['harga'],
									"VRATA2" => $val['harga_rata2'],
									"VSTOKSTYLE" => $stokstyle ,     
									"VGLTDID" => $val['gltdid'],
                                    "VVOLRETUR" => $val['volretur']     
						));
					$tpl->parseConcatDynamic('row'); 
						
				}
				$tpl->assign('VJML_ROW',$i);
			}
        }
        else
        {
            $tpl->assign('row'," ");
        }              
        
        $tpl->assign(array(
							'MAXROW'=> $i,
				));
				
        $this->tpl = $tpl;
    } /*}}}*/

  	function sub_act_retur_potong_utang_old($base) /*{{{*/
	{
		//$base->db->debug = true;
      	loadclass('dateparse');
								
		$vmod = 'farmasi_retur_supplier';
        
        $kode_gk = $this->get_var("kode_gk");
				
        $kode_spbgk = $this->get_var("kode_spbgk");
        $tgl1 = $this->get_var('tgl1',date('01-m-Y'));
        if (dateparse::iddate2unixtime($tgl1) == dateparse::iddate2unixtime(date('d-m-Y')))
        {
          $tgl1 = date('Y-m-d H:i:s');
        }
        $ket = $this->get_var("keterangan");
				
        $sendnum = $this->get_var("sendnum");
        $faktur = $this->get_var("faktur");
        $batch = $this->get_var("batch");
        
        if (is_array($_SESSION['input_brg']))
        {
				
            $base->db->beginTrans();
            
    //        $base->dbquery($this->lock_sql);
	$this->_lock_sql($base,$kode_gk);
     
            $record['gttid'] = 56;
            $record['description'] = "RTV Return to vendor";
            $record['modify_id'] = $_SESSION['userdata']->pid;
            $record['create_id'] = $_SESSION['userdata']->pid;
            $record['trans_date'] = $tgl1;
            $record['gcid'] = 1;
            $record['is_posted'] = "false";
            $record['kode_gk'] = $kode_gk_asal;
            $record["coid"] = $this->get_var('coid');
			$record["recurring_note"] = $ket;
            $record['reff_code'] = "RTS-00";               // dibuatnya di triger         
            
            $sql = "SELECT * FROM gl_trans WHERE gltid=-999";
            $rs = $base->dbquery($sql);
            $sql = $base->db->getInsertSQL($rs,$record);
            
            $ok = $base->dbquery($sql);
            
            $gltid = $base->dbGetOne("select currval('gl_trans_gltid_seq') as kode");
            
            foreach($_SESSION['input_brg'] as $key=>$val)
            {
                $inkdbrg .= "'".$val["kode_brg"]."',";
            }
            
            $inkdbrg = trim($inkdbrg, ",");

            $sql_stok = "SELECT a.kode_brg,c.coa_inv,c.kode_satuan,
								 (CASE WHEN a.vol<0 THEN a.reff_id ELSE a.gltdid END) AS stock_id , a.reff_date,
								 SUM(a.vol*b.isikecil) AS volume_sisa
                         FROM barang_satuan b, 
                              gl_transdetail a 
                         INNER JOIN (SELECT a.coa_inv,b.kode_brg,b.kode_satuan 
                                        FROM mst_kel_brg a, mst_barang b
                                        WHERE b.kel_brg=a.kel_brg 
                       					) c ON (a.kode_brg=c.kode_brg AND c.coa_inv=a.coaid)                
                         WHERE 
                            a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL 
                            AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL
                            AND a.kode_brg=b.kode_brg AND a.kode_satuan=b.kode_satuan
                            AND a.kode_brg IN (".$inkdbrg.") AND kode_gk={$kode_gk} 
                         GROUP BY a.kode_brg,(CASE WHEN a.vol<0 THEN a.reff_id ELSE a.gltdid END),
                             a.reff_date,c.coa_inv,c.kode_satuan
                         HAVING SUM(a.vol*b.isikecil)>0
                         ORDER BY a.kode_brg, a.reff_date";          
            $rs_stok = $base->dbquery($sql_stok);
            
            $arr_stok = array();
            while (!$rs_stok->EOF)
            {
                if ($tmp_kdbrd != $rs_stok->fields["kode_brg"])
                {
                    $tmp_kdbrd = $rs_stok->fields["kode_brg"];
                    $tmp_stok = 0;
                }
                
                $tmp_stok += $rs_stok->fields["volume_sisa"];
                
                $arr_stok[$tmp_kdbrd][] = array(
													"reff_date"	=>$rs_stok->fields["reff_date"],
													"vol"		=>$rs_stok->fields["volume_sisa"],
													"stock_id"	=>$rs_stok->fields["stock_id"],
													"coa_inv"	=>$rs_stok->fields["coa_inv"],
													"kode_satuan"=>$rs_stok->fields["kode_satuan"],
													"stok"		=>$tmp_stok    ,
													"other_text"=>$rs_stok->fields["other_text"]   
                );
                
                $rs_stok->MoveNext();
            }
            
            //print_r($arr_stok);
            
            foreach($_SESSION['input_brg'] as $key=>$val)
            {
                if (!$ok) 
                {
                    $this->page_msg = str_replace("\n","",addslashes("Error: ".$base->db->errorMsg()." $sql"));
                    $base->db->rollbackTrans();
                    return $this->sub_add_retur_potong_utang($base);
                }                                
                //echo $key . ' ' .$val.'<br />';
                $val["jumlah_kirim"] = $sendnum[$key];
                $val["jumlah_kirim"] = $base->dbgetOne("SELECT ({$val['jumlah_kirim']} * get_isikecil('{$val['kode_brg']}','{$val['kode_satuan']}')) as jml ");
								
                $val["kode_satuan"] = $arr_stok[$val["kode_brg"]][0]["kode_satuan"];
								
                $stok = 0;   
                $stok = $arr_stok[$val["kode_brg"]][count($arr_stok[$val["kode_brg"]])-1]["stok"];
				
                $rec["subid"] = $val["gltdid"];//Simpan gltdid penerimaan, biar bisa trace penerimaannya sudah ada retur sebelumnya atau tidak brooo														
																
                if ($val["jumlah_kirim"] > $stok)
                {
                    $ok=false;
                    $base->db->rollbackTrans();
					echo "<script>alert('Stok ".$val["nama_brg"]." tidak mencukupi. Stok yang tersisa = ".$stok." ".$val["kode_satuan"]."');</script>";
                    return $this->sub_add_retur_potong_utang($base);
                }
																
								$ket = $base->dbgetone("SELECT nama_brg FROM mst_barang WHERE kode_brg = '".$val["kode_brg"]."'"); 
								
                $coaid = $arr_stok[$val["kode_brg"]][0]["coa_inv"];         
								$coaid_2 = $base->dbgetone("Select coaid FROM gl_coa WHERE default_account='MY_INVENTORY_RETURN'");
                
                //1 = dari pengirim bray!!!!! 2 = dari penerima bray!!!!!
                for ($stat = 1; $stat <=2; $stat++)
                {                    
                    unset($jumlah_kirim);
                    $jumlah_kirim = $val["jumlah_kirim"];
                    
                    $rec["gltid"] = $gltid;
                    //$base->dbGetOne("select nextval('spb_gudang_kecil_d_kode_po_d_seq') as kode");
                    
					if($stat ==1) // untuk inventory
					{
						$rec["coaid"] = $coaid ? $coaid : 0;
						$rec["gttid"] = 56;
						$rec["detailnote"] ="RTV BRG#{$val["kode_brg"]} {$ket}";
					}
					if($stat ==2)	// untuk inventory return
          {
						$rec["coaid"] = $coaid_2 ? $coaid_2 : 0;
						$rec["gttid"] = 56;
						$rec["detailnote"] ="RTV BRG#{$val["kode_brg"]} {$ket}";
          }
										                                        
                    $rec["kode_satuan"] = $val["kode_satuan"];                     
										    
                    $rec["modify_id"] = $_SESSION['userdata']->pid;
                    $rec["create_id"] = $_SESSION['userdata']->pid;
                    $rec["trans_date"] = $tgl1;
                    $rec["gcid"] = 1;
                    $rec["kode_brg"] = $val["kode_brg"];
                                            
                    $rec["reff_code"] = $record['reff_code'];
                    $rec["coid"] = $this->get_var('coid');
										
					$rec["other_code"] = $faktur[$key];
										
                    $rec["other_reff_code"] = $val["kode_spbgk"] ? $val["kode_spbgk"] : 0;
										
                    foreach ($arr_stok[$val["kode_brg"]] as $key2=>$val2)
                    {
                        if (!$ok) 
                        {
                            $this->page_msg = str_replace("\n","",addslashes("Error: ".$base->db->errorMsg()." $sql"));
                            $base->db->rollbackTrans();
                            return $this->sub_add_retur_potong_utang($base);
                            
                            break;
                        }
                        
                        if ($jumlah_kirim <= 0)
                        {
                            break;
                        }
                    
                        $temp = $jumlah_kirim;
                        $jumlah_kirim = $jumlah_kirim - $val2["vol"];
                        
                        if ($jumlah_kirim<=0)
                        {
                            $kirim = $temp;
                        }           
                        else
                        {
                            $kirim = $val2["vol"];
                        }                                                         
                        
                        $val["subtotal"] = $val["harga"] * $kirim;
                        
                        if ($stat==1)
                        {
                            $rec["vol"] = -($kirim);
                            $rec["credit"] = $val["subtotal"];
                            $rec["credit_curr"] = $val["subtotal"];
                        	$rec["reff_date"] = $val2["reff_date"];
                            $rec["kode_gk"] = $kode_gk;
                            $rec["reff_id"] = $val2["stock_id"];
                        }
                        else if($stat==2)
                        {
                            $rec["vol"] = ($kirim);
                            $rec["debet"] = $val["subtotal"];
                            $rec["debet_curr"] = $val["subtotal"];
                            $rec["reff_id"] = $val2["stock_id"];
                        }                       
                        
                        $sql = "SELECT * FROM gl_transdetail WHERE gltdid=-999";
                        $rs = $base->dbquery($sql);
                        $sql = $base->db->getInsertSQL($rs,$rec);
                        $ok = $base->dbquery($sql);                                                   
                    }                    
                    
                    $rec="";
                    unset($rec);                                                        
                }
            }
	            $sql_posted = "UPDATE gl_trans SET is_posted = 't' WHERE gltid = ".$gltid;
              if($ok) $ok = $base->dbquery($sql_posted);
 
          if($base->db->debug == true)
	        {
                $base->db->rollbackTrans();
                die('DEBUG : TEST');
	        }
						
            if ($ok)
            {
                
                $base->db->commitTrans();
								
                $tpl = $base->getMessagePage($base->getLang('Pemesanan Sudah Diproses. Please Wait...'));
                $_SESSION['input_brg'] = '';
                unset($_SESSION['input_brg']);
                return $this->sub_retur_potong_utang($base);
            }
            else
            {
                $this->page_msg = str_replace("\n","",addslashes("Error: ".$base->db->errorMsg()." $sql"));
                $base->db->rollbackTrans();
                return $this->sub_add_retur_potong_utang($base);
            }
            
            $this->tpl = $tpl;
        }
        else
        {
                    return $this->sub_add_retur_potong_utang($base);
        }
        
    } /*}}}*/

  	function sub_act_retur_potong_utang($base) /*{{{*/
    	{
    	//if($this->S['userdata']->pid==1) $base->db->debug = true;
      	loadclass('dateparse');
								
		$vmod = 'farmasi_retur_supplier';
        
        $kode_gk = $this->get_var("kode_gk");
				
        $kode_spbgk = $this->get_var("kode_spbgk");
        //$tgl1 = $this->get_var('tgl1',date('01-m-Y'));
        //if (dateparse::iddate2unixtime($tgl1) == dateparse::iddate2unixtime(date('d-m-Y')))
        //{
          $tgl1 = date('Y-m-d H:i:s');
        //}
        $ket = $this->get_var("keterangan");
		
				$ppn = $this->get_var('ppn');
			
        $sendnum = $this->get_var("sendnum");
        $faktur = $this->get_var("faktur");
			  $kodegrn = $this->get_var("kodegrn");
        $batch = $this->get_var("batch");
    
			//	$coaid_ppn = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account='MY_PPN_MASUK' AND allow_post='t'");
        if (is_array($_SESSION['input_brg']))
        {
				
            $base->db->beginTrans();
            
    //        $base->dbquery($this->lock_sql);
	# $this->_lock_sql($base,$kode_gk);
            $list_lock_barang = [];
            foreach($_SESSION['input_brg'] as $key=>$val)
            {
                $inkdbrg .= "'".$val["kode_brg"]."',";
                $list_lock_barang[] = $val["kode_brg"];
            }
            $this->inventory_lock_system($base,$kode_gk,$list_lock_barang);
            $inkdbrg = trim($inkdbrg, ",");

            $record['gttid'] = 56;
            $record['description'] = "RTV Return to vendor";
            $record['modify_id'] = $_SESSION['userdata']->pid;
            $record['create_id'] = $_SESSION['userdata']->pid;
            $record['trans_date'] = $tgl1;
            $record['gcid'] = 1;
            $record['is_posted'] = "false";
            $record['kode_gk'] = $kode_gk;
            $record["coid"] = $this->get_var('coid');
						$record["recurring_note"] = $ket;
            $record['reff_code'] = "RTS-00";               // dibuatnya di triger         
            	
            $sql = "SELECT * FROM gl_trans WHERE gltid=-999";
            $rs = $base->dbquery($sql);
            $sql = $base->db->getInsertSQL($rs,$record);
            
            $ok = $base->dbquery($sql);
            
            $gltid = $base->dbGetOne("select currval('gl_trans_gltid_seq') as kode");
 
            $sql_stok = "SELECT a.kode_brg,c.coa_inv,c.kode_satuan,
								 MIN(a.gltdid) AS stock_id , a.reff_date,
								 SUM(a.vol*b.isikecil) AS volume_sisa
                         FROM barang_satuan b, 
                              gl_transdetail a 
                         INNER JOIN (SELECT a.coa_inv,b.kode_brg,b.kode_satuan 
                                        FROM mst_kel_brg a, mst_barang b
                                        WHERE b.kel_brg=a.kel_brg 
                       					) c ON (a.kode_brg=c.kode_brg AND c.coa_inv=a.coaid)                
                         WHERE 
                            a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL 
                            AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL
                            AND a.kode_brg=b.kode_brg AND a.kode_satuan=b.kode_satuan
                            AND a.kode_brg IN (".$inkdbrg.") AND kode_gk={$kode_gk} 
                         GROUP BY a.kode_brg,
                             a.reff_date,c.coa_inv,c.kode_satuan
                         HAVING SUM(a.vol*b.isikecil)>0
                         ORDER BY a.kode_brg, a.reff_date";          
            $rs_stok = $base->dbquery($sql_stok);
            
            $arr_stok = array();
            while (!$rs_stok->EOF)
            {
                if ($tmp_kdbrd != $rs_stok->fields["kode_brg"])
                {
                    $tmp_kdbrd = $rs_stok->fields["kode_brg"];
                    $tmp_stok = 0;
                }
                
                $tmp_stok += $rs_stok->fields["volume_sisa"];
                
                $arr_stok[$tmp_kdbrd][] = array(
													"reff_date"	=>$rs_stok->fields["reff_date"],
													"vol"		=>$rs_stok->fields["volume_sisa"],
													"stock_id"	=>$rs_stok->fields["stock_id"],
													"coa_inv"	=>$rs_stok->fields["coa_inv"],
													"kode_satuan"=>$rs_stok->fields["kode_satuan"],
													"stok"		=>$tmp_stok    ,
													"other_text"=>$rs_stok->fields["other_text"]   
                );
                
                $rs_stok->MoveNext();
            }
            
            //print_r($arr_stok);
            if ($base->db->debug == true) {
              echo "<pre>";
              print_r($_SESSION['input_brg']);
              echo "</pre>\n";
            }
            
            foreach($_SESSION['input_brg'] as $key=>$val)
            {
                if (!$ok) 
                {
                    $this->page_msg = str_replace("\n","",addslashes("Error: ".$base->db->errorMsg()." $sql"));
                    $base->db->rollbackTrans();
                    return $this->sub_add_retur_potong_utang($base);
                }                                
                //echo $key . ' ' .$val.'<br />';
                $val["jumlah_kirim"] = $sendnum[$key];
                $val["jumlah_kirim"] = $base->dbgetOne("SELECT ({$val['jumlah_kirim']} * get_isikecil('{$val['kode_brg']}','{$val['kode_satuan']}')) as jml ");
								
                $val["kode_satuan"] = $arr_stok[$val["kode_brg"]][0]["kode_satuan"];
								
                $stok = 0;   
                $stok = $arr_stok[$val["kode_brg"]][count($arr_stok[$val["kode_brg"]])-1]["stok"];
				
                $rec["subid"] = $val["gltdid"];//Simpan gltdid penerimaan, biar bisa trace penerimaannya sudah ada retur sebelumnya atau tidak brooo														
																
                if ($val["jumlah_kirim"] > $stok)
                {
                    $ok=false;
                    $base->db->rollbackTrans();
					echo "<script>alert('Stok ".$val["nama_brg"]." tidak mencukupi. Stok yang tersisa = ".$stok." ".$val["kode_satuan"]."');</script>";
                    return $this->sub_add_retur_potong_utang($base);
                }
																
		$rs_brg = $base->dbQuery("SELECT nama_brg, kel_brg FROM mst_barang WHERE kode_brg = '".$val["kode_brg"]."'");
                $ket = $rs_brg->fields['nama_brg'];
                $kel_brg = $rs_brg->fields['kel_brg'];	
								
		$coaid = $arr_stok[$val["kode_brg"]][0]["coa_inv"];         

		if($kel_brg == 'KONSINYASI' || $kel_brg == 'SEWA ALAT MEDIS'){
		 	$coaid_2 = $base->dbgetone("Select coaid FROM gl_coa WHERE default_account='MY_KONSINYASI'");	
		}else{
			$coaid_2 = $base->dbgetone("Select coaid FROM gl_coa WHERE default_account='MY_INVENTORY_RETURN'");
		}
           			$cek_rajal = $base->dbGetOne("SELECT other_text FROM gl_trans WHERE reff_code = '".$kodegrn[$key]."' ");

								if($cek_rajal == 'inpatient'){
									$coaid_ppn = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account='MY_PPN_MASUK' AND allow_post='t'");
								}else if($cek_rajal == 'outpatient'){
									$coaid_ppn = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account='MY_PPN_MASUK_RJ' AND allow_post='t'");
								}else{
									$coaid_ppn = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account='MY_PPN_MASUK_LOG' AND allow_post='t'");
								}
					 //1 = dari pengirim bray!!!!! 2 = dari penerima bray!!!!!
                for ($stat = 1; $stat <=3; $stat++)
                {   
                  if ($stat == 1)
                  {
                    $myarr = $arr_stok;
                  }
                  elseif ($stat == 3)
                  {
                    //bugfxx!!!: update vol nya di loop selanjutnya
                    $mynewarr = $myarr;
                    $mynewarr[$val["kode_brg"]] = null;
                    unset($mynewarr[$val["kode_brg"]]);
                    foreach ($myarr[$val["kode_brg"]] as $kx=>$vx)
                    {
                          if ($vx['vol'] != 0)
                          {
                            $mynewarr[$val["kode_brg"]][] = $vx;
                          }
                    }
                    $arr_stok = $mynewarr;
                    break;
                  }

                    unset($jumlah_kirim);
                    $jumlah_kirim = $val["jumlah_kirim"];
                    
                    $rec["gltid"] = $gltid;
                    //$base->dbGetOne("select nextval('spb_gudang_kecil_d_kode_po_d_seq') as kode");
                    
                    if($stat ==1) // untuk inventory
                    {
                      $rec["coaid"] = $coaid ? $coaid : 0;
                      $rec["gttid"] = 56;
                      $rec["detailnote"] ="RTV BRG#{$val["kode_brg"]} {$ket} ";
                    }
                    if($stat ==2)	// untuk inventory return
                    {
                      $rec["coaid"] = $coaid_2 ? $coaid_2 : 0;
                      $rec["gttid"] = 56;
                      $rec["detailnote"] ="RTV BRG#{$val["kode_brg"]} {$ket} - ".$kodegrn[$key];
                    }
										                                        
                    $rec["kode_satuan"] = $val["kode_satuan"];                     
										    
                    $rec["modify_id"] = $_SESSION['userdata']->pid;
                    $rec["create_id"] = $_SESSION['userdata']->pid;
                    $rec["trans_date"] = $tgl1;
                    $rec["gcid"] = 1;
                    $rec["kode_brg"] = $val["kode_brg"];
                                            
                    $rec["reff_code"] = $record['reff_code'];
                    $rec["coid"] = $this->get_var('coid');
										
          					$rec["other_code"] = $faktur[$key];
										
                    $rec["other_reff_code"] = $val["kode_spbgk"] ? $val["kode_spbgk"] : 0;
										
                    
                    foreach ($arr_stok[$val["kode_brg"]] as $key2=>$val2)
                    {
                        if (!$ok) 
                        {
                            $this->page_msg = str_replace("\n","",addslashes("Error: ".$base->db->errorMsg()." $sql"));
                            $base->db->rollbackTrans();
                            return $this->sub_add_retur_potong_utang($base);
                            
                            break;
                        }
                        
                        if ($jumlah_kirim <= 0)
                        {
                            break;
                        }
                    
                        $temp = $jumlah_kirim;
                        $jumlah_kirim = $jumlah_kirim - $val2["vol"];
                        
                        if ($jumlah_kirim<=0)
                        {
                            $kirim = $temp;
                        }           
                        else
                        {
                            $kirim = $val2["vol"];
                        }                                                         

                        //bugfxx!!!: update vol nya di loop selanjutnya
                        if ($stat == 2)
                        {
                          $myarr[$val["kode_brg"]][$key2]['vol'] -= $kirim;
                        }

                        
                        $val["subtotal"] = $val["harga"] * $kirim;

                        if ($stat==1)
                        {

                            $selisih = 0;
                            //check bila berbeda maka ada selisih ppv
                            $wac = $base->dbGetOne("SELECT get_avg_value_new(a.kode_brg, a.kode_satuan) FROM mst_barang a WHERE a.kode_brg='{$val["kode_brg"]}'");
                            $selisih = ($wac * $kirim) - ($val["harga"] * $kirim);

                            if (abs($selisih) > 0)
                            {
                              //ada selisih ppv
                              //$coa_ppv = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account='PPVOFFSET_ACCT'");
															$coa_ppv = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account='MY_WAC_DIFFERENCE'");
									
                              if ($coa_ppv == '')
                              {
                                $base->db->rollbackTrans();
                                die("Belum ada settingan COA Purchase Price Variance (PPV) !");
                              }
                              
                              
                            }
                            //inventory sesuai wac
                            $val["subtotal"] = $wac * $kirim;
                            $rec["coaid"] = $coaid ? $coaid : 0;
                            $rec["detailnote"] ="RTV BRG#{$val["kode_brg"]} {$ket}";
                            $rec["kode_satuan"] = $val["kode_satuan"];
                            $rec["vol"] = -($kirim);
                            $rec["credit"] = $val["subtotal"];
                            $rec["credit_curr"] = $val["subtotal"];
                            $rec["debet"] = 0;
                            $rec["debet_curr"] = 0;
                        	  $rec["reff_date"] = $val2["reff_date"];
                            $rec["kode_gk"] = $kode_gk;
                            $rec["reff_id"] = $val2["stock_id"];

                        $sql = "SELECT * FROM gl_transdetail WHERE gltdid=-999";
                        $rs = $base->dbquery($sql);
                        $sql = $base->db->getInsertSQL($rs,$rec);
                        $ok = $base->dbquery($sql);                                                   
                        //bila ada PPV
                        if ($ok && (abs($selisih) > 0))
                        {
                            $rec["coaid"] = $coa_ppv;
                            $rec['detailnote0'] = $rec['detailnote'];
                            $rec['detailnote'] .= ' (PPV)';                          
                            $rec["reff_date"] = null;
                            unset($rec["reff_date"]);
                            $rec["kode_gk"] = null;
                            unset($rec["kode_gk"]);
                            $rec["reff_id"] = null;
                            $rec['kode_satuan'] = null;
                            unset($rec["reff_id"]);
                            if ($selisih > 0)
                            {
                              $rec["debet"] = $selisih;
                              $rec["debet_curr"] = $selisih;
                              $rec["credit"] = 0;
                              $rec["credit_curr"] = 0;
                            }
                            else
                            {
                              $rec["credit"] = abs($selisih);
                              $rec["credit_curr"] = abs($selisih);
                              $rec["debet"] = 0;
                              $rec["debet_curr"] = 0;
                            }

                            $sql = "SELECT * FROM gl_transdetail WHERE gltdid=-999";
                            $rs = $base->dbquery($sql);
                            $sql = $base->db->getInsertSQL($rs,$rec);
                            $ok = $base->dbquery($sql);                                                   
                            $rec['detailnote'] = $rec['detailnote0'];

                        }


                        }
                        else if($stat==2)
                        {

														$ppn_val = ($val["subtotal"] * $ppn)/100;
														$rec["coaid"] = $coaid_ppn;
                            $rec["vol"] = 0;
														$rec["debet"] = 0;
														$rec["debet_curr"] = 0;
                            $rec["credit"] = $ppn_val;
                            $rec["credit_curr"] =$ppn_val;
														$rec["subid"] = $val2["stock_id"];

														$sql = "SELECT * FROM gl_transdetail WHERE gltdid=-999";
                            $rs = $base->dbquery($sql);
                            $sql = $base->db->getInsertSQL($rs,$rec);
                            $ok = $base->dbquery($sql);

														$rec["coaid"] = $coaid_2;
                            $rec["vol"] = ($kirim);
														$rec["credit"] = 0;
                            $rec["credit_curr"] =0;
                            $rec["debet"] = $val["subtotal"]+$ppn_val;
                            $rec["debet_curr"] = $val["subtotal"]+$ppn_val;
                            $rec["reff_id"] = $val2["stock_id"];

                        		$sql = "SELECT * FROM gl_transdetail WHERE gltdid=-999";
                        		$rs = $base->dbquery($sql);
                        		$sql = $base->db->getInsertSQL($rs,$rec);
                        		$ok = $base->dbquery($sql);                                                   

                        }                       
                        
                    }       


                    
                    $rec="";
                    unset($rec);                                                        
                }
            }
	            $sql_posted = "UPDATE gl_trans SET is_posted = 't' WHERE gltid = ".$gltid;
              if($ok) $ok = $base->dbquery($sql_posted);

              if ($ok)
              {
                $sql = "SELECT refresh_inventory_daily(DATE('$tgl1'), DATE('$tgl1'),$kode_gk,ARRAY[$inkdbrg])";
                $base->dbGetOne($sql);
              }
 
          if($base->db->debug == true)
	        {
                $base->db->rollbackTrans();
                die('DEBUG : TEST');
	        }
						
            if ($ok)
            {
                
                $base->db->commitTrans();
								
                $tpl = $base->getMessagePage($base->getLang('Pemesanan Sudah Diproses. Please Wait...'));
                $_SESSION['input_brg'] = '';
                unset($_SESSION['input_brg']);
                return $this->sub_retur_potong_utang($base);
            }
            else
            {
                $this->page_msg = str_replace("\n","",addslashes("Error: ".$base->db->errorMsg()." $sql"));
                $base->db->rollbackTrans();
                return $this->sub_add_retur_potong_utang($base);
            }
            
            $this->tpl = $tpl;
        }
        else
        {
                    return $this->sub_add_retur_potong_utang($base);
        }
        
    } /*}}}*/
			
  	function sub_print_retur_tukar($base) /*{{{*/
	{		
    	$tpl = $base->_get_tpl("print_retur_tukar.html");
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		$gltid = $this->get_var('gltid');
		
		$sql_h = "SELECT * ,DATE(trans_date) as tgl_trans
				  FROM gl_trans a , mst_supplier b
				  WHERE a.gltid = ".$gltid."
				  		AND a.coid = b.coid";
		$rsh = $base->dbquery($sql_h);
		
		$nama = $base->dbGetOne("SELECT name_real FROM person WHERE pid=".$rsh->fields['create_id']);
		$fa_name = $base->dbgetone("SELECT data FROM configs WHERE confname = 'fa_name'");

		$tpl->assign(array(
			'RETUR TUKAR' => $base->getLang('RETUR TUKAR BARANG'),
			'Tanggal PO'        => $base->getLang('Tanggal PO'),
			'Nama Supplier'     => $base->getLang('Nama Supplier'),
			'Tgl Retur'    		=> $base->getLang('Tgl Retur'),
			'Alamat'            => $base->getLang('Alamat'),
			'Keterangan'        => $base->getLang('Keterangan'),
			'NAMA ITEM'         => $base->getLang('NAMA ITEM'),
			'SATUAN'            => $base->getLang('SATUAN'),
			'HARGA'             => $base->getLang('HARGA'),
			'FAKTUR'            => $base->getLang('FAKTUR'),
			'TOTAL DISKON'      => $base->getLang('TOTAL DISKON'),
			'Potongan Tambahan' => $base->getLang('Potongan Tambahan'),
			
			'JAB'				=> $base->dbgetone("SELECT data FROM configs WHERE confname = 'fa_jab'"),
			'NAME'              => (trim($fa_name) != '' && $fa_name != NULL && $fa_name != '-') ? "(<u>" . $fa_name . " </u>)": '',
			
			'JAB_1'				=>$base->dbgetone("SELECT data FROM configs WHERE confname = 'pojab'"),
			'NAME_1'            => $nama,//$base->dbgetone("SELECT data FROM configs WHERE confname = 'poname'"),
			
			'KOTA'              => $base->dbGetOne("SELECT data FROM configs WHERE confname='city'"),
			'TANGGAL_LENGKAP'   => date('d F Y'),
			
			'VKODERETUR'        => $rsh->fields['reff_code']."-RSEDELWEISS",
			'VNAMA_SUPP'        => $rsh->fields['nama_supp'],
			'VALAMAT'        	=> $rsh->fields['alamat_supp'].($rsh->fields['alamat_supp2']!='') ? '<br>'.$rsh->fields['alamat_supp2'] : '',
			'VKETERANGAN'       => $rsh->fields['recurring_note'],
			'VTGL_RETUR'        => $dp->isodate2string($rsh->fields['tgl_trans']),
			'VNO_TELP'        	=> $rsh->fields['tlp'].$rsh->fields['hp'],
		));
	  
	  	$sql = "SELECT c.nama_brg, b.other_text, b.other_code, 
						SUM(b.vol) as vol, b.kode_satuan, SUM (b.debet / b.vol) as harga_satuan, SUM (b.debet) as subtotal, a.other_reff_code
				FROM gl_transdetail b
				LEFT JOIN gl_transdetail a ON (b.reff_id=a.gltdid), mst_barang c
				WHERE b.gltid = ".$gltid."
					  AND b.kode_brg = c.kode_brg
					  AND b.vol > 0
				GROUP BY  c.nama_brg, b.other_text, b.other_code, b.kode_satuan, a.other_reff_code";
				
		$rs = $base->dbquery($sql);
		
		if($rs->EOF)
			$tpl->assign('row','');
			
		$no = 1;
		$total = 0;
		
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row',array(
				'VNO' => $no++,
				'VNAMA_ITEM' => $rs->fields['nama_brg'],
				'VBATCH' => $rs->fields['other_text'],
				'VFAKTUR' => $rs->fields['other_code'],
				'VJML' => $rs->fields['vol'],
				'VSATUAN' => $rs->fields['kode_satuan'],
				'VNOPO' => $rs->fields['other_reff_code'],
				'VHARGA' => $this->format_money($base,$rs->fields['harga_satuan']),
				'VSUB_TOTAL' => $this->format_money($base,$rs->fields['subtotal']),
			));
			$tpl->parseConcatDynamic('row');
			
			$total += $rs->fields['subtotal'];
			
			$rs->movenext();
		}
		
		$tpl->assign(array(
			'VTOTAL' => $this->format_money($base,$total),
		));
		
        $this->tpl = $tpl;
    } /*}}}*/
	
  	function sub_print_retur_potong_utang($base) /*{{{*/
	{		
    	$tpl = $base->_get_tpl("print_retur_potong_utang.html");
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		$gltid = $this->get_var('gltid');
	//if($_SESSION['userdata']->pid=='1')$base->db->debug=true;	
		$sql_h = "SELECT * ,DATE(trans_date) as tgl_trans,c.name_real as nama
				  FROM gl_trans a , mst_supplier b,person c
				  WHERE a.gltid = ".$gltid."
				  		AND a.coid = b.coid AND a.create_id = c.pid";
		$rsh = $base->dbquery($sql_h);
//		echo $rsh->fields['modify_id'];
//		myprint_r($rsh->fields);
//		$nama = $base->dbGetOne("SELECT name_real FROM person WHERE pid=".$rsh->fields['create_id']);
//		$nama = $rsh->fields['nama'];
		$tpl->assign(array(
			'RETUR POTONG UTANG' => $base->getLang('RETUR POTONG UTANG'),
			'Tanggal PO'        => $base->getLang('Tanggal PO'),
			'Nama Supplier'     => $base->getLang('Nama Supplier'),
			'Tgl Retur'    		=> $base->getLang('Tgl Retur'),
			'Alamat'            => $base->getLang('Alamat'),
			'Keterangan'        => $base->getLang('Keterangan'),
			'NAMA ITEM'         => $base->getLang('NAMA ITEM'),
			'SATUAN'            => $base->getLang('SATUAN'),
			'HARGA'             => $base->getLang('HARGA'),
			'FAKTUR'            => $base->getLang('FAKTUR'),
			'TOTAL DISKON'      => $base->getLang('TOTAL DISKON'),
			'Potongan Tambahan' => $base->getLang('Potongan Tambahan'),
			
			'JAB'				=> $base->dbgetone("SELECT data FROM configs WHERE confname = 'fa_jab'"),
			'NAME'              => $base->dbgetone("SELECT data FROM configs WHERE confname = 'fa_name'"),
			
			'JAB_1'				=>$base->dbgetone("SELECT data FROM configs WHERE confname = 'pojab'"),
			'NAME_1'            => $nama,//$base->dbgetone("SELECT data FROM configs WHERE confname = 'poname'"),
			
			'KOTA'              => $base->dbGetOne("SELECT data FROM configs WHERE confname='city'"),
			'TANGGAL_LENGKAP'   => date('d F Y'),
			
			'VKODERETUR'        => $rsh->fields['reff_code']."-RSGK",
			'VNAMA_SUPP'        => $rsh->fields['nama_supp'],
			'VALAMAT'        	=> $rsh->fields['alamat_supp'].($rsh->fields['alamat_supp2']!='') ? '<br>'.$rsh->fields['alamat_supp2'] : '',
			'VKETERANGAN'       => $rsh->fields['recurring_note'],
			'VTGL_RETUR'        => $dp->isodate2string($rsh->fields['tgl_trans']),
			'VNO_TELP'        	=> $rsh->fields['tlp'].$rsh->fields['hp'],
		));
	 
      /* 
	  	$sql = "SELECT c.nama_brg, b.other_text, b.other_code, 
						SUM(b.vol) as vol, b.kode_satuan, (SUM(b.debet)/SUM(b.vol)) as harga_satuan, SUM (b.debet) as subtotal, a.other_reff_code
				FROM gl_transdetail b
				LEFT JOIN gl_transdetail a ON (b.reff_id=a.gltdid), mst_barang c
				WHERE b.gltid = ".$gltid."
					  AND b.kode_brg = c.kode_brg
					  AND b.vol > 0
				GROUP BY  c.nama_brg, b.other_text, b.other_code, b.kode_satuan, a.other_reff_code";
      */
      /*
      $sql = "SELECT c.nama_brg, b.other_text, b.other_code, SUM(ABS(b.vol)) AS vol, MIN(b.kode_satuan) AS kode_satuan,
                (SUM(b.credit) / SUM(ABS(b.vol))) AS harga_satuan, SUM(b.credit) AS subtotal, a.other_reff_code
              FROM gl_transdetail b
              LEFT JOIN gl_transdetail a ON b.subid = a.gltdid, mst_barang c
              WHERE b.gltid = $gltid AND c.kode_brg = b.kode_brg AND b.vol < 0 AND b.reff_date NOTNULL
              GROUP BY c.nama_brg, b.other_text, b.other_code, a.other_reff_code";
      */
 		 $sql = "SELECT x.*,SUM(y.credit-y.debet) as ppn FROM(SELECT b.gltid,b.kode_brg,c.nama_brg, b.other_text, b.other_code, MIN(b.kode_satuan) AS kode_satuan,
              SUM(ABS(CASE WHEN b.reff_date ISNULL THEN 0 ELSE b.vol END)) AS vol,
              (SUM(b.credit - b.debet) / SUM(ABS(CASE WHEN b.reff_date ISNULL THEN 0 ELSE b.vol END))) AS harga_satuan,
              SUM(b.credit - b.debet) AS subtotal,
              a.other_reff_code
              FROM gl_transdetail b
              LEFT JOIN gl_transdetail a ON b.subid = a.gltdid
              JOIN mst_barang c ON (c.kode_brg = b.kode_brg)
              WHERE b.gltid = $gltid AND b.vol < 0
              GROUP BY b.gltid,b.kode_brg,c.nama_brg, b.other_text, b.other_code, a.other_reff_code
              )x
              LEFT JOIN gl_transdetail y ON (x.gltid = y.gltid AND y.vol = 0 AND x.kode_brg = y.kode_brg)
              GROUP BY x.gltid,x.kode_brg,x.nama_brg, x.other_text, x.other_code,x.kode_satuan,
              x.vol,x.harga_satuan,x.subtotal,x.other_reff_code";
 		$rs = $base->dbquery($sql);
		
		if($rs->EOF)
			$tpl->assign('row','');
			
		$no = 1;
		$total = 0;
		
		while(!$rs->EOF)
		{

			$subtot = $rs->fields['subtotal'] + $rs->fields['ppn'];
			$tpl->assignDynamic('row',array(
				'VNO' => $no++,
				'VNAMA_ITEM' => $rs->fields['nama_brg'],
				'VBATCH' => $rs->fields['other_text'],
				'VFAKTUR' => $rs->fields['other_code'],
				'VJML' => $rs->fields['vol'],
				'VSATUAN' => $rs->fields['kode_satuan'],
				'VHARGA' => $this->format_money($base,$rs->fields['harga_satuan']),
				'VPPN' => $this->format_money($base,$rs->fields['ppn']),
				'VSUB_TOTAL' => $this->format_money($base,$subtot),
				'VNOPO' => $rs->fields['other_reff_code'],
			));
			$tpl->parseConcatDynamic('row');
			
			$total += $subtot;
			
			$rs->movenext();
		}
		
		$tpl->assign(array(
			'VTOTAL' => $this->format_money($base,$total),
		));
		
        $this->tpl = $tpl;
    } /*}}}*/
}
?>
