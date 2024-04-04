<?php
/**
 * Luki R <luki@terakorp.com>
 * last Update Antio (antio_7@yahoo.com) on 29-07-2008;15:31
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
//loadClass('modules.laboratory.list_order');
class kalkulator_rad extends radiologi
{	
	var $tpl = "";
	var $modname = "kalkulator_rad";
	var $page_msg = "";
	var $_sqlku = "";
	
	//parameter 'base' is a caller class that extends base class
	function kalkulator_rad(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("Kalkulator rad : base class not loaded");
		$this->Modules();
		if (method_exists($this,"sub_$submenu")){
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else htmldie("Kalkulator rad : no submenu '$submenu' function");
		return $this;
	}/*}}}*/

  	function sub_controller($base)/*{{{*/
  	{
		$submenu = $this->get_var('cmd');
		if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu))){
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else return $this->sub_list_depan($base);
  	}/*}}}*/
  	
	function sub_list_depan($base)/*{{{*/
	{
		//$base->db->debug=true;
		$tpl  = $base->_get_tpl('kalkulator_lab3.html');

		$tpl->defineDynamicBlock(array('row_1g','row_2g'));
		$tpl->defineDynamicBlock(array('row_1','row_2'));
		
		$param = $this->get_var('param');
		$vmod = $this->get_var('mod');
		$fgid = $this->get_var('fgid',1);
		$hcid = $this->get_var('hcid',0);
		$periode = $this->get_var('periode');
		
		$sql = "select a.rgrid,a.rad_group_name as name
				from radiologi_group a
				where a.is_aktif = 't' order by a.rad_group_name";
		$rs  = $base->db->Execute($sql);
		$count_data = $rs->RecordCount();
		$max_row    = round((@intval($count_data+2))/ 2 );
		if($rs->EOF)
		{
			$tpl->assign(array(
			'row_1g'  => '',
			'none_1g' => 'none',
			'row_2g'  => '',
			'none_2g' => 'none',
			));
		}
		else
		{
			$vno = 1;
			$vrow_no = 0;
			$vrow = array('row_1g','row_2g');			
			while(!$rs->EOF)
    		{     
				if($deptid != $rs->fields['rgrid'] )
				{
					$deptid = $rs->fields['rgrid'];
					$dept   = '<tr><th>&nbsp;&nbsp;'.$rs->fields['name'].'</th></tr>';
				}
				else
				{
					if( $vno == 1    && $vrow_no > -1 )
					{
						$dept = '<tr><th>&nbsp;&nbsp;'.$rs->fields['name'] .'</th></tr>';
					}
					else
					{
						$dept = '';
					}
            	}
				$val_vrow[$vrow_no] = 1;
				$tpl->assignDynamic($vrow[$vrow_no], array(
				'DEPT'			=> $dept,
				'EXCEPT'  		=> "",
				'PARAM'   		=> $rs->fields['name'],
				'GROUP_TEXT'   	=> strtoupper($rs->fields['name']),
				'text'			=> $rs->fields['description'],
				'valuegroup'   	=> $rs->fields['rgrid'],
				'lgdid'			=> $rs->fields['rgrid'],
				));
				$tpl->parseConcatDynamic($vrow[$vrow_no]);
				$vno++;
				$rs->moveNext();
			}
			//yg rownya ga ada kosongkan aja
			for($i=0;$i<2;$i++){
				if(empty($val_vrow[$i])){
					//print_r($val_vrow[$i]."<br>".$i);
					$rownya = $i+1;
					$tpl->assign(array(
					"row_".$rownya."g" => '',
					"none_".$rownya."g" => 'none',
					));
				}
			}
		}//end group if
		

		//ini loh

		$add_sql = $param == '' ? '' : "WHERE lower(c.jenis_periksa) LIKE '%".$param."%'";

		$sql = "SELECT a.rgrid,a.rad_group_name, c.jenis_periksa, c.rsid FROM radiologi_group a
				JOIN radiologi_setup c ON c.rgrid=a.rgrid AND c.is_active = true 
				".$add_sql."
				ORDER BY a.rad_group_name,c.jenis_periksa";
		$rs = $base->db->Execute($sql);
		$count_data = $rs->RecordCount();
		$max_row = round(@intval($count_data+2)/ 2);
		if($rs->EOF) 
		{
			$tpl->assign(array(
			'row_1'  =>  '',
			'none_1' => 'none',
			'row_2'  =>  '',
			'none_2' => 'none',
			));
		}
		else
		{
			$vno = 1;
			$vrow_no = 0;
			$vrow = array('row_1','row_2');
			$sql = "SELECT a.lpid FROM laboratory_order_chem_detail a, lab_order_chem b
					WHERE a.locid=b.locid 
					  AND is_bill = true
					  AND b.regpid='".$regpid."'
					  AND b.order_date BETWEEN (NOW()::TIMESTAMP - interval '2 hours')::TIMESTAMP AND NOW()::TIMESTAMP";
      //luki: buat apa ya sql di atas? error tuh
      $sql = "SELECT false";
			$arr_ordered = $base->db->getCol($sql);
			$arr_ordered = @array_unique($arr_ordered);
			while(!$rs->EOF)
			{       
				if($max_row < $vno) 
				{
					$vno = 1;
					$vrow_no++;
				} 
				if($lpgid!=$rs->fields['rgrid']) 
				{
					$lpgid = $rs->fields['rgrid'];
					$group = '<tr><th>&nbsp;&nbsp;'.$rs->fields['rad_group_name'].'</th></tr>';         
				} 
				else 
				{         
					if($vno == 1 && $vrow_no > 0) 
					{
						$group = '<tr><th><strong>&nbsp;&nbsp;'.$rs->fields['rad_group_name'].'</th></tr>';
					}       
					else
					{
						$group = '';    
					}          
				}
				if(@in_array($rs->fields['rsid'],$arr_ordered))
				{
					$alert_double = "if(!window.confirm('Test: ".$rs->fields['jenis_periksa']." ".
					$base->getLang('sudah dipesan kurang dari 2 jam.')."\\n".
					$base->getLang('Pilih saja?')."')) return false;";
					$ordered = '<font style="color:#FF0000;font-weight:bold;">[Ordered]</font>';
				}
				else
				{
					$alert_double = "";
					$ordered = '';
				}
				$val_vrow1[$vrow_no] = 1;
				$tpl->assignDynamic($vrow[$vrow_no], array(
				'GROUP'   => $group,
				'EXCEPT'  => "",
				'PARAM'   => $rs->fields['jenis_periksa'],
				'PARAM_TEXT'   => $rs->fields['jenis_periksa'].$ordered,
				'LPID'   => $rs->fields['rsid'],
				'LTPID'   => $rs->fields['ltpid'],
				'VHRG'    => 0,
				'ALERT_DOUBLE'	=> $alert_double,
				));  
				$vno++; 
				$tpl->parseConcatDynamic($vrow[$vrow_no]);
				$rs->moveNext();
			}
			for($i=0;$i<2;$i++){
				if(empty($val_vrow1[$i])){
					//print_r($val_vrow[$i]."<br>".$i);
					$rownya = $i+1;
					$tpl->assign(array(
					"row_".$rownya  => '',
					"none_".$rownya => 'none',
					));
				}
			}
		}
		
		//combo group firm
		$sql1  = "SELECT fgname,fgid FROM firm_group ORDER BY fgid";
		$rs1   = $base->dbQuery($sql1);
		$data1 =  $rs1->getMenu2('fgid',$fgid,false,false,0, ' class="textbox" id="fgid" onchange="ganti_combo();" ');
		
		//combo class
		$sql2  = "SELECT A.class_name,A.hcid FROM hotel_class A WHERE A.is_delete is not true";
		$rs2   = $base->dbQuery($sql2);
		$data2 =  $rs2->getMenu2('hcid',$hcid,false,false,0, ' class="textbox"  id="hcid" onchange="ganti_combo();" ');

		//combo periode
		$sql3  = "SELECT periode_start,periode_start FROM periode_tarif WHERE is_active is true";
		$rs3   = $base->dbQuery($sql3);
		$data3 =  $rs3->getMenu2('periode',$periode,false,false,0, ' class="textbox"  id="periode" onchange="ganti_combo();" ');
		
		$tpl->assign(array(
		'GROUPL'	=> $base->getLang('Tarif Group Perusahaan'),
		'CLASS'		=> $base->getLang('Nama Kelas'),
		'TITLE'		=> $base->getLang('Simulasi Perhitungan Harga Radiologi'),
		'mod'		=> $vmod,
		'NO'		=> $base->getLang('No'),
		'KODE'		=> $base->getLang('Kode'),
		'NAMA_PARAM'=> $base->getLang('Nama Parameter'),
		'HARGA'		=> $base->getLang('Harga'),
		'FUNGSI'	=> $base->getLang('Fungsi'),
		'ADD'		=> $base->getLang('Tambah Parameter'),
		'VGROUP'	=> $data1,
		'VCLASS'	=> $data2,
		'VPERIOD'	=> $data3,
		'TAMV'		=> $tamv,
		'param'		=> $param,
		'LIST_TEST_LAB' => $base->getLang('DAFTAR PARAMETER RADIOLOGI'),
		'SUBTOTAL'	=> $base->getLang('SUBTOTAL'),
		));
		
		$this->tpl=$tpl;
	}/*}}}*/ 
	
	function sub_hitung_harga_rad($base)/*{{{*/
	{
		// $base->db->debug=true;
		$lpid    = $this->get_var('lpid');
        if(($lpid==null)||($lpid=="")){ die("error.Parameter rsid null, cek tarif gagal"); }
        
        $fgid  = $this->get_var('fgid');
        if(($fgid==null)||($fgid=="")){ die("error.Parameter fgid null, cek tarif gagal"); }
        
		$hcid  = $this->get_var('hcid');
        if(($hcid==null)||($hcid=="")){ die("error.Parameter hcid null, cek tarif gagal"); }
           
        //cek tarif
        $check_sql = "select d.tarif_khusus as tarif, d.rsid as lpid from radiologi_tarif d 
        where d.hcid = $hcid and d.rsid = $lpid and d.fgid = $fgid AND 
								periode_start <= now() AND is_active ='t' AND tarif_khusus > 0 
						ORDER BY periode_start DESC 
						LIMIT 1";
    	$cs = $base->dbQuery($check_sql);
        $data['lpid']  = $lpid;
		$data['tarif'] = $cs->fields['tarif'];
		echo json_encode($data);
		exit;
	}/*}}}*/ 

}
?>
