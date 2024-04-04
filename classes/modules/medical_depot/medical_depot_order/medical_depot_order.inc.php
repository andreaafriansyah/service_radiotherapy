<?php
/* 
	DON AKIM [akim@terakorp.com]
	decription : setting untuk default order barang baik untuk purchase request
			maupun untuk amprah barang	
*/

class medical_depot_order extends medical_depot
{
    var $tpl = "";
    var $modname = "Medical Depot Order Setting";
    var $page_msg = "";
    //parameter 'base' is a caller class that extends base class
    function medical_depot_order(&$base,$submenu="")/*{{{*/
    {
    if (!defined("BASE_LOADED")) die("Medical: base class not loaded");
		  //run parent's constructor
    	$this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("Medical Depot order: no submenu '$submenu' function");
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
    else 
		return $this->sub_list_medical_depot_order($base);
  }/*}}}*/
  
  function sub_list_medical_depot_order($base)
  {
  	$tpl = $base->_get_tpl('medical_depot_order_list.html');
    $tpl->defineDynamicBlock(array('row'));

	
	
	//die();		
	if($this->get_var('amprah')=='amprah' && $this->get_var('is_pr')=='pr')
		{ $vcamp='checked="checked"';$vcpr='checked="checked"';}
	else if($this->get_var('amprah')=='amprah' && $this->get_var('is_pr')=='')
		{$sql.=" and a.is_farmasi='t' and is_purchase='f'";
		$vcamp='checked="checked"';$vcpr='';}
	else if($this->get_var('amprah')=='' && $this->get_var('is_pr')=='pr')
		{$sql.=" and a.is_farmasi='t' and is_purchase='t'";
		$vcamp='';$vcpr='checked="checked"';}
	else
		{$sql.=" and a.is_farmasi='t' and is_purchase='f'";
		$vcamp='checked="checked"';$vcpr='';}	

	$sql = "SELECT a.*,b.nama_ruang
		 	FROM mst_amprah_barang a,v_ruang b
			WHERE a.kode_gk=b.kode_ruang ";
	
	///$sql.=" ORDER BY a.tgl_spbgk";
	$tpl->assign(array('VCAMP' =>$vcamp,'VCPR' =>$vcpr));
	$rs = $base->dbquery($sql);
    if ($rs->EOF){ $tpl->Assign('row','');}

    $p = new TeraNavbar($base);
    $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
    $l= "";
    $links = $p->getlinks("all","on");
    if(!$rs->EOF)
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
    
	$d = new dateparse;
    while (!$rs->EOF)
    	{
      	  
		  	if ($rs->fields['order_type']=='1'){$status='Amprah Obat';}
			if ($rs->fields['order_type']=='2'){$status='Purchase Obat';}
			if ($rs->fields['order_type']=='3'){$status='Amprah Non Obat';}
			if ($rs->fields['order_type']=='4'){$status='Purchase Non Obat';}
			
		  	$tpl->assignDynamic('row', array(
				'VTGL'		=> $d->dbtstamp2string($rs->fields['create_time']),
				'VRUANG'	=> $rs->fields['nama_ruang'].' '.$rs->fields['nama'],
				'VKET' 		=> $rs->fields['keterangan'],
				'VMABID'	=> $rs->fields['mab_id'],
				'VSTATUS'	=> $status,
				'SID'		=> MYSID,
			  ));
			  $tpl->parseConcatDynamic('row');
			  $rs->moveNext();
    	}
	
		$tpl->assign(array(
		'List_Pemesanan_Barang'=>$base->getLang('List Pemesanan Barang'),
		'Tanggal'=>$base->getLang('Tanggal'),
		'No.SPB'=>$base->getLang('No.SPB'),
		'Nama_Ruangan'=>$base->getLang('Nama Ruangan'),
		'Nama_Pemesan'=>$base->getLang('Nama pemesan')
		));
	
	
    $this->tpl = $tpl;
  }
  
  
  function sub_add_medical_depot_order($base) /*{{{*/
  {
  	$tpl= $base->_get_tpl("add_md_ordersetting.html");
	$tpl->defineDynamicBlock('row');
    $errmsg = $this->page_msg;
    $numitem = 0;
		
	if($this->get_var('ordertype_nya')=='pr'){$tpl->assign(array('VCAMP'=>'','VCPR'=>'Checked="Checked"' ));}
	else{$tpl->assign(array('VCAMP'=>'Checked="Checked"','VCPR'=>'' ));}
	$amo='';$pro='';$amno='';$prno='';
		//echo('sub:'.$this->get_var('ord_type').'<br>');
		$ordertype=$this->get_var('ord_type');
		$mabid=$this->get_var(mabid);	
				
				
		if (($this->get_var('inp') == '') && ($this->get_var('pesan')==''))
			{
			$_SESSION['input_brg'] = array();
      		$tpl->assign('row','');
    		}
    	else{
      			$kode_gk=$this->get_var('kode_gk', $_SESSION['userdata']->ruang);
				$ket=$this->get_var('keterangan');
				if ($this->get_var('inp') == 'remove')
					{
        				$num = @intval($this->get_var('num'));
        				if (is_array($_SESSION['input_brg']))
							{	$_SESSION['input_brg'][$num] = '';
          						unset($_SESSION['input_brg'][$num]);
							}
      				}
   				elseif ($this->get_var('inp') == 'add')
					{
						//init new value to session
						$data = array();
						$data['kode_brg']    	= $this->get_var('kode_brg');
						$data['kode_brg_asli']	= $this->get_var('kode_brg_asli');
						$data['qty']      	= @floatval($this->get_var('qty',0));
						$data['nama_brg']    	= $base->dbGetOne("SELECT nama_brg FROM mst_barang WHERE kode_brg='{$data['kode_brg']}'");
	    
		   				if ($data['nama_brg'] == '') 
    	   					$errmsg = '\nError: Item '.$data['kode_brg'].' not found.';
	       				if ($data['qty'] <= 0) 
    	   					$errmsg .= '\nError: Amount must be positive.';
       			
						$data['kode_satuan'] = $this->get_var('kode_satuan');
		   				$data['harga_dasar'] = $this->get_var('harga_dasar');
	   					if ($errmsg == '') 
							{//valid{
							//check if same regpid and kode_brg is exists
							$found = false;
							foreach ($_SESSION['input_brg'] as $k=>$v)
								{
									$i = 0;
									if ($v['kode_brg'] == $data['kode_brg'])
									{
										$i++;
										$found = true;
										$_SESSION['input_brg'][$k]['qty'] = $v['qty']+$data['qty'];
										break;
									}
								}
								
							if (!$found)
								{//add to session
								$_SESSION['input_brg'][] = $data;
								}
       						}
					}
   				elseif ($this->get_var('inp') == 'edit')
					{
						//init new value to session
						unset($_SESSION['input_brg']);
						$data = array();
						$sql="select a.*,b.*,c.nama_brg,c.kode_brg_asli from mst_amprah_barang a,mst_amprah_barang_d b,mst_barang c 
							where a.mab_id=b.mab_id and b.kode_brg=c.kode_brg and a.mab_id='".$this->get_var(mabid)."'";
						
						
						$rs=$base->dbquery($sql);
						$kode_gk=$rs->fields['kode_gk'];
						$ket=$rs->fields['keterangan'];
						if($rs->fields['ordertype']=='1'){$amo='selected';}
						if($rs->fields['ordertype']=='2'){$pro='selected';}
						if($rs->fields['ordertype']=='3'){$amno='selected';}
						if($rs->fields['ordertype']=='4'){$prno='selected';}
						
						$ordertype=$this->get_var('ord_type');
						
						while (!$rs->EOF)
						{
							
							$data['kode_brg']    	= $rs->fields['kode_brg'];
							$data['kode_brg_asli']	= $rs->fields['kode_brg_asli'];
							$data['qty']      		= @floatval($rs->fields['qty']);
							$data['nama_brg']    	= $rs->fields['nama_brg'];
							$data['kode_satuan'] 	= $rs->fields['kode_satuan'];

	   						//check if same kode_brg is exists
							$found = false;
							if(!empty($_SESSION['input_brg']))
								{
								foreach ($_SESSION['input_brg'] as $k=>$v)
									{
										$i = 0;
										if ($v['kode_brg'] == $data['kode_brg'])
										{
											$i++;
											$found = true;
											$_SESSION['input_brg'][$k]['qty'] = $v['qty']+$data['qty'];
											break;
										}
									}
								}	
								
							if (!$found)
								{//add to session
								$_SESSION['input_brg'][] = $data;
								}
       						$rs->MoveNext();
						}
					}	
			   //loop through session data, 
				$j = 0;
    			foreach ($_SESSION['input_brg'] as $k=>$v)
					{
						$j++;
						$numitem++;
						$tpl->assignDynamic('row', array(
							'VNORM'   	=> $j,
							'VKODE'   	=> $v['kode_brg'],
							'VKODEASLI' => $v['kode_brg_asli'],
							'VITEM'   	=> $v['nama_brg'],
							'VJUMLAH' 	=> $v['qty'],
							'VNUM'    	=> $k,
							'VSAT'    	=> $v['kode_satuan'],
	 	       			));
        				$tpl->parseConcatDynamic('row');
      				}
      			if (count($_SESSION['input_brg']) == 0){$tpl->assign('row','');}
    		}
		
	
	
	$login_id = $_SESSION['userdata']->pid;
	$ns = 'none';
	$sql = "SELECT nama_ruang,kode_ruang FROM v_ruang where is_show='t' order by lower(nama_ruang),kode_ruang";
	$rs  = $base->dbquery($sql);
	
		if($ordertype=='amprah_o'){$amo='selected';}
		if($ordertype=='pr_o'){$pro='selected';}
		if($ordertype=='amprah_no'){$amno='selected';}
		if($ordertype=='pr_no'){$prno='selected';}
	$tpl->assign(array(
				'AMO'=>$amo,
				'PRO'=>$pro,
				'AMNO'=>$amno,
				'PRNO'=>$prno,	
				));
	
		$tpl->assign(array(
      		'LIST' => $base->getLang('Pesan Barang untuk Ruangan'),
      		'SID'  => MYSID,
      		'INSERT'  => $base->getLang('Insert To List'),
      		'VRUANG' => $rs->getMenu2('kode_gk',$kode_gk,true,false,0,'class="textbox" '),
			'NONE'			=> $none,
	  		'NS'				=> $ns,
	  		'IT'				=> $it,
	  		'IF'				=> $if,
	  		'Pesan Item'=>$base->getlang('Pesan Item'),
	  		'Pilihan_Item'=>$base->getlang('Pilihan Item'),	  
			'VKET'=>$ket,
			'ERR'=>$errmsg,
			'VEDIT'=>'true',
			'VMABID'=> $mabid,
    	));
		$sql = "SELECT satuan,kode_satuan FROM mst_satuan";
    	$rs  = $base->dbquery($sql);
    	$tpl->assign('CBSAT',$rs->getMenu2('kode_satuan','',false,false,0,'class="textbox"'));
		
		
	//print('<pre>');	
	//print_r($_SESSION['userdata']);
	//print('</pre>');	
	$this->tpl=$tpl;
  } /*}}}*/
  
