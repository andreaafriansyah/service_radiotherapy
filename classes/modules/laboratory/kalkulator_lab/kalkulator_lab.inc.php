<?php
/**
 * Luki R <luki@terakorp.com>
 * last Update Antio (antio_7@yahoo.com) on 29-07-2008;15:31
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
loadClass('modules.laboratory.list_order');
class kalkulator_lab extends laboratory
{	
	var $tpl = "";
	var $modname = "kalkulator_lab";
	var $page_msg = "";
	var $_sqlku = "";
	
	//parameter 'base' is a caller class that extends base class
	function kalkulator_lab(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("Kalkulator lab : base class not loaded");
		$this->Modules();
		if (method_exists($this,"sub_$submenu")){
			$func = "sub_$submenu";
			$this->$func($base);
		}
		else htmldie("Kalkulator lab: no submenu '$submenu' function");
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
		// $base->db->debug=true;
		$tpl  = $base->_get_tpl('kalkulator_lab2.html');
		$tpl->defineDynamicBlock(array('row_1g','row_2g'));
		$tpl->defineDynamicBlock(array('row_1','row_2'));
		
		$param = $this->get_var('param');
		$vmod = $this->get_var('mod');
		$fgid = $this->get_var('fgid',1);
		$hcid = $this->get_var('hcid',0);
		$periode = $this->get_var('periode');
		
		$sql = "select a.lgdid,a.ltpid,a.name,a.description,b.name_formal,a.did 
				from lab_group_deases a, department b  
				where a.did is  not null and a.is_delete = 'f' and a.did = b.did order by a.did";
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
				if($deptid != $rs->fields['did'] )
				{
					$deptid = $rs->fields['did'];
					$dept   = '<tr><th>&nbsp;&nbsp;'.$rs->fields['name_formal'].'</th></tr>';
				}
				else
				{
					if( $vno == 1    && $vrow_no > -1 )
					{
						$dept = '<tr><th>&nbsp;&nbsp;'.$rs->fields['name_formal'] .'</th></tr>';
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
				'valuegroup'   	=> $rs->fields['ltpid'],
				'lgdid'			=> $rs->fields['lgdid'],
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

		$add_sql = $param == '' ? '' : " AND lower(c.lpname) LIKE '%".$param."%'";

		$sql = "SELECT a.lpgid,a.lpgrname, c.lpname, c.lpid FROM lab_paramgroup a
				JOIN laboratory_param c ON c.lpgid=a.lpgid AND c.is_test = true 
				WHERE c.is_active = 't'
				".$add_sql."
				ORDER BY a.no_urut, c.urutan";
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
				if($lpgid!=$rs->fields['lpgid']) 
				{
					$lpgid = $rs->fields['lpgid'];
					$group = '<tr><th>&nbsp;&nbsp;'.$rs->fields['lpgrname'].'</th></tr>';         
				} 
				else 
				{         
					if($vno == 1 && $vrow_no > 0) 
					{
						$group = '<tr><th><strong>&nbsp;&nbsp;'.$rs->fields['lpgrname'].'</th></tr>';
					}       
					else
					{
						$group = '';    
					}          
				}
				if(@in_array($rs->fields['lpid'],$arr_ordered))
				{
					$alert_double = "if(!window.confirm('Test: ".$rs->fields['lpname']." ".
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
				'PARAM'   => $rs->fields['lpname'],
				'PARAM_TEXT'   => $rs->fields['lpname'].$ordered,
				'LPID'   => $rs->fields['lpid'],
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
		$sql3  = "SELECT periode_start,periode_id FROM periode_tarif WHERE is_active is true";
		$rs3   = $base->dbQuery($sql3);
		$data3 =  $rs3->getMenu2('periode',$periode,false,false,0, ' class="textbox"  id="periode" onchange="ganti_combo();" ');
		
		$tpl->assign(array(
		'GROUPL'	=> $base->getLang('Tarif Group Perusahaan'),
		'CLASS'		=> $base->getLang('Nama Kelas'),
		'TITLE'		=> $base->getLang('Simulasi Perhitungan Harga Laboratory'),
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
		'LIST_TEST_LAB' => $base->getLang('DAFTAR PARAMETER LABORATORY'),
		'SUBTOTAL'	=> $base->getLang('SUBTOTAL'),
		));
		$this->tpl=$tpl;
	}/*}}}*/ 
	
	function sub_hitung_harga_lab($base)/*{{{*/
	{
		#$base->db->debug = true;
		$lpid    = $this->get_var('lpid');
        if(($lpid==null)||($lpid=="")){ die("error.Parameter lpid null, cek tarif gagal"); }
        
        $fgid  = $this->get_var('fgid');
        if(($fgid==null)||($fgid=="")){ die("error.Parameter fgid null, cek tarif gagal"); }
        
		$hcid  = $this->get_var('hcid');
        if(($hcid==null)||($hcid=="")){ die("error.Parameter hcid null, cek tarif gagal"); }

        $periode  = $this->get_var('periode');
        if(($periode==null)||($periode=="")){ die("error.Parameter periode null, cek tarif gagal"); }
           
        //cek tarif
        $check_sql = "select d.tarif, d.lpid 
						from laboratory_tarif d 
        				where d.hcid = $hcid and d.lpid = $lpid and d.fgid = $fgid 
        						---AND periode_start <= now() 
								AND d.periode_id=$periode
								AND d.is_active ='t' AND tarif > 0 
						ORDER BY periode_start DESC 
						LIMIT 1";
    	$cs = $base->dbQuery($check_sql);
        $data['lpid']  = $lpid;
		$data['tarif'] = ceil($cs->fields['tarif']);
		echo json_encode($data);
		exit;
	}/*}}}*/ 

}
?>
