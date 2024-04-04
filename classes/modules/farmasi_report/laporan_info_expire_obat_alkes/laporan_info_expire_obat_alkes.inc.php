<?php
/**
  * @author: luki@terakorp.com
  * @last modified: 2009-01-07 12:59:48 PM
**/  

class laporan_info_expire_obat_alkes extends modules
{
  var $tpl = '';

  function laporan_info_expire_obat_alkes(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("farmasi_report: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("farmasi_report: no submenu '$submenu' function");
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
  
	function sub_list_info_expire($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('farmasi_report_info_expired.html');
        
        #if($this->S['userdata']->pid=='1'	)$base->db->debug = true;
        $kode_pabrik     = $this->get_var('kode_pabrik');
		$kode_otoritas_d = $this->get_var('kode_otoritas_d');
		$item = $this->get_var('item');
		$is_expired      = $this->get_var('is_expired','expired');
		$tanggal         = date('Y-m-d');
		$bulan           = date('m');
        $tgl1            = $this->get_var('tgl1',date('01-m-Y'));
        $tgl2            = $this->get_var('tgl2',date('d-m-Y'));
        
		//XLS ATAU HTML ?
		if ($this->get_var('xls') == 'yes')
		{
			$tpl->defineDynamicBlock('xlshide');
			$tpl1 =& $tpl->defineDynamicBlock('row');
			//$tpl2 =& $tpl1->defineDynamicBlock('row1');
		  $tpl->Assign('xlshide','');
		  header('content-type: application/vnd.ms-excel');
		  header('Content-Disposition: attachment; filename=informasi_expire_obat.xls');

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
			$tpl1 =& $tpl->defineDynamicBlock('row');
		}

		$sql    = "(SELECT 'ALL' AS nama_pabrik, '' AS kode_pabrik) UNION ALL (SELECT nama_pabrik,kode_pabrik FROM mst_pabrik ORDER BY nama_pabrik)";
		$rs     = $base->dbQuery($sql);
		$pabrik = $rs->getMenu2('kode_pabrik', $this->get_var('kode_pabrik',$pabrik), false,false,0,'class="textbox"');
		
		$sql    = "(SELECT 'ALL' AS otoritas_d,'0' kode_otoritas_d) UNION ALL (SELECT otoritas_d,kode_otoritas_d FROM mst_otoritas_d ORDER BY otoritas_d)";
		$rs     = $base->dbQuery($sql);
		$gudang = $rs->getMenu2('kode_otoritas_d', $this->get_var('kode_otoritas_d',$kode_otoritas_d), false,false,0,'class="textbox"');
		

		$vmod = $this->get_var('mod');				
		$tpl->assign(array(
			'VMOD'	  => $vmod,
			'LIST'    => $base->getLang('Daftar Waktu Kadaluarsa Obat/Alkes'),
			'VPABRIK' => $base->getLang('Nama Principal'),
			'CPABRIK' => $pabrik,
			'VITEM' => $item,
			'VGUDANG' => $base->getLang('Nama Gudang'),
			'CGUDANG' => $gudang,
			'LIHAT'   => $base->getLang('LIHAT'),
			'NO'      => $base->getLang('No'),
			'NAMA'    => $base->getLang('Nama'),			
			'KODE_BRG'=> $base->getLang('Kode Barang'),
			'NAMA_BRG'=> $base->getLang('Nama Barang'),
			'TGL'     => $base->getLang('Tanggal Kadaluarsa'),
			'INFO'    => $base->getLang('Waktu Kadaluarsa'),
			'VOPSI'   => $base->getLang('Pilihan'),
            'Periode' => $base->getLang('Periode'),
            'OP1'     => ($is_expired=='expired')?"checked='checked'":"",
            'OP2'     => ($is_expired=='all')?"checked='checked'":"",
            'OPD1'     => ($is_expired=='expired')?"checked='checked'":"",
            'OPD2'     => ($is_expired=='retur')?"checked='checked'":"",
            'VTGL1'   => $tgl1,
            'VTGL2'   => $tgl2,
			'SID'     => MYSID
          ));
            
		if($this->get_var('ok')==1)
		{			
			//$base->db->debug = true;
			//print_r($this->P);
			$addsql = '';
			if($kode_pabrik!='')
			{
				$addsql .= " AND b.kode_pabrik='$kode_pabrik'";
			}
			
			if($kode_otoritas_d!='0')
			{
				$addsql .= " AND c.kode_gk=$kode_otoritas_d";
			}
			
			if($is_expired=='expired')
			{
				//$addsql .= " AND date_part('month', age(c.reff_date, date(now())))<=a.info_expired::integer";
				$addsql .= " AND DATE(c.reff_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2')";
			}

			if($is_expired=='all')
			{
				//$addsql .= " AND date_part('month', age(c.reff_date, date(now())))<=a.info_expired::integer";
				
				if(($tgl1!='') AND ($tgl2!='')){
					$addsql2 .= " AND DATE(data_expired.tanggal_retur) BETWEEN DATE('$tgl1') AND DATE('$tgl2')";
				}
				
			}

			if ($item) {
				$addsql .= " AND (lower(b.kode_brg) = lower('".$item."') OR lower(b.nama_brg) LIKE LOWER('%".$item."%'))";
			}

            /*elseif(($tgl1!='') AND ($tgl2!=''))
            {
                $addsql .= " AND DATE(c.reff_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2')";
            }*/
			/*
			$sql = "SELECT c.reff_date AS expired,a.nama_pabrik,a.kode_pabrik,c.reff_date,b.kode_brg,b.nama_brg,
                          f.sqty As range_expired, f.sdesc AS info_expired, d.otoritas_d
					FROM mst_pabrik a
					INNER JOIN mst_barang b ON (a.kode_pabrik=b.kode_pabrik)
					INNER JOIN gl_transdetail c ON (b.kode_brg=c.kode_brg)
					INNER JOIN mst_otoritas_d d ON (c.kode_gk=d.kode_otoritas_d)
					INNER JOIN mst_kel_brg e ON(e.kel_brg=b.kel_brg AND e.coa_inv=c.coaid)
                    INNER JOIN mst_golongan gg ON(gg.kode_golongan=b.kode_golbrg)
                    LEFT JOIN signa f ON(f.scode=b.expire AND f.type=3)
                    WHERE c.kode_brg IS NOT NULL AND
					c.kode_gk IS NOT NULL AND
					c.vol IS NOT NULL AND
					c.reff_date IS NOT NULL AND
					c.kode_satuan IS NOT NULL AND 
                    c.gttid NOTNULL 
					$addsql
					GROUP BY a.nama_pabrik,a.kode_pabrik,c.reff_date,b.kode_brg,b.nama_brg,a.info_expired,d.otoritas_d, f.sdesc, f.sqty
					ORDER BY a.nama_pabrik,b.kode_brg";
                */    
			$sql = "SELECT c.reff_date AS expired,a.nama_pabrik,a.kode_pabrik,c.reff_date, c.other_text AS batch, b.kode_brg,b.nama_brg,
                          f.sqty As range_expired, f.sdesc AS info_expired, d.otoritas_d
                          ,b.expire||' month' AS periode_retur
                          , (CASE WHEN b.expire = '1' THEN to_char(c.reff_date - interval '1 month','DD-MM-YYYY')
                          		  WHEN b.expire = '2' THEN to_char(c.reff_date - interval '2 month','DD-MM-YYYY')
                          		  WHEN b.expire = '3' THEN to_char(c.reff_date - interval '3 month','DD-MM-YYYY')
                          		  WHEN b.expire = '4' THEN to_char(c.reff_date - interval '4 month','DD-MM-YYYY')
                          		  WHEN b.expire = '5' THEN to_char(c.reff_date - interval '5 month','DD-MM-YYYY')
                          		  WHEN b.expire = '6' THEN to_char(c.reff_date - interval '6 month','DD-MM-YYYY')
                          		  WHEN b.expire = '7' THEN to_char(c.reff_date - interval '7 month','DD-MM-YYYY')
                          		  WHEN b.expire = '8' THEN to_char(c.reff_date - interval '8 month','DD-MM-YYYY')
                          		  WHEN b.expire = '9' THEN to_char(c.reff_date - interval '9 month','DD-MM-YYYY')
                          		  WHEN b.expire = '10' THEN to_char(c.reff_date - interval '10 month','DD-MM-YYYY')
                          		  WHEN b.expire = '11' THEN to_char(c.reff_date - interval '11 month','DD-MM-YYYY')
                          		  WHEN b.expire = '12' THEN to_char(c.reff_date - interval '12 month','DD-MM-YYYY')
                             ELSE NULL END) AS tanggal_retur
                             ,  '' AS keterangan
                    FROM gl_transdetail c
                    INNER JOIN mst_barang b ON (b.kode_brg=c.kode_brg)
                    INNER JOIN  mst_pabrik a ON (a.kode_pabrik=b.kode_pabrik)
                    INNER JOIN mst_otoritas_d d ON (c.kode_gk=d.kode_otoritas_d)
                    INNER JOIN mst_kel_brg e ON(e.kel_brg=b.kel_brg AND e.coa_inv=c.coaid)
                    INNER JOIN barang_satuan bb ON (c.kode_brg=bb.kode_brg AND c.kode_satuan=bb.kode_satuan)
                    INNER JOIN mst_golongan cc ON(cc.kode_golongan=b.kode_golbrg AND (cc.is_log='f' OR cc.is_log IS NULL))
                    LEFT JOIN signa f ON(f.scode=b.expire AND f.type=3)
                    WHERE c.kode_brg IS NOT NULL AND
                    c.kode_gk IS NOT NULL AND
                    c.vol IS NOT NULL AND
                    c.reff_date IS NOT NULL AND
                    c.kode_satuan IS NOT NULL AND
                    c.gttid IS NOT NULL
                    {$addsql}
                    GROUP BY a.nama_pabrik,a.kode_pabrik,c.reff_date, c.other_text, b.kode_brg,b.nama_brg,a.info_expired,d.otoritas_d, f.sdesc, f.sqty
                    HAVING SUM(c.vol*bb.isikecil) >0
                    ORDER BY a.nama_pabrik,b.nama_brg";
            $sql = "SELECT data_expired.* FROM (".$sql.") AS data_expired WHERE 1=1 ".$addsql2."";
                    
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
            if ($this->get_var('xls') == 'yes') {
            	$rs = $base->dbQuery($sql);
            }else{
            	$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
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

            if ($this->get_var('xls') == 'yes') {
            	$tpl->assign('PREVNEXT','');
            }
            
            if($rs->recordCount()<1)
                $tpl->assign('row','<tr><td colspan="7">Data tidak ditemukan</td></tr>');
			
			$first = true;
			$no=1*$arr['row']*$base->kcfg['maxnum'];
			while (!$rs->EOF)
			{				
				$class = ''; 
                $tgl_expired   = ceil((strtotime($rs->fields['expired']." 00:00:00")-strtotime("now"))/86400);
                if(($rs->fields['range_expired']=='') OR ($rs->fields['range_expired']=='*'))
                    $range_expired = 0;
                else
                    $range_expired = $rs->fields['range_expired'];
				
                if($tgl_expired<1) //jika tgl expired telah lewat terhitung hari ini
				{
					$class = 'style="color: red;"';
				}
				elseif($tgl_expired<=$range_expired)
				{
					$class = 'style="color: blue;"';
				}
		
				$tpl->assignDynamic('row', array(
					'STATUS' => $class,
					'1'	=> ++$no,
					'2' => $rs->fields['nama_pabrik'],
					'3' => $rs->fields['kode_brg'],
					'4' => $rs->fields['nama_brg'],
					'5' => date('d F Y',strtotime($rs->fields['reff_date'])),
					//'9' => ($rs->fields['tanggal_retur']!='')?date('d F Y',strtotime($rs->fields['tanggal_retur'])):'',
					'9' => $rs->fields['tanggal_retur'],//($rs->fields['tanggal_retur']!='')?date('d F Y',strtotime($rs->fields['tanggal_retur'])):'',
					'6' => ($rs->fields['info_expired']=='')?"-":$rs->fields['info_expired'],
					'7'	=> $rs->fields['otoritas_d'],
                    '8' => $rs->fields['batch'],
                    '10' => $rs->fields['keterangan']
				));
				$tpl->parseConcatDynamic('row');
			    $rs->moveNext();
		    }
	}		
	else
	{
		$tpl->assign(array('row'=>'','PREVNEXT'=>''));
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
}
?>
