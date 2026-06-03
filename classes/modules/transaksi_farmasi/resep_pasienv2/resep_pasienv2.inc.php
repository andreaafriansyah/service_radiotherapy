<?php 
class resep_pasienv2 extends transaksi_farmasi
{
    var $tpl = "";
    var $modname = "Resep Pasien";
    var $page_msg = "";
    //parameter 'base' is a caller class that extends base class
    function resep_pasienv2(&$base,$submenu="")/*{{{*/
    {
    if (!defined("BASE_LOADED")) die("Resep Pasien: base class not loaded");
		  //run parent's constructor
    	$this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("Resep Pasien: no submenu '$submenu' function");
    return $this;
    }/*}}}*/
	
	/** controller, sub command dari module ini dari param 'cmd',
   *  dibuat spy file xml tdk trlalu qty*/
  function sub_controller($base)/*{{{*/
  { 
  	$submenu = $this->get_var('cmd');
		if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
		{	$func = "sub_$submenu";
			$this->$func($base);
		}
		else $this->sub_transaksi_apotek($base);
  }/*}}}*/
  
  function sub_transaksi_apotek_28_09_2010($base)/*{{{*/
  {
		$tpl = $base->_get_tpl('transaksi_farmasi_add.html');
		$tpl1 =& $tpl->defineDynamicBlock('row');
		$tpl2 =& $tpl1->defineDynamicBlock('racikan');
		$kode_trans = $this->get_var('kode_trans');
		$kode_brg = $this->get_var('kode_brg');
		$rowId = $this->get_var('rid');
		$parentId = $this->get_var('parentid');
		$racik = $this->get_var('racik');
			
		// jika klik dari menu clear all session
		if($this->get_var('info')=='clear')
		{			
			$_SESSION['sessPatient'] = null;
			$_SESSION['sessEmployee'] = null;
			$_SESSION['input_brg'] = null;
		}
		
		if($this->get_var('mode')=='edit_resep' && $this->get_var('actInp') != 'deleteSuccess') // jika mode edit maka isi datanya ke session
		{			
			//clear up the session
			$_SESSION['sessPatient'] = null;
			$_SESSION['sessEmployee'] = null;
			$_SESSION['input_brg'] = null;
			
			$_SESSION['sessPatient'] = array();
			$_SESSION['sessEmployee'] = array();
			$_SESSION['input_brg'] = array();
			
			$tanggal = $this->get_var('tgl');
			$kode_gk = $this->get_var('kode_gk');
			$kode = $this->get_var('kode');
			//$sql = "SELECT a.*,b.* FROM transaksi a, transaksi_d b 
				//		WHERE DATE(a.tanggal) ='$tanggal' AND a.kode_trans=$kode AND kode_gk=$kode_gk";
			$sql = "SELECT a.*,b.*,d.name_short,c.doctor_id AS kode_dr,c.pid,c.is_inpatient,c.ifirm_id,c.current_bed_nr as hbid,d.did 
					FROM transaksi_d a
						LEFT JOIN transaksi b ON (b.kode_trans=a.kode_trans)
						JOIN regpatient c ON (b.noreg=c.regpid)
						JOIN department d ON (d.did=c.current_dept_nr)
					WHERE 
						DATE(b.tanggal) ='$tanggal' AND b.kode_trans=$kode AND b.kode_gk=$kode_gk";
			#echo $sql;
			$rs = $base->dbQuery($sql);
			
			if($rs->EOF)
			{
				$tpl->Assign('Error','Tidak ada Data');
			}
			$i = 1;
			$k = 0;
			while(!$rs->EOF)
			{			
				$noreg = $base->dbGetOne("SELECT no_reg FROM regpatient WHERE regpid='{$rs->fields['noreg']}'");
				
				if($rs->fields['is_inpatient']=='t') {
					$sqd = "SELECT class_name || ' ' || bed_prefix FROM vhotel_bed WHERE hbid=".$rs->fields['hbid'];
					$hcid = $base->dbGetOne("SELECT hcid FROM vhotel_bed WHERE hbid=".$rs->fields['hbid']);
					$vdept = $base->dbGetOne($sqd);
					$asal = $base->getLang('Rawat Inap');
				} else {
					$vdept = $rs->fields['name_short'];
					$asal = $base->getLang('Rawat Jalan');
					//$hcid = 0;//$rs->fields['did'];
					$hcid = ($rs->fields['did']!='')?$rs->fields['did']:0;
				}
				
				$patient = array();
				$patient['norm'] = $this->get_medical_record_id($rs->fields['pid']);
				$patient['no_reg'] = $noreg;
				$patient['nama_pasien'] = $rs->fields['nama_pasien'];
				$patient['no_telp'] = $rs->fields['notlp'];
				$patient['asal_pasien'] = $rs->fields['asal_pasien'];
				if($rs->fields['ifirm_id']==0 || $rs->fields['ifirm_id']=='')
				{ 
					$tipe = 'PASIEN UMUM';
					$ifirm_name = '';
				}
				else 
				{
					$tipe = 'PASIEN PERUSAHAAN';
					$ifirm_name = $this->get_firm_name($base,$rs->fields['ifirm_id']);
				}		
				$patient['tipe_pasien'] = $tipe;
				$patient['dept'] = $vdept;
				$patient['penjamin'] = $ifirm_name;
				$patient['dr_id'] = $rs->fields['kode_dr'];
				$patient['dr_luar'] = $rs->fields['dr_luar'];
				$patient['hcid'] = $hcid;
				$patient['ifirm_id'] = $rs->fields['ifirm_id'];						
				$patient['jml_lbr_resep'] = $rs->fields['jml_lbr_resep'];
				$patient['pid'] = $rs->fields['pid'];
				if($rs->fields['kode_brg']=='OBT00000')
				{
					$data = array();
					$data['srowId'] = "node-".($i);
					$data['kode_brg']   = '';
					$data['nama']   = stripslashes($rs->fields['nama_barang']);
					$data['nama_brg']   = stripslashes($rs->fields['nama_barang']);
					$data['qty']    	= number_format($rs->fields['banyak']);
					$data['tuslah']    	= str_replace('.00','',$rs->fields['embalase']);
					$data['kode_satuan'] = $rs->fields['kode_satuan'];
					$data['harga']    	= $rs->fields['harga_satuan'];
					$data['jamin']		=	$rs->fields['is_dijamin'];
					$subtotal = $data['qty'] * $data['harga'];
					$data['subtotal']  	= $subtotal;
					$data['stok_akhir'] = '';
					$data['signa'] = $rs->fields['signa'];
					$data['signaplus'] = $rs->fields['signa_tambahan'];
					$data['dosis'] = $rs->fields['dosis'];
					$data['warning'] = $rs->fields['peringatan'];
					
					// list obat/barang
					$_SESSION['input_brg'][$k]['racikan'][] = $data;
				}
				else
				{				
					$data = array();
					$data['srowId'] = "node-".$i;
					$data['kode_brg']   = $rs->fields['kode_brg'];
					$data['nama_brg']   = stripslashes($rs->fields['nama_barang']);
					$data['qty']    	= number_format($rs->fields['banyak']);
					$data['tuslah']    	= str_replace('.00','',$rs->fields['embalase']);
					$data['kode_satuan'] = $rs->fields['kode_satuan'];
					$data['harga']    	= $rs->fields['harga_satuan'];
					$data['jamin']		=	$rs->fields['is_dijamin'];
					$subtotal = $data['qty'] * $data['harga'];
					$data['subtotal']  	= $subtotal;
					$data['stok_akhir'] = '';
					$data['signa'] = $rs->fields['signa'];
					$data['signaplus'] = $rs->fields['signa_tambahan'];
					$data['dosis'] = $rs->fields['dosis'];
					$data['warning'] = $rs->fields['peringatan'];
					
					// list obat/barang
					$_SESSION['input_brg'][] = $data;
				}
				if($rs->fields['asal_pasien']=='OTC')
				{	
					// patient
					$_SESSION['sessEmployee'][0] = $patient;
				}
				else
				{
					// patient
					$_SESSION['sessPatient'][0] = $patient;				
				}
				
				//print_r($patient);
				$sqlpuyer = "SELECT a.* FROM transaksi_puyer_d a
								JOIN transaksi_d b ON (b.kode_trans_d=a.kode_trans_d)
								WHERE b.kode_trans_d=".$rs->fields['kode_trans_d'];
				#echo $sqlpuyer;
				$res = $base->dbQuery($sqlpuyer);
				
				if($res->numRows()>0)
				{
					$j=1;
					$arr = array();
					$nomor = ++$i;
					while(!$res->EOF)
					{						
												
						if($res->fields['kode_brg']!='OBT00000') $arr['parentId'] = "node-".($nomor-1);
						$arr['srowId'] = ($res->fields['kode_brg']=='OBT00000')?"node-".($nomor):"node-".($nomor-1)."-".$j;
						$arr['nama'] = stripslashes($res->fields['nama_barang']);
						$arr['kode_brg']   = ($res->fields['kode_brg']=='OBT00000')?'':$res->fields['kode_brg'];
						$arr['nama_brg']   = stripslashes($res->fields['nama_barang']);
						$arr['qty']    	=  number_format($res->fields['banyak']);
						$arr['tuslah']    	= str_replace('.00','',$res->fields['embalase']);				
						$arr['kode_satuan']	= $res->fields['kode_satuan'];
						$arr['harga']    	=  $res->fields['harga_satuan'];
						$arr['jamin']    	=  $res->fields['is_dijamin'];	
						$subtotal = $arr['qty'] * $arr['harga'];
						$arr['subtotal']  	= $subtotal;						
						$arr['signa'] = '';
						$arr['signaplus'] = '';
						$arr['dosis'] = '';
						$arr['warning'] = '';

						$_SESSION['input_brg'][$k]['racikan'][] = $arr;
						$j++;
						
						$res->moveNext();
					}
				}
				
				$i++;
				$k++;
				$rs->moveNext();
			}
			/*echo '<pre>';
			print_r($_SESSION['sessEmployee']);
			echo '</pre>';*/
		}

		$image = '';
		$errms = '';		
		$def_row = '<tr id="node-0">									
						<td type="ro">1</td>
						<td type="ro"></td>
						<td type="ch" style="text-align:center"></td>
						<td></td>
						<td type="ed"></td>
						<td id="kdsatuan" type="ed"></td>
						<td align="right" type="ro"></td>
						<td type="ro" align="right"></td>
						<td align="right" type="math">=c4*c6+c7</td>
						<td type="ed"></td>
						<td type="ed"></td>
						<td type="ed"></td>									
						<td type="ed"></td>
						<td style="display:none;" type="ed"></td>
						<td style="display:none;" type="ed"></td>
						<td style="display:none;" type="ed"></td>
					</tr>';
		//$def_row = '';
		
		if($this->get_var('actInp') == '' && $this->get_var('mode')!='edit_resep')
		{			
			$_SESSION['input_brg'] = array();
			$tpl->assignDynamic('row', array('VROW' => $def_row));			
			$tpl1->assignDynamic('racikan',array('VRACIKAN' => ''));
		} 
		elseif(($this->get_var('actInp') == 'deleteSuccess' && empty($_SESSION['input_brg'])) || ($this->get_var('actInp') == 'deleteSuccess' && $this->get_var('mode') == 'edit_resep'))
		{
			$tpl->assignDynamic('row', array('VROW' => $def_row));
			$tpl1->assignDynamic('racikan',array('VRACIKAN' => ''));
		}
		else
		{			
			//print_r($this->Q);
			if($this->get_var('actInp') == 'insert') 
			{	
				//echo 'kadieu';			
				//init new value to session	
				// check yagn kosong
				if(isset($_SESSION['input_brg']))
				{
					foreach ($_SESSION['input_brg'] as $k=>$v) 
					{				
						if( $v['kode_brg']==''
								&& $v['nama_brg']==''
								&& $v['qty']==''
								&& $v['kode_satuan']==''
								&& $v['harga']==''
								&& !isset($v['racikan'])
							) {
								array_splice($_SESSION['input_brg'],$k);
						}										
					}
				}			
				
				if($this->get_var('md')=='dailydose' && $this->get_var('kode_brg')=='')
				{					
					$kode = $this->get_var('kode_trans_daily');
					$sql = "SELECT b.*,a.kode_trans,a.no_resep,a.asal_pasien,a.norm,b.kode_brg,b.banyak,b.kode_satuan,b.signa,b.kode_trans_d,b.nama_barang,b.duration,b.status,d.selling as harga FROM transaksi_daily a
							JOIN transaksi_daily_d b ON (a.kode_trans=b.kode_trans)
							JOIN regpatient c ON (a.noreg_new=c.no_reg)							
							LEFT JOIN mst_harga_perusahaan d ON (b.kode_brg=d.kode_brg AND d.fgid=1 AND d.hcid=0) 					
							WHERE a.kode_trans = '$kode'
							ORDER BY b.kode_brg";
					#echo $sql;
					$rs = $base->dbquery($sql);
					$i = 1;
					$data = array();
					$tanggal = date('Y-m-d');					
					while(!$rs->EOF)
					{
						
						if(strstr($rs->fields['status'], 'STOP' ))
						{
							$rs->moveNext();
						}
						
						$banyak = str_replace('.00','',$rs->fields['banyak']);
						$jumlah = str_replace('.00','',$rs->fields['jumlah']);
						$qty = ($banyak*$jumlah);


						$s = "select a.kode_brg,SUM(a.banyak) as jml 
								from transaksi_d a,
								transaksi b, transaksi_daily_d c
								where a.kode_trans=b.kode_trans AND b.kode_trans_daily=c.kode_trans
								AND c.kode_trans='$kode' AND c.kode_brg='".$rs->fields['kode_brg']."'
								AND DATE(b.tanggal) = '$tanggal'
								GROUP BY a.kode_brg";
						$r = $base->dbquery($s);		
						
						if($r->numRows()>0)
						{
							$qty -= $r->fields['jml'];
						}
						

						$data[$i]['srowId'] = "node-".$i;
						$data[$i]['kode_brg']   = $rs->fields['kode_brg'];
						$data[$i]['nama_brg']   = $rs->fields['kode_brg'].'-'.stripslashes($rs->fields['nama_barang']);
						$data[$i]['qty']    	=  $qty;
						$data[$i]['tuslah']    	= $this->get_var('tuslah');
						$data[$i]['kode_satuan']	= $rs->fields['kode_satuan'];
						$data[$i]['harga']    	= $rs->fields['harga'];
						$data[$i]['jamin']    	= $rs->fields['is_dijamin'];
							
						$subtotal = $data[$i]['qty'] * $data[$i]['harga'];
						$data[$i]['subtotal']  	= $subtotal;
						$data[$i]['stok_akhir'] = $this->get_var('stok');
						$data[$i]['signa'] = $rs->fields['signa'];
						$data[$i]['signaplus'] = $rs->fields['signa_tambahan'];
						$data[$i]['dosis'] = $rs->fields['dosis'];
						$data[$i]['warning'] = $rs->fields['peringatan'];
											
						$rs->moveNext();
						$i++;
					}
					//print_r($data);
				}
				else
				{					
					$data = array();
					$data['srowId'] = $rowId;
					$data['kode_brg']   = $kode_brg;
					$data['nama_brg']   = stripslashes($this->get_var('nama_brg'));
					$data['qty']    	= $this->get_var('qty', 0);
					$data['tuslah']    	= $this->get_var('tuslah');
					$data['kode_satuan']	= $this->get_var('satuan');
					$data['harga']    	= str_replace('.','',$this->get_var('harga', 0));
					$data['jamin']    	= $this->get_var('jamin');
					
					$subtotal = $data['qty'] * $data['harga'];
					$data['subtotal']  	= $subtotal;
					$data['stok_akhir'] = $this->get_var('stok');
					$data['signa'] = $this->get_var('signa');
					$data['signaplus'] = $this->get_var('signaplus');
					$data['dosis'] = $this->get_var('dosis');
					$data['warning'] = $this->get_var('warning');							
				}
			} 
			elseif($this->get_var('actInp') == 'update') 
			{				
				//$this->_updateSession($base, $tpl);
				#return '';
			} 
			elseif($this->get_var('actInp') == 'save') 
			{				
				//echo 'naha teu kadieu';
				$this->sub_actTransaction($base);
				return '';
			}
			elseif($this->get_var('actInp') == 'save_debug') 
			{				
				//echo 'naha teu kadieu';
				$this->sub_actTransaction_debug($base);
				return '';
			} 
			elseif($this->get_var('actInp') == 'insert_racikan') 
			{
				if ($this->_duplicate_record($this->get_var('kode_brg'),1))
				{
					// do nothing
				}
				else
				{
					$arr = array();								
					$arr['nama'] = stripslashes($this->get_var('nama'));
					$arr['kode_brg']   = $kode_brg;
					$arr['nama_brg']   = stripslashes($this->get_var('nama_brg'));
					$arr['qty']    	= $this->get_var('qty', 0);
					$arr['tuslah']    	= $this->get_var('tuslah');				
					$arr['kode_satuan']	= $this->get_var('satuan');
					$arr['harga']    	= str_replace('.','',$this->get_var('harga', 0));
					$arr['jamin']   = $this->get_var('jamin');	
					$subtotal = $arr['qty'] * $arr['harga'];
					$arr['subtotal']  	= $subtotal;
					$arr['stok_akhir'] = $this->get_var('stok');
					$arr['signa'] = $this->get_var('signa');
					$arr['signaplus'] = $this->get_var('signaplus');
					$arr['dosis'] = $this->get_var('dosis');
					$arr['warning'] = $this->get_var('warning');
					//$data['racikan'][] = $arr;
					// header
						
					if($racik!='' && $racik>0 && $parentId!='')
					{						
						$arr['srowId'] = $parentId.'-'.$racik;
						$arr['parentId'] = $parentId;
						foreach ($_SESSION['input_brg'] as $k=>$v) 
						{						
							if (array_key_exists('racikan', $_SESSION['input_brg'][$k])) 
							{
								if($parentId==$v['racikan'][0]['srowId'])
									$_SESSION['input_brg'][$k]['racikan'][] = $arr;
							}
						}										
					}
					else
					{
						//$arr['parentId'] = $rowId;
						$arr['srowId'] = $rowId;
						$_SESSION['input_brg'][]['racikan'][] = $arr;
					}
				}
			}
				
			if ($this->_duplicate_record($this->get_var('kode_brg')))
				$errmsg .= "\nWarning: Data yang sama telah berada dalam list.";			
						
			if ($errmsg == '' && $this->get_var('actInp')=='insert' && ($this->get_var('md')=='' || $this->get_var('md')=='edit_resep'))//valid
			{				
				$_SESSION['input_brg'][] = $data;
			}
			else if($errmsg == '' && $this->get_var('actInp')=='insert' && $this->get_var('md')=='dailydose')
			{
				if($this->get_var('kode_brg')=='')
				{
					for($i=1;$i<=count($data);$i++)
					{					
						$_SESSION['input_brg'][] = $data[$i];
					}
				}
				else
				{
					$_SESSION['input_brg'][] = $data;
				}
			}
			else if($errmsg != '' && $this->get_var('actInp')=='insert')
			{
				#echo $errmsg;
				//echo 'kesini';
				/*if(isset($_SESSION['input_brg']))
				{
					foreach ($_SESSION['input_brg'] as $k=>$v) 
					{										
						if( $v['kode_brg']=="{$this->get_var('kode_brg')}"															
								&& !isset($v['racikan'])
							) {
								//array_splice($_SESSION['input_brg'],$k,1);
								array_replace_recursive($_SESSION['input_brg'],$_SESSION['input_brg'][$k]
						}										
					}
				}*/
				//remove heula ?
				//$_SESSION['input_brg'] = array();
				//$_SESSION['input_brg'][] = $data;
				// do nothing aja kali yah....
			}
			
			//echo '<pre>';
			//print_r($_SESSION['input_brg']);			
			//echo '</pre>';
			
			#echo '<br>kadieu</b>';
						
			foreach ($_SESSION['input_brg'] as $k=>$v) 
			{
				$racikan_header='';
				if($v['kode_brg']=='OBT00000') $racikan_header = '#';
				$vrow = '<tr id="'.$v['srowId'].'">										
					<td type="ro">'.($k+1).'</td>
					<td type="ro">'.$racikan_header.'</td>
					<td type="ch" style="text-align:center"></td>
					<td>'.stripslashes($v['nama_brg']).'</td>
					<td type="ed">'.$v['qty'].'</td>
					<td id="kdsatuan" type="ed">'.$v['kode_satuan'].'</td>
					<td align="right" type="ro">'.$v['harga'].'</td>
					<td type="ro" align="right">'.$v['tuslah'].'</td>
					<td align="right" type="math">=c4*c6+c7</td>
					<td type="ed">'.$v['signa'].'</td>
					<td type="ed">'.$v['signaplus'].'</td>
					<td type="ed">'.$v['dosis'].'</td>
					<td type="ed">'.$v['warning'].'</td>										
					<td style="display:none;" type="ed">'.$v['kode_brg'].'</td>
					<td style="display:none;" type="ed">'.$v['reff_date'].'</td>
					<td style="display:none;" type="ed">'.$v['jamin'].'</td>
					</tr>';
						
				if($v['kode_brg']!='')
				{
					$tpl->assignDynamic('row',array('VROW' => $vrow));
				}
				else
				{
					$tpl->assignDynamic('row',array('VROW' => ''));
				}
				//if($this->get_var('mode')=='edit_resep' || $this->get_var('md')=='edit_resep') $k=($k+1);
				if($v['racikan'] && is_array($v['racikan'])) 
				{
					$head = ++$k;
					foreach ($v['racikan'] as $kk=>$vv) 
					{
						$count = ++$k;													
						if($vv['parentId']!='') // isi detail racikan
						{
							//$tambahan = '-'.$racik.'" class="'.($kk+1).'" title="'.$vv['parentId'];
							$trId = $vv['srowId'].'" class="'.($kk+1).'" title="'.$vv['parentId'];
							$image = '<img src="images/tree1.gif" border="0" style="border:none;">';
							$nomor = ($head).'.'.($kk);
							$nama = stripslashes($vv['nama_brg']);							
						}
						elseif($vv['parentId']=='')
						{
							// header racikan
							//$tambahan = '" class="'.($kk+1).'" title="'.$vv['srowId'];							
							$trId = $vv['srowId'].'" class="'.($kk+1).'" title="'.$vv['srowId'];
							$image = $head;
							$nomor = '';
							$nama = $vv['nama'];							
						}
												
						//$this->_updateSessions2($v['racikan']);							
						//$vracikan_blank = '<tr id="'.$vv['srowId'].$tambahan.'">
						$vracikan_blank = '<tr id="'.$trId.'">									
							<td type="ro">'.$image.'</td>
							<td type="ro">'.$nomor.'</td>
							<td type="ch" style="text-align:center"></td>
							<td>'.$nama.'</td>
							<td type="ed">'.$vv['qty'].'</td>
							<td id="kdsatuan" type="ed">'.$vv['kode_satuan'].'</td>
							<td align="right" type="ro">'.$vv['harga'].'</td>
							<td type="ro" align="right">'.$vv['tuslah'].'</td>
							<td align="right" type="math">=c4*c6+c7</td>
							<td type="ed">'.$vv['signa'].'</td>
							<td type="ed">'.$vv['signaplus'].'</td>
							<td type="ed">'.$vv['dosis'].'</td>
							<td type="ed">'.$vv['warning'].'</td>
							<td style="display:none;" type="ed">'.$vv['kode_brg'].'</td>
							<td style="display:none;" type="ed">'.$vv['reff_date'].'</td>
							<td style="display:none;" type="ed">'.$vv['jamin'].'</td>
							</tr>';
						$tpl1->assignDynamic('racikan', array('VRACIKAN' => $vracikan."\r\n".$vracikan_blank));
						$tpl1->parseConcatDynamic('racikan');
					}				
				} 
				else 
				{
					$tpl1->assignDynamic('racikan', array('VRACIKAN' => ''));
					$tpl1->parseConcatDynamic('racikan');
				}				
				$tpl->parseConcatDynamic('row');
				$tpl2->emptyParsedPage();
				
			}
		}	
		$this->_static_transaksi_apotek($base, $tpl);
		$this->_dynamic_transaksi_apotek($base, $tpl, $rs);
		
		//echo '<pre>';
		//print_r($_SESSION['input_brg']);
		//echo '</pre>';
		
		$this->tpl = $tpl;
	}/*}}}*/
	
  function sub_transaksi_apotek($base)/*{{{*/
  {
		$tpl = $base->_get_tpl('transaksi_farmasi_add_GRID.html');
		$tpl1 =& $tpl->defineDynamicBlock('row');
		$tpl2 =& $tpl1->defineDynamicBlock('racikan');
		$kode_trans = $this->get_var('kode_trans');
		$kode_brg = $this->get_var('kode_brg');
		$rowId = $this->get_var('rid');
		$parentId = $this->get_var('parentid');
		$racik = $this->get_var('racik');		
		
		#$base->db->debug = true;
		//echo '<pre>';
		//print_r($this->P);
		//print_r($this->Q);
		//echo '</pre>';
		
		// jika klik dari menu clear all session
		if($this->get_var('info')=='clear')
		{			
			//$_SESSION['sessPatient'] = null;
			//$_SESSION['sessOutPatient'] = null;
			//$_SESSION['sessEmployee'] = null;
			//$_SESSION['input_brg'] = null;
		}
		
		if($this->get_var('mode')=='edit_resep' && $this->get_var('actInp') != 'deleteSuccess') // jika mode edit maka isi datanya ke session
		{
			//clear up the session
			$_SESSION['sessPatient'] = null;
			$_SESSION['sessEmployee'] = null;
			$_SESSION['sessOutPatient'] = null;
			$_SESSION['input_brg'] = null;
			
			$_SESSION['sessPatient'] = array();
			$_SESSION['sessEmployee'] = array();
			$_SESSION['sessOutPatient'] = array();
			$_SESSION['input_brg'] = array();
			
			
			$tanggal = $this->get_var('tgl');
			$kode_gk = $this->get_var('kode_gk');
			$kode = $this->get_var('kode');
			$sql = "SELECT a.banyak,ltrim(get_satuan_custom(a.kode_brg)) AS allsatuan,a.*,b.*,d.name_short
					,c.doctor_id AS kode_dr,c.pid,c.is_inpatient
					,c.ifirm_id,c.current_bed_nr as hbid,d.did,e.resep  
					FROM transaksi_d a
						LEFT JOIN transaksi b ON (b.kode_trans=a.kode_trans)
						JOIN regpatient c ON (b.noreg=c.regpid)
						JOIN department d ON (d.did=c.current_dept_nr)
						LEFT JOIN ops_diagnosa e ON (b.odid=e.odid)
					WHERE 
						DATE(b.tanggal) ='$tanggal' AND b.kode_trans=$kode AND b.kode_gk=$kode_gk";
			#echo $sql;
			$rs = $base->dbQuery($sql);
			
			if($rs->EOF)
			{
				$tpl->Assign('Error','Tidak ada Data');
			}
			$i = 1;
			$k = 0;
			while(!$rs->EOF)
			{
				if($rs->fields['kode_brg']!='OBT00000')
				{
					$banyak = $rs->fields['banyak'];
				}
				$noreg = $base->dbGetOne("SELECT no_reg FROM regpatient WHERE regpid='{$rs->fields['noreg']}'");
				$stok = $base->dbGetOne("select get_item_qty('".rtrim($rs->fields['kode_brg'])."',$kode_gk,'".$rs->fields['kode_satuan']."','".$tanggal."') as qty");				
				$harga_std = $base->dbGetOne("SELECT selling FROM mst_harga_perusahaan dd WHERE (rtrim(dd.kode_brg)=rtrim('".$rs->fields['kode_brg']."') AND dd.fgid=1 AND dd.hcid=0) LIMIT 1");
				
				
				if($rs->fields['is_inpatient']=='t') {
					$sqd = "SELECT class_name || ' ' || bed_prefix FROM vhotel_bed WHERE hbid=".$rs->fields['hbid'];
					$hcid = $base->dbGetOne("SELECT hcid FROM vhotel_bed WHERE hbid=".$rs->fields['hbid']);					
					$vdept = $base->dbGetOne($sqd);
					$asal = $base->getLang('Rawat Inap');
				} else {
					$vdept = $rs->fields['name_short'];
					$asal = $base->getLang('Rawat Jalan');
					//$hcid = 0;//$rs->fields['did'];
					$hcid = ($rs->fields['did']!='')?$rs->fields['did']:0;
				}
			
				if($rs->fields['ifirm_id']!='')
				{
					$hotel_classid = ($rs->fields['is_inpatient']=='t')?$hcid:0;
					$firm_id = $rs->fields['ifirm_id'];
					$fgid = $base->dbGetOne("SELECT fgid FROM insurance_firm WHERE ifirm_id=$firm_id");
					$harga_prsh = $base->dbGetOne("SELECT selling FROM mst_harga_perusahaan dd WHERE (rtrim(dd.kode_brg)=rtrim('".$rs->fields['kode_brg']."') AND dd.fgid=$fgid AND dd.hcid=$hotel_classid) LIMIT 1");
				}
			
				$patient = array();
				$patient['norm'] = $this->get_medical_record_id($rs->fields['pid']);
				$patient['no_reg'] = $noreg;
				$patient['nama_pasien'] = $rs->fields['nama_pasien'];
				$patient['no_telp'] = $rs->fields['notlp'];
				$patient['asal_pasien'] = $rs->fields['asal_pasien'];
				if($rs->fields['ifirm_id']==0 || $rs->fields['ifirm_id']=='')
				{ 
					$tipe = 'PASIEN UMUM';
					$ifirm_name = '';
				}
				else 
				{
					$tipe = 'PASIEN PERUSAHAAN';
					$ifirm_name = $this->get_firm_name($base,$rs->fields['ifirm_id']);
				}		
				$patient['tipe_pasien'] = $tipe;
				$patient['dept'] = $vdept;
				$patient['penjamin'] = $ifirm_name;
				$patient['dr_id'] = $rs->fields['kode_dr'];
				$patient['dr_luar'] = $rs->fields['dr_luar'];
				$patient['hcid'] = $hcid;
				$patient['ifirm_id'] = $rs->fields['ifirm_id'];						
				$patient['jml_lbr_resep'] = $rs->fields['jml_lbr_resep'];
				$patient['pid'] = $rs->fields['pid'];
				$patient['resep'] = $rs->fields['resep'];
				//echo ">>".$z."<br />";
				if($rs->fields['kode_brg']=='OBT00000')
				{
					$data = array();
					$data['srowId'] = "node-".($i);
					$data['kode_brg']   = '';
					$data['nama']   = stripslashes($rs->fields['nama_barang']);
					$data['nama_brg']   = stripslashes($rs->fields['nama_barang']);
					$data['qty']    	= str_replace('.00','',$rs->fields['banyak']);//number_format($rs->fields['banyak']);
					$data['tuslah']    	= str_replace('.00','',$rs->fields['embalase']);
					$data['kode_satuan'] = $rs->fields['kode_satuan'];
					$data['harga']    	= $rs->fields['harga_satuan'];
					$data['jamin']		=	$rs->fields['is_dijamin'];
					$subtotal = $data['qty'] * $data['harga'];
					$data['subtotal']  	= $subtotal;
					$data['stok_akhir'] = '';
					$data['signa'] = $rs->fields['signa'];
					$data['signaplus'] = $rs->fields['signa_tambahan'];
					$data['dosis'] = $rs->fields['dosis'];
					$data['warning'] = $rs->fields['peringatan'];
					$data['stok'] = '';
					$data['harga_std'] = '';
					$data['satuan_brg'] = '';
					$data['harga_prsh'] = '';

					// list obat/barang
					$_SESSION['input_brg'][$k]['racikan'][] = $data;
				}
				else
				{				
					$satuan = explode(' ',$rs->fields['allsatuan']);
					
					$sat = array();
					for($l=0;$l<count($satuan);$l++)
					{
					   $datas = explode(':', $satuan[$l]);
					   $sat[$datas[0]][] = $datas[1];
					}
					
					$kode_satuan = json_encode($sat);
					
					$data = array();
					$data['srowId'] = "node-".$i;
					$data['kode_brg']   = $rs->fields['kode_brg'];
					$data['nama_brg']   = stripslashes($rs->fields['nama_barang']);
					$data['qty']    	= str_replace('.00','',$rs->fields['banyak']);//number_format($rs->fields['banyak']);
					$data['tuslah']    	= str_replace('.00','',$rs->fields['embalase']);
					$data['kode_satuan'] = $rs->fields['kode_satuan'];
					$data['harga']    	= $rs->fields['harga_satuan'];
					$data['jamin']		=	$rs->fields['is_dijamin'];
					$subtotal = $data['qty'] * $data['harga'];
					$data['subtotal']  	= $subtotal;
					$data['stok_akhir'] = '';
					$data['signa'] = $rs->fields['signa'];
					$data['signaplus'] = $rs->fields['signa_tambahan'];
					$data['dosis'] = $rs->fields['dosis'];
					$data['warning'] = $rs->fields['peringatan'];
					$data['stok'] = ($stok+$banyak);
					$data['harga_std'] = $harga_std;
					$data['satuan_brg'] = $kode_satuan;
					$data['harga_prsh'] = $harga_prsh;

					// list obat/barang
					$_SESSION['input_brg'][] = $data;
				}
				if($rs->fields['asal_pasien']=='OTC')
				{	
					// patient
					$_SESSION['sessEmployee'][0] = $patient;
				}
				else if($rs->fields['asal_pasien']=='Rawat Inap')
				{
					// patient
					$_SESSION['sessPatient'][0] = $patient;				
				}
				else if($rs->fields['asal_pasien']=='Rawat Jalan')
				{
					// patient
					$_SESSION['sessOutPatient'][0] = $patient;
				}
				
				//print_r($patient);
				$sqlpuyer = "SELECT b.banyak,ltrim(get_satuan_custom(a.kode_brg)) AS allsatuan,a.* FROM transaksi_puyer_d a
								JOIN transaksi_d b ON (b.kode_trans_d=a.kode_trans_d)
								WHERE b.kode_trans_d=".$rs->fields['kode_trans_d'];
				#echo $sqlpuyer;
				$res = $base->dbQuery($sqlpuyer);
				
				if($res->numRows()>0)
				{
					$j=1;
					$arr = array();
					$nomor = ++$i;
					while(!$res->EOF)
					{						
						
						$stok = $base->dbGetOne("select get_item_qty('".rtrim($res->fields['kode_brg'])."',$kode_gk,'".$res->fields['kode_satuan']."','".$tanggal."') as qty");				
						$harga_std = $base->dbGetOne("SELECT selling FROM mst_harga_perusahaan dd WHERE (rtrim(dd.kode_brg)=rtrim('".$res->fields['kode_brg']."') AND dd.fgid=1 AND dd.hcid=0) LIMIT 1");
						if($rs->fields['ifirm_id']!='')
						{
							$harga_prsh = $base->dbGetOne("SELECT selling FROM mst_harga_perusahaan dd WHERE (rtrim(dd.kode_brg)=rtrim('".$res->fields['kode_brg']."') AND dd.fgid=$fgid AND dd.hcid=$hotel_classid) LIMIT 1");
						}

						$satuan = explode(' ',$res->fields['allsatuan']);
					
						$sat = array();
						for($l=0;$l<count($satuan);$l++)
						{
						   $datas = explode(':', $satuan[$l]);
						   $sat[$datas[0]][] = $datas[1];
						}
						
						$kode_satuan = json_encode($sat);
												
						if($res->fields['kode_brg']!='OBT00000') $arr['parentId'] = "node-".($nomor-1);
						$arr['srowId'] = ($res->fields['kode_brg']=='OBT00000')?"node-".($nomor):"node-".($nomor-1)."-".$j;
						$arr['nama'] = stripslashes($res->fields['nama_barang']);
						$arr['kode_brg']   = ($res->fields['kode_brg']=='OBT00000')?'':$res->fields['kode_brg'];
						$arr['nama_brg']   = stripslashes($res->fields['nama_barang']);
						$arr['qty']    	=  str_replace('.00','',$res->fields['banyak']);//number_format($res->fields['banyak']);
						$arr['tuslah']    	= str_replace('.00','',$res->fields['embalase']);				
						$arr['kode_satuan']	= $res->fields['kode_satuan'];
						$arr['harga']    	=  $res->fields['harga_satuan'];
						$arr['jamin']    	=  $res->fields['is_dijamin'];	
						$subtotal = $arr['qty'] * $arr['harga'];
						$arr['subtotal']  	= $subtotal;						
						$arr['signa'] = '';
						$arr['signaplus'] = '';
						$arr['dosis'] = '';
						$arr['warning'] = '';
						$arr['stok'] = ($stok+$res->fields['banyak']);
						$arr['harga_std'] = $harga_std;
						$arr['satuan_brg'] = $kode_satuan;
						$arr['harga_prsh'] = $harga_prsh;
						
						
						$_SESSION['input_brg'][$k]['racikan'][] = $arr;
						$j++;
						
						$res->moveNext();
					}
				}
				$rs->moveNext();
				$i++;
				$k++;
			}
			/*echo '<pre>';
			print_r($_SESSION['sessEmployee']);
			echo '</pre>';*/
		} // END OF EDIT RESEP

		$image = '';
		$errms = '';		
		$def_row = '<tr id="1_0">									
						<td type="ro">1</td>
						<td type="ro"></td>
						<td type="ch" style="text-align:center"></td>
						<td type="ro"></td>
						<td type="ed"></td>
						<td id="kdsatuan" type="ro"></td>
						<td align="right" type="ro"></td>
						<td type="ro" align="right"></td>
						<td align="right" type="math">=c4*c6+c7</td>
						<td type="coro"></td>
						<td type="coro"></td>
						<td type="coro"></td>									
						<td type="coro"></td>
						<td style="display:none;" type="ed"></td>
						<td style="display:none;" type="ed"></td>
						<td style="display:none;" type="ed"></td>
						<td style="display:none;" type="ed"></td>
						<td style="display:none;" type="ed"></td>
						<td style="display:none;" type="ed"></td>
						<td style="display:none;" type="ed"></td>
					</tr>';
		//$def_row = '';
		
		if($this->get_var('actInp') == '' && $this->get_var('mode')!='edit_resep')
		{			
			$_SESSION['input_brg'] = array();
			$tpl->assignDynamic('row', array('VROW' => $def_row));			
			$tpl1->assignDynamic('racikan',array('VRACIKAN' => ''));
		} 
		elseif(($this->get_var('actInp') == 'deleteSuccess' && empty($_SESSION['input_brg'])) || ($this->get_var('actInp') == 'deleteSuccess' && $this->get_var('mode') == 'edit_resep'))
		{
			$tpl->assignDynamic('row', array('VROW' => $def_row));
			$tpl1->assignDynamic('racikan',array('VRACIKAN' => ''));
		}
		else
		{			
			//print_r($this->Q);
			if($this->get_var('actInp') == 'insert') 
			{	
				//echo 'kadieu';			
				//init new value to session	
				// check yagn kosong
				if(isset($_SESSION['input_brg']))
				{
					foreach ($_SESSION['input_brg'] as $k=>$v) 
					{				
						if( $v['kode_brg']==''
								&& $v['nama_brg']==''
								&& $v['qty']==''
								&& $v['kode_satuan']==''
								&& $v['harga']==''
								&& !isset($v['racikan'])
							) {
								array_splice($_SESSION['input_brg'],$k);
						}										
					}
				}			
				
				if($this->get_var('md')=='dailydose' && $this->get_var('kode_brg')=='')
				{					
					$kode = $this->get_var('kode_trans_daily');
					$sql = "SELECT ltrim(get_satuan_custom(b.kode_brg)) AS allsatuan,b.*
							,a.kode_trans,a.no_resep,a.asal_pasien,a.norm,b.kode_brg
							,b.banyak,b.kode_satuan,b.signa,b.kode_trans_d,b.nama_barang
							,b.duration,b.status,d.selling as harga
							,c.ifirm_id,c.is_inpatient,c.current_bed_nr as hbid,a.kode_gk
							FROM transaksi_daily a
							JOIN transaksi_daily_d b ON (a.kode_trans=b.kode_trans)
							JOIN regpatient c ON (a.noreg_new=c.no_reg)							
							LEFT JOIN mst_harga_perusahaan d ON (b.kode_brg=d.kode_brg AND d.fgid=1 AND d.hcid=0) 					
							WHERE a.kode_trans = '$kode'
							ORDER BY b.kode_brg";
					#echo "<pre>$sql</pre>";
					$rs = $base->dbquery($sql);
					$i = 1;
					$data = array();
					$tanggal = date('Y-m-d');					
					while(!$rs->EOF)
					{
						$kode_gk = $rs->fields['kode_gk'];
						$stok = $base->dbGetOne("select get_item_qty('".rtrim($rs->fields['kode_brg'])."',$kode_gk,'".$rs->fields['kode_satuan']."','".$tanggal."') as qty");						
						
						if($rs->fields['is_inpatient']=='t') {						
							$hcid = $base->dbGetOne("SELECT hcid FROM vhotel_bed WHERE hbid=".$rs->fields['hbid']);											
							$asal = $base->getLang('Rawat Inap');
						} else {						
							$asal = $base->getLang('Rawat Jalan');						
						}
						
						
						if($rs->fields['ifirm_id']!='')
						{						
							$hotel_classid = ($rs->fields['is_inpatient']=='t')?$hcid:0;
							$firm_id = $rs->fields['ifirm_id'];
							$fgid = $base->dbGetOne("SELECT fgid FROM insurance_firm WHERE ifirm_id=$firm_id");
							$harga_prsh = $base->dbGetOne("SELECT selling FROM mst_harga_perusahaan dd WHERE (rtrim(dd.kode_brg)=rtrim('".$rs->fields['kode_brg']."') AND dd.fgid=$fgid AND dd.hcid=$hotel_classid) LIMIT 1");
						}
						
												
						if(strstr($rs->fields['status'], 'STOP' ))
						{
							$rs->moveNext();
						}

						$s = "select SUM(a.banyak) as jml 
								from transaksi_d a, transaksi b, 
								transaksi_daily c 
								where a.kode_trans=b.kode_trans 
								AND b.kode_trans_daily=c.kode_trans
								AND c.kode_trans='$kode' AND a.kode_brg='".$rs->fields['kode_brg']."'";
						//echo $s;
						$r = $base->dbquery($s);		
						
						$jmlperhari = ($rs->fields['banyak']*$rs->fields['duration']);
						$total = ($rs->fields['jumlah']*$rs->fields['banyak']*$rs->fields['duration']);
						
						
						if($r->fields['jml']!='' && $r->fields['jml']==$total)
						{							
							$rs->moveNext();
							$s = "select SUM(a.banyak) as jml 
								from transaksi_d a, transaksi b, 
								transaksi_daily c 
								where a.kode_trans=b.kode_trans 
								AND b.kode_trans_daily=c.kode_trans
								AND c.kode_trans='$kode' AND a.kode_brg='".$rs->fields['kode_brg']."'";
							//echo $s;
							$r = $base->dbquery($s);
						}
						
						$banyak = str_replace('.00','',$rs->fields['banyak']);
						$jumlah = str_replace('.00','',$rs->fields['jumlah']);
						$qty = ($banyak*$jumlah);
						
						$satuan = explode(' ',$rs->fields['allsatuan']);
					
						$sat = array();
						for($l=0;$l<count($satuan);$l++)
						{
						   $datas = explode(':', $satuan[$l]);
						   $sat[$datas[0]][] = $datas[1];
						}
						
						$kode_satuan = json_encode($sat);
						
						if($r->numRows()>0)
						{
							$qty = ($qty - $r->fields['jml']);
						}						

						$data[$i]['srowId'] = "node-".$i;
						$data[$i]['kode_brg']   = $rs->fields['kode_brg'];
						$data[$i]['nama_brg']   = $rs->fields['kode_brg'].'-'.stripslashes($rs->fields['nama_barang']);
						$data[$i]['qty']    	=  $qty;
						$data[$i]['tuslah']    	= $this->get_var('tuslah');
						$data[$i]['kode_satuan']	= $rs->fields['kode_satuan'];
						$data[$i]['harga']    	= $rs->fields['harga'];
						$data[$i]['jamin']    	= $rs->fields['is_dijamin'];
							
						$subtotal = $data[$i]['qty'] * $data[$i]['harga'];
						$data[$i]['subtotal']  	= $subtotal;
						$data[$i]['stok_akhir'] = $this->get_var('stok');
						$data[$i]['signa'] = $rs->fields['signa'];
						$data[$i]['signaplus'] = $rs->fields['signa_tambahan'];
						$data[$i]['dosis'] = $rs->fields['dosis'];
						$data[$i]['warning'] = $rs->fields['peringatan'];
						$data[$i]['stok'] = $stok;
						$data[$i]['harga_std'] = $rs->fields['harga'];
						$data[$i]['satuan_brg'] = $kode_satuan;
						$data[$i]['harga_prsh'] = $harga_prsh;			
						$i++;
						$rs->moveNext();						
					}
					//print_r($data);
				}
				else
				{
					$data = array();					
					$data['srowId'] = $rowId;
					$data['kode_brg']   = $kode_brg;
					$data['nama_brg']   = stripslashes($this->get_var('nama_brg'));
					$data['qty']    	= $this->get_var('qty', 0);
					$data['tuslah']    	= $this->get_var('tuslah');
					$data['kode_satuan']	= $this->get_var('satuan');
					$data['harga']    	= str_replace('.','',$this->get_var('harga', 0));
					$data['jamin']    	= $this->get_var('jamin');
					
					$subtotal = $data['qty'] * $data['harga'];
					$data['subtotal']  	= $subtotal;
					$data['stok_akhir'] = $this->get_var('stok');
					$data['signa'] = $this->get_var('signa');
					$data['signaplus'] = $this->get_var('signaplus');
					$data['dosis'] = $this->get_var('dosis');
					$data['warning'] = $this->get_var('warning');
					$data['stok'] = $this->get_var('stok');
					$data['harga_std'] = str_replace('.','',$this->get_var('harga_std'));
					$data['satuan_brg'] = stripslashes($this->get_var('kode_satuan'));
					$data['harga_prsh'] = str_replace('.','',$this->get_var('harga_prsh'));
				}
			} 
			elseif($this->get_var('actInp') == 'update') 
			{				
				//$this->_updateSession($base, $tpl);
				#return '';
			} 
			elseif($this->get_var('actInp') == 'save') 
			{				
				$this->sub_actTransaction($base);
				return '';
			}
			elseif($this->get_var('actInp') == 'save_debug') 
			{								
				$this->sub_actTransaction_debug($base);
				return '';
			}
			elseif($this->get_var('actInp') == 'insert_racikan') 
			{
				if ($this->_duplicate_record($this->get_var('kode_brg'),1))
				{
					// do nothing
					//echo 'kadieo';
				}
				else
				{
					$arr = array();								
					$arr['nama'] = stripslashes($this->get_var('nama'));
					$arr['kode_brg']   = $kode_brg;
					$arr['nama_brg']   = stripslashes($this->get_var('nama_brg'));
					$arr['qty']    	= $this->get_var('qty', 0);
					$arr['tuslah']    	= $this->get_var('tuslah');				
					$arr['kode_satuan']	= $this->get_var('satuan');
					$arr['harga']    	= str_replace('.','',$this->get_var('harga', 0));
					$arr['jamin']   = $this->get_var('jamin');	
					$subtotal = $arr['qty'] * $arr['harga'];
					$arr['subtotal']  	= $subtotal;
					$arr['stok_akhir'] = $this->get_var('stok');
					$arr['signa'] = $this->get_var('signa');
					$arr['signaplus'] = $this->get_var('signaplus');
					$arr['dosis'] = $this->get_var('dosis');
					$arr['warning'] = $this->get_var('warning');
					$arr['stok'] = $this->get_var('stok');
					$arr['harga_std'] = str_replace('.','',$this->get_var('harga_std'));
					$arr['satuan_brg'] = stripslashes($this->get_var('kode_satuan'));
					$arr['harga_prsh'] = str_replace('.','',$this->get_var('harga_prsh'));
					//$data['racikan'][] = $arr;
					// header
						
					if($racik!='' && $racik>0 && $parentId!='')
					{						
						$arr['srowId'] = $parentId.'-'.$racik;
						$arr['parentId'] = $parentId;
						foreach ($_SESSION['input_brg'] as $k=>$v) 
						{						
							if (array_key_exists('racikan', $_SESSION['input_brg'][$k])) 
							{
								if($parentId==$v['racikan'][0]['srowId'])
									$_SESSION['input_brg'][$k]['racikan'][] = $arr;
							}
						}										
					}
					else
					{
						//$arr['parentId'] = $rowId;
						$arr['srowId'] = $rowId;
						$_SESSION['input_brg'][]['racikan'][] = $arr;
					}
				}
			}
				
			if ($this->_duplicate_record($this->get_var('kode_brg')))
				$errmsg .= "\nWarning: Data yang sama telah berada dalam list.";			
						
			if ($errmsg == '' && $this->get_var('actInp')=='insert' && ($this->get_var('md')=='' || $this->get_var('md')=='edit_resep'))//valid
			{				
				$_SESSION['input_brg'][] = $data;
			}
			else if($errmsg == '' && $this->get_var('actInp')=='insert' && $this->get_var('md')=='dailydose')
			{
				if($this->get_var('kode_brg')=='')
				{
					for($i=1;$i<=count($data);$i++)
					{					
						$_SESSION['input_brg'][] = $data[$i];
					}
				}
				else
				{
					$_SESSION['input_brg'][] = $data;
				}
			}
			else if($errmsg != '' && $this->get_var('actInp')=='insert')
			{
				#echo $errmsg;
				//echo 'kesini';
				/*if(isset($_SESSION['input_brg']))
				{
					foreach ($_SESSION['input_brg'] as $k=>$v) 
					{										
						if( $v['kode_brg']=="{$this->get_var('kode_brg')}"															
								&& !isset($v['racikan'])
							) {
								//array_splice($_SESSION['input_brg'],$k,1);
								array_replace_recursive($_SESSION['input_brg'],$_SESSION['input_brg'][$k]
						}										
					}
				}*/
				//remove heula ?
				//$_SESSION['input_brg'] = array();
				//$_SESSION['input_brg'][] = $data;
				// do nothing aja kali yah....
			}
			
			#print_r($data);
			
			
			#echo '<br>kadieu</b>';
			$z = 1;
			$w = 0;
			
			foreach ($_SESSION['input_brg'] as $k=>$v) 
			{
				$racikan_header='';
				if($v['kode_brg']=='OBT00000') $racikan_header = '#';
				$vrow = '<tr id="'.$v['srowId'].'">										
					<td type="ro">'.($k+1).'</td>
					<td type="ro">'.$racikan_header.'</td>
					<td type="ch" style="text-align:center"></td>
					<td type="ro">'.stripslashes($v['nama_brg']).'</td>
					<td type="ed">'.$v['qty'].'</td>
					<td id="kdsatuan" type="ro">'.$v['kode_satuan'].'</td>
					<td align="right" type="ro">'.$v['harga'].'</td>
					<td type="ro" align="right">'.$v['tuslah'].'</td>
					<td align="right" type="math">=c4*c6+c7</td>
					<td type="coro">'.$v['signa'].'</td>
					<td type="coro">'.$v['signaplus'].'</td>
					<td type="coro">'.$v['dosis'].'</td>
					<td type="coro">'.$v['warning'].'</td>										
					<td style="display:none;" type="ed">'.$v['kode_brg'].'</td>
					<td style="display:none;" type="ed">'.$v['reff_date'].'</td>
					<td style="display:none;" type="ed">'.$v['jamin'].'</td>
					<td style="display:none;" type="ed">'.$v['stok'].'</td>
					<td style="display:none;" type="ed">'.$v['harga_std'].'</td>
					<td style="display:none;" type="ed">'.$v['satuan_brg'].'</td>
					<td style="display:none;" type="ed">'.$v['harga_prsh'].'</td>
					</tr>';
						
				if($v['kode_brg']!='')
				{
					$tpl->assignDynamic('row',array('VROW' => $vrow));
				}
				else
				{
					$tpl->assignDynamic('row',array('VROW' => ''));
				}
				//if($this->get_var('mode')=='edit_resep' || $this->get_var('md')=='edit_resep') $k=($k+1);
				if($v['racikan'] && is_array($v['racikan'])) 
				{
					$head = ++$k;
					$x = 0;
					foreach ($v['racikan'] as $kk=>$vv) 
					{
						$count = ++$k;													
						if($vv['parentId']!='') // isi detail racikan
						{
							//$tambahan = '-'.$racik.'" class="'.($kk+1).'" title="'.$vv['parentId'];
							$trId = $vv['srowId'].'" class="'.($kk+1).'" title="'.$vv['parentId'];
							$image = '<img src="images/tree1.gif" border="0" style="border:none;">';
							$nomor = ($head).'.'.($kk);
							$nama = stripslashes($vv['nama_brg']);							
						}
						elseif($vv['parentId']=='')
						{
							// header racikan
							//$tambahan = '" class="'.($kk+1).'" title="'.$vv['srowId'];							
							$trId = $vv['srowId'].'" class="'.($kk+1).'" title="'.$vv['srowId'];
							$image = $head;
							$nomor = '';
							$nama = $vv['nama'];							
						}
												
						//$this->_updateSessions2($v['racikan']);							
						//$vracikan_blank = '<tr id="'.$vv['srowId'].$tambahan.'">
						$vracikan_blank = '<tr id="'.$trId.'">									
							<td type="ro">'.$image.'</td>
							<td type="ro">'.$nomor.'</td>
							<td type="ch" style="text-align:center"></td>
							<td type="ro">'.$nama.'</td>
							<td type="ed">'.$vv['qty'].'</td>
							<td id="kdsatuan" type="ro">'.$vv['kode_satuan'].'</td>
							<td align="right" type="ro">'.$vv['harga'].'</td>
							<td type="ro" align="right">'.$vv['tuslah'].'</td>
							<td align="right" type="math">=c4*c6+c7</td>
							<td type="coro">'.$vv['signa'].'</td>
							<td type="coro">'.$vv['signaplus'].'</td>
							<td type="coro">'.$vv['dosis'].'</td>
							<td type="coro">'.$vv['warning'].'</td>
							<td style="display:none;" type="ed">'.$vv['kode_brg'].'</td>
							<td style="display:none;" type="ed">'.$vv['reff_date'].'</td>
							<td style="display:none;" type="ed">'.$vv['jamin'].'</td>
							<td style="display:none;" type="ed">'.$vv['stok'].'</td>
							<td style="display:none;" type="ed">'.$vv['harga_std'].'</td>
							<td style="display:none;" type="ed">'.$vv['satuan_brg'].'</td>
							<td style="display:none;" type="ed">'.$vv['harga_prsh'].'</td>
							</tr>';
						$tpl1->assignDynamic('racikan', array('VRACIKAN' => $vracikan."\r\n".$vracikan_blank));
						$tpl1->parseConcatDynamic('racikan');
						$x++;
					}				
				} 
				else 
				{
					$tpl1->assignDynamic('racikan', array('VRACIKAN' => ''));
					$tpl1->parseConcatDynamic('racikan');
				}				
				$tpl->parseConcatDynamic('row');
				$tpl2->emptyParsedPage();
			  $z++;
			  $w++;
			}
		}	
		$this->_static_transaksi_apotek($base, $tpl);
		$this->_dynamic_transaksi_apotek($base, $tpl, $rs);
		
		#echo '<pre>';
		#print_r($_SESSION['input_brg']);
		#echo '</pre>';
		
		$this->tpl = $tpl;
	}/*}}}*/	
	
	function sub_transaksi_apotek_GRID($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('transaksi_farmasi_add.html');
		$tpl1 =& $tpl->defineDynamicBlock('row');
		$tpl2 =& $tpl1->defineDynamicBlock('racikan');
		$kode_trans = $this->get_var('kode_trans');
		$kode_brg = $this->get_var('kode_brg');
		$rowId = $this->get_var('rid');
		$parentId = $this->get_var('parentid');
		$racik = $this->get_var('racik');	
		$gridx = $this->get_var('lists');

		if($this->get_var('info')=='clear')
		{			
			$_SESSION['sessPatient'] = null;
			$_SESSION['sessOutPatient'] = null;
			$_SESSION['sessEmployee'] = null;			
		}
		
		if($this->get_var('mode')=='edit_resep' && $this->get_var('actInp') != 'deleteSuccess') // jika mode edit maka isi datanya ke session
		{			
			//clear up the session
			$_SESSION['sessPatient'] = null;
			$_SESSION['sessOutPatient'] = null;
			$_SESSION['sessEmployee'] = null;

			$tanggal = $this->get_var('tgl');
			$kode_gk = $this->get_var('kode_gk');
			$kode = $this->get_var('kode');
			//$sql = "SELECT a.*,b.* FROM transaksi a, transaksi_d b 
				//		WHERE DATE(a.tanggal) ='$tanggal' AND a.kode_trans=$kode AND kode_gk=$kode_gk";
			$sql = "SELECT a.banyak,ltrim(get_satuan_custom(a.kode_brg)) AS allsatuan,a.*,b.*,d.name_short
					,c.doctor_id AS kode_dr,c.pid,c.is_inpatient
					,c.ifirm_id,c.current_bed_nr as hbid,d.did 
					FROM transaksi_d a
						LEFT JOIN transaksi b ON (b.kode_trans=a.kode_trans)
						JOIN regpatient c ON (b.noreg=c.regpid)
						JOIN department d ON (d.did=c.current_dept_nr)
					WHERE 
						DATE(b.tanggal) ='$tanggal' AND b.kode_trans=$kode AND b.kode_gk=$kode_gk";
			#echo $sql;
			$rs = $base->dbQuery($sql);
			
			if($rs->EOF)
			{
				$tpl->Assign('Error','Tidak ada Data');
			}
			$i = 1;
			$k = 0;
			while(!$rs->EOF)
			{
				if($rs->fields['kode_brg']!='OBT00000')
				{
					$banyak = $rs->fields['banyak'];
				}
				$noreg = $base->dbGetOne("SELECT no_reg FROM regpatient WHERE regpid='{$rs->fields['noreg']}'");
				$stok = $base->dbGetOne("select get_item_qty('".rtrim($rs->fields['kode_brg'])."',$kode_gk,'".$rs->fields['kode_satuan']."','".$tanggal."') as qty");				
				$harga_std = $base->dbGetOne("SELECT selling FROM mst_harga_perusahaan dd WHERE (rtrim(dd.kode_brg)=rtrim('".$rs->fields['kode_brg']."') AND dd.fgid=1 AND dd.hcid=0) LIMIT 1");
				
				
				if($rs->fields['is_inpatient']=='t') {
					$sqd = "SELECT class_name || ' ' || bed_prefix FROM vhotel_bed WHERE hbid=".$rs->fields['hbid'];
					$hcid = $base->dbGetOne("SELECT hcid FROM vhotel_bed WHERE hbid=".$rs->fields['hbid']);					
					$vdept = $base->dbGetOne($sqd);
					$asal = $base->getLang('Rawat Inap');
				} else {
					$vdept = $rs->fields['name_short'];
					$asal = $base->getLang('Rawat Jalan');
					//$hcid = 0;//$rs->fields['did'];
					$hcid = ($rs->fields['did']!='')?$rs->fields['did']:0;
				}
			
				if($rs->fields['ifirm_id']!='')
				{
					$hotel_classid = ($rs->fields['is_inpatient']=='t')?$hcid:0;
					$firm_id = $rs->fields['ifirm_id'];
					$fgid = $base->dbGetOne("SELECT fgid FROM insurance_firm WHERE ifirm_id=$firm_id");
					$harga_prsh = $base->dbGetOne("SELECT selling FROM mst_harga_perusahaan dd WHERE (rtrim(dd.kode_brg)=rtrim('".$rs->fields['kode_brg']."') AND dd.fgid=$fgid AND dd.hcid=$hotel_classid) LIMIT 1");
				}
			
				$patient = array();
				$patient['norm'] = $this->get_medical_record_id($rs->fields['pid']);
				$patient['no_reg'] = $noreg;
				$patient['nama_pasien'] = $rs->fields['nama_pasien'];
				$patient['no_telp'] = $rs->fields['notlp'];
				$patient['asal_pasien'] = $rs->fields['asal_pasien'];
				if($rs->fields['ifirm_id']==0 || $rs->fields['ifirm_id']=='')
				{ 
					$tipe = 'PASIEN UMUM';
					$ifirm_name = '';
				}
				else 
				{
					$tipe = 'PASIEN PERUSAHAAN';
					$ifirm_name = $this->get_firm_name($base,$rs->fields['ifirm_id']);
				}		
				$patient['tipe_pasien'] = $tipe;
				$patient['dept'] = $vdept;
				$patient['penjamin'] = $ifirm_name;
				$patient['dr_id'] = $rs->fields['kode_dr'];
				$patient['dr_luar'] = $rs->fields['dr_luar'];
				$patient['hcid'] = $hcid;
				$patient['ifirm_id'] = $rs->fields['ifirm_id'];						
				$patient['jml_lbr_resep'] = $rs->fields['jml_lbr_resep'];
				$patient['pid'] = $rs->fields['pid'];
				//echo ">>".$z."<br />";
				if($rs->fields['kode_brg']=='OBT00000')
				{
					$data = array();
					$data['srowId'] = "node-".($i);
					$data['kode_brg']   = '';
					$data['nama']   = stripslashes($rs->fields['nama_barang']);
					$data['nama_brg']   = stripslashes($rs->fields['nama_barang']);
					$data['qty']    	= str_replace('.00','',$rs->fields['banyak']);//number_format($rs->fields['banyak']);
					$data['tuslah']    	= str_replace('.00','',$rs->fields['embalase']);
					$data['kode_satuan'] = $rs->fields['kode_satuan'];
					$data['harga']    	= $rs->fields['harga_satuan'];
					$data['jamin']		=	$rs->fields['is_dijamin'];
					$subtotal = $data['qty'] * $data['harga'];
					$data['subtotal']  	= $subtotal;
					$data['stok_akhir'] = '';
					$data['signa'] = $rs->fields['signa'];
					$data['signaplus'] = $rs->fields['signa_tambahan'];
					$data['dosis'] = $rs->fields['dosis'];
					$data['warning'] = $rs->fields['peringatan'];
					$data['stok'] = '';
					$data['harga_std'] = '';
					$data['satuan_brg'] = '';
					$data['harga_prsh'] = '';

					// list obat/barang
					$_SESSION['input_brg'][$k]['racikan'][] = $data;
				}
				else
				{				
					$satuan = explode(' ',$rs->fields['allsatuan']);
					
					$sat = array();
					for($l=0;$l<count($satuan);$l++)
					{
					   $datas = explode(':', $satuan[$l]);
					   $sat[$datas[0]][] = $datas[1];
					}
					
					$kode_satuan = json_encode($sat);
					
					$data = array();
					$data['srowId'] = "node-".$i;
					$data['kode_brg']   = $rs->fields['kode_brg'];
					$data['nama_brg']   = stripslashes($rs->fields['nama_barang']);
					$data['qty']    	= str_replace('.00','',$rs->fields['banyak']);//number_format($rs->fields['banyak']);
					$data['tuslah']    	= str_replace('.00','',$rs->fields['embalase']);
					$data['kode_satuan'] = $rs->fields['kode_satuan'];
					$data['harga']    	= $rs->fields['harga_satuan'];
					$data['jamin']		=	$rs->fields['is_dijamin'];
					$subtotal = $data['qty'] * $data['harga'];
					$data['subtotal']  	= $subtotal;
					$data['stok_akhir'] = '';
					$data['signa'] = $rs->fields['signa'];
					$data['signaplus'] = $rs->fields['signa_tambahan'];
					$data['dosis'] = $rs->fields['dosis'];
					$data['warning'] = $rs->fields['peringatan'];
					$data['stok'] = ($stok+$banyak);
					$data['harga_std'] = $harga_std;
					$data['satuan_brg'] = $kode_satuan;
					$data['harga_prsh'] = $harga_prsh;

					// list obat/barang
					$_SESSION['input_brg'][] = $data;
				}
				if($rs->fields['asal_pasien']=='OTC')
				{	
					// patient
					$_SESSION['sessEmployee'][0] = $patient;
				}
				else if($rs->fields['asal_pasien']=='Rawat Inap')
				{
					// patient
					$_SESSION['sessPatient'][0] = $patient;				
				}
				else if($rs->fields['asal_pasien']=='Rawat Jalan')
				{
					// patient
					$_SESSION['sessOutPatient'][0] = $patient;
				}
				
				//print_r($patient);
				$sqlpuyer = "SELECT b.banyak,ltrim(get_satuan_custom(a.kode_brg)) AS allsatuan,a.* FROM transaksi_puyer_d a
								JOIN transaksi_d b ON (b.kode_trans_d=a.kode_trans_d)
								WHERE b.kode_trans_d=".$rs->fields['kode_trans_d'];
				#echo $sqlpuyer;
				$res = $base->dbQuery($sqlpuyer);
				
				if($res->numRows()>0)
				{
					$j=1;
					$arr = array();
					$nomor = ++$i;
					while(!$res->EOF)
					{						
						
						$stok = $base->dbGetOne("select get_item_qty('".rtrim($res->fields['kode_brg'])."',$kode_gk,'".$res->fields['kode_satuan']."','".$tanggal."') as qty");				
						$harga_std = $base->dbGetOne("SELECT selling FROM mst_harga_perusahaan dd WHERE (rtrim(dd.kode_brg)=rtrim('".$res->fields['kode_brg']."') AND dd.fgid=1 AND dd.hcid=0) LIMIT 1");
						if($rs->fields['ifirm_id']!='')
						{
							$harga_prsh = $base->dbGetOne("SELECT selling FROM mst_harga_perusahaan dd WHERE (rtrim(dd.kode_brg)=rtrim('".$res->fields['kode_brg']."') AND dd.fgid=$fgid AND dd.hcid=$hotel_classid) LIMIT 1");
						}

						$satuan = explode(' ',$res->fields['allsatuan']);
					
						$sat = array();
						for($l=0;$l<count($satuan);$l++)
						{
						   $datas = explode(':', $satuan[$l]);
						   $sat[$datas[0]][] = $datas[1];
						}
						
						$kode_satuan = json_encode($sat);
												
						if($res->fields['kode_brg']!='OBT00000') $arr['parentId'] = "node-".($nomor-1);
						$arr['srowId'] = ($res->fields['kode_brg']=='OBT00000')?"node-".($nomor):"node-".($nomor-1)."-".$j;
						$arr['nama'] = stripslashes($res->fields['nama_barang']);
						$arr['kode_brg']   = ($res->fields['kode_brg']=='OBT00000')?'':$res->fields['kode_brg'];
						$arr['nama_brg']   = stripslashes($res->fields['nama_barang']);
						$arr['qty']    	=  str_replace('.00','',$res->fields['banyak']);//number_format($res->fields['banyak']);
						$arr['tuslah']    	= str_replace('.00','',$res->fields['embalase']);				
						$arr['kode_satuan']	= $res->fields['kode_satuan'];
						$arr['harga']    	=  $res->fields['harga_satuan'];
						$arr['jamin']    	=  $res->fields['is_dijamin'];	
						$subtotal = $arr['qty'] * $arr['harga'];
						$arr['subtotal']  	= $subtotal;						
						$arr['signa'] = '';
						$arr['signaplus'] = '';
						$arr['dosis'] = '';
						$arr['warning'] = '';
						$arr['stok'] = ($stok+$res->fields['banyak']);
						$arr['harga_std'] = $harga_std;
						$arr['satuan_brg'] = $kode_satuan;
						$arr['harga_prsh'] = $harga_prsh;
						
						
						$_SESSION['input_brg'][$k]['racikan'][] = $arr;
						$j++;
						
						$res->moveNext();
					}
				}
				$rs->moveNext();
				$i++;
				$k++;
			}
		} // END OF EDIT RESEP

		$image = '';
		$errms = '';		
		$def_row = '<tr id="node-0">									
						<td type="ro">1</td>
						<td type="ro"></td>
						<td type="ch" style="text-align:center"></td>
						<td></td>
						<td type="ed"></td>
						<td id="kdsatuan" type="ed"></td>
						<td align="right" type="ro"></td>
						<td type="ro" align="right"></td>
						<td align="right" type="math">=c4*c6+c7</td>
						<td type="coro"></td>
						<td type="coro"></td>
						<td type="coro"></td>									
						<td type="coro"></td>
						<td style="display:none;" type="ed"></td>
						<td style="display:none;" type="ed"></td>
						<td style="display:none;" type="ed"></td>
						<td style="display:none;" type="ed"></td>
						<td style="display:none;" type="ed"></td>
						<td style="display:none;" type="ed"></td>
						<td style="display:none;" type="ed"></td>
						<td style="display:none;" type="ed"></td>
						<td style="display:none;" type="ed"></td>
						<td style="display:none;" type="ed"></td>
					</tr>';
		//$def_row = '';
		
		if($this->get_var('actInp') == '' && $this->get_var('mode')!='edit_resep')
		{
			$tpl->assignDynamic('row', array('VROW' => $def_row));			
			$tpl1->assignDynamic('racikan',array('VRACIKAN' => ''));
		} 
		elseif(($this->get_var('actInp') == 'deleteSuccess' && empty($_SESSION['input_brg'])) || ($this->get_var('actInp') == 'deleteSuccess' && $this->get_var('mode') == 'edit_resep'))
		{
			$tpl->assignDynamic('row', array('VROW' => $def_row));
			$tpl1->assignDynamic('racikan',array('VRACIKAN' => ''));
		}
		else
		{			
			//print_r($this->Q);
			if($this->get_var('actInp') == 'insert') 
			{					
				//echo 'kadieu';			
				//init new value to session	
				// check yagn kosong
				if(isset($gridx))
				{
					foreach ($gridx as $k=>$v) 
					{				
						if($v[13]==''
								&& $v[3]==''
								&& $v[4]==''
								&& $v[5]==''
								&& $v[6]==''
								//&& $v[1]!=''
							) {
								array_splice($gridx,$k);
						}										
					}
				}			
				
				if($this->get_var('md')=='dailydose' && $this->get_var('kode_brg')=='')
				{					
					$kode = $this->get_var('kode_trans_daily');
					$sql = "SELECT ltrim(get_satuan_custom(b.kode_brg)) AS allsatuan,b.*
							,a.kode_trans,a.no_resep,a.asal_pasien,a.norm,b.kode_brg
							,b.banyak,b.kode_satuan,b.signa,b.kode_trans_d,b.nama_barang
							,b.duration,b.status,d.selling as harga
							,c.ifirm_id,c.is_inpatient,c.current_bed_nr as hbid,a.kode_gk
							FROM transaksi_daily a
							JOIN transaksi_daily_d b ON (a.kode_trans=b.kode_trans)
							JOIN regpatient c ON (a.noreg_new=c.no_reg)							
							LEFT JOIN mst_harga_perusahaan d ON (b.kode_brg=d.kode_brg AND d.fgid=1 AND d.hcid=0) 					
							WHERE a.kode_trans = '$kode'
							ORDER BY b.kode_brg";
					#echo $sql;
					$rs = $base->dbquery($sql);
					$i = 1;
					$data = array();
					$tanggal = date('Y-m-d');					
					while(!$rs->EOF)
					{
						$kode_gk = $rs->fields['kode_gk'];
						$stok = $base->dbGetOne("select get_item_qty('".rtrim($rs->fields['kode_brg'])."',$kode_gk,'".$rs->fields['kode_satuan']."','".$tanggal."') as qty");
						
						if($rs->fields['is_inpatient']=='t') {						
							$hcid = $base->dbGetOne("SELECT hcid FROM vhotel_bed WHERE hbid=".$rs->fields['hbid']);											
							$asal = $base->getLang('Rawat Inap');
						} else {						
							$asal = $base->getLang('Rawat Jalan');						
						}
						
						
						if($rs->fields['ifirm_id']!='')
						{						
							$hotel_classid = ($rs->fields['is_inpatient']=='t')?$hcid:0;
							$firm_id = $rs->fields['ifirm_id'];
							$fgid = $base->dbGetOne("SELECT fgid FROM insurance_firm WHERE ifirm_id=$firm_id");
							$harga_prsh = $base->dbGetOne("SELECT selling FROM mst_harga_perusahaan dd WHERE (rtrim(dd.kode_brg)=rtrim('".$rs->fields['kode_brg']."') AND dd.fgid=$fgid AND dd.hcid=$hotel_classid) LIMIT 1");
						}
												
						if(strstr($rs->fields['status'], 'STOP' ))
						{
							$rs->moveNext();
						}
						
						$banyak = str_replace('.00','',$rs->fields['banyak']);
						$jumlah = str_replace('.00','',$rs->fields['jumlah']);
						$qty = ($banyak*$jumlah);


						$s = "select SUM(a.banyak) as jml 
								from transaksi_d a, transaksi b, 
								transaksi_daily c 
								where a.kode_trans=b.kode_trans 
								AND b.kode_trans_daily=c.kode_trans
								AND c.kode_trans='$kode' AND a.kode_brg='".$rs->fields['kode_brg']."'";
						//echo $s;
						$r = $base->dbquery($s);		
						
						$jmlperhari = ($rs->fields['qty']*$rs->fields['duration']);
						$total = ($rs->fields['jumlah']*$rs->fields['qty']*$rs->fields['duration']);
						
						if($r->fields['jml']===$total)
						{
							$rs->moveNext();
						}
						
						$satuan = explode(' ',$rs->fields['allsatuan']);
					
						$sat = array();
						for($l=0;$l<count($satuan);$l++)
						{
						   $datas = explode(':', $satuan[$l]);
						   $sat[$datas[0]][] = $datas[1];
						}
						
						$kode_satuan = json_encode($sat);
						
						
						if($r->numRows()>0)
						{
							$qty = ($qty - $r->fields['jml']);
						}						

						$data[$i]['srowId'] = "node-".$i;
						$data[$i]['kode_brg']   = $rs->fields['kode_brg'];
						$data[$i]['nama_brg']   = $rs->fields['kode_brg'].'-'.stripslashes($rs->fields['nama_barang']);
						$data[$i]['qty']    	=  $qty;
						$data[$i]['tuslah']    	= $this->get_var('tuslah');
						$data[$i]['kode_satuan']	= $rs->fields['kode_satuan'];
						$data[$i]['harga']    	= $rs->fields['harga'];
						$data[$i]['jamin']    	= $rs->fields['is_dijamin'];
							
						$subtotal = $data[$i]['qty'] * $data[$i]['harga'];
						$data[$i]['subtotal']  	= $subtotal;
						$data[$i]['stok_akhir'] = $this->get_var('stok');
						$data[$i]['signa'] = $rs->fields['signa'];
						$data[$i]['signaplus'] = $rs->fields['signa_tambahan'];
						$data[$i]['dosis'] = $rs->fields['dosis'];
						$data[$i]['warning'] = $rs->fields['peringatan'];
						$data[$i]['stok'] = $stok;
						$data[$i]['harga_std'] = $rs->fields['harga'];
						$data[$i]['satuan_brg'] = $kode_satuan;
						$data[$i]['harga_prsh'] = $harga_prsh;			
						$i++;
						$rs->moveNext();						
					}
					//print_r($data);
				}
				else
				{					
					$data = array();					
					$data[13]  = $kode_brg;
					$data[3]   = stripslashes($this->get_var('nama_brg'));
					$data[4]   = $this->get_var('qty', 0);
					$data[7]   = $this->get_var('tuslah');
					$data[5]	= $this->get_var('satuan');
					$data[6]    = str_replace('.','',$this->get_var('harga', 0));
					$data[15]   = $this->get_var('jamin');
					$data[9] = $this->get_var('signa');
					$data[10] = $this->get_var('signaplus');
					$data[11] = $this->get_var('dosis');
					$data[12] = $this->get_var('warning');
					$data[16] = $this->get_var('stok');
					$data[17] = str_replace('.','',$this->get_var('harga_std'));
					$data[18] = stripslashes($this->get_var('kode_satuan'));
					$data[19] = str_replace('.','',$this->get_var('harga_prsh'));
					$data[20] = $rowId;
					$data[21] = '';
					$data[22] = stripslashes($this->get_var('nama'));;
				}
			} 
			elseif($this->get_var('actInp') == 'update') 
			{				
				//$this->_updateSession($base, $tpl);
				#return '';
			} 
			elseif($this->get_var('actInp') == 'save') 
			{				
				$this->sub_actTransaction($base);
				return '';
			}
			elseif($this->get_var('actInp') == 'save_debug') 
			{								
				$this->sub_actTransaction_debug($base);
				return '';
			}
			elseif($this->get_var('actInp') == 'insert_racikan') 
			{				
				if ($this->_duplicate_record($this->get_var('kode_brg'),1))
				{
					//do nothing
					//echo 'kadieo';
				}
				else
				{
					$data = array();
					$data[3]   = stripslashes($this->get_var('nama'));
					$data[4]    = $this->get_var('qty', 0);
					$data[5]	= $this->get_var('satuan');
					$data[6]    = str_replace('.','',$this->get_var('harga', 0));
					$data[7]    = $this->get_var('tuslah');
					$data[9] = $this->get_var('signa');
					$data[10] = $this->get_var('signaplus');
					$data[11] = $this->get_var('dosis');
					$data[12] = $this->get_var('warning');
					$data[13]   = $kode_brg;
					$data[15]   = $this->get_var('jamin');
					$data[16] = $this->get_var('stok');
					$data[17] = str_replace('.','',$this->get_var('harga_std'));
					$data[18] = stripslashes($this->get_var('kode_satuan'));
					$data[19] = str_replace('.','',$this->get_var('harga_prsh'));
					$data[20] = $rowId;
					$data[21] = '';
					$data[22] = stripslashes($this->get_var('nama'));
					//$data['racikan'][] = $arr;
					// header
						
					if($racik!='' && $racik>0 && $parentId!='')
					{						
						$data[20] = $parentId.'-'.$racik;
						$data[21] = $parentId;
						$data[1] = $parentId.'-'.$racik;
						$gridx[] = $data;						
					}
					else
					{
						//$arr['parentId'] = $rowId;					
						$data[20] = $rowId;
						$data[1] = $rowId;						
						//$_SESSION['input_brg'][]['racikan'][] = $arr;
						$gridx[] = $data;
					}
				}
			}
						
			
			print_r($data);
				
			if ($this->_duplicate_record($this->get_var('kode_brg')))
				$errmsg .= "\nWarning: Data yang sama telah berada dalam list.";			
						
			if ($errmsg == '' && $this->get_var('actInp')=='insert' && ($this->get_var('md')=='' || $this->get_var('md')=='edit_resep'))//valid
			{				
				//$_SESSION['input_brg'][] = $data;
				$gridx[] = $data;
			}
			else if($errmsg == '' && $this->get_var('actInp')=='insert' && $this->get_var('md')=='dailydose')
			{
				if($this->get_var('kode_brg')=='')
				{
					for($i=1;$i<=count($data);$i++)
					{					
						//$_SESSION['input_brg'][] = $data[$i];
						$gridx[] = $data[$i];
					}
				}
				else
				{
					//$_SESSION['input_brg'][] = $data;
					$gridx[] = $data;
				}
			}
			else if($errmsg != '' && $this->get_var('actInp')=='insert')
			{

			}
			

			#echo '<br>kadieu</b>';

			$z = 1;
			$w = 0;
			
			foreach ($gridx as $k=>$v) 
			{
				$racikan_header='';
				if($v[13]=='OBT00000') $racikan_header = '#';
				$vrow = '<tr id="'.$v[20].'">
					<td type="ro">'.($k+1).'</td>
					<td type="ro">'.$racikan_header.'</td>
					<td type="ch" style="text-align:center"></td>
					<td>'.stripslashes($v[3]).'</td>
					<td type="ed">'.$v[4].'</td>
					<td id="kdsatuan" type="ed">'.$v[5].'</td>
					<td align="right" type="ro">'.$v[6].'</td>
					<td type="ro" align="right">'.$v[7].'</td>
					<td align="right" type="math">=c4*c6+c7</td>
					<td type="coro">'.$v[9].'</td>
					<td type="coro">'.$v[10].'</td>
					<td type="coro">'.$v[11].'</td>
					<td type="coro">'.$v[12].'</td>
					<td style="display:none;" type="ed">'.$v[13].'</td>
					<td style="display:none;" type="ed">'.$v[14].'</td>
					<td style="display:none;" type="ed">'.$v[15].'</td>
					<td style="display:none;" type="ed">'.$v[16].'</td>
					<td style="display:none;" type="ed">'.$v[17].'</td>
					<td style="display:none;" type="ed">'.stripslashes($v[18]).'</td>
					<td style="display:none;" type="ed">'.$v[19].'</td>
					<td style="display:none;" type="ed">'.$v[20].'</td>
					<td style="display:none;" type="ed">'.$v[21].'</td>
					<td style="display:none;" type="ed">'.$v[22].'</td>
					</tr>';
						
				if($v[13]!='')
				{
					$tpl->assignDynamic('row',array('VROW' => $vrow));
				}
				else
				{
					$tpl->assignDynamic('row',array('VROW' => ''));
				}
				
				//if($this->get_var('mode')=='edit_resep' || $this->get_var('md')=='edit_resep') $k=($k+1);
				if($v[1]!='') 
				{
					$head = ++$k;
					$x = 0;
					
					$count = ++$k;													
					if($v[13]!='') // isi detail racikan
					{
						//$tambahan = '-'.$racik.'" class="'.($kk+1).'" title="'.$vv['parentId'];
						$trId = $v[20].'" class="'.($kk+1).'" title="'.$v[21];
						$image = '<img src="images/tree1.gif" border="0" style="border:none;">';
						$nomor = ($head).'.'.($kk);
						$nama = stripslashes($v[3]);							
					}
					elseif($v[13]=='')
					{
						// header racikan
						//$tambahan = '" class="'.($kk+1).'" title="'.$vv['srowId'];							
						//$trId = $v[20].'" class="'.($kk+1).'" title="'.$v[20];
						$trId = $v[20].'" class="'.($kk+1).'" title="'.$v[20];
						$image = $head;
						$nomor = '';
						$nama = $v[3];							
					}
												
					//$this->_updateSessions2($v['racikan']);							
					//$vracikan_blank = '<tr id="'.$vv['srowId'].$tambahan.'">
					$vracikan_blank = '<tr id="'.$trId.'">									
						<td type="ro">'.$image.'</td>
						<td type="ro">'.$nomor.'</td>
						<td type="ch" style="text-align:center"></td>
						<td>'.$nama.'</td>
						<td type="ed">'.$v[4].'</td>
						<td id="kdsatuan" type="ed">'.$v[5].'</td>
						<td align="right" type="ro">'.$v[6].'</td>
						<td type="ro" align="right">'.$v[7].'</td>
						<td align="right" type="math">=c4*c6+c7</td>
						<td type="coro">'.$v[9].'</td>
						<td type="coro">'.$v[10].'</td>
						<td type="coro">'.$v[11].'</td>
						<td type="coro">'.$v[12].'</td>
						<td style="display:none;" type="ed">'.$v[13].'</td>
						<td style="display:none;" type="ed">'.$v[14].'</td>
						<td style="display:none;" type="ed">'.$v[15].'</td>
						<td style="display:none;" type="ed">'.$v[16].'</td>
						<td style="display:none;" type="ed">'.$v[17].'</td>
						<td style="display:none;" type="ed">'.$v[18].'</td>
						<td style="display:none;" type="ed">'.$v[19].'</td>
						<td style="display:none;" type="ed">'.$v[20].'</td>
						</tr>';
					$tpl1->assignDynamic('racikan', array('VRACIKAN' => $vracikan."\r\n".$vracikan_blank));
					$tpl1->parseConcatDynamic('racikan');
				}
				else 
				{
					$tpl1->assignDynamic('racikan', array('VRACIKAN' => ''));
					$tpl1->parseConcatDynamic('racikan');
				}				
				$tpl->parseConcatDynamic('row');
				$tpl2->emptyParsedPage();
			  $z++;
			  $w++;
			}
		}
		
		print_r($gridx);
		
		$this->_static_transaksi_apotek($base, $tpl);
		$this->_dynamic_transaksi_apotek($base, $tpl, $rs);	
		$this->tpl = $tpl;
	}/*}}}*/			
	
	function sub_addRow($base)/*{{{*/
	{
		$rowId = $this->get_var('newId');
			
		$data = array();
		$data['srowId'] = $rowId;
		$data['kode_brg']   = '';
		$data['nama_brg']   = '';
		$data['qty']    	= '';
		$data['kode_satuan']	= '';
		$data['harga']    	= '';

		$_SESSION['input_brg'][] = $data;
		die;
	}/*}}}*/
	
	// remove session dari proses addRow dan ketika insert racikan
	function sub_removeSession($base)/*{{{*/
	{
		$rowId = $this->get_var('rowid');
		
		if($rowId=='')
		{
			$_SESSION['input_brg'] = array();
			$_SESSION['input_brg'] = null;	
		}
		else
		{
			if(isset($_SESSION['input_brg']) && $_SESSION['input_brg']!='')
			{	
				foreach ($_SESSION['input_brg'] as $k=>$v) 
				{
					// obat
					if($v['srowId']==$rowId) // delete row
					{ 
						array_splice($_SESSION['input_brg'],$k,1);
					}
				}
			}
		}
		//print_r($_SESSION['input_brg']);
		die;
	}/*}}}*/	

	// remove session dari proses addRow dan ketika insert racikan
	function sub_removeSessionObat($base)/*{{{*/
	{
		$_SESSION['input_brg'] = null;
		$_SESSION['input_brg'] = array();
		die;
	}/*}}}*/	

	
	// remove session dari proses addRow dan ketika insert racikan
	function sub_removeSessPatient($base)/*{{{*/
	{
		$_SESSION['sessPatient'] = null;
		$_SESSION['sessPatient'] = array();
		die;
	}/*}}}*/	
	
	
	function sub_deleteRow()/*{{{*/
	{
		$rowId = $this->get_var('rowId');
		
		if(isset($_SESSION['input_brg']) && $_SESSION['input_brg']!='')
		{	
				foreach ($_SESSION['input_brg'] as $k=>$v) 
				{
					// obat
					if($v['srowId']==$rowId) // delete row
					{ 
						array_splice($_SESSION['input_brg'],$k,1);
					}
					//racikan
					if($v['racikan'] && is_array($v['racikan'])) 
					{
						$i = 0;
						$yay = count($_SESSION['input_brg'][$k]['racikan']);
						foreach($v['racikan'] as $kk=>$vv)
						{
							// pastikan ini parent atau child ?
							if($vv['srowId']==$rowId && !isset($vv['parentId'])) // delete parent
							{ 
								array_splice($_SESSION['input_brg'][$k],'racikan',1);
								array_splice($_SESSION['input_brg'],$k,1);
							}
							elseif($vv['srowId']==$rowId && isset($vv['parentId'])) // delete child
							{								
								$z = explode('-',$rowId);
								$newId = $z[0]."-".$z[1];
								array_splice($_SESSION['input_brg'][$k]['racikan'],$kk,1);
								if($yay==($kk+1))
								{
									//do nothing
								}
								else
								{
									$_SESSION['input_brg'][$k]['racikan'][$kk]['srowId'] = $newId."-".$i;
								}
								
							}
							$i++;
						}
					}
				}
		}
		//print_r($_SESSION['input_brg']);
		die;
	}/*}}}*/
	
	function sub_updateSession($base)/*{{{*/
	{
		$rowId = $this->get_var('rowId');
		$oldValue = $this->get_var('oldValue');
		$newValue = $this->get_var('newValue');
		$cellId = $this->get_var('cellId');
		$subtot = $this->get_var('subtot');
		$parentId = $this->get_var('idParent');
		$total_parent = $this->get_var('totpar');
		
		$arr_cell = array(
			2 => 'jamin',
			3 => 'nama_brg',
			4 => 'qty',
			5 => 'kode_satuan',
			6 => 'harga',
			7 => 'tuslah',
			8 => 'subtotal',
			9 => 'signa',
			10 => 'signaplus',
			11 => 'dosis',
			12 => 'warning',
		);
		if(isset($_SESSION['input_brg']) && $_SESSION['input_brg']!='')
		{				 			
			foreach ($_SESSION['input_brg'] as $k=>$v) 
			{
				foreach($arr_cell as $key => $value)
				{
					// obat
					if($v['srowId']==$rowId) // update session
					{
						if($cellId==4)// qty di rubah
						{
							$_SESSION['input_brg'][$k]['subtotal'] = $subtot;
						}
						
						if($cellId==2)
						{
							if($newValue==1)
							{
								$newValue = 't';
							}
							else
							{							
								$newValue = 'f';
							}
						}
						
						if($cellId==$key) 
						{									
							$_SESSION['input_brg'][$k][$value] = $newValue;
							//$posisi = "> obat";
						}
					}
					//racikan
					if($v['racikan'] && is_array($v['racikan'])) 
					{
						$keyss = array_keys($this->multidimArrayLocate($v['racikan'],$parentId));
						foreach($v['racikan'] as $kk=>$vv)
						{
							// pastikan ini parent atau child ?
							if($vv['srowId']==$rowId && !isset($vv['parentId'])) 
							{ 
								if($cellId==4)// qty di rubah
								{
									$_SESSION['input_brg'][$k]['racikan'][$kk]['subtotal'] = $subtot;
								}

								if($cellId==2)
								{
									if($newValue==1)
									{
										$newValue = 't';
									}
									else
									{							
										$newValue = 'f';
									}
								}
								
								
								if($cellId==$key) // qty di rubah
								{							
									//$posisi = "> sebagai racikan parent";
									$_SESSION['input_brg'][$k]['racikan'][$kk][$value] = $newValue;
								}
							}
							elseif($vv['srowId']==$rowId && isset($vv['parentId'])) // 
							{	
								// parent															
								$_SESSION['input_brg'][$k]['racikan'][$keyss[0]]['subtotal'] = $total_parent;
								$pqty = $_SESSION['input_brg'][$k]['racikan'][$keyss[0]]['qty'];
								$_SESSION['input_brg'][$k]['racikan'][$keyss[0]]['harga'] = $total_parent/$pqty;
								if($cellId==4)// qty di rubah
								{
									$_SESSION['input_brg'][$k]['racikan'][$kk]['subtotal'] = $subtot;
									//$_SESSION['input_brg'][$k]['racikan'][$kk]['subtotal'] = $subtot;
								}

								if($cellId==2)
								{
									if($newValue==1)
									{
										$newValue = 't';
									}
									else
									{							
										$newValue = 'f';
									}
								}
								
								
								if($cellId==$key)
								{
									//$posisi = "> sebagai racikan child";
									$_SESSION['input_brg'][$k]['racikan'][$kk][$value] = $newValue;
								}
							}
						}
					}
			 }
		 }
		}
		//print_r($_SESSION['input_brg']);
		//echo $cellId."\r\n";
		//echo $key."\r\n";
		die;
	}/*}}}*/

	function sub_updateSessOnce($base)/*{{{*/
	{
		$cellname = $this->get_var('cellname');
		$newValue = $this->get_var('newValue');
		$rowId = $this->get_var('rowId');

		if(isset($_SESSION['input_brg']) && $_SESSION['input_brg']!='')
		{				 			
			foreach ($_SESSION['input_brg'] as $k=>$v) 
			{
				// obat
				if($v['srowId']==$rowId) // update session
				{ 					
					$_SESSION['input_brg'][$k][$cellname] = $newValue;
				}
				//racikan
				if($v['racikan'] && is_array($v['racikan'])) 
				{
					$keyss = array_keys($this->multidimArrayLocate($v['racikan'],$parentId));
					foreach($v['racikan'] as $kk=>$vv)
					{
						// pastikan ini parent atau child ?
						if($vv['srowId']==$rowId && !isset($vv['parentId'])) 
						{ 
							$_SESSION['input_brg'][$k]['racikan'][$kk][$cellname] = $newValue;
						}
						elseif($vv['srowId']==$rowId && isset($vv['parentId'])) // 
						{	
							$_SESSION['input_brg'][$k]['racikan'][$kk][$cellname] = $newValue;
						}
					}
				}
		  }
		}
		//print_r($_SESSION['input_brg']);
		//echo $cellname."\r\n";
		//echo $newValue."\r\n";
		die;

	}/*}}}*/	

	function sub_setSessionPatient($base)/*{{{*/
	{
		if(!isset($_SESSION['sessPatient']))
		{	
			$data = array();
			$data['norm'] = $this->get_var('norm');
			$data['no_reg'] = $this->get_var('no_reg');
			$data['nama_pasien'] = $this->get_var('nama_pasien');
			$data['no_telp'] = $this->get_var('no_telp');
			$data['asal_pasien'] = $this->get_var('asal_pasien');
			$data['tipe_pasien'] = $this->get_var('tipe_pasien');
			$data['dept'] = $this->get_var('dept');
			$data['penjamin'] = $this->get_var('penjamin');
			$data['dr_id'] = $this->get_var('dr_id');
			$data['dr_luar'] = $this->get_var('dr_luar');
            $data['resep'] = $this->get_var('resep');
            $data['jml_lbr_resep'] = $this->get_var('jml_lbr_resep',1);
            $data['pid'] = $this->get_var('pid');
			$_SESSION['sessPatient'][] = $data;
			$response = array('message' => 'ok');
		}
		else
		{
			// reset dulu
			$_SESSION['sessPatient'] = array();	
			$data = array();
			$data['norm'] = $this->get_var('norm');
			$data['no_reg'] = $this->get_var('no_reg');
			$data['nama_pasien'] = $this->get_var('nama_pasien');
			$data['no_telp'] = $this->get_var('no_telp');
			$data['asal_pasien'] = $this->get_var('asal_pasien');
			$data['tipe_pasien'] = $this->get_var('tipe_pasien');
			$data['dept'] = $this->get_var('dept');
			$data['penjamin'] = $this->get_var('penjamin');
			$data['dr_id'] = $this->get_var('dr_id');
			$data['dr_luar'] = $this->get_var('dr_luar');
            $data['resep'] = $this->get_var('resep');
            $data['jml_lbr_resep'] = $this->get_var('jml_lbr_resep',1);
            $data['pid'] = $this->get_var('pid');
			$_SESSION['sessPatient'][] = $data;
			$response = array('message' => 'ok');
		}
		//print_r($_SESSION['sessPatient']);
		header("Content-Type: application/json");
		echo json_encode($response);
		exit;
	}/*}}}*/
	
	function sub_setSessionOutPatient($base)/*{{{*/
	{
		if(!isset($_SESSION['sessOutPatient']))
		{	
			$data = array();
			$data['norm'] = $this->get_var('norm');
			$data['no_reg'] = $this->get_var('no_reg');
			$data['nama_pasien'] = $this->get_var('nama_pasien');
			$data['no_telp'] = $this->get_var('no_telp');
			$data['asal_pasien'] = $this->get_var('asal_pasien');
			$data['tipe_pasien'] = $this->get_var('tipe_pasien');
			$data['dept'] = $this->get_var('dept');
			$data['penjamin'] = $this->get_var('penjamin');
			$data['dr_id'] = $this->get_var('dr_id');
			$data['dr_luar'] = $this->get_var('dr_luar');
            $data['resep'] = $this->get_var('resep');
            $data['jml_lbr_resep'] = $this->get_var('jml_lbr_resep',1);
            $data['pid'] = $this->get_var('pid');            
			$_SESSION['sessOutPatient'][] = $data;
			$response = array('message' => 'ok');
		}
		else
		{
			// reset dulu
			$_SESSION['sessOutPatient'] = array();	
			$data = array();
			$data['norm'] = $this->get_var('norm');
			$data['no_reg'] = $this->get_var('no_reg');
			$data['nama_pasien'] = $this->get_var('nama_pasien');
			$data['no_telp'] = $this->get_var('no_telp');
			$data['asal_pasien'] = $this->get_var('asal_pasien');
			$data['tipe_pasien'] = $this->get_var('tipe_pasien');
			$data['dept'] = $this->get_var('dept');
			$data['penjamin'] = $this->get_var('penjamin');
			$data['dr_id'] = $this->get_var('dr_id');
			$data['dr_luar'] = $this->get_var('dr_luar');
            $data['resep'] = $this->get_var('resep');
            $data['jml_lbr_resep'] = $this->get_var('jml_lbr_resep',1);
            $data['pid'] = $this->get_var('pid');           
			$_SESSION['sessOutPatient'][] = $data;
			$response = array('message' => 'ok');
		}
		//print_r($_SESSION['sessPatient']);
		header("Content-Type: application/json");
		echo json_encode($response);
		exit;
	}/*}}}*/	

	function sub_setSession($base)
	{
		$sessName = $this->get_var('sess_name');
		$sessKey = $this->get_var('sess_key');
		$sessValue = $this->get_var('sess_value');
		if(isset($_SESSION[$sessName]) && $_SESSION[$sessName]!='')
		{
			// ambil nama dokter
			if($sessKey=='dr_id')
			{
				$dr_luar = $this->_get_doctor_name($base, $sessValue);
				$_SESSION[$sessName][0]['dr_luar'] = $dr_luar;
			}			
			$_SESSION[$sessName][0][$sessKey] = $sessValue;			
		}
		//print_r($_SESSION['sessEmployee']);
		die;
	}

	function sub_setSessionEmployee($base)/*{{{*/
	{
		if(!isset($_SESSION['sessEmployee']))
		{	
			$data = array();
			$data['norm'] = $this->get_var('norm');
			$data['no_reg'] = $this->get_var('no_reg');
			$data['nama_pasien'] = $this->get_var('nama_pasien');
			$data['no_telp'] = $this->get_var('no_telp');
			$data['asal_pasien'] = $this->get_var('asal_pasien');
			$data['tipe_pasien'] = $this->get_var('tipe_pasien');
			$data['dept'] = $this->get_var('dept');
			$data['penjamin'] = $this->get_var('penjamin');
			$data['dr_id'] = $this->get_var('dr_id');
			$data['dr_luar'] = $this->get_var('dr_luar');
            $data['resep'] = $this->get_var('resep');
			$_SESSION['sessEmployee'][] = $data;
			$response = array('message' => 'ok');
		}
		else
		{
			// reset dulu
			$_SESSION['sessEmployee'] = array();
	
			$data = array();
			$data['norm'] = $this->get_var('norm');
			$data['no_reg'] = $this->get_var('no_reg');
			$data['nama_pasien'] = $this->get_var('nama_pasien');
			$data['no_telp'] = $this->get_var('no_telp');
			$data['asal_pasien'] = $this->get_var('asal_pasien');
			$data['tipe_pasien'] = $this->get_var('tipe_pasien');
			$data['dept'] = $this->get_var('dept');
			$data['penjamin'] = $this->get_var('penjamin');
			$data['dr_id'] = $this->get_var('dr_id');
			$data['dr_luar'] = $this->get_var('dr_luar');
            $data['resep'] = $this->get_var('resep');
			$_SESSION['sessEmployee'][] = $data;
			$response = array('message' => 'ok');
		}
		//print_r($_SESSION['sessEmployee']);
		header("Content-Type: application/json");
		echo json_encode($response);
		die;
	}/*}}}*/
	
	function sub_getSessionPatient($base)/*{{{*/
	{
		if(!isset($_SESSION['sessPatient']))
		{				
			$data = array();			
			$data['code'] = 1;			
			$data['norm'] = '';
			$data['no_reg'] = '';
			$data['nama_pasien'] = '';
			$data['no_telp'] = '';
			$data['asal_pasien'] = '';
			$data['tipe_pasien'] = '';
			$data['dept'] = '';
			$data['penjamin'] = '';
			$data['dr_id'] = '';
			$data['dr_luar'] = '';
            $data['resep'] = '';
            $data['jml_lbr_resep'] = 1;
            $data['pid'] = '';

		}
		elseif(isset($_SESSION['sessPatient']))
		{
			// reset dulu
			$sess = $_SESSION['sessPatient'];
						
			$data = array();			
			$data['code'] = 1;			
			$data['norm'] = $sess[0]['norm'];
			$data['no_reg'] = $sess[0]['no_reg'];
			$data['nama_pasien'] = $sess[0]['nama_pasien'];
			$data['no_telp'] = $sess[0]['no_telp'];
			$data['asal_pasien'] = $sess[0]['asal_pasien'];
			$data['tipe_pasien'] = $sess[0]['tipe_pasien'];
			$data['dept'] = $sess[0]['dept'];
			$data['penjamin'] = $sess[0]['penjamin'];
			$data['dr_id'] = $sess[0]['dr_id'];
			$data['dr_luar'] = $sess[0]['dr_luar'];
            $data['resep'] = $sess[0]['resep'];
            $data['jml_lbr_resep'] = $sess[0]['jml_lbr_resep'];
            $data['pid'] = $sess[0]['pid'];
		}
		//print_r($data);
		header("Content-Type: application/json");
		echo json_encode($data);
		die;	  
	}/*}}}*/
	
	function sub_getSessionOutPatient($base)/*{{{*/
	{
		if(!isset($_SESSION['sessOutPatient']))
		{				
			$data = array();			
			$data['code'] = 1;			
			$data['norm'] = '';
			$data['no_reg'] = '';
			$data['nama_pasien'] = '';
			$data['no_telp'] = '';
			$data['asal_pasien'] = '';
			$data['tipe_pasien'] = '';
			$data['dept'] = '';
			$data['penjamin'] = '';
			$data['dr_id'] = '';
			$data['dr_luar'] = '';
            $data['resep'] = '';
            $data['jml_lbr_resep'] = 1;
            $data['pid'] = '';            

		}
		elseif(isset($_SESSION['sessOutPatient']))
		{
			// reset dulu
			$sess = $_SESSION['sessOutPatient'];
						
			$data = array();			
			$data['code'] = 1;			
			$data['norm'] = $sess[0]['norm'];
			$data['no_reg'] = $sess[0]['no_reg'];
			$data['nama_pasien'] = $sess[0]['nama_pasien'];
			$data['no_telp'] = $sess[0]['no_telp'];
			$data['asal_pasien'] = $sess[0]['asal_pasien'];
			$data['tipe_pasien'] = $sess[0]['tipe_pasien'];
			$data['dept'] = $sess[0]['dept'];
			$data['penjamin'] = $sess[0]['penjamin'];
			$data['dr_id'] = $sess[0]['dr_id'];
			$data['dr_luar'] = $sess[0]['dr_luar'];
            $data['resep'] = $sess[0]['resep'];
            $data['jml_lbr_resep'] = $sess[0]['jml_lbr_resep'];
            $data['pid'] = $sess[0]['pid'];            
		}
		//print_r($data);
		header("Content-Type: application/json");
		echo json_encode($data);
		die;	  
	}/*}}}*/	
	
	function sub_getSessionEmployee($base)/*{{{*/
	{
		if(!isset($_SESSION['sessEmployee']))
		{				
			$data = array();			
			$data['code'] = 1;
			$data['message'] = '';			
			$data['norm'] = '';
			$data['no_reg'] = '';
			$data['nama_pasien'] = '';
			$data['no_telp'] = '';
			$data['asal_pasien'] = 'OTC';
			$data['tipe_pasien'] = '';
			$data['dept'] = '';
			$data['penjamin'] = '';
			$data['dr_id'] = '';
			$data['dr_luar'] = '';			
		}
		elseif(isset($_SESSION['sessEmployee']))
		{
			// reset dulu
			$sess = $_SESSION['sessEmployee'];
			$data = array();			
			$data['code'] = 1;			
			$data['norm'] = $sess[0]['norm'];
			$data['no_reg'] = $sess[0]['no_reg'];
			$data['nama_pasien'] = $sess[0]['nama_pasien'];
			$data['no_telp'] = $sess[0]['no_telp'];
			$data['asal_pasien'] = $sess[0]['asal_pasien'];
			$data['tipe_pasien'] = $sess[0]['tipe_pasien'];
			$data['dept'] = $sess[0]['dept'];
			$data['penjamin'] = $sess[0]['penjamin'];
			$data['dr_id'] = $sess[0]['dr_id'];
			$data['dr_luar'] = $sess[0]['dr_luar'];			
			$data['message'] = 'kadieu wee';
            //$data['resep'] = $sess[0]['resep'];
		}
		
		header("Content-Type: application/json");
		echo json_encode($data);
		//print_r($this->S);
		die;	  
	}/*}}}*/

	
	function sub_transaksi_apotek_ori($base)
  {
  	$tpl = $base->_get_tpl('transaksi_farmasi_add.html');
		$tpl1 =& $tpl->defineDynamicBlock('row');
    $tpl2 =& $tpl1->defineDynamicBlock('racikan');
		$kode_trans = $this->get_var('kode_trans');
		$kode_brg = $this->get_var('kode_brg');
		$errms = '';
	
		if($this->get_var('actInp') == '') {
			$_SESSION['input_brg'] = array();
			$tpl->assignDynamic('row', array(
				'selected'		=>	'',
				'vno'			=>	1,
				'vnod'			=>	'',
				'vnamaobat'		=>	'',
				'vjml'			=>	'',
				'vsat'			=>	'',
				'vhargajual'	=>	'',
				'vsubtotal'		=>	'',
				'vsigna'		=>	'',
				'vsigna+'		=>	'',
				'vdosis'		=>	'',
				'vperingatan'	=>	'',
				'vjaminan'		=>	'',
				'vasalitems'	=>	'',
				'vstok'			=>	'',
				'del'			=>	'',
			));
			
			$tpl1->assign('racikan','');
		} else {
			
			if($this->get_var('actInp') == 'insert') {
				//init new value to session
				$data = array();
				$data['kode_brg']   = $kode_brg;
				$data['nama_brg']   = $this->get_var('nama_brg');
				$data['qty']    	= $this->get_var('qty', 0);
				$data['kode_satuan']	= $this->get_var('satuan');
				$data['harga']    	= str_replace('.','',$this->get_var('harga', 0));
				
				$subtotal = $data['qty'] * $data['harga'];
				$data['subtotal']  	= $subtotal;
				$data['stok_akhir'] = $this->get_var('stok');
			} elseif($this->get_var('actInp') == 'update') {
				//$this->_updateSession($base, $tpl);
				#return '';
			} elseif($this->get_var('actInp') == 'save') {
				$this->sub_actTransaction($base);
				return '';
			} elseif($this->get_var('actInp') == 'insert_racikan') {
				$arr = array();
				$arr['nama'] = $this->get_var('nama');
				$data['racikan'][] = $arr;
			}
			
			if ($this->_duplicate_record($this->get_var('kode_brg')))
									$errmsg .= '\nWarning: Data yang sama telah berada dalam list.';
			
			if ($errmsg == '')//valid
							$_SESSION['input_brg'][] = $data;
			
			//echo '<pre>';
			//print_r($this->S);
			//echo '</pre>';
				
			foreach ($_SESSION['input_brg'] as $k=>$v) 
			{
				$racikan_header='';
				if($v['kode_brg']=='OBT00000') $racikan_header = '#';
				$tpl->assignDynamic('row',array(
					'selected'		=>	'',
					'vno'			=>	($k+1),
					'vnod'			=>	$racikan_header,
					'vnamaobat'		=>	$v['nama_brg'],
					'vjml'			=>	$v['qty'],
					'vsat'			=>	$v['kode_satuan'],
					'vhargajual'	=>	$v['harga'],
					'vsubtotal'		=>	$v['subtotal'],
					'vsigna'		=>	$v['signa'],
					'vsigna+'		=>	$v['signaPlus'],
					'vdosis'		=>	$v['dosis'],
					'vperingatan'	=>	$v['warning'],
					'vjaminan'		=>	'',
					'vasalitems'	=>	'',
					'vstok'			=>	$v['stok_akhir'],
					'del'			=>	'',
				));
				
				if($v['racikan'] && is_array($v['racikan'])) 
				{
					foreach ($v['racikan'] as $kk=>$vv) 
					{
						$tpl1->assignDynamic('racikan',array(
							'selected2'		=>	'',
							'vno2'			=>	++$k,//$vv['image'],//($kk+1),
							'vnod2'			=>	$vv['nama'],
							'vnamaobat2'	=>	'kadieu mereun',
							'vjml2'			=>	'',
							'vsat2'			=>	'',
							'vhargajual2'	=>	'',
							'vsubtotal2'	=>	'',
							'vjaminan2'		=>	'',
							'vasalitems2'	=>	'',
							'vstok2'		=>	'',
							'del2'			=>	'',
							'vid'				=> 'node-'.++$k
						));
						$tpl1->parseConcatDynamic('racikan');
					}
				} 
				else 
        {
						$tpl1->assignDynamic('racikan',array(
							'selected2'		=>	'',
							'vno2'			=>	'',
							'vnod2'			=>	'',
							'vnamaobat2'	=>	'sanes tapi kadie',
							'vjml2'			=>	'',
							'vsat2'			=>	'',
							'vhargajual2'	=>	'',
							'vsubtotal2'	=>	'',
							'vjaminan2'		=>	'',
							'vasalitems2'	=>	'',
							'vstok2'		=>	'',
							'del2'			=>	'',
						));				
						$tpl1->parseConcatDynamic('racikan');
        }				
				$tpl->parseConcatDynamic('row');
				$tpl2->emptyParsedPage();
			}
		}
	
		$this->_static_transaksi_apotek($base, $tpl);
		$this->_dynamic_transaksi_apotek($base, $tpl, $rs);
	
  	$this->tpl = $tpl;
  }
  
  function _updateSession($base, &$tpl)
  {
  	$tpl = $base->_get_tpl('transaksi_farmasi_updateSession.html');
	$tpl1 =& $tpl->defineDynamicBlock('row');
    $tpl2 =& $tpl1->defineDynamicBlock('racikan');
	$baris = $this->get_var('baris');
	$baris = $baris - 1;
	$kolom = $this->get_var('kolom');
	$nilai = $this->get_var('nilai');
	switch($kolom) {
		case 3	:	// qty
					$_SESSION['input_brg'][$baris]['qty'] = $nilai;
					$subtotal = $nilai * $_SESSION['input_brg'][$baris]['harga'];
					$_SESSION['input_brg'][$baris]['subtotal'] = $subtotal;
					$selectedRow = 'mygrid.selectCell('.($baris+1).',4,true,true);';
					break;
		case 4	:	// satuan
					$_SESSION['input_brg'][$baris]['qty'] = $nilai;
					$subtotal = $nilai * $_SESSION['input_brg'][$baris]['harga'];
					$_SESSION['input_brg'][$baris]['subtotal'] = $subtotal;
					break;
		case 5	:	// harga jual
					$_SESSION['input_brg'][$baris]['harga'] = $nilai;
					$subtotal = $nilai * $_SESSION['input_brg'][$baris]['qty'];
					$_SESSION['input_brg'][$baris]['subtotal'] = $subtotal;
					break;
		case 7	:	// signa
					$_SESSION['input_brg'][$baris]['signa'] = $nilai;					
					break;
		case 8	:	// signa Tambahan
					$_SESSION['input_brg'][$baris]['signaPlus'] = $nilai;					
					break;
		case 9	:	// Dosis
					$_SESSION['input_brg'][$baris]['dosis'] = $nilai;					
					break;
		case 10	:	// Warning
					$_SESSION['input_brg'][$baris]['warning'] = $nilai;					
					break;
	}
	
	/*echo '<pre>';
	print_r($this->Q);
	echo '</pre><hr>';
	echo '<pre>';
	print_r($_SESSION['input_brg']);
	echo '</pre>';*/
	
	foreach ($_SESSION['input_brg'] as $k=>$v) {			
		$racikan_header='';
		if($v['kode_brg']=='OBT00000') $racikan_header = '#';
		$tpl->assignDynamic('row',array(
			'selected'		=>	'',
			'vno'			=>	($k+1),
			'vnod'			=>	$racikan_header,
			'vnamaobat'		=>	$v['nama_brg'],
			'vjml'			=>	$v['qty'],
			'vsat'			=>	$v['kode_satuan'],
			'vhargajual'	=>	$v['harga'],
			'vsubtotal'		=>	$v['subtotal'],
			'vsigna'		=>	$v['signa'],
			'vsigna+'		=>	$v['signaPlus'],
			'vdosis'		=>	$v['dosis'],
			'vperingatan'	=>	$v['warning'],
			'vjaminan'		=>	'',
			'vasalitems'	=>	'',
			'vstok'			=>	$v['stok_akhir'],
			'del'			=>	'',
		));
		
		if($v['racikan'] && is_array($v['racikan'])) {
			foreach ($v['racikan'] as $kk=>$vv) {
				$tpl1->assignDynamic('racikan',array(
					'selected2'		=>	'',
					'vno2'			=>	($kk+1),
					'vnod2'			=>	'',
					'vnamaobat2'	=>	'',
					'vjml2'			=>	'',
					'vsat2'			=>	'',
					'vhargajual2'	=>	'',
					'vsubtotal2'	=>	'',
					'vjaminan2'		=>	'',
					'vasalitems2'	=>	'',
					'vstok2'		=>	'',
					'del2'			=>	'',
				));
		
				$tpl1->parseConcatDynamic('racikan');
			}
		} else $tpl1->assign('racikan','');
		
		$tpl->parseConcatDynamic('row');
		$tpl2->emptyParsedPage();
	}
	
	$tpl->assign(array(
		'selectedRow'	=>	$selectedRow,
	));
	
	#$this->tpl = $tpl;
	return $tpl;
  }
	
	function sub_actTransaction_lama($base)
	{
		echo '<pre>';
		print_r($this->P);
		echo '</pre><hr>';
		echo '<pre>';
		print_r($this->Q);
		echo '</pre><hr>';
		echo '<pre>';
		print_r($_SESSION['input_brg']);
		echo '</pre><hr>';
		die('TESTER');				
		
		$ok = true;
		$rec = array();
		$base->kcfg['soft_error'] = true;
		
		$base->db->begintrans();
		
		$base->dbquery($this->lock_sql);
		
		$rec['gttid'] = 10;
		$norm = $this->get_var('norm');
		$pid = str_replace('-','',$norm);
		$rec['description'] = "GS PID#".$pid." ".$this->get_var('nama_pasien');
		$rec['create_id'] = $rec['modify_id'] = $_SESSION['userdata']->pid;
		$rec['trans_date'] = $this->get_var('tanggal');
		$rec['gcid'] = 1;
		$rec['kode_gk'] = 1; // 1 = id gudang
		$rec['other_id'] = 1; // pid pasien
		$rec['reff_id'] = $this->get_var('dr_id'); // id dokter
		
		if($this->get_var('no_reg')!='') 
			$regpid = $base->dbGetOne("SELECT regpid FROM regpatient WHERE no_reg='".$this->get_var('no_reg')."'");
		$rec['regpid'] = $regpid;
		$rec['reff_name'] = $this->get_var('nama_pasien');
		
		$resep = $this->_getResep($base);
		$rec['reff_code'] = $resep;
		
		$sql = "SELECT * FROM gl_trans WHERE 1=2";
		$rs = $base->dbQuery($sql);
		
		$sqli = $base->db->getInsertSql($rs, $rec);
		if($ok) $ok = $base->dbQuery($sqli);
		
		//$gltid = $base->dbGetOne("SELECT currval('gl_trans_gltid_seq')");

		if(!empty($_SESSION['input_brg']) && is_array($_SESSION['input_brg'])) 
		{
			foreach($_SESSION['input_brg'] as $k => $v) 
			{
				$rec2 = array();
				$rec2['gttid'] = $rec['gttid'];
				
				$sqCoaid = "SELECT b.coa_inv FROM mst_barang a, mst_kel_brg b WHERE b.kel_brg=a.kel_brg AND a.kode_brg='".$v['kode_brg']."'";
				$coaid = $base->dbGetOne($sqCoaid);
				$rec2['coaid'] = $coaid;
				$rec2['vol'] = "-".$v['qty']; // barang keluar
				$rec2['kode_satuan'] = $v['kode_satuan'];
				$rec2['credit'] = $v['harga'];
				$rec2['credit_curr'] = $v['harga'];
				$arr_nama_brg = explode('-',$v['nama_brg']);
				$nama_brg = $arr_nama_brg[1];
				$rec2['detailnote'] = 'GS BRG#'.$v['kode_brg'].$nama_brg;
				$rec2['create_id'] = $rec2['modify_id'] = $_SESSION['userdata']->pid;
				$rec2['trans_date'] = $rec['trans_date'];
				$rec2['gcid'] = 1; # selalu 1
				$rec2['gttid_type'] = 1; # selalu 1
				$rec2['kode_brg'] = $v['kode_brg'];
				$rec2['kode_gk'] = 1; # gudang
				
				$sql2 = "SELECT a.gltdid
												FROM gl_transdetail a,
														 barang_satuan b,
														 mst_barang c
												WHERE a.kode_brg IS NOT NULL AND
															a.kode_gk IS NOT NULL AND
															a.vol IS NOT NULL AND
															a.reff_date IS NOT NULL AND
															a.kode_satuan IS NOT NULL AND
															c.kode_brg = a.kode_brg AND
															a.kode_brg = b.kode_brg AND
															a.kode_satuan = b.kode_satuan AND
															c.kode_brg = '".$v['kode_brg']."'
												ORDER BY a.reff_date";
				$gltdid = $base->dbGetOne($sql2);
				
				$rec2['reff_id'] = $gltdid;
				$rec2['regpid'] = '43213';
				$kode_resep = $this->_getResep();
				$rec2['reff_code'] = $kode_resep;
				$rec2['other_code'] = $v['signa']; // cygna
				$rec2['other_reff_code'] = $this->get_var('nama_pasien'); // nama pasien
				$rec2['other_value'] = $this->get_var('nama_pasien'); // tuslah
				$rec2['other_subtotal'] = $this->get_var('nama_pasien'); // harga jual sesuai qty

				$sql3 = "SELECT a.reff_date
												FROM gl_transdetail a,
														 barang_satuan b,
														 mst_barang c
												WHERE a.kode_brg IS NOT NULL AND
															a.kode_gk IS NOT NULL AND
															a.vol IS NOT NULL AND
															a.reff_date IS NOT NULL AND
															a.kode_satuan IS NOT NULL AND
															c.kode_brg = a.kode_brg AND
															a.kode_brg = b.kode_brg AND
															a.kode_satuan = b.kode_satuan AND
															c.kode_brg = '".$v['kode_brg']."'												
										GROUP BY a.reff_date
										HAVING SUM(a.vol*b.isikecil) <> 0
										ORDER BY a.reff_date";
				$exp_date = $base->dbGetOne($sql3);

				
				
				$rec2['reff_date'] = $exp_date; // expired date
				$rec2['other_id'] = 1; //pid pasien
				
				# COA INV
				$sqd = "SELECT * FROM gl_transdetail WHERE 1=2";
				$rd = $base->dbQuery($sqd);
				$sqli = $base->db->getInsertSql($rd, $rec2);
				if($ok) $ok = $base->dbQuery($sqli);
				
				$sqCoaid = "SELECT b.coa_cogs FROM mst_barang a, mst_kel_brg b WHERE b.kel_brg=a.kel_brg AND a.kode_brg='".$v['kode_brg']."'";
				$coaid = $base->dbGetOne($sqCoaid);
				$rec2['coaid'] = $coaid;
				$rec2['gttid_type'] = "null"; # selalu null
				$rec2['other_code'] = "null";
				$rec2['other_reff_code'] = "null";
				$rec2['other_value'] = "null";
				$rec2['other_subtotal'] = "null";
				$rec2['reff_date'] = "null";
				$rec2['other_id'] = "null";
				
				# COA COGS
				$sqd = "SELECT * FROM gl_transdetail WHERE 1=2";
				$rd = $base->dbQuery($sqd);
				$sqli = $base->db->getInsertSql($rd, $rec2);
				if($ok) $ok = $base->dbQuery($sqli);
			}
		}
		if ($ok)
			$base->db->commitTrans();
		else {
			$base->db->rollBackTrans();
			$this->sub_transaksi_apotek($base);
		}
		$base->kcfg['soft_error'] = false;
		
		die('<script language="javascript">
						window.location.replace(\'?mod=resep_pasien&cmd=transaksi_apotek&'.MYSID.'\');
				</script>');
	}  

	function sub_getSessValue($base)/*{{{*/
	{
		$cell = $this->get_var('cell');
		$rInd = $this->get_var('rowInd');
		$result = array();
		if(array_key_exists($cell, $_SESSION['input_brg'][$rInd]))
		{
			$result = array('cell' => $cell,
							'value' => $_SESSION['input_brg'][$rInd][$cell],
							'rowind' => $rInd,
					);
		}

		header("Content-Type: application/json");
		echo json_encode($result);
		die;
	}/*}}}*/
	
	function sub_actTransaction($base)/*{{{*/
	{		
		$tpl = $base->_get_tpl('one_var.html');	
		
		//$total_net = preg_replace('/[^-0-9]/i', '', $this->get_var('total_nett')); 
		$total_net = number_format($this->get_var('total_nett'),2,'','');
		$total_setelah_potongan = preg_replace('/[^-0-9]/i', '', $this->get_var('total_setelah_potongan')); 
		//$mode = ($this->get_var('mode')!='')?$this->get_var('mode'):$this->get_var('md');
		$mode = $this->get_var('md');
		$norm = $this->get_var('norm');
		$nama_pasien = $this->get_var('nama_pasien');
		$tanggal = $this->get_var('tanggal');
		$kode_gk = ($this->get_var('kode_otoritas_d')=='')?$this->get_var('kode_gk'):$this->get_var('kode_otoritas_d');
		$kode_trans_daily = $this->get_var('kode_trans_daily','');
		
		$base->db->debug = true;
		
		echo '<pre>';		
		//print_r($_SESSION['input_brg']);
		#print_r($this->P);
		print_r($this->P['lists']);
		echo '</pre>';
		//die;
		
		if($this->get_var('md')=='edit_resep')
		{
			$kode_trans = $this->get_var('kode_trans');
			$gltid = $this->get_var('gltid');

		}

		//die;
		$ok = true;
		$rec = array();
		$base->kcfg['soft_error'] = true;
		
		$base->db->begintrans();
		
		$base->dbquery($this->lock_sql);
		$sqli = array();
		if($this->get_var('md')=='edit_resep')
		{
			$kode_trans = $this->get_var('kode_trans');
			$gltid = $this->get_var('gltid');
			
			
			#######
			## Backup dulu
			######
			$timestamp = $base->dbGetOne("select current_timestamp;");			
			$ok = $base->dbQuery("INSERT INTO transaksi_backup SELECT *,(select nextval('transaksi_backup_transid_seq')) as transid,(select current_timestamp) as transtime FROM transaksi WHERE kode_trans=$kode_trans;");
		
			if($ok)
				$ok = $base->dbQuery("INSERT INTO transaksi_d_backup SELECT *,(select nextval('transaksi_d_backup_transdid_seq')) as transdid,(select current_timestamp) as transdtime FROM transaksi_d WHERE kode_trans=$kode_trans;");

			if($ok)
				$ok = $base->dbQuery("INSERT INTO transaksi_puyer_d_backup SELECT *,(select nextval('transaksi_puyer_d_backup_transpuyerid_seq')) as transpuyerid,(select current_timestamp) as transpuyertime FROM transaksi_puyer_d WHERE kode_trans=$kode_trans;");
			
			// check dulu apa sudah di confirmed bill ?
			$r = $base->dbGetOne("SELECT kode_trans_d FROM transaksi_d WHERE kode_trans=$kode_trans");
			
			$bill_id = ($r!='')?$r:0;
			
			$is_confirmed = $base->dbGetOne("SELECT bpid FROM bill_patient_row WHERE bill_id=$bill_id");		
			if($is_confirmed!='')
			{
				$msg = $base->getLang('You Cannot Delete Confirmed Bill');
				
				$url = $_SERVER['HTTP_REFERER'];				 
				/*$tpl->assign('ONE','<script>alert(\'You Cannot Delete Confirmed Bill\');window.location.replace(\'?mod=resep_pasien&cmd=transaksi_apotek&info=clear&'.MYSID.'\');</script>');*/
				
				echo '<script>alert(\'You Cannot Delete Confirmed Bill\');window.location.replace(\''.$url.'\');</script>';
				die;
			}
			
			
			//delete first
			$sqlb = array();
			if($this->get_var('asal_pasien')=='OTC')
			{
				$regpid = $base->dbGetOne("SELECT regpid FROM regpatient WHERE no_reg='".$this->get_var('no_reg')."'");
				$sqlb[] = "DELETE FROM regpatient WHERE regpid=".$regpid.';';
			}
			$sqlb[] = "DELETE FROM transaksi WHERE kode_trans=$kode_trans;";
			$sqlb[] = "DELETE FROM transaksi_d WHERE kode_trans=$kode_trans;";
			$sqlb[] = "DELETE FROM transaksi_puyer_d WHERE kode_trans=$kode_trans;";
			$sqlb[] = "SELECT reverse_journal_by_gltid($gltid);";
			//$sqlb[] = "UPDATE gl_transdetail SET is_fast_update='t' WHERE gltid=$gltid;";
      		//$sqlb[] = "UPDATE gl_trans SET is_fast_update='t',is_posted='f' WHERE gltid=$gltid;";
            //$sqlb[] = "DELETE FROM gl_transdetail WHERE gltid=$gltid;";
			//$sqlb[] = "DELETE FROM gl_trans WHERE gltid=$gltid;";
			
			foreach($sqlb as $value)
			{
				if(!$ok)
				{
					break;
				}
				$ok = $base->dbQuery($value);
			}
		} // E: edit resep

		//print_r($this->P);
		//print_r($this->Q);
		//die;
		if($this->get_var('asal_pasien')=='OTC')
		{
			// jika otc insert dahulu ke regpatient
			$regpid = $base->dbGetOne("select nextval('regpatient_regpid_seq') as kode");
			$rec['regpid'] = $regpid;			
			$rec['pid'] = 0;
			$rec['is_perjanjian'] = 'f';
			$rec['current_dept_nr'] = 57;
			$rec['nama_bebas'] = $this->get_var('nama_pasien');
			$rec['doctor_id'] = $this->get_var('dr_id');
			$rec['notlp'] = $this->get_var('no_telp','-');
			$rec['is_discharged'] = 't';
			if($this->get_var('firm_id')!='' && $this->get_var('firm_id')!=0) 
				$rec['ifirm_id'] = $this->get_var('firm_id');
			$rec['create_id'] = $rec['modify_id'] = $_SESSION['userdata']->pid;
			
			$sql = "SELECT * FROM regpatient WHERE 1=2";
			$rs = $base->dbQuery($sql);
			
			$sql = $base->db->getInsertSql($rs, $rec);
			if($ok) $ok = $base->dbQuery($sql);
		}
		
		//$jamin = ($this->get_var('penjamin')=='')?'f':'t';
		//$kode_gk = $this->get_var('kode_gk');
		$kode_trans = $base->dbGetOne("select nextval('transapotik_seq') as kode");		
		
		$rec['nama_pasien'] = $nama_pasien;		
		$rec['tanggal'] = date('Y-m-d', strtotime($tanggal)).' '.date('H:i:s');
		$rec['total'] = $total_setelah_potongan;
		$rec['kode_dr'] = $this->get_var('dr_id');
		$rec['dr_luar'] = $this->get_var('dr_luar');
		
		if($this->get_var('no_reg')!='' && ($this->get_var('tipe_rawat')=='ip' || $this->get_var('tipe_rawat')=='op'))
		{
			$regpid = $base->dbGetOne("SELECT regpid FROM regpatient WHERE no_reg='".$this->get_var('no_reg')."'");
		}
		
		$rec['noreg'] = $regpid;
		$rec['kode_trans'] = $kode_trans;
		$rec['kode_gk'] = $kode_gk;
		$resep = $this->_getResep($base);
		$rec['no_resep'] = $resep;
		$rec['nama_user'] = $_SESSION['userdata']->login_name;
		$rec['is_paid'] = 't';
		$rec['is_paketrawat'] = 't';
		if($this->get_var('penjamin')!='' && $this->get_var('firm_id')!='' && ($this->get_var('tipe_rawat')=='ip' || $this->get_var('tipe_rawat')=='op'))
		{
			$rec['is_perusahaan'] = 't';	
		}
		else
		{
			$rec['is_perusahaan'] = 'f';
		}
		
		$rec['is_validate'] = 'f';
		$rec['jml_lbr_resep'] = $this->get_var('jml_lbr_resep');
		$rec['total_potongan'] = '';		
		$rec['create_id'] = $rec['modify_id'] = $_SESSION['userdata']->pid;
		$rec['kode_ruang'] = ($this->get_var('asal_pasien')=='OTC')?0:$this->get_var('hcid');
		$rec['total_nett'] = $total_net;
		$rec['status_pasien'] = '';
		$rec['tgl_resep'] = $this->get_var('tgl_resep');
		$rec['status_pasien'] =  $this->get_var('tipe_pasien');
		$rec['asal_pasien'] =  $this->get_var('asal_pasien');
		$pid = str_replace('-','',$norm);
		$rec['norm'] = $pid;
		$rec['total_dijamin'] = $this->get_var('total_dijamin');
		$rec['biaya_lain'] = $this->get_var('biaya_lain');
		$rec['shift'] = '';
		$rec['no_kwitansi1'] = '-';
		$rec['no_kwitansi2'] = '-';
		$rec['id_otc'] = '';
		$rec['noreg_new'] = '';
		$rec['notlp'] = $this->get_var('no_telp');
		$rec['keterangan'] = '';
		$rec['is_karyawan'] = 'f';
		//if($this->get_var('no_reg')!='' && $this->get_var('md')=='dailydose')
			//$kode_trans_daily = $base->dbGetOne("SELECT kode_trans FROM transaksi_daily WHERE noreg=$regpid");
		$rec['kode_trans_daily'] = $kode_trans_daily;
		
	    if($this->get_var('no_reg')!='') 
			$pid_pasien = $base->dbGetOne("SELECT pid FROM regpatient WHERE no_reg='".$this->get_var('no_reg')."'");
	    	    
	    if (intval($rec['noreg']) != 0)
		{
		  $rec['is_paketrawat'] = 't';
		}
		
		if($this->get_var('odid')!='')
		{
			$rec['odid'] = $this->get_var('odid');
		}
		
		$sql = "SELECT * FROM transaksi WHERE 1=2";
		$rs = $base->dbQuery($sql);
		
		$sqlo = $base->db->getInsertSql($rs, $rec);
		if($ok) $ok = $base->dbQuery($sqlo);
		
		### insert ke gl_trans	
		$rec1['gttid'] = 10;
		$norm = $this->get_var('norm');
		$pid = str_replace('-','',$norm);
		$rec1['description'] = "GS PID#".$pid." ".$this->get_var('nama_pasien');
		$rec1['create_id'] = $rec1['modify_id'] = $_SESSION['userdata']->pid;
		$rec1['trans_date'] = date('Y-m-d', strtotime($tanggal)).' '.date('H:i:s');
		$rec1['gcid'] = 1;
		$rec1['kode_gk'] = $kode_gk; // 1 = id gudang
		$rec1['other_id'] = 1; // pid pasien
		$rec1['reff_id'] = ($this->get_var('dr_id')!='')?$this->get_var('dr_id'):0; // id dokter kalau pasien OTC dokter harus ada ? digimakan?		
		$rec1['regpid'] = $regpid;
		$rec1['reff_name'] = $this->get_var('nama_pasien');
		$rec1['reff_code'] = $resep;
		$sql = "SELECT * FROM gl_trans WHERE 1=2";
		$rs = $base->dbQuery($sql);
		
		$sqlp = $base->db->getInsertSql($rs, $rec1);
		if($ok) $ok = $base->dbQuery($sqlp);

		//echo $sql;
		//OBAT
		
		//rawat inap atau rawat jalan ? untuk membedakan masuk ke coa_cogs atau ke coa_cogs_inpatient
		if($this->get_var('no_reg')!='')
			$rawat_inap = $base->dbGetOne("select is_inpatient from regpatient where regpid='".$regpid."'");
		
		if(!empty($this->P['lists']) && is_array($this->P['lists'])) 
		{
			foreach($this->P['lists'] as $k => $v) 
			{
				// obat
				//$kode_brg = substr($v[3],0,8);
				$kode_brg = $v[13];
				if($kode_brg!='')
				{
					$inkdbrg .= "'".trim($kode_brg)."',";
				}				
			}
		}
		
		$inkdbrg = trim($inkdbrg, ",");	
		//sql: SUM(a.vol*b.isikecil) as volume_sisa tidak cukup karena ketika ada obat yang expire akan ke ambil juga
		//solusi nya ganti dengan sql: CASE WHEN a.reff_date <= NOW() THEN 0 ELSE SUM(a.vol*b.isikecil) END AS volume_sisa
		//founded by hasancx
		$sql_stok = "SELECT 
								 a.kode_brg,c.coa_inv,c.kode_satuan,a.coid,
								 (CASE WHEN a.vol<0 THEN a.reff_id ELSE a.gltdid END) AS stock_id , a.reff_date,
								 CASE WHEN a.reff_date <= NOW() THEN 0 ELSE SUM(a.vol*b.isikecil) END AS volume_sisa,max(coalesce(a.other_text,'')) AS no_batch
								 FROM barang_satuan b, 
											gl_transdetail a 
												LEFT JOIN (SELECT a.coa_inv,b.kode_brg,b.kode_satuan 
																FROM mst_kel_brg a, mst_barang b
																WHERE b.kel_brg=a.kel_brg 
												) c ON (a.kode_brg=c.kode_brg)                
								 WHERE 
										a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL 
										AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL
										AND a.kode_brg=b.kode_brg AND a.kode_satuan=b.kode_satuan
										AND trim(a.kode_brg) IN (".$inkdbrg.") AND kode_gk=$kode_gk 
								 GROUP BY a.kode_brg,(CASE WHEN a.vol<0 THEN a.reff_id ELSE a.gltdid END),
										 a.reff_date,c.coa_inv,c.kode_satuan,a.coid
								 HAVING CASE WHEN a.reff_date <= NOW() THEN 0 ELSE SUM(a.vol*b.isikecil) END >0
								 ORDER BY a.reff_date";
		$rs_stok = $base->dbquery($sql_stok);
		
		#echo $sql_stok;
		$arr_stok = array();
		$i = 1;
		while (!$rs_stok->EOF)
		{	
			if ($tmp_kdbrd != $rs_stok->fields["kode_brg"])
			{
				$tmp_kdbrd = trim($rs_stok->fields["kode_brg"]);
				$tmp_stok = 0;
			}
			
		
			$tmp_stok += $rs_stok->fields["volume_sisa"];
			
			$arr_stok[$tmp_kdbrd][] = array("reff_date"=>$rs_stok->fields["reff_date"],
											"vol"=>$rs_stok->fields["volume_sisa"],
											"stock_id"=>$rs_stok->fields["stock_id"],
											"coa_inv"=>$rs_stok->fields["coa_inv"],
											"kode_satuan"=>$rs_stok->fields["kode_satuan"],
											"coid"=>$rs_stok->fields["coid"],// request kang hasan
											"stok"=>$tmp_stok,
											"no_batch"=>$rs_stok->fields["no_batch"],   
			);
			$rs_stok->MoveNext();
			$i++;
		}	
		
		#echo '<pre>';
		#print_r($arr_stok);
		#echo '</pre>';
		
		$i =1;
		$key_stok = 0;
		$rec2 = array();
		$rec3 = array();
		$rec4 = array();
		$rec5 = array();
		/***
		 *array {
			 * [0] => nomor
			 * [1] => nomor anak racikan
			 * [2] => checkbox
			 * [3] => nama obat
			 * [4] => qty
			 * [5] => kode satuan
			 * [6] => harga jual
			 * [7] => tuslah
			 * [8] => subtotal
			 * [9] => signa
			 * [10] => signa+
			 * [11] => dosis
			 * [12] => warning
			 * [13] => kode barang
			 * [14] => 
			 * [15] => dijamin
		 * */
		$sqli = array();
		$kode_brg = array();
		$quantity = array();
		$kode_trans = $base->dbGetOne("select currval('transapotik_seq') as kode");
		$gltid = $base->dbGetOne("select currval('gl_trans_gltid_seq') as kode");
				
		//echo '<pre>';
		//print_r($_SESSION['input_brg']);
		//echo '</pre><hr>';
			
				
		foreach($this->get_var('lists') as $k => $v)
		{			
			$reff_id = $base->dbGetOne("select nextval('gl_transdetail_gltdid_seq') as kode");
			
			$kode_brg = $v[13];//substr($v[3],0,8);
			$nama_barang = $v[3];
								
			//check stock
			// untuk obat
			if(is_numeric($v[0]) && $v[0]!='' && $v[13]!='')
			{
				$kode[$k] = $kode_brg;
				$quantity[$k] = $v[4];
				$kode_trans_d = $base->dbGetOne("select nextval('transapotik_d_seq') as kode");	
				$stok = $base->dbGetOne("select get_item_qty('".rtrim($kode_brg)."',$kode_gk,'".rtrim($v[5])."','".$this->get_var('tanggal')."') as qty");
				if($this->get_var('md')=='edit_resep')
				{
					$kuantiti = $base->dbGetOne("SELECT banyak FROM transaksi_d WHERE kode_trans='".$this->get_var('kode_trans')."' AND kode_brg='".$kode_brg."'");
					$stok = $stok + $kuantiti;
				}
				//echo $v[4].">".$stok;									
				if($v[4]>$stok)
				{
					//$tpl->assign('ONE','NO STOCK AVAILABLE. Please wait ...<script>alert(\'NO STOCK AVAILABLE\')</script><script>window.location.replace(\'index.php?mod=resep_pasien&&cmd='.$cmd.'&'.MYSID.'\');</script>');
					$ok=false;
					die('NO STOCK AVAILABLE. Please wait ...<script>alert(\'NO STOCK AVAILABLE\')</script><script>window.location.replace(\'index.php?mod=resep_pasien&&cmd='.$cmd.'&'.MYSID.'\');</script>');
					break;
				}			
						
				$qty = $base->dbGetOne("select get_isikecil('".$kode_brg."','".$v[5]."') as isikecil");
				$qty = $qty*$v[4];
				//echo  'qty * harga = ' . $qty . ' * ' . $v['harga'] . '<hr>';
				$rec2["kode_brg"] = $kode_brg;
				$rec2["banyak"] = $v[4];
				$rec2["jumlah"] = ($v[4]*$v[6])+$v[7];
				$rec2["harga_satuan"] = $v[6];
				$rec2["embalase"] = $v[7];
				$rec2["kode_trans"] = $kode_trans;
				$rec2["kode_satuan"] = $v[5];
				$rec2["signa"] = $v[9];
				$rec2["signa_tambahan"] = $v[10];
				$rec2["kode_trans_d"] = $kode_trans_d;
				$rec2["nama_barang"] = $v[3];
				//$rec2["kode_supp"] = $v['kode_brg'];
				//$rec2["exp_date"] = $v['kode_brg'];
				$rec2["tuslah"] = $v[7];
				$rec2["is_apotik"] = 't';
				$rec2["is_dijamin"] = $v[15];
				$rec2["potongan"] = $this->get_var('total_potongan');
				$rec2["bphid"] = 16;
				//$rec2["id_stock"] = $arr_stok[$vv['kode_brg']][count($arr_stok[$v['kode_brg']])-1]['stock_id'];
				$rec2["puyer"] = '';
				$rec2["harga_jaminan"] = 0;//($v['jamin']=='t')?$v['subtotal']:0;//$this->get_var('total_dijamin');
				//$rec2["biaya_pasien"] = 0;
				//$rec2["biaya_pasien"] = $this->_getHargaStandar($base,$v[13]);
				$rec2["dosis"] = $v[11];
				//$rec2["duration"] = $v['kode_brg'];
				$rec2["peringatan"] = $v[12];
				$rec2["hargaratarata"] = $v[6];
				//$rec2["selisih_edit"] = $v['kode_brg'];
				$rec2["kode_gk_obat"] = $kode_gk;
				$rec2["kel_brg"] = $kode_brg;
				$sql = "SELECT * FROM transaksi_d WHERE 1=2";
				$rs = $base->dbquery($sql);
				$sqli[] = $base->db->getInsertSQL($rs,$rec2);
			}
			
			// header racikan
			if($v[13]=='')
			{
				$kode_trans_d_p = $base->dbGetOne("select nextval('transapotik_d_seq') as kode");
				$rec3["kode_trans"] = $kode_trans;
				$rec3["kode_trans_d"] = $kode_trans_d_p;
				$rec3["kode_brg"] = 'OBT00000';
				$rec3["banyak"] = $v[4];
				$rec3["jumlah"] = ($v[4]*$v[6])+$v[7];
				$rec3["harga_satuan"] = $v[6];
				$rec3["embalase"] = $v[7];
				$rec3["kode_satuan"] = $v[5];
				$rec3["signa"] = $v[9];
				$rec3["signa_tambahan"] = $v[10];
				$rec3["dosis"] = $v[11];			
				$rec3["peringatan"] = $v[12];
				//$rec2["exp_date"] = $value['reff_date'];
				//$rec3["kode_supp"] = '';
				//$rec3["is_apotik"]		
				$rec3["is_dijamin"] = ($v[15]=='')?'f':$v[15];				
				$rec3["nama_barang"] = $v[3];				
				$rec3["tuslah"] = $v[7];
				$rec3["hargaratarata"] = 0;
				$rec3["kode_gk_obat"] = $kode_gk;
				$rec3["selisih_edit_puyer"] = '';
				$sql = "SELECT * FROM transaksi_d WHERE 1=2";
				$rs = $base->dbquery($sql);
				$sqli[] = $base->db->getInsertSQL($rs,$rec3);
			}
			
			if($v[1]!='')
			{
				$kode_trans_d_d = $base->dbGetOne("select nextval('transaksi_puyer_d_kode_trans_d_d_seq') as kode");
				//print_r($arr_stok);
				$stok = $base->dbGetOne("select get_item_qty('".rtrim($kode_brg)."',$kode_gk,'".rtrim($v[5])."','".$this->get_var('tanggal')."') as qty");
				$jumlah = ($kode[$k]==$kode_brg)?($quantity[$k]+$v[4]):$v[4];						
				if($this->get_var('md')=='edit_resep')
				{
					$kuantiti = $base->dbGetOne("SELECT banyak FROM transaksi_d WHERE kode_trans='".$this->get_var('kode_trans')."' AND kode_brg='".$kode_brg."'");
					$stok = $stok + $kuantiti;
				}
						
				if($jumlah>$stok)
				{
					//$tpl->assign('ONE','NO STOCK AVAILABLE. Please wait ...<script>alert(\'NO STOCK AVAILABLE\')</script><script>window.location.replace(\'index.php?mod=resep_pasien&&cmd='.$cmd.'&'.MYSID.'\');</script>');					
					$ok=false;
					die('NO STOCK AVAILABLE. Please wait ...<script>alert(\'NO STOCK AVAILABLE\')</script><script>window.location.replace(\'index.php?mod=resep_pasien&&cmd='.$cmd.'&'.MYSID.'\');</script>');
					break;
				}
							
				$qty2 = $base->dbGetOne("select get_isikecil('".$kode_brg."','".$v[5]."') as isikecil");
				$qty2 = $qty2*$v[4];
				// anak puyer
				//$kode_trans_d_d = $base->dbGetOne("select nextval('transaksi_puyer_d_kode_trans_d_d_seq') as kode");
				$rec3["kode_trans"] = $kode_trans;
				$rec3["kode_trans_d"] = $kode_trans_d_p;
				$rec3["kode_brg"] = $kode_brg;
				$rec3["banyak"] = $v[4];
				$rec3["jumlah"] = ($v[4]*$v[6])+$v[7]; // masukan apa adanya
				$rec3["harga_satuan"] = $v[6];
				$rec3["embalase"] = $v[7];
				$rec3["kode_satuan"] = $v[5];
				//$rec3["exp_date"] = $value['reff_date'];
				//$rec3["kode_supp"] = '';
				//$rec3["is_apotik"]
				$rec3["biaya_pasien"] = $this->_getHargaStandar($base,$kode_brg);
				$rec2["is_dijamin"] =  ($v[15]=='')?'f':$v[15];
				$rec3["nama_barang"] = $v[3];
				$rec3["kode_trans_d_d"] = $kode_trans_d_d;
				$rec3["tuslah"] = $v[7];
				$rec3["hargaratarata"] = 0;
				$rec3["kode_gk_obat_puyer"] = $kode_gk;
				$rec3["selisih_edit_puyer"] = '';
					
				$sql = "SELECT * FROM transaksi_puyer_d WHERE 1=2";
				$rs = $base->dbquery($sql);
				$sqli[] = $base->db->getInsertSQL($rs,$rec3);
			}
				
			//############################
			//############################
			// gl_trans & gl_transdetail
			//############################
			//############################
			if(is_numeric($v[0]) && $v[0]!='' && $v[13]!='')
			{	
				$kecil = $base->dbGetOne("select get_isikecil('".$kode_brg."','".$v[5]."') as isikecil");
				$v['jumlah_kirim'] = $v[4]*$kecil;
				for($stat=1; $stat<=2; $stat++)
				{
					unset($jumlah_kirim);
					$jumlah_kirim = $v['jumlah_kirim'];
					$rec4['gltid'] = $gltid;
					$rec4['gttid'] = 10;						
					$rec4['gttid_type'] = $kode_trans_d;
					//$rec4['gttid_sub_type'] = $jamin; // /* is_dijamin: 't' atau 'f' */
					
					$arr_nama_brg = explode('-',$v[3]);
					$nama_brg = $arr_nama_brg[1];
					$rec4['detailnote'] = 'GS BRG#'.$kode_brg.$nama_brg;
					$rec4['create_id'] = $rec4['modify_id'] = $_SESSION['userdata']->pid;
					$rec4['trans_date'] = date('Y-m-d', strtotime($this->get_var('tanggal'))).' '.date('H:i:s');
					$rec4['gcid'] = 1; # selalu 1
					$rec4['kode_brg'] = trim($v[13]);
					$rec4['kode_gk'] = $kode_gk;
					$rec4['regpid'] = $regpid;
					$rec4['reff_code'] = $resep;
					
					foreach($arr_stok[$kode_brg] as $key => $value)
					{							
						$rec4['credit'] = 0;
						$rec4['debet'] = 0;
						$rec4['debet_curr'] = 0;								
						$rec4['credit_curr'] = 0;
							
						$isikecil = $base->dbGetOne("select get_isikecil('".$kode_brg."','".$value['kode_satuan']."') as isikecil");
						
						if($jumlah_kirim <= 0)
						{
							break;
						}
						$temp = $jumlah_kirim;
						$jumlah_kirim = $jumlah_kirim - ($value['vol']*$isikecil);
						
						if ($jumlah_kirim<=0)
						{
							$kirim = ($temp*$isikecil);
						}           
						else
						{
							$kirim = ($value['vol']*$isikecil);
						}                                                         
						
						if($stat==1) // coa inventory
						{	
							$avg = $base->dbGetOne("select get_avg_value_new('".$kode_brg."','".$value['kode_satuan']."')");
							#echo $avg;
							$rec4['vol'] = -($kirim);				
							$rec4['coaid'] = $value['coa_inv'];
							$rec4['credit'] = ($kirim*$isikecil*$avg);
							#echo "coa inv".$kirim."*".$isikecil."*".$avg;
							$rec4['credit_curr'] = '';//$v['harga'];
							$rec4['reff_id'] = $value['stock_id'];
							$rec4['kode_satuan'] = trim($value['kode_satuan']);
							$rec4['other_code'] = $v[9]; // cygna
							$rec4['other_reff_code'] = $this->get_var('nama_pasien'); // nama pasien
							$rec4['other_value'] = $this->get_var('embalase'); // tuslah
							$rec4['other_subtotal'] = $v[8]; // harga jual sesuai qty
							$rec4['reff_date'] = $value['reff_date']; // expired date
							$rec4['other_text'] = $value['no_batch']; // no_batch
							$rec4['other_id'] = $pid_pasien; //pid pasien
							$rec4['coid']=$value['coid'];								
						}
						
						if($stat==2) // insert u/ coa cogs
						{							
							$avg2 = $base->dbGetOne("select get_avg_value('".$kode_brg."','".$value['kode_satuan']."') as harga");
							#var_dump($avg2);
							$fields_change = ($rawat_inap=='t')?'coa_cogs_inpatient':'coa_cogs';
							$rec4['vol'] = ($kirim);
							
							$scogs = "SELECT b.".$fields_change." FROM mst_barang a, mst_kel_brg b WHERE b.kel_brg=a.kel_brg AND a.kode_brg='".trim($kode_brg)."'";
							$coaid = $base->dbGetOne($scogs);			
							$rec4['coaid'] = $coaid;
							$rec4['debet'] = ($kirim*$isikecil*$avg2);
							#echo "cogs".$kirim."*".$isikecil."*".$avg2;
							$rec4['kode_satuan'] = trim($value['kode_satuan']);
							$rec4['debet_curr'] = 0;
							$rec4['reff_date'] = null;
							$rec4['other_id'] = null;
							$rec4['reff_id'] = $reff_id;
							$rec4['other_text'] = null;
							$rec4['coid']=$value['coid'];
							$rec4['other_subtotal']=null;
						}
							
							$sql = "SELECT * FROM gl_transdetail WHERE 1=2";
							$rs = $base->dbquery($sql);
							$sqli[] = $base->db->getInsertSQL($rs,$rec4);							
						}
					}								
			}
			// untuk racikan
			// header racikan
			if($v[13]=='')
			{
				$rec6['credit'] = 0;
				$rec6['debet'] = 0;
				$rec6['debet_curr'] = 0;								
				$rec6['credit_curr'] = 0;					
						
				$coa_racikan = $base->dbGetOne("SELECT a.coa_inv,b.kode_brg,b.kode_satuan 
													FROM mst_kel_brg a, mst_barang b
													WHERE b.kel_brg=a.kel_brg AND b.kode_brg='OBT00000'");								
				// header puyer / racikan
				$rec6['gltid'] = $gltid;
				$rec6['gttid'] = 10;
				$rec6['coaid'] = $coa_racikan;
				$rec6['vol'] = 0;
				$rec6['kode_satuan'] = $v[5];
				$rec6['credit'] = 0;
				$rec6['credit_curr'] = 0;
				$rec6['detailnote'] = $v[3];
				$rec6['create_id'] = $rec6['modify_id'] = $_SESSION['userdata']->pid;
				$rec6['trans_date'] = date('Y-m-d', strtotime($this->get_var('tanggal'))).' '.date('H:i:s');
				$rec6['gcid'] = 1; # selalu 1
				$rec6['gttid_type'] = $kode_trans_d_p; # kode_trans_d di transaksi_d
				$rec6['kode_brg'] = 'OBT00000'; # OBT00000 khusus puyer
				$rec6['kode_gk'] = $kode_gk; # kode_gk combo departemen
				$rec6['reff_id'] = NULL;
				$rec6['regpid'] = $regpid;
				$rec6['reff_code'] = $resep;
				$rec6['other_reff_code'] = $this->get_var('nama_pasien'); // nama pasien
				$rec6['other_value'] = $v[4]; # untuk puyer, vol nya
				$arr_date = explode('-',$this->get_var('tanggal'));
				$t = date('Y-m-d',strtotime($arr_date[2].'-'.$arr_date[1].'-'.$arr_date[0]));							
				$date = strtotime(date("Y-m-d", strtotime($tanggal )) . " +2 week");
				$rec6['reff_date'] = date('Y-m-d',$date); # expired date puyer: 2 minggu stlh trans_date
				$rec6['other_id'] = $pid_pasien; //pid pasien
						
				$sql = "SELECT * FROM gl_transdetail WHERE 1=2";
				$rs = $base->dbquery($sql);
				$sqli[] = $base->db->getInsertSQL($rs,$rec6);
			}
			
			if($v[1]!='')
			{					
				$v['jumlah_kirim'] = $v[4];
				for($stat=1; $stat<=2; $stat++)
				{
					unset($jumlah_kirim);
					$jumlah_kirim = $v['jumlah_kirim'];
									
					$rec5['gltid'] = $gltid;
					$rec5['gttid'] = 10;					
					$arr_nama_brg = explode('-',$v[3]);
					$nama_brg = $arr_nama_brg[1];
					$rec5['detailnote'] = 'GS BRG#'.$kode_brg.$nama_brg;
					$rec5['create_id'] = $rec5['modify_id'] = $_SESSION['userdata']->pid;
					$rec5['trans_date'] = date('Y-m-d', strtotime($this->get_var('tanggal'))).' '.date('H:i:s');
					$rec5['gcid'] = 1; # selalu 1
					$rec5['gttid_type'] = $kode_trans_d_p; # kode_trans_d di transaksi_d
					$rec5['kode_brg'] = trim($v[13]);
					$rec5['kode_gk'] = $kode_gk; # kode_gk combo departemen
					$rec5['regpid'] = $regpid;
					$rec5['reff_code'] = $resep;
					//$rec5['other_value'] = null;
					foreach($arr_stok[$kode_brg] as $key => $value)
					{
						$rec5['credit'] = 0;
						$rec5['debet'] = 0;
						$rec5['debet_curr'] = 0;								
						$rec5['credit_curr'] = 0;									
											
						$isikecil = $base->dbGetOne("select get_isikecil('".$kode_brg."','".$value['kode_satuan']."') as isikecil");
						if($jumlah_kirim <= 0)
						{
							break;
						}
						$temp = $jumlah_kirim;
						$jumlah_kirim = $jumlah_kirim - ($value['vol']*$isikecil);
											
						if ($jumlah_kirim<=0)
						{
							$kirim = ($temp*$isikecil);
						}           
						else
						{
							$kirim = ($value['vol']*$isikecil);
						}                                                         
																			
						if($stat==1) // coa inventory
						{								
							$avg = $base->dbGetOne("select get_avg_value('".$kode_brg."','".$value['kode_satuan']."') as harga");
							$isikecil = $base->dbGetOne("select get_isikecil('".$kode_brg."','".$value['kode_satuan']."') as isikecil");
								
							$rec5['vol'] = -($kirim);				
							$rec5['coaid'] = $value['coa_inv'];
							$rec5['credit'] = ($kirim*$isikecil*$avg);
							$rec5['credit_curr'] = '';//$vv['harga'];
							$rec5['reff_id'] = $value['stock_id'];
							$rec5['kode_satuan'] = trim($value['kode_satuan']);
							$rec5['other_code'] = $v[9]; // cygna
							$rec5['other_reff_code'] = $this->get_var('nama_pasien'); // nama pasien
							//$rec5['other_value'] = $this->get_var('embalase'); // tuslah
							$rec5['other_subtotal'] = $v[8]; // harga jual sesuai qty
							$rec5['reff_date'] = $value['reff_date']; // expired date
							$rec5['other_text'] = $value['no_batch']; // no_batch
							$rec5['other_id'] = $pid_pasien; //pid pasien	
							$rec5['subid']= $kode_trans_d_d; # kode_trans_d_d dari transaksi_puyer_d (khusus untuk detail puyer)
							$rec5['coid']=$value['coid'];
						}
											
						if($stat==2) // insert u/ coa cogs
						{
							$avg2 = $base->dbGetOne("select get_avg_value('".$kode_brg."','".$value['kode_satuan']."') as harga");
							$fields_change = ($rawat_inap=='t')?'coa_cogs_inpatient':'coa_cogs';
							$rec5['vol'] = ($kirim);
							$scogs = "SELECT b.".$fields_change." FROM mst_barang a, mst_kel_brg b WHERE b.kel_brg=a.kel_brg AND a.kode_brg='".trim($kode_brg)."'";
							$coaid = $base->dbGetOne($scogs);
							$rec5['coaid'] = $coaid;
							$rec5['debet'] = ($kirim*$isikecil*$avg2);
							$rec5['kode_satuan'] = trim($value['kode_satuan']);
							$rec5['debet_curr'] = 0;								
							$rec5['reff_id'] = $reff_id; #ref ke row source gltdid di gl_transdetail sebelumnya 
							$rec5['subid'] = null;
							$rec5['other_reff_code'] = null;
							$rec5['other_id'] = null;
							$rec5['reff_date'] = null;
							$rec5['other_text'] = null;
							$rec5['coid']=$value['coid'];
							$rec5['other_subtotal'] = null;
						}
						//print_r($rec5);
						$sql = "SELECT * FROM gl_transdetail WHERE 1=2";
						$rs = $base->dbquery($sql);
						$sqli[] = $base->db->getInsertSQL($rs,$rec5);
					}
				}
			}				
		}
	
		// update jadi true
		if($ok) 
		{
			$sql = "SELECT * FROM gl_trans WHERE gltid=$gltid";
			$rs = $base->dbQuery($sql);
			$posted = array();
			$posted['is_posted'] = 't';
			
			$sqli[] = $base->db->getUpdatesql($rs, $posted);
			
			// update juga resep pasien
			if($this->get_var('odid')!='')
			{
				$sql = "SELECT status_resep,is_check_resep FROM ops_diagnosa WHERE odid=".$this->get_var('odid');
				$rs = $base->dbQuery($sql);
				$ops = array();
				$ops['status_resep'] = 't';
				$ops['is_check_resep'] = 'TRUE';
			
				$sqli[] = $base->db->getUpdatesql($rs, $ops);
			}
		}		
			
			
		if($base->db->debug==true)
		{
			echo '<pre>';			
			print_r($sqli);			
			echo '</pre>';
			$base->db->rollBackTrans();
			die('TESTER');
		}

		if($ok) $ret = $base->array_trans_execute($sqli);
		
		if ($ret=='')
		{
			$base->db->commitTrans();
			$pid = ($this->get_var('asal_pasien')=='OTC')?0:$this->get_var('pid');
			if($this->get_var('asal_pasien')=='OTC' ||  $this->get_var('asal_pasien')=='Rawat Jalan')
			{
				if($this->get_var('odid')!='')
				{
					echo '<script>
						window.open("?mod=kasir_lihat_bill_nomenu&from=apotek&cb_bphid=16&pid='.$pid.'&tgl='.$tanggal.'&kode_gk='.$kode_gk.'&kode_trans='.$kode_trans.'&gltid='.$gltid.'&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'",
	"mywindow","status=1,toolbar=0,scrollbars=1,width=1024,height=800");
					';	
					echo 'window.open("?mod=resep_pasien_noheader&cmd=choosePrint&mode=elektronik&asl=rawat inap&tgl='.$tanggal.'&kode_gk='.$kode_gk.'&kode_trans='.$kode_trans.'&gltid='.$gltid.'&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'",
"mywindow2","status=1,toolbar=0,scrollbars=1,width=600,height=200");</script>';	
				}
				else
				{			
					echo '<script>
						window.open("?mod=kasir_lihat_bill_nomenu&from=apotek&cb_bphid=16&pid='.$pid.'&tgl='.$tanggal.'&kode_gk='.$kode_gk.'&kode_trans='.$kode_trans.'&gltid='.$gltid.'&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'",
	"mywindow","status=1,toolbar=0,scrollbars=1,width=1024,height=800");';				
					echo 'window.open("?mod=resep_pasien_noheader&cmd=choosePrint&mode=&asl=rawat inap&tgl='.$tanggal.'&kode_gk='.$kode_gk.'&kode_trans='.$kode_trans.'&gltid='.$gltid.'&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'",
	"mywindow2","status=1,toolbar=0,scrollbars=1,width=600,height=200");</script>';
				}
			}
			else // rawat inap
			{				
				if($mode=='dailydose')
				{
					echo '<script>
					window.open("?mod=resep_pasien_noheader&cmd=choosePrint&mode=dailydose&asl=rawat inap&tgl='.$tanggal.'&kode_gk='.$kode_gk.'&kode_trans='.$kode_trans.'&gltid='.$gltid.'&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'",
"mywindow","status=1,toolbar=0,scrollbars=1,width=600,height=200");</script>';
				}
				else
				{
					echo '<script>
					window.open("?mod=resep_pasien_noheader&cmd=choosePrint&mode=&asl=rawat inap&tgl='.$tanggal.'&kode_gk='.$kode_gk.'&kode_trans='.$kode_trans.'&gltid='.$gltid.'&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'",
"mywindow","status=1,toolbar=0,scrollbars=1,width=600,height=200");</script>';					
				}
			}
			$tpl->assign('ONE','OK. Please wait ...<script>window.location.replace(\'?mod=resep_pasienv2&cmd=transaksi_apotek&info=clear&'.MYSID.'\')</script>');
		}
		else 
		{
			$base->db->rollBackTrans();
			$tpl->assign('ONE',$ret);
		}
		$base->kcfg['soft_error'] = false;
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_choosePrint($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('transaksi_farmasi_print_list.html');
		$kode = $this->get_var('kode_trans');
		$kode_gk = $this->get_var('kode_gk');
		$gltid = $this->get_var('gltid');
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$tgl = $this->get_var('tgl');
		$asl = $this->get_var('asl');
		$mode = $this->get_var('mode');
		
		$tpl->assign(array(
			'vkode'			=>	$kode,		
			'vkode_gk'		=>	$kode_gk,
			'vgltid'	=>	$gltid,
			'vpid'		=>	$pid,
			'vregpid'	=>	$regpid,
			'vtgl'		=> $tgl,
			'vasl'		=> $asl,
			'vmode'		=> $mode,
			'Alamat Pasien'	=>	$tgl,
			'SID'			=>	MYSID		
		));
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_printSerahterima($base)/*{{{*/
	{		
		$tpl = $base->_get_tpl('print_serah_terima.html');
		$tpl1 =& $tpl->defineDynamicBlock('row');		
		
		#$base->db->debug = true;
		
		loadclass('dateparse');
		$dp = new dateparse;
		
		$tgl = $this->get_var('tgl');
		$kode_trans = $this->get_var('kode');
		$gltid = $this->get_var('gltid');
		$mode = $this->get_var('mode');
		$kode_gk = $this->get_var('kode_gk');
		
		$s = "SELECT b.is_inpatient,b.pid,a.nama_pasien,a.noreg, b.no_reg
			,a.tanggal
			,b.doctor_id
			,a.no_resep
			,b.alamat_bebas
			,d.name_short
			,b.current_bed_nr as hbid
			,b.reg_date
			,EXTRACT(year from AGE(NOW(), c.date_birth)) as umur
				FROM transaksi a, regpatient b, person c, department d
				where b.pid=c.pid AND a.noreg=b.regpid AND d.did=b.current_dept_nr AND a.kode_trans=$kode_trans";
		$pasien = $base->dbQuery($s);
		
		#echo $s;
		if($pasien->fields['is_inpatient']=='t') {
			$sqd = "SELECT class_name || ' / ' || bed_prefix FROM vhotel_bed WHERE hbid=".$pasien->fields['hbid'];
			$room = $base->dbGetOne("SELECT room_location FROM vhotel_bed WHERE hbid=".$pasien->fields['hbid']);	
			#echo "SELECT hcid FROM vhotel_bed WHERE hbid=".$pasien->fields['hbid'];
			$vdept = $base->dbGetOne($sqd);
			$asal = $base->getLang('Rawat Inap');
		} else {
			$vdept = $rs->fields['name_short'];
			$asal = $base->getLang('Rawat Jalan');
			//$hcid = 0;//$rs->fields['did'];
			$hcid = ($rs->fields['did']!='')?$rs->fields['did']:0;
		}
		
		
		$tpl->Assign(array(
			'VNORM'     => $this->get_medical_record_id($pasien->fields['pid']),
			'VREG'	=> $pasien->fields['no_reg'],
			'VNAMA_PASIEN' => $pasien->fields['nama_pasien'],
			'VALAMAT'	=> $pasien->fields['alamat_bebas'],
			'VTGL'   => $dp->dbtstamp2stringlong($pasien->fields['tanggal']),
			'VDOC'	=> $this->_get_doctor_name($base, $pasien->fields['doctor_id']),
			'VRESEP'	=> $pasien->fields['no_resep'],
			'VUMUR'		=> $pasien->fields['umur'],
			'VNOW'		=> $dp->dbtstamp2string(date('Y-m-d')),
			'VCLASS'	=> $vdept,
			'VROOM'		=> $room,
			'VTGL_IN'	=> $dp->dbtstamp2stringlong($pasien->fields['reg_date']),
		));
		
		
		$sql = "SELECT 
				b.kode_trans_d,
				CASE WHEN a.kode_brg='OBT00000' THEN b.nama_barang ELSE c.nama_brg END AS nama_brg,
				CASE WHEN a.kode_brg='OBT00000' THEN SUM(b.banyak) ELSE SUM(abs(a.vol)) END as jml,
				a.kode_satuan,
				b.signa,
				a.subid,
				a.kode_brg,
				d.kode_trans_daily,
				f.duration,
				f.banyak,
				f.jumlah,
				d.nama_user,
				d.no_resep,
				d.tanggal,
				(select sum(x.banyak)
					from transaksi y, transaksi_d x
					where y.kode_trans = x.kode_trans
					and y.kode_trans_daily = d.kode_trans_daily
					and x.kode_brg = a.kode_brg
					AND y.tanggal < d.tanggal ORDER BY max(y.tanggal) DESC limit 1) AS prev				
				FROM gl_transdetail a
				LEFT JOIN transaksi_d b ON (a.gttid_type=b.kode_trans_d)
				LEFT JOIN transaksi d ON (d.kode_trans=b.kode_trans)
				LEFT JOIN transaksi_daily e ON (e.kode_trans=d.kode_trans_daily)
				LEFT JOIN transaksi_daily_d f ON (f.kode_trans=e.kode_trans AND a.kode_brg=f.kode_brg)				
				--LEFT JOIN signa d ON (trim(b.signa)=trim(d.sdesc))
				LEFT JOIN mst_barang c ON (a.kode_brg=c.kode_brg)				
				WHERE a.kode_gk=$kode_gk AND b.kode_trans=$kode_trans 
				AND a.gttid=10 AND a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL 
				AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL
				GROUP BY b.kode_trans_d,a.kode_brg,b.nama_barang,c.nama_brg,b.banyak,a.kode_satuan,
						b.signa,
						a.subid,
						a.kode_brg,
						d.kode_trans_daily,
						f.duration,
						f.banyak,
						f.jumlah,
						d.nama_user,
						d.no_resep,
						d.tanggal
				ORDER BY a.subid DESC";
		#echo "<pre>".$sql."</pre>";
		$rs = $base->dbQuery($sql);
		$i = 1;
		while(!$rs->EOF)
		{
			/*$s = "select b.banyak,a.tanggal
							from transaksi a, transaksi_d b
							where a.kode_trans = b.kode_trans
							and a.kode_trans_daily = ".$rs->fields['kode_trans_daily']."
							and b.kode_brg = '".$rs->fields['kode_brg']."'
							AND a.tanggal < '".$rs->fields['tanggal']."'
							ORDER BY a.tanggal DESC LIMIT 1";
			
			#echo "<pre>".$s."</pre>";
			
			$rss = $base->dbQuery($s);*/
			
			
			$jdtotal = $rs->fields['jml'];
							
			$freq = @floatval($rs->fields['jumlah']);
			$jmlhari = $rs->fields['duration'];
			$qty = @floatval($rs->fields['banyak']);
			$total = round($qty*$freq*$jmlhari,0);		

			if($rs->fields['prev']!="")
			{
				$sisa_out = @floatval($total-$rs->fields['prev']);
				$sisa = ($sisa_out-$jdtotal);
			}
			else
			{
				$sisa_out = 0;
				$sisa = ($total-$jdtotal);
			}

			
			$tpl->assignDynamic('row', array(
					'VNAMAPASIEN'  => $rs->fields['nama_pasien'],					
					'VASAL'      => $asal,					
					'VQTY'		=> number_format($jdtotal),
					'VNAMA_OBAT'	=> ($rs->fields['kode_trans_d']==$kode_trans_d)?"&nbsp;&nbsp;&nbsp;&nbsp;".$rs->fields['nama_brg']:$rs->fields['nama_brg'],
					'VDOSIS' 	=> ($rs->fields['dosis']=='')?"****":$rs->fields['dosis'],
					'VSIGNA'	=> ($rs->fields['signa']=='')?"****":$rs->fields['signa'],
					'VSIGNAPLUS' => ($rs->fields['signa_tambahan']=='')?"****":$rs->fields['signa_tambahan'],
					'VWARNING'	=> ($rs->fields['peringatan']=='')?"****":$rs->fields['peringatan'],					
					'VRESEP'	=> $rs->fields['no_resep'],
					'VSATUAN'	=> $rs->fields['kode_satuan'],
					'VKODE_OBAT' => $rs->fields['kode_brg'],
					'VJMLMINTA'	=> $total,
					'VSISA'		=> $sisa_out,
					'VSISA2'		=> $sisa,
					'VRESEP'	=> $pasien->fields['no_resep'],
					'VNO'		=> $i,
					'VDAILYDOSAGE' => '',
					'VUSER'		=> $rs->fields['nama_user']
				));			 			  			  
			$tpl->parseConcatDynamic('row');
			
			$kode_trans_d = $rs->fields['kode_trans_d'];
			
			$rs->moveNext();
			$i++;
			
		}		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_printResepElektronik($base)/*{{{*/
	{		
		$tpl = $base->_get_tpl('print_resep_elektronik.html');
		$tpl1 =& $tpl->defineDynamicBlock('row');		
		
		$base->db->debug = true;
		
		loadclass('dateparse');
		$dp = new dateparse;
		
		$tgl = $this->get_var('tgl');
		$kode_trans = $this->get_var('kode');
		$gltid = $this->get_var('gltid');
		$mode = $this->get_var('mode');
		$kode_gk = $this->get_var('kode_gk');
		
		$s = "SELECT b.pid,a.nama_pasien,a.noreg, b.no_reg,a.tanggal,b.doctor_id,a.no_resep,b.alamat_bebas,EXTRACT(year from AGE(NOW(), c.date_birth)) as umur
				FROM transaksi a, regpatient b, person c
				where b.pid=c.pid AND a.noreg=b.regpid AND a.kode_trans=$kode_trans";
		$pasien = $base->dbQuery($s);
		
		$tpl->Assign(array(
			'VNORM'     => $this->get_medical_record_id($pasien->fields['pid']),
			'VREG'	=> $pasien->fields['no_reg'],
			'VNAMA_PASIEN' => $pasien->fields['nama_pasien'],
			'VALAMAT'	=> $pasien->fields['alamat_bebas'],
			'VTGL'   => $dp->dbtstamp2string($pasien->fields['tanggal']),
			'VDOC'	=> $this->_get_doctor_name($base, $pasien->fields['doctor_id']),
			'VRESEP'	=> $pasien->fields['no_resep'],
			'VUMUR'		=> $pasien->fields['umur'],
			'VNOW'		=> $dp->dbtstamp2string(date('Y-m-d')),
		));
		
		
		$sql = "SELECT 
				b.kode_trans_d,
				CASE WHEN a.kode_brg='OBT00000' THEN b.nama_barang ELSE c.nama_brg END AS nama_brg,
				CASE WHEN a.kode_brg='OBT00000' THEN b.banyak ELSE abs(a.vol) END as jml,
				a.kode_satuan,
				b.signa,
				a.subid
				FROM gl_transdetail a
				LEFT JOIN transaksi_d b ON (a.gttid_type=b.kode_trans_d)
				--LEFT JOIN signa d ON (trim(b.signa)=trim(d.sdesc))
				LEFT JOIN mst_barang c ON (a.kode_brg=c.kode_brg)				
				WHERE a.kode_gk=$kode_gk AND b.kode_trans=$kode_trans 
				AND a.gttid=10 AND a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL 
				AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL		
				ORDER BY a.gltdid,a.subid DESC";
		#echo "<pre>".$sql."</pre>";
		$rs = $base->dbQuery($sql);
		

		
		while(!$rs->EOF)
		{								
			$scode = $base->dbGetOne("SELECT scode FROM signa WHERE sdesc='".$rs->fields['signa']."'");
			$tpl->assignDynamic('row', array(
					'VNAMAPASIEN'  => $rs->fields['nama_pasien'],					
					'VASAL'      => $asal,					
					'VQTY'		=> $this->romanNumerals(number_format($rs->fields['jml'])),
					'VNAMA_OBAT'	=> ($rs->fields['kode_trans_d']==$kode_trans_d)?"&nbsp;&nbsp;&nbsp;&nbsp;".$rs->fields['nama_brg']:$rs->fields['nama_brg'],
					'VDOSIS' 	=> ($rs->fields['dosis']=='')?"****":$rs->fields['dosis'],
					'VSIGNA'	=> ($rs->fields['signa']=='')?"****":$rs->fields['signa'],
					'VSIGNAPLUS' => ($rs->fields['signa_tambahan']=='')?"****":$rs->fields['signa_tambahan'],
					'VWARNING'	=> ($rs->fields['peringatan']=='')?"****":$rs->fields['peringatan'],					
					'VRESEP'	=> $rs->fields['no_resep'],
					'VSATUAN'	=> $rs->fields['kode_satuan'],
				));			 			  			  
			$tpl->parseConcatDynamic('row');
			
			$kode_trans_d = $rs->fields['kode_trans_d'];
			
			$rs->moveNext();
			
			
		}		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_actTransaction_SESSION($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('one_var.html');	
		
		//$total_net = preg_replace('/[^-0-9]/i', '', $this->get_var('total_nett')); 
		$total_net = number_format($this->get_var('total_nett'),2,'','');
		$total_setelah_potongan = preg_replace('/[^-0-9]/i', '', $this->get_var('total_setelah_potongan')); 
		//$mode = ($this->get_var('mode')!='')?$this->get_var('mode'):$this->get_var('md');
		$mode = $this->get_var('md');
		
		#$base->db->debug = true;
		//echo '<pre>';				
		#print_r($_SESSION['input_brg']);		
		//echo '</pre>';
		//die;
		$ok = true;
		$rec = array();
		$base->kcfg['soft_error'] = true;
		
		$base->db->beginTrans();
		
		$base->dbquery($this->lock_sql);
		
		$sqli = array();
		if($this->get_var('md')=='edit_resep')
		{
			$kode_trans = $this->get_var('kode_trans');
			$gltid = $this->get_var('gltid');

			// check dulu apa sudah di confirmed bill ?
			$r = $base->dbGetOne("SELECT kode_trans_d FROM transaksi_d WHERE kode_trans=$kode_trans");
			
			$bill_id = ($r!='')?$r:0;
			
			$is_confirmed = $base->dbGetOne("SELECT bpid FROM bill_patient_row WHERE bill_id=$bill_id");		
			if($is_confirmed!='')
			{
				$msg = $base->getLang('You Cannot Delete Confirmed Bill');
				
				$url = $_SERVER['HTTP_REFERER'];				 
				/*$tpl->assign('ONE','<script>alert(\'You Cannot Delete Confirmed Bill\');window.location.replace(\'?mod=resep_pasien&cmd=transaksi_apotek&info=clear&'.MYSID.'\');</script>');*/
				
				echo '<script>alert(\'You Cannot Delete Confirmed Bill\');window.location.replace(\''.$url.'\');</script>';
				die;
			}
			
			
			//delete first
			$sqlb = array();
			if($this->get_var('asal_pasien')=='OTC')
			{
				$regpid = $base->dbGetOne("SELECT regpid FROM regpatient WHERE no_reg='".$this->get_var('no_reg')."'");
				$sqlb[] = "DELETE FROM regpatient WHERE regpid=".$regpid.';';
			}
			$sqlb[] = "DELETE FROM transaksi WHERE kode_trans=$kode_trans;";
			$sqlb[] = "DELETE FROM transaksi_d WHERE kode_trans=$kode_trans;";
			$sqlb[] = "DELETE FROM transaksi_puyer_d WHERE kode_trans=$kode_trans;";
			$sqlb[] = "SELECT reverse_journal_by_gltid($gltid) as delete;";
			
			foreach($sqlb as $value)
			{
				if(!$ok)
				{
					break;
				}
				$ok = $base->dbQuery($value);
			}
		}

		//print_r($this->P);
		//print_r($this->Q);
		//die;
		if($this->get_var('asal_pasien')=='OTC')
		{
			//var_dump($ok);
			// jika otc insert dahulu ke regpatient
			$regpid = $base->dbGetOne("select nextval('regpatient_regpid_seq') as kode");
			$rec['regpid'] = $regpid;		
			$rec['pid'] = 0;
			$rec['is_perjanjian'] = 'f';
			$rec['current_dept_nr'] = 57;
			$rec['nama_bebas'] = $this->get_var('nama_pasien');
			$rec['doctor_id'] = $this->get_var('dr_id');
			$rec['notlp'] = $this->get_var('no_telp');
			$rec['is_discharged'] = 't';
			if($this->get_var('firm_id')!='') 
				$rec['ifirm_id'] = $this->get_var('firm_id');
			$rec['create_id'] = $rec['modify_id'] = $_SESSION['userdata']->pid;
			
			$sql = "SELECT * FROM regpatient WHERE 1=2";
			$rs = $base->dbQuery($sql);
			
			$sql = $base->db->getInsertSql($rs, $rec);
			if($ok) $ok = $base->dbQuery($sql);
		}
		
		//$jamin = ($this->get_var('penjamin')=='')?'f':'t';
		$norm = $this->get_var('norm');
		$nama_pasien = $this->get_var('nama_pasien');
		$tanggal = $this->get_var('tanggal');
		$kode_gk = ($this->get_var('kode_otoritas_d')=='')?$this->get_var('kode_gk'):$this->get_var('kode_otoritas_d');
		//$kode_gk = $this->get_var('kode_gk');
		$kode_trans = $base->dbGetOne("select nextval('transapotik_seq') as kode");		
		
		$rec['nama_pasien'] = $nama_pasien;		
		$rec['tanggal'] = date('Y-m-d', strtotime($tanggal)).' '.date('H:i:s');
		$rec['total'] = $total_setelah_potongan;
		$rec['kode_dr'] = $this->get_var('dr_id');
		$rec['dr_luar'] = $this->get_var('dr_luar');
		
		if($this->get_var('no_reg')!='' && $this->get_var('tipe_rawat')=='ipop')
		{
			$regpid = $base->dbGetOne("SELECT regpid FROM regpatient WHERE no_reg='".$this->get_var('no_reg')."'");
		}
		
		$rec['noreg'] = $regpid;
		$rec['kode_trans'] = $kode_trans;
		$rec['kode_gk'] = $kode_gk;
		$resep = $this->_getResep($base);
		$rec['no_resep'] = $resep;
		$rec['nama_user'] = $_SESSION['userdata']->login_name;
		$rec['is_paid'] = 't';
		$rec['is_paketrawat'] = 't';
		if($this->get_var('penjamin')!='' && $this->get_var('firm_id')!='' && $this->get_var('tipe_rawat')=='ipop')
		{
			$rec['is_perusahaan'] = 't';	
		}
		else
		{
			$rec['is_perusahaan'] = 'f';
		}
		
		$rec['is_validate'] = 'f';
		$rec['jml_lbr_resep'] = $this->get_var('jml_lbr_resep');
		$rec['total_potongan'] = '';		
		$rec['create_id'] = $rec['modify_id'] = $_SESSION['userdata']->pid;
		$rec['kode_ruang'] = ($this->get_var('asal_pasien')=='OTC')?0:$this->get_var('hcid');
		$rec['total_nett'] = $total_net;
		$rec['status_pasien'] = '';
		$rec['tgl_resep'] = $this->get_var('tgl_resep');
		$rec['status_pasien'] =  $this->get_var('tipe_pasien');
		$rec['asal_pasien'] =  $this->get_var('asal_pasien');
		$pid = str_replace('-','',$norm);
		$rec['norm'] = $pid;
		$rec['total_dijamin'] = $this->get_var('total_dijamin');
		$rec['biaya_lain'] = $this->get_var('biaya_lain');
		$rec['shift'] = '';
		$rec['no_kwitansi1'] = '-';
		$rec['no_kwitansi2'] = '-';
		$rec['id_otc'] = '';
		$rec['noreg_new'] = '';
		$rec['notlp'] = $this->get_var('no_telp');
		$rec['keterangan'] = '';
		$rec['is_karyawan'] = 'f';
		if($this->get_var('no_reg')!='' && $this->get_var('md')=='dailydose')
			$kode_trans_daily = $base->dbGetOne("SELECT kode_trans FROM transaksi_daily WHERE noreg=$regpid");
		$rec['kode_trans_daily'] = $kode_trans_daily;
		
	    if($this->get_var('no_reg')!='') 
			$pid_pasien = $base->dbGetOne("SELECT pid FROM regpatient WHERE no_reg='".$this->get_var('no_reg')."'");
	    	    
	    if (intval($rec['noreg']) != 0)
		{
		  $rec['is_paketrawat'] = 't';
		}
		
		$sql = "SELECT * FROM transaksi WHERE 1=2";
		$rs = $base->dbQuery($sql);
		
		$sqlo = $base->db->getInsertSql($rs, $rec);
		if($ok) $ok = $base->dbQuery($sqlo);
		
		### insert ke gl_trans	
		$rec1['gttid'] = 10;
		$norm = $this->get_var('norm');
		$pid = str_replace('-','',$norm);
		$rec1['description'] = "GS PID#".$pid." ".$this->get_var('nama_pasien');
		$rec1['create_id'] = $rec1['modify_id'] = $_SESSION['userdata']->pid;
		$rec1['trans_date'] = $rec['tanggal'] = date('Y-m-d', strtotime($tanggal)).' '.date('H:i:s');
		$rec1['gcid'] = 1;
		$rec1['kode_gk'] = $kode_gk; // 1 = id gudang
		$rec1['other_id'] = 1; // pid pasien
		$rec1['reff_id'] = ($this->get_var('dr_id')!='')?$this->get_var('dr_id'):0; // id dokter kalau pasien OTC dokter harus ada ? digimakan?		
		$rec1['regpid'] = $regpid;
		$rec1['reff_name'] = $this->get_var('nama_pasien');
		$rec1['reff_code'] = $resep;
		$sql = "SELECT * FROM gl_trans WHERE 1=2";
		$rs = $base->dbQuery($sql);
		
		$sqlp = $base->db->getInsertSql($rs, $rec1);
		if($ok) $ok = $base->dbQuery($sqlp);

		//echo $sql;
		//OBAT
		
		//rawat inap atau rawat jalan ? untuk membedakan masuk ke coa_cogs atau ke coa_cogs_inpatient
		if($this->get_var('no_reg')!='')
			$rawat_inap = $base->dbGetOne("select is_inpatient from regpatient where regpid='".$regpid."'");
		
		if(!empty($_SESSION['input_brg']) && is_array($_SESSION['input_brg'])) 
		{
			foreach($_SESSION['input_brg'] as $k => $v) 
			{
				// obat
				if(array_key_exists('kode_brg',$_SESSION['input_brg'][$k]))
				{
					$inkdbrg .= "'".$v["kode_brg"]."',";
				}
				if($v['racikan'] && is_array($v['racikan'])) 
				{					
					foreach ($v['racikan'] as $kk=>$vv) 
					{
						if($vv['kode_brg']!='') $inkdbrg .= "'".$vv["kode_brg"]."',";
					}
				}
			}
		}
				
		$inkdbrg = trim($inkdbrg, ",");	
		//sql: SUM(a.vol*b.isikecil) as volume_sisa tidak cukup karena ketika ada obat yang expire akan ke ambil juga
		//solusi nya ganti dengan sql: CASE WHEN a.reff_date <= NOW() THEN 0 ELSE SUM(a.vol*b.isikecil) END AS volume_sisa
		//founded by hasancx
		$sql_stok = "SELECT 
								 a.kode_brg,c.coa_inv,c.kode_satuan,a.coid,
								 (CASE WHEN a.vol<0 THEN a.reff_id ELSE a.gltdid END) AS stock_id , a.reff_date,
								 CASE WHEN a.reff_date <= NOW() THEN 0 ELSE SUM(a.vol*b.isikecil) END AS volume_sisa
								 FROM barang_satuan b, 
											gl_transdetail a 
												LEFT JOIN (SELECT a.coa_inv,b.kode_brg,b.kode_satuan 
																FROM mst_kel_brg a, mst_barang b
																WHERE b.kel_brg=a.kel_brg 
												) c ON (a.kode_brg=c.kode_brg)                
								 WHERE 
										a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL 
										AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL
										AND a.kode_brg=b.kode_brg AND a.kode_satuan=b.kode_satuan
										AND a.kode_brg IN (".$inkdbrg.") AND kode_gk=$kode_gk 
								 GROUP BY a.kode_brg,(CASE WHEN a.vol<0 THEN a.reff_id ELSE a.gltdid END),
										 a.reff_date,c.coa_inv,c.kode_satuan,a.coid
								 HAVING CASE WHEN a.reff_date <= NOW() THEN 0 ELSE SUM(a.vol*b.isikecil) END >0
								 ORDER BY a.reff_date";
		$rs_stok = $base->dbquery($sql_stok);
	//echo $sql_stok;
    $arr_stok = array();
    $i = 1;
    while (!$rs_stok->EOF)
   	{	
		if ($tmp_kdbrd != $rs_stok->fields["kode_brg"])
		{
			$tmp_kdbrd = $rs_stok->fields["kode_brg"];
			$tmp_stok = 0;
		}
		
	
		$tmp_stok += $rs_stok->fields["volume_sisa"];
		
		$arr_stok[$tmp_kdbrd][] = array("reff_date"=>$rs_stok->fields["reff_date"],
										"vol"=>$rs_stok->fields["volume_sisa"],
										"stock_id"=>$rs_stok->fields["stock_id"],
										"coa_inv"=>$rs_stok->fields["coa_inv"],
										"kode_satuan"=>$rs_stok->fields["kode_satuan"],
										"coid"=>$rs_stok->fields["coid"],// request kang hasan
										"stok"=>$tmp_stok   
		);
		$rs_stok->moveNext();
		$i++;
	}	

	//print_r($arr_stok);
	
			$i =1;
			$key_stok = 0;
			$rec2 = array();
			$rec3 = array();
			$rec4 = array();
			$rec5 = array();
			$kode_trans = $base->dbGetOne("select currval('transapotik_seq') as kode");
			$gltid = $base->dbGetOne("select currval('gl_trans_gltid_seq') as kode");
			
			//echo '<pre>';
			//print_r($_SESSION['input_brg']);
			//echo '</pre><hr>';
			
			
			foreach($_SESSION['input_brg'] as $k => $v) 
			{
				$kode_trans_d = $base->dbGetOne("select nextval('transapotik_d_seq') as kode");	
				$reff_id = $base->dbGetOne("select nextval('gl_transdetail_gltdid_seq') as kode");
				//check stock
				// untuk obat
				if(array_key_exists('kode_brg',$_SESSION['input_brg'][$k]))
				{														
						$stok = $base->dbGetOne("select get_item_qty('".rtrim($v['kode_brg'])."',$kode_gk,'".rtrim($v['kode_satuan'])."','".$this->get_var('tanggal')."') as qty");
						if($this->get_var('md')=='edit_resep')
						{
							$kuantiti = $base->dbGetOne("SELECT banyak FROM transaksi_d WHERE kode_trans='".$this->get_var('kode_trans')."' AND kode_brg='".$v['kode_brg']."'");
							$stok = $stok + $kuantiti;
						}
						//echo $v['qty'].">".$stok;									
						if($v['qty']>$stok)
						{
							$tpl->assign('ONE','NO STOCK AVAILABLE. Please wait ...<script>alert(\'NO STOCK AVAILABLE\')</script><script>window.location.replace(\'index.php?mod=resep_pasien&&cmd='.$cmd.'&'.MYSID.'\');</script>');
							$ok=false;
							break;
						}
						
						$qty = $base->dbGetOne("select get_isikecil('".$v['kode_brg']."','".$v['kode_satuan']."') as isikecil");
						$qty = $qty*$v['qty'];
						//echo  'qty * harga = ' . $qty . ' * ' . $v['harga'] . '<hr>';
						$rec2["kode_brg"] = $v['kode_brg'];
						$rec2["banyak"] = $v['qty'];
						$rec2["jumlah"] = ($qty*$v['harga'])+$v['tuslah'];
						$rec2["harga_satuan"] = $v['harga'];
						$rec2["embalase"] = $v['tuslah'];
						$rec2["kode_trans"] = $kode_trans;
						$rec2["kode_satuan"] = $v['kode_satuan'];
						$rec2["signa"] = $v['signa'];
						$rec2["signa_tambahan"] = $v['signaplus'];
						$rec2["kode_trans_d"] = $kode_trans_d;
						$rec2["nama_barang"] = $v['nama_brg'];
						//$rec2["kode_supp"] = $v['kode_brg'];
						//$rec2["exp_date"] = $v['kode_brg'];
						$rec2["tuslah"] = $v['tuslah'];
						$rec2["is_apotik"] = 't';
						$rec2["is_dijamin"] = $v['jamin'];
						$rec2["potongan"] = $this->get_var('total_potongan');
						$rec2["bphid"] = 16;
						$rec2["id_stock"] = $arr_stok[$vv['kode_brg']][count($arr_stok[$v['kode_brg']])-1]['stock_id'];
						$rec2["puyer"] = '';
						$rec2["harga_jaminan"] = 0;//($v['jamin']=='t')?$v['subtotal']:0;//$this->get_var('total_dijamin');
						//$rec2["biaya_pasien"] = 0;
						$rec2["biaya_pasien"] = $this->_getHargaStandar($base,$v['kode_brg']);
						$rec2["dosis"] = $v['dosis'];
						//$rec2["duration"] = $v['kode_brg'];
						$rec2["peringatan"] = $v['warning'];
						$rec2["hargaratarata"] = $v['harga'];
						//$rec2["selisih_edit"] = $v['kode_brg'];
						$rec2["kode_gk_obat"] = 1;
						$rec2["kel_brg"] = $v['kode_brg'];
						
						$sql = "SELECT * FROM transaksi_d WHERE 1=2";
						$rs = $base->dbquery($sql);
						$sqli[] = $base->db->getInsertSQL($rs,$rec2);					
				}
	
				// untuk racikan
				//$kode_trans = $base->dbGetOne("select currval('transapotik_seq') as kode");
				//$kode_trans_d = $base->dbGetOne("select currval('transapotik_d_seq') as kode");
				if($v['racikan'] && is_array($v['racikan'])) 
				{	
					$kode_trans_d_p = $base->dbGetOne("select nextval('transapotik_d_seq') as kode");	
					foreach ($v['racikan'] as $kk=>$vv) 
					{					
						$kode_trans_d_d = $base->dbGetOne("select nextval('transaksi_puyer_d_kode_trans_d_d_seq') as kode");
						
						if($vv['kode_brg']=='')
						{
							//$qty = $base->dbGetOne("select get_isikecil('".$vv['kode_brg']."','".$vv['kode_satuan']."') as isikecil");
							
							// header puyer / racikan
							//echo $kk."\r\nQty".$vv['qty']."\r\nHarga".$vv['harga'];					
							$rec3["kode_trans"] = $kode_trans;
							$rec3["kode_trans_d"] = $kode_trans_d_p;
							$rec3["kode_brg"] = 'OBT00000';
							$rec3["banyak"] = $vv['qty'];
							$rec3["jumlah"] = ($vv['qty']*$vv['harga']+$vv['tuslah']);
							$rec3["harga_satuan"] = $vv['harga'];
							$rec3["embalase"] = $vv['tuslah'];
							$rec3["kode_satuan"] = $vv['kode_satuan'];
							$rec3["exp_date"] = $value['reff_date'];
							//$rec3["kode_supp"] = '';
							//$rec3["is_apotik"]		
							$rec2["is_dijamin"] = $vv['jamin'];					
							$rec3["nama_barang"] = $vv['nama'];
							$rec3["kode_trans_d_d"] = $kode_trans_d_d;
							$rec3["tuslah"] = $vv['tuslah'];
							$rec3["hargaratarata"] = 0;
							$rec3["kode_gk_obat_puyer"] = 1;
							$rec3["selisih_edit_puyer"] = '';


							$sql = "SELECT * FROM transaksi_d WHERE 1=2";
							$rs = $base->dbquery($sql);
							$sqli[] = $base->db->getInsertSQL($rs,$rec3);
						}												

						if($vv['kode_brg']!='')
						{
							//print_r($arr_stok);
							$stok = $base->dbGetOne("select get_item_qty('".rtrim($vv['kode_brg'])."',$kode_gk,'".rtrim($vv['kode_satuan'])."','".$this->get_var('tanggal')."') as qty");
							$jumlah = ($vv['kode_brg']==$v['kode_brg'])?($vv['qty']+$v['qty']):$vv['qty'];						

							if($this->get_var('md')=='edit_resep')
							{
								$kuantiti = $base->dbGetOne("SELECT banyak FROM transaksi_d WHERE kode_trans='".$this->get_var('kode_trans')."' AND kode_brg='".$v['kode_brg']."'");
								$stok = $stok + $kuantiti;
							}
						
							if($jumlah>$stok)
							{
								$tpl->assign('ONE','NO STOCK AVAILABLE. Please wait ...<script>alert(\'NO STOCK AVAILABLE\')</script><script>window.location.replace(\'index.php?mod=resep_pasien&&cmd='.$cmd.'&'.MYSID.'\');</script>');
								$ok=false;
								break;
							}
							
							$qty = $base->dbGetOne("select get_isikecil('".$vv['kode_brg']."','".$vv['kode_satuan']."') as isikecil");
							$qty = $qty*$vv['qty'];
							// anak puyer
							//$kode_trans_d_d = $base->dbGetOne("select nextval('transaksi_puyer_d_kode_trans_d_d_seq') as kode");
							$rec3["kode_trans"] = $kode_trans;
							$rec3["kode_trans_d"] = $kode_trans_d_p;
							$rec3["kode_brg"] = $vv['kode_brg'];
							$rec3["banyak"] = $vv['qty'];
							$rec3["jumlah"] = ($qty*$vv['harga'])+$vv['tuslah'];
							$rec3["harga_satuan"] = $vv['harga'];
							$rec3["embalase"] = $vv['tuslah'];
							$rec3["kode_satuan"] = $vv['kode_satuan'];
							$rec3["exp_date"] = $value['reff_date'];
							//$rec3["kode_supp"] = '';
							//$rec3["is_apotik"]
							$rec3["biaya_pasien"] = $this->_getHargaStandar($base,$vv['kode_brg']);
							$rec2["is_dijamin"] = $vv['jamin'];
							$rec3["nama_barang"] = $vv['nama_brg'];
							$rec3["kode_trans_d_d"] = $kode_trans_d_d;
							$rec3["tuslah"] = $vv['tuslah'];
							$rec3["hargaratarata"] = 0;
							$rec3["kode_gk_obat_puyer"] = 1;
							$rec3["selisih_edit_puyer"] = '';
							
							$sql = "SELECT * FROM transaksi_puyer_d WHERE 1=2";
							$rs = $base->dbquery($sql);
							$sqli[] = $base->db->getInsertSQL($rs,$rec3);
						}				
					}
				}
				
				// #######
				// start insert into gl_trans, gl_transdetails
				// untuk obat
				if(array_key_exists('kode_brg',$_SESSION['input_brg'][$k]))
				{
					$v['jumlah_kirim'] = $v['qty'];											
					for($stat=1; $stat<=2; $stat++)
					{
						unset($jumlah_kirim);
						$jumlah_kirim = $v['jumlah_kirim'];
						$rec4['gltid'] = $gltid;
						$rec4['gttid'] = 10;						
						$rec4['gttid_type'] = $kode_trans_d;
						//$rec4['gttid_sub_type'] = $jamin; // /* is_dijamin: 't' atau 'f' */
						$rec4['other_text'] = '';// /* kode_trans_d dari transaksi_d */
						$arr_nama_brg = explode('-',$v['nama_brg']);
						$nama_brg = $arr_nama_brg[1];
						$rec4['detailnote'] = 'GS BRG#'.$v['kode_brg'].$nama_brg;
						$rec4['create_id'] = $rec4['modify_id'] = $_SESSION['userdata']->pid;
						$rec4['trans_date'] = $this->get_var('tanggal');
						$rec4['gcid'] = 1; # selalu 1
						$rec4['kode_brg'] = $v['kode_brg'];
						$rec4['kode_gk'] = $kode_gk;
						$rec4['regpid'] = $regpid;
						$rec4['reff_code'] = $resep;
						
						
						foreach($arr_stok[$v['kode_brg']] as $key => $value)
						{							
	  						$rec4['credit'] = 0;
								$rec4['debet'] = 0;
	  						$rec4['debet_curr'] = 0;								
		    				$rec4['credit_curr'] = 0;
								
		    				$isikecil = $base->dbGetOne("select get_isikecil('".$v['kode_brg']."','".$v['kode_satuan']."') as isikecil");
		    				
							if($jumlah_kirim <= 0)
							{
								break;
							}
							$temp = $jumlah_kirim;
							$jumlah_kirim = $jumlah_kirim - ($value['vol']*$isikecil);
							
							if ($jumlah_kirim<=0)
							{
									$kirim = ($temp*$isikecil);
							}           
							else
							{
									$kirim = ($value['vol']*$isikecil);
							}                                                         
							
							if($stat==1) // coa inventory
							{	
								$avg = $base->dbGetOne("select get_avg_value('".$v['kode_brg']."','".$v['kode_satuan']."') as harga");								
								
								$rec4['vol'] = -($kirim);				
								$rec4['coaid'] = $value['coa_inv'];
								$rec4['credit'] = ($kirim*$isikecil*$avg);
								//echo $kirim."*".$isikecil."*".$avg;
								$rec4['credit_curr'] = '';//$v['harga'];
								$rec4['reff_id'] = $value['stock_id'];
								$rec4['kode_satuan'] = trim($value['kode_satuan']);
								$rec4['other_code'] = $v['signa']; // cygna
								$rec4['other_reff_code'] = $this->get_var('nama_pasien'); // nama pasien
								$rec4['other_value'] = $this->get_var('embalase'); // tuslah
								$rec4['other_subtotal'] = $v['subtotal']; // harga jual sesuai qty
								$rec4['reff_date'] = $value['reff_date']; // expired date
								$rec4['other_id'] = $pid_pasien; //pid pasien
								$rec4['coid']=$value['coid'];								
							}
							
							if($stat==2) // insert u/ coa cogs
							{							
								$avg2 = $base->dbGetOne("select get_avg_value_new('".$v['kode_brg']."','".$v['kode_satuan']."') as harga");
								$fields_change = ($rawat_inap=='t')?'coa_cogs_inpatient':'coa_cogs';
								$rec4['vol'] = ($kirim);
								
								$scogs = "SELECT b.".$fields_change." FROM mst_barang a, mst_kel_brg b WHERE b.kel_brg=a.kel_brg AND a.kode_brg='".$v['kode_brg']."'";
								$coaid = $base->dbGetOne($scogs);			
								$rec4['coaid'] = $coaid;
								$rec4['debet'] = ($kirim*$isikecil*$avg2);
								//echo $kirim."*".$isikecil."*".$avg2;
								$rec4['debet_curr'] = 0;
								$rec4['reff_date'] = null;
								$rec4['other_id'] = null;
								$rec4['reff_id'] = $reff_id;
								$rec4['coid']=$value['coid'];
							}
							
				            $sql = "SELECT * FROM gl_transdetail WHERE 1=2";
				            $rs = $base->dbquery($sql);
				            $sqli[] = $base->db->getInsertSQL($rs,$rec4);							
						}
					}				
				}
				// untuk racikan
				if($v['racikan'] && is_array($v['racikan'])) 
				{					
					foreach ($v['racikan'] as $kk=>$vv) 
					{
  						$rec6['credit'] = 0;
						$rec6['debet'] = 0;
						$rec6['debet_curr'] = 0;								
						$rec6['credit_curr'] = 0;					
						
						if($vv['kode_brg']=='')
						{							
							$coa_racikan = $base->dbGetOne("SELECT a.coa_inv,b.kode_brg,b.kode_satuan 
														FROM mst_kel_brg a, mst_barang b
													WHERE b.kel_brg=a.kel_brg AND b.kode_brg='OBT00000'");
							
							// header puyer / racikan
							$rec6['gltid'] = $gltid;
							$rec6['gttid'] = 10;
							$rec6['coaid'] = $coa_racikan;
							$rec6['vol'] = 0;
							$rec6['kode_satuan'] = $vv['kode_satuan'];
							$rec6['credit'] = 0;
							$rec6['credit_curr'] = 0;
							$rec6['detailnote'] = $vv['nama'];
							$rec6['create_id'] = $rec6['modify_id'] = $_SESSION['userdata']->pid;
							$rec6['trans_date'] = $this->get_var('tanggal');
							$rec6['gcid'] = 1; # selalu 1
							$rec6['gttid_type'] = $kode_trans_d_p; # kode_trans_d di transaksi_d
							$rec6['kode_brg'] = 'OBT00000'; # OBT00000 khusus puyer
							$rec6['kode_gk'] = $kode_gk; # kode_gk combo departemen
							$rec6['reff_id'] = NULL;
							$rec6['regpid'] = $regpid;
							$rec6['reff_code'] = $resep;
							$rec6['other_reff_code'] = $this->get_var('nama_pasien'); // nama pasien
							$rec6['other_value'] = $vv['qty']; # untuk puyer, vol nya
							$arr_date = explode('-',$this->get_var('tanggal'));
							$t = date('Y-m-d',strtotime($arr_date[2].'-'.$arr_date[1].'-'.$arr_date[0]));							
							$date = strtotime(date("Y-m-d", strtotime($tanggal )) . " +2 week");
							$rec6['reff_date'] = date('Y-m-d',$date); # expired date puyer: 2 minggu stlh trans_date
							$rec6['other_id'] = $pid_pasien; //pid pasien
							
							$sql = "SELECT * FROM gl_transdetail WHERE 1=2";
							$rs = $base->dbquery($sql);
							$sqli[] = $base->db->getInsertSQL($rs,$rec6);
						}
						
						$vv['jumlah_kirim'] = $vv['qty'];
						for($stat=1; $stat<=2; $stat++)
						{
							unset($jumlah_kirim);
							$jumlah_kirim = $vv['jumlah_kirim'];
							
							$rec5['gltid'] = $gltid;
							$rec5['gttid'] = 10;
							$rec5['kode_satuan'] = $vv['kode_satuan'];
							$arr_nama_brg = explode('-',$vv['nama_brg']);
							$nama_brg = $arr_nama_brg[1];
							$rec5['detailnote'] = 'GS BRG#'.$vv['kode_brg'].$nama_brg;
							$rec5['create_id'] = $rec5['modify_id'] = $_SESSION['userdata']->pid;
							$rec5['trans_date'] = $this->get_var('tanggal');
							$rec5['gcid'] = 1; # selalu 1
							$rec5['gttid_type'] = $kode_trans_d_p; # kode_trans_d di transaksi_d
							$rec5['kode_brg'] = $vv['kode_brg'];
							$rec5['kode_gk'] = $kode_gk; # kode_gk combo departemen
							$rec5['regpid'] = $regpid;
							$rec5['reff_code'] = $resep;
							//$rec5['other_value'] = null;
							
							if($vv['kode_brg']!='')
							{
								foreach($arr_stok[$vv['kode_brg']] as $key => $value)
								{
				  						$rec5['credit'] = 0;
										$rec5['debet'] = 0;
	  									$rec5['debet_curr'] = 0;								
		    							$rec5['credit_curr'] = 0;									
									
				    				$isikecil = $base->dbGetOne("select get_isikecil('".$vv['kode_brg']."','".$vv['kode_satuan']."') as isikecil");
				    				
									if($jumlah_kirim <= 0)
									{
										break;
									}
									$temp = $jumlah_kirim;
									$jumlah_kirim = $jumlah_kirim - ($value['vol']*$isikecil);
									
									if ($jumlah_kirim<=0)
									{
											$kirim = ($temp*$isikecil);
									}           
									else
									{
											$kirim = ($value['vol']*$isikecil);
									}                                                         
		    																
									if($stat==1) // coa inventory
									{								
										$avg = $base->dbGetOne("select get_avg_value_new('".$vv['kode_brg']."','".$vv['kode_satuan']."') as harga");
										$isikecil = $base->dbGetOne("select get_isikecil('".$vv['kode_brg']."','".$vv['kode_satuan']."') as isikecil");
										
										$rec5['vol'] = -($kirim);				
										$rec5['coaid'] = $value['coa_inv'];
										$rec5['credit'] = ($kirim*$isikecil*$avg);
										$rec5['credit_curr'] = '';//$vv['harga'];
										$rec5['reff_id'] = $value['stock_id'];
										$rec5['other_code'] = $vv['signa']; // cygna
										$rec5['other_reff_code'] = $this->get_var('nama_pasien'); // nama pasien
										//$rec5['other_value'] = $this->get_var('embalase'); // tuslah
										$rec5['other_subtotal'] = $vv['subtotal']; // harga jual sesuai qty
										$rec5['reff_date'] = $value['reff_date']; // expired date
										$rec5['other_id'] = $pid_pasien; //pid pasien	
										$rec5['subid']= $kode_trans_d_d; # kode_trans_d_d dari transaksi_puyer_d (khusus untuk detail puyer)
										$rec5['coid']=$value['coid'];
									}
									
									if($stat==2) // insert u/ coa cogs
									{
										$avg2 = $base->dbGetOne("select get_avg_value_new('".$vv['kode_brg']."','".$vv['kode_satuan']."') as harga");
										$fields_change = ($rawat_inap=='t')?'coa_cogs_inpatient':'coa_cogs';
										$rec5['vol'] = ($kirim);
										$scogs = "SELECT b.".$fields_change." FROM mst_barang a, mst_kel_brg b WHERE b.kel_brg=a.kel_brg AND a.kode_brg='".$vv['kode_brg']."'";
										$coaid = $base->dbGetOne($scogs);
										$rec5['coaid'] = $coaid;
										$rec5['debet'] = ($kirim*$isikecil*$avg2);;
										$rec5['debet_curr'] = 0;								
										$rec5['reff_id'] = $reff_id; #ref ke row source gltdid di gl_transdetail sebelumnya 
										$rec5['subid'] = null;
										$rec5['other_reff_code'] = null;
										$rec5['other_id'] = null;
										$rec5['reff_date'] = null;
										$rec5['coid']=$value['coid'];
									}
									//print_r($rec5);
									$sql = "SELECT * FROM gl_transdetail WHERE 1=2";
									$rs = $base->dbquery($sql);
									$sqli[] = $base->db->getInsertSQL($rs,$rec5);
								}
							}
						}				
					}
				}				
			}
		
		// update jadi true
		if($ok) 
		{
			$sql = "SELECT * FROM gl_trans WHERE gltid=$gltid";
			$rs = $base->dbQuery($sql);
			$posted = array();
			$posted['is_posted'] = 't';
			
			$sqli[] = $base->db->getUpdatesql($rs, $posted);
			
			// update juga resep pasien
			if($this->get_var('odid')!='')
			{
				$sql = "SELECT status_resep,is_check_resep FROM ops_diagnosa WHERE odid=".$this->get_var('odid');
				$rs = $base->dbQuery($sql);
				$ops = array();
				$ops['status_resep'] = 't';
				$ops['is_check_resep'] = 'TRUE';
			
				$sqli[] = $base->db->getUpdatesql($rs, $ops);
			}
		}		
		
		
		if($base->db->debug==true)
		{
			echo '<pre>';			
			print_r($sqli);			
			echo '</pre>';
			$base->db->RollbackTrans();
			die('TESTER');
		}


		if($ok) $ret = $base->array_trans_execute($sqli);
		
		if ($ret=='')
		{
			$base->db->commitTrans();
			$tpl->assign('ONE','OK. Please wait ...<script>window.location.replace(\'?mod=resep_pasien&cmd=transaksi_apotek&info=clear&'.MYSID.'\')</script>');
			//echo "<script>window.location.replace('?mod=resep_pasien&cmd=transaksi_apotek&info=clear&".MYSID."')</script>";
		}
		else 
		{
			$base->db->RollbackTrans();
			$tpl->assign('ONE',$ret);
		}
		$base->kcfg['soft_error'] = false;
		$this->tpl = $tpl;

/*		die('<script language="javascript">
						window.location.replace(\'?mod=resep_pasien&cmd=transaksi_apotek&'.MYSID.'\');
				</script>');
*/	}/*}}}*/
	
	function sub_actTransaction_v3($base)/*{{{*/
	{		
		$tpl = $base->_get_tpl('one_var.html');	
		
		//$total_net = preg_replace('/[^-0-9]/i', '', $this->get_var('total_nett')); 
		$total_net = number_format($this->get_var('total_nett'),2,'','');
		$total_setelah_potongan = preg_replace('/[^-0-9]/i', '', $this->get_var('total_setelah_potongan')); 
		//$mode = ($this->get_var('mode')!='')?$this->get_var('mode'):$this->get_var('md');
		$mode = $this->get_var('md');
		
		//$base->db->debug = true;
		/*echo '<pre>';		
		print_r($_SESSION['input_brg']);
		print_r($this->P);
		echo '</pre>';
		*/
		$ok = true;
		$rec = array();
		$base->kcfg['soft_error'] = true;
		
		$base->db->begintrans();
		
		$base->dbquery($this->lock_sql);
		
		$sqli = array();
		if($this->get_var('md')=='edit_resep')
		{
			$kode_trans = $this->get_var('kode_trans');
			$gltid = $this->get_var('gltid');

			// check dulu apa sudah di confirmed bill ?
			$r = $base->dbGetOne("SELECT kode_trans_d FROM transaksi_d WHERE kode_trans=$kode_trans");
			
			$bill_id = ($r!='')?$r:0;
			
			$is_confirmed = $base->dbGetOne("SELECT bpid FROM bill_patient_row WHERE bill_id=$bill_id");		
			if($is_confirmed!='')
			{
				$msg = $base->getLang('You Cannot Delete Confirmed Bill');
				
				$url = $_SERVER['HTTP_REFERER'];				 
				/*$tpl->assign('ONE','<script>alert(\'You Cannot Delete Confirmed Bill\');window.location.replace(\'?mod=resep_pasien&cmd=transaksi_apotek&info=clear&'.MYSID.'\');</script>');*/
				
				echo '<script>alert(\'You Cannot Delete Confirmed Bill\');window.location.replace(\''.$url.'\');</script>';
				die;
			}
			
			
			//delete first
			$sqlb = array();
			if($this->get_var('asal_pasien')=='OTC')
			{
				$regpid = $base->dbGetOne("SELECT regpid FROM regpatient WHERE no_reg='".$this->get_var('no_reg')."'");
				$sqlb[] = "DELETE FROM regpatient WHERE regpid=".$regpid.';';
			}
			$sqlb[] = "DELETE FROM transaksi WHERE kode_trans=$kode_trans;";
			$sqlb[] = "DELETE FROM transaksi_d WHERE kode_trans=$kode_trans;";
			$sqlb[] = "DELETE FROM transaksi_puyer_d WHERE kode_trans=$kode_trans;";
			$sqlb[] = "SELECT reverse_journal_by_gltid($gltid) as delete;";
			
			foreach($sqlb as $value)
			{
				if(!$ok)
				{
					break;
				}
				$ok = $base->dbQuery($value);
			}
		}

		//print_r($this->P);
		//print_r($this->Q);
		//die;
		if($this->get_var('asal_pasien')=='OTC')
		{
			// jika otc insert dahulu ke regpatient
			$regpid = $base->dbGetOne("select nextval('regpatient_regpid_seq') as kode");
			$rec['regpid'] = $regpid;		
			$rec['pid'] = 0;
			$rec['is_perjanjian'] = 'f';
			$rec['current_dept_nr'] = 57;
			$rec['nama_bebas'] = $this->get_var('nama_pasien');
			$rec['doctor_id'] = $this->get_var('dr_id');
			$rec['notlp'] = $this->get_var('no_telp');
			$rec['is_discharged'] = 't';
			if($this->get_var('firm_id')!='') 
				$rec['ifirm_id'] = $this->get_var('firm_id');
			$rec['create_id'] = $rec['modify_id'] = $_SESSION['userdata']->pid;
			
			$sql = "SELECT * FROM regpatient WHERE 1=2";
			$rs = $base->dbQuery($sql);
			
			$sql = $base->db->getInsertSql($rs, $rec);
			if($ok) $ok = $base->dbQuery($sql);
		}
		
		//$jamin = ($this->get_var('penjamin')=='')?'f':'t';
		$norm = $this->get_var('norm');
		$nama_pasien = $this->get_var('nama_pasien');
		$tanggal = $this->get_var('tanggal');
		$kode_gk = ($this->get_var('kode_otoritas_d')=='')?$this->get_var('kode_gk'):$this->get_var('kode_otoritas_d');
		//$kode_gk = $this->get_var('kode_gk');
		$kode_trans = $base->dbGetOne("select nextval('transapotik_seq') as kode");		
		
		$rec['nama_pasien'] = $nama_pasien;		
		$rec['tanggal'] = $tanggal;
		$rec['total'] = $total_setelah_potongan;
		$rec['kode_dr'] = $this->get_var('dr_id');
		$rec['dr_luar'] = $this->get_var('dr_luar');
		
		if($this->get_var('no_reg')!='' && $this->get_var('tipe_rawat')=='ipop')
		{
			$regpid = $base->dbGetOne("SELECT regpid FROM regpatient WHERE no_reg='".$this->get_var('no_reg')."'");
		}
		
		$rec['noreg'] = $regpid;
		$rec['kode_trans'] = $kode_trans;
		$rec['kode_gk'] = $kode_gk;
		$resep = $this->_getResep($base);
		$rec['no_resep'] = $resep;
		$rec['nama_user'] = $_SESSION['userdata']->login_name;
		$rec['is_paid'] = 't';
		$rec['is_paketrawat'] = 't';
		if($this->get_var('penjamin')!='' && $this->get_var('firm_id')!='' && $this->get_var('tipe_rawat')=='ipop')
		{
			$rec['is_perusahaan'] = 't';	
		}
		else
		{
			$rec['is_perusahaan'] = 'f';
		}
		
		$rec['is_validate'] = 'f';
		$rec['jml_lbr_resep'] = $this->get_var('jml_lbr_resep');
		$rec['total_potongan'] = '';		
		$rec['create_id'] = $rec['modify_id'] = $_SESSION['userdata']->pid;
		$rec['kode_ruang'] = ($this->get_var('asal_pasien')=='OTC')?0:$this->get_var('hcid');
		$rec['total_nett'] = $total_net;
		$rec['status_pasien'] = '';
		$rec['tgl_resep'] = $this->get_var('tgl_resep');
		$rec['status_pasien'] =  $this->get_var('tipe_pasien');
		$rec['asal_pasien'] =  $this->get_var('asal_pasien');
		$pid = str_replace('-','',$norm);
		$rec['norm'] = $pid;
		$rec['total_dijamin'] = $this->get_var('total_dijamin');
		$rec['biaya_lain'] = $this->get_var('biaya_lain');
		$rec['shift'] = '';
		$rec['no_kwitansi1'] = '-';
		$rec['no_kwitansi2'] = '-';
		$rec['id_otc'] = '';
		$rec['noreg_new'] = '';
		$rec['notlp'] = $this->get_var('no_telp');
		$rec['keterangan'] = '';
		$rec['is_karyawan'] = 'f';
		if($this->get_var('no_reg')!='' && $this->get_var('md')=='dailydose')
			$kode_trans_daily = $base->dbGetOne("SELECT kode_trans FROM transaksi_daily WHERE noreg=$regpid");
		$rec['kode_trans_daily'] = $kode_trans_daily;
		
	    if($this->get_var('no_reg')!='') 
			$pid_pasien = $base->dbGetOne("SELECT pid FROM regpatient WHERE no_reg='".$this->get_var('no_reg')."'");
	    	    
	    if (intval($rec['noreg']) != 0)
		{
		  $rec['is_paketrawat'] = 't';
		}
		
		$sql = "SELECT * FROM transaksi WHERE 1=2";
		$rs = $base->dbQuery($sql);
		
		$sqlo = $base->db->getInsertSql($rs, $rec);
		if($ok) $ok = $base->dbQuery($sqlo);
		
		### insert ke gl_trans	
		$rec1['gttid'] = 10;
		$norm = $this->get_var('norm');
		$pid = str_replace('-','',$norm);
		$rec1['description'] = "GS PID#".$pid." ".$this->get_var('nama_pasien');
		$rec1['create_id'] = $rec1['modify_id'] = $_SESSION['userdata']->pid;
		$rec1['trans_date'] = $this->get_var('tanggal');
		$rec1['gcid'] = 1;
		$rec1['kode_gk'] = $kode_gk; // 1 = id gudang
		$rec1['other_id'] = 1; // pid pasien
		$rec1['reff_id'] = ($this->get_var('dr_id')!='')?$this->get_var('dr_id'):0; // id dokter kalau pasien OTC dokter harus ada ? digimakan?		
		$rec1['regpid'] = $regpid;
		$rec1['reff_name'] = $this->get_var('nama_pasien');
		$rec1['reff_code'] = $resep;
		$sql = "SELECT * FROM gl_trans WHERE 1=2";
		$rs = $base->dbQuery($sql);
		
		$sqlp = $base->db->getInsertSql($rs, $rec1);
		if($ok) $ok = $base->dbQuery($sqlp);

		//echo $sql;
		//OBAT
		
		//rawat inap atau rawat jalan ? untuk membedakan masuk ke coa_cogs atau ke coa_cogs_inpatient
		if($this->get_var('no_reg')!='')
			$rawat_inap = $base->dbGetOne("select is_inpatient from regpatient where regpid='".$regpid."'");
		
		if(!empty($_SESSION['input_brg']) && is_array($_SESSION['input_brg'])) 
		{
			foreach($_SESSION['input_brg'] as $k => $v) 
			{
				// obat
				if(array_key_exists('kode_brg',$_SESSION['input_brg'][$k]))
				{
					$inkdbrg .= "'".$v["kode_brg"]."',";
				}
				if($v['racikan'] && is_array($v['racikan'])) 
				{					
					foreach ($v['racikan'] as $kk=>$vv) 
					{
						if($vv['kode_brg']!='') $inkdbrg .= "'".$vv["kode_brg"]."',";
					}
				}
			}
		}
				
		$inkdbrg = trim($inkdbrg, ",");	
		//sql: SUM(a.vol*b.isikecil) as volume_sisa tidak cukup karena ketika ada obat yang expire akan ke ambil juga
		//solusi nya ganti dengan sql: CASE WHEN a.reff_date <= NOW() THEN 0 ELSE SUM(a.vol*b.isikecil) END AS volume_sisa
		//founded by hasancx
		$sql_stok = "SELECT 
								 a.kode_brg,c.coa_inv,c.kode_satuan,a.coid,
								 (CASE WHEN a.vol<0 THEN a.reff_id ELSE a.gltdid END) AS stock_id , a.reff_date,
								 CASE WHEN a.reff_date <= NOW() THEN 0 ELSE SUM(a.vol*b.isikecil) END AS volume_sisa
								 FROM barang_satuan b, 
											gl_transdetail a 
												LEFT JOIN (SELECT a.coa_inv,b.kode_brg,b.kode_satuan 
																FROM mst_kel_brg a, mst_barang b
																WHERE b.kel_brg=a.kel_brg 
												) c ON (a.kode_brg=c.kode_brg)                
								 WHERE 
										a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL 
										AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL
										AND a.kode_brg=b.kode_brg AND a.kode_satuan=b.kode_satuan
										AND a.kode_brg IN (".$inkdbrg.") AND kode_gk=$kode_gk 
								 GROUP BY a.kode_brg,(CASE WHEN a.vol<0 THEN a.reff_id ELSE a.gltdid END),
										 a.reff_date,c.coa_inv,c.kode_satuan,a.coid
								 HAVING CASE WHEN a.reff_date <= NOW() THEN 0 ELSE SUM(a.vol*b.isikecil) END >0
								 ORDER BY a.reff_date";
		$rs_stok = $base->dbquery($sql_stok);
	//echo $sql_stok;
    $arr_stok = array();
    $i = 1;
    while (!$rs_stok->EOF)
   	{	
		if ($tmp_kdbrd != $rs_stok->fields["kode_brg"])
		{
			$tmp_kdbrd = $rs_stok->fields["kode_brg"];
			$tmp_stok = 0;
		}
		
	
		$tmp_stok += $rs_stok->fields["volume_sisa"];
		
		$arr_stok[$tmp_kdbrd][] = array("reff_date"=>$rs_stok->fields["reff_date"],
										"vol"=>$rs_stok->fields["volume_sisa"],
										"stock_id"=>$rs_stok->fields["stock_id"],
										"coa_inv"=>$rs_stok->fields["coa_inv"],
										"kode_satuan"=>$rs_stok->fields["kode_satuan"],
										"coid"=>$rs_stok->fields["coid"],// request kang hasan
										"stok"=>$tmp_stok   
		);
		$rs_stok->MoveNext();
		$i++;
	}	

	//print_r($arr_stok);
	
			$i =1;
			$key_stok = 0;
			$rec2 = array();
			$rec3 = array();
			$rec4 = array();
			$rec5 = array();
			$kode_trans = $base->dbGetOne("select currval('transapotik_seq') as kode");
			$gltid = $base->dbGetOne("select currval('gl_trans_gltid_seq') as kode");
			
			//echo '<pre>';
			//print_r($_SESSION['input_brg']);
			//echo '</pre><hr>';
			
			
			foreach($_SESSION['input_brg'] as $k => $v) 
			{
				$kode_trans_d = $base->dbGetOne("select nextval('transapotik_d_seq') as kode");	
				$reff_id = $base->dbGetOne("select nextval('gl_transdetail_gltdid_seq') as kode");
				//check stock
				// untuk obat
				if(array_key_exists('kode_brg',$_SESSION['input_brg'][$k]))
				{														
						$stok = $base->dbGetOne("select get_item_qty('".rtrim($v['kode_brg'])."',$kode_gk,'".rtrim($v['kode_satuan'])."','".$this->get_var('tanggal')."') as qty");
						if($this->get_var('md')=='edit_resep')
						{
							$kuantiti = $base->dbGetOne("SELECT banyak FROM transaksi_d WHERE kode_trans='".$this->get_var('kode_trans')."' AND kode_brg='".$v['kode_brg']."'");
							$stok = $stok + $kuantiti;
						}
						//echo $v['qty'].">".$stok;									
						if($v['qty']>$stok)
						{
							$tpl->assign('ONE','NO STOCK AVAILABLE. Please wait ...<script>alert(\'NO STOCK AVAILABLE\')</script><script>window.location.replace(\'index.php?mod=resep_pasien&&cmd='.$cmd.'&'.MYSID.'\');</script>');
							$ok=false;
							break;
						}
						
						$qty = $base->dbGetOne("select get_isikecil('".$v['kode_brg']."','".$v['kode_satuan']."') as isikecil");
						$qty = $qty*$v['qty'];
						//echo  'qty * harga = ' . $qty . ' * ' . $v['harga'] . '<hr>';
						$rec2["kode_brg"] = $v['kode_brg'];
						$rec2["banyak"] = $v['qty'];
						$rec2["jumlah"] = ($qty*$v['harga'])+$v['tuslah'];
						$rec2["harga_satuan"] = $v['harga'];
						$rec2["embalase"] = $v['tuslah'];
						$rec2["kode_trans"] = $kode_trans;
						$rec2["kode_satuan"] = $v['kode_satuan'];
						$rec2["signa"] = $v['signa'];
						$rec2["signa_tambahan"] = $v['signaplus'];
						$rec2["kode_trans_d"] = $kode_trans_d;
						$rec2["nama_barang"] = $v['nama_brg'];
						//$rec2["kode_supp"] = $v['kode_brg'];
						//$rec2["exp_date"] = $v['kode_brg'];
						$rec2["tuslah"] = $v['tuslah'];
						$rec2["is_apotik"] = 't';
						$rec2["is_dijamin"] = $v['jamin'];
						$rec2["potongan"] = $this->get_var('total_potongan');
						$rec2["bphid"] = 16;
						$rec2["id_stock"] = $arr_stok[$vv['kode_brg']][count($arr_stok[$v['kode_brg']])-1]['stock_id'];
						$rec2["puyer"] = '';
						$rec2["harga_jaminan"] = 0;//($v['jamin']=='t')?$v['subtotal']:0;//$this->get_var('total_dijamin');
						//$rec2["biaya_pasien"] = 0;
						$rec2["biaya_pasien"] = $this->_getHargaStandar($base,$v['kode_brg']);
						$rec2["dosis"] = $v['dosis'];
						//$rec2["duration"] = $v['kode_brg'];
						$rec2["peringatan"] = $v['warning'];
						$rec2["hargaratarata"] = $v['harga'];
						//$rec2["selisih_edit"] = $v['kode_brg'];
						$rec2["kode_gk_obat"] = $kode_gk;
						$rec2["kel_brg"] = $v['kode_brg'];
						
						$sql = "SELECT * FROM transaksi_d WHERE 1=2";
						$rs = $base->dbquery($sql);
						$sqli[] = $base->db->getInsertSQL($rs,$rec2);					
				}
	
				// untuk racikan
				//$kode_trans = $base->dbGetOne("select currval('transapotik_seq') as kode");
				//$kode_trans_d = $base->dbGetOne("select currval('transapotik_d_seq') as kode");
				if($v['racikan'] && is_array($v['racikan'])) 
				{	
					$kode_trans_d_p = $base->dbGetOne("select nextval('transapotik_d_seq') as kode");	
					foreach ($v['racikan'] as $kk=>$vv) 
					{					
						$kode_trans_d_d = $base->dbGetOne("select nextval('transaksi_puyer_d_kode_trans_d_d_seq') as kode");
						
						if($vv['kode_brg']=='')
						{
							//$qty = $base->dbGetOne("select get_isikecil('".$vv['kode_brg']."','".$vv['kode_satuan']."') as isikecil");
							
							// header puyer / racikan
							//echo $kk."\r\nQty".$vv['qty']."\r\nHarga".$vv['harga'];					
							$rec3["kode_trans"] = $kode_trans;
							$rec3["kode_trans_d"] = $kode_trans_d_p;
							$rec3["kode_brg"] = 'OBT00000';
							$rec3["banyak"] = $vv['qty'];
							$rec3["jumlah"] = ($vv['qty']*$vv['harga']);
							$rec3["harga_satuan"] = $vv['harga'];
							$rec3["embalase"] = $vv['tuslah'];
							$rec3["kode_satuan"] = $vv['kode_satuan'];
							$rec3["exp_date"] = $value['reff_date'];
							//$rec3["kode_supp"] = '';
							//$rec3["is_apotik"]		
							$rec2["is_dijamin"] = $vv['jamin'];					
							$rec3["nama_barang"] = $vv['nama'];
							$rec3["kode_trans_d_d"] = $kode_trans_d_d;
							$rec3["tuslah"] = $vv['tuslah'];
							$rec3["hargaratarata"] = 0;
							$rec3["kode_gk_obat"] = 1;//$kode_gk;
							$rec3["selisih_edit_puyer"] = '';


							$sql = "SELECT * FROM transaksi_d WHERE 1=2";
							$rs = $base->dbquery($sql);
							$sqli[] = $base->db->getInsertSQL($rs,$rec3);
						}												

						if($vv['kode_brg']!='')
						{
							//print_r($arr_stok);
							$stok = $base->dbGetOne("select get_item_qty('".rtrim($vv['kode_brg'])."',$kode_gk,'".rtrim($vv['kode_satuan'])."','".$this->get_var('tanggal')."') as qty");
							$jumlah = ($vv['kode_brg']==$v['kode_brg'])?($vv['qty']+$v['qty']):$vv['qty'];						

							if($this->get_var('md')=='edit_resep')
							{
								$kuantiti = $base->dbGetOne("SELECT banyak FROM transaksi_d WHERE kode_trans='".$this->get_var('kode_trans')."' AND kode_brg='".$v['kode_brg']."'");
								$stok = $stok + $kuantiti;
							}
						
							if($jumlah>$stok)
							{
								$tpl->assign('ONE','NO STOCK AVAILABLE. Please wait ...<script>alert(\'NO STOCK AVAILABLE\')</script><script>window.location.replace(\'index.php?mod=resep_pasien&&cmd='.$cmd.'&'.MYSID.'\');</script>');
								$ok=false;
								break;
							}
							
							$qty = $base->dbGetOne("select get_isikecil('".$vv['kode_brg']."','".$vv['kode_satuan']."') as isikecil");
							$qty = $qty*$vv['qty'];
							// anak puyer
							//$kode_trans_d_d = $base->dbGetOne("select nextval('transaksi_puyer_d_kode_trans_d_d_seq') as kode");
							$rec3["kode_trans"] = $kode_trans;
							$rec3["kode_trans_d"] = $kode_trans_d_p;
							$rec3["kode_brg"] = $vv['kode_brg'];
							$rec3["banyak"] = $vv['qty'];
							$rec3["jumlah"] = ($qty*$vv['harga'])+$vv['tuslah'];
							$rec3["harga_satuan"] = $vv['harga'];
							$rec3["embalase"] = $vv['tuslah'];
							$rec3["kode_satuan"] = $vv['kode_satuan'];
							$rec3["exp_date"] = $value['reff_date'];
							//$rec3["kode_supp"] = '';
							//$rec3["is_apotik"]
							$rec3["biaya_pasien"] = $this->_getHargaStandar($base,$vv['kode_brg']);
							$rec2["is_dijamin"] = $vv['jamin'];
							$rec3["nama_barang"] = $vv['nama_brg'];
							$rec3["kode_trans_d_d"] = $kode_trans_d_d;
							$rec3["tuslah"] = $vv['tuslah'];
							$rec3["hargaratarata"] = 0;
							$rec3["kode_gk_obat_puyer"] =1;// $kode_gk;
							$rec3["selisih_edit_puyer"] = '';
							
							$sql = "SELECT * FROM transaksi_puyer_d WHERE 1=2";
							$rs = $base->dbquery($sql);
							$sqli[] = $base->db->getInsertSQL($rs,$rec3);
						}				
					}
				}
				
				// #######
				// start insert into gl_trans, gl_transdetails
				// untuk obat
				if(array_key_exists('kode_brg',$_SESSION['input_brg'][$k]))
				{
					$v['jumlah_kirim'] = $v['qty'];											
					for($stat=1; $stat<=2; $stat++)
					{
						unset($jumlah_kirim);
						$jumlah_kirim = $v['jumlah_kirim'];
						$rec4['gltid'] = $gltid;
						$rec4['gttid'] = 10;						
						$rec4['gttid_type'] = $kode_trans_d;
						//$rec4['gttid_sub_type'] = $jamin; // /* is_dijamin: 't' atau 'f' */
						$rec4['other_text'] = '';// /* kode_trans_d dari transaksi_d */
						$arr_nama_brg = explode('-',$v['nama_brg']);
						$nama_brg = $arr_nama_brg[1];
						$rec4['detailnote'] = 'GS BRG#'.$v['kode_brg'].$nama_brg;
						$rec4['create_id'] = $rec4['modify_id'] = $_SESSION['userdata']->pid;
						$rec4['trans_date'] = $this->get_var('tanggal');
						$rec4['gcid'] = 1; # selalu 1
						$rec4['kode_brg'] = $v['kode_brg'];
						$rec4['kode_gk'] = $kode_gk;
						$rec4['regpid'] = $regpid;
						$rec4['reff_code'] = $resep;
						
						
						foreach($arr_stok[$v['kode_brg']] as $key => $value)
						{							
	  						$rec4['credit'] = 0;
							$rec4['debet'] = 0;
	  						$rec4['debet_curr'] = 0;								
		    				$rec4['credit_curr'] = 0;
								
		    				$isikecil = $base->dbGetOne("select get_isikecil('".$v['kode_brg']."','".$v['kode_satuan']."') as isikecil");
		    				
							if($jumlah_kirim <= 0)
							{
								break;
							}
							$temp = $jumlah_kirim;
							$jumlah_kirim = $jumlah_kirim - ($value['vol']*$isikecil);
							
							if ($jumlah_kirim<=0)
							{
									$kirim = ($temp*$isikecil);
							}           
							else
							{
									$kirim = ($value['vol']*$isikecil);
							}                                                         
							
							if($stat==1) // coa inventory
							{	
								$avg = $base->dbGetOne("select get_avg_value_new('".$v['kode_brg']."','".$v['kode_satuan']."') as harga");								
								
								$rec4['vol'] = -($kirim);				
								$rec4['coaid'] = $value['coa_inv'];
								$rec4['credit'] = ($kirim*$isikecil*$avg);
								//echo $kirim."*".$isikecil."*".$avg;
								$rec4['credit_curr'] = '';//$v['harga'];
								$rec4['reff_id'] = $value['stock_id'];
								$rec4['kode_satuan'] = trim($value['kode_satuan']);
								$rec4['other_code'] = $v['signa']; // cygna
								$rec4['other_reff_code'] = $this->get_var('nama_pasien'); // nama pasien
								$rec4['other_value'] = $this->get_var('embalase'); // tuslah
								$rec4['other_subtotal'] = $v['subtotal']; // harga jual sesuai qty
								$rec4['reff_date'] = $value['reff_date']; // expired date
								$rec4['other_id'] = $pid_pasien; //pid pasien
								$rec4['coid']=$value['coid'];								
							}
							
							if($stat==2) // insert u/ coa cogs
							{							
								$avg2 = $base->dbGetOne("select get_avg_value_new('".$v['kode_brg']."','".$v['kode_satuan']."') as harga");
								$fields_change = ($rawat_inap=='t')?'coa_cogs_inpatient':'coa_cogs';
								$rec4['vol'] = ($kirim);
								
								$scogs = "SELECT b.".$fields_change." FROM mst_barang a, mst_kel_brg b WHERE b.kel_brg=a.kel_brg AND a.kode_brg='".$v['kode_brg']."'";
								$coaid = $base->dbGetOne($scogs);			
								$rec4['coaid'] = $coaid;
								$rec4['debet'] = ($kirim*$isikecil*$avg2);
								//echo $kirim."*".$isikecil."*".$avg2;
								$rec4['debet_curr'] = 0;
								$rec4['reff_date'] = null;
								$rec4['other_id'] = null;
								$rec4['reff_id'] = $reff_id;
								$rec4['coid']=$value['coid'];
							}
							
				            $sql = "SELECT * FROM gl_transdetail WHERE 1=2";
				            $rs = $base->dbquery($sql);
				            $sqli[] = $base->db->getInsertSQL($rs,$rec4);							
						}
					}				
				}
				// untuk racikan
				if($v['racikan'] && is_array($v['racikan'])) 
				{					
					foreach ($v['racikan'] as $kk=>$vv) 
					{
  						$rec6['credit'] = 0;
						$rec6['debet'] = 0;
						$rec6['debet_curr'] = 0;								
						$rec6['credit_curr'] = 0;					
						
						if($vv['kode_brg']=='')
						{							
							$coa_racikan = $base->dbGetOne("SELECT a.coa_inv,b.kode_brg,b.kode_satuan 
														FROM mst_kel_brg a, mst_barang b
													WHERE b.kel_brg=a.kel_brg AND b.kode_brg='OBT00000'");
							
							// header puyer / racikan
							$rec6['gltid'] = $gltid;
							$rec6['gttid'] = 10;
							$rec6['coaid'] = $coa_racikan;
							$rec6['vol'] = 0;
							$rec6['kode_satuan'] = $vv['kode_satuan'];
							$rec6['credit'] = 0;
							$rec6['credit_curr'] = 0;
							$rec6['detailnote'] = $vv['nama'];
							$rec6['create_id'] = $rec6['modify_id'] = $_SESSION['userdata']->pid;
							$rec6['trans_date'] = $this->get_var('tanggal');
							$rec6['gcid'] = 1; # selalu 1
							$rec6['gttid_type'] = $kode_trans_d; # kode_trans_d di transaksi_d
							$rec6['kode_brg'] = 'OBT00000'; # OBT00000 khusus puyer
							$rec6['kode_gk'] = $kode_gk; # kode_gk combo departemen
							$rec6['reff_id'] = NULL;
							$rec6['regpid'] = $regpid;
							$rec6['reff_code'] = $resep;
							$rec6['other_reff_code'] = $this->get_var('nama_pasien'); // nama pasien
							$rec6['other_value'] = $vv['qty']; # untuk puyer, vol nya
							$arr_date = explode('-',$this->get_var('tanggal'));
							$t = date('Y-m-d',strtotime($arr_date[2].'-'.$arr_date[1].'-'.$arr_date[0]));							
							$date = strtotime(date("Y-m-d", strtotime($tanggal )) . " +2 week");
							$rec6['reff_date'] = date('Y-m-d',$date); # expired date puyer: 2 minggu stlh trans_date
							$rec6['other_id'] = $pid_pasien; //pid pasien
							
							$sql = "SELECT * FROM gl_transdetail WHERE 1=2";
							$rs = $base->dbquery($sql);
							$sqli[] = $base->db->getInsertSQL($rs,$rec6);
						}
						
						$vv['jumlah_kirim'] = $vv['qty'];
						for($stat=1; $stat<=2; $stat++)
						{
							unset($jumlah_kirim);
							$jumlah_kirim = $vv['jumlah_kirim'];
							
							$rec5['gltid'] = $gltid;
							$rec5['gttid'] = 10;
							$rec5['kode_satuan'] = $vv['kode_satuan'];
							$arr_nama_brg = explode('-',$vv['nama_brg']);
							$nama_brg = $arr_nama_brg[1];
							$rec5['detailnote'] = 'GS BRG#'.$vv['kode_brg'].$nama_brg;
							$rec5['create_id'] = $rec5['modify_id'] = $_SESSION['userdata']->pid;
							$rec5['trans_date'] = $this->get_var('tanggal');
							$rec5['gcid'] = 1; # selalu 1
							$rec5['gttid_type'] = $kode_trans_d; # kode_trans_d di transaksi_d
							$rec5['kode_brg'] = $vv['kode_brg'];
							$rec5['kode_gk'] = $kode_gk; # kode_gk combo departemen
							$rec5['regpid'] = $regpid;
							$rec5['reff_code'] = $resep;
							//$rec5['other_value'] = null;
							
							if($vv['kode_brg']!='')
							{
								foreach($arr_stok[$vv['kode_brg']] as $key => $value)
								{
				  						$rec5['credit'] = 0;
										$rec5['debet'] = 0;
	  									$rec5['debet_curr'] = 0;								
		    							$rec5['credit_curr'] = 0;									
									
				    				$isikecil = $base->dbGetOne("select get_isikecil('".$vv['kode_brg']."','".$vv['kode_satuan']."') as isikecil");
				    				
									if($jumlah_kirim <= 0)
									{
										break;
									}
									$temp = $jumlah_kirim;
									$jumlah_kirim = $jumlah_kirim - ($value['vol']*$isikecil);
									
									if ($jumlah_kirim<=0)
									{
											$kirim = ($temp*$isikecil);
									}           
									else
									{
											$kirim = ($value['vol']*$isikecil);
									}                                                         
		    																
									if($stat==1) // coa inventory
									{								
										$avg = $base->dbGetOne("select get_avg_value_new('".$vv['kode_brg']."','".$vv['kode_satuan']."') as harga");
										$isikecil = $base->dbGetOne("select get_isikecil('".$vv['kode_brg']."','".$vv['kode_satuan']."') as isikecil");
										
										$rec5['vol'] = -($kirim);				
										$rec5['coaid'] = $value['coa_inv'];
										$rec5['credit'] = ($kirim*$isikecil*$avg);
										$rec5['credit_curr'] = '';//$vv['harga'];
										$rec5['reff_id'] = $value['stock_id'];
										$rec5['other_code'] = $vv['signa']; // cygna
										$rec5['other_reff_code'] = $this->get_var('nama_pasien'); // nama pasien
										//$rec5['other_value'] = $this->get_var('embalase'); // tuslah
										$rec5['other_subtotal'] = $vv['subtotal']; // harga jual sesuai qty
										$rec5['reff_date'] = $value['reff_date']; // expired date
										$rec5['other_id'] = $pid_pasien; //pid pasien	
										$rec5['subid']= $kode_trans_d_d; # kode_trans_d_d dari transaksi_puyer_d (khusus untuk detail puyer)
										$rec5['coid']=$value['coid'];
									}
									
									if($stat==2) // insert u/ coa cogs
									{
										$avg2 = $base->dbGetOne("select get_avg_value_new('".$vv['kode_brg']."','".$vv['kode_satuan']."') as harga");
										$fields_change = ($rawat_inap=='t')?'coa_cogs_inpatient':'coa_cogs';
										$rec5['vol'] = ($kirim);
										$scogs = "SELECT b.".$fields_change." FROM mst_barang a, mst_kel_brg b WHERE b.kel_brg=a.kel_brg AND a.kode_brg='".$vv['kode_brg']."'";
										$coaid = $base->dbGetOne($scogs);
										$rec5['coaid'] = $coaid;
										$rec5['debet'] = ($kirim*$isikecil*$avg2);;
										$rec5['debet_curr'] = 0;								
										$rec5['reff_id'] = $reff_id; #ref ke row source gltdid di gl_transdetail sebelumnya 
										$rec5['subid'] = null;
										$rec5['other_reff_code'] = null;
										$rec5['other_id'] = null;
										$rec5['reff_date'] = null;
										$rec5['coid']=$value['coid'];
									}
									//print_r($rec5);
									$sql = "SELECT * FROM gl_transdetail WHERE 1=2";
									$rs = $base->dbquery($sql);
									$sqli[] = $base->db->getInsertSQL($rs,$rec5);
								}
							}
						}				
					}
				}				
			}
		
		// update jadi true
		if($ok) 
		{
			$sql = "SELECT * FROM gl_trans WHERE gltid=$gltid";
			$rs = $base->dbQuery($sql);
			$posted = array();
			$posted['is_posted'] = 't';
			
			$sqli[] = $base->db->getUpdatesql($rs, $posted);
			
			// update juga resep pasien
			if($this->get_var('odid')!='')
			{
				$sql = "SELECT status_resep,is_check_resep FROM ops_diagnosa WHERE odid=".$this->get_var('odid');
				$rs = $base->dbQuery($sql);
				$ops = array();
				$ops['status_resep'] = 't';
				$ops['is_check_resep'] = 'TRUE';
			
				$sqli[] = $base->db->getUpdatesql($rs, $ops);
			}
		}		
		
		
		if($base->db->debug==true)
		{
			echo '<pre>';			
			print_r($sqli);			
			echo '</pre>';
			$base->db->rollBackTrans();
			die('TESTER');
		}


		if($ok) $ret = $base->array_trans_execute($sqli);
		
		if ($ret=='')
		{
			$base->db->commitTrans();
			$tpl->assign('ONE','OK. Please wait ...<script>window.location.replace(\'?mod=resep_pasien&cmd=transaksi_apotek&info=clear&'.MYSID.'\')</script>');
		}
		else 
		{
			$base->db->rollBackTrans();
			$tpl->assign('ONE',$ret);
		}
		$base->kcfg['soft_error'] = false;
		$this->tpl = $tpl;

/*		die('<script language="javascript">
						window.location.replace(\'?mod=resep_pasien&cmd=transaksi_apotek&'.MYSID.'\');
				</script>');
*/	}/*}}}*/
	
  function sub_jsonSatuanList($base)
  {
  	$klm = $this->get_var('klm');
		$brs = $this->get_var('brs');
		$kode_brg = $this->get_var('kode');
	
		$sql = "SELECT trim(kode_satuan) as kode_satuan FROM barang_satuan WHERE kode_brg ILIKE '%{$kode_brg}%'";
		$rs = $base->dbQuery($sql);
		
		$res['results'] = array();
		while(!$rs->EOF) {
			$res['results'][] = array(
						'value' => $rs->fields['kode_satuan'],
						'info' => '',
						'id' => $rs->fields['kode_satuan']
				);
			$rs->moveNext();
		}
								
	//print_r($res);			
    header("Content-Type: application/json");
    echo json_encode($res);exit;
  }

	function sub_checkStock($base)
	{
		$kode_brg = $this->get_var('kode_brg');
		$kode_satuan = $this->get_var('kode_satuan');
		$kode_gk = $this->get_var('kode_gk');
		$tanggal = date('Y-m-d');
		
		$sql="select get_item_qty('".$kode_brg."',$kode_gk,'".$kode_satuan."','".$tanggal."') as qty";		
		$rs = $base->dbQuery($sql);
		
		$hasil = array();		
		if($rs->numRows()>0)
		{		
			$hasil = array(
				'ada' => 1,
				'qty' => $rs->fields['qty'],
				'message' => ''
			);
		}
		else
		{			
			$hasil = array(
				'ada' => 0,
				'qty' => 0,
				'message' => 'Maaf, terjadi kesalah ketika mencoba mengambil data dari database',
			);
		}
		header("Content-Type: application/json");
		echo json_encode($hasil);		
		die;
	}
	// yang ini fungsi di peruntukan checkstock memakai dhtmlxAjax
	function sub_checkStock2($base)
	{
		$kode_brg = $this->get_var('kode_brg');
		$kode_satuan = $this->get_var('kode_satuan');
		$kode_gk = $this->get_var('kode_gk');
		$tanggal = date('Y-m-d');
		$kode_trans = $this->get_var('kode_trans');		
		$mode = $this->get_var('mode');
		$act = $this->get_var('actInp');
		$racikan = $this->get_var('racikan');		
		
		if($mode=='edit_resep')
		{
			$sisa=$base->dbGetOne("select get_item_qty('".$kode_brg."',$kode_gk,'".$kode_satuan."','".$tanggal."') as qty");
			
			$sql = "SELECT sum(abs(a.vol)) as banyak
				FROM gl_transdetail a
				LEFT JOIN transaksi_d b ON (a.gttid_type=b.kode_trans_d)
				LEFT JOIN mst_barang c ON (a.kode_brg=c.kode_brg)
				WHERE a.kode_gk=$kode_gk AND b.kode_trans=$kode_trans 
				AND a.gttid=10 AND a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL 
				AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL			
				AND a.kode_brg <> 'OBT00000' AND a.kode_brg='$kode_brg'";	
			$rs = $base->dbQuery($sql);				
			
			$hasil = array();		
			if($rs->numRows()>0)
			{		
				$banyak = $rs->fields['banyak'];
				$hasil = ($banyak+$sisa);
			}
			else
			{			
				$hasil = $base->dbGetOne("select get_item_qty('".$kode_brg."',$kode_gk,'".$kode_satuan."','".$tanggal."') as qty");
			}
		}
		else
		{
			$sql="select get_item_qty('".$kode_brg."',$kode_gk,'".$kode_satuan."','".$tanggal."') as qty";
			$rs = $base->dbQuery($sql);		
			$hasil = array();		
			if($rs->numRows()>0)
			{		
				$hasil = $rs->fields['qty'];
			}
			else
			{
				$hasil = 0;
			}
		}
		//header("Content-Type: application/json");
		//echo json_encode($hasil);		
		echo $hasil;
		die;
	}

	function sub_checkOldStock($base)
	{
		$kode_brg = $this->get_var('kode_brg');
		$kode_satuan = $this->get_var('kode_satuan');
		$kode_gk = $this->get_var('kode_gk');
		$tanggal = date('Y-m-d');
		
		$sql="select get_item_qty('".$kode_brg."',$kode_gk,'".$kode_satuan."','".$tanggal."') as qty";
		$rs = $base->dbQuery($sql);		
		$hasil = array();		
		if($rs->numRows()>0)
		{		
			$hasil = $rs->fields['qty'];
		}
		else
		{
			$hasil = 0;
		}
		print($hasil);
		die;
	}
	
	function sub_autoSuggest($base)/*{{{*/
	{
		$kode = $this->get_var('kode');
	
		$sql = "SELECT DISTINCT trim(kode_satuan) as kode_satuan FROM barang_satuan WHERE kode_satuan ILIKE '%{$kode}%' LIMIT 10";
		$rs = $base->dbQuery($sql);
		
		$hasil = '<ul>';
		$i = 1;
		while(!$rs->EOF) {
			$hasil .= '<li tabindex="'.$i.'" onClick="fill(\''.addslashes($rs->fields['kode_satuan']).'\');">'.$rs->fields['kode_satuan'].'</li>';
			$rs->moveNext();
			$i++;
		}
		$hasil .= "</ul>";
		echo $hasil;
		die;
  }/*}}}*/

	function sub_jQueryPopup($base)/*{{{*/
	{
		//$kode = $this->get_var('kode');

		$sql = "SELECT DISTINCT trim(kode_satuan) as kode_satuan FROM barang_satuan";
		$rs = $base->dbQuery($sql);

		$xml = '<?xml version="1.0" encoding="UTF-8"?><head>
								<column width="50" type="ro" align="right" sort="str">
						<rows>					
						No.</column>
								<column width="150" type="ro" align="left" sort="str">Kode Satuan</column>
								<settings>
										<colwidth>px</colwidth>
								</settings>
    				</head>';
		$i = 1;
		while(!$rs->EOF) 
		{
			$xml .= '<row id="'.$i.'">
								<cell>'.$i.'</cell>
								<cell>'.htmlentities(trim($rs->fields['kode_satuan'])).'</cell>
							</row>';
			$rs->moveNext();
			$i++;
		}
		$xml .= '</rows>';
		header("Content-Type: text/xml");
    echo $xml;exit;

	}/*}}}*/
  
	function sub_chooseSatuan($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('transaksi_farmasi_satuan_list.html');
		$tpl->defineDynamicBlock('row');
		$dolist = $this->get_var('dolist');
		$kode = $this->get_var('kode');
		$kode_brg = $this->get_var('kode_brg');
		$ind = $this->get_var('ind');
		$rowid = $this->get_var('rowId');		
		$ada = $this->get_var('ada');
		$rid = $this->get_var('rid');		
		$racik = $this->get_var('racik');		
		$kode_gk = $this->get_var('kode_gk');
		$kode_trans = $this->get_var('kode_trans');
		$parentId = $this->get_var('parentid');
		$tanggal = date('Y-m-d');
		$mode = $this->get_var('mode');
		$sqladd = '';
		
		#$base->db->debug = true;
		//$sql="select get_item_qty('".$kode_brg."',$kode_gk,'".$kode_satuan."','".$tanggal."') as qty";
		if($dolist) 
		{
			$sqladd = ($racik!=1)?" AND kode_brg='{$kode_brg}'":'';
			
			if($mode=='edit_resep')
			{
				$sql = "SELECT d.kode_satuan,abs(a.vol/get_isikecil(a.kode_brg,d.kode_satuan)) as stokkecil
				FROM gl_transdetail a
				LEFT JOIN transaksi_d b ON (a.gttid_type=b.kode_trans_d)
				LEFT JOIN mst_barang c ON (a.kode_brg=c.kode_brg)
				LEFT JOIN barang_satuan d ON (a.kode_brg=d.kode_brg AND d.kode_brg='$kode_brg')
				WHERE a.kode_gk=$kode_gk AND b.kode_trans=$kode_trans 
				AND a.gttid=10 AND a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL 
				AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL			
				AND a.kode_brg <> 'OBT00000' AND a.kode_brg='$kode_brg'";	
			}
			else
			{
				$sql = "SELECT DISTINCT get_item_qty('{$kode_brg}',$kode_gk,kode_satuan,'{$tanggal}') AS stokkecil,trim(kode_satuan) as kode_satuan FROM barang_satuan WHERE 1=1 $sqladd";
			}			
			
			#echo $sql;
			$p = new TeraNavbar($base,'row');		
			$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
			$l = "";
			$links = $p->getlinks("all", "on");
			for ($y = 0; $y < count($links); $y++)
				$l .= $links[$y] . "&nbsp;&nbsp;";
			$tpl->assign('PREVNEXT',$l);
			
			$row = $this->get_var('row',0);
			$no = ($row*$base->kcfg['maxnum']) + 1;
			if(!$rs->EOF) while(!$rs->EOF) {
				$ada = 'iya';
				$tpl->assignDynamic('row', array(
					'selected'		=>	$no==1?' selected="1"' : '',
					'vno'			=>	$no++,
					'vkodesatuan'	=>	$rs->fields['kode_satuan'],
					'vstokkecil'	=>	$rs->fields['stokkecil'],
				));
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			} else 
				$tpl->assign(array(
					'row'	=>	$base->getLang('Tidak ada data'),
					'PREVNEXT'	=>	'',
				));
		} else {
			$tpl->assign(array(
				'row'	=>	$base->getLang('Tidak ada data'),
				'PREVNEXT'	=>	'',
			));
		}
	
		//$r = explode('-',$rid);
		//$new_rid = "$r[0]-$r[1]";	
		//$rid = $new_rid.'-'.($r[2]+1);
	
		$tpl->assign(array(
			'title'		=>	$base->getLang('Cari Data Satuan'),
			'Cari Item'		=>	$base->getLang('Cari Item'),
			'RACIKAN'		=>	$base->getLang('RACIKAN'),
			'CARI'			=>	$base->getLang('CARI'),
			
			'Kode Satuan'			=>	$base->getLang('Kode Satuan'),
			'Stok Available'	=>	$base->getLang('Stok Available'),
			'no'		=>	$base->getLang('No'),
			'ind'		=>	$ind,
			'rowid'		=> $rowid,
			'mod'			=>	$this->get_var('mod'),
			'cmd'			=>	$this->get_var('cmd'),
			'vkode'	=>	'',
			'vkode_brg'	=>	$kode_brg,
			'ada'			=>	$ada,
			'rid'			=>	$rid,
			'racik'			=>	$racik,
			'parentid' 	=> $parentId,
			'sid'			=>	MYSID
		));
	
  	$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_chooseSigna($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('transaksi_farmasi_signa_list.html');
		$tpl->defineDynamicBlock('row');
		$dolist = $this->get_var('dolist');
		$ind = $this->get_var('ind');
		$rowid = $this->get_var('rowId');
		$kode = $this->get_var('kode');
		$kode_brg = $this->get_var('kode_brg');
		$ada = $this->get_var('ada');
		$rid = $this->get_var('rid');		
		$racik = $this->get_var('racik');		
		$parentId = $this->get_var('parentid');				
		$sqladd = '';
		if($dolist) 
		{
			if($kode!='') $sqladd=" AND scode ILIKE '%{$kode}%' OR sdesc ILIKE '%{$kode}%'";

			$sql = "SELECT sdesc,scode FROM signa WHERE type=1 $sqladd ORDER BY UPPER(scode)";
			
			//$sql = "SELECT signa,signa_tambahan,dosis,peringatan FROM mst_barang WHERE kode_brg='$kode_brg'";
			$p = new TeraNavbar($base,'row');		
			$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
			$l = "";
			$links = $p->getlinks("all", "on");
			for ($y = 0; $y < count($links); $y++)
				$l .= $links[$y] . "&nbsp;&nbsp;";
			$tpl->assign('PREVNEXT',$l);
			
			$row = $this->get_var('row',0);
			$no = ($row*$base->kcfg['maxnum']) + 1;
			if(!$rs->EOF) while(!$rs->EOF) {
				$ada = 'iya';
				$tpl->assignDynamic('row', array(
					'selected'		=>	$no==1?' selected="1"' : '',
					'vno'			=>	$no++,
					'vkodesigna'		=>	$rs->fields['scode'],
					'vnamasigna'		=>	$rs->fields['sdesc'],
				));
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			} else 
				$tpl->assign(array(
					'row'	=>	$base->getLang('Tidak ada data'),
					'PREVNEXT'	=>	'',
				));
		} else {
			$tpl->assign(array(
				'row'	=>	$base->getLang('Tidak ada data'),
				'PREVNEXT'	=>	'',
			));
		}
	
		//$r = explode('-',$rid);
		//$new_rid = "$r[0]-$r[1]";	
		//$rid = $new_rid.'-'.($r[2]+1);
	
		$tpl->assign(array(
			'title'		=>	$base->getLang('Cari Data Signa'),
			'Cari Item'		=>	$base->getLang('Cari Item'),
			'RACIKAN'		=>	$base->getLang('RACIKAN'),
			'CARI'			=>	$base->getLang('CARI'),
			
			'Kode Signa'			=>	$base->getLang('Kode Signa'),
			'Nama Signa'			=>	$base->getLang('Nama Signa'),
			'no'		=>	$base->getLang('No'),
			'ind'		=>	$ind,
			'rowid'		=> $rowid,
			'mod'			=>	$this->get_var('mod'),
			'cmd'			=>	$this->get_var('cmd'),
			'vkode'	=>	$kode,
			'ada'			=>	$ada,
			'rid'			=>	$rid,
			'racik'			=>	$racik,
			'parentid' 	=> $parentId,
			'sid'			=>	MYSID
		));
	
  	$this->tpl = $tpl;
	}/*}}}*/

	function sub_chooseSignaplus($base)/*{{{*/
	{
  	$tpl = $base->_get_tpl('transaksi_farmasi_signa_list.html');
		$tpl->defineDynamicBlock('row');
		$dolist = $this->get_var('dolist');
		$ind = $this->get_var('ind');
		$rowid = $this->get_var('rowId');
		$kode = $this->get_var('kode');
		$ada = $this->get_var('ada');
		$rid = $this->get_var('rid');		
		$racik = $this->get_var('racik');		
		$parentId = $this->get_var('parentid');
		$sqladd = '';
		if($dolist) 
		{
			if($kode!='') $sqladd=" AND scode ILIKE '%{$kode}%' OR sdesc ILIKE '%{$kode}%'";
			$sql = "SELECT sdesc,scode FROM signa WHERE type=2 $sqladd ORDER BY UPPER(scode)";
			$p = new TeraNavbar($base,'row');		
			$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
			$l = "";
			$links = $p->getlinks("all", "on");
			for ($y = 0; $y < count($links); $y++)
				$l .= $links[$y] . "&nbsp;&nbsp;";
			$tpl->assign('PREVNEXT',$l);
			
			$row = $this->get_var('row',0);
			$no = ($row*$base->kcfg['maxnum']) + 1;
			if(!$rs->EOF) while(!$rs->EOF) {
				$ada = 'iya';
				$tpl->assignDynamic('row', array(
					'selected'		=>	$no==1?' selected="1"' : '',
					'vno'			=>	$no++,
					'vkodesigna'		=>	$rs->fields['scode'],
					'vnamasigna'		=>	$rs->fields['sdesc'],
				));
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			} else 
				$tpl->assign(array(
					'row'	=>	$base->getLang('Tidak ada data'),
					'PREVNEXT'	=>	'',
				));
		} else {
			$tpl->assign(array(
				'row'	=>	$base->getLang('Tidak ada data'),
				'PREVNEXT'	=>	'',
			));
		}
	
		//$r = explode('-',$rid);
		//$new_rid = "$r[0]-$r[1]";	
		//$rid = $new_rid.'-'.($r[2]+1);
	
		$tpl->assign(array(
			'title'		=>	$base->getLang('Cari Data Signa+'),
			'Cari Item'		=>	$base->getLang('Cari Item'),
			'RACIKAN'		=>	$base->getLang('RACIKAN'),
			'CARI'			=>	$base->getLang('CARI'),
			
			'Kode Signa'			=>	$base->getLang('Kode Signa'),
			'Nama Signa'			=>	$base->getLang('Nama Signa'),
			'no'		=>	$base->getLang('No'),
			'ind'		=>	$ind,
			'rowid'		=> $rowid,
			'mod'			=>	$this->get_var('mod'),
			'cmd'			=>	$this->get_var('cmd'),
			'vkode'	=>	$kode,
			'ada'			=>	$ada,
			'rid'			=>	$rid,
			'racik'			=>	$racik,
			'parentid' 	=> $parentId,
			'sid'			=>	MYSID
		));
	
  	$this->tpl = $tpl;
	}/*}}}*/

	function sub_chooseDosis($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('transaksi_farmasi_signa_list.html');
		$tpl->defineDynamicBlock('row');
		$dolist = $this->get_var('dolist');
		$ind = $this->get_var('ind');
		$rowid = $this->get_var('rowId');
		$kode = $this->get_var('kode');
		$ada = $this->get_var('ada');
		$rid = $this->get_var('rid');		
		$racik = $this->get_var('racik');		
		$parentId = $this->get_var('parentid');
		$sqladd = '';
		if($dolist) 
		{
			if($kode!='') $sqladd=" AND scode ILIKE '%{$kode}%' OR sdesc ILIKE '%{$kode}%'";
			$sql = "SELECT sdesc,scode FROM signa WHERE type=0 $sqladd ORDER BY UPPER(scode)";
			$p = new TeraNavbar($base,'row');		
			$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
			$l = "";
			$links = $p->getlinks("all", "on");
			for ($y = 0; $y < count($links); $y++)
				$l .= $links[$y] . "&nbsp;&nbsp;";
			$tpl->assign('PREVNEXT',$l);
			
			$row = $this->get_var('row',0);
			$no = ($row*$base->kcfg['maxnum']) + 1;
			if(!$rs->EOF) while(!$rs->EOF) {
				$ada = 'iya';
				$tpl->assignDynamic('row', array(
					'selected'		=>	$no==1?' selected="1"' : '',
					'vno'			=>	$no++,
					'vkodesigna'		=>	$rs->fields['scode'],
					'vnamasigna'		=>	$rs->fields['sdesc'],
				));
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			} else 
				$tpl->assign(array(
					'row'	=>	$base->getLang('Tidak ada data'),
					'PREVNEXT'	=>	'',
				));
		} else {
			$tpl->assign(array(
				'row'	=>	$base->getLang('Tidak ada data'),
				'PREVNEXT'	=>	'',
			));
		}
	
		//$r = explode('-',$rid);
		//$new_rid = "$r[0]-$r[1]";	
		//$rid = $new_rid.'-'.($r[2]+1);
	
		$tpl->assign(array(
			'title'		=>	$base->getLang('Cari Data Dosis'),
			'Cari Item'		=>	$base->getLang('Cari Item'),
			'RACIKAN'		=>	$base->getLang('RACIKAN'),
			'CARI'			=>	$base->getLang('CARI'),
			
			'Kode Signa'			=>	$base->getLang('Kode Signa'),
			'Nama Signa'			=>	$base->getLang('Nama Signa'),
			'no'		=>	$base->getLang('No'),
			'ind'		=>	$ind,
			'rowid'		=> $rowid,
			'mod'			=>	$this->get_var('mod'),
			'cmd'			=>	$this->get_var('cmd'),
			'vkode'	=>	$kode,
			'ada'			=>	$ada,
			'rid'			=>	$rid,
			'racik'			=>	$racik,
			'parentid' 	=> $parentId,
			'sid'			=>	MYSID
		));
	
  	$this->tpl = $tpl;
	}/*}}}*/

	function sub_chooseWarning($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('transaksi_farmasi_signa_list.html');
		$tpl->defineDynamicBlock('row');
		$dolist = $this->get_var('dolist');
		$ind = $this->get_var('ind');
		$rowid = $this->get_var('rowId');
		$kode = $this->get_var('kode');
		$ada = $this->get_var('ada');
		$rid = $this->get_var('rid');		
		$racik = $this->get_var('racik');		
		$parentId = $this->get_var('parentid');
		$sqladd = '';
		if($dolist) 
		{
			if($kode!='') $sqladd=" AND scode ILIKE '%{$kode}%' OR sdesc ILIKE '%{$kode}%'";
			$sql = "SELECT sdesc,scode FROM signa WHERE type=4 $sqladd ORDER BY UPPER(scode)";
			$p = new TeraNavbar($base,'row');		
			$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
			$l = "";
			$links = $p->getlinks("all", "on");
			for ($y = 0; $y < count($links); $y++)
				$l .= $links[$y] . "&nbsp;&nbsp;";
			$tpl->assign('PREVNEXT',$l);
			
			$row = $this->get_var('row',0);
			$no = ($row*$base->kcfg['maxnum']) + 1;
			if(!$rs->EOF) while(!$rs->EOF) {
				$ada = 'iya';
				$tpl->assignDynamic('row', array(
					'selected'		=>	$no==1?' selected="1"' : '',
					'vno'			=>	$no++,
					'vkodesigna'		=>	$rs->fields['scode'],
					'vnamasigna'		=>	$rs->fields['sdesc'],
				));
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			} else 
				$tpl->assign(array(
					'row'	=>	$base->getLang('Tidak ada data'),
					'PREVNEXT'	=>	'',
				));
		} else {
			$tpl->assign(array(
				'row'	=>	$base->getLang('Tidak ada data'),
				'PREVNEXT'	=>	'',
			));
		}
	
		//$r = explode('-',$rid);
		//$new_rid = "$r[0]-$r[1]";	
		//$rid = $new_rid.'-'.($r[2]+1);
	
		$tpl->assign(array(
			'title'		=>	$base->getLang('Cari Data Warning'),
			'Cari Item'		=>	$base->getLang('Cari Item'),
			'RACIKAN'		=>	$base->getLang('RACIKAN'),
			'CARI'			=>	$base->getLang('CARI'),
			
			'Kode Signa'			=>	$base->getLang('Kode Signa'),
			'Nama Signa'			=>	$base->getLang('Nama Signa'),
			'no'		=>	$base->getLang('No'),
			'ind'		=>	$ind,
			'rowid'		=> $rowid,
			'mod'			=>	$this->get_var('mod'),
			'cmd'			=>	$this->get_var('cmd'),
			'vkode'	=>	$kode,
			'ada'			=>	$ada,
			'rid'			=>	$rid,
			'racik'			=>	$racik,
			'parentid' 	=> $parentId,
			'sid'			=>	MYSID
		));
	
  	$this->tpl = $tpl;
	}/*}}}*/

	function sub_loadCombo($base)/*{{{*/
	{
		$row = $this->get_var('row');
		$selected = $this->get_var('data');
		$type = 1;
		$sqladd = '';
		if($row=='signa') 
		{
			$type = 1;
		}
		elseif($row=='signaplus')
		{
			$type = 2;
		}
		elseif($row=='dosis')
		{
			$type = 0;
		}
		elseif($row=='warning')
		{
			$type = 4;
		}
		
		if($selected!='')
		{
			$sqladd = " AND sdesc='$selected'";
		}
				
		$sql = "SELECT sdesc,scode FROM signa WHERE type=$type $sqladd ORDER BY UPPER(scode)";
		$rs = $base->dbquery($sql);
		$result = "<?xml version=\"1.0\" encoding=\"utf-8\"?>\r\n";
		$result .= "<complete>";
		while(!$rs->EOF) 
		{
			$result .= '<option value="'.$rs->fields['scode'].'">'.$rs->fields['sdesc']."</option>\r\n";
			$rs->moveNext();
		}
		$result .= "</complete>";
		header("Content-type:text/xml");
		print($result);
		die;
	}/*}}}*/
	
	function sub_getCaption($base)/*{{{*/
	{
		$kode = $this->get_var('kode_brg');
		$firm_id = $this->get_var('firm_id');
		$hcid = $this->get_var('hcid');
		$harga = '';		
		$from = '';
		if($firm_id!='' && $firm_id!=0)
		{
			$fgid = $base->dbGetOne("SELECT fgid FROM insurance_firm WHERE ifirm_id=$firm_id");
			$result = $base->dbQuery("SELECT selling FROM mst_harga_perusahaan WHERE trim(kode_brg)=trim('$kode') AND fgid=$fgid AND hcid=$hcid");
			/*$result = $base->dbQuery("select a.selling FROM
										mst_harga_perusahaan a
										JOIN mst_barang b ON (a.kode_brg=b.kode_brg)
										JOIN insurance_firm c ON (a.fgid=c.fgid)
										JOIN hotel_class d ON (a.hcid=d.hcid)
										WHERE b.kode_brg='$kode' AND c.ifirm_id=$firm_id AND a.hcid=$hcid");*/
			if($result->numRows()>0)
			{
				$harga .= $result->fields['selling'];
				$from .= 'harga_perusahaan';
			}
			else
			{
				// standar
				//$harga .= $base->dbGetOne("SELECT selling FROM mst_harga_perusahaan dd WHERE (rtrim(dd.kode_brg)=rtrim('".$kode."') AND dd.fgid=$fgid AND dd.hcid=0) LIMIT 1");
				$result2 = $base->dbQuery("SELECT selling FROM mst_harga_perusahaan WHERE trim(kode_brg)=trim('$kode') AND fgid=$fgid AND hcid=0");
				if($result2->numRows()>0)
				{
					$harga .= $result2->fields['selling'];
					$from .= 'harga_standar';
				}
				else
				{
					$harga .= $base->dbGetOne("SELECT selling FROM mst_harga_perusahaan dd WHERE (rtrim(dd.kode_brg)=rtrim('".$kode."') AND dd.fgid=$fgid AND dd.hcid=0) LIMIT 1");
					$from .= 'harga_standar';
				}
			}
		}
				
		$res=$base->dbQuery("select signa,signa_tambahan,dosis,peringatan from mst_barang where kode_brg='$kode'");
		
		if($res->numRows()>0)
		{
			$result = array(
				'signa'=>$res->fields['signa'],
				'signa_tambahan'=>$res->fields['signa_tambahan'],
				'dosis'=>$res->fields['dosis'],
				'peringatan'=>$res->fields['peringatan'],
				'harga'	=> $harga,
				'from' => $from,
				);
		}
		else
		{
				$result = array(
				'signa'=>'***',
				'signa_tambahan'=>'***',
				'dosis'=>'***',
				'peringatan'=>'***',
				'harga'	=> $harga,
				'from' => $from,
				);
			
		}			
		header("Content-Type: application/json");
		echo json_encode($result);
		die;
	}/*}}}*/

	function sub_getPrice($base)/*{{{*/
	{
		$kode = $this->get_var('kode_brg');
		$firm_id = $this->get_var('firm_id');
		$hcid = $this->get_var('hcid');
		$harga = '';		
		
		if($firm_id!='' && $firm_id!=0)
		{
			$fgid = $base->dbGetOne("SELECT fgid FROM insurance_firm WHERE ifirm_id=$firm_id");
			$result = $base->dbQuery("SELECT selling FROM mst_harga_perusahaan WHERE trim(kode_brg)=trim('$kode') AND fgid=$fgid AND hcid=$hcid");						
			if($result->numRows()>0)
			{
				$harga .= $result->fields['selling'];
			}
			else
			{
				// standar
				//$harga .= $base->dbGetOne("SELECT selling FROM mst_harga_perusahaan dd WHERE (rtrim(dd.kode_brg)=rtrim('".$kode."') AND dd.fgid=$fgid AND dd.hcid=0) LIMIT 1");
				$result2 = $base->dbQuery("SELECT selling FROM mst_harga_perusahaan WHERE trim(kode_brg)=trim('$kode') AND fgid=$fgid AND hcid=0");
				if($result2->numRows()>0)
				{
					$harga .= $result2->fields['selling'];
				}
				else
				{
					$harga .= $base->dbGetOne("SELECT selling FROM mst_harga_perusahaan dd WHERE (rtrim(dd.kode_brg)=rtrim('".$kode."') AND dd.fgid=1 AND dd.hcid=0) LIMIT 1");
				}
			}
		}
		else
		{			
			$result = $base->dbQuery("SELECT selling FROM mst_harga_perusahaan dd WHERE (rtrim(dd.kode_brg)=rtrim('".$kode."') AND dd.fgid=1 AND dd.hcid=0) LIMIT 1");
			if($result->numRows()>0)
			{
				$harga .= $result->fields['selling'];
			}
		}
		echo $harga;
		die;
	}
	
	function sub_cancelResep($base)/*{{{*/
	{
		$kode = $this->get_var('kode');
		$gltid = $this->get_var('gltid');
		$mode = $this->get_var('mode');
		$no_reg = $this->get_var('no_reg');
		$tipe_rawat = $this->get_var('tipe_rawat');
		
		if($mode!='' && $mode=='edit_resep')
		{			
			// check dulu apa sudah di confirmed bill ?
			$r = $base->dbGetOne("SELECT kode_trans_d FROM transaksi_d WHERE kode_trans=$kode");
			
			$bill_id = ($r!='')?$r:0;
			
			$is_confirmed = $base->dbGetOne("SELECT bpid FROM bill_patient_row WHERE bill_id=$bill_id");		
			if($is_confirmed!='')
			{
				$msg = $base->getLang('You Cannot Delete Confirmed Bill');
				$url = '';
				echo "1;$msg;$url;";
				die;
			}
			
			$sqli = array();
			if($tipe_rawat=='otc')
			{
				$regpid = $base->dbGetOne("SELECT regpid FROM regpatient WHERE no_reg='$no_reg'");
				$sqli[] = "DELETE FROM regpatient WHERE regpid=".$regpid;
			}
			$sqli[] = "DELETE FROM transaksi WHERE kode_trans=$kode;";
			$sqli[] = "DELETE FROM transaksi_d WHERE kode_trans=$kode;";
			$sqli[] = "DELETE FROM transaksi_puyer_d WHERE kode_trans=$kode;";
			$sqli[] = "SELECT reverse_journal_by_gltid($gltid) as delete;";			
			
			$ret = $base->array_trans_execute($sqli);
					
			if ($ret=='')
			{				
				$url = '?mod=resep_pasien&cmd=transaksi_apotek&info=clear&'.MYSID;
				$msg = '';
				echo "0;$msg;$url;";
				die;				
			}
			else {
				$base->db->rollBackTrans();
				$msg = $ret;
				$url = '';
				echo "1;$msg;$url;";
				die;
			}
			return true;
			die;
		}				
		return false;
		die;
	}/*}}}*/

	function sub_getTuslah($base)/*{{{*/
	{
		$tipe = $this->get_var('tipes');
		$v1=$base->dbGetOne("select tuslah from mst_tuslah_obat where id_tuslah=$tipe");
		echo $v1;
		die;
	}/*}}}*/

	function sub_calcSatuan($base)/*{{{*/
	{
		$kode_brg = $this->get_var('KdBarang');
		$kode_satuan = $this->get_var('NmSatuan');
		$v1=$base->dbGetOne("select isikecil from barang_satuan where kode_brg='$kode_brg' AND kode_satuan='$kode_satuan'");
		print($v1);
		die;
	}/*}}}*/

	function sub_getHargaPerusahaan($base)/*{{{*/
	{
		$kode_brg = $this->get_var('KdBarang');
		$kode_satuan = $this->get_var('NmSatuan');
		$asal = strtolower($this->get_var('asal'));
		$checked = $this->get_var('checked');
		$hcid = $this->get_var('hcid');
		$ifirm_id = $this->get_var('firm_id');
		$result = array();
		
		if($asal=='rawat inap' AND $ifirm_id!=0)
		{
			$fgid = $base->dbGetOne("SELECT fgid FROM insurance_firm WHERE ifirm_id=$ifirm_id");
		}		
		
		if($checked=='true')
		{
			$sql = "select selling from mst_harga_perusahaan where trim(kode_brg)=trim('$kode_brg') AND fgid=$fgid AND hcid=$hcid";
			
			$rs = $base->dbQuery($sql);
			if($rs->numRows()>0)
			{
				//$v1 = $rs->fields['selling'];
				$result = array(
					'selling' => $rs->fields['selling'],
					'data'	=> 'ada'
				);
			}
			else
			{
				$v1=$base->dbGetOne("select selling from mst_harga_perusahaan where rtrim(kode_brg)='$kode_brg' AND fgid=1 AND hcid=0");
				$result = array(
					'selling' => $v1,
					'data'	=> 'tidak ada'
				);
			}
		}
		elseif ($checked=='false')
		{	
			$v1=$base->dbGetOne("select selling from mst_harga_perusahaan where rtrim(kode_brg)='$kode_brg' AND fgid=1 AND hcid=0");
			$result = array(
				'selling' => $v1,
				'data'	=> 'tidak ada'
			);
		}
		//echo $this->format_money($base,$v1);
		header("Content-Type: application/json");
		echo json_encode($result);	
		die;
	}/*}}}*/

		
  function _dynamic_transaksi_apotek($base, &$tpl, $rs)
  {
  	/*$sqAsal = "SELECT 'RAWAT JALAN', 'RAWAT JALAN' UNION ALL 
			   SELECT 'RAWAT INAP', 'RAWAT INAP' UNION ALL 
			   SELECT 'OTC', 'OTC'";
	$rsAsal = $base->dbQuery($sqAsal);
  	$vasalPasien = $rsAsal->getMenu2('asal_pasien', $this->get_var('asal_pasien'), false,false,0,'class="textbox"');
	
	$sqStatus = "SELECT 'PASIEN UMUM', 'PASIEN UMUM' UNION ALL
				SELECT 'PERUSAHAAN', 'PERUSAHAAN' UNION ALL
				SELECT 'KARYAWAN', 'KARYAWAN' UNION ALL
				SELECT 'KHUSUS','KHUSUS'";
	$rsStatus = $base->dbQuery($sqStatus);
	$vtipepasien = $rsStatus->getMenu2('status_pasien', $this->get_var('status_pasien'), false,false,0,'class="textbox"');*/
	#$tipe_rawat = $this->get_var('tipe_rawat');
	
	# satuan	
	/*$kode_brg = $this->get_var('kode_brg');
	$tpl->defineDynamicBlock('dynSatuan');
	if($kode_brg!="")
	{
		$sql = "SELECT DISTINCT trim(kode_satuan) as kode_satuan FROM barang_satuan WHERE kode_brg='{$kode_brg}'";
		$rS = $base->dbQuery($sql);
		
		//$result = '[';
		while(!$rS->EOF) {
			$tpl->assignDynamic('dynSatuan', array(
				'cSatuan'	=>	'mygrid.getCombo(5).put("'.$rS->fields['kode_satuan'].'","'.$rS->fields['kode_satuan'].'");',
			));
			$tpl->parseConcatDynamic('dynSatuan');			
			$rS->moveNext();
		}		
		
	}
	else
	{
		$tpl->assign(array(
		'cSatuan'		=> '',
		));
	}*/
	
	
	# SIGNA
	$sqS = "SELECT scode,sdesc FROM signa WHERE type=1 ORDER BY UPPER(scode)";
	$rS = $base->dbQuery($sqS);
	#$cbsigna = $rS->getMenu2('signa', $this->get_var('signa'), false,false,0,'class="textbox"');
	
	$tpl->defineDynamicBlock('dynSigna');
	//$result = '[';
	while(!$rS->EOF) {
		$tpl->assignDynamic('dynSigna', array(
			'cSigna'	=>	'mygrid.getCombo(9).put("'.$rS->fields['scode'].'","'.$rS->fields['scode'].'");',
		));
		$tpl->parseConcatDynamic('dynSigna');
		//$result .= '["'.$rS->fields['scode'].'","'.$rS->fields['sdesc'].'"]'.',';
		$rS->moveNext();
	}		
	
	//$result .= '["",""]]';
	
	//echo $result;
	
	# SIGNA+
	$sqS = "SELECT scode,sdesc FROM signa WHERE type=2 ORDER BY UPPER(scode)";
	$rS = $base->dbQuery($sqS);
	#$cbsignaPlus = $rS->getMenu2('signa_tambahan', $this->get_var('signa_tambahan'), false,false,0,'class="textbox"');
	$tpl->defineDynamicBlock('dynSignaPlus');
	while(!$rS->EOF) {
		$tpl->assignDynamic('dynSignaPlus', array(
			//'signaName+'	=>	$rS->fields['sdesc'],
			'cSignaplus'	=>	'mygrid.getCombo(10).put("'.$rS->fields['scode'].'","'.$rS->fields['scode'].'");',
		));
		
		$tpl->parseConcatDynamic('dynSignaPlus');
		$rS->moveNext();
	}
	
	# DOSIS
	$sqS = "SELECT scode,sdesc FROM signa WHERE type=0 ORDER BY UPPER(scode)";
	$rS = $base->dbQuery($sqS);
	#$cbdosis = $rS->getMenu2('dosis', $this->get_var('dosis'), false,false,0,'class="textbox"');
	$tpl->defineDynamicBlock('dynDosis');
	while(!$rS->EOF) {
		$tpl->assignDynamic('dynDosis', array(
			//'dosisName'	=>	$rS->fields['sdesc'],
			'cDosis'	=>	'mygrid.getCombo(11).put("'.$rS->fields['scode'].'","'.$rS->fields['scode'].'");',
		));
		
		$tpl->parseConcatDynamic('dynDosis');
		$rS->moveNext();
	}
	
	# WARNING
	$sqS = "SELECT scode,sdesc FROM signa WHERE type=4 ORDER BY UPPER(scode)";
	$rS = $base->dbQuery($sqS);
	#$cbperingatan = $rS->getMenu2('peringatan', $this->get_var('peringatan'), false,false,0,'class="textbox"');
	$tpl->defineDynamicBlock('dynWarning');
	while(!$rS->EOF) {
		$tpl->assignDynamic('dynWarning', array(
			//'warningName'	=>	$rS->fields['sdesc'],
			'cWarning'	=>	'mygrid.getCombo(12).put("'.$rS->fields['scode'].'","'.$rS->fields['scode'].'");',
		));
		
		$tpl->parseConcatDynamic('dynWarning');
		$rS->moveNext();
	}
		
 	
	# VARIABLE
	$default = 'ip';
	$getDataEmp = '';
	if(($this->get_var('mode')=='edit_resep' || $this->get_var('actInp')=='deleteSuccess') && isset($_SESSION['sessEmployee']) && !empty($_SESSION['sessEmployee']) )
	{
		$default = 'otc';
	}
	else if(($this->get_var('mode')=='edit_resep' || $this->get_var('actInp')=='deleteSuccess') && isset($_SESSION['sessOutPatient']) && !empty($_SESSION['sessOutPatient']) )
	{
		$default = 'op';
	}
	
	if($this->get_var('aksi')=='new' && $this->get_var('tipe')!='')
	{
		$default = $this->get_var('tipe');
	}
	
	$tipe_rawat = $this->get_var('tipe_rawat',$default);
	if($tipe_rawat=='ip') {
		#echo '';
		$nonekaryawan = 'none';
		$c1 = 'checked';
		$c2 = '';
		$c3 = '';
		$c4 = '';		
		$changeTipe = "changeTipeRawat('ip')";
	} 
	else if($tipe_rawat=='op')
	{
		#echo '';
		$nonekaryawan = 'none';
		$c1 = '';
		$c2 = 'checked';
		$c3 = '';
		$c4 = '';		
		$changeTipe = "changeTipeRawat('op')";
	} 
	else 
	{
		$nonekaryawan = '';
		$c1 = '';
		$c2 = '';
		$c3 = 'checked';
		$c4 = '';
		$changeTipe = "changeTipeRawat('otc')";
	}
	
	$calc = "";
	if($this->get_var('mode')=='edit_resep' || $this->get_var('actInp')=='insert' || $this->get_var('actInp')=='insert_racikan' || $this->get_var('actInp')=='deleteSuccess')
	{
		//$calc .= "calc();";
	}
	
	//'echo $this->get_var('no_reg')."<>";
	//echo $tipe_rawat;
	
	$getDataReg = "";
	$onLoad = "$changeTipe;disableCheckbox();fillItOnload();";
	if($this->get_var('no_reg')!='' && $tipe_rawat=='ip') 
	{
		$getDataReg .= "getDataReg('".$this->get_var('norm')."','".$this->get_var('no_reg')."','".$this->get_var('nama_pasien')."','".$this->get_var('no_telp')."','".$this->get_var('asal_pasien')."','".$this->get_var('tipe_pasien')."','".$this->get_var('dept')."','".$this->get_var('penjamin')."','".$this->get_var('dr_luar')."','".$this->get_var('dr_id')."','','".$this->get_var('jml_lbr_resep')."','".$this->get_var('pid')."','".$this->get_var('kode_gk')."');";
		$getDataReg .= "document.getElementById('tipe_rawat').value = 'ip';";
		$onLoad = "$changeTipe;disableCheckbox();";
	}
	elseif($this->get_var('no_reg')!='' && $tipe_rawat=='op')
	{
		$getDataReg .= "getDataReg2('".$this->get_var('norm')."','".$this->get_var('no_reg')."','".$this->get_var('nama_pasien')."','".$this->get_var('no_telp')."','".$this->get_var('asal_pasien')."','".$this->get_var('tipe_pasien')."','".$this->get_var('dept')."','".$this->get_var('penjamin')."','".$this->get_var('dr_luar')."','".$this->get_var('dr_id')."','".$this->get_var('resep')."','".$this->get_var('jml_lbr_resep')."','".$this->get_var('pid')."','".$this->get_var('kode_gk')."');";
		$getDataReg .= "document.getElementById('tipe_rawat').value = 'op';";
		$onLoad = "$changeTipe;disableCheckbox();";
	}
	elseif(isset($_SESSION['sessPatient']) && $tipe_rawat=='ip')// jika ada di session
	{
		$getDataReg .= "getDataReg('".$_SESSION['sessPatient'][0]['norm']."','".$_SESSION['sessPatient'][0]['no_reg']."','".$_SESSION['sessPatient'][0]['nama_pasien']."','".$_SESSION['sessPatient'][0]['no_telp']."','".$_SESSION['sessPatient'][0]['asal_pasien']."','".$_SESSION['sessPatient'][0]['tipe_pasien']."','".$_SESSION['sessPatient'][0]['dept']."','".$_SESSION['sessPatient'][0]['penjamin']."','".$_SESSION['sessPatient'][0]['dr_luar']."','".$_SESSION['sessPatient'][0]['dr_id']."','".$_SESSION['sessPatient'][0]['resep']."','".$_SESSION['sessPatient'][0]['jml_lbr_resep']."','".$_SESSION['sessPatient'][0]['pid']."','".$this->get_var('kode_gk')."');";
		$getDataReg .= "document.getElementById('tipe_rawat').value = 'ip';";
		$onLoad = "$changeTipe;disableCheckbox();";
	}
	elseif(isset($_SESSION['sessOutPatient']) && $tipe_rawat=='op')// jika ada di session
	{
		$getDataReg .= "getDataReg2('".$_SESSION['sessOutPatient'][0]['norm']."','".$_SESSION['sessOutPatient'][0]['no_reg']."','".$_SESSION['sessOutPatient'][0]['nama_pasien']."','".$_SESSION['sessPatient'][0]['no_telp']."','".$_SESSION['sessOutPatient'][0]['asal_pasien']."','".$_SESSION['sessOutPatient'][0]['tipe_pasien']."','".$_SESSION['sessPatient'][0]['dept']."','".$_SESSION['sessOutPatient'][0]['penjamin']."','".$_SESSION['sessOutPatient'][0]['dr_luar']."','".$_SESSION['sessOutPatient'][0]['dr_id']."','".$_SESSION['sessOutPatient'][0]['resep']."','".$_SESSION['sessOutPatient'][0]['jml_lbr_resep']."','".$_SESSION['sessOutPatient'][0]['pid']."','".$this->get_var('kode_gk')."');";
		$getDataReg .= "document.getElementById('tipe_rawat').value = 'op';";
		$onLoad = "$changeTipe;disableCheckbox();";		
	}
	
	if($this->get_var('asl')=='otc')
	{
		$getDataEmp .= "getDataEmp('".$_SESSION['sessEmployee'][0]['norm']."','".$_SESSION['sessEmployee'][0]['no_reg']."','".$_SESSION['sessEmployee'][0]['nama_pasien']."','".$_SESSION['sessEmployee'][0]['no_telp']."','".$_SESSION['sessEmployee'][0]['asal_pasien']."','".$_SESSION['sessEmployee'][0]['tipe_pasien']."','".$_SESSION['sessEmployee'][0]['dept']."','".$_SESSION['sessEmployee'][0]['penjamin']."','".$_SESSION['sessEmployee'][0]['dr_luar']."','".$_SESSION['sessEmployee'][0]['dr_id']."');";
	}
	
	// biofit : SELECT otoritas_d,kode_otoritas_d,is_apotek FROM mst_otoritas_d WHERE kode_otoritas_d=1 ORDER BY otoritas_d DESC
	$kode_gk = $this->get_var('kode_gk');
	$disabled = ($this->get_var('mode')=='edit_resep' || $this->get_var('md')=='edit_resep')?'disabled="disabled"':'';
	//$disabled = 'disabled="disabled"';
	
	// gudang rawat inap kode_otoritas = 2
	// gudang rawat jalan kode_otoritas = 4
	
	$rsdept = $base->dbQuery("SELECT otoritas_d,kode_otoritas_d FROM mst_otoritas_d WHERE is_apotek='1' ORDER BY otoritas_d DESC");	
	$dept = $rsdept->getMenu2('kode_otoritas_d', $this->get_var('kode_otoritas_d',$kode_gk), false,false,0,$disabled.' class="textbox" onKeyPress="checkKey(event,this,this.form);" onChange="refreshPage(this.value);" id="kode_otoritas_d"');

	//$mode = $this->get_var('md')!=""?$this->get_var('md'):$this->get_var('mode');
	$mode = $this->get_var('md')!=""?$this->get_var('md'):'';//$this->get_var('mode');
	
	if($this->get_var('mode')=='edit_resep')
	{
		if(isset($_SESSION['sessPatient']) && !empty($_SESSION['sessPatient']))
		{			
			$hcid = $_SESSION['sessPatient'][0]['hcid'];
			$ifirm_id = $_SESSION['sessPatient'][0]['ifirm_id'];
		}
		elseif(isset($_SESSION['sessEmployee']) && !empty($_SESSION['sessEmployee']))
		{			
			$hcid = $_SESSION['sessEmployee'][0]['hcid'];
			$ifirm_id = $_SESSION['sessEmployee'][0]['ifirm_id'];			
		}
	}
	else
	{
		$hcid = $this->get_var('hcid');
		$ifirm_id = $this->get_var('firm_id');
	}
	
	
	$keystroke = $this->getInfoMachineKeys();	
	
  	$tpl->assign(array(
		'1'	=> $keystroke."+1",
		'2'	=> $keystroke."+2",
		'3'	=> $keystroke."+3",
		'4'	=> $keystroke."+4",
		'5'	=> $keystroke."+5",
		'6'	=> $keystroke."+6",
		'7'	=> $keystroke."+7",
		'9'	=> $keystroke."+9",		
  		'ONE' => '',
		'CDEPT' => $dept,
		'vtemp_kode_gk' => $this->get_var('kode_otoritas_d'),
		'kode_trans'	=>	$this->get_var('kode_trans'),
		'vkode_trans_daily'	=>	$this->get_var('kode_trans_daily'),
		'mod'				=>	$this->get_var('mod'),
		'cmd'				=>	$this->get_var('cmd'),
		'act'				=>	$this->get_var('act'),
		'vtipe_rawat'		=>	$tipe_rawat,
		'c1'				=>	$c1,
		'c2'				=>	$c2,
		'c3'				=>	$c3,
		'c4'				=>	$c4,
		'vtanggal'			=>	$this->get_var('tanggal', date('d-m-Y')),
		'vno_resep'			=>	$this->get_var('no_resep'),
		'vno_reg'			=>	$this->get_var('no_reg'),
		'vnama_pasien'		=>	$this->get_var('nama_pasien'),
		'vtgl_resep'		=>	$this->get_var('tgl_resep', date('d-m-Y')),
		'vjml_lbr_resep'	=>	$this->get_var('jml_lbr_resep', 1),
		'vnorm'				=>	$this->get_var('norm'),
		'vasal'				=>	$vasalPasien,
		'vtemp_asal_pasien'	=>	$this->get_var('temp_asal_pasien', $vtemp_asalPasien),
		'vtemptipepasien'	=>	$this->get_var('temp_tipe_pasien', $vtemp_asalPasien),
		'vtipepasien'		=>	$vtipepasien,
		'vdept'				=>	$this->get_var('dept'),
		'vpenjamin'			=>	$this->get_var('penjamin'),
		'vdr_luar'			=>	$this->get_var('dr_luar'),
		'vdr_id'			=>	$this->get_var('dr_id'),
		'noneKaryawan'		=>	$nonekaryawan,
		'readNamaPasien'	=>	($tipe_rawat=='ip'||$tipe_rawat=='op')?'readonly':'',
		'vno_telp'			=>	$this->get_var('no_telp'),
		'readTelp'			=>	($tipe_rawat=='ip'||$tipe_rawat=='op')?'readonly':'',
		//'vresep'			=>	$this->get_var('resep' , $base->getLang('Resep pasien [Alt+z]')),
		'vresep'			=>	$this->get_var('resep' , $base->getLang('Resep pasien ['.$keystroke.'+9]')),
		
		# TOTAL PERHITUNGAN
		'vembalase'			=>	$this->get_var('embalase'),
		'vbiaya_lain'		=>	$this->get_var('biaya_lain'),
		'vtotal'			=>	$this->get_var('total'),
		'vtotal_dijamin'	=>	$this->get_var('total_dijamin'),
		'vtotr'				=>	$this->get_var('totr'),
		'vtotal_potongan'	=>	$this->get_var('total_potongan'),		
		'vtotal_setelah_potongan'	=>	$this->get_var('total_setelah_potongan'),
		'vtotal_nett'		=>	$this->get_var('total_nett'),
		
		'getDataReg'		=>	$getDataReg,
		'getDataEmp'		=> $getDataEmp,
		'onLoad'			=>	$onLoad,
		
		# INPUTAN OBAT		
		'cRacikan'			=>	$cRacikan,
		'ikode_brg'			=>	$this->get_var('kode_brg'),
		'ijumlah'			=>	$this->get_var('jumlah'),
		'cbsat'				=>	$cbsat,
		'iharga_jual'		=>	$this->get_var('harga_jual'),
		'idisc'				=>	$this->get_var('disc'),
		'cbsigna'			=>	$cbsigna,
		'cbsigna+'			=>	$cbsignaPlus,
		'cbdosis'			=>	$cbdosis,
		'cbperingatan'		=>	$cbperingatan,
		'ijaminan'			=>	$this->get_var('jaminan'),
		'iasal_items'		=>	$this->get_var('asal_items'),
		'istok'				=>	$this->get_var('stok'),
		'sid'				=>	MYSID,
  		'vmd'				=> $mode,
  		'vkode_trans'		=> $this->get_var('kode'),
  		'vgltid'			=> $this->get_var('gltid'),
  		'vfirmid'			=> $ifirm_id,
  		'vhcid'			=> $hcid,
  		'vodid'		=> $this->get_var('odid'),
  		'vpid'		=> $this->get_var('pid'),
  		'close'		=> $base->getLang('Tutup'),
	));
  }
  
  function _static_transaksi_apotek($base, &$tpl)
  {
	$keystroke = $this->getInfoMachineKeys();	
	$cancel_resep = '';
	if($this->get_var('mode')=='edit_resep' || $this->get_var('md')=='edit_resep')
	{
		$cancel_resep = '<input name="bCancel" id="bCancel" type="button" value="Hapus Resep '.$keystroke.'+0">';
	}
	
  	$tpl->assign(array(
		'VCANCEL'		=> $cancel_resep,
		'title'			=>	$base->getLang('Input Resep Pasien'),
		'Tipe Rawat'	=>	$base->getLang('Tipe Rawat'),
		'Tgl Trans'		=>	$base->getLang('Tgl. Trans'),
		'Nomor Resep'	=>	$base->getLang('No. Resep'),
		'No. Reg'		=>	$base->getLang('No. Reg'),
		'Nama Pasien'	=>	$base->getLang('Nama Pasien'),
		'Tgl Resep'		=>	$base->getLang('Tgl Resep'),
		'Jml Lembar Resep'	=>	$base->getLang('Jml Lembar Resep'),
		'No. RM'			=>	$base->getLang('No. RM'),
		'Asal Pasien'		=>	$base->getLang('Asal Pasien'),
		'Daftar Karyawan'	=>	$base->getLang('Pegawai ['.$keystroke.'+8]'),
		'Tipe Pasien'	=>	$base->getLang('Tipe Pasien'),
		'Departemen'	=>	$base->getLang('Departemen'),
		'Penjamin'		=>	$base->getLang('Penjamin'),
		'Nama Dokter'	=>	$base->getLang('Nama Dokter'),
		'Nama Obat'		=>	$base->getLang('Nama Obat'),
		'Jml'			=>	$base->getLang('Jml'),
		'Satuan'		=>	$base->getLang('Satuan'),
		'Harga Jual'	=>	$base->getLang('Harga Jual'),
		'Sub Total'		=>	$base->getLang('Sub Total'),
		'Signa'			=>	$base->getLang('Signa'),
		'Signa Tambahan'	=>	$base->getLang('Signa Tambahan'),
		'Dosis'			=>	$base->getLang('Dosis'),
		'Peringatan'	=>	$base->getLang('Peringatan'),
		'Jaminan'		=>	$base->getLang('Jaminan'),
		'Asal Items'	=>	$base->getLang('Asal Items'),
		'Stok Available'	=>	$base->getLang('Stok Available'),
		'Total Embalase'	=>	$base->getLang('Total Embalase'),
		'Biaya Lain'	=>	$base->getLang('Biaya Lain'),
		'Total'			=>	$base->getLang('Total'),
		'Total Jaminan'	=>	$base->getLang('Total Jaminan'),
		'Total Disc'	=>	$base->getLang('Total Disc'),
		'Total Setelah Disc'	=>	$base->getLang('Total Setelah Disc'),
		'T O T A L B A Y A R'	=>	$base->getLang('T O T A L &nbsp;&nbsp; B A Y A R'),
		'SIMPAN'		=>	$base->getLang('SIMPAN'),
		'BATAL'			=>	$base->getLang('BATAL'),
		'Racikan'		=>	$base->getLang('Racikan'),
		'Ya'			=>	$base->getLang('Ya'),
		'Kode Item'		=>	$base->getLang('Kode Item'),
		'Jumlah'		=>	$base->getLang('Jumlah'),
		'INPUT'			=>	$base->getLang('INPUT'),
		'No. Telp'		=>	$base->getLang('No. Telp'),
		'Pilih pasien dahulu'	=>	$base->getLang('Pilih pasien dahulu'),
		'SID'	=>	MYSID,
		'tambah obat' => $base->getLang('Tambah Obat'),
		'tambah obat racikan' => $base->getLang('Tambah R/ Obat dan Header Racikan'),
		'hapus item' => $base->getLang('Cancel Item'),
		'pilih item delete' => $base->getLang('Tolong, pilih item yang akan di delete!!!'),
		'tambah dosis' => $base->getLang('Ambil dosis'),
		'dijamin' => $base->getLang('Di Jamin'),
		'Tuslah' => $base->getLang('Tuslah'),
		'save data' => $base->getLang('Simpan transaksi ini ?'),
		'vkode_gk' => $this->get_var('kode_gk'),
		'cancel resep' => $base->getLang('Yakin akan menghapus transaksi ini ?'),
		'pilih pasien' => $base->getLang('Pilih Pasien'),
		'pilih obat' => $base->getLang('Pilih Obat'),
		'Resep Baru' => $base->getLang('Resep Baru'),
	));
	
	return $tpl;
  } 
  
  function sub_autoRefreshResep_old($base)
  {
  	$tpl = $base->_get_tpl('one_var.html');
	
	$sql = "select COUNT(a.odid) from ops_diagnosa a 
			where (a.status_resep='f' and a.is_check_resep='f') and a.resep is not null 
				  --and date(a.diag_date)=date(now())";
	$count_resep = $base->dbGetOne($sql);
	if($count_resep>0) {
		$one = '<script type="text/javascript">
				function blinkColor()
				{
				  document.getElementById("blink").style.background="red"
				  setTimeout("setblinkColor()",500)
				}
				function setblinkColor()
				{
				  document.getElementById("blink").style.background="green"
				  setTimeout("blinkColor()",500)
				}
				
				$(function() { 
					blinkColor(); 
				});
				</script>';
		$one .= '<table id="blink" style="color:#fff;" align="right">
				<tr>
					<td>'.$base->getLang('Ada resep baru, tekan [Alt+Z] untuk menampilkan halaman resep.').'</td>
				</tr>
				</table>';
	} else $one = '';
	$tpl->assign('ONE', $one);
	$this->tpl = $tpl;
  }
  
  function sub_autoRefreshResep($base)
  {
  	$tpl = $base->_get_tpl('one_var.html');
	
	$keystroke = $this->getInfoMachineKeys();
	
	$sql = "select COUNT(a.odid) from ops_diagnosa a 
			where (a.status_resep='f' and a.is_check_resep='f') and a.resep is not null 
				  --and date(a.diag_date)=date(now())";
	$count_resep = $base->dbGetOne($sql);
	if($count_resep>0) { 
		//$one .= '<blink>'.$base->getLang('Ada resep baru, tekan [Alt+Z] untuk menampilkan halaman resep.').'</blink>';
		$one .= '&nbsp;&nbsp;&nbsp;<img id="img_resep" src="images/icons/books-024.png" title="'.$base->getLang('Ada resep baru, tekan ['.$keystroke.'+9] untuk menampilkan halaman resep.').'"></img>';
	} else $one = '';
	echo $one;
	die;	
  }
  
  function sub_newDailyDose($base)/*{{{*/
  {
	$keystroke = $this->getInfoMachineKeys();
	
	$sql = "SELECT COUNT(no_resep) FROM transaksi_daily a
			JOIN transaksi_daily_d b ON (a.kode_trans=b.kode_trans)
			JOIN regpatient c ON (a.noreg_new=c.no_reg)
			JOIN mst_barang d ON (b.kode_brg=d.kode_brg) 
			WHERE c.is_discharged='f' AND is_template IS FALSE";
	$dosis = $base->dbGetOne($sql);
	if($dosis>0)
	{			
		//$one .= '<blink>'.$base->getLang('Ada Dosis Harian, tekan [Alt+x] untuk menampilkan halaman daily dosis.').'</blink>';
		$one .= '&nbsp;&nbsp;&nbsp;<img id="img_dose" src="images/icons/pill-024.png" title="'.$base->getLang('Ada Dosis Harian, tekan ['.$keystroke.'+3] untuk menampilkan halaman daily dosis.').'"></img>';
	} else $one = '';
	echo $one;
	die;
  }/*}}}*/

  
  function sub_autoRefreshTemplate($base) /*{{{*/
  {
  	$tpl = $base->_get_tpl('one_var.html');
	
	$keystroke = $this->getInfoMachineKeys();
	
	$sql = "SELECT COUNT(no_resep) FROM transaksi_daily a
			JOIN transaksi_daily_d b ON (a.kode_trans=b.kode_trans)
			JOIN regpatient c ON (a.noreg_new=c.no_reg)
			JOIN mst_barang d ON (b.kode_brg=d.kode_brg) 
			WHERE c.is_discharged='f' AND is_template IS TRUE";
	$count_resep = $base->dbGetOne($sql);
	if($count_resep>0) { 
		//$one .= '<blink>'.$base->getLang('Ada resep baru, tekan [Alt+Z] untuk menampilkan halaman resep.').'</blink>';
		$one .= '&nbsp;&nbsp;&nbsp;<img id="img_template" src="images/icons/template_doctor.jpg" title="'.$base->getLang('Ada template obat baru, tekan [F12] untuk menampilkan halaman template.').'"></img>';
	} else $one = '';
	echo $one;
	die;	
  }/*}}}*/
  
  function getInfoMachineKeys()
  {
	//$keystroke = 'ALT';  
	if (stripos($_SERVER['HTTP_USER_AGENT'], 'win') !== FALSE)
	{
		$keystroke = 'ALT';
	}	
	else
	{
		$keystroke = 'CTRL';
	}
	
	return $keystroke;
  }
  
  function sub_tester($base)
  {
  	$tpl = $base->_get_tpl('tester.html');
  	$this->tpl = $tpl;
  }
  
  function sub_chooseRegPatient($base)
  {
  	$tpl = $base->_get_tpl('transaksi_farmasi_regpatient_list.html');
	$tpl->defineDynamicBlock('row');
	$dolist = $this->get_var('dolist');
	$ada = $this->get_var('ada');
	$tipe_rawat = $this->get_var('tipe_rawat');
	$today = date('Y-m-d');
	$dp = new dateparse;
	
	if($tipe_rawat=='ip') {
			$c1 = 'checked';
			$c2 = '';
			$c3 = '';
			$c4 = '';
	} elseif($tipe_rawat=='op') {
			$c1 = '';
			$c2 = 'checked';
			$c3 = '';
			$c4 = '';
	} elseif($tipe_rawat=='otc') {
			$c1 = '';
			$c2 = '';
			$c3 = 'checked';
			$c4 = '';
	} elseif($tipe_rawat=='all') {
			$c1 = '';
			$c2 = '';
			$c3 = '';
			$c4 = 'checked';
	} else {
			$c1 = '';
			$c2 = '';
			$c3 = '';
			$c4 = '';			
	}
	
	if($dolist) {
		$ada = 'iya';
		$tipe_rawat = $this->get_var('tipe_rawat');
		$norm = $this->get_var('norm');
		$no_reg = $this->get_var('no_reg');
		$name_real = $this->get_var('name_real');
		$reg_date = $this->get_var('reg_date');		
		$addSql = "";
		
		if($tipe_rawat=='ip') {
			//$addSql .= " AND a.pid<>0";
			$addSql .= " AND a.pid<>0 AND a.is_discharged=false AND a.is_inpatient='t'"; 
			$c1 = 'checked';
			$c2 = '';
			$c3 = '';
			$c4 = '';
		} elseif($tipe_rawat=='op') {
			$addSql .= " AND a.pid<>0 AND a.reg_date='$today' AND a.is_inpatient='f' "; 
			$c1 = '';
			$c2 = 'checked';
			$c3 = '';
			$c4 = '';
		} elseif($tipe_rawat=='otc') {
			$addSql .= " AND a.is_discharged=false AND a.pid=0";
			$c1 = '';
			$c2 = '';
			$c3 = 'checked';
			$c4 = '';
		} elseif($tipe_rawat=='all') {
			$addSql .= " AND a.is_discharged=true";
			$c1 = '';
			$c2 = '';
			$c3 = '';
			$c4 = 'checked';
		} else {
			$addSql .= " AND a.is_discharged=false";
			$c1 = '';
			$c2 = '';
			$c3 = '';
			$c4 = '';			
		}
	
	
		$addSql .= (empty($norm))?"":" AND a.pid='{$norm}'";
		$addSql .= (empty($no_reg))?"":" AND a.no_reg='{$no_reg}'";
		$addSql .= (empty($name_real))?"":" AND UPPER (b.name_real) LIKE '%".strtoupper($name_real)."%'";
		$addSql .= (empty($reg_date))?"":" AND DATE(b.date_birth) = DATE('{$reg_date}')";		
		
		$sql = "SELECT a.pid, a.no_reg, b.date_birth, b.name_real, b.addr_str, b.sex, c.name_short, a.is_inpatient, a.current_bed_nr as hbid 
						, b.ph_nr1, a.ifirm_id, a.doctor_id as dr_id, a.reg_date,a.regpid,c.did 
				FROM regpatient a, person b, department c 
				WHERE a.pid=b.pid AND c.did=a.current_dept_nr 
					$addSql 
				ORDER BY b.name_real,a.reg_date DESC";
		#echo '<pre>'.$sql.'</pre>';
		$p = new TeraNavbar($base,'row');		
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$l = "";
		$links = $p->getlinks("all", "on");
		for ($y = 0; $y < count($links); $y++)
			$l .= $links[$y] . "&nbsp;&nbsp;";
		$tpl->assign('PREVNEXT',$l);
		
		$row = $this->get_var('row',0);
		$no = ($row*$base->kcfg['maxnum']) + 1;
		if(!$rs->EOF) while(!$rs->EOF) {
			if($rs->fields['is_inpatient']=='t') {
				$sqd = "SELECT class_name || ' ' || bed_prefix FROM vhotel_bed WHERE hbid=".$rs->fields['hbid'];				
				$vdept = $base->dbGetOne($sqd);
				$hcid = $base->dbGetOne("SELECT hcid FROM vhotel_bed WHERE hbid=".$rs->fields['hbid']);
				$asal = $base->getLang('Rawat Inap');
				$gudang = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_name='gudang_ip'");
			} else {
				$gudang = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_name='gudang_op'");
				$hcid = 0; // karena rawat jalan
				//$hcid = $base->dbGetOne("SELECT hcid FROM vhotel_bed WHERE hbid=".$rs->fields['hbid']);
				$vdept = $rs->fields['name_short'];
				$asal = $base->getLang('Rawat Jalan');
			}
			
			if($rs->fields['ifirm_id']==0 || $rs->fields['ifirm_id']=='') 
			{
				$tipe = 'PASIEN UMUM';
				$ifirm_name = '';
			}
			else {
				$tipe = 'PASIEN PERUSAHAAN';
				$ifirm_name = $this->get_firm_name($base,$rs->fields['ifirm_id']);
			}
			
			$dr_luar = $this->_get_doctor_name($base, $rs->fields['dr_id']);
			
			$tpl->assignDynamic('row', array(
				'selected'	=>	$no==1?' selected="1"' : '',
				'vno'		=>	$no++,
				'vnorm'		=>	$this->get_medical_record_id($rs->fields['pid']),
				'vno_reg'	=>	$rs->fields['no_reg'],
				'vno_telp'	=>	$rs->fields['ph_nr1'],
				'vasal'		=>	$asal,
				'vtipe'		=>	$tipe,
				'vpenjamin'	=>	$ifirm_name,
				'vdr_id'	=>	$rs->fields['dr_id'],
				'vdr_luar'	=>	$dr_luar,
				'vtgllahir'	=>	$dp->dbtstamp2string($rs->fields['date_birth']),
				'vdept'		=>	$vdept,
				'vnamapasien'	=>	$rs->fields['name_real'],
				'valamat'	=>	$this->_get_doctor_name($base,$rs->fields['dr_id']),
				'vsex'		=>	$rs->fields['sex']=='m'?'male':'female',
				'vregpid'	=>  $rs->fields['regpid'],
				'vifirmid' => $rs->fields['ifirm_id'],
				'vhcid' => $hcid,
				'vpid'	=> $rs->fields['pid'],
				'vgudang'	=> $gudang,
			));
			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		} else $tpl->assign('row', $base->getLang('Tidak ada data'));	
	} else $tpl->assign(array(
				'row'		=> $base->getLang('Tidak ada data'),
				'PREVNEXT'	=>	'',
			));
			
	$tpl->assign(array(
		'title'			=>	$base->getLang('Daftar Pasien Registrasi'),		
		'Tipe Rawat'	=>	$base->getLang('Tipe Rawat'),
		'No. RM'		=>	$base->getLang('No. RM'),
		'No. Reg'		=>	$base->getLang('No. Reg'),
		'Dept'			=>	$base->getLang('Departemen'),
		'Nama Pasien'	=>	$base->getLang('Nama Pasien'),
		'Tgl Lahir'		=>	$base->getLang('Tgl Lahir'),
		'CARI'			=>	$base->getLang('CARI'),
		'Alamat Pasien'	=>	$base->getLang('Nama Dokter'),
		'Karakter minimal 3 huruf'	=>	$base->getLang('Karakter minimal 3 huruf'),
		'ada'			=>	$ada,
		'mod'			=>	$this->get_var('mod'),
		'cmd'			=>	$this->get_var('cmd'),
		'c1'			=>	$c1,
		'c2'			=>	$c2,
		'c3'			=>	$c3,
		'c4'			=>	$c4,		
		'vnorm'			=>	$norm,
		'vno_reg'		=>	$no_reg,
		'vname_real'	=>	$name_real,
		'vreg_date'		=>	$reg_date,
		'sid'			=>	MYSID
	));
	
  	$this->tpl = $tpl;
  }
  
  function sub_chooseEmployee($base)
  {
  	$tpl = $base->_get_tpl('transaksi_farmasi_employee_list.html');
	$tpl->defineDynamicBlock('row');
	$dolist = $this->get_var('dolist');
	$ada = $this->get_var('ada');
	$dp = new dateparse;
	
	if($dolist) {
		$ada = 'iya';
		$name_real = $this->get_var('name_real');
		$addSql .= (empty($name_real))?"":" AND UPPER(b.name_real) LIKE '%".strtoupper($name_real)."%'";
		
		$sql = "SELECT b.pid, b.date_birth, b.name_real, b.addr_str, b.sex, b.ph_nr1 
				FROM person b
				WHERE b.pid<0 $addSql 
				ORDER BY UPPER(b.name_real)";
		#echo '<pre>'.$sql.'</pre>';
		$p = new TeraNavbar($base,'row');
		#$p->show_page_num = false;		
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],15);
		$l = "";
		$links = $p->getlinks("all", "on");
		for ($y = 0; $y < count($links); $y++)
			$l .= $links[$y] . "&nbsp;&nbsp;";
		$tpl->assign('PREVNEXT',$l);
		
		$row = $this->get_var('row',0);
		$no = ($row*$base->kcfg['maxnum']) + 1;
		if(!$rs->EOF) while(!$rs->EOF) {
			$tpl->assignDynamic('row', array(
				'selected'		=>	$no==1?' selected="1"' : '',
				'vno'			=>	$no++,
				'vnamapasien'	=>	$rs->fields['name_real'],
				'vsex'			=>	$rs->fields['sex']=='m'?'male':'female',
				'vno_telp'		=>	$rs->fields['ph_nr1'],
			));
			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		} else $tpl->assign('row', $base->getLang('Tidak ada data'));		
	} else $tpl->assign(array(
				'row'		=> $base->getLang('Tidak ada data'),
				'PREVNEXT'	=>	'',
			));
			
	$tpl->assign(array(
		'title'			=>	$base->getLang('Daftar Karyawan'),		
		'No. RM'		=>	$base->getLang('No. RM'),
		'Nama Karyawan'	=>	$base->getLang('Nama Karyawan'),
		'Tgl Lahir'		=>	$base->getLang('Tgl Lahir'),
		'CARI'			=>	$base->getLang('CARI'),
		'Alamat Pasien'	=>	$base->getLang('Alamat Pasien'),
		'mod'			=>	$this->get_var('mod'),
		'cmd'			=>	$this->get_var('cmd'),
		'vnorm'			=>	$norm,
		'ada'			=>	$ada,
		'vname_real'	=>	$name_real,
		'sid'			=>	MYSID
	));
	
  	$this->tpl = $tpl;
  }
  
  function sub_chooseDoctor($base)
  {
  	$tpl = $base->_get_tpl('transaksi_farmasi_doctor_list.html');
	$tpl->defineDynamicBlock('row');
	$dolist = $this->get_var('dolist');
	$ada = $this->get_var('ada');
	$dp = new dateparse;
	
	if($dolist) {
		$ada = 'iya';
		$name_real = $this->get_var('name_real');
		$addSql .= (empty($name_real))?"":" AND UPPER(nama) LIKE '%".strtoupper($name_real)."%'";
		
		$sql = "Select * from list_dokter where is_dead='f' $addSql ORDER BY UPPER(nama)";
		#echo '<pre>'.$sql.'</pre>';
		$p = new TeraNavbar($base,'row');
		#$p->show_page_num = false;		
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$l = "";
		$links = $p->getlinks("all", "on");
		for ($y = 0; $y < count($links); $y++)
			$l .= $links[$y] . "&nbsp;&nbsp;";
		$tpl->assign('PREVNEXT',$l);
		
		$row = $this->get_var('row',0);
		$no = ($row*$base->kcfg['maxnum']) + 1;
		if(!$rs->EOF) while(!$rs->EOF) {
			$tpl->assignDynamic('row', array(
				'selected'		=>	$no==1?' selected="1"' : '',
				'vno'			=>	$no++,
				'vdr_id'		=>	$rs->fields['pid'],
				'vnamapasien'	=>	$rs->fields['nama'],
			));
			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		} else $tpl->assign('row', $base->getLang('Tidak ada data'));		
	} else $tpl->assign(array(
				'row'		=> '',
				'PREVNEXT'	=>	'',
			));
			
	$tpl->assign(array(
		'title'			=>	$base->getLang('Daftar Dokter'),		
		'No. RM'		=>	$base->getLang('No. RM'),
		'Nama Dokter'	=>	$base->getLang('Nama Dokter'),
		'Tgl Lahir'		=>	$base->getLang('Tgl Lahir'),
		'CARI'			=>	$base->getLang('CARI'),
		'Alamat Pasien'	=>	$base->getLang('Alamat Pasien'),
		'mod'			=>	$this->get_var('mod'),
		'cmd'			=>	$this->get_var('cmd'),
		'vnorm'			=>	$norm,
		'vname_real'	=>	$name_real,
		'ada'			=>	$ada,
		'sid'			=>	MYSID		
	));
	
  	$this->tpl = $tpl;
  }
  
  function sub_chooseMedicine($base)
  {
  	//$base->db->debug =true;
		$tpl = $base->_get_tpl('transaksi_farmasi_medicine_list.html');
		$tpl->defineDynamicBlock('row');
		$dolist = $this->get_var('dolist');
		$nama_item = $this->get_var('nama_item');
		$nama_racikan = $this->get_var('nama_racikan');
		$ada = $this->get_var('ada');
		$rid = $this->get_var('rid');
		$realid = $this->get_var('realid');		
		$racik = $this->get_var('racik');		
		$parentId = $this->get_var('parentid');
		$asal = strtolower($this->get_var('asal'));
		$jamin = $this->get_var('jamin');
		$tuslah = $this->get_var('tuslah');
		$tanggal = date('Y-m-d');
		$dept = $this->get_var('dept');
		$firm_id = $this->get_var('firm_id');
		$hcid = $this->get_var('hcid');
		
		if($this->get_var('mode')=='edit_resep' && $this->get_var('md')=='edit_resep')
		{		
			$kode_trans = $this->get_var('kode');
			
			// check dulu apa sudah di confirmed bill ?
			$r = $base->dbGetOne("SELECT kode_trans_d FROM transaksi_d WHERE kode_trans=$kode_trans");
			
			$bill_id = ($r!='')?$r:0;
			
			$is_confirmed = $base->dbGetOne("SELECT bpid FROM bill_patient_row WHERE bill_id=$bill_id");		
			if($is_confirmed!='')
			{
				//$url = $_SERVER['HTTP_REFERER'];				 
				/*$tpl->assign('ONE','<script>alert(\'You Cannot Delete Confirmed Bill\');window.location.replace(\'?mod=resep_pasien&cmd=transaksi_apotek&info=clear&'.MYSID.'\');</script>');				*/
				echo '<script>alert(\'You Cannot Add Item Confirmed Bill\');window.close();</script>';
				die;
			}
		}
		
		
		if($dolist=='t') 
		{	
			$addsql = '';
			if(($asal=='rawat inap' || $asal=='rawat jalan') AND $firm_id!=0)
			{				
				$fgid = $base->dbGetOne("SELECT fgid FROM insurance_firm WHERE ifirm_id=$firm_id");
				$addsql = ",(SELECT selling FROM mst_harga_perusahaan dd WHERE (dd.kode_brg=a.kode_brg AND dd.fgid=$fgid AND dd.hcid=$hcid) LIMIT 1) AS harga_khusus";
			}

			// harga standar
			/*$sql = "SELECT a.kode_brg, c.nama_brg, a.kode_satuan , d.selling as harga , 
							SUM(a.vol*b.isikecil) AS volume_sisa 
					FROM gl_transdetail a
					JOIN barang_satuan b ON (a.kode_brg=b.kode_brg)
					JOIN mst_barang c ON (c.kode_brg=a.kode_brg  AND a.kode_satuan=b.kode_satuan)
					JOIN mst_harga_perusahaan d ON (a.kode_brg=d.kode_brg AND d.fgid=1 AND d.hcid=0)
						WHERE a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL
								AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL AND c.kode_brg=a.kode_brg
								AND a.kode_brg=b.kode_brg AND a.kode_satuan=b.kode_satuan
								AND (UPPER(c.kode_brg) LIKE '%".strtoupper($nama_item)."%' OR UPPER(c.nama_brg) LIKE '%".strtoupper($nama_item)."%') 
								AND a.kode_gk=".$dept." AND DATE(a.reff_date) > '$tanggal'
								AND DATE(a.trans_date) <= '$tanggal'
						GROUP BY a.kode_brg, c.nama_brg, a.kode_satuan,d.selling
						HAVING SUM(a.vol*b.isikecil) <> 0
						ORDER BY a.kode_brg";*/
			$sql = "SELECT a.*
				,(SELECT selling FROM mst_harga_perusahaan dd WHERE (rtrim(dd.kode_brg)=trim(a.kode_brg) AND dd.fgid=1 AND dd.hcid=0) LIMIT 1) AS harga_std
				,ltrim(get_satuan_custom(a.kode_brg)) AS allsatuan
				$addsql
				FROM
				(
				   SELECT a.kode_brg, c.nama_brg, c.kode_satuan,SUM(a.vol*b.isikecil) AS volume_sisa 
					FROM gl_transdetail a
					JOIN barang_satuan b ON (a.kode_brg=b.kode_brg AND a.kode_satuan=b.kode_satuan)
					JOIN mst_barang c ON (c.kode_brg=a.kode_brg)-- AND c.kode_satuan=a.kode_satuan)
					JOIN mst_golongan d ON (c.kode_golbrg=d.kode_golongan)
					JOIN mst_kel_brg e ON (c.kel_brg=e.kel_brg AND e.coa_inv=a.coaid)
					WHERE a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL
					AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL AND c.kode_brg=a.kode_brg
					AND a.kode_brg=b.kode_brg AND a.kode_satuan=b.kode_satuan
								AND (UPPER(c.kode_brg) LIKE '%".strtoupper($nama_item)."%' OR UPPER(c.nama_brg) LIKE '%".strtoupper($nama_item)."%') 
								AND a.kode_gk=$dept AND DATE(a.reff_date) > '$tanggal'
								AND DATE(a.trans_date) <= '$tanggal' AND d.is_log IS NOT TRUE
						GROUP BY a.kode_brg, c.nama_brg, c.kode_satuan --,d.selling, e.selling
						HAVING SUM(a.vol*b.isikecil) <> 0
						ORDER BY a.kode_brg,c.nama_brg
) a";
			#echo "<pre>".$sql."</pre>";
						
			$p = new TeraNavbar($base,'row');		
			$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
			$l = "";
			$links = $p->getlinks("all", "on");
			for ($y = 0; $y < count($links); $y++)
				$l .= $links[$y] . "&nbsp;&nbsp;";
			$tpl->assign('PREVNEXT',$l);
			
			$row = $this->get_var('row',0);
			$no = ($row*$base->kcfg['maxnum']) + 1;
			if(!$rs->EOF) while(!$rs->EOF) 
			{
				$ada = 'iya';
				
				$harga = $this->format_money($base,$rs->fields['harga_std']);				
				#if($asal=='rawat inap' AND $firm_id!=0)
				if(($asal=='rawat inap' || $asal=='rawat jalan') && $firm_id!=0)
				{
					$harga_prsh = $this->format_money($base,$rs->fields['harga_khusus']);
				}
				
				/*$s = "SELECT DISTINCT kode_brg,trim(kode_satuan) as kode_satuan,isikecil FROM barang_satuan WHERE kode_brg='".$rs->fields['kode_brg']."'";
				$r = $base->dbQuery($s);
				
				$satuan = array();
				while(!$r->EOF)
				{
					/*$satuan[$r->fields['kode_brg']][] = array(
															$r->fields['kode_satuan'] => $r->fields['isikecil']
														);/
					$satuan[$r->fields['kode_satuan']][] = $r->fields['isikecil'];
					$r->moveNext();
				}*/
				
				$satuan = explode(' ',$rs->fields['allsatuan']);
				
				$sat = array();
				for($i=0;$i<count($satuan);$i++)
				{
				   $data = explode(':', $satuan[$i]);
				   $sat[$data[0]][] = $data[1];
				}
				
				$kode_satuan = json_encode($sat);
				
				$tpl->assignDynamic('row', array(
					'selected'		=>	$no==1?' selected="1"' : '',
					'vno'			=>	$no++,
					'kode_brg'		=>	$rs->fields['kode_brg'],
					'vitem'			=>	$rs->fields['kode_brg'].'-'.$rs->fields['nama_brg'],
					'vstok'			=>	$rs->fields['volume_sisa'],
					'sat'			=>	$rs->fields['kode_satuan'],
					'harga'			=>	$harga,
					'harga_prsh'	=> 	$harga_prsh,
					'stok_akhir'	=>	$rs->fields['stok_akhir'],
					'reff_date'	=>	$rs->fields['reff_date'],
					'kode_satuan' => $kode_satuan,
				));
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			} else 
				$tpl->assign(array(
					'row'	=>	$base->getLang('Tidak ada data'),
					'PREVNEXT'	=>	'',
				));
		} else {
			$tpl->assign(array(
				'row'	=>	$base->getLang('Tidak ada data'),
				'PREVNEXT'	=>	'',
			));
		}
	
		//$r = explode('-',$rid);
		//$new_rid = "$r[0]-$r[1]";	
		//$rid = $new_rid.'-'.($r[2]+1);	
		
		$tpl->assign(array(
			'title'		=>	$base->getLang('Cari Data Obat'),
			'Cari Item'	=>	$base->getLang('Cari Item'),
			'RACIKAN'	=>	$base->getLang('RACIKAN'),
			'CARI'		=>	$base->getLang('CARI'),			
			'Nama Item'	=>	$base->getLang('Nama Item'),
			'Stok Available' =>	$base->getLang('Stok Available'),
			'Jumlah'	=>	$base->getLang('Jumlah'),
			'Satuan'	=>	$base->getLang('Satuan'),
			'Harga'		=>	$base->getLang('Harga'),
			'Harga2'	=>	$base->getLang('Harga Penjamin'),
			'Disc'		=>	$base->getLang('Disc'),
			'Tuslah/Embalase'	=>	$base->getLang('Tuslah/Embalase'),
			'Signa'	=>	$base->getLang('Signa'),
			'Signa Tambahan' =>	$base->getLang('Signa Tambahan'),
			'Dosis'			=>	$base->getLang('Dosis'),
			'Peringatan'	=>	$base->getLang('Peringatan'),
			'Jaminan'		=>	$base->getLang('Jaminan'),
			'Karakter minimal 3 huruf'	=>	$base->getLang('Karakter minimal 3 huruf'),		
			'mod'	=>	$this->get_var('mod'),
			'cmd'	=>	$this->get_var('cmd'),
			'vnama_item' =>	$nama_item,
			'vnama_racikan'	=>	$nama_racikan,
			'ada'	=>	$ada,
			'rid'	=>	$rid,
			'realid'	=>	$realid,
			'asal'	=>	$asal,
			'jamin' =>	$jamin,		
			'racik'	=>	$racik,
			'parentid' 	=> $parentId,
			'sid'			=>	MYSID,
			'SID'			=>	MYSID,
			'tuslah' => $tuslah,
			'dept' => $dept,
			'Departemen' => $base->getLang('Departemen'),
			'mode' => $this->get_var('mode'),
			'vkode_trans' => $this->get_var('kode'),
			'vkode_trans_daily' => $this->get_var('kode_trans_daily'),
			'vgltid' => $this->get_var('gltid'),
			'vifirmid' => $this->get_var('firm_id'),
			'vhcid' => $this->get_var('hcid'),
			'rawat inap' => $base->getLang('rawat inap'),
			'rawat jalan' => $base->getLang('rawat jalan'),
		));	
  	$this->tpl = $tpl;
  }
  
  function sub_chooseDailyDose($base)
  {
  	#$base->db->debug =true;
	$tpl = $base->_get_tpl('transaksi_farmasi_daily_dose_list.html');
	$tpl->defineDynamicBlock('row');
	//$no_reg = $this->get_var('no_reg');
	
	$start_date = $this->get_var('start_date',date('d-m-Y'));
	$end_date = $this->get_var('end_date',date('d-m-Y'));
	$norek = $this->get_var('norek');
	$nama_dr = $this->get_var('nama_dokter');
	$nama_pasien = $this->get_var('nama_pasien');
	$no_resep = $this->get_var('no_resep');	
	
	if($this->get_var('dolist')=='t')
	{
		$addsql = '';
		if($start_date!='' && $end_date!='')
		{
			$addsql .= " AND DATE(a.tanggal) BETWEEN '$start_date' AND '$end_date'";
		}
		
		if($norek!='')
		{
			$addsql .= " AND c.regpid=$norek";
		}
		
		if($nama_dr!='')
		{
			$addsql .= " AND lower(e.name_real) LIKE '%$nama_dr%'";
		}
		
		if($nama_pasien!='')
		{
			$addsql .= " AND lower(a.nama_pasien) ILIKE '%$nama_pasien%'";
		}
		
		if($no_resep!='')
		{
			$addsql .= " AND a.no_resep LIKE '%$no_resep%'";
		}
	}

	$sql = "SELECT a.kode_trans,a.nama_pasien,a.tanggal,a.no_resep,c.regpid as noreg,f.class_name,f.room_location,
				e.ph_nr1,c.ifirm_id,e.name_real as dokter,c.no_reg,f.hcid,c.doctor_id as dr_id,c.current_bed_nr as hbid,g.name_short,c.is_inpatient
				--,(CASE WHEN sum(i.banyak)>=SUM(b.jumlah*b.banyak) THEN 'selesai' ELSE '' END) as status
				FROM transaksi_daily a
				JOIN transaksi_daily_d b ON (a.kode_trans=b.kode_trans)
				LEFT JOIN transaksi h ON (a.kode_trans=h.kode_trans_daily)
				LEFT JOIN transaksi_d i ON (h.kode_trans=i.kode_trans)
				JOIN regpatient c ON (a.noreg_new=c.no_reg)
				JOIN person e ON (a.kode_dr=e.pid AND is_doctor='t')
				JOIN vhotel_allbed f ON (c.current_bed_nr = f.hbid)
				LEFT JOIN department g ON (g.did=c.current_bed_nr)
				WHERE c.is_discharged='f' AND a.is_template IS FALSE $addsql
				GROUP By a.kode_trans,c.no_reg,a.nama_pasien,a.tanggal,a.no_resep,c.regpid,
				e.name_real,f.class_name,f.room_location,e.ph_nr1,c.ifirm_id,f.hcid,c.doctor_id,c.current_bed_nr,g.name_short,c.is_inpatient				
				ORDER BY a.tanggal";
		#echo $sql;
			$p = new TeraNavbar($base,'row');		
			//$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
			$rs = $p->Execute($sql,5,5);
			$l = "";
			$links = $p->getlinks("all", "on");
			for ($y = 0; $y < count($links); $y++)
				$l .= $links[$y] . "&nbsp;&nbsp;";
			$tpl->assign('PREVNEXT',$l);
			
			$row = $this->get_var('row',0);
			$no = ($row*$base->kcfg['maxnum']) + 1;
			if(!$rs->EOF) while(!$rs->EOF) {
				$ada = 'iya';
				if($rs->fields['is_inpatient']=='t') {
					$sqd = "SELECT class_name || ' ' || bed_prefix FROM vhotel_bed WHERE hbid=".$rs->fields['hbid'];
					$vdept = $base->dbGetOne($sqd);
					$asal = $base->getLang('Rawat Inap');
				} else {
					$vdept = $rs->fields['name_short'];
					$asal = $base->getLang('Rawat Jalan');
				}
				
				if($rs->fields['ifirm_id']==0 || $rs->fields['ifirm_id']=='')
				{ 
					$tipe = 'PASIEN UMUM';
					$ifirm_name = '';
				}
				else 
				{
					$tipe = 'PASIEN PERUSAHAAN';
					$ifirm_name = $this->get_firm_name($base,$rs->fields['ifirm_id']);
				}
				$dr_luar = $this->_get_doctor_name($base, $rs->fields['dr_id']);
				
				
				$tpl->assignDynamic('row', array(
					'selected'		=>	$no==1?' selected="1"' : '',
					'vno'			=>	$no++,
					'vtgl'		=>	date("Y-m-d",strtotime($rs->fields['tanggal'])),
					'vnoresep'		=>	$rs->fields['no_resep'],
					'vnorm'			=>	$this->get_medical_record_id($rs->fields['noreg']),
					'vno_reg'		=>	$rs->fields['no_reg'],
					'vnamapasien'	=>	$rs->fields['nama_pasien'],
					'vdokter'	=>	$rs->fields['dokter'],
					'vkelas'	=> $rs->fields['class_name'],
					'vkamar'	=> $rs->fields['room_location'],
					'vstatus'	=> $rs->fields['status'],
					'vno_telp'	=> $rs->fields['ph_nr1'],
					'vasal'		=>	$asal,
					'vtipe'		=>	$tipe,
					'vdept'		=>	$vdept,
					'vpenjamin'	=>	$ifirm_name,
					'vdr_id'	=>	$rs->fields['dr_id'],
					'vdr_luar'	=>	$dr_luar,
					'vregpid'	=>  $rs->fields['noreg'],
					'vfirmid'	=>  $rs->fields['ifirm_id'],
					'vhcid'	=>  $rs->fields['hcid'],
					'vkode_trans' => $rs->fields['kode_trans'],
					//'vstatus'	=> $rs->fields['status'],
					'vsigna'	=> $rs->fields['signa'],
					'vdosis'	=> $rs->fields['dosis'],
				));
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			} else 
				$tpl->assign(array(
					'row'	=>	$base->getLang('Tidak ada data'),
					'PREVNEXT'	=>	'',
			));		
	
	//$r = explode('-',$rid);
	//$new_rid = "$r[0]-$r[1]";	
	//$rid = $new_rid.'-'.($r[2]+1);	
		
		$tpl->assign(array(
			'title'		=>	$base->getLang('Daily Dose'),
			'PERIODE'	=> $base->getLang('<u>P</u>eriode Tanggal'),
			'NOREK'	=> $base->getLang('No. <u>R</u>ekam'),
			'NMDOKTER'	=> $base->getLang('Na<u>m</u>a Dokter'),
			'NMPASIEN'	=> $base->getLang('Nama Pa<u>s</u>ien'),
			'NORES'	=> $base->getLang('<u>N</u>o. Resep'),
			'Cari Item'		=>	$base->getLang('Cari Item'),
			'RACIKAN'		=>	$base->getLang('RACIKAN'),
			'CARI'			=>	$base->getLang('CARI'),			
			'Nama Item'			=>	$base->getLang('Nama Item'),
			'Stok Available'	=>	$base->getLang('Stok Available'),
			'Jumlah'		=>	$base->getLang('Jumlah'),
			'Satuan'		=>	$base->getLang('Satuan'),
			'Harga'			=>	$base->getLang('Harga'),
			'Disc'			=>	$base->getLang('Disc'),
			'Tuslah/Embalase'	=>	$base->getLang('Tuslah/Embalase'),
			'Signa'			=>	$base->getLang('Signa'),
			'Signa Tambahan'	=>	$base->getLang('Signa Tambahan'),
			'Dosis'			=>	$base->getLang('Dosis'),
			'Peringatan'	=>	$base->getLang('Peringatan'),
			'Jaminan'		=>	$base->getLang('Jaminan'),
			'Karakter minimal 3 huruf'	=>	$base->getLang('Karakter minimal 3 huruf'),		
			'mod'			=>	$this->get_var('mod'),
			'cmd'			=>	$this->get_var('cmd'),
			'vnama_item'	=>	$nama_item,
			'vnama_racikan'	=>	$nama_racikan,
			'ada'			=>	$ada,
			'rid'			=>	$rid,
			'asal'			=>	$asal,
			'jamin'			=>	$jamin,		
			'racik'			=>	$racik,
			'parentid' 	=> $parentId,
			'sid'			=>	MYSID,
			'SID'			=>	MYSID,
			'tuslah' => $tuslah,
			'dept' => $dept,
			'Departemen' => $base->getLang('Departemen'),
			'mode' => $this->get_var('mode'),
			'STOP' => $base->getLang('Stop'),
			'TODAY' => $base->getLang('Sudah Untuk Hari Ini'),
			'FINISH' => $base->getLang('Selesai'),
			'Ke Daftar Pasien' => $base->getLang('Ke Daftar Pasien'),
			'Ke Daftar Obat' => $base->getLang('Ke Daftar Obat'),
			'vstart_date' => $start_date,
			'vend_date' => $end_date,
			'vnorek' => $norek,
			'vnama_dokter' => $nama_dr,
			'vnama_pasien' => $nama_pasien,
			'vno_resep' => $no_resep,
		));
	
  	$this->tpl = $tpl;
  }  
  
  function sub_detailDose($base)/*{{{*/
  {
	$no_resep = $this->get_var('no_resep');
	$firm_id = $this->get_var('firm_id');
	$hcid = $this->get_var('hcid');
	
	if($no_resep!="")
	{
		$sql = "SELECT a.kode_trans,a.no_resep,a.asal_pasien,a.norm,b.kode_brg,b.banyak
				,b.jumlah				
				,b.kode_satuan
				,b.signa
				,b.kode_trans_d
				,b.nama_barang
				,b.duration
				,b.status
				FROM transaksi_daily a
					JOIN transaksi_daily_d b ON (a.kode_trans=b.kode_trans)
					JOIN regpatient c ON (a.noreg_new=c.no_reg)									
					WHERE a.no_resep = '$no_resep'
					ORDER BY b.kode_brg";
		#echo $sql;
		$rs = $base->dbquery($sql);
		$row = $this->get_var('row',0);
		$no =1;

		$result = '<rows>';
		$input = '';
		$today = date('Y-m-d');
		while(!$rs->EOF) 
		{
			$selected = $no==1?' selected="1"' : '';
			$kode_brg = $rs->fields['kode_brg'];
			$vitem = $rs->fields['kode_brg'].'-'.$rs->fields['nama_barang'];
			//$harga = $rs->fields['harga'];
			$qty = @floatval($rs->fields['banyak']);
			$sat = $rs->fields['kode_satuan'];
			$freq = @floatval($rs->fields['jumlah']);
			$jmlhari = $rs->fields['duration'];
			$jdtotal = @intval($base->dbGetOne("select COALESCE(sum(b.banyak),0)
							from transaksi a, transaksi_d b
							where a.kode_trans = b.kode_trans
							and a.kode_trans_daily = ".$rs->fields['kode_trans']."
							and b.kode_brg = '".$kode_brg."'"));

			$jmltoday = @intval($base->dbGetOne("select COALESCE(sum(b.banyak),0)
							from transaksi a, transaksi_d b
							where a.kode_trans = b.kode_trans
							and a.kode_trans_daily = ".$rs->fields['kode_trans']."
							and b.kode_brg = '".$kode_brg."'
							and DATE(a.tanggal) = '$today'"));
/*			if($firm_id!=0 || $firm_id!='')
			{
				$res = $base->dbQuery("select a.selling FROM
										mst_harga_perusahaan a
										JOIN mst_barang b ON (a.kode_brg=b.kode_brg)
										JOIN insurance_firm c ON (a.fgid=c.fgid)
										JOIN hotel_class d ON (a.hcid=d.hcid)
										WHERE b.kode_brg='$kode_brg' AND c.ifirm_id=$firm_id AND a.hcid=$hcid");
				if($res->numRows()>0)
				{
					$harga = $res->fields['selling'];
				}
				else
				{
					$harga = $base->dbGetOne("select a.selling FROM
										mst_harga_perusahaan a
										JOIN mst_barang b ON (a.kode_brg=b.kode_brg)
										JOIN insurance_firm c ON (a.fgid=c.fgid)
										JOIN hotel_class d ON (a.hcid=d.hcid)
										WHERE b.kode_brg='$kode_brg' AND c.ifirm_id=$firm_id AND a.hcid=0");				
				}				
			}
			else
			{
				
				$harga = $base->dbGetOne("SELECT selling FROM mst_harga_perusahaan dd WHERE (trim(dd.kode_brg)=trim('$kode_brg') AND dd.fgid=1 AND dd.hcid=0) AS harga");
			
			}
*/						
			$status = $rs->fields['status'];			
			$total = round($qty*$freq*$jmlhari,0);
			/*$result = '<tr id="'.$no++.'" '.$selected.'>
				  <td>'.$no.'
				  <input type="hidden" name="kode_brg['.$no.']" id="kode_brg['.$no.']" value="'.$kode_brg.'">
				  <input type="hidden" name="nama_brg['.$no.']" id="nama_brg['.$no.']" value="'.$vitem.'">
				  <input type="hidden" name="harga['.$no.']" id="harga['.$no.']" value="'.$harga.'">
				  <input type="hidden" name="qty['.$no.']" id="qty['.$no.']" value="'.$qty.'">
				  <input type="hidden" name="satuan['.$no.']" id="satuan['.$no.']" value="'.$sat.'">						  
				  </td>	  
				  <td>'.$vitem.'&nbsp;</td>
				  <td>'.$freq.'&nbsp;</td>
				  <td>'.$qty.'&nbsp;</td>
				  <td>'.$sat.'&nbsp;</td>
				  <td>'.$jmlhari.'&nbsp;</td>
				  <td>'.$total.'&nbsp;</td>
				  <td>'.$jdhariini.'&nbsp;</td>
				  <td>'.$jdtotal.'&nbsp;</td>
				  <td>'.$status.'&nbsp;</td>
				</tr>';*/
					
			$result .= '<row id="'.$no.'" '.$selected.'>
							<cell>'.$no.'</cell>
							<cell>'.htmlentities($vitem).'</cell>
							<cell>'.$freq.'</cell>
							<cell>'.$qty.'</cell>
							<cell>'.trim($sat).'</cell>
							<cell>'.$jmlhari.'</cell>
							<cell>'.$total.'</cell>
							<cell>'.$jdtotal.'</cell>
							<cell>'.$status.'</cell>
							<cell>'.$jmltoday.'</cell>
						</row>';
			$rs->Movenext();
			$no++;
		}
		$result .= '</rows>';
	}
	header("Content-Type: text/xml");
	die($result);	
  }/*}}}*/
  
  function sub_chooseTemplate($base)
  {
  	//$base->db->debug =true;
	$tpl = $base->_get_tpl('transaksi_farmasi_daily_dose_list.html');
	$tpl->defineDynamicBlock('row');
	//$no_reg = $this->get_var('no_reg');
	
	$start_date = $this->get_var('start_date',date('d-m-Y'));
	$end_date = $this->get_var('end_date',date('d-m-Y'));
	$norek = $this->get_var('norek');
	$nama_dr = $this->get_var('nama_dokter');
	$nama_pasien = $this->get_var('nama_pasien');
	$no_resep = $this->get_var('no_resep');
	
	if($this->get_var('dolist')=='t')
	{
		$addsql = '';
		if($start_date!='' && $end_date!='')
		{
			$addsql .= " AND DATE(a.tanggal) BETWEEN '$start_date' AND '$end_date'";
		}
		
		if($norek!='')
		{
			$addsql .= " AND c.regpid=$norek";
		}
		
		if($nama_dr!='')
		{
			$addsql .= " AND lower(e.name_real) LIKE '%$nama_dr%'";
		}
		
		if($nama_pasien!='')
		{
			$addsql .= " AND lower(a.nama_pasien) ILIKE '%$nama_pasien%'";
		}
		
		if($no_resep!='')
		{
			$addsql .= " AND a.no_resep LIKE '%$no_resep%'";
		}
	}

	$sql = "SELECT a.kode_trans,a.nama_pasien,a.tanggal,a.no_resep,c.regpid as noreg,f.class_name,f.room_location,
				e.ph_nr1,c.ifirm_id,e.name_real as dokter,c.no_reg,f.hcid,c.doctor_id as dr_id,c.current_bed_nr as hbid,g.name_short,c.is_inpatient
				--,(CASE WHEN SUM(b.jumlah*b.banyak)>=sum(i.banyak) THEN 'selesai' ELSE '' END) as status
				FROM transaksi_daily a
				JOIN transaksi_daily_d b ON (a.kode_trans=b.kode_trans)
				LEFT JOIN transaksi h ON (a.kode_trans=h.kode_trans_daily)
				LEFT JOIN transaksi_d i ON (h.kode_trans=i.kode_trans)
				JOIN regpatient c ON (a.noreg_new=c.no_reg)
				JOIN person e ON (a.kode_dr=e.pid AND is_doctor='t')
				JOIN vhotel_allbed f ON (c.current_bed_nr = f.hbid)
				LEFT JOIN department g ON (g.did=c.current_bed_nr)
				WHERE c.is_discharged='f' AND a.is_template IS TRUE $addsql
				GROUP By a.kode_trans,c.no_reg,a.nama_pasien,a.tanggal,a.no_resep,c.regpid,
				e.name_real,f.class_name,f.room_location,e.ph_nr1,c.ifirm_id,f.hcid,c.doctor_id,c.current_bed_nr,g.name_short,c.is_inpatient				
				ORDER BY a.tanggal";
				#echo $sql;
			$p = new TeraNavbar($base,'row');		
			//$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
			$rs = $p->Execute($sql,5,5);
			$l = "";
			$links = $p->getlinks("all", "on");
			for ($y = 0; $y < count($links); $y++)
				$l .= $links[$y] . "&nbsp;&nbsp;";
			$tpl->assign('PREVNEXT',$l);
			
			$row = $this->get_var('row',0);
			$no = ($row*$base->kcfg['maxnum']) + 1;
			if(!$rs->EOF) while(!$rs->EOF) {
				$ada = 'iya';
				if($rs->fields['is_inpatient']=='t') {
					$sqd = "SELECT class_name || ' ' || bed_prefix FROM vhotel_bed WHERE hbid=".$rs->fields['hbid'];
					$vdept = $base->dbGetOne($sqd);
					$asal = $base->getLang('Rawat Inap');
				} else {
					$vdept = $rs->fields['name_short'];
					$asal = $base->getLang('Rawat Jalan');
				}
				
				if($rs->fields['ifirm_id']==0 || $rs->fields['ifirm_id']=='')
				{ 
					$tipe = 'PASIEN UMUM';
					$ifirm_name = '';
				}
				else 
				{
					$tipe = 'PASIEN PERUSAHAAN';
					$ifirm_name = $this->get_firm_name($base,$rs->fields['ifirm_id']);
				}
				$dr_luar = $this->_get_doctor_name($base, $rs->fields['dr_id']);
				
				
				$tpl->assignDynamic('row', array(
					'selected'		=>	$no==1?' selected="1"' : '',
					'vno'			=>	$no++,
					'vtgl'		=>	date("Y-m-d",strtotime($rs->fields['tanggal'])),
					'vnoresep'		=>	$rs->fields['no_resep'],
					'vnorm'			=>	$this->get_medical_record_id($rs->fields['noreg']),
					'vno_reg'		=>	$rs->fields['no_reg'],
					'vnamapasien'	=>	$rs->fields['nama_pasien'],
					'vdokter'	=>	$rs->fields['dokter'],
					'vkelas'	=> $rs->fields['class_name'],
					'vkamar'	=> $rs->fields['room_location'],
					'vstatus'	=> $rs->fields['status'],
					'vno_telp'	=> $rs->fields['ph_nr1'],
					'vasal'		=>	$asal,
					'vtipe'		=>	$tipe,
					'vdept'		=>	$vdept,
					'vpenjamin'	=>	$ifirm_name,
					'vdr_id'	=>	$rs->fields['dr_id'],
					'vdr_luar'	=>	$dr_luar,
					'vregpid'	=>  $rs->fields['noreg'],
					'vfirmid'	=>  $rs->fields['ifirm_id'],
					'vhcid'	=>  $rs->fields['hcid'],
					'vkode_trans' => $rs->fields['kode_trans'],
					'vstatus'	=> $rs->fields['status'],
					'vsigna'	=> $rs->fields['signa'],
					'vdosis'	=> $rs->fields['dosis'],
				));
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			} else 
				$tpl->assign(array(
					'row'	=>	$base->getLang('Tidak ada data'),
					'PREVNEXT'	=>	'',
			));		
	
	//$r = explode('-',$rid);
	//$new_rid = "$r[0]-$r[1]";	
	//$rid = $new_rid.'-'.($r[2]+1);	
		
		$tpl->assign(array(
			'title'		=>	$base->getLang('Template Obat'),
			'PERIODE'	=> $base->getLang('<u>P</u>eriode Tanggal'),
			'NOREK'	=> $base->getLang('No. <u>R</u>ekam'),
			'NMDOKTER'	=> $base->getLang('Na<u>m</u>a Dokter'),
			'NMPASIEN'	=> $base->getLang('Nama Pa<u>s</u>ien'),
			'NORES'	=> $base->getLang('<u>N</u>o. Resep'),
			'Cari Item'		=>	$base->getLang('Cari Item'),
			'RACIKAN'		=>	$base->getLang('RACIKAN'),
			'CARI'			=>	$base->getLang('CARI'),			
			'Nama Item'			=>	$base->getLang('Nama Item'),
			'Stok Available'	=>	$base->getLang('Stok Available'),
			'Jumlah'		=>	$base->getLang('Jumlah'),
			'Satuan'		=>	$base->getLang('Satuan'),
			'Harga'			=>	$base->getLang('Harga'),
			'Disc'			=>	$base->getLang('Disc'),
			'Tuslah/Embalase'	=>	$base->getLang('Tuslah/Embalase'),
			'Signa'			=>	$base->getLang('Signa'),
			'Signa Tambahan'	=>	$base->getLang('Signa Tambahan'),
			'Dosis'			=>	$base->getLang('Dosis'),
			'Peringatan'	=>	$base->getLang('Peringatan'),
			'Jaminan'		=>	$base->getLang('Jaminan'),
			'Karakter minimal 3 huruf'	=>	$base->getLang('Karakter minimal 3 huruf'),		
			'mod'			=>	$this->get_var('mod'),
			'cmd'			=>	$this->get_var('cmd'),
			'vnama_item'	=>	$nama_item,
			'vnama_racikan'	=>	$nama_racikan,
			'ada'			=>	$ada,
			'rid'			=>	$rid,
			'asal'			=>	$asal,
			'jamin'			=>	$jamin,		
			'racik'			=>	$racik,
			'parentid' 	=> $parentId,
			'sid'			=>	MYSID,
			'SID'			=>	MYSID,
			'tuslah' => $tuslah,
			'dept' => $dept,
			'Departemen' => $base->getLang('Departemen'),
			'mode' => $this->get_var('mode'),
			'STOP' => $base->getLang('Stop'),
			'TODAY' => $base->getLang('Sudah Untuk Hari Ini'),
			'FINISH' => $base->getLang('Selesai'),
			'Ke Daftar Pasien' => $base->getLang('Ke Daftar Pasien'),
			'Ke Daftar Obat' => $base->getLang('Ke Daftar Obat'),
			'vstart_date' => $start_date,
			'vend_date' => $end_date,
			'vnorek' => $norek,
			'vnama_dokter' => $nama_dr,
			'vnama_pasien' => $nama_pasien,
			'vno_resep' => $no_resep,
		));
	
  	$this->tpl = $tpl;
  }/*}}}*/
  
  function sub_detailTemplate($base)/*{{{*/
  {
	$no_resep = $this->get_var('no_resep');
	$firm_id = $this->get_var('firm_id');
	$hcid = $this->get_var('hcid');
	
	if($no_resep!="")
	{
		$sql = "SELECT a.kode_trans,a.no_resep,a.asal_pasien,a.norm,b.kode_brg,b.banyak,b.kode_satuan,b.signa,b.kode_trans_d,b.nama_barang,b.duration,b.status FROM transaksi_daily a
					JOIN transaksi_daily_d b ON (a.kode_trans=b.kode_trans)
					JOIN regpatient c ON (a.noreg_new=c.no_reg)									
					WHERE a.no_resep = '$no_resep'
					ORDER BY b.kode_brg";
		#echo $sql;
		$rs = $base->dbquery($sql);
		$row = $this->get_var('row',0);
		$no =1;

		$result = '<rows>';
		$input = '';
		while(!$rs->EOF) 
		{
			$selected = $no==1?' selected="1"' : '';
			$kode_brg = $rs->fields['kode_brg'];
			$vitem = $rs->fields['nama_barang'];
			//$harga = $rs->fields['harga'];
			$qty = @floatval($rs->fields['banyak']);
			$sat = $rs->fields['kode_satuan'];
			$freq = substr($rs->fields['signa'],0,1);				
			$jmlhari = $rs->fields['duration'];
			$jdtotal = @intval($base->dbGetOne("select COALESCE(sum(b.banyak),0)
							from transaksi a, transaksi_d b
							where a.kode_trans = b.kode_trans
							and a.kode_trans_daily = ".$rs->fields['kode_trans']."
							and b.kode_brg = '".$kode_brg."'"));
			
/*			if($firm_id!=0 || $firm_id!='')
			{
				$res = $base->dbQuery("select a.selling FROM
										mst_harga_perusahaan a
										JOIN mst_barang b ON (a.kode_brg=b.kode_brg)
										JOIN insurance_firm c ON (a.fgid=c.fgid)
										JOIN hotel_class d ON (a.hcid=d.hcid)
										WHERE b.kode_brg='$kode_brg' AND c.ifirm_id=$firm_id AND a.hcid=$hcid");
				if($res->numRows()>0)
				{
					$harga = $res->fields['selling'];
				}
				else
				{
					$harga = $base->dbGetOne("select a.selling FROM
										mst_harga_perusahaan a
										JOIN mst_barang b ON (a.kode_brg=b.kode_brg)
										JOIN insurance_firm c ON (a.fgid=c.fgid)
										JOIN hotel_class d ON (a.hcid=d.hcid)
										WHERE b.kode_brg='$kode_brg' AND c.ifirm_id=$firm_id AND a.hcid=0");				
				}				
			}
			else
			{
				
				$harga = $base->dbGetOne("SELECT selling FROM mst_harga_perusahaan dd WHERE (trim(dd.kode_brg)=trim('$kode_brg') AND dd.fgid=1 AND dd.hcid=0) AS harga");
			
			}
*/						
			$status = $rs->fields['status'];
			$total = round($qty*$freq*$jmlhari,0);                
			/*$result = '<tr id="'.$no++.'" '.$selected.'>
				  <td>'.$no.'
				  <input type="hidden" name="kode_brg['.$no.']" id="kode_brg['.$no.']" value="'.$kode_brg.'">
				  <input type="hidden" name="nama_brg['.$no.']" id="nama_brg['.$no.']" value="'.$vitem.'">
				  <input type="hidden" name="harga['.$no.']" id="harga['.$no.']" value="'.$harga.'">
				  <input type="hidden" name="qty['.$no.']" id="qty['.$no.']" value="'.$qty.'">
				  <input type="hidden" name="satuan['.$no.']" id="satuan['.$no.']" value="'.$sat.'">						  
				  </td>	  
				  <td>'.$vitem.'&nbsp;</td>
				  <td>'.$freq.'&nbsp;</td>
				  <td>'.$qty.'&nbsp;</td>
				  <td>'.$sat.'&nbsp;</td>
				  <td>'.$jmlhari.'&nbsp;</td>
				  <td>'.$total.'&nbsp;</td>
				  <td>'.$jdhariini.'&nbsp;</td>
				  <td>'.$jdtotal.'&nbsp;</td>
				  <td>'.$status.'&nbsp;</td>
				</tr>';*/
					
			$result .= '<row id="'.$no.'" '.$selected.'>
							<cell>'.$no.'</cell>
							<cell>'.htmlentities($vitem).'</cell>
							<cell>'.$freq.'</cell>
							<cell>'.$qty.'</cell>
							<cell>'.trim($sat).'</cell>
							<cell>'.$jmlhari.'</cell>
							<cell>'.$total.'</cell>							
							<cell>'.$jdtotal.'</cell>
							<cell>'.$status.'</cell>							
						</row>';
			$rs->Movenext();
			$no++;
		}
		$result .= '</rows>';
	}
	header("Content-Type: text/xml");
	die($result);	
  }/*}}}*/
  
  function sub_chooseRecipe($base)
  {
  	$tpl = $base->_get_tpl('transaksi_farmasi_recipe_list.html');
	$tpl->defineDynamicBlock('row');
	$dp = new dateparse;
	
	$sql = "select b.pid, a.odid, c.no_reg, b.name_real, b.ph_nr1, b.sex, c.reg_date, f.name_short, a.resep 
					, c.is_inpatient, c.current_bed_nr as hbid, c.ifirm_id, e.pid as dr_id, e.nama as dr_luar 
			from ops_diagnosa a,person b,regpatient c,list_dokter e, department f
			where (a.status_resep='f' and a.is_check_resep='f') and a.regpid=c.regpid 
					and c.pid = b.pid and resep is not null and a.doctor_id=e.pid and f.did=c.current_dept_nr 
			ORDER BY c.reg_date DESC
				  --and date(a.diag_date)=date(now())";
	$p = new TeraNavbar($base,'row');
	$rs = $p->Execute($sql,$base->kcfg['maxnum'],15);
	$l = "";
	$links = $p->getlinks("all", "on");
	for ($y = 0; $y < count($links); $y++)
		$l .= $links[$y] . "&nbsp;&nbsp;";
	$tpl->assign('PREVNEXT',$l);
	
	$row = $this->get_var('row',0);
	$no = ($row*$base->kcfg['maxnum']) + 1;
	if(!$rs->EOF) while(!$rs->EOF) {
		if($rs->fields['is_inpatient']=='t') {
			$sqd = "SELECT class_name || ' ' || bed_prefix FROM vhotel_bed WHERE hbid=".$rs->fields['hbid'];
			$vdept = $base->dbGetOne($sqd);
			$asal = $base->getLang('Rawat Inap');
		} else {
			$vdept = $rs->fields['name_short'];
			$asal = $base->getLang('Rawat Jalan');
		}
		
		if($rs->fields['ifirm_id']==0 || $rs->fields['ifirm_id']=='') {
			$tipe = 'PASIEN UMUM';
			$ifirm_name = '-';
		} else {
			$tipe = 'PASIEN PERUSAHAAN';
			$ifirm_name = $this->get_firm_name($base,$rs->fields['ifirm_id']);
		}
			
		$tpl->assignDynamic('row', array(			
			'selected'		=>	$no==1?' selected="1"' : '',
			'vno'			=>	$no++,
			'vnorm'			=>	$this->get_medical_record_id($rs->fields['pid']),
			'vodid'			=>	$rs->fields['odid'],
			'vno_reg'		=>	$rs->fields['no_reg'],
			'vnamapasien'	=>	$rs->fields['name_real'],
			'vno_telp'		=>	$rs->fields['ph_nr1'],
			'vasal'			=>	$asal,
			'vtipe'			=>	$tipe,
			'vdept'			=>	$vdept,
			'vpenjamin'		=>	$ifirm_name,
			'vdr_id'		=>	$rs->fields['dr_id'],
			'vdr_luar'		=>	$rs->fields['dr_luar'],
			'vtgl_reg'		=>	$dp->dbtstamp2string($rs->fields['reg_date']),
			'vsex'			=>	$rs->fields['sex']=='m'?'male':'female',
			'vresep'		=>	htmlspecialchars($rs->fields['resep']),
			'vpid'		=>	$rs->fields['pid'],
		));
		
		$tpl->parseConcatDynamic('row');
		$rs->moveNext();
	} else $tpl->assign('row', $base->getLang('Tidak ada data'));
	
	$tpl->assign(array(
		'No. RM'		=>	$base->getLang('No. RM'),
		'Tgl. Reg'		=>	$base->getLang('Tgl. Reg'),
		'Nama Pasien'	=>	$base->getLang('Nama Pasien'),
		'Dept'			=>	$base->getLang('Dept'),
		'Nama Dokter'	=>	$base->getLang('Nama Dokter'),
		'Resep'			=>	$base->getLang('Resep'),	
		'sid'			=>	MYSID	
		));
	
  	$this->tpl = $tpl;
  }
  
  function sub_detailResepPasien($base)
  {
  	//$tpl = $base->_get_tpl('transaksi_farmasi_detailResepPasien.html');
	$odid = $this->get_var('odid');
	
	$sql = "SELECT resep FROM ops_diagnosa WHERE odid=$odid";
	$rs = $base->dbQuery($sql);
	
	/*$tpl->assign(array(
		'Resep'		=>	$base->getLang('Resep'),
		'vresep'	=>	htmlspecialchars($rs->fields['resep']),
	));
	
	$this->tpl = $tpl;*/
	$resep = htmlspecialchars($rs->fields['resep']);
	$lresep = $base->getLang('Resep');
	$html = '<!-- start transaksi_farmasi_detailResepPasien -->
			<div id="listing">
			<table width="100%">
			<thead>
			<tr>
				<th>'.$lresep.'</th>
			</tr>
			</thead>
			<tbody>
			<tr>
				<td>
				<textarea name="resep" rows="5" style="width:100%;">'.$resep.'</textarea>
				</td>
			</tr>
			</tbody>
			</table>
			</div>
			<!-- end transaksi_farmasi_detailResepPasien -->';
	
	die($html);
  }
  
  function sub_autoRefreshResepUpdateStatus($base)
  {
  	$odid = $this->get_var('odid');
	$sqlu = "UPDATE ops_diagnosa SET is_check_resep=true WHERE odid=$odid";
	#$ok = $base->dbQuery($sqlu); # SEMENTARA DITUTUP
  	die('<script language="javascript">			
			window.close();
		</script>');
  }
  
  function _duplicate_record($kode_brg,$racikan=0)
  {
	  $ada = false;
	  $parentId = $this->get_var('parentid');
	  if(is_array($_SESSION['input_brg']))
	  {   
		  foreach($_SESSION['input_brg'] as $k=>$v)
		  {
		  	if(!$racikan)
		  	{
		  		//echo $kode_brg." ".$v['kode_brg'];
		  	  if($kode_brg == $v['kode_brg'])
			  {
				  $ada = true;
				  break;
			  }
		  	}
		  	elseif($racikan)
		  	{
				if($v['racikan'] && is_array($v['racikan'])) 
				{					
					foreach($v['racikan'] as $kk=>$vv)
					{
						// jika dalam satu group racikan
						$arr = explode("-",$vv['srowId']);
						$hitung = count($arr);  
						$srowId = ($hitung>2)?substr($vv['srowId'],0,-2):'';
						
						if($srowId!='' && $srowId==$parentId)
						{							
							if($kode_brg!='' && $kode_brg == $vv['kode_brg'])
						  	{
							  $ada = true;
							  break;
						  	}
						}
					}
				}
		  	}
		  }
	  }
	  else return false;  
	
	  return $ada;
  }

	function _getHargaStandar($base,$kode_brg)/*{{{*/
	{
		$harga = $base->dbGetOne("SELECT selling FROM mst_harga_perusahaan dd WHERE (rtrim(dd.kode_brg)=rtrim('".$kode_brg."') AND dd.fgid=1 AND dd.hcid=0) LIMIT 1");
		return $harga;
	}/*}}}*/
		
	function _getResep($base)
	{
		$tipe = $this->get_var('asal_pasien');
		if($tipe=='Rawat Jalan') {
			$strkode = 'R'.date('Y').date('m');
		} else {
			$strkode = 'R'.date('Y').date('m');
		}
		
		$sql = "select max(substr(no_resep,6)) as kode from transaksi where no_resep like '" . $strkode . "%'";
		
		$rs = $base->dbQuery($sql);
		
		$getKode = $strkode . "00001";
		if(!$rs->EOF) 
		{
			//$kode = substr($kode,2);
			if($rs->fields['kode']=='' || empty($rs->fields['kode'])) $no = 0;
			else $no = substr($rs->fields['kode'],2)+1;
			if($no<10) $getKode = $strkode . "0000" . $no;
			elseif($no<100) $getKode = $strkode . "000" . $no;
			elseif($no<1000) $getKode = $strkode . "00" . $no;
			elseif($no<10000) $getKode = $strkode . "0" . $no;
			else $getKode = $strkode . $no;
		}	
		return $getKode;
	}

	function sub_checkResep($base)
	{
		$kode = $this->get_var('kode_trans');
		//echo $kode;
		$rs = $base->dbQuery("SELECT kode_trans_d FROM transaksi_d WHERE kode_trans=$kode");
		
		$res = array(
			'msg' => '',
			'error' => 0,
		);
		
		if($rs->numRows()>0)
		{		
			$bill_id = $rs->fields['kode_trans_d'];		
		
			$is_confirmed = $base->dbGetOne("SELECT bpid FROM bill_patient_row WHERE bill_id=$bill_id");		
			$res = array();
			if($is_confirmed!='')
			{
				$msg = $base->getLang('You Cannot Edit Confirmed Bill');
				$res = array(
						'msg' => $msg,
						'error' => 1,
					);
			}
			else
			{
				$res = array(
					'msg' => '',
					'error' => 0,
				);
			}
		}
		echo json_encode($res);
		die;
	}

	function sub_list_resep($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('transaksi_apotek_list_resep.html');
		$tgl1 = $this->get_var('tgl1',date('d-m-Y'));
		$tgl2 = $this->get_var('tgl2',date('d-m-Y'));
		
		#$base->db->debug = true;
		
		$kode_gk = $this->get_var('kode_gk');
		$nama_pasien = $this->get_var('nama_pasien');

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
		}
		else
		{
		  $tpl->defineDynamicBlock(array('row'));
		}

		$sql = " SELECT b.otoritas_d AS nama_ruang,b.kode_otoritas_d AS kode_ruang 
				 FROM mst_otoritas_d b WHERE is_apotek='1' ORDER BY otoritas_d DESC";
		$rs  = $base->dbquery($sql);

		$tpl->assign(array(
			  'TUTUP' => $base->getLang('Tutup'),
			  'nama pasien'  => $base->getLang('Nama Pasien'),
			  'ruangan'  => $base->getLang('Ruangan'),
			  'SEMUA_GDG'  => $base->getLang('Semua'),
			  'LIHAT'  => $base->getLang('Lihat'),
			  'No'  => $base->getLang('NO'),
			  'barang'  => $base->getLang('Kode Item'),
			  'Nama'  => $base->getLang('Nama Pasien'),
			  'GOL' => $base->getLang('Tipe Item'),
			  'SAT' => $base->getLang('Satuan'),
			  'AWAL' => $base->getLang('Awal'),
			  'ADJ' => $base->getLang('Adjustment'),
			  'IN' => $base->getLang('Masuk'),
			  'OUT' => $base->getLang('Keluar'),
			  'AKHIR' => $base->getLang('Akhir'),
			  'brg'  => $brg,
			  'tanggal' => $base->getLang('Tanggal'),
			  'TERSEDIA'  => $base->getLang('Tersedia'),
			  'DLM_PESANAN'  => $base->getLang('Dlm Pesanan'),
			  'UNIT'  => $base->getLang('Satuan'),
			  'EXP'  => $base->getLang('Expired'),
			  'MIN'  => $base->getLang('Min Qty'),
			  'FUNGSI'  => $base->getLang('Fungsi'),
			  'EXP_TIME'=> $base->getLang('Jenis'),
			  'TYPETRANS'=> $base->getLang('Type transaksi'),
			  'TGLTRANS'=> $base->getLang('Tanggal Transaksi'),
			  'combo_ruangan' => $rs->getMenu2('kode_gk',$kode_gk,false,false,0,"class='textbox' id='kode_gk'"),			 
			  'KODEGK' => $kode_gk,
			  'KELBRG' => $kel_brg,
			  'SID'=>MYSID,
			  'tgl1' => $tgl1,
			  'tgl2' => $tgl2,
			  'KDBRG' => $kd_brg,
			  'NMBRG'   => $this->get_var("nm_brg"),
			  'noreg' => $base->getLang('No. Reg'),
			  'norm' => $base->getLang('No. RM'),
			  'noresep' => $base->getLang('No. Resep'),
			  'nmdokter' => $base->getLang('Dokter'),
			  'penjamin' => $base->getLang('Penjamin'),
				'asal'	=> $base->getLang('Asal Pasien'),
				'HARGA'	=> $base->getLang('Harga'),
				'cancel resep' => $base->getLang('Yakin akan menghapus resep ini?'),
				'Search'	=> $base->getLang('Cari'),
				'Add'	=> $base->getLang('Tambah'),
				'JMLPRINT' => $base->getLang('Jumlah di Print'),
			  ));

		$addsql = '';
		if ($kode_gk != '' && $kode_gk !='0')
		{
		  $addsql = " AND a.kode_gk='$kode_gk' ";
		}		
		
		if ($nama_pasien != '')
		{
		  //$addsql2 .= " AND a.reff_name='$nama_pasien'";
		  $addsql2 .= " AND a.nama_pasien ILIKE '%$nama_pasien%'";
		}

		$tglcek = explode("-",$tgl1);				
		$tglstart = $tglcek[2]."-".$tglcek[1]."-".$tglcek[0];
					
		$tglcek = explode("-",$tgl2);				
		$tglend = $tglcek[2]."-".$tglcek[1]."-".$tglcek[0];
		
		if($this->get_var('aksi')=='ok')
		{			
/*			$sql = "SELECT a.gltid,a.trans_date,b.reff_name			
					FROM gl_transdetail a
					LEFT JOIN gl_trans b ON (a.gltid=b.gltid)				
							WHERE 
							a.gttid IS NOT NULL AND a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL 						
							AND a.kode_satuan IS NOT NULL AND a.gttid=10
							$addsql												
				AND DATE(a.trans_date) BETWEEN '$tglstart' AND '$tglend' $addsql2
				GROUP BY a.gltid,a.trans_date,b.reff_name";*/
			$sql = "SELECT a.kode_trans_daily,a.no_resep,a.kode_trans,a.nama_pasien,a.tanggal,e.gltid,r.no_reg,r.pid,r.doctor_id,i.ifirm_name,r.is_inpatient
					FROM transaksi a
						LEFT JOIN transaksi_d b ON (a.kode_trans = b.kode_trans)
						LEFT JOIN transaksi_puyer_d c ON (a.kode_trans = c.kode_trans)
						LEFT JOIN transaksi_puyer_d d ON (c.kode_trans_d = d.kode_trans_d)
						--LEFT JOIN gl_trans e ON (a.no_resep=e.reff_code)
						INNER JOIN gl_transdetail e ON (b.kode_trans_d=e.gttid_type AND e.gttid=10) 
						JOIN regpatient r ON (a.noreg=r.regpid) 
						LEFT JOIN insurance_firm i ON (r.ifirm_id=i.ifirm_id)
						WHERE DATE(a.tanggal) BETWEEN '$tglstart' AND '$tglend' $addsql2 $addsql
						GROUP BY a.kode_trans_daily,a.no_resep,a.kode_trans,a.nama_pasien,a.tanggal,e.gltid,r.no_reg,r.pid,r.doctor_id,i.ifirm_name,r.is_inpatient
						ORDER BY a.no_resep DESC";					  
			$rs  = $base->dbQuery($sql);   					
			
			#echo  $sql;
									  
			$p = new TeraNavbar($base);
			$p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
			if ($this->get_var('xls') == 'yes')
			{
			  $rs = $base->dbquery($sql); //ngga ada paging
			}
			else
			{
			  $rs = $base->dbquery($sql); //$p->Execute($sql,($base->kcfg['maxnum']*2),($base->kcfg['maxnum']*2));
			}  
			
			while (!$rs->EOF)
			{
				$rowcount ++;
				break;
			}
			
			if ($rowcount>0)
			{
				$rs = $rs;
			}			
			
			$tpl->assign('PREVNEXT','');
			//$rs = $base->dbquery($sql);
			if ($rs->EOF)
			{
			  $tpl->Assign('row','');
			}

			$tpl->assign("TITLE", $base->getLang('List Resep Pasien'));
			
				
			loadclass('dateparse');
			$dp = new dateparse;
			$i = 1;
			while (!$rs->EOF)
			{
				$tgl = date('Y-m-d',strtotime($rs->fields['tanggal']));
				$gltid = $rs->fields['gltid'];
				$kode_trans = $rs->fields['kode_trans'];
				
				$total = $base->dbGetOne("SELECT SUM(jumlah) FROM transaksi_d WHERE kode_trans=".$kode_trans);
				
				if($rs->fields['is_inpatient']=='t') 
				{
					$asal = $base->getLang('Rawat Inap');
					$asl = 'ip';
					$harga = '';
				} 
				else if($rs->fields['pid']==0) 
				{
					$asal = $base->getLang('OTC');
					$asl = 'otc';
					$harga = $this->format_money($base,$total);
				}
				else
				{
					$asal = $base->getLang('Rawat Jalan');
					$asl = 'op';
					$harga = $this->format_money($base,$total);
				}
					
				
				if ($this->get_var('xls') != 'yes')
				{   
					$edit_ref="<a href=\"javascript:void(0);\" onclick=\"editThis('".$tgl."',".$gltid.",".$kode_trans.",".$rs->fields['no_reg'].",'".$asl."','edit_resep',".$kode_gk.");\"><img src=\"images/icon/note.gif\" border=\"0\" title=\"Edit Resep\" alt=\"Edit Resep\"></a>";
					$del_ref="<a href=\"javascript:void(0);\" onclick=\"cancelResep(".$gltid.",".$kode_trans.",".$rs->fields['no_reg'].",'".$asl."');\"><img src=\"images/icon/rejected.gif\" border=\"0\" title=\"Cancel Resep\" alt=\"Cancel Resep\"></a>";
					$prev_ref="<a href=\"javascript:void(0);\" onclick=\"NewWindow('?mod=resep_pasien_noheader&cmd=printPreview&tgl=".$tgl."&kode=".$kode_trans."&mode=printPreview&gltid=".$gltid."&kode_gk=".$kode_gk."&asl=".$asl."&".MYSID."', 'DaftarDosis', 1024, 800, 'yes');\"><img src=\"images/icon/PrintPreview.gif\" border=\"0\" title=\"Print Preview\" alt=\"Print Preview\"></a>";
					$etiket="<a href=\"javascript:void(0);\" onclick=\"NewWindow('?mod=resep_pasien_noheader&cmd=jmlPrint&tgl=".$tgl."&kode=".$kode_trans."&mode=printEtiket&gltid=".$gltid."&kode_gk=".$kode_gk."&asl=".$asl."&".MYSID."', 'etiket', 800, 400, 'yes');\"><img src=\"images/icon/tb_print.png\" border=\"0\" title=\"Print Etiket\" alt=\"Print Etiket\"></a>";
					$lresep="<a href=\"javascript:void(0);\" onclick=\"NewWindow('?mod=resep_pasien_noheader&cmd=printResep&tgl=".$tgl."&kode=".$kode_trans."&mode=printResep&gltid=".$gltid."&kode_gk=".$kode_gk."&asl=".$asl."&".MYSID."', 'resep', 1024, 800, 'yes');\"><img src=\"images/icon/printButton.png\" border=\"0\" title=\"Print Salinan Resep\" alt=\"Print Salinan Resep\"></a>";
					
					$resepe="<a href=\"javascript:void(0);\" onclick=\"NewWindow('?mod=resep_pasien_noheader&cmd=printResepElektronik&tgl=".$tgl."&kode=".$kode_trans."&mode=printElektronik&gltid=".$gltid."&kode_gk=".$kode_gk."&asl=".$asl."&".MYSID."', 'resep', 1024, 800, 'yes');\"><img src=\"images/icon/bubble-jet-printer-icon.png\" border=\"0\" title=\"Print Resep\" alt=\"Print Resep\"></a>";					
					$tambahan_link = '';
					if($asl=='ip' && ($rs->fields['kode_trans_daily']!='' && $rs->fields['kode_trans_daily']!=0))
					{
						$sterima="<a href=\"javascript:void(0);\" onclick=\"NewWindow('?mod=resep_pasien_noheader&cmd=printSerahterima&tgl=".$tgl."&kode=".$kode_trans."&mode=printSerah&gltid=".$gltid."&kode_gk=".$kode_gk."&asl=".$asl."&".MYSID."', 'etiket', 1024, 800, 'yes');\"><img src=\"images/icon/print-icon24.png\" border=\"0\" title=\"Print Serah Terima\" alt=\"Print Serah Terima\"></a>";
						$tambahan_link .= "&nbsp;".$sterima;
					}
					else if($asl=='op')
					{
						$tambahan_link .= "&nbsp;".$resepe;
					}
				}
								
			
				$tpl->assignDynamic('row', array(
					'VNO'       => $i,
					'VNAMA'     => $rs->fields['nama_pasien'],
					'VTGL'      => $dp->dbtstamp2stringlong($rs->fields['tanggal']),
					'VFUNGSI'   => $edit_ref."&nbsp;".$prev_ref."&nbsp;".$del_ref."&nbsp;".$etiket."&nbsp;".$lresep.$tambahan_link,
					'VNORM'		=> $this->get_medical_record_id($rs->fields['pid']),
					'VNOREG'	=> $rs->fields['no_reg'],
					'VNORESEP' 	=> $rs->fields['no_resep'],
					'VDOKTER'	=> $this->_get_doctor_name($base,$rs->fields['doctor_id']),
					'VPENJAMIN' => $rs->fields['ifirm_name'],
					'VHARGA'	=> $harga,
					'VASAL'		=> $asal,
					'VPRINT'	=> '<input type="text" name="jml['.$i.']" id="jml['.$i.']" value="1" size="1" style="text-align:right">',
				));
			  
			  $tpl->parseConcatDynamic('row');
			  $rs->moveNext();
			  $i++;
			}
		  }
		  else
		  {
			  $tpl->Assign(array('row'=>'','TITLE'=>$base->getLang('List Resep Pasien'),'PREVNEXT'=>''));
		  }
		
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
	}/*}}}*/
	
	function sub_outstanding($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('transaksi_apotek_outstanding_daily_resep.html');
		
		#$base->db->debug = true;
		$tgl1 = $this->get_var('tgl1',date('d-m-Y'));
		$tgl2 = $this->get_var('tgl2',date('d-m-Y'));
		
		$kode_gk = $this->get_var('kode_gk');
		$nama_pasien = $this->get_var('nama_pasien');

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
		}
		else
		{		  
		  $tpl->defineDynamicBlock(array("row"));
		}

		$sql = " SELECT b.otoritas_d AS nama_ruang,b.kode_otoritas_d AS kode_ruang 
				 FROM mst_otoritas_d b WHERE is_apotek='1' ORDER BY otoritas_d DESC";
		$rs  = $base->dbquery($sql);

		$tpl->assign(array(
			  'TUTUP' => $base->getLang('Tutup'),
			  'nama pasien'  => $base->getLang('Nama Pasien'),
			  'ruangan'  => $base->getLang('Ruangan'),
			  'SEMUA_GDG'  => $base->getLang('Semua'),
			  'LIHAT'  => $base->getLang('Lihat'),
			  'No'  => $base->getLang('NO'),
			  'barang'  => $base->getLang('Kode Item'),
			  'Nama'  => $base->getLang('Nama Pasien'),
			  'GOL' => $base->getLang('Tipe Item'),
			  'SAT' => $base->getLang('Satuan'),
			  'AWAL' => $base->getLang('Awal'),
			  'ADJ' => $base->getLang('Adjustment'),
			  'IN' => $base->getLang('Masuk'),
			  'OUT' => $base->getLang('Keluar'),
			  'AKHIR' => $base->getLang('Akhir'),
			  'brg'  => $brg,
			  'tanggal' => $base->getLang('Tanggal'),
			  'TERSEDIA'  => $base->getLang('Tersedia'),
			  'DLM_PESANAN'  => $base->getLang('Dlm Pesanan'),
			  'UNIT'  => $base->getLang('Satuan'),
			  'EXP'  => $base->getLang('Expired'),
			  'MIN'  => $base->getLang('Min Qty'),
			  'FUNGSI'  => $base->getLang('Fungsi'),
			  'EXP_TIME'=> $base->getLang('Jenis'),
			  'TYPETRANS'=> $base->getLang('Type transaksi'),
			  'TGLTRANS'=> $base->getLang('Tanggal Transaksi'),
			  'combo_ruangan' => $rs->getMenu2('kode_gk',$kode_gk,false,false,0,"class='textbox' id='kode_gk'"),			 
			  'KODEGK' => $kode_gk,
			  'KELBRG' => $kel_brg,
			  'SID'=>MYSID,
			  'tgl1' => $tgl1,
			  'tgl2' => $tgl2,
			  'KDBRG' => $kd_brg,
			  'NMBRG'   => $this->get_var("nm_brg"),
			  'noreg' => $base->getLang('No. Reg'),
			  'norm' => $base->getLang('No. RM'),
			  'noresep' => $base->getLang('No. Resep'),
			  'nmdokter' => $base->getLang('Dokter'),
			  'penjamin' => $base->getLang('Penjamin'),
				'asal'	=> $base->getLang('Asal Pasien'),
				'HARGA'	=> $base->getLang('Harga'),
				'cancel resep' => $base->getLang('Yakin akan menghapus resep ini?'),
				'Search'	=> $base->getLang('Cari'),
				'Add'	=> $base->getLang('Tambah'),
				'JMLPRINT' => $base->getLang('Jumlah di Print'),
				'STATUS' => $base->getLang('Status'),
				'BERIDOKTER' => $base->getLang('Jml diberi Dokter'),
				'BERIAPOTEK' => $base->getLang('Jml diberi Apotek'),
				'SISA'		=> $base->getLang('Sisa'),
				'Item'		=> $base->getLang('Item'),
			  ));

		$addsql = '';
		if ($kode_gk != '' && $kode_gk !='0')
		{
		  $addsql = " AND a.kode_gk='$kode_gk'";
		}		
		
		if ($nama_pasien != '')
		{
		  //$addsql2 .= " AND a.reff_name='$nama_pasien'";
		  $addsql2 .= " AND a.nama_pasien ILIKE '%$nama_pasien%'";
		}

		$tglcek = explode("-",$tgl1);				
		$tglstart = $tglcek[2]."-".$tglcek[1]."-".$tglcek[0];
					
		$tglcek = explode("-",$tgl2);				
		$tglend = $tglcek[2]."-".$tglcek[1]."-".$tglcek[0];
		
		if($this->get_var('aksi')=='ok')
		{			
/*			$sql = "SELECT a.gltid,a.trans_date,b.reff_name			
					FROM gl_transdetail a
					LEFT JOIN gl_trans b ON (a.gltid=b.gltid)				
							WHERE 
							a.gttid IS NOT NULL AND a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL 						
							AND a.kode_satuan IS NOT NULL AND a.gttid=10
							$addsql												
				AND DATE(a.trans_date) BETWEEN '$tglstart' AND '$tglend' $addsql2
				GROUP BY a.gltid,a.trans_date,b.reff_name";*/			
			$sql = "SELECT  b.status,a.kode_trans,a.nama_pasien,a.tanggal,a.no_resep,c.pid as noreg
					,f.class_name,f.room_location, e.ph_nr1,c.ifirm_id,e.name_real as dokter,c.no_reg,f.hcid
					,c.doctor_id as dr_id,c.current_bed_nr as hbid,g.name_short,c.is_inpatient
					,b.kode_brg,b.nama_barang,(b.banyak*b.jumlah*b.duration::integer) as total_dokter
					,(select COALESCE(sum(x.banyak),0) from transaksi z, transaksi_d x
					where z.kode_trans = x.kode_trans and z.kode_trans_daily = a.kode_trans
					and x.kode_brg = b.kode_brg) as total_apotek
					FROM transaksi_daily a 
					JOIN transaksi_daily_d b ON (a.kode_trans=b.kode_trans) 
					JOIN regpatient c ON (a.noreg_new=c.no_reg) 
					JOIN person e ON (a.kode_dr=e.pid AND is_doctor='t') 
					JOIN vhotel_allbed f ON (c.current_bed_nr = f.hbid) 
					LEFT JOIN department g ON (g.did=c.current_bed_nr) 
					WHERE c.is_discharged='f' AND a.is_template IS FALSE 
					--AND DATE(h.tanggal) BETWEEN '$tglstart' AND '$tglend' 
					$addsql2
					ORDER BY a.kode_trans";
									  
			$rs  = $base->dbQuery($sql);   					
			
			#echo  $sql;
									  
			$p = new TeraNavbar($base);
			$p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
			if ($this->get_var('xls') == 'yes')
			{
			  $rs = $base->dbquery($sql); //ngga ada paging
			}
			else
			{
			  $rs = $base->dbquery($sql); //$p->Execute($sql,($base->kcfg['maxnum']*2),($base->kcfg['maxnum']*2));
			}  
			
			while (!$rs->EOF)
			{
				$rowcount ++;
				break;
			}
			
			if ($rowcount>0)
			{
				$rs = $rs;
			}			
			
			$tpl->assign('PREVNEXT','');
			//$rs = $base->dbquery($sql);
			if ($rs->EOF)
			{
			  $tpl->Assign('row','');
			}

			$tpl->assign("TITLE", $base->getLang('Outstanding Daily Resep'));
			
				
			loadclass('dateparse');
			$dp = new dateparse;
			$i = 1;
			$kode_trans = '';
			while (!$rs->EOF)
			{				
				$tgl = date('Y-m-d',strtotime($rs->fields['tanggal']));
				$gltid = $rs->fields['gltid'];
				if($rs->fields['is_inpatient']=='t') 
				{
					$asal = $base->getLang('Rawat Inap');
					$asl = 'ip';
					$harga = '';
				} 
				else if($rs->fields['pid']==0) 
				{
					$asal = $base->getLang('OTC');
					$asl = 'otc';
					$harga = $this->format_money($base,$total);
				}
				else
				{
					$asal = $base->getLang('Rawat Jalan');
					$asl = 'op';
					$harga = $this->format_money($base,$total);
				}
					
				
				if ($this->get_var('xls') != 'yes')
				{   
					$edit_ref="<a href=\"javascript:void(0);\" onclick=\"editThis('".$tgl."',".$gltid.",".$kode_trans.",".$rs->fields['no_reg'].",'".$asl."','edit_resep',".$kode_gk.");\"><img src=\"images/icon/note.gif\" border=\"0\" title=\"Edit Resep\" alt=\"Edit Resep\"></a>";
					$del_ref="<a href=\"javascript:void(0);\" onclick=\"cancelResep(".$gltid.",".$kode_trans.",".$rs->fields['no_reg'].",'".$asl."');\"><img src=\"images/icon/rejected.gif\" border=\"0\" title=\"Cancel Resep\" alt=\"Cancel Resep\"></a>";
					$prev_ref="<a href=\"javascript:void(0);\" onclick=\"NewWindow('?mod=resep_pasien_noheader&cmd=printPreview&tgl=".$tgl."&kode=".$kode_trans."&mode=printPreview&gltid=".$gltid."&kode_gk=".$kode_gk."&asl=".$asl."&".MYSID."', 'DaftarDosis', 1024, 800, 'yes');\"><img src=\"images/icon/PrintPreview.gif\" border=\"0\" title=\"Print Preview\" alt=\"Print Preview\"></a>";
					$etiket="<a href=\"javascript:void(0);\" onclick=\"NewWindow('?mod=resep_pasien_noheader&cmd=jmlPrint&tgl=".$tgl."&kode=".$kode_trans."&mode=printEtiket&gltid=".$gltid."&kode_gk=".$kode_gk."&asl=".$asl."&".MYSID."', 'etiket', 800, 400, 'yes');\"><img src=\"images/icon/tb_print.png\" border=\"0\" title=\"Print Etiket\" alt=\"Print Etiket\"></a>";
					$lresep="<a href=\"javascript:void(0);\" onclick=\"NewWindow('?mod=resep_pasien_noheader&cmd=printResep&tgl=".$tgl."&kode=".$kode_trans."&mode=printResep&gltid=".$gltid."&kode_gk=".$kode_gk."&asl=".$asl."&".MYSID."', 'resep', 1024, 800, 'yes');\"><img src=\"images/icon/printButton.png\" border=\"0\" title=\"Print Salinan Resep\" alt=\"Print Salinan Resep\"></a>";
				}
				
				$status = $rs->fields['status'];
				if($rs->fields['status']=='-' && ($rs->fields['total_dokter']==$rs->fields['total_apotek']))
				{
					$status = 'SELESAI';
				}
				
				if($kode_trans != $rs->fields['kode_trans'])
				{					
					$tpl->assignDynamic('row', array(
						'VNO'       => $i,
						'VNAMA'     => $rs->fields['nama_pasien'],
						'VITEM'     => $rs->fields['kode_brg']." - ".$rs->fields['nama_barang'],
						'VTGL'      => $dp->dbtstamp2string($rs->fields['tanggal']),
						//'VFUNGSI'   => $edit_ref."&nbsp;".$prev_ref."&nbsp;".$del_ref."&nbsp;".$etiket."&nbsp;".$lresep,
						'VNORM'		=> $this->get_medical_record_id($rs->fields['noreg']),
						'VNOREG'	=> $rs->fields['no_reg'],
						'VNORESEP' 	=> $rs->fields['no_resep'],
						'VDOKTER'	=> $this->_get_doctor_name($base,$rs->fields['doctor_id']),
						'VPENJAMIN' => $rs->fields['ifirm_name'],
						'VHARGA'	=> $harga,
						'VASAL'		=> $asal,
						'VBERIDOKTER' => $rs->fields['total_dokter'],
						'VBERIAPOTEK' => $rs->fields['total_apotek'],
						'VPRINT'	=> '<input type="text" name="jml['.$i.']" id="jml['.$i.']" value="1" size="1" style="text-align:right">',
						'VSISA'		=> ($rs->fields['total_dokter']-$rs->fields['total_apotek']),
						'VSTATUS'	=> $status
					));
					$tpl->parseConcatDynamic('row');
					$i++;
				}
				else
				{
					$tpl->assignDynamic('row', array(
						'VNO'       => '',
						'VNAMA'     => '',
						'VITEM'     => $rs->fields['kode_brg']." - ".$rs->fields['nama_barang'],
						'VTGL'      => '',
						//'VFUNGSI'   => '',
						'VNORM'		=> '',
						'VNOREG'	=> '',
						'VNORESEP' 	=> '',
						'VDOKTER'	=> '',
						'VPENJAMIN' => '',
						'VHARGA'	=> '',
						'VASAL'		=> '',
						'VBERIDOKTER' => $rs->fields['total_dokter'],
						'VBERIAPOTEK' => $rs->fields['total_apotek'],
						'VPRINT'	=> '',
						'VSISA'		=> ($rs->fields['total_dokter']-$rs->fields['total_apotek']),
						'VSTATUS'	=> $status
					));
					$tpl->parseConcatDynamic('row');
				}
			  
			  $kode_trans = $rs->fields['kode_trans'];
			  //$tpl->parseConcatDynamic('row');
			  $rs->moveNext();
			  
			}
		  }
		  else
		  {
			  $tpl->Assign(array('row'=>'','TITLE'=>$base->getLang('Outstanding Daily Resep'),'PREVNEXT'=>''));
		  }
		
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
	}/*}}}*/	
	
	function sub_jmlPrint($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('print_etiket_preview.html');
		$tpl->defineDynamicBlock(array('row'));
		
		$tgl = $this->get_var('tgl');
		$kode_trans = $this->get_var('kode');
		$gltid = $this->get_var('gltid');
		$mode = $this->get_var('mode');
		$kode_gk = $this->get_var('kode_gk');
		$asl = $this->get_var('asl');
		
		#$base->db->debug = true;
		
		$tpl->Assign(array(
			'No'  => $base->getLang('No'),
			'Nama'	=> $base->getLang('Nama'),
			'signa' => $base->getLang('Signa'),
			'signaplus'	=> $base->getLang('Signa Tambahan'),
			'dosis'	=> $base->getLang('Dosis'),
			'peringatan'	=> $base->getLang('Peringatan'),
			'Nama pasien'	=> $base->getLang('Nama Pasien'),
			'Ward'			=> $base->getLang('Ruangan'),
			'Room'		=> $base->getLang('Departemen'),
			'VTGL' => $tgl,
			'VKODE' => $kode_trans,
			'VGLTID' => $gltid,
			'VKODEGK' => $kode_gk,
			'VASAL' => $asl,
			'SID' => MYSID,
		));
		
		$sql = "SELECT a.kode_trans_d,b.tanggal,a.banyak,b.nama_pasien,e.nama_brg,a.signa,a.signa_tambahan,a.dosis,a.peringatan,b.no_resep,c.pid,c.is_inpatient,c.current_bed_nr as hbid,f.name_short,f.did
				FROM transaksi_d a
				JOIN transaksi b ON (a.kode_trans=b.kode_trans)
				JOIN mst_barang e ON (a.kode_brg=e.kode_brg)
				JOIN regpatient c ON (b.noreg=c.regpid)
				JOIN department f ON (f.did=c.current_dept_nr)
				--LEFT JOIN bill_patient d ON (d.regpid=b.noreg)
				WHERE DATE(b.tanggal) = DATE('$tgl') AND b.kode_trans=$kode_trans AND b.kode_gk=$kode_gk";
		
		$rs = $base->dbQuery($sql);
		
		loadclass('dateparse');
		$dp = new dateparse;
		$i=1;
		while(!$rs->EOF)
		{
				if($rs->fields['is_inpatient']=='t') {
					$sqd = "SELECT class_name || ' ' || bed_prefix FROM vhotel_bed WHERE hbid=".$rs->fields['hbid'];
					//$hcid = $base->dbGetOne("SELECT hcid FROM vhotel_bed WHERE hbid=".$rs->fields['hbid']);
					$vdept = $base->dbGetOne($sqd);
					$asal = $base->getLang('Rawat Inap');
				} else {
					$vdept = $rs->fields['name_short'];
					$asal = $base->getLang('Rawat Jalan');					
					//$hcid = ($rs->fields['did']!='')?$rs->fields['did']:0;
				}	
				
				$nama_pasien = $rs->fields['nama_pasien'];
				//$bpid = ($rs->fields['bpid']=='')?0:$rs->fields['bpid'];
				$obat =  $rs->fields['kode_trans_d'];
				$tpl->assignDynamic('row', array(
						'VNO'	=> $i,
						'VNAMAPASIEN'  => $rs->fields['nama_pasien'],
						'VROOM'		=> $vdept,
						'VTGL'   => $dp->dbtstamp2string($rs->fields['tanggal']),
						'VQTY'		=> number_format($rs->fields['banyak']),
						'VNAMA'	=> $rs->fields['nama_brg'],
						'VDOSIS' 	=> ($rs->fields['dosis']=='')?"****":$rs->fields['dosis'],
						'VSIGNA'	=> ($rs->fields['signa']=='')?"****":$rs->fields['signa'],
						'VSIGNAPLUS' => ($rs->fields['signa_tambahan']=='')?"****":$rs->fields['signa_tambahan'],
						'VWARNING'	=> ($rs->fields['peringatan']=='')?"****":$rs->fields['peringatan'],
						'VRESEP'	=> $rs->fields['no_resep'],
						'VPRINT'	=> '<input type="text" name="jml['.$obat.'][]" id="jml['.$obat.'][]" value="1" size="1" style="text-align:right">',
					));
			$tpl->parseConcatDynamic('row');					
			$rs->moveNext();
			$i++;
		}
		
		$tpl->Assign(array(
			'VPASIEN'  => $nama_pasien,
			'VASAL'	=> $asal,
			'VRUANG' => $vdept,			
		));
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_printPreview($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('transaksi_farmasi_preview.html');
		$tpl1 =& $tpl->defineDynamicBlock('row');
		$tpl2 =& $tpl1->defineDynamicBlock('racikan');
		$kode_trans = $this->get_var('kode_trans');
		$kode_brg = $this->get_var('kode_brg');
		$rowId = $this->get_var('rid');
		$parentId = $this->get_var('parentid');
		$racik = $this->get_var('racik');
		
		// jika klik dari menu clear all session
		if($this->get_var('info')=='clear')
		{			
			$_SESSION['sessPatient'] = null;
			$_SESSION['sessEmployee'] = null;
			$_SESSION['input_brg'] = null;
		}
		
		if($this->get_var('mode')=='printPreview') // jika mode edit maka isi datanya ke session
		{			
			//clear up the session
			$_SESSION['sessPatient'] = array();
			$_SESSION['sessEmployee'] = array();
			$_SESSION['input_brg'] = array();
			
			$tanggal = $this->get_var('tgl');
			$kode_gk = $this->get_var('kode_gk');
			$kode = $this->get_var('kode');
			//$sql = "SELECT a.*,b.* FROM transaksi a, transaksi_d b 
				//		WHERE DATE(a.tanggal) ='$tanggal' AND a.kode_trans=$kode AND kode_gk=$kode_gk";
			$sql = "SELECT a.*,b.*,d.name_short,c.doctor_id AS kode_dr,c.pid,c.is_inpatient,c.ifirm_id,c.current_bed_nr as hbid,d.did,e.resep 
					FROM transaksi_d a
						LEFT JOIN transaksi b ON (b.kode_trans=a.kode_trans)
						JOIN regpatient c ON (b.noreg=c.regpid)
						JOIN department d ON (d.did=c.current_dept_nr)
						LEFT JOIN ops_diagnosa e ON (b.odid=e.odid)
					WHERE 
						DATE(b.tanggal) ='$tanggal' AND b.kode_trans=$kode AND b.kode_gk=$kode_gk";
			#echo $sql;
			$rs = $base->dbQuery($sql);
			
			if($rs->EOF)
			{
				$tpl->Assign('Error','Tidak ada Data');
			}
			$i = 1;
			$k = 0;
			while(!$rs->EOF)
			{			
				$noreg = $base->dbGetOne("SELECT no_reg FROM regpatient WHERE regpid='{$rs->fields['noreg']}'");
				
				if($rs->fields['is_inpatient']=='t') {
					$sqd = "SELECT class_name || ' ' || bed_prefix FROM vhotel_bed WHERE hbid=".$rs->fields['hbid'];
					$hcid = $base->dbGetOne("SELECT hcid FROM vhotel_bed WHERE hbid=".$rs->fields['hbid']);
					$vdept = $base->dbGetOne($sqd);
					$asal = $base->getLang('Rawat Inap');
				} else {
					$vdept = $rs->fields['name_short'];
					$asal = $base->getLang('Rawat Jalan');
					//$hcid = 0;//$rs->fields['did'];
					$hcid = ($rs->fields['did']!='')?$rs->fields['did']:0;
				}
				
					$patient = array();
					$patient['norm'] = $this->get_medical_record_id($rs->fields['pid']);
					$patient['no_reg'] = $noreg;
					$patient['nama_pasien'] = $rs->fields['nama_pasien'];
					$patient['no_telp'] = $rs->fields['notlp'];
					$patient['asal_pasien'] = $rs->fields['asal_pasien'];
					if($rs->fields['ifirm_id']==0 || $rs->fields['ifirm_id']=='')
					{ 
						$tipe = 'PASIEN UMUM';
						$ifirm_name = '';
					}
					else 
					{
						$tipe = 'PASIEN PERUSAHAAN';
						$ifirm_name = $this->get_firm_name($base,$rs->fields['ifirm_id']);
					}		
					$patient['tipe_pasien'] = $tipe;
					$patient['dept'] = $vdept;
					$patient['penjamin'] = $ifirm_name;
					$patient['dr_id'] = $rs->fields['kode_dr'];
					$patient['dr_luar'] = $rs->fields['dr_luar'];
					$patient['hcid'] = $hcid;
					$patient['ifirm_id'] = $rs->fields['ifirm_id'];						
					$patient['jml_lbr_resep'] = $rs->fields['jml_lbr_resep'];
					$patient['resep'] = $rs->fields['resep'];
				if($rs->fields['kode_brg']=='OBT00000')
				{
					$data = array();
					$data['srowId'] = "node-".($i);
					$data['kode_brg']   = '';
					$data['nama']   = $rs->fields['nama_barang'];
					$data['nama_brg']   = $rs->fields['nama_barang'];
					$data['qty']    	= number_format($rs->fields['banyak']);
					$data['tuslah']    	= str_replace('.00','',$rs->fields['embalase']);
					$data['kode_satuan'] = $rs->fields['kode_satuan'];
					$data['harga']    	= $rs->fields['harga_satuan'];
					$data['jamin']		=	$rs->fields['is_dijamin'];
					$subtotal = $data['qty'] * $data['harga'];
					$data['subtotal']  	= $subtotal;
					$data['stok_akhir'] = '';
					$data['signa'] = $rs->fields['signa'];
					$data['signaplus'] = $rs->fields['signa_tambahan'];
					$data['dosis'] = $rs->fields['dosis'];
					$data['warning'] = $rs->fields['peringatan'];
					
					// list obat/barang
					$_SESSION['input_brg'][$k]['racikan'][] = $data;
				}
				else
				{				
					$data = array();
					$data['srowId'] = "node-".$i;
					$data['kode_brg']   = $rs->fields['kode_brg'];
					$data['nama_brg']   = $rs->fields['nama_barang'];
					$data['qty']    	= number_format($rs->fields['banyak']);
					$data['tuslah']    	= str_replace('.00','',$rs->fields['embalase']);
					$data['kode_satuan'] = $rs->fields['kode_satuan'];
					$data['harga']    	= $rs->fields['harga_satuan'];
					$data['jamin']		=	$rs->fields['is_dijamin'];
					$subtotal = $data['qty'] * $data['harga'];
					$data['subtotal']  	= $subtotal;
					$data['stok_akhir'] = '';
					$data['signa'] = $rs->fields['signa'];
					$data['signaplus'] = $rs->fields['signa_tambahan'];
					$data['dosis'] = $rs->fields['dosis'];
					$data['warning'] = $rs->fields['peringatan'];
					
					// list obat/barang
					$_SESSION['input_brg'][] = $data;
				}
				if($rs->fields['asal_pasien']=='OTC')
				{	
					// patient
					$_SESSION['sessEmployee'][] = $patient;
				}
				else
				{
					// patient
					$_SESSION['sessPatient'][] = $patient;				
				}
				
				//print_r($patient);
				$sqlpuyer = "SELECT a.* FROM transaksi_puyer_d a
								JOIN transaksi_d b ON (b.kode_trans_d=a.kode_trans_d)
								WHERE b.kode_trans_d=".$rs->fields['kode_trans_d'];
				$res = $base->dbQuery($sqlpuyer);
				
				if($res->numRows()>0)
				{
					$j=1;
					$arr = array();
					$nomor = ++$i;
					while(!$res->EOF)
					{						
												
						if($res->fields['kode_brg']!='OBT00000') $arr['parentId'] = "node-".($nomor-1);
						$arr['srowId'] = ($res->fields['kode_brg']=='OBT00000')?"node-".($nomor):"node-".($nomor-1)."-".$j;
						$arr['nama'] = $res->fields['nama_barang'];
						$arr['kode_brg']   = ($res->fields['kode_brg']=='OBT00000')?'':$res->fields['kode_brg'];
						$arr['nama_brg']   = $res->fields['nama_barang'];
						$arr['qty']    	=  number_format($res->fields['banyak']);
						$arr['tuslah']    	= str_replace('.00','',$res->fields['embalase']);				
						$arr['kode_satuan']	= $res->fields['kode_satuan'];
						$arr['harga']    	=  $res->fields['harga_satuan'];
						$arr['jamin']    	=  $res->fields['is_dijamin'];	
						$subtotal = $arr['qty'] * $arr['harga'];
						$arr['subtotal']  	= $subtotal;						
						$arr['signa'] = '';
						$arr['signaplus'] = '';
						$arr['dosis'] = '';
						$arr['warning'] = '';

						$_SESSION['input_brg'][$k]['racikan'][] = $arr;
						$j++;
						
						$res->moveNext();
					}
				}
				
				$i++;
				$k++;
				$rs->moveNext();
			}
			/*echo '<pre>';
			print_r($_SESSION['sessEmployee']);
			echo '</pre>';*/
		}
		
		//echo '<pre>';
		///print_r($_SESSION['input_brg']);
		//echo '</pre>';
		$image = '';
		$errms = '';		
		$def_row = '<tr id="node-0">									
						<td type="ro">1</td>
						<td type="ro"></td>
						<td type="ch" style="text-align:center"></td>
						<td type="ro"></td>
						<td type="ro"></td>
						<td id="kdsatuan" type="ro"></td>
						<td align="right" type="ro"></td>
						<td type="ro" align="right"></td>
						<td align="right" type="ro[=c4*c6]"></td>
						<td type="ro"></td>
						<td type="ro"></td>
						<td type="ro"></td>									
						<td type="ro"></td>
						<td style="display:none;" type="ro"></td>
						<td style="display:none;" type="ro"></td>
						<td style="display:none;" type="ro"></td>
					</tr>';
		//$def_row = '';
		/*	echo '<pre>';
			print_r($this->S);			
			echo '</pre>';
		*/	
			#echo '<br>kadieu</b>';
						
			foreach ($_SESSION['input_brg'] as $k=>$v) 
			{
				$racikan_header='';
				if($v['kode_brg']=='OBT00000') $racikan_header = '#';
				$vrow = '<tr id="'.$v['srowId'].'">										
					<td type="ro">'.($k+1).'</td>
					<td type="ro">'.$racikan_header.'</td>
					<td type="ch" style="text-align:center"></td>
					<td type="ro">'.$v['nama_brg'].'</td>
					<td type="ro">'.$v['qty'].'</td>
					<td id="kdsatuan" type="ro">'.$v['kode_satuan'].'</td>
					<td align="right" type="ro">'.$v['harga'].'</td>
					<td type="ro" align="right">'.$v['tuslah'].'</td>
					<td align="right" type="ro">'.$v['subtotal'].'</td>
					<td type="ro">'.$v['signa'].'</td>
					<td type="ro">'.$v['signaplus'].'</td>
					<td type="ro">'.$v['dosis'].'</td>
					<td type="ro">'.$v['warning'].'</td>										
					<td style="display:none;" type="ro">'.$v['kode_brg'].'</td>
					<td style="display:none;" type="ro">'.$v['reff_date'].'</td>
					<td style="display:none;" type="ro">'.$v['jamin'].'</td>
					</tr>';
						
				if($v['kode_brg']!='')
				{
					$tpl->assignDynamic('row',array('VROW' => $vrow));
				}
				else
				{
					$tpl->assignDynamic('row',array('VROW' => ''));
				}
				//if($this->get_var('mode')=='edit_resep' || $this->get_var('md')=='edit_resep') $k=($k+1);
				if($v['racikan'] && is_array($v['racikan'])) 
				{
					$head = ++$k;
					foreach ($v['racikan'] as $kk=>$vv) 
					{
						$count = ++$k;													
						if($vv['parentId']!='') // isi detail racikan
						{
							//$tambahan = '-'.$racik.'" class="'.($kk+1).'" title="'.$vv['parentId'];
							$trId = $vv['srowId'].'" class="'.($kk+1).'" title="'.$vv['parentId'];
							$image = '<img src="images/tree1.gif" border="0" style="border:none;">';
							$nomor = ($head).'.'.($kk);
							$nama = $vv['nama_brg'];							
						}
						elseif($vv['parentId']=='')
						{
							// header racikan
							//$tambahan = '" class="'.($kk+1).'" title="'.$vv['srowId'];							
							$trId = $vv['srowId'].'" class="'.($kk+1).'" title="'.$vv['srowId'];
							$image = $head;
							$nomor = '';
							$nama = $vv['nama'];							
						}
												
						//$this->_updateSessions2($v['racikan']);							
						//$vracikan_blank = '<tr id="'.$vv['srowId'].$tambahan.'">
						$vracikan_blank = '<tr id="'.$trId.'">									
							<td type="ro">'.$image.'</td>
							<td type="ro">'.$nomor.'</td>
							<td type="ch" style="text-align:center"></td>
							<td type="ro">'.$nama.'</td>
							<td type="ro">'.$vv['qty'].'</td>
							<td id="kdsatuan" type="ro">'.$vv['kode_satuan'].'</td>
							<td align="right" type="ro">'.$vv['harga'].'</td>
							<td type="ro" align="right">'.$vv['tuslah'].'</td>
							<td align="right" type="ro">'.$vv['subtotal'].'</td>
							<td type="ro">'.$vv['signa'].'</td>
							<td type="ro">'.$vv['signaplus'].'</td>
							<td type="ro">'.$vv['dosis'].'</td>
							<td type="ro">'.$vv['warning'].'</td>
							<td style="display:none;" type="ro">'.$vv['kode_brg'].'</td>
							<td style="display:none;" type="ro">'.$vv['reff_date'].'</td>
							<td style="display:none;" type="ro">'.$vv['jamin'].'</td>
							</tr>';
						$tpl1->assignDynamic('racikan', array('VRACIKAN' => $vracikan."\r\n".$vracikan_blank));
						$tpl1->parseConcatDynamic('racikan');
					}				
				} 
				else 
				{
					$tpl1->assignDynamic('racikan', array('VRACIKAN' => ''));
					$tpl1->parseConcatDynamic('racikan');
				}				
				$tpl->parseConcatDynamic('row');
				$tpl2->emptyParsedPage();
				
			}		
		$this->_static_transaksi_apotek($base, $tpl);
		$this->_dynamic_transaksi_apotek($base, $tpl, $rs);
		$this->tpl = $tpl;
	}/*}}}*/
	
	
	function sub_printEtiket($base)
	{
		$tpl = $base->_get_tpl('printEtiket.html');
		$tpl->defineDynamicBlock(array('row'));
		
		#$base->db->debug = true;
		
		$tgl = $this->get_var('tgl');
		$kode_trans = $this->get_var('kode_trans');
		$gltid = $this->get_var('gltid');
		$mode = $this->get_var('mode');
		$kode_gk = $this->get_var('kode_gk');
		$print = $this->get_var('jml');
		
		
		$sql = "SELECT h.desc,h.desc2,h.satuan,g.otoritas_d
				,c.no_reg,a.kode_trans_d,b.tanggal,a.banyak
				,b.nama_pasien,e.nama_brg
				,(SELECT x.sdesc FROM signa x WHERE lower(x.scode)=lower(a.signa)) AS signa
				,(SELECT x.sdesc FROM signa x WHERE lower(x.scode)=lower(a.signa_tambahan)) AS signa_tambahan
				,(SELECT x.sdesc FROM signa x WHERE lower(x.scode)=lower(a.dosis)) AS dosis
				,(SELECT x.sdesc FROM signa x WHERE lower(x.scode)=lower(a.peringatan)) AS peringatan
				,b.no_resep,c.pid,c.is_inpatient
				,c.current_bed_nr as hbid,f.name_short,f.did
				FROM transaksi_d a
				JOIN transaksi b ON (a.kode_trans=b.kode_trans)				
				JOIN mst_otoritas_d g ON (b.kode_gk = g.kode_otoritas_d)
				JOIN mst_barang e ON (a.kode_brg=e.kode_brg)
				JOIN mst_satuan h ON (h.kode_satuan=e.kode_satuan AND h.kode_satuan=a.kode_satuan)
				JOIN regpatient c ON (b.noreg=c.regpid)
				JOIN department f ON (f.did=c.current_dept_nr)
				--LEFT JOIN bill_patient d ON (d.regpid=b.noreg)
				WHERE DATE(b.tanggal) = DATE('$tgl') AND b.kode_trans=$kode_trans AND b.kode_gk=$kode_gk";
		
		$rs = $base->dbQuery($sql);
		
		loadclass('dateparse');
		$dp = new dateparse;
		
		while(!$rs->EOF)
		{
				if($rs->fields['is_inpatient']=='t') {
					$sqd = "SELECT class_name,bed_prefix FROM vhotel_bed WHERE hbid=".$rs->fields['hbid'];
					//$hcid = $base->dbGetOne("SELECT hcid FROM vhotel_bed WHERE hbid=".$rs->fields['hbid']);
					$vdept = $base->dbQuery($sqd);
					$asal = $base->getLang('Rawat Inap');
					$norm = "[".$rs->fields['no_reg']."]";//$this->get_medical_record_id($rs->fields['pid']);
					$vward = "Farmasi ". $asal . " / " .$vdept->fields['bed_prefix']. " / " . $vdept->fields['class_name'] . " / ". $rs->fields['otoritas_d'];
				} else {
					$vdept = $rs->fields['name_short'];
					$asal = $base->getLang('Rawat Jalan');					
					$norm = "[".$rs->fields['no_reg']."][".$this->get_medical_record_id($rs->fields['pid'])."]";
					//$hcid = ($rs->fields['did']!='')?$rs->fields['did']:0;
					$vward = $rs->fields['otoritas_d'];
				}		
			
			//$bpid = ($rs->fields['bpid']=='')?0:$rs->fields['bpid'];
			//if($rs->fields['kode_trans_d']==$print[$rs->fields['kode_trans_d']]
			for($i=0;$i<$print[$rs->fields['kode_trans_d']][0];$i++)
			{
				$tpl->assignDynamic('row', array(
						'VNAMAPASIEN'  => $rs->fields['nama_pasien'],
						'VNORM'     => $norm,
						'VASAL'      => $asal,
						'VROOM'		=> $vdept,
						'VWARD'		=> $vward,						
						'VTGL'   => $dp->dbtstamp2string($rs->fields['tanggal']),
						'VQTY'		=> number_format($rs->fields['banyak']),
						'VNMOBAT'	=> $rs->fields['nama_brg'],
						'VDOSIS' 	=> ($rs->fields['dosis']=='')?"****":$rs->fields['dosis'],
						'VSIGNA'	=> ($rs->fields['signa']=='')?"****":$rs->fields['desc']." ".$rs->fields['signa']." ".$rs->fields['satuan']." ".$rs->fields['desc2'],
						'VSIGNAPLUS' => ($rs->fields['signa_tambahan']=='')?"****":$rs->fields['signa_tambahan'],
						'VWARNING'	=> ($rs->fields['peringatan']=='')?"****":$rs->fields['peringatan'],
						//'VPOSTING'	=> ($this->get_patient_bill_no($base, $bpid)=='empty')?'':$this->get_patient_bill_no($base, $bpid),
						'VRESEP'	=> $rs->fields['no_resep'],						
					));
				$tpl->parseConcatDynamic('row');
			}
			
			
			$rs->moveNext();
		}
		
		$tpl->Assign(array(	
			'ward'	=> $base->getLang('Farmasi'),
			'tgl'	=> $base->getLang('Tgl'),
			'posting' => $base->getLang('No. Kwitansi'),
			'resep'	=> $base->getLang('No. Resep'),
			'qty'	=> $base->getLang('Qty'),
		));
		
		$this->tpl = $tpl;
	}
	
	function sub_autoComplete($base)
	{
		$q = $this->get_var('q');
		$sql = "select name_real FROM person where pid > 2";
		$rs = $base->dbQuery($sql);
				
		//$result = '';
		
		while(!$rs->EOF)
		{
			//$result .= $rs->fields['name_real'] . ';';
			if (strpos(strtolower($rs->fields['name_real']), $q) !== false) {
				echo $rs->fields['name_real']."\n";				
			}
			$rs->moveNext();
		}
		
		//$result .= '';
		
		//$result = split(';',$result);
		//print_r($result);
		die;
	}
	
	function sub_printResep($base)
	{
		$tpl = $base->_get_tpl('print_copy_resep.html');
		$tpl1 =& $tpl->defineDynamicBlock('row');		
		
		#$base->db->debug = true;
		
		loadclass('dateparse');
		$dp = new dateparse;
		
		$tgl = $this->get_var('tgl');
		$kode_trans = $this->get_var('kode');
		$gltid = $this->get_var('gltid');
		$mode = $this->get_var('mode');
		$kode_gk = $this->get_var('kode_gk');
		
		$s = "SELECT a.nama_user,b.pid,a.nama_pasien,a.noreg, b.no_reg,a.tanggal,b.doctor_id,a.no_resep,b.alamat_bebas,EXTRACT(year from AGE(NOW(), c.date_birth)) as umur
				FROM transaksi a, regpatient b, person c
				where b.pid=c.pid AND a.noreg=b.regpid AND a.kode_trans=$kode_trans";
		$pasien = $base->dbQuery($s);
		
		$apoteker = $base->dbGetOne("SELECT data FROM configs WHERE confname='apoteker'");
		$sp = $base->dbGetOne("SELECT data FROM configs WHERE confname='apotek_sp'");
		
		$tpl->Assign(array(
			'VNORM'     => $this->get_medical_record_id($pasien->fields['pid']),
			'VREG'	=> $pasien->fields['no_reg'],
			'VNAMA_PASIEN' => $pasien->fields['nama_pasien'],
			'VALAMAT'	=> $pasien->fields['alamat_bebas'],
			'VTGL'   => $dp->dbtstamp2string($pasien->fields['tanggal']),
			'VDOC'	=> $this->_get_doctor_name($base, $pasien->fields['doctor_id']),
			'VRESEP'	=> $pasien->fields['no_resep'],
			'VUMUR'		=> $pasien->fields['umur'],
			'VNOW'		=> $dp->dbtstamp2string(date('Y-m-d')),
			'VUSER'		=> $apoteker,//$pasien->fields['nama_user'],
			'SP'		=> $sp,
		));
		
		
		$sql = "SELECT 
				b.kode_trans_d,
				CASE WHEN a.kode_brg='OBT00000' THEN b.nama_barang ELSE c.nama_brg END AS nama_brg,
				CASE WHEN a.kode_brg='OBT00000' THEN b.banyak ELSE abs(a.vol) END as jml,
				a.kode_satuan,
				b.signa,
				a.subid
				FROM gl_transdetail a
				LEFT JOIN transaksi_d b ON (a.gttid_type=b.kode_trans_d)
				--LEFT JOIN signa d ON (trim(b.signa)=trim(d.sdesc))
				LEFT JOIN mst_barang c ON (a.kode_brg=c.kode_brg)				
				WHERE a.kode_gk=$kode_gk AND b.kode_trans=$kode_trans 
				AND a.gttid=10 AND a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL 
				AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL		
				ORDER BY a.gltdid,a.subid DESC";
		#echo "<pre>".$sql."</pre>";
		$rs = $base->dbQuery($sql);
		
	
		while(!$rs->EOF)
		{								
			$scode = $base->dbGetOne("SELECT scode FROM signa WHERE sdesc='".$rs->fields['signa']."'");
			$tpl->assignDynamic('row', array(
					'VNAMAPASIEN'  => $rs->fields['nama_pasien'],					
					'VASAL'      => $asal,					
					'VQTY'		=> $this->romanNumerals(number_format($rs->fields['jml'])),
					'VNAMA_OBAT'	=> ($rs->fields['kode_trans_d']==$kode_trans_d)?"&nbsp;&nbsp;&nbsp;&nbsp;".$rs->fields['nama_brg']:$rs->fields['nama_brg'],
					'VDOSIS' 	=> ($rs->fields['dosis']=='')?"****":$rs->fields['dosis'],
					'VSIGNA'	=> ($rs->fields['signa']=='')?"****":$rs->fields['signa'],
					'VSIGNAPLUS' => ($rs->fields['signa_tambahan']=='')?"****":$rs->fields['signa_tambahan'],
					'VWARNING'	=> ($rs->fields['peringatan']=='')?"****":$rs->fields['peringatan'],					
					'VRESEP'	=> $rs->fields['no_resep'],
					'VSATUAN'	=> $rs->fields['kode_satuan'],					
				));			 			  			  
			$tpl->parseConcatDynamic('row');
			
			$kode_trans_d = $rs->fields['kode_trans_d'];
			
			$rs->moveNext();
			
			
		}		
		$this->tpl = $tpl;
	}	
	
	function romanNumerals($num)/*{{{*/ 
	{
		$n = intval($num);
		$res = '';
		 /*** roman_numerals array  ***/
		$roman_numerals = array(
					'M'  => 1000,
					'CM' => 900,
					'D'  => 500,
					'CD' => 400,
					'C'  => 100,
					'XC' => 90,
					'L'  => 50,
					'XL' => 40,
					'X'  => 10,
					'IX' => 9,
					'V'  => 5,
					'IV' => 4,
					'I'  => 1
		);
		
		foreach ($roman_numerals as $roman => $number) 
		{
			/*** divide to get  matches ***/
			$matches = intval($n / $number);
			 /*** assign the roman char * $matches ***/
			$res .= str_repeat($roman, $matches);
			 /*** substract from the number ***/
			$n = $n % $number;
		}
 		/*** return the res ***/
		return $res;
    }/*}}}*/
		
	function sub_acknowledge($base)/*{{{*/
	{
		if($this->get_var('odid')!='')
		{
			$sql = "UPDATE ops_diagnosa SET STATUS_RESEP='t', IS_CHECK_RESEP=TRUE WHERE odid=".$this->get_var('odid');
			$ok = $base->dbQuery($sql);

			echo 'OK';
		}
		die;
	}/*}}}*/
		
	// search multidimention array
	function multidimArrayLocate($array, $text)/*{{{*/
	{
		$arrayResult = array();
		foreach($array as $key => $arrayValue){
			if (is_array($arrayValue)){
				if ($key == $text) $arrayResult[$key] = $arrayValue;
				$temp[$key] = $this->multidimArrayLocate($arrayValue, $text);
				if ($temp[$key]) $arrayResult[$key] = $temp[$key];
			}
			else{
				if ($key == $text) $arrayResult[$key] = $arrayValue;
			}
		}
		return $arrayResult;
	}/*}}}*/
}
