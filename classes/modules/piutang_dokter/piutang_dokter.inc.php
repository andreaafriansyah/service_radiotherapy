<?php
/**
 * cxcx
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class piutang_dokter extends keuangan
{

  //parameter 'base' is a caller class that extends base class
  function rekap_jasa_medis(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("piutang_dokter: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("keuangan.rekap_jasa_medis: no submenu '$submenu' function");
    return $this;
  }/*}}}*/

  function sub_view_flow($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('module_flow.html');
    $tpl->assign('IMG','images/keuangan_flow.png');
    $this->info_rs($base,$tpl);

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
			else
		{
	       $this->sub_list_piutang_dokter($base); 
		}
	}/*}}}*/
  
  function sub_list_piutang_dokter($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('list_piutang_dokter.html');
    if ($this->get_var('xls') == 'yes')
    {
      $tpl->defineDynamicBlock(array('row','search'));
      $tpl->assign('search','Piutang Dokter');
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=piutang_dokter.xls');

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
    
    $pid_dokter = $this->get_var('pid_dokter');
    $tgl1 = $this->get_var('tgl1',date('01-m-Y'));
    $tgl2 = $this->get_var('tgl2',date('d-m-Y'));
    $keterangan = $this->get_var('keterangan');
    
    $rs_dokter = $base->dbQuery("SELECT name_real, pid FROM person WHERE is_doctor='t' ORDER BY name_real");
    
    $tpl->assign(array(
          'tgl1'         => $tgl1,
          'tgl2'        => $tgl2,
          'keterangan'  => $keterangan,
          'cb_dokter'   => $rs_dokter->getMenu2('pid_dokter',$pid_dokter,true,false,1,'id="pid_dokter"')
    ));
	
    if($pid_dokter !='') $add_filter = " AND pid_dokter=$pid_dokter";
    
    if($keterangan != '') $add_filter .= " AND a.keterangan ILIKE '".trim($keterangan)."'";
    
    $sql ="SELECT a.*, b.name_real AS nama_dokter, c.name_real AS user_input, d.gltid  
           FROM piutang_dokter a, person b, person c, gl_trans d 
           WHERE date(a.tanggal) BETWEEN '$tgl1' AND '$tgl2' $add_filter AND a.pdid=d.reff_id AND d.gttid=70 AND a.pid_dokter=b.pid AND c.pid=a.create_id
           ORDER BY a.tanggal DESC";
		   
	// $this->myprint_r($sql);
    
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
    
    if($rs->EOF) $tpl->assign('row','<tr><td colspan="6">&nbsp;</td></tr>');
    while(!$rs->EOF)
    {
        $tombol = ($rs->fields['nominal_settle']==0)?"<img src='images/mark1.gif' style='cursor: pointer;' onclick='delete_piutang(".$rs->fields['pdid'].",".$rs->fields['gltid'].");' />":"";
        $tpl->assignDynamic('row',array(
              'vtanggal'        => date('d M Y',strtotime($rs->fields['tanggal'])),
              'vnama_dokter'    => $rs->fields['nama_dokter'],
              'vnominal'        => number_format($rs->fields['nominal'],'0',',','.'),
              'vketerangan'     => $rs->fields['keterangan'],
              'vuser_input'     => $rs->fields['user_input'],
              'vaction'         => $tombol,
	      'vgltid'          => $rs->fields['gltid'],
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
  
  function sub_proses_piutang_dokter($base)
  {
    $tpl = $base->_get_tpl('proses_piutang_dokter.html');
    
    $rs_dokter = $base->dbQuery("SELECT name_real, pid FROM person WHERE is_doctor='t' ORDER BY name_real");
    $rs_kas = $base->dbQuery("SELECT coaname || ' - ' || coacode, coaid FROM gl_coa WHERE coacode ILIKE '10%' AND allow_post IS TRUE");
    $cb_dokter = '<select name="pid_dokter[]" class="pid_dokter" ><option></option>';
    while(!$rs_dokter->EOF)
    {
        $cb_dokter .='<option value="'.$rs_dokter->fields['pid'].'">'.$rs_dokter->fields['name_real'].'</option>';
        $rs_dokter->movenext();
    }
    $cb_dokter .='</select>';
    
    $tpl->assign(array(
          'vtgl' => date('d-m-Y'),
          'cb_dokter'   => $cb_dokter,
          'vnominal'    => '',
          'cb_kas'      => $rs_kas->getMenu2('coaid_kas','',true,false,1,'id="coaid_kas"')
    ));
    $this->tpl = $tpl;
  }
  
  function sub_save_piutang_dokter($base)
  {
    $pid_dokter = $this->get_var('pid_dokter');
    $nominal = $this->get_var('nominal');
    $keterangan = $this->get_var('keterangan');
    $tanggal = $this->get_var('tanggal');
    $userid = $this->S['userdata']->pid;
    // $coaid_piutang = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account='MYCOA_PIUTANG_DOKTER'");
    $coaid_piutang = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE coacode = '101040301'");
    $coaid_kas = $this->get_var('coaid_kas');
    
    if($coaid_piutang ==''){
        die("<script>alert('COA Piutang dokter belum disetting !');
              window.location.replace('?mod=piutang_dokter&cmd=proses_piutang_dokter');
            </script>");
    }
    #$base->db->debug = true;
    if(is_array($pid_dokter)){
        
        $base->db->beginTrans();
        $ok = true;
        
        foreach($pid_dokter AS $id => $value)
        {
            if(!$ok) break;
            
            $nama_dokter = $base->dbGetOne("SELECT name_real FROM person WHERE pid=".$value); 
            
            $ok = $base->dbQuery("INSERT INTO piutang_dokter (tanggal, pid_dokter, nominal, keterangan, create_id, create_time) VALUES('".$tanggal[$id]."',$value, ".$nominal[$id].", '".$keterangan[$id]."',$userid, 'now()')");
            if($ok)
            $ok = $base->dbQuery("INSERT INTO gl_trans (gttid, trans_date, reff_id, other_id, description, modify_id, create_id,create_time, modify_time) VALUES(70,'".$tanggal[$id]."', currval('piutang_dokter_pdid_seq'), $value, 'PIUTANG DOKTER/PENGAMBILAN CASH : $nama_dokter, ".$keterangan[$id]."', $userid, $userid, 'now()', 'now()')");
            
            if($ok)
            $ok = $base->dbQuery("INSERT INTO gl_transdetail (gltid, gttid, gttid_type, trans_date, debet, credit, coaid, reff_id, other_id, detailnote, create_id, modify_id, create_time, modify_time)
                                    VALUES(currval('gl_trans_gltid_seq'),70,1,'".$tanggal[$id]."', ".$nominal[$id].",0, $coaid_piutang, currval('piutang_dokter_pdid_seq'), $value, 'PIUTANG DOKTER / PENGAMBILAN CASH : $nama_dokter, ".$keterangan[$id]."',$userid, $userid, 'now()','now()')
                                 ");
            
            if($ok)
            $ok = $base->dbQuery("INSERT INTO gl_transdetail (gltid, gttid, gttid_type, trans_date, debet, credit, coaid, reff_id, other_id, detailnote, create_id, modify_id, create_time, modify_time)
                                    VALUES(currval('gl_trans_gltid_seq'),70,2,'".$tanggal[$id]."', 0, ".$nominal[$id].", $coaid_kas, currval('piutang_dokter_pdid_seq'), $value, 'PIUTANG DOKTER / PENGAMBILAN CASH : $nama_dokter, ".$keterangan[$id]."',$userid, $userid, 'now()','now()')
                                 ");
            
            if($ok)
            $ok = $base->dbQuery("UPDATE gl_trans SET is_posted='t' WHERE gltid=currval('gl_trans_gltid_seq')");
        }
        
        if($base->db->debug)
        {
            $base->db->rollbackTrans();
            die("DEBUG CX");
        }
        
        if($ok)
        {
            $base->db->commitTrans();
            die("<script>alert('Data berhasil disimpan !');
              window.location.replace('?mod=piutang_dokter&cmd=list_piutang_dokter');
            </script>");
        }
        else
        {
            $base->db->rollbackTrans();
            die("<script>alert('Data GAGAL disimpan !');
              window.location.replace('?mod=piutang_dokter&cmd=proses_piutang_dokter');
            </script>");
        }
    }
    else
    {
        die("<script>alert('List Kosong !');
          window.location.replace('?mod=piutang_dokter&cmd=proses_piutang_dokter');
        </script>");
    }
  }
  
  function sub_delete_piutang_dokter($base)
  {
    $pdid = $this->get_var('pdid');
    $gltid = $this->get_var('gltid');
    
    $base->db->beginTrans();
    
    $cek_settle = $base->dbGetOne("SELECT cbiid FROM piutang_dokter WHERE pdid=$pdid");
    
    if($cek_settle =='')
    {
        $ok = $base->dbQuery("DELETE FROM piutang_dokter WHERE pdid=".$pdid);
    
        if($ok)
        $ok = $base->dbQuery("SELECT reverse_journal_by_gltid($gltid)");
        
        if($ok)
        {
            $base->db->commitTrans();
            die("
                <script>alert('Data berhasil dihapus !');window.location.replace('?mod=piutang_dokter&cmd=list_piutang_dokter');</script>
            ");
        }
        else
        {
            $base->db->rollbackTrans();
            die("
                <script>alert('Data GAGAL dihapus !');window.location.replace('?mod=piutang_dokter&cmd=list_piutang_dokter');</script>
            ");
        }    
    }
    else
    {
        die("
                <script>
                    alert('Proses hapus ditolak sistem. Piutang dokter telah disettle pada menu AP Payment Dokter !');
                        window.location.replace('?mod=piutang_dokter&cmd=list_piutang_dokter');
                </script>
            ");
    }
    
  }

  function sub_list_settlement_piutang_dokter($base)/*{{{*/
    {
        #if ($this->S['userdata']->pid==1) $base->db->debug = true;

        $tpl = $base->_get_tpl('list_settlement_piutang_dokter.html');

        if ($this->get_var('xls') == 'yes'){
            header('content-type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename=piutang_dokter.xls');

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

            $tpl->defineDynamicBlock(array('row','search'));
            $tpl->assign('search','Piutang Dokter');
        }else{
            $tpl->defineDynamicBlock(array('row'));
        }

        $doc_id = $this->get_var('doc_id');
        $tgl1 = $this->get_var('tgl1', date('01-m-Y'));
        $tgl2 = $this->get_var('tgl2', date('d-m-Y'));

        if($doc_id !='') $addSQL = " AND pid_dokter=$doc_id";
    
        $sql = "SELECT a.*, b.name_real AS nama_dokter, c.name_real AS user_input, d.gltid  
                FROM piutang_dokter_settle a, person b, person c, gl_trans d 
                WHERE DATE(a.tanggal) BETWEEN '$tgl1' AND '$tgl2' $addSQL AND a.pdsid=d.reff_id AND d.gttid=71 AND a.pid_dokter=b.pid AND c.pid=a.create_id
                ORDER BY a.tanggal DESC";

        if(!empty($this->P))
            $arr=$this->P;
        else if(!empty($this->Q)) 
            $arr=$this->Q;

        $p = new TeraNavbar($base,'row');
        $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
        if ($this->get_var('xls') == 'yes'){
            $rs = $base->dbquery($sql); //ngga ada paging
        }else{
            $rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
        }

        $l= "";
        $links = $p->getlinks("all","on");
        if(count($links) > 0){
            for ($y = 0; $y < count($links); $y++){
                $l .= $links[$y] ."&nbsp;&nbsp;"; 
            }

            $tpl->assign('PREVNEXT',$l);
        }else{
            $tpl->assign('PREVNEXT','');
        }

        if($rs->EOF) $tpl->assign('row','<tr><td colspan="6">&nbsp;</td></tr>');
        while(!$rs->EOF){
            $tpl->assignDynamic('row',array(
                'VTGL'      => date('d M Y',strtotime($rs->fields['tanggal'])),
                'VDOKTER'   => $rs->fields['nama_dokter'],
                'VNOMINAL'  => number_format($rs->fields['nominal_settle'],'0',',','.'),
                'VKET'      => $rs->fields['keterangan'],
                'VUSER'     => $rs->fields['user_input'],
                'VPDSID'     => $rs->fields['pdsid'],
                'VGLTID'    => $rs->fields['gltid'],
            ));

            $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }

        $sql_doc = "SELECT name_real, pid FROM person WHERE is_doctor='t' ORDER BY name_real";
        $rs_doc = $base->dbQuery($sql_doc);
        $cbdoc = $rs_doc->getMenu2('doc_id', $doc_id, true, false, 1, 'class="textbox" id="doc_id"');

        $tpl->assign(array(
            'TITLE'     => $base->getLang('List Settlement Piutang Dokter (CASH)'),
            'PERIODE'   => $base->getLang('Periode'),
            'VTGL1'     => $tgl1,
            'SAMPAI'    => $base->getLang('Sampai'),
            'VTGL2'     => $tgl2,
            'DOKTER'    => $base->getLang('nama_dokter'),
            'CBDOC'     => $cbdoc,
            'CARI'      => $base->getLang('Tampil'),
            'XLS'       => $base->getLang('XLS'),
            'ADDSETTLE' => $base->getLang('Tambah Settlement'),
            'TGL'       => $base->getLang('Tanggal Settlement'),
            'NOMINAL'   => $base->getLang('Nominal'),
            'KET'       => $base->getLang('Keterangan'),
            'USER'      => $base->getLang('User'),
        ));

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

    function sub_proses_settlement_piutang_dokter($base)
    {
        #if ($this->S['userdata']->pid==1) $base->db->debug = true;

        $tpl = $base->_get_tpl('proses_settlement_piutang_dokter.html');

        $tpl->defineDynamicBlock('row');
        $tgl1 = $this->get_var('tgl1', date('01-m-Y'));
        $tgl2 = $this->get_var('tgl2', date('d-m-Y'));
        $doc_id = $this->get_var('doc_id');
        $tampil = $this->get_var('tampil');

        $sql_doc = "SELECT name_real, pid FROM person WHERE is_doctor='t' ORDER BY name_real";
        $rs_doc = $base->dbQuery($sql_doc);
        $cbdoc = $rs_doc->getMenu2('doc_id', $doc_id, true, false, 1, 'class="textbox" id="doc_id"');

        if ($tampil) {
            $addSQL = "";
            if ($doc_id) $addSQL .= "AND a.pid_dokter=".$doc_id;

            $sql = "SELECT a.*, b.name_real AS nama_dokter
                    FROM piutang_dokter a, person b
                    WHERE b.pid=a.pid_dokter AND DATE(a.tanggal) BETWEEN DATE('$tgl1') AND DATE('$tgl2') AND a.nominal-a.nominal_settle >0
                        $addSQL";
            $rs = $base->dbQuery($sql);
            $rss = $base->dbQuery($sql);

            if ($rs->EOF) $tpl->assign('row', "<tr><td colspan='6' align='center'>Data Kosong</td></tr>");

            $no = 1;
            $id = 1;
            while (!$rs->EOF) {
                
                $nominal = $rs->fields['nominal'] - $rs->fields['nominal_settle'];

                $tpl->assignDynamic('row', array(
                    'VNO'       => $no++,
                    'VPDID'     => $rs->fields['pdid'],
                    'VTGL'      => date('d-m-Y', strtotime($rs->fields['tanggal'])),
                    'VDOKTER'   => $rs->fields['nama_dokter'],
                    'VNOMINAL'  => $this->format_money($base, $nominal),
                    'VSETTLE'   => $nominal,
                    'VID'       => $id++,
                    'VKET'      => $rs->fields['keterangan'],
                ));

                $tpl->parseConcatDynamic('row');
                $rs->MoveNext();
            }

            $jml_settle = @intval($rss->recordcount());
        }else{
            $tpl->assign('row', "<tr><td colspan='6' align='center'>Data Kosong</td></tr>");
            $jml_settle = 0;
        }

        $coaid = $this->get_var('coaid');
        $rs_kas = $base->dbQuery("SELECT coaname || ' - ' || coacode, coaid FROM gl_coa WHERE coacode ILIKE '111%'");
        $cb_kas = $rs_kas->getMenu2('coaid', $coaid, true, false, 0, 'class="textbox" id="coaid"');

        $tpl->assign(array(
            'TITLE'             => $base->getLang('Tambah Settlement Piutang Dokter (CASH)'),
            'FORMSEARCH'        => $base->getLang('Form Search'),
            'PERIODE'           => $base->getLang('Periode'),
            'VTGL1'             => $tgl1,
            'SAMPAI'            => $base->getLang('Sampai'),
            'VTGL2'             => $tgl2,
            'DOKTER'            => $base->getLang('Nama Dokter'),
            'CBDOK'             => $cbdoc,
            'CARI'              => $base->getLang('Cari'),
            'BACK'              => $base->getLang('Back'),
            'NO'                => $base->getLang('No'),
            'TGL'               => $base->getLang('Tanggal Piutang'),
            'DOKTER'            => $base->getLang('Dokter'),
            'NOMINAL'           => $base->getLang('Nominal'),
            'KET'               => $base->getLang('Keterangan'),
            'TOTALSETTLEMENT'   => $base->getLang('Total Settlement'),
            'JMLSTTLE'          => $jml_settle,
            'LIST'              => $base->getLang('List Settlement'),
            'DATAINPUT'         => $base->getLang('Data Input'),
            'DATE'              => $base->getLang('Tanggal Settlement'),
            'FORMAT'            => $base->getLang('Format: dd-mm-yyy'),
            'COA'               => $base->getLang('C O A'),
            'VCOAID'            => $cb_kas,
            'SAVE'              => $base->getLang('Simpan'),
        ));

        $this->tpl = $tpl;
    }

    function sub_settle_piutang_dokter($base)
    {
        $doc_id = $this->get_var('doc_id');
        $pdid = $this->get_var('pdid');
        $nominal = $this->get_var('nominal');
        $tot_settle = $this->get_var('tot_settle');
        $tgl = $this->get_var('tgl');
        $coaid = $this->get_var('coaid');
        $description = $this->get_var('description');
        $userid = $this->S['userdata']->pid;
        $coaid_piutang = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account='MYCOA_PIUTANG_DOKTER'");
        
        if($coaid_piutang ==''){
            die("<script>alert('COA Piutang dokter belum disetting !');
                  window.location.replace('?mod=piutang_dokter&cmd=proses_settlement_piutang_dokter');
                </script>");
        }

        #if($this->S['userdata']->pid==1) $base->db->debug = true;

        if(is_array($pdid)){
            $base->db->beginTrans();
            $ok = true;

            $sql = "INSERT INTO piutang_dokter_settle (tanggal, pid_dokter, nominal_settle, keterangan, create_id) 
                    VALUES('".$tgl."', $doc_id, ".$tot_settle.", '".$description."', $userid)";
            $ok = $base->dbQuery($sql);

            $nama_dokter = $base->dbGetOne("SELECT name_real FROM person WHERE pid=".$doc_id); 
            if($ok){
                $sql = "INSERT INTO gl_trans (gttid, trans_date, reff_id, other_id, description, create_id, create_time, modify_id, modify_time)
                        VALUES (71, '".$tgl."', currval('piutang_dokter_settle_pdsid_seq'), $doc_id, 'SETTLEMENT DOKTER/PENGAMBILAN CASH : $nama_dokter, ".$description."', $userid, 'now()', 
                            $userid, 'now()') ";
                $ok = $base->dbQuery($sql);
            }

            if($ok){
                $sql = "INSERT INTO gl_transdetail (gltid, gttid, trans_date, debet, credit, coaid, reff_id, other_id, detailnote, create_id, modify_id, create_time, modify_time)
                        VALUES (currval('gl_trans_gltid_seq'), 71, '".$tgl."', ".$tot_settle.", 0, $coaid, currval('piutang_dokter_settle_pdsid_seq'), $doc_id,
                            'SETTLEMENT DOKTER/PENGAMBILAN CASH : $nama_dokter, ".$description."', $userid, $userid, 'now()', 'now()')";
                $ok = $base->dbQuery($sql);
            }

            foreach ($pdid as $id => $val) {
                
                if(!$ok) break;

                if($ok)
                  $ok  = $base->dbQuery("INSERT INTO piutang_dokter_settle_d (pdsid, pdid, nominal) VALUES(currval('piutang_dokter_settle_pdsid_seq'),".$pdid[$id].",".$nominal[$id].")");

                if($ok){
                    $sql = "INSERT INTO gl_transdetail (gltid, gttid, trans_date, debet, credit, coaid, reff_id, other_id, detailnote, create_id, modify_id, create_time, modify_time)
                            VALUES (currval('gl_trans_gltid_seq'), 71, '".$tgl."', 0, ".$nominal[$id].", $coaid_piutang, currval('piutang_dokter_settle_pdsid_seq'), $doc_id,
                                'SETTLEMENT DOKTER/PENGAMBILAN CASH : $nama_dokter, ".$description."', $userid, $userid, 'now()', 'now()')";
                    $ok = $base->dbQuery($sql);
                }

                if($ok) $ok = $base->dbQuery("UPDATE piutang_dokter SET nominal_settle=COALESCE(nominal_settle,0)+".$nominal[$id]." WHERE pdid=".$pdid[$id]);
            }

            if($ok){
                $sql = "UPDATE gl_trans SET is_posted='t' WHERE gltid=currval('gl_trans_gltid_seq')";
                $ok = $base->dbQuery($sql);
            }

            if($base->db->debug){
                $base->db->rollbackTrans();
                die("DEBUG CX");
            }

            if($ok){
                $base->db->commitTrans();
                die("<script>alert('Data berhasil disimpan !');window.location.replace('?mod=piutang_dokter&cmd=list_settlement_piutang_dokter');</script>");
            }else{
                $base->db->rollbackTrans();
                die("<script>alert('Data GAGAL disimpan !');window.location.replace('?mod=piutang_dokter&cmd=proses_settlement_piutang_dokter');</script>");
            }
        }else{
            die("<script>alert('List Kosong !');window.location.replace('?mod=piutang_dokter&cmd=proses_settlement_piutang_dokter');</script>");
        }
    }

    function sub_delete_settlement_piutang_dokter($base)
    {
        #if ($this->S['userdata']->pid==1) $base->db->debug = true;

        $pdsid = $this->get_var('pdsid');
        $gltid = $this->get_var('gltid');
        $userid = $this->S['userdata']->pid;

        $base->db->beginTrans();

        $rs_detail = $base->dbQuery("SELECT * FROM piutang_dokter_settle_d WHERE pdsid=".$pdsid);

        $ok = true;
        while (!$rs_detail->EOF) {

          if(!$ok) break;

          if($ok) $ok = $base->dbquery("UPDATE piutang_dokter SET nominal_settle=nominal_settle - ".($rs_detail->fields['nominal']*1)." WHERE pdid=".$rs_detail->fields['pdid']);  

          $rs_detail->movenext();
        }

        if($ok) 
          $ok = $base->dbQuery("DELETE FROM piutang_dokter_settle WHERE pdsid=".$pdsid);

        if($ok)
            $ok = $base->dbquery("SELECT reverse_journal_by_gltid($gltid)");

        if ($base->db->debug == true) {
            $base->db->rollbackTrans();
            die("DEBUG CX");
        }

        if($ok){
            $base->db->commitTrans();
            die("<script>alert('Data berhasil dihapus !');window.location.replace('?mod=piutang_dokter&cmd=list_settlement_piutang_dokter');</script>");
        }else{
            $base->db->rollbackTrans();
            die("<script>alert('Data GAGAL dihapus !');window.location.replace('?mod=piutang_dokter&cmd=list_settlement_piutang_dokter');</script>");
        }
    }
}


?>
