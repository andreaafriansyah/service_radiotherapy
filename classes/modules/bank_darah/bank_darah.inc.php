<?php
/**
 * @author Faizal Akbar Alfaridzi <faizal.akbar@terakorp.com> 
 * @last Jumat, 8 juli 2022
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class bank_darah extends modules
{
    var $tpl = "";
    var $modname = "bank_darah";
    var $pesan = "";
    
    //parameter 'base' is a caller class that extends base class
    function bank_darah(&$base,$submenu="")/*{{{*/
    {
        if (!defined("BASE_LOADED")) die("bank_darah: base class not loaded");
    
        //run parent's constructor
        $this->modules();
    
        if (method_exists($this,"sub_$submenu"))
        {
          $func = "sub_$submenu";
          $this->$func($base);
        }
        else htmldie("bank_darah: no submenu '$submenu' function");
        return $this;
    }/*}}}*/

  function sub_view_flow($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("module_flow.html");
    $tpl->assign('IMG','Bank Darah');
    $this->info_rs($base,$tpl);
    $this->tpl =& $tpl;
  }/*}}}*/

  function sub_menu_bank_darah($base)/*{{{*/
  {
        $tpl = $base->_get_tpl("top_menu.html");
        $tpl->defineDynamicBlock('lst');
        
        $menus = array(
            $base->getLang('List Order')   => array('pesanan.png','?mod=bank_darah&cmd=list_order_darah&' .MYSID),
            $base->getlang('Transaksi')=> array('laporan.png',
                                            array( 
                                            $base->getLang('Penerimaan')=> '?mod=bank_darah&cmd=list_penerimaan&' .MYSID,
                                            $base->getLang('Retur UTD RS')=> '?mod=bank_darah&cmd=list_retur_supplier&' .MYSID,
                                            $base->getLang('Retur Darah')=> '?mod=bank_darah&cmd=list_retur_darah&' .MYSID,
					    )),
	    $base->getlang('Laporan')=> array('laporan.png',
                                            array(
						    $base->getLang('Laporan Pemakaian Kantong Darah Pasien')=> '?mod=bank_darah&cmd=lap_pemakaian_darah&' .MYSID,
						   $base->getLang('Laporan Stok Kantong Darah')=> '?mod=bank_darah&cmd=lap_stok&' .MYSID,
                                            // $base->getLang('Laporan Summary Bank Darah')=> '#' .MYSID,                                            
                                        )),
            $base->getlang('Settings')=> array('laporan.png',
                                            array( 
                                            $base->getLang('Master Barang')=> '?mod=bank_darah&cmd=list_barang_darah&' .MYSID,
                                            $base->getLang('Master Jenis Darah')=> '?mod=bank_darah&cmd=list_jenis_darah&' .MYSID,
					    $base->getLang('Master UTD RS')=> '?mod=bank_darah&cmd=list_supplier_darah&' .MYSID,
					    $base->getLang('Master Reaksi Alergi')=> '?mod=bank_darah&cmd=list_alergi_darah&' .MYSID,
                                        )),
            );
        
        $mod = $this->get_var('mod');
        $this->set_topmenu($menus,$tpl);  
        
    $this->tpl =& $tpl;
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

  function sub_list_order_darah($base)/*{{{*/
    {
        // $base->db->debug = true;
        $tpl = $base->_get_tpl('bank_darah/list_order_darah.html');

        $tpl ->defineDynamicBlock('row');

        $dp = new dateparse;

        $start = $this->get_var('startdate', date('d-m-Y'));
        $end = $this->get_var('enddate', date('d-m-Y', strtotime('+ 7 days')));
        
        $tgl = explode('-',$start);
        $tgl2 = explode('-',$end);
        
        $startdate = $tgl[2].'-'.$tgl[1].'-'.$tgl[0];
        $enddate = $tgl2[2].'-'.$tgl2[1].'-'.$tgl2[0];

        $pid = trim($this->get_var('pid'));//untuk menghilangkan spasi
        if($this->get_var('pid') != '')
        {
            $no_id = substr($pid,0,-9);
            if($no_id == '9000')
            {
                $rm_pas = substr($this->get_var('pid'),-9);
            }
            else
            {
                $rm_pas = $this->get_var('pid');
            }
        }
        //$regpid = $this->get_reg_id($base,$regpid);
        $pid = preg_replace("/\D/","",$rm_pas);
        //end icep
        $nama=$this->get_var('nama');
        $is_inp = $this->get_var('is_inp');
        $status = $this->get_var('status');
	$tipe_order = $this->get_var('tipe_order');
        $sqltp = "SELECT 'Rawat Inap' AS name, 't' AS id UNION
                SELECT 'Rawat Jalan'  AS name, 'f' AS id UNION
                SELECT 'IGD'  AS name, 'z' AS id
                ORDER BY id";
        $rstp = $base->dbQuery($sqltp);
        $cbtypereg = $rstp->getMenu2('is_inp', $is_inp, true, false, 0, 'class="textbox" id="is_inp"');

        $sql_status = "SELECT 'Belum Diberikan' AS name, 'f' AS id UNION
                SELECT 'Sudah Diberikan'  AS name, 't' AS id
                ORDER BY id";
        $rs_status = $base->dbQuery($sql_status);
        $cb_status = $rs_status->getMenu2('status', $status, true, false, 0, 'class="textbox" id="status"');

	$sql_tipe = "SELECT 'Elektif' AS name, '1' AS id UNION
                SELECT 'CITO'  AS name, '2' AS id UNION
                SELECT 'Persiapan Operasi'  AS name, '3' AS id
                ORDER BY id";
        $rs_tipe = $base->dbQuery($sql_tipe);
        $cb_tipe = $rs_tipe->getMenu2('tipe_order', $tipe_order, true, false, 0, 'class="textbox" id="tipe_order"');

        $tpl->assign(array(
            'VSTART'              => $start,
            'VEND'                => $end,
            'pid'               => $this->get_var('pid'),
            'nama'              => $nama,
            'CBTYPE_REG'        => $cbtypereg,
            'CB_STATUS'        => $cb_status,
	    'CB_TIPE'		=> $cb_tipe,
        ));

        $addsql = "";
        if ($pid != "") $addsql .= " AND r.pid = ".$pid;

        if ($nama != "") $addsql .= " AND LOWER(CASE WHEN r.pid = 0 THEN r.nama_bebas ELSE e.name_real END) ILIKE LOWER('%$nama%')";


        if ($is_inp == "t") $addsql .= " AND r.is_inpatient = 't'";
        elseif ($is_inp == "f") $addsql .= " AND r.is_inpatient = 'f' AND r.current_dept_nr <> 18";
        elseif ($is_inp == "z") $addsql .= " AND r.is_inpatient = 'f' AND r.current_dept_nr = 18";

        if ($status == "f"){
            $addsql .= " AND (SELECT count(z.bdid) from bank_darah_pemberian z where z.bdid=a.bdid AND is_retur is not true) < 1 ";
        }else if ($status == "t"){
            $addsql .= " AND (SELECT count(z.bdid) from bank_darah_pemberian z where z.bdid=a.bdid AND is_retur is not true) > 0 ";
        }else{
            $addsql .= "";
        }

	if($tipe_order != ''){
		$addsql .= " AND a.tipe_order = ".$tipe_order;
	}

        $sql = "SELECT a.*,
                    (SELECT nama FROM list_dokter_perawat WHERE pid = a.doctor_id) AS name_doctor 
                    , r.pid, r.no_reg as regnum, r.regpid,b.nama_jenis,e.name_real as nama,DATE(e.date_birth) as tgl_lahir,a.penerimaan_darah
                    ,r.is_inpatient, c.name_formal as department,d.class_name||' / '||d.room_prefix||' / '||d.bed_prefix  as ruangan
                    , (SELECT count(z.bdid) from bank_darah_pemberian z where z.bdid=a.bdid AND z.is_retur is true) as tot_retur
		    ,get_name(a.user_terima) as user_terima,get_name(a.user_crossmatch) as user_crossmatch,get_name(a.user_ambil) as user_ambil
		    , (SELECT get_name(z.create_id) from bank_darah_pemberian z where z.bdid=a.bdid AND z.is_retur is not true LIMIT 1) as user_transaksi
		    , (SELECT z.create_time from bank_darah_pemberian z where z.bdid=a.bdid AND z.is_retur is not true LIMIT 1) as waktu_transaksi
		    , f.reaksi_alergi,a.is_verif,r.ifirm_id
               FROM bank_darah_order a
              INNER JOIN regpatient r ON r.regpid=a.regpid
              INNER JOIN mst_jenis_darah b ON b.kode_jenis=a.jenis_darah
              LEFT JOIN department c ON r.current_dept_nr=c.did
              LEFT JOIN vhotel_allbed d ON r.current_bed_nr=d.hbid
	      LEFT JOIN person e ON r.pid = e.pid
	      LEFT JOIN mst_alergi_darah f ON f.madid=a.madid
               WHERE date(a.tgl_diperlukan) between date('".$startdate."') AND date('".$enddate."') $addsql
               ORDER BY a.tgl_order";
        // $rs = $base->dbQuery($sql);

        // $no = 1;

        if(!empty($this->P))    $arr=$this->P;
        else if(!empty($this->Q))   $arr=$this->Q;
        foreach($arr as $k => $v){
                if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v."&cmd=list_order_darah&";
        }
        $link .= $add_link;
        global $QUERY_STRING;
        $QUERY_STRING = $link;
        if ($this->get_var('xls') == 'yes')
        {
            $rs  = $base->dbQuery($sql);
            #echo 'xls==>'.$sql;
            }
        else
        {
            #echo 'bukan xls==>'.$sql;
            $p = new TeraNavbar($base,'row');
            $p->show_page_num = false;
            $maxnum = 50;
            $rs = $p->Execute($sql,$maxnum,$maxnum);
            $l = "";
            $links = $p->getlinks("all", "on");
            for ($y = 0; $y < count($links); $y++)
            {
                $l .= $links[$y] . "&nbsp;&nbsp;";
            }
            $tpl->assign('PREVNEXT',$l);
        }


        if($rs->EOF)
        {
            $tpl->assign('row','<tr><td align="left" colspan="8">Tidak ada data</td></tr>');
        }

        $no=1*$arr['row']*50;

        while(!$rs->EOF){
            $cek_pemberian = $base->dbGetone("SELECT count(bdid) from bank_darah_pemberian where bdid='".$rs->fields('bdid')."' AND is_retur is not true");
            $no++;

            // echo $rs->fields['tot_retur'];

            if($rs->fields['is_terima']=='t'){
              $user_terima = $rs->fields['user_terima'].'<br>['.date('d F Y H:i:s',strtotime($rs->fields['tgl_terima'])).']';
            }else{
              $user_terima = '';
	    }

	    if($rs->fields['is_crossmatch']=='t'){
              $user_cross = $rs->fields['user_crossmatch'].'<br>['.date('d F Y H:i:s',strtotime($rs->fields['tgl_crossmatch'])).']';
            }else{
              $user_cross = '';
            }

            if($rs->fields['is_ambil']=='t'){
              $user_ambil = $rs->fields['user_ambil'].'<br>['.date('d F Y H:i:s',strtotime($rs->fields['tgl_ambil'])).']';
            }else{
              $user_ambil = '';
	    }

	    if($rs->fields['penerimaan_darah'] == 'dari_ruangan'){
                $penerimaan_darah = 'Untuk Sekarang';
            }elseif($rs->fields['penerimaan_darah'] == 'dari_persediaan'){
                $penerimaan_darah = 'Untuk Persediaan';
            }else{
                $penerimaan_darah = '';
            }

	    $data_tipe_order = '';
	    if($rs->fields['tipe_order'] == '1') $data_tipe_order = 'Elektif';
            elseif($rs->fields['tipe_order'] == '2') $data_tipe_order = 'CITO';
            elseif($rs->fields['tipe_order'] == '3') $data_tipe_order = 'Persiapan Operasi';

						if($rs->fields['ifirm_id']){
							$is_verif = $rs->fields['is_verif'];
						}else{
							$is_verif = 't';
						}

            $tpl->assignDynamic('row',array(
                'VNO'           => $no,
                'VTGL_ORDER'    => $dp->dbtstamp2stringina($rs->fields['tgl_order']),
                'VTGL_DIPERLUKAN'  => $dp->dbtstamp2stringina($rs->fields['tgl_diperlukan']),
                'VNO_RM'        => $this->get_medical_record_id($rs->fields['pid']),
                'VNAMA'         => $rs->fields['nama'],
                'VNO_REG'       => $rs->fields['regnum'],
		'VJENIS_DARAH'  => $rs->fields['nama_jenis'],
		'VPENERIMAAN_DARAH'  => $penerimaan_darah,
                'VDEPARTMENT'   => $rs->fields['is_inpatient']=='t' ? $rs->fields['ruangan'] : $rs->fields['department'],
                'VNO_ORDER'     => str_pad($rs->fields('bdid'),6,"0", STR_PAD_LEFT),
                'NO_ORDER'      => $rs->fields('bdid'),
                'ACT'           => $cek_pemberian > 0 ? '2' : '1',
                'DISP_BG'      => $cek_pemberian > 0 ? '#a8d7b8' : '',
                'BG_RETUR'      => $rs->fields['tot_retur'] > 0 ? '#e7f990' : '',
		'VKONFIRMASI_PERAWAT'   => $user_terima,
		'VUSER_TRANSAKSI'   => $rs->fields['user_transaksi']!='' ? $rs->fields['user_transaksi'].'<br>['.date('d F Y H:i:s',strtotime($rs->fields['waktu_transaksi'])).']' : '',
		'VUSER_CROSS'   => $user_cross,
                'VUSER_AMBIL'   => $user_ambil,
								'is_verif'	=> $is_verif,
                'DISP_CROSS'      => $rs->fields['is_crossmatch'] !='t' ? '' : 'none',
                'DISP_AMBIL'      => $rs->fields['is_crossmatch'] =='t' && $rs->fields['is_ambil'] !='t' ? '' : 'none',
		'DISP_BERI'      => $rs->fields['is_ambil'] =='t' ? '' : 'none',
		'VREAKSI'	=> $rs->fields['reaksi_alergi'],
		'VGOL_DARAH'	=> $rs->fields['gol_darah'],
		'VVOLUME'       => $rs->fields['vol'],
		'VTGL_LAHIR'    => $dp->dbtstamp2stringina($rs->fields['tgl_lahir']),
		'VTIPE_ORDER'	=> $data_tipe_order,
            ));

            $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }
        
        $this->tpl = $tpl;
    }/*}}}*/ 

    function sub_list_barang_darah($base) /*{{{*/
    {

        // if($_SESSION['userdata']->pid=='1')$base->db->debug =true;
        if ($this->get_var('xls') == 'yes')
        {
          $tpl = $base->_get_tpl('list_barang_darah_xls.html');
          $tpl->defineDynamicBlock(array('row','xlshide'));
          $tpl->Assign('xlshide','');
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename=list_penerimaan.xls');

          $filename = $base->kcfg['basedir']."/images/style.css";
          $fd       = fopen ($filename, "r");
          $css      = fread ($fd, filesize ($filename));
          fclose ($fd);
          $filename = $base->kcfg['basedir']."assets/styles/reset.css";
          $fd       = fopen ($filename, "r");
          $css     .= fread ($fd, filesize ($filename));
          fclose ($fd);
          $filename = $base->kcfg['basedir']."assets/styles/frame.css";
          $fd       = fopen ($filename, "r");
          $css     .= fread ($fd, filesize ($filename));
          fclose ($fd);
          $newtpl   = $base->_get_tpl('one_var.html');
          $newtpl->assign('ONE'  , '<html><head><style>'.$css.'</style></head><body>');
          $newtpl->parseConcat();
        }
        else
        {
            $tpl = $base->_get_tpl('bank_darah/list_barang_darah.html');
            $tpl->defineDynamicBlock('row');
         }


        $key_name=$this->get_var('key_name');

        $status = $this->get_var('status');
        $sql_status = "SELECT 'Aktif' as status,'t' as id
                      UNION ALL
                      SELECT 'Tidak Aktif' as status,'f' as id";
        $rs_status  = $base->dbQuery($sql_status);
        $cmb_status  = $rs_status->getMenu2('status',$status,false,false,0,'class="textbox"');

        $tpl->assign(array(
            'CARI'                 => $base->getLang('Cari'),
            'TAMBAH'               => $base->getLang('Tambah'),
            'USERINPUT'            => $base->getLang('Petugas Input'),
            'USERUPDATE'           => $base->getLang('Petugas Edit'),

            'VKEY'                 => $key_name,
            'CMB_STATUS'           => $cmb_status,
        ));

        $sql_add  = "";
        //==============

        if($key_name!="")
            $sql_add = " AND upper(a.kode_brg||a.nama_brg) LIKE upper('%".$key_name."%') ";
            //$sql_add2 = " AND (upper(a.nama_brg) LIKE upper('%".$key_name."%') OR upper(trim(a.kode_brg)) LIKE upper('%".$key_name."%') )";

        if($status!=''){
            $sql_add .= " AND a.is_aktif='".$status."'";
        }


        $sql = "SELECT a.*,h.name_real as userinput,i.name_real as useredit,b.nama_jenis, c.tdkname
                FROM mst_darah a
                LEFT JOIN mst_jenis_darah b ON (a.kode_jenis=b.kode_jenis)
                LEFT JOIN person h ON a.create_id=h.pid
                LEFT JOIN person i ON a.modify_id=i.pid
								LEFT JOIN poly_tdk_list c ON a.ptiid = c.ptiid
                WHERE 1=1 $sql_add
                --AND a.is_aktif = 't'
                ORDER BY a.kode_brg";
    //  $this->myPrint_r($sql);
        //$rs  = $base->dbQuery($sql);

        if(!empty($this->P))    $arr=$this->P;
        else if(!empty($this->Q))   $arr=$this->Q;
        foreach($arr as $k => $v){
                if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
        }
        $link .= $add_link;
        global $QUERY_STRING;
        $QUERY_STRING = $link;
        if ($this->get_var('xls') == 'yes')
        {
            $rs  = $base->dbQuery($sql);
            #echo 'xls==>'.$sql;
            }
        else
        {
            #echo 'bukan xls==>'.$sql;
            $p = new TeraNavbar($base,'row');
            $p->show_page_num = false;
            $maxnum = 30;
            $rs = $p->Execute($sql,$maxnum,$maxnum);
            $l = "";
            $links = $p->getlinks("all", "on");
            for ($y = 0; $y < count($links); $y++)
            {
                $l .= $links[$y] . "&nbsp;&nbsp;";
            }
            $tpl->assign('PREVNEXT',$l);
        }


        if($rs->EOF)
        {
            $tpl->assign('row','<tr><td align="left" colspan="8">Tidak ada data</td></tr>');
        }

        $no=1*$arr['row']*30;
        $dp = new dateparse;
        while(!$rs->EOF)
        {
            $fungsi="<img border='0' src='images/icns/edit.gif' style='cursor: pointer;' onClick=\"window.location.replace(\"index.php'?mod=bank_darah&cmd=add_barang_darah&kode_brg=".$rs->fields['kode_brg']."&nama_brg=".$rs->fields['nama_brg']."&is_aktif=".$rs->fields['is_aktif']."&act=2','2');\">";

            $no++;

            if($rs->fields['is_aktif']=='f')
                $tpl->assignDynamic('row',array('VLEGEND'=>"style='color: red;'"));
            else
                $tpl->assignDynamic('row',array('VLEGEND'=>""));

            $rhesus = $rs->fields['rhesus']=='t' ? '(+)' : '(-)';

            $tpl->assignDynamic('row',array(
                'VNO'       => $no,
                'VKODE'     => $rs->fields['kode_brg'],
                'VNAME'     => $rs->fields['nama_brg'],
                'VJENIS_DARAH'  => $rs->fields['nama_jenis'],
                'VGOL_DARAH'    => $rs->fields['gol_darah'].' '.$rhesus,
                'VIS_AKTIF'     => $rs->fields['is_aktif'],
                'VSATUAN'     => $rs->fields['satuan'],
                'VOLUME'     => $rs->fields['volume'],
                'VHARGA'=> $this->format_money($base,$rs->fields['harga']),
                'VUSERINPUT'=> $rs->fields['userinput'].' <br><p1 style="color:red">['.$dp->dbtstamp2stringlong($rs->fields['create_time']).']</p1>',
                'VUSERUPDATE'=> $rs->fields['modify_time'] !='' ? $rs->fields['useredit'].' <br><p1 style="color:red">['.$dp->dbtstamp2stringlong($rs->fields['modify_time']).']</p1>' : '',
                'VTDKNAME' => $rs->fields['tdkname'],
            ));
            $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }
        $this->tpl = $tpl;
    } /*}}}*/

        function sub_add_barang_darah($base){
        // $base->db->debug=true;
        $tpl = $base->_get_tpl('bank_darah/add_barang_darah.html');

        $kode_brg = $this->get_var('kode_brg');
        $kode_brg_old = $this->get_var('kode_brg_old');
        $nama_brg = $this->get_var('nama_brg');
        $harga = str_replace('.', '', $this->get_var('harga',0));
        $is_aktif = $this->get_var('is_aktif','t');
        $rhesus = $this->get_var('rhesus','f');
        $act      = $this->get_var('act',1);
        $is_edit      = $this->get_var('is_edit');
        $satuan      = $this->get_var('satuan');
				$volume      = $this->get_var('volume',0);
				$ptiid      = $this->get_var('ptiid',0);
        $ptiid_afiat      = $this->get_var('ptiid_afiat',0);

        // $cek_penerimaan = $base->dbGetOne("SELECT count(a.ltdid) FROM bank_darah_terima_detail a,bank_darah_item b WHERE a.liid=b.liid and b.kode_brg='".$kode_brg."'");
        $sql = "select * from mst_darah where kode_brg='".$kode_brg."'";
        $rs = $base->dbQuery($sql);

				if(!$rs->EOF && $is_edit != 't'){
						$nama_brg = $rs->fields['nama_brg'];
						$rhesus = $rs->fields['rhesus'];	
				}

        $kode_jenis = $this->get_var('kode_jenis');
        $sql_jenis = "SELECT nama_jenis, kode_jenis FROM mst_jenis_darah ORDER BY nama_jenis ASC";
        $rs_jenis  = $base->dbQuery($sql_jenis);
        $cb_jenis  = $rs_jenis->getMenu2('kode_jenis',$rs->fields['kode_jenis'],true,false,0,'class="textbox" id="kode_jenis" required="required"');

        // echo $rs->fields['gol_darah'];
        $gol_darah = $this->get_var('gol_darah');
        $sql_gol = "SELECT gol_darah, kode_gol FROM mst_gol_darah ORDER BY gol_darah ASC";
        $rs_gol  = $base->dbQuery($sql_gol);
	$cb_gol  = $rs_gol->getMenu2('gol_darah',$rs->fields['gol_darah'],true,false,0,'class="textbox" id="gol_darah" required="required"');

	$sql_tdk = "SELECT c.tdkname,c.ptiid,b.ptsid
                    FROM poly_tdk_sub a
                    INNER JOIN poly_tdk_list_sub b ON a.ptsid=b.ptsid
                    INNER JOIN poly_tdk_list c ON b.ptiid=c.ptiid
                    WHERE a.did = 46 and a.ptsid=51 AND c.is_del IS FALSE
                    ORDER BY c.tdkname ASC";
        $rs_tdk  = $base->dbQuery($sql_tdk);
        $cb_tdk  = $rs_tdk->getMenu2('ptiid',$rs->fields['ptiid'],true,false,0,'class="textbox" id="ptiid" required="required"');

        $sql_tdk_afiat = "SELECT c.tdkname,c.ptiid,b.ptsid
                    FROM poly_tdk_sub a
                    INNER JOIN poly_tdk_list_sub b ON a.ptsid=b.ptsid
                    INNER JOIN poly_tdk_list c ON b.ptiid=c.ptiid
                    WHERE a.did = 46 and a.ptsid=129 AND c.is_del IS FALSE
                    ORDER BY c.tdkname ASC";
        $rs_tdk_afiat  = $base->dbQuery($sql_tdk_afiat);
        $cb_tdk_afiat  = $rs_tdk_afiat->getMenu2('ptiid_afiat',$rs->fields['ptiid_afiat'],true,false,0,'class="textbox" id="kode_jenis" required="required"');

        $tpl->Assign(array(
            'VKODE_BRG'     => $kode_brg,
            'VNAMA_BRG'     => $nama_brg,
            'VOLUME'              => $volume,
            'VHARGA'              => $harga,
            'VSATUAN'       => $satuan,
            'CHK_AKTIF1'    => $is_aktif =='t' ? 'checked' :'',
            'CHK_AKTIF2'    => $is_aktif !='t' ? 'checked' :'',
            'ACT'           => $act,
            'IS_EDIT'       => $act=='2' ? 't' : 'f',
            'DISP_KODE'     => $cek_penerimaan > 0 ? 'readonly="readonly"' : '',
            'CB_JENIS'      => $cb_jenis,
            'CHK_RHESUS2'   => $rhesus =='t' ? 'checked' :'',
            'CHK_RHESUS1'   => $rhesus !='t' ? 'checked' :'',
            'CB_GOL'        => $cb_gol,
            'CHK_GOL1'      => $rs->fields['gol_darah'] =='A' ? 'selected="selected"' :'',
            'CHK_GOL2'      => $rs->fields['gol_darah'] =='B' ? 'selected="selected"' :'',
            'CHK_GOL3'      => $rs->fields['gol_darah'] =='O' ? 'selected="selected"' :'',
	    'CHK_GOL4'      => $rs->fields['gol_darah'] =='AB' ? 'selected="selected"' :'',
	    'CB_TDK'        => $cb_tdk,
            'CB_TDK_AFIAT'  => $cb_tdk_afiat,
        ));

        $record = array();
        $record['kode_brg'] = $kode_brg;
        $record['nama_brg'] = $nama_brg;
        $record['harga']    = $harga;
        $record['is_aktif'] = $is_aktif;
        $record['satuan']   = $satuan;
        $record['volume']   = $volume;
        $record['kode_jenis'] = $kode_jenis;
        $record['gol_darah']   = $gol_darah;
        $record['rhesus']   = $rhesus;
        $record['ptiid']   = $ptiid;
        $record['ptiid_afiat']   = $ptiid_afiat;

        if($act=='1' && $kode_brg!=''){
            $record['create_id']   = $this->S['userdata']->pid;
            $record['create_time']   = 'now()';

            $sql = "select * from mst_darah where 1=1";
            $rs = $base->dbQuery($sql);
            $sqlu = $base->db->getInsertSql($rs, $record);

            $ok = true;
            $ok=$base->dbquery($sqlu);

            // $ok = $base->dbQuery("INSERT INTO mst_darah (kode_brg,nama_brg,harga,create_id,create_time,is_aktif,satuan,volume) VALUES ('".$kode_brg."','".$nama_brg."','".$harga."','".$this->S['userdata']->pid."','now()','".$is_aktif."','".$satuan."','".$volume."')");

            if($ok){
                die("<script>alert('Data Berhasil Disimpan !');window.location.replace('index.php?mod=bank_darah&cmd=list_barang_darah');</script>");
            }else{
                die("<script>alert('Data Gagal Disimpan !');history.back(-1);</script>");
            }
        }

        if($is_edit=='t'){
            $record['modify_id']   = $this->S['userdata']->pid;
            $record['modify_time']   = 'now()';

            $sql = "select * from mst_darah where kode_brg='".$kode_brg_old."'";
            $rs = $base->dbQuery($sql);
            $sqlu = $base->db->getUpdateSql($rs, $record);

            $ok = true;
            $ok=$base->dbquery($sqlu);

            // $ok = $base->dbQuery("UPDATE mst_darah SET kode_brg='".$kode_brg."',nama_brg='".$nama_brg."',harga='".$harga."',modify_id='".$this->S['userdata']->pid."',modify_time='now()',is_aktif='".$is_aktif."',satuan='".$satuan."',volume='".$volume."' where kode_brg='".$kode_brg."'");

            if($ok){
                die("<script>alert('Data Berhasil Disimpan !');window.location.replace('index.php?mod=bank_darah&cmd=list_barang_darah');</script>");
            }else{
                die("<script>alert('Data Gagal Disimpan !');history.back(-1);</script>");
            }
        }

        $this->tpl = $tpl;
    }

    function sub_list_jenis_darah($base) /*{{{*/
    {

        //if($_SESSION['userdata']->pid=='1')$base->db->debug =true;
        if ($this->get_var('xls') == 'yes')
        {
          $tpl = $base->_get_tpl('list_jenis_darah_xls.html');
          $tpl->defineDynamicBlock(array('row','xlshide'));
          $tpl->Assign('xlshide','');
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename=list_penerimaan.xls');

          $filename = $base->kcfg['basedir']."/images/style.css";
          $fd       = fopen ($filename, "r");
          $css      = fread ($fd, filesize ($filename));
          fclose ($fd);
          $filename = $base->kcfg['basedir']."assets/styles/reset.css";
          $fd       = fopen ($filename, "r");
          $css     .= fread ($fd, filesize ($filename));
          fclose ($fd);
          $filename = $base->kcfg['basedir']."assets/styles/frame.css";
          $fd       = fopen ($filename, "r");
          $css     .= fread ($fd, filesize ($filename));
          fclose ($fd);
          $newtpl   = $base->_get_tpl('one_var.html');
          $newtpl->assign('ONE'  , '<html><head><style>'.$css.'</style></head><body>');
          $newtpl->parseConcat();
        }
        else
        {
            $tpl = $base->_get_tpl('bank_darah/list_jenis_darah.html');
            $tpl->defineDynamicBlock('row');
         }


        $key_name=$this->get_var('key_name');

        $status = $this->get_var('status');
        $sql_status = "SELECT 'Aktif' as status,'t' as id
                      UNION ALL
                      SELECT 'Tidak Aktif' as status,'f' as id";
        $rs_status  = $base->dbQuery($sql_status);
        $cmb_status  = $rs_status->getMenu2('status',$status,false,false,0,'class="textbox"');

        $tpl->assign(array(
            'CARI'                 => $base->getLang('Cari'),
            'TAMBAH'               => $base->getLang('Tambah'),
            'USERINPUT'            => $base->getLang('Petugas Input'),
            'USERUPDATE'           => $base->getLang('Petugas Edit'),

            'VKEY'                 => $key_name,
            'CMB_STATUS'           => $cmb_status,
        ));

        $sql_add  = "";
        //==============

        if($key_name!="")
            $sql_add = " AND upper(a.kode_jenis||a.nama_jenis) LIKE upper('%".$key_name."%') ";
            //$sql_add2 = " AND (upper(a.nama_brg) LIKE upper('%".$key_name."%') OR upper(trim(a.kode_brg)) LIKE upper('%".$key_name."%') )";

        /*if($status!=''){
            $sql_add .= " AND a.is_aktif='".$status."'";
        }*/


        $sql = "SELECT a.*,h.name_real as userinput,i.name_real as useredit
                FROM mst_jenis_darah a
                LEFT JOIN person h ON a.create_id=h.pid
                LEFT JOIN person i ON a.modify_id=i.pid
                WHERE 1=1 $sql_add
                --AND a.is_aktif = 't'
                ORDER BY a.kode_jenis";
    //  $this->myPrint_r($sql);
        //$rs  = $base->dbQuery($sql);

        if(!empty($this->P))    $arr=$this->P;
        else if(!empty($this->Q))   $arr=$this->Q;
        foreach($arr as $k => $v){
                if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
        }
        $link .= $add_link;
        global $QUERY_STRING;
        $QUERY_STRING = $link;
        if ($this->get_var('xls') == 'yes')
        {
            $rs  = $base->dbQuery($sql);
            #echo 'xls==>'.$sql;
            }
        else
        {
            #echo 'bukan xls==>'.$sql;
            $p = new TeraNavbar($base,'row');
            $p->show_page_num = false;
            $maxnum = 30;
            $rs = $p->Execute($sql,$maxnum,$maxnum);
            $l = "";
            $links = $p->getlinks("all", "on");
            for ($y = 0; $y < count($links); $y++)
            {
                $l .= $links[$y] . "&nbsp;&nbsp;";
            }
            $tpl->assign('PREVNEXT',$l);
        }


        if($rs->EOF)
        {
            $tpl->assign('row','<tr><td align="left" colspan="8">Tidak ada data</td></tr>');
        }

        $no=1*$arr['row']*30;
        $dp = new dateparse;
        while(!$rs->EOF)
        {
            $fungsi="<img border='0' src='images/icns/edit.gif' style='cursor: pointer;' onClick=\"window.location.replace(\"index.php'?mod=bank_darah&cmd=add_barang_darah&kode_brg=".$rs->fields['kode_brg']."&nama_brg=".$rs->fields['nama_brg']."&is_aktif=".$rs->fields['is_aktif']."&act=2','2');\">";

            $no++;

            $tpl->assignDynamic('row',array(
                'VNO'       => $no,
                'VKODE'     => $rs->fields['kode_jenis'],
                'VNAME'     => $rs->fields['nama_jenis'],
                'VUSERINPUT'=> $rs->fields['userinput'].' <br><p1 style="color:red">['.$dp->dbtstamp2stringlong($rs->fields['create_time']).']</p1>',
                'VUSERUPDATE'=> $rs->fields['modify_time'] !='' ? $rs->fields['useredit'].' <br><p1 style="color:red">['.$dp->dbtstamp2stringlong($rs->fields['modify_time']).']</p1>' : '',
            ));
            $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }
        $this->tpl = $tpl;
    } /*}}}*/

    function sub_add_jenis_darah($base){
        // $base->db->debug=true;
        $tpl = $base->_get_tpl('bank_darah/add_jenis_darah.html');

        $kode_jenis = $this->get_var('kode_jenis');
        $nama_jenis = $this->get_var('nama_jenis');
        
        $act      = $this->get_var('act',1);
        $is_edit      = $this->get_var('is_edit');

        // $cek_penerimaan = $base->dbGetOne("SELECT count(a.ltdid) FROM bank_darah_terima_detail a,bank_darah_item b WHERE a.liid=b.liid and b.kode_brg='".$kode_brg."'");

        $tpl->Assign(array(
            'VKODE_JENIS'   => $kode_jenis,
            'VNAMA_JENIS'   => $nama_jenis,
            'CHK_AKTIF1'    => $is_aktif =='t' ? 'checked' :'',
            'CHK_AKTIF2'    => $is_aktif !='t' ? 'checked' :'',
            'ACT'           => $act,
            'IS_EDIT'       => $act=='2' ? 't' : 'f',
            'DISP_KODE'     => $cek_penerimaan > 0 ? 'readonly="readonly"' : '',
        ));

        $record = array();

        $record['kode_jenis'] = $kode_jenis;
        $record['nama_jenis'] = $nama_jenis;

        if($act=='1' && $kode_jenis!=''){
                $record['create_id']   = $this->S['userdata']->pid;
                $record['create_time'] = 'now()';

                $sql = "select * from mst_jenis_darah where 1=1";
                        $rs = $base->dbQuery($sql);
                $sqlu = $base->db->getInsertSql($rs, $record);

                $ok = true;
                        $ok=$base->dbquery($sqlu);          

                if($ok){
                    die("<script>alert('Data Berhasil Disimpan !');window.location.replace('index.php?mod=bank_darah&cmd=list_jenis_darah');</script>");
                    $base->db->commitTrans();
                }else{
                    die("<script>alert('Data Gagal Disimpan !');history.back(-1);</script>");
                    $base->db->rollbackTrans();
                }
            // $ok = $base->dbQuery("INSERT INTO mst_jenis_darah (kode_jenis,nama_jenis,create_id,create_time) VALUES ('".$kode_jenis."','".$nama_jenis."','".$this->S['userdata']->pid."','now()')");
        }

        if($is_edit=='t'){
                    $record['modify_id']   = $this->S['userdata']->pid;
            $record['modify_time'] = 'now()';           

            $sql = "select * from mst_jenis_darah where kode_jenis='".$kode_jenis."'";
                    $rs = $base->dbQuery($sql);
            $sqlu = $base->db->getUpdateSql($rs, $record);

            $ok = true;
                    $ok=$base->dbquery($sqlu);          

            if($ok){
                die("<script>alert('Data Berhasil Disimpan !');window.location.replace('index.php?mod=bank_darah&cmd=list_jenis_darah');</script>");
                $base->db->commitTrans();
            }else{
                die("<script>alert('Data Gagal Disimpan !');history.back(-1);</script>");
                $base->db->rollbackTrans();
            }
            // $ok = $base->dbQuery("UPDATE mst_jenis_darah SET kode_jenis='".$kode_jenis."',nama_jenis='".$nama_jenis."',modify_id='".$this->S['userdata']->pid."',modify_time='now()' where kode_jenis='".$kode_jenis."'");
        }

        

        $this->tpl = $tpl;
    }

    function sub_list_supplier_darah($base) /*{{{*/
    {
        $tpl = $base->_get_tpl('bank_darah/list_supplier_darah.html');
        //$xls = $this->get_var('xls');
        //echo $xls = $$_REQUEST['xls'];
        //$tpl->defineDynamicBlock('row');
        $lab = $this->get_var('lab');
        $name=$this->get_var('name');
        $kode=$this->get_var('kode');
        $alamat=$this->get_var('alamat');
        $cari = $this->get_var('btn_search');
        $orderby= $this->get_var('cek');
        $mod= $this->get_var('mod');
        $tipe_tunai= $this->get_var('tipe_tunai','0');
        $coaid= $this->get_var('coaid');
        $coaid2= $this->get_var('coaid2');
        $status= $this->get_var('status', '0');
        $tipe= $this->get_var('tipe', 'x');
        $is_medis= $this->get_var('is_medis','t');
        


        if($this->get_var('from') == "keuangan") {
            $fromData = array(
                    'ADD_DATA_MOD' => 'keuangan_add_data_pbf&from=keuangan'
                );
        } else {
            $fromData = array(
                                        'ADD_DATA_MOD' => 'bank_darah'
                );
        }
        
        $tpl->assign($fromData);    

        if($mod == 'laboratory_set_rujukan')
            $from_lab = 't';
        //echo 'order:'.$orderby;
        //echo 'kode:'.$kode.'- btn_search: '.$cari.'- name: '.$name.'- alamat: '.$alamat.'- xls: '.$this->get_var('xls') ;
        if ($this->get_var('xls') == 'yes')
        {
          // $tpl->defineDynamicBlock(array('row','xlshide'));
          $tpl->Assign('xlshide','');
          // header('content-type: application/vnd.ms-excel');
          // header('Content-Disposition: attachment; filename=PBF.xls');
    
          // $filename = $base->kcfg['basedir']."/images/style.css";
          // $fd       = fopen ($filename, "r");
          // $css      = fread ($fd, filesize ($filename));
          // fclose ($fd);
          // $filename = $base->kcfg['basedir']."assets/styles/reset.css";
          // $fd       = fopen ($filename, "r");
          // $css     .= fread ($fd, filesize ($filename));
          // fclose ($fd);
          // $filename = $base->kcfg['basedir']."assets/styles/frame.css";
          // $fd       = fopen ($filename, "r");
          // $css     .= fread ($fd, filesize ($filename));
          // fclose ($fd);
          // $newtpl   = $base->_get_tpl('one_var.html');
          // $newtpl->assign('ONE'  , '<html><head><style>'.$css.'</style></head><body>');
          // $newtpl->parseConcat();
            header('content-type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename=PBF.xls');
            $tpl = $base->_get_tpl('farmasi_data_pbf_new_xls.html');
        }
        // else
        // {
          $tpl->defineDynamicBlock(array('row'));
        // }        
        
        
        if($lab=='t')
        {
            $addsql .= " AND is_lab='t' ";
        }
        
        if ($cari == "search" || $this->get_var('xls') == 'yes')
        {
            if ($kode != "")
            {
              $addsql .= " AND upper(kode_supp) LIKE '".strtoupper($kode)."%' ";
            }
            
            if ($name != "")
            {
                $addsql .= " AND upper(nama_supp) LIKE '%".strtoupper($name)."%' ";
            }
            
            if ($alamat != "")
            {
                $addsql .= " AND upper(alamat_supp) LIKE '%".strtoupper($alamat)."%' ";
            }

            
            if ($tipe_tunai == "t")
            {
                $addsql .= " AND is_tunai = 't' ";

                if($coaid2!=''){
                    $addsql .= "AND coaid_ap ='".$coaid2."'";
                }
            }
            else if ($tipe_tunai == "f")
            {
                $addsql .= " AND is_tunai != 't' ";

                if($coaid!=''){
                    $addsql .= "AND coaid_ap ='".$coaid."'";
                }
            }
            else{
                $addsql .= "";
            }

            if ($status == "t")
            {
                $addsql .= " AND is_aktif = 't' ";
            }
            else if ($status == "f")
            {
                $addsql .= " AND is_aktif != 't' ";
            }

            

        }  
        if ($tipe!='x') {
            $addsql .= " AND is_medis = '".$tipe."'";
        }
        
        if ($orderby=='kode')
        {   $addsql .= " ORDER BY kode_supp ";
            $kodecek='checked="checked"';}
        else 
        {$addsql .= " ORDER BY nama_supp ";
        $namacek='checked="checked"';}
        
                
            $sql_coaid = "SELECT MYCONCATS(a.coacode, MYCONCATS(' :: ', a.coaname)), b.coaid
                        FROM gl_coa a,setup_coa_supplier b
                        WHERE  a.coaid = b.coaid AND a.is_del='f' AND b.is_tunai = 'f' AND a.allow_post IS TRUE AND b.is_del IS NOT TRUE
                        ORDER BY a.coacode";
            $rs_coaid = $base->dbQuery($sql_coaid);
            $combcoaid = $rs_coaid->getMenu2('coaid', $coaid, true, 0, false, 'id="coaid" class="textbox" ');


            $sql_coaid2 = "SELECT MYCONCATS(a.coacode, MYCONCATS(' :: ', a.coaname)), b.coaid
                        FROM gl_coa a,setup_coa_supplier b
                        WHERE  a.coaid = b.coaid AND a.is_del='f' AND b.is_tunai = 't' AND a.allow_post IS TRUE AND b.is_del IS NOT TRUE
                        ORDER BY a.coacode";
            $rs_coaid2 = $base->dbQuery($sql_coaid2);
            $combcoaid2 = $rs_coaid2->getMenu2('coaid2', $coaid2, true, 0, false, 'id="coaid2" class="textbox" ');

            $rst = $base->dbQuery("SELECT 'ALL','x' UNION ALL SELECT 'Medis','t' UNION ALL SELECT 'Logistik','f'");
            $CBTIPE = $rst->getMenu2('tipe', $tipe, true, 0, false, 'id="tipe" class="textbox" ');

        $tpl->assign(array(
            'CBTIPE'    => $CBTIPE,
            'Kode PBF'=>$base->getLang('Kode PBF'),                        
            'CARI'      => $base->getLang('  CARI  '),
            'Data PBF'      => ($lab=='t')?$base->getLang('Laboratory Rujukan'):$base->getLang('Data Supplier'),
            'Nama PBF'      =>($lab=='t')?$base->getLang('Nama Laboratory'):$base->getLang('Nama Supplier'),
            'Alamat'        => $base->getLang('Alamat'),
            'Kode PBF'      => ($lab=='t')?$base->getLang('Kode Laboratory'):$base->getLang('Kode Supplier'),
            'Kode'      => $base->getLang('Kode'),
            'Kota'      => $base->getLang('Kota'),
            'Kode Post'     => $base->getLang('Kode Post'),
            'Keterangan'        => $base->getLang('Keterangan'),
            'Nama'      => $base->getLang('Nama'),
            'Telepon'       => $base->getLang('Telepon'),
            'TAMBAH'        => $base->getLang('TAMBAH'),
            'HandPhone'     => $base->getLang('HandPhone'),
            'Coa Name'      => $base->getLang('Coa Name'),
            'FAX'       => $base->getLang('FAX'),
            'Limit Amount'      => $base->getLang('Limit Amount'),
            'Kontak Person'     => $base->getLang('Kontak Person'),
            'VNAMA'     => $name,
            'Valamat'       => $alamat,
            'VKODE'     => $kode,
            'VCEK1'     =>$kodecek,
            'VCEK2'     =>$namacek,
            'LAB'       => $lab,
            'is_medis'      => $is_medis,
            'VTIPE_TUNAI0'  =>$tipe_tunai == '0' ? 'checked="checked"' : '',
            'VTIPE_TUNAI1'  =>$tipe_tunai == 't' ? 'checked="checked"' : '',
            'VTIPE_TUNAI2'  =>$tipe_tunai == 'f' ? 'checked="checked"' : '',
            'VSTATUS0'  =>$status == '0' ? 'checked="checked"' : '',
            'VSTATUS1'  =>$status == 't' ? 'checked="checked"' : '',
            'VSTATUS2'  =>$status == 'f' ? 'checked="checked"' : '',
            'VCOAID'    => $combcoaid,
            'VCOAID2'   => $combcoaid2
        ));
        $sql = "SELECT is_tunai, CONCAT(gl_coa.coacode,' :: ', gl_coa.coaname) as coa, trim(kode_supp) as kode_supp, 
                                mst_supplier.kode_pos , 
                                mst_supplier.nama_supp , 
                                mst_supplier.kota_supp , 
                                mst_supplier.kontak_person , 
                                mst_supplier.ket , 
                                mst_supplier.kode_suppnew , 
                                mst_supplier.fax, 
                                mst_supplier.judul , 
                                mst_supplier.level , 
                                mst_supplier.alamat_supp2 , 
                                mst_supplier.alamat_supp ,
                                mst_supplier.tlp, 
                                mst_supplier.hp , 
                                mst_supplier.coid , 
                                mst_supplier.coaid_ap , 
                                mst_supplier.limitamount,     
                                mst_supplier.npwp,
                                mst_supplier.is_aktif,
                                mst_supplier.is_medis,
                                mst_supplier.file_izin_pbf,
                                mst_supplier.file_izin_distribusi,
                                mst_supplier.file_sertifikat_cdakb,
                                mst_supplier.asal_donor
                        from mst_supplier 
                        left join gl_coa on (gl_coa.coaid = mst_supplier.coaid_ap)
                        where coid is not null AND asal_donor > 0
                        --AND is_medis = '".$is_medis."'
                        $addsql ";
        /*              where upper(alamat_supp) LIKE '%".strtoupper($alamat)."%'
                                    AND upper(nama_supp) LIKE '%".strtoupper($name)."%'
                                    AND upper(kode_supp) LIKE '%".strtoupper($kode)."%'
                        ORDER BY nama_supp";
        
        echo '<PRE>';
        echo $sql;
        echo '</PRE>';
        */
        if(!empty($this->P))    $arr=$this->P;
        else if(!empty($this->Q))   $arr=$this->Q;
        foreach($arr as $k => $v){
                if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
        }  
            $link .= $add_link;
        global $QUERY_STRING;
        $QUERY_STRING = $link; 
        
        $p = new TeraNavbar($base,'row');
        $p->show_page_num = false;
        $maxnum = 30;
        //$rs = $p->Execute($sql,$maxnum,$maxnum);
        
            if ($this->get_var('xls') == 'yes')
            {
                 $rs = $base->dbquery($sql); //ngga ada paging
                 
            }
            else
            {
              $rs = $p->Execute($sql,($base->kcfg['maxnum']*3),($base->kcfg['maxnum']*3));
              //$rs = $p->Execute($sql,$maxnum,$maxnum);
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
            $tpl->assign('row','tidak ada data');
        }
        
        
        //select coaname from gl_coa a where a.allow_post='t' and a.coacode like '21%' order by a.coacode
        if($mod=="bank_darah") $modedit = "bank_darah"; else $modedit = $mod;
        $no=1*$arr['row']*30;
        $det=0;
        while(!$rs->EOF)
        {
            
             if($rs->fields['is_aktif'] == "t")
                                //Ini Mengganti Icon Dan is_aktif = f (Untuk Menonaktifkan)
                                $fungsi.=" &nbsp;<a href='#'><img border='0' src='images/icns/delete.gif' onClick=\"confirm_fungtion('?mod=".$modedit."&id=".$rs->fields['kode_supp']."&cmd=add_data_pbf&act=3&is_aktif=f&main=t&lab=".$from_lab."','3','f');\"></a>";
                        else if($rs->fields['is_aktif'] == "f")
                                //Ini Mengganti Icon Dan is_aktif = T (Untuk Mengaktifkan)
                                $fungsi.=" &nbsp;<a href='#'><img border='0' src='images/icns/check.png' onClick=\"confirm_fungtion('?mod=".$modedit."&id=".$rs->fields['kode_supp']."&cmd=add_data_pbf&act=3&is_aktif=t&main=t&lab=".$from_lab."','3','t');\"></a>";

                        $fungsi = "<input class=\"btn btn-default\" onClick=\"confirm_fungtion('?mod=".$modedit."&cmd=add_data_pbf&act=2&id=".$rs->fields['kode_supp']."&lab=".$from_lab."','2');\" type=\"button\" name=\"btn_add\" value=\"EDIT\">";

                        if($rs->fields['is_aktif'] == "t"){
                                //Ini Mengganti Icon Dan is_aktif = f (Untuk Menonaktifkan)
                                $fungsi .= "<input class=\"btn btn-default\"  onClick=\"confirm_fungtion('?mod=".$modedit."&id=".$rs->fields['kode_supp']."&cmd=add_data_pbf&act=3&is_aktif=f&main=t&lab=".$from_lab."','3','f');\" type=\"button\" name=\"btn_add\" value=\"NONAKTIFKAN\">";
                                $bg = '';
                        }else if($rs->fields['is_aktif'] == "f"){
                                //Ini Mengganti Icon Dan is_aktif = T (Untuk Mengaktifkan)
                                $fungsi .= "<input class=\"btn btn-default\"  onClick=\"confirm_fungtion('?mod=".$modedit."&id=".$rs->fields['kode_supp']."&cmd=add_data_pbf&act=3&is_aktif=t&main=t&lab=".$from_lab."','3','t');\" type=\"button\" name=\"btn_add\" value=\"AKTIFKAN\">";
                                $bg = '#ffc2b4';
                        }


            $no++;
            $det++;
            if ($rs->fields['coaid_ap']!="")$coa_name=$base->dbGetOne(" select coaname from gl_coa a where coaid=".$rs->fields['coaid_ap']);
            $tpl->assignDynamic('row',array(
                'bg'        => $bg,
                'VNO'       => $no,
                'VDET'      => $det,
                'VKODE'     => $rs->fields['kode_supp'],
                'VNAME'     => $rs->fields['nama_supp'],
                'VALAMAT'       => $rs->fields['alamat_supp'],
                'VKOTA'     => $rs->fields['kota_supp'],
                'VKODE_POS'     => $rs->fields['kode_pos'],
                'VTELEPONE'     => $rs->fields['tlp'],
                'FUNGSI'        => $fungsi,
                'VKONTAK_PERSON'        => $rs->fields['kontak_person'],
                'VHP'       => $rs->fields['hp'],
                'VFAX'      => $rs->fields['fax'],
                'VKETERANGAN'       => $rs->fields['ket'],
                'VCOA_NAME'     => $coa_name,
                'VLIMIT_AMOUNT'     => $rs->fields['limitamount'],
                'VTIPETUNAI'        => ($rs->fields['is_tunai'] == "t") ? 'Tunai' : 'Non Tunai',
                'VTIPE'     => ($rs->fields['is_medis'] == "t") ? 'Medis' : 'Umum/Logistik',
                'VCOA'          => $rs->fields['coa'],
                'VSTATUS'       => ($rs->fields['is_aktif'] == "t") ? 'Aktif' : 'Nonaktif',
                'VASAL_DONOR'       => ($rs->fields['asal_donor'] == "1") ? 'udd ( Unit Donor Darah ) ' : 'dl ( darah luar)',

                'VIZIN_PBF'         =>  $rs->fields['file_izin_pbf'] == '' ? $base->getLang('Belum Ada Data') : 
                                    (
                                        is_file('uploads/izin_pbf/'.$rs->fields['file_izin_pbf']) ? '<a href="uploads/izin_pbf/'.$rs->fields['file_izin_pbf'].'" target="_blank" />'.$rs->fields['file_izin_pbf'].'</a>' :
                                            $base->getLang('File tidak dapat ditemukan')
                                    ),
                'VIZIN_DISTRIBUSI'  =>  $rs->fields['file_izin_distribusi'] == '' ? $base->getLang('Belum Ada Data') : 
                                    (
                                        is_file('uploads/izin_distribusi/'.$rs->fields['file_izin_distribusi']) ? '<a href="uploads/izin_distribusi/'.$rs->fields['file_izin_distribusi'].'" target="_blank" />'.$rs->fields['file_izin_distribusi'].'</a>' :
                                            $base->getLang('File tidak dapat ditemukan')
                                    ),
                'VSERTIFIKAT_CDAKB' =>  $rs->fields['file_sertifikat_cdakb'] == '' ? $base->getLang('Belum Ada Data') : 
                                    (
                                        is_file('uploads/sertifikat_cdakb/'.$rs->fields['file_sertifikat_cdakb']) ? '<a href="uploads/sertifikat_cdakb/'.$rs->fields['file_sertifikat_cdakb'].'" target="_blank" />'.$rs->fields['file_sertifikat_cdakb'].'</a>' :
                                            $base->getLang('File tidak dapat ditemukan')
                                    ),
                            
            ));
            $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }
    // if ($this->get_var('xls') == 'yes')
    // {
    //     $tpl->assign("PREVNEXT"," ");  
    //   $newtpl->assign("PREVNEXT"," ");  
    //   $newtpl->assign('ONE',$tpl,'template');
    //   $newtpl->parseConcat();
    //   $newtpl->assign('ONE','</body></html>');
    //   $newtpl->parseConcat();
    //   $newtpl->echoParsedPage();
    //   exit;
    // }
     
        $tpl->assign('JUM',$det);
        $this->tpl = $tpl;
    } /*}}}*/

    function _createRandomKode($base) /*{{{*/
    {
    $chars = "abcdefghijkmnopqrstuvwxyz023456789";
    srand((double)microtime()*1000000);
    $i = 0;
    $pass = '' ;

    while ($i <= 7) {
        $num = rand() % 33;
        $tmp = substr($chars, $num, 1);
        $pass = $pass . $tmp;

        $i++;
    }

    return $pass;
} /*}}}*/

    function sub_add_data_pbf ($base) /*{{{*/
    {
        
        $kode = $this->get_var('id');
        $nama = $this->get_var('nama');
        $npwp = $this->get_var('npwp');
        $alamat = $this->get_var('alamat');
        $kode_pos = $this->get_var('kode_pos');

        $kota = $this->get_var('kota');
        $tlpn = $this->get_var('tlpn');
        $fax = $this->get_var('fax');
        $hp = $this->get_var('hp');
        $ket = $this->get_var('ket');
        $limit = $this->get_var('limit');
        $coaid = $this->get_var('coaid');
        $is_tunai = $this->get_var('is_tunai','f');
        $is_medis = $this->get_var('is_medis','t');
        $kontak = $this->get_var('kontak');
        $kode_supp = $this->_createRandomKode($base);
        $kode_supp = strtoupper(substr($kode_supp, 0, 4));
        $is_lab = $this->get_var('tsupp', 'f');
        $duedate = $this->get_var('duedate', '30');
        $asal_donor = $this->get_var('asal_donor');

        if ($kode != ''  && $this->get_var('main') != 't')
        {
            $sq_load = "SELECT * FROM mst_supplier WHERE kode_supp = '".$kode."'";
        //  $this->myprint_r($sq_load);
            $rs_load = $base->dbQuery($sq_load);

            $nama = $rs_load->fields['nama_supp'];
            $npwp = $rs_load->fields['npwp'];
            $alamat = $rs_load->fields['alamat_supp'];
            $kode_pos = $rs_load->fields['kode_pos'];
            $kota = $rs_load->fields['kota_supp'];
            $tlpn = $rs_load->fields['tlp']; 
            $fax = $rs_load->fields['fax'];
            $is_fixed_asset = $rs_load->fields['is_fixed_asset'];
            $hp = $rs_load->fields['hp'];
            $ket = $rs_load->fields['ket'];
            $limit = $rs_load->fields['limitamount'];
            $kode_supp_asset = $rs_load->fields['kode_supp_fixed_asset'];
            $coaid = $rs_load->fields['coaid_ap'];
            $is_tunai = $rs_load->fields['is_tunai'];
            $is_medis = $rs_load->fields['is_medis'];
            $kontak = $rs_load->fields['kontak_person'];
            $kode_supp = $rs_load->fields['kode_supp'];
            $is_lab = $rs_load->fields['is_lab'];
            $bank_pbf = $rs_load->fields['bank_pbf'];
            $atas_nama = $rs_load->fields['atas_nama'];
            $rek_pbf = $rs_load->fields['rek_pbf'];
            $duedate = $rs_load->fields['duedate'];
            $asal_donor = $rs_load->fields['asal_donor'];
            $addw = "";
        }else{
            $addw = " AND b.is_tunai = '".$is_tunai."'";
        }

        /*$sql_coaid = "SELECT MYCONCATS(a.coacode, MYCONCATS(' :: ', a.coaname)), a.coaid
                        FROM gl_coa a
                        WHERE a.allow_post IS TRUE AND a.coacode LIKE '211%' OR a.coacode LIKE '1111%' OR a.coacode LIKE '1112%'
                        ORDER BY a.coacode";*/

        $sql_coaid_lampau = "SELECT MYCONCATS(a.coacode, MYCONCATS(' :: ', a.coaname)), a.coaid
                    FROM gl_coa a
                    WHERE  a.is_del='f' AND a.allow_post IS TRUE AND a.coacode LIKE '211%' OR a.coacode LIKE '1111%' OR a.coacode LIKE '1112%' OR a.coacode = '11100100' OR a.coacode = '11140100'
                    OR (a.parent_coaid = 5224 OR a.parent_coaid IN (SELECT a.coaid FROM gl_coa a WHERE a.parent_coaid = 5224 ))
                    OR a.coacode IN ('22120300', '22120400', '22120500')
                    ORDER BY a.coacode";

        # start coa ambil dari settingan master supplier - isal (7 april 2020)

        $sql_coaid = "SELECT MYCONCATS(a.coacode, MYCONCATS(' :: ', a.coaname)), b.coaid
                        FROM gl_coa a,setup_coa_supplier b
                        WHERE  a.coaid = b.coaid AND a.is_del='f' AND a.allow_post IS TRUE AND b.is_del IS NOT TRUE 
                        $addw
                        ORDER BY a.coacode";

        $rs_coaid = $base->dbQuery($sql_coaid);

        $cek_transaksi = $base->dbGetOne("SELECT count(kode_supp) FROM spb_gudang_besar where kode_supp='".$kode_supp."'");

        if($cek_transaksi > 0){
            $combcoaid = $base->dbGetOne("SELECT coaname from gl_coa where coaid=".$coaid).' <p1 style="color:red;font-weight:bold;"> [ Data PBF Sudah Ada Transaksi ]</p1>'.$rs_coaid->getMenu2('coaid', $coaid, false, 0, false, 'id="coaid" class="textbox" style="display:none;"');
            $disp_id   = '';
            $disp_pembayaran = 'style="display:none;"';
            $disp_pembayaran2 = '';
        }
        else{
            $combcoaid = $rs_coaid->getMenu2('coaid', $coaid, false, 0, false, 'id="coaid" class="textbox" ');
            $disp_id   = 'id="td_coa"';
            $disp_pembayaran = '';
            $disp_pembayaran2 = 'style="display:none;"';
        }

        # end coa ambil dari settingan master supplier - isal (7 april 2020)

        // $combcoaid = $rs_coaid->getMenu2('coaid', $coaid, true, 0, true, 'id="coaid" class="textbox" onclick="cek_coa();"');

        if ($this->get_var('main') == 't' && $this->get_var('act') == '1')
        {

            if (!function_exists('json_encode'))
            {
                function json_encode ($data)
                {
                    $json = New Services_JSON();
                    return ($json->encode($data));
                }
            }

            // Future-friendly json_decode
            if (!function_exists('json_decode'))
            {
                function json_decode ($data)
                {
                    $json = New Services_JSON();
                    return ($json->decode($data));
                }
            }


            /* [05/08/2020] CEK DULU APAKAH KODENYA SUDAH ADA: */
            $search_code = $base->dbGetone("SELECT kode_supp FROM mst_supplier WHERE kode_supp = '{$this->get_var('kode_supp')}'");
            if($search_code != "") {
                $res['status']  = 'failed';
                $res['message'] = 'Kode Supplier Sudah Ada';
            } else

            if ($nama == "")
            {
                $res['status']  = 'failed';
                $res['message'] = 'Nama Supplier Harus Di Isi !!!';
            }
            else if ($coaid == "")
            {
                $res['status']  = 'failed';
                $res['message'] = 'COA ID MASIH KOSONG !!!';
            }
            else
            {
                if ($this->get_var('kode_supp') == "")
                {
                    $create_new_kode = $base->dbGetOne("SELECT NEXTVAL('mst_supplier_coid_seq'::regclass)");
                    $create_new_kode = "S" . $create_new_kode;
                }
                else
                    $create_new_kode = $this->get_var('kode_supp');

                $data['kode_supp']      = $create_new_kode;
                $data['nama_supp']      = $this->get_var('nama');
                $data['npwp']           = $this->get_var('npwp');
                $data['alamat_supp']    = $this->get_var('alamat');
                $data['kode_pos']       = $this->get_var('kode_pos');
                $data['kota_supp']      = $this->get_var('kota');
                $data['tlp']            = $this->get_var('tlpn');
                $data['fax']            = $this->get_var('fax');
                $data['hp']             = $this->get_var('hp');
                $data['ket']            = $this->get_var('ket');
                $data['limitamount']    = $this->get_var('limit');
                $data['coaid_ap']       = $this->get_var('coaid');
                $data['is_tunai']       = $this->get_var('is_tunai');
                $data['is_medis']       = $this->get_var('is_medis');
                $data['kode_supp_fixed_asset'] = $this->get_var('kode_supp_asset');
                $data['kontak_person']  = $this->get_var('kontak');
                $data['is_fixed_asset'] = $this->get_var('is_fixed_asset');
                $data['is_lab']         = $is_lab;
                $data['bank']           = $data['bank_pbf']     = $this->get_var('bank_pbf');
                $data['atas_nama']      = $this->get_var('atas_nama');
                $data['rek_pbf']        = $data['no_rekening']  = $this->get_var('rek_pbf');
                $data['duedate']        =  $this->get_var('duedate','30');
                $data['asal_donor']       = $this->get_var('asal_donor');

                // begin : new upload file izin pdf
                $path_sk = $kcfg['basedir'].'uploads/izin_pbf/';
                if (!is_dir($path_sk)) mkdir($path_sk, 0777); // pami teu aya, ngadamel folderna nya

                $files_sk = $base->get_uploaded_files('file_izin_pbf', array('jpg', 'png', 'gif', 'bmp', 'pdf'), $base64 = false);
                if (count($files_sk) > 0)
                {
                    $namafile_sk = $create_new_kode.'.'.$files_sk[0]['name'];

                    if ($files_sk[0]['name'] != '') $data["file_izin_pbf"] = $namafile_sk;

                    if (is_file($path_sk.'/'.$namafile_sk)) @unlink($path_sk.'/'.$namafile_sk);

                    $err = '';
                    if ($fp = @fopen($path_sk.'/'.$namafile_sk, 'w'))
                    {
                        @fwrite($fp, $files_sk[0]['content']);
                        fclose($fp);
                    }
                    else $err = 'Failed while saving file.';
                }
                // end : new upload file izin pdf

                // begin : new upload file izin distribusi
                $path_sk = $kcfg['basedir'].'uploads/izin_distribusi/';
                if (!is_dir($path_sk)) mkdir($path_sk, 0777); // pami teu aya, ngadamel folderna nya

                $files_sk = $base->get_uploaded_files('file_izin_distribusi', array('jpg', 'png', 'gif', 'bmp', 'pdf'), $base64 = false);
                if (count($files_sk) > 0)
                {
                    $namafile_sk = $create_new_kode.'.'.$files_sk[0]['name'];

                    if ($files_sk[0]['name'] != '') $data["file_izin_distribusi"] = $namafile_sk;

                    if (is_file($path_sk.'/'.$namafile_sk)) @unlink($path_sk.'/'.$namafile_sk);

                    $err = '';
                    if ($fp = @fopen($path_sk.'/'.$namafile_sk, 'w'))
                    {
                        @fwrite($fp, $files_sk[0]['content']);
                        fclose($fp);
                    }
                    else $err = 'Failed while saving file.';
                }
                // end : new upload file izin distribusi

                // begin : new upload file sertifikat cdakb
                $path_sk = $kcfg['basedir'].'uploads/sertifikat_cdakb/';
                if (!is_dir($path_sk)) mkdir($path_sk, 0777); // pami teu aya, ngadamel folderna nya

                $files_sk = $base->get_uploaded_files('file_sertifikat_cdakb', array('jpg', 'png', 'gif', 'bmp', 'pdf'), $base64 = false);
                if (count($files_sk) > 0)
                {
                    $namafile_sk = $create_new_kode.'.'.$files_sk[0]['name'];

                    if ($files_sk[0]['name'] != '') $data["file_sertifikat_cdakb"] = $namafile_sk;

                    if (is_file($path_sk.'/'.$namafile_sk)) @unlink($path_sk.'/'.$namafile_sk);

                    $err = '';
                    if ($fp = @fopen($path_sk.'/'.$namafile_sk, 'w'))
                    {
                        @fwrite($fp, $files_sk[0]['content']);
                        fclose($fp);
                    }
                    else $err = 'Failed while saving file.';
                }
                // end : new upload file sertifikat cdakb

                $sql = "SELECT * FROM mst_supplier WHERE 1 = 2";
                $rs = $base->dbQuery($sql);
                $sql_add = $base->db->getInsertSQL($rs, $data);
                $rs = $base->dbQuery($sql_add);

                if ($rs) {
                    $res['status']  = 'ok';
                    $res['message'] = 'Data Berhasil Disimpan';
                }
                else
                {
                    $res['status']  = 'failed';
                    $res['message'] = 'Gagal Input Data...??';
                }
            }

            header("Content-type:application/json");
            echo json_encode($res);
            die();
        }

        if ($this->get_var('main') == 't' && $this->get_var('act') == '2')
        {

            if ($nama == "")
            {
                $res['status']  = 'failed';
                $res['message'] = 'Nama Supplier Harus Di Isi !!!';
            }
            else if ($coaid == "")
            {
                $res['status']  = 'failed';
                $res['message'] = 'COA ID MASIH KOSONG !!!';
            }
            else
            {
                $addsql = '';

                $sql = "UPDATE mst_supplier
                        SET nama_supp = '".$nama."',
                            asal_donor = '".$asal_donor."'
                            {$addsql}
                    WHERE kode_supp = '".$kode."'";
                $rs = $base->dbQuery($sql);

                if ($rs)
                {
                    $res['status']  = 'ok';
                    $res['message'] = 'Data Berhasil Dirubah';
                }
                else
                {
                    $res['status']  = 'failed';
                    $res['message'] = 'Gagal Rubah Data...??';
                }
            }

            header("Content-type:application/json");
            echo json_encode($res);
            die();
        }

        if ($this->get_var('main') == 't' && $this->get_var('act') == '3')
        {
/*            $cek_exist = $base->dbGetOne("(SELECT kode_supp FROM spb_gudang_kecil_d WHERE kode_supp = '{$kode}' LIMIT 1)
                                          UNION ALL
                                         (SELECT kode_supp FROM spb_gudang_besar WHERE kode_supp = '{$kode}')
                                          UNION ALL
                                         (SELECT kode_supp FROM approval_proses_d WHERE kode_supp = '{$kode}')
                                          UNION ALL
                                         (SELECT kode_supp_app FROM approval_proses_d WHERE kode_supp_app ='{$kode}')");
            if ($cek_exist != '')
            {
                $res['status']  = 'failed';
                $res['message'] = 'Data Supplier yang telah digunakan tidak bisa dihapus. Proses Hapus Supplier ditolak !';
            }
            else
            {
                $sql = "DELETE FROM mst_supplier WHERE kode_supp = '".$kode."'";
                $rs = $base->dbQuery($sql);

                if ($rs)
                {
                    $res['status']  = 'ok';
                    $res['message'] = 'Data Berhasil diHapus';
                }
                else
                {
                    $res['status']  = 'failed';
                    $res['message'] = 'Gagal Hapus Data...??';
                }
            }

            echo json_encode($res);
die();*/

            $query = $base->dbQuery("UPDATE mst_supplier SET is_aktif = '{$this->get_var('is_aktif')}' WHERE kode_supp = '{$kode}'");
            if($query) {
                    $res['status']  = 'ok';
                    if($this->get_var('is_aktif') == "t") $typeStatus = "Diaktifkan"; else $typeStatus = "Dinonaktifkan";
                    $res['message'] = "Data Berhasil {$typeStatus}";
            } else {
                    $res['status']  = 'failed';
                    $res['message'] = 'Gagal';
                }
            echo json_encode($res);
            die();
        }

        $tpl = $base->_get_tpl('bank_darah/add_data_pbf.html');

        $from_lab = $this->get_var('lab');

        if ($from_lab == 't')
            $lab_check = "checked='checked'";
        else
        {
            if ($is_lab == 't')
                $lab_check = "checked='checked'";
            else
                $lab_check = "";
        }


        if($this->get_var('from') == "keuangan") {
                        $fromData = array(
                                        'ADD_DATA_MOD' => 'keuangan_add_data_pbf&from=keuangan',
                    'LIST_PBF_MOD' => 'keuangan_data_pbf'   
                );
                } else {
                        $fromData = array(
                'ADD_DATA_MOD' => 'bank_darah&cmd=add_data_pbf',
                    'LIST_PBF_MOD' => 'bank_darah&cmd=list_supplier_darah'

                                );
                }
        $tpl->assign($fromData);


        //PILIH BANK
        $list_bank = $this->get_var('list_bank');
        $sql_bank = "SELECT coname, coid FROM company0 WHERE is_bank = 't' AND is_valid = 't'";
        $rb = $base->dbQuery($sql_bank);
        $cb_bank = $rb->getMenu2('list_bank', $list_bank, true, false, 0, "class='textboxt");

        if($this->get_var('act') == 1) {
            $tpl->assign(array(
                'PBFCODE_ATTR' => '',
                'MAXBTN_STYLE'  => ''
                )); // Pas Tambah Data KODE nya bisa custom
        } else if($this->get_var('act') == 2) {
            $tpl->assign(array(
                'PBFCODE_ATTR' => 'readonly="readonly"',
                'MAXBTN_STYLE'  => 'display: none;'
            )); // Pas Edit Data KODE nya hanya readonly
        }

        $tpl->assign(array(
            'DISP_PEMBAYARAN'   => $disp_pembayaran,
            'DISP_PEMBAYARAN2'  => $disp_pembayaran2,
            'DISP_ID'           => $disp_id,
            'Bank PBF'          => $cb_bank,
            'Data PBF'          => ($from_lab == 't') ? $base->getLang('Laboratory Rujukan') : $base->getLang('Data Supplier'),
            'Nama PBF'          => ($from_lab == 't') ? $base->getLang('Nama Laboratory') : $base->getLang('Nama Supplier'),
            'Kode PBF'          => ($from_lab == 't') ? $base->getLang('Kode Laboratory') : $base->getLang('Kode Supplier'),
            'Alamat PBF'        => $base->getLang('Alamat PBF'),
            'Kota'              => $base->getLang('Kota'),
            'Kode Principal'    => $base->getLang('Kode Principal'),
            'Kota'              => $base->getLang('Kota'),
            'ID'                => $kode,
            'rek_pbf'           => $rek_pbf,
            'atas_nama'         => $atas_nama,
            'bank_pbf'          => $bank_pbf,
            'Kode Pos'          => $base->getLang('Kode Pos'),
            'Keterangan'        => $base->getLang('Keterangan'),
            'Batal'             => $base->getLang('Batal'),
            'Simpan'            => $base->getLang('Simpan'),
            'Limit Amount'      => $base->getLang('Limit Amount'),
            'Tlp PBF'           => ($from_lab == 't') ? $base->getLang('Tlp Laboratory') : $base->getLang('Tlp PBF'),
            'Fax'               => $base->getLang('Fax'),
            'HandPhone'         => $base->getLang('HandPhone'),
            'Kontak Person'     => $base->getLang('Kontak Person'),
            'Type Supplier'     => $base->getLang('Type Supplier'),
            'Pembayaran Tunai'  => $base->getLang('Pembayaran Tunai'),
            'VNAMA'             => $nama,
            'VNPWP'             => $npwp,
            'VADDRESS'          => $alamat,
            'VKOTA'             => $kota,
            'VKODE_POS'         => $kode_pos,
            'ACT'               => $this->get_var('act'),
            'VKET'              => $ket,
            'VKONTAK'           => $kontak,
            'VCOAID'            => $combcoaid,
            'VLIMIT'            => $limit,
            'VTLPN'             => $tlpn,
            'VFAX'              => $fax,
            'VHP'               => $hp,
            'VKODE'             => $kode_supp,
            'VCEK1'             => ($is_tunai == 't') ? "checked='checked'" : "",
            'VCEK2'             => ($is_tunai != 't') ? "checked='checked'" : "",
            'VMEDIS'       => ($is_medis == 'f') ? "Umum (Logistik)" : "Medis",
            'is_medis'      => $is_medis,
            'VCEK_MEDIS1'       => ($is_medis == 't') ? "checked='checked'" : "",
            'VCEK_MEDIS2'       => ($is_medis == 'f') ? "checked='checked'" : "",
            'VDISP_MED1'        => ($is_medis == 't') ? 'style="display:"' : 'style="visibility:hidden;"',
            'VDISP_MED2'       => ($is_medis == 'f') ? 'style="display:"' : 'style="visibility:hidden;"',
            'VCHK'              => $lab_check,
            'FROM_LAB'          => $from_lab,
            'FIX1'              => ($is_fixed_asset == 1) ? "checked='checked'":"",
            'FIX2'              => ($is_fixed_asset == 0) ? "checked='checked'":"",
            'duedate'           => $duedate,
            'vkode_supp_asset'=> $kode_supp_asset,
            'VPEMBAYARAN'       => $is_tunai == 't' ? 'Ya' : 'Tidak',
            'ASAL_DONOR1'              => ($asal_donor == 1) ? "checked='checked'":"",
            'ASAL_DONOR2'              => ($asal_donor == 2) ? "checked='checked'":"",
        ));

        $this->tpl = $tpl;
    } /*}}}*/

        function sub_list_penerimaan($base) {
        $is_excel = $this->get_var('xls') == 'yes';
        $versi = $this->get_var('versi', '1');
    
        if ($is_excel) {
            header('content-type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename=list_penerimaan.xls');
    
            if ($versi == 2) $tpl = $base->_get_tpl('bank_darah/list_penerimaan_xls.html');
						else $tpl = $base->_get_tpl('bank_darah/list_penerimaan_detail_xls.html');
            $tpl->defineDynamicBlock(array('row'));

						$tpl->defineDynamicBlock(array('XLSHIDE', 'XLSHIDE_2'));
						$tpl->assign('XLSHIDE', '');
						$tpl->assign('XLSHIDE_2', '');
						$tpl->assign('TITLE', 'List Penerimaan');
        } else {
            $tpl = $base->_get_tpl('bank_darah/list_penerimaan.html');
            $tpl->defineDynamicBlock('row');
        }
    
        $start = $this->get_var('startdate', date('Y-m-d'));
        $end = $this->get_var('enddate', date('Y-m-d'));
        $kd_terima = $this->get_var('kd_terima');
        $key_name = $this->get_var('key_name');
        $no_kantong = $this->get_var('no_kantong');
    
        $tpl->assign(array(
            'VSTART' => $start,
            'VEND' => $end,
            'kd_terima' => $kd_terima,
            'key_name' => $key_name,
            'no_kantong' => $no_kantong,
            'CHK_VERSI1' => $versi == '1' ? 'checked="checked"' : '',
            'CHK_VERSI2' => $versi == '2' ? 'checked="checked"' : '',
            'disp_laporan' => $versi == '2' ? 'none' : '',
            'disp_qty' => $versi == '2' ? '' : 'none',
        ));
    
        $addsql = "";
    
        if (!empty($kd_terima)) {
            $addsql .= " AND a.kode_terima = '" . pg_escape_string($kd_terima) . "' ";
        }
    
        if (!empty($key_name)) {
            $addsql .= " AND (upper(b.kode_brg) like '%" . strtoupper(pg_escape_string($key_name)) . "%' OR upper(d.nama_brg) like '%" . strtoupper(pg_escape_string($key_name)) . "%') ";
        }
    
        if (!empty($no_kantong)) {
            $addsql .= " AND d.no_kantong = '" . pg_escape_string($no_kantong) . "' ";
        }
    
        $add_qty = $versi == 2 ? ", SUM(d.vol) as qty" : "";
        $add_field = $versi == 2 ? "" : ", d.no_kantong";
    
        $sql = sprintf(
            "SELECT a.tgl_terima, d.kode_terima, d.nama_brg, d.jenis_darah, c.nama_supp, 'BANK DARAH' as nama, get_name(a.create_id) as user_input %s %s
            FROM bank_darah_terima a
            JOIN bank_darah_terima_detail d ON a.kode_terima = d.kode_terima
            JOIN mst_darah b ON d.kode_brg = b.kode_brg
            JOIN mst_supplier c ON a.coid = c.coid
            WHERE date(a.tgl_terima) BETWEEN date('%s') AND date('%s') %s
            GROUP BY a.tgl_terima, d.nama_brg, a.create_id, d.kode_terima, d.jenis_darah, c.nama_supp %s
            ORDER BY a.tgl_terima DESC, d.kode_terima ASC %s",
            $add_qty, $add_field, $start, $end, $addsql, $add_field, $add_field
        );
    
        if ($is_excel) {
            $rs = $base->dbQuery($sql);
        } else {
            $p = new TeraNavbar($base, 'row');
            $p->show_page_num = false;
            $maxnum = 50;
            $rs = $p->Execute($sql, $maxnum, $maxnum);
    
            $links = $p->getlinks("all", "on");
            $l = "";
            foreach ($links as $link) {
                $l .= $link . "&nbsp;&nbsp;";
            }
            $tpl->assign('PREVNEXT', $l);
        }
    
        if ($rs->EOF) {
            $tpl->assign('row', '<tr><td align="center" colspan="4">Data Tidak Ditemukan</td></tr>');
        } else {
            $kode_terima = '';
            while (!$rs->EOF) {
                if ($kode_terima != $rs->fields['kode_terima']) {
                    $tpl->assignDynamic('row', array(
                        'vuser_terima' => $rs->fields['user_input'],
                        'vtgl_terima_raw' => $rs->fields['tgl_terima'],
                        'vtgl_terima' => $rs->fields['user_input'] . '<br><p1 style="color:red"> [ ' . $rs->fields['tgl_terima'] . ' ]',
                        'vkode_terima' => $rs->fields['kode_terima'],
                        'vno_kantong' => $rs->fields['no_kantong'],
                        'vnama_item' => $rs->fields['nama_brg'],
                        'vnama_ruangan' => $rs->fields['nama'],
                        'vjenis_darah' => $rs->fields['jenis_darah'],
                        'vnama_supp' => $rs->fields['nama_supp'],
                        'vqty' => $rs->fields['qty'],
                        'disp_id' => '',
                        'disp_laporan' => $versi == '2' ? 'none' : '',
                        'disp_qty' => $versi == '2' ? '' : 'none',
                    ));
                } else {
                    $tpl->assignDynamic('row', array(
                        'vtgl_terima' => '',
                        'vkode_terima' => '',
                        'vno_kantong' => $rs->fields['no_kantong'],
                        'vnama_item' => $rs->fields['nama_brg'],
                        'vjenis_darah' => $rs->fields['jenis_darah'],
                        'vnama_ruangan' => '',
                        'vnama_supp' => '',
                        'vqty' => $rs->fields['qty'],
                        'disp_id' => 'none',
                        'disp_laporan' => $versi == '2' ? 'none' : '',
                        'disp_qty' => $versi == '2' ? '' : 'none',
                    ));
                }
                $kode_terima = $rs->fields['kode_terima'];
                $tpl->parseConcatDynamic('row');
                $rs->moveNext();
            }
        }
    
        $this->tpl = $tpl;
    }
    


    function sub_add_penerimaan($base) /*{{{*/
    {
    #if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
        $tpl = $base->_get_tpl('bank_darah/add_penerimaan.html');
        $tpl->defineDynamicBlock('row');
    $aksi   = $this->get_var('act');
    $is_log = $this->get_var('is_log');
       // if($_SESSION['userdata']->pid=='1')$base->db->debug = true;       
        
    if($this->get_var('prosesInput')=="yes" && $aksi=="1") {
            $this->_action_insert_rev($base, $is_log);
            return;
    }
        //add cv
        $rs_cb            = $base->dbQuery("select name,name from location order by name asc");    

        $cblok = "<select name='lokasi[]' id='lokasi[]'><option value=''></option>";
        while(!$rs_cb->EOF)
        {
            $cblok .="<option value='".$rs_cb->fields['name']."'>".$rs_cb->fields['name']."</option>";
            
            $rs_cb->movenext();
        }
        $cblok .="</select>";

    $cek_ptkp = $base->dbGetone("SELECT data FROM configs_rs where confname = 'is_use_ptkp'"); // ptkp

/*      $user_edit_faktur = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'pid_edit_faktur'");
                $arr_user_edit_faktur = explode(',', $user_edit_faktur);

                    if(!in_array($this->S['userdata']->pid, $arr_user_edit_faktur)){
                        $disp_faktur = 'none';
                    }
                    else{*/
                        if($this->get_var('act') == '2'){
                            $disp_faktur = '';
                            $disp_lain = 'none';
                        }
                        else{
                            $disp_faktur = 'none';
                            $disp_lain = '';
                        }
//                  }

                if($this->get_var('act')=='2'){
                        $disp_onclick = "";
                    }
                    else{
                        $disp_onclick = 'onclick="input_faktur(\''.$this->get_var('id').'\',\''.$this->get_var('no_faktur',$rs->fields['other_code']).'\'); "';
                    }
        
        
        $tpl->assign(array(
        
            // munculkan tombol supplier karena memungkinkan untuk edit supplier
            'TIMENOW'                       => date('H:i:s'),
            'ISEDIT'               => ($this->get_var('act')=='2') ? 'yes' : '',
            'EDITSCRIPT'           => ($this->get_var('act')=='2') ? 'document.getElementById("btn_sup").style.display=""; ' : '',
        
            'CMBGUDANGTERIMA'      => $cmbgudang,
            'CURR'                 => "(Rp)",
            'VCURR'                => ($aksi=='2')?$gcid:'1',  
            'VCURR_FMT'            => ($aksi=='2')?$curr_fmt:'Rp',
            'VCURR_RATE'           => ($aksi=='2')?$rs->fields['curr_rate']:'1',
            'VTOTAL_ALL'           => '0',
            'VTOTAL_ALL_CURR'      => '0',
            'VTOT_AFTER_PPN'       => '0', 
            'VDISC_ALL'            => '0', 
            'CEK_PTKP'              => $cek_ptkp, # ptkp - isal
            'ASAL_PO'              => ($this->get_var('asal_bayar')=='1')?"selected='selected'":"",
            'ASAL_TANPA_PO'        => ($this->get_var('asal_bayar')=='2')?"selected='selected'":"",
            'ASAL_KONSINYASI_PO'   => ($this->get_var('asal_bayar')=='3')?"selected='selected'":"",
            'ASAL_KONSINYASI_NONPO'=> ($this->get_var('asal_bayar')=='4')?"selected='selected'":"",
            'ASAL_DONASI'=> ($this->get_var('asal_bayar')=='5')?"selected='selected'":"",
            'VMAKS_BELI'           => $maks_beli,  
            'NO_PO'                => $this->get_var('no_po',$rs->fields['reff_name']),
            'COID'                 => $this->get_var('coid',$rs->fields['coid']),
            'KODE_SUPP'            => $this->get_var('kode_supp',$rs->fields['kode_supp']),
            'NAMA_SUPPLIER'        => $this->get_var('nama_supplier',$rs->fields['nama_supp']),
            'KET'                  => $this->get_var('ket',$rs->fields['description']),
            'NO_FAKTUR'            => $this->get_var('no_faktur',$rs->fields['other_code']),
            'MATERAI'              => $this->get_var('materai',$rs->fields['materai']),
            'ONGKIR'               => $this->get_var('ongkir',$rs->fields['ongkir']),
            'PPN_PERSEN'           => $this->get_var('ppn_persen',0),
            'PPN_RP'               => $this->get_var('ppn_curr',$ppn),
            'ID'                   => $this->get_var('id'),
            'KODE_TERIMA'          => $this->get_var('kode_terima'),
            'ACT'                  => $aksi,
            'VIS_LOG'              => $is_log,
            'TITLE'                => $base->getLang('Penerimaan Bank Darah'),
            'Kode Penerimaan'      => $base->getLang('Kode Penerimaan'),
            'Tanggal Penerimaan'   => $base->getLang('Tanggal Penerimaan'),
            'Nomor Faktur'         => $base->getLang('Nomor Faktur'),
            'Surat Jalan'          => $base->getLang('Surat Jalan'),
            'Tanggal Faktur'       => $base->getLang('Tanggal Faktur'),
            'Petugas Penerima'     => $base->getLang('Petugas Penerima'),
            'Keterangan'           => $base->getLang('Keterangan'),
            'Cara Bayar'           => $base->getLang('Cara Bayar'),
            'Tgl Jatuh Tempo'      => $base->getLang('Tgl Jatuh Tempo'),
            'Asal Barang'          => $base->getLang('Asal Barang'),
            'Nomor PO'             => $base->getLang('Nomor PO'),
            'Nama Supplier'        => $base->getLang('Nama Supplier'),
            'Tambah Barang'        => $base->getLang('Tambah Barang'),
            'Bonus Item'           => $base->getLang('Bonus Item'),  
            'Nama Barang'          => $base->getLang('Nama Barang'),
            'Exp Date'             => $base->getLang('Exp Date'),
            'Jumlah'               => $base->getLang('Jumlah'),
            'Pesan'                => $base->getLang('Pesan'),
            'Sudah_Terima'         => $base->getLang('Sudah'),
            'Terima'               => $base->getLang('Terima'),
            'Proses'               => $base->getLang('Proses'),
            'VPETUGAS'             => $_SESSION['userdata']->real_name,
            'Back'                 => $base->getLang('Back'),
            'Satuan'               => $base->getLang('Satuan'),
            '@ Harga'              => $base->getLang('@ Harga'),
            'Beli'                 => $base->getLang('Beli'),
            'Dasar'                => $base->getLang('Dasar'),
            'Discount'             => $base->getLang('Discount'),
            'No Batch'             => $base->getLang('No Batch'),
            'After Discount'       => $base->getLang('After Discount'),
            'Action'               => $base->getLang('Action'),
            'Sub Total'            => $base->getLang('Sub Total'),
            'VMAX_TOTAL'           => $base->dbGetOne("SELECT g.setup_value FROM global_setup g WHERE g.setup_name='max_receipt_item_price'"),//tuk tanpa PO  
            'VTGL_TERIMA'          => date('d-m-Y'),
            'VTGL_PERMINTAAN'      => date('d-m-Y'),
            'VTGL_JATUH_TEMPO'     => date('d-m-Y'),
            'VTGL_FAKTUR'          => date('d-m-Y'),
            'PRINT_PENERIMAAN'     => $base->getLang('Print Penerimaan'),
            'CANCEL_PENERIMAAN'    => $base->getLang('Cancel Penerimaan'),
            'CHECK_LIST'           => "",
            'DISABLE'              => "",
            //'DISABLE'              => "style='display: none'",
            'READ_ONLY'            => "",
            'OFF'                  => "",
            'SHOWBTN_SAVE'         => "",
            'SHOWBTN_PRINT'        => "style='display: none;'" ,
            'PO_ID'                => "",
            'VDISKON_FINAL'        => "0",
            'POToP'        => '',
            'VTOKO_LAINLAIN'       => '',
            'VDISP_LAIN_LAIN' => 'none',
            'VDISABLE_LAIN_LAIN' => '',         
            'VLOKASI'              => ($is_log=='t')?$cblok:'',//add cv
            'CONFIG_PTKP'          => ($cek_ptkp == 't') ? 10 : 0,
            'CEK_PTKP'              => $cek_ptkp,
        'VNONE_PKP'         => ($cek_ptkp == 't') ? '': 'none',
        'DISP_FAKTUR'   => $disp_faktur,
                'DISP_ONCLICK'  => $disp_onclick,
                'DISP_LAIN' => $disp_lain,
    ));
        
        $kode_terima = $this->get_var('kode_terima');
        if($this->get_var('act')=='2') //sebetulnya jgn ada total sudah terima, lama ... ga ada gunanya (luki)
        {
            $sql = "SELECT a.*,b.*,c.kode_supp,c.nama_supp from bank_darah_terima a,bank_darah_terima_detail b,mst_supplier c 
                    where a.kode_terima=b.kode_terima and a.coid=c.coid 
                    and a.kode_terima='".$kode_terima."'";
            $rs = $base->dbQuery($sql);
            //var_dump($sql);
            $kode_po = $rs->fields['no_po'];
        $kode_gk = $rs->fields['kode_gk'];
            $grn = $rs->fields['kode_terima'];
            $rsbedaharga = $rs->fields['bedaharga'];                

            $tpl->assign(array(
                    'NO_FAKTUR'             => $rs->fields['no_faktur'],
                    'ASAL_PO'               => ($rs->fields['asal_bayar']=='1')?"selected='selected'":"",
                    'ASAL_TANPA_PO'         => ($rs->fields['asal_bayar']=='2')?"selected='selected'":"",
                    'ASAL_KONSINYASI_PO'    => ($rs->fields['asal_bayar']=='3')?"selected='selected'":"",
                    'ASAL_KONSINYASI_NONPO' => ($rs->fields['asal_bayar']=='4')?"selected='selected'":"",
                    'ASAL_DONASI'           => ($rs->fields['asal_bayar']=='5')?"selected='selected'":"",
                    'VTGL_PERMINTAAN'       => date('d-m-Y',strtotime($rs->fields['tgl_permintaan'])),
                    'VTGL_TERIMA'           => date('d-m-Y',strtotime($rs->fields['tgl_terima'])),
                    'VTGL_JATUH_TEMPO'      => date('d-m-Y',strtotime($rs->fields['tgl_jatuh_tempo'])),
                    'POToP'                 => $POToP,
                    'VTGL_FAKTUR'           => date('d-m-Y',strtotime($rs->fields['tgl_faktur'])),
                    'NO_PO'                 => $rs->fields['no_po'],
                    'PO_ID'                 => $rs->fields['po_id'],
                    'VGRN'                  => $grn,
                    'NAMA_SUPPLIER'         => $rs->fields['nama_supp'],
                    'COID'                  => $rs->fields['coid'],
                    'KODE_SUPP'             => $rs->fields['kode_supp'],
                    'KET'                   => $rs->fields['description'],
                    'VPETUGAS'              => $rs->fields['name_real'],
                    //'VCURR_FMT'             => $base->dbGetOne("SELECT fmtcode FROM gl_currency WHERE gcid=".$rs->fields['gcid']),
                    'VCURR'                 => $rs->fields['gcid'],
                    'VCURR_RATE'            => $rs->fields['curr_rate'],
                    'MATERAI'               => $materai,
                    'ONGKIR'               => $ongkir,
                    'PPN_RP'                => $rs->fields['ppn_rp'],
                    'DISABLE'               => "style='display: none;'",
                    'READ_ONLY'             => "readonly='readonly'",
                    'OFF'                   => "disabled=disabled",
                    'SHOWBTN_SAVE'          => "style='display: none;'",
                    'SHOWBTN_PRINT'         => "",
                    'VTOMBOL_UPDATE'    => ($show_tombol==true)?'':'none',
                    //'HIDE'                  => ($rs_cek_hapus->recordCount()>0)?"style='display:none;'":"",
                    // 'HIDE'                  => ($rs_cek_hapus->recordCount()>0)?"style='display:none;'":($rsbedaharga=='t'?"style='display:none;'":""),
                    'VTOKO_LAINLAIN'        => $rs->fields['lain_lain'],
        //            'VDISP_LAIN_LAIN'       => ($rs->fields['asal_bayar']=='2' || $rs->fields['asal_bayar']=='4')?"":"none",
                'VDISP_LAIN_LAIN'       => $display_lain_lain,
                'DISP_CANCEL'           => $disp_cancel,
                'VDISABLE_LAIN_LAIN'    => ($rs->fields['asal_bayar']=='2' || $rs->fields['asal_bayar']=='4')?"readonly=\"readonly\"":""
          
           ));
            $total = 0;
            $total_curr = 0;
            while(!$rs->EOF)
            {     
                $tpl->assignDynamic('row',array(
                            'kode_brg'      => addslashes($rs->fields['kode_brg']),
                            'nama_brg'      => addslashes($rs->fields['nama_brg']),
                            'harga'         => $this->format_money($base,$rs->fields['harga']),
                            'jenis_darah'   => addslashes($rs->fields['jenis_darah']),
                            'no_kantong'    => $rs->fields['no_kantong'],
                            'tgl_aftap'     => date('d-m-Y',strtotime($rs->fields['tgl_aftap'])),
                            'tgl_expired'   => date('d-m-Y',strtotime($rs->fields['tgl_expired'])),
                ));
                $tpl->parseConcatDynamic('row');
                $rs->movenext();
            }            
        }
        else
        {
            $tpl->assign('row','');
        }

        $sql_ruang = "SELECT nama_gudang,kode_gk FROM mst_gudang_darah where is_utama";
        $rs_ruang  = $base->dbQuery($sql_ruang);
        $cmbgudang  = $rs_ruang->getMenu2('kode_gk',$kode_gk,false,false,0,'class="textbox" required');
        
        $tpl->assign(array(
            'Gudang Penerima'       => $base->getLang('Gudang Penerima'),
            'CMBGUDANGTERIMA'       => $cmbgudang,
        ));
        
        $this->tpl = $tpl;
    } /*}}}*/

    function sub_act_terima_bank_darah($base){
        // if ($this->S['userdata']->pid == 1) $base->db->debug=true;
        $kode_brg = $this->get_var('kode_brg');
        $kode_terima = $this->get_var('kode_terima');
        $no_kantong  = $this->get_var('no_kantong');
        $kode_gk     = $this->get_var('kode_gk',1);
        $jum_terima  = $this->get_var('jum_terima',1);
        $tgl_terima  = $this->get_var('tgl_terima');
        $jam         = $this->get_var('jam');
        $harga       = $this->get_var('harga');
        $tgl_aftap   = $this->get_var('tgl_aftap');
        $tgl_exp     = $this->get_var('tgl_exp');
        $jenis_darah = $this->get_var('jenis_darah');
        $nama_brg    = $this->get_var('nama_brg');
        $tgl_permintaan  = $this->get_var('tgl_permintaan');
        $tgl_faktur  = $this->get_var('tgl_faktur');
        $tgl_jatuh_tempo  = $this->get_var('tgl_jatuh_tempo');
        $no_faktur  = $this->get_var('no_faktur');
        $coid  = $this->get_var('coid');

				if ($kode_terima != '') {
					$cek_usage = $base->dbGetOne("SELECT TRUE FROM bank_darah_stok a WHERE a.vol < 0
						AND a.no_kantong IN (SELECT x.no_kantong FROM bank_darah_terima_detail x WHERE x.kode_terima = '{$kode_terima}') LIMIT 1");
					if ($cek_usage == 't') {
						die('<script>
							alert(\'Penerimaan gagal diedit karena darah sudah digunakan!\');
							window.history.back(-1);
						</script>');
					}
				}

        // echo $no_kantong;

        $base->db->beginTrans();

        $generate = $base->dbgetone("SELECT nextval('bank_darah_terima_bdtid_seq')");
        if($generate==1){
            $no_generate = '00001';
        }else{
            $no_generate = str_pad($generate+1,5,'0',STR_PAD_LEFT);
        }
        // $kode_terima = 'GRN/'.$kode_terima.''.str_replace('-', '', $tgl_terima).''.str_replace(':', '', $jam);
        if($kode_terima!=''){
            $kode_terima = $kode_terima;
        }else{
            $kode_terima = 'GRN-'.$kode_terima.''.str_replace('-', '', $tgl_terima).'-'.$no_generate;
        }
        # start insert ke table penerimaan - isal [15 april 2021]
        $cek_terima = $base->dbGetone("SELECT count(bdtid) from bank_darah_terima where kode_gk=".$kode_gk." and kode_terima='".$kode_terima."'");
            $rec_terima = array();
            if($cek_terima < 1){
                $rec_terima['kode_terima']  = $kode_terima;
                $rec_terima['kode_gk']      = $kode_gk;
                $rec_terima['tgl_permintaan']  = $tgl_permintaan;
                $rec_terima['tgl_faktur']      = $tgl_faktur;
                $rec_terima['tgl_jatuh_tempo'] = $tgl_jatuh_tempo;
                $rec_terima['no_faktur']    = $no_faktur;
                $rec_terima['coid']         = $coid;
                $rec_terima['tgl_terima']   = $tgl_terima.' '.$jam;
                $rec_terima['create_id']    = $this->S['userdata']->pid;
                $rec_terima['create_time']  = 'now()';

                $sql  = "SELECT * FROM bank_darah_terima WHERE 1=2";
                $rs   = $base->dbQuery($sql);
                $sqli = $base->db->getInsertSQL($rs,$rec_terima);
                $ok   = $base->dbQuery($sqli);

            }else{
                $rec_terima['kode_terima']  = $kode_terima;
                $rec_terima['kode_gk']      = $kode_gk;
                $rec_terima['tgl_permintaan']  = $tgl_permintaan;
                $rec_terima['tgl_faktur']      = $tgl_faktur;
                $rec_terima['tgl_jatuh_tempo'] = $tgl_jatuh_tempo;
                $rec_terima['no_faktur']    = $no_faktur;
                $rec_terima['coid']         = $coid;
                $rec_terima['tgl_terima']   = $tgl_terima.' '.$jam;
                $rec_terima['modify_id']    = $this->S['userdata']->pid;
                $rec_terima['modify_time']  = 'now()';

                $sql  = "SELECT * FROM bank_darah_terima WHERE kode_terima='".$kode_terima."'";
                $rs   = $base->dbQuery($sql);
                $sqli = $base->db->getUpdateSQL($rs,$rec_terima);
                $ok   = $base->dbQuery($sqli);

                $ok = $base->dbQuery("INSERT INTO bank_darah_terima_detail_backup SELECT *,'".$this->S['userdata']->pid."' as user_cancel,'now()' as waktu_cancel,2 as status FROM bank_darah_terima_detail WHERE kode_terima='".$kode_terima."'");
                $ok = $base->dbQuery("DELETE FROM bank_darah_terima_detail WHERE kode_terima='".$kode_terima."'");

                $ok = $base->dbQuery("INSERT INTO bank_darah_stok_backup SELECT *,'".$this->S['userdata']->pid."' as user_cancel,'now()' as waktu_cancel FROM bank_darah_stok WHERE reff_id = '".$kode_terima."'");
                $ok = $base->dbQuery("DELETE FROM bank_darah_stok WHERE reff_id='".$kode_terima."'");
            }
        # end insert ke table penerimaan - isal [15 april 2021]

        foreach ($no_kantong as $key => $value) {
            $estimasi_harga = str_replace('.','',$harga[$key]);
//        myPrint_r($no_kantong[$key]);
        $id_kantong = $no_kantong[$key];          
            $kd_brg  = $kode_brg[$key];
            $nm_brg  = $nama_brg[$key];
            $jns_darah  = $jenis_darah[$key];
            $tg_aftap  = $tgl_aftap[$key];
            $tg_exp  = $tgl_exp[$key];
            $vol     = 1;

            # start insert ke table stok - isal 
            $cek_item = $base->dbGetone("SELECT count(bdsid) from bank_darah_stok where kode_gk=".$kode_gk." AND reff_id='".$kode_terima."' AND no_kantong='".$id_kantong."' and kode_brg='".$kd_brg."' and tipe_transaksi=1");

            $rec_stok = array();
            if($cek_item == 0){
                $rec_stok['trans_date']      = $tgl_terima;
                $rec_stok['no_kantong']      = $id_kantong;
                $rec_stok['kode_brg']        = $kd_brg;
                $rec_stok['kode_gk']         = $kode_gk;
                $rec_stok['vol']             = $vol;
                $rec_stok['reff_id']         = $kode_terima;                
                $rec_stok['tipe_transaksi']  = 1; # tipe transaksi penerimaan

                $sql  = "SELECT * FROM bank_darah_stok WHERE 1=2";
                $rs   = $base->dbQuery($sql);
                $sqli = $base->db->getInsertSQL($rs,$rec_stok);
                $ok   = $base->dbQuery($sqli);
            }else{
                $rec_stok['trans_date']      = $tgl_terima;
                $rec_stok['no_kantong']      = $id_kantong;
                $rec_stok['kode_brg']        = $kd_brg;
                $rec_stok['kode_gk']         = $kode_gk;
                $rec_stok['vol']             = $vol;
                $rec_stok['reff_id']         = $kode_terima;                
                $rec_stok['tipe_transaksi']  = 1; # tipe transaksi penerimaan

                $sql  = "SELECT * FROM bank_darah_stok WHERE kode_gk=".$kode_gk." AND reff_id='".$kode_terima."' AND no_kantong='".$id_kantong."' and kode_brg='".$kd_brg."' and tipe_transaksi=1";
                $rs   = $base->dbQuery($sql);
                $sqli = $base->db->getUpdateSQL($rs,$rec_stok);
                $ok   = $base->dbQuery($sqli);
            }            

                # start insert ke table detail penerimaan - isal       
                    $rec_terima_detail = array();
                    
                    $rec_terima_detail['no_kantong']  = $id_kantong;
                    $rec_terima_detail['kode_terima'] = $kode_terima;
                    $rec_terima_detail['kode_brg']    = $kd_brg;
                    $rec_terima_detail['nama_brg']    = $nm_brg;
                    $rec_terima_detail['jenis_darah'] = $jns_darah;
                    $rec_terima_detail['kode_gk']     = $kode_gk;
                    $rec_terima_detail['vol']         = $vol;
                    $rec_terima_detail['harga']       = $estimasi_harga;
                    $rec_terima_detail['tgl_aftap']   = $tg_aftap;
                    $rec_terima_detail['tgl_expired'] = $tg_exp;
                    $rec_terima_detail['create_id']   = $this->S['userdata']->pid;
                    $rec_terima_detail['create_time'] = 'now()';

                    $sql  = "SELECT * FROM bank_darah_terima_detail WHERE 1=2";
                    $rs   = $base->dbQuery($sql);
                    $sqli = $base->db->getInsertSQL($rs,$rec_terima_detail);
                    $ok   = $base->dbQuery($sqli);                
                # end insert ke table detail penerimaan - isal            
        }

        /*-----------------DEBUG-----------------*/
        if($base->db->debug)
        {
                $base->db->rollBackTrans();
                die('DEBUG');
        }
        /*-----------------DEBUG-----------------*/

        if($ok)
        {
                $base->db->CommitTrans();
                $error_msg = 'Data telah disimpan.';
        }
        else
        {
                $base->db->rollBackTrans();
                $error_msg = 'Data GAGAL disimpan.';
        }

        die("<script>alert('".$error_msg."');window.location.replace('index.php?mod=bank_darah&cmd=list_penerimaan&');</script>");

    }

    function sub_pilih_item($base) /*{{{*/
    {
        $tpl = $base->_get_tpl('bank_darah/pilih_item.html');
        $tpl->defineDynamicBlock('row');
        
        //$base->db->debug = true;   
        $key_search  = $this->get_var('key_search');
        $addJOIN     = '';
        $addJOIN2    = '';
            
   
        $tpl->assign(array(
            'Title'         => $base->getLang('List Items'),
            'Jenis Items'   => $base->getLang('Jenis Items'),
            'Cari Item'     => $base->getLang('Cari Item'),
            'CARI'          => $base->getLang('CARI'),
            'Nama Item'     => $base->getLang('Nama Item'),
            'Satuan'        => $base->getLang('Satuan'),
            'No Batch'      => $base->getLang('No Batch'),
            'Di Pesan'      => $base->getLang('Di Pesan'),
            'Sudah diterima'=> $base->getLang('Sudah diterima'),
            'Belum Diterima'=> $base->getLang('Belum diterima'),
            'Harga Beli'    => $base->getLang('Estimasi Harga'),
            'Kode Item'     => $base->getLang('Kode Item'),    
            'Tutup'         => $base->getLang('Tutup'),
            'VKEY'          => $key_search,
            'VASAL_BRG'     => $asal_barang,
            'VIS_LOG'       => $is_log,
            'VNO_PO'        => $this->get_var('no_po'),
            'VKONSINYASI'   => $konsinyasi,
            'PREVNEXT'      => ''
        ));

        if($key_search!=''){
            $addsql = "AND (upper(a.kode_brg) like '%".strtoupper($key_search)."%' OR upper(a.nama_brg) like '%".strtoupper($key_search)."%')";
        }
        
        
        $sql="SELECT a.*,b.nama_jenis FROM mst_darah a,mst_jenis_darah b WHERE a.kode_jenis=b.kode_jenis $addsql";
        
        //echo $sql;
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
        
        if($rs->EOF)
        {
            $tpl->assign('row','<tr><td colspan="6">Data tidak ditemukan</td></tr>');
        }
            
        
        $no=1*$arr['row']*$base->kcfg['maxnum'];
        $id=0;
        while((!$rs->EOF))
        {
            $no++;
            if($rs->fields['rhesus']=='t'){
                $rhesus = '+';
            }else{
                $rhesus = '-';
            }
            $tpl->assignDynamic('row',array(
                    'VNO'         => $no,
                    'VID'         => $id++,  
                    'VJENIS_DARAH'=> $rs->fields['nama_jenis'],
                    'VKODE_BRG'   => $rs->fields['kode_brg'],
                    'VCOA_INV'    => $rs->fields['coa_inv'],
                    'VITEM'       => $rs->fields['nama_brg'].' Gol '.$rs->fields['gol_darah'].' '.$rhesus,
                    'VSATUAN'     => $rs->fields['satuan'],
                    'VHARGA'      => $this->format_money($base,$rs->fields['harga']),                   
            ));
            
            $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }
    
        $this->tpl = $tpl;
    } /*}}}*/

    function sub_pilih_supplier($base) /*{{{*/
    {
        // if($_SESSION['userdata']->pid=='1') $base->db->debug=true;   

        $tpl = $base->_get_tpl('farmasi_penerimaan_supplier_rev.html');
        $tpl->defineDynamicBlock('row');
        $tpl->defineDynamicBlock('row2');
        
        $nama_supplier = $this->get_var('nama_supplier');
        $kode_supplier = $this->get_var('kode_supplier');
        $no_po         = $this->get_var('no_po');
        $tgl_po        = $this->get_var('tgl_po');
        $nama_item     = $this->get_var('nama_item');
        $tp            = $this->get_var('tp');
        $konsinyasi    = $this->get_var('konsinyasi');
        $is_log        = $this->get_var('is_log');
        if ($is_log == 't') {
          $is_medis = 'f';
        }else{
          $is_medis = 't';
        }
        
        //if($_SESSION['userdata']->pid=='1')
        $tpl->assign(array(
            'Cari Data Supplier' => $base->getLang('Cari Data Supplier'),
            'Nama Supplier'      => $base->getLang('Nama Supplier'),
            'Nama Item'          => $base->getLang('Nama Item'),
            'CARI'               => $base->getLang('Cari'),
            'Kode Supplier'      => $base->getLang('Kode Supplier'),
            'Supplier'           => $base->getLang('Supplier'),
            'Alamat'             => $base->getLang('Alamat'),
            'Kota'               => $base->getLang('Kota'),
            'Kode Pos'           => $base->getLang('Kode Pos'),
            'Telepon'            => $base->getLang('Telepon'),
            'Kontak Person'      => $base->getLang('Kontak Person'),
            'Hp'                 => $base->getLang('Hp'),
            'Keterangan'         => $base->getLang('Keterangan'),
            'Total'              => $base->getLang('Jumlah dipesan'),
            'Cari Data PO'       => $base->getLang('Cari Data PO'),
            'No PO'              => $base->getLang('No PO'),
            'Tanggal PO'         => $base->getLang('Tanggal PO'),
            'Kode PO'            => $base->getLang('Kode PO'),
            'VNO_PO'             => $no_po,
            'VTGL_PO'            => $tgl_po,
            'VNAMA_SUPPLIER'     => $nama_supplier,
            'TP'                 => $tp,
            'VKONSINYASI'        => $konsinyasi,
            'VIS_LOG'            => $is_log,
            'VKODE_SUPPLIER'     => $kode_supplier,
            'VNAMA_ITEM'         => $nama_item,
        ));
      
        if($tp=="supplier")
        {
            $tpl->assign(array(
                'DISPLAY_PO'        => 'none',
                'DISPLAY_SUPPLIER'  => '',              
            ));
            $sql="SELECT *, '1' AS gcid, 'Rp' AS fmtcode, '1' AS curr_rate from mst_supplier WHERE COALESCE(is_aktif,'f') = 't' AND asal_donor is not null AND is_medis = '".$is_medis."' AND lower(kode_supp) like '%%".strtolower($kode_supplier)."%%' and lower(nama_supp) like '%%".strtolower($nama_supplier)."%%' order by nama_supp";
            
            if(!empty($this->P))    $arr=$this->P;
            else if(!empty($this->Q))   $arr=$this->Q;
            foreach($arr as $k => $v){
                            if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
                }
            $link .= $add_link;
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
                $tpl->assign('row',"<tr><td colspan='10'>Data tidak ditemukan</td></tr>");
            }
            $no=1*$arr['row']*$maxnum;
            $det=0;
            $i=1;
            
            while(!$rs->EOF)
            {
                if($rs->fields['stok_all']=="")$rs->fields['stok_all']=0;
                if($rs->fields['avail']=="")$rs->fields['avail']=0;
                $pilih='<input class="btn btn-primary" type="button" id="pilih" value="Pilih">';
                $coa_name = $base->dbGetOne("SELECT coaname FROM gl_coa where coaid=".$rs->fields['coaid_ap']);
                $tpl->assignDynamic('row',array(
                    'VNO'            => $i++,
                    'VCOID'          => $rs->fields['coid'],
                    'VKODE_SUPP'     => $rs->fields['kode_supp'],   
                    'VNAMA_SUPPLIER' => $rs->fields['nama_supp'],
                    'VALAMAT'        => $rs->fields['alamat_supp'],
                    'VKOTA'          => $rs->fields['kota_supp'],
                    'VKODE_POS'      => $rs->fields['kode_pos'],
                    'VKONTAK_PERSON' => $rs->fields['kontak_person'],
                    'VTELEPON'       => $rs->fields['tlp'],
                    'VHP'            => $rs->fields['hp'],
                    'VKETERANGAN'    => $rs->fields['ket'],
                    'VCOA'           => '<br><p1 style="color:red"> [ '.$coa_name.' ] </p1>',
                    'PILIH'          => $pilih
                ));
                $tpl->parseConcatDynamic('row');
                $rs->movenext();
            }
        }
        $this->tpl = $tpl;
    } /*}}}*/

    function sub_cancel_penerimaan($base){
        // if($this->S['userdata']->pid==1)$base->db->debug=true;
        $kode_terima = $this->get_var('kode_terima');

        $cek_pergerakan = $base->dbGetOne("SELECT count(a.kode_terima) FROM bank_darah_terima_detail a,bank_darah_pemberian b WHERE a.no_kantong=b.no_kantong AND b.is_retur is not true AND a.kode_terima ='".$kode_terima."'");

        if($cek_pergerakan > 0){
            die("<script>alert('Cancel Penerimaan Gagal, Sudah Ada Pemberian Darah !');window.close();</script>");
        }


        $base->db->beginTrans();

        # start hapus tabel stok bank darah - isal
        $ok = $base->dbQuery("INSERT INTO bank_darah_stok_backup SELECT *,'".$this->S['userdata']->pid."' as user_cancel,'now()' as waktu_cancel FROM bank_darah_stok WHERE reff_id='".$kode_terima."'");
        $ok = $base->dbQuery("DELETE FROM bank_darah_stok WHERE reff_id='".$kode_terima."'");
        # end hapus tabel stok bank darah - isal

        # start hapus tabel penerimaan bank darah - isal
        $ok = $base->dbQuery("INSERT INTO bank_darah_terima_backup SELECT *,'".$this->S['userdata']->pid."' as user_cancel,'now()' as waktu_cancel FROM bank_darah_terima WHERE kode_terima='".$kode_terima."'");
        $ok = $base->dbQuery("DELETE FROM bank_darah_terima WHERE kode_terima='".$kode_terima."'");

        $ok = $base->dbQuery("INSERT INTO bank_darah_terima_detail_backup SELECT *,'".$this->S['userdata']->pid."' as user_cancel,'now()' as waktu_cancel, 1 as status FROM bank_darah_terima_detail WHERE kode_terima='".$kode_terima."'");
        $ok = $base->dbQuery("DELETE FROM bank_darah_terima_detail WHERE kode_terima='".$kode_terima."'");
        # end hapus tabel penerimaan bank darah - isal

        // echo $kode_terima;
        /*-----------------DEBUG-----------------*/
        if($base->db->debug)
        {
                $base->db->rollBackTrans();
                die('DEBUG');
        }
        /*-----------------DEBUG-----------------*/

        if($ok)
        {
                $base->db->CommitTrans();
                $error_msg = 'Data telah disimpan.';
        }
        else
        {
                $base->db->rollBackTrans();
                $error_msg = 'Data GAGAL disimpan.';
        }

        die("<script>alert('".$error_msg."');window.opener.location.reload();window.close();</script>");
    }

    function sub_print_penerimaan($base){
        $tpl = $base->_get_tpl('bank_darah/print_penerimaan.html');

        $dp = new dateparse;
        $tpl->defineDynamicBlock('row');
        $kode_terima = $this->get_var('kode_terima');
        $is_rekap = $this->get_var('is_rekap','t');
        // $base->db->debug=true;
        
        $this->info_rs($base,$tpl);
        $sql = "SELECT a.tgl_terima,d.kode_terima,d.nama_brg,d.jenis_darah,'BANK DARAH' as nama,get_name(a.create_id) as user_input ,d.no_kantong,d.harga
                ,a.no_faktur,a.tgl_faktur,a.tgl_jatuh_tempo,a.tgl_permintaan,c.nama_supp
                    FROM bank_darah_terima a,bank_darah_terima_detail d,mst_darah b,mst_supplier c
                    WHERE a.kode_terima=d.kode_terima AND d.kode_brg=b.kode_brg AND a.coid=c.coid
                    AND d.kode_terima='".$kode_terima."'
                    GROUP BY a.tgl_terima,d.nama_brg,a.create_id,d.kode_terima,d.jenis_darah ,d.no_kantong,d.harga,a.no_faktur,a.tgl_faktur,a.tgl_jatuh_tempo,a.tgl_permintaan,c.nama_supp
                    ORDER BY a.tgl_terima DESC,d.kode_terima ASC ,d.no_kantong";
        $rs  = $base->dbQuery($sql);

        $tpl->assign(array(
            'SURAT TERIMA BARANG' => $base->getLang('TANDA TERIMA BARANG'),
            'Kode Penerimaan'     => $base->getLang('Kode Penerimaan'),
            'Tanggal Terima'      => $base->getLang('Tanggal Terima'),

            'VTGL_TERIMA'         => $dp->dbtstamp2stringina($rs->fields['tgl_terima']),
            'VKODE_TERIMA'        => $rs->fields['kode_terima'],
            'VNO_FAKTUR'          => $rs->fields['no_faktur'],
            'VTGL_FAKTUR'         => $dp->dbtstamp2stringina($rs->fields['tgl_faktur']),
            'VTGL_PERMINTAAN'     => $dp->dbtstamp2stringina($rs->fields['tgl_permintaan']),
            'VTGL_JATUH_TEMPO'    => $dp->dbtstamp2stringina($rs->fields['tgl_jatuh_tempo']),
            'VNAMA_SUPP'          => $rs->fields['nama_supp'],
            // 'DISP_REKAP'          => $is_rekap =='f' ? '' : 'none',
            // 'DISP_DETAIL'          => $is_rekap =='t' ? '' : 'none',
        ));

        $kode_terima = '';
        $no = 1;
        if($rs->EOF){
            $tpl->assign('row', '<tr><td align="center" colspan="4">Data Tidak Ditemukan</td></tr>');
        }
        while (!$rs->EOF){

            $tpl->assignDynamic('row',array(
                'vno'            => $no++,
                'vtgl_terima'    => $rs->fields['user_input'].'<br><p1 style="color:red"> [ '.$rs->fields['tgl_terima'].' ]',
                'vkode_terima'   => $rs->fields['kode_terima'],
                'vno_kantong'    => $rs->fields['no_kantong'],
                'vnama_item'     => $rs->fields['nama_brg'],
                'vnama_ruangan'  => $rs->fields['nama'],
                'vjenis_darah'   => $rs->fields['jenis_darah'],
                'vqty'           => $rs->fields['qty'],
                'vharga'         => $this->format_money($base,$rs->fields['harga']),
                // 'DISP_REKAP'          => $is_rekap =='f' ? '' : 'none',
            ));
            
            $kode_terima = $rs->fields['kode_terima'];
            $tot_harga  += $rs->fields['harga'];

            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
        }    

        $tpl->assign(array(
            'VTOT_HARGA'    => $this->format_money($base,$tot_harga),
        ));

        $this->tpl = $tpl;
    }

    function sub_add_pemberian_darah($base){
        $tpl = $base->_get_tpl('bank_darah/add_pemberian_darah.html');
        $id  = $this->get_var('id');
        $act = $this->get_var('act');
        $dp  = new dateparse;
        $tpl->defineDynamicBlock('row');

        $sql = "SELECT a.*,
                    (SELECT nama FROM list_dokter_perawat WHERE pid = a.doctor_id) AS name_doctor 
                    , r.pid, r.no_reg as regnum, r.regpid,b.nama_jenis,get_name(r.pid) as nama,get_name(a.user_sampling) as nama_sampling
                    , p.date_birth, p.addr_str1 as alamat
										, r.is_discharged
               FROM bank_darah_order a
              INNER JOIN regpatient r ON r.regpid=a.regpid
              INNER JOIN person p ON p.pid=r.pid
              INNER JOIN mst_jenis_darah b ON b.kode_jenis=a.jenis_darah
               WHERE a.bdid=".$id."
               ORDER BY a.tgl_order";
        $rs = $base->dbQuery($sql);

        $tot_pemberian = $base->dbGetone("SELECT count(bdid) from bank_darah_pemberian where bdid='".$id."' AND is_retur is not true");
        $tot_sisa = $tot_pemberian - $rs->fields['jumlah'];

        $tester_id = $rs->fields['tester_id'] !='' ? $rs->fields['tester_id'] : '-853';
        $sql_dok = "SELECT nama, pid FROM list_dokter ORDER BY nama ASC";
        $rs_dok  = $base->dbQuery($sql_dok);
        $cb_dok  = $rs_dok->getMenu2('tester_id',$tester_id,true,false,0,'class="textbox" id="tester_id" required="required"');

        $gol_darah = $rs->fields['gol_darah'];
        // $sql_gol = "SELECT gol_darah, kode_gol FROM mst_gol_darah ORDER BY gol_darah ASC";
				$sql_gol = "(SELECT gol_darah, kode_gol FROM mst_gol_darah ORDER BY gol_darah ASC) UNION ALL
									SELECT 'Lain-lain' as gol_darah, '' kode_gol";
        $rs_gol  = $base->dbQuery($sql_gol);
        $cb_gol  = $rs_gol->getMenu2('gol_darah_order',$gol_darah,false,false,0,'class="textbox" id="gol_darah_order"');

				$incompatible_stat = array(
					'Mayor +1',
					'Mayor +2',
					'Mayor +3',
					'Mayor +4',
					'Minor +1',
					'Minor +2',
					'Minor +3',
					'Minor +4',
					'A/C +',
					'A/C -',
					'DTC +',
					'DTC -',
				);
				$sql_is = "SELECT NULL, NULL UNION ALL ";
				foreach ($incompatible_stat as $stat) {
					$sql_is .= "SELECT '{$stat}', '{$stat}' UNION ALL ";
				}
				$sql_is = trim($sql_is, 'UNION ALL');
        $rs_is  = $base->dbQuery($sql_is);
        $cb_is  = $rs_is->getMenu2('incompatible_stat', null, false, false, 0, 'class="textbox" id="incompatible_stat"');

        $tpl->assign(array(
            'VNAMA'             => $rs->fields['nama'],
            'VNO_RM'            => $this->get_medical_record_id($rs->fields['pid']),
            'VTGL_LAHIR'        => $dp->dbtstamp2stringina($rs->fields['date_birth']),
            'VALAMAT'           => $rs->fields['alamat'],
            'VJENIS_DARAH'      => $rs->fields['nama_jenis'],
            'VGOL_DARAH'        => $rs->fields['gol_darah'],
            'VRHESUS'           => $rs->fields['rhesus']=='t' ? 'Positif' : 'Negatif',
            'VTGL_ORDER'        => $dp->dbtstamp2stringina($rs->fields['tgl_order']),
            'VTGL_DIPERLUKAN'   => $dp->dbtstamp2stringina($rs->fields['tgl_diperlukan']),
            'VDOKTER'           => $rs->fields['name_doctor'],
            'VKET'              => $rs->fields['keterangan'],
            'VJML'              => $rs->fields['jumlah'],
            'VOL'               => $rs->fields['vol'],
            'VTRANFUSI'         => $rs->fields['transfusi_sebelum']=='t' ? 'Pernah' : 'Belum Pernah', 
            'VKADAR'            => $rs->fields['kadar_hb'],
            'VGEJALA'           => $rs->fields['gejala'],
            'VINDIKASI'         => $rs->fields['indikasi_transfusi']=='t' ? 'Ya' : 'Tidak Pernah',
            'VDIAGNOSA'         => $rs->fields['darah_diagnosa_klinik'],
            'VTGL_TRANFUSI'     => $dp->dbtstamp2stringina($rs->fields['tgl_transfusi_sebelum']),
	    'VKADAR_TROMBOSIT'  => $rs->fields['kadar_trombosit'],
	    'VKET_SAMPLING'     => $rs->fields['nama_sampling'],
	    'VTRANSFUSI'	=> $rs->fields['transfusi_ke'],
            'BDID'              => $id,
            'VTOT_BERI'         => $tot_pemberian,
            'VTOT_SISA'         => $tot_pemberian > 0 ? str_replace('-','',$tot_sisa)  : $rs->fields['jumlah'],
            'DISP_EDIT'         => ($act==2 && $tot_pemberian > 0) || ($rs->fields['is_discharged']=='t') ? 'none' : '',

            'CB_DOK'            => $cb_dok,
            'CB_GOL'            => $cb_gol,
            'CB_IS'             => $cb_is,
            'CHK_RHESUS'        => $rs->fields['rhesus']=='t' ? 'checked="checked"' : '',
            'CHK_RHESUS2'       => $rs->fields['rhesus']!='t' ? 'checked="checked"' : '',
            'DISP_TOMBOL'       => $tot_sisa <> 0 ? '' : 'none',
						'DISP_ADMIN'				=> ($this->S['userdata']->pid == 1) ? '' : 'none',
        ));

            $sql = "SELECT a.bdpid, a.no_kantong,a.hasil,a.incompatible_stat,a.keterangan,a.tgl_pengambilan,b.*,c.nama_jenis 
                    FROM bank_darah_pemberian a,mst_darah b,mst_jenis_darah c
                    WHERE a.kode_brg=b.kode_brg and  b.kode_jenis=c.kode_jenis
                    AND a.bdid=$id and a.is_retur is not true
                    ORDER BY bdpid ASC";
            $rs = $base->dbQuery($sql);

            if($rs->EOF)
            {
                $tpl->assign('row','<tr><td colspan="6">Data tidak ditemukan</td></tr>');
            }
        if($act==2){

            while((!$rs->EOF))
            {
                $no++;
                if($rs->fields['rhesus']=='t'){
                    $rhesus = '+';
                }else{
                    $rhesus = '-';
                }
                $tpl->assignDynamic('row',array(
                        'VNO'         => $no,
                        'VID'         => $id++,  
                        'VBDPID' 			=> $rs->fields['bdpid'],
                        'VJENIS_DARAH'=> $rs->fields['nama_jenis'],
                        'VKODE_BRG'   => $rs->fields['kode_brg'],
                        'VNO_KANTONG' => $rs->fields['no_kantong'],
                        'VITEM'       => $rs->fields['nama_brg'],
                        'VGOL_DARAH'  => $rs->fields['gol_darah'],
                        'VRHESUS'     => $rhesus,
                        'VTGL_AMBIL'  => $rs->fields['tgl_pengambilan'],
                        'VHASIL'      => $rs->fields['hasil'],                   
                        'VINCOMPATIBLE_STAT' => $rs->fields['incompatible_stat'],
                        'VKETERANGAN' => $rs->fields['keterangan'],                   
                ));
                
                $tpl->parseConcatDynamic('row');
                $rs->movenext();
            }
        }

        $this->tpl = $tpl;
    }

    function sub_pilih_penerimaan($base) /*{{{*/
    {
        $tpl = $base->_get_tpl('bank_darah/pilih_penerimaan.html');
        $tpl->defineDynamicBlock('row');
        
        // $base->db->debug = true;   
        $key_search  = $this->get_var('key_search');
        $no_kantong  = $this->get_var('no_kantong');
        $addJOIN     = '';
        $addJOIN2    = '';
            
   
        $tpl->assign(array(
            'Title'         => $base->getLang('List Items'),
            'Jenis Items'   => $base->getLang('Jenis Items'),
            'Cari Item'     => $base->getLang('Cari Item'),
            'CARI'          => $base->getLang('CARI'),
            'Nama Item'     => $base->getLang('Nama Item'),
            'Satuan'        => $base->getLang('Satuan'),
            'No Batch'      => $base->getLang('No Batch'),
            'Di Pesan'      => $base->getLang('Di Pesan'),
            'Sudah diterima'=> $base->getLang('Sudah diterima'),
            'Belum Diterima'=> $base->getLang('Belum diterima'),
            'Harga Beli'    => $base->getLang('Estimasi Harga'),
            'Kode Item'     => $base->getLang('Kode Item'),    
            'Tutup'         => $base->getLang('Tutup'),
            'VKEY'          => $key_search,
            'VNO_KANTONG'   => $no_kantong,
            'VASAL_BRG'     => $asal_barang,
            'VIS_LOG'       => $is_log,
            'VNO_PO'        => $this->get_var('no_po'),
            'VKONSINYASI'   => $konsinyasi,
            'PREVNEXT'      => ''
        ));

        if($key_search!=''){
            $addsql = "AND (upper(a.kode_brg) like '%".strtoupper($key_search)."%' OR upper(a.nama_brg) like '%".strtoupper($key_search)."%')";
        }

        if($no_kantong!=''){
            $addsql .= "AND (upper(b.no_kantong) like '%".strtoupper($no_kantong)."%')";
        }
        
        
        $sql="SELECT a.kode_brg,a.nama_brg,a.gol_darah,a.rhesus,b.jenis_darah,b.no_kantong 
              FROM mst_darah a
              INNER JOIN bank_darah_terima_detail b ON a.kode_brg=b.kode_brg
            /*LEFT JOIN bank_darah_pemberian c ON  c.kode_brg=b.kode_brg and c.no_kantong=b.no_kantong*/
              WHERE b.hasil is null AND b.is_retur is not true  $addsql";
        $rs  = $base->dbQuery($sql);
        // echo $sql;
        /*if(!empty($this->P))    $arr=$this->P;
        else if(!empty($this->Q))   $arr=$this->Q;
        foreach($arr as $k => $v){
                if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
        }
        $link .= $add_link;
        global $QUERY_STRING;
        $QUERY_STRING = $link;
        if ($this->get_var('xls') == 'yes')
        {
            $rs  = $base->dbQuery($sql);
            #echo 'xls==>'.$sql;
            }
        else
        {
            #echo 'bukan xls==>'.$sql;
            $p = new TeraNavbar($base,'row');
            $p->show_page_num = false;
            $maxnum = 30;
            $rs = $p->Execute($sql,$maxnum,$maxnum);
            $l = "";
            $links = $p->getlinks("all", "on");
            for ($y = 0; $y < count($links); $y++)
            {
                $l .= $links[$y] . "&nbsp;&nbsp;";
            }
            $tpl->assign('PREVNEXT',$l);
        }


        if($rs->EOF)
        {
            $tpl->assign('row','<tr><td align="left" colspan="8">Tidak ada data</td></tr>');
        }

        $no=1*$arr['row']*30;*/
        $id=0;
        if($rs->EOF){
            $tpl->assign('row', '<tr><td align="center" colspan="8">Data Tidak Ditemukan</td></tr>');
        }
        while((!$rs->EOF))
        {
            $no++;
            if($rs->fields['rhesus']=='t'){
                $rhesus = '+';
            }else{
                $rhesus = '-';
            }
            $tpl->assignDynamic('row',array(
                    'VNO'         => $no,
                    'VID'         => $id++,  
                    'VJENIS_DARAH'=> $rs->fields['jenis_darah'],
                    'VKODE_BRG'   => $rs->fields['kode_brg'],
                    'VNO_KANTONG' => $rs->fields['no_kantong'],
                    'VITEM'       => $rs->fields['nama_brg'],
                    'VGOL_DARAH'  => $rs->fields['gol_darah'],
                    'VRHESUS'     => $rhesus,
                    'VHARGA'      => $this->format_money($base,$rs->fields['harga']),                   
            ));
            
            $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }
    
        $this->tpl = $tpl;
    } /*}}}*/

    function sub_act_pemberian_darah($base){
        // if($this->S['userdata']->pid==1)$base->db->debug=true;
        $kode_brg         = $this->get_var('kode_brg');
        $kode_pemberian   = $this->get_var('kode_pemberian');
        $no_kantong       = $this->get_var('no_kantong');
        $kode_gk          = $this->get_var('kode_gk',1);
        $tgl_pengambilan  = $this->get_var('tgl_pengambilan');
        $hasil            = $this->get_var('hasil',1);
				$incompatible_stat= $this->get_var('incompatible_stat');
        $keterangan       = $this->get_var('keterangan');
        $tgl_now          = date('Y-m-d');
        $bdid             = $this->get_var('bdid');
        $tester_id        = $this->get_var('tester_id');
        $gol_darah        = $this->get_var('gol_darah_order');
        $rhesus_order     = $this->get_var('rhesus_order');
        $jml_ktg          = $this->get_var('jml_ktg');
	$volume          = $this->get_var('volume');
	$rs_reg = $base->dbQuery("SELECT a.pid, a.regpid,a.current_dept_nr as did,a.fgid from regpatient a,bank_darah_order b where a.regpid=b.regpid and b.bdid=".$bdid);

	$no_kantong_trimmed = array_map('trim', $no_kantong);
	$kode_brg_filter = "'" . implode("', '", $kode_brg) . "'";
	$no_kantong_filter = "'" . implode("', '", $no_kantong_trimmed) . "'";
	$check_stock = $base->dbGetOne("SELECT SUM(vol) FROM bank_darah_stok WHERE kode_brg IN ($kode_brg_filter) AND no_kantong IN ($no_kantong_filter) AND kode_gk = $kode_gk");
	if($check_stock <= 0){
		die('<script language="JavaScript">alert(\'Stok dengan kode '.$kode.', no kantong '.$no_kantong.' tidak mencukup.\');history.back(-1);</script>');
	}

        $base->db->beginTrans();

        $ok = $base->dbQuery("UPDATE bank_darah_order SET tester_id='".$tester_id."',gol_darah='".$gol_darah."',rhesus='".$rhesus_order."',jumlah='".$jml_ktg."',vol='".$volume."' where bdid=".$bdid);

        $generate = $base->dbgetone("SELECT nextval('bank_darah_pemberian_bdpid_seq')");
        if($generate==1){
            $no_generate = '00001';
        }else{
            $no_generate = str_pad($generate+1,5,'0',STR_PAD_LEFT);
        }

        if($kode_pemberian!=''){
            $kode_pemberian = $kode_pemberian;
        }else{
            $kode_pemberian = 'PMB-'.$kode_pemberian.''.str_replace('-', '', $tgl_now).'-'.$no_generate;
        }        

        foreach ($no_kantong as $key => $value) {
//        myPrint_r($no_kantong[$key]);
        $id_kantong = $no_kantong[$key];          
            $kd_brg  = $kode_brg[$key];
            $tgl_ambil  = $tgl_pengambilan[$key];
            $q_hasil  = $hasil[$key];
            $ket  = $keterangan[$key];
            $vol     = 1;
            if($q_hasil=='') {
                $q_hasil = 1;
            }
						$q_is = null;
						if ($q_hasil == 2) {
							$q_is = $incompatible_stat[$key];
						}
            # start insert ke table stok - isal 
            // if($q_hasil=='1'){
                $cek_item = $base->dbGetone("SELECT count(bdsid) from bank_darah_stok where kode_gk=".$kode_gk." AND reff_id='".$kode_pemberian."' AND no_kantong='".$id_kantong."' and kode_brg='".$kd_brg."' and tipe_transaksi=2");

                $rec_stok = array();
                if($cek_item == 0){
                    $rec_stok['trans_date']      = 'now()';
                    $rec_stok['no_kantong']      = $id_kantong;
                    $rec_stok['kode_brg']        = $kd_brg;
                    $rec_stok['kode_gk']         = $kode_gk;
                    $rec_stok['vol']             = -$vol;
                    $rec_stok['reff_id']         = $kode_pemberian;                
                    $rec_stok['tipe_transaksi']  = 2;

                    $sql  = "SELECT * FROM bank_darah_stok WHERE 1=2";
                    $rs   = $base->dbQuery($sql);
                    $sqli = $base->db->getInsertSQL($rs,$rec_stok);
                    $ok   = $base->dbQuery($sqli);
                }else{
                    $rec_stok['trans_date']      = 'now()';
                    $rec_stok['no_kantong']      = $id_kantong;
                    $rec_stok['kode_brg']        = $kd_brg;
                    $rec_stok['kode_gk']         = $kode_gk;
                    $rec_stok['vol']             = -$vol;
                    $rec_stok['reff_id']         = $kode_pemberian;                
                    $rec_stok['tipe_transaksi']  = 2;

                    $sql  = "SELECT * FROM bank_darah_stok WHERE kode_gk=".$kode_gk." AND reff_id='".$kode_pemberian."' AND no_kantong='".$id_kantong."' and kode_brg='".$kd_brg."' and tipe_transaksi=2";
                    $rs   = $base->dbQuery($sql);
                    $sqli = $base->db->getUpdateSQL($rs,$rec_stok);
                    $ok   = $base->dbQuery($sqli);
                }        
            // }                

            # start insert ke table pemberian bank darah - isal       
                $rec_pemberian = array();

                $rec_pemberian['no_kantong']  = $id_kantong;
                $rec_pemberian['kode_pemberian'] = $kode_pemberian;
                $rec_pemberian['kode_brg']    = $kd_brg;
                $rec_pemberian['bdid']        = $bdid;
                $rec_pemberian['kode_gk']     = $kode_gk;
                $rec_pemberian['vol']         = $vol;
                $rec_pemberian['tgl_pengambilan']   = $tgl_ambil;
                $rec_pemberian['hasil']       = $q_hasil;
                $rec_pemberian['incompatible_stat'] = $q_is;
                $rec_pemberian['keterangan']  = $ket;
                $rec_pemberian['create_id']   = $this->S['userdata']->pid;
                $rec_pemberian['create_time'] = 'now()';

                $sql  = "SELECT * FROM bank_darah_pemberian WHERE 1=2";
                $rs   = $base->dbQuery($sql);
                $sqli = $base->db->getInsertSQL($rs,$rec_pemberian);
                $ok   = $base->dbQuery($sqli);                
            # end insert ke table pemberian bank darah - isal      

            if($ok){
                $ok = $base->dbQuery("UPDATE bank_darah_terima_detail SET hasil='".$q_hasil."' where kode_gk=".$kode_gk." AND no_kantong='".$id_kantong."' and kode_brg='".$kd_brg."'");
	    }     
	    
//	     if($this->S['userdata']->pid==1){
	    # start autocharge tindakan kantong darah - isal [13 januari 2022]
            if($ok){                
                    $ptiid = $base->dbGetone("SELECT ptiid from mst_darah where kode_brg='".$kd_brg."'");

                if ($ptiid > 0) {
                    if($rs_reg->fields['did']==5) $rs_reg->fields['did']=54;
                    $tm = date('Y-m-d H:i',time());
                    
                    $recptid = array();
                    $recptid['regpid'] = $rs_reg->fields['regpid'];
                    // $recptid['doctor_id'] = $doctor_id;
                    $recptid['doctor_id'] = $tester_id;
                    $recptid['ptiid'] = $ptiid;
                    $recptid['create_id'] = $recptid['modify_id'] = $_SESSION['userdata']->pid;
                    $recptid['jumlah'] = 1;
                    $recptid['is_tub'] = n;
                    //$recptid['tgl_tindakan'] = 'now()';
                    $recptid['tgl_tindakan'] = $tm;
                    $recptid['did'] = 46;//$rs_reg->fields['did'];
                    // $recptid['doctor_id_k'] = $nurse_id;
                    $recptid['id_alat'] = $id_kantong;

                    $periode_date = $this->_get_tanggal_periode_tarif($base,$rs_reg->fields['regpid'],$tm);

                    // $ttid = $base->dbGetone("SELECT ttid FROM person WHERE pid=".$doctor_id);
                    $ttid = $base->dbGetone("SELECT ttid FROM person WHERE pid=".$tester_id);
                    //$cek_tarif = $base->dbGetOne("SELECT COALESCE(pttid,0) FROM poly_tdk_tarif WHERE hcid=0 AND fgid={$record['fgid']} AND ttid=$ttid AND ptiid=".$ptiid);

										$hcid = $this->get_patient_default_hcid($base, $rs_reg->fields['regpid']);
                    $cek_tarif = $base->dbGetOne("SELECT COALESCE(pttid,0)
                                    FROM poly_tdk_tarif 
                                    WHERE hcid={$hcid} AND fgid={$rs_reg->fields['fgid']} AND ttid=$ttid AND ptiid = $ptiid 
                                        AND periode_start <= '".$periode_date."' AND COALESCE(tarif_tdk,0) > 0
                                        AND is_active = 't'
                                    ORDER BY periode_start DESC
                                    LIMIT 1");

                    $tdkname = $base->dbGetOne("SELECT tdkname FROM poly_tdk_list WHERE ptiid=$ptiid");
                    $fgname = $base->dbGetOne("SELECT fgname FROM firm_group WHERE fgid={$rs_reg->fields['fgid']}");
                    $ttname = $base->dbGetOne("SELECT ttname FROM tariff_type WHERE ttid=$ttid");

                    if ($cek_tarif==NULL || $cek_tarif==0)
                        die('<script language="JavaScript">alert(\'Proses Simpan Gagal! \\nJasa Dokter "'.$tdkname.'" untuk \\nGroup Tarif  "'.$fgname.'" dan Tipe Tarif  "'.$ttname.'" belum disetting.\');history.back(-1);</script>');

                    $recptid['pttid'] = $cek_tarif;

                    $sql = "SELECT * FROM patient_tindakan WHERE 1=2";
                    $rs = $base->dbQuery($sql);
                    $newsql = $base->db->getInsertSql($rs, $recptid);
                    $ok = $base->dbQuery($newsql);
                }
            }
	    # end autocharge tindakan kantong darah - isal [13 januari 2022]	
//	     }
        }

        if ($ok) $ok = $base->dbQuery("UPDATE person SET blood_group = '{$gol_darah}' WHERE pid = {$rs_reg->fields['pid']}");

        /*-----------------DEBUG-----------------*/
        if($base->db->debug)
        {
                $base->db->rollBackTrans();
                die('DEBUG');
        }
        /*-----------------DEBUG-----------------*/

        if($ok)
        {
                $base->db->CommitTrans();
                $error_msg = 'Data telah disimpan.';
        }
        else
        {
                $base->db->rollBackTrans();
                $error_msg = 'Data GAGAL disimpan.';
        }

        die("<script>alert('".$error_msg."');window.location.replace('index.php?mod=bank_darah&cmd=list_order_darah&');</script>");

    }

    function sub_list_retur_supplier($base){
        // $base->db->debug=true;
        if ($this->get_var('xls') == 'yes')
        {
          $tpl = $base->_get_tpl('list_retur_supplier_xls.html');
          $tpl->defineDynamicBlock(array('row','xlshide'));
          $tpl->Assign('xlshide','');
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename=list_retur_supplier.xls');

          $filename = $base->kcfg['basedir']."/images/style.css";
          $fd       = fopen ($filename, "r");
          $css      = fread ($fd, filesize ($filename));
          fclose ($fd);
          $filename = $base->kcfg['basedir']."assets/styles/reset.css";
          $fd       = fopen ($filename, "r");
          $css     .= fread ($fd, filesize ($filename));
          fclose ($fd);
          $filename = $base->kcfg['basedir']."assets/styles/frame.css";
          $fd       = fopen ($filename, "r");
          $css     .= fread ($fd, filesize ($filename));
          fclose ($fd);
          $newtpl   = $base->_get_tpl('one_var.html');
          $newtpl->assign('ONE'  , '<html><head><style>'.$css.'</style></head><body>');
          $newtpl->parseConcat();
        }
        else
        {
            $tpl = $base->_get_tpl('bank_darah/list_retur_supplier.html');
            $tpl->defineDynamicBlock('row');
        }

        $start = $this->get_var('startdate', date('d-m-Y'));
        $end = $this->get_var('enddate', date('d-m-Y'));
        $kd_retur = $this->get_var('kd_retur');
        $key_name = $this->get_var('key_name');
        $versi = $this->get_var('versi','1');
        $dp = new dateparse;

        $coid = $this->get_var('coid');
        $sql_supp = "SELECT nama_supp, coid FROM mst_supplier where asal_donor > 0 ORDER BY nama_supp ASC";
        $rs_supp  = $base->dbQuery($sql_supp);
        $cb_supp  = $rs_supp->getMenu2('coid',$coid,true,false,0,'class="textbox" id="coid"');

  // $cek_so = $base->dbGetone("SELECT count(lsoid) from bank_darah_stok_opname where is_freeze is true");
  // if($cek_so > 0){
  //   die("<script>alert('Sedang Berlangsung Proses Stok Opname.');window.location.replace('index.php?mod=bank_darah');</script>");
  // }

        $tpl->assign(array(
            'VSTART'  => $start,
            'VEND'    => $end,
            'kd_retur'    => $kd_retur,
            'key_name'    => $key_name,
            'CHK_VERSI1'    => $versi=='1' ? 'checked="checked"' : '',
            'CHK_VERSI2'    => $versi=='2' ? 'checked="checked"' : '',
            'disp_laporan'   => $versi =='2' ? 'none' : '',
            'disp_qty'   => $versi =='2' ? '' : 'none',
            'CB_SUPP'   => $cb_supp,
        ));

        if($kd_retur!=''){
            $addsql .="AND a.kode_retur='".$kd_retur."' ";
        }

        if($key_name!=''){
            $addsql .="AND (upper(b.kode_brg) like '%%".strtoupper($key_name)."%%' OR upper(b.nama_brg) like '%%".strtoupper($key_name)."%%') ";
        }

        if($coid!=''){
            $addsql .="AND e.coid='".$coid."' ";
        }

        if($versi==2){
            $add_qty =",SUM(d.vol) as qty";
            $add_field ="";
        }else{
            $add_qty ="";
            $add_field =",d.no_kantong";
        }

        $sql = "SELECT a.kode_retur,a.create_time,a.kode_terima,d.nama_brg,d.jenis_darah,'BANK DARAH' as nama,get_name(a.create_id) as user_input,d.tgl_aftap,d.tgl_expired,e.nama_supp,a.keterangan,a.kode_brg $add_qty $add_field
                FROM bank_darah_retur_utd a,bank_darah_terima_detail d,mst_darah b,bank_darah_terima c, mst_supplier e
                WHERE a.kode_terima=d.kode_terima AND d.kode_brg=b.kode_brg AND d.no_kantong=a.no_kantong 
                and d.kode_terima=a.kode_terima AND a.kode_terima=c.kode_terima AND c.coid=e.coid
                AND date(a.create_time) between date('".$start."') AND date('".$end."') $addsql
                GROUP BY a.kode_retur,a.create_time,d.nama_brg,a.create_id,a.kode_terima,d.jenis_darah,d.tgl_aftap,d.tgl_expired,e.nama_supp,a.keterangan,a.kode_brg $add_field
                ORDER BY a.create_time DESC,a.kode_terima ASC $add_field";
        $rs  = $base->dbQuery($sql);

        /*if(!empty($this->P))    $arr=$this->P;
        else if(!empty($this->Q))   $arr=$this->Q;
        foreach($arr as $k => $v){
                if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
        }
        $link .= $add_link;
        global $QUERY_STRING;
        $QUERY_STRING = $link;
        if ($this->get_var('xls') == 'yes')
        {
            $rs  = $base->dbQuery($sql);
            #echo 'xls==>'.$sql;
            }
        else
        {
            #echo 'bukan xls==>'.$sql;
            $p = new TeraNavbar($base,'row');
            $p->show_page_num = false;
            $maxnum = 50;
            $rs = $p->Execute($sql,$maxnum,$maxnum);
            $l = "";
            $links = $p->getlinks("all", "on");
            for ($y = 0; $y < count($links); $y++)
            {
                $l .= $links[$y] . "&nbsp;&nbsp;";
            }
            $tpl->assign('PREVNEXT',$l);
        }

        $no=1*$arr['row']*30;*/

        $kode_retur = '';
        $no = 1;
        if($rs->EOF){
            $tpl->assign('row', '<tr><td align="center" colspan="4">Data Tidak Ditemukan</td></tr>');
        }
        while (!$rs->EOF){

            if($kode_retur != $rs->fields['kode_retur']){
                $tpl->assignDynamic('row',array(
                    'vno'            => $no++,
                    'vtgl_retur'    => $rs->fields['user_input'].'<br><p1 style="color:red"> [ '.$dp->dbtstamp2stringlong($rs->fields['create_time']).' ]',
                    'vtgl_aftap'    => $dp->iddate2isodate($rs->fields['tgl_aftap']),
                    'vtgl_expired'    => $dp->iddate2isodate($rs->fields['tgl_expired']),
                    'vkode_terima'   => $rs->fields['kode_terima'],
                    'vkode_retur'   => $rs->fields['kode_retur'],
                    'vkode_brg'      => $rs->fields['kode_brg'],
                    'vno_kantong'    => $rs->fields['no_kantong'],
                    'vnama_item'     => $rs->fields['nama_brg'],
                    'vnama_supp'     => $rs->fields['nama_supp'],
                    'vjenis_darah'   => $rs->fields['jenis_darah'],
                    'vketerangan'    => $rs->fields['keterangan'],
                    'disp_id'        => '',
                    'disp_laporan'   => $versi =='2' ? 'none' : '',
                    'disp_qty'       => $versi =='2' ? '' : 'none',
                ));
            }else{
                $tpl->assignDynamic('row',array(
                    'vno'            => '',
                    'vtgl_retur'    => '',
                    'vkode_terima'   => '',
                    'vkode_retur'   => '',
                    'vtgl_aftap'    => $dp->iddate2isodate($rs->fields['tgl_aftap']),
                    'vtgl_expired'    => $dp->iddate2isodate($rs->fields['tgl_expired']),
                    'vno_kantong'    => $rs->fields['no_kantong'],
                    'vnama_item'     => $rs->fields['nama_brg'],
                    'vjenis_darah'   => $rs->fields['jenis_darah'],
                    'vnama_supp'     => $rs->fields['nama_supp'],
                    'vketerangan'    => $rs->fields['keterangan'],
                    'vkode_brg'      => $rs->fields['kode_brg'],
                    'disp_id'        => 'none',
                    'disp_laporan'   => $versi =='2' ? 'none' : '',
                    'disp_qty'   => $versi =='2' ? '' : 'none',
                ));
            }
            $kode_retur = $rs->fields['kode_retur'];

            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
        }

        $this->tpl = $tpl;
    }

    function sub_add_retur_utd($base){
        $tpl = $base->_get_tpl('bank_darah/add_retur_utd.html');
        $id  = $this->get_var('id');
        $act = $this->get_var('act');
        $dp  = new dateparse;
        $tpl->defineDynamicBlock('row');

        /*$sql = "SELECT a.*,
                    (SELECT nama FROM list_dokter_perawat WHERE pid = a.doctor_id) AS name_doctor 
                    , r.pid, r.no_reg as regnum, r.regpid,b.nama_jenis,get_name(r.pid) as nama
                    , p.date_birth, p.addr_str1 as alamat
               FROM bank_darah_order a
              INNER JOIN regpatient r ON r.regpid=a.regpid
              INNER JOIN person p ON p.pid=r.pid
              INNER JOIN mst_jenis_darah b ON b.kode_jenis=a.jenis_darah
               WHERE a.bdid=".$id."
               ORDER BY a.tgl_order";*/
        $rs = $base->dbQuery($sql);

        //$tot_pemberian = $base->dbGetone("SELECT count(bdid) from bank_darah_pemberian where bdid='".$id."'");
        $tot_sisa = $tot_pemberian - $rs->fields['jumlah'];

        $tester_id = $rs->fields['tester_id'] !='' ? $rs->fields['tester_id'] : '-853';
        $sql_dok = "SELECT nama, pid FROM list_dokter ORDER BY nama ASC";
        $rs_dok  = $base->dbQuery($sql_dok);
        $cb_dok  = $rs_dok->getMenu2('tester_id',$tester_id,true,false,0,'class="textbox" id="tester_id" required="required"');

        $gol_darah = $rs->fields['gol_darah'];
        $sql_gol = "SELECT gol_darah, kode_gol FROM mst_gol_darah ORDER BY gol_darah ASC";
        $rs_gol  = $base->dbQuery($sql_gol);
        $cb_gol  = $rs_gol->getMenu2('gol_darah_order',$gol_darah,true,false,0,'class="textbox" id="gol_darah_order"');

        $tpl->assign(array(
            'VNAMA'             => $rs->fields['nama'],
            'VNO_RM'            => $this->get_medical_record_id($rs->fields['pid']),
            'VTGL_LAHIR'        => $dp->dbtstamp2stringina($rs->fields['date_birth']),
            'VALAMAT'           => $rs->fields['alamat'],
            'VJENIS_DARAH'      => $rs->fields['nama_jenis'],
            'VGOL_DARAH'        => $rs->fields['gol_darah'],
            'VRHESUS'           => $rs->fields['rhesus']=='t' ? 'Positif' : 'Negatif',
            'VTGL_ORDER'        => $dp->dbtstamp2stringina($rs->fields['tgl_order']),
            'VTGL_DIPERLUKAN'   => $dp->dbtstamp2stringina($rs->fields['tgl_diperlukan']),
            'VDOKTER'           => $rs->fields['name_doctor'],
            'VKET'              => $rs->fields['keterangan'],
            'VJML'              => $rs->fields['jumlah'],
            'VOL'               => $rs->fields['vol'],
            'VTRANFUSI'         => $rs->fields['transfusi_sebelum']=='t' ? 'Pernah' : 'Belum Pernah', 
            'VKADAR'            => $rs->fields['kadar_hb'],
            'VGEJALA'           => $rs->fields['gejala'],
            'VINDIKASI'         => $rs->fields['indikasi_transfusi']=='t' ? 'Ya' : 'Tidak Pernah',
            'VDIAGNOSA'         => $rs->fields['darah_diagnosa_klinik'],
            'BDID'              => $id,
            'VTOT_BERI'         => $tot_pemberian,
            'VTOT_SISA'         => $tot_pemberian > 0 ? $tot_sisa  : $rs->fields['jumlah'],
            'DISP_EDIT'         => $act==2 ? 'none' : '',

            'CB_DOK'            => $cb_dok,
            'CB_GOL'            => $cb_gol,
            'CHK_RHESUS'        => $rs->fields['rhesus']=='t' ? 'checked="checked"' : '',
            'CHK_RHESUS2'       => $rs->fields['rhesus']!='t' ? 'checked="checked"' : '',
        ));

            /*$sql = "SELECT a.no_kantong,a.hasil,a.keterangan,a.tgl_pengambilan,b.*,c.nama_jenis 
                    FROM bank_darah_pemberian a,mst_darah b,mst_jenis_darah c
                    WHERE a.kode_brg=b.kode_brg and  b.kode_jenis=c.kode_jenis
                    AND a.bdid=$id
                    ORDER BY bdpid ASC";*/
            $rs = $base->dbQuery($sql);

            if($rs->EOF)
            {
                $tpl->assign('row','<tr><td colspan="6">Data tidak ditemukan</td></tr>');
            }
        if($act==2){

            while((!$rs->EOF))
            {
                $no++;
                if($rs->fields['rhesus']=='t'){
                    $rhesus = '+';
                }else{
                    $rhesus = '-';
                }
                $tpl->assignDynamic('row',array(
                        'VNO'         => $no,
                        'VID'         => $id++,  
                        'VJENIS_DARAH'=> $rs->fields['nama_jenis'],
                        'VKODE_BRG'   => $rs->fields['kode_brg'],
                        'VNO_KANTONG' => $rs->fields['no_kantong'],
                        'VITEM'       => $rs->fields['nama_brg'],
                        'VGOL_DARAH'  => $rs->fields['gol_darah'],
                        'VRHESUS'     => $rhesus,
                        'VTGL_AMBIL'  => $rs->fields['tgl_pengambilan'],
                        'VHASIL'      => $rs->fields['hasil'],                   
                        'VKETERANGAN' => $rs->fields['keterangan'],                   
                ));
                
                $tpl->parseConcatDynamic('row');
                $rs->movenext();
            }
        }

        $this->tpl = $tpl;
    }

    function sub_pilih_penerimaan_utd($base) /*{{{*/
    {
        $tpl = $base->_get_tpl('bank_darah/pilih_penerimaan_utd.html');
        $tpl->defineDynamicBlock('row');
        $dp = new dateparse;
        
        //$base->db->debug = true;   
        $no_faktur  = $this->get_var('no_faktur');
        $no_kantong  = $this->get_var('no_kantong');
        $addJOIN     = '';
        $addJOIN2    = '';
            
   
        $tpl->assign(array(
            'Title'         => $base->getLang('List Items'),
            'CARI'          => $base->getLang('CARI'),
            'Nama Item'     => $base->getLang('Nama Item'),
            'Tutup'         => $base->getLang('Tutup'),
            'VNO_FAKTUR'    => $no_faktur,
            'VNO_KANTONG'   => $no_kantong,
            'PREVNEXT'      => ''
        ));

        if($no_faktur!=''){
            $addsql = "AND c.no_faktur='".$no_faktur."'";
        }
        
        if($no_kantong!=''){
            $addsql = "AND b.no_kantong='".$no_kantong."'";
        }
        
        $sql="SELECT a.kode_brg,a.nama_brg,a.gol_darah,a.rhesus,b.jenis_darah,b.no_kantong,b.tgl_aftap,b.tgl_expired,a.harga,b.kode_terima
              FROM mst_darah a,bank_darah_terima_detail b,bank_darah_terima c
              WHERE a.kode_brg=b.kode_brg and b.kode_terima=c.kode_terima and b.hasil is null AND b.is_retur is not true  $addsql";
        
        //echo $sql;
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
        
        if($rs->EOF)
        {
            $tpl->assign('row','<tr><td colspan="6">Data tidak ditemukan</td></tr>');
        }
            
        
        $no=1*$arr['row']*$base->kcfg['maxnum'];
        $id=0;
        while((!$rs->EOF))
        {
            $no++;
            if($rs->fields['rhesus']=='t'){
                $rhesus = '+';
            }else{
                $rhesus = '-';
            }
            $tpl->assignDynamic('row',array(
                    'VNO'         => $no,
                    'VID'         => $id++,  
                    'VJENIS_DARAH'=> $rs->fields['jenis_darah'],
                    'VKODE_BRG'   => $rs->fields['kode_brg'],
                    'VKODE_TERIMA'=> $rs->fields['kode_terima'],
                    'VNO_KANTONG' => $rs->fields['no_kantong'],
                    'VITEM'       => $rs->fields['nama_brg'].' Gol. '.$rs->fields['gol_darah'].' '.$rhesus,
                    'VTGL_AFTAP'  => $dp->iddate2isodate($rs->fields['tgl_aftap']),
                    'VTGL_EXP'    => $dp->iddate2isodate($rs->fields['tgl_expired']),
                    'VHARGA'      => $this->format_money($base,$rs->fields['harga']),                   
            ));
            
            $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }
    
        $this->tpl = $tpl;
    } /*}}}*/

    function sub_act_retur_utd($base){
        // $base->db->debug=true;
        $kode_brg         = $this->get_var('kode_brg');
        $kode_retur       = $this->get_var('kode_retur');
        $no_kantong       = $this->get_var('no_kantong');
        $kode_gk          = $this->get_var('kode_gk',1);
        $kode_terima      = $this->get_var('kode_terima');
        $keterangan       = $this->get_var('keterangan');
        $tgl_now          = date('Y-m-d');

        $base->db->beginTrans();        

        $generate = $base->dbgetone("SELECT nextval('bank_darah_retur_utd_bdruid_seq')");
        if($generate==1){
            $no_generate = '00001';
        }else{
            $no_generate = str_pad($generate+1,5,'0',STR_PAD_LEFT);
        }

        if($kode_retur!=''){
            $kode_retur = $kode_retur;
        }else{
            $kode_retur = 'RTU-'.$kode_retur.''.str_replace('-', '', $tgl_now).'-'.$no_generate;
        }        

        foreach ($no_kantong as $key => $value) {
//        myPrint_r($no_kantong[$key]);
            $id_kantong = $no_kantong[$key];          
            $kd_brg  = $kode_brg[$key];
            $kd_terima  = $kode_terima[$key];
            $ket  = $keterangan[$key];
            $vol     = 1;

            # start insert ke table stok - isal 
            
            $cek_item = $base->dbGetone("SELECT count(bdsid) from bank_darah_stok where kode_gk=".$kode_gk." AND reff_id='".$kode_retur."' AND no_kantong='".$id_kantong."' and kode_brg='".$kd_brg."' and tipe_transaksi=4");

            $rec_stok = array();
            if($cek_item == 0){
                $rec_stok['trans_date']      = 'now()';
                $rec_stok['no_kantong']      = $id_kantong;
                $rec_stok['kode_brg']        = $kd_brg;
                $rec_stok['kode_gk']         = $kode_gk;
                $rec_stok['vol']             = -$vol;
                $rec_stok['reff_id']         = $kode_retur;                
                $rec_stok['tipe_transaksi']  = 4;

                $sql  = "SELECT * FROM bank_darah_stok WHERE 1=2";
                $rs   = $base->dbQuery($sql);
                $sqli = $base->db->getInsertSQL($rs,$rec_stok);
                $ok   = $base->dbQuery($sqli);
            }else{
                $rec_stok['trans_date']      = 'now()';
                $rec_stok['no_kantong']      = $id_kantong;
                $rec_stok['kode_brg']        = $kd_brg;
                $rec_stok['kode_gk']         = $kode_gk;
                $rec_stok['vol']             = -$vol;
                $rec_stok['reff_id']         = $kode_retur;                
                $rec_stok['tipe_transaksi']  = 4;

                $sql  = "SELECT * FROM bank_darah_stok WHERE kode_gk=".$kode_gk." AND reff_id='".$kode_retur."' AND no_kantong='".$id_kantong."' and kode_brg='".$kd_brg."' and tipe_transaksi=4";
                $rs   = $base->dbQuery($sql);
                $sqli = $base->db->getUpdateSQL($rs,$rec_stok);
                $ok   = $base->dbQuery($sqli);
            }                                

            # start insert ke table retur utd bank darah - isal       
                $rec_retur = array();
                
                $rec_retur['no_kantong']  = $id_kantong;
                $rec_retur['kode_retur']  = $kode_retur;
                $rec_retur['kode_brg']    = $kd_brg;
                $rec_retur['kode_terima'] = $kd_terima;
                $rec_retur['kode_gk']     = $kode_gk;
                $rec_retur['vol']         = $vol;
                $rec_retur['keterangan']  = $ket;
                $rec_retur['create_id']   = $this->S['userdata']->pid;
                $rec_retur['create_time'] = 'now()';

                $sql  = "SELECT * FROM bank_darah_retur_utd WHERE 1=2";
                $rs   = $base->dbQuery($sql);
                $sqli = $base->db->getInsertSQL($rs,$rec_retur);
                $ok   = $base->dbQuery($sqli);                
            # end insert ke table retur utd bank darah - isal      

            if($ok){
                $ok = $base->dbQuery("UPDATE bank_darah_terima_detail SET is_retur='t' where kode_terima='".$kd_terima."' and kode_gk=".$kode_gk." AND no_kantong='".$id_kantong."' and kode_brg='".$kd_brg."'");
            }      
        }

        /*-----------------DEBUG-----------------*/
        if($base->db->debug)
        {
                $base->db->rollBackTrans();
                die('DEBUG');
        }
        /*-----------------DEBUG-----------------*/

        if($ok)
        {
                $base->db->CommitTrans();
                $error_msg = 'Data telah disimpan.';
        }
        else
        {
                $base->db->rollBackTrans();
                $error_msg = 'Data GAGAL disimpan.';
        }

        die("<script>alert('".$error_msg."');window.location.replace('index.php?mod=bank_darah&cmd=list_retur_supplier&');</script>");

    }

    function sub_cancel_retur_utd($base){
        // $base->db->debug=true;
        $kode_retur = $this->get_var('kode_retur');
        $kode_terima = $this->get_var('kode_terima');
        $no_kantong = $this->get_var('no_kantong');
        $kode_brg = $this->get_var('kode_brg');

        /*$cek_mutasi = $base->dbGetOne("SELECT count(a.kode_terima_detail) FROM bank_darah_terima_detail a,bank_darah_movement b WHERE a.kode_terima_detail=b.kode_terima_detail AND a.kode_terima ='".$kode_terima."'");

        if($cek_mutasi > 0){
            die("<script>alert('Cancel Penerimaan Gagal, Sudah Ada Pergerakan !');window.close();</script>");
        }*/


        $base->db->beginTrans();

        $sql = "SELECT kode_terima,kode_gk,no_kantong,kode_brg FROM bank_darah_retur_utd where kode_retur='".$kode_retur."'";
        $rs  = $base->dbQuery($sql);

        while(!$rs->EOF){
	    $kode_gk = $rs->fields['kode_gk'];
	    $kode_brg = $rs->fields['kode_brg'];
  	    $no_kantong = $rs->fields['no_kantong'];
	    $check_stock = $base->dbGetOne("SELECT SUM(vol) FROM bank_darah_stok WHERE kode_brg IN ('$kode_brg') AND no_kantong IN ('$no_kantong') AND kode_gk = $kode_gk");

	    if($check_stock <= 0){
		$base->db->rollbackTrans();
		die('<script language="JavaScript">alert(\'Stok dengan kode '.$kode.', no kantong '.$no_kantong.' tidak mencukup.\');window.close();</script>');
	    }
            $ok = $base->dbQuery("UPDATE bank_darah_terima_detail SET is_retur='f' where kode_terima='".$rs->fields['kode_terima']."' and kode_gk='".$rs->fields['kode_gk']."' AND no_kantong='".$rs->fields['no_kantong']."' and kode_brg='".$rs->fields['kode_brg']."'");

            $rs->movenext();
        }

        # start hapus tabel stok bank darah - isal
        $ok = $base->dbQuery("INSERT INTO bank_darah_stok_backup SELECT *,'".$this->S['userdata']->pid."' as user_cancel,'now()' as waktu_cancel FROM bank_darah_stok WHERE reff_id='".$kode_retur."'");
        $ok = $base->dbQuery("DELETE FROM bank_darah_stok WHERE reff_id='".$kode_retur."'");
        # end hapus tabel stok bank darah - isal

        # start hapus tabel retur utd bank darah - isal
        $ok = $base->dbQuery("INSERT INTO bank_darah_retur_utd_backup SELECT *,'".$this->S['userdata']->pid."' as user_cancel,'now()' as waktu_cancel FROM bank_darah_retur_utd WHERE kode_retur='".$kode_retur."'");
        $ok = $base->dbQuery("DELETE FROM bank_darah_retur_utd WHERE kode_retur='".$kode_retur."'");        
        # end hapus tabel retur utd bank darah - isal
            

        // echo $kode_terima;
        /*-----------------DEBUG-----------------*/
        if($base->db->debug)
        {
                $base->db->rollBackTrans();
                die('DEBUG');
        }
        /*-----------------DEBUG-----------------*/

        if($ok)
        {
                $base->db->CommitTrans();
                $error_msg = 'Data telah disimpan.';
        }
        else
        {
                $base->db->rollBackTrans();
                $error_msg = 'Data GAGAL disimpan.';
        }

        die("<script>alert('".$error_msg."');window.opener.location.reload();window.close();</script>");
    }

    function sub_list_retur_darah($base){
        // $base->db->debug=true;
        if ($this->get_var('xls') == 'yes')
        {
          $tpl = $base->_get_tpl('list_retur_supplier_xls.html');
          $tpl->defineDynamicBlock(array('row','xlshide'));
          $tpl->Assign('xlshide','');
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename=list_retur_supplier.xls');

          $filename = $base->kcfg['basedir']."/images/style.css";
          $fd       = fopen ($filename, "r");
          $css      = fread ($fd, filesize ($filename));
          fclose ($fd);
          $filename = $base->kcfg['basedir']."assets/styles/reset.css";
          $fd       = fopen ($filename, "r");
          $css     .= fread ($fd, filesize ($filename));
          fclose ($fd);
          $filename = $base->kcfg['basedir']."assets/styles/frame.css";
          $fd       = fopen ($filename, "r");
          $css     .= fread ($fd, filesize ($filename));
          fclose ($fd);
          $newtpl   = $base->_get_tpl('one_var.html');
          $newtpl->assign('ONE'  , '<html><head><style>'.$css.'</style></head><body>');
          $newtpl->parseConcat();
        }
        else
        {
            $tpl = $base->_get_tpl('bank_darah/list_retur_darah.html');
            $tpl->defineDynamicBlock('row');
        }

        $start = $this->get_var('startdate', date('d-m-Y'));
        $end = $this->get_var('enddate', date('d-m-Y'));
        $kd_retur = $this->get_var('kd_retur');
        $key_name = $this->get_var('key_name');
        $versi = $this->get_var('versi','1');
        $dp = new dateparse;

        $coid = $this->get_var('coid');
        $sql_supp = "SELECT nama_supp, coid FROM mst_supplier where asal_donor > 0 ORDER BY nama_supp ASC";
        $rs_supp  = $base->dbQuery($sql_supp);
        $cb_supp  = $rs_supp->getMenu2('coid',$coid,true,false,0,'class="textbox" id="coid"');

  // $cek_so = $base->dbGetone("SELECT count(lsoid) from bank_darah_stok_opname where is_freeze is true");
  // if($cek_so > 0){
  //   die("<script>alert('Sedang Berlangsung Proses Stok Opname.');window.location.replace('index.php?mod=bank_darah');</script>");
  // }

        $tpl->assign(array(
            'VSTART'  => $start,
            'VEND'    => $end,
            'kd_retur'    => $kd_retur,
            'key_name'    => $key_name,
            'CHK_VERSI1'    => $versi=='1' ? 'checked="checked"' : '',
            'CHK_VERSI2'    => $versi=='2' ? 'checked="checked"' : '',
            'disp_laporan'   => $versi =='2' ? 'none' : '',
            'disp_qty'   => $versi =='2' ? '' : 'none',
            'CB_SUPP'   => $cb_supp,
        ));

        if($kd_retur!=''){
            $addsql .="AND a.kode_retur='".$kd_retur."' ";
        }

        if($key_name!=''){
            $addsql .="AND (upper(b.kode_brg) like '%%".strtoupper($key_name)."%%' OR upper(b.nama_brg) like '%%".strtoupper($key_name)."%%') ";
        }

        if($coid!=''){
            $addsql .="AND e.coid='".$coid."' ";
        }

        if($versi==2){
            $add_qty =",SUM(d.vol) as qty";
            $add_field ="";
        }else{
            $add_qty ="";
            $add_field =",a.no_kantong";
        }

        $sql = "SELECT a.kode_retur,a.create_time,c.nama_brg,'BANK DARAH' as nama,get_name(a.create_id) as user_input,a.keterangan,a.kode_brg,d.pid,d.no_reg,get_name(d.pid) as nama_pasien,e.nama_jenis $add_qty $add_field
                FROM bank_darah_retur a,bank_darah_order b,mst_darah c,regpatient d,mst_jenis_darah e
                WHERE  a.bdid=b.bdid and a.kode_brg=c.kode_brg AND b.regpid=d.regpid AND c.kode_jenis=e.kode_jenis
                AND date(a.create_time) between date('".$start."') AND date('".$end."') $addsql
                GROUP BY a.kode_retur,a.create_time,c.nama_brg,a.create_id,a.keterangan,a.kode_brg,d.pid,d.no_reg,e.nama_jenis $add_field
                ORDER BY a.create_time DESC $add_field";
        $rs  = $base->dbQuery($sql);

        /*if(!empty($this->P))    $arr=$this->P;
        else if(!empty($this->Q))   $arr=$this->Q;
        foreach($arr as $k => $v){
                if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
        }
        $link .= $add_link;
        global $QUERY_STRING;
        $QUERY_STRING = $link;
        if ($this->get_var('xls') == 'yes')
        {
            $rs  = $base->dbQuery($sql);
            #echo 'xls==>'.$sql;
            }
        else
        {
            #echo 'bukan xls==>'.$sql;
            $p = new TeraNavbar($base,'row');
            $p->show_page_num = false;
            $maxnum = 50;
            $rs = $p->Execute($sql,$maxnum,$maxnum);
            $l = "";
            $links = $p->getlinks("all", "on");
            for ($y = 0; $y < count($links); $y++)
            {
                $l .= $links[$y] . "&nbsp;&nbsp;";
            }
            $tpl->assign('PREVNEXT',$l);
        }

        $no=1*$arr['row']*30;*/

        $kode_retur = '';
        $no = 1;
        if($rs->EOF){
            $tpl->assign('row', '<tr><td align="center" colspan="4">Data Tidak Ditemukan</td></tr>');
        }
        while (!$rs->EOF){

            if($kode_retur != $rs->fields['kode_retur']){
                $tpl->assignDynamic('row',array(
                    'vno'            => $no++,
                    'vtgl_retur'    => $dp->dbtstamp2stringlong($rs->fields['create_time']),
                    'vno_rm'    => $this->get_medical_record_id($rs->fields['pid']),
                    'vnoreg'    => $rs->fields['no_reg'],
                    'vnama_pasien'    => $rs->fields['nama_pasien'],
                    'vkode_terima'   => $rs->fields['kode_terima'],
                    'vkode_retur'   => $rs->fields['kode_retur'],
                    'vkode_brg'      => $rs->fields['kode_brg'],
                    'vno_kantong'    => $rs->fields['no_kantong'],
                    'vnama_item'     => $rs->fields['nama_brg'],
                    'vnama_supp'     => $rs->fields['nama_supp'],
                    'vjenis_darah'   => $rs->fields['nama_jenis'],
                    'vketerangan'    => $rs->fields['keterangan'],
                    'disp_id'        => '',
                    'disp_laporan'   => $versi =='2' ? 'none' : '',
                    'disp_qty'       => $versi =='2' ? '' : 'none',
                ));
            }else{
                $tpl->assignDynamic('row',array(
                    'vno'            => '',
                    'vno_rm'            => '',
                    'vtgl_retur'    => '',
                    'vkode_terima'   => '',
                    'vkode_retur'   => '',
                    'vnoreg'    => '',                    
                    'vnama_pasien'    => '',                    
                    'vno_kantong'    => $rs->fields['no_kantong'],
                    'vnama_item'     => $rs->fields['nama_brg'],
                    'vjenis_darah'   => $rs->fields['nama_jenis'],
                    'vnama_supp'     => $rs->fields['nama_supp'],
                    'vketerangan'    => $rs->fields['keterangan'],
                    'vkode_brg'      => $rs->fields['kode_brg'],
                    'disp_id'        => 'none',
                    'disp_laporan'   => $versi =='2' ? 'none' : '',
                    'disp_qty'   => $versi =='2' ? '' : 'none',
                ));
            }
            $kode_retur = $rs->fields['kode_retur'];

            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
        }

        $this->tpl = $tpl;
    }

    function sub_list_pasien_retur($base)/*{{{*/
    {
        // $base->db->debug = true;
        $tpl = $base->_get_tpl('bank_darah/list_pasien_retur.html');

        $tpl ->defineDynamicBlock('row');

        $dp = new dateparse;

        $start = $this->get_var('startdate', date('d-m-Y'));
        $end = $this->get_var('enddate', date('d-m-Y'));
        
        $tgl = explode('-',$start);
        $tgl2 = explode('-',$end);
        
        $startdate = $tgl[2].'-'.$tgl[1].'-'.$tgl[0];
        $enddate = $tgl2[2].'-'.$tgl2[1].'-'.$tgl2[0];

        $pid = trim($this->get_var('pid'));//untuk menghilangkan spasi
        if($this->get_var('pid') != '')
        {
            $no_id = substr($pid,0,-9);
            if($no_id == '9000')
            {
                $rm_pas = substr($this->get_var('pid'),-9);
            }
            else
            {
                $rm_pas = $this->get_var('pid');
            }
        }
        //$regpid = $this->get_reg_id($base,$regpid);
        $pid = preg_replace("/\D/","",$rm_pas);
        //end icep
        $nama=$this->get_var('nama');
        $is_inp = $this->get_var('is_inp');

        $sqltp = "SELECT 'Rawat Inap' AS name, 't' AS id UNION
                SELECT 'Rawat Jalan'  AS name, 'f' AS id UNION
                SELECT 'IGD'  AS name, 'z' AS id
                ORDER BY id";
        $rstp = $base->dbQuery($sqltp);
        $cbtypereg = $rstp->getMenu2('is_inp', $is_inp, true, false, 0, 'class="textbox" id="is_inp"');

        $tpl->assign(array(
            'VSTART'              => $start,
            'VEND'                => $end,
            'pid'               => $this->get_var('pid'),
            'nama'              => $nama,
            'CBTYPE_REG'        => $cbtypereg,
        ));

        $sql = "SELECT a.tgl_order,a.bdid,(SELECT nama FROM list_dokter_perawat WHERE pid = a.doctor_id) AS name_doctor 
                    , r.pid, r.no_reg as regnum, r.regpid,b.nama_jenis,get_name(r.pid) as nama
                    ,r.is_inpatient, c.name_formal as department,d.class_name||' / '||d.room_prefix||' / '||d.bed_prefix  as ruangan
               FROM bank_darah_order a
              INNER JOIN regpatient r ON r.regpid=a.regpid
              INNER JOIN mst_jenis_darah b ON b.kode_jenis=a.jenis_darah
              LEFT JOIN department c ON r.current_dept_nr=c.did
              LEFT JOIN vhotel_allbed d ON r.current_bed_nr=d.hbid
               WHERE date(a.tgl_order) between date('".$startdate."') AND date('".$enddate."')
                GROUP BY a.tgl_order,a.bdid,a.doctor_id, r.pid, r.no_reg, r.regpid,b.nama_jenis,r.pid,r.is_inpatient, c.name_formal
                ,d.class_name,d.room_prefix,d.bed_prefix
               ORDER BY a.tgl_order";
        $rs = $base->dbQuery($sql);

        $no = 1;

        if($rs->EOF){
            $tpl->assign('row','<tr><td align="center" colspan="8">Tidak ada data</td></tr>');
        }

        while(!$rs->EOF){
            $cek_pemberian = $base->dbGetone("SELECT count(bdid) from bank_darah_pemberian where bdid='".$rs->fields('bdid')."'");
            $tpl->assignDynamic('row',array(
                'VNO'           => $no++,
                'VTGL_ORDER'    => $dp->dbtstamp2stringina($rs->fields['tgl_order']),
                'VNO_RM'        => $this->get_medical_record_id($rs->fields['pid']),
                'VNAMA'         => $rs->fields['nama'],
                'VNO_REG'       => $rs->fields['regnum'],
                'VJENIS_DARAH'  => $rs->fields['nama_jenis'],
                'VDEPARTMENT'   => $rs->fields['is_inpatient']=='t' ? $rs->fields['ruangan'] : $rs->fields['department'],
                'VNO_ORDER'     => str_pad($rs->fields('bdid'),6,"0", STR_PAD_LEFT),
                'NO_ORDER'      => $rs->fields('bdid'),
                'ACT'           => $cek_pemberian > 0 ? '2' : '1',
								'VIS_ORDERABLE' => $this->is_orderable($base, $rs->fields['regpid']) != -1 ? 'f' : 't',
            ));

            $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }
        
        $this->tpl = $tpl;
    }/*}}}*/ 

    function sub_add_retur_darah($base){
        $tpl = $base->_get_tpl('bank_darah/add_retur_darah.html');
        $id  = $this->get_var('id');
        $act = $this->get_var('act');
        $dp  = new dateparse;
        // $tpl->defineDynamicBlock('row');

        $sql = "SELECT a.*,
                    (SELECT nama FROM list_dokter_perawat WHERE pid = a.doctor_id) AS name_doctor 
                    , r.pid, r.no_reg as regnum, r.regpid,b.nama_jenis,get_name(r.pid) as nama
                    , p.date_birth, p.addr_str1 as alamat,(SELECT nama FROM list_dokter_perawat WHERE pid = a.tester_id) AS dokter_pemeriksa 
               FROM bank_darah_order a
              INNER JOIN regpatient r ON r.regpid=a.regpid
              INNER JOIN person p ON p.pid=r.pid
              INNER JOIN mst_jenis_darah b ON b.kode_jenis=a.jenis_darah
               WHERE a.bdid=".$id."
               ORDER BY a.tgl_order";
        $rs = $base->dbQuery($sql);

        $tot_pemberian = $base->dbGetone("SELECT count(bdid) from bank_darah_pemberian where bdid='".$id."'");
        $tot_sisa = $tot_pemberian - $rs->fields['jumlah'];

        $tester_id = $rs->fields['tester_id'] !='' ? $rs->fields['tester_id'] : '-853';
        $sql_dok = "SELECT nama, pid FROM list_dokter ORDER BY nama ASC";
        $rs_dok  = $base->dbQuery($sql_dok);
        $cb_dok  = $rs_dok->getMenu2('tester_id',$tester_id,true,false,0,'class="textbox" id="tester_id" required="required"');

        $gol_darah = $rs->fields['gol_darah'];
        $sql_gol = "SELECT gol_darah, kode_gol FROM mst_gol_darah ORDER BY gol_darah ASC";
        $rs_gol  = $base->dbQuery($sql_gol);
        $cb_gol  = $rs_gol->getMenu2('gol_darah_order',$gol_darah,true,false,0,'class="textbox" id="gol_darah_order"');

        $tpl->assign(array(
            'VREGPID'           => $rs->fields['regpid'],
            'VNAMA'             => $rs->fields['nama'],
            'VNO_RM'            => $this->get_medical_record_id($rs->fields['pid']),
            'VTGL_LAHIR'        => $dp->dbtstamp2stringina($rs->fields['date_birth']),
            'VALAMAT'           => $rs->fields['alamat'],
            'VJENIS_DARAH'      => $rs->fields['nama_jenis'],
            'VGOL_DARAH'        => $rs->fields['gol_darah'],
            'VRHESUS'           => $rs->fields['rhesus']=='t' ? 'Positif' : 'Negatif',
            'VTGL_ORDER'        => $dp->dbtstamp2stringina($rs->fields['tgl_order']),
            'VTGL_DIPERLUKAN'   => $dp->dbtstamp2stringina($rs->fields['tgl_diperlukan']),
            'VDOKTER'           => $rs->fields['name_doctor'],
            'VDOKTER_PEMERIKSA' => $rs->fields['dokter_pemeriksa'],
            'VKET'              => $rs->fields['keterangan'],
            'VJML'              => $rs->fields['jumlah'],
            'VOL'               => $rs->fields['vol'],
            'VTRANFUSI'         => $rs->fields['transfusi_sebelum']=='t' ? 'Pernah' : 'Belum Pernah', 
            'VKADAR'            => $rs->fields['kadar_hb'],
            'VGEJALA'           => $rs->fields['gejala'],
            'VINDIKASI'         => $rs->fields['indikasi_transfusi']=='t' ? 'Ya' : 'Tidak Pernah',
            'VDIAGNOSA'         => $rs->fields['darah_diagnosa_klinik'],
            'BDID'              => $id,
            'VTOT_BERI'         => $tot_pemberian,
            'VTOT_SISA'         => $tot_pemberian > 0 ? $tot_sisa  : $rs->fields['jumlah'],
            'DISP_EDIT'         => $act==2 ? 'none' : '',

            'CB_DOK'            => $cb_dok,
            'CB_GOL'            => $cb_gol,
            'CHK_RHESUS'        => $rs->fields['rhesus']=='t' ? 'checked="checked"' : '',
            'CHK_RHESUS2'       => $rs->fields['rhesus']!='t' ? 'checked="checked"' : '',
        ));        

        $this->tpl = $tpl;
    }

    function sub_pilih_retur($base) /*{{{*/
    {
        $tpl = $base->_get_tpl('bank_darah/pilih_retur.html');
        $tpl->defineDynamicBlock('row');
        
        //$base->db->debug = true;   
        $key_search  = $this->get_var('key_search');
        $bdid  = $this->get_var('bdid');
        $addJOIN     = '';
        $addJOIN2    = '';
            
   
        $tpl->assign(array(
            'Title'         => $base->getLang('List Items'),
            'Jenis Items'   => $base->getLang('Jenis Items'),
            'Cari Item'     => $base->getLang('Cari Item'),
            'CARI'          => $base->getLang('CARI'),
            'Nama Item'     => $base->getLang('Nama Item'),
            'Satuan'        => $base->getLang('Satuan'),
            'No Batch'      => $base->getLang('No Batch'),
            'Di Pesan'      => $base->getLang('Di Pesan'),
            'Sudah diterima'=> $base->getLang('Sudah diterima'),
            'Belum Diterima'=> $base->getLang('Belum diterima'),
            'Harga Beli'    => $base->getLang('Estimasi Harga'),
            'Kode Item'     => $base->getLang('Kode Item'),    
            'Tutup'         => $base->getLang('Tutup'),
            'VKEY'          => $key_search,
            'VASAL_BRG'     => $asal_barang,
            'VIS_LOG'       => $is_log,
            'VNO_PO'        => $this->get_var('no_po'),
            'VKONSINYASI'   => $konsinyasi,
            'PREVNEXT'      => ''
        ));

        if($key_search!=''){
            $addsql = "AND (upper(a.kode_brg) like '%".strtoupper($key_search)."%' OR upper(a.nama_brg) like '%".strtoupper($key_search)."%')";
        }
        
        
        $sql="SELECT a.kode_brg,a.nama_brg,a.gol_darah,a.rhesus,b.jenis_darah,b.no_kantong 
              FROM mst_darah a,bank_darah_terima_detail b, bank_darah_pemberian c
              WHERE a.kode_brg=b.kode_brg and b.no_kantong=c.no_kantong and c.bdid=$bdid /*and b.hasil=1*/ AND c.is_retur is not true  $addsql";
        
        //echo $sql;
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
        
        if($rs->EOF)
        {
            $tpl->assign('row','<tr><td colspan="6">Data tidak ditemukan</td></tr>');
        }
            
        
        $no=1*$arr['row']*$base->kcfg['maxnum'];
        $id=0;
        while((!$rs->EOF))
        {
            $no++;
            if($rs->fields['rhesus']=='t'){
                $rhesus = '+';
            }else{
                $rhesus = '-';
            }
            $tpl->assignDynamic('row',array(
                    'VNO'         => $no,
                    'VID'         => $id++,  
                    'VJENIS_DARAH'=> $rs->fields['jenis_darah'],
                    'VKODE_BRG'   => $rs->fields['kode_brg'],
                    'VNO_KANTONG' => $rs->fields['no_kantong'],
                    'VITEM'       => $rs->fields['nama_brg'],
                    'VGOL_DARAH'  => $rs->fields['gol_darah'],
                    'VRHESUS'     => $rhesus,
                    'VHARGA'      => $this->format_money($base,$rs->fields['harga']),                   
            ));
            
            $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }
    
        $this->tpl = $tpl;
    } /*}}}*/

    function sub_act_retur_darah($base){
        // if($this->S['userdata']->pid==1)$base->db->debug=true;
        $kode_brg         = $this->get_var('kode_brg');
        $kode_pemberian   = $this->get_var('kode_pemberian');
        $kode_retur       = $this->get_var('kode_retur');
        $no_kantong       = $this->get_var('no_kantong');
        $kode_gk          = $this->get_var('kode_gk',1);
        $keterangan       = $this->get_var('keterangan');
        $tgl_now          = date('Y-m-d');
        $bdid             = $this->get_var('bdid');
        $regpid           = $this->get_var('regpid');
        if($bdid!=''){
            $kode_pemberian = $base->dbGetOne("SELECT kode_pemberian from bank_darah_pemberian where bdid=".$bdid);
        }

				$is_orderable = $this->is_orderable($base, $regpid);
				if($is_orderable != 1) {
					die("<script>alert('Registrasi telah tutup kunjungan!');window.history.back(-1);</script>");
				}

        $base->db->beginTrans();

        $generate = $base->dbgetone("SELECT nextval('bank_darah_retur_bdrid_seq')");
        if($generate==1){
            $no_generate = '00001';
        }else{
            $no_generate = str_pad($generate+1,5,'0',STR_PAD_LEFT);
        }

        if($kode_retur!=''){
            $kode_retur = $kode_retur;
        }else{
            $kode_retur = 'RTR-'.$kode_retur.''.str_replace('-', '', $tgl_now).'-'.$no_generate;
        }        

        foreach ($no_kantong as $key => $value) {
//        myPrint_r($no_kantong[$key]);
        $id_kantong = $no_kantong[$key];          
            $kd_brg  = $kode_brg[$key];
            $ket  = $keterangan[$key];
            $vol     = 1;

            # start insert ke table stok - isal             
            $cek_item = $base->dbGetone("SELECT count(bdsid) from bank_darah_stok where kode_gk=".$kode_gk." AND reff_id='".$kode_retur."' AND no_kantong='".$id_kantong."' and kode_brg='".$kd_brg."' and tipe_transaksi=3");

            $rec_stok = array();
            if($cek_item == 0){
                $rec_stok['trans_date']      = 'now()';
                $rec_stok['no_kantong']      = $id_kantong;
                $rec_stok['kode_brg']        = $kd_brg;
                $rec_stok['kode_gk']         = $kode_gk;
                $rec_stok['vol']             = $vol;
                $rec_stok['reff_id']         = $kode_retur;                
                $rec_stok['tipe_transaksi']  = 3;

                $sql  = "SELECT * FROM bank_darah_stok WHERE 1=2";
                $rs   = $base->dbQuery($sql);
                $sqli = $base->db->getInsertSQL($rs,$rec_stok);
                $ok   = $base->dbQuery($sqli);
            }else{
                $rec_stok['trans_date']      = 'now()';
                $rec_stok['no_kantong']      = $id_kantong;
                $rec_stok['kode_brg']        = $kd_brg;
                $rec_stok['kode_gk']         = $kode_gk;
                $rec_stok['vol']             = $vol;
                $rec_stok['reff_id']         = $kode_retur;                
                $rec_stok['tipe_transaksi']  = 3;

                $sql  = "SELECT * FROM bank_darah_stok WHERE kode_gk=".$kode_gk." AND reff_id='".$kode_retur."' AND no_kantong='".$id_kantong."' and kode_brg='".$kd_brg."' and tipe_transaksi=3";
                $rs   = $base->dbQuery($sql);
                $sqli = $base->db->getUpdateSQL($rs,$rec_stok);
                $ok   = $base->dbQuery($sqli);
            }                    

            # start insert ke table retur bank darah - isal       
                $rec_retur = array();
                
                $rec_retur['no_kantong']     = $id_kantong;
                $rec_retur['kode_retur']     = $kode_retur;
                $rec_retur['kode_pemberian'] = $kode_pemberian;
                $rec_retur['kode_brg']    = $kd_brg;
                $rec_retur['bdid']        = $bdid;
                $rec_retur['kode_gk']     = $kode_gk;
                $rec_retur['vol']         = $vol;
                $rec_retur['keterangan']  = $ket;
                $rec_retur['create_id']   = $this->S['userdata']->pid;
                $rec_retur['create_time'] = 'now()';

                $sql  = "SELECT * FROM bank_darah_retur WHERE 1=2";
                $rs   = $base->dbQuery($sql);
                $sqli = $base->db->getInsertSQL($rs,$rec_retur);
                $ok   = $base->dbQuery($sqli);                
            # end insert ke table retur bank darah - isal      

						$ptid = $base->dbGetOne("SELECT ptid FROM patient_tindakan WHERE regpid = $regpid AND id_alat = '{$id_kantong}'");
						$sqc = "SELECT bpid FROM bill_patient_row WHERE regpid=? AND bphid='3' AND bill_id=?";
						$bpid = $base->db->GetOne($sqc,array($regpid,$ptid));

						if($bpid == '') {
							$ok = true;

							$sql = "INSERT INTO patient_tindakan_backup SELECT ?, now(), ?, * FROM patient_tindakan WHERE ptid=?";
							if($ok) $ok = $base->db->Execute($sql,array($this->S['userdata']->pid, $ket, $ptid));

							$sql = "DELETE FROM patient_tindakan WHERE ptid=?";
							if($ok) $ok = $base->db->Execute($sql,array($ptid));

							$sql="DELETE FROM bill_patient_row WHERE bill_id=? AND bphid=3";
							if($ok) $ok = $base->db->Execute($sql,array($ptid));
						}

            if($ok){
                $ok = $base->dbQuery("UPDATE bank_darah_pemberian SET is_retur='t' where kode_gk=".$kode_gk." AND no_kantong='".$id_kantong."' and kode_brg='".$kd_brg."' AND bdid=".$bdid);

                $ok = $base->dbQuery("UPDATE bank_darah_terima_detail SET hasil=null where kode_gk=".$kode_gk." AND no_kantong='".$id_kantong."' and kode_brg='".$kd_brg."'");
            }      
        }

        /*-----------------DEBUG-----------------*/
        if($base->db->debug)
        {
                $base->db->rollBackTrans();
                die('DEBUG');
        }
        /*-----------------DEBUG-----------------*/

        if($ok)
        {
                $base->db->CommitTrans();
                $error_msg = 'Data telah disimpan.';
        }
        else
        {
                $base->db->rollBackTrans();
                $error_msg = 'Data GAGAL disimpan.';
        }

        die("<script>alert('".$error_msg."');window.location.replace('index.php?mod=bank_darah&cmd=list_retur_darah&');</script>");

    }

    function sub_cancel_retur($base){
        // if($this->S['userdata']->pid==1)$base->db->debug=true;
        $kode_retur = $this->get_var('kode_retur');

        /*$cek_mutasi = $base->dbGetOne("SELECT count(a.kode_terima_detail) FROM bank_darah_terima_detail a,bank_darah_movement b WHERE a.kode_terima_detail=b.kode_terima_detail AND a.kode_terima ='".$kode_terima."'");

        if($cek_mutasi > 0){
            die("<script>alert('Cancel Penerimaan Gagal, Sudah Ada Pergerakan !');window.close();</script>");
        }*/


        $base->db->beginTrans();

        # start update status retur jadi false - isal
        $sql = "SELECT kode_pemberian,kode_gk,no_kantong,kode_brg FROM bank_darah_retur where kode_retur='".$kode_retur."'";
        $rs  = $base->dbQuery($sql);

        while(!$rs->EOF){
	    $kode_gk = $rs->fields['kode_gk'];
	    $kode_brg = $rs->fields['kode_brg'];
  	    $no_kantong = $rs->fields['no_kantong'];
	    $check_stock = $base->dbGetOne("SELECT SUM(vol) FROM bank_darah_stok WHERE kode_brg IN ('$kode_brg') AND no_kantong IN ('$no_kantong') AND kode_gk = $kode_gk");

	    if($check_stock <= 0){
		$base->db->rollbackTrans();
		die('<script language="JavaScript">alert(\'Stok dengan kode '.$kode.', no kantong '.$no_kantong.' tidak mencukup.\');window.close();</script>');
	    }
            $ok = $base->dbQuery("UPDATE bank_darah_pemberian SET is_retur='f' where kode_pemberian='".$rs->fields['kode_pemberian']."' and kode_gk='".$rs->fields['kode_gk']."' AND no_kantong='".$rs->fields['no_kantong']."' and kode_brg='".$rs->fields['kode_brg']."'");
            $hasil = $base->dbGetOne("SELECT hasil from bank_darah_pemberian where kode_pemberian='".$rs->fields['kode_pemberian']."' and kode_gk='".$rs->fields['kode_gk']."' AND no_kantong='".$rs->fields['no_kantong']."' and kode_brg='".$rs->fields['kode_brg']."'");

            $ok = $base->dbQuery("UPDATE bank_darah_terima_detail SET hasil=$hasil where kode_gk=".$rs->fields['kode_gk']." AND no_kantong='".$rs->fields['no_kantong']."' and kode_brg='".$rs->fields['kode_brg']."'");

					# start autocharge tindakan kantong darah - isal [13 januari 2022]
					if ($ok) {
						$kd_brg = $rs->fields['kode_brg'];
						$ptiid = $base->dbGetone("SELECT ptiid from mst_darah where kode_brg='".$kd_brg."'");

						if ($ptiid > 0) {
							$rs_tdk = $base->dbQuery("SELECT * FROM patient_tindakan_backup WHERE id_alat = '{$rs->fields['no_kantong']}' ORDER BY ptid DESC LIMIT 1");

							if($rs_tdk->fields['did']==5) $rs_tdk->fields['did']=54;
							$tm = date('Y-m-d H:i',time());

							$recptid = array();
							$recptid['regpid'] = $rs_tdk->fields['regpid'];
							// $recptid['doctor_id'] = $doctor_id;
							$recptid['doctor_id'] = $rs_tdk->fields['doctor_id'];
							$recptid['ptiid'] = $ptiid;
							$recptid['create_id'] = $recptid['modify_id'] = $_SESSION['userdata']->pid;
							$recptid['jumlah'] = 1;
							$recptid['is_tub'] = n;
							//$recptid['tgl_tindakan'] = 'now()';
							$recptid['tgl_tindakan'] = $tm;
							$recptid['did'] = 46;
							// $recptid['doctor_id_k'] = $nurse_id;
							$recptid['id_alat'] = $rs_tdk->fields['id_alat'];

							$periode_date = $this->_get_tanggal_periode_tarif($base,$rs_tdk->fields['regpid'],$tm);

							// $ttid = $base->dbGetone("SELECT ttid FROM person WHERE pid=".$doctor_id);
							$ttid = $base->dbGetone("SELECT ttid FROM person WHERE pid=".$rs_tdk->fields['doctor_id']);
							//$cek_tarif = $base->dbGetOne("SELECT COALESCE(pttid,0) FROM poly_tdk_tarif WHERE hcid=0 AND fgid={$record['fgid']} AND ttid=$ttid AND ptiid=".$ptiid);

							$hcid = $this->get_patient_default_hcid($base, $rs_tdk->fields['regpid']);
							$fgid = $base->dbGetOne("SELECT fgid FROM regpatient WHERE regpid = {$rs_tdk->fields['regpid']}");
							$cek_tarif = $base->dbGetOne("SELECT COALESCE(pttid,0)
															FROM poly_tdk_tarif 
															WHERE hcid={$hcid} AND fgid=$fgid AND ttid=$ttid AND ptiid = $ptiid 
																	AND periode_start <= '".$periode_date."' AND COALESCE(tarif_tdk,0) > 0
																	AND is_active = 't'
															ORDER BY periode_start DESC
															LIMIT 1");

							$tdkname = $base->dbGetOne("SELECT tdkname FROM poly_tdk_list WHERE ptiid=$ptiid");
							$fgname = $base->dbGetOne("SELECT fgname FROM firm_group WHERE fgid = $fgid");
							$ttname = $base->dbGetOne("SELECT ttname FROM tariff_type WHERE ttid=$ttid");

							if ($cek_tarif==NULL || $cek_tarif==0) {
                $base->db->rollBackTrans();
								die('<script language="JavaScript">alert(\'Proses Simpan Gagal! \\nJasa Dokter "'.$tdkname.'" untuk \\nGroup Tarif  "'.$fgname.'" dan Tipe Tarif  "'.$ttname.'" belum disetting.\');window.close();</script>');
							}

							$recptid['pttid'] = $cek_tarif;

							$sql = "SELECT * FROM patient_tindakan WHERE 1=2";
							$rs = $base->dbQuery($sql);
							$newsql = $base->db->getInsertSql($rs, $recptid);
							$ok = $base->dbQuery($newsql);
						}
					}
					# end autocharge tindakan kantong darah - isal [13 januari 2022]	

					$rs->movenext();
        }
        # end update status retur jadi false - isal

        # start hapus tabel stok bank darah - isal
        $ok = $base->dbQuery("INSERT INTO bank_darah_stok_backup SELECT *,'".$this->S['userdata']->pid."' as user_cancel,'now()' as waktu_cancel FROM bank_darah_stok WHERE reff_id='".$kode_retur."'");
        $ok = $base->dbQuery("DELETE FROM bank_darah_stok WHERE reff_id='".$kode_retur."'");
        # end hapus tabel stok bank darah - isal

        # start hapus tabel retur utd bank darah - isal
        $ok = $base->dbQuery("INSERT INTO bank_darah_retur_backup SELECT *,'".$this->S['userdata']->pid."' as user_cancel,'now()' as waktu_cancel FROM bank_darah_retur WHERE kode_retur='".$kode_retur."'");
        $ok = $base->dbQuery("DELETE FROM bank_darah_retur WHERE kode_retur='".$kode_retur."'");        
        # end hapus tabel retur utd bank darah - isal


        // echo $kode_terima;
        /*-----------------DEBUG-----------------*/
        if($base->db->debug)
        {
                $base->db->rollBackTrans();
                die('DEBUG');
        }
        /*-----------------DEBUG-----------------*/

        if($ok)
        {
                $base->db->CommitTrans();
                $error_msg = 'Data telah disimpan.';
        }
        else
        {
                $base->db->rollBackTrans();
                $error_msg = 'Data GAGAL disimpan.';
        }

        die("<script>alert('".$error_msg."');window.opener.location.reload();window.close();</script>");
    }

    function sub_cancel_order($base){
        // $base->db->debug=true;
        $no_order = $this->get_var('id');

        $tot_pemberian = $base->dbGetone("SELECT count(bdid) from bank_darah_pemberian where bdid='".$no_order."' AND is_retur is not true");
        if($tot_pemberian > 0){
            die("<script>alert('Cancel Order Gagal, Sudah Ada Pemakaian Darah, Harap Retur terlebih dahulu !');window.opener.location.reload();window.close();</script>");
        }

        $base->db->beginTrans();

        # start hapus tabel order bank darah - isal
        $ok = $base->dbQuery("INSERT INTO bank_darah_order_backup SELECT *,'".$this->S['userdata']->pid."' as user_cancel,'now()' as waktu_cancel FROM bank_darah_order WHERE bdid='".$no_order."'");
        $ok = $base->dbQuery("DELETE FROM bank_darah_order WHERE bdid='".$no_order."'");
        # end hapus tabel order bank darah - isal

        # start hapus tabel pemberian bank darah - isal
        $ok = $base->dbQuery("INSERT INTO bank_darah_pemberian_backup SELECT *,'".$this->S['userdata']->pid."' as user_cancel,'now()' as waktu_cancel FROM bank_darah_pemberian WHERE bdid='".$no_order."'");
        $ok = $base->dbQuery("DELETE FROM bank_darah_pemberian WHERE bdid='".$no_order."'");
        # end hapus tabel pemberian bank darah - isal


        // echo $kode_terima;
        /*-----------------DEBUG-----------------*/
        if($base->db->debug)
        {
                $base->db->rollBackTrans();
                die('DEBUG');
        }
        /*-----------------DEBUG-----------------*/

        if($ok)
        {
                $base->db->CommitTrans();
                $error_msg = 'Data telah disimpan.';
        }
        else
        {
                $base->db->rollBackTrans();
                $error_msg = 'Data GAGAL disimpan.';
        }

        die("<script>alert('".$error_msg."');window.opener.location.reload();window.close();</script>");
    }

    function sub_lap_pemakaian_darah($base)/*{{{*/
    {
        // $base->db->debug = true;
        if ($this->get_var('xls') == 'yes')
        {
          $tpl = $base->_get_tpl('bank_darah/lap_pemakaian_darah_xls.html');
          $tpl->defineDynamicBlock(array('row','xlshide'));
          $tpl->Assign('xlshide','');
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename=lap_pemakaian_darah.xls');

          $filename = $base->kcfg['basedir']."/images/style.css";
          $fd       = fopen ($filename, "r");
          $css      = fread ($fd, filesize ($filename));
          fclose ($fd);
          $filename = $base->kcfg['basedir']."assets/styles/reset.css";
          $fd       = fopen ($filename, "r");
          $css     .= fread ($fd, filesize ($filename));
          fclose ($fd);
          $filename = $base->kcfg['basedir']."assets/styles/frame.css";
          $fd       = fopen ($filename, "r");
          $css     .= fread ($fd, filesize ($filename));
          fclose ($fd);
          $newtpl   = $base->_get_tpl('one_var.html');
          $newtpl->assign('ONE'  , '<html><head><style>'.$css.'</style></head><body>');
          $newtpl->parseConcat();
        }
        else
        {
            $tpl = $base->_get_tpl('bank_darah/lap_pemakaian_darah.html');
        }

        $tpl ->defineDynamicBlock('row');

        $dp = new dateparse;

        $start = $this->get_var('startdate', date('d-m-Y'));
        $end = $this->get_var('enddate', date('d-m-Y'));

        $tgl = explode('-',$start);
        $tgl2 = explode('-',$end);

        $startdate = $tgl[2].'-'.$tgl[1].'-'.$tgl[0];
        $enddate = $tgl2[2].'-'.$tgl2[1].'-'.$tgl2[0];

        $pid = trim($this->get_var('pid'));//untuk menghilangkan spasi
        if($this->get_var('pid') != '')
        {
            $no_id = substr($pid,0,-9);
            if($no_id == '9000')
            {
                $rm_pas = substr($this->get_var('pid'),-9);
            }
            else
            {
                $rm_pas = $this->get_var('pid');
            }
        }
        //$regpid = $this->get_reg_id($base,$regpid);
        $pid = preg_replace("/\D/","",$rm_pas);
        //end icep
	$nama=$this->get_var('nama');
	$doctor_id=$this->get_var('doctor_id');
	$ifirm_id = $this->get_var('ifirm_id');
        $is_inp = $this->get_var('is_inp');

        $sqltp = "SELECT 'Rawat Inap' AS name, 't' AS id UNION
                SELECT 'Rawat Jalan'  AS name, 'f' AS id UNION
                SELECT 'IGD'  AS name, 'z' AS id
                ORDER BY id";
        $rstp = $base->dbQuery($sqltp);
        $cbtypereg = $rstp->getMenu2('is_inp', $is_inp, true, false, 0, 'class="textbox" id="is_inp"');

	$sql = "SELECT nama,pid FROM list_dokter";
        $rss = $base->dbquery($sql);
        $cb_dpjp = $rss->getMenu2('doctor_id', $doctor_id, true, false, 0, 'class="textbox" id="doctor_id"');

				$sql = "SELECT ifirm_name as name, ifirm_id as id FROM insurance_firm UNION ALL SELECT 'UMUM' as name, -1 as id ORDER BY id";
        $rss = $base->dbquery($sql);
        $cb_penjamin = $rss->getMenu2('ifirm_id', $ifirm_id, true, false, 0, 'class="textbox" id="ifirm_id"');


        $tpl->assign(array(
            'VSTART'              => $start,
            'VEND'                => $end,
            'pid'               => $this->get_var('pid'),
            'nama'              => $nama,
	    'CBTYPE_REG'        => $cbtypereg,
	    'CB_DPJP'           => $cb_dpjp,
			'CB_PENJAMIN'				=> $cb_penjamin,
	    'doctor_id'         => $doctor_id,
        ));

        $addsql = "";
        if ($pid != "") $addsql .= " AND r.pid = ".$pid;

        if ($nama != "") $addsql .= " AND LOWER(CASE WHEN r.pid = 0 THEN r.nama_bebas ELSE p.name_real END) ILIKE LOWER('%$nama%')";

	if ($doctor_id != "") $addsql .= " AND r.doctor_id = ".$doctor_id;

        if ($is_inp == "t") $addsql .= " AND r.is_inpatient = 't'";
        elseif ($is_inp == "f") $addsql .= " AND r.is_inpatient = 'f' AND r.current_dept_nr <> 18";
        elseif ($is_inp == "z") $addsql .= " AND r.is_inpatient = 'f' AND r.current_dept_nr = 18";

			if($ifirm_id){
				if($ifirm_id == -1){
					$addsql .= " AND r.ifirm_id IS NULL";
				}else{
					$addsql .= " AND r.ifirm_id = $ifirm_id";
				}
			}

        $sql = "SELECT e.tgl_pengambilan as tanggal,e.no_kantong,(CASE WHEN g.ifirm_name IS NOT NULL THEN g.ifirm_name ELSE 'UMUM' END) as jenis_bayar
                    , r.pid,get_name(r.pid) as nama,AGE(p.date_birth) as umur,b.gol_darah,b.rhesus,f.nama_jenis,e.hasil,e.keterangan
                    ,r.is_inpatient, c.name_formal as department,d.class_name||' / '||d.room_prefix||' / '||d.bed_prefix  as ruangan, pp.name_real as dpjp, r.no_reg
               FROM bank_darah_order a
              INNER JOIN bank_darah_pemberian e ON e.bdid=a.bdid
              INNER JOIN mst_darah b ON e.kode_brg=b.kode_brg
              INNER JOIN regpatient r ON r.regpid=a.regpid
	      INNER JOIN person p ON p.pid=r.pid
	      INNER JOIN person pp ON r.doctor_id = pp.pid
              INNER JOIN mst_jenis_darah f ON b.kode_jenis=f.kode_jenis
              LEFT JOIN department c ON r.current_dept_nr=c.did
              LEFT JOIN vhotel_allbed d ON r.current_bed_nr=d.hbid
              LEFT JOIN insurance_firm g ON r.ifirm_id=g.ifirm_id
               WHERE date(e.tgl_pengambilan) between date('".$startdate."') AND date('".$enddate."') $addsql
                --GROUP BY e.tgl_pengambilan,e.no_kantong,r.pid,r.is_inpatient, c.name_formal,d.class_name,d.room_prefix,d.bed_prefix
               ORDER BY e.tgl_pengambilan";
        $rs = $base->dbQuery($sql);

        $no = 1;

        if($rs->EOF){
            $tpl->assign('row','<tr><td align="center" colspan="8">Tidak ada data</td></tr>');
        }

        while(!$rs->EOF){
            $tpl->assignDynamic('row',array(
                'VNO'           => $no++,
                'VJENIS_BAYAR'  => $rs->fields['jenis_bayar'],
                'VTGL'          => $dp->dbtstamp2stringina($rs->fields['tanggal']),
                'VNO_RM'        => $this->get_medical_record_id($rs->fields['pid']),
                'VNAMA'         => $rs->fields['nama'],
                'VGOL_DARAH'    => $rs->fields['gol_darah'],
                'VRHESUS'       => $rs->fields['rhesus']=='t' ? 'Positif' : 'Negatif',
                'VJENIS_DARAH'  => $rs->fields['nama_jenis'],
                'VNO_KANTONG'   => $rs->fields['no_kantong'],
                'VDEPARTMENT'   => $rs->fields['is_inpatient']=='t' ? $rs->fields['ruangan'] : $rs->fields['department'],
                'VNO_ORDER'     => str_pad($rs->fields('bdid'),6,"0", STR_PAD_LEFT),
                'VUMUR'         => substr($rs->fields('umur'), 0, 3),
                'VHASIL'        => $rs->fields['hasil']==1 ? 'Compatible' : 'Incompatible',
		'VKET'          => $rs->fields['keterangan'],
		'VDPJP'         => $rs->fields['dpjp'],
		'VNOREG'        => $rs->fields['no_reg']
            ));

            $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }

        $this->tpl = $tpl;
    }/*}}}*/

    function sub_lap_stok($base){
				// if($this->S['userdata']->pid == 1)$base->db->debug=true;
				$xls = $this->get_var('xls');
        if ($xls == 'yes')
        {
          $tpl = $base->_get_tpl('bank_darah/lap_stok_xls.html');
          $tpl->defineDynamicBlock('REKAP_HIDE');
          $tpl2 =& $tpl->defineDynamicBlock('row');
					$tpl3 =& $tpl2->defineDynamicBlock("REKAP_HIDE2");

          // $tpl->Assign('xlshide','');
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename=lap_stok.xls');

          $filename = $base->kcfg['basedir']."/images/style.css";
          $fd       = fopen ($filename, "r");
          $css      = fread ($fd, filesize ($filename));
          fclose ($fd);
          $filename = $base->kcfg['basedir']."assets/styles/reset.css";
          $fd       = fopen ($filename, "r");
          $css     .= fread ($fd, filesize ($filename));
          fclose ($fd);
          $filename = $base->kcfg['basedir']."assets/styles/frame.css";
          $fd       = fopen ($filename, "r");
          $css     .= fread ($fd, filesize ($filename));
          fclose ($fd);
          $newtpl   = $base->_get_tpl('one_var.html');
          $newtpl->assign('ONE'  , '<html><head><style>'.$css.'</style></head><body>');
          $newtpl->parseConcat();
        }
        else
        {
						/*
						if($this->S['userdata']->pid == 1){
	            $tpl = $base->_get_tpl('bank_darah/lap_stok_new.html');
						}else{
						*/
							$tpl = $base->_get_tpl('bank_darah/lap_stok.html');
						// }	
            $tpl->defineDynamicBlock('row');
        }

        $start = $this->get_var('startdate', date('d-m-Y'));
        $end = $this->get_var('enddate', date('d-m-Y'));
        $kd_terima = $this->get_var('kd_terima');
        $key_name = $this->get_var('key_name');
        $versi = $this->get_var('versi','2');
        $dp = new dateparse;
  // $cek_so = $base->dbGetone("SELECT count(lsoid) from bank_darah_stok_opname where is_freeze is true");
  // if($cek_so > 0){
  //   die("<script>alert('Sedang Berlangsung Proses Stok Opname.');window.location.replace('index.php?mod=bank_darah');</script>");
  // }

        $tpl->assign(array(
            'VSTART'  => $start,
            'VEND'    => $end,
            'kd_terima'    => $kd_terima,
            'key_name'    => $key_name,
            'CHK_VERSI1'    => $versi=='1' ? 'checked="checked"' : '',
            'CHK_VERSI2'    => $versi=='2' ? 'checked="checked"' : '',
            'disp_laporan'   => $versi =='2' ? 'none' : '',
						'disp_rekap'   => $versi !='2' ? 'none' : '',
            'disp_qty'   => $versi =='2' ? '' : 'none',
        ));

				if ($versi == 2 && $xls == 'yes') $tpl->assign('REKAP_HIDE', '');

        if($key_name!=''){
            $addsql .="AND (upper(b.kode_brg) like '%%".strtoupper($key_name)."%%' OR upper(b.nama_brg) like '%%".strtoupper($key_name)."%%') ";
        }

        if($versi==2){
            $add_qty =",SUM(a.vol) as qty";
            $add_field ="";
        }else{
            $add_qty ="";
						$addsql2 = "AND a.vol=1";
            $add_field =",a.no_kantong,a.vol";
            $add_field2 =",a.vol as qty,
							(SELECT z.tgl_aftap FROM bank_darah_terima_detail z where a.no_kantong=z.no_kantong ORDER BY tgl_aftap DESC LIMIT 1) as tgl_aftap,
							(SELECT z.tgl_expired FROM bank_darah_terima_detail z where a.no_kantong=z.no_kantong ORDER BY tgl_expired DESC LIMIT 1) as tgl_expired,
							(SELECT z.harga FROM bank_darah_terima_detail z where a.no_kantong=z.no_kantong ORDER BY tgl_expired DESC LIMIT 1) as harga";
        }

        $sql = "SELECT b.nama_brg,c.nama_jenis as jenis_darah,b.gol_darah,(CASE WHEN b.rhesus ='t' THEN 'Positif' ELSE 'Negatif' END) as rhesus $add_qty $add_field $add_field2
                FROM bank_darah_stok a,mst_darah b,mst_jenis_darah c
                WHERE a.kode_brg=b.kode_brg AND b.kode_jenis=c.kode_jenis
                AND date(a.trans_date) <= date('".$end."') $addsql $addsql2
                GROUP BY b.nama_brg,c.nama_jenis,b.gol_darah,b.rhesus $add_field
                ORDER BY b.nama_brg ASC $add_field";
        $rs  = $base->dbQuery($sql);

        /*if(!empty($this->P))    $arr=$this->P;
        else if(!empty($this->Q))   $arr=$this->Q;
        foreach($arr as $k => $v){
                if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
        }
        $link .= $add_link;
        global $QUERY_STRING;
        $QUERY_STRING = $link;
        if ($this->get_var('xls') == 'yes')
        {
            $rs  = $base->dbQuery($sql);
            #echo 'xls==>'.$sql;
            }
        else
        {
            #echo 'bukan xls==>'.$sql;
            $p = new TeraNavbar($base,'row');
            $p->show_page_num = false;
            $maxnum = 50;
            $rs = $p->Execute($sql,$maxnum,$maxnum);
            $l = "";
            $links = $p->getlinks("all", "on");
            for ($y = 0; $y < count($links); $y++)
            {
                $l .= $links[$y] . "&nbsp;&nbsp;";
            }
            $tpl->assign('PREVNEXT',$l);
        }

        $no=1*$arr['row']*30;*/

        $kode_terima = '';

        if($rs->EOF){
            $tpl->assign('row', '<tr><td align="center" colspan="4">Data Tidak Ditemukan</td></tr>');
        }
        while (!$rs->EOF){
            if($kode_terima != $rs->fields['kode_terima']){
                $tpl->assignDynamic('row',array(
                    'vtgl_aftap'    => $dp->iddate2isodate($rs->fields['tgl_aftap']),
                    'vtgl_expired'    => $dp->iddate2isodate($rs->fields['tgl_expired']),
                    'vgol_darah'   => $rs->fields['gol_darah'],
                    'vno_kantong'    => $rs->fields['no_kantong'],
                    'vnama_item'     => $rs->fields['nama_brg'],
                    'vrhesus'  => $rs->fields['rhesus'],
                    'vjenis_darah'   => $rs->fields['jenis_darah'],
                    'vqty'           => $rs->fields['qty'],
										'vqtyin'           => ($rs->fields['qty'] > 0)? $rs->fields['qty'] : '',
										'vqtyout'           => ($rs->fields['qty'] < 0)? $rs->fields['qty']*-1 : '',
                    'vharga'         => $rs->fields['harga'],
                    'disp_id'        => '',
                    'disp_laporan'   => $versi =='2' ? 'none' : '',
                    'disp_qty'   => $versi =='2' ? '' : 'none',
                ));
            }else{
                $tpl->assignDynamic('row',array(
                    'vtgl_aftap'    => $dp->iddate2isodate($rs->fields['tgl_aftap']),
                    'vtgl_expired'    => $dp->iddate2isodate($rs->fields['tgl_expired']),
                    'vgol_darah'   => $rs->fields['gol_darah'],
                    'vno_kantong'    => $rs->fields['no_kantong'],
                    'vnama_item'     => $rs->fields['nama_brg'],
                    'vjenis_darah'   => $rs->fields['jenis_darah'],
                    'vrhesus'  => $rs->fields['rhesus'],
                    'vqty'  => $rs->fields['qty'],
										'vqtyin'           => ($rs->fields['qty'] > 0)? $rs->fields['qty'] : '',
                    'vqtyout'           => ($rs->fields['qty'] < 0)? $rs->fields['qty']*-1 : '',
                    'vharga'         => number_format($rs->fields['harga'], 0, ',', '.'),
                    'disp_id'        => '',
                    'disp_id'        => 'none',
                    'disp_laporan'   => $versi =='2' ? 'none' : '',
                    'disp_qty'   => $versi =='2' ? '' : 'none',
                ));
            }
            $kode_terima = $rs->fields['kode_terima'];
						if ($xls == 'yes' && $versi == 2) $tpl2->assign('REKAP_HIDE2', '');

            $tpl->parseConcatDynamic('row');
						if ($xls == 'yes' && $versi == 2) $tpl3->emptyparsedpage();
            $rs->moveNext();
        }

        $this->tpl = $tpl;
    }

    function sub_update_status($base){
        $id = $this->get_var('id');
        $status = $this->get_var('status');

        $tot_pemberian = $base->dbGetone("SELECT count(bdid) from bank_darah_pemberian where bdid='".$id."' AND is_retur is not true");
        if($tot_pemberian > 0){
            die("<script>alert('Update Gagal, Sudah Ada Pemakaian Darah.');window.opener.location.reload();window.close();</script>");
        }

        $base->db->beginTrans();

        # start update status crossmatch dan siap diambil bank darah - isal [10 januari 2023]
        if($status==1){
            $ok = $base->dbQuery("UPDATE bank_darah_order SET is_crossmatch='t',tgl_crossmatch='now()',user_crossmatch='".$this->S['userdata']->pid."' WHERE bdid='".$id."' AND is_crossmatch is not true");
        }else{
            $ok = $base->dbQuery("UPDATE bank_darah_order SET is_ambil='t',tgl_ambil='now()',user_ambil='".$this->S['userdata']->pid."' WHERE bdid='".$id."' AND is_crossmatch is true and is_ambil is not true");
        }
        # end update status crossmatch dan siap diambil bank darah - isal [10 januari 2023]

        // echo $kode_terima;
        /*-----------------DEBUG-----------------*/
        if($base->db->debug)
        {
                $base->db->rollBackTrans();
                die('DEBUG');
        }
        /*-----------------DEBUG-----------------*/

        if($ok)
        {
                $base->db->CommitTrans();
                $error_msg = 'Data Berhasil disimpan.';
        }
        else
        {
                $base->db->rollBackTrans();
                $error_msg = 'Data Gagal disimpan.';
        }

        die("<script>alert('".$error_msg."');window.opener.location.reload();window.close();</script>");
    }

    function sub_list_alergi_darah($base){
	    $tpl = $base->_get_tpl('bank_darah/list_alergi_darah.html');

	    $tpl->defineDynamicBlock(array('row'));

	    $dp = new dateparse;

	    $name=$this->get_var('name');
	    $status= $this->get_var('status', '0');

	    $tpl->assign(array(
	    	'VNAMA'	=> $name,
		'VSTATUS0'  =>$status == '0' ? 'checked="checked"' : '',
	        'VSTATUS1'  =>$status == 't' ? 'checked="checked"' : '',
        	'VSTATUS2'  =>$status == 'f' ? 'checked="checked"' : '',
	    ));

	    if ($name != "")
            {
                $addsql .= " AND upper(reaksi_alergi) LIKE '%".strtoupper($name)."%' ";
	    }

	    if ($status == "t")
            {
                $addsql .= " AND is_aktif = 't' ";
            }
            else if ($status == "f")
            {
                $addsql .= " AND is_aktif != 't' ";
	    }

	    $sql = "SELECT *,get_name(create_id) as userinput,get_name(modify_id) as useredit FROM mst_alergi_darah WHERE 1=1";
	    $rs  = $base->dbQuery($sql);
	    
	    $no = 1;
	    if($rs->EOF){
       	     $tpl->assign('row', '<tr><td align="center" colspan="5">Data Tidak Ditemukan</td></tr>');
            }

	    while(!$rs->EOF){
		$tpl->assignDynamic('row',array(
			'bg_aktif'        => $rs->fields['is_aktif']=='t' ? '' : '#f7acac',
			'VNO'       => $no++,
			'VREAKSI_ALERGI'	=> $rs->fields['reaksi_alergi'],
			'VIS_AKTIF' => $rs->fields['is_aktif'],
			'VKATEGORI'	=> $rs->fields['kategori'],
			'VUSERINPUT'=> $rs->fields['userinput'].' <br><p1 style="color:red">['.$dp->dbtstamp2stringlong($rs->fields['create_time']).']</p1>',
			'VUSERUPDATE'=> $rs->fields['modify_time'] !='' ? $rs->fields['useredit'].' <br><p1 style="color:red">['.$dp->dbtstamp2stringlong($rs->fields['modify_time']).']</p1>' : '',
			'VMADID'    => $rs->fields['madid'],
		));

		$tpl->parseConcatDynamic('row');
	        $rs->movenext();		
	    }

	$this->tpl = $tpl;
    }

    function sub_add_reaksi_alergi($base){
	$tpl = $base->_get_tpl('bank_darah/add_reaksi_alergi.html');

	$reaksi_alergi = $this->get_var('reaksi_alergi');	    
        $is_aktif = $this->get_var('is_aktif','t');
        $act      = $this->get_var('act',1);
	$is_edit      = $this->get_var('is_edit');
	$madid	  = $this->get_var('madid',0);
	$kategori = $this->get_var('kategori');

	$sql = "select * from mst_alergi_darah where madid='".$madid."'";
	$rs = $base->dbQuery($sql);

	$sql_kat  = "SELECT 'I' as kategori,'I' as id
                      UNION ALL
		      SELECT 'II' as kategori,'II' as id
		      UNION ALL
                      SELECT 'III' as kategori,'III' as id";
        $rs_kat  = $base->dbQuery($sql_kat);
	$cb_kat  = $rs_kat->getMenu2('kategori',$kategori,false,false,0,'class="textbox"');

	$tpl->Assign(array(
	    'CHK_AKTIF1'    => $is_aktif =='t' ? 'checked' :'',
            'CHK_AKTIF2'    => $is_aktif !='t' ? 'checked' :'',
            'ACT'           => $act,
	    'IS_EDIT'       => $act=='2' ? 't' : 'f',

	    'CB_KAT'	    => $cb_kat,
	    'VREAKSI_ALERGI'=> $reaksi_alergi,
	    'vmadid'	    => $madid,
	));

	$record = array();
	$record['reaksi_alergi'] = $reaksi_alergi;
	$record['kategori'] = $kategori;
	$record['is_aktif'] = $is_aktif;

	if($act=='1' && $reaksi_alergi!=''){
            $record['create_id']   = $this->S['userdata']->pid;
            $record['create_time']   = 'now()';

            $sql = "select * from mst_alergi_darah where 1=1";
            $rs = $base->dbQuery($sql);
            $sqlu = $base->db->getInsertSql($rs, $record);

            $ok = true;
            $ok=$base->dbquery($sqlu);           

            if($ok){
                die("<script>alert('Data Berhasil Disimpan !');window.location.replace('index.php?mod=bank_darah&cmd=list_alergi_darah');</script>");
            }else{
                die("<script>alert('Data Gagal Disimpan !');history.back(-1);</script>");
            }
        }

        if($is_edit=='t'){
            $record['modify_id']   = $this->S['userdata']->pid;
            $record['modify_time']   = 'now()';

            $sql = "select * from mst_alergi_darah where madid='".$madid."'";
            $rs = $base->dbQuery($sql);
            $sqlu = $base->db->getUpdateSql($rs, $record);

            $ok = true;
            $ok=$base->dbquery($sqlu);            

            if($ok){
                die("<script>alert('Data Berhasil Disimpan !');window.location.replace('index.php?mod=bank_darah&cmd=list_alergi_darah');</script>");
            }else{
                die("<script>alert('Data Gagal Disimpan !');history.back(-1);</script>");
            }
        }

	$this->tpl = $tpl;
    }

    function sub_update_alergi($base){
			// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
	    $tpl = $base->_get_tpl('bank_darah/update_alergi.html');
	    $bdid = $this->get_var('bdid');
	    $regpid = $this->get_var('regpid');
			$base->db->beginTrans();

	    $sql_alergi = "SELECT reaksi_alergi, madid FROM mst_alergi_darah where is_aktif is true";
			$rs_alergi  = $base->dbQuery($sql_alergi);
			$cb_alergi  = $rs_alergi->getMenu2('madid',$madid,true,false,0,'class="textbox" id="madid"');

	    $tpl->assign(array(
	    	'bdid'	=> $bdid,
				'regpid' => $regpid,
				'CB_ALERGI'   => $cb_alergi,
	    ));

	    if($this->get_var('act')=='yes'){
				$date_now = 'now()';
				$userid = $_SESSION["userdata"]->pid; 

	    	$rec = array();
				$rec["is_terima"] = "t";
				$rec["tgl_terima"] = $date_now;
				$rec["user_terima"] = $userid;
				$rec["is_reaksi"] = 't';
				$rec["madid"] = $this->get_var('madid');

				$sql = "select * from bank_darah_order where bdid='".$bdid."'";
				$rs = $base->dbQuery($sql);
				$sqlu = $base->db->getUpdateSql($rs, $rec);

				$ok = true;
				$ok=$base->dbquery($sqlu);

				if ($ok) {
					$alergi = $base->dbGetOne("SELECT reaksi_alergi FROM mst_alergi_darah where madid = {$rec['madid']}");
					$pid = $base->dbGetOne("SELECT pid FROM regpatient where regpid = {$regpid} LIMIT 1");
					$cek = $base->dbGetOne("SELECT TRUE FROM patient_alergi WHERE data = 'Other : Darah' AND pid = {$pid}");
					if ($cek != 't') {
						$rs_alg = $base->dbQuery("SELECT * FROM patient_alergi WHERE 1=2");
						$rec_alg = array(
							'regpid' => $regpid,
							'pid' => $pid,
							'tipe' => 1,
							'data' => 'Other : Darah',
							'severity' => 1,
							'nature_of_reaction' => $alergi,
							'entry_by' => $this->S['userdata']->pid,
							'entry_time' => 'now()',
						);
						$sql_alg = $base->db->getInsertSQL($rs_alg, $rec_alg);
						$ok = $base->dbQuery($sql_alg);
					}
				}

				if ($base->db->debug) {
					$base->db->rollbackTrans();
					die('D.E.B.U.G');
				}

				$base->db->commitTrans();

				if($ok){
					die("<script>alert('Data Berhasil Disimpan !');window.opener.location.reload();window.close();</script>");
				}else{
					die("<script>alert('Data Gagal Disimpan !');history.back(-1);</script>");
				}


	    }

			$this->tpl = $tpl;
    }

    function sub_getUpdateOrder($base)/*{{{*/
  {
        $sql = "SELECT a.tgl_order, a.tgl_diperlukan,a.jenis_darah,a.gol_darah, b.is_inpatient, c.dept_code, d.class_name AS nama_kelas,
                                (COALESCE(d.room_prefix, '') || ' ' || COALESCE(d.room_nr, '')) AS nama_ruangan,
                                (CASE WHEN b.pid = 0 THEN b.nama_bebas ELSE e.name_real END) AS nama_pasien,
				--STRING_AGG(g.lpname, ', ') AS param, 
			h.name_real AS nama_dokter
                        FROM bank_darah_order a
                        JOIN regpatient b ON b.regpid = a.regpid
                        JOIN department c ON c.did = b.current_dept_nr
                        LEFT JOIN vhotel_allbed d ON b.current_bed_nr = d.hbid
                        JOIN person e ON e.pid = b.pid
                        LEFT JOIN person h ON b.doctor_id = h.pid
                        WHERE a.tgl_order > NOW() - INTERVAL '15 second'
                        GROUP BY a.tgl_order, a.tgl_diperlukan,a.jenis_darah,a.gol_darah,b.is_inpatient, c.dept_code, nama_kelas,
                                nama_ruangan, nama_pasien, nama_dokter
                        ORDER BY a.tgl_order DESC";
    $rs = $base->dbQuery($sql);

    if(!$rs->EOF)
    {
	     $ret = "-= Ada Order Baru =-";

      if ($rs->fields['is_inpatient'] == 't')
                $layanan = "Rawat Inap - ".$rs->fields['nama_kelas']." - ".$rs->fields['nama_ruangan'];
        else
        {
                        $tipe = $rs->fields['dept_code'];
                        if ($tipe == "ugd") $layanan = "I.G.D";
                        elseif ($tipe == "RI") $layanan = "Rawat Inap";
                        elseif ($tipe == "mcu") $layanan = "Medical Check Up";
                        else $layanan = "Poliklinik";
        }

        //$ret .= "\n LAB : ".$rs->fields['is_pa'];
        $ret .= "\n Tanggal Diperlukan : ".date('d-M-Y', strtotime($rs->fields['tgl_diperlukan']));
        $ret .= "\n Layanan : ".$layanan;
        $ret .= "\n Pasien : ".$rs->fields['nama_pasien'];
	$ret .= "\n Jenis Darah : ".$rs->fields['jenis_darah'];
	$ret .= "\n Gol Darah : ".$rs->fields['gol_darah'];
        $ret .= "\n DPJP : ".$rs->fields['nama_dokter'];
    }

    echo $ret;
    exit();
  }/*}}}*/

	function sub_label_darah($base) /*{{{*/
	{
			require('code128.php');
			$pdf=new PDF_Code128('P', 'mm', array(69,42));
			$pdf->AddPage();
			$pdf->SetLeftMargin(4);
			$pdf->SetRightMargin(4);
			$pdf->setY(8);
			$pdf->SetAutoPageBreak(false);

			$bdpid = $this->get_var('bdpid');
			$rs = $base->dbQuery("SELECT a.bdpid, a.no_kantong, b.nama_brg, d.vol, format_rm(e.pid) AS norm, f.name_real AS nama_pasien
          , f.title, f.date_birth, get_name(a.create_id) AS nama_user, a.tgl_pengambilan::date, a.tgl_pengambilan::date
					, (CASE WHEN a.hasil = 1 THEN 'Compatible' WHEN a.hasil = 2 THEN 'Incompatible' ELSE NULL END) AS hasil
					, COALESCE(g.room_prefix, h.name_formal) AS room_prefix
          , (SELECT z.tgl_expired FROM bank_darah_terima_detail z
            WHERE a.no_kantong = z.no_kantong
            ORDER BY tgl_expired DESC LIMIT 1) AS expire_date
        FROM bank_darah_pemberian a
        INNER JOIN mst_darah b ON a.kode_brg = b.kode_brg
        INNER JOIN mst_jenis_darah c ON b.kode_jenis = c.kode_jenis
        INNER JOIN bank_darah_order d ON a.bdid = d.bdid
        INNER JOIN regpatient e ON d.regpid = e.regpid
        INNER JOIN person f ON e.pid = f.pid
        LEFT JOIN vhotel_allbed g ON e.current_bed_nr = g.hbid
        INNER JOIN department h ON e.current_dept_nr = h.did
        WHERE 1=1
          AND a.bdpid = {$bdpid} AND a.is_retur IS NOT TRUE
        ORDER BY bdpid ASC");

			$d = new dateparse;
			$rs->fields['expire_date'] = $d->iddate2isodate($rs->fields['expire_date']);
			$rs->fields['date_birth'] = $d->iddate2isodate($rs->fields['date_birth']);
			$rs->fields['tgl_pengambilan'] = $d->iddate2isodate($rs->fields['tgl_pengambilan']);

			$space = 3;

			$pdf->SetFont('Arial', 'B', 8);
			$pdf->ln(0);
			$pdf->Cell(8, 1, "No");
			$pdf->Cell(0, 1, ": {$rs->fields['no_kantong']}");
			$pdf->ln(0);
			$pdf->Cell(0, 1, "{$rs->fields['nama_brg']}", '', 0, 'R');

			$pdf->SetFont('Arial', '', 8);
			$pdf->ln($space);
			$pdf->Cell(8, 1, "Exp");
			$pdf->Cell(0, 1, ": {$rs->fields['expire_date']}");

			$pdf->SetFont('Arial', 'B', 7);
			$pdf->ln(8);
			$rs->fields['nama_pasien'] = $this::ellipsisText($rs->fields['nama_pasien'], 36).", ".$rs->fields['title'];
			$pdf->Cell(0, 1, "{$rs->fields['nama_pasien']}");

			$pdf->ln($space);
			$pdf->Cell(0, 1, "({$rs->fields['norm']} / {$rs->fields['date_birth']})");

			$pdf->ln($space);
			$pdf->Cell(0, 1, "Hasil : {$rs->fields['hasil']}");

			$pdf->SetFont('Arial', 'B', 6);
			$pdf->ln(8);
			$pdf->Cell(0, 1, "{$rs->fields['room_prefix']}", '', 0, 'R');

			$pdf->SetFont('Arial', '', 6);
			$pdf->ln($space);
			$pdf->Cell(0, 1, "Pemeriksa : {$rs->fields['nama_user']}");
			$pdf->Cell(0, 1, "Tgl Periksa : {$rs->fields['tgl_pengambilan']}", '', 0, 'R');

			$ok = $pdf->Output($file, 'I');
	} /*}}}*/

	static function ellipsisText($name, $limit) {
		if(strlen($name) > $limit) {
			$name = substr($name, 0, $limit)."...";
		}
		return $name;
	}

  }    

?>
