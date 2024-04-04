<?php
/**
  * @author: luki@terakorp.com
  * @last modified: 2009-11-19 02:48:33 PM
**/  

loadClass('dateparse');
class farmasi_purchasing extends modules
{
  var $tpl = '';
  var $lock_table = 'LOCK table spb_gudang_kecil';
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
    #$base->db->debug = true;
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

    $tgl1 		= $this->get_var('tgl1');
    $tgl2		= $this->get_var('tgl2');
    $brg  		= $this->get_var('brg');
    $user       = $this->get_var('user');
    $pbf  		= $this->get_var('pbf');
    $pr         = $this->get_var('pr');
    $status     = $this->get_var('status','X');
    $arr_status = array("Processed","Not Processed");
    $options    = "<option></option>";
    $is_log     = $this->get_var('is_log');
    $hide_ex = $this->get_var('hide_ex');
   
    foreach ($arr_status as $k=>$v)
    {
      $sel = ("$k"=="$status") ? "selected" : "";
      $options .= "<option $sel value='$k'>$v</option>";
    }

    $tpl->Assign(array(
      'VFROM'      => $from,
      'VMOD'      => $vmod,
      'TITLE'     => ($is_log=='t')?$base->getLang("Purchase Request Logistik"):$base->getLang("Purchase Request Obat/Alkes"),  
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
      'User'      => $base->getLang('User'),
      'option'    => $options,
      'IS_LOG'    => $is_log,  
      'CHECKTRUE' => ($hide_ex=='t')?'checked':'',
      'CHECKOUT'  => ($outstanding=='t')? "checked":"",//cv 160415
      'SID'       => MYSID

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
	$date_now = date('Y-m-d');
	$addsql .= " AND (date('$date_now') - DATE(a.tgl_spbgk)) < 30";
    }

    //cv 160415
    if($outstanding=='t')
        $addJoinOuts = "INNER JOIN (
                         	SELECT c.nomorpr, a.kode_brg, a.jumlah_app, sum(COALESCE(b.banyak,0)) AS jumlah_po,(a.jumlah_app - sum(COALESCE(b.banyak,0))) AS jum_belum
                            FROM approval_proses_d a
                            LEFT JOIN spb_gudang_besar_d b ON a.nomorpr_d=b.nomorpr_d
                            INNER JOIN approval_proses c ON (a.apid=c.apid AND c.is_proccesed_all=TRUE)
                            GROUP BY c.nomorpr, a.kode_brg, a.jumlah_app, a.apidd_app_type
                            HAVING a.apidd_app_type='4a' AND a.jumlah_app > sum(COALESCE(b.banyak,0)) 
                         ) x ON x.nomorpr=a.kode_spbgk AND x.kode_brg=b.kode_brg";
        
