<?php
/**
  * handle auto refresh pages
  * @author Luki R <luki@terakorp.com>
  * @last [Mon Feb 21 09:47:08 WIT 2005]
  * @last [Thu Apr 29 16:26:08 WIB 2008]
*/

class auto_refresh extends modules
{
  var $refresh_time = 8; //in second
  
  function auto_refresh($base,$submenu)/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("auto_refresh: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("auto_refresh: no submenu '$submenu' function");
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
    else return $this->sub_view_flow($base);
  }/*}}}*/

  /**
  * Handle auto detect new lab order
  */
  function sub_lab_check_order($base)/*{{{*/
  {
    $t = time();
    $tpl = $base->_get_tpl('one_var.html');
    $html = "<html>\n<head>\n<META HTTP-EQUIV='Refresh' content='{$this->refresh_time}; url={$base->kcfg['url']}index.php?mod=".$this->get_var('mod')."&cmd=".$this->get_var('cmd')."&rnd=".$t."&".MYSID."'>\n</head>\n<body>\n";
    //newest lab_order_chem id
    $old_locid = intval($_SESSION['auto_refresh']['locid']);
    $sql = "SELECT MAX(locid) FROM lab_order_chem";
    $locid = intval($base->dbGetOne($sql));
    if  ($locid > $old_locid)
    {
      if ($this->get_var('first') != 't')
      {
        $html .= "<script language='javascript'>\nalert('*** LABORATORIUM ORDER LIST ***\\n    Ada Order Lab Baru!');\nwindow.parent.location.replace('?mod=laboratorium_list_order&rnd=".$t."&".MYSID."');\n</script>\n";
      }
      $_SESSION['auto_refresh']['locid'] = $locid;
    }
        /*
					$html .= "<script language='javascript'>alert('test');alert(window.parent.location);</script>";
					*/
    $html .= "(LUKI TEST : $old_locid : $locid)\n</body>\n</html>";
    $tpl->Assign('ONE',$html);
    $tpl->echoParsedPage();
    exit;
  }/*}}}*/
	
	// BEGIN HAEKAL : 15 November 2007
	// fasilitas auto refresh untuk rehab medik apabila ada order baru
	function sub_rehab_medik_check_order($base)
	{
		$t = time();
		$tpl = $base->_get_tpl('one_var.html');
    $html = "<html>\n<head>\n<META HTTP-EQUIV='Refresh' content='{$this->refresh_time}; url={$base->kcfg['url']}index.php?mod=".$this->get_var('mod')."&cmd=".$this->get_var('cmd')."&rnd=".$t."&".MYSID."'>\n</head>\n<body>\n";
    //newest lab_order_chem id
    $old_id_1 = intval($_SESSION['auto_refresh']['id_1']);
		$old_id_2 = intval($_SESSION['auto_refresh']['id_2']);
    $sql = "SELECT * FROM (
								 SELECT 	MAX(a.jmid) AS id, '1' AS type						
								 FROM jangmed_order a
											inner join regpatient b on (a.regpid=b.regpid
																		AND b.is_discharged = 'f'
																						AND b.is_perjanjian='f')
											inner join person c on (b.pid=c.pid AND c.is_dead='f')
											left join patient_tindakan_list d on (d.regpid=b.regpid
																											AND d.jmid=a.jmid)
											left join poly_tdk_list e on (e.ptiid=d.ptiid)				
								 WHERE TRUE  AND a.status='f'
											 AND a.did=(SELECT c.did FROM department c WHERE c.dept_code='rehab')																
								 UNION ALL
								 SELECT MAX(b.regpid) AS id, '2' AS type		
								 FROM regpatient b
											INNER JOIN person c ON b.pid=c.pid
											INNER JOIN department d ON b.current_dept_nr=d.did
								 WHERE TRUE  AND b.current_dept_nr='23'
											 AND b.regpid NOT IN (SELECT b.regpid FROM jangmed_order b )
								 ) XY
					WHERE XY.id IS NOT NULL";
    $rs = $base->dbQuery($sql);
		while(!$rs->EOF)
		{			
		  if($rs->fields['type']==1)
			{
				if  ($rs->fields['id'] > $old_id_1)
    		{
					if ($this->get_var('first') != 't')
      	  {
						$html .= "<script language='javascript'>\nalert('*** REHAB MEDIK ORDER LIST ***\\n    Ada Order Rehab Medik Baru!');\nwindow.parent.location.replace('?mod=rehab_medik_detail&cmd=list_order_rehab&rnd=".$t."&".MYSID."');\n</script>\n";						
					}
					$old_id = $old_id_1;
					$_SESSION['auto_refresh']['id_1'] = $rs->fields['id'];
					break;
				}
			}
			else
			{
				if  ($rs->fields['id'] > $old_id_2)
    		{
					if ($this->get_var('first') != 't')
      	  {
						$html .= "<script language='javascript'>\nalert('*** REHAB MEDIK ORDER LIST ***\\n    Ada Order Rehab Medik Baru!');\nwindow.parent.location.replace('?mod=rehab_medik_detail&cmd=list_order_rehab&rnd=".$t."&".MYSID."');\n</script>\n";						
					}
					$old_id = $old_id_2;
					$_SESSION['auto_refresh']['id_2'] = $rs->fields['id'];
					break;
				}
			}    	
			
			$rs->moveNext();
		}
        
