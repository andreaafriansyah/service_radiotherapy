<?php
/**
  * @author Antio <antio_7@yahoo.com>
   
*/
loadClass('dateparse');
class report extends MasterData_Admin
{
  	var $modname = 'Report IT';
	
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
	
	function sub_report_asset_it($base)
	{
		$is_excel = $this->get_var('is_excel');
		$aitid = $this->get_var('aitid','');
		
		$sqltype = "select name, aitid from asset_it_type ";
		$ti = $base->dbQuery($sqltype);
		$type = $ti->getMenu2('aitid', $aitid, true, false, 0, 'class="textbox" onChange="form_report_asset.submit();"');
		
		
		$kat = ( $aitid!= '')?" and a.aitid=".$aitid:"";
		//sql select
		$sql = "SELECT a.name,a.description,a.serial_number,a.merk,a.is_fixed_asset,a.received_date, a.fixed_asset_code,b.name as location,c.name as costcenter,d.name as type
				FROM 	asset_it a,location b,cost_center c, asset_it_type d
				WHERE	a.lid=b.lid and a.aitid = d.aitid and a.ccid = c.ccid $kat 
				order by  a.received_date";
		
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_asset_it.xls');
			$tpl=$base->_get_tpl('report_asset_it_excel.html');
			
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
			$rs = $base->dbquery($sql);
		}
		else
		{
			$tpl = &$base->_get_tpl('report_asset_it.html');
			$rss= $base->db->Execute($sql);
			$count_row= $rss->RecordCount();
			$link = "cmd=report_asset_it&aitid=".$aitid;
      		global $QUERY_STRING;
      		$QUERY_STRING = $link; 
	  
	  		
			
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
			}
			else
			{
				$tpl->assign('PREVNEXT','');
			}
		}
		$this->info_rs($base, $tpl);
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		
		if ($rs->EOF)
		{
			$tpl->assign('KET',''.$base->getLang('Data Asset IT Masih Kosong').'!');
			$tpl->assign('row',$base->getLang('Data Tidak Ada'));
		}
		else
		{
			$n=1;
			while(!$rs->EOF) 
			{
				if($rs->fields['is_fixed_asset']=='t') $isfa="".$base->getLang('Ya')."";
				else $isfa="".$base->getLang('Tidak')."";
				
				$receivedate = split(" ",$rs->fields['received_date']);
			
				$tpl->assignDynamic('row', array(
					'NO'			=>	$n++,
					'VNAMEASSET'	=>	$rs->fields['name'],
					'VDESCRIPTION'	=>  $rs->fields['description'],
					'VISFA'			=>	$isfa,
					'VFACODE'		=>  $rs->fields['fixed_asset_code'],
					'VLOCATION'		=>	$rs->fields['location'],
					'VTYPE'			=>	$rs->fields['type'],
					'VCOSTCENTER'	=>	$rs->fields['costcenter'],
					'VMERK'			=>  $rs->fields['merk'],
					'VSERIALNUMBER'	=>	$rs->fields['serial_number'],
					'VRECEIVEDDATE' =>	$receivedate[0],
				));
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		
		$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'?mod=masterdata_admin_report&cmd=report_asset_it&is_excel=1&aitid='.$aitid.'&'.MYSID.'\');"  class="buttons">';
				
		$tpl->assign(array(
				'ASSET NAME'		=> $base->getLang('Nama'),
				'DESCRIPTION'		=>  $base->getLang('Keterangan'),
				'MERK'				=> $base->getLang('Merk'),
				'SERIAL NUMBER'		=> $base->getLang('Nomor Seri'),
				'FIXED ASSET'		=> $base->getLang('Fixed Asset'),
				'FIXED ASSET CODE'	=>  $base->getLang('Kode Fixed Asset'),
				'RECEIVED DATE'		=> $base->getLang('Tanggal Terima'),
				'TYPE'				=>  $base->getLang('jenis'),
				'LOCATION'			=>  $base->getLang('lokasi'),
				'COST CENTER'		=> $base->getLang('Cost Center'),
				'SID'				=>	MYSID,
				'SAVE_TO_EXCEL'		=>	$save_to_excel,
				'Tampil'			=>$base->getLang('Tampil'),
				'Tutup'				=>$base->getLang('tutup'),
				'STYPE' 			=> $type,
				'VAITID'  			=> $aitid,
		));	
		
		$this->tpl=$tpl;
    }
	
	function sub_report_montly_complain_it($base)
	{
		$is_excel = $this->get_var('is_excel');
		$m=$this->get_var('m');		
		$y=$this->get_var('y');
		
		
		
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_montly_complain_it.xls');
			$tpl=$base->_get_tpl('report_montly_complain_it.html');
			
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
			$rs = $base->dbquery($sql);
		}
		else
		{
			$tpl = &$base->_get_tpl('report_montly_complain_it.html');
		}
	
		$tpl->defineDynamicBlock('tgl');
		
		
		if (!$m) $m=date("n");
		if (!$y) $y=date("Y");
		$tpl->assign('m',$m);
	    $tpl->assign('y',$y);
		$d1=1;
		if (intval($y)%4==0) {//tahun kabisat
			if (intval($m)%2==0){
				(intval($m)==2)?($d2=29):($d2=30);
			}
			else{
				$d2=31;
			}				
		}
		else{			
			if (intval($m)%2==0){
				(intval($m)==2)?($d2=28):($d2=30);
			}
			else{
				$d2=31;
			}
		}
		
		//bulan&tahun
		$tgls .= "<select name=\"m\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m)."</select>&nbsp;-&nbsp;\r\n";
	    $tgls .= "<select name=\"y\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";
	    $tpl->assign('BLN',$tgls);	
			
		$day = date('d',mktime(0,0,0,$m+1,0,$y));
		$month = date('F',mktime(0,0,0,$m+1,0,$y));					
		
		$tpl->assign(array(
			'COLS'		=> $day,
			'TOTAL'		=> $base->getLang('Total'),
			'ASSET_IT' 	=> $base->getLang('Asset IT'),
			'TANGGAL' 	=> $base->getLang('Tanggal'),
			'BULAN'		=> $base->getLang('Bulan'),
			'LAPORAN HARIAN COMPLAIN ASSET IT' => $base->getLang('LAPORAN HARIAN COMPLAIN ASSET IT'),
			'FIXEDASSETCODE' =>  $base->getLang('Kode Fixed Asset'),
			'CLOSE'		=> $base->getLang('Tutup'),
			'SAVE_TO_EXCEL'		=>	$save_to_excel,
			'Tampil'			=>$base->getLang('Tampil'),
			'Tutup'				=>$base->getLang('tutup'),
		));		
		
		$no=1;
		$i=1;
		for($i==1;$i<=$day;$i++){			
			$tpl->assignDynamic('tgl', array(
				'VTANGGAL'	=> $i,						
			));	
			$tpl->parseConcatDynamic('tgl');
			$tg = $y."-".$m."-".$i;
		}
		
		
			
		$tpl1 = & $tpl->defineDynamicBlock('row');
		$tpl2 = & $tpl1->defineDynamicBlock('crow');
		$tpl->defineDynamicBlock('jrow');
		
		$sql="select a.aid,a.name,a.fixed_asset_code from asset_it a where a.is_fixed_asset = 'true'";
			
		$rs = $base->dbQuery($sql);
		$sum = 0;			
       	
		if($rs->EOF)
		{
			$tpl->assign('row',$base->getLang('Data Tidak Ada'));
			$tpl->assign('jrow','');
			$tpl->assign('VTOTAL_P','');
			$tpl->assign('JUMLAH','');
		
		}
		else
		{
			$tpl->assign('JUMLAH',$base->getLang('Total'));
			while(!$rs->EOF){		
								
				$tpl->assignDynamic('row',array(
					'VASSETIT' => $rs->fields['name'],
					'VASSETCODE' => $rs->fields['fixed_asset_code'],
				));
				$j=1;			
				while($j<=$day){								
					$date = mktime(0, 0, 0,$m ,$j , $y);		
					$tg = date("j-n-Y",$date);
				
					$sql2 = "select a.complain from complain_asset_it a where ((date(a.date_complain) <= '$tg'  and  date(a.date_finish) >= '$tg') or (date(a.date_complain) <= '$tg'  and  a.is_finish = 'false')) and a.aid= ".$rs->fields['aid'] ;
										
					
					$rs2 = $base->dbQuery($sql2);		
					$count_row= $rs2->RecordCount();						
					
										
					if($count_row == 0 or $date > time())
					{
						$complain = 'N';
						$width = '5%';
					}
					else
					{
						$complain = $rs2->fields['complain'];
						$width = '20%';
						$sum = $sum+$count_row;	
					}
					
					$tpl1->assignDynamic('crow', array(
						'VCOMPLAIN'	=> $complain,		
						'WIDTH' => $width,			
					));									
					
					$tpl1->parseConcatDynamic('crow');
					$tpl->assignDynamic('row',array(				
						'VTOTAL'	=> $sum,
					));
					$j++;	
					
						
				}											
				$sum=0;								
				$tpl->parseConcatDynamic('row');
				$tpl2->emptyparsedpage();
				$rs->movenext();			
			}		
			
			$c=1;	
			$tot =0;		
			$tot2=0;
			while($c<=$day){								
				$date = mktime(0, 0, 0,$m ,$c , $y);		
				$tg = date("j-n-Y",$date);
					
				
				$sql_jp="select a.aid,a.name from asset_it a where a.is_fixed_asset = 'true'";	
				$rs_jp = $base->dbQuery($sql_jp);			
				
				while(!$rs_jp->EOF){		
					$sql_jp2 = "select count(a.caiid) from complain_asset_it a where ((date(a.date_complain) <= '$tg'  and  date(a.date_finish) >= '$tg') or (date(a.date_complain) <= '$tg'  and  a.is_finish = 'false')) and a.aid= ".$rs_jp->fields['aid'];
					
					$rs_jp2 = $base->dbGetOne($sql_jp2);
					if($date <= time())
					{
						$tot_jp[$tg] = $tot_jp[$tg]+$rs_jp2;		
						$tot = array_sum($tot_jp);		
					}
					else
					{
						$tot = 0;		
					}
					
					$rs_jp->moveNext();
				}			
				$tpl->assignDynamic('jrow', array(
						'VJUMLAH'	=> $tot,
					));										
				$tot2 = $tot2+$tot;
				$tpl->parseConcatDynamic('jrow');
				$tpl->assign('VTOTAL_P',$tot2);
				$tot_jp[$tg]=0;
				$c++;
			}	
		}
		
	
		$this->tpl=$tpl;
	}
	
	
	function sub_report_complain_it_type($base)
	{
		$is_excel = $this->get_var('is_excel');
		$m=$this->get_var('m');		
		$y=$this->get_var('y');
		
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_montly_complain_it.xls');
			$tpl=$base->_get_tpl('report_montly_complain_it_type.html');
			
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
			$rs = $base->dbquery($sql);
		}
		else
		{
			$tpl = &$base->_get_tpl('report_montly_complain_it_type.html');
		}
	
		
		$tpl->assign('m',$m);
	    $tpl->assign('y',$y);
		if (!$m) $m=date("m");
		if (!$y) $y=date("Y");
		$d1=1;
		if (intval($y)%4==0) {//tahun kabisat
			if (intval($m)%2==0){
				(intval($m)==2)?($d2=29):($d2=30);
			}
			else{
				$d2=31;
			}				
		}
		else{			
			if (intval($m)%2==0){
				(intval($m)==2)?($d2=28):($d2=30);
			}
			else{
				$d2=31;
			}
		}
		
		//bulan&tahun
		$tgls .= "<select name=\"m\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m)."</select>&nbsp;-&nbsp;\r\n";
	    $tgls .= "<select name=\"y\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";
	    $tpl->assign('BLN',$tgls);	
			
		$tg = $y."-".$m."-".$d1;
		$tg2 = $y."-".$m."-".$d2;
		
		//sql select
		$sql = "SELECT a.catid,a.name FROM 	complain_type a	";
		$rs = $base->dbQuery($sql);
		
		$tpl->defineDynamicBlock('row');
		
		
		if ($rs->EOF)
		{
			/*$tpl->assign('KET',''.$base->getLang('Data Asset IT Masih Kosong').'!');
			$tpl->assign('row',$base->getLang('Data Tidak Ada'));*/
		}
		else
		{
			$sum =0;
			$n=1;
			while(!$rs->EOF) 
			{
				$sql2 = "select count(a.caiid) from complain_asset_it a where date(a.date_complain) between '$tg' and  '$tg2'  and a.is_finish = 'true' and  a.catid= ".$rs->fields['catid'];
				
				$rs2 = $base->dbGetOne($sql2);	
			
				$sum = $sum + $rs2;
				$tpl->assignDynamic('row', array(
					'VNO'			=>	$n++,
					'VTYPE'		=>	$rs->fields['name'],
					'VTOTAL'	=>  $rs2,
				));
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		
		$tpl->assign(array(
			'TOTAL'		=> $base->getLang('Total'),
			'NO' 	=> $base->getLang('No'),
			'BULAN'		=> $base->getLang('Bulan'),
			'LAPORAN COMPLAIN ASSET IT BERDASARKAN TIPE' => $base->getLang('LAPORAN COMPLAIN ASSET IT BASE ON TYPE'),
			'CLOSE'		=> $base->getLang('Tutup'),
			'SAVE_TO_EXCEL'		=>	$save_to_excel,
			'Tampil'			=>$base->getLang('Tampil'),
			'TYPE'				=>$base->getLang('Tipe'),
			'VTOTAL_P'  =>$sum,
		));		
			
		
		$this->tpl=$tpl;
	}	
	
	function sub_report_asset_it_costcenter($base)
	{
		$is_excel = $this->get_var('is_excel');
		$cost=$this->get_var('ccid');		
		$type=$this->get_var('aitid');
		
		
		$sqltype = "select name, aitid from asset_it_type ";
		$ti = $base->dbQuery($sqltype);
		$typename = $ti->getMenu2('aitid',$this->get_var('aitid'), true, false, 0, 'class="textbox" onChange="form_report_asset.submit();"');
		
		$sqlcost = "select name, ccid from cost_center ";
		$cc = $base->dbQuery($sqlcost);
		$costname = $cc->getMenu2('ccid', $this->get_var('ccid'), true, false, 0, 'class="textbox" onChange="form_report_asset.submit();"');
		
		
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_asset_it_costcenter.xls');
			$tpl=$base->_get_tpl('report_asset_it_costcenter.html');
			
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
			$tpl->assign('DISPLAY2'	, 'none');
			
			$rs = $base->dbquery($sql);
		}
		else
		{
			$tpl = &$base->_get_tpl('report_asset_it_costcenter.html');
		}
		
		$tpl1 = & $tpl->defineDynamicBlock('unit');
		$tpl2 = & $tpl1->defineDynamicBlock('itemunit');
		
		if($cost != '')
		{
			$where = ' where a.ccid = '.$cost;
		}
		else
		{
			$where ='';
		}
		
		$sql = "SELECT a.ccid,a.name 
				FROM 	cost_center a $where
				";
		
		$rs = $base->dbQuery($sql);
		
		
		if ($rs->EOF)
		{
			$tpl->assign('unit','');
		}
		else
		{
			
			while(!$rs->EOF) 
			{
				$tpl->assignDynamic('unit', array(
						'VUNIT' => $rs->fields['name'],
						'UNIT'  => $base->getLang('Unit'),
						'NO'				=> $base->getLang('No'),
						'NAME'				=> $base->getLang('Nama'),
						'FIXEDASSETCODE'	=> $base->getLang('Kode Fixed Asset'),
						'LOCATION'			=> $base->getLang('Lokasi'),
						'TYPEASSET'			=> $base->getLang('Type'),
						'SERIALNUMBER' 		=> $base->getLang('Serial Number'),
						'ITEMCODE' 		=> $base->getLang('Item Code'),
				));
				
				if($type != '')
				{
						
					$wheretype = ' and  a.aitid = '.$type;
				}
				else
				{
					$wheretype ='';
				}	
					
				$sql2 = "select a.serial_number,a.item_code,a.name,a.fixed_asset_code,b.name as location,b.floor, c.name as type from asset_it a,location b,asset_it_type c where a.lid = b.lid and a.aitid = c.aitid and a.ccid = ".$rs->fields['ccid']." $wheretype";
				
				$rs2 = $base->dbQuery($sql2);	
				$n=1;
				
				if($rs2->EOF)
				{
					$tpl1->assignDynamic('itemunit', array(
							'VNO'				=>	'',
							'VTYPE'				=>	'',
							'VLOCATION'			=>  '',
							'VFIXEDASSETCODE'	=>  '',
							'VNAME' 			=>  '',
							'VSERIALNUMBER' 	=>  '',
							'VITEMCODE' 		=>  '',
						)); 
				}
				else
				{
					while(!$rs2->EOF) 
					{
						
						$tpl1->assignDynamic('itemunit', array(
							'VNO'				=>	$n++,
							'VTYPE'				=>	$rs2->fields['type'],
							'VLOCATION'			=>  $rs2->fields['location'].' / '.$rs2->fields['floor'] ,
							'VFIXEDASSETCODE'	=>  $rs2->fields['fixed_asset_code'],
							'VNAME' 			=>  $rs2->fields['name'],
							'VSERIALNUMBER' 	=>  $rs2->fields['serial_number'],
							'VITEMCODE' 		=>  $rs2->fields['item_code'],
						)); 
						$tpl1->parseConcatDynamic('itemunit');
						$rs2->moveNext();
					}
				}
				$tpl->parseConcatDynamic('unit');
				$tpl2->emptyparsedpage();
				$rs->moveNext();
			}
			
		}
		$this->info_rs($base, $tpl);
		$tpl->assign(array(
			'TITLE1' 			=> $base->getLang('LAPORAN ASSET IT BASE ON COST CENTER'),
			//'TITLE2'			=> $base->getLang('Brawijaya Women and Children Hospital'),
			'TITLE3'			=> $base->getLang('Jakarta'),
			'LAPORAN HARIAN COMPLAIN ASSET IT' => $base->getLang('Laporan Assert IT Berdasarkan Cost Center'),
			'CLOSE'				=> $base->getLang('Tutup'),
			'SAVE_TO_EXCEL'		=> $save_to_excel,
			'Tampil'			=> $base->getLang('Tampil'),
			'TYPE_ASSET'		=> $base->getLang('Tipe'),
			'TYPE' 				=> $typename,
			'COSTCENTER' 		=> $costname,
			'COST_CENTER' 		=> $base->getLang('COST CENTER'),
			'VCOST'				=> $this->get_var('aitid'),
			'VTYPE'				=> $this->get_var('ccid'),	
		));		
		
		$this->tpl=$tpl;
		
	}
		
		
	function sub_report_movement_asset_it($base)
	{
		$is_excel = $this->get_var('is_excel');
		$aid=$this->get_var('aid');		
		
		
		$sqlitem = "select name, aid from asset_it where aid in(select distinct(a.aid) from location_temporary_asset_it a) ";
		$it = $base->dbQuery($sqlitem);
		$item = $it->getMenu2('aid',$this->get_var('aid'), true, false, 0, 'class="textbox" onChange="form_report_movement_asset.submit();"');
		
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_asset_it_costcenter.xls');
			$tpl=$base->_get_tpl('report_temporary_movement.html');
			
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
			$tpl->assign('DISPLAY2'	, 'none');
			
			$rs = $base->dbquery($sql);
		}
		else
		{
			$tpl = &$base->_get_tpl('report_temporary_movement.html');
		}
		
		
		$tpl1 = & $tpl->defineDynamicBlock('itemunit');
		$tpl2 = & $tpl1->defineDynamicBlock('movementunit');
		
		if($aid != '')
		{
			$where = ' and a.aid = '.$aid;
		}
		else
		{
			$where =' and a.aid in(select distinct(a.aid) from location_temporary_asset_it a) ';
		}
		
		$sql = "SELECT a.aid,a.name,a.description,a.fixed_asset_code,a.serial_number,b.name as location,b.floor, c.name as costcenter FROM asset_it a ,location b,cost_center c where a.lid =b.lid and c.ccid = a.ccid $where ";
		
		$rs = $base->dbQuery($sql);
		
		
		if ($rs->EOF)
		{
			$tpl->assign('itemunit','');
		}
		else
		{
			
			while(!$rs->EOF) 
			{
				$tpl->assignDynamic('itemunit', array(
						'VNAME' 				=> $rs->fields['name'],
						'VSERIALNUMBER'			=> $rs->fields['serial_number'],
						'VDESCRIPTION' 			=> $rs->fields['description'],
						'VFIXEDASSET'			=> $rs->fields['fixed_asset_code'],
						'VFIXEDASSETLOCATION'	=> $rs->fields['location'].' / ' .$rs->fields['floor'],
						'VCOSTCENTER'			=> $rs->fields['costcenter'],
						'NAME'  				=> $base->getLang('Name'),
						'SERIAL_NUMBER'			=> $base->getLang('Nomor Seri'),
						'DESCRIPTION'			=> $base->getLang('Penjelasan'),
						'FIXEDASSET'			=> $base->getLang('Kode Fixed Asset'),
						'FIXEDASSETLOCATION'	=> $base->getLang('Lokasi'),
						'COSTCENTER'			=> $base->getLang('Unit'),
						'NO'					=> $base->getLang('No'),
						'DATE'					=> $base->getLang('Tanggal'),
						'PRESENTLOCATION'		=> $base->getLang('Lokasi Saat Ini'),
						'NEWLOCATION'			=> $base->getLang('Lokasi Baru'),
						'REASON'				=> $base->getLang('Alasan'),
				));
				
					
				$sql2 = "select a.movement_date,a.note,b.name as plocation,b.floor as pfloor ,c.name as nlocation,c.floor as nfloor from location_temporary_asset_it a,location b,location c where a.recent_location = b.lid and a.new_location = c.lid and a.aid = ".$rs->fields['aid']." order by movement_date";
				$base->db->debug = true; 
				$rs2 = $base->dbQuery($sql2);
				$base->db->debug = false; 	
				$n=1;
				
				if($rs2->EOF)
				{
					$tpl1->assignDynamic('movementunit', array(
							'VNO'				=>	'',
							'VDATE'				=>	'',
							'VPRESENTLOCATION'	=>  '',
							'VNEWLOCATION'		=>  '',
							'VREASON' 			=>  '',
						)); 
				}
				else
				{
					while(!$rs2->EOF) 
					{
						$mocvementdate = split(" ",$rs2->fields['movement_date']);
						
						$tpl1->assignDynamic('movementunit', array(
							'VNO'				=>	$n++,
							'VDATE'				=>	$mocvementdate[0],
							'VPRESENTLOCATION'	=>  $rs2->fields['plocation'].' / '.$rs2->fields['pfloor'] ,
							'VNEWLOCATION'		=>  $rs2->fields['nlocation'].' / '.$rs2->fields['nfloor'] ,
							'VREASON' 			=>  $rs2->fields['note'],
						)); 
						$tpl1->parseConcatDynamic('movementunit');
						$rs2->moveNext();
					}
				}
				$tpl->parseConcatDynamic('itemunit');
				$tpl2->emptyparsedpage();
				$rs->moveNext();
			}
			
		}
		$this->info_rs($base, $tpl);
		$tpl->assign(array(
			'TITLE1' 			=> $base->getLang('LAPORAN PERGERAKAN SEMENTARA ASSET IT '),
			//'TITLE2'			=> $base->getLang('Brawijaya Women and Children Hospital'),
			'TITLE3'			=> $base->getLang('Jakarta'),
			'LAPORAN TEMPORARY MOVEMENT ASSET IT' => $base->getLang('Laporan Pergerakan Sementara Assert IT '),
			'CLOSE'				=> $base->getLang('Tutup'),
			'SAVE_TO_EXCEL'		=> $save_to_excel,
			'Tampil'			=> $base->getLang('Tampil'),
			'VASSETIT' 				=> $item,
			'ASSET_IT' 			=> $base->getLang('Asset It'),
			'VAID'				=> $this->get_var('aid'),	
		));		
		
		$this->tpl=$tpl;
		
	}


	// report admin untuk keperluan audit
	function sub_report_user_access_matrix($base)
	{
	   	loadclass('Bs_CsvUtil');
		$mode = $this->get_var('mode');
		
		$csv = new Bs_CsvUtil;
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename="User_Access_Matrix.csv"');
		
        //tambahan erik 29-04-2010
        $sql_rs="select data from configs where confname='company_name'";
	    $rs_name=$base->dbGetOne($sql_rs);
        
		$separator = "\t";
		$hdr = array("User Access Matrix ".$rs_name);
		echo $csv->arrayToCsvString($hdr,$separator)."\r\n\r\n";
	
		$hdr = $hdr2 = array();
		$hdr[] = "Nama";
		$hdr2 = array("");
		
		$sql1 = "select b.amid,b.modtitle from appmodule b  order by amid ";
		$rs1 = $base->dbquery($sql1);
			
		while(!$rs1->EOF)
		{			
			
			
			$sql2 = "select a.description from appsubmodule a  where a.amid= " . $rs1->fields['amid'] . " order by amid  ";
			$rs2 = $base->dbquery($sql2);
			$count_row= $rs2->RecordCount();
			if($count_row != 0)
			{
				while(!$rs2->EOF)
				{	
					$hdr[] = $rs1->fields['modtitle'];
					
					$hdr2[] = rtrim($rs2->fields['description']);
					$rs2->movenext();
				}
			}
			$rs1->movenext();
		}
		
		echo $csv->arrayToCsvString($hdr,$separator)."\r\n";
		echo $csv->arrayToCsvString($hdr2,$separator)."\r\n";
		
		$sql="select get_name(a.pid) as name,login_id,permission,webgroups from web_users a,person b where a.pid = b.pid  ";
			
		$rs = $base->dbQuery($sql);
	
		$arr = array();
		while (!$rs->EOF)
		{
		
			if ($rs->fields['permission'])
			{
				$wuperm = unserialize($rs->fields['permission']);
			}
			$arr = array($rs->fields['name']);
			
			$sql2 = "select b.amid,b.modtitle from appmodule b  order by amid";
			$rs2 = $base->dbquery($sql2);
		
			while(!$rs2->EOF)
			{	
				$sql1 = "select a.* from appsubmodule a where a.amid=".$rs2->fields['amid']." order by amid   ";
				$rs1 = $base->dbquery($sql1);
				$count_row= $rs1->RecordCount();
				if($count_row != 0)
				{
					while(!$rs1->EOF)
					{							
						if ($wuperm[$rs1->fields['amid']][$rs1->fields['asmid']]==$rs1->fields['asmid']) $check='True';
						else $check='False';
											
						$arr[] = $check;	
						$rs1->moveNext();
					}	
				}
				$rs2->moveNext();
			}								
			
		echo  $csv->arrayToCsvString($arr,$separator)."\r\n";
		$rs->moveNext();
	  }
	  
	  $date = array("Printed on : ",date("d-m-Y  H:i:s"));
	  echo  "\r\n\r\n".$csv->arrayToCsvString($date,$separator)."\r\n";
	  exit;
	}	
	
	
	function sub_report_group_access_matrix($base)
	{
	   	loadclass('Bs_CsvUtil');
		//$mode = $this->get_var('mode');
		
		$csv = new Bs_CsvUtil;
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename="Group_Access_Matrix.csv"');
		
		$separator = "\t";
        
        //tambahan erik 29-04-2010
        $sql_rs="select data from configs where confname='company_name'";
	    $rs_name=$base->dbGetOne($sql_rs);
        
		$hdr = array("Group Access Matrix ".$rs_name);
		echo $csv->arrayToCsvString($hdr,$separator)."\r\n\r\n";
	
		$hdr = $hdr2 = array();
		$hdr[] = "Nama";
		$hdr2 = array("");
		
		$sql1 = "select b.amid,b.modtitle from appmodule b  order by amid ";
		$rs1 = $base->dbquery($sql1);
			
		while(!$rs1->EOF)
		{			
			
			
			$sql2 = "select a.description from appsubmodule a  where a.amid= " . $rs1->fields['amid'] . " order by amid  ";
			$rs2 = $base->dbquery($sql2);
			$count_row= $rs2->RecordCount();
			if($count_row != 0)
			{
				while(!$rs2->EOF)
				{	
					$hdr[] = $rs1->fields['modtitle'];
					
					$hdr2[] = rtrim($rs2->fields['description']);
					$rs2->movenext();
				}
			}
			$rs1->movenext();
		}
		
		echo $csv->arrayToCsvString($hdr,$separator)."\r\n";
		echo $csv->arrayToCsvString($hdr2,$separator)."\r\n";
		
		$sql="select a.wgname  as name,wgperm  from web_group a order by wgid";
			
		$rs = $base->dbQuery($sql);
	
		$arr = array();
		while (!$rs->EOF)
		{
		
			if ($rs->fields['wgperm'])
			{
				$wuperm = unserialize($rs->fields['wgperm']);
			}
			$arr = array($rs->fields['name']);
			
			$sql2 = "select b.amid,b.modtitle from appmodule b  order by amid";
			$rs2 = $base->dbquery($sql2);
		
			while(!$rs2->EOF)
			{	
				$sql1 = "select a.* from appsubmodule a where a.amid=".$rs2->fields['amid']." order by amid   ";
				$rs1 = $base->dbquery($sql1);
				$count_row= $rs1->RecordCount();
				if($count_row != 0)
				{
					while(!$rs1->EOF)
					{	
						foreach($wuperm as $v => $k)
						{
							$cek_as = explode('-',$k);
							if ($cek_as[1]==$rs1->fields['asmid']) $check='True';
							else $check='False';
							if ($cek_as[1]== $rs1->fields['asmid']) break;
						}
						$arr[] = $check;	
						$rs1->moveNext();
					}	
				}
				$rs2->moveNext();
			}								
			
		echo  $csv->arrayToCsvString($arr,$separator)."\r\n";
		$rs->moveNext();
	  }
	  
	  $date = array("Printed on : ",date("d-m-Y  H:i:s"));
	  echo  "\r\n\r\n".$csv->arrayToCsvString($date,$separator)."\r\n";
	  exit;
	}
	
	function sub_report_user_group_matrix($base)
	{
	   	loadclass('Bs_CsvUtil');
		$mode = $this->get_var('mode');
		
		$csv = new Bs_CsvUtil;
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename="User_Group_Matrix.csv"');
		
		$separator = "\t";
        
        //tambahan erik 29-04-2010
        $sql_rs="select data from configs where confname='company_name'";
	    $rs_name=$base->dbGetOne($sql_rs);
        
		$hdr = array("User Group Matrix ".$rs_name);
		echo $csv->arrayToCsvString($hdr,$separator)."\r\n\r\n";
	
		$hdr = $hdr2 = array();
		$hdr[] = "Nama";
		$hdr2 = array("");
		
		$sql1 = "select b.wgid,b.wgname from web_group b  order by wgid ";
		$rs1 = $base->dbquery($sql1);
			
		while(!$rs1->EOF)
		{			
			$hdr[] = $rs1->fields['wgname'];
			$rs1->movenext();
		}
		
		echo $csv->arrayToCsvString($hdr,$separator)."\r\n";
		
		$sql="select get_name(a.pid) as name,login_id,webgroups from web_users a,person b where a.pid = b.pid  ";
		$rs = $base->dbQuery($sql);
	
		$arr = array();
		while (!$rs->EOF)
		{
		
			if ($rs->fields['webgroups'])
			{
				$wuperm = unserialize($rs->fields['webgroups']);
			}
			$arr = array($rs->fields['name']);
			
			$sql1 = "select b.wgid,b.wgname from web_group b  order by wgid ";
			$rs1 = $base->dbquery($sql1);
		
			while(!$rs1->EOF)
			{	
				if ($wuperm[$rs1->fields['wgid']]==$rs1->fields['wgid']) $check='True';
				else $check='False';
				$arr[] = $check;	
				$rs1->moveNext();
			}								
			
		echo  $csv->arrayToCsvString($arr,$separator)."\r\n";
		$rs->moveNext();
	  }
	  
	  $date = array("Printed on : ",date("d-m-Y  H:i:s"));
	  echo  "\r\n\r\n".$csv->arrayToCsvString($date,$separator)."\r\n";
	  exit;
	}
	
		function sub_list_password($base)/*{{{*/
	{
			$sql = "select  get_name(a.pid),a.login_name,a.create_time from web_users a where a.login_pass = md5(a.login_name) and date_part('month',age(current_date,a.create_time)) > 2 and a.pid <> 0";
			$this->_fill_list_login($base, $sql);
	}
	function _fill_list_login(&$base, $sql) 
	{
      $tpl = $base->_get_tpl('password_list.html');
      $tpl->defineDynamicBlock(array('row'));
        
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

    if ($rs->EOF)
    {
      $tpl->assign('row','');
    }
      
        $tpl->assign(array(
            'TITLE'      => $base->getLang('List Password'),
            'MYSID'=> MYSID,
            'LOGIN_ID'   => $rs->fields['login_id']
         ));
	 while (!$rs->EOF)
		{
         $tpl->assignDynamic('row', array(
                'VNORM'     => $rs->fields['login_name'],
                'NAMA'      => ucwords($rs->fields['name_real']),
                'VTIME'     => ucwords($rs->fields['modify_time']),
                'MYSID'=> MYSID,
            ));

            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
        }
		
		$tpl->assign(array(	
				'Nama_Asli'=>$base->getlang('Nama Asli'),
			));
      $this->tpl = $tpl;
    }
	
	function sub_report_it_complain($base)/*{{{*/
  	{
  		$type = $this->get_var('type', '');
		$is_excel = $this->get_var('is_excel');
		
		$sqlcomplaintype = "select a.name as name,a.catid as type from complain_type a";
		$cty = $base -> dbQuery($sqlcomplaintype);
		$complaintype = $cty-> getMenu2('type',$this ->get_var('type'),true,false,0,'class="textbox"');
			
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_complain_it.xls');
			$tpl=$base->_get_tpl('report_it_complain_list.html');
			
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
		{
			$tpl=$base->_get_tpl('report_it_complain_list.html');
		}
		
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		$dt = $this->fill_date_options($base,$tpl);		
		
		if($type != '')
		{
			$where = " and a.catid = ".$type." )";
		}
		else
		{
			$where = ')';
		}
		
		$sql = "(select a.complain,get_name(a.complain_id) as user,a.is_finish,a.date_finish,
		a.date_complain,a.finish_complain,b.name as room,b.floor,
		c.name,d.name as type from complain_asset_it a, location b, asset_it c, complain_type d
       where DATE(a.date_complain) between '{$dt['start']}' and '{$dt['end']}'
	   and c.lid = b.lid
	   and a.aid = c.aid
	   and a.catid = d.catid
	   $where  
	   union
	   (select a.complain,get_name(a.complain_id) as user,a.is_finish,a.date_finish,
		a.date_complain,a.finish_complain,b.name as room,b.floor,
		c.name,d.name as type from complain_asset_it a, location b, asset_it c, complain_type d
       where DATE(a.date_complain) < '{$dt['start']}'
	   and c.lid = b.lid
	   and a.aid = c.aid
	   and a.catid = d.catid
	   and a.is_finish = 'f'
	   $where  
	    order by date_complain asc 
	   ";
	   	
		//$base->db->debug = true; 
		
		$rs = $base->dbQuery($sql);
		//$base->db->debug = false;
		
		if($rs->EOF) $tpl->assign('row',$base->getLang('Data Tidak Ada'));
		else {
			$vtotal = 0;
			$i = 1;
			while(!$rs->EOF) 
			{
				if($rs->fields['is_finish'] == 't')
				{
					$finish = 'True';
				}
				else
				{
					$finish = 'Pending';
				}
		
				$date = explode(' ', $rs->fields['date_complain']);				
				$time_x = explode(':', $date[1]);
				$time = $time_x[0].':'.$time_x[1];
				$comp_date = $dp->dbtstamp2string($date[0]);
				
				$date1 = explode(' ', $rs->fields['date_finish']);				
				$time1_x = explode(':', $date1[1]);
				$time1 = $time1_x[0].':'.$time1_x[1];
				$finish_date = $dp->dbtstamp2string($date1[0]);
				
					$tpl->assignDynamic('row', array(
					'VNO'				=>	$i++,
					'VTANGGAL'			=>	$comp_date,
					'VUSER'				=>	$rs->fields['user'],
					'VCOMPLAIN'			=>	$rs->fields['complain'],
					'VITEM'				=>	$rs->fields['name'],
					'VLOCATION'			=>	$rs->fields['room'].' / '.$rs->fields['floor'],
					'VTYPE'				=>  $rs->fields['type'],
					'VRESPONSE'			=>  $rs->fields['finish_complain'],
					'VFINISH'			=>  $finish,
					'VFINISH_DATE' 		=>  $finish_date,
				));
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		
				
		$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'?mod=masterdata_admin_report&cmd=report_it_complain&type='.$this->get_var('type').'&d='.$this->get_var('d').'&m='.$this->get_var('m').'&y='.$this->get_var('y').'&d2='.$this->get_var('d2').'&m2='.$this->get_var('m2').'&y2='.$this->get_var('y2').'&is_excel=1&is_inp='.$is_inp.'&'.MYSID.'\');"  class="buttons">';
				
		$tpl->assign(array(
			'PERIODA'		=>	$base->getLang('Perioda'),
			'Tampil'		=>	$base->getLang('Tampil'),
			'TANGGAL'		=>	$base->getLang('Tanggal Complain'),
			'USER'			=>	$base->getLang('User'),
			'COMPLAIN'		=>	$base->getLang('Complain'),
			'ITEM'			=>	$base->getLang('Item'),
			'LOCATION'		=>	$base->getLang('Lokasi'),
			'TYPE'			=>	$base->getLang('Type'),
			'RESPONSE'		=>	$base->getLang('Response'),
			'FINISH'		=>	$base->getLang('Finish'),
			'FINISH_DATE'	=>	$base->getLang('Tanggal Selesai'),
			'Pilihan'		=>	$base->getLang('Type'),
			'REPORT_IT_COMPLAIN'=>	$base->getLang('Report Complain IT'), 
			'SAVE_TO_EXCEL'	=>	$save_to_excel,
			'VPILIHAN'		=> 	$complaintype,
			'TIPE'			=>	$tipe,
		));
		
		$this->tpl=$tpl;
	}/*}}}*/
	
	function sub_report_cs_item($base)/*{{{*/
  	{
		$is_excel = $this->get_var('is_excel');
		
		$csitid = $this->get_var("csitid",0);
	
	 	$sql = "SELECT  a.name,a.note
				FROM 	cs_it a 
				WHERE	a.csitid= $csitid   
				";
		
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_asset_it.xls');
			$tpl=$base->_get_tpl('report_asset_it_excel.html');
			
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
			$rs = $base->dbquery($sql);
		}
		else
		{
			$tpl = &$base->_get_tpl('report_movement_item.html');
			$rs= $base->db->Execute($sql);
			
		}
		$this->info_rs($base, $tpl);
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		$dt = $this->fill_date_options($base,$tpl);
			
		
		$dfa = split("-",$dt['start']);
		$datea = date("U", mktime(0,0,0,$dfa[1],$dfa[2],$dfa[0]));
		
		$dfe = split("-",$dt['end']);
		$datee = date("U", mktime(0,0,0,$dfe[1],$dfe[2],$dfe[0]));
	
		for ($i = $datea ; $i <= $datee ; $i=$i+86400 ) 
		{
				//$base -> db -> debug = true;
			 	
				
				$sqls = "SELECT detail_stock_it('".date("Y-M-d",$i )."', $csitid ) as text";
				$rss= $base->db->Execute($sqls);
				//$base -> db -> debug = false;
				$amount = explode(':', $rss->fields['text']);
				
				$tpl->assignDynamic('row', array(
				'VTGL'			=>	date("Y-M-d",$i ),
				'VSLD_AWAL'		=>	$amount[0] ,
				'VJML_MASUK'	=>  $amount[2] ,
				'VNOTEIN'		=>	$amount[1] ,
				'VJML_KELUAR'	=>  $amount[4] ,
				'VNOTEOUT'		=>	$amount[3] ,
				'VSLD_AKHIR'	=>	$amount[5] ,
				));
				
				$jmlmsk = $jmlmsk + $amount[2];
				$jmlkel = $jmlkel + $amount[4];
				$tpl->parseConcatDynamic('row');
		 }
		
 				
		$tpl->assign(array(
				'VPERIODE'			=> ', Periode : ' .$dt['start'] .' S/D ' .$dt['end'],
				'VNAMA_ITEM'		=> $rs->fields['name'],
			 	'SID'				=>	MYSID,
		 	 	'Tutup'				=> $base->getLang('tutup'),
			 	'csitid'  			=> $csitid,
				'VTOT_JML_MASUK'	=> $jmlmsk,
				'VTOT_JML_KELUAR'	=> $jmlkel,
				'Report_Pergerakan_Stok_IT' => $base->getLang('Report Pergerakan Stock IT'),
				'Stok_Masuk' 		=> $base->getLang('Stock Masuk'),
				'Stok_Keluar' 		=> $base->getLang('Stock Keluar'),
				'PERIODA' 			=> $base->getLang('Periode'),
				'KODE_ITEM' 		=> $base->getLang('Kode Barang'),
				'Tampil' 			=> $base->getLang('Tampil'),
				'LIST'				=> $base->getLang('Daftar Item'),
		));	
		
		$this->tpl=$tpl;

	}/*}}}*/
	
	function sub_report_cs_all($base)/*{{{*/
  	{
		$is_excel = $this->get_var('is_excel');
		
	 
	 	$sql = "SELECT  a.csitid, a.name,a.note
				FROM 	cs_it a 
				";
		
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_asset_it.xls');
			$tpl=$base->_get_tpl('report_asset_it_excel.html');
			
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
			$rs = $base->dbquery($sql);
		}
		else
		{
			$tpl = &$base->_get_tpl('report_movement_all.html');
			$rs= $base->db->Execute($sql);
			
		}
		$this->info_rs($base, $tpl);
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		$dt = $this->fill_date_options($base,$tpl);
			
	 
 		while(!$rs->EOF) 
		{ 	
				
				$sqls = "SELECT detail_stock_it('".$dt['start']."', " .$rs->fields['csitid']." ) as text";
				$rss= $base->db->Execute($sqls);
			
				$amount = explode(':', $rss->fields['text']);
				
				$tpl->assignDynamic('row', array(
				'VITEM'			=>	$rs->fields['name'],
				'VSLD_AWAL'		=>	$amount[0] ,
				'VJML_MASUK'	=>  $amount[2] ,
				'VNOTEIN'		=>	$amount[1] ,
				'VJML_KELUAR'	=>  $amount[4] ,
				'VNOTEOUT'		=>	$amount[3] ,
				'VSLD_AKHIR'	=>	$amount[5] ,
				));
				
				$jmlmsk = $jmlmsk + $amount[2];
				$jmlkel = $jmlkel + $amount[4];
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
		}
		
 				
		$tpl->assign(array(
				'VPERIODE'			=> ', Periode : ' .$dt['start'] ,
				'VNAMA_ITEM'		=> $rs->fields['name'],
			 	'SID'				=>	MYSID,
		 	 	'Tutup'				=> $base->getLang('tutup'),
			 	'csitid'  			=> $csitid,
				'VTOT_JML_MASUK'	=> $jmlmsk,
				'VTOT_JML_KELUAR'	=> $jmlkel,
				'Report_Pergerakan_Stok_IT' => $base->getLang('Report Pergerakan Stock IT'),
				'Stok_Masuk' 		=> $base->getLang('Stock Masuk'),
				'Stok_Keluar' 		=> $base->getLang('Stock Keluar'),
				'PERIODA' 			=> $base->getLang('Periode'),
				'KODE_ITEM' 		=> $base->getLang('Kode Barang'),
				'Tampil' 			=> $base->getLang('Tampil'),
				'LIST'				=> $base->getLang('Daftar Item'),
		));	
		
		$this->tpl=$tpl;

	}/*}}}*/
	
	function sub_report_montly_maintenance_it($base)
	{
		$is_excel = $this->get_var('is_excel');
		$m=$this->get_var('m');		
		$y=$this->get_var('y');
		
		
		
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_montly_complain_it.xls');
			$tpl=$base->_get_tpl('report_montly_maintenance_it.html');
			
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
			$rs = $base->dbquery($sql);
		}
		else
		{
			$tpl = &$base->_get_tpl('report_montly_maintenance_it.html');
		}
	
		$tpl->defineDynamicBlock('tgl');
		
		
		if (!$m) $m=date("n");
		if (!$y) $y=date("Y");
		$tpl->assign('m',$m);
	    $tpl->assign('y',$y);
		$d1=1;
		if (intval($y)%4==0) {//tahun kabisat
			if (intval($m)%2==0){
				(intval($m)==2)?($d2=29):($d2=30);
			}
			else{
				$d2=31;
			}				
		}
		else{			
			if (intval($m)%2==0){
				(intval($m)==2)?($d2=28):($d2=30);
			}
			else{
				$d2=31;
			}
		}
		
		//bulan&tahun
		$tgls .= "<select name=\"m\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m)."</select>&nbsp;-&nbsp;\r\n";
	    $tgls .= "<select name=\"y\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";
	    $tpl->assign('BLN',$tgls);	
			
		$day = date('d',mktime(0,0,0,$m+1,0,$y));
		$month = date('F',mktime(0,0,0,$m+1,0,$y));					
		
		$tpl->assign(array(
			'COLS'		=> $day,
			'TOTAL'		=> $base->getLang('Total'),
			'ASSET_IT' 	=> $base->getLang('Asset IT'),
			'TANGGAL' 	=> $base->getLang('Tanggal'),
			'BULAN'		=> $base->getLang('Bulan'),
			'LAPORAN HARIAN MAINTENANCE ASSET IT' => $base->getLang('LAPORAN HARIAN MAINTENANCE ASSET IT'),
			'FIXEDASSETCODE' =>  $base->getLang('Kode Fixed Asset'),
			'CLOSE'		=> $base->getLang('Tutup'),
			'SAVE_TO_EXCEL'		=>	$save_to_excel,
			'Tampil'			=>$base->getLang('Tampil'),
			'Tutup'				=>$base->getLang('tutup'),
		));		
		
		$no=1;
		$i=1;
		for($i==1;$i<=$day;$i++){			
			$tpl->assignDynamic('tgl', array(
				'VTANGGAL'	=> $i,						
			));	
			$tpl->parseConcatDynamic('tgl');
			$tg = $y."-".$m."-".$i;
		}
		
		
			
		$tpl1 = & $tpl->defineDynamicBlock('row');
		$tpl2 = & $tpl1->defineDynamicBlock('crow');
		$tpl->defineDynamicBlock('jrow');
		
		$sql="select a.aid,a.name,a.fixed_asset_code from asset_it a where a.is_fixed_asset = 'true'";
			
		$rs = $base->dbQuery($sql);
		$sum = 0;			
       	
		if($rs->EOF)
		{
			$tpl->assign('row',$base->getLang('Data Tidak Ada'));
			$tpl->assign('jrow','');
			$tpl->assign('VTOTAL_P','');
			$tpl->assign('JUMLAH','');
		
		}
		else
		{
			$tpl->assign('JUMLAH',$base->getLang('Total'));
			while(!$rs->EOF){		
								
				$tpl->assignDynamic('row',array(
					'VASSETIT' => $rs->fields['name'],
					'VASSETCODE' => $rs->fields['fixed_asset_code'],
				));
				$j=1;			
				while($j<=$day){								
					$date = mktime(0, 0, 0,$m ,$j , $y);		
					$tg = date("j-n-Y",$date);
				
					$sql2 = "select a.treatment from maintenance_asset_it a where  date(a.date_treatment)  = '$tg' and a.aid= ".$rs->fields['aid'] ;
										
					
					$rs2 = $base->dbQuery($sql2);		
					$count_row= $rs2->RecordCount();						
					
										
					if($count_row == 0 or $date > time())
					{
						$maintenance = 'N';
						$width = '5%';
					}
					else
					{
						$maintenance = $rs2->fields['treatment'];
						$width = '20%';
						$sum = $sum+$count_row;	
					}
					
					$tpl1->assignDynamic('crow', array(
						'VMAINTENANCE'	=> $maintenance,		
						'WIDTH' => $width,			
					));									
					
					$tpl1->parseConcatDynamic('crow');
					$tpl->assignDynamic('row',array(				
						'VTOTAL'	=> $sum,
					));
					$j++;	
					
						
				}											
				$sum=0;								

				$tpl->parseConcatDynamic('row');
				$tpl2->emptyparsedpage();
				$rs->movenext();			
			}		
			
			$c=1;	
			$tot =0;		
			$tot2=0;
			while($c<=$day){								
				$date = mktime(0, 0, 0,$m ,$c , $y);		
				$tg = date("j-n-Y",$date);
					
				
				$sql_jp="select a.aid,a.name from asset_it a where a.is_fixed_asset = 'true'";	
				$rs_jp = $base->dbQuery($sql_jp);			
				
				while(!$rs_jp->EOF){		
					$sql_jp2 = "select count(a.maiid) from maintenance_asset_it a where  date(a.date_treatment)  = '$tg' and a.aid= ".$rs_jp->fields['aid'];
					
					$rs_jp2 = $base->dbGetOne($sql_jp2);
					if($date <= time())
					{
						$tot_jp[$tg] = $tot_jp[$tg]+$rs_jp2;		
						$tot = array_sum($tot_jp);		
					}
					else
					{
						$tot = 0;		
					}
					
					$rs_jp->moveNext();
				}			
				$tpl->assignDynamic('jrow', array(
						'VJUMLAH'	=> $tot,
					));										
				$tot2 = $tot2+$tot;
				$tpl->parseConcatDynamic('jrow');
				$tpl->assign('VTOTAL_P',$tot2);
				$tot_jp[$tg]=0;
				$c++;
			}	
		}
		
	
		$this->tpl=$tpl;
	}
	function sub_report_chart($base)/*{{{*/
	{
		
		$is_excel = $this->get_var('is_excel');
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_asset_it.jpg');
			$tpl=$base->_get_tpl('it_complain_chart.html');
			
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
	 	}
		else
		{
			$tpl = $base->_get_tpl("it_complain_chart.html");
		}
		$tpl->defineDynamicBlock('data');
		$dp = new dateparse;
		$dt = $this->fill_date_options($base,$tpl);		
		include("graph/FusionCharts.php");		
		include 'graph/FC_Colors.php';
		//include("graph/FusionChartsSave.php");	
		
		$tpl->assign(array(
			'REPORT'  	=> strtoupper($base->getLang('Laporan')),
			'TITLE' 	=> $base->getLang('Laporan Berdasarkan Tipe'),
			'TYPE'  	=> $base->getLang('Tipe'),
			'CATEGORY'  	=> $base->getLang('Kategori'),
			'MONTH'  	=> $base->getLang('Bulan'),
			'QTY'  		=> $base->getLang('Jumlah'),
			'Tampil'  		=> $base->getLang('Tampil'),
			'PERIODA'  		=> $base->getLang('Periode'),
		));
		$sql = "SELECT catid,name FROM complain_type ORDER BY catid";
		$rs = $base->dbQuery($sql);
		$no=0;		
		$strXML  = "";
		$strXML .= "<chart caption='Report By Type' xAxisName='TYPE' yAxisName='QTY' showValues='0' formatNumberScale='0' showBorder='1' imageSave='1' imageSaveURL='graph/FusionChartsSave.php'>";
		while(!$rs->EOF){
			$sql2 = "SELECT COUNT(a.catid) AS qty
					FROM complain_asset_it a 
					WHERE a.catid = ".$rs->fields['catid']."
					and date(date_complain) between '{$dt['start']}' and '{$dt['end']}'
			";
			
			$rs2 = $base->dbGetOne($sql2);
			$rs3 = $base->dbGetOne("SELECT COUNT(a.catid) AS qty
					FROM complain_asset_it a 
			 		where date(date_complain) between '{$dt['start']}' and '{$dt['end']}'");
			if(!$rs3==0)
			{
				$catid = $rs->fields['catid'];
				$tpl->assignDynamic('data',array(
					'NAME' 	=> $rs->fields['name'],
					'VALUE' => $rs2,
					'COLOR' => $strColor[$no],
				 ));
				 
				$tpl->parseConcatDynamic('data');
			}
			else
			{
				$tpl->assign('vhidden', 'hidden');
			}
			$strXML .= "<set label='".$rs->fields['name']."' value='".$rs2."' link='jump.php?concern_type_id=$ct_id' />";
			
			$rs->movenext();
			$no++;						
		}
		
		$strXML .= "</chart>";
		//echo renderChartHTML("charts/FC_2_3_Column3D.swf", "", $strXML, "myNext", 300, 250, false);
		$this->tpl = $tpl;	
	}/*}}}*/
	
	function sub_preview_check_up($base)/*{{{*/
  	{
		//$is_excel = $this->get_var('is_excel');
		
	 
	 	$sql = "SELECT  *
				FROM 	it_upload_checklist where is_finish_upload = 't' and is_del = 'f' 
				order by year, month 
				";
		
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_asset_it.xls');
			$tpl=$base->_get_tpl('report_asset_it_excel.html');
			
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
			$rs = $base->dbquery($sql);
		}
		else
		{
			$tpl = &$base->_get_tpl('report_preview_check_up.html');
			$rs= $base->db->Execute($sql);
			
		}
		$this->info_rs($base, $tpl);
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		$dt = $this->fill_date_options($base,$tpl);
			
	 
 		while(!$rs->EOF) 
		{ 	
				
				$sqls = "SELECT detail_stock_it('".$dt['start']."', " .$rs->fields['csitid']." ) as text";
				$rss= $base->db->Execute($sqls);
			
				$amount = explode(':', $rss->fields['text']);
				
				$tpl->assignDynamic('row', array(
				'VITEM'			=>	$rs->fields['name'],
				'VSLD_AWAL'		=>	$amount[0] ,
				'VJML_MASUK'	=>  $amount[2] ,
				'VNOTEIN'		=>	$amount[1] ,
				'VJML_KELUAR'	=>  $amount[4] ,
				'VNOTEOUT'		=>	$amount[3] ,
				'VSLD_AKHIR'	=>	$amount[5] ,
				));
				
				$jmlmsk = $jmlmsk + $amount[2];
				$jmlkel = $jmlkel + $amount[4];
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
		}
		
 				
		$tpl->assign(array(
				'VPERIODE'			=> ', Periode : ' .$dt['start'] ,
				'VNAMA_ITEM'		=> $rs->fields['name'],
			 	'SID'				=>	MYSID,
		 	 	'Tutup'				=> $base->getLang('tutup'),
			 	'csitid'  			=> $csitid,
				'VTOT_JML_MASUK'	=> $jmlmsk,
				'VTOT_JML_KELUAR'	=> $jmlkel,
				'Report_Pergerakan_Stok_IT' => $base->getLang('Report Pergerakan Stock IT'),
				'Stok_Masuk' 		=> $base->getLang('Stock Masuk'),
				'Stok_Keluar' 		=> $base->getLang('Stock Keluar'),
				'PERIODA' 			=> $base->getLang('Periode'),
				'KODE_ITEM' 		=> $base->getLang('Kode Barang'),
				'Tampil' 			=> $base->getLang('Tampil'),
				'LIST'				=> $base->getLang('Daftar Item'),
		));	
		
		$this->tpl=$tpl;

	}/*}}}*/

		//add cv 24-04-2015
    function sub_report_user_access_matrix_group($base)/*{{{*/
	{
		//print_r($_POST);
        //if($_SESSION['userdata']->pid=='1') $base->db->debug = true;
        $dp = new dateparse;
        $keyuser    = $this->get_var('keyuser','');
        $keyname    = $this->get_var('keyname','');
        $excel      = $this->get_var('xls');    
        $prn        = $this->get_var('print');
        $tampil     = $this->get_var('tampil',0);
        
        $tpl    = $base->_get_tpl('report_user_access_matrix_group.html');
        $tpl->defineDynamicBlock(array('row','search','print'));
        
        
        //XLS ATAU HTML ?
        if ($excel == 't')
        {
            $tpl->Assign('search','');
            $tpl->Assign('print','');
            $tableTitle = 'tableTitle';
            header('content-type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename=report_user_access_matrix_group.xls');
            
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
        
        if($tampil=='1'){
            $addSQL = "";
            
            if($keyuser!='')
                $addSQL = "AND a.login_name LIKE '%".trim($keyuser)."%'";
            
            if($keyname!='')
                $addSQL = "AND LOWER(b.name_real) LIKE '%".trim(strtolower($keyname))."%'";
                
            $sql = "SELECT a.login_id,a.login_name,a.login_pass,b.name_real, a.webgroups
                    FROM web_users a,person b 
                    WHERE a.pid = b.pid 
                    AND (b.is_emp='t' OR b.is_doctor='t' OR b.is_nurse='t') 
                    AND b.is_dead='f' AND a.is_lock IS NOT TRUE
                    ".$addSQL."
                    ORDER BY a.login_id ";
            
            if(!empty($this->P))  $arr=$this->P;
                else if(!empty($this->Q)) $arr=$this->Q;
                
            foreach($arr as $k => $v)
            {
              if($k!='row' && $k!='mod')$add_link .= "&cmd=report_user_access_matrix_group&".$k."=".$v."";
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
              $tpl->assign('row','<tr><td colspan="4" align="center">'.$base->getLang('Data tidak ditemukan').'</td></tr>');
            }
            
            $num = @intval($this->get_var('row') * $base->kcfg['maxnum']);
            
            $sqlgroup = "SELECT wgid,wgname FROM web_group";
            $rss = $base->dbquery($sqlgroup);
            $all_groups = $rss->getArray();
            $rss->close();
        
            while (!$rs->EOF)
            {
                $group='';
                if ($rs->fields['webgroups']) {
                    $wg = unserialize($rs->fields['webgroups']);
                    if (!is_array($wg)) {
                        $wg = array();
                    }
                    // echo "wg: " ; print_r($wg) ;echo "<br>\r\n";
                    reset($wg);
                    while (list($key, $val) = each($wg)) {
                        foreach ($all_groups as $kk => $vv) {
                            if ($vv['wgid'] == $key) {
                                if ($group) $group.='<br>';
                                $group.='- '.$vv['wgname'];
                            break;
                            }
                        }
                    }
                }
                
                ++$num;
                $tpl->assignDynamic('row',array(
                    'VNO'         	=> $num,
                    'VUSERNAME'     => $rs->fields['login_name'],
                    'VNAME'         => ucwords($rs->fields['name_real']),
                    'VGOURP'        => ucwords($group),
                ));
                    
                $tpl->parseConcatDynamic('row');
                $rs->movenext();
            }
        }
  	
        $tpl->assign(array(
            'TITLE'             =>  $base->getLang('Laporan User Akses Metrix (Per Group Akses)'),
            'SHOWRESULT'        =>  ($tampil=='1')? '':'none',
            'KEYUSER'           =>  $keyuser,
            'KEYNAME'           =>  $keyname,
            'listing'           =>  ($prn == 't')? 'print' : 'listing',
        	'ACTION'	  	    =>  '?mod=masterdata_admin_report&cmd=report_user_access_matrix_group&'.MYSID,
            'mod_excel'         =>  '?mod=masterdata_admin_report&cmd=report_user_access_matrix_group&'.MYSID,
            'sid'               =>  MYSID,
       	));
        
        $this->tpl=$tpl;
    }/*}}}*/
}
?>
