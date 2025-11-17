<?php

loadClass('navbar.teranavbar');
loadClass('dateparse');
/**
 * farmasi_transfer_obat_alkes
 * 
 * @package teramedik
 * @author rizal
 * @copyright 2010
 * @version $Id$
 * @access public
 */
class farmasi_transfer_obat_alkes extends transaksi_farmasi
{
  var $tpl     = "";
  var $modname = "";
  var $errmsg  = "";

  //
  /**
   * farmasi_transfer_obat_alkes::farmasi_transfer_obat_alkes()
   * parameter 'base' is a caller class that extends base class
   * @param mixed $base
   * @param string $submenu
   * @return
   */
  function farmasi_transfer_obat_alkes(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("farmasi_transfer_obat_alkes : base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("farmasi_transfer_obat_alkes: no submenu '$submenu' function");
    return $this;
  }/*}}}*/
  
  
    /**
     * farmasi_transfer_obat_alkes::_get_next_gtrn()
     * 
     * @param mixed $base
     * @return
     */
    function _get_next_gtrn($base)/*{{{*/
    {
        /*$sql = "SELECT reff_code 
                FROM gl_trans
                WHERE reff_code LIKE 'GTRN%'
                GROUP BY reff_code
                ORDER BY reff_code";
        $rs = $base->dbquery($sql);
        
        $srch = 0;
        while (!$rs->EOF)
        {
            $big = trim($rs->fields["reff_code"], "GTRN");
            $big = ltrim($big, "0");
            $big = (int)$big;
            
            if ($srch < $big )
            {
                $srch = $big;
            }
            
            $rs->movenext();
        }
        
        $srch++;
        
        $str = "GTRN";
        
        for ($c=0; $c < (4-strlen($srch)); $c++ )
        {
            $str .= "0";
        }
        
        $str .= $srch;   */     
        return "GTRN0001";
    }/*}}}*/
    
    
    /**
     * farmasi_transfer_obat_alkes::_get_stok()
     * 
     * @param mixed $base
     * @param mixed $kode_gk
     * @param mixed $kode_brg
     * @return
     */
    function _get_stok($base, $kode_gk, $kode_brg)/*{{{*/
    {
        $sql_getstok = "SELECT a.*,b.nama_brg,b.kode_satuan,b.kel_brg,b.min_stok
                            FROM
                            (SELECT a.kode_brg,
                            
                            SUM(a.vol*get_isikecil(a.kode_brg,a.kode_satuan)) AS akhir
                              FROM gl_transdetail a
                              WHERE 
                              a.gttid IS NOT NULL AND a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL 
                              AND a.reff_date IS NOT NULL 
                              AND a.kode_satuan IS NOT NULL
                               AND a.kode_gk='".$kode_gk."' 
                              GROUP BY a.kode_brg) a, mst_barang b
                              WHERE a.kode_brg=b.kode_brg AND a.kode_brg='".$kode_brg."'";
                              
        $rs_getstok = $base->dbquery($sql_getstok);
        
        return $rs_getstok;
    }/*}}}*/
  
  
  
  /**
   * farmasi_transfer_obat_alkes::sub_farmasi_list_transfer_obat_alkes()
   * 
   * @param mixed $base
   * @return void
   */
  function sub_farmasi_list_transfer_obat_alkes_old($base) /*{{{*/
  {
    //$base->db->debug = true;  
    $tpl = $base->_get_tpl('farmasi_list_transfer_obat_alkes.html');
    $tpl->defineDynamicBlock('row');
    //$tpl2->defineDynamicBlock('row2');
    $cari           = $this->get_var('search');
        $xls            = $this->get_var('xls');
        $tgl1         = $this->get_var('tgl1',date('01-m-Y'));
        $tgl2       = $this->get_var('tgl2',date('d-m-Y'));
        $pemesan        = $this->get_var('pemesan');
        $brg          = $this->get_var('brg');
        $kode_gk_kirim  = $this->get_var('kode_gk_kirim','-1');
        $kode_gk_terima = $this->get_var('kode_gk_terima','-1');
    $kat            = $this->get_var('kat');
        $mat_group    = $this->get_var('mat_group');
        
        //$base->db->debug = true;
    $from = $this->get_var('from');
    
    if($from=='depo') {
        $vmod = 'depo_transfer_obat_alkes';
        $title = $base->getLang('Distribusi Obat / Alkes');
    }
    elseif($from=='apotek') {
      $vmod = 'apotek_farmasi_transfer_obat_alkes';
      $title = $base->getLang('Distribusi Obat / Alkes');
    }
    else {
        $vmod = 'farmasi_transfer_obat_alkes';
        $title = $base->getLang('Distribusi Barang');
    }
        
        
        $tpl->assign("ALERTS","");
        //$base->db->debug = true;
        if ($xls == 'yes')
        {
          $tpl->defineDynamicBlock(array('row','xlshide'));
          $tpl->Assign('xlshide','');
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename=stok_status_report.xls');
    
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

            /*$sql_1 =  "SELECT * from gl_transdetail 
                       WHERE kode_brg='{$kdbrg}' AND kode_gk={$gk} AND gltid={$gltid}
                       ORDER BY reff_date";*/
                       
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
                //$base->db->rollbackTrans();
                //die("a");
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
        
        
        //$title = "Transfer Barang";
        
        $sql_gk_terima = "(SELECT 'ALL' AS otoritas_d, '-1' AS kode_otoritas_d)
                           UNION ALL
                          (SELECT otoritas_d, kode_otoritas_d FROM mst_otoritas_d ORDER BY otoritas_d)";
    
        $rs_terima = $base->dbQuery($sql_gk_terima);
    
        $cb_terima = $rs_terima->getMenu2('kode_gk_terima',$kode_gk_terima,false,0,true,'class="textbox" id="kode_gk_terima"');

  if ($_SESSION['userdata']->is_admin == 'f')
        {
          $d_gudang = $base->dbGetOne("SELECT gudang FROM web_users WHERE pid = ".$_SESSION['userdata']->pid);
          $a_gudang = unserialize($d_gudang);

          $new_gudang = @implode(",", $a_gudang);

          if ($new_gudang == '') {
            $sql_gudang = " AND kode_otoritas_d IN (-9999999)";
            $sql_gudang2 = " AND a.kode_gk IN (-9999999)";
          } else {
            $sql_gudang = " AND kode_otoritas_d IN ($new_gudang)";
            $sql_gudang2 = " AND a.kode_gk IN ($new_gudang)";
          }
        }

        $sql_gk_kirim = "(SELECT 'ALL' AS otoritas_d, '-1' AS kode_otoritas_d)
                           UNION ALL
                          (SELECT otoritas_d, kode_otoritas_d FROM mst_otoritas_d WHERE 1 = 1 $sql_gudang ORDER BY otoritas_d)";
        $rs_kirim = $base->dbQuery($sql_gk_kirim);
        $cb_kirim  = $rs_kirim->getMenu2('kode_gk_kirim',$kode_gk_kirim,false,0,true,'class="textbox" id="kode_gk_kirim"');

    $sql_katbarang = "SELECT kel_brg,kel_brg FROM mst_kel_brg  ORDER BY kel_brg";
        $rs_barang = $base->dbquery($sql_katbarang);
        $comb_kat=$rs_barang->getMenu2('kat',$kat,true,0,true,'class="textbox" id="kat"'); 
    
    $sql_material= "SELECT bentuk, kode_bentuk FROM mst_bentuk ORDER BY bentuk";
        $rs_material_group=$base->dbQuery($sql_material); 
    $comb_material_group=$rs_material_group->getMenu2('mat_group',$mat_group,true,0,true,'class="textbox" id="mat_group"');
    
        $tpl->assign(array('VCAMP' =>$vcamp,
                       'VCPR'            => $vcpr,
                       'VMOD'            => $vmod,
                       'VCMD'            => 'farmasi_list_transfer_obat_alkes',
                       'VFROM'           => $from,
                       'Barang'          => $base->getLang('Barang'),
                       'Tanggal Awal'    => $base->getLang('Tanggal Awal'),
                       'Tanggal Akhir'   => $base->getLang('Tanggal Akhir'),
                       'Gudang Penerima' => $base->getLang('Gudang Penerima'),
                       'Gudang Pengirim' => $base->getLang('Gudang Pengirim'),
                       'tgl1'            => $tgl1,
                       'tgl2'            => $tgl2,
                       'CB_PENERIMA'     => $cb_terima,
                       'CB_PENGIRIM'     => $cb_kirim,
                       'brg'             => $brg,
                       'pemesan'         => $pemesan,
                       'TITLE'           => $title,
                       'ITEM'            => $base->getLang('Nama barang'),
                       'TANGGAL'         => $base->getLang('Tanggal'),
                       'ITEM'            => $base->getLang('Nama barang'),
                       'KODE'            => $base->getLang('Kode transfer'),
                       'SPBGK'           => $base->getLang('Kode SPBGK'),
                       'PETUGAS'         => $base->getLang('Petugas'),
                       //'JUMLAH'          => $base->getLang('Jumlah<br>Kirim'),
                       //'JMLREQ'          => $base->getlang('Jumlah<br>permintaan'),
      'JUMLAH'          => $base->getLang('Jumlah Yang Di Distribusi'), // andri faj
      'JMLREQ'          => $base->getlang('Jumlah Yang Dipesan'), // andri faj
                       'PENGIRIM'        => $base->getLang('Pengirim'),
                       'PENERIMA'        => $base->getLang('Penerima'),
                       'NO'              => $base->getLang('no'),
                       'FUNGSI'          => $base->getLang('Fungsi'),
                       'ONCLICK'         => 'onClick="location.replace(\'?mod='.$vmod.'&cmd=farmasi_new_transfer_obat_alkes_rev&mode=firstload&from='.$from.'&'.MYSID.'\')"',
                       'HIDE'            => "style='display: none;'",
                       'VIS_COST'        => "no",
          'CKATBARANG'      => $comb_kat,
          'COMB_MATERIAL_GROUP'   => $comb_material_group,                                         
        ));
        
        if ($cari == "Cari" || $xls == 'yes')
        {
            if ($pemesan != "")
            {
                $addsql .= " AND e.login_name LIKE '%$pemesan%'";
            }
            
            if ($brg != "")
            {
                $addsql .= " AND (lower(b.kode_brg) LIKE lower('%$brg%') OR lower(b.nama_brg) LIKE lower('%$brg%'))";
            }
        }
    
        
        if ($cari == "Cari" || $xls == 'yes')
        {
            
        $sql_j = "SELECT a.kode_spbgk,
                        f.banyak, f.kode_brg
            FROM spb_gudang_kecil a 
                 JOIN v_ruang b ON (a.kode_gk=b.kode_ruang) 
              --LEFT JOIN skb_gudang_besar d ON (d.kode_spbgk=a.kode_spbgk),
                spb_gudang_kecil_d f 
               JOIN mst_barang g ON (f.kode_brg=g.kode_brg)       
            WHERE 
              ((a.status<>'') 
              --((a.status<>'' AND a.status<>'0') 
              OR (a.status='0' AND  d.status='1'))
              AND a.is_farmasi='t'
              AND is_purchase='f'
              AND f.kode_spbgk=a.kode_spbgk";
                    
        //echo '<pre>'.$sql.'</pre>';kode_gk"] = $kode_gk_asal;
                            //$rec["reff_kode_gk
            
            if($kode_gk_kirim!='-1')
            {
                $addsql .= " AND a.kode_gk=$kode_gk_kirim"; 
            } else
                $addsql .= $sql_gudang2;

            if($kode_gk_terima!='-1')
            {
                $addsql .= " AND a.reff_kode_gk=$kode_gk_terima";
            }
      
      $addsql .= ($kat !='') ? " AND b.kel_brg='".$kat."'" : "";
      $addsql .= ($mat_group!='') ? " AND b.kode_benbrg='$mat_group' ": '';
            
            $sql = "SELECT a.kode_brg,a.gltid,a.reff_kode_gk,
                            a.kode_satuan,a.reff_code,a.trans_date,
                            b.nama_brg, 
                            c.otoritas_d as pengirim, 
                            d.otoritas_d as penerima,
                            e.login_name, a.other_reff_code as kode_spbgk,
                            SUM(a.vol) as vol, SUM(a.credit) AS nominal                          
                    FROM gl_transdetail a
                         LEFT JOIN mst_otoritas_d c ON a.kode_gk = c.kode_otoritas_d
                         LEFT JOIN mst_otoritas_d d ON a.reff_kode_gk = d.kode_otoritas_d,
                         mst_barang b, web_users e, gl_trans f
                    WHERE a.vol<0
                         AND a.gttid=52 AND (a.gttid_sub_type<>'yes' OR a.gttid_sub_type IS NULL)
                         AND a.kode_brg=b.kode_brg
                         AND a.modify_id=e.pid AND a.gltid = f.gltid 
                         AND DATE(a.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2')
                         {$addsql}
                    GROUP BY a.kode_brg,a.gltid, a.kode_satuan,a.reff_code,a.trans_date,
                            b.nama_brg, pengirim, penerima,a.other_reff_code, e.login_name, a.reff_kode_gk
                    ORDER BY a.trans_date DESC, b.nama_brg";
            
        if(!empty($this->P))  $arr=$this->P;
        else if(!empty($this->Q)) $arr=$this->Q;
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
          $tpl->assign('row','<tr><td align="left" colspan="11">Data tidak ditemukan</td></tr>');
        } 
        $no=1*$arr['row']*$maxnum;
        $det=0;
            $d = new dateparse;
      $kode = "";
        while(!$rs->EOF)
        {
          $fungsi="<a href='#'><img border='0' src='images/icns/edit.gif' onClick=\"confirm_fungtion('?mod=farmasi_add_penerimaan_obat_alkes&act=2&id=".$rs->fields['gltid']."','2');\"></a>";
          $fungsi='';
          
          
                $det++;
                
          if ($rs->fields['coaid_ap']!="")$coa_name=$base->dbGetOne(" select coaname from gl_coa a where coaid=".$rs->fields['coaid_ap']);
          
                $del   = "?mod=farmasi_transfer_obat_alkes&cmd=farmasi_list_transfer_obat_alkes&delete=delete&gltid={$rs->fields['gltid']}&kodebrg=".($rs->fields['kode_brg'])."&kode_gk={$rs->fields['reff_kode_gk']}&brg={$brg}&tgl1={$tgl1}&tgl2={$tgl2}&pemesan={$pemesan}&".MYSID;
                #$del   = "<a id=\"del\" href='{$del}'><img border='0' title='Remove item' src='images/mark1.gif'></a>"; 
    $del   = "<a id=\"del\" href='#' onclick=\"otorisasi('".$rs->fields['gltid']."_".$rs->fields['kode_brg']."_".$rs->fields['reff_kode_gk']."_".$rs->fields['brg']."_".$rs->fields['tgl1']."_".$rs->fields['tgl2']."_".$rs->fields['pemesan']."');\"><img border='0' title='Remove item' src='images/mark1.gif'></a>"; 
                $print = "<a id=\"print\" href='' onclick=\"window.open('print.php?mod=print_transfer&gltid=".$rs->fields['gltid']."','Window1','menubar=no,,,toolbar=no');\"><img border='0' title='Print items' src='images/tb_print.png'></a>";
                
      
      if($kode!=$rs->fields['reff_code'])
              {
        $no++;
        $tpl->assignDynamic('row',array(
                    'VNO'       => '',//$no.'.',
                    'VKODE'     => '<strong>'.$rs->fields['reff_code'].'</strong>',
                    'VSPBGK'    => $rs->fields['kode_spbgk'],
                    'VPETUGAS'  => $rs->fields['login_name'],
            'VTANGGAL'  => '<strong>'.date('d M Y, H:i',strtotime($rs->fields['trans_date'])).'</strong>', 
                    'VSPB'      => $rs->fields['kode_brg']." :: ".$rs->fields['nama_brg'],
                    'VPENERIMA' => $rs->fields['penerima'],
                    'VPENGIRIM' => $rs->fields['pengirim'],
                    'VJUMLAH'   => trim($rs->fields['vol'], "-")."&nbsp;".$rs->fields['kode_satuan'],
                    'VJMLREQ'   => $rs->fields['banyak'] ? $rs->fields['banyak']." ".$rs->fields['kode_satuan'] : "", 
                    'VNOMINAL'  => $rs->fields['nominal'],
                    'VFUNGSI'   => $print." ".$del,
                    'SID'       => MYSID,
                  ));
          
        }
      else
        {
      $tpl->assignDynamic('row',array(
                    'VNO'       => "",
                    'VKODE'     => "",
                    'VSPBGK'    => $rs->fields['kode_spbgk'],
                    'VPETUGAS'  => "",
            'VTANGGAL'  => "", 
                    'VSPB'      => $rs->fields['kode_brg']." :: ".$rs->fields['nama_brg'],
                    'VPENERIMA' => "",
                    'VPENGIRIM' => "",
                    'VJUMLAH'   => trim($rs->fields['vol'], "-")."&nbsp;".$rs->fields['kode_satuan'],
                    'VJMLREQ'   => $rs->fields['banyak'] ? $rs->fields['banyak']." ".$rs->fields['kode_satuan'] : "", 
                    'VNOMINAL'  => $rs->fields['nominal'],
                    'VFUNGSI'   => $del,
                    
                  ));
           
              }
        $kode = $rs->fields['reff_code'];
        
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
    
  function sub_farmasi_list_transfer_obat_alkes($base) /*{{{*/
  {
    // if($this->S['userdata']->pid==1) $base->db->debug = true;  

    $tpl = $base->_get_tpl('farmasi_list_transfer_obat_alkes.html');
    $tpl->defineDynamicBlock('row');
    
    $cari           = $this->get_var('search');
    $xls            = $this->get_var('xls');
    $tgl1           = $this->get_var('tgl1',date('01-m-Y'));
    $tgl2           = $this->get_var('tgl2',date('d-m-Y'));
    $pemesan        = str_replace("'","''",$this->get_var('pemesan'));
    $brg            = str_replace("'","''",$this->get_var('brg'));
    $kode_gk_kirim  = $this->get_var('kode_gk_kirim','-1');
    $kode_gk_terima = $this->get_var('kode_gk_terima','-1');
    $kat            = $this->get_var('kat');
    $mat_group      = $this->get_var('mat_group');
    if($cari =='Cari'){
    	$chkb           = $this->get_var('chkb');
    }
    else{
	$chkb           = $this->get_var('chkb',1);
    }	   
    $chk_trx_verif  = $this->get_var('chk_trx_verif');

    $from           = $this->get_var('from');   
    if($from=='depo') {
      $vmod = 'depo_transfer_obat_alkes';
      $title = $base->getLang('Distribusi Obat / Alkes');

      $depo_t_konfirm = $this->get_var('t_konfirm');
      if ( $depo_t_konfirm == 't' ) {
        $title = $base->getLang('Konfirmasi Distribusi');
      }
    }
    elseif($from=='apotek') {
      $vmod = 'apotek_farmasi_transfer_obat_alkes';
      $title = $base->getLang('Distribusi Obat / Alkes');

      $apotek_t_konfirm = $this->get_var('t_konfirm');
      if ( $apotek_t_konfirm == 't' ) {
        $title = $base->getLang('Konfirmasi Distribusi');
      }
    }
    else {
      # $vmod = 'farmasi_transfer_obat_alkes';
      $vmod = $this->get_var('mod');
      $title = $base->getLang('Distribusi Barang');
    }
            
    $tpl->assign("ALERTS","");
        
    if ($xls == 'yes')
    {
      $tpl->defineDynamicBlock(array('row','xlshide'));
      $tpl->Assign('xlshide','');
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=stok_status_report.xls');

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
        $ada = false;

        //check dan cari kemungkinan minus hari per hari bila ada yg di hapus
        $sql = "SELECT trans_date, kode_gk,kode_brg,reff_date,kode_satuan,sum(vol) AS vol
          FROM gl_transdetail WHERE vol>0 and gltid={$gltid} AND kode_brg='{$kdbrg}'
          GROUP BY trans_date,kode_gk,kode_brg,reff_date,kode_satuan";
        $rs = $base->dbquery($sql);
        while (!$rs->EOF)
        {
          /**
          $sql = "SELECT a.trans_date
            FROM (SELECT DISTINCT trans_date FROM inventory_daily) a WHERE a.trans_date >= '{$rs->fields['trans_date']}'
            AND (get_valid_qty('{$rs->fields['kode_brg']}','{$rs->fields['kode_satuan']}',{$rs->fields['kode_gk']},a.trans_date, '{$rs->fields['reff_date']}')-{$rs->fields['vol']}) < 0
            LIMIT 1";
          **/
          $sql = "SELECT get_minus_date('{$rs->fields['kode_brg']}','{$rs->fields['kode_satuan']}',{$rs->fields['kode_gk']},'{$rs->fields['reff_date']}',{$rs->fields['vol']},'{$rs->fields['trans_date']}', DATE(NOW()))";
          $cek = $base->dbGetOne($sql);
          if ($cek != '')
          {
            $brg = $rs->fields['kode_brg'];
            $ada  = true;
            break;
          }
          $rs->moveNext();
        }

        if ($ada)
        {            
            $alert = "<script language='javascript'>alert('Transaksi tidak bisa dihapus.\\nKarena stok barang bisa minus di $cek');";
            $alert .= "location.replace(\"?mod=farmasi_transfer_obat_alkes&cmd=farmasi_list_transfer_obat_alkes&xls=&tgl1={$tgl1}&tgl2={$tgl2}&brg={$brg}&pemesan={$pemesan}&search=Search&".MYSID."\");</script>";
            die($alert);
            $tpl->assign("ALERTS",$alert);
        }
        else
        {
            $sql = "SELECT DISTINCT DATE(trans_date) AS trans_date,kode_gk,kode_brg FROM gl_transdetail
              WHERE gltid={$gltid}";
            $rs = $base->dbquery($sql);
            $updates = array();
            //$inkdbrg = ''; //ga perlu, krn del per item
            while (!$rs->EOF)
            {
              $updates[$rs->fields['kode_gk']] = $rs->fields;
              //$inkdbrg .= "'" . $rs->fields['kode_brg'] . "',";
              $rs->moveNext();
            }
            $inkdbrg = trim($inkdbrg, ',');

            $base->dbquery("BEGIN");
            $this->inventory_lock_system($base,$gk,array($kdbrg));            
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

            //update inventory_daily per gudang tsb
            //aman krn transfer cuma ke 1 gudang aja
            foreach ($updates as $k=>$v)
            {
              # $this->_lock_sql($base, $v['kode_gk']);
              $base->dbquery($this->_new_lock_sql_gk($base,$v['kode_gk']));
              $sql = "SELECT refresh_inventory_daily('{$v['trans_date']}', '{$v['trans_date']}', {$v['kode_gk']}, ARRAY['{$kdbrg}'])";
              $base->dbquery($sql);
            }
            //$base->db->rollbackTrans();
            //die("a");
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

    $t_konfirm = 'f';
    if ( $this->get_var('mod') == 'farmasi_transfer_obat_alkes_konfirm' || 
        ($from == 'depo' && $depo_t_konfirm == 't') ||
        ($from == 'apotek' && $apotek_t_konfirm == 't') )
    {
      $t_konfirm = 't';
      $chkb = $this->get_var('search') == '' ? '1' : $chkb;
    }

    //$title = "Transfer Barang";
    $hide_btn_baru = '';

    if( $t_konfirm == 't') $title = $base->getLang('Konfirmasi Obat / Alkes');

    if ($_SESSION['userdata']->is_admin == 'f')
    {

      $d_gudang = $base->dbGetOne("SELECT gudang FROM web_users WHERE pid = ".$_SESSION['userdata']->pid);
      $a_gudang = unserialize($d_gudang);
      $new_gudang = @implode(",", $a_gudang);

      if ($new_gudang == '') {
        $sql_gudang = " AND kode_otoritas_d IN (-9999999)";
        $sql_gudang2 = " AND a.kode_gk IN (-9999999)";
        $sql_gudang3 = " AND (CASE WHEN '{$chkb}' = '1' THEN a.subid ELSE a.reff_kode_gk END) IN (-9999999)";
      } else {
        $sql_gudang = " AND kode_otoritas_d IN ($new_gudang)";
        $sql_gudang2 = " AND a.kode_gk IN ($new_gudang)";
        $sql_gudang3 = " AND (CASE WHEN '{$chkb}' = '1' THEN a.subid ELSE a.reff_kode_gk END) IN ($new_gudang)";
      }
    }

    if ( $t_konfirm == 't' )
    {
      $hide_btn_baru = 'style="display:none;"';


      $sql_gk_terima = "(SELECT 'ALL' AS otoritas_d, '-1' AS kode_otoritas_d)
                         UNION ALL
                        (SELECT otoritas_d, kode_otoritas_d FROM mst_otoritas_d WHERE kode_otoritas_d NOT IN ('-3','-2') $sql_gudang ORDER BY otoritas_d)";

      $sql_gk_kirim = "(SELECT 'ALL' AS otoritas_d, '-1' AS kode_otoritas_d)
                        UNION ALL
                       (SELECT otoritas_d, kode_otoritas_d FROM mst_otoritas_d WHERE kode_otoritas_d NOT IN ('-3','-2') ORDER BY otoritas_d)";
    }
    else
    {
      $sql_gk_terima = "(SELECT 'ALL' AS otoritas_d, '-1' AS kode_otoritas_d)
                         UNION ALL
                        (SELECT otoritas_d, kode_otoritas_d FROM mst_otoritas_d WHERE kode_otoritas_d NOT IN ('-3','-2') ORDER BY otoritas_d)";

      $sql_gk_kirim = "(SELECT 'ALL' AS otoritas_d, '-1' AS kode_otoritas_d)
                        UNION ALL
                       (SELECT otoritas_d, kode_otoritas_d FROM mst_otoritas_d WHERE kode_otoritas_d NOT IN ('-3','-2') $sql_gudang ORDER BY otoritas_d)";
    }

    $rs_terima = $base->dbQuery($sql_gk_terima);
    $cb_terima = $rs_terima->getMenu2('kode_gk_terima',$kode_gk_terima,false,0,true,'class="textbox" id="kode_gk_terima"');

    
    $rs_kirim = $base->dbQuery($sql_gk_kirim);
    $cb_kirim  = $rs_kirim->getMenu2('kode_gk_kirim',$kode_gk_kirim,false,0,true,'class="textbox" id="kode_gk_kirim"');

    $sql_katbarang = "SELECT kel_brg,kel_brg FROM mst_kel_brg  ORDER BY kel_brg";
    $rs_barang = $base->dbquery($sql_katbarang);
    $comb_kat=$rs_barang->getMenu2('kat',$kat,true,0,true,'class="textbox" id="kat"'); 
    
    $sql_material= "SELECT bentuk, kode_bentuk FROM mst_bentuk ORDER BY bentuk";
    $rs_material_group=$base->dbQuery($sql_material); 
    $comb_material_group=$rs_material_group->getMenu2('mat_group',$mat_group,true,0,true,'class="textbox" id="mat_group"');
    
    $tpl->assign(array(
      'hide_btn_baru'   => $hide_btn_baru,
      't_konfirm'       => $t_konfirm,
      'VCAMP'           => $vcamp,
      'VCHKB'           => ($chkb==1)?'checked="checked"':'',
      'VCHKB_TRX_VERIF' => ($chk_trx_verif==1)?'checked="checked"':'',
      'VCPR'            => $vcpr,
      'VMOD'            => $vmod,
      'VCMD'            => 'farmasi_list_transfer_obat_alkes',
      'VFROM'           => $from,
      'Barang'          => $base->getLang('Barang'),
      'Tanggal Awal'    => $base->getLang('Tanggal Awal'),
      'Tanggal Akhir'   => $base->getLang('Tanggal Akhir'),
      'Gudang Penerima' => $base->getLang('Gudang Penerima'),
      'Gudang Pengirim' => $base->getLang('Gudang Pengirim'),
      'tgl1'            => $tgl1,
      'tgl2'            => $tgl2,
      'CB_PENERIMA'     => $cb_terima,
      'CB_PENGIRIM'     => $cb_kirim,
      'brg'             => $this->get_var("brg"),
      'pemesan'         => $this->get_var("pemesan"),
      'TITLE'           => $title,
      'ITEM'            => $base->getLang('Nama barang'),
      'TANGGAL'         => $base->getLang('Tanggal'),
      'ITEM'            => $base->getLang('Nama barang'),
      'KODE'            => $base->getLang('Kode transfer'),
      'SPBGK'           => $base->getLang('Kode SPBGK'),
      'PETUGAS'         => $base->getLang('Petugas'),
      //'JUMLAH'          => $base->getLang('Jumlah<br>Kirim'),
      //'JMLREQ'          => $base->getlang('Jumlah<br>permintaan'),
      'JUMLAH'          => $base->getLang('Jumlah Yang Di Distribusi'), // andri faj
      'JMLREQ'          => $base->getlang('Jumlah Yang Dipesan'), // andri faj
      'PENGIRIM'        => $base->getLang('Pengirim'),
      'PENERIMA'        => $base->getLang('Penerima'),
      'NO'              => $base->getLang('no'),
      'FUNGSI'          => $base->getLang('Fungsi'),
      'ONCLICK'         => 'onClick="location.replace(\'?mod='.$vmod.'&cmd=farmasi_new_transfer_obat_alkes_rev&mode=firstload&from='.$from.'&'.MYSID.'\')"',
      'HIDE'            => "style='display: none;'",
      'VIS_COST'        => "no",
      'CKATBARANG'      => $comb_kat,
      'COMB_MATERIAL_GROUP'   => $comb_material_group,                                         
    ));
        
    if ($cari == "Cari" || $xls == 'yes')
    {
        if ($pemesan != "")
        {
            $addsql .= " AND LOWER(e.name_real) LIKE LOWER('%$pemesan%')";
        }
        
        if ($brg != "")
        {
            $addsql .= " AND (lower(b.kode_brg) LIKE lower('%$brg%') OR lower(b.nama_brg) LIKE lower('%$brg%'))";
        }
    }
    
        
    if ($cari == "Cari" || $xls == 'yes')
    {            
      $sql_j = "SELECT a.kode_spbgk, f.banyak, f.kode_brg
                FROM spb_gudang_kecil a 
                    JOIN v_ruang b ON (a.kode_gk=b.kode_ruang) 
                    --LEFT JOIN skb_gudang_besar d ON (d.kode_spbgk=a.kode_spbgk),
                    spb_gudang_kecil_d f 
                    JOIN mst_barang g ON (f.kode_brg=g.kode_brg)       
                WHERE 
                    ((a.status<>'') 
                    --((a.status<>'' AND a.status<>'0') 
                    OR (a.status='0' AND  d.status='1'))
                    AND a.is_farmasi='t'
                    AND is_purchase='f'
                    AND f.kode_spbgk=a.kode_spbgk";                    
        //echo '<pre>'.$sql.'</pre>';kode_gk"] = $kode_gk_asal;
        //$rec["reff_kode_gk
            
        if($kode_gk_kirim!='-1')
        {
            $addsql .= " AND a.kode_gk=$kode_gk_kirim"; 
        } else
            $addsql .= $t_konfirm == 't' ? '' : $sql_gudang2;

        if($kode_gk_terima!='-1')
        {
            #$addsql .= " AND a.reff_kode_gk=$kode_gk_terima";
            $addsql .= " AND (CASE WHEN '$chkb' = '1' THEN a.subid ELSE a.reff_kode_gk END) = $kode_gk_terima";
        } else
		$addsql .= $t_konfirm == 't' ? $sql_gudang3 : '';

	if($chkb=='1' && $chk_trx_verif=='1'){
		$addsql .="";
	}
	else{
		  if($chkb=='1'){
          $addsql .= " AND a.other_value=-1 ";
        } else {
          $addsql .= " AND a.other_value=0 ";
        }

        if($chk_trx_verif != '1') {
          $addsql .= " AND a.kode_gk<>-3";
        } else {
          $addsql .= "";
        }

	}

        /*if($chkb=='1'){
          $addsql .= " AND a.other_value=-1 ";
        } else {
          $addsql .= " AND a.other_value=0 ";
        }

        if($chk_trx_verif != '1') {
          $addsql .= " AND a.kode_gk<>-3";
        } else {
          $addsql .= "";
	}*/
        //echo "<pre>$addsql</pre>";
      
        $addsql .= ($kat !='') ? " AND b.kel_brg='".$kat."'" : "";
        $addsql .= ($mat_group!='') ? " AND b.kode_benbrg='$mat_group' ": '';
            
            $sql = "SELECT a.kode_brg,a.gltid,a.reff_kode_gk,
                            a.kode_satuan,a.reff_code,a.trans_date,
                            b.nama_brg, 
                            c.otoritas_d as pengirim, 
                            d.otoritas_d as penerima,
                            e.login_name, a.other_reff_code as kode_spbgk,
                            SUM(a.vol) as vol, SUM(a.credit) AS nominal                          
                    FROM gl_transdetail a
                         LEFT JOIN mst_otoritas_d c ON a.kode_gk = c.kode_otoritas_d
                         LEFT JOIN mst_otoritas_d d ON a.reff_kode_gk = d.kode_otoritas_d,
                         mst_barang b, web_users e, gl_trans f
                    WHERE a.vol<0
                         AND a.gttid=52 AND (a.gttid_sub_type<>'yes' OR a.gttid_sub_type IS NULL)
                         AND a.kode_brg=b.kode_brg
                         AND a.modify_id=e.pid AND a.gltid = f.gltid 
                         AND DATE(a.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2')
                         {$addsql}
                    GROUP BY a.kode_brg,a.gltid, a.kode_satuan,a.reff_code,a.trans_date,
                            b.nama_brg, pengirim, penerima,a.other_reff_code, e.login_name, a.reff_kode_gk
                    ORDER BY a.trans_date DESC, b.nama_brg";

        $sql = "SELECT f.description,a.kode_brg,a.gltid,a.reff_kode_gk,
                            a.kode_satuan,a.reff_code,a.trans_date,
              gg.trans_date as verif_date, 
              age(gg.trans_date,a.trans_date) as selisih_date,
                            b.nama_brg,b.kel_brg, 
                            /*c.otoritas_d as pengirim, 
                            d.otoritas_d as penerima, */
              (CASE WHEN a.kode_gk=-3 THEN (SELECT otoritas_d FROM mst_otoritas_d WHERE kode_otoritas_d=a.subid)||'-'||c.otoritas_d ELSE c.otoritas_d END) as pengirim, 
              (CASE WHEN a.reff_kode_gk=-3 THEN d.otoritas_d||'-'||(SELECT otoritas_d FROM mst_otoritas_d WHERE kode_otoritas_d=a.subid) ELSE d.otoritas_d END) as penerima, 
                            e.name_real as login_name, a.other_reff_code as kode_spbgk,a.other_value,xy.name_real as petugas_penerima,
                            SUM(a.vol) as vol, SUM(a.credit) AS nominal,h.banyak,h.kode_satuan as satuan_pesan
                    FROM gl_transdetail a
             LEFT JOIN (
              select g.other_code, g.kode_brg, g.trans_date, g.create_id
              from gl_transdetail g 
              where g.other_code IS NOT NULL AND g.gttid=52 AND g.vol<0 AND g.kode_gk=-3
              group by  g.other_code, g.kode_brg, g.trans_date, g.create_id
             ) gg ON (a.gltid::TEXT=gg.other_code AND gg.kode_brg=a.kode_brg)
                         LEFT JOIN mst_otoritas_d c ON a.kode_gk = c.kode_otoritas_d
                         LEFT JOIN person xy ON xy.pid=gg.create_id
                         LEFT JOIN mst_otoritas_d d ON a.reff_kode_gk = d.kode_otoritas_d
                         LEFT JOIN spb_gudang_kecil_d h ON (h.kode_spbgk = a.other_reff_code AND h.kode_brg = a.kode_brg),
                         mst_barang b, person e, gl_trans f
                    WHERE a.vol<0
                         AND a.gttid=52 AND (a.gttid_sub_type<>'yes' OR a.gttid_sub_type IS NULL)
                         AND a.kode_brg=b.kode_brg
                         AND a.modify_id=e.pid AND a.gltid = f.gltid 
                         AND DATE(a.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2')
                         {$addsql}
                        {$addsqllog}
                    GROUP BY f.description,a.kode_brg,a.gltid, a.kode_satuan,a.reff_code,a.trans_date,verif_date,
                            b.nama_brg, pengirim, penerima,a.other_reff_code, login_name, a.reff_kode_gk,b.kel_brg,a.other_value,petugas_penerima,h.banyak,h.kode_satuan
                    ORDER BY a.trans_date DESC, b.nama_brg";

        //query jumlah yang belum confirm
        if($chkb==1) {
          $sql_unconfirm = " SELECT COUNT(a.reff_code) 
                              FROM (
                                SELECT a.reff_code
				FROM (".$sql.") a 
				where a.other_value = -1
                                GROUP BY a.reff_code
                              ) a";
          $jumlah_unconfirm = $base->dbgetone($sql_unconfirm);
          $tpl->assign('VCOUNT_UNCONFIRM',$jumlah_unconfirm);
        } else {
          $tpl->assign('VCOUNT_UNCONFIRM','');
        }
            
        if(!empty($this->P))  $arr=$this->P;
        else if(!empty($this->Q)) $arr=$this->Q;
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
          $tpl->assign('row','<tr><td align="left" colspan="11">Data tidak ditemukan</td></tr>');
        } 
        $no=1*$arr['row']*$maxnum;
        $det=0;
            $d = new dateparse;
      $kode = "";
        while(!$rs->EOF)
        {
          $fungsi="<a href='#'><img border='0' src='images/icns/edit.gif' onClick=\"confirm_fungtion('?mod=farmasi_add_penerimaan_obat_alkes&act=2&id=".$rs->fields['gltid']."','2');\"></a>";
          $fungsi='';
          
          
                $det++;
                
          if ($rs->fields['coaid_ap']!="")$coa_name=$base->dbGetOne(" select coaname from gl_coa a where coaid=".$rs->fields['coaid_ap']);
          
                $del   = "?mod=farmasi_transfer_obat_alkes&cmd=farmasi_list_transfer_obat_alkes&delete=delete&gltid={$rs->fields['gltid']}&kodebrg=".($rs->fields['kode_brg'])."&kode_gk={$rs->fields['reff_kode_gk']}&brg={$brg}&tgl1={$tgl1}&tgl2={$tgl2}&pemesan={$pemesan}&".MYSID;
                #$del   = "<a id=\"del\" href='{$del}'><img border='0' title='Remove item' src='images/mark1.gif'></a>"; 
    $del   = "<a id=\"del\" href='#' onclick=\"otorisasi('".$rs->fields['gltid']."_".$rs->fields['kode_brg']."_".$rs->fields['reff_kode_gk']."_".$rs->fields['brg']."_".$rs->fields['tgl1']."_".$rs->fields['tgl2']."_".$rs->fields['pemesan']."');\"><button class='btn btn-default'>HAPUS</button></a>"; 
                $print = "<a id=\"print\" href='' onclick=\"window.open('print.php?mod=print_transfer&gltid=".$rs->fields['gltid']."','Window1','menubar=no,,,toolbar=no');\"><button class='btn btn-default'>CETAK</button></a>";

          if ( $t_konfirm == 't' ) {
            $del = '';
          }

          // s: konfirmasi transfer item
          $konfirm ='';
          if($rs->fields['reff_kode_gk']==-3 && $rs->fields['other_value']=='-1' && $t_konfirm == 't')
          {
            $konfirm = "<a id=\"konfirmasi\" href='?mod=".$vmod."&cmd=konfirm_transfer&from=".$from."&gltid=".$rs->fields['gltid']."&t_konfirm=".$t_konfirm."'><button class='btn btn-default'>KONFIRMASI</button></a>";
            //$uncek=$base->dbGetOne(" select count(gltdid) as jml from gl_transdetail where kode_gk=-3 and gttid=52 and and other_value=-1 ");   
            $konfirm =($kosong==$rs->fields['reff_code'])?'':$konfirm;            
          } else if ($rs->fields['other_value']=='0' && $t_konfirm == 't') {
            $konfirm = "<a href='?mod=".$vmod."&cmd=cancel_konfirmasi&from=".$from."&gltid=".$rs->fields['gltid']."' onClick='return confirm(\"Cancel konfirmasi akan mengurangi stok di gudang penerima, lanjutkan ?\");'><button class='btn btn-default'>BATAL KONFIRMASI</button></a>";
          }
          // e: konfirmasi transfer item

      if($kode!=$rs->fields['reff_code'])
              {
        $no++;
        $tpl->assignDynamic('row',array(
                    'VNO'       => '',//$no.'.',
                    'VKODE'     => '<strong>'.$rs->fields['reff_code'].'</strong>',
                    'VSPBGK'    => $rs->fields['kode_spbgk'],
                    'VPETUGAS'  => $rs->fields['login_name'],
            'VTANGGAL'  => '<strong>'.date('d M Y, H:i',strtotime($rs->fields['trans_date'])).'</strong>', 
                    'VSPB'      => $rs->fields['kode_brg']." :: ".$rs->fields['nama_brg'],
                    'VPENERIMA' => $rs->fields['penerima'],
                    'VPENGIRIM' => $rs->fields['pengirim'],
                    'VJUMLAH'   => trim($rs->fields['vol'], "-")."&nbsp;".$rs->fields['kode_satuan'],
                    'VJMLREQ'   => $rs->fields['banyak'] ? $rs->fields['banyak']." ".$rs->fields['satuan_pesan'] : "", 
                    'VNOMINAL'  => $rs->fields['nominal'],
                    'VDESC' 		=> $rs->fields['description'],
                    'VFUNGSI'   => $print." ".$konfirm,
                    'VDELETE'   => $del,
                    'SID'       => MYSID,
                  ));
          
        }
      else
        {
//          $tpl->assign('VCOUNT_UNCONFIRM','');
      $tpl->assignDynamic('row',array(
                    'VNO'       => "",
                    'VKODE'     => "",
                    'VSPBGK'    => $rs->fields['kode_spbgk'],
                    'VPETUGAS'  => "",
            'VTANGGAL'  => "", 
                    'VSPB'      => $rs->fields['kode_brg']." :: ".$rs->fields['nama_brg'],
                    'VPENERIMA' => "",
                    'VPENGIRIM' => "",
                    'VJUMLAH'   => trim($rs->fields['vol'], "-")."&nbsp;".$rs->fields['kode_satuan'],
                    'VJMLREQ'   => $rs->fields['banyak'] ? $rs->fields['banyak']." ".$rs->fields['satuan_pesan'] : "", 
                    'VNOMINAL'  => $rs->fields['nominal'],
                    'VDESC' 		=> "",
                    #'VFUNGSI'   => $del,
                    'VFUNGSI'   => "",
                    'VDELETE'   => $del,
                  ));
           
              }
        $kode = $rs->fields['reff_code'];
        
          $tpl->parseConcatDynamic('row');
          $rs->movenext();
        }
        
        }
        else
        {
            $tpl->assign('row','');
            $tpl->assign("PREVNEXT"," ");
            $tpl->assign('VCOUNT_UNCONFIRM','');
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
    
    function sub_farmasi_list_transfer_obat_alkes_nobatch($base) /*{{{*/
  {
      
    $tpl = $base->_get_tpl('farmasi_list_transfer_obat_alkes.html');
    $tpl->defineDynamicBlock('row');
    //$tpl2->defineDynamicBlock('row2');
    $cari = $this->get_var('search');
        $xls = $this->get_var('xls');
        
        $tgl1         = $this->get_var('tgl1',date('01-m-Y'));
        $tgl2       = $this->get_var('tgl2',date('d-m-Y'));
        $pemesan        = $this->get_var('pemesan');
        $brg          = $this->get_var('brg');
        $kode_gk_kirim  = $this->get_var('kode_gk_kirim','-1');
        $kode_gk_terima = $this->get_var('kode_gk_terima','-1');
        
        //$base->db->debug = true;
    $from = $this->get_var('from');
    $version = $this->get_var('version');
        
    if($from=='depo')
            $vmod = 'depo_transfer_obat_alkes';
    elseif($from=='apotek')
      $vmod = 'apotek_farmasi_transfer_obat_alkes';
    else
            $vmod = 'farmasi_transfer_obat_alkes';
        
    if($version=='batch')
        {
            $cmd = 'farmasi_list_transfer_obat_alkes_nobatch';
            $onclick = 'onclick="location.replace(\'?mod='.$vmod.'&cmd=farmasi_new_transfer_obat_alkes_batch&mode=firstload&from='.$from.'&version='.$version.'&'.MYSID.'\')"';
        }
        else
        {
            $cmd = 'farmasi_list_transfer_obat_alkes';
            $onclick = 'onclick="location.replace(\'?mod='.$vmod.'&cmd=farmasi_new_transfer_obat_alkes_rev&mode=firstload&from='.$from.'&'.MYSID.'\')"';
        }
            
        $tpl->assign("ALERTS","");
        //$base->db->debug = true;
        if ($this->get_var('xls') == 'yes')
        {
          $tpl->defineDynamicBlock(array('row','xlshide'));
          $tpl->Assign('xlshide','');
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename=stok_status_report.xls');
    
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
            
            /*$sql_1 =  "SELECT * from gl_transdetail 
                       WHERE kode_brg='{$kdbrg}' AND kode_gk={$gk} AND gltid={$gltid}
                       ORDER BY reff_date";*/
                       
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
                $base->db->beginTrans();
                # $base->dbquery($this->lock_sql);
                $base->dbquery($this->_new_lock_sql_gk($base,$gk));
                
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
                //$base->db->rollbackTrans();
                //die("a");
                $base->db->commitTrans();
                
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
    
        $sql_gk_terima = "(SELECT 'ALL' AS otoritas_d, '-1' AS kode_otoritas_d)
                           UNION ALL
                          (SELECT otoritas_d, kode_otoritas_d FROM mst_otoritas_d ORDER BY otoritas_d)";
    
        $rs_terima = $base->dbQuery($sql_gk_terima);
    
        $cb_terima = $rs_terima->getMenu2('kode_gk_terima',$kode_gk_terima,false,0,true,'class="textbox" id="kode_gk_terima"');
        $rs_terima->movefirst();
        $cb_kirim  = $rs_terima->getMenu2('kode_gk_kirim',$kode_gk_kirim,false,0,true,'class="textbox" id="kode_gk_kirim"');
        
    $tpl->assign(array('VCAMP' =>$vcamp,
                       'VCPR'            => $vcpr,
                       'VMOD'            => $vmod,
                       'VCMD'            => $cmd,
                       'VFROM'           => $from,
                       'VERSION'         => $version,
                       'Barang'          => $base->getLang('Barang'),
                       'Tanggal Awal'    => $base->getLang('Tanggal Awal'),
                       'Tanggal Akhir'   => $base->getLang('Tanggal Akhir'),
                       'Gudang Penerima' => $base->getLang('Gudang Penerima'),
                       'Gudang Pengirim' => $base->getLang('Gudang Pengirim'),
                       'tgl1'            => $tgl1,
                       'tgl2'            => $tgl2,
                       'CB_PENERIMA'     => $cb_terima,
                       'CB_PENGIRIM'     => $cb_kirim,
                       'brg'             => $brg,
                       'pemesan'         => $pemesan,
                       'TITLE'           => ($version=='batch')?$base->getLang('Transfer Obat/Alkes Dengan Batch Number'):$base->getLang('Transfer Obat/Alkes'),
                       'ITEM'            => $base->getLang('Nama barang'),
                       'TANGGAL'         => $base->getLang('Tanggal'),
                       'ITEM'            => $base->getLang('Nama barang'),
                       'KODE'            => $base->getLang('Kode transfer'),
                       'SPBGK'           => $base->getLang('Kode SPBGK'),
                       'PETUGAS'         => $base->getLang('Petugas'),
                       'JUMLAH'          => $base->getLang('Jumlah<br>Kirim'),
                       'JMLREQ'          => $base->getlang('Jumlah<br>permintaan'),
                       'PENGIRIM'        => $base->getLang('Pengirim'),
                       'PENERIMA'        => $base->getLang('Penerima'),
                       'NO'              => $base->getLang('no'),
                       'FUNGSI'          => $base->getLang('Fungsi'),
                       'ONCLICK'         => $onclick,
                       'HIDE'            => "style='display: none;'"                  
        ));
        
        if ($cari == "Search" || $xls == 'yes')
        {
            if ($pemesan != "")
            {
                $addsql .= " AND e.login_name LIKE '%$pemesan%'";
            }
            
            if ($brg != "")
            {
                $addsql .= " AND (lower(b.kode_brg) LIKE lower('%$brg%') OR lower(b.nama_brg) LIKE lower('%$brg%'))";
            }
        }
    
        
        if ($cari == "Search" || $xls == 'yes')
        {
            
        $sql_j = "SELECT a.kode_spbgk,
                        f.banyak, f.kode_brg
            FROM spb_gudang_kecil a 
                 JOIN v_ruang b ON (a.kode_gk=b.kode_ruang) 
              --LEFT JOIN skb_gudang_besar d ON (d.kode_spbgk=a.kode_spbgk),
                spb_gudang_kecil_d f 
               JOIN mst_barang g ON (f.kode_brg=g.kode_brg)       
            WHERE 
              ((a.status<>'') 
              --((a.status<>'' AND a.status<>'0') 
              OR (a.status='0' AND  d.status='1'))
              AND a.is_farmasi='t'
              AND is_purchase='f'
              AND f.kode_spbgk=a.kode_spbgk";
                    
        //echo '<pre>'.$sql.'</pre>';kode_gk"] = $kode_gk_asal;
                            //$rec["reff_kode_gk
            
            if($kode_gk_kirim!='-1')
            {
                $addsql .= " AND a.kode_gk=$kode_gk_kirim"; 
            }
            if($kode_gk_terima!='-1')
            {
                $addsql .= " AND a.reff_kode_gk=$kode_gk_terima";
            }
            
            $sql = "SELECT a.kode_brg,a.gltid,a.reff_kode_gk,
                            a.kode_satuan,a.reff_code,a.trans_date,
                            b.nama_brg, 
                            c.otoritas_d as pengirim, 
                            d.otoritas_d as penerima,
                            e.login_name, a.other_reff_code as kode_spbgk,
                            SUM(a.vol) as vol                            
                    FROM gl_transdetail a
                         LEFT JOIN mst_otoritas_d c ON a.kode_gk = c.kode_otoritas_d
                         LEFT JOIN mst_otoritas_d d ON a.reff_kode_gk = d.kode_otoritas_d,
                         mst_barang b, web_users e, gl_trans f
                    WHERE a.vol<0
                         AND a.gttid=52 AND a.gttid_sub_type='yes'
                         AND a.kode_brg=b.kode_brg
                         AND a.modify_id=e.pid AND a.gltid = f.gltid 
                         AND DATE(a.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2')
                         {$addsql}
                    GROUP BY a.kode_brg,a.gltid, a.kode_satuan,a.reff_code,a.trans_date,
                            b.nama_brg, pengirim, penerima,a.other_reff_code, e.login_name, a.reff_kode_gk
                    ORDER BY a.trans_date DESC, b.nama_brg";
            
        if(!empty($this->P))  $arr=$this->P;
        else if(!empty($this->Q)) $arr=$this->Q;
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
          $tpl->assign('row','<tr><td align="left" colspan="11">Data tidak ditemukan</td></tr>');
        } 
        $no=1*$arr['row']*$maxnum;
        $det=0;
            $d = new dateparse;
        while(!$rs->EOF)
        {
          $fungsi="<a href='#'><img border='0' src='images/icns/edit.gif' onClick=\"confirm_fungtion('?mod=farmasi_add_penerimaan_obat_alkes&act=2&id=".$rs->fields['gltid']."','2');\"></a>";
          $fungsi='';
          $no++;
          
                $det++;
                
          if ($rs->fields['coaid_ap']!="")$coa_name=$base->dbGetOne(" select coaname from gl_coa a where coaid=".$rs->fields['coaid_ap']);
          
                $del   = "?mod=farmasi_transfer_obat_alkes&cmd=farmasi_list_transfer_obat_alkes&delete=delete&gltid={$rs->fields['gltid']}&kodebrg=".($rs->fields['kode_brg'])."&kode_gk={$rs->fields['reff_kode_gk']}&brg={$brg}&tgl1={$tgl1}&tgl2={$tgl2}&pemesan={$pemesan}&".MYSID;
                $del   = "<a id=\"del\" href='{$del}'><img border='0' title='Remove item' src='images/mark1.gif'></a>"; 
                $print = "<a id=\"print\" href='' onclick=\"window.open('print.php?mod=print_transfer&gltid=".$rs->fields['gltid']."&with_batch=yes','Window1','menubar=no,,,toolbar=no');\"><img border='0' title='Remove item' src='images/tb_print.png'></a>";
                
                $tpl->assignDynamic('row',array(
                    'VNO'       => $no,
                    'VKODE'     => $rs->fields['reff_code'],
                    'VSPBGK'    => $rs->fields['kode_spbgk'],
                    'VPETUGAS'  => $rs->fields['login_name'],
            'VTANGGAL'  => $d->dbtstamp2string($rs->fields['trans_date']),
                    'VSPB'      => $rs->fields['kode_brg']." :: ".$rs->fields['nama_brg'],
                    'VPENERIMA' => $rs->fields['penerima'],
                    'VPENGIRIM' => $rs->fields['pengirim'],
                    'VJUMLAH'   => trim($rs->fields['vol'], "-")."&nbsp;".$rs->fields['kode_satuan'],
                    'VJMLREQ'   => $rs->fields['banyak'] ? $rs->fields['banyak']." ".$rs->fields['kode_satuan'] : "", 
                    'VFUNGSI'   => $print." ".$del,
                    'SID'       => MYSID,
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
    
    /**
     * farmasi_transfer_obat_alkes::sub_farmasi_new_transfer_obat_alkes()
     * 
     * @param mixed $base
     * @return void
   * aturan : 
    1.  coba cek asal page / modul, cek juga gudang mana asal dan tujuan
    2.  kalo depo ngga boleh milih amprah
    3.  kalo depo, asal transfer ngga boleh dari apotik dan dari warehouse
    4.  kalo apotik bisa memilih transferan dari amprahan tapi harus dicek juga tujuan amprahnya harus sama dari menu/ modulnya
     */
    function sub_farmasi_list_transfer_cost_center($base) /*{{{*/
    {
        $tpl = $base->_get_tpl('farmasi_list_transfer_obat_alkes_ciu.html');
        //$tpl->defineDynamicBlock('row');
        if($_SESSION['userdata']->pid=='1') $base->db->debug = true;
        $tgl1           = $this->get_var('tgl1',date('01-m-Y'));
        $tgl2           = $this->get_var('tgl2',date('d-m-Y'));
        $brg            = str_replace("'","''",$this->get_var('brg'));
        $pemesan        = str_replace("'","''",$this->get_var('pemesan'));
        $from           = $this->get_var('from');
        $kode_gk_kirim  = $this->get_var('kode_gk_kirim','-1');
        $kode_gk_terima = $this->get_var('kode_gk_terima','-1');
        $xls    = $this->get_var('xls'); 
    $kat            = $this->get_var('kat');
        $mat_group    = $this->get_var('mat_group');
    
    if ($xls == 'yes')
        {
      $tpl->defineDynamicBlock(array('row','xlshide'));
      $tpl->Assign('xlshide','');
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=cost_item_usage.xls');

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
    else
        {
      $tpl->defineDynamicBlock('row');
        } 
        //$base->db->debug = true;
        if($from=='apotek')
        {
            $vmod = "apotek_farmasi_transfer_obat_alkes";
            $vcmd = "farmasi_list_transfer_cost_center";
          $onclick = "onclick=window.location.replace('?mod=apotek_farmasi_transfer_obat_alkes&cmd=farmasi_new_transfer_obat_alkes_rev&mode=firstload&from=apotek&is_cost=yes&".MYSID."')";
        }else if($from=='depo')
        {
            $vmod = "depo_transfer_obat_alkes";
            $vcmd = "farmasi_list_transfer_cost_center";
            $onclick = "onclick=window.location.replace('?mod=depo_transfer_obat_alkes&cmd=farmasi_new_transfer_obat_alkes_rev&mode=firstload&from=depo&is_cost=yes&".MYSID."')";
        }
        else
        {
            $vmod = "farmasi_transfer_obat_alkes";
            $vcmd = "farmasi_list_transfer_cost_center";
      $onclick = "onclick=window.location.replace('?mod=farmasi_transfer_obat_alkes&cmd=farmasi_new_transfer_obat_alkes_rev&mode=firstload&from=&is_cost=yes&".MYSID."')";
        
        }
        
        $sql_gk_terima = "(SELECT 'ALL' AS otoritas_d, '-1' AS kode_otoritas_d)
                           UNION ALL
                          (SELECT otoritas_d, kode_otoritas_d FROM mst_otoritas_d WHERE kode_otoritas_d NOT IN ('-3','-2') ORDER BY otoritas_d)";
    
        $rs_terima = $base->dbQuery($sql_gk_terima);
    
        $cb_terima = $rs_terima->getMenu2('kode_gk_terima',$kode_gk_terima,false,0,true,'class="textbox" id="kode_gk_terima"');

  if ($_SESSION['userdata']->is_admin == 'f')
        {
          $d_gudang = $base->dbGetOne("SELECT gudang FROM web_users WHERE pid = ".$_SESSION['userdata']->pid);
          $a_gudang = unserialize($d_gudang);

          $new_gudang = @implode(",", $a_gudang);

          if ($new_gudang == '') {
            $sql_gudang = " AND kode_otoritas_d IN (-9999999)";
            $sql_gudang2 = " AND a.kode_gk IN (-9999999)";
          } else {
            $sql_gudang = " AND kode_otoritas_d IN ($new_gudang)";
            $sql_gudang2 = " AND a.kode_gk IN ($new_gudang)";
          }
        }

        $sql_gk_kirim = "(SELECT 'ALL' AS otoritas_d, '-1' AS kode_otoritas_d)
                           UNION ALL
                          (SELECT otoritas_d, kode_otoritas_d FROM mst_otoritas_d WHERE kode_otoritas_d NOT IN ('-3','-2') $sql_gudang ORDER BY otoritas_d)";
        $rs_kirim = $base->dbQuery($sql_gk_kirim);
        $cb_kirim  = $rs_kirim->getMenu2('kode_gk_kirim',$kode_gk_kirim,false,0,true,'class="textbox" id="kode_gk_kirim"');

    $sql_katbarang = "SELECT kel_brg,kel_brg FROM mst_kel_brg  ORDER BY kel_brg";
        $rs_barang = $base->dbquery($sql_katbarang);
        $comb_kat=$rs_barang->getMenu2('kat',$kat,true,0,true,'class="textbox" id="kat"'); 
    
    $sql_material= "SELECT bentuk, kode_bentuk FROM mst_bentuk ORDER BY bentuk";
        $rs_material_group=$base->dbQuery($sql_material); 
    $comb_material_group=$rs_material_group->getMenu2('mat_group',$mat_group,true,0,true,'class="textbox" id="mat_group"');
        
        $tpl->assign(array(
              'TITLE'           => $base->getLang('Pemakaian Barang di Unit/Bagian'),
              'Tanggal Awal'    => $base->getLang('Tanggal Awal'),
              'Tanggal Akhir'   => $base->getLang('Tanggal Akhir'),
              'Gudang Penerima' => $base->getLang('Gudang Penerima'),
              'Gudang Pengirim' => $base->getLang('Gudang Pengirim'),
              'Barang'          => $base->getLang('Barang'),
              'TANGGAL'         => $base->getlang('Tanggal'),
              'ITEM'            => $base->getLang('Item'),
              'JUMLAH'          => $base->getLang('Jumlah'),
              'PENGIRIM'        => $base->getLang('Pengirim'),
              'PENERIMA'        => $base->getlang('Penerima'),
              'KODE'            => $base->getLang('KODE'),
              'PETUGAS'         => $base->getLang('PETUGAS'),
              'FUNGSI'          => $base->getLang('FUNGSI'),
              'VMOD'            => 'farmasi_transfer_obat_alkes',
              'VCMD'            => 'farmasi_list_transfer_cost_center',
              'tgl1'            => $tgl1,
              'tgl2'            => $tgl2,
              'CB_PENERIMA'     => $cb_terima,
              'CB_PENGIRIM'     => $cb_kirim,
              'brg'             => $this->get_var("brg"),
              'pemesan'         => $this->get_var("pemesan"),
              'ONCLICK'         => $onclick,
              'ALERTS'          => "",
              'VFROM'           => $from,
              'VMOD'            => $vmod,
              'VCMD'            => $vcmd,
              'HIDE'            => "",
              'VIS_COST'        => "yes",
      'CKATBARANG'      => $comb_kat,
      'COMB_MATERIAL_GROUP'   => $comb_material_group,
        ));
        
        if($brg!='')
        {
            $addsql = " AND UPPER(b.nama_brg) LIKE UPPER('%$brg%')";
        }
        if($from=='apotek')
        {
            $addsql .= " AND a.kode_gk IN(SELECT kode_otoritas_d AS kode_gk FROM mst_otoritas_d WHERE is_apotek='1')";
        }
        
        if($kode_gk_kirim!='-1')
        {
            $addsql .= " AND a.kode_gk=$kode_gk_kirim"; 
        } else
          $addsql .= $sql_gudang2;

        if($kode_gk_terima!='-1')
        {
            $addsql .= " AND a.reff_kode_gk=$kode_gk_terima";
        }

    if($kat !=''){
            $addsql .= " AND b.kel_brg='".$kat."'";
        }
    
    $addsql .= ($mat_group!='') ? " AND b.kode_benbrg='$mat_group' ": '';
        
        $sql = "SELECT a.kode_brg,a.gltid, a.kode_gk, a.reff_kode_gk,
                        a.kode_satuan,a.reff_code,a.trans_date,
                        b.nama_brg, 
                        c.otoritas_d as pengirim, 
                        d.otoritas_d as penerima,
                        e.login_name, a.other_reff_code as kode_spbgk,
                        SUM(a.vol) as vol, SUM(a.credit - a.debet) AS nominal,a.other_code
												, aa.description
												, b.kel_brg
                FROM gl_transdetail a
										 INNER JOIN gl_trans aa ON a.gltid = aa.gltid
                     LEFT JOIN mst_otoritas_d c ON a.kode_gk = c.kode_otoritas_d
                     LEFT JOIN mst_otoritas_d d ON a.reff_kode_gk = d.kode_otoritas_d,
                     mst_barang b, web_users e, gl_trans f
                WHERE 1=1
										 -- AND a.vol<0
										 AND (CASE WHEN COALESCE(a.other_code,'') <> '2' THEN a.vol < 0 ELSE a.vol > 0 END)
                     AND a.gttid=59
                     AND a.kode_brg=b.kode_brg
                     AND a.modify_id=e.pid AND a.gltid = f.gltid 
                     AND DATE(a.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2')
										 -- AND COALESCE(a.other_code,'') <> '2'
                     {$addsql}
                GROUP BY a.kode_brg,a.gltid, a.kode_satuan,a.reff_code,a.trans_date, a.kode_gk,a.other_code,
                        b.nama_brg, pengirim, penerima,a.other_reff_code, e.login_name, a.reff_kode_gk
												, aa.description, b.kel_brg
                ORDER BY a.trans_date DESC";
        
        if(!empty($this->P))  $arr=$this->P;
    else if(!empty($this->Q)) $arr=$this->Q;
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
      $tpl->assign('row','<tr><td align="left" colspan="11">Data tidak ditemukan</td></tr>');
    } 
    $no=1*$arr['row']*$maxnum;
    $det=0;
        $d = new dateparse;
    while(!$rs->EOF)
    {
      $fungsi="<a href='#'><img border='0' src='images/icns/edit.gif' onClick=\"confirm_fungtion('?mod=farmasi_add_penerimaan_obat_alkes&act=2&id=".$rs->fields['gltid']."','2');\"></a>";
      //$fungsi='';
      $no++;
      
            $det++;
            // $print = "<a id=\"print\" href='' onclick=\"window.open('print.php?mod=print_transfer&ciu=t&gltid=".$rs->fields['gltid']."&is_cost=yes','Window1','menubar=no,,,toolbar=no');\"><img border='0' title='Remove item' src='images/tb_print.png'></a>";
            $print = "<a id=\"print\" href='' onclick=\"window.open('print.php?mod=print_transfer&ciu=t&gltid=".$rs->fields['gltid']."&is_cost=yes','Window1','menubar=no,,,toolbar=no');\"><button class=\"btn btn-default\">CETAK</button></a>";
						$vol = trim($this->format_money($base,$rs->fields['vol'],false,3,false)*1, "-");
            $tpl->assignDynamic('row',array(
                'VNO'       => $no,
                'VKODE'     => $rs->fields['reff_code'],
                'VSPBGK'    => $rs->fields['kode_spbgk'],
                'VPETUGAS'  => $rs->fields['login_name'],
        'VTANGGAL'  => $d->dbtstamp2string($rs->fields['trans_date']),
                'VKODE_BRG' => $rs->fields['kode_brg'],
                'VNAMA_BRG' => $rs->fields['nama_brg'],
                'VSPB'      => $rs->fields['kode_brg']." :: ".$rs->fields['nama_brg'],
                'VPENERIMA' => $rs->fields['penerima'],
                'VPENGIRIM' => $rs->fields['pengirim'],
                // 'VJUMLAH'   => trim($rs->fields['vol'], "-")."&nbsp;".$rs->fields['kode_satuan'],
                'VJUMLAH'   => $vol."&nbsp;".$rs->fields['kode_satuan'],
                'VVOL'   		=> $vol,
                'VKODE_SAT' => $rs->fields['kode_satuan'],
                'VNOMINAL'  => number_format($rs->fields['nominal'],2,',','.'),
                // 'VJMLREQ'   => $rs->fields['banyak'] ? $rs->fields['banyak']." ".$rs->fields['kode_satuan'] : "",
                'VJMLREQ'   => $rs->fields['banyak'] ?  $this->format_money($base,$rs->fields['banyak'],false,3,false)*1 . " ".$rs->fields['kode_satuan'] : "",
                'VFUNGSI'   => ($xls=='yes')?"":$print,
                'SID'       => MYSID,
								'VGLTID'  => $rs->fields['gltid'],
								'VSHOW_DEL' => ($rs->fields['other_code']=='1' || $rs->fields['vol'] > 0)?"none":'',
                'VSTATUS'   => ($rs->fields['other_code'] == '1') ? "Terbatalkan" : ($rs->fields['vol'] > 0 ? 'Pembatalan' : ''),
								'VDESC' 		=> $rs->fields['description'],
								'VKEL_BRG' 	=> $rs->fields['kel_brg'],
              ));
      
      $tpl->parseConcatDynamic('row');
      $rs->movenext();
    }

  if ($this->get_var('xls') == 'yes')
    {
      $newtpl->assign('ONE',$tpl,'template');
      $newtpl->parseConcat();
      $newtpl->assign('ONE','</body></html>');
      $newtpl->parseConcat();
      $newtpl->echoParsedPage();
      exit;
    }
        
        $this->tpl = $tpl;
    }/*}}}*/

    function sub_del_farmasi_list_transfer_cost_center_old($base) /*{{{*/
    {
      //if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
      $gltid = $this->get_var('gltid');
      $now = date('Y-m-d');
      

      //check dlu sudah berapa hari
      $sql_check = $base->dbgetone("SELECT CASE WHEN age('$now',date(trans_date)) > '2 days' THEN '1' ELSE '0' END FROM gl_trans WHERE gltid = ".$gltid);
      

      if($sql_check=='1'){
        die("<script>alert('Delete Gagal,sudah lewat 2 Hari...');window.location.replace('?mod=farmasi_transfer_obat_alkes&cmd=farmasi_list_transfer_cost_center');</script>");
      }else{
        $base->db->beginTrans();
        $gl_query = $base->dbquery("SELECT * FROM gl_trans WHERE gltid=".$gltid);

        $this->_lock_sql($base,$gl_query->fields['kode_gk']);
     
            $record['gttid']       = 59;
            $record['description'] = 'Cancel CIU : '.$gl_query->fields['reff_code'];
            $record['modify_id']   = $_SESSION['userdata']->pid;
            $record['create_id']   = $_SESSION['userdata']->pid;
            $record['trans_date']  = 'now()';//$trans_date.' '.date('H:i:s');
            $record['gcid']        = 1;
            $record['is_posted']   = "true";
            $record['kode_gk']     = $gl_query->fields['kode_gk'];
            $record['reff_id']    = $gl_query->fields['reff_id'];
            
            if($kode_spbgk!='')
            {
                $is_done = true;
            }           
            
            $sql = "SELECT * FROM gl_trans WHERE gltid=-999";
            $rs  = $base->dbquery($sql);
            $sql = $base->db->getInsertSQL($rs,$record);
            
            $ok = $base->dbquery($sql);

            
        //query utama
        $sql = "SELECT a.*,(CASE WHEN a.vol<0 THEN a.reff_id ELSE a.gltdid END) AS stock_id 
                        , coalesce(a.other_text,'') AS no_batch,a.gcid AS gcid
                FROM gl_transdetail a 
                WHERE gltid=".$gltid." order by gltdid";
        $rs = $base->dbquery($sql);


        $gltid = $base->dbGetOne("select currval('gl_trans_gltid_seq') as kode");

        if($rs->EOF){
          die("<script>alert('Transaksi Tidak diketemukan,Delete Gagal...');window.location.replace('?mod=farmasi_transfer_obat_alkes&cmd=farmasi_list_transfer_cost_center');</script>");
        }

        $list_data = array();
        unset($list_data);
        $sqll=array();
        while(!$rs->EOF){

            $sql_ex  = "SELECT get_avg_value('".$rs->fields['kode_brg']."','".$rs->fields['kode_satuan']."')";
            $wacost  = $base->dbGetOne($sql_ex);

            $vol = abs($rs->fields['vol']);
            $subtot      = $wacost * $vol;
            $subtot_curr = $subtot/($rs->fields['curr_rate']==''?1:$rs->fields['curr_rate']);
           
            //if(!$ok) break;
            //debet
            if($rs->fields['kode_brg']!='' && $rs->fields['vol']!='' && $rs->fields['reff_date']!='' && $rs->fields['kode_satuan']!=''){

                  $list_data["gltid"]           = $gltid;
                  $list_data["gttid"]           = 59;
                  $list_data["coaid"]           = $rs->fields['coaid'];
                  $list_data["kode_satuan"]     = $rs->fields['kode_satuan'];
                  $list_data["detailnote"]      = "CANCEL COST CENTER BRG#".$rs->fields['kode_brg'];
                  $list_data["modify_id"]       = $_SESSION['userdata']->pid;
                  $list_data["create_id"]       = $_SESSION['userdata']->pid;
                  $list_data["trans_date"]      = 'now()';//$trans_date.' '.date('H:i:s');
                  $list_data["kode_brg"]        = $rs->fields['kode_brg'];
                  

                  $list_data["vol"]          = abs($rs->fields['vol']);
      $list_data["debet"]        = ($subtot==0)?$rs->fields['credit']:$subtot;
                  $list_data["debet_curr"]   = ($subtot_curr==0)?$rs->fields['credit_curr']:$subtot_curr;
                  $list_data["credit"]       = 0;
                  $list_data["credit_curr"]  = 0;
                  $list_data["kode_gk"]      = $rs->fields['kode_gk'];
                  $list_data["reff_date"]    = $rs->fields['reff_date'];
                  $list_data["reff_kode_gk"] = $rs->fields['reff_kode_gk'];
                  $list_data["reff_id"]      = $rs->fields["stock_id"];
                  $list_data["other_text"]   = $rs->fields['no_batch'];
                  $list_data["gcid"]         = $rs->fields['gcid'];
                  $list_data["other_id"]         = $rs->fields['gltdid'];
      $list_data["other_code"]         = 2;

                $sql = "SELECT * FROM gl_transdetail WHERE gltdid=-999";
                $rss  = $base->dbquery($sql);
                $sql_in = $base->db->getInsertSQL($rss,$list_data);
                $ok  = $base->dbquery($sql_in);

          
           }else{
              //kreditnya
              
                  
                  $list_data2["gltid"]           = $gltid;
                  $list_data2["gttid"]           = 59;
                  $list_data2["coaid"]           = $rs->fields['coaid'];
                  $list_data2["kode_satuan"]     = $rs->fields['kode_satuan'];
                  $list_data2["detailnote"]      = "CANCEL COST CENTER BRG#".$rs->fields['kode_brg'];
                  $list_data2["modify_id"]       = $_SESSION['userdata']->pid;
                  $list_data2["create_id"]       = $_SESSION['userdata']->pid;
                  $list_data2["trans_date"]      = 'now()';//$trans_date.' '.date('H:i:s');
                  $list_data2["kode_brg"]        = $rs->fields['kode_brg'];
                  

                  $list_data2["vol"]          = $rs->fields['vol']*(-1);
                  $list_data2["debet"]        = 0;
                  $list_data2["debet_curr"]   = 0;
      $list_data2["credit"]       = ($subtot==0)?$rs->fields['debet']:$subtot;
                  $list_data2["credit_curr"]  = ($subtot_curr==0)?$rs->fields['debet_curr']:$subtot_curr;
                  $list_data2["kode_gk"]      = $rs->fields['kode_gk'];
                  $list_data2["reff_kode_gk"] = $rs->fields['reff_kode_gk'];
                  $list_data2["reff_id"]      = $rs->fields["stock_id"];
                  $list_data2["other_text"]   = $rs->fields['no_batch'];
                  $list_data2["gcid"]         = $rs->fields['gcid'];
                  $list_data2["other_id"]         = $rs->fields['gltdid'];
      $list_data2["other_code"]         = 2;
      $list_data2["dccid"]        = $base->dbGetOne("SELECT dccid FROM mst_otoritas_d WHERE kode_otoritas_d = ".$rs->fields['kode_gk']); //cost center gudang               

                $sql = "SELECT * FROM gl_transdetail WHERE gltdid=-999";
                $rss  = $base->dbquery($sql);
                $sql_in2 = $base->db->getInsertSQL($rss,$list_data2);
                $ok  = $base->dbquery($sql_in2);
            
              }
                
           

          $rs->movenext();
        }
        

      }

      if($ok) $ok = $base->dbQuery("UPDATE gl_trans SET is_posted='t' WHERE gltid=".$gltid);
      if($ok) $ok = $base->dbQuery("UPDATE gl_trans SET is_posted='t' WHERE gltid=".$this->get_var('gltid'));
      if($ok) $ok = $base->dbQuery("UPDATE gl_transdetail SET other_code='1' WHERE gltid=".$this->get_var('gltid'));
      //f($ok) $base->db->commitTrans();
      if($base->db->debug) {
          $base->db->rollBackTrans();
        die("RW");
      }
      if($ok){
        $base->db->commitTrans();
        die("<script>alert('Delete Suksess...');window.location.replace('?mod=farmasi_transfer_obat_alkes&cmd=farmasi_list_transfer_cost_center');</script>");
      }
    }/*}}}*/

    function sub_del_farmasi_list_transfer_cost_center($base) /*{{{*/
    {
      //if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
      $gltid = $this->get_var('gltid');
      $now = date('Y-m-d');
      

      //check dlu sudah berapa hari
      //$sql_check = $base->dbgetone("SELECT CASE WHEN age('$now',date(trans_date)) > '2 days' THEN '1' ELSE '0' END FROM gl_trans WHERE gltid = ".$gltid);
      

      //if($sql_check=='1'){
        //die("<script>alert('Delete Gagal,sudah lewat 2 Hari...');window.location.replace('?mod=farmasi_transfer_obat_alkes&cmd=farmasi_list_transfer_cost_center');</script>");
      //}else{
        $base->db->beginTrans();
        $gl_query = $base->dbquery("SELECT * FROM gl_trans WHERE gltid=".$gltid);

     
            $record['gttid']       = 59;
            $record['description'] = 'Cancel CIU : '.$gl_query->fields['reff_code'];
            $record['modify_id']   = $_SESSION['userdata']->pid;
            $record['create_id']   = $_SESSION['userdata']->pid;
            $record['trans_date']  = 'now()';//$trans_date.' '.date('H:i:s');
            $record['gcid']        = 1;
            $record['is_posted']   = "true";
            $record['kode_gk']     = $gl_query->fields['kode_gk'];
            $record['reff_id']    = $gl_query->fields['reff_id'];
            $record['other_id'] = $gl_query->fields['gltid'];
            
            if($kode_spbgk!='')
            {
                $is_done = true;
            }           
            
            $sql = "SELECT * FROM gl_trans WHERE gltid=-999";
            $rs  = $base->dbquery($sql);
            $sql = $base->db->getInsertSQL($rs,$record);
            
            $ok = $base->dbquery($sql);
        
            $gltid_curr = $base->dbGetOne("select currval('gl_trans_gltid_seq') as kode");

            
        //query utama
        $sql = "SELECT a.*,(CASE WHEN a.vol<0 THEN a.reff_id ELSE a.gltdid END) AS stock_id 
                        , coalesce(a.other_text,'') AS no_batch,a.gcid AS gcid
                FROM gl_transdetail a 
                WHERE gltid=".$gltid." order by gltdid";
        $rs = $base->dbquery($sql);



        if($rs->EOF){
          die("<script>alert('Transaksi Tidak diketemukan,Delete Gagal...');window.location.replace('?mod=farmasi_transfer_obat_alkes&cmd=farmasi_list_transfer_cost_center');</script>");
        }

	$kode_brg = array();
        $list_data = array();
        unset($list_data);
        $sqll=array();
        $rsgltd = $base->dbquery("SELECT * FROM gl_transdetail where 1=2");
        $ok = true;
        while(!$rs->EOF)
        {
          if (!$ok) break;

	  $kode_brg[$rs->fields['kode_brg']] = $rs->fields['kode_brg'];

          if ($rs->fields['vol'] < 0 && $rs->fields['reff_date'] != '') //stok            
          {
            $rec = $rs->fields;
            $rec['gltid'] = $gltid_curr;
            unset($rec['gltdid']);
            $rec['other_id'] = $rs->fields['gltdid'];
            $rec['debet'] = $rs->fields['credit'];
            $rec['debet_curr'] = $rs->fields['credit_curr'];
            $rec['credit'] = $rs->fields['debet'];
            $rec['credit_curr'] = $rs->fields['debet_curr'];
            $rec['vol'] = abs($rs->fields['vol']);
            $rec['create_id'] = $this->S['userdata']->pid;
            $rec['modify_id'] = $this->S['userdata']->pid;
            unset($rec['create_time']);
            unset($rec['modify_time']);
            $rec['trans_date'] = 'NOW()';
            $rec['other_code'] = 2;
            $rec['detailnote'] = "CANCEL COST CENTER BRG#" .$rs->fields['kode_brg'] ;
            $sql = $base->db->getInsertSQL($rsgltd, $rec);
            $ok = $base->dbquery($sql);            
          }
          else //coa cost
          {
            $rec = $rs->fields;
            $rec['gltid'] = $gltid_curr;
            unset($rec['gltdid']);
            unset($rec['reff_date']);
            $rec['other_id'] = $rs->fields['gltdid'];
            $rec['debet'] = $rs->fields['credit'];
            $rec['debet_curr'] = $rs->fields['credit_curr'];
            $rec['credit'] = $rs->fields['debet'];
            $rec['credit_curr'] = $rs->fields['debet_curr'];
            $rec['vol'] = -1 * $rs->fields['vol'];
            $rec['create_id'] = $this->S['userdata']->pid;
            $rec['modify_id'] = $this->S['userdata']->pid;
            unset($rec['create_time']);
            unset($rec['modify_time']);
            $rec['trans_date'] = 'NOW()';
            $rec['other_code'] = 2;
            $rec['detailnote'] = "CANCEL COST CENTER BRG#" .$rs->fields['kode_brg'] ;
            $sql = $base->db->getInsertSQL($rsgltd, $rec);
            $ok = $base->dbquery($sql);            
          }           

          $rs->movenext();
        }
        

      //}

      //update inventory_daily
      # $this->_lock_sql($base,$gl_query->fields['kode_gk']); //ga usah lock krn stok plus
      $base->dbquery($this->_new_lock_sql_gk($base,$gl_query->fields['kode_gk']));

      if ($ok)
        {
          // PERBAIKAN WACC
          //echo 'START WACC FIX';
          // ngga pakai tanggal karena penerimaan ngga ada jam nya, jadi ngga akurat  , pakai > gltid
          //lsg ke module migrasi_import aja ... bair seragam
          loadClass('modules.migrasi_import');
          $app = new migrasi_import($base, '_dummy');
          foreach($kode_brg as $id => $brg)
          {
            $app->Q = array();
            $app->P = array(
              'real' => 'yes',
              'tipe' => 'real',
              'tgl1' => '',
              'tgl2' => '',
              'brg' => $brg,
              'gltid' => $gltid, // akan make ini
            );

            $ok = $app->sub_fix_wac_transaction($base, true);
          }

          //update inventory_daily
          //lock smeua gudang (terpaksa)
          if ($ok)
          { 
            $base->dbGetOne("SELECT * FROM mst_otoritas_d_lock FOR UPDATE");
            $ok = $base->dbQuery("SELECT refresh_inventory_daily(DATE(NOW()),DATE(now()),{$record['kode_gk']})"); 
          }
        }
      
      if($ok) $ok = $base->dbQuery("UPDATE gl_transdetail SET other_code='1' WHERE gltid=".$this->get_var('gltid'));
      
      if($base->db->debug) {
          $base->db->rollBackTrans();
        die("ERROR: " . $base->db->errmsg);
      }
      if($ok){
        $base->db->commitTrans();
        die("<script>alert('Delete Suksess...');window.location.replace('?mod=farmasi_transfer_obat_alkes&cmd=farmasi_list_transfer_cost_center');</script>");
      }
    }/*}}}*/

    function sub_farmasi_new_transfer_obat_alkes_rev($base) /*{{{*/
    {
			// if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;
			$tpl = $base->_get_tpl('farmasi_new_transfer_obat_alkes_rev.html');
			$tpl->defineDynamicBlock('row');

			$is_cost = $this->get_var('is_cost');
			$from         = $this->get_var('from');
			$asal         = $this->get_var('asal');
			$amprah_id    = $this->get_var('amprah_id');

			$dispcost = 'style="display:none"'; 
			$dispcost2 = ''; 

					if($from=='depo' && $is_cost!='yes')
					{
						$vmod = 'depo_transfer_obat_alkes';
						$vcmd = 'act_insert_transfer';
						$disp = 'none';
						$title = $base->getLang('Distribusi Obat/Alkes');
					}
					elseif($from=='depo' && $is_cost=='yes')
					{     
					$vmod = 'depo_transfer_obat_alkes';
					$vcmd = 'act_insert_cost_center';
					$disp = 'none';
					$dispcost = '';
					// $dispcost2 = 'style="display:none"'; 
					$dispcost2 = '';
					}
					elseif(($from=='apotek') && ($is_cost=='yes'))
					{
					$vmod = 'apotek_farmasi_transfer_obat_alkes';
					$vcmd = 'act_insert_cost_center';
					$dispcost = '';
					// $dispcost2 = 'style="display:none"'; 
					$dispcost2 = '';
        }
    elseif($from=='apotek')
        {
					$vmod = 'apotek_farmasi_transfer_obat_alkes';
					$vcmd = 'act_insert_transfer';
					$disp = ''; 
					$title = $base->getLang('Distribusi Obat/Alkes');
        }
        elseif($is_cost=='yes')
        {
					$vmod = 'farmasi_transfer_obat_alkes';
					$vcmd = 'act_insert_cost_center';
					$disp = ''; 
					$dispcost = '';
					// $dispcost2 = 'style="display:none"'; 
					$dispcost2 = '';
        }
        else
    		{
					$vmod = 'farmasi_transfer_obat_alkes';
					$vcmd = 'act_insert_transfer';
					$disp = '';   
					$title = $base->getLang('Distribusi Barang');
        }
    
    if ($is_cost=='yes') {
      $vcmd_back = 'farmasi_list_transfer_cost_center';
    } else {
      $vcmd_back = 'farmasi_list_transfer_obat_alkes';
    }
    
    // jika cost item usage, munculkan pilihan untuk memilih coa cost nya
    if($dispcost == '')
    {
      // default dari kategori barang
      $coaidcost = '';
      $coacode_ciu_list = explode(",", $base->dbGetone("SELECT data FROM configs_rs WHERE confname='coacode_beban_ciu'"));
      $coacode_ciu_list[] = "-99999"; //Ini Dummy Biar Gak Error
      for($co=0;$co<count($coacode_ciu_list);$co++) {
	      $coacode_fixlist[] = "'".$coacode_ciu_list[$co]."'";
      }
       $sql_cb = "select coacode||' - '||coaname,coaid from gl_coa WHERE coacode IN (".implode(",", $coacode_fixlist).") order by coacode";
      //$sql_cb = "select coacode||' - '||coaname,coaid from gl_coa WHERE coacode like '5%' and allow_post = 't' order by coacode";
      $rs_cb = $base->dbquery($sql_cb);     
      $cmbcoacost = $rs_cb->getmenu2('coaidcost',$coaidcost,true,false,0,'class="textbox"');
    }

    if ($amprah_id != '' || $asal == 'amprah') {       
        $sqla = "SELECT a.*, b.otoritas_d AS nama_ruang , c.otoritas_d AS nama_ruang_tujuan
                FROM spb_gudang_kecil a
                INNER JOIN mst_otoritas_d b ON (a.kode_gk=b.kode_otoritas_d)
                INNER JOIN mst_otoritas_d c ON (a.kode_gk_tujuan=c.kode_otoritas_d)
                WHERE status <> '0' AND a.kode_spbgk = '$amprah_id'";
        $rsa = $base->dbQuery($sqla);

        if ($rsa->EOF)
          $amprah_id = $amprah_kode_gk = $amprah_nama_ruang = $amprah_kode_gk_asal = $amprah_nama_ruang_asal = '';
        else {
          $amprah_id = $rsa->fields['kode_spbgk'];
          $amprah_kode_gk = $rsa->fields['kode_gk'];
          $amprah_nama_ruang = $rsa->fields['nama_ruang'];
          $amprah_kode_gk_asal = $rsa->fields['kode_gk_tujuan'];
          $amprah_nama_ruang_asal = $rsa->fields['nama_ruang_tujuan'];
        }
      }

        $tpl->assign(array(
        'VAMPRAH_ID'              => $amprah_id != '' ? $amprah_id : '',
              'VAMPRAH_KODE_GK'         => $amprah_id != '' ? $amprah_kode_gk : '',
              'VAMPRAH_NAMA_RUANG'      => $amprah_id != '' ? $amprah_nama_ruang : '',
              'VAMPRAH_KODE_GK_ASAL'    => $amprah_id != '' ? $amprah_kode_gk_asal : '',
              'VAMPRAH_NAMA_RUANG_ASAL' => $amprah_id != '' ? $amprah_nama_ruang_asal : '',

              'TITLE'              => ($is_cost=='yes')?$base->getLang('Pemakaian Barang di Unit/Bagian'):$title,
              'Tanggal'            => $base->getLang('Tanggal'),
              'Permintaan Ruangan' => $base->getLang('Permintaaan Ruangan'),
              'Tujuan Pengiriman'  => $base->getLang('Tujuan Pengiriman'),
              'Ruang Asal Pengirim'=> $base->getLang('Ruang Asal Pengirim'),
              'KET'                => $base->getLang('Keterangan'),
        'FROM'         => $from,
              'VIS_COST'           => $is_cost,
              'tgl1'               => date('d-m-Y'),
              'Legend'             => $base->getLang('Legend'),
              'Simpan'             => $base->getLang('Simpan'),
              'Tambah Item'        => $base->getLang('Tambah Item'),
              'Kode Item'          => $base->getLang('Kode Item'),
              'Nama Item'          => $base->getLang('Nama Item'),
              'Satuan'             => $base->getLang('satuan'),
              'Stok'               => $base->getLang('Stok'),
              'JML REQ'            => $base->getLang('JML Permintaan'),
              'JML KIRIM'          => $base->getLang('JML Kirim'),
              'Action'             => $base->getLang('Action'),
              'Hapus Item'         => $base->getLang('Hapus Item'),
              'Back'               => $base->getLang('Kembali'), 
        'MinStock'           => $base->getLang('MinStock G.Tujuan'), 
        'MaxStock'           => $base->getLang('MaxStock G.Tujuan'), 
        'Stock'              => $base->getLang('Stock G.Tujuan'), 
              'Harap menghapus stok yang kosong' => $base->getLang('Harap menghapus stok yang kosong'),
              'Permintaan melebihi stok'         => $base->getLang('Permintaan melebihi stok'),   
        'VNONE'            => $disp,
        'CMBCOACOST'      => $cmbcoacost,
        'DISPLAYCOACOST'    => $dispcost,
        'DISPLAYCOACOST2'    => $dispcost2,
              'VMOD'               => $vmod,
              'VCMD'               => $vcmd,
              'VCMD_BACK'          => $vcmd_back,
              'VFROM'              => $from,
        'VDISP'      => ($is_cost=='yes') ? '' : 'style="display:none;"',
              'SID'                => MYSID
        ));
        
        $this->tpl = $tpl;
    }/*}}}*/     
    
    function sub_farmasi_new_transfer_obat_alkes_batch($base) /*{{{*/
  {
      $tpl = $base->_get_tpl('farmasi_new_transfer_obat_alkes_batch.html');
      $tpl->defineDynamicBlock('row');
        
    $from    = $this->get_var('from');
        $version = $this->get_var('version');
       
    if($from=='depo')
    {
      $vmod = 'depo_transfer_obat_alkes';
            $vcmd = 'act_insert_transfer';
      $disp = 'none';
    }
    elseif($from=='apotek')
        {
            $vmod = 'apotek_farmasi_transfer_obat_alkes';
            $vcmd = 'act_insert_transfer';
        $disp = ''; 
        }
        elseif($from=='cost_center')
        {
            $vmod = 'farmasi_transfer_obat_alkes';
            $vcmd = 'act_insert_cost_center';
        $disp = ''; 
        }
        elseif($version=='batch')
        {
            $vmod = 'farmasi_transfer_obat_alkes';
            $vcmd = 'act_insert_transfer_nobatch';
        $disp = '';
        }
        else
    {
        $vmod = 'farmasi_transfer_obat_alkes';
            $vcmd = 'act_insert_transfer';
        $disp = '';   
        }
    
        $tpl->assign(array(
              'TITLE'              => $base->getLang('Transfer Obat/Alkes Dengan Batch Number'),
              'Tanggal'            => $base->getLang('Tanggal'),
              'Permintaan Ruangan' => $base->getLang('Permintaaan Ruangan'),
              'Tujuan Pengiriman'  => $base->getLang('Tujuan Pengiriman'),
              'Ruang Asal Pengirim'=> $base->getLang('Ruang Asal Pengirim'),
              'KET'                => $base->getLang('Keterangan'),
        'FROM'         => $from,
              'tgl1'               => date('d-m-Y'),
              'Legend'             => $base->getLang('Legend'),
              'Simpan'             => $base->getLang('Simpan'),
              'Tambah Item'        => $base->getLang('Tambah Item'),
              'Kode Item'          => $base->getLang('Kode Item'),
              'Nama Item'          => $base->getLang('Nama Item'),
              'Satuan'             => $base->getLang('satuan'),
              'Stok'               => $base->getLang('Stok'),
              'JML REQ'            => $base->getLang('JML Permintaan'),
              'JML KIRIM'          => $base->getLang('JML Kirim'),
              'Action'             => $base->getLang('Action'),
              'Hapus Item'         => $base->getLang('Hapus Item'),
              'Back'               => $base->getLang('Back'), 
              'Harap menghapus stok yang kosong' => $base->getLang('Harap menghapus stok yang kosong'),
              'Permintaan melebihi stok'         => $base->getLang('Permintaan melebihi stok'),   
        'VNONE'            => $disp,
              'VMOD'               => $vmod,
              'VCMD'               => $vcmd,
              'VFROM'              => $from,
              'VERSION'            => $version,
              'SID'                => MYSID
        ));
        
        $this->tpl = $tpl;
    }/*}}}*/     
    
    function sub_farmasi_new_transfer_obat_alkes($base) /*{{{*/
  {
      $tpl = $base->_get_tpl('farmasi_new_transfer_obat_alkes.html');
      $tpl->defineDynamicBlock('row');
        
        
        $mode         = $this->get_var("mode");
        $num          = $this->get_var("num");
        $kode_gk      = $this->get_var("kode_gk");
        $kode_gk_asal = $this->get_var("kode_gk_asal");
        $kode_spbgk   = $this->get_var("kode_spbgk");
        $tgl1         = $this->get_var('tgl1',date('d-m-Y'));
        $ket          = $this->get_var("keterangan");
        $jml_kirim    = $this->get_var("jml_kirim");
        $kode_brg     = $this->get_var("kode_brg");
        $title        = "transfer obat/alkes";
    $from         = $this->get_var('from');
        
    
    if($from=='depo')
    {
      $vmod = 'depo_transfer_obat_alkes';
      $disp = 'none';
    }
    else
    {
        $vmod = 'farmasi_transfer_obat_alkes';    
        $disp = '';   
        }
        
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
        
        $tpl->assign(array(
             'SID'        => MYSID,
             'VFROM'      => $from,
             'VMOD'       => $vmod,
             'VNONE'      => $disp,
             'TITLE'      => $base->getLang($title),
             'TGL'        => $base->getLang('Tanggal'),
             'LISTBRG'    => $base->getLang("List Obat/Alkes"),
             'KET'        => $base->getLang("keterangan"),
             'KODE_ITEM'  => $base->getLang("kode item"),
             'NAMA_ITEM'  => $base->getLang("nama item"),
             'JUMLAHREQ'  => $base->getLang("jumlah permintaan"),
             'JUMLAHSEND' => $base->getLang("jumlah kirim"),
             'SATUAN'     => $base->getLang("satuan"),
             'STOK'       => $base->getLang("Stok"),
             'tgl1'       => $tgl1,
             'tgl2'       => $tgl2,
             'brg'        => $brg,
             'KODEGKASAL' => $kode_gk_asal,
             'VKET'       => $ket,
             'INSERT'     => $base->getLang("insert data"),
             'SAVE'       => $base->getLang("SIMPAN DATA"),
             'OPTION'     => "<option value=\"".$kode_spbgk."\" selected>".$kode_spbgk."</option>",
             'ONCLICK'    => "onclick=\"NewWindow('?mod=farmasi_list_transfer_gudang&cmd=popup_select_gudang&kel_brg=".$kel_brg."&kode_gk=".$kode_gk."&kode_brg=".$rs->fields['kode_brg']."&from=".$from."&".MYSID."','detail_stok','700','600','yes');\"",
             'ONCLICKADD' => "onclick=\"popUpAddBrg();\"",
        ));
                       
        $sql_gk = "SELECT  otoritas_d , a.kode_otoritas_d
                        FROM mst_otoritas_d a
                        WHERE (a.kode_otoritas = 2) OR (a.kode_otoritas = 1)  
                        ORDER BY a.otoritas_d";
        $rs_gk = $base->dbquery($sql_gk);
        $rs_gk_asal = $base->dbquery($sql_gk);
        
        $tpl->assign("COMBORUANG", $rs_gk->getMenu2('kode_gk',$kode_gk,true,false,0,"class='textbox' id='kode_gk'") );
        $tpl->assign("COMBORUANGASAL", $rs_gk_asal->getMenu2('kode_gk_asal',$kode_gk_asal,true,false,0,"class='textbox' id='kode_gk_asal' onchange='updateStok()'") );
        
        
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
        
        if ($mode=="updatestok")
        {
            if (is_array($_SESSION['input_brg']))
            {
                $codeexist = 0;
                for ($xx=1; $xx<count($_SESSION["input_brg"])+1; $xx++)
                {  
                    $notexist = true;
                    while ($notexist)
                    {
                        $codeexist++;
                        if ($_SESSION["input_brg"][$codeexist]['kode_brg'])
                        {
                            $notexist = false;
                        }                      
                    }
                    
                    $getstok = $this->_get_stok($base, $this->get_var("kode_gk_asal"), $_SESSION["input_brg"][$codeexist]['kode_brg']);
                    $_SESSION["input_brg"][$codeexist]['stok_brg'] = $getstok->fields["akhir"] ? $getstok->fields["akhir"] : 0;
                }
            }
        }
        
        if ($mode=="additem")
        {            
            $kode_exist = false;
            
            $sql_additem = "SELECT a.* 
                            FROM mst_barang a
                            WHERE a.kode_brg='{$kode_brg}'";
                            
            $rs_additem = $base->dbquery($sql_additem);
            
            for ($xx=1; $xx<count($_SESSION["input_brg"])+1; $xx++)
            {                
                if ($_SESSION["input_brg"][$xx])
                {
                    if ($_SESSION["input_brg"][$xx]['kode_brg'] == $rs_additem->fields["kode_brg"])
                    {
                        $kode_exist = true;
                    }
                }
            }
            
            if (!$kode_exist)
            {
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
                
                $sql_ex = "SELECT get_avg_value('".$rs_additem->fields["kode_brg"]."','".$rs_additem->fields["kode_satuan"]."') as rata";
                $rs_ex = $base->dbquery($sql_ex);
                         
                $_SESSION['input_brg'][$count]['harga_rata2'] = $rs_ex->fields["rata"] ? $rs_ex->fields["rata"] : 0;
                         
                $jml_kirim = $_SESSION['input_brg'][$i]['jumlah_kirim'];
                $_SESSION['input_brg'][$count]['subtotal'] = $rs_ex->fields["rata"] * $jml_kirim;
            }
        }
        
        
        
        if ((is_array($_SESSION["input_brg"]) && (count($_SESSION["input_brg"]) > 0))  || ($mode == "insert"))
        {
            if ($mode == "insert")
            {
                if (is_array($_SESSION['input_brg']))
                {
                     $_SESSION['input_brg'] = '';
                   unset($_SESSION['input_brg']);
              }
                
                $addsql = "AND f.kode_spbgk='".$kode_spbgk."'";
                
                $sql = "SELECT 
                                  a.*,
                                  b.nama_ruang,
                                  --d.status AS status_kirim,
                                  g.kode_brg, g.nama_brg,
                                  f.banyak, f.kode_satuan,
                                  h.otoritas_d
                          FROM spb_gudang_kecil a 
                                JOIN v_ruang b ON (a.kode_gk=b.kode_ruang) 
                                --LEFT JOIN skb_gudang_besar d ON (d.kode_spbgk=a.kode_spbgk)
                                ,spb_gudang_kecil_d f 
                                    JOIN mst_barang g ON (f.kode_brg=g.kode_brg),
                                mst_otoritas_d h
                                        
                          WHERE 
                                    ((a.status<>'') OR (a.status='0'))
                                    --((a.status<>'' AND a.status<>'0') 
                                    --OR (a.status='0' AND  d.status='1'))
                                    AND a.is_farmasi='t'
                                    AND is_purchase='f'
                                    AND f.kode_spbgk=a.kode_spbgk
                                    AND a.kode_gk=h.kode_otoritas_d
                                    $addsql
                        ORDER BY a.tgl_spbgk DESC";
                
                $rs = $base->dbquery($sql);
                
                while(!$rs->EOF)
            {
              $i++;                                   
                              
                  $rs_getstok = $this->_get_stok($base, $rs->fields["kode_gk"], $rs->fields["kode_brg"] );
                    
                  $_SESSION['input_brg'][$i]['stok_brg'] = $rs_getstok->fields["akhir"] ? $rs_getstok->fields["akhir"] : 0;
                  $_SESSION['input_brg'][$i]['kode_brg'] = $rs->fields["kode_brg"];
                  $_SESSION['input_brg'][$i]['nama_brg'] = $rs->fields["nama_brg"];
                  $_SESSION['input_brg'][$i]['banyak'] = $rs->fields["banyak"];
                  $_SESSION['input_brg'][$i]['kode_satuan'] = $rs->fields["kode_satuan"];
                  $_SESSION['input_brg'][$i]['jumlah_kirim'] = 0;
                  $_SESSION['input_brg'][$i]['kode_spbgk'] = $kode_spbgk ;
                  
                  $sql_ex = "SELECT get_avg_value('".$rs->fields["kode_brg"]."','".$rs->fields["kode_satuan"]."') as rata";
                  $rs_ex = $base->dbquery($sql_ex);
                     
                  $_SESSION['input_brg'][$i]['harga_rata2'] = $rs_ex->fields["rata"];
                     
                  $jml_kirim = $_SESSION['input_brg'][$i]['jumlah_kirim'];
                  $_SESSION['input_brg'][$i]['subtotal'] = $rs_ex->fields["rata"] * $jml_kirim;
                  
                  if ($_SESSION['input_brg'][$i]['stok_brg']<=0)
                  {
                    $stokstyle = " style=\"background-color:rgb(255,150,150)\" ";
                  }
                  else
                  {
                    $stokstyle = "";
                  }
                                 
              $tpl->assignDynamic('row',array(
                        "VNORM" => $i,
                        "VNUM" => $i,
                        "VITEM" => $rs->fields["nama_brg"],
                        "VSTOK" => $rs_getstok->fields["akhir"] ? $rs_getstok->fields["akhir"] : 0,
                        "VKODEASLI" => $rs->fields["kode_brg"],
                        "VJUMLAHREQ" =>  $rs->fields["banyak"],
                        "VJUMLAHSEND" => 0,
                        "VSAT" => $rs->fields["kode_satuan"],
                        "VRATA2" => $rs_ex->fields["rata"],
                        "VSUBTOT" => 0,
                        "VSTOKSTYLE" => $stokstyle  
                  ));
                  
              $tpl->parseConcatDynamic('row');
              $rs->movenext(); 
                }
                
                
            }
            else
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
                                "VSTOK" => $val["stok_brg"],
                                "VKODEASLI" => $val["kode_brg"],
                                "VJUMLAHREQ" =>  $val["banyak"],
                                "VSAT" =>  $val["kode_satuan"],
                                "VJUMLAHSEND" => (int)$val["jumlah_kirim"],
                                "VRATA2" => $val['harga_rata2'],
                                "VSUBTOT" => $val['subtotal'],
                                "VSTOKSTYLE" => $stokstyle      
                          ));
                        $tpl->parseConcatDynamic('row'); 
                          
                    }
                }
            }  
        }
        else
        {
            $tpl->assign('row'," ");
        }              
        
        $this->tpl = $tpl;
    } /*}}}*/

    function sub_act_insert_transfer_old($base) /*{{{*/
    {
        //$base->db->debug = true;
        $trans_date     = $this->get_var('tgl1');
        $kode_gk        = $this->get_var('kode_gk_asal');
        $kode_spbgk     = $this->get_var('kode_spbgk');
        $reff_kode_gk   = $this->get_var('kode_gk_tujuan');
        $ruang_asal     = $this->get_var('asal_kirim');
        $ruang_tujuan   = $this->get_var('tujuan_kirim');
        $keterangan     = $this->get_var('keterangan');
        $coaid          = $this->get_var('coaid');  
        $is_cost_center = $this->get_var('is_cost_center');
        $coacogs        = $this->get_var('coacogs');
        $kode_brg       = $this->get_var('kode_brg');
        $kode_satuan    = $this->get_var('satuan_default');
        $jum_kirim      = $this->get_var('jum_kirim');
        $jum_minta      = $this->get_var('jum_konversi'); //jum minta yang telah dikonversi
        $pid            = $_SESSION['userdata']->pid;
        $record         = array();
    //var_dump($kode_satuan);
        $from        = $this->get_var('from');
        
        $msg_error      = 'Proses transfer Gagal !';
        
        if($from=='depo')
    {
      $vmod = 'depo_transfer_obat_alkes';
            $vcmd = 'farmasi_list_transfer_obat_alkes';
    }
    elseif($from=='apotek')
        {
            $vmod = 'apotek_farmasi_transfer_obat_alkes';
            $vcmd = 'farmasi_list_transfer_obat_alkes';
        }
        elseif($from=='cost_center')
    {
        $vmod = 'farmasi_transfer_obat_alkes';
            $vcmd = 'farmasi_list_transfer_cost_cost_center';
        }
        else
        {
            $vmod = 'farmasi_transfer_obat_alkes';
            $vcmd = 'farmasi_list_transfer_obat_alkes';
        }
        
    //var_dump($kode_brg, $jum_kirim);
        if(is_array($this->get_var('kode_brg')))
        {
            $base->db->beginTrans();
            
            $this->_lock_sql($base,$kode_gk);
     
            $record['gttid']       = 52;
            $record['description'] = $keterangan;
            $record['modify_id']   = $_SESSION['userdata']->pid;
            $record['create_id']   = $_SESSION['userdata']->pid;
            $record['trans_date']  = 'now()';//$trans_date.' '.date('H:i:s');
            $record['reff_name']   = $kode_spbgk;
            $record['gcid']        = 1;
            $record['is_posted']   = "false";
            $record['kode_gk']     = $kode_gk;                    
            
            if($kode_spbgk!='')
            {
                $is_done = true;
            }
            
            $sql = "SELECT * FROM gl_trans WHERE gltid=-999";
            $rs  = $base->dbquery($sql);
            $sql = $base->db->getInsertSQL($rs,$record);
            
            $ok = $base->dbquery($sql);
            
            if($reff_kode_gk=='1')   //hard code gudang farmasi       
            {
                $addSQL      ="";
                $addORDER_BY =" ORDER BY aa.reff_date DESC";
            }    
            else
            {
                //$addSQL      = "AND to_char(aa.reff_date,'YYYY-MM-DD') > to_char(now(),'YYYY-MM-DD')";
                $addSQL      = " AND date(aa.reff_date) >= date(now())";
                $addORDER_BY =" ORDER BY stock_id";
            }
                
    
            
            $gltid = $base->dbGetOne("select currval('gl_trans_gltid_seq') as kode");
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
                                              aa.gttid IS NOT NULL ".$addSQL);
                
                if((floatval($stok) < floatval($jum_kirim[$id])) || ($stok=='0') || ($stok==''))
                {
                    $ok        = false;
                    $msg_error = 'Stok item ['.$kode_brg[$id].'] tidak mencukupi. Stok tersedia = '.$stok.'. (Jika ada stok expired, hanya bisa di transfrer ke Gudang Utama)';
                    break;
                }
                
                if($jum_kirim[$id]<$jum_minta[$id])
                {
                    $is_done = false;
                }
                
                $sql_ex  = "SELECT get_avg_value('".$kode_brg[$id]."','".$kode_satuan[$id]."')";
                $wacost  = $base->dbGetOne($sql_ex);
                
                $list_data = array();
                unset($list_data);
                
                $sql_stok = "SELECT 
                                 (CASE WHEN aa.vol<0 THEN aa.reff_id ELSE aa.gltdid END) AS stock_id, aa.kode_brg,
                                 SUM(aa.vol*bb.isikecil) AS volume_sisa,  max(aa.debet) AS debet, max(aa.debet_curr) AS debet_curr,
                                 max(aa.gcid) AS gcid, max(aa.curr_rate) AS curr_rate, aa.reff_date
                             FROM gl_transdetail aa , barang_satuan bb, mst_barang cc, mst_kel_brg dd
                             WHERE 
                                 aa.kode_brg='".$kode_brg[$id]."' AND aa.kode_brg=cc.kode_brg AND cc.kel_brg=dd.kel_brg AND aa.coaid=dd.coa_inv AND
                                 aa.kode_gk={$kode_gk} AND
                                 aa.vol NOTNULL AND
                                 aa.reff_date NOTNULL AND aa.kode_satuan NOTNULL AND 
                                 aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan 
                                 {$addSQL}
                             GROUP BY aa.kode_brg, (CASE WHEN aa.vol<0 THEN aa.reff_id ELSE aa.gltdid END), aa.reff_date
                             HAVING SUM(aa.vol*bb.isikecil) > 0
                             {$addORDER_BY}";
                $rs_stok = $base->dbQuery($sql_stok);
                
                for ($stat=1;$stat<=2;$stat++)
                {       
                    //var_dump("Status :",$stat);
                    $list_data["gltid"]           = $gltid;
                    $list_data["gttid"]           = 52;
                    $list_data["coaid"]           = $coaid[$id];
                    $list_data["kode_satuan"]     = $kode_satuan[$id];
                    $list_data["detailnote"]      = "MOV BRG#".$kode_brg[$id]." ". $keterangan;
                    $list_data["modify_id"]       = $pid;
                    $list_data["create_id"]       = $pid;
                    $list_data["trans_date"]      = 'now()';//$trans_date.' '.date('H:i:s');
                    $list_data["kode_brg"]        = $kode_brg[$id];
                    $list_data["other_reff_code"] = $kode_spbgk;
                    
                    $temp_jum = $jum_kirim[$id];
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
                        
                        //var_dump("kode_brg:",$kode_brg[$id]," temp :",$temp," temp_jum :",$temp_jum," stok :",$rs_stok->fields['volume_sisa']," kirim :", $kirim);
                        $subtot      = $wacost * $kirim;
                        $subtot_curr = $subtot/($rs_stok->fields['curr_rate']==''?1:$rs_stok->fields['curr_rate']);
                            
                        if ($stat==1)
                        {
                            $list_data["vol"]          = -($kirim);
                            $list_data["debet"]        = 0;
                            $list_data["debet_curr"]   = 0;
                            $list_data["credit"]       = $subtot;
                            $list_data["credit_curr"]  = $subtot_curr;
                            $list_data["kode_gk"]      = $kode_gk;
                            $list_data["reff_kode_gk"] = $reff_kode_gk;
                            $list_data["reff_id"]      = $rs_stok->fields["stock_id"];
                            $list_data["reff_date"]    = $rs_stok->fields['reff_date'];
                            $list_data["gcid"]         = $rs_stok->fields['gcid'];
                        }
                        else if($stat==2)
                        {
                            $list_data["vol"]          = $kirim;
                            $list_data["debet"]        = $subtot;
                            $list_data["debet_curr"]   = $subtot_curr;
                            $list_data["credit"]       = 0;
                            $list_data["credit_curr"]  = 0;
                            $list_data["kode_gk"]      = $reff_kode_gk;
                            $list_data["reff_kode_gk"] = $kode_gk;
                            $list_data["reff_id"]      = $rs_stok->fields["stock_id"];
                            $list_data["reff_date"]    = $rs_stok->fields['reff_date'];
                            $list_data["gcid"]         = $rs_stok->fields['gcid'];
                            
                        }
                        
                        
                        $sql = "SELECT * FROM gl_transdetail WHERE gltdid=-999";
                        $rs  = $base->dbquery($sql);
                        $sql = $base->db->getInsertSQL($rs,$list_data);
                        $ok  = $base->dbquery($sql);
    
                        $rs_stok->movenext();
                    }
                }
                
            }
            
            if($ok)
            {
                if(($is_done) && ($kode_spbgk!=''))
                {
                    $sql = "UPDATE spb_gudang_kecil SET status='0' WHERE kode_spbgk='{$kode_spbgk}'";
                    $ok  = $base->dbquery($sql);
                }     
            }
        
      if($base->db->debug)
            {
                $base->db->rollbackTrans();
                die("DEBUG");
            }
            
            if($ok)
            {
                $base->db->commitTrans();
                //$base->db->rollBackTrans();
                echo "<script language='javascript'>
                            window.alert('Tranfer barang berhasil'); 
                            if(window.confirm('Print Bukti Transfer Barang ?'))
                              window.open('print.php?mod=print_transfer&gltid=$gltid','Window1','menubar=no,,,toolbar=no'); 
                              location.replace('?mod=".$vmod."&cmd=".$vcmd."&from=".$from."');
                      </script>";
            }
            else
            {
                $base->db->rollBackTrans();
                echo "<script language='javascript'>
                            window.alert('".$msg_error."');  
                            location.replace('?mod=".$vmod."&cmd=farmasi_new_transfer_obat_alkes_rev&from=".$from."');
                      </script>";
            }
            
        }
        else
        {
            echo "<script language='javascript'>
                        window.alert('Data-data belum diisi...');  
                        location.replace('?mod=".$vmod."&cmd=farmasi_new_transfer_obat_alkes_rev&from=".$from."');
                  </script>";
        }
       
        
    }/*}}}*/

    function sub_act_insert_transfer($base) /*{{{*/
    {
      //print_r($this->P);exit;
        // if ($this->S['userdata']->pid == 1) $base->db->debug = true;
        $trans_date     = $this->get_var('tgl1');
        $kode_gk        = $this->get_var('kode_gk_asal');
        $kode_spbgk     = $this->get_var('kode_spbgk');
        $reff_kode_gk   = $this->get_var('kode_gk_tujuan');
        $ruang_asal     = $this->get_var('asal_kirim');
        $ruang_tujuan   = $this->get_var('tujuan_kirim');
        $keterangan     = $this->get_var('keterangan');
        $coaid          = $this->get_var('coaid');  
        $is_cost_center = $this->get_var('is_cost_center');
        $coacogs        = $this->get_var('coacogs');
        $kode_brg       = $this->get_var('kode_brg');
        $kode_satuan    = $this->get_var('satuan_default');
        $jum_kirim      = $this->get_var('jum_kirim');
        $jum_minta      = $this->get_var('jum_konversi'); //jum minta yang telah dikonversi
        $isikecil       = $this->get_var('isikecil');
        $pid            = $_SESSION['userdata']->pid;
        $record         = array();
    //var_dump($kode_satuan);
        $from        = $this->get_var('from');
        
        $msg_error      = 'Proses transfer Gagal !';
        
      if($from=='depo')
      {
        $vmod = 'depo_transfer_obat_alkes';
        $vcmd = 'farmasi_list_transfer_obat_alkes';
      }
      elseif($from=='apotek')
      {
              $vmod = 'apotek_farmasi_transfer_obat_alkes';
              $vcmd = 'farmasi_list_transfer_obat_alkes';
      }
      elseif($from=='cost_center')
      {
          $vmod = 'farmasi_transfer_obat_alkes';
          $vcmd = 'farmasi_list_transfer_cost_cost_center';
      }
      else
      {
              $vmod = 'farmasi_transfer_obat_alkes';
              $vcmd = 'farmasi_list_transfer_obat_alkes';
      }
          
      //var_dump($kode_brg, $jum_kirim);
      if(is_array($this->get_var('kode_brg')))
      {
            $base->db->beginTrans();
            
            # $this->_lock_sql($base,$kode_gk);
            $this->inventory_lock_system($base,$kode_gk,$kode_brg);
     
            $record['gttid']       = 52;
            $record['description'] = $keterangan;
            $record['modify_id']   = $_SESSION['userdata']->pid;
            $record['create_id']   = $_SESSION['userdata']->pid;
            $record['trans_date']  = 'now()';//$trans_date.' '.date('H:i:s');
            $record['reff_name']   = $kode_spbgk;
            $record['gcid']        = 1;
            $record['is_posted']   = "false";
            $record['kode_gk']     = $kode_gk;                    
            
            if($kode_spbgk!='')
            {
                $is_done = true;
            }
            
            $sql = "SELECT * FROM gl_trans WHERE gltid=-999";
            $rs  = $base->dbquery($sql);
            $sql = $base->db->getInsertSQL($rs,$record);
            
            $ok = $base->dbquery($sql);
            
            if($reff_kode_gk=='1')   //hard code gudang farmasi       
            {
                $addSQL      ="";
                $addORDER_BY =" ORDER BY aa.reff_date DESC";
            }    
            else
            {
                //$addSQL      = "AND to_char(aa.reff_date,'YYYY-MM-DD') > to_char(now(),'YYYY-MM-DD')";
                $addSQL      = " AND date(aa.reff_date) >= date(now())";
                $addORDER_BY =" ORDER BY stock_id";
            }
        
        require_once($base->kcfg['basedir'] . 'templates/v5/modules/inventory/inventory_transaction/inventory_transaction.php');        
        $app = new inventory_transaction($base);
        $gltid = $base->dbGetOne("select currval('gl_trans_gltid_seq') as kode");

        $data = array();
        $data['tipe'] = 'out_transfer'; //penting!!!
        $data['gttid'] = 52;
        $data['insert_cogs'] = false;
        $data['reff_code'] = $kode_spbgk;
        $data['gltid'] = $gltid;
        $data['check_pid'] = false;
        $data['items'] = array();
            
        $jumlah_item_transfer_from_amprah = 0;
        foreach($kode_brg as $id=>$value)
        {
          if(!$ok) break;

          if ($kode_spbgk != '')
          {
            $rs_asli = $base->dbQuery("SELECT b.isikecil, a.banyak FROM spb_gudang_kecil_d a, barang_satuan b
							WHERE 1=1
								AND a.kode_brg = b.kode_brg
								AND a.kode_satuan = b.kode_satuan
								AND a.kode_spbgk = '$kode_spbgk' AND a.kode_brg = '".$kode_brg[$id]."'");
						$jum_asli = $rs_asli->fields['banyak'];
						$isikecil_asli = $rs_asli->fields['isikecil'];

            if ($jum_kirim[$id] != $jum_asli) $is_done = false;

            $kode_po_d = $base->dbGetone("SELECT kode_po_d FROM spb_gudang_kecil_d WHERE kode_spbgk = '$kode_spbgk' AND kode_brg = '".$kode_brg[$id]."'");
            if ($kode_po_d != '') $jumlah_item_transfer_from_amprah += 1;

						//cek sisa permintaan
						$terkirim = $base->dbGetOne("SELECT SUM(vol) FROM gl_transdetail
							WHERE 1=1
								AND gttid = 52
								AND kode_gk = -3
								AND gttid_sub_type = 'temp_transfer'
								AND kode_brg = '{$kode_brg[$id]}'
								AND other_reff_code = '{$kode_spbgk}'");

						if (floatval($jum_asli*$isikecil_asli) - floatval($jum_kirim[$id]*$isikecil[$id]) - floatval($terkirim) < 0) {
							$ok = false;
              $msg_error = 'Item ['.$kode_brg[$id].'] akan/sudah dikirim melebihi permintaan. Pastikan jumlah barang yang dikirim sudah sesuai dan masih dapat diproses!';
							break;
						}
          }

          //cek stok real
          $rscc = $base->dbquery("SELECT SUM(aa.vol) AS stok, get_avg_value_new('{$kode_brg[$id]}', '{$kode_satuan[$id]}') as myavg
                                  FROM inventory_daily aa
                                  WHERE aa.kode_gk=".$kode_gk." AND aa.kode_brg='".$kode_brg[$id]."' ".$addSQL);
          $stok = $rscc->fields['stok'];
          $avg = $rscc->fields['myavg'];
          
          if((floatval($stok) < floatval($jum_kirim[$id]*$isikecil[$id])) || ($stok=='0') || ($stok==''))
          {
              $ok        = false;
              $msg_error = 'Stok item ['.$kode_brg[$id].'] tidak mencukupi. Stok tersedia = '.$stok.'. (Jika ada stok expired, hanya bisa di transfrer ke Gudang Utama)';
              break;
          }

          //gudang asal
          $myrec = array();
          $myrec['kode_brg'] = $kode_brg[$id];
          $myrec['nama_brg'] = $nama_brg[$id];
          $myrec['kode_gk']  = $kode_gk;
          $myrec['avg']  = $avg;
          $myrec['qty'] = -1 * $jum_kirim[$id]*$isikecil[$id];
          $myrec["kode_satuan"]     = $kode_satuan[$id];
          $myrec["detailnote"]      = "MOV BRG#".$kode_brg[$id]." ". $keterangan;
          $myrec["other_reff_code"] = $kode_spbgk;
          $myrec["reff_code"] = $kode_spbgk;
          //echo $kode_gk . ' : kode_gk tujuan: '.$reff_kode_gk.'<br>';
          //$myrec["reff_kode_gk"] = $reff_kode_gk; // original
          $myrec["reff_kode_gk"] = -3; // gudang temporary
          $myrec["subid"]        = $reff_kode_gk;
          $myrec["frompage"]     = 'transfer';
          $myrec['other_value'] = -1;

          $myrec['gttid_sub_type'] = 'temp_transfer';

          $myrec['other_subtotal'] = 0;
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
            
        if($ok)
        {
          if ($kode_spbgk != '')
          {
            $jum_asli = $base->dbGetone("SELECT banyak FROM spb_gudang_kecil_d WHERE kode_spbgk = '$kode_spbgk' AND kode_brg = '".$kode_brg[$id]."'");
            if ($jum_kirim[$id] != $jum_asli) $is_done = false;

            $kode_po_d = $base->dbGetone("SELECT kode_po_d FROM spb_gudang_kecil_d WHERE kode_spbgk = '$kode_spbgk' AND kode_brg = '".$kode_brg[$id]."'");
            if ($kode_po_d != '') $jumlah_item_transfer_from_amprah += 1;
          }
        }
        
        if($base->db->debug)
        {
                $base->db->rollbackTrans();
                die("DEBUG");
        }
            
        if($ok)
        {
                $base->db->commitTrans();
                //$base->db->rollBackTrans();
                echo "<script language='javascript'>
                            window.alert('Tranfer barang berhasil'); 
                            if(window.confirm('Print Bukti Transfer Barang ?'))
                              window.open('print.php?mod=print_transfer&gltid=$gltid','Window1','menubar=no,,,toolbar=no'); 
                              location.replace('?mod=".$vmod."&cmd=".$vcmd."&from=".$from."');
                      </script>";
        }
        else
        {
                $base->db->rollBackTrans();
                echo "<script language='javascript'>
                            window.alert('".$msg_error."');  
                            location.replace('?mod=".$vmod."&cmd=farmasi_new_transfer_obat_alkes_rev&from=".$from."');
                      </script>";
        }
            
      }
      else
      {
            echo "<script language='javascript'>
                        window.alert('Data-data belum diisi...');  
                        location.replace('?mod=".$vmod."&cmd=farmasi_new_transfer_obat_alkes_rev&from=".$from."');
                  </script>";
      }
       
        
    }/*}}}*/
    
    function sub_act_insert_transfer_nobatch($base) /*{{{*/
    {
        //$base->db->debug = true;
        $trans_date     = $this->get_var('tgl1');
        $kode_gk        = $this->get_var('kode_gk_asal');
        $kode_spbgk     = $this->get_var('kode_spbgk');
        $reff_kode_gk   = $this->get_var('kode_gk_tujuan');
        $ruang_asal     = $this->get_var('asal_kirim');
        $ruang_tujuan   = $this->get_var('tujuan_kirim');
        $keterangan     = $this->get_var('keterangan');
        $coaid          = $this->get_var('coaid');  
        $is_cost_center = $this->get_var('is_cost_center');
        $coacogs        = $this->get_var('coacogs');
        $kode_brg       = $this->get_var('kode_brg');
        $kode_satuan    = $this->get_var('satuan_default');
        $no_batch       = $this->get_var('no_batch');
        $jum_kirim      = $this->get_var('jum_kirim');
        $jum_minta      = $this->get_var('jum_konversi'); //jum minta yang telah dikonversi
        $pid            = $_SESSION['userdata']->pid;
        $record         = array();
    
        $from        = $this->get_var('from');
        $version     = $this->get_var('version');
        
        $msg_error      = 'Proses transfer Gagal !';
       
        if($from=='depo')
    {
      $vmod = 'depo_transfer_obat_alkes';
            $vcmd = 'farmasi_list_transfer_obat_alkes';
    }
    elseif($from=='apotek')
        {
            $vmod = 'apotek_farmasi_transfer_obat_alkes';
            $vcmd = 'farmasi_list_transfer_obat_alkes';
        }
        elseif($from=='cost_center')
    {
        $vmod = 'farmasi_transfer_obat_alkes';
            $vcmd = 'farmasi_list_transfer_cost_cost_center';
        }
        elseif($version!='')
        {
            $vmod = 'farmasi_transfer_obat_alkes';
            $vcmd = 'farmasi_list_transfer_obat_alkes_nobatch';
        }
        else
        {
            $vmod = 'farmasi_transfer_obat_alkes';
            $vcmd = 'farmasi_list_transfer_obat_alkes';
        }
        
    //var_dump($kode_brg, $jum_kirim);
        if(is_array($this->get_var('kode_brg')))
        {
            $base->db->beginTrans();
            
            # $base->dbquery($this->lock_sql);
            $this->inventory_lock_system($base,$kode_gk,$kode_brg);
     
            $record['gttid']       = 52;
            $record['description'] = $keterangan;
            $record['modify_id']   = $_SESSION['userdata']->pid;
            $record['create_id']   = $_SESSION['userdata']->pid;
            $record['trans_date']  = 'now()';//$trans_date.' '.date('H:i:s');
            $record['reff_name']   = $kode_spbgk;
            $record['gcid']        = 1;
            $record['is_posted']   = "false";
            $record['kode_gk']     = $kode_gk;             
            
            if($kode_spbgk!='')
            {
                $is_done = true;
            }       
            
            $sql = "SELECT * FROM gl_trans WHERE gltid=-999";
            $rs  = $base->dbquery($sql);
            $sql = $base->db->getInsertSQL($rs,$record);
            
            $ok = $base->dbquery($sql);
            
            if($reff_kode_gk=='1')   //hard code gudang farmasi       
            {
                $addSQL      ="";
                $addORDER_BY =" ORDER BY aa.reff_date DESC";
            }    
            else
            {
                //$addSQL      = "AND to_char(aa.reff_date,'YYYY-MM-DD') > to_char(now(),'YYYY-MM-DD')";
                $addSQL      = " AND date(aa.reff_date) >= date(now())";
                $addORDER_BY =" ORDER BY stock_id";
            }
                
    
            
            $gltid = $base->dbGetOne("select currval('gl_trans_gltid_seq') as kode");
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
                                        WHERE aa.kode_gk=".$kode_gk." AND aa.kode_brg='".$kode_brg[$id]."' AND aa.other_text='".$no_batch[$id]."' AND aa.vol IS NOT NULL AND 
                                              aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL AND 
                                              aa.gttid IS NOT NULL");
                
                if((floatval($stok) < floatval($jum_kirim[$id])) || ($stok=='0') || ($stok==''))
                {
                    $ok        = false;
                    $msg_error = 'Stok item ['.$kode_brg[$id].'] tidak mencukupi. Stok tersedia = '.$stok;
                    break;
                }
                
                if($jum_kirim[$id]<$jum_minta[$id])
                {
                    $is_done = false;
                }
                
                $sql_ex  = "SELECT get_avg_value('".$kode_brg[$id]."','".$kode_satuan[$id]."')";
                $wacost  = $base->dbGetOne($sql_ex);
                
                $list_data = array();
                unset($list_data);
                
                $sql_stok = "SELECT 
                                 (CASE WHEN aa.vol<0 THEN aa.reff_id ELSE aa.gltdid END) AS stock_id, aa.kode_brg,
                                 SUM(aa.vol*bb.isikecil) AS volume_sisa,  max(aa.debet) AS debet, max(aa.debet_curr) AS debet_curr,
                                 max(aa.gcid) AS gcid, max(aa.curr_rate) AS curr_rate, aa.reff_date, coalesce(aa.other_text,'') AS no_batch
                             FROM gl_transdetail aa , barang_satuan bb, mst_barang cc, mst_kel_brg dd
                             WHERE 
                                 aa.kode_brg='".$kode_brg[$id]."' AND aa.other_text='".$no_batch[$id]."' AND aa.kode_brg=cc.kode_brg AND cc.kel_brg=dd.kel_brg AND aa.coaid=dd.coa_inv AND
                                 aa.kode_gk={$kode_gk} AND
                                 aa.vol NOTNULL AND
                                 aa.reff_date NOTNULL AND aa.kode_satuan NOTNULL AND 
                                 aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan 
                                 {$addSQL}
                             GROUP BY aa.kode_brg, (CASE WHEN aa.vol<0 THEN aa.reff_id ELSE aa.gltdid END), aa.reff_date, coalesce(aa.other_text,'')
                             HAVING SUM(aa.vol*bb.isikecil) > 0
                             {$addORDER_BY}";
                $rs_stok = $base->dbQuery($sql_stok);
                
                for ($stat=1;$stat<=2;$stat++)
                {       
                    //var_dump("Status :",$stat);
                    $list_data["gltid"]           = $gltid;
                    $list_data["gttid"]           = 52;
                    $list_data["coaid"]           = $coaid[$id];
                    $list_data["kode_satuan"]     = $kode_satuan[$id];
                    $list_data["detailnote"]      = "MOV BRG#".$kode_brg[$id]." ". $keterangan;
                    $list_data["modify_id"]       = $pid;
                    $list_data["create_id"]       = $pid;
                    $list_data["trans_date"]      = 'now()';//$trans_date.' '.date('H:i:s');
                    $list_data["kode_brg"]        = $kode_brg[$id];
                    $list_data["other_reff_code"] = $kode_spbgk;
                    $list_data["gttid_sub_type"]  = "yes";
                    
                    $temp_jum = $jum_kirim[$id];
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
                        
                        //var_dump("kode_brg:",$kode_brg[$id]," temp :",$temp," temp_jum :",$temp_jum," stok :",$rs_stok->fields['volume_sisa']," kirim :", $kirim);
                        $subtot      = $wacost * $kirim;
                        $subtot_curr = $subtot/($rs_stok->fields['curr_rate']==''?1:$rs_stok->fields['curr_rate']);
                            
                        if ($stat==1)
                        {
                            $list_data["vol"]          = -($kirim);
                            $list_data["debet"]        = 0;
                            $list_data["debet_curr"]   = 0;
                            $list_data["credit"]       = $subtot;
                            $list_data["credit_curr"]  = $subtot_curr;
                            $list_data["kode_gk"]      = $kode_gk;
                            $list_data["reff_kode_gk"] = $reff_kode_gk;
                            $list_data["reff_id"]      = $rs_stok->fields["stock_id"];
                            $list_data["reff_date"]    = $rs_stok->fields['reff_date'];
                            $list_data["other_text"]   = $rs_stok->fields['no_batch'];
                            $list_data["gcid"]         = $rs_stok->fields['gcid'];
                        }
                        else if($stat==2)
                        {
                            $list_data["vol"]          = $kirim;
                            $list_data["debet"]        = $subtot;
                            $list_data["debet_curr"]   = $subtot_curr;
                            $list_data["credit"]       = 0;
                            $list_data["credit_curr"]  = 0;
                            $list_data["kode_gk"]      = $reff_kode_gk;
                            $list_data["reff_kode_gk"] = $kode_gk;
                            $list_data["reff_id"]      = $rs_stok->fields["stock_id"];
                            $list_data["reff_date"]    = $rs_stok->fields['reff_date'];
                            $list_data["other_text"]   = $rs_stok->fields['no_batch'];
                            $list_data["gcid"]         = $rs_stok->fields['gcid'];
                            
                        }
                        
                        
                        $sql = "SELECT * FROM gl_transdetail WHERE gltdid=-999";
                        $rs  = $base->dbquery($sql);
                        $sql = $base->db->getInsertSQL($rs,$list_data);
                        $ok  = $base->dbquery($sql);
    
                        $rs_stok->movenext();
                    }
                }
                
            }
            
            if($ok)
            {
                if(($is_done) && ($kode_spbgk!=''))
                {
                    $sql = "UPDATE spb_gudang_kecil SET status='0' WHERE kode_spbgk='{$kode_spbgk}'";
                    $ok  = $base->dbquery($sql);
                }
            }
        
      
            if($ok)
            {
                $base->db->commitTrans();
                //$base->db->rollBackTrans();
                echo "<script language='javascript'>
                            window.alert('Tranfer barang berhasil'); 
                            if(window.confirm('Print Bukti Transfer Barang ?'))
                              window.open('print.php?mod=print_transfer&gltid=$gltid&with_batch=yes','Window1','menubar=no,,,toolbar=no'); 
                              location.replace('?mod=".$vmod."&cmd=".$vcmd."&from=".$from."&version=".$version."');
                      </script>";
            }
            else
            {
                $base->db->rollBackTrans();
                echo "<script language='javascript'>
                            window.alert('Tranfer barang GAGAL !');  
                            location.replace('?mod=".$vmod."&cmd=".$vcmd."&from=".$from."&version=".$version."');
                      </script>";
            }
            
        }
        else
        {
            echo "<script language='javascript'>
                        window.alert('Data-data belum diisi...');  
                        location.replace('?mod=".$vmod."&cmd=farmasi_new_transfer_obat_alkes_rev&from=".$from."&version=".$version."');
                  </script>";
        }
       
        
    }/*}}}*/
    
    function sub_act_insert_cost_center($base) /*{{{*/
    {
	      // if($_SESSION['userdata']->pid=='1')  $base->db->debug = true;

        $trans_date     = $this->get_var('tgl1');
        $kode_gk        = $this->get_var('kode_gk_asal');
        $kode_spbgk     = $this->get_var('kode_spbgk');
        $reff_kode_gk   = $this->get_var('kode_gk_tujuan');
        $ruang_asal     = $this->get_var('asal_kirim');
        $ruang_tujuan   = $this->get_var('tujuan_kirim');
        $keterangan     = $this->get_var('keterangan');
        $coaid          = $this->get_var('coaid');  
        $is_cost_center = $this->get_var('is_cost_center');
        $coacogs        = $this->get_var('coacogs');
        $kode_brg       = $this->get_var('kode_brg');
        $nama_brg       = $this->get_var('nama_brg');
        $kode_satuan    = $this->get_var('satuan_default');
        $kode_satuan_amp    = $this->get_var('satuan_amprah');
        $jum_kirim      = $this->get_var('jum_kirim');
        $jum_minta      = $this->get_var('jum_konversi'); //jum minta yang telah dikonversi
        $pid            = $_SESSION['userdata']->pid;
        $record         = array();
    
        $is_cost        = $this->get_var('is_cost');
        $coaidcost    = $this->get_var('coaidcost');
        $from           = $this->get_var('from');
        
        $msg_error      = 'Proses transfer Gagal !';
        
        if($from=='depo' && $is_cost!='yes')
    {
      $vmod = 'depo_transfer_obat_alkes';
            $vcmd = 'farmasi_list_transfer_obat_alkes';
    }
  elseif($from=='depo' && $is_cost=='yes')
    {     
      $vmod = 'depo_transfer_obat_alkes';
            $vcmd = 'farmasi_list_transfer_cost_center';
    }
        elseif(($from=='apotek') && ($is_cost=='yes'))
        {
            $vmod = 'apotek_farmasi_transfer_obat_alkes';
            $vcmd = 'farmasi_list_transfer_cost_center';
        }
    elseif($from=='apotek')
        {
            $vmod = 'apotek_farmasi_transfer_obat_alkes';
            $vcmd = 'farmasi_list_transfer_obat_alkes';
        }
        elseif($is_cost=='yes')
    {
        $vmod = 'farmasi_transfer_obat_alkes';
            $vcmd = 'farmasi_list_transfer_cost_center';
        }
        else
        {
            $vmod = 'farmasi_transfer_obat_alkes';
            $vcmd = 'farmasi_list_transfer_obat_alkes';
        }

        if(is_array($this->get_var('kode_brg')))
        {
            $base->db->beginTrans();
            
            # $this->_lock_sql($base,$kode_gk);
            $this->inventory_lock_system($base,$kode_gk,$kode_brg);
            
            $gltid = $base->dbGetOne("select nextval('gl_trans_gltid_seq') as kode");

            $record['gltid']       = $gltid;
            $record['gttid']       = 59;
            $record['description'] = $keterangan;
            $record['modify_id']   = $_SESSION['userdata']->pid;
            $record['create_id']   = $_SESSION['userdata']->pid;
            $record['trans_date']  = 'now()';//$trans_date.' '.date('H:i:s');
            $record['gcid']        = 1;
            $record['reff_name']   = $kode_spbgk;
            //$record['is_posted']   = "true";
            $record['kode_gk']     = $kode_gk;         
            
            if($kode_spbgk!='')
            {
                $is_done = true;
            }           
            
            $sql = "SELECT * FROM gl_trans WHERE gltid=-999";
            $rs  = $base->dbquery($sql);
            $sql = $base->db->getInsertSQL($rs,$record);
            
            $ok = $base->dbquery($sql);
            
            if($reff_kode_gk=='1')   //hard code gudang farmasi       
            {
                $addSQL      ="";
                $addORDER_BY =" ORDER BY aa.reff_date DESC";
            }    
            else
            {
                //$addSQL      = "AND to_char(aa.reff_date,'YYYY-MM-DD') > to_char(now(),'YYYY-MM-DD')";
                $addSQL      = " AND date(aa.reff_date) >= date(now())";
                $addORDER_BY =" ORDER BY stock_id";
            }
                
            require_once($base->kcfg['basedir'] . 'templates/v5/modules/inventory/inventory_transaction/inventory_transaction.php');        
            $app = new inventory_transaction($base);
            
            $data = array();
            $data['tipe'] = 'out_ciu'; //penting!!!
            $data['gttid'] = 59;
            $data['insert_cogs'] = false;
            $data['reff_code'] = $kode_spbgk;
            $data['gltid'] = $gltid;
            $data['check_pid'] = false;
            $data['items'] = array();

            foreach($kode_brg as $id=>$value)
            {

								$coaidcost = $this->get_var('coaidcost');
                if(!$ok) break;
    
								//cek barang F/A
                $rs_kategori = $base->db->Execute("SELECT b.is_fixed_asset, (CASE WHEN d.tipe = '1' THEN b.coa_ciu ELSE b.coa_ciu_non_medis END) AS coa_ciu
									FROM mst_barang a, mst_kel_brg b, mst_otoritas_d c, dept_cost_center d WHERE a.kel_brg=b.kel_brg AND c.kode_otoritas_d = ? AND c.dccid = d.dccid AND a.kode_brg = ?", array($reff_kode_gk, $kode_brg[$id]));

                if(!$rs_kategori->fields['coa_ciu'])
                {
                    $ok        = false;
                    $msg_error = 'COAID CIU tujuan belum disetting.';
                    break;
                }

                if($rs_kategori->fields['is_fixed_asset'] == 't' && $is_cost=='yes' ){
                    $ok        = false;
                    $msg_error = 'Item ['.$kode_brg[$id].'] adalah kelompok barang Fixed Asset (F/A). Proses tidak dapat dilanjutkan.';
                    break;  
                }

                if ($kode_satuan_amp[$id] != $kode_satuan[$id]) {
                    $st_kecil = $base->dbGetOne("SELECT isikecil FROM barang_satuan WHERE kode_brg = '".$kode_brg[$id]."' AND kode_satuan = '".$kode_satuan_amp[$id]."' AND is_aktif = 't'");
                    $jum_kirim[$id] = $jum_kirim[$id]*$st_kecil;
                }

                // echo "kode satuan :: ".$kode_satuan_amp[$id]." :: kirim : ".$jum_kirim[$id];

                //cek stok real
                $rscc = $base->dbquery("SELECT SUM(aa.vol) AS stok, get_avg_value_new('{$kode_brg[$id]}', '{$kode_satuan[$id]}') as myavg
                                        FROM inventory_daily aa
                                        WHERE aa.kode_gk=".$kode_gk." AND aa.kode_brg='".$kode_brg[$id]."'");
                $stok = $rscc->fields['stok'];
                $avg = $rscc->fields['myavg'];
                
                if((floatval($stok) < floatval($jum_kirim[$id])) || ($stok=='0') || ($stok==''))
                {
                    $ok        = false;
                    $msg_error = 'Stok item ['.$kode_brg[$id].'] tidak mencukupi. Stok tersedia = '.$stok.'. (Jika ada stok expired, hanya bisa di transfrer ke Gudang Utama)';
                    break;
                }

                //gudang asal
                $myrec = array();
                $myrec['kode_brg'] = $kode_brg[$id];
                $myrec['nama_brg'] = $nama_brg[$id];
                $myrec['kode_gk']  = $kode_gk;
                $myrec['reff_kode_gk']  = $reff_kode_gk;
                $myrec['avg']  = $avg;
                $myrec['qty'] = -1 * $jum_kirim[$id];
                $myrec["kode_satuan"]     = $kode_satuan[$id];
                $myrec["detailnote"]      = "COST CENTER BRG#".$kode_brg[$id]." ".$nama_brg[$id]." ". $keterangan;
                $myrec["other_reff_code"] = $kode_spbgk;
                $myrec['other_value'] = 0;
                $myrec['other_subtotal'] = 0;

                if ( $reff_kode_gk > 0 ) {
                  $dccid = $base->dbGetOne("SELECT dccid FROM mst_otoritas_d WHERE kode_otoritas_d = $reff_kode_gk");
                  $myrec['dccid'] = $dccid;
                }

                $coaidcost = ($coaidcost =='') ? $rs_kategori->fields['coa_ciu']:$coaidcost;
                
                if($coaidcost =='')
                {
                    $base->db->rollBackTrans();
                    #die('coa ciu belum dsetting');
                    echo "<script language='javascript'>
                                window.alert('COA COST ITEM USAGE ".$nama_brg[$id]." BELUM DISETTING!');  
                                location.replace('?mod=".$vmod."&cmd=farmasi_new_transfer_obat_alkes_rev&is_cost=yes&from=".$from."');
                          </script>";
                }
//							myprint_r($data);
                $myrec['coaid_cost'] = ($coaidcost =='') ? $coacogs[$id] : $coaidcost;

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

                if($jum_kirim[$id]<$jum_minta[$id])
                {
                    $is_done = false;
                }

                /**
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
                
                if((floatval($stok) < floatval($jum_kirim[$id])) || ($stok=='0') || ($stok==''))
                {
                    $ok        = false;
                    $msg_error = 'Stok item ['.$kode_brg[$id].'] tidak mencukupi. Stok tersedia = '.$stok;
                    break;
                }
                
                if($jum_kirim[$id]<$jum_minta[$id])
                {
                    $is_done = false;
                }
                
                $sql_ex  = "SELECT get_avg_value('".$kode_brg[$id]."','".$kode_satuan[$id]."')";
                $wacost  = $base->dbGetOne($sql_ex);
                
                $list_data = array();
                unset($list_data);
                
                $sql_stok = "SELECT 
                                 (CASE WHEN aa.vol<0 THEN aa.reff_id ELSE aa.gltdid END) AS stock_id, aa.kode_brg,
                                 SUM(aa.vol*bb.isikecil) AS volume_sisa,  max(aa.debet) AS debet, max(aa.debet_curr) AS debet_curr,
                                 max(aa.gcid) AS gcid, max(aa.curr_rate) AS curr_rate, aa.reff_date
                             FROM gl_transdetail aa , barang_satuan bb, mst_barang cc, mst_kel_brg dd
                             WHERE 
                                 aa.kode_brg='".$kode_brg[$id]."' AND aa.kode_brg=cc.kode_brg AND cc.kel_brg=dd.kel_brg AND aa.coaid=dd.coa_inv AND
                                 aa.kode_gk={$kode_gk} AND
                                 aa.vol NOTNULL AND
                                 aa.reff_date NOTNULL AND aa.kode_satuan NOTNULL AND 
                                 aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan 
                                 {$addSQL}
                             GROUP BY aa.kode_brg, (CASE WHEN aa.vol<0 THEN aa.reff_id ELSE aa.gltdid END), aa.reff_date
                             HAVING SUM(aa.vol*bb.isikecil) > 0
                             {$addORDER_BY}";
                $rs_stok = $base->dbQuery($sql_stok);
                
                $curr_rate = ($rs_stok->fields['curr_rate']==''?1:$rs_stok->fields['curr_rate']);
                
                $list_data["gltid"]           = $gltid;
                $list_data["gttid"]           = 59;
                $list_data["coaid"]           = $coaid[$id];
                $list_data["kode_satuan"]     = $kode_satuan[$id];
                $list_data["detailnote"]      = "COST CENTER BRG#".$kode_brg[$id]." ". $keterangan;
                $list_data["modify_id"]       = $pid;
                $list_data["create_id"]       = $pid;
                $list_data["trans_date"]      = 'now()';//$trans_date.' '.date('H:i:s');
                $list_data["kode_brg"]        = $kode_brg[$id];
                $list_data["other_reff_code"] = $kode_spbgk;
                
                $temp_jum = $jum_kirim[$id];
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
                
                    $list_data["vol"]          = -($kirim);
                    $list_data["debet"]        = 0;
                    $list_data["debet_curr"]   = 0;
                    $list_data["credit"]       = $subtot;
                    $list_data["credit_curr"]  = $subtot_curr;
                    $list_data["kode_gk"]      = $kode_gk;
                    $list_data["reff_kode_gk"] = $reff_kode_gk;
                    $list_data["reff_id"]      = $rs_stok->fields["stock_id"];
                    $list_data["reff_date"]    = $rs_stok->fields['reff_date'];
                    $list_data["other_text"]   = '';
                    $list_data["gcid"]         = $rs_stok->fields['gcid'];
            
                    
                    $sql = "SELECT * FROM gl_transdetail WHERE gltdid=-999";
                    $rs  = $base->dbquery($sql);
                    $sql = $base->db->getInsertSQL($rs,$list_data);
                    $ok  = $base->dbquery($sql);

                    $rs_stok->movenext();
                }

                if($ok)
                {
                    //$list_data["coaid"]        = $coacogs[$id];
                    $list_data["coaid"]        = ($coaidcost =='') ? $coacogs[$id] : $coaidcost;
                    $list_data["vol"]          = $jum_kirim[$id];
                    $list_data["debet"]        = $wacost*$jum_kirim[$id];
                    $list_data["debet_curr"]   = ($wacost*$jum_kirim[$id])/$curr_rate;
                    $list_data["credit"]       = 0;
                    $list_data["credit_curr"]  = 0;
                    $list_data["kode_gk"]      = $reff_kode_gk;
                    $list_data["reff_kode_gk"] = $kode_gk;
                    $list_data["reff_date"]    = "";
                    $list_data["other_text"]   = "";
                    $list_data["reff_id"]      = $rs_stok->fields["stock_id"];
                    $list_data["gcid"]         = $rs_stok->fields['gcid'];
                    $list_data["dccid"]        = $base->dbGetOne("SELECT dccid FROM mst_otoritas_d WHERE kode_otoritas_d=".$reff_kode_gk); //cost center gudang
                    
                    $sql = "SELECT * FROM gl_transdetail WHERE gltdid=-999";
                    $rs  = $base->dbquery($sql);
                    $sql = $base->db->getInsertSQL($rs,$list_data);
                    $ok  = $base->dbquery($sql);                    
                }
                **/

                /*//COGS
                $myrec2 = $myrec;

                $coaidcost = ($coaidcost =='') ? $rs_kategori->fields['coa_ciu']:$coaidcost;
                
                if($coaidcost =='')
                {
                    $base->db->rollBackTrans();
                    #die('coa ciu belum dsetting');
                    echo "<script language='javascript'>
                                window.alert('COA COST ITEM USAGE ".$nama_brg[$id]." BELUM DISETTING!');  
                                location.replace('?mod=".$vmod."&cmd=farmasi_new_transfer_obat_alkes_rev&is_cost=yes&from=".$from."');
                          </script>";
                }

                $myrec2['coaid'] = ($coaidcost =='') ? $coacogs[$id] : $coaidcost;
                $myrec2['qty'] = $jum_kirim[$id];
                $myrec2['kode_gk']  = $myrec['reff_kode_gk'];
                $myrec2['reff_kode_gk']  = $myrec['kode_gk'];
                $myrec2['reff_date']  = null;
                $data['items'] = null;
                $data['items'] = array();
                $data['items'][] = $myrec2;
                if ($ok)
                {
                  $ok = $app->inventory_plus($base, $data,'boolean');
                  if (!$ok)
                  {
                    die($app->errmsg);
                  }
                }*/
               
            }

            if($ok)
            {
                $gltid_curr  = $base->dbgetone("SELECT currval('gl_trans_gltid_seq')");
                $ok = $base->dbQuery("UPDATE gl_trans SET is_posted='t' WHERE gltid=".$gltid_curr);
            }
            
            if($ok)
            {
                if(($is_done) && ($kode_spbgk!=''))
                {
                    $sql = "UPDATE spb_gudang_kecil SET status='0' WHERE kode_spbgk='{$kode_spbgk}'";
                    $ok  = $base->dbquery($sql);
                }
            }
            if($base->db->debug) {
                $base->db->rollBackTrans();
                die("cx");
            }
 
            if($ok)
            {
                $base->db->commitTrans();
                //$base->db->rollBackTrans();
                echo "<script language='javascript'>
                            window.alert('Tranfer barang berhasil'); 
                            if(window.confirm('Print Bukti Transfer Barang ?'))
                              window.open('print.php?mod=print_transfer&ciu=t&gltid=$gltid&is_cost=yes','Window1','menubar=no,,,toolbar=no'); 
                              location.replace('?mod=".$vmod."&cmd=".$vcmd."&from=".$from."');
                      </script>";
            }
            else
            {
                $base->db->rollBackTrans();
                echo "<script language='javascript'>
                            window.alert('".$msg_error."');  
                            location.replace('?mod=".$vmod."&cmd=farmasi_new_transfer_obat_alkes_rev&is_cost=yes&from=".$from."');
                      </script>";
            }
            
        }
        else
        {
            echo "<script language='javascript'>
                        window.alert('Data-data belum diisi...');  
                        location.replace('?mod=".$vmod."&cmd=farmasi_new_transfer_obat_alkes_rev&is_cost=yes&from=".$from."');
                  </script>";
        }
       
        
    }/*}}}*/

    function sub_act_insert_cost_center_old($base) /*{{{*/
    {
       #if($_SESSION['userdata']->pid=='1')$base->db->debug = true;

        $trans_date     = $this->get_var('tgl1');
        $kode_gk        = $this->get_var('kode_gk_asal');
        $kode_spbgk     = $this->get_var('kode_spbgk');
        $reff_kode_gk   = $this->get_var('kode_gk_tujuan');
        $ruang_asal     = $this->get_var('asal_kirim');
        $ruang_tujuan   = $this->get_var('tujuan_kirim');
        $keterangan     = $this->get_var('keterangan');
        $coaid          = $this->get_var('coaid');  
        $is_cost_center = $this->get_var('is_cost_center');
        $coacogs        = $this->get_var('coacogs');
        $kode_brg       = $this->get_var('kode_brg');
        $kode_satuan    = $this->get_var('satuan_default');
        $jum_kirim      = $this->get_var('jum_kirim');
        $jum_minta      = $this->get_var('jum_konversi'); //jum minta yang telah dikonversi
        $pid            = $_SESSION['userdata']->pid;
        $record         = array();
    
        $is_cost        = $this->get_var('is_cost');
    $coaidcost    = $this->get_var('coaidcost');
        $from           = $this->get_var('from');
        
        $msg_error      = 'Proses transfer Gagal !';
        
        if($from=='depo' && $is_cost!='yes')
    {
      $vmod = 'depo_transfer_obat_alkes';
            $vcmd = 'farmasi_list_transfer_obat_alkes';
    }
  elseif($from=='depo' && $is_cost=='yes')
    {     
      $vmod = 'depo_transfer_obat_alkes';
            $vcmd = 'farmasi_list_transfer_cost_center';
    }
        elseif(($from=='apotek') && ($is_cost=='yes'))
        {
            $vmod = 'apotek_farmasi_transfer_obat_alkes';
            $vcmd = 'farmasi_list_transfer_cost_center';
        }
    elseif($from=='apotek')
        {
            $vmod = 'apotek_farmasi_transfer_obat_alkes';
            $vcmd = 'farmasi_list_transfer_obat_alkes';
        }
        elseif($is_cost=='yes')
    {
        $vmod = 'farmasi_transfer_obat_alkes';
            $vcmd = 'farmasi_list_transfer_cost_center';
        }
        else
        {
            $vmod = 'farmasi_transfer_obat_alkes';
            $vcmd = 'farmasi_list_transfer_obat_alkes';
        }
        
        if(is_array($this->get_var('kode_brg')))
        {
            $base->db->beginTrans();
            
            //$base->dbquery($this->lock_sql);
      $this->_lock_sql($base,$kode_gk);
     
            $record['gttid']       = 59;
            $record['description'] = $keterangan;
            $record['modify_id']   = $_SESSION['userdata']->pid;
            $record['create_id']   = $_SESSION['userdata']->pid;
            $record['trans_date']  = 'now()';//$trans_date.' '.date('H:i:s');
            $record['gcid']        = 1;
            $record['reff_name']   = $kode_spbgk;
            $record['is_posted']   = "true";
            $record['kode_gk']     = $kode_gk;         
            
            if($kode_spbgk!='')
            {
                $is_done = true;
            }           
            
            $sql = "SELECT * FROM gl_trans WHERE gltid=-999";
            $rs  = $base->dbquery($sql);
            $sql = $base->db->getInsertSQL($rs,$record);
            
            $ok = $base->dbquery($sql);
            
            if($reff_kode_gk=='1')   //hard code gudang farmasi       
            {
                $addSQL      ="";
                $addORDER_BY =" ORDER BY aa.reff_date DESC";
            }    
            else
            {
                //$addSQL      = "AND to_char(aa.reff_date,'YYYY-MM-DD') > to_char(now(),'YYYY-MM-DD')";
                $addSQL      = " AND date(aa.reff_date) >= date(now())";
                $addORDER_BY =" ORDER BY stock_id";
            }
                
    
            
            $gltid = $base->dbGetOne("select currval('gl_trans_gltid_seq') as kode");
            foreach($kode_brg as $id=>$value)
            {
                if(!$ok) break;
    
    //cek barang F/A
                $is_fixed_asset =$base->dbGetOne("SELECT b.is_fixed_asset FROM mst_barang a, mst_kel_brg b WHERE a.kel_brg=b.kel_brg AND a.kode_brg='".$kode_brg[$id]."' ");
                if($is_fixed_asset == 't' && $is_cost=='yes' ){
                    $ok        = false;
                    $msg_error = 'Item ['.$kode_brg[$id].'] adalah kelompok barang Fixed Asset (F/A). Proses tidak dapat dilanjutkan.';
                    break;  
                }
                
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
                
                if((floatval($stok) < floatval($jum_kirim[$id])) || ($stok=='0') || ($stok==''))
                {
                    $ok        = false;
                    $msg_error = 'Stok item ['.$kode_brg[$id].'] tidak mencukupi. Stok tersedia = '.$stok;
                    break;
                }
                
                if($jum_kirim[$id]<$jum_minta[$id])
                {
                    $is_done = false;
                }
                
                $sql_ex  = "SELECT get_avg_value('".$kode_brg[$id]."','".$kode_satuan[$id]."')";
                $wacost  = $base->dbGetOne($sql_ex);
                
                $list_data = array();
                unset($list_data);
                
                $sql_stok = "SELECT 
                                 (CASE WHEN aa.vol<0 THEN aa.reff_id ELSE aa.gltdid END) AS stock_id, aa.kode_brg,
                                 SUM(aa.vol*bb.isikecil) AS volume_sisa,  max(aa.debet) AS debet, max(aa.debet_curr) AS debet_curr,
                                 max(aa.gcid) AS gcid, max(aa.curr_rate) AS curr_rate, aa.reff_date
                             FROM gl_transdetail aa , barang_satuan bb, mst_barang cc, mst_kel_brg dd
                             WHERE 
                                 aa.kode_brg='".$kode_brg[$id]."' AND aa.kode_brg=cc.kode_brg AND cc.kel_brg=dd.kel_brg AND aa.coaid=dd.coa_inv AND
                                 aa.kode_gk={$kode_gk} AND
                                 aa.vol NOTNULL AND
                                 aa.reff_date NOTNULL AND aa.kode_satuan NOTNULL AND 
                                 aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan 
                                 {$addSQL}
                             GROUP BY aa.kode_brg, (CASE WHEN aa.vol<0 THEN aa.reff_id ELSE aa.gltdid END), aa.reff_date
                             HAVING SUM(aa.vol*bb.isikecil) > 0
                             {$addORDER_BY}";
                $rs_stok = $base->dbQuery($sql_stok);
                
                $curr_rate = ($rs_stok->fields['curr_rate']==''?1:$rs_stok->fields['curr_rate']);
                
                $list_data["gltid"]           = $gltid;
                $list_data["gttid"]           = 59;
                $list_data["coaid"]           = $coaid[$id];
                $list_data["kode_satuan"]     = $kode_satuan[$id];
                $list_data["detailnote"]      = "COST CENTER BRG#".$kode_brg[$id]." ". $keterangan;
                $list_data["modify_id"]       = $pid;
                $list_data["create_id"]       = $pid;
                $list_data["trans_date"]      = 'now()';//$trans_date.' '.date('H:i:s');
                $list_data["kode_brg"]        = $kode_brg[$id];
                $list_data["other_reff_code"] = $kode_spbgk;
                
                $temp_jum = $jum_kirim[$id];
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
                
                    $list_data["vol"]          = -($kirim);
                    $list_data["debet"]        = 0;
                    $list_data["debet_curr"]   = 0;
                    $list_data["credit"]       = $subtot;
                    $list_data["credit_curr"]  = $subtot_curr;
                    $list_data["kode_gk"]      = $kode_gk;
                    $list_data["reff_kode_gk"] = $reff_kode_gk;
                    $list_data["reff_id"]      = $rs_stok->fields["stock_id"];
                    $list_data["reff_date"]    = $rs_stok->fields['reff_date'];
                    $list_data["other_text"]   = '';
                    $list_data["gcid"]         = $rs_stok->fields['gcid'];
            
                    
                    $sql = "SELECT * FROM gl_transdetail WHERE gltdid=-999";
                    $rs  = $base->dbquery($sql);
                    $sql = $base->db->getInsertSQL($rs,$list_data);
                    $ok  = $base->dbquery($sql);

                    $rs_stok->movenext();
                }
                
                if($ok)
                {
                    //$list_data["coaid"]        = $coacogs[$id];
                    $list_data["coaid"]        = ($coaidcost =='') ? $coacogs[$id] : $coaidcost;
                    $list_data["vol"]          = $jum_kirim[$id];
                    $list_data["debet"]        = $wacost*$jum_kirim[$id];
                    $list_data["debet_curr"]   = ($wacost*$jum_kirim[$id])/$curr_rate;
                    $list_data["credit"]       = 0;
                    $list_data["credit_curr"]  = 0;
                    $list_data["kode_gk"]      = $reff_kode_gk;
                    $list_data["reff_kode_gk"] = $kode_gk;
                    $list_data["reff_date"]    = "";
                    $list_data["other_text"]   = "";
                    $list_data["reff_id"]      = $rs_stok->fields["stock_id"];
                    $list_data["gcid"]         = $rs_stok->fields['gcid'];
                    $list_data["dccid"]        = $base->dbGetOne("SELECT dccid FROM mst_otoritas_d WHERE kode_otoritas_d=".$reff_kode_gk); //cost center gudang
                    
                    $sql = "SELECT * FROM gl_transdetail WHERE gltdid=-999";
                    $rs  = $base->dbquery($sql);
                    $sql = $base->db->getInsertSQL($rs,$list_data);
                    $ok  = $base->dbquery($sql);                    
                }
                
                
            }
            
            if($ok)
            {
                if(($is_done) && ($kode_spbgk!=''))
                {
                    $sql = "UPDATE spb_gudang_kecil SET status='0' WHERE kode_spbgk='{$kode_spbgk}'";
                    $ok  = $base->dbquery($sql);
                }
            }
            if($base->db->debug) {
                $base->db->rollBackTrans();
                die("cx");
            }
 
            if($ok)
            {
                $base->db->commitTrans();
                //$base->db->rollBackTrans();
                echo "<script language='javascript'>
                            window.alert('Tranfer barang berhasil'); 
                            if(window.confirm('Print Bukti Transfer Barang ?'))
                              window.open('print.php?mod=print_transfer&gltid=$gltid&is_cost=yes','Window1','menubar=no,,,toolbar=no'); 
                              location.replace('?mod=".$vmod."&cmd=".$vcmd."&from=".$from."');
                      </script>";
            }
            else
            {
                $base->db->rollBackTrans();
                echo "<script language='javascript'>
                            window.alert('".$msg_error."');  
                            location.replace('?mod=".$vmod."&cmd=farmasi_new_transfer_obat_alkes_rev&is_cost=yes&from=".$from."');
                      </script>";
            }
            
        }
        else
        {
            echo "<script language='javascript'>
                        window.alert('Data-data belum diisi...');  
                        location.replace('?mod=".$vmod."&cmd=farmasi_new_transfer_obat_alkes_rev&is_cost=yes&from=".$from."');
                  </script>";
        }
       
        
    }/*}}}*/


    function sub_print_transfer($base) /*{{{*/
    {
        $tpl = $base->_get_tpl('print_transfer.html');
        $tpl->defineDynamicBlock('list');
        // if ($this->S['userdata']->pid == 1) $base->db->debug = true;
        $gltid = $this->get_var('gltid');
        
        $gttid = ($this->get_var('is_cost')=='yes')?"59":"52";
        $with_batch = $this->get_var('with_batch');
    
  $this->info_rs($base,$tpl);
        
        $tpl->assign(array(
              'LOGO_PRINT' => $base->dbGetOne("SELECT data FROM configs WHERE confname='logo_print'"),
              'BUKTI TRANSFER BARANG' => $this->get_var('ciu') ? $base->getLang('BUKTI PEMAKAIAN BARANG')  : $base->getLang('BUKTI DISTRIBUSI BARANG'),
              'Kode Transfer'         => $base->getLang('Kode Transfer'),
              'Tanggal'               => $base->getLang('Tanggal'),
              'Ruangan Pengirim'      => $base->getLang('Ruangan Pengirim'),
              'Ruangan Tujuan'        => $base->getLang('Ruangan Tujuan'),
        'User'                  => $base->getLang('User Input'),
              'Keterangan'            => $base->getLang('Keterangan'),
              'KODE ITEM'             => $base->getLang('KODE ITEM'),
              'NAMA ITEM'             => $base->getLang('NAMA ITEM'),
        'NO BATCH'        => $base->getLang('NO BATCH'),
        'EXPIRED'           => $base->getLang('EXPIRED DATE'),
              'SATUAN'                => $base->getLang('SATUAN'),
              'JUMLAH'                => $base->getLang('JUMLAH'),
              'NAME'                  => ".....................................................",
              'PENGIRIM'              => $base->getlang('PENGIRIM'),
              'PENERIMA'              => $base->getLang('PENERIMA'),
              'HIDE'                  => ($with_batch=='yes')?"":"none"
        ));
        
        if($with_batch)
        {
            $sql = "SELECT a.kode_brg, a.kode_satuan, SUM(a.vol) AS vol, b.nama_brg, a.reff_code, 
                       a.trans_date, a.kode_gk, a.reff_kode_gk, c.description,
											 p.name_real, a.other_text, a.reff_date
                FROM gl_transdetail a
                INNER JOIN mst_barang b ON (a.kode_brg=b.kode_brg) 
                INNER JOIN gl_trans c ON (a.gltid=c.gltid)
        left join person p ON (p.pid=a.create_id)
                WHERE 
                      a.vol<0 AND a.gttid={$gttid} AND a.gltid = {$gltid}
                GROUP BY a.kode_brg, a.kode_satuan, b.nama_brg, a.reff_code, a.trans_date, a.kode_gk, a.reff_kode_gk,  c.description,
              p.name_real, a.other_text, a.reff_date
                ORDER BY b.nama_brg";
        }
        else
        {
            $sql = "SELECT a.kode_brg, a.kode_satuan, SUM(a.vol) AS vol, b.nama_brg, a.reff_code, 
                       a.trans_date, a.kode_gk, a.reff_kode_gk, c.description,
											 p.name_real,a.subid --, a.other_text, a.reff_date
											 , a.other_reff_code
                FROM gl_transdetail a
                INNER JOIN mst_barang b ON (a.kode_brg=b.kode_brg) 
                INNER JOIN gl_trans c ON (a.gltid=c.gltid)
        left join person p ON (p.pid=a.create_id)
                WHERE 
                      a.vol<0 AND a.gttid={$gttid} AND a.gltid = {$gltid}
                GROUP BY a.kode_brg, a.kode_satuan, b.nama_brg, a.reff_code, a.trans_date, a.kode_gk, a.reff_kode_gk,  c.description,
									p.name_real,a.subid --, a.other_text, a.reff_date
									, a.other_reff_code
                ORDER BY b.nama_brg";
        }
        
        
        $rs = $base->dbQuery($sql);

        $virt=($rs->fields['subid']=='')?-3:$rs->fields['subid']; 
        
        $ruang_kirim = ($rs->fields['kode_gk'])?$base->dbGetOne(" SELECT otoritas_d FROM mst_otoritas_d WHERE kode_otoritas_d=".$rs->fields['kode_gk']):'';
        $ruang_tujuan = ($rs->fields['reff_kode_gk'])?$base->dbGetOne(" SELECT otoritas_d FROM mst_otoritas_d WHERE kode_otoritas_d=".$rs->fields['reff_kode_gk']):'';

        $ruang_virtual = $base->dbGetOne(" SELECT otoritas_d FROM mst_otoritas_d WHERE kode_otoritas_d=".$virt);

        $tpl->assign(array(
              'VKODE_TRANSFER'  => $rs->fields['reff_code'],
              'VTGL_TRANSFER'   => date('d M Y, H:i',strtotime($rs->fields['trans_date'])),
              //'VRUANG_KIRIM'    => $base->dbGetOne(" SELECT otoritas_d FROM mst_otoritas_d WHERE kode_otoritas_d=".$rs->fields['kode_gk']),
              //'VRUANG_TUJUAN'   => $base->dbGetOne(" SELECT otoritas_d FROM mst_otoritas_d WHERE kode_otoritas_d=".$rs->fields['reff_kode_gk']),
              'VRUANG_KIRIM'    => ($rs->fields['kode_gk']==-3) ? $ruang_virtual.' - '.$ruang_kirim : $ruang_kirim,
              'VRUANG_TUJUAN'   => ($rs->fields['reff_kode_gk']==-3) ? $ruang_tujuan.' - '.$ruang_virtual: $ruang_tujuan ,
              'VKETERANGAN'     => $rs->fields['description'],
              // 'VKETERANGAN'     => $base->dbGetOne("SELECT keterangan FROM spb_gudang_kecil WHERE kode_spbgk = '{$rs->fields['other_reff_code']}'"),
        'VUSER'       => $rs->fields['name_real'],
        ));
        $no=1;

        $kode_gk_kirim = $rs->fields['kode_gk'];
        $kode_gk_tujuan = $rs->fields['reff_kode_gk'];

        while(!$rs->EOF)
        {
            $tpl->assignDynamic('list',array(
                  'VNO'          => $no++,
                  'VKODE_ITEM'   => $rs->fields['kode_brg'],
                  'VNAMA_ITEM'   => $rs->fields['nama_brg'],
                  'VSATUAN'      => $rs->fields['kode_satuan'],
                  'VJML'         => abs($rs->fields['vol']),
                  'VNO_BATCH'    => $rs->fields['other_text'], date('d M Y',strtotime($rs->fields['trans_date'])),
            'VEXPIRED'     =>  date('d M Y',strtotime($rs->fields['reff_date'])),
              #'VRAK_GUDANG_KIRIM' => $base->dbGetone("SELECT nama_rak FROM mst_rak_penyimpanan where kode_gk = '".$kode_gk_kirim."'"),
              #'VRAK_GUDANG_TERIMA' => $base->dbGetone("SELECT nama_rak FROM mst_rak_penyimpanan where kode_gk = '".$kode_gk_tujuan."'"),

              'VRAK_GUDANG_KIRIM' => $base->dbGetone("SELECT b.nama_rak FROM mst_setup_minimal a INNER JOIN mst_rak_penyimpanan b ON b.mrpid = a.mrpid where a.kode_gk = $kode_gk_kirim AND a.kode_brg = '".$rs->fields['kode_brg']."'"),
              'VRAK_GUDANG_TERIMA' => $base->dbGetone("SELECT b.nama_rak FROM mst_setup_minimal a INNER JOIN mst_rak_penyimpanan b ON b.mrpid = a.mrpid where a.kode_gk = $kode_gk_tujuan AND a.kode_brg = '".$rs->fields['kode_brg']."'"),

              'locator_kirim'  => $base->dbGetone("SELECT locator FROM mst_setup_minimal where kode_gk = $kode_gk_kirim AND kode_brg = '".$rs->fields['kode_brg']."'"),
              'locator_terima' => $base->dbGetone("SELECT locator FROM mst_setup_minimal where kode_gk = $kode_gk_tujuan AND kode_brg = '".$rs->fields['kode_brg']."'"),
            ));
            
            $tpl->parseConcatDynamic('list');
            $rs->movenext();
        }
        $this->tpl  =$tpl;
        
    }/*}}}*/
    
    function sub_act_newdata($base) /*{{{*/
  {
      loadclass('dateparse');
        //$base->db->debug = true;;
        
        $from = $this->get_var("from");
        
        if($from=='depo')
          $vmod = 'depo_transfer_obat_alkes';
        else
          $vmod = 'farmasi_transfer_obat_alkes';
        
        $kode_gk = $this->get_var("kode_gk");
        $kode_gk_asal = $this->get_var("kode_gk_asal");
        $kode_spbgk = $this->get_var("kode_spbgk");
        $tgl1 = $this->get_var('tgl1',date('01-m-Y'));
        if (dateparse::iddate2unixtime($tgl1) == dateparse::iddate2unixtime(date('d-m-Y')))
        {
          $tgl1 = date('Y-m-d H:i:s');
        }
        $ket = $this->get_var("keterangan");
        //$jml_kirim = $this->get_var("jml_kirim");
        $sendnum = $this->get_var("sendnum");
        
        $gk = $base->dbgetOne("SELECT otoritas_d as gk 
                                FROM mst_otoritas_d  
                                WHERE kode_otoritas_d=".$kode_gk);
        $gk_asal = $base->dbgetOne("SELECT otoritas_d as gk 
                                FROM mst_otoritas_d  
                                WHERE kode_otoritas_d=".$kode_gk_asal);
        
        if (is_array($_SESSION['input_brg']))
        {
            //$base->db->debug=true;
            $base->db->beginTrans();
            
            # $base->dbquery($this->lock_sql);
            $list_lock_barang = array();
            foreach($this->S['input_brg'] as $key=>$val)
            {
                $inkdbrg .= "'".$val["kode_brg"]."',";
                $list_lock_barang[] = $val["kode_brg"];
            }
            
            $inkdbrg = trim($inkdbrg, ",");

            $this->inventory_lock_system($base,$kode_gk,$list_lock_barang);
     
            $record['gttid'] = 52;
            $record['description'] = "GTRN FROM {$gk_asal} TO {$gk}";
            $record['modify_id'] = $_SESSION['userdata']->pid;
            $record['create_id'] = $_SESSION['userdata']->pid;
            $record['trans_date'] = 'now()';//$tgl1;
            $record['gcid'] = 1;
            $record['is_posted'] = "false";
            $record['kode_gk'] = $kode_gk_asal;
            $record['reff_code'] = $this->_get_next_gtrn($base);                        
            
            $sql = "SELECT * FROM gl_trans WHERE gltid=-999";
            $rs = $base->dbquery($sql);
            $sql = $base->db->getInsertSQL($rs,$record);
            
            $ok = $base->dbquery($sql);
            
            $gltid = $base->dbGetOne("select currval('gl_trans_gltid_seq') as kode");

            $sql_stok = "SELECT 
                         a.kode_brg,c.coa_inv,c.kode_satuan,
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
                    $this->page_msg = str_replace("\n","",addslashes("Error: ".$base->db->errorMsg()." $sql"));
                    $base->db->rollbackTrans();
                    return $this->sub_farmasi_new_transfer_obat_alkes($base);
                    
                    break;
                }                                
                
                //if (($val["jumlah_kirim"] <= 0) && !$val["jumlah_kirim"])
                //{
                    $val["jumlah_kirim"] = $sendnum[$key];
                //}
                
                $val["jumlah_kirim"] = $base->dbgetOne("SELECT ({$val['jumlah_kirim']} * get_isikecil('{$val['kode_brg']}','{$val['kode_satuan']}')) as jml ");
             //ganti
                $val["kode_satuan"] = $arr_stok[$val["kode_brg"]][0]["kode_satuan"];
                //ganti 
                
      
                
            //ganti
                $stok = 0;   
                $stok = $arr_stok[$val["kode_brg"]][count($arr_stok[$val["kode_brg"]])-1]["stok"];

            //ganti
                if ($val["jumlah_kirim"] > $stok)
                {
                    header("Location:".$_SERVER["HTTP_REFERER"]);
                    $ok=false;
                    break;
                }
     /*//ganti///               
                $sql_stok = "SELECT 
                                a.kode_brg,
                                (CASE WHEN a.vol<0 THEN a.reff_id ELSE a.gltdid END) AS stock_id , a.reff_date,
                                SUM(a.vol*b.isikecil) AS volume_sisa
                                FROM barang_satuan b, 
                                    gl_transdetail a 
                                     
                                WHERE 
                                a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL
                                AND a.kode_brg=b.kode_brg AND a.kode_satuan=b.kode_satuan
                                AND a.kode_brg='".$val["kode_brg"]."' AND kode_gk={$kode_gk_asal} 
                                GROUP BY a.kode_brg,(CASE WHEN a.vol<0 THEN a.reff_id ELSE a.gltdid END), a.reff_date
                                HAVING SUM(a.vol*b.isikecil)>0
                                ORDER BY a.reff_date";
                unset($rs_stok);            
                $rs_stok = $base->dbquery($sql_stok);
     //ganti///    
     //ganti///        
                $expire = $rs_stok->fields['reff_date'];
        //ganti///  */       
                $sql_ex = "SELECT get_avg_value('".$val["kode_brg"]."','".$val["kode_satuan"]."') as rata";
                $rs_ex = $base->dbquery($sql_ex);
      /*//ganti///  
                $coaid = $base->dbGetOne("SELECT a.coa_inv 
                                        FROM mst_kel_brg a, mst_barang b
                                        WHERE b.kel_brg=a.kel_brg
                                        AND b.kode_brg='".$val["kode_brg"]."'");
       //ganti///     */ 
       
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
                    $rec["trans_date"] ='now()';// $tgl1;
                    $rec["gcid"] = 1;
                    $rec["kode_brg"] = $val["kode_brg"];
                                            
                    $rec["reff_code"] = $record['reff_code'];
            /*//ganti//
                    $rec["reff_date"] = $expire;
            //ganti//*/
                    $rec["other_reff_code"] = $val["kode_spbgk"] ? $val["kode_spbgk"] : 0;
                    
                    //while (!$rs_stok->EOF && $jumlah_kirim>0)
                    foreach ($arr_stok[$val["kode_brg"]] as $key2=>$val2)
                    {
                        if (!$ok) 
                        {
                            $this->page_msg = str_replace("\n","",addslashes("Error: ".$base->db->errorMsg()." $sql"));
                            $base->db->rollbackTrans();
                            return $this->sub_farmasi_new_transfer_obat_alkes($base);
                            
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
                        
                        $val["subtotal"] = $rs_ex->fields["rata"] * $kirim;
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
                
                if($base->dg->debug == true)
                {
                    $base->db->rollbackTrans();
                    die('DEBUG : TEST');
                }
                
                if ($ok)
                {
                    
                    $base->db->commitTrans();
                    //$base->db->rollbackTrans();
                    $tpl = $base->getMessagePage($base->getLang('Pemesanan Sudah Diproses. Please Wait...'));
                    $_SESSION['input_brg'] = '';
                    unset($_SESSION['input_brg']);
                    header("Location:?mod=".$vmod."&cmd=farmasi_list_transfer_obat_alkes&tgl1={$tgl1}&tgl2={$tgl1}&search=Search&from=".$from."&".MYSID);
                }
                else
                {
                    $this->page_msg = str_replace("\n","",addslashes("Error: ".$base->db->errorMsg()." $sql"));
                    $base->db->rollbackTrans();
                    return $this->sub_farmasi_new_transfer_obat_alkes($base);
                }
                
                $this->tpl = $tpl;
            }
        }
        else
        {
            header("Location:".$_SERVER["HTTP_REFERER"]);
        }
        
    } /*}}}*/
  
  function sub_popup_select_gudang_rev($base) /*{{{*/
  {
		 // if($this->S['userdata']->pid==1)$base->db->debug=true;
     $tpl = $base->_get_tpl('farmasi_list_permintaan_gudang.html');
       $tpl->defineDynamicBlock('row');
       $key     = $this->get_var('key');
       $from    = $this->get_var('from');
       $version = $this->get_var('version');
       $ord_type = $this->get_var('ord_type','amprah_all');
       $is_cost = $this->get_var('is_cost');
       // $ord_type = $this->get_var('ord_type','');

     if($from=='apotek') // modul apotek
        $filter = " AND kode_gk_tujuan IN (SELECT kode_otoritas_d as kode_gk FROM mst_otoritas_d WHERE is_apotek = '1') ";
     if(($from=='') || ($from=='cost_center')) // modul warehouse
        $filter = " AND kode_gk_tujuan IN (SELECT kode_otoritas_d as kode_gk FROM mst_otoritas_d WHERE (is_farmasi IS TRUE OR kode_otoritas_d=2) ) ";
      
    $darimana = $this->get_var('darimana');
    if($darimana=='penerimaan'){
      $checked1 = '';
      $checked2 = 'checked="checked"';
      $title  = $base->getLang('List Penerimaan Gudang');
      $tkode  = $base->getLang('Kode Terima');
      $ttgl   = $base->getlang('Tanggal Terima');
      $tminta = $base->getLang('No Faktur');
      $ttugas = $base->getLang('PBF');
      $dis_permintaan = "display:none;";
    }else{
      $checked1 = 'checked="checked"';
      $checked2 = '';
      $title  = $base->getLang('List Permintaan Gudang');
      $tkode  = $base->getLang('Kode');
      $ttgl   = $base->getlang('Tanggal');
      $tminta = $base->getLang('Bagian Pemnita');
      $ttugas = $base->getLang('Petugas Peminta');
      $dis_permintaan = "";
    }
    
    $DIS_WAREHOUSEAJA2 = 'none';
    if($from==''){
       $DIS_WAREHOUSEAJA = '';
     if($darimana=='penerimaan') $DIS_WAREHOUSEAJA2 = ''; 
    }else{
       $DIS_WAREHOUSEAJA = 'none';
    }
    
    $kode_gk_tujuan = $this->get_var('kode_gk_tujuan');
    $sqlnyacb = "SELECT otoritas_d AS nama_ruang, kode_otoritas_d AS kode_gk
          FROM mst_otoritas_d 
          WHERE kode_otoritas not in (1,-2) 
          ORDER BY otoritas_d";
    $rsnyacb = $base->dbQuery($sqlnyacb);
    $CBTUJUAN = $rsnyacb->getMenu2('kode_gk_tujuan',$kode_gk_tujuan,false,false,0,"class='textbox' id='kode_gk_tujuan'");

		$d_gudang = $base->dbgetone("SELECT gudang FROM web_users WHERE pid = ".$_SESSION['userdata']->pid);
		$a_gudang = unserialize($d_gudang);
		$list_gudang = $base->dbQuery("SELECT (kode_otoritas_d = 2) AS is_logistik, array_to_string(array_agg(kode_otoritas_d), ';') AS list_gudang
			FROM mst_otoritas_d
			WHERE kode_otoritas = 1
			GROUP BY (kode_otoritas_d = 2)
      ORDER BY (kode_otoritas_d = 2)");
		$list_gudang = $list_gudang->GetAssoc();
		$gudang_obt = explode(';', $list_gudang['f']);
		$gudang_log = explode(';', $list_gudang['t']);
		$user_obt = count(array_intersect($a_gudang, $gudang_obt)) > 0;
		$user_log = count(array_intersect($a_gudang, $gudang_log)) > 0;
		$user_barang = array();
		if ($user_obt && $user_log) {
			$user_barang['all'] = 'all';
			$user_barang['t'] = 't';
			$user_barang['f'] = 'f';
			// $ord_type = 'amprah_all';
		} else if ($user_obt) {
			$user_barang['f'] = 'f';
			if ($ord_type == 'amprah_all') $ord_type = 'amprah_obt';
		} else if ($user_log) {
			$user_barang['t'] = 't';
			if ($ord_type == 'amprah_all') $ord_type = 'amprah_log';
		}
      
       $tpl->assign(array(
             'TITLE'           => $base->getLang('List Permintaan Gudang'),
             'Cari'            => $base->getLang('Cari'),
             'Kode'            => $base->getLang('Kode'),
             'Tanggal'         => $base->getlang('Tanggal'),
             'Bagian Peminta'  => $tminta,
       'Petugas Peminta' => $ttugas,
             'VKEY'            => $key,
             'VFROM'           => $from,
             'VERSION'         => $version,
             'Pilih'           => $base->getLang('Pilih'), 
       'DARIMANA'     => $base->getLang('Sumber Data Dari'),
      'PERMINTAAN'    => $base->getLang('Permintaan'),
      'PENERIMAAN'    => $base->getLang('Penerimaan'),
      'TUJUAN'      => $base->getLang('Tujuan Pengiriman'),
      'checked1'      => $checked1,
      'checked2'      => $checked2,
      'DIS_WAREHOUSEAJA'  => $DIS_WAREHOUSEAJA,
      'DIS_WAREHOUSEAJA2' => $DIS_WAREHOUSEAJA2,
      'DIS_PERMINTAAN' => $dis_permintaan,
      'CBTUJUAN'      => $CBTUJUAN,
      'CHK_ALL'       => ($ord_type =='amprah_all') ? "checked='checked'" : "",
      'CHK_OBT'       => ($ord_type =='amprah_obt') ? "checked='checked'" : "",
      'CHK_LOG'       => ($ord_type =='amprah_log') ? "checked='checked'" : "",
      'VIS_COST'      => $is_cost,
       ));

			if ($ord_type == 'amprah_all') {
        $jenis_barang = 'all';
        $msg_error = "Tidak Ada Akses Untuk Pilihan Semua";
      }
      elseif($ord_type == 'amprah_obt')
      {
        $jenis_barang = 'f';
        $msg_error = "Tidak Ada Akses Untuk Barang Obat / Alkes";
      }
      elseif($ord_type == 'amprah_log')
      {
        $jenis_barang = 't';
        $msg_error = "Tidak Ada Akses Untuk Barang Logistik";
      }
      
		$cek_jenis_barang = $user_barang;
		// $cek_jenis_barang = $this->_get_akses_jenis_barang($base, $jenis_barang, 'pharmacy_depot');
    if (in_array($jenis_barang, $cek_jenis_barang)) { 
     if($darimana=='penerimaan'){
       $addSQL = ($key=='')?"":" AND (LOWER(c.nama_supp) LIKE LOWER('%$key%') 
                       OR LOWER(a.reff_code) LIKE LOWER('%$key%') 
                     OR LOWER(a.other_code) LIKE LOWER('%$key%')) ";
                     
       $sql = "SELECT glt.gltid, a.trans_date AS tgl,
              c.nama_supp AS pbf,a.gltid,a.other_value as discount,a.debet as sub_total,
              a.other_date AS tglfaktur,glt.other_value as ppn,glt.other_data as materai, 
              a.other_code AS faktur,a.reff_code AS kode,
              a.detailnote AS descr,a.reff_date AS expdate,
              d.name_real AS by,a.other_reff_code AS po,
              glt.kode_gk, t.otoritas_d as nama_gk
          FROM gl_transdetail a 
             LEFT JOIN  mst_supplier c ON (a.coid=c.coid)
             INNER JOIN  gl_trans glt ON (a.gltid=glt.gltid)
             INNER JOIN person d ON(d.pid <= 2 AND a.create_id = d.pid)
             LEFT JOIN mst_otoritas_d t ON (t.kode_otoritas_d=glt.kode_gk)
          WHERE a.gttid = 5 AND
                  a.gttid_type <> 1 AND a.log_data IS NULL 
              $addSQL
          ORDER BY glt.trans_date DESC";
    }else{
      $addSQL = $key == '' ? "" : " AND LOWER(b.otoritas_d || a.kode_spbgk || a.petugas_peminta) LIKE LOWER('%$key%')";
       
      if ($ord_type =='amprah_obt')
        $addSQL .= " AND COALESCE(a.is_obat,'f')='t'";
      else if ($ord_type =='amprah_log')
        $addSQL .= " AND COALESCE(a.is_obat,'f')='f'";
      else
        $addSQL .= '';

      $add_is_cost = ($is_cost == 'yes') ? 't' : 'f';
      $addSQL .= " AND COALESCE(a.is_cost) = '$add_is_cost'";

       /*$sql = "SELECT a.*, b.otoritas_d As nama_ruang , c.otoritas_d As nama_ruang_tujuan
           FROM spb_gudang_kecil a
            INNER JOIN mst_otoritas_d b ON (a.kode_gk=b.kode_otoritas_d)
            INNER JOIN mst_otoritas_d c ON (a.kode_gk_tujuan=c.kode_otoritas_d)
           WHERE status<>'0' $addSQL
	   ORDER BY a.tgl_spbgk DESC, a.kode_spbgk DESC";*/
      $sql = "SELECT a.kode_spbgk,a.tgl_spbgk,a.kode_gk,a.kode_gk_tujuan,a.petugas_peminta, b.otoritas_d As nama_ruang , c.otoritas_d As nama_ruang_tujuan
			, COALESCE(SUM(f.banyak*fa.isikecil), 0) AS jum_banyak
      , (SELECT COALESCE(SUM(ag.vol),0) AS jum_kirim FROM gl_transdetail ag
        WHERE ag.gttid=52 AND ag.kode_brg NOTNULL AND a.kode_gk NOTNULL
          AND ag.reff_date NOTNULL AND ag.kode_satuan NOTNULL AND ag.vol NOTNULL
          AND ag.vol >0 AND ag.gttid_sub_type IS NOT NULL
          AND ag.other_reff_code=a.kode_spbgk) AS jum_belum_konfirmasi -- optimalisasi query
			,a.create_time
			, a.keterangan
			/*,g.approval_by,g.approval_time*/ /*tid=129951, ganti pake subquery*/
			,(select g.approval_by 
				from history_approval_amprah_new g 
  			where g.kode_po_d = ANY (ARRAY_AGG(f.kode_po_d))
  			order by g.approval_time desc limit 1) AS approval_by
			,(select g.approval_time 
				from history_approval_amprah_new g 
  			where g.kode_po_d = ANY (ARRAY_AGG(f.kode_po_d))
  			order by g.approval_time desc limit 1) AS approval_time,a.kode_po
      FROM spb_gudang_kecil a
      	INNER JOIN spb_gudang_kecil_d f ON (f.kode_spbgk=a.kode_spbgk)
      	INNER JOIN barang_satuan fa ON (f.kode_brg = fa.kode_brg AND f.kode_satuan = fa.kode_satuan)
				/*INNER JOIN history_approval_amprah_new g ON (f.kode_po_d = g.kode_po_d)*/ /*tid=129951, ganti pake subquery*/
        INNER JOIN mst_otoritas_d b ON (a.kode_gk=b.kode_otoritas_d)
        INNER JOIN mst_otoritas_d c ON (a.kode_gk_tujuan=c.kode_otoritas_d)
        LEFT JOIN 
                (SELECT a.other_reff_code, a.kode_brg, a.kode_satuan, SUM(CASE WHEN a.gttid = 52 THEN a.vol ELSE a.vol*-1 END) AS jum_kirim FROM gl_transdetail a 
                WHERE a.gttid IN (52,59) AND a.kode_brg NOTNULL 
                  AND (CASE WHEN a.gttid = 52 THEN a.gttid_sub_type ISNULL ELSE TRUE END)
                  AND a.kode_gk NOTNULL AND a.reff_date NOTNULL AND a.kode_satuan NOTNULL AND a.vol NOTNULL AND 
                  (CASE WHEN a.gttid =52 THEN a.vol >0
                        ELSE TRUE END)
                GROUP BY  a.other_reff_code, a.kode_brg, a.kode_satuan) d
                ON(d.other_reff_code=a.kode_spbgk AND f.kode_brg=d.kode_brg)
      WHERE --status<>'0' 
      1=1
      AND ((f.banyak*fa.isikecil) > d.jum_kirim OR d.jum_kirim IS NULL)
      AND f.is_approve!='t' $addSQL
      AND f.status_approval_amprah = 1
      GROUP BY /*g.approval_by,g.approval_time,*/ /*tid=129951, ganti pake subquery*/
				a.kode_po,a.kode_spbgk,a.tgl_spbgk,a.kode_gk,a.kode_gk_tujuan,a.petugas_peminta, b.otoritas_d,c.otoritas_d,a.create_time, a.keterangan
      ORDER BY /*g.approval_time DESC, */ /*tid=129951, ganti pake subquery*/
				approval_time DESC,
				a.kode_spbgk DESC";
    }


//       if($this->S['userdata']->pid == 1) echo "<pre>".$sql."</pre>";

       
       if(!empty($this->P))  
           $arr=$this->P;
       else if(!empty($this->Q)) 
           $arr=$this->Q;
     
       $p = new TeraNavbar($base,'row');
       $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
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
           
       if($rs->recordCount() < 1)
           $tpl->assign('row',"<tr><td colspan='7'>".$base->getLang("Data tidak ditemukan")."</td></tr>");
        
       $id = 0;
       $no =1*$arr['row']*$base->kcfg['maxnum'];
       
       while(!$rs->EOF)
       {
      if($darimana=='penerimaan'){
        $tpl->assignDynamic('row',array(
        'VGLTID'    => $rs->fields['gltid'],
        'VSPBGK'      => $rs->fields['kode'],
        'VTGL'        => date('d-m-Y',strtotime($rs->fields['tgl'])),
        'VKODE_GK'    => '',//$rs->fields['kode_gk'],
        'VROOM'       => $rs->fields['faktur'],
        'VKODE_GKASAL'  => $rs->fields['kode_gk'],
        'VROOMASAL'     => $rs->fields['nama_gk'],
        'VUSER'       => $rs->fields['pbf'],
        'VIS_ORDERED' => '',
				'VKETERANGAN' => $rs->fields['keterangan'],
        ));
      }else{
					if($rs->fields['approval_by']){
						$user = $base->dbGetOne("SELECT name_real FROM person WHERE pid = ".$rs->fields['approval_by']);
					}else{
						$user = '';
					}
         $tpl->assignDynamic('row',array(
           'VSPBGK'   => $rs->fields['kode_spbgk'],
					 'VKODE_PO'    => $rs->fields['kode_po'],
           'VTGL'     => date('d-m-Y H:i:s',strtotime($rs->fields['create_time'])),
           'VKODE_GK' => $rs->fields['kode_gk'],
           'VROOM'    => $rs->fields['nama_ruang'],
           'VKODE_GKASAL' => $rs->fields['kode_gk_tujuan'],
           'VROOMASAL'    => $rs->fields['nama_ruang_tujuan'],
           'VUSER'    => $rs->fields['petugas_peminta'],
           'VJUM_BELUM_KONFIRMASI' => $rs->fields['jum_belum_konfirmasi'],
					 'VAPPROVE'	=> 'waktu approve : '.date('d-m-Y H:i:s',strtotime($rs->fields['approval_time'])).'<br> user approve : '.$user, 
           'VIS_ORDERED' => ($rs->fields['jum_banyak'] <= $rs->fields['jum_belum_konfirmasi'] && $rs->fields['jum_belum_konfirmasi'] > 0 && $is_cost != 'yes') ? 'ordered' : '',
           'VKETERANGAN' => $rs->fields['keterangan'],
         ));
      }
           
           $tpl->parseConcatDynamic('row');
           $rs->movenext();
       }

  } else {
        $tpl->assign('PREVNEXT', '');
        $tpl->assign('row', "<tr><td colspan='7' align='center'>".$msg_error."</td></tr>");
      }
       
       $this->tpl = $tpl;
    } /*}}}*/
    
    
    function sub_popup_select_gudang_rev_old($base) /*{{{*/
  {
     $tpl = $base->_get_tpl('farmasi_list_permintaan_gudang.html');
       $tpl->defineDynamicBlock('row');
       
       //$base->db->debug=true;
       $key     = $this->get_var('key');
       $from    = $this->get_var('from');
       $version = $this->get_var('version');

     if($from=='apotek') // modul apotek
        $filter = " AND kode_gk_tujuan IN (SELECT kode_otoritas_d as kode_gk FROM mst_otoritas_d WHERE is_apotek = '1') ";
     if(($from=='') || ($from=='cost_center')) // modul warehouse
        $filter = " AND kode_gk_tujuan IN (SELECT kode_otoritas_d as kode_gk FROM mst_otoritas_d WHERE is_farmasi IS TRUE ) ";
      
       $tpl->assign(array(
             'TITLE'           => $base->getLang('List Permintaan Gudang'),
             'Cari'            => $base->getLang('Cari'),
             'Kode'            => $base->getLang('Kode'),
             'Tanggal'         => $base->getlang('Tanggal'),
             'Bagian Peminta'  => $base->getLang('Bagian Pemnita'),
             'Petugas Peminta' => $base->getLang('Petugas Peminta'),
             'VKEY'            => $key,
             'VFROM'           => $from,
             'VERSION'         => $version,
             'Pilih'           => $base->getLang('Pilih') 
       ));
       
       $addSQL = ($key=='')?"":" AND LOWER(b.otoritas_d) LIKE LOWER('%$key%') OR LOWER(a.kode_spbgk) LIKE LOWER('%$key%') OR LOWER(a.petugas_peminta) LIKE LOWER('%$key%')";
       
       $sql = "SELECT a.*, b.otoritas_d As nama_ruang , c.otoritas_d As nama_ruang_tujuan
           FROM spb_gudang_kecil a
                  INNER JOIN mst_otoritas_d b ON (a.kode_gk=b.kode_otoritas_d)
                  INNER JOIN mst_otoritas_d c ON (a.kode_gk_tujuan=c.kode_otoritas_d)
               WHERE status<>'0' AND is_purchase='f' $addSQL $filter
               ORDER BY a.tgl_spbgk DESC";

 
       if(!empty($this->P))  
           $arr=$this->P;
       else if(!empty($this->Q)) 
           $arr=$this->Q;
     
       $p = new TeraNavbar($base,'row');
       $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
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
           
       if($rs->recordCount() < 1)
           $tpl->assign('row',"<tr><td colspan='5'>".$base->getLang("Data tidak ditemukan")."</td></tr>");
        
       $id = 0;
       $no =1*$arr['row']*$base->kcfg['maxnum'];
       
       while(!$rs->EOF)
       {
           $tpl->assignDynamic('row',array(
                 'VSPBGK'   => $rs->fields['kode_spbgk'],
                 'VTGL'     => date('d-m-Y',strtotime($rs->fields['tgl_spbgk'])),
                 'VKODE_GK' => $rs->fields['kode_gk'],
                 'VROOM'    => $rs->fields['nama_ruang'],
                 'VKODE_GKASAL' => $rs->fields['kode_gk_tujuan'],
                 'VROOMASAL'    => $rs->fields['nama_ruang_tujuan'],
                 'VUSER'    => $rs->fields['petugas_peminta']
           ));
           
           $tpl->parseConcatDynamic('row');
           $rs->movenext();
       }
       
       $this->tpl = $tpl;
    } /*}}}*/
  
  function sub_get_penerimaan($base) /*{{{*/ 
    {
        $gltid = $this->get_var('gltid');
        $from  = $this->get_var('from');
        
        if($from=='cost_center')
        {
            $addJOIN = " AND d.coa_cogs NOT NULL";
        }
       # $base->db->debug = true;
        $sql = "SELECT a.gltid, a.kode_brg,
             a.kode_satuan AS satuan_amprah,
             b.kode_satuan AS satuan_default,
             '' as kode_spbgk, 
             (a.vol*e.isikecil) as banyak,
             (a.vol*e.isikecil) AS jum_konversi,
             b.nama_brg,
             c.volume_sisa AS stok, 
             '' AS jum_kirim, 
             e.isikecil, 
             '' AS jum_belum, 
             d.coa_inv, 
             d.is_cost_center, 
             d.coa_cogs
        FROM gl_transdetail a
        INNER JOIN mst_barang b ON (a.kode_brg=b.kode_brg)
        INNER JOIN mst_kel_brg d ON (b.kel_brg=d.kel_brg {$addJOIN})
                INNER JOIN barang_satuan e ON(e.kode_brg=a.kode_brg AND a.kode_satuan=e.kode_satuan) 
        LEFT JOIN (SELECT 
                              aa.kode_brg,
                              SUM(aa.vol*bb.isikecil) AS volume_sisa
                           FROM gl_transdetail aa , barang_satuan bb
                           WHERE 
                              aa.kode_gk=1 AND
                              aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL AND
                              aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL AND 
                              aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan AND 
                              date(aa.reff_date) > date(now()) 
                           GROUP BY aa.kode_brg) c ON (c.kode_brg=a.kode_brg)
        WHERE a.gttid = 5 AND
            a.gttid_type = 1 AND
            a.kode_brg NOTNULL AND
            a.kode_gk NOTNULL AND
            a.vol NOTNULL AND
            a.kode_satuan NOTNULL AND
            a.reff_date NOTNULL AND
            a.gltid = $gltid
        ORDER BY b.nama_brg";
        $rs = $base->dbQuery($sql);
        
        $data = array();
        
        if($rs->recordCount()<1)
        {
            $data[] = array('status'=>'0');
        }
        else
        {
            $data[] = array('status'=>'1');
            while(!$rs->EOF)
            {
                $data[] = $rs->fields;
                $rs->movenext();
            }
        }
        
        die(json_encode($data));
        
    }/*}}}*/
    
    function sub_get_permintaan($base) /*{{{*/ 
    {
				// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
        $kode_spbgk = $this->get_var('kode_spbgk');
        $kode_gk    = $this->get_var('kode_gk');
        $from       = $this->get_var('from');
    $kode_gk_tujuan= $this->get_var('kode_gk_tujuan');
        
        if($from=='cost_center')
        {
            $addJOIN = " AND d.coa_cogs NOTNULL";
        }
    
        //$base->db->debug = true;
        
       /* $sql = "SELECT a.kode_brg, a.kode_satuan AS satuan_amprah, b.kode_satuan AS satuan_default, a.kode_spbgk, a.banyak, (a.banyak*e.isikecil) AS jum_konversi,
                       b.nama_brg, SUM(c.volume_sisa) AS stok, SUM(ss.jum_kirim) AS jum_kirim, e.isikecil, (a.banyak-(SUM(COALESCE(ss.jum_kirim,0))/e.isikecil)) AS jum_belum, d.coa_inv, d.is_cost_center, d.coa_cogs
                FROM spb_gudang_kecil_d a 
                LEFT JOIN (SELECT 
                              aa.kode_brg,
                              SUM(aa.vol*bb.isikecil) AS volume_sisa
                           FROM gl_transdetail aa , barang_satuan bb
                           WHERE 
                              aa.kode_gk={$kode_gk} AND
                              aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL AND
                              aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL AND 
                              aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan AND 
                              date(aa.reff_date) > date(now()) 
                           GROUP BY aa.kode_brg) c ON (c.kode_brg=a.kode_brg)
                LEFT JOIN (SELECT 
                              aa.kode_brg,
                              SUM(aa.vol*bb.isikecil*-1) AS jum_kirim
                           FROM gl_transdetail aa , barang_satuan bb
                           WHERE 
                              aa.kode_gk={$kode_gk} AND aa.gttid=52 AND aa.other_reff_code='{$kode_spbgk}' AND
                              aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL AND
                              aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL AND 
                              aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan AND 
                              date(aa.reff_date) > date(now()) 
                           GROUP BY aa.kode_brg) ss ON (ss.kode_brg=a.kode_brg)
                INNER JOIN mst_barang b ON (a.kode_brg=b.kode_brg)
                INNER JOIN mst_kel_brg d ON (b.kel_brg=d.kel_brg {$addJOIN})
                INNER JOIN barang_satuan e ON(e.kode_brg=a.kode_brg AND a.kode_satuan=e.kode_satuan) 
        WHERE a.kode_spbgk='{$kode_spbgk}' AND (a.is_approve='f' OR a.is_approve IS NULL)
                GROUP BY a.kode_brg, a.kode_satuan, a.kode_spbgk, a.banyak, b.nama_brg, b.kode_satuan, d.coa_inv, d.is_cost_center, e.isikecil, d.coa_cogs";
        */
    /*
    $sql_old="SELECT a.kode_brg, a.kode_satuan AS satuan_amprah, b.kode_satuan AS satuan_default, a.kode_spbgk
                    , a.banyak, (a.banyak*e.isikecil) AS jum_konversi,
                    b.nama_brg, SUM(c.volume_sisa) AS stok, SUM(ss.jum_kirim) AS jum_kirim, e.isikecil, (a.banyak-(SUM(COALESCE(ss.jum_kirim,0))/e.isikecil)) AS jum_belum, d.coa_inv, d.is_cost_center, d.coa_cogs
                    ,f.stok_min,f.stok_max, SUM(g.volume_sisa) AS stok_tujuan
                FROM spb_gudang_kecil_d a 
                LEFT JOIN (SELECT 
                              aa.kode_brg,
                              SUM(aa.vol*bb.isikecil) AS volume_sisa
                           FROM gl_transdetail aa 
                             JOIN barang_satuan bb ON (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan) 
                            
                           WHERE 
                              aa.kode_gk={$kode_gk} AND
                              aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL AND
                              aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL  
                              AND date(aa.reff_date) > date(now()) 
                           GROUP BY aa.kode_brg) c ON (c.kode_brg=a.kode_brg)
                LEFT JOIN (SELECT 
                              aa.kode_brg,
                              SUM(aa.vol*bb.isikecil*-1) AS jum_kirim
                           FROM gl_transdetail aa , barang_satuan bb
                           WHERE 
                              aa.kode_gk={$kode_gk} AND aa.gttid=52 AND aa.other_reff_code='{$kode_spbgk}' AND
                              aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL AND
                              aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL AND 
                              aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan AND 
                              date(aa.reff_date) > date(now()) 
                           GROUP BY aa.kode_brg) ss ON (ss.kode_brg=a.kode_brg)
                INNER JOIN mst_barang b ON (a.kode_brg=b.kode_brg)
                INNER JOIN mst_kel_brg d ON (b.kel_brg=d.kel_brg {$addJOIN})
                INNER JOIN barang_satuan e ON(e.kode_brg=a.kode_brg AND a.kode_satuan=e.kode_satuan) 
        
                LEFT JOIN  mst_setup_minimal f ON (a.kode_brg=f.kode_brg And f.kode_gk={$kode_gk_tujuan})
                LEFT JOIN (SELECT 
                              aa.kode_brg,
                              SUM(aa.vol*bb.isikecil) AS volume_sisa
                           FROM gl_transdetail aa 
                           INNER JOIN barang_satuan bb ON (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan) 
                           INNER JOIN mst_barang cc ON(cc.kode_brg=aa.kode_brg) 
                           INNER JOIN mst_kel_brg dd ON(cc.kel_brg=dd.kel_brg AND aa.coaid=dd.coa_inv)
               JOIN spb_gudang_kecil_d ab ON aa.kode_brg=ab.kode_brg AND ab.kode_spbgk='{$kode_spbgk}' AND (ab.is_approve='f' OR ab.is_approve IS NULL)
                           WHERE 
                              aa.kode_gk={$kode_gk_tujuan} AND
                              aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL AND
                              aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL  
                              AND date(aa.reff_date) > date(now()) 
                           GROUP BY aa.kode_brg) g ON (g.kode_brg=a.kode_brg)
                WHERE a.kode_spbgk='{$kode_spbgk}' AND (a.is_approve='f' OR a.is_approve IS NULL)
                GROUP BY a.kode_brg, a.kode_satuan, a.kode_spbgk, a.banyak, b.nama_brg, b.kode_satuan, d.coa_inv, d.is_cost_center, e.isikecil, d.coa_cogs
                ,f.stok_min,f.stok_max";
    */

    $sql="SELECT a.kode_brg, a.kode_satuan AS satuan_amprah, b.kode_satuan AS satuan_default, a.kode_spbgk
                    , (a.banyak-(SUM(COALESCE(ss.jum_kirim,0))/e.isikecil)) as banyak, (a.banyak*e.isikecil) AS jum_konversi,
                    b.nama_brg, MAX(get_item_qty(a.kode_brg,{$kode_gk},b.kode_satuan,DATE(NOW()),false)) AS stok, SUM(COALESCE(ss.jum_kirim,0)/e.isikecil) AS jum_kirim, e.isikecil, (a.banyak-(SUM(COALESCE(ss.jum_kirim,0))/e.isikecil)) AS jum_belum, d.coa_inv, d.is_cost_center, d.coa_ciu as coa_cogs
                    ,f.stok_min,f.stok_max, SUM(g.volume_sisa) AS stok_tujuan
                    , (SELECT SUM(COALESCE(ag.vol,0)/e.isikecil) AS jum_kirim FROM gl_transdetail ag
                      WHERE ag.gttid=52 AND ag.kode_brg NOTNULL AND ag.kode_gk NOTNULL
                        AND ag.reff_date NOTNULL AND ag.kode_satuan NOTNULL AND ag.vol NOTNULL
                        AND ag.vol >0 AND ag.gttid_sub_type IS NOT NULL
                        AND ag.other_reff_code=a.kode_spbgk AND ag.kode_brg=a.kode_brg) AS jum_belum_konfirmasi -- optimalisasi query
                FROM spb_gudang_kecil_d a 
                LEFT JOIN (SELECT 
                              aa.kode_brg,
                              SUM((CASE WHEN aa.gttid = 52 THEN aa.vol ELSE aa.vol*-1 END)*bb.isikecil) AS jum_kirim
                           FROM gl_transdetail aa , barang_satuan bb
                           WHERE 
                              (CASE WHEN aa.gttid = 52 THEN aa.kode_gk={$kode_gk_tujuan} 
                                    ELSE aa.kode_gk={$kode_gk} END)
                              AND aa.gttid IN (52,59) AND aa.other_reff_code='{$kode_spbgk}' AND
                              aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL AND
                              aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL AND 
                              aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan
                              --AND date(aa.reff_date) > date(now()) AND (CASE WHEN aa.gttid = 52 THEN aa.vol > 0 ELSE TRUE END)
                           GROUP BY aa.kode_brg) ss ON (ss.kode_brg=a.kode_brg)
                INNER JOIN mst_barang b ON (a.kode_brg=b.kode_brg)
                INNER JOIN mst_kel_brg d ON (b.kel_brg=d.kel_brg {$addJOIN})
                INNER JOIN barang_satuan e ON(e.kode_brg=a.kode_brg AND a.kode_satuan=e.kode_satuan) 
        
                LEFT JOIN  mst_setup_minimal f ON (a.kode_brg=f.kode_brg And f.kode_gk={$kode_gk_tujuan})
                LEFT JOIN (SELECT 
                              aa.kode_brg,
                              SUM(aa.vol*bb.isikecil) AS volume_sisa
                           FROM gl_transdetail aa 
               INNER JOIN barang_satuan bb ON (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan) 
               /** (ga dipake, memperlambat)
                           INNER JOIN mst_barang cc ON(cc.kode_brg=aa.kode_brg) 
               INNER JOIN mst_kel_brg dd ON(cc.kel_brg=dd.kel_brg AND aa.coaid=dd.coa_inv)
               **/
                           JOIN spb_gudang_kecil_d ab ON aa.kode_brg=ab.kode_brg AND ab.kode_spbgk='{$kode_spbgk}' AND (ab.is_approve='f' OR ab.is_approve IS NULL)
                           WHERE 
                              aa.kode_gk={$kode_gk_tujuan} AND
                              aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL AND
                              aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL  
                              AND date(aa.reff_date) > date(now()) 
                           GROUP BY aa.kode_brg) g ON (g.kode_brg=a.kode_brg)
                WHERE a.kode_spbgk='{$kode_spbgk}' AND (a.is_approve='f' OR a.is_approve IS NULL)
                AND a.status_approval_amprah = 1
                GROUP BY a.kode_brg, a.kode_satuan, a.kode_spbgk, a.banyak, b.nama_brg, b.kode_satuan, d.coa_inv, d.is_cost_center, e.isikecil, d.coa_ciu
                ,f.stok_min,f.stok_max
                ORDER BY b.nama_brg ";

        #echo "<pre>$sql</pre>";exit;
    
        $rs = $base->dbQuery($sql);
        
        $data = array();
        
        if($rs->recordCount()<1)
        {
            $data[] = array('status'=>'0');
        }
        else
        {
            $data[] = array('status'=>'1');
            while(!$rs->EOF)
            {
                $data[] = $rs->fields;
                $rs->movenext();
            }
        }
        
        die(json_encode($data));
        
    }/*}}}*/
    
    function sub_popup_select_ruangan($base) /*{{{*/
    {
        $tpl = $base->_get_tpl('select_ruangan.html');
        $tpl->defineDynamicBlock('row');
        #$base->db->debug =truE;
        $key = $this->get_var('key');
        $asal = $this->get_var('asal');
  $is_cost = $this->get_var('is_cost');   
        $from = $this->get_var('from');
   
    if($asal == 'asal')
    {
      if($from == 'depo')
        //$filter = " AND kode_otoritas=2 AND is_apotek <> '1' AND (is_farmasi='f' OR is_farmasi IS NULL)";
        // $filter = " AND kode_otoritas in (2,5,6) ";
        $filter = "";
      if($from == 'apotek')
        //$filter = " AND kode_otoritas IN(5,6) AND is_apotek = '1' ";
        $filter = " AND kode_otoritas IN(2) AND is_apotek = '1' ";
      if($from=='')
        $filter = "";
      if($is_cost == 'yes')
        $filter = " ";
    }
    if($asal == 'tujuan')
    {
      if($from == 'apotek')
        $filter = " ";
      if($from == '')
        $filter = "";
            
    }
    
        $tpl->assign(array(
              'TITLE'        => $base->getLang('List Ruangan'),
              'Cari'         => $base->getLang('cari'),
              'Tutup'        => $base->getLang('Tutup'),
              'Nama Ruangan' => $base->getLang('Nama Ruangan'),
              'Pilih'        => $base->getLang('Pilih'),
              'VKEY'         => $key,
              'VASAL'        => $asal,
              'VFROM'        => $from 
        ));
        
    if($asal == 'asal')
    {
      if($_SESSION['userdata']->is_admin=='f')
      {
        $d_gudang = $base->dbgetone("SELECT gudang FROM web_users WHERE pid = ".$_SESSION['userdata']->pid);
        $a_gudang = unserialize($d_gudang);
        
        $new_gudang = @implode(",",$a_gudang);
        // echo $new_gudang;
        if($new_gudang=='') 
          $sql_gudang = " AND kode_otoritas_d IN (-9999999)";
        else
          $sql_gudang = " AND kode_otoritas_d IN (".$new_gudang.")";
      }
    }
    
        $addSQL = ($key=='')?"":" AND LOWER(otoritas_d) LIKE LOWER('%$key%')";
        $sql = "SELECT otoritas_d AS nama_ruang, kode_otoritas_d AS kode_gk
                FROM mst_otoritas_d 
                WHERE kode_otoritas_d NOT IN ('-3','-2') $addSQL $filter $sql_gudang
                ORDER BY otoritas_d";
        
        if(!empty($this->P))  
            $arr=$this->P;
        else if(!empty($this->Q)) 
            $arr=$this->Q;
     
        $p = new TeraNavbar($base,'row');
        $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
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
           
        if($rs->recordCount() < 1)
            $tpl->assign('row',"<tr><td colspan='3'>".$base->getLang("Data tidak ditemukan")."</td></tr>");
        
        $no =1*$arr['row']*$base->kcfg['maxnum'];
        while(!$rs->EOF)
        {
            $no++;
            $tpl->assignDynamic('row',array(
                  'VNO'     => $no,
                  'VKODE_GK' => $rs->fields['kode_gk'],
                  'VNAMA_RUANG' => $rs->fields['nama_ruang']  
            ));
            
            $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }
        
        $this->tpl = $tpl;
    }/*}}}*/
    
    function sub_popup_select_gudang($base) /*{{{*/
  {
    
      $tpl = $base->_get_tpl('farmasi_list_transfer_gudang.html');
      $tpl->defineDynamicBlock('row');
        
        $cari = $this->get_var("keyw");
        
        $from = $this->get_var("from");
        
        if($from=='depo')
            $vmod = 'depo_transfer_obat_alkes';
        else
            $vmod = 'farmasi_transfer_obat_alkes';
        
        $tpl->assign("VFROM",$from);
        $tpl->assign("VMOD",$vmod);
                
        if ($cari != "")
        {
            $addsql = " AND (a.kode_spbgk||b.nama_ruang||a.petugas_peminta) ILIKE '%{$cari}%'";
        }
        else
        {
            $addsql = " AND 1=1";
        }  
        
        if ($cari != "" || !$cari)
        {
        $sql = "SELECT 
              a.*,
              b.nama_ruang,
              --d.status AS status_kirim,
              g.kode_brg, g.nama_brg,
              f.banyak, f.kode_satuan,
              h.otoritas_d ,k.other_reff_code
        FROM spb_gudang_kecil a 
            JOIN v_ruang b ON (a.kode_gk=b.kode_ruang) 
            --LEFT JOIN skb_gudang_besar d ON (d.kode_spbgk=a.kode_spbgk)
            LEFT JOIN (SELECT a.other_reff_code
                     FROM gl_transdetail a
                     WHERE a.other_reff_code ILIKE 'SPB%' 
                     AND a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL 
                     AND a.vol IS NOT NULL 
                     AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL
                     AND a.other_reff_code IS NOT NULL
                     GROUP BY a.other_reff_code) k ON (k.other_reff_code=a.kode_spbgk),
            spb_gudang_kecil_d f 
                JOIN mst_barang g ON (f.kode_brg=g.kode_brg),
            mst_otoritas_d h
                      
        WHERE 
          ((a.status<>'' AND a.status<>'0') 
          OR (a.status='0'))
          --OR (a.status='0'  AND  d.status='1'))
          AND a.is_farmasi='t'
          AND is_purchase='f'
          AND f.kode_spbgk=a.kode_spbgk
          AND a.kode_gk=h.kode_otoritas_d
          AND k.other_reff_code IS NULL       
          $addsql
              ORDER BY a.tgl_spbgk DESC";
            
        if(!empty($this->P))  $arr=$this->P;
    else if(!empty($this->Q)) $arr=$this->Q;
    foreach($arr as $k => $v){
            if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
      }  
    $link .= $add_link;
    global $QUERY_STRING;
    $QUERY_STRING = $link;     
            
        $p = new TeraNavbar($base,'row');
        $p->show_page_num=false;
        $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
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
        $kode_spbgk = 0;
        $no = 1;
        while (!$rs->EOF)
        {
            if ((trim($rs->fields["kode_spbgk"]) != trim($kode_spbgk)) || ($no == 1) )
            {                
                $tpl->assignDynamic('row',array(
                                    'VNO'   => $no,
                                    'VSPBGK'=> $rs->fields["kode_spbgk"],
                                    'VKDGK' => $rs->fields["kode_gk"],
                                    'VTGL'  => $d->dbtstamp2string($rs->fields['tgl_spbgk']),
                                    'VROOM' => $rs->fields['nama_ruang'],
                                    'VUSER' =>$rs->fields['petugas_peminta'],
                                    ));
                $tpl->parseConcatDynamic('row');
                $no++;
            }
            
            $kode_spbgk = $rs->fields["kode_spbgk"];
      $rs->movenext();
    }
        }
        else
        {
            $tpl->assign('PREVNEXT','');
            $tpl->assign('row','');
        }
        
        $this->tpl = $tpl;
    } /*}}}*/

  function sub_popup_select_barang_rev_old($base) /*{{{*/
  {
    //$base->db->debug = true;
      $tpl = $base->_get_tpl('popup_select_barang_rev.html');
        $tpl->defineDynamicBlock('row');
        #$base->db->debug = true;
        $kode_gk        = $this->get_var('kode_gk');
        $nama_gudang    = $this->get_var('nama_gudang');
        $kode_gk_tujuan = $this->get_var('kode_gk_tujuan');
        $key            = $this->get_var('key');
        $from           = $this->get_var('from');
        $is_cost        = $this->get_var('is_cost');
    $obat           = $this->get_var('obat');
      $isload         = $this->get_var('isload','0');
        $type_tr        = $this->get_var('type_tr','1');
    $kat            = $this->get_var('kat');
        $mat_group    = $this->get_var('mat_group');

    $sql_katbarang = "SELECT kel_brg,kel_brg FROM mst_kel_brg  ORDER BY kel_brg";
        $rs_barang = $base->dbquery($sql_katbarang);
        $comb_kat=$rs_barang->getMenu2('kat',$kat,true,0,true,'class="textbox" id="kat"');
    
    $sql_material= "SELECT bentuk, kode_bentuk FROM mst_bentuk ORDER BY bentuk";
        $rs_material_group=$base->dbQuery($sql_material); 
    $comb_material_group=$rs_material_group->getMenu2('mat_group',$mat_group,true,0,true,'class="textbox" id="mat_group"');
        //var_dump($from);
        $tpl->assign(array(
              'TITLE'        => $base->getLang('Stok Gudang').' '.$nama_gudang,
              'Cari'         => $base->getLang('Cari'),
              'Tutup'        => $base->getLang('Tutup'),
              'Kode Item'    => $base->getLang('Kode Item'),
              'Nama Item'    => $base->getLang('Nama Item'),
              'Satuan'       => $base->getLang('Satuan'),
              'Stok'         => $base->getLang('Stok'),
              'Expired'      => $base->getLang('Expired'),
              'Sisa Stok'    => $base->getLang('Sisa Stok'),
              'Action'       => $base->getLang('Action'),
              'Pilih'        => $base->getLang('Pilih'),
              'VKODE_GK'     => $kode_gk,
              'VNAMA_GUDANG' => $nama_gudang,
              'VKODE_GK_TUJU'=> $kode_gk_tujuan,
              'VKEY'         => $key,
              'VFROM'        => $from,
              'VSEL1'        => ($type_tr=='1')?'selected="selected"':'',
              'VSEL2'        => ($type_tr=='2')?'selected="selected"':'',
      'VIS_COST'     => $is_cost, //add icep
      'CKATBARANG'    => $comb_kat,
      'COMB_MATERIAL_GROUP'   => $comb_material_group,
        ));

  if($obat == 't')
        {
          $jenis_barang = 'f';
          $msg_error = "Tidak Ada Akses Untuk Barang Logistik";
        }
        elseif($obat == 'f')
        {
          $jenis_barang = 't';
          $msg_error = "Tidak Ada Akses Untuk Barang Obat / Alkes";
        }
       
  $cek_jenis_barang = $this->_get_akses_jenis_barang($base, $jenis_barang, 'pharmacy_depot');
      if (in_array($jenis_barang, $cek_jenis_barang) || $is_cost == 'yes') { 
        if($is_cost=='yes')
        {
            //$addSQL = " AND c.coa_cogs NOTNULL";
      $addSQL = " AND e.coa_cogs NOTNULL";
      $filter_ciu = " AND e.is_fixed_asset <> 't' -- block untuk barang F/A";
      $filter_ciu2 = " AND dd.is_fixed_asset <> 't' -- block untuk barang F/A";
        }
    $checked='';
    $checked1='';
        if($key!='')
    $addSQL .= " AND ( LOWER(c.nama_brg) LIKE LOWER('%$key%') OR LOWER(c.kode_brg) LIKE LOWER('%$key%') OR CAST(c.mbid AS VARCHAR) LIKE ('%$key%') )";
           // $addSQL .= " AND ( LOWER(b.nama_brg) LIKE LOWER('%$key%') OR LOWER(b.kode_brg) LIKE LOWER('%$key%') OR CAST(b.mbid AS VARCHAR) LIKE ('%$key%') )";
      if ($obat=='f')
    {
      $addlog = " AND d.is_log=true";
        $checked1="checked";
        $checked='';
    }
    else
        {
          $addlog = " AND d.is_log=false";
      $checked="checked";
      $checked1='';
        }
    if($kat !=''){
          $addSQL .= " AND c.kel_brg='".$kat."'";
      }
    $addSQL .= ($mat_group!='') ? " AND c.kode_benbrg='$mat_group' ": '';
  if ($isload==1){$addSQL .=" AND 1=2 ";}
    /*
        $sql =" SELECT 
                a.kode_brg, b.nama_brg, b.kode_satuan, c.coa_inv, c.coa_cogs, c.is_cost_center,
                sum(a.volume_sisa) AS vol_total,
                SUM(CASE WHEN date(a.reff_date) <= date(now()) THEN a.volume_sisa ELSE 0 END) AS vol_expired,
                SUM(CASE WHEN date(a.reff_date) <= date(now()) THEN 0 ELSE a.volume_sisa END) AS vol_sisa
                FROM
                    (  
                    SELECT 
                    a.kode_brg, a.coaid,
                    (CASE WHEN a.vol<0 THEN a.reff_id ELSE a.gltdid END) AS stock_id , a.reff_date,
                    SUM(a.vol*b.isikecil) AS volume_sisa
                    FROM gl_transdetail a , barang_satuan b
          ,mst_barang c,mst_golongan d
          
                    WHERE 
          a.kode_brg=c.kode_brg AND c.kode_golbrg=d.kode_golongan AND
                    a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL
                    AND a.kode_brg=b.kode_brg AND a.kode_satuan=b.kode_satuan
                    AND a.kode_gk={$kode_gk} $addlog
          
                    GROUP BY a.kode_brg,(CASE WHEN a.vol<0 THEN a.reff_id ELSE a.gltdid END), a.coaid, a.reff_date
                    ) a, mst_barang b, mst_kel_brg c
                WHERE b.is_aktif = true AND a.kode_brg=b.kode_brg AND b.kel_brg=c.kel_brg AND a.coaid=c.coa_inv {$addSQL}
                GROUP BY a.kode_brg, b.nama_brg, b.kode_satuan, c.coa_inv, c.coa_cogs, c.is_cost_center
                ORDER BY b.nama_brg";
        */
        
                if($type_tr=='1')
                {
                    $sql="SELECT 
                    a.kode_brg, c.nama_brg, c.kode_satuan, e.coa_inv, e.coa_cogs, e.is_cost_center
                    ,SUM(CASE WHEN (a.kode_gk={$kode_gk}) THEN (a.vol*b.isikecil) ELSE 0 END) AS vol_total
                    ,SUM(CASE WHEN (a.kode_gk={$kode_gk_tujuan}) THEN (a.vol*b.isikecil) ELSE 0 END) AS vol_total_t
                    ,SUM(CASE WHEN (a.kode_gk={$kode_gk}) AND date(a.reff_date) <= date(now()) THEN a.vol*b.isikecil ELSE 0 END) AS vol_expired
                    ,SUM(CASE WHEN (a.kode_gk={$kode_gk}) AND date(a.reff_date) > date(now()) THEN  a.vol*b.isikecil ELSE 0 END) AS vol_sisa
          ,COALESCE(f.stok_min,0) as stok_min,COALESCE(f.stok_max,0) as stok_max
                    FROM gl_transdetail a 
                    JOIN  barang_satuan b ON a.kode_brg=b.kode_brg AND a.kode_satuan=b.kode_satuan
                    JOIN mst_barang c ON a.kode_brg=c.kode_brg AND c.is_aktif = true
                    LEFT JOIN mst_golongan d ON c.kode_golbrg=d.kode_golongan 
                    INNER JOIN mst_kel_brg e ON  c.kel_brg=e.kel_brg AND a.coaid=e.coa_inv 
                    LEFT JOIN mst_setup_minimal f ON f.kode_gk={$kode_gk_tujuan} and a.kode_brg=f.kode_brg
                    WHERE a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL
               ---AND e.coa_inv is not null AND e.coa_cogs is not null
                    AND a.kode_gk IN ({$kode_gk},{$kode_gk_tujuan}) {$addSQL} $addlog
      ".$filter_ciu."
            GROUP BY a.kode_brg, a.coaid,c.nama_brg,c.kode_satuan, e.coa_inv, e.coa_cogs, e.is_cost_center
          ,COALESCE(f.stok_min,0),COALESCE(f.stok_max,0)
                    ORDER BY c.nama_brg ";
                }
                else
                {
                    $sql="SELECT c.kode_brg,c.nama_brg,c.kode_satuan, a.coa_inv, a.coa_cogs, a.is_cost_center, a.vol_total_t, a.vol_total,
                                 a.vol_expired, a.vol_sisa, COALESCE(f.stok_min,0) as stok_min,COALESCE(f.stok_max,0) as stok_max
                          FROM mst_barang c
                                 INNER JOIN mst_golongan d ON (d.kode_golongan = c.kode_golbrg $addlog)
                                 LEFT JOIN
                                        (SELECT aa.kode_brg, dd.coa_inv, dd.coa_cogs, dd.is_cost_center,
                                                SUM(CASE WHEN (aa.kode_gk=$kode_gk) THEN (aa.vol*bb.isikecil) ELSE 0 END) AS vol_total,
                                                SUM(CASE WHEN (aa.kode_gk=$kode_gk) AND date(aa.reff_date) <= date(now()) THEN (aa.vol*bb.isikecil) ELSE 0 END) AS vol_expired,
                                                SUM(CASE WHEN (aa.kode_gk=$kode_gk) OR date(aa.reff_date) <= date(now()) THEN 0 ELSE (aa.vol*bb.isikecil) END) AS vol_total_t,
                                                SUM(CASE WHEN (aa.kode_gk=$kode_gk_tujuan) OR date(aa.reff_date) <= date(now()) THEN 0 ELSE (aa.vol*bb.isikecil) END) AS vol_sisa
                                         FROM gl_transdetail aa
                                         INNER JOIN barang_satuan bb ON(aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan)
                                         INNER JOIN mst_barang cc ON(aa.kode_brg=cc.kode_brg)
                                         INNER JOIN mst_kel_brg dd ON(cc.kel_brg=dd.kel_brg AND aa.coaid=dd.coa_inv)
                                         WHERE aa.kode_gk in ({$kode_gk},{$kode_gk_tujuan}) AND aa.kode_brg NOTNULL AND
                                                   aa.kode_satuan NOTNULL AND aa.reff_date NOTNULL AND aa.vol NOTNULL
            ".$filter_ciu2."
                                         GROUP BY aa.kode_brg,dd.coa_inv, dd.coa_cogs, dd.is_cost_center
                                         ) a ON (a.kode_brg=c.kode_brg)
                                 LEFT JOIN mst_setup_minimal f ON(f.kode_gk=$kode_gk_tujuan AND a.kode_brg=f.kode_brg)
                          WHERE c.is_aktif = true AND a.vol_total_t<=stok_min {$addSQL}
                          ORDER BY c.nama_brg";
                }
        
          
    if(!empty($this->P))  
            $arr=$this->P;
        else if(!empty($this->Q)) 
            $arr=$this->Q;
     
        $p = new TeraNavbar($base,'row');
        $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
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
           
        if($rs->recordCount() < 1)
            $tpl->assign('row',"<tr><td colspan='10'>".$base->getLang("Data tidak ditemukan")."</td></tr>");
        
        $id = 0;
        $no =1*$arr['row']*$base->kcfg['maxnum'];
        
        while(!$rs->EOF)
        {
            $no++;
            $tpl->assignDynamic('row',array(
                  'VNO'          => $no, 
                  'VID'          => $id++, 
                  'VCOAID'       => $rs->fields['coa_inv'],
                  'VCOST_CENTER' => $rs->fields['is_cost_center'],
                  'VCOA_COGS'    => $rs->fields['coa_cogs'],
                  'VKODE_BRG'    => $rs->fields['kode_brg'],
                  'VNAMA_BRG'    => $rs->fields['nama_brg'],
                  'VSAT'         => $rs->fields['kode_satuan'],
                  'VSTOK'        => $this->format_money($base,$rs->fields['vol_total'],false,3,false)*1,
                  'VEXPIRED'     => $rs->fields['vol_expired'],
                  'VSISA'        => $this->format_money($base,$rs->fields['vol_sisa'],false,3,false)*1,
          'VMINSTOKT'    => $rs->fields['stok_min'],
          'VMAXSTOKT'    => $rs->fields['stok_max'],
          'VAKHSTOKT'    =>  $this->format_money($base,$rs->fields['vol_total_t'],false,3,false)*1,
            ));
            
            $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }
  } else {
        $tpl->assign('PREVNEXT', '');
        $tpl->assign('row', "<tr><td colspan='10' align='center'>".$msg_error."</td></tr>");
      }

  if ($obat == 'f') {
        $checked1 = "checked";
        $checked = '';
      }
      else
      {
        $checked = "checked";
        $checked1 = '';
      }

          $tpl->assign(array(
      'checked'=>$checked,
      'checked1'=>$checked1,
       ));
        $this->tpl = $tpl;
  }/*}}}*/

  function sub_popup_select_barang_rev($base) /*{{{*/
  {
        // if ($this->S['userdata']->pid == 1) $base->db->debug = true;

        $tpl = $base->_get_tpl('popup_select_barang_rev.html');
        $tpl->defineDynamicBlock('row');
        $kode_gk        = $this->get_var('kode_gk');
        $nama_gudang    = $this->get_var('nama_gudang');
        $kode_gk_tujuan = $this->get_var('kode_gk_tujuan');
        $key            = $this->get_var('key');
        $from           = $this->get_var('from');
        $is_cost        = $this->get_var('is_cost');
        $obat           = $this->get_var('obat');
        $isload         = $this->get_var('isload','0');
        $type_tr        = $this->get_var('type_tr','1');
        $kat            = $this->get_var('kat');
        $mat_group    = $this->get_var('mat_group');

        $sql_katbarang = "SELECT kel_brg,kel_brg FROM mst_kel_brg  ORDER BY kel_brg";
        $rs_barang = $base->dbquery($sql_katbarang);
        $comb_kat=$rs_barang->getMenu2('kat',$kat,true,0,true,'class="textbox" id="kat"');
    
        $sql_material= "SELECT bentuk, kode_bentuk FROM mst_bentuk ORDER BY bentuk";
        $rs_material_group=$base->dbQuery($sql_material); 
        $comb_material_group=$rs_material_group->getMenu2('mat_group',$mat_group,true,0,true,'class="textbox" id="mat_group"');
        
        $tpl->assign(array(
              'TITLE'        => $base->getLang('Stok Gudang').' '.$nama_gudang,
              'Cari'         => $base->getLang('Cari'),
              'Tutup'        => $base->getLang('Tutup'),
              'Kode Item'    => $base->getLang('Kode Item'),
              'Nama Item'    => $base->getLang('Nama Item'),
              'Satuan'       => $base->getLang('Satuan'),
              'Stok'         => $base->getLang('Stok'),
              'Expired'      => $base->getLang('Expired'),
              'Sisa Stok'    => $base->getLang('Sisa Stok'),
              'Action'       => $base->getLang('Action'),
              'Pilih'        => $base->getLang('Pilih'),
              'VKODE_GK'     => $kode_gk,
              'VNAMA_GUDANG' => $nama_gudang,
              'VKODE_GK_TUJU'=> $kode_gk_tujuan,
              'VKEY'         => $key,
              'VFROM'        => $from,
              'VSEL1'        => ($type_tr=='1')?'selected="selected"':'',
              'VSEL2'        => ($type_tr=='2')?'selected="selected"':'',
              'VIS_COST'     => $is_cost, //add icep
              'CKATBARANG'    => $comb_kat,
              'COMB_MATERIAL_GROUP'   => $comb_material_group,
        ));

  if($obat == 't')
        {
          $jenis_barang = 'f';
          $msg_error = "Tidak Ada Akses Untuk Barang Logistik";
        }
        elseif($obat == 'f')
        {
          $jenis_barang = 't';
          $msg_error = "Tidak Ada Akses Untuk Barang Obat / Alkes";
        }
       
  $cek_jenis_barang = $this->_get_akses_jenis_barang($base, $jenis_barang, 'pharmacy_depot');
      if (in_array($jenis_barang, $cek_jenis_barang) || $is_cost == 'yes') { 
        if($is_cost=='yes')
        {
            //$addSQL = " AND c.coa_cogs NOTNULL";
    if($type_tr=='1')
      $addSQL = " AND e.coa_ciu NOTNULL";
    else
        $addSQL = " AND a.coa_ciu NOTNULL";

      $filter_ciu = " AND e.is_fixed_asset <> 't' -- block untuk barang F/A";
      $filter_ciu2 = " AND dd.is_fixed_asset <> 't' -- block untuk barang F/A";
        }
    $checked='';
    $checked1='';
        if($key!='')
    $addSQL .= " AND ( LOWER(c.nama_brg) LIKE LOWER('%$key%') OR LOWER(c.kode_brg) LIKE LOWER('%$key%') OR CAST(c.mbid AS VARCHAR) LIKE ('%$key%') )";
           // $addSQL .= " AND ( LOWER(b.nama_brg) LIKE LOWER('%$key%') OR LOWER(b.kode_brg) LIKE LOWER('%$key%') OR CAST(b.mbid AS VARCHAR) LIKE ('%$key%') )";
      if ($obat=='f')
    {
      $addlog = " AND c.is_logistik=true";
        $checked1="checked";
        $checked='';
    }
    else
        {
          $addlog = " AND c.is_logistik=false";
      $checked="checked";
      $checked1='';
        }
    if($kat !=''){
          $addSQL .= " AND c.kel_brg='".$kat."'";
      }
    $addSQL .= ($mat_group!='') ? " AND c.kode_benbrg='$mat_group' ": '';
  if ($isload==1){$addSQL .=" AND 1=2 ";}
        
                if($type_tr=='1')
                {
                    $sql="SELECT 
                    a.kode_brg, c.nama_brg, c.kode_satuan, e.coa_inv, e.coa_cogs, e.is_cost_center
                    ,SUM(CASE WHEN (a.kode_gk={$kode_gk}) THEN (a.vol) ELSE 0 END) AS vol_total
                    ,SUM(CASE WHEN (a.kode_gk={$kode_gk_tujuan}) THEN (a.vol) ELSE 0 END) AS vol_total_t
                    ,SUM(CASE WHEN (a.kode_gk={$kode_gk}) AND date(a.reff_date) <= date(now()) THEN a.vol ELSE 0 END) AS vol_expired
                    ,SUM(CASE WHEN (a.kode_gk={$kode_gk}) AND date(a.reff_date) > date(now()) THEN  a.vol ELSE 0 END) AS vol_sisa
          ,COALESCE(f.stok_min,0) as stok_min,COALESCE(f.stok_max,0) as stok_max
                    FROM inventory_daily a 
                    JOIN mst_barang c ON a.kode_brg=c.kode_brg AND c.is_aktif = true
                    LEFT JOIN mst_golongan d ON c.kode_golbrg=d.kode_golongan 
                    INNER JOIN mst_kel_brg e ON  c.kel_brg=e.kel_brg AND a.coaid=e.coa_inv 
                    LEFT JOIN mst_setup_minimal f ON f.kode_gk={$kode_gk_tujuan} and a.kode_brg=f.kode_brg
                    WHERE 
                    a.kode_gk IN ({$kode_gk},{$kode_gk_tujuan}) {$addSQL} $addlog
      ".$filter_ciu."
            GROUP BY a.kode_brg, a.coaid,c.nama_brg,c.kode_satuan, e.coa_inv, e.coa_cogs, e.is_cost_center
          ,COALESCE(f.stok_min,0),COALESCE(f.stok_max,0)
                    ORDER BY c.nama_brg ";
                }
                else
                {
                    $sql="SELECT c.kode_brg,c.nama_brg,c.kode_satuan, a.coa_inv, a.coa_cogs, a.is_cost_center, a.vol_total_t, a.vol_total,
                                 a.vol_expired, a.vol_sisa, COALESCE(f.stok_min,0) as stok_min,COALESCE(f.stok_max,0) as stok_max
                          FROM mst_barang c
                                 INNER JOIN mst_golongan d ON (d.kode_golongan = c.kode_golbrg $addlog)
                                 LEFT JOIN
                                        (SELECT aa.kode_brg, dd.coa_inv, dd.coa_cogs, dd.is_cost_center,
                                                SUM(CASE WHEN (aa.kode_gk=$kode_gk) THEN (aa.vol) ELSE 0 END) AS vol_total,
                                                SUM(CASE WHEN (aa.kode_gk=$kode_gk) AND date(aa.reff_date) <= date(now()) THEN (aa.vol) ELSE 0 END) AS vol_expired,
                                                SUM(CASE WHEN (aa.kode_gk=$kode_gk) OR date(aa.reff_date) <= date(now()) THEN 0 ELSE (aa.vol) END) AS vol_total_t,
                                                SUM(CASE WHEN (aa.kode_gk=$kode_gk_tujuan) OR date(aa.reff_date) <= date(now()) THEN 0 ELSE (aa.vol) END) AS vol_sisa
                                         FROM inventory_daily aa
                                         INNER JOIN mst_barang cc ON(aa.kode_brg=cc.kode_brg)
                                         INNER JOIN mst_kel_brg dd ON(cc.kel_brg=dd.kel_brg AND aa.coaid=dd.coa_inv)
                                         WHERE aa.kode_gk in ({$kode_gk},{$kode_gk_tujuan}) AND aa.kode_brg NOTNULL AND
                                                   aa.kode_satuan NOTNULL AND aa.reff_date NOTNULL AND aa.vol NOTNULL
            ".$filter_ciu2."
                                         GROUP BY aa.kode_brg,dd.coa_inv, dd.coa_cogs, dd.is_cost_center
                                         ) a ON (a.kode_brg=c.kode_brg)
                                 LEFT JOIN mst_setup_minimal f ON(f.kode_gk=$kode_gk_tujuan AND a.kode_brg=f.kode_brg)
                          WHERE c.is_aktif = true AND a.vol_total_t<=stok_min AND (COALESCE(f.stok_max, 0) - a.vol_total_t) > 0 {$addSQL}
                          ORDER BY c.nama_brg";
                }
        
          
    if(!empty($this->P))  
            $arr=$this->P;
        else if(!empty($this->Q)) 
            $arr=$this->Q;
     
        $p = new TeraNavbar($base,'row');
        $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
        if ($this->get_var('xls') == 'yes' || $type_tr == 2)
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
           
        if($rs->recordCount() < 1)
            $tpl->assign('row',"<tr><td colspan='10'>".$base->getLang("Data tidak ditemukan")."</td></tr>");
        
        $id = 0;
        $no =1*$arr['row']*$base->kcfg['maxnum'];
        
        while(!$rs->EOF)
        {

            $rs_satuan = $base->dbGetone("SELECT get_satuan_custom('".$rs->fields['kode_brg']."') ");

            $kode_satuan = "<select name='kode_satuan[]' id='kode_satuan[]' class='textbox' onchange='cek_stok_kirim(this.value,".$id.",".($rs->fields['stok_max']-($rs->fields['vol_total_t'])).");'>";
            
            $all_satuan = explode(' ',trim($rs_satuan));
        
            foreach($all_satuan as $key=>$value)
            {
                $satuan = explode(':', $value);
                $kode_satuan .="<option value='".$value."'>".$satuan[0]."</option>";
            }
            $kode_satuan .= "</select>";
            //khusus CIU dibolehkan CIU barang exp, karena barang yg ditransaksikan tidak real time, bisa delay bulanan
            //bisa jd pada saat pemakaian real blm exp, tp pada saat ciu diaplikasi sudah exp jd dilolosin sj all gudang
            $sisa_stok = ($is_cost=='yes')?($rs->fields['vol_sisa'] + $rs->fields['vol_expired']):$rs->fields['vol_sisa'];
            $no++;
            $tpl->assignDynamic('row',array(
                  'VNO'          => $no, 
                  'VID'          => $id++, 
                  'VCOAID'       => $rs->fields['coa_inv'],
                  'VCOST_CENTER' => $rs->fields['is_cost_center'],
                  'VCOA_COGS'    => $rs->fields['coa_cogs'],
                  'VKODE_BRG'    => $rs->fields['kode_brg'],
                  'VNAMA_BRG'    => $rs->fields['nama_brg'],
                  'VSAT'         => $rs->fields['kode_satuan'],
                  'VCBSAT'       => $kode_satuan,
                  'VSTOK'        => $this->format_money($base,$rs->fields['vol_total'],false,3,false)*1,
                  'VEXPIRED'     => $rs->fields['vol_expired'],
                  'VSISA'        => $this->format_money($base,$sisa_stok,false,3,false)*1,
          'VMINSTOKT'    => $rs->fields['stok_min'],
          'VMAXSTOKT'    => $rs->fields['stok_max'],
          'VAKHSTOKT'    =>  $this->format_money($base,$rs->fields['vol_total_t'],false,3,false)*1,
          'VMUST_ORDER'  => ($type_tr==2) ? $rs->fields['stok_max']-($rs->fields['vol_total_t']) : 0,
            ));
            
            $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }
  } else {
        $tpl->assign('PREVNEXT', '');
        $tpl->assign('row', "<tr><td colspan='10' align='center'>".$msg_error."</td></tr>");
      }

  if ($obat == 'f') {
        $checked1 = "checked";
        $checked = '';
      }
      else
      {
        $checked = "checked";
        $checked1 = '';
      }

          $tpl->assign(array(
      'checked'=>$checked,
      'checked1'=>$checked1,
       ));
        $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_popup_select_barang_from_list_penerimaan_barang($base) /*{{{*/
  {
    echo  'debug';
  } /*}}}*/
    
    function sub_popup_select_barang_batch($base) /*{{{*/
  {
      $tpl = $base->_get_tpl('popup_select_barang_batch.html');
        $tpl->defineDynamicBlock('row');
        //$base->db->debug = true;
        $kode_gk        = $this->get_var('kode_gk');
        $nama_gudang    = $base->dbGetOne("SELECT otoritas_d FROM mst_otoritas_d WHERE kode_otoritas_d=".$kode_gk);
        $kode_gk_tujuan = $this->get_var('kode_gk_tujuan');
        $key            = $this->get_var('key');
        $kode_brg       = $this->get_var('kode_brg');
        $is_batch       = $this->get_var('is_batch');
        $list_id        = $this->get_var('list_id');
        $from           = $this->get_var('from');
        $obat        = $this->get_var('obat');
        //var_dump($kode_brg);
        $tpl->assign(array(
              'TITLE'        => $base->getLang('Stok Gudang').' '.$nama_gudang,
              'Cari'         => $base->getLang('Cari'),
              'Tutup'        => $base->getLang('Tutup'),
              'Kode Item'    => $base->getLang('Kode Item'),
              'Nama Item'    => $base->getLang('Nama Item'),
              'Satuan'       => $base->getLang('Satuan'),
              'Stok'         => $base->getLang('Stok'),
              'Expired'      => $base->getLang('Expired'),
              'Sisa Stok'    => $base->getLang('Sisa Stok'),
              'Action'       => $base->getLang('Action'),
              'Pilih'        => $base->getLang('Pilih'),
              'VKODE_GK'     => $kode_gk,
              'VKODE_GK_TUJU'=> $kode_gk_tujuan,
              'VKEY'         => $key,
              'VFROM'        => $from,
              'VIS_BATCH'    => $is_batch,
              'VLIST_ID'     => $list_id
             
        ));
        
        if($from=='cost_center')
        {
            $addSQL = " AND ee.coa_cogs NOTNULL";
        }
        if($kode_brg!='')
            $addSQL .= " AND TRIM(aa.kode_brg)=TRIM('$kode_brg')";
            
        if($key!='')
            $addSQL .= " AND LOWER(cc.nama_brg) LIKE LOWER('%$key%')";
      
       if ($obat=='f')
    {
      $addlog .= " AND d.is_log=true";
        $checked1="checked";
        $checked='';
    }
    else
        {
          $addlog .= " AND d.is_log=false";
      $checked="checked";
      $checked1='';
        }
        
        $sql = "SELECT
                    aa.kode_brg, cc.nama_brg, cc.kode_satuan, ee.coa_inv, ee.coa_cogs, ee.is_cost_center, COALESCE(aa.other_text,'') AS no_batch,
                    SUM(aa.vol*bb.isikecil) AS vol_total,
                    SUM(CASE WHEN date(aa.reff_date) <= date(now()) THEN (aa.vol*bb.isikecil) ELSE 0 END) AS vol_expired,
                    SUM(CASE WHEN date(aa.reff_date) <= date(now()) THEN 0 ELSE (aa.vol*bb.isikecil) END) AS vol_sisa 
                FROM gl_transdetail aa
                INNER JOIN barang_satuan bb ON (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan)
                INNER JOIN mst_barang cc ON (aa.kode_brg=cc.kode_brg)
                INNER JOIN mst_kel_brg ee ON (ee.kel_brg=cc.kel_brg AND ee.coa_inv=aa.coaid)
        INNER JOIN mst_golongan d ON cc.kode_golbrg=d.kode_golongan
                WHERE 1=1
          $addlog
                    AND aa.kode_gk={$kode_gk} {$addSQL}
                    AND aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL 
                    AND aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL
                    AND aa.gttid IS NOT NULL
                GROUP BY aa.kode_brg, cc.nama_brg, cc.kode_satuan, COALESCE(aa.other_text,''), ee.coa_inv, ee.coa_cogs, ee.is_cost_center
                ORDER BY cc.nama_brg";
    
        if(!empty($this->P))  
            $arr=$this->P;
        else if(!empty($this->Q)) 
            $arr=$this->Q;
     
        $p = new TeraNavbar($base,'row');
        $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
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
           
        if($rs->recordCount() < 1)
            $tpl->assign('row',"<tr><td colspan='6'>".$base->getLang("Data tidak ditemukan")."</td></tr>");
        
        $id = 0;
        $no =1*$arr['row']*$base->kcfg['maxnum'];
        
        while(!$rs->EOF)
        {
            $no++;
            $tpl->assignDynamic('row',array(
                  'VNO'          => $no, 
                  'VID'          => $id++, 
                  'VCOAID'       => $rs->fields['coa_inv'],
                  'VCOST_CENTER' => $rs->fields['is_cost_center'],
                  'VCOA_COGS'    => $rs->fields['coa_cogs'],
                  'VKODE_BRG'    => $rs->fields['kode_brg'],
                  'VNAMA_BRG'    => $rs->fields['nama_brg'],
                  'VSAT'         => $rs->fields['kode_satuan'],
                  'VNO_BATCH'    => $rs->fields['no_batch'],
                  'VSTOK'        => $rs->fields['vol_total'],
                  'VEXPIRED'     => $rs->fields['vol_expired'],
                  'VSISA'        => $rs->fields['vol_sisa']   
            ));
            
            $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }
          $tpl->assign(array(
      'checked'=>$checked,
      'checked1'=>$checked1,
       ));
        $this->tpl = $tpl;
  }/*}}}*/
    
  function sub_popup_select_barang($base) /*{{{*/
  {
     //$base->db->debug = true;
      $tpl = $base->_get_tpl('popup_select_barang.html');
      $tpl->defineDynamicBlock('row'); 
        
        $cari = $this->get_var("keyw");
        $kode_gk = $this->get_var("kode_gk");
        
        $tpl->assign('VKODEGK',$kode_gk);
                                      
        if ($cari != "")
        {
            $addsql = " AND (b.kode_brg||b.nama_brg) ILIKE '%{$cari}%'";
        }
        else
        {
            $addsql = " AND 1=1";
        } 
        
        if ($cari != "")
        {
        
            $sql_getstok = "SELECT a.*,b.nama_brg,b.kode_satuan,b.kel_brg,b.min_stok
                                FROM
                                (SELECT a.kode_brg,a.kode_gk,
                                --SUM(CASE WHEN DATE(a.trans_date) < '$tgl1' THEN (a.vol*get_isikecil(a.kode_brg,a.kode_satuan)) ELSE 0 END) AS awal,
                                --SUM(CASE WHEN (a.gttid <> 20 AND (a.trans_date) BETWEEN '$tgl1' AND '$tgl2' AND a.vol > 0) THEN (a.vol*get_isikecil(a.kode_brg,a.kode_satuan)) ELSE 0 END) AS masuk,
                                --SUM(CASE WHEN (a.gttid <> 20 AND (a.trans_date) BETWEEN '$tgl1' AND '$tgl2' AND a.vol < 0) THEN (a.vol*get_isikecil(a.kode_brg,a.kode_satuan)) ELSE 0 END) AS keluar,
                                --SUM(CASE WHEN (a.gttid = 20 AND (a.trans_date) BETWEEN '$tgl1' AND '$tgl2') THEN (a.vol*get_isikecil(a.kode_brg,a.kode_satuan)) ELSE 0 END) AS adj,
                                SUM(a.vol*get_isikecil(a.kode_brg,a.kode_satuan)) AS akhir
                            FROM gl_transdetail a
                            WHERE 
                                a.gttid IS NOT NULL AND a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL 
                                AND a.reff_date IS NOT NULL 
                                AND a.kode_satuan IS NOT NULL
                                 AND a.kode_gk='".$kode_gk."' 
                            GROUP BY a.kode_brg,a.kode_gk) a, mst_barang b
                            WHERE a.kode_brg=b.kode_brg ".$addsql."
                            ORDER BY b.nama_brg";
                                  
            //$rs_getstok = $base->dbquery($sql_getstok);
    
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
                                            "VSAT" => $rs->fields["kode_satuan"],
                                            "VSTOK" => $rs->fields["akhir"],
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
  
  function sub_movement_report_search($base) /*{{{*/
  {
    //$base->db->debug = true;
    $tpl = $base->_get_tpl('movement_report_search.html');
    $cari     = $this->get_var('search');
        $xls      = $this->get_var('xls');
    $tgl1     = trim($this->get_var('tgl1',date('d-m-Y')));
        $tgl2   = trim($this->get_var('tgl2',date('d-m-Y')));
    $brg      = trim($this->get_var('brg'));
        $brg2     = trim($this->get_var('brg2'));
    $item     = trim($this->get_var('item','notype'));
    $itemnya[$item] = 'checked';
    $kode_gk  = trim($this->get_var('kode_gk'));
        $kel_brg  = trim($this->get_var('kel_brg'));
    $coaid    = trim($this->get_var('coaid'));
    $transfer = $this->get_var('transfer','yes');
    //echo ("INI $transfer");
    
    $tpl->assign('POPUP','');
    if($xls=='yes'){
      $tpl->assign('POPUP',"<script language=\"javascript\">window.location.replace('print.php?mod=farmasi_transfer_obat_alkes_nh&cmd=movement_report_list&tgl1=".$tgl1."&tgl2=".$tgl2."&item=".$item."&brg=".$brg."&brg2=".$brg2."&kode_gk=".$kode_gk."&coaid=".$coaid."&kel_brg=".$kel_brg."&transfer=".$transfer."&xls=".$xls."&".MYSID."');</script>");
    }
    if($cari!=''){
      $tpl->assign('POPUP',"<script language=\"javascript\">popFullScreen('print.php?mod=farmasi_transfer_obat_alkes_nh&cmd=movement_report_list&tgl1=".$tgl1."&tgl2=".$tgl2."&item=".$item."&brg=".$brg."&brg2=".$brg2."&kode_gk=".$kode_gk."&coaid=".$coaid."&kel_brg=".$kel_brg."&transfer=".$transfer."&xls=".$xls."&".MYSID."');</script>");
    }
    
    //cbkel
    $sql_kel = "SELECT  a.kel_brg FROM mst_kel_brg a ORDER BY a.kel_brg";
        $rs_kel  = $base->dbquery($sql_kel);
        $cbkel   = $rs_kel->getMenu2('kel_brg',$kel_brg,true,false,0,"class='textbox' id='kel_brg'");
        //cbgk
    $sql_gk = "SELECT  a.otoritas_d , a.kode_otoritas_d
           FROM mst_otoritas_d a
           WHERE (a.kode_otoritas = 2) OR (a.kode_otoritas = 1)  
           ORDER BY a.otoritas_d";
        $rs_gk = $base->dbquery($sql_gk);
        $cbgk  = $rs_gk->getMenu2('kode_gk',$kode_gk,true,false,0,"class='textbox' id='kode_gk'");
        //cbcoa
    $sqlcoa = "SELECT coacode||'::'||coaname, coaid FROM gl_coa WHERE coacode LIKE '113%%%' and allow_post = 't'";
      $coa  = $base->dbquery($sqlcoa);
    $cbcoa  = $coa->getMenu2('coaid',$coaid,true,false,0,"class='textbox' id='coaid'");
    $tpl->assign(array(
      'TITLE'     => $base->getLang("Laporan Mutasi Barang"),
    'tanggal'   => $base->getLang("Tgl. Transaksi"),
    'tgl1'      => $tgl1,
    'tgl2'      => $tgl2,
    'Cari_dasar'  => $base->getLang("Cari Berdasarkan"),
    'Kode Item'   => $base->getLang("Kode Item"),
    'Item Type'   => $base->getLang("Tipe Item"),
    'brg'         => $brg,
    'brg2'        => $brg2,
    'notype'        => $itemnya['notype'],
    'type'        => $itemnya['type'],
    'COMBOKELBRG' => $cbkel,
    'Departement' => $base->getLang("Bagian"),
    'COMBOGK'   => $cbgk,
    'Coa Inv'   => $base->getLang("Coa Inventory"),
    'CBCOA'     => $cbcoa,
    'IRT'       => $base->getLang("Include Room Transfer"),
    'VTRANSFER'   => ($transfer=='yes')?"checked='checked'":"",
        ));
        $this->tpl = $tpl;
  }/*}}}*/

  // kalau edit movement report hati2.. baiknya konsultasi dulu
  function sub_movement_report_list ($base) /*{{{*/
  {
    if($_SESSION['userdata']->pid=='1') $base->db->debug = true;
    $xls      = $this->get_var('xls');
    
        $tgl1   = trim($this->get_var('tgl1',date('d-m-Y')));
    $tgl2     = trim($this->get_var('tgl2',date('d-m-Y')));
    
    $brg      = trim($this->get_var('brg'));
        $brg2     = trim($this->get_var('brg2'));
    $item     = trim($this->get_var('item','notype'));
    $kode_gk  = trim($this->get_var('kode_gk'));
        $kel_brg  = trim($this->get_var('kel_brg'));
    $coaid    = trim($this->get_var('coaid'));
    $transfer = $this->get_var('transfer','');
    if ($this->get_var('xls') == 'yes')
        {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=stok_movement_report.xls');
      $tpl = $base->_get_tpl('movement_report_list_excel.html');
        }else{
      $tpl = $base->_get_tpl('movement_report_list.html');
    }
    $arr = $this->Q;
    foreach($arr as $k => $v)
    {
      $vnya = $v;
      if($k=='xls') $vnya = 'yes';
      $link_excel .= "&".$k."=".$vnya;
    }
    $save_to_excel = 'print.php?'.$link_excel;
    $tpl->assign(array(
    'URL_excel' => $save_to_excel,
    ));
    $tpl->defineDynamicBlock('row');
    
    //declare variabel
    $tpl->assign(array(
    // 'MOVREP'   => $base->getLang('Movement Report'),
    'MOVREP'   => $base->getLang('Laporan Mutasi Stock'), // andri faj
    'TGL1'     => $tgl1,
    'TGL2'     => $tgl2,
    // 'MOVEDATE'   => $base->getLang('Movement date'),
    'MOVEDATE'   => $base->getLang('Tgl. Matusai'), // andri faj
    // 'REFNO'      => $base->getLang('Ref No'), 
    'REFNO'      => $base->getLang('No Reff.'), // andri faj
    // 'TRANSTYPE'  => $base->getLang('Transaction type'),
    'TRANSTYPE'  => $base->getLang('Tipe Transaksi'), // andri faj
    'BATCH'      => $base->getLang('Batch'),
    // 'EXPDATE'    => $base->getLang('Expiry date'),
    'EXPDATE'    => $base->getLang('Tgl. Kadaluarsa'), // andri faj
    // 'UOM'        => $base->getLang('UOM'),
    'UOM'        => $base->getLang('Satuan'), // andri faj
    // 'WACOST'     => $base->getLang('WA COST'),
    'WACOST'     => $base->getLang('Harga Rata - Rata'), // andri faj
    // 'FROM'       => $base->getLang('FROM'),
    'FROM'       => $base->getLang('Dari'), // andri faj
    // 'TO'         => $base->getlang('TO'),
    'TO'         => $base->getlang('To'), // andri faj
    // 'OUT'        => $base->getLang('OUT'),
    'OUT'        => $base->getLang('Jmlh. Keluar'), // andri faj
    // 'IN'         => $base->getLang('IN'),
    'IN'         => $base->getLang('Jmlh. Masuk'), // andri faj
    // 'AMOUNT'     => $base->getLang('AMOUNT'), 
    'AMOUNT'     => $base->getLang('Nominal'),// adnri faj
    'AMOUNT OUT' => $base->getLang('Nominal Keluar'),
    'AMOUNT IN'  => $base->getLang('Nominal Masuk'),
    // 'QTY'        => $base->getLang('QTY'),
    'QTY'        => $base->getLang('Jumlah'), // andri faj
    'FUNGSI'     => $base->getLang('Fungsi'),
    'Tutup'      => $base->getLang('Tutup'),
    'OTHER_REFNO'=> $base->getLang('No Reff. Other'),
    'SID'        => MYSID            
    ));
    
    
    $addsql = '';
    if ($brg != '')
    {
      $addsql .= " AND b.kode_brg='$brg'";      
      $nama_brg = $base->dbgetone("SELECT nama_brg FROM mst_barang WHERE kode_brg = '".$brg."'");
      
      $tpl->assign(array(
        'BARANG'    => $brg.' - '.$nama_brg,
      ));
    }
    else
      die('<script>alert("Harap Pilih Kode Barang."); window.close();</script>');
    
    
    if ($kel_brg != ""){
      $addsql .= " AND c.kel_brg='{$kel_brg}'";
    }

    
    if ($coaid != ""){
      $addsql .= " AND b.coaid='{$coaid}'";
    }
    
    if ($kode_gk != ""){
      $addsql .= " AND (b.kode_gk={$kode_gk})"; 
      //$addsql2 .=" AND (x.kode_gk={$kode_gk})";
    }
    
    if($transfer != 'yes'){
      $addsql .=" AND b.gttid<>52";
    }
    
    // pakai kondisi untuk buat saldo awal, yg lebih kecil dari awal periode mesti di group sebagai saldo awal
    
    $sql = "SELECT (CASE WHEN DATE(a.trans_date) < '".$tgl1."' THEN DATE('".$tgl1."') - interval '1 day' ELSE a.trans_date END) as mytrans_date,
            (CASE WHEN DATE(a.trans_date) < '".$tgl1."' THEN NULL ELSE b.reff_code END) as myreff_code,
            (CASE WHEN DATE(a.trans_date) < '".$tgl1."' THEN NULL ELSE b.other_reff_code END) as myother_reff_code,
            (CASE WHEN DATE(a.trans_date) < '".$tgl1."' THEN 'Saldo Awal' ELSE d.typename END) as mytypename, 
            (CASE WHEN DATE(a.trans_date) < '".$tgl1."' THEN NULL ELSE b.reff_date END) as myexp_date,
            (CASE WHEN DATE(a.trans_date) < '".$tgl1."' THEN NULL ELSE c.kode_satuan END) as mykode_satuan, 
            (CASE WHEN DATE(a.trans_date) < '".$tgl1."' THEN NULL ELSE b.kode_gk END) as mykode_gk, 
            
            (CASE WHEN DATE(a.trans_date) < '".$tgl1."' THEN NULL ELSE 
              (CASE WHEN b.gttid = 20 THEN f.otoritas_d 
                WHEN b.vol < 0 THEN f.otoritas_d 
                WHEN b.gttid = 52 THEN g.otoritas_d 
                WHEN b.gttid = 5 THEN 'SUPP : '||h.nama_supp 
                ELSE '' 
              END)
            END) as myfrom, 
            
            (CASE WHEN DATE(a.trans_date) < '".$tgl1."' THEN NULL ELSE 
              (CASE WHEN b.gttid = 20 THEN '' 
                  WHEN b.vol > 0 THEN f.otoritas_d 
                  WHEN b.gttid IN (52,59) THEN  g.otoritas_d 
                  WHEN b.gttid=10 THEN 'PS : '||b.other_reff_code
                  ELSE '' 
               END)
            END) as myto, 
            
            ROUND(SUM(b.vol * e.isikecil)) as vol, 
            SUM(b.debet - b.credit) as amount,
            --a.create_id as user 
            (CASE WHEN DATE(a.trans_date) < '".$tgl1."' THEN NULL ELSE b.create_id END) AS user
        FROM gl_trans a
           JOIN gl_transdetail b ON a.gltid = b.gltid
           JOIN mst_otoritas_d f ON b.kode_gk = f.kode_otoritas_d
           LEFT JOIN mst_otoritas_d g ON b.reff_kode_gk = g.kode_otoritas_d AND b.gttid IN (52,59)
           LEFT JOIN mst_supplier h ON b.gttid = 5 AND b.coid = h.coid
           JOIN barang_satuan e ON b.kode_brg = e.kode_brg AND b.kode_satuan = e.kode_satuan
           JOIN mst_barang c ON b.kode_brg = c.kode_brg
           INNER JOIN mst_kel_brg i ON (i.kel_brg=c.kel_brg AND i.coa_inv=b.coaid)
           JOIN gl_transtype d ON COALESCE(b.gttid, a.gttid) = d.gttid
        WHERE DATE(a.trans_date) <= '".$tgl2."'
            AND b.kode_brg IS NOT NULL AND b.kode_gk IS NOT NULL AND b.kode_satuan IS NOT NULL 
            AND b.reff_date IS NOT NULL 
            ".$addsql."           
        GROUP BY mytrans_date, myreff_code, myother_reff_code, mytypename, myexp_date, mykode_satuan, myfrom, myto, mykode_gk, --a.create_id
            (CASE WHEN DATE(a.trans_date) < '".$tgl1."' THEN NULL ELSE b.create_id END)
        ORDER BY mytrans_date";
    
    $rs = $base->dbquery($sql);
    $tpl->assign('PREVNEXT',"");
    $d = new dateparse;
    
    $totvol = 0;
    $totamount = 0;
    $adadetail = false;
    
    // kalau row pertama adalah saldo awal
    if($rs->fields['mytypename']=='Saldo Awal')  
    {   
      $tpl->assign(array(
        'VVOLAWAL'    => $this->format_money($base, $rs->fields['vol']),
        'VSALDOAWAL'  => $this->format_money($base, $rs->fields['amount']),
      ));
      $totvol += $rs->fields['vol'];
      $totamount += $rs->fields['amount'];
      $rs->movenext();      
    }   
    else // kalau ngga ada saldo awal
    {
      $tpl->assign(array(
        'VVOLAWAL'    => $this->format_money($base, 0),
        'VSALDOAWAL'  => $this->format_money($base, 0),
      ));
    }
    
    // kalau row berikutnya kosong
    if($rs->EOF)
      $tpl->assign('row','');
    
    // kalau ada row berikutnya
    while(!$rs->EOF)
    {    
    
      $totvol += $rs->fields['vol'];
      $totamount += $rs->fields['amount'];
      
      if($rs->fields['mytypename']=='Inventory Return From Patient')
      {
          $gltid    = $base->dbgetone("SELECT gltid 
                                       FROM gl_transdetail 
                                       WHERE gttid=55 
                                       AND reff_code = '".$rs->fields['myreff_code']."'");

          $no_resep = $base->dbgetone("SELECT other_reff_code 
                                       FROM gl_transdetail 
                                       WHERE gltid = '".$gltid."' 
                                       AND other_reff_code is not null");

          $rs->fields['mytypename'] = "Inventory Return From Patient <b>( No. Resep : ".$no_resep." )</b>";
      }

      $is_excel = ($this->get_var('xls') == 'yes');
      $tpl->assignDynamic('row',array(
        'VMOVEDATE'   => $d->dbtstamp2string($rs->fields['mytrans_date']),
        'VREFNO'      => $rs->fields['myreff_code'],
        'VUSER'       => ($rs->fields['user']!='') ? $base->dbgetone("SELECT name_real FROM person WHERE pid = '".$rs->fields['user']."'") : '',
        'VTRANSTYPE'  => $rs->fields['mytypename'],
        'VEXPDATE'    => $d->dbtstamp2string($rs->fields['myexp_date']),
        
	'VUOM'        => $rs->fields['mykode_satuan'],
	'VWACOST'     => ($is_excel)
                        ? number_format($rs->fields['amount'] / $rs->fields['vol'], 0, '', '')
                        : $this->format_money($base, $rs->fields['amount'] / $rs->fields['vol']),
        
        'VFROM'       => $rs->fields['myfrom'],
        'VTO'         => $rs->fields['myto'],
        
        'VOUT'        => ($rs->fields['vol'] < 0) ? abs($rs->fields['vol']) : '',
    	'VAMOUNT_OUT' => ($rs->fields['vol'] < 0)
                        ? ($is_excel ? number_format(abs($rs->fields['amount']), 0, '', '')
                                     : $this->format_money($base, abs($rs->fields['amount'])))
                        : '',	
        
        'VIN'         => ($rs->fields['vol'] > 0) ? $rs->fields['vol'] : '',
	'VAMOUNT_IN'  => ($rs->fields['vol'] > 0)
                        ? ($is_excel ? number_format($rs->fields['amount'], 0, '', '')
                                     : $this->format_money($base, $rs->fields['amount']))
                        : '',
        
        'VQTY'        => $totvol,
	'VAMOUNT'     => $is_excel ? number_format($totamount, 0, '', '') : $this->format_money($base, $totamount),
        'VOTHER_REFNO'=> $rs->fields['myother_reff_code'],
      ));
      $tpl->parseConcatDynamic('row');
    
      $rs->movenext();      
    }
        
    $tpl->assign(array(
      'VVOLAKHIR'    => $totvol,
      'VSALDOAKHIR'  => $this->format_money($base, $totamount),
    ));
    
    $this->tpl = $tpl;
  } /*}}}*/

  function sub_monitoring_wacc_search($base) /*{{{*/
  {
    //$base->db->debug = true;
    $tpl = $base->_get_tpl('monitoring_wacc_search.html');
    $cari     = $this->get_var('search');
    $xls      = $this->get_var('xls');
    $tgl1     = trim($this->get_var('tgl1',date('d-m-Y')));
    $tgl2   = trim($this->get_var('tgl2',date('d-m-Y')));
    $brg      = trim($this->get_var('brg'));
    $brg2     = trim($this->get_var('brg2'));
    $item     = trim($this->get_var('item','notype'));
    $itemnya[$item] = 'checked';
    $transfer = $this->get_var('transfer','yes');
    //echo ("INI $transfer");
    
    $tpl->assign('POPUP','');
    if($xls=='yes'){
      $tpl->assign('POPUP',"<script language=\"javascript\">window.location.replace('print.php?mod=farmasi_transfer_obat_alkes_nh&cmd=monitoring_wacc_list&tgl1=".$tgl1."&tgl2=".$tgl2."&item=".$item."&brg=".$brg."&brg2=".$brg2."&kode_gk=".$kode_gk."&coaid=".$coaid."&kel_brg=".$kel_brg."&transfer=".$transfer."&xls=".$xls."&".MYSID."');</script>");
    }

    if($cari!=''){
      $tpl->assign('POPUP',"<script language=\"javascript\">popFullScreen('print.php?mod=farmasi_transfer_obat_alkes_nh&cmd=monitoring_wacc_list&tgl1=".$tgl1."&tgl2=".$tgl2."&item=".$item."&brg=".$brg."&brg2=".$brg2."&kode_gk=".$kode_gk."&coaid=".$coaid."&kel_brg=".$kel_brg."&transfer=".$transfer."&xls=".$xls."&".MYSID."');</script>");
    }


    $tpl->assign(array(
      'TITLE'     => $base->getLang("Laporan Monitoring WACC"),
      'tanggal'   => $base->getLang("Tgl. Transaksi"),
      'tgl1'      => $tgl1,
      'tgl2'      => $tgl2,
      'Cari_dasar'  => $base->getLang("Cari Berdasarkan"),
      'Kode Item'   => $base->getLang("Kode Item"),
      'Item Type'   => $base->getLang("Tipe Item"),
      'brg'         => $brg,
      'brg2'        => $brg2,
      'notype'        => $itemnya['notype'],
      'type'        => $itemnya['type'],
      'Departement' => $base->getLang("Bagian"),
      'IRT'       => $base->getLang("Include Room Transfer"),
      'VTRANSFER'   => ($transfer=='yes')?"checked='checked'":"",
    ));

    $this->tpl = $tpl;
  }/*}}}*/

  function sub_monitoring_wacc_list($base)
{
    // if ($_SESSION['userdata']->pid == '1') $base->db->debug = true;
    $xls      = $this->get_var('xls');

    $tgl1   = trim($this->get_var('tgl1', date('d-m-Y')));
    $tgl2     = trim($this->get_var('tgl2', date('d-m-Y')));

    $brg      = trim($this->get_var('brg'));
    $brg2     = trim($this->get_var('brg2'));
    $item     = trim($this->get_var('item', 'notype'));
    $kode_gk  = trim($this->get_var('kode_gk'));
    $kel_brg  = trim($this->get_var('kel_brg'));
    $coaid    = trim($this->get_var('coaid'));
    $transfer = $this->get_var('transfer', '');
    if ($this->get_var('xls') == 'yes') {
        header('content-type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename=monitoring_wacc.xls');
        $tpl = $base->_get_tpl('monitoring_wacc_list_excel.html');
    } else {
        $tpl = $base->_get_tpl('monitoring_wacc_list.html');
    }
    $arr = $this->Q;
    foreach ($arr as $k => $v) {
        $vnya = $v;
        if ($k == 'xls') $vnya = 'yes';
        $link_excel .= "&" . $k . "=" . $vnya;
    }
    $save_to_excel = 'print.php?' . $link_excel;
    $tpl->assign(array(
        'URL_excel' => $save_to_excel,
    ));
    $tpl->defineDynamicBlock('row');

    //declare variabel
    $tpl->assign(array(
        'MOVREP'   => $base->getLang('Laporan Monitoring WACC'),
        'TGL1'     => $tgl1,
        'TGL2'     => $tgl2,
        'MOVEDATE'   => $base->getLang('Tgl. Matusai'),
        'REFNO'      => $base->getLang('No Reff.'),
        'TRANSTYPE'  => $base->getLang('Tipe Transaksi'),
        'BATCH'      => $base->getLang('Batch'),
        'EXPDATE'    => $base->getLang('Tgl. Kadaluarsa'),
        'UOM'        => $base->getLang('Satuan'),
        'WACOST'     => $base->getLang('Harga Rata - Rata'),
        'FROM'       => $base->getLang('Dari'),
        'TO'         => $base->getlang('To'),
        'OUT'        => $base->getLang('Jmlh. Keluar'),
        'IN'         => $base->getLang('Jmlh. Masuk'),
        'AMOUNT'     => $base->getLang('Nominal'),
        'AMOUNT OUT' => $base->getLang('Nominal Keluar'),
        'AMOUNT IN'  => $base->getLang('Nominal Masuk'),
        'QTY'        => $base->getLang('Jumlah'),
        'FUNGSI'     => $base->getLang('Fungsi'),
        'Tutup'      => $base->getLang('Tutup'),
        'OTHER_REFNO' => $base->getLang('No Reff. Other'),
        'SID'        => MYSID
    ));


    $addsql = '';
    if ($brg != '') {
        $addsql .= " AND b.kode_brg='$brg'";
        $nama_brg = $base->dbgetone("SELECT nama_brg FROM mst_barang WHERE kode_brg = '" . $brg . "'");

        $tpl->assign(array(
            'BARANG'    => $brg . ' - ' . $nama_brg,
        ));
    } 

    if ($transfer != 'yes') {
        $addsql .= " AND b.gttid <> 52";
    }

    // pakai kondisi untuk buat saldo awal, yg lebih kecil dari awal periode mesti di group sebagai saldo awal
    $sql = "WITH ranked_trans AS (
        SELECT 
            (CASE WHEN DATE(a.trans_date) < '" . $tgl1 . "' 
                THEN DATE('" . $tgl1 . "') - interval '1 day' 
                ELSE a.trans_date END) as mytrans_date,

            (CASE WHEN DATE(a.trans_date) < '" . $tgl1 . "' THEN NULL ELSE b.reff_code END) as myreff_code,
            (CASE WHEN DATE(a.trans_date) < '" . $tgl1 . "' THEN NULL ELSE b.other_reff_code END) as myother_reff_code,
            (CASE WHEN DATE(a.trans_date) < '" . $tgl1 . "' THEN 'Saldo Awal' ELSE d.typename END) as mytypename, 
            (CASE WHEN DATE(a.trans_date) < '" . $tgl1 . "' THEN NULL ELSE b.reff_date END) as myexp_date,
            (CASE WHEN DATE(a.trans_date) < '" . $tgl1 . "' THEN NULL ELSE c.kode_satuan END) as mykode_satuan, 
            (CASE WHEN DATE(a.trans_date) < '" . $tgl1 . "' THEN NULL ELSE b.kode_gk END) as mykode_gk,

            b.kode_brg,

            (CASE WHEN DATE(a.trans_date) < '" . $tgl1 . "' THEN NULL ELSE 
                (CASE WHEN b.gttid = 20 THEN f.otoritas_d 
                    WHEN b.vol < 0 THEN f.otoritas_d 
                    WHEN b.gttid = 52 THEN g.otoritas_d 
                    WHEN b.gttid = 5 THEN 'SUPP : '||h.nama_supp 
                    ELSE '' END)
            END) as myfrom,

            (CASE WHEN DATE(a.trans_date) < '" . $tgl1 . "' THEN NULL ELSE 
                (CASE WHEN b.gttid = 20 THEN '' 
                    WHEN b.vol > 0 THEN f.otoritas_d 
                    WHEN b.gttid IN (52,59) THEN g.otoritas_d 
                    WHEN b.gttid = 10 THEN 'PS : '||b.other_reff_code
                    ELSE '' END)
            END) as myto,

            ROUND(SUM(b.vol * e.isikecil)) as vol,
            SUM(b.debet - b.credit) as amount,

            (CASE WHEN DATE(a.trans_date) < '" . $tgl1 . "' THEN NULL ELSE b.create_id END) AS user,

            a.trans_date,

            ROW_NUMBER() OVER (
                PARTITION BY b.kode_brg
                ORDER BY a.trans_date DESC, b.gltid DESC
            ) as rn

        FROM gl_trans a
            JOIN gl_transdetail b ON a.gltid = b.gltid
            JOIN mst_otoritas_d f ON b.kode_gk = f.kode_otoritas_d
            LEFT JOIN mst_otoritas_d g ON b.reff_kode_gk = g.kode_otoritas_d AND b.gttid IN (52,59)
            LEFT JOIN mst_supplier h ON b.gttid = 5 AND b.coid = h.coid
            JOIN barang_satuan e ON b.kode_brg = e.kode_brg AND b.kode_satuan = e.kode_satuan
            JOIN mst_barang c ON b.kode_brg = c.kode_brg
            INNER JOIN mst_kel_brg i ON (i.kel_brg = c.kel_brg AND i.coa_inv = b.coaid)
            JOIN gl_transtype d ON COALESCE(b.gttid, a.gttid) = d.gttid

        WHERE DATE(a.trans_date) <= '" . $tgl2 . "'
            AND b.kode_brg IS NOT NULL
            AND b.kode_gk IS NOT NULL
            AND b.kode_satuan IS NOT NULL
            AND b.reff_date IS NOT NULL
            " . $addsql . "   
        GROUP BY 
            mytrans_date, myreff_code, myother_reff_code, mytypename, myexp_date,
            mykode_satuan, myfrom, myto, mykode_gk,
            b.kode_brg,
            a.trans_date,
            (CASE WHEN DATE(a.trans_date) < '" . $tgl1 . "' THEN NULL ELSE b.create_id END),
            b.gltid
    )

    SELECT *
    FROM ranked_trans
    WHERE rn = 1
      and amount <> 0
    ORDER BY kode_brg ASC";

    $rs = $base->dbquery($sql);
    $tpl->assign('PREVNEXT', "");
    $d = new dateparse;

    $totvol = 0;
    $totamount = 0;
    $adadetail = false;

    // kalau row pertama adalah saldo awal
    if ($rs->fields['mytypename'] == 'Saldo Awal') {
        $tpl->assign(array(
            'VVOLAWAL'    => $this->format_money($base, $rs->fields['vol']),
            'VSALDOAWAL'  => $this->format_money($base, $rs->fields['amount']),
        ));
        $totvol += $rs->fields['vol'];
        $totamount += $rs->fields['amount'];
        $rs->movenext();
    } else // kalau ngga ada saldo awal
    {
        $tpl->assign(array(
            'VVOLAWAL'    => $this->format_money($base, 0),
            'VSALDOAWAL'  => $this->format_money($base, 0),
        ));
    }

    // kalau row berikutnya kosong
    if ($rs->EOF)
        $tpl->assign('row', '');

    // kalau ada row berikutnya
    while (!$rs->EOF) {
        if ($rs->fields['mytypename'] == 'Inventory Return From Patient') {
            $gltid    = $base->dbgetone("SELECT gltid 
                                       FROM gl_transdetail 
                                       WHERE gttid=55 
                                       AND reff_code = '" . $rs->fields['myreff_code'] . "'");

            $no_resep = $base->dbgetone("SELECT other_reff_code 
                                       FROM gl_transdetail 
                                       WHERE gltid = '" . $gltid . "' 
                                       AND other_reff_code is not null");

            $rs->fields['mytypename'] = "Inventory Return From Patient <b>( No. Resep : " . $no_resep . " )</b>";
        }

        $is_excel = ($this->get_var('xls') == 'yes');
        $tpl->assignDynamic('row', array(
            'VMOVEDATE'   => $d->dbtstamp2string($rs->fields['mytrans_date']),
            'VREFNO'      => $rs->fields['myreff_code'],
            'VUSER'       => ($rs->fields['user'] != '') ? $base->dbgetone("SELECT name_real FROM person WHERE pid = '" . $rs->fields['user'] . "'") : '',
            'VTRANSTYPE'  => $rs->fields['mytypename'],
            'VEXPDATE'    => $d->dbtstamp2string($rs->fields['myexp_date']),

            'VUOM'        => $rs->fields['mykode_satuan'],
            'VWACOST'     => ($is_excel)
                ? number_format(abs($rs->fields['amount']) / abs($rs->fields['vol']), 0, '', '')
                : $this->format_money($base, abs($rs->fields['amount']) / abs($rs->fields['vol'])),

            'VFROM'       => $rs->fields['myfrom'],
            'VTO'         => $rs->fields['myto'],

            'VOUT'        => ($rs->fields['vol'] < 0) ? abs($rs->fields['vol']) : '',
            'VAMOUNT_OUT' => ($rs->fields['vol'] < 0)
                ? ($is_excel ? number_format(abs($rs->fields['amount']), 0, '', '')
                    : $this->format_money($base, abs($rs->fields['amount'])))
                : '',

            'VIN'         => ($rs->fields['vol'] > 0) ? $rs->fields['vol'] : '',
            'VAMOUNT_IN'  => ($rs->fields['vol'] > 0)
                ? ($is_excel ? number_format($rs->fields['amount'], 0, '', '')
                    : $this->format_money($base, $rs->fields['amount']))
                : '',
            'VKODE_BRG'   => $rs->fields['kode_brg'],
            'VOTHER_REFNO' => $rs->fields['myother_reff_code'],
        ));
        $tpl->parseConcatDynamic('row');

        $rs->movenext();
    }

    $tpl->assign(array(
      'VVOLAKHIR'    => $totvol,
      'VSALDOAKHIR'  => $this->format_money($base, $totamount),
    ));

    $this->tpl = $tpl;
  }
  
  //movement report rasa Overview Ledger baru :: author erik
  function sub_movement_report_list_old($base) /*{{{*/
  {
#   if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
    $xls      = $this->get_var('xls');
    $tgl1     = trim($this->get_var('tgl1',date('d-m-Y')));
        $tgl2   = trim($this->get_var('tgl2',date('d-m-Y')));
    $brg      = trim($this->get_var('brg'));
        $brg2     = trim($this->get_var('brg2'));
    $item     = trim($this->get_var('item','notype'));
    $kode_gk  = trim($this->get_var('kode_gk'));
        $kel_brg  = trim($this->get_var('kel_brg'));
    $coaid    = trim($this->get_var('coaid'));
    $transfer = $this->get_var('transfer','');
    if ($this->get_var('xls') == 'yes')
        {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=stok_movement_report.xls');
      $tpl = $base->_get_tpl('movement_report_list_excel.html');
        }else{
      $tpl = $base->_get_tpl('movement_report_list.html');
    }
    $arr = $this->Q;
    foreach($arr as $k => $v)
    {
      $vnya = $v;
      if($k=='xls') $vnya = 'yes';
      $link_excel .= "&".$k."=".$vnya;
    }
    $save_to_excel = 'print.php?'.$link_excel;
    $tpl->assign(array(
    'URL_excel' => $save_to_excel,
    ));
    $tpl->defineDynamicBlock('row');
    
    //declare variabel
    $tpl->assign(array(
    'MOVREP'   => $base->getLang('Movement Report'),
    'TGL1'     => $tgl1,
    'TGL2'     => $tgl2,
    'MOVEDATE'   => $base->getLang('Movement date'),
    'REFNO'      => $base->getLang('Ref No'),
    'TRANSTYPE'  => $base->getLang('Transaction type'),
    'BATCH'      => $base->getLang('Batch'),
    'EXPDATE'    => $base->getLang('Expiry date'),
    'UOM'        => $base->getLang('UOM'),
    'WACOST'     => $base->getLang('WA COST'),
    'FROM'       => $base->getLang('FROM'),
    'TO'         => $base->getlang('TO'),
    'OUT'        => $base->getLang('OUT'),
    'IN'         => $base->getLang('IN'),
    'AMOUNT'     => $base->getLang('AMOUNT'),
    'AMOUNT OUT' => $base->getLang('AMOUNT OUT'),
    'AMOUNT IN'  => $base->getLang('AMOUNT IN'),
    'QTY'        => $base->getLang('QTY'),
    'FUNGSI'     => $base->getLang('Fungsi'),
    'Tutup'      => $base->getLang('Tutup'),
    'SID'        => MYSID            
    ));
    
    //declare validasi filter
    /*
    if ($tgl1 != '' && $tgl2 != ''){
      $addsql .= " AND DATE(a.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2')";
    }elseif ($tgl1 != ''){
      $addsql .= " AND DATE(a.trans_date) = DATE('$tgl1')";
    }
    
    if ($brg != '' && $brg2 != ''){
      $addsql .= " AND (TRIM(a.kode_brg)>=TRIM('$brg') AND TRIM(a.kode_brg)<=TRIM('$brg2'))";
    }elseif ($brg != '' && $brg==$brg2){
      $addsql .= " AND TRIM(a.kode_brg) = TRIM('$brg')";
    }
    */
    $addsql = '';
    if ($brg != '')
    {
      $addsql .= " AND a.kode_brg='$brg'";
    }
    
    if ($kel_brg != ""){
      $addsql .= " AND bb.kel_brg='{$kel_brg}'";
    }

    
    if ($coaid != ""){
      $addsql .= " AND a.coaid='{$coaid}'";
    }
    
    if ($kode_gk != ""){
      $addsql .= " AND (a.kode_gk={$kode_gk})"; 
      //$addsql2 .=" AND (x.kode_gk={$kode_gk})";
    }
    
    if($transfer != 'yes'){
      $addsql .=" AND a.gttid<>52";
    }
    
    /**LOLA
    $sql_getstok = "SELECT x.kode_brg,
              SUM(CASE WHEN DATE(x.trans_date) < DATE('$tgl1') THEN (x.vol*get_isikecil(x.kode_brg,x.kode_satuan)) ELSE 0 END) AS awal,
              SUM(CASE WHEN DATE(x.trans_date) < DATE('$tgl1') THEN (x.debet - x.credit) ELSE 0 END) AS amount_awal
            FROM gl_transdetail x
            INNER JOIN mst_barang br ON(x.kode_brg=br.kode_brg)
            INNER JOIN mst_kel_brg mkb ON(mkb.kel_brg=br.kel_brg AND mkb.coa_inv=x.coaid)
            WHERE 1=1 {$addsql2}
              AND x.gttid IS NOT NULL AND x.kode_brg IS NOT NULL 
              AND x.kode_gk IS NOT NULL AND x.vol IS NOT NULL 
              AND x.reff_date IS NOT NULL 
              AND x.kode_satuan IS NOT NULL                              
              --AND x.kode_gk=a.kode_gk 
            GROUP BY x.kode_brg";
            
    $sql = "(SELECT a.vol,a.debet,a.credit,a.trans_date,a.reff_date,a.reff_code,
          a.kode_brg,b.kode_satuan,e.typename,a.coid, a.gttid, a.kode_gk, a.reff_kode_gk,a.other_reff_code, pp.name_real,
          (a.vol *get_isikecil(a.kode_brg,a.kode_satuan)) AS volume,
          g.awal,g.amount_awal,
          (CASE WHEN (a.vol<0 OR a.gttid=20 OR a.gttid=10) THEN c.otoritas_d 
              WHEN (a.gttid=5) THEN f.nama_supp
              ELSE d.otoritas_d END) as from,
          (CASE WHEN a.vol<0 THEN d.otoritas_d 
              WHEN a.gttid=10 THEN a.other_reff_code
              ELSE c.otoritas_d END) as to,
          (CASE WHEN (a.gttid=5) OR (a.gttid=52)  THEN a.debet
              ELSE 0 END) AS amount_in,
          (CASE WHEN a.gttid<>5 THEN a.credit
              ELSE 0 END) AS amount_out,
          b.nama_brg,
          get_avg_value(a.kode_brg,b.kode_satuan) as cost
        FROM gl_transdetail a
        INNER JOIN mst_barang b ON(b.kode_brg=a.kode_brg) 
        INNER JOIN mst_kel_brg hh ON(hh.kel_brg=b.kel_brg AND hh.coa_inv=a.coaid)
          LEFT JOIN mst_otoritas_d c                
            ON (a.kode_gk = c.kode_otoritas_d)
          LEFT JOIN mst_otoritas_d d                
            ON a.reff_kode_gk = d.kode_otoritas_d
          LEFT JOIN mst_supplier f
            ON a.coid=f.coid
          LEFT JOIN ({$sql_getstok}) g
            ON (a.kode_brg=g.kode_brg)  
          LEFT JOIN person pp ON(pp.pid=a.create_id)
            ,gl_transtype e
        WHERE 
          a.gttid=e.gttid
          AND a.kode_brg IS NOT NULL  AND a.vol IS NOT NULL
          
          AND a.kode_gk IS NOT NULL
          --AND (a.reff_kode_gk IS NOT NULL OR a.other_reff_code IS NOT NULL) 
          AND a.gttid IS NOT NULL 
          AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL
          AND a.vol<>0
          {$addsql}
          
        ORDER BY b.nama_brg ASC, DATE(a.trans_date), a.gltid)
        UNION ALL
        (SELECT '1' as vol,'2' as debet,'2' as credit,
          DATE('$tgl1') as trans_date,DATE('$tgl1') as reff_date,
          '2' as reff_code,'jojo' AS kode_brg,'jojo' as kode_satuan,
          '2' as typename,'2' as coid, '2' AS gttid, -1 AS kode_gk, -1 AS reff_kode_gk,'' AS other_reff_code, '' AS name_real,  '2' as volume,'2' as awal,
          '2' as amount_awal,
          '2' as from,'2' as to,'2' as nama_brg, '0' AS amount_in, '0' AS amount_out,
          0 as cost )";
        **/

        $sql = "
        (
        SELECT a.vol,a.debet,a.credit,a.trans_date,a.reff_date,
        a.reff_code,a.kode_brg,a.kode_satuan,
        e.typename,a.coid, a.gttid, a.kode_gk, a.reff_kode_gk,a.other_reff_code, '' AS name_real,  a.volume,a.awal,
        a.amount_awal,

                  (CASE WHEN (a.vol<0 OR a.gttid=20 OR a.gttid=10) THEN c.otoritas_d 
                      WHEN (a.gttid=5) THEN f.nama_supp
                      ELSE d.otoritas_d END) as from,
                  (CASE WHEN a.vol<0 THEN d.otoritas_d 
                      WHEN a.gttid=10 THEN a.other_reff_code
                      ELSE c.otoritas_d END) as to
                  ,a.nama_brg,
                  (CASE WHEN (a.gttid=5) OR (a.gttid=52)  THEN a.debet
                      ELSE 0 END) AS amount_in,
                  (CASE WHEN a.gttid<>5 THEN a.credit
                      ELSE 0 END) AS amount_out
                  ,a.cost

        FROM
        (
        SELECT (CASE WHEN DATE(a.trans_date) < '$tgl1' THEN 0 ELSE a.gltdid END) AS mygrp
        ,MAX(a.debet) AS debet, MAX(a.credit) AS credit, MAX(a.kode_gk) AS kode_gk,MAX(a.reff_kode_gk) AS reff_kode_gk
        ,MAX(a.kode_brg) AS kode_brg, MAX(a.gttid) AS gttid, MAX(ABS((a.debet-a.credit)/(a.vol*y.isikecil))) AS cost
        ,MAX(a.trans_date) AS trans_date,MAX(a.reff_date) AS reff_date,MAX(a.reff_code) AS reff_code,MAX(bb.nama_brg) AS nama_brg
        ,MAX(a.coid) AS coid,MAX(a.other_reff_code) AS other_reff_code,MAX(bb.kode_satuan) AS kode_satuan
        ,MAX(CASE WHEN DATE(a.trans_date) < '$tgl1' THEN 0 ELSE a.vol*y.isikecil END) AS vol
        ,MAX(CASE WHEN DATE(a.trans_date) < '$tgl1' THEN 0 ELSE a.vol*y.isikecil END) AS volume
        ,SUM(CASE WHEN DATE(a.trans_date) < '$tgl1' THEN a.vol*y.isikecil ELSE 0 END) AS awal
        ,SUM(CASE WHEN DATE(a.trans_date) < '$tgl1' THEN a.debet-a.credit ELSE 0 END) AS amount_awal
        FROM gl_transdetail a
        JOIN barang_satuan y ON (a.kode_brg=y.kode_brg AND a.kode_satuan=y.kode_satuan)
        JOIN mst_barang bb ON (a.kode_brg=bb.kode_brg)
        JOIN (SELECT DISTINCT coa_inv FROM mst_kel_brg) b ON (a.coaid=b.coa_inv)
        WHERE
        a.kode_brg IS NOT NULL  AND a.vol IS NOT NULL AND a.vol <> 0
        AND a.kode_gk IS NOT NULL
        AND a.gttid IS NOT NULL 
        AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL
        {$addsql}
        AND DATE(a.trans_date) <= '$tgl2'
        GROUP BY (CASE WHEN DATE(a.trans_date) < '$tgl1' THEN 0 ELSE a.gltdid END)
        ) a
        LEFT JOIN mst_supplier f ON a.coid=f.coid
        LEFT JOIN mst_otoritas_d d ON a.reff_kode_gk = d.kode_otoritas_d
        LEFT JOIN mst_otoritas_d c ON (a.kode_gk = c.kode_otoritas_d)
        , gl_transtype e
        WHERE a.gttid=e.gttid
        ORDER BY a.mygrp
        )
       UNION ALL
        (SELECT '1' as vol,'2' as debet,'2' as credit,
          DATE('$tgl1') as trans_date,DATE('$tgl1') as reff_date,
          '2' as reff_code,'jojo' AS kode_brg,'jojo' as kode_satuan,
          '2' as typename,'2' as coid, '2' AS gttid, -1 AS kode_gk, -1 AS reff_kode_gk,'' AS other_reff_code, '' AS name_real,  '2' as volume,'2' as awal,
          '2' as amount_awal,
          '2' as from,'2' as to,'2' as nama_brg, '0' AS amount_in, '0' AS amount_out,
          0 as cost )
          ";

    //check
    if($brg == '' && $kel_brg == '') $sql = "SELECT false";
      //die("<pre>$sql</pre>");
    $rs = $base->dbquery($sql);
    $det=1;
    $tpl->assign('PREVNEXT',"");
    $d = new dateparse;
    $amount_in  = 0;
    $amount_out = 0;
    $totamon = 0;
    while(!$rs->EOF)
    {         
      $jojo = "";
      if ((trim($rs->fields["kode_brg"]) != $kode_brgs)){   
        if ($det!=1){
          $amount = round($amount,0);
          $jojo = "<tr align=\"center\"><td colspan=\"7\">&nbsp;</td>".
              "<td align=\"right\"><b>Jumlah</b></td>".
              "<td align='right'><b>".abs($jmlOUt)."</b></td>".
              //"<td align='right'><b>".$this->format_money($base, $amount_in)."</b></td>".
              "<td align='right' colspan='2'><b>".abs($jmlIn)."</b></td>".
              //"<td align='right'><b>".$this->format_money($base, $amount_out)."</b></td>".
              "<td align='right' colspan='2'><b>".$qty."</b></td>".
              "<td align='right'><b>".$this->format_money($base, $amount)."</b></td></tr>";
          $jmlOUt=0;$jmlIn=0;
          $tpl->assignDynamic("row",array(
                  'JUMLAH'=>$jojo));
          $totamon += $amount;
        }else{
          $tpl->assignDynamic("row",array(
                  'JUMLAH'=>""));
        }
        $jojo = $jojox = ""; 
        $qty = $rs->fields["awal"];
        $amount = $rs->fields["amount_awal"];
        $amount_in  += $rs->fields["amount_in"];
        $amount_out += $rs->fields["amount_out"];
        
        if (trim($rs->fields['kode_brg'])!="jojo"){
          $jojo = "<tr><td colspan=\"14\">&nbsp;</td></tr>";
          $jojo .= "<tr><td colspan=\"14\"><b>"; 
          $jojo .= $rs->fields['kode_brg']." :: ".$rs->fields["nama_brg"];
          $jojo .= "</b></td></tr>";
          
          $jojox = "<tr align=\"center\">".
              "<td colspan=\"12\" align=\"right\"><b>Jumlah Stok Awal =</b></td>".
              "<td align='right'><b>".$qty."</b></td>".
              "<td align='right'><b>".$this->format_money($base, $amount)."</b></td></tr>";
        }
        $tpl->assignDynamic('row',array(
        'JUDUL'=>$jojo,
        'JQTY'=>$jojox
        ));
      }else{  
        $tpl->assignDynamic('row',array(
        'JUDUL'=>"",
        'JUMLAH'=>"",
        'JQTY'=>""
        ));
      }
      
      if (trim($rs->fields['kode_brg'])!="jojo" && $kode_brgs!="jojo"){
        $cost = $rs->fields['cost'];//$base->dbGetOne("SELECT get_avg_value('".$rs->fields['kode_brg']."','".$rs->fields['kode_satuan']."')");
        $in = 0;$out = 0;
        if ($rs->fields['vol']<0){                        
          $out = $rs->fields['volume'];
          $amount -= $rs->fields['credit'];
          $qty += $out;
          $jmlOUt += $out;
          $cost = $rs->fields['credit']/abs($rs->fields['vol']);
        }else if ($rs->fields['vol']>0){
          $in = $rs->fields['volume'];
          $amount += $rs->fields['debet'];
          $qty += $in ;
          $jmlIn += $in;
          $cost = $rs->fields['debet']/abs($rs->fields['vol']);
        }
        $note = '';
        if($rs->fields['gttid']==10)
          $note = ' Pasien : '.strtoupper($rs->fields['other_reff_code']);
        elseif($rs->fields['gttid']==5)
          $note =$rs->fields['reff_code'].', User : '.$rs->fields['name_real'].', Supplier : '.$rs->fields['nama_supp'].', No PO : '.$rs->fields['other_reff_code'];
        elseif($rs->fields['gttid']==52){
          $note ='Asal : '.$rs->fields['from'].', Tujuan : '.$rs->fields['to'];
        }elseif(($rs->fields['gttid']==53) || (($rs->fields['gttid']==20)) || ($rs->fields['gttid']==60)){
          $note ='User : '.$rs->fields['name_real'];
        }   
        $tpl->assignDynamic('row',array(
        'VMOVEDATE'   => $d->dbtstamp2string($rs->fields['trans_date']),
        'VREFNO'      => $rs->fields['reff_code'],
        'VTRANSTYPE'  => $rs->fields['typename'].' '.$note,
        'VBATCH'      => "",
        'VEXPDATE'    => $d->dbtstamp2string($rs->fields['reff_date']),
        'VUOM'        => $rs->fields['kode_satuan'],
        'VWACOST'     => number_format($cost,0,',','.'),
        'VFROM'       => $rs->fields['from'],
        'VTO'         => $rs->fields['to'],
        'VOUT'        => abs($out),
        'VIN'         => abs($in),
        'VAMOUNT_IN'  => number_format($rs->fields['amount_in'],0,',','.'),
        'VAMOUNT_OUT' => number_format($rs->fields['amount_out'],0,',','.'),     
        'VQTY'        => $qty,
        'VAMOUNT'     => $this->format_money($base, $amount),
        ));
      }else{
        $tpl->assignDynamic('row', array(
        'VMOVEDATE'   => ($det==1)? $base->GetLang("Data Tidak Ditemukan") : "",
        'VREFNO'      => "",
        'VTRANSTYPE'  => "",
        'VBATCH'      => "",
        'VEXPDATE'    => "",
        'VUOM'        => "",
        'VWACOST'     => "",
        'VFROM'       => "",
        'VTO'         => "",
        'VOUT'        => "",
        'VIN'         => "",                   
        'VQTY'        => "",
        'VAMOUNT'     => "",
        'VAMOUNT_IN'  => "",
        'VAMOUNT_OUT' => ""
        ));
      }
      $kode_brgs = trim($rs->fields['kode_brg']);
      $det++;
      $tpl->parseConcatDynamic('row');
      $rs->movenext();
    }
    if($det==2){
      $tpl->assign('DS_TOTAMON','none');
    }
    //var_dump($totamon);
    $tpl->assign('VTOTAMON',$this->format_money($base, $totamon));
    $this->tpl = $tpl;
  } /*}}}*/
  
  function sub_movement_report($base) /*{{{*/
  {
        #$base->db->debug = true;
    $cari     = $this->get_var('search');
        $xls      = $this->get_var('xls');
        $tgl1     = trim($this->get_var('tgl1',date('d-m-Y')));
        $tgl2   = trim($this->get_var('tgl2',date('d-m-Y')));
        $pemesan  = trim($this->get_var('pemesan'));
        $brg      = trim($this->get_var('brg')); 
        $brg2     = trim($this->get_var('brg2'));        
        $kode_gk  = trim($this->get_var('kode_gk'));
        $kel_brg  = trim($this->get_var('kel_brg'));
        $item     = trim($this->get_var('item'));
        $dep      = trim($this->get_var('departement'));
        $transfer = $this->get_var('transfer');
    
     if ($this->get_var('xls') == 'print')
          {
        $tpl = $base->_get_tpl('print_movement_report.html');
        if ($kode_gk != "" && $dep=="depby")
        {
          $namag=$base->db->getOne("select otoritas_d from mst_otoritas_d where kode_otoritas_d=$kode_gk"); 
        }
        else if ($dep=="depall")
        {
          $namag="ALL";
        }
        
        if ($kel_brg!='')
        {$barang=$kel_brg;}
        else
        {
            if ($brg==$brg2)  
            {$barang=$base->db->getOne("select nama_brg from mst_barang where kode_brg='".$brg."'");}
            else
            {$barang=$brg.' - '.$brg2;}
        }
        $tpl->assign(array(
                       'GUDANG'     => $namag,
                       'NAMAOBAT'     => $barang,
                       'MOVEMENT'     => $base->getLang('MOVEMENT REPORT'),
             'VTGL'     => $tgl1.' - '.$tgl2,
                       'Tanggal'        => $base->getLang('tanggal'),
             'KOTA'       => $base->dbgetone("SELECT data FROM configs WHERE confname='city'"),
             'TANGGAL_LENGKAP'    => date('d F Y'),
                  'NAME'                => "..................................................",
                       
             ));
      }
      else
      {
            $tpl = $base->_get_tpl('movement_report.html');
          }
  
      $tpl->defineDynamicBlock('row');
    
        
        if ($this->get_var('xls') == 'yes')
        {
          $this->no_format_money = true;  
            
          $tpl->defineDynamicBlock(array('row','xlshide'));
          $tpl->Assign('xlshide','');
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename=stok_movement_report.xls');
    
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
       
        $title = "Movement Report";
        
        if ($item=="notype" || $item=="")
        {
            $tpl->assign("CHNOT", "checked");
            $tpl->assign("CHT", "");
        }
        else if ($item=="type")
        {
            $tpl->assign("CHT", "checked");
            $tpl->assign("CHNOT", "");
        }
        
        if ($dep=="depby" || $dep=="")
        {
            $tpl->assign("CHDEPBY", "checked");
            $tpl->assign("CHDEPALL", "");
        }
        else if ($dep=="depall")
        {
            $tpl->assign("CHDEPALL", "checked");
            $tpl->assign("CHDEPBY", "");
        }
        
        $tpl->assign(array(
                       'tgl1'       => $tgl1,
                       'tgl2'       => $tgl2,
                       'brg'        => $brg,
                       'brg2'       => $brg2,
                       'pemesan'    => $pemesan,
                       'tanggal'    => $base->getLang('tanggal'),
                       'barang'     => $base->getLang('kode item'),
                       'TITLE'      => $base->getLang($title),
                       'MOVEDATE'   => $base->getLang('Movement date'),
                       'REFNO'      => $base->getLang('Ref No'),
                       'TRANSTYPE'  => $base->getLang('Transaction type'),
                       'BATCH'      => $base->getLang('Batch'),
                       'EXPDATE'    => $base->getLang('Expiry date'),
                       'UOM'        => $base->getLang('UOM'),
                       'WACOST'     => $base->getLang('WA COST'),
                       'FROM'       => $base->getLang('FROM'),
                       'TO'         => $base->getlang('TO'),
                       'OUT'        => $base->getLang('OUT'),
                       'IN'         => $base->getLang('IN'),
                       'AMOUNT'     => $base->getLang('AMOUNT'),
                       'AMOUNT OUT' => $base->getLang('AMOUNT OUT'),
                       'AMOUNT IN'  => $base->getLang('AMOUNT IN'),
                       'QTY'        => $base->getLang('QTY'),
                       'FUNGSI'     => $base->getLang('Fungsi'),
                       'VTRANSFER'  => ($transfer=='yes')?"checked='checked'":"",                 
                       'SID'        => MYSID            
        ));
        
        $sql_gk = "SELECT  a.otoritas_d , a.kode_otoritas_d
                        FROM mst_otoritas_d a
                        WHERE (a.kode_otoritas = 2) OR (a.kode_otoritas = 1)  
                        ORDER BY a.otoritas_d";
        $rs_gk = $base->dbquery($sql_gk);
        
        $tpl->assign("COMBOGK",$rs_gk->getMenu2('kode_gk',$kode_gk,true,false,0,"class='textbox' id='kode_gk'") );
        
        $sql_kel = "SELECT  a.kel_brg
                        FROM mst_kel_brg a     
                        ORDER BY a.kel_brg";
        $rs_kel = $base->dbquery($sql_kel);
        
        $tpl->assign("COMBOKELBRG", $rs_kel->getMenu2('kel_brg',$kel_brg,true,false,0,"class='textbox' id='kel_brg'") );
       
        if ($cari == "Search" || $xls == 'yes' || $xls == 'print')
        {
            if ($tgl1 != '' && $tgl2 != '')
            {
              $addsql .= " AND DATE(a.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2')";
       
            }
            elseif ($tgl1 != '')
            {
              $addsql .= " AND DATE(a.trans_date) = DATE('$tgl1')";
       
            }
            
            if ($brg != '' && $brg2 != '')
            {
              $addsql .= " AND ((a.kode_brg)>=('$brg') AND (a.kode_brg)<=('$brg2'))";
        $addsql2 .=" AND ((x.kode_brg)>=('$brg') AND (x.kode_brg)<=('$brg2'))";
            }
            elseif ($brg != '' && $brg==$brg2)
            {
              $addsql .= " AND (a.kode_brg) = ('$brg')";
        $addsql2 .=" AND (x.kode_brg) = ('$brg')";
            }
            
            if ($kel_brg != "")
            {
                $addsql .= " AND b.kel_brg='{$kel_brg}'";
        $addsql2 .=" AND br.kel_brg='{$kel_brg}'";
            }
            
            if ($kode_gk != "" && $dep=="depby")
            {
                $addsql .= " AND (a.kode_gk={$kode_gk})"; 
                $addsql2 .=" AND (x.kode_gk={$kode_gk})";
                //$addsql .= " AND (a.kode_gk={$kode_gk} OR a.reff_kode_gk={$kode_gk})"; 
            }
            else if ($dep=="depall")
            {
                $addsql .= " AND 1=1";
            }
            else
            {
                $addsql .= " AND 1=2";
            }
            
            if($transfer!='yes')
            {
                $addsql .=" AND a.gttid<>52";
            }
           
            
            $sql_getstok = "SELECT x.kode_brg,
                              SUM(CASE WHEN DATE(x.trans_date) < DATE('$tgl1') THEN (x.vol*y.isikecil) ELSE 0 END) AS awal,
                              SUM(CASE WHEN DATE(x.trans_date) < DATE('$tgl1') THEN (x.debet - x.credit) ELSE 0 END) AS amount_awal
                            FROM gl_transdetail x
                INNER JOIN mst_barang br ON(x.kode_brg=br.kode_brg AND br.is_aktif=true)
              INNER JOIN barang_satuan y ON (x.kode_brg=y.kode_brg and x.kode_satuan=y.kode_satuan)
                            --INNER JOIN mst_kel_brg mkb ON(mkb.kel_brg=br.kel_brg AND mkb.coa_inv=x.coaid)
                            WHERE 1=1 {$addsql2}
                              AND x.gttid<>6
                AND x.gttid IS NOT NULL AND x.kode_brg IS NOT NULL 
                              AND x.kode_gk IS NOT NULL AND x.vol IS NOT NULL 
                              AND x.reff_date IS NOT NULL 
                              AND x.kode_satuan IS NOT NULL   
                              AND (SUBSTRING(x.log_data,1,7)<>'HD_ADM:' OR x.log_data ISNULL) --- hide Hack data akibat retur                           
                              --AND x.kode_gk=a.kode_gk 
                            GROUP BY x.kode_brg";
            
            $sql = "(SELECT a.vol,a.debet,a.credit,a.trans_date,a.reff_date,a.reff_code, a.other_text,
                        a.kode_brg,b.kode_satuan, bs.isikecil,e.typename,a.coid, a.gttid, a.kode_gk, a.reff_kode_gk,a.other_reff_code, pp.name_real,
                        (a.vol *get_isikecil(a.kode_brg,a.kode_satuan)) AS volume,
                        g.awal,g.amount_awal,
                        (CASE WHEN (a.vol<0 OR a.gttid=20 OR a.gttid=10) THEN c.otoritas_d 
                              WHEN (a.gttid=5) THEN f.nama_supp
                              ELSE d.otoritas_d END) as from,
                        (CASE WHEN a.vol<0 THEN d.otoritas_d 
                              WHEN a.gttid=10 THEN a.other_reff_code
                              ELSE c.otoritas_d END) as to,
                        (CASE WHEN (a.gttid=5) OR (a.gttid=52) OR (a.gttid=53) OR (a.gttid=20)  THEN a.debet
                              ELSE 0 END) AS amount_in,
                        (CASE WHEN a.gttid<>5 THEN a.credit
                              ELSE 0 END) AS amount_out,
                        b.nama_brg
                            
            FROM gl_transdetail a
      INNER JOIN mst_barang b ON(b.kode_brg=a.kode_brg AND b.is_aktif=true) 
                        --INNER JOIN mst_kel_brg hh ON(hh.kel_brg=b.kel_brg AND hh.coa_inv=a.coaid)
                        LEFT JOIN mst_otoritas_d c                
                    ON (a.kode_gk = c.kode_otoritas_d)
                        LEFT JOIN mst_otoritas_d d                
                    ON a.reff_kode_gk = d.kode_otoritas_d
                        LEFT JOIN mst_supplier f
                            ON a.coid=f.coid
                        LEFT JOIN ({$sql_getstok}) g
                            ON (a.kode_brg=g.kode_brg)  
      LEFT JOIN person pp ON(pp.pid=a.create_id)
            LEFT JOIN barang_satuan bs ON(bs.kode_brg=a.kode_brg AND a.kode_satuan=bs.kode_satuan)
                        , gl_transtype e
                    WHERE 
                        a.gttid=e.gttid
                        AND a.kode_brg IS NOT NULL  AND a.vol IS NOT NULL
                        AND a.gttid<>6
                        AND a.kode_gk IS NOT NULL
                        --AND (a.reff_kode_gk IS NOT NULL OR a.other_reff_code IS NOT NULL) 
                        AND a.gttid IS NOT NULL 
                        AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL
                        AND a.vol<>0
                        AND (SUBSTRING(a.log_data,1,7)<>'HD_ADM:' OR a.log_data ISNULL) --- hide Hack data akibat retur
                        {$addsql}
                        
                    ORDER BY b.nama_brg ASC, DATE(a.trans_date), a.gltid)
                    UNION ALL
            (SELECT '1' as vol,'2' as debet,'2' as credit,
                        DATE('$tgl1') as trans_date,DATE('$tgl1') as reff_date,
                        '2' as reff_code,'-' AS other_text, 'jojo' AS kode_brg,'jojo' as kode_satuan, '1' AS isikecil,
                        '2' as typename,'2' as coid, '2' AS gttid, -1 AS kode_gk, -1 AS reff_kode_gk,'' AS other_reff_code, '' AS name_real,  '2' as volume,'2' as awal,
                        '2' as amount_awal,
                        '2' as from,'2' as to,'2' as nama_brg, '0' AS amount_in, '0' AS amount_out)";
          # echo '<PRE>'.$sql.'<PRE>';
            $rs = $base->dbquery($sql);
            $det=1;
            $tpl->assign('PREVNEXT',"");
            $d = new dateparse;
            $amount_in  = 0;
            $amount_out = 0;
        while(!$rs->EOF)
        {         
                //print_r($rs->fields);
                $jojo = "";
                if ((trim($rs->fields["kode_brg"]) != $kode_brgs))
                {   
                    if ($det!=1)
                    {
                        $jojo = "<tr align=\"center\"><td colspan=\"8\">&nbsp;</td>".
                                "<td align=\"right\"><b>Jumlah</b></td>".
                                "<td align='right'><b>".abs($jmlOUt)."</b></td>".
                                //"<td align='right'><b>".$this->format_money($base, $amount_in)."</b></td>".
                                "<td align='right' colspan='2'><b>".abs($jmlIn)."</b></td>".
                                //"<td align='right'><b>".$this->format_money($base, $amount_out)."</b></td>".
                                "<td align='right' colspan='2'><b>".$qty."</b></td>".
                                "<td align='right'><b>".$this->format_money($base, $amount)."</b></td></tr>";
                                
                        $jmlOUt=0;$jmlIn=0;
                        $tpl->assignDynamic("row",array(
                                        'JUMLAH'=>$jojo));  
                    }
                    else
                    {
                        $tpl->assignDynamic("row",array(
                                        'JUMLAH'=>""));
                    }
                    
                    $jojo = $jojox = ""; 
                    $qty = $rs->fields["awal"];
                    $amount = $rs->fields["amount_awal"];
                    $amount_in  += $rs->fields["amount_in"];
                    $amount_out += $rs->fields["amount_out"];
                    
                    if (trim($rs->fields['kode_brg'])!="jojo")
                    {
                        $jojo = "<tr><td colspan=\"15\">&nbsp;</td></tr>";
                        $jojo .= "<tr><td colspan=\"15\"><b>"; 
                        $jojo .= $rs->fields['kode_brg']." :: ".$rs->fields["nama_brg"];
                        $jojo .= "</b></td></tr>";
                        
                        $jojox = "<tr align=\"center\">".
                                "<td colspan=\"13\" align=\"right\"><b>Jumlah Stok Awal =</b></td>".
                                "<td align='right'><b>".$qty."</b></td>".
                                "<td align='right'><b>".$this->format_money($base, $amount)."</b></td></tr>";
                    }
                    
                    $tpl->assignDynamic('row',array(
                        'JUDUL'=>$jojo,
                        'JQTY'=>$jojox
                    ));
                                        
                    //$qty = 0;
                }
                else
                {  
                    $tpl->assignDynamic('row',array(
                        'JUDUL'=>"",
                        'JUMLAH'=>"",
                        'JQTY'=>""
                      ));
                }
                
                if (trim($rs->fields['kode_brg'])!="jojo" && $kode_brgs!="jojo")
                {
                    //$cost = $base->dbGetOne("SELECT get_avg_value('".$rs->fields['kode_brg']."','".$rs->fields['kode_satuan']."')");
                    $in = 0;$out = 0;
                    if ($rs->fields['vol']<0)
                    {                        
                        $out = $rs->fields['volume'];
                        $amount -= $rs->fields['credit'];
                        $qty += $out;
                        $jmlOUt += $out;
                        $cost = $rs->fields['credit']/abs($rs->fields['vol'])/$rs->fields['isikecil'];
                    } 
                    else if ($rs->fields['vol']>0)
                    {
                        $in = $rs->fields['volume'];
                        $amount += $rs->fields['debet'];
                        $qty += $in ;
                        $jmlIn += $in;
                        $cost = $rs->fields['debet']/abs($rs->fields['vol'])/$rs->fields['isikecil'];
                    }
                 
                $note = '';
            if($rs->fields['gttid']==10)
              $note = ' Pasien : '.strtoupper($rs->fields['other_reff_code']);
            elseif($rs->fields['gttid']==5)
              $note =$rs->fields['reff_code'].', User : '.$rs->fields['name_real'].', Supplier : '.$rs->fields['nama_supp'].', No PO : '.$rs->fields['other_reff_code'];
            elseif($rs->fields['gttid']==52) 
                {
                    $note ='Asal : '.$rs->fields['from'].', Tujuan : '.$rs->fields['to'].', User : '.$rs->fields['name_real'].', Jam '.date('H:i:s',strtotime($rs->fields['trans_date']));
            }
                elseif(($rs->fields['gttid']==53) || (($rs->fields['gttid']==20)) || ($rs->fields['gttid']==60)) 
                {
                    $note ='User : '.$rs->fields['name_real'];
                }   
                        
                $tpl->assignDynamic('row',array(
                    'VMOVEDATE'   => $d->dbtstamp2string($rs->fields['trans_date']),
                    'VREFNO'      => $rs->fields['reff_code'],
                    'VTRANSTYPE'  => $rs->fields['typename'].' '.$note,
                    'VBATCH'      => "",
                    'VEXPDATE'    => $d->dbtstamp2string($rs->fields['reff_date']),
                    'VBATCH'      => $rs->fields['other_text'],
                    'VUOM'        => $rs->fields['kode_satuan'],
            'VWACOST'     => number_format($cost,0,',','.'),
                    'VFROM'       => $rs->fields['from'],
                    'VTO'         => $rs->fields['to'],
                    'VOUT'        => abs($out),
                    'VIN'         => abs($in),
                    'VAMOUNT_IN'  => number_format($rs->fields['amount_in'],0,',','.'),
                    'VAMOUNT_OUT' => number_format($rs->fields['amount_out'],0,',','.'),     
                    'VQTY'        => $qty,
                    'VAMOUNT'     => $this->format_money($base, $amount),
                  ));
                }
                else
                {
                    $tpl->assignDynamic('row', array(
                            'VMOVEDATE'   => "",
                            'VREFNO'      => "",
                            'VTRANSTYPE'  => "",
                            'VBATCH'      => "",
                            'VEXPDATE'    => "",
                            'VUOM'        => "",
                    'VWACOST'     => "",
                            'VFROM'       => "",
                            'VTO'         => "",
                            'VOUT'        => "",
                            'VIN'         => "",                   
                            'VQTY'        => "",
                            'VAMOUNT'     => "",
                            'VAMOUNT_IN'  => "",
                            'VAMOUNT_OUT' => ""
                        ));
                }
                
                $kode_brgs = trim($rs->fields['kode_brg']);
                $det++;
          $tpl->parseConcatDynamic('row');
                
          $rs->movenext();
        }
        
        }
        else
        {
            $tpl->assign('row','<tr><td colspan="14">&nbsp;</td></tr>');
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
        
        $this->tpl = $tpl;
       
    } /*}}}*/
  
  function sub_movement_reportOLD($base) /*{{{*/
  {
        //$base->db->debug = true;
    $cari     = $this->get_var('search');
        $xls      = $this->get_var('xls');
        $tgl1     = trim($this->get_var('tgl1',date('d-m-Y')));
        $tgl2   = trim($this->get_var('tgl2',date('d-m-Y')));
        $pemesan  = trim($this->get_var('pemesan'));
        $brg      = trim($this->get_var('brg')); 
        $brg2     = trim($this->get_var('brg2'));        
        $kode_gk  = trim($this->get_var('kode_gk'));
        $kel_brg  = trim($this->get_var('kel_brg'));
        $item     = trim($this->get_var('item'));
        $dep      = trim($this->get_var('departement'));
        $transfer = $this->get_var('transfer');
    
     if ($this->get_var('xls') == 'print')
          {
        $tpl = $base->_get_tpl('print_movement_report.html');
        if ($kode_gk != "" && $dep=="depby")
        {
          $namag=$base->db->getOne("select otoritas_d from mst_otoritas_d where kode_otoritas_d=$kode_gk"); 
        }
        else if ($dep=="depall")
        {
          $namag="ALL";
        }
        
        if ($kel_brg!='')
        {$barang=$kel_brg;}
        else
        {
            if ($brg==$brg2)  
            {$barang=$base->db->getOne("select nama_brg from mst_barang where kode_brg='".$brg."'");}
            else
            {$barang=$brg.' - '.$brg2;}
        }
        $tpl->assign(array(
                       'GUDANG'     => $namag,
                       'NAMAOBAT'     => $barang,
                       'MOVEMENT'     => $base->getLang('MOVEMENT REPORT'),
             'VTGL'     => $tgl1.' - '.$tgl2,
                       'Tanggal'        => $base->getLang('tanggal'),
             'KOTA'       => $base->dbgetone("SELECT data FROM configs WHERE confname='city'"),
             'TANGGAL_LENGKAP'    => date('d F Y'),
                  'NAME'                => "..................................................",
                       
             ));
      }
      else
      {
            $tpl = $base->_get_tpl('movement_report.html');
          }
  
      $tpl->defineDynamicBlock('row');
    
        
        if ($this->get_var('xls') == 'yes')
        {
          $this->no_format_money = true;  
            
          $tpl->defineDynamicBlock(array('row','xlshide'));
          $tpl->Assign('xlshide','');
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename=stok_movement_report.xls');
    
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
       
        $title = "Movement Report";
        
        if ($item=="notype" || $item=="")
        {
            $tpl->assign("CHNOT", "checked");
            $tpl->assign("CHT", "");
        }
        else if ($item=="type")
        {
            $tpl->assign("CHT", "checked");
            $tpl->assign("CHNOT", "");
        }
        
        if ($dep=="depby" || $dep=="")
        {
            $tpl->assign("CHDEPBY", "checked");
            $tpl->assign("CHDEPALL", "");
        }
        else if ($dep=="depall")
        {
            $tpl->assign("CHDEPALL", "checked");
            $tpl->assign("CHDEPBY", "");
        }
        
        $tpl->assign(array(
                       'tgl1'       => $tgl1,
                       'tgl2'       => $tgl2,
                       'brg'        => $brg,
                       'brg2'       => $brg2,
                       'pemesan'    => $pemesan,
                       'tanggal'    => $base->getLang('tanggal'),
                       'barang'     => $base->getLang('kode item'),
                       'TITLE'      => $base->getLang($title),
                       'MOVEDATE'   => $base->getLang('Movement date'),
                       'REFNO'      => $base->getLang('Ref No'),
                       'TRANSTYPE'  => $base->getLang('Transaction type'),
                       'BATCH'      => $base->getLang('Batch'),
                       'EXPDATE'    => $base->getLang('Expiry date'),
                       'UOM'        => $base->getLang('UOM'),
                       'WACOST'     => $base->getLang('WA COST'),
                       'FROM'       => $base->getLang('FROM'),
                       'TO'         => $base->getlang('TO'),
                       'OUT'        => $base->getLang('OUT'),
                       'IN'         => $base->getLang('IN'),
                       'AMOUNT'     => $base->getLang('AMOUNT'),
                       'AMOUNT OUT' => $base->getLang('AMOUNT OUT'),
                       'AMOUNT IN'  => $base->getLang('AMOUNT IN'),
                       'QTY'        => $base->getLang('QTY'),
                       'FUNGSI'     => $base->getLang('Fungsi'),
                       'VTRANSFER'  => ($transfer=='yes')?"checked='checked'":"",                 
                       'SID'        => MYSID            
        ));
        
        $sql_gk = "SELECT  a.otoritas_d , a.kode_otoritas_d
                        FROM mst_otoritas_d a
                        WHERE (a.kode_otoritas = 2) OR (a.kode_otoritas = 1)  
                        ORDER BY a.otoritas_d";
        $rs_gk = $base->dbquery($sql_gk);
        
        $tpl->assign("COMBOGK",$rs_gk->getMenu2('kode_gk',$kode_gk,true,false,0,"class='textbox' id='kode_gk'") );
        
        $sql_kel = "SELECT  a.kel_brg
                        FROM mst_kel_brg a     
                        ORDER BY a.kel_brg";
        $rs_kel = $base->dbquery($sql_kel);
        
        $tpl->assign("COMBOKELBRG", $rs_kel->getMenu2('kel_brg',$kel_brg,true,false,0,"class='textbox' id='kel_brg'") );
       
        if ($cari == "Search" || $xls == 'yes' || $xls == 'print')
        {
            if ($tgl1 != '' && $tgl2 != '')
            {
              $addsql .= " AND DATE(a.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2')";
            }
            elseif ($tgl1 != '')
            {
              $addsql .= " AND DATE(a.trans_date) = DATE('$tgl1')";
            }
            
            if ($brg != '' && $brg2 != '')
            {
              $addsql .= " AND (TRIM(a.kode_brg)>=TRIM('$brg') AND TRIM(a.kode_brg)<=TRIM('$brg2'))";
            }
            elseif ($brg != '' && $brg==$brg2)
            {
              $addsql .= " AND TRIM(a.kode_brg) = TRIM('$brg')";
            }
            
            if ($kel_brg != "")
            {
                $addsql .= " AND b.kel_brg='{$kel_brg}'";
            }
            
            if ($kode_gk != "" && $dep=="depby")
            {
                $addsql .= " AND (a.kode_gk={$kode_gk})"; 
                $addsql2 .=" AND (x.kode_gk={$kode_gk})";
                //$addsql .= " AND (a.kode_gk={$kode_gk} OR a.reff_kode_gk={$kode_gk})"; 
            }
            else if ($dep=="depall")
            {
                $addsql .= " AND 1=1";
            }
            else
            {
                $addsql .= " AND 1=2";
            }
            
            if($transfer!='yes')
            {
                $addsql .=" AND a.gttid<>52";
            }
           
            
            $sql_getstok = "SELECT x.kode_brg,
                              SUM(CASE WHEN DATE(x.trans_date) < DATE('$tgl1') THEN (x.vol*get_isikecil(x.kode_brg,x.kode_satuan)) ELSE 0 END) AS awal,
                              SUM(CASE WHEN DATE(x.trans_date) < DATE('$tgl1') THEN (x.debet - x.credit) ELSE 0 END) AS amount_awal
                            FROM gl_transdetail x
          INNER JOIN mst_barang br ON(x.kode_brg=br.kode_brg)
                            INNER JOIN mst_kel_brg mkb ON(mkb.kel_brg=br.kel_brg AND mkb.coa_inv=x.coaid)
                            WHERE 1=1 {$addsql2}
                              AND x.gttid IS NOT NULL AND x.kode_brg IS NOT NULL 
                              AND x.kode_gk IS NOT NULL AND x.vol IS NOT NULL 
                              AND x.reff_date IS NOT NULL 
                              AND x.kode_satuan IS NOT NULL   
                              AND (SUBSTRING(x.log_data,1,7)<>'HD_ADM:' OR x.log_data ISNULL) --- hide Hack data akibat retur                           
                              --AND x.kode_gk=a.kode_gk 
                            GROUP BY x.kode_brg";
            
            $sql = "(SELECT a.vol,a.debet,a.credit,a.trans_date,a.reff_date,a.reff_code, a.other_text,
                        a.kode_brg,b.kode_satuan, bs.isikecil,e.typename,a.coid, a.gttid, a.kode_gk, a.reff_kode_gk,a.other_reff_code, pp.name_real,
                        (a.vol *get_isikecil(a.kode_brg,a.kode_satuan)) AS volume,
                        g.awal,g.amount_awal,
                        (CASE WHEN (a.vol<0 OR a.gttid=20 OR a.gttid=10) THEN c.otoritas_d 
                              WHEN (a.gttid=5) THEN f.nama_supp
                              ELSE d.otoritas_d END) as from,
                        (CASE WHEN a.vol<0 THEN d.otoritas_d 
                              WHEN a.gttid=10 THEN a.other_reff_code
                              ELSE c.otoritas_d END) as to,
                        (CASE WHEN (a.gttid=5) OR (a.gttid=52) OR (a.gttid=53) OR (a.gttid=20)  THEN a.debet
                              ELSE 0 END) AS amount_in,
                        (CASE WHEN a.gttid<>5 THEN a.credit
                              ELSE 0 END) AS amount_out,
                        b.nama_brg
                            
                    FROM gl_transdetail a
      INNER JOIN mst_barang b ON(b.kode_brg=a.kode_brg) 
                        INNER JOIN mst_kel_brg hh ON(hh.kel_brg=b.kel_brg AND hh.coa_inv=a.coaid)
                        LEFT JOIN mst_otoritas_d c                
                    ON (a.kode_gk = c.kode_otoritas_d)
                        LEFT JOIN mst_otoritas_d d                
                    ON a.reff_kode_gk = d.kode_otoritas_d
                        LEFT JOIN mst_supplier f
                            ON a.coid=f.coid
                        LEFT JOIN ({$sql_getstok}) g
                            ON (a.kode_brg=g.kode_brg)  
      LEFT JOIN person pp ON(pp.pid=a.create_id)
            LEFT JOIN barang_satuan bs ON(bs.kode_brg=a.kode_brg AND a.kode_satuan=bs.kode_satuan)
                        , gl_transtype e
                    WHERE 
                        a.gttid=e.gttid
                        AND a.kode_brg IS NOT NULL  AND a.vol IS NOT NULL
                      
                        AND a.kode_gk IS NOT NULL
                        --AND (a.reff_kode_gk IS NOT NULL OR a.other_reff_code IS NOT NULL) 
                        AND a.gttid IS NOT NULL 
                        AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL
                        AND a.vol<>0
                        AND (SUBSTRING(a.log_data,1,7)<>'HD_ADM:' OR a.log_data ISNULL) --- hide Hack data akibat retur
                        {$addsql}
                        
                    ORDER BY b.nama_brg ASC, DATE(a.trans_date), a.gltid)
                    UNION ALL
            (SELECT '1' as vol,'2' as debet,'2' as credit,
                        DATE('$tgl1') as trans_date,DATE('$tgl1') as reff_date,
                        '2' as reff_code,'-' AS other_text, 'jojo' AS kode_brg,'jojo' as kode_satuan, '1' AS isikecil,
                        '2' as typename,'2' as coid, '2' AS gttid, -1 AS kode_gk, -1 AS reff_kode_gk,'' AS other_reff_code, '' AS name_real,  '2' as volume,'2' as awal,
                        '2' as amount_awal,
                        '2' as from,'2' as to,'2' as nama_brg, '0' AS amount_in, '0' AS amount_out)";
          # echo '<PRE>'.$sql.'<PRE>';
            $rs = $base->dbquery($sql);
            $det=1;
            $tpl->assign('PREVNEXT',"");
            $d = new dateparse;
            $amount_in  = 0;
            $amount_out = 0;
        while(!$rs->EOF)
        {         
                //print_r($rs->fields);
                $jojo = "";
                if ((trim($rs->fields["kode_brg"]) != $kode_brgs))
                {   
                    if ($det!=1)
                    {
                        $jojo = "<tr align=\"center\"><td colspan=\"8\">&nbsp;</td>".
                                "<td align=\"right\"><b>Jumlah</b></td>".
                                "<td align='right'><b>".abs($jmlOUt)."</b></td>".
                                //"<td align='right'><b>".$this->format_money($base, $amount_in)."</b></td>".
                                "<td align='right' colspan='2'><b>".abs($jmlIn)."</b></td>".
                                //"<td align='right'><b>".$this->format_money($base, $amount_out)."</b></td>".
                                "<td align='right' colspan='2'><b>".$qty."</b></td>".
                                "<td align='right'><b>".$this->format_money($base, $amount)."</b></td></tr>";
                                
                        $jmlOUt=0;$jmlIn=0;
                        $tpl->assignDynamic("row",array(
                                        'JUMLAH'=>$jojo));  
                    }
                    else
                    {
                        $tpl->assignDynamic("row",array(
                                        'JUMLAH'=>""));
                    }
                    
                    $jojo = $jojox = ""; 
                    $qty = $rs->fields["awal"];
                    $amount = $rs->fields["amount_awal"];
                    $amount_in  += $rs->fields["amount_in"];
                    $amount_out += $rs->fields["amount_out"];
                    
                    if (trim($rs->fields['kode_brg'])!="jojo")
                    {
                        $jojo = "<tr><td colspan=\"15\">&nbsp;</td></tr>";
                        $jojo .= "<tr><td colspan=\"15\"><b>"; 
                        $jojo .= $rs->fields['kode_brg']." :: ".$rs->fields["nama_brg"];
                        $jojo .= "</b></td></tr>";
                        
                        $jojox = "<tr align=\"center\">".
                                "<td colspan=\"13\" align=\"right\"><b>Jumlah Stok Awal =</b></td>".
                                "<td align='right'><b>".$qty."</b></td>".
                                "<td align='right'><b>".$this->format_money($base, $amount)."</b></td></tr>";
                    }
                    
                    $tpl->assignDynamic('row',array(
                        'JUDUL'=>$jojo,
                        'JQTY'=>$jojox
                    ));
                                        
                    //$qty = 0;
                }
                else
                {  
                    $tpl->assignDynamic('row',array(
                        'JUDUL'=>"",
                        'JUMLAH'=>"",
                        'JQTY'=>""
                      ));
                }
                
                if (trim($rs->fields['kode_brg'])!="jojo" && $kode_brgs!="jojo")
                {
                    $cost = $base->dbGetOne("SELECT get_avg_value('".$rs->fields['kode_brg']."','".$rs->fields['kode_satuan']."')");
                    $in = 0;$out = 0;
                    if ($rs->fields['vol']<0)
                    {                        
                        $out = $rs->fields['volume'];
                        $amount -= $rs->fields['credit'];
                        $qty += $out;
                        $jmlOUt += $out;
                        $cost = $rs->fields['credit']/abs($rs->fields['vol'])/$rs->fields['isikecil'];
                    } 
                    else if ($rs->fields['vol']>0)
                    {
                        $in = $rs->fields['volume'];
                        $amount += $rs->fields['debet'];
                        $qty += $in ;
                        $jmlIn += $in;
                        $cost = $rs->fields['debet']/abs($rs->fields['vol'])/$rs->fields['isikecil'];
                    }
                 
                $note = '';
            if($rs->fields['gttid']==10)
              $note = ' Pasien : '.strtoupper($rs->fields['other_reff_code']);
            elseif($rs->fields['gttid']==5)
              $note =$rs->fields['reff_code'].', User : '.$rs->fields['name_real'].', Supplier : '.$rs->fields['nama_supp'].', No PO : '.$rs->fields['other_reff_code'];
            elseif($rs->fields['gttid']==52) 
                {
                    $note ='Asal : '.$rs->fields['from'].', Tujuan : '.$rs->fields['to'].', User : '.$rs->fields['name_real'].', Jam '.date('H:i:s',strtotime($rs->fields['trans_date']));
            }
                elseif(($rs->fields['gttid']==53) || (($rs->fields['gttid']==20)) || ($rs->fields['gttid']==60)) 
                {
                    $note ='User : '.$rs->fields['name_real'];
                }   
                        
                $tpl->assignDynamic('row',array(
                    'VMOVEDATE'   => $d->dbtstamp2string($rs->fields['trans_date']),
                    'VREFNO'      => $rs->fields['reff_code'],
                    'VTRANSTYPE'  => $rs->fields['typename'].' '.$note,
                    'VBATCH'      => "",
                    'VEXPDATE'    => $d->dbtstamp2string($rs->fields['reff_date']),
                    'VBATCH'      => $rs->fields['other_text'],
                    'VUOM'        => $rs->fields['kode_satuan'],
            'VWACOST'     => number_format($cost,0,',','.'),
                    'VFROM'       => $rs->fields['from'],
                    'VTO'         => $rs->fields['to'],
                    'VOUT'        => abs($out),
                    'VIN'         => abs($in),
                    'VAMOUNT_IN'  => number_format($rs->fields['amount_in'],0,',','.'),
                    'VAMOUNT_OUT' => number_format($rs->fields['amount_out'],0,',','.'),     
                    'VQTY'        => $qty,
                    'VAMOUNT'     => $this->format_money($base, $amount),
                  ));
                }
                else
                {
                    $tpl->assignDynamic('row', array(
                            'VMOVEDATE'   => "",
                            'VREFNO'      => "",
                            'VTRANSTYPE'  => "",
                            'VBATCH'      => "",
                            'VEXPDATE'    => "",
                            'VUOM'        => "",
                    'VWACOST'     => "",
                            'VFROM'       => "",
                            'VTO'         => "",
                            'VOUT'        => "",
                            'VIN'         => "",                   
                            'VQTY'        => "",
                            'VAMOUNT'     => "",
                            'VAMOUNT_IN'  => "",
                            'VAMOUNT_OUT' => ""
                        ));
                }
                
                $kode_brgs = trim($rs->fields['kode_brg']);
                $det++;
          $tpl->parseConcatDynamic('row');
                
          $rs->movenext();
        }
        
        }
        else
        {
            $tpl->assign('row','<tr><td colspan="14">&nbsp;</td></tr>');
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
        
        $this->tpl = $tpl;
       
    } /*}}}*/
  
    function sub_popup_movement($base) /*{{{*/
  {
    
      $tpl = $base->_get_tpl('popup_movement.html');
      $tpl->defineDynamicBlock('row'); 
        //$base->db->debug = true;
        $cari = $this->get_var("keyw");
        $kode_gk = $this->get_var("kode_gk");
        $item = $this->get_var("item");
        $tampil =$this->get_var('tampil');
        //echo $item;
        $tpl->assign(array(
            "ITEM" => $item,
            'Search' => $base->getLang('Cari')
        ));
        
        if ($tampil != "")
        {
            
            $sql = "SELECT DISTINCT a.kode_brg,a.nama_brg
                    FROM mst_barang a
                    /*** lamaaaaaaaaaa
                    INNER JOIN gl_transdetail b ON(b.kode_brg=a.kode_brg AND b.kode_brg IS NOT NULL AND b.kode_gk IS NOT NULL 
                                                   AND b.vol IS NOT NULL AND b.reff_date IS NOT NULL AND b.kode_satuan IS NOT NULL)
                    ****/
                    WHERE LOWER(a.nama_brg||a.kode_brg) LIKE LOWER('%{$cari}%')
                    ORDER BY a.nama_brg";
        
            if(!empty($this->P))  $arr=$this->P;
        else if(!empty($this->Q)) $arr=$this->Q;
        foreach($arr as $k => $v){
                if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
          }  
        $link .= $add_link;
        global $QUERY_STRING;
        $QUERY_STRING = $link; 
        
        $p = new TeraNavbar($base,'row');
        $p->show_page_num=false;
          $maxnum = $base->kcfg['maxnum'];
            
            $rs = $p->Execute($sql,($maxnum),($maxnum));
            
            
        $l = "";
        $links = $p->getlinks("all", "on");
        for ($y = 0; $y < count($links); $y++)
        {
          $l .= $links[$y] . "&nbsp;&nbsp;";
        }
        $tpl->assign('PREVNEXT',$l);
        if($rs->EOF)
        {
          $tpl->assign('row','<tr><td colspan="3">'.$base->getLang('Data tidak ditemukan').'</td><tr>');
        } 
        $no=1*$arr['row']*$maxnum;
        $det=1;
            $d = new dateparse;
        while(!$rs->EOF)
        {           
            $tpl->assignDynamic('row',array(
                            "VKODE" => $rs->fields["kode_brg"],
                            "VNAMA" => $rs->fields["nama_brg"],
                ));  
                $tpl->parseConcatDynamic('row');
                $det++;
                $rs->MoveNext();
            }
        }
        else
        {
            $tpl->assign('row','<tr><td colspan="3">&nbsp;</td></tr>');
            $tpl->assign('PREVNEXT','');
        }
        
        $this->tpl = $tpl;
    } /*}}}*/

  function sub_konfirm_transfer($base) /*{{{*/
  {
    $tpl = $base->_get_tpl('konfirm_transfer_obat_alkes.html');
    $tpl->defineDynamicBlock('row');
    
    $aksi   = $this->get_var('act');
    $is_log = $this->get_var('is_log');
    $gltid  = $this->get_var('gltid');
    $from  = $this->get_var('from');
    $mod  = $this->get_var('mod');
    //if($this->S['userdata']->pid=='1')$base->db->debug = true;     
    $tpl->assign(array(
          'vmod'          => $mod,
          'ACT'          => $aksi,
            'TITLE'                => ($is_log=='t')?$base->getLang('Konfirmasi Transfer Logistik'):$base->getLang('Konfirmasi Transfer Obat/Alkes'),
      'Kode Penerimaan'    => $base->getLang('Kode Penerimaan'),
      'Tanggal Penerimaan'   => $base->getLang('Tanggal Kirim'),
      'Surat Jalan'      => $base->getLang('Kode Transfer'),
      'Petugas Penerima'     => $base->getLang('Petugas Penerima'),
      'Keterangan'       => $base->getLang('Keterangan'),
      'Terima'         => $base->getLang('Terima'),
      'Proses'         => $base->getLang('Proses'),
      'VPETUGAS'         => $this->S['userdata']->real_name,
      'Back'           => $base->getLang('Back'),
      'PRINT_BARCODE'      => $base->getLang('Print Barcode'),
      'Jumlah Terima'      => $base->getLang('Jumlah Kirim'),
      'Item barcode'       => $base->getLang('Item Barcode'),
      'selisih'        => $base->getLang('Selisih'),
      'Nomor PO'         => $base->getLang('Kode Pesanan'),
      'Nama Barang'   => $base->getLang('Nama Item'), 
      'Satuan'      => $base->getLang('Satuan'),
      'ID'        => $gltid,
      'VFROM'        => $from,
      't_konfirm' => $this->get_var('t_konfirm', ''),
    ));
        
    
       
            
            $sql = "SELECT  --a.gltdid,
              a.kode_brg,a.gltid,a.reff_kode_gk,
                            a.kode_satuan,a.reff_code,a.trans_date,
                            b.nama_brg,b.kel_brg, 
                            c.otoritas_d as penerima, 
                            d.otoritas_d as pengirim,
                            e.name_real as login_name, a.other_reff_code as kode_spbgk,
                            --abs(a.vol) as vol, (a.credit) AS nominal,f.description,b.mbid,a.coaid,a.subid                          
                            SUM(a.vol) as vol, SUM(a.debet) AS nominal,f.description,b.mbid,a.coaid,a.subid                          
                    FROM gl_transdetail a
                         LEFT JOIN mst_otoritas_d c ON a.subid = c.kode_otoritas_d
                         LEFT JOIN mst_otoritas_d d ON a.reff_kode_gk = d.kode_otoritas_d,
                         mst_barang b, person e, gl_trans f
                    WHERE  a.gttid=52 AND a.vol > 0 AND a.other_value=-1
                         AND a.kode_brg=b.kode_brg
                         AND a.modify_id=e.pid AND a.gltid = f.gltid 
             and a.gltid={$gltid}
                    GROUP BY --a.gltdid, 
                          a.kode_brg,a.gltid, a.kode_satuan,a.reff_code,a.trans_date,
                            b.nama_brg, pengirim, penerima,a.other_reff_code, login_name, a.reff_kode_gk,b.kel_brg,f.description,b.mbid,a.coaid,a.subid   
                    ORDER BY a.trans_date DESC, b.nama_brg";
          
          
          
       // echo '<PRE>'.$sql.'</PRE>';
      // print_r($this->S['userdata']);
            $rs = $base->dbQuery($sql);
            $reff=$base->dbGetOne(" select reff_code from gl_trans where gltid=".$gltid." and gttid=52");         
      $jml_terima_obat = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='jml_transfer_obat_barcode'");
              
            $tpl->assign(array(
                    'NO_FAKTUR'             => $reff,
                    'VGUDANG'       => $rs->fields['pengirim'],
          
          'VGUDANGP'        => $rs->fields['penerima'], 
                    'VPETUGAS'              => $this->S['userdata']->real_name,
          'VTGL_TERIMA'     => $rs->fields['trans_date'],
          'KET'         => $rs->fields['description'],
          'NO_PO'         => $rs->fields['kode_spbgk'],
              'JML_TERIMA_OBAT'   => $jml_terima_obat,
          'GDTUJUAN'        => $rs->fields['subid'],
                 
           ));
       
       
            $total = 0;
            $total_curr = 0;
      $i=1;
            while(!$rs->EOF)
            {   
         //echo $rs->fields['vol'].'<br>';      
               if($this->S['userdata']->pid=='1')
          {
            $p_file = $rs->fields['vol'];
            //echo ('volxx: '.$rs->fields['vol'].'<br>');
          }
                $tpl->assignDynamic('row',array(
                            'gltdid'    => $rs->fields['gltdid'],
                            'kode_brg'      => addslashes($rs->fields['kode_brg']),
                            'nama_brg'      => addslashes($rs->fields['nama_brg']),
                            'jum_terima'    => $rs->fields['vol']*1,
                            'satuan'        => addslashes($rs->fields['kode_satuan']),
              'mbid'      => $rs->fields['mbid'],
                            'VNO'     => $i++,
              'VKET'          => '',
              'VREADONLY'   =>(($rs->fields['vol']*1) > $jml_terima_obat)?'':'readonly="readonly"',
                    'COAID'         => $rs->fields['coaid'],
                ));
                $tpl->parseConcatDynamic('row');
        $rs->movenext();
            }
        
    
        
    $this->tpl = $tpl;
  } /*}}}*/

  function sub_insert_konfirm($base) /*{{{*/
  {
    //if($this->S['userdata']->pid=='1')$base->db->debug = true;
    $gltid_konfirm  = $this->get_var('gltid'); 
    $trans_date     = $this->get_var('tgl1');
    $kode_gk        = -3;//$this->get_var('kode_gk_asal');
    $kode_spbgk     = $this->get_var('kode_spbgk');
    $reff_kode_gk   = $this->get_var('kode_gk_tujuan');
    $ruang_asal     = $this->get_var('asal_kirim');
    $ruang_tujuan   = $this->get_var('tujuan_kirim');
    $keterangan     = $this->get_var('keterangan');
    $coaid          = $this->get_var('coaid');  
    $is_cost_center = $this->get_var('is_cost_center');
    $coacogs        = $this->get_var('coacogs');
    $kode_brg       = $this->get_var('kode_brg');
    $nama_brg       = $this->get_var('nama_brg');
    $kode_satuan    = $this->get_var('satuan_default');        
    $jum_kirim      = $this->get_var('jml_barcode');
    $t_konfirm      = $this->get_var('t_konfirm');

    //$jum_minta      = $this->get_var('jum_konversi'); //jum minta yang telah dikonversi
    $jum_minta      = $this->get_var('jml_terima'); //jum minta yang telah dikonversi
    $pid            = $this->S['userdata']->pid;
    $record         = array();

    //var_dump($kode_satuan);
    $from        = $this->get_var('from');
    
    $msg_error      = 'Proses transfer Gagal !';
    
    if($from=='depo')
    {
      $vmod = 'depo_transfer_obat_alkes';
      $vcmd = 'farmasi_list_transfer_obat_alkes';
    }
    elseif($from=='apotek')
    {
      $vmod = 'apotek_farmasi_transfer_obat_alkes';
      $vcmd = 'farmasi_list_transfer_obat_alkes';
    }
    elseif($from=='cost_center')
    {
      $vmod = 'farmasi_transfer_obat_alkes';
      $vcmd = 'farmasi_list_transfer_cost_center';
    }
    else
    {
      $vmod = 'farmasi_transfer_obat_alkes';
      $vcmd = 'farmasi_list_transfer_obat_alkes';
    }
        
    //var_dump($kode_brg, $jum_kirim);
    if((is_array($this->get_var('kode_brg'))) and (array_sum($jum_kirim) != 0 ))
    {
      $base->db->beginTrans();
      // $this->_lock_sql($base,$kode_gk);
      //$base->dbquery($this->lock_sql);
      # $this->_lock_sql($base,$kode_gk);
      $this->inventory_lock_system($base,$kode_gk,$kode_brg);

      //cek barang yg udah diverifikasi
      foreach($kode_brg as $id=>$value)
      {
        if ($jum_kirim[$id] != 0) {
          $iscek=$base->dbGetOne(" select '1' as code from gl_transdetail where gttid=52 and kode_gk=-3 and other_code='".$gltid_konfirm."' and kode_brg='".$kode_brg[$id]."' limit 1");
          if ($iscek=='1')
          {
            die('<script type="text/javascript">alert(\'Transfer Sudah Dikonfirmasi Sebelumnya !!!\');window.location.replace(\'?mod='.$vmod.'&cmd='.$vcmd.'&from='.$from.'&t_konfirm=t&'.MYSID.'\')</script>');
            $base->db->rollbackTrans();
          }
        }
      }
          
      //$kodetransfer=$base->dbGetOne(" select reff_code from gl_transdetail where gttid=52 and kode_gk=-3 and gltid='".$gltid_konfirm."' limit 1");  
    
      $record['gttid']       = 52;
      $record['description'] = $keterangan;
      $record['modify_id']   = $this->S['userdata']->pid;
      $record['create_id']   = $this->S['userdata']->pid;
      $record['trans_date']  = 'now()';//$trans_date.' '.date('H:i:s');
      $record['reff_name']   = $kode_spbgk;
      $record['gcid']        = 1;
      $record['is_posted']   = "false";
      $record['kode_gk']     = $kode_gk;                    
      $record['reff_code']     = $kode_gk;                    
      
      if($kode_spbgk!='')
      {
          $is_done = true;
      }
      
      $sql = "SELECT * FROM gl_trans WHERE 1=2";
      $rs  = $base->dbquery($sql);
      $sql = $base->db->getInsertSQL($rs,$record);
      $ok = $base->dbquery($sql);
            
      if($reff_kode_gk=='1')   //hard code gudang farmasi       
      {
          $addSQL      ="";
          $addORDER_BY =" ORDER BY aa.reff_date DESC";
      }    
      else
      {
          //$addSQL      = "AND to_char(aa.reff_date,'YYYY-MM-DD') > to_char(now(),'YYYY-MM-DD')";
          $addSQL      = " AND date(aa.reff_date) >= date(now())";
          $addORDER_BY =" ORDER BY stock_id";
      }    
            
      require_once($base->kcfg['basedir'] . 'templates/v5/modules/inventory/inventory_transaction/inventory_transaction.php');        
      $app = new inventory_transaction($base);
      $gltid = $base->dbGetOne("select currval('gl_trans_gltid_seq') as kode");
      //$gltid_barcode = $base->dbGetOne("select currval('gl_trans_barcode_gltid_seq') as kode");

      $data = array();
      $data['tipe'] = 'out_transfer'; //penting!!!
      $data['gttid'] = 52;
      $data['insert_cogs'] = false;
      $data['reff_code'] = $kode_spbgk;
      $data['gltid'] = $gltid;
      $data['check_pid'] = false;
      $data['items'] = array();
      
      foreach($kode_brg as $id=>$value)
      {
        if(!$ok) break;

        //yang stok item barcode dan item jmlh kirimnya sama aja yg di eksekusi
        if ($jum_kirim[$id] == $jum_minta[$id]) 
        {
          //cek stok real
          $rscc = $base->dbquery("SELECT SUM(aa.vol) AS stok, get_avg_value_new('{$kode_brg[$id]}', '{$kode_satuan[$id]}') as myavg
                                  FROM inventory_daily aa
                                  WHERE aa.kode_gk=".$kode_gk." AND aa.kode_brg='".$kode_brg[$id]."' ".$addSQL);
          $stok = $rscc->fields['stok'];
          $avg = $rscc->fields['myavg'];
          
          if((floatval($stok) < floatval($jum_kirim[$id])) || ($stok=='0') || ($stok==''))
          {
              $ok        = false;
              $msg_error = 'Stok item ['.$kode_brg[$id].'] tidak mencukupi. Stok tersedia = '.$stok.'. (Jika ada stok expired, hanya bisa di transfrer ke Gudang Utama)';
              break;
          }

          /*$list_data = array();
          unset($list_data);
                
          $sql_stok = "SELECT 
                         (CASE WHEN aa.vol<0 THEN aa.reff_id ELSE aa.gltdid END) AS stock_id, aa.kode_brg,
                         SUM(aa.vol*bb.isikecil) AS volume_sisa,  max(aa.debet) AS debet, max(aa.debet_curr) AS debet_curr,
                         max(aa.gcid) AS gcid, max(aa.curr_rate) AS curr_rate, aa.reff_date, coalesce(aa.other_text,'') AS no_batch
                     FROM gl_transdetail aa , barang_satuan bb
                     WHERE 
                         aa.kode_brg='".$kode_brg[$id]."' AND 
                         aa.kode_gk={$kode_gk} AND
                         aa.vol NOTNULL AND
                         aa.reff_date NOTNULL AND aa.kode_satuan NOTNULL AND 
                         aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan 
                         and aa.reff_code='".$kodetransfer."'
                         {$addSQL}
                     GROUP BY aa.kode_brg, (CASE WHEN aa.vol<0 THEN aa.reff_id ELSE aa.gltdid END), aa.reff_date, coalesce(aa.other_text,'')
                     HAVING SUM(aa.vol*bb.isikecil) > 0
                     {$addORDER_BY}";
          //print_r("<pre>$sql_stok</pre>");
          $rs_stok = $base->dbQuery($sql_stok);          

          $list_data["reff_id"]      = $rs_stok->fields["stock_id"];
          $list_data["reff_date"]    = $rs_stok->fields['reff_date'];
          $list_data["other_text"]   = $rs_stok->fields['no_batch'];
          $list_data["gcid"]         = $rs_stok->fields['gcid'];*/

          //gudang asal
          $myrec = array();
          $myrec['kode_brg']        = $kode_brg[$id];
          $myrec['nama_brg']        = $nama_brg[$id];
          $myrec['kode_gk']         = $kode_gk;
          $myrec['avg']             = $avg;
          $myrec['qty']             = -1 * $jum_kirim[$id];
          $myrec["kode_satuan"]     = $kode_satuan[$id];
          $myrec["detailnote"]      = "MOV BRG#".$kode_brg[$id]." ". $keterangan;
          $myrec["other_code"]      = $gltid_konfirm;
          $myrec["other_reff_code"] = $kode_spbgk;
          $myrec["reff_code"]       = $kode_spbgk;
          //echo $kode_gk . ' : kode_gk tujuan: '.$reff_kode_gk.'<br>';
          $myrec["reff_kode_gk"]    = $reff_kode_gk;
          $myrec["subid"]           = $base->dbGetOne("SELECT kode_gk FROM gl_transdetail WHERE gltid=$gltid_konfirm AND debet=0");
          $myrec["frompage"]        = 'transfer_confirm';
          $myrec['other_value']     = 0;
          $myrec['other_subtotal']  = 0;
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

          if($ok)
          {
            $ok=$base->dbquery(" update gl_transdetail set other_value=0 where gttid=52 and kode_brg='".$myrec["kode_brg"]."' and gltid=".$gltid_konfirm);
          }

        }  
        else if($jum_kirim[$id]!=0)
        { 
          //end if (jml_kirim = jml_minta)
          $addMsg = ($jum_kirim[$id] > $jum_minta[$id]) ? "lebih besar"  : "kurang" ;
          $msg_error = "Proses Konfirmasi Item ".$nama_brg[$id]." Gagal!";
          $msg_error = "$msg_error. Item Barcode $addMsg dari Jumlah Kirim";
          $base->db->rollBackTrans();
          die ("<script language='javascript'>
                window.alert('$msg_error');  
                location.replace('?mod=".$vmod."&cmd=konfirm_transfer&from=".$from."&gltid=$gltid_konfirm');
               </script>");
        } //end else if (jml_kirim = jml_minta)
      }                  
            
      if($base->db->debug){                
          $base->db->rollbackTrans();
          die("DEBUG");
      }
      
      if($ok)
      {
          $base->db->commitTrans();
          //$base->db->rollBackTrans();
          echo "<script language='javascript'>
                      window.alert('Tranfer barang berhasil'); 
                      if(window.confirm('Print Bukti Transfer Barang ?'))
                        window.open('print.php?mod=print_transfer&gltid=$gltid','Window1','menubar=no,,,toolbar=no'); 
                        location.replace('?mod=".$vmod."&cmd=".$vcmd."&from=".$from."&t_konfirm=t');
                </script>";
      }
      else
      {
          $base->db->rollBackTrans();
          echo "<script language='javascript'>
                      window.alert('".$msg_error."');  
                      location.replace('?mod=".$vmod."&cmd=konfirm_transfer&from=".$from."&gltid=$gltid_konfirm');
                </script>";
      }
            
    }
    else
    {
        echo "<script language='javascript'>
                    window.alert('Data-data belum diisi...');  
                    location.replace('?mod=".$vmod."&cmd=konfirm_transfer&from=".$from."&gltid=$gltid_konfirm');
              </script>";
    }
       
        
  }/*}}}*/

  function sub_cancel_konfirmasi($base)
  {
		// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
    $gltid = $this->get_var('gltid');
    $vmod = $this->get_var('mod');
    $from = $this->get_var('from');

    $data = $base->dbQuery("SELECT gltid, kode_brg, vol, kode_satuan, reff_date, kode_gk, trans_date
                            FROM gl_transdetail
                            WHERE other_code = '$gltid' AND kode_gk > 0");

    if ( $data->EOF ) {
      die("<script language='javascript'>
            window.alert('Data transaksi tidak ditemukan !');
            location.replace('?mod=".$vmod."&cmd=farmasi_list_transfer_obat_alkes');
          </script>");
    }

    $sql = "SELECT get_minus_date('{$data->fields['kode_brg']}','{$data->fields['kode_satuan']}',{$data->fields['kode_gk']},'{$data->fields['reff_date']}',{$data->fields['vol']},'{$data->fields['trans_date']}', DATE(NOW()))";
    $cek = $base->dbGetOne($sql);

    if ($cek != '')
    {
      die("<script language='javascript'>
            window.alert('Konfirmasi tidak bisa dicancel, karena barang sudah ditransaksikan !');
            location.replace('?mod=".$vmod."&cmd=farmasi_list_transfer_obat_alkes');
          </script>");
    }
    else
    {
      $base->db->beginTrans();

      $ok = $base->dbGetOne("SELECT reverse_journal_by_gltid('{$data->fields['gltid']}')");

      if ( $ok )
      {
        $ok = $base->dbQuery("UPDATE gl_transdetail SET other_value = -1 WHERE gltid = $gltid");
      }

      if ( $ok )
      {
        $ok = $base->dbGetOne("SELECT refresh_inventory_daily('{$data->fields['trans_date']}', 'NOW()')");
      }

      if ( $base->db->debug )
      {
        $base->db->rollbackTrans();
        die("DEBUG");
      }

      if ( !$ok ) {
        $base->db->rollbackTrans();
        die("<script language='javascript'>
            window.alert('Proses cancel konfirmasi GAGAL !');
            location.replace('?mod=".$vmod."&cmd=farmasi_list_transfer_obat_alkes');
          </script>");
      } else {
        $base->db->commitTrans();
        die("<script language='javascript'>
            window.alert('Cancel konfirmasi berhasil dilakukan !');
            location.replace('?mod=".$vmod."&cmd=farmasi_list_transfer_obat_alkes');
          </script>");
      }

    }
  }

	function sub_report_transfer_cost_center($base) /*{{{*/
	{
		// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
		$is_excel = $this->get_var('mode') == 'xls';
		$is_print = $this->get_var('mode') == 'prn';

		if ($is_excel)
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_transfer_cost_center.xls');
			$tpl = $base->_get_tpl('report_transfer_cost_center_prn.html');

			$filename   = $base->kcfg['basedir']."/images/style.css";
			$fd         = fopen ($filename, "r");
			$css        = fread ($fd, filesize ($filename));
			fclose ($fd);

			$tpl->assign('STYLE.CSS', $css);
			$this->no_format_money = true;

			$tpl->defineDynamicBlock(array('XLSHIDE', 'XLSHIDE_2'));
			$tpl->assign('XLSHIDE', '');
			$tpl->assign('XLSHIDE_2', '');
		} elseif ($is_print) {
			$tpl = $base->_get_tpl('report_transfer_cost_center_prn.html');
		} else {
			$tpl = $base->_get_tpl('report_transfer_cost_center.html');
		}
		$tgl1 = $this->get_var('tgl1', date('d-m-Y'));
		$tgl2 = $this->get_var('tgl2', date('d-m-Y'));
		$d = new dateparse;

		$this->info_rs($base, $tpl);

		$kode_gk_kirim = $this->get_var('kode_gk_kirim', 0);
		$kode_gk_terima = $this->get_var('kode_gk_terima', 0);
		$sql_gk = "(SELECT 'ALL' AS otoritas_d, '-1' AS kode_otoritas_d)
			UNION ALL
			(SELECT otoritas_d, kode_otoritas_d FROM mst_otoritas_d WHERE kode_otoritas_d NOT IN ('-3','-2') ORDER BY otoritas_d)";

		$rs_gk = $base->dbQuery($sql_gk);
		$cb_kirim = $rs_gk->getMenu2('kode_gk_kirim',$kode_gk_kirim,false,0,true,'class="textbox" id="kode_gk_kirim"');
		$rs_gk->moveFirst();
		$cb_terima = $rs_gk->getMenu2('kode_gk_terima',$kode_gk_terima,false,0,true,'class="textbox" id="kode_gk_terima"');

		$sql_katbarang = "SELECT kel_brg,kel_brg FROM mst_kel_brg  ORDER BY kel_brg";
		$rs_barang = $base->dbquery($sql_katbarang);
		$comb_kat = $rs_barang->getMenu2('kat',$kat,true,0,true,'class="textbox" id="kat"'); 

		$sql_material = "SELECT bentuk, kode_bentuk FROM mst_bentuk ORDER BY bentuk";
		$rs_material_group = $base->dbQuery($sql_material); 
		$comb_material_group = $rs_material_group->getMenu2('mat_group',$mat_group,true,0,true,'class="textbox" id="mat_group"');

		$tpl->assign(array(
			'TITLE' 					=> $base->getLang('Laporan Pemakaian Barang Ruangan'),
			'tgl1'            => $tgl1,
			'tgl2'            => $tgl2,
			'CB_PENERIMA'     => $cb_terima,
			'CB_PENGIRIM'     => $cb_kirim,
			'brg'             => $this->get_var("brg"),
			'pemesan'         => $this->get_var("pemesan"),
      'CKATBARANG'      => $comb_kat,
      'COMB_MATERIAL_GROUP'   => $comb_material_group,
			'VMOD'            => $this->get_var('mod'),
		));

		$brg = $this->get_var('brg', '', 'txt');
		if($brg!='') {
			$addsql = " AND UPPER(b.nama_brg) LIKE UPPER('%$brg%')";
		}
		if($from=='apotek') {
			$addsql .= " AND a.kode_gk IN(SELECT kode_otoritas_d AS kode_gk FROM mst_otoritas_d WHERE is_apotek='1')";
		}

		if($kode_gk_kirim!='-1') {
			$addsql .= " AND a.kode_gk=$kode_gk_kirim"; 
		}

		if($kode_gk_terima!='-1') {
			$addsql .= " AND a.reff_kode_gk=$kode_gk_terima";
		}

    if ($mat_group!='') {
			$addsql .= " AND b.kode_benbrg='$mat_group'";
		}

		$sql = "SELECT a.kode_brg,a.gltid, a.kode_gk, a.reff_kode_gk,
				a.kode_satuan,a.reff_code,a.trans_date,
				b.nama_brg, 
				c.otoritas_d as pengirim, 
				d.otoritas_d as penerima,
				e.login_name, a.other_reff_code as kode_spbgk,
				SUM(a.vol) as vol, SUM(a.credit) AS nominal,a.other_code
			FROM gl_transdetail a
			LEFT JOIN mst_otoritas_d c ON a.kode_gk = c.kode_otoritas_d
			LEFT JOIN mst_otoritas_d d ON a.reff_kode_gk = d.kode_otoritas_d,
			mst_barang b, web_users e, gl_trans f
			WHERE a.vol<0
				AND a.gttid=59
				AND a.kode_brg=b.kode_brg
				AND a.modify_id=e.pid AND a.gltid = f.gltid 
				AND DATE(a.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND COALESCE(a.other_code,'') <> '2'  
			{$addsql}
			GROUP BY a.kode_brg,a.gltid, a.kode_satuan,a.reff_code,a.trans_date, a.kode_gk,a.other_code,
				b.nama_brg, pengirim, penerima,a.other_reff_code, e.login_name, a.reff_kode_gk
			ORDER BY a.trans_date DESC";

		if ($is_excel || $is_print) {
			$rs = $base->dbQuery($sql);
		} else {
			$rss = $base->db->Execute($sql);
			$count_row = $rss->RecordCount();

			$p = new TeraNavbar($base);
			$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
			$l = "";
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
		}

		$tpl->defineDynamicBlock('row');
		if ($rs->EOF) {
			$tpl->assign('row', '<tr><td colspan="32" align="center">Data Tidak Ditemukan, silahkan periksa lagi filter yang digunakan</td></tr>');
		}

		$no = 1;
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row', array(
				'VNO'       => $no,
				'VKODE'     => $rs->fields['reff_code'],
				'VSPBGK'    => $rs->fields['kode_spbgk'],
				'VPETUGAS'  => $rs->fields['login_name'],
				'VTANGGAL'  => $d->dbtstamp2string($rs->fields['trans_date']),
				'VSPB'      => $rs->fields['kode_brg']." :: ".$rs->fields['nama_brg'],
				'VPENERIMA' => $rs->fields['penerima'],
				'VPENGIRIM' => $rs->fields['pengirim'],
				'VJUMLAH'   => trim($this->format_money($base,$rs->fields['vol'],false,3,false)*1, "-"),
				'VSATUAN'    => $rs->fields['kode_satuan'],
				'VNOMINAL'  => $this->format_money($base, $rs->fields['nominal']),
				'VJMLREQ'   => $rs->fields['banyak'] ?  $this->format_money($base,$rs->fields['banyak'],false,3,false)*1 . " ".$rs->fields['kode_satuan'] : "",
				'SID'       => MYSID,
				'VGLTID'  => $rs->fields['gltid'],
				'VSHOW_DEL' => ($rs->fields['other_code']=='1')?"none":'',
				'VSTATUS'   => ($rs->fields['other_code']=='1')?"Terbatalkan":'',
			));
			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
		}

		$this->tpl = $tpl;
	} /*}}}*/

}
?>