    $html .= "(HAEKAL TEST : $old_id : $old_id)\n</body>\n</html>";
    $tpl->Assign('ONE',$html);
    $tpl->echoParsedPage();
		exit;
	}
  // END HAEKAL : 15 November 2007
  
  // BEGIN HAEKAL : 28 November 2007
  // fasilitas auto refresh untuk dietician apabila ada order baru\
  function sub_dietician_check_order($base)/*{{{*/
  {
    $t = time();
    $tpl = $base->_get_tpl('one_var.html');
    $html = "<html>\n<head>\n<META HTTP-EQUIV='Refresh' content='{$this->refresh_time}; url={$base->kcfg['url']}index.php?mod=".$this->get_var('mod')."&cmd=".$this->get_var('cmd')."&rnd=".$t."&".MYSID."'>\n</head>\n<body>\n";
    //newest jangmed_order id
    $old_jmid = intval($_SESSION['auto_refresh']['jmid']);
    $sql = "SELECT MAX(jmid) FROM jangmed_order";
    $jmid = intval($base->dbGetOne($sql));
    if  ($jmid > $old_jmid)
    {
      if ($this->get_var('first') != 't')
      {
        $html .= "<script language='javascript'>\nalert('*** DIETISIEN ORDER LIST ***\\n    Ada Order Dietisien Baru!');\nwindow.parent.location.replace('?mod=konsul_gizi_menu3&cmd=report_konsultasi&rnd=".$t."&".MYSID."');\n</script>\n";
      }
      $_SESSION['auto_refresh']['jmid'] = $jmid;
    }
        /*
					$html .= "<script language='javascript'>alert('test');alert(window.parent.location);</script>";
					*/
    $html .= "(HAEKAL TEST : $old_jmid : $jmid)\n</body>\n</html>";
    $tpl->Assign('ONE',$html);
    $tpl->echoParsedPage();
    exit;
  }/*}}}*/  
  
  // fasilitas auto refresh untuk dietician apabila ada order baru\
  function sub_dietician_list_check_order($base)/*{{{*/
  {
    $t = time();
    $tpl = $base->_get_tpl('one_var.html');
    $html = "<html>\n<head>\n<META HTTP-EQUIV='Refresh' content='{$this->refresh_time}; url={$base->kcfg['url']}index.php?mod=".$this->get_var('mod')."&cmd=".$this->get_var('cmd')."&rnd=".$t."&".MYSID."'>\n</head>\n<body>\n";
    //newest jangmed_order id
    $old_jmid = intval($_SESSION['auto_refresh']['jmid_list']);
    $sql = "SELECT MAX(jmid) FROM jangmed_order";
    $jmid = intval($base->dbGetOne($sql));
    if  ($jmid > $old_jmid)
    {
      if ($this->get_var('first') != 't')
      {
        $html .= "<script language='javascript'>\nalert('*** DIETISIEN ORDER LIST ***\\n    Ada Order Dietisien Baru!');\nwindow.parent.location.replace('?mod=konsul_gizi&cmd=list_pesan&rnd=".$t."&".MYSID."');\n</script>\n";
      }
      $_SESSION['auto_refresh']['jmid_list'] = $jmid;
    }
        /*
					$html .= "<script language='javascript'>alert('test');alert(window.parent.location);</script>";
					*/
    $html .= "(HAEKAL TEST : $old_jmid : $jmid)\n</body>\n</html>";
    $tpl->Assign('ONE',$html);
    $tpl->echoParsedPage();
    exit;
  }/*}}}*/
  
  // fasilitas auto refresh untuk poly apabila ada order baru\
  function sub_poly_check_order($base)/*{{{*/
  {
    $t = time();
    $tpl = $base->_get_tpl('one_var.html');
    $html = "<html>\n<head>\n<META HTTP-EQUIV='Refresh' content='{$this->refresh_time}; url={$base->kcfg['url']}index.php?mod=".$this->get_var('mod')."&cmd=".$this->get_var('cmd')."&rnd=".$t."&".MYSID."'>\n</head>\n<body>\n";
    //newest jangmed_order id
    $old_poly = intval($_SESSION['auto_refresh']['poly']);
    $sql = "SELECT SUM(x.total_waitnum) FROM (
				SELECT ((SELECT COUNT(b.peid)
				FROM perjanjian b
				WHERE b.did=a.did AND b.tipe_janji = 0 
					AND DATE(b.tgl_janji)=DATE(now()))
				+
				(SELECT COUNT(c.regpid)
				FROM regpatient c
				WHERE c.current_dept_nr=a.did AND c.is_discharged='f' AND c.is_phone_call='f' 
					AND DATE(c.reg_date)=DATE(now()))
				) AS total_waitnum
				FROM department a
				WHERE a.is_sub_dept='t' AND a.dept_type='0' AND a.dept_code <> 'ugd' 
				ORDER BY name_formal
					) x";	
    $poly = intval($base->dbGetOne($sql));
    if  ($poly > $old_poly)
    {
      if ($this->get_var('first') != 't')
      {
        $html .= "<script language='javascript'>\nalert('*** POLY ORDER LIST ***\\n    Ada Order Poly Baru!');\nwindow.parent.location.replace('?mod=poly_wait&rnd=".$t."&".MYSID."');\n</script>\n";
      }
      $_SESSION['auto_refresh']['poly'] = $poly;
    }
        /*
					$html .= "<script language='javascript'>alert('test');alert(window.parent.location);</script>";
					*/
    $html .= "(HAEKAL TEST : $old_poly : $poly)\n</body>\n</html>";
    $tpl->Assign('ONE',$html);
    $tpl->echoParsedPage();
    exit;
  }/*}}}*/
  // END HAEKAL : 28 November 2007
  
  
    // fasilitas auto refresh untuk complain asset it apabila ada order baru\
  function sub_complain_it_check_order($base)/*{{{*/
  {
    $t = time();
    $tpl = $base->_get_tpl('one_var.html');
    $html = "<html>\n<head>\n<META HTTP-EQUIV='Refresh' content='{$this->refresh_time}; url={$base->kcfg['url']}index.php?mod=".$this->get_var('mod')."&cmd=".$this->get_var('cmd')."&rnd=".$t."&".MYSID."'>\n</head>\n<body>\n";
    //newest jangmed_order id
    $old_tiid = intval($_SESSION['auto_refresh']['tiid']);
    $sql = "SELECT MAX(tiid) FROM temp_it";
    $tiid = intval($base->dbGetOne($sql));
    if  ($tiid > $old_tiid)
    {
      if ($this->get_var('first') != 't')
      {
        $html .= "<script language='javascript'>\nalert('*** COMPLAIN IT ORDER LIST ***\\n    Ada Order Perbaikan Baru!');\nwindow.parent.location.replace('?mod=masterdata_admin&cmd=list_temp_it&rnd=".$t."&".MYSID."');\n</script>\n";
      }
      $_SESSION['auto_refresh']['tiid'] = $tiid;
    }
        /*
					$html .= "<script language='javascript'>alert('test');alert(window.parent.location);</script>";
					*/
    $html .= "(Antio TEST : $old_tiid : $tiid)\n</body>\n</html>";
    $tpl->Assign('ONE',$html);
    $tpl->echoParsedPage();
    exit;
  }/*}}}*/

  // fasilitas auto refresh untuk amprah apabila ada permintaan baru\
  function sub_list_check_amprah ($base) /*{{{*/
  {
    $t = time();
    $tpl = $base->_get_tpl('one_var.html');
    $html = "<html>\n<head>\n<META HTTP-EQUIV='Refresh' content='{$this->refresh_time}; url={$base->kcfg['url']}index.php?mod=".$this->get_var('mod')."&cmd=".$this->get_var('cmd')."&rnd=".$t."&".MYSID."'>\n</head>\n<body>\n";

    //newest kode_po
    $old_kode_po = intval($_SESSION['auto_refresh']['kode_po_list']);

    $sql = "SELECT MAX(kode_po) FROM spb_gudang_kecil WHERE is_purchase IS FALSE";
    $kode_po = intval($base->dbGetOne($sql));

    if ($kode_po > $old_kode_po)
    {
      if ($this->get_var('first') != 't')
      {
        $html .= "<script language='javascript'>\nalert('*** AMPRAH LIST ***\\n    Ada Permintaan Ruangan Baru!');\nwindow.parent.location.replace('?mod=farmasi_transfer_obat_alkes&cmd=farmasi_list_transfer_obat_alkes&rnd=".$t."&".MYSID."');\n</script>\n";
      }

      $_SESSION['auto_refresh']['kode_po_list'] = $kode_po;
    }

    $html .= "(HAEKAL TEST : $old_kode_po : $kode_po)\n</body>\n</html>";
    $tpl->Assign('ONE',$html);
    $tpl->echoParsedPage();

    exit;
  } /*}}}*/

  // fasilitas auto refresh untuk verifikasi apabila ada order OK baru\
  function sub_list_check_verifikasi_ok ($base) /*{{{*/
  {
    $t = time();
    $tpl = $base->_get_tpl('one_var.html');
    $html = "<html>\n<head>\n<META HTTP-EQUIV='Refresh' content='{$this->refresh_time}; url={$base->kcfg['url']}index.php?mod=".$this->get_var('mod')."&cmd=".$this->get_var('cmd')."&rnd=".$t."&".MYSID."'>\n</head>\n<body>\n";

    //newest jangmed_order id
    $old_ooid = intval($_SESSION['auto_refresh']['verfikasi_ok']);
    $sql = "SELECT MAX(ooid) FROM or_order WHERE status_approve = 0";

    $ooid = intval($base->dbGetOne($sql));
    if  ($ooid > $old_ooid)
    {
      if ($this->get_var('first') != 't')
      {
        $html .= "<script language='javascript'>\nalert('*** VERIFIKASI LIST ***\\n    Ada Order Baru Untuk Diverifikasi!');\nwindow.parent.location.replace('?mod=list_approval_ok&rnd=".$t."&".MYSID."');\n</script>\n";
      }
      $_SESSION['auto_refresh']['verfikasi_ok'] = $ooid;
    }
        /*
          $html .= "<script language='javascript'>alert('test');alert(window.parent.location);</script>";
          */
    $html .= "(HAEKAL TEST : $old_ooid : $ooid)\n</body>\n</html>";
    $tpl->Assign('ONE',$html);
    $tpl->echoParsedPage();
    exit;
  } /*}}}*/

  // fasilitas auto refresh untuk order retur dari ruangan \
  function sub_list_check_order_retur_ruangan ($base) /*{{{*/
  {
    $t = time();
    $tpl = $base->_get_tpl('one_var.html');
    $html = "<html>\n<head>\n<META HTTP-EQUIV='Refresh' content='{$this->refresh_time}; url={$base->kcfg['url']}index.php?mod=".$this->get_var('mod')."&cmd=".$this->get_var('cmd')."&rnd=".$t."&".MYSID."'>\n</head>\n<body>\n";

    $old_trrid = $_SESSION['auto_refresh']['retur_ruangan'];
    $sql = "SELECT a.trrid, b.pid, (CASE WHEN b.pid = 0 THEN b.nama_bebas ELSE c.name_real END) AS nama_pasien, b.no_reg
            FROM transaksi_retur_ruangan a
            INNER JOIN regpatient b ON b.regpid = a.regpid
            INNER JOIN person c ON c.pid = b.pid
            ORDER BY trrid DESC LIMIT 1";
    $rs = $base->dbQuery($sql);

    $trrid = $rs->fields['trrid'];
    $norm = $this->get_medical_record_id($rs->fields['pid']);
    $nama_pasien = $rs->fields['nama_pasien'];
    $no_reg = $rs->fields['no_reg'];

    if  ($trrid != $old_trrid)
    {
      if ($this->get_var('first') != 't')
      {
        if ($no_reg)
          $html .= "<script language='javascript'>
                    \nalert('*** RETUR RUANGAN ***\\n    Ada Permintaan Retur Dari Ruangan, Silahkan eksekusi no rm ".$norm." nama pasien ".$nama_pasien." no reg ".$no_reg." !');\nwindow.parent.location.replace('?mod=retur_resep&cmd=cari_registrasi&aksi=ok&norm=".$norm."&rnd=".$t."&".MYSID."');\n</script>\n";
      }

      $_SESSION['auto_refresh']['retur_ruangan'] = $trrid;
    }

    $html .= "(HAEKAL TEST : $old_trrid : $trrid)\n</body>\n</html>";
    $tpl->Assign('ONE',$html);
    $tpl->echoParsedPage();
    exit;
  } /*}}}*/
}
?>
