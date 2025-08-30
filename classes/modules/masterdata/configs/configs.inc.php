<?php
/**
 * Farid S <farid@terakorp.com>
 * Setup Configs
*/

loadClass('navbar.teranavbar');
loadClass('dateparse');
class configs extends Modules
{
    var $tpl = "";
    var $modname = "Gudang";

    //parameter 'base' is a caller class that extends base class
    function configs(&$base,$submenu="")/*{{{*/
    {
	if (!defined("BASE_LOADED")) die("configs: base class not loaded");
	//run parent's constructor
	$this->Modules();
	if (method_exists($this,"sub_$submenu"))
	{
        	$func = "sub_$submenu";
		$this->$func($base);
	}
	else htmldie("configs: no submenu '$submenu' function");
	return $this;
    }/*}}}*/

    function sub_controller($base)/*{{{*/
    {
        $submenu = $this->get_var('cmd');
        if($submenu=='') $submenu = "config_setup";
        if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
        {
            $func = "sub_$submenu";
            $this->$func($base);
        }
        else return;
    }/*}}}*/

    function sub_view_flow($base)/*{{{*/
    {
        $tpl = $base->_get_tpl('module_flow.html');
	$tpl->assign('IMG','images/gudang_flow.png');
	$this->tpl =& $tpl;
    }/*}}}*/

    function sub_configs_menu($base)/*{{{*/
    {
	$tpl = $base->_get_tpl("top_menu.html");
        $tpl->defineDynamicBlock('lst');
        $menus = array(
            //$base->getLang('Setup Poliklinik') => '?mod=setup_poly&'.MYSID,
            //$base->getLang('Doctor On Duty') => '?mod=poly_doctor_dutty&' . SID,
            //$base->getLang('Department List')=> '?mod=poly_list&' . SID,
            //$base->getLang('Daftar Tunggu') => '?mod=poly_wait&' . MYSID
			//$base->getLang('List Tindakan Poliklinik') => '?mod=poly_tindakan&'.SID
        );

        foreach ($menus as $k=>$v)
        {
            $tpl->assignDynamic('lst',array(
				'AHREF' => $v,
				'TITLE' => $k,
            ));
            $tpl->parseConcatDynamic('lst');
        }
		$this->tpl =& $tpl;
    }/*}}}*/

    function sub_configs_menu_setup ($base)/*{{{*/
    {
	$tpl = $base->_get_tpl("top_menu_sub_gudang.html");
	$tpl->defineDynamicBlock('lst');
	$tpl->Assign(array('SUBMODULENAME' => 'Setup Gudang'));

	$menus = array(
            $base->getLang('Data Gudang')=> '?mod=gudang_list&' . MYSID,
            //$base->getLang('Data Tindakan Gudang') => '?mod=poly_tindakan&'.MYSID,
            //$base->getLang('Data Gambar')=> '?mod=poly_image&cmd=list_image&' . MYSID,
            //$base->getLang('Setup Pembagian Dokter')=> '?mod=poly_share&cmd=pembagian_dokter&' . MYSID,
            //$base->getLang('Tariff')=> '?mod=poly_ctrl&cmd=setup_tarif&' . MYSID,
	 );

	foreach ($menus as $k=>$v)
	{
            $tpl->assignDynamic('lst',array(
		'AHREF' => $v,
		'TITLE' => $k,
            ));
            $tpl->parseConcatDynamic('lst');
	}
	//$this->tpl =& $tpl;
    }/*}}}*/

    function sub_configs_pacs($base)/*{{{*/
    {
		$tpl = $base->_get_tpl("configs_pacs.html");
		
		$tpl->defineDynamicBlock('row');
		
		$sql = "SELECT *
				FROM pacs_config
				ORDER BY pacs_cid";
		
		$rs  = $base->dbQuery($sql);
		
		if($rs->EOF)
			$tpl->assign('row',"<tr><td colspan='2'>".$base->getLang('Data tidak ditemukan')."</td></tr>");
			
		while(!$rs->EOF)
		{			
			$tpl->assignDynamic('row',array(
				'VDESC'		=> $rs->fields['pacs_cname'],
				'VDATA'		=> $rs->fields['pacs_cdata'],
				'VCONTOH'	=> $rs->fields['pacs_cname']=='url' ? '<strong>Contoh :</strong> 192.168.0.13:8080' : '',
			));
			$tpl->parseConcatDynamic('row');
			
			$rs->movenext();
		}
		
        $this->tpl =& $tpl;
    }/*}}}*/

