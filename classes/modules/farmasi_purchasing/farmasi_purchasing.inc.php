<?php
/**
  * @author: luki@terakorp.com
  * @last modified: 2009-11-19 02:48:33 PM
**/  

loadClass('dateparse');
class farmasi_purchasing extends modules
{
  var $tpl = '';
  //var $lock_table = 'LOCK table spb_gudang_kecil';
  //$sql_lock ="SELECT * FROM global_setup a WHERE a.setup_group='lock' AND a.setup_name='approval_pr' FOR UPDATE";
  var $sql_lock ="SELECT * FROM global_setup a WHERE a.setup_group='lock' AND a.setup_name='approval_pr' FOR UPDATE";
  var $sql_lock_po ="SELECT kode_spbgb FROM spb_gudang_besar a WHERE ";
  function farmasi_purchasing(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("farmasi_purchasing: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("farmasi_purchasing: no submenu '$submenu' function");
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

  function sub_search_farmasi_purchasing($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('one_var.html');

    $tpl->assign('ONE',$this->launch_app($base,'mainmenu','barmenu','',true));
    $tpl->parseConcat();


    //target search page
    $action_mod = "farmasi_purchasing";
    $action_cmd = "farmasi_purchasing_list";

    loadclass('modules.autogen');
    $ag = new autogen($base,'_dummy');
    $param = array();
    //init param here ...
    $param = array(
      'txt:a.proj_code' => array(
        'title' => $base->getLang('No. Kontrak'),
        'ops' => array('=','<','>','LIKE','<>'),
        //'type' => 'text',
      ),
      'txt:a.proj_name' => array(
        'title' => $base->getLang('Nama Proyek'),
        'ops' => array('=','<','>','LIKE','<>'),
        //'type' => 'text',
      ),

      'txt:b.coname' => array(
        'title' => $base->getLang('Pemberi Kerja'),
        'ops' => array('=','<','>','LIKE','<>'),
        //'type' => 'text',
      ),

      'tgl:a.proj_date' => array(
        'title' => $base->getLang('Tanggal Kontrak'),
        'ops' => array('=','<','>','<>'),
        //'type' => 'date',
      )

    );
    $ag->gen_search_form($base,$param);
    $ag->tpl->assign(array(
        'METHOD' => 'GET',
        'ACT' => "?mod=farmasi_purchasing&cmd=project_list&".MYSID,
        'MOD' => $action_mod,
        'CMD' => $action_cmd,
		'SID' => MYSID,
		'SIDVAL' => session_id(),
		'SIDNAME' => session_name(),
        'ACT_OK' => '',
        'ACT_CANCEL' => 'return false;',
    ));
    $tpl->assign('ONE',$ag->tpl,'template');
    $tpl->parseConcat();

    /*
    //untuk perbandingan
    $tpl->assign('ONE',$base->_get_tpl("farmasi_purchasing_search.html"),'template');
    $tpl->parseConcat();
    */
    //$tpl->assign('ONE',"<input type=button onClick=\"disable_all_toolbar();\" value='testtttttt'>");

    //init toolbar from here ...
    $tpl2 = $base->_get_tpl('mainmenu_barmenu_init.html');
    $tpl2->assign('INIT_TOOLBAR',$active_toolbar);

    //reconstruct url
    $uri = $this->rewrite_url();
    //toolbar menu
    $params = array(
      //'find' => "?mod=farmasi_purchasing&cmd=search_project&".MYSID,
      'new' => "?mod=farmasi_purchasing&cmd=add&".MYSID,
      //'refresh:function' => "{return location.replace('$uri');}",
      //'next:function' => "{return location.replace('{$uri}&next=y');}",
      //'previous:function' => "{return location.replace('{$uri}&prev=y');}",
    );
    loadclass('modules.mainmenu');
    $active_toolbar = mainmenu::init_toolbar($base,$params);
    $tpl2->assign('INIT_TOOLBAR',$active_toolbar);


    $tpl->assign('ONE',$tpl2,'template');
    $tpl->parseConcat();

    //reset paging
    $pager_id = $action_mod.'__'.$action_cmd;
    global $_SESSION;
    $_SESSION[$pager_id] = 0;
    $_SESSION[$pager_id] = 0;
    //echo "FIRST: {$_SESSION[$pager_id]} :: {$_SESSION[$pager_id]} <br>";


    $this->tpl = $tpl;
  }/*}}}*/

  function sub_list_pr ($base)/*{{{*/
  {
		if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;
  	
  	$list_detail = $this->get_var('list_detail','f');  //tampilan detail / rekap
	
    $tpl = $base->_get_tpl('farmasi_purchasing_list_pr.html');
        
        $is_log = $this->get_var('is_log'); 
		$from   = $this->get_var('from');
	$outstanding   = $this->get_var('outstanding');//cv 160415
		
		if($from=='depo')
			$vmod = 'depo_purchasing';
		elseif($from=='apotek')
			$vmod = 'apotek_depo_purchasing';
		else
			$vmod = 'farmasi_purchasing';
		
    //XLS ATAU HTML ?
    if ($this->get_var('xls') == 'yes')
    {
      $tpl->defineDynamicBlock(array('row','search'));
      $tpl->Assign('search','');
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=purchase_request.xls');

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
      $tpl->defineDynamicBlock(array('row'));
    }

    $tgl1		= $this->get_var('tgl1', date('d-m-Y', strtotime('-1 days')));
    $tgl2 		= $this->get_var('tgl2', date('d-m-Y'));
    $brg  		= $this->get_var('brg');
    $user       = $this->get_var('user');
    $pbf  		= $this->get_var('pbf');
    $pr         = $this->get_var('pr');
    $status     = $this->get_var('status','X');
    $arr_status = array("Processed","Not Processed");
    $options    = "<option></option>";
    $is_log     = $this->get_var('is_log');
    $hide_ex = $this->get_var('hide_ex');
    // $is_aset = $this->get_var('is_aset', 'f');
    $is_inpatient = $this->get_var('is_inpatient','f');
    if ($is_log == 't') $is_inpatient = '';
   
    foreach ($arr_status as $k=>$v)
    {
      $sel = ("$k"=="$status") ? "selected" : "";
      $options .= "<option $sel value='$k'>$v</option>";
    }

  	$rs_list_detail = $base->dbQuery("(SELECT 'Rekap' AS desc, 'f' AS is_detail) UNION ALL 
      (SELECT 'Bayangan' AS desc, 'bayangan' AS is_detail) UNION ALL 
      (SELECT 'Konsinyasi' AS desc, 'konsinyasi' AS is_detail) UNION ALL 
      (SELECT 'Detail' AS desc, 't' AS is_detail) ");
  	$cblist_detail = $rs_list_detail->getMenu2('list_detail',$list_detail,false,0,false,'id="list_detail" ');
		if ($list_detail == 'konsinyasi') {
			$list_detail = 'f';
			$is_konsinyasi = 't';
		} else {
			$is_konsinyasi = 'f';
		}

    // $title = ($is_log=='t') ? ($is_aset=='t') ? $base->getLang(" Permintaan Pembelian Logistik Asset") : $base->getLang(" Permintaan Pembelian Logistik Umum") : $base->getLang("Permintaan Pembelian Obat/Alkes");
    $title = ($is_log=='t') 
      ? $base->getLang(" Permintaan Pembelian Logistik Umum") 
      : $base->getLang("Permintaan Pembelian Obat/Alkes");
    if ($is_log != 't') $title .= ' ' . $base->getLang(($is_inpatient == 't' ? 'Rawat Inap' : 'Rawat Jalan'));
    $tpl->Assign(array(
      'VFROM'      => $from,
      'VMOD'      => $vmod,
      'TITLE'     => $title,
      'tgl1'      => $tgl1,
      'tgl2'      => $tgl2,
      'pbf'       => $pbf,
      'brg'       => $brg,
      'user'      => $user,
      'pr'        => $pr,
      'status'    => $status,
      'tgl_awal'  => $base->getLang('Tanggal Awal'),
      'tgl_akhir' => $base->getLang('Tanggal Akhir'),  
      'barang'    => $base->getLang('Item'),
      'option'    => $options,
      'IS_LOG'    => $is_log,  
      'CHECKTRUE' => ($hide_ex=='t')?'checked':'',
      'CHECKOUT'  => ($outstanding=='t')? "checked":"",//cv 160415
	  'CBLIST_TYPE'	=> $cblist_detail,
	  'B_COMENT'	=> ($list_detail == 't') ? "" : "<!--",
	  'E_COMENT'	=> ($list_detail == 't') ? "" : "-->",
	  'B_COMENT2'	=> ($list_detail == 't') ? "<!--" : "",
	  'E_COMENT2'	=> ($list_detail == 't') ? "-->" : "",
      'SID'       => MYSID,
      'VIS_INPATIENT' => $is_inpatient,
      'VIS_ASET' => $is_aset,
			'DISP_XLS'	=> ($this->get_var('xls') == 'yes')? '' : 'none',
    ));
    
    if ($tgl1 != '' && $tgl2 != '')
    {
      $addsql .= " AND DATE(tgl_spbgk) BETWEEN DATE('$tgl1') AND DATE('$tgl2')";
    }
    elseif ($tgl1 != '')
    {
      $addsql .= " AND DATE(tgl_spbgk) = DATE('$tgl1')";
    }
	if($pbf !='')
	{
	  $addsql .= " AND lower(d.nama_supp) LIKE lower('%".$pbf."%')";
	}
	if($brg !='')
	{
	  $addsql .= " AND (lower(c.nama_brg) LIKE lower('%".$brg."%') OR lower(c.kode_brg) LIKE lower('%".$brg."%'))";
	}
	if($pr !='')
	{
	  $addsql .= " AND lower(a.kode_spbgk) LIKE lower('%".$pr."%')";
	}
    if($user !='')
	{
	  $addsql .= " AND lower(a.petugas_peminta) LIKE lower('%".$user."%')";
	}
    if($status !='X')
	{
	  $addsql .= " AND a.status ='{$status}'";
	}
    
    if($is_log=='t')
        $addJoin = " AND f.is_log='t'";
    else
        $addJoin = " AND (f.is_log='f' OR f.is_log IS NULL)";

  if($hide_ex=='t'){
		$addsql .= " ";
  }else {
		if($tgl1!= '' && $tgl2!=''){
			$addsql .= " AND date(a.tgl_spbgk) BETWEEN '$tgl1' AND '$tgl2'";
		}else{
			$date_now = date('Y-m-d');
			$addsql .= " AND (date('$date_now') - DATE(a.tgl_spbgk)) < 1";
		}
  }


    //cv 160415
    if($outstanding=='t') {
        $addJoinOuts = "INNER JOIN (
                         	SELECT c.nomorpr, a.kode_brg, a.jumlah_app, sum(COALESCE(b.banyak,0)) AS jumlah_po,(a.jumlah_app - sum(COALESCE(b.banyak,0))) AS jum_belum
                            FROM approval_proses_d a
                            LEFT JOIN spb_gudang_besar_d b ON a.nomorpr_d=b.nomorpr_d
                            INNER JOIN approval_proses c ON (a.apid=c.apid AND c.is_proccesed_all=TRUE)
                            GROUP BY c.nomorpr, a.kode_brg, a.jumlah_app, a.apidd_app_type
                            HAVING a.apidd_app_type='4a' AND a.jumlah_app > sum(COALESCE(b.banyak,0)) 
                         ) x ON x.nomorpr=a.kode_spbgk AND x.kode_brg=b.kode_brg";
	} else {
		$addJoinOuts = "";
	}

		if ($is_konsinyasi == 't') {
			$addsql .= " AND COALESCE(a.kode_trans, 0) <> 0";
		} else {
			$addsql .= " AND COALESCE(a.kode_trans, 0) = 0";
		}

		if ($is_log != 't') {
			$addsql .= " AND COALESCE(a.is_inpatient, 't') = '$is_inpatient'";
		}
    $log_txt = ($is_log != 't') ? 'Farmasi' : 'Logistik';

    /*
    if($is_aset=='t'){
      $addsql .= " AND a.is_aset is true";      
    }else{
      $addsql .= " AND a.is_aset is not true";      
    }
    */

	if ($list_detail == 't') { //DETAIL
		$show_page_list = false;
		$sql = " SELECT a.kode_spbgk AS kode, a.kode_po, c.nama_brg AS item, TO_CHAR(a.tgl_spbgk,'dd-mm-YYYY') AS tgl_spbgk, 
							b.banyak || ' ' || b.kode_satuan AS qty,e.otoritas_d AS room,b.sub_total AS total,
							d.nama_supp AS pbf, b.keterangan_detail_pr AS desc_detail, a.keterangan AS desc,
							a.status as mystatus, a.petugas_peminta AS user, b.status_item, b.alasan_pembelian, a.is_bayangan
					FROM spb_gudang_kecil a 
							INNER JOIN spb_gudang_kecil_d b ON (a.kode_spbgk=b.kode_spbgk)
							LEFT JOIN mst_otoritas_d e ON (a.kode_gk=e.kode_otoritas_d) 
							LEFT JOIN mst_supplier d ON (b.kode_supp=d.kode_supp)
							INNER JOIN mst_barang c ON (b.kode_brg=c.kode_brg)
							INNER JOIN mst_golongan f ON (f.kode_golongan=c.kode_golbrg $addJoin)
							{$addJoinOuts}
					WHERE a.is_purchase='t' $addsql
					ORDER BY a.status DESC, a.kode_spbgk DESC, DATE(tgl_spbgk) DESC, c.nama_brg";
  } else if ($list_detail == 'bayangan') { //DETAIL
    $addsql .= " AND a.is_bayangan IS TRUE";
    $prefix = ($is_log == 't') ? 'LOG' : 'PMC'; // is_bayangan
    $addsql .= " AND a.kode_spbgk ~ '{$prefix}'"; // is_bayangan

    $show_page_list = true;
    $sql = " SELECT a.kode_spbgk AS kode, a.kode_po, COALESCE(c.nama_brg, b.nama_barang) AS item, TO_CHAR(a.tgl_spbgk,'dd-mm-YYYY') AS tgl_spbgk, 
              b.banyak || ' ' || b.kode_satuan AS qty,e.otoritas_d AS room,b.sub_total AS total,
              d.nama_supp AS pbf, b.keterangan_detail_pr AS desc_detail, a.keterangan AS desc,
              a.status as mystatus, a.petugas_peminta AS user, b.status_item, b.alasan_pembelian, a.is_bayangan
          FROM spb_gudang_kecil a 
              INNER JOIN spb_gudang_kecil_d b ON (a.kode_spbgk=b.kode_spbgk)
              LEFT JOIN mst_otoritas_d e ON (a.kode_gk=e.kode_otoritas_d) 
              LEFT JOIN mst_supplier d ON (b.kode_supp=d.kode_supp)
              LEFT JOIN mst_barang c ON (b.kode_brg=c.kode_brg)
              LEFT JOIN mst_golongan f ON (f.kode_golongan=c.kode_golbrg)
          WHERE a.is_purchase='t' $addsql
          ORDER BY a.status DESC, a.kode_spbgk DESC, DATE(tgl_spbgk) DESC, c.nama_brg";
	} else {  //REKAP
		$show_page_list = true;

		if($this->get_var('xls') == 'yes'){
				 $sql = "select * from (
              SELECT c.kode_brg,c.nama_brg,a.kode_spbgk AS kode, a.kode_po, TO_CHAR(a.tgl_spbgk,'dd-mm-YYYY') AS tgl_spbgk,
                e.otoritas_d AS room,d.nama_supp AS pbf,a.keterangan AS desc,
                a.status as mystatus, a.petugas_peminta AS user, a.is_bayangan,
                (
                  SELECT aa.approval_type||'---'
                    ||'Oleh '||get_name(aa.create_id)||'<br>'
                    ||'pada '||to_char(aa.approval_date, 'DD-MM-YYYY HH24:MI:SS')
                  FROM approval_proses aa
                  WHERE aa.nomorpr = a.kode_spbgk
                  ORDER BY aa.approval_date DESC
                  LIMIT 1
                ) AS approval_status
              FROM spb_gudang_kecil a
                INNER JOIN spb_gudang_kecil_d b ON (a.kode_spbgk=b.kode_spbgk)
                LEFT JOIN mst_otoritas_d e ON (a.kode_gk=e.kode_otoritas_d)
                LEFT JOIN mst_supplier d ON (b.kode_supp=d.kode_supp)
                INNER JOIN mst_barang c ON (b.kode_brg=c.kode_brg)
                INNER JOIN mst_golongan f ON (f.kode_golongan=c.kode_golbrg $addJoin)
                {$addJoinOuts}
              WHERE a.is_purchase='t' $addsql
          ) aa
          order by DATE(aa.tgl_spbgk) desc,aa.mystatus desc, aa.kode desc";	
		}else{
				$sql = "select * from (
							SELECT DISTINCT(a.kode_spbgk) AS kode, a.kode_po, TO_CHAR(a.tgl_spbgk,'dd-mm-YYYY') AS tgl_spbgk,
								e.otoritas_d AS room,d.nama_supp AS pbf,a.keterangan AS desc,
								a.status as mystatus, a.petugas_peminta AS user, a.is_bayangan,
                (
                  SELECT aa.approval_type||'---'
                    ||'Oleh '||get_name(aa.create_id)||'<br>'
                    ||'pada '||to_char(aa.approval_date, 'DD-MM-YYYY HH24:MI:SS')
                  FROM approval_proses aa 
                  WHERE aa.nomorpr = a.kode_spbgk 
                  ORDER BY aa.approval_date DESC 
                  LIMIT 1 
                ) AS approval_status
							FROM spb_gudang_kecil a 
								INNER JOIN spb_gudang_kecil_d b ON (a.kode_spbgk=b.kode_spbgk)
								LEFT JOIN mst_otoritas_d e ON (a.kode_gk=e.kode_otoritas_d) 
								LEFT JOIN mst_supplier d ON (b.kode_supp=d.kode_supp)
								INNER JOIN mst_barang c ON (b.kode_brg=c.kode_brg)
								INNER JOIN mst_golongan f ON (f.kode_golongan=c.kode_golbrg $addJoin)
								{$addJoinOuts}
							WHERE a.is_purchase='t' $addsql
					) aa
					order by DATE(aa.tgl_spbgk) desc,aa.mystatus desc, aa.kode desc";
		}
	}
  
    if(!empty($this->P))  
        $arr=$this->P;
    else if(!empty($this->Q)) 
        $arr=$this->Q;
    /*
    foreach($arr as $k => $v)
    {
      if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
    }
    $link .= $add_link;
    $link .= "&no=1"; 
    global $QUERY_STRING;
    $QUERY_STRING = $link;
    */
    // add---------------
	
	// $this->myprint_r($sql);
	
    $p = new TeraNavbar($base,'row');	
    $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
    // $p->show_page_num = $show_page_list;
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
    
    //------------------
    /*
    $p = new TeraNavbar($base,'row');
    $maxnum = 20;
    $rs = $p->Execute($sql,$maxnum,$maxnum);
    $l = "";
    $links = $p->getlinks("all", "on");
    for ($y = 0; $y < count($links); $y++)
    {
      $l .= $links[$y] . "&nbsp;&nbsp;";
    }
    $tpl->assign('PREVNEXT',$l);
    */
    if ($rs->EOF) 
        $tpl->assign('row',"<tr><td colspan='10'>".$base->getLang('Data tidak ditemukan')."</td></tr>");
    
    $no_next = $this->get_var('no_next',0);
//		echo $this->get_var('row')." | ".$base->kcfg['maxnum'];
    $no=(1*$this->get_var('row'))*$base->kcfg['maxnum'];
    $det=0;
    $kode = '';
    while(!$rs->EOF)
    {
			$mst_judul = array(
				'f' => array(
					-1 => 'Validasi Pembelian Farmasi',
					1 => 'Formulir Kainst Farmasi',
					2 => 'Formulir Kadiv Farmasi',
				),
				't' => array(
					-1 => 'Validasi Pembelian Logisitk Umum',
					1 => 'Formulir Logistik Umum',
					2 => 'Formulir K.A Dept Umum',
					3 => 'Formulir K.A. DIV Keuangan',
					// 4 => 'FORMULIR DIREKTUR RS',
				),
			);

			if (!empty($rs->fields['approval_status'])) {
				$approval = explode('---', $rs->fields['approval_status']);
				$approval[0] = '<font color="red">[ '.$mst_judul[$is_log][$approval[0]].' ]</font><br>';
				$approval = $approval[0] . $approval[1];
			} else {
				$approval = '';
			}

      if ($rs->fields['mystatus'] == 1) //final
      {
        $mystatus = "<a href='#'><img border='0' src='images/icon/approved.gif' title='Final' onClick=\"location.replace('?mod=".$vmod."&cmd=pesan_pr&act=actedit&is_log=".$is_log."&is_inpatient=".$is_inpatient."&is_aset=".$is_aset."&id=".$rs->fields['kode']."&kode_po=".$rs->fields['kode_po']."&from=".$from."&{SID}')\"/></a>";
        $mystatusText ='Final';
      }
      elseif($rs->fields['mystatus'] == 2) //draft
      {        
        $mystatus = "<a href='#'><img border='0' src='images/warn.gif' title='Draft' onClick=\"location.replace('?mod=".$vmod."&cmd=pesan_pr&act=actedit&is_log=".$is_log."&is_inpatient=".$is_inpatient."&is_aset=".$is_aset."&id=".$rs->fields['kode']."&kode_po=".$rs->fields['kode_po']."&from=".$from."&{SID}')\"/></a>";
        $mystatusText ='Draft';
      }
      else //processed ($rs->fields['mystatus'] == 0)
      {        
//        $mystatus = "<a href='#'><img border='0' src='images/processed.gif' title='Processed' onClick=\"location.replace('?mod=".$vmod."&cmd=pesan_pr&act=actedit&is_log=".$is_log."&id=".$rs->fields['kode']."&kode_po=".$rs->fields['kode_po']."&from=".$from."&{SID}')\"/></a>";
	      //      $mystatusText ='Processed';
	  $mystatus = "<a href='#'><img border='0' src='images/icon/approved.gif' title='Final' onClick=\"location.replace('?mod=".$vmod."&cmd=pesan_pr&act=actedit&is_log=".$is_log."&is_inpatient=".$is_inpatient."&is_aset=".$is_aset."&id=".$rs->fields['kode']."&kode_po=".$rs->fields['kode_po']."&from=".$from."&{SID}')\"/></a>";
        $mystatusText ='Final';
      }
	  
	  $url_print = "cetak.php?mod=print_po_rev&cmd=print_pr&kode_spbgk=".$rs->fields['kode']."&is_log=".$is_log;
	  $print = ($list_detail == 't') ? "" : "&nbsp;<img src='images/icon/bubble-jet-printer-icon.png' title='Print PR' style='cursor:pointer;' onClick='popFullScreen2(\"$url_print\");' >";

      $det++;
      
      //$tpl->assignDynamic('row',$rs->fields);
    if($this->get_var('xls') == 'yes'){
			if($rs->fields['kode']!=$kode)
      {
            $no++;
            $no_next++;
            $tpl->assignDynamic('row',array(
              'no'    => $no,
							'kode_brg'  => $rs->fields['kode_brg'],
							'nama_brg'  => $rs->fields['nama_brg'],
              'kode'  => $rs->fields['kode'],
              'room'  => $rs->fields['room'],
              'date'  => $rs->fields['tgl_spbgk'],
              'desc'  => $rs->fields['desc'],
              'user'  => $rs->fields['user'],
              // 'approval_status'  => $rs->fields['approval_status'],
              'approval_status'  => $approval,
              'is_bayangan' => $base->getLang(($rs->fields['is_bayangan'] == 't' ? '[PR Bayangan]' : '')),
              'status'=> ($this->get_var('xls')=='yes')?$mystatusText:$mystatus,
              'vprint'=> ($this->get_var('xls')=='yes')? '' :$print,
              //'HEADER'=> "style=background-color:fdf9fd;"
              'HEADER'=>""
            ));
        }
        else
        {
            $tpl->assignDynamic('row',array(
              'no'    => "",
							'kode_brg'  => $rs->fields['kode_brg'],
              'nama_brg'  => $rs->fields['nama_brg'],
              'kode'  => $rs->fields['kode'],
              'room'  => $rs->fields['room'],
              'date'  => $rs->fields['tgl_spbgk'],
              'desc'  => "",
              'user'  =>  "",
              'status'=> "",
         'vprint' => "",
              'HEADER'=> ""
            ));
        }
		}else{ 
      if($rs->fields['kode']!=$kode)
      {
	          $no++;
	          $no_next++;
	          $tpl->assignDynamic('row',array(
	            'no'    => $no,
	            'kode'  => $rs->fields['kode'],
	            'room'  => $rs->fields['room'],
	            'date'  => $rs->fields['tgl_spbgk'],
	            'desc'  => $rs->fields['desc'],
	            'user'  => $rs->fields['user'],
	            // 'approval_status'  => $rs->fields['approval_status'],
	            'approval_status'  => $approval,
	            'is_bayangan' => $base->getLang(($rs->fields['is_bayangan'] == 't' ? '[PR Bayangan]' : '')),
	            'status'=> ($this->get_var('xls')=='yes')?$mystatusText:$mystatus,
	            'vprint'=> ($this->get_var('xls')=='yes')? '' :$print,
	            //'HEADER'=> "style=background-color:fdf9fd;"
	            'HEADER'=>""
	          ));  
	      }
	      else
  	    {
	          $tpl->assignDynamic('row',array(
	            'no'    => "",
	            'kode'  => $rs->fields['kode'],
	            'room'  => $rs->fields['room'],
	            'date'  => $rs->fields['tgl_spbgk'],
	            'desc'  => "",
	            'user'  =>  "",
	            'status'=> "",
				 'vprint'	=> "",
	            'HEADER'=> ""
	          ));  
      	}
			}
      
      if($rs->fields['status_item']=='1')
      {
        $tpl->assignDynamic('row',array(
            'item'     => "<font color='red'>".$rs->fields['item']."</font>",
            'qty'      => "<font color='red'>".$rs->fields['qty']."</font>",
            'pbf'      => "<font color='red'>".$rs->fields['pbf']."</font>",
            'total'    => "<font color='red'>".$this->format_money($base,$rs->fields['total'])."</font>",
            'DESC_DET' => $rs->fields['desc_detail'],
            'alasan_pembelian'  => $rs->fields['alasan_pembelian']
        ));
      }
      else
      {
        $tpl->assignDynamic('row',array(
            'item'     => $rs->fields['item'],
            'qty'      => $rs->fields['qty'],
            'pbf'      => $rs->fields['pbf'],
            'total'    => $this->format_money($base,$rs->fields['total']),
            'DESC_DET' => $rs->fields['desc_detail'],
            'alasan_pembelian'  => $rs->fields['alasan_pembelian']
        ));
      }
      
      $kode = $rs->fields['kode'];
      $tpl->parseConcatDynamic('row');
      $rs->movenext();
    }
    
    $this->Q['no_next'] = $no_next;
    $this->P['no_next'] = $no_next;
        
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
  
  function sub_edit_list($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('farmasi_purchasing_new.html');
   	$tpl->defineDynamicBlock('row');
   	$errmsg = $this->page_msg;
   	$numitem = 0;
    $is_log  = $this->get_var('is_log');
    //$base->db->debug = true;

		$from = $this->get_var('from');
		
		if($from=='depo')
			$vmod = 'depo_purchasing';
		else
			$vmod = 'farmasi_purchasing';
		
    $id = $this->get_var('id');
    $sql = "SELECT kode_po, tgl_spbgk, kode_gk, kode_spbgk, keterangan, total, is_closed  
            FROM spb_gudang_kecil 
            WHERE kode_spbgk='".$id."'";
    $rs  = $base->dbquery($sql);
    
    if(!$rs->EOF)
    {
        $sql_ruang = "SELECT nama_ruang, kode_ruang FROM v_ruang ORDER by nama_ruang";
        
        $rs_ruang = $base->dbquery($sql_ruang);
        
        $list_ruang = $rs_ruang->getMenu2('kode_gk',$rs->fields['kode_gk'],false,0,true,'class="textbox" id="kode_gk"');
        
        $sql_item ="SELECT a.kode_brg, b.nama_brg, a.status_item, a.kode_satuan, 
                           c.satuan, a.harga_dasar, a.banyak, a.sub_total, a.kode_supp, d.nama_supp,  
                           a.keterangan_detail_pr AS keterangan, a.kode_po_d, a.kode_spbgk_d 
                    FROM spb_gudang_kecil_d a 
                           LEFT JOIN mst_barang b ON b.kode_brg = a.kode_brg 
                           LEFT JOIN mst_satuan c ON c.kode_satuan = a.kode_satuan 
                           LEFT JOIN mst_supplier d ON d.kode_supp = a.kode_supp 
                    WHERE kode_spbgk ='".$rs->fields['kode_spbgk']."'";

        $rs_item = $base->dbquery($sql_item);
        
        if($rs_item->EOF)
        {
             $tpl->assign('row','');
        }
        unset($_SESSION['input_brg']);
        $i=0;$j=1;
        while(!$rs_item->EOF)
        {
            $statusItem = ($rs_item->fields['status_item'] == 2) ? 'REGULER' : 'URGENT';
            $tpl->assignDynamic('row', array(
								'VNORM'     => $j,
								'VKODE'     => $rs_item->fields['kode_brg'],
								'VITEM'     => $rs_item->fields['nama_brg'],
								'VSUPP'     => $rs_item->fields['nama_supp'], 
								'VJUMLAH'   => $rs_item->fields['banyak'],
								'VSUBTOTAL' => number_format($rs_item->fields['sub_total'],0,',','.'),
								'VNUM'      => $i,
								'BTN_REMOVE'=> "<a href='#'><img border='0' src='images/mark1.gif' title='Delete' onClick=\"remove_item($i);\"/></a>",
								'BTN_EDIT'  => "<a href='#'><img border='0' src='images/icns/edit.gif' title='Edit' onClick=\"edit_item($i);\"/></a>",
								'VSAT'      => $rs_item->fields['kode_satuan'],
								'VNOTE'     => $rs_item->fields['note'],
								'KS'	    => $rs_item->fields['kode_supp'],
								'VHD'	    => number_format($rs_item->fields['harga_dasar'],0,',','.'),
								'HD'	    => $rs_item->fields['harga_dasar'],
								'VSTAT'     => $statusItem
        		));
            $i++;
            $j++;
   		    $tpl->parseConcatDynamic('row');
            
            $_SESSION['input_brg'][]= 
              array('kode_brg'      =>$rs_item->fields['kode_brg'],
                    'kode_po_d'     =>$rs_item->fields['kode_po_d'],
                    'banyak'        =>$rs_item->fields['banyak'],
                    'nama_brg'      =>$rs_item->fields['nama_brg'],
                    'kode_satuan'   =>$rs_item->fields['kode_satuan'],
                    'note'          =>$rs_item->fields['keterangan'],
                    'kode_supp'     =>$rs_item->fields['kode_supp'],
                    'nama_supp'     =>$rs_item->fields['nama_supp'],
                    'harga_dasar'   =>number_format($rs_item->fields['harga_dasar'],0,'',''),
                    'sub_total'     =>number_format($rs_item->fields['sub_total'],0,'',''),
                    'status_item'   =>($rs_item->fields['status_item'] == 2) ? 'reguler' : 'urgent'
                    );
            
            $rs_item->MoveNext();
        }
    }
    
    $tpl->assign(array(
						'VFROM'     => $from,
						'VMOD'      => $vmod,
                        'IS_LOG'    => $is_log,
						'LIST'      => $base->getLang('Edit Purchase Request'),
						'TGL'       => $base->getLang('Tanggal'),
						'RUANG'     => $base->getLang('Ruangan Pemesan'),
						'SID'       => MYSID,
						'NAMA_OBAT' => $base->getLang('Nama Obat'),
						'KODE_OBAT' => $base->getLang('Kode Obat'),
						'JUMLAH'    => $base->getLang('Jumlah'),
						'Subtotal'  => $base->getlang('Subtotal'),
						'VTOTAL'    => number_format($rs->fields['total'],0,',','.'),//nilai total dengan format desimal utk view
						'VTOT'      => number_format($rs->fields['total'],0,'',''),        //nilai total tanpa desimal (menghindari perbedaan format decimal di DB)
						'NAMA'      => $base->getLang('Nama Pasien'),
						'SAT'       => $base->getLang('Satuan'),
						'KET'       => $base->getLang('Keterangan'),
						'INSERT'    => $base->getLang('Insert To List'),
						'TURN_OFF'  => "disabled='disabled'",
						'Cancel Purchase Request'=> $base->getLang('Cancel Purchase Request'),
						'OFF'       => "",
						'HIDE'      => "",
						'SHOW'      => "",
						//'VRUANG' => $rs->getMenu2('kode_gk',$this->get_var('kode_gk', $_SESSION['userdata']->ruang),true,false,0,'class="textbox" onChange="berubah(this.value);"'),
						'VRUANG'    => $list_ruang,
						//'VGK' => $rss->getMenu2('kode_gk',$this->get_var('kode_gb'),false,false,0,'class="textbox"'),
						'VKET'      => $rs->fields['keterangan'],
						'NORM'      => $base->getLang('No RM'),
						'VPO'       => $rs->fields['kode_po'],
						'VKODE_SPBGK' =>$rs->fields['kode_spbgk'],
						'ERR'   	=> $errmsg,
						'NUMVAL' 	=> $rs_item->RecordCount(),
						/*
						'GK'     	=> $base->getLang('Gudang Asal'),
						'KODE_PESAN'=> 'Kode Pemesan',
						'VKODE_PESAN'=> $this->get_var('kode_pesan'),
						'IS_FARMASI'=> $base->getLang('Tujuan'),
						'NONE'		=> $none,
						'NS'		=> $ns,
						'IT'		=> $it,
						'IF'		=> $if,
						*/
						'VKODE_BRG' =>'',
						'VKODE_SUPP'=>'',
						'VBANYAK'   =>'',
						'VHARGA_DASAR'=>'',
						'PILIH'     =>'',
						'VNOTE'     =>'',
						'VEDIT'     => 1,
						'VCMD'      => $this->get_var('act'),
						'VNAMA_BRG' => '',
						'VNAMA_SUPP'=> '',
						'List_Barang_Pesanan'=>$base->getlang('List Barang Pesanan'),
						'Action'    =>$base->getlang('Action'),
						'Kode_Item' =>$base->getlang('Kode Item'),
						'Supplier'  =>$base->getlang('Supplier'),
						'Nama_Item' =>$base->getlang('Nama Item'),
						'Nama_Supp' =>$base->getlang('Supplier'),
						'Jumlah'    =>$base->getlang('Jumlah'),
						'Satuan'    =>$base->getlang('Satuan'),
						'Pesan Item'=>$base->getlang('Simpan Perubahan'),
						'Harga_Dasar'=>$base->getlang('Harga Dasar'),
						'Pilihan_Item'=>$base->getlang('Pilihan Item')
    	));
        
			if($rs->fields['is_closed']=="t")
			{
					$tpl->assign('YES',"checked='checked'");
					$tpl->assign('NO','');
			}
			else
			{
					$tpl->assign('YES','');
					$tpl->assign('NO',"checked='checked'");
			}
			
			$sql = "SELECT satuan,kode_satuan FROM mst_satuan ORDER BY satuan";
    	$rs  = $base->dbquery($sql);
    	$tpl->assign('CBSAT',$rs->getMenu2('kode_satuan','',false,false,0,'class="textbox"'));
        

    	$this->fill_date_options($base,$tpl);      
          //var_dump($this->get_var('tutup'));
     
    $akses = $base->dbGetOne("SELECT create_id FROM spb_gudang_kecil WHERE kode_spbgk='$id' AND create_id =".$_SESSION['userdata']->pid);
    
    if((($akses!='') OR ($_SESSION['userdata']->is_admin=='t')) AND ($this->get_var('act')=='actedit'))
        $tpl->assign('HIDE2',"");
    else
        $tpl->assign('HIDE2',"style='display:none;'");
              
    $this->tpl = $tpl;
  }/*}}}*/

  /**
   * fungsi untuk mengedit keterangan di PR yang sudah di approve
   * by cv 16 April 2015
  */
  function sub_act_edit_ket_pr($base)/**{{{*/
  {
    $kode_spbgk = $this->get_var('kode_spbgk');
    $is_log     = $this->get_var('is_log');
    $from       = $this->get_var('from');
    $keterangan = $this->get_var('keterangan');
    
    if($from=='depo')
		$vmod = 'depo_purchasing';
	else
		$vmod = 'farmasi_purchasing';
  
    if($kode_spbgk != '')
    {
        $base->db->beginTrans();
        $base->dbQuery($this->sql_lock);
        
        $ok  = $base->dbquery("UPDATE spb_gudang_kecil SET keterangan='".$keterangan."' WHERE kode_spbgk='{$kode_spbgk}'");
                    
        if($ok)
        {
            $base->db->commitTrans();
            //$base->db->rollbackTrans();
            unset($_SESSION['input_brg']);
            echo "<script language='javascript'>
                        window.alert('Data Purchase Request telah update.');
                        location.replace('?mod=".$vmod."&cmd=list_pr&from=".$from."&is_log=".$is_log."&".MYSID."');         
                  </script>";
        }
        else
        {
            $base->db->rollbackTrans();
            echo "<script language='javascript'>
                        window.alert('Data Purchase Request gagal update.');
                        location.replace('?mod=".$vmod."&cmd=edit_list&act=actedit&id=".$kode_spbgk."&from=".$from."&is_log=".$is_log."&".MYSID."');         
                  </script>";
        }        
    }
    else
    {
        echo "<script language='javascript'>
                    window.alert('Data Purchase Request gagal update.');
                    location.replace('?mod=".$vmod."&cmd=edit_list&act=actedit&id=".$kode_spbgk."&from=".$from."&is_log=".$is_log."&".MYSID."');         
              </script>";
    }
  }/*}}}*/
  
  function sub_pesan_pr($base)/**{{{*/
  {
      $tpl = $base->_get_tpl('farmasi_purchasing_new_rev.html');
      $tpl->defineDynamicBlock('row');
       if($_SESSION['userdata']->pid == 1) $base->db->debug = true;
      $is_log     = $this->get_var('is_log');
      $from       = $this->get_var('from');
      $act        = $this->get_var('act');
      $is_rop     = $this->get_var('is_rop');
      $kode_spbgk = $this->get_var('id');  	
      $kode_po    = $this->get_var('kode_po');
      $is_inpatient = $this->get_var('is_inpatient');
      $is_aset = $this->get_var('is_aset');
      // if($this->S['userdata']->pid!='1'){
      //     die("<script language='javascript'>
      //               window.alert('Proses Pembuatan PR belum bisa digunakan karena ada penyesuaian approval PR.');
      //               location.replace('?mod=farmasi_purchasing&cmd=list_pr&is_log=$is_log&from=$from');         
      //      </script>");
      // }
      
	  if($from=='depo')
      {
        $vmod = 'depo_purchasing';
      }
  		  
	  else
      {
	      //      $vmod = 'farmasi_purchasing';
	      $vmod = $this->get_var('mod');
      }
      $url = '?mod=depo_purchasing&cmd=pesan_pr&act=act_pesan&is_log=&is_inpatient='.$is_inpatient.'&is_aset='.$is_aset.'&mode=amprah&from='.$from.'&kode_gk=';	  
      
      $_gudang_person = $base->dbgetOne("SELECT gudang FROM web_users WHERE pid = ".$_SESSION['userdata']->pid);
	  $_gudang_person_arr = ($_gudang_person != '') ? unserialize($_gudang_person) : array();
	  
      $_gudang_person_in = implode(',', $_gudang_person_arr);
      
      if($_SESSION['userdata']->is_admin == 't') // admin
          $_addsql = "";
      else
          $_addsql = ($_gudang_person_in != '') ? " AND a.kode_otoritas_d IN (".$_gudang_person_in.") " : " AND 1=2"; 
      
      $_addsql .= ($is_log=='t')?" AND kode_otoritas_d=2":" AND is_farmasi='t' AND is_inpatient = '$is_inpatient'";
   	    
      $sql_ruang = "SELECT otoritas_d AS nama_ruang, kode_otoritas_d AS kode_ruang 
                    FROM mst_otoritas_d a 
                    WHERE ((kode_otoritas = 1 {$_addsql}) AND is_req_gudang IS TRUE) 
                    ORDER BY otoritas_d";
      $rs_ruang  = $base->dbQuery($sql_ruang);
	     

      // $judul = ($is_log == 't') ? ($is_aset == 't') ? ' Logistik Asset' : ' Logistik Umum' : 'Obat/Alkes';
      $judul = ($is_log == 't') ? 'Logistik Umum' : 'Obat/Alkes';
      if ($is_log != 't') $judul .= ' ' . ($is_inpatient == 't' ? 'Rawat Inap' : 'Rawat Jalan');

      $is_bayangan = $this->get_var('is_bayangan', 'f');
      $sql_pr = "SELECT 'PR' AS name, 'f' AS id UNION ALL SELECT 'PR Bayangan' AS name, 't' AS id ORDER BY id";
      $sql_pr = "SELECT 'PR' AS name, 'f' AS id ORDER BY id";
      $rs_pr = $base->dbQuery($sql_pr);

      if ($is_log=='t'){
        $sql_kate_brg = "select kel_brg, karakter_kode_brg from mst_kel_brg where is_log='t'
      ORDER BY kel_brg";
      } else {
        $sql_kate_brg = "select kel_brg, karakter_kode_brg from mst_kel_brg where is_log is not true ORDER BY kel_brg";
      }
      $rs_kate_brg = $base->dbQuery($sql_kate_brg);
      $mstprefix = '<option value=""></option>';
      foreach((array) $rs_kate_brg->GetArray() as $kate_brg) $mstprefix .= '<option value="'.$kate_brg['karakter_kode_brg'].'">'.$kate_brg['kel_brg'].'</option>';
      // $mstprefix = $rs_kate_brg->getMenu2('kate_brg','',true,0,true,'class="textbox" id="kate_brg" '.$kate_readonly);

			$hide_po = ($base->dbGetOne("SELECT {$this->S['userdata']->pid} IN (SELECT pid FROM auth WHERE autgid = 93)") == 't')
				&& ($base->dbGetOne("SELECT TRUE FROM spb_gudang_besar_d WHERE nomorpr_d ~* '{$kode_spbgk}' LIMIT 1") != 't');
      $tpl->assign(array(
            'MSTPREFIX'     => $mstprefix,
            'LIST'          => $base->getLang('Permintaan Pembelian '.$judul.' Baru'),
            'Tanggal'       => $base->getLang('Tanggal'),
            'VTGL'          => date('d-m-Y'),
            'Ruang Peminta' => $base->getLang('Ruang Peminta'),
            //'VRUANG'        => $rs_ruang->getMenu2('kode_gk',$this->get_var('kode_gk',''),true,false,0,'class="textbox" id="kode_gk" onchange="window.location.replace(\''.$url.'\'+this.value)"'),
      	    'VIS_ROP'       => $is_rop,
	    'VRUANG'        => $rs_ruang->getMenu2('kode_gk',$this->get_var('kode_gk',''),false,false,0,'class="textbox" id="kode_gk"'),
            'VPR'           => $rs_pr->GetMenu2('is_bayangan', $is_bayangan, false, false, 0, 'class="textbox" id="is_bayangan"'),
            'Keterangan'    => $base->getLang('Keterangan'),
            'VKET'          => "",
            'Kode Item'     => $base->getLang('Kode Item'),
            'Nama Item'     => $base->getLang('Nama Item'),
            'Nama Supplier' => $base->getLang('Nama Supplier'),
            'Satuan'        => $base->getLang('Satuan'),
            'Jumlah'        => ($is_rop == 'yes') ? $base->getLang('Jumlah EOQ'): $base->getLang('Jumlah'),
            'Action'        => $base->getLang('Action'),
            'Tambah Item'   => $base->getLang('Tambah Item'),
            'Back'          => $base->getLang('Back'),
            'Pesan Item'    => $base->getLang('Pesan Item'),
            'Cancel PR'     => $base->getLang('Cancel Permintaan Pembelian'),
            'VMOD'          => $vmod,
			'VFROM'         => $from,
            'IS_LOG'        => $is_log,
            'VNONE_ROP'     => ($is_rop == 'yes') ? 'none' : '',
            'VSHOW_ROP'     => ($is_rop == 'yes') ? '' : 'none',
            'HIDE'          => "style='display: none;'",
            'HIDE1'         => "style='display: none;'",
            'HIDE2'         => "",
            'DISABLE'       => "",
            'VCMD'          => ($act=='act_pesan')?"act_pesan_pr":"actedit_pr",
            'VKODE_SPBGK'   => $kode_spbgk,
            'VKODE_PO'      => $kode_po,
            'VJUM_PR'       => '0',
            'none_log'=> $is_log == 't' ? 'none' : '',
		'DISPKET'       => "none",//cv 160415
            'VIS_INPATIENT' => $is_inpatient,
            'VIS_ASET' => $is_aset,
            'sequence'      => $base->dbGetOne("SELECT NEXTVAL('mst_barang_mbid_seq')"),
						'HIDE_PO' => $hide_po ? '' : 'hidden',
						'DISP_ADMIN' => $this->S['userdata']->pid == 1 ? '' : 'hidden',
      ));
      

			$more_data = array();
      if($act=='actedit') {
         /* 
	 $sql = "SELECT a.kode_po_d, a.kode_spbgk,a.kode_brg, b.nama_brg, a.status_item, a.kode_satuan, 
                         a.harga_dasar, a.banyak, a.sub_total, a.kode_supp, d.nama_supp, 
                         c.status, c.kode_gk, c.keterangan, c.tgl_spbgk
                  FROM spb_gudang_kecil_d a 
                          INNER JOIN mst_barang b ON b.kode_brg = a.kode_brg  
                          INNER JOIN spb_gudang_kecil c ON c.kode_spbgk=a.kode_spbgk
                          LEFT JOIN mst_supplier d ON d.kode_supp = a.kode_supp
                  WHERE a.kode_spbgk ='".$kode_spbgk."'
                  ORDER BY b.nama_brg";
	  */
	  //New QRY by cv 17-12-14, nambh sisa_stok
          $sql = "SELECT a.kode_po_d, a.kode_spbgk,a.kode_brg, COALESCE(b.nama_brg, a.nama_barang) AS nama_brg,
							a.status_item, a.kode_satuan, 
              a.harga_dasar, a.banyak, a.sub_total, a.kode_supp, d.nama_supp, 
              c.status, c.kode_gk, c.keterangan, c.tgl_spbgk
              --,COALESCE(ss.volume_sisa,0) as sisa_stok
              , get_item_qty(a.kode_brg, c.kode_gk_tujuan::INTEGER, a.kode_satuan, DATE(NOW())) AS sisa_stok
              , a.stok_min, a.stok_max,a.keterangan_detail_pr
							, a.discount_persen, a.kode_satuan_awal, a.alasan_pembelian, c.is_bayangan, a.prefix_kode_brg
							, a.is_approve, a.stop_id, e.apidd_app_type
							, f.kode_spbgb_d
						FROM spb_gudang_kecil_d a 
            LEFT JOIN mst_barang b ON b.kode_brg = a.kode_brg
						INNER JOIN spb_gudang_kecil c ON c.kode_spbgk=a.kode_spbgk
            /*
						LEFT JOIN (SELECT gt.kode_brg, gt.kode_gk,
								SUM(CASE WHEN date(gt.reff_date) <= date(now()) THEN 0 ELSE (gt.vol*bs.isikecil) END) AS volume_sisa
							FROM gl_transdetail gt 
							INNER JOIN barang_satuan bs ON (bs.kode_brg=gt.kode_brg AND bs.kode_satuan=gt.kode_satuan)
							WHERE gt.kode_brg IS NOT NULL AND gt.kode_gk IS NOT NULL AND gt.vol IS NOT NULL 
								AND gt.reff_date IS NOT NULL AND gt.kode_satuan IS NOT NULL
								AND gt.gttid IS NOT NULL
							GROUP BY gt.kode_brg,gt.kode_gk
						) ss ON ss.kode_brg = b.kode_brg AND ss.kode_gk = c.kode_gk
            */
            LEFT JOIN mst_supplier d ON d.kode_supp = a.kode_supp
						LEFT JOIN LATERAL (
							SELECT ea.apidd_app_type FROM approval_proses_d ea
							WHERE ea.nomorpr_d = a.kode_spbgk_d
							ORDER BY apidd DESC
							LIMIT 1
						) e ON TRUE
						LEFT JOIN spb_gudang_besar_d f ON a.kode_spbgk_d = f.nomorpr_d AND a.kode_brg = f.kode_brg
					WHERE a.kode_spbgk ='".$kode_spbgk."'
					ORDER BY b.nama_brg";
			
			// $this->myprint_r($sql);
          
          $rs = $base->dbQuery($sql);
          $rs_ruang->moveFirst();
          if($rs->recordCount()<1)
              $tpl->assign('row',"<tr><td colspan='12'>".$base->getLang('Data tidak ditemukan')."</td></tr>");
          
          $rs_pr->MoveFirst();
          if(($rs->fields['status']=='2') OR ($rs->fields['status']=='1'))
          {
              $tpl->assign(array(
                    'LIST'       => $base->getLang('Edit Permintaan Pembelian')." [".$rs->fields['kode_spbgk']."]",
                    'HIDE'       => "",
                    'HIDE1'      => "",
                    'HIDE2'      => "",
                    'DISABLE'    => "",
                    'VRUANG'     => $rs_ruang->getMenu2('kode_gk',$rs->fields['kode_gk'],true,false,0,'class="textbox" id="kode_gk"'),
                    'VKET'       => $rs->fields['keterangan'],
                    'VTGL'       => date('d-m-Y',strtotime($rs->fields['tgl_spbgk'])),
                    'VNONE_ROP'     => ($is_rop == 'yes') ? 'none' : '',
            'VSHOW_ROP'     => ($is_rop == 'yes') ? '' : 'none',
                    'Pesan Item' => $base->getLang('Update Item'),
                    'VJUM_PR'    => $rs->recordCount(),
					'DISPKET'    => "none",//cv 160415
                    'VPR'        => $rs_pr->getMenu2('is_bayangan', $rs->fields['is_bayangan'], false, false, 0, 'class="textbox" id="is_bayangan"'),
              ));
          }
          else
          {
              $tpl->assign(array(
                    'LIST'       => $base->getLang('Edit Permintaan Pembelian')." [".$rs->fields['kode_spbgk']."]",

                    'HIDE'       => "style='display:none;'",
                    'HIDE1'      => "",
                    'HIDE2'      => "style='display:none;'",
                    'VNONE_ROP'     => ($is_rop == 'yes') ? 'none' : '',
            'VSHOW_ROP'     => ($is_rop == 'yes') ? '' : 'none',
                    'DISABLE'    => "disabled='disabled'",
                    'VRUANG'     => $rs_ruang->getMenu2('kode_gk',$rs->fields['kode_gk'],false,false,0,'class="textbox" id="kode_gk" {DISABLE}'),
                    'VKET'       => $rs->fields['keterangan'],
                    'VTGL'       => date('d-m-Y',strtotime($rs->fields['tgl_spbgk'])),
			'DISPKET'    => "",//cv 160415
                    'VPR'        => $rs_pr->getMenu2('is_bayangan', $rs->fields['is_bayangan'], false, false, 0, 'class="textbox" id="is_bayangan"'),
              ));
          }

          while(!$rs->EOF)
          {
							$data  = $rs; //biar ga error
							if ($rs->fields['keterangan_detail_pr'] != '')
							{
								$data = json_decode($rs->fields['keterangan_detail_pr']);
							}
              $tpl->assignDynamic('row',array(
								'kode_po_d'   => $rs->fields['kode_po_d'],  
								'kode_brg'    => $rs->fields['kode_brg'],
								'nama_brg'    => addslashes($rs->fields['nama_brg']),
								'kode_satuan' => addslashes($rs->fields['kode_satuan']),
								'nama_supp'   => $rs->fields['nama_supp'],
								'kode_supp'   => $rs->fields['kode_supp'],
								'harga'       => $rs->fields['harga_dasar'],
								'status_item' => ($rs->fields['status_item']=='1')?"urgent":"reguler",
								'jumlah'      => $rs->fields['banyak'],
								//'sisa_stok'   => $rs->fields['sisa_stok'].' ('.$rs->fields['kode_satuan_awal'].')',//add cv      
								'sisa_stok'   => $data->saldo_gk,
								'min'   => $rs->fields['stok_min'],//add cv      
								'max'   => $rs->fields['stok_max'],//add cv      
								'disc_persen'   => str_replace(".00","",$rs->fields['discount_persen']),//add cv      
								'kode_satuan_ori'   => $rs->fields['kode_satuan_awal'],//add cv      
								'saldo' => $data->saldo,
								'saldo_expired' => $data->saldo_expired,
								'usage' => $data->usage,
								'max_usage' => $data->max_usage,
								'fre' => $data->fre,
								'usage_31' => $data->usage_31,
								'po' => $data->po,
								'pr' => $data->pr,
								'alasan_pembelian'   =>  ($rs->fields['stop_id'] == '' && $rs->fields['is_approve'] != 't') ? $rs->fields['alasan_pembelian'] : 'STOP',
								'saldo_ins_farmasi'   => $data->saldo_ins_farmasi, # myTask : print PR
								'prefix_kode_brg'   => $rs->fields['prefix_kode_brg'],
								'kode_spbgb_d'=> $rs->fields['kode_spbgb_d'],
								'bgcolor'=> !empty($rs->fields['kode_spbgb_d']) ? '#a1d658' : '',
              ));

							$more_data[] = array(
								'is_stop' => $rs->fields['stop_id'] <> '' && $rs->fields['is_approve'] == 't',
								'apidd_app_type' => $rs->fields['apidd_app_type'],
							);
              $tpl->parseConcatDynamic('row');
              $rs->movenext();
          }
      } elseif ($from == 'amprah') {
        $addJOIN = $is_log == 't' ? "AND f.is_log = 't'" : "AND f.is_log != 't'";
        $sql = "SELECT b.keterangan, b.kode_gk_tujuan, a.kode_po_d, a.kode_brg, c.nama_brg, a.kode_satuan,
                  (CASE WHEN g.os_id IS NULL THEN c.harga_beli ELSE g.harga END) AS harga_dasar, a.status_item, a.banyak,
                  -- COALESCE(ss.volume_sisa, 0) AS sisa_stok,
                  get_item_qty(a.kode_brg, b.kode_gk_tujuan::INTEGER, a.kode_satuan, DATE(NOW())) AS sisa_stok,
                  c.kode_satuan AS kode_satuan_awal, 0 AS stok_min, 0 AS stok_max,
                  (CASE WHEN g.os_id IS NULL THEN 0 ELSE g.disc_persen END) diskon_persen
                FROM spb_gudang_kecil_d a
                INNER JOIN spb_gudang_kecil b ON b.kode_spbgk = a.kode_spbgk
                INNER JOIN mst_barang c ON c.kode_brg = a.kode_brg
                INNER JOIN mst_golongan f ON f.kode_golongan = c.kode_golbrg $addJOIN
                /*
                LEFT JOIN (SELECT gt.kode_brg, gt.kode_gk,
                    SUM(CASE WHEN DATE(gt.reff_date) <= DATE(NOW()) THEN 0 ELSE gt.vol * bs.isikecil END) AS volume_sisa
                  FROM gl_transdetail gt
                  INNER JOIN barang_satuan bs ON bs.kode_brg = gt.kode_brg AND bs.kode_satuan = gt.kode_satuan
                  WHERE gt.kode_brg IS NOT NULL AND gt.kode_gk IS NOT NULL AND gt.vol IS NOT NULL AND gt.reff_date IS NOT NULL
                    AND gt.kode_satuan IS NOT NULL AND gt.gttid IS NOT NULL
                  GROUP BY gt.kode_brg, gt.kode_gk) ss ON ss.kode_brg = a.kode_brg AND ss.kode_gk = b.kode_gk_tujuan
                */
                LEFT JOIN obatsupplier g ON c.kode_brg = g.kode_brg AND g.is_supplier_utama IS TRUE
                WHERE a.kode_spbgk = '$kode_spbgk'
                ORDER BY a.kode_po_d";
        $rs = $base->dbQuery($sql);

        if ($rs->EOF)
          $tpl->assign('row', "");

        $sql_ruang = "SELECT otoritas_d AS nama_ruang, kode_otoritas_d AS kode_ruang FROM mst_otoritas_d a WHERE kode_otoritas=1 {$_addsql} ORDER BY otoritas_d";
        $rs_ruang  = $base->dbQuery($sql_ruang);

        $tpl->assign(array(
          'VRUANG'    => $rs_ruang->getMenu2('kode_gk', $rs->fields['kode_gk_tujuan'], true, false, 0, 'class="textbox" id="kode_gk"'),
          'VKET'      => $rs->fields['keterangan'],
        ));

        while (!$rs->EOF) {
          $tpl->assignDynamic('row', array(
            'kode_po_d'       => $rs->fields['kode_po_d'],
            'kode_brg'        => $rs->fields['kode_brg'],
            'VNONE_ROP'     => ($is_rop == 'yes') ? 'none' : '',
            'VSHOW_ROP'     => ($is_rop == 'yes') ? '' : 'none',
            'nama_brg'        => addslashes($rs->fields['nama_brg']),
            'kode_satuan'     => addslashes($rs->fields['kode_satuan']),
            'harga'           => $rs->fields['harga_dasar'],
            'status_item'     => $rs->fields['status_item'] == '1' ? "urgent" : "reguler",
            'jumlah'          => $rs->fields['banyak'],
            'sisa_stok'       => number_format($rs->fields['sisa_stok'],0,',','.').' ('.$rs->fields['kode_satuan_awal'].')',
            'min'             => $rs->fields['stok_min'] == '' ? '0'.' ('.$rs->fields['kode_satuan_awal'].')' : $rs->fields['stok_min'].' ('.$rs->fields['kode_satuan_awal'].')',
            'max'             => $rs->fields['stok_max'] == '' ? '0'.' ('.$rs->fields['kode_satuan_awal'].')' : $rs->fields['stok_max'].' ('.$rs->fields['kode_satuan_awal'].')',
	    'disc_persen'     => str_replace(".00", "", $rs->fields['diskon_persen']),
	    'fre' => $data->fre,
            'usage_31' => $data->usage_31,
            'usage' => $data->usage,
            'max_usage' => $data->max_usage,
            'po' => $data->po,
	    'pr' => $data->pr,
	    'alasan_pembelian'   => $rs->fields['alasan_pembelian'],
            'kode_satuan_ori' => $rs->fields['kode_satuan_awal'],
          ));

          $tpl->parseConcatDynamic('row');
          $rs->movenext();
        }
      } elseif($is_rop == 'yes') {
         $sql = "SELECT 
                        -1 as kode_po_d,
                        a.kode_brg,
                        a.nama_brg,
                        a.kode_satuan,
                        (CASE WHEN g.os_id IS NULL THEN a.harga_beli ELSE a.harga_dasar END) AS harga_dasar,
                        2 as status_item,
                        0 as banyak,
                        0 as sisa_stok,
                        0 as stok_min,
                        0 as stok_max,
                        0 as diskon_persen,
                        a.kode_satuan as kode_satuan_awal,b.thrid,
                        c.eoq,c.eoq_rev
                FROM mst_barang a
                JOIN history_rop b on (a.kode_brg =b.kode_brg AND b.input_pr = 't' and b.create_id = '".$_SESSION['userdata']->pid."' and periode_pesan is null AND a.is_logistik = '".$this->get_var('is_log')."')
                JOIN mst_barang_rop_eoq c on (a.kode_brg = c.kode_brg)
                LEFT JOIN obatsupplier g ON a.kode_brg = g.kode_brg AND g.is_supplier_utama IS TRUE
               
                
                ";
          $rs  = $base->dbQuery($sql);
          if ($rs->EOF)
          $tpl->assign('row', "");





           while (!$rs->EOF) {

             $data = $rs;
             if ($rs->fields['keterangan_detail_pr'] != '')
             {
               $data = json_decode($rs->fields['keterangan_detail_pr']);
             }

          $tpl->assignDynamic('row', array(
            'kode_po_d'       => $rs->fields['kode_po_d'],
            'kode_brg'        => $rs->fields['kode_brg'],
            'nama_brg'        => addslashes($rs->fields['nama_brg']),
            'kode_satuan'     => addslashes($rs->fields['kode_satuan']),
            'harga'           => $rs->fields['harga_dasar'],
            'VNONE_ROP'     => ($is_rop == 'yes') ? 'none' : '',
            'VSHOW_ROP'     => ($is_rop == 'yes') ? '' : 'none',
            'status_item'     => $rs->fields['status_item'] == '1' ? "urgent" : "reguler",
            'jumlah'          => $rs->fields['banyak'],
            //'sisa_stok'       => ($rs->fields['eoq_rev']!= '' ) ? $rs->fields['eoq_rev'] : $rs->fields['eoq'],//$rs->fields['sisa_stok'].' ('.$rs->fields['kode_satuan_awal'].')',
            'sisa_stok'       => $data->saldo_gk,
            'min'             => $rs->fields['stok_min'] == '' ? '0'.' ('.$rs->fields['kode_satuan_awal'].')' : $rs->fields['stok_min'].' ('.$rs->fields['kode_satuan_awal'].')',
            'max'             => $rs->fields['stok_max'] == '' ? '0'.' ('.$rs->fields['kode_satuan_awal'].')' : $rs->fields['stok_max'].' ('.$rs->fields['kode_satuan_awal'].')',
            'disc_persen'     => str_replace(".00", "", $rs->fields['diskon_persen']),
            'kode_satuan_ori' => $rs->fields['kode_satuan_awal'],
            'VTHRID'          => $rs->fields['thrid'],
            'fre'             => $data->fre, 
            'usage'             => $data->usage, 
            'max_usage'             => $data->max_usage, 
            'saldo'             => $data->saldo, 
            'saldo_expired'             => $data->saldo_expired, 
          ));

          $tpl->parseConcatDynamic('row');
          $rs->movenext();
        }
      }	else {
				$tpl->assign(array('row'=>'','HIDE1' =>"style='display:none;'"));
      }

			$tpl->assign(array(
				'MORE_DATA' => base64_encode(json_encode($more_data)),
			));

			if ($kode_po != '') {
				$kode_trans = $base->dbGetOne("SELECT kode_trans FROM spb_gudang_kecil WHERE kode_po = $kode_po");
				if ( $kode_trans != '') {
					$tpl->assign(array(
						'HIDE2' => "style='display: none;'",
						'HIDE' => "style='display: none;'",
					));
				}
			}

      $this->tpl = $tpl;
      
  }  /*}}}*/
    	
  function sub_pesan($base)/*{{{*/
  {

		$tpl = $base->_get_tpl('farmasi_purchasing_new.html');
		$tpl->defineDynamicBlock('row');
		$errmsg = $this->page_msg;
        $is_log = $this->get_var('is_log');
		$numitem = 0;
	
		$from = $this->get_var('from');
		
		if($from=='depo')
			$vmod = 'depo_purchasing';
		else
			$vmod = 'farmasi_purchasing';
	
		$tpl->assign(array(
				'VMOD'       => $vmod,
				'VFROM'       => $from,
		));
		
		if ($this->get_var('inp') == '')
		{
			$_SESSION['input_brg'] = array();
  		$tpl->assign('row','');
		}
		else
		{
        $num = @intval($this->get_var('num'));
  		if ($this->get_var('inp') == 'remove')
			{   
            if (is_array($_SESSION['input_brg']))
      			unset($_SESSION['input_brg'][$num]);
  		}
			else if($this->get_var('inp') == 'Update')
			{   
					$_SESSION['input_brg'][$num]['kode_brg']      = $this->get_var('kode_brg');
					$_SESSION['input_brg'][$num]['banyak']        = $this->get_var('banyak');
					$_SESSION['input_brg'][$num]['nama_brg']      = $this->get_var('nama_brg');
					$_SESSION['input_brg'][$num]['kode_satuan']   = $this->get_var('kode_satuan');
					$_SESSION['input_brg'][$num]['note']          = $this->get_var('note');
					$_SESSION['input_brg'][$num]['kode_supp']     = $this->get_var('kd_supp');
					$_SESSION['input_brg'][$num]['nama_supp']     = $this->get_var('nama_supp');
					$_SESSION['input_brg'][$num]['harga_dasar']   = $this->get_var('harga_dasar');                
					$_SESSION['input_brg'][$num]['sub_total']     = $this->get_var('harga_dasar') * $this->get_var('banyak');
					$_SESSION['input_brg'][$num]['status_item']   = trim($this->get_var('status_item'));
			}
  		elseif ($this->get_var('editItem') == '') 
		{
   		//init new value to session
       		$data = array();
       		$data['kode_brg']    	= $this->get_var('kode_brg');
       		$data['banyak']      	= @intval($this->get_var('banyak',0));
       		$data['nama_brg']    	= $this->get_var('nama_brg');			
			$data['kode_satuan']    = $this->get_var('kode_satuan');
			$data['note']           = $this->get_var('note');
			$data['kode_supp']      = $this->get_var('kd_supp');
            $data['nama_supp']      = $this->get_var('nama_supp');
			$data['harga_dasar']    = $this->get_var('harga_dasar');
            $data['sub_total']      = $this->get_var('harga_dasar') * $this->get_var('banyak');
			$data['status_item']    = trim($this->get_var('status_item'));
            
			if (@intval($data['banyak']) <=0) 
				$errmsg .= '\nError: Jumlah pemesanan harus berupa angka positif.';    
            
            if ($this->_duplicate_record($this->get_var('kode_brg'),$this->get_var('kd_supp')))
                $errmsg .= '\nWarning: Data yang sama telah berada dalam list.';
            				
   			$regpid = @intval($this->get_var('regpid',-1));
   			if ($regpid > 0)
				{
     			$data['regpid']      = $regpid;
     			$sqlx = "SELECT myconcats(a.name_real,a.name_marga) AS nama,a.pid,a.sex 
										FROM person a,regpatient b,department c 
										WHERE a.pid=b.pid AND b.regpid='$regpid' AND b.current_dept_nr=c.did AND c.dept_code='RI'";
     			$rs = $base->dbquery("SELECT myconcats(a.name_real,a.name_marga) AS nama,a.pid,a.sex 
																FROM person a,regpatient b,department c 
																WHERE a.pid=b.pid AND b.regpid='$regpid' AND b.current_dept_nr=c.did AND c.dept_code='RI'");
     			$data['nama_pasien'] = $rs->fields['nama'];
     			$data['pid'] = $rs->fields['pid'];
     			$data['sex'] = $rs->fields['sex'];
     			if ($data['pid'] == '') 
     				$errmsg .= '\\nError: '.$sqlx.' Patient not found';
   			}
        if ($errmsg == '')//valid
            $_SESSION['input_brg'][] = $data;
  		}     
  		//loop through session data, 
  		$j     = 0;
        $total = 0;
   		foreach ($_SESSION['input_brg'] as $k=>$v){
    		$j++;
            $total += $v['sub_total'];
    		$numitem++;
            
    		$tpl->assignDynamic('row', array(
						'VNORM'     => $j,
						//'VPAS'      => $VPAS,
						'VKODE'     => $v['kode_brg'],
						'VITEM'     => $v['nama_brg'],
						'VSUPP'     => $v['nama_supp'], 
						'VJUMLAH'   => $v['banyak'],
						'VSUBTOTAL' => number_format($v['sub_total'],0,',','.'),
						'VNUM'      => $k,
						'VSAT'      => $v['kode_satuan'],
						'VNOTE'     => $v['note'],
						'KS'	    => $v['kode_supp'],
						'VHD'	    => number_format($v['harga_dasar'],0,',','.'),
						'HD'	    => $v['harga_dasar'],
						'VSTAT'     => strtoupper($v['status_item']),
						'BTN_REMOVE'=> "<a href='#'><img border='0' src='images/mark1.gif' title='Delete Item' onClick=\"remove_item($k);\"/></a>",
						'BTN_EDIT'  => "<a href='#'><img border='0' src='images/icns/edit.gif' title='Edit Item' onClick=\"edit_item($k);\"/></a>"
    		));
    		$tpl->parseConcatDynamic('row');
  		}
        
  		if (count($_SESSION['input_brg']) == 0){
    		$tpl->assign('row','');
  		}
	}
    
	$sql = "SELECT nama_ruang,kode_ruang FROM v_ruang where is_show='t' order by lower(nama_ruang),kode_ruang";
    $rs  = $base->dbquery($sql);	

	$tpl->assign(array(
			'LIST'      => ($this->get_var('act')=='act_pesan')?$base->getLang('New Purchase Request'):$base->getLang('Edit Purchase Request'),
			'TGL'       => $base->getLang('Tanggal'),
			'DOK'       => $base->getLang('Dokter'),
			'RUANG'     => $base->getLang('Ruangan Pemesan'),
			'SID'       => MYSID,
			'NAMA_OBAT' => $base->getLang('Nama Obat'),
			'KODE_OBAT' => $base->getLang('Kode Obat'),
			'JUMLAH'    => $base->getLang('Jumlah'),
			'Subtotal'  => $base->getlang('Subtotal'),
			'VTOTAL'    => number_format($total,0,',','.'),//nilai total dengan format desimal utk view
			'VTOT'      => $total,        //nilai total tanpa desimal (menghindari perbedaan format decimal di DB)
			'NAMA'      => $base->getLang('Nama Pasien'),
			'SAT'       => $base->getLang('Satuan'),
			'KET'       => $base->getLang('Keterangan'),
			'INSERT'    => $base->getLang('Insert To List'),
			'TURN_OFF'  => "disabled='disabled'",
			'Cancel Purchase Request'=> $base->getLang('Cancel Purchase Request'),
			//'VRUANG' => $rs->getMenu2('kode_gk',$this->get_var('kode_gk', $_SESSION['userdata']->ruang),true,false,0,'class="textbox" onChange="berubah(this.value);"'),
			'VRUANG'    => $rs->getMenu2('kode_gk',$this->get_var('kode_gk', $_SESSION['userdata']->ruang),true,false,0,'class="textbox" '),
			//'VGK' => $rss->getMenu2('kode_gk',$this->get_var('kode_gb'),false,false,0,'class="textbox"'),
			'VKET'      => $this->get_var('keterangan'),
			'NORM'      => $base->getLang('No RM'),
			'ERR'   	=> $errmsg,
			'NUMVAL' 	=> $numitem,
			'ID_ITEM'   => $this->get_var('idItem'),
            'IS_LOG'    => $this->get_var('is_log'),
			'OFF'       => "",
			'HIDE'      => "",
			'HIDE1'     => "",
			//'HIDE2'     => ($this->get_var('act')=='act_pesan')?"style='display:none;'":"",
			'VKODE_BRG' =>'',
			'VKODE_SUPP'=>'',
			'VBANYAK'   =>'',
			'VHARGA_DASAR'=>'',
			'PILIH'     =>'',
			'VNOTE'     =>'',
			'VEDIT'     => $this->get_var('edit_data'),
			'VPO'       => $this->get_var('kode_po'),
			'VKODE_SPBGK' =>$this->get_var('kode_spbgk'),
			'VCMD'      => $this->get_var('act'),
			'VNAMA_BRG' => '',
			'VNAMA_SUPP'=> '',
			'List_Barang_Pesanan'=>$base->getlang('List Barang Pesanan'),
			'Action'    =>$base->getlang('Action'),
			'Kode_Item' =>$base->getlang('Kode Item'),
			'Supplier'  =>$base->getlang('Supplier'),
			'Nama_Item' =>$base->getlang('Nama Item'),
			'Nama_Supp' =>$base->getlang('Supplier'),
			'Jumlah'    =>$base->getlang('Jumlah'),
			'Satuan'    =>$base->getlang('Satuan'),
			'Harga_Dasar'=>$base->getlang('Harga Dasar'),
			'Pesan Item'=>($this->get_var('btnpesan')=='')?$base->getlang('Pesan Item'):$base->getlang($this->get_var('btnpesan')),
			'Pilihan_Item'=>$base->getlang('Pilihan Item')  
	));
   
    if($this->get_var('act') == 'actedit')
        $tpl->assign('SHOW','');
    else
        $tpl->assign('SHOW',"style='display: none;'");
     
        
    if($this->get_var('tutup') == 't')
    {
        $tpl->assign('YES',"checked='checked'");
        $tpl->assign('NO','');
    }
    else
    {
        $tpl->assign('YES','');
        $tpl->assign('NO',"checked='checked'");
    }
        
	$this->fill_date_options($base,$tpl);
    
    $tpl->assign("CBSAT","<select name='kode_satuan'></select>");
    $id = intval($this->get_var('idItem'));
    $kode_satuan = $_SESSION['input_brg'][$id]['kode_satuan'];
    $kode_brg    = $_SESSION['input_brg'][$id]['kode_brg'];
    $sql = "SELECT b.satuan, b.kode_satuan 
            FROM barang_satuan a,mst_satuan b 
            WHERE a.kode_satuan=b.kode_satuan AND a.kode_brg='$kode_brg'
            order by b.satuan";
            
	//$sql = "SELECT satuan, kode_satuan FROM mst_satuan WHERE kode_satuan='$kode_satuan'";
	$rs  = $base->dbquery($sql);
	//$tpl->assign('CBSAT',$rs->getMenu2('kode_satuan','',false,false,0,'class="textbox"'));
    
    if($this->get_var('editItem') == 'edit')
    {
        $tpl->assign(array(
        'VKODE_BRG'     =>$_SESSION['input_brg'][$id]['kode_brg'],
        'VKODE_SUPP'    =>$_SESSION['input_brg'][$id]['kode_supp'],
        'VBANYAK'       =>$_SESSION['input_brg'][$id]['banyak'],
        'VNAMA_BRG'     =>$_SESSION['input_brg'][$id]['nama_brg'],
        'VNAMA_SUPP'    =>$_SESSION['input_brg'][$id]['nama_supp'],
        'VHARGA_DASAR'  =>$_SESSION['input_brg'][$id]['harga_dasar'],
        'VNOTE'         =>$_SESSION['input_brg'][$id]['note'],
        'CBSAT'         =>$rs->getMenu2('kode_satuan',$kode_satuan,false,false,0,'class="textbox"'),
        //'CBSAT'         =>"<select calss='textbox' name='kode_satuan'><option value='".$_SESSION['input_brg'][$id]['kode_satuan']."'>".$_SESSION['input_brg'][$id]['kode_satuan']."</option></select>",
        'PILIH'         =>($_SESSION['input_brg'][$id]['status_item'] == 'urgent') ? "selected='selected'" :"",
        'INSERT'        =>'Update',
        'TURN_OFF'      => ''
        ));
    }
	//var_dump($_SESSION['input_brg']);
    $akses = $base->dbGetOne("SELECT create_id FROM spb_gudang_kecil WHERE kode_spbgk='$id' AND create_id =".$_SESSION['userdata']->pid);
    
    if((($akses!='') OR ($_SESSION['userdata']->is_admin=='t')) AND ($this->get_var('act')=='actedit'))
        $tpl->assign('HIDE2',"");
    else
        $tpl->assign('HIDE2',"style='display:none;'");
        
	$this->tpl = $tpl;
  }/*}}}*/

  function sub_get_combo_satuan ($base) /*{{{*/
  {
    $id = $this->get_var('id');

    $sql = "SELECT ''::TEXT AS satuan, ''::TEXT AS kode_satuan UNION ALL SELECT satuan, kode_satuan FROM mst_satuan ORDER BY satuan";
    $rs = $base->dbQuery($sql);

    $data = '<select name="kode_satuan[]" id="kode_satuan_'.$id.'" class="textbox">';
    while (!$rs->EOF)
    {
      $data .= '<option value="'.$rs->fields['kode_satuan'].'">'.$rs->fields['satuan'].'</option>';

      $rs->MoveNext();
    }

    $data .= "</select>";
    echo $data;

    die();
  } /*}}}*/

  function sub_update_sequence ($base) /*{{{*/
  {
    $seq = $this->get_var('seq');

    $next = $base->dbGetOne("SELECT NEXTVAL('mst_barang_mbid_seq')");

    echo $next;
    die();
  } /*}}}*/

  function sub_popup_select_item_pr ($base) /*{{{*/
  {
    // if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

    $type_pr = $this->get_var('type_pr', 1);
    $is_log = $this->get_var('is_log', 'f');
    if ($type_pr == 5)
      $tpl = $base->_get_tpl('select_mst_barang_pr_minmax.html');
    elseif ($is_log == 'd2') 
      $tpl = $base->_get_tpl('select_mst_barang_pr_rowdoang.html');
    else
      $tpl = $base->_get_tpl('select_mst_barang_pr.html');

    $tpl->defineDynamicBlock('row');
    $keyw = $this->get_var('keyw');
    $kel_brg = $this->get_var('kel_brg');
    $kode_pabrik = $this->get_var('kode_pabrik');
    $kode = $this->get_var('kode');
    $kode_gk = $this->get_var('kode_gk'); // add cv
    $is_bayangan = $this->get_var('is_bayangan', 'f');
    $is_inpatient = $this->get_var('is_inpatient');

    // bila tidak ada keyw maka jangan diquery
    if ($keyw == '' AND $type_pr != '2') $myaddsql = ' AND 1 = 2';
    if ($type_pr == 5) $myaddsql = ' AND 1 = 1';

		$addSQLKel = (!empty($is_log) && $is_log != 'd2') ? " WHERE is_log = '{$is_log}'" : "";
    $sql_kel = "SELECT kel_brg, kel_brg FROM mst_kel_brg {$addSQLKel} ORDER BY kel_brg";
    $rs_kel = $base->dbQuery($sql_kel);

    $sql_pabrik = "SELECT nama_pabrik, kode_pabrik FROM mst_pabrik ORDER BY nama_pabrik";
    $rs_pabrik = $base->dbQuery($sql_pabrik);

    $ketnon = "";
    if ($kode_gk == 1)
    {
      $nonform = '';

      if ($rs->fields['is_oot'] == 'f' && $rs->fields['is_askes'] == 'f')
        $nonform = "style='background-color: #58a1d6;'";

      $ketnon = '<div><input type="" name="" style="background-color: #58a1d6; border: none; width: 20px; height: 20px; margin: 10px;" disabled="true">Non Formularium RS</b></div>';
    }

		$ketdep = '<div><input type="" name="" style="background-color: #fce803; border: none; width: 20px; height: 20px; margin: 10px;" disabled="true">Depleting Stok</b></div>';

    // S: Add PR Bayangan
    $mst_prefix = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='mstprefix'");
    $mst_prefix = explode(',', $mst_prefix);
    $mstprefix  = '';

    foreach ($mst_prefix as $key => $prefix) $mstprefix .= '<option value="'.$prefix.'">'.$prefix.'</option>';

    // mamsmad nasmdnasmndasndkasndk di mari
    $sql = "SELECT satuan, kode_satuan FROM mst_satuan ORDER BY satuan";
    $rs_satuan = $base->dbQuery($sql);
    // E: Add PR Bayangan

    $tpl->assign(array(
      'TITLE'     => $base->getLang('Select Item'),
      'VCB_KEL'   => $rs_kel->getMenu2('kel_brg', $kel_brg, true, false, 0, 'class="textbox" id="kel_brg"'),
      'VCB_PABRIK'=> $rs_pabrik->getMenu2('kode_pabrik', $kode_pabrik, true, false, 0, 'class="textbox" id="kode_pabrik"'),
      'Nama Item' => $base->getLang('Nama Item'),
      'IS_LOG'    => $is_log,
      'VIS_INPATIENT' => $is_inpatient,
      'VKEYW'     => $keyw,
      'KODE'      => $kode,
      'Search'    => $base->getLang('Search'),
      'Satuan'    => $base->getLang('Satuan'),
      'Action'    => $base->getLang('Action'),
      'Pilih'     => $base->getLang('Pilih'),
      'Tutup'     => $base->getLang('Tutup'),
      'Amprah'		=> $base->getLang('Amprah'),
      'Minstock'	=> $base->getLang('Min Stock'),
      'Maxstock'	=> $base->getLang('Max Stock'),
      'Pemakaian' => $base->getLang('Stock Akhir'),
      'SEL1'      => $type_pr == 1 ? 'selected="selected"' : '',
      'SEL2'      => $type_pr == 2 ? 'selected="selected"' : '',
      'SEL3'      => $type_pr == 3 ? 'selected="selected"' : '',
      'SEL4'      => $type_pr == 4 ? 'selected="selected"' : '',
      'SEL5'      => $type_pr == 5 ? 'selected="selected"' : '',
      'KODE_GK'   => $kode_gk, // add cv
      'VKETNON'   => $ketnon,
			'VKETDEP'   => $ketdep,
      // S: Add PR Bayangan
      'HIDEPR'      => $is_bayangan == 't' ? 'display : none;' : '',
      'HIDENONPR'   => $is_bayangan == 'f' ? 'display : none;' : '',
      'MSTPREFIX'   => $mstprefix,
      'sat'         => $rs_satuan->GetMenu2('kode_satuan[]', '', true, false, 0, 'class="textbox" id="kode_satuan_1" onChange="alert(\'Apa satuan yang anda pilih sudah sesuai ?\')"'),
      'sequence'    => $this->get_var('sequence'),
      // 'vkode_obat'  => 'XXX'.$this->get_var('sequence'),
      'vkode_obat'  => '',
      // E: Add PR Bayangan
    ));

    if ($kode_gk == '' && $is_log == 't') $kode_gks = 2;
    elseif ($kode_gk == '' && $is_log != 't') $kode_gks = 1;
    else $kode_gks = $kode_gk;

    if ($is_log == 't') $addJOIN = "f.is_log = 't'";
    else $addJOIN = "(f.is_log = 'f' OR f.is_log IS NULL)";

    $addSQL = "";
    if ($kel_brg != '') $addSQL = " AND a.kel_brg = '$kel_brg'";

    if ($kode_pabrik != '') $addSQL = " AND a.kode_pabrik = '$kode_pabrik'";

    if ($type_pr == 2)
      $addSQL .= " AND g.stok_max <> 0 AND (CASE WHEN gg.stok_pakai ISNULL THEN 0 ELSE gg.stok_pakai END <= CASE WHEN g.stok_min ISNULL THEN 0 ELSE g.stok_min END)";

		$addSQL .= " AND a.is_aktif = TRUE AND UPPER(a.kode_brg || a.nama_brg) LIKE UPPER('%$keyw%')";

    if ($type_pr == 1 || $type_pr == 3 || $type_pr == 4)
    {
      // B: cv, show sisa stok
      $fSisa_stok = ", COALESCE(ss.volume_sisa, 0) AS sisa_stok";
      $fSisa_stok .= ", COALESCE(ss.stok_pakai, 0) AS stok_pakai";
      $fSisa_stok .= ", (CASE WHEN h.stok_min ISNULL THEN 0 ELSE h.stok_min END) AS stok_min, h.stok_max";

    	if ($kode_gk != '') {
				// TID 130024
				$rs_relasi_gk = $base->dbQuery("SELECT kode_otoritas_d FROM mst_otoritas_d
					WHERE relasi_gk = {$kode_gk} AND otoritas_d NOT ILIKE '%TROLLEY%'");
				if (!$rs_relasi_gk->EOF) {
					$arr_relasi_gk = array();
					while(!$rs_relasi_gk->EOF) {
						$arr_relasi_gk[] = $rs_relasi_gk->fields['kode_otoritas_d'];
						$rs_relasi_gk->moveNext();
					}
					$in_relasi_gk = implode(",", $arr_relasi_gk);
					$addSqlStok = " AND gt.kode_gk IN ({$in_relasi_gk})";
				} else {
					$addSqlStok = " AND gt.kode_gk = ".$kode_gk;
				}
				// TID 130024
			}

      $joinSisa_stok = "LEFT JOIN (SELECT gt.kode_brg, SUM(gt.vol * bs.isikecil) AS stok_pakai,
                            SUM(CASE WHEN DATE(gt.reff_date) <= DATE(NOW()) THEN 0 ELSE gt.vol * bs.isikecil END) AS volume_sisa
                          FROM gl_transdetail gt
                          INNER JOIN mst_barang a ON gt.kode_brg = a.kode_brg
													INNER JOIN mst_golongan f ON f.kode_golongan = a.kode_golbrg AND $addJOIN
                          INNER JOIN barang_satuan bs ON bs.kode_brg = a.kode_brg AND bs.kode_satuan = gt.kode_satuan
												  WHERE gt.kode_brg IS NOT NULL AND gt.kode_gk IS NOT NULL AND gt.vol IS NOT NULL
                            AND gt.reff_date IS NOT NULL AND gt.kode_satuan IS NOT NULL AND gt.gttid IS NOT NULL $addSqlStok
														AND gt.reff_date::date >= NOW()::date
														$addSQL
												  GROUP BY gt.kode_brg) ss ON a.kode_brg = ss.kode_brg";
      // E: cv

			// ! note SMHG: untuk tipe PR 3 (1 minggu) dan tipe PR 4 (2 minggu) di HIDE jadi gak bakal masuk sini, saya komen aja karena belum dioptimalisasi, akan dioptimalisasi kalo udah mau dipake
			/*
    	if ($type_pr == 3 || $type_pr == 4)
      {
        $min_day = $type_pr == 3 ? '3 days' : '3 days';
        $day = $type_pr == 3 ? 7 : 14;
        $max_day = $day + 3;
        $myaddsql = "AND 1 = 1";
  			$fSisa_stok .= ", (COALESCE(tt.avg_stok_out, 0) * -3) AS stok_min, (COALESCE(tt.avg_stok_out, 0) * -$max_day) AS stok_max";

  			$join_minmax_stock = "LEFT JOIN (SELECT gt.kode_brg, ROUND(SUM(gt.vol * b.isikecil) / $day) AS avg_stok_out
                                FROM gl_transdetail gt
                                INNER JOIN barang_satuan b ON b.kode_brg = gt.kode_brg AND b.kode_satuan = gt.kode_satuan
                                WHERE gt.vol IS NOT NULL AND gt.kode_brg IS NOT NULL AND gt.kode_satuan IS NOT NULL
                                  AND gt.kode_gk IS NOT NULL AND gt.gttid IN (52, 56) AND gt.vol < 0
                                  -- AND DATE(gt.trans_date) >= (DATE(NOW()) - INTERVAL '$day days') --> seminggu = NOW() - 7
                                  AND DATE(gt.trans_date) BETWEEN (DATE(NOW()) - INTERVAL '$day days') AND (DATE(NOW()) - INTERVAL '1 days') --> seminggu = NOW()-7 s.d. NOW()-1
                                GROUP BY gt.kode_brg) tt ON a.kode_brg = tt.kode_brg";

  			// $where_minmax = " AND (COALESCE(tt.avg_stok_out, 0) * -3) > (COALESCE(ss.volume_sisa, 0) * 1)";
  		}
      else
      {
        $join_minmax_stock = "";
        $where_minmax = "";
      }
			*/

      if ($kode)
      {
        $join = "LEFT JOIN spb_gudang_kecil_d i ON a.kode_brg = i.kode_brg";
        $where = "AND UPPER(i.kode_spbgk || i.kode_po) LIKE UPPER('%$kode%')";
        $myaddsql = "AND 1 = 1";

        $sql = "SELECT i.is_fixed_asset, a.is_oot, a.is_askes,a.is_depleting_stok, a.kode_brg, a.nama_brg,
                  -- FT-233606-TC90626-CR_2392_-_Auto_satuan_(purchase_unit)_saat_proses_PR_pembelian_Obat_Alkes[AI] START
                  a.generik,
                  -- FT-233606-TC90626-CR_2392_-_Auto_satuan_(purchase_unit)_saat_proses_PR_pembelian_Obat_Alkes[AI] END
                  get_satuan(a.kode_brg) AS allsatuan, a.kode_satuan, a.harga_beli AS harga_beli,
                  (CASE WHEN g.os_id IS NULL THEN a.harga_beli ELSE g.harga END) harga, (CASE WHEN g.os_id IS NULL THEN 0 ELSE g.disc_persen END) diskon_persen
                  $fSisa_stok
                FROM mst_barang a
                $joinSisa_stok
                $join_minmax_stock
                INNER JOIN mst_golongan f ON f.kode_golongan = a.kode_golbrg AND $addJOIN
                $join
                LEFT JOIN obatsupplier g ON a.kode_brg = g.kode_brg AND g.is_supplier_utama = 't'
                LEFT JOIN mst_setup_minimal h ON a.kode_brg = h.kode_brg AND h.kode_gk = $kode_gks
                INNER JOIN mst_kel_brg i ON (a.kel_brg  = i.kel_brg)
                WHERE a.is_aktif = TRUE $addSQL $where $where_minmax
                ORDER BY a.nama_brg";
      }
      else
      {
        $sql = "SELECT i.is_fixed_asset,a.is_oot, a.is_askes,a.is_depleting_stok, a.kode_brg, a.nama_brg,
                  -- FT-233606-TC90626-CR_2392_-_Auto_satuan_(purchase_unit)_saat_proses_PR_pembelian_Obat_Alkes[AI] START
                  a.generik,
                  -- FT-233606-TC90626-CR_2392_-_Auto_satuan_(purchase_unit)_saat_proses_PR_pembelian_Obat_Alkes[AI] END
                  get_satuan(a.kode_brg) AS allsatuan, a.kode_satuan, a.harga_beli AS harga_beli,
                  (CASE WHEN g.os_id IS NULL THEN a.harga_beli ELSE g.harga END) harga, (CASE WHEN g.os_id IS NULL THEN 0 ELSE g.disc_persen END) diskon_persen
                  $fSisa_stok
                FROM mst_barang a
                $joinSisa_stok
								$join_minmax_stock
								INNER JOIN mst_golongan f ON f.kode_golongan = a.kode_golbrg AND $addJOIN
								LEFT JOIN obatsupplier g ON a.kode_brg = g.kode_brg
									AND g.is_supplier_utama = 't' AND 1=2 -- add ihsan untuk PR belum ada harga PBF
								LEFT JOIN mst_setup_minimal h ON a.kode_brg = h.kode_brg AND h.kode_gk = $kode_gks
                INNER JOIN mst_kel_brg i ON (a.kel_brg  = i.kel_brg)
                WHERE 1=1 $addSQL $myaddsql $where_minmax
                ORDER BY a.nama_brg";
      }
    }
    elseif ($type_pr == 5) // minmax
    {
      $arr_kode_gk = $kode_gk;

      if ($kode_gk != '')
      {
        $relasi_gk = $base->dbGetone("SELECT COALESCE(relasi_gk, 0) AS kode FROM mst_otoritas_d WHERE kode_otoritas_d = ".$kode_gk);

        if ($relasi_gk != '' || $relasi_gk != 0) $arr_kode_gk = $kode_gk.', '.$relasi_gk;
      }

      // Temp Table Outstanding
      $ok = $base->dbQuery("CREATE TEMP TABLE temp_outstanding_pr(
                              tempid SERIAL,
                              kode_brg VARCHAR,
                              jumlah_app INTEGER,
                              PRIMARY KEY(tempid)
                            ) WITHOUT OIDS");

      $sql_out_pr = "SELECT a.kode_brg, (a.jumlah_app * j.isikecil) AS jumlah_app
                    FROM approval_proses_d a
                    LEFT JOIN spb_gudang_besar_d b ON a.nomorpr_d = b.nomorpr_d
                    INNER JOIN approval_proses c ON c.apid = a.apid AND c.is_proccesed_all = TRUE AND c.approval_date >= (DATE(NOW()) - '60 days'::INTERVAL)
                    INNER JOIN mst_barang d ON d.kode_brg = a.kode_brg
                    INNER JOIN mst_golongan f ON f.kode_golongan = d.kode_golbrg AND (f.is_log = 'f' OR f.is_log IS NULL)
                    INNER JOIN mst_kel_brg g ON g.kel_brg = d.kel_brg
                    LEFT JOIN mst_otoritas_d h ON a.kode_gk_ruangan = h.kode_otoritas_d
                    LEFT JOIN mst_supplier i ON TRIM(a.kode_supp_app) = TRIM(i.kode_supp)
                    LEFT JOIN barang_satuan j ON a.kode_brg = j.kode_brg AND a.satuan = j.kode_satuan
                    GROUP BY c.nomorpr, a.apidd, a.apid, a.apidd_app_type, a.jumlah_app, a.satuan_app, a.harga_app, a.discount_app,
                      a.disc_persen_app, a.kode_brg, d.nama_brg, a.kode_supp_app, c.approval_date, g.is_consignee, d.kode_golbrg, d.kel_brg,j.isikecil
                    HAVING a.apidd_app_type = '1a' AND SUM(COALESCE(b.banyak, 0)) = 0
                    ORDER BY c.nomorpr DESC";

      $sql_out_pr = "SELECT data_temp.kode_brg, SUM(data_temp.jumlah_app) AS jumlah_app
                    FROM ($sql_out_pr) AS data_temp
                    GROUP BY data_temp.kode_brg";

      $ok = $base->dbQuery("INSERT INTO temp_outstanding_pr (kode_brg, jumlah_app) $sql_out_pr");

      $ok = $base->dbQuery("CREATE TEMP TABLE temp_outstanding_po(
                              tempoid SERIAL,
                              kode_brg VARCHAR,
                              jumlah_po INTEGER,
                              PRIMARY KEY(tempoid)
                            ) WITHOUT OIDS");

      $sql_out_po = "SELECT po0.kode_brg, SUM(jum_belum) AS po_belum

                    -- myTask : outstanding PR
                    FROM (SELECT aa.*, c.nama_brg AS item, COALESCE(aa.jumlah_po*xx.isikecil, 0) AS jum_po, COALESCE(bb.jumlah*yy.isikecil, 0) AS jum_terima,
                        (COALESCE(aa.jumlah_po*xx.isikecil, 0) - COALESCE(bb.jumlah*yy.isikecil, 0)) AS jum_belum

                        -- myTask : outstanding PR , nambah b.kode_satuan
                      FROM (SELECT b.kode_satuan, b.kode_brg, a.kode_spbgb, TO_CHAR(a.tgl_spbgb, 'dd-mm-YYYY') AS date, a.tgl_spbgb,
                          TO_CHAR(a.request_ddate, 'dd-mm-YYYY') AS tgl_kirim, a.petugas_peminta AS user, SUM(b.banyak) AS jumlah_po,
                          MAX(b.subtot) AS total, a.po_id, b.turunan_to
                        FROM spb_gudang_besar a, spb_gudang_besar_d b
                        WHERE a.po_id = b.po_id AND a.is_reject IS NOT TRUE AND a.is_closed != 't' AND a.tgl_spbgb >= (DATE(NOW()) - '60 days'::INTERVAL)

                        -- myTask : outstanding PR , nambah b.kode_satuan
                        GROUP BY b.kode_satuan, b.kode_brg, a.kode_spbgb, a.kode_supp, a.po_id, TO_CHAR(a.tgl_spbgb, 'dd-mm-YYYY'), a.tgl_spbgb, b.turunan_to,
                          TO_CHAR(a.request_ddate, 'dd-mm-YYYY'), a.petugas_peminta) aa
                      -- myTask : outstanding PR
                      LEFT JOIN barang_satuan xx ON xx.kode_brg = aa.kode_brg AND xx.kode_satuan = aa.kode_satuan
                      JOIN mst_barang c ON c.kode_brg = aa.kode_brg
                      LEFT JOIN (SELECT other_reff_code, kode_brg, SUM(vol) AS jumlah, kode_satuan -- myTask : outstanding PR, nambah kodesa_satuan
                        FROM gl_transdetail
                        WHERE gttid = 5 AND kode_brg NOTNULL AND kode_gk NOTNULL AND kode_satuan NOTNULL AND reff_date NOTNULL
                          AND gttid_sub_type <> 'bonus' AND vol NOTNULL
                          -- myTask : outstanding PR, nambah kodesa_satuan
                        GROUP BY other_reff_code, kode_brg, kode_satuan) bb ON aa.kode_spbgb = bb.other_reff_code AND bb.kode_brg = aa.kode_brg

                        -- myTask : outstanding PR
                        LEFT JOIN barang_satuan yy ON yy.kode_brg = bb.kode_brg AND yy.kode_satuan = bb.kode_satuan
                      WHERE 1 = 1 AND (COALESCE(aa.jumlah_po, 0) - COALESCE(bb.jumlah, 0)) != 0 
                      ORDER BY aa.kode_spbgb) po0
                    GROUP BY po0.kode_brg";

      $sql_out_po = "SELECT data_temp.kode_brg, SUM(data_temp.po_belum) AS jumlah_po
                    FROM ($sql_out_po) AS data_temp
                    GROUP BY data_temp.kode_brg";

      $ok = $base->dbQuery("INSERT INTO temp_outstanding_po (kode_brg, jumlah_po) $sql_out_po");

      /*
      $sql = "SELECT a.is_oot, a.is_askes, a.kode_brg, a.nama_brg, get_satuan(a.kode_brg) AS allsatuan, a.kode_satuan, a.harga_beli AS harga_beli,
                (CASE WHEN g.os_id IS NULL THEN a.harga_beli ELSE g.harga END) harga, (CASE WHEN g.os_id IS NULL THEN 0 ELSE g.disc_persen END) diskon_persen,
                COALESCE(ss.volume_sisa, 0) AS sisa_stok, COALESCE(ss.stok_pakai, 0) AS stok_pakai, (CASE WHEN h.stok_min ISNULL THEN 0 ELSE h.stok_min END) AS stok_min,
                h.stok_max, COALESCE(h.buffer, 0) AS buffer, COALESCE(h.stok_max, 0) - COALESCE(ss.volume_sisa, 0) - COALESCE(tmp_pr.jumlah_app, 0) + COALESCE(h.buffer, 0) AS sisa_minmax,
                tmp_pr.jumlah_app
              FROM mst_barang a
              LEFT JOIN (SELECT gt.kode_brg, SUM(gt.vol * bs.isikecil) AS stok_pakai,
                  SUM(CASE WHEN DATE(gt.reff_date) <= DATE(NOW()) THEN 0 ELSE gt.vol * bs.isikecil END) AS volume_sisa
                FROM gl_transdetail gt
                INNER JOIN barang_satuan bs ON bs.kode_brg = gt.kode_brg AND bs.kode_satuan = gt.kode_satuan
                WHERE gt.kode_brg IS NOT NULL AND gt.kode_gk IS NOT NULL AND gt.vol IS NOT NULL AND gt.reff_date IS NOT NULL
                  AND gt.kode_satuan IS NOT NULL AND gt.gttid IS NOT NULL AND gt.kode_gk = 1
                GROUP BY gt.kode_brg) ss ON a.kode_brg = ss.kode_brg
              INNER JOIN mst_golongan f ON f.kode_golongan = a.kode_golbrg AND (f.is_log = 'f' OR f.is_log IS NULL)
              LEFT JOIN obatsupplier g ON a.kode_brg = g.kode_brg AND g.is_supplier_utama = 't'
              LEFT JOIN mst_setup_minimal h ON a.kode_brg = h.kode_brg AND h.kode_gk = 1
              LEFT JOIN temp_outstanding_pr tmp_pr ON a.kode_brg = tmp_pr.kode_brg
              WHERE a.is_aktif = TRUE AND h.stok_min NOTNULL AND h.stok_max NOTNULL AND COALESCE(ss.volume_sisa, 0) < COALESCE(h.stok_min, 0)
                AND UPPER(a.kode_brg || a.nama_brg) LIKE UPPER('%$keyw%') $addSQL";
       */

    //  if($this->S['userdata']->pid==1){
     	$sql = "SELECT a.is_oot, a.is_askes,a.is_depleting_stok, a.kode_brg, a.nama_brg,
                -- FT-233606-TC90626-CR_2392_-_Auto_satuan_(purchase_unit)_saat_proses_PR_pembelian_Obat_Alkes[AI] START
                a.generik,
                -- FT-233606-TC90626-CR_2392_-_Auto_satuan_(purchase_unit)_saat_proses_PR_pembelian_Obat_Alkes[AI] END
                get_satuan(a.kode_brg) AS allsatuan, a.kode_satuan, a.harga_beli AS harga_beli,
                (CASE WHEN g.os_id IS NULL THEN a.harga_beli ELSE g.harga END) harga, (CASE WHEN g.os_id IS NULL THEN 0 ELSE g.disc_persen END) diskon_persen,
                COALESCE(ss.volume_sisa, 0) AS sisa_stok, COALESCE(ss.stok_pakai, 0) AS stok_pakai, (CASE WHEN h.stok_min ISNULL THEN 0 ELSE h.stok_min END) AS stok_min,
                h.stok_max, COALESCE(h.buffer, 0) AS buffer, (COALESCE(h.stok_max, 0) - COALESCE(ss.stok_sisa, 0) - COALESCE(tmp_pr.jumlah_app, 0) - COALESCE(tmp_po.jumlah_po, 0)) AS sisa_minmax,
                COALESCE(tmp_pr.jumlah_app, 0) AS jumlah_app, COALESCE(tmp_po.jumlah_po, 0) AS jumlah_po, COALESCE(ss.stok_pakai_apotek, 0) AS stok_pakai_apotek,
                (COALESCE(h.min_gudang, 0) + COALESCE(h.buffer_gudang, 0)) AS min_buffer_gudang, (COALESCE(h.min_apotek, 0) + COALESCE(h.buffer_apotek, 0)) AS min_buffer_apotek
              FROM mst_barang a
              LEFT JOIN (SELECT gt.kode_brg, SUM(CASE WHEN gt.kode_gk IN (1,77,$kode_gks) THEN gt.vol * bs.isikecil ELSE 0 END) AS stok_pakai,
                  SUM(CASE WHEN gt.kode_gk NOT IN (1,77,$kode_gks) THEN gt.vol * bs.isikecil ELSE 0 END) AS stok_pakai_apotek,
                  SUM(CASE WHEN gt.kode_gk IN (1,77,$kode_gks) AND DATE(gt.reff_date) > DATE(NOW()) THEN gt.vol * bs.isikecil ELSE 0 END) AS volume_sisa,
                  SUM(CASE WHEN DATE(gt.reff_date) <= DATE(NOW()) THEN 0 ELSE gt.vol * bs.isikecil END) AS stok_sisa
                FROM gl_transdetail gt
                INNER JOIN barang_satuan bs ON bs.kode_brg = gt.kode_brg AND bs.kode_satuan = gt.kode_satuan
                WHERE gt.kode_brg IS NOT NULL AND gt.kode_gk IS NOT NULL AND gt.vol IS NOT NULL AND gt.reff_date IS NOT NULL
                  AND gt.kode_satuan IS NOT NULL AND gt.gttid IS NOT NULL AND gt.kode_gk IN (1,77,$kode_gks)
                GROUP BY gt.kode_brg) ss ON a.kode_brg = ss.kode_brg
              INNER JOIN mst_golongan f ON f.kode_golongan = a.kode_golbrg AND $addJOIN
              LEFT JOIN obatsupplier g ON a.kode_brg = g.kode_brg AND g.is_supplier_utama = 't'
              LEFT JOIN (SELECT kode_brg, SUM(stok_min) AS stok_min, SUM(stok_max) AS stok_max, SUM(buffer) AS buffer,
                  SUM(CASE WHEN kode_gk IN (1,77,$kode_gks) THEN stok_min ELSE 0 END) AS min_gudang, SUM(CASE WHEN kode_gk NOT IN (1,77,$kode_gks) THEN stok_min ELSE 0 END) AS min_apotek,
                  SUM(CASE WHEN kode_gk IN (1,77,$kode_gks) THEN buffer ELSE 0 END) AS buffer_gudang, SUM(CASE WHEN kode_gk NOT IN (1,77,$kode_gks) THEN buffer ELSE 0 END) AS buffer_apotek
                FROM mst_setup_minimal
                WHERE kode_gk IN (1,77,$kode_gks)
                GROUP BY kode_brg) h ON a.kode_brg = h.kode_brg
              LEFT JOIN temp_outstanding_pr tmp_pr ON a.kode_brg = tmp_pr.kode_brg
              LEFT JOIN temp_outstanding_po tmp_po ON a.kode_brg = tmp_po.kode_brg
              WHERE a.is_aktif = TRUE AND h.stok_min NOTNULL AND h.stok_max NOTNULL AND COALESCE(ss.volume_sisa, 0) < COALESCE(h.stok_min, 0)
                AND UPPER(a.kode_brg || a.nama_brg) LIKE UPPER('%$keyw%') $addSQL";


      $sql = "SELECT data_pr.*
              FROM ($sql) AS data_pr
           --   WHERE (data_pr.stok_pakai < data_pr.min_buffer_gudang OR data_pr.stok_pakai_apotek < data_pr.min_buffer_apotek) AND data_pr.sisa_minmax > 0
              ORDER BY data_pr.jumlah_app DESC";
 
  //    }
//      else{

      $sql_19jan2021 = "SELECT a.is_oot, a.is_askes, a.kode_brg, a.nama_brg, get_satuan(a.kode_brg) AS allsatuan, a.kode_satuan, a.harga_beli AS harga_beli,
                (CASE WHEN g.os_id IS NULL THEN a.harga_beli ELSE g.harga END) harga, (CASE WHEN g.os_id IS NULL THEN 0 ELSE g.disc_persen END) diskon_persen,
                COALESCE(ss.volume_sisa, 0) AS sisa_stok, COALESCE(ss.stok_pakai, 0) AS stok_pakai, (CASE WHEN h.stok_min ISNULL THEN 0 ELSE h.stok_min END) AS stok_min,
                h.stok_max, COALESCE(h.buffer, 0) AS buffer, (COALESCE(h.stok_max, 0) - COALESCE(ss.stok_sisa, 0) - COALESCE(tmp_pr.jumlah_app, 0) - COALESCE(tmp_po.jumlah_po, 0)) AS sisa_minmax,
                COALESCE(tmp_pr.jumlah_app, 0) AS jumlah_app, COALESCE(tmp_po.jumlah_po, 0) AS jumlah_po, COALESCE(ss.stok_pakai_apotek, 0) AS stok_pakai_apotek,
                (COALESCE(h.min_gudang, 0) + COALESCE(h.buffer_gudang, 0)) AS min_buffer_gudang, (COALESCE(h.min_apotek, 0) + COALESCE(h.buffer_apotek, 0)) AS min_buffer_apotek
              FROM mst_barang a
              LEFT JOIN (SELECT gt.kode_brg, SUM(CASE WHEN gt.kode_gk = $kode_gk THEN gt.vol * bs.isikecil ELSE 0 END) AS stok_pakai,
                  SUM(CASE WHEN gt.kode_gk != $kode_gk THEN gt.vol * bs.isikecil ELSE 0 END) AS stok_pakai_apotek,
                  SUM(CASE WHEN gt.kode_gk = $kode_gk AND DATE(gt.reff_date) > DATE(NOW()) THEN gt.vol * bs.isikecil ELSE 0 END) AS volume_sisa,
                  SUM(CASE WHEN DATE(gt.reff_date) <= DATE(NOW()) THEN 0 ELSE gt.vol * bs.isikecil END) AS stok_sisa
                FROM gl_transdetail gt
                INNER JOIN barang_satuan bs ON bs.kode_brg = gt.kode_brg AND bs.kode_satuan = gt.kode_satuan
                WHERE gt.kode_brg IS NOT NULL AND gt.kode_gk IS NOT NULL AND gt.vol IS NOT NULL AND gt.reff_date IS NOT NULL
                  AND gt.kode_satuan IS NOT NULL AND gt.gttid IS NOT NULL AND gt.kode_gk IN ($arr_kode_gk)
                GROUP BY gt.kode_brg) ss ON a.kode_brg = ss.kode_brg
              INNER JOIN mst_golongan f ON f.kode_golongan = a.kode_golbrg AND (f.is_log = 'f' OR f.is_log IS NULL)
              LEFT JOIN obatsupplier g ON a.kode_brg = g.kode_brg AND g.is_supplier_utama = 't'
              LEFT JOIN (SELECT kode_brg, SUM(stok_min) AS stok_min, SUM(stok_max) AS stok_max, SUM(buffer) AS buffer,
                  SUM(CASE WHEN kode_gk = 1 THEN stok_min ELSE 0 END) AS min_gudang, SUM(CASE WHEN kode_gk != 1 THEN stok_min ELSE 0 END) AS min_apotek,
                  SUM(CASE WHEN kode_gk = 1 THEN buffer ELSE 0 END) AS buffer_gudang, SUM(CASE WHEN kode_gk != 1 THEN buffer ELSE 0 END) AS buffer_apotek
                FROM mst_setup_minimal
                WHERE kode_gk IN ($arr_kode_gk)
                GROUP BY kode_brg) h ON a.kode_brg = h.kode_brg
              LEFT JOIN temp_outstanding_pr tmp_pr ON a.kode_brg = tmp_pr.kode_brg
              LEFT JOIN temp_outstanding_po tmp_po ON a.kode_brg = tmp_po.kode_brg
              WHERE a.is_aktif = TRUE AND h.stok_min NOTNULL AND h.stok_max NOTNULL AND COALESCE(ss.volume_sisa, 0) < COALESCE(h.stok_min, 0)
                AND UPPER(a.kode_brg || a.nama_brg) LIKE UPPER('%$keyw%') $addSQL";

      $sql_19jan2021 = "SELECT data_pr.*
              FROM ($sql) AS data_pr
              WHERE (data_pr.stok_pakai < data_pr.min_buffer_gudang OR data_pr.stok_pakai_apotek < data_pr.min_buffer_apotek) AND data_pr.sisa_minmax > 0
	      ORDER BY data_pr.jumlah_app DESC";
	//}
    }
		/*
		// ! note SMHG: untuk tipe PR 2 (Reorder Level) di HIDE jadi gak bakal masuk sini, saya komen aja karena belum dioptimalisasi, akan dioptimalisasi kalo udah mau dipake
    else // Reorder level
    {
      $sql = "SELECT i.is_fixed_asset,a.is_oot, a.is_askes,a.is_depleting_stok, a.kode_brg, a.nama_brg, get_satuan(a.kode_brg) AS allsatuan, a.kode_satuan, a.harga_beli AS harga,
                (CASE WHEN g.stok_min ISNULL THEN 0 ELSE g.stok_min END) AS stok_min, g.stok_max, COALESCE(gg.volume_sisa, 0) AS sisa_stok
                (CASE WHEN gg.stok_pakai ISNULL THEN 0 ELSE gg.stok_pakai END) AS stok_pakai
              FROM mst_barang a
              LEFT JOIN (SELECT aa.kode_brg, SUM(aa.vol * bb.isikecil) AS stok_pakai,
                  SUM(CASE WHEN DATE(aa.reff_date) <= DATE(NOW()) THEN 0 ELSE aa.vol * bb.isikecil END) AS volume_sisa
                FROM (SELECT aa.kode_brg FROM mst_barang aa WHERE UPPER(aa.kode_brg || aa.nama_brg) LIKE UPPER('%$keyw%')) ab
                JOIN gl_transdetail aa ON aa.kode_brg = ab.kode_brg
                INNER JOIN barang_satuan bb ON bb.kode_brg = aa.kode_brg AND bb.kode_satuan = aa.kode_satuan
                WHERE aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL AND aa.reff_date IS NOT NULL
                  AND aa.kode_satuan IS NOT NULL AND aa.gttid IS NOT NULL AND aa.kode_gk = 1 AND aa.gttid <> 6
                GROUP BY aa.kode_brg) gg ON a.kode_brg = gg.kode_brg
              INNER JOIN mst_golongan f ON f.kode_golongan = a.kode_golbrg AND $addJOIN
              LEFT JOIN mst_setup_minimal g ON a.kode_brg = g.kode_brg AND g.kode_gk = 1
              INNER JOIN mst_kel_brg i ON (a.kel_brg  = i.kel_brg)
              WHERE a.is_aktif = TRUE $addSQL AND UPPER(a.kode_brg || a.nama_brg) LIKE UPPER('%$keyw%') $myaddsql
              ORDER BY a.nama_brg";
    }
		*/

    if (!empty($this->P)) $arr = $this->P;
    elseif (!empty($this->Q)) $arr = $this->Q;

    foreach ($arr as $k => $v) if ($k != 'row' && $k != 'mod') $add_link .= "&".$k."=".$v;

    $link .= $add_link;
    global $QUERY_STRING;
    $QUERY_STRING = $link;

    /*
    if (!$kode)
    {
  		if ($keyw == '' AND !($type_pr == '3' || $type_pr == '4' || $type_pr == '5'))
  		  $sql = "SELECT 1 WHERE 1 = 2";
  		else
  		{


        // echo "<pre>$sql</pre>";
        exit;
  		}
  	}
    */

    $p = new TeraNavbar($base, 'row');
    $p->show_page_num = false;
    $maxnum = $base->kcfg['maxnum'];
    $rs = $p->Execute($sql, $maxnum, $maxnum);
    $l = "";
    $links = $p->getlinks("all", "on");
    if (count($links) > 0)
    {
      for ($y = 0; $y < count($links); $y++) $l .= $links[$y] ."&nbsp;&nbsp;";

      $tpl->assign('PREVNEXT', $l);
    }
    else
      $tpl->assign('PREVNEXT', '');

    if ($type_pr == 5)
    {
      $rs = $base->dbQuery($sql);
      $tpl->assign('PREVNEXT', '');
    }

    if ($rs->EOF)
      $tpl->assign('row', "<tr><td colspan='16'>".$base->getLang('Data tidak ditemukan')."</td></tr>");

		// TID 130024
		if ($kode_gk != '') {
			if ($arr_relasi_gk) {
				$in_relasi_gk = implode(",", $arr_relasi_gk);
				$addSqlRelasiGk = " AND a.kode_gk IN ({$in_relasi_gk})";
			} else {
				$addSqlRelasiGk = " AND a.kode_gk = ".$kode_gk;
			}
		}
		// TID 130024

    // ===loop dl untuk cari kode_brg2 nya untuk query fre, usage dll
    $mykode_brg = '';
    while (!$rs->EOF)
    {
      if ($mykode_brg != '') $mykode_brg .= ', ';

      $mykode_brg .= "'".$rs->fields['kode_brg'] . "'";

      $rs->MoveNext();
    }

    // balikin lagi
    $rs->MoveFirst();

    if ($is_log != 't') {
			$addSQL_PR = " AND zy.is_inpatient = '$is_inpatient'";
			$addSQL_PO = " AND a.is_inpatient = '$is_inpatient'";
		}

    // cari data tambahan
    $sql = "SELECT cc.kode_brg, cc.kode_satuan, aa.fre, aa.usage, aa.max_usage, --ee.total_saldo,
              aa.usage31, x.pr_belum, po.po_belum
              --, (ee.total_saldo - get_item_qty_new(cc.kode_brg, 0, cc.kode_satuan, DATE(NOW()), TRUE)) AS saldo_expired
              , ee.saldo_ins_far -- myTask : print PR
              , ee.saldo_expired -- myTask : print PR
            FROM mst_barang cc
            LEFT JOIN (SELECT a.kode_brg,
                COUNT(CASE WHEN DATE(a.trans_date) >= DATE(NOW()) - '31 days'::INTERVAL AND a.gttid NOT IN (55,60) THEN a.gltdid ELSE NULL END) AS fre,
                SUM(CASE WHEN DATE(a.trans_date) >= DATE(NOW()) - '1 weeks'::INTERVAL THEN a.vol ELSE 0 END) * -1 AS usage,
                SUM(CASE WHEN DATE(a.trans_date) >= DATE(NOW()) - '31 days'::INTERVAL THEN a.vol ELSE 0 END) * -1 AS usage31,
                MAX(a.vol * -1) AS max_usage
              FROM gl_transdetail a
              WHERE a.kode_brg IN ($mykode_brg) AND DATE(a.trans_date) BETWEEN DATE(NOW()) - '31 days'::INTERVAL AND DATE(NOW())
                {$addSqlRelasiGk}
                AND a.gttid IN (10,55,59,60)
								AND (CASE WHEN a.gttid IN (60) THEN a.reff_id IS NOT NULL ELSE TRUE END)
                AND a.kode_gk IS NOT NULL
                AND a.vol IS NOT NULL
                AND a.reff_date IS NOT NULL
                AND a.kode_satuan IS NOT NULL
              GROUP BY a.kode_brg) aa ON cc.kode_brg = aa.kode_brg

            -- myTask : print PR
            LEFT JOIN (SELECT a.kode_brg, a.kode_satuan, SUM(a.vol) AS total_saldo
                    , SUM(case when a.kode_gk = 225 and date(a.reff_date) >= date(now()) then a.vol else 0 end) as saldo_ins_far
                    , SUM(case when date(a.reff_date) < date(now()) then a.vol else 0 end) as saldo_expired
              FROM inventory_daily a
              WHERE a.trans_date <= DATE(NOW()) AND a.kode_brg IN ($mykode_brg)
              GROUP BY a.kode_brg, a.kode_satuan) ee ON cc.kode_brg = ee.kode_brg AND ee.kode_satuan = ee.kode_satuan

            -- khusus nyari outstanding PR
            LEFT JOIN (SELECT xm.kode_brg, SUM(xm.jum_belum) AS pr_belum
              -- myTask : outstanding PR
              FROM (SELECT a.kode_brg, SUM(COALESCE(b.banyak*yy.isikecil, 0)) AS jumlah_po, (MAX(a.jumlah_app*xx.isikecil) - SUM(COALESCE(b.banyak*yy.isikecil, 0))) AS jum_belum
                FROM approval_proses_d a
                LEFT JOIN spb_gudang_besar_d b ON a.nomorpr_d = b.nomorpr_d
                INNER JOIN approval_proses c ON c.apid = a.apid AND c.is_proccesed_all = TRUE
                LEFT JOIN barang_satuan xx ON xx.kode_brg = a.kode_brg AND xx.kode_satuan = a.satuan -- myTask : outstanding PR
                LEFT JOIN barang_satuan yy ON yy.kode_brg = b.kode_brg AND yy.kode_satuan = b.kode_satuan -- myTask : outstanding PR
                INNER JOIN spb_gudang_kecil_d zz ON zz.kode_spbgk_d = a.nomorpr_d AND NOT(zz.is_approve AND COALESCE(zz.stop_id, 0) <> 0)
								INNER JOIN spb_gudang_kecil zy ON zz.kode_po = zy.kode_po {$addSQL_PR}
                WHERE a.kode_brg IN ($mykode_brg) AND a.apidd_app_type = '-1a' AND c.approval_date >= (DATE(NOW()) - '60 days'::INTERVAL)
                GROUP BY a.kode_brg, c.nomorpr
                HAVING MAX(a.jumlah_app*xx.isikecil) > SUM(COALESCE(b.banyak*yy.isikecil, 0))) xm -- myTask : outstanding PR
              GROUP BY xm.kode_brg) x ON cc.kode_brg = x.kode_brg
            -- khusus nyari outstanding PO
            LEFT JOIN (SELECT po0.kode_brg, SUM(jum_belum) AS po_belum
              FROM (SELECT aa.*, c.nama_brg AS item, COALESCE(aa.jumlah_po*xx.isikecil, 0) AS jum_po, COALESCE(bb.jumlah*yy.isikecil, 0) AS jum_terima,
                  (COALESCE(aa.jumlah_po*xx.isikecil, 0) - COALESCE(bb.jumlah*yy.isikecil, 0)) AS jum_belum -- myTask : outstanding PR

                  -- myTask : outstanding PR , nambah b.kode_satuan
                FROM (SELECT b.kode_satuan, b.kode_brg, a.kode_spbgb, TO_CHAR(a.tgl_spbgb, 'dd-mm-YYYY') AS date, a.tgl_spbgb,
                    TO_CHAR(a.request_ddate, 'dd-mm-YYYY') AS tgl_kirim, a.petugas_peminta AS user, SUM(b.banyak) AS jumlah_po,
                    MAX(b.subtot) AS total, a.po_id, b.turunan_to
                  FROM spb_gudang_besar a, spb_gudang_besar_d b
                  WHERE a.po_id = b.po_id AND a.is_reject IS NOT TRUE AND a.is_closed != 't' AND b.kode_brg IN ($mykode_brg) AND date(a.tgl_spbgb) >= (DATE(NOW()) - '60 days'::INTERVAL) {$addSQL_PO}
                  -- myTask : outstanding PR , nambah b.kode_satuan
                  GROUP BY b.kode_satuan, b.kode_brg, a.kode_spbgb, a.kode_supp, a.po_id, TO_CHAR(a.tgl_spbgb, 'dd-mm-YYYY'), a.tgl_spbgb, b.turunan_to,
                    TO_CHAR(a.request_ddate, 'dd-mm-YYYY'), a.petugas_peminta) aa
                LEFT JOIN barang_satuan xx ON xx.kode_brg = aa.kode_brg AND xx.kode_satuan = aa.kode_satuan -- myTask : outstanding PR
                JOIN mst_barang c ON c.kode_brg = aa.kode_brg
                LEFT JOIN (SELECT other_reff_code, kode_brg, SUM(vol) AS jumlah, kode_satuan -- myTask : outstanding PR , nambah b.kode_satuan
                  FROM gl_transdetail
                  WHERE gttid = 5 AND kode_brg NOTNULL AND kode_gk NOTNULL AND kode_satuan NOTNULL AND reff_date NOTNULL
                    AND gttid_sub_type <> 'bonus' AND vol NOTNULL
										AND kode_brg IN ($mykode_brg)
                  -- myTask : outstanding PR , nambah b.kode_satuan
                  GROUP BY other_reff_code, kode_brg, kode_satuan) bb ON aa.kode_spbgb = bb.other_reff_code AND bb.kode_brg = aa.kode_brg 
                LEFT JOIN barang_satuan yy ON yy.kode_brg = bb.kode_brg AND yy.kode_satuan = bb.kode_satuan -- myTask : outstanding PR
                WHERE 1 = 1 AND (COALESCE(aa.jumlah_po, 0) - COALESCE(bb.jumlah, 0)) != 0 
                ORDER BY aa.kode_spbgb) po0
              GROUP BY po0.kode_brg) po ON cc.kode_brg = po.kode_brg
            WHERE cc.kode_brg IN ($mykode_brg)";

    $mydata = array();
    if (!$rs->EOF)
    {
      $rsd = $base->dbQuery($sql);

      while (!$rsd->EOF)
      {
        $mydata[$rsd->fields['kode_brg']] = $rsd->fields;

        $rsd->MoveNext();
      }

			$base->db->SetFetchMode(ADODB_FETCH_ASSOC);
			$sql_conv = "SELECT a.kode_brg, j.kode_satuan, j.isikecil
				FROM mst_barang a
				INNER JOIN barang_satuan j ON a.kode_brg = j.kode_brg
				WHERE 1=1 AND a.kode_brg IN ($mykode_brg)
				ORDER BY a.kode_brg, j.isikecil";
			$rs_conv = $base->dbQuery($sql_conv);
			$base->db->SetFetchMode(ADODB_FETCH_DEFAULT);
			$conv = array();
			$conv_txt = array();
			$conv_min = array();
			while (!$rs_conv->EOF) {
				if ($rs_conv->fields['isikecil'] == 1 && !$conv_min[$rs->fields['kode_brg']]) {
					$conv_min[$rs_conv->fields['kode_brg']] = $rs_conv->fields['kode_satuan'];
				} else {
					$conv_txt[$rs_conv->fields['kode_brg']] .= '<b>1 '.$rs_conv->fields['kode_satuan'].'</b> : '.$rs_conv->fields['isikecil'].' '.$conv_min[$rs_conv->fields['kode_brg']].'<br>';
				}
				$conv[$rs_conv->fields['kode_brg']][$rs_conv->fields['isikecil']] = $rs_conv->fields['kode_satuan'];
				$rs_conv->moveNext();
		}

	}

    $no = 1 * $arr['row'] * $base->kcfg['maxnum'];
    $id = 0;
    $baris = 1;
    $id2 = 0;
    while (!$rs->EOF)
    {
			/*
			// ! karena di HTML di komen, mending disini juga dikomen karena jadi ada query yang gak kepake
      $rs_sat_besar = $base->dbQuery("SELECT kode_satuan, isikecil FROM barang_satuan WHERE kode_brg = '".$rs->fields['kode_brg']."' and is_aktif iS TRUE ORDER BY isikecil DESC LIMIT 1");
      $rs_sat_kecil = $base->dbQuery("SELECT kode_satuan, isikecil FROM barang_satuan WHERE kode_brg = '".$rs->fields['kode_brg']."' and is_aktif iS TRUE ORDER BY isikecil ASC LIMIT 1");
      $all_satuan = explode(' ', trim($rs->fields['allsatuan']));
      $last_all_satuan = end($all_satuan);
			*/

      if ($type_pr == 5)
        $kode_satuan = "<select name='kode_satuan1' id='kode_satuan1' class='textbox' onChange='hitung_minmax(".$id2++.", this.value)'>";
      else
        $kode_satuan = "<select name='kode_satuan1' id='kode_satuan1' class='textbox'>";

      $ieu_satuan = '';

			$ieu_satuan = $conv[$rs->fields['kode_brg']][1];

			// FT-233606-TC90626-CR_2392_-_Auto_satuan_(purchase_unit)_saat_proses_PR_pembelian_Obat_Alkes[AI] START
			// khusus PR Farmasi (bukan Logistik Umum): generik/lain-lain default ke satuan terkecil, non generik tetap ke satuan terbesar
			if ($is_log != 't' && in_array($rs->fields['generik'], array('1', '3')))
				$target_satuan = reset($conv[$rs->fields['kode_brg']]);
			else
				$target_satuan = end($conv[$rs->fields['kode_brg']]);
			// FT-233606-TC90626-CR_2392_-_Auto_satuan_(purchase_unit)_saat_proses_PR_pembelian_Obat_Alkes[AI] END

			foreach($conv[$rs->fields['kode_brg']] as $key => $value)
			{
				// if(trim($value) == trim($last_all_satuan))
				// if(trim($value) == trim($rs->fields['kode_satuan']))

				// FT-233606-TC90626-CR_2392_-_Auto_satuan_(purchase_unit)_saat_proses_PR_pembelian_Obat_Alkes[AI] START
				if(trim($value) == $target_satuan) {
				// FT-233606-TC90626-CR_2392_-_Auto_satuan_(purchase_unit)_saat_proses_PR_pembelian_Obat_Alkes[AI] END
					$kode_satuan .= "<option value='".$value."' selected='selected'>".$value."</option>";
					// $ieu_satuan = $value;
				}
				else
				{
					$kode_satuan .= "<option value='".$value."'>".$value."</option>";
					// $ieu_satuan = $value;
				}
			}

      $kode_satuan .= "</select>";

  		if ($type_pr == 2)
  			$vorder = $rs->fields['stok_max'] - $rs->fields['stok_pakai'];
  		elseif ($type_pr == 3 || $type_pr == 4)
  			$vorder = $rs->fields['stok_max'] - $rs->fields['stok_min'];
  		elseif ($type_pr == 5)
        $vorder = $rs->fields['sisa_minmax'];
      else
  			$vorder = '';

      $nonform = '';
//			echo $kode_gk;
      if ($kode_gk == 1)
      {
        if ($rs->fields['is_oot'] == 'f' && $rs->fields['is_askes'] == 'f'){
          $nonform = "style='background-color: #58a1d6;'";
				} 
      }

			if($rs->fields['is_depleting_stok'] == 't'){
          $nonform = "style='background-color: #fce803;'";
        }


      if($rs->fields['is_fixed_asset'] == 't'){
        $asset_txt = '<font style="color:red;font-weight:bold">[Barang Asset]</font>';
      }else{
        $asset_txt = '';
      }
//			echo $rs->fields['harga'];die();
      $tpl->assignDynamic('row',array(
        'VID'              => $id++,
        'VNO'              => ++$no,
        'VITEM'            => $rs->fields['nama_brg']." ".$nonrofmal.' '.$asset_txt,
        'VSAT'             => $kode_satuan,
        #'VKODE_SAT'        => $rs->fields['kode_satuan'],
        'VKODE_SAT'        => $ieu_satuan,
        'VSTYLE'           => $nonform,
        'VNONFORM'         => $rs->fields['is_oot'],
        'VIS_ASKES'        => $rs->fields['is_askes'],
				'VIS_DEPLETING_STOK'=> $rs->fields['is_depleting_stok'],
        'VKODE_BRG'        => $rs->fields['kode_brg'],
        'style_pr_out'     => $rs->fields['jumlah_app'] > 0 ? 'style="background:#F264BE;"' : '',
        'VOUT_PR'          => $rs->fields['jumlah_app'].' ('.$rs->fields['kode_satuan'].')',
        'VOUT_PO'          => $rs->fields['jumlah_po'].' ('.$rs->fields['kode_satuan'].')',
        'VHARGA'           => $rs->fields['harga'],
        'VBUFFER'          => $rs->fields['buffer'],
  		  'VMIN'             => $rs->fields['stok_min'] == '' ? '0'.' ('.$rs->fields['kode_satuan'].')' : $rs->fields['stok_min'].' ('.$rs->fields['kode_satuan'].')',
  		  'VMAX'             => $rs->fields['stok_max'] == '' ? '0'.' ('.$rs->fields['kode_satuan'].')' : $rs->fields['stok_max'].' ('.$rs->fields['kode_satuan'].')',
        'VAMPRAH'	         => $rs->fields['jum_amprah'] == '' ? '0'.' ('.$rs->fields['kode_satuan'].')' : $rs->fields['jum_amprah'].' ('.$rs->fields['kode_satuan'].')',
        'VSTOK_PAKAI'      => $rs->fields['stok_pakai'] == '' ? '0'.' ('.$rs->fields['kode_satuan'].')' : round($rs->fields['stok_pakai'],5).' ('.$rs->fields['kode_satuan'].')',
  		  'VSISA_STOK'       => $rs->fields['sisa_stok'] == '' ? '0' : $rs->fields['sisa_stok'], // add cv
  		  'VDISKON'          => $rs->fields['diskon_persen'] == '' ? '0' : $rs->fields['diskon_persen'], // add cv
        'VORDER'           => $vorder,
        'VFRE'             => floatval($mydata[$rs->fields['kode_brg']]['fre']),
        'VUSAGE'           => floatval($mydata[$rs->fields['kode_brg']]['usage']),
        'VUSAGE31'         => floatval($mydata[$rs->fields['kode_brg']]['usage31']),

        'VPR'              => floatval($mydata[$rs->fields['kode_brg']]['pr_belum']), # myTask : outstanding PR
        'VPO'              => floatval($mydata[$rs->fields['kode_brg']]['po_belum']), # myTask : outstanding PR

        'VMAX_USAGE'       => floatval($mydata[$rs->fields['kode_brg']]['max_usage']),
        // 'VSALDO'           => floatval($mydata[$rs->fields['kode_brg']]['total_saldo']),
        'VSALDO_INS_FARMASI' => floatval($mydata[$rs->fields['kode_brg']]['saldo_ins_far']), # myTask : print PR
        'VSALDO_EXPIRED'   => floatval($mydata[$rs->fields['kode_brg']]['saldo_expired']), # myTask : print PR
        'vbaris_det'       => $baris++,
				/*
				// ! karena di HTML di komen, mending disini juga dikomen karena jadi ada query yang gak kepake
        'VSATBESAR_JML'    => $rs_sat_besar->fields['isikecil'],
        'VSATBESAR'        => $rs_sat_besar->fields['kode_satuan'],
        'VSATKECIL'        => $rs_sat_kecil->fields['kode_satuan'],
        'VSATKECIL_JML'    => $rs_sat_kecil->fields['isikecil'],
        'VKONVERS'         => $this->get_list_satuan($base, $rs->fields['kode_brg']),
				*/
        'VKONVERS'         => $conv_txt[$rs->fields['kode_brg']],
      ));

      $tpl->parseConcatDynamic('row');
      $rs->MoveNext();
    }

    $tpl->assign(array(
      'VBARIS'  => $baris - 1,
    ));

    $this->tpl = $tpl;
  } /*}}}*/

  function sub_popup_select_item($base)/*{{{*/
  {
  	//$base->db->debug = true;
    $tpl = $base->_get_tpl('select_mst_barang2.html');
    $tpl->defineDynamicBlock(array('row'));
    
    $is_log = $this->get_var('is_log');
	$keyw   = trim($this->get_var('keyw',''));
    $cmd    = $this->get_var('cmd');
    $mod    = $this->get_var('mod');
    $tpl->assign(array(
                 'IS_LOG' => $is_log, 
                 'VKEY'   => $keyw,
                 'VMOD'   => $mod,
                 'VCMD'   => $cmd
            ));
    
    if($is_log=='t')
        $addSQL = " AND b.is_log='t'";
    else
        $addSQL = " AND (b.is_log='f' OR b.is_log IS NULL)";
            
    $sql =  "SELECT a.kode_brg, a.nama_brg, get_satuan(a.kode_brg) AS allsatuan, a.harga_beli 
             FROM mst_barang a
             INNER JOIN mst_golongan b ON (b.kode_golongan=a.kode_golbrg {$addSQL})
             WHERE UPPER(a.kode_brg) LIKE UPPER('%".trim($keyw)."%') OR UPPER(a.nama_brg) LIKE UPPER('%".trim($keyw)."%')
		     ORDER BY nama_brg ";
                 
	$p = new TeraNavbar($base);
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
    while (!$rs->EOF)
    {
			//---
			$sql_sat = "SELECT b.kode_satuan AS kode,b.satuan AS satuan FROM barang_satuan a,mst_satuan b WHERE a.kode_satuan=b.kode_satuan AND a.kode_brg='{$rs->fields['kode_brg']}'";
			$rs_sat = $base->dbquery($sql_sat);
			$sats = '';
            $harga_beli = number_format($rs->fields['harga_beli'],0,'','');
			while (!$rs_sat->EOF)
			{
				$sats .= "'{$rs_sat->fields['kode']}','{$rs_sat->fields['satuan']}',";
				$rs_sat->moveNext();
			}
			//---
            
      $allsat = $rs->fields['allsatuan'];
      $psat = ",'".str_replace(" ","','",trim($allsat))."'";
      if ($psat == ",''")
      {
        $psat = ",'{$rs->fields['kode_satuan']}'";
        $allsat = $rs->fields['kode_satuan'];
      }
      
      $nm_brg = $rs->fields['nama_brg'];
      $tpl->AssignDynamic('row', array(
        'VKODE'     => $rs->fields['kode_brg'],
        'VKODES'    => "'{$rs->fields['kode_brg']}',{$sats}'".htmlentities($nm_brg)."','{$harga_beli}'",
        'VITEM'     => $nm_brg,
        'VSAT'      => $allsat,
        'VHARGA'    => $rs->fields['harga_beli'] 
      ));
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }
    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_popup_select_supplier($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('select_mst_supplier.html');
    $tpl->defineDynamicBlock(array('row'));
	$keyw = trim($this->get_var('keyw',''));
    //$base->db->debug =true;
    $sql =  "SELECT kode_supp, nama_supp, tlp  
             FROM mst_supplier 
             WHERE UPPER(kode_supp) LIKE UPPER('%".$keyw."%') OR UPPER(nama_supp) LIKE UPPER('%".$keyw."%')
		     ORDER BY nama_supp ";
                 
	$p = new TeraNavbar($base);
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
    $no=1;
    while (!$rs->EOF)
    {
      $tpl->AssignDynamic('row', array(
        'VNO'      => $no++, 
        'VKODESUP' => $rs->fields['kode_supp'],
        'VNAMA'    => $rs->fields['nama_supp'],
        'VTELP'    => $rs->fields['tlp']
      ));
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }
 
    $this->tpl = $tpl;
  }/*}}}*/
 
  function sub_act_pesan_pr($base)/*{{{*/
  {
      // if($_SESSION['userdata']->pid=='1') $base->db->debug = true;

      $kode_brg      = $this->get_var('kode_brg');
      $status_item   = $this->get_var('status_item');
      $kode_satuan   = $this->get_var('kode_satuan');
      $kode_supp     = $this->get_var('kode_supp');
      $jumlah        = $this->get_var('jumlah');
      $is_rop        = $this->get_var('is_rop');
      $harga         = $this->get_var('harga');
      $subtotal      = $this->get_var('sub_total');
      $status_pr     = $this->get_var('status');
      $is_log        = $this->get_var('is_log');
      $from          = $this->get_var('from');
      $mod           = $this->get_var('mod');
      $stok_min           = $this->get_var('stok_min');
      $stok_max           = $this->get_var('stok_max');
      $disc_persen           = $this->get_var('disc_persen');
      $disc_rp           = $this->get_var('disc_rp');
      $kode_satuan_awal           = $this->get_var('kode_satuan_awal');
      $param_kode_pr = ($is_log=='t')?'PR LOGISTIC':'PR PHARMACY'; 
      $record        = array();
      $thrid = $this->get_var('thrid');	
      $fre = $this->get_var('fre');
      $usage = $this->get_var('usage');
      $usage_31 = $this->get_var('usage_31');
      $max_usage = $this->get_var('max_usage');
      $po = $this->get_var('po');
      $pr = $this->get_var('pr');
      $saldo = $this->get_var('saldo');
      $saldo_expired = $this->get_var('saldo_expired');
      $sisa_stok = $this->get_var('sisa_stok');
      $alasan_pembelian = $this->get_var('alasan_pembelian');
      $saldo_ins_farmasi = $this->get_var('saldo_ins_farmasi'); # myTask : print PR
      $is_inpatient = $this->get_var('is_inpatient');
      $is_aset = $this->get_var('is_aset');
      $nama_free = $this->get_var('nama_brg');
      $prefix_kode_brg = $this->get_var('prefix_item'); // is_bayangan

      $is_bayangan = $this->get_var('is_bayangan','f'); // is_bayangan

	   //$this->myprint_r($sisa_stok);

      if($is_log=='t' && $is_aset=='t'){
        $param_kode_pr = 'PR LOG ASSET';
      }
        
      if(is_array($this->get_var('kode_brg')))
      {
          $record['kode_spbgk']      = ($is_log == 't')
            ? $base->dbGetOne("select get_next_kode_pr('$param_kode_pr')")
            : $base->dbGetOne("select get_next_kode_pr('$param_kode_pr', '$is_inpatient')");
    	    $record['kode_po']         = $base->dbGetOne("select nextval('spb_gudang_kecil_kode_po_seq') as kode");
          $record['tgl_spbgk']       = ($this->get_var('tgl_spbgk')=='')?date('Y-m-d'):date('Y-m-d',strtotime($this->get_var('tgl_spbgk')));
          $record['keterangan']      = $this->get_var('keterangan');
          $record['status']          = $status_pr;
          $record['total']           = $this->get_var('total');
          $record['kode_gk']         = $this->get_var('kode_gk');
          $record['petugas_peminta'] = trim(sprintf("%99s",$_SESSION['userdata']->real_name));
    	    $record['create_id']       = $_SESSION['userdata']->pid;
          $record['modify_id']       = $_SESSION['userdata']->pid;
    	    $record['is_purchase']     = 't';
          $record['is_inpatient']    = $is_inpatient ?: 'null';
          $record['is_aset']    = $is_aset ?: 'null';
          $record['is_bayangan']     = $is_bayangan;
    
          if($is_log=='t')
    	     $record['is_obat']  = 'f';
          else
             $record['is_obat']  = 't';
             
          $sql = "SELECT * FROM spb_gudang_kecil WHERE 1=2";
          $rs  = $base->dbquery($sql);
          $sql = "SELECT * FROM spb_gudang_kecil_d WHERE 1=2";
          $rss = $base->dbquery($sql);
    							
          $sql  = $base->db->getInsertSQL($rs,$record);
          $base->kcfg['soft_error'] = true;
          
          $base->db->beginTrans();
          //$base->db->query($this->lock_table);
          $base->dbQuery($this->sql_lock);

          $ok = $base->dbquery($sql);
          $zz =1;  
          foreach($kode_brg as $id=>$value)
          {
            if (!$ok) break;

            $kode_spbgk 	 = $record['kode_spbgk'];
		    $kode_gk_ruangan = $this->get_var('kode_gk');
		    $kode_spbgk_d	 = $this->_get_next_po_ruang_detail($record['kode_spbgk'],$zz++);
		    $status     	 = ($status_item[$id]=="urgent")? 1:2;
		    $kode_po		 = $record['kode_po'];

        $sql_saldo = "SELECT mb.kode_satuan, SUM(CASE WHEN gt.kode_gk = $kode_gk_ruangan AND DATE(gt.reff_date) > DATE(NOW()) THEN gt.vol * bs.isikecil ELSE 0 END) AS saldo_gudang,
                      SUM(gt.vol * bs.isikecil) AS saldo_rs
                    FROM gl_transdetail gt
                    INNER JOIN barang_satuan bs ON bs.kode_brg = gt.kode_brg AND bs.kode_satuan = gt.kode_satuan
                    INNER JOIN mst_barang mb ON mb.kode_brg = gt.kode_brg
                    WHERE gt.kode_brg IS NOT NULL AND gt.kode_gk IS NOT NULL AND gt.vol IS NOT NULL AND gt.reff_date IS NOT NULL
                        AND gt.kode_satuan IS NOT NULL AND gt.gttid IS NOT NULL AND gt.kode_brg = '".$kode_brg[$id]."'
                    GROUP BY mb.kode_satuan";
        $rs_saldo = $base->dbQuery($sql_saldo);

        $saldo_gudang = $saldo_rs = 0;
        if (!$rs_saldo->EOF)
        {
          $saldo_gudang = $rs_saldo->fields['saldo_gudang'].' ('.$rs_saldo->fields['kode_satuan'].')';
          $saldo_rs = $rs_saldo->fields['saldo_rs'].' ('.$rs_saldo->fields['kode_satuan'].')';
        }

        $keterangan_detail_pr = json_encode(array(
            'fre' => $fre[$id],
            'usage' => $usage[$id],
            'usage_31' => $usage_31[$id],
            'po' => $po[$id],
            'pr' => $pr[$id],
            'max_usage' => $max_usage[$id],
            'saldo' => $saldo[$id],
            'saldo_expired' => $saldo_expired[$id],
            'saldo_gk' => $sisa_stok[$id],
            'saldo_gudang'  => $saldo_gudang,
            'saldo_rs'      => $saldo_rs,
            'saldo_ins_farmasi' => $saldo_ins_farmasi, # myTask : print PR
        ));

              $thrid[$id] = (!is_numeric($thrid[$id])) ? 0 : $thrid[$id];

              if ($is_bayangan != 't') {
                $kode_brg[$id] = "'{$kode_brg[$id]}'";
              } else {
                $kode_brg[$id] = "get_next_kode_brg('{$prefix_kode_brg[$id]}')";
              }
          
            $sql = "INSERT INTO spb_gudang_kecil_d 
                          (kode_spbgk_d, kode_po, kode_spbgk, kode_brg, kode_satuan, kode_supp,
                           banyak, harga_dasar, sub_total, status_item, 
                           kode_gk_ruangan, is_approve,stok_min,stok_max,discount,discount_persen,kode_satuan_awal,thrid, keterangan_detail_pr, alasan_pembelian, nama_barang, prefix_kode_brg)
                    VALUES('".$kode_spbgk_d."',".$kode_po.",'".$kode_spbgk."',".$kode_brg[$id].",'".$kode_satuan[$id]."',
                           '".$kode_supp[$id]."',".$jumlah[$id].",".$harga[$id].",".$subtotal[$id].",".$status.",
                           ".$kode_gk_ruangan.",'f','".$stok_min[$id]."','".$stok_max[$id]."',".$disc_rp[$id].",".$disc_persen[$id].",'".$kode_satuan_awal[$id]."','".$thrid[$id]."','$keterangan_detail_pr','".$alasan_pembelian[$id]."',
                          '".$nama_free[$id]."', '".$prefix_kode_brg[$id]."')";
            $ok  = $base->dbquery($sql);	
          }

          # KHUSUS ROP UPDATE STATUS PR NYA SUPAYA GA MUNCUL DI KERANJANG

        if($is_rop == 'yes')
        {
           $thrid = $this->get_var('thrid', array());

            $data_rop = array();
            $periode_pesan = $base->dbGetone("SELECT max(coalesce(periode_pesan,0)) FROM history_rop where create_id = '".$_SESSION['userdata']->pid."'")+1;
           foreach ($thrid as $c => $d) {
              if ($d != 'undefined') {
                $data_rop['periode_pesan'] = $periode_pesan;
                $data_rop['status_pr']     = 2;
                $sqla = "SELECT * FROM history_rop where thrid = '".$d."'";
                $rsa  = $base->dbQuery($sqla);
                $update_a = $base->db->GetUpdateSQL($rsa,$data_rop);
                $oks = $base->dbQuery($update_a);
              }
           }
        }
        # END
		  
		  if ($base->db->debug ) {
			 $base->db->rollbackTrans();
			 die('DEBUG');
		  }

          if ($ok)
          {
            $base->db->commitTrans();
            //$base->db->rollbackTrans();
            /*echo "<script language='javascript'>
                      window.alert('Pembuatan Purchase Request Berhasil')
                 </script>";
            
                echo"<script>
                      if(confirm('Print PR ?'))
                          window.open('print.php?mod=print_po_rev&cmd=print_pr&kode_spbgk=".$record['kode_spbgk']."','print_pr','scrollbars=1');
                      location.replace('?mod=".$mod."&cmd=list_pr&is_log=".$is_log."&is_inpatient=".$is_inpatient."&from=".$from."&".MYSID."');      
                  </script>";   */
	     if($is_rop == 'yes')
            {
              echo "<script language='javascript'>
                      window.alert('Pembuatan Purchase Request Berhasil')
                 </script>";
            
                echo"<script>
                      if(confirm('Print PR ?'))
                           //window.opener.location.replace('?mod=farmasi_report_apotek_nh&cmd=list_keranjang_rop&is_log=".$is_log."&is_reload=t');
                           window.open('cetak.php?mod=print_po_rev&cmd=print_pr&kode_spbgk=".$record['kode_spbgk']."','print_pr','scrollbars=1');
                           window.opener.location.replace('?mod=".$mod."&cmd=list_pr&is_log=".$is_log."&is_inpatient=".$is_inpatient."&is_aset=".$is_aset."&from=".$from."&".MYSID."');
                           window.close();  
                  </script>";
            }
            else
            {
            echo "<script language='javascript'>
                      window.alert('Pembuatan Purchase Request Berhasil')
                 </script>";
            
                echo"<script>
                      if(confirm('Print PR ?'))
                          window.open('cetak.php?mod=print_po_rev&cmd=print_pr&kode_spbgk=".$record['kode_spbgk']."','print_pr','scrollbars=1');
                      location.replace('?mod=".$mod."&cmd=list_pr&is_log=".$is_log."&is_inpatient=".$is_inpatient."&is_aset=".$is_aset."&from=".$from."&".MYSID."');      
                  </script>";          
              
            }       
          }
          else
          {
            $this->page_msg = str_replace("\n","",addslashes("Error: ".$base->db->errorMsg()." $sql"));
            $base->db->rollbackTrans();
            echo "<script language='javascript'>
                      window.alert('Pembuatan Purchase Request GAGAL !');
                      location.replace('?mod=".$mod."&cmd=pesan_pr&act=act_pesan&is_log=".$is_log."&is_inpatient=".$is_inpatient."&is_aset=".$is_aset."&from=".$from."');         
                  </script>";
          }
        
      }
      else
      {
          echo "<script language='javascript'>
                      window.alert('Data PR belum diisi...!');  
                      location.replace('?mod=farmasi_purchasing&cmd=pesanPO&act=act_pesanPO&is_log=$is_log&is_inpatient=$is_inpatient&is_aset=".$is_aset."');
                </script>";
          return $this->sub_pesanPO($base);
      }
    
  }/*}}}*/
   
   function sub_act_pesan($base)/*{{{*/
   {
    // if ($this->S['userdata']->pid == 1) $base->db->debug = true;
		$u = new User($base,'auth');
		$u->Q['cmd'] = 'pesan';
		$u->Q['mod'] = 'farmasi_purchasing';
		$u->sub_auth($base);
		
    $isf    = $this->get_var('is_farmasi','t');
    $is_log = $this->get_var('is_log');        
    $from   = $this->get_var('from');
		
		if($from=='depo')
			$vmod = 'depo_purchasing';
		else
			$vmod = 'farmasi_purchasing';
		
    if (is_array($_SESSION['input_brg']))
    {
      $record['keterangan']      = $this->get_var('keterangan');
      $record['status']          = 1;
      $record['total']           = $this->get_var('total');
      $record['kode_gk']         = $this->get_var('kode_gk');
      $record['petugas_peminta'] = trim(sprintf("%99s",$_SESSION['userdata']->real_name));
	    $record['create_id']       = $_SESSION['userdata']->pid;
      $record['modify_id']       = $_SESSION['userdata']->pid;
	    $record['is_purchase']     = 't';
	  
      if($is_log)
	     $record['is_obat']  = 'f';
      else
         $record['is_obat']  = 't';
         
      $sql = "SELECT * FROM spb_gudang_kecil WHERE 1=2";
      $rs  = $base->dbquery($sql);
      $sql = "SELECT * FROM spb_gudang_kecil_d WHERE 1=2";
      $rss = $base->dbquery($sql);

      //TODO: check RACE Condition
      //$record['kode_spbgk'] = ($isf=='t')?$base->dbGetOne("select get_next_spbgk()"):$base->dbGetOne("select get_next_sprgk()");
	  
	  $record['kode_spbgk'] = $base->dbGetOne("select get_next_po_ruang()");
	  $record['kode_po']    = $base->dbGetOne("select nextval('spb_gudang_kecil_d_kode_po_d_seq') as kode");
							
      $sql  = $base->db->getInsertSQL($rs,$record);
      $base->kcfg['soft_error'] = true;
      
      $base->db->beginTrans();

      $ok = $base->dbquery($sql);
      $zz=1;
      foreach($_SESSION['input_brg'] as $k=>$v)
      {
        if (!$ok) break;
        
        $v['modify_id']   	  = $_SESSION['userdata']->pid;
        $v['create_id']  	  = $_SESSION['userdata']->pid;
        $v['kode_spbgk'] 	  = $record['kode_spbgk'];
    		$v['kode_gk_ruangan'] = $this->get_var('kode_gk');
    		$v['kode_spbgk_d']	  = $this->_get_next_po_ruang_detail($record['kode_spbgk'],$zz);
    		$v['status_item'] 	  = ($v['status_item']=="urgent")? 1:2;
    		$v['kode_po']		  = $record['kode_po'];
    		$v['keterangan_detail_pr'] = $v['note'];
    		$v['note'] = '';
        
        $sql = $base->db->getInsertSQL($rss,$v);		
        $ok  = $base->dbquery($sql);
				$zz++;		
      }

	  if($base->db->debug==1)
	  {
        $base->db->rollbackTrans();
		    die('DEBUG.....');
	  }

      if ($ok)
      {
        $base->db->commitTrans();
        //$base->db->rollbackTrans();
        unset($_SESSION['input_brg']);
        echo "<script language='javascript'>
                    window.alert('Pembuatan PR Berhasil.');
                    location.replace('?mod=".$vmod."&cmd=list_pr&is_log=".$is_log."&from=".$from."&".MYSID."');         
              </script>";
      }
      else
      {
        $this->page_msg = str_replace("\n","",addslashes("Error: ".$base->db->errorMsg()." $sql"));
        $base->db->rollbackTrans();
        echo "<script language='javascript'>
                    window.alert('Pembuatan PR Gagal.');
                    location.replace('?mod=".$vmod."&cmd=pesan&act=act_pesan&is_log=".$is_log."&from=".$from."');         
              </script>";
      }
    }
    else
    {
      echo "<script language='javascript'>
                    window.alert('Tidak ada item yang dipesan.');
                    location.replace('?mod=".$vmod."&cmd=list_pr&is_log=".$is_log."&from=".$from."');         
            </script>";
    }
    $this->tpl = $tpl;
      
  }/*}}}*/
  
  function sub_actedit($base)/*{{{*/
  {
   // var_dump($_SESSION['input_brg']);
    
    
    //$base->db->debug=1;
		$u = new User($base,'auth');
		$u->Q['cmd'] = 'list_pr';
		$u->Q['mod'] = 'farmasi_purchasing';
		$u->sub_auth($base);
        
		$isf        = $this->get_var('is_farmasi','t');
		$kode_spbgk = $this->get_var('kode_spbgk');
        $is_log     = $this->get_var('is_log');
        $from       = $this->get_var('from');
		
		if($from=='depo')
			$vmod = 'depo_purchasing';
		else
			$vmod = 'farmasi_purchasing';
			
    if (is_array($_SESSION['input_brg']))
    {     
      $sql = "SELECT * FROM spb_gudang_kecil_d WHERE 1=2";
      $rss = $base->dbquery($sql);
      $sql_edit = "SELECT * FROM spb_gudang_kecil WHERE kode_po=".$this->get_var('kode_po');
      $rs_edit = $base->dbquery($sql_edit);
      //TODO: check RACE Condition
      //$record['kode_spbgk'] = ($isf=='t')?$base->dbGetOne("select get_next_spbgk()"):$base->dbGetOne("select get_next_sprgk()");
	  	  
      $record['keterangan'] = $this->get_var('keterangan');
      $record['kode_gk']    = $this->get_var('kode_gk');
      $record['total']      = $this->get_var('total');
      
      $sql2 = $base->db->GetUpdateSQL($rs_edit,$record);
      $base->kcfg['soft_error'] = true;
      
      $base->db->beginTrans();
      
      $ok = $base->dbquery($sql2);
       
      if($ok)
        $ok = $base->dbquery("DELETE FROM spb_gudang_kecil_d WHERE kode_po=".$this->get_var('kode_po'));
        
      $zz=1;
      foreach($_SESSION['input_brg'] as $k=>$v)
      {
        if (!$ok) break;
        $v['modify_id']  	= $_SESSION['userdata']->pid;
        $v['create_id']  	= $_SESSION['userdata']->pid;
        $v['kode_spbgk'] 	= $kode_spbgk;
		$v['kode_gk_ruangan'] = $this->get_var('kode_gk');
		$v['kode_spbgk_d']	= $this->_get_next_po_ruang_detail($kode_spbgk,$zz);
		$v['status_item'] 	= ($v['status_item']=="urgent")? 1:2;
		$v['kode_po']		= $this->get_var('kode_po');
		$v['keterangan_detail_pr'] = $v['note'];
		$v['note'] = '';
        $sql = $base->db->getInsertSQL($rss,$v);		
        $ok  = $base->dbquery($sql);
		$zz++;		
      }

      if ($ok)
      {
        $base->db->commitTrans();
        //$base->db->rollbackTrans();
        unset($_SESSION['input_brg']);
                 
        echo "<script language='javascript'>
                    window.alert('Update Data PR Berhasil.');
                    location.replace('?mod=".$vmod."&cmd=list_pr&is_log=".$is_log."&from=".$from."');         
              </script>";
      }
      else
      {
        $this->page_msg = str_replace("\n","",addslashes("Error: ".$base->db->errorMsg()." $sql"));
        $base->db->rollbackTrans();
        echo "<script language='javascript'>
                    window.alert('Update Data PR Gagal.');
                    location.replace('?mod=".$vmod."&cmd=list_pr&is_log=".$is_log."&from=".$from."');         
              </script>";
      }
    }
    else
    {
      echo "<script language='javascript'>
                    window.alert('Tidak ada item yang dipesan.');
                    location.replace('?mod=".$vmod."&cmd=list_pr&from=".$from."');         
              </script>";
    }
    
    //var_dump($_SESSION['input_brg']);
   
   $this->tpl = $tpl;
  }/*}}}*/

  function sub_acteditPO ($base) /*{{{*/
  {
  //   if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

    $u = new User($base,'auth');
    $u->Q['cmd'] = 'list_po';
    $u->Q['mod'] = 'farmasi_purchasing';
    $u->sub_auth($base);

    $pid          = $_SESSION['userdata']->pid;
    $po_id        = $this->get_var('po_id');
    $kode_supp    = $this->get_var('kode_supp');
    $kode_spbgb   = $this->get_var('kode_spbgb');
    $kode_spbgb_d = $this->get_var('kode_spbgb_d');
    $kode_brg     = $this->get_var('kode_brg');
    $jumlah       = $this->get_var('jumlah');
    $harga_satuan = $this->get_var('harga_rp');
    $harga_satuan_curr = $this->get_var('harga_curr');
    $tgl2         = ($this->get_var('tgl2')=='')?'null':"'".$this->get_var('tgl2')."'";
    $subtot_rp    = $this->get_var('subtotal_rp');
    $ppn_rp       = $this->get_var('ppn_rp',0);
    $ongkir       = $this->get_var('ongkir',0);
    $discount     = $this->get_var('discount');
    $diskonrp     = $this->get_var('diskon_rp');
    $total        = $this->get_var('totalall');
    $kode_detail  = implode(',',$kode_spbgb_d);
    $keterangan   = $this->get_var('keterangan');
    $term         = ($this->get_var('term')=='')?$this->get_var('term_free'):$this->get_var('term');
    $note_revisi  = $this->get_var('note_revisi');
    $petugas      = $_SESSION['userdata']->real_name;
    $ppn          = $this->get_var('ppn',0);
    $is_log       = $this->get_var('is_log');
    $diskon_final = $this->get_var('diskon_final',0);
    $is_inpatient = $this->get_var('is_inpatient');
    
    $base->db->beginTrans();
    
    //$ada_po = $base->dbGetOne("SELECT po_id FROM spb_gudang_besar_backup WHERE po_id={$po_id}");	

    $ok = true;
       	
    $revno_old = $base->dbGetOne("SELECT revno FROM spb_gudang_besar WHERE po_id={$po_id}");
    //$kode_po   = $base->dbGetOne("SELECT SUBSTRING(kode_spbgb,1,19) FROM spb_gudang_besar WHERE po_id={$po_id}"); //jika fungsi get_next_spbgb() diubah, yang ini jgn lupa diubah jg
    $revno     = $revno_old+1;

    //$kode_po = $kode_po.'-REV'.$revno;
    // $kode_revisi = '-REV'.$revno;
    $kode_revisi = '';
    if($ok)
        $ok = $base->dbQuery("INSERT INTO spb_gudang_besar_backup SELECT * FROM spb_gudang_besar WHERE po_id=$po_id");
    
    if($ok)
        $ok = $base->dbQuery("INSERT INTO spb_gudang_besar_d_backup SELECT * FROM spb_gudang_besar_d WHERE po_id=$po_id");
    
    if($ok)
        $ok = $base->dbQuery("UPDATE spb_gudang_besar_backup SET modify_time=now(), create_time=now(), petugas_peminta='{$petugas}', create_id=$pid, modify_id=$pid, note_revisi='{$note_revisi}' WHERE po_id=$po_id AND revno=$revno_old");
    
    if($ok)
        $ok = $base->dbQuery("UPDATE spb_gudang_besar SET kode_supp='{$kode_supp}', project_code='{$kode_revisi}', keterangan='{$keterangan}', term='{$term}', --tgl_spbgb=now(), 
				request_ddate=$tgl2, revno=$revno, totalall={$total}, ppn={$ppn_rp}, ongkir={$ongkir}, modify_id={$pid}, modify_time=now(), note_revisi='{$note_revisi}', diskon_final={$diskon_final} WHERE po_id={$po_id}");
    
    foreach($kode_brg as $id=>$value)
    {
        if (!$ok) break;
        $cek_telah_terima = $base->dbGetOne("SELECT SUM(vol) FROM gl_transdetail WHERE gttid=5 AND kode_brg='".$kode_brg[$id]."' AND other_reff_code='".$kode_spbgb."' AND gttid_sub_type<>'bonus'");
       
        if($cek_telah_terima>$jumlah[$id])
        {
            $base->db->rollbackTrans();
            die("<script language='javascript'>
                    window.alert('Item ".$kode_brg[$id]." telah diterima sebanyak ".$cek_telah_terima.". \\t \\n Jumlah edit item PO tidak boleh kurang dari item yang telah diterima');
                    location.replace('?mod=farmasi_purchasing&cmd=pesanPO&act=acteditPO&po_id={$po_id}&spbgb={$kode_spbgb}&is_log=$is_log&is_inpatient=$is_inpatient&is_lab=$is_lab');         
                </script>");
        }
        
	    $disc         = ($discount[$id]=='')?0:$discount[$id];
        $diskon_rp    = ($diskonrp[$id]=='')?0:$diskonrp[$id];
        $kode_pabrik = $base->dbGetone("SELECT kode_pabrik from mst_barang where kode_brg='".$kode_brg[$id]."'");// update kode pabrik juga, permintaan kang ervil - add by isal


        $sql = "UPDATE spb_gudang_besar_d SET banyak=".$jumlah[$id].", harga_satuan=".$harga_satuan[$id].",harga_satuan_curr=".$harga_satuan_curr[$id].",discount=".$disc.",discount_rp=".$diskon_rp.", subtot=".$subtot_rp[$id].", ppnrp={$ppn_rp}, ongkir={$ongkir}, ppn={$ppn}, revno={$revno},kode_pabrik='".$kode_pabrik."'
                WHERE kode_spbgb_d=".$kode_spbgb_d[$id];
        $ok = $base->dbquery($sql);
    }
    
    if($ok) 
    {
        $ok = $base->dbQuery("DELETE FROM spb_gudang_besar_d WHERE po_id={$po_id} AND kode_spbgb_d NOT IN({$kode_detail})");
    }
    
    if($base->db->debug)
    {
        $base->db->rollbackTrans();
        die("DEBUGCX");
    }
    
    if ($ok)
    {
      $base->db->commitTrans();
      //$base->db->rollbackTrans();
      echo "<script language='javascript'>
                window.alert('Data PO telah disimpan !');
                location.replace('?mod=farmasi_purchasing&cmd=list_po&is_log=$is_log&is_inpatient=$is_inpatient');         
            </script>";          
    }
    else
    {
      $this->page_msg = str_replace("\n","",addslashes("Error: ".$base->db->errorMsg()." $sql"));
      $base->db->rollbackTrans();
      echo "<script language='javascript'>
                window.alert('Update data PO Gagal ...!!!');
                location.replace('?mod=farmasi_purchasing&cmd=pesanPO&act=act_pesanPO&po_id={$po_id}&spbgb={$kode_spbgb}&is_log=$is_log&is_inpatient=$is_inpatient');         
            </script>";
    }

  }/*}}}*/
  
  function sub_actedit_pr($base)/*{{{*/
  {
    // if($_SESSION['userdata']->pid==1)$base->db->debug=true;
	
    $pid             = $_SESSION['userdata']->pid;
    $kode_spbgk      = $this->get_var('kode_spbgk');
    $kode_po         = $this->get_var('kode_po');
    $kode_po_d       = $this->get_var('kode_po_d');
    $kode_detail     = implode(',',$kode_po_d);
    $kode_brg        = $this->get_var('kode_brg');
    $status_item     = $this->get_var('status_item');
    $kode_satuan     = $this->get_var('kode_satuan');
    $kode_supp       = $this->get_var('kode_supp');
    $jumlah          = $this->get_var('jumlah');
    $harga           = $this->get_var('harga');
    $subtotal        = $this->get_var('sub_total');
    $status_pr       = $this->get_var('status');
    $total           = $this->get_var('total');  
    $jum_pr          = $this->get_var('jum_pr');
    $tgl_spbgk       = ($this->get_var('tgl_spbgk')=='')?date('Y-m-d'):date('Y-m-d',strtotime($this->get_var('tgl_spbgk')));
    $keterangan      = $this->get_var('keterangan');
    $kode_gk         = $this->get_var('kode_gk');
    $petugas_peminta = trim(sprintf("%99s",$_SESSION['userdata']->real_name));
    $modify_id       = $_SESSION['userdata']->pid;
    $is_log          = $this->get_var('is_log');
    $from            = $this->get_var('from');
    $mod             = $this->get_var('mod');
    $stok_min	     = $this->get_var('stok_min');
    $stok_max 	     = $this->get_var('stok_max');
    $disc_rp	     = $this->get_var('disc_rp');
    $disc_persen     = $this->get_var('disc_persen');
    $fre = $this->get_var('fre');
    $usage = $this->get_var('usage');
    $usage_31 = $this->get_var('usage_31');
    $max_usage = $this->get_var('max_usage');
    $po = $this->get_var('po');
    $pr = $this->get_var('pr');
    $saldo = $this->get_var('saldo');
    $saldo_expired = $this->get_var('saldo_expired');
    $sisa_stok = $this->get_var('sisa_stok');
    $alasan_pembelian = $this->get_var('alasan_pembelian');

    $is_inpatient = $this->get_var('is_inpatient');
    $is_bayangan      = $this->get_var('is_bayangan','f');
    $nama_brg = $this->get_var('nama_brg'); // is_bayangan
    $prefix_kode_brg = $this->get_var('prefix_item'); // is_bayangan
    $prefix_kode_brg_orig = $this->get_var('prefix_item_orig'); // is_bayangan

    if(is_array($this->get_var('kode_brg')))
    {
        $base->db->beginTrans();
        $base->dbQuery($this->sql_lock);
        
        $status_app = $base->dbGetOne("SELECT nomorpr FROM approval_proses WHERE nomorpr='".$kode_spbgk."'");
        
        if($status_app!='')
        {
            $base->db->rollbackTrans();
            die("<script language='javascript'>
                    window.alert('Update PR ditolak, PR telah diproses pada level Approval !');
                    location.replace('?mod=$mod&cmd=list_pr&is_log=$is_log&is_inpatient=$is_inpatient&from=$from');         
                  </script>");
        }
        
        $sql = "UPDATE spb_gudang_kecil 
                       SET tgl_spbgk='".$tgl_spbgk."', 
                           keterangan='".$keterangan."', 
                           total=".$total.", 
                           status='".$status_pr."',
                           kode_gk=".$kode_gk.",
                           petugas_peminta='".$petugas_peminta."',
                           is_bayangan='".$is_bayangan."',
                           modify_time=now(),
                           modify_id=".$modify_id."
                WHERE kode_spbgk='".$kode_spbgk."'";
        
        $ok  = $base->dbQuery($sql);
        
        if($ok) 
        {
          $sql = "SELECT * FROM spb_gudang_kecil_d WHERE kode_spbgk = '$kode_spbgk' AND kode_po_d NOT IN ($kode_detail)";
          $rs = $base->dbQuery($sql);

          while (!$rs->EOF) {
            $thrid = intval($rs->fields['thrid']);

            if ($thrid <> 0)
              $this->_update_keranjang_rop ($base, $thrid);

            $rs->MoveNext();
          }

          $ok = $base->dbQuery("DELETE FROM spb_gudang_kecil_d WHERE kode_spbgk='{$kode_spbgk}' AND kode_po_d NOT IN({$kode_detail})");
        }
        
        // $zz =intval($base->dbGetOne("SELECT MAX(substring(kode_spbgk_d,22,4)) FROM spb_gudang_kecil_d WHERE kode_spbgk='$kode_spbgk'"));
        $zz =intval($base->dbGetOne("SELECT MAX(RIGHT(kode_spbgk_d, 4)) FROM spb_gudang_kecil_d WHERE kode_spbgk='$kode_spbgk'"));
	//$zz = $jum_pr;
        foreach($kode_brg as $id=>$value)
        {
          if (!$ok) break;
          
          $kode_gk_ruangan = $this->get_var('kode_gk');
    	  $status     	   = ($status_item[$id]=="urgent")? 1:2;

        $sql_saldo = "SELECT mb.kode_satuan, SUM(CASE WHEN gt.kode_gk = $kode_gk_ruangan AND DATE(gt.reff_date) > DATE(NOW()) THEN gt.vol * bs.isikecil ELSE 0 END) AS saldo_gudang,
                      SUM(gt.vol * bs.isikecil) AS saldo_rs
                    FROM gl_transdetail gt
                    INNER JOIN barang_satuan bs ON bs.kode_brg = gt.kode_brg AND bs.kode_satuan = gt.kode_satuan
                    INNER JOIN mst_barang mb ON mb.kode_brg = gt.kode_brg
                    WHERE gt.kode_brg IS NOT NULL AND gt.kode_gk IS NOT NULL AND gt.vol IS NOT NULL AND gt.reff_date IS NOT NULL
                        AND gt.kode_satuan IS NOT NULL AND gt.gttid IS NOT NULL AND gt.kode_brg = '".$kode_brg[$id]."'
                    GROUP BY mb.kode_satuan";
        $rs_saldo = $base->dbQuery($sql_saldo);

        $saldo_gudang = $saldo_rs = 0;
        if (!$rs_saldo->EOF)
        {
          $saldo_gudang = $rs_saldo->fields['saldo_gudang'].' ('.$rs_saldo->fields['kode_satuan'].')';
          $saldo_rs = $rs_saldo->fields['saldo_rs'].' ('.$rs_saldo->fields['kode_satuan'].')';
        }

        $keterangan_detail_pr = json_encode(array(
            'fre' => $fre[$id],
            'usage' => $usage[$id],
            'usage_31' => $usage_31[$id],
            'max_usage' => $max_usage[$id],
            'po' => $po[$id],
            'pr' => $pr[$id],
            'saldo' => $saldo[$id],
            'saldo_expired' => $saldo_expired[$id],
            'saldo_gk' => $sisa_stok[$id],
            'saldo_gudang'  => $saldo_gudang,
            'saldo_rs'      => $saldo_rs,
        ));
              
          if($kode_po_d[$id]=='-1')
          {
              $kode_spbgk_d	   = $this->_get_next_po_ruang_detail($kode_spbgk,++$zz);

              if ($is_bayangan != 't') {
                $kode_brg[$id] = "'{$kode_brg[$id]}'";
              } else {
                $kode_brg[$id] = "get_next_kode_brg('{$prefix_kode_brg[$id]}')";
              }

              $sql = "INSERT INTO spb_gudang_kecil_d 
                            (kode_spbgk_d, kode_po, kode_spbgk, kode_brg, kode_satuan, kode_supp,
                             banyak, harga_dasar, sub_total, status_item, 
                             kode_gk_ruangan, is_approve,stok_min,stok_max,discount,discount_persen, keterangan_detail_pr, alasan_pembelian, nama_barang, prefix_kode_brg)
                      VALUES('".$kode_spbgk_d."',".$kode_po.",'".$kode_spbgk."',".$kode_brg[$id].",'".$kode_satuan[$id]."',
                             '".$kode_supp[$id]."',".$jumlah[$id].",".$harga[$id].",".$subtotal[$id].",".$status.",
                             ".$kode_gk_ruangan.",'f','".$stok_min[$id]."','".$stok_max[$id]."',".$disc_rp[$id].",".$disc_persen[$id].",'$keterangan_detail_pr','".$alasan_pembelian[$id]."', '".$nama_brg[$id]."', '".$prefix_kode_brg[$id]."')";
          }
          else
          {
              if ($is_bayangan == 't' && $prefix_kode_brg_orig[$id] != $prefix_kode_brg[$id]) {
                $addUpdateSQL = ", kode_brg = get_next_kode_brg('{$prefix_kode_brg[$id]}')";
              }

              $sql = "UPDATE spb_gudang_kecil_d 
                              SET -- kode_brg='".$kode_brg[$id]."',
                                kode_satuan='".$kode_satuan[$id]."',
                                kode_supp='".$kode_supp[$id]."',
                                banyak=".$jumlah[$id].",
                                harga_dasar=".$harga[$id].",
                                sub_total=".$subtotal[$id].",
                                status_item=".$status.",
                                kode_gk_ruangan=".$kode_gk_ruangan.",
                                keterangan_detail_pr='$keterangan_detail_pr',
                                alasan_pembelian='".$alasan_pembelian[$id]."',
                                prefix_kode_brg='".$prefix_kode_brg[$id]."'
                                ".$addUpdateSQL."
                      WHERE kode_spbgk='$kode_spbgk' AND kode_po_d=".$kode_po_d[$id];
          }
    	  $ok  = $base->dbquery($sql);	
        }

        if($base->db->debug==true)
  {
      $base->db->rollbackTrans();
       die("DEBUG");
  }
    
        if ($ok)
        {
          $base->db->commitTrans();
          //$base->db->rollbackTrans();
          echo "<script language='javascript'>
                    window.alert('Data PR telah disimpan !');
                    location.replace('?mod=$mod&cmd=list_pr&is_log=$is_log&is_inpatient=$is_inpatient&from=$from');         
                </script>";          
        }
        else
        {
          $base->db->rollbackTrans();
          echo "<script language='javascript'>
                    window.alert('Update data PR Gagal ...!');
                    location.replace('?mod=$mod&cmd=pesan_pr&act=actedit&is_log=$is_log&is_inpatient=$is_inpatient&id=$kode_spbgk&kode_po=$kode_po&from=$from');         
                </script>";
        }
    }
    else
    {
        echo "<script language='javascript'>
                  window.alert('List kosong. Update data PR Gagal ...!');
                  //location.replace('?mod=farmasi_purchasing&cmd=list_pr&act=act_pesanPO&po_id={$po_id}&spbgb={$kode_spbgb}&is_log=$is_log&is_inpatient=$is_inpatient');         
              </script>";
    }
  }/*}}}*/
  
  function sub_act_delete($base)/*{{{*/
  {
    $u = new User($base,'auth');
    $u->Q['cmd'] = 'list_pr';
    $u->Q['mod'] = 'farmasi_purchasing';
    $u->sub_auth($base);
    $kode_spbgk = $this->get_var('kode_spbgk');
    $kode_po    = $this->get_var('kode_po');
    $is_log     = $this->get_var('is_log');

    //$base->db->debug =true;
    
    $from = $this->get_var('from');
		
	if($from=='depo')
		$vmod = 'depo_purchasing';
	else
		$vmod = 'farmasi_purchasing';
        
    if($kode_po != '')
    {
        
        $base->db->beginTrans();
        
        $ok  = $base->dbquery("DELETE FROM spb_gudang_kecil WHERE kode_po='{$kode_po}'");
        
        if($ok)
            $ok  = $base->dbquery("DELETE FROM spb_gudang_kecil_d WHERE kode_po='{$kode_po}'");
            
        if($ok)
        {
            $base->db->commitTrans();
            //$base->db->rollbackTrans();
            unset($_SESSION['input_brg']);
            echo "<script language='javascript'>
                        window.alert('Data Purchase Request telah dihapus.');
                        location.replace('?mod=".$vmod."&cmd=list_pr&from=".$from."&is_log=".$is_log."&".MYSID."');         
                  </script>";
        }
        else
        {
            $base->db->rollbackTrans();
            echo "<script language='javascript'>
                        window.alert('Data Purchase Request gagal dihapus.');
                        location.replace('?mod=".$vmod."&cmd=edit_list&act=actedit&id=".$kode_spbgk."&from=".$from."&is_log=".$is_log."&".MYSID."');         
                  </script>";
            $tpl = $base->getMessagePage($base->getLang('Proses hapus data GAGAL.'));
        }        
    }
    
    $this->tpl = $tpl;
  }/*}}}*/
  
  
  function sub_act_delete_pr($base)/*{{{*/
  {
    // if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

    $kode_spbgk = $this->get_var('kode_spbgk');
    $is_log     = $this->get_var('is_log');
    $from       = $this->get_var('from');
    $is_inpatient = $this->get_var('is_inpatient');
    $force = $this->get_var('force');
		
	if($from=='depo')
		$vmod = 'depo_purchasing';
	else
		$vmod = 'farmasi_purchasing';
        
    if($kode_spbgk != '')
    {
        $base->db->beginTrans();
        $base->dbQuery($this->sql_lock);
        
				if ($force != 't') {
					$status_pr = $base->dbGetOne("SELECT nomorpr FROM approval_proses WHERE nomorpr='".$kode_spbgk."'");
					
					if($status_pr!='')
					{
						$base->db->rollbackTrans();
						die("<script language='javascript'>
								window.alert('Cancel PR ditolak, PR telah diproses pada level Approval !');
								location.replace('?mod=$vmod&cmd=list_pr&is_log=$is_log&from=$from');         
							</script>");
					}
					$ok = true;
				} else {
					$ok  = $base->dbquery("DELETE FROM approval_proses_d WHERE nomorpr_d ILIKE '{$kode_spbgk}%'");
					if ($ok) $ok  = $base->dbquery("DELETE FROM approval_proses WHERE nomorpr = '{$kode_spbgk}'");
				}

				//B: backup
				if ($ok) $ok = $base->dbQuery("INSERT INTO spb_gudang_kecil_backup SELECT NEXTVAL('spb_gudang_kecil_backup_backup_id_seq'), {$this->S['userdata']->pid}, now(), * FROM spb_gudang_kecil WHERE kode_spbgk = '{$kode_spbgk}'");
				if ($ok) $ok = $base->dbQuery("INSERT INTO spb_gudang_kecil_d_backup SELECT NEXTVAL('spb_gudang_kecil_d_backup_backup_d_id_seq'), {$this->S['userdata']->pid}, now(), a.* FROM spb_gudang_kecil_d a WHERE a.kode_po = (SELECT b.kode_po FROM spb_gudang_kecil b WHERE b.kode_spbgk = '{$kode_spbgk}')");
				//E: backup

        if ($ok) $ok  = $base->dbquery("DELETE FROM spb_gudang_kecil WHERE kode_spbgk='{$kode_spbgk}'");

        if ($ok) {
          $sql = "SELECT * FROM spb_gudang_kecil_d WHERE kode_spbgk = '$kode_spbgk'";
          $rs = $base->dbQuery($sql);

          while (!$rs->EOF) {
            $thrid = intval($rs->fields['thrid']);

            if ($thrid <> 0)
              $this->_update_keranjang_rop ($base, $thrid);

            $rs->MoveNext();
          }
        }
        
        if($ok)
            $ok  = $base->dbquery("DELETE FROM spb_gudang_kecil_d WHERE kode_spbgk='{$kode_spbgk}'");

        if ($base->db->debug) {
          $base->db->rollbackTrans();
          die('DEBUG');
        }
            
        if($ok)
        {
            $base->db->commitTrans();
            //$base->db->rollbackTrans();
            unset($_SESSION['input_brg']);
            echo "<script language='javascript'>
                        window.alert('Data Purchase Request telah dihapus.');
                        location.replace('?mod=".$vmod."&cmd=list_pr&from=".$from."&is_log=".$is_log."&is_inpatient=".$is_inpatient."&".MYSID."');         
                  </script>";
        }
        else
        {
            $base->db->rollbackTrans();
            echo "<script language='javascript'>
                        window.alert('Data Purchase Request gagal dihapus.');
                        location.replace('?mod=".$vmod."&cmd=edit_list&act=actedit&id=".$kode_spbgk."&from=".$from."&is_log=".$is_log."&is_inpatient=".$is_inpatient."&".MYSID."');         
                  </script>";
        }        
    }
    else
    {
        echo "<script language='javascript'>
                    window.alert('Data Purchase Request gagal dihapus.');
                    location.replace('?mod=".$vmod."&cmd=edit_list&act=actedit&id=".$kode_spbgk."&from=".$from."&is_log=".$is_log."&is_inpatient=".$is_inpatient."&".MYSID."');         
              </script>";
    }

  }/*}}}*/
  
  function sub_view_item($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('farmasi_purchasing_new.html');
   	$tpl->defineDynamicBlock('row');
   	$numitem = 0;
    //$base->db->debug = true;
    $id = $this->get_var('id');
    
		$from = $this->get_var('from');
		
		if($from=='depo')
			$vmod = 'depo_purchasing';
		else
			$vmod = 'farmasi_purchasing';
				
    $sql = "SELECT kode_po, tgl_spbgk, kode_gk, kode_spbgk, keterangan, total  
            FROM spb_gudang_kecil 
            WHERE kode_spbgk = '".$id."'";
    $rs  = $base->dbquery($sql);
    //var_dump($rs->Fields('kode_gk'));
    if(!$rs->EOF)
    {
        $sql_ruang = "SELECT nama_ruang, kode_ruang FROM v_ruang order by nama_ruang";
        
        $rs_ruang = $base->dbquery($sql_ruang);
        
        $list_ruang = $rs_ruang->getMenu2('kode_gk',$rs->fields['kode_gk'],false,0,true,'class="textbox" id="kode_gk"');
    
        $sql_item ="SELECT a.kode_brg, b.nama_brg, a.status_item, a.kode_satuan, 
                           c.satuan, a.harga_dasar, a.banyak, a.sub_total, a.kode_supp, d.nama_supp,  
                           a.keterangan_detail_pr AS keterangan, a.kode_po_d 
                    FROM spb_gudang_kecil_d a 
                           LEFT JOIN mst_barang b ON b.kode_brg = a.kode_brg 
                           LEFT JOIN mst_satuan c ON c.kode_satuan = a.kode_satuan 
                           LEFT JOIN mst_supplier d ON d.kode_supp = a.kode_supp 
                    WHERE kode_spbgk ='".$rs->fields['kode_spbgk']."'";
        $rs_item = $base->dbquery($sql_item);
        
        if($rs_item->EOF)
        {
             $tpl->assign('row','');
        }
        
        $i=0;$j=1;
        while(!$rs_item->EOF)
        {
            $statusItem = ($rs_item->fields['status_item'] == 2) ? 'REGULER' : 'URGENT';
            $tpl->assignDynamic('row', array(
								'VNORM'     => $j,
								'VKODE'     => $rs_item->fields['kode_brg'],
								'VITEM'     => $rs_item->fields['nama_brg'],
								'VJUMLAH'   => $rs_item->fields['banyak'],
								'VSUBTOTAL' => number_format($rs_item->fields['sub_total'],0,',','.'),
								'VNUM'      => $i,
								'BTN_REMOVE'=> "",
								'BTN_EDIT'=> "",
								'VSAT'      => $rs_item->fields['kode_satuan'],
								'VSUPP'     => $rs_item->fields['nama_supp'],
								'VNOTE'     => $rs_item->fields['note'],
								'KS'	    => $rs_item->fields['kode_supp'],
								'VHD'	    => number_format($rs_item->fields['harga_dasar'],0,',','.'),
								'HD'	    => $rs_item->fields['harga_dasar'],
								'VSTAT'     => $statusItem
        		));
            $i++;
            $j++;
   		    $tpl->parseConcatDynamic('row');            
            $rs_item->MoveNext();
        }
    }
    
    $tpl->assign(array(
					'VMOD' 			=> $vmod,
					'VFROM'			=> $from,
					'LIST'      => $base->getLang('View Detail Purchase Request'),
					'TGL'       => $base->getLang('Tanggal'),
					'RUANG'     => $base->getLang('Ruangan Pemesan'),
					'SID'       => MYSID,
					'NAMA_OBAT' => $base->getLang('Nama Obat'),
					'KODE_OBAT' => $base->getLang('Kode Obat'),
					'JUMLAH'    => $base->getLang('Jumlah'),
                    'IS_LOG'    => $this->get_var('is_log'),
					'Subtotal'  => $base->getlang('Subtotal'),
					'VTOTAL'    => number_format($rs->fields['total'],0,',','.'),//nilai total dengan format desimal utk view
					'VTOT'      => number_format($rs->fields['total'],0,'',''),        //nilai total tanpa desimal (menghindari perbedaan format decimal di DB)
					'NAMA'      => $base->getLang('Nama Pasien'),
					'SAT'       => $base->getLang('Satuan'),
					'KET'       => $base->getLang('Keterangan'),
					'INSERT'    => $base->getLang('Insert To List'),
					'Cancel Purchase Request'=> $base->getLang('Cancel Purchase Request'),
					'TURN_OFF'  => "disabled='disabled'",
					'ERR'       => '',
					'Kode_Item' => $base->getLang('KODE ITEM'),
					'Nama_Item' => $base->getLang('NAMA ITEM'),
					'Satuan'    => $base->getLang('SATUAN'),
					'Harga_Dasar'=>$base->getlang('HARGA DASAR'),
					'Jumlah'    => $base->getlang('JUMALH'),
					'Action'    => $base->getlang('ACTION'),
					//'VRUANG' => $rs->getMenu2('kode_gk',$this->get_var('kode_gk', $_SESSION['userdata']->ruang),true,false,0,'class="textbox" onChange="berubah(this.value);"'),
					'VRUANG'    => $list_ruang,
					//'VGK' => $rss->getMenu2('kode_gk',$this->get_var('kode_gb'),false,false,0,'class="textbox"'),
					'VKET'      => $rs->fields['keterangan'],
					'List_Barang_Pesanan'=>$base->getlang('List Barang Pesanan'),
					'Pesan Item'=>$base->getlang('Pesan Item'),
					'OFF'       => "disabled='disabled'",
					'HIDE'      => "display: none;",
					'HIDE1'     => "style='display: none;'",
					'HIDE2'     => "style='display: none;'"
    	));
        
    	$this->fill_date_options($base,$tpl); 
    $this->tpl = $tpl;
  }/*}}}*/
  
  function _get_next_po_ruang_detail($kode_po,$i)
  {
	if ($i <10){$nomor=$kode_po.'-000'.$i;}
	elseif ($i <100){$nomor=$kode_po.'-00'.$i;}
	elseif ($i <1000){$nomor=$kode_po.'-0'.$i;}
	else {$nomor=$kode_po.'-'.$i;}
	return $nomor;
  }
 
  function _duplicate_record($kode_brg, $kode_supp)
  {
  $ada = false;
  if(is_array($_SESSION['input_brg']))
  {   
      foreach($_SESSION['input_brg'] as $k=>$v)
      {
          if(($kode_brg == $v['kode_brg']) and ($kode_supp == $v['kode_supp']))
          {
              $ada = true;
              break;
          }   
      }
  }
  else return false;  

  return $ada;
  }


  function _duplicate_record2($nomorpr_d)
  {
  $ada = false;
  if(is_array($_SESSION['input_brg']))
  {   
      foreach($_SESSION['input_brg'] as $k=>$v)
      {
          if($nomorpr_d == $v['nomorpr_d'])
          {
              $ada = true;
              break;
          }   
      }
  }
  else return false;  

  return $ada;
  }
 
  function sub_add ($base)/*{{{*/
  {
    //global
    $tpl0 = $base->_get_tpl('one_var.html');

    //toolbar menu
    $tpl0->assign('ONE',$this->launch_app($base,'mainmenu','barmenu','',true));
    $tpl0->parseConcat();

    //init toolbar from here ...
    $tpl2 = $base->_get_tpl('mainmenu_barmenu_init.html');

    //reconstruct url
    $uri = $this->rewrite_url();

    $params = array(
      'find' => "?mod=farmasi_purchasing&cmd=search_project&".MYSID,
      'new' => "?mod=farmasi_purchasing&cmd=add&".MYSID,
      'refresh:function' => "{return location.replace('$uri');}",
      //'next:function' => "{return location.replace('{$uri}&next=y');}",
      //'previous:function' => "{return location.replace('{$uri}&prev=y');}",
    );
    loadclass('modules.mainmenu');
    $active_toolbar = mainmenu::init_toolbar($base,$params);
    $tpl2->assign('INIT_TOOLBAR',$active_toolbar);

    $tpl0->assign('ONE',$tpl2,'template');
    $tpl0->parseConcat();

    //INIT ADD
    //$base->db->debug = true;
    loadclass('modules.autogen');
    $ag = new autogen($base,'dummy');
    $ag->sub_preprocess($base,'farmasi_purchasings','add');
    $ag->do_add($base);

    //title ngga usah, udah di script
    $tpl0->assign('ONE',$ag->tpl,'template');
    $tpl0->parseConcat();

    $this->tpl = $tpl0;
  }/*}}}*/

  function sub_act_add ($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('one_var.html');		
    //just execute this in other class
    $tpl->assign('ONE',$this->launch_app($base,'tables.crud_farmasi_purchasings','create','',true));
    $this->tpl = $tpl;
  }/*}}}*/
	
	function sub_edit ($base)/*{{{*/
  {
    //global
    $tpl = $base->_get_tpl('one_var.html');

    //toolbar menu
    $tpl->assign('ONE',$this->launch_app($base,'mainmenu','barmenu','',true));
    $tpl->parseConcat();

    //init toolbar from here ...
    $tpl2 = $base->_get_tpl('mainmenu_barmenu_init.html');

    //reconstruct url
    $uri = $this->rewrite_url();

    $params = array(
      'find' => "?mod=farmasi_purchasing&cmd=search_project&".MYSID,
      'new' => "?mod=farmasi_purchasing&cmd=add&".MYSID,
      'refresh:function' => "{return location.replace('$uri');}",
      //'next:function' => "{return location.replace('{$uri}&next=y');}",
      //'previous:function' => "{return location.replace('{$uri}&prev=y');}",
    );
    loadclass('modules.mainmenu');
    $active_toolbar = mainmenu::init_toolbar($base,$params);
    $tpl2->assign('INIT_TOOLBAR',$active_toolbar);

    $tpl->assign('ONE',$tpl2,'template');
    $tpl->parseConcat();

    //INIT EDIT
    //$base->db->debug = true;	
    loadclass('modules.autogen');
    $ag = new autogen($base,'_dummy');
		$ag->sub_preprocess($base,'farmasi_purchasings','edit');		
    $ag->do_edit($base);

    //title ngga usah, udah di script

    $tpl->assign('ONE',$ag->tpl,'template');
    $tpl->parseConcat();

    $this->tpl = $tpl;
  }/*}}}*/
	
	function sub_act_edit ($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('one_var.html');
    //just execute this in other class
		//$base->db->debug = true;
    $tpl->assign('ONE',$this->launch_app($base,'tables.crud_farmasi_purchasings','edit','',true));
    $this->tpl = $tpl;
  }/*}}}*/
	
	function sub_delete ($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('one_var.html');
    //just execute this in other class
		//$base->db->debug = true;
    $tpl->assign('ONE',$this->launch_app($base,'tables.crud_farmasi_purchasings','delete','',true));
    $this->tpl = $tpl;
  }/*}}}*/
  
  # PO START
  function sub_list_po($base)/*{{{*/
  {
    //if($this->S['userdata']->pid==1)$base->db->debug=true;
    $list_detail = $this->get_var('list_detail','f');  //tampilan detail / rekap
	
  	$tpl = $base->_get_tpl('farmasi_purchasing_list_po.html');
     if($this->S['userdata']->pid==1)$base->db->debug =true;
    if ($this->get_var('xls') == 'yes')
    {
      $tpl->defineDynamicBlock(array('row','search'));
      $tpl->Assign('search','');
      
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=purchase_order.xls');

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
      $tpl->defineDynamicBlock(array('row'));
    }
    
    $tgl1 		= $this->get_var('tgl1');
    $tgl2		= $this->get_var('tgl2');
    $brg  		= $this->get_var('brg');
    $pbf  		= $this->get_var('pbf');
    $principal  = $this->get_var('principal');
    $po         = $this->get_var('po');
    $status     = $this->get_var('status','X');
    $arr_status = array("Processed","Not Processed");
    $options    = "<option></option>";
    $is_log     = $this->get_var('is_log');
    $is_lab     = $this->get_var('is_lab');
    $is_close     = $this->get_var('is_closed');
    $wh         = $this->get_var('wh');  //link from warehouse
    $nopo = $this->get_var('nopo');
    $coid = $this->get_var('coid');
    $is_inpatient = $this->get_var('is_inpatient');
    $status_bridging = $this->get_var('status_bridging');
    // $is_aset = $this->get_var('is_aset');

    $cb_principal = $base->dbQuery("(SELECT 'ALL' AS nama_pabrik, '' AS kode_pabrik) UNION ALL(SELECT nama_pabrik, kode_pabrik FROM mst_pabrik ORDER BY nama_pabrik)");
	
	$rs_list_detail = $base->dbQuery("(SELECT 'Rekap' AS desc, false AS is_detail) UNION ALL (SELECT 'Detail' AS desc, true AS is_detail) ");
	$cblist_detail = $rs_list_detail->getMenu2('list_detail',$list_detail,false,0,false,'id="list_detail" ');

    foreach ($arr_status as $k=>$v)
    {
      $sel = ("$k"=="$status") ? "selected" : "";
      $options .= "<option $sel value='$k'>$v</option>";
    }

    if($is_log=='t'){
      if($is_aset=='t'){
        $title = $base->getLang('Surat Pesanan Logistik Asset');  
      }else{
        $title = $base->getLang('Surat Pesanan Logistik Umum');
      }      
    }
    elseif($is_lab=='t'){
      $title = $base->getLang('Surat Pesanan Laboratorium');
    }
    else{
	    $title = $base->getLang('Surat Pesanan Obat/Alkes');
    }

    if ($is_lab != 'f' && $is_log != 't') $title .= ' ' . $base->getLang(($is_inpatient == 't' ? 'Rawat Inap' : 'Rawat Jalan'));

    $isBridgingPPGOS = false;
    $baseURLBridgingPPGOS = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'ppgos_base_url'");
    if($baseURLBridgingPPGOS != '' && strtolower($baseURLBridgingPPGOS) != 'disable') $isBridgingPPGOS = true;


    $sql_supp = "SELECT nama_supp, coid FROM mst_supplier ORDER BY UPPER(nama_supp)";
    $rs_supp = $base->dbQuery($sql_supp);
    $cb_supp = $rs_supp->GetMenu2('coid', $coid, true, false, 0, "class='textbox' id='coid'");


    $sql_status = "SELECT 'Belum Dikirim / Gagal Terkirim', 'not_sended'
    UNION SELECT 'Berhasil Terkirim', 'sended'";
    $rs_status = $base->dbQuery($sql_status);
    $cb_status = $rs_status->GetMenu2('status_bridging', $status_bridging, true, false, 0, "class='textbox'");

    // config tte po
    $config_tte = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'user_tte_po'"); 
    $allow = false;
    $allowed_pid = null;
    $pid_login = $this->S['userdata']->pid;
if ($config_tte != '') {
    $arr_pid = explode(',', $config_tte);

    foreach ($arr_pid as $pid) {
        if (trim($pid) == $pid_login) {
		$allow = true;
		$allowed_pid = $pid_login;
            break;
        }
    }
}  
    $tpl->Assign(array(
      'VCB_PPGOS'          => $cb_status,
      'TITLE'     => $title,    
      'tgl1'      => $tgl1,
      'tgl2'      => $tgl2,
      'pbf'       => $pbf,
      'brg'       => $brg,
      'po'        => $po,
      'status'    => $status,
      'tgl_awal'  => $base->getLang('Tanggal Awal'),
      'tgl_akhir' => $base->getLang('Tanggal Akhir'),  
      'barang'    => $base->getLang('Item'),
      'Principal' => $base->getLang('Principal'),
      'option'    => $options,
      'VCB_PRINCIPAL' => $cb_principal->getMenu2('principal',$principal,false,false,'class="texbox" id="principal"'),
      'IS_LOG'    => $is_log, 
	  'IS_LAB'	  => $is_lab,
      'WH'        => ($wh=='t')? "style='display: none;'":"",
      'VWH'       => $wh,
      'VMOD'      => ($wh=='t')?"report_po_warehouse":"farmasi_purchasing",
	  'CBLIST_TYPE'	=> $cblist_detail,
	  'B_COMENT'	=> ($list_detail != 't') ? "<!--" : "",
	  'E_COMENT'	=> ($list_detail != 't') ? "-->" : "",
	  'B_COMENT2'	=> ($list_detail != 'f') ? "<!--" : "",
	  'E_COMENT2'	=> ($list_detail != 'f') ? "-->" : "",
	  'nopo'       => $nopo,
    'CB_SUPP'       => $cb_supp,
      'SID'       => MYSID,
    'VIS_INPATIENT' => $is_inpatient,
    'VIS_ASET' => $is_aset,
    'IS_BRIDGING_PPGOS' => $isBridgingPPGOS,
    'checked_closed'  => ($is_close === 't') ? 'checked' : '',
    'VUSERID_ESIGN' => $this->S['userdata']->pid,
    'DISP_ESIGN2' => ($allow)?'' : 'none'
    ));
    
    $addsql = ($is_lab=='t')?" AND a.is_lab='t'":" AND a.is_lab<>'t' ";
    
    if ($tgl1 != '' && $tgl2 != '')
    {
      $addsql .= " AND DATE(a.tgl_spbgb) BETWEEN DATE('$tgl1') AND DATE('$tgl2')";
    }
    elseif ($tgl1 != '')
    {
      $addsql .= " AND DATE(a.tgl_spbgb) = DATE('$tgl1')";
    }
	if($pbf !='')
	{
	  $addsql .= " AND lower(d.nama_supp) LIKE lower('%".$pbf."%')";
	}
	if($brg !='')
	{
	  $addsql .= " AND (lower(c.nama_brg) LIKE lower('%".$brg."%') OR lower(c.kode_brg) LIKE lower('%".$brg."%'))";
	}
	if($po !='')
	{
	  $addsql .= " AND lower(a.kode_spbgb) LIKE lower('%".trim($po)."%')";
	}
    if($status !='X')
	{
	  $addsql .= " AND a.status ='{$status}'";
    }

    if($nopo !='')
	{
	  $addsql .= " AND lower(a.kode_spbgb) LIKE lower('%".trim($nopo)."%')";
	}
  if($coid !='')
  {
    $addsql .= " AND d.coid = ".$coid;
  }
    
    if($principal!='')
        $addsql .= " AND c.kode_pabrik='{$principal}'"; 
    
    if($is_log=='t')
        $addJOIN = "f.is_log='t'";
    else
        $addJOIN = "(f.is_log='f' OR f.is_log IS NULL)";

    if ($is_log != 't') $addsql .= " AND COALESCE(a.is_inpatient, 't') = '$is_inpatient'";

    if($status_bridging == 'not_sended' && $isBridgingPPGOS) $addsql .= " AND (NULLIF(a.ppgos_bridging_status,'') IS NULL OR a.ppgos_bridging_status = 'fail')";
    if($status_bridging == 'sended' && $isBridgingPPGOS) $addsql .= " AND (a.ppgos_bridging_status = 'done')";

    if($isBridgingPPGOS) {
      $addColumn = ", a.ppgos_bridging_status, a.ppgos_tipe_po";
    }

    /* if($is_aset=='t'){
      $addsql .=" AND a.is_aset is true";
    }else{
      $addsql .=" AND a.is_aset is not true";
    } */
		
	if ($list_detail == 't') {
		//BEGIN LIST_DETAIL		
		$sql = "SELECT a.po_id, c.nama_brg as item,
					   TO_CHAR(a.tgl_spbgb,'dd-mm-YYYY') AS date, TO_CHAR(a.request_ddate,'dd-mm-YYYY') AS tgl_kirim, b.banyak ||' '|| b.kode_satuan as qty,
					   e.otoritas_d AS room, b.subtot as total, d.nama_supp AS pbf, a.keterangan as desc,
					   a.petugas_peminta as user, a.kode_spbgb AS kode, a.project_code AS kode_rev
						 , a.approve_name, a.approve_name_t2, a.approve_name_t3
                                                , a.approve_time, a.approve_time_t2, a.approve_time_t3
                                                , a.reject_name, a.reject_time
                                                , a.is_approve, a.reject_at
						,(SELECT x.kode_spbgk FROM spb_gudang_kecil x,spb_gudang_kecil_d z where x.kode_spbgk=z.kode_spbgk AND z.kode_spbgk_d=b.nomorpr_d) as nomor_pr
						 ,(SELECT TO_CHAR(x.tgl_spbgk,'dd-mm-YYYY') FROM spb_gudang_kecil x,spb_gudang_kecil_d z where x.kode_spbgk=z.kode_spbgk AND z.kode_spbgk_d=b.nomorpr_d) as tgl_pr
				FROM spb_gudang_besar a
					 INNER JOIN spb_gudang_besar_d b ON (b.po_id=a.po_id)
					 INNER JOIN mst_barang c ON (c.kode_brg=b.kode_brg)
					 INNER JOIN mst_golongan f ON (f.kode_golongan=c.kode_golbrg AND {$addJOIN})
					 LEFT JOIN mst_otoritas_d e ON a.kode_gk=e.kode_otoritas_d
					 LEFT JOIN mst_supplier d ON (a.kode_supp=d.kode_supp)
				WHERE a.is_closed='f'
					  $addsql
				ORDER BY DATE(a.tgl_spbgb) DESC, a.kode_spbgb DESC, c.nama_brg";
		
		if(!empty($this->P))  $arr=$this->P;
		else if(!empty($this->Q)) $arr=$this->Q;
		foreach($arr as $k => $v)
		{
		  if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
		}
		$link .= $add_link;

		global $QUERY_STRING;
		$QUERY_STRING = $link;

		// add---------------
		$p = new TeraNavbar($base,'row');
		$p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
		//$base->kcfg['maxnum'] = 10;
		if ($this->get_var('xls') == 'yes')
		{
		  $rs = $base->dbquery($sql); //ngga ada paging
		}
		else
		{
		  $rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
		}
		
		//END LIST_DETAIL
	} else {
		//BEGIN LIST_REKAP

    /*
      Note: 
      Jika Ada Perubahan Pada Mastering Harga Dibawah Ini.
      Mohon Update Juga Pada classes/modules/bridging_ppgos/bridging_ppgos.inc.php
      Pada Fungsi: _isPurchaseOrderFullyApproved($base, $po_id, $is_log)
      ------------------------------------------------------------------
    */
		$mst_min_harga = array(
			'f' => array(
				1 => " AND a.totalall > 0", // maksimal 20jt
				// PF-244500-TC104581-CR_2488_-_Update_Nilai_dan_Perubahan_Level_Approval[AI] START
				2 => " AND a.totalall > 40000000", // lebih dari 40jt
				// PF-244500-TC104581-CR_2488_-_Update_Nilai_dan_Perubahan_Level_Approval[AI] END
				3 => " AND a.totalall > 0", // minimal 0
			),
			't' => array(
				1 => " AND a.totalall > 0", // minimal 0
				2 => " AND a.totalall > 0", // minimal 0
				3 => " AND a.totalall >= 5000000", // minimal 5jt
			),
		);

		$mst_min_harga = array(
			'f' => "3 AS max_level",
			't' => "(CASE 
					WHEN SUM(b.subtot) > 0 AND SUM(b.subtot) < 5000000 THEN 2
					WHEN SUM(b.subtot) >= 5000000 THEN 3
				END) AS max_level",
		);
		  $max_level .= $mst_min_harga[$is_log]; // setup filter limit hargai
		      if($is_close == 't'){
      			$addsql .= "AND a.is_closed='t'";
		      }else{
		      	$addsql .= "AND a.is_closed='f'";
		      }

		$sql = "select *
				from (
					SELECT a.po_id,
						TO_CHAR(a.tgl_spbgb,'dd-mm-YYYY') AS date, TO_CHAR(a.request_ddate,'dd-mm-YYYY') AS tgl_kirim,
						e.otoritas_d AS room, d.nama_supp AS pbf, a.keterangan as desc,
						a.petugas_peminta as user, a.kode_spbgb AS kode, a.project_code AS kode_rev
						, a.approve_name, a.approve_name_t2, a.approve_name_t3
						, a.approve_time, a.approve_time_t2, a.approve_time_t3
						, a.reject_name, a.reject_time
						, a.is_approve, a.reject_at, a.kode_supp
            , json_agg(json_build_object('signer_id', ay.pid, 'signer_name_real', az.name_real, 'sign_url', ay.sign_url)) AS data_signer
			      , (CASE
			            WHEN bool_and(ay.signer_status = 1) THEN 2
			            WHEN bool_or(ay.signer_status = 1) THEN 1
			            WHEN ax.edid IS NOT NULL THEN 0
			            ELSE -1
			          END) AS esign_status
            , a.modify_id
            , $max_level $addColumn
					FROM spb_gudang_besar a
						INNER JOIN spb_gudang_besar_d b ON (b.po_id=a.po_id)
						INNER JOIN mst_barang c ON (c.kode_brg=b.kode_brg)
						INNER JOIN mst_golongan f ON (f.kode_golongan=c.kode_golbrg AND $addJOIN)
						LEFT JOIN mst_otoritas_d e ON a.kode_gk=e.kode_otoritas_d
						LEFT JOIN mst_supplier d ON (a.kode_supp=d.kode_supp)
            LEFT JOIN esign_document ax ON a.po_id = ax.reff_id AND ax.source = 'purchasing'
       			LEFT JOIN esign_document_signer ay ON ax.edid = ay.edid
       			LEFT JOIN person az ON ay.pid = az.pid
          WHERE 1=1 
						$addsql
					GROUP BY a.po_id, e.otoritas_d, d.nama_supp, a.kode_supp, ax.edid
				) aa
				order by DATE(aa.date) DESC, aa.kode DESC";
    
		if(!empty($this->P))  $arr=$this->P;
		else if(!empty($this->Q)) $arr=$this->Q;
		foreach($arr as $k => $v)
		{
		  if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
		}
		$link .= $add_link;

		global $QUERY_STRING;
		$QUERY_STRING = $link;

		// add---------------
		$p = new TeraNavbar($base,'row');
		$p->show_page_num = true; //ngga ada nomor halaman biar querynya cepat ...
		//$base->kcfg['maxnum'] = 10;
		if ($this->get_var('xls') == 'yes')
		{
		  $rs = $base->dbquery($sql); //ngga ada paging
		  $tpl->assign('PREVNEXT','');
		}
		else
		{
			// $rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
		
			$p = new TeraNavbar($base,'row');
			$maxnum = 20;
			$rs = $p->Execute($sql,$maxnum,$maxnum);
			$l = "";
			$links = $p->getlinks("all", "on");
			for ($y = 0; $y < count($links); $y++)
			{
			  $l .= $links[$y] . "&nbsp;&nbsp;";
			}
			$tpl->assign('PREVNEXT',$l);
		}
		//END LIST_DETAIL
	}
	// $this->myprint_r($sql);
	if ($rs->EOF) 
		$tpl->assign('row',"<tr><td colspan='10'>".$base->getLang('Data tidak ditemukan')."</td></tr>");
   
	//$no=1*$arr['row']*20;
	$no=$this->get_var('no',0);
	$det=0;
	$kode ='';
	$real_no = $no;
  $listSupplierBridging = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'ppgos_supplier_code'");

  loadClass('modules.e_sign');
  $e_s = new e_sign($base, '_dummy');

	while(!$rs->EOF)
	{
	  /*  
	  if ($rs->fields['status_terima'] == 'terima')
	  {
		$mystatus = "<a href='#'><img border='0' src='images/processed.gif' title='Reveiced' onClick=\"location.replace('?mod=farmasi_purchasing&cmd=view_itemPO&id=".$rs->fields['kode']."&{SID}')\"/></a>";
		$mystatusText ='Reveiced';
	  }
	  else
	  {        
		$mystatus = "<a href='#'><img border='0' src='images/not_processed.gif' title='Orders' onClick=\"location.replace('?mod=farmasi_purchasing&cmd=pesanPO&act=acteditPO&aksi=edit&id=".$rs->fields['po_id']."&{SID}')\"/></a>";
		$mystatusText ='Orders';
	  }
	  $fungsi="<a href='#'><img border='0' src='images/icns/edit.gif' onClick=\"confirm_fungtion('?mod=farmasi_add_data_pbf&cmd=farmasi_add_data_pbf&act=2&id=".$rs->fields['kode_supp']."','2');\"></a>";
	  $fungsi.=" &nbsp;<a href='#'><img border='0' src='images/icns/delete.gif' onClick=\"confirm_fungtion('?mod=farmasi_add_data_pbf&id=".$rs->fields['kode_supp']."&cmd=farmasi_add_data_pbf&act=3&main=t','3');\"></a>";
	  */
	  
	  // $mystatus = "<input class='btn btn-primary' type='button' value=' Edit ' onclick=\"location.replace('?mod=farmasi_purchasing&cmd=pesanPO&act=acteditPO&po_id=".$rs->fields['po_id']."&spbgb=".$rs->fields['kode']."&is_log=".$is_log."&is_inpatient=".$is_inpatient."&is_aset=".$is_aset."&is_lab=".$is_lab."&{SID}')\" />";
	  $mystatus = "<input class='btn btn-primary' type='button' value='Detail' onclick=\"location.replace('?mod=farmasi_purchasing&cmd=pesanPO&act=acteditPO&po_id=".$rs->fields['po_id']."&spbgb=".$rs->fields['kode']."&is_log=".$is_log."&is_inpatient=".$is_inpatient."&is_aset=".$is_aset."&is_lab=".$is_lab."&{SID}')\" />";
	  
	  $det++;
	  
	  
	  //$tpl->assignDynamic('row',$rs->fields);
	  $dp = new dateparse;
		$mst_lvl_field = array(
			1 => '',
			2 => '_t2',
			3 => '_t3',
		);
		$mst_label_approval = array(
			'f' => array(
				1 => 'Level 1',
				2 => 'Level 2',
				3 => 'KA Inst Farmasi',
			),
			't' => array(
				1 => 'Purchasing Unit',
				2 => 'Kadiv Keuangan',
				3 => 'Purchasing Corporate',
			),
		);
	  if($rs->fields['kode']!=$kode)
	  {
		  $no++;
			$approve_name = $rs->fields['approve_name'.$mst_lvl_field[$rs->fields['is_approve']]];
			$approve_time = $rs->fields['approve_time'.$mst_lvl_field[$rs->fields['is_approve']]];
			$approve_label = $mst_label_approval[$is_log][$rs->fields['is_approve']];
			$approval_txt = (!empty($rs->fields['is_approve'])) 
				? '<div class="approved">[Approve '.$approve_label.']</div>'.$approve_name.'<br>'.date('d-m-Y H:i', strtotime($approve_time))
				: 'unapproved';

			if (!empty($rs->fields['reject_at']) && $rs->fields['reject_at'] >= $rs->fields['is_approve']) {
				$approval_txt = '<div class="rejected">[Reject '.$approve_label.']</div>'.$rs->fields['reject_name'].'<br>'.date('d-m-Y H:i', strtotime($rs->fields['reject_time']));
			}

      $checklist_ppgos = '<input type="checkbox" name="ppgos-po[]" class="ppgos-po" value="'.$rs->fields['po_id'].'">';

      if(in_array($rs->fields['kode_supp'], explode(",", $listSupplierBridging)) && (($rs->fields['is_approve'] >= $rs->fields['max_level'] && $rs->fields['reject_at'] < $rs->fields['max_level']) || strpos($rs->fields['kode'], 'XPO') !== false)) {
          if($rs->fields['ppgos_bridging_status'] == 'done') {
            $text_btn = '<i class="fa fa-check"></i> Bridging PPGOS Berhasil';
            $status_btn = 'success';
            $checklist_ppgos = '';
          } else if($rs->fields['ppgos_bridging_status'] == 'fail') {
            $text_btn = '<i class="fa fa-times"></i> Bridging PPGOS Gagal';
            $status_btn = 'danger';
          } else {
            $text_btn = '<i class="fa fa-clock"></i> Bridging PPGOS Belum Dikirim';
            $status_btn = 'default';
          }
          $bridging = '<button style="width: 100%; margin-top: 10px;" class="btn btn-'.$status_btn.' show-bridging" data-po-id="'.$rs->fields['po_id'].'">'.$text_btn.'</button>';
      } else {
        $bridging = '';
        $checklist_ppgos = '';
      }

      if(!$isBridgingPPGOS || $rs->fields['ppgos_tipe_po'] == '') $bridging = '';

      if($e_s->status_req_disp[$rs->fields['esign_status']]){
      $print_esign =
    '<a class="btn btn-default btn-sm" id="btnEsignDoc"
        title="Dokumen E-Sign"
        data-regpid="0"
        data-esign-reff-id="' . $rs->fields['po_id'] . '"
        data-esign-source="purchasing"
        data-esign-regpid="0">
        Print E-Sign
    </a>';

      } else{
		     
	      $print_esign = '';
      
      }
  
		  $tpl->assignDynamic('row',array(
			'no'     => $no,
			'kode'      => $rs->fields['kode'].$rs->fields['kode_rev'],
			'tgl_kirim' => $rs->fields['tgl_kirim'],
			'date'      => $rs->fields['date'],
			'pbf'       => $rs->fields['pbf'],
			'desc'      => nl2br($rs->fields['desc']),
			'user'      => $rs->fields['user'],
			'tgl_pr'    => $rs->fields['tgl_pr'],
			'no_pr'     => $rs->fields['nomor_pr'],
			// 'status'    => ($this->get_var('xls')=='yes') ? '' : (($rs->fields['is_approve'] <> '') ? '' : $mystatus),
			'status'    => ($this->get_var('xls')=='yes') ? '' : $mystatus,
			'print'     => (($rs->fields['is_approve'] >= $rs->fields['max_level'] && $rs->fields['reject_at'] < $rs->fields['max_level']) || strpos($rs->fields['kode'], 'XPO') !== false) ? '<input class="btn btn-default" type="button" name="btnPrint" value="Print" onclick="window.open(\'cetak.php?mod=print_po_rev&cmd=print_po&kode_spbgb='.$rs->fields['kode'].'&revno={VREVNO}&is_log='.$is_log.'&is_inpatient='.$is_inpatient.'&is_aset='.$is_aset.'\',\'Window1\',\'menubar=no,scrollbars=yes,,toolbar=no\');"/>' : '',
			//'HEADER'=> "style=background-color:fdf9fd;"
			'HEADER'=>"",
			'vapproval' => $approval_txt,
      'BRIDGING' => $bridging,
      'PO_ID' => $rs->fields['po_id'],
      'CHECKLIST_PPGOS' => $checklist_ppgos,
      'VSTATUS_ESIGN' => $e_s->status_req_disp[$rs->fields['esign_status']] ?: '-',
      'VDATA_ESIGN' => $rs->fields['esign_status'].'|'.$rs->fields['modify_id'].'|'.$rs->fields['data_signer'],
      'VUSERPO' => $allowed_pid,
      'DISP_ESIGN' => empty($rs->fields['is_approve']) ? 'none' : (($rs->fields['is_approve'] >= $rs->fields['max_level'] && $rs->fields['reject_at'] < $rs->fields['max_level']) || strpos($rs->fields['kode'], 'XPO') !== false ? '' : 'none'),
      'VREGPID' => 0,
      'VPRINT_ESIGN' => $print_esign
		  ));  
	  }
	  else
	  {
		  $tpl->assignDynamic('row',array(
			'no'     => "",
			'kode'      => $rs->fields['kode'].$rs->fields['kode_rev'],
			'tgl_kirim' => $rs->fields['tgl_kirim'],
			'date'      => $rs->fields['date'],
			'pbf'       => $rs->fields['pbf'],
			'desc'      => $rs->fields['desc'],
			'user'      => $rs->fields['user'],
			'status'    => "",
			'print'     => "",
			'tgl_pr'    => $rs->fields['tgl_pr'],
			'no_pr'	    => $rs->fields['nomor_pr'],
			//'HEADER'=> "style=background-color:fdf9fd;"
			'HEADER'=>"",
      'BRIDGING' => ''
		  ));  
	  }
	  
	  $tpl->assignDynamic('row',array(
		'item'   => $rs->fields['item'],
		'qty'    => $rs->fields['qty'],
		//'total'  => $this->format_money($base,$rs->fields['total']),
		'total'  => ($this->get_var('xls') == 'yes') ? $rs->fields['total'] : $this->format_money($base,$rs->fields['total']),
	  ));
	  
	  $kode = $rs->fields['kode'];
	  
	  $tpl->parseConcatDynamic('row');
	  $rs->movenext();
	
	}

    $beda = ($no - $real_no) + $this->get_var('beda');
    $beda1 = ($no - $real_no);
    $beda0 = $this->get_var('beda1');

    $rs->moveFirst();
    global $_GET;
    $_GET['no']=$no;
    $_GET['beda']=$beda;
    $_GET['beda0']=$beda0;
    $_GET['beda1']=$beda1;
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
  
  function sub_pesanPO($base)/*{{{*/
  {
    //if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;
    $tpl = $base->_get_tpl('farmasi_purchasing_po_add_new.html');
	$tpl->defineDynamicBlock('row');
    //$base->db->debug = true;
	$po_id      = $this->get_var('po_id');
    $kode_spbgb = $this->get_var('spbgb');
    $currRate   = $this->get_var('currRate','1');
    $act        = $this->get_var('act');      
    $errmsg     = $this->page_msg;
    $is_log     = $this->get_var('is_log');
    $is_inpatient = $this->get_var('is_inpatient');
    $is_aset = $this->get_var('is_aset');
    if ($is_log == 't') {
      $is_medis = 'f';
    }else{
      $is_medis = 't';
    }
    $is_lab     = $this->get_var('is_lab');
    //list combobox currency   
    $sql_curr = "SELECT fmtcode, gcid FROM gl_currency ORDER BY gcid";
    $rs_curr  = $base->dbquery($sql_curr);
    
    //list combobox supplier
	if($is_lab=='t')
	    $sql_supp = "SELECT nama_supp,kode_supp FROM mst_supplier WHERE is_medis = '".$is_medis."' AND is_lab='t' AND COALESCE(is_aktif,'f') = 't' ORDER BY nama_supp";
    else
	    //        $sql_supp = "SELECT nama_supp,kode_supp FROM mst_supplier ORDER BY nama_supp";
	    $sql_supp = "SELECT a.nama_supp,a.kode_supp 
                    FROM mst_supplier a,gl_coa b
                    WHERE a.is_medis = '".$is_medis."' AND b.coaid = a.coaid_ap AND COALESCE(a.is_aktif,'f') = 't'
                    ORDER BY nama_supp";
    $rs_supp  = $base->dbquery($sql_supp);
    
    //default ppn
    /*$ppn = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='is_tax'");
    $ppn = floatval($ppn);*/
    $ppn = $this->get_ppn_beli($base);
    
    $cb_term = $base->dbQuery("(SELECT 'Lain-lain' AS setup_desc, '' AS setup_value)
                                UNION ALL
                               (SELECT setup_desc,setup_value 
                                FROM global_setup 
                                WHERE setup_group='accounting' AND setup_name='due_day' ORDER BY to_number(setup_value,'9999'))");
    
	if($is_log=='t')     $type_po = 'Logistic';
    elseif($is_lab=='t') $type_po = 'Laboratory';
    else                 $type_po = 'Pharmacy';
    
    if($is_lab=='t')
        $vsupp = $rs_supp->getMenu2('kode_supp', $this->get_var('kode_supp', $kode_supp),true,false,0,'class="textbox" id="kode_supp" onchange="clearList();" {DISABLE}');
    else
        $vsupp = $rs_supp->getMenu2('kode_supp', $this->get_var('kode_supp', $kode_supp),true,false,0,'class="textbox" id="kode_supp" {DISABLE}');
    
    $default_ket = $is_log == 't' ? '' : 'Mohon barang dikirim ke logistik farmasi sebelum pkl. 16:00, kecuali hari Sabtu sebelum pkl. 14:00';

    //$cek_penerimaan = $base->dbGetone("SELECT count(gltid) FROM gl_transdetail where gttid = 5 and gttid_type=1 AND upper(other_reff_code) like '%%".$kode_spbgb."%%'");

    $judul = ($is_log == 't') ? ($is_aset == 't') ? 'Logistik Asset' : 'Logistik Umum' : 'Obat/Alkes';
    if ($is_log != 't') $judul .= ' ' . ($is_inpatient == 't' ? 'Rawat Inap' : 'Rawat Jalan');

    $ppgos_supplier = explode(",", $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'ppgos_supplier_code'"));

    $cb_tipe_po_ppgos = $base->dbQuery("(SELECT 'BPJS' AS setup_desc, 'BPJS' AS setup_value)
                                UNION ALL
                               (SELECT 'NON BPJS', 'NONBPJS' 
                              )");

    $tpl->assign(array(
      'VCB_TIPE_PO_PPGOS'    => $cb_tipe_po_ppgos->getMenu2('tipe_po_ppgos', $this->get_var('tipe_po_ppgos', ''),1,false,0,'class="textbox" id="tipe_po_ppgos"'),
       'SUPPLIER_CODE_PPGOS' => json_encode($ppgos_supplier),
                
                'HITUNG_TOTAL'        => '',
                // 'LIST'              => $base->getLang('New Purchase Orders'),
                'LIST'              => $base->getLang('Order Pembelian '.$judul),
                'REV'               => "",
                'Tgl. PO'           => $base->getLang('Tanggal PO'),
                'tgl1'              => (trim($this->get_var('tgl1')==''))?date('d-m-Y'):$this->get_var('tgl1'),
                'Tgl. Pengiriman'   => $base->getLang('Tanggal Pengiriman'),
                'tgl2'              => (trim($this->get_var('tgl2')==''))?date('d-m-Y',time()+(10*86400)):$this->get_var('tgl2'),
                'Nama Supplier'     => ($is_lab=='t')?$base->getLang('Laboratorium Rujukan'):$base->getLang('Nama Supplier'),
                'VSUPP'             => $vsupp,
		        'Quotation Number'  => $base->getLang('Quotation Number'),
                'VQN'				=> $this->get_var('vqn', $vendor_quotation),
                'Jenis PO'			=> $base->getLang('Jenis PO'),
                'VJENIS_PO'         => $type_po,  //jangan make getLang, cos nilainya digunakan di database function get_next_kodespbgb()
                'VUSER'             => $_SESSION['userdata']->real_name,
                'Term of Payment'   => $base->getLang('Term of Payment'),
                'VTERM'				=> "",
                'VTERM_FREE'        => "",
                'Currency'          => $base->getLang('Currency'),
                'CB_CURR'           => $rs_curr->getMenu2('gcid', $this->get_var('gcid', $gcid),false,false,0,'id="gcid" {DISABLE}'),
                'Currency Rate'     => $base->getLang('Currency Rate'),
                'VCB_TERM'          => $cb_term->getMenu2('term', 30,false,false,0,"id='term' onchange='changeTerm();' onchange='changeTerm();'"),
                'KET'               => $base->getLang('Keterangan'),
				'Alamat_pengiriman' => $base->getLang('Alamat Pengiriman'),
				'PIC_Terima'        => $base->getLang('PIC Terima Barang'),
                //'VKET'              => $this->get_var('keterangan', 'Term of Payment : 35 days after all necessary supporting documents and invoice are received by finance dept.'),
                'VKET'              => $this->get_var('keterangan', $default_ket),
                'Keterangan PR'		=> $base->getLang('Keterangan PR'),
		        'VKETPR'			=> $this->get_var('keteranganPR', $keterangan_pr),
                'VCMD'              => $act,
                'VPO'				=> $po_id,
                'VKODE_SPBGB'       => $kode_spbgb,
                'IS_LOG'            => $is_log,
                'VIS_INPATIENT'     => $is_inpatient,
                'VIS_ASET'          => $is_aset,
				'IS_LAB'			=> $is_lab,
                //list
                'Nama_Item'         => $base->getlang('Nama Item'),
                'Satuan'            => $base->getlang('Satuan'),
                'Jumlah'            => $base->getlang('Jumlah'),
                'Curr Rate'         => $base->getlang('Harga '),
                'CURR_FMT'          => ($this->get_var('curr_fmt')=='')?'(Rp)':$this->get_var('curr_fmt'),
                'Subtotal'          => $base->getlang('Subtotal'),
                'Action'            => $base->getlang('Action'),
                'Hapus Item'        => $base->getLang('Hapus Item'),
                //perhitungan
                'VSUBTOTAL'			=> '0',
                'VSUBTOTAL_CURR'	=> '0',
                'VTOTAL'            => '0',
                'VTOTAL_CURR'       => '0',
                'VPPN'				=> $this->get_var('ppn', $ppn),
                'VPPN_RP'           => $this->get_var('ppn_rp','0'),
                'VONGKIR'           => $this->get_var('ongkir','0'),
                'VDISKON_FINAL'     => $this->get_var('diskon_final','0'),
                'VMAX_NONPR'        => $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='batas_maksimum_harga_po_tanpa_pr'"),
		        'Pesan Item'        => $base->getLang('Pesan Item'),
                'Cancel PO'         => $base->getlang('Cancel PO'),
                'Close PO'          => $base->getLang('Close PO'),
                'Pilih Item'        => $base->getLang('Pilih Item'),
                'Update Data'       => $base->getLang('Update Data'),
                'Back'              => $base->getLang('Back'),
                //setting akses
                'RO'                => "",
                'DISABLE'           => "",
		'DISABLED2'         => "",
	        'DISABLED3'=> ($is_log!='t')?"readonly='readonly'":"",
                'HIDE'              => "",
                'HIDE1'             => "style='display:none;'",
                'HIDE2'             => "",
                'HIDE3'             => "style='display:none;'",
                'HIDE4'             => "style='display:none;'",
                'HIDE5'             => ($act=='act_pesanPO')?"style='display:none;'":"",
                'HIDE8'             => ($act=='act_pesanPO')?"style='display:none;'":"",
		'HIDE6'             => "",
                'VSTATUS'           => $this->get_var('act'),
                //setting default
                'ERR'               => $errmsg,
                'OPT_CURR'          => "<option>$currRate</option>",
                'SID'               => MYSID,
								'VPIC'				=>"",
								'VALMT_KIRIM'		=>$base->dbGetOne("SELECT data FROM configs WHERE confname='company_name'").' ' .$base->dbGetOne("SELECT data FROM configs WHERE confname='company_address'").' ' .$base->dbGetOne("SELECT data FROM configs WHERE confname='company_phone'"),
								'VHIDE_LAB'			=>'hidden',
								'none_log' => $is_log == 't' ? 'none' : '',
								'cek_penerimaan'  => $cek_penerimaan,
								'DISP_ADMIN' => $this->S['userdata']->pid == 1 ? '' : 'hidden',
								'VDISP_TERIMA' => 'none',
		'SUPERADMIN' => $this->S['userdata']->pid == 1 ? 't' : 'f',
          ));

    if($act=='acteditPO') 
    {
        #$base->db->debug =true;
        $sql = "SELECT DISTINCT aa.po_id, aa.kode_spbgb_d, bb.other_reff_code AS kode_po, aa.apidd, aa.nomorpr_d, aa.kode_brg, aa.nama_brg, aa.kode_satuan,
                       aa.jumlah_app, aa.jumlah_po, bb.jumlah_terima, aa.harga_awal, aa.harga_satuan, aa.harga_satuan_curr, aa.harga_app,
                       aa.subtot, aa.totalall, aa.discount, aa.discount_rp, aa.modify_id, aa.kode_rev,
                       aa.kode_spbgb, aa.tgl_spbgb, aa.request_ddate, aa.term, aa.vendor_invoice, aa.vendor_quotation,
                       aa.is_closed, aa.ppn, aa.ppnrp, aa.ongkir, aa.curr_rate, aa.gcid, aa.fmtcode, aa.kode_supp, aa.nama_supp, aa.keterangan, aa.keterangan_pr,  
                	  (aa.jumlah_app - cc.tot_po + aa.jumlah_po) AS jum_max_edit
					  ,aa.pic_terima,aa.alamat_pengiriman, aa.diskon_final, aa.tipe_barang,aa.is_fixed_asset
						, aa.is_approve, aa.reject_at, aa.is_reject, aa.ppgos_tipe_po
                FROM
                       (SELECT a.po_id, b.kode_spbgb_d, b.apidd, b.nomorpr_d, b.kode_brg, c.nama_brg, b.kode_satuan, 
                       		  f.jumlah_app, b.banyak as jumlah_po, b.harga_awal, b.harga_satuan, b.harga_satuan_curr, 
                              b.subtot, a.totalall, b.discount, b.discount_rp, a.project_code AS kode_rev,
                              a.kode_spbgb, a.tgl_spbgb, a.request_ddate, a.term, a.modify_id, a.vendor_invoice, a.vendor_quotation,
                              a.is_closed, b.ppn, b.ppnrp, b.ongkir, b.curr_rate, b.gcid, curr.fmtcode, a.kode_supp, 
															d.nama_supp, a.keterangan, a.keterangan_pr
															,a.pic_terima,a.alamat_pengiriman, f.harga_app, a.diskon_final, b.tipe_barang,i.is_fixed_asset
															, a.is_approve, a.reject_at, a.is_reject, a.ppgos_tipe_po
                        FROM spb_gudang_besar a 
                             INNER JOIN spb_gudang_besar_d b ON (b.po_id=a.po_id AND b.po_id=$po_id)
                             INNER JOIN mst_barang c ON (c.kode_brg=b.kode_brg)
                             LEFT JOIN mst_otoritas_d e ON a.kode_gk=e.kode_otoritas_d 
                             LEFT JOIN mst_supplier d ON (a.kode_supp=d.kode_supp)
                             -- LEFT JOIN approval_proses_d f ON (f.nomorpr_d=b.nomorpr_d AND f.apidd_app_type='4a' AND f.kode_brg=b.kode_brg) 
                             LEFT JOIN approval_proses_d f ON (f.nomorpr_d=b.nomorpr_d AND f.apidd_app_type='-1a' AND f.kode_brg=b.kode_brg) 
                             LEFT JOIN gl_currency AS curr ON (a.gcid=curr.gcid)
                             INNER JOIN mst_kel_brg i ON (c.kel_brg  = i.kel_brg)
                        WHERE a.po_id=$po_id
                       ) aa   		
                LEFT JOIN (SELECT other_reff_code, kode_brg,SUM(vol) as jumlah_terima
                           FROM gl_transdetail 
                           WHERE gttid=5 AND other_reff_code='$kode_spbgb' AND kode_brg NOTNULL AND kode_gk NOTNULL AND vol NOTNULL AND 
                                 kode_satuan NOTNULL AND reff_date NOTNULL AND vol>0 AND gttid_sub_type<>'bonus'
                           GROUP BY other_reff_code,kode_brg) bb ON (bb.other_reff_code = aa.kode_spbgb AND aa.kode_brg = bb.kode_brg)
                LEFT JOIN (SELECT nomorpr_d, sum(banyak) AS tot_po 
                		   FROM spb_gudang_besar_d a, spb_gudang_besar b
                		   WHERE a.po_id = b.po_id AND b.is_reject IS NOT TRUE
											 GROUP BY nomorpr_d) cc ON (cc.nomorpr_d=aa.nomorpr_d)
                WHERE aa.po_id={$po_id}
                ORDER BY aa.nama_brg";
             
        $rs = $base->dbQuery($sql);
        
        //list combobox currency   
        $sql_curr = "SELECT fmtcode, gcid FROM gl_currency ORDER BY gcid";
        $rs_curr  = $base->dbquery($sql_curr);
        $is_close = $rs->fields['is_closed'];

				//list combobox supplier
				// $sql_supp = "SELECT nama_supp,kode_supp FROM mst_supplier WHERE kode_supp='".trim($rs->fields['kode_supp'])."' order by nama_supp";
				$sql_supp = "SELECT nama_supp,kode_supp FROM mst_supplier ORDER BY nama_supp";
        $rs_supp  = $base->dbquery($sql_supp); 

				/*
        $sql_rev = "SELECT kode_spbgb, project_code AS kode_rev, revno FROM spb_gudang_besar_backup WHERE po_id={$po_id}";
        $rs_rev  = $base->dbQuery($sql_rev);

        $kode_rev = "";
        while(!$rs_rev->EOF)
        {
            $kode_rev .= "[<a style=\"cursor: pointer; color:red;\" onclick=\"window.open('?mod=farmasi_get_barang&cmd=pesanPO&act=actrev&po_id=".$po_id."&spbgb=".$rs_rev->fields['kode_spbgb']."&is_log=".$is_log."&revno=".$rs_rev->fields['revno']."&{SID}','popup_revisi','width=1024,height=768,scrollbars=yes');\">".$rs_rev->fields['kode_spbgb'].$rs_rev->fields['kode_rev']."</a>] ";
            $rs_rev->movenext();
        }
				*/
        
        $cb_term = $base->dbQuery("(SELECT 'Lain-lain' AS setup_desc, '' AS setup_value)
                                    UNION ALL
                                   (SELECT setup_desc,setup_value 
                                    FROM global_setup 
                                    WHERE setup_group='accounting' AND setup_name='due_day' ORDER BY to_number(setup_value,'9999'))");
      
        $cek_term = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_value='".$rs->fields['term']."'");
        
        if($cek_term!='')
        {
            $hide_term_free = "style='display:none;'";
            $term_free      = "";
        }
        else
        {
            $hide_term_free = "";
            $term_free      = $rs->fields['term'];
        }

          
          if(in_array($rs->fields['kode_supp'], $ppgos_supplier)) {
            $fungsiCancel = 'konfirmasiBatalPopup()';
          } else {
            $fungsiCancel = 'konfirmasiBatal()';
          }
        
        $tpl->assign(array(
                'ppgos_tipe_po' => $rs->fields['ppgos_tipe_po'],
          'FUNGSI_CANCEL'   => $fungsiCancel,
                'LIST'        => $base->getLang('Edit Purchase Orders'). ' ['.$kode_spbgb.$rs->fields['kode_rev'].']',
                'REV'         => $kode_rev,
                'tgl1'        => date('d-m-Y',strtotime($rs->fields['tgl_spbgb'])),
                'tgl2'        => ($rs->fields['request_ddate']=='')?"":date('d-m-Y',strtotime($rs->fields['request_ddate'])),  
                'VQN'         => $rs->fields['vendor_quotation'],
                'VTERM_FREE'  => $term_free,
                'VKET'        => $rs->fields['keterangan'],
                'VKETPR'      => $rs->fields['keterangan_pr'],
                'VSUPP'       => $rs_supp->getMenu2('kode_supp', $rs->fields['kode_supp'],false,false,0,'class="textbox" id="kode_supp" {DISABLE_SUPP}'),
                'VUSER'       => (!empty($rs->fields['modify_id'])) ? $base->dbGetOne("SELECT name_real FROM person WHERE pid=".$rs->fields['modify_id']) : '',
                'CB_CURR'     => $rs_curr->getMenu2('gcid', $rs->fields['gcid'],false,false,0,'id="gcid" {DISABLE}'),
                'OPT_CURR'    => "<option>".$rs->fields['curr_rate']."</option>",
                'CURR_FMT'    => $rs->fields['fmtcode'],  
                'VPPN'        => $rs->fields['ppn'],
                'VPPN_RP'     => $rs->fields['ppnrp'],
                'VONGKIR'     => $rs->fields['ongkir'],
                'VDISKON_FINAL'=> $rs->fields['diskon_final'],
                'VTOTAL'      => $rs->fields['totalall'],
                'VTOTAL_CURR' => floatval($rs->fields['totalall']/$rs->fields['curr_rate']),
                'HIDE_TERM_FREE' => $hide_term_free,
                'VCB_TERM'    => $cb_term->getMenu2('term',$rs->fields['term'],false,0,false,"id='term' class='textbox' onchange='changeTerm();'"),
                'VSEL1'       => $VSEL1,
                'VSEL2'       => $VSEL2,
                'VSEL3'       => $VSEL3,
                'VSEL4'       => $VSEL4,
                'VSEL5'       => $VSEL5,
                'VSEL6'       => $VSEL6,
                'VSEL7'       => $VSEL7,
                'VSEL8'       => $VSEL8,
				'VPIC'		=>$rs->fields['pic_terima'],
				'VALMT_KIRIM'	=>$rs->fields['alamat_pengiriman'],
				
            ));
        $status_terima = false;
        $status_done   = true;
        $subtotal   = 0;
        $subtotCurr = 0;
				$is_approve = $rs->fields['is_approve'];
				$is_reject = $rs->fields['is_reject'];
        while(!$rs->EOF)
        {
            //$jum_sisa = intval($rs->fields['jum_po']) + intval($rs->fields['']);
            $tpl->assignDynamic('row',array(
                      'kode_spbgb_d'    => $rs->fields['kode_spbgb_d'],
                      'apidd'           => $rs->fields['apidd'],
                      'nopr_d'          => $rs->fields['nomorpr_d'],
                      //'nama_brg'        => $rs->fields['nama_brg'],
                      //'kode_satuan'     => $rs->fields['kode_satuan'],
                      'nama_brg'        => wordwrap(addslashes($rs->fields['nama_brg']),110,'<br>\n'),
                      'kode_satuan'     => addslashes($rs->fields['kode_satuan']),
                      'jumlah'          => $rs->fields['jumlah_po'],
                      'jum_sisa'        => $rs->fields['jum_max_edit'],
                      'jum_terima'      => $rs->fields['jumlah_terima'],
                      'harga_curr'      => $rs->fields['harga_satuan_curr'],
                      'harga_curr_asli' => floatval($rs->fields['harga_app'] / $rs->fields['curr_rate']),
                      'harga_rp'        => $rs->fields['harga_satuan'],
                      'harga_rp_asli'   => $rs->fields['harga_awal'],
                      'discount'        => $rs->fields['discount'],
                      'diskon_curr'     => floatval($rs->fields['discount_rp']/$rs->fields['curr_rate']),
                      'diskon_rp'       => $rs->fields['discount_rp'],
                      'subtotal'        => $rs->fields['subtot'],
                      'subtotal_curr'   => floatval($rs->fields['subtot']/$rs->fields['curr_rate']),
					  'lodid'			=> ($rs->fields['lodid']!='')?$rs->fields['lodid']:'',
					  'VTIPE_BARANG'	=>$rs->fields['tipe_barang'],
                      'VIS_FIXED_ASSET'        => $rs->fields['is_fixed_asset'],
                  ));
            
            $subtotal   = $subtotal + $rs->fields['subtot'];
            $subtotCurr = $subtotCurr + floatval($rs->fields['subtot']/$rs->fields['curr_rate']);
            
            if($rs->fields['kode_po']!='')
                $status_terima = true;
            
            if(($rs->fields['jumlah_terima']) < ($rs->fields['jumlah_po']))
                $status_done = false;
                
            $tpl->parseConcatDynamic('row');
		    $rs->moveNext();
        }
        #if($_SESSION['userdata']->pid=='1') var_dump($status_terima,$status_done);
        $tpl->assign(array('VSUBTOTAL'=>$subtotal, 'VSUBTOTAL_CURR'=>$subtotCurr));

				$cek_terima = $base->dbGetOne("SELECT other_reff_code FROM gl_transdetail WHERE other_reff_code='{$kode_spbgb}'");
				$status_terima = $cek_terima != '';

				$tpl->assign(array(
					'RO'       => "readonly='readonly'",
					'DISABLE'  => "disabled='disabled'",
					'DISABLED2'=> ($cek_terima!='')?"readonly='readonly'":"",
					'DISABLED3'=> ($cek_terima!='' OR $is_log!='t')?"readonly='readonly'":"",
					'HIDE'     => "style='display:none;'",  
					'HIDE2'    => "style='display:none;'",
					'HIDE3'    => "style='display:none;'",
					'HIDE8'    => "style='display:none;'",
					// 'VDISP_TERIMA'      => $status_done > 0 && $is_log == 'f' ? 'none' : '',
					'VDISP_TERIMA' => empty($status_done) && $is_log == 't' && empty($is_approve) && $is_reject != 't' ? '' : 'none',
					'DISABLE_SUPP' => empty($status_done) && $is_log == 't' && empty($is_approve) && $is_reject != 't' ? '' : "disabled='disabled'",
				));

        $akses = $base->dbGetOne("SELECT create_id FROM spb_gudang_besar WHERE kode_spbgb='$kode_spbgb' AND create_id =".$_SESSION['userdata']->pid);

        //hak akses edit PO sementara bisa semua user
        $tpl->assign('HIDE1',"");
        /*  
        if((($akses!='') OR ($_SESSION['userdata']->is_admin=='t')) AND ($this->get_var('act')=='acteditPO'))
            $tpl->assign('HIDE1',"");
        else
           $tpl->assign('HIDE1',"style='display:none;'");
         */  
        //hak akses close PO
        if(($status_terima) AND ($status_done) AND (($akses!='') OR ($_SESSION['userdata']->is_admin=='t')) AND ($this->get_var('act')=='acteditPO') OR $is_lab=='t')
        {
            $tpl->assign('HIDE3',"style='display:none;'");
            $tpl->assign('HIDE4',"style='display:none;'");
            $tpl->assign('HIDE1',"style='display:none;'");
        }
        else
        {
            $tpl->assign('HIDE3',"style='display:none;'");
            $tpl->assign('HIDE4',"");
        }
        
         //hak akses batal PO   
        if((!$status_terima) AND (($akses!='') OR ($_SESSION['userdata']->is_admin=='t')) AND ($this->get_var('act')=='acteditPO'))
        {
            $tpl->assign('HIDE3',"");
            $tpl->assign('HIDE4',"style='display:none;'");
        }
        else
           $tpl->assign('HIDE3',"style='display:none;'");
        
        if($is_close=='t')
        {   
            $tpl->assign('HIDE1',"style='display:none;'");
            $tpl->assign('HIDE2',"style='display:none;'");
            $tpl->assign('HIDE3',"style='display:none;'");
            $tpl->assign('HIDE4',"style='display:none;'");
            $tpl->assign('HIDE9',"style='display:none;'");
        }
    }
    elseif($act=='actrev')
    {
        //$base->db->debug =true;
        $revno = $this->get_var('revno');
        $sql = "SELECT a.kode_spbgb, a.project_code AS kode_rev, a.tgl_spbgb, a.request_ddate, a.term, a.vendor_quotation, a.vendor_invoice,a.keterangan, a.keterangan_pr,a.kode_supp, a.pic_terima,a.alamat_pengiriman,
                       a.totalall, c.nama_brg, b.nomorpr_d, b.banyak, b.harga_satuan, b.harga_satuan_curr, b.harga_awal, b.subtot, b.curr_rate, b.gcid, b.kode_satuan, b.ppn, b.ppnrp,
                       b.discount, b.discount_rp
                FROM spb_gudang_besar_backup a
                INNER JOIN spb_gudang_besar_d_backup b ON(a.po_id=b.po_id AND a.revno=b.revno)
                INNER JOIN mst_barang c ON(c.kode_brg=b.kode_brg)
                WHERE a.kode_spbgb='{$kode_spbgb}' AND a.po_id={$po_id} AND a.revno={$revno}";
        
        $rs = $base->dbQuery($sql);
        //list combobox supplier
    	$sql_supp = "SELECT nama_supp,kode_supp FROM mst_supplier WHERE kode_supp='".trim($rs->fields['kode_supp'])."' order by nama_supp";
        $rs_supp  = $base->dbquery($sql_supp); 
        
        $term_free ="";
        $hide_term_free = "style='display:none;'";
        
        $cb_term = $base->dbQuery("(SELECT 'Lain-lain' AS setup_desc, '' AS setup_value)
                                    UNION ALL
                                   (SELECT setup_desc,setup_value 
                                    FROM global_setup 
                                    WHERE setup_group='accounting' AND setup_name='due_day' ORDER BY to_number(setup_value,'9999'))");
      
        $cek_term = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_value='".$rs->fields['term']."'");
        
        if($cek_term!='')
        {
            $hide_term_free = "style='display:none;'";
            $term_free      = "";
        }
        else
        {
            $hide_term_free = "";
            $term_free      = $rs->fields['term'];
        }

        //list combobox currency   
        $sql_curr = "SELECT fmtcode, gcid FROM gl_currency ORDER BY gcid";
        $rs_curr  = $base->dbquery($sql_curr);
        
        $tpl->assign(array(
                'LIST'        => $base->getLang('Preview Purchase Orders'). ' ['.$kode_spbgb.$rs->fields['kode_rev'].'] ',
                'REV'         => "",
                'tgl1'        => date('d-m-Y',strtotime($rs->fields['tgl_spbgb'])),
                'tgl2'        => ($rs->fields['request_ddate']=='')?"":date('d-m-Y',strtotime($rs->fields['request_ddate'])),  
                'VQN'         => $rs->fields['vendor_quotation'],
                'VTERM_FREE'  => $term_free,
                'VKET'        => $rs->fields['keterangan'],
                'VKETPR'      => $rs->fields['keterangan_pr'],
                'VSUPP'       => $rs_supp->getMenu2('kode_supp', $rs->fields['kode_supp'],false,false,0,'class="textbox" id="kode_supp" {DISABLE_SUPP}'),
                'CB_CURR'     => $rs_curr->getMenu2('gcid', $rs->fields['gcid'],false,false,0,'id="gcid" {DISABLE}'),
                'OPT_CURR'    => "<option>".$rs->fields['curr_rate']."</option>",
                'CURR_FMT'    => $rs->fields['fmtcode'],  
                'VPPN'        => $rs->fields['ppn'],
                'VPPN_RP'     => $rs->fields['ppnrp'],
                'VTOTAL'      => $rs->fields['totalall'],
                'VTOTAL_CURR' => floatval($rs->fields['totalall']/$rs->fields['curr_rate']),
                'VREVNO'      => $revno,
                'HIDE_TERM_FREE' => $hide_term_free, 
                'VCB_TERM'    => $cb_term->getMenu2('term',$rs->fields['term'],false,false,0,"id='term'"),
				'VPIC'		=>	$rs->fields['pic_terima'],
				'VALMT_KIRIM'=>$rs->fields['alamat_pengiriman'],
            ));
        
        $subtotal = 0;
        $subtotCurr = 0;
        while(!$rs->EOF)
        {
            $tpl->assignDynamic('row',array(
                      'kode_spbgb_d'    => $rs->fields['kode_spbgb_d'],
                      'apidd'           => $rs->fields['apidd'],
                      'nopr_d'          => $rs->fields['nomorpr_d'],
                      'kode_brg'        => $rs->fields['kode_brg'],
                      'nama_brg'        => addslashes($rs->fields['nama_brg']),
                      'kode_satuan'     => addslashes($rs->fields['kode_satuan']),
                      'jumlah'          => $rs->fields['banyak'],
                      'jum_sisa'        => $rs->fields['jum_max_edit'],
                      'jum_terima'      => $rs->fields['jumlah_terima'],
                      'harga_curr'      => $rs->fields['harga_satuan_curr'],
                      'harga_curr_asli' => floatval($rs->fields['harga_awal'] / $rs->fields['curr_rate']),
                      'harga_rp'        => $rs->fields['harga_satuan'],
                      'harga_rp_asli'   => $rs->fields['harga_awal'],
                      'discount'        => $rs->fields['discount'],
                      'diskon_curr'     => floatval($rs->fields['discount_rp']/$rs->fields['curr_rate']),
                      'diskon_rp'       => $rs->fields['discount_rp'],
                      'subtotal'        => $rs->fields['subtot'],
                      'subtotal_curr'   => floatval($rs->fields['subtot']/$rs->fields['curr_rate'])
            ));
            
            $subtotal   = $subtotal + $rs->fields['subtot'];
            $subtotCurr = $subtotCurr + floatval($rs->fields['subtot']/$rs->fields['curr_rate']);
            
            $tpl->parseConcatDynamic('row');
		    $rs->moveNext();
        }
        
        $tpl->assign(array(
              'RO'       => "readonly='readonly'",
              'DISABLE'  => "disabled='disabled'",
              'HIDE1'    => "style='display:none;'",  
              'HIDE2'    => "style='display:none;'",
              'HIDE3'    => "style='display:none;'",
              'HIDE4'    => "style='display:none;'",
              'HIDE5'    => "style='display:none;'",
              'HIDE6'    => "style='display:none;'",
              'HIDE7'    => "style='display:none;'",
       	      'HIDE8'	 => "",	
	 ));

    }
    elseif($this->get_var('po_turunan')=='yes')
    {

        $kode_ba = explode(',',$this->get_var('kode_brga'));

        $add_brga = '';
        $koma = '';
        foreach ($kode_ba as $c => $d) {
            if($c > 0)$koma=',';
            $add_brga .= $koma."'".$d."'";
        }

        $tpl->assign('LIST_BARANG_TURUNAN',$this->get_var('kode_brga'));

        $sql = "SELECT DISTINCT aa.po_id, aa.kode_spbgb_d, bb.other_reff_code AS kode_po, aa.apidd, aa.nomorpr_d, aa.kode_brg, aa.nama_brg, aa.kode_satuan,
                       aa.jumlah_app, aa.jumlah_po, bb.jumlah_terima, aa.harga_awal, aa.harga_satuan, aa.harga_satuan_curr, aa.harga_app,
                       aa.subtot, aa.totalall, aa.discount, aa.discount_rp, aa.modify_id, aa.kode_rev,
                       aa.kode_spbgb, aa.tgl_spbgb, aa.request_ddate, aa.term, aa.vendor_invoice, aa.vendor_quotation,
                       aa.is_closed, aa.ppn, aa.ppnrp, aa.ongkir, aa.curr_rate, aa.gcid, aa.fmtcode, aa.kode_supp, aa.nama_supp, aa.keterangan, aa.keterangan_pr,  
                    (aa.jumlah_app - cc.tot_po + aa.jumlah_po) AS jum_max_edit
            ,aa.pic_terima,aa.alamat_pengiriman, aa.diskon_final
                FROM
                       (SELECT a.po_id, b.kode_spbgb_d, b.apidd, b.nomorpr_d, b.kode_brg, c.nama_brg, b.kode_satuan, 
                            f.jumlah_app, b.banyak as jumlah_po, b.harga_awal, b.harga_satuan, b.harga_satuan_curr, 
                              b.subtot, a.totalall, b.discount, b.discount_rp, a.project_code AS kode_rev,
                              a.kode_spbgb, a.tgl_spbgb, a.request_ddate, a.term, a.modify_id, a.vendor_invoice, a.vendor_quotation,
                              a.is_closed, b.ppn, b.ppnrp, b.ongkir, b.curr_rate, b.gcid, curr.fmtcode, a.kode_supp, d.nama_supp, a.keterangan, a.keterangan_pr
                ,a.pic_terima,a.alamat_pengiriman, f.harga_app, a.diskon_final
                        FROM spb_gudang_besar a 
                             INNER JOIN spb_gudang_besar_d b ON (b.po_id=a.po_id AND b.po_id=$po_id)
                             INNER JOIN mst_barang c ON (c.kode_brg=b.kode_brg)
                             LEFT JOIN mst_otoritas_d e ON a.kode_gk=e.kode_otoritas_d 
                             LEFT JOIN mst_supplier d ON (a.kode_supp=d.kode_supp)
                             LEFT JOIN approval_proses_d f ON (f.nomorpr_d=b.nomorpr_d AND f.apidd_app_type='4a' AND f.kode_brg=b.kode_brg) 
                             LEFT JOIN gl_currency AS curr ON (a.gcid=curr.gcid)
                        WHERE a.po_id=$po_id AND b.kode_brg in (".$add_brga.")
                       ) aa       
                LEFT JOIN (SELECT other_reff_code, kode_brg,SUM(vol) as jumlah_terima
                           FROM gl_transdetail 
                           WHERE gttid=5 AND other_reff_code='$kode_spbgb' AND kode_brg NOTNULL AND kode_gk NOTNULL AND vol NOTNULL AND 
                                 kode_satuan NOTNULL AND reff_date NOTNULL AND vol>0 AND gttid_sub_type<>'bonus'
                                 AND kode_brg in (".$add_brga.")
                           GROUP BY other_reff_code,kode_brg) bb ON (bb.other_reff_code = aa.kode_spbgb AND aa.kode_brg = bb.kode_brg)
                LEFT JOIN (SELECT nomorpr_d, sum(banyak) AS tot_po 
                       FROM spb_gudang_besar_d 
                           GROUP BY nomorpr_d) cc ON (cc.nomorpr_d=aa.nomorpr_d)
                WHERE aa.po_id={$po_id}
                ORDER BY aa.nama_brg";
             
        $rs = $base->dbQuery($sql);
        
        //list combobox currency   
        $sql_curr = "SELECT fmtcode, gcid FROM gl_currency ORDER BY gcid";
        $rs_curr  = $base->dbquery($sql_curr);
        $is_close = $rs->fields['is_closed'];
        
        //list combobox supplier
      $sql_supp = "SELECT nama_supp,kode_supp FROM mst_supplier order by nama_supp";
        $rs_supp  = $base->dbquery($sql_supp); 
        
        $sql_rev = "SELECT kode_spbgb, project_code AS kode_rev, revno FROM spb_gudang_besar_backup WHERE po_id={$po_id}";
        $rs_rev  = $base->dbQuery($sql_rev);
        
        $kode_rev = "";
        while(!$rs_rev->EOF)
        {
            $kode_rev .= "[<a style=\"cursor: pointer; color:red;\" onclick=\"window.open('?mod=farmasi_get_barang&cmd=pesanPO&act=actrev&po_id=".$po_id."&spbgb=".$rs_rev->fields['kode_spbgb']."&is_log=".$is_log."&revno=".$rs_rev->fields['revno']."&{SID}','popup_revisi','width=1024,height=768,scrollbars=yes');\">".$rs_rev->fields['kode_spbgb'].$rs_rev->fields['kode_rev']."</a>] ";
            $rs_rev->movenext();
        }
        
        $cb_term = $base->dbQuery("(SELECT 'Lain-lain' AS setup_desc, '' AS setup_value)
                                    UNION ALL
                                   (SELECT setup_desc,setup_value 
                                    FROM global_setup 
                                    WHERE setup_group='accounting' AND setup_name='due_day' ORDER BY to_number(setup_value,'9999'))");
      
        $cek_term = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_value='".$rs->fields['term']."'");
        
        if($cek_term!='')
        {
            $hide_term_free = "style='display:none;'";
            $term_free      = "";
        }
        else
        {
            $hide_term_free = "";
            $term_free      = $rs->fields['term'];
        }
        
        $kode_supp = $base->dbGetOne("SELECT kode_supp FROM spb_gudang_besar WHERE kode_spbgb = '$kode_spbgb'");
        $this->Q['kode_supp'] = $kode_supp;

        $tpl->assign(array(
                'LIST'        => $base->getLang('Buat Surat Pesanan Turunan')/*. ' ['.$kode_spbgb.$rs->fields['kode_rev'].']',*/,
                'REV'         => $kode_rev,
                'KODE_SPBGBNYA'=> $kode_spbgb,
                'IS_PO_TURUNAN'=> $this->get_var('po_turunan'),
                'tgl1'        => date('d-m-Y',strtotime($rs->fields['tgl_spbgb'])),
                'tgl2'        => ($rs->fields['request_ddate']=='')?"":date('d-m-Y',strtotime($rs->fields['request_ddate'])),  
                'VQN'         => $rs->fields['vendor_quotation'],
                'VTERM_FREE'  => $term_free,
                'VKET'        => $rs->fields['keterangan'],
                'VKETPR'      => $rs->fields['keterangan_pr'],
                'VSUPP'       => $rs_supp->getMenu2('kode_supp',$this->get_var('kode_supp'),false,false,0,'class="textbox" id="kode_supp"'),
                'VUSER'       => $base->dbGetOne("SELECT name_real FROM person WHERE pid=".$rs->fields['modify_id']),
                'CB_CURR'     => $rs_curr->getMenu2('gcid', $rs->fields['gcid'],false,false,0,'id="gcid" {DISABLE}'),
                'OPT_CURR'    => "<option>".$rs->fields['curr_rate']."</option>",
                'CURR_FMT'    => $rs->fields['fmtcode'],  
                'VPPN'        => $rs->fields['ppn'],
                'VPPN_RP'     => $rs->fields['ppnrp'],
                'VONGKIR'     => $rs->fields['ongkir'],
                'VDISKON_FINAL'=> $rs->fields['diskon_final'],
                'VTOTAL'      => $rs->fields['totalall'],
                'VTOTAL_CURR' => floatval($rs->fields['totalall']/$rs->fields['curr_rate']),
                'HIDE_TERM_FREE' => $hide_term_free,
                'VCB_TERM'    => $cb_term->getMenu2('term',$rs->fields['term'],false,0,false,"id='term' class='textbox' onchange='changeTerm();'"),
                'VSEL1'       => $VSEL1,
                'VSEL2'       => $VSEL2,
                'VSEL3'       => $VSEL3,
                'VSEL4'       => $VSEL4,
                'VSEL5'       => $VSEL5,
                'VSEL6'       => $VSEL6,
                'VSEL7'       => $VSEL7,
                'VSEL8'       => $VSEL8,
        'VPIC'    =>$rs->fields['pic_terima'],
        'VALMT_KIRIM' =>$rs->fields['alamat_pengiriman'],
            ));
        $status_terima = false;
        $status_done   = true;
        $subtotal   = 0;
        $subtotCurr = 0;
        while(!$rs->EOF)
        {
            //$jum_sisa = intval($rs->fields['jum_po']) + intval($rs->fields['']);
            $tpl->assignDynamic('row',array(
                      'kode_spbgb_d'    => $rs->fields['kode_spbgb_d'],
                      'apidd'           => $rs->fields['apidd'],
                      'nopr_d'          => $rs->fields['nomorpr_d'],
                      'kode_brg'        => $rs->fields['kode_brg'],
                      //'nama_brg'        => $rs->fields['nama_brg'],
                      //'kode_satuan'     => $rs->fields['kode_satuan'],
                      'nama_brg'        => addslashes($rs->fields['nama_brg']),
                      'kode_satuan'     => addslashes($rs->fields['kode_satuan']),
                      'jumlah'          => $rs->fields['jumlah_po']-$rs->fields['jumlah_terima'],
                      'jum_sisa'        => $rs->fields['jum_max_edit'],
                      'jum_terima'      => $rs->fields['jumlah_terima'],
                      'harga_curr'      => $rs->fields['harga_satuan_curr'],
                      'harga_curr_asli' => floatval($rs->fields['harga_app'] / $rs->fields['curr_rate']),
                      'harga_rp'        => $rs->fields['harga_satuan'],
                      'harga_rp_asli'   => $rs->fields['harga_awal'],
                      'discount'        => $rs->fields['discount'],
                      'diskon_curr'     => floatval($rs->fields['discount_rp']/$rs->fields['curr_rate']),
                      'diskon_rp'       => $rs->fields['discount_rp'],
                      'subtotal'        => $rs->fields['harga_satuan_curr']*($rs->fields['jumlah_po']-$rs->fields['jumlah_terima']),
                      'subtotal_curr'   => floatval($rs->fields['harga_satuan_curr']*($rs->fields['jumlah_po']-$rs->fields['jumlah_terima'])/$rs->fields['curr_rate']),
            'lodid'     => ($rs->fields['lodid']!='')?$rs->fields['lodid']:'',
                  ));
            
            $subtotal   = $subtotal + $rs->fields['subtot'];
            $subtotCurr = $subtotCurr + floatval($rs->fields['subtot']/$rs->fields['curr_rate']);
            
            if($rs->fields['kode_po']!='')
                $status_terima = true;
            
            if(($rs->fields['jumlah_terima']) < ($rs->fields['jumlah_po']))
                $status_done = false;
                
            $tpl->parseConcatDynamic('row');
        $rs->moveNext();
        }
        #if($_SESSION['userdata']->pid=='1') var_dump($status_terima,$status_done);
        $tpl->assign(array('VSUBTOTAL'=>$subtotal, 'VSUBTOTAL_CURR'=>$subtotCurr));
        
  $cek_terima = $base->dbGetOne("SELECT other_reff_code FROM gl_transdetail WHERE other_reff_code='{$kode_spbgb}'");

        $tpl->assign(array(
                'RO'       => "readonly='readonly'",
                'DISABLE'  => "disabled='disabled'",
            'DISABLED2'=> ($cek_terima!='')?"readonly='readonly'":"",
            'DISABLED3'=> ($cek_terima!='' OR $is_log!='t')?"readonly='readonly'":"",
                'HIDE'     => "style='display:none;'",  
                'HIDE2'    => "",
                'HIDE3'    => "style='display:none;'",
            'HIDE8'    => "style='display:none;'",
     ));
        
        $akses = $base->dbGetOne("SELECT create_id FROM spb_gudang_besar WHERE kode_spbgb='$kode_spbgb' AND create_id =".$_SESSION['userdata']->pid);
        
        
        //hak akses edit PO sementara bisa semua user
        $tpl->assign('HIDE1',"style='display:none;'");
        /*  
        if((($akses!='') OR ($_SESSION['userdata']->is_admin=='t')) AND ($this->get_var('act')=='acteditPO'))
            $tpl->assign('HIDE1',"");
        else
           $tpl->assign('HIDE1',"style='display:none;'");
         */  
        //hak akses close PO
        if(($status_terima) AND ($status_done) AND (($akses!='') OR ($_SESSION['userdata']->is_admin=='t')) AND ($this->get_var('act')=='acteditPO') OR $is_lab=='t')
        {
            $tpl->assign('HIDE3',"style='display:none;'");
            $tpl->assign('HIDE4',"style='display:none;'");
            $tpl->assign('HIDE1',"style='display:none;'");
        }
        else
        {
            $tpl->assign('HIDE3',"style='display:none;'");
            $tpl->assign('HIDE4',"style='display:none;'");
        }
        
         //hak akses batal PO   
        if((!$status_terima) AND (($akses!='') OR ($_SESSION['userdata']->is_admin=='t')) AND ($this->get_var('act')=='acteditPO'))
        {
            $tpl->assign('HIDE3',"");
            $tpl->assign('HIDE4',"style='display:none;'");
        }
        else
           $tpl->assign('HIDE3',"style='display:none;'");
        
        if($is_close=='t')
        {   
            $tpl->assign('HIDE1',"style='display:none;'");
            $tpl->assign('HIDE2',"style='display:none;'");
            $tpl->assign('HIDE3',"style='display:none;'");
            $tpl->assign('HIDE4',"style='display:none;'");
        }

        $tpl->assign('HITUNG_TOTAL', 'hitungTotal();');
    }
    else
    {
        $tpl->assign('row','');
    }
    
    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_view_itemPO($base)/*{{{*/
  {
  	$tpl = $base->_get_tpl('farmasi_purchasing_po_add.html');
	$tpl->defineDynamicBlock('row');
	$aksi = $this->get_var('aksi');
	$kode_spbgb = $this->get_var('id');
	
	$sqD = "SELECT b.kode_brg, b.banyak, c.nama_brg, c.kode_satuan, a.kode_supp,
					x.nama_supp, b.harga_satuan as harga_dasar, b.discount, b.discount_rp,
					b.subtot as sub_total, b.apidd, b.nomorpr_d,
					a.kode_spbgb, a.tgl_spbgb, a.project_code, a.keterangan, a.request_ddate, a.keterangan_pr,
					a.term, a.vendor_quotation, a.po_id 
			FROM spb_gudang_besar a left join mst_supplier x on x.kode_supp=a.kode_supp, spb_gudang_besar_d b, mst_barang c
			WHERE b.po_id=a.po_id AND c.kode_brg=b.kode_brg AND a.kode_spbgb='{$kode_spbgb}'";
	$rd = $base->dbQuery($sqD);
	
    $tgl1=$rd->fields['tgl_spbgb'];
	$tgl2=$rd->fields['request_ddate'];
    $kode_spbgb = $rd->fields['kode_spbgb'];
	$po_id = $rd->fields['po_id'];
	$kode_supp = trim($rd->fields['kode_supp']);
	$project_code = $rd->fields['project_code'];
	$keterangan_pr = $rd->fields['keterangan_pr'];
	$term = $rd->fields['term'];
	$vendor_quotation = $rd->fields['vendor_quotation'];
	$arr_tgl_spbgb = explode(' ', $rd->fields['tgl_spbgb']);
	$arr_tgl_spbgb = explode('-', $arr_tgl_spbgb[0]);
	$this->P['d'] = $arr_tgl_spbgb[2];
	$this->P['m'] = $arr_tgl_spbgb[1];
	$this->P['y'] = $arr_tgl_spbgb[0];
	
	$arr_request_ddate = explode(' ', $rd->fields['request_ddate']);
	$arr_request_ddate = explode('-', $arr_request_ddate[0]);
	$this->P['d2'] = $arr_request_ddate[2];
	$this->P['m2'] = $arr_request_ddate[1];
	$this->P['y2'] = $arr_request_ddate[0];
		
	$i = $subtotal = 0;
    $j =1;
	if(!$rd->EOF) while(!$rd->EOF) {		
		$tpl->assignDynamic('row', array(
			'VNORM'     => $j,
			'VNOPR_ITEM'=> $rd->fields['nomorpr_d'],
			'VKODE'     => $rd->fields['kode_brg'],
			'VITEM'     => $rd->fields['nama_brg'],
			'VSUPP'     => $rd->fields['nama_supp'], 
			'VJUMLAH'   => $rd->fields['banyak'],
			'VSUBTOTAL' => number_format($rd->fields['sub_total'],0,',','.'),
			'VNUM'      => $i,
			'VSAT'      => $rd->fields['kode_satuan'],
			'VNOTE'     => $rd->fields['note'],
			'KS'	    => $rd->fields['kode_supp'],
			'VHD'	    => number_format($rd->fields['harga_dasar'],0,',','.'),
			'HD'	    => $rd->fields['harga_dasar'],
			'VDISCROW'	=> $rd->fields['discount'],
			'VDISCROWRP'=> $rd->fields['discount_rp'],
			'VSTAT'     => strtoupper($rd->fields['status_item']),
			'BTN_REMOVE'=> "",
			'BTN_EDIT'  => ""
		));
		
		$subtotal += $rd->fields['sub_total'];
		$numitem++;
		$i++;
        $j++;
		$tpl->parseConcatDynamic('row');
		$rd->moveNext();
	}				
	
	$this->fill_date_options($base,$tpl);
	
	$sql = "select nama_supp,kode_supp from mst_supplier order by nama_supp";
    $rs  = $base->dbquery($sql);
	
	$ppn = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='is_tax'");
	$ppn = floatval($ppn);
	$total = $subtotal + (($ppn/100) * $subtotal);
	
	$tpl->assign(array(
			'Tgl. Pengiriman'	=> $base->getLang('Tanggal Pengiriman'),
            'tgl1'              => date('d-m-Y',strtotime($tgl1)),
            'tgl2'              => date('d-m-Y',strtotime($tgl2)),
			'Keterangan PR'		=> $base->getLang('Keterangan PR'),
			'Project Code'		=> $base->getLang('Project Code'),
			'VKETPR'			=> $this->get_var('keteranganPR', $keterangan_pr),
			'VTERM'				=> $this->get_var('term', $term),
			'VQN'				=> $this->get_var('vqn', $vendor_quotation),
			'VPROJECTCODE'		=> $this->get_var('projectcode', $project_code),
			'Asal Barang'		=> $base->getLang('Asal Barang'),
			'Tanpa PO'			=> $base->getLang('Tanpa PO'),
			'c1'				=> $c1,
			'c2'				=> $c2,			
			'Data supplier belum dipilih'	=> $base->getLang('Data supplier belum dipilih'),
			'Jenis PO'			=>	$base->getLang('Jenis PO'),
			'j1'				=> $j1,
			'j2'				=> $j2,
			'j3'				=> $j3,
			'VPPN'				=> $this->get_var('ppn', $ppn),
			'VSUBTOTAL'			=> number_format($subtotal,0,',','.'),
			'VAKSI'				=>	$this->get_var('aksi'),
			
      		'LIST'      => $base->getLang('View Detail Purchase Orders  '),
      		'TGL'       => $base->getLang('Tanggal'),
      		'DOK'       => $base->getLang('Dokter'),
      		'Nama Supplier'     => $base->getLang('Nama Supplier'),
      		'SID'       => MYSID,
      		'NAMA_OBAT' => $base->getLang('Nama Obat'),
      		'KODE_OBAT' => $base->getLang('Kode Obat'),
      		'JUMLAH'    => $base->getLang('Jumlah'),
            'Subtotal'  => $base->getlang('Subtotal'),
            'VTOTAL'    => number_format($total,0,',','.'),//nilai total dengan format desimal utk view
            'VTOT'      => $total,        //nilai total tanpa desimal (menghindari perbedaan format decimal di DB)
      		'NAMA'      => $base->getLang('Nama Pasien'),
      		'SAT'       => $base->getLang('Satuan'),
      		'KET'       => $base->getLang('Keterangan'),
      		'INSERT'    => $base->getLang('Insert To List'),
            'TURN_OFF'  => "disabled='disabled'",
            'Cancel Purchase Request'=> $base->getLang('Cancel Purchase Request'),
			'VSUPP'     => $rs->getMenu2('kode_supp', $this->get_var('kode_supp', $kode_supp),true,false,0,'class="textbox" '),
      		'VKET'      => $this->get_var('keterangan', 'Term of Payment : 35 days after all necessary supporting documents and invoice are received by finance dept.'),
      		'NORM'      => $base->getLang('No RM'),
      		'ERR'   	=> $errmsg,
      		'NUMVAL' 	=> $numitem,
            'ID_ITEM'   => $this->get_var('idItem'),
            'OFF'       => "",
            'HIDE'      => "",
            'VKODE_BRG' =>'',
			'VAPPID'        =>'',
			'VNOPRD'        =>'',
            'VKODE_SUPP'=>'',
            'VBANYAK'   =>'',
			'VBANYAKASLI'   =>'',
            'VHARGA_DASAR'=>'',
            'VHARGA_ASLI'=>'',
			'VDISC'		=> 0,
            'PILIH'     =>'',
            'VNOTE'     =>'',
            'VEDIT'     => $this->get_var('edit_data'),
            'VPO'       => $this->get_var('kode_po', $po_id),
            'VKODE_SPBGB' =>$this->get_var('kode_spbgb', $spbgb),
            'VCMD'      => $this->get_var('act'),
            'VNAMA_BRG' => '',
            'VNAMA_SUPP'=> '',
	  	    'List_Barang_Pesanan'=>$base->getlang('List Barang Pesanan'),
            'Action'    =>$base->getlang('Action'),
	  	    'Kode_Item' =>$base->getlang('Kode Item'),
            'Supplier'  =>$base->getlang('Supplier'),
	  	    'Nama_Item' =>$base->getlang('Nama Item'),
            'Nama_Supp' =>$base->getlang('Supplier'),
	  	    'Jumlah'    =>$base->getlang('Jumlah'),
	  	    'Satuan'    =>$base->getlang('Satuan'),
	  	    'Harga_Dasar'=>$base->getlang('Harga Dasar'),
	  	    'Pesan Item'=>$base->getlang('Pesan Item'),
	  	    'Pilihan_Item'=>$base->getlang('Pilihan Item')  
    	));
		
		
	
	$tpl->assign(array(
		'VKODE_SPBGB'		=>	$kode_spbgb,
		'VAKSI'				=>	$this->get_var('aksi'),
		'NUMVAL'			=>	$numitem,
		'VPO'				=>	$po_id,		
		'HIDE'				=>	'style="display:none;"',	
		'OFF'				=>	'style="display:none;"',
		'ERR'				=>	'',
	));
	
  	$this->tpl = $tpl;
  }/*}}}*/
  
		function sub_popup_select_item_po_rev($base)/*{{{*/
		 {
			//$base->db->debug = true;
			 #if($_SESSION['userdata']->pid=='1') $base->db->debug = true; # DEBUG
			$tpl = $base->_get_tpl('select_mst_barang_po_rev.html');
			if ($this->get_var('is_multi') == 'yes')
			{
				$tpl = $base->_get_tpl('select_mst_barang_po_rev_multi.html');
			}
			$tpl->defineDynamicBlock(array('row','listTanpaPR'));
		
		$keyw       = trim($this->get_var('keyw',''));
		$kode_supp  = $this->get_var('kode_supp');
			$kode_golongan = $this->get_var('kode_golongan','-1');
			$kel_brg	= $this->get_var('kel_brg','-1');
			$asalbarang = $this->get_var('asal_barang');
			$curr_rate  = $this->get_var('curr_rate',1);
			$is_log     = $this->get_var('is_log');
			$nopr     = trim($this->get_var('nopr',''));
			$is_multi     = $this->get_var('is_multi');
			$is_inpatient = $this->get_var('is_inpatient');
			$tipe_logistik = $this->get_var('tipe_logistik');
			// $is_aset = $this->get_var('is_aset');
			
			$addSql = "";
			if($kode_supp!='')
					$addSql = " AND a.kode_supp_app='{$kode_supp}' ";
			

			if($tipe_logistik!=''){
				if($tipe_logistik == 1){
					$addSql = " AND g.is_fixed_asset IS NOT TRUE ";
				}else if($tipe_logistik == 2){
					$addSql = " AND g.is_fixed_asset IS TRUE";
				}else{
					$addSql = "";
				}

			}

			if(($kode_golongan!='-1') AND ($kode_golongan!=''))
			{
					$addSql .=" AND d.kode_golbrg='{$kode_golongan}'";
					$addSql2 =" AND d.kode_golbrg='{$kode_golongan}'";
			} 
			
			if($kel_brg!='-1')
			{
			$addSql .=" AND d.kel_brg='{$kel_brg}'";
		}
			
			if($keyw !='')
					// $addSql .= " AND (UPPER(a.kode_brg) LIKE UPPER('%".$keyw."%') OR UPPER(d.nama_brg) LIKE UPPER('%".$keyw."%')) "; // is_bayangan: komen
					$addSql .= " AND (UPPER(a.kode_brg) LIKE UPPER('%".$keyw."%') OR UPPER(CASE WHEN d.nama_brg IS NULL THEN h.nama_barang ELSE d.nama_brg END) LIKE UPPER('%".$keyw."%')) "; // is_bayangan
		
			if($is_log=='t'){
					// $addJOIN = " AND d.is_logistik='t'"; // is_bayangan: komen
					// $addsql .= " AND (CASE WHEN c.total_app >= 100000000 THEN a.apidd_app_type='4a' ELSE a.apidd_app_type='3a' END) ";
					$addsql .= " AND a.apidd_app_type='-1a' ";
					//$addwhere = " AND c.nomorpr ~ 'LOG'"; // is_bayangan
					$addwhere = " AND (c.nomorpr LIKE '%LOG%' OR c.nomorpr LIKE '%FAS%') "; // is_bayangan
			}
			else{
					$addJOIN = " AND d.is_logistik='f'";
					//$addsql .= " AND (CASE WHEN c.total_app >= 100000000 THEN a.apidd_app_type='4a' ELSE a.apidd_app_type='3a' END) ";
					// $addsql .= " AND a.apidd_app_type='1a' "; // is_bayangan: komen
					$addwhere = " AND c.nomorpr ~ 'PMC'"; // is_bayangan
					// $addsql .= " AND a.apidd_app_type='2a' ";
					$addsql .= " AND a.apidd_app_type='-1a' ";
			}

			if($asalbarang=='pr') {
					if($nopr != ''){
							$addSql .= " AND a.nomorpr_d ILIKE '%{$nopr}%'";
					}

					if ($is_log != 't') $addwhere .= " AND COALESCE(ab.is_inpatient, 't') = '$is_inpatient'";

					/* if($is_aset=='t'){
						$add_aset .= "AND ab.is_aset is true"; 
					}else{
						$add_aset .= "AND ab.is_aset is not true"; 
					} */

					// $addSql .= " AND ";
					//sfii tambah a.status_item,
					$sql ="SELECT g.is_fixed_asset,a.status_item, d.is_oot,d.is_askes,a.kode_supp_app, a.nomorpr_d, a.apidd, a.apid, a.jumlah_app, SUM(CASE WHEN bc.is_reject IS NOT TRUE THEN COALESCE(bb.banyak,0) ELSE 0 END) AS jumlah_po, 
								(a.jumlah_app - SUM(CASE WHEN bc.is_reject IS NOT TRUE THEN COALESCE(bb.banyak,0) ELSE 0 END)) AS jum_belum, a.satuan_app AS kode_satuan, 
								 a.harga_app AS harga, a.discount_app As diskon, a.disc_persen_app, a.kode_brg, 
								 /* d.nama_brg */ (CASE WHEN d.nama_brg IS NULL THEN h.nama_barang ELSE d.nama_brg END) AS nama_brg, -- is_bayangan
								 (CASE WHEN d.kode_brg IS NULL THEN 'bayangan' ELSE 'master' END) AS pr_type, -- is_bayangan
								 c.approval_date, g.is_consignee AS konsinyasi
									 ,COALESCE(su.nama_supp,'') AS nama_supp,d.is_oot,d.is_askes,su.duedate
									 , i.keterangan
								 FROM approval_proses_d a
										INNER JOIN approval_proses aa ON a.apid = aa.apid
										INNER JOIN spb_gudang_kecil ab ON aa.nomorpr = ab.kode_spbgk
										-- LEFT JOIN spb_gudang_besar_d b ON a.nomorpr_d=b.nomorpr_d
										LEFT JOIN spb_gudang_besar_d bb ON a.nomorpr_d = bb.nomorpr_d
	  									LEFT JOIN spb_gudang_besar bc ON bb.po_id = bc.po_id
										/*LEFT JOIN (SELECT bb.nomorpr_d, SUM(bb.banyak) AS banyak
											FROM spb_gudang_besar_d bb
											INNER JOIN spb_gudang_besar bc ON bb.po_id = bc.po_id AND bc.is_reject IS NOT TRUE
											GROUP BY bb.nomorpr_d) b ON a.nomorpr_d = b.nomorpr_d*/
										LEFT JOIN mst_supplier su ON (a.kode_supp_app=su.kode_supp)
										INNER JOIN approval_proses c ON (a.apid=c.apid AND c.is_proccesed_all=TRUE)
										-- is_bayangan
										-- INNER JOIN mst_barang d ON d.kode_brg=a.kode_brg $addJOIN
										-- INNER JOIN mst_kel_brg g ON (d.kel_brg=g.kel_brg) 
										LEFT JOIN mst_barang d ON d.kode_brg=a.kode_brg
										LEFT JOIN mst_kel_brg g ON (d.kel_brg=g.kel_brg)
										INNER JOIN spb_gudang_kecil_d h ON h.kode_spbgk_d = a.nomorpr_d
										INNER JOIN spb_gudang_kecil i ON i.kode_po = h.kode_po
										-- is_bayangan
								 WHERE 1=1 AND NOT(h.is_approve AND COALESCE(h.stop_id, 0) <> 0) $addwhere $add_aset
               GROUP BY a.nomorpr_d, a.apidd, a.apid, a.apidd_app_type, a.jumlah_app,d.is_oot,d.is_askes, 
                        a.satuan_app, a.harga_app, a.discount_app, a.disc_persen_app, a.kode_brg, 
                        d.kode_brg, -- is_bayangan
                        /* d.nama_brg */ (CASE WHEN d.nama_brg IS NULL THEN h.nama_barang ELSE d.nama_brg END), -- is_bayangan
                        a.kode_supp_app, c.approval_date, g.is_consignee, d.kode_golbrg, d.kel_brg
                          ,COALESCE(su.nama_supp,''),su.duedate,c.total_app,g.is_fixed_asset
													, i.keterangan
               HAVING a.jumlah_app > SUM(CASE WHEN bc.is_reject IS NOT TRUE THEN COALESCE(bb.banyak,0) ELSE 0 END) {$addSql} {$addsql} -- adam fixing
               ORDER BY c.approval_date DESC
               --a.nomorpr_d DESC
               ";

		$sql_kode_barang ="SELECT DISTINCT a.kode_brg
                                                                 FROM approval_proses_d a
                                                                                INNER JOIN approval_proses aa ON a.apid = aa.apid
                                                                                INNER JOIN spb_gudang_kecil ab ON aa.nomorpr = ab.kode_spbgk
                                                                                -- LEFT JOIN spb_gudang_besar_d b ON a.nomorpr_d=b.nomorpr_d
                                                                                LEFT JOIN spb_gudang_besar_d bb ON a.nomorpr_d = bb.nomorpr_d
                                                                                LEFT JOIN spb_gudang_besar bc ON bb.po_id = bc.po_id
                                                                                INNER JOIN approval_proses c ON (a.apid=c.apid AND c.is_proccesed_all=TRUE)
                                                                                LEFT JOIN mst_barang d ON d.kode_brg=a.kode_brg
                                                                                LEFT JOIN mst_kel_brg g ON (d.kel_brg=g.kel_brg)
                                                                                INNER JOIN spb_gudang_kecil_d h ON h.kode_spbgk_d = a.nomorpr_d
                                                                                -- is_bayangan
                                                                 WHERE 1=1 AND NOT(h.is_approve AND COALESCE(h.stop_id, 0) <> 0) $addwhere $add_aset
		GROUP BY a.nomorpr_d, a.apidd, a.apid, a.apidd_app_type, a.jumlah_app,d.is_oot,d.is_askes, 
        a.satuan_app, a.harga_app, a.discount_app, a.disc_persen_app, a.kode_brg, 
        d.kode_brg, -- is_bayangan
        /* d.nama_brg */ (CASE WHEN d.nama_brg IS NULL THEN h.nama_barang ELSE d.nama_brg END), -- is_bayangan
        a.kode_supp_app, c.approval_date, g.is_consignee, d.kode_golbrg, d.kel_brg
          ,c.total_app,g.is_fixed_asset
               HAVING a.jumlah_app > SUM(CASE WHEN bc.is_reject IS NOT TRUE THEN COALESCE(bb.banyak,0) ELSE 0 END) {$addSql} {$addsql} -- adam fixing
               ";
	} 
    else 
    {
      //sfii tambah a.status_item,
		$sql ="SELECT null as status_item,d.is_oot,d.is_askes,d.kode_brg, d.nama_brg, get_satuan(d.kode_brg) AS allsatuan, d.kode_satuan, 
						0 as apidd, '' as nomorpr_d, g.is_consignee AS konsinyasi,
						(CASE WHEN h.os_id IS NOT NULL THEN h.harga ELSE d.harga_beli END) AS harga,
						(CASE WHEN h.os_id IS NOT NULL THEN h.disc_persen ELSE 0 END) AS diskon,d.is_oot,d.is_askes,0 AS duedate
				   FROM mst_barang d
						INNER JOIN mst_kel_brg g ON (d.kel_brg=g.kel_brg)
						LEFT JOIN obatsupplier h ON d.kode_brg=h.kode_brg and h.kode_supp='{$kode_supp}' 
				   WHERE 1=1 {$addSql2} AND d.is_aktif='t' $addJOIN
						AND (UPPER(d.kode_brg) LIKE UPPER('%".trim($keyw)."%') OR UPPER(d.nama_brg) LIKE UPPER('%".trim($keyw)."%'))
					ORDER BY d.nama_brg";
		$sql_kode_barang = "SELECT d.kode_brg FROM mst_barang d
                                                INNER JOIN mst_kel_brg g ON (d.kel_brg=g.kel_brg)
                                                LEFT JOIN obatsupplier h ON d.kode_brg=h.kode_brg and h.kode_supp='{$kode_supp}'
                                   WHERE 1=1 {$addSql2} AND d.is_aktif='t' $addJOIN
                                                AND (UPPER(d.kode_brg) LIKE UPPER('%".trim($keyw)."%') OR UPPER(d.nama_brg) LIKE UPPER('%".trim($keyw)."%'))
                                        ORDER BY d.nama_brg";
	}
    // echo "<pre>$sql</pre>";
//    $base->db->debug =true;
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
    $p->show_page_num = true;
    $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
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
        $tpl->assign('row',"<tr><td colspan='16'>".$base->getLang('Data tidak ditemukan')."</td></tr>"); 
        
    $no=1*$arr['row']*$base->kcfg['maxnum'];
    $id=0;

    $arr_sat_kecil = array();
    $rs_sat_kecil = $base->dbQuery("SELECT kode_brg, kode_satuan, isikecil
	FROM (
   		SELECT *,ROW_NUMBER() OVER (PARTITION BY kode_brg ORDER BY isikecil ASC) AS rn
    		FROM barang_satuan
    		WHERE kode_brg IN (
    			$sql_kode_barang
    		)
      		AND is_aktif IS TRUE
	) t
	WHERE rn = 1");
    while(!$rs_sat_kecil->EOF){
	$datana = array(
		'kode_satuan' => $rs_sat_kecil->fields['kode_satuan'],
		'isikecil' => $rs_sat_kecil->fields['isikecil'],
	);
	$arr_sat_kecil[$rs_sat_kecil->fields['kode_brg']] = $datana;
   	$rs_sat_kecil->moveNext();
    }

    while ((!$rs->EOF) AND ($asalbarang=='pr'))
    {
        $jum_app   = $rs->fields['jumlah_app'];
        $jum_telah = $rs->fields['jumlah_po'];
		    $jum_belum = $rs->fields['jumlah_app'] - $rs->fields['jumlah_po'];
        
        $curr_rate = floatval($curr_rate);
        
        $harga_curr = floatval($rs->fields['harga'])/$curr_rate;
        $disc = (floatval($rs->fields['diskon'])/floatval($rs->fields['harga'])) *100;
        $diskon = floatval($rs->fields['diskon'])/$curr_rate;
        $no++;
        if($is_log=='f'){
          $nonform='';
          if($rs->fields['is_oot']=='f' && $rs->fields['is_askes']=='f'){
            //sfii
            // $nonform="style='background-color: #58a1d6;'";
            $nonform="style='background-color: #58a1d6;'";
          }
        }
        //sfii
        if($rs->fields['status_item'] == '1'){
          $status_item = 'CITO';
        }else if($rs->fields['status_item'] == '2'){
          $status_item = 'Reguler';
        } else{
          $status_item = '';
        }

        if($rs->fields['is_fixed_asset'] == 't'){
          $asset_txt = '<font style="color:red;font-weight:bold"> [Barang Asset] </font>';
        }else{
          $asset_txt = '';
        }

	if($arr_sat_kecil[$rs->fields['kode_brg']]){
		$ini_kode_satuan = $arr_sat_kecil[$rs->fields['kode_brg']]['kode_satuan'];
		$ini_isi_kecil = $arr_sat_kecil[$rs->fields['kode_brg']]['isikecil'];
	} else {
		$rs_sat_kecil = $base->dbQuery("SELECT kode_satuan, isikecil FROM barang_satuan WHERE kode_brg = '".$rs->fields['kode_brg']."' and is_aktif iS TRUE ORDER BY isikecil ASC LIMIT 1");
		$ini_kode_satuan = $rs_sat_kecil->fields['kode_satuan'];
		$ini_isi_kecil = $rs_sat_kecil->fields['isikecil'];
	}

    		$tpl->AssignDynamic('row', array(
                'VNO'              => $no,
                'VID'              => $id,
                'VSTYLE'           => $nonform,
                'ASSET_TEXT'       => $asset_txt,
                'VIS_FIXED_ASSET'  => $rs->fields['is_fixed_asset'],
                'KDSUPP'           => $rs->fields['kode_supp_app'],
                'KDSUP'            => $rs->fields['apidd'],
                'VAPIDD'           => $rs->fields['apidd'], 
    			       'VNOPR'		       => $rs->fields['nomorpr_d'],
                'VKONSINYASI'      => $rs->fields['konsinyasi'], 
                'VNONFORM'         => $rs->fields['is_oot'], 
                'VIS_ASKES'        => $rs->fields['is_askes'], 
                'VTGL'             => ($rs->fields['approval_date']=='')?'':date('d-m-Y',strtotime($rs->fields['approval_date'])),
    			       'VKODE_BRG'       => $rs->fields['kode_brg'],

                 //sfii
                 // 'VITEM'           => $rs->fields['nama_brg'],
    			       'VITEM'  	       => $rs->fields['nama_brg'] .'  ('.$status_item.')',
                 // 'style_statusitem' => ($rs->fields['status_item'] == '1') ? 'style="color: rgb(109, 251, 23) ! important;"' :'',
                 'style_statusitem' => ($rs->fields['status_item'] == '1') ? 'style="background-color: #f18896 ! important;"' :'',

                'VKODE_SAT'	       => $rs->fields['kode_satuan'],
    			       'VJML_APP'	       => ($jum_app=='')?0:$jum_app,
    			       'VJML_TELAH_ORDER' => ($jum_telah=='')?0:$jum_telah,
    			       'JML_BELUM_ORDER'  => $jum_belum,
    			       'VHARGA' 	       => $rs->fields['harga'],
                'VHARGA_CURR'      => $harga_curr,
                //'VDISC'            => $rs->fields['disc_persen_app'],//number_format($disc,2,'.',''),
    	           'VDISC'            => (($rs->fields['diskon'] !=0) && ($rs->fields['disc_persen_app'] ==0))? number_format($disc,2,'.','') : $rs->fields['disc_persen_app'],//edit icep
                'VDISKON_CURR'     => $diskon,   
                'VDISKON_RP'       => $rs->fields['diskon'], 
                'VSUPP'       => $rs->fields['nama_supp'], 
                'VDUEDATE'    => $rs->fields['duedate'],
                'VPRTYPE'          => $rs->fields['pr_type'] == 'bayangan' ? 'PR Bayangan' : 'Master Data', // is_bayangan
                'VTYPE'            => $rs->fields['pr_type'], // is_bayangan
								'VSATKECIL'        => $ini_kode_satuan, //$rs_sat_kecil->fields['kode_satuan'],
				        'VSATKECIL_JML'    => $ini_isi_kecil, //$rs_sat_kecil->fields['isikecil'], 
								'VKONVERS'  => $this->get_list_satuan($base, $rs->fields['kode_brg']),
                'VKETERANGAN' 		=> nl2br($rs->fields['keterangan']),
    		));
  
        $id++;
    		$tpl->parseConcatDynamic('row');
    		$rs->moveNext();
    }

    if ($rs->EOF) 
        $tpl->assign('listTanpaPR',"<tr><td colspan='5'>".$base->getLang('Data tidak ditemukan')."</td></tr>");
        
        while ((!$rs->EOF) AND ($asalbarang!='pr'))
        {
    		$kode_satuan = "<select name='kode_satuan_non' id='kode_satuan_non' class='textbox'>";
            $all_satuan = explode(' ',trim($rs->fields['allsatuan']));
          
            foreach($all_satuan as $key=>$value)
            {
                if(trim($value)==trim($rs->fields['kode_satuan']))
                    $kode_satuan .="<option value='".$value."' selected='selected'>".$value."</option>";
                else
                    $kode_satuan .="<option value='".$value."'>".$value."</option>";
            }
            $kode_satuan .= "</select>";
            $harga_curr = floatval($rs->fields['harga'])/ floatval($curr_rate);
            $no++;
            $tpl->AssignDynamic('listTanpaPR', array(
    			'VNO'		  => $no,
                'VID'         => $id,
                'VKONSINYASI' => $rs->fields['konsinyasi'],
    			'VKODE_BRG'	  => $rs->fields['kode_brg'],
    			'VITEM'  	  => $rs->fields['nama_brg'],
                'VSAT'   	  => $kode_satuan,
                'VKODE_SATUAN'=> $rs->fields['kode_satuan'],
    			'VHARGA' 	  => $rs->fields['harga'],
                'VHARGA_CURR' => $harga_curr,
    			'VDISCNPR'=>$rs->fields['diskon'],
          'VDUEDATE'    => $rs->fields['duedate'],
    		));
    		$id++;
            $tpl->parseConcatDynamic('listTanpaPR');
    		$rs->moveNext();
    }
	
      //cek pembuatan PO boleh tanpa PR
    $is_PR = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='po_tanpa_pr'");
    $disable ='';
    if($is_PR=='t')
    {
        if(($this->get_var('act')=='acteditPO') AND ($this->get_var('tombol_edit')=='yes'))
        {
        $cbPR = "<select name='asalbarang' disabled='disabled'>
                   <option value='po' {VSEL1}>PR</option>
                   <option value='nonpo' {VSEL2}>Tanpa PR</option>
                 </select>";
        $disable ="disabled='disabled'";
        }
        else
        {
        $cbPR = "<select name='asalbarang'>
                   <option value='po' {VSEL1}>PR</option>
                   <option value='nonpo' {VSEL2}>Tanpa PR</option>
                 </select>";    
        }
    }
    else
    {
        $cbPR = "<select name='asalBarang'>
                   <option value='po' selected='selected'>PO</option>
                 </select>";
    }
    
    $sql = "(SELECT 'ALL' AS nama_supp, '' AS kode_supp)
            UNION ALL
            (SELECT nama_supp, kode_supp FROM mst_supplier WHERE COALESCE(is_aktif, 'f') = 't' ORDER BY nama_supp)";
            // $this->myPrint_r($sql);
	   $rs  = $base->dbquery($sql);
    
    if($is_log=='t')
        $sql_gol  = "(SELECT 'ALL' AS golongan, '-1' AS kode_golongan) UNION ALL (SELECT golongan, kode_golongan FROM mst_golongan WHERE is_log='t' ORDER BY golongan)";
    else
        $sql_gol  = "(SELECT 'ALL' AS golongan, '-1' AS kode_golongan) UNION ALL (SELECT golongan, kode_golongan FROM mst_golongan WHERE is_log='f' OR is_log IS NULL ORDER BY golongan)";
    
    
    $rs_kel = $base->dbQuery("(SELECT 'ALL' AS nama_kel, '-1' AS kel_brg) UNION ALL (SELECT kel_brg AS nama_kel, kel_brg  FROM mst_kel_brg WHERE is_log = '{$is_log}' ORDER BY kel_brg)");

    $rs_gol = $base->dbQuery($sql_gol);

    $rs_tipe = $base->dbQuery("SELECT 'Umum' as name, 1 as id UNION SELECT 'Asset' as name, 2 as id ORDER BY id ASC ");
    $cb_tipe = $rs_tipe->getMenu2('tipe_logistik',$this->get_var('tipe_logistik', $tipe_logistik),true,false,0,'class="textbox"');
    $disp_log = '';
    if($is_log=='f'){
    $disp_log = 'none';

      // $ketnon='<div><input type="" name="" style="background-color: #58a1d6;border: none;width: 20px;height: 20px;margin: 10px;" disabled="true">Non Formularium RS</b></div>
      // ';
      $ketnon='<div><input type="" name="" style="background-color: #58a1d6;border: none;width: 20px;height: 20px;margin: 10px;" disabled="true">Non Formularium RS</b></div>
      ';
    }

       $sql_ket_barang = "SELECT 'Barang Cito' AS nama, '1' AS id
       		   UNION ALL
       		   SELECT 'Konsinyasi' AS nama, '2' AS id
       		   UNION ALL
       		   SELECT 'Beli Putus (Pembelian Normal)' AS nama, '3' AS id";
	   $rs_ket_barang  = $base->dbquery($sql_ket_barang);
	   $rs_ket_barang2  = $base->dbquery($sql_ket_barang);

	   $tpl->assign(array(
        'Asal Barang' => $base->getLang('Asal Barang'),
        'Nama Item' => $base->getLang('Nama Item'),
        'Tanpa PR'  => $base->getLang('Tanpa PR'),
        'Pilih'     => $base->getLang('Pilih'),
        'Proses'    => $base->getLang('Proses'),
        'Tutup'     => $base->getLang('Tutup'),
        'HIDE1'     => ($asalbarang=='pr')?"":"style='display: none;'",
        'HIDE2'     => ($asalbarang=='pr')?"style='display: none;'":"",
        'VSEL1'     => ($asalbarang=='pr')?"selected='selected'":"",
        'VSEL2'     => ($asalbarang=='pr')?"":"selected='selected'",
		    'asalbarang'=> $asalbarang,
        'VKETNON'   => $ketnon,
        'VCURR_RATE'=> $curr_rate,
        'Golongan'  => $base->getLang('Golongan'),
        'NONESTATUS'=> $asalbarang=='pr'?'':'none',
		    'VKEYW'		=> $keyw,
        'IS_LOG'    => $is_log,
        // sfii tambah id="newk_id"
        'VCB_SUPP'  => $rs->getMenu2('kode_supp', $this->get_var('kode_supp', $kode_supp),false,false,0,'class="textbox" id="newk_id" onchange="document.getElementById(\'frm\').submit();"'),
        'VCB_GOL'   => $rs_gol->getMenu2('kode_golongan',$this->get_var('kode_golongan', $kode_golongan),false,false,0,'class="textbox" onchange="document.getElementById(\'frm\').submit();"'),  
        'VCB_KEL'   => $rs_kel->getMenu2('kel_brg',$this->get_var('kel_brg', $kel_brg),false,false,0,'class="textbox" onchange="document.getElementById(\'frm\').submit();"'),
        'VCMB_KET_BARANG'   => $rs_ket_barang->getMenu2('tipe_barang[]',$this->get_var('ket_brg', $ket_brg),false,false,0,'class="textbox"'),
        'VCMB_KET_BARANG2'   => $rs_ket_barang2->getMenu2('tipe_barang2[]',$this->get_var('ket_brg', $ket_brg),false,false,0,'class="textbox"'),
      'VNOPR'   => $nopr,
        'No PR'     => $base->getLang('No PR'),
        'VIS_MULTI' => $is_multi,
        'VIS_INPATIENT' => $is_inpatient,
        'VCB_TIPE' => $cb_tipe,
        'DISP_LOG' => $disp_log,
        'VIS_ASET' => $is_aset,
        'DISP_NO_ACTION' => $this->get_var('no_action') == 't' ? 'hidden' : '',
    ));
	
    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_act_pesanPO($base)/*{{{*/
  { 
     # if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

  $u = new User($base,'auth');
  $u->Q['cmd'] = 'pesan';
  $u->Q['mod'] = 'farmasi_purchasing';
  $u->sub_auth($base);
    unset($record);
    $apidd        = $this->get_var('apidd');
    $nopr_d       = $this->get_var('nopr_d');
    $kode_brg     = $this->get_var('kode_brg');
    $nama_brg	  = $this->get_var('nama_brg');
    $kode_satuan  = $this->get_var('kode_satuan');
    $is_po_turunan = ($this->get_var('is_po_turunan')=='yes') ? 't':'';
    $jumlah       = $this->get_var('jumlah');
    $harga_awal   = $this->get_var('harga_rp_asli');
    $harga_satuan = $this->get_var('harga_rp');
    $harga_curr   = $this->get_var('harga_curr');
    $discount     = $this->get_var('discount');
    $diskonrp     = $this->get_var('diskon_rp');
	$subtot_rp    = $this->get_var('subtotal_rp');
    $diskon_final = $this->get_var('diskon_final',0);
    $ppn          = $this->get_var('ppn',0);
    $ppn_rp       = $this->get_var('ppn_rp',0);     
    $ongkir       = $this->get_var('ongkir',0);     
    $gcid         = $this->get_var('gcid',1);
    $curr_rate    = $this->get_var('curr_rate',1);
    $po_id_turunan = $this->get_var('po_id');
	$lodid	      = $this->get_var('lodid');
    $is_log       = $this->get_var('is_log');
    $is_lab       = $this->get_var('is_lab','f');
    $kode_spbgb_turunan = $this->get_var('kode_spbgb');
	$jnspo		  = $this->get_var('jnspo');
	$pic_terima   = $this->get_var('picterima','-');
    $coid         = $base->dbGetOne("SELECT coid FROM mst_supplier WHERE kode_supp='".$this->get_var('kode_supp')."'");
    $alamat_pengiriman       = $this->get_var('alamat','-');
    $record       = array();
    $barang_turunan = $this->get_var('barang_turunan');
    $tipe_barang = $this->get_var('tipe_barang');
    $tipe_barang = $this->get_var('tipe_barang');
    $tipe_po_ppgos = $this->get_var('tipe_po_ppgos');

    $is_inpatient = $this->get_var('is_inpatient');
    $is_aset = $this->get_var('is_aset', 'f');
   
    if(is_array($this->get_var('kode_brg')))
    {

      #GET KODE_PO TURUNAN 
         $id_turunan = '';
       if($is_po_turunan == 't')
       {
         $id_turunan = $base->dbGetone("SELECT count(*) FROM spb_gudang_besar WHERE lower(kode_spbgb) like lower('%".$kode_spbgb_turunan."%') and is_po_turunan = 't'")+1;

         if($id_turunan < 10)
         {
           $id_turunan = '-00'.$id_turunan;
         }
         elseif($id_turunan < 100)
         {
          $id_turunan = '-0'.$id_turunan;
         }
         else
         {
           $id_turunan = '-'.$id_turunan;
         }


       }



        $jnspo                      = $this->get_var('jnspo');
   //     if($is_aset=='t'){
 //        $jnspo = 'Logistic Asset';
//        }
    		$record['kode_spbgb']       = ($is_log != 't') 
          ? $base->dbGetOne("select get_next_kodespbgb('{$jnspo}','".date('Y-m-d H:i:s',strtotime($this->get_var('tgl1')))."', '$is_inpatient')")
          : $base->dbGetOne("select get_next_kodespbgb('{$jnspo}','".date('Y-m-d H:i:s',strtotime($this->get_var('tgl1')))."')");
       		$kode_spbgb_new = $record['kode_spbgb'];
    		$record['po_id']            = $base->dbGetOne("select nextval('spb_gudang_besar_po_id_seq')");
    		$record['keterangan']       = $this->get_var('keterangan');
    		$record['kode_supp']        = $this->get_var('kode_supp');
    		$record['vendor_quotation'] = $this->get_var('vqn'); # ??? Ga jelas
    		$record['projectcode']      = $this->get_var('projectcode'); # ??? Ga jelas
    		$record['term']             = ($this->get_var('term')=='')?$this->get_var('term_free'):$this->get_var('term');
    		$record['totalall']         = $this->get_var('totalall');
    		$record['keterangan_pr']    = $this->get_var('keteranganPR');
        $record['create_id']        = $_SESSION['userdata']->pid;
        $record['modify_id']        = $_SESSION['userdata']->pid;
        $record['tgl_spbgb']        = $this->get_var('tgl1');
		    $record['request_ddate']    = ($this->get_var('tgl2')=='')?"":date('Y-m-d',strtotime($this->get_var('tgl2')));
        $record['petugas_peminta']  = trim(sprintf("%99s",$_SESSION['userdata']->real_name));
        $record['ppn']              = $ppn_rp;
        $record['ongkir']              = $ongkir;
        $record['is_po_turunan']    = $is_po_turunan;
        $record['id_turunan']       = ($is_po_turunan == 't') ? $po_id_turunan: '';
        $record['gcid']             = $gcid;
        $record['curr_rate']        = $curr_rate;
		    $record['vendor_invoice']   = ''; // ???
        $record['kode_gk']          = ($is_log == 't') ? 2 : (($is_inpatient == 't') ? 1 : 93);
		    $record['pic_terima']       = $pic_terima;
    	  $record['alamat_pengiriman']= $alamat_pengiriman;      
        $record['is_lab']           = $is_lab;
        $record['diskon_final']     = $diskon_final;
        $record['is_inpatient']     = $is_inpatient ?: 'null';
        $record['is_aset']     = $is_aset ?: 'null';
        $record['ppgos_tipe_po'] = $tipe_po_ppgos;
		
      
		
        $sql = "SELECT * FROM spb_gudang_besar WHERE 1=2";
        $rs  = $base->dbquery($sql);
        
        $sql = $base->db->getInsertSQL($rs,$record);
        $base->kcfg['soft_error'] = true;
        
        $base->db->beginTrans();

        $ok = $base->dbquery($sql);
        
        if($is_lab=='t')
        {
            $sql="INSERT INTO gl_trans(gttid, description, modify_id, create_id, trans_date, 
                                      gcid, curr_rate, is_posted, kode_gk, coid, reff_name, other_value,other_id) 
    		                          VALUES 
                                      (5,'".$this->get_var('keterangan')."',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",'".$this->get_var('tgl1')."',".$gcid.",".$curr_rate.",FALSE,null,".$coid.",'".$record['kode_spbgb']."',".$ppn_rp.",1)";
            if($ok)
    		  $ok=$base->dbQuery($sql);
              
            $coaid=$base->dbGetOne("SELECT coaid FROM gl_coa where default_account='NOTINVOICEDRECEIPTS_ACCT'");
            
            $gltid   = $base->dbGetOne("SELECT currval('gl_trans_gltid_seq')");
            $coa_lab = $base->dbGetOne("SELECT coa_inv FROM mst_kel_brg WHERE kel_brg='PEMERIKSAAN LAB KE LUAR'");
            $tot_credit = 0;
        }

	$kel_brgs = array();
	$kode_brg_str = "'" . implode("', '", $kode_brg) . "'";
	$barangs = $base->dbQuery("SELECT kel_brg, kode_brg FROM mst_barang WHERE kode_brg IN ($kode_brg_str)");
	while(!$barangs->EOF){
		$kel_brgs[$barangs->fields['kode_brg']] = $barangs->fields['kel_brg'];
		$barangs->moveNext();
	}

	$user = $base->dbQuery("SELECT pid, name_real FROM person WHERE pid = ".$this->S['userdata']->pid);

        foreach($kode_brg as $id=>$value)
        {
          if (!$ok) break;
		



          $po_id    	= $record['po_id'];
          $tipe_barang[$id] = $tipe_barang[$id] ? $tipe_barang[$id] : 'null';


          if($is_po_turunan == 't') # DELETE KODE_BRG DARI PO SEBELUMNYA
          { 
                 $kode_ba = explode(',',$this->get_var('barang_turunan'));

                $add_brga = '';
                $koma = '';
                foreach ($kode_ba as $c => $d) {
                    if($c > 0)$koma=',';
                    $add_brga .= $koma."'".$d."'";
                }
                $jml_ter = $this->get_var('jum_terima',array());
                if($jml_ter[$id] <= 0)
                {
                   $base->dbQuery("DELETE FROM spb_gudang_besar_d WHERE po_id='".$po_id_turunan."' AND kode_brg = '".$kode_brg[$id]."'");
                }
                else
                {
                  $base->dbQuery("UPDATE spb_gudang_besar_d SET turunan_to = '".$record['po_id']."' WHERE kode_brg = '".$kode_brg[$id]."' AND po_id = ".$po_id_turunan);
                }
          }

          $kode_spbgb_d = $base->dbGetOne("SELECT nextval('spb_gudang_besar_d_kode_spbgb_d_seq')");
          $disc         = ($discount[$id]=='')?0:$discount[$id];
          $diskon_rp    = ($diskonrp[$id]=='')?0:$diskonrp[$id];  
          $lodid_lab    = ($lodid[$id]=='' || $lodid[$id]=='undefined')?'null':$lodid[$id];
          $kode_pabrik  = $base->dbGetone("SELECT kode_pabrik from mst_barang where kode_brg='".$kode_brg[$id]."'");// insert kode pabrik juga, permintaan kang ervil - add by isal
          //echo $kode_pabrik;
					if($nopr_d[$id]){
            $noregnya = $base->dbGetOne("SELECT d.kode_reg||'-'||d.no_reg FROM spb_gudang_kecil_d a JOIN spb_gudang_kecil b ON (a.kode_po = b.kode_po) JOIN transaksi c ON (b.kode_trans = c.kode_trans) JOIN regpatient d ON (c.noreg = d.regpid) WHERE a.kode_spbgk_d = '".$nopr_d[$id]."'");
          }

	  # mengambil ke harga PR nya
          # karna ada kemgunkinan perubahan harga di validasi
          # jika harga pr nya 4000 dan ketika validasi dirubah jadi 5000 maka akan tetap mengambil ke 4000
          $harga_pr = $base->dbGetOne("SELECT harga_dasar FROM spb_gudang_kecil_d WHERE kode_spbgk_d = '".$nopr_d[$id]."'");

	  $gltid_new = "null";
	  if($kel_brgs[$kode_brg[$id]] === 'KONSINYASI' && $harga_pr != $harga_satuan[$id]){
	  	$gltid_new  = $base->dbgetone("SELECT nextval('gl_trans_gltid_seq')");
	  }

          $sql = "INSERT INTO spb_gudang_besar_d 
                        (kode_spbgb_d, po_id, apidd, nomorpr_d, kode_brg, kode_satuan, 
                         banyak, harga_awal, harga_satuan, harga_satuan_curr, 
                         discount, discount_rp, subtot, ppn, ppnrp, ongkir, gcid, curr_rate,lodid,tipe_barang,kode_pabrik,no_reg, gltid)
                  VALUES(".$kode_spbgb_d.",".$po_id.",".$apidd[$id].",'".$nopr_d[$id]."','".$kode_brg[$id]."','".$kode_satuan[$id]."',
                         ".$jumlah[$id].",".$harga_awal[$id].",".$harga_satuan[$id].",".$harga_curr[$id].",
                         ".$disc.",".$diskon_rp.",".$subtot_rp[$id].",".$ppn.",".$ppn_rp.",".$ongkir.",".$gcid.",".$curr_rate.",".$lodid_lab.",".$tipe_barang[$id].",'".$kode_pabrik."','".$noregnya."',$gltid_new)";
          $ok  = $base->dbquery($sql);

	  # PF-210729-TC84355
	  # kalo barang konsinyasi dan ada perubahan harga maka buat jurnal selisih
	  if($ok && $gltid_new != "null" && $kel_brgs[$kode_brg[$id]] === 'KONSINYASI' && $harga_pr != $harga_satuan[$id]){
		$rec_gl['gltid'] = $gltid_new;
		$rec_gl['gttid'] = 90;
		$rec_gl['create_id'] = $user->fields['pid'];
		$rec_gl['modify_id'] = $user->fields['pid'];
		$rec_gl['is_posted'] = 't';
		$rec_gl['description'] = 'Koreksi Jurnal Konsinyasi, '.$kode_spbgb_new.', '.$nama_brg[$id].' PS: '.$user->fields['name_real'];

		$rs_gl = $base->dbQuery("SELECT * FROM gl_trans WHERE gltid = $gltid_new");
		$sql_gl = $base->db->getInsertSQL($rs_gl,$rec_gl);
	  	$ok = $base->dbQuery($sql_gl);

		$rs_gld = $base->dbQuery("SELECT * FROM gl_transdetail WHERE 1=2");
		$rec_gld['gltid'] = $gltid_new;
		$rec_gld['gttid'] = 90;
		$rec_gld['coaid'] = 6129;
		$rec_gld['create_id'] = $user->fields['pid'];
		$rec_gld['modify_id'] = $user->fields['pid'];
		$rec_gld['kode_brg'] = $kode_brg[$id];
		$rec_gld['vol'] = $jumlah[$id];
		$rec_gld['kode_gk'] = ($is_log == 't') ? 2 : (($is_inpatient == 't') ? 1 : 93);
		$rec_gld['detailnote'] = 'Koreksi Jurnal Konsinyasi, '.$kode_spbgb_new.', '.$nama_brg[$id].' BRG#'.$kode_brg[$id];

		$rec_gld2 = $rec_gld;
		$rec_gld2['coaid'] = 5587;

		$selisih = abs($harga_satuan[$id] - $harga_pr) * $jumlah[$id];

		# kalo kenaikan
		if($harga_satuan[$id] > $harga_pr){
			$rec_gld['debet'] = $selisih;
			$rec_gld['credit'] = 0;

			$rec_gld2['debet'] = 0;
			$rec_gld2['credit'] = $selisih;
		} else if($harga_satuan[$id] < $harga_pr){
			$rec_gld['debet'] = 0;
                        $rec_gld['credit'] = $selisih;

                        $rec_gld2['debet'] = $selisih;
                        $rec_gld2['credit'] = 0;
		}

		$rec_gld['debet_curr'] = $rec_gld['debet'];
		$rec_gld['credit_curr'] = $rec_gld['credit'];
		$rec_gld2['debet_curr'] = $rec_gld2['debet'];
                $rec_gld2['credit_curr'] = $rec_gld2['credit'];

		$sqli_gld = $base->db->getInsertSQL($rs_gld, $rec_gld);
		$ok = $base->dbQuery($sqli_gld);

		$sqli_gld = $base->db->getInsertSQL($rs_gld, $rec_gld2);
                $ok = $base->dbQuery($sqli_gld);

		# update hna
		$ppn_hna = $harga_satuan[$id] * 0.11;
		$ok = $base->dbQuery("UPDATE mst_barang SET harga_beli = ".$harga_satuan[$id].", hna = ".($harga_satuan[$id] + $ppn_hna)." WHERE kode_brg = '".$kode_brg[$id]."'");

		# update harga jual [semua kelas, semua group tarif] periode terakhir
		$update_harga_jual = $this->_update_harga_jual_all($base, $kode_brg[$id], $harga_satuan[$id] + $ppn_hna);
		$ok = $update_harga_jual['ok'];
		if(!$ok){
			die("<script language='javascript'>
                                                window.alert('".$update_harga_jual['message']."');
						history.back();
                                        </script>");
		}
	  }
				
	//				if($harga_awal[$id] != $harga_satuan[$id]){
						$get_satuan_kecil = $base->dbGetOne("SELECT kode_satuan FROM mst_barang WHERE kode_brg = '".$kode_brg[$id]."'");
						if($get_satuan_kecil != $kode_satuan[$id]){
            	$get_harga_kecil = $base->dbGetOne("SELECT SUM( ".$harga_satuan[$id]." / isikecil)  FROM barang_satuan WHERE kode_brg = '".$kode_brg[$id]."' AND kode_satuan = '".$kode_satuan[$id]."' ");
						}else{
							$get_harga_kecil = $base->dbGetOne("SELECT SUM( ".$harga_satuan[$id]." * isikecil ) FROM barang_satuan WHERE kode_brg = '".$kode_brg[$id]."' AND kode_satuan = '".$kode_satuan[$id]."' ");
						}
            $get_harga_supp = $base->dbGetOne("SELECT harga FROM obatsupplier WHERE kode_brg = '".$kode_brg[$id]."' AND kode_supp  = '".$this->get_var('kode_supp')."' ");
            $harga_kecil = round($get_harga_kecil);

            if($ok){
//							$harga_kecil = str_replace('.','',$harga_kecil);
//							$harga_kecil = str_replace(',','.',$harga_kecil);
              $oks = $base->dbQuery("UPDATE obatsupplier SET harga = ".$harga_kecil.",disc_persen=".$disc." WHERE kode_supp = '".$this->get_var('kode_supp')."' AND kode_brg = '".$kode_brg[$id]."' ");


              //$personop = $base->dbGetOne("SELECT persenop FROM mst_barang WHERE kode_brg  = '".$kode_brg[$id]."'");
              //$hna = $harga_kecil + (($harga_kecil*$personop)/100);
              //$hna = round($hna);
//              echo $hna."<br>";
              //$ok2 = $base->dbQuery("UPDATE mst_barang SET harga_dasar = ".round($harga_kecil).",harga_beli =".round($harga_kecil).",hna = ".$hna." WHERE kode_brg = '".$kode_brg[$id]."' ");
            }
  //          echo $harga_kecil." || ".$get_harga_supp;
//          }	

          if($ok)
          {
                $sqlu = "UPDATE approval_proses_d SET jumlah_order_po=jumlah_order_po+".$jumlah[$id]." 
                         WHERE nomorpr_d='".$nopr_d[$id]."'";
                $ok = $base->dbquery($sqlu);  
          } 		
          
          if($is_lab=='t')
          {
              $sql="INSERT INTO gl_transdetail 
    					  (gltid,gttid ,coaid ,vol ,kode_satuan ,debet ,debet_curr, curr_rate, detailnote ,modify_id,create_id ,trans_date ,gcid ,kode_brg ,
    					   coid ,other_reff_code,other_id,other_value,gttid_sub_type, reff_date) 
    					  VALUES 
    					  (".$gltid.",5,".$coa_lab.",".$jumlah[$id].",'".$kode_satuan[$id]."',".$subtot_rp[$id].",".$subtot_rp[$id].",".$curr_rate.",
                          'GRN PO#".$record['kode_spbgb']." Laboratory Param#".$kode_brg[$id]." ".$nama_brg[$id]." ".$jumlah[$id]." ".$kode_satuan[$id]." @ ".$curr." ".$harga_curr[$id]."',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",'".$this->get_var('tgl1')."','".$gcid."','".$kode_brg[$id]."',
    					  ".$coid.",'".$record['kode_spbgb']."',1,".$diskon_rp.",'','".$this->get_var('tgl1')."')";
              $tot_credit = $tot_credit + $subtot_rp[$id];
              
              if($ok)
                  $ok=$base->dbQuery($sql);
          }
        }
        
        if($is_lab=='t')
        {
            $sql="INSERT INTO gl_transdetail(gltid, gttid, coaid, credit, credit_curr, detailnote, 
                                         modify_id, create_id, trans_date, gcid, curr_rate, coid, other_reff_code, other_id) 
    		      VALUES (".$gltid.",5 , ".$coaid.",".$tot_credit." ,".$tot_credit." ,'GRN PO#".$record['kode_spbgb']." Laboratory' ,
                          ".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid." , '".$this->get_var('tgl1')."', '".$gcid."', '".$curr_rate."',".$coid.",'".$record['kode_spbgb']."',1)";
          
            if($ok)        
    	       $ok=$base->dbQuery($sql);
            
            if($ok)
            {
    			$sql="UPDATE gl_trans SET is_posted=TRUE WHERE gltid=".$gltid;
    			$ok=$base->dbQuery($sql);
    		}
        }
        
       
	if($base->db->debug==true)
	{
	    $base->db->rollbackTrans();
	     die("DEBUG");
	}
        if ($ok)
        {
          $base->db->commitTrans();
          //$base->db->rollbackTrans();
					echo "<script language='javascript'>
						window.alert('Pembuatan PO Berhasil');
						location.replace('?mod=farmasi_purchasing&cmd=list_po&is_log=$is_log&is_inpatient=$is_inpatient&is_aset=$is_aset&is_lab=$is_lab');
					</script>"; 
					/* if($jnspo=='Laboratory')
					{
						echo "<script language='javascript'>
												window.alert('Pembuatan PO Berhasil');
												if(window.confirm('Print PO ?'))
														window.open('cetak.php?mod=print_po_rev&cmd=print_po&kode_spbgb=".$record['kode_spbgb']."&is_log=$is_log&is_inpatient=$is_inpatient&is_aset=$is_aset','Window1','menubar=no,,,toolbar=no,scrollbars=yes');
												location.replace('?mod=farmasi_purchasing&cmd=list_po&is_log=f&is_inpatient=$is_inpatient&is_aset=$is_aset&is_lab=t');         
										</script>"; 
					}
					else if($jnspo=='Logistic')
					{
						echo "<script language='javascript'>
												window.alert('Pembuatan PO Berhasil');
												if(window.confirm('Print PO ?'))
														window.open('cetak.php?mod=print_po_rev&cmd=print_po&kode_spbgb=".$record['kode_spbgb']."&is_log=$is_log&is_inpatient=$is_inpatient&is_aset=$is_aset','Window1','menubar=no,,,toolbar=no,scrollbars=yes');
												location.replace('?mod=farmasi_purchasing&cmd=list_po&is_log=t&is_inpatient=$is_inpatient&is_aset=$is_aset&is_lab=f');         
										</script>"; 
					}
					elseif($is_po_turunan == 't')
					{
							echo "<script language='javascript'>
												window.alert('Pembuatan PO Turunan Berhasil');
												if(window.confirm('Print PO ?'))
														window.open('cetak.php?mod=print_po_rev&cmd=print_po&kode_spbgb=".$record['kode_spbgb']."&is_log=$is_log&is_inpatient=$is_inpatient&is_aset=$is_aset','Window1','menubar=no,,,toolbar=no,scrollbars=yes');
												window.opener.location.reload();window.close();
															 
										</script>"; 
					}
					else
					{
						echo "<script language='javascript'>
												window.alert('Pembuatan PO Berhasil');
												if(window.confirm('Print PO ?'))
														window.open('cetak.php?mod=print_po_rev&cmd=print_po&kode_spbgb=".$record['kode_spbgb']."&is_log=$is_log&is_inpatient=$is_inpatient&is_aset=$is_aset','Window1','menubar=no,,,toolbar=no,scrollbars=yes');
												location.replace('?mod=farmasi_purchasing&cmd=list_po&is_log=$is_log&is_inpatient=$is_inpatient&is_aset=$is_aset');         
										</script>"; 
					} */
                   
        }
        else
        {
          $this->page_msg = str_replace("\n","",addslashes("Error: ".$base->db->errorMsg()." $sql"));
          $base->db->rollbackTrans();
					if($jnspo=='Laboratory')
					{
						echo "<script language='javascript'>
								window.alert('Pembuatan PO Gagal ...!!!');
								location.replace('?mod=farmasi_purchasing&cmd=pesanPO&act=act_pesanPO&is_log=f&is_inpatient=$is_inpatient&is_aset=$is_aset&is_lab=t');         
							</script>";
					}
					else if($jnspo=='Logistic')
					{
						echo "<script language='javascript'>
								window.alert('Pembuatan PO Gagal ...!!!');
								location.replace('?mod=farmasi_purchasing&cmd=pesanPO&act=act_pesanPO&is_log=t&is_inpatient=$is_inpatient&is_aset=$is_aset&is_lab=f');         
							</script>";
					}
					else
					{
						echo "<script language='javascript'>
								window.alert('Pembuatan PO Gagal ...!!!');
								location.replace('?mod=farmasi_purchasing&cmd=pesanPO&act=act_pesanPO&is_log=$is_log&is_inpatient=$is_inpatient&is_aset=$is_aset');         
							</script>";
					}
        }
        
    }
    else
    {
        echo "<script language='javascript'>
                    window.alert('Data PO belum diisi...!!!');  
                    location.replace('?mod=farmasi_purchasing&cmd=pesanPO&act=act_pesanPO&is_log=$is_log&is_inpatient=$is_inpatient&is_aset=$is_aset');
              </script>";
        return $this->sub_pesanPO($base);
    }
    
    $this->tpl = $tpl;
      
  }/*}}}*/
    
  function _CreateNoPo($base, $jnspo='PHARMACY')
  {
		if($jnspo=='PHARMACY') $kodepo = '/BWCH/PHAR/PO/';
		elseif($jnspo=='ALKES') $kodepo = '/BWCH/ALKES/PO/';
		else $kodepo = '/BWCH/PO/';
		
		$bln = date('m');
		$thn = date('Y');
		if($bln=='01') $bulan = 'I';
		elseif($bln=='02') $bulan = 'II';
		elseif($bln=='03') $bulan = 'III';
		elseif($bln=='04') $bulan = 'IV';
		elseif($bln=='05') $bulan = 'V';
		elseif($bln=='06') $bulan = 'VI';
		elseif($bln=='07') $bulan = 'VII';
		elseif($bln=='08') $bulan = 'VIII';
		elseif($bln=='09') $bulan = 'IX';
		elseif($bln=='10') $bulan = 'X';
		elseif($bln=='11') $bulan = 'XI';
		else $bulan = 'XII';
		
		$kodepo .= $bulan.'/'.$thn;
		$sql = "select max(substring(kode_SPBGB from 1 for 3 )) as kode from SPB_GUDANG_BESAR where kode_SPBGB like '%" . $kodepo . "'";
		$rs = $base->dbQuery($sql);
		if($rs->EOF) $kodepo =  '0001' . $kodepo;
		else {
			if($rs->fields['kode']==NULL) $kodepo =  '0001' . $kodepo;
			else {
				if(($rs->fields['kode']+1) < 10) $kodepo = "00" . ($rs->fields['kode']+1) . $kodepo;
				elseif(($rs->fields['kode']+1) < 100) $kodepo = "0" . ($rs->fields['kode']+1) . $kodepo;
				else $kodepo = ($rs->fields['kode']+1) . $kodepo;
			}
		}
		
		return $kodepo;
  }
  
  function sub_get_curr_rate($base)/*{{{*/
  {
    //$base->db->debug = true;
    //$id = $this->get_var('_value');
    
    $id   = $this->get_var('_value');
    $tgl1 = $this->get_var('tgl1');    
    $tgl1 = date('d/m/Y',strtotime($tgl1));
       
    $dt[] = $this->get_currency_rate($base,$id,$tgl1);
    
    foreach($dt as $value)
    {
        //$list[] = array($value => $value);
        $list[] = array(number_format($value,0,'','') => number_format($value,0,'',''));
    }
    /* 
    $data = $base->dbQuery("SELECT xrate FROM gl_curr_rate a WHERE a.gcid=$id AND DATE('$tgl1')
                            BETWEEN DATE(a.from_date) AND DATE(a.until_date)");
    $list = array();
    
    while(!$data->EOF)
    {
   	    //$list[] = array($data->fields['xrate'],0,'','' => $data->fields['xrate'],0,'','');
        $list[] = array(number_format($data->fields['xrate'],0,'','') => number_format($data->fields['xrate'],0,'',''));	
        $data->moveNext();
    }
    */
    die(json_encode($list));

  }/*}}}*/
  
  function sub_get_harga($base)/*{{{*/
  {
      // $base->db->debug = true;

      $kode_brg    = $this->get_var('kode_brg');
      $kode_gk    = $this->get_var('kode_gk');
      $kode_satuan = $this->get_var('kode_satuan');
      $kode_satuan_old = $this->get_var('kode_satuan_old');
      $sisa_stok = $this->get_var('sisa_stok');
      $curr_rate   = $this->get_var('curr_rate',1);
        
      $rs=$base->dbGetOne("SELECT (CASE WHEN g.os_id IS NULL THEN (a.harga_beli*b.isikecil) ELSE (g.harga*b.isikecil) END) AS harga_beli 
              FROM mst_barang a 
              INNER JOIN barang_satuan b ON (a.kode_brg=b.kode_brg AND b.kode_satuan='{$kode_satuan}')
			  LEFT JOIN obatsupplier g ON (a.kode_brg=g.kode_brg AND g.is_supplier_utama='t')
              WHERE a.kode_brg='{$kode_brg}'");
        
	  if($kode_gk!='')
            $addSqlStok = " AND gt.kode_gk=".$kode_gk;
			
      if($sisa_stok>0){
	     $sisa_stok = $base->dbGetOne("SELECT round(get_convert_satuan($sisa_stok,'$kode_brg','$kode_satuan_old','$kode_satuan'))");	
      }
      $dtJSON = array();
      if($rs->EOF)
      {
          $dtJSON[] = array('status'=>'0');
      }
      else
      {   
          $dtJSON[] = array('status'=>'1');
          $dtJSON[] = array('harga_beli'=>$rs);
          $dtJSON[] = array('harga_beli_curr'=>$rs/$curr_rate);
          $dtJSON[] = array('sisa_stok'=>$sisa_stok);
      }
          
      die(json_encode($dtJSON));
        
  }/*}}}*/

  // start hendri 13-05-2018
  function sub_cancelPO($base) {
    $tpl = $base->_get_tpl('alasan_po_form_select_cancel_po.html');

    $po_id      = $this->get_var('po_id');
    $kode_spbgb = $this->get_var('kode_spbgb');
    $is_log     = $this->get_var('is_log');
    $is_lab     = $this->get_var('is_lab');
    $is_inpatient = $this->get_var('is_inpatient');

    $sql      = "SELECT '' AS alasan, 0 AS apoid
                UNION ALL
                SELECT alasan, apoid FROM alasan_po WHERE is_active = 't' AND tipe_alasan = 2 ORDER BY alasan ASC";
    $rs       = $base->dbQuery($sql);
    $cbalasan = $rs->getMenu2('alasan_po', 0,false,false,0,'class="textbox" id="alasan_po" onChange="select_alasan()"');

    $tpl->assign(array(
      'TITLE_P'     => $base->getLang('Data Alasan Cancel PO'),
      'TYPE'        => $type,
      'CBALASANPO'  => $cbalasan,
      'VPO'         => $po_id,
      'VKODE_SPBGB' => $kode_spbgb,
      'IS_LOG'      => $is_log,
      'IS_LAB'      => $is_lab,
      'VIS_INPATIENT' => $is_inpatient,
      'MYSID'       => MYSID
    ));

    $this->tpl =& $tpl;
  }
  // end hendri 13-05-2018

  // start hendri 14-05-2018
  function sub_approvalPO($base) {
    $tipe     = $this->get_var('tipe');
    $index    = $this->get_var('index');
    $aptype   = $this->get_var('aptype');
    $apid     = $this->get_var('apid');
    $nomorpr  = $this->get_var('nomorpr');
    $apidd    = $this->get_var('apidd');
    $pr       = $this->get_var('pr');

    if($tipe == 'cancel') {
      $w_tipe = "AND tipe_alasan = 2";
      $title = $base->getLang('Data Alasan Cancel PR');
      $tpl = $base->_get_tpl('alasan_po_form_select_cancel_po_approval.html');
    } else if($tipe == 'pending') {
      $w_tipe = "AND tipe_alasan = 3";
      $title = $base->getLang('Data Alasan Pending PR');
      $tpl = $base->_get_tpl('alasan_po_form_select_pending_po_approval.html');
    }

    $sql      = "SELECT '' AS alasan, 0 AS apoid
                UNION ALL
                SELECT alasan, apoid FROM alasan_po WHERE is_active = 't' {$w_tipe} ORDER BY alasan ASC";
    $rs       = $base->dbQuery($sql);
    $cbalasan = $rs->getMenu2('alasan_po', 0,false,false,0,'class="textbox" id="alasan_po"');

    $note_revisi_batal = $this->get_var('note_revisi_batal');
    $tipe_batal = $this->get_var('tipe_batal');

    $tpl->assign(array(
      'TITLE_P'     => $title,
      'CBALASANPO'  => $cbalasan,
      'tipe'        => $tipe,
      'index'       => $index,
      'aptype'      => $aptype,
      'apid'        => $apid,
      'nomorpr'             => $nomorpr,
      'pr'                  => $pr,
      'note_revisi_batal'   => $note_revisi_batal,
      'tipe_batal'          => $tipe_batal,
      'vapidd'              => $apidd,
      'MYSID'       => MYSID
    ));

    $this->tpl =& $tpl;
  }
  // end hendri 14-05-2018  


  function sub_setPenCan($base)/*{{{*/
  {
  //  $base->db->debug = true;
     $apidd = $this->get_var('apidd');
     $tipe  = $this->get_var('tipe');
     $alasan_po = str_replace('+',' ',$this->get_var('alasan_po'));
     $text_tipe = "";
     if($tipe==1)
     {
       $text_tipe = 'b'; 
     }
     else
     {
      $text_tipe = 'c';
     }

     $get_apidd_type = $base->dbGetone("SELECT apidd_app_type FROM approval_proses_d WHERE apidd = '".$apidd."'");
     $get_apidd_type_ch = $base->dbGetone("SELECT right(apidd_app_type,1) FROM approval_proses_d WHERE apidd = '".$apidd."'");

     $asli_type_appid = str_replace($get_apidd_type_ch, $text_tipe, $get_apidd_type);

     $sql = "UPDATE approval_proses_d SET apidd_app_type = '$asli_type_appid',app_desc='$alasan_po' WHERE apidd = ".$apidd;
     $ok  = $base->dbQuery($sql);


    if($ok)
    {
      die('1');
    }
    else
    {
      die('0');
    }

  }/*}}}*/
  
  function sub_act_deletePO($base)/*{{{*/
  {
     #if($_SESSION['userdata']->pid == 1)$base->db->debug = true; 

  	$po_id   = $this->get_var('po_id');
	$pid     = $_SESSION['userdata']->pid;
    $petugas = $_SESSION['userdata']->real_name;
    $is_log  = $this->get_var('is_log');
    $spbgb   = $this->get_var('spbgb');
    $is_lab  = $this->get_var('is_lab');
    $jnspo	 = $this->get_var('jnspo');
    $is_inpatient = $this->get_var('is_inpatient');
    //var_dump($is_log);
    
    $note_revisi = $this->get_var('note_revisi');

	$base->kcfg['soft_error'] = true;		
	$base->db->beginTrans();
    
    //JIka cancel PO berasal dari PO lab, proses pengecekan apakah sudah ada penerimaan atau belum tidak dilakukan
    //Karena proses cancel PO Lab akan dilakukan bersamaan dengan cancel penerimaannya coy
    //Karena eh karena PO lab itu tidak ada di list penerimaan, so penerimaan ga bisa dicancel
       
    if($is_lab=='t')
    {
        $gltid = $base->dbGetOne("SELECT gltid FROM gl_transdetail WHERE other_reff_code='{$spbgb}' AND gttid=5");
        $gltid = ($gltid=='')?-100:$gltid;
        $cek_ap = $base->dbGetOne("SELECT gltid FROM gl_transdetail WHERE other_reff_code='{$spbgb}' AND gttid=6");
        
        //jika penerimaan PO lab sudah diakui utang(AP) proses cancel ditolak  
        if($cek_ap=='')
        {
            $ok  = $base->dbquery("SELECT reverse_journal_by_gltid($gltid)");
        }
        else
        {
            $base->db->rollbackTrans();
        
            $this->Q['po_id'] = $po_id;
            $this->Q['spbgb'] = $spbgb;
          
            // start hendri 13-05-2018
            echo "<script language='javascript'>
                    window.alert('Data PO tidak bisa dihapus. Telah dilakukan pengakuan hutang (AP) terhadap PO ".$spbgb." !');
                    window.close();
                    window.opener.location.replace('?mod=farmasi_purchasing&cmd=list_po&is_log=$is_log&is_inpatient={$is_inpatient}&is_lab=$is_lab');         
                </script>";
            // end hendri 13-05-2018
        }  
    }
    else
    {
        $terima = $base->dbGetOne("SELECT other_reff_code FROM gl_transdetail WHERE gttid=5 AND other_reff_code='{$spbgb}' AND vol > 0");
    }
    
    
    if($terima=='')
    {
        $revno_old   = $base->dbGetOne("SELECT revno FROM spb_gudang_besar WHERE po_id={$po_id}");
        $kode_po     = $base->dbGetOne("SELECT SUBSTRING(kode_spbgb,1,20) FROM spb_gudang_besar WHERE po_id={$po_id}"); //jika fungsi get_next_spbgb() diubah, yang ini jgn lupa diubah jg
        $revno       = $revno_old+1;

        $kode_po = $kode_po.'-CNL'.$revno;
        $ok = $base->dbQuery("INSERT INTO spb_gudang_besar_backup SELECT * FROM spb_gudang_besar WHERE po_id=$po_id");
    
        if($ok)
            $ok = $base->dbQuery("INSERT INTO spb_gudang_besar_d_backup SELECT * FROM spb_gudang_besar_d WHERE po_id=$po_id");
        
        if($ok)
            $ok = $base->dbQuery("UPDATE spb_gudang_besar_backup SET kode_spbgb='{$kode_po}', note_revisi='{$note_revisi}', petugas_peminta='$petugas', modify_time=now(), create_time=now(), create_id=$pid, modify_id=$pid WHERE po_id=$po_id AND revno=$revno_old");
        
	if($ok){
		# delete jurnal selisih
        	# PF-210729-TC84355
        	$rs = $base->dbQuery("SELECT gltid FROM spb_gudang_besar_d WHERE po_id=$po_id");
		while(!$rs->EOF){
			if($ok){}
			else{
				$base->db->rollbackTrans();
				die("<script language='javascript'>
                        	window.alert('Proses Hapus Data PO Gagal...!!!');
                        	window.close();
                        	window.opener.location.replace('?mod=farmasi_purchasing&cmd=pesanPO&act=acteditPO&po_id={$po_id}&aksi=edit&is_log={$is_log}&is_inpatient={$is_inpatient}&is_lab=$is_lab');
                		</script>");
			}
			if($rs->fields['gltid']){
				$ok = $base->dbQuery("select reverse_journal_by_gltid(".$rs->fields['gltid'].")");
			}
			$rs->moveNext();
		}
	}

        if($ok)
            $ok = $base->dbQuery("DELETE FROM spb_gudang_besar_d WHERE po_id=$po_id");
        
        if($ok)
            $ok = $base->dbQuery("DELETE FROM spb_gudang_besar WHERE po_id=$po_id");
        
        if($base->db->debug)
        {
            $base->db->rollbackTrans();
            die("DEBUG CX");
        }
        
        if ($ok)
        {
            $base->db->commitTrans();
            //$base->db->rollbackTrans();
            // start hendri 13-05-2018
            echo "<script language='javascript'>
                        window.alert('Data PO Berhasil Dihapus...!');
                        window.close();
                        window.opener.location.replace('?mod=farmasi_purchasing&cmd=list_po&is_log={$is_log}&is_inpatient={$is_inpatient}&is_lab={$is_lab}');         
                </script>";
            // end hendri 13-05-2018
        }
        else
        {
            $base->db->rollbackTrans();
            
            $this->Q['po_id'] = $po_id;
            $this->Q['spbgb'] = $spbgb;
            
            // start hendri 13-05-2018
            echo "<script language='javascript'>
                        window.alert('Proses Hapus Data PO Gagal...!!!');
                        window.close();
                        window.opener.location.replace('?mod=farmasi_purchasing&cmd=pesanPO&act=acteditPO&po_id={$po_id}&aksi=edit&is_log={$is_log}&is_inpatient={$is_inpatient}&is_lab=$is_lab'); 
                </script>";
            // end hendri 13-05-2018
        }
    }
    else
    {
        // start hendri 13-05-2018
        echo "<script language='javascript'>
                    window.alert('Data PO telah diterima. Porses Cancel PO ditolak !');
                    window.close();
                    window.opener.location.replace('?mod=farmasi_purchasing&cmd=list_po&is_log={$is_log}&is_inpatient={$is_inpatient}&is_lab={$is_lab}');         
              </script>";
        // end hendri 13-05-2018
    }
	
  }/*}}}*/   

  // start hendri 10-05-2018
  function sub_closePO($base) {
    //$base->db->debug = true;

    $tpl = $base->_get_tpl('alasan_po_form_select_close_po.html');

    $po_id      = $this->get_var('po_id');
    $kode_spbgb = $this->get_var('kode_spbgb');
    $is_log     = $this->get_var('is_log');
    $totalall   = $this->get_var('totalall');

    //$cek_penerimaan = $base->dbGetone("SELECT count(gltid) FROM gl_transdetail where gttid = 5 and gttid_type=1 AND upper(other_reff_code) like '%%".$kode_spbgb."%%'");
    // cek apakah masih ada item PO yang belum di terima
    $cek_penerimaan = $base->dbGetone("SELECT COUNT(aa.kode_brg)
                                      FROM
                                             (SELECT a.po_id, a.kode_spbgb, b.kode_brg, b.banyak as jumlah_po
                                              FROM spb_gudang_besar a 
                                                   INNER JOIN spb_gudang_besar_d b ON (b.po_id=a.po_id AND b.po_id={$po_id})
                                              WHERE a.po_id={$po_id}
                                             ) aa       
                                      LEFT JOIN (SELECT other_reff_code, kode_brg,SUM(vol) as jumlah_terima
                                                 FROM gl_transdetail 
                                                 WHERE gttid=5 AND other_reff_code='{$kode_spbgb}' AND kode_brg NOTNULL AND kode_gk NOTNULL AND vol NOTNULL AND 
                                                       kode_satuan NOTNULL AND reff_date NOTNULL AND vol>0 AND gttid_sub_type<>'bonus'
                                                 GROUP BY other_reff_code,kode_brg) bb ON (bb.other_reff_code = aa.kode_spbgb AND aa.kode_brg = bb.kode_brg)
                                      WHERE aa.po_id={$po_id} AND aa.jumlah_po > COALESCE(bb.jumlah_terima,0)");
    if($cek_penerimaan == 0){
        echo "<script language='javascript'>
                    window.alert('PO sudah diterima semuanya, tidak bisa Close PO !');
                    window.close();
              </script>";
    }

    $sql      = "SELECT '' AS alasan, 0 AS apoid
                UNION ALL
                SELECT alasan, apoid FROM alasan_po WHERE is_active = 't' AND tipe_alasan = 1 ORDER BY alasan ASC";
    $rs       = $base->dbQuery($sql);
    $cbalasan = $rs->getMenu2('alasan_po', 0,false,false,0,'class="textbox" id="alasan_po"');

    $tpl->assign(array(
      'TITLE_P'     => $base->getLang('Data Alasan Close PO'),
      'TYPE'        => $type,
      'CBALASANPO'  => $cbalasan,
      'VPO'         => $po_id,
      'VKODE_SPBGB' => $kode_spbgb,
      'IS_LOG'      => $is_log,
      'TOTAL'       => $totalall,
      'MYSID'       => MYSID
    ));

    $this->tpl =& $tpl;
  }
  // end hendri 10-05-2018

  function sub_auto_closePO($base) {
      //if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
      $pid = 1;
      $base->kcfg['soft_error'] = true;
      $base->db->beginTrans();

      $sqlGetPo = "WITH detail AS (
  SELECT
      b.po_id,
      b.kode_brg
  FROM spb_gudang_besar_d b
  JOIN mst_barang c ON c.kode_brg = b.kode_brg
  JOIN mst_golongan f ON f.kode_golongan = c.kode_golbrg
  WHERE (f.is_log = 'f' OR f.is_log IS NULL)
),
rcv AS (
  SELECT
      other_reff_code AS kode_spbgb,
      kode_brg,
      SUM(vol) AS jumlah_terima
  FROM gl_transdetail
  WHERE gttid = 5
    AND vol > 0
    AND gttid_sub_type <> 'bonus'
  GROUP BY other_reff_code, kode_brg
)
SELECT
    SPLIT_PART(a.kode_spbgb, '/', 3) AS kode_part3,
    a.po_id,
    TO_CHAR(a.tgl_spbgb,'dd-mm-YYYY') AS date,
    a.kode_spbgb AS kode,
    CASE WHEN ms.nama_supp ILIKE '%KSY%' THEN 'Ada KSY' ELSE 'Tidak Ada KSY' END AS ksy_status,
    a.approve_name, a.approve_name_t2, a.approve_name_t3,
    a.approve_time, a.approve_time_t2, a.approve_time_t3,
    a.reject_name, a.reject_time,
    a.is_approve, a.reject_at,
    COUNT(*) AS total_detail,
    COUNT(*) FILTER (WHERE r.jumlah_terima IS NOT NULL) AS total_jumlah_terima,
    COUNT(*) FILTER (WHERE r.jumlah_terima IS NULL) AS total_null_jumlah_terima,
    CASE
      WHEN a.approve_time_t3 <= CURRENT_DATE - INTERVAL '7 days' THEN 'Lewat 7 hari'
      ELSE 'Belum 7 hari'
    END AS status,
    ms.nama_supp
FROM spb_gudang_besar a
JOIN mst_supplier ms
  ON ms.kode_supp = a.kode_supp
JOIN detail d
  ON d.po_id = a.po_id
LEFT JOIN rcv r
  ON r.kode_spbgb = a.kode_spbgb
 AND r.kode_brg   = d.kode_brg
WHERE a.is_closed = 'f'
  AND a.is_lab <> 't'
  AND a.approve_name_t3 IS NOT NULL
  AND a.approve_time_t3 IS NOT NULL
  AND a.approve_time_t3 <= CURRENT_DATE - INTERVAL '7 days'
  AND SPLIT_PART(a.kode_spbgb, '/', 3) <> 'XPO'
  AND ms.nama_supp NOT ILIKE '%KSY%'
GROUP BY
    a.po_id, a.tgl_spbgb, a.kode_spbgb,
    a.approve_name, a.approve_name_t2, a.approve_name_t3,
    a.approve_time, a.approve_time_t2, a.approve_time_t3,
    a.reject_name, a.reject_time,
    a.is_approve, a.reject_at,
    ms.nama_supp
HAVING COUNT(*) FILTER (WHERE r.jumlah_terima IS NULL) > 0
ORDER BY a.tgl_spbgb DESC, a.kode_spbgb DESC";

      $rs = $base->dbQuery($sqlGetPo);

      if ($rs && !$rs->EOF) {
          while (!$rs->EOF) {
              if ($rs->fields['status'] === 'Lewat 7 hari') {
                  $po_id = $rs->fields['po_id'];
                  $revno_old = (int)$rs->fields['revno'];
                  $revno = $revno_old + 1;
                  $kode_po = $rs->fields['kode_po'].'-CNL'.$revno;

                  $ok = true;

                  if ($ok)
                      $ok = $base->dbQuery("INSERT INTO spb_gudang_besar_backup SELECT * FROM spb_gudang_besar WHERE po_id=$po_id");

                  if ($ok)
                      $ok = $base->dbQuery("UPDATE spb_gudang_besar SET is_closed='t', modify_id={$pid}, modify_time=NOW(), revno={$revno} WHERE po_id={$po_id}");

                  if ($ok)
                      $ok = $base->dbQuery("INSERT INTO spb_gudang_besar_d_backup SELECT * FROM spb_gudang_besar_d WHERE po_id=$po_id");

                  if ($ok)
                      $ok = $base->dbQuery("UPDATE spb_gudang_besar_backup 
                          SET kode_spbgb='{$kode_po}', note_revisi='auto-close', petugas_peminta='admin', 
                              modify_time=NOW(), create_time=NOW(), create_id=$pid, modify_id=$pid 
                          WHERE po_id=$po_id AND revno=$revno_old");
              }

              $rs->MoveNext();
          }
      }

    if($ok)
          //$ok = $base->dbQuery("UPDATE spb_gudang_besar SET is_closed='t', modify_id={$pid}, modify_time=now() WHERE po_id={$po_id}");
          if($base->db->debug==true)
    {
        $base->db->rollbackTrans();
        die("DEBUG");
    }
    if($ok)
    {
        $base->db->commitTrans();

        //echo "<script language='javascript'>
                    //window.alert('Auto Close data PO berhasil !');
                            
              //</script>";
    }
    else
    {
        $base->db->rollbackTrans();
        // start hendri 13-05-2018
        //echo "<script language='javascript'>
                    //window.alert('Auto Close data PO GAGAL !');    
              //</script>";
        // end hendri 13-05-2018
    }

  
  }


  function sub_act_closePO($base)/*{{{*/
  {
    $pid          = $_SESSION['userdata']->pid;
    $po_id        = $this->get_var('po_id');
    $kode_spbgb   = $this->get_var('kode_spbgb');
    $kode_spbgb_d = $this->get_var('kode_spbgb_d');
    $kode_brg     = $this->get_var('kode_brg');
    $jumlah       = $this->get_var('jumlah');
    $subtot_rp    = $this->get_var('subtotal_rp');
    $ppn_rp       = $this->get_var('ppn_rp',0);
    $total        = $this->get_var('totalall');
    $petugas      = $_SESSION['userdata']->real_name;
    $note_revisi  = $this->get_var('note_revisi');
    $is_log       = $this->get_var('is_log');
 
    // if($pid == 1) $base->db->debug = true; 
	$base->kcfg['soft_error'] = true;		
 
    $base->db->beginTrans();
    
    $revno_old   = $base->dbGetOne("SELECT revno FROM spb_gudang_besar WHERE po_id={$po_id}");
    $kode_po     = $base->dbGetOne("SELECT SUBSTRING(kode_spbgb,1,20) FROM spb_gudang_besar WHERE po_id={$po_id}"); //jika fungsi get_next_spbgb() diubah, yang ini jgn lupa diubah jg
    $revno       = $revno_old+1;
    
    $ada_po = $base->dbGetOne("SELECT po_id FROM spb_gudang_besar_backup WHERE po_id={$po_id}");	
    
    $ok = true;
    //if($ada_po=='')
    //{  
        
        $kode_po = $kode_po.'-CNL'.$revno;
        
        if($ok)
            $ok = $base->dbQuery("INSERT INTO spb_gudang_besar_backup SELECT * FROM spb_gudang_besar WHERE po_id=$po_id");
        
        if($ok)
            $ok = $base->dbQuery("UPDATE spb_gudang_besar SET is_closed='t', modify_id={$pid}, modify_time=now(), revno={$revno} WHERE po_id={$po_id}");
        
        if($ok)
            $ok = $base->dbQuery("INSERT INTO spb_gudang_besar_d_backup SELECT * FROM spb_gudang_besar_d WHERE po_id=$po_id");
            
        if($ok)
            $ok = $base->dbQuery("UPDATE spb_gudang_besar_backup SET kode_spbgb='{$kode_po}', note_revisi='{$note_revisi}', petugas_peminta='$petugas', modify_time=now(), create_time=now(), create_id=$pid, modify_id=$pid WHERE po_id=$po_id AND revno=$revno_old");
    //}
    
    /*foreach($kode_brg as $id=>$value)
    {
      if (!$ok) break;
      
        $jum = ($jumlah[$id]=='')?'0':$jumlah[$id];
        $sql = "UPDATE spb_gudang_besar_d SET banyak=".$jum.", subtot=".$subtot_rp[$id].", ppnrp={$ppn_rp}
                WHERE kode_spbgb_d=".$kode_spbgb_d[$id];
        $ok = $base->dbquery($sql); 
      
    }*/
    
    if($ok)
        $ok = $base->dbQuery("UPDATE spb_gudang_besar SET is_closed='t', totalall={$total}, ppn={$ppn_rp}, modify_id={$pid}, modify_time=now() WHERE po_id={$po_id}");
        if($base->db->debug==true)
	{
	    $base->db->rollbackTrans();
	     die("DEBUG");
	}
    if($ok)
    {
        $base->db->commitTrans();
        //$base->db->rollbackTrans();
        // start hendri 13-05-2018
        echo "<script language='javascript'>
                    window.alert('Close data PO berhasil !');
                    window.close();
                    window.opener.location.replace('?mod=farmasi_purchasing&cmd=list_po&is_log={$is_log}&is_inpatient={$is_inpatient}');         
              </script>";
        // end hendri 13-05-2018
    }
    else
    {
        $base->db->rollbackTrans();
        // start hendri 13-05-2018
        echo "<script language='javascript'>
                    window.alert('Close data PO GAGAL !');
                    window.close();
                    window.opener.location.replace('?mod=farmasi_purchasing&cmd=list_po&is_log={$is_log}&is_inpatient={$is_inpatient}');         
              </script>";
        // end hendri 13-05-2018
    }
    
    
  }/*}}}*/ 
   
  # OUTSTANDING PO START
  function sub_list_outstanding_po($base)/*{{{*/
  {
	//if ($this->S['userdata']->pid == 1) $base->db->debug = true;
  	$tpl = $base->_get_tpl('farmasi_purchasing_list_outstanding_po.html');
    
    //XLS ATAU HTML ?
    if ($this->get_var('xls') == 'yes')
    {
      $tpl->defineDynamicBlock(array('row','search'));
      $tpl->Assign('search','');
      
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=purchase_order.xls');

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
      $tpl->defineDynamicBlock(array('row'));
    }
    //$base->db->debug = true;
    $tgl1               = $this->get_var('tgl1', date('d-m-Y'), 'txt');
    $tgl2               = $this->get_var('tgl2', date('d-m-Y'), 'txt');
    $brg  		= $this->get_var('brg');
    $pbf  		= $this->get_var('pbf');
    $po         = $this->get_var('po');
    $is_log     = $this->get_var('is_log');
    $status     = $this->get_var('status','0');
    $is_inpatient = $this->get_var('is_inpatient','f');
    //$arr_status = array("All","Processed","Partial","Done","Closed");
		$arr_status = array("Semua", "Proses Approval","Telah Diproses","Sebagian","Sudah Penerimaan","Tutup");			
		$rs_options = $base->dbQuery("SELECT 'Semua', 0 UNION ALL
			SELECT 'Proses Approval', 5 UNION ALL
			SELECT 'Reject', 6 UNION ALL
			SELECT 'Telah Diproses', 1 UNION ALL
			SELECT 'Sebagian', 2 UNION ALL
			SELECT 'Sudah Penerimaan', 3 UNION ALL
			SELECT 'Tutup', 4");
		$options = $rs_options->GetMenu2('status', $status, false, false, 0, 'class="textbox"');

    $tpl->Assign(array(
      'tgl1'      => $tgl1,
      'tgl2'      => $tgl2,
      'pbf'       => $pbf,
      'brg'       => $brg,
      'po'        => $po,
      'IS_LOG'    => $is_log,  
      'status'    => $status,
      'tgl_awal'  => $base->getLang('Tanggal Awal'),
      'tgl_akhir' => $base->getLang('Tanggal Akhir'),  
      'barang'    => $base->getLang('Item'),
      'CBSTATUS'  => $options,
      'SID'       => MYSID,
      'VIS_INPATIENT' => $is_inpatient, 
    ));

		$mst_min_harga = array(
			'f' => array(
				1 => " AND a.totalall >= 0", // maksimal 20jt
				// PF-244500-TC104581-CR_2488_-_Update_Nilai_dan_Perubahan_Level_Approval[AI] START
				2 => " AND a.totalall > 40000000", // lebih dari 40jt
				// PF-244500-TC104581-CR_2488_-_Update_Nilai_dan_Perubahan_Level_Approval[AI] END
				3 => " AND a.totalall >= 0", // minimal 0
			),
			't' => array(
				1 => " AND a.totalall >= 0", // minimal 0
				2 => " AND a.totalall >= 0", // minimal 0
				3 => " AND a.totalall >= 5000000", // minimal 5jt
			),
		);

    $addsql = $addsql0 = $addsql1 = $addsql2 = '';

    if ($tgl1 != '' && $tgl2 != '')
    {
      $addsql .= " AND DATE(a.tgl_spbgb) BETWEEN '$tgl1' AND '$tgl2'";
    }
    elseif ($tgl1 != '')
    {
      $addsql .= " AND DATE(a.tgl_spbgb) = '$tgl1'";
    }

    if($pbf !='')
    {
      $addsql1 .= " AND lower(d.nama_supp) LIKE lower('%".$pbf."%')";
    }

    if($brg !='')
    {
      $addsql1 .= "AND (lower(c.kode_brg||c.nama_brg) LIKE lower('%".$brg."%'))";
    }

    if($po !='')
    {
      $addsql .= " AND a.kode_spbgb='".$po."'";
    }

    if($status =='1')
    {
      #$addsql1 .= " AND COALESCE(bb.jumlah,0)=0";
      $addsql1 .= " AND (aa.is_reject IS FALSE) AND aa.is_approval IS TRUE AND COALESCE(bb.jumlah, 0) = 0 AND aa.is_closed != 't'";
    }
    elseif($status =='2')
    {
			#$addsql1 .= " AND (COALESCE(aa.jumlah_po,0)>COALESCE(bb.jumlah,0)) AND COALESCE(bb.jumlah,0)>0";
			$addsql1 .= " AND (aa.is_reject IS FALSE) AND aa.is_approval IS TRUE AND (COALESCE(aa.jumlah_po, 0) - COALESCE(bb.jumlah, 0)) != 0 AND aa.is_closed != 't'";
    }
    elseif($status =='3')
    {
			#$addsql1 .= " AND (COALESCE(aa.jumlah_po,0)-COALESCE(bb.jumlah,0))<=0";
			$addsql1 .= " AND (aa.is_reject IS FALSE) AND (COALESCE(aa.jumlah_po, 0) - COALESCE(bb.jumlah, 0)) = 0";
    }
    elseif ($status =='4')
    {
			#$addsql1 .= " AND ((COALESCE(aa.jumlah_po,0)-COALESCE(bb.jumlah,0))<=0 AND aa.is_closed='t')";
			$addsql1 .= " AND (aa.is_reject IS FALSE) AND ((COALESCE(aa.jumlah_po, 0) - COALESCE(bb.jumlah, 0)) != 0 AND aa.is_closed = 't')";
    }
    elseif ($status =='5')
    {
			#$addsql1 .= " AND ((COALESCE(aa.jumlah_po,0)-COALESCE(bb.jumlah,0))<=0 AND aa.is_closed='t')";
			$addsql1 .= " AND (aa.is_reject IS FALSE) AND (aa.is_approval IS NOT TRUE AND aa.is_closed <> 't')";
    }
    elseif ($status =='6')
    {
			#$addsql1 .= " AND ((COALESCE(aa.jumlah_po,0)-COALESCE(bb.jumlah,0))<=0 AND aa.is_closed='t')";
			$addsql1 .= " AND (aa.is_reject IS TRUE)";
    }
    else
    {
      $addsql1 .= "";
    }
    
    if($is_log=='t')
        $addsql1 .=" AND gol.is_log='t'";
    else
        $addsql1 .=" AND COALESCE(gol.is_log,'f') = 'f'";


		if($is_log!='t')
    $addsql1 .= " AND aa.is_inpatient = '$is_inpatient'";
    
    /**
    $sql_lola = "SELECT *,COALESCE(aa.jumlah_po,0) AS jum_po, COALESCE(bb.jumlah,0) AS jum_terima,
				(COALESCE(aa.jumlah_po,0)-COALESCE(bb.jumlah,0)) AS jum_belum
			FROM
				(SELECT a.po_id,b.kode_brg, c.nama_brg as item, TO_CHAR(a.tgl_spbgb,'dd-mm-YYYY') AS date, a.tgl_spbgb,
					TO_CHAR(a.request_ddate,'dd-mm-YYYY') AS tgl_kirim, b.banyak as jumlah_po,b.kode_satuan, 
					e.otoritas_d AS room, b.subtot as total, d.nama_supp, a.keterangan as desc, a.petugas_peminta as user,
					a.kode_spbgb, a.is_closed 
					FROM spb_gudang_besar a 
					INNER JOIN spb_gudang_besar_d b ON (b.po_id=a.po_id)
					INNER JOIN mst_barang c ON (c.kode_brg=b.kode_brg)
					INNER JOIN mst_golongan gol ON (gol.kode_golongan=c.kode_golbrg {$addJOIN})
					LEFT JOIN mst_otoritas_d e ON a.kode_gk=e.kode_otoritas_d 
					LEFT JOIN mst_supplier d ON (a.kode_supp=d.kode_supp)
				) aa  		
			LEFT JOIN (SELECT other_reff_code,kode_brg,SUM(vol) as jumlah
				FROM gl_transdetail 
				WHERE gttid=5 AND kode_brg NOTNULL AND kode_gk NOTNULL
					AND vol NOTNULL AND kode_satuan NOTNULL AND reff_date NOTNULL AND vol>0 AND gttid_sub_type<>'bonus'
				GROUP BY other_reff_code,kode_brg) bb ON (bb.other_reff_code = aa.kode_spbgb AND aa.kode_brg = bb.kode_brg)
			WHERE 1=1 $addsql
			ORDER BY DATE(aa.tgl_spbgb) DESC, aa.kode_spbgb DESC ";
		**/
    $sql = "SELECT aa.*,c.nama_brg AS item, d.nama_supp, COALESCE(aa.jumlah_po,0) AS jum_po,
				COALESCE(bb.jumlah,0) AS jum_terima, (COALESCE(aa.jumlah_po,0)-COALESCE(bb.jumlah,0)) AS jum_belum
			FROM
				(SELECT b.kode_brg,a.kode_spbgb,a.kode_supp,a.is_closed,TO_CHAR(a.tgl_spbgb,'dd-mm-YYYY') AS date, a.tgl_spbgb
						,TO_CHAR(a.request_ddate,'dd-mm-YYYY') AS tgl_kirim, a.petugas_peminta as user
						,SUM(b.banyak) as jumlah_po,MAX(b.subtot) as total,a.po_id,b.turunan_to, a.is_inpatient
						, a.is_approve, a.is_reject, (is_approve = (CASE
							WHEN 1=1 {$mst_min_harga[$is_log][3]} THEN 3
							WHEN 1=1 {$mst_min_harga[$is_log][2]} THEN 2
							WHEN 1=1 {$mst_min_harga[$is_log][1]} THEN 1
						END)) AS is_approval
					FROM spb_gudang_besar a, spb_gudang_besar_d b 
					WHERE a.po_id=b.po_id $addsql
					GROUP BY b.kode_brg,a.kode_spbgb,a.kode_supp,a.po_id,a.is_closed,TO_CHAR(a.tgl_spbgb,'dd-mm-YYYY'),
						a.tgl_spbgb,b.turunan_to, TO_CHAR(a.request_ddate,'dd-mm-YYYY'),a.petugas_peminta 
				) aa
			JOIN mst_barang c ON (aa.kode_brg=c.kode_brg)
			JOIN mst_golongan gol ON (gol.kode_golongan=c.kode_golbrg)
			JOIN mst_supplier d ON (aa.kode_supp=d.kode_supp)
			LEFT JOIN (SELECT other_reff_code, kode_brg, SUM(vol) AS jumlah FROM gl_transdetail 
				WHERE gttid=5 AND kode_brg NOTNULL AND kode_gk NOTNULL
					AND kode_satuan NOTNULL AND reff_date NOTNULL AND gttid_sub_type<>'bonus' AND vol NOTNULL
				GROUP BY other_reff_code, kode_brg
			) bb ON (bb.other_reff_code = aa.kode_spbgb AND aa.kode_brg=bb.kode_brg)
			WHERE 1=1 $addsql1
			ORDER BY aa.kode_spbgb";

    if(!empty($this->P)) $arr=$this->P;
    else if(!empty($this->Q)) $arr=$this->Q;
    foreach($arr as $k => $v)
    {
      if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
    }
    $link .= $add_link;

    global $QUERY_STRING;
    $QUERY_STRING = $link;

    // add---------------
    $p = new TeraNavbar($base,'row');
    $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
    //$base->kcfg['maxnum'] = 10;
    if ($this->get_var('xls') == 'yes')
    {
      $rs = $base->dbquery($sql); //ngga ada paging
    }
    else
    {
      $rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
    }
    
    if($rs->EOF)
    {
      $tpl->assign('row',"<tr><td colspan='12'>Data tidak ditemukan</td></tr>");
    }

    $no=$this->get_var('no',0);
    $kode ='';
    while(!$rs->EOF)
    {
      if($rs->fields['kode_spbgb']!=$kode)
      {
				$tpl->assignDynamic('row',array(
					'kode'      => $rs->fields['kode_spbgb'],
					'tgl_kirim' => $rs->fields['tgl_kirim'],
					'date'      => $rs->fields['date'],
					'pbf'       => $rs->fields['nama_supp'],
					'desc'      => $rs->fields['desc'],
					'user'      => $rs->fields['user']
				));  
      }
      else
      {
				$tpl->assignDynamic('row',array(
					'kode'      => "",
					'tgl_kirim' => "",
					'date'      => "",
					'pbf'       => "",
					'desc'      => "",
					'user'      => ""
				));  
      }

      if ((intval($rs->fields['jum_po']) - intval($rs->fields['jum_terima']) == 0))
        $status_msg = "Done";
      elseif ($rs->fields['is_closed'] == 't')
        $status_msg = "Close";
      elseif ($rs->fields['is_reject'] == 't')
        $status_msg = "Rejected";
      elseif ($rs->fields['is_approval'] != 't')
        $status_msg = "Approval";
      elseif (intval($rs->fields['jum_terima']) == 0)
        $status_msg = "Processed";
      else
        $status_msg = "Partial";

      # START CEK JIKA ADA PENERIMAAN
      $check_po = '';
      $none_po1 = 'none';
      if($this->get_var('po')!='') # SEARCH BY PO DULU UNTUK MUNCUL CHECK BOX PO TURUNAN
      {
				$cek_penerimaan = $this->cek_terima($base,$this->get_var('po')); # CEK SUDAH ADA PENERIMAAN ATAU TIDAK

				if($cek_penerimaan >= 0) # JIKA SUDAH ADA PENERIMAAN
				{
					if(($status_msg == 'Partial' || $status_msg == 'Processed') and $rs->fields['turunan_to']=='') # HANYA STATUS BARANG SEBAGIAN PROSES ATAUPUN BELUM ADA PENERIMAAN DARI BARANG TERSEBUT
					{
						$none_po1 = '';
						$class='';
						$check_po = "<input type='checkbox' name='kode_brg_po[".$rs->fields['kode_brg']."]' value='".$rs->fields['kode_brg']."' class='cek_kode_brg_po'/>";
					}
					else
					{
						$none_po1 = 'none';
						$class='';;
						$check_po = '';
					}
				}
      }
      $tpl->assign('vnone_po1',$none_po1);
      # END CEK JIKA ADA PENERIMAAN
      $class='';
      if($rs->fields['turunan_to']!='')
      {
				$class='green';
      }

      $jum_belum = $rs->fields['jum_belum'] *1; 
      @$persentase = number_format(($rs->fields['jum_terima']/$rs->fields['jum_po'])*100, 1, '.', ' ');
      $persen=explode('.', $persentase);
      if($persen[1]==0){
        @$persentase=($rs->fields['jum_terima']/$rs->fields['jum_po'])*100;
      }
      $tpl->assignDynamic('row',array(
        'VITEM'   => $rs->fields['item'],
        'VQTY'    => $rs->fields['jum_po']*1,
        'persentase'    => $persentase." %",
        'VCLASS_COLOR'=> $class,
        'VTERIMA' => $rs->fields['jum_terima']*1,
        'VBELUM'  => ($status_msg=='Partial')?"<font color='red'>".$jum_belum."</font>":$jum_belum,  
        'VSATUAN' => $rs->fields['kode_satuan'],
        'total'   => $this->format_money($base,$rs->fields['total']),
        'VSTATUS' => $status_msg,
        'VCHECK_PO'=> $check_po,
        'vnone_po2'=> $none_po1,
      ));
      
      $kode = $rs->fields['kode_spbgb'];
      $jml_po += $rs->fields['jum_po']*1;
      $jml_terima += $rs->fields['jum_terima']*1;
      $po_idnya = $rs->fields['po_id'];
      $tpl->parseConcatDynamic('row');
      $rs->movenext();
    }

    $none_3 ='none';

    if($jml_terima < $jml_po)
    {
       $none_3 = '';
    }
    $tpl->assign('po_idnya',$po_idnya);
    $tpl->assign('vnone_po3',$none_3);


    $beda = ($no - $real_no) + $this->get_var('beda');
    $beda1 = ($no - $real_no);
    $beda0 = $this->get_var('beda1');

    $rs->moveFirst();
    global $_GET;
    $_GET['no']=$no;
    $_GET['beda']=$beda;
    $_GET['beda0']=$beda0;
    $_GET['beda1']=$beda1;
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

  function cek_terima($base,$po)
  {
     $cek_terima = $base->dbgetone("SELECT count(*) FROM gl_trans where gttid=5 and lower(reff_name) like lower('%".$po."%')");

     return $cek_terima;
  }
	
 function sub_print_pr($base)
  {
      // $base->db->debug=true;
      $tpl = $base->_get_tpl('print_pr.html');
      $tpl->defineDynamicBlock('list');
      
      $this->info_rs($base, $tpl);

      //=====start smart print
      //cari config printer, bila blm ada maka buat default nya
      $default_printer = $base->dbGetOne("SELECT data FROM configs_rs where cgid=19 AND confname='default_printer_pr'");
      if ($default_printer == '')
      {
        $default_printer = 'Microsoft Print to PDF';
      }
      $default_printer_options = $base->dbGetOne("SELECT data FROM configs_rs where cgid=19 AND confname='default_printer_pr_options'");
      if ($default_printer_options == '')
      {
        $default_printer_options = '{}';
      }
      //assign
      $tpl->Assign(array('DEFAULT_PRINTER'=>$default_printer, 'PRINTER_OPTIONS'=>$default_printer_options));            
      //=====end smart print


      $kode_spbgk = $this->get_var('kode_spbgk');
      
	/*
      $sql = "SELECT b.kode_brg, c.nama_brg, b.kode_satuan, b.banyak, d.nama_supp, otoritas_d AS ruangan, 
                     a.tgl_spbgk, a.keterangan, a.create_id, c.kode_golbrg
              FROM spb_gudang_kecil a 
              INNER JOIN spb_gudang_kecil_d b ON(a.kode_po=b.kode_po) 
              INNER JOIN mst_barang c ON(b.kode_brg=c.kode_brg)
              LEFT JOIN mst_supplier d ON(b.kode_supp=d.kode_supp)
              INNER JOIN mst_otoritas_d e ON(a.kode_gk=e.kode_otoritas_d)
              WHERE a.kode_spbgk='{$kode_spbgk}'
              ORDER BY c.nama_brg ";
	*/
	//new QRY by cv, nyari sisa stok nya
      $sql = "SELECT b.kode_brg, 
                    -- c.nama_brg, 
                    (CASE WHEN c.nama_brg IS NULL THEN b.nama_barang ELSE c.nama_brg END) AS nama_brg,
                    b.kode_satuan, b.banyak, d.nama_supp, otoritas_d AS ruangan, 
                     a.tgl_spbgk, a.keterangan, a.create_id, c.kode_golbrg
                     /*,COALESCE(ss.volume_sisa,0) as sisa_stok*/
                     , b.stok_min, b.stok_max, f.is_consignee, b.alasan_pembelian,
					 b.harga_dasar, b.discount_persen, b.kode_satuan_awal, b.keterangan_detail_pr,(bs.isikecil*b.banyak) AS banyak_kecil, c.kode_satuan AS kode_satuan_kecil,f.is_fixed_asset
           ,a.total,c.is_logistik
              FROM spb_gudang_kecil a 
              INNER JOIN spb_gudang_kecil_d b ON(a.kode_po=b.kode_po) 
              LEFT JOIN mst_barang c ON(b.kode_brg=c.kode_brg)
              LEFT JOIN barang_satuan bs ON(b.kode_brg=bs.kode_brg AND b.kode_satuan=bs.kode_satuan)
              LEFT JOIN mst_kel_brg f ON f.kel_brg = c.kel_brg
              /*
              LEFT JOIN (SELECT gt.kode_brg, gt.kode_gk,
              			SUM(CASE WHEN date(gt.reff_date) <= date(now()) THEN 0 ELSE (gt.vol*bs.isikecil) END) AS volume_sisa
                        FROM gl_transdetail gt 
                        INNER JOIN barang_satuan bs ON (bs.kode_brg=gt.kode_brg AND bs.kode_satuan=gt.kode_satuan)
                        WHERE gt.kode_brg IS NOT NULL AND gt.kode_gk IS NOT NULL AND gt.vol IS NOT NULL 
                        AND gt.reff_date IS NOT NULL AND gt.kode_satuan IS NOT NULL
                        AND gt.gttid IS NOT NULL
                        GROUP BY gt.kode_brg, gt.kode_gk
              ) ss ON ss.kode_brg = c.kode_brg AND ss.kode_gk = a.kode_gk
              */
              LEFT JOIN (SELECT DISTINCT ON (nomorpr_d) nomorpr_d,kode_supp_app FROM approval_proses_d) appr ON (b.kode_spbgk_d=appr.nomorpr_d)
              LEFT JOIN mst_supplier d ON(appr.kode_supp_app=d.kode_supp)
              INNER JOIN mst_otoritas_d e ON(a.kode_gk=e.kode_otoritas_d)
              WHERE a.kode_spbgk='{$kode_spbgk}'
              ORDER BY c.nama_brg ";

      # myTask : print PR
      $sql2 = "SELECT aa.*
                    , SUM(CASE WHEN bb.kode_gk = 225 AND date(bb.reff_date) > date(aa.tgl_spbgk) THEN bb.vol ELSE 0 END) || ' (' || bb.kode_satuan || ')' as saldo_instalasi_farmasi
                    , SUM(CASE WHEN date(bb.reff_date) < date(aa.tgl_spbgk) THEN bb.vol ELSE 0 END) || ' (' || bb.kode_satuan || ')' as saldo_expired_rs
              FROM ($sql) aa
                LEFT JOIN inventory_daily bb ON bb.kode_brg = aa.kode_brg
              GROUP BY aa.kode_brg, aa.nama_brg, aa.kode_satuan, aa.banyak, aa.nama_supp, aa.ruangan, 
                     aa.tgl_spbgk, aa.keterangan, aa.create_id, aa.kode_golbrg
                     , aa.stok_min, aa.stok_max, aa.is_consignee, aa.alasan_pembelian,
           aa.harga_dasar, aa.discount_persen, aa.kode_satuan_awal, aa.keterangan_detail_pr,aa.banyak_kecil, aa.kode_satuan_kecil,aa.is_fixed_asset,bb.kode_satuan,aa.total,aa.is_logistik";
      
			// $is_log = $base->dbgetone("SELECT is_log FROM mst_golongan WHERE kode_golongan='".$rs->fields['kode_golbrg']."'");
      $is_log = $this->get_var('is_log');
      # myTask : print PR
      if ( $is_log == 't' ) {
        $rs = $base->dbQuery($sql);
      } else {
        $rs = $base->dbQuery($sql2);
      }
			
      $is_pdf = $this->get_var('is_pdf');
			if ($is_pdf == 'yes') {
				$tpl->defineDynamicBlock(array('PRINT_HIDE'));
				$tpl->assign('PRINT_HIDE', '');
			}
       $tpl->assign(array(
            'Ruang Peminta' => $base->getLang('Ruang Peminta'),
            'Tanggal'       => $base->getLang('Tanggal'),
            'Keterangan'    => $base->getLang('Keterangan'),
	    'KODE ITEM'	    => $base->getLang('KODE ITEM'),
            'NAMA ITEM'     => $base->getLang('NAMA ITEM'),
            'SATUAN'        => $base->getLang('SATUAN'),
            'SUPPLIER'      => $base->getLang('SUPPLIER'),
            #'MENYETUJUI'      => ($is_log == 't') ? $base->getLang('Menyetujui,') : $base->getLang(''),
						'MENYETUJUI'    => $base->getLang('Menyetujui,'),
            'VKODE_PR'      => $kode_spbgk,
            'VTGL'          => date('d F Y',strtotime($rs->fields['tgl_spbgk'])),
            'VKETERANGAN'   => $rs->fields['keterangan'],
            'VRUANGAN'      => $rs->fields['ruangan'],
						'NAME_1'        => $base->dbgetone("SELECT name_real FROM person WHERE pid =".$rs->fields['create_id']),
            #'NAME_2'        => ($is_log == 't') ? "(<u> ".$base->dbgetone("SELECT data FROM configs WHERE confname='setuju_pr'")." </ul>)" : '',
            #'NAME_2'        => "(<u> ".$base->dbgetone("SELECT data FROM configs WHERE confname='setuju_pr'")." </ul>)",
	    'NAME_2'        => "(<u> ".$base->dbgetone("SELECT data FROM configs WHERE confname='dir_jab'")." </ul>)",
            'NAME_3'        => $is_log == 't' ? "(<u> WADIR UMUM </u>)" : "(<u> WADIR MEDIS </u>)",
            //'KOTA'          => $base->dbGetOne("SELECT data FROM configs WHERE confname='city'"), sudah ada di fungsi info_rs
            'TANGGAL_LENGKAP' => date('d F Y'),
            'VLOG'        => ($is_log == 't') ? 'display: none;' : '',
            'VKABID'        => ($is_log == 't') ? 'KABID RUMAH TANGGA' : 'Apteker',
            'VKET_PR'        => ($is_log == 't') ? 'NON MEDIS' : 'MEDIS',
            'colspan' => $is_log == 't' ? 3 : 4, # myTask : print PR
            'disp_ins_farmasi' => $is_log == 't' ? 'style="display:none;"' : '', # myTask : print PR
            'DISPFARM'  => $is_log == 't' ? 'none' : '',
						'SID' => MYSID,
      ));
      
      $no = 1;
      while(!$rs->EOF)
      {
        if ($rs->fields['is_consignee'] == 't') $konsinyasi_title = true;

		$disc_rp =  ($rs->fields['harga_dasar'] * ($rs->fields['discount_persen']/100));
		$subtotal =  ($rs->fields['harga_dasar'] - $disc_rp) * $rs->fields['banyak'];

      $data  = $rs; //biar ga error
      if ($rs->fields['keterangan_detail_pr'] != '')
      {
        $data = json_decode($rs->fields['keterangan_detail_pr']);
        //print_r($data);
      }
	  
      if($rs->fields['is_fixed_asset'] == 't'){
        $asset_txt = '<font style="color:red;font-weight:bold"> [Barang Asset] </font>';
      }else{
        $asset_txt = '';
      }

          $tpl->assignDynamic('list',array(
                'VNO'   => $no++,
				'VKODE_ITEM' => $rs->fields['kode_brg'],
                'VNAMA_ITEM' => $rs->fields['nama_brg'],
                'VASSET_TEXT' => $asset_txt,
                'VJML'       => $rs->fields['banyak'],
                'VTERBILANG' => $base->money2string($rs->fields['banyak']),
                'VSATUAN'    => $rs->fields['kode_satuan'],
                'VSUPPLIER'  => $rs->fields['nama_supp'],
				'VSISA_STOK' => $rs->fields['sisa_stok'].' ('.$rs->fields['kode_satuan_awal'].')',//add cv
				'min'   => $rs->fields['stok_min'],//add cv      
				'max'   => $rs->fields['stok_max'],//add cv      
				'disc_persen'   => str_replace(".00","",$rs->fields['discount_persen']),//add cv      
				'kode_satuan_ori'   => $rs->fields['kode_satuan_awal'],//add cv     
                'harga'       => $this->format_money($base,$rs->fields['harga_dasar']),
				'subtotal'	=> $this->format_money($base,$subtotal),
        'VSUPP' => $rs->fields['nama_supp'],
        'usage' => $data->usage,
        'max_usage' => $data->max_usage,
        'saldo' => $data->saldo,
        'saldo_expired' => $data->saldo_expired,
        'fre' => $data->fre,
        'usage_31' => $data->usage_31,
        'po' => $data->po,
        'pr' => $data->pr,
        'saldo_gk' => $data->saldo_gk,
        'VSATKECIL' => $rs->fields['kode_satuan_kecil'],
        'VSATKECIL_JML' => $rs->fields['banyak_kecil'],
        'VKONVERS'       => $this->get_list_satuan($base,$rs->fields['kode_brg']),
        'VSALDO_GK'   => $data->saldo_gudang,
        'VSALDO_RS'   => $data->saldo_rs,
        'alasan_pembelian' => $rs->fields['alasan_pembelian'],
        'saldo_ins_farmasi' => $data->saldo_ins_farmasi, # myTask : print PR
          ));
          
          $tot_before_disc += ($subtotal + ($disc_rp * $rs->fields['banyak']));
          $tot_disc += ($disc_rp * $rs->fields['banyak']);
          $total += $subtotal;
          if($rs->fields['total'] >= 100000000){
              $add_ttd = '';
          }
          else{
              $add_ttd = 'AND id_param_ttd NOT IN (7)';   
          }
          
          $is_fixed_asset = $rs->fields['is_fixed_asset'];
          $is_logistik = $rs->fields['is_logistik'];
          $tpl->parseConcatDynamic('list');
          $rs->movenext();
      }

      $tpl->defineDynamicBlock(array('row_ttd', 'row_httd'));

      if($is_log == 'f')
      {
        $sql_ttd = "SELECT * FROM matriks_param_ttd
                    WHERE mpatid IN (SELECT id_param_ttd 
                        FROM matriks_pr_ttd_detail WHERE mptid in (6)) ORDER by mpatid";

      }
      else
      {

        if($is_fixed_asset == 't')
        {

          $sql_ttd = "SELECT * FROM matriks_param_ttd
                      WHERE mpatid IN (SELECT id_param_ttd 
                          FROM matriks_pr_ttd_detail WHERE mptid in (SELECT max(mptid) FROM matriks_pr_ttd
                      WHERE {$total} > min_value and {$total} < max_value)) ORDER by mpatid";
        }
        else
        {
          $sql_ttd = "SELECT * FROM matriks_param_ttd
                      WHERE mpatid IN (SELECT id_param_ttd 
                          FROM matriks_pr_ttd_detail WHERE mptid in (5) $add_ttd) ORDER by mpatid"; 
        }

      }


      $rt = $base->dbQuery($sql_ttd);
      $jml_data = $rt->recordCount();

      $city = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'city'");
      $tgl_lkp = date('d F Y');

      if($rt->EOF)
      {
        $tpl->assign('row_ttd','tidak ada data');

        $empty_row_head = "<td align='center' width='50%'>{{MENYETUJUI}}</td><td align='center' width='50%'>".$city.", ".$tgl_lkp."</td>";
        $tpl->assign('row_httd', $empty_row_head);
      }
      else
      {
        $no_ttd = 1;
        while(!$rt->EOF)
        {
          if ($no_ttd == 1)
          {
            $head_desc_ttd = $base->getLang('MENYETUJUI');
          }
          elseif ($no_ttd == $jml_data)
            $head_desc_ttd = $city.", ".$tgl_lkp;
          else
            $head_desc_ttd = '';

          $tpl->assignDynamic('row_httd', array(
            'HEAD_DESC_TTD'     => $head_desc_ttd,
            'VCOUNT_HEAD_WIDTH' => 100 / $jml_data,
          ));

          $no_ttd++;
          $tpl->parseConcatDynamic('row_httd');

          // echo $is_log;

          $tpl->assignDynamic('row_ttd',array(
            'NAMA_TTD' => $is_logistik =='t' && $rt->fields['mpatid']=='1' ? 'Kainst Logistik' : $rt->fields['keterangan'],
            'VCOUNT_WIDTH'=> 94/$jml_data,
            ));
          $tpl->parseConcatDynamic('row_ttd');
          $rt->movenext();
        }
      }

      $tpl->assign(array(
        'CONS_TITLE'      => $konsinyasi_title ? $base->getLang('KONSINYASI') : '',
        'VTOT_AFTER_DISC' => $this->format_money($base, $tot_before_disc),
        'VTOT_DISC'       => $this->format_money($base, $tot_disc),
        'VTOT'            => $this->format_money($base, $total),
      ));

      $this->tpl = $tpl;
  }    

  function get_list_satuan($base,$kode_brg)
  {
     $list_satuan = "";

    $cek_ada_satuan_besar = $base->dbGetone("SELECT count(*) FROM barang_satuan WHERE kode_brg = '".$kode_brg."' AND isikecil > 1");
    $get_satuan_asli = $base->dbGetone("SELECT kode_satuan FROM mst_barang WHERE kode_brg = '".$kode_brg."'");

     if($cek_ada_satuan_besar > 0)
     {
        $sql = "SELECT * FROM barang_satuan WHERE kode_brg = '".$kode_brg."' AND kode_satuan NOT IN ('".$get_satuan_asli."') order by isikecil asc";
     }
     else
     {
        $sql = "SELECT * FROM barang_satuan WHERE kode_brg = '".$kode_brg."' AND kode_satuan IN ('".$get_satuan_asli."') order by isikecil asc";

     }


     $rs  = $base->dbQuery($sql);

     if(!$rs->EOF)
     {
        $list_satuan = "";
        while(!$rs->EOF)
        {
          if($cek_ada_satuan_besar > 0 )
          {
          $list_satuan .= "<b>1 ".$rs->fields['kode_satuan']."</b> : ".$rs->fields['isikecil']." ".$get_satuan_asli."<br>"; 

          }
          else
          {
          $list_satuan .= "<b>1 ".$rs->fields['kode_satuan']."</b><br>"; 
            
          }
          $rs->movenext();
        }
        $list_satuan .= "";
     }

     return $list_satuan;
  }
 
  function sub_print_po($base)/*{{{*/
	{  	
      // if($_SESSION['userdata']->pid=='1')$base->db->debug = true;

      /* if($this->get_var('is_pdf') == 'yes')
        $tpl = $base->_get_tpl('print_po_rev_pdf.html');
      else */
			$tpl = $base->_get_tpl('print_po_rev.html');
      $tpl->defineDynamicBlock('list');
      $tpl->defineDynamicBlock('list_cat');
      $tpl->defineDynamicBlock('list_pre');
      $tpl->defineDynamicBlock('list_psi');
      $tpl->defineDynamicBlock('list_nar');
      $tpl->defineDynamicBlock('list_oot');
	  
	  $this->info_rs($base,$tpl);
  
      $kode_spbgb = $this->get_var('kode_spbgb');
      $revno      = $this->get_var('revno');
      $is_log     = $this->get_var('is_log'); 
      $jenis_print     = $this->get_var('jenis_print', 'def'); 
      $gabung     = $this->get_var('gabung', 'f'); 
      $from = $this->get_var('from', '', 'txt');
      $po_id = $this->get_var('po_id', '','txt');
      $is_breakdown = $this->get_var('is_breakdown', 'f');
	  //if($_SESSION['userdata']->pid=='1')$base->db->debug=true;
      $tpl->assign(array(
			'DISP_FROM'	=> $this->get_var('from') == 'convert' ? 'display: none !important' : '',
		'VSID'		=> MYSID,
            'Kode PO'           => $base->getLang('Kode PO'),
            'Tanggal PO'        => $base->getLang('Tanggal PO'),
            'Nama Supplier'     => $base->getLang('Nama Supplier'),
            'Tgl Pengiriman'    => $base->getLang('Tgl Pengiriman'),
            'Alamat Supplier'   => $base->getLang('Alamat Supplier'),
            'Alamat Pengiriman' => $base->getLang('Alamat Pengiriman'),
            'Keterangan'        => $base->getLang('Keterangan'),
            'NAMA ITEM'         => $base->getLang('NAMA ITEM'),
            'SATUAN'            => $base->getLang('SATUAN'),
            'HARGA'             => $base->getLang('HARGA'),
            'DISKON'            => $base->getLang('DISKON'),
            'TOTAL DISKON'      => $base->getLang('TOTAL DISKON'),
            'Potongan Tambahan' => $base->getLang('Potongan Tambahan'),

            //sfii
            'NAMA PRINCIPAL'  => $base->getLang('Principal'),

			'PIC_Terima'		=>$base->getLang('PIC Terima Barang'),
			
			'JAB'				=> $base->dbgetone("SELECT data FROM configs WHERE confname = 'fa_jab'"),
            'NAME'              => $base->dbgetone("SELECT data FROM configs WHERE confname = 'fa_name'"),
            
			'JAB_1'				=>$base->dbgetone("SELECT data FROM configs WHERE confname = 'pojab'"),
			'NAME_1'            => $base->dbgetone("SELECT data FROM configs WHERE confname = 'poname'"),
			
            'KOTA'              => $base->dbGetOne("SELECT data FROM configs WHERE confname='city'"),
            'TANGGAL_LENGKAP'   => date('d F Y'),

            'CHKDEF'   => $jenis_print == 'def' ? 'checked="checked"' : '',
            'CHKCAT'   => $jenis_print == 'cat' ? 'checked="checked"' : '',
            'CHKPRE'   => $jenis_print == 'pre' ? 'checked="checked"' : '',
            'CHKPSI'   => $jenis_print == 'psi' ? 'checked="checked"' : '',
            'CHKNAR'   => $jenis_print == 'nar' ? 'checked="checked"' : '',
            'CHKOOT'   => $jenis_print == 'oot' ? 'checked="checked"' : '',
            'DISPFARM'  => $is_log == 't' ? 'none' : '',
            'ROWSPANTOTAL'  => $is_log == 't' ? '5' : '4',
            'COLSPANTOTAL'  => $is_log == 't' ? '6' : '6',
            'VKODE_SPGB'  => $kode_spbgb,
            'VGABUNG'  => $gabung,
	    'DISPESIGN'  => $from == "esign" ? 'none' : '',

            'VDISPDEF'   => $jenis_print != 'def' ? 'none' : '',
            'VDISPCAT'   => $jenis_print != 'cat' ? 'none' : '',
            'VDISPPRE'   => $jenis_print != 'pre' ? 'none' : '',
            'VDISPPSI'   => $jenis_print != 'psi' ? 'none' : '',
            'VDISPNAR'   => $jenis_print != 'nar' ? 'none' : '',
            'VDISPOOT'   => $jenis_print != 'oot' ? 'none' : '',
	    'DISPNOTES' => $is_log == 't' ? '' : 'none',
      ));

      $addSQL = "";
      // if ($jenis_print == 'pre')
      //   $addSQL .= " AND c.kode_benbrg = 'M004'";
      // elseif ($jenis_print == 'psi')
      //   $addSQL .= " AND c.kode_benbrg = 'M002'";
      // elseif ($jenis_print == 'nar')
      //   $addSQL .= " AND c.kode_benbrg = 'M001'";
      // elseif ($jenis_print == 'oot')
      //   $addSQL .= " AND c.kode_benbrg = 'M003'";

      if($from == "esign") {
        $addWHERE = "WHERE a.po_id = {$po_id}";
      } else {
        $addWHERE = "WHERE b.kode_spbgb='{$kode_spbgb}'";
      }

      if($this->get_var('act')=='actrev')
      {
        //sfii : tambah c.kode_pabrik ,
        $sql = "SELECT b.kode_spbgb, b.tgl_spbgb, b.request_ddate AS tgl_kirim, b.keterangan,
                  (c.nama_brg || '' || (CASE WHEN COALESCE(f.status_item, 2) = 2 THEN '' ELSE ' <font color=''red''>[ CITO ]</font>' END)) AS nama_brg,
                  b.diskon_final, a.*, d.nama_supp, d.alamat_supp, d.tlp, e.fmtcode  ,b.pic_terima,b.alamat_pengiriman, c.komposisi, c.ketbrg,
                  (CASE WHEN g.isikecil = 1 THEN NULL ELSE g.isikecil || ' ' || c.kode_satuan END) AS sat_kecil, h.is_consignee
                  , a.tipe_barang AS tipenya, d.izin_edar, c.ijin_edar, i.otoritas_d AS unit, f.kode_spbgk, c.kel_brg, h.is_fixed_asset
									, COALESCE(b.approve_time_t3, b.approve_time_t2, b.approve_time) AS sign_time
									, b.approve_name AS sign_name
                  , b.po_id, c.kfa_form_display
                FROM spb_gudang_besar_d_backup a
                   INNER JOIN spb_gudang_besar_backup b ON (b.po_id=a.po_id AND b.revno={$revno})
                   INNER JOIN mst_barang c ON (a.kode_brg=c.kode_brg)
                   INNER JOIN mst_supplier d ON (TRIM(d.kode_supp)=TRIM(b.kode_supp))
                   LEFT JOIN gl_currency e ON (e.gcid=a.gcid)
                   LEFT JOIN spb_gudang_kecil_d f ON a.nomorpr_d = f.kode_spbgk_d
                   INNER JOIN barang_satuan g ON g.kode_brg = a.kode_brg AND g.kode_satuan = a.kode_satuan
                   INNER JOIN mst_kel_brg h ON h.kel_brg = c.kel_brg
                   LEFT JOIN mst_otoritas_d i ON i.kode_otoritas_d = b.kode_gk
                WHERE b.kode_spbgb='{$kode_spbgb}' AND a.revno={$revno} $addSQL
                ORDER BY c.nama_brg";
      }
      else
      {
        //sfii : tambah c.kode_pabrik ,
        $sql = "SELECT  (b.kode_spbgb || COALESCE(b.project_code, '')) AS kode_spbgb, b.tgl_spbgb, b.request_ddate AS tgl_kirim, b.term, b.keterangan,
                  (c.nama_brg || '' || (CASE WHEN COALESCE(f.status_item, 2) = 2 THEN '' ELSE ' <font color=''red''>[ CITO ]</font>' END)) AS nama_brg,
                  a.*, d.nama_supp, d.alamat_supp, d.tlp, e.fmtcode, d.fax, d.kontak_person ,b.pic_terima,b.alamat_pengiriman, b.diskon_final, c.komposisi, COALESCE(c.dosis,'')||' '||COALESCE(c.satuan_dosis,'') as ketbrg,--c.ketbrg,
                  b.is_po_turunan, (CASE WHEN g.isikecil = 1 THEN NULL ELSE g.isikecil || ' ' || c.kode_satuan END) AS sat_kecil, h.is_consignee
                  , a.tipe_barang AS tipenya,  d.izin_edar, c.ijin_edar, i.otoritas_d AS unit, f.kode_spbgk, c.kel_brg, h.is_fixed_asset
									, COALESCE(b.approve_time_t3, b.approve_time_t2, b.approve_time) AS sign_time
									, b.approve_name AS sign_name
                  , b.po_id, c.kfa_form_display
                FROM spb_gudang_besar_d a
                   INNER JOIN spb_gudang_besar b ON (b.po_id=a.po_id)
                   INNER JOIN mst_barang c ON (a.kode_brg=c.kode_brg)
                   INNER JOIN mst_supplier d ON (TRIM(d.kode_supp)=TRIM(b.kode_supp))
                   LEFT JOIN gl_currency e ON (e.gcid=a.gcid)
                   LEFT JOIN spb_gudang_kecil_d f ON a.nomorpr_d = f.kode_spbgk_d AND a.kode_brg = f.kode_brg
                   INNER JOIN barang_satuan g ON g.kode_brg = a.kode_brg AND g.kode_satuan = a.kode_satuan
                   INNER JOIN mst_kel_brg h ON h.kel_brg = c.kel_brg
                   LEFT JOIN mst_otoritas_d i ON i.kode_otoritas_d = (CASE WHEN b.is_inpatient IS TRUE THEN 1 ELSE 93 END)--b.kode_gk
                 $addWHERE $addSQL
                ORDER BY c.nama_brg";
      }

      if($gabung == 't'){

      		$sql = "SELECT data_po.kode_brg
						 , data_po.nama_brg
					     , SUM(data_po.banyak) AS banyak
					     , data_po.harga_satuan_curr AS harga_satuan_curr
					     , SUM(data_po.discount_rp) AS discount_rp
					     , MAX(data_po.curr_rate) AS curr_rate
					     , SUM(data_po.subtot) AS subtot
					     , SUM(data_po.diskon_final) AS diskon_final
					     , MAX(data_po.ppnrp) AS ppnrp
					     , MAX(data_po.ongkir) AS ongkir
					     , MAX(data_po.kode_satuan) AS kode_satuan
					     , MAX(data_po.sat_kecil) AS sat_kecil
					     , MAX(data_po.kode_pabrik) AS kode_pabrik
					     , MAX(data_po.tipenya) AS tipenya
					     , MAX(data_po.is_po_turunan) AS is_po_turunan
					     , MAX(data_po.nama_supp) AS nama_supp
					     , MAX(data_po.tgl_spbgb) AS tgl_spbgb
					     , MAX(data_po.tgl_kirim) AS tgl_kirim
					     , MAX(data_po.alamat_supp) AS alamat_supp
					     , MAX(data_po.tlp) AS tlp
					     , MAX(data_po.fax) AS fax
					     , MAX(data_po.kontak_person) AS kontak_person
					     , MAX(data_po.alamat_pengiriman) AS alamat_pengiriman
					     , MAX(data_po.pic_terima) AS pic_terima
					     , MAX(data_po.keterangan) AS keterangan
					     , MAX(data_po.fmtcode) AS fmtcode
					     , MAX(data_po.kode_spbgb) AS kode_spbgb
								, MAX(COALESCE(b.approve_time_t3, b.approve_time_t2, b.approve_time)) AS sign_time
								, MAX(b.approve_name) AS sign_name
						, data_po.kfa_form_display

      				FROM (".$sql.") AS data_po
      				GROUP BY data_po.kode_brg
						   , data_po.nama_brg
					       , data_po.harga_satuan_curr
						, data_po.kfa_form_display
              ORDER BY data_po.nama_brg";

      }

    // $this->myPrint_r($sql);
      $rs = $base->dbQuery($sql);
      $rs_cat = $base->dbQuery($sql);
      $rs_pre = $base->dbQuery($sql);
      $rs_psi = $base->dbQuery($sql);
      $rs_nar = $base->dbQuery($sql);
      $rs_oot = $base->dbQuery($sql);
      
      $term = $base->dbGetOne("SELECT setup_desc FROM global_setup WHERE setup_value='".$rs->fields['term']."'");
      
      $term = ($term=='')?$rs->fields['term']:$term;
      if($rs->recordCount() < 1)
          $tpl->assign('list','');
      $kode_spbgb = $rs->fields['kode_spbgb'];
	  $kode_spbgbs = explode("-",$kode_spbgb);
      $d = new DateParse;
      $diskon_final = $rs->fields['diskon_final'];
      $tpl->assign(array(
           'VKODE_PO_TXT'=> preg_replace('/([^a-zA-Z0-9]+)/', '', $rs->fields['kode_spbgb']),
           'VKODE_PO'    => $rs->fields['kode_spbgb'],
            // 'VKODE_PO'    => $kode_spbgbs[0],
            // 'VREV'        => ($rs->fields['is_po_turunan'] == 't') ? '-'.$kode_spbgbs[1] : $kode_spbgbs[1],
            'VREV'        => '',
            'VNAMA_SUPP'  => $rs->fields['nama_supp'],
            'VTGL_PO'     => $d->dbtstamp2stringina(date('Y-m-d',strtotime($rs->fields['tgl_spbgb']))),
            'VTGL_KIRIM'  => ($rs->fields['tgl_kirim']=='') ? '': $d->dbtstamp2stringina(date('Y-m-d',strtotime($rs->fields['tgl_kirim']))),
            'VALAMAT'     => $rs->fields['alamat_supp'],
            'VNO_TELP'    => $rs->fields['tlp'],
			'VFAX'		  => $rs->fields['fax'],
			'VPERSON'	  => $rs->fields['kontak_person'],
			'IS_LOG'	  => $is_log,
			'VALMT_KIRIM' => $rs->fields['alamat_pengiriman'],
			'VPIC'        => $rs->fields['pic_terima'],
            'VKET'        => str_replace("\n","<br>",$rs->fields['keterangan']),
            'CURR'        => $rs->fields['fmtcode'],
                'VIZIN_EDAR' => $rs->fields['ijin_edar'],
            'VTERM'       => $term,
            'VNO_IZIN'    => $base->dbGetone("SELECT data FROM configs WHERE confname='no_izin'"),
            'VDISKON_FINAL'=> number_format($diskon_final,2,',','.'),
                'VIZIN_PBF'   => $rs->fields['izin_edar'],
                'VUNIT'       => $rs->fields['unit'],
                'app_date' => $d->dbtstamp2hari($rs->fields['sign_time']) .', '. date('d M Y', strtotime($rs->fields['sign_time'])),
                'app_time' => date('H:i:s ', strtotime($rs->fields['sign_time'])) . 'WIB',
								'app_name' => $rs->fields['sign_name'],
                'VPOD_ID' => $rs->fields['po_id'],
      ));
      
      $no = 1;
      $total = 0; 
      $total_ppn_breakdown = 0;
      $ppn  = $rs->fields['ppnrp'] > 0 ? $rs->fields['ppnrp'] / $rs->fields['curr_rate'] : 0;
      $ongkir  = $rs->fields['ongkir'] > 0 ? $rs->fields['ongkir'] / $rs->fields['curr_rate'] : 0;
	//if($_SESSION['userdata']->pid==1) echo $ppn . ' :: ' . $rs->fields['ppnrp'] .' / '. $rs->fields['curr_rate'];
      $gcid = $rs->fields['gcid'];
      $show = 5;
      while(!$rs->EOF)
      {
          if ($rs->fields['is_consignee'] == 't') $konsinyasi_title = true;

          $disc   = ($rs->fields['discount_rp']/$rs->fields['curr_rate'])*$rs->fields['banyak'];
          $subtot = $rs->fields['subtot']/$rs->fields['curr_rate'];

          if ($rs->fields['is_fixed_asset'] == 't' && $is_breakdown == 't' && $rs->fields['ppnrp'] == 0) {
		  $dpp = $subtot / 1.11; // Mendapatkan nilai subtotal murni (tanpa pajak)
		  $ppn_asset = $subtot - $dpp; // Mendapatkan nilai PPN 11%
		  $total_ppn_breakdown += $ppn_asset; // Masukkan ke penampung PPN
          }

          $total  = $total + $subtot;
          
          //format tampilan
          if($gcid=='1')
          {
            $disc     = number_format($disc,2,',','.');
            $subtot   = number_format($subtot,2,',','.');
            $discount = (number_format($rs->fields['discount'],2,',',''));
            $harga    = number_format($rs->fields['harga_satuan_curr'],2,',','.');
          }
          else
          {
            $disc     = number_format($disc,2,'.',',');
            $subtot   = number_format($subtot,2,'.',',');
            $discount = (number_format($rs->fields['discount'],2,'.',''));
            $harga    = number_format($rs->fields['harga_satuan_curr'],2,'.',',');
          }
          //sfii
          $kd_principal  = $rs->fields['kode_pabrik'];

          $tipe_barang = '';
          switch ($rs->fields['tipenya']) {
          	case '1':
          		# code...
          		$tipe_barang = 'Barang Cito';
          		break;
          	case '2':
          		# code...
          		$tipe_barang = 'Konsinyasi';
          		break;
          	case '3':
          		# code...
          		$tipe_barang = 'Beli Putus (Pembelian Normal)';
          		break;
          	default:
          		# code...
          		$tipe_barang = '';
          		break;
          }

         // echo $kd_principal;
          $rs_sat_besar = $base->dbQuery("SELECT kode_satuan, isikecil FROM barang_satuan WHERE kode_brg = '".$rs->fields['kode_brg']."' ORDER BY isikecil DESC LIMIT 1");
          $rs_sat_kecil = $base->dbQuery("SELECT kode_satuan, isikecil FROM barang_satuan WHERE kode_brg = '".$rs->fields['kode_brg']."' ORDER BY isikecil ASC LIMIT 1");

          $tpl->assignDynamic('list',array(
                'VNO'         => $no++,
								'VKODE_BRG'	  => $rs->fields['kode_brg'],
                'VNAMA_ITEM'  => strtoupper($rs->fields['nama_brg']),
                'VHARGA'      => $harga,
                'VJML'        => $rs->fields['banyak'],
                'VTERBILANG'  => $base->money2string($rs->fields['banyak'], $_SESSION['language']),
                'VSATUAN'     => $rs->fields['kode_satuan'],
                'VKONVERS'    => $this->get_list_satuan($base, $rs->fields['kode_brg']),
                'VSAT_SM'     => $rs->fields['sat_kecil'],
                'VIZIN_PBF'   => $rs->fields['izin_edar'],
                'VKELBRG'     => $rs->fields['kel_brg'],
                'VIS_ASET'    => ($rs->fields['is_fixed_asset'] == 't')? 'Aset' : 'Non Aset',
                'VDISKON'     => $discount,
                'VAFTER_DISC' => $disc,
                'VSUB_TOTAL'  => $subtot,
                'VTIPE_BARANG'  => $tipe_barang,
                'SHOW_HRG'    => "showme".$show,
                'SHOW_DISC'   => "showme".++$show,
                'SHOW_AFT'    => "showme".++$show,
                'SHOW_SUBTOT' => "showme".++$show,
                //sfii
                'VNAMA_PRINCIPAL' => $base->dbGetOne("SELECT nama_pabrik FROM mst_pabrik where kode_pabrik='".$kd_principal."'"),//mencari nama pabrik
                'VSATBESAR_JML'       => $rs_sat_besar->fields['isikecil'],
                'VSATBESAR'    => $rs_sat_besar->fields['kode_satuan'],
                'VSATKECIL' => $rs_sat_kecil->fields['kode_satuan'],
                'VSATKECIL_JML' => $rs_sat_kecil->fields['isikecil'],
								'VKODE_PR' => $rs->fields['kode_spbgk'],
          ));
          
          $show++;
					
      //Nomor PR
      if($nomor_pr != $rs->fields['kode_spbgk']){
        $Arr_nomorpr[] = $rs->fields['kode_spbgk'];
        $nomor_pr = $rs->fields['kode_spbgk'];
      }

          $tpl->parseConcatDynamic('list');
          $rs->movenext();
      }

      #CATALOGUE
      $no1 = 1;
      while(!$rs_cat->EOF)
      {
          if ($rs_cat->fields['is_consignee'] == 't') $konsinyasi_title_cat = true;

          $disc   = ($rs_cat->fields['discount_rp']/$rs_cat->fields['curr_rate'])*$rs_cat->fields['banyak'];
          $subtot = $rs_cat->fields['subtot']/$rs_cat->fields['curr_rate'];
          $total  = $total + $subtot;
          
          //format tampilan
          if($gcid=='1')
          {
            $disc     = number_format($disc,2,',','.');
            $subtot   = number_format($subtot,2,',','.');
            $discount = (number_format($rs_cat->fields['discount'],3,',',''));
            $harga    = number_format($rs_cat->fields['harga_satuan_curr'],2,',','.');
          }
          else
          {
            $disc     = number_format($disc,2,'.',',');
            $subtot   = number_format($subtot,2,'.',',');
            $discount = (number_format($rs_cat->fields['discount'],3,'.',''));
            $harga    = number_format($rs_cat->fields['harga_satuan_curr'],2,'.',',');
          }

          $sat_besar = $base->dbGetOne("SELECT a.kode_satuan FROM barang_satuan a INNER JOIN mst_barang b ON a.kode_brg = b.kode_brg WHERE b.kode_brg = '".$rs_cat->fields['kode_brg']."' AND a.kode_satuan != b.kode_satuan");
          if (empty($sat_besar)) {
            $sb = $rs_cat->fields['kode_satuan'];
          }else{
            $sb = $sat_besar;
          }
          
          $tpl->assignDynamic('list_cat',array(
                'VNO'         => $no1++,
                'VKODE_BRG'   => $rs_cat->fields['kode_brg'],
                'VNAMA_ITEM'  => strtoupper($rs_cat->fields['nama_brg']),
                'VHARGA'      => $harga,
                'VJML'        => $rs_cat->fields['banyak'],
                'VSATUAN'     => $rs_cat->fields['kode_satuan'],
                'VSAT_SM'     => $rs_cat->fields['sat_kecil'],
                'VDISKON'     => $discount,
                'VAFTER_DISC' => $disc,
                'VSUB_TOTAL'  => $subtot,
                'SHOW_HRG'    => "showme".$show,
                'SHOW_DISC'   => "showme".++$show,
                'SHOW_AFT'    => "showme".++$show,
                'SHOW_SUBTOT' => "showme".++$show,
                'VNAMA_SUPPL' => $rs_cat->fields['nama_supp'],
                'VSAT_BESAR'  => $sb,
          ));
          
          $show++;
          $tpl->parseConcatDynamic('list_cat');
          $rs_cat->movenext();
      }

      if ($rs_pre->EOF)
        $tpl->assign('list_pre', '');

      #PREKUSOR
      $no2 = 1;
			$subtot_all = 0;
      
      while(!$rs_pre->EOF)
      {
          if ($rs_pre->fields['is_consignee'] == 't') $konsinyasi_title_pre = true;

          $disc   = ($rs_pre->fields['discount_rp']/$rs_pre->fields['curr_rate'])*$rs_pre->fields['banyak'];
          $subtot = $rs_pre->fields['subtot']/$rs_pre->fields['curr_rate'];

          if ($rs->fields['is_fixed_asset'] == 't' && $is_breakdown == 't' && $rs->fields['ppnrp'] == 0) {
		 $dpp = $subtot / 1.11;
		 $ppn_asset = $subtot - $dpp;
		 $subtot = $dpp; // Subtotal diubah menjadi DPP (nilai murni sebelum PPN)
          }

          $total  = $total + $subtot;
					$subtot_all += $subtot;
          
          //format tampilan
          if($gcid=='1')
          {
            $disc     = number_format($disc,2,',','.');
            $subtot   = number_format($subtot,2,',','.');
            $discount = (number_format($rs_pre->fields['discount'],3,',',''));
            $harga    = number_format($rs_pre->fields['harga_satuan_curr'],2,',','.');
          }
          else
          {
            $disc     = number_format($disc,2,'.',',');
            $subtot   = number_format($subtot,2,'.',',');
            $discount = (number_format($rs_pre->fields['discount'],3,'.',''));
            $harga    = number_format($rs_pre->fields['harga_satuan_curr'],2,'.',',');
          }

          $sat_besar = $base->dbGetOne("SELECT a.kode_satuan FROM barang_satuan a INNER JOIN mst_barang b ON a.kode_brg = b.kode_brg WHERE b.kode_brg = '".$rs_pre->fields['kode_brg']."' AND a.kode_satuan != b.kode_satuan");
          if (empty($sat_besar)) {
            $sb = $rs_pre->fields['kode_satuan'];
          }else{
            $sb = $sat_besar;
          }

          $tpl->assignDynamic('list_pre',array(
                'VNO'           => $no2++,
                'VKODE_BRG'     => $rs_pre->fields['kode_brg'],
                'VNAMA_ITEM'    => strtoupper($rs_pre->fields['nama_brg']),
                'VHARGA'        => $harga,
                'VJML'          => $rs_pre->fields['banyak'],
                'VSATUAN'       => $rs_pre->fields['kode_satuan'],
                'VSAT_SM'       => $rs_pre->fields['sat_kecil'],
                'VDISKON'       => $discount,
                'VAFTER_DISC'   => $disc,
                'VSUB_TOTAL'    => $subtot,
                'SHOW_HRG'      => "showme".$show,
                'SHOW_DISC'     => "showme".++$show,
                'SHOW_AFT'      => "showme".++$show,
                'SHOW_SUBTOT'   => "showme".++$show,
                'VNAMA_SUPPL'   => $rs_pre->fields['nama_supp'],
                'VSAT_BESAR'    => $sb,
                'VKOMPOSISI'    => $rs_pre->fields['komposisi'],
		'VBENTUK_KEKU'  => $rs_pre->fields['kfa_form_display'].', '.$rs_pre->fields['ketbrg'],
                'VJML_TXT'      => $base->money2string($rs_pre->fields['banyak'], $_SESSION['language']),
          ));
          
          $show++;
          $tpl->parseConcatDynamic('list_pre');
          $rs_pre->movenext();
      }

      if ($rs_psi->EOF)
        $tpl->assign('list_psi', '');

      #PSIKOTROPIKA

      $no3 = 1;
      while(!$rs_psi->EOF)
      {


          if ($rs_psi->fields['is_consignee'] == 't') $konsinyasi_title_psi = true;

          $tpl->assignDynamic('list_psi',array(
            'VNO'           => $no3++,
            'VNAMA_ITEM'    => strtoupper($rs_psi->fields['nama_brg']),
            'VJML'          => $rs_psi->fields['banyak'],
            'VSATUAN'       => $rs_psi->fields['kode_satuan'],
            'VSAT_SM'       => $rs_psi->fields['sat_kecil'],
            'VKOMPOSISI'    => $rs_psi->fields['komposisi'],
            'VBENTUK_KEKU'  => $rs_psi->fields['kfa_form_display'].', '.$rs_psi->fields['ketbrg'],
            'VJML_TXT'      => $base->money2string($rs_psi->fields['banyak'], $_SESSION['language']),
          ));
          
          $show++;
          $tpl->parseConcatDynamic('list_psi');
          $rs_psi->movenext();
      }
						

      #NARKOTIKA
      if ($rs_nar->EOF)
        $tpl->assign('list_nar', '');

     

      $no4 = 1;
      while(!$rs_nar->EOF)
      {


          if ($rs_nar->fields['is_consignee'] == 't') $konsinyasi_title_nar = true;

          $tpl->assignDynamic('list_nar',array(
            'VNO'           => $no4++,
            'VNAMA_ITEM'    => strtoupper($rs_nar->fields['nama_brg']),
            'VJML'          => $rs_nar->fields['banyak'],
            'VSATUAN'       => $rs_nar->fields['kode_satuan'],
            'VSAT_SM'       => $rs_nar->fields['sat_kecil'],
            'VKOMPOSISI'    => $rs_nar->fields['komposisi'],
            'VBENTUK_KEKU'  => $rs_nar->fields['ketbrg'],
            'VJML_TXT'      => $base->money2string($rs_nar->fields['banyak'], $_SESSION['language']),
          ));
          
          $show++;
          $tpl->parseConcatDynamic('list_nar');
          $rs_nar->movenext();
      }

       #NARKOTIKA
      if ($rs_oot->EOF)
        $tpl->assign('list_oot', '');

     

      $no5 = 1;
      while(!$rs_oot->EOF)
      {


          if ($rs_oot->fields['is_consignee'] == 't') $konsinyasi_title_oot = true;

          $tpl->assignDynamic('list_oot',array(
            'VNO'           => $no5++,
            'VNAMA_ITEM'    => strtoupper($rs_oot->fields['nama_brg']),
            'VJML'          => $rs_oot->fields['banyak'],
            'VSATUAN'       => $rs_oot->fields['kode_satuan'],
            'VSAT_SM'       => $rs_oot->fields['sat_kecil'],
            'VKOMPOSISI'    => $rs_oot->fields['komposisi'],
            'VBENTUK_KEKU'  => $rs_oot->fields['kfa_form_display'].', '.$rs_oot->fields['ketbrg'],
            'VJML_TXT'      => $base->money2string($rs_oot->fields['banyak'], $_SESSION['language']),
          ));
          
          $show++;
          $tpl->parseConcatDynamic('list_oot');
          $rs_oot->movenext();
      }

      $ppn = $ppn + $total_ppn_breakdown;

      $subtot_all = $subtot_all - $total_ppn_breakdown;

      //format tampilan
      if($gcid=='1')
      {
        $vtotal       = number_format($total,2,',','.');
        $vsubtot_all  = number_format($subtot_all,2,',','.');
        $vppn         = number_format($ppn,2,',','.');
        $vongkir         = number_format($ongkir,2,',','.');
        $vgrand_total = number_format($subtot_all-$diskon_final+$ppn+$ongkir,2,',','.');
      }
      else
      {
        $vtotal       = number_format($total,2,'.',',');
        $vsubtot_all  = number_format($subtot_all,2,'.',',');
        $vppn         = number_format($ppn,2,'.',',');
        $vongkir         = number_format($ongkir,2,',','.');
        $vgrand_total = number_format($subtot_all-$diskon_final+$ppn+$ongkir,2,'.',',');
      }
	#echo($tvotal);
     $tot_po = $total+$ppn;
     //if($_SESSION['userdata']->pid=='1') var_dump($vgrand_total,$tot_po,$is_log);
     
      $seupasi = '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;';
      if(($tot_po<1) OR ($is_log=='t')) //LOGISTIK
      {
				//$nama1 = $base->dbGetOne("SELECT coalesce(data,'-') FROM configs WHERE confname='pr_name'");
				$nama1 = (!empty($_SESSION['userdata']->pid)) ? $base->dbGetOne("SELECT name_real FROM person WHERE pid=".$_SESSION['userdata']->pid) : $this->get_var('user');
				$nama1 = (($nama1=='')||($nama1=='-'))? $seupasi : ucwords(strtolower($nama1));
          
				$nama2 = $base->dbGetOne("SELECT coalesce(data,'-') FROM configs WHERE confname='head_pr_name'");
				$nama2 = (($nama2=='')||($nama2=='-'))? $seupasi :ucwords(strtolower($nama2));
          
				$nama3 = $base->dbGetOne("SELECT coalesce(data,'-') FROM configs WHERE confname='dir_name1'");
				//$nama3 = (($nama3=='')||($nama3=='-'))? $seupasi:ucwords(strtolower($nama3));
				$nama3 = (($nama3=='')||($nama3=='-'))? $seupasi:$nama3;
          
				$tpl->assign(array(
				 'DISPLOG'  => '',
				 #'DISPFARM'  => 'none',
         'TTD_JAB1'  => $base->dbGetOne("SELECT data FROM configs WHERE confname='pr_jab'"),
         'TTD_NAME1' => $nama1,
         'TTD_JAB2'  => $base->dbGetOne("SELECT data FROM configs WHERE confname='head_pr_jab'"),
         'TTD_NAME2' => $nama2,
         'TTD_JAB3'  => $base->dbGetOne("SELECT data FROM configs WHERE confname='dir_jab'"),
         'TTD_NAME3' => $nama3,
         'TTD_NAME4' => $seupasi,
				));
                  //if($_SESSION['userdata']->pid=='2') var_dump($vgrand_total."masuk");
      }
      else
      {
          $nama1 = $base->dbGetOne("SELECT coalesce(data,'-') FROM configs WHERE confname='head_pr_name'");
		  //$nama1 = $base->dbGetOne("SELECT name_real FROM person WHERE pid=".$_SESSION['userdata']->pid);
		  $nama1 = (($nama1=='')||($nama1=='-'))? $seupasi:ucwords(strtolower($nama1));
          
          $nama2 = $base->dbGetOne("SELECT coalesce(data,'-') FROM configs WHERE confname='dir_name2'");
		  $nama2 = (($nama2=='')||($nama2=='-'))? $seupasi:ucwords(strtolower($nama2));
          
          $nama3 = $base->dbGetOne("SELECT coalesce(data,'-') FROM configs WHERE confname='dir_name1'");
		  $nama3 = (($nama3=='')||($nama3=='-'))? $seupasi:ucwords(strtolower($nama3));

      $nama_pemesan = '';

      if ( $kode_spbgb )
      {
        $nama_pemesan = $base->dbGetOne("SELECT b.name_real FROM spb_gudang_besar a join person b ON b.pid = a.create_id WHERE a.kode_spbgb = '" . $kode_spbgb ."'");
      }
         
         $tpl->assign(array(
		 'DISPLOG'  => 'none',
		 #'DISPFARM'  => '',
         'TTD_JAB1'  => $base->dbGetOne("SELECT data FROM configs WHERE confname='head_pr_jab'"),
         'TTD_NAME1' => $nama1,
         'TTD_JAB2'  => $base->dbGetOne("SELECT data FROM configs WHERE confname='dir_jab'"),
         'TTD_NAME2' => $nama2,
         'TTD_JAB3'  => $base->dbGetOne("SELECT data FROM configs WHERE confname='dir_jab'"),
         'TTD_NAME3' => $nama3,
         'TTD_NAME4' => $nama_pemesan ? $nama_pemesan : $seupasi,
         'APOTEKER'  => $base->dbGetOne("SELECT data FROM configs WHERE confname='apoteker'"),
         ));
   
      }
      
        $company =  $base->dbGetOne("select data from configs where confname='company_name'");
		$address =  $base->dbGetOne("select data from configs where confname='company_address'");
		$phone   =  $base->dbGetOne("select data from configs where confname='company_phone'");
		$city    =  $base->dbGetOne("select data from configs where confname='city'");
		$provinsi=  $base->dbGetOne("select data from configs where confname='provinsi'");
		$vimg = $base->dbgetone("SELECT data FROM configs WHERE confname = 'logo_print' ");
		$vfax=  $base->dbGetOne("select data from configs where confname='company_fax'");
		
		$tpl->assign(array(
		'VCOMPANY'	=> $base->getLang($company),
		'VADDRESS'	=> $base->getLang($address),
		'PHONEFAX'	=> $base->getLang('Phone/Fax'),
		'VLOGO'		=> $vimg,
		'VFAX_RS'		=> $vfax,
		'VPHONE'	=> $phone,
		'VCITY'	=> $city,
        'VPROV'     => $provinsi,
		));
			
      // echo $kode_spbgb;
      $supp = $base->dbQuery("SELECT 
                                d.nama_supp, d.kode_supp, d.alamat_supp, d.tlp, h.is_fixed_asset, a.ppnrp
                                FROM spb_gudang_besar_d a
                                INNER JOIN spb_gudang_besar b ON (b.po_id=a.po_id)
                                INNER JOIN mst_barang c ON (a.kode_brg=c.kode_brg)
                                INNER JOIN mst_supplier d ON (TRIM(d.kode_supp)=TRIM(b.kode_supp))
                                INNER JOIN mst_kel_brg h ON h.kel_brg = c.kel_brg
                                LEFT JOIN gl_currency e ON (e.gcid=a.gcid)
                                WHERE b.kode_spbgb='{$this->get_var('kode_spbgb')}'
                                GROUP by d.kode_supp, h.is_fixed_asset, a.ppnrp
                                ORDER BY d.nama_supp");
      $disp_g1 = '';
      $disp_g2 = '';

      if($gabung == 't'){

      		$disp_g1 = 'none';
      		$disp_g2 = '';

      }else{

      		$disp_g1 = '';
      		$disp_g2 = 'none';

      }

		//echo $subtot_all-$diskon_final+$ppn+$ongkir." <--- TOTAL";	
		$terbilang_num = explode(".", ($subtot_all-$diskon_final+$ppn+$ongkir));
    $vtotal_terbilang = $terbilang_num[0];
		//die();
    $terbilang = ucwords($base->money2string($vtotal_terbilang,$language));
			
      $tpl->assign(array(
            'CONS_TITLE'      => $konsinyasi_title ? $base->getLang('KONSINYASI') : '',
            'CONS_TITLE_CAT'  => $konsinyasi_title_cat ? $base->getLang('KONSINYASI') : '',
            'CONS_TITLE_PRE'  => $konsinyasi_title_pre ? $base->getLang('KONSINYASI') : '',
            'CONS_TITLE_PSI'  => $konsinyasi_title_psi ? $base->getLang('KONSINYASI') : '',
            'CONS_TITLE_NAR'  => $konsinyasi_title_nar ? $base->getLang('KONSINYASI') : '',
            'CONS_TITLE_OOT'  => $konsinyasi_title_oot ? $base->getLang('KONSINYASI') : '',
            'VDISP_G1'        => $disp_g1,
            'VDISP_G2'        => $disp_g2,
            'VTOTAL'        => $vsubtot_all,
            'VPPN'          => $vppn,
            'VONGKIR'          => $vongkir,
            'VGRAND_TOTAL'  => $vgrand_total,
            'VTERBILANG'    => $terbilang . ' RUPIAH',
            'VNOMERPR'      => implode(", ", $Arr_nomorpr),
            'SHOW_TOT'      => "showme".$show,
            'SHOW_DISC_FINAL'      => "showme".++$show,
            'SHOW_PPN'      => "showme".++$show,
            'SHOW_ONGKIR'      => "showme".++$show,
            'DISP_ONGKIR'      => '',
            'SHOW_GRAND'    => "showme".++$show,
            'VJUM'           => $show,
            'VTGL'           => date('d-m-Y'),
            'VNAMA_SUPPLIER'  => $supp->fields['nama_supp'],
            'VALAMAT_SUPP'    => $supp->fields['alamat_supp'],
            'VTELP_SUPP'    => $supp->fields['tlp'],
            'VAPOTEKER'    => $base->dbGetOne("SELECT data FROM configs WHERE confname = 'apoteker'"),
            'VAPOTEKER_SIPA'    => $base->dbGetOne("SELECT data FROM configs WHERE confname = 'apotek_sp'"),
            'VNAMA_PENYELENGGARA'    => $base->dbGetOne("SELECT data FROM configs WHERE confname = 'nama_penyelenggara'"),
            'RS NAME'    => $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ar_company_rek'"),
            'IS_BREAKDOWN' => $is_breakdown,
            'LABEL_BREAKDOWN' => $is_breakdown == 't' ? 'Normal View' : 'Breakdown PPN Asset',
            'VDISP_PPN_ASSET' => ($supp->fields['is_fixed_asset'] == 't' && $supp->fields['ppnrp'] == 0) ? '' : 'none',
      ));
      
      $this->tpl = $tpl;
  }/*}}}*/  
  
  
  function sub_print_po2($base)/*{{{*/
  {  	
      $tpl = $base->_get_tpl('print_po_rev2.html');
      $tpl->defineDynamicBlock('list');
  
      $kode_spbgb = $this->get_var('kode_spbgb');
      $revno      = $this->get_var('revno');
      $is_log     = $this->get_var('is_log'); 
	  //$base->db->debug=true;
      $tpl->assign(array(
            'Kode PO'           => $base->getLang('Kode PO'),
            'Tanggal PO'        => $base->getLang('Tanggal PO'),
            'Nama Supplier'     => $base->getLang('Nama Supplier'),
            'Tgl Pengiriman'    => $base->getLang('Tgl Pengiriman'),
            'Alamat Supplier'   => $base->getLang('Alamat Supplier'),
            'Alamat Pengiriman' => $base->getLang('Alamat Pengiriman'),
            'Keterangan'        => $base->getLang('Keterangan'),
            'NAMA ITEM'         => $base->getLang('NAMA ITEM'),
            'SATUAN'            => $base->getLang('SATUAN'),
            'HARGA'             => $base->getLang('HARGA'),
            'DISKON'            => $base->getLang('DISKON'),
            'TOTAL DISKON'      => $base->getLang('TOTAL DISKON'),
            'Potongan Tambahan' => $base->getLang('Potongan Tambahan'),
			'PIC_Terima'		=>$base->getLang('PIC Terima Barang'),
			
			'JAB'				=> $base->dbgetone("SELECT data FROM configs WHERE confname = 'fa_jab'"),
            'NAME'              => $base->dbgetone("SELECT data FROM configs WHERE confname = 'fa_name'"),
            
			'JAB_1'				=>$base->dbgetone("SELECT data FROM configs WHERE confname = 'pojab'"),
			'NAME_1'            => $base->dbgetone("SELECT data FROM configs WHERE confname = 'poname'"),
			
            'KOTA'              => $base->dbGetOne("SELECT data FROM configs WHERE confname='city'"),
            'TANGGAL_LENGKAP'   => date('d F Y')
      ));
      
      if($this->get_var('act')=='actrev')
      {
        $sql = "SELECT b.kode_spbgb, b.tgl_spbgb, b.request_ddate AS tgl_kirim, b.keterangan, c.nama_brg, 
                       a.*, d.nama_supp, d.alamat_supp, d.tlp, e.fmtcode  ,b.pic_terima,b.alamat_pengiriman
                FROM spb_gudang_besar_d_backup a
                   INNER JOIN spb_gudang_besar_backup b ON (b.po_id=a.po_id AND b.revno={$revno})
                   INNER JOIN mst_barang c ON (a.kode_brg=c.kode_brg)
                   INNER JOIN mst_supplier d ON (TRIM(d.kode_supp)=TRIM(b.kode_supp))
                   LEFT JOIN gl_currency e ON (e.gcid=a.gcid)
                WHERE b.kode_spbgb='{$kode_spbgb}' AND a.revno={$revno}
                ORDER BY c.nama_brg";
      }
      else
      {
        $sql = "SELECT (b.kode_spbgb || COALESCE(b.project_code, '')) AS kode_spbgb, b.tgl_spbgb, b.request_ddate AS tgl_kirim, b.term, b.keterangan, c.nama_brg, 
                       a.*, d.nama_supp, d.alamat_supp, d.tlp, e.fmtcode, d.fax, d.kontak_person ,b.pic_terima,b.alamat_pengiriman
                FROM spb_gudang_besar_d a
                   INNER JOIN spb_gudang_besar b ON (b.po_id=a.po_id)
                   INNER JOIN mst_barang c ON (a.kode_brg=c.kode_brg)
                   INNER JOIN mst_supplier d ON (TRIM(d.kode_supp)=TRIM(b.kode_supp))
                   LEFT JOIN gl_currency e ON (e.gcid=a.gcid)
                WHERE b.kode_spbgb='{$kode_spbgb}'
                ORDER BY c.nama_brg";
      }
      
      $rs = $base->dbQuery($sql);
      
      $term = $base->dbGetOne("SELECT setup_desc FROM global_setup WHERE setup_value='".$rs->fields['term']."'");
      
      $term = ($term=='')?$rs->fields['term']:$term;
      if($rs->recordCount() < 1)
          $tpl->assign('list','');
      $kode_spbgb = $rs->fields['kode_spbgb'];
			$kode_spbgbs = explode("-",$kode_spbgb);
      $tpl->assign(array(
//            'VKODE_PO'    => $rs->fields['kode_spbgb'],
            'VKODE_PO'    => $kode_spbgbs[0],
						'VREV'    => $kode_spbgbs[1],
            'VNAMA_SUPP'  => $rs->fields['nama_supp'],
            'VTGL_PO'     => date('d F Y',strtotime($rs->fields['tgl_spbgb'])),
            'VTGL_KIRIM'  => ($rs->fields['tgl_kirim']=='') ? '': date('d F Y',strtotime($rs->fields['tgl_kirim'])),
            'VALAMAT'     => $rs->fields['alamat_supp'],
            'VNO_TELP'    => $rs->fields['tlp'],
			'VFAX'		  => $rs->fields['fax'],
			'VPERSON'	  => $rs->fields['kontak_person'],
			'VALMT_KIRIM' => $rs->fields['alamat_pengiriman'],
			'VPIC' => $rs->fields['pic_terima'], 
//            'VKET'        => $rs->fields['keterangan'],
						'VKET'        => str_replace("\n","<br>",$rs->fields['keterangan']),
            'CURR'        => $rs->fields['fmtcode'],
            'VTERM'       => $term,
            
      ));
      
      $no = 1;
      $total = 0;
      $ppn  = $rs->fields['ppnrp'] / $rs->fields['curr_rate'];
      $gcid = $rs->fields['gcid'];
      $show = 5;
      while(!$rs->EOF)
      {
          $disc   = ($rs->fields['discount_rp']/$rs->fields['curr_rate'])*$rs->fields['banyak'];
          $subtot = $rs->fields['subtot']/$rs->fields['curr_rate'];
          $total  = $total + $subtot;
          
          //format tampilan
          if($gcid=='1')
          {
            $disc     = number_format($disc,2,',','.');
            $subtot   = number_format($subtot,2,',','.');
            $discount = (number_format($rs->fields['discount'],2,',',''));
            $harga    = number_format($rs->fields['harga_satuan_curr'],2,',','.');
          }
          else
          {
            $disc     = number_format($disc,2,'.',',');
            $subtot   = number_format($subtot,2,'.',',');
            $discount = (number_format($rs->fields['discount'],2,'.',''));
            $harga    = number_format($rs->fields['harga_satuan_curr'],2,'.',',');
          }
          
          $tpl->assignDynamic('list',array(
                'VNO'         => $no++,
				'VKODE_BRG'	  => $rs->fields['kode_brg'],
                'VNAMA_ITEM'  => $rs->fields['nama_brg'],
                'VHARGA'      => $harga,
                'VJML'        => $rs->fields['banyak'],
                'VSATUAN'     => $rs->fields['kode_satuan'],
                'VDISKON'     => $discount,
                'VAFTER_DISC' => $disc,
                'VSUB_TOTAL'  => $subtot,
                'SHOW_HRG'    => "showme".$show,
                'SHOW_DISC'   => "showme".++$show,
                'SHOW_AFT'    => "showme".++$show,
                'SHOW_SUBTOT' => "showme".++$show,
          ));
          
          $show++;
          $tpl->parseConcatDynamic('list');
          $rs->movenext();
      }
      //format tampilan
      if($gcid=='1')
      {
        $vtotal       = number_format($total,2,',','.');
        $vppn         = number_format($ppn,2,',','.');
        $vgrand_total = number_format($total+$ppn,0,',','.');
      }
      else
      {
        $vtotal       = number_format($total,2,'.',',');
        $vppn         = number_format($ppn,2,'.',',');
        $vgrand_total = number_format($total+$ppn,0,'.',',');
      }
	#echo($tvotal);
     $tot_po = $total+$ppn;
     //if($_SESSION['userdata']->pid=='1') var_dump($vgrand_total,$tot_po,$is_log);
      if(($tot_po<15000000) OR ($is_log=='t'))
      {
		  $nama=$base->dbGetOne("SELECT coalesce(data,'-') FROM configs WHERE confname='pr_name'");
		  $nama=($nama!='-')?$nama:'&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;';
           $tpl->assign(array(
                 'TTD_JAB1'  => $base->dbGetOne("SELECT data FROM configs WHERE confname='pr_jab'"),
                 'TTD_NAME1' => $nama,
                 'TTD_JAB2'  => $base->dbGetOne("SELECT data FROM configs WHERE confname='head_pr_jab'"),
                 'TTD_NAME2' => $base->dbGetOne("SELECT data FROM configs WHERE confname='head_pr_name'"),
                 'TTD_JAB3'  => $base->dbGetOne("SELECT data FROM configs WHERE confname='dir_jab'"),
                 'TTD_NAME3' => $base->dbGetOne("SELECT data FROM configs WHERE confname='dir_name2'"),
                 ));
                  //if($_SESSION['userdata']->pid=='2') var_dump($vgrand_total."masuk");
      }
      else
      {
            $tpl->assign(array(
                 'TTD_JAB1'  => $base->dbGetOne("SELECT data FROM configs WHERE confname='head_pr_jab'"),
                 'TTD_NAME1' => $base->dbGetOne("SELECT data FROM configs WHERE confname='head_pr_name'"),
                 'TTD_JAB2'  => $base->dbGetOne("SELECT data FROM configs WHERE confname='dir_jab'"),
                 'TTD_NAME2' => $base->dbGetOne("SELECT data FROM configs WHERE confname='dir_name2'"),
                 'TTD_JAB3'  => $base->dbGetOne("SELECT data FROM configs WHERE confname='dir_jab'"),
                 'TTD_NAME3' => $base->dbGetOne("SELECT data FROM configs WHERE confname='dir_name1'"),
                 ));
           
      }
      
      $tpl->assign(array(
            'VTOTAL'        => $vtotal,
            'VPPN'          => $vppn,
            'VGRAND_TOTAL'  => $vgrand_total,
            'SHOW_TOT'      => "showme".$show,
            'SHOW_PPN'      => "showme".++$show,
            'SHOW_GRAND'    => "showme".++$show,
            'VJUM'           => $show,
      ));
      
      $this->tpl = $tpl;
  }/*}}}*/  
  
  //add by zuly
  function sub_popup_select_order_lab($base)/*{{{*/
   {
  	#$base->db->debug = true; # DEBUG
    $tpl = $base->_get_tpl('select_order_lab.html');
    $tpl->defineDynamicBlock(array('row','listTanpaPR'));

	$keyw       = trim($this->get_var('keyw',''));
	$kode_supp  = $this->get_var('kode_supp');
    $asalbarang = $this->get_var('asal_barang');
    $curr_rate  = $this->get_var('curr_rate');
    $is_log     = $this->get_var('is_log');
    $is_lab     = $this->get_var('is_lab');
    
    $addSql = "";
    
    if($keyw !='')
        $addSql .= " AND (UPPER(a.kode_brg) LIKE UPPER('%".$keyw."%') 
					 OR UPPER(d.nama_brg) LIKE UPPER('%".$keyw."%') 
					 OR UPPER(a.note) LIKE UPPER('%".$keyw."%'))";
		
	if($kode_supp != '')
		$sql_kd_supp = "AND a.kode_supp='{$kode_supp}'";
	
    if($asalbarang=='reguler') {
        $sql ="SELECT a.kode_spbgk_d, '-1' AS apidd, '-1' AS apid, a.banyak AS jum_order, sum(COALESCE(b.banyak,0)) AS jumlah_po, 
              (a.banyak - sum(COALESCE(b.banyak,0))) AS jum_belum, a.kode_satuan, 
               a.harga_dasar AS harga, a.discount As diskon, a.kode_brg, d.nama_brg, c.tgl_spbgk, a.note,a.lodid
               FROM spb_gudang_kecil_d a
                   LEFT JOIN spb_gudang_besar_d b ON a.kode_spbgk_d=b.nomorpr_d
                   INNER JOIN spb_gudang_kecil c ON (a.kode_spbgk=c.kode_spbgk AND c.is_lab='t')
                   INNER JOIN mst_barang d ON (d.kode_brg=a.kode_brg AND d.kel_brg='BAHAN LABORATORIUM') 
               GROUP BY a.kode_spbgk_d, apidd, apid, a.banyak, 
                        a.kode_satuan, a.harga_dasar, a.discount, a.kode_brg, d.nama_brg, 
                        a.kode_supp, c.tgl_spbgk, a.note,a.lodid
               HAVING a.banyak > sum(COALESCE(b.banyak,0)) {$sql_kd_supp}{$addSql}
               ORDER BY a.kode_spbgk_d DESC";
	} 
    else 
    {
		$sql ="SELECT a.kode_brg, a.nama_brg, (CASE WHEN b.harga IS NULL THEN a.harga_beli ELSE b.harga END) AS harga, a.kode_satuan, 
                      0 as apidd, '' as nomorpr_d, 0 AS diskon, '' AS lodid
               FROM mst_barang a
               LEFT JOIN obatsupplier b ON (b.kode_brg=a.kode_brg AND b.kode_supp='{$kode_supp}')
               WHERE a.kel_brg='BAHAN LABORATORIUM' AND a.is_aktif='t' AND (UPPER(a.kode_brg) LIKE UPPER('%".trim($keyw)."%') OR UPPER(a.nama_brg) LIKE UPPER('%".trim($keyw)."%'))
    		   ORDER BY a.nama_brg ";
	}
    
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
    $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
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
        $tpl->assign('row',"<tr><td colspan='16'>".$base->getLang('Data tidak ditemukan')."</td></tr>"); 
        
    $no=1*$arr['row']*$base->kcfg['maxnum'];
    $id=0;
    while ((!$rs->EOF) AND ($asalbarang=='reguler'))
    {   
        $jum_app   = $rs->fields['jum_order'];
        $jum_telah = $rs->fields['jumlah_po'];
		$jum_belum = $rs->fields['jum_order'] - $rs->fields['jumlah_po'];
        
        $curr_rate = floatval($curr_rate);
        
        $harga_curr = floatval($rs->fields['harga'])/$curr_rate;
        $disc = (floatval($rs->fields['diskon'])/floatval($rs->fields['harga'])) *100;
        $diskon = floatval($rs->fields['diskon'])/$curr_rate;
        $no++;
		$tpl->AssignDynamic('row', array(
            'VNO'              => $no,
            'VID'              => $id,
            'VAPIDD'           => $rs->fields['apidd'], 
			'VNOPR'		       => $rs->fields['kode_spbgk_d'],
            'VKONSINYASI'      => 'f', 
            'VTGL'             => ($rs->fields['tgl_spbgk']=='')?'':date('d-m-Y',strtotime($rs->fields['tgl_spbgk'])),
			'VKODE_BRG'        => $rs->fields['kode_brg'],
			'VITEM'  	       => $rs->fields['nama_brg'],
            'VNOTE'            => $rs->fields['note'],
			'VLODID'            => $rs->fields['lodid'],
            'VKODE_SAT'	       => $rs->fields['kode_satuan'],
			'VJML_APP'	       => ($jum_app=='')?0:$jum_app,
			'VJML_TELAH_ORDER' => ($jum_telah=='')?0:$jum_telah,
			'JML_BELUM_ORDER'  => $jum_belum,
			'VHARGA' 	       => $rs->fields['harga'],
            'VHARGA_CURR'      => $harga_curr,
            'VDISC'            => number_format($disc,2,'.',''),
            'VDISKON_CURR'     => $diskon,   
            'VDISKON_RP'       => $rs->fields['diskon'], 
		));
  
        $id++;
		$tpl->parseConcatDynamic('row');
		$rs->moveNext();
    }
	
    if ($rs->EOF) 
        $tpl->assign('listTanpaPR',"<tr><td colspan='5'>".$base->getLang('Data tidak ditemukan')."</td></tr>");
        
    while ((!$rs->EOF) AND ($asalbarang!='reguler'))
    {
        $harga_curr = floatval($rs->fields['harga'])/ floatval($curr_rate);
        $no++;
        $tpl->AssignDynamic('listTanpaPR', array(
			'VNO'		  => $no,
            'VID'         => $id,
            'VKONSINYASI' => 'f',
			'VKODE_BRG'	  => $rs->fields['kode_brg'],
			'VITEM'  	  => $rs->fields['nama_brg'].' '.$rs->fields['note'],
            'VSAT'   	  => $rs->fields['kode_satuan'],
            'VKODE_SATUAN'=> $rs->fields['kode_satuan'],
			'VHARGA' 	  => $rs->fields['harga'],
            'VHARGA_CURR' => $harga_curr
		));
		$id++;
        $tpl->parseConcatDynamic('listTanpaPR');
		$rs->moveNext();
    }
	
	$sql = "SELECT 'ALL' AS nama_supp, '' AS kode_supp
            UNION ALL
            SELECT nama_supp, kode_supp FROM mst_supplier WHERE is_lab='t' ORDER BY nama_supp";
	$rs  = $base->dbquery($sql);
	
	$tpl->assign(array(
        'Order Type' => $base->getLang('Order Type'),
        'Parameter' => $base->getLang('Parameter'),
        'Tanpa PR'  => $base->getLang('Tanpa PR'),
        'Pilih'     => $base->getLang('Pilih'),
        'Proses'    => $base->getLang('Proses'),
        'Close'     => $base->getLang('Close'),
        'Tutup'     => $base->getLang('Tutup'),
        'Choose'    => $base->getLang('Choose'),
        'Search'    => $base->getLang('Cari'),
        'Choose All'=> $base->getLang('Choose All'),
        'Laboratorium_Rujukan'=> $base->getLang('Laboratorium Rujukan'),
        'Parameter Tested' => $base->getLang('Parameter Tested'),
        'Date'      => $base->getLang('Date'),
        'Note'      => $base->getLang('Note'),
        'Unit'      => $base->getLang('Unit'),
        'HIDE1'     => ($asalbarang=='reguler')?"":"style='display: none;'",
        'HIDE2'     => ($asalbarang=='reguler')?"style='display: none;'":"",
        'VSEL1'     => ($asalbarang=='reguler')?"":"selected='selected'",
        'VSEL2'     => ($asalbarang=='reguler')?"":"selected='selected'",
		'asalbarang'=> $asalbarang,
        'VCURR_RATE'=> $curr_rate,
        'IS_LOG'    => $is_log,
        'IS_LAB'    => $is_lab,
        'NONESTATUS'=> $asalbarang=='reguler'?'':'none',
		'VKEYW'		=> $keyw,
        'VKODE_SUPP'=> $kode_supp,
        'VCB_SUPP'=> $rs->getMenu2('kode_supp', $this->get_var('kode_supp', $kode_supp),false,false,0,'class="textbox" onchange="document.getElementById(\'frm\').submit();"'),
	));
	
    $this->tpl = $tpl;
  }/*}}}*/
  
  /**
    * fungsi cek_outstanding
    * digunakan untuk mengecek apakah obat dengan kode xxx masih outstanding atau tidak
    * @author : icep mulyana
    * 11-0t-2012
    */
    function sub_cek_outstanding($base)/*{{{*/
    {
        $kode_brg = $this->get_var('kode_brg');
        
        $sql = "SELECT aa.kode_brg,aa.item,aa.is_closed
                ,COALESCE(aa.jumlah_po,0) AS jum_po, COALESCE(bb.jumlah,0) AS jum_terima, (COALESCE(aa.jumlah_po,0)-COALESCE(bb.jumlah,0)) AS jum_belum
                            FROM
                                   (SELECT a.po_id,b.kode_brg, c.nama_brg as item, TO_CHAR(a.tgl_spbgb,'dd-mm-YYYY') AS date, a.tgl_spbgb,
                                          TO_CHAR(a.request_ddate,'dd-mm-YYYY') AS tgl_kirim, b.banyak as jumlah_po,b.kode_satuan, 
                                          e.otoritas_d AS room, b.subtot as total, d.nama_supp, a.keterangan as desc, a.petugas_peminta as user, a.kode_spbgb, a.is_closed 
                                    FROM spb_gudang_besar a 
                                         INNER JOIN spb_gudang_besar_d b ON (b.po_id=a.po_id)
                                         INNER JOIN mst_barang c ON (c.kode_brg=b.kode_brg)
                                         INNER JOIN mst_golongan gol ON (gol.kode_golongan=c.kode_golbrg  AND(gol.is_log='f' OR is_log IS NULL))
                                         LEFT JOIN mst_otoritas_d e ON a.kode_gk=e.kode_otoritas_d 
                                         LEFT JOIN mst_supplier d ON (a.kode_supp=d.kode_supp)
                                    ) aa  		
                            LEFT JOIN (SELECT other_reff_code,kode_brg,SUM(vol) as jumlah
                                       FROM gl_transdetail 
                                       WHERE gttid=5 AND kode_brg NOTNULL AND kode_gk NOTNULL AND 
                                             vol NOTNULL AND kode_satuan NOTNULL AND reff_date NOTNULL AND vol>0 AND gttid_sub_type<>'bonus'
                                       GROUP BY other_reff_code,kode_brg) bb ON (bb.other_reff_code = aa.kode_spbgb AND aa.kode_brg = bb.kode_brg)
                            WHERE 1=1  
                            AND aa.kode_brg = '".$kode_brg."'
                            AND (COALESCE(bb.jumlah,0)=0 OR ((COALESCE(aa.jumlah_po,0)>COALESCE(bb.jumlah,0)) AND COALESCE(bb.jumlah,0)>0)) AND aa.is_closed='f'
                            ORDER BY DATE(aa.tgl_spbgb) DESC, aa.kode_spbgb DESC  LIMIT 1";
        $ada = $base->dbGetOne($sql);
        if($ada==''){
            $ditemukan = 1;
        }else{
             $ditemukan = 0;
        }
        die("$ditemukan");
    }/*}}}*/

    function _cek_outstanding($kode_brg)/*{{{*/
    {
        
        $sql = "SELECT aa.kode_brg,aa.item,aa.is_closed
                ,COALESCE(aa.jumlah_po,0) AS jum_po, COALESCE(bb.jumlah,0) AS jum_terima, (COALESCE(aa.jumlah_po,0)-COALESCE(bb.jumlah,0)) AS jum_belum
                            FROM
                                   (SELECT a.po_id,b.kode_brg, c.nama_brg as item, TO_CHAR(a.tgl_spbgb,'dd-mm-YYYY') AS date, a.tgl_spbgb,
                                          TO_CHAR(a.request_ddate,'dd-mm-YYYY') AS tgl_kirim, b.banyak as jumlah_po,b.kode_satuan, 
                                          e.otoritas_d AS room, b.subtot as total, d.nama_supp, a.keterangan as desc, a.petugas_peminta as user, a.kode_spbgb, a.is_closed 
                                    FROM spb_gudang_besar a 
                                         INNER JOIN spb_gudang_besar_d b ON (b.po_id=a.po_id)
                                         INNER JOIN mst_barang c ON (c.kode_brg=b.kode_brg)
                                         INNER JOIN mst_golongan gol ON (gol.kode_golongan=c.kode_golbrg  AND(gol.is_log='f' OR is_log IS NULL))
                                         LEFT JOIN mst_otoritas_d e ON a.kode_gk=e.kode_otoritas_d 
                                         LEFT JOIN mst_supplier d ON (a.kode_supp=d.kode_supp)
                                    ) aa      
                            LEFT JOIN (SELECT other_reff_code,kode_brg,SUM(vol) as jumlah
                                       FROM gl_transdetail 
                                       WHERE gttid=5 AND kode_brg NOTNULL AND kode_gk NOTNULL AND 
                                             vol NOTNULL AND kode_satuan NOTNULL AND reff_date NOTNULL AND vol>0 AND gttid_sub_type<>'bonus'
                                       GROUP BY other_reff_code,kode_brg) bb ON (bb.other_reff_code = aa.kode_spbgb AND aa.kode_brg = bb.kode_brg)
                            WHERE 1=1  
                            AND aa.kode_brg = '".$kode_brg."'
                            AND (COALESCE(bb.jumlah,0)=0 OR ((COALESCE(aa.jumlah_po,0)>COALESCE(bb.jumlah,0)) AND COALESCE(bb.jumlah,0)>0)) AND aa.is_closed='f'
                            ORDER BY DATE(aa.tgl_spbgb) DESC, aa.kode_spbgb DESC  LIMIT 1";
        $ada = $base->dbGetOne($sql);
        if($ada==''){
            $ditemukan = 1;
        }else{
             $ditemukan = 0;
        }
        die("$ditemukan");
    }/*}}}*/

	//add cv 15-04-15, report outstanding pr (obat/alkes dan logistik)
    function sub_report_outstanding_pr($base)/*{{{*/
	{
		//print_r($_POST);
        // if($_SESSION['userdata']->pid=='1') $base->db->debug = true;
        $dp = new dateparse;
        $excel      = $this->get_var('is_excel');    
        $prn        = $this->get_var('prn');
        $tampil     = $this->get_var('tampil',0);
        $tgl1 		= $this->get_var('tgl1');
        $tgl2		= $this->get_var('tgl2');
        $keyw  		= trim($this->get_var('keyw',''));
        $nopr       = trim($this->get_var('nopr',''));
        $is_log     = $this->get_var('is_log','f');
        $kel_brg	= $this->get_var('kel_brg','-1');
        $kode_supp  = $this->get_var('kode_supp');
        
        $status     = $this->get_var('status','0');
        // $arr_status = array("Outstanding","Processed","Partial","Done");
				$rs_options = $base->dbQuery("SELECT 'All', -1 UNION ALL
				SELECT 'Outstanding', 0 UNION ALL
					SELECT 'Process', 1 UNION ALL
					SELECT 'Partial', 2 UNION ALL
					SELECT 'Done', 3");
				$options = $rs_options->GetMenu2('status', $status, false, false, 0, 'class="textbox"');
        
        $tpl    = $base->_get_tpl('report_outstanding_pr.html');
        $tpl->defineDynamicBlock(array('row','search','print'));
        
        
        //XLS ATAU HTML ?
        if ($excel == 't')
        {
            $tpl->Assign('search','');
            $tpl->Assign('print','');
            $tableTitle = 'tableTitle';
            header('content-type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename=report_outstanding_pr.xls');
            
            $filename   = $base->kcfg['basedir']."/images/style.css";
            $fd         = fopen ($filename, "r");
            $css        = fread ($fd, filesize ($filename));
            fclose ($fd);
            $filename   = $base->kcfg['basedir']."assets/styles/reset.css";
            $fd         = fopen ($filename, "r");
            $css        .= fread ($fd, filesize ($filename));
            fclose ($fd);
            $filename   = $base->kcfg['basedir']."assets/styles/frame.css";
            $fd         = fopen ($filename, "r");
            $css        .= fread ($fd, filesize ($filename));
            fclose ($fd);
            $newtpl     = $base->_get_tpl('one_var.html');
            $newtpl->assign('ONE'  , '<html><head><style>'.$css.'</style></head><body>');
            $newtpl->parseConcat();
            $this->no_format_money = true;
        }
        else if($prn == 't')
        {
            $tpl->Assign('search','');
            $tableTitle = 'print';
        }else{
            $tpl->Assign('print','');
            $tableTitle = 'tableTitle';
        }
        
        //$startdate_arr = explode('-',$startdate);
		$dt = array(
          'start' => $dp->iddate2isodate($tgl1),
		  'end' => $dp->iddate2isodate($tgl2),
		);
        // echo $dt['end'];
        
        if($tampil=='1'){
            
            $addSql = "";
            
            if($tgl1!='')
                $addSql .= " AND date(c.approval_date) >= '{$dt['start']}'";
            
            if($tgl2!='')
                $addSql .= " AND date(c.approval_date) <= '{$dt['end']}' ";
                
            if($tgl1!='' && $tgl2!='')
                $addSql .= " AND date(c.approval_date) BETWEEN '{$dt['start']}' AND '{$dt['end']}' ";
                
            if($kode_supp!='')
                $addSql .= " AND a.kode_supp_app='{$kode_supp}' ";
                
            if($nopr!='')
                $addSql .= " AND c.nomorpr='{$nopr}' ";
            
            /*
            if(($kode_golongan!='-1') AND ($kode_golongan!=''))
            {
                $addSql .=" AND d.kode_golbrg='{$kode_golongan}'";
                $addSql2 =" AND a.kode_golbrg='{$kode_golongan}'";
            } 
            
            if($kel_brg!='-1')
            {
        		$addSql .=" AND d.kel_brg='{$kel_brg}'";
        	}
            */
            
            if($keyw !='')
                $addSql .= " AND (UPPER(a.kode_brg) LIKE UPPER('%".$keyw."%') OR UPPER(d.nama_brg) LIKE UPPER('%".$keyw."%')) ";
                
            if($status =='1')
            {
                $addSql .= " AND sum(COALESCE(b.banyak,0)) = 0";
            }
            elseif($status =='2')
            {
                $addSql .= " AND (a.jumlah_app > sum(COALESCE(b.banyak,0))) AND (sum(COALESCE(b.banyak,0)) > 0)";
            }
            elseif($status =='3')
            {
                $addSql .= " AND (a.jumlah_app - sum(COALESCE(b.banyak,0))) <=0";
            }
            //elseif ($status =='4')
            //{
            //    $addSql .= " AND ((COALESCE(aa.jumlah_po,0)-COALESCE(bb.jumlah,0))<=0 AND aa.is_closed='t')";
            //}
            elseif($status =='5')
            {
                $addSql .= " AND 1=2";
            }
            elseif ($status =='-1'){

          }

						else
            {
                $addSql .= " AND a.jumlah_app > sum(COALESCE(b.banyak,0))";
            }
        	
            if($is_log=='t')
                $addJOIN = "f.is_log='t'";
            else
                $addJOIN = "(f.is_log='f' OR f.is_log IS NULL)";
            
            $sql ="SELECT a.kode_supp_app, c.nomorpr, a.apidd, a.apid, a.jumlah_app, sum(COALESCE(b.banyak,0)) AS jumlah_po, 
              (a.jumlah_app - sum(COALESCE(b.banyak,0))) AS jum_belum, a.satuan_app AS kode_satuan, 
               a.harga_app AS harga, a.discount_app As diskon, a.disc_persen_app, a.kode_brg, d.nama_brg, c.approval_date, g.is_consignee AS konsinyasi
               ,MAX(h.otoritas_d) as lokasi,MAX(i.nama_supp) AS nama_supp
               , ( (a.jumlah_app - sum(COALESCE(b.banyak,0))) * MAX(j.isikecil) ) as isikecil
               FROM approval_proses_d a
                   LEFT JOIN spb_gudang_besar_d b ON a.nomorpr_d=b.nomorpr_d
                   INNER JOIN approval_proses c ON (a.apid=c.apid AND c.is_proccesed_all=TRUE)
                   INNER JOIN mst_barang d ON d.kode_brg=a.kode_brg
                   INNER JOIN mst_golongan f ON (f.kode_golongan=d.kode_golbrg AND {$addJOIN})
                   INNER JOIN mst_kel_brg g ON (d.kel_brg=g.kel_brg) 
                   LEFT JOIN mst_otoritas_d h ON(h.kode_otoritas_d = a.kode_gk_ruangan)
                   LEFT JOIN mst_supplier i ON(TRIM(a.kode_supp_app)=TRIM(i.kode_supp))
                   LEFT JOIN barang_satuan j ON TRIM(j.kode_brg) = TRIM(a.kode_brg)
               GROUP BY c.nomorpr, a.apidd, a.apid, a.apidd_app_type, a.jumlah_app, 
                        a.satuan_app, a.harga_app, a.discount_app, a.disc_persen_app, a.kode_brg, d.nama_brg, 
                        a.kode_supp_app, c.approval_date, g.is_consignee, d.kode_golbrg, d.kel_brg
               HAVING a.apidd_app_type='-1a' {$addSql}
               ORDER BY c.nomorpr DESC";
            
            if(!empty($this->P))  $arr=$this->P;
            else if(!empty($this->Q)) $arr=$this->Q;
            
            foreach($arr as $k => $v)
            {
              if($k!='row' && $k!='mod')$add_link .= "&cmd=report_outstanding_pr&".$k."=".$v."";
            }
            $link .= $add_link;
        
            global $QUERY_STRING;
            $QUERY_STRING = $link;  
              
            $p = new TeraNavbar($base,'row');
            $p->show_page_num = false;
            if ($excel == 't' || $prn == 't')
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
            
            if ($excel == 't' || $prn == 't')
                $tpl->assign('PREVNEXT','');
            
            if ($rs->recordCount()<1)
            {
              $tpl->assign('row','<tr><td colspan="11" align="center">'.$base->getLang('Data tidak ditemukan').'</td></tr>');
            }
            
            
            $num = @intval($this->get_var('row') * $base->kcfg['maxnum']);
            
            while (!$rs->EOF)
            {
                $jum_app   = $rs->fields['jumlah_app'];
                $jum_telah = $rs->fields['jumlah_po'];
        		$jum_belum = $rs->fields['jumlah_app'] - $rs->fields['jumlah_po'];
                
                //$curr_rate = floatval($curr_rate);
                
                //$harga_curr = floatval($rs->fields['harga'])/$curr_rate;
                $disc = (floatval($rs->fields['diskon'])/floatval($rs->fields['harga'])) *100;
                //$diskon = floatval($rs->fields['diskon'])/$curr_rate;
                $no++;
                
              /*  if($status == '0')
                    $status_msg = $base->getLang('Outstanding');
                if($status == '1')
                    $status_msg = $base->getLang('Processed');
                if($status == '2')
                    $status_msg = $base->getLang('Partial');
                if($status == '3')
                    $status_msg = $base->getLang('Done'); */
							 if ($jum_telah == 0) {
								    $status_msg = $base->getLang('Outstanding');
							} elseif ($jum_belum > 0 && $jum_telah > 0) {
   									 $status_msg = $base->getLang('Partial');
							} elseif ($jum_belum <= 0) {
   									 $status_msg = $base->getLang('Done');
							} else {
 									   $status_msg = $base->getLang('Processed');
							}



        		$tpl->AssignDynamic('row', array(
                    'VNO'              => $no,
                    'VID'              => $id,
                    'VNOPR'		       => $rs->fields['nomorpr'],
                    'VTGLAPP'          => ($rs->fields['approval_date']=='')?'':date('d-m-Y',strtotime($rs->fields['approval_date'])),
                    'VLOKASI'          => $rs->fields['lokasi'],
                    'VPBF'             => $rs->fields['nama_supp'],
                    'VKODEITEM'        => $rs->fields['kode_brg'],
                    'VITEM'  	       => $rs->fields['nama_brg'],
                    'VSAT'	           => $rs->fields['kode_satuan'],
                    'VJAPP'	           => ($jum_app=='')?0:$jum_app,
                    'VJORDER'          => ($jum_telah=='')?0:$jum_telah,
                    'VJBLMORDER'       => $jum_belum,
                    'VJBLMORDER_KECIL' => $rs->fields['isikecil'] < 0 ? 0 : $rs->fields['isikecil'],
                    'VSTATUS'          => $status_msg 

        		));
          
                $id++;
        		$tpl->parseConcatDynamic('row');
        		$rs->moveNext();
            }
        }
        
        $sql = "SELECT nama_supp, kode_supp FROM mst_supplier ORDER BY nama_supp ";
	    $rs  = $base->dbquery($sql);
        $cbsupp = $rs->getMenu2('kode_supp', $this->get_var('kode_supp', $kode_supp),true,false,0,'class="textbox" id="kode_supp"');
        
        $tpl->assign(array(
            'UNBILL REPORT'     =>  $base->getLang('STATUS PERMINTAAN PEMBELIAN'),
            'tgl1'              =>  $tgl1,
            'tgl2'              =>  $tgl2,
            'vkeyw'             =>  $keyw,
            'vnopr'             =>  $nopr,
            'IS_LOG'            =>  $is_log,  
            'status'            =>  $status,
            'option'            =>  $options,
            'CBPBF'             =>  $cbsupp,
						'CBSTATUS' 					=>  $options,
            'SHOWRESULT'        =>  ($tampil=='1')? '':'none',
            'CHKLOGF'           =>  ($is_log=='f')? 'checked':'',
            'CHKLOGT'           =>  ($is_log=='t')? 'checked':'',
            
            'listing'           =>  ($this->get_var('prn') == 't')? 'print' : 'listing',
        	'ACTION'	  	    =>  '?mod=farmasi_purchasing&cmd=report_outstanding_pr&'.MYSID,
            'mod_excel'         =>  '?mod=farmasi_purchasing_nh&cmd=report_outstanding_pr&'.MYSID,
            'sid'               =>  MYSID,
       	));
		
        $this->tpl = $tpl;
    } /*}}}*/

	function sub_po_jasa_spk($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('list_po_jasa_spk.html');

    $is_excel = $this->get_var('is_excel');
    if ($is_excel == 'yes'){
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=list_po_jasa_spk.xls');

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

      $tpl->defineDynamicBlock('XLSHIDE');
      $tpl->Assign('XLSHIDE', '');
    }

    $tpl->defineDynamicBlock('row');

    $tgl1 = $this->get_var('tgl1', date('d-m-Y'));
    $tgl2 = $this->get_var('tgl2', date('d-m-Y'));
    $kodepo = $this->get_var('kodepo');
    $keterangan = $this->get_var('keterangan');
    $uraian = $this->get_var('uraian');
    $kode_supp = $this->get_var('kode_supp');
    $is_inpatient = $this->get_var('is_inpatient');
    $is_log = $this->get_var('is_log');

    $sql_supp = "SELECT nama_supp, kode_supp FROM mst_supplier ORDER BY nama_supp";
    $rs_supp  = $base->dbquery($sql_supp);
    $cbsupp = $rs_supp->getMenu2('kode_supp', $kode_supp, true,false,0,'class="textbox" id="kode_supp"');

    $addSQL = "";
    if ($kodepo) $addSQL .= " AND LOWER(b.kode_po) LIKE LOWER('%{$kodepo}%')";

    if ($kode_supp) $addSQL .= " AND b.kode_supp='$kode_supp'";

		if ($uraian) $addSQL .= " AND LOWER(a.nama_item) LIKE LOWER('%{$uraian}%')";
	
		if ($keterangan) $addSQL .= " AND LOWER(b.keterangan) LIKE LOWER('%{$keterangan}%')";

    $addSQL .= " AND b.is_log = '$is_log'";
    if ($is_log == 'f') $addSQL .= " AND b.is_inpatient = '$is_inpatient'";
		
    $sql = "SELECT 
                b.sjsid, 
                b.kode_po, 
                b.date_po, 
                a.nama_item, 
                a.qty, 
                a.total_curr, 
                b.keterangan, 
                b.user_request, 
                b.is_closed, 
                c.nama_supp,
                f.status,
                COALESCE(f.level,0) as level,
                f.status_changed_by,
                b.grand_total_curr
            FROM spgb_jasa_spk_d a
            JOIN spgb_jasa_spk b ON b.sjsid = a.sjsid
            JOIN mst_supplier c ON b.kode_supp = c.kode_supp
            LEFT JOIN (
                SELECT DISTINCT ON (sjsid)
                    aa.sjsid,
                    aa.status, 
                    aa.level, 
                    COALESCE(bb.name_real, aa.status_changed_by::text) || '<br>' || TO_CHAR(aa.status_changed_on, 'DD-MM-YYYY HH24:MI') AS status_changed_by
                FROM approval_spk aa
                LEFT JOIN person bb ON aa.status_changed_by = bb.pid
                ORDER BY aa.sjsid, aa.level DESC
            ) f ON b.sjsid = f.sjsid
            WHERE DATE(b.date_po) BETWEEN DATE('$tgl1') AND DATE('$tgl2') $addSQL
            ORDER BY DATE(b.date_po) DESC, b.kode_po DESC, a.nama_item";
						
		// $this->myprint_r($sql);
		
    if(!empty($this->P)) $arr=$this->P;
    else if(!empty($this->Q)) $arr=$this->Q;

    foreach($arr as $k => $v){
      if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
    }

    $link .= $add_link;
    global $QUERY_STRING;
    $QUERY_STRING = $link;

    // add---------------
    $p = new TeraNavbar($base,'row');
    $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...

    if ($is_excel == 'yes'){
      $rs = $base->dbquery($sql); //ngga ada paging
    }else{
      $rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
    }

    if ($rs->EOF) $tpl->assign('row', '<tr><td colspan="9" align="center">Data Tidak Ditemukan</td></tr>');

    $mst_label_approval = array(
      1 => 'Purchasing Unit',
      2 => 'Kadiv Keuangan',
      3 => 'Purchasing Corporate Ast. Manager',
      4 => 'Purchasing Corporate Manager',
    );

     $date_spk = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='approval_spk_date'");

    $nopo = "";
    $no = $this->get_var('no', 0);

    $det = 0;
    $real_no = $no;
    while (!$rs->EOF) {
      $fungsi = "";
      $is_final = false; 
      $approve_label = $mst_label_approval[$rs->fields['level']];
      $approval_txt = (!empty($rs->fields['status']))
              ? '<div class="approved">[Approve '.$approve_label.']</div>'.$rs->fields['status_changed_by']
              : 'unapproved';

      if ($rs->fields['status'] == 2) {
        $approval_txt = '<div class="rejected">[Reject '.$approve_label.']</div>'.$rs->fields['reject_name'].'<br>'.date('d-m-Y H:i', strtotime($rs->fields['reject_time']));
      }

      //cek pengakuan SPK
      $cek_ap = $base->dbGetOne("SELECT gltid FROM gl_trans WHERE reff_name = '".$rs->fields['kode_po']."'");
      if ($cek_ap) {
        $edit_spk = '<a onclick="alert(\'Tidak dapat edit data , karena sudah ada pengakuan hutang jasa dan servis\')">
                  <img width="18" border="0" height="18" align="absmiddle" alt="detail" src="images/icon/closed.gif" title="Edit PO" /></a>';
        $hapus_spk = '<a onclick="alert(\'Tidak dapat hapus data , karena sudah ada pengakuan hutang jasa dan servis\')">
                  <img width="18" border="0" height="18" align="absmiddle" alt="detail" src="images/icon/rejected.gif" title="Hapus PO" /></a>';                  
      }else{
        $edit_spk = '<a onclick="window.location.replace(this.href); return false;" href="?mod=farmasi_purchasing&cmd=add_po_jasa_spk&sjsid='.$rs->fields['sjsid'].'&is_inpatient='.$is_inpatient.'&is_log='.$is_log.'&'.MYSID.'">
                  <img width="18" border="0" height="18" align="absmiddle" alt="detail" src="images/icon/closed.gif" title="Edit PO" /></a>';
        $hapus_spk = '<a onclick="del_po('.$rs->fields['sjsid'].'); return false;" href="">
                    <img width="18" border="0" height="18" align="absmiddle" alt="detail" src="images/icon/rejected.gif" title="Hapus PO" /></a>';
      }
      //cek pengakuan SPK

      if ($rs->fields['is_closed']=='f'){
        $fungsi = $edit_spk;
        $fungsi .= $hapus_spk;
      }

      	$date_po = strtotime($rs->fields['date_po']);         // format: '2025-07-23 00:00:00'
  	$date_spk = strtotime(str_replace('/', '-', $date_spk)); // pastikan pakai '-' bukan '/'

      if($date_po >= $date_spk){  
      	if(($rs->fields['grand_total_curr'] > 0 && $rs->fields['grand_total_curr'] <= 4999999) && $rs->fields['level'] == 2 && $rs->fields['status'] == 1){
        	$is_final = true;
      	}else if(($rs->fields['grand_total_curr'] > 5000000 && $rs->fields['grand_total_curr'] <= 15000000) && $rs->fields['level'] == 3 && $rs->fields['status'] == 1){
        	$is_final = true;
      	}else if(($rs->fields['grand_total_curr'] >= 15000001) && $rs->fields['level'] == 4 && $rs->fields['status'] == 1){
       		$is_final = true;
      	}
      }else{
	 $is_final = true;
      }

      if($is_final == true){
        $fungsi .= '<a onclick="popFullScreen(this.href); return false;" href="cetak.php?mod=farmasi_purchasing_nh&cmd=print_po_jasa_spk&sjsid='.$rs->fields['sjsid'].'&is_inpatient='.$is_inpatient.'&is_log='.$is_log.'&'.MYSID.'">
        <img width="18" border="0" height="18" align="absmiddle" alt="detail" src="images/icon/tb_print.png" title="Print Detail" /></a>';
      }

      if ($nopo != $rs->fields['kode_po']) {
        $no++;
        $no_new = $no;
        $kodepo2 = $rs->fields['kode_po'];
        $tglpo = date('d-m-Y', strtotime($rs->fields['date_po']));
        $desc = $rs->fields['keterangan'];
        $user = $rs->fields['user_request'];
				$nama_supp = $rs->fields['nama_supp'];
        $act = $fungsi;
      }else{
        $no_new = "";
        $kodepo2 = "";
        $tglpo = "";
        $desc = "";
        $user = "";
				$nama_supp = "";
        $act = "";
      }

      $det++;

      $tpl->assignDynamic('row', array(
        'VNO'     => $no_new,
        'VSJSID'  => $rs->fields['sjsid'],
        'VKDPO'   => $kodepo2,
        'VDATEPO' => $tglpo,
				'VNAMASUPP'   => $nama_supp,
        'VITEM'   => $rs->fields['nama_item'],
        'VQTY'    => $rs->fields['qty'],
        'VTOTAL'  => ($is_excel == 'yes') ? round($rs->fields['total_curr']) : $this->format_money($base, $rs->fields['total_curr']),
        'VDESC'   => $desc,
        'VUSER'   => $user,
        'VAPP_TXT' => $approval_txt,
        'VFUNGSI' => $act,
      ));

      $nopo = $rs->fields['kode_po'];

      $tpl->parseConcatDynamic('row');
      $rs->MoveNext();
    }

    $tpl->assign(array(
      'TITLE'   => $base->getLang('Purchase Order Jasa / Perintah Kerja'),
      'PERIODE' => $base->getLang('Periode'),
      'VTGL1'   => $tgl1,
      'SAMPAI'  => $base->getLang('Sampai'),
      'VTGL2'   => $tgl2,
      'NAMASUPP'  => $base->getLang('Nama Suplier'),
      'KODEPO'  => $base->getLang('Kode SPK'),
      'VKODEPO' => $kodepo,
      'VKET' => $keterangan,
      'VURAIAN' => $uraian,
      'CBSUPP'  => $cbsupp,
      'CARI'    => $base->getLang('Cari'),
      'XLS'     => $base->getLang('Ekspor Ke Excel'),
      'NEW'     => $base->getLang('Baru'),
      'DATEPO'  => $base->getLang('Tanggal SPK'),
      'ITEM'    => $base->getLang('Uraian Pekerjaan'),
      'QTY'     => $base->getLang('QTY'),
      'TOTAL'   => $base->getLang('Total'),
      'DESC'    => $base->getLang('Description'),
      'DESKRIPSI'    => $base->getLang('Description'),
      'URAIAN'    => $base->getLang('Uraian Pekerjaan'),
      'USER'    => $base->getLang('User'),
      'SID'     => MYSID,
      'VIS_INPATIENT' => $is_inpatient,
      'VIS_LOG' => $is_log,
    ));

    $beda = ($no - $real_no) + $this->get_var('beda');
    $beda1 = ($no - $real_no);
    $beda0 = $this->get_var('beda1');

    $rs->moveFirst();
    global $_GET;
    $_GET['no'] = $no;
    $_GET['beda'] = $beda;
    $_GET['beda0'] = $beda0;
    $_GET['beda1'] = $beda1;
    $l = "";
    $links = $p->getlinks("all","on");

    if(count($links) > 0){
      for ($y = 0; $y < count($links); $y++){
        $l .= $links[$y] ."&nbsp;&nbsp;";
      }

      $tpl->assign('PREVNEXT',$l);
    }else{
      $tpl->assign('PREVNEXT','');
    }

    if ($this->get_var('xls') == 'yes'){
      $newtpl->assign('ONE',$tpl,'template');
      $newtpl->parseConcat();
      $newtpl->assign('ONE','</body></html>');
      $newtpl->parseConcat();
      $newtpl->echoParsedPage();
      exit;
    }

    $this->tpl = $tpl;
  }/*}}}*/

  function sub_add_po_jasa_spk($base)/*{{{*/
  {
   // if($_SESSION['userdata']->pid==1)$base->db->debug = true;

    $tpl = $base->_get_tpl('add_po_jasa_spk.html');

    $tpl->defineDynamicBlock('row');
    $tgl1 = $this->get_var('tgl1', date('d-m-Y'));
    $tgl2 = $this->get_var('tgl2', date('d-m-Y'));
    $kode_supp = $this->get_var('kode_supp');
    $gcid = $this->get_var('gcid');
    $currRate = $this->get_var('currRate', '1');
    $sjsid = $this->get_var('sjsid');
    $is_log = $this->get_var('is_log');
    $is_inpatient = $this->get_var('is_inpatient');
    $user = $_SESSION['userdata']->name_real;
    $is_approve = '';

    $subtotal = $subtotal_curr = $disc = $ppn = $ppn_rp = $gran_tot = $gran_tot_curr = 0;
    if ($sjsid != '') {
      $sql = "SELECT a.nama_item, a.qty, a.harga_satuan, a.harga_satuan_curr, a.discount_persen, a.discount_rp,
                                                                a.discount_rp_curr, a.total, a.total_curr, b.date_po, b.date_spk, b.kode_supp,
                b.user_request, b.keterangan, b.subtotal, b.subtotal_curr, b.diskon_final, a.ppn, a.ppn_rp, b.grand_total, b.grand_total_curr, c.fmtcode, a.kode_satuan, b.gcid, b.curr_rate,
                a.tax_type, a.tax, a.tax_rp, a.tax_rp_curr, a.persen_tax23,
                MAX(f.status) AS status,
                MAX(f.level) AS level,
                MAX(
                        COALESCE(bb.name_real, f.status_changed_by::text) || '<br>' ||
                        TO_CHAR(f.status_changed_on, 'DD-MM-YYYY HH24:MI')
                ) AS status_changed_by
              FROM spgb_jasa_spk_d a
                INNER JOIN spgb_jasa_spk b ON b.sjsid = a.sjsid
                INNER JOIN gl_currency c ON c.gcid = b.gcid
                LEFT JOIN  approval_spk f ON (b.sjsid = f.sjsid)
                LEFT JOIN person bb ON f.status_changed_by = bb.pid
              WHERE b.sjsid=".$sjsid."
                GROUP BY a.nama_item, a.qty, a.harga_satuan, a.harga_satuan_curr, a.discount_persen, a.discount_rp,
a.discount_rp_curr, a.total, a.total_curr, b.date_po, b.date_spk, b.kode_supp,
b.user_request, b.keterangan, b.subtotal, b.subtotal_curr, b.diskon_final, a.ppn, a.ppn_rp, b.grand_total, b.grand_total_curr, c.fmtcode, a.kode_satuan, b.gcid, b.curr_rate,
a.tax_type, a.tax, a.tax_rp, a.tax_rp_curr, a.persen_tax23"; 
      $rs = $base->dbQuery($sql);

      if ($rs->EOF){
        $tpl->assign('row', "");
      }else{
        $tgl1 = date('d-m-Y', strtotime($rs->fields['date_po']));
        $tgl2 = date('d-m-Y', strtotime($rs->fields['date_po']));
        $kode_supp = $rs->fields['kode_supp'];
        #$gcid = $rs->fields['fmtcode'];
      	$gcid = $rs->fields['gcid'];
      	$currRate = $rs->fields['curr_rate'];
        $user = $rs->fields['user_request'];
        $desc = $rs->fields['keterangan'];
        $subtotal = $rs->fields['subtotal'];
        $subtotal_curr = $rs->fields['subtotal_curr'];
        $disc = $rs->fields['diskon_final'];
        $ppn = $rs->fields['ppn'];
        $ppn_rp = $rs->fields['ppn_rp'];
        $gran_tot = $rs->fields['grand_total'];
        $gran_tot_curr = $rs->fields['grand_total_curr'];

	$is_approve = $rs->fields['status'];

        while (!$rs->EOF) {
          $tpl->assignDynamic('row', array(
            'VNAMA_ITEM'    => $rs->fields['nama_item'],
            'VQTY'          => $rs->fields['qty'],
            'VSAT'          => $rs->fields['kode_satuan'],
            'VHARGA'        => $rs->fields['harga_satuan'],
            'VHARGA_CURR'   => $rs->fields['harga_satuan_curr'],
            'VDISC'         => $rs->fields['discount_persen'],
            'VDISC_RP'      => $rs->fields['discount_rp'],
            'VDISC_RP_CURR' => $rs->fields['discount_rp_curr'],
            'VTOTAL'        => $rs->fields['total'],
            'VTOTAL_CURR'   => $rs->fields['total_curr'],
            'VTAX_TYPE'     => $rs->fields['tax_type'],
            'VTAX'          => $rs->fields['tax'],
            'VTAX_RP'       => $rs->fields['tax_rp'],
            'VTAX_RP_CURR'  => $rs->fields['tax_rp_curr'],
            'VPTAX'         => $rs->fields['persen_tax23'],
          ));

          $tpl->parseConcatDynamic('row');
          $rs->MoveNext();
        }
      }
    }else
      $tpl->assign('row', "");

    $sql_supp = "SELECT nama_supp, kode_supp FROM mst_supplier ORDER BY nama_supp";
    $rs_supp  = $base->dbquery($sql_supp);
    $cbsupp = $rs_supp->getMenu2('kode_supp', $kode_supp, true,false,0,'class="textbox" id="kode_supp"');

    ($sjsid=='') ? $disb = "" : $disb = "disabled";
    $sql_curr = "SELECT fmtcode, gcid FROM gl_currency ORDER BY gcid";
    $rs_curr  = $base->dbquery($sql_curr);
    $cbcurr = $rs_curr->getMenu2('gcid', $gcid ,false, false, 0, 'class="textbox" id="gcid" '.$disb.' ');

    $tpl->assign(array(
      'TITLE'             => $base->getLang('New Purchase Orders Perintah Kerja'),
      'TGLPO'             => $base->getLang('Tanggal PO'),
      'VTGL1'             => $tgl1,
      'TGLSPK'            => $base->getLang('Tanggal SPK'),
      'VTGL2'             => $tgl2,
      'SUPP'              => $base->getLang('Nama Supplier'),
      'CBSUPP'            => $cbsupp,
      'USER'              => $base->getLang('User'),
      'VUSER'             => $user,
      'CURR'              => $base->getLang('Currency'),
      'CBCURR'            => $cbcurr,
      'CURRRP'            => $base->getLang('Currency Rate (Rp)'),
      'OPT_CURR'          => "<option>$currRate</option>",
      'KET'               => $base->getLang('Keterangan'),
      'VKET'              => $desc,
      'NO'                => $base->getLang('No'),
      'NMITEM'            => $base->getLang('Uraian Pekerjaan'),
      'QTY'               => $base->getLang('QTY'),
      'SAT'               => $base->getLang('Satuan'),
      'HARGA'             => $base->getLang('Harga (Rp)'),
      'DISCPER'           => $base->getLang('Disc (%)'),
      'DISCRP'            => $base->getLang('Disc (Rp)'),
      'TOTAL'             => $base->getLang('Total'),
      'TAXTYPE'           => $base->getLang('Tax Type'),
      'TAX'               => $base->getLang('Tax (Rp)'),
      'SUBTOTAL'          => $base->getLang('Sub Total :'),
      'VSUBTOTAL'         => $subtotal,
      'VSUBTOTAL_CURR'    => $subtotal_curr,
      'DISCOUNT'          => $base->getLang('Discount :'),
      'VDISC'             => $disc,
      'PPN'               => $base->getLang('PPN'),
      'VPPN'              => $ppn,
      'VPPN_RP'           => $ppn_rp,
      'VGRAND_TOTAL'      => $gran_tot,
      'VGRAND_TOTAL_CURR' => $gran_tot_curr,
      'ADDITEM'           => $base->getLang('Add Item'),
      'ADD'               => $base->getLang('Pesan PO'),
      'HAPUS'             => $base->getLang('Hapus Item'),
      'BACK'              => $base->getLang('Back'),
      'EDIT'              => $base->getLang('Update PO'),
      'VDISP'             => ($sjsid!='') ? "none" : "",
      'VDISP2'            => ($sjsid!='' && $is_approve == '') ? "" : "none",
      'VSJSID'            => $sjsid,
      'SID'               => MYSID,
      'VIS_INPATIENT'     => $is_inpatient,
      'VIS_LOG'     			=> $is_log,
    ));

    $this->tpl = $tpl;
  }/*}}}*/

  function sub_act_po_jasa_spk($base)/*{{{*/
  {
    // if ($_SESSION['userdata']->pid==1) $base->db->debug = true;

    $base->db->beginTrans();

    $actstat = $this->get_var('actstat');
    $sjsid = $this->get_var('sjsid');
    $tglpo = $this->get_var('tgl1');
    $tglspk = $this->get_var('tgl2');
    $kode_supp = $this->get_var('kode_supp');
    $gcid = $this->get_var('gcid');
    $user = $this->get_var('user');
    $curr_rate = $this->get_var('curr_rate');
    $desc = $this->get_var('keterangan');
    $nama_item = $this->get_var('nama_item');
    $qty = $this->get_var('qty');
    $kode_satuan = $this->get_var('kode_satuan');
    $harga = $this->get_var('harga');
    $harga_curr = $this->get_var('harga_curr');
    $disc = $this->get_var('disc');
    $disc_rp = $this->get_var('disc_rp');
    $disc_rp_curr = $this->get_var('disc_rp_curr');
    $total = $this->get_var('total');
    $total_curr = $this->get_var('total_curr');
    $tax_type = $this->get_var('tax_type');
    $tax = $this->get_var('tax');
    $tax_rp = $this->get_var('tax_rp');
    $tax_rp_curr = $this->get_var('tax_rp_curr');
    $subtotal = $this->get_var('subTotal');
    $subtotal_curr = $this->get_var('subTotal_curr');
    $discount = $this->get_var('discount');
    $ppn = $this->get_var('ppn');
    $ppn_rp = $this->get_var('ppn_rp');
    $grand_total = $this->get_var('grand_total');
    $grand_total_curr = $this->get_var('grand_total_curr');
    $rev_note = $this->get_var('note_revisi');
    $persen_tax = $this->get_var('persen_tax');
    $is_inpatient = $this->get_var('is_inpatient');
    $is_log = $this->get_var('is_log');
    $user_id = $_SESSION['userdata']->pid;

    if ($actstat=='addPO') {
      // $kode_po = $base->dbGetOne("SELECT get_next_kodespk('".date('d/m/Y', strtotime($tglpo))."')");
      // $kode_po = $base->dbGetOne("SELECT get_next_kodespbgb('SPK', '".date('Y-m-d H:i:s', strtotime($tglpo))."')");
			$s_is_inpatient = ($is_log == 't') ? 'null' : "'".$is_inpatient."'";
      $kode_po = $base->dbGetOne("SELECT get_next_kodespbgb('SPK', '".date('Y-m-d H:i:s', strtotime($tglpo))."', {$s_is_inpatient})");

      $record = array();
      $record['kode_po'] = $kode_po;
      $record['user_request'] = $user;
      $record['keterangan'] = $desc;
      $record['subtotal'] = $subtotal;
      $record['subtotal_curr'] = $subtotal_curr;
      $record['is_closed'] = 'f';
      $record['ppn'] = $ppn_rp;
      $record['diskon_final'] = $discount;
      $record['date_po'] = $tglpo;
      $record['curr_rate'] = $curr_rate;
      $record['kode_supp'] = $kode_supp;
      $record['gcid'] = $gcid;
      $record['date_spk'] = $tglspk;
      $record['create_id'] = $user_id;
      $record['modify_id'] = $user_id;
      $record['grand_total'] = $grand_total;
      $record['grand_total_curr'] = $grand_total_curr;
      $record['is_inpatient'] = $is_inpatient ?: null;
      $record['is_log'] = $is_log;

      $sql = "SELECT * FROM spgb_jasa_spk WHERE 1=2";
      $rs  = $base->dbquery($sql);
      $sql = $base->db->getInsertSQL($rs,$record);
      $ok = $base->dbquery($sql);

      if ($ok) {
        $no = 1;
        foreach ($nama_item as $id => $val) {
          $sjsid_new = @intval($base->dbgetone("SELECT CURRVAL('spgb_jasa_spk_sjsid_seq')"));
          $kode_po_d[$id] = $kode_po."-".str_pad($no++, 3, "0", STR_PAD_LEFT);;

          $record2 = array();
          $record2['kode_po_d'] = $kode_po_d[$id];
          $record2['qty'] = $qty[$id];
          $record2['harga_satuan'] = $harga[$id];
          $record2['harga_satuan_curr'] = $harga_curr[$id];
          $record2['discount_persen'] = $disc[$id];
          $record2['discount_rp'] = $disc_rp[$id];
          $record2['discount_rp_curr'] = $disc_rp_curr[$id];
          $record2['ppn'] = $ppn;
          $record2['ppn_rp'] = $ppn_rp;
          $record2['total'] = $total[$id];
          $record2['total_curr'] = $total_curr[$id];
          $record2['sjsid'] = $sjsid_new;
          $record2['create_id'] = $user_id;
          $record2['modify_id'] = $user_id;
          $record2['nama_item'] = $nama_item[$id];
          $record2['kode_satuan'] = $kode_satuan[$id];
          $record2['tax_type'] = $tax_type[$id];
          $record2['tax'] = $tax[$id];
          $record2['tax_rp'] = $tax_rp[$id];
          $record2['tax_rp_curr'] = $tax_rp_curr[$id];
          $record2['persen_tax23'] = $tax_type[$id] == '4402' ? $persen_tax[$id] : 'NULL';

          $sql = "SELECT * FROM spgb_jasa_spk_d WHERE 1=2";
          $rs  = $base->dbquery($sql);
          $sql = $base->db->getInsertSQL($rs,$record2);
          $ok = $base->dbquery($sql);
        }
      }

      $msg = "Pembuatan";
    }else{
      $chkrev = $base->dbgetone("SELECT COUNT(sjsid) FROM spgb_jasa_spk_backup WHERE mytype=1 AND sjsid=".$sjsid);

      if ($chkrev==0) {
        $rev_no = 1;
      }else{
        $rev_no = @intval($base->dbgetone('SELECT MAX(rev_no) FROM spgb_jasa_spk_backup')) + 1;
      }

      #$sjsbid_new = @intval($base->dbgetone('SELECT MAX(sjsbid) FROM spgb_jasa_spk_backup')) + 1;
      $sjsbid_new = $base->dbgetone("SELECT NEXTVAL('spgb_jasa_spk_backup_sjsbid_seq')");
      $revisi_not = "Revisi Ke-".$rev_no." : ".$rev_note;

      $sql = "INSERT INTO spgb_jasa_spk_backup SELECT *, 1 AS mytype, $rev_no AS rev_no, '$revisi_not' AS note, $user_id AS user_id, now() AS input_date, $sjsbid_new AS sjsbid 
                FROM spgb_jasa_spk WHERE sjsid=".$sjsid;
      $ok = $base->dbquery($sql);

      /*if ($ok) {
        #$sql = "INSERT INTO spgb_jasa_spk_d_backup SELECT *, $sjsbid_new AS sjsbid FROM spgb_jasa_spk_d WHERE sjsid=".$sjsid;
	$sjsbdid = $base->dbGetOne("SELECT NEXTVAL('spgb_jasa_spk_d_backup_sjsbdid_seq')");
        $sql = "INSERT INTO spgb_jasa_spk_d_backup SELECT kode_po_d, qty, harga_satuan, harga_satuan_curr, discount_persen, discount_rp, discount_rp_curr, ppn, ppn_rp, total, total_curr, sjsid, create_id, create_time, modify_id, modify_time, nama_item, sjsdid, $sjsbid_new AS sjsbid,  kode_satuan 
                FROM spgb_jasa_spk_d WHERE sjsid=".$sjsid;
        $ok = $base->dbquery($sql);
      }*/

      if ($ok) {
        $sql = "SELECT sjsdid FROM spgb_jasa_spk_d WHERE sjsid=".$sjsid;
        $rs = $base->dbQuery($sql);

        while (!$rs->EOF) {
          $sjsbdid = $base->dbGetOne("SELECT NEXTVAL('spgb_jasa_spk_d_backup_sjsbdid_seq')");
          $sql = "INSERT INTO spgb_jasa_spk_d_backup SELECT kode_po_d, qty, harga_satuan, harga_satuan_curr, 
										discount_persen, discount_rp, discount_rp_curr, ppn, ppn_rp, total, total_curr, 
                    sjsid, create_id, create_time, modify_id, modify_time, nama_item, sjsdid, $sjsbid_new AS sjsbid, $sjsbdid AS sjsbdid, kode_satuan, tax_type, tax, tax_rp, tax_rp_curr
                  FROM spgb_jasa_spk_d WHERE sjsdid=".$rs->fields['sjsdid'];
          $ok = $base->dbquery($sql);

          $rs->moveNext();
        }
      }

      if ($ok) {
        $record = array();
        $record['user_request'] = $user;
        $record['keterangan'] = $desc;
        $record['subtotal'] = $subtotal;
        $record['subtotal_curr'] = $subtotal_curr;
        $record['ppn'] = $ppn_rp;
        $record['diskon_final'] = $discount;
        $record['date_po'] = $tglpo;
        $record['curr_rate'] = $curr_rate;
        $record['kode_supp'] = $kode_supp;
        $record['date_spk'] = $tglspk;
        $record['modify_id'] = $user_id;
        $record['modify_time'] = 'now()';
        $record['grand_total'] = $grand_total;
        $record['grand_total_curr'] = $grand_total_curr;

        $sql = "SELECT * FROM spgb_jasa_spk WHERE sjsid=".$sjsid;
        $rs  = $base->dbquery($sql);
        $sql = $base->db->getUpdateSQL($rs,$record);
        $ok = $base->dbquery($sql);
      }

      if ($ok) {
        $sql = "DELETE FROM spgb_jasa_spk_d WHERE sjsid=".$sjsid;
        $rs  = $base->dbquery($sql);
      }

      if ($ok) {
        $no = 1;
        foreach ($nama_item as $id => $val) {
          $kode_po = $base->dbgetone("SELECT kode_po FROM spgb_jasa_spk WHERE sjsid=".$sjsid);
          $kode_po_d[$id] = $kode_po."-".str_pad($no++, 3, "0", STR_PAD_LEFT);

          $record2 = array();
          $record2['kode_po_d'] = $kode_po_d[$id];
          $record2['qty'] = $qty[$id];
          $record2['harga_satuan'] = $harga[$id];
          $record2['harga_satuan_curr'] = $harga_curr[$id];
          $record2['discount_persen'] = $disc[$id];
          $record2['discount_rp'] = $disc_rp[$id];
          $record2['discount_rp_curr'] = $disc_rp_curr[$id];
          $record2['ppn'] = $ppn;
          $record2['ppn_rp'] = $ppn_rp;
          $record2['total'] = $total[$id];
          $record2['total_curr'] = $total_curr[$id];
          $record2['sjsid'] = $sjsid;
          $record2['create_id'] = $user_id;
          $record2['modify_id'] = $user_id;
          $record2['nama_item'] = $nama_item[$id];
          $record2['kode_satuan'] = $kode_satuan[$id];
          $record2['tax_type'] = $tax_type[$id];
          $record2['tax'] = $tax[$id];
          $record2['tax_rp'] = $tax_rp[$id];
          $record2['tax_rp_curr'] = $tax_rp_curr[$id];
          $record2['persen_tax23'] = $tax_type[$id] == '4402' ? $persen_tax[$id] : 'NULL';

          $sql = "SELECT * FROM spgb_jasa_spk_d WHERE 1=2";
          $rs  = $base->dbquery($sql);
          $sql = $base->db->getInsertSQL($rs,$record2);
          $ok = $base->dbquery($sql);
        }
      }

      $msg = "Update";
    }    

    if ($base->db->debug) {
      $base->db->rollbackTrans();
      die("DEBUG RAHMAT");
    }

    if ($ok) {
      $base->db->commitTrans();
      die("<script language='javascript'>
            window.alert('".$msg." Purchase Orders Berhasil');
            window.location.replace('?mod=farmasi_purchasing&cmd=po_jasa_spk&is_inpatient=$is_inpatient&is_log=$is_log&".MYSID."');
          </script>");
    }else{
      $base->db->rollbackTrans();
      die("<script language='javascript'>
            window.alert('".$msg." Purchase Orders Gagal, Silahkan Coba Lagi');
            window.history.back();
          </script>");
    }

    $this->tpl = $tpl;
  }/*}}}*/

  function sub_act_del_po_jasa_spk($base)/*{{{*/
  {
    #if($_SESSION['userdata']->pid==1) $base->db->debug = true;

    $base->db->beginTrans();

    $sjsid = $this->get_var('sjsid');
    $note = $this->get_var('note');
    $user_id = $_SESSION['userdata']->pid;

    $chk = $base->dbgetone('SELECT is_closed FROM spgb_jasa_spk WHERE sjsid='.$sjsid);

    if ($chk=='t') {
      die("1");
    }

    // $sjsbid_new = @intval($base->dbgetone('SELECT MAX(sjsbid) FROM spgb_jasa_spk_backup')) + 1;
    $sjsbid_new = $base->dbgetone("SELECT NEXTVAL('spgb_jasa_spk_backup_sjsbid_seq')");

    $sql = "INSERT INTO spgb_jasa_spk_backup SELECT *, 2 AS mytype, 0 AS rev_no, 
								'$note' AS note, $user_id AS user_id, now() AS input_date, $sjsbid_new AS sjsbid 
            FROM spgb_jasa_spk WHERE sjsid=".$sjsid;
    $ok = $base->dbquery($sql);

    /*if ($ok) {
      #$sql = "INSERT INTO spgb_jasa_spk_d_backup SELECT *, $sjsbid_new AS sjsbid FROM spgb_jasa_spk_d WHERE sjsid=".$sjsid;
      $sjsbdid = $base->dbGetOne("SELECT NEXTVAL('spgb_jasa_spk_d_backup_sjsbdid_seq')");
      $sql = "INSERT INTO spgb_jasa_spk_d_backup SELECT kode_po_d, qty, harga_satuan, harga_satuan_curr, discount_persen, discount_rp, discount_rp_curr, ppn, ppn_rp, total, total_curr, sjsid, create_id, create_time, modify_id, modify_time, nama_item, sjsdid, $sjsbid_new AS sjsbid, $sjsbdid AS sjsbdid, kode_satuan
              FROM spgb_jasa_spk_d WHERE sjsid=".$sjsid;

      $ok = $base->dbquery($sql);
    }*/

    if ($ok) {
      $sql = "SELECT sjsdid FROM spgb_jasa_spk_d WHERE sjsid=".$sjsid;
      $rs = $base->dbQuery($sql);

      while (!$rs->EOF) {
        $sjsbdid = $base->dbGetOne("SELECT NEXTVAL('spgb_jasa_spk_d_backup_sjsbdid_seq')");
        $sql = "INSERT INTO spgb_jasa_spk_d_backup SELECT kode_po_d, qty, harga_satuan, harga_satuan_curr, 
									discount_persen, discount_rp, discount_rp_curr, ppn, ppn_rp, total, total_curr, 
                  sjsid, create_id, create_time, modify_id, modify_time, nama_item, sjsdid, $sjsbid_new AS sjsbid, $sjsbdid AS sjsbdid, kode_satuan 
                FROM spgb_jasa_spk_d WHERE sjsdid=".$rs->fields['sjsdid'];
        $ok = $base->dbquery($sql);

        $rs->moveNext();
      }
    }

    if ($ok) {
      $sql = "DELETE FROM spgb_jasa_spk_d WHERE sjsid=".$sjsid;
      $ok = $base->dbquery($sql);
    }

    if ($ok) {
      $sql = "DELETE FROM spgb_jasa_spk WHERE sjsid=".$sjsid;
      $ok = $base->dbquery($sql);
    }

    if ($base->db->debug) {
      $base->db->rollbackTrans();
      die("DEBUG RAHMAT");
    }

    if ($ok){
      $base->db->commitTrans();
      $msg = '1';
    }else{
      $base->db->rollbackTrans();
      $msg = '2';
    }

    $dtJSON[] = array(
      'alert_msg' => $msg,
    );

    die(json_encode($dtJSON));
  }/*}}}*/

  function sub_print_po_jasa_spk($base)/*{{{*/
  {
    // if($_SESSION['userdata']->pid==1)$base->db->debug = true;

    $tpl = $base->_get_tpl('print_po_jasa_spk.html');

		$this->info_rs($base, $tpl);

    $tpl->defineDynamicBlock('row');
    $dp = new DateParse;
    $sjsid = $this->get_var('sjsid');

    $sql = "SELECT a.nama_item, a.qty, a.harga_satuan_curr AS harga_sat, a.discount_persen AS disc, 
								a.discount_rp_curr AS disc_rp, a.total_curr AS total_item, b.date_po, b.date_spk, 
								b.kode_supp, b.user_request, b.keterangan, b.subtotal_curr AS subtotal, b.diskon_final, 
								a.ppn, a.ppn_rp, b.grand_total, b.grand_total_curr, b.kode_po, c.nama_supp, 
								c.alamat_supp, c.kontak_person, c.tlp, d.fmtcode, a.kode_satuan, e.name AS tax_type, a.tax_rp_curr
								, b.create_time, get_name(b.create_id) AS create_user
            FROM spgb_jasa_spk_d a
								LEFT JOIN (
									SELECT (CASE WHEN a.setup_name='coa_pph21' THEN 'PPh 21' 
													WHEN a.setup_name='coa_pph23' THEN 'PPh 23' 
													WHEN a.setup_name='coa_pasal4' THEN 'Pajak Pasal 4' END) AS name, a.setup_value
									FROM global_setup a 
									WHERE a.setup_group='accounting' 
										AND a.setup_name IN ('coa_pph21', 'coa_pph23', 'coa_pasal4')
								) e ON (a.tax_type=e.setup_value::INTEGER), spgb_jasa_spk b, mst_supplier c, gl_currency d
            WHERE b.sjsid=a.sjsid AND c.kode_supp=b.kode_supp AND d.gcid=b.gcid AND b.sjsid=".$sjsid;
    $rs = $base->dbQuery($sql);

    if ($rs->EOF) 
      $tpl->assign('row', '<tr><td colspan="7" align="center">Data Tidak Ditemukan</td></tr>');
    else{
      $kode_po = $rs->fields['kode_po'];
      $tgl_po = $rs->fields['date_po'];
      $nmsupp = $rs->fields['nama_supp'];
      $addsupp = $rs->fields['alamat_supp'];
      $cpsupp = $rs->fields['kontak_person'];
      $tlpsupp = $rs->fields['tlp'];
      $curr = $rs->fields['fmtcode'];
      $disc_final = $rs->fields['diskon_final'];
      $ppn = $rs->fields['ppn_rp'];
      $total = $rs->fields['subtotal'];
      $grand_total = $rs->fields['grand_total_curr'];
      $ket = $rs->fields['keterangan'];
      $sign_time = $rs->fields['create_time'];
      $sign_name = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'nama_ttd_po_spk'");

      $no = 1;
      while (!$rs->EOF) {
        $tpl->assignDynamic('row', array(
          'VNO'         => $no++,
          'VNM_ITEM'    => $rs->fields['nama_item'],
          'VQTY'        => $rs->fields['qty'],
          'VSAT'        => $rs->fields['kode_satuan'],
          'VHARGA'      => $this->format_money($base, $rs->fields['harga_sat'], false, 2),
          'VDISKON'     => $rs->fields['disc'],
          'VDISC_RP'    => $this->format_money($base, $rs->fields['disc_rp'], false, 2),
          'VSUB_TOTAL'  => $this->format_money($base, $rs->fields['total_item'], false, 2),
          'VTAX_TYPE'   => $rs->fields['tax_type'],
          'VTAX_RP'     => $this->format_money($base, round($rs->fields['tax_rp_curr'], 0), false, 2), 
        ));

        $tpl->parseConcatDynamic('row');
        $rs->MoveNext();
      }
    }

    $tpl->assign(array(
      'VCOMPANY'      => $base->dbGetOne("SELECT data FROM configs WHERE confname='company_name'"),
      'VADDRESS'      => $base->dbGetOne("SELECT data FROM configs WHERE confname='company_address'"),
      'PHONE'         => $base->getLang('Phone/Fax'),
      'VPHONE'        => $base->dbGetOne("SELECT data FROM configs WHERE confname='company_phone'"),
      'VFAX'          => $base->dbGetOne("SELECT data FROM configs WHERE confname='company_fax'"),
      'VCITY'         => $base->dbGetOne("SELECT data FROM configs WHERE confname='city'"),
      'TITLE'         => $base->getLang('SURAT PERINTAH KERJA'),
      'VKODE_PO'      => $kode_po,
      'TGL'           => $base->getLang('Tanggal'),
      'VTGL_PO'       => $dp->dbtstamp2stringina($tgl_po),
      'NM_SUPP'       => $base->getLang('Nama Supplier'),
      'VNAMA_SUPP'    => $nmsupp,
      'ADD_SUPP'      => $base->getLang('Alamat Supplier'),
      'VADD_SUPP'     => $addsupp,
      'CONTACT'       => $base->getLang('Contact Person'),
      'VPERSON'       => $cpsupp,
      'TELP'          => $base->getLang('No. Telp'),
      'VNO_TELP'      => $tlpsupp,
      'NO'            => $base->getLang('No'),
      'NMITEM'        => $base->getLang('Uraian Pekerjaan'),
      'QTY'           => $base->getLang('QTY'),
      'SAT'           => $base->getLang('Satuan'),
      'HRG'           => $base->getLang('@Harga'),
      'DISC'          => $base->getLang('Disc'),
      'DISKON'        => $base->getLang('Diskon'),
      'SUBTOTAL'      => $base->getLang('Sub Total'),
      'TAX_TYPE'      => $base->getLang('Tax Type'),
      'TAX_RP'        => $base->getLang('Tax'),
      'CURR'          => $curr,
      'TOTAL'         => $base->getLang('Total'),
      'VTOTAL'        => $this->format_money($base, $total, false, 2),
      'DISC_FINAL'    => $base->getLang('Diskon Final'),
      'VDISC_FINAL'   => $this->format_money($base, $disc_final, false, 2),
      'PPN'           => $base->getLang('PPN'),
      'VPPN'          => $this->format_money($base, $ppn, false, 2),
      'GRAND_TOTAL'   => $base->getLang('Grand Total'),
      'VGRAND_TOTAL'  => $this->format_money($base, $grand_total, false, 2),
      'KET'           => $base->getLang('Keterangan'),
      'VKET'          => nl2br($ket),
      'TTD_NAME1'     => $base->dbGetOne("SELECT name_real FROM person WHERE pid=".$_SESSION['userdata']->pid),
      'JABATAN'       => $base->dbGetOne("SELECT data FROM configs WHERE confname='spk_jab'"),
      'TTD_NAME2'     => $base->dbGetOne("SELECT data FROM configs WHERE confname='spk_name'"),
      'TTD_NAME3'     => $base->dbGetOne("SELECT data FROM configs WHERE confname='nama_direktur'"),
      'SID'           => MYSID,

			'app_date' => $dp->dbtstamp2hari($sign_time) .', '. date('d M Y', strtotime($sign_time)),
			'app_time' => date('H:i:s ', strtotime($sign_time)) . 'WIB',
			'app_name' => $sign_name,
    ));

    $this->tpl = $tpl;
  }/*}}}*/

  function sub_get_satuan($base)
  {
    #$base->db->debug = true;

    $kd_sat = $this->get_var('kd_sat');

    $sql = "SELECT satuan, kode_satuan FROM mst_satuan ORDER BY satuan";
    $rs = $base->dbQuery($sql);
    
    $dtJSON = "";
    if(!$rs->EOF)
      $combo = $rs->getMenu2('kode_satuan[]', $kd_sat, true, false, 0, 'class="textbox" id="kode_satuan[]"');
    else
      $combo = "";
    
    $dtJSON[] = array('combo' => $combo);
    die(json_encode($dtJSON));
  }

  function sub_get_tax_type($base)
  {
    #$base->db->debug = true;

    $tax_type = $this->get_var('tax_type');

    $sql = "SELECT (CASE WHEN a.setup_name='coa_pph21' THEN 'PPh 21' WHEN a.setup_name='coa_pph23' THEN 'PPh 23' WHEN a.setup_name='coa_pasal4' THEN 'Pajak Pasal 4 (2)' END) AS name, a.setup_value
            FROM global_setup a 
            WHERE a.setup_group='accounting' AND a.setup_name IN ('coa_pph21', 'coa_pph23', 'coa_pasal4')";
    $rs = $base->dbQuery($sql);
    
    $dtJSON = "";
    if(!$rs->EOF)
      $combo = $rs->getMenu2('tax_type[]', $tax_type, true, false, 0, 'class="textbox" id="tax_type[]"');
    else
      $combo = "";
    
    $dtJSON[] = array('combo' => $combo);
    die(json_encode($dtJSON));
  }

  function sub_report_lead_time_pr ($base) /*{{{*/
  {
    $excel = $this->get_var('is_excel');
    $prn = $this->get_var('is_print');

    if ($excel == 't')
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=laporan_lead_time_pr.xls');
      $tpl = $base->_get_tpl('report_lead_time_pr_excel.html');
			$this->no_format_money = true;
    } elseif ($prn == 't') {
      $tpl = $base->_get_tpl('report_lead_time_pr_print.html');
    } else {
			$tpl = $base->_get_tpl('report_lead_time_pr.html');
		}

		//B: use_db_mirror
		$this->_check_use_db_mirror($base);
		if($this->use_db_mirror == 't') {
			$db = $base->db; // simpan state $base->db ke variabel sementara
			$base->db = $base->db2; // ubah variabel $base->db jadi diarahkan ke $base->db2 (server report)

			$base->dbQuery("set statement_timeout=0"); // no timeout
			$base->dbQuery("set work_mem to '1GB'"); // set work memory
		}
		//E: use_db_mirror

		//if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

    $dp = New DateParse;
    $tgl1 = $this->get_var('tgl1', date('d-m-Y'));
    $tgl2 = $this->get_var('tgl2', date('d-m-Y'));
    $no_pr = $this->get_var('no_pr');
    $is_log = $this->get_var('is_log');
    $is_inpatient = $this->get_var('is_inpatient');

    $tpl->defineDynamicBlock('row');

		$periode_type = $this->get_var('periode_type', 1);
		$rs_periode = $base->dbQuery("SELECT 'Tanggal PR', 1 UNION ALL
		SELECT 'Tanggal PO', 2 UNION ALL
		SELECT 'Tanggal GRN', 3");
		$cb_periode = $rs_periode->GetMenu2('periode_type', $periode_type, false, false, 0);

    $tpl->assign(array(
      'tgl1'  => $tgl1,
      'tgl2'  => $tgl2,
      'no_pr' => $no_pr,
      'VIS_LOG' => $is_log,
      'VIS_INPATIENT' => $is_inpatient,
      'CB_PERIODE' => $cb_periode,
    ));

		$mst_judul = array(
			'f' => array(
				-1 => 'Validasi Pembelian Farmasi',
				1 => 'Formulir Kainst Farmasi',
				2 => 'Formulir Kadiv Farmasi',
			),
			't' => array(
				-1 => 'Validasi Pembelian Logisitk Umum',
				1 => 'Formulir Logistik Umum',
				2 => 'Formulir K.A Dept Umum',
				3 => 'Formulir K.A. DIV Keuangan',
				// 4 => 'FORMULIR DIREKTUR RS',
			),
		);
		$mst_label_approval = array(
			'f' => array(
				1 => 'Level 1',
				2 => 'Level 2',
				3 => 'KA Inst Farmasi',
			),
			't' => array(
				1 => 'Purchasing Unit',
				2 => 'Kadiv Keuangan',
				3 => 'Purchasing Corporate',
			),
		);
		$tpl->assign(array(
			'APP_PR_1' => $mst_judul[$is_log][1],
			'APP_PR_2' => $mst_judul[$is_log][2],
			'APP_PR_3' => $mst_judul[$is_log][3],
			'APP_PR_-1' => $mst_judul[$is_log][-1],
			'APP_PO_1' => $mst_label_approval[$is_log][1],
			'APP_PO_2' => $mst_label_approval[$is_log][2],
			'APP_PO_3' => $mst_label_approval[$is_log][3],
		));

		$tgl_field = array(
			1 => 'b.create_time',
			2 => 'jb.tgl_spbgb',
			3 => 'ka.trans_date',
		);
		$addsql = " AND date({$tgl_field[$periode_type]}) BETWEEN date('$tgl1') AND date('$tgl2')";

    if ($no_pr != '') $addsql .= " AND a.kode_spbgk = '$no_pr'";

    if($is_log == 't') {
			$addJOIN = " AND d.is_log='t'";
			if ($periode_type == 3) $addsql .= " AND kb.other_text IN ('inpatient-log', 'outpatient-log')";
		} else {
			$addJOIN = " AND (d.is_log='f' OR d.is_log IS NULL)";
			$addsql .= " AND COALESCE(b.is_inpatient, 't') = '{$is_inpatient}'";
			$inpatient_text = ($is_inpatient == 'f') ? "outpatient" : "inpatient";
      if ($periode_type == 3) $addsql .= " AND kb.other_text = '{$inpatient_text}'";
		}

		if ($periode_type == 3) {
			$addFROM = "
			-- JOIN DATA GRN
			FROM gl_trans kb
			INNER JOIN gl_transdetail ka ON kb.gltid = ka.gltid AND ka.gttid_type = 1
			INNER JOIN mst_barang c ON c.kode_brg = ka.kode_brg
			INNER JOIN mst_golongan d ON (d.kode_golongan=c.kode_golbrg $addJOIN)
			LEFT JOIN mst_pabrik e ON c.kode_pabrik = e.kode_pabrik
			-- JOIN DATA GRN
			-- JOIN DATA PO
			INNER JOIN spb_gudang_besar jb ON kb.reff_name = jb.kode_spbgb
			INNER JOIN spb_gudang_besar_d ja ON jb.po_id = ja.po_id AND ka.kode_brg = ja.kode_brg
			INNER JOIN mst_supplier jc ON jb.kode_supp = jc.kode_supp
			-- JOIN DATA PO
			-- JOIN DATA PR
			INNER JOIN spb_gudang_kecil_d a ON ja.nomorpr_d = a.kode_spbgk_d AND ja.kode_brg = a.kode_brg
			INNER JOIN spb_gudang_kecil b ON a.kode_po = b.kode_po
			-- JOIN DATA PR
			";
			$addsql .= "AND kb.gttid = 5";
		} else {
			$addJOINPO = 'LEFT';
			if ($periode_type == 2) $addJOINPO = 'INNER';

			$addFROM = "
			-- JOIN DATA PR
			FROM spb_gudang_kecil_d a
			JOIN spb_gudang_kecil b ON b.kode_spbgk = a.kode_spbgk
			JOIN mst_barang c ON c.kode_brg = a.kode_brg
			JOIN mst_golongan d ON (d.kode_golongan=c.kode_golbrg {$addJOIN})
			LEFT JOIN mst_pabrik e ON c.kode_pabrik = e.kode_pabrik
			-- JOIN DATA PR
			-- JOIN DATA PO
			$addJOINPO JOIN spb_gudang_besar_d ja ON a.kode_spbgk_d = ja.nomorpr_d AND a.kode_brg = ja.kode_brg
			$addJOINPO JOIN spb_gudang_besar jb ON jb.po_id = ja.po_id
			$addJOINPO JOIN mst_supplier jc ON jb.kode_supp = jc.kode_supp
			-- JOIN DATA PO
			-- JOIN DATA GRN
			LEFT JOIN gl_transdetail ka ON ka.gttid = 5 AND ka.gttid_type = 1 AND ka.other_reff_code = jb.kode_spbgb AND ka.kode_brg = a.kode_brg
			LEFT JOIN gl_trans kb ON kb.gltid = ka.gltid
			-- JOIN DATA GRN
			";
		}

		$sql = "SELECT b.kode_spbgk AS kode_pr
			, a.kode_spbgk_d AS kode_pr_d
			, a.kode_brg
			, c.nama_brg
			, c.kel_brg
			, e.nama_pabrik AS principal_brg
			, a.kode_satuan
			, TO_CHAR(b.create_time::TIMESTAMP, 'YYYY-MM-DD HH24:MI:SS') AS tgl_pr
			, a.banyak AS qty_pr
			-- APPROVAL PR
			, TO_CHAR(p.approval_date::TIMESTAMP, 'YYYY-MM-DD HH24:MI:SS') AS approval_pr_1
			, RIGHT(pa.apidd_app_type, 1) AS approval_pr_status_1
			, TO_CHAR(q.approval_date::TIMESTAMP, 'YYYY-MM-DD HH24:MI:SS') AS approval_pr_2
			, RIGHT(qa.apidd_app_type, 1) AS approval_pr_status_2
			, TO_CHAR(r.approval_date::TIMESTAMP, 'YYYY-MM-DD HH24:MI:SS') AS approval_pr_3
			, RIGHT(ra.apidd_app_type, 1) AS approval_pr_status_3
			, TO_CHAR(s.approval_date::TIMESTAMP, 'YYYY-MM-DD HH24:MI:SS') AS approval_pr_last
			, RIGHT(sa.apidd_app_type, 1) AS approval_pr_status_last
			-- APPROVAL PR
			-- DATA PO
			, b.keterangan AS keterangan_pr
			, jb.kode_spbgb AS kode_po
			, TO_CHAR(jb.create_time::TIMESTAMP, 'YYYY-MM-DD HH24:MI:SS') AS tgl_po
			, ja.banyak AS qty_po
			, ja.harga_satuan AS harga_po
			, jb.keterangan AS keterangan_po
			, jc.nama_supp AS supp_po
			, ja.subtot AS subtot_po
			, ja.discount AS diskon_po
			, (ja.discount_rp * ja.banyak) AS diskon_rp_po
			, ja.ppn AS ppn_po
			, (ja.subtot * (ja.ppn / 100)) AS ppnrp_po
			, ja.subtot + (ja.subtot * (ja.ppn / 100)) AS grand_total_po
			-- APPROVAL PO
			, TO_CHAR(jb.approve_time::TIMESTAMP, 'YYYY-MM-DD HH24:MI:SS') AS approval_po_1
			, TO_CHAR(jb.approve_time_t2::TIMESTAMP, 'YYYY-MM-DD HH24:MI:SS') AS approval_po_2
			, TO_CHAR(jb.approve_time_t3::TIMESTAMP, 'YYYY-MM-DD HH24:MI:SS') AS approval_po_3
			, COALESCE(jb.is_reject, FALSE) AS approval_po_status
			-- APPROVAL PO
			-- , CEIL(EXTRACT(EPOCH FROM jb.create_time::TIMESTAMP - b.create_time::TIMESTAMP) / 86400) as durasi_pr_po
			, COALESCE(NULLIF(EXTRACT(DAY FROM AGE(jb.create_time::TIMESTAMP, b.create_time::TIMESTAMP)), 0), 1) as durasi_pr_po
			-- DATA PO
			-- DATA GRN
			, ka.reff_code AS kode_grn
			, SUM(ka.vol) AS qty_grn
			, TO_CHAR(ka.create_time::TIMESTAMP, 'YYYY-MM-DD HH24:MI:SS') AS tgl_grn
			, kb.description AS keterangan_grn
			, SUM(((ka.debet + (ka.vol * ka.other_value)) / ka.vol)) AS harga_grn
			, SUM(ka.debet) AS subtot_grn
			, SUM((CASE
				WHEN COALESCE(ka.other_value, 0) <> 0 THEN COALESCE(ka.other_value, 0) / ((ka.debet / ka.vol) + ka.other_value) * 100
				ELSE NULL
			END)) AS diskon_grn
			, SUM(ka.other_value * ka.vol) AS diskon_rp_grn
			, ja.ppn AS ppn_grn
			, SUM((ka.debet * (ja.ppn / 100))) AS ppn_rp_grn
			, SUM(ka.debet + (ka.debet * (ja.ppn / 100))) AS grand_total_grn
			-- , CEIL(EXTRACT(EPOCH FROM ka.create_time::TIMESTAMP - jb.create_time::TIMESTAMP) / 86400) as durasi_po_grn
			, COALESCE(NULLIF(EXTRACT(DAY FROM AGE(ka.create_time::TIMESTAMP, ed.esign_time::TIMESTAMP)), 0), 1) as durasi_po_grn
			-- DATA GRN
			-- ESIGN
			, TO_CHAR(ed.esign_time::TIMESTAMP, 'YYYY-MM-DD HH24:MI:SS') as esign_time
			-- ESIGN
		$addFROM
		-- APPROVAL PR
		LEFT JOIN approval_proses_d pa ON a.kode_spbgk_d = pa.nomorpr_d
		 AND a.kode_brg = pa.kode_brg
		 AND LEFT(pa.apidd_app_type, LENGTH(pa.apidd_app_type) - 1)::int = 1
		LEFT JOIN approval_proses p ON pa.apid = p.apid
		LEFT JOIN approval_proses_d qa ON a.kode_spbgk_d = qa.nomorpr_d
		 AND a.kode_brg = qa.kode_brg
		 AND LEFT(qa.apidd_app_type, LENGTH(qa.apidd_app_type) - 1)::int = 2
		LEFT JOIN approval_proses q ON qa.apid = q.apid
		LEFT JOIN approval_proses_d ra ON a.kode_spbgk_d = ra.nomorpr_d
		 AND a.kode_brg = ra.kode_brg
		 AND LEFT(ra.apidd_app_type, LENGTH(ra.apidd_app_type) - 1)::int = 3
		LEFT JOIN approval_proses r ON ra.apid = r.apid
		LEFT JOIN approval_proses_d sa ON a.kode_spbgk_d = sa.nomorpr_d
		 AND a.kode_brg = sa.kode_brg
		 AND LEFT(sa.apidd_app_type, LENGTH(sa.apidd_app_type) - 1)::int = -1
		LEFT JOIN approval_proses s ON sa.apid = s.apid
		-- APPROVAL PR

		--Start Esign
		-- FT-242854-TC103324-CR_2475_-_Lock_GRN_dan_revisi_tarikan_data_leadtime[AI] START
		-- esign_time hanya terisi jika PO benar-benar sudah selesai di-esign (semua signer tanda tangan), reuse logic esign_status dari cmd=list_po
		LEFT JOIN (
			SELECT edm.reff_id AS po_id, edm.latest_upload_time AS esign_time
			FROM esign_document edm
			WHERE edm.source = 'purchasing'
			AND EXISTS (SELECT 1 FROM esign_document_signer eds WHERE eds.edid = edm.edid)
			AND NOT EXISTS (SELECT 1 FROM esign_document_signer eds2 WHERE eds2.edid = edm.edid AND COALESCE(eds2.signer_status, 0) <> 1)
		) ed ON jb.po_id = ed.po_id
		-- FT-242854-TC103324-CR_2475_-_Lock_GRN_dan_revisi_tarikan_data_leadtime[AI] END
		--END Esign
		WHERE 1=1 AND b.is_purchase = 't' {$addsql}
		GROUP BY b.kode_po, a.kode_po_d, c.kode_brg, e.kode_pabrik, pa.apidd, p.apid, qa.apidd, q.apid, ra.apidd, r.apid, sa.apidd, s.apid,
			jb.po_id, ja.kode_spbgb_d, jc.kode_supp, ka.reff_code, ka.create_time, kb.description, kb.gltid, ed.esign_time
		ORDER BY b.tgl_spbgk DESC, jb.create_time DESC, kb.trans_date DESC";

    if (!empty($this->P)) $arr = $this->P;
    elseif (!empty($this->Q)) $arr = $this->Q;

    foreach ($arr as $k => $v)
    {
      if ($k != 'row' && $k != 'mod') $add_link .= "&cmd=report_lead_time_pr&".$k."=".$v."";
    }

    $link .= $add_link;

    global $QUERY_STRING;
    $QUERY_STRING = $link;

    $p = New TeraNavbar($base, 'row');
    $maxnum = $base->kcfg['maxnum'];
    $p->show_page_num = false; // ngga ada paging

    if ($excel == 't' || $prn == 't') $rs = $base->dbQuery($sql);
    else $rs = $p->Execute($sql, $maxnum, $maxnum);

    $l = "";
    $links = $p->getlinks("all","on");
    if (count($links) > 0)
    {
      for ($y = 0; $y < count($links); $y++) $l .= $links[$y] ."&nbsp;&nbsp;";

      $tpl->assign('PREVNEXT', $l);
    }
    else $tpl->assign('PREVNEXT','');

    if ($excel == 't' || $prn == 't')
      $tpl->assign('PREVNEXT', '');
    
    if ($rs->EOF)
      $tpl->assign('row', '<tr><td colspan="14" align="center">'.$base->getLang('Data tidak ditemukan').'</td></tr>');

    $no = @intval($this->get_var('row') * $maxnum) + 1;
		$group_data = [];
    while (!$rs->EOF)
    {

      // B: ALL DATA PO NYA
      $kode_po = '';
      $tgl_po = '';
      $qty_po = '';
      $durasi_pr_po = '';

      if ($rs->fields['kode_po'] != '')
      {
        $kode_po = $rs->fields['kode_po'];
        $tgl_po = $rs->fields['tgl_po'];
        $qty_po = $rs->fields['qty_po'];
        $durasi_pr_po = $rs->fields['durasi_pr_po'];
      }
      // E: ALL DATA PO NYA

      // B: ALL DATA GRN NYA
      $kode_grn = '';
      $tgl_grn = '';
      $qty_grn = '';
      $durasi_po_grn = '';

      if ($rs->fields['kode_grn'] != '')
      {
        $kode_grn = $rs->fields['kode_grn'];
        $tgl_grn = $rs->fields['tgl_grn'];
        $qty_grn = $rs->fields['qty_grn'];
        $durasi_po_grn = $rs->fields['durasi_po_grn'];
      }
      // E: ALL DATA GRN NYA

			$data_grn = array(
        'VKODE_PENERIMAAN'    => $kode_grn,
        'VTANGGAL_PENERIMAAN' => $tgl_grn,
        'VBANYAK_PENERIMAAN'  => $qty_grn,
        'VDURASI_PO_GR'       => $durasi_po_grn,

        'VKETERANGAN_GRN'     => $rs->fields['keterangan_grn'],
				'VHARGA_GRN' 					=> $this->format_money($base, $rs->fields['harga_grn']),
				'VSUBTOT_GRN' 				=> $this->format_money($base, $rs->fields['subtot_grn']),
				'VDISKON_GRN' 				=> $this->format_money($base, $rs->fields['diskon_grn']),
				'VDISKON_RP_GRN' 			=> $this->format_money($base, $rs->fields['diskon_rp_grn']),
				'VPPN_GRN' 						=> $this->format_money($base, $rs->fields['ppn_grn']),
				'VPPN_RP_GRN' 				=> $this->format_money($base, $rs->fields['ppn_rp_grn']),
				'VGTOTAL_GRN' 				=> $this->format_money($base, $rs->fields['grand_total_grn']),
			);

			$data_po = array(
        'VKODE_PO'            => $rs->fields['kode_po'],
        'VTANGGAL_PO'         => $tgl_po,
        'VBANYAK_PO'          => $qty_po,
        'VDURASI_PR_PO'       => $durasi_pr_po,
				'VKETERANGAN_PO' 			=> $rs->fields['keterangan_po'],
        'VSUPP_PO'     				=> $rs->fields['supp_po'],
				'VHARGA_PO' 					=> $this->format_money($base, $rs->fields['harga_po']),
        'VSUBTOT_PO'     			=> $this->format_money($base, $rs->fields['subtot_po']),
				'VDISKON_PO' 					=> (float) $rs->fields['diskon_po'],
				'VDISKON_RP_PO' 			=> $this->format_money($base, $rs->fields['diskon_rp_po']),
				'VPPN_PO' 						=> (float) $rs->fields['ppn_po'],
				'VPPNRP_PO' 					=> $this->format_money($base, $rs->fields['ppnrp_po']),
				'VGTOTAL_PO' 					=> $this->format_money($base, $rs->fields['grand_total_po']),

        'VAPPROVAL_PO_1'      => $rs->fields['approval_po_1'],
        'VAPPROVAL_PO_2'      => $rs->fields['approval_po_2'],
        'VAPPROVAL_PO_3'      => $rs->fields['approval_po_3'],
        'VAPPROVAL_PO_STATUS' => $rs->fields['approval_po_status'],
	'VESIGN_TIME' => $rs->fields['esign_time'],
			);

			$data_pr = array(
        'VKODE_SPBGK'         => $rs->fields['kode_pr'],
        'VNAMA_BRG'           => $rs->fields['nama_brg'],
        'VBANYAK'             => $rs->fields['qty_pr'],
        'VKODE_SATUAN'        => $rs->fields['kode_satuan'],
        'VTGL_SPBGK'          => $rs->fields['tgl_pr'],
        'VKETERANGAN_PR'      => $rs->fields['keterangan_pr'],
        'VPRINCIPAL_BRG'      => $rs->fields['principal_brg'],
        'VKEL_BRG'     				=> $rs->fields['kel_brg'],

        'VAPPROVAL_PR_1'      => $rs->fields['approval_pr_1'],
        'VAPPROVAL_PR_STATUS_1' => $rs->fields['approval_pr_status_1'],
        'VAPPROVAL_PR_2'      => $rs->fields['approval_pr_2'],
        'VAPPROVAL_PR_STATUS_2' => $rs->fields['approval_pr_status_2'],
        'VAPPROVAL_PR_3'      => $rs->fields['approval_pr_3'],
        'VAPPROVAL_PR_STATUS_3' => $rs->fields['approval_pr_status_3'],
        'VAPPROVAL_PR_LAST'   => $rs->fields['approval_pr_last'],
        'VAPPROVAL_PR_STATUS_LAST' => $rs->fields['approval_pr_status_last'],
			);

			/*
      $tpl->assignDynamic('row', array(
        'VNO'                 => $no++,
        'VKODE_APP'           => $kode_app,
        'VTANGGAL_APP'        => $tgl_app,
        'VDURASI_GR_APP'      => $durasi_grn_app,
        'VKODE_PAY'           => $kode_pay,
        'VTANGGAL_PAY'        => $tgl_pay,
        'VDURASI_APP_PAY'     => $durasi_app_pay,
      ));
			*/

			$kode_pr = $rs->fields['kode_pr_d'];
			$kode_po = $rs->fields['kode_po'];
			$kode_grn = $rs->fields['kode_grn'];

			if (!isset($group_data[$kode_pr])) {
				$group_data[$kode_pr] = [
					'data_pr' => $data_pr,
					'kode_pr' => $kode_pr,
					'po_count' => 0,
					'grn_count' => 0,
					'po' => [],
				];
			}

			if (!isset($group_data[$kode_pr]['po'][$kode_po])) {
				$group_data[$kode_pr]['po'][$kode_po] = [
					'data_po' => $data_po,
					'kode_po' => $kodePo,
					'grn_count' => 0,
					'grn' => [],
				];
				$group_data[$kode_pr]['po_count']++;
			}

			if (!isset($group_data[$kode_pr]['po'][$kode_po]['grn'][$kode_grn])) {
				$group_data[$kode_pr]['po'][$kode_po]['grn'][$kode_grn] = [
					'data_grn' => $data_grn,
					'kode_grn' => $kode_grn,
				];
				$group_data[$kode_pr]['po'][$kode_po]['grn_count']++;
				$group_data[$kode_pr]['grn_count']++;
			}

      $rs->MoveNext();
    }

		$placeholder = array(
			'VNO', 'VKODE_SPBGK', 'VNAMA_BRG', 'VBANYAK', 'VKODE_SATUAN', 'VKETERANGAN_PR', 'VTGL_SPBGK', 
			'VAPPROVAL_PR_1', 'VAPPROVAL_PR_2', 'VAPPROVAL_PR_3', 'VAPPROVAL_PR_LAST', 'VAPPROVAL_PR_STATUS',
			'VKODE_PO', 'VTANGGAL_PO', 'VBANYAK_PO', 'VHARGA_PO', 'VDISKON_PO', 'VDISKON_RP_PO', 'VSUBTOT_PO',
			'VPPN_PO', 'VPPNRP_PO', 'VGTOTAL_PO', 'VKETERANGAN_PO', 'VSUPP_PO', 'VAPPROVAL_PO_1', 'VAPPROVAL_PO_2',
			'VAPPROVAL_PO_3', 'VAPPROVAL_PO_STATUS', 'VESIGN_TIME', 'VDURASI_PR_PO', 'VKODE_PENERIMAAN', 'VTANGGAL_PENERIMAAN',
			'VBANYAK_PENERIMAAN', 'VHARGA_GRN', 'VDISKON_GRN', 'VDISKON_RP_GRN', 'VSUBTOT_GRN', 'VPPN_GRN',
			'VPPN_RP_GRN', 'VGTOTAL_GRN', 'VKETERANGAN_GRN', 'VDURASI_PO_GR', 'VKEL_BRG', 'VPRINCIPAL_BRG',
		);
		$arr_p = array();
		foreach($placeholder as $p) {
			$arr_p[$p] = '';
		}

		$i = $j = $k = 0;
		$ia = $ja = $ka = 0;
		$status_arr = array(
			'a' => 'Approved',
			'c' => 'Rejected',
			'f' => 'Approved',
			't' => 'Rejected',
		);
		foreach ($group_data as $kode_pr => $pr) {
			$pr['data_pr']['VNO'] = $no++;
			$tpl->assignDynamic('row', $pr);
			foreach ($pr['po'] as $kode_po => $po) {
				foreach ($po['grn'] as $kode_grn =>  $grn) {
					$row_pr = $row_po = $row_grn = 0;

					$tpl2 = null;
					if ($last_pr !== $kode_pr || $kode_pr == '') {
						$tpl2 = $base->_get_tpl('lead_time_grid_pr.html');
						if ($kode_pr == '') $tpl2->assign($arr_p);
						else {
							$pr['data_pr']['VAPPROVAL_PR_STATUS'] =
								$pr['data_pr']['VAPPROVAL_PR_STATUS_LAST'] ?:
								$pr['data_pr']['VAPPROVAL_PR_STATUS_3'] ?:
								$pr['data_pr']['VAPPROVAL_PR_STATUS_2'] ?:
								$pr['data_pr']['VAPPROVAL_PR_STATUS_1'];

							$pr['data_pr']['VAPPROVAL_PR_STATUS'] = $status_arr[$pr['data_pr']['VAPPROVAL_PR_STATUS']] ?: '';
							$tpl2->assign($pr['data_pr']);
							$tpl2->assign('rowspan_pr', $pr['grn_count']);
						}
					}
					$tpl->assignDynamic('row', 'row_pr', $tpl2, 'template');

					$tpl2 = null;
					if ($last_po !== $kode_pr.'-'.$kode_po || $kode_po == '') {
						$tpl2 = $base->_get_tpl('lead_time_grid_po.html');
						if ($kode_po == '') $tpl2->assign($arr_p);
						else {
							$po['data_po']['VAPPROVAL_PO_STATUS'] = $status_arr[$po['data_po']['VAPPROVAL_PO_STATUS']] ?: '';
							$tpl2->assign($po['data_po']);
							$tpl2->assign('rowspan_po', $po['grn_count']);
						}
					}
					$tpl->assignDynamic('row', 'row_po', $tpl2, 'template');

					$tpl2 = null;
					$tpl2 = $base->_get_tpl('lead_time_grid_grn.html');
					if ($kode_grn == '') $tpl2->assign($arr_p);
					else {
						$tpl2->assign($grn['data_grn']);
						$tpl2->assign('rowspan_grn', 1);
					}
					$tpl->assignDynamic('row', 'row_grn', $tpl2, 'template');

					$tpl2 = null;
					
          $tpl2 = $base->_get_tpl('lead_time_grid_more.html');
          if ($kode_pr == '') $tpl2->assign($arr_p);
          else {
            $tpl2->assign($pr['data_pr']);
            
          }
					
					$tpl->assignDynamic('row', 'row_more', $tpl2, 'template');

					$tpl->parseConcatDynamic('row');

					$last_pr = $kode_pr;
					$last_po = $kode_pr.'-'.$kode_po;
					$k++;
				}
				$j++;
			}
			$i++;
		}

		//B: use_db_mirror
		if($this->use_db_mirror == 't') {
      $base->db->Execute("set statement_timeout={$base->kcfg['statement_timeout']}");
			$base->dbQuery("set work_mem to DEFAULT"); // set back to DEFAULT
			$base->db = $db; // kembalikan variabel $base->db ke state awal
		}
		//E: use_db_mirror

    $this->tpl = $tpl;
  } /*}}}*/

  function sub_report_lead_time_pr_old($base)
  {
      // if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

      $tgl1 = $this->get_var('tgl1',date('d-m-Y'));
      $tgl2 = $this->get_var('tgl2',date('d-m-Y'));
      $no_pr = $this->get_var('no_pr');
      $excel      = $this->get_var('is_excel');    
      $prn        = $this->get_var('is_print');
      $d = new DateParse;
      if($this->get_var('is_excel')=='t')
      {
      //  echo"tes";
         header('content-type: application/vnd.ms-excel');
         header('Content-Disposition: attachment; filename=laporan_lead_time_pr.xls');
         $tpl = $base->_get_tpl('report_lead_time_pr_excel.html');

      }
      elseif($this->get_var('is_print')=='t')
      {
        $tpl = $base->_get_tpl('report_lead_time_pr_print.html');
      }
      else
      {
        $tpl = $base->_get_tpl('report_lead_time_pr.html');
      }

      $tpl->assign(array(
        'tgl1'=> $tgl1,
        'tgl2'=> $tgl2,
        'no_pr'=> $no_pr,
      ));

      $tpl->defineDynamicBlock('row');

      $addsql = '';
      if($no_pr != '')
      {
         $addsql .= " AND a.kode_spbgk = '".$no_pr."'";
      }

      $sql_pr = "SELECT b.kode_spbgk
                      , a.kode_brg
                      , c.nama_brg
                      , b.create_time::TIMESTAMP AS tgl_spbgk
                      , a.banyak
                      , a.kode_satuan
                      , a.kode_spbgk_d
                FROM spb_gudang_kecil_d a JOIN spb_gudang_kecil b ON (a.kode_spbgk = b.kode_spbgk)
                JOIN mst_barang c ON (a.kode_brg = c.kode_brg)
                WHERE b.is_purchase = 't' AND date(b.create_time) between date('".$tgl1."') and date('".$tgl2."') ".$addsql."
                ORDER BY b.tgl_spbgk DESC, b.kode_spbgk";
      if(!empty($this->P))  $arr=$this->P;
      else if(!empty($this->Q)) $arr=$this->Q;
            
      foreach($arr as $k => $v)
      {
        if($k!='row' && $k!='mod')$add_link .= "&cmd=report_lead_time_pr&".$k."=".$v."";
      }
      $link .= $add_link;
        
      global $QUERY_STRING;
      $QUERY_STRING = $link;  
              
      $p = new TeraNavbar($base,'row');
      $p->show_page_num = false;
      if ($excel == 't' || $prn == 't')
      {
        $rs_pr = $base->dbquery($sql_pr); //ngga ada paging
      }
      else
      {
        $rs_pr = $p->Execute($sql_pr,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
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
            
      if ($excel == 't' || $prn == 't')
          $tpl->assign('PREVNEXT','');
            
      if ($rs_pr->recordCount()<1)
      {
        $tpl->assign('row','<tr><td colspan="14" align="center">'.$base->getLang('Data tidak ditemukan').'</td></tr>');
      }
            
            
      $no  = @intval($this->get_var('row') * $base->kcfg['maxnum'])+1;
            

      $sql_po = "SELECT a.nomorpr_d
                      , a.kode_brg
                      , a.banyak
                      , b.create_time::TIMESTAMP AS tgl_spbgb
                      , b.kode_spbgb
                 FROM spb_gudang_besar_d a JOIN spb_gudang_besar b ON (a.po_id = b.po_id)
                 JOIN spb_gudang_kecil_d c ON (a.nomorpr_d = c.kode_spbgk_d)
                 JOIN spb_gudang_kecil d ON (c.kode_spbgk = d.kode_spbgk)
                 WHERE a.nomorpr_d IS NOT NULL";
      $rs_po = $base->dbquery($sql_po);

      $arr_po = array();

      while(!$rs_po->EOF)
      {
          $arr_po[$rs_po->fields['nomorpr_d']][$rs_po->fields['kode_brg']] = $rs_po->fields;
          $rs_po->moveNext();

      }

      $sql_penerimaan = "SELECT a.reff_code
                              , a.kode_brg
                              , a.vol
                              , a.trans_date
                              , a.other_reff_code
                         FROM gl_transdetail a 
                         WHERE a.gttid=5 AND a.gttid_type=1 ";
      $rs_penerimaan = $base->dbquery($sql_penerimaan);

      $arr_penerimaan = array();

      while(!$rs_penerimaan->EOF)
      {
          $arr_penerimaan[$rs_penerimaan->fields['other_reff_code']][$rs_penerimaan->fields['kode_brg']] = $rs_penerimaan->fields;
          $rs_penerimaan->moveNext();

      }

      if($rs_pr->EOF)
      {
        $tpl->assign('row','');
      }
      else
      {
         
         while(!$rs_pr->EOF)
         {

            $kode_po    = '';
            $banyak_po    = '';
            $tanggal_po = '';
            $durasi_pr_po = '';
            if(isset($arr_po[$rs_pr->fields['kode_spbgk_d']][$rs_pr->fields['kode_brg']])){

                $kode_po    = $arr_po[$rs_pr->fields['kode_spbgk_d']][$rs_pr->fields['kode_brg']]['kode_spbgb'];
                $banyak_po  = $arr_po[$rs_pr->fields['kode_spbgk_d']][$rs_pr->fields['kode_brg']]['banyak'];
                $tanggal_po = $d->dbtstamp2stringlong($arr_po[$rs_pr->fields['kode_spbgk_d']][$rs_pr->fields['kode_brg']]['tgl_spbgb']);

                $kode_penerimaan = '';
                $tanggal_penerimaan = '';
                $banyak_penerimaan = '';
                $durasi_po_gr = '';
                if(isset($arr_penerimaan[$kode_po][$rs_pr->fields['kode_brg']])){

                  $kode_penerimaan = $arr_penerimaan[$kode_po][$rs_pr->fields['kode_brg']]['reff_code'];  
                  $tanggal_penerimaan = $d->dbtstamp2stringlong($arr_penerimaan[$kode_po][$rs_pr->fields['kode_brg']]['trans_date']);
                  $banyak_penerimaan = $arr_penerimaan[$kode_po][$rs_pr->fields['kode_brg']]['vol']; 
                  $durasi_po_gr = $base->dbGetOne("SELECT AGE('".$arr_penerimaan[$kode_po][$rs_pr->fields['kode_brg']]['trans_date']."','".$arr_po[$rs_pr->fields['kode_spbgk_d']][$rs_pr->fields['kode_brg']]['tgl_spbgb']."') ");

                }

                $durasi_pr_po = $base->dbGetOne("SELECT AGE('".$arr_po[$rs_pr->fields['kode_spbgk_d']][$rs_pr->fields['kode_brg']]['tgl_spbgb']."','".$rs_pr->fields['tgl_spbgk']."') ");
                
            }

            $kode_prnya  = '';

            if($kode_pr != $rs_pr->fields['kode_spbgk']){

                $kode_prnya  = $rs_pr->fields['kode_spbgk'];

            }

            $find = array("days","day");
            $replace = array("Hari","Hari");
            $durasi_pr_po = str_replace($find,$replace,$durasi_pr_po);
            $durasi_po_gr = str_replace($find,$replace,$durasi_po_gr);

            $tpl->assignDynamic('row',array(
              'VNO'           => $no++,
              'VKODE_SPBGK'   => $kode_prnya,
              'VNAMA_BRG'     => $rs_pr->fields['nama_brg'],
              'VBANYAK'       => $rs_pr->fields['banyak'],
              'VKODE_SATUAN'  => $rs_pr->fields['kode_satuan'],
              'VTGL_SPBGK'    => $d->dbtstamp2stringlong($rs_pr->fields['tgl_spbgk']),
              'VKODE_PO'      => $kode_po,
              'VTANGGAL_PO'   => $tanggal_po,
              'VBANYAK_PO'   => $banyak_po,
              'VKODE_PENERIMAAN'   => $kode_penerimaan,
              'VTANGGAL_PENERIMAAN'   => $tanggal_penerimaan,
              'VBANYAK_PENERIMAAN'   => $banyak_penerimaan,
              'VDURASI_PR_PO'   => $durasi_pr_po,
              'VDURASI_PO_GR'   => $durasi_po_gr,
            
            ));
        
            $tpl->parseConcatDynamic('row');
            
            $kode_pr = $rs_pr->fields['kode_spbgk'];

            $rs_pr->moveNext();
         }
      }
      $this->tpl = $tpl;
  }


    function sub_report_sp_turunan($base)
    {
	$tgl1 = $this->get_var('tgl1',date('d-m-Y'));
	$tgl2 = $this->get_var('tgl2',date('d-m-Y'));
	$no_po = $this->get_var('no_po');
	
	if($this->get_var('is_excel')=='t')
	{
	//	echo"tes";
	   header('content-type: application/vnd.ms-excel');
           header('Content-Disposition: attachment; filename=report_sp_turunan.xls');
	   $tpl = $base->_get_tpl('report_sp_turunan_excel.html');
	}
	elseif($this->get_var('is_print')=='t')
	{
	  $tpl = $base->_get_tpl('report_sp_turunan_print.html');
	}
	else
	{
	  $tpl = $base->_get_tpl('report_sp_turunan.html');
	}
	$tpl->defineDynamicBlock('row');
	

	$tpl->assign(array(
	'tgl1'=> $tgl1,
	'tgl2'=> $tgl2,
	'no_po'=> $no_po,

	));
	
	$addsql = '';
	if($no_po != '')
	{
	   $addsql .= " AND (a.kode_spbgb = '".$no_po."' OR c.kode_spbgb = '".$no_po."')";
	}

	$sql = " SELECT a.kode_spbgb,
			d.nama_brg,
			e.nama_supp,
			a.tgl_spbgb as tgl_sp_turunan,
			c.kode_spbgb as kode_sp_turunan,
			f.nama_supp as supplier_turunan
		FROM spb_gudang_besar a 
		JOIN spb_gudang_besar_d b on (a.po_id = b.po_id)
		JOIN spb_gudang_besar c on (a.id_turunan::integer = c.po_id)
		JOIN mst_barang d on (b.kode_brg = d.kode_brg)
		JOIN mst_supplier e on(a.kode_supp = e.kode_supp)
		JOIN mst_supplier f on(c.kode_supp = f.kode_supp)
		AND date(a.tgl_spbgb) between date('".$tgl1."') and date('".$tgl2."')
    AND a.is_po_turunan = 't'
		$addsql
		";
	$rs = $base->dbquery($sql);
//	echo "<pre>".$sql."</pre>";
	if($rs->EOF)
	{
	  $tpl->assign('row','');
	}
	else
	{
		$no = 1;
	    while(!$rs->EOF)
	   {
		$tpl->assignDynamic('row',array(
	
		'VNO'		=> $no,
		'VSPBGB_AWAL'=>$rs->fields['kode_spbgb'],
		'VBRG'	     =>$rs->fields['nama_brg'],
		'VSUPP_AWAL'=> $rs->fields['nama_supp'],
		'VTGL_SPBGB_NEXT'=> date('d F Y',strtotime($rs->fields['tgl_sp_turunan'])),
		'VSPBGB_NEXT'=> $rs->fields['kode_sp_turunan'],
		'VSUPP_NEXT'=> $rs->fields['supplier_turunan'],
		));
		
		$tpl->parseConcatDynamic('row');
		$no++;
		$rs->moveNext();
	   }
	}
	$this->tpl = $tpl;
    }

    function _update_keranjang_rop ($base, $thrid) /*{{{*/
    {
      $ok = $base->dbquery("UPDATE history_rop SET periode_pesan = NULL, status_pr = NULL WHERE thrid = ".$thrid);

      return $ok;
    } /*}}}*/


    function sub_pesanPO_multi (&$base)/*{{{*/
    {
      //$base->db->debug = true;
      $tpl = $base->_get_tpl('farmasi_purchasing_po_add_new_multi.html');
      //list combobox currency   
      $currRate   = $this->get_var('currRate','1');
      $sql_curr = "SELECT fmtcode, gcid FROM gl_currency ORDER BY gcid";
      $rs_curr  = $base->dbquery($sql_curr);
      $cb_term = $base->dbQuery("(SELECT 'Lain-lain' AS setup_desc, '' AS setup_value)
                                UNION ALL
                               (SELECT setup_desc,setup_value 
                                FROM global_setup 
                                WHERE setup_group='accounting' AND setup_name='due_day' ORDER BY to_number(setup_value,'9999'))");

    /*$ppn = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='is_tax'");*/
    $ppn = $this->get_ppn_beli($base);

    $is_lab     = $this->get_var('is_lab');
    $is_log     = $this->get_var('is_log');
  	if($is_log=='t')     $type_po = 'Logistic';
    elseif($is_lab=='t') $type_po = 'Laboratory';
    else                 $type_po = 'Pharmacy';

#$default_ket = $is_log == 't' ? '' : 'Obat Atau Alkes yang diterima oleh bagian pembelian harus memiliki expire date minimal 2 tahun';
    $default_ket = $is_log == 't' ? '' : 'Mohon barang dikirim ke logistik farmasi sebelum pkl. 16:00, kecuali hari Sabtu sebelum pkl. 14:00';
    $act        = $this->get_var('act');      

      $is_inpatient = $this->get_var('is_inpatient');

      $tpl->assign(array(
                'LIST'              => $base->getLang('New Purchase Orders'),
                'REV'               => "",
                'Tgl. PO'           => $base->getLang('Tanggal PO'),
                'tgl1'              => (trim($this->get_var('tgl1')==''))?date('d-m-Y'):$this->get_var('tgl1'),
                'Tgl. Pengiriman'   => $base->getLang('Tanggal Pengiriman'),
                'tgl2'              => (trim($this->get_var('tgl2')==''))?date('d-m-Y',time()+(10*86400)):$this->get_var('tgl2'),
                'Nama Supplier'     => ($is_lab=='t')?$base->getLang('Laboratorium Rujukan'):$base->getLang('Nama Supplier'),
                'VSUPP'             => $vsupp,
		        'Quotation Number'  => $base->getLang('Quotation Number'),
                'VQN'				=> $this->get_var('vqn', $vendor_quotation),
                'Jenis PO'			=> $base->getLang('Jenis PO'),
                'VJENIS_PO'         => $type_po,  //jangan make getLang, cos nilainya digunakan di database function get_next_kodespbgb()
                'VUSER'             => $_SESSION['userdata']->real_name,
                'Term of Payment'   => $base->getLang('Term of Payment'),
                'VTERM'				=> "",
                'VTERM_FREE'        => "",
                'Currency'          => $base->getLang('Currency'),
                'CB_CURR'           => $rs_curr->getMenu2('gcid', $this->get_var('gcid', $gcid),false,false,0,'id="gcid" onChange="gcidChanged($(this).attr(\'myid\'));" {DISABLE}'),
                'Currency Rate'     => $base->getLang('Currency Rate'),
                'VCB_TERM'          => $cb_term->getMenu2('term','',false,false,0,"id=\"term\" onchange=\"changeTerm($(this).attr('myid'));\""),
                'KET'               => $base->getLang('Keterangan'),
				'Alamat_pengiriman' => $base->getLang('Alamat Pengiriman'),
				'PIC_Terima'        => $base->getLang('PIC Terima Barang'),
                'VKET'              => $this->get_var('keterangan', $default_ket),
                'Keterangan PR'		=> $base->getLang('Keterangan PR'),
		        'VKETPR'			=> $this->get_var('keteranganPR', $keterangan_pr),
                'VCMD'              => $act,
                'VPO'				=> $po_id,
                'VKODE_SPBGB'       => $kode_spbgb,
                'IS_LOG'            => $is_log,
				'IS_LAB'			=> $is_lab,
                //list
                'Nama_Item'         => $base->getlang('Nama Item'),
                'Satuan'            => $base->getlang('Satuan'),
                'Jumlah'            => $base->getlang('Jumlah'),
                'Curr Rate'         => $base->getlang('Harga '),
                'CURR_FMT'          => ($this->get_var('curr_fmt')=='')?'(Rp)':$this->get_var('curr_fmt'),
                'Subtotal'          => $base->getlang('Subtotal'),
                'Action'            => $base->getlang('Action'),
                'Hapus Item'        => $base->getLang('Hapus Item'),
                //perhitungan
                'VSUBTOTAL'			=> '0',
                'VSUBTOTAL_CURR'	=> '0',
                'VTOTAL'            => '0',
                'VTOTAL_CURR'       => '0',
                'VPPN'				=> $this->get_var('ppn', $ppn),
                'VPPN_RP'           => $this->get_var('ppn_rp','0'),
                'VONGKIR'           => $this->get_var('ongkir','0'),
                'VDISKON_FINAL'     => $this->get_var('diskon_final','0'),
                'VMAX_NONPR'        => $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='batas_maksimum_harga_po_tanpa_pr'"),
		        'Pesan Item'        => $base->getLang('Pesan Item'),
                'Cancel PO'         => $base->getlang('Cancel PO'),
                'Close PO'          => $base->getLang('Close PO'),
                'Pilih Item'        => $base->getLang('Pilih Item'),
                'Update Data'       => $base->getLang('Update Data'),
                'Back'              => $base->getLang('Back'),
                //setting akses
                'RO'                => "",
                'DISABLE'           => "",
		'DISABLED2'         => "",
	        'DISABLED3'=> ($is_log!='t')?"readonly='readonly'":"",
                'HIDE'              => "",
                'HIDE1'             => "style='display:none;'",
                'HIDE2'             => "",
                'HIDE3'             => "style='display:none;'",
                'HIDE4'             => "style='display:none;'",
                'HIDE5'             => ($act=='act_pesanPO')?"style='display:none;'":"",
                'HIDE8'             => ($act=='act_pesanPO')?"style='display:none;'":"",
		'HIDE6'             => "",
                'VSTATUS'           => $this->get_var('act'),
                //setting default
                'ERR'               => $errmsg,
                'OPT_CURR'          => "<option>$currRate</option>",
                'SID'               => MYSID,
				'VPIC'				=>"",
				'VALMT_KIRIM'		=>$base->dbGetOne("SELECT data FROM configs WHERE confname='company_name'").' ' .$base->dbGetOne("SELECT data FROM configs WHERE confname='company_address'").' ' .$base->dbGetOne("SELECT data FROM configs WHERE confname='company_phone'"),
				'VHIDE_LAB'			=>'hidden',

                'VIS_INPATIENT'     => $is_inpatient,

          ));


      $tpl->Assign(array(
        'IS_LOG' => $this->get_var('is_log'),
        'IS_LAB' => $this->get_var('is_lab'),
      ));

      $this->tpl = $tpl;
    }/*}}}*/


    //sfii -->
    function sub_list_hari_term_of_pay($base){
      $kode_supp = $this->get_var('kode_supp');
      $duedate = $base->dbgetone("SELECT duedate FROM mst_supplier WHERE kode_supp = '".$kode_supp."'");
      if($duedate != '' OR $duedate != NULL){
        $ret = true;
        $errmsg = '';
      }else{
        $ret = false;
        $errmsg = 'Data Kosong';
      }

      $result = array(
                'success'=>$ret,
                'message'=>$errmsg,
                'data'=>$duedate
            );
        echo json_encode($result);
        die();    
    }

	  
	  function sub_get_harga_supp($base){
			$kode_brg = $this->get_var('kode_brg');			
			$kode_supp = $this->get_var('kode_supp');
	//		$base->db->debug=true;
		  $sql = "SELECT a.kode_brg,b.harga,b.disc_persen FROM mst_barang a LEFT JOIN obatsupplier b ON (a.kode_brg = b.kode_brg) WHERE b.kode_supp = '".$kode_supp."' AND a.kode_brg IN (".$kode_brg.") ";
		  $rs = $base->dbQuery($sql);
			$data = array();
		  if(!$rs->EOF){
			  while(!$rs->EOF){
					$data[$rs->fields['kode_brg']]['kode_brg'] = $rs->fields['kode_brg'];
		  		$data[$rs->fields['kode_brg']]['harga'] = $rs->fields['harga'];
		  		$data[$rs->fields['kode_brg']]['disc_persen'] = $rs->fields['disc_persen'];

					$rs->moveNext();
		  	}
				$ret = true;
        $errmsg = '';
		  }else{
				$ret = false;
        $errmsg = 'Data Kosong';
			}
				$result = array(
				'success'=>$ret,
        'message'=>$errmsg,
        'datas'=>$data
			);

		  echo json_encode($data);
        die();


    }

    function sub_getIsikecil($base){
      $kode_satuan = $this->get_var('kode_satuan');
      $kode_brg = $this->get_var('kode_brg');

      // $data[] = $kode_satuan;
      // $data[] = $kode_brg;

      $isikecil = $base->dbGetone("SELECT isikecil FROM barang_satuan WHERE kode_brg = '".$kode_brg."' AND kode_satuan = '".$kode_satuan."' ");
      $data[] = $isikecil;
      die(json_encode($data));
    }

    function sub_get_duedate_supplier($base)
    {
      $kode = $this->get_var('kode', '');

      if ( !$kode ) die(-1);

      $duedate = $base->dbGetOne("SELECT (CASE WHEN duedate >= 0 THEN duedate ELSE -1 END) as duedate FROM mst_supplier WHERE kode_supp = '$kode'");

      die($duedate);
    }

    # myTask : outstanding PR >>> fungsi ini untuk replay PR yg sudah tersimpan mengkonversi dari satuan besar ke satuan kecil
    function sub_replay_data_pr($base)
    {
      $proses = $this->get_var('proses');

      $q = "SELECT b.kode_spbgk_d, b.kode_brg, b.keterangan_detail_pr::json
              , ((b.keterangan_detail_pr::json->>'pr')::numeric * MAX(c.isikecil)) as pr_kecil
              , ((b.keterangan_detail_pr::json->>'po')::numeric * MAX(c.isikecil)) as po_kecil
            FROM spb_gudang_kecil a
              JOIN spb_gudang_kecil_d b ON b.kode_spbgk = a.kode_spbgk
              LEFT JOIN barang_satuan c ON c.kode_brg = b.kode_brg
            WHERE date(a.tgl_spbgk) < date(now())
                and b.keterangan_detail_pr <> ''
                and lower(b.keterangan_detail_pr) like '%\"pr\"%'
            GROUP BY b.kode_spbgk_d, b.kode_brg,b.keterangan_detail_pr, c.isikecil
            HAVING (b.keterangan_detail_pr::json->>'pr')::numeric > 0 
              OR (b.keterangan_detail_pr::json->>'po')::numeric > 0
            ORDER BY b.kode_spbgk_d
            --LIMIT 1
            ";
      $r = $base->dbQuery($q);

      if ( $r->EOF ) die('Tidak ada data');

      $sqls = array();
      while(!$r->EOF)
      {
        $ket_pr = json_decode($r->fields['keterangan_detail_pr'], true);
        $ket_pr['po'] = $r->fields['po_kecil'];
        $ket_pr['pr'] = $r->fields['pr_kecil'];
        $ket_pr = json_encode($ket_pr);
        $sqls[] = "UPDATE spb_gudang_kecil_d SET keterangan_detail_pr = '{$ket_pr}' WHERE kode_spbgk_d = '".$r->fields['kode_spbgk_d']."'";
        $r->moveNext();
      }

      $base->db->beginTrans();

      foreach ($sqls as $k => $v)
      {
        $ok = $base->dbQuery($v);

        if ( !$ok )
          break;
      }

      if ( !$ok )
      {
        $errmsg = $base->db->errormsg();
        $base->db->rollbackTrans();
        die('Terdapat kesalahan proses : ' . $errmsg);
      }
      else
      {
        if ( $proses == 1 )
        {
          $base->db->commitTrans();
          die('Proses berhasil');
        }
        else
        {
          echo "<b>Preview Query : </b> <pre>";
          var_dump($sqls);
          die;
        }
      }
    }

    function sub_info_approval($base){
    	$tpl = $base->_get_tpl('info_approval.html');

	$this->tpl = $tpl;
    }

    function sub_get_data_pbf($base)
    {
      $coid = $this->get_var('coid');
      $bid = $this->S['userdata']->bid;

      $nama = $base->dbGetone("SELECT nama_supp FROM mst_supplier WHERE kode_supp = '".$coid."'");
      $tipe = $base->dbGetone("SELECT is_medis FROM mst_supplier WHERE kode_supp = '".$coid."'");
      $coaid = $base->dbGetone("SELECT coaid_ap FROM mst_supplier WHERE kode_supp = '".$coid."'");
      $coaname = $base->dbGetOne("SELECT coacode||' - '||coaname FROM gl_coa WHERE coaid =".$coaid);
      
      $data_pbf['nama'] = $nama;
      $data_pbf['tipe'] = $tipe == 't' ? 'Medis' : 'Logistik (Umum)';
      $data_pbf['coaname'] = $coaname;

      die(json_encode($data_pbf));
    }

    function sub_print_test($base)
    {
        require_once('classes/terajasper/terajasper56.inc.php');
      	$report = new TeraJasper();

        $params = ['kodeBarang' => 'OBT00001'];
        $params = [];
	       
        $report->print_pdf('master_teramedik',$params,true,false);
    }

		function sub_stop_item_pr($base) /*{{{*/
		{
			// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
			$kode_po_d = $this->get_var('kode_po_d', 0, 'int');
			$base->db->beginTrans();
			$success = false;

			$ok = $base->dbQuery("UPDATE spb_gudang_kecil_d SET is_approve = TRUE, stop_id = {$this->S['userdata']->pid}, stop_time = now() WHERE kode_po_d = $kode_po_d");

			if ($base->db->debug) {
				$base->db->rollbackTrans();
				die('DEBUG');
			}

			if ($ok) {
				$base->db->commitTrans();
				$success = true;
			} else {
				$base->db->rollbackTrans();
				$message = 'Data gagal disimpan';
			}

			header('Content-Type: application/json');
			echo json_encode(array(
				'success' => $success,
				'message' => $message ?: 'OK',
			));
			die();
		} /*}}}*/

    function _update_harga_jual_all($base, $kode_brg, $harga_baru){
    	$periode_id = $base->dbGetOne("SELECT periode_id FROM periode_tarif WHERE is_active IS TRUE ORDER BY periode_start DESC LIMIT 1");
	# handling kalo incase gak ada periode tarif yang aktif
	if(!$periode_id){
		return array('ok' => false, 'message' => 'Periode tarif belum di setting!');
	}
	$pid = $this->S['userdata']->pid;

	$brg = $base->dbQuery("SELECT skid,persenop FROM mst_barang WHERE kode_brg = '$kode_brg'");
	$skid = $brg->fields['skid'];
	$ppn_rj = $brg->fields['persenop'];

	$rs = $base->dbQuery("SELECT * FROM mst_harga_perusahaan WHERE periode_id = $periode_id AND kode_brg = '$kode_brg'");
	$ok = true;
	# kalo ada update, kalo gak ada gausah
	while(!$rs->EOF){
		$margin_persen = $base->dbGetOne("SELECT margin FROM mst_margin_obat_kelas a, range_harga b WHERE a.hcid={$rs->fields['hcid']} AND a.fgid={$rs->fields['fgid']} AND a.skid = $skid AND a.rhid=b.rhid AND a.periode_id = {$periode_id} AND $harga_baru BETWEEN b.batas_bawah AND b.batas_atas");
		$cek_ppn_op = $base->dbGetOne("SELECT data FROM configs WHERE confname = 'ppn_margin_rj'");

		$margin_rpp = $harga_baru * ($margin_persen)/100;
		$selling_new =  $harga_baru * ($margin_persen+100) / 100;
             	if($cek_ppn_op == 't'){
           		$selling_new = ($ppn_rj/100 * $selling_new) + $selling_new;
              	}

		# insert history perubahaan nya
		$ok = $base->dbQuery("INSERT INTO mst_harga_perusahaan_history SELECT *, $harga_baru, $pid, now(), $harga_baru, 0, 0 FROM mst_harga_perusahaan WHERE periode_id = $periode_id AND kode_brg = '$kode_brg'");

		# update harga ke harga baru
		if($ok){
			$ok = $base->dbQuery("UPDATE mst_harga_perusahaan SET modify_id = $pid, modify_time = now(), hna = $harga_baru, selling = $selling_new, margin_persen = $margin_persen, margin_rp = $margin_rpp 
				WHERE periode_id = $periode_id AND kode_brg = '$kode_brg' AND mhpid = ".$rs->fields['mhpid']);
		}
		$rs->moveNext();
	}
	if(!$ok) $message = 'GAGAL! Server internal error.';
	else $message = 'Update harga jual berhasil!';
	return array('ok' => $ok, 'message' => $message);
    }
}

?>
