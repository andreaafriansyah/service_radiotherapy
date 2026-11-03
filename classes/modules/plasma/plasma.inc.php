<?php
/**
 * @author Renaldi H (reynaldi.hadisaputra@terakorp.com)
 * @2022
 * Plasma konsep socket
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class plasma extends Modules
{
    var $tpl = "";
    var $modname = "plasma_socket";
    var $page_msg = "";

    function plasma(&$base,$submenu="")/*{{{*/
    {
        if (!defined("BASE_LOADED")) die("plasma: base class not loaded");

        //run parent's constructor
        $this->Modules();

        if (method_exists($this,"sub_$submenu"))
        {
          $func = "sub_$submenu";
          $this->$func($base);
        }
        else htmldie("plasma: no submenu '$submenu' function");
        return $this;
    }/*}}}*/

    function sub_view_flow($base)/*{{{*/
    {
        $tpl = $base->_get_tpl('module_flow.html');
        $tpl->assign('IMG','Plasma');
        $this->info_rs($base,$tpl);
        $this->tpl =& $tpl;
    }/*}}}*/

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

    function sub_plasma_menu($base)/*{{{*/
    {
        $tpl = $base->_get_tpl("top_menu.html");
        $tpl->defineDynamicBlock('lst');

        $menus = array(
            $base->getLang('Antrian Poliklinik') => array('plasma.png', array(
                $base->getLang('Lokasi & Setup Jadwal') => '?mod=plasma_socket&cmd=lokasi_setup&' . MYSID,
                $base->getLang('Video') => '?mod=plasma_socket&cmd=video&'.MYSID,
                $base->getLang('Banner') => '?mod=plasma_socket&cmd=banner&'.MYSID,
                $base->getLang('Suara Panggil') => '?mod=plasma_socket&cmd=suara&'.MYSID,
            )),
            $base->getLang('Antrian Pendaftaran') => array('plasma.png', array(
                $base->getLang('Kios') => '?mod=plasma_socket&cmd=kios_antrian&from=pendaftaran&' . MYSID,
                $base->getLang('Plasma') => '?mod=antrian_plasma_socket&cmd=setting_plasma&from=pendaftaran&'.MYSID
	    )),
	    /*
            $base->getLang('Antrian Kasir') => array('plasma.png', array(
                $base->getLang('Kios') => '?mod=plasma_socket&cmd=kios_antrian&from=kasir&' . MYSID,
                $base->getLang('Plasma') => '?mod=antrian_plasma_socket&cmd=setting_plasma&from=kasir&'.MYSID
            )),
            $base->getLang('Antrian Farmasi') => array('plasma.png', array(
                $base->getLang('Kios') => '?mod=plasma_socket&cmd=kios_antrian&from=farmasi&' . MYSID,
                $base->getLang('Plasma') => '?mod=antrian_plasma_socket&cmd=setting_plasma&from=farmasi&'.MYSID
	    )),*/
            $base->getLang('Single Antrian') => array('plasma.png', array(
                $base->getLang('Setup') => '?mod=plasma_socket&cmd=plasma_single_antrian_setup&' . MYSID,
                $base->getLang('Plasma') => '?mod=plasma_socket&cmd=plasma_single_antrian&'.MYSID
            )),
        );
        $this->set_topmenu($menus,$tpl);
        $this->tpl =& $tpl;
    }/*}}}*/

    function sub_kios_antrian($base)
    {
        $tpl = $base->_get_tpl('antrian_kios_socket.html');

        $tpl1 =& $tpl->defineDynamicBlock('kios');
        $tpl2 =& $tpl1->defineDynamicBlock('tombol');
        $tpl3 =& $tpl2->defineDynamicBlock('loket');

        $from  = $this->get_var('from');
        $sname = strtolower($this->get_var('s-name'));

        $addCond = '';

        if ( $from == 'pendaftaran' ) $addCond .= " AND a.is_kasir IS NOT TRUE AND a.is_farmasi IS NOT TRUE ";
        else if ( $from == 'kasir' ) $addCond .= " AND a.is_kasir IS TRUE";
        else if ( $from == 'farmasi' ) $addCond .= " AND a.is_farmasi IS TRUE ";

        if ( $sname ) $addCond .= " AND LOWER(a.akname) LIKE '%".$sname."%' ";

        $sql = "SELECT a.akid as idkios, a.akname as namakios, b.atid as idtombol, b.atname as namatombol, b.kode as kodetombol
                    , string_agg(c.acname||'__'||c.aktid||'__'||c.suara, ',' ORDER BY c.acname) as lokets
                FROM ant_kios a
                    LEFT JOIN ant_tombol b ON b.akid = a.akid
                    LEFT JOIN ant_kiostombol c ON c.atid = b.atid
                WHERE 1 = 1 $addCond
                GROUP BY a.akid, a.akname, b.atid, b.atname, b.kode
                ORDER BY a.akname, b.kode";

        $rs = $base->dbQuery($sql);

        if ( $rs->EOF ) $tpl->assign('kios', '<tr><td colspan="4">Belum ada data</td></tr>');

        $f = array();

        $lastkios    = '';
        $lastid      = '';
        $lastloket   = '';
        $lastidloket = '';
        $tombols     = array();
        $lokets      = array();
        
        $c = 0;
        $i = 0;

        while ( !$rs->EOF ) 
        {
            $arrLokets = explode(',', $rs->fields['lokets']);

            $lokets = array();

            foreach( $arrLokets as $v )
            {
                $spLoket = explode('__', $v);
                $lokets[] = array(
                    'idloket' => $spLoket[1],
                    'namaloket' => $spLoket[0],
                    'suaraloket' => $spLoket[2]
                );
            }

            if ( $rs->fields['idtombol'] )
            {
                $tombols[] = array(
                    'idtombol'   => $rs->fields['idtombol'],
                    'namatombol' => $rs->fields['namatombol'],
                    'kodetombol' => $rs->fields['kodetombol'],
                    'lokets'     => $lokets,
                );
            }
            else
            {
                $tombols[] = array(
                    'idtombol'   => 'non-tombol',
                    'namatombol' => 'non-tombol',
                    'kodetombol' => 'non-tombol',
                    'lokets'     => $lokets,
                );
            }

            $lastkios = $rs->fields['namakios'];
            $lastid = $rs->fields['idkios'];

            $i++;
            $rs->moveNext();

            if ( $lastkios != $rs->fields['namakios'] )
            {
                $f[$c]['namakios'] = $lastkios;
                $f[$c]['idkios'] = $lastid;

                if ( $i > 0 )
                {
                    $f[$c]['tombols'] = $tombols;
                    $tombols          = array();
                }

                $c++;
            }
        }

        foreach ($f as $k => $kios)
        {
            $tpl->assignDynamic('kios', array(
                'idkios' => $kios['idkios'],
                'namakios' => $kios['namakios']
            ));

            foreach ($kios['tombols'] as $ke => $tombol)
            {
                $tpl1->assignDynamic('tombol', array(
                    'idtombol'   => $tombol['idtombol'],
                    'namatombol' => $tombol['namatombol'],
                    'kodetombol' => $tombol['kodetombol'],
                ));

                foreach ($tombol['lokets'] as $key => $loket)
                {
                    $tpl2->assignDynamic('loket', array(
                        'idloket'     => $loket['idloket'] ? $loket['idloket'] : 'non-loket',
                        'namaloket'   => $loket['namaloket'] ? $loket['namaloket'] : 'non-loket',
                        'suaraloket'  => $loket['suaraloket'] ? $loket['suaraloket'] : 'non-loket',
                    ));

                    $tpl2->parseConcatDynamic('loket');
                }

                $tpl1->parseConcatDynamic('tombol');
                $tpl3->emptyparsedpage();
            }

            $tpl->parseConcatDynamic('kios');
            $tpl2->emptyparsedpage();
        }
        
        $tpl->assign(array(
            'FROM' => $from,
            'SNAME' => $sname,
        ));

        $this->tpl = $tpl;
    }

    function sub_lokasi_setup($base)
    {
        $tpl = $base->_get_tpl("lokasi_setup.html");
        $lokasi = $this->get_var('lokasi');
        $did = $this->get_var('did');
        $keterangan = $this->get_var('keterangan');

        $addsql = "";

        if($lokasi) $addsql .= "AND a.plid = ".$lokasi;
        if($did) $addsql .= "AND b.did = ".$did;
        if($keterangan) $addsql .= "AND lower(a.keterangan) like lower ('%".$keterangan."%')";

        $tpl->defineDynamicBlock('row');
        $rs = $base->dbQuery("SELECT a.*,string_agg(c.name_short,',' order by c.name_short) as dept 
                                FROM plasma_lokasi_socket a
                                left join plasma_dept b on b.plid = a.plid 
                                left join department c on c.did = b.did 
                                WHERE 1=1 $addsql
                                group by a.plid
                            ");
        if ($rs->EOF) {
            $tpl->assign('row', '');
        }
        $no = 1;
        while (!$rs->EOF) {
            $tpl->assignDynamic('row', array(
                'vno'=>$no++,
                'vplid' => $rs->fields['plid'],
                'vname' => $rs->fields['plname'],
                'vket' => $rs->fields['keterangan'],
                'vdept' => $rs->fields['dept'],
                'vis_use_video' => $rs->fields['is_use_video'] == 't' ? 'Ya' : 'Tidak',
            ));
            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
        }


        $rs_did = $base->dbQuery("SELECT name_short,did FROM department WHERE is_del is FALSE AND is_inactive is FALSE ORDER BY name_short");
        $rs_lokasi = $base->dbQuery("SELECT plname,plid FROM plasma_lokasi_socket ORDER BY plname");

        $tpl->assign(array(
            'SID'   =>MYSID,
            'CBDEPT' => $rs_did->getMenu2('did', $did,true,false,0,'class="textbox"'),
            'CBLOKASI' => $rs_lokasi->getMenu2('lokasi', $lokasi,true,false,0,'class="textbox"'),
            'keterangan'    =>$keterangan,
        ));

        $this->tpl =& $tpl;
    }

    function sub_add_lokasi_setup($base)
    {
        $tpl = $base->_get_tpl("add_lokasi_setup.html");
        $plid = $this->get_var('plid',0);
        $rs = $base->dbQuery("SELECT a.*,string_agg(c.name_short,';' order by c.name_short) as dept,string_agg(c.did::text,';' order by c.name_short) as did  
                                FROM plasma_lokasi_socket a
                                left join plasma_dept b on b.plid = a.plid 
                                left join department c on c.did = b.did 
                                WHERE a.plid = ".$plid."
                                group by a.plid");

        $rs_did = $base->dbQuery("SELECT name_short,did FROM department WHERE is_del is FALSE AND is_inactive is FALSE ORDER BY name_short");

        $tpl->assign(array(
            'SID'   =>MYSID,
            'plid'   =>$plid,
            'CBDEPT' => $rs_did->getMenu2('did[]', $did,true,false,0,'class="textbox"'),
            'keterangan'    =>$rs->fields['keterangan'],
            'lokasi'    =>$rs->fields['plname'],
            'did'    =>$rs->fields['did'].";",
            'did_name'    =>$rs->fields['dept'].";",
            'vis_use_video_checked' => $rs->fields['is_use_video'] == 't' ? 'checked' : '',
        ));

        $this->tpl =& $tpl;
    }

    function sub_add_dept($base)
    {
        $tpl = $base->_get_tpl("add_dept.html");
        $tpl->defineDynamicBlock('row');
        $plid = $this->get_var('plid',0);
        $did = $base->dbGetOne("SELECT string_agg(c.did::text,';' order by c.name_short) as did 
                                FROM plasma_lokasi_socket a
                                left join plasma_dept b on b.plid = a.plid 
                                left join department c on c.did = b.did 
                                WHERE a.plid = ".$plid."
                                group by a.plid");
        $did = explode(';',$did);
        $rs = $base->dbQuery("SELECT name_short,did FROM department WHERE is_del is FALSE AND is_inactive is FALSE ORDER BY name_short");
        if ($rs->EOF) {
            $tpl->assign('row', '');
        }
        while (!$rs->EOF) {
            $tpl->assignDynamic('row', array(
                'vdid' => $rs->fields['did'],
                'vname' => $rs->fields['name_short'],
                'vchecked' => in_array($rs->fields['did'],$did) ? 'checked' : '',
            ));
            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
        }

        $tpl->assign(array(
            'SID'   =>MYSID,
        ));

        $this->tpl =& $tpl;   
    }

    function sub_add_lokasi_save($base)
    {
	//if ($this->S['userdata']->pid == 1) $base->db->debug = true;
        $lokasi = $this->get_var('lokasi', '', 'txt');
        $did = $this->get_var('did', '', 'txt');
        $keterangan = $this->get_var('keterangan', '', 'txt');
        $plid = $this->get_var('plid', '', 'int');
        $del = $this->get_var('del', '', 'txt');
        $is_use_video = $this->get_var('is_use_video', 'f', 'txt');
				$base->db->beginTrans();

        if($del == ''){
            if($plid=='0'){
                $plid = $base->dbGetOne("SELECT nextval('plasma_lokasi_socket_plid_seq')");                   
                $rs = $base->dbQuery("SELECT * FROM plasma_lokasi_socket WHERE 1=2");
                $data['plid'] = $plid;
                $data['plname'] = $lokasi;
                $data['keterangan'] = $keterangan;
                $data['is_use_video'] = $is_use_video;
                $insert = $base->db->getInsertSQL($rs,$data);
                $ok = $base->dbQuery($insert);
            }else{
                $rs = $base->dbQuery("SELECT * FROM plasma_lokasi_socket WHERE plid=".$plid);
								$dsid_exceed_max = $base->db->Execute("SELECT TRUE FROM list_dokter_loket a, doctor_schedule b
									WHERE a.dsid = b.dsid AND a.plid = ? GROUP BY b.weekday HAVING count(b.dsid) > 4 LIMIT 1", array($plid));
								$dsid_exceed_max = $dsid_exceed_max->fields[0];
								if ($is_use_video == 't' && $dsid_exceed_max == 't') {
									die("<script>alert('Tidak dapat mengupdate penggunaan video karena setup jadwal melebihi ketentuan 4 jadwal per hari!.');window.close();window.opener.location.reload();</script>");
								}
                $data['plid'] = $plid;
                $data['plname'] = $lokasi;
                $data['keterangan'] = $keterangan;
                $data['is_use_video'] = $is_use_video;
                $update = $base->db->getUpdateSQL($rs,$data);
                if($update){
                    $ok = $base->dbQuery($update);
                }else{
                    $ok = true;
                }
            }


            if($ok){
                $del = $base->dbQuery("DELETE FROM plasma_dept WHERE plid = ".$plid);
                $data_did = explode(';', $did);
                foreach ($data_did as $d) {
                    if($d > 0 && $d != ''){
                        $rs2 = $base->dbQuery("SELECT * FROM plasma_dept WHERE 1=2");
                        $data2['plid'] = $plid;
                        $data2['did'] = $d;
                        $insert2 = $base->db->getInsertSQL($rs2,$data2);
                        $ok2 = $base->dbQuery($insert2);
                    }
                }
            }

            if($base->db->debug || !$ok || !$ok2)
            {
                $base->db->rollBackTrans();
								if ($base->db->debug) die('DEBUG');
                die("<script>alert('Data Gagal Tersimpan.');window.close();window.opener.location.reload();</script>");
            }

            $base->db->commitTrans();

            if($ok && $ok2){
              die("<script>alert('Data Behasil Tersimpan.');window.close();window.opener.location.reload();</script>");
            }
        }else{
            $ok = $base->dbQuery("DELETE FROM plasma_lokasi_socket WHERE plid = ".$plid);
            $ok2 = $base->dbQuery("DELETE FROM plasma_dept WHERE plid = ".$plid);
            $ok3 = $base->dbQuery("DELETE FROM list_dokter_loket WHERE plid = ".$plid);
	    $base->db->commitTrans();

	    if($ok && $ok2 && $ok3){
              die("<script>alert('Data Behasil Dihapus.');window.close();window.opener.location.reload();</script>");
	    }else{
		die("<script>alert('Data Gagal Dihapus.');window.close();window.opener.location.reload();</script>");
	    }

        }
    }

    function sub_add_jadwal_dokter($base)
    {
        $tpl = $base->_get_tpl("add_jadwal_dokter.html");
        $tpl->defineDynamicBlock('row');
        $plid = $this->get_var('plid', '', 'int');

        $tpl->assign('plid' ,$plid);

				$sql = "SELECT a.is_use_video FROM plasma_lokasi_socket a WHERE a.plid = ?";
				$rs = $base->db->Execute($sql, array($plid));
				$tpl->assign(array(
					'dsid_max_count' => $rs->fields['is_use_video'] == 't' ? '4' : '8',
				));

        $dsid = $base->dbGetOne("SELECT string_agg(dsid::text,';' order by dsid) FROM list_dokter_loket WHERE plid = ".$plid);
        $dsid = explode(';',$dsid);

        $sql = "SELECT a.* FROM department a 
                    WHERE a.did IN( SELECT b.did FROM plasma_dept b WHERE b.plid = $plid)
                ORDER BY a.name_formal";
        $rs = $base->dbQuery($sql);
        if($rs->EOF)
        {
          $tpl->assign('row' ,'');
        }
    
        while (!$rs->EOF)
        {
            

            $sqd = "SELECT DISTINCT b.name_real, a.did, a.pid 
                    FROM doctor_schedule a, person b 
                    WHERE a.pid=b.pid $add_pid AND a.did={$rs->fields['did']}";
            $rd = $base->dbQuery($sqd);
            $n = 0;
            while(!$rd->EOF)
            {
                $n++;
            
                $sqj = "SELECT a.weekday,a.dsid, a.daily_room,
                                to_char(a.start_hour,'00')||':'|| to_char(a.start_minute,'00') ||' - '||to_char(a.end_hour,'00') ||':'|| to_char(a.end_minute,'00') AS poe
                        FROM doctor_schedule a
                        WHERE a.pid=".$rd->fields['pid']." AND a.did=".$rs->fields['did']."
                        ORDER BY weekday";
                $rj = $base->dbQuery($sqj);
                $onClick = array("","-","-","-","-","-","-","-");
                $onClick = array();
                if($rj->EOF)
                {
                   $onClick[$rj->fields['weekday']] = '<a href="?mod=pop_schedule_doctor&dsid='.$rj->fields['dsid'].'" onClick="NewWindow(\'this.href\',\'pop_schedule\',600,600,\'yes\');return false;">NaN</a>';
                }
                while(!$rj->EOF)
                { 
                    $rj->fields['poe'] = str_replace(': ',':',$rj->fields['poe']);
                    if(in_array($rj->fields['dsid'],$dsid)){
                        $checked = 'checked';
                    }else{
                        $checked = '';
                    }
                    if($curr_wd!=$rj->fields['weekday']){
                        $curr_wd = $rj->fields['weekday'];
                        $onClick[$rj->fields['weekday']] = '<input type="checkbox" class="dsid_'.$rj->fields['weekday'].'" name="dsid[]" value="'.$rj->fields['dsid'].'" '.$checked.'><b>'.$rj->fields['poe'];
                    }else{
                        $onClick[$rj->fields['weekday']] .= '<br><input type="checkbox" class="dsid_'.$rj->fields['weekday'].'" name="dsid[]" value="'.$rj->fields['dsid'].'" '.$checked.'><b>'.$rj->fields['poe'];
                    }

                    $sqc = "SELECT a.dsid FROM doctor_schedule a WHERE a.pid=".$rd->fields['pid']." AND a.did=".$rs->fields['did'];
                    $rc = $base->dbQuery($sqc);
                    if($rc->EOF) {
                        $onClick[$rj->fields['weekday']] = '<a href="?mod=pop_schedule_doctor&dsid='.$rj->fields['dsid'].'" onClick="NewWindow(\'this.href\',\'pop_schedule\',600,600,\'yes\');return false;">NaN</a>';
                    }
                    $rj->movenext();
                }
            
                $tpl->assignDynamic('row',array(
                    'NAMA'        => $rd->fields['name_real'],
                    'DEPT'        => $rs->fields['name_formal'],
                    'MINGGU'      => $onClick[0],
                    'SENIN'       => $onClick[1],
                    'SELASA'      => $onClick[2],
                    'RABU'        => $onClick[3],
                    'KAMIS'       => $onClick[4],
                    'JUMAT'       => $onClick[5],
                    'SABTU'       => $onClick[6],
                ));
            
                $tpl->parseConcatDynamic('row');
                $rd->moveNext();
          }
          
          $rs->moveNext();
        }

        $this->tpl =& $tpl;   
    }

    function sub_add_jadwal_dokter_save($base)
    {
        $plid = $this->get_var('plid');
        $dsid = $this->get_var('dsid');
        
        $del = $base->dbQuery("DELETE FROM list_dokter_loket WHERE plid = ".$plid);
        foreach ($dsid as $d) {
            if($d > 0 && $d != ''){
                //cek jadwal dokter di lokasi lain
                $cek_jadwal = $base->dbGetOne("SELECT plid FROM list_dokter_loket where dsid = ".$d);
                if($cek_jadwal != ''){
                    $det_jadwal = $base->dbQuery("SELECT to_char(a.start_hour,'00')||':'|| to_char(a.start_minute,'00') ||' - '||to_char(a.end_hour,'00') ||':'|| to_char(a.end_minute,'00') AS jadwal,c.name_real as dokter,
                                                    (CASE WHEN a.weekday = 0 THEN 'Minggu'
                                                            WHEN a.weekday = 1 THEN 'Senin'
                                                            WHEN a.weekday = 2 THEN 'Selasa'
                                                            WHEN a.weekday = 3 THEN 'Rabu'
                                                            WHEN a.weekday = 4 THEN 'Kamis'
                                                            WHEN a.weekday = 5 THEN 'Jumat'
                                                            WHEN a.weekday = 6 THEN 'Sabtu'
                                                            ELSE '' END
                                                            ) as hari
                                                    FROM doctor_schedule a
                                                    LEFT JOIN department b on b.did = a.did
                                                    LEFT JOIN person c ON c.pid = a.pid
                                                    WHERE a.dsid = ".$d);
                    $base->db->rollBackTrans();
                    die("<script>alert('Jadwal Dokter ".$det_jadwal->fields['dokter']." pada hari ".$det_jadwal->fields['hari']." jam ".$det_jadwal->fields['jadwal']." sudah diset dilokasi lain.');window.close();window.opener.location.reload();</script>");
                }
                //cek jadwal dokter di lokasi lain
                $rs2 = $base->dbQuery("SELECT * FROM list_dokter_loket WHERE 1=2");
                $data2['plid'] = $plid;
                $data2['dsid'] = $d;
                $insert2 = $base->db->getInsertSQL($rs2,$data2);
                $ok2 = $base->dbQuery($insert2);
            }
        }
        if($base->db->debug || !$ok2)
        {
            $base->db->rollBackTrans();
            die("die");
        }

        $base->db->commitTrans();

        if($ok2){
          die("<script>alert('Data Behasil Tersimpan.');window.close();window.opener.location.reload();</script>");
        }
    }

    function sub_video($base)
    {
        $tpl = $base->_get_tpl("list_video_plasma.html");
        $lokasi = $this->get_var('lokasi');

        if($lokasi) $addsql = " AND a.plid = ".$lokasi;

        $tpl->defineDynamicBlock('row');
        $rs = $base->dbQuery("SELECT a.*
                                FROM plasma_lokasi_socket a
                                WHERE a.video is not null
                                $addsql
                                ORDER by a.plname
                            ");
        if ($rs->EOF) {
            $tpl->assign('row', '');
        }
        $no = 1;
        while (!$rs->EOF) {
            $tpl->assignDynamic('row', array(
                'vno'=>$no++,
                'vplid' => $rs->fields['plid'],
                'vname' => $rs->fields['plname'],
                'video' => $rs->fields['video'],
            ));
            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
        }


        $rs_did = $base->dbQuery("SELECT name_short,did FROM department WHERE is_del is FALSE AND is_inactive is FALSE ORDER BY name_short");
        $rs_lokasi = $base->dbQuery("SELECT plname,plid FROM plasma_lokasi_socket ORDER BY plname");

        $tpl->assign(array(
            'SID'   =>MYSID,
            'CBDEPT' => $rs_did->getMenu2('did', $did,true,false,0,'class="textbox"'),
            'CBLOKASI' => $rs_lokasi->getMenu2('lokasi', $lokasi,true,false,0,'class="textbox"'),
            'keterangan'    =>$keterangan,
        ));

        $this->tpl =& $tpl;
    }

    function sub_add_video($base)
    {
        $tpl = $base->_get_tpl("add_video_plasma.html");
        $plid = $this->get_var('plid',0);
        $rs = $base->dbQuery("SELECT a.*
                                FROM plasma_lokasi_socket a
                                WHERE a.plid = ".$plid);

        $rs_lokasi = $base->dbQuery("SELECT plname,plid FROM plasma_lokasi_socket ORDER BY plname");

        $tpl->assign(array(
            'SID'   =>MYSID,
            'plid'   =>$plid,
            'CBLOKASI' => $rs_lokasi->getMenu2('plid', $plid,true,false,0,'class="textbox"'),
        ));

        $this->tpl =& $tpl;
    }

    function sub_add_video_save($base)
    {
        // if($this->S['userdata']->pid==1)$base->db->debug=true;
        $dir = "images/upload_videos/";
        $files_name = $this->get_uploaded_files('video',array("mp4"),false,true);
        $plid = $this->get_var('plid');
        $del = $this->get_var('del','');
        // print_r($files_name);
        // echo $this->myprint_r($_FILES);
        // print_r($this->P);
        
        if($del == ''){
            $cek_name = $base->dbgetone("SELECT video FROM plasma_lokasi_socket WHERE video = '".$files_name[0]['name']."'");
            if($cek_name){
                die("<script>alert('Nama File Sudah Ada.');window.close();window.opener.location.reload();</script>");
            }
            //Start Upload
            $files = $this->get_uploaded_files('video',array("mp4"),false);
            // print_r($files);
            if (count($files) > 0)
            {
                $handle=opendir($dir);
                while (false !== ($file = readdir($handle)))
                {
                    $is_file = is_file($dir.$file);
                    if(!$is_file)
                    {
                        continue;
                    }
                }
                closedir($handle);
          
                if (stristr(substr($files[0]['name'],-3,3),'dcm') !== FALSE) //dicom
                {
                    $namafile = $files_name[0]['name'];
                    $fp = fopen($dir.$namafile,'w');
                    fwrite($fp,$files[0]['content']);
                    fclose($fp);
                }
                else
                {
                    $namafile = $files_name[0]['name'];
                    $fp = fopen($dir.$namafile,'w');
                    fwrite($fp,$files[0]['content']);
                    fclose($fp);
                }
                $rs = $base->dbQuery("SELECT * FROM plasma_lokasi_socket WHERE plid=".$plid);
                $data['video'] = $files_name[0]['name'];
                $insert = $base->db->getUpdateSQL($rs,$data);
                $ok = $base->dbQuery($insert);
            }
            die("<script>alert('Data Behasil Tersimpan.');window.close();window.opener.location.reload();</script>");
        }else{
            $data = $base->dbGetOne("SELECT video FROM plasma_lokasi_socket WHERE plid = ".$plid);
            $is_del = @unlink('images/upload_videos/'.$data);
            if($is_del){
                $ok = $base->dbQuery("UPDATE  plasma_lokasi_socket SET video = null WHERE plid = ".$plid);
                die("<script>alert('Data Behasil Dihapus.');window.close();window.opener.location.reload();</script>");  
            }else{
                die('<script>alert("Video can not be deleted"); window.close();</script>');
            }
        }
    }

    function get_uploaded_files($varname,$arrtypes,$base64=false, $return_filename_only=false)/*{{{*/
    {
        
        $img = array();

        $inipath = php_ini_loaded_file();

        // if ($inipath) {
        //     // echo 'Loaded php.ini: ' . $inipath;
        // } else {
        //    // echo 'A php.ini file is not loaded';
        // }

        if ($_FILES[$varname]['tmp_name'] == '') return $img;
        // print_r($_FILES[$varname]['tmp_name']);
        $imgtypes = '';
        for ($i=0; $i < count($arrtypes); $i++)
        {
          if ($i > 0) $imgtypes .= "|";
          
          $imgtypes .= "\.{$arrtypes[$i]}\$";
        }
        
        if (is_array($_FILES[$varname]['tmp_name']))
        {
          for ($i=0; $i < count($_FILES[$varname]['tmp_name']);$i++)
          {
            if (!eregi($imgtypes,$_FILES[$varname]['name'][$i]))
            {
              htmldie("Please use file type: $imgtypes");
            }

            $img[$i]['tmp_name'] = $_FILES[$varname]['tmp_name'][$i];
            $img[$i]['name'] = $_FILES[$varname]['name'][$i];

            if ($return_filename_only===false)
            {
              $filecontent = Base::ReadFile($_FILES[$varname]['tmp_name'][$i]);
              if ($base64)
                $img[$i]['content'] = @base64_encode($filecontent);
              else
                $img[$i]['content'] = $filecontent;
            }
          }
        }
        else //not an array
        {
            if (!eregi($imgtypes,$_FILES[$varname]['name']))
            {
              htmldie("Please use file type: $imgtypes");
            }

            $img[0]['name'] = $_FILES[$varname]['name'];
            $img[0]['tmp_name'] = $_FILES[$varname]['tmp_name'];


            if ($return_filename_only===false)
            {
              $filecontent = Base::ReadFile($_FILES[$varname]['tmp_name']);
            
              if ($base64)
                $img[0]['content'] = @base64_encode($filecontent);
              else
                $img[0]['content'] = $filecontent;
            }
        }
      
        return $img;
    }/*}}}*/

    function ReadFile($filename)/*{{{*/
    {
        if (!$this->_is_uploaded_file($filename)) htmldie("ReadFile: upload error, not an uploaded file ?");
        $fp = @fopen($filename,"rb") or htmldie("ReadFile: file $filename tidak bisa dibuka");
        $str = fread($fp,filesize($filename));
        @fclose($fp);
        return $str;
    }/*}}}*/

    function _is_uploaded_file($filename) /*{{{*/
    {
        if (!$tmp_file = get_cfg_var('upload_tmp_dir')) 
        {
          $tmp_file = dirname(tempnam('', ''));
        }
        $tmp_file .= '/' . basename($filename);
        /* User might have trailing slash in php.ini... */
        return (ereg_replace('/+', '/', $tmp_file) == $filename);
    }/*}}}*/

    function sub_banner($base)
    {
        $tpl = $base->_get_tpl("list_banner_plasma.html");
        $lokasi = $this->get_var('lokasi');
        
        if($lokasi) $addsql = " AND a.plid = ".$lokasi;

        $tpl->defineDynamicBlock('row');
        $rs = $base->dbQuery("SELECT a.*,b.*
                                FROM plasma_lokasi_socket a
                                INNER JOIN plasma_banner b ON b.plid = a.plid
                                WHERE 1=1 
                                $addsql
                                ORDER by a.plname
                            ");
        if ($rs->EOF) {
            $tpl->assign('row', '');
        }
        $no = 1;
        while (!$rs->EOF) {
            $tpl->assignDynamic('row', array(
                'vno'=>$no++,
                'vplid' => $rs->fields['plid'],
                'vpbid' => $rs->fields['pbid'],
                'vname' => $rs->fields['plname'],
                'banner' => $rs->fields['banner'],
                'banner_name' => $rs->fields['banner_name'],
            ));
            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
        }

        $rs_lokasi = $base->dbQuery("SELECT plname,plid FROM plasma_lokasi_socket ORDER BY plname");

        $tpl->assign(array(
            'SID'   =>MYSID,
            'CBLOKASI' => $rs_lokasi->getMenu2('lokasi', $lokasi,true,false,0,'class="textbox"'),
            'keterangan'    =>$keterangan,
        ));

        $this->tpl =& $tpl;
    }

    function sub_add_banner($base)
    {
        $tpl = $base->_get_tpl("add_banner_plasma.html");
        $plid = $this->get_var('plid',0);
        $pbid = $this->get_var('pbid',0);
        $rs = $base->dbQuery("SELECT * FROM plasma_banner WHERE pbid = ".$pbid);
        $rs_lokasi = $base->dbQuery("SELECT plname,plid FROM plasma_lokasi_socket ORDER BY plname");
        $plid = $rs->fields['plid'] == '' ? $plid : $rs->fields['plid'];

        $tpl->assign(array(
            'SID'   =>MYSID,
            'plid'   =>$plid,
            'pbid'   =>$pbid,
            'CBLOKASI' => $rs_lokasi->getMenu2('plid', $plid,true,false,0,'class="textbox"'),
        ));

        $this->tpl =& $tpl;
    }

    function sub_add_banner_save($base)
    {
        if($this->S['userdata']->pid==1)$base->db->debug=true;
        $dir = "images/";
        $files_name = $this->get_uploaded_files('banner',array("png","jpg","jpeg"),false,true);
        $plid = $this->get_var('plid');
        $pbid = $this->get_var('pbid');
        $del = $this->get_var('del','');
        // print_r($files_name);
        // echo $this->myprint_r($_FILES);
        // print_r($this->P);
        
        if($del == ''){
            $cek_name = $base->dbgetone("SELECT banner FROM plasma_banner WHERE banner = '".$files_name[0]['name']."'");
            if($cek_name){
                die("<script>alert('Nama File Sudah Ada.');window.close();window.opener.location.reload();</script>");
            }
            //Start Upload
            $files = $this->get_uploaded_files('banner',array("png","jpg","jpeg"),false);
            // print_r($files);
            if (count($files) > 0)
            {
                if($pbid != 0 && $pbid != ''){

                    $handle=opendir($dir);
                    while (false !== ($file = readdir($handle)))
                    {
                        $is_file = is_file($dir.$file);
                        if(!$is_file)
                        {
                            continue;
                        }
                    }
                    closedir($handle);
              
                    if (stristr(substr($files[0]['name'],-3,3),'dcm') !== FALSE) //dicom
                    {
                        $namafile = $files_name[0]['name'];
                        $fp = fopen($dir.$namafile,'w');
                        fwrite($fp,$files[0]['content']);
                        fclose($fp);
                    }
                    else
                    {
                        $namafile = $files_name[0]['name'];
                        $fp = fopen($dir.$namafile,'w');
                        fwrite($fp,$files[0]['content']);
                        fclose($fp);
                    }
                    $data2 = $base->dbGetOne("SELECT banner FROM plasma_banner WHERE pbid = ".$pbid);
                    $is_del = @unlink('images/'.$data2);
                    $rs = $base->dbQuery("SELECT * FROM plasma_banner WHERE pbid = ".$pbid);
                    $data['banner'] = $files_name[0]['name'];
                    $data['banner_name'] = $files_name[0]['name'];
                    $data['plid'] = $plid;
                    $insert = $base->db->getUpdateSQL($rs,$data);
                    $ok = $base->dbQuery($insert);
                }else{
                    $handle=opendir($dir);
                    while (false !== ($file = readdir($handle)))
                    {
                        $is_file = is_file($dir.$file);
                        if(!$is_file)
                        {
                            continue;
                        }
                    }
                    closedir($handle);
              
                    if (stristr(substr($files[0]['name'],-3,3),'dcm') !== FALSE) //dicom
                    {
                        $namafile = $files_name[0]['name'];
                        $fp = fopen($dir.$namafile,'w');
                        fwrite($fp,$files[0]['content']);
                        fclose($fp);
                    }
                    else
                    {
                        $namafile = $files_name[0]['name'];
                        $fp = fopen($dir.$namafile,'w');
                        fwrite($fp,$files[0]['content']);
                        fclose($fp);
                    }
                    $rs = $base->dbQuery("SELECT * FROM plasma_banner WHERE 1=2");
                    $data['banner'] = $files_name[0]['name'];
                    $data['banner_name'] = $files_name[0]['name'];
                    $data['plid'] = $plid;
                    $insert = $base->db->getInsertSQL($rs,$data);
                    $ok = $base->dbQuery($insert);
                }
            }
            die("<script>alert('Data Behasil Tersimpan.');window.close();window.opener.location.reload();</script>");
        }else{
            $data = $base->dbGetOne("SELECT banner FROM plasma_banner WHERE pbid = ".$pbid);
            $is_del = @unlink('images/'.$data);
            if($is_del){
                $ok = $base->dbQuery("DELETE FROM plasma_banner WHERE pbid = ".$pbid);
                die("<script>alert('Data Behasil Dihapus.');window.close();window.opener.location.reload();</script>");  
            }else{
                die('<script>alert("Banner can not be deleted"); window.close();</script>');
            }
        }
    }


    function sub_suara($base)
    {
        $tpl = $base->_get_tpl("suara_setup.html");
        $lokasi = $this->get_var('lokasi');
        $did = $this->get_var('did');
        $keterangan = $this->get_var('keterangan');

        if($did) $addsql = " AND did = ".$did;

        $tpl->defineDynamicBlock('row');
        $rs = $base->dbQuery("SELECT * FROM department WHERE suara_plasma is not null $addsql ORDER BY name_short");
        if ($rs->EOF) {
            $tpl->assign('row', '');
        }
        $no = 1;
        while (!$rs->EOF) {
            $tpl->assignDynamic('row', array(
                'vno'=>$no++,
                'vdid' => $rs->fields['did'],
                'vname' => $rs->fields['name_short'],
                'vsuara' => $rs->fields['suara_plasma'],
            ));
            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
        }


        $rs_did = $base->dbQuery("SELECT name_short,did FROM department WHERE is_del is FALSE AND is_inactive is FALSE ORDER BY name_short");

        $tpl->assign(array(
            'SID'   =>MYSID,
            'CBDEPT' => $rs_did->getMenu2('did', $did,true,false,0,'class="textbox"'),
        ));

        $this->tpl =& $tpl;
    }

    function sub_add_suara_setup($base)
    {
        $tpl = $base->_get_tpl("add_suara_plasma.html");
        $did = $this->get_var('did',0);
        $rs = $base->dbQuery("SELECT a.*
                                FROM department a
                                WHERE a.did = ".$did);

        $rs_did = $base->dbQuery("SELECT name_short,did FROM department WHERE is_del is FALSE AND is_inactive is FALSE ORDER BY name_short");
        
        $dir = 'audio/plasma-default/';
        $myfiles = scandir($dir);
        $sel = '<select name="suara_def" id="suara_def" style="width=80%" class="textbox">';
        $sel .= '<option value="-">Pilih Suara Default Sistem<option>';
        foreach ($myfiles as $key => $value) {
            if (strpos($value, '.mp3')) { 
                $sel .= '<option value="'.$value.'" '.($value == $rs->fields['suara_plasma'] ? 'selected' : '').'>'.$value.'<option>';
            }
        }
        $sel .= '</select>';

        $tpl->assign(array(
            'SID'   =>MYSID,
            'did'   =>$did,
            'CBDEPT' => $rs_did->getMenu2('did', $did,true,false,0,'class="textbox"'),
            'CBSUARA_DEF' => $sel,
            'is_spesialis' => $rs->fields['is_spesialis'] == 't' ? 'checked' : '',
        ));


        $this->tpl =& $tpl;
    }

    function sub_add_suara_save($base)
    {
        $dir = "audio/plasma-default/";
        $files_name = $this->get_uploaded_files('suara',array("mp3"),false,true);
        $suara_def = $this->get_var('suara_def');
        $did = $this->get_var('did');
        $is_spesialis = $this->get_var('is_spesialis','f');
        $del = $this->get_var('del','');
        
        if($del == ''){
            if($files_name[0]['name'] != ''){
                $sr = $files_name[0]['name'];
            }else{
                $sr = $suara_def;
            }
            // $cek_name = $base->dbgetone("SELECT suara_plasma FROM department WHERE suara_plasma = '".$sr."'");
            // if($cek_name){
            //     die("<script>alert('Nama File Sudah Ada / Terpakai.');window.close();window.opener.location.reload();</script>");
            // }
            //Start Upload
            $files = $this->get_uploaded_files('suara',array("mp3"),false);
            // print_r($files);
            if (count($files) > 0)
            {
                $handle=opendir($dir);
                while (false !== ($file = readdir($handle)))
                {
                    $is_file = is_file($dir.$file);
                    if(!$is_file)
                    {
                        continue;
                    }
                }
                closedir($handle);
          
                if (stristr(substr($files[0]['name'],-3,3),'dcm') !== FALSE) //dicom
                {
                    $namafile = $files_name[0]['name'];
                    $fp = fopen($dir.$namafile,'w');
                    fwrite($fp,$files[0]['content']);
                    fclose($fp);
                }
                else
                {
                    $namafile = $files_name[0]['name'];
                    $fp = fopen($dir.$namafile,'w');
                    fwrite($fp,$files[0]['content']);
                    fclose($fp);
                }
                $rs = $base->dbQuery("SELECT * FROM department WHERE did=".$did);
                $data['suara_plasma'] = $files_name[0]['name'];
                $data['suara_plasma_nama'] = $files_name[0]['name'];
                $data['is_spesialis'] = $is_spesialis;
                $insert = $base->db->getUpdateSQL($rs,$data);
                $ok = $base->dbQuery($insert);
            }else{
                $rs = $base->dbQuery("SELECT * FROM department WHERE did=".$did);
                $data['suara_plasma'] = $suara_def;
                $data['suara_plasma_nama'] = $suara_def;
                $data['is_spesialis'] = $is_spesialis;
                $insert = $base->db->getUpdateSQL($rs,$data);
                $ok = $base->dbQuery($insert);
            }
            die("<script>alert('Data Behasil Tersimpan.');window.close();window.opener.location.reload();</script>");
        }else{
            // $data = $base->dbGetOne("SELECT video FROM plasma_lokasi_socket WHERE plid = ".$plid);
            // $is_del = @unlink('images/upload_videos/'.$data);
            $ok = $base->dbQuery("UPDATE  department SET suara_plasma = null,suara_plasma_nama = null  WHERE did = ".$did);
            if($ok){
                die("<script>alert('Data Behasil Dihapus.');window.close();window.opener.location.reload();</script>");  
            }else{
                die('<script>alert("Video can not be deleted"); window.close();</script>');
            }
        }
    }

    function sub_show_plasma($base)
    {	 
	 $tpl = $base->_get_tpl("vplasma_socket.html");
        $plid = $this->get_var('plid');

        $rs = $base->dbQuery("SELECT * FROM plasma_lokasi_socket WHERE plid = ".$plid);
        $image = $base->dbGetOne("SELECT banner FROM plasma_banner  WHERE plid = ".$plid);

        $day = strtolower(date('D'));
        if ( $day == 'sun') {
            $weekday = 0;
        }elseif ( $day == 'mon') {
            $weekday = 1;
        }elseif ( $day == 'tue') {
            $weekday = 2;
        }elseif ( $day == 'wed') {
            $weekday = 3;
        }elseif ( $day == 'thu') {
            $weekday = 4;
        }elseif ( $day == 'fri') {
            $weekday = 5;
        }elseif ( $day == 'sat') {
            $weekday = 6;
        }

	$local_addr = explode(' ', exec('hostname -I'))[0];
	$ipnodejs = $local_addr === $_SERVER['SERVER_ADDR'] ? 'ip_nodejs' : 'tunneling_ip_nodejs';
	$ipnodejs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = '{$ipnodejs}'");

        $this->info_rs($base,$tpl);
	
	if($plid == 9){
		$name_file_video = 'iklan3.mp4';
	
	}else if($plid == 12 || $plid == 13 || $plid == 15 || $plid == 16 || $plid == 41 || $plid == 44 || $plid == 45 || $plid == 46){
		$name_file_video = 'iklan4.mp4';
	}else{
		$name_file_video = '';
	
	}

        $tpl->assign(array(
            'SID'   =>MYSID,
            'plid'   =>$plid,
            'VNAMA_LOKASI' => $rs->fields['plname'],
            'VIDEO' => $rs->fields['video'],
            'IMAGE'   => $image == '' || $image == null ? 'banner_sample.png' : $image,
            'weekday'   =>$weekday,
            'ipnodejs'   =>$ipnodejs,
            'DISP_USE_VIDEO' => $rs->fields['is_use_video'] == 't' ? '' : 'hidden',
            'HIDE_USE_VIDEO' => $rs->fields['is_use_video'] == 't' ? 'hidden' : '',
	    'VIDEO_NEW' => '' 
        ));

        $this->tpl =& $tpl;
    }

    function sub_get_data_poli_bylokasi($base)
    {
        $plid = $this->get_var('plid');
        $weekday = $this->get_var('weekday');
        $rs = $base->dbQuery("SELECT c.name_short,d.name_real,a.dsid,
                                        (COALESCE(LPAD(b.start_hour::VARCHAR,2,'0')) || ':' || COALESCE(LPAD(b.start_minute::VARCHAR,2,'0')) || ' s.d ' || COALESCE(LPAD(b.end_hour::VARCHAR,2,'0')) || ':' || COALESCE(LPAD(b.end_minute::VARCHAR,2,'0'))) as jadwal,d.photo
                                FROM list_dokter_loket a
                                INNER JOIN doctor_schedule b on b.dsid = a.dsid 
                                INNER JOIN department c on c.did  = b.did
                                INNER JOIN person d on d.pid = b.pid 
                                where a.plid = ".$plid." AND b.weekday = ".$weekday);
        $no = 1;
        while (!$rs->EOF) {
            $data[$no]['nama_poli'] = $rs->fields['name_short'];
            $data[$no]['nama_dr'] = $rs->fields['name_real'];
            $data[$no]['dsid'] = $rs->fields['dsid'];
            $data[$no]['jadwal'] = $rs->fields['jadwal'];
            $data[$no]['photo'] = $rs->fields['photo'];
            $no++;
            $rs->moveNext();
        }
        
        die(json_encode($data));
    }

    function sub_call_queue($base)
    {
        $plid = $this->get_var('plid');
        $no_antrian = $this->get_var('no_antrian');
        $regpid = $this->get_var('regpid');
        $poli = $this->get_var('poli');
        $dsid = $this->get_var('dsid');

        $ipnodejs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ip_nodejs'");
        //trigger plasma
        $url = $ipnodejs.'/antrian-poliklinik/call-patient';
        $data['nomor'] = $no_antrian;
        $data['plid'] = $plid;
        $data['regpid'] = $regpid;
        $data['poli'] = $poli;
        $data['dsid'] = $dsid;
        $payload = json_encode($data);
        $session = curl_init($url);
        curl_setopt($session, CURLOPT_HTTPHEADER, array(
            'Content-Type: application/json',
            'Content-Length: ' . strlen($payload))
        );
        curl_setopt($session, CURLOPT_RETURNTRANSFER, TRUE);    
        curl_setopt($session, CURLOPT_POST, 1);
        curl_setopt($session, CURLOPT_POSTFIELDS, $payload);
        $response = curl_exec($session);
        //trigger plasma

        //trigger counting patient
        $url2 = $ipnodejs.'/antrian-poliklinik/count-patient';
        $data2['dsid'] = $dsid;
        $data2['plid'] = $plid;
        $payload2 = json_encode($data2);
        $session2 = curl_init($url2);
        curl_setopt($session2, CURLOPT_HTTPHEADER, array(
            'Content-Type: application/json',
            'Content-Length: ' . strlen($payload2))
        );
        curl_setopt($session2, CURLOPT_RETURNTRANSFER, TRUE);    
        curl_setopt($session2, CURLOPT_POST, 1);
        curl_setopt($session2, CURLOPT_POSTFIELDS, $payload2);
        $response2 = curl_exec($session2);
        //trigger counting patient
    }

		function sub_plasma_single_antrian_setup ($base) /*{{{*/
		{
			$tpl = $base->_get_tpl('plasma_single_antrian_setup.html');

			$rs_did = $base->dbQuery("SELECT name_formal, did FROM department ORDER BY name_formal");
			$cb_did = $rs_did->getMenu2('did', null, false, false, 0, 'class="combobox" id="did"');

			$tpl->assign(array(
				'CB_DID' => $cb_did,
			));

			$sql = "SELECT a.*, b.name_formal, string_agg(c.code||' - '||c.name, '<br />' ORDER BY c.code) AS loket FROM plasma_single_antrian a
				INNER JOIN department b ON a.did = b.did
				LEFT JOIN plasma_single_antrian_loket c ON a.psaid = c.psaid AND c.is_active IS TRUE
				GROUP BY a.psaid, b.did
				ORDER BY a.psaid";
			$rs = $base->dbQuery($sql);

			$tpl->defineDynamicBlock(array('row'));
			if ($rs->EOF) {
				$tpl->assign('row', '<tr><td align="center" colspan="4" class="text-danger no-data">Data tidak ditemukan</td></tr>');
			}

			$i = 1;
			while (!$rs->EOF) {
				$rs_did->moveFirst();
				$rs_did = $base->dbQuery("SELECT name_formal, did FROM department ORDER BY name_formal");
				$cb_did = $rs_did->getMenu2('did', $rs->fields['did'], false, false, 0, 'class="combobox" id="did"');

				$tpl->assignDynamic('row', array(
					'no' => $i++,
					'psaid' => $rs->fields['psaid'],
					'nama_plasma' => $rs->fields['name'],
					'department' => $rs->fields['name_formal'],
					'status' => $rs->fields['is_active'] == 't' ? 'Disable' : 'Enable',
					'status_class' => $rs->fields['is_active'] == 't' ? 'danger' : 'success',
					'loket' => $rs->fields['loket'],
					'CB_DID' => $cb_did,
				));
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}

			$this->tpl = $tpl;
		} /*}}}*/

		function sub_act_plasma_single_antrian_setup ($base) /*{{{*/
		{
			// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
			$payload = $this->get_var('payload', array());

			if ($payload['action'] == 'act_status') return $this->sub_act_status_plasma_single_antrian_setup($base, $payload['psaid']);

			$base->db->beginTrans();
			$ok = true;

			if (!is_array($payload)) $ok = false;

			$response;
			foreach ((array) $payload as $k => $data) {
				if (!$ok) break;
				$addSQL = ($data['psaid'] == '') ? "1=2" : "psaid = {$data['psaid']}";
				$rs = $base->dbQuery("SELECT * FROM plasma_single_antrian WHERE $addSQL");

				$record = $data;
				if ($rs->EOF) {
					unset($record['psaid']);
					$sql = $base->db->getInsertSQL($rs, $record);
					$sql .= " RETURNING psaid";

					$ok = $base->dbQuery($sql);
					$response[] = array(
						'psaid' => $data['temp_psaid'],
						'new_psaid' => $ok->fields['psaid'],
					);
				} else {
					$sql = $base->db->getUpdateSQL($rs, $record);

					if (!$sql) continue;
					$ok = $base->dbQuery($sql);
					$response[] = array(
						'psaid' => $data['temp_psaid'],
						'new_psaid' => $data['psaid'],
					);
				}
			}

			if (!$ok || $base->db->debug) {
				$msg = $base->db->ErrorMsg();
				$base->db->rollbackTrans();
				if ($base->db->debug) die('DEBUG: '.$msg);
				$msg = "Data gagal disimpan!\n$msg";
			} else {
				$base->db->commitTrans();
				$msg = "Data berhasil disimpan!";
			}

			header('Content-Type: application/json');
			echo json_encode(array(
				'success' => (bool) $ok,
				'message' => $msg,
				'data' => $response,
			));
			die();
		} /*}}}*/

		function sub_act_status_plasma_single_antrian_setup ($base, $psaid) /*{{{*/
		{
			// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
			$base->db->beginTrans();

			$ok = $base->db->Execute("UPDATE plasma_single_antrian SET is_active = NOT(is_active) WHERE psaid = ?", array($psaid));

			if (!$ok || $base->db->debug) {
				$msg = $base->db->ErrorMsg();
				$base->db->rollbackTrans();
				if ($base->db->debug) die('DEBUG: '.$msg);
				$msg = "Status gagal diupdate!\n$msg";
			} else {
				$base->db->commitTrans();
				$msg = "Status berhasil diupdate!";
			}

			header('Content-Type: application/json');
			echo json_encode(array(
				'success' => (bool) $ok,
				'message' => $msg,
				'data' => null,
			));
			die();
		} /*}}}*/

		function sub_plasma_single_antrian_loket_setup ($base) /*{{{*/
		{
			// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
			$tpl = $base->_get_tpl('plasma_single_antrian_loket_setup.html');
			$psaid = $this->get_var('psaid', '', 'int');

			$sql = "SELECT a.* FROM plasma_single_antrian a WHERE a.psaid = {$psaid}";
			$rs = $base->dbQuery($sql);

			$tpl->assign(array(
				'PSAID' => $psaid,
				'TITLE' => $base->getLang('Loket Plasma '.$rs->fields['name']),
			));

			$sql = "SELECT a.* FROM plasma_single_antrian_loket a WHERE a.psaid = {$psaid}";
			$rs = $base->dbQuery($sql);

			$tpl->defineDynamicBlock(array('row'));
			if ($rs->EOF) {
				$tpl->assign('row', '');
			}

			$i = 1;
			while (!$rs->EOF) {
				$tpl->assignDynamic('row', array(
					'no' => $i++,
					'psalid' => $rs->fields['psalid'],
					'name' => $rs->fields['name'],
					'code' => $rs->fields['code'],
					'is_active' => $rs->fields['is_active'],
					'is_active_check' => $rs->fields['is_active'] == 't' ? 'checked' : '',
				));
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}

			$this->tpl = $tpl;
		} /*}}}*/

		function sub_act_plasma_single_antrian_loket_setup ($base) /*{{{*/
		{
			// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
			$base->db->beginTrans();
			$psaid = $this->get_var('psaid', '', 'int');
			$psalid_arr = $this->get_var('psalid', array(), 'txt');
			$name_arr = $this->get_var('name', array(), 'txt');
			$code_arr = $this->get_var('code', array(), 'txt');
			$is_active_arr = $this->get_var('is_active', array(), 'txt');
			$user_id = $this->S['userdata']->pid;

			foreach ((array) $psalid_arr as $i => $psalid) {
				$addSQL = (!empty($psalid)) ? "psalid = {$psalid}" : "1=2";
				$rs = $base->dbQuery("SELECT * FROM plasma_single_antrian_loket WHERE {$addSQL}");

				$record = array(
					'psaid' => $psaid,
					'name' => $name_arr[$i],
					'code' => $code_arr[$i],
					'is_active' => $is_active_arr[$i],
				);
				if ($rs->EOF) {
					$record['modify_time'] = 'now()';
					$record['modify_id'] = $user_id;
					$sql = $base->db->GetInsertSQL($rs, $record);
				} else {
					$record['create_time'] = 'now()';
					$record['create_id'] = $user_id;
					$sql = $base->db->GetUpdateSQL($rs, $record, true);
				}
				$ok = $base->dbQuery($sql);
			}

			if (!$ok || $base->db->debug) {
				$msg = $base->db->ErrorMsg();
				$base->db->rollbackTrans();
				if ($base->db->debug) die('DEBUG: '.$msg);
				$msg = "Data gagal disimpan!\n$msg";
			} else {
				$base->db->commitTrans();
				$msg = "Data berhasil disimpan!";
			}

			die('<script>
				alert("'.$msg.'");
				window.location.reload();
				window.close();
			</script>');
		} /*}}}*/

		function sub_plasma_single_antrian ($base) /*{{{*/
		{	
			//if($this->S['userdata']->pid == 1) $base->db->debug = true;
			$tpl = $base->_get_tpl('plasma_single_antrian.html');
			$psaid = $this->get_var('psaid', '', 'int');

			$sql = "SELECT a.name, a.psaid FROM plasma_single_antrian a WHERE a.is_active IS TRUE ORDER BY a.name";
			$rs = $base->dbQuery($sql);
			$cb_psaid = $rs->getMenu2('psaid', $psaid, true, false, 0, 'class="combobox" id="psaid"');

			$tpl->assign(array(
				'CB_PSAID' => $cb_psaid,
				'PSAID' => $psaid,
			));

			if (!empty($psaid) && $this->S['userdata']->pid != '') {
				$tpl->assign('PLASMA_INTERNAL', $this->_render_plasma_internal($base, $psaid), 'template');
			} else {
				$tpl->assign('PLASMA_INTERNAL', '');
			}

			$this->tpl = $tpl;
		} /*}}}*/

		function _render_plasma_internal ($base, $psaid) /*{{{*/
		{
			$tpl = $base->_get_tpl('render_plasma_internal.html');

			$sql = "SELECT a.* FROM plasma_single_antrian a WHERE a.psaid = {$psaid}";
			$rs = $base->dbQuery($sql);

			$sql_loket = "SELECT a.* FROM plasma_single_antrian_loket a WHERE a.is_active IS TRUE AND a.psaid = {$psaid}";
			$rs_loket = $base->dbQuery($sql_loket);
			if ($rs_loket->EOF) {
				echo '<script>alert("Setup Loket Tidak Ditemukan!");</script>';
				return '';
			}

			$is_noorder = $this->get_var('is_noorder', '', 'txt');
			$rs_is_noorder = $base->dbQuery("SELECT 'Semua', '' UNION ALL
				SELECT 'Sudah Ada Order', 'f' UNION ALL
				SELECT 'Tidak Ada Order', 't'");
			$cb_is_noorder = $rs_is_noorder->getMenu2('is_noorder', $is_noorder, false, false, 0, 'id="is_noorder"');

			$show = $this->get_var('show', '1', 'int');
			$rs_show = $base->dbQuery("SELECT 'Semua', 0 UNION ALL
				SELECT 'Belum Selesai', 1 UNION ALL
				SELECT 'Sudah Selesai', 2");
			$cb_show = $rs_show->getMenu2('show', $show, false, false, 0, 'id="show"');

			$loket_count = $rs_loket->RecordCount();
			$tpl->assign(array(
				'TITLE' => $base->getLang('Antrian '.$rs->fields['name']),
				'LOKET_COUNT' => $loket_count,
				'CB_SHOW' => $cb_show,
				'CB_IS_NOORDER' => $cb_is_noorder,
			));

			$tpl->defineDynamicBlock(array('row_loket'));
			while (!$rs_loket->EOF) {
				$tpl->assignDynamic('row_loket', array(
					'loket' => $rs_loket->fields['name'],
				));
				$tpl->parseConcatDynamic('row_loket');
				$rs_loket->moveNext();
			}

			$addSQL = "";
			if ($show == 2) {
				$addSQL .= " AND a.finish_time IS NOT NULL";
			} else if ($show == 1) {
				$addSQL .= " AND a.finish_time IS NULL";
			}

			if (!empty($is_noorder)) {
				$addSQL .= " AND a.other_data IS " . ($is_noorder == 't' ? "NULL" : "NOT NULL");
			}

			$ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs_new'");
			$sql = "SELECT a.*, COALESCE(c.name_real, b.nama_bebas, 'PASIEN OTC') AS nama_pasien, (CASE
						WHEN b.regpid IS NULL THEN '-'
						WHEN b.ifirm_id IS NULL THEN 'Tunai'
						WHEN b.ifirm_id IS NOT NULL AND b.ifirm_id NOT IN ($ifirm_bpjs) THEN 'Asuransi/Perusahaan'
						WHEN b.ifirm_id IN ($ifirm_bpjs) THEN 'BPJS'
					END) AS penjamin
				FROM plasma_single_antrian_checkin a
				LEFT JOIN regpatient b ON a.regpid = b.regpid
				LEFT JOIN person c ON b.pid = c.pid AND c.pid <> 0
				WHERE 1=1
					AND date(a.create_time) = date(now())
					--AND date(a.create_time) = date('')
					AND a.psaid = {$psaid}
					{$addSQL}
				ORDER BY (CASE 
					WHEN LEFT(a.single_antrian, 1) IN ('X') THEN ROW_NUMBER() OVER (PARTITION BY LEFT(a.single_antrian, 1) IN ('X') ORDER BY a.create_time DESC) - 1.2 -- ganti antara 1.2 dan 0.2 untuk ubah rasio duluan
					WHEN LEFT(a.single_antrian, 1) IN ('A','C') THEN ROW_NUMBER() OVER (PARTITION BY LEFT(a.single_antrian, 1) IN ('A','C') ORDER BY a.create_time DESC) - 1.1 -- ganti antara 1.1 dan 0.1 untuk ubah rasio duluan
					WHEN LEFT(a.single_antrian, 1) IN ('B') THEN ((ROW_NUMBER() OVER (PARTITION BY LEFT(a.single_antrian, 1) IN ('B') ORDER BY a.create_time DESC)-1) / 3) -- ubah 3 untuk ganti rasio perbandingan
				END)";
			$rs = $base->dbQuery($sql);

			$tpl->defineDynamicBlock(array('row'));
			if ($rs->EOF) {
				$tpl->assign(array(
					'row' => '',
				));
			}

			while (!$rs->EOF) {
				$td_function = '';
				$rs_loket->moveFirst();
				while (!$rs_loket->EOF) {
					$td_function .= '<td>'.$rs_loket->fields['psalid'].'</td>';
					$rs_loket->moveNext();
				}
				$tpl->assignDynamic('row', array(
					'single_antrian' => $rs->fields['single_antrian'],
					'nama_pasien' => $rs->fields['nama_pasien'],
					'penjamin' => $rs->fields['penjamin'],
					'render_data' => $rs->fields['psacid'].'|'.$rs->fields['upcall_time'].'|'.$rs->fields['finish_time'].'|'.$rs->fields['psalid'].'|'.$rs->fields['other_data'],
					'td_function' => $td_function,
				));
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}

			return $tpl;
		} /*}}}*/

		function sub_checkin_single_antrian ($base) /*{{{*/
		{
			// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
			$base->db->beginTrans();

			$psaid = $this->get_var('psaid', '', 'int');
			$single_antrian = $this->get_var('single_antrian', null, 'txt');

			if($single_antrian == null){
				die('Nomor Antrian Kosong!');
			}

			$regpid = $base->dbGetOne("SELECT regpid FROM regpatient WHERE single_antrian = '$single_antrian' AND date(reg_date) = date(now()) LIMIT 1");
			if (empty($regpid)) {
				$kode = preg_replace('/\d+/', '', $single_antrian);
				$ant = (int) preg_replace('/[^0-9]/', '', $single_antrian);
				$akktid = $base->dbGetOne("SELECT akktid FROM ant_klik_kiostombol WHERE kode = '$kode' AND count = $ant AND date(create_time) = date(now()) LIMIT 1");
			}

			if (empty($regpid)) {
				if (empty($akktid)) {
					die('Tidak Ditemukan Antrian Ataupun Registrasi Hari Ini Dengan Nomor Antrian Tersebut!');
				}
			} else {
				$checkin_rule = $this->sub_checkin_rule($base, $psaid, $regpid);
				if ($checkin_rule['success']) $other_data = $checkin_rule['other_data'];
			}

			$record = array(
				'regpid' => $regpid,
				'akktid' => $akktid,
				'psaid' => $psaid,
				'single_antrian' => $single_antrian,
				'create_time' => 'now()',
				'checkin_time' => 'now()',
				'other_data' => $other_data,
			);

			$rs = $base->dbQuery("SELECT * FROM plasma_single_antrian_checkin WHERE 1=2");
			$sql = $base->db->GetInsertSQL($rs, $record);
			$ok = $base->dbQuery($sql);

      if ($base->db->debug) {
        $base->db->rollbackTrans();
        echo 'D.E.B.U.G checkin_single_antrian';
				die();
      } else if (!$ok) {
        $base->db->rollbackTrans();
      } else {
        $base->db->commitTrans();
      }

			header('Content-Type: application/json');
			http_response_code($ok ? 200 : 400);
      echo json_encode(array(
        'success' => (bool) $ok,
        'message' => $ok ? 'Ok' : 'Error',
      ));
			die();
		} /*}}}*/

		function sub_checkin_rule ($base, $psaid, $regpid) /*{{{*/
		{
			$other_data = null;
			$response = array(
				'success' => false,
				'message' => null,
				'other_data' => $other_data,
			);
			$did = $base->dbGetOne("SELECT did FROM plasma_single_antrian WHERE psaid = $psaid");

			if ($did == 57) {
				$trans_obat = $base->dbGetOne("SELECT (CASE WHEN BOOL_OR(a.no_antrian IS NULL) THEN '2' ELSE json_agg(a.kode_trans)::TEXT END)
					FROM plasma_single_antrian_checkin x
					INNER JOIN LATERAL jsonb_array_elements_text(x.other_data) id ON TRUE
					RIGHT JOIN transaksi a ON a.kode_trans = id::int4
					WHERE a.tanggal::date = now()::date
						AND x.psacid IS NULL
						AND a.noreg = $regpid
					LIMIT 1");

				if ($trans_obat == '2') {
					$response['message'] = 'Status Resep Belum Dikonfirmasi, Silahkan Lanjutkan ke Bagian Kasir!';
					return $response;
				}

				if (empty($trans_obat)) {
					$response['message'] = 'Tidak Ditemukan Resep yang Perlu Ditunggu!';
					return $response;
				}

				$other_data = $trans_obat;
			} else if ($did == 15 || $did == 16) {
				if ($did == 15) {
					$order_txt = 'Laboratorium';
					$bill_id = $base->dbGetOne("SELECT (CASE
							WHEN b.ifirm_id IS NOT NULL AND BOOL_OR(c.confirm_pid IS NULL) THEN '2'
							WHEN b.ifirm_id IS NULL AND BOOL_OR(e.bpayid IS NULL) THEN '1'
							ELSE json_agg(a.lodid)::TEXT
						END)
						FROM plasma_single_antrian_checkin x
						INNER JOIN LATERAL jsonb_array_elements_text(x.other_data) id ON TRUE
						RIGHT JOIN laboratory_order_chem_detail a ON a.lodid = id::int4
						INNER JOIN laboratory_order_chem aa ON a.locid = aa.locid
						INNER JOIN regpatient b ON aa.regpid = b.regpid
						LEFT JOIN bill_patient_row c ON a.lodid = c.bill_id AND c.bphid = 4
						LEFT JOIN bill_patient d ON c.bpid = d.bpid
						LEFT JOIN bill_patient_payment e ON c.bpid = e.bpid
						WHERE date(aa.order_date) = date(now())
							AND x.psacid IS NULL
							AND b.regpid = $regpid
						GROUP BY b.regpid
						LIMIT 1");
				} else if ($did == 16) {
					$order_txt = 'Radiologi';
					$bill_id = $base->dbGetOne("SELECT (CASE
							WHEN b.ifirm_id IS NOT NULL AND BOOL_OR(c.confirm_pid IS NULL) THEN '2'
							WHEN b.ifirm_id IS NULL AND BOOL_OR(e.bpayid IS NULL) THEN '1'
							ELSE json_agg(a.roid)::TEXT
						END)
						FROM plasma_single_antrian_checkin x
						INNER JOIN LATERAL jsonb_array_elements_text(x.other_data) id ON TRUE
						RIGHT JOIN radiologi_order a ON a.roid = id::int4
						INNER JOIN radiologi_order_mst aa ON a.romid = aa.romid
						INNER JOIN regpatient b ON aa.regpid = b.regpid
						LEFT JOIN bill_patient_row c ON a.roid = c.bill_id AND c.bphid = 5
						LEFT JOIN bill_patient d ON c.bpid = d.bpid
						LEFT JOIN bill_patient_payment e ON c.bpid = e.bpid
						WHERE date(aa.tgl_order) = date(now())
							AND x.psacid IS NULL
							AND b.regpid = $regpid
						GROUP BY b.regpid
						LIMIT 1");
				}

				if ($bill_id == '2') {
					$response['message'] = 'Status Order '.$order_txt.' Belum Dikonfirmasi Kasir/UPJ!';
					return $response;
				}

				if ($bill_id == '1') {
					$response['message'] = 'Status Order '.$order_txt.' Belum Dibayar, Silahkan Konfirmasi Ke Bagian Kasir!';
					return $response;
				}

				if (empty($bill_id)) {
					$response['message'] = 'Tidak Ditemukan Order '.$order_txt.' yang Perlu Ditunggu!';
					return $response;
				}

				$other_data = $bill_id;
			}

			$response['success'] = true;
			$response['other_data'] = $other_data;
			return $response;
		} /*}}}*/

		function sub_act_loket_single_antrian ($base) /*{{{*/
		{
			// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
			$base->db->beginTrans();

			$psacid = $this->get_var('psacid', '', 'int');
			$psalid = $this->get_var('psalid', '', 'int');
			$act = $this->get_var('act', '', 'int');
			$user_id = $this->S['userdata']->pid;

			if ($act == 1) {
				$record = array(
					'upcall_id' => $user_id,
					'upcall_time' => 'now()',
				);
			} else {
				$record = array(
					'finish_id' => $user_id,
					'finish_time' => 'now()',
				);
			}

			$record['psalid'] = $psalid;

			$rs = $base->dbQuery("SELECT * FROM plasma_single_antrian_checkin WHERE psacid = {$psacid}");
			$sql = $base->db->GetUpdateSQL($rs, $record);

			$ok = $base->dbQuery($sql);

			$loket = $base->dbGetOne("SELECT name FROM plasma_single_antrian_loket WHERE psalid = {$psalid}");
			$ip_nodejs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ip_nodejs'");
			$group = 'plasma.'.$rs->fields['psaid'];

            $rs_departement = $base->dbQuery("SELECT c.suara_plasma FROM plasma_single_antrian_checkin a
            JOIN regpatient b ON a.regpid = b.regpid
            JOIN department c ON b.current_dept_nr = c.did
            WHERE a.psacid = ${psacid}");

			$ws = $this::trigger_socket_single_antrian($ip_nodejs, array(
				'group' => $group,
				'single_antrian' => $rs->fields['single_antrian'],
				'psacid' => $rs->fields['psacid'],
				'loket' => $loket,
				'act' => $act,
				                		'dprt' => $rs_departement->fields['suara_plasma'],
				'psalid' => $psalid
			));

      if ($base->db->debug) {
        $base->db->rollbackTrans();
        echo 'D.E.B.U.G upcall_single_antrian';
				die();
      } else if (!$ok) {
        $base->db->rollbackTrans();
      } else {
        $base->db->commitTrans();
      }

			header('Content-Type: application/json');
			http_response_code($ok ? 200 : 400);
      echo json_encode(array(
        'success' => (bool) $ok,
        'message' => $ok ? 'Ok' : 'Error',
      ));
			die();
		} /*}}}*/

		function sub_plasma_eksternal_single_antrian ($base) /*{{{*/
		{
			// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
			$tpl = $base->_get_tpl('plasma_eksternal_single_antrian.html');
			$psaid = $this->get_var('psaid', '', 'int');

			$sql = "SELECT a.* FROM plasma_single_antrian a WHERE a.psaid = {$psaid}";
			$rs = $base->dbQuery($sql);

			$local_addr = explode(' ', exec('hostname -I'))[0];
			
			$ip_nodejs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ip_nodejs'");
			# di komen karena udah pake domain https
			/*if($local_addr != $_SERVER['SERVER_ADDR']){
				$ip_nodejs = '192.168.115.6:3000';

			}*/
			if($psaid == 1){
			  $nama_file_video = 'iklan4.mp4';
			}else if($psaid == 2){
				$nama_file_video = 'iklan1.mp4';
			}else if($psaid == 12 || $psaid == 4 || $psaid == 10 || $psaid == 11 || $psaid == 8 || $psaid == 6)
			       $nama_file_video = 'iklan2.mp4';	
			else{
				$nama_file_video = '';
			}

			$tpl->assign(array(
				'TITLE' => $base->getLang('Antrian '.$rs->fields['name']),
				'RSNAME' => $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_name'"),
				'IPNODEJS' => $ip_nodejs,
				'SOCKET_GROUP' => 'plasma.'.$psaid,
				'NAME_FILE_VIDEO' => '', 
			));

			$base->db->SetFetchMode(ADODB_FETCH_ASSOC);
			$sql = "SELECT a.psacid, a.single_antrian, b.name AS loket
				FROM plasma_single_antrian_checkin a
				INNER JOIN plasma_single_antrian_loket b ON a.psalid = b.psalid
				WHERE 1=1
					AND date(a.create_time) = date(now())
					AND a.psaid = {$psaid}
				ORDER BY a.upcall_time DESC
				LIMIT 7";
			$rs = $base->dbQuery($sql);
			$base->db->SetFetchMode(ADODB_FETCH_DEFAULT);

			$tpl->assign(array(
				'single_antrian' => $rs->fields['single_antrian'],
				'loket' => $rs->fields['loket'],
			));

			$tpl->defineDynamicBlock(array('row'));
			if ($rs->EOF) {
				$tpl->assign('row', '');
			}

			while (!$rs->EOF) {
				$tpl->assignDynamic('row', $rs->fields);
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}

			$this->tpl = $tpl;
		} /*}}}*/

		public static function trigger_socket_single_antrian($ip_nodejs, $data) {
			/* kirim data ke socket */
			$url = $ip_nodejs.'/socket/trigger';
			$payload = json_encode($data);
			$session = curl_init($url);
			curl_setopt($session, CURLOPT_HTTPHEADER, array(
				'Content-Type: application/json',
				'Content-Length: ' . strlen($payload))
			);
			curl_setopt($session, CURLOPT_RETURNTRANSFER, TRUE);
			curl_setopt($session, CURLOPT_POST, 1);
			curl_setopt($session,CURLOPT_CONNECTTIMEOUT,5); //Limit
			curl_setopt($session,CURLOPT_TIMEOUT,5); //Limit
			curl_setopt($session, CURLOPT_POSTFIELDS, $payload);
			$response = curl_exec($session);

			return $response;
		}

		function sub_refresh_loket_single_antrian($base) /*{{{*/
		{
			// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
			$psacid = $this->get_var('psacid', '', 'int');

			if (empty($psacid)) {
				die('empty psacid!');
			}

			$base->db->beginTrans();

			$rs = $base->db->Execute("SELECT * FROM plasma_single_antrian_checkin WHERE psacid = ?", array($psacid));
			$single_antrian = $rs->fields['single_antrian'];
			$akktid = $rs->fields['akktid'];
			$regpid = $rs->fields['regpid'];
			$psaid = $rs->fields['psaid'];
			$rs->fields['other_data'] = json_decode($rs->fields['other_data'], true);
			if (!$rs->fields['other_data']) $rs->fields['other_data'] = [];

			if (empty($regpid)) {
				$regpid = $base->dbGetOne("SELECT regpid FROM regpatient WHERE single_antrian = '$single_antrian' AND date(reg_date) = date(now()) LIMIT 1");
			}

			$checkin_rule = $this->sub_checkin_rule($base, $psaid, $regpid, true);
			if ($checkin_rule['success']) $other_data = $checkin_rule['other_data'];
			$other_data = json_decode($other_data, true);
			$other_data = array_merge(array_merge($rs->fields['other_data'], $other_data));

			$record = array();
			$record['regpid'] = $regpid;
			$record['other_data'] = json_encode($other_data);
			$sql = $base->db->GetUpdateSQL($rs, $record);
			$ok = $base->db->Execute($sql, array($psacid));

      if ($base->db->debug) {
        $base->db->rollbackTrans();
        echo 'D.E.B.U.G refresh_loket_single_antrian';
				die();
      } else if (!$ok) {
        $base->db->rollbackTrans();
      } else {
        $base->db->commitTrans();
      }

			header('Content-Type: application/json');
			http_response_code($ok ? 200 : 400);
      echo json_encode(array(
        'success' => $ok && $checkin_rule['success'],
        'message' => $ok && $checkin_rule['success'] ? 'Ok' : ($checkin_rule['message'] ?: 'Error'),
      ));
			die();
		} /*}}}*/

}
?>
