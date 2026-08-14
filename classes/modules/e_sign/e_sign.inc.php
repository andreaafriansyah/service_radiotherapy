<?php

    loadClass('navbar.teranavbar');
    loadClass('dateparse');
    loadClass('esign');

  class e_sign extends modules
  {
    var $tpl     = "";
    var $cfg;
    var $cfg_doc_exp = 3; // ini default, disetnya di controller
    var $modname = "Esign";
  	var $errmsg  = "";
    var $status_doc  = array( 
                            1 => 'Belum diajukan',
                            2 => 'Sudah diajukan',
                            3 => 'Sudah di tanda tangan',
                        );
    var $status_sign  = array( 
                            0 => 'Waiting',
                            1 => 'Signed',
                        );
    var $status_sign_disp  = array( 
                            0 => '<div style="font-weight: bold; color: blue">Waiting</div>',
                            1 => '<div style="font-weight: bold; color: green">Signed</div>',
                        );
    var $status_req  = array( 
                            0 => 'Waiting',
                            1 => 'Partial',
                            2 => 'Finished',
                        );
    var $status_req_color  = array( 
                            0 => 'blue',
                            1 => 'orange',
                            2 => 'green',
                        );
    var $status_req_disp  = array( 
                            0 => '<div style="font-weight: bold; color: blue">Waiting</div>',
                            1 => '<div style="font-weight: bold; color: orange">Partial</div>',
                            2 => '<div style="font-weight: bold; color: green">Finished</div>',
                        );
    var $status_exp  = array( 
                            1 => 'Expired',
                            2 => 'Not Expired',
                        );
    var $status_exp_disp  = '<div style="font-weight: bold; color: red">Expired</div>';

    //parameter 'base' is a caller class that extends base class
    function e_sign (&$base, $submenu= "") /*{{{*/
    {
        if (!defined("BASE_LOADED")) die("esign: base class not loaded");

        //run parent's constructor
        $this->Modules();

        if (method_exists($this, "sub_$submenu")) {
            $func = "sub_$submenu";
            $this->$func($base);
        } else
            htmldie("esign: no submenu '$submenu' function");

        return $this;
    } /*}}}*/

    /** controller, sub command dari module ini dari param 'cmd',
    *  dibuat spy file xml tdk terlalu banyak
    */
    function sub_controller($base) /*{{{*/
    {
        $submenu = $this->get_var('cmd','','txt');

        $this->cfg = json_decode($base->dbGetOne("SELECT data FROM configs_rs WHERE confname='esign_configs'"));
        $this->cfg_doc_exp = $this->cfg->esign_document_expired_in_days;

        if (method_exists($this, "sub_$submenu") && (!eregi('controller', $submenu))) {
            $func = "sub_$submenu";
            $this->$func($base);
        } else
            return $this->sub_view_flow($base);
    } /*}}}*/

    function sub_view_flow ($base) /*{{{*/
    {
        $tpl = $base->_get_tpl('module_flow.html');
        $tpl->assign('IMG', $base->getLang('e-Sign'));
        $this->info_rs($base,$tpl);

        $this->tpl =& $tpl;
    } /*}}}*/

    function sub_esign_menu($base)/*{{{*/
    {
      $tpl = $base->_get_tpl("top_menu.html");
      $tpl->defineDynamicBlock('lst');

      $esign_is_registered = $base->dbGetOne("SELECT esign_is_registered FROM person WHERE pid = ".$this->S['userdata']->pid."");

      $menus = array(
        $base->getLang('Pengajuan')         => array('daftar_tunggu_pasien_igd.png','?mod=e_sign&cmd=pengajuan&'.MYSID),
        $base->getLang('Riwayat')           => array('daftar_tunggu_pasien_igd.png','?mod=e_sign&cmd=riwayat&'.MYSID),
        $base->getLang('Monitoring Dokumen')   => array('daftar_tunggu_pasien_igd.png','?mod=e_sign&cmd=monitoring&'.MYSID),
        $base->getLang('Cek Registrasi Status') => array('daftar_tunggu_pasien_igd.png','?mod=e_sign&cmd=check_register_status&'.MYSID),
      );

    if ($this->S['userdata']->esign_configs->driver == 'privy' && (!$esign_is_registered || $esign_is_registered == 'f')) {
        $menus = array(
            $base->getLang('Registrasi e-Sign') => array('daftar_tunggu_pasien_igd.png', '?mod=e_sign&cmd=redirect_register_user&'.MYSID)
        );
    }

    if ($_SESSION['userdata']->is_admin=='t') {
        $menus[$base->getLang('Konfigurasi')] = array('daftar_tunggu_pasien_igd.png','?mod=e_sign&cmd=konfigurasi&'.MYSID);
    }

      $mod = $this->get_var('mod','','txt');
      $this->set_topmenu($menus, $tpl);

      $this->tpl =& $tpl;
    } /*}}}*/

    function sub_konfigurasi($base)
    {
        $tpl = $base->_get_tpl("e_sign/konfigurasi_esign.html");
        $tpl->defineDynamicBlock('row');

        /*$sql = "SELECT * 
                FROM configs_rs 
                WHERE cgid = 27
                ORDER BY confname ";
        $rs = $base->dbquery($sql);
        
        if($rs->EOF)
            $tpl->assign('row','<tr><td colspan="9">'.$base->getLang('Data Kosong').'</td></tr>');

        while(!$rs->EOF)
        {
            $tpl->assignDynamic('row',array(
                'VDESC' => $rs->fields['description'],  
                'VNAME' => $rs->fields['confname'],   
                'VDATA' => $rs->fields['data'],    
            ));
            $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }*/

        $sql = "SELECT data 
                FROM configs_rs 
                WHERE confname = 'esign_configs'";
        $data = $base->dbgetone($sql);

        $data_array = json_decode($data);

        //$this->myprint_r($data_array);

        foreach($data_array as $confname => $confdata)
        {
            $tpl->assignDynamic('row',array(
                'VDESC' => $confname,  
                'VNAME' => $confname,   
                'VDATA' => $confdata,    
            ));
            $tpl->parseConcatDynamic('row');        
        }

        $tpl->assign(array(
            'VDATAJSON'           => $data,
        ));

        $this->tpl =& $tpl;   
    } /*}}}*/

    function sub_konfigurasi_act($base)
    {
        $jenis = $this->get_var('jenis','','txt');
        $confname = $this->get_var('confname','','txt');
        $confdata_json = $this->get_var('confdata_json','','txt');

        // $this->myprint_r($jenis);
        // $this->myprint_r($confname);
        // $base->db->debug = true;

        $base->db->beginTrans();
    
        $ok = true;     

        /*foreach($confname as $confname => $confdata)
        {
            $record = array();
            $record['data'] = $confdata;

            $sql = "SELECT data FROM configs_rs WHERE confname = '".$confname."'";
            $rsi  = $base->dbQuery($sql);
            $sqli = $base->db->getUpdateSql($rsi, $record);
        
            if($sqli!='' && $ok)
                $ok = $base->dbquery($sqli);
        }*/
            
        $record = array();

        if($jenis=='detail')
        {
            $record['data'] = json_encode($confname);
        }
        elseif($jenis=='json')
        {
            $record['data'] = trim($confdata_json);
        }


        $sql = "SELECT data FROM configs_rs WHERE confname = 'esign_configs'";
        $rsi  = $base->dbQuery($sql);
        $sqli = $base->db->getUpdateSql($rsi, $record);
    
        if($sqli!='' && $ok)
        {
            $sqli = str_replace("\\", "", $sqli);
            $ok = $base->dbquery($sqli);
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
    
        die("<script>alert('".$error_msg."');window.location.replace('?mod=e_sign&cmd=konfigurasi');</script>");

    }

    function sub_pengajuan($base)
    {
        $dp = new dateparse;
        $tpl = $base->_get_tpl("e_sign/pengajuan_esign.html");
        $tpl->defineDynamicBlock('row');

        $startdate =$this->get_var('startdate',date('d-m-Y'),'txt');
        $enddate =$this->get_var('enddate',date('d-m-Y'),'txt');

        $cari_no_pengajuan = $this->get_var('cari_no_pengajuan','','txt');
        $cari_doc_id = $this->get_var('cari_doc_id','','txt');
        $status = $this->get_var('status','-1','txt');
        $cari_dokumen = $this->get_var('cari_dokumen','','txt');
        $cari_no_rm = $this->get_var('cari_no_rm','','txt');
        $cari_nama_pasien = $this->get_var('cari_nama_pasien','','txt');
        $cari_no_reg = $this->get_var('cari_no_reg','','txt');

        $sql_cb = "select name_real,pid as doc_id from person WHERE is_doctor IS TRUE AND pid < 0 ORDER BY name_real";
        $rs_cb = $base->dbquery($sql_cb);           
        $cmbdoc = $rs_cb->getmenu2('cari_doc_id',$cari_doc_id,true,false,0,'id="cari_doc_id" class="textbox"');

        $sql_cbstat[-1] = "SELECT 'Semua' AS type ,'-1' AS type";
        foreach($this->status_req as $status_id => $status_text)
        {
            $sql_cbstat[$status_id] = "SELECT '".$status_text."' AS type ,'".$status_id."' AS type";
        }
        //$this->myprint_r($sql_cbstat);
        $sql_cb = implode(" UNION ALL ", $sql_cbstat);        
        $rs_cb = $base->dbquery($sql_cb);           
        $cmbstat = $rs_cb->getmenu2('status',$status,false,false,0,'class="textbox"');

        $tpl->assign(array(
            'MYDATE1'           => $startdate,
            'MYDATE2'           => $enddate,
            'CMBDOC'            => $cmbdoc,
            'CMBSTAT'           => $cmbstat,
            'VCARINOPENGAJUAN'  => $cari_no_pengajuan,
            'VCARIDOKUMEN'      => $cari_dokumen,
            'VCARINORM'         => $cari_no_rm,
            'VCARINAMAPASIEN'   => $cari_nama_pasien,
            'VCARINOREG'        => $cari_no_reg,
        ));

        $sqladd = " AND DATE(a.request_date) BETWEEN '".$startdate."' AND '".$enddate."'";

        if($cari_dokumen!='')
            $sqladd .= " AND LOWER(c.title||c.filename) LIKE '%".strtolower($cari_dokumen)."%' ";
        
        if($cari_no_pengajuan!='')
            $sqladd .= " AND LOWER(a.request_no) LIKE '%".strtolower($cari_no_pengajuan)."%'";

        if($cari_doc_id!='')
            $sqladd .= " AND b.pid = ".$cari_doc_id." ";

        if($cari_no_rm!='')
        {
            $pid = preg_replace("/\D/","",$cari_no_rm);
            if($pid)
                $sqladd .= " AND e.pid = ".$pid." ";
        }

        if($cari_nama_pasien!='')
            $sqladd .= " AND LOWER(f.name_real) LIKE '%".strtolower($cari_nama_pasien)."%'";

        if($cari_no_reg!='')
            $sqladd .= " AND e.no_reg = '".$cari_no_reg."' ";

        if($status >= 0)
            $sqladd .= " AND a.signer_status = '".$status."' ";

        $sql = "SELECT a.erid, a.request_date, a.request_no, a.signer_status, 
                        array_to_string(array_agg(DISTINCT d.name_real), '<br>') as dokter
                FROM esign_request a
                     JOIN esign_document_signer b ON a.erid = b.erid
                     JOIN esign_document c ON b.edid = c.edid
                     JOIN person d ON b.pid = d.pid
                     LEFT JOIN regpatient e ON c.regpid = e.regpid
                     LEFT JOIN person f ON e.pid = f.pid
                WHERE 1=1
                    ".$sqladd."
                GROUP BY a.erid, a.request_date, a.request_no, a.signer_status
                ORDER BY a.request_date DESC, a.request_no ";

        foreach($this->P as $k => $v)
        {
            $add_link .= "&".$k."=".$v;
        }   
                
        foreach($this->Q as $k => $v)
        {
            if($k!='row' && $k!='mod' && $k!='cmd')
            $add_link .= "&".$k."=".$v;
        }   
        $row = $this->get_var('row',0, 'int');
        $link = '&mod='.$this->get_var('mod').'&cmd='.$this->get_var('cmd').''.$add_link;
        global $QUERY_STRING;
        $QUERY_STRING = $link; 
        $p = new TeraNavbar($base);
        $p->show_page_num=true;
        $rowperpage = 50;
        $rs = $p->Execute($sql,$rowperpage,$rowperpage);
        $l = "";
        $links = $p->getlinks("all", "on");
        for ($y = 0; $y < count($links); $y++)
        {
             $l .= $links[$y] . "&nbsp;&nbsp;";
        }
        $tpl->assign('PREVNEXT',$l);

        if($rs->EOF)
            $tpl->assign('row','<tr><td colspan="6">'.$base->getLang('Data Kosong').'</td></tr>');

        while(!$rs->EOF)
        {

            if($rs->fields['signer_status']==0)
                $btnBatal = '<input class="btn btn-default" type="button" name="btn_batal" id="btn_batal" value="'.$this->getLang('Batal').'" onClick="NewWindow(\'?mod=e_sign_nh&cmd=batal_pengajuan&erid='.$rs->fields['erid'].'\',\'batal_pengajuan\',\'500\',\'250\',\'yes\');return false;">';
            else
                $btnBatal = '';

            $tpl->assignDynamic('row',array(
                'VNO'       => ($row*$rowperpage) + ++$no,
                'VERID'     => $rs->fields['erid'], 
                'VTGL'      => $dp->dbtstamp2stringlong($rs->fields['request_date']),  
                'VNOMOR'    => $rs->fields['request_no'], 
                'VDOKTER'   => $rs->fields['dokter'],
                'VSTATUS'   => $this->status_req_disp[$rs->fields['signer_status']],
                'VBTNBATAL' => $btnBatal,
            ));
            $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }

        $this->tpl =& $tpl;   
    } /*}}}*/

    function sub_pengajuan_tambah($base)
    {
        //$base->db->debug = true;
        $dp = new dateparse;

        $tpl = $base->_get_tpl("e_sign/pengajuan_tambah_esign.html");
        $tpl->defineDynamicBlock('row');

        $cari_did = $this->get_var('cari_did','','txt');
        $cari_doc_id = $this->get_var('cari_doc_id','','txt');
        $cari_dokumen = $this->get_var('cari_dokumen','','txt');
        $cari_no_rm = $this->get_var('cari_no_rm','','txt');
        $cari_nama_pasien = $this->get_var('cari_nama_pasien','','txt');
        $cari_no_reg = $this->get_var('cari_no_reg','','txt');

        $sql_cb = "select name_formal,did from department WHERE is_dept_list IN ('2','3') AND is_del IS NOT TRUE ORDER BY name_formal";
        $rs_cb = $base->dbquery($sql_cb);           
        $cmbdept = $rs_cb->getmenu2('cari_did',$cari_did,true,false,0,'id="cari_did" class="textbox"');

        $sql_cb = "select name_real,pid as doc_id from person WHERE is_doctor IS TRUE AND pid < 0 ORDER BY name_real";
        $rs_cb = $base->dbquery($sql_cb);           
        $cmbdoc = $rs_cb->getmenu2('cari_doc_id',$cari_doc_id,true,false,0,'id="cari_doc_id" class="textbox"');

        $tpl->assign(array(
            'CMBDEPT'           => $cmbdept,
            'CMBDOC'            => $cmbdoc,
            'VCARIDOKUMEN'      => $cari_dokumen,
            'VCARINORM'         => $cari_no_rm,
            'VCARINAMAPASIEN'   => $cari_nama_pasien,
            'VCARINOREG'        => $cari_no_reg,
        ));

        if($cari_dokumen!='')
            $sqladd .= " AND LOWER(c.title||c.filename) LIKE '%".strtolower($cari_dokumen)."%' ";

        if($cari_did!='')
            $sqladd .= " AND e.current_dept_nr = ".$cari_did." ";

        if($cari_doc_id!='')
            $sqladd .= " AND b.pid = ".$cari_doc_id." ";

        if($cari_no_rm!='')
        {
            $pid = preg_replace("/\D/","",$cari_no_rm);
            if($pid)
                $sqladd .= " AND e.pid = ".$pid." ";
        }

        if($cari_nama_pasien!='')
            $sqladd .= " AND LOWER(f.name_real) LIKE '%".strtolower($cari_nama_pasien)."%'";

        if($cari_no_reg!='')
            $sqladd .= " AND e.no_reg = '".$cari_no_reg."' ";

        $sql = "SELECT c.edid, c.create_time, c.title, c.filename, c.pdf_location_original, c.pdf_location_provider, c.reff_id, 
                        array_to_string(array_agg(d.name_real||'::'||d.pid||'::'||b.order_id), '||') as dokter,
                        e.no_reg, e.reg_date, f.name_real as pasien, f.pid as pasien_pid
                FROM esign_document c 
                     JOIN esign_document_signer b ON b.edid = c.edid
                     JOIN person d ON b.pid = d.pid
                     LEFT JOIN regpatient e ON c.regpid = e.regpid
                     LEFT JOIN person f ON e.pid = f.pid
                WHERE b.erid IS NULL
                    ".$sqladd."
                GROUP BY c.edid, c.create_time, c.title, c.filename, c.pdf_location_original, c.pdf_location_provider, c.reff_id, e.no_reg, e.reg_date, f.name_real, f.pid
                ORDER BY c.create_time DESC ";
        $rs = $base->dbquery($sql);
        
        if($rs->EOF)
            $tpl->assign('row','<tr><td colspan="9">'.$base->getLang('Data Kosong').'</td></tr>');

        while(!$rs->EOF)
        {
            $tmpDoc = explode("||", $rs->fields['dokter']);
            $arrDoc = array();

            foreach($tmpDoc as $idx => $detail)
            {
                $detDoc = explode("::", $detail);

                $arrDoc[$detDoc[1]]['nama'] = $detDoc[0];
                $arrDoc[$detDoc[1]]['order'] += 1;
            }

            $txtDoc = array();
            foreach($arrDoc as $idx => $detail)
            {
                $txtDoc[] = $detail['nama']." [Order :".$detail['order']."]";
            }

            $tpl->assignDynamic('row',array(
                'VEDID'         => $rs->fields['edid'],  
                'VRM'           => $this->get_medical_record_id($rs->fields['pasien_pid']),
                'VNAMAPASIEN'   => $rs->fields['pasien'],   
                'VREG'          => $rs->fields['no_reg'],    
                'VREGDATE'      => $dp->dbtstamp2stringlong($rs->fields['reg_date']),  
                'VDOKTITLE'      => $rs->fields['title'],    
                'VDOKFILENAME'      => $rs->fields['filename'],    
                'VDOKTER'           => implode("<br>", $txtDoc), 
                'VLOKASIORIGINAL'   => $rs->fields['pdf_location_original'], 
                'VLOKASIPROVIDER'   => $rs->fields['pdf_location_provider'],
                //'DISABLED'          => $rs->fields['order_id'] ? '' : 'disabled',
                //'KETDISABLED'       => $rs->fields['order_id'] ? '' : 'Order ID kosong',
                //'VORDERID'          => $rs->fields['order_id'] ? $rs->fields['order_id'] : '-',
            ));
            $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }

        $this->tpl =& $tpl;
    } /*}}}*/

    function sub_check_max_order($base, $returnJson = 't', $altEdid = array())/*{{{*/
    {
        $arrEdid = $this->get_var('edid',$altEdid,'txt');
        $listEdid = implode(",", $arrEdid);

        $return = array();
        $return['max_order'] = $this->cfg->esign_max_order_per_pengajuan;
        if($return['max_order']=='') $return['max_order'] = 0;
        $return['data'] = array();

        if($return['max_order'] > 0)
        {
            $sql = "SELECT d.name_real, d.pid, COUNT(b.order_id) as jml_order
                    FROM esign_document c 
                         JOIN esign_document_signer b ON b.edid = c.edid
                         JOIN person d ON b.pid = d.pid
                    WHERE b.erid IS NULL
                          AND c.edid IN (".$listEdid.")
                    GROUP BY d.name_real, d.pid
                    HAVING count(b.order_id) > ".$return['max_order'];
            $rs = $base->dbquery($sql);

            while(!$rs->EOF)
            {
                $return['data'][] = $rs->fields['name_real'].' [Total order:'.$rs->fields['jml_order'].']';
                $rs->movenext();
            }
        }

        if($returnJson=='t')
            die(json_encode($return));
        else
            return $return;
    }/*}}}*/

    function sub_pengajuan_tambah_act($base)
    {
        //$base->db->debug = true;
        $arr_edid = $this->get_var('pilihDoc','','int');

        if(empty($arr_edid))
            die("<script>alert('Tidak ada dokumen yang dipilih');window.location.replace('?mod=e_sign&cmd=pengajuan_tambah');</script>");

        // cek max
        $return = $this->sub_check_max_order($base,'f', $arr_edid);
        //$this->myprint_r($return);

        if($return['max_order'] > 0)
        {
            if(!empty($return['data']))
            {
                $error_msg = 'Total order dalam pengajuan berikut ini melebihi maksimal (max:'.$return['max_order'].')';
                foreach ($return['data'] as $idx => $detail) 
                {
                    $error_msg .= "\\n -".$detail;
                }
                die("<script>alert('".$error_msg."');window.location.replace('?mod=e_sign&cmd=pengajuan_tambah');</script>");
            }
        }

        $base->db->beginTrans();
    
        $ok = true;

				// untuk peruri, buat pengajuan (esign_requestnya per masing2 dokter), untuk signer yang belum diajukan saja
				$rsdoc = $base->dbquery("SELECT DISTINCT b.pid
					FROM esign_document a
					JOIN esign_document_signer b ON a.edid = b.edid AND b.erid IS NULL
					WHERE a.edid IN (".implode(",", $arr_edid).")");

        $sql = "SELECT * FROM esign_request WHERE 1=2";
        $rs_req  = $base->dbQuery($sql);

        while(!$rsdoc->EOF)
        {
            $erid = $base->dbGetone("SELECT nextval('esign_request_erid_seq')");

            // buat pengajuan
            $rec_request = array();
            $rec_request['erid']            = $erid;
            $rec_request['pid']             = $rsdoc->fields['pid'];
            $rec_request['request_no']      = $erid;
            $rec_request['request_date']    = 'NOW()';
            $rec_request['signer_status']   = 0;

            $sqli = $base->db->getInsertSql($rs_req, $rec_request);

            if($sqli!='')
                $ok = $base->dbquery($sqli);

            //update pengajuan ke penandatangan dokument
            $ok = $base->dbquery("UPDATE esign_document_signer SET erid = ".$erid." WHERE pid = {$rsdoc->fields['pid']} AND edid IN (".implode(",", $arr_edid).") ");

            $rsdoc->movenext();
        }

        //update status dokument
        $ok = $base->dbquery("UPDATE esign_document SET status = 2 WHERE edid IN (".implode(",", $arr_edid).") ");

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
    
        die("<script>alert('".$error_msg."');window.location.replace('?mod=e_sign&cmd=pengajuan');</script>");
  
    } /*}}}*/

    function sub_batal_pengajuan($base)
    {
        //$base->db->debug = true;

        $erid = $this->get_var('erid','','int');
        $reload = "";

        // cek apakah sudah ada yang tandatangan atau belum
        $cek = $base->dbGetone("SELECT COUNT(edsid) FROM esign_document_signer WHERE erid = ".$erid." AND signer_status = 1");
        if($cek > 0)
        {
            $error_msg = $base->getLang("Pengajuan tidak bisa dibatalkan karena sudah ditanda-tangani.");
        }
        else
        {
            $base->db->beginTrans();

            //update status dokument
            $ok = $base->dbquery("UPDATE esign_document SET status = 1 WHERE edid IN (SELECT edid FROM esign_document_signer WHERE erid = ".$erid.") ");

            //update pengajuan ke penandatangan dokument
            $ok = $base->dbquery("UPDATE esign_document_signer SET erid = NULL WHERE erid = ".$erid." ");

            //hapus pengajuan
            $ok = $base->dbquery("DELETE FROM esign_request WHERE erid = ".$erid." ");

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
                $error_msg = $base->getLang("Pengajuan berhasil dibatalkan.");  
                $reload = "window.close();window.opener.location.reload();";   
            }
            else
            {
                $base->db->rollBackTrans(); 
                $error_msg = $base->getLang("Pengajuan Gagal dibatalkan.");  
            }       
        }

        die("<script>alert('".$error_msg."');window.close();".$reload."</script>");
    } /*}}}*/

    function sub_daftar_dokumen($base)
    {
        $dp = new dateparse;
        $tpl = $base->_get_tpl("e_sign/daftar_dokumen.html");
        $tpl->defineDynamicBlock('row');

        $erid = $this->get_var('erid','','int');
        $cari_did = $this->get_var('cari_did','','txt');
        $cari_doc_id = $this->get_var('cari_doc_id','','txt');
        $cari_no_rm = $this->get_var('cari_no_rm','','txt');
        $cari_nama_pasien = $this->get_var('cari_nama_pasien','','txt');
        $cari_no_reg = $this->get_var('cari_no_reg','','txt');
        $from = $this->get_var('from','riwayat','txt');
        $cari_dokumen = $this->get_var('cari_dokumen','','txt');

        $sql_cb = "select name_formal,did from department WHERE is_dept_list IN ('2','3') AND is_del IS NOT TRUE ORDER BY name_formal";
        $rs_cb = $base->dbquery($sql_cb);           
        $cmbdept = $rs_cb->getmenu2('cari_did',$cari_did,true,false,0,'id="cari_did" class="textbox"');

        if($from=='riwayat')
        {
            if($this->S['userdata']->pid!=1)
            {
                $cari_doc_id = $this->S['userdata']->pid;
                $sqldoc = " AND pid = ".$this->S['userdata']->pid;
            }
        }

        $sql_cb = "select name_real,pid as doc_id from person WHERE is_doctor IS TRUE AND pid < 0 ".$sqldoc." ORDER BY name_real";
        $rs_cb = $base->dbquery($sql_cb);           
        $cmbdoc = $rs_cb->getmenu2('cari_doc_id',$cari_doc_id,true,false,0,'id="cari_doc_id" class="textbox"');

        $tpl->assign(array(
            'VERID'             => $erid,
            'CMBDEPT'           => $cmbdept,
            'CMBDOC'            => $cmbdoc,
            'VCARINORM'         => $cari_no_rm,
            'VCARINAMAPASIEN'   => $cari_nama_pasien,
            'VCARINOREG'        => $cari_no_reg,
            'VFROM'             => $from,
            'VCARIDOKUMEN'      => $cari_dokumen,
            //'DISPDOC'           => $from == 'riwayat' ? 'none' : '',
        ));

        if($cari_dokumen!='')
            $sqladd .= " AND LOWER(c.title||c.filename) LIKE '%".strtolower($cari_dokumen)."%' ";

        if($cari_did!='')
            $sqladd .= " AND e.current_dept_nr = ".$cari_did." ";

        if($cari_doc_id!='')
            $sqladd .= " AND b.pid = ".$cari_doc_id." ";

        if($cari_no_rm!='')
        {
            $pid = preg_replace("/\D/","",$cari_no_rm);
            if($pid)
                $sqladd .= " AND e.pid = ".$pid." ";
        }

        if($cari_nama_pasien!='')
            $sqladd .= " AND LOWER(f.name_real) LIKE '%".strtolower($cari_nama_pasien)."%'";

        if($cari_no_reg!='')
            $sqladd .= " AND e.no_reg = '".$cari_no_reg."' ";

        $sql = "SELECT a.erid, c.edid, b.edsid, c.title, c.filename, c.pdf_location_original, c.pdf_location_provider, c.pdf_location_final, c.reff_id,
                        b.order_id, d.name_real as dokter, b.signer_status,  EXTRACT(day FROM (NOW() - c.latest_upload_time)) as exp, c.latest_upload_time,
                        e.no_reg, e.reg_date, f.name_real as pasien, f.pid as pasien_pid
                FROM esign_request a
                     JOIN esign_document_signer b ON a.erid = b.erid
                     JOIN esign_document c ON b.edid = c.edid
                     JOIN person d ON b.pid = d.pid
                     LEFT JOIN regpatient e ON c.regpid = e.regpid
                     LEFT JOIN person f ON e.pid = f.pid
                WHERE a.erid = ".$erid."
                    ".$sqladd."
                ORDER BY b.edsid, c.title, c.filename ";
        $rs = $base->dbquery($sql);
        
        if($rs->EOF)
            $tpl->assign('row','<tr><td colspan="2">'.$base->getLang('Data Kosong').'</td></tr>');

        while(!$rs->EOF)
        {
            if($rs->fields['exp'] > $this->cfg_doc_exp && $rs->fields['signer_status'] == 0)
            {
                $btnReupload = '<input class="btn btn-primary" type="button" name="btn_sign" id="btn_sign" value="Reupload" onClick="NewWindow(\'?mod=e_sign_nh&cmd=reupload&edsid='.$rs->fields['edsid'].'\',\'reupload\',\'500\',\'250\',\'yes\');return false;">';
                $statusExpText = $this->status_exp_disp;
                $statusExpText = str_replace("<div ", "<div title='Last Upload : ".$dp->dbtstamp2stringlong($rs->fields['latest_upload_time'])."'", $statusExpText);
            }
            else
            {
                $btnReupload = '';
                $statusExpText = '';
            }

            $tpl->assignDynamic('row',array(
                'VNO'           => $lastEdid == $rs->fields['edid'] ? '' : ++$no,
                'VDISP'         => $lastEdid == $rs->fields['edid'] ? 'none' : '',
                'VEDID'         => $rs->fields['edid'],  
                'VREFFID'       => $rs->fields['reff_id'],  
                'VDOKTITLE'     => $rs->fields['title'],    
                'VDOKFILENAME'  => $rs->fields['filename'],  
                'VRM'           => $this->get_medical_record_id($rs->fields['pasien_pid']),
                'VNAMAPASIEN'   => $rs->fields['pasien'],   
                'VREG'          => $rs->fields['no_reg'],    
                'VREGDATE'      => $dp->dbtstamp2stringlong($rs->fields['reg_date']),   
                //'DISPDOC'       => $from == 'riwayat' ? 'none' : '',
                'VDOKTER'       => $rs->fields['dokter'],   
                'VORDERID'      => $rs->fields['order_id'],   
                'VSTATUSSIGN'   => $this->status_sign_disp[$rs->fields['signer_status']],
                'VSTATUSEXP'    => $statusExpText,
                'VBTNREUPLOAD'  => $btnReupload,
            ));
            $tpl->parseConcatDynamic('row');

            $lastEdid = $rs->fields['edid'];

            $rs->movenext();
        }

        $this->tpl =& $tpl;       
    } /*}}}*/

    function sub_view_dokumen($base)
    {
        $base->db->debug = true;

        $edid = $this->get_var('edid','','int');

        $rs = $base->dbquery("SELECT a.filename, a.pdf_location_final, a.pdf_location_provider, a.pdf_location_original, a.latest_download_time,  
                                     MAX (b.signed_time) as last_signed, MAX(b.order_id) as max_order_id,
                                     (CASE WHEN a.latest_download_time < MAX(b.signed_time) THEN true ELSE false END) as download
                                FROM esign_document a 
                                    JOIN  esign_document_signer b ON a.edid = b.edid
                                where a.edid = ".$edid."
                                GROUP BY a.filename, a.pdf_location_final, a.pdf_location_provider, a.pdf_location_original, a.latest_download_time");

        if($rs->fields['download'] == 't')
        {
            $es = new esign($this->cfg->driver, $this->S['userdata']->esign_configs);
            $result = $es->download_and_write($rs->fields['max_order_id'], $rs->fields['max_order_id']);

            if($result['status']=='ok')
            {
                $msg = "Dokumen berhasil didownload";
                $ok = $base->db->Execute("UPDATE esign_document SET latest_download_time = NOW(), pdf_location_final = '".$result['filepath']."' WHERE edid = ".$edid);
            }
        }

        if($rs->fields['pdf_location_final']!='')
            $dok_loc = $rs->fields['pdf_location_final'];
        else if($rs->fields['pdf_location_provider']!='')
            $dok_loc = $rs->fields['pdf_location_provider'];
        else if($rs->fields['pdf_location_original']!='')
            $dok_loc = $rs->fields['pdf_location_original'];

        header("Content-type:application/pdf");

        echo file_get_contents($dok_loc);

        exit;
    } /*}}}*/

    function sub_cek_status($base)
    {
        //$base->db->debug = true;

        $esign = new esign($this->cfg->driver, $this->cfg); 

        $erid = $this->get_var('erid','','int');

        $base->db->beginTrans();

        $ok = true;

        $rs = $base->dbquery("SELECT * FROM esign_document_signer WHERE erid = ".$erid);

        while(!$rs->EOF)
        {
            $order_id = $rs->fields['otder_id'];

            if($order_id!='')
            {
                $ret = $esign->check_file_status($file_id);       

                // jika selesai
                if($ret == 'sudah')
                    $ok = $base->dbquery("UPDATE esign_document_signer SET signer_status = 1 WHERE erid = ".$erid); // 1 = finish                         
            }

            $rs->movenext();
        }

        $rscek = $base->dbGetone("SELECT erid, 
                                        COUNT(erid) as semua, 
                                        COUNT(CASE WHEN signer_status = 0 THEN 1 ELSE NULL END) as belum, 
                                        COUNT(CASE WHEN signer_status = 1 THEN 1 ELSE NULL END) as sudah 
                                FROM esign_document_signer 
                                WHERE erid = ".$erid."
                                GROUP BY erid");

        if($rscek->field['semua']==$rscek->field['belum'])
            $status_baru = 0;
        elseif($rscek->field['belum'] > 0 && $rscek->field['sudah'] > 0)
            $status_baru = 1;
        elseif($rscek->field['semua']==$rscek->field['sudah'])
            $status_baru = 2;

        $ok = $base->dbquery("UPDATE esign_request SET signer_status = ".$status_baru." WHERE erid = ".$erid); // 2 = finish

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
            $error_msg = 'Status Telah Diperbaharui.';
        }
        else
        {
            $base->db->rollBackTrans(); 
            $error_msg = 'Cek Status Gagal.';
        }
    
        die("<script>alert('".$error_msg."');window.close();window.opener.location.reload();</script>");
    } /*}}}*/

    function sub_riwayat($base)
    {
        $dp = new dateparse;
        $tpl = $base->_get_tpl("e_sign/riwayat_esign.html");
        $tpl->defineDynamicBlock('row');

        $startdate =$this->get_var('startdate',date('d-m-Y'));
        $enddate =$this->get_var('enddate',date('d-m-Y'));

        $cari_no_pengajuan = $this->get_var('cari_no_pengajuan','','txt');
        $cari_doc_id = $this->get_var('cari_doc_id','','txt');
        $status = $this->get_var('status','-1','txt');
        $cari_dokumen = $this->get_var('cari_dokumen','','txt');
        $cari_no_rm = $this->get_var('cari_no_rm','','txt');
        $cari_nama_pasien = $this->get_var('cari_nama_pasien','','txt');
        $cari_no_reg = $this->get_var('cari_no_reg','','txt');

        if($this->S['userdata']->pid!=1)
        {
            $cari_doc_id = $this->S['userdata']->pid;
            $sqldoc = " AND pid = ".$this->S['userdata']->pid;
        }

        $sql_cb = "select name_real,pid as doc_id from person WHERE is_doctor IS TRUE AND pid < 0 ".$sqldoc." ORDER BY name_real";
        $rs_cb = $base->dbquery($sql_cb);           
        $cmbdoc = $rs_cb->getmenu2('cari_doc_id',$cari_doc_id,true,false,0,'id="cari_doc_id" class="textbox"');

        $sql_cbstat[-1] = "SELECT 'Semua' AS type ,'-1' AS type";
        foreach($this->status_req as $status_id => $status_text)
        {
            $sql_cbstat[$status_id] = "SELECT '".$status_text."' AS type ,'".$status_id."' AS type";
        }
        //$this->myprint_r($sql_cbstat);
        $sql_cb = implode(" UNION ALL ", $sql_cbstat);        
        $rs_cb = $base->dbquery($sql_cb);           
        $cmbstat = $rs_cb->getmenu2('status',$status,false,false,0,'class="textbox"');

        $tpl->assign(array(
            'MYDATE1'           => $startdate,
            'MYDATE2'           => $enddate,
            'VCARINOPENGAJUAN'  => $cari_no_pengajuan,
            'CMBDOC'            => $cmbdoc,
            'CMBSTAT'           => $cmbstat,
            'VCARIDOKUMEN'      => $cari_dokumen,
            'VCARINORM'         => $cari_no_rm,
            'VCARINAMAPASIEN'   => $cari_nama_pasien,
            'VCARINOREG'        => $cari_no_reg,
        ));

        $sqladd = " AND DATE(a.request_date) BETWEEN '".$startdate."' AND '".$enddate."'";

        if($cari_dokumen!='')
            $sqladd .= " AND LOWER(c.title||c.filename) LIKE '%".strtolower($cari_dokumen)."%' ";

        if($cari_doc_id!='')
            $sqladd .= " AND b.pid = ".$cari_doc_id." ";

        if($cari_no_rm!='')
        {
            $pid = preg_replace("/\D/","",$cari_no_rm);
            if($pid)
                $sqladd .= " AND e.pid = ".$pid." ";
        }

        if($cari_nama_pasien!='')
            $sqladd .= " AND LOWER(f.name_real) LIKE '%".strtolower($cari_nama_pasien)."%'";

        if($cari_no_reg!='')
            $sqladd .= " AND e.no_reg = '".$cari_no_reg."' ";

        if($status >= 0)
            $sqladd .= " AND a.signer_status = '".$status."' ";

        $sql = "SELECT a.erid, a.request_date, a.request_no, a.signer_status, 
                        array_to_string(array_agg(DISTINCT d.name_real), '<br>') as dokter
                FROM esign_request a
                     JOIN esign_document_signer b ON a.erid = b.erid
                     JOIN esign_document c ON b.edid = c.edid
                     JOIN person d ON b.pid = d.pid
                     LEFT JOIN regpatient e ON c.regpid = e.regpid
                     LEFT JOIN person f ON e.pid = f.pid
                WHERE 1=1
                    ".$sqladd."
                GROUP BY a.erid, a.request_date, a.request_no, a.signer_status
                ORDER BY a.request_date DESC, a.request_no ";
        
        foreach($this->P as $k => $v)
        {
            $add_link .= "&".$k."=".$v;
        }   
                
        foreach($this->Q as $k => $v)
        {
            if($k!='row' && $k!='mod' && $k!='cmd')
            $add_link .= "&".$k."=".$v;
        }   
        $row = $this->get_var('row',0, 'int');
        $link = '&mod='.$this->get_var('mod').'&cmd='.$this->get_var('cmd').''.$add_link;
        global $QUERY_STRING;
        $QUERY_STRING = $link; 
        $p = new TeraNavbar($base);
        $p->show_page_num=true;
        $rowperpage = 50;
        $rs = $p->Execute($sql,$rowperpage,$rowperpage);
        $l = "";
        $links = $p->getlinks("all", "on");
        for ($y = 0; $y < count($links); $y++)
        {
             $l .= $links[$y] . "&nbsp;&nbsp;";
        }
        $tpl->assign('PREVNEXT',$l);

        if($rs->EOF)
            $tpl->assign('row','<tr><td colspan="6">'.$base->getLang('Data Kosong').'</td></tr>');

        while(!$rs->EOF)
        {
            if($rs->fields['signer_status']==0)
                $btnttd = '<input class="btn btn-primary" type="button" name="btn_sign" id="btn_sign" value="Tanda tangan" onClick="NewWindow(\'?mod=e_sign_nh&cmd=esign_request_detail&erid='.$rs->fields['erid'].'\',\'tanda_tangan\',\'1000\',\'650\',\'yes\');return false;">';
            else
                $btnttd = '';

            $tpl->assignDynamic('row',array(
                'VNO'       => ($row*$rowperpage) + ++$no,
                'VERID'     => $rs->fields['erid'], 
                'VTGL'      => $dp->dbtstamp2stringlong($rs->fields['request_date']),  
                'VNOMOR'    => $rs->fields['request_no'], 
                'VDOKTER'   => $rs->fields['dokter'],
                'VSTATUS'   => $this->status_req_disp[$rs->fields['signer_status']],
                'VBTNTTD'   => $btnttd,
            ));
            $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }

        $this->tpl =& $tpl;   
    } /*}}}*/

    function sub_tanda_tangan($base)
    {
        $dp = new dateparse;
        $tpl = $base->_get_tpl("e_sign/kirim_otp.html");

        $erid = $this->get_var('erid','','int');

        $sql = "SELECT a.erid, a.request_date, a.request_no, 
                        COUNT(b.edsid) as jml_sign
                FROM esign_request a
                     JOIN esign_document_signer b ON a.erid = b.erid
                WHERE 1=1
                    ".$sqladd."
                GROUP BY a.erid, a.request_date, a.request_no
                ORDER BY a.request_date DESC ";
        $rs = $base->dbquery($sql);

        $tpl->assign(array(
            'VERID'             => $erid,
            'VNOMORPENGAJUAN'   => $rs->fields['request_no'],
            'VTANGGALPENGAJUAN' => $dp->dbtstamp2stringlong($rs->fields['request_date']),
        ));        

        $this->tpl =& $tpl;     
    } /*}}}*/

    function sub_tanda_tangan_kirim_otp($base)
    {
        $erid = $this->get_var('erid','','int');

        $rs = $base->dbquery("SELECT * FROM esign_document_signer WHERE erid = ".$erid);

        $myfiles = array();

        while(!$rs->EOF)
        {
            $order_id = $rs->fields['otder_id'];

            if($order_id!='')
            {
               $myfiles[] = $order_id;                  
            }

            $rs->movenext();
        }

        if(empty($myfiles))
        {
            $error_msg = 'Order ID kosong, tidak ditemukan';            
            die("<script>alert('".$error_msg."');window.close();</script>");
        }
        else
        {
            $esign = new esign($this->cfg->driver, $this->cfg);

            if(!empty($myfiles))
                $cek = $esign->send_otp_multi($myfiles);

            $otp_id = $cek['otp_id'];
            $otp_token = $cek['otp_token'];

            $ok = $base->dbquery("UPDATE esign_request SET otp_id = '".$otp_id."', otp_token = '".$otp_token."' WHERE erid = ".$erid); // 2 = finish

            die("<script>window.location.replace('?mod=e_sign_nh&cmd=tanda_tangan_masukkan_otp&erid=".$erid."');</script>");
        }
    } /*}}}*/

    function sub_tanda_tangan_masukkan_otp($base)
    {
        $dp = new dateparse;
        $tpl = $base->_get_tpl("e_sign/masukkan_otp.html");

        $erid = $this->get_var('erid','','int');

        $tpl->assign(array(
            'VERID'             => $erid,
        ));        

        $this->tpl =& $tpl;    
    } /*}}}*/

    function sub_tanda_tangan_act($base)
    { 
        $base->db->debug = true;

        $esign = new esign($this->cfg->driver, $this->cfg); 

        $erid = $this->get_var('erid','','int');
        $otp = $this->get_var('otp','','int');

        $base->db->beginTrans();

        $ok = true;

        $rs = $base->dbquery("SELECT * FROM esign_request WHERE erid = ".$erid);
        $otp_id     = $rs->fields['otp_id'];
        $otp_token  = $rs->fields['otp_token'];

        if($otp_id!='')
            $cek = $es->sign($otp_id,$otp,$otp_token);

        if($ok)
        {
            $ok = $base->dbquery("UPDATE esign_document_signer SET signer_status = 1 WHERE erid = ".$erid); // 1 = finish
            
            // untuk peruri, tidak ada tandatangan parsial, karena 1 permintaan hanya untuk 1 dokter
            $ok = $base->dbquery("UPDATE esign_request SET signer_status = 2 WHERE erid = ".$erid); // 2 = finish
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
            $error_msg = 'Status Telah Diperbaharui.';
        }
        else
        {
            $base->db->rollBackTrans(); 
            $error_msg = 'Cek Status Gagal.';
        }

        die("<script>alert('".$error_msg."');window.close();window.opener.location.reload();</script>");
    } /*}}}*/

    function sub_monitoring($base)
    {
        $dp = new dateparse;
        $tpl = $base->_get_tpl("e_sign/monitoring.html");
        $tpl->defineDynamicBlock('row');

        $status =$this->get_var('status',0,'int');
        $status_exp =$this->get_var('status_exp',1,'int');
        $startdate =$this->get_var('startdate',date('d-m-Y'),'txt');
        $enddate =$this->get_var('enddate',date('d-m-Y'),'txt');
        $cari_no_pengajuan = $this->get_var('cari_no_pengajuan','','txt');
        $cari_dokumen = $this->get_var('cari_dokumen','','txt');

        $cari_did = $this->get_var('cari_did','','txt');
        $cari_doc_id = $this->get_var('cari_doc_id','','txt');
        $cari_no_rm = $this->get_var('cari_no_rm','','txt');
        $cari_nama_pasien = $this->get_var('cari_nama_pasien','','txt');
        $cari_no_reg = $this->get_var('cari_no_reg','','txt');
        $from = $this->get_var('from','riwayat','txt');

        $sql_cbstat = array();
        $sql_cbstat[-1] = "SELECT 'Semua' AS type ,'-1' AS type";
        foreach($this->status_exp as $status_id => $status_text)
        {
            $sql_cbstat[$status_id] = "SELECT '".$status_text."' AS type ,'".$status_id."' AS type";
        }
        //$this->myprint_r($sql_cbstat);
        $sql_cb = implode(" UNION ALL ", $sql_cbstat);        
        $rs_cb = $base->dbquery($sql_cb);           
        $cmbstatexp= $rs_cb->getmenu2('status_exp',$status_exp,false,false,0,'id="status_exp" class="textbox" onchange="show_periode()"');

        $sql_cbstat = array();
        $sql_cbstat[-1] = "SELECT 'Semua' AS type ,'-1' AS type";
        foreach($this->status_sign as $status_id => $status_text)
        {
            $sql_cbstat[$status_id] = "SELECT '".$status_text."' AS type ,'".$status_id."' AS type";
        }
        //$this->myprint_r($sql_cbstat);
        $sql_cb = implode(" UNION ALL ", $sql_cbstat);        
        $rs_cb = $base->dbquery($sql_cb);           
        $cmbstat = $rs_cb->getmenu2('status',$status,false,false,0,'id="status" class="textbox" onchange="show_periode()"');

        $sql_cb = "select name_formal,did from department WHERE is_dept_list IN ('2','3') AND is_del IS NOT TRUE ORDER BY name_formal";
        $rs_cb = $base->dbquery($sql_cb);           
        $cmbdept = $rs_cb->getmenu2('cari_did',$cari_did,true,false,0,'id="cari_did" class="textbox"');

        $sql_cb = "select name_real,pid as doc_id from person WHERE is_doctor IS TRUE AND pid < 0 ".$sqldoc." ORDER BY name_real";
        $rs_cb = $base->dbquery($sql_cb);           
        $cmbdoc = $rs_cb->getmenu2('cari_doc_id',$cari_doc_id,true,false,0,'id="cari_doc_id" class="textbox"');

        $tpl->assign(array(
            'CMBSTAT'           => $cmbstat,
            'CMBSTATEXP'        => $cmbstatexp,
            'MYDATE1'           => $startdate,
            'MYDATE2'           => $enddate,
            'VCARINOPENGAJUAN'  => $cari_no_pengajuan,
            'VCARIDOKUMEN'      => $cari_dokumen,
            'CMBDEPT'           => $cmbdept,
            'CMBDOC'            => $cmbdoc,
            'VCARINORM'         => $cari_no_rm,
            'VCARINAMAPASIEN'   => $cari_nama_pasien,
            'VCARINOREG'        => $cari_no_reg,
            'VFROM'             => $from,
        ));

        if($status!= '-1')
            $sqladd .= " AND b.signer_status = ".$status." ";

        if($status!=0)
            $sqladd .= " AND DATE(a.request_date) BETWEEN '".$startdate."' AND '".$enddate."'";

        if($status!=1)
        {
            if($status_exp == 1) // exp
                $sqladd .= " AND EXTRACT(day FROM (NOW() - c.latest_upload_time)) >= 3";
            elseif($status_exp == 2) // not exp
                $sqladd .= " AND EXTRACT(day FROM (NOW() - c.latest_upload_time)) < 3";
        }

        if($cari_no_pengajuan!='')
            $sqladd .= " AND LOWER(a.request_no) LIKE '%".strtolower($cari_no_pengajuan)."%'";

        if($cari_dokumen!='')
            $sqladd .= " AND LOWER(c.title||c.filename) LIKE '%".strtolower($cari_dokumen)."%' ";

        if($cari_did!='')
            $sqladd .= " AND e.current_dept_nr = ".$cari_did." ";

        if($cari_doc_id!='')
            $sqladd .= " AND b.pid = ".$cari_doc_id." ";

        if($cari_no_rm!='')
        {
            $pid = preg_replace("/\D/","",$cari_no_rm);
            if($pid)
                $sqladd .= " AND e.pid = ".$pid." ";
        }

        if($cari_nama_pasien!='')
            $sqladd .= " AND LOWER(f.name_real) LIKE '%".strtolower($cari_nama_pasien)."%'";

        if($cari_no_reg!='')
            $sqladd .= " AND e.no_reg = '".$cari_no_reg."' ";

        $sql = "SELECT  c.edid, c.title, c.filename, c.pdf_location_original, c.pdf_location_provider, c.pdf_location_final, c.reff_id, c.latest_upload_time,
                        b.edsid, b.order_id,  d.name_real as dokter, b.signer_status, EXTRACT(day FROM (NOW() - c.latest_upload_time)) as exp,
                        a.erid, a.request_date, a.request_no,
                        e.no_reg, e.reg_date, f.name_real as pasien, f.pid as pasien_pid
                FROM esign_document c 
                     JOIN esign_document_signer b ON b.edid = c.edid
                     LEFT JOIN esign_request a ON a.erid = b.erid
                     JOIN person d ON b.pid = d.pid
                     LEFT JOIN regpatient e ON c.regpid = e.regpid
                     LEFT JOIN person f ON e.pid = f.pid
                WHERE 1=1
                    ".$sqladd."
                ORDER BY c.title,c.filename ";

        foreach($this->P as $k => $v)
        {
            $add_link .= "&".$k."=".$v;
        }   
                
        foreach($this->Q as $k => $v)
        {
            if($k!='row' && $k!='mod' && $k!='cmd')
            $add_link .= "&".$k."=".$v;
        }   
        $row = $this->get_var('row',0, 'int');
        $link = '&mod='.$this->get_var('mod').'&cmd='.$this->get_var('cmd').''.$add_link;
        global $QUERY_STRING;
        $QUERY_STRING = $link; 
        $p = new TeraNavbar($base);
        $p->show_page_num=true;
        $rowperpage = 50;
        $rs = $p->Execute($sql,$rowperpage,$rowperpage);
        $l = "";
        $links = $p->getlinks("all", "on");
        for ($y = 0; $y < count($links); $y++)
        {
             $l .= $links[$y] . "&nbsp;&nbsp;";
        }

        $tpl->assign('PREVNEXT',$l);
        
        if($rs->EOF)
            $tpl->assign('row','<tr><td colspan="2">'.$base->getLang('Data Kosong').'</td></tr>');
    
        while(!$rs->EOF)
        {
            if($rs->fields['exp'] > $this->cfg_doc_exp && $rs->fields['signer_status'] == 0)
            {
                $btnReupload = '<input class="btn btn-primary" type="button" name="btn_sign" id="btn_sign" value="Re-Upload" onClick="NewWindow(\'?mod=e_sign_nh&cmd=reupload&edsid='.$rs->fields['edsid'].'\',\'reupload\',\'500\',\'250\',\'yes\');return false;">';
                $statusExpText = $this->status_exp_disp;
            }
            else
            {   
                if($rs->fields['signer_status'] == 1)             
                    $btnReupload = '<input class="btn btn-success" type="button" name="btn_sign" id="btn_sign" value="Re-Download" onClick="NewWindow(\'?mod=e_sign_nh&cmd=redownload&edsid='.$rs->fields['edsid'].'\',\'reupload\',\'500\',\'250\',\'yes\');return false;">';
                else
                    $btnReupload = '';

                $statusExpText = '';
            }

            $tpl->assignDynamic('row',array(
                'VEDID'         => $rs->fields['edid'],  
                'VREFFID'       => $rs->fields['reff_id'],  
                'VDISP'         => $lastEdid == $rs->fields['edid'] ? 'none' : '',
                'VDOKTITLE'     => $rs->fields['title'],    
                'VDOKFILENAME'  => $rs->fields['filename'],  
                'VRM'           => $this->get_medical_record_id($rs->fields['pasien_pid']),
                'VNAMAPASIEN'   => $rs->fields['pasien'],   
                'VREG'          => $rs->fields['no_reg'],    
                'VREGDATE'      => $dp->dbtstamp2stringlong($rs->fields['reg_date']),   
                'VNOMOR'        => $rs->fields['request_no'], 
                'VTGL'          => $rs->fields['request_date'] == '' ? '' : $dp->dbtstamp2stringlong($rs->fields['request_date']),  
                'VORDER'        => $rs->fields['order_id'], 
                'VUSERTTD'      => $rs->fields['dokter'],
                'VSTATUSSIGN'   => $this->status_sign_disp[$rs->fields['signer_status']],
                'VTGLUPLOAD'     => $dp->dbtstamp2stringlong($rs->fields['latest_upload_time']),  
                'VSTATUSEXP'    => $statusExpText,
                'VBTNREUPLOAD'  => $btnReupload,
            ));
            $tpl->parseConcatDynamic('row');

            $lastEdid = $rs->fields['edid'];

            $rs->movenext();
        }

        $this->tpl =& $tpl;     
    } /*}}}*/

    function sub_reupload($base)
    {  
        //$base->db->debug = true;

        $edsid = $this->get_var('edsid', '', 'int');
        $ok = true;

        $edid = $base->dbGetone("SELECT edid FROM esign_document_signer where edsid = ".$edsid);

        // ambil semua data yang belum sign, karna saat upload semua yang belum sign harus didaftar ulang
        $sql = "SELECT  c.edid, c.title, c.filename, c.pdf_location_original, c.pdf_location_provider, c.pdf_location_final, c.reff_id, 
                        b.edsid, b.signature_data, b.coordinate
                FROM esign_document c 
                     JOIN esign_document_signer b ON b.edid = c.edid AND b.signer_status = 0
                     JOIN person d ON b.pid = d.pid
                WHERE c.edid = ".$edid."
                ORDER BY b.edsid ";
        $rs = $base->dbquery($sql);  

        $filename = $rs->fields['filename'];

        if($rs->fields['pdf_location_final'] != '')
        {
            $fileLoc = $base->kcfg['basedir'].$rs->fields['pdf_location_final'];
        }
        else
        {      
            $fileLoc = $base->kcfg['basedir'].$rs->fields['pdf_location_original'];            
        }

        while (!$rs->EOF) {
            $coordinate = json_decode($rs->fields['coordinate'], true);
            $signer = json_decode($rs->fields['signature_data'], true);

            $user_data[] = array(
                'data' => $coordinate,
                'user_id' => $signer['signer']['signer_name'],
            );

            $data_signer[] = $rs->fields['edsid'];

            $rs->MoveNext(); 
        }

        /*-----------------DEBUG-----------------*/
        if($base->db->debug)
        {
            $this->myprint_r($filename);
            $this->myprint_r($fileLoc);
            $this->myprint_r($user_data);
        }
        /*-----------------DEBUG-----------------*/

        $es = new esign($this->cfg->driver, $this->S['userdata']->esign_configs);
        $upload_result = $es->upload_and_set($filename, $fileLoc, $user_data);

        if($upload_result['status']=='ok')
        {
            foreach ($data_signer as $idx => $edsid) 
            {
                $sql = "UPDATE esign_document_signer SET order_id = ".$upload_result['user_file_map'][$idx]['file_id']." WHERE edsid  = ".$edsid;
                if ($ok) $ok = $base->dbQuery($sql);
            }

            if ($ok) $ok = $base->db->Execute("UPDATE esign_document SET latest_upload_time = NOW(), data = ? WHERE edid = ?", array(json_encode($upload_result), $edid));

            $msg = "Dokumen berhasil diupload";
        }
        else
        {
            $this->myprint_r($upload_result);
            $msg = "Dokumen Gagal diupload";
        }

        /*-----------------DEBUG-----------------*/
        if($base->db->debug)
        {
            $this->myprint_r($upload_result);
            die('DEBUG::'.$msg);
        }
        /*-----------------DEBUG-----------------*/
        
        die("<script>alert('".$msg."');window.close();window.opener.location.reload();</script>");   
    } /*}}}*/

    function sub_redownload($base)
    {  
        //$base->db->debug = true;

        $edsid = $this->get_var('edsid', '', 'int');
        $rs = $base->dbquery("SELECT a.order_id,  b.filename, a.edid
                                FROM esign_document_signer a 
                                    JOIN  esign_document b ON a.edid = b.edid
                                    where a.edsid = ".$edsid);

        $order_id   = $rs->fields['order_id'];
        $filename   = $rs->fields['filename'];
        $edid       = $rs->fields['edid'];

        $es = new esign($this->cfg->driver, $this->S['userdata']->esign_configs);
        $result = $es->download_and_write($order_id, $filename);

        if($result['status']=='ok')
        {
            $msg = "Dokumen berhasil didownload";
            $ok = $base->db->Execute("UPDATE esign_document SET latest_download_time = NOW(), pdf_location_final = '".$result['filepath']."' WHERE edid = ".$edid);
        }
        else
        {
            $this->myprint_r($result);
            $msg = "Dokumen Gagal didownload";
        }

        /*-----------------DEBUG-----------------*/
        if($base->db->debug)
        {
            die('DEBUG::'.$msg);
        }
        /*-----------------DEBUG-----------------*/

        die("<script>alert('".$msg."');window.close();window.opener.location.reload();</script>");    
    } /*}}}*/

    function sub_download_new_document($base)
    {
        // Aksi ini akan men-download dokumen-dokumen terbaru yang belum ter-download.
        // Tanggal dokumen tertandatangan lebih besar dari tanggal dokumen terakhirkali di-download.
        $base->db->debug = true;

        // peruri : salah satu order_id sudah mewakili tiap dokumen, ngga perlu semua order_id, biar tidak download berulang dokumen yang sama
        $rs = $base->dbquery("SELECT b.filename, a.edid, MAX(a.order_id) as max_order_id
                                FROM esign_document b
                                JOIN  esign_document_signer a  ON a.edid = b.edid
                                where a.signed_time > COALESCE(b.latest_download_time, '2000-01-01')
                                GROUP BY b.filename, a.edid");
        if($rs->EOF) echo 'Data Query Kosong <br>';

        echo '========================================================================= <br>';

        while (!$rs->EOF) {

            echo 'Download dokumen : '.$rs->fields['filename'].' ('.$rs->fields['edid'].')<br>';

            $es = new esign($this->cfg->driver, $this->S['userdata']->esign_configs);
            $result = $es->download_and_write($rs->fields['max_order_id'], $rs->fields['filename']);

            echo 'Hasil : '.$result['msg'].'<br>';

            if($result['status']=='ok')
            {
                echo 'File : '.$result['filepath'].'<br>';

                $ok = $base->db->Execute("UPDATE esign_document SET latest_download_time = NOW(), pdf_location_final = '".$result['filepath']."' WHERE edid = ".$rs->fields['edid']);
                echo 'Latest Download Time : UPDATED<br>';
            }

            echo '========================================================================= <br>';

            $rs->MoveNext(); 
        }

        die('DONE <br> 
            ========================================================================= <br> 
            <input type="submit" value="Kembali" onClick="window.location.replace(\'?mod=e_sign&cmd=konfigurasi\')">');
    } /*}}}*/

    function sub_get_notification($base)
    {
        $pid = $this->S['userdata']->pid;

        $is_use_esign_configs = $base->dbGetOne("SELECT TRUE FROM configs_rs WHERE confname = 'esign_configs' AND COALESCE(data, '') <> ''");

        if ($is_use_esign_configs) {
            $sql = "SELECT a.erid, a.request_date, a.request_no, c.title
                    FROM esign_request a
                        JOIN esign_document_signer b ON a.erid = b.erid
                        JOIN esign_document c ON b.edid = c.edid
                    WHERE a.pid = ".$pid."
                        AND b.signer_status = 0
                    GROUP BY a.erid, a.request_date, a.request_no, c.title
                    ORDER BY a.request_date DESC";
            $rs = $base->dbquery($sql);

            $json = array(
                'count' => $rs->RecordCount(),
                'data' => array()
            );

            while (!$rs->EOF) {
                $json['data'][] = array(
                    'erid' => $rs->fields['erid'],
                    'request_date' => $rs->fields['request_date'],
                    'request_no' => $rs->fields['request_no'],
                    'title' => $rs->fields['title']
                );
                $rs->MoveNext();
            }
        } else {
            $json = array(
                'count' => 0,
                'data' => array()
            );
        }

        die(json_encode($json));
    } /*}}}*/

	function sub_esign_request_detail ($base) /*{{{*/
	{
		//if ($this->S['userdata']->pid == 1) $base->db->debug = true;
		$dp = new dateparse;
		$tpl = $base->_get_tpl('e_sign/esign_request_detail.html');
		$erid = $this->get_var('erid', '', 'int');

		$tpl->defineDynamicBlock(array('row'));

		$sql_header = "SELECT a.erid, a.request_no, TO_CHAR(a.request_date, 'DD Month YYYY HH24:MI') AS request_date, b.name_real AS nama, signer_status, b.esign_name
			FROM esign_request a
			LEFT JOIN person b ON a.pid = b.pid
			WHERE a.erid = $erid";
		$rs_header = $base->dbQuery($sql_header);

		$tpl->assign($rs_header->fields);

        $sql = "SELECT a.erid, c.edid, b.edsid, c.title, c.filename, c.pdf_location_original, c.pdf_location_provider, c.pdf_location_final, c.reff_id,
                        d.name_real as dokter, b.signer_status,  EXTRACT(day FROM (NOW() - c.latest_upload_time)) as exp, b.order_id,
                        e.no_reg, e.reg_date, f.name_real as pasien, f.pid as pasien_pid
                FROM esign_request a
                     JOIN esign_document_signer b ON a.erid = b.erid
                     JOIN esign_document c ON b.edid = c.edid
                     JOIN person d ON b.pid = d.pid
                     LEFT JOIN regpatient e ON c.regpid = e.regpid
                     LEFT JOIN person f ON e.pid = f.pid
                WHERE a.erid = ".$erid."
                    ".$sqladd."
                ORDER BY b.edsid, c.title, c.filename ";
        $rs = $base->dbquery($sql);
        
        if($rs->EOF)
            $tpl->assign('row','<tr><td colspan="2">'.$base->getLang('Data Kosong').'</td></tr>');
        
        $no = 0;
        $jml_expired = 0;

        while(!$rs->EOF)
        {
            if($rs->fields['exp'] > $this->cfg_doc_exp && $rs->fields['signer_status'] == 0)
            {
                $btnReupload = '<input class="btn btn-primary" type="button" name="btn_sign" id="btn_sign" value="Reupload" onClick="NewWindow(\'?mod=e_sign_nh&cmd=reupload&edsid='.$rs->fields['edsid'].'\',\'reupload\',\'500\',\'250\',\'yes\');return false;">';
                $statusExpText = 'Expired';
                $jml_expired++;
            }
            else
            {
                $btnReupload = '';
                $statusExpText = $this->status_sign[$rs->fields['signer_status']];
            }

            $tpl->assignDynamic('row',array(
                'VNO'           => $lastEdid == $rs->fields['edid'] ? '' : ++$no,
                'VDISP'         => $lastEdid == $rs->fields['edid'] ? 'none' : '',
                'VDISP_ROW'     => $lastEdid == $rs->fields['edid'] && $this->cfg->driver != $this->cfg->driver ? 'none' : '',
                'VEDID'         => $rs->fields['edid'],
                'order_id'      => $rs->fields['order_id'],  
                'VREFFID'       => $rs->fields['reff_id'],  
                'VORDER_ID'     => $rs->fields['order_id'],  
                'VDOKTITLE'     => $rs->fields['title'],    
                'VDOKFILENAME'  => $rs->fields['filename'],  
                'VRM'           => $this->get_medical_record_id($rs->fields['pasien_pid']),
                'VNAMAPASIEN'   => $rs->fields['pasien'],   
                'VREG'          => $rs->fields['no_reg'],    
                'VREGDATE'      => $dp->dbtstamp2stringlong($rs->fields['reg_date']),  
                //'DISPDOC'       => $from == 'riwayat' ? 'none' : '',
                'VDOKTER'       => $rs->fields['dokter'],    
                'VSTATUSEXP'    => $statusExpText,
                'VBTNREUPLOAD'  => $btnReupload,
            ));
            $tpl->parseConcatDynamic('row');

            $lastEdid = $rs->fields['edid'];

            $rs->movenext();
        }

        $tpl->assign(array(
            'expired_doc' => $jml_expired,
            'erid'        => $erid,
            'esign_name'  => $rs_header->fields['esign_name'],
        ));

		$this->tpl = $tpl;
	} /*}}}*/

	function sub_send_otp_to_user ($base) /*{{{*/
	{
		//if ($this->S['userdata']->pid == 1) $base->db->debug = true;
		$erid = $this->get_var('erid', '', 'int');
		$order_id_arr = $this->get_var('order_id_arr', array(), 'txt');
		$esign_name = $this->get_var('esign_name', '', '');

		$base->db->beginTrans();

		if (empty($erid)) {
			die('Empty erid!');
		}

		if (empty($esign_name)) {
			die('Empty esign_name!');
		}

		if (count($order_id_arr) < 1) {
			die('Empty order_id_arr!');
		}

		sort($order_id_arr);
		if ($this->cfg->driver == 'privy') $order_id_arr['esign_name'] = $esign_name;

		loadClass('esign');
		$es = new esign($this->cfg->driver, $this->S['userdata']->esign_configs);
		$send_otp = $es->send_otp_multi($order_id_arr);
		myprint_r($send_otp);
		// $send_otp = json_decode('{"status":"ok","token":"d3c29ed7f37f4b6b8ff8f5ffefac80cb","id":"281","debug":"{\"resultCode\":\"0\",\"resultDesc\":\"Success\",\"data\":{\"token\":\"d3c29ed7f37f4b6b8ff8f5ffefac80cb\",\"systemId\":\"RS-SENTRA-MEDIKA\",\"phone\":\"0811194207\",\"orderIdBulk\":\"281\"}}","data":{"resultCode":"0","resultDesc":"Success","data":{"token":"d3c29ed7f37f4b6b8ff8f5ffefac80cb","systemId":"RS-SENTRA-MEDIKA","phone":"0811194207","orderIdBulk":"281"}}}', true);

		if ($send_otp['status'] == 'ok') {
			$ok = $base->db->Execute("UPDATE esign_request SET otp_id = ?, otp_token = ?, data = ? WHERE erid = ?", array(
				$send_otp['id'],
				$send_otp['token'],
				json_encode($send_otp),
				$erid,
			));
		} else {
			$ok = false;
		}

		if ($base->db->debug) {
			$base->db->rollbackTrans();
			die('D.E.B.U.G');
		} else if (!$ok) {
			$base->db->rollbackTrans();
		} else {
			$base->db->commitTrans();
		}

		echo json_encode(array(
			'success' => (bool) $ok,
		));
		die();
	} /*}}}*/

	function sub_submit_otp_to_provider ($base) /*{{{*/
	{
		// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
		$erid = $this->get_var('erid', '', 'int');
		$otp = $this->get_var('otp', '', 'txt');

		$base->db->beginTrans();

		if (empty($erid)) {
			die('Empty erid!');
		}

		if (empty($otp)) {
			die('Empty OTP!');
		}

		$rs = $base->dbQuery("SELECT otp_id, otp_token FROM esign_request WHERE erid = $erid");
		$otp_id = $rs->fields['otp_id'];
		$otp_token = $rs->fields['otp_token'];

		if (empty($otp)) {
			die('Empty token!');
		}

		loadClass('esign');
		$es = new esign($this->cfg->driver, $this->S['userdata']->esign_configs);
		$submit_otp = $es->sign($otp_id, $otp, $otp_token);
		// $submit_otp = json_decode('{"status":"ok","files":[{"status":"ok","msg":"Success","file_id":"26268","user_id":"nur.ihsan@teramedik.com","file_name":"26268_223-252570-52529.pdf"},{"status":"ok","msg":"Success","file_id":"26270","user_id":"nur.ihsan@teramedik.com","file_name":"26270_223-252570-52531.pdf"}],"debug":"{\"resultCode\":\"0\",\"resultDesc\":\"Success\",\"data\":{\"orderIdSuccess\":[{\"resultCode\":\"0\",\"resultDesc\":\"Success\",\"orderId\":\"26268\",\"orderType\":\"PARALLEL\",\"systemId\":\"RS-SENTRA-MEDIKA\",\"email\":\"nur.ihsan@teramedik.com\",\"fileName\":\"26268_223-252570-52529.pdf\"},{\"resultCode\":\"0\",\"resultDesc\":\"Success\",\"orderId\":\"26270\",\"orderType\":\"PARALLEL\",\"systemId\":\"RS-SENTRA-MEDIKA\",\"email\":\"nur.ihsan@teramedik.com\",\"fileName\":\"26270_223-252570-52531.pdf\"}],\"requestTime\":\"2024-12-07 00:03:05.137\",\"responseTime\":\"2024-12-07 00:03:07.916\"}}","data":{"resultCode":"0","resultDesc":"Success","data":{"orderIdSuccess":[{"resultCode":"0","resultDesc":"Success","orderId":"26268","orderType":"PARALLEL","systemId":"RS-SENTRA-MEDIKA","email":"nur.ihsan@teramedik.com","fileName":"26268_223-252570-52529.pdf"},{"resultCode":"0","resultDesc":"Success","orderId":"26270","orderType":"PARALLEL","systemId":"RS-SENTRA-MEDIKA","email":"nur.ihsan@teramedik.com","fileName":"26270_223-252570-52531.pdf"}],"requestTime":"2024-12-07 00:03:05.137","responseTime":"2024-12-07 00:03:07.916"}},"msg":"Success"}', true); // success
		// $submit_otp = json_decode('{"status":"ok","files":[{"status":"ok","msg":"Success","file_id":"26280","user_id":"emailtest@yopmail.com","file_name":"26280_223-252570-52537.pdf"},{"status":"error","msg":"No Signature Coordinate Found","file_id":"26281","user_id":"emailtest@yopmail.com","other_id":"RS-SENTRA-MEDIKA"}],"debug":"{\"resultCode\":\"4051\",\"resultDesc\":\"Failed to Do Signing Bulk\",\"data\":{\"orderIdSuccess\":[{\"resultCode\":\"0\",\"resultDesc\":\"Success\",\"orderId\":\"26280\",\"orderType\":\"PARALLEL\",\"systemId\":\"RS-SENTRA-MEDIKA\",\"email\":\"emailtest@yopmail.com\",\"fileName\":\"26280_223-252570-52537.pdf\"}],\"orderIdFailed\":[{\"resultCode\":\"4014\",\"resultDesc\":\"No Signature Coordinate Found\",\"orderId\":\"26281\",\"orderType\":\"PARALLEL\",\"systemId\":\"RS-SENTRA-MEDIKA\",\"email\":\"emailtest@yopmail.com\"}],\"requestTime\":\"2024-12-07 00:33:04.573\",\"responseTime\":\"2024-12-07 00:33:05.973\"}}","data":{"resultCode":"4051","resultDesc":"Failed to Do Signing Bulk","data":{"orderIdSuccess":[{"resultCode":"0","resultDesc":"Success","orderId":"26280","orderType":"PARALLEL","systemId":"RS-SENTRA-MEDIKA","email":"emailtest@yopmail.com","fileName":"26280_223-252570-52537.pdf"}],"orderIdFailed":[{"resultCode":"4014","resultDesc":"No Signature Coordinate Found","orderId":"26281","orderType":"PARALLEL","systemId":"RS-SENTRA-MEDIKA","email":"emailtest@yopmail.com"}],"requestTime":"2024-12-07 00:33:04.573","responseTime":"2024-12-07 00:33:05.973"}},"msg":"Failed to Do Signing Bulk"}', true); // partial

		if ($submit_otp['status'] == 'ok') {
			$signed = 0;
			foreach ((array) $submit_otp['files'] as $files) {
				if ($files['status'] == 'ok') {
					$ok = $base->db->Execute("UPDATE esign_document_signer SET signer_status = 1, signed_time = now() WHERE order_id = ? AND erid = ?", array($files['file_id'], $erid));
					if ($ok) $signed++;
				}
			}

			$compare = $base->dbGetOne("SELECT (COUNT(*) FILTER (WHERE signer_status = 1)) = COUNT(*) FROM esign_document_signer WHERE erid = $erid");
			$signer_status = $compare == 't' ? 2 : 1;
			if ($signer_status == 2) {
				$ok = $base->db->Execute("UPDATE esign_request SET signer_status = ? WHERE erid = ?", array($signer_status, $erid));
			}
		} else {
			die($submit_otp['data']->resultDesc ?: 'Something wrong while retrieving the data');
		}

		if ($base->db->debug) {
			$base->db->rollbackTrans();
			die('D.E.B.U.G');
		} else if (!$ok) {
			$base->db->rollbackTrans();
		} else {
			$base->db->commitTrans();
		}

		echo json_encode(array(
			'success' => (bool) $ok,
		));
		die();
	} /*}}}*/

	function sub_open_signed_document ($base) /*{{{*/
	{
		 //if ($this->S['userdata']->pid == 1) $base->db->debug = true;
		 
		$source = $this->get_var('source', '', 'txt');
		$reff_id = $this->get_var('reff_id', '', 'int');
		$regpid = $this->get_var('regpid', '', 'int');

		$rs = $base->dbQuery("SELECT a.edid, /*a.upload_id,*/ MAX(b.order_id) AS upload_id, a.filename, a.pdf_location_final, a.pdf_location_original, a.regpid,
			COALESCE(a.latest_download_time > max(b.signed_time), FALSE) AS is_latest, (CASE WHEN BOOL_AND(b.signer_status = 1) THEN 3 ELSE -1 END) AS signer_status
			FROM esign_document a
			LEFT JOIN esign_document_signer b ON a.edid = b.edid
			WHERE a.reff_id = {$reff_id} AND a.source = '{$source}'
			GROUP BY a.edid");
		$file_id = $rs->fields['upload_id'];
		$is_latest = $rs->fields['is_latest'] == 't';
		$pdf_location_final = $rs->fields['pdf_location_final'];
		if($regpid == '')
                        $regpid = $rs->fields['regpid'];

		$also_check_file_exists = $this->cfg->driver == 'privy' && $rs->fields['signer_status'] == 3 && ($pdf_location_final == '' || !file_exists($base->kcfg['basedir'].$pdf_location_final));
		
		if ($this->cfg->driver == 'privy' && $rs->fields['signer_status'] != 3) {
			$pdf_location_final = $rs->fields['pdf_location_original'];
		} else if (!$is_latest && $also_check_file_exists) {
			$es = new esign($this->cfg->driver, $this->S['userdata']->esign_configs);
			$result = $es->download_and_write($file_id, $rs->fields['filename']);
			if ($result['status'] != 'ok') {
				die('<script>
					alert(\''.$result['msg'].'\');
					window.close();
				</script>');
			}

			$base->db->beginTrans();
			$pdf_location_final = 'esign/signed/'.$rs->fields['filename'];
			$ok = $base->db->Execute("UPDATE esign_document
				SET latest_download_time = now(), pdf_location_final = '{$pdf_location_final}'
				WHERE edid = {$rs->fields['edid']}");
			// B: Tambahan simpan ke folder hasil_penunjang
			if ($ok) {
				if ($regpid != '') {
					$noreg = $base->dbGetOne("SELECT no_reg FROM regpatient WHERE regpid = " . $regpid);
				}
				$penunjang_filename = '';

				if ($source == 'radiologi') {
					$penunjang_filename = "hasil_penunjang/RAD_".$noreg."_".$reff_id.".pdf";
				} elseif ($source == 'laboratorium') {
					$penunjang_filename = "hasil_penunjang/lab/".$reff_id.".pdf";
				}

				if ($penunjang_filename) {
					$dir = $base->kcfg['basedir'];
					$folder_penunjang = dirname($dir . $penunjang_filename);
					if (!is_dir($folder_penunjang)) {
						mkdir($folder_penunjang, 0777, true);
					}
					copy($dir.$pdf_location_final, $dir.$penunjang_filename);
				}
			}
			// E: Tambahan simpan ke folder hasil_penunjang
			if ($base->db->debug) {
				$base->db->rollbackTrans();
				die('DEBUG');
			} else if (!$ok) {
				$base->db->rollbackTrans();
			} else {
				$base->db->commitTrans();
			}
		}

		//if ($pdf_location_final) {
			if ($regpid != '') {
				$noreg = $base->dbGetOne("SELECT no_reg FROM regpatient WHERE regpid = " . $regpid);
			}
			$penunjang_filename = '';

			if ($source == 'radiologi') {
				$penunjang_filename = "hasil_penunjang/RAD_".$noreg."_".$reff_id.".pdf";
			} elseif ($source == 'laboratorium') {
				$penunjang_filename = "hasil_penunjang/lab/".$reff_id.".pdf";
			}

			if ($penunjang_filename) {
				$dir = $base->kcfg['basedir'];
				$folder_penunjang = dirname($dir . $penunjang_filename);
				if (!is_dir($folder_penunjang)) {
					mkdir($folder_penunjang, 0777, true);
				}

				// cek file dulu biar aman
				if (file_exists($dir.$pdf_location_final)) {
					copy($dir.$pdf_location_final, $dir.$penunjang_filename);
				} else {
					error_log("GAGAL COPY: File tidak ditemukan di ".$dir.$pdf_location_final);
				}
			}
	//	}

		$document = file_get_contents($base->kcfg['basedir'].$pdf_location_final);

	
			header('Content-Disposition: inline; filename="'.$rs->fields['filename'].'"');
			header("Content-type:application/pdf");
			echo $document;
			die();
		
	} /*}}}*/

	function _handleResponseThenClose ($alert) /*{{{*/
	{
		die('<script>
			alert(\''.$alert.'\');
			window.close();
		</script>');
	} /*}}}*/

	function sub_apiGetSignerList ($base) /*{{{*/
	{
		//if ($this->S['userdata']->pid == 1) $base->db->debug = true;
		//$pid = @intval($this->get_var('pid', '', 'int'));
		$pid_raw = $this->get_var('pid', null, 'txt'); 
		$pid = ($pid_raw === null || $pid_raw === '') ? null : intval($pid_raw);
		$person_type = $this->get_var('person_type', '', 'txt');
		$current_user_pid = $this->S['userdata']->pid;

        //echo "person type". $person_type;

		$case_person_type = "(CASE
			WHEN is_doctor IS TRUE THEN 'doctor'
			WHEN is_nurse IS TRUE THEN 'nurse'
			WHEN pid > 1 THEN 'patient'
			WHEN pid < 1 THEN 'user'
			WHEN pid = 1 THEN 'admin'
			ELSE 'unknown'
		END)";
		$paramSQL = array();
		$addSQL = $addSQLRelations = "";
		if ($pid !== null) {
			$addSQL .= " AND (pid < 0 OR pid = ?)";
			$addSQLRelations .= " AND (pid < 0 OR pid = ?)";
			$paramSQL[] = $pid;
			$paramSQL[] = $pid;
		}
		if (!empty($person_type)) {
			$addSQL = " AND {$case_person_type} = ?";
			$addSQLRelations = ($person_type == 'patient') ? "" : " AND 1=2";
			$paramSQL[] = $person_type;
		}

		// Urutkan dengan user login di urutan pertama
		$orderSQL = "ORDER BY
			CASE WHEN pid = {$current_user_pid} THEN 0 ELSE 1 END,
			nama ASC";

		$base->db->SetFetchMode(ADODB_FETCH_ASSOC);
		$rs = $base->db->Execute("SELECT pid, name_real AS nama, esign_name, {$case_person_type} AS person_type FROM person WHERE esign_certified IS TRUE {$addSQL}
			UNION ALL
			SELECT pid, name_real || ' [Keluarga Pasien]' AS nama, esign_name, 'patient' AS person_type FROM esign_relations WHERE esign_certified IS TRUE {$addSQLRelations}", $paramSQL);

		$base->db->SetFetchMode(ADODB_FETCH_DEFAULT);

		if (!$rs) {
			echo 'Failed to Fetch Signer List Data';
		} else {
			echo json_encode($rs->GetArray());
		}
		die();
	} /*}}}*/

	function sub_requestEsignCasemix ($base) /*{{{*/
	{
		$regpid = $this->get_var('regpid', '', 'int');
		$cmeid = $this->get_var('cmeid', '', 'int');
		$ok = true;
		loadClass('pdf_utility');
		$pdf_utility = new pdf_utility;

		$act = $this->_editSignerCasemix($base);
		$ok = $act['success'];
		if (!$ok) {
			die('Failed on Updating E-Sign Signer Data!');
		}

		// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
		$base->db->beginTrans();

		$rs = $base->dbQuery("SELECT * FROM casemix_mergepdf_esign WHERE cmeid = {$cmeid} AND regpid = {$regpid}");
		if ($rs->EOF) {
			$this->_handleResponseRequestEsign('Casemix Document Record Not Exists!');
		}
		// $data_signer = json_decode($rs->fields['data_signer'], true);
		$data_signer = array();
		if ($this->S['userdata']->pid == 1) {
			$data_signer['ESIGN:PAKTA-INTEGRITAS'] = array(
				'signer_id' => 1,
				'signer_name' => 'isnh4255',
			);
		} else {
			$esign_name = $base->dbGetOne("SELECT esign_name FROM person WHERE pid = {$this->S['userdata']->pid}");
			if (empty($esign_name)) {
				$this->_handleResponseRequestEsign('Anda Tidak Terdaftar Sebagai User TTE yang Valid, Pastikan Data Anda Sudah Terdaftar dan Ter-Record dalam Sistem!');
			}
			$data_signer['ESIGN:PAKTA-INTEGRITAS'] = array(
				'signer_id' => $this->S['userdata']->pid,
				'signer_name' => $esign_name,
			);
		}
		$pdf_location = $rs->fields['pdf_location'];
		$pdf_filename = $rs->fields['pdf_filename'];

		if (count($data_signer) < 1) {
			$this->_handleResponseRequestEsign('Signer PDF Not Exists!');
		}

		if (!file_exists($base->kcfg['basedir'].$rs->fields['pdf_location'])) {
			$this->_handleResponseRequestEsign('File PDF Not Exists!');
		}

		$dir = "esign/unsigned/";
		$filename = $pdf_filename;
		if (!copy($base->kcfg['basedir'].$rs->fields['pdf_location'], $base->kcfg['basedir'].$dir.$filename)) {
			$this->_handleResponseRequestEsign('Failed Copying PDF File!');
		}

		$edid = $base->dbGetOne("SELECT nextval('esign_document_edid_seq')");
		$record = array(
			'edid' => $edid,
			'reff_id' => $cmeid,
			'regpid' => $regpid,
			'title' => 'Casemix PDF',
			'filename' => $filename,
			'pdf_location_original' => $dir.$filename,
			'source' => 'casemix',
			'status' => 1,
			'create_id' => $this->S['userdata']->pid,
			'create_time' => 'now()',
		);

		$rs = $base->dbQuery("SELECT * FROM esign_document WHERE source = 'casemix' AND reff_id = {$cmeid}");
		if (!$rs->EOF) {
			$this->_handleResponseRequestEsign('Dokumen Sudah Pernah Dilakukan Request E-Sign dan Tidak Bisa Dilakukan Request E-Sign Ulang!');
		}

		$sql = $base->db->GetInsertSQL($rs, $record);
		if ($ok) $ok = $base->dbQuery($sql);

		$user_data = array();
		foreach ($data_signer as $signature => $signer) {
			if (!$ok) break;

			if ($signer['signer_id'] == '') {
				$this->_handleResponseRequestEsign($signature.' : Signer Not Found!');
			}

			$ok = $pdf_utility->findCoordinate($base, $base->kcfg['url'].$dir.$filename, $signature);
			$xy['x'] = intval($ok['response']['coordinate'][0]['x']);
			$xy['y'] = intval($ok['response']['coordinate'][0]['y']);
			$xy['page'] = intval($ok['response']['coordinate'][0]['page']);
			if (!$xy['x'] && !$xy['y'] && !$xy['page']) {
				$this->_handleResponseRequestEsign($signature.' : PDF Coordinate Not Found!');
			}

			$coordinate = array(
				'isVisualSign' => 'YES',
				'coordinateX' => (string) $xy['x'],
				'coordinateY' => (string) $xy['y'],
				'lowerLeftX' => (string) ($xy['x'] - 24),
				'lowerLeftY' => (string) ($xy['y'] + 40),
				'upperRightX' => (string) ($xy['x'] + 104),
				'upperRightY' => (string) ($xy['y'] - 24),
				'page' => (string) $xy['page'],
				'certificateLevel' => 'NOT_CERTIFIED',
				'varLocation' => 'Bandung',
				'varReason' => $this->S['userdata']->esign_configs->esign_reason,
			);

			if ($ok) {
				$user_data[] = array(
					'data' => $coordinate,
					'user_id' => $signer['signer_name'],
				);
			} else {
				$ok = false;
			}
		}

		if ($ok) {
			loadClass('esign');
			$es = new esign($this->S['userdata']->esign_configs->driver, $this->S['userdata']->esign_configs);
			$upload_result = $es->upload_and_set($filename, $base->kcfg['basedir'].$dir.$filename, $user_data);
			// $upload_result = json_decode('{"status":"ok","msg":"Success","upload_id":"546","user_file_map":[{"user_id":"emailtest@yopmail.com","file_id":"24729"},{"user_id":"nur.ihsan@teramedik.com","file_id":"24730"}],"data":{"resultCode":"0","resultDesc":"Success","orderIdParallel":"546","data":[{"orderId":"24729"},{"orderId":"24730"}]}}', true);
			if ($upload_result['status'] != 'ok') {
				$this->_handleResponseRequestEsign('Gagal Mengirim Dokumen ke Provider!');
			}
		}

		$rs = $base->dbQuery("SELECT * FROM esign_document_signer WHERE 1=2");
		$i = 0;
		foreach ($data_signer as $signature => $signer) {
			if (!$ok) break;

			$record = array(
				'edid' => $edid,
				'pid' => $signer['signer_id'],
				'esign_name' => $signer['signer_name'],
				'signature_text' => $signature,
				'signature_data' => json_encode(compact(array('signature', 'signer'))),
				'coordinate' => json_encode($user_data[$i]),
				'order_id' => $upload_result['user_file_map'][$i]['file_id'],
				'sign_url' => $upload_result['user_file_map'][$i]['sign_url'],
				'signer_status' => 0,
			);

			$sql = $base->db->GetInsertSQL($rs, $record);
			if ($ok) $ok = $base->dbQuery($sql);

			$i++;
		}

		if ($ok) $ok = $base->db->Execute("UPDATE esign_document SET data = ? WHERE edid = ?", array(json_encode($upload_result), $edid));

		if ($base->db->debug) {
			$base->db->rollbackTrans();
			die('D.E.B.U.G');
		} else if (!$ok) {
			$base->db->rollbackTrans();
			$alert = 'Dokumen Gagal Diajukan!';
		} else {
			$base->db->commitTrans();
			$alert = 'Dokumen Berhasil Diajukan!';
		}

		$this->_handleResponseRequestEsign($alert);
	} /*}}}*/

	function _handleResponseRequestEsign ($alert) /*{{{*/
	{
		die('<script>
			alert(\''.$alert.'\');
			window.history.back(-1);
		</script>');
	} /*}}}*/

	function sub_convert_askep_to_pdf ($base) /*{{{*/
	{
		$regpid = $this->get_var('regpid', '', 'int');
		$pid = $this->get_var('pid', '', 'int');
		$adlid = $this->get_var('adlid', '', 'int');
		$ok = true;

		$dir = $base->kcfg['basedir'];
		$filename = "tmp/casemix_askep_pdf/".$pid.'-'.$regpid.'-'.$adlid.".pdf";

		$complete_url = $base->kcfg['url'].'index.php?mod=patient_notes_noauth&cmd=printAskepForm&pid='.$pid.'&regpid='.$regpid.'&adlid='.$adlid.'&ext=t&from=convert_pdf';

		$data_pdf = array(
			'filename'  => $dir.$filename,
			'url'  => $complete_url,
		);

		loadClass('pdf_utility');
		$pdf_utility = new pdf_utility;
		$res = $pdf_utility->ConvertToPDF($base, $data_pdf);

		$status = $res['response']['status'] == 'success' ? 'berhasil' : 'gagal';
		die('<script>
			alert(\'Dokumen '.$status.' diconvert ke PDF!\');
			window.opener.location.reload();
			window.close();
		</script>');
	} /*}}}*/

	function sub_apiEditSignerCasemix ($base) /*{{{*/
	{
		$act = $this->_editSignerCasemix($base);
		$ok = $act['success'];

		echo json_encode(array(
			'success' => (bool) $ok,
			'message' => $ok ? 'Ok' : 'Error',
		));

		die();
	} /*}}}*/

	function _editSignerCasemix ($base, $data_signer = null) /*{{{*/
	{
		// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
		if (!$data_signer) {
			$signature_name_arr = $this->get_var('signature_name_arr', array());
			$signer_id_arr = $this->get_var('signer_id_arr', array());
			$signer_name_arr = $this->get_var('signer_name_arr', array());
			$data_signer = array();
			for ($i = 0; $i < count($signature_name_arr); $i++) {
				$data_signer[$signature_name_arr[$i]] = array(
					'signer_id' => $signer_id_arr[$i],
					'signer_name' => $signer_name_arr[$i],
				);
			}
		}
		$data_signer = json_encode($data_signer);

		$base->db->beginTrans();

		$ok = $base->db->Execute("UPDATE casemix_mergepdf_esign SET data_signer = ? WHERE cmeid = ?", array($data_signer, $this->get_var('cmeid', '', 'int')));

		if ($base->db->debug) {
			$base->db->rollbackTrans();
			die('D.E.B.U.G');
		} else if (!$ok) {
			$base->db->rollbackTrans();
		} else {
			$base->db->commitTrans();
		}

		return array(
			'success' => (bool) $ok,
			'message' => $ok ? 'Ok' : 'Error',
		);
	} /*}}}*/

	function sub_status_document_casemix($base)
	{
		// if ($this->S['userdata']->pid == 1) $base->db->debug = true;

		$tpl = $base->_get_tpl("e_sign/status_document_casemix.html");

		$cmeid = $this->get_var('cmeid','','int');

		$sql = "SELECT ROW_NUMBER() OVER (ORDER BY signature_text) AS no, d.listname AS title,
				SPLIT_PART(signature_text, ':', 2) AS signature, e.name_real AS nama, b.pid, b.signer_status
			FROM esign_document a
			INNER JOIN esign_document_signer b ON a.edid = b.edid
			INNER JOIN askep_data_list c ON c.adlid = SPLIT_PART(signature_text, ':', 1)::int4
			INNER JOIN askep_list d ON c.alid = d.alid
			INNER JOIN person e ON b.pid = e.pid
			WHERE a.reff_id = {$cmeid} AND a.source = 'casemix'
			ORDER BY a.edid, b.edid";
		$rs = $base->dbquery($sql);

		$tpl->defineDynamicBlock(array('row'));
		
		if($rs->EOF) {
			$tpl->assign('row','<tr><td colspan="2">'.$base->getLang('Data Kosong').'</td></tr>');
		}

		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row', $rs->fields);
			$tpl->assignDynamic('row', array(
				'status' => $this->status_sign_disp[$rs->fields['signer_status']],
			));
			$tpl->parseConcatDynamic('row');

			$rs->movenext();
		}

		$tpl->assign(array(
			'TITLE' => 'Status Tanda Tangan Elektronik',
		));

		$this->tpl =& $tpl;       
	} /*}}}*/

    function sub_check_user($base)
    {
    	$es = new esign($this->cfg->driver, $this->cfg);
    	$cek = $es->check_user($this->get_var('esign_name'));
        if($cek['status']=='ok')
        {
            $ret = array(
                'status' => 'ok',
                'msg'    => 'User ditemukan',
                'data'   => $cek['data']
            );
        }
        else
        {
	   $msg = $cek['msg']->message.': '.$cek['msg']->errors[0]->messages[0];
	   if (!$cek['data']->data->matched) $msg = 'NIK and Privy ID didn\'t match!';
            $ret = array(
                'status' => 'error',
                'msg'    => $msg,
            );
        }

        echo json_encode($ret);
        exit;
    } /*}}}*/

    function sub_generate_onboarding_link($base)
    {
    	$es = new esign($this->cfg->driver, $this->cfg);
    	$cek = $es->generate_onboarding_link($this->get_var('esign_name'));
        if($cek['status']=='ok')
        {
            $ret = array(
                'status' => 'ok',
                'msg'    => 'Berhasil generate onboarding link',
                'data'   => $cek['data']
            );
        }
        else
        {
            $ret = array(
                'status' => 'error',
                'msg'    => $cek['msg']->resultDesc
            );
        }

        echo json_encode($ret);
        exit;
    } /*}}}*/

		function sub_apiCheckStatusDocument ($base, $source ='', $reff_id = '', $from ='' ) /*{{{*/
		{
			// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
			$source = ($source) ? $source : $this->get_var('source', '', 'txt');
			$reff_id = ($reff_id) ? $reff_id : $this->get_var('reff_id', '', 'int');
			$base->db->beginTrans();

			if (empty($reff_id)) {
				die('Error: empty reff_id!');
			}

			if (empty($source)) {
				die('Error: empty source!');
			}

			$rs = $base->dbQuery("SELECT DISTINCT a.edid, a.create_time, b.pid, b.order_id, b.esign_name, b.erid, a.regpid FROM esign_document a, esign_document_signer b WHERE a.edid = b.edid AND a.source = '{$source}' AND a.reff_id = {$reff_id}");
			$order_id = $rs->fields['order_id'];
			$edid = $rs->fields['edid'];
			$request_date = $rs->fields['create_time'];
			$regpid = $rs->fields['regpid'];

			if (empty($order_id)) {
				die('Error: empty order_id!');
			}

			loadClass('esign');
			$es = new esign($this->S['userdata']->esign_configs->driver, $this->S['userdata']->esign_configs);
			$check_status = $es->check_file_status($order_id);
			$ok = $check_status['status'] == 'ok';

			$signer_status_done = true;
			if ($ok) {
				while (!$rs->EOF) {
					if (!$ok) break;

					$signer_status = '';
					foreach ((array) $check_status['data']->signers as $signer) {
						if ($signer->privy_id === strtolower($rs->fields['esign_name'])) {
							$signer_status = $signer->status;
							break;
						}
					}
					$signer_status = $signer_status == 'completed' ? 1 : 0;
					$signer_status_done = $signer_status_done && $signer_status == 1;
					if ($rs->fields['erid'] != '') {
						$ok = $base->dbQuery("UPDATE esign_document_signer SET signer_status = {$signer_status} WHERE erid = {$rs->fields['erid']}");
					} else {
						$rs_erid = $base->dbQuery("SELECT * FROM esign_request WHERE 1=2");
						$erid = $base->dbGetOne("SELECT nextval('esign_request_erid_seq')");
						$record = array(
							'erid' => $erid,
							'pid' => $rs->fields['pid'],
							'request_no' => $erid,
							'request_date' => $rs->fields['create_time'],
							'request_pid' => $rs->fields['create_id'],
							'signer_status' => 2,
							'create_id' => $this->S['userdata']->pid,
							'create_time' => 'now()',
						);
						$sql = $base->db->GetInsertSQL($rs_erid, $record);
						$ok = $base->dbQuery($sql);

						if ($ok) $ok = $base->dbQuery("UPDATE esign_document_signer SET signer_status = {$signer_status}, erid = {$erid} WHERE edid = {$edid} AND pid = {$rs->fields['pid']}");
					}

					$rs->moveNext();
				}

                // Menyimpan ke folder hasil_penunjang (Kebutuhan WA Blast)
		if ($ok && $signer_status_done && ($source == 'purchasing' || !empty($regpid)) ) {

		if ($source != 'purchasing') {
			$reg = $base->dbQuery("SELECT no_reg, ifirm_id, is_inpatient FROM regpatient WHERE regpid = " . (int)$regpid);
		}

                    $pdf_location_final = $base->dbGetOne("
                        SELECT pdf_location_final 
                        FROM esign_document 
                        WHERE reff_id = {$reff_id} 
                        AND source = '{$source}'
                        LIMIT 1
                    ");

		    $title = $base->dbGetOne("SELECT title
					FROM esign_document
    					WHERE reff_id = {$reff_id}
    					AND source = '{$source}'
    					LIMIT 1");

                    if (empty($pdf_location_final) || !file_exists($base->kcfg['basedir'] . $pdf_location_final)) {
                        $rs_edoc = $base->dbQuery("SELECT a.edid, MAX(b.order_id) AS upload_id, a.filename, a.pdf_location_final, a.pdf_location_original,
                                COALESCE(a.latest_download_time > max(b.signed_time), FALSE) AS is_latest, 
                                (CASE WHEN BOOL_AND(b.signer_status = 1) THEN 3 ELSE -1 END) AS signer_status
                                FROM esign_document a
                                LEFT JOIN esign_document_signer b ON a.edid = b.edid
                                WHERE a.reff_id = {$reff_id} AND a.source = '{$source}'
                                GROUP BY a.edid");

                        if ($rs_edoc && !$rs_edoc->EOF) {
                            $filename = $rs_edoc->fields['filename'];
                            $order_id = $rs_edoc->fields['upload_id'];

                            $es = new esign($this->S['userdata']->esign_configs->driver, $this->S['userdata']->esign_configs);
                            $result = $es->download_and_write($order_id, $filename);

                            if ($result['status'] == 'ok') {
                                $pdf_location_final = "esign/signed/" . $filename;
                                $base->dbQuery("UPDATE esign_document 
                                                SET pdf_location_final = '{$pdf_location_final}', latest_download_time = now() 
                                                WHERE edid = {$rs_edoc->fields['edid']}");
                            } else {
                                error_log("GAGAL DOWNLOAD: " . $result['msg']);
                                $pdf_location_final = '';
                            }
                        }
                    }
                  $nama_po = $base->dbGetOne("
                        SELECT
                         REGEXP_REPLACE(a.kode_spbgb, '[^A-Za-z0-9]', '', 'g')  || '_' ||
                         REGEXP_REPLACE(d.nama_supp, '[ .]+', '_', 'g') AS kode_gabung
                        FROM spb_gudang_besar a
                        LEFT JOIN mst_supplier d ON a.kode_supp = d.kode_supp
                        WHERE a.po_id = $reff_id;
                  ");

                  
                    if (!empty($pdf_location_final)) {
                        $penunjang_filename = '';
                        if ($source == 'radiologi') {
                            $penunjang_filename = "hasil_penunjang/RAD_" . $reg->fields['no_reg'] . "_" . $reff_id . ".pdf";
                        } elseif ($source == 'laboratorium') {
                            $penunjang_filename = "hasil_penunjang/lab/".$reff_id.".pdf";
			}elseif ($source == 'form_builder' && $reg->fields['ifirm_id'] != 1000 && stripos($title, 'resume medis') !== false) {
			    $penunjang_filename = "hasil_penunjang/resume/" . $reg->fields['no_reg'] . "_" . $reff_id . ".pdf";
			}else if ($source == 'purchasing'){
			   // penambahan copy ke tte_po
			    $penunjang_filename = "tte_po/" . $nama_po . '-' . $reff_id . ".pdf";

			}

                        if ($penunjang_filename) {
                            $dir = $base->kcfg['basedir'];
                            $folder_penunjang = dirname($dir . $penunjang_filename);
                            if (!is_dir($folder_penunjang)) {
                                mkdir($folder_penunjang, 0777, true);
                            }

                            $full_path = $dir . $pdf_location_final;
                            $target_path = $dir . $penunjang_filename;

                            //Jika file sudah ada, hapus terlebih dahulu agar direplace
                            if (file_exists($target_path)) {
                                unlink($target_path);
                            }

                            if (file_exists($full_path)) {
                                copy($full_path, $target_path);
                            } else {
                                error_log("GAGAL COPY: File tidak ditemukan di " . $full_path);
                            }
                        }
                    }
                }
			}

			if ($base->db->debug) {
				$base->db->rollbackTrans();
				die('D.E.B.U.G');
			} else if (!$ok) {
				$base->db->rollbackTrans();
			} else {
				$base->db->commitTrans();
			}

			if($from == ''){
				echo json_encode(array(
					'success' => (bool) $ok,
					'message' => $ok ? 'Ok' : 'Error',
					'data' => array(
						'signer_status_done' => $signer_status_done,
					),
				));
				die();
			}

		} /*}}}*/

    function sub_register_user($base) 
    {
        // $base->db->debug = true;
        $es = new esign($this->cfg->driver, $this->cfg);

        $pid = $this->get_var('pid');
        $data = array(
            'reference_number' => 'PRIV'.strtotime('now').'SMHG',
            'email' => $this->get_var('email_esign'),
            'phone' => $this->get_var('phone_esign'),
            'channel_id' => $this->cfg->esign_channel_id
        );

        $register = $es->register_user($data);
        
        if($register['status']=='ok')
        {
            // Update data person
            $uuid_data = json_encode(array(
                'register_token' => $register['data']->data->register_token,
                'reference_number' => $data['reference_number'],
                'registration_url' => $register['data']->data->registration_url
            ));

            // Tentukan PID yang akan digunakan
            // Untuk var $pid -> ini untuk master data dokter / pegawai / module pasien untuk payload yang di kirim dari sana
            // Sedangkan untuk session login pid ini digunakan untuk yang di module e-Sign
            $target_pid = $pid ? $pid : $this->S['userdata']->pid;
            
            $rs = $base->dbquery("SELECT email, mobile_nr, esign_uuid FROM person WHERE pid = ".$target_pid);
            
            $update_fields = array(
                "email = '".$data['email']."'",
                "mobile_nr = '".$data['phone']."'",
                "esign_is_registered = 't'"
            );
            
            // Cek dlu apakah perlu update uuid_data
            $email_changed = ($rs->fields['email'] != $data['email']); // Cek apakah email berubah
            $mobile_changed = ($rs->fields['mobile_nr'] != $data['phone']); // Cek apakah nomor telepon berubah
            $uuid_empty = empty($rs->fields['esign_uuid']); // Cek apakah uuid kosong
            
            // Update esign_uuid hanya jika:
            // 1. Email atau nomor telepon berubah, tanpa cek esign_uuid
            // 2. Email dan nomor telepon sama tapi uuid kosong
            if (($email_changed || $mobile_changed) || 
                (!$email_changed && !$mobile_changed && $uuid_empty)) {
                $update_fields[] = "esign_uuid = '".$uuid_data."'";
            }
            
            $sql = "UPDATE person SET ".implode(', ', $update_fields)." WHERE pid = ".$target_pid;

            $base->dbquery($sql);

            $ret = array(
                'status' => 'ok',
                'msg'    => 'Berhasil registrasi',
                'data'   => $register['data']
            );
        }
        else
        {
            $ret = array(
                'status' => 'error',
                'data'   => $register,
                'msg'    => $register['msg']->message
            );
        }

        echo json_encode($ret);
        exit;
    } /*}}}*/

    function sub_redirect_register_user($base)
    {
        $tpl = $base->_get_tpl("e_sign/register_user.html");

        $rs = $base->dbquery("SELECT * FROM person WHERE pid = ".$this->S['userdata']->pid);
        $esign_uuid = json_decode($rs->fields['esign_uuid']);

        $tpl->assign(array(
            'EMAIL' => $rs->fields['email'] ? $rs->fields['email'] : '', 
            'MOBILE_NR' => $rs->fields['mobile_nr'] ? $rs->fields['mobile_nr'] : '',
            'REGISTRATION_URL' => $esign_uuid->registration_url,
        ));

        $this->tpl =& $tpl;
    }

    function sub_check_register_status($base)
    {
        // $base->db->debug = true;
        $tpl = $base->_get_tpl("e_sign/check_register_status.html");

        $pid = $this->get_var('pid');
        $ereid = $this->get_var('ereid');
        if ($pid) { // Ini untuk kondisi ambil pid dari master data dokter
            $rs = $base->dbquery("SELECT * FROM person WHERE pid = ".$pid);
        } else { // Ini untuk kondisi ambil pid dari session userdata yang sedang login
            $rs = $base->dbquery("SELECT * FROM person WHERE pid = ".$this->S['userdata']->pid);
        }

        $esign_uuid = json_decode($rs->fields['esign_uuid']);
        $register_token = $esign_uuid ? $esign_uuid->register_token : '';
        $reference_number = $esign_uuid ? $esign_uuid->reference_number : '';
        
        $tpl->assign(array(
            'VESIGN_CHANNEL_ID' => $this->cfg->esign_channel_id,
            'USERNAME' => $rs->fields['esign_name'] ? $rs->fields['esign_name'] : '',
            'EMAIL' => $rs->fields['email'] ? $rs->fields['email'] : '', 
            'MOBILE_NR' => $rs->fields['mobile_nr'] ? $rs->fields['mobile_nr'] : '',
            'UUID' => $rs->fields['esign_uuid'] ? $rs->fields['esign_uuid'] : ''

        ));

        // Check registration status jika ada request AJAX
        if(isset($_POST['check_status'])) {
            $es = new esign($this->cfg->driver, $this->cfg);
	    $param = $rs->fields['esign_uuid'] ? 'reference_number|'.$reference_number.'|'.$register_token : 'privy_id|'.$rs->fields['nat_id_nr'].'|'.$rs->fields['esign_name'];
	    
	    $check_register = $es->check_user($param);
            
            if($check_register['status']=='ok') {
                $privy_id = $check_register['data']->data->privy_id;
                if ($pid) { // Ini untuk kondisi ambil pid dari master data dokter
                    if($check_register['data']->data->status == 'registered' || $check_register['data']->data->matched) {
                     if ($check_register['data']->data->matched) $privy_id = $rs->fields['esign_name'];
                        $sql = "UPDATE person SET esign_certified = 't', esign_name = '".$privy_id."' WHERE pid = ".$pid;
                     } else {
                        $sql = "UPDATE person SET esign_certified = 'f' WHERE pid = ".$pid;
                     }
                } else { // Ini untuk kondisi ambil pid dari session userdata yang sedang login
                    if($check_register['data']->data->status == 'registered') {
                        $sql = "UPDATE person SET esign_certified = 't', esign_name = '".$privy_id."' WHERE pid = ".$this->S['userdata']->pid;
                    } else {
                        $sql = "UPDATE person SET esign_certified = 'f' WHERE pid = ".$this->S['userdata']->pid;
                    }
                }

                $res = $base->dbquery($sql);

                if($res){
                        $ret = array(
                                'status' => 'ok',
                                'msg'    => 'Berhasil cek status',
                                'data'   => $check_register['data']
                        );
                }else{
                        $ret = array(
                            'status' => 'error',
                            'data'   => $check_register,
                            'msg'    => $check_register['msg']
                        );
                }
            } else {
                $ret = array(
                    'status' => 'error',
                    'data'   => $check_register,
                    'msg'    => $check_register['msg']
                );
            }
 

            echo json_encode($ret);
            exit;
        }

        $this->tpl =& $tpl;
    }

	function sub_apiConvertDocumentToPDF ($base) /*{{{*/
	{
		$regpid = $this->get_var('regpid', '', 'int');
		$pid = $this->get_var('pid', '', 'int');
		$source = $this->get_var('source', '', 'txt');
		$reff_id = $this->get_var('reff_id', '', 'int');
		$signature = $this->get_var('signature', '', 'txt');
		$ok = true;

		if (empty($source)) {
			die('Error: empty source!');
		}

		if($source == 'purchasing') {
			$noreg = 0;
		} else {
			$noreg = $base->dbGetOne("SELECT no_reg FROM regpatient WHERE regpid = " . $regpid);
		}

		$dir = $base->kcfg['basedir'];

		if($source == 'purchasing'){
                  $nama_po = $base->dbGetOne("
                        SELECT
                         REGEXP_REPLACE(a.kode_spbgb, '[^A-Za-z0-9]', '', 'g')  || '_' ||
                         REGEXP_REPLACE(d.nama_supp, '[ .]+', '_', 'g') AS kode_gabung
                        FROM spb_gudang_besar a
                        LEFT JOIN mst_supplier d ON a.kode_supp = d.kode_supp
                        WHERE a.po_id = $reff_id;
                  ");
                  $filename = "esign/unsigned/".$nama_po.'-'.$reff_id.".pdf";
		} else {
		  $filename = "esign/unsigned/".$source."-".$pid.'-'.$regpid.'-'.$reff_id.".pdf";
		}

		$penunjang_filename = "";

		// Menyimpan ke hasil_penunjang untuk kebutuhan bridging WA Blast
	/*	if ($source == 'radiologi') {
			$penunjang_filename = "hasil_penunjang/RAD_".$noreg."_".$reff_id.".pdf";
		} elseif ($source == 'laboratorium') {
			$penunjang_filename = "hasil_penunjang/LAB_".$noreg."_".$reff_id.".pdf";
		}

		// Memastikan folder hasil_penunjang ada
		if ($penunjang_filename) {
			$folder_penunjang = dirname($dir . $penunjang_filename);
			if (!is_dir($folder_penunjang)) {
				mkdir($folder_penunjang, 0777, true);
			}
		}*/

		// FT-231437-TC95713-CR_2445_-_Penambahan_fitur_esign_dan_emateraidi_modul_kwitansi_AR_jaminan_BPJS_TK[AI] START
		if ($source == 'print_invoice_kwitansi' || $source == 'print_invoice_cover_letter') {
			$data_ar = $base->dbquery("SELECT coid,invoice_num FROM gl_ap_ar WHERE gaaid = $reff_id");
		}
		// FT-231437-TC95713-CR_2445_-_Penambahan_fitur_esign_dan_emateraidi_modul_kwitansi_AR_jaminan_BPJS_TK[AI] END

		if (!file_exists($dir.$filename)) {
			if ($source == 'laboratorium') {
				$is_pa = $base->dbGetOne("SELECT is_pa FROM laboratory_order_chem WHERE locid =" .$reff_id);

				if($is_pa == 't'){
					$complete_url = $base->kcfg['url']."print.php?mod=laboratory_list_order_search_detail_nh&is_hide=t&locid=".$reff_id;

					$data_pdf = array(
                	                        'filename'  => $dir.$filename,
        	                                'url'  => $complete_url,
	                                );	

                        	        loadClass('pdf_utility');
                                	$pdf_utility = new pdf_utility;
                                	$res = $pdf_utility->ConvertToPDF($base, $data_pdf);

                                	$ok = $res['response']['status'] == 'success';

                                    if ($ok) {
                                        $upload_urls = $this->get_pa_upload_pdf_urls($base, $pid, $regpid);

                                        if (!empty($upload_urls)) {
                                            $main_rel  = $filename; // "esign/unsigned/laboratorium-PID-REGPID-REFFID.pdf"
                                            $main_url  = rtrim($base->kcfg['url'], '/').'/'.$main_rel;

                                            $data2 = array();

                                            $data2['x-main'] = array(
                                                "type" => 'pdf',
                                                "url"  => $main_url,
                                            );

                                            $i = 1;
                                            foreach ($upload_urls as $u) {
                                                $data2['x-upload-'.$i] = array(
                                                    "type" => 'pdf',
                                                    "url"  => $u,
                                                );
                                                $i++;
                                            }

                                            $datas = array(
                                                'files'    => $data2,
                                                'filename' => $dir.$filename, 
                                            );

                                            $datas = stripslashes(json_encode($datas));
                                            $datas = str_replace('^','&',$datas);
                                            $datas = json_decode($datas, true);

                                            $res_merge = $pdf_utility->mergeToPDF($base, $datas);
                                            $ok        = $res_merge['response']['status'] == 'success';

                                            if (!$ok) {
                                                error_log("GAGAL MERGE PDF PA: ".$dir.$filename);
                                            }
                                        }
                                    }

				}else{
					$path = 'sysmex/pdf/'.$reff_id.'.pdf';
					if (!file_exists($dir.$path)) {
					
					
						$ok = false;
					} else {
						copy($dir.$path, $dir.$filename);
					/*	if ($penunjang_filename && !file_exists($dir.$penunjang_filename)) {
							copy($dir.$path, $dir.$penunjang_filename); // tambahan untuk hasil_penunjang
						}*/
						$ok = file_exists($dir.$filename);
					}
				}
			} else {
				if ($source == 'radiologi') {
					$complete_url = $base->kcfg['url'].'print.php?mod=radiologi_result_noauth&romid='.$reff_id;
				} else if ($source == 'general_consent_patient') {
				       $complete_url = $base->kcfg['url'].'print.php?mod=patient_no_auth&cmd=general_consent&mode=view&pid='.$pid.'&iddoc='.$reff_id;	
                		} else if ($source == 'purchasing') {
                    			$complete_url = $base->kcfg['url'].'cetak.php?mod=print_po_rev_noauth&cmd=print_po&from=esign&po_id='.$reff_id;
                		} else if ($source == 'print_invoice_kwitansi') {
					$complete_url = $base->kcfg['url'].'cetak.php?mod=report_company_bill_noauth&cmd=print_invoice_kwitansi&gaaid='.$reff_id.'&inv_num='.$data_ar->fields['invoice_num'].'&firm_id='.$data_ar->fields['coid'].'&is_print=t&esign_print=t';
				}
				// FT-231437-TC95713-CR_2445_-_Penambahan_fitur_esign_dan_emateraidi_modul_kwitansi_AR_jaminan_BPJS_TK[AI] START
				else if ($source == 'print_invoice_cover_letter') {
					$complete_url = $base->kcfg['url'].'cetak.php?mod=report_company_bill_noauth&cmd=print_invoice_cover_letter&gaaid='.$reff_id.'&inv_num='.$data_ar->fields['invoice_num'].'&firm_id='.$data_ar->fields['coid'].'&is_print=t&esign_print=t';
				}
				// FT-231437-TC95713-CR_2445_-_Penambahan_fitur_esign_dan_emateraidi_modul_kwitansi_AR_jaminan_BPJS_TK[AI] END
				else {
					$moreData = $this->get_var('moreData', array(), 'txt');
					$complete_url = $base->kcfg['url'].$moreData['completeUrl'].'&'.http_build_query(array( 'signature' => $signature ));
				}

				$data_pdf = array(
					'filename'  => $dir.$filename,
					'url'  => $complete_url,
				);

				loadClass('pdf_utility');
				$pdf_utility = new pdf_utility;
				$res = $pdf_utility->ConvertToPDF($base, $data_pdf);

			/*	if ($penunjang_filename && $res['response']['status'] == 'success' && !file_exists($dir.$penunjang_filename)) {
					copy($dir.$filename, $dir.$penunjang_filename);
				}*/	


				$ok = $res['response']['status'] == 'success';
			}
		}

			echo json_encode(array(
				'success' => (bool) $ok,
				'message' => $ok ? 'Ok' : 'Error',
			));
			die();
	} /*}}}*/

	function sub_apiRequestEsignDocument ($base) /*{{{*/
	{
		$source = $this->get_var('source', '', 'txt');
		$reff_id = $this->get_var('reff_id', '', 'int');
		$regpid = $this->get_var('regpid', '', 'int');
		$pid = $this->get_var('pid', '', 'int');
		// FT-228544-TC94032-CR_2434_-_Aktivasi_fitur_e-meterai_di_kasir_dan_AR[AI] START
		$doc_process = $this->get_var('doc_process', 0, 'int');
		$source_meterai = $source;
		// FT-228544-TC94032-CR_2434_-_Aktivasi_fitur_e-meterai_di_kasir_dan_AR[AI] END
		// FT-231437-TC95713-CR_2445_-_Penambahan_fitur_esign_dan_emateraidi_modul_kwitansi_AR_jaminan_BPJS_TK[AI] START
		if ($doc_process == 2) {
			$source_meterai = $source . '_meterai';
		}
		// FT-231437-TC95713-CR_2445_-_Penambahan_fitur_esign_dan_emateraidi_modul_kwitansi_AR_jaminan_BPJS_TK[AI] END
		$ok = true;

		if (empty($reff_id)) {
			die('Error: empty reff_id!');
		}

		if (empty($source)) {
			die('Error: empty source!');
		}

	//	 if ($this->S['userdata']->pid == 1) $base->db->debug = true;
		$base->db->beginTrans();

		$dir = "esign/unsigned/";
		if($source == 'purchasing'){
		  $nama_po = $base->dbGetOne("
			SELECT
    			 REGEXP_REPLACE(a.kode_spbgb, '[^A-Za-z0-9]', '', 'g')  || '_' ||
    			 REGEXP_REPLACE(d.nama_supp, '[ .]+', '_', 'g') AS kode_gabung
                        FROM spb_gudang_besar a
                        LEFT JOIN mst_supplier d ON a.kode_supp = d.kode_supp
                        WHERE a.po_id = $reff_id;
		  ");
		  $filename = $nama_po.'-'.$reff_id.".pdf";
		}else{
		  $filename = $source."-".$pid.'-'.$regpid.'-'.$reff_id.".pdf";
		}

		if (!file_exists($base->kcfg['basedir'].$dir.$filename)) {
			die('File PDF Not Exists!');
		}

		$edid = $base->dbGetOne("SELECT nextval('esign_document_edid_seq')");
		$record = array(
			'edid' => $edid,
			'reff_id' => $reff_id,
			'regpid' => ($source == 'general_consent_patient') ? $pid : $regpid,
			'title' => $filename,
			'filename' => $filename,
			'pdf_location_original' => $dir.$filename,
			// FT-228544-TC94032-CR_2434_-_Aktivasi_fitur_e-meterai_di_kasir_dan_AR[AI] START
			'source' => $source_meterai,
			// FT-228544-TC94032-CR_2434_-_Aktivasi_fitur_e-meterai_di_kasir_dan_AR[AI] END
			'status' => 1,
			'create_id' => $this->S['userdata']->pid,
			'create_time' => 'now()',
		);

		if($source == 'radiologi' || $source == 'laboratorium' || $source == 'purchasing'){
			$autosign = 1;
		}else{
			$autosign = 0;
		}

		// FT-228544-TC94032-CR_2434_-_Aktivasi_fitur_e-meterai_di_kasir_dan_AR[AI] START
		$rs = $base->dbQuery("SELECT * FROM esign_document WHERE source = '{$source_meterai}' AND reff_id = {$reff_id}");
		// FT-228544-TC94032-CR_2434_-_Aktivasi_fitur_e-meterai_di_kasir_dan_AR[AI] END

		if (!$rs->EOF) {
			die('Dokumen Sudah Pernah Dilakukan Request E-Sign dan Tidak Bisa Dilakukan Request E-Sign Ulang!');
		}

		$sql = $base->db->GetInsertSQL($rs, $record);
		if ($ok) $ok = $base->dbQuery($sql);

		$data_signer = $this->get_var('signature', array());
		$user_data = array();
		loadClass('pdf_utility');
		$pdf_utility = new pdf_utility;

		$qr_position = null;
		if ($source == 'laboratorium') {
			$qr_position = array(
				'page' => intval($pdf_utility::getPDFPageCount($base->kcfg['basedir'].$dir.$filename)),
				'offset_x' => 274,
				'offset_y' => 30,
				'position' => 'bottom_left',
			);
		}

		foreach ($data_signer as $signature) {
			if (!$ok) break;

			if ($signature['signer_visual'] != 0) {
				$ok = $pdf_utility->findCoordinate($base, $base->kcfg['url'].$dir.$filename, $reff_id.':'.$signature['signature_name'], $this->S['userdata']->esign_configs->driver);
				$xy['x'] = intval($ok['response']['coordinate'][0]['x']);
				$xy['y'] = intval($ok['response']['coordinate'][0]['y']);
				$xy['page'] = intval($ok['response']['coordinate'][0]['page']);
				if (!$xy['x'] && !$xy['y'] && !$xy['page']) {
					die($signature['signature_name'].' : PDF Coordinate Not Found!');
				}

				$coordinate = array(
					'isVisualSign' => 'YES',
					'coordinateX' => (string) $xy['x'],
					'coordinateY' => (string) $xy['y'],
					'lowerLeftX' => (string) ($xy['x'] - 24),
					'lowerLeftY' => (string) ($xy['y'] + 40),
					'upperRightX' => (string) ($xy['x'] + 104),
					'upperRightY' => (string) ($xy['y'] - 24),
					'page' => (string) $xy['page'],
					'certificateLevel' => 'NOT_CERTIFIED',
					'varLocation' => 'Bandung',
					'varReason' => $this->S['userdata']->esign_configs->esign_reason,
				);
			} else {
				$coordinate = array(
					'isVisualSign' => 'NO',
					'certificateLevel' => 'NOT_CERTIFIED',
					'varLocation' => 'Bandung',
					'varReason' => $this->S['userdata']->esign_configs->esign_reason,
				);
			}

			if ($ok) {
				$user_data[] = array(
					'data' => $coordinate,
					'user_id' => $signature['signer_name'],
					'qr_position' => $qr_position,
					'autosign' => $autosign
				);
			} else {
				$ok = false;
			}

		}

		// FT-228544-TC94032-CR_2434_-_Aktivasi_fitur_e-meterai_di_kasir_dan_AR[AI] START
		$e_meterai = null;
		// FT-231437-TC95713-CR_2445_-_Penambahan_fitur_esign_dan_emateraidi_modul_kwitansi_AR_jaminan_BPJS_TK[AI] START
		if (($doc_process == 3 || $doc_process == 2) && $ok) {
		// FT-231437-TC95713-CR_2445_-_Penambahan_fitur_esign_dan_emateraidi_modul_kwitansi_AR_jaminan_BPJS_TK[AI] END
			$ok = $pdf_utility->findCoordinate($base, $base->kcfg['url'].$dir.$filename, $reff_id, $this->S['userdata']->esign_configs->driver, 'METERAI');
			$mxy['x'] = floatval($ok['response']['coordinate'][0]['x']);
			$mxy['y'] = floatval($ok['response']['coordinate'][0]['y']);
			$mxy['page'] = intval($ok['response']['coordinate'][0]['page']);
			if (!$mxy['x'] && !$mxy['y'] && !$mxy['page']) {
				die('E-Meterai : PDF Coordinate Not Found!');
			}

			$e_meterai = array(
				'doc_category' => 'Bukti Pembayaran',
				'stamp_position' => array(array(
					'pos_x' => $mxy['x'],
					'pos_y' => $mxy['y'] + 70,
					'page' => $mxy['page'],
					'dimension' => 79.43023251,
				)),
			);
		}
		// FT-228544-TC94032-CR_2434_-_Aktivasi_fitur_e-meterai_di_kasir_dan_AR[AI] END

			if ($ok) {
				loadClass('esign');

				$es = new esign($this->S['userdata']->esign_configs->driver, $this->S['userdata']->esign_configs);
				// FT-228544-TC94032-CR_2434_-_Aktivasi_fitur_e-meterai_di_kasir_dan_AR[AI] START
				$upload_result = $es->upload_and_set($filename, $base->kcfg['basedir'].$dir.$filename, $user_data, $doc_process, $e_meterai);
				// FT-228544-TC94032-CR_2434_-_Aktivasi_fitur_e-meterai_di_kasir_dan_AR[AI] END

				if ($upload_result['status'] != 'ok') {
					die('Gagal Mengirim Dokumen ke Provider! ["'.$upload_result['msg'].'"]');
				}
			}

			$rs = $base->dbQuery("SELECT * FROM esign_document_signer WHERE 1=2");
		$i = 0;
		foreach ($data_signer as $signature) {
			if (!$ok) break;

			$record = array(
				'edid' => $edid,
				'pid' => $signature['signer_id'],
				'esign_name' => $signature['signer_name'],
				'signature_text' => $signature['signature_name'],
				'signature_data' => json_encode($signature),
				'coordinate' => json_encode($user_data[$i]),
				'order_id' => $upload_result['user_file_map'][$i]['file_id'],
				'signer_status' => 0,
				'sign_url' => $upload_result['user_file_map'][$i]['sign_url'],
			);

			$sql = $base->db->GetInsertSQL($rs, $record);
			if ($ok) $ok = $base->dbQuery($sql);

			$i++;
		}

		if ($ok) $ok = $base->db->Execute("UPDATE esign_document SET data = ? WHERE edid = ?", array(json_encode($upload_result), $edid));

		if ($base->db->debug) {
			$base->db->rollbackTrans();
			die('D.E.B.U.G');
		} else if (!$ok) {
			$base->db->rollbackTrans();
		} else {
			$base->db->commitTrans();
		}

		echo json_encode(array(
			'success' => (bool) $ok,
			'message' => $ok ? 'Ok' : 'Error',
		));
		die();
		
		
	} /*}}}*/

    function sub_redirect_register_user_relation($base)
    {
        // $base->db->debug = true;
        $tpl = $base->_get_tpl("e_sign/register_user_relation.html");
        $tpl->defineDynamicBlock('row');

        $pid = $this->get_var('pid');
        $cari_nama = $this->get_var('cari_nama', '', 'txt');
        $cari_nik = $this->get_var('cari_nik', '', 'txt');
        $cari_status = $this->get_var('cari_status', '', 'txt');

        $sqladd = "";
        
        if ($cari_nama != '') {
            $nama_lower = strtolower($cari_nama);
            $sqladd .= " AND LOWER(name_real) LIKE '%$nama_lower%'";
        }
        
        if ($cari_nik != '') {
            $sqladd .= " AND nik = '$cari_nik'";
        }

        if ($cari_status != '') {
            $sqladd .= " AND esign_certified = '$cari_status'";
        }
        
        $sql = "SELECT * FROM esign_relations WHERE pid = $pid ".$sqladd." ORDER BY ereid ASC";
        $rs = $base->dbquery($sql);

        $no = 0;

        // Combo box status
        $sql_cbstat = array();
        $sql_cbstat[] = "SELECT 'Semua' as status, '' as label";
        $sql_cbstat[] = "SELECT 'Certified' as status, 't' as label";
        $sql_cbstat[] = "SELECT 'Not Certified' as status, 'f' as label";
        $sql_cb = implode(" UNION ALL ", $sql_cbstat);
        $rs_cb = $base->dbquery($sql_cb);
        $cmbstat = $rs_cb->getmenu2('cari_status', $cari_status, false, false, 0, 'class="textbox"');

        // B: PAGING
        // Loop untuk menambahkan parameter dari array $this->P ke link paging
        foreach($this->P as $k => $v) {
            $add_link .= "&".$k."=".$v;
        }   
                
        // Loop untuk menambahkan parameter dari array $this->Q ke link paging
        // Kecuali parameter row, mod dan cmd
        foreach($this->Q as $k => $v) {
            if($k != 'row' && $k != 'mod' && $k != 'cmd') {
                $add_link .= "&".$k."=".$v;
            }
        }

        $row = $this->get_var('row', 0, 'int');
        $link = '&mod='.$this->get_var('mod').'&cmd='.$this->get_var('cmd').''.$add_link;
        global $QUERY_STRING;
        $QUERY_STRING = $link;
        
        $p = new TeraNavbar($base);
        $p->show_page_num = true;
        $rowperpage = 10;
        
        $rs = $p->Execute($sql, $rowperpage, $rowperpage);
        
        $l = "";
        $links = $p->getlinks("all", "on");
        for ($y = 0; $y < count($links); $y++) {
             $l .= $links[$y] . "&nbsp;&nbsp;";
        }
        
        $tpl->assign('PREVNEXT', $l);
        // E: PAGING
        
        if($rs->EOF)
            $tpl->assign('row','<tr><td colspan="8">'.$base->getLang('Data Kosong').'</td></tr>');

        while(!$rs->EOF)
        {
            $esign_uuid = json_decode($rs->fields['esign_uuid']);
            
            $tpl->assignDynamic('row',array(
                'VNO' => ++$no,
                'VEREID' => $rs->fields['ereid'],
                'VNAMA' => $rs->fields['name_real'],
                'VEMAIL' => $rs->fields['email'],
                'VNOHP' => $rs->fields['mobile_nr'],
                'VSTATUS' => $rs->fields['esign_certified'] == 't' ? '<label style="color: green;">Certified</label>' : '<label style="color: red;">Not Certified</label>',
                'VNIK' => $rs->fields['nik'],
                'VESIGN_NAME' => $rs->fields['esign_name'],
                'REGISTRATION_URL' => $this->S['userdata']->esign_configs->driver == 'privy' ? $esign_uuid->registration_url : '',
            ));
            $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }

        $tpl->assign(array(
            'VPID' => $pid,
            'VNAME' => $cari_nama,
            'VNIK' => $cari_nik,
            'VCMBSTAT' => $cmbstat,
            'SID' => MYSID
        ));

        $this->tpl =& $tpl;
    }

    function sub_register_user_relation($base) 
    {
        // if ($this->S['userdata']->pid == 1) $base->db->debug = true;

				$base->db->beginTrans();
				$es = new esign($this->cfg->driver, $this->cfg);

				$control = $this->get_var('control', '', 'txt');
				$pid = $this->get_var('pid', '', 'int');
				$name_real = $this->get_var('nama', '', 'txt');
				$nik = $this->get_var('nik', '', 'txt');
				$email = $this->get_var('email', '', 'txt');
				$phone = $this->get_var('nohp', '', 'txt');
				$esignName = $this->get_var('esignName', '', 'txt');
				$ok = false;

				$data_other = array(
					'pid' => $pid,
					'name_real' => $name_real,
					'nik' => $nik,
					'mobile_nr' => $phone,
					'email' => $email,
					'create_id' => $this->S['userdata']->pid,
					'create_time' => 'now()',
					'modify_id' => $this->S['userdata']->pid,
					'modify_time' => 'now()',
				);
				if ($control == 'connect') {
					$cek = $es->check_user('privy_id|'.$nik.'|'.$esignName);
					$ok = $cek['status'] == 'ok';
					if ($ok) {
						$data_other['esign_name'] = $esignName;
						$data_other['esign_certified'] = 't';
					} else {
						$msg = $cek['msg']->message.': '.$cek['msg']->errors[0]->messages[0];
						if (!$cek['data']->data->matched) $msg = 'NIK and Privy ID didn\'t match!';
						$ret = array(
							'status' => 'error',
							'data'   => null,
							'msg'    => $msg,
						);
					}
				} else if ($control == 'registration') {
					$data = array(
            'reference_number' => 'PRIV'.strtotime('now').'SMHG',
            'email' => $email,
            'phone' => $phone,
            'channel_id' => $this->cfg->esign_channel_id
					);

					$register = $es->register_user($data);
					$ok = $register['status'] == 'ok';

					if ($ok) {
						$uuid_data = json_encode(array(
							'register_token' => $register['data']->data->register_token,
							'reference_number' => $data['reference_number'],
							'registration_url' => $register['data']->data->registration_url
						));

						$data_other['esign_is_registered'] = 't';
						$data_other['esign_uuid'] = $uuid;

						$data_ret = $register['data'];
					} else {
						$ret = array(
							'status' => 'error',
							'data'   => $register,
							'msg'    => $register['msg']->message,
						);
					}
				}
        
        if($ok) {
					$rs = $base->dbQuery("SELECT * FROM esign_relations");

					$sql = $base->db->GetInsertSQL($rs, $data_other);
					$base->dbquery($sql);

					$ret = array(
						'status' => 'ok',
						'msg'    => 'Berhasil menambah data',
						'data'   => $data_ret,
					);
        }

				if ($base->db->debug) {
					myprint_r($data_other);
					myprint_r(compact(array('ok', 'ret')));
					$base->db->rollbackTrans();
					die('D.E.B.U.G');
				}

				if (!$ok) {
					$base->db->rollbackTrans();
				} else {
					$base->db->commitTrans();
				}

        echo json_encode($ret);
        exit;
    } /*}}}*/

    function sub_check_register_status_relation($base)
    {
        $ereid = $this->get_var('ereid','','int');

        $rs = $base->dbquery("SELECT * FROM esign_relations WHERE ereid = ".$ereid);
        
        if(!$rs->EOF) {
            $esign_uuid = json_decode($rs->fields['esign_uuid']);
            $register_token = $esign_uuid ? $esign_uuid->register_token : '';
            $reference_number = $esign_uuid ? $esign_uuid->reference_number : '';

            $es = new esign($this->cfg->driver, $this->cfg);
						$param = $rs->fields['esign_uuid'] ? 'reference_number|'.$reference_number.'|'.$register_token : 'privy_id|'.$rs->fields['nik'].'|'.$rs->fields['esign_name'];
            $check_register = $es->check_user($param);
            
            if($check_register['status']=='ok') {
                $privy_id = $check_register['data']->data->privy_id;
                
                if($check_register['data']->data->status == 'registered' || $check_register['data']->data->matched) {
										if ($check_register['data']->data->matched) $privy_id = $rs->fields['esign_name'];
                    $sql = "UPDATE esign_relations SET esign_certified = 't', esign_name = '".$privy_id."' WHERE ereid = ".$ereid;
                } else {
                    $sql = "UPDATE esign_relations SET esign_certified = 'f', esign_name = null WHERE ereid = ".$ereid;
                }

                $base->dbquery($sql);

                $ret = array(
                    'status' => 'ok',
                    'msg'    => 'Berhasil cek status',
                    'data'   => $check_register['data']
                );
            } else {
                $ret = array(
                    'status' => 'error',
                    'data'   => $check_register,
                    'msg'    => $check_register['msg']
                );
            }
        } else {
            $ret = array(
                'status' => 'error',
                'msg'    => 'Data tidak ditemukan'
            );
        }

        echo json_encode($ret);
        exit;
    }

    function sub_act_input_otp_today($base) /*{{{*/
		{
			// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
			$signer_id = $this->get_var('signer_id', '', 'int');
			$otp = $this->get_var('otp', '', 'int');
			$user_id = $this->S['userdata']->pid;
			$base->db->beginTrans();

			$rs = $base->db->Execute("SELECT * FROM esign_otp_daily WHERE pid = ? AND date(otp_date) = date(?)", array($signer_id, 'now()'));

			$record = array(
				'otp' => $otp,
				'pid' => $signer_id,
				'otp_date' => 'now()',
			);
			if ($rs->EOF) {
				$record['create_id'] = $user_id;
				$record['create_time'] = 'now()';
				$sql = $base->db->GetInsertSQL($rs, $record);
				$ok = $base->db->Execute($sql);
			} else {
				$record['modify_id'] = $user_id;
				$record['modify_time'] = 'now()';
				$sql = $base->db->GetUpdateSQL($rs, $record, true);
				$ok = $base->db->Execute($sql, array($signer_id, 'now()'));
			}

			if ($base->db->debug) {
				$base->db->rollbackTrans();
				die('DEBUG');
			} else if (!$ok) {
				$base->db->rollbackTrans();
				$message = 'OTP Gagal Disimpan!';
			} else {
				$base->db->commitTrans();
				$message = 'OTP Berhasil Disimpan!';
			}

			echo json_encode(array(
				'success' => (bool) $ok,
				'message' => $message
			));
			die();
		} /*}}}*/

    function sub_act_validate_otp_today($base) /*{{{*/
		{
			// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
			$signer_id = $this->get_var('signer_id', '', 'int');
			$otp = $this->get_var('otp', '', 'int');
			$user_id = $this->S['userdata']->pid;
			$ok = false;

			$rs = $base->db->Execute("SELECT * FROM esign_otp_daily WHERE pid = ? AND date(otp_date) = date(?)", array($signer_id, 'now()'));

			if ($rs->EOF) {
				$message = 'OTP Belum Disetting!';
			} else {
				$ok = $rs->fields['otp'] == $otp;
				if ($ok) {
					$message = 'ok';
				} else {
					$message = 'OTP Salah!';
				}
			}

			echo json_encode(array(
				'success' => (bool) $ok,
				'message' => $message
			));
			die();
		} /*}}}*/

		function sub_connect_privy_account ($base) /*{{{*/
		{
			// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
			$pid = $this->get_var('pid', '', 'int');
			$esign_name = $this->get_var('esign_name', '', 'txt');
			$base->db->beginTrans();

			$rs = $base->db->Execute("SELECT esign_name, esign_certified FROM person WHERE pid = ?", array($pid));

			$record = array(
				'esign_name' => $esign_name,
				'esign_certified' => 't',
			);

			$sql = $base->db->GetUpdateSQL($rs, $record, true);
			$ok = $base->db->Execute($sql, array($pid));

			if ($base->db->debug) {
				$base->db->rollbackTrans();
				die('DEBUG');
			} else if (!$ok) {
				$base->db->rollbackTrans();
				$message = 'Konektifitas Gagal Disimpan!';
			} else {
				$base->db->commitTrans();
				$message = 'Konektifitas Berhasil Disimpan!';
			}

			echo json_encode(array(
				'success' => (bool) $ok,
				'message' => $message
			));
			die();
		} /*}}}*/

		function sub_apiDeleteEsignDocument ($base) /*{{{*/
		{
			// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
			$reff_id = $this->get_var('reff_id', '', 'int');
			$source = $this->get_var('source', '', 'txt');
			$base->db->beginTrans();

			$base->db->SetFetchMode(ADODB_FETCH_ASSOC);
			$rs = $base->db->Execute("SELECT * FROM esign_document WHERE reff_id = ? AND source = ?", array($reff_id, $source));
			$base->db->SetFetchMode(ADODB_FETCH_DEFAULT);

			# muzz: di pindah ke trigger esign_document_signer_backup
			# $ok = $base->db->Execute("INSERT INTO esign_document_signer_backup SELECT nextval('esign_document_signer_backup_edsbid_seq'), * FROM esign_document_signer WHERE edid = ?", array($rs->fields['edid']));

			# muzz: di pindah ke trigger esign_document_signer_backup
			# if ($ok) $ok = $base->db->Execute("INSERT INTO esign_document_backup SELECT nextval('esign_document_backup_edbid_seq'), {$this->S['userdata']->pid}, now(), * FROM esign_document WHERE edid = ?", array($rs->fields['edid']));
			$ok = true;

			if ($ok) {
				if($rs->fields['source'] == 'radiologi' || $rs->fields['source'] == 'laboratorium'){
                $ok = $base->db->Execute("
                    INSERT INTO esign_document_history (
                        delete_id,
                        delete_time,
                        edid,
                        reff_id,
                        regpid,
                        title,
                        filename,
                        pdf_location_original,
                        pdf_location_provider,
                        pdf_location_final,
                        source,
                        status,
                        data,
                        create_id,
                        create_time,
                        latest_upload_time,
                        latest_download_time
                    )
                    SELECT
                        ? AS delete_id,
                        NOW() AS delete_time,
                        edid,
                        reff_id,
                        regpid,
                        title,
                        filename,
                        pdf_location_original,
                        pdf_location_provider,
                        pdf_location_final,
                        source,
                        status,
                        data,
                        create_id,
                        create_time,
                        latest_upload_time,
                        latest_download_time
                    FROM esign_document
                    WHERE edid = ?
                ", array(
                    $this->S['userdata']->pid,
                    $rs->fields['edid']
		));
				}
            }

			@unlink($base->kcfg['basedir'].$rs->fields['pdf_location_original']);
			@unlink($base->kcfg['basedir'].$rs->fields['pdf_location_final']);

			if ($ok) $ok = $base->db->Execute("DELETE FROM esign_document WHERE edid = ?", array($rs->fields['edid']));

			if ($base->db->debug) {
				$base->db->rollbackTrans();
				die('DEBUG');
			} else if (!$ok) {
				$base->db->rollbackTrans();
				$message = 'Dokumen E-Sign Gagal Dihapus!';
			} else {
				$base->db->commitTrans();
				$message = 'Dokumen E-Sign Berhasil Dihapus!';
			}

			echo json_encode(array(
				'success' => (bool) $ok,
				'message' => $message
			));
			die();
		} /*}}}*/

		function sub_delete_relation($base) /*{{{*/
		{
		//	if ($this->S['userdata']->pid == 1) $base->db->debug = true;
			header('Content-Type: application/json');
			session_start();

			$ereid = $this->get_var('ereid', 0, 'int');
			$ok = false;
			$message = '';

			// Validasi parameter
			if ($ereid <= 0) {
				$message = 'Parameter tidak valid';
			} else {
				$cek = $base->dbgetone("SELECT ereid FROM esign_relations WHERE ereid = $ereid");

				if (!$cek) {
					$message = 'Data tidak ditemukan';
				} else {
					$base->db->beginTrans();

					$res = $base->dbquery("DELETE FROM esign_relations WHERE ereid = $ereid");

					if ($res) {
						$base->db->commitTrans();
						$ok = true;
						$message = 'Relasi keluarga berhasil dihapus.';
					} else {
						$base->db->rollBackTrans();
						$message = 'Gagal menghapus data.';
					}
				}
			}

			echo json_encode(array(
				'status' => $ok ? 'ok' : 'error',
				'msg' => $message
			));
			die();
		} /*}}}*/

        protected function get_pa_upload_pdf_urls($base, $pid, $regpid)
        {
            $pid_folder0 = $this->resize_string_width($pid, 10, "0");
            $upload_path = KCFG_BASEDIR . "/medical_documents/uploads/" . $pid_folder0;

            if (!is_dir($upload_path) || !is_readable($upload_path)) {
                return array();
            }

            $pid_clean    = preg_replace('/[^0-9]/', '', $pid);
            $regpid_clean = preg_replace('/[^0-9]/', '', $regpid);

            // *_PID_REGPID_452_*
            $pattern   = sprintf('%s/*_%s_%s_452_*', $upload_path, $pid_clean, $regpid_clean);
            $all_files = glob($pattern, GLOB_NOSORT);

            $files = array_filter($all_files, function($f){
                return strtolower(pathinfo($f, PATHINFO_EXTENSION)) === 'pdf';
            });

            sort($files);

            $urls = array();
            foreach ($files as $f) {
                $rel  = str_replace(KCFG_BASEDIR, '', $f); 
                $urls[] = rtrim($base->kcfg['url'], '/').$rel;
            }

            return $urls;
        }



}

?>