    function sub_configs_pacs_act($base)/*{{{*/
    {
		//$base->db->debug = true;
		
		$url = $this->get_var('url');
		$url_img = $this->get_var('url_img');
		$username = $this->get_var('username');
		$password = $this->get_var('password');
		$servername = $this->get_var('servername');
		
		$base->db->beginTrans();
		
		$sql = "UPDATE pacs_config
				SET pacs_cdata = '".$url."',
					modify_id = ".$this->S['userdata']->pid.",
					modify_time = now()
				WHERE pacs_cname = 'url'";
		$ok = $base->dbquery($sql);
		
		$sql = "UPDATE pacs_config
				SET pacs_cdata = '".$url_img."',
					modify_id = ".$this->S['userdata']->pid.",
					modify_time = now()
				WHERE pacs_cname = 'url_img'";
		$ok = $base->dbquery($sql);

		$sql = "UPDATE pacs_config
				SET pacs_cdata = '".$username."',
					modify_id = ".$this->S['userdata']->pid.",
					modify_time = now()
				WHERE pacs_cname = 'username'";
		$ok = $base->dbquery($sql);
		
		$sql = "UPDATE pacs_config
				SET pacs_cdata = '".$password."',
					modify_id = ".$this->S['userdata']->pid.",
					modify_time = now()
				WHERE pacs_cname = 'password'";
		$ok = $base->dbquery($sql);

		$sql = "UPDATE pacs_config
				SET pacs_cdata = '".$servername."',
					modify_id = ".$this->S['userdata']->pid.",
					modify_time = now()
				WHERE pacs_cname = 'servername'";
		$ok = $base->dbquery($sql);
						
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
	
		die("<script>alert('".$error_msg."');window.location.replace('?mod=masterdata_config_setup&cmd=configs_pacs');</script>");
    }/*}}}*/
	
    function sub_config_setup($base)/*{{{*/
    {
        #$base->db->debug = true;
        $tpl = $base->_get_tpl("masterdata_config_list.html");
	    $tpl->defineDynamicBlock('row');
        $this->_fill_static_config($base,$tpl);

	    $data = $this->get_var('data');
        $confname = $this->get_var('confname');

        $addsql = ($data!="")?" AND data LIKE '%$data%'":"";
        $addsql .= ($confname!="")?" AND confname='$confname'":"";

        $sql ="SELECT * 
				FROM configs 
				WHERE true $addsql --AND confname NOT like 'company_%' AND confname NOT IN ('default','city','provinsi','last_c_vunpaid_patient') 
				ORDER BY keterangan,confname,cid";
        $rs = $base->dbquery($sql);
        
	// <<< paging
	$rss= $base->db->Execute($sql);
	$count_row= $rss->RecordCount();

	$p = new TeraNavbar($base);
	$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
	$l= "";
	$links = $p->getlinks("all","on");

	if($count_row > 15)
	{
            for ($y = 0; $y < count($links); $y++)
            {
		$l .= $links[$y] ."&nbsp;&nbsp;";
            }
            $tpl->assign('PREVNEXT',$l);
	}else{
            $tpl->assign('PREVNEXT','');
	}
	//>>>
	if($rs->EOF)
		{
			$tpl->assign('row',"<tr><td colspan='10'>".$base->getLang('Data tidak ditemukan')."</td></tr>");
		}
	$i = 1;
	while(!$rs->EOF)
	{
            $tpl->assignDynamic('row',array(
                // 'vno'  =>  $i,
                'vdata'     =>  $rs->fields['data'],
                'vconfname' =>  $rs->fields['confname'],
                'aksiUrl'   => '&nbsp;<a href="?mod=masterdata_config_setup&cmd=config_edit&{SID}&cid='.$rs->fields['cid'].'" style="border:none;" alt="edit data" title="edit data"><img src="images/icons/functions/data-edit.png" /></a>',
                //'aksiUrl'   => '&nbsp;tes',
            ));

            $i++;
            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
	}
        $this->tpl =& $tpl;
    }/*}}}*/

