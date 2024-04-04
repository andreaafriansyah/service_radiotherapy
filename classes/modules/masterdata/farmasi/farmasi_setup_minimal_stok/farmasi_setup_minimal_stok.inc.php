<?php
/**
 * Asep Nugraha <randdy_thea@yahoo.com>
 * setup Setup Minimal Stok
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class farmasi_setup_minimal_stok extends Farmasi
{
  var $tpl     = "";
  var $modname = "Farmasi Setup Minimal Stok";
	var $errmsg  = "";

  //parameter 'base' is a caller class that extends base class
  function farmasi_setup_minimal_stok(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("Farmasi Setup Minimal Stok: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("Farmasi Setup Minimal Stok: no submenu '$submenu' function");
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

	function sub_farmasi_setup_minimal_stok ($base) /*{{{*/
	{
		// if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$tpl = $base->_get_tpl('farmasi_setup_minimal_stok.html');

		$tpl->defineDynamicBlock('row');
		$name = $this->get_var('name');
		$mod = $this->get_var('mod');
		$kate_brg = $this->get_var('kate_brg', '');
		$pabrik = $this->get_var('pabrik');
		$otoritas = $this->get_var('otoritas');
		$key_name = $name;

		if ($mod == 'apotek_farmasi_setup_minimal_stok')
			$mod_action = 'apotek_farmasi_min_max_rak';
		else
			$mod_action = 'farmasi_min_max_rak';

		$sql_kate_brg = "SELECT kel_brg, kel_brg FROM mst_kel_brg ORDER BY kel_brg";
		$rs_kate_brg = $base->dbQuery($sql_kate_brg);
		$comb_kate_brg = $rs_kate_brg->GetMenu2('kate_brg', $kate_brg, true, 0, true, 'class="textbox" id="kate_brg"');

		$sql_pabrik = "SELECT nama_pabrik, kode_pabrik FROM mst_pabrik ORDER BY nama_pabrik";
		$rs_pabrik = $base->dbQuery($sql_pabrik);
		$comb_pabrik = $rs_pabrik->GetMenu2('pabrik', $pabrik, true, 0, true, 'class="textbox" id="pabrik"');

		$sql_otoritas = "SELECT otoritas_d, kode_otoritas_d FROM mst_otoritas_d WHERE is_show is true ORDER BY otoritas_d";
		$rs_otoritas = $base->dbQuery($sql_otoritas);
		$comb_otoritas = $rs_otoritas->GetMenu2('otoritas', $otoritas, true, 0, true, 'class="textbox" id="otoritas"');

		if ($otoritas) {
			$addSQLRak = " AND kode_gk = $otoritas";
		} else {
			$addSQLRak = " AND 1=2";
		}
		$mrpid = $this->get_var('mrpid');
    $sql_rak = "SELECT * FROM (
				SELECT nama_rak, mrpid, 2 AS urutan
				FROM mst_rak_penyimpanan
				WHERE 1=1 $addSQLRak
				UNION ALL
				SELECT 'NON RAK','-1', 1 AS urutan
			) x
			ORDER BY x.urutan, CAST(NULLIF(regexp_replace(x.nama_rak, '[^0-9]', '', 'g'), '') AS numeric), x.nama_rak";
    
    $rs_rak = $base->dbQuery($sql_rak);
		$comb_rak = $rs_rak->GetMenu2('mrpid', $mrpid, true, 0, true, 'class="textbox" id="mrpid"');

		$tpl->assign(array(
			'VMOD'		        => $this->get_var('mod'),
			'CARI'		        => $base->getLang('CARI'),
			'List Pabrik'		=> $base->getLang('List Pabrik'),
			'Nama Ruangan'		=> $base->getLang('Nama Ruangan'),
			'Pilih'		        => $base->getLang('Pilih'),
			'Simpan'		    => $base->getLang('Simpan'),
			'Search Data'		=> $base->getLang('Search Data'),
			'Nama Pabrik'		=> $base->getLang('Nama Pabrik'),
			'Kategori Item'		=> $base->getLang('Kategori Item'),
			'Min Stok'		    => $base->getLang('Min Stok'),
			'Max Stok'		    => $base->getLang('Max Stok'),
			'Minimal Stok'		=> $base->getLang('Minimal Stok'),
			'Nama Obat / Alkes'	=> $base->getLang('Nama Barang'),
			'VKEY_NAME'		    => $name,
			'COMB_KAT'		    => $comb_kate_brg,
			'COMB_PABRIK'		=> $comb_pabrik,
			'COMB_RUANG'		=> $comb_otoritas,
			'COMB_RAK'		=> $comb_rak,
			'MOD_ACT'			=> $mod_action,
			'ACT'		        => '1',
		));

		if ($otoritas != '')
		{
			if ($pabrik != '') $sql_add = " AND a.kode_pabrik = '$pabrik'";

			if ($kate_brg != '') $sql_add .= " AND a.kel_brg = '$kate_brg'";

			if ($mrpid != '') $sql_add .= " AND COALESCE(b.mrpid, -1) = $mrpid";

			$sql = "SELECT a.kode_brg, a.nama_brg, COALESCE(b.stok_min, 0) AS min, COALESCE(b.stok_max, 0) AS max,
						COALESCE(b.buffer, 0) AS buffer, a.kode_gk, b.idmin, b.mrpid, a.mbid, a.kode_satuan, b.locator
					FROM mst_barang a
					LEFT JOIN mst_setup_minimal b ON a.kode_brg = b.kode_brg AND b.kode_gk = $otoritas
					WHERE is_aktif = 't' AND UPPER(a.nama_brg) LIKE UPPER('%$key_name%') $sql_add
					ORDER BY a.nama_brg";
			$rs = $base->dbQuery($sql);

			if ($rs->EOF)
			{
				$tpl->assignDynamic('row', array(
					'VNAME'		=> '',
					'VCHECK'	=> '',
					'VMIN'		=> '',
					'VMAX'		=> '',
					'VSAT'		=> '',
					'VBUFFER'	=> '',
                    'VRAK'      => ''
				));

				$tpl->parseConcatDynamic('row');
			}

            $rs_rak = $base->dbQuery("SELECT nama_rak, mrpid FROM mst_rak_penyimpanan WHERE kode_gk = ".$otoritas);
            $no = 1 * $arr['row'] * 30;
            $id = 0;
			while (!$rs->EOF)
			{
                $rs_rak->movefirst();

                $kode_barang = trim($rs->fields['kode_brg']);
				$no++;

				$tpl->assignDynamic('row', array(
					'VKODE'		=> $kode_barang,
					'VNAME'		=> $rs->fields['nama_brg']."<input type='hidden' value='".$rs->fields['idmin']."' id=\"idmin".$rs->fields['mbid']."\" name=\"idmin".$rs->fields['mbid']."\"><input type='hidden' value='".$rs->fields['kode_brg']."' id=\"kode_brg".$rs->fields['mbid']."\" name=\"kode_brg".$rs->fields['mbid']."\">",
					'VMIN'		=> '<div id="dismin'.$rs->fields['mbid'].'">'.$rs->fields['min']."</div><input type='hidden' value='".$rs->fields['min']."' id=\"min".$rs->fields['mbid']."\" name=\"min".$rs->fields['mbid']."\">",
					'VMAX'		=> '<div id="dismax'.$rs->fields['mbid'].'">'.$rs->fields['max']."</div><input type='hidden' value='".$rs->fields['max']."' id=\"max".$rs->fields['mbid']."\" name=\"max".$rs->fields['mbid']."\">",
					'VCHECK'	=> "<input onClick=\"edit_data('".$rs->fields['mbid']."');\" type=\"checkbox\" id=\"cek[".$rs->fields['mbid']."]\" name=\"cek[".$rs->fields['mbid']."]\" value='".$otoritas."' data-id=".$rs->fields['mbid'].">",
                    'VRAK'      => $rs_rak->getMenu2('mrpid'.$rs->fields['mbid'],$rs->fields['mrpid'],true,false,0,'id="mrpid'.$rs->fields['mbid'].'" onchange="cekUnik('.$rs->fields['mbid'].')"'),
                    'VMBID'     => $rs->fields['mbid'], // add icep 250612
                    'VSAT'     	=> $rs->fields['kode_satuan'], // add icep 250612
                    'VBUFFER'	=> '<div id="disbuffer'.$rs->fields['mbid'].'">'.$rs->fields['buffer']."</div><input type='hidden' value='".$rs->fields['buffer']."' id=\"buffer".$rs->fields['mbid']."\" name=\"buffer".$rs->fields['mbid']."\">",
                    'VID'       => $id++,
                    'locator'	=> '<input type="text" name="locator'.$rs->fields['mbid'].'" id="locator'.$rs->fields['mbid'].'" value="'.$rs->fields['locator'].'" style="width: 88px;" onblur="cekUnik('.$rs->fields['mbid'].')" />',
				));

				$tpl->parseConcatDynamic('row');
				$rs->MoveNext();
			}
		}
		else
		{
			$tpl->assignDynamic('row', array(
				'VKODE'		=> '',
				'VNAME'		=> '',
				'VCHECK'	=> '',
				'VMIN'		=> '',
				'VMAX'		=> '',
				'VSAT'		=> '',
				'VBUFFER'	=> '',
                'VRAK'      => '',
                'locator'	=> ''
			));

			$tpl->parseConcatDynamic('row');
		}

		$this->tpl = $tpl;
	} /*}}}*/

	function sub_farmasi_list_obat_barang_exec($base)/*{{{*/
	{ 
		$cek=$this->get_var('cek'); 
		//$base->db->debug=true;
		$base->db->beginTrans();
		$ok=true; $i=1;
		if($this->get_var('main')=='t' && $this->get_var('act')=='1'){
			foreach($cek as $x =>$val){$i++;
				$min=$this->get_var('min'.$x,0);
				$max=$this->get_var('max'.$x,0);
                $mrpid=$this->get_var('mrpid'.$x,0);
				$idmin=$this->get_var('idmin'.$x);
				if($idmin!=''){
					$sql="Update mst_setup_minimal set stok_min='".$min."',stok_max='".$max."', mrpid=".$mrpid." where idmin='".$idmin."'";
				}
				else{
					$sql="insert into mst_setup_minimal(stok_min,stok_max,kode_gk,kode_brg, mrpid) values('".$min."','".$max."',".$val.",'".$x."',".$mrpid.")";
				}
				$ok=$base->dbQuery($sql);
				if(!$ok){
					$ok=false;
					break;
				}
			}
		}  
		if(!$ok)
		{
			$res['status']='failed';
			$res['message']='Gagal Input Data...??';
			$base->db->rollBackTrans();
		}
		else
		{
			$res['status']='ok';
			$res['message']='Berhasil Input Data...??';
			$base->db->commitTrans();
		}
		echo json_encode($res);
		die();
	}/*}}}*/    

    function sub_farmasi_list_obat_barang_exec_rev ($base) /*{{{*/
	{
		// if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$base->db->BeginTrans();

		$cek = $this->get_var('cek');
		$mod = $this->get_var('mod');
		$ok = true;

		if ($mod == 'apotek_farmasi_min_max_rak')
			$mod_action = 'apotek_farmasi_setup_minimal_stok'; // apotek
		else
			$mod_action = 'farmasi_setup_minimal_stok'; // warehouse

        // add icep, filter jika data tidak ada yg di ceklis
        if ($cek == '')
        {
            die("<script language='javascript'>
            		alert('Tidak ada item yang dipilih !');
            		window.location.replace('?mod=farmasi_setup_minimal_stok');
            	</script>");
        }

		if ($this->get_var('main') == 't' && $this->get_var('act') == '1')
		{
      foreach ($cek as $x =>$val)
      {
        $min = $this->get_var('min'.$x, 0);
        $max = $this->get_var('max'.$x, 0);
        $buffer = $this->get_var('buffer'.$x, 0);
        $mrpid = $this->get_var('mrpid'.$x, 0);
        $idmin = $this->get_var('idmin'.$x);
        $kode_brg = $this->get_var('kode_brg'.$x);
        $locator = $this->get_var('locator'.$x);

        if ($idmin != '')
        {

          if ($mrpid && $locator)
          {
            $cek = $base->dbGetOne("SELECT 'ADA'
                        FROM mst_setup_minimal
                        WHERE kode_gk = $val AND idmin <> $idmin
                          AND mrpid = $mrpid AND locator <> '' AND UPPER(locator) = UPPER('$locator')");

            if ($cek == 'ADA')
            {
              $base->db->RollBackTrans();
              $nama_rak = $base->dbGetOne("SELECT nama_rak FROM mst_rak_penyimpanan WHERE mrpid = $mrpid");
                echo "<script language='javascript'>
                        window.alert('Data locator ".$locator." sudah digunakan pada RAK $nama_rak !');
                        location.replace('?mod=".$mod_action."'); 
                    </script>";

                break;
            }
          }

          $sql = "UPDATE mst_setup_minimal
                  SET stok_min = $min,
                    stok_max = $max,
                    mrpid = $mrpid,
                    buffer = $buffer,
                    locator = '$locator'
                  WHERE idmin = ".$idmin;
        }
        else
        {

          if ($mrpid && $locator)
          {
            $cek = $base->dbGetOne("SELECT 'ADA'
                        FROM mst_setup_minimal
                        WHERE kode_gk = $val --AND UPPER(kode_brg) = UPPER('$kode_brg')
                          AND mrpid = $mrpid AND locator <> '' AND UPPER(locator) = UPPER('$locator')");

            if ($cek == 'ADA')
            {
              $base->db->RollBackTrans();
              $nama_rak = $base->dbGetOne("SELECT nama_rak FROM mst_rak_penyimpanan WHERE mrpid = $mrpid");
                echo "<script language='javascript'>
                        window.alert('Data locator ".$locator." sudah digunakan pada RAK $nama_rak !');
                        location.replace('?mod=".$mod_action."'); 
                    </script>";

                break;
            }
          }

          $sql = "INSERT INTO mst_setup_minimal (stok_min, stok_max, kode_gk, kode_brg, mrpid, buffer, locator)
                  VALUES ($min, $max, $val, '$kode_brg', $mrpid, $buffer, '$locator')";
        }

        $ok = $base->dbQuery($sql);

        if (!$ok)
        {
          $ok = false;
          break;
        }
      }
		}

        if ($base->db->debug)
        {
            $base->db->RollBackTrans();
            die("DEBUG");
        }

		if (!$ok)
		{
			$base->db->RollBackTrans();
            echo "<script language='javascript'>
            		window.alert('Proses Gagal !');
            		location.replace('?mod=".$mod_action."'); 
            	</script>";
		}
		else
		{
			$base->db->CommitTrans();
            echo "<script language='javascript'>
            		window.alert('Proses Berhasil!');
            		location.replace('?mod=".$mod_action."'); 
            	</script>";
		}
	} /*}}}*/ 

	# start add by isal - Penambahan upload / download min max barang
	# adopsi dari RSKB Budha Tzuchi
	# 29 mei 2018
	function sub_updol_minmax($base){
		// if($this->S['userdata']->pid==1) $base->db->debug=true;
		$tpl = $base->_get_tpl('setup_minmax_updol.html');

	    $mode = $this->get_var('mode');
	    $jenis_barang = $this->get_var('jenis_barang');
	    $jenis_gudang = $this->get_var('jenis_gudang');
	    $kate_brg = $this->get_var('kate_brg');
	    $arr_jenis_barang = array();
	    $arr_jenis_barang['f'] = 'Obat / Alkes';
	    $arr_jenis_barang['t'] = 'Logistik';

	    /*-- download : to file xls --*/
		if ($mode == 'download')
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=form_upload_minmax.xls');
			$tpl = $base->_get_tpl('form_upload_minmax.html'); #update cv 070418, posisi min max di tuker

			// CSS. dadan 2006-08-31
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			$tpl->assign('STYLE.CSS', $css);

			$tpl->defineDynamicBlock('row');

			// $sql = "SELECT a.nama_brg, a.kode_brg, a.kode_satuan,a.min_stok,a.max_stok
			// 		FROM mst_barang a
			// 		-- LEFT JOIN mst_barang_ss b ON a.kode_brg = b.kode_brg
			// 		WHERE a.is_aktif = 't' AND a.is_logistik = '$jenis_barang'
			// 		ORDER BY a.nama_brg";

			#update cv 070418, data di samakan dengan sub_farmasi_setup_minimal_stok

			$addsql = "";

			if($kate_brg!='')
			{
				$addsql .= " AND a.kel_brg = '".$kate_brg."'";
			}
			$sql ="SELECT a.nama_brg, a.kode_brg, a.kode_satuan, /*a.min_stok,a.max_stok,c.kode_gk*/
					COALESCE(aa.stok_min,0) AS min_stok, COALESCE(aa.stok_max,0) AS max_stok, COALESCE(aa.buffer,0) AS buffer,c.kode_gk
					, aa.mrpid
			 		FROM mst_barang a
			 		INNER JOIN barang_satuan d ON d.kode_brg = a.kode_brg
					INNER JOIN gl_transdetail c ON c.kode_brg = a.kode_brg
					LEFT JOIN mst_setup_minimal aa ON (aa.kode_brg=a.kode_brg AND aa.kode_gk=c.kode_gk)
			 		WHERE a.is_aktif = 't' AND a.is_logistik = '$jenis_barang'
			 		AND c.kode_brg IS NOT NULL 
					AND c.kode_gk IS NOT NULL 
					AND c.vol IS NOT NULL  
					AND c.vol != 0
					AND c.reff_date IS NOT NULL 
					AND c.kode_satuan IS NOT NULL
					AND c.gttid IS NOT NULL
					and C.kode_gk = $jenis_gudang
					{$addsql}
					/*GROUP BY a.nama_brg, a.kode_brg, a.kode_satuan,a.min_stok,a.max_stok,c.kode_gk*/
					GROUP BY a.nama_brg, a.kode_brg, a.kode_satuan,c.kode_gk,COALESCE(aa.stok_min,0),COALESCE(aa.stok_max,0),COALESCE(aa.buffer,0)
					, aa.mrpid
			 		ORDER BY a.nama_brg";
			$rs = $base->dbQuery($sql);

			if ($rs->EOF)
    			$tpl->assign('row', '<tr><td align="center" colspan="8">Data Tidak Ditemukan</td></tr>');

	    	$no = 1;
	    	while (!$rs->EOF) {
	      		$tpl->assignDynamic('row', array(
					'VNO'   		=> $no++,
					'VKODE_BRG'     => $rs->fields['kode_brg'],
					'VNAMA_BRG'     => $rs->fields['nama_brg'],
					'VKODE_SAT'     => $rs->fields['kode_satuan'],
					'VMAX' 		=> $rs->fields['max_stok'],
					// 'VROP' 		=> $rs->fields['rop'],
					'VMIN' 		=> $rs->fields['min_stok'],
					'VBUFFER' 		=> $rs->fields['buffer'],
					'VGUDANG'   => $rs->fields['kode_gk'],
					'VRAK_PENYIMPANAN'   => $rs->fields['mrpid'],
	        	));

	        	$tpl->parseConcatDynamic('row');
	      		$rs->MoveNext();
	    	}
		} elseif ($mode == 'upload') {
			// if ($this->S['userdata']->pid == 1) $base->db->debug = true;

			loadClass('Spreadsheet_Excel_Reader');
			$xls = new Spreadsheet_Excel_Reader;
			$xls->read($_FILES['file']['tmp_name']);
			$data = $xls->sheets[0]['cells'];
			$remove_header = true;
			$auto_exit = false;
			$proses = false;
			$msgerror = '';
			$recbrg = '';
			$ok	= true;
			$userid = $this->S['userdata']->pid;
			$base->db->BeginTrans();

			foreach ($data as $key => $row) {
				if (!$ok) break;

				#echo "key=$key #kode_brg=".$row[2]." #stok_max=".$row[5]." #stok_min=".$row[6]." #kode_gk=".$row[7]."<br>";
				#if ($key > 2) {
				if ($key > 1) { #update cv 070418 key  itu header nya, data dimulai dari key 2
					if ($row[2] <> '' || $row[4] <> '') {
						$record = array();
						$record['kode_brg'] = $row[2] ? $row[2] : 'NULL';
						$record['kode_satuan'] = $row[4] ? $row[4] : 'NULL';
						/*$record['stok_max'] = $row[5] ? $row[5] : 'NULL';
						$record['stok_min'] = $row[6] ? $row[6] : 'NULL';*/
						#update cv 070418 posisi min max dituker
						$record['stok_min'] = $row[5] ? $row[5] : 'NULL';
						// $record['stok_min_real'] = $row[6] ? $row[6] : 'NULL'; #tambah kolom rop - isal
						$record['stok_max'] = $row[6] ? $row[6] : 'NULL';
						$record['buffer'] = $row[7] ? $row[7] : 'NULL';
						$record['kode_gk'] = $row[8] ? $row[8] : 'NULL';
						$record['mrpid'] = $row[9] ? $row[9] : 'NULL';


						$sql = "SELECT * FROM mst_setup_minimal WHERE kode_brg = '".$record['kode_brg']."' AND kode_gk = ".$record['kode_gk'];
						$rs = $base->dbQuery($sql);

						

						if ($rs->fields['kode_brg'] != '') {
							/*$record['stok_max'] = $row[5] ? $row[5] : 'NULL';
							$record['stok_min'] = $row[6] ? $row[6] : 'NULL';*/
							#update cv 070418 posisi min max dituker
							$record['stok_min'] = $row[5] ? $row[5] : 'NULL';
							// $record['stok_min_real'] = $row[6] ? $row[6] : 'NULL'; #tambah kolom rop - isal
							$record['stok_max'] = $row[6] ? $row[6] : 'NULL';
							$record['buffer'] = $row[7] ? $row[7] : 'NULL';
							$record['kode_gk'] = $row[8] ? $row[8] : 'NULL';
							$record['mrpid'] = $row[9] ? $row[9] : 'NULL';
			        		$record['modify_id'] = $userid;
			        		$record['modify_time'] = 'NOW()';

			        		/*$newsql = $base->db->GetUpdateSQL($rs, $record);
			        		$ok = $base->dbQuery($newsql);*/

			        		#update jika nilainya berbeda saja
			        		//if($rs->fields['stok_max'] != $row[6] && $rs->fields['stok_min'] != $row[5] && $rs->fields['buffer'] != $row[7]){
			        			$newsql = $base->db->GetUpdateSQL($rs, $record);
			        			$ok = $base->dbQuery($newsql);
			        		//}

			        		/*if ($ok) {
			        			echo "UPDATE ".$rs->fields['kode_brg']." OK <br>";
			        		}else{
			        			echo "UPDATE ".$rs->fields['kode_brg']." FAILED!!! (max=".$row[5]." min=".$row[6]." kode_gk=".$row[7]." )<br>";
			        		}*/

			        	// 	if ($ok) {
				        // 		$newsql = "INSERT INTO mst_barang_history SELECT *, $userid, NOW() FROM mst_barang WHERE kode_brg = '".$record['kode_brg']."'";
						      //   $ok = $base->dbQuery($newsql);
				      		// }
			      		} else {
			      			// $record['eoq_first'] = $eoq;
			        		$record['input_by'] = $record['create_id'] = $record['modify_id'] = $userid;

					        $newsql = $base->db->GetInsertSQL($rs, $record);
					        $ok = $base->dbQuery($newsql);
			       		}
					}
				}
			}

			if ($base->db->debug) {
				$base->db->rollBackTrans();
				die('DEBUG');
			}

			if ($ok) {
				$base->db->CommitTrans();
				die("<script>
						alert('Upload Berhasil');
						window.close();
						window.opener.location.reload();
					</script>");
			} else {
				$base->db->RollBackTrans();
				die("<script>
						alert('Upload Gagal');
						window.location.replace('?mod=farmasi_setup_nh&cmd=updol_minmax&".MYSID."');
					</script>");
			}
		}

    	$sqljb = "SELECT 'ALL' AS name, '' AS id UNION
    			SELECT 'Obat / Alkes' AS name, 'f' AS id UNION
    			SELECT 'Logistik' AS name, 't' AS id
    			ORDER BY name";
    	$rsjb = $base->dbQuery($sqljb);

    	$rsgb = $base->dbQuery("SELECT otoritas_d,kode_otoritas_d FROM mst_otoritas_d ORDER BY otoritas_d");

    	$sql_kate_brg = "SELECT kel_brg, kel_brg FROM mst_kel_brg ORDER BY kel_brg";
		$rs_kate_brg = $base->dbQuery($sql_kate_brg);
		$comb_kate_brg = $rs_kate_brg->GetMenu2('kate_brg', $kate_brg, ":ALL", 0, true, 'class="textbox" id="kate_brg"');

	    $tpl->assign(array(
	      	'TITLE'			=> $base->getLang('Upload / Download Min/Max Stock'),
	      	'CBKB'			=> $comb_kate_brg,
	      	'CBJB'			=> $rsjb->getMenu2('jenis_barang', $jenis_barang, false, false, 0, 'class="textbox" id="jenis_barang"'),
	      	'CBGB'			=> $rsgb->getMenu2('jenis_gudang', $jenis_gudang, false, false, 0, 'class="textbox" id="jenis_gudang"'),
	      	'KEB_BRG'		=> $base->getLang('Kebutuhan Barang Per Tahun'),
	      	'COST_PESAN'	=> $base->getLang('Biaya Pemesanan Per Sekali Pesan'),
	      	'COST_SAVE'		=> $base->getLang('Biaya Penyimpanan Baran Per Unit'),
	      	'SID'			=> MYSID,
	    ));

	    $this->tpl = $tpl;
	}
	# end add by isal - Penambahan upload / download min max barang
}

?>
