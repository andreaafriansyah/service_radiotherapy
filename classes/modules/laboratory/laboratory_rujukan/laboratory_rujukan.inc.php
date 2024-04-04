<?php
/**
 * Zuly <zuli@terakorp.com>
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class laboratory_rujukan extends laboratory
{
	function laboratory(&$base,$submenu="")/*{{{*/
	{
    if (!defined("BASE_LOADED")) die("laboratorium: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("laboratorium: no submenu '$submenu' function");
    return $this;
	}/*}}}*/
	
	//original from farmasi obat/alkes
	//parameter rujukan lab sama sepert obat alkes agar bisa dibuat PO
	function sub_laboratory_list_param_rujukan($base) /*{{{*/
	{
        $_SESSION["datax"] = ""; 
        unset($_SESSION["datax"]);
        
        $_SESSION["deleted"] = ""; 
        unset($_SESSION["deleted"]);
		
		if ($this->get_var('xls') == 'yes')
        {
	      $tpl = $base->_get_tpl('laboratory_list_param_rujukan_print.html');
		  $tpl->defineDynamicBlock(array('row','xlshide'));
		  $tpl->Assign('xlshide','');
		  header('content-type: application/vnd.ms-excel');
		  header('Content-Disposition: attachment; filename=master_lab_rujukan.xls');
	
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
			$tpl = $base->_get_tpl('laboratory_list_param_rujukan.html');
			$tpl->defineDynamicBlock('row');
		 }
		 
		$sqladdme="";
		$key_name=$this->get_var('key_name');
		$gol=$this->get_var('gol');
		$is_log=$this->get_var('is_log');
		$sqladd='';
		$comb_gol= "";
		
        $tpl->assign(array(
			'CARI'		           => $base->getLang('  CARI  '),
			'DATA PARAM' 		   => $base->getLang('DATA PEMERIKSAAN RUJUKAN'),
			'Obat dan Barang'	   => $ae_bt,
			'Nama Obat/Alkes'	   => $base->getLang('NAMA PEMERIKSAAN'),
			'Kode'		           => $base->getLang('Kode'),
			'Satuan'		       => $base->getLang('Satuan'),
            'Material Group'       => $base->getLang('Material Group'),
            'Komoditi'             => $base->getLang('Komoditi'),
			'Harga Standar'		   => $base->getLang('Harga'),
			'Principal'		       => $base->getLang('Principal'),
			'harga_jual'		   => $base->getLang('Harga Jual IP/OP (group standar)'),
			'Nama'		           => $base->getLang('Key Search'),
			'LOG'		           => $is_log,
			'TAMBAH'		       => $base->getLang('TAMBAH'),
			'Golongan Barang'	   => $base->getLang('Golongan Barang'),
			'Kode Golongan'		   => $base->getLang('Kode Golongan'),	 
			'VKEY'		           => $key_name,
			'VGOL'		           => $comb_gol,
			'USERINPUT'		       => $base->getLang('User Input'),
			'USERUPDATE'		   => $base->getLang('User Edit'),
			'SID'				   => MYSID,
		));
        
        $sql_add  = "";
		$sql_add2 = "";
        
        if($gol!="")
			$sql_add=" AND a.kode_golbrg='".$gol."'";
        
        if($key_name!="")    
		    $sql_add2 = " AND upper(a.kode_brg||a.nama_brg) LIKE upper('%".$key_name."%') ";
			//$sql_add2 = " AND (upper(a.nama_brg) LIKE upper('%".$key_name."%') OR upper(trim(a.kode_brg)) LIKE upper('%".$key_name."%') )";
			
        
        $sql = "SELECT a.kode_brg,a.nama_brg, a.kode_golbrg,a.hna, a.is_aktif,g.selling,h.name_real as userinput,i.name_real as useredit,a.create_time,a.modify_time
                FROM mst_barang a
				LEFT JOIN mst_harga_perusahaan g ON(a.kode_brg=g.kode_brg and g.fgid=1 and hcid=0)
				LEFT JOIN person h ON a.create_id=h.pid
				LEFT JOIN person i ON a.modify_id=i.pid
			    WHERE 1=1 and a.is_aktif=true $sqladdme $sql_add2 $sql_add AND a.kel_brg='PEMERIKSAAN LAB KE LUAR'
			    ORDER BY a.nama_brg";
		//$this->myPrint_r($sql);
		//$rs  = $base->dbQuery($sql);
		
		if(!empty($this->P))	$arr=$this->P;
		else if(!empty($this->Q))	$arr=$this->Q;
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
		while(!$rs->EOF)
		{
			$fungsi="<img border='0' src='images/icns/edit.gif' style='cursor: pointer;' onClick=\"confirm_fungtion('?is_log=".$is_log."&mod=laboratory_setup_rujukan&cmd=laboratory_add_param_rujukan&is_lab=t&id=".$rs->fields['kode_brg']."&act=2','2');\">";
			$fungsi.=" &nbsp;<img border='0' src='images/icns/delete.gif' style='cursor: pointer;' onClick=\"removeObat('".$rs->fields['kode_brg']."','".$rs->fields['nama_brg']."');\">";
            //$fungsi.=" &nbsp;<img border='0' src='images/icns/delete.gif' style='cursor: pointer;' onClick='if(confirm(\"Hapus?\")) { window.location.replace(\"?mod=laboratory&cmd=remove_param_rujukan&is_lab=t&kode_brg=".$rs->fields['kode_brg']."\"); }'>";
			//$fungsi.=" &nbsp;<img border='0' src='images/icon/documents.gif' style='cursor: pointer;' onClick=\"NewWindow('popupW.php?mod=farmasi_edit_satuan_default&kode_brg=".$rs->fields['kode_brg']."&act=addedit','Pilih_Satuan', 400, 430,'yes');return false;\">";
			
			$no++;
			

            if($rs->fields['is_aktif']=='f')
                $tpl->assignDynamic('row',array('VLEGEND'=>"style='color: red;'"));
            else
                $tpl->assignDynamic('row',array('VLEGEND'=>""));
    		$hrg1=($this->get_var('xls') == 'yes')? $rs->fields['hna']:$this->format_money($base,$rs->fields['hna']);
			$hrg2=($this->get_var('xls') == 'yes')? $rs->fields['selling']:$this->format_money($base,$rs->fields['selling']);
			
			$tpl->assignDynamic('row',array(
				'VNO'		=> $no,
				'VKODE'		=> $rs->fields['kode_brg'],
				'VNAME'		=> $rs->fields['nama_brg'],
				//'VGOL'	=> $rs->fields['kode_golbrg'],
				'VHARGAS'	=> $hrg1,
				'VJUAL'	=> $hrg2,
				'VUSERINPUT'=> $rs->fields['userinput'].' ['.$rs->fields['create_time'].']',
				'VUSERUPDATE'=> $rs->fields['useredit'].' ['.$rs->fields['modify_time'].']',
				'FUNGSI'	=> $fungsi,
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}
		$this->tpl = $tpl;
	} /*}}}*/
	
	function sub_cek_barang_rujukan($base) /*{{{*/
	{
	   $id = $this->get_var('id');
       $data=$base->dbGetOne("SELECT kode_brg FROM gl_transdetail WHERE kode_brg='".$id."'");
       //if($data)
            //die("$data");
       die ($data);
	}/*}}}*/
	
	function sub_remove_param_rujukan($base)
	{
		#$base->db->debug = true;
		$id = $this->get_var('kode_brg');
		
		$base->db->beginTrans();
        $base->dbquery($this->lock_sql);
	    $ok=false;
                
		$rs=$base->dbGetOne("SELECT kode_brg FROM gl_transdetail WHERE kode_brg='".$id."'");
            
		if($rs=='') 
               $ok=true;
        
		$mbhid=$base->dbgetOne("select nextval('mst_barang_history_mbhid_seq'::regclass) as kode ");
		if($ok){	
			$ok=$base->dbQuery("INSERT INTO mst_barang_history SELECT *,'OLD',".$mbhid.",'".$_SESSION['userdata']->pid."' FROM mst_barang where kode_brg='".$id."'");
		}
		
		if($ok){
				$ok=$base->dbQuery("DELETE FROM barang_satuan WHERE TRIM(kode_brg)=TRIM('$id')");
		}
        
		if($ok)
                $ok=$base->dbQuery("DELETE FROM mst_harga_perusahaan WHERE TRIM(kode_brg)=TRIM('{$id}')");
                
		if($ok) 
				$ok=$base->dbQuery("DELETE FROM mst_barang WHERE TRIM(kode_brg)=TRIM('$id')");
		if(!$ok)
		{
			$base->db->rollBackTrans();
			die('gagal');
		}
		else
		{
			$base->db->commitTrans();
			//die('sukses');
			die("<script language='javascript'>window.alert('Data Berhasil Dihapus');window.location.replace('?mod=laboratory_setup_rujukan&cmd=laboratory_list_param_rujukan&is_log=".$is_log."&is_lab=t&".MYSID."');</script>");
			/*echo"<script language='javascript'>window.alert('Data Berhasil Dihapus');window.location.replace('?mod=farmasi_list_obat_barang&is_log=".$is_log."'); </script>";*/
		}
		
		die("<script>window.location.replace('?mod=laboratory_setup_rujukan&cmd=laboratory_list_param_rujukan&is_log=".$is_log."&is_lab=t&".MYSID."');</script>");
		exit;
	}
	
	function sub_laboratory_add_param_rujukan($base) /*{{{*/
	{
	   //echo count($_SESSION["datax"]);
       //print_r($_SESSION["deleted"]);
		#$base->db->debug = true;
		$id=$this->get_var('id');
		$is_log=$this->get_var('is_log','f');
		
		$tpl = $base->_get_tpl('laboratory_add_param_rujukan.html');
		$tpl->defineDynamicBlock('row');
        
		$def_kd_principal = $base->dbGetOne("SELECT kode_pabrik FROM mst_pabrik where kode_pabrik='XX'");
		$def_nm_principal = $base->dbGetOne("SELECT nama_pabrik FROM mst_pabrik where kode_pabrik='".$def_kd_principal."'");
		$kate_brg     = $this->get_var('kate_brg');
		$dosis        = $this->get_var('dosis');
		$signa        = $this->get_var('signa');
		$signa_tamb   = $this->get_var('signa_tamb');
		$expire       = $this->get_var('expire');
		$peringatan   = $this->get_var('peringatan');
		$kd_brg       = trim($this->get_var('kd_brg'));
		$default_lama = $this->get_var('default_lama');
		$nm_brg       = $this->get_var('nm_brg');
		$hrg_dsr      = $this->get_var('hrg_dsr2',0);
        $hrg_dsr2     = $this->get_var('hrg_dsr',0);
		$hrg_bli      = $this->get_var('hrg_bli',0);
		$hrg_stndr    = $this->get_var('hrg_stndr',10);
		$hrg_stndr2   = $this->get_var('hrg_stndr2',0);
		$ppn_ri       = $this->get_var('ppn_ri',0); 
		$ppn_ri2      = $this->get_var('ppn_ri2',0); 
		$ppn_rj       = $this->get_var('ppn_rj',0); 
		$ppn_rj2      = $this->get_var('ppn_rj2',0); 
		$mrgn_op      = $this->get_var('mrgn_op',0);
		$mrgn_op2     = $this->get_var('mrgn_op2',0);
		$mrgn_ip      = $this->get_var('mrgn_ip',0);
		$mrgn_ip2     = $this->get_var('mrgn_ip2',0);
		$avg_hrg      = $this->get_var('avg_hrg',0);
		$stok_min     = $this->get_var('stok_min',0);
		$reorder_level= $this->get_var('reorder_level',0);
		$ket          = $this->get_var('ket');
		$komp         = $this->get_var('komp');
		$cls_type     = $this->get_var('cls_type');
		$aktif        = $this->get_var('aktif');
		$indikasi     = $this->get_var('indikasi');
        $kd_principal = $this->get_var('kd_principal',$def_kd_principal);
		$nm_principal = $this->get_var('nm_principal',$def_nm_principal);
		$lokasi       = $this->get_var('lokasi',0);
        $mat_group    = $this->get_var('mat_group');
		$gol          = $this->get_var('gol');
		$act          = $this->get_var('act');
		$satuan       = $this->get_var('satuan');
		$default      = $this->get_var('default');  
        $askes        = ($this->get_var('askes')!='t')?"f":$this->get_var('askes');
        
		//pengecekan nilai jika eksekusi unutk edit data
		//-----------------------start---------------------
			if($this->get_var('main')!='t'  && $id!="")
			{ 
				$tpl->assign(array(
					'KODE' => '',
					'LASTCODE' => '',
				));
				
				$sqlEdit="SELECT a.*,rtrim(a.kode_satuan) as kode_satuan, b.margin_persen 
                          FROM mst_barang a
                          LEFT JOIN mst_harga_perusahaan b ON(a.kode_brg=b.kode_brg AND b.fgid=1 AND b.hcid=0)
                          WHERE a.kode_brg='".$id."'";
				
                $data_barang   = $base->dbQuery($sqlEdit);
				$hrg_bli       = $data_barang->fields['harga_beli'];
				$lokasi        = $data_barang->fields['kode_lokasi'];
                $mat_group     = $data_barang->fields['kode_benbrg'];
				$kd_principal  = $data_barang->fields['kode_pabrik'];
				$default       = $data_barang->fields['kode_satuan'];
				$gol           = $data_barang->fields['kode_golbrg'];
				$kate_brg      = $data_barang->fields['kel_brg'];
				$nm_brg        = $data_barang->fields['nama_brg'];
				$hrg_dsr       = $data_barang->fields['harga_dasar_old'];
                $hrg_dsr2      = $data_barang->fields['harga_dasar'];
				$ket           = $data_barang->fields['ketbrg'];
				$stok_min      = $data_barang->fields['min_stok'];
				$komp          = $data_barang->fields['komposisi'];
                $indikasi      = $data_barang->fields['no_batch'];
				$kd_brg        = $data_barang->fields['kode_brg'];
				$reorder_level = $data_barang->fields['level'];
				$hrg_stndr     = $data_barang->fields['persenhna'];
				$signa         = $data_barang->fields['signa'];
				$signa_tamb    = $data_barang->fields['signa_tambahan'];
				$dosis         = $data_barang->fields['dosis'];
				$expire        = $data_barang->fields['expire'];
				$peringatan    = $data_barang->fields['peringatan'];
				$ppn_rj        = $data_barang->fields['persenop']; 
				$ppn_ri        = $data_barang->fields['persenip']; 
				$mrgn_op       = $data_barang->fields['margin_persen']; //diambil dari mst_harga_perusahaan
				$mrgn_ip       = $data_barang->fields['marginip'];
				$mrgn_op2      = $data_barang->fields['sellingop'];
				$mrgn_ip2      = $data_barang->fields['sellingip']; 
				$aktif         = $data_barang->fields['is_aktif'];
                $centang       = ($data_barang->fields['is_askes']=='t')?"checked='checked'":""; 
                $askes         = ($data_barang->fields['is_askes']!='t')?"f":$data_barang->fields['is_askes']; 
				$cls_type      = $data_barang->fields['moving'];
				$avg_hrg       = $data_barang->fields['hargaratarata'];
				$nm_principal  = $base->dbGetOne("SELECT nama_pabrik FROM mst_pabrik where kode_pabrik='".$kd_principal."'");//mencari nama pabrik
				
				$hrg_stndr2    = $data_barang->fields['hrg_stndr2'];
				$ppn_ri2       = $data_barang->fields['ppn_ri2']; 
				$ppn_rj2       = $data_barang->fields['ppn_rj2']; 
				$satuan        = $data_barang->fields['satuan'];
				
                $sqlsat="SELECT rtrim(kode_satuan) AS kode_satuan,isikecil, is_aktif FROM barang_satuan WHERE kode_brg='".$id."' ORDER BY bsid";
				$sat=$base->dbQuery($sqlsat);
				$i=0;
                if(!$_SESSION["datax"])
                {
                    $_SESSION["deleted"] = ""; 
                    unset($_SESSION["deleted"]);
                    
    				while(!$sat->EOF){
    					$i++;    					                        
                        
                        $_SESSION["datax"][$i]["kode_satuan"] = $sat->fields['kode_satuan'];
                        $_SESSION["datax"][$i]["isikecil"] = $sat->fields['isikecil'];
                        $_SESSION["datax"][$i]["is_aktif"] = $sat->fields['is_aktif'];
    					
                        $satuan[$i][0] = $_SESSION["datax"][$i]["kode_satuan"];
    					$satuan[$i][1] = $_SESSION["datax"][$i]["isikecil"];
                        $satuan[$i][2] = $_SESSION["datax"][$i]["is_aktif"];
                        
                        //echo $_SESSION["datax"][$i]["kode_satuan"];
                        
                        $sat->movenext();
    				}                    
                }
                else
                {
                    for($j=1; $j<=count($_SESSION["datax"]); $j++)
                    {
                        $i++;
                        
                        $satuan[$j][0]=$_SESSION["datax"][$j]['kode_satuan'];
    					$satuan[$j][1]=$_SESSION["datax"][$j]['isikecil'];
                        $satuan[$j][2]=$_SESSION["datax"][$j]['is_aktif'];
                    }
                } 
				$g=0;
                //echo count($_SESSION["datax"]);
                $xx=0;
				foreach($_SESSION["datax"] as $x => $st){ 
				    $xx++;    
					if($st['kode_satuan']==$data_barang->fields['kode_satuan']){
						$def='t';
					}
					else $def='f';
					$tpl->assignDynamic('row',array(
						'NAME' =>$data_barang->fields['kode_satuan'],
						'KODE' => $st['kode_satuan'],
						'KECIL' => $st['isikecil'],
						'DEFAULT' => $def,
                        'IS_AKTIF' => $st['is_aktif'],
						'NO' => $g,
						));
					$tpl->parseConcatDynamic('row');
					$g++;
				}
			}
			else{
			
				$tpl->assign(array(
						'KODE' => '',
						'LASTCODE' => '',
					));
				
				
				$tpl->assign('row','');
			}
		//-----------------------end---------------------
		
		
		// add
		//--------------------start add-----------------------------------------
		if($this->get_var('main')=='t'  && $this->get_var('act')=='1'){
		     if ($kate_brg == "" ){
		          $msg_alert=" Kelompok Barang Tidak Boleh Kosong !!!";
		          $focus='kate_brg';
		      }
		      else If ($nm_brg == "" ){
		         $msg_alert="Nama Barang Tidak Boleh Kosong !!!";
		         $focus='nm_brg';
		      }
		      else If (trim($hrg_bli) == "" ){
		         $msg_alert="Harga Beli Tidak Boleh Kosong !!!";
		         $focus='hrg_dsr';
		      }
			  
		      else If ($default == "" ){
		         $msg_alert="Satuan Barang Masih Kosong !!!";
		         $focus='sat_brg';
		      }
		      else{
		       	 $msg_alert="";
		         $focus='';
			}
		      
			// print_r($this->P);
			 // Cem Kasteb rarang
			  $kodebrglama=$base->dbGetone("select kode_brg from mst_barang where kode_brg='{$kd_brg}'");
			  if ($kodebrglama!='')
			  {
				 	$_SESSION["datax"] = ""; 
	                unset($_SESSION["datax"]);
			  		echo"<script language='javascript'>window.alert('Kode Barang : ".$kd_brg." Sudah ada  !!!');window.location.replace('?act=1&id=".$id."&mod=laboratory_setup_rujukan&cmd=laboratory_list_param_rujukan&is_log=".$is_log."');</script>";
			  }
			  
		      if($msg_alert=="" && $focus==""){
		      	$base->db->beginTrans();
				$ok=true;
				
				$new_kode_barang=$kd_brg;
				
		      	 $sql="
		      	 	 INSERT INTO 
			      	 mst_barang(kode_brg,kode_benbrg,kode_lokasi,kode_pabrik,kode_satuan,kode_golbrg,kel_brg,
			      	 nama_brg,harga_dasar,ketbrg,harga_jual,min_stok,harga_askes,harga_dasar_old,harga_jual_old,
			      	 komposisi,no_batch, create_id,modify_id,
					 persen,persen_jaminan,persenhna,hna,
			      	 dosis,expire,peringatan,
			      	 hargaratarata,persenop,persenip,marginop,marginip,
			      	 sellingop,sellingip,minfm,discount,is_aktif,is_askes,harga_beli,is_logistik) VALUES 
			      	 ('".$new_kode_barang."','".$mat_group."','".$lokasi."','".$kd_principal."','".$default."','".$gol."','".$kate_brg."',
			      	 '".$nm_brg."',".$hrg_dsr.",'".$ket."',0,'".$stok_min."',0,".$hrg_dsr.",0,
			      	 '".$komp."','".$indikasi."','".$_SESSION['userdata']->pid."','".$_SESSION['userdata']->pid."',
			      	  0,0,".$hrg_stndr.",".$hrg_stndr2.",
			      	 '".$dosis."','".$expire."','".$peringatan."',
			      	 0,".$ppn_rj.",".$ppn_ri.",".$mrgn_op.",".$mrgn_ip.",
			      	 ".$mrgn_op2.",".$mrgn_ip2.",0,0,'t','".$askes."',".$hrg_bli.",'".$is_log."')";
				$ok=$base->dbQuery($sql);
				//print_r($ok);
				//die();
				
			if($ok)
				{
					$i=1;
					foreach($satuan as $x => $sat)
					{
						if($sat[1]=="")$sat[1]=1;
                        if($sat[2]=="")$sat[2]="f";
						$sql2="insert into barang_satuan(no_item,kode_brg,kode_satuan,isikecil, is_aktif) values(".$i++.",'".$new_kode_barang."','".$sat[0]."','".$sat[1]."','".$sat[2]."')";
						//echo($sql2."<br>");
						$ok=$base->dbQuery($sql2);
						if(!$ok) 
						{
							$ok=false;
							break; 
						}
					}
				}
			/*else
			{
				die('Salah Mang');}*/

            $margin_rp = $mrgn_op2 - $ppn_rj2;
          
            
			if($base->db->debug == true)
			{
				$base->db->rollBackTrans();
				die('DEBUG');
			}
			//die();
			if(!$ok)
			{
				$base->db->rollBackTrans();
				echo"<script language='javascript'>window.alert('Gagal Menyimpan Data  !!!');window.location.replace('?act=2&id=".$id."&mod=laboratory_setup_rujukan&cmd=laboratory_add_param_rujukan&is_log=".$is_log."');</script>";
			}
			else
			{
			    //$base->db->rollBackTrans();
				$base->db->commitTrans();
                $_SESSION["datax"] = ""; 
                unset($_SESSION["datax"]);
                
                $_SESSION["deleted"] = ""; 
                unset($_SESSION["deleted"]);
                
                echo"<script language='javascript'>
                         window.alert('Data Berhasil Disimpan');
                         window.location.replace('?mod=laboratory_setup_rujukan&cmd=laboratory_list_param_rujukan&".MYSID."');
                     </script>";
			}
		      }
		      else
		      {
			echo"<script language='javascript'>window.alert('".$msg_alert."');
                      window.location.replace('?act=2&id=".$id."&mod=laboratory_setup_rujukan&cmd=laboratory_add_param_rujukan&is_log=".$is_log."'); 
                 </script>";
		      }
		}
		//--------------------end add-----------------------------------------
		//edit data
		//--------------------start edit-----------------------------------------
		if($this->get_var('main')=='t' && $this->get_var('act')=='2'){
			if ($kate_brg == "" ){
		          $msg_alert=" Kategori Tidak Boleh Kosong !!!";
		          $focus='kate_brg';
		      }
		      else If ($nm_brg == "" ){
		         $msg_alert="Nama Pemeriksaan Tidak Boleh Kosong !!!";
		         $focus='nm_brg';
		      }
		      else If (trim($hrg_bli) == "" ){
		         $msg_alert="Harga Tidak Boleh Kosong !!!!";
		         $focus='hrg_dsr';
		      }
		      else If ($gol == "" ){
		         $msg_alert="Golongan Tidak Boleh Kosong !!!";
		         $focus='gol';
		      }
              /*
		      else If ($lokasi == "" ){
		         $msg_alert="Lokasi Barang Masih Kosong !!!";
		         $focus='lokasi';
		      }
              */
		      else If ($default == "" ){
		         $msg_alert="Satuan Barang Masih Kosong !!!";
		         $focus='sat_brg';
		      }
		      /*else If ($stok_min == "" ){
		         $msg_alert="Stok Minimal Tidak Boleh Kosong !!!";
		         $focus='stok_min';
		      }*/
		      else{
		       	 $msg_alert="";
		         $focus='';
			}
		      
		    if($msg_alert=="" && $focus=="")
            {
		      	$base->db->beginTrans();
                $base->dbquery($this->lock_sql);
			$ok=true;
			$base->debug=true;
			
			//cek ke gl_transdetail where kode_brg= and kode_satuan limit 1
			//cek apakah nilai defaulnya berubah...
			$lama=$this->get_var('lama');
			
			$sql_cek = "
						select DISTINCT * from
						( 
						 	SELECT DISTINCT a.kode_satuan,b.kode_brg,b.kode_satuan as default 
                        	FROM gl_transdetail a
                            JOIN mst_barang b ON (a.kode_brg=b.kode_brg AND b.is_aktif=true)
				        	WHERE a.kode_brg='{$id}' 
                        	AND a.kode_satuan IS NOT NULL AND a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL AND a.reff_date IS NOT NULL 
							UNION ALL
							SELECT DISTINCT a.kode_satuan,b.kode_brg,b.kode_satuan as default 
                        	FROM  spb_gudang_besar_d a
                            JOIN mst_barang b ON (a.kode_brg=b.kode_brg AND b.is_aktif=true)
				        	WHERE a.kode_brg='{$id}' 
							UNION ALL
							SELECT DISTINCT a.kode_satuan,b.kode_brg,b.kode_satuan as default 
                        	FROM  spb_gudang_kecil_d a
                            JOIN mst_barang b ON (a.kode_brg=b.kode_brg AND b.is_aktif=true)
				        	WHERE a.kode_brg='{$id}' 
							
						) aa
						";
            $rs_cek = $base->dbquery($sql_cek);            
            
            while (!$rs_cek->EOF)
            {
                $satuan_barang[] = trim($rs_cek->fields["kode_satuan"]);
                $satuan_default[] = trim($rs_cek->fields["default"]);

                $rs_cek->MoveNext();
            }
            
            $sql_cek2 = "SELECT * FROM barang_satuan
                         WHERE kode_brg='{$id}'";
            $rs_cek2 = $base->dbquery($sql_cek2);   
            
            while (!$rs_cek2->EOF)
            {  
                $satuan_kode[] = trim($rs_cek2->fields["kode_satuan"]);
                $satuan_isi[] = trim($rs_cek2->fields["isikecil"]); 
                
                $rs_cek2->MoveNext();
            }
            
            $err_default = false;
            
            for ($count1=0; $count1<count($satuan_kode); $count1++)
            {
                for ($count2=0; $count2<count($satuan_barang); $count2++)
                {
                    if ($satuan_kode[$count1] == $satuan_barang[$count2])
                    {
                        for ($count3=1; $count3<=count($_SESSION["deleted"]); $count3++)
                        {
                            //echo($satuan_kode[$count1]."+".$_SESSION["deleted"][$count3]."--");
                            
                            if ($satuan_kode[$count1] == $_SESSION["deleted"][$count3]["kode"])
                            {                                                             
                                                                
                                $ok = false;     
                                
                                $errmsg .= "Satuan ".$satuan_kode[$count1]." pada barang {$id} tidak bisa dihapus  !!!\\n";                            				                
                            }
                        }
                        
                        foreach($satuan as $x => $sat)
                        {
                            if (trim($sat[0])==$satuan_kode[$count1])
                            {
                                if (trim($sat[1])!=$satuan_isi[$count1])
                                {
                                    $ok = false; 
                                    $errmsg .= "Isi satuan ".$sat[0]." tidak bisa diganti\\n";
                                }
                            }
                        }
                        
                        if (($default!=$satuan_default[$count2]) && !$err_default)
                        {
                            $ok=false;
                            $err_default=true;
                            $errmsg .= "Satuan default tidak bisa diganti\\n";
                        }
                    }
                }
            }
            
            if (!$ok)
            {
                $_SESSION["datax"] = ""; 
                unset($_SESSION["datax"]);
                
                $_SESSION["deleted"] = ""; 
                unset($_SESSION["deleted"]);
                
                $base->db->rollBackTrans();
                die("<script language='javascript'>window.alert('".$errmsg."');window.location.replace('".$_SERVER["HTTP_REFERER"]."');</script>");                
            }
            
            /////END:CEK////////////////
            
			if($ok){
				$SQLdelSat="DELETE FROM barang_satuan WHERE kode_brg='".$id."'";
				$ok=$base->dbQuery($SQLdelSat);
			}
			
			// insert into mst_barang history
			$mbhid=$base->dbgetOne("select nextval('mst_barang_history_mbhid_seq'::regclass) as kode ");
			
			if($ok){$ok=$base->dbQuery("INSERT INTO mst_barang_history SELECT *,'OLD',".$mbhid.",'".$_SESSION['userdata']->pid."' FROM mst_barang where kode_brg='".$id."'");}	
			
			
			
			if($ok){
				$sql="SELECT harga_dasar,harga_jual_old FROM mst_barang WHERE kode_brg='".$id."'";
				$rs=$base->dbQuery($sql);
				$hrg_dsr_old=$rs->fields['harga_dasar'];
				$harga_jual_old=$rs->fields['harga_jual_old'];
		      	 	$sql="
		      	 	 UPDATE mst_barang set 
		      	 	 kode_lokasi=".$lokasi.",
                     kode_benbrg='".$mat_group."',
		      	 	 KODE_PABRIK='".$kd_principal."',
		      	 	 KODE_SATUAN='".$default."',
		      	 	 KODE_GOLBRG='".$gol."',
		      	 	 KEL_BRG='".$kate_brg."',
			      	 NAMA_BRG='".$nm_brg."',
			      	 HARGA_DASAR=".$hrg_dsr.",
			      	 KETBRG='".$ket."',
			      	 min_stok='".$stok_min."',
			      	 harga_dasar_old=".$hrg_dsr_old.",
			      	 harga_jual_old=".$harga_jual_old.",
			      	 komposisi='".$komp."',
                     no_batch='".$indikasi."',
			      	 modify_id='".$_SESSION['userdata']->pid."',
			 	 	 modify_time=now(),
			      	 persenhna=".$hrg_stndr.",
			      	 hna=".$hrg_stndr2.",
			      	 dosis='".$dosis."',
			      	 expire='".$expire."',
			      	 peringatan='".$peringatan."',
			      	 hargaratarata=".$avg_hrg.",
			      	 persenop=".$ppn_rj.",
			      	 persenip=".$ppn_ri.",
			      	 marginop=".$mrgn_op.",
			      	 marginip=".$mrgn_ip.",
			      	 sellingop= ".$mrgn_op2.",
			      	 sellingip=".$mrgn_ip2.",
			      	 is_aktif='".$aktif."',
                     is_askes='".$askes."',
			      	 harga_beli=".$hrg_bli."
			      	 where kode_brg='".$id."'";
				$ok=$base->dbQuery($sql);
			}
			if($ok){
				foreach($satuan as $x => $sat){
					if($sat[1]=="")$sat[1]=1;
                    if($sat[2]=="")$sat[2]="f";
					$sql2="INSERT INTO barang_satuan(no_item,kode_brg,kode_satuan,isikecil,is_aktif) VALUES(1,'".$id."','".$sat[0]."','".$sat[1]."','".$sat[2]."')";
					$ok=$base->dbQuery($sql2);
					if(!$ok) {
						$ok=false;
						break; 
					}
				}
			} 
            
			if(!$ok)
			{
				$base->db->rollBackTrans();
				echo"<script language='javascript'>window.alert('Gagal Menyimpan Data  !!!');window.location.replace('?act=2&id=".$id."&mod=laboratory_setup_rujukan&cmd=laboratory_add_param_rujukan&is_log=".$is_log."');</script>";
			}
			else
			{
			    //$base->db->rollBackTrans(); 
				$base->db->commitTrans();
                $_SESSION["datax"] = ""; 
                unset($_SESSION["datax"]);
                
                $_SESSION["deleted"] = ""; 
                unset($_SESSION["deleted"]);
                
                echo"<script language='javascript'>window.alert('Data Berhasil Disimpan');
                          window.location.replace('?mod=laboratory_setup_rujukan&cmd=laboratory_list_param_rujukan&".MYSID."'); 
                     </script>";
			}
		      }
		      else
		      {
			echo"<script language='javascript'>window.alert('".$msg_alert."');window.location.replace('?act=2&id=".$id."&mod=laboratory_setup_rujukan&cmd=laboratory_add_param_rujukan&is_log=".$is_log."'); </script>";
		      }
		}
		//--------------------end edit-----------------------------------------
	
		//pemberian nilai default untuk rawat jalan dan rawat inap...........
		if($mrgn_ip=='') $mrgn_ip=$base->dbGetOne("select data from configs_rs where confname='margin_ip'");
		if($mrgn_op=='') $mrgn_op=$base->dbGetOne("select data from configs_rs where confname='margin_op'");
		if($ppn_rj=='') $ppn_rj=$base->dbGetOne("select data from configs_rs where confname='ppn_op'");
		if($ppn_ri=='') $ppn_ri=$base->dbGetOne("select data from configs_rs where confname='ppn_ip'");
		//.................................................................
		
		//-------------start set Combobox------------------------------
		//--0.golongan
		//$this->myPrint_r($is_log);
		
		$gol_val=$base->dbGetOne("select kode_golongan as id from mst_golongan where kode_golongan='XXX'");
		//$rs_gol_obat=$base->dbQuery($sql_gol_obat); 
    	$comb_gol='<input type="text" name="gol" class="textbox" id="gol" value="'.$gol_val.'" readonly>';//$rs_gol_obat->getMenu2('gol',$gol,true,0,true,'class="textbox" id="gol"');
		//--1.kategori barang
		if($id!="") 
		{
			$cek = $base->dbgetone("select count(gltdid) from gl_transdetail where kode_brg = '".$id."'");
			if($cek > 0)
				$kate_readonly =  'onfocus="this.initialSelect = this.selectedIndex;" onchange="this.selectedIndex = this.initialSelect;"';
			else
				$kate_readonly = '';
		}
		else $kate_readonly = '';
		$kate_brg = $base->dbGetOne("select kel_brg,kel_brg from mst_kel_brg WHERE kel_brg like '%PEMERIKSAAN LAB KE LUAR%'");
		//$rs_kate_brg=$base->dbQuery($sql_kate_brg); 
    	//$comb_kate_brg=$rs_kate_brg->getMenu2('kate_brg',$kate_brg,true,0,true,'class="textbox" id="kate_brg" '.$kate_readonly);
		$comb_kate_brg = '<input type="text" size="40" name="kate_brg" class="textbox" id="kate_brg" value="'.$kate_brg.'" readonly>';
		//--2.Dosis
		$sql_dosis = "select sdesc,scode from signa where type='0' ORDER BY sdesc";
		$rs_dosis=$base->dbQuery($sql_dosis); 
    		$comb_dosis=$rs_dosis->getMenu2('dosis',$dosis,true,0,true,'class="textbox" id="dosis"');
    		//--2.Signa
		$sql_signa = "select sdesc,scode from signa where type=1 ORDER BY sdesc";
		$rs_signa=$base->dbQuery($sql_signa); 
    		$comb_signa=$rs_signa->getMenu2('signa',$signa,true,0,true,'class="textbox" id="signa"');
    		//--3.Signa tambahan
		$sql_signa_tamb = "select sdesc,scode from signa where type=2 ORDER BY sdesc";
		$rs_signa_tamb=$base->dbQuery($sql_signa_tamb); 
    		$comb_signa_tamb=$rs_signa_tamb->getMenu2('signa_tamb',$signa_tamb,true,0,true,'class="textbox" id="signa_tamb"');
    		//--4.Expire
		$sql_expire = "select sdesc,scode from signa where type=3 ORDER BY sdesc";
		$rs_expire=$base->dbQuery($sql_expire); 
    		$comb_expire=$rs_expire->getMenu2('expire',$expire,true,0,true,'class="textbox" id="expire"');
    		//--5.Peringatan
		$sql_pering = "select sdesc,scode from signa where type='4' ORDER BY sdesc";
		$rs_pering=$base->dbQuery($sql_pering); 
    		$comb_pering=$rs_pering->getMenu2('peringatan',$peringatan,true,0,true,'class="textbox" id="peringatan"');
    		//--6.Table Lokasi Barang di RS kedoya diisi dengan Commodity
		$sql_lokasi= "select keterangan,kode_lokasi from mst_lokasi ORDER BY keterangan"; 
		$rs_lokasi=$base->dbQuery($sql_lokasi); 
    		$comb_lokasi=$rs_lokasi->getMenu2('lokasi',$lokasi,true,0,true,'class="textbox" id="lokasi"');
        //7.Table Bentuk barang di RS kedoya diisi dengan Material Group
        $sql_material= "SELECT bentuk, kode_bentuk FROM mst_bentuk ORDER BY bentuk";
        $rs_material_group=$base->dbQuery($sql_material); 
    		$comb_material_group=$rs_material_group->getMenu2('mat_group',$mat_group,true,0,true,'class="textbox" id="mat_group"');
		//--8.Zat Aktif
		$sql_zataktif = "select sdesc,scode from signa where type='5' ORDER BY sdesc";
		$rs_zataktif=$base->dbQuery($sql_zataktif); 
    		$comb_zataktif=$rs_zataktif->getMenu2('komp',$komp,true,0,true,'class="textbox" id="komp"');
    		//---------end set combobox------------------------------------------------
    		
    		//set radio button
    		//----start--------------------
            
		$aktif_f=$aktif_t=$type_a=$type_b=$type_c='';
		if($aktif=='f') $aktif_f='checked="checked"';
		else $aktif_t='checked="checked"';
		
        //Moving type diganti dengan field etiket, karena field moving type nilainya dinamis ga bisa dimasterin om
        if($cls_type=='2') $type_b='checked="checked"';
    		else if($cls_type=='3') $type_c='checked="checked"';
    		else $type_a='checked="checked"';
    		//-----end---------------------
		
		if ($is_log == 't')
		{
			$btn_simpan = '<input  type="submit" name="submit" value="Simpan" class="btn btn-primary" />';
		}
		else
		{
			if($act == 2)
			{
				$btn_simpan = '<input  type="button" name="simpan" value="Simpan" onclick="otorisasi(\''.$_SESSION['userdata']->pid.'_'.$_SESSION['userdata']->pid.'\');" class="btn btn-primary" /> ';
			}
			else
			{
				$btn_simpan = '<input  type="submit" name="submit" value="Simpan" class="btn btn-primary" />';
			}
		}
		
		$tpl->assign(array(
            'DISP_LOG'              => ($is_log=='t')?'style="display:none"':'',//RIOOO
			'Data Obat/Alkes'		=> $base->getLang('DATA PEMERIKSAAN LAB KE LUAR'),
			'COMB_GOL_BRG'  	    => $comb_gol, 
			'COMB_KEL_BRG'  	    => $comb_kate_brg, 
			'COMB_DOSIS'  	        => $comb_dosis,
            'VDOSIS'                => $dosis,
			'COMB_SIGNA'  	        => $comb_signa,
			'COMB_SIGNA_ADD'  	    => $comb_signa_tamb,
			'COMB_EXPIRE'  	        => $comb_expire,
			'COMB_Peringatan'  	    => $comb_pering,
			'COMB_Zataktif'  	    => $comb_zataktif,
			'LOG'  	                => $is_log,
			'COMB_LOKASI_BRG'  	    => $comb_lokasi, //di RS kedoya field ini diisi dengan Commodity 
			'COMB_MATERIAL_GROUP'   => $comb_material_group,
            'ACT'  	                => $act,
			'TAMBAH SATUAN'		    => $base->getLang('Tambah Satuan'),
			'Commodity'		        => $base->getLang('Commodity'),
            'Material Group'        => $base->getLang('Material Group'),
			'kode barang'		    => $base->getLang('Kode'),
			'nama barang'		    => $base->getLang('Nama'),
			'golongan barang'		=> $base->getLang('Golongan'),
			'Input Satuan Barang Dari Yang Terkecil'		=> $base->getLang('Input Satuan Barang Dari Yang Terkecil'),
			'Satuan Besar'		    => $base->getLang('Satuan Besar'),
			'Satuan Kecil'		    => $base->getLang('Satuan Kecil'),
			'Isi'		            => $base->getLang('Isi'),
			'ID_BRG'		        => $id,
			'kecil'		            => $base->getLang('kecil'),
			'Simpan'		        => $base->getLang('Simpan'),
			'Batal'		            => $base->getLang('Batal'),
			'Satuan Default Barang'	=> $base->getLang('Satuan Default Barang'),
			'Harga Beli'		    => $base->getLang('HNA'), 
			'Harga Dasar'		    => $base->getLang('Harga Dasar'), 
			'Harga Standar'		    => $base->getLang('HNA+PPN'), 
			'Margin RJ'		        => $base->getLang('Margin RJ'),
			'Margin RI'		        => $base->getLang('Margin RI'),
			'PPN RJ'		        => $base->getLang('PPN RJ'),
			'PPN RI'		        => $base->getLang('PPN RI'),
			'Harga Rata-Rata'		=> $base->getLang('Harga Rata-Rata'),
			'Dosis'		            => $base->getLang('Dosis'),
			'Signa'		            => $base->getLang('Signa'),
			'Default'		        => $base->getLang('Default'),
			'Signa Tambahan'		=> $base->getLang('Signa Tambahan'),
			'Expire'		        => $base->getLang('Expire'),
			'Peringatan'		    => $base->getLang('Peringatan'),
            'Indikasi'              => $base->getLang('Indikasi'),
			'Aktif'		            => $base->getLang('Aktif'),
			'Ya'		            => $base->getLang('Ya'),
			'Tidak'		            => $base->getLang('Tidak'),
			'kategori barang'		=> $base->getLang('Kategori'),
			'Stok Minimal'		    => $base->getLang('Stok Minimal'),
			'Reorder Level'		    => $base->getLang('Reorder Level'),
			'Keterangan'		    => $base->getLang('Zat Aktif Tambahan'),
			'Komposisi'		        => $base->getLang('Komposisi'),
            'Zat Aktif'             => $base->getLang('Zat Aktif'),
			'Class Type'		    => $base->getLang('Moving Type'),
			'Kode Principal'		=> $base->getLang('Kode Principal'),
			'Nama Principal'		=> $base->getLang('Nama Principal'),
			'LAst User Update'		=> $base->getLang('Last User Update'),
			'Tanggal dan Jam'		=> $base->getLang('Tanggal dan Jam'),
            'Jenis'                 => $base->getLang('Jenis'),
			'VHRG_DSR2'		        => '0',//$hrg_bli? ((100*($hrg_dsr2-$hrg_bli))/$hrg_bli) : "0", 
			'VKD_BRG'		        => $kd_brg, 
			'VNM_BRG'		        => $nm_brg, 
			'VSAT_BRG'		        => $sat_brg, 
			'VHRG_DSR'		        => $hrg_dsr2, 
			'VHRG_STNDR'		    => $hrg_stndr, 
			'VHRG_STNDR2'		    => $hrg_stndr2, 
			'VHRG_BLI'		        => $hrg_bli, 
			'VSELL_OP2'		        => $sell_op, 
			'VSELL_IP2'		        => $sell_ip, 
			'VMRGN_OP'		        => ($mrgn_op=='')?0:$mrgn_op, 
			'VMRGN_OP2'		        => $mrgn_op2, 
			'VMRGN_IP'		        => ($mrgn_ip=='')?0:$mrgn_ip, 
			'VMRGN_IP2'		        => $mrgn_ip2, 
			'VPPN_RI'		        => ($ppn_ri=='')?0:$ppn_ri, 
			'VPPN_RI2'		        => $ppn_ri2,
			'VPPN_RJ'		        => ($ppn_rj=='')?0:$ppn_rj, 
			'VPPN_RJ2'		        => $ppn_rj2,
			'VAVG_HRG'		        => $avg_hrg, 
			'VSTOK_MIN'		        => $stok_min, 
			'VREORDER_LEVEL'		=> $reorder_level, 
			'VKET'		            => $ket, 
			'VKOMP'		            => $komp, 
            'VINDIKASI'             => $indikasi,
			'TYPE_A'		        => $type_a, 
			'TYPE_B'		        => $type_b, 
			'TYPE_C'		        => $type_c, 
			'AKTIF_F'		        => $aktif_f, 
			'AKTIF_T'		        => $aktif_t, 
			'VKD_PRINCIPAL'		    => $kd_principal, 
			'VNM_PRINCIPAL'		    => $nm_principal, 
			'VUSER'		            => $user, 
			'VDATENTIME'		    => $datentime,
            'CENTANG'               => $centang,
			'BTN_SIMPAN'            => $btn_simpan,
			'SID'				    => MYSID,
		)); 
		
		$this->tpl = $tpl;
	}
	
	function sub_list_param_rujukan_lab($base)
	{
		$tpl = $base->_get_tpl('laboratory_paramrujuklab.html');
		$tpl->defineDynamicBlock(array('row','row2'));
//	if($_SESSION['userdata']->pid=='1') $base->db->debug=true;		
        $name     = $this->get_var('name');
		$oto      = $this->get_var('oto');
        $kode_brg = $this->get_var('kode_brg');
        $nama_brg = $this->get_var('nama_brg',($kode_brg!='')?$base->dbGetOne("SELECT nama_brg FROM mst_barang WHERE kode_brg='{$kode_brg}' and kel_brg='PEMERIKSAAN LAB KE LUAR' "):"");
        $setting  = $this->get_var('setting','set_obat');
		$itemsearch = $this->get_var('itemsearch');
        
        //$base->db->debug = true;
		$sql1 = "SELECT nama_supp,kode_supp FROM mst_supplier WHERE is_lab='t' ORDER BY nama_supp";
		$rs1=$base->dbQuery($sql1); 
		$comb_name=$rs1->getMenu2('name',$name,true,0,true,'class="textbox" onchange="document.getElementById(\'myForm\').submit();" id="name"');
		$act = $this->get_var('act');
        $os_id = $this->get_var('os_id');
   
        if($act=='remove')
        {
            $base->dbQuery("DELETE FROM obatsupplier WHERE os_id=$os_id");
        }
        
		$tpl->assign(array(
			'CARI'		        => $base->getLang('  CARI  '),
			'Golongan Obat'		=> $base->getLang('Golongan'),
			'Nama Obat / Alkes'	=> $base->getLang('Nama Pemeriksaan'),
			'Kode'		        => $base->getLang('Kode'),
			'Stok'		        => $base->getLang('Stok'),
			'Nama PBF'		    => $base->getLang('Nama Laboratory'),
			'Gudang'		    => $base->getLang('Gudang'),
			'TAMBAH'		    => $base->getLang('TAMBAH'),
            'Harga'             => $base->getLang('Harga'),
			'Satuan'		    => $base->getLang('Satuan'),
			'Obat PBF'		    => $base->getLang('Pemeriksaan Lab Keluar'),
            'Nama Obat'         => $base->getLang('Nama Pemeriksaan'),
            'Nama Supplier'     => $base->getLang('Nama Laboratory'),
            'Alamat'            => $base->getLang('ALamat'),
            'Contact Person'    => $base->getLang('Contact Person'),
            'Set sebagai supplier utama' => $base->getLang('Set sebagai supplier utama'),
			'COMB_PBF'		    => $comb_name,
            'Action'            => $base->getLang('Action'),
            'VNAMA_BRG'         => $nama_brg,
            'VKODE_BRG'         => $kode_brg,
            'CHK1'              => ($setting=='set_obat')?"checked='checked'":"",
            'CHK2'              => ($setting=='set_supp')?"checked='checked'":"",
            'HIDE1'             => ($setting=='set_supp')?"style='display:none'":"",
            'HIDE2'             => ($setting=='set_obat')?"style='display:none'":"",
		'VITEM'				=> $itemsearch,
			//'COMB_GUDANG'		=> $comb_oto,
		));
		if(($name!="") && ($setting=='set_obat')) {
	
		//if($oto!="") $sqladd.=" AND b.kode_gk=".$oto;
		$sql_add2='';
		if($itemsearch!="") {$sql_add2 = " AND (upper(c.nama_brg) LIKE upper('%".$itemsearch."%') OR upper(trim(a.kode_brg)) LIKE upper('%".$itemsearch."%') )";}
			$sql = "SELECT a.os_id, a.kode_brg ,c.nama_brg, a.harga, a.disc_persen
                    FROM obatsupplier a
				    INNER JOIN mst_barang c on c.kode_brg=a.kode_brg  
				    WHERE 1=1 AND TRIM(a.kode_supp)=TRIM('$name') $sql_add2 ORDER BY c.nama_brg";
                    
			
			if(!empty($this->P))  
            $arr=$this->P;
        else if(!empty($this->Q)) 
            $arr=$this->Q;
        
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

			if($rs->EOF)
			{
				$tpl->assign('row',"<tr><td colspan='7'>".$base->getLang('Tidak ada data')."</td></tr>");
			}
			$no=1*$arr['row']*$base->kcfg['maxnum'];	
			//$no=1*$arr['row']*$maxnum;
			while(!$rs->EOF)
			{
				$no++;
				$tpl->assignDynamic('row',array(
					'VNO'		=> $no,
                    'VSOID'     => $rs->fields['os_id'],
					'VKODE'		=> $rs->fields['kode_brg'],
					'VNAME'		=> addslashes($rs->fields['nama_brg']),
					'VSTOCK'	=> $rs->fields['stok'],
                    'VHARGA'    => $rs->fields['harga'],
                    'VDISKON'   => $rs->fields['disc_persen'],
					'VSATUAN'	=> $rs->fields['kode_satuan'],
				));
				$tpl->parseConcatDynamic('row');
				$rs->movenext();
			}
		}
		else {
			$tpl->assign('row',"<tr><td colspan='7'>&nbsp;</td></tr>");
		}
        if(($kode_brg!='') && ($setting=='set_supp'))
        {
            $sql = "SELECT b.kode_supp, b.nama_supp, b.alamat_supp, b.kontak_person, a.is_supplier_utama FROM obatsupplier a 
                    INNER JOIN mst_supplier b ON(a.kode_supp=b.kode_supp) WHERE kode_brg='{$kode_brg}'";
            
            	if(!empty($this->P))  
            $arr=$this->P;
        else if(!empty($this->Q)) 
            $arr=$this->Q;
        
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
			if($rs->EOF)
			{
				$tpl->assign('row2',"<tr><td colspan='7'>".$base->getLang('Tidak ada data')."</td></tr>");
			}
			$no=1*$arr['row']*$base->kcfg['maxnum'];
			//$no=1*$arr['row']*$maxnum;
			while(!$rs->EOF)
			{
				$no++;
				$tpl->assignDynamic('row2',array(
					'VNO'		 => $no,
                    'VKODE_SUPP' => $rs->fields['kode_supp'],
                    'VNAMA_SUPP' => $rs->fields['nama_supp'],
					'VALAMAT'	 => $rs->fields['alamat'],
					'VCONTACT'	 => $rs->fields['kontak_person'],
					'VSTATUS'	 => ($rs->fields['is_supplier_utama']=='t')?"yes":"no",
				));
				$tpl->parseConcatDynamic('row2');
				$rs->movenext();
			}
        }
        else
        {
            $tpl->assign('row2',"<tr><td colspan='7'>&nbsp;</td></tr>");
         
        }
        
		$this->tpl = $tpl;
	}
	
	function sub_lab_param_rujukan($base)
	{
		$kode = $this->get_var('kode');
		
		$tpl = $base->_get_tpl('lab_param_rujukanlab.html');
		$tpl->defineDynamicBlock('row');
        //$base->db->debug =true;
		#echo 'test akim';
        $kode        = $this->get_var('kode');
		$name        = $this->get_var('name'); 
		
        //$rs_principal = $base->dbQuery("(SELECT 'ALL' AS nama_pabrik, '' AS kode_pabrik) UNION ALL (SELECT nama_pabrik,kode_pabrik FROM mst_pabrik ORDER BY nama_pabrik)");
		
        $tpl->assign(array(
			'CARI'		        => $base->getLang('  CARI  '),
			'List Obat'		    => $base->getLang('List Pemeriksaan'),
			'Nama Obat / Alkes'	=> $base->getLang('Nama Pemeriksaan'),
			'Kode'		        => $base->getLang('Kode'),
			'Stok'		        => $base->getLang('Stok'),
			'Nama PBF'		    => $base->getLang('Nama Supplier'),
			'Gudang'		    => $base->getLang('Gudang'),
			'Satuan'		    => $base->getLang('Satuan'),
			'Simpan'		    => $base->getLang('Simpan'),
			'Obat PBF'		    => $base->getLang('Nama Pemeriksaan'),
            'Tutup'             => $base->getLang('Tutup'),
            'Harga'             => $base->getLang('Harga'),
			'COMB_PBF'		    => $comb_name,
			'COMB_GUDANG'		=> $comb_oto,
            'VNAME'		        => $name,
			'VKODE'		        => $kode,
			'ACT'		        => '1',
		));
	
            
        //$addSQL = ($kode_pabrik!='')?" AND kode_pabrik='{$kode_pabrik}'":"";
        
		$sql = "SELECT a.kode_brg,a.nama_brg,a.harga_beli FROM mst_barang a
                --INNER JOIN mst_golongan b ON(a.kode_golbrg=b.kode_golongan AND (b.is_log='f' OR b.is_log IS NULL))
			    WHERE a.is_aktif='t' AND a.kode_brg NOT IN (SELECT kode_brg FROM obatsupplier WHERE kode_supp='".$kode."')
			          AND upper(a.nama_brg) LIKE '%%".strtoupper($name)."%%' and kel_brg='PEMERIKSAAN LAB KE LUAR' order by a.nama_brg";
		
        if(!empty($this->P))  
            $arr=$this->P;
        else if(!empty($this->Q)) 
            $arr=$this->Q;
        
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
        
		if($rs->EOF) {
			$tpl->assign('row',"<tr><td colspan='4'>".$base->getLang('Data tidak ditemukan')."</td></tr>");
		}
        $id =0;
		while(!$rs->EOF)
		{
			$no++;
			$tpl->assignDynamic('row',array(
				'VNO'		=> $no,
                'VID'       => $id++,
				'VKODE_BRG'	=> $rs->fields['kode_brg'],
				'VNAME'		=> $rs->fields['nama_brg'],
				'VHARGA'	=> $rs->fields['harga_beli'],
				'VSTOCK'	=> $rs->fields['stok'],
				'VSATUAN'	=> $rs->fields['kode_satuan'],
				'VCHECK'	=> '<input type="checkbox" id="data['.$no.']" name="data['.$no.']" value="'.$rs->fields['kode_brg'].'">',
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}
    
		$this->tpl = $tpl;
	}
	
	 function sub_act_lab_param_rujukan($base) /*{{{*/
    {
        $is_tikma    = $this->get_var("is_tikma");
        $kode_supp   = $this->get_var("kode_supp");
        $kode_brg    = $this->get_var("kode_brg");
        $harga       = $this->get_var("harga");
        $disc_persen = $this->get_var("disc_persen");
        $pid         = $_SESSION['userdata']->pid;
    
        $base->db->beginTrans();
        if(is_array($kode_brg))
        {
            foreach ($kode_brg as $id=>$value) {
                if($is_tikma[$id]=='yes')
                {
                    $ok = $base->dbQuery("INSERT INTO obatsupplier (kode_brg,kode_supp,harga,disc_persen, create_id, modify_id) 
                                          VALUES('".$kode_brg[$id]."','".$kode_supp."',".$harga[$id].",".$disc_persen[$id].",{$pid},{$pid})");
                    
                    if(!$ok) break;
                                                             
                }
            } 
            
            if($ok)
            {
                $base->db->commitTrans();
                //$base->db->rollBackTrans();
                echo"
                    <script language='javascript'>
                        alert('Proses berhasil !');
                        window.opener.location.replace('index?mod=laboratory_setup_rujukan&cmd=list_param_rujukan_lab&lab=t&name=".$kode_supp."&".MYSID."');
                        window.close();
                    </script>
                ";
            }
            else
            {
                $base->db->rollBackTrans();
                echo"
                    <script>
                        alert('Proses GAGAL !');
                        window.close();
                    </script>
                ";
            }
        }
    }/*}}}*/
}
?>