    function sub_config_edit($base)/*{{{*/
    {
		//$base->db->debug = true;
        $tpl = $base->_get_tpl("masterdata_config_form.html");
		$this->_fill_static_config($base,$tpl);
        $tpl->assign(array(
            'ACT'   => 'config_edit',
		));

        $cid = $this->get_var('cid');
        $sql = "SELECT * FROM configs WHERE cid=$cid";
        $rs = $base->dbquery($sql);

        if($rs->numRows()>0)
        {
            $tpl->assign(array(
				'edata' => $rs->fields['data'],
				'econfname'	=> $rs->fields['confname'],
                'Tambah' => $base->getLang('Simpan'),
                'ACT'   => 'config_edit',
                'vcid' => $rs->fields['cid'],
            ));
        }
        else
        {
            $tpl->assign('ONE','<script>alert(\'Maaf, Ada Kesalahan\');window.location.replace(\'index.php?mod=gudang_list&'.MYSID.'\');</script>');
        }

        $data = $this->get_var('data');
        $confname = $this->get_var('confname');
			
        if($this->get_var('aksi')=='ok')
		{
			if($data=='')
			{
				die('<script>alert(\'Data tidak boleh kosong\');window.location.replace(\'?mod=masterdata_config_setup&cmd=config_edit&conf&cid='.$cid.'&'.MYSID.'\');</script>');
			}
				
            $base->kcfg['soft_error'] = true;
            $base->db->BeginTrans();

            $sqli = "UPDATE configs SET data = '".$data."' WHERE confname = '".$confname."'";
            $ret = $base->dbquery($sqli);
			
			if($base->db->debug == true)
			{
                $base->db->RollBackTrans();
				die('D.E.B.U.G.............');
			}
			
            if ($ret)
            {
                $base->db->CommitTrans();
                $tpl->assign('ONE','OK. Please wait ...<script>window.location.replace(\'?mod=masterdata_config_setup&'.MYSID.'\');</script>');
            }
            else //error
            {
                $base->db->RollBackTrans();
                $tpl->Assign('ONE',$ret);
            }
        }

        $this->tpl =& $tpl;
    }/*}}}*/

    function _fill_static_config($base,&$tpl)/*{{{*/
    {
       $tpl->assign(array(
        'confname' => $base->getLang('Confname'),
	'data'	=> $base->getLang('Data'),
	'fungsi'  	=> $base->getLang('Fungsi'),
	'daftar config'  => $base->getLang('Daftar Konfigurasi'),
        'SID'   => MYSID,
        'ONE' => ''
       ));
    }/*}}}*/

		function sub_setup_autoprint($base) /*{{{*/
		{
			$tpl = $base->_get_tpl('setup_autoprint.html');
			$setup = $this->_read_printconfig($base->kcfg['basedir']);

			$tpl->assign(array(
				'setup' => json_encode($setup),
			));

			$this->tpl = $tpl;
		} /*}}}*/

		function sub_act_setup_autoprint($base) /*{{{*/
		{
			$configs = $this->get_var('config', array());
			$record = array();
			foreach ($configs as $config) {
				if ($config['id'] == '-') continue;
				foreach ($config['data'] as $data) {
					if ($data['value'] == '-') continue;
					$record[$config['id']][$data['key']] = $data['value'];
				}
			}
			$record = json_encode($record);

			$file = $base->kcfg['basedir'].'config/.printconfig_log';
			$fp = fopen($file, 'r');
			if( !$fp ){
				die('<script>alert(\'Gagal membaca file .printconfig_log!\');window.history.back();</script>');
			}else{
				$log = fread($fp, filesize($file));
				fclose($fp);
			}

			$fp = fopen($file, 'w');
			if( !$fp ){
				die('<script>alert(\'Gagal menulis file .printconfig_log!\');window.history.back();</script>');
			}else{
				$log = json_decode($log, true);
				$log[date('YmdHis')] = json_decode($record, true);
				fwrite($fp, json_encode($log));
				fclose($fp);
			}

			$file = $base->kcfg['basedir'].'config/.printconfig';
			$fp = fopen($file, 'w');
			if( !$fp ){
				die('<script>alert(\'Gagal menulis file .printconfig!\');window.history.back();</script>');
			}else{
				fwrite($fp, $record);
				fclose($fp);
			}

			die('<script>alert(\'Simpan Data Berhasil!\');window.history.back();</script>');
		} /*}}}*/

		static function _read_printconfig($basedir) /*{{{*/
		{
			$file = $basedir.'config/.printconfig';
			$fp = fopen($file, 'r');
			if( !$fp ){
				return false;
			}else{
				$data = fread($fp, filesize($file));
				fclose($fp);
				return json_decode($data, true);
			}
		} /*}}}*/

}