    $sql = "SELECT a.kode_spbgk AS kode, a.kode_po, c.nama_brg AS item, TO_CHAR(a.tgl_spbgk,'dd-mm-YYYY') AS date, 
      			b.banyak || ' ' || b.kode_satuan AS qty,e.otoritas_d AS room,b.sub_total AS total,
      			d.nama_supp AS pbf, b.keterangan_detail_pr AS desc_detail, a.keterangan AS desc,
      			a.status as mystatus, a.petugas_peminta AS user, b.status_item
      		FROM spb_gudang_kecil a 
                 INNER JOIN spb_gudang_kecil_d b ON (a.kode_spbgk=b.kode_spbgk)
                 LEFT JOIN mst_otoritas_d e ON (a.kode_gk=e.kode_otoritas_d) 
                 LEFT JOIN mst_supplier d ON (b.kode_supp=d.kode_supp)
                 INNER JOIN mst_barang c ON (b.kode_brg=c.kode_brg)
                 INNER JOIN mst_golongan f ON (f.kode_golongan=c.kode_golbrg $addJoin)
		 {$addJoinOuts}
      		WHERE a.is_purchase='t' $addsql
      		ORDER BY a.status DESC, a.kode_spbgk DESC, DATE(tgl_spbgk) DESC, c.nama_brg";
  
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
    $no=1*$arr['row']*$base->kcfg['maxnum'];
    $det=0;
    $kode = '';
    while(!$rs->EOF)
    {
      if ($rs->fields['mystatus'] == 1) //final
      {
        $mystatus = "<a href='#'><img border='0' src='images/icon/approved.gif' title='Final' onClick=\"location.replace('?mod=".$vmod."&cmd=pesan_pr&act=actedit&is_log=".$is_log."&id=".$rs->fields['kode']."&kode_po=".$rs->fields['kode_po']."&from=".$from."&{SID}')\"/></a>";
        $mystatusText ='Final';
      }
      elseif($rs->fields['mystatus'] == 2) //draft
      {        
        $mystatus = "<a href='#'><img border='0' src='images/warn.gif' title='Draft' onClick=\"location.replace('?mod=".$vmod."&cmd=pesan_pr&act=actedit&is_log=".$is_log."&id=".$rs->fields['kode']."&kode_po=".$rs->fields['kode_po']."&from=".$from."&{SID}')\"/></a>";
        $mystatusText ='Draft';
      }
      else //processed ($rs->fields['mystatus'] == 0)
      {        
        $mystatus = "<a href='#'><img border='0' src='images/processed.gif' title='Processed' onClick=\"location.replace('?mod=".$vmod."&cmd=pesan_pr&act=actedit&is_log=".$is_log."&id=".$rs->fields['kode']."&kode_po=".$rs->fields['kode_po']."&from=".$from."&{SID}')\"/></a>";
        $mystatusText ='Processed';
      }
      

      $det++;
      
      //$tpl->assignDynamic('row',$rs->fields);
      
      if($rs->fields['kode']!=$kode)
      {
          $no++;
          $no_next++;
          $tpl->assignDynamic('row',array(
            'no'    => $no_next,
            'kode'  => $rs->fields['kode'],
            'room'  => $rs->fields['room'],
            'date'  => $rs->fields['date'],
            'desc'  => $rs->fields['desc'],
            'user'  => $rs->fields['user'],
            'status'=> ($this->get_var('xls')=='yes')?$mystatusText:$mystatus,
            //'HEADER'=> "style=background-color:fdf9fd;"
            'HEADER'=>""
          ));  
      }
      else
      {
          $tpl->assignDynamic('row',array(
            'no'    => "",
            'kode'  => "",
            'room'  => "",
            'date'  => "",
            'desc'  => "",
            'user'  =>  "",
            'status'=> "",
            'HEADER'=> ""
          ));  
      }
      
      if($rs->fields['status_item']=='1')
      {
        $tpl->assignDynamic('row',array(
            'item'     => "<font color='red'>".$rs->fields['item']."</font>",
            'qty'      => "<font color='red'>".$rs->fields['qty']."</font>",
            'pbf'      => "<font color='red'>".$rs->fields['pbf']."</font>",
            'total'    => "<font color='red'>".$this->format_money($base,$rs->fields['total'])."</font>",
            'DESC_DET' => $rs->fields['desc_detail']
        ));
      }
      else
      {
        $tpl->assignDynamic('row',array(
            'item'     => $rs->fields['item'],
            'qty'      => $rs->fields['qty'],
            'pbf'      => $rs->fields['pbf'],
            'total'    => $this->format_money($base,$rs->fields['total']),
            'DESC_DET' => $rs->fields['desc_detail']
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
      //$base->db->debug=true;
      $is_log     = $this->get_var('is_log');
      $from       = $this->get_var('from');
	  $act        = $this->get_var('act');
      $kode_spbgk = $this->get_var('id');  	
      $kode_po    = $this->get_var('kode_po');
      
	  if($from=='depo')
      {
        $vmod = 'depo_purchasing';
      }
  		  
	  else
      {
        $vmod = 'farmasi_purchasing';
      }
      $url = '?mod=depo_purchasing&cmd=pesan_pr&act=act_pesan&is_log=&mode=amprah&from='.$from.'&kode_gk=';	  
      
      $_gudang_person = $base->dbgetOne("SELECT gudang FROM web_users WHERE pid = ".$_SESSION['userdata']->pid);
	  $_gudang_person_arr = ($_gudang_person != '') ? unserialize($_gudang_person) : array();
	  
      $_gudang_person_in = implode(',', $_gudang_person_arr);
      
      if($_SESSION['userdata']->is_admin == 't') // admin
          $_addsql = "";
      else
          $_addsql = ($_gudang_person_in != '') ? " AND a.kode_otoritas_d IN (".$_gudang_person_in.") " : " AND 1=2"; 
      
      $_addsql .= ($is_log=='t')?" AND kode_otoritas_d=2":" AND kode_otoritas_d=1";
   	    
      $sql_ruang = "SELECT otoritas_d AS nama_ruang, kode_otoritas_d AS kode_ruang FROM mst_otoritas_d a WHERE kode_otoritas=1 {$_addsql} ORDER BY otoritas_d";
      $rs_ruang  = $base->dbQuery($sql_ruang);
	   
      $tpl->assign(array(
            'LIST'          => $base->getLang('New Purchase Request'),
            'Tanggal'       => $base->getLang('Tanggal'),
            'VTGL'          => date('d-m-Y'),
            'Ruang Peminta' => $base->getLang('Ruang Peminta'),
            //'VRUANG'        => $rs_ruang->getMenu2('kode_gk',$this->get_var('kode_gk',''),true,false,0,'class="textbox" id="kode_gk" onchange="window.location.replace(\''.$url.'\'+this.value)"'),
            'VRUANG'        => $rs_ruang->getMenu2('kode_gk',$this->get_var('kode_gk',''),true,false,0,'class="textbox" id="kode_gk"'),
            'Keterangan'    => $base->getLang('Keterangan'),
            'VKET'          => "",
            'Kode Item'     => $base->getLang('Kode Item'),
            'Nama Item'     => $base->getLang('Nama Item'),
            'Nama Supplier' => $base->getLang('Nama Supplier'),
            'Satuan'        => $base->getLang('Satuan'),
            'Jumlah'        => $base->getLang('Jumlah'),
            'Action'        => $base->getLang('Action'),
            'Tambah Item'   => $base->getLang('Tambah Item'),
            'Back'          => $base->getLang('Back'),
            'Pesan Item'    => $base->getLang('Pesan Item'),
            'Cancel PR'     => $base->getLang('Cancel Purchase Request'),
            'VMOD'          => $vmod,
			'VFROM'         => $from,
            'IS_LOG'        => $is_log,
            'HIDE'          => "style='display: none;'",
            'HIDE1'         => "style='display: none;'",
            'HIDE2'         => "",
            'DISABLE'       => "",
            'VCMD'          => ($act=='act_pesan')?"act_pesan_pr":"actedit_pr",
            'VKODE_SPBGK'   => $kode_spbgk,
            'VKODE_PO'      => $kode_po,
            'VJUM_PR'       => '0',
		'DISPKET'       => "none",//cv 160415
      ));
      
      if($act=='actedit')
      {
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
          $sql = "SELECT a.kode_po_d, a.kode_spbgk,a.kode_brg, b.nama_brg, a.status_item, a.kode_satuan, 
                         a.harga_dasar, a.banyak, a.sub_total, a.kode_supp, d.nama_supp, 
                         c.status, c.kode_gk, c.keterangan, c.tgl_spbgk
                         ,COALESCE(ss.volume_sisa,0) as sisa_stok 
                  FROM spb_gudang_kecil_d a 
                          INNER JOIN mst_barang b ON b.kode_brg = a.kode_brg  
			  INNER JOIN spb_gudang_kecil c ON c.kode_spbgk=a.kode_spbgk
                          LEFT JOIN (SELECT gt.kode_brg, gt.kode_gk,
                          		SUM(CASE WHEN date(gt.reff_date) <= date(now()) THEN 0 ELSE (gt.vol*bs.isikecil) END) AS volume_sisa
                                    FROM gl_transdetail gt 
                                    INNER JOIN barang_satuan bs ON (bs.kode_brg=gt.kode_brg AND bs.kode_satuan=gt.kode_satuan)
                                    WHERE gt.kode_brg IS NOT NULL AND gt.kode_gk IS NOT NULL AND gt.vol IS NOT NULL 
                                    AND gt.reff_date IS NOT NULL AND gt.kode_satuan IS NOT NULL
                                    AND gt.gttid IS NOT NULL
                                    GROUP BY gt.kode_brg,gt.kode_gk
                          ) ss ON ss.kode_brg = b.kode_brg AND ss.kode_gk = c.kode_gk
                          LEFT JOIN mst_supplier d ON d.kode_supp = a.kode_supp
                  WHERE a.kode_spbgk ='".$kode_spbgk."'
                  ORDER BY b.nama_brg";
          
          $rs = $base->dbQuery($sql);
          $rs_ruang->moveFirst();
          if($rs->recordCount()<1)
              $tpl->assign('row',"<tr><td colspan='7'>".$base->getLang('Data tidak ditemukan')."</td></tr>");
          
          if(($rs->fields['status']=='2') OR ($rs->fields['status']=='1'))
          {
              $tpl->assign(array(
                    'LIST'       => $base->getLang('Edit Purchase Request')." [".$rs->fields['kode_spbgk']."]",
                    'HIDE'       => "",
                    'HIDE1'      => "",
                    'HIDE2'      => "",
                    'DISABLE'    => "",
                    'VRUANG'     => $rs_ruang->getMenu2('kode_gk',$rs->fields['kode_gk'],true,false,0,'class="textbox" id="kode_gk"'),
                    'VKET'       => $rs->fields['keterangan'],
                    'VTGL'       => date('d-m-Y',strtotime($rs->fields['tgl_spbgk'])),
                    'Pesan Item' => $base->getLang('Update Item'),
                    'VJUM_PR'    => $rs->recordCount(),
			'DISPKET'    => "none",//cv 160415
              ));
          }
          else
          {
              $tpl->assign(array(
                    'LIST'       => $base->getLang('Edit Purchase Request'),
                    'HIDE'       => "style='display:none;'",
                    'HIDE1'      => "",
                    'HIDE2'      => "style='display:none;'",
                    'DISABLE'    => "disabled='disabled'",
                    'VRUANG'     => $rs_ruang->getMenu2('kode_gk',$rs->fields['kode_gk'],false,false,0,'class="textbox" id="kode_gk" {DISABLE}'),
                    'VKET'       => $rs->fields['keterangan'],
                    'VTGL'       => date('d-m-Y',strtotime($rs->fields['tgl_spbgk'])),
			'DISPKET'    => "",//cv 160415
              ));
          }
                  
          while(!$rs->EOF)
          {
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
		    'sisa_stok'   => $rs->fields['sisa_stok'],//add cv      
              ));
              $tpl->parseConcatDynamic('row');
              $rs->movenext();
          }
      }
      else
      {
          $tpl->assign(array('row'=>'','HIDE1' =>"style='display:none;'"));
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

   
   function sub_popup_select_item_pr($base) /*{{{*/
   {
     //$base->db->debug = true;
       $tpl = $base->_get_tpl('select_mst_barang_pr.html');
       $tpl->defineDynamicBlock('row');
       //$base->db->debug =true;
       $keyw   = $this->get_var('keyw');
       $is_log = $this->get_var('is_log','f');
	   $type_pr = $this->get_var('type_pr',1);
       $kel_brg = $this->get_var('kel_brg');
       $kode = $this->get_var('kode');
	$kode_gk = $this->get_var('kode_gk');//add cv
       //bila tidak ada keyw maka jangan diquery
       if (($keyw == '') AND ($type_pr!='2')) $myaddsql = ' AND 1=2';
       
       
      // $base->db->debug =true;
       $sql_kel = "SELECT kel_brg, kel_brg FROM mst_kel_brg ORDER BY kel_brg";
       $rs_kel  = $base->dbQuery($sql_kel);
       
       $tpl->assign(array(
             'TITLE'        => $base->getLang('Select Item'),
             'VCB_KEL'      => $rs_kel->getMenu2('kel_brg',$this->get_var('kel_brg',''),true,false,0,'class="textbox" id="kel_brg"'),
             'Nama Item'    => $base->getLang('Nama Item'),
             'IS_LOG'       => $is_log,
             'VKEYW'        => $keyw,
             'KODE'         => $kode,
             'Search'       => $base->getLang('Search'),      
             'Satuan'       => $base->getLang('Satuan'),
             'Action'       => $base->getLang('Action'),
             'Pilih'        => $base->getLang('Pilih'),
             'Tutup'        => $base->getLang('Tutup'),
             'Amprah'		=> $base->getLang('Amprah'),
			 'Minstock'		=> $base->getLang('Min Stock'),
			 'Maxstock'		=> $base->getLang('Max Stock'),
             'Pemakaian'	=> $base->getLang('Stock Akhir'),
             'SEL1'         => ($type_pr=='1')?'selected="selected"':'',
             'SEL2'         => ($type_pr=='2')?'selected="selected"':'',
		'KODE_GK'      => $kode_gk, //add cv
       ));
       
       if($is_log=='t')
           $addJOIN = "f.is_log='t'";
       else
           $addJOIN = "(f.is_log='f' OR f.is_log IS NULL)";
       
       $addSQL = "";
       if($kel_brg!='')
          $addSQL =" AND a.kel_brg='$kel_brg'";
          
       if($type_pr=='2')
          $addSQL .= " AND g.stok_max<>0 AND (CASE WHEN gg.stok_pakai ISNULL THEN 0 ELSE gg.stok_pakai END <= CASE WHEN g.stok_min ISNULL THEN 0 ELSE g.stok_min END) ";
          
      
      if($type_pr=='1')
      {
        //B: cv, show sisa stok
        $fSisa_stok = ",COALESCE(ss.volume_sisa,0) as sisa_stok";
	if($kode_gk!='')
            $addSqlStok = " AND gt.kode_gk=".$kode_gk;
        $joinSisa_stok = "LEFT JOIN (SELECT gt.kode_brg ,
                          				SUM(CASE WHEN date(gt.reff_date) <= date(now()) THEN 0 ELSE (gt.vol*bs.isikecil) END) AS volume_sisa
                                    FROM gl_transdetail gt 
                                    INNER JOIN barang_satuan bs ON (bs.kode_brg=gt.kode_brg AND bs.kode_satuan=gt.kode_satuan)
                                    WHERE gt.kode_brg IS NOT NULL AND gt.kode_gk IS NOT NULL AND gt.vol IS NOT NULL 
                                    AND gt.reff_date IS NOT NULL AND gt.kode_satuan IS NOT NULL
                                    AND gt.gttid IS NOT NULL  ".$addSqlStok."
                                    GROUP BY gt.kode_brg
                          ) ss ON ss.kode_brg = a.kode_brg";
        //E: cv
        if($kode){
            $join   = "LEFT JOIN spb_gudang_kecil_d h ON (a.kode_brg=h.kode_brg)";
            $where  = "AND upper(h.kode_spbgk||h.kode_po) like  upper('%".$kode."%')";
            $myaddsql   = "AND 1=1";
                $sql = "SELECT a.kode_brg, a.nama_brg, get_satuan(a.kode_brg) AS allsatuan, a.kode_satuan, a.harga_beli AS harga 
			".$fSisa_stok."
                         FROM mst_barang a
			 ".$joinSisa_stok."
                         INNER JOIN mst_golongan f ON (f.kode_golongan=a.kode_golbrg AND {$addJOIN})
                         {$join}
                         WHERE a.is_aktif = true
                            {$where}
            		     ORDER BY a.nama_brg";
        }else{
            
                $sql = "SELECT a.kode_brg, a.nama_brg, get_satuan(a.kode_brg) AS allsatuan, a.kode_satuan, a.harga_beli AS harga 
			".$fSisa_stok."
                         FROM mst_barang a
			 ".$joinSisa_stok."
                         INNER JOIN mst_golongan f ON (f.kode_golongan=a.kode_golbrg AND {$addJOIN})
                         
                         WHERE a.is_aktif = true AND
                            (UPPER(a.kode_brg||a.nama_brg) LIKE '%".strtoupper($keyw)."%')
                            $myaddsql
            		     ORDER BY a.nama_brg";
            
        }
                 
      }     
      else
      {

         $sql = "SELECT a.kode_brg,a.nama_brg, get_satuan(a.kode_brg) AS allsatuan, a.kode_satuan, a.harga_beli AS harga,
		 		        (CASE WHEN g.stok_min ISNULL THEN 0 ELSE g.stok_min END) AS stok_min,g.stok_max,
                        (CASE WHEN gg.stok_pakai ISNULL THEN 0 ELSE gg.stok_pakai END) AS stok_pakai
			,COALESCE(gg.volume_sisa,0) as sisa_stok
                 FROM mst_barang a
				 LEFT JOIN (SELECT aa.kode_brg,
							SUM(aa.vol*bb.isikecil) AS stok_pakai
							,SUM(CASE WHEN date(aa.reff_date) <= date(now()) THEN 0 ELSE (aa.vol*bb.isikecil) END) AS volume_sisa
						    FROM (SELECT aa.kode_brg FROM mst_barang aa WHERE UPPER(aa.kode_brg||aa.nama_brg) LIKE '%".strtoupper($keyw)."%') ab
                            JOIN gl_transdetail aa ON (ab.kode_brg=aa.kode_brg)
				            INNER JOIN barang_satuan bb ON (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan)
						    WHERE aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL 
        							AND aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL
        							AND aa.gttid IS NOT NULL and aa.kode_gk=1 AND aa.gttid<>6
							GROUP BY aa.kode_brg) gg ON(gg.kode_brg=a.kode_brg)	
					INNER JOIN mst_golongan f ON (f.kode_golongan=a.kode_golbrg AND {$addJOIN})
					LEFT JOIN mst_setup_minimal g ON (g.kode_brg=a.kode_brg AND g.kode_gk=1)
               WHERE a.is_aktif = true {$addSQL} AND 
               --(UPPER(a.kode_brg) LIKE UPPER('%".trim($keyw)."%') OR UPPER(a.nama_brg) LIKE UPPER('%".trim($keyw)."%'))
               (UPPER(a.kode_brg||a.nama_brg) LIKE '%".strtoupper($keyw)."%')
               $myaddsql
               ORDER BY a.nama_brg";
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


if(!$kode){
    if ($keyw == '')
    {
      $sql = "SELECT 1 WHERE 1=2";
    }
    else
    {
//      echo "<pre>$sql</pre>";exit;
    }

}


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
    while (!$rs->EOF)
    {
        $kode_satuan = "<select name='kode_satuan1' id='kode_satuan1' class='textbox'>";
        $all_satuan = explode(' ',trim($rs->fields['allsatuan']));
      
        foreach($all_satuan as $key=>$value)
        {
            if(trim($value)==trim($rs->fields['kode_satuan']))
                $kode_satuan .="<option value='".$value."' selected='selected'>".$value."</option>";
            else
                $kode_satuan .="<option value='".$value."'>".$value."</option>";
        }
        $kode_satuan .= "</select>";
        
        $tpl->assignDynamic('row',array(
              'VID'       => $id++,
              'VNO'       => ++$no,
              'VITEM'     => $rs->fields['nama_brg'],
              'VSAT'      => $kode_satuan,
              'VKODE_SAT' => $rs->fields['kode_satuan'],
              'VKODE_BRG' => $rs->fields['kode_brg'],
              'VHARGA'    => $rs->fields['harga'],
			  'VMIN'=> ($rs->fields['stok_min']=='')?'0'.' ('.$rs->fields['kode_satuan'].')':$rs->fields['stok_min'].' ('.$rs->fields['kode_satuan'].')',
			  'VMAX'=> ($rs->fields['stok_max']=='')?'0'.' ('.$rs->fields['kode_satuan'].')':$rs->fields['stok_max'].' ('.$rs->fields['kode_satuan'].')',
              'VAMPRAH'	  => ($rs->fields['jum_amprah']=='')?'0'.' ('.$rs->fields['kode_satuan'].')':$rs->fields['jum_amprah'].' ('.$rs->fields['kode_satuan'].')',
              'VSTOK_PAKAI' => ($rs->fields['stok_pakai']=='')?'0'.' ('.$rs->fields['kode_satuan'].')':$rs->fields['stok_pakai'].' ('.$rs->fields['kode_satuan'].')',
		'VSISA_STOK'  => ($rs->fields['sisa_stok']=='')?'0' :$rs->fields['sisa_stok'],//add cv
              'VORDER'      => ($type_pr=='2')?$rs->fields['stok_max'] - $rs->fields['stok_pakai']:'',
        ));
      
        $tpl->parseConcatDynamic('row');
        $rs->movenext();
    }
       
       $this->tpl = $tpl; 
   }/*}}}*/
   
    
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
  #if($_SESSION['userdata']->pid=='1') $base->db->debug = true;
      $kode_brg      = $this->get_var('kode_brg');
      $status_item   = $this->get_var('status_item');
      $kode_satuan   = $this->get_var('kode_satuan');
      $kode_supp     = $this->get_var('kode_supp');
      $jumlah        = $this->get_var('jumlah');
      $harga         = $this->get_var('harga');
      $subtotal      = $this->get_var('subtotal');
      $status_pr     = $this->get_var('status');
      $is_log        = $this->get_var('is_log');
      $from          = $this->get_var('from');
      $mod           = $this->get_var('mod');
      $param_kode_pr = ($is_log=='t')?'PR LOGISTIC':'PR PHARMACY'; 
      $record        = array();
        
      if(is_array($this->get_var('kode_brg')))
      {     
          $record['kode_spbgk']      = $base->dbGetOne("select get_next_kode_pr('$param_kode_pr')");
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
    
          if($is_log)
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
          $base->db->query($this->lock_table);
          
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
          
            $sql = "INSERT INTO spb_gudang_kecil_d 
                          (kode_spbgk_d, kode_po, kode_spbgk, kode_brg, kode_satuan, kode_supp,
                           banyak, harga_dasar, sub_total, status_item, 
                           kode_gk_ruangan, is_approve)
                    VALUES('".$kode_spbgk_d."',".$kode_po.",'".$kode_spbgk."','".$kode_brg[$id]."','".$kode_satuan[$id]."',
                           '".$kode_supp[$id]."',".$jumlah[$id].",".$harga[$id].",".$subtotal[$id].",".$status.",
                           ".$kode_gk_ruangan.",'f')";
            $ok  = $base->dbquery($sql);	
          }
        
          if ($ok)
          {
            $base->db->commitTrans();
            //$base->db->rollbackTrans();
            echo "<script language='javascript'>
                      window.alert('Pembuatan Purchase Request Berhasil')
                 </script>";
            
                echo"<script>
                      if(confirm('Print PR ?'))
                          window.open('print.php?mod=print_po_rev&cmd=print_pr&kode_spbgk=".$record['kode_spbgk']."','print_pr','scrollbars=1');
                      location.replace('?mod=".$mod."&cmd=list_pr&is_log=".$is_log."&from=".$from."&".MYSID."');      
                  </script>";          
          }
          else
          {
            $this->page_msg = str_replace("\n","",addslashes("Error: ".$base->db->errorMsg()." $sql"));
            $base->db->rollbackTrans();
            echo "<script language='javascript'>
                      window.alert('Pembuatan Purchase Request GAGAL !');
                      location.replace('?mod=".$mod."&cmd=pesan_pr&act=act_pesan&is_log=".$is_log."&from=".$from."');         
                  </script>";
          }
        
      }
      else
      {
          echo "<script language='javascript'>
                      window.alert('Data PR belum diisi...!');  
                      location.replace('?mod=farmasi_purchasing&cmd=pesanPO&act=act_pesanPO&is_log=$is_log');
                </script>";
          return $this->sub_pesanPO($base);
      }
    
  }/*}}}*/
   
   function sub_act_pesan($base)/*{{{*/
   {
    //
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

  function sub_acteditPO($base)/*{{{*/
  {
    #$base->db->debug=1;
	$u = new User($base,'auth');
	$u->Q['cmd'] = 'list_po';
	$u->Q['mod'] = 'farmasi_purchasing';
	$u->sub_auth($base);
	
    $pid          = $_SESSION['userdata']->pid;
    $po_id        = $this->get_var('po_id');
    $kode_spbgb   = $this->get_var('kode_spbgb');
    $kode_spbgb_d = $this->get_var('kode_spbgb_d');
    $kode_brg     = $this->get_var('kode_brg');
    $jumlah       = $this->get_var('jumlah');
    $harga_satuan = $this->get_var('harga_rp');
    $harga_satuan_curr = $this->get_var('harga_curr');
    $tgl2         = ($this->get_var('tgl2')=='')?'null':"'".$this->get_var('tgl2')."'";
    $subtot_rp    = $this->get_var('subtotal_rp');
    $ppn_rp       = $this->get_var('ppn_rp',0);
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
    
    $base->db->beginTrans();
    
    //$ada_po = $base->dbGetOne("SELECT po_id FROM spb_gudang_besar_backup WHERE po_id={$po_id}");	

    $ok = true;
       	
    $revno_old = $base->dbGetOne("SELECT revno FROM spb_gudang_besar WHERE po_id={$po_id}");
    //$kode_po   = $base->dbGetOne("SELECT SUBSTRING(kode_spbgb,1,19) FROM spb_gudang_besar WHERE po_id={$po_id}"); //jika fungsi get_next_spbgb() diubah, yang ini jgn lupa diubah jg
    $revno     = $revno_old+1;
    
    //$kode_po = $kode_po.'-REV'.$revno;
    $kode_revisi = '-REV'.$revno;
    if($ok)
        $ok = $base->dbQuery("INSERT INTO spb_gudang_besar_backup SELECT * FROM spb_gudang_besar WHERE po_id=$po_id");
    
    if($ok)
        $ok = $base->dbQuery("INSERT INTO spb_gudang_besar_d_backup SELECT * FROM spb_gudang_besar_d WHERE po_id=$po_id");
    
    if($ok)
        $ok = $base->dbQuery("UPDATE spb_gudang_besar_backup SET modify_time=now(), create_time=now(), petugas_peminta='{$petugas}', create_id=$pid, modify_id=$pid, note_revisi='{$note_revisi}' WHERE po_id=$po_id AND revno=$revno_old");
    
    if($ok)
        $ok = $base->dbQuery("UPDATE spb_gudang_besar SET project_code='{$kode_revisi}', keterangan='{$keterangan}', term='{$term}', tgl_spbgb=now(), request_ddate=$tgl2, revno=$revno, totalall={$total}, ppn={$ppn_rp}, modify_id={$pid}, modify_time=now(), note_revisi='{$note_revisi}', diskon_final={$diskon_final} WHERE po_id={$po_id}");
    
    foreach($kode_brg as $id=>$value)
    {
        if (!$ok) break;
        $cek_telah_terima = $base->dbGetOne("SELECT SUM(vol) FROM gl_transdetail WHERE gttid=5 AND kode_brg='".$kode_brg[$id]."' AND other_reff_code='".$kode_spbgb."' AND gttid_sub_type<>'bonus'");
       
        if($cek_telah_terima>$jumlah[$id])
        {
            $base->db->rollbackTrans();
            die("<script language='javascript'>
                    window.alert('Item ".$kode_brg[$id]." telah diterima sebanyak ".$cek_telah_terima.". \\t \\n Jumlah edit item PO tidak boleh kurang dari item yang telah diterima');
                    location.replace('?mod=farmasi_purchasing&cmd=pesanPO&act=acteditPO&po_id={$po_id}&spbgb={$kode_spbgb}&is_log=$is_log&is_lab=$is_lab');         
                </script>");
        }
        
	    $disc         = ($discount[$id]=='')?0:$discount[$id];
        $diskon_rp    = ($diskonrp[$id]=='')?0:$diskonrp[$id];

        $sql = "UPDATE spb_gudang_besar_d SET banyak=".$jumlah[$id].", harga_satuan=".$harga_satuan[$id].",harga_satuan_curr=".$harga_satuan_curr[$id].",discount=".$disc.",discount_rp=".$diskon_rp.", subtot=".$subtot_rp[$id].", ppnrp={$ppn_rp}, ppn={$ppn}, revno={$revno}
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
                location.replace('?mod=farmasi_purchasing&cmd=list_po&is_log=$is_log');         
            </script>";          
    }
    else
    {
      $this->page_msg = str_replace("\n","",addslashes("Error: ".$base->db->errorMsg()." $sql"));
      $base->db->rollbackTrans();
      echo "<script language='javascript'>
                window.alert('Update data PO Gagal ...!!!');
                location.replace('?mod=farmasi_purchasing&cmd=pesanPO&act=act_pesanPO&po_id={$po_id}&spbgb={$kode_spbgb}&is_log=$is_log');         
            </script>";
    }

  }/*}}}*/
  
  function sub_actedit_pr($base)/*{{{*/
  {
    //$base->db->debug=1;
	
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
    $subtotal        = $this->get_var('subtotal');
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
                    location.replace('?mod=$mod&cmd=list_pr&is_log=$is_log&from=$from');         
                  </script>");
        }
        
        $sql = "UPDATE spb_gudang_kecil 
                       SET tgl_spbgk='".$tgl_spbgk."', 
                           keterangan='".$keterangan."', 
                           total=".$total.", 
                           status='".$status_pr."',
                           kode_gk=".$kode_gk.",
                           petugas_peminta='".$petugas_peminta."',
                           modify_time=now(),
                           modify_id=".$modify_id."
                WHERE kode_spbgk='".$kode_spbgk."'";
        
        $ok  = $base->dbQuery($sql);
        
        if($ok) 
        {
            $ok = $base->dbQuery("DELETE FROM spb_gudang_kecil_d WHERE kode_spbgk='{$kode_spbgk}' AND kode_po_d NOT IN({$kode_detail})");
        }
        
        $zz =intval($base->dbGetOne("SELECT MAX(substring(kode_spbgk_d,22,4)) FROM spb_gudang_kecil_d WHERE kode_spbgk='$kode_spbgk'"));
	//$zz = $jum_pr;
        foreach($kode_brg as $id=>$value)
        {
          if (!$ok) break;
          
          $kode_gk_ruangan = $this->get_var('kode_gk');
    	  $status     	   = ($status_item[$id]=="urgent")? 1:2;
              
          if($kode_po_d[$id]=='-1')
          {
              $kode_spbgk_d	   = $this->_get_next_po_ruang_detail($kode_spbgk,++$zz);
              
              $sql = "INSERT INTO spb_gudang_kecil_d 
                            (kode_spbgk_d, kode_po, kode_spbgk, kode_brg, kode_satuan, kode_supp,
                             banyak, harga_dasar, sub_total, status_item, 
                             kode_gk_ruangan, is_approve)
                      VALUES('".$kode_spbgk_d."',".$kode_po.",'".$kode_spbgk."','".$kode_brg[$id]."','".$kode_satuan[$id]."',
                             '".$kode_supp[$id]."',".$jumlah[$id].",".$harga[$id].",".$subtotal[$id].",".$status.",
                             ".$kode_gk_ruangan.",'f')";
          }
          else
          {
              $sql = "UPDATE spb_gudang_kecil_d 
                             SET kode_brg='".$kode_brg[$id]."',
                                 kode_satuan='".$kode_satuan[$id]."',
                                 kode_supp='".$kode_supp[$id]."',
                                 banyak=".$jumlah[$id].",
                                 harga_dasar=".$harga[$id].",
                                 sub_total=".$subtotal[$id].",
                                 status_item=".$status.",
                                 kode_gk_ruangan=".$kode_gk_ruangan."
                      WHERE kode_spbgk='$kode_spbgk' AND kode_po_d=".$kode_po_d[$id];
          }
    	  $ok  = $base->dbquery($sql);	
        }
    
        if ($ok)
        {
          $base->db->commitTrans();
          //$base->db->rollbackTrans();
          echo "<script language='javascript'>
                    window.alert('Data PR telah disimpan !');
                    location.replace('?mod=$mod&cmd=list_pr&is_log=$is_log&from=$from');         
                </script>";          
        }
        else
        {
          $base->db->rollbackTrans();
          echo "<script language='javascript'>
                    window.alert('Update data PR Gagal ...!');
                    location.replace('?mod=$mod&cmd=pesan_pr&act=actedit&is_log=$is_log&id=$kode_spbgk&kode_po=$kode_po&from=$from');         
                </script>";
        }
    }
    else
    {
        echo "<script language='javascript'>
                  window.alert('List kosong. Update data PR Gagal ...!');
                  //location.replace('?mod=farmasi_purchasing&cmd=list_pr&act=act_pesanPO&po_id={$po_id}&spbgb={$kode_spbgb}&is_log=$is_log');         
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
    $kode_spbgk = $this->get_var('kode_spbgk');
    $is_log     = $this->get_var('is_log');
    $from       = $this->get_var('from');
		
	if($from=='depo')
		$vmod = 'depo_purchasing';
	else
		$vmod = 'farmasi_purchasing';
        
    if($kode_spbgk != '')
    {
        $base->db->beginTrans();
        $base->dbQuery($this->sql_lock);
        
        $status_pr = $base->dbGetOne("SELECT nomorpr FROM approval_proses WHERE nomorpr='".$kode_spbgk."'");
        
        if($status_pr!='')
        {
            $base->db->rollbackTrans();
            die("<script language='javascript'>
                    window.alert('Cancel PR ditolak, PR telah diproses pada level Approval !');
                    location.replace('?mod=$vmod&cmd=list_pr&is_log=$is_log&from=$from');         
                  </script>");
        }
        
        $ok  = $base->dbquery("DELETE FROM spb_gudang_kecil WHERE kode_spbgk='{$kode_spbgk}'");
        
        if($ok)
            $ok  = $base->dbquery("DELETE FROM spb_gudang_kecil_d WHERE kode_spbgk='{$kode_spbgk}'");
            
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
        }        
    }
    else
    {
        echo "<script language='javascript'>
                    window.alert('Data Purchase Request gagal dihapus.');
                    location.replace('?mod=".$vmod."&cmd=edit_list&act=actedit&id=".$kode_spbgk."&from=".$from."&is_log=".$is_log."&".MYSID."');         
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
  	$tpl = $base->_get_tpl('farmasi_purchasing_list_po.html');
    #$base->db->debug =true;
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
    $wh         = $this->get_var('wh');  //link from warehouse
    
    $cb_principal = $base->dbQuery("(SELECT 'ALL' AS nama_pabrik, '' AS kode_pabrik) UNION ALL(SELECT nama_pabrik, kode_pabrik FROM mst_pabrik ORDER BY nama_pabrik)");

    foreach ($arr_status as $k=>$v)
    {
      $sel = ("$k"=="$status") ? "selected" : "";
      $options .= "<option $sel value='$k'>$v</option>";
    }

	if($is_log=='t')
        $title = $base->getLang('Purchase Order Logistik');
    elseif($is_lab=='t')
        $title = $base->getLang('Purchase Order Laboratory');
    else
        $title = $base->getLang('Purchase Order Obat/Alkes');
		
    $tpl->Assign(array(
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
      'SID'       => MYSID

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
    
    if($principal!='')
        $addsql .= " AND c.kode_pabrik='{$principal}'"; 
    
    if($is_log=='t')
        $addJOIN = "f.is_log='t'";
    else
        $addJOIN = "(f.is_log='f' OR f.is_log IS NULL)";
            
    $sql = "SELECT a.po_id, c.nama_brg as item,
                   TO_CHAR(a.tgl_spbgb,'dd-mm-YYYY') AS date, TO_CHAR(a.request_ddate,'dd-mm-YYYY') AS tgl_kirim, b.banyak ||' '|| b.kode_satuan as qty,
                   e.otoritas_d AS room, b.subtot as total, d.nama_supp AS pbf, a.keterangan as desc,
                   a.petugas_peminta as user, a.kode_spbgb AS kode, a.project_code AS kode_rev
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
   
    //$no=1*$arr['row']*20;
    $no=$this->get_var('no',0);
    $det=0;
    $kode ='';
    $real_no = $no;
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
      
      $mystatus = "<input type='button' value=' ... ' onclick=\"location.replace('?mod=farmasi_purchasing&cmd=pesanPO&act=acteditPO&po_id=".$rs->fields['po_id']."&spbgb=".$rs->fields['kode']."&is_log=".$is_log."&is_lab=".$is_lab."&{SID}')\" />";
      
      $det++;
      
      
      //$tpl->assignDynamic('row',$rs->fields);
      
      if($rs->fields['kode']!=$kode)
      {
          $no++;
          $tpl->assignDynamic('row',array(
            'no'     => $no,
            'kode'      => $rs->fields['kode'].$rs->fields['kode_rev'],
            'tgl_kirim' => $rs->fields['tgl_kirim'],
            'date'      => $rs->fields['date'],
            'pbf'       => $rs->fields['pbf'],
            'desc'      => $rs->fields['desc'],
            'user'      => $rs->fields['user'],
            'status'    => ($this->get_var('xls')=='yes')?'':$mystatus,
            'print'     => '<input type="button" name="btnPrint" value="Print" onclick="window.open(\'print.php?mod=print_po_rev&cmd=print_po&kode_spbgb='.$rs->fields['kode'].'&revno={VREVNO}&is_log='.$is_log.'\',\'Window1\',\'menubar=no,scrollbars=yes,,toolbar=no\');"/>',
            //'HEADER'=> "style=background-color:fdf9fd;"
            'HEADER'=>""
          ));  
      }
      else
      {
          $tpl->assignDynamic('row',array(
            'no'     => "",
            'kode'      => "",
            'tgl_kirim' => "",
            'date'      => "",
            'pbf'       => "",
            'desc'      => "",
            'user'      => "",
            'status'    => "",
            'print'     => "",
            //'HEADER'=> "style=background-color:fdf9fd;"
            'HEADER'=>""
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
   // if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
    $tpl = $base->_get_tpl('farmasi_purchasing_po_add_new.html');
	$tpl->defineDynamicBlock('row');
    //$base->db->debug = true;
	$po_id      = $this->get_var('po_id');
    $kode_spbgb = $this->get_var('spbgb');
    $currRate   = $this->get_var('currRate','1');
    $act        = $this->get_var('act');      
    $errmsg     = $this->page_msg;
    $is_log     = $this->get_var('is_log');
    $is_lab     = $this->get_var('is_lab');
    //list combobox currency   
    $sql_curr = "SELECT fmtcode, gcid FROM gl_currency ORDER BY gcid";
    $rs_curr  = $base->dbquery($sql_curr);
    
    //list combobox supplier
	if($is_lab=='t')
	    $sql_supp = "SELECT nama_supp,kode_supp FROM mst_supplier WHERE is_lab='t' ORDER BY nama_supp";
    else
        $sql_supp = "SELECT nama_supp,kode_supp FROM mst_supplier ORDER BY nama_supp";
    $rs_supp  = $base->dbquery($sql_supp);
    
    //default ppn
    $ppn = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='is_tax'");
    $ppn = floatval($ppn);
    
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
                'CB_CURR'           => $rs_curr->getMenu2('gcid', $this->get_var('gcid', $gcid),false,false,0,'id="gcid" {DISABLE}'),
                'Currency Rate'     => $base->getLang('Currency Rate'),
                'VCB_TERM'          => $cb_term->getMenu2('term','',false,false,0,"id='term' onchange='changeTerm();'"),
                'KET'               => $base->getLang('Keterangan'),
				'Alamat_pengiriman' => $base->getLang('Alamat Pengiriman'),
				'PIC_Terima'        => $base->getLang('PIC Terima Barang'),
                //'VKET'              => $this->get_var('keterangan', 'Term of Payment : 35 days after all necessary supporting documents and invoice are received by finance dept.'),
                'VKET'              => $this->get_var('keterangan'),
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
          ));
    
    if($act=='acteditPO') 
    {
        #$base->db->debug =true;
        $sql = "SELECT DISTINCT aa.po_id, aa.kode_spbgb_d, bb.other_reff_code AS kode_po, aa.apidd, aa.nomorpr_d, aa.kode_brg, aa.nama_brg, aa.kode_satuan,
                       aa.jumlah_app, aa.jumlah_po, bb.jumlah_terima, aa.harga_awal, aa.harga_satuan, aa.harga_satuan_curr, aa.harga_app,
                       aa.subtot, aa.totalall, aa.discount, aa.discount_rp, aa.modify_id, aa.kode_rev,
                       aa.kode_spbgb, aa.tgl_spbgb, aa.request_ddate, aa.term, aa.vendor_invoice, aa.vendor_quotation,
                       aa.is_closed, aa.ppn, aa.ppnrp, aa.curr_rate, aa.gcid, aa.fmtcode, aa.kode_supp, aa.nama_supp, aa.keterangan, aa.keterangan_pr,  
                	  (aa.jumlah_app - cc.tot_po + aa.jumlah_po) AS jum_max_edit
					  ,aa.pic_terima,aa.alamat_pengiriman, aa.diskon_final
                FROM
                       (SELECT a.po_id, b.kode_spbgb_d, b.apidd, b.nomorpr_d, b.kode_brg, c.nama_brg, b.kode_satuan, 
                       		  f.jumlah_app, b.banyak as jumlah_po, b.harga_awal, b.harga_satuan, b.harga_satuan_curr, 
                              b.subtot, a.totalall, b.discount, b.discount_rp, a.project_code AS kode_rev,
                              a.kode_spbgb, a.tgl_spbgb, a.request_ddate, a.term, a.modify_id, a.vendor_invoice, a.vendor_quotation,
                              a.is_closed, b.ppn, b.ppnrp, b.curr_rate, b.gcid, curr.fmtcode, a.kode_supp, d.nama_supp, a.keterangan, a.keterangan_pr
							  ,a.pic_terima,a.alamat_pengiriman, f.harga_app, a.diskon_final
                        FROM spb_gudang_besar a 
                             INNER JOIN spb_gudang_besar_d b ON (b.po_id=a.po_id AND b.po_id=$po_id)
                             INNER JOIN mst_barang c ON (c.kode_brg=b.kode_brg)
                             LEFT JOIN mst_otoritas_d e ON a.kode_gk=e.kode_otoritas_d 
                             LEFT JOIN mst_supplier d ON (a.kode_supp=d.kode_supp)
                             LEFT JOIN approval_proses_d f ON (f.nomorpr_d=b.nomorpr_d AND f.apidd_app_type='4a' AND f.kode_brg=b.kode_brg) 
                             LEFT JOIN gl_currency AS curr ON (a.gcid=curr.gcid)
                        WHERE a.po_id=$po_id
                       ) aa   		
                LEFT JOIN (SELECT other_reff_code, kode_brg,SUM(vol) as jumlah_terima
                           FROM gl_transdetail 
                           WHERE gttid=5 AND other_reff_code='$kode_spbgb' AND kode_brg NOTNULL AND kode_gk NOTNULL AND vol NOTNULL AND 
                                 kode_satuan NOTNULL AND reff_date NOTNULL AND vol>0 AND gttid_sub_type<>'bonus'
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
    	$sql_supp = "SELECT nama_supp,kode_supp FROM mst_supplier WHERE kode_supp='".trim($rs->fields['kode_supp'])."' order by nama_supp";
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
        
        $tpl->assign(array(
                'LIST'        => $base->getLang('Edit Purchase Orders'). ' ['.$kode_spbgb.$rs->fields['kode_rev'].']',
                'REV'         => $kode_rev,
                'tgl1'        => date('d-m-Y',strtotime($rs->fields['tgl_spbgb'])),
                'tgl2'        => ($rs->fields['request_ddate']=='')?"":date('d-m-Y',strtotime($rs->fields['request_ddate'])),  
                'VQN'         => $rs->fields['vendor_quotation'],
                'VTERM_FREE'  => $term_free,
                'VKET'        => $rs->fields['keterangan'],
                'VKETPR'      => $rs->fields['keterangan_pr'],
                'VSUPP'       => $rs_supp->getMenu2('kode_supp', $rs->fields['kode_supp'],false,false,0,'class="textbox" id="kode_supp" {DISABLE}'),
                'VUSER'       => $base->dbGetOne("SELECT name_real FROM person WHERE pid=".$rs->fields['modify_id']),
                'CB_CURR'     => $rs_curr->getMenu2('gcid', $rs->fields['gcid'],false,false,0,'id="gcid" {DISABLE}'),
                'OPT_CURR'    => "<option>".$rs->fields['curr_rate']."</option>",
                'CURR_FMT'    => $rs->fields['fmtcode'],  
                'VPPN'        => $rs->fields['ppn'],
                'VPPN_RP'     => $rs->fields['ppnrp'],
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
                'HIDE'     => "style='display:none;'",  
                'HIDE2'    => "style='display:none;'",
                'HIDE3'    => "style='display:none;'",
           	'HIDE8'    => "style='display:none;'",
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
                'VSUPP'       => $rs_supp->getMenu2('kode_supp', $rs->fields['kode_supp'],false,false,0,'class="textbox" id="kode_supp" {DISABLE}'),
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
  	#if($_SESSION['userdata']->pid=='1')$base->db->debug = true; # DEBUG
    $tpl = $base->_get_tpl('select_mst_barang_po_rev.html');
    $tpl->defineDynamicBlock(array('row','listTanpaPR'));
	
	$keyw       = trim($this->get_var('keyw',''));
	$kode_supp  = $this->get_var('kode_supp');
    $kode_golongan = $this->get_var('kode_golongan','-1');
    $kel_brg	= $this->get_var('kel_brg','-1');
    $asalbarang = $this->get_var('asal_barang');
    $curr_rate  = $this->get_var('curr_rate');
    $is_log     = $this->get_var('is_log');
    $nopr     = $this->get_var('nopr','');
    
    $addSql = "";
    if($kode_supp!='')
        $addSql = " AND a.kode_supp_app='{$kode_supp}' ";
    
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
        $addSql .= " AND (UPPER(a.kode_brg) LIKE UPPER('%".$keyw."%') OR UPPER(d.nama_brg) LIKE UPPER('%".$keyw."%')) ";
	
    if($is_log=='t')
        $addJOIN = " AND d.is_logistik='t'";
    else
        $addJOIN = " AND d.is_logistik='f'";
    
    if($asalbarang=='pr') {
	if($nopr != ''){
            $addSql .= " AND a.nomorpr_d ILIKE '%{$nopr}%'";
        }
        $sql ="SELECT a.kode_supp_app, a.nomorpr_d, a.apidd, a.apid, a.jumlah_app, sum(COALESCE(b.banyak,0)) AS jumlah_po, 
              (a.jumlah_app - sum(COALESCE(b.banyak,0))) AS jum_belum, a.satuan_app AS kode_satuan, 
               a.harga_app AS harga, a.discount_app As diskon, a.disc_persen_app, a.kode_brg, d.nama_brg, c.approval_date, g.is_consignee AS konsinyasi
               FROM approval_proses_d a
                   LEFT JOIN spb_gudang_besar_d b ON a.nomorpr_d=b.nomorpr_d
                   INNER JOIN approval_proses c ON (a.apid=c.apid AND c.is_proccesed_all=TRUE)
                   INNER JOIN mst_barang d ON d.kode_brg=a.kode_brg $addJOIN
                   INNER JOIN mst_kel_brg g ON (d.kel_brg=g.kel_brg) 
               GROUP BY a.nomorpr_d, a.apidd, a.apid, a.apidd_app_type, a.jumlah_app, 
                        a.satuan_app, a.harga_app, a.nomorpr_d, a.discount_app, a.disc_persen_app, a.kode_brg, d.nama_brg, 
                        a.kode_supp_app, c.approval_date, g.is_consignee, d.kode_golbrg, d.kel_brg
               HAVING a.apidd_app_type='4a' AND a.jumlah_app > sum(COALESCE(b.banyak,0)) {$addSql}
               ORDER BY a.nomorpr_d DESC";
	} 
    else 
    {
		$sql ="SELECT d.kode_brg, d.nama_brg, get_satuan(d.kode_brg) AS allsatuan, d.harga_beli AS harga, d.kode_satuan, 
                      0 as apidd, '' as nomorpr_d, coalesce(h.disc_persen,0) AS diskon, g.is_consignee AS konsinyasi
               FROM mst_barang d
               INNER JOIN mst_kel_brg g ON (d.kel_brg=g.kel_brg)
			   LEFT JOIN obatsupplier h ON d.kode_brg=h.kode_brg and h.kode_supp='{$kode_supp}' 
               WHERE 1=1 {$addSql2} AND d.is_aktif='t' AND (UPPER(d.kode_brg) LIKE UPPER('%".trim($keyw)."%') OR UPPER(d.nama_brg) LIKE UPPER('%".trim($keyw)."%'))
    		   ORDER BY d.nama_brg ";
	}
    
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
		$tpl->AssignDynamic('row', array(
            'VNO'              => $no,
            'VID'              => $id,
            'KDSUPP'           => $rs->fields['kode_supp_app'],
            'KDSUP'            => $rs->fields['apidd'],
            'VAPIDD'           => $rs->fields['apidd'], 
			'VNOPR'		       => $rs->fields['nomorpr_d'],
            'VKONSINYASI'      => $rs->fields['konsinyasi'], 
            'VTGL'             => ($rs->fields['approval_date']=='')?'':date('d-m-Y',strtotime($rs->fields['approval_date'])),
			'VKODE_BRG'        => $rs->fields['kode_brg'],
			'VITEM'  	       => $rs->fields['nama_brg'],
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
		));
		$id++;
        $tpl->parseConcatDynamic('listTanpaPR');
		$rs->moveNext();
    }
	/*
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
    */
    $sql = "SELECT 'ALL' AS nama_supp, '' AS kode_supp
            UNION ALL
            SELECT nama_supp, kode_supp FROM mst_supplier ORDER BY nama_supp";
	$rs  = $base->dbquery($sql);
    
    if($is_log=='t')
        $sql_gol  = "(SELECT 'ALL' AS golongan, '-1' AS kode_golongan) UNION ALL (SELECT golongan, kode_golongan FROM mst_golongan WHERE is_log='t' ORDER BY golongan)";
    else
        $sql_gol  = "(SELECT 'ALL' AS golongan, '-1' AS kode_golongan) UNION ALL (SELECT golongan, kode_golongan FROM mst_golongan WHERE is_log='f' OR is_log IS NULL ORDER BY golongan)";
    
    
    $rs_kel = $base->dbQuery("(SELECT 'ALL' AS nama_kel, '-1' AS kel_brg) UNION ALL (SELECT kel_brg AS nama_kel, kel_brg  FROM mst_kel_brg ORDER BY kel_brg)");

    $rs_gol = $base->dbQuery($sql_gol);
    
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
        'VCURR_RATE'=> $curr_rate,
        'Golongan'  => $base->getLang('Golongan'),
        'NONESTATUS'=> $asalbarang=='pr'?'':'none',
		'VKEYW'		=> $keyw,
        'IS_LOG'    => $is_log,
        'VCB_SUPP'  => $rs->getMenu2('kode_supp', $this->get_var('kode_supp', $kode_supp),false,false,0,'class="textbox" onchange="document.getElementById(\'frm\').submit();"'),
        'VCB_GOL'   => $rs_gol->getMenu2('kode_golongan',$this->get_var('kode_golongan', $kode_golongan),false,false,0,'class="textbox" onchange="document.getElementById(\'frm\').submit();"'),  
        'VCB_KEL'   => $rs_kel->getMenu2('kel_brg',$this->get_var('kel_brg', $kel_brg),false,false,0,'class="textbox" onchange="document.getElementById(\'frm\').submit();"'),
	'VNOPR'		=> $nopr,
        'No PR'     => $base->getLang('No PR'),
	));
	
    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_act_pesanPO($base)/*{{{*/
  { 
	#$base->db->debug=true;
	$u = new User($base,'auth');
	$u->Q['cmd'] = 'pesan';
	$u->Q['mod'] = 'farmasi_purchasing';
	$u->sub_auth($base);
    unset($record);
    //if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
    //var_dump($this->get_var('frm_main'));
    $apidd        = $this->get_var('apidd');
    $nopr_d       = $this->get_var('nopr_d');
    $kode_brg     = $this->get_var('kode_brg');
    $kode_satuan  = $this->get_var('kode_satuan');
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
    $gcid         = $this->get_var('gcid',1);
    $curr_rate    = $this->get_var('curr_rate',1);
	$lodid	      = $this->get_var('lodid');
    $is_log       = $this->get_var('is_log');
    $is_lab       = $this->get_var('is_lab','f');
	$jnspo		  = $this->get_var('jnspo');
	$pic_terima   = $this->get_var('picterima','-');
    $coid         = $base->dbGetOne("SELECT coid FROM mst_supplier WHERE kode_supp='".$this->get_var('kode_supp')."'");
    $alamat_pengiriman       = $this->get_var('alamat','-');

    $record       = array();
   
    if(is_array($this->get_var('kode_brg')))
    {
        $jnspo                      = $this->get_var('jnspo');
		$record['kode_spbgb']       = $base->dbGetOne("select get_next_kodespbgb('{$jnspo}','".date('Y-m-d H:i:s',strtotime($this->get_var('tgl1')))."')");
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
        $record['gcid']             = $gcid;
        $record['curr_rate']        = $curr_rate;
		$record['vendor_invoice']   = ''; // ???
        $record['kode_gk']          = 1; //Ga jelas
		$record['pic_terima']       = $pic_terima;
    	$record['alamat_pengiriman']= $alamat_pengiriman;      
        $record['is_lab']           = $is_lab;
        $record['diskon_final']     = $diskon_final;
		
      
		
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
		
        foreach($kode_brg as $id=>$value)
        {
          if (!$ok) break;
		
          $po_id    	= $record['po_id'];
          $kode_spbgb_d = $base->dbGetOne("SELECT nextval('spb_gudang_besar_d_kode_spbgb_d_seq')");
          $disc         = ($discount[$id]=='')?0:$discount[$id];
          $diskon_rp    = ($diskonrp[$id]=='')?0:$diskonrp[$id];  
          $lodid_lab    = ($lodid[$id]=='')?'null':$lodid[$id];
          
          $sql = "INSERT INTO spb_gudang_besar_d 
                        (kode_spbgb_d, po_id, apidd, nomorpr_d, kode_brg, kode_satuan, 
                         banyak, harga_awal, harga_satuan, harga_satuan_curr, 
                         discount, discount_rp, subtot, ppn, ppnrp, gcid, curr_rate,lodid)
                  VALUES(".$kode_spbgb_d.",".$po_id.",".$apidd[$id].",'".$nopr_d[$id]."','".$kode_brg[$id]."','".$kode_satuan[$id]."',
                         ".$jumlah[$id].",".$harga_awal[$id].",".$harga_satuan[$id].",".$harga_curr[$id].",
                         ".$disc.",".$diskon_rp.",".$subtot_rp[$id].",".$ppn.",".$ppn_rp.",".$gcid.",".$curr_rate.",".$lodid_lab.")";
          $ok  = $base->dbquery($sql);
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
		  if($jnspo=='Laboratory')
		  {
				echo "<script language='javascript'>
                    window.alert('Pembuatan PO Berhasil');
                    if(window.confirm('Print PO ?'))
                        window.open('print.php?mod=print_po_rev&cmd=print_po&kode_spbgb=".$record['kode_spbgb']."&is_log=$is_log','Window1','menubar=no,,,toolbar=no,scrollbars=yes');
                    location.replace('?mod=farmasi_purchasing&cmd=list_po&is_log=f&is_lab=t');         
                </script>"; 
		  }
		  else if($jnspo=='Logistic')
		  {
				echo "<script language='javascript'>
                    window.alert('Pembuatan PO Berhasil');
                    if(window.confirm('Print PO ?'))
                        window.open('print.php?mod=print_po_rev&cmd=print_po&kode_spbgb=".$record['kode_spbgb']."&is_log=$is_log','Window1','menubar=no,,,toolbar=no,scrollbars=yes');
                    location.replace('?mod=farmasi_purchasing&cmd=list_po&is_log=t&is_lab=f');         
                </script>"; 
		  }
		  else
		  {
				echo "<script language='javascript'>
                    window.alert('Pembuatan PO Berhasil');
                    if(window.confirm('Print PO ?'))
                        window.open('print.php?mod=print_po_rev&cmd=print_po&kode_spbgb=".$record['kode_spbgb']."&is_log=$is_log','Window1','menubar=no,,,toolbar=no,scrollbars=yes');
                    location.replace('?mod=farmasi_purchasing&cmd=list_po&is_log=$is_log');         
                </script>"; 
		  }
                   
        }
        else
        {
          $this->page_msg = str_replace("\n","",addslashes("Error: ".$base->db->errorMsg()." $sql"));
          $base->db->rollbackTrans();
			  if($jnspo=='Laboratory')
			  {
					echo "<script language='javascript'>
							window.alert('Pembuatan PO Gagal ...!!!');
							location.replace('?mod=farmasi_purchasing&cmd=pesanPO&act=act_pesanPO&is_log=f&is_lab=t');         
						</script>";
			  }
			  else if($jnspo=='Logistic')
			  {
					echo "<script language='javascript'>
							window.alert('Pembuatan PO Gagal ...!!!');
							location.replace('?mod=farmasi_purchasing&cmd=pesanPO&act=act_pesanPO&is_log=t&is_lab=f');         
						</script>";
			  }
			  else
			  {
					echo "<script language='javascript'>
							window.alert('Pembuatan PO Gagal ...!!!');
							location.replace('?mod=farmasi_purchasing&cmd=pesanPO&act=act_pesanPO&is_log=$is_log');         
						</script>";
			  }
        }
        
    }
    else
    {
        echo "<script language='javascript'>
                    window.alert('Data PO belum diisi...!!!');  
                    location.replace('?mod=farmasi_purchasing&cmd=pesanPO&act=act_pesanPO&is_log=$is_log');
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
      $kode_brg    = $this->get_var('kode_brg');
      $kode_satuan = $this->get_var('kode_satuan');
      $curr_rate   = $this->get_var('curr_rate',1);
        
      $rs=$base->dbGetOne("SELECT (a.harga_beli*b.isikecil) AS harga_beli 
              FROM mst_barang a 
              INNER JOIN barang_satuan b ON (a.kode_brg=b.kode_brg AND b.kode_satuan='{$kode_satuan}')
              WHERE a.kode_brg='{$kode_brg}'");
        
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
      }
          
      die(json_encode($dtJSON));
        
  }/*}}}*/
  
  function sub_act_deletePO($base)/*{{{*/
  {
  	$po_id   = $this->get_var('po_id');
	$pid     = $_SESSION['userdata']->pid;
    $petugas = $_SESSION['userdata']->real_name;
    $is_log  = $this->get_var('is_log');
    $spbgb   = $this->get_var('spbgb');
    $is_lab  = $this->get_var('is_lab');
    $jnspo	 = $this->get_var('jnspo');
    //var_dump($is_log);
    
    $note_revisi = $this->get_var('note_revisi');
    #$base->db->debug = true; 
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
        
            echo "<script language='javascript'>
                    window.alert('Data PO tidak bisa dihapus. Telah dilakukan pengakuan hutang (AP) terhadap PO ".$spbgb." !');
                    location.replace('?mod=farmasi_purchasing&cmd=list_po&is_log=$is_log&is_lab=$is_lab');         
                </script>";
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
            echo "<script language='javascript'>
                        window.alert('Data PO Berhasil Dihapus...!');
                        location.replace('?mod=farmasi_purchasing&cmd=list_po&is_log={$is_log}&is_lab={$is_lab}');         
                </script>";
        }
        else
        {
            $base->db->rollbackTrans();
            
            $this->Q['po_id'] = $po_id;
            $this->Q['spbgb'] = $spbgb;
            
            echo "<script language='javascript'>
                        window.alert('Proses Hapus Data PO Gagal...!!!');
                        location.replace('?mod=farmasi_purchasing&cmd=pesanPO&act=acteditPO&po_id={$po_id}&aksi=edit&is_log={$is_log}&is_log=$is_lab'); 
                </script>";
        }
    }
    else
    {
        echo "<script language='javascript'>
                    window.alert('Data PO telah diterima. Porses Cancel PO ditolak !');
                    location.replace('?mod=farmasi_purchasing&cmd=list_po&is_log={$is_log}&is_lab={$is_lab}');         
              </script>";
    }
	
  }/*}}}*/   
  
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
 
    #$base->db->debug = true; 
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
    
    foreach($kode_brg as $id=>$value)
    {
      if (!$ok) break;
      
        $jum = ($jumlah[$id]=='')?'0':$jumlah[$id];
        $sql = "UPDATE spb_gudang_besar_d SET banyak=".$jum.", subtot=".$subtot_rp[$id].", ppnrp={$ppn_rp}
                WHERE kode_spbgb_d=".$kode_spbgb_d[$id];
        $ok = $base->dbquery($sql); 
      
    }
    
    if($ok)
        $ok = $base->dbQuery("UPDATE spb_gudang_besar SET is_closed='t', totalall={$total}, ppn={$ppn_rp}, modify_id={$pid}, modify_time=now() WHERE po_id={$po_id}");
        if($base->db->debug==true)
	{
	    $base->db->rollbackrans();
	     die("DEBUG");
	}
    if($ok)
    {
        $base->db->commitTrans();
        //$base->db->rollbackTrans();
        echo "<script language='javascript'>
                    window.alert('Close data PO berhasil !');
                    location.replace('?mod=farmasi_purchasing&cmd=list_po&is_log={$is_log}');         
              </script>";
    }
    else
    {
        $base->db->rollbackTrans();
        echo "<script language='javascript'>
                    window.alert('Close data PO GAGAL !');
                    location.replace('?mod=farmasi_purchasing&cmd=list_po&is_log={$is_log}');         
              </script>";
    }
    
    
  }/*}}}*/ 
   
  # OUTSTANDING PO START
  function sub_list_outstanding_po($base)/*{{{*/
  {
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
    $tgl1 		= $this->get_var('tgl1');
    $tgl2		= $this->get_var('tgl2');
    $brg  		= $this->get_var('brg');
    $pbf  		= $this->get_var('pbf');
    $po         = $this->get_var('po');
    $is_log     = $this->get_var('is_log');
    $status     = $this->get_var('status','0');
    $arr_status = array("All","Processed","Partial","Done","Closed");
    $options    = "";
    foreach ($arr_status as $k=>$v)
    {
      $sel = ("$k"=="$status") ? "selected='selected'" : "";
      $options .= "<option $sel value='$k'>$v</option>";
    }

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
      'option'    => $options,
      'SID'       => MYSID
    ));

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
      $addsql1 .= " AND COALESCE(bb.jumlah,0)=0";
    }
    elseif($status =='2')
    {
        $addsql1 .= " AND (COALESCE(aa.jumlah_po,0)>COALESCE(bb.jumlah,0)) AND COALESCE(bb.jumlah,0)>0";
    }
    elseif($status =='3')
    {
        $addsql1 .= " AND (COALESCE(aa.jumlah_po,0)-COALESCE(bb.jumlah,0))<=0";
    }
    elseif ($status =='4')
    {
        $addsql1 .= " AND ((COALESCE(aa.jumlah_po,0)-COALESCE(bb.jumlah,0))<=0 AND aa.is_closed='t')";
    }
    else
    {
      $addsql1 .= " AND (COALESCE(aa.jumlah_po,0)-COALESCE(bb.jumlah,0))>0";
    }
    
    if($is_log=='t')
        $addsql1 .=" AND gol.is_log='t'";
    else
        $addsql1 .=" AND COALESCE(gol.is_log,'f') = 'f'";
    
    /**
    $sql_lola = "SELECT *,COALESCE(aa.jumlah_po,0) AS jum_po, COALESCE(bb.jumlah,0) AS jum_terima, (COALESCE(aa.jumlah_po,0)-COALESCE(bb.jumlah,0)) AS jum_belum
            FROM
                   (SELECT a.po_id,b.kode_brg, c.nama_brg as item, TO_CHAR(a.tgl_spbgb,'dd-mm-YYYY') AS date, a.tgl_spbgb,
                          TO_CHAR(a.request_ddate,'dd-mm-YYYY') AS tgl_kirim, b.banyak as jumlah_po,b.kode_satuan, 
                          e.otoritas_d AS room, b.subtot as total, d.nama_supp, a.keterangan as desc, a.petugas_peminta as user, a.kode_spbgb, a.is_closed 
                    FROM spb_gudang_besar a 
                         INNER JOIN spb_gudang_besar_d b ON (b.po_id=a.po_id)
                         INNER JOIN mst_barang c ON (c.kode_brg=b.kode_brg)
                         INNER JOIN mst_golongan gol ON (gol.kode_golongan=c.kode_golbrg {$addJOIN})
                         LEFT JOIN mst_otoritas_d e ON a.kode_gk=e.kode_otoritas_d 
                         LEFT JOIN mst_supplier d ON (a.kode_supp=d.kode_supp)
                    ) aa  		
            LEFT JOIN (SELECT other_reff_code,kode_brg,SUM(vol) as jumlah
                       FROM gl_transdetail 
                       WHERE gttid=5 AND kode_brg NOTNULL AND kode_gk NOTNULL AND 
                             vol NOTNULL AND kode_satuan NOTNULL AND reff_date NOTNULL AND vol>0 AND gttid_sub_type<>'bonus'
                       GROUP BY other_reff_code,kode_brg) bb ON (bb.other_reff_code = aa.kode_spbgb AND aa.kode_brg = bb.kode_brg)
            WHERE 1=1 $addsql
            ORDER BY DATE(aa.tgl_spbgb) DESC, aa.kode_spbgb DESC ";
    **/
    $sql = "SELECT aa.*,c.nama_brg AS item, d.nama_supp,
COALESCE(aa.jumlah_po,0) AS jum_po, COALESCE(bb.jumlah,0) AS jum_terima, (COALESCE(aa.jumlah_po,0)-COALESCE(bb.jumlah,0)) AS jum_belum
            FROM
                   (SELECT b.kode_brg,a.kode_spbgb,a.kode_supp,a.is_closed,TO_CHAR(a.tgl_spbgb,'dd-mm-YYYY') AS date, a.tgl_spbgb
                   ,TO_CHAR(a.request_ddate,'dd-mm-YYYY') AS tgl_kirim, a.petugas_peminta as user
                   ,SUM(b.banyak) as jumlah_po,MAX(b.subtot) as total
                    FROM spb_gudang_besar a, spb_gudang_besar_d b 
                    WHERE a.po_id=b.po_id $addsql
                         GROUP BY b.kode_brg,a.kode_spbgb,a.kode_supp,a.is_closed,TO_CHAR(a.tgl_spbgb,'dd-mm-YYYY') , a.tgl_spbgb
                         ,TO_CHAR(a.request_ddate,'dd-mm-YYYY'),a.petugas_peminta 
                    ) aa
                    JOIN mst_barang c ON (aa.kode_brg=c.kode_brg)
                    JOIN mst_golongan gol ON (gol.kode_golongan=c.kode_golbrg)
                    JOIN mst_supplier d ON (aa.kode_supp=d.kode_supp)
                    LEFT JOIN (SELECT other_reff_code, kode_brg, SUM(vol) AS jumlah FROM gl_transdetail 
                       WHERE gttid=5 AND kode_brg NOTNULL AND kode_gk NOTNULL AND
                             kode_satuan NOTNULL AND reff_date NOTNULL AND gttid_sub_type<>'bonus'
                             AND vol NOTNULL AND kode_gk=1
                             GROUP BY other_reff_code, kode_brg
                             ) bb ON (bb.other_reff_code = aa.kode_spbgb AND aa.kode_brg=bb.kode_brg)
                    WHERE 1=1
                    $addsql1
                    ORDER BY aa.kode_spbgb
                    ";
    
	  //die("<pre>$sql</pre>");
		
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
      
      if(intval($rs->fields['jum_terima'])==0)
          $status_msg = "Processed";
      elseif((intval($rs->fields['jum_po'])-intval($rs->fields['jum_terima'])==0) AND ($rs->fields['is_closed']=='f'))
          $status_msg = "Done";
      elseif((intval($rs->fields['jum_po'])-intval($rs->fields['jum_terima'])==0) AND ($rs->fields['is_closed']=='t'))
          $status_msg = "Close";
      else
          $status_msg = "Partial";       
     
      $jum_belum = $rs->fields['jum_belum'] *1; 
      $tpl->assignDynamic('row',array(
        'VITEM'   => $rs->fields['item'],
        'VQTY'    => $rs->fields['jum_po']*1,
        'VTERIMA' => $rs->fields['jum_terima']*1,
        'VBELUM'  => ($status_msg=='Partial')?"<font color='red'>".$jum_belum."</font>":$jum_belum,  
        'VSATUAN' => $rs->fields['kode_satuan'],
        'total'   => $this->format_money($base,$rs->fields['total']),
        'VSTATUS' => $status_msg  
      ));
      
      $kode = $rs->fields['kode_spbgb'];
      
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
	
 function sub_print_pr($base)
  {
      $tpl = $base->_get_tpl('print_pr.html');
      $tpl->defineDynamicBlock('list');
      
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
      $sql = "SELECT b.kode_brg, c.nama_brg, b.kode_satuan, b.banyak, d.nama_supp, otoritas_d AS ruangan, 
                     a.tgl_spbgk, a.keterangan, a.create_id, c.kode_golbrg
                     ,COALESCE(ss.volume_sisa,0) as sisa_stok
              FROM spb_gudang_kecil a 
              INNER JOIN spb_gudang_kecil_d b ON(a.kode_po=b.kode_po) 
              INNER JOIN mst_barang c ON(b.kode_brg=c.kode_brg)
              LEFT JOIN (SELECT gt.kode_brg, gt.kode_gk,
              			SUM(CASE WHEN date(gt.reff_date) <= date(now()) THEN 0 ELSE (gt.vol*bs.isikecil) END) AS volume_sisa
                        FROM gl_transdetail gt 
                        INNER JOIN barang_satuan bs ON (bs.kode_brg=gt.kode_brg AND bs.kode_satuan=gt.kode_satuan)
                        WHERE gt.kode_brg IS NOT NULL AND gt.kode_gk IS NOT NULL AND gt.vol IS NOT NULL 
                        AND gt.reff_date IS NOT NULL AND gt.kode_satuan IS NOT NULL
                        AND gt.gttid IS NOT NULL
                        GROUP BY gt.kode_brg, gt.kode_gk
              ) ss ON ss.kode_brg = c.kode_brg AND ss.kode_gk = a.kode_gk
              LEFT JOIN mst_supplier d ON(b.kode_supp=d.kode_supp)
              INNER JOIN mst_otoritas_d e ON(a.kode_gk=e.kode_otoritas_d)
              WHERE a.kode_spbgk='{$kode_spbgk}'
              ORDER BY c.nama_brg ";
      
      $rs = $base->dbQuery($sql);
      
			$is_log = $base->dbgetone("SELECT is_log FROM mst_golongan WHERE kode_golongan='".$rs->fields['kode_golbrg']."'");
			
       $tpl->assign(array(
            'Ruang Peminta' => $base->getLang('Ruang Peminta'),
            'Tanggal'       => $base->getLang('Tanggal'),
            'Keterangan'    => $base->getLang('Keterangan'),
	    'KODE ITEM'	    => $base->getLang('KODE ITEM'),
            'NAMA ITEM'     => $base->getLang('NAMA ITEM'),
            'SATUAN'        => $base->getLang('SATUAN'),
            'SUPPLIER'      => $base->getLang('SUPPLIER'),
						'MENYETUJUI'      => ($is_log == 't') ? $base->getLang('Menyetujui,') : $base->getLang(''),
            'VKODE_PR'      => $kode_spbgk,
            'VTGL'          => date('d F Y',strtotime($rs->fields['tgl_spbgk'])),
            'VKETERANGAN'   => $rs->fields['keterangan'],
            'VRUANGAN'      => $rs->fields['ruangan'],
						'NAME_1'        => $base->dbgetone("SELECT name_real FROM person WHERE pid =".$rs->fields['create_id']),
						'NAME_2'        => ($is_log == 't') ? "(<u> ".$base->dbgetone("SELECT data FROM configs WHERE confname='setuju_pr'")." </ul>)" : '',
            'KOTA'          => $base->dbGetOne("SELECT data FROM configs WHERE confname='city'"),
            'TANGGAL_LENGKAP' => date('d F Y')
      ));
      
      $no = 1;
      while(!$rs->EOF)
      {
          $tpl->assignDynamic('list',array(
                'VNO'   => $no++,
		'VKODE_ITEM' => $rs->fields['kode_brg'],
                'VNAMA_ITEM' => $rs->fields['nama_brg'],
                'VJML'       => $rs->fields['banyak'],
                'VSATUAN'    => $rs->fields['kode_satuan'],
                'VSUPPLIER'  => $rs->fields['nama_supp'],
		'VSISA_STOK' => $rs->fields['sisa_stok'],//add cv
                
          ));
          
          
          $tpl->parseConcatDynamic('list');
          $rs->movenext();
      }
      $this->tpl = $tpl;
  }    
 
  function sub_print_po($base)/*{{{*/
  {  	
     // if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
      $tpl = $base->_get_tpl('print_po_rev.html');
      $tpl->defineDynamicBlock('list');
  
      $kode_spbgb = $this->get_var('kode_spbgb');
      $revno      = $this->get_var('revno');
      $is_log     = $this->get_var('is_log'); 
	  //if($_SESSION['userdata']->pid=='1')$base->db->debug=true;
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
        $sql = "SELECT b.kode_spbgb, b.tgl_spbgb, b.request_ddate AS tgl_kirim, b.keterangan, c.nama_brg, b.diskon_final,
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
                       a.*, d.nama_supp, d.alamat_supp, d.tlp, e.fmtcode, d.fax, d.kontak_person ,b.pic_terima,b.alamat_pengiriman, b.diskon_final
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
      $d = new DateParse;
      $diskon_final = $rs->fields['diskon_final'];
      $tpl->assign(array(
//            'VKODE_PO'    => $rs->fields['kode_spbgb'],
            'VKODE_PO'    => $kode_spbgbs[0],
			'VREV'        => $kode_spbgbs[1],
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
            'VTERM'       => $term,
            'VDISKON_FINAL'=> number_format($diskon_final,2,',','.')
            
      ));
      
      $no = 1;
      $total = 0; 
      $ppn  = $rs->fields['ppnrp'] / $rs->fields['curr_rate'];
	//if($_SESSION['userdata']->pid==1) echo $ppn . ' :: ' . $rs->fields['ppnrp'] .' / '. $rs->fields['curr_rate'];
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
                'VNAMA_ITEM'  => strtoupper($rs->fields['nama_brg']),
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
			/*$max = 15;
			$max = $max - $no;
			if ($max > 0)
			{
				for($y = 0; $y <= $max; $y++)
				{
					$tpl->assignDynamic('list',array(
									'VNO'         => '&nbsp;',
									'VKODE_BRG'	  => '',
									'VNAMA_ITEM'  => '',
									'VHARGA'      => '',
									'VJML'        => '',
									'VSATUAN'     => '',
									'VDISKON'     => '',
									'VAFTER_DISC' => '',
									'VSUB_TOTAL'  => '',
									'SHOW_HRG'    => '',
									'SHOW_DISC'   => '',
									'SHOW_AFT'    => '',
									'SHOW_SUBTOT' => '',
						));
						
						$tpl->parseConcatDynamic('list');
				}
			}*/
			
      //format tampilan
      if($gcid=='1')
      {
        $vtotal       = number_format($total,2,',','.');
        $vppn         = number_format($ppn,2,',','.');
        $vgrand_total = number_format($total-$diskon_final+$ppn,2,',','.');
      }
      else
      {
        $vtotal       = number_format($total,2,'.',',');
        $vppn         = number_format($ppn,2,'.',',');
        $vgrand_total = number_format($total-$diskon_final+$ppn,2,'.',',');
      }
	#echo($tvotal);
     $tot_po = $total+$ppn;
     //if($_SESSION['userdata']->pid=='1') var_dump($vgrand_total,$tot_po,$is_log);
     
     $seupasi = '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;';
      if(($tot_po<1) OR ($is_log=='t'))
      {
		  //$nama1 = $base->dbGetOne("SELECT coalesce(data,'-') FROM configs WHERE confname='pr_name'");
          $nama1 = $base->dbGetOne("SELECT name_real FROM person WHERE pid=".$_SESSION['userdata']->pid);
		  $nama1 = (($nama1=='')||($nama1=='-'))? $seupasi : ucwords(strtolower($nama1));
          
          $nama2 = $base->dbGetOne("SELECT coalesce(data,'-') FROM configs WHERE confname='head_pr_name'");
		  $nama2 = (($nama2=='')||($nama2=='-'))? $seupasi :ucwords(strtolower($nama2));
          
          $nama3 = $base->dbGetOne("SELECT coalesce(data,'-') FROM configs WHERE confname='dir_name2'");
		  $nama3 = (($nama3=='')||($nama3=='-'))? $seupasi:ucwords(strtolower($nama3));
          
         $tpl->assign(array(
		 'DISPLOG'  => '',
		 'DISPFARM'  => 'none',
         'TTD_JAB1'  => $base->dbGetOne("SELECT data FROM configs WHERE confname='pr_jab'"),
         'TTD_NAME1' => $nama1,
         'TTD_JAB2'  => $base->dbGetOne("SELECT data FROM configs WHERE confname='head_pr_jab'"),
         'TTD_NAME2' => $nama2,
         'TTD_JAB3'  => $base->dbGetOne("SELECT data FROM configs WHERE confname='dir_jab'"),
         'TTD_NAME3' => $nama3,
         ));
                  //if($_SESSION['userdata']->pid=='2') var_dump($vgrand_total."masuk");
      }
      else
      {
          //$nama1 = $base->dbGetOne("SELECT coalesce(data,'-') FROM configs WHERE confname='head_pr_name'");
		  $nama1 = $base->dbGetOne("SELECT name_real FROM person WHERE pid=".$_SESSION['userdata']->pid);
		  $nama1 = (($nama1=='')||($nama1=='-'))? $seupasi:ucwords(strtolower($nama1));
          
          $nama2 = $base->dbGetOne("SELECT coalesce(data,'-') FROM configs WHERE confname='dir_name2'");
		  $nama2 = (($nama2=='')||($nama2=='-'))? $seupasi:ucwords(strtolower($nama2));
          
          $nama3 = $base->dbGetOne("SELECT coalesce(data,'-') FROM configs WHERE confname='dir_name1'");
		  $nama3 = (($nama3=='')||($nama3=='-'))? $seupasi:ucwords(strtolower($nama3));
         
         $tpl->assign(array(
		 'DISPLOG'  => 'none',
		 'DISPFARM'  => '',
         'TTD_JAB1'  => $base->dbGetOne("SELECT data FROM configs WHERE confname='head_pr_jab'"),
         'TTD_NAME1' => $nama1,
         'TTD_JAB2'  => $base->dbGetOne("SELECT data FROM configs WHERE confname='dir_jab'"),
         'TTD_NAME2' => $nama2,
         'TTD_JAB3'  => $base->dbGetOne("SELECT data FROM configs WHERE confname='dir_jab'"),
         'TTD_NAME3' => $nama3,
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
		'VFAX'		=> $vfax,
		'VPHONE'	=> $phone,
		'VCITY'	=> $city,
        'VPROV'     => $provinsi,
		));
			
            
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
                   INNER JOIN mst_barang d ON (d.kode_brg=a.kode_brg AND d.kel_brg='PEMERIKSAAN LAB KE LUAR') 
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
               WHERE a.kel_brg='PEMERIKSAAN LAB KE LUAR' AND a.is_aktif='t' AND (UPPER(a.kode_brg) LIKE UPPER('%".trim($keyw)."%') OR UPPER(a.nama_brg) LIKE UPPER('%".trim($keyw)."%'))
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

	//add cv 15-04-15, report outstanding pr (obat/alkes dan logistik)
    function sub_report_outstanding_pr($base)/*{{{*/
	{
		//print_r($_POST);
        //if($_SESSION['userdata']->pid=='1') $base->db->debug = true;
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
        $arr_status = array("Outstanding","Processed","Partial","Done");
        $options    = "";
        foreach ($arr_status as $k=>$v)
        {
          $sel = ("$k"=="$status") ? "selected='selected'" : "";
          $options .= "<option $sel value='$k'>$v</option>";
        }
        
        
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
        echo $dt['end'];
        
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
               FROM approval_proses_d a
                   LEFT JOIN spb_gudang_besar_d b ON a.nomorpr_d=b.nomorpr_d
                   INNER JOIN approval_proses c ON (a.apid=c.apid AND c.is_proccesed_all=TRUE)
                   INNER JOIN mst_barang d ON d.kode_brg=a.kode_brg
                   INNER JOIN mst_golongan f ON (f.kode_golongan=d.kode_golbrg AND {$addJOIN})
                   INNER JOIN mst_kel_brg g ON (d.kel_brg=g.kel_brg) 
                   LEFT JOIN mst_otoritas_d h ON(h.kode_otoritas_d = a.kode_gk_ruangan)
                   LEFT JOIN mst_supplier i ON(TRIM(a.kode_supp_app)=TRIM(i.kode_supp))
               GROUP BY c.nomorpr, a.apidd, a.apid, a.apidd_app_type, a.jumlah_app, 
                        a.satuan_app, a.harga_app, a.discount_app, a.disc_persen_app, a.kode_brg, d.nama_brg, 
                        a.kode_supp_app, c.approval_date, g.is_consignee, d.kode_golbrg, d.kel_brg
               HAVING a.apidd_app_type='4a' {$addSql}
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
                
                if($status == '0')
                    $status_msg = $base->getLang('Outstanding');
                if($status == '1')
                    $status_msg = $base->getLang('Processed');
                if($status == '2')
                    $status_msg = $base->getLang('Partial');
                if($status == '3')
                    $status_msg = $base->getLang('Done');
                    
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
            'UNBILL REPORT'     =>  $base->getLang('Laporan Outstanding PR'),
            'tgl1'              =>  $tgl1,
            'tgl2'              =>  $tgl2,
            'vkeyw'             =>  $keyw,
            'vnopr'             =>  $nopr,
            'IS_LOG'            =>  $is_log,  
            'status'            =>  $status,
            'option'            =>  $options,
            'CBPBF'             =>  $cbsupp,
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
  
  
}

?>
