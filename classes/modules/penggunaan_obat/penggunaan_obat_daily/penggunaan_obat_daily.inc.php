<?php
/**
* @author Erik
* @Last update by Jaya On April 5th 2010
*/

loadClass('navbar.teranavbar');
loadClass('dateparse');
class penggunaan_obat_daily extends penggunaan_obat
{
	var $modname = 'penggunaan_obat_daily';
	function sub_controller($base) /*{{{*/
	{
		$submenu = $this->Q['cmd'];
		$func = "sub_".$submenu;
		if(method_exists($this,$func))
		{
			return $this->$func($base);
		}
        else
        {
			die("controller : no submenu '".$submenu."'");
   	    }
	} /*}}}*/
	
	// fungsi daily dose =====================
	function sub_resep_daily($base)/*{{{*/
	{
	    //print_r($_SESSION['input_resd']);
	    //print_r($this->P);
    	$regpid      = $this->get_var('regpid',-1);
    	$pid         = $this->get_var('pid');                 
    	$tpl 		 = $base->_get_tpl('resep_daily.html');    
    	$rawat_inap  = $base->dbGetOne("SELECT is_inpatient FROM regpatient WHERE regpid=$regpid");
    	$trid		 = $this->get_var('id_resep');
    	$tipe		 = $this->get_var('tipe');
    	$kode_gk	 = $this->get_var('kode_gk');
    	$banyak	     = $this->get_var('qty');
    	$jml_hari    = $this->get_var('jml_hari');
		$vtgl_beri = $this->get_var('tgl_beri2',date('d-m-Y'));
		#$dijamin = $this->get_var('is_dijamin_input');
		
        $tsigna	 = $this->get_var('tsigna');
        $tdosis	 = $this->get_var('tdosis');
        
  		$tpl->assign('VMSG','');	
		$tpl->assign('VDISPLAY','');	
		$tpl->assign('DISABLE1','');
		$tpl->assign('DISABLE','');
        //echo('trid ='. $trid);
        //cari bilstatus ama is discharge ===========================
        if($regpid){ $addregpid = "AND a.regpid = '$regpid'"; }else{ $addregpid=""; }
        $sqlbd = "SELECT a.bill_status, a.regpid, a.is_discharged
        FROM regpatient a
        WHERE 1=1 $addregpid";
        $resbd = $base->dbquery($sqlbd);
        $paskon = $resbd->fields['bill_status'];
        $paspul = $resbd->fields['is_discharged'];
        $valdados = "";
        if(($paskon=="2")&&($paspul==true)){
            $valdados = "none";    
        }
        //print_r($paskon."<br>".$paspul." ".$valdados);
        
        $tpl->assign('VDISPLAYINPUT',$valdados);
        
        //sesion row------------
        $tpl->defineDynamicBlock('row');
		//$vtgl_beri = $base->dbGetOne("SELECT to_char(tanggal,'DD-MM-YYYY') FROM transaksi_daily WHERE kode_trans='".$trid."'");
		$ifirm_id     = $this->get_firm_id_by_reg($base,$regpid);
		if (($this->get_var('inp') == '') && ($this->get_var('pesan')==''))
		{		
		    $_SESSION['input_resd'] = '';
            if ($trid != '') //jika edit
            { //edit     
                $xnores    = $base->dbGetOne("SELECT no_resep FROM transaksi_daily WHERE kode_trans='".$trid."'");
	            $vtgl_beri = $base->dbGetOne("SELECT to_char(tanggal,'DD-MM-YYYY') FROM transaksi_daily WHERE kode_trans='".$trid."'");
	            $kode_gk = $base->dbGetOne("SELECT kode_gk FROM transaksi_daily WHERE kode_trans='".$trid."'");
                $tpl->assign(array(
                'XTRID'	  => $trid,
                'XTIPE'	  => $tipe,
                'VTIPE'	  => $tipe,
                'XNORES'  => $xnores,
                'XJAMIN'  => ($ifirm_id!='')?'t':'f',
                ));
                $sql = "SELECT * FROM transaksi_daily_d WHERE kode_trans='$trid'";
                #echo $sql;
                $rs = $base->dbquery($sql);
                while (!$rs->EOF)
                {
                    $ktrans_daily = $rs->fields['kode_trans'];
					$kbrg_daily   = $rs->fields['kode_brg'];
                    $data = array();
				    $data['ktd'] 			= $rs->fields['kode_trans_d'];
					$data['kode_brg']    	= $rs->fields['kode_brg'];
					$data['kode_brg_asli']  = $rs->fields['kode_brg'];
                    $data['qty']            = @floatval($rs->fields['banyak']);
    				$data['satuan']         = $this->_getKodeSatuan($base,$rs->fields['kode_satuan']);
    				$data['kode_satuan']    = $rs->fields['kode_satuan'];
    				//$data['tgl_beri']     = $this->get_var('tgl_beri');
    				$data['frekuensi']      = $rs->fields['jumlah'];//substr($rs->fields['signa'],0,1);
    				$data['jml_hari']       = $rs->fields['duration'];
                    //$data['jml_diberi']     = $this->get_var('jml_diberi','0');
                    $data['jml_diberi'] = @intval($base->dbGetOne("select sum(b.banyak)
                                            from transaksi a, transaksi_d b
                                            where a.kode_trans = b.kode_trans
                                            and a.kode_trans_daily = $ktrans_daily
                                            and b.kode_brg = '$kbrg_daily'"));                    
    				$data['status']         = $rs->fields['status'];
    				$data['nama_brg']       = $rs->fields['nama_barang'];
                    $data['tdosis']         = $rs->fields['dosis'];
    				$data['tsigna']         = $rs->fields['signa'];
    				$data['jamin']         = $rs->fields['is_dijamin'];
    				
    				if($this->_checkStock($base,$rs->fields['kode_brg'],$kode_gk,$rs->fields['kode_satuan'])=='')
					{
						$data['existItem'] = 0;
					}
					elseif($this->_checkStock($base,$rs->fields['kode_brg'],$kode_gk,$rs->fields['kode_satuan'])!='' && $rs->fields['banyak']>$this->_checkStock($base,$rs->fields['kode_brg'],$kode_gk,$rs->fields['kode_satuan']))
					{
						$data['existItem'] = 1;
						$data['infoStok'] = 'kurang';
					}
			
			   		$data['stok'] = $this->_checkStock($base,$rs->fields['kode_brg'],$kode_gk,$rs->fields['kode_satuan']);
    				
					$_SESSION['input_resd'][] = $data;
					$rs->moveNext();
                }// end while
            }// end if $trid*/
            else{
                //create nores khusus
                /*
                $noresget = $this->get_next_noresep($base,$is_rawatinap);
                $ceknores = $base->dbGetOne("SELECT no_resep as jml FROM transaksi_daily where upper(no_resep) like upper('%%$noresget%%') order by no_resep desc");
                $subnores = substr($ceknores,-1);
                $ppnores  = $subnores+1;
                $nores    = $noresget."_".$ppnores;
                $xnores   = $nores;*/
                $vtgl_beri= $this->get_var('tgl_beri2',date('d-m-Y'));
                $tgl_skr  = date('Ymd');
                $pranores = "DD".$tgl_skr;
                $ceknores = $base->dbGetOne("SELECT count(no_resep) as JML FROM transaksi_daily where upper(no_resep) like upper('$pranores%%')");
                if($ceknores==''){
                    $nores = $pranores."0001"; 
                }else{
                    $lastdata   = $base->dbGetOne("SELECT no_resep FROM transaksi_daily where upper(no_resep) like upper('$pranores%%') order by no_resep desc");
                    $subnores   = substr($lastdata,-4);
                    $ppnores    = $subnores+1;
                    $nores      = $pranores.str_pad($ppnores,4,'0',STR_PAD_LEFT);
                }
                 
                $xnores   = $nores;
                $tpl->assign(array(
                'XTRID'	  => '',
                'XTIPE'	  => $tipe,
                'VTIPE'	  => $tipe,
                'XNORES'  => $nores,
                'XJAMIN'  => ($ifirm_id!='')?'t':'f',
                ));      
            }
        }
        else
        {
            $nores  = $this->get_var('nores');
            $xnores = $this->get_var('xnores');
           // $vtgl_beri= $this->get_var('tgl_beri',$vtgl_beri);          
            $tpl->assign(array(
            'XTRID'	  => $trid,
            'XTIPE'	  => $tipe,
            'VTIPE'	  => $tipe,
            'XNORES'  => $xnores,
            'XJAMIN'  => ($ifirm_id!='')?'t':'f',
            ));
            if ($this->get_var('inp') == 'remove')
			{
				$sql = "SELECT bpid FROM bill_patient_row WHERE bphid=16 AND regpid=$regpid AND bill_id=".$this->get_var('ktd',-1);//echo $sql;
				$cek = $base->dbGetOne($sql);
				if ($cek != '')
				{
					$pesan = "".$base->getLang('Edit tidak bisa dilakukan')."\\n".$base->getLang('
					Bila nomor tagihan pasien sudah di buat oleh kasir')."\\n".$base->getLang('atau pasien sudah melakukan pembayaran')."";
					die("<script language='javascript'>window.alert('".$pesan."');document.location='?mod=patient_obat&cmd=edit_resep&pid=".$pid.
					"&regpid=".$regpid."&id_resep=".$this->get_var('id_resep')."&".MYSID."';</script>");
				}
				$num = @intval($this->get_var('num'));
				if (is_array($_SESSION['input_resd']))
				{
					$_SESSION['input_resd'][$num] = '';
					unset($_SESSION['input_resd'][$num]);
				}
			}
            elseif ($this->get_var('inp') == 'edititem')
			{
				//'VTOTAL_JUMLAH'       => round($v['qty']*$v['frekuensi']*$v['jml_hari'],0),
			    $ed_vnum      = $this->P['vnum'];			 
                $ed_kode_brg  = $this->P['kode_brg'];
                $ed_qty       = @floatval($this->P['banyak']);
				$ed_satuan    = $this->P['kode_satuan'];
				$satuan    = $this->P['satuan'];
				$ed_frekuensi = $this->P['signa'];
				$ed_jml_hari  = $this->P['in_jml_hari'];
                                
                 //cek jika total jumlah pengeditan lebih kecil dari jml yg diberi gagal
                $total_jml_diberi = $_SESSION['input_resd'][$ed_vnum]['jml_diberi'];
                $total_jml_edit   = $ed_qty*$ed_frekuensi*$ed_jml_hari;
                if($total_jml_edit<$total_jml_diberi) $errmsg = "Total jumlah obat tidak boleh lebih kecil dari ".$total_jml_diberi;
                
                //data barang
				$sqld= "SELECT nama_brg,harga_jual,get_convert_satuan({$ed_qty},'{$ed_kode_brg}','{$ed_satuan}',
				kode_satuan)*harga_jual AS jumlah_total FROM mst_barang WHERE kode_brg='{$ed_kode_brg}'";
				//print_r($sqld);
                $rsd = $base->dbquery($sqld); 
				$ed_nama_brg  = $rsd->fields['nama_brg'];
                if ($ed_nama_brg == '') $errmsg = '\nError: Item '.$ed_kode_brg.' not found.';
				if ($ed_qty <= 0) $errmsg .= '\nError: Amount must be positive.';
				if ($errmsg == '') //valid
                {
					//echo $_SESSION['input_resd'][$ed_vnum]['stok'].">".$ed_qty;
					if($_SESSION['input_resd'][$ed_vnum]['stok']!='' && $_SESSION['input_resd'][$ed_vnum]['stok']>=$ed_qty)
					{
						$_SESSION['input_resd'][$ed_vnum]['infoStok']   = 'ok';
					}
					$this->_getKodeSatuan($base,$rs->fields['kode_satuan']);
					$_SESSION['input_resd'][$ed_vnum]['kode_brg_asli']   = $ed_kode_brg;
                    $_SESSION['input_resd'][$ed_vnum]['nama_brg']        = $ed_nama_brg;
                    $_SESSION['input_resd'][$ed_vnum]['qty']             = $ed_qty;
                    $_SESSION['input_resd'][$ed_vnum]['satuan']          = $satuan;
                    $_SESSION['input_resd'][$ed_vnum]['kode_satuan']     = $ed_satuan;
                    $_SESSION['input_resd'][$ed_vnum]['frekuensi']       = $ed_frekuensi;
                    $_SESSION['input_resd'][$ed_vnum]['jml_hari']        = $ed_jml_hari;
                    $_SESSION['input_resd'][$ed_vnum]['tdosis']          = $this->get_var('tdosis');
                    $_SESSION['input_resd'][$ed_vnum]['tsigna']          = $this->get_var('tsigna');
					$_SESSION['input_resd'][$ed_vnum]['jamin'] 			= $this->get_var('jamin2');
				}
            }
            elseif ($this->get_var('inp') == 'stopitem')
			{
                $st_num     = $this->get_var('num');
				$alasan     = $this->get_var('alasan');
                $st_status  = "STOP (".$alasan.")";
                $_SESSION['input_resd'][$st_num]['status'] = $st_status;
			}
            elseif ($this->get_var('inp') == 'cancelitem')
			{
                $st_num     = $this->get_var('num');
				$alasan     = $this->get_var('alasan');
                $st_status  = "CANCEL (".$alasan.")";
                $_SESSION['input_resd'][$st_num]['status'] = $st_status;
			}
			elseif ($this->get_var('pesan') == '')
            {
                //cek dulu
                $cek_kode_brg = $this->get_var('kode_brg_asli');
                $ditemukan = 'f';
                if (!empty($_SESSION['input_resd']))
                {
                    
                    foreach ($_SESSION['input_resd'] as $k=>$v)
                    {
                        if($cek_kode_brg==$v['kode_brg_asli'])
                        {
                            $ditemukan = 't';
                            break;
                        }
                    }
                }
                //print_r($ditemukan);
                if($ditemukan == 'f')
                {
					$data = array();
					//echo $this->get_var('banyak') .'>'. $this->_checkStock($base,$cek_kode_brg,$kode_gk,$this->get_var('kode_satuan'));
		    		if($this->_checkStock($base,$cek_kode_brg,$kode_gk,$this->get_var('kode_satuan'))=='')
					{
						$data['existItem'] = 0;
					}
					elseif($this->_checkStock($base,$cek_kode_brg,$kode_gk,$this->get_var('kode_satuan'))!='' && $this->get_var('banyak')>$this->_checkStock($base,$cek_kode_brg,$kode_gk,$this->get_var('kode_satuan')))
					{
						$data['existItem'] = 1;
						$data['infoStok'] = 'kurang';
					}
					else
					{
						$data['existItem'] = 1;
						$data['infoStok'] = 'ok';
					}			
					
					$satuan = $this->_getKodeSatuan($base,$this->get_var('kode_satuan'));
                    
    				$data['kode_brg_asli']  = $cek_kode_brg;
                    $data['qty']            = @floatval($this->get_var('banyak',0));
    				$data['kode_satuan']    = $this->get_var('kode_satuan');
    				$data['satuan']    		= $satuan;
    				//$data['tgl_beri']     = $this->get_var('tgl_beri');
    				$data['frekuensi']      = $this->get_var('signa');
    				$data['jml_hari']       = $this->get_var('in_jml_hari');
                    $data['jml_diberi']     = $this->get_var('jml_diberi','0');
    				$data['status']         = $this->get_var('status','-');
                    $data['tsigna']         = $this->get_var('tsigna');
                    $data['tdosis']         = $this->get_var('tdosis');
                    $data['jamin'] 			= $this->get_var('jamin2');
                    
                    //data barang
    				$sqld= "SELECT nama_brg,harga_jual,get_convert_satuan({$data['qty']},'{$data['kode_brg_asli']}','{$data['kode_satuan']}',
    				kode_satuan)*harga_jual AS jumlah_total FROM mst_barang WHERE kode_brg='{$data['kode_brg_asli']}'";
    				$rsd = $base->dbquery($sqld); 
    				$data['nama_brg']       = $rsd->fields['nama_brg'];
                    if ($data['nama_brg'] == '') $errmsg = '\nError: Item '.$data['kode_brg_asli'].' not found.';
    				if ($data['qty'] <= 0) $errmsg .= '\nError: Amount must be positive.';
    				$regpid                 = @intval($this->get_var('regpid',-1));
    				$doctor_id              = @intval($this->get_var('doctor_id',-1));
                    if ($errmsg == '') //valid
                    {
    					 $_SESSION['input_resd'][] = $data;
    				}
                }
            }
        }// end if get_var('inp')
        
        //print_r($_SESSION['input_resd']);
        $numitem	= 0;
	    if (isset($_SESSION['input_resd']))
        {
            $j = 0;
            if (!empty($_SESSION['input_resd']))
            {
                //loop through session data
                foreach ($_SESSION['input_resd'] as $k=>$v)
                {
                    $j++;
                    $numitem++;
                    
                    $border = '';
                    $exist = 1;
                    if($v['existItem']==0 && $v['stok']=='')
                    {
						$border = 'class="redBg"';
						$exist = 0;
					}
					elseif($v['existItem']==1 && $v['infoStok']=='kurang')
					{
						$border = 'class="blueBg"';
					}
					else
					{
						$border = '';
					}
					
                    
                    $tpl->assignDynamic('row', array(
                    'VNO'		        => $j,
                    'VKODEASLI'         => $v['kode_brg_asli'],
                    'VNAMA_ITEM'        => $v['nama_brg'],
                    //'VTGL_PEMBERIAN_OBAT' => $v['tgl_beri'],
                    'VQTY'		        => $v['qty'],
                    'VSATUAN'		    => $v['satuan'],
                    'VKDSATUAN'		    => $v['kode_satuan'],
                    'VFREKUENSI'        => number_format($v['frekuensi'],0,'',''),
                    'VJUMLAH_HARI'      => $v['jml_hari'],
                    'VTOTAL_JUMLAH'     => round($v['qty']*$v['frekuensi']*$v['jml_hari'],0),
                    'VJUMLAH_DIBERI'    => $v['jml_diberi'],
                    'VSTATUS' 	        => $v['status'],
					'VSTATUS_EDIT' 	    =>substr($v['status'],0,4),
                    'VNUM'    	        => $k,
                    'VKTD'		        => $v['ktd'],
                    'VSIGNA'		    => $v['tsigna'],
                    'VDOSIS'		    => $v['tdosis'],
                    'VCLASS'			=> $border,
                    'VEXIST'			=> $exist,
                    'VSTOK'				=> $v['stok'],
                    ));
                    $tpl->parseConcatDynamic('row');
                }//endloop
            }else{
                $tpl->assign('row','<tr><td colspan=11><center>Data kosong</center></td></tr>');
            }
        }else{
            $tpl->assign('row','<tr><td colspan=11><center>Data kosong</center></td></tr>');
        }
        $is_rawatinap   = false;
        $tipe_admit     = $this->get_admit_type($base,$regpid);
        if ($tipe_admit == 0){ $is_rawatinap = true; }
      
		//cbdokter--------------
		$sql1  = "SELECT nama,pid FROM list_dokter";
        $rss   = $base->dbquery($sql1);
		$dok   = trim($this->get_var('dr_id'))!=''?$this->get_var('dr_id'):$base->dbGetOne("SELECT doctor_id  FROM regpatient WHERE regpid='$regpid'");
		//cbapotek--------------
		// kedoya : IP gudang nya hanya sesuai gudang yang di set di global_setup
		$gudang = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_name='gudang_ip'");
        //$sql2  = "SELECT a.otoritas_d,a.kode_otoritas_d FROM mst_otoritas_d a WHERE  a.is_apotek = '1' AND kode_otoritas = '2' AND a.is_show is true order by otoritas_d asc  ";
		$gd=str_replace(";",",",$gudang);
		if ($gd=='') {$gd=-999;}
        $sql2  = "SELECT a.otoritas_d,a.kode_otoritas_d FROM mst_otoritas_d a WHERE kode_otoritas_d IN ($gd) order by otoritas_d asc  ";
		
        //$sql2  = "SELECT a.otoritas_d,a.kode_otoritas_d FROM mst_otoritas_d a WHERE kode_otoritas_d = '$gudang' order by otoritas_d asc  ";
        $rs    = $base->dbquery($sql2);
        //cbsigna--------------
        $sql3  = "SELECT sdesc,scode FROM signa WHERE type=1 order by sdesc asc";
        $signanya = $base->dbquery($sql3);
        //cbdosis--------------
        $sql4  = "SELECT sdesc,scode FROM signa WHERE type=0 order by sdesc asc";
        $dosisnya = $base->dbquery($sql4);
        
        
        $tpl->assign(array(
        'DELOBAT'            => $base->getlang('Yakin obat akan di remove?'),
        'ESTOP'              => $base->getlang('Status item STOP tidak bisa diedit'),
        'CSTOP'              => $base->getlang('Yakin obat akan di stop?'),
        'JMLNOCUKUP'         => $base->getlang('Jumlah tidak mencukupi, jumlah tersedia'),
        'IEXIST'             => $base->getlang('Item Sudah ada'),
        'NOJAMIN'            => $base->getlang('tidak dijamin oleh perusahaan.\nYakin proses akan tetap dilakukan?'),
        'NODEL'              => $base->getlang('Data tidak bisa di delete karena sudah pernah ditransaksikan.\nSilahkan hubungi bagian apotek'),
        
        'VNORES'	         => $xnores,
        'NUMVAL'             => count($_SESSION['input_resd']),
		'PASIEN'	         => $base->getlang('Nama Pasien'),
		'NOREG'		         => $base->getlang('No Registrasi'),
		'DOK'		         => $base->getLang('Dokter'),
		'NORES'		         => $base->getLang('No Kode Resep'),
		'RUANG'		         => $base->getLang('Ruangan Pemakaian Obat dan Alkes'),
		'TGL_BERI'	         => $base->getLang('Tgl Pemberian'),
		'VPASIEN'	         => $base->dbGetOne("SELECT (coalesce(name_real,'')||' '||coalesce(name_marga,'')) as nama FROM person WHERE pid='$pid'"),
		'VREGPIDNEW'         => $base->dbGetOne("SELECT no_reg FROM regpatient WHERE regpid='$regpid'"),
		'VDOK'		         => $rss->getMenu2('dr_id',$dok,false,false,0,'class="textbox"'),
		'List_Resep_Daily'   => $base->getLang('List resep daily'),
		'Nama_Item' 		 => $base->getLang('Nama Item'),  
        'tgl_pemberian_obat' => $base->getLang('Tanggal Beri'),   	 
		'Pemakaian_Obat'	 => $base->getLang('Pemberian Obat Per Hari'),  	 
		'Jumlah_Hari'		 => $base->getLang('Jumlah Hari'),  	 
		'Total_Jumlah'		 => $base->getLang('Total Jml Obat'),
		'Jumlah_Diberi'		 => $base->getLang('Jml Obat Diberi'),
		'Status'			 => $base->getLang('Status'),
		'Fungsi'			 => $base->getLang('&nbsp;&nbsp;Fungsi&nbsp;&nbsp;'),
		'Qty'				 => $base->getLang('Kuantitas'),
		'Satuan'			 => $base->getLang('Satuan'),
		'Frekuensi'			 => $base->getLang('Frekuensi'), 
		'simpan_data'		 => $base->getLang('Simpan'),
		'tambah_template'	 => $base->getLang('Pilih Template'),
		'INSERT'			 => $base->getLang('Insert To List'),
		'Tutup'				 => $base->getLang('Tutup'),
		'Pilihan_Item'       => $base->getLang('Pilihan Item'),
		'Kode_Item'		     => $base->getLang('Kode Item'),
		'Jumlah'			 => $base->getLang('Kuantitas'),
		'Frekuensi' 		 => $base->getLang('Frekuensi'),
		'In_Jumlah_Hari' 	 => $base->getLang('Jumlah Hari'),
        'Pilihan_Item_hari'  => $base->getLang('Pemberian Per Hari'),
        'Pilihan_Jml_hari'   => $base->getLang('Jumlah Hari'),
        'VTGL_BERI'		     => $vtgl_beri,
		'VRUANG' 			 => $rs->getMenu2('kode_gk',$kode_gk,false,false,0,'class="textbox" id="kode_gk"'),
		'SID'			     => MYSID,
		'ERR'		         => $errmsg,
		'VITEM_KODE_ASLI'    => '',
		'banyak'             => $banyak,
		'VIN_JUMLAH_HARI'    => $jml_hari,
		'VREGPID'	         => $regpid,
		'VPID'		         => $pid,
        'tsigna'             => $base->getLang('Signa'),
        'tdosis'             => $base->getLang('Dosis'),		
        'VTSIGNA'            => $signanya->getMenu2('tsigna',$tsigna_id,true,false,0,'class="textbox" id="tsigna"'), 
        'VTDOSIS'            => $dosisnya->getMenu2('tdosis',$tdosis_id,true,false,0,'class="textbox" id="tdosis"'),
		'ASAL_RUANG' 		 => $base->getLang('Asal Ruang'),
		'PEN' 		 => $base->getLang('Penjamin'),
        'NOJAMIN'			=> $base->getLang('tidak dijamin oleh perusahaan.\nYakin proses akan tetap dilakukan?'),
        'NOHARGA'           => $base->getLang('belum memiliki harga sesuai group dan kelasnya.\nApakah transaksi akan diteruskan dengan memakai harga standar?'),
        'NOSTANDAR'         => $base->getLang('belum memiliki harga standar sesuai kelasnya.\nTambah data gagal'),
        'NOCUKUP'			=> $base->getLang('Jumlah tidak mencukupi, jumlah tersedia'),
		));
		//cbsatuan--------------
		$sql3 		 = "SELECT satuan,kode_satuan FROM mst_satuan";
        $rsat  		 = $base->dbquery($sql3);
        $kd_br       = $this->get_var('kd_br');
        $sql_nm_br   = "SELECT b.nama_brg FROM stok_gudang_kecil a,mst_barang b WHERE a.isold='f' and a.kode_brg=b.kode_brg and a.kode_gk='$kode_gk'
        and b.kode_brg='$kd_br' and date(now())<= date(a.exp_date)";
		//==========
		$sql4="select b.ifirm_name,a.current_bed_nr,current_dept_nr from regpatient a 
		LEFT JOIN insurance_firm b ON a.ifirm_id=b.ifirm_id 
		where a.regpid= ".$regpid;
		$rsr= $base->dbquery($sql4);
		$asalruang = $base->dbgetone("SELECT (class_name || ' ' || bed_prefix) as ruang FROM vhotel_bed WHERE hbid=".$rsr->fields['current_bed_nr']);
		$penjamin=$rsr->fields['ifirm_name'];
		//==========

		$tpl->assign(array(
        'VITEM_NAME'      => ($kd_br)?$exist=$base->dbGetOne($sql_nm_br):'',
        'VITEM_KODE'      => ($exist!='')?$kd_br:'',
        'VITEM_KODE_ASLI' => '',
        'VDISP'		      => ($exist!='')?'':'none',	  
        'JAVA'		      => ($exist=='' && $this->get_var('findItem')=='t')?"window.alert('Item tidak tersedia');":'',
        'CBSAT'   	      => $rsat->getMenu2('kode_satuan','',false,false,0,'class="textbox" id="kode_satuan"'),
        'TRID'    	      => $this->get_var('id_resep'),
        'VTIPE'    	      => $this->get_var('tipe'),
		'VASAL'			  =>$asalruang,
		'VPENJAMIN'		  =>$penjamin,		
        ));
        
        //echo '<pre>';
        //print_r($_SESSION['input_resd']);
        //echo '</pre>';
        $this->tpl = $tpl;
    }
    
    function sub_removeSession($base)
    {
		$_SESSION['input_resd'] = '';
		unset($_SESSION['input_resd']);
		die;
	}

	function sub_setSession($base)
	{
		//$isi = 'OBT00734;FORMALIN 37% 1 LT (MERCK);20;ML;3X1:OBT00735;DEXACEF SYR;15;BTL;4X4';
		$isi = $this->get_var('isi');
		$kode_gk = $this->get_var('kode_gk');
		$data = explode(':',$isi);
		
		
		foreach($data as $k=>$v)
		{			    		
    		$datax = explode(';',$v);    		
    		$datay = array();
    		    		
    		if($this->_checkStock($base,$datax[0],$kode_gk,$datax[3])=='')
    		{
				$datay['existItem'] = 0;
			}
			elseif($this->_checkStock($base,$datax[0],$kode_gk,$datax[3])!='' && $this->_checkStock($base,$datax[0],$kode_gk,$datax[3])<$datax[2])
			{
				$datay['existItem'] = 1;
				$datay['infoStok'] = 'kurang';
			}			
			
			$satuan = $this->_getKodeSatuan($base,$datax[3]);
			
    		$datay['stok'] = $this->_checkStock($base,$datax[0],$kode_gk,$datax[3]);
    		$datay['kode_brg_asli']  = $datax[0];
            $datay['qty']            = @floatval($datax[2]);
			$datay['satuan']         = $satuan;
			$datay['kode_satuan']    = $datax[3];
			//$data['tgl_beri']      = $this->get_var('tgl_beri');
			$datay['frekuensi']      = 1; // default 1 untuk template
			$datay['jml_hari']       = 1; // default 1 untuk template
			$datay['jml_diberi']     = '';
			$datay['status']         = '';
			$datay['tsigna']         = $datax[4];
			$datay['tdosis']         = '';
			$datay['nama_brg']       = $datax[1];
			$_SESSION['input_resd'][] = $datay;			
		}
		
		$res = array(
			'kode_brg' => $datax[0],
			'qty'	=> @floatval($datax[2]),
		);
		echo json_encode($res);
		die;
	}
    
    function _getKodeSatuan($base,$kd_satuan)
    {
		$sql = "select kode_satuan,satuan FROM mst_satuan WHERE rtrim(kode_satuan)=rtrim('$kd_satuan')";
		$rs = $base->dbquery($sql);
		
		if($rs->numRows()>0)
		{
			$satuan = $rs->fields['satuan'];
		}
		else
		{
			$satuan = $kd_satuan;
		}
		return $satuan;
	}
    
    function _checkStock($base,$kode_brg,$kode_gk,$satuan)
    {
		$today = date('Y-m-d');
		$sql = "select get_item_qty_new('".rtrim($kode_brg)."',$kode_gk,'".rtrim($satuan)."','".$today."') as stok";
		$rs = $base->dbquery($sql);
		
		if($rs->numRows()>0)
		{
			$stok = $rs->fields['stok'];
		}
		else
		{
			$stok = '';
		}
		return $stok;
	}
    
    // check stok untuk dipanggil dari luar
    function sub_checkStock($base)
    {
		$today = date('Y-m-d');
		$kode_brg = $this->get_var('kode_brg');
		$kode_gk = $this->get_var('kode_gk');
		$satuan = $this->get_var('satuan');
		
		$sql = "select get_item_qty_new('".rtrim($kode_brg)."',$kode_gk,'".rtrim($satuan)."','".$today."') as stok";
		$rs = $base->dbquery($sql);
		
		$stok = array();
		
		if($rs->numRows()>0)
		{
			$stok = array(
				'stok' => $rs->fields['stok'],
				'satuan' => $satuan,
			);
		}
		else
		{
			$stok = array(
				'stok' => '',
				'satuan' => $satuan,
			);
		}
		echo json_encode($stok);
		die;
	}
    
    function sub_act_resep_daily($base)/*{{{*/
    {
		#$base->db->debug = true;
		print_r($_SESSION['input_resd']);
		//die;		
		if (!empty($_SESSION['input_resd']))
        {
    		$base->kcfg['soft_error'] = true;
            $base->db->beginTrans();
    		//$base->db->Query($this->lock_sql);
            //init variabel-------------------------------
    		$regpid         = $this->get_var('regpid');
    		$pid            = $this->get_var('pid');
    		$tipe			= $this->get_var('tipe');
    		$is_rawatinap   = false;
    		$tipe_admit     = $this->get_admit_type($base,$regpid);
    		if ($tipe_admit == '0'){ $is_rawatinap = true; }
        	$nama_pasien    = $base->dbGetOne("SELECT (name_real||' '||coalesce(name_marga,'')) as nama FROM person WHERE pid='$pid'");
            $id_resep       = $this->get_var('id_resep');
            $trans_date     =  $this->get_var('trans_date');
            if($id_resep!=''){ $real_trans_date = $trans_date; }else{ $real_trans_date = 'now()'; }
    		$psn_prshn      = $base->dbGetOne("select ifirm_id from regpatient where regpid='".$regpid."'");
    		#$dijamin = $this->get_var('is_dijamin_input');
    		
            //jika bukan edit alias insert baru
            if ($id_resep == '')
            {
                //ceknores jika ada batal---------------------
                $ceknores = $base->dbGetOne("SELECT count(no_resep) as jml FROM transaksi_daily where upper(no_resep) = upper('".$this->get_var('nores_in')."')");
                if($ceknores==0){
                    //init array insert---------------------------
                    $isi_tdaily['nama_pasien']   = $nama_pasien;
                    $isi_tdaily['tanggal']	     = $real_trans_date;
                    $isi_tdaily['kode_dr']		 = $this->get_var('dr_id');
            		$isi_tdaily['total']		 = 0;//$this->get_var('total');
                    //dr_luar,
                    $isi_tdaily['noreg']		 = $regpid;
                    $isi_tdaily['kode_trans']    = $base->dbGetOne("select nextval('public.transapotik_daily_seq') as tid");
                    $isi_tdaily['kode_gk']		 = $this->get_var('kode_gk');
                    $isi_tdaily['no_resep']      = $this->get_var('nores_in');//$this->get_next_noresep($base,$is_rawatinap);
                    $isi_tdaily['nama_user']     = $base->dbGetOne("select name_real from person where pid='".$_SESSION['userdata']->pid."'");
                    $isi_tdaily['is_paid']		 = 't';
            		$isi_tdaily['is_paketrawat'] = 't';
                    $isi_tdaily['is_perusahaan'] = ($psn_prshn!="")?'t':'f';
                    //is_validate,
                    //jml_lbr_resep,
                    //total_potongan,
                    $isi_tdaily['modify_id'] 	 = $_SESSION['userdata']->pid;
                    $isi_tdaily['create_id'] 	 = $_SESSION['userdata']->pid;
                    $isi_tdaily['modify_time']	 = 'now()';
                    $isi_tdaily['create_time']	 = 'now()';
                    $isi_tdaily['tgl_resep']	 = $this->get_var('tgl_beri2');
                    //kode_ruang,
                    $isi_tdaily['total_nett']	 = 0;//$this->get_var('total');
                    //status_pasien,
                    $isi_tdaily['asal_pasien']	 = ($is_rawatinap==true)?'RAWAT INAP':'RAWAT JALAN';
                    $isi_tdaily['norm'] 		 = $pid;
                    //total_dijamin,
                    //biaya_lain,
                    //shift,
                    //no_kwitansi1,
                    //no_kwitansi2,
                    //id_otc,
                    $isi_tdaily['noreg_new']	 = $this->get_var('noreg_new');
                    //notlp,
                    $isi_tdaily['keterangan']	 = '';//$this->get_var('keterangan');
                    $isi_tdaily['is_template']	 = ($tipe=='template_obat')?'t':'f';                    
                    //insert ke transaksi------------------
                    $sql_ft       = "SELECT * FROM transaksi_daily WHERE 1=2";
            		$field_tdaily = $base->dbquery($sql_ft);
                    $sql_insert   = $base->db->getInsertSQL($field_tdaily,$isi_tdaily);
                    $ok           = $base->dbquery($sql_insert);
                    
                    //print_r($sql_insert);
                    
                    $ifirm_id     = $this->get_firm_id_by_reg($base,$regpid);
                    $sql = "SELECT * FROM transaksi_daily_d WHERE 1=2";
                    $rss = $base->dbquery($sql);
                    //insert ke detail------------------
                    foreach($_SESSION['input_resd'] as $k=>$v)
            		{
                        //init array insert---------------------------
                        $isi_tdaily_d['kode_brg']    = $v['kode_brg_asli'];
                        $isi_tdaily_d['banyak']      = $v['qty'];
                        //jumlah,
                        //harga_satuan,
                        //embalase,
                        $isi_tdaily_d['kode_trans']  = $isi_tdaily['kode_trans'];
                        $isi_tdaily_d['kode_satuan'] = $v['kode_satuan'];
                        $isi_tdaily_d['jumlah']      = $v['frekuensi'];
                        $isi_tdaily_d['signa']       = $v['tsigna'];//$v['frekuensi']."XSEHARI";
                        $isi_tdaily_d['dosis']       = $v['tdosis'];
                        //signa_tambahan,
                        $isi_tdaily_d['kode_trans_d']= $base->dbgetOne("select nextval('public.transapotik_daily_d_seq') as tdid");
            			$isi_tdaily_d['nama_barang'] = $v['nama_brg'];
                        //kode_supp,
                        //exp_date,
                        //tuslah,
                        //is_apotik,
                        //if($ifirm_id != '') $isi_tdaily_d['is_dijamin'] = 't';
                        $isi_tdaily_d['is_dijamin'] = $v['jamin'];
                        //potongan,
                        //bphid,
                        //id_stock,
                        //puyer,
                        //harga_jaminan,
                        //biaya_pasien,
                        //dosis,
                        $isi_tdaily_d['duration']    = $v['jml_hari'];//." HARI";
                        //peringatan,
                        //hargaratarata,
                        //selisih_edit,
                        //kode_gk_obat,
                        $isi_tdaily_d['status']      = $v['status'];
            		    $sql_insert = $base->db->getInsertSQL($rss,$isi_tdaily_d);
						$ok  = $base->dbquery($sql_insert);
                        //print_r($sql_insert);
                    }
					//die;
                    if($base->db->debug)
                    {
                		$base->db->rollbackTrans();
                		return $this->sub_resep_daily($base);
                  	}
                    //$base->db->debug = true;
                    //return $this->sub_penggunaan_obat_list($base);
                    $base->db->commitTrans();
                    $_SESSION['input_resd']='';
                    unset($_SESSION['input_resd']);    
                    die('<script language="javascript">
        			window.opener.location.reload();
        			window.close();
        			</script>');
                }else{
                    die("<script language='javascript'>
        			alert('no resep sudah ada');
                    window.opener.location.reload();
    			    window.close();
        			</script>");
                    //return $this->sub_resep_daily($base);
                } 
            }
            else //edit
            {
                //init array insert---------------------------
				// print_r($_SESSION['input_resd']);
				//$base->db->debug=true;
                $isi_tdaily['nama_pasien']   = $nama_pasien;
                $isi_tdaily['kode_dr']		 = $this->get_var('dr_id');
                $isi_tdaily['noreg']		 = $regpid;
                $isi_tdaily['kode_gk']		 = $this->get_var('kode_gk');
                $isi_tdaily['no_resep']      = $this->get_var('nores_in');//$this->get_next_noresep($base,$is_rawatinap);
                $isi_tdaily['modify_id'] 	 = $_SESSION['userdata']->pid;
                $isi_tdaily['modify_time']	 = 'now()';
                $isi_tdaily['tgl_resep']	 = $this->get_var('tgl_beri2');
                
               	$base->dbquery("update transaksi_daily set 
                nama_pasien     = '".$isi_tdaily['nama_pasien']."',
                kode_dr         = '".$isi_tdaily['kode_dr']."',
                noreg           = '".$isi_tdaily['noreg']."',
                kode_gk         = '".$isi_tdaily['kode_gk']."',
                no_resep        = '".$isi_tdaily['no_resep']."',
                modify_id       = '".$isi_tdaily['modify_id']."', 
                modify_time     = '".$isi_tdaily['modify_time']."',
                tgl_resep       = '".$isi_tdaily['tgl_resep']."'                    
                where kode_trans='".$id_resep."'");
				
                //delete detail sebelumnya dan insert yg baru
                $base->dbQuery("DELETE FROM transaksi_daily_d WHERE kode_trans='".$id_resep."'");

                $ifirm_id     = $this->get_firm_id_by_reg($base,$regpid);
                $sql = "SELECT * FROM transaksi_daily_d WHERE 1=2";
                $rss = $base->dbquery($sql);
                //insert ke detail------------------
                foreach($_SESSION['input_resd'] as $k=>$v)
        		{
                    //init array insert---------------------------
                    $isi_tdaily_d['kode_brg']    = $v['kode_brg_asli'];
                    $isi_tdaily_d['banyak']      = $v['qty'];
                    //jumlah,
                    //harga_satuan,
                    //embalase,
                    $isi_tdaily_d['kode_trans']  = $id_resep;
                    $isi_tdaily_d['kode_satuan'] = $v['kode_satuan'];
                    $isi_tdaily_d['jumlah']       = $v['frekuensi'];
                    //signa_tambahan,
                    $isi_tdaily_d['kode_trans_d']= $base->dbgetOne("select nextval('public.transapotik_daily_d_seq') as tdid");
        			$isi_tdaily_d['nama_barang'] = $v['nama_brg'];
                    $isi_tdaily_d['signa']       = $v['tsigna'];//$v['frekuensi']."XSEHARI";
                    $isi_tdaily_d['dosis']       = $v['tdosis'];
                    //kode_supp,
                    //exp_date,
                    //tuslah,
                    //is_apotik,
                    //if($ifirm_id != '') $isi_tdaily_d['is_dijamin'] = 't';
                    $isi_tdaily_d['is_dijamin'] = $v['jamin'];
                    //potongan,
                    //bphid,
                    //id_stock,
                    //puyer,
                    //harga_jaminan,
                    //biaya_pasien,
                    //dosis,
                    $isi_tdaily_d['duration']    = $v['jml_hari'];//." HARI";
                    //peringatan,
                    //hargaratarata,
                    //selisih_edit,
                    //kode_gk_obat,
                    $isi_tdaily_d['status']      = $v['status'];
					
        		    $sql_insert = $base->db->getInsertSQL($rss,$isi_tdaily_d);
                    $ok  = $base->dbquery($sql_insert);
                  //print_r($sql_insert);
					//die();
                }
         //die();
                if($base->db->debug)
                {
            		$base->db->rollbackTrans();
            		return $this->sub_resep_daily($base);
              	}
               // $base->db->debug = true;
                //return $this->sub_penggunaan_obat_list($base);
                $base->db->commitTrans();
                $_SESSION['input_resd']='';
                unset($_SESSION['input_resd']);    
              
			   die('<script language="javascript">
    			window.opener.location.reload();
    			window.close();
    			</script>');
			  
            }           
        }
        return $this->sub_resep_daily($base);
        $this->tpl = $tpl;
  	}/*}}}*/
    
    function sub_cek_exist_trans($base)/*{{{*/
	{
    	$kode_trans = $this->get_var('kode_trans');
        $kode_brg   = $this->get_var('kode_brg');  
    	$jmldata = $base->dbGetOne(
        "select count(*)
        from transaksi a,
             transaksi_d b
        where a.kode_trans = b.kode_trans and
              a.kode_trans_daily = $kode_trans and
              upper(b.kode_brg) like upper('%$kode_brg%')");   
        die($jmldata);
    }/*}}}*/
    
	function sub_stop_daily_dosis($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('one_var.html');
		$nores=$this->get_var('nores');
		$kode_gk=$this->get_var('kode_gk');
		$dr_id=$this->get_var('dr_id');
		$id_resep=$this->get_var('id_resep');
		$xnores=$this->get_var('xnores');
		$tgl_beri=$this->get_var('tgl_beri');
		$regpid=$this->get_var('regpid');
		$pid=$this->get_var('pid');
		$num=$this->get_var('num');
		
		
		$rs=$base->dbquery("select 'Pasien Pulang' as alasan UNION select 'Obat distop' as alasan ");
		$xx=$rs->getMenu2('alasan_stop','',false,false,0,'class="textbox" id="alasan_stop"');
		$tmp='
		<script language="javascript">
				function stop_item(sts)
				{
					
					window.opener.location.replace(\'?mod=patient_obat_daily&cmd=resep_daily&inp=stopitem&regpid='.$regpid.'&pid='.$pid.'&num='.$num.'&nores='.$nores.'&kode_gk='.$kode_gk.'&dr_id='.$dr_id.'&id_resep='.$id_resep.'&xnores='.$xnores.'&tgl_beri='.$tgl_beri.'&alasan=\'+sts+\'&'.MYSID.'\');
					window.close();
				   }
				</script>
		<form name="frm_cek" method="post" >
		
		
<table align="center" >
   <tr>
     <td colspan="2" class="label"></td>
    </tr>
   <tr>
     <td class="label">Keterangan Obat Akan distop</td>
     <td >'.$xx.'
     <input type="hidden" name="kode_trans_d" value="{VKODETRANS}" id="kode_trans_d" /></td>
   </tr>
   <tr>
    <td colspan="2" class="label"><label>
      <input type="button" name="button" id="button" value="OK" onClick="stop_item(frm_cek.alasan_stop.value);">
      <input type="button" name="button2" id="button2" value="Cancel" onClick="window.close();return false;">
    </label></td>
  </tr>
</table>
</form>';
    	$tpl->Assign('ONE',$tmp);
    	$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_cancel_daily_dosis($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('one_var.html');
		$nores=$this->get_var('nores');
		$kode_gk=$this->get_var('kode_gk');
		$dr_id=$this->get_var('dr_id');
		$id_resep=$this->get_var('id_resep');
		$xnores=$this->get_var('xnores');
		$tgl_beri=$this->get_var('tgl_beri');
		$regpid=$this->get_var('regpid');
		$pid=$this->get_var('pid');
		$num=$this->get_var('num');
		
		$tmp='
		<script language="javascript">
				function cancel_item(sts)
				{					
					window.opener.location.replace(\'?mod=patient_obat_daily&cmd=resep_daily&inp=cancelitem&regpid='.$regpid.'&pid='.$pid.'&num='.$num.'&nores='.$nores.'&kode_gk='.$kode_gk.'&dr_id='.$dr_id.'&id_resep='.$id_resep.'&xnores='.$xnores.'&tgl_beri='.$tgl_beri.'&alasan=\'+sts+\'&'.MYSID.'\');
					window.close();
				   }
				</script>
		<form name="frm_cek" method="post" >
		
		
<table align="center" >
   <tr>
     <td colspan="2" class="label"></td>
    </tr>
   <tr>
     <td class="label">Alasan Obat di Cancel :</td>
     <td ><textarea name="alasan" id="asalan" rows="8" cols="50"></textarea>
     <input type="hidden" name="kode_trans_d" value="{VKODETRANS}" id="kode_trans_d" /></td>
   </tr>
   <tr>
    <td colspan="2" class="label"><label>
      <input type="button" name="button" id="button" value="OK" onClick="cancel_item(frm_cek.alasan.value);">
      <input type="button" name="button2" id="button2" value="Cancel" onClick="window.close();return false;">
    </label></td>
  </tr>
</table>
</form>';
    	$tpl->Assign('ONE',$tmp);
    	$this->tpl = $tpl;
	}/*}}}*/
	
}

?>
