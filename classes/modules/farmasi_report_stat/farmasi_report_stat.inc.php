<?php
/**
  * @author: luki@terakorp.com
  * @last modified: 2009-01-07 12:59:48 PM
**/  
loadClass('dateparse');
class farmasi_report_stat extends modules
{
  var $tpl = '';

  function farmasi_report_stat(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("farmasi_report_stat: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("farmasi_report_stat: no submenu '$submenu' function");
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

  function sub_search_farmasi_report_stat ($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('one_var.html');

    $tpl->assign('ONE',$this->launch_app($base,'mainmenu','barmenu','',true));
    $tpl->parseConcat();


    //target search page
    $action_mod = "farmasi_report_stat";
    $action_cmd = "farmasi_report_stat_list";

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
        'ACT' => "?mod=farmasi_report_stat&cmd=project_list&".MYSID,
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
    $tpl->assign('ONE',$base->_get_tpl("farmasi_report_stat_search.html"),'template');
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
      //'find' => "?mod=farmasi_report_stat&cmd=search_project&".MYSID,
      'new' => "?mod=farmasi_report_stat&cmd=add&".MYSID,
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

  function sub_farmasi_report_stat_list ($base)/*{{{*/
  {
    #$base->db->debug = true;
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
      'find' => "?mod=farmasi_report_stat&cmd=search_project&".MYSID,
      'new' => "?mod=farmasi_report_stat&cmd=add&".MYSID,
      'refresh:function' => "{return location.replace('$uri');}",
      'next:function' => "{return location.replace('{$uri}&next=y');}",
      'previous:function' => "{return location.replace('{$uri}&prev=y');}",
      'delete:function' => "{if (!mygrid.getSelectedId()) {alert('Harap Memilih Proyek')} else if (confirm('Anda Yakin Akan Menghapus Proyek ini ?')) {location.replace('?mod=farmasi_report_stat&cmd=delete&".MYSID."&proj='+mygrid.getSelectedId())};}",
			'edit:function' => "{if (!mygrid.getSelectedId()) {alert('Harap Memilih Proyek')} else {location.replace('?mod=farmasi_report_stat&cmd=edit&".MYSID."&a.proj='+mygrid.getSelectedId())};}",
    );
    loadclass('modules.mainmenu');
    $active_toolbar = mainmenu::init_toolbar($base,$params);
    $tpl2->assign('INIT_TOOLBAR',$active_toolbar);

    $tpl0->assign('ONE',$tpl2,'template');
    $tpl0->parseConcat();

    //INIT GRID
    //$base->db->debug = true;
		//$sql = "SELECT '<a href=\"?mod=farmasi_report_stat&cmd=project_details&proj='||proj_code||'&".MYSID."\">'||a.proj_code||'</a>',a.proj_name,b.coname,get_doc_status('projects',proj_status,''),projid FROM projects a, company b WHERE a.coid=b.coid {OWHERE} ORDER BY a.proj_name";
    loadclass('modules.autogen');
    $ag = new autogen($base,'dummy');
    $ag->sub_preprocess($base,'farmasi_report_stats','list');
		//$ag->modval['list']['sql'] = $sql;
    $ag->modval['list']['list_type'] = 'grid';
    $ag->do_list($base);

    //title
    $tpl0->assign('ONE',$ag->modval['list']['title']);
    $tpl0->parseConcat();

    $tpl0->assign('ONE',$ag->tpl,'template');
    $tpl0->parseConcat();


    $this->tpl = $tpl0;

  }/*}}}*/
  
  function sub_harga_rata($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('harga_rata.html');
    
    $tgl1 = ($this->get_var('tgl1')=='')?date('01-m-Y'):$this->get_var('tgl1');
    $tgl2 = ($this->get_var('tgl2')=='')?date('d-m-Y'):$this->get_var('tgl2');
    $brg1 = $this->get_var('brg1');
    $brg2 = $this->get_var('brg2');
    $fgid = $this->get_var('fgid',1);
    $hcid = $this->get_var('hcid',0);
    
    $sql_kel = "SELECT kel_brg FROM mst_kelbrg WHERE is_consignee IS NULL OR is_consignee='f' ORDER BY kel_brg";
    
    $sql_gk = "(SELECT 'All' AS otoritas_d, '-1' AS kode_otoritas_d)
                UNION ALL
               (SELECT  a.otoritas_d , a.kode_otoritas_d
                FROM mst_otoritas_d a
                WHERE (a.kode_otoritas = 2) OR (a.kode_otoritas = 1)  
                ORDER BY a.otoritas_d)";
    $rs_gk  = $base->dbquery($sql_gk);
    
    $rs_kelbrg = $base->dbQuery("SELECT kel_brg,kel_brg FROM mst_kel_brg ORDER BY kel_brg");
    $rs_group  = $base->dbQuery("SELECT fgname,fgid FROM firm_group ORDER BY fgname");
	$rs_kelas  = $base->dbQuery("SELECT class_name, hcid FROM hotel_class WHERE is_delete='f' OR is_delete IS NULL ORDER BY class_name");
            
    $tpl->assign(array(
          'TITLE'         => $base->getLang('Harga Rata-Rata Obat'),
          'Periode Awal'  => $base->getLang('Periode Awal'),
          'Periode Akhir' => $base->getLang('Periode Akhir'),
          'Item Awal'     => $base->getLang('Item Awal'),
          'Sampai Item'   => $base->getLang('Sampai Item'),
          'Department'    => $base->getLang('Department'),
          'Group'         => $base->getLang('Group'),
          'Kelas'         => $base->getLang('Kelas'),
          'Item Type'     => $base->getLang('Item Type'),
          'VTGL1'         => $tgl1,
          'VTGL2'         => $tgl2,
          'VBRG1'         => $brg1,
          'VBRG2'         => $brg2,
          'COMBOGK'       => $rs_gk->getMenu2('kode_gk',$kode_gk,false,false,0,"class='textbox' id='kode_gk'"),
          'COMBO_GROUP'   => $rs_group->getMenu2('fgid', $fgid, false, false, '', 'id="fgid" class="textbox" '),
          'COMBO_KELAS'   => $rs_kelas->getMenu2('hcid',$hcid,false, false,'', 'id="hcid" class="textbox" '),
          'COMBOKELBRG'   => $rs_kelbrg->getMenu2('kel_brg',$kel_brg,true, false,'', 'id="kel_brg" class="textbox" '),
          'KODE BARANG'   => $base->getLang('KODE BARANG'),
          'NAMA BARANG'   => $base->getLang('NAMA BARANG'),
          'BASE PRICE'    => $base->getLang('BASE PRICE'),
          'LOCAL SELLING PRICE' => $base->getLang('LOCAL SELLING PRICE')
    ));
    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_approval($base)/*{{{*/
  {
    $tpl  = &$base->_get_tpl('list_movement_approval_report.html');  
        
    $tgl1      = $this->get_var('tgl1');
    $tgl2      = $this->get_var('tgl2');
    $kodeGk    = $this->get_var('kodeGk');
    $keySearch = $this->get_var('keySearch');
    $nomorPR   = $this->get_var('nomorPR');
    $appType   = $this->get_var('appType');
    $appLevel  = $this->get_var('appLevel', 'Kepala Gudang');
    $kondisi1  = $this->get_var('kondisi1');
    $kondisi2  = $this->get_var('kondisi2');
    $kondisi3  = $this->get_var('kondisi3');
    $btnView   = trim($this->get_var('btnView'));
    $btnXls    = $this->get_var('xls');
    $approval_type = $this->get_var('approval_type','farmasi'); // [JPR: BARU BUAT BEDAIN ANTARA FARMASI DAN LOGISTIK]

    $sql = "(SELECT 'ALL' AS otoritas_d, -1 AS kode_otoritas_d)
            UNION ALL
            (SELECT otoritas_d,kode_otoritas_d 
             FROM mst_otoritas_d 
            --WHERE is_show='t' 
             ORDER BY LOWER(otoritas_d),kode_otoritas_d)";
    $rs  = $base->dbquery($sql);

    /*** [23092020] JPR: BARU MENYESUAIKAN APPROVALNYA **/
    if(strtolower($approval_type) == "farmasi") {
	$sqlcb_at = "SELECT 'Kains Farmasi' as name, '1' as val
UNION SELECT 'Asdir Pelayanan', '2'
UNION SELECT 'Kadiv Keuangan', '3'
UNION SELECT 'Direktur Ops', '4'";
    } else if(strtolower($approval_type) == "logistik") {
	$sqlcb_at = "SELECT 'Logistik' as name, '1' as val
UNION SELECT 'Kadiv Keuangan', '2'
UNION SELECT 'Direktur Operasional', '3'
UNION SELECT 'Direktur RS', '4'";
    } else {
	die('<b>Command Error:</b> Invalid Approval Type');
    }
    $exec_sqlcb_at = $base->dbQuery($sqlcb_at);
    $tpl->assign('CB_APPROVED_BY', $exec_sqlcb_at->GetMenu2('appLevel',$this->get_var('appLevel','1'),false,false,0,'class="textbox" ')); 
    $tpl->assign('APPROVAL_TYPE', $approval_type);

    $tpl->assign(array(
			'JUDUL_APPROVAL_REPORT'=>$base->getlang('LAPORAN PERSETUJUAN'),
            'Belum dibuat PO' => 'Belum dibuat PO',
            'Sudah dibuat PO' => 'Sudah dibuat PO', 
            'SID'           => MYSID,
            'tgl1'          => ($tgl1=='')?date('d-m-Y'):$tgl1,
            'tgl2'          => ($tgl2=='')?date('d-m-Y'):$tgl2,
			'VNAMA'			=> $keySearch,
            'VNOMORPR'      => $nomorPR,	
            'CB_RUANGAN'    => $rs->GetMenu2('kodeGk',$this->get_var('kodeGk', 'ALL'),false,false,0,'class="textbox" '),
            'VSELECT_APP'   => '',
            'VSELECT_PEN'   => '',
            'VSELECT_REJ'   => '',	
            'VSELECT_PR'    => '',
            'VSELECT_FM'    => '',
            'VSELECT_CEO'   => '',
            'VKONDISI1'     => '',
            'VKONDISI2'     => '',
            'VKONDISI3'     => ''
			));
    //return value tuk Approval Type
    if(($appType=='') OR ($appType=='Approved'))
    {
        $tpl->assign('VSELECT_APP',"checked='checked'");
        $app = 'a';
    }
    elseif($appType=='Pending')
    {
        $tpl->assign('VSELECT_PEN',"checked='checked'");
        $app = 'b';
    }    
    elseif($appType=='Rejected')
    {
        $tpl->assign('VSELECT_REJ',"checked='checked'");
        $app = 'c';
    }    
    //return value tuk Approval Level

 /* JPR: KONDISI INI GAK DI PAKAI LAGI YA LIHAT DIBAWAH KOMENAN INI UNTUK JELASNYA
    if(($appLevel=='') OR ($appLevel=='Purchasing Manager'))
    {
        $tpl->assign('VSELECT_PR',"checked='checked'");
        $level='1';
    }
    elseif($appLevel=='Kepala Gudang')
    {
        $tpl->assign('VSELECT_FM',"checked='checked'");
        $level='3';
    }
    elseif($appLevel=='Kepala Instalasi')
    {
        $tpl->assign('VSELECT_CEO',"checked='checked'");    
        $level='4';
    }
  */

	/* INI KONDISI BARUNYA */    
    $level = $this->get_var('appLevel', '1');
    
    //return value tuk kondisi1
    if($kondisi1=='selisih')
        $tpl->assign('VKONDISI1',"checked='checked'");
    if($kondisi2=='belumPO')
        $tpl->assign('VKONDISI2',"checked='checked'");
    if($kondisi3=='sudahPO')
        $tpl->assign('VKONDISI3',"checked='checked'");
            
   $tpl->assign("VLIST_REPORT",$this->sub_list_result($base,$tgl1,$tgl2,$kodeGk,$keySearch,$nomorPR,$appType,$app,$appLevel,$level,$kondisi1,$kondisi2,$kondisi3,$btnView,$btnXls, $approval_type),"template");         
   $this->tpl = $tpl;
  
  }/*}}}*/
  
  function sub_list_result($base,$tgl1,$tgl2,$kodeGk,$keySearch,$nomorPR,$appType,$app,$appLevel,$level,$kondisi1,$kondisi2,$kondisi3,$btnView,$btnXls, $approval_type = '')/*{{{*/
  {
    $tpl = &$base->_get_tpl('list_result_of_approval.html');
  //  $base->db->debug=true;
    //XLS ATAU HTML ?
    if ($btnXls == 'yes')
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=Report_Approval.xls');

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

    $tpl->defineDynamicBlock(array('row'));
    /*[JAPAR]: 23092020 KONDISI BARU */
	if($approval_type == "logistik") {
		switch($appLevel) {
			case 1:
				$titleNew = "Logistik";
				break;
			case 2: 
				$titleNew = "Kadiv Keuangan";
				break;
			case 3:
				$titleNew = "Direktur Operasional";
				break;
			case 4:
				$titleNew = "Direktur RS";
				break;
			default:
				$titleNew = "NO APPLEVEL SPECIFIED";
				break;
		}
	} else if($approval_type == "farmasi") {
		switch($appLevel) {
                        case 1:
                                $titleNew = "Kainst Farmasi";
                                break;
                        case 2:
                                $titleNew = "Asdir Pelayanan";
                                break;
                        case 3:
                                $titleNew = "Kadiv Keuangan";
                                break;
                        case 4:
                                $titleNew = "Direktur Ops";
                                break;
                        default:
                                $titleNew = "NO APPLEVEL SPECIFIED";
                                break;
                }
	}

    $tpl->assign(array(
            #'VjudulList'    =>$appType.' By '.$appLevel,
	    //'VjudulList'    =>'Laporan Persetujuan Kepala Gudang',
	    'VjudulList' => 'Laporan Persetujuan ['.$titleNew.']',
	    'VjudulTanggal' =>$tgl1.' - '.$tgl2,
            'VNO'           =>'',            
            'VNOPR'         =>'',
            'VNOPRD'        =>'',
            'VRUANGAN'      =>'',
            'VITEM'         =>'',
            'VTGLPR'        =>'',
            'VJML'          =>'',
            'VSATUAN'       =>'',
            'VHARGA'        =>'',
            'VSUBTOT'       =>'',
            'VSUPPLIER'     =>'',
            'VTGL_APP'      =>'',
            'VJML_APP'      =>'',
            'VSATUAN_APP'   =>'',
            'VHARGA_APP'    =>'',
            'VSUBTOT_APP'   =>'',
            'VSUPP_APP'     =>'',
            'VKET'          =>'',
            'PREVNEXT'      => ''
   ));
   $apidDType = $level.$app;
   
   if($tgl1!='')
       $tgl1 = date('Y-m-d',strtotime($tgl1));
   if($tgl2!='')
       $tgl2 = date('Y-m-d',strtotime($tgl2));
   
   $addSql = '';
   if (($btnView=='View') OR ($btnXls == 'yes'))
        {
            if ($level!='')
            {
                $addSql .= " approval_type=$level";
            }
            if ($tgl1 != '' && $tgl2 != '')
            {
                $addSql .= " AND (DATE(a.approval_date) BETWEEN '$tgl1' AND '$tgl2')";
            }
            elseif ($tgl1 != '')
            {
                $addSql .= " AND DATE(a.approval_date) = '$tgl1'";
            }
            if ($keySearch != '')
            {
                $addSql .= " AND (LOWER(d.nama_brg) LIKE lower('%".$keySearch."%'))";
            }
            if($kodeGk!='-1')
            {
                $addSql .= " AND c.kode_gk_ruangan = $kodeGk";
            }
            if($kondisi1!='')
            {
                $addSql .= " AND c.jumlah <>c.jumlah_app";
            }
            if($apidDType!='')
            {
                $addSql .= " AND c.apidd_app_type ='$apidDType'";
            }
            if($nomorPR!='')
            {
                $addSql .= " AND a.nomorpr =TRIM('$nomorPR')";
            }
            
            if(($kondisi2!='') AND ($kondisi3==''))
            {
                $addSql .= " AND c.nomorpr_d NOT IN (
                               (SELECT nomorpr_d FROM spb_gudang_besar_d WHERE nomorpr_d=c.nomorpr_d))";
            }
            
            if(($kondisi3!='') AND ($kondisi2==''))
            {
                $addSql .= " AND c.nomorpr_d IN (
                               (SELECT nomorpr_d FROM spb_gudang_besar_d WHERE nomorpr_d=c.nomorpr_d))";
            }
            
            if($app=='b')
            {
                $addSql2="";
            }
            else
            {
                $addSql2="a.is_proccesed_all='t' AND ";
	    }

	    //JPR: NAH INI LANJUTAN DARI FUNCTION DIATAS (KONDISI BARUNYA)
	    if($approval_type == "logistik") {
		  //  $sql_at = " AND b.is_log = 't'";
			$sql_at = " AND d.kode_brg IN (SELECT x.kode_brg FROM mst_barang x, mst_golongan y WHERE y.kode_golongan=x.kode_golbrg AND y.is_log='t')";
	    } else if($approval_type == "farmasi") {
		    $sql_at = " AND b.is_farmasi = 't'";
	    }
            $sql ="SELECT a.nomorpr, a.approval_date, b.tgl_spbgk, c.*, d.nama_brg, e.nama_supp, f.otoritas_d AS ruangan, g.kode_supp AS kode_supp_pr
                   FROM approval_proses a
                       INNER JOIN spb_gudang_kecil b ON b.kode_spbgk = a.nomorpr
                       INNER JOIN approval_proses_d c ON c.apid = a.apid
                       INNER JOIN mst_barang d ON d.kode_brg = c.kode_brg
                       INNER JOIN spb_gudang_kecil_d g ON (g.kode_spbgk=b.kode_spbgk AND g.kode_spbgk_d = c.nomorpr_d )
                       LEFT JOIN mst_supplier e ON e.kode_supp = c.kode_supp_app
                       LEFT JOIN mst_otoritas_d f ON f.kode_otoritas_d = c.kode_gk_ruangan
                   WHERE {$addSql2} {$addSql} {$sql_at}";
            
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
            $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
            if ($btnXls == 'yes')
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
                $tpl->assign('row',"<tr><td colspan='16'>".$base->getLang('Data tidak ditemukan')."</td></tr>"); 
            
            //$no=1*$arr['row']*20;
            $kode = "";
            while(!$rs->EOF)
			{
			     //$no++;
                 
                 if($kode!=$rs->fields['nomorpr'])
                 {
                    $tpl->AssignDynamic('row', array(
                        'VNOPR'       => $rs->fields['nomorpr'],  
						'VTGLPR'      => date('d-M-Y',strtotime($rs->fields['tgl_spbgk'])),
                        'VRUANGAN'    => $rs->fields['ruangan'],
                        'VTGL_APP'    => date('d-M-Y',strtotime($rs->fields['approval_date']))
                     ));
                 }
                 else
                 {
                    $tpl->AssignDynamic('row', array(
                        'VNOPR'       => "",  
						'VTGLPR'      => "",
                        'VRUANGAN'    => "",
                        'VTGL_APP'    => ""
                     ));
                 }
  	             $tpl->AssignDynamic('row', array(
                        //'VNO'         =>$no,
						'VNOPRD'      => $rs->fields['nomorpr_d'],
                        'VITEM'       => $rs->fields['nama_brg'], 
                        'VJML'        => $rs->fields['jumlah'],
                        'VSATUAN'     => $rs->fields['satuan'],
                        'VHARGA'      => $rs->fields['harga'],
                        'VSUBTOT'     => $rs->fields['subtotal'],
                        'VSUPPLIER'   => $base->dbGetOne("SELECT nama_supp FROM mst_supplier WHERE kode_supp='{$rs->fields['kode_supp_pr']}'"), //$base->dbGetOne("SELECT nama_supp FROM mst_supplier WHERE kode_supp='{$rs->fields['kode_supp']}'"), 
                        'VJML_APP'    => $rs->fields['jumlah_app'],
                        'VSATUAN_APP' => $rs->fields['satuan_app'],
                        'VHARGA_APP'  => $rs->fields['harga_app'],
                        'VSUBTOT_APP' => $rs->fields['subtotal_app'],
                        'VSUPP_APP'   => $rs->fields['nama_supp'],
                        'VKET'        => $rs->fields['keterangan_detail_pr']
                       )); 
                $kode=$rs->fields['nomorpr'];
                $tpl->parseConcatDynamic('row');
		        $rs->moveNext();
			} 
        }
   
   if ($btnXls == 'yes')
   {
      $newtpl->assign('ONE',$tpl,'template');
      $newtpl->parseConcat();
      $newtpl->assign('ONE','</body></html>');
      $newtpl->parseConcat();
      $newtpl->echoParsedPage();
      exit;
   }
   else   
      return $tpl;
  }/*}}}*/ 
	
  function sub_movement_pr($base)/*{{{*/
  {
    $tpl  = &$base->_get_tpl('list_movement_pr_report.html');  
        
    $tgl1      = $this->get_var('tgl1');
    $tgl2      = $this->get_var('tgl2');
    $kodeGk     = $this->get_var('kodeGk');
    $keySearch = $this->get_var('keySearch');
    $nomorPR   = $this->get_var('nomorPR');
    $appType   = $this->get_var('appType');
    $appLevel  = $this->get_var('appLevel');
    $kondisi1  = $this->get_var('kondisi1');
    $btnView   = trim($this->get_var('btnView'));
    $btnXls    = $this->get_var('xls');
    
    $sql = "(SELECT 'ALL' AS otoritas_d, -1 AS kode_otoritas_d)
            UNION ALL
            (SELECT otoritas_d,kode_otoritas_d 
             FROM mst_otoritas_d 
            --WHERE is_show='t' 
             ORDER BY LOWER(otoritas_d),kode_otoritas_d)";
    $rs  = $base->dbquery($sql);
    
    $tpl->assign(array(
			'JUDUL_APPROVAL_REPORT'=>$base->getlang('LAPORAN PERMINTAAN PEMBELIAN'),
            'SID'           => MYSID,
            'tgl1'          => ($tgl1=='')?date('d-m-Y'):$tgl1,
            'tgl2'          => ($tgl2=='')?date('d-m-Y'):$tgl2,
			'VNAMA'			=> $keySearch,
            'VNOMORPR'      => $nomorPR,	
            'CB_RUANGAN'    => $rs->GetMenu2('kodeGk',$this->get_var('kodeGk', 'ALL'),false,false,0,'class="textbox" '),
            'VSELECT_APP'   => '',
            'VSELECT_PEN'   => '',
            'VSELECT_REJ'   => '',	
            'VSELECT_PR'    => '',
            'VSELECT_FM'    => '',
            'VSELECT_CEO'   => '',
            'VKONDISI1'     => ''
			));
    //return value tuk Approval Type
    if(($appType=='') OR ($appType=='Approved'))
    {
        $tpl->assign('VSELECT_APP',"checked='checked'");
        $app = 'a';
    }
    elseif($appType=='Pending')
    {
        $tpl->assign('VSELECT_PEN',"checked='checked'");
        $app = 'b';
    }    
    elseif($appType=='Rejected')
    {
        $tpl->assign('VSELECT_REJ',"checked='checked'");
        $app = 'c';
    }    
    //return value tuk Approval Level
    if(($appLevel=='') OR ($appLevel=='Purchasing Manager'))
    {
        $tpl->assign('VSELECT_PR',"checked='checked'");
        $level='1';
    }
    elseif($appLevel=='Finance Manager')
    {
        $tpl->assign('VSELECT_FM',"checked='checked'");
        $level='3';
    }
    elseif($appLevel=='C E O')
    {
        $tpl->assign('VSELECT_CEO',"checked='checked'");    
        $level='4';
    }
    //return value tuk kondisi1
    if($kondisi1=='selisih')
        $tpl->assign('VKONDISI1',"checked='checked'");
            
   $tpl->assign("VLIST_REPORT",$this->sub_list_resultPR($base,$tgl1,$tgl2,$kodeGk,$keySearch,$nomorPR,$btnView,$btnXls),"template");         
   $this->tpl = $tpl;
  
  }/*}}}*/ 
    
  function sub_list_resultPR($base,$tgl1,$tgl2,$kodeGk,$keySearch,$nomorPR,$btnView,$btnXls)/*{{{*/
  {
    $tpl = &$base->_get_tpl('list_result_of_pr.html');
    
    //XLS ATAU HTML ?
    if ($btnXls == 'yes')
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=Report_PR.xls');
      
      $tpl->defineDynamicBlock('hide_in_xls');
      $tpl->Assign('hide_in_xls','');  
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

    $tpl->defineDynamicBlock(array('row'));
    
    $tpl->assign(array(
            'VjudulList'    => $appType.' By '.$appLevel,
            'VjudulTanggal' => $tgl1.' - '.$tgl2,
            'VNO'           => '',            
            'VNOPR'         => '',
            'VNOPRD'        => '',
            'VRUANGAN'      => '',
            'VITEM'         => '',
            'VTGLPR'        => '',
            'VSTAT_PM'      => '',
            'VLAMA_PM'      => '',
            'VTGL_PM'       => '',
            'VSTAT_TE'      => '',
            'VLAMA_TE'      => '',
            'VTGL_TE'       => '',
            'VSTAT_FM'      => '',
            'VLAMA_FM'      => '',
            'VTGL_FM'       => '',  
            'VSTAT_CEO'     => '',
            'VLAMA_CEO'     => '',
            'VTGL_CEO'      => '',
            'PREVNEXT'      => ''
   ));
   $apidDType = $level.$app;
   
   if($tgl1!='')
       $tgl1 = date('Y-m-d',strtotime($tgl1));
   if($tgl2!='')
       $tgl2 = date('Y-m-d',strtotime($tgl2));
   
   $addSql = '';
   if (($btnView=='View') OR ($btnXls == 'yes'))
        {
            if ($keySearch != '')
            {
                $keySearch = trim($keySearch);
                $addSql .= " AND LOWER(f.nama_brg) LIKE LOWER('%".$keySearch."%')";
            }
            if ($tgl1 != '' && $tgl2 != '')
            {
                $addSql .= " AND (DATE(c.tgl_spbgk) BETWEEN '$tgl1' AND '$tgl2')";
            }
            elseif ($tgl1 != '')
            {
                $addSql .= " AND DATE(c.tgl_spbgk) = '$tgl1'";
            }
            if($kodeGk!='-1')
            {
                $addSql .= " AND a.kode_gk_ruangan = $kodeGk";
            }
            if($nomorPR!='')
            {
                $addSql .= " AND a.kode_spbgk =TRIM('$nomorPR')";
            }
            
            $sql = "SELECT a.kode_spbgk_d, a.kode_spbgk,a.kode_gk_ruangan, c.tgl_spbgk, a.kode_brg, e.otoritas_d AS nama_ruang, f.nama_brg,
                            MAX(CASE WHEN d.approval_type=1 THEN date(d.approval_date) END) AS tgl_pm,
                            MAX(CASE WHEN d.approval_type=2 THEN date(d.approval_date) END) AS tgl_te,
                            MAX(CASE WHEN d.approval_type=3 THEN date(d.approval_date) END) AS tgl_fm,
                            MAX(CASE WHEN d.approval_type=4 THEN date(d.approval_date) END) AS tgl_ceo,
                            MAX(CASE  
                                     WHEN b.apidd_app_type='1a' AND d.is_proccesed_all='t' THEN 'approved' 
                                	 WHEN b.apidd_app_type='1b' THEN 'pending'
                                     WHEN b.apidd_app_type='1c' AND d.is_proccesed_all='t' THEN 'rejected'
                                     WHEN substr(b.apidd_app_type,1,1)='1' AND d.is_proccesed_all='f' THEN 'processed'
                                END) AS status_pm,
                            MAX(CASE  
                                     WHEN b.apidd_app_type='2a' AND d.is_proccesed_all='t' THEN 'approved' 
                                	 WHEN b.apidd_app_type='2b' THEN 'pending'
                                     WHEN b.apidd_app_type='2c' AND d.is_proccesed_all='t' THEN 'rejected'
                                     WHEN substr(b.apidd_app_type,1,1)='2' AND d.is_proccesed_all='f' THEN 'processed'
                                END) AS status_te,    
                            MAX(CASE  
                                     WHEN b.apidd_app_type='3a' AND d.is_proccesed_all='t' THEN 'approved' 
                                	 WHEN b.apidd_app_type='3b' THEN 'pending'
                                     WHEN b.apidd_app_type='3c' AND d.is_proccesed_all='t' THEN 'rejected'
                                     WHEN substr(b.apidd_app_type,1,1)='3' AND d.is_proccesed_all='f' THEN 'processed'
                                END) AS status_fm,
                            MAX(CASE  
                                     WHEN b.apidd_app_type='4a' AND d.is_proccesed_all='t' THEN 'approved' 
                                	 WHEN b.apidd_app_type='4b' THEN 'pending'
                                     WHEN b.apidd_app_type='4c' AND d.is_proccesed_all='t' THEN 'rejected'
                                     WHEN substr(b.apidd_app_type,1,1)='4' AND d.is_proccesed_all='f' THEN 'processed'
                                END) AS status_ceo
                    FROM spb_gudang_kecil_d a
                    LEFT JOIN approval_proses_d b ON (b.nomorpr_d = a.kode_spbgk_d)
                    INNER JOIN spb_gudang_kecil c ON (c.kode_spbgk = a.kode_spbgk AND c.is_purchase='t') 
                    LEFT JOIN approval_proses d ON (d.nomorpr = c.kode_spbgk AND b.apid=d.apid)
                    LEFT JOIN mst_otoritas_d e ON (e.kode_otoritas_d=a.kode_gk_ruangan)
                    INNER JOIN mst_barang f ON f.kode_brg = a.kode_brg
                    WHERE 1=1 {$addSql}
                    GROUP BY a.kode_spbgk_d, a.kode_spbgk, a.kode_gk_ruangan,  a.kode_brg, c.tgl_spbgk,e.otoritas_d,  f.nama_brg
                    ORDER BY c.tgl_spbgk DESC";
              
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
            $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
            if ($btnXls == 'yes')
            {
              $rs = $base->dbquery($sql); //ngga ada paging
              $unprocessed = "(Unprocessed)";
              $processed   = "(Processed)";
              $approved    = "(Approved)";
              $pending     = "(Pending)";
              $rejected    = "(Rejected)";
            }
            else
            {
              $rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
              $unprocessed = "<img src='images/not_processed.gif' border='0' title='Unprocessed' />";
              $processed   = "<img src='images/icon/processed.gif' border='0' title='Processed' />";
              $approved    = "<img src='images/icon/approved.gif' border='0' title='Approved' />";
              $pending     = "<img src='images/icon/pending.gif' border='0' title='Pending' />";
              $rejected    = "<img src='images/icon/rejected.gif' border='0' title='Rejected' />";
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
                $tpl->assign('row',"<tr><td colspan='16'>".$base->getLang('Data tidak ditemukan')."</td></tr>"); 
            
            $kode ="";
            while(!$rs->EOF)
			{
                 $tgl_spbgk = strtotime($rs->fields['tgl_spbgk']);	
                 $tglPM     = '-';
                 $tglTE     = '-';
                 $tglFM     = '-';
                 $tglCEO    = '-';
                 $lamaPM    = '-';
                 $lamaTE    = '-';
                 $lamaFM    = '-';
                 $lamaCEO   = '-';
                 $statusPM  = $unprocessed;
                 $statusTE  = $unprocessed;
                 $statusFM  = $unprocessed;
                 $statusCEO = $unprocessed;
                 
                 if ($rs->fields['tgl_pm']!='')
                 {
                     $tglPM  = strtotime($rs->fields['tgl_pm']);
                     $lamaPM = abs(ceil(($tglPM - $tgl_spbgk) / 86400));
                     $tglPM  = date('d-m-Y',$tglPM);
                     
                     if($rs->fields['status_pm']=='approved')
                        $statusPM = $approved;
                     elseif($rs->fields['status_pm']=='pending')
                        $statusPM = $pending;
                     elseif($rs->fields['status_pm']=='rejected')
                        $statusPM = $rejected;
                     elseif($rs->fields['status_pm']=='processed')
                        $statusPM = $processed;
                 }
                 if ($rs->fields['tgl_te']!='')
                 {
                     $tglTE  = strtotime($rs->fields['tgl_te']);
                     if ($rs->fields['tgl_pm']!='')
                     {
                         $tglPM  = strtotime($rs->fields['tgl_pm']);
                         $lamaTE = abs(ceil(($tglTE - $tglPM) / 86400));
                         $tglTE  = date('d-m-Y',$tglTE);
                         $tglPM  = date('d-m-Y',$tglPM);
                         
                         if($rs->fields['status_te']=='approved')
                            $statusTE = $approved;
                            
                         elseif($rs->fields['status_te']=='pending')
                            $statusTE = $pending;
                            
                         elseif($rs->fields['status_te']=='rejected')
                            $statusTE = $rejected;
                            
                         elseif($rs->fields['status_te']=='processed')
                            $statusTE = $processed;
                     }
                 }
                 if ($rs->fields['tgl_fm']!='')
                 {
                     $tglFM  = strtotime($rs->fields['tgl_fm']);
                     if ($rs->fields['tgl_te']!='')
                     {
                         $tglTE  = strtotime($rs->fields['tgl_te']);
                         $lamaFM = abs(ceil(($tglFM - $tglTE) / 86400));
                         $tglFM  = date('d-m-Y',$tglFM);
                         $tglTE  = date('d-m-Y',$tglTE);
                         
                     }elseif ($rs->fields['tgl_pm']!='')
                     {
                         $tglPM  = strtotime($rs->fields['tgl_pm']); 
                         $lamaFM = abs(ceil(($tglFM - $tglPM) / 86400));
                         $tglFM  = date('d-m-Y',$tglFM);
                         $tglPM  = date('d-m-Y',$tglPM);
                     }
                     
                     if($rs->fields['status_fm']=='approved')
                        $statusFM = $approved;
                        
                     elseif($rs->fields['status_fm']=='pending')
                        $statusFM = $pending;
                        
                     elseif($rs->fields['status_fm']=='rejected')
                        $statusFM = $rejected;
                        
                     elseif($rs->fields['status_fm']=='processed')
                        $statusFM = $processed;
                 }
                 if ($rs->fields['tgl_ceo']!='')
                 {
                     $tglCEO  = strtotime($rs->fields['tgl_ceo']);
                     if ($rs->fields['tgl_fm']!='')
                     {
                         $tglFM  = strtotime($rs->fields['tgl_fm']);
                         $lamaCEO = abs(ceil(($tglCEO - $tglFM) / 86400));
                         $tglCEO  = date('d-m-Y',$tglCEO);
                         $tglFM  = date('d-m-Y',$tglFM);
                         
                     }elseif ($rs->fields['tgl_te']!='')
                     {
                         $tglTE  = strtotime($rs->fields['tgl_te']);
                         $lamaCEO = abs(ceil(($tglCEO - $tglTE) / 86400));
                         $tglCEO  = date('d-m-Y',$tglCEO);
                         $tglTE  = date('d-m-Y',$tglTE);
                         
                     }elseif ($rs->fields['tgl_pm']!='')
                     {
                         $tglPM  = strtotime($rs->fields['tgl_pm']);
                         $lamaCEO = abs(ceil(($tglCEO - $tglPM) / 86400));
                         
                         $tglCEO  = date('d-m-Y',$tglCEO);  
                         $tglPM  = date('d-m-Y',$tglPM);
                         
                     }
                     
                     if($rs->fields['status_ceo']=='approved')
                        $statusCEO = $approved;
                        
                     elseif($rs->fields['status_ceo']=='pending')
                        $statusCEO = $pending;
                        
                     elseif($rs->fields['status_ceo']=='rejected')
                        $statusCEO = $rejected;
                        
                     elseif($rs->fields['status_ceo']=='processed')
                        $statusCEO = $processed;
                 }
                 		 
			     //$no++;
                 
                 if($kode!=$rs->fields['kode_spbgk'])
                 {
                    $tpl->AssignDynamic('row', array( 
						'VNOPRD'      =>$rs->fields['kode_spbgk'],
                        'VRUANGAN'    =>$rs->fields['nama_ruang'],
                        'VTGLPR'      =>date('d-m-Y',$tgl_spbgk)
                        ));
                 }
                 else
                 {
                    $tpl->AssignDynamic('row', array( 
						'VNOPRD'      =>"",
                        'VRUANGAN'    =>"",
                        'VTGLPR'      =>""
                        ));
                 }
  	             $tpl->AssignDynamic('row', array(
                        //'VNO'         =>$no,  
                        'VITEM'       => $rs->fields['nama_brg'],
                        'VSTAT_PM'    => $statusPM, 
                        'VLAMA_PM'    => $lamaPM,
                        'VTGL_PM'     => $tglPM,
                        'VSTAT_TE'    => $statusTE,
                        'VLAMA_TE'    => $lamaTE,
                        'VTGL_TE'     => $tglTE,
                        'VSTAT_FM'    => $statusFM,
                        'VLAMA_FM'    => $lamaFM,
                        'VTGL_FM'     => $tglFM,  
                        'VSTAT_CEO'    => $statusCEO,
                        'VLAMA_CEO'   => $lamaCEO,
                        'VTGL_CEO'    => $tglCEO,
                        
                       )); 
                       
                $kode = $rs->fields['kode_spbgk'];       
                $tpl->parseConcatDynamic('row');
		        $rs->moveNext();
			} 
        }
   
   if ($btnXls == 'yes')
   {
      $newtpl->assign('ONE',$tpl,'template');
      $newtpl->parseConcat();
      $newtpl->assign('ONE','</body></html>');
      $newtpl->parseConcat();
      $newtpl->echoParsedPage();
      exit;
   }else   
   return $tpl;
  }/*}}}*/ 
    
  function sub_report_cancel_po($base) /*{{{*/
  {
    //$base->db->debug = true;

    $tpl = $base->_get_tpl('report_cancel_po.html');
    $xls = $this->get_var('xls');
    if ($xls == 'yes')
    {
      $tpl->defineDynamicBlock(array('row','hide_in_xls'));
      $tpl->Assign('hide_in_xls','');
      
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=report_list_cancel_po.xls');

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
    
    $tgl1 = $this->get_var('tgl1',date('01-m-Y'));
    $tgl2 = $this->get_var('tgl2',date('d-m-Y')); 
    $key  = trim($this->get_var('key'));
    
    $tpl->assign(array(
          'TITLE'       => $base->getLang('LAPORAN SURAT PESANAN YANG DITUNDA'),
          'Search'      => $base->getLang('Cari'),
          'Tanggal'     => $base->getlang('Tanggal'),
          'Jam'         => $base->getLang('Jam'),
          'User'        => $base->getLang('User'),
          'Description' => $base->getLang('Description'),
          'Nama Barang' => $base->getLang('Nama Barang'),
          'Satuan'      => $base->getLang('Satuan'),
          'VTGL1'       => $tgl1,
          'VTGL2'       => $tgl2,
          'VKEY'        => $key
    ));
    
    if($key!='')
    {
        $addSQL = " AND (UPPER(a.kode_spbgb) LIKE UPPER('%$key%') OR LOWER(a.petugas_peminta) LIKE LOWER('%$key%') OR LOWER(c.nama_supp) LIKE LOWER('%$key%')) ";
    }
    else
    {
        $addSQL = "";
    }

    $addSQL .= " AND DATE(a.tgl_spbgb) BETWEEN '".$tgl1."' AND '".$tgl2."' ";
    
    $sql = "SELECT a.po_id, a.kode_spbgb, a.tgl_spbgb, a.modify_time, a.petugas_peminta, a.note_revisi AS keterangan, c.nama_supp, d.nama_brg, b.kode_satuan, b.banyak
            FROM spb_gudang_besar_backup a 
            INNER JOIN spb_gudang_besar_d_backup b  ON(a.po_id=b.po_id AND a.revno=b.revno)
            INNER JOIN mst_supplier c ON(a.kode_supp=c.kode_supp) 
            INNER JOIN mst_barang d ON(d.kode_brg=b.kode_brg)
            WHERE a.kode_spbgb LIKE '%CNL%' {$addSQL} 
            ORDER BY a.modify_time";
            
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
    $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
    if ($xls == 'yes')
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
    
    if($rs->EOF)
    {
        $tpl->assign('row',"<tr><td colspan='9'>".$base->getLang('Tidak ada data')."</td></tr>");
    }
    
    $po_id ="";
    while(!$rs->EOF)
    {
        if($po_id==$rs->fields['po_id'])
        {
            $tpl->assignDynamic('row',array(
                  'VKODE_PO'  => "",
                  'VTGL'      => "",
                  'VJAM'      => "",
                  'VUSER'     => "",
                  'VDESC'     => "",
                  'VPBF'      => "",
                  'VNAMA_BRG' => $rs->fields['nama_brg'],
                  'VSATUAN'   => $rs->fields['kode_satuan'],
                  'VQTY'      => $rs->fields['banyak']
            ));
        }
        else
        {
            $tpl->assignDynamic('row',array(
                  'VKODE_PO'  => $rs->fields['kode_spbgb'],
                  'VTGL'      => date('d-m-Y',strtotime($rs->fields['tgl_spbgb'])),
                  'VJAM'      => date('H:i:s',strtotime($rs->fields['modify_time'])),
                  'VUSER'     => $rs->fields['petugas_peminta'],
                  'VDESC'     => $rs->fields['keterangan'],
                  'VPBF'      => $rs->fields['nama_supp'],
                  'VNAMA_BRG' => $rs->fields['nama_brg'],
                  'VSATUAN'   => $rs->fields['kode_satuan'],
                  'VQTY'      => $rs->fields['banyak']
            
            ));
        }
        
        $po_id=$rs->fields['po_id'];
        $tpl->parseConcatDynamic('row');
        $rs->movenext();
    }
    
    if ($xls == 'yes')
    {
      $newtpl->assign('ONE',$tpl,'template');
      $newtpl->parseConcat();
      $newtpl->assign('ONE','</body></html>');
      $newtpl->parseConcat();
      $newtpl->echoParsedPage();
      exit;
    }
    
    $this->tpl = $tpl;
  } /*}}}*/ 
    
  function sub_pemakaian_barang ($base)/*{{{*/
  {
    $tpl  = &$base->_get_tpl('pemakaian_barang.html');
     $d = new dateparse;
    $sql = "SELECT otoritas_d AS nama_ruang, kode_otoritas_d AS kode_ruang 
            FROM mst_otoritas_d 
            ORDER BY LOWER(otoritas_d),otoritas_d";
    $rsKodeGK  = $base->dbquery($sql);
    
    $sql = "SELECT name_formal, did 
            FROM department 
            WHERE dept_type IN('0','1')";
    $rsKodePoli  = $base->dbquery($sql);

	$sql = "SELECT golongan,kode_golongan 
			FROM mst_golongan 
			ORDER BY golongan";
	$rsKodeGol = $base->dbquery($sql);
	
	$sql = "SELECT bentuk,kode_bentuk FROM mst_bentuk ORDER BY bentuk";
	$rsmaterial = $base->dbquery($sql);
	$jam_sel='';
    for($i=0;$i<=24;$i++){
        $jam_sel .= "<option value=\"$i\">$i</option>";
    }
	
	
    $tpl->assign(array(
            'JUDUL_PEMAKAIAN BARANG' => $base->getlang('Laporan Pemakaian Obat/Alkes'),
            'tgl1'                   => ($this->get_var('tgl1')=='')?date('d-m-Y'):$this->get_var('tgl1'),
            'tgl2'                   => ($this->get_var('tgl2')=='')?date('d-m-Y'):$this->get_var('tgl2'),
            'VITEM'                  => $this->get_var('item'),
            'CB_RUANGAN'             => $rsKodeGK->GetMenu2('kodeGk',$this->get_var('kodeGk', 'ALL'),true,false,0,'class="textbox" id="kodeGk"'),
            'CB_POLI'                => $rsKodePoli->GetMenu2('kodePoli',$this->get_var('kodePoli', 'ALL'),true,false,0,'class="textbox" id="kodePoli"'),
            'CB_GOL'                 => $rsKodeGol->GetMenu2('kodeGol',$this->get_var('kodeGol', 'ALL'),true,false,0,'class="textbox" id="kodeGol"'),
            'SID'                    => MYSID,
			'CB_MAT'				 => $rsmaterial->GetMenu2('kode_bentuk',$this->get_var('kode_bentuk', 'ALL'),false,false,0,'class="textbox" id="kode_bentuk"'),
			
			'OPT_HOUR' 			=> $d->get_combo_option_hour(),
			'OPT_HOUR_E' 		=> $jam_sel,
			'OPT_MINUTE_S'  	=> $d->get_combo_option_minute(0),
			'OPT_MINUTE_E'  	=> $d->get_combo_option_minute(0),
            ));
    
    $this->tpl = $tpl;
    
  }/*}}}*/
  
  function sub_print_pemakaian_obat($base) /*{{{*/
  {
    //$base->db->debug = true;
    $jenis_laporan = $this->get_var('jenis_laporan');
         
		if($jenis_laporan!='5')
		 {
			 $tpl = $base->_get_tpl('print_pemakaian_obat.html');
			 $tpl->defineDynamicBlock('list');
		 }
		
		 else
		  {
			$tpl = $base->_get_tpl('print_pemakaian_obat_tuslah.html');
			$tpl1 =& $tpl->defineDynamicBlock('row_h');
			$tpl2 =& $tpl1->defineDynamicBlock('list');
		
		 }
		 
       
        
        if ($this->get_var('xls') == 'yes')
        {
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename=laporan_pemakaian_obat.xls');
          
          $tpl->defineDynamicBlock(array('list','xls'));
          $tpl->Assign('xls','');  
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
        
        $tgl1          = $this->get_var('tgl1');
        $tgl2          = $this->get_var('tgl2');  
       
        $kodeGk        = $this->get_var('kodeGk');
        $asal_pasien   = $this->get_var('asal_pasien');
        $item          = $this->get_var('item');
        $pasien        = $this->get_var('pasien');
        $no_rm         = $this->get_var('no_rm');
        $noreg         = $this->get_var('noreg');
        $kodePoli      = $this->get_var('kodePoli');
        $kodeGol       = $this->get_var('kodeGol');
        $generik       = $this->get_var('generik');

        $addSQL="";
#echo 'kodegol='.$kodeGol;
        /*if ($generik == 1)
        {
          $gen = 'Generik dan Non Generik';
        }
        elseif ($generik == 2)
        {
          $gen = 'Non Generik';
          $addSQL=" AND coalesce(d.generik,'N')='N'";
        }
        elseif($generik == 3)
        {
          $gen = 'Generik';
          $addSQL=" AND d.generik='Y'";
        }*/
        
        $tpl->assign(array(
                        'VTGL'         =>'',                        
                        'VDEPARTEMENT' =>'',
                        'VUSER' =>'',
						'VRUANG'=>'',
                        'VNAMA_ITEM'   =>'',
                        'VJML'         =>'',
                        'VSUBTOTAL'    =>'',
                        'VSATUAN'      =>'',
                        'VNORM'        =>'',
                        'VNAMA_PASIEN' =>'',
                        'VNAMA_DOK'    =>'',
                        'VNO_RESEP'    =>'',
        )); 
        
        $tjenisLap = '';
        if($jenis_laporan=='3')
        {
			$tjenisLap = 'Poliklinik';
		}
		elseif($jenis_laporan=='4')
		{
			$tjenisLap = 'Golongan';
		}
		else
		{
			$tjenisLap = 'Gudang';//'Departemen';
		}
        
        $tpl->assign(array(
            'TANGGAL_LENGKAP' => date('d F Y'),
            'KOTA'            => $base->dbGetOne("SELECT data FROM configs WHERE confname='city'"),
            'JABATAN'         => $base->dbGetOne("SELECT data FROM configs WHERE confname='jab_01'"),
            'NAME'            => $base->dbGetOne("SELECT data FROM configs WHERE confname='nama_01'"),
            'NIP'             => $base->dbGetOne("SELECT data FROM configs WHERE confname='nip_01'"),
            'VTGL1'           => $tgl1,
            'VTGL2'           => $tgl2, 
            'VJENIS_LAP'      => $jenis_laporan, 
            'VKODEGK'         => $kodeGk,
            'VASAL_PASIEN'    => $asal_pasien,
            'VITEM'           => $item,
            'VPASIEN'         => $pasien,
            'VNO_RM'          => $no_rm,
            'VKODE_POLI'      => $kodePoli,
            'VKODE_GOL'      => $kodeGol,
            'DEPT'            => $tjenisLap,//($jenis_laporan=='3')?'Poliklinik':'Departemen',
			'RUANG'			 =>'Departemen',	
            'USER'            => $base->getLang('User'),
            'TITLE'           => '' ,
            'GEN'             => $gen,
        ));
        
        
      #  $addJOIN  = "INNER JOIN regpatient g ON g.regpid = b.noreg
      #               INNER JOIN department h ON h.did = g.current_dept_nr";

      #  $addField = ", h.name_formal AS poliklinik";
       
        if($jenis_laporan=='1' || $jenis_laporan=='5')
        {
            if($kodeGk!='')
            {
                $addSQL .= " AND a.kode_gk='$kodeGk'"; // ini yang ke gl_trans
               // $addSQL .= " AND b.kode_gk='$kodeGk'"; // ini yang ke transaksi
                $tpl->assign('TITLE','Gudang '.$this->get_var('dept'));
            }
            else
            {
                $tpl->assign('TITLE','Semua Gudang');
            }
            if($asal_pasien=='1')
            {
                $addJOIN  = "";
                $addField = "";
				$Asalpasien="";
            }
            if($asal_pasien=='2')
            {
                //$addSQL .= " AND g.is_inpatient=false";
                $addSQL .= " AND upper(b.asal_pasien)='RAWAT JALAN'";
				$Asalpasien="Asal Pasien Rawat Jalan";
            }
            elseif($asal_pasien=='3')
            {
                //$addSQL .= " AND g.is_inpatient=true";
                $addSQL .= " AND upper(b.asal_pasien)='RAWAT INAP'";
				$Asalpasien="Asal Pasien Rawat Inap";
            }
            elseif($asal_pasien=='4')
            {
                //$addSQL  .= " AND a.regpid ISNULL";
                $addSQL  .= " AND upper(b.asal_pasien)='OTC'";
				$Asalpasien="Asal Pasien OTC";
                $addJOIN  = "";
                $addField = "";
            }
            
            if($item!='')
            {
                $addSQL .= " AND LOWER(d.nama_brg) LIKE lower('%".$item."%')";
            }
			
			
        }
        elseif($jenis_laporan=='2') //Laporan Pemakaian Obat Per Pasien
        {
            if($pasien!='')
            {
                //$addSQL .= " AND LOWER(d.name_real) LIKE lower('%".$pasien."%')";
                $addSQL .= " AND LOWER(b.nama_pasien) LIKE lower('%".$pasien."%')";
            }
            if($no_rm!='')
            {
                //$addSQL .= " AND a.other_id=$no_rm";
                $addSQL .= " AND b.norm=$no_rm";
            }
            if($noreg!='')
            {
                //$addSQL .= " AND a.other_id=$no_rm";
                $addSQL .= " AND b.noreg=$noreg";
            }
        }
        elseif($jenis_laporan=='3') /// per poli
        {
            if($kodePoli!='')
            {
                $addSQLPoli .= " AND f.did=$kodePoli";
                $tpl->assign('TITLE','Poliklinik '.$this->get_var('poli'));
            }
            else
            {
                $tpl->assign('TITLE','Semua Poliklinik');
            }
            if($item!='')
            {
                $addSQL .= " AND LOWER(d.nama_brg) LIKE lower('%".$item."%')";
            }
        }
        elseif($jenis_laporan=='4')
        {
		   $addJOIN  = " LEFT JOIN mst_golongan p ON d.kode_golbrg = p.kode_golongan ";
                          
			$addField = ", p.golongan";
            
            if($kodeGol!='')
            {
                $addSQL .= " AND d.kode_golbrg='$kodeGol'";
                $tpl->assign('TITLE','Golongan '.$this->get_var('gol'));
            }
            else
            {
                $tpl->assign('TITLE','Semua Golongan');
            }            
        }
        //echo 'akim:  '.$jenis_laporan. ' ===Kode_gk='.$kodeGk;
        if ($tgl1 != '' && $tgl2 != '')
        {
          $addSQL .= " AND DATE(a.trans_date) BETWEEN '$tgl1' AND '$tgl2'";
        //  $addSQL .= " AND DATE(b.tanggal) BETWEEN '$tgl1' AND '$tgl2'";
        }
        elseif ($tgl1 != '')
        {
          $addSQL .= " AND DATE(a.trans_date) = '$tgl1'";
         // $addSQL .= " AND DATE(b.tanggal) = '$tgl1'";
        }
        
     
        
        $sql =" SELECT  a.trans_date as tgl_pemakaian, e.otoritas_d as department, jj.class_name AS kelas, b.nama_user, 
                		CASE WHEN a.kode_brg='OBT00000' THEN MAX(c.nama_barang) ELSE MAX(d.nama_brg) END AS nama_brg,
                        a.kode_satuan, c.kode_satuan AS kd_sat_transaksi, 
                        CASE WHEN a.kode_brg='OBT00000' THEN SUM(c.banyak) ELSE sum(abs(a.vol)) END as jml, c.banyak,
                        c.jumlah AS subtotal, c.tuslah, b.norm as no_rm, b.nama_pasien, kk.name_real AS nama_dokter, b.no_resep,
                        a.kode_gk,a.kode_brg, c.kode_brg AS kode_brg_tr, b.asal_pasien, f.name_formal as poliklinik,
                        c.harga_satuan,c.biaya_pasien,b.jml_lbr_resep, a.subid, c.kode_trans_d, gg.pid AS no_rm
                        ,sum(a.credit) as cogs			
                FROM gl_transdetail a
                LEFT JOIN transaksi_d c ON a.gttid_type=c.kode_trans_d
                LEFT JOIN transaksi b ON b.kode_trans=c.kode_trans
                LEFT JOIN mst_barang d ON a.kode_brg=d.kode_brg
                LEFT JOIN mst_otoritas_d e ON e.kode_otoritas_d=a.kode_gk
                LEFT JOIN regpatient gg ON(gg.regpid=b.noreg)
                LEFT JOIN department f ON f.did=gg.current_dept_nr
                LEFT JOIN hotel_bed hh ON(hh.hbid=gg.current_bed_nr)
                LEFT JOIN hotel_room ii ON(ii.hrid=hh.hrid)
                LEFT JOIN hotel_class jj ON(jj.hcid=ii.hcid)
                LEFT JOIN person kk ON(kk.pid=b.kode_dr)
                WHERE a.gttid=10 AND a.reff_date NOTNULL AND a.kode_gk NOTNULL {$addSQL} ---AND gg.is_inpatient='f'  
                      AND a.kode_brg NOTNULL AND a.kode_satuan NOTNULL AND a.vol NOTNULL  
			$addSQLPoli
                GROUP BY a.trans_date, a.kode_gk,a.kode_brg,a.kode_satuan, c.kode_brg, c.kode_satuan, c.jumlah, c.banyak,
                         e.otoritas_d,b.asal_pasien,b.nama_pasien, c.kode_trans_d, a.subid,
                         b.no_resep,b.norm, b.nama_user,c.tuslah,c.harga_satuan,c.biaya_pasien,b.noreg,
                         b.jml_lbr_resep, f.name_formal,jj.class_name,kk.name_real, gg.pid
                ORDER BY c.kode_trans_d, a.subid DESC";
       
        $rs  = $base->dbquery($sql);
        #echo '<PRE>'.$sql.'</PRE>';
        $total = 0;
		$totalalltus = 0;
		$totalallap = 0;
		$tuslah =    0;
        
		$totalsub=0;
		$totalap=0;
		$totaltuslah=0;
		$totalallaptanpatuslah=0;
		$totalakup=0;
		$bebas=0;
		$totalcashtanpatuslah=0;
		$totalpiutangtanpatuslah=0;
		$totalbelumtanpatuslah=0;
		$totalcashtuslah=0;
		$totalpiutangtuslah=0;
		$totalbelumtuslah=0;
		
		$totalakupcashtuslah=0;
		$totalakuppiutangtuslah=0;
		$totalakupbelumtuslah=0;
        $cogs=0;
        $tot_cogs=0;
        $tot_profit=0;
		
		$jml_resep=0;
		$jml_r=0;
		$jml_racikan=0;
		
        $i=1;
		$first = true;
		
		if ($rs->EOF) 
		{
			$tpl->assign(array(
                   'list'=>'',
                   'VSUBTOTTUS'=>0,
                   'vpay_type'=>'',
                   'VHARGA'=>'',
                   'VTUSLAH'=>''
			));
  		}
		$kode_trans_d='';
        $kode_brg='';
        while(!$rs->EOF)
			{
			    
               
				if ($rs->fields['kode_brg']=='OBT00000')
                {
                    $jml_racikan ++;
                }
                
                if($rs->fields['kode_brg_tr'=='OBT00000'])
                {
                    $jumlah = $rs->fields['jml'];
                    $satuan = $rs->fields['kode_satuan'];
                }
                else
                {
                    $jumlah = $rs->fields['banyak'];
                    $satuan = $rs->fields['kode_sat_transaksi'];
                }
               
                if($rs->fields['kode_trans_d']==$kode_trans_d)
                {
                    $subtotal      = 0;
                    $total         = $total + $subtotal;
                    $cogs          = $rs->fields['cogs'];//$base->dbGetOne("SELECT get_avg_value('".$rs->fields['kode_brg']."','".$rs->fields['kode_satuan']."')");
                    $subtot_cogs   = $rs->fields['jml'] * $cogs;
                    $tot_cogs      = $tot_cogs + $subtot_cogs;
    				$profit        = 0;
                    $persen_profit = 0;
                    $tuslah        = 0;
                    $harga         = 0;
                }
                else
                {
                    $subtotal      = $rs->fields['subtotal']-$rs->fields['tuslah'];
                    $total         = $total + $subtotal;
                    $cogs          = $rs->fields['cogs'];//$base->dbGetOne("SELECT get_avg_value('".$rs->fields['kode_brg']."','".$rs->fields['kode_satuan']."')");
                    $subtot_cogs   = $rs->fields['jml'] * $cogs;
                    $tot_cogs      = $tot_cogs + $subtot_cogs;
    				$profit        = $rs->fields['subtotal'] - $subtot_cogs;
                    $tot_profit    = $tot_profit + $profit;
                    $persen_profit = ($subtot_cogs==0)?100:($profit/$subtot_cogs) * 100;
                    $tuslah        = $rs->fields['tuslah'];
                    $totalalltus  += $tuslah;
                    $harga         = $rs->fields['harga_satuan'];
					 $jml_r ++;
                }
               
				//$totalallaptanpatuslah +=($rs->fields['biaya_pasien']*$rs->fields['jml']);
				$totalallaptanpatuslah +=$subtotal;
                
				if($jenis_laporan=='3')
				{
					$vjenisLap = $rs->fields['poliklinik'];
					
				}
				elseif($jenis_laporan=='4')
				{
					$vjenisLap = $rs->fields['golongan'];
				}
				else
				{
					$vjenisLap = $rs->fields['department'];
				}	
				
				if (strtoupper(trim($rs->fields['asal_pasien']))=='RAWAT JALAN')
				{$vdept=$rs->fields['poliklinik'];}
				else
				{$vdept=$rs->fields['kelas'];}
			     
                
				if($jenis_laporan!='5')
				{
					$tpl->AssignDynamic('list', array(
	                    'VTGL'         => $rs->fields['tgl_pemakaian'],//date('d-m-Y',strtotime($rs->fields['tgl_pemakaian'])),
                        'VDEPARTEMENT' => $rs->fields['department'],//$vjenisLap,//($jenis_laporan=='1')?$rs->fields['department']:$rs->fields['poliklinik'],
                        'VUSER'        => $rs->fields['nama_user'],
                        'VNAMA_ITEM'   => ($kode_trans_d==$rs->fields['kode_trans_d'] AND $kode_brg!=$rs->fields['kode_brg'])?"<img src='images/tree1.gif' border='0' />".$rs->fields['nama_brg']:$rs->fields['nama_brg'],
                        'VJML'         => round($jumlah,3),
						'VHARGA'       => number_format($rs->fields['harga_satuan'],2,',','.'),
                        'VSUBTOTAL'    => number_format($subtotal,2,',','.'),
                        'VTUSLAH2'     => number_format($tuslah,2,',','.'), 
                        'VSUBTOT_COGS' => number_format($subtot_cogs,2,',','.'),
                        'VPROFIT'      => number_format($profit,2,',','.'),
                        'VPFT_PERSEN'  => number_format($persen_profit,2,',','.'),
					    //'VSATUAN'      => $rs->fields['kode_satuan'],
                        'VSATUAN'      => $satuan,
						'VTUSLAH'      => number_format($rs->fields['tuslah'],2,',','.'),
						'VSUBAPO'      => number_format($rs->fields['biaya_pasien'],2,',','.'),
                        'VNORM'        => $this->get_medical_record_id($rs->fields['no_rm']),
                        'VNAMA_PASIEN' => $rs->fields['nama_pasien'],
                        'VNAMA_DOK'    => $rs->fields['nama_dokter'],
                        'VNO_RESEP'    => $rs->fields['no_resep'],
						'VRUANG'       => $vdept,
						));
                        
                    $kode_trans_d = $rs->fields['kode_trans_d'];    
                    $kode_brg     = $rs->fields['kode_brg'];
					$tpl->parseConcatDynamic('list');
        		    $rs->moveNext();
				}
				else
				 {
					 $totaltuslah =$totaltuslah+$tuslah;
					 $totalsub +=$subtotal;
					 $totalap +=($rs->fields['biaya_pasien']*$rs->fields['banyak'])+$rs->fields['tuslah'];
					 
					 if ($rs->fields['no_rm']==0) // total untuk pasien bebas
					 {
					 	$bebas +=($rs->fields['biaya_pasien']*$rs->fields['banyak'])+$rs->fields['tuslah'];
					 }
					 else
					 {
						 if ($rs->fields['is_paket']=='t')
						  {
							  $totalakup +=($rs->fields['biaya_pasien']*$rs->fields['banyak'])+$rs->fields['tuslah'];
							  if (is_null($rs->fields['pay_type']))
								 {
									 $totalakupbelumtuslah +=($rs->fields['biaya_pasien']*$rs->fields['banyak'])+$rs->fields['tuslah'];}
								 elseif ($rs->fields['pay_type']==1)
								 {
									
									$totalakupcashtuslah +=($rs->fields['biaya_pasien']*$rs->fields['banyak'])+$rs->fields['tuslah'];
								 }
								 else
								 {
									$totalakuppiutangtuslah +=($rs->fields['biaya_pasien']*$rs->fields['banyak'])+$rs->fields['tuslah'];
								 }
							
						  }
						  else
						  {
							 $totalallap +=($rs->fields['biaya_pasien']*$rs->fields['banyak'])+$rs->fields['tuslah'];
							  if (is_null($rs->fields['pay_type']))
								 {
									 $totalbelumtuslah +=($rs->fields['biaya_pasien']*$rs->fields['banyak'])+$rs->fields['tuslah'];}
								 elseif ($rs->fields['pay_type']==1)
								 {
									
									$totalcashtuslah +=($rs->fields['biaya_pasien']*$rs->fields['banyak'])+$rs->fields['tuslah'];
								 }
								 else
								 {
									$totalpiutangtuslah +=($rs->fields['biaya_pasien']*$rs->fields['banyak'])+$rs->fields['tuslah'];}
								 
								}
					 }
					 
					 
					 if (is_null($rs->fields['pay_type']))
					 {
						 $typebayar='Belum Terbayar';
					     $totalbelumtanpatuslah +=($rs->fields['biaya_pasien']*$rs->fields['banyak']);}
					 elseif ($rs->fields['pay_type']==1)
					 {
						 $typebayar='CASH';
					 	$totalcashtanpatuslah +=($rs->fields['biaya_pasien']*$rs->fields['banyak']);
					 }
					 else
					 {$typebayar='Piutang';
					 		$totalpiutangtanpatuslah +=($rs->fields['biaya_pasien']*$rs->fields['banyak']);}
					 
					 if($noreg != $rs->fields['no_resep'])
						{
							$jml_resep +=$rs->fields['jml_lbr_resep'];
							$noreg = $rs->fields['no_resep'];
							if(!$first)
							{
								$tpl->parseConcatDynamic('row_h');
								$tpl2->emptyParsedPage();
								$totaltuslah =0;
								$totalap=0;
								$totalsub=0;
								$totaltuslah +=$tuslah;
								$totalsub +=$subtotal;
								$totalap +=($rs->fields['biaya_pasien']*$rs->fields['banyak'])+$rs->fields['tuslah'];
							}
							
							$tpl->assignDynamic('row_h',array(
								'VTGL'         => date('d-m-Y',strtotime($rs->fields['tgl_pemakaian'])),
								'VDEPARTEMENT' => $vjenisLap,
								'VUSER'        => $rs->fields['nama_user'],
								'VNORM'        => $this->get_medical_record_id($rs->fields['no_rm']),
								'VNAMA_PASIEN' => $rs->fields['nama_pasien'],
								'VNAMA_DOK'    => $rs->fields['nama_dokter'],
								'VNO_RESEP'    => $rs->fields['no_resep'],
								'VRUANG'	   => $vdept,
								'VCP'          => $typebayar
							));
							$first = false;
							$totaltuslah =0;
							$totalsub=0;
							$totalap=0;
							$totaltuslah +=$tuslah;
							$totalsub +=$subtotal;
							$totalap +=($rs->fields['biaya_pasien']*$rs->fields['banyak'])+$rs->fields['tuslah'];
						}
						/// untuk sub total
				
						$tpl->assignDynamic('row_h',array(
										'VSUBTOTTUS'   =>number_format($totaltuslah,2,',','.'),
										'VSUBTOTAL'    =>number_format($totalsub,2,',','.'),
										'VSUBTOTAP'	   =>number_format($totalap,2,',','.'),
									));
					 
					 
					 $tpl1->AssignDynamic('list', array(
                        'VNAMA_ITEM'   => (($kode_trans_d==$rs->fields['kode_trans_d']) AND ($kode_brg!=$rs->fields['kode_brg']))?"<img src='images/tree1.gif' border='0' />".$rs->fields['nama_brg']:$rs->fields['nama_brg'],
                        'VJML'         => $jumlah,
						'VHARGA'       => number_format($harga,2,',','.'),
                        'VSUBTOTAL'    => number_format($subtotal,2,',','.'), 
					    //'VSATUAN'      => $rs->fields['kode_satuan'],
                        'VSATUAN'      => $satuan,
						'VTUSLAH'      => number_format($tuslah,2,',','.'),
						'VSUBAPO'      => number_format(($rs->fields['biaya_pasien']*$rs->fields['banyak'])+$rs->fields['tuslah'],2,',','.'),
						
						'vpay_type'	=>($rs->fields['is_paket']=='t')?'PAKET':'',
                       
                	));
					// 
                    $kode_trans_d = $rs->fields['kode_trans_d'];
                    $kode_brg     = $rs->fields['kode_brg'];
					$tpl1->parseConcatDynamic('list');
					$rs->moveNext();
					if($rs->EOF) $tpl->parseConcatDynamic('row_h');
					$i++; 
				 }
			} 
            
        $tpl->assign(array(
			 'VTOTAL'        => number_format($totalallaptanpatuslah,2,',','.'),
             'VTOT_PROFIT'   => number_format($totalallaptanpatuslah-$tot_cogs,2,',','.'),
             'VTOT_COGS'     => number_format($tot_cogs,2,',','.'),
			 'VTOTTUS'       => number_format($totalalltus,2,',','.'),
			 'VTOTAP'        => number_format($totalallap,2,',','.'),
			 'VTOTALKASIR'   => number_format($total,2,',','.'),
			 'VAKUP'         => number_format($totalakup,2,',','.'),
			 'VBEBAS'        => number_format($bebas,2,',','.'),
			 'VTOTCTT'       => number_format($totalcashtanpatuslah,2,',','.'),
			 'VTOTPTT'       => number_format($totalpiutangtanpatuslah,2,',','.'),
			 'VTOTBB'        => number_format($totalbelumtanpatuslah,2,',','.'),
			 
			 'VTOTCT'        => number_format($totalcashtuslah,2,',','.'),
			 'VTOTPT'        => number_format($totalpiutangtuslah,2,',','.'),
			 'VTOTTBB'       => number_format($totalbelumtuslah,2,',','.'), 
			 
			 'VTOTACT'       => number_format($totalakupcashtuslah,2,',','.'),
			 'VTOTAPT'       => number_format($totalakuppiutangtuslah,2,',','.'),
			 'VTOTATBB'      => number_format($totalakupbelumtuslah,2,',','.'), 
			 
			 'VTOTRESEP'     => number_format($jml_resep,2,',','.'),
			 'VTOTR'         => number_format($jml_r,2,',','.'),
			 'VTOTRAC'       => number_format($jml_racikan,2,',','.'),
			 'Asalpasien'    => $Asalpasien,
		
			 ));
        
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
	
	
	
   function sub_print_pemakaian_obat_materialgroup($base)/*{{{*/
  	{
	    #$base->db->debug = true;
        $tpl = $base->_get_tpl('print_pemakaian_obat_materialgroup.html');
        $tpl->defineDynamicBlock('list');
		
		$tgl1          = $this->get_var('tgl1');
        $tgl2          = $this->get_var('tgl2');  
       
        $kodeGk        = $this->get_var('kodeGk');
        $asal_pasien   = $this->get_var('asal_pasien');
        $item          = $this->get_var('item');
        $pasien        = $this->get_var('pasien');
        $no_rm         = $this->get_var('no_rm');
        $noreg         = $this->get_var('noreg');
        $kodePoli      = $this->get_var('kodePoli');
        $kodeGol       = $this->get_var('kodeGol');
        $kode_bentuk   = $this->get_var('kode_bentuk');
		
		$namamaterial=$base->db->getOne("select bentuk from mst_bentuk where kode_bentuk='{$kode_bentuk}'");
		if 	($this->get_var('typereport')=='rekap')
		{$vdis='style="display: none;"';}
		else
		{$vdis='';}
		$tpl->assign(array(
			 'TITLE' =>$namamaterial,
			 'VTGL1'=>$tgl1,
			 'VTGL2'=>$tgl2,
			 'VKODEBENTUK'=> $kode_bentuk,
			 'TANGGAL_LENGKAP' => date('d F Y'),
             'KOTA'            => $base->dbGetOne("SELECT data FROM configs WHERE confname='city'"),
             'JABATAN'         => $base->dbGetOne("SELECT data FROM configs WHERE confname='jab_01'"),
             'NAME'            => $base->dbGetOne("SELECT data FROM configs WHERE confname='nama_01'"),
             'NIP'             => $base->dbGetOne("SELECT data FROM configs WHERE confname='nip_01'"),
			 'VDIS'=>$vdis,
			));
		 if ($this->get_var('xls') == 'yes')
        {
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename=laporan_pemakaian_obatmaterialgroup.xls');
          
          $tpl->defineDynamicBlock(array('list','xls'));
          $tpl->Assign('xls','');  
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
		/*,sum( case when (a.vol)*bb.isikecil > 0 AND (date(a.trans_date) <'".$tgl1."') then COALESCE(a.vol,0) ELSE 0 END) as qty_terima_awal
				,sum( case when a.vol*bb.isikecil < 0 AND (date(a.trans_date) <'".$tgl1."') then COALESCE(a.vol,0) ELSE 0 END) as qty_keluar_awal
				,sum( case when a.vol*bb.isikecil > 0 AND (date(a.trans_date) BETWEEN '".$tgl1."' AND '".$tgl2."') then COALESCE(a.vol,0) ELSE 0 END) as qty_terima
				,sum( case when a.vol*bb.isikecil < 0 AND (date(a.trans_date) BETWEEN '".$tgl1."' AND '".$tgl2."') then COALESCE(a.vol,0) ELSE 0 END) as qty_keluar*/
		 $sql_getstok = "(SELECT x.kode_brg,
                         SUM(CASE WHEN DATE(x.trans_date) < DATE('$tgl1') THEN (x.vol*get_isikecil(x.kode_brg,x.kode_satuan)) ELSE 0 END) AS awalnya
                            FROM gl_transdetail x
                            WHERE 1=1 
                              AND x.gttid IS NOT NULL AND x.kode_brg IS NOT NULL 
                              AND x.kode_gk IS NOT NULL AND x.vol IS NOT NULL 
                              AND x.reff_date IS NOT NULL 
                              AND x.kode_satuan IS NOT NULL                              
                             GROUP BY x.kode_brg)xx";
		if 	($this->get_var('typereport')=='detail')
		{
		$sql="SELECT  a.kode_brg,b.nama_brg as item,b.kode_satuan,date(a.trans_date) as tgl,(a.vol*bb.isikecil) as vol,a.gttid
 				,CASE WHEN (a.vol < 0 and a.gttid<>20 ) THEN bc.norm || ' - ' || bc.nama_pasien
       			WHEN (a.gttid=5) THEN ms.nama_supp
       			WHEN (a.gttid=20) THEN a.detailnote
				WHEN (a.gttid=53) THEN 'STOCK TAKE  ' || a.detailnote
				  ELSE a.detailnote END as fromto,bc.norm,bb.isikecil,awalnya              
                FROM gl_transdetail a
                        INNER JOIN gl_trans glt ON (a.gltid=glt.gltid) 
                        LEFT JOIN mst_supplier ms ON (a.coid=ms.coid)
                        INNER JOIN mst_barang b ON (a.kode_brg=b.kode_brg)
                        INNER JOIN barang_satuan bb ON (a.kode_brg=bb.kode_brg AND a.kode_satuan=bb.kode_satuan)
                        INNER JOIN mst_golongan gol ON (b.kode_golbrg=gol.kode_golongan  AND(gol.is_log='f' OR is_log IS NULL)) 
                        INNER JOIN mst_bentuk e ON (e.kode_bentuk=b.kode_benbrg)
                        LEFT JOIN transaksi_d cc ON a.gttid_type=cc.kode_trans_d
                        LEFT JOIN transaksi bc ON bc.kode_trans=cc.kode_trans
                		LEFT JOIN ".$sql_getstok." ON xx.kode_brg=a.kode_brg
						
                WHERE  a.gttid<>52 and 
                             a.gttid IS NOT NULL 
                               AND  a.kode_brg IS NOT NULL 
                                AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL 
                                AND a.reff_date IS NOT NULL 
                                AND a.kode_satuan IS NOT NULL 
                                and a.vol <>0 
               AND b.kode_benbrg='".$kode_bentuk."'
               and date(a.trans_date) BETWEEN '".$tgl1."'   AND '".$tgl2."'
               order by  a.kode_brg,a.create_time";
			   
		}
		else
		{
			$sql="SELECT  a.kode_brg,b.nama_brg as item,b.kode_satuan
				,sum(CASE when a.vol < 0 then (a.vol*bb.isikecil) ELSE 0 END ) as vol_keluar
				,sum(CASE when a.vol > 0 then (a.vol*bb.isikecil) ELSE 0 END ) as vol_masuk
				,awalnya                          
                FROM gl_transdetail a
                        INNER JOIN gl_trans glt ON (a.gltid=glt.gltid) 
                        --LEFT JOIN mst_supplier ms ON (a.coid=ms.coid)
                        INNER JOIN mst_barang b ON (a.kode_brg=b.kode_brg)
                        INNER JOIN barang_satuan bb ON (a.kode_brg=bb.kode_brg AND a.kode_satuan=bb.kode_satuan)
                        INNER JOIN mst_golongan gol ON (b.kode_golbrg=gol.kode_golongan  AND(gol.is_log='f' OR is_log IS NULL)) 
                        --INNER JOIN mst_bentuk e ON (e.kode_bentuk=b.kode_benbrg)
                        LEFT JOIN transaksi_d cc ON a.gttid_type=cc.kode_trans_d
                        LEFT JOIN transaksi bc ON bc.kode_trans=cc.kode_trans
                		LEFT JOIN ".$sql_getstok." ON xx.kode_brg=a.kode_brg
						
                WHERE  a.gttid<>52 and 
                             a.gttid IS NOT NULL 
                               AND  a.kode_brg IS NOT NULL 
                                AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL 
                                AND a.reff_date IS NOT NULL 
                                AND a.kode_satuan IS NOT NULL 
                                and a.vol <>0 
               AND b.kode_benbrg='".$kode_bentuk."'
               and date(a.trans_date) BETWEEN '".$tgl1."'   AND '".$tgl2."'
			   group by a.kode_brg,b.nama_brg,b.kode_satuan,xx.awalnya
               order by  a.kode_brg";
			   
			   }
		
		
		
				#echo '<PRE>'.$sql. ' ====='.$this->get_var('radio').'</PRE>';
				#print_r ($this->Q);
		$rs  = $base->dbquery($sql);
       
        $i=1;
		$first = true;
		
		if ($rs->EOF) 
		{
			$tpl->assign(array(
                   'list'=>'TIDAK ADA DATA',
			));
  		}
	
	
							$kode_brgs="";
	while(!$rs->EOF)
			{
				if ($rs->fields["kode_brg"] != $kode_brgs)
                {   
					$pawal=$rs->fields['awalnya'];
					$pnama=$rs->fields['item'];
				}
				else
				{  
					$pawal=$pakhir;
					$pnama='';
				}
				
				$kode_brgs=$rs->fields["kode_brg"];
				
				if 	($this->get_var('typereport')=='detail')
				{
				$pmasuk=($rs->fields['vol']>0)?$rs->fields['vol']:0;
				$pkeluar=($rs->fields['vol']<0)?abs($rs->fields['vol']):0;
				$pakhir=($pawal+$pmasuk)-$pkeluar;
				}else
				{
				$pmasuk=$rs->fields['vol_masuk'];
				$pkeluar=abs($rs->fields['vol_keluar']);
				$pakhir=($pawal+$pmasuk)-$pkeluar;
				}
				
	      		$tpl->AssignDynamic('list', array(
	                    'VAWAL'=>$pawal,
						'VNO'		 =>$i++,
						'VTGL'         => $rs->fields['tgl'],//date('d-m-Y',strtotime($rs->fields['tgl_pemakaian'])),
                        'VNAMA_ITEM'   => $pnama,
                        'VJML'         => $pmasuk,
					    'VSATUAN'      => $rs->fields['kode_satuan'],
                        'VASAL'        => ($rs->fields['vol']>0)?$rs->fields['fromto']:'',//,
						'VTOTKELUAR'=> $pkeluar,
                        'VKETKELUAR' =>($rs->fields['vol']<0)? $rs->fields['fromto']:'',
						'VLAINLAIN'=>'',
						'VAKHIR'=>$pakhir,
						'VKET'=>'',
						
						'VTOTMASUK'=>($pawal+$pmasuk),
                     	));
                 	$tpl->parseConcatDynamic('list');
        		    $rs->moveNext();
					
					
				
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
	}
	
	function sub_print_pemakaian_obat_ruanganrekap($base)/*{{{*/
  	{
	    #$base->db->debug = true;
        $tpl = $base->_get_tpl('report_pemakaian_obat_ruanganrekap.html');
        $tpl->defineDynamicBlock('list');
		
		$tgl1          = date('Y-m-d',strtotime($this->get_var('tgl1'))).' '.$this->get_var('hour_start','00').':'.$this->get_var('minute_start','00').':00';
        $tgl2          = date('Y-m-d',strtotime($this->get_var('tgl2'))).' '.$this->get_var('hour_end','00').':'.$this->get_var('minute_end','00').':00';
       
        $kodeGk        = $this->get_var('kodeGk');
        $asal_pasien   = $this->get_var('asal_pasien');
        $item          = $this->get_var('item');
        $pasien        = $this->get_var('pasien');
        $no_rm         = $this->get_var('no_rm');
        $noreg         = $this->get_var('noreg');
        $kodePoli      = $this->get_var('kodePoli');
        $kodeGol       = $this->get_var('kodeGol');
        $kode_bentuk   = $this->get_var('kode_bentuk');
		
		$namamaterial=$base->db->getOne("select otoritas_d from mst_otoritas_d where kode_otoritas_d='{$kodeGk}'");
		
		$tpl->assign(array(
			 'TITLE' =>$namamaterial,
			 'VTGL1'=>$tgl1,
			 'VTGL2'=>$tgl2,
			 'VKODEGK'=>$kodeGk,
			 'VITEM'=>$item,
			 'VKODEBENTUK'=> $kode_bentuk,
			 'TANGGAL_LENGKAP' => date('d F Y'),
             'KOTA'            => $base->dbGetOne("SELECT data FROM configs WHERE confname='city'"),
             'JABATAN'         => $base->dbGetOne("SELECT data FROM configs WHERE confname='jab_01'"),
             'NAME'            => $base->dbGetOne("SELECT data FROM configs WHERE confname='nama_01'"),
             'NIP'             => $base->dbGetOne("SELECT data FROM configs WHERE confname='nip_01'"),
			));
		 if ($this->get_var('xls') == 'yes')
        {
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename=laporan_pemakaian_obat_ruangan'.$namamaterial.'.xls');
          
          $tpl->defineDynamicBlock(array('list','xls'));
          $tpl->Assign('xls','');  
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
		
		if ($kodeGk!='') $sqland .= " AND a.kode_gk='".$kodeGk."'";
		if ($item!='') $sqland .= " AND lower(b.nama_brg) like '".strtolower($item)."%'";
		
		$sql="SELECT  a.kode_brg,b.nama_brg as item,b.kode_satuan, sum (a.vol* bb.isikecil) as vol
       			FROM gl_transdetail a
                        INNER JOIN gl_trans glt ON (a.gltid=glt.gltid) 
                        INNER JOIN mst_barang b ON (a.kode_brg=b.kode_brg)
                        INNER JOIN barang_satuan bb ON (a.kode_brg=bb.kode_brg AND a.kode_satuan=bb.kode_satuan)
                       
                WHERE  a.gttid IN(10) and 
                       a.gttid IS NOT NULL 
                       AND a.kode_brg IS NOT NULL 
                       AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL 
                       AND a.reff_date IS NOT NULL 
                       AND a.kode_satuan IS NOT NULL 
                       AND a.vol < 0 
					   and (a.trans_date) BETWEEN '".$tgl1."'   AND '".$tgl2."'
			   		   $sqland
					   Group by  a.kode_brg,b.nama_brg,b.kode_satuan
               order by  b.nama_brg ";
			   
		
		
		
				#echo '<PRE>'.$sql.'</PRE>';
		$rs  = $base->dbquery($sql);
       
        $i=1;
		$first = true;
		
		if ($rs->EOF) 
		{
			$tpl->assign(array(
                   'list'=>'TIDAK ADA DATA',
			));
  		}
	
	
	while(!$rs->EOF)
			{
				
	      		$tpl->AssignDynamic('list', array(
	                   
						'VNO'		 =>$i++,
						'VTGL'         => $rs->fields['tgl'],//date('d-m-Y',strtotime($rs->fields['tgl_pemakaian'])),
                        'VNAMA_ITEM'   => $rs->fields['item'],
                        'VSATUAN'      => $rs->fields['kode_satuan'],
                        'VTOT'        => abs($rs->fields['vol']),
		             	));
                 	$tpl->parseConcatDynamic('list');
        		    $rs->moveNext();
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
	}
	
	
	
	
  function sub_resep_perdokter($base)/*{{{*/
  {
	  $tpl  = $base->_get_tpl('params_pemakaian_obat_per_dokter.html');
	  
	  $sql = "SELECT name_real,pid FROM person WHERE is_doctor=TRUE ORDER BY name_real";
	  $rs = $base->dbquery($sql);
	  
	  $tpl->assign(array(
			'tgl1'=> ($this->get_var('tgl1')=='')?date('d-m-Y'):$this->get_var('tgl1'),
			'tgl2'=> ($this->get_var('tgl2')=='')?date('d-m-Y'):$this->get_var('tgl2'),
			'VOBAT' => $this->get_var('item'),
			'VPASIEN' => $this->get_var('pasien'),
			'VNORM' => $this->get_var('no_rm'),
			'DOKTER' => $base->getLang('Nama Dokter'),
			'Periode' => $base->getLang('Periode'),
			'Nama Obat' => $base->getLang('Nama Obat'),
			'Nama Pasien' => $base->getLang('Nama Pasien'),
			'Nomor Rekam Medis' => $base->getLang('Nomor Rekam Medis'),
			'JUDUL_PEMAKAIAN BARANG' => $base->getLang('Laporan Pemakaian Obat/Alkes Per dokter'),
			
			'SID' => MYSID,
			'CB_DOKTER' => $rs->GetMenu2('pid',$this->get_var('pid', 'ALL'),true,false,0,'class="textbox" id="pid"'),
		));
	  $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_print_pemakaian_obat_perdokter($base)/*{{{*/
  {
	    #$base->db->debug = true;
        $tpl = $base->_get_tpl('print_pemakaian_obat_perdokter.html');
        $tpl->defineDynamicBlock('list');
        if 	($this->get_var('typereport')=='rekap')
		{$vdis='style="display: none;"';}
		else
		{$vdis='';}
		
        if ($this->get_var('xls') == 'yes')
        {
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename=laporan_pemakaian_obat_perdokter.xls');
          
          $tpl->defineDynamicBlock(array('list','xls'));
          $tpl->Assign('xls','');  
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
        
        $tgl1       = $this->get_var('tgl1');
        $tgl2       = $this->get_var('tgl2');  
        $item       = $this->get_var('item');
        $pasien     = $this->get_var('pasien');
        $no_rm      = $this->get_var('no_rm');
        $pid		= $this->get_var('pid');
		$nama_dokter = $this->get_var('nama_dokter');
		
        $addSQL="";
        
        $tpl->assign(array(
						'VNO'	=> '',
						'VRESEP' => '',
						'VTGL_RESEP'	=> '',
						'VNOREG'	=> '',
						'VTGL_TRANS' => '',
						'VNAMA' => '',
						'VOBAT' => '',
						'VQTY' => '',
						'VBIAYA' => '',
                        'VUSER' =>'',
                        'VNAMA_ITEM'   =>'',
                        'VJML'         =>'',
                        'VSUBTOTAL'    =>'',
                        'VSATUAN'      =>'',
                        'VNORM'        =>'',
                        'VNAMA_PASIEN' =>'',
                        'VNAMA_DOK'    =>'',
                        'VNO_RESEP'    =>'',
						'VDIS'			=>$vdis,
        )); 
        
        $tpl->assign(array(
            'TANGGAL_LENGKAP' => date('d F Y'),
            'KOTA'            => 'Jakarta', //masih hardcode
            'JABATAN'         => $base->dbGetOne("SELECT data FROM configs WHERE confname='jab_01'"),
            'NAME'            => $base->dbGetOne("SELECT data FROM configs WHERE confname='nama_01'"),
            'NIP'             => $base->dbGetOne("SELECT data FROM configs WHERE confname='nip_01'"),
            'VTGL1'           => $tgl1,
            'VTGL2'           => $tgl2, 
            'VPID'      => $pid, 
            'VNAMA'	=> $nama_dokter,
            'VITEM'           => $item,
            'VPASIEN'         => $pasien,
            'VNO_RM'          => $no_rm,
            'USER'            => $base->getLang('User'),
            'TITLE'           => '' ,
            'GEN'             => $gen,
            'No'	=> $base->getLang('No'),
            'Resep'	=> $base->getLang('Resep'),
            'tanggal Resep'	=> $base->getLang('Tanggal Resep'),
            'noreg'	=> $base->getLang('No Reg'),
            'tanggal trans'	=> $base->getLang('Tanggal Transaksi'),
            'obat'	=> $base->getLang('Obat'),
            'qty'	=> $base->getLang('Qty'),
            'satuan'	=> $base->getLang('Satuan'),
            'biaya'	=> $base->getLang('Biaya'),
            'user'	=> $base->getLang('User'),
        ));
        
        
        $addJOIN  = "INNER JOIN regpatient g ON g.regpid = b.noreg
                     INNER JOIN department h ON h.did = g.current_dept_nr";

        $addField = ", h.name_formal AS poliklinik";
        
        if($pid!='')
        {
			$addSQL .= " AND b.kode_dr=$pid";
			$tpl->assign('TITLE','Dokter '.$this->get_var('nama_dokter'));
		}
		else
		{
			$tpl->assign('TITLE','SEMUA DOKTER');
		}
        
        if($item!='')
		{        
            $addSQL2 .= " AND LOWER(c.nama_brg) LIKE lower('%".$item."%')";
        }
        
        if($pasien!='')
        {
			$addSQL .= " AND LOWER(b.nama_pasien) LIKE lower('%".$pasien."%')";
		}
		
		if($no_rm!='')
		{
			$addSQL .= " AND b.norm='$no_rm'";
		}
        
        if ($tgl1 != '' && $tgl2 != '')
        {
          $addSQL .= " AND DATE(b.tanggal) BETWEEN DATE('$tgl1') AND DATE('$tgl2')";
        }
        elseif ($tgl1 != '')
        {
          $addSQL .= " AND DATE(b.tanggal) = '$tgl1'";
        }
        
		if 	($this->get_var('typereport')=='rekap')
		{
            $sql = "SELECT c.nama_brg,aa.jml, aa.kode_satuan, e.name_real AS nama_dokter,aa.subtotal
                    FROM
                    (    
                        SELECT sum(abs(a.banyak)) AS jml, sum((r.amount+r.potongan+r.discount)) AS subtotal,
                               a.kode_brg, a.kode_satuan, b.kode_dr 
                        FROM transaksi_d a
            			INNER JOIN transaksi b ON (a.kode_trans=b.kode_trans)
            			INNER JOIN bill_patient_row r ON (r.bill_id=a.kode_trans_d AND title<>'Retur' AND r.bphid IN(16,40))           
                        WHERE 1=1 $addSQL
            			GROUP BY a.kode_brg, a.kode_satuan, b.kode_dr
                    ) aa
                    INNER JOIN mst_barang c ON c.kode_brg = aa.kode_brg          
                    LEFT JOIN person e ON e.pid = aa.kode_dr";
		}
		else
		{
            $sql ="SELECT aa.tgl_pemakaian, c.nama_brg, aa.jml, 
                          aa.kode_gk, aa.kode_satuan, aa.nama_pasien, e.name_real AS nama_dokter, aa.no_resep, 
            		      aa.no_rm, aa.nama_user, aa.subtotal,aa.tgl_resep,aa.noreg
                   FROM (
                        SELECT b.tanggal AS tgl_pemakaian, abs(a.banyak) AS jml, a.kode_brg,
                        		b.kode_gk, a.kode_satuan, b.nama_pasien, b.no_resep, b.kode_dr,
                        		b.norm as no_rm, b.nama_user, (r.amount+r.potongan+r.discount) AS subtotal,b.tgl_resep,b.noreg
                        FROM transaksi_d a
            			INNER JOIN transaksi b ON (a.kode_trans=b.kode_trans)
            			INNER JOIN bill_patient_row r ON (r.bill_id=a.kode_trans_d AND r.title<>'Retur' AND r.bphid IN(16,40))
                        WHERE 1=1 $addSQL
                        ) aa
                   INNER JOIN mst_barang c ON c.kode_brg = aa.kode_brg                
                   LEFT JOIN person e ON (e.pid = aa.kode_dr AND e.pid<0)
                   WHERE 1=1 $addSQL2
                   ORDER BY aa.tgl_pemakaian"; 
		}
       # echo $sql;        
        $rs  = $base->dbquery($sql);
        
        $total = 0;
        $i = 1;
        while(!$rs->EOF)
		{
			$total = $total + $rs->fields['subtotal'];
			    
  	        $tpl->AssignDynamic('list', array(
				'VNO'	=> $i,
                'VRESEP'	=> $rs->fields['no_resep'],
                'VTGL_RESEP' => date('d-m-Y',strtotime($rs->fields['tgl_resep'])),
                'VNOREG'	=> $rs->fields['noreg'],
                'VTGL_TRANS' => date('d-m-Y',strtotime($rs->fields['tgl_pemakaian'])),
                'VNORM'	=> $rs->fields['no_rm'],
                'VNAMA'	=> $rs->fields['nama_pasien'],
                'VNAMA_DOK'	=> $rs->fields['nama_dokter'],
                'VOBAT' => $rs->fields['nama_brg'],
                'VQTY'	=> $rs->fields['jml'],
                'VSATUAN' => $rs->fields['kode_satuan'],
                'VBIAYA' => number_format($rs->fields['subtotal'],2,',','.'),
                'VUSER'	=> $rs->fields['nama_user'],                
            )); 
			$tpl->parseConcatDynamic('list');
        	$rs->moveNext();
        	$i++;
		} 
            
        $tpl->assign('VTOTAL',number_format($total,2,',','.'));
        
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
  
  function sub_setup_penandatangan($base)/*{{{*/
  {
    $tpl  = $base->_get_tpl('setup_penandatangan_report.html'); 
    
    $tpl->assign('MSG','');
    
    $jab    = trim($this->get_var('jbt_FM'));
    $nama   = trim($this->get_var('nama_FM'));
    $nip    = trim($this->get_var('nip_FM'));
    $simpan = $this->get_var('btnSimpan');
    
    if(($simpan) AND ($jab != '') AND ($nama != '') AND ($nip != ''))
    {
      $base->db->beginTrans();
      
      $ok = $base->dbQuery("UPDATE configs SET data='$jab' WHERE confname='jab_01'");
      
      if ($ok)
        $ok = $base->dbQuery("UPDATE configs SET data='$nama' WHERE confname='nama_01'");
      
      if ($ok)
        $ok = $base->dbQuery("UPDATE configs SET data='$nip' WHERE confname='nip_01'");
      
      if ($ok)
      {  
        $base->db->commitTrans();
        $tpl->assign('MSG','Updape data berhasil !!!');
      }
      else
      {
        $base->db->rollBackTrans();
        $tpl->assign('MSG','Updape data GAGAL !!!');
      }
           
    }
    
    $tpl->assign(array(
            'JUDUL'           => $base->getlang('Setup Penandatangan Laporan'),
            'Jabatan Farmasi' => $base->getlang('Jabatan Farmasi'),
            'Nama'            => $base->getlang('Nama'),
            'NIP'             => $base->getlang('NIP'),
            'Simpan'          => $base->getlang('Simpan'),
            'Batal'           => $base->getlang('Tutup'),
            'VJAB'            => $base->dbGetOne("SELECT data FROM configs WHERE confname='jab_01'"),
            'VNAMA'           => $base->dbGetOne("SELECT data FROM configs WHERE confname='nama_01'"),
            'VNIP'            => $base->dbGetOne("SELECT data FROM configs WHERE confname='nip_01'"), 
            'SID'             => MYSID        
        ));
    
    $this->tpl = $tpl;
  }/*}}}*/  
  function sub_add($base)/*{{{*/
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
      'find' => "?mod=farmasi_report_stat&cmd=search_project&".MYSID,
      'new' => "?mod=farmasi_report_stat&cmd=add&".MYSID,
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
    $ag->sub_preprocess($base,'farmasi_report_stats','add');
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
    $tpl->assign('ONE',$this->launch_app($base,'tables.crud_farmasi_report_stats','create','',true));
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
      'find' => "?mod=farmasi_report_stat&cmd=search_project&".MYSID,
      'new' => "?mod=farmasi_report_stat&cmd=add&".MYSID,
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
		$ag->sub_preprocess($base,'farmasi_report_stats','edit');		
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
    $tpl->assign('ONE',$this->launch_app($base,'tables.crud_farmasi_report_stats','edit','',true));
    $this->tpl = $tpl;
  }/*}}}*/
	
	function sub_delete ($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('one_var.html');
    //just execute this in other class
		//$base->db->debug = true;
    $tpl->assign('ONE',$this->launch_app($base,'tables.crud_farmasi_report_stats','delete','',true));
    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_resep_elektronik($base)/*{{{*/
  {
	  $tpl  = $base->_get_tpl('params_resep_elektronik.html');
	  
        $tpl1 =& $tpl->defineDynamicBlock('list_h');
		$tpl2 =& $tpl1->defineDynamicBlock('list');
	  
	  $sql = "SELECT name_real,pid FROM person WHERE is_doctor=TRUE ORDER BY name_real";
	  $rs = $base->dbquery($sql);
	  
	  $sql = "SELECT name_formal,did FROM department WHERE is_office is not true ORDER BY name_formal";
	  $rsd = $base->dbquery($sql);
	  
	  
	  $tpl->assign(array(
			'tgl1'=> ($this->get_var('tgl1')=='')?date('d-m-Y'):$this->get_var('tgl1'),
			'tgl2'=> ($this->get_var('tgl2')=='')?date('d-m-Y'):$this->get_var('tgl2'),
			
			'DOKTER' => $base->getLang('Nama Dokter'),
			'Periode' => $base->getLang('Periode'),
			'Nama Pasien' => $base->getLang('Nama Pasien'),
			'Nama Poli' => $base->getLang('Nama Poliklinik'),
			'JUDUL_LAPORAN_RESEP_ELEKTRONIK' => $base->getLang('Laporan Resep Elektronik Dokter'),
			'SID' => MYSID,
			'CB_DOKTER' => $rs->GetMenu2('pid',$this->get_var('pid', 'ALL'),true,false,0,'class="textbox" id="pid"'),
			//'CB_POLI' => $rsd->GetMenu2('did',$this->get_var('did', 'ALL'),true,false,0,'class="textbox" id="did"'),
		));
		
	  $cari = $this->get_var('cari');
	  if($cari=='yes')
	  {
			$tgl1       = $this->get_var('tgl1');
			$tgl2       = $this->get_var('tgl2');  
			$did       = $this->get_var('did');
			$pid		= $this->get_var('pid');
			$nama_dokter = $this->get_var('nama_dokter');
			$nama_pasien = $this->get_var('nama');
			
			$addSQL="";
			
			$tpl->assign(array(
							'VNO'	=> '',
							'VRESEP' => '',
							'VTGL_RESEP'	=> '',
							'VNOREG'	=> '',
							'VTGL_TRANS' => '',
							'VNAMA' => '',
							'VOBAT' => '',
							'VQTY' => '',
							'VBIAYA' => '',
							'VUSER' =>'',
							'VNAMA_ITEM'   =>'',
							'VJML'         =>'',
							'VSUBTOTAL'    =>'',
							'VSATUAN'      =>'',
							'VNORM'        =>'',
							'VNAMA_PASIEN' =>'',
							'VNAMA_DOK'    =>'',
							'VNO_RESEP'    =>'',
			)); 
			
			$tpl->assign(array(
				'TANGGAL_LENGKAP' => date('d F Y'),
				'KOTA'            => 'Bandung', //masih hardcode
				'JABATAN'         => $base->dbGetOne("SELECT data FROM configs WHERE confname='jab_01'"),
				'NAME'            => $base->dbGetOne("SELECT data FROM configs WHERE confname='nama_01'"),
				'NIP'             => $base->dbGetOne("SELECT data FROM configs WHERE confname='nip_01'"),
				'VTGL1'           => $tgl1,
				'VTGL2'           => $tgl2, 
				'VPID'      => $pid, 
				'VNAMA'	=> $nama_dokter,
				'VDID'           => $did,
			   
				'USER'            => $base->getLang('User'),
				'TITLE'           => '' ,
				'No'	=> $base->getLang('No'),
				'Resep'	=> $base->getLang('Resep'),
				'tanggal'	=> $base->getLang('Tanggal'),
				'noreg'	=> $base->getLang('No Reg'),
				'obat'	=> $base->getLang('Obat'),
				'qty'	=> $base->getLang('Qty'),
				'satuan'	=> $base->getLang('Satuan'),
				'biaya'	=> $base->getLang('Biaya'),
				'user'	=> $base->getLang('User'),
			));
			
			
		   // $addJOIN  = "INNER JOIN regpatient g ON g.regpid = b.noreg
		  //               INNER JOIN department h ON h.did = g.current_dept_nr";
	
		 //   $addField = ", h.name_formal AS poliklinik";
			
			if($pid!='')
			{
				$addSQL .= " AND a.doctor_id=$pid";
				$tpl->assign('TITLE','Dokter '.$this->get_var('nama_dokter'));
			}
			else
			{
				$tpl->assign('TITLE','SEMUA DOKTER');
			}
			
			if($did!='') $addSQLdid = " AND b.current_dept_nr=$did";
			
			if ($tgl1 != '' && $tgl2 != '')
			{
			  $addSQL .= " AND  date(reg_date) BETWEEN '$tgl1' AND '$tgl2'";
			}
			elseif ($tgl1 != '')
			{
			  $addSQL .= " AND date(reg_date) = '$tgl1'";
			}
			
			if ($nama_pasien!='')
			{
				$addSQL .= " AND lower(c.pid||c.name_real) like '%".strtolower($nama_pasien)."%'";
			}
			$sql = "select a.odid, b.reg_date,a.odid,a.doctor_id,a.Resep,(b.no_reg),c.name_real,format_rm(c.pid) as norm,
						b.regpid ,d.name_real as nama_dokter
					from ops_diagnosa a
						JOIN regpatient b ON a.regpid=b.regpid $addSQLdid
						JOIN person c  ON b.pid=c.pid
						LEFT JOIN person d On a.doctor_id=d.pid 
					where 1=1
						$addSQL 
						AND a.resep <> ''
					order by b.regpid " ;
			
			//echo "<pre>$sql</pre>";        
			$rs  = $base->dbquery($sql);
			
			if($rs->EOF)
				$tpl->assign('list_h','');
				
			$total = 0;
			$i=1;
			$first = true;
			$k=0;$z=0;
			while(!$rs->EOF)
			{
				//$total = $total + $rs->fields['subtotal'];
				
				if($jenis_pekerjaan != $rs->fields['nama_dokter'])
					{
						
						$jenis_pekerjaan = $rs->fields['nama_dokter'];
						if(!$first)
						{
							$tpl->parseConcatDynamic('list_h');
							$tpl2->emptyParsedPage();
						}
						
						
						$tpl->assignDynamic('list_h',array(
							'VNAMADOK'	=>	'<b>'.$jenis_pekerjaan.'</b>',
							
						));
						 $i=1;
						$first = false;
					}
						$vbg=$this->_resep_ditukar($base,$rs->fields['regpid']);
						$tpl1->AssignDynamic('list', array(
							'VNO'	=> $i,
							'VODID'	=> $rs->fields['odid'],
							'VRESEP'	=> $rs->fields['no_resep'],
							'VTGL_RESEP' => date('d-m-Y',strtotime($rs->fields['reg_date'])),
							'VNOREG'	=> $rs->fields['no_reg'],
							'VNORM'	=> $rs->fields['norm'],
							'VNAMA'	=> $rs->fields['name_real'],
							'VNAMADOK'	=> $rs->fields['nama_dokter'],
							'VRESEP' => nl2br($rs->fields['resep']),
							'VBG'=>$vbg,
							
									  
						)); 
						
						if (is_null($rs->fields['resep']) || $rs->fields['resep']=='')
						{$z=$z;}
						else
						{$z++;}
						
						$tpl1->parseConcatDynamic('list');
				$rs->moveNext();
				if($rs->EOF)
						$tpl->parseConcatDynamic('list_h');
					$i++;
				$k++;
			} 
	  }
	  else
				$tpl->assign('list_h','');
	  
	  $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_print_copy_resep_elektronik($base)/*{{{*/
  {
		$tpl = $base->_get_tpl('print_copy_resep_elektronik_dokter.html');
		
		$odid = $this->get_var('odid');
		
		$sql = "select a.odid, b.reg_date,a.odid,a.doctor_id,a.Resep,(b.no_reg),c.name_real,format_rm(c.pid) as norm,
					b.regpid ,d.name_real as nama_dokter
				from ops_diagnosa a
					JOIN regpatient b ON a.regpid=b.regpid $addSQLdid
					JOIN person c  ON b.pid=c.pid
					LEFT JOIN person d On a.doctor_id=d.pid 
				where 1=1
					AND odid = ".$odid."
					AND a.resep <> ''
				order by b.regpid " ;
		
		//echo $sql;        
		$rs  = $base->dbquery($sql);
		
		$tpl->assign(array(
			'VNO'	=> $i,
			'VODID'	=> $rs->fields['odid'],
			'VRESEP'	=> $rs->fields['no_resep'],
			'VTGL_RESEP' => date('d-m-Y',strtotime($rs->fields['reg_date'])),
			'VNOREG'	=> $rs->fields['no_reg'],
			'VNORM'	=> $rs->fields['norm'],
			'VNAMA'	=> $rs->fields['name_real'],
			'VNAMADOK'	=> $rs->fields['nama_dokter'],
			'VRESEP' => nl2br($rs->fields['resep']),
		)); 
					
		$this->tpl = $tpl;
  }/*}}}*/
  
  function sub_print_resep_elektronik($base)/*{{{*/
  {
	    #$base->db->debug = true;
        $tpl = $base->_get_tpl('print_resep_elektronik_dokter.html');
        $tpl1 =& $tpl->defineDynamicBlock('list_h');
		$tpl2 =& $tpl1->defineDynamicBlock('list');
		
		
        
        if ($this->get_var('xls') == 'yes')
        {
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename=laporan_pemakaian_obat_perdokter.xls');
          
          $tpl->defineDynamicBlock(array('list','xls'));
          $tpl->Assign('xls','');  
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
        
        $tgl1       = $this->get_var('tgl1');
        $tgl2       = $this->get_var('tgl2');  
        $did       = $this->get_var('did');
        $pid		= $this->get_var('pid');
		$nama_dokter = $this->get_var('nama_dokter');
		$nama_pasien = $this->get_var('nama');
		
	    $addSQL="";
        
        $tpl->assign(array(
						'VNO'	=> '',
						'VRESEP' => '',
						'VTGL_RESEP'	=> '',
						'VNOREG'	=> '',
						'VTGL_TRANS' => '',
						'VNAMA' => '',
						'VOBAT' => '',
						'VQTY' => '',
						'VBIAYA' => '',
                        'VUSER' =>'',
                        'VNAMA_ITEM'   =>'',
                        'VJML'         =>'',
                        'VSUBTOTAL'    =>'',
                        'VSATUAN'      =>'',
                        'VNORM'        =>'',
                        'VNAMA_PASIEN' =>'',
                        'VNAMA_DOK'    =>'',
                        'VNO_RESEP'    =>'',
        )); 
        
        $tpl->assign(array(
            'TANGGAL_LENGKAP' => date('d F Y'),
            'KOTA'            => 'Bandung', //masih hardcode
            'JABATAN'         => $base->dbGetOne("SELECT data FROM configs WHERE confname='jab_01'"),
            'NAME'            => $base->dbGetOne("SELECT data FROM configs WHERE confname='nama_01'"),
            'NIP'             => $base->dbGetOne("SELECT data FROM configs WHERE confname='nip_01'"),
            'VTGL1'           => $tgl1,
            'VTGL2'           => $tgl2, 
            'VPID'      => $pid, 
            'VNAMA'	=> $nama_dokter,
            'VDID'           => $did,
           
            'USER'            => $base->getLang('User'),
            'TITLE'           => '' ,
            'No'	=> $base->getLang('No'),
            'Resep'	=> $base->getLang('Resep'),
            'tanggal'	=> $base->getLang('Tanggal'),
            'noreg'	=> $base->getLang('No Reg'),
            'obat'	=> $base->getLang('Obat'),
            'qty'	=> $base->getLang('Qty'),
            'satuan'	=> $base->getLang('Satuan'),
            'biaya'	=> $base->getLang('Biaya'),
            'user'	=> $base->getLang('User'),
        ));
        
        
       // $addJOIN  = "INNER JOIN regpatient g ON g.regpid = b.noreg
      //               INNER JOIN department h ON h.did = g.current_dept_nr";

     //   $addField = ", h.name_formal AS poliklinik";
        
        if($pid!='')
        {
			$addSQL .= " AND a.doctor_id=$pid";
			$tpl->assign('TITLE','Dokter '.$this->get_var('nama_dokter'));
		}
		else
		{
			$tpl->assign('TITLE','SEMUA DOKTER');
		}
        
		if($did!='') $addSQLdid = " AND b.current_dept_nr=$did";
	    
        if ($tgl1 != '' && $tgl2 != '')
        {
          $addSQL .= " AND  date(reg_date) BETWEEN '$tgl1' AND '$tgl2'";
        }
        elseif ($tgl1 != '')
        {
          $addSQL .= " AND date(reg_date) = '$tgl1'";
        }
		
		if ($nama_pasien!='')
		{
			$addSQL .= " AND lower(c.name_real) like '%".strtolower($nama_pasien)."%'";
		}
        
		
		$sql = "select b.reg_date,a.odid,a.doctor_id,a.Resep,(b.no_reg),c.name_real,format_rm(c.pid) as norm,
					b.regpid ,d.name_real as nama_dokter
        		from ops_diagnosa a
					JOIN regpatient b ON a.regpid=b.regpid $addSQLdid
					JOIN person c  ON b.pid=c.pid
					LEFT JOIN person d On a.doctor_id=d.pid 
        		where 1=1
        			$addSQL 
						AND a.resep <> ''
				order by b.regpid " ;
        
        //echo $sql;        
        $rs  = $base->dbquery($sql);
        
        $total = 0;
        $i=1;
		$first = true;
		$k=0;$z=0;
        while(!$rs->EOF)
		{
			//$total = $total + $rs->fields['subtotal'];
			
			if($jenis_pekerjaan != $rs->fields['nama_dokter'])
				{
					
					$jenis_pekerjaan = $rs->fields['nama_dokter'];
					if(!$first)
					{
						$tpl->parseConcatDynamic('list_h');
						$tpl2->emptyParsedPage();
					}
					
					
					$tpl->assignDynamic('list_h',array(
						'VNAMADOK'	=>	'<b>'.$jenis_pekerjaan.'</b>',
						
					));
					 $i=1;
					$first = false;
				}
			  		$vbg=$this->_resep_ditukar($base,$rs->fields['regpid']);
					$tpl1->AssignDynamic('list', array(
						'VNO'	=> $i,
						'VRESEP'	=> $rs->fields['no_resep'],
						'VTGL_RESEP' => date('d-m-Y',strtotime($rs->fields['reg_date'])),
						'VNOREG'	=> $rs->fields['no_reg'],
						'VNORM'	=> $rs->fields['norm'],
						'VNAMA'	=> $rs->fields['name_real'],
						'VNAMADOK'	=> $rs->fields['nama_dokter'],
						'VRESEP' => nl2br($rs->fields['resep']),
						'VBG'=>$vbg,
						
								  
					)); 
					
					if (is_null($rs->fields['resep']) || $rs->fields['resep']=='')
					{$z=$z;}
					else
					{$z++;}
					
					$tpl1->parseConcatDynamic('list');
        	$rs->moveNext();
			if($rs->EOF)
					$tpl->parseConcatDynamic('list_h');
				$i++;
        	$k++;
		} 
        $ditukar= $this->_resep_elektronik_ditukar ($base,$pid,$tgl1,$tgl2);
        $tpl->assign(array(
						   'VTOTAL'=>$k,
						   'VTOTRESEP'=>$z,
						   'VTUKAR'=>$ditukar,
						   'VTDKTUKAR'=>$z-$ditukar,
						   'VPROSEN'=>($z==0)?0:number_format(($ditukar/$z)*100,2,'.',',').' %',
						   ));
        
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
  
   function _resep_elektronik_ditukar($base,$pid,$tgl1,$tgl2)/*{{{*/
  {
  		#$base->db->debug = true;
		if ($pid!=''){$addsql=" and c.doctor_id=$pid";}
		$sql = "Select count(a.noreg) as jml 
			from transaksi a,regpatient b,ops_diagnosa c where a.kode_gk=3 and c.regpid=b.regpid and a.noreg=b.regpid 
			$addsql
			and c.resep is not null and date(reg_date) BETWEEN '$tgl1' AND '$tgl2' ";
		 $rs  = $base->dbquery($sql);
		 $jml = $rs->fields['jml'];
		 return $jml;
  }/*}}}*/
  
  function _resep_ditukar($base,$noreg)/*{{{*/
  {
    #$base->db->debug = true;
    $sql = "Select (a.noreg) as jml 
			from transaksi a,regpatient b,ops_diagnosa c where a.kode_gk=3 and c.regpid=b.regpid and a.noreg=b.regpid 
			and a.noreg='$noreg' ";
	$rsk  = $base->dbquery($sql);
                           if ($rsk->EOF)
						    {$vbg='';}
                           else
                            { $vbg= 'bgcolor="#00CC00"';}
		return $vbg;					
	}/*}}}*/					

  function sub_print_cost_item_usage($base) /*{{{*/
    {
        $tpl = $base->_get_tpl('print_cost_item_usage.html');
        $tpl->defineDynamicBlock('row');
        
        #if($_SESSION['userdata']->pid=='1') $base->db->debug = true;
        $tgl1           = $this->get_var('tgl1',date('01-m-Y'));
        $tgl2           = $this->get_var('tgl2',date('d-m-Y'));
        $brg            = $this->get_var('brg');
        $pemesan        = $this->get_var('pemesan');
        $kode_gk_kirim  = $this->get_var('kode_gk_kirim','-1');
        $kode_gk_terima = $this->get_var('kode_gk_terima','-1');
        $from           = $this->get_var('from');
        $is_cost        = $this->get_var('is_cost');
	$kat            = $this->get_var('kat');

	$kode_gk_kirim_txt = 'All';
        $kode_gk_terima_txt = 'All';
        if($kode_gk_kirim != '-1'){
                $kode_gk_kirim_txt = $base->dbGetOne("SELECT otoritas_d FROM mst_otoritas_d WHERE kode_otoritas_d = $kode_gk_kirim");
        }

        if($kode_gk_terima != '-1'){
                $kode_gk_terima_txt = $base->dbGetOne("SELECT otoritas_d FROM mst_otoritas_d WHERE kode_otoritas_d = $kode_gk_terima");
        }

	$header_print = $this->temp_kop_surat($base);
        $tpl->assign(array(
                'header_print' => $header_print,
                'PERIODE' => 'Periode : '.date('d-m-Y',strtotime($tgl1)).' s/d '.date('d-m-Y',strtotime($tgl2)),
                'STYLE_TABLE_PRINT_EXCEL' => "font-size:8pt !important;font-family: 'Tw Cen MT', sans-serif; !important" ,
                'GUDANG_KIRIM' => 'Gudang pengirim : '.$kode_gk_kirim_txt,
                'GUDANG_TERIMA' => 'Gudang penerima : '.$kode_gk_terima_txt,
                'TITLE_EXCEL' => $base->getLang('Pemakaian Barang di Unit/Bagian'),
        ));
        
        $tpl->assign(array(
              'Rekap Cost Item Usage' => ($is_cost=='yes')?$base->getLang('Rekap Pemakaian Barang di Unit/Bagian'):$base->getLang('Rekap Transfer Barang'),  
              'Kode'                  => $base->getLang('Barang'),
              'Tanggal'               => $base->getlang('Tanggal'),
              'Items'                 => $base->getLang('Items'),
              'Jumlah Kirim'          => $base->getLang('Jumlah Kirim'),
              'Nominal'               => $base->getlang('Nominal'),
              'KODE'                  => $base->getLang('KODE'),
              'Gudang Pengirim'       => $base->getLang('Gudang Pengirim'),
              'Gudang Tujuan'         => $base->getLang('Gudang Tujuan'),
              'Petugas'               => $base->getLang('Petugas'),
              'Periode'               => $base->getLang('Periode'),
              'VTGL1'                 => $tgl1,
              'VTGL2'                 => $tgl2,
              ''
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
        }
        if($kode_gk_terima!='-1')
        {
            $addsql .= " AND a.reff_kode_gk=$kode_gk_terima";
        }
        
        if($is_cost=='yes')
        {
            $gttid = '59';
        }
        else
        {
            $gttid = '52';
        }

	if($kat !=''){
            $addsql .= " AND b.kel_brg='".$kat."'";
        }
        $sql = "SELECT a.kode_brg,a.gltid, a.kode_gk, a.reff_kode_gk,
                        a.kode_satuan,a.reff_code,a.trans_date,
                        b.nama_brg, 
                        c.otoritas_d as pengirim, 
                        d.otoritas_d as penerima,
                        e.login_name, a.other_reff_code as kode_spbgk,
                        SUM(a.vol) as vol, SUM(a.credit) AS nominal                            
                FROM gl_transdetail a
                     LEFT JOIN mst_otoritas_d c	ON a.kode_gk = c.kode_otoritas_d
                     LEFT JOIN mst_otoritas_d d	ON a.reff_kode_gk = d.kode_otoritas_d,
                     mst_barang b, web_users e, gl_trans f
                WHERE a.vol<0
                     AND a.gttid={$gttid}
                     AND a.kode_brg=b.kode_brg
                     AND a.modify_id=e.pid AND a.gltid = f.gltid 
                     AND DATE(a.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2')
                     {$addsql}
                GROUP BY a.kode_brg,a.gltid,a.reff_code,a.trans_date, a.kode_gk, a.kode_satuan,
                        b.nama_brg, pengirim, penerima,a.other_reff_code, e.login_name, a.reff_kode_gk
                ORDER BY a.trans_date DESC";
        
    
        $rs = $base->dbquery($sql);
    
		$tpl->assign('PREVNEXT',$l);
		if($rs->EOF)
		{
			$tpl->assign('row','<tr><td align="left" colspan="11">Data tidak ditemukan</td></tr>');
		} 
		$no=1*$arr['row']*$maxnum;
		$det=0;
        $total = 0;
		while(!$rs->EOF)
		{
			$fungsi="<a href='#'><img border='0' src='images/icns/edit.gif' onClick=\"confirm_fungtion('?mod=farmasi_add_penerimaan_obat_alkes&act=2&id=".$rs->fields['gltid']."','2');\"></a>";
			//$fungsi='';
			$no++;
			
            $det++;
            $print = "<a id=\"print\" href='' onclick=\"window.open('print.php?mod=print_transfer&gltid=".$rs->fields['gltid']."&is_cost=yes','Window1','menubar=no,,,toolbar=no');\"><img border='0' title='Remove item' src='images/tb_print.png'></a>";
            $tpl->assignDynamic('row',array(
                'VNO'        => $no,
                'VKODE'      => $rs->fields['reff_code'],
                'VSPBGK'     => $rs->fields['kode_spbgk'],
                'VPETUGAS'   => $rs->fields['login_name'],
				'VTGL'       => date('d/m/Y',strtotime($rs->fields['trans_date'])),
                'VITEM'      => $rs->fields['kode_brg']." :: ".$rs->fields['nama_brg'],
                'VGD_TUJUAN' => $rs->fields['penerima'],
                'VGD_KIRIM'  => $rs->fields['pengirim'],
                'VJML'       => trim($rs->fields['vol'], "-")."&nbsp;".$rs->fields['kode_satuan'],
                'VNOMINAL'   => number_format($rs->fields['nominal'],2,',','.'),
                'VJML_REQ'   => $rs->fields['banyak'] ? $rs->fields['banyak']." ".$rs->fields['kode_satuan'] : "",
                'SID'        => MYSID,
              ));
			$total_item += trim($rs->fields['vol'], "-");
            $total = $total + $rs->fields['nominal'];
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}
        $tpl->assign('VTOTAL_ITEM',$total_item);
        $tpl->assign('VTOTAL',number_format($total,2,',','.'));
        
        $this->tpl = $tpl;
    }/*}}}*/

    function sub_laporan_penjualan_barang_konsinyasi_pasien($base)/*{{{*/
    {
        $tpl = $base->_get_tpl('filter_laporan_penjualan_barang_konsinyasi_pasien.html');
        $jenis_pasien = $this->get_var('jenis_pasien');
    
    $dp = New DateParse;
    $sql = "SELECT nama_pabrik, kode_pabrik 
        FROM mst_pabrik
        ORDER BY LOWER(nama_pabrik)";
    $rspabrik  = $base->dbquery($sql);
    $cb_pabrik = $rspabrik->GetMenu2('kodePabrik',$this->get_var('kodePabrik', 'ALL'),true,false,0,'class="textbox" id="kodePabrik"');
    
        $sql = "SELECT b.name_real, a.create_id  
        FROM transaksi a INNER JOIN person b ON a.create_id = b.pid  
                GROUP BY b.name_real, a.create_id
        ORDER BY LOWER(b.name_real)";
    $rsuser  = $base->dbquery($sql);
    $cb_user = $rsuser->GetMenu2('kodeUser',$this->get_var('kodeUser', 'ALL'),true,false,0,'class="textbox" id="kodeUser"');

    $sqljp = "SELECT nama_jenis, mjpid FROM mst_jenis_pasien ORDER BY mjpid";
    $rsjp = $base->dbQuery($sqljp);
    
        
    $sql = "SELECT nama_supp, kode_supp 
        FROM mst_supplier
        ORDER BY LOWER(nama_supp)";
    $rsSupp  = $base->dbquery($sql);
    $cb_pbf = $rsSupp->GetMenu2('kodeSupp',$this->get_var('kodeSupp', 'ALL'),true,false,0,'class="textbox" id="kodeSupp"');
    
    $sql = "(SELECT '-------- UMUM ---------' as ifirm_name, -1 as ifirm_id)
        UNION ALL
        (SELECT '---- ALL PENJAMIN -----' as ifirm_name, -2 as ifirm_id)
        UNION ALL
        (SELECT ifirm_name, ifirm_id 
        FROM insurance_firm
        WHERE is_penjamin IS TRUE
        ORDER BY LOWER(ifirm_name))";
    $rsPenjamin  = $base->dbquery($sql);
    $cb_penjamin = $rsPenjamin->GetMenu2('kodePenjamin',$this->get_var('kodePenjamin', 'ALL'),true,false,0,'class="textbox" id="kodePenjamin"');
    
    $sql = "SELECT otoritas_d AS nama_ruang, kode_otoritas_d AS kode_ruang 
        FROM mst_otoritas_d 
        ORDER BY LOWER(otoritas_d),otoritas_d";
    $rsKodeGK  = $base->dbquery($sql);
    $cb_ruangan = $rsKodeGK->GetMenu2('kodeGk',$this->get_var('kodeGk', 'ALL'),true,false,0,'class="textbox" id="kodeGk"');
    
    $sql = "SELECT name_formal, did 
        FROM department 
        --WHERE dept_type IN('0','1') AND is_del IS NOT TRUE
                WHERE is_dept_list IN ('2','3') AND  is_del = FALSE AND is_inactive = FALSE
        ORDER BY name_formal";
    $rsKodePoli  = $base->dbquery($sql);
    $cb_poli = $rsKodePoli->GetMenu2('kodePoli',$this->get_var('kodePoli', 'ALL'),true,false,0,'class="textbox" id="kodePoli"');
  
    $sql = "SELECT golongan,kode_golongan 
        FROM mst_golongan 
        ORDER BY golongan";
    $rsKodeGol = $base->dbquery($sql);
    $cb_gol = $rsKodeGol->GetMenu2('kodeGol',$this->get_var('kodeGol', 'ALL'),true,false,0,'class="textbox" id="kodeGol"');
    
    $sql = "SELECT kel_brg, REPLACE(kel_brg, '&', '||') AS id
        FROM mst_kel_brg 
        ORDER BY kel_brg";
    $rsKodeKat = $base->dbquery($sql);
    $cb_kat = $rsKodeKat->GetMenu2('kodeKat',$this->get_var('kodeKat', 'ALL'),true,false,0,'class="textbox" id="kodeKat"');
    
    $sql = "SELECT nama,pid
        FROM list_dokter 
        ORDER BY nama";
    $rsdokter = $base->dbquery($sql);
    $cb_dokter = $rsdokter->GetMenu2('kodedokter',$this->get_var('kodedokter', 'ALL'),true,false,0,'class="textbox" id="kodedokter"');
    
    //--6.Table Lokasi Barang di RS kedoya diisi dengan Commodity
    $sql_lokasi= "select keterangan,kode_lokasi from mst_lokasi ORDER BY keterangan"; 
    $rs_lokasi=$base->dbQuery($sql_lokasi); 
        $comb_lokasi=$rs_lokasi->getMenu2('lokasi',$lokasi,true,0,true,'class="textbox" id="lokasi"');
    $tpl->assign(array(
      'Periode'         => $base->getLang('Periode'),
      'Jenis Laporan'     => $base->getLang('Jenis Laporan'),
      'Pabrik'        => $base->getLang('Pabrik'),
      'PBF'         => $base->getLang('Suplier/PBF'),
      'Penjamin'        => $base->getLang('Penjamin'),
      'Gudang'        => $base->getLang('Gudang'),
      'Poliklinik'      => $base->getLang('Unit/Bagian'),
      'Golongan'        => $base->getLang('Golongan'),
      'Kategori'        => $base->getLang('Kategori'),
      'Dokter'        => $base->getLang('Dokter'),
      'Asal Pasien'       => $base->getLang('Asal Pasien'),
      'Nama Obat'       => $base->getLang('Nama Obat'),
      'Detail/Rekap'      => $base->getLang('Detail/Rekap'),
      'ASKES/NON ASKES'     => $base->getLang('Fornas/Non Fornas'),
      'Kategori Generik Obat' => $base->getLang('Generik/Non Generik'),
      'Nomor Rekam Medis'   => $base->getLang('Nomor Rekam Medis'),
      'Nama Pasien'       => $base->getLang('Nama Pasien'),
      'Nomor Registrasi'    => $base->getLang('Nomor Registrasi'),
      
      'tgl1'          => $this->get_var('tgl1', date('d-m-Y')),
      'tgl2'          => $this->get_var('tgl2', date('d-m-Y')),
      
      'ALL'         => $base->getLang('All'),
      
            'Laporan Penjualan Obat'            => $base->getLang('Laporan Penjualan Obat'),
            'Laporan Penjualan Obat Per Pasien'       => $base->getLang('Laporan Penjualan Obat Per Pasien'),
            'Laporan Penjualan Obat Per Penjamin'       => $base->getLang('Laporan Penjualan Obat Per Penjamin'),
            'Laporan Penjualan Obat Per Dokter'       => $base->getLang('Laporan Penjualan Obat Per Dokter'),
            'Laporan Penjualan Obat Per Departemen/Poliklinik' => $base->getLang('Laporan Penjualan Obat Per Departemen/Poliklinik'),
            'Laporan Penjualan Obat Per Golongan Barang'  => $base->getLang('Laporan Penjualan Obat Per Golongan Barang'),
            'Laporan Penjualan Obat Per Kategori Barang'  => $base->getLang('Laporan Penjualan Obat Per Kategori Barang'),
            'Laporan Penjualan Obat Psikotropika'       => $base->getLang('Laporan Penjualan Obat Psikotropika'),
            'Laporan Penjualan Obat Narkotika'        => $base->getLang('Laporan Penjualan Obat Narkotika'),
            'Laporan Penjualan Obat Per Pabrik'       => $base->getLang('Laporan Penjualan Obat Per Pabrik'),
            'Laporan Penjualan Obat Per Suplier/PBF'    => $base->getLang('Laporan Penjualan Obat Per Suplier/PBF'),
            'Laporan Penjualan Obat Per Dokter dan Per Pabrik' => $base->getLang('Laporan Penjualan Obat Per Dokter dan Per Pabrik'),
      'Laporan Penjualan Obat Per Commodity Barang'   => $base->getLang('Laporan Penjualan Obat Per Commodity Barang'),
      
      'CB_PABRIK'   => $cb_pabrik,
            'CB_USER'       => $cb_user,
      'CB_PBF'    => $cb_pbf,   
      'CB_PENJAMIN' => $cb_penjamin,  
      'CB_RUANGAN'  => $cb_ruangan,
      'CB_POLI'   => $cb_poli,
      'CB_GOL'    => $cb_gol,
      'CB_KAT'    => $cb_kat,
      'CB_DOK'    => $cb_dokter,
      
      'RAWAT INAP'  => $base->getLang('Rawat Inap'),
      'RAWAT JALAN' => $base->getLang('Rawat Jalan'),
      'OTC'     => $base->getLang('Penjualan Obat Bebas / Resep Luar'),
      
      'VITEM'     => '',
      
      'ASKES'     => $base->getLang('Fornas'),
      'NON ASKES'   => $base->getLang('Non Fornas'),
      
      'Generik'   => $base->getLang('Generik'),
      'Non Generik' => $base->getLang('Non Generik'),
      
      'VRM'     => '',
      'VNAMA'     => '',
      'VREG'      => '',
      
      'Detail'    => $base->getLang('Detail'),
      'Rekap'     => $base->getLang('Rekap'),
      'Comodity'    => $base->getLang('Commodity'),
      'CB_COM'    => $comb_lokasi,

      'VH'    => '<select name="h" id="h">'.$dp->get_combo_option_hour(date('H')).'</select>',
      'VI'    => '<select name="i" id="i">'.$dp->get_combo_option_minute(date('i')).'</select>',
      'VH2'    => '<select name="h2" id="h2">'.$dp->get_combo_option_hour(date('H')).'</select>',
      'VI2'    => '<select name="i2" id="i2">'.$dp->get_combo_option_minute(date('i')).'</select>',
       'JEN_PAS' => $base->getLang('Jenis Pasien'),
      'CB_JENPAS' => $rsjp->getMenu2('jenis_pasien', $jenis_pasien, true, false, 0, 'class="textbox" id="jenis_pasien"'),
      'VFROM' => '',
    ));
    
        $this->tpl = $tpl;  
  }/*}}}*/
	
	function sub_laporan_penjualan_barang($base)/*{{{*/
  {
        $tpl = $base->_get_tpl('filter_laporan_penjualan_barang.html');
        $jenis_pasien = $this->get_var('jenis_pasien');
		
    $dp = New DateParse;
		$sql = "SELECT nama_pabrik, kode_pabrik 
				FROM mst_pabrik
				ORDER BY LOWER(nama_pabrik)";
		$rspabrik  = $base->dbquery($sql);
		$cb_pabrik = $rspabrik->GetMenu2('kodePabrik',$this->get_var('kodePabrik', 'ALL'),true,false,0,'class="textbox" id="kodePabrik"');
		
        $sql = "SELECT b.name_real, a.create_id  
				FROM transaksi a INNER JOIN person b ON a.create_id = b.pid  
                GROUP BY b.name_real, a.create_id
				ORDER BY LOWER(b.name_real)";
		$rsuser  = $base->dbquery($sql);
		$cb_user = $rsuser->GetMenu2('kodeUser',$this->get_var('kodeUser', 'ALL'),true,false,0,'class="textbox" id="kodeUser"');

    $sqljp = "SELECT nama_jenis, mjpid FROM mst_jenis_pasien ORDER BY mjpid";
    $rsjp = $base->dbQuery($sqljp);
		
        
		$sql = "SELECT nama_supp, kode_supp 
				FROM mst_supplier
				ORDER BY LOWER(nama_supp)";
		$rsSupp  = $base->dbquery($sql);
		$cb_pbf = $rsSupp->GetMenu2('kodeSupp',$this->get_var('kodeSupp', 'ALL'),true,false,0,'class="textbox" id="kodeSupp"');
		
		$sql = "(SELECT '-------- UMUM ---------' as ifirm_name, -1 as ifirm_id)
				UNION ALL
				(SELECT '---- ALL PENJAMIN -----' as ifirm_name, -2 as ifirm_id)
				UNION ALL
				(SELECT ifirm_name, ifirm_id 
				FROM insurance_firm
				WHERE is_penjamin IS TRUE
				ORDER BY LOWER(ifirm_name))";
		$rsPenjamin  = $base->dbquery($sql);
		$cb_penjamin = $rsPenjamin->GetMenu2('kodePenjamin',$this->get_var('kodePenjamin', 'ALL'),true,false,0,'class="textbox" id="kodePenjamin"');
		
		$sql = "SELECT otoritas_d AS nama_ruang, kode_otoritas_d AS kode_ruang 
				FROM mst_otoritas_d 
				ORDER BY LOWER(otoritas_d),otoritas_d";
		$rsKodeGK  = $base->dbquery($sql);
		$cb_ruangan = $rsKodeGK->GetMenu2('kodeGk',$this->get_var('kodeGk', 'ALL'),true,false,0,'class="textbox" id="kodeGk"');
		
		$sql = "SELECT name_formal, did 
				FROM department 
				--WHERE dept_type IN('0','1') AND is_del IS NOT TRUE
                WHERE is_dept_list IN ('2','3') AND  is_del = FALSE AND is_inactive = FALSE
				ORDER BY name_formal";
		$rsKodePoli  = $base->dbquery($sql);
		$cb_poli = $rsKodePoli->GetMenu2('kodePoli',$this->get_var('kodePoli', 'ALL'),true,false,0,'class="textbox" id="kodePoli"');
	
		$sql = "SELECT golongan,kode_golongan 
				FROM mst_golongan 
				ORDER BY golongan";
		$rsKodeGol = $base->dbquery($sql);
		$cb_gol = $rsKodeGol->GetMenu2('kodeGol',$this->get_var('kodeGol', 'ALL'),true,false,0,'class="textbox" id="kodeGol"');
		
		$sql = "SELECT kel_brg, REPLACE(kel_brg, '&', '||') AS id
				FROM mst_kel_brg 
				ORDER BY kel_brg";
		$rsKodeKat = $base->dbquery($sql);
		$cb_kat = $rsKodeKat->GetMenu2('kodeKat',$this->get_var('kodeKat', 'ALL'),true,false,0,'class="textbox" id="kodeKat"');
		
		$sql = "SELECT nama,pid
				FROM list_dokter 
				ORDER BY nama";
		$rsdokter = $base->dbquery($sql);
		$cb_dokter = $rsdokter->GetMenu2('kodedokter',$this->get_var('kodedokter', 'ALL'),true,false,0,'class="textbox" id="kodedokter"');
		
		//--6.Table Lokasi Barang di RS kedoya diisi dengan Commodity
		$sql_lokasi= "select keterangan,kode_lokasi from mst_lokasi ORDER BY keterangan"; 
		$rs_lokasi=$base->dbQuery($sql_lokasi); 
    		$comb_lokasi=$rs_lokasi->getMenu2('lokasi',$lokasi,true,0,true,'class="textbox" id="lokasi"');

    $loggedin_pid = $this->S['userdata']->pid;
    $url_nodejs = $base->dbGetOne("SELECT data from configs_rs WHERE confname = 'ip_nodejs'");

    //material group
		$kode_bentuk = $this->get_var('kode_bentuk');
    $rsbentuk = $base->dbquery("SELECT bentuk, kode_bentuk FROM mst_bentuk ORDER BY bentuk");
    $cbbentuk = $rsbentuk->getMenu2('kode_bentuk', $kode_bentuk, true, false, 0, "class='textbox' id='kode_bentuk'");

		$tpl->assign(array(
		 	'Periode' 				=> $base->getLang('Periode'),
			'Jenis Laporan' 		=> $base->getLang('Jenis Laporan'),
			'Pabrik' 				=> $base->getLang('Pabrik'),
			'PBF'	 				=> $base->getLang('Suplier/PBF'),
			'Penjamin'				=> $base->getLang('Penjamin'),
			'Gudang' 				=> $base->getLang('Gudang'),
			'Poliklinik' 			=> $base->getLang('Unit/Bagian'),
			'Golongan' 				=> $base->getLang('Golongan'),
			'Kategori' 				=> $base->getLang('Kategori'),
			'Dokter' 				=> $base->getLang('Dokter'),
			'Asal Pasien' 			=> $base->getLang('Asal Pasien'),
			'Nama Obat' 			=> $base->getLang('Nama Obat'),
			'Detail/Rekap' 			=> $base->getLang('Detail/Rekap'),
			'ASKES/NON ASKES' 		=> $base->getLang('Fornas/Non Fornas'),
			'Kategori Generik Obat' => $base->getLang('Generik/Non Generik'),
			'Nomor Rekam Medis' 	=> $base->getLang('Nomor Rekam Medis'),
			'Nama Pasien' 			=> $base->getLang('Nama Pasien'),
			'Nomor Registrasi' 		=> $base->getLang('Nomor Registrasi'),
			
			'tgl1'					=> $this->get_var('tgl1', date('d-m-Y')),
			'tgl2'					=> $this->get_var('tgl2', date('d-m-Y')),
			
			'ALL'					=> $base->getLang('All'),
			
            'Laporan Penjualan Obat' 						=> $base->getLang('Laporan Penjualan Obat'),
            'Laporan Penjualan Obat New' 						=> $base->getLang('Laporan Penjualan Obat New'),
            'Laporan Penjualan Obat Per Pasien' 			=> $base->getLang('Laporan Penjualan Obat Per Pasien'),
            'Laporan Penjualan Obat Per Penjamin' 			=> $base->getLang('Laporan Penjualan Obat Per Penjamin'),
            'Laporan Penjualan Obat Per Dokter' 			=> $base->getLang('Laporan Penjualan Obat Per Dokter'),
            'Laporan Penjualan Obat Per Departemen/Poliklinik' => $base->getLang('Laporan Penjualan Obat Per Departemen/Poliklinik'),
            'Laporan Penjualan Obat Per Golongan Barang' 	=> $base->getLang('Laporan Penjualan Obat Per Golongan Barang'),
            'Laporan Penjualan Obat Per Kategori Barang' 	=> $base->getLang('Laporan Penjualan Obat Per Kategori Barang'),
            'Laporan Penjualan Obat Psikotropika' 			=> $base->getLang('Laporan Penjualan Obat Psikotropika'),
            'Laporan Penjualan Obat Narkotika' 				=> $base->getLang('Laporan Penjualan Obat Narkotika'),
            'Laporan Penjualan Obat Per Pabrik' 			=> $base->getLang('Laporan Penjualan Obat Per Pabrik'),
            'Laporan Penjualan Obat Per Suplier/PBF' 		=> $base->getLang('Laporan Penjualan Obat Per Suplier/PBF'),
            'Laporan Penjualan Obat Per Dokter dan Per Pabrik' => $base->getLang('Laporan Penjualan Obat Per Dokter dan Per Pabrik'),
	    'Laporan Penjualan Obat Per Commodity Barang' 	=> $base->getLang('Laporan Penjualan Obat Per Commodity Barang'),
			
			'CB_PABRIK'		=> $cb_pabrik,
            'CB_USER'       => $cb_user,
			'CB_PBF'		=> $cb_pbf,		
			'CB_PENJAMIN'	=> $cb_penjamin,	
			'CB_RUANGAN'	=> $cb_ruangan,
			'CB_POLI'		=> $cb_poli,
			'CB_GOL'		=> $cb_gol,
			'CB_KAT'		=> $cb_kat,
			'CB_DOK'		=> $cb_dokter,
			'CB_BENTUK' => $cbbentuk,
			
			'RAWAT INAP'	=> $base->getLang('Rawat Inap'),
			'RAWAT JALAN'	=> $base->getLang('Rawat Jalan'),
			'OTC'			=> $base->getLang('Penjualan Obat Bebas / Resep Luar'),
			
			'VITEM'			=> '',
			
			'ASKES'			=> $base->getLang('Fornas'),
			'NON ASKES'		=> $base->getLang('Non Fornas'),
			
			'Generik'		=> $base->getLang('Generik'),
			'Non Generik'	=> $base->getLang('Non Generik'),
			
			'VRM'			=> '',
			'VNAMA'			=> '',
			'VREG'			=> '',
			
			'Detail'		=> $base->getLang('Detail'),
			'Rekap'			=> $base->getLang('Rekap'),
			'Comodity'		=> $base->getLang('Commodity'),
      'CB_COM'    => $comb_lokasi,

      'VH'    => '<select style="width:50px;" name="h" id="h">'.$dp->get_combo_option_hour(date('H')).'</select>',
      'VI'    => '<select style="width:50px;" name="i" id="i">'.$dp->get_combo_option_minute(date('i')).'</select>',
      'VH2'    => '<select style="width:50px;" name="h2" id="h2">'.$dp->get_combo_option_hour(date('H')).'</select>',
      'VI2'    => '<select style="width:50px;" name="i2" id="i2">'.$dp->get_combo_option_minute(date('i')).'</select>',
       'JEN_PAS' => $base->getLang('Jenis Pasien'),
      'CB_JENPAS' => $rsjp->getMenu2('jenis_pasien', $jenis_pasien, true, false, 0, 'class="textbox" id="jenis_pasien"'),
      'VFROM' => '',
      'LOGGEDIN_PID' => $loggedin_pid,
      'URL_NODEJS' => $url_nodejs,
		));
		
        $this->tpl = $tpl;  
	}/*}}}*/
    
    
	/** 
	 * act_laporan_penjualan_barang
	 * laporan penjualan barang terbaru, sudah bisa menampilkan detail obat racikan
	 * modified by cv 26 Juni 2015
	 */    
 	function sub_act_laporan_penjualan_barang($base)/*{{{*/
  {     
		//B: use_db_mirror
		$use_db_mirror = $this->_check_use_db_mirror($base);
                if($use_db_mirror == 't') {
                        $db = $base->db; // simpan state $base->db ke variabel sementara
                        $base->db = $base->db2; // ubah variabel $base->db jadi diarahkan ke $base->db2 (server report)

                        $base->dbQuery("set statement_timeout=0"); // no timeout
                        $base->dbQuery("set work_mem to '1GB'"); // set work memory
		}	
		//E: use_db_mirror
  
//	if($_SESSION['userdata']->pid==1) $base->db->debug = true;
   
    $tgl1     = $this->get_var('tgl1');
    $h        = $this->get_var('h');
    $i        = $this->get_var('i');
    $tgl2     = $this->get_var('tgl2');
    $h2       = $this->get_var('h2');
    $i2       = $this->get_var('i2');
    $jenis_laporan  = $this->get_var('jenis_laporan');

    $tampil_jam = $this->get_var('tampil_jam','false');

    $kodePabrik   = $this->get_var('kodePabrik');
    $kodeSupp   = $this->get_var('kodeSupp');
    $kodePenjamin = $this->get_var('kodePenjamin');
    $kodeGk     = $this->get_var('kodeGk');
    $kodePoli   = $this->get_var('kodePoli');
    $kodeGol    = $this->get_var('kodeGol');
    #$kodeKat   = $this->get_var('kodeKat');
    $kodeKat    = str_replace('||', '&', $this->get_var('kodeKat'));
    $kodedokter   = $this->get_var('kodedokter');
    $asal_pasien  = $this->get_var('asal_pasien');
    $item     = $this->get_var('item');
    $jenis_obat   = $this->get_var('jenis_obat');
    $generik    = $this->get_var('generik');
    $no_rm      = $this->get_var('no_rm');
    $no_rm      = str_replace("/","",$no_rm);
    $no_rm      = str_replace("-","",$no_rm);
    $no_rm      = intval($no_rm);
    $nama_pasien  = $this->get_var('nama_pasien');
    $no_reg     = $this->get_var('no_reg');
    $is_rekap   = $this->get_var('is_rekap');
    $lokasi     = $this->get_var('lokasi');
    
    $is_excel   = $this->get_var('is_excel');
    $kodeUser   = $this->get_var('kodeUser');
    $jenis_pasien     = $this->get_var('jenis_pasien');
    $status_payment     = $this->get_var('status_payment');
    $kode_bentuk = $this->get_var('kode_bentuk');
        
        $is_racikan     = $this->get_var('is_racikan');
        $from     = $this->get_var('from');

    
        
    $viewsupplier = 'style="display:none"';
    
    $sqlwhere = '';
    $sqlgl = '';
    $sqlwheremain = '';
        $sqlorderby_main = ($is_rekap == 1) ? ' a.input_date,a.no_resep, a.kode_trans_d ,a.subid' : '';
    
      if ($jenis_laporan == 'obat_new') {
        $tpl = $base->_get_tpl('laporan_penjualan_barang_perobat_new.html');
      } else {
        $tpl = $base->_get_tpl('laporan_penjualan_barang_perobat.html');
      }
    
        $tpl->defineDynamicBlock(array('list','xls'));
    
    if ($is_excel == '1') 
    {
      $this->no_format_money =true;
      
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=Laporan_Penjualan_Obat_dan_Alkes.xls');
      
      $filename = $base->kcfg['basedir']."/images/style.css";
      $fd       = fopen ($filename, "r");
      $css      = fread ($fd, filesize ($filename));
      fclose ($fd);
      
      $tpl->assign('STYLE.CSS'  , $css);
      
      $tpl->assign(array('xls' => ''));
    }
    
    $header_print = $this->temp_kop_surat($base);
    $header_excel = $this->temp_kop_excel($base);
    $tpl->assign(array(
        'header_print' => ($exc != 't') ? $header_print : '',
        'header_excel' => ($exc == 't') ? $header_excel : '',
    ));
     
    // sek kosong pada variable yang tidak dipakai
    if($jenis_laporan == 'obat' || $jenis_laporan == 'obat_new') 
    {
      $title = $from == 'optik' ? $base->getLang('Laporan Penjualan Frame & Aksesoris Kacamata') : $base->getLang('Laporan Penjualan Obat');
      $kodePabrik   = '';
      $kodeSupp   = '';
      $kodePenjamin = '';
      $kodedokter   = '';
    }
    if($jenis_laporan == 'pasien' || $jenis_laporan == 'pasien_konsi')
    {
      $title = $from == 'optik' ? $base->getLang('Laporan Penjualan Frame & Aksesoris Kacamata Per Pasien') : ($jenis_laporan == 'pasien_konsi') ? $base->getLang('Laporan Penjualan Obat Konsinyasi Per Pasien'): $base->getLang('Laporan Penjualan Obat Per Pasien');
      $kodePabrik   = '';
      $kodeSupp   = '';
      $kodePenjamin = '';
      $kodeGk     = '';
      $kodePoli   = '';
      $kodeGol    = '';
      $kodeKat    = '';
      $asal_pasien  = '';
      $jenis_obat   = '';
      $generik    = '';
      $kodedokter   = '';
    }
    if($jenis_laporan == 'penjamin')
    {
      $title = $from == 'optik' ? $base->getLang('Laporan Penjualan Frame & Aksesoris Kacamata Per Penjamin') : $base->getLang('Laporan Penjualan Obat Per Penjamin');
      $kodePabrik   = '';
      $kodeSupp   = '';
      $kodeGk     = '';
      $kodePoli   = '';
      $kodeGol    = '';
      $kodeKat    = '';
    
      $jenis_obat   = '';
      $generik    = '';
      $kodedokter   = '';
    }
    if($jenis_laporan == 'dokter') 
    {
      $title = $from == 'optik' ? $base->getLang('Laporan Penjualan Frame & Aksesoris Kacamata Per Dokter') : $base->getLang('Laporan Penjualan Obat Per Dokter');
      $kodePabrik   = '';
      $kodeSupp   = '';
      //$kodePenjamin = '';
      $kodeGk     = '';
      $kodeGol    = '';
      $kodeKat    = '';
      $jenis_obat   = '';
      $generik    = '';
      $sqlorderby_main = " a.nama_dokter, ".$sqlorderby_main;
    }
    if($jenis_laporan == 'departemen') 
    {
      $title = $from == 'optik' ? $base->getLang('Laporan Penjualan Frame & Aksesoris Kacamata Per Departemen/Poliklinik') : $base->getLang('Laporan Penjualan Obat Per Departemen/Poliklinik');
      $kodePabrik   = '';
      $kodeSupp   = '';
      $kodePenjamin = '';
      $kodeGol    = '';
      $kodeKat    = '';
      $kodedokter   = '';
      $asal_pasien  = ''; 
    }
    if($jenis_laporan == 'golongan') 
    {
      $title = $from == 'optik' ? $base->getLang('Laporan Penjualan Frame & Aksesoris Kacamata Per Golongan Barang') : $base->getLang('Laporan Penjualan Obat Per Golongan Barang');
      $kodePabrik   = '';
      $kodeSupp   = '';
      $kodePenjamin = '';
      $kodeGk     = '';
      $kodePoli   = '';
      $kodeKat    = '';
      $kodedokter   = '';
      $asal_pasien  = '';
      $jenis_obat   = '';
      $generik    = '';
    }
    if($jenis_laporan == 'comodity') 
    {
      $title = $from == 'optik' ? $base->getLang('Laporan Penjualan Frame & Aksesoris Kacamata Per Commodity Barang') : $base->getLang('Laporan Penjualan Obat Per Commodity Barang');
      $kodePabrik   = '';
      $kodeSupp   = '';
      $kodePenjamin = '';
      $kodeGk     = '';
      $kodePoli   = '';
      $kodeKat    = '';
      $kodedokter   = '';
      $asal_pasien  = '';
      $jenis_obat   = '';
      $generik    = '';
    }
    if($jenis_laporan == 'kategori')
    {
      $title = $from == 'optik' ? $base->getLang('Laporan Penjualan Frame & Aksesoris Kacamata Per Kategori Barang') : $base->getLang('Laporan Penjualan Obat Per Kategori Barang');
      $kodePabrik   = '';
      $kodeSupp   = '';
      $kodePenjamin = '';
      $kodeGk     = '';
      $kodePoli   = '';
      $kodeGol    = '';
      $kodedokter   = '';
      $asal_pasien  = '';
      $jenis_obat   = '';
      $generik    = '';
    }
    if($jenis_laporan == 'psikotropika')
    {
      $title = $from == 'optik' ? $base->getLang('Laporan Penjualan Frame & Aksesoris Kacamata Psikotropika') : $base->getLang('Laporan Penjualan Obat Psikotropika');
      $kodePabrik   = '';
      $kodeSupp   = '';
      $kodePenjamin = '';
      $kodeGk     = '';
      $kodePoli   = '';
      $kodeGol    = '';
      $kodeKat    = '';
      $kodedokter   = '';
      $asal_pasien  = '';
      $jenis_obat   = '';
      $generik    = '';
      //$sqlwheremain = ' AND b.obat_khusus = 1 ';
      $sqlwheremain = " AND b.kode_benbrg='M014'";
    }
    if($jenis_laporan == 'narkotika')
    {
      $title = $from == 'optik' ? $base->getLang('Laporan Penjualan Frame & Aksesoris Kacamata Narkotika') : $base->getLang('Laporan Penjualan Obat Narkotika');
      $kodePabrik   = '';
      $kodeSupp   = '';
      $kodePenjamin = '';
      $kodeGk     = '';
      $kodePoli   = '';
      $kodeGol    = '';
      $kodeKat    = '';
      $kodedokter   = '';
      $asal_pasien  = '';
      $jenis_obat   = '';
      $generik    = '';
      //$sqlwheremain = ' AND b.obat_khusus = 2 ';
      $sqlwheremain = " AND b.kode_benbrg='M010'";
    }
    if($jenis_laporan == 'pabrik')
    {
      $title = $from == 'optik' ? $base->getLang('Laporan Penjualan Frame & Aksesoris Kacamata Per Pabrik') : $base->getLang('Laporan Penjualan Obat Per Pabrik');
      $kodeSupp   = '';
      $kodePenjamin = '';
      $kodeGk     = '';
      $kodePoli   = '';
      $kodeGol    = '';
      $kodeKat    = '';
      $kodedokter   = '';
      $asal_pasien  = '';
      $jenis_obat   = '';
      $generik    = '';
      $no_rm      = '';
      $nama_pasien  = '';
      $no_reg     = '';
      $sqlorderby_main = " d.nama_pabrik, ".$sqlorderby_main;
    }
    if($jenis_laporan == 'suplier')
    {
      $title = $from == 'optik' ? $base->getLang('Laporan Penjualan Frame & Aksesoris Kacamata Per Suplier/PBF') : $base->getLang('Laporan Penjualan Obat Per Suplier/PBF');
      $kodePabrik   = '';
      $kodePenjamin = '';
      $kodeGk     = '';
      $kodePoli   = '';
      $kodeGol    = '';
      $kodeKat    = '';
      $kodedokter   = '';
      $asal_pasien  = '';
      $jenis_obat   = '';
      $generik    = '';
      $no_rm      = '';
      $nama_pasien  = '';
      $no_reg     = '';
      
      $viewsupplier = "";
      
      if($kodeSupp!='')
        $sqlorderby_main = " e.nama_supp, ".$sqlorderby_main;
    }
        if($jenis_laporan == 'dokter_pabrik')
        {
            $title = $from == 'optik' ? $base->getLang('Laporan Penjualan Frame & Aksesoris Kacamata Per Dokter dan Per Pabrik') : $base->getLang('Laporan Penjualan Obat Per Dokter dan Per Pabrik');
      //$kodePabrik   = '';
      $kodeSupp   = '';
      $kodePenjamin = '';
      $kodeGk     = '';
      $kodeGol    = '';
      $kodeKat    = '';
      $jenis_obat   = '';
      $generik    = '';
      //$sqlorderby_main = " a.nama_dokter, ".$sqlorderby_main;
            
      //$kodePoli   = '';
      //$kodedokter   = '';
      //$asal_pasien  = '';
      //$no_rm      = '';
      //$nama_pasien  = '';
      //$no_reg     = '';
      $sqlorderby_main = "a.nama_dokter, d.nama_pabrik, ".$sqlorderby_main;
        }
        
    $tpl->assign(array(
      'TITLE'   => $title,
      'Periode Tanggal' => $base->getLang('Periode'),
      'VTGL1'   => $tgl1,
      'VTGL2'   => $tgl2,
      'Tanggal'   => $base->getLang('Tanggal'),
      'DEPT'    => $base->getLang('Departemen'),
      'RUANG'   => $base->getLang('Gudang'),
      'USER'    => $base->getLang('User'),
      'Nama Item' => $base->getLang('NamaItem'),
      'Satuan'  => $base->getLang('Satuan'),
      'JML'     => $base->getLang('Jumlah'),
      'Subtotal'  => $base->getLang('Subtotal'),
      'Pasien'  => $base->getLang('Pasien'),
      'Dokter'  => $base->getLang('Dokter'),
      'NOREG'   => $base->getLang('No Reg'),
      'No.RM'   => $base->getLang('No RM'),
      'Nama'    => $base->getLang('Nama'),
      'No.Resep'  => $base->getLang('No.Resep'),
            'TANGGAL_LENGKAP' => date('d F Y'),
            'KOTA'            => $base->dbGetOne("SELECT data FROM configs WHERE confname='city'"),
            'JABATAN'         => $base->dbGetOne("SELECT data FROM configs WHERE confname='jab_01'"),
            'NAME'            => $base->dbGetOne("SELECT data FROM configs WHERE confname='nama_01'"),
            'NIP'             => $base->dbGetOne("SELECT data FROM configs WHERE confname='nip_01'"),     
      'VIEWSUPPLIER'    => $viewsupplier,
            'VIEWPABRIK'   => ($jenis_laporan == 'dokter_pabrik' || $jenis_laporan == 'pabrik')? '':'style="display:none"',//icep 04082014
      'kategori_barang' => $kodeKat,
      'VIEWPASIENKONSI'=> $jenis_laporan == 'pasien_konsi' ? 'style="display:none"' : '',
      'SID'=> MYSID,
    ));

    // PF-230627-TC95257-laporan_penjualan_obat_excel[AI] START
    $tgl1_periode = $tgl1;
    $tgl2_periode = $tgl2;
    // PF-230627-TC95257-laporan_penjualan_obat_excel[AI] END

    $tgl1 = explode("-",$tgl1);
    $tgl2 = explode("-",$tgl2);
    
    $mydate1 = $tgl1[2].'-'.$tgl1[1].'-'.$tgl1[0];
    $mydate2 = $tgl2[2].'-'.$tgl2[1].'-'.$tgl2[0];
        
    // FILTERING    
    if($kodePabrik!='') 
      $sqlwheremain .= " AND b.kode_pabrik = '".$kodePabrik."' ";
      
    if($kodeSupp!='')
      $sqlwheremain .= " AND c.kode_supp = '".$kodeSupp."' ";
    
    /*if($kodePenjamin!='')
    {
      if($kodePenjamin=='-1') // UMUM
        $sqlwhere .= ' AND (CASE WHEN a.bpid IS NULL THEN a.is_dijamin IS NOT TRUE ELSE a.amount <> 0 END) ';
      if($kodePenjamin=='-2') // ALL DIJAMIN
        $sqlwhere .= ' AND (CASE WHEN a.bpid IS NULL THEN a.is_dijamin IS TRUE ELSE a.potongan <> 0 END) ';
      if($kodePenjamin > 0)
        $sqlwhere .= ' AND f.ifirm_id = '.$kodePenjamin.' AND (CASE WHEN a.bpid IS NULL THEN a.is_dijamin IS TRUE ELSE a.potongan <> 0 END) ';
    }*/
    
    if($this->get_var('kodePenjamin')!='')
    {
      if($this->get_var('kodePenjamin')=='-1') // UMUM
        #$sqlwhere .= ' AND f.ifirm_id IS NULL ';
        $sqlwhere .= ' AND a.ifirm_id IS NULL ';
      if($this->get_var('kodePenjamin')=='-2') // ALL DIJAMIN
        #$sqlwhere .= ' AND f.ifirm_id IS NOT NULL ';
        $sqlwhere .= ' AND a.ifirm_id IS NOT NULL ';
      if($this->get_var('kodePenjamin')=='-3') // ALL
              $sqlwhere .= '';
      if($this->get_var('kodePenjamin') > 0)
        #$sqlwhere .= ' AND f.ifirm_id = '.$this->get_var('kodePenjamin').' ';
        $sqlwhere .= ' AND a.ifirm_id = '.$this->get_var('kodePenjamin').' ';
    }
      
    if($kodeGk!='')
    {
      $sqlwhere .= ' AND c.kode_gk = '.$kodeGk.' ';
      $sqlgl .= ' AND kode_gk = '.$kodeGk.' ';
    }
      
    if($kodePoli!='')
      $sqlwhere .= ' AND f.current_dept_nr = '.$kodePoli.' ';
      
    if($kodeGol!='')
      $sqlwheremain .= " AND b.kode_golbrg = '".$kodeGol."' ";
    if($lokasi!='')
      $sqlwheremain .= " AND b.kode_lokasi = ".$lokasi." ";
    if($kode_bentuk!='')
      $sqlwheremain .= " AND b.kode_benbrg = '".$kode_bentuk."' ";
      
    if($kodeKat!='')
      $sqlwheremain .= " AND b.kel_brg = '".$kodeKat."' ";
      
    if($kodedokter != '')
    {
      $sqlwhere .= " AND a.doctor_id = '".$kodedokter."' ";
    }
    
    if($asal_pasien==2) // RJ
      $sqlwhere .= ' AND f.is_inpatient IS NOT TRUE AND f.pid <> 0 ';
    if($asal_pasien==3) // RI
      $sqlwhere .= ' AND f.is_inpatient IS TRUE ';
    if($asal_pasien==4) // OTC
      $sqlwhere .= ' AND f.pid = 0 ';
      
    if ($item != '')
    {
      /*
      $sqlwhere .= " AND LOWER((CASE WHEN LOWER(a.title) = 'retur' THEN a.description ELSE
                        (CASE WHEN gl.kode_brg = 'OBT00000' THEN b.nama_barang ELSE br.nama_brg END)
                      END)) LIKE '%".strtolower(trim($item))."%'";
      */

      $sqlwhere .= " AND LOWER(CASE WHEN LOWER(a.title) = 'retur' THEN a.description
                      ELSE (CASE WHEN gl.kode_brg = 'OBT00000' THEN b.nama_barang ELSE br.nama_brg END)
                      END) LIKE LOWER(TRIM('%$item%'))";
    }
 
    if($jenis_obat==2)
      $sqlwheremain .= " AND b.is_askes IS TRUE ";
    if($jenis_obat==3)
      $sqlwheremain .= " AND b.is_askes IS NOT TRUE ";
     /* 
    if($generik==3)
      $sqlwheremain .= " AND b.generik = '1' ";
    if($generik==2)
      $sqlwheremain .= " AND b.generik = '0' ";
    if($generik==4)
      $sqlwheremain .= " AND b.generik = '2' ";
      */
     if($generik != '') $sqlwheremain .= "AND b.generik = '".$generik."'";


    if($no_rm!='')
      $sqlwhere .= " AND f.pid = ".$no_rm." ";
      
    if($nama_pasien!='')
      $sqlwhere .= " AND (LOWER(coalesce(f.nama_bebas,'')||coalesce(j.name_real,'')) like '%".strtolower($nama_pasien)."%') ";
      //$sqlwhere .= " AND (LOWER(f.nama_bebas) like '%".strtolower($nama_pasien)."%' OR LOWER(j.name_real) like '%".strtolower($nama_pasien)."%') ";
    
        if($kodeUser!='')
      $sqlwhere .= " AND c.create_id = ".strtolower($kodeUser);
      
    if($no_reg!='')
      $sqlwhere .= " AND f.no_reg = '".$no_reg."' ";

    if($jenis_pasien!='')
      $sqlwheremain .= " AND a.fgid_jp = '".$jenis_pasien."' ";
          
        if($is_racikan==2)
          $sqlwheremain .= " AND a.kode_brg_x='OBT00000' ";
        if($is_racikan==3)
          $sqlwheremain .= " AND a.kode_brg_x!='OBT00000' ";

    if($tampil_jam=='true')
    {
      $stgl = $mydate1.' '.$h.':'.$i.':00';
      $etgl = $mydate2.' '.$h2.':'.$i2.':59';
    }
    else
    {
      $stgl = $mydate1;
      $etgl = $mydate2;
    }

    if ($status_payment == 2)
      $sqlwhere .= " AND a.amount > 0";
    elseif ($status_payment == 3)
      $sqlwhere .= " AND a.potongan > 0";

    if ($from == 'optik') {
      $sqlgl .= " AND DATE(trans_date) BETWEEN '$mydate1' AND '$mydate2'";
      $sqlwhere .= " AND DATE(a.input_date) BETWEEN '$mydate1' AND '$mydate2'";
      
      if ($kodeKat == '')
        $sqlwheremain .= " AND b.kel_brg IN ('AKSESORIS OPTIK', 'FRAME OPTIK', 'KACAMATA BACA & APHAKIA')";
    } else {
	    //$sqlgl .= " AND TO_CHAR(trans_date, 'YYYY-MM-DD HH24:MI') BETWEEN '$stgl' AND '$etgl'";	
       /*$sqlgl .= " 
         AND date(trans_date) BETWEEN date('$stgl') AND date('$etgl')
         AND trans_date BETWEEN '$stgl' AND '$etgl'";*/

        if($tampil_jam=='true')
        {
            $sqlgl .= " AND trans_date BETWEEN '$stgl' AND '$etgl'";
            $sqlwhere .= " AND a.input_date BETWEEN '$stgl' AND '$etgl'";
        }
        else
        {
            $sqlgl .= " AND DATE(trans_date) BETWEEN '$stgl' AND '$etgl'";
            $sqlwhere .= " AND DATE(a.input_date) BETWEEN '$stgl' AND '$etgl'";            
        }
    }
  

  

    $fields_date = "'-' as input_date";
    $group_fields = "";
    if($jenis_laporan == 'pasien_konsi')
    {
      $sqlwhere .= " AND b.kode_brg IN (SELECT kode_brg FROM mst_barang where kel_brg in (SELECT kel_brg FROM mst_kel_brg WHERE is_consignee = 't'))";
      $fields_date = " a.input_date as input_date";
      $group_fields = " a.input_date,";
    }




  if($jenis_laporan=='pasien'){
      $sql = "SELECT {$fields_date} ,'-' as  nama_user, 
            '-' as title, '-' as is_paket,
            '-' as kode_brg,
            '-' as nama_barang,
            '-' as kode_satuan, 
            count((CASE WHEN LOWER(a.title) = 'retur' THEN i.kode_brg ELSE b.kode_brg END)) as banyak,
            sum(a.amount) as amount, sum(a.potongan) as potongan, sum(a.discount) as discount
            ,f.no_reg,f.pid 
            ,(CASE WHEN f.pid = 0 THEN f.nama_bebas ELSE j.name_real END) as nama_pasien , 
            '-' as no_resep,
            '-' as nama_dokter, 
            (CASE WHEN f.is_inpatient IS TRUE THEN k.class_name||' :'||k.room_prefix||'['||k.bed_prefix||']' ELSE g.name_formal END) as departemen  ,
            '-' as gudang
            --,(CASE WHEN f.ifirm_id IS NOT NULL THEN ifirm_name ELSE 'UMUM' END) ifirm_name
            ,(CASE WHEN a.ifirm_id IS NOT NULL THEN ifirm_name ELSE 'UMUM' END) ifirm_name

          FROM bill_patient_row a 
             LEFT JOIN transaksi_d b ON (a.bill_id = b.kode_trans_d )
             LEFT JOIN transaksi c ON b.kode_trans = c.kode_trans
             LEFT JOIN person d ON a.create_id = d.pid
             LEFT JOIN person e ON a.doctor_id = e.pid
             LEFT JOIN regpatient f ON a.regpid = f.regpid
             --LEFT JOIN insurance_firm l ON (f.ifirm_id=l.ifirm_id)
             LEFT JOIN insurance_firm l ON (a.ifirm_id=l.ifirm_id)
             LEFT JOIN person j ON j.pid = f.pid
             LEFT JOIN vhotel_allbed k ON f.current_bed_nr = k.hbid
             LEFT JOIN department g ON f.current_dept_nr = g.did
             LEFT JOIN mst_otoritas_d h ON h.kode_otoritas_d = c.kode_gk
             LEFT JOIN (
                  SELECT kode_brg, kode_satuan, SUM(vol) as banyak, other_id, reff_code, gltid
                  FROM gl_transdetail
                  WHERE gttid = 55
                      --AND (DATE(trans_date) BETWEEN '$mydate1' AND '$mydate2')
                      --AND TO_CHAR(trans_date, 'YYYY-MM-DD HH24:MI') BETWEEN '$stgl' AND '$etgl'
                      AND gttid_type = 1
                      ".$sqlgl."
                  GROUP BY kode_brg, kode_satuan, other_id, reff_code, gltid
                  ) i ON a.retur_bprid = i.other_id
                    -- biar ga duplikat di filter BILL_ID nya
                                 AND i.gltid = a.bill_id
          WHERE a.bphid IN (16,29,30,40,43)
              --AND (DATE(a.input_date) BETWEEN '$mydate1' AND '$mydate2')
              --AND TO_CHAR(a.input_date, 'YYYY-MM-DD HH24:MI') BETWEEN '$stgl' AND '$etgl'
              ".$sqlwhere."
          GROUP BY {$group_fields} f.no_reg,f.pid,ifirm_name
            ,f.nama_bebas,j.name_real
            ,f.is_inpatient,k.class_name,k.room_prefix,k.bed_prefix,g.name_formal
            --,f.no_reg, (CASE WHEN f.ifirm_id IS NOT NULL THEN ifirm_name ELSE 'UMUM' END)
            ,f.no_reg, (CASE WHEN a.ifirm_id IS NOT NULL THEN ifirm_name ELSE 'UMUM' END)
          ORDER BY f.no_reg,f.pid";
  }
  elseif ($jenis_laporan == 'pasien_konsi')
  {
    $sql = "SELECT {$fields_date} ,'-' as  nama_user, 
            '-' as title, '-' as is_paket,
            '-' as kode_brg,
            '-' as nama_barang,
            '-' as kode_satuan, 
            count((CASE WHEN LOWER(a.title) = 'retur' THEN i.kode_brg ELSE b.kode_brg END)) as banyak,
            sum(a.amount) as amount, sum(a.potongan) as potongan, sum(a.discount) as discount
            ,f.no_reg,f.pid 
            ,(CASE WHEN f.pid = 0 THEN f.nama_bebas ELSE j.name_real END) as nama_pasien , 
            (CASE WHEN LOWER(a.title) = 'retur' THEN i.reff_code ELSE c.no_resep END) as no_resep, 
            '-' as nama_dokter, 
            (CASE WHEN f.is_inpatient IS TRUE THEN k.class_name||' :'||k.room_prefix||'['||k.bed_prefix||']' ELSE g.name_formal END) as departemen  ,
            '-' as gudang
            --,(CASE WHEN f.ifirm_id IS NOT NULL THEN ifirm_name ELSE 'UMUM' END) ifirm_name
            ,(CASE WHEN a.ifirm_id IS NOT NULL THEN ifirm_name ELSE 'UMUM' END) ifirm_name

          FROM bill_patient_row a 
             LEFT JOIN transaksi_d b ON (a.bill_id = b.kode_trans_d )
             LEFT JOIN transaksi c ON b.kode_trans = c.kode_trans
             LEFT JOIN person d ON a.create_id = d.pid
             LEFT JOIN person e ON a.doctor_id = e.pid
             LEFT JOIN regpatient f ON a.regpid = f.regpid
             --LEFT JOIN insurance_firm l ON (f.ifirm_id=l.ifirm_id)
             LEFT JOIN insurance_firm l ON (a.ifirm_id=l.ifirm_id)
             LEFT JOIN person j ON j.pid = f.pid
             LEFT JOIN vhotel_allbed k ON f.current_bed_nr = k.hbid
             LEFT JOIN department g ON f.current_dept_nr = g.did
             LEFT JOIN mst_otoritas_d h ON h.kode_otoritas_d = c.kode_gk
             LEFT JOIN (
                  SELECT kode_brg, kode_satuan, SUM(vol) as banyak, other_id, reff_code, gltid
                  FROM gl_transdetail
                  WHERE gttid = 55
                      --AND (DATE(trans_date) BETWEEN '$mydate1' AND '$mydate2')
                      --AND TO_CHAR(trans_date, 'YYYY-MM-DD HH24:MI') BETWEEN '$stgl' AND '$etgl'
                      AND gttid_type = 1
                      ".$sqlgl."
                  GROUP BY kode_brg, kode_satuan, other_id, reff_code, gltid
                  ) i ON a.retur_bprid = i.other_id
                    -- biar ga duplikat di filter BILL_ID nya
                                 AND i.gltid = a.bill_id
          WHERE a.bphid IN (16,29,30,40,43)
              --AND (DATE(a.input_date) BETWEEN '$mydate1' AND '$mydate2')
              --AND TO_CHAR(a.input_date, 'YYYY-MM-DD HH24:MI') BETWEEN '$stgl' AND '$etgl'
              ".$sqlwhere."
          GROUP BY {$group_fields} f.no_reg,f.pid,ifirm_name
            ,f.nama_bebas,j.name_real
            ,f.is_inpatient,k.class_name,k.room_prefix,k.bed_prefix,g.name_formal
            --,f.no_reg, (CASE WHEN f.ifirm_id IS NOT NULL THEN ifirm_name ELSE 'UMUM' END)
            ,f.no_reg, (CASE WHEN a.ifirm_id IS NOT NULL THEN ifirm_name ELSE 'UMUM' END)
            ,(CASE WHEN LOWER(a.title) = 'retur' THEN i.reff_code ELSE c.no_resep END)
          ORDER BY f.no_reg,f.pid";
  } elseif ($jenis_laporan == 'obat_new') {

	  if($this->use_db_mirror == 't') {
		  $sql = " WITH tmp_gl_racikan AS (
			  SELECT
			  g.gttid_type,
			  g.subid,
			  g.kode_brg,
			  g.kode_satuan,
			  SUM(g.vol) AS vol
			  FROM gl_transdetail g
			  WHERE g.gttid = 10
			  AND g.kode_brg IS NOT NULL
			  AND g.kode_gk IS NOT NULL
			  AND g.vol IS NOT NULL
			  AND g.reff_date IS NOT NULL
			  AND g.kode_satuan IS NOT NULL
			  $sqlgl
			  GROUP BY g.gttid_type, g.subid, g.kode_brg, g.kode_satuan
),
tmp_gl_retur AS (
	SELECT
	kode_brg,
	kode_satuan,
	SUM(vol) AS banyak,
	other_id,
	reff_code,
	gltid
	FROM gl_transdetail
	WHERE gttid = 55
	AND gttid_type = 1
	$sqlgl
	GROUP BY kode_brg, kode_satuan, other_id, reff_code, gltid
),
tmp_extra_penjamin AS (
	SELECT
	b.regpid,
	string_agg(DISTINCT f.ifirm_name, ',') AS penjamin_tambahan
	FROM regpatient b
	LEFT JOIN regpatient_insurance e
	ON (b.regpid = e.regpid AND e.ifirm_id <> b.ifirm_id)
	LEFT JOIN insurance_firm f
	ON (e.ifirm_id = f.ifirm_id)
	GROUP BY b.regpid
)
SELECT a.input_date,d.name_real as nama_user,
a.title, a.is_paket,b.kode_trans_d,gl.subid,

(CASE WHEN LOWER(a.title) = 'retur' THEN i.kode_brg ELSE b.kode_brg END) as kode_brg_x, --untuk kode_brg head racikan
(CASE WHEN LOWER(a.title) = 'retur' THEN i.kode_brg ELSE
(CASE WHEN b.kode_brg='OBT00000' THEN gl.kode_brg ELSE b.kode_brg END)
END) as kode_brg ,
(CASE WHEN LOWER(a.title) = 'retur' THEN a.description ELSE
(CASE WHEN gl.kode_brg='OBT00000' THEN b.nama_barang  ELSE br.nama_brg END)
END) as nama_barang,
(CASE WHEN LOWER(a.title) = 'retur' THEN i.kode_satuan ELSE
(CASE WHEN gl.subid IS NOT NULL THEN gl.kode_satuan ELSE b.kode_satuan END)
END) as kode_satuan,
(CASE WHEN gl.subid IS NOT NULL THEN ABS( gl.vol ) ELSE a.numcount END)  as banyak,
(CASE
WHEN gl.subid IS NOT NULL THEN ABS(gl.vol) * COALESCE(tpd.harga_satuan, 0)
ELSE (CASE WHEN a.is_paket is true THEN a.real_amount WHEN b.kode_brg='OBT00000' THEN 0 ELSE a.amount END)
END) as amount,
(CASE WHEN gl.subid IS NOT NULL THEN 0 ELSE a.potongan END)  as potongan,
(CASE WHEN gl.subid IS NOT NULL THEN 0 ELSE a.discount END)  as discount,
(CASE WHEN gl.subid IS NOT NULL THEN COALESCE(tpd.harga_satuan, 0)
ELSE (CASE WHEN a.is_paket is true THEN a.real_amount WHEN b.kode_brg='OBT00000' THEN 0 ELSE a.amount END) END) as harga_satuan,

f.no_reg,f.pid,
(CASE WHEN f.pid = 0 THEN f.nama_bebas ELSE j.name_real END) as nama_pasien,
(CASE WHEN LOWER(a.title) = 'retur' THEN i.reff_code ELSE c.no_resep END) as no_resep,
e.name_real as nama_dokter,
(CASE WHEN f.is_inpatient IS TRUE THEN k.class_name||' :'||k.room_prefix||'['||k.bed_prefix||']' ELSE g.name_formal END) as departemen,
(CASE WHEN LOWER(a.title) = 'retur' THEN 'APOTIK' ELSE h.otoritas_d END) as gudang
,(CASE WHEN f.ifirm_id IS NOT NULL THEN l.ifirm_name ELSE 'UMUM' END) ifirm_name
, c.fgid_jp, a.regpid,extra_penjamin.penjamin_tambahan
, f.reg_date as tanggal_masuk, f.discharge_date as tanggal_keluar
, (CASE WHEN bp.pay_date IS NOT NULL THEN 'Lunas' ELSE 'Belum Lunas' END) as status_invoice
, bp.pay_date as tanggal_bayar
, (CASE WHEN f.is_inpatient = 't' THEN 'IP' ELSE 'OP' END) as jenis_pasien
, (CASE WHEN j.sex ='f' THEN 'Perempuan' ELSE 'Laki-Laki' END) jenis_kelamin
FROM bill_patient_row a
LEFT JOIN transaksi_d b ON a.bill_id = b.kode_trans_d
LEFT JOIN tmp_gl_racikan gl ON (gl.gttid_type = b.kode_trans_d AND a.numcount > 0)
LEFT JOIN mst_barang br ON (br.kode_brg=gl.kode_brg AND a.numcount > 0)
-- TAMBAHAN: Join ke transaksi_puyer_d untuk mendapatkan harga_satuan detail racikan
LEFT JOIN transaksi_puyer_d tpd ON (tpd.kode_trans_d = gl.gttid_type AND tpd.kode_brg = gl.kode_brg)
-- end join racikan
LEFT JOIN transaksi c ON b.kode_trans = c.kode_trans
LEFT JOIN person d ON a.create_id = d.pid
LEFT JOIN person e ON a.doctor_id = e.pid
LEFT JOIN regpatient f ON a.regpid = f.regpid
LEFT JOIN insurance_firm l ON (f.ifirm_id=l.ifirm_id)
LEFT JOIN person j ON j.pid = f.pid
LEFT JOIN vhotel_allbed k ON f.current_bed_nr = k.hbid
LEFT JOIN department g ON f.current_dept_nr = g.did
LEFT JOIN mst_otoritas_d h ON h.kode_otoritas_d = c.kode_gk
--LEFT JOIN bill_patient_payment bp ON a.bpid = bp.bpid
LEFT JOIN (SELECT  bpid,
        MAX(pay_date) AS pay_date
    FROM bill_patient_payment
    GROUP BY bpid
) bp ON a.bpid = bp.bpid
LEFT JOIN tmp_gl_retur i ON a.retur_bprid = i.other_id AND a.numcount > 0 AND i.gltid = a.bill_id
LEFT JOIN tmp_extra_penjamin extra_penjamin ON a.regpid = extra_penjamin.regpid
WHERE a.bphid IN (16,29,30,40,43)
".$sqlwhere." ";

    } else {
        $base->dbQuery("DROP TABLE IF EXISTS tmp_gl_racikan;");
    $base->dbQuery("CREATE TEMP TABLE tmp_gl_racikan AS
		SELECT
		    g.gttid_type,
		    g.subid,
		    g.kode_brg,
		    g.kode_satuan,
		    SUM(g.vol) AS vol
		FROM gl_transdetail g
		WHERE g.gttid = 10
		  AND g.kode_brg IS NOT NULL
		  AND g.kode_gk IS NOT NULL
		  AND g.vol IS NOT NULL
		  AND g.reff_date IS NOT NULL
		  AND g.kode_satuan IS NOT NULL
		  $sqlgl
		  GROUP BY g.gttid_type, g.subid, g.kode_brg, g.kode_satuan;");

    $base->dbQuery("DROP TABLE IF EXISTS tmp_gl_retur;");
    $base->dbQuery("CREATE TEMP TABLE tmp_gl_retur AS
		SELECT
		    kode_brg,
		    kode_satuan,
		    SUM(vol) AS banyak,
		    other_id,
		    reff_code,
		    gltid
		FROM gl_transdetail
		WHERE gttid = 55
		  AND gttid_type = 1
		  $sqlgl
		GROUP BY kode_brg, kode_satuan, other_id, reff_code, gltid;");

    $base->dbQuery("DROP TABLE IF EXISTS tmp_extra_penjamin;");
    $base->dbQuery("CREATE TEMP TABLE tmp_extra_penjamin AS
		SELECT
		    b.regpid,
		    string_agg(DISTINCT f.ifirm_name, ',') AS penjamin_tambahan
		FROM regpatient b
		LEFT JOIN regpatient_insurance e
		       ON (b.regpid = e.regpid AND e.ifirm_id <> b.ifirm_id)
		LEFT JOIN insurance_firm f
		       ON (e.ifirm_id = f.ifirm_id)
		GROUP BY b.regpid;");

    $sql = "SELECT a.input_date,d.name_real as nama_user,
            a.title, a.is_paket,b.kode_trans_d,gl.subid,

                        (CASE WHEN LOWER(a.title) = 'retur' THEN i.kode_brg ELSE b.kode_brg END) as kode_brg_x, --untuk kode_brg head racikan
                        (CASE WHEN LOWER(a.title) = 'retur' THEN i.kode_brg ELSE
                            (CASE WHEN b.kode_brg='OBT00000' THEN gl.kode_brg ELSE b.kode_brg END)
                          END) as kode_brg ,
                        (CASE WHEN LOWER(a.title) = 'retur' THEN a.description ELSE
                            (CASE WHEN gl.kode_brg='OBT00000' THEN b.nama_barang  ELSE br.nama_brg END)
                          END) as nama_barang,
                        (CASE WHEN LOWER(a.title) = 'retur' THEN i.kode_satuan ELSE
                            (CASE WHEN gl.subid IS NOT NULL THEN gl.kode_satuan ELSE b.kode_satuan END)
                            END) as kode_satuan,
                        (CASE WHEN gl.subid IS NOT NULL THEN ABS( gl.vol ) ELSE a.numcount END)  as banyak,
			(CASE
                            WHEN gl.subid IS NOT NULL THEN ABS(gl.vol) * COALESCE(tpd.harga_satuan, 0)
                            ELSE (CASE WHEN a.is_paket is true THEN a.real_amount WHEN b.kode_brg='OBT00000' THEN 0 ELSE a.amount END)
                         END) as amount,
                        (CASE WHEN gl.subid IS NOT NULL THEN 0 ELSE a.potongan END)  as potongan,
                        (CASE WHEN gl.subid IS NOT NULL THEN 0 ELSE a.discount END)  as discount,
                        (CASE WHEN gl.subid IS NOT NULL THEN COALESCE(tpd.harga_satuan, 0)
                         ELSE (CASE WHEN a.is_paket is true THEN a.real_amount WHEN b.kode_brg='OBT00000' THEN 0 ELSE a.amount END) END) as harga_satuan,

            f.no_reg,f.pid,
            (CASE WHEN f.pid = 0 THEN f.nama_bebas ELSE j.name_real END) as nama_pasien,
            (CASE WHEN LOWER(a.title) = 'retur' THEN i.reff_code ELSE c.no_resep END) as no_resep,
            e.name_real as nama_dokter,
            (CASE WHEN f.is_inpatient IS TRUE THEN k.class_name||' :'||k.room_prefix||'['||k.bed_prefix||']' ELSE g.name_formal END) as departemen,
            (CASE WHEN LOWER(a.title) = 'retur' THEN 'APOTIK' ELSE h.otoritas_d END) as gudang
            ,(CASE WHEN f.ifirm_id IS NOT NULL THEN l.ifirm_name ELSE 'UMUM' END) ifirm_name
            , c.fgid_jp, a.regpid,extra_penjamin.penjamin_tambahan
             , f.reg_date as tanggal_masuk, f.discharge_date as tanggal_keluar
            , (CASE WHEN bp.pay_date IS NOT NULL THEN 'Lunas' ELSE 'Belum Lunas' END) as status_invoice
            , bp.pay_date as tanggal_bayar
            , (CASE WHEN f.is_inpatient = 't' THEN 'IP' ELSE 'OP' END) as jenis_pasien
            , (CASE WHEN j.sex ='f' THEN 'Perempuan' ELSE 'Laki-Laki' END) jenis_kelamin
        FROM bill_patient_row a
           LEFT JOIN transaksi_d b ON a.bill_id = b.kode_trans_d
           LEFT JOIN tmp_gl_racikan gl ON (gl.gttid_type = b.kode_trans_d AND a.numcount > 0)
           LEFT JOIN mst_barang br ON (br.kode_brg=gl.kode_brg AND a.numcount > 0)
	   -- TAMBAHAN: Join ke transaksi_puyer_d untuk mendapatkan harga_satuan detail racikan
           LEFT JOIN transaksi_puyer_d tpd ON (tpd.kode_trans_d = gl.gttid_type AND tpd.kode_brg = gl.kode_brg)
           -- end join racikan
           LEFT JOIN transaksi c ON b.kode_trans = c.kode_trans
           LEFT JOIN person d ON a.create_id = d.pid
           LEFT JOIN person e ON a.doctor_id = e.pid
           LEFT JOIN regpatient f ON a.regpid = f.regpid
           LEFT JOIN insurance_firm l ON (f.ifirm_id=l.ifirm_id)
           LEFT JOIN person j ON j.pid = f.pid
           LEFT JOIN vhotel_allbed k ON f.current_bed_nr = k.hbid
           LEFT JOIN department g ON f.current_dept_nr = g.did
           LEFT JOIN mst_otoritas_d h ON h.kode_otoritas_d = c.kode_gk
           LEFT JOIN bill_patient_payment bp ON a.bpid = bp.bpid
           LEFT JOIN tmp_gl_retur i ON a.retur_bprid = i.other_id AND a.numcount > 0 AND i.gltid = a.bill_id
       	   LEFT JOIN tmp_extra_penjamin extra_penjamin ON a.regpid = extra_penjamin.regpid
	   WHERE a.bphid IN (16,29,30,40,43)
            ".$sqlwhere." ";
                      //*/
    }
                    
        
  } else{  
    //*
        $sql = "SELECT a.input_date,d.name_real as nama_user, 
            a.title, a.is_paket,b.kode_trans_d,gl.subid,
            
                        (CASE WHEN LOWER(a.title) = 'retur' THEN i.kode_brg ELSE b.kode_brg END) as kode_brg_x, --untuk kode_brg head racikan
                        (CASE WHEN LOWER(a.title) = 'retur' THEN i.kode_brg ELSE 
                            (CASE WHEN b.kode_brg='OBT00000' THEN gl.kode_brg ELSE b.kode_brg END)
                          END) as kode_brg , 
                        (CASE WHEN LOWER(a.title) = 'retur' THEN a.description ELSE 
                            (CASE WHEN gl.kode_brg='OBT00000' THEN b.nama_barang  ELSE br.nama_brg END)
                          END) as nama_barang,
                        (CASE WHEN LOWER(a.title) = 'retur' THEN i.kode_satuan ELSE 
                            (CASE WHEN gl.subid IS NOT NULL THEN gl.kode_satuan ELSE b.kode_satuan END)
                            END) as kode_satuan,
                        (CASE WHEN gl.subid IS NOT NULL THEN ABS( gl.vol ) ELSE a.numcount END)  as banyak,
                       -- (CASE WHEN gl.subid IS NOT NULL THEN 0 ELSE (CASE WHEN a.is_paket is true THEN a.real_amount ELSE a.amount END) END)  as amount,
			(CASE 
                            WHEN gl.subid IS NOT NULL THEN ABS(gl.vol) * COALESCE(tpd.harga_satuan, 0)
                            ELSE (CASE WHEN a.is_paket is true THEN a.real_amount WHEN b.kode_brg='OBT00000' THEN 0 ELSE a.amount END) 
                         END) as amount,
                        (CASE WHEN gl.subid IS NOT NULL THEN 0 ELSE a.potongan END)  as potongan,
                        (CASE WHEN gl.subid IS NOT NULL THEN 0 ELSE a.discount END)  as discount,
                         
            f.no_reg,f.pid, 
            (CASE WHEN f.pid = 0 THEN f.nama_bebas ELSE j.name_real END) as nama_pasien, 
            (CASE WHEN LOWER(a.title) = 'retur' THEN i.reff_code ELSE c.no_resep END) as no_resep, 
            e.name_real as nama_dokter, 
            (CASE WHEN f.is_inpatient IS TRUE THEN k.class_name||' :'||k.room_prefix||'['||k.bed_prefix||']' ELSE g.name_formal END) as departemen, 
            (CASE WHEN LOWER(a.title) = 'retur' THEN 'APOTIK' ELSE h.otoritas_d END) as gudang
            ,(CASE WHEN f.ifirm_id IS NOT NULL THEN l.ifirm_name ELSE 'UMUM' END) ifirm_name
           -- ,(CASE WHEN a.ifirm_id IS NOT NULL THEN ifirm_name ELSE 'UMUM' END) ifirm_name
            , c.fgid_jp, a.regpid,extra_penjamin.penjamin_tambahan 
        FROM bill_patient_row a 
           LEFT JOIN transaksi_d b ON a.bill_id = b.kode_trans_d 
                     -- start join racikan : untuk menampilkan detail obat racikan
                     LEFT JOIN (
                        SELECT g.gttid_type,g.subid,g.kode_brg,g.kode_satuan, sum(g.vol) as vol
                        FROM gl_transdetail g
                        WHERE g.gttid=10 AND 
                           g.kode_brg IS NOT NULL AND 
                           g.kode_gk IS NOT NULL AND 
                           g.vol IS NOT NULL AND 
                           g.reff_date IS NOT NULL AND 
			   g.kode_satuan IS NOT NULL
			   ".$sqlgl."
                        GROUP BY g.gttid_type,g.subid,g.kode_brg,g.kode_satuan
                       ) gl ON (gl.gttid_type=b.kode_trans_d AND a.numcount > 0)
                     LEFT JOIN mst_barang br ON (br.kode_brg=gl.kode_brg AND a.numcount > 0)
		      -- TAMBAHAN: Join ke transaksi_puyer_d untuk mendapatkan harga_satuan detail racikan
                     LEFT JOIN transaksi_puyer_d tpd ON (tpd.kode_trans_d = gl.gttid_type AND tpd.kode_brg = gl.kode_brg)
                     -- end join racikan
           LEFT JOIN transaksi c ON b.kode_trans = c.kode_trans
           LEFT JOIN person d ON a.create_id = d.pid
           LEFT JOIN person e ON a.doctor_id = e.pid
           LEFT JOIN regpatient f ON a.regpid = f.regpid
           LEFT JOIN insurance_firm l ON (f.ifirm_id=l.ifirm_id)
          -- LEFT JOIN insurance_firm l ON (a.ifirm_id=l.ifirm_id)
           LEFT JOIN person j ON j.pid = f.pid
           LEFT JOIN vhotel_allbed k ON f.current_bed_nr = k.hbid
           LEFT JOIN department g ON f.current_dept_nr = g.did
           LEFT JOIN mst_otoritas_d h ON h.kode_otoritas_d = c.kode_gk
           LEFT JOIN (
                SELECT kode_brg, kode_satuan, SUM(vol) as banyak, other_id, reff_code,gltid
                FROM gl_transdetail
                WHERE gttid = 55
                    --AND (DATE(trans_date) BETWEEN '$mydate1' AND '$mydate2')
                    --AND TO_CHAR(trans_date, 'YYYY-MM-DD HH24:MI') BETWEEN '$stgl' AND '$etgl'
                    AND gttid_type = 1
                    ".$sqlgl."
                GROUP BY kode_brg, kode_satuan, other_id, reff_code, gltid
                ) i ON a.retur_bprid = i.other_id AND a.numcount > 0
                    -- biar ga duplikat di filter BILL_ID nya
                                 AND i.gltid = a.bill_id
        LEFT JOIN (
  						SELECT 
    					b.regpid,
    					string_agg(DISTINCT f.ifirm_name, ',') AS penjamin_tambahan
  						FROM regpatient b
  						LEFT JOIN regpatient_insurance e ON (b.regpid = e.regpid AND e.ifirm_id <> b.ifirm_id)
  						LEFT JOIN insurance_firm f ON (e.ifirm_id = f.ifirm_id)
  						GROUP BY b.regpid
						) extra_penjamin ON a.regpid = extra_penjamin.regpid
				WHERE a.bphid IN (16,29,30,40,43)
            --AND (DATE(a.input_date) BETWEEN '$mydate1' AND '$mydate2')
            --AND TO_CHAR(a.input_date, 'YYYY-MM-DD HH24:MI') BETWEEN '$stgl' AND '$etgl'
            ".$sqlwhere." ";
                      //*/
                      
        
  } 
    //echo '<pre>'.$sql.'</pre>';exit;
    
    if($is_rekap==1) // DETAIL
    { 
      if($jenis_laporan=='pasien' || $jenis_laporan == 'pasien_konsi'){
        $sql = "SELECT a.input_date,a.nama_user, a.title, a.is_paket, a.kode_brg, a.nama_barang,
              a.kode_satuan, a.banyak, a.amount, a.potongan, a.discount, a.ifirm_name,
              a.no_reg,a.pid, a.nama_pasien, a.no_resep, a.nama_dokter, a.departemen, a.gudang 
              --COALESCE(d.nama_pabrik,'BELUM DISETING') as nama_pabrik
              --COALESCE(e.nama_supp,'BELUM DISETING') as nama_supp
              ".(($kodeSupp!='') ? ", COALESCE(e.nama_supp,'BELUM DISETING') as nama_supp" : "")."
          FROM (".$sql.") a
              
          ORDER BY a.no_reg,a.pid";
      }elseif ($jenis_laporan=='obat_new'){
        $sql = "SELECT a.subid,a.input_date,a.nama_user, a.title, a.is_paket, a.kode_brg,a.kode_brg_x, a.nama_barang,
              a.kode_satuan, a.banyak, a.amount, a.potongan, a.discount, a.ifirm_name,
              a.no_reg,a.pid, a.nama_pasien, a.no_resep, a.nama_dokter, a.departemen, a.gudang, 
              COALESCE(d.nama_pabrik,'BELUM DISETING') as nama_pabrik
              --COALESCE(e.nama_supp,'BELUM DISETING') as nama_supp
              ".(($kodeSupp!='') ? ", COALESCE(e.nama_supp,'BELUM DISETING') as nama_supp" : "")." 
              ,a.fgid_jp, a.penjamin_tambahan, a.tanggal_masuk, a.tanggal_keluar
              ,a.status_invoice, a.tanggal_bayar
              , b.kel_brg, a.jenis_pasien
              , a.jenis_kelamin
              , b.harga_dasar, b.hna
          FROM (".$sql.") a,
             mst_barang b
             ".(($kodeSupp!='') ? "LEFT JOIN obatsupplier c ON b.kode_brg = c.kode_brg" : "")."
             LEFT JOIN mst_pabrik d ON b.kode_pabrik = d.kode_pabrik
             ".(($kodeSupp!='') ? "LEFT JOIN mst_supplier e ON c.kode_supp = e.kode_supp" : "")."
          WHERE a.kode_brg = b.kode_brg
              ".$sqlwheremain." 
          ORDER BY ".$sqlorderby_main." DESC ";
      }else{
        $sql = "SELECT a.subid,a.input_date,a.nama_user, a.title, a.is_paket, a.kode_brg,a.kode_brg_x, a.nama_barang,
              a.kode_satuan, a.banyak, a.amount, a.potongan, a.discount, a.ifirm_name,
              a.no_reg,a.pid, a.nama_pasien, a.no_resep, a.nama_dokter, a.departemen, a.gudang, 
              COALESCE(d.nama_pabrik,'BELUM DISETING') as nama_pabrik
              --COALESCE(e.nama_supp,'BELUM DISETING') as nama_supp
              ".(($kodeSupp!='') ? ", COALESCE(e.nama_supp,'BELUM DISETING') as nama_supp" : "")." 
              ,a.fgid_jp, a.penjamin_tambahan
          FROM (".$sql.") a,
             mst_barang b
             ".(($kodeSupp!='') ? "LEFT JOIN obatsupplier c ON b.kode_brg = c.kode_brg" : "")."
             LEFT JOIN mst_pabrik d ON b.kode_pabrik = d.kode_pabrik
             ".(($kodeSupp!='') ? "LEFT JOIN mst_supplier e ON c.kode_supp = e.kode_supp" : "")."
          WHERE a.kode_brg = b.kode_brg
              ".$sqlwheremain." 
          ORDER BY ".$sqlorderby_main." DESC ";
      }
    }
    elseif($is_rekap==2) // REKAP
    {

      if($jenis_laporan=='pasien' || $jenis_laporan == 'pasien_konsi'){
        $sql = "SELECT a.input_date,a.nama_user, a.title, a.is_paket, a.kode_brg, a.nama_barang,
              a.kode_satuan, a.banyak, a.amount, a.potongan, a.discount,  a.ifirm_name,
              a.no_reg,a.pid, a.nama_pasien, a.no_resep, a.nama_dokter, a.departemen, a.gudang 
              --COALESCE(d.nama_pabrik,'BELUM DISETING') as nama_pabrik
              --COALESCE(e.nama_supp,'BELUM DISETING') as nama_supp
              ".(($kodeSupp!='') ? ", COALESCE(e.nama_supp,'BELUM DISETING') as nama_supp" : "")."
          FROM (".$sql.") a
              
          ORDER BY a.no_reg,a.pid";
      }else{
            
                //B : cv munculkan nama dokter
                $field_dokter = "'-' as nama_dokter, ";
                
                if($jenis_laporan == 'dokter')
                    $field_dokter = "a.nama_dokter as nama_dokter, ";
                    
                if($jenis_laporan == 'dokter_pabrik' && $kodedokter!='')
                    $field_dokter = "a.nama_dokter, ";
                //E : cv munculkan nama dokter
                
        $sql = "SELECT  '-' as input_date,'-' as nama_user, '-' as title, '-' as is_paket, a.kode_brg,a.kode_brg_x, a.nama_barang,
              a.kode_satuan, SUM(a.banyak) as banyak, SUM(a.amount) as amount, SUM(a.potongan) as potongan, SUM(a.discount) as discount, 
              '-' as no_reg, NULL as pid, '-' as nama_pasien, '-' as no_resep, '-' as ifirm_name,
                            ".$field_dokter."
                            '-' as departemen, '-' as gudang, 
              COALESCE(d.nama_pabrik,'BELUM DISETING') as nama_pabrik
              ".(($kodeSupp!='') ? ", COALESCE(e.nama_supp,'BELUM DISETING') as nama_supp" : "")." 
              --,a.fgid_jp
          FROM (".$sql.") a,
             mst_barang b
             ".(($kodeSupp!='') ? "LEFT JOIN obatsupplier c ON b.kode_brg = c.kode_brg" : "")."
             LEFT JOIN mst_pabrik d ON b.kode_pabrik = d.kode_pabrik
             ".(($kodeSupp!='') ? "LEFT JOIN mst_supplier e ON c.kode_supp = e.kode_supp" : "")."
          WHERE a.kode_brg = b.kode_brg
              ".$sqlwheremain."
          GROUP BY a.kode_brg, a.nama_barang, a.kode_satuan,
              d.nama_pabrik ,a.kode_brg_x --,a.no_resep,a.fgid_jp
              ".(($kodeSupp!='') ? ', e.nama_supp' : '')." 
              ".(($jenis_laporan == 'dokter') ? ', a.nama_dokter' : '')."
                            ".(($jenis_laporan == 'dokter_pabrik') ? ', a.nama_dokter' : '')."
          ORDER BY ".$sqlorderby_main." a.nama_barang --a.no_resep,a.nama_barang ";
      }
    }
    
    // if($_SESSION['userdata']->pid==1) echo '<pre>'.$sql.'</pre>'; exit;
    
    $rs = $base->dbquery($sql);
    
    if ($rs->EOF) 
    {
      $tpl->assign(array(
                   'list' =>'',
                   'VTOTAL' => 0,
                   'VTOTAL_ITEM'  => 0,
      ));
      }
    
    $total = 0;
    $total_item = 0;
    
    $last_pabrik = '';
    $last_supp   = '';
    $resep = "";
    if ($is_excel == '1') {
    set_time_limit(0);

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=Laporan_Penjualan_Obat_dan_Alkes.csv');

    $out = fopen('php://output', 'w');

    // PF-230627-TC95257-laporan_penjualan_obat_excel[AI] START
    fputcsv($out, [strip_tags($this->temp_kop_excel($base))]);
    fputcsv($out, [$title]);
    fputcsv($out, [$base->getLang('Periode').' : '.$tgl1_periode.' s.d. '.$tgl2_periode]);
    fputcsv($out, [$kodeKat]);
    fputcsv($out, []);
    // PF-230627-TC95257-laporan_penjualan_obat_excel[AI] END

    // header kolom
    fputcsv($out, [
        'No','Tanggal','Departemen','Gudang','User','Nama Item','Kode','Satuan','Qty',
        'Subtotal','No Reg','Penjamin','Penjamin Tambahan','No RM','Nama Pasien','Dokter',
        'No Resep','Pabrik','Tgl Masuk','Jenis Kelamin','Jenis Pasien','Jenis Item',
        'Harga Jual','Status Invoice','Tgl Pelunasan','Pasien Keluar'
    ]);

    $rs = $base->dbquery($sql);
    $noo = 0;

    while (!$rs->EOF) {
        // hitung field yang kamu butuhkan (pakai logika kamu, tapi jangan tpl)
        $tgl = ($rs->fields['input_date']=='-') ? '-' : date('d-m-Y', strtotime($rs->fields['input_date']));
        $nama_barang = $rs->fields['nama_barang'];
        if($rs->fields['title']=='Retur') $nama_barang .= ' [Retur]';
        if($rs->fields['is_paket']=='t')  $nama_barang .= ' [Paket]';

        fputcsv($out, [
            ++$noo,
            $tgl,
            $rs->fields['departemen'],
            $rs->fields['gudang'],
            $rs->fields['nama_user'],
            $nama_barang,
            $rs->fields['kode_brg'],
            $rs->fields['kode_satuan'],
            round($rs->fields['banyak'],2),
            ($rs->fields['amount'] + $rs->fields['potongan']),
            $rs->fields['no_reg'],
            $rs->fields['ifirm_name'],
            $rs->fields['penjamin_tambahan'],
            ($rs->fields['pid']=='' ? '-' : $this->get_medical_record_id($rs->fields['pid'])),
            $rs->fields['nama_pasien'],
            $rs->fields['nama_dokter'],
            $rs->fields['no_resep'],
            $rs->fields['nama_pabrik'],
            ($rs->fields['tanggal_masuk'] ? date('d-m-Y', strtotime($rs->fields['tanggal_masuk'])) : ''),
            $rs->fields['jenis_kelamin'],
            $rs->fields['jenis_pasien'],
            $rs->fields['kel_brg'],
            $rs->fields['hna'],
            $rs->fields['status_invoice'],
            ($rs->fields['tanggal_bayar'] ? date('d-m-Y', strtotime($rs->fields['tanggal_bayar'])) : ''),
            ($rs->fields['tanggal_keluar'] ? date('d-m-Y', strtotime($rs->fields['tanggal_keluar'])) : ''),
        ]);

        $rs->moveNext();

        // optional: bantu flush biar ga buffer
        if (($noo % 5000) === 0) { fflush($out); }
    }

    fclose($out);
    exit;
}else{
   
    while(!$rs->EOF)
    {         
      
      if($jenis_laporan == 'pabrik')
      {
        if($last_pabrik == '' || $last_pabrik != $rs->fields['nama_pabrik'])
          $subheader = '<tr><td colspan="16"><strong>'.strtoupper($rs->fields['nama_pabrik']).'</strong></td></tr>';
        else
          $subheader = '';
      }

      elseif($jenis_laporan == 'dokter')
      {
        if($last_dokter == '' || $last_dokter != $rs->fields['nama_dokter'])
          $subheader = '<tr><td colspan="16"><strong>'.strtoupper($rs->fields['nama_dokter']).'</strong></td></tr>';
        else
          $subheader = '';
      }
      else
        $subheader = '';
        
      $nama_barang = $rs->fields['nama_barang'];
      if($rs->fields['title']=='Retur') $nama_barang .= ' [Retur]';
      if($rs->fields['is_paket']=='t')$nama_barang .= ' [Paket]';	     
            
            //B : untuk racikan
            if ($this->get_var('xls')=='t'){
                $imej = '--| ';
            }else{
                $imej = '<img border="0" style="border: medium none;" src="images/tree1.gif" title=""> ';
            }
            
            if ($is_rekap==1){ //detail
                if ($rs->fields['subid']!=''){
                  if($jenis_laporan == 'psikotropika' || $jenis_laporan == 'narkotika' )
                    $nama_barang = $nama_barang." [dari Racikan]";
                  else
                    $nama_barang = $imej.$nama_barang;          
                }else {
                  $nama_barang = $nama_barang;  
                }
            }else if($is_rekap==2){ //rekap
                if ($rs->fields['kode_brg_x']=='OBT00000')  {
                  $nama_barang = $nama_barang." [dari Racikan]";
                }else {
                  $nama_barang = $nama_barang;
                }
            }
      
            //jika racikan detail awalnya ga usah dimunculin (dikosongin aja)
            if ($rs->fields['kode_brg_x']!= $rs->fields['kode_brg']) {
                if($jenis_laporan == 'pasien_konsi')
                {
                $tgl  = ($rs->fields['input_date']=='-')? '-' : date('d-m-Y',strtotime($rs->fields['input_date']));

                }
                else
                {

                  $tgl  = '';
                }
                $dept = '';
                $ruang  = '';
                $user = '';
                // $toalobat_per_resep = '';
                //$toalalkes_per_resep          =  '';
            } else {
                $tgl  = ($rs->fields['input_date']=='-')? '-' : date('d-m-Y',strtotime($rs->fields['input_date']));
                $dept = $rs->fields['departemen'];
                $ruang  = $rs->fields['gudang'];
                $user  = $rs->fields['nama_user'];            
            }
            //E : untuk racikan
      
      
      $tpl->AssignDynamic('list', array(
        'SUBHEADER'     => $subheader,
        'VNO'        => ++$noo,
        'VTGL'        => $tgl,//$rs->fields['input_date']=='-')? '-' : date('d-m-Y',strtotime($rs->fields['input_date'])),
        'VDEPARTEMENT'    => $dept,//$rs->fields['departemen'],
        'VRUANG'      => $ruang,//$rs->fields['gudang'],
        'VUSER'       => $user,//$rs->fields['nama_user'],
        'VNAMA_ITEM'    => $nama_barang,//$nama_barang,
                'VKODE_ITEM'        => $rs->fields['kode_brg'],
        'VSATUAN'     => $rs->fields['kode_satuan'],
        'VJML'        => round($rs->fields['banyak'],2),
        'VSUBTOTAL'     => $this->format_money($base,$rs->fields['amount'] + $rs->fields['potongan']),
        'VNOREG'      => $rs->fields['no_reg'],
        'VPENJAMIN'     => $rs->fields['ifirm_name'],
				'VPENJAMIN_TAMBAHAN'     => $rs->fields['penjamin_tambahan'],
        'VNORM'       => ($rs->fields['pid'] == '')? '-' : $this->get_medical_record_id($rs->fields['pid']),
        'VNAMA_PASIEN'    => ($jenis_laporan == 'pasien_konsi' ) ? "<font onclick='show_detail(\"{$rs->fields['no_reg']}\", \"{$rs->fields['no_resep']}\");' style='cursor:pointer;font-weight:bold'>".$rs->fields['nama_pasien']."</font>":$rs->fields['nama_pasien'],
        'VNAMA_DOK'     => $rs->fields['nama_dokter'],
        'VNO_RESEP'     => $rs->fields['no_resep'],
        'VSUPPLIER'     => $supp,
        'VPABRIK'           => $rs->fields['nama_pabrik'],//icep 04082014
		    'VIEWPASIENKONSI2'=> $jenis_laporan == 'pasien_konsi' ? 'style="display:none"' : '',
		    'BG_PAKET'	=> $rs->fields['is_paket']=='t'? '#fdc7c7' :'',
        'VTGL_MASUK' => date('d-m-Y',strtotime($rs->fields['tanggal_masuk'])),
        'VJENIS_KELAMIN' => $rs->fields['jenis_kelamin'],
        'VJENIS_PASIEN' => $rs->fields['jenis_pasien'],
        'VJENIS_KELAMIN' => $rs->fields['jenis_kelamin'],
        'VJENIS_ITEM' => $rs->fields['kel_brg'],
        'VHARGA_JUAL' =>  $this->format_money($base,$rs->fields['hna']),
        'VSTATUS_INVOICE' => $rs->fields['status_invoice'],
        'VTANGGAL_PELUNASAN' => date('d-m-Y',strtotime($rs->fields['tanggal_bayar'])),
        'VPASIEN_KELUAR' => date('d-m-Y',strtotime($rs->fields['tanggal_keluar'])),

      ));
      $tpl->parseConcatDynamic('list');
            if($resep!=$rs->fields['no_resep']) $tores += 1;
            $resep = $rs->fields['no_resep'];
            $totem += 1;
            
      $total += $rs->fields['amount'] + $rs->fields['potongan'];
      $total_item += round($rs->fields['banyak'],0);
      
      $last_pabrik = $rs->fields['nama_pabrik'];
      $last_supp   = $rs->fields['nama_supp'];
      $last_dokter = $rs->fields['nama_dokter'];
      
      $rs->moveNext();
    }
}

    $tpl->assign(array(
      'VTOTAL'    => $this->format_money($base,$total),
      'VTOTAL_ITEM'   => $this->format_money($base,$total_item),
      'VTORES'    => $tores,
      'VTOTEM'    => $totem,
    ));

    if($this->use_db_mirror == 't') {
            $base->db->Execute("set statement_timeout={$base->kcfg['statement_timeout']}");
            $base->dbQuery("set work_mem to DEFAULT"); // set back to DEFAULT
            $base->db = $db; // kembalikan variabel $base->db ke state awal
    }

    
        $this->tpl = $tpl;  


  }/*}}}*/


function sub_laporan_penjualan_barang_per_rak($base)/*{{{*/
  {
        $tpl = $base->_get_tpl('filter_laporan_penjualan_barang_per_rak.html');
		
		$sql = "SELECT nama_pabrik, kode_pabrik 
				FROM mst_pabrik
				ORDER BY LOWER(nama_pabrik)";
		$rspabrik  = $base->dbquery($sql);
		$cb_pabrik = $rspabrik->GetMenu2('kodePabrik',$this->get_var('kodePabrik', 'ALL'),true,false,0,'class="textbox" id="kodePabrik"');
		
        $sql = "SELECT b.name_real, a.create_id  
				FROM transaksi a INNER JOIN person b ON a.create_id = b.pid  
                GROUP BY b.name_real, a.create_id
				ORDER BY LOWER(b.name_real)";
		$rsuser  = $base->dbquery($sql);
		$cb_user = $rsuser->GetMenu2('kodeUser',$this->get_var('kodeUser', 'ALL'),true,false,0,'class="textbox" id="kodeUser"');
		
        
		$sql = "SELECT nama_supp, kode_supp 
				FROM mst_supplier
				ORDER BY LOWER(nama_supp)";
		$rsSupp  = $base->dbquery($sql);
		$cb_pbf = $rsSupp->GetMenu2('kodeSupp',$this->get_var('kodeSupp', 'ALL'),true,false,0,'class="textbox" id="kodeSupp"');
		
		$sql = "(SELECT '-------- UMUM ---------' as ifirm_name, -1 as ifirm_id)
				UNION ALL
				(SELECT '---- ALL PENJAMIN -----' as ifirm_name, -2 as ifirm_id)
				UNION ALL
				(SELECT ifirm_name, ifirm_id 
				FROM insurance_firm
				WHERE is_penjamin IS TRUE
				ORDER BY LOWER(ifirm_name))";
		$rsPenjamin  = $base->dbquery($sql);
		$cb_penjamin = $rsPenjamin->GetMenu2('kodePenjamin',$this->get_var('kodePenjamin', 'ALL'),true,false,0,'class="textbox" id="kodePenjamin"');
		
		$sql = "SELECT otoritas_d AS nama_ruang, kode_otoritas_d AS kode_ruang 
				FROM mst_otoritas_d 
				ORDER BY LOWER(otoritas_d),otoritas_d";
		$rsKodeGK  = $base->dbquery($sql);
		$cb_ruangan = $rsKodeGK->GetMenu2('kodeGk',$this->get_var('kodeGk', 'ALL'),true,false,0,'class="textbox" id="kodeGk"');
		
		$sql = "SELECT name_formal, did 
				FROM department 
				--WHERE dept_type IN('0','1') AND is_del IS NOT TRUE
                WHERE is_dept_list IN ('2','3') AND  is_del = FALSE AND is_inactive = FALSE
				ORDER BY name_formal";
		$rsKodePoli  = $base->dbquery($sql);
		$cb_poli = $rsKodePoli->GetMenu2('kodePoli',$this->get_var('kodePoli', 'ALL'),true,false,0,'class="textbox" id="kodePoli"');
	
		$sql = "SELECT golongan,kode_golongan 
				FROM mst_golongan 
				ORDER BY golongan";
		$rsKodeGol = $base->dbquery($sql);
		$cb_gol = $rsKodeGol->GetMenu2('kodeGol',$this->get_var('kodeGol', 'ALL'),true,false,0,'class="textbox" id="kodeGol"');
		
		$sql = "SELECT kel_brg,kel_brg 
				FROM mst_kel_brg 
				ORDER BY kel_brg";
		$rsKodeKat = $base->dbquery($sql);
		$cb_kat = $rsKodeKat->GetMenu2('kodeKat',$this->get_var('kodeKat', 'ALL'),true,false,0,'class="textbox" id="kodeKat"');
		
		$sql = "SELECT nama,pid
				FROM list_dokter 
				ORDER BY nama";
		$rsdokter = $base->dbquery($sql);
		$cb_dokter = $rsdokter->GetMenu2('kodedokter',$this->get_var('kodedokter', 'ALL'),true,false,0,'class="textbox" id="kodedokter"');
		
		//--6.Table Lokasi Barang di RS kedoya diisi dengan Commodity
		$sql_lokasi= "select keterangan,kode_lokasi from mst_lokasi ORDER BY keterangan"; 
		$rs_lokasi=$base->dbQuery($sql_lokasi); 
    		$comb_lokasi=$rs_lokasi->getMenu2('lokasi',$lokasi,true,0,true,'class="textbox" id="lokasi"');
        $rak=$this->get_var('rak');            
		$sql_rak = "SELECT a.nama_rak,a.mrpid FROM mst_rak_penyimpanan a ORDER BY a.nama_rak";
        $rs_rak=$base->dbQuery($sql_rak);
		$comb_rak=$rs_rak->getMenu2('rak',$rak,true,0,true,'class="textbox" id="rak"');
		
		$tpl->assign(array(
		 	'Periode' 				=> $base->getLang('Periode'),
			'Jenis Laporan' 		=> $base->getLang('Jenis Laporan'),
			'Pabrik' 				=> $base->getLang('Pabrik'),
			'PBF'	 				=> $base->getLang('Suplier/PBF'),
			'Penjamin'				=> $base->getLang('Penjamin'),
			'Gudang' 				=> $base->getLang('Gudang'),
			'Poliklinik' 			=> $base->getLang('Departemen/Poliklinik'),
			'Golongan' 				=> $base->getLang('Golongan'),
			'Kategori' 				=> $base->getLang('Kategori'),
			'Dokter' 				=> $base->getLang('Dokter'),
			'Asal Pasien' 			=> $base->getLang('Asal Pasien'),
			'Nama Obat' 			=> $base->getLang('Nama Obat'),
			'Detail/Rekap' 			=> $base->getLang('Detail/Rekap'),
			'ASKES/NON ASKES' 		=> $base->getLang('Askes/Non Askes'),
			'Kategori Generik Obat' => $base->getLang('Generik/Non Generik'),
			'Nomor Rekam Medis' 	=> $base->getLang('Nomor Rekam Medis'),
			'Nama Pasien' 			=> $base->getLang('Nama Pasien'),
			'Nomor Registrasi' 		=> $base->getLang('Nomor Registrasi'),
			
			'tgl1'					=> $this->get_var('tgl1', date('d-m-Y')),
			'tgl2'					=> $this->get_var('tgl2', date('d-m-Y')),
			
			'ALL'					=> $base->getLang('All'),
			
            'Laporan Penjualan Obat' 						=> $base->getLang('Laporan Penjualan Obat'),
            'Laporan Penjualan Obat Per Pasien' 			=> $base->getLang('Laporan Penjualan Obat Per Pasien'),
            'Laporan Penjualan Obat Per Penjamin' 			=> $base->getLang('Laporan Penjualan Obat Per Penjamin'),
            'Laporan Penjualan Obat Per Dokter' 			=> $base->getLang('Laporan Penjualan Obat Per Dokter'),
            'Laporan Penjualan Obat Per Departemen/Poliklinik' => $base->getLang('Laporan Penjualan Obat Per Departemen/Poliklinik'),
            'Laporan Penjualan Obat Per Golongan Barang' 	=> $base->getLang('Laporan Penjualan Obat Per Golongan Barang'),
            'Laporan Penjualan Obat Per Kategori Barang' 	=> $base->getLang('Laporan Penjualan Obat Per Kategori Barang'),
            'Laporan Penjualan Obat Psikotropika' 			=> $base->getLang('Laporan Penjualan Obat Psikotropika'),
            'Laporan Penjualan Obat Narkotika' 				=> $base->getLang('Laporan Penjualan Obat Narkotika'),
            'Laporan Penjualan Obat Per Pabrik' 			=> $base->getLang('Laporan Penjualan Obat Per Pabrik'),
            'Laporan Penjualan Obat Per Suplier/PBF' 		=> $base->getLang('Laporan Penjualan Obat Per Suplier/PBF'),
            'Laporan Penjualan Obat Per Dokter dan Per Pabrik' => $base->getLang('Laporan Penjualan Obat Per Dokter dan Per Pabrik'),
	    'Laporan Penjualan Obat Per Commodity Barang' 	=> $base->getLang('Laporan Penjualan Obat Per Commodity Barang'),
		'Rak' => $base->getLang('Rak Penyimpanan'),
			
			'CB_PABRIK'		=> $cb_pabrik,
            'CB_USER'       => $cb_user,
			'CB_PBF'		=> $cb_pbf,		
			'CB_PENJAMIN'	=> $cb_penjamin,	
			'CB_RUANGAN'	=> $cb_ruangan,
			'CB_POLI'		=> $cb_poli,
			'CB_GOL'		=> $cb_gol,
			'CB_KAT'		=> $cb_kat,
			'CB_DOK'		=> $cb_dokter,
			'CB_RAK'		=> $comb_rak,
			
			'RAWAT INAP'	=> $base->getLang('Rawat Inap'),
			'RAWAT JALAN'	=> $base->getLang('Rawat Jalan'),
			'OTC'			=> $base->getLang('OTC'),
			
			'VITEM'			=> '',
			
			'ASKES'			=> $base->getLang('Askes'),
			'NON ASKES'		=> $base->getLang('Non Askes'),
			
			'Generik'		=> $base->getLang('Generik'),
			'Non Generik'	=> $base->getLang('Non Generik'),
			
			'VRM'			=> '',
			'VNAMA'			=> '',
			'VREG'			=> '',
			
			'Detail'		=> $base->getLang('Detail'),
			'Rekap'			=> $base->getLang('Rekap'),
			'Comodity'		=> $base->getLang('Commodity'),
			'CB_COM'		=> $comb_lokasi,
		));
		
        $this->tpl = $tpl;  
	}/*}}}*/
	
	function sub_act_laporan_penjualan_barang_per_rak($base)/*{{{*/
	{			
	//$base->db->debug=true;
        //if($_SESSION['userdata']->pid==1) $base->db->debug = true;
		$tgl1			= $this->get_var('tgl1');
		$tgl2			= $this->get_var('tgl2');
		$jenis_laporan	= $this->get_var('jenis_laporan');
		
		$kodePabrik		= $this->get_var('kodePabrik');
		$kodeSupp		= $this->get_var('kodeSupp');
		$kodePenjamin	= $this->get_var('kodePenjamin');
		$kodeGk			= $this->get_var('kodeGk');
		$kodePoli		= $this->get_var('kodePoli');
		$kodeGol		= $this->get_var('kodeGol');
		$kodeKat		= $this->get_var('kodeKat');
		$kodedokter		= $this->get_var('kodedokter');
		$asal_pasien	= $this->get_var('asal_pasien');
		$item			= $this->get_var('item');
		$jenis_obat		= $this->get_var('jenis_obat');
		$generik		= $this->get_var('generik');
		$no_rm			= $this->get_var('no_rm');
		$no_rm			= str_replace("/","",$no_rm);
		$no_rm			= str_replace("-","",$no_rm);
		$no_rm			= intval($no_rm);
		$nama_pasien	= $this->get_var('nama_pasien');
		$no_reg			= $this->get_var('no_reg');
		$is_rekap		= $this->get_var('is_rekap');
		$lokasi			= $this->get_var('lokasi');
		
		$is_excel		= $this->get_var('is_excel');
		$kodeUser		= $this->get_var('kodeUser');
		$rak			= $this->get_var('rak');
		$viewsupplier = 'style="display:none"';
		
		$sqlwhere = '';
		$sqlgl = '';
		$sqlwheremain = '';
		$sqlorderby_main = ($is_rekap == 1) ? ' a.input_date, ' : '';
		
        $tpl = $base->_get_tpl('laporan_penjualan_barang_perobat_per_rak.html');
		
        $tpl->defineDynamicBlock(array('list','xls'));
		
		if ($is_excel == '1') 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=Laporan_Penjualan_Obat_dan_Alkes.xls');
			
			$filename = $base->kcfg['basedir']."/images/style.css";
			$fd 			= fopen ($filename, "r");
			$css 			= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
			
			$tpl->assign(array('xls' => ''));
		}
		
		 
		// sek kosong pada variable yang tidak dipakai
		if($jenis_laporan == 'obat') 
		{
			$title = $base->getLang('Laporan Penjualan Obat');
			$kodePabrik		= '';
			$kodeSupp		= '';
			$kodePenjamin	= '';
			$kodedokter		= '';
		}
		if($jenis_laporan == 'pasien')
		{
			$title = $base->getLang('Laporan Penjualan Obat Per Pasien');
			$kodePabrik		= '';
			$kodeSupp		= '';
			$kodePenjamin	= '';
			$kodeGk			= '';
			$kodePoli		= '';
			$kodeGol		= '';
			$kodeKat		= '';
			$asal_pasien	= '';
			$jenis_obat		= '';
			$generik		= '';
			$kodedokter		= '';
		}
		if($jenis_laporan == 'penjamin')
		{
			$title = $base->getLang('Laporan Penjualan Obat Per Penjamin');
			$kodePabrik		= '';
			$kodeSupp		= '';
			$kodeGk			= '';
			$kodePoli		= '';
			$kodeGol		= '';
			$kodeKat		= '';
			$jenis_obat		= '';
			$generik		= '';
			$kodedokter		= '';
		}
		if($jenis_laporan == 'dokter') 
		{
			$title = $base->getLang('Laporan Penjualan Obat Per Dokter');
			$kodePabrik		= '';
			$kodeSupp		= '';
			$kodePenjamin	= '';
			$kodeGk			= '';
			$kodeGol		= '';
			$kodeKat		= '';
			$jenis_obat		= '';
			$generik		= '';
			$sqlorderby_main = " a.nama_dokter, ".$sqlorderby_main;
		}
		if($jenis_laporan == 'departemen') 
		{
			$title = $base->getLang('Laporan Penjualan Obat Per Departemen/Poliklinik');
			$kodePabrik		= '';
			$kodeSupp		= '';
			$kodePenjamin	= '';
			$kodeGol		= '';
			$kodeKat		= '';
			$kodedokter		= '';
			$asal_pasien	= '';	
		}
		if($jenis_laporan == 'golongan') 
		{
			$title = $base->getLang('Laporan Penjualan Obat Per Golongan Barang');
			$kodePabrik		= '';
			$kodeSupp		= '';
			$kodePenjamin	= '';
			$kodeGk			= '';
			$kodePoli		= '';
			$kodeKat		= '';
			$kodedokter		= '';
			$asal_pasien	= '';
			$jenis_obat		= '';
			$generik		= '';
		}
		if($jenis_laporan == 'comodity') 
		{
			$title = $base->getLang('Laporan Penjualan Obat Per Commodity Barang');
			$kodePabrik		= '';
			$kodeSupp		= '';
			$kodePenjamin	= '';
			$kodeGk			= '';
			$kodePoli		= '';
			$kodeKat		= '';
			$kodedokter		= '';
			$asal_pasien	= '';
			$jenis_obat		= '';
			$generik		= '';
		}
		if($jenis_laporan == 'kategori')
		{
			$title = $base->getLang('Laporan Penjualan Obat Per Kategori Barang');
			$kodePabrik		= '';
			$kodeSupp		= '';
			$kodePenjamin	= '';
			$kodeGk			= '';
			$kodePoli		= '';
			$kodeGol		= '';
			$kodedokter		= '';
			$asal_pasien	= '';
			$jenis_obat		= '';
			$generik		= '';
		}
		if($jenis_laporan == 'psikotropika')
		{
			$title = $base->getLang('Laporan Penjualan Obat Psikotropika');
			$kodePabrik		= '';
			$kodeSupp		= '';
			$kodePenjamin	= '';
			$kodeGk			= '';
			$kodePoli		= '';
			$kodeGol		= '';
			$kodeKat		= '';
			$kodedokter		= '';
			$asal_pasien	= '';
			$jenis_obat		= '';
			$generik		= '';
			//$sqlwheremain	= ' AND b.obat_khusus = 1 ';
			$sqlwheremain	= " AND b.kode_benbrg='1005'";
		}
		if($jenis_laporan == 'narkotika')
		{
			$title = $base->getLang('Laporan Penjualan Obat Narkotika');
			$kodePabrik		= '';
			$kodeSupp		= '';
			$kodePenjamin	= '';
			$kodeGk			= '';
			$kodePoli		= '';
			$kodeGol		= '';
			$kodeKat		= '';
			$kodedokter		= '';
			$asal_pasien	= '';
			$jenis_obat		= '';
			$generik		= '';
			$sqlwheremain	= ' AND b.obat_khusus = 2 ';
			$sqlwheremain	= " AND b.kode_benbrg='1002'";
		}
		if($jenis_laporan == 'pabrik')
		{
			$title = $base->getLang('Laporan Penjualan Obat Per Pabrik');
			$kodeSupp		= '';
			$kodePenjamin	= '';
			$kodeGk			= '';
			$kodePoli		= '';
			$kodeGol		= '';
			$kodeKat		= '';
			$kodedokter		= '';
			$asal_pasien	= '';
			$jenis_obat		= '';
			$generik		= '';
			$no_rm			= '';
			$nama_pasien	= '';
			$no_reg			= '';
			$sqlorderby_main = " d.nama_pabrik, ".$sqlorderby_main;
		}
		if($jenis_laporan == 'suplier')
		{
			$title = $base->getLang('Laporan Penjualan Obat Per Suplier/PBF');
			$kodePabrik		= '';
			$kodePenjamin	= '';
			$kodeGk			= '';
			$kodePoli		= '';
			$kodeGol		= '';
			$kodeKat		= '';
			$kodedokter		= '';
			$asal_pasien	= '';
			$jenis_obat		= '';
			$generik		= '';
			$no_rm			= '';
			$nama_pasien	= '';
			$no_reg			= '';
			
			$viewsupplier = "";
			
			if($kodeSupp!='')
				$sqlorderby_main = " e.nama_supp, ".$sqlorderby_main;
		}
        if($jenis_laporan == 'dokter_pabrik')
        {
            $title = $base->getLang('Laporan Penjualan Obat Per Dokter dan Per Pabrik');
			//$kodePabrik		= '';
			$kodeSupp		= '';
			$kodePenjamin	= '';
			$kodeGk			= '';
			$kodeGol		= '';
			$kodeKat		= '';
			$jenis_obat		= '';
			$generik		= '';
			//$sqlorderby_main = " a.nama_dokter, ".$sqlorderby_main;
            
			//$kodePoli		= '';
			//$kodedokter		= '';
			//$asal_pasien	= '';
			//$no_rm			= '';
			//$nama_pasien	= '';
			//$no_reg			= '';
			$sqlorderby_main = "a.nama_dokter, d.nama_pabrik, ".$sqlorderby_main;
        }
				
		$tpl->assign(array(
			'TITLE'		=> $title,
			'Periode Tanggal' => $base->getLang('Tanggal'),
			'VTGL1'		=> $tgl1,
			'VTGL2'		=> $tgl2,
			'Tanggal' 	=> $base->getLang('Tanggal'),
			'DEPT' 		=> $base->getLang('Departemen'),
			'RUANG' 	=> $base->getLang('Gudang'),
			'USER' 		=> $base->getLang('User'),
			'Nama Item' => $base->getLang('NamaItem'),
			'Satuan' 	=> $base->getLang('Satuan'),
			'JML' 		=> $base->getLang('Jumlah'),
			'Subtotal' 	=> $base->getLang('Subtotal'),
			'Pasien' 	=> $base->getLang('Pasien'),
			'Dokter' 	=> $base->getLang('Dokter'),
			'NOREG' 	=> $base->getLang('No Reg'),
			'No.RM' 	=> $base->getLang('No RM'),
			'Nama' 		=> $base->getLang('Nama'),
			'No.Resep' 	=> $base->getLang('No.Resep'),
			'RAK'		=> $base->getLang('Rak'),
            'TANGGAL_LENGKAP' => date('d F Y'),
            'KOTA'            => $base->dbGetOne("SELECT data FROM configs WHERE confname='city'"),
            'JABATAN'         => $base->dbGetOne("SELECT data FROM configs WHERE confname='jab_01'"),
            'NAME'            => $base->dbGetOne("SELECT data FROM configs WHERE confname='nama_01'"),
            'NIP'             => $base->dbGetOne("SELECT data FROM configs WHERE confname='nip_01'"),			
			'VIEWSUPPLIER'	  => $viewsupplier,
            'VIEWPABRIK'   => ($jenis_laporan == 'dokter_pabrik' || $jenis_laporan == 'pabrik')? '':'style="display:none"',//icep 04082014
			
		));
		
		$tgl1 = explode("-",$tgl1);
		$tgl2 = explode("-",$tgl2);
		
		$mydate1 = $tgl1[2].'-'.$tgl1[1].'-'.$tgl1[0];
		$mydate2 = $tgl2[2].'-'.$tgl2[1].'-'.$tgl2[0];
				
		// FILTERING		
		if($kodePabrik!='') 
			$sqlwheremain .= " AND b.kode_pabrik = '".$kodePabrik."' ";
			
		if($kodeSupp!='')
			$sqlwheremain .= " AND c.kode_supp = '".$kodeSupp."' ";
		
		/*if($kodePenjamin!='')
		{
			if($kodePenjamin=='-1') // UMUM
				$sqlwhere .= ' AND (CASE WHEN a.bpid IS NULL THEN a.is_dijamin IS NOT TRUE ELSE a.amount <> 0 END) ';
			if($kodePenjamin=='-2') // ALL DIJAMIN
				$sqlwhere .= ' AND (CASE WHEN a.bpid IS NULL THEN a.is_dijamin IS TRUE ELSE a.potongan <> 0 END) ';
			if($kodePenjamin > 0)
				$sqlwhere .= ' AND f.ifirm_id = '.$kodePenjamin.' AND (CASE WHEN a.bpid IS NULL THEN a.is_dijamin IS TRUE ELSE a.potongan <> 0 END) ';
		}*/
		
		if($kodePenjamin!='')
		{
			if($kodePenjamin=='-1') // UMUM
				$sqlwhere .= ' AND f.ifirm_id IS NULL ';
			if($kodePenjamin=='-2') // ALL DIJAMIN
				$sqlwhere .= ' AND f.ifirm_id IS NOT NULL ';
			if($kodePenjamin > 0)
				$sqlwhere .= ' AND f.ifirm_id = '.$kodePenjamin.' ';
		}
			
		if($kodeGk!='')
		{
			$sqlwhere .= ' AND c.kode_gk = '.$kodeGk.' ';
			$sqlgl .= ' AND kode_gk = '.$kodeGk.' ';
		}
			
		if($kodePoli!='')
			$sqlwhere .= ' AND f.current_dept_nr = '.$kodePoli.' ';
			
		if($rak!='')
			$sqlwhere .= ' AND z.mrpid = '.$rak.' ';
			
		if($kodeGol!='')
			$sqlwheremain .= " AND b.kode_golbrg = '".$kodeGol."' ";
		if($lokasi!='')
			$sqlwheremain .= " AND b.kode_lokasi = ".$lokasi." ";
			
		if($kodeKat!='')
			$sqlwheremain .= " AND b.kel_brg = '".$kodeKat."' ";
			
		if($kodedokter != '')
		{
			$sqlwhere .= " AND a.doctor_id = '".$kodedokter."' ";
		}
		
		if($asal_pasien==2) // RJ
			$sqlwhere .= ' AND f.is_inpatient IS NOT TRUE AND f.pid <> 0 ';
		if($asal_pasien==3) // RI
			$sqlwhere .= ' AND f.is_inpatient IS TRUE ';
		if($asal_pasien==4) // OTC
			$sqlwhere .= ' AND f.pid = 0 ';
			
		if($item!='')
			$sqlwhere .= " AND LOWER(a.description) like '%".strtolower($item)."%' ";
			
		if($jenis_obat==2)
			$sqlwheremain .= " AND b.is_askes IS TRUE ";
		if($jenis_obat==3)
			$sqlwheremain .= " AND b.is_askes IS NOT TRUE ";
			
		if($generik==2)
			$sqlwheremain .= " AND b.generik = '1' ";
		if($generik==2)
			$sqlwheremain .= " AND b.generik = '0' ";
			
		if($no_rm!='')
			$sqlwhere .= " AND f.pid = ".$no_rm." ";
			
		if($nama_pasien!='')
			$sqlwhere .= " AND (LOWER(coalesce(f.nama_bebas,'')||coalesce(j.name_real,'')) like '%".strtolower($nama_pasien)."%') ";
			//$sqlwhere .= " AND (LOWER(f.nama_bebas) like '%".strtolower($nama_pasien)."%' OR LOWER(j.name_real) like '%".strtolower($nama_pasien)."%') ";
		
        if($kodeUser!='')
			$sqlwhere .= " AND c.create_id = ".strtolower($kodeUser);
			
		if($no_reg!='')
			$sqlwhere .= " AND f.no_reg = '".$no_reg."' ";
	
	if($jenis_laporan=='pasien'){
			$sql = "SELECT '-' as input_date ,'-' as  nama_user, 
						'-' as title, '-' as is_paket,
						'-' as kode_brg,
						'-' as nama_barang,
						'-' as kode_satuan,a.nama_rak,
						count((CASE WHEN LOWER(a.title) = 'retur' THEN i.kode_brg ELSE b.kode_brg END)) as banyak,
						sum(a.amount) as amount, sum(a.potongan) as potongan, sum(a.discount) as discount
						,f.no_reg,f.pid 
						,(CASE WHEN f.pid = 0 THEN f.nama_bebas ELSE j.name_real END) as nama_pasien , 
						'-' as no_resep,
						'-' as nama_dokter, 
						(CASE WHEN f.is_inpatient IS TRUE THEN k.class_name||' :'||k.room_prefix||'['||k.bed_prefix||']' ELSE g.name_formal END) as departemen  ,
						'-' as gudang,z.nama_rak
					FROM bill_patient_row a	
						 LEFT JOIN transaksi_d b ON a.bill_id = b.kode_trans_d 
						 LEFT JOIN transaksi c ON b.kode_trans = c.kode_trans
						 LEFT JOIN person d ON a.create_id = d.pid
						 LEFT JOIN person e ON a.doctor_id = e.pid
						 LEFT JOIN regpatient f ON a.regpid = f.regpid
						 LEFT JOIN person j ON j.pid = f.pid
						 LEFT JOIN vhotel_allbed k ON f.current_bed_nr = k.hbid
						 LEFT JOIN department g ON f.current_dept_nr = g.did
						 LEFT JOIN mst_otoritas_d h ON h.kode_otoritas_d = c.kode_gk
						 LEFT JOIN mst_rak_penyimpanan z ON z.kode_gk=c.kode_gk
						 LEFT JOIN (
									SELECT kode_brg, kode_satuan, SUM(vol) as banyak, other_id, reff_code, gltid
									FROM gl_transdetail
									WHERE gttid = 55
										  AND (DATE(trans_date) BETWEEN '".$mydate1."' AND '".$mydate2."')
										  AND gttid_type = 1
										  ".$sqlgl."
									GROUP BY kode_brg, kode_satuan, other_id, reff_code, gltid
									) i ON a.retur_bprid = i.other_id
										-- biar ga duplikat di filter BILL_ID nya
                        				 AND i.gltid = a.bill_id
					WHERE a.bphid IN (16,29,30,40,43)
						  AND (DATE(a.input_date) BETWEEN '".$mydate1."' AND '".$mydate2."')
						  ".$sqlwhere."
					GROUP BY f.no_reg,f.pid
						,f.nama_bebas,j.name_real
						,f.is_inpatient,k.class_name,k.room_prefix,k.bed_prefix,g.name_formal
						,f.no_reg
					ORDER BY f.no_reg,f.pid";
		
	}else{	
		$sql = "SELECT a.input_date,d.name_real as nama_user, 
						a.title, a.is_paket,
						(CASE WHEN LOWER(a.title) = 'retur' THEN i.kode_brg ELSE b.kode_brg END) as kode_brg,
						(CASE WHEN LOWER(a.title) = 'retur' THEN a.description ELSE b.nama_barang END) as nama_barang,
						(CASE WHEN LOWER(a.title) = 'retur' THEN i.kode_satuan ELSE b.kode_satuan END) as kode_satuan, 
						--(CASE WHEN LOWER(a.title) = 'retur' THEN i.banyak ELSE b.banyak END) as banyak, 
						a.numcount  as banyak,
						a.amount, a.potongan, a.discount, 
						f.no_reg,f.pid, 
						(CASE WHEN f.pid = 0 THEN f.nama_bebas ELSE j.name_real END) as nama_pasien, 
						(CASE WHEN LOWER(a.title) = 'retur' THEN i.reff_code ELSE c.no_resep END) as no_resep, 
						e.name_real as nama_dokter,z.nama_rak, 
						(CASE WHEN f.is_inpatient IS TRUE THEN k.class_name||' :'||k.room_prefix||'['||k.bed_prefix||']' ELSE g.name_formal END) as departemen, 
						(CASE WHEN LOWER(a.title) = 'retur' THEN 'APOTIK' ELSE h.otoritas_d END) as gudang
				FROM bill_patient_row a
					 LEFT JOIN transaksi_d b ON a.bill_id = b.kode_trans_d 
					 LEFT JOIN transaksi c ON b.kode_trans = c.kode_trans
					 LEFT JOIN person d ON a.create_id = d.pid
					 LEFT JOIN person e ON a.doctor_id = e.pid
					 LEFT JOIN regpatient f ON a.regpid = f.regpid
					 LEFT JOIN person j ON j.pid = f.pid
					 LEFT JOIN vhotel_allbed k ON f.current_bed_nr = k.hbid
					 LEFT JOIN department g ON f.current_dept_nr = g.did
					 LEFT JOIN mst_otoritas_d h ON h.kode_otoritas_d = c.kode_gk
					  LEFT JOIN mst_rak_penyimpanan z ON z.kode_gk=c.kode_gk
					 LEFT JOIN (
					 			SELECT kode_brg, kode_satuan, SUM(vol) as banyak, other_id, reff_code,gltid
					 			FROM gl_transdetail
								WHERE gttid = 55
									  AND (DATE(trans_date) BETWEEN '".$mydate1."' AND '".$mydate2."')
									  AND gttid_type = 1
									  ".$sqlgl."
								GROUP BY kode_brg, kode_satuan, other_id, reff_code, gltid
								) i ON a.retur_bprid = i.other_id
										-- biar ga duplikat di filter BILL_ID nya
                        				 AND i.gltid = a.bill_id
				WHERE a.bphid IN (16,29,30,40,43)
					  AND (DATE(a.input_date) BETWEEN '".$mydate1."' AND '".$mydate2."')
					  ".$sqlwhere." ";
	}	
		//echo '<pre>'.$sql.'</pre>';
		
		if($is_rekap==1) // DETAIL
		{	
			if($jenis_laporan=='pasien'){
				$sql = "SELECT a.input_date,a.nama_user, a.title, a.is_paket, a.kode_brg, a.nama_barang,a.nama_rak,
							a.kode_satuan, a.banyak, a.amount, a.potongan, a.discount, 
							a.no_reg,a.pid, a.nama_pasien, a.no_resep, a.nama_dokter, a.departemen, a.gudang 
							--COALESCE(d.nama_pabrik,'BELUM DISETING') as nama_pabrik
							--COALESCE(e.nama_supp,'BELUM DISETING') as nama_supp
							".(($kodeSupp!='') ? ", COALESCE(e.nama_supp,'BELUM DISETING') as nama_supp" : "")."
					FROM (".$sql.") a
						  
					ORDER BY a.no_reg,a.pid";
			}else{
				$sql = "SELECT a.input_date,a.nama_user, a.title, a.is_paket, a.kode_brg, a.nama_barang,a.nama_rak,
							a.kode_satuan, a.banyak, a.amount, a.potongan, a.discount, 
							a.no_reg,a.pid, a.nama_pasien, a.no_resep, a.nama_dokter, a.departemen, a.gudang, 
							COALESCE(d.nama_pabrik,'BELUM DISETING') as nama_pabrik
							--COALESCE(e.nama_supp,'BELUM DISETING') as nama_supp
							".(($kodeSupp!='') ? ", COALESCE(e.nama_supp,'BELUM DISETING') as nama_supp" : "")."
					FROM (".$sql.") a,
						 mst_barang b
						 ".(($kodeSupp!='') ? "LEFT JOIN obatsupplier c ON b.kode_brg = c.kode_brg" : "")."
						 LEFT JOIN mst_pabrik d ON b.kode_pabrik = d.kode_pabrik
						 ".(($kodeSupp!='') ? "LEFT JOIN mst_supplier e ON c.kode_supp = e.kode_supp" : "")."
					WHERE a.kode_brg = b.kode_brg
						  ".$sqlwheremain." 
					ORDER BY ".$sqlorderby_main." a.nama_barang ";
			}
		}
		elseif($is_rekap==2) // REKAP
		{

			if($jenis_laporan=='pasien'){
				$sql = "SELECT a.input_date,a.nama_user, a.title, a.is_paket, a.kode_brg, a.nama_barang,
							a.kode_satuan, a.banyak, a.amount, a.potongan, a.discount, 
							a.no_reg,a.pid, a.nama_pasien, a.no_resep, a.nama_dokter, a.departemen, a.gudang 
							--COALESCE(d.nama_pabrik,'BELUM DISETING') as nama_pabrik
							--COALESCE(e.nama_supp,'BELUM DISETING') as nama_supp
							".(($kodeSupp!='') ? ", COALESCE(e.nama_supp,'BELUM DISETING') as nama_supp" : "")."
					FROM (".$sql.") a
						  
					ORDER BY a.no_reg,a.pid";
			}else{
				$sql = "SELECT  '-' as input_date,'-' as nama_user, '-' as title, '-' as is_paket, a.kode_brg, a.nama_barang,
							a.kode_satuan, SUM(a.banyak) as banyak, SUM(a.amount) as amount, SUM(a.potongan) as potongan, SUM(a.discount) as discount, 
							'-' as no_reg, NULL as pid, '-' as nama_pasien, '-' as no_resep, 
							".(($jenis_laporan == 'dokter') ? 'a.nama_dokter' : "'-'")." as nama_dokter, '-' as departemen, '-' as gudang, 
							COALESCE(d.nama_pabrik,'BELUM DISETING') as nama_pabrik
							".(($kodeSupp!='') ? ", COALESCE(e.nama_supp,'BELUM DISETING') as nama_supp" : "")."
					FROM (".$sql.") a,
						 mst_barang b
						 ".(($kodeSupp!='') ? "LEFT JOIN obatsupplier c ON b.kode_brg = c.kode_brg" : "")."
						 LEFT JOIN mst_pabrik d ON b.kode_pabrik = d.kode_pabrik
						 ".(($kodeSupp!='') ? "LEFT JOIN mst_supplier e ON c.kode_supp = e.kode_supp" : "")."
					WHERE a.kode_brg = b.kode_brg
						  ".$sqlwheremain."
					GROUP BY a.kode_brg, a.nama_barang, a.kode_satuan,
							d.nama_pabrik 
							".(($kodeSupp!='') ? ', e.nama_supp' : '')." 
							".(($jenis_laporan == 'dokter') ? ', a.nama_dokter' : '')."
                            ".(($jenis_laporan == 'dokter_pabrik') ? ', a.nama_dokter' : '')."
					ORDER BY ".$sqlorderby_main." a.nama_barang ";
			}
		}
		
		//if($_SESSION['userdata']->pid==1) echo '<pre>'.$sql.'</pre>'; 
		
		$rs = $base->dbquery($sql);
		
		if ($rs->EOF) 
		{
			$tpl->assign(array(
                   'list'	=>'',
                   'VTOTAL'	=> 0,
			));
  		}
		
		$total = 0;
		
		$last_pabrik = '';
		$last_supp 	 = '';
		$resep = "";
        while(!$rs->EOF)
		{					
			
			if($jenis_laporan == 'pabrik')
			{
				if($last_pabrik == '' || $last_pabrik != $rs->fields['nama_pabrik'])
					$subheader = '<tr><td colspan="13"><strong>'.strtoupper($rs->fields['nama_pabrik']).'</strong></td></tr>';
				else
					$subheader = '';
			}
			/*elseif($jenis_laporan == 'suplier')
			{
				 if($last_supp == '' || $last_supp != $rs->fields['nama_supp'])
					$subheader = '<tr><td colspan="13"><strong>'.strtoupper($rs->fields['nama_supp']).'</strong></td></tr>';
				else 
					$subheader = '';
				$subheader = '';
			}*/
			elseif($jenis_laporan == 'dokter')
			{
				if($last_dokter == '' || $last_dokter != $rs->fields['nama_dokter'])
					$subheader = '<tr><td colspan="13"><strong>'.strtoupper($rs->fields['nama_dokter']).'</strong></td></tr>';
				else
					$subheader = '';
			}
			else
				$subheader = '';
				
			$nama_barang = $rs->fields['nama_barang'];
			if($rs->fields['title']=='Retur') $nama_barang .= ' [Retur]';
			if($rs->fields['is_paket']=='t') $nama_barang .= ' [Paket]';
			
      /**luki: ngga kepake ??

			$supp = $base->dbgetone("SELECT array(SELECT y.nama_supp 
												 FROM obatsupplier x, mst_supplier y 
												 WHERE x.kode_supp = y.kode_supp AND x.kode_brg = '".$rs->fields['kode_brg']."')");
			$supp = str_replace("\"","",$supp);
			$supp = str_replace("{","- ",$supp);
			$supp = str_replace("}","",$supp);
			$supp = str_replace(",","<br> - ",$supp);
      */
			
			$tpl->AssignDynamic('list', array(
				'SUBHEADER'			=> $subheader,
				'VTGL'				=> ($rs->fields['input_date']=='-')? '-' : date('d-m-Y',strtotime($rs->fields['input_date'])),
				'VDEPARTEMENT'		=> $rs->fields['departemen'],
				'VRUANG'			=> $rs->fields['gudang'],
				'VUSER'				=> $rs->fields['nama_user'],
				'VNAMA_ITEM'		=> $nama_barang,
				'VSATUAN'			=> $rs->fields['kode_satuan'],
				'VJML'				=> round($rs->fields['banyak'],0),
				'VSUBTOTAL'			=> $this->format_money($base,$rs->fields['amount'] + $rs->fields['potongan']),
				'VNOREG'			=> $rs->fields['no_reg'],
				'VNORM'				=> ($rs->fields['pid'] == '')? '-' : $this->get_medical_record_id($rs->fields['pid']),
				'VNAMA_PASIEN'		=> $rs->fields['nama_pasien'],
				'VNAMA_DOK'			=> $rs->fields['nama_dokter'],
				'VNO_RESEP'			=> $rs->fields['no_resep'],
				'VSUPPLIER'			=> $supp,
                'VPABRIK'           => $rs->fields['nama_pabrik'],//icep 04082014
				'VRAK'				=> $rs->fields['nama_rak'],
			));
			$tpl->parseConcatDynamic('list');
            if($resep!=$rs->fields['no_resep']) $tores += 1;
            $resep = $rs->fields['no_resep'];
            $totem += 1;
            
			$total += $rs->fields['amount'] + $rs->fields['potongan'];
			
			$last_pabrik = $rs->fields['nama_pabrik'];
			$last_supp 	 = $rs->fields['nama_supp'];
			$last_dokter = $rs->fields['nama_dokter'];
			
			$rs->moveNext();
		}
		if($_SESSION['userdata']->pid==1)
        {
            //var_dump($tores, $totem);
        }
        
		$tpl->assign(array(
			'VTOTAL'		=> $this->format_money($base,$total),
            'VTORES'    => $tores,
            'VTOTEM'    => $totem,
		));
		
        $this->tpl = $tpl;  
	}/*}}}*/

	function sub_laporan_transaksi_barang($base){ /*}}}*/
	// $base->db->debug = true;
    $tpl = $base->_get_tpl('laporan_transaksi_barang.html');
    //$tpl->defineDynamicBlock(array('row'));

    //XLS ATAU HTML ?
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
    }else if($this->get_var('print')=='yes'){

      $tpl = $base->_get_tpl('laporan_transaksi_barang_print.html');
      $tpl->defineDynamicBlock(array('row'));
    }
    else
    {
      $tpl->defineDynamicBlock(array('row','ket'));
	$tpl->Assign('ket','');//cv
    }

    $tgl1 = $this->get_var('tgl1',date('d-m-Y'));
    $tgl2 = $this->get_var('tgl2',date('d-m-Y'));
    $kel_brg = $this->get_var('kel_brg');
    $gol = $this->get_var('gol');
    $kode_gk_peng = $this->get_var('kode_gk_peng');
    $kode_gk_pener = $this->get_var('kode_gk_pener');
    $brg = $this->get_var('brg');
    $coaid = $this->get_var('coaid');
    $kode_bentuk = $this->get_var('kode_bentuk');
    $jenis_transaksi = $this->get_var('jenis_transaksi');
    $kodebrg = $this->get_var('kodebrg');
    $kode_golbrg = $this->get_var('kode_golbrg');
    $tipe_laporan = $this->get_var('tipe_laporan');
    loadClass('dateparse'); //add cv
    $d = new dateparse; //add cv
    //echo $kel_brg; 

    //ruangan
    $sql = "SELECT b.otoritas_d AS nama_ruang,b.kode_otoritas_d AS kode_ruang 
            FROM mst_otoritas_d b 
            WHERE b.kode_otoritas<>-2  ORDER BY lower(b.otoritas_d) ";
    $rs_peng  = $base->dbquery($sql);

    $sql = "(SELECT 'ALL' AS nama_ruang, '' AS kode_ruang)
            UNION ALL
            (SELECT b.otoritas_d AS nama_ruang,b.kode_otoritas_d::VARCHAR AS kode_ruang 
            FROM mst_otoritas_d b 
            WHERE b.kode_otoritas<>-2  ORDER BY lower(b.otoritas_d))";
    $rs_pener  = $base->dbquery($sql);

    //kategori group
    $sql = "SELECT kel_brg,kel_brg FROM mst_barang GROUP BY kel_brg ORDER BY kel_brg";
    $rst = $base->dbquery($sql);

    // golongan
    $Gsql = "SELECT 'Logistik', 1 UNION SELECT 'Obat/Alkes', 2";
    $Grs = $base->dbquery($Gsql);

    //material group
    $rsbentuk = $base->dbquery("SELECT bentuk, kode_bentuk FROM mst_bentuk ORDER BY bentuk");

    //cbcoa
    $sqlcoa = "SELECT coacode||'::'||coaname, coaid FROM gl_coa WHERE coacode LIKE '113%%%' and allow_post = 't'";
    $coa  = $base->dbquery($sqlcoa);
    $cbcoa  = $coa->getMenu2('coaid',$coaid,true,false,0,"class='textbox' id='coaid'");

    //jenis transaksi
    $sql_transaksi = "SELECT 'Transfer' as nama, 1 as id
                      UNION ALL
                      SELECT 'Cost Item Usage' as nama , 2 as id";
    $rs_transaksi = $base->dbquery($sql_transaksi);

    //kel brg
    $sql = "(SELECT 'ALL' AS golongan, '-1' AS kode_golongan) UNION ALL (SELECT kode_golongan || ' | ' ||golongan,kode_golongan FROM mst_golongan ORDER BY golongan)";
    $rst_kel_brg = $base->dbquery($sql);

    $sql = "SELECT 'Detail' as nama,'dt' as id
            UNION ALL
            SELECT 'Rekap' as nama,'rk' as id";
    $rs_tipe = $base->dbquery($sql);

    //add cv
    if($jenis_transaksi == '1'){
        $vtranstype = 'Transfer';    
    }else if($jenis_transaksi == '2'){
        $vtranstype = 'Cost Item Usage';
    }else{
        $vtranstype = '-';
    }


    $tpl->assign(array(
      'TITLE'          => $base->getlang('Laporan Transaksi Barang'),
      'tanggal'        => $base->getlang('Periode'),
      'KODE'           => $base->getlang('Kode Item'),
      'golongan'       => $base->getlang('Kategori Barang'),
      'gol'            => $base->getlang('Golongan Barang'),
      'ruangan'        => $base->getlang('Ruangan Pengirim'),
      'ruangan'        => $base->getlang('Ruangan Pengirim'),
      'barang'         => $base->getlang('Nama Item'),
      'ruangan_pengirim'  => $base->getlang('Ruangan Pengirim'),
      'ruangan_penerima'  => $base->getlang('Ruangan Penerima'),
      'Material Group'    => $base->getlang('Kelompok Barang'),
      'Coa Inv'        => $base->getLang('COA'),
      'jenis_transaksi'      => $base->getlang('Jenis Transaksi'),
      'tampilkan'      => $base->getlang('Filter'),
      'TANGGAL'      => $base->getlang('Tanggal'),
      'ITEM'           => $base->getlang('Nama Item'),
      'SAT'            => $base->getlang('Satuan'),
      'GOL'            => $base->getlang('Golongan Barang'),
      'MATERIAL GROUP' => $base->getlang('Kelompok Barang'),
      'KOMODITI'       => $base->getlang('Komoditi'),
      'AMOUNT'         => $base->getlang('Nominal'),
      'STOK'           => $base->getlang('Jumlah Item'),
      'AKTIF'          => $base->getlang('Status'),
      'VTGL1'          => $tgl1,
      'VTGL2'          => $tgl2,
      'VKODE_BRG'      => $kodebrg,
      'VKODE_BRG'      => $kodebrg,
      'vbrg'           => $brg,
      'combo_golongan' => $rst->getMenu2('kel_brg',$kel_brg,true,false,0,"class='textbox' id='kel_brg'"),
      'ctampilkan'     => $Grs->getMenu2('gol',$gol,true,false,0,"class='textbox' id='gol'"),
      'cmbGol'         => $rst_kel_brg->getMenu2('kode_golbrg',$kode_golbrg,false,false,0,"class='textbox' id='kode_golbrg'"),
      'combo_ruangan_pengirim' => $rs_peng->getMenu2('kode_gk_peng',$kode_gk_peng,true,false,0,"class='textbox' id='kode_gk_peng'"),
      'combo_ruangan_penerima' => $rs_pener->getMenu2('kode_gk_pener',$kode_gk_pener,false,false,0,"class='textbox' id='kode_gk_pener'"),
      'CBMATERIAL'    => $rsbentuk->getMenu2('kode_bentuk',$kode_bentuk,true,false,0,"class='textbox' id='kode_bentuk'"), 
      'CBCOA'     => $cbcoa, 
      'cjenis_transaksi'  => $rs_transaksi->getMenu2('jenis_transaksi',$jenis_transaksi,true,false,0,"class='textbox' id='jenis_transaksi'"),
      'ctipelaporan'  => $rs_tipe->getMenu2('tipe_laporan',$tipe_laporan,false,false,0,"class='textbox' id='tipe_laporan'"),

      //add cv
      'vperiode'    => $d->isodate2stringina(date('Y-m-d',strtotime($tgl1)))." &nbsp;&nbsp;-&nbsp;&nbsp; ".$d->isodate2stringina(date('Y-m-d',strtotime($tgl2))),
      //'vperiode'    =>date('d M Y',strtotime($tgl1))." &nbsp;&nbsp;-&nbsp;&nbsp; ".date('d M Y',strtotime($tgl2)),
      'vr_sender'   => ($kode_gk_peng != '')? $base->dbgetone("SELECT b.otoritas_d AS nama_ruang FROM mst_otoritas_d b WHERE b.kode_otoritas_d ='".$kode_gk_peng."'") : '-',
      'vr_receiver' => ($kode_gk_pener != '')? $base->dbgetone("SELECT b.otoritas_d AS nama_ruang FROM mst_otoritas_d b WHERE b.kode_otoritas_d ='".$kode_gk_pener."'") : '-',
      'vtranstype'  => $vtranstype,
      'DSP_REKAP'   => ($tipe_laporan=='rk')? 'none' : '',
      'COLS_RK'     => ($tipe_laporan=='rk')? '5' : '6',
    ));

    $addsql = "";
    if($gol!=''){
      if($gol==1) $addsql .= " AND b.is_logistik = 't' ";
      if($gol==2) $addsql .= " AND b.is_logistik = 'f' ";
    }

    if($kodebrg!='') $addsql .= " AND b.kode_brg = '$kodebrg'";
    if($brg!='') $addsql .= " AND lower(b.nama_brg) LIKE lower('%$brg%')";
    if($kode_bentuk !='') $addsql .= " AND h.kode_bentuk = '$kode_bentuk' ";
    if($kode_golbrg!='-1') $addsql .= " AND g.kode_golongan = '$kode_golbrg'";
    if($kel_brg != '') $addsql .= " AND b.kel_brg = '$kel_brg'"; #echo $kel_brg." ".$addsql;
    if($kode_gk_peng !='') $addsql .= " AND a.kode_gk = ".$kode_gk_peng;
    if($kode_gk_pener !=''){
        if($jenis_transaksi == 1){
            $addsql .= " AND a.subid = ".$kode_gk_pener;  
        }else{
            $addsql .= " AND a.reff_kode_gk = ".$kode_gk_pener;
        }
    } 
    if($this->get_var('tampil')=='yes'){
     // echo "masuk";
      if($jenis_transaksi==1){ //dari transfer

        $sql = "SELECT a.kode_brg,a.gltid,a.kode_gk,a.reff_kode_gk,
                              a.kode_satuan,a.reff_code,a.trans_date,
                              b.nama_brg, 
                              c.otoritas_d as pengirim, 
                              d.otoritas_d as penerima,
                              e.login_name, a.other_reff_code as kode_spbgk,
                              SUM(a.vol) as vol, SUM(a.credit) AS nominal                          
                              ,g.golongan, h.bentuk
                             , (SELECT bb.nama_rak FROM mst_setup_minimal aa,mst_rak_penyimpanan bb WHERE aa.kode_brg=b.kode_brg AND aa.mrpid=bb.mrpid AND aa.kode_gk=$kode_gk_peng limit 1) as nama_rak
                             , i.keterangan
                             , SUM(CASE WHEN a.debet>0 THEN a.debet ELSE (-1 * a.credit) END) / CASE WHEN SUM(a.vol*bb.isikecil)=0 THEN 1 ELSE SUM(a.vol*bb.isikecil) END AS wacc
                             ,(CASE WHEN b.is_aktif = 't' THEN 'Aktif' ELSE 'Tidak Aktif' END) as aktif
				, b.kel_brg
                             
                      FROM gl_transdetail a
                            INNER JOIN barang_satuan bb ON (a.kode_brg=bb.kode_brg AND a.kode_satuan=bb.kode_satuan)
                           LEFT JOIN mst_otoritas_d c ON a.kode_gk = c.kode_otoritas_d
                           LEFT JOIN mst_otoritas_d d ON a.reff_kode_gk = d.kode_otoritas_d,
                           mst_barang b 
                           LEFT JOIN mst_golongan g on (b.kode_golbrg=g.kode_golongan)
                           LEFT JOIN mst_bentuk h on (b.kode_benbrg=h.kode_bentuk)
                           LEFT JOIN mst_lokasi i on (b.kode_lokasi=i.kode_lokasi)

                           , web_users e, gl_trans f
                      WHERE a.vol<0
                           AND a.gttid=52 AND (a.gttid_sub_type<>'yes' OR a.gttid_sub_type IS NULL)
                           AND a.kode_brg=b.kode_brg
                           AND a.modify_id=e.pid AND a.gltid = f.gltid 
                           AND DATE(a.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2')
                           $addsql
                           
                      GROUP BY a.kode_brg,a.gltid, a.kode_satuan,a.reff_code,a.trans_date,a.kode_gk,
                              b.nama_brg, pengirim, penerima,a.other_reff_code, e.login_name, a.reff_kode_gk
                              ,g.golongan, h.bentuk, nama_rak, i.keterangan, b.is_aktif, b.kel_brg
                      ORDER BY a.trans_date DESC, b.nama_brg"

                    ;


      }else if($jenis_transaksi==2){

        $sql = "SELECT a.kode_brg,a.gltid, a.kode_gk, a.reff_kode_gk,
                        a.kode_satuan,a.reff_code,a.trans_date,
                        b.nama_brg, 
                        c.otoritas_d as pengirim, 
                        d.otoritas_d as penerima,
                        e.login_name, a.other_reff_code as kode_spbgk,
                        SUM(a.vol) as vol, SUM(a.credit) AS nominal 
                        ,g.golongan, h.bentuk
                         , (SELECT bb.nama_rak FROM mst_setup_minimal aa,mst_rak_penyimpanan bb WHERE aa.kode_brg=b.kode_brg AND aa.mrpid=bb.mrpid AND aa.kode_gk=$kode_gk_peng limit 1) as nama_rak
                         , i.keterangan
                         , SUM(CASE WHEN a.debet>0 THEN a.debet ELSE (-1 * a.credit) END) / CASE WHEN SUM(a.vol*bb.isikecil)=0 THEN 1 ELSE SUM(a.vol*bb.isikecil) END AS wacc                           
                         , (CASE WHEN b.is_aktif = 't' THEN 'Aktif' ELSE 'Tidak Aktif' END) as aktif
			, b.kel_brg
                FROM gl_transdetail a
                      INNER JOIN barang_satuan bb ON (a.kode_brg=bb.kode_brg AND a.kode_satuan=bb.kode_satuan)
                     LEFT JOIN mst_otoritas_d c ON a.kode_gk = c.kode_otoritas_d
                     LEFT JOIN mst_otoritas_d d ON a.reff_kode_gk = d.kode_otoritas_d,
                     mst_barang b 
                     LEFT JOIN mst_golongan g on (b.kode_golbrg=g.kode_golongan)
                     LEFT JOIN mst_bentuk h on (b.kode_benbrg=h.kode_bentuk)
                     LEFT JOIN mst_lokasi i on (b.kode_lokasi=i.kode_lokasi)
                     , web_users e, gl_trans f
                WHERE a.vol<0
                     AND a.gttid=59
                     AND a.kode_brg=b.kode_brg
                     AND a.modify_id=e.pid AND a.gltid = f.gltid 
                     AND DATE(a.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') 
                      AND a.other_code IS NULL
                     {$addsql}
                GROUP BY a.kode_brg,a.gltid, a.kode_satuan,a.reff_code,a.trans_date, a.kode_gk,
                        b.nama_brg, pengirim, penerima,a.other_reff_code, e.login_name, a.reff_kode_gk
                        ,g.golongan, h.bentuk, nama_rak, i.keterangan, b.is_aktif, b.kel_brg
                ORDER BY a.trans_date DESC";

      }

    if($tipe_laporan=='rk'){
      $sql = "SELECT distinct a.kode_brg,'' as gltid,-- a.kode_gk,-- a.reff_kode_gk,
                a.kode_satuan,'' as reff_code,'' as trans_date,
                a.nama_brg,-- a.pengirim, 
		 '' as login_name
                ,sum(a.vol) as vol, sum(a.nominal) as nominal,a.golongan, a.bentuk, '' as nama_rak, sum(wacc) as wacc 
                ,a.aktif , a.kel_brg
                                      --, a.gltid
              FROM ( ".$sql." ) a
              GROUP BY a.kode_brg,-- a.kode_gk,-- a.reff_kode_gk,
                        a.kode_satuan,-- a.pengirim, a.penerima,
                        a.nama_brg,-- a.kode_spbgk,
		a.golongan, a.bentuk,a.aktif  , a.kel_brg";

    }


//    echo "<pre>".$sql."</pre>";


     if(!empty($this->P))  $arr=$this->P;
    else if(!empty($this->Q)) $arr=$this->Q;
    foreach($arr as $k => $v){
            if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
      }  
    $link .= $add_link;
    
    //print_r($link);
    
    global $QUERY_STRING;
    $QUERY_STRING = $link;
    
   // echo "<pre>$sql</pre>";
    $p = new TeraNavbar($base);
      $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
    
    if ($this->get_var('xls') == 'yes' || $this->get_var('print')=='yes')
    {
      $rs = $base->dbquery($sql); //ngga ada paging
    }
    else
    {
      $rs = $p->Execute($sql,($base->kcfg['maxnum']*2),($base->kcfg['maxnum']*2));
    }
    //buat total
    //$rsx = $base->dbquery($sql);
    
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

    //$rs = $base->dbquery($sql);
    if($rs->EOF){
      $tpl->assign('row','<tr><td colspan="8">'.$base->getLang('Data tidak ditemukan ').'</td></tr>');
    }else{
      while(!$rs->EOF){
        

        $avg      = $rs->fields['wacc'];//$rs->fields['debminkredit']/$stoknya;
        if($avg<0) $avg = $avg * -1;

        $tot_amount += round($rs->fields['nominal'],0);
        $tot_avg += $avg;
        $tot_stok += trim($rs->fields['vol'], "-");
        $tpl->assignDynamic('row', array(
          'VTANGGAL'          => $tipe_laporan=='rk' ? '-' : date('d M Y, H:i',strtotime($rs->fields['trans_date'])),
          'VKODE'             => $rs->fields['kode_brg'],
          'VITEM'             => $rs->fields['nama_brg'],
          'VSAT'              => $rs->fields['kode_satuan'],
          'VGOL'              => $rs->fields['golongan'],
          'VMATERIAL GROUP'   => $rs->fields['bentuk'],
          'VRAK_PENYIMPANAN'  => $rs->fields['nama_rak'],
          'VKOMODITI'         => $rs->fields['keterangan'],
          'VWACC'             => ($is_excel == 1) ? round($avg,0) : number_format($avg,0,',','.'),
          'VAMOUNT'           => ($is_excel == 1) ? round($rs->fields['nominal'],0) : number_format($rs->fields['nominal'],0,',','.'),
          'VSTOK'             => trim($rs->fields['vol'], "-")  ,
          'VAKTIF'             => $rs->fields['aktif'],
	  'VKATEG'            => $rs->fields['kel_brg'],
        ));
        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
      }


    }
  }else {
    $tpl->assign('row','<tr><td colspan="8">'.$base->getLang('Data tidak ditemukan ').'</td></tr>');
  }

    $tpl->assign(array(
      'VTOT_WACC'   => ($is_excel == 1) ? round($tot_avg,0) : number_format($tot_avg,0,',','.'),
      'VTOT_AMOUNT' => ($is_excel == 1) ? round($tot_amount,0) : number_format($tot_amount,0,',','.'),
      'VTOT_STOK' => ($is_excel == 1) ? round($tot_stok,0) : number_format($tot_stok,0,',','.'),

    ));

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

	function sub_laporan_pemakaian_paket_amenitis($base) /*}}}*/
  {
    #if ($_SESSION['userdata']->pid==1) $base->db->debug = true;
    /*
    $is_excel = $this->get_var('is_excel');
    $is_print = $this->get_var('is_print');
    if ($is_excel == 'yes') {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=laporan_pemakaian_paket_amenitis.xls');
      $tpl = $base->_get_tpl('laporan_pemakaian_paket_amenitis_prn.html');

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
      $newtpl->assign('ONE', '<html><head><style>'.$css.'</style></head><body>');
      $newtpl->parseConcat();
    }else if ($is_print == 'yes') {
      $tpl = $base->_get_tpl('laporan_pemakaian_paket_amenitis_prn.html');
    }else {
      $tpl = $base->_get_tpl('laporan_pemakaian_paket_amenitis.html');
    }

    $tpl->defineDynamicBlock('row');
    */
    loadclass('dateparse');
    $dp = new dateparse;
    $tgl1 = $this->get_var('tgl1', date('d-m-Y'));
    $tgl2 = $this->get_var('tgl2', date('d-m-Y'));
    $nmitem = $this->get_var('nmitem');
    $kditem = $this->get_var('kditem');
    $hrid = $this->get_var('hrid');
    $hcid = $this->get_var('hcid');
    $tampil = $this->get_var('tampil');
    $hnsid = $this->get_var('hnsid'); //add cv 200815

    //new by cv 200815, pake 1 template lebih OK biar gak banyak file n gak banyak ngedit kalo ada perubahan
    $excel     = $this->get_var('xls');
    $prn       = $this->get_var('prn');
    $tpl = $base->_get_tpl('laporan_pemakaian_paket_amenitis.html');
    $tpl->defineDynamicBlock(array('search','print','row'));
    //XLS ATAU HTML ?
    if ($excel == 't')
    {
        $tpl->Assign('search','');
        $tpl->Assign('print','');
        $tableTitle = 'tableTitle';
        header('content-type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename=laporan_pemakaian_paket_amenitis_'.$tgl1.'_'.$tgl2.'.xls');
        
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
    //end cv template

    if ($tampil) {
      $addSQL = "";
      if ($nmitem) $addSQL .= " AND trim(lower(c.nama_brg)) LIKE lower('%".trim($nmitem)."%')  "; //dilengkapi by cv 200815
      if ($kditem) $addSQL .= " AND trim(c.kode_brg)='".trim($kditem)."' "; //dilengkapi by cv 200815
      if ($hrid) $addSQL .= " AND g.hrid=".$hrid." "; //dilengkapi by cv 200815
      if ($hcid) $addSQL .= " AND h.hcid=".$hcid." "; //dilengkapi by cv 200815
      if ($hnsid) $addSQL .= " AND g.hnsid=".$hnsid." "; //add by cv 200815

      $sql = "SELECT b.tanggal, g.room_prefix || ' ' || g.room_nr AS no_kamar, h.class_name, i.name_real, i.title, e.regpid, e.doctor_id
		,format_rm(i.pid) as norm,c.kode_brg,c.nama_brg, e.referrer_notes
                ,(SELECT '[' || b.kode || '] ' || b.nama FROM patient_icd a, icd10 b WHERE b.icdid=a.icdid AND a.regpid=e.regpid ORDER BY a.create_time LIMIT 1) as diagnosa
              FROM transaksi_d a, transaksi b, mst_barang c, mst_kel_brg d, regpatient e, hotel_bed f, hotel_room g, hotel_class h, person i
              WHERE b.kode_trans=a.kode_trans AND c.kode_brg=a.kode_brg AND d.kel_brg=c.kel_brg --AND d.kel_brg='HOUSEKEPING EQUIPMENT' 
		AND e.regpid=b.noreg AND f.hbid=e.current_bed_nr
                AND g.hrid=f.hrid AND h.hcid=g.hcid AND i.pid=e.pid AND DATE(b.tanggal) BETWEEN DATE('$tgl1') AND ('$tgl2') $addSQL
              ORDER BY DATE(b.tanggal), i.name_real";
      $rs = $base->dbQuery($sql);

      //if ($rs->EOF) $tpl->assign('row', '<tr><td colspan="7" align="center">Data Tidak Ditemukan</td></tr>');

      //$no = 1;

	//add cv, pake paging biar gak berat kalo mau di tampilih semua barang
      if(!empty($this->P))  $arr=$this->P;
        else if(!empty($this->Q)) $arr=$this->Q;
        
        foreach($arr as $k => $v)
        {
          if($k!='row' && $k!='mod')$add_link .= "&cmd=rep_manual_jurnal_ar&".$k."=".$v."";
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
          $tpl->assign('row','<tr><td colspan="9" align="center">'.$base->getLang('Data tidak ditemukan').'</td></tr>');
        }
        
        
        $num = @intval($this->get_var('row') * $base->kcfg['maxnum']);
        $no = 1;
        //end cv
      while (!$rs->EOF) {
        $sql_diag = "SELECT b.kode, b.nama FROM patient_icd a, icd10 b WHERE b.icdid=a.icdid AND a.regpid=".$rs->fields['regpid'];
        $rs_diag = $base->dbQuery($sql_diag);
	/* closed, ngaco bos, icd pasien lain ikut ke ambil juga ini
        while (!$rs_diag->EOF) {
          if ($mulai) $br = "<br />";
          $diag .= $br."[".$rs_diag->fields['kode']."] ".$rs_diag->fields['nama'];
          $mulai = true;
          $rs_diag->moveNext();
        }
	*/

        $tpl->assignDynamic('row', array(
          'VNO'       => $no+$num,//$no++,
          'VTGL'      => $dp->isodate2stringina(date('Y-m-d', strtotime($rs->fields['tanggal']))),
          'VNOKMR'    => $rs->fields['no_kamar'],
          'VKLSKMR'   => $rs->fields['class_name'],
          'VNMPAS'    => ucfirst(strtolower($rs->fields['name_real']))." ".$rs->fields['title'] ." <strong>[".$rs->fields['norm']."]</strong>",
          'VDIAGNOSA' => $rs->fields['referrer_notes'],//$diag,
          'VNMDOC'    => $this->_get_doctor_name($base, $rs->fields['doctor_id']),
	  //add cv 200815
          'VKODEBRG'  => $rs->fields['kode_brg'],
          'VNMBRG'    => $rs->fields['nama_brg'],
        ));

        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
	$no++;
      }
    }else{
      $tpl->assign('row', '<tr><td colspan="7" align="center">Data Tidak Ditemukan</td></tr>');
    }

    $sql_ruang = "SELECT a.class_name||' - '||b.room_prefix, hrid FROM hotel_class a LEFT JOIN hotel_room b ON (a.hcid=b.hcid) WHERE a.hcid<>0 ORDER BY a.hcid, b.room_nr ASC";
    $rs_ruang = $base->dbquery($sql_ruang);
    $cbruang = $rs_ruang->getMenu2('hrid', $hrid, true, 0, true, 'class="textbox" id="hrid"');

    $sql_kls = "SELECT class_name, hcid FROM hotel_class ORDER BY hcid ASC";
    $rs_kls = $base->dbquery($sql_kls);
    $cbkamar = $rs_kls->getMenu2('hcid', $hcid, true, 0, true, 'class="textbox" id="hcid"');

    $tpl->assign(array(
      'TITLE'     => $base->getLang('Laporan Pemakaian Barang'),
      'PERIODE'   => $base->getLang('Periode'),
      'VTGL1'     => $tgl1,
      'SAMPAI'    => $base->getLang('Sampai'),
      'VTGL2'     => $tgl2,
      'NMITEM'    => $base->getLang('Nama Item'),
      'VNMITEM'   => $nmitem,
      'KDITEM'    => $base->getLang('Kode Item'),
      'VKDITEM'   => $kditem,
      'RUANG'     => $base->getLang('Ruangan'),
      'CBRUANG'   => $cbruang,
      'KAMAR'     => $base->getLang('Kelas Kamar'),
      'CBKAMAR'   => $cbkamar,
      'CARI'      => $base->getLang('Cari'),
      'XLS'       => $base->getLang('XLS'),
      'PRINT'     => $base->getLang('Print Preview'),
      'TITLE2'    => $base->getLang('Laporan Pemakaian Barang'),
      'TGL1'      => $dp->isodate2stringina(date('Y-m-d', strtotime($tgl1))),
      'TGL2'      => $dp->isodate2stringina(date('Y-m-d', strtotime($tgl2))),
      'NO'        => $base->getLang('No'),
      'TGL'       => $base->getLang('Tanggal'),
      'NOKMR'     => $base->getLang('No Kamar'),
      'KLSKMR'    => $base->getLang('Kelas Kamar'),
      'NMPAS'     => $base->getLang('Nama Pasien'),
      'DIAGNOSA'  => $base->getLang('Diagnosa'),
      'NMDOC'     => $base->getLang('Nama Dokter'),
      'SID'       => MYSID,

      //begin add cv 200815
      'vhnsid'    => $hnsid, 
      'listing'   => ($prn == 't')? 'print' : 'listing',
      'ACTION'    => '?mod=farmasi_report_stat&cmd=laporan_pemakaian_paket_amenitis&'.MYSID,
      'mod_excel' => '?mod=farmasi_report_stat_noheader&cmd=laporan_pemakaian_paket_amenitis&'.MYSID,
      //end add cv 200815
    ));

    $this->tpl = $tpl;
  } /*}}}*/

  //author : cv 20-08-2015
  //menampilkan list data lantai
  function sub_show_nurse_station($base) /*{{{*/
    {
    	$hcid = $this->get_var('hcid');
        $hnsid = $this->get_var('hnsid');
        
        if($hcid!=''){
            
            $sqlru = "
                      SELECT a.nurse_station_name,a.hnsid
                      FROM hotel_nurse_station a, hotel_room b
                      WHERE a.hnsid=b.hnsid AND b.hcid=".$hcid." 
                      GROUP BY a.nurse_station_name,a.hnsid  
                      ORDER BY a.nurse_station_name
                      ";
        	$rs = $base->dbQuery($sqlru);
            
            $dtJSON = "";
        	if(!$rs->EOF) 
        	{
        		$combo = '<select name="nstation" id="nstation" onchange="get_hnsid(this.value);">';
        		$combo .= '<option value=""></option>'; 				
        		while(!$rs->EOF)
        		{
        			if($hnsid==$rs->fields['hnsid']) $combo .= '<option value="'.$rs->fields['hnsid'].'" selected>'.$rs->fields['nurse_station_name'].'</option>';
        			else $combo .= '<option value="'.$rs->fields['hnsid'].'">'.$rs->fields['nurse_station_name'].'</option>'; 				
        			$rs->moveNext();
        		}
        		$combo .= '</select>';
        	} else
        		$combo = "";
        	
        	$dtJSON[] = array('combo'=>$combo);
        	
         }
    	die(json_encode($dtJSON));
    } /*}}}*/

	function sub_laporan_narkotika_psikotropika($base) /*{{{*/
	{
		#if ($_SESSION['userdata']->pid==1) $base->db->debug = true;

		$tpl = $base->_get_tpl('laporan_narkotika_psikotropika.html');

		$type = $this->get_var('type');
		$tgl1 = $this->get_var('tgl1', date('d-m-Y'));
		$tgl2 = $this->get_var('tgl2', date('d-m-Y'));
		$kode_gk = $this->get_var('kode_gk');

		if ($type==1)
		  $title = $base->getLang('REKAPITULASI LAPORAN NARKOTIKA');
		elseif ($type==2)
		  $title = $base->getLang('REKAPITULASI LAPORAN PSIKOTROPIKA');

		if ($_SESSION['userdata']->is_admin=='f') {
		  $d_gudang = $base->dbgetone("SELECT gudang FROM web_users WHERE pid = ".$_SESSION['userdata']->pid);
		  $a_gudang = unserialize($d_gudang);
		  $new_gudang = @implode(",",$a_gudang);

		  if($new_gudang=='') 
			$sql_gudang = " AND kode_otoritas_d IN (-9999999)";
		  else
			$sql_gudang = " AND kode_otoritas_d IN (".$new_gudang.")";
		}
		
		$sql = "SELECT 'All' as nama_ruang,0 as kode_ruang
					UNION ALL 
					(
						SELECT b.otoritas_d AS nama_ruang,b.kode_otoritas_d AS kode_ruang 
						FROM mst_otoritas_d b 
						WHERE b.is_show='t' $sql_gudang
						ORDER BY nama_ruang
					)";
		$rs  = $base->dbquery($sql);
		$cbgudang = $rs->GetMenu2('kode_gk', $kode_gk, false, false, 0, 'class="textbox" id="kode_gk"');

		$tpl->assign(array(
		  'TITLE'   => $title,
		  'PERIODE' => $base->getLang('Periode'),
		  'TYPE'    => $type,
		  'VTGL1'   => $tgl1,
		  'SAMPAI'  => $base->getLang('Sampai'),
		  'VTGL2'   => $tgl2,
		  'KEY'     => $base->getLang('Key Search'),
		  'VKEY'    => $key,
		  'GUDANG'  => $base->getLang('Gudang'),
		  'CBGUD'   => $cbgudang,
		  'SEACRH'  => $base->getLang('View'),
		  'XLS'     => $base->getLang('XLS'),
		  'SID'     => MYSID,
		));

		$this->tpl = $tpl;
	} /*}}}*/

	function sub_laporan_narkotika_psikotropika_detail($base) /*{{{*/
	{
		// if ($_SESSION['userdata']->pid==1) $base->db->debug = true;
		$dp = new dateparse;
		$tpl = $base->_get_tpl('laporan_narkotika_psikotropika_detail.html');

		$is_excel = $this->get_var('is_excel');
		if ($is_excel=='yes') {
		  header('content-type: application/vnd.ms-excel');
		  header('Content-Disposition: attachment; filename=laporan_narkotika_psikotropika_detail.xls');

		  // CSS. dadan 2006-08-31
		  $filename   = $base->kcfg['basedir']."/images/style.css";
		  $fd         = fopen ($filename, "r");
		  $css        = fread ($fd, filesize ($filename));
		  fclose ($fd);
		  $tpl->assign('STYLE.CSS', $css);

		  $tpl->defineDynamicBlock('XLSHIDE');
		  $tpl->assign('XLSHIDE', '');
		}

		$tpl->defineDynamicBlock('row');
		$type = $this->get_var('type');
		$tgl1 = $this->get_var('tgl1', date('d-m-Y'));
		$tgl2 = $this->get_var('tgl2', date('d-m-Y'));
		$key = $this->get_var('key');
		$kode_gk = $this->get_var('kode_gk');
		
		$tgl1X = $dp->iddate2isodate($tgl1);
		$tgl2X = $dp->iddate2isodate($tgl2);

		$addTYPE = '';
		if ($type==1) {
		  $title = $base->getLang('REKAPITULASI LAPORAN NARKOTIKA');
		  $addTYPE .= "AND (cc.kode_benbrg IN (SELECT kode_bentuk FROM mst_bentuk WHERE lower(bentuk) like lower('%NARKOTIKA%')) OR cc.kode_benbrg = 'M009')";
		} elseif ($type==2) {
		  $title = $base->getLang('REKAPITULASI LAPORAN PSIKOTROPIKA');
		  $addTYPE .= "AND cc.kode_benbrg IN (SELECT kode_bentuk FROM mst_bentuk WHERE lower(bentuk) like lower('%PSIKOTROPIKA%'))";
		}

		$addSQL = "";
		$addSQL2 = "";
		if ($kode_gk!=0) {
		  $addSQL .= " AND aa.kode_gk=".$kode_gk;
		  $addSQL2 .= " AND x.kode_gk=".$kode_gk;
		}

		$sql = "SELECT aa.kode_brg, cc.nama_brg, cc.kode_satuan, ff.golongan, gg.bentuk AS material,

				  -- hitung stok sekarang 
				  SUM(CASE WHEN DATE(aa.reff_date) <= DATE('$tgl2') THEN 0 ELSE (aa.vol*bb.isikecil) END) AS volume_sisa, 

				  --hitung stok sebelum periode
				  (SELECT SUM(CASE WHEN DATE(x.trans_date) < DATE('$tgl1') THEN (x.vol*y.isikecil) ELSE 0 END) AS awal
				  FROM gl_transdetail x
				  INNER JOIN mst_barang br ON(x.kode_brg=br.kode_brg AND br.is_aktif=true)
				  INNER JOIN barang_satuan y ON (x.kode_brg=y.kode_brg and x.kode_satuan=y.kode_satuan)
				  WHERE x.gttid<>6 AND x.gttid IS NOT NULL AND x.kode_brg IS NOT NULL AND x.kode_gk IS NOT NULL AND x.vol IS NOT NULL AND x.reff_date IS NOT NULL AND x.kode_satuan IS NOT NULL   
					AND (SUBSTRING(x.log_data,1,7)<>'HD_ADM:' OR x.log_data ISNULL) AND x.kode_brg=aa.kode_brg $addSQL2
				  GROUP BY x.kode_brg) AS awal,

				  --hitung stok masuk dari grn
				  (SELECT SUM(CASE WHEN DATE(x.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') THEN (x.vol*y.isikecil) ELSE 0 END) AS in_from_pbf
				  FROM gl_transdetail x
				  INNER JOIN mst_barang br ON(x.kode_brg=br.kode_brg AND br.is_aktif=true)
				  INNER JOIN barang_satuan y ON (x.kode_brg=y.kode_brg and x.kode_satuan=y.kode_satuan) 
				  LEFT JOIN  mst_supplier sp ON (sp.coid=x.coid)
				  WHERE x.gttid=5 AND x.gttid IS NOT NULL AND x.kode_brg IS NOT NULL AND x.kode_gk IS NOT NULL 
						AND x.vol IS NOT NULL AND x.reff_date IS NOT NULL AND x.kode_satuan IS NOT NULL   
						  AND COALESCE(sp.apotek_luar,'f') <> 't' 
						AND (SUBSTRING(x.log_data,1,7)<>'HD_ADM:' OR x.log_data ISNULL) AND x.kode_brg=aa.kode_brg $addSQL2
				  GROUP BY x.kode_brg) AS in_from_pbf,

				  --hitung stok dari penerimaan apotek luar atau rs luar
				  (SELECT SUM(CASE WHEN DATE(x.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') 
					  THEN (x.vol*y.isikecil) ELSE 0 END) AS in_from_sarana
					FROM gl_transdetail x
					INNER JOIN mst_barang br ON(x.kode_brg=br.kode_brg AND br.is_aktif=true)
					INNER JOIN barang_satuan y ON (x.kode_brg=y.kode_brg and x.kode_satuan=y.kode_satuan)
					INNER JOIN mst_supplier z ON (x.coid=z.coid)
					WHERE x.gttid=5 AND x.gttid IS NOT NULL AND x.kode_brg IS NOT NULL AND x.kode_gk IS NOT NULL
						  AND z.apotek_luar = 't' 
						  AND x.vol IS NOT NULL AND x.reff_date IS NOT NULL AND x.kode_satuan IS NOT NULL   
					  AND (SUBSTRING(x.log_data,1,7)<>'HD_ADM:' OR x.log_data ISNULL) AND x.kode_brg=aa.kode_brg 
					  
				  GROUP BY x.kode_brg) AS in_from_sarana,

			  --hitung stok adjusment
				  (SELECT SUM(CASE WHEN DATE(x.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') THEN (x.vol*y.isikecil) ELSE 0 END) AS adjusment
				  FROM gl_transdetail x
				  INNER JOIN mst_barang br ON(x.kode_brg=br.kode_brg AND br.is_aktif=true)
				  INNER JOIN barang_satuan y ON (x.kode_brg=y.kode_brg and x.kode_satuan=y.kode_satuan)
				  WHERE x.gttid=20 AND x.gttid IS NOT NULL AND x.kode_brg IS NOT NULL AND x.kode_gk IS NOT NULL AND x.vol IS NOT NULL AND x.reff_date IS NOT NULL AND x.kode_satuan IS NOT NULL
					AND x.kode_brg=aa.kode_brg $addSQL2
				  GROUP BY x.kode_brg) AS adjusment,

				  --hitung stok keluar dari penjualan ke pasien
				  (SELECT SUM(CASE WHEN DATE(x.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') THEN (x.vol*y.isikecil) ELSE 0 END) AS out_from_resep
				  FROM gl_transdetail x
				  INNER JOIN mst_barang br ON(x.kode_brg=br.kode_brg AND br.is_aktif=true)
				  INNER JOIN barang_satuan y ON (x.kode_brg=y.kode_brg and x.kode_satuan=y.kode_satuan)
				  WHERE x.gttid IN (10,55) AND x.credit > -1 AND x.gttid IS NOT NULL AND x.kode_brg IS NOT NULL AND x.kode_gk IS NOT NULL 
						AND x.vol IS NOT NULL AND x.reff_date IS NOT NULL AND x.kode_satuan IS NOT NULL   
						AND (SUBSTRING(x.log_data,1,7)<>'HD_ADM:' OR x.log_data ISNULL) AND x.kode_brg=aa.kode_brg $addSQL2
						AND x.kode_gk <> 1
				  GROUP BY x.kode_brg) AS out_from_resep,

				  --hitung stok keluar dari transfer
				  (SELECT SUM(CASE WHEN DATE(x.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') THEN (x.vol*y.isikecil) ELSE 0 END) AS out_from_resep
				  FROM gl_transdetail x
				  INNER JOIN mst_barang br ON(x.kode_brg=br.kode_brg AND br.is_aktif=true)
				  INNER JOIN barang_satuan y ON (x.kode_brg=y.kode_brg and x.kode_satuan=y.kode_satuan)
				  WHERE x.gttid=10 AND x.credit>0 AND x.gttid IS NOT NULL AND x.kode_brg IS NOT NULL AND x.kode_gk IS NOT NULL 
						AND x.vol IS NOT NULL AND x.reff_date IS NOT NULL AND x.kode_satuan IS NOT NULL   
						AND (SUBSTRING(x.log_data,1,7)<>'HD_ADM:' OR x.log_data ISNULL) AND x.kode_brg=aa.kode_brg $addSQL2
						AND x.kode_gk = 1
				  GROUP BY x.kode_brg) AS out_from_sarana,
				  
				  --hitung jumlah pemusnahan
				  (SELECT SUM(CASE WHEN DATE(x.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') THEN (x.vol*y.isikecil) ELSE 0 END) AS jmlmus
				  FROM gl_transdetail x
				  INNER JOIN mst_barang br ON(x.kode_brg=br.kode_brg AND br.is_aktif=true)
				  INNER JOIN barang_satuan y ON (x.kode_brg=y.kode_brg and x.kode_satuan=y.kode_satuan)
				  WHERE x.gttid=59 AND x.gttid_sub_type='1' AND x.gttid IS NOT NULL AND x.kode_brg IS NOT NULL AND x.kode_gk IS NOT NULL AND x.vol IS NOT NULL AND x.reff_date IS NOT NULL AND x.kode_satuan IS NOT NULL   
					AND (SUBSTRING(x.log_data,1,7)<>'HD_ADM:' OR x.log_data ISNULL) AND x.kode_brg=aa.kode_brg $addSQL2
				  GROUP BY x.kode_brg) AS jmlmus,

				  --no BAP
				  (SELECT MAX(x.reff_code) AS no_bap
				  FROM gl_transdetail x
				  INNER JOIN mst_barang br ON(x.kode_brg=br.kode_brg AND br.is_aktif=true)
				  INNER JOIN barang_satuan y ON (x.kode_brg=y.kode_brg and x.kode_satuan=y.kode_satuan)
				  WHERE x.gttid=59 AND x.gttid_sub_type='1' AND x.gttid IS NOT NULL AND x.kode_brg IS NOT NULL AND x.kode_gk IS NOT NULL AND x.vol IS NOT NULL AND x.reff_date IS NOT NULL AND x.kode_satuan IS NOT NULL   
					AND (SUBSTRING(x.log_data,1,7)<>'HD_ADM:' OR x.log_data ISNULL) AND x.kode_brg=aa.kode_brg AND DATE(x.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') $addSQL2) AS no_bap,

				  --tanggal BAP
				  (SELECT MAX(x.trans_date) AS tgl_bap
				  FROM gl_transdetail x
				  INNER JOIN mst_barang br ON(x.kode_brg=br.kode_brg AND br.is_aktif=true)
				  INNER JOIN barang_satuan y ON (x.kode_brg=y.kode_brg and x.kode_satuan=y.kode_satuan)
				  WHERE x.gttid=59 AND x.gttid_sub_type='1' AND x.gttid IS NOT NULL AND x.kode_brg IS NOT NULL AND x.kode_gk IS NOT NULL AND x.vol IS NOT NULL AND x.reff_date IS NOT NULL AND x.kode_satuan IS NOT NULL   
					AND (SUBSTRING(x.log_data,1,7)<>'HD_ADM:' OR x.log_data ISNULL) AND x.kode_brg=aa.kode_brg AND DATE(x.trans_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2') $addSQL2 
				  GROUP BY x.kode_brg) AS tgl_bap
				FROM gl_transdetail aa
				LEFT JOIN barang_satuan bb ON (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan)
				INNER JOIN mst_barang cc ON (aa.kode_brg=cc.kode_brg AND cc.is_logistik IS FALSE $addTYPE)
				INNER JOIN mst_golongan ff ON(ff.kode_golongan=cc.kode_golbrg)
				LEFT JOIN mst_bentuk gg ON(gg.kode_bentuk=cc.kode_benbrg)
				WHERE DATE(aa.trans_date) <= DATE('$tgl2') AND aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL AND aa.vol!=0 AND aa.reff_date IS NOT NULL 
				  AND aa.kode_satuan IS NOT NULL AND aa.gttid IS NOT NULL $addSQL
				GROUP BY aa.kode_brg, cc.nama_brg, cc.kode_satuan, ff.golongan, gg.bentuk
				ORDER BY cc.nama_brg";
		$rs = $base->dbQuery($sql);

		if ($rs->EOF)
		  $tpl->assign('row', '<tr><td colspan="13" align="center">Data Tidak Ditemukan</td></tr>');
		$no = 1;
		while (!$rs->EOF) {
		  //echo $rs->fields['out_from_sarana']."<br>";
		  $stok_awal = ($rs->fields['awal']=='') ? 0 : $rs->fields['awal'];
		  $in_from_pbf = ($rs->fields['in_from_pbf']=='') ? 0 : $rs->fields['in_from_pbf'];
		  $in_from_sarana = ($rs->fields['in_from_sarana']=='') ? 0 : $rs->fields['in_from_sarana'];
		  $adjus = ($rs->fields['adjusment']=='') ? 0 : $rs->fields['adjusment'];
		  $out_from_resep = ($rs->fields['out_from_resep']=='') ? 0 : $rs->fields['out_from_resep'];
		  $out_from_sarana = ($rs->fields['out_from_sarana']=='') ? 0 : $rs->fields['out_from_sarana'];
		  $volume_sisa = ($rs->fields['volume_sisa']=='') ? 0 : $rs->fields['volume_sisa'];
		  $jmlmus = ($rs->fields['jmlmus']=='') ? 0 : $rs->fields['jmlmus'];
		  $no_bap = ($rs->fields['no_bap']=='') ? '-' : $rs->fields['no_bap'];
		  $no_bap = ($jmlmus==0) ? '-' : $no_bap;
		  $tglbap = ($rs->fields['tgl_bap']=='') ? '-' : date('d-m-Y', strtotime($rs->fields['tgl_bap']));
		  $tglbap = ($jmlmus==0) ? '-' : $tglbap;

		  $tpl->assignDynamic('row', array(
			'VNO'			=> $no++,
			'VKODE'       => $rs->fields['kode_brg'],
			'VNAMA'       => $rs->fields['nama_brg'],
			'VSAT'        => $rs->fields['kode_satuan'],
			'VSTOKAWAL'   => round($stok_awal,4),//($stok_awal,
			'VINFROMPBF'  => $in_from_pbf,
			'VINFROMSAR'  => $in_from_sarana,
			'VADJUS'      => $adjus,
			'VOUTFROMRES' => abs($out_from_resep),
			'VOUTFROMSAR' => abs($out_from_sarana),
			'VJMLMUS'     => abs($jmlmus),
			'VNOBAP'      => $no_bap,
			'VTGLBAP'     => $tglbap,
			//'VSTOKAKHIR'  => $volume_sisa,
			'VSTOKAKHIR'  => round($volume_sisa,4),
		  ));

		  $tpl->parseConcatDynamic('row');
		  $rs->moveNext();
		}
		
		$this->info_rs($base,$tpl);

		$tpl->assign(array(
		  'TITLE'       => $title,
		  'PERIODE'     => $base->getLang('Periode'),
		  'TYPE'        => $type,
		  'VTGL1'       => $tgl1,
		  'VTGL2'       => $tgl2,
		  'VTGL1X'       => $dp->dbtstamp2string($tgl1X),
		  'VTGL2X'       => $dp->dbtstamp2string($tgl2X),
		  'PRINT'       => $base->getLang('Print'),
		  'TUTUP'       => $base->getLang('Tutup'),
		  'PRODUK'      => $base->getLang('Produk'),
		  'STOKAWAL'    => $base->getLang('Stok Awal'),
		  'JMLIN'       => $base->getLang('Jumlah Pemasukan'),
		  'ADJUS'       => $base->getLang('Adjusment'),
		  'JMLOUT'      => $base->getLang('Jumlah Pengeluaran'),
		  'MUSNAH'      => $base->getLang('Pemusnahan'),
		  'STOKAKHIR'   => $base->getLang('Stok Akhir'),
		  'KODE'        => $base->getLang('Kode'),
		  'NAMA'        => $base->getLang('Nama'),
		  'SATUAN'      => $base->getLang('Satuan'),
		  'FROMPBF'     => $base->getLang('Dari PBF'),
		  'FROMSARANA'  => $base->getLang('Dari Sarana'),
		  'FROMRESEP'   => $base->getLang('Dari Resep'),
		  'JML'         => $base->getLang('Jumlah'),
		  'NOBAP'       => $base->getLang('No BAP'),
		  'TGLBAP'      => $base->getLang('Tanggal BAP'),
		  'STOKAKHIR'   => $base->getLang('Stok Akhir'),
		  'APOTEKER'   => $base->dbGetOne("SELECT data FROM configs WHERE confname='apoteker' "),
		  'SIPA'   => $base->dbGetOne("SELECT data FROM configs WHERE confname='apotek_sp' "),
		  'SID'         => MYSID,
		));

		$this->tpl = $tpl;
	} /*}}}*/
	
	function sub_laporan_morphine($base)  /*{{{*/
	{
		$dp = new dateparse;
		$is_print = $this->get_var('is_print');
		$is_excel = $this->get_var('is_excel');
		$btn_submit = $this->get_var('btn_submit');
		
		if ($is_print == 't' ) {
			$tpl = $base->_get_tpl("report_morphine_print.html");
			$tpl->defineDynamicBlock(array('print'));
			if ($is_excel == 't' ) {
				$tpl->assign("print",'');
				header('content-type: application/vnd.ms-excel');
				header('Content-Disposition: attachment; filename=laporan_morphine.xls');
			}
		} else {
			$tpl = $base->_get_tpl("report_morphine.html");		
		}
		$tpl->defineDynamicBlock(array('row'));
		
		$m = $this->get_var('m',date('m'));
		$y = $this->get_var('y',date('Y'));
		
		$cb_periode = "<select name=\"m\" id=\"m\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m)."</select>&nbsp;&nbsp;\r\n";
        $cb_periode .= "<select name=\"y\" id=\"y\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y,2016,$y)."</select>\r\n";
		
		$lastday = date('t',mktime (0,0,0,$m,1,$y));
        $tgl1 = date('Y-m-d',mktime (0,0,0,$m,1,$y));
        $tgl2 = date('Y-m-d',mktime (0,0,0,$m,$lastday,$y));
		
		if ($btn_submit !='' OR $is_print=='t') {
		
		  $sql = "SELECT c.nama_brg, a.kode_satuan, DATE(b.tanggal) as tanggal_trx, b.nama_pasien,
						(CASE WHEN d.pid=0 THEN d.alamat_bebas ELSE e.addr_str1 END) alamat,
						f.name_real as nama_dr, f.addr_str1 as alamat_dr, f.kelurahan as kel_dr,
						f.kecamatan as kec_dr, f.kabupaten as kab_dr, a.banyak
					FROM transaksi_d a
						INNER JOIN transaksi b ON (a.kode_trans=b.kode_trans)
						INNER JOIN mst_barang c ON (a.kode_brg=c.kode_brg AND c.kode_benbrg IN ('M009'))
						LEFT JOIN regpatient d ON (b.noreg=d.regpid)
						LEFT JOIN person e ON (d.pid=e.pid)
						LEFT JOIN person f ON (d.doctor_id=f.pid)
					WHERE DATE(b.tanggal) BETWEEN DATE('$tgl1') AND DATE('$tgl2')";
					
		  if ($is_print !='t') {
			$max_row = 30;
			$max_page = 20;
			$p = new TeraNavbar($base);   
			$rs = $p->Execute($sql,$max_row,$max_page);
			
			$l = "";
			$links = $p->getlinks("all", "on");
			$tot_page = 0;
			for ($y = 0; $y < count($links); $y++)
			{
			  $l .= $links[$y] . "&nbsp;&nbsp;";
			  $tot_page++;
			}
			
			$tpl->assign('PREVNEXT',$l);
		  } else {
			$rs = $base->dbQuery($sql);
		  }
		
		  if($rs->EOF) {
			$tpl->assign('row',"<tr><td colspan='9' align='center'>Tidak Ada Data.</td></tr>");
		  } else {
			$no = 1;
			while(!$rs->EOF) {
				
				$alamat = $rs->fields['alamat'];
				$alamat .= ($rs->fields['kel_dr'] !='') ? 'ds./kel. ' . $rs->fields['kel_dr'] : '';
				$alamat .= ($rs->fields['kec_dr'] !='') ? 'kec. ' . $rs->fields['kec_dr'] : '';
				$alamat .= ($rs->fields['kab_dr'] !='') ? 'ds./kel. ' . $rs->fields['kab_dr'] : '';
				
				$tpl->assignDynamic('row',array(
					'VNO' => $no++,
					'VNAMA_BRG' => $rs->fields['nama_brg'],
					'VSATUAN' => $rs->fields['kode_satuan'],
					'VTANGGAL_TRX' => dateparse::iddate2isodate($rs->fields['tanggal_trx']),
					'VNAMA_PASIEN' => $rs->fields['nama_pasien'],
					'VALAMAT_PASIEN' => $rs->fields['alamat'],
					'VNAMA_DOKTER' => $rs->fields['nama_dr'],
					'VALAMAT_DOKTER' => $rs->fields['alamat_dr'],
					'VBANYAK' => ($is_excel != 't') ? number_format($rs->fields['banyak'],2,',','.') : $rs->fields['banyak'],
				));
				$tpl->parseConcatDynamic('row');
				
				$rs->moveNext();
			}
		  }
		} else {
			$tpl->assign('row',"<tr><td colspan='9' align='center'>Silakan klik tombol tampil untuk menampilkan data.</td></tr>");
			$tpl->assign('PREVNEXT','');
		}
					
		$this->info_rs($base,$tpl);
		
		$tpl->assign(array(
			'BULAN'	=> $dp->monthnamelong[$m],
			'TAHUN'	=> $y,
			'CB_PERIODE'	=> $cb_periode,
			'TITLE'		=> 'REKAPITULASI LAPORAN MORPHINE/PETHIDINE',
			'URL_PRINT'	=> str_replace("farmasi_report_stat","farmasi_report_stat_nh", $_SERVER["QUERY_STRING"])."&is_print=t",
			'URL_XLS'	=> str_replace("&is_excel=t", "", $_SERVER["QUERY_STRING"])."&is_excel=t",
			'SID'			=> MYSID,
		));
		
		$this->tpl =$tpl;
	} /*}}}*/

   function sub_tebusan_resep_elektronik($base) /*{{{*/
  {
    $xls = $this->get_var('xls');
    $is_csv = ($this->get_var('csv') == 't');

    if ($is_csv) {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=tebusan_resep_elektronik.csv');
      $tpl  = $base->_get_tpl('apotek.report.tebusan_resep_elektronik_csv1.html');
      $tpl2 = $base->_get_tpl('apotek.report.tebusan_resep_elektronik_csv2.html');
    } else {
      $tpl = $base->_get_tpl('apotek.report.tebusan_resep_elektronik.html');

      if ($xls == 't')
      {
        $tpl->defineDynamicBlock('xlshide');
        $tpl->Assign('xlshide', '');

        header('content-type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename=tebusan_resep_elektronik.xls');

        $css = '';
        $css_files = array(
          $base->kcfg['basedir'] . "/images/style.css",
          $base->kcfg['basedir'] . "assets/styles/reset.css",
          $base->kcfg['basedir'] . "assets/styles/frame.css",
        );
        foreach ($css_files as $css_file) {
          if (is_readable($css_file)) {
            $css .= file_get_contents($css_file);
          }
        }

        $newtpl = $base->_get_tpl('one_var.html');
        $newtpl->assign('ONE', '<html><head><style>' . $css . '</style></head><body>');
        $newtpl->parseConcat();
      }

      $tpl1 =& $tpl->defineDynamicBlock('list');
      $tpl2var =& $tpl1->defineDynamicBlock('list_detail'); // nama beda dg $tpl2 csv, hindari collision
    }

    $tgl1  = $this->get_var('tgl1', date('d-m-Y'));
    $tgl2  = $this->get_var('tgl2', date('d-m-Y'));
    $fnorm = @intval(preg_replace('/\D/', '', $this->get_var('fnorm')));
    $fnama = $this->get_var('fnama');
    $fnoreg = @intval(preg_replace('/\D/', '', $this->get_var('fnoreg')));
    $doctor_id = @intval($this->get_var('doctor_id'));
    $ftid = @intval($this->get_var('ftid'));
    $kode_gk = @intval($this->get_var('kode_gk'));
    $status_ditebus = $this->get_var('status_ditebus');

    $addsql = "";
    if ($fnama)     $addsql .= " AND UPPER(zb.name_real) LIKE UPPER(" . $base->db->qstr('%' . $fnama . '%') . ")";
    if ($doctor_id) $addsql .= " AND a.kode_dr={$doctor_id}";
    if ($fnorm)     $addsql .= " AND zb.pid = {$fnorm}";
    if ($fnoreg)    $addsql .= " AND za.no_reg = '{$fnoreg}'";
    if ($ftid) {
      $addsql .= ($ftid == -1) ? " AND za.ifirm_id IS NULL " : " AND h.ftid = {$ftid} ";
    }
    if ($kode_gk)   $addsql .= " AND c.kode_gk = {$kode_gk}";

    $addstatus = "";
    switch ($status_ditebus) {
      case 'ditebus': $addstatus = " AND xx.status is null "; break;
      case 'dihapus': $addstatus = " AND xx.status = 'Dihapus' "; break;
      case 'diganti': $addstatus = " AND xx.status = 'Diganti' "; break;
      case 'manual':  $addstatus = " AND xx.status = 'Diluar Resep Dokter' "; break;
    }

    $sql = "SELECT y.regpid, y.no_reg, x.no_resep, x.tgl_eresep, x.tanggal::timestamp(0), COALESCE(ab.type_name, 'Pribadi') AS type_name,
                                x.otoritas_d, format_rm(y.pid) AS norm, z.name_real AS nama_pasien, zz.name_real AS nama_dokter, y.is_inpatient,
                                y.ifirm_id, COALESCE(aa.fgid, 1) AS fgid, y.current_bed_nr, json_agg(row_to_json(x)) AS detail_resep
                        FROM (
                                SELECT xx.* FROM (
                                -- SQL2 --
                                WITH aa AS (
                                        -- SQL1 --
                                        SELECT 1 AS sumber, a.kode_trans AS kode_trans_daily, c.no_resep, c.kode_trans,
                                                b.kode_brg AS kode_brg_eresep, b.nama_barang AS nama_barang_eresep, b.kode_satuan AS kode_satuan_eresep,
                                                b.banyak AS qty_eresep, b.harga_satuan AS harga_eresep,
                                                d.kode_brg AS kode_brg_tebus, d.nama_barang AS nama_barang_tebus, d.kode_satuan AS kode_satuan_tebus,
                                                d.banyak AS qty_tebus, d.harga_satuan AS harga_tebus,
                                                (b.banyak - d.banyak) AS selisih, a.tanggal::date AS tgl_eresep,
                                                b.notes, a.noreg, a.tanggal, c.kode_gk, e.otoritas_d,
                                                (CASE
                                                        WHEN COALESCE(b.kode_brg_ganti, '') <> '' AND COALESCE(b.notes, '') <> '' THEN 'Diganti'
                                                        WHEN d.banyak IS NULL AND COALESCE(b.kode_brg_ganti, '') = '' AND COALESCE(b.notes, '') <> '' THEN 'Dihapus'
                                                END) AS status
                                        FROM transaksi_daily a
                                        INNER JOIN transaksi_daily_d b ON a.kode_trans = b.kode_trans
                                        LEFT JOIN transaksi c ON a.kode_trans = c.kode_trans_daily
                                        LEFT JOIN transaksi_d d ON c.kode_trans = d.kode_trans
                                                AND COALESCE(NULLIF(b.kode_brg_ganti, ''), b.kode_brg) = d.kode_brg
                                        LEFT JOIN mst_otoritas_d e ON c.kode_gk = e.kode_otoritas_d
                                        INNER JOIN regpatient za ON a.noreg = za.regpid
                                        INNER JOIN person zb ON za.pid = zb.pid
                                        INNER JOIN person zc ON a.kode_dr = zc.pid
                                        LEFT JOIN insurance_firm zd ON za.ifirm_id = zd.ifirm_id
                                        LEFT JOIN firm_type h ON (zd.ftid = h.ftid)
                                        WHERE 1=1
                                                AND a.tanggal::date BETWEEN '{$tgl1}'::date AND '{$tgl2}'::date
                                                {$addsql}
                                        -- SQL1 --
                                )
                                SELECT aa.* FROM aa
                                UNION ALL
                                SELECT 2 AS sumber, ad.kode_trans AS kode_trans_daily, ab.no_resep, ab.kode_trans,
                                        NULL AS kode_brg_eresep, NULL AS nama_barang_eresep, NULL AS kode_satuan_eresep,
                                        NULL AS qty_eresep, NULL AS harga_eresep,
                                        ac.kode_brg AS kode_brg_tebus, ac.nama_barang AS nama_barang_tebus, ac.kode_satuan AS kode_satuan_tebus,
                                        ac.banyak AS qty_tebus, ac.harga_satuan AS harga_tebus,
                                        (0 - ac.banyak) AS selisih, ad.tanggal::date AS tgl_eresep,
                                        NULL AS notes, ab.noreg, ad.tanggal, ab.kode_gk, ae.otoritas_d,
                                        'Diluar Resep Dokter' AS status
                                FROM transaksi ab
                                INNER JOIN transaksi_d ac ON ab.kode_trans = ac.kode_trans
                                        AND NOT EXISTS (SELECT 1 FROM aa WHERE aa.kode_brg_eresep = ac.kode_brg OR aa.kode_brg_tebus = ac.kode_brg)
                                INNER JOIN transaksi_daily ad ON ab.kode_trans_daily = ad.kode_trans
                                INNER JOIN mst_otoritas_d ae ON ab.kode_gk = ae.kode_otoritas_d
                                WHERE ab.kode_trans = ANY(SELECT aa.kode_trans FROM aa)
                                -- SQL2 --
                                ) xx WHERE 1=1 $addstatus
                        ) x
                        INNER JOIN regpatient y ON x.noreg = y.regpid
                        INNER JOIN person z ON y.pid = z.pid
                        INNER JOIN person zz ON y.doctor_id = zz.pid
                        LEFT JOIN insurance_firm aa ON y.ifirm_id = aa.ifirm_id
                        LEFT JOIN firm_type ab ON aa.ftid = ab.ftid
                        GROUP BY y.regpid, y.no_reg, x.no_resep, x.tgl_eresep, x.tanggal, ab.type_name, x.otoritas_d,
                                y.pid, z.name_real, zz.name_real, y.is_inpatient, y.ifirm_id, aa.fgid, y.current_bed_nr
                        ORDER BY x.tanggal DESC";

    $arr = array();
    if (!empty($this->P))      $arr = $this->P;
    else if (!empty($this->Q)) $arr = $this->Q;

    $add_link = "";
    foreach ($arr as $k => $v) {
      if ($k != 'row' && $k != 'mod') $add_link .= "&" . $k . "=" . $v;
    }
    $link = $add_link;

    global $QUERY_STRING;
    $QUERY_STRING = $link;

    $p = new TeraNavbar($base, 'row');
    $p->show_page_num = false;

    if ($xls == 't' || $is_csv) {
      $rs = $base->dbquery($sql);
    } else {
      $rs = $p->Execute($sql, ($base->kcfg['maxnum']), ($base->kcfg['maxnum']));
    }

    if (!$is_csv) {
      $l = "";
      $links = $p->getlinks("all", "on");
      if (count($links) > 0) {
        for ($y = 0; $y < count($links); $y++) {
          $l .= $links[$y] . "&nbsp;&nbsp;";
        }
        $tpl->assign('PREVNEXT', $l);
      } else {
        $tpl->assign('PREVNEXT', '');
      }
    }

    if ($is_csv) {
      // Header CSV: judul + periode + baris kolom. Sesuai pola report_pendapatan_gross.
      $tpl->assign(array(
        'TITLE'   => 'Laporan Status Tebus/ Tidak Tebus Resep',
        'PERIODE' => "Periode Tgl. Resep (Elektronik): {$tgl1} s/d {$tgl2}",
      ));
      echo $tpl->parsedPage();
      echo "\r\n";
    }

    $no = ($base->kcfg['maxnum'] * $this->get_var('row', 0)) + 1;
    if ($rs->EOF && !$is_csv) $tpl->assign('list', '<tr><td colspan="11">Tidak ada data</td></tr>');

    while (!$rs->EOF) {

      $header_fields = array(
        'no'    => $no++,
        'norm'  => $rs->fields['norm'],
        'no_reg' => $rs->fields['no_reg'],
        'no_resep' => $rs->fields['no_resep'],
        'tanggal_elektronik' => $rs->fields['tgl_eresep'],
        'tanggal' => $rs->fields['tanggal'],
        'cara_bayar' => $rs->fields['type_name'],
        'depo_farmasi' => $rs->fields['otoritas_d'],
        'name_real' => $rs->fields['nama_pasien'],
        'docname' => $rs->fields['nama_dokter'],
      );

      if (!$is_csv) {
        $tpl->assignDynamic('list', $header_fields);
      }

      $rd = json_decode($rs->fields['detail_resep'], true);

      if (count($rd) < 1) {
        if ($is_csv) {
          $this->_echo_csv_row($tpl2, $header_fields, array(
            'nama_brg' => $base->getLang('Tidak ditebus'),
            'jml_obat_elektronik' => '', 'ditebus' => '', 'selisih' => '',
            'status' => '', 'obat_diganti' => '', 'notes' => '', 'vharga' => '', 'vselisih' => '',
          ));
        } else {
          $tpl1->assignDynamic('list_detail', array(
            'nama_brg' => $base->getLang('Tidak ditebus'),
            'jml_obat_elektronik' => '',
            'ditebus' => '',
            'selisih' => '',
            'statuscolor' => 'bg-color-orangeDark',
          ));
        }
      }

      $row_ctx_ready    = false;
      $periode_date     = null;
      $hcid             = null;
      $fgid             = null;
      $harga_prsh_cache = array();

      foreach ($rd as $item) {
        $harga_ganti = 0;
        $harga_prsh = 0;
        $selisih = 0;
        $vharga = 0;
        $vselisih = 0;

        $status = $item['status'];

        if ($status == 'Diganti' || $status == 'Dihapus') {

          if (!$row_ctx_ready) {
            $periode_date = $this->_get_tanggal_periode_tarif($base, $rs->fields['regpid'], 'now()');

            if ($rs->fields['is_inpatient'] == 't') {
              $hcid = $base->dbGetOne("SELECT hcid FROM vhotel_bed WHERE hbid=" . $rs->fields['current_bed_nr']);
              $hcid = $base->dbGetOne("SELECT get_effective_hcid(" . $hcid . ", " . $rs->fields['regpid'] . ")");
            } else {
              $hcid = 0;
            }

            $fgid = $rs->fields['fgid'];
            $row_ctx_ready = true;
          }

          $kbe = $item['kode_brg_eresep'];
          if (!array_key_exists($kbe, $harga_prsh_cache)) {
            $harga_prsh_cache[$kbe] = $base->dbGetOne("SELECT selling
                                             FROM mst_harga_perusahaan dd
                                             WHERE (rtrim(dd.kode_brg)=rtrim('" . $kbe . "') AND dd.fgid=$fgid AND dd.hcid=$hcid)
                                              AND periode_start <= '" . $periode_date . "' AND is_active = 't' AND selling > 0
                                             ORDER BY periode_start DESC
                                             LIMIT 1");
          }
          $harga_prsh = $harga_prsh_cache[$kbe];

          if ($status == 'Diganti') {
            $harga_ganti = $item['harga_tebus'] * $item['qty_tebus'];
          }
        } else {
          $harga_prsh = $item['harga_tebus'];
        }

        $selisih = ($item['qty_eresep'] - $item['qty_tebus']);
        $vharga = $item['qty_eresep'] * $harga_prsh;

        if ($status == 'Diganti') {
          $vselisih = $vharga - $harga_ganti;
        } else {
          $vselisih = $selisih * $harga_prsh;
        }

        $detail_row = array(
          'nama_brg' => $item['nama_barang_eresep'] ?: $item['nama_barang_tebus'],
          'jml_obat_elektronik' => number_format($item['qty_eresep'], 0, '', ''),
          'ditebus' => number_format($item['qty_tebus'], 0, '', ''),
          'selisih' => $selisih,
          'status' => ($status == '') ? 'Ditebus' : $status,
          'obat_diganti' => $status == 'Diganti' ? $item['nama_barang_tebus'] : '',
          'notes' => $item['notes'],
          'vharga' => $vharga,
          'vselisih' => $vselisih,
        );

        if ($is_csv) {
          $this->_echo_csv_row($tpl2, $header_fields, $detail_row);
        } else {
          $detail_row['statuscolor'] = $item['sumber'] == 2 ? 'bg-color-red' : '';
          $tpl1->assignDynamic('list_detail', $detail_row);
          $tpl1->parseConcatDynamic('list_detail');
        }
      }

      if (!$is_csv) {
        $tpl->parseConcatDynamic('list');
        $tpl2var->emptyParsedPage();
      }

      $rs->moveNext();
      flush();
    }

    if ($is_csv) exit;

    $sql = "SELECT name_real,pid FROM person WHERE is_doctor=TRUE ORDER BY name_real";
    $rs = $base->dbquery($sql);

    $sql = "SELECT 'Ditebus', 'ditebus' UNION ALL SELECT 'Tidak ditebus', 'dihapus' UNION ALL SELECT 'Obat Diganti', 'diganti' UNION ALL SELECT 'Ditambah Manual', 'manual'";
    $rsstatusditebus = $base->dbquery($sql);

    $rs_ft = $base->dbquery("SELECT 'Pribadi' AS type_name, -1 UNION ALL
			SELECT type_name, ftid FROM firm_type WHERE ftid IN (1,2,3) ORDER BY type_name");
    $cb_ft = $rs_ft->getMenu2('ftid', $ftid, true, false, 0, 'id="ftid" class="textbox"');

    $rs_gk = $base->dbquery("SELECT otoritas_d, kode_otoritas_d FROM mst_otoritas_d WHERE is_apotek = '1' ORDER BY otoritas_d");
    $cb_gk = $rs_gk->getMenu2('kode_gk', $kode_gk, true, false, 0, 'id="kode_gk" class="textbox"');

    $tpl->assign(array(
      'tgl1'  => $tgl1,
      'tgl2'  => $tgl2,
      'fnorm' => trim($this->get_var('fnorm')),
      'fnama' => $fnama,
      'fnoreg' => trim($this->get_var('fnoreg')),
      'cbdoc' => $rs->GetMenu2('doctor_id', $this->get_var('doctor_id'), true, false, 0, 'class="textbox" id="doctor_id"'),
      'cbstatusditebus' => $rsstatusditebus->GetMenu2('status_ditebus', $this->get_var('status_ditebus'), true, false, 0, 'class="textbox" id="status_ditebus"'),
      'CB_FT' => $cb_ft,
      'CB_GK' => $cb_gk,
    ));

    if ($xls == 't') {
      $tpl->assign("PREVNEXT", " ");
      $newtpl->assign("PREVNEXT", " ");
      $newtpl->assign('ONE', $tpl, 'template');
      $newtpl->parseConcat();
      $newtpl->assign('ONE', '</body></html>');
      $newtpl->parseConcat();
      $newtpl->echoParsedPage();
      exit;
    }

    $this->tpl = $tpl;
  } /*}}}*/

  // Helper: isi $tpl2 (baris csv2) lalu langsung echo, sesuai pola report_pendapatan_gross.
  private function _echo_csv_row($tpl2, $header_fields, $detail_row) /*{{{*/
  {
    $tpl2->emptyParsedPage();
    $tpl2->assign(array(
      'NO'        => $header_fields['no'],
      'NO_REG'    => $header_fields['no_reg'],
      'NO_RESEP'  => $header_fields['no_resep'],
      'TGL_ERESEP' => $header_fields['tanggal_elektronik'],
      'TGL'       => $header_fields['tanggal'],
      'CARA_BAYAR' => $header_fields['cara_bayar'],
      'DEPO_FARMASI' => $header_fields['depo_farmasi'],
      'NORM'      => $header_fields['norm'],
      'NAMAPASIEN' => str_replace(',', '', $header_fields['name_real']),
      'DOKTER'    => str_replace(',', '', $header_fields['docname']),
      'OBAT'      => str_replace(';', '', $detail_row['nama_brg']),
      'JML_ERESEP' => $detail_row['jml_obat_elektronik'],
      'DITEBUS'   => $detail_row['ditebus'],
      'SELISIH'   => $detail_row['selisih'],
      'STATUS'    => $detail_row['status'],
      'OBAT_DIGANTI' => str_replace(';', '', $detail_row['obat_diganti']),
      'NOTES'     => str_replace(';', '', $detail_row['notes']),
      'VHARGA'    => $detail_row['vharga'],
      'VSELISIH'  => $detail_row['vselisih'],
    ));
    echo $tpl2->parsedPage();
    echo "\r\n";
  } /*}}}*/ 

   function sub_detail_konsinyasi($base)/*{{{*/
  {
      // if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

      $tpl = $base->_get_tpl('detail_konsinyasi.html');
      $tpl->defineDynamicBlock('row');
      $noreg = $this->get_var('noreg');
      $no_resep = $this->get_var('no_resep');

      $sql_header = "SELECT a.no_reg,b.name_real,d.tgl_resep,a.ifirm_id,a.is_inpatient,d.no_resep FROM transaksi d
                     JOIN regpatient a ON d.noreg = a.regpid
                     JOIN person b ON a.pid = b.pid
                     JOIN transaksi_d e ON d.kode_trans = e.kode_trans
                     JOIN mst_barang f ON e.kode_brg = f.kode_brg
                     JOIN mst_kel_brg g ON f.kel_brg = g.kel_brg
                     AND a.no_reg = '".$noreg."'
                     AND d.no_resep = '$no_resep'
                     AND g.is_consignee = 't'
                     GROUP BY  a.no_reg,b.name_real,d.tgl_resep,a.ifirm_id,a.is_inpatient,d.no_resep
                     ";
      $rh         = $base->dbQuery($sql_header);

      $tipe = ($rh->fields['is_inpatient'] == 't') ? 'RI' :'RJ' ;

      $tpl->assign(array(
        'VREG' => $tipe.$noreg,
        'VBUKTI'=> $rh->fields['no_resep'],
        'VNAMAP'=> $rh->fields['name_real'],
        'VTGL'=> date('d F Y',strtotime($rh->fields['tgl_resep'])),
        'VJAMINAN'=> ($rh->fields['ifirm_id']!='') ? $base->dbGetOne("SELECT ifirm_name FROM insurance_firm WHERE ifirm_id = '".$rh->fields['ifirm_id']."'") : 'UMUM',
      ));

			$sql = "SELECT e.kode_brg, e.banyak, f.nama_brg, x.tgl_exp, x.nama_supp, i.kode_spbgb, i.nama_supp
				FROM transaksi d
				JOIN regpatient a ON d.noreg = a.regpid
				JOIN person b ON a.pid = b.pid
				JOIN transaksi_d e ON d.kode_trans = e.kode_trans
				JOIN mst_barang f ON e.kode_brg = f.kode_brg
				JOIN mst_kel_brg g ON f.kel_brg = g.kel_brg
				JOIN (
					SELECT MAX(a.coid) AS coid,max(b.reff_date) as tgl_exp,b.kode_brg,b.kode_satuan,MAX(c.nama_supp) AS nama_supp
					FROM gl_trans a
					JOIN gl_transdetail b on (a.gltid = b.gltid)
					JOIN mst_supplier c on (a.coid = c.coid)
					WHERE 1=1 AND a.gttid = 5
					GROUP BY b.kode_brg,b.kode_satuan
				) x on (x.kode_brg = e.kode_brg and x.kode_satuan = e.kode_satuan)
				LEFT JOIN LATERAL (
					SELECT ic.kode_spbgb, id.nama_supp
					FROM spb_gudang_kecil ia
					INNER JOIN spb_gudang_besar_d ib ON ib.nomorpr_d LIKE ia.kode_spbgk||'%'
					INNER JOIN spb_gudang_besar ic ON ib.po_id = ic.po_id 
						AND is_reject IS NOT TRUE
						AND ic.is_approve >= (CASE WHEN ic.totalall >= 70000000 THEN 3 WHEN ic.totalall > 40000000 THEN 2 ELSE 1 END)
					INNER JOIN mst_supplier id ON ic.kode_supp = id.kode_supp
					WHERE ia.kode_trans = d.kode_trans
				) i ON TRUE
				WHERE 1=1
					AND a.no_reg = '".$noreg."'
					AND d.no_resep = '$no_resep'
					AND g.is_consignee = 't'";
      $rs   = $base->dbQuery($sql);

      $supp = '-';
      if($rs->EOF)
      {
        $tpl->assign('row','<tr><td colspan="7">Tidak ada data</td></tr>');
      }
      else
      {
        $no = 1;
        $supp = $rs->fields['nama_supp'];
        while(!$rs->EOF)
        {
          $tpl->assignDynamic('row',array(
            'VNO' => $no,
            'VKD' => $rs->fields['kode_brg'],
            'VQTY' => floatVal($rs->fields['banyak']),
            'VNAMA' => $rs->fields['nama_brg'],
            // 'VLOT'=>'',
            'VLOT' => $rs->fields['kode_spbgb'],
            'VNAMA_SUPP' => $rs->fields['nama_supp'],
            'VEXP' =>date('d M Y',strtotime($rs->fields['tgl_exp'])),

            ));
          $tpl->parseConcatDynamic('row');
          $no++;
          $rs->movenext();
        }
      }

      $tpl->assign('SUPP',$supp);

      $this->tpl = $tpl;
  }/*}}}*/



}
?>