  function sub_act_order_setting($base)
  {
	$record=$this->P;
	///print_r($record);
	//e();
	$record['create_id'] = $record['modify_id'] = $_SESSION['userdata']->pid;	

	if (!empty($_SESSION['input_brg']))//(is_array($_SESSION['input_brg']))
    	{
		
			if (($this->get_var('ord_type')=='pr_o') or ($this->get_var('ord_type')=='pr_no'))
				{$record['is_purchase'] = 't';}
			else{$record['is_purchase'] = 'f';}
		
			if ($this->get_var(ord_type)=="amprah_o") {$record['order_type'] = '1';}
			if ($this->get_var(ord_type)=="pr_o") {$record['order_type'] = '2';}
			if ($this->get_var(ord_type)=="amprah_no") {$record['order_type'] = '3';}
			if ($this->get_var(ord_type)=="pr_no") {$record['order_type'] = '4';}
			//inserting 
			
			if ($this->get_var('edit')=='true')
				{
					$sql = "SELECT * FROM mst_amprah_barang WHERE mab_id='".$record['mabid']."'";
					//echo($sql.'<br>');
					//echo('akim');
					$rs  = $base->dbquery($sql);
					$sql = $base->db->getUpdateSQL($rs,$record);
					$sqld="delete from mst_amprah_barang_d where mab_id='".$record['mabid']."'";
					
					$base->dbquery($sqld);
					
					$sql = "SELECT * FROM mst_amprah_barang_d WHERE mab_id=".$record['mabid'];
					$rss = $base->dbquery($sql);
					$record['mab_id'] =$this->get_var(mabid);
					//$sql = $base->db->getInsertSQL($rss,$record);
				}
			else
				{
				$sql = "SELECT * FROM mst_amprah_barang WHERE 1=2";
				$rs  = $base->dbquery($sql);
				$sql = "SELECT * FROM mst_amprah_barang_d WHERE 1=2";
				$rss = $base->dbquery($sql);
				$record['mab_id'] = $base->dbGetOne("select nextval('mst_amprah_barang_mab_id_seq') as kode");
				$sql = $base->db->getInsertSQL($rs,$record);
				}
			
			$base->kcfg['soft_error'] = true;
			$base->db->beginTrans();
			$ok = $base->dbquery($sql);
			$zz=1;
		
			foreach($_SESSION['input_brg'] as $k=>$v)
				  {
					if (!$ok) break;
					$v['mab_id']	 	= $record['mab_id'];
					//print_r($v);
					$sql = $base->db->getInsertSQL($rss,$v);		
					$ok  = $base->dbquery($sql);
					$zz++;		
				  }
		
			if ($ok)
			 {
				$base->db->commitTrans();
				$tpl = $base->getMessagePage($base->getLang('Pemesanan Sudah Diproses.'));
				$_SESSION['input_brg'] = '';
				unset($_SESSION['input_brg']);
				return $this->sub_list_medical_depot_order($base);
			  }
			else
			 {
				$this->page_msg = str_replace("\n","",addslashes("Error: ".$base->db->errorMsg()." $sql"));
				$base->db->rollbackTrans();
				return $this->sub_add_medical_depot_order($base);
			  }
    	}
    else
    	{
      		$this->page_msg = $base->getLang("Tidak ada Item yang di pesan");
      		return $this->sub_add_medical_depot_order($base);
    	}
	
    $this->tpl = $tpl;
	
  }
  
  function sub_delete_medical_depot_order($base)
  {
  				$sqld="delete from mst_amprah_barang_d where mab_id='".$this->get_var(mabid)."'";
				$base->dbquery($sqld);
				$sqld="delete from mst_amprah_barang where mab_id='".$this->get_var(mabid)."'";
				$base->dbquery($sqld);
				return $this->sub_list_medical_depot_order($base);
				$this->tpl = $tpl;
  }
	
}

?>
