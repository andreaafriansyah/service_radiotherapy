<?php
/**
 * @author ary andriansyah 
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');

class mcu extends modules
{
	var $tpl = "";
	var $modname = "Medical Check Up";
	var $pesan = "";
	
	//parameter 'base' is a caller class that extends base class
    function mcu(&$base,$submenu="")/*{{{*/
	{
    if (!defined("BASE_LOADED")) die("Medical Check Up: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("Medical Check Up: no submenu '$submenu' function");
    return $this;
	}/*}}}*/

	function sub_controller($base)/*{{{*/
  	{
    		$submenu = $this->get_var('cmd');
    		if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu))){
	      		$func = "sub_$submenu";
	      		$this->$func($base);
    		}
    		else return $this->sub_view_flow($base);
	}/*}}}*/
	
	function sub_view_flow($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('module_flow.html');
    		$tpl->assign('IMG','images/modul_mcu.png');
		$this->tpl =& $tpl;
	}/*}}}*/

	function sub_menu_mcu($base)/*{{{*/
  	{
		$tpl = $base->_get_tpl("top_menu.html");
		$tpl->defineDynamicBlock('lst');
    
		$menus = array(
			$base->getLang('Daftar Pasien') => '?mod=mcu&cmd=list_pasien_mcu&' . MYSID,
			//$base->getLang('Daftar Paket') => '?mod=mcu&cmd=list_paket_mcu&' . MYSID,
			//$base->getLang('Setup Module') => '?mod=mcu&cmd=mcu_setup_module&' . MYSID,
			$base->getLang('Daftar MCU Perusahaan') => '?mod=mcu_perusahaan&cmd=list_registrasi_perusahaan&' . MYSID,
			$base->getLang('Upload Pasien MCU') => '?mod=mcu_upload&cmd=form_upload&' .MYSID,
		);

		foreach ($menus as $k=>$v)
		{
			$tpl->assignDynamic('lst',array(
                    'AHREF' => $v,
                    'TITLE' => $k
                )
             );
			$tpl->parseConcatDynamic('lst');
		}
          
		$this->tpl =& $tpl;
	}/*}}}*/
	
	function sub_menu_mcu_setup($base)/*{{{*/
  {
		$tpl = $base->_get_tpl("top_menu_sub.html");
		$tpl->defineDynamicBlock('lst');
    	$tpl->Assign(array(
      'SUBMODULENAME' => 'Setup MCU'));
		$menus = array(
			$base->getLang('Daftar Paket') => '?mod=mcu&cmd=list_paket_mcu&' . MYSID,
			$base->getLang('Setup Module') => '?mod=mcu&cmd=mcu_setup_module&' . MYSID,
		);

		foreach ($menus as $k=>$v)
		{
			$tpl->assignDynamic('lst',array(
                    'AHREF' => $v,
                    'TITLE' => $k
                )
             );
			$tpl->parseConcatDynamic('lst');
		}
          
		$this->tpl =& $tpl;
	}/*}}}*/
	
	function sub_list_pasien_mcu($base)
	{		
		$tpl = $base->_get_tpl("mcu_pasien_list.html");
		$tpl->defineDynamicBlock('row');
		$d = new dateparse;
		$this->_fill_static_patient_mcu($base,$tpl);
		
		$sql = "SELECT a.name_real,a.name_family,name_marga,a.pid
					   , a.addr_str,a.sex,b.ifirm_id
					   , b.regpid,b.reg_date,b.current_dept_nr,b.is_inpatient,b.is_icu,
					   (SELECT c.name_short FROM department c
						WHERE c.did=b.current_dept_nr) as dept
					   , b.nama_bebas,b.alamat_bebas,b.sex_bebas
					   , b.current_bed_nr, b.surat_jamin_masuk
					   , b.surat_jamin_nomor,b.urutan
				FROM person a,regpatient b
				WHERE a.pid=b.pid  AND b.is_discharged='f'
					  and b.is_perjanjian='f' AND b.current_dept_nr = '27'";
		$rss= $base->db->Execute($sql);
		$count_row= $rss->RecordCount();
		
		$p = new TeraNavbar($base);
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$l= "";
		$links = $p->getlinks("all","on");
		if($count_row > $base->kcfg['maxnum'])
		{
			for ($y = 0; $y < count($links); $y++)
				{
					$l .= $links[$y] ."&nbsp;&nbsp;";
				}
				$tpl->assign('PREVNEXT', $l);
			}else{
			$tpl->assign('PREVNEXT','');
		}
		
		if ($rs->EOF) $tpl->assign('row',$base->getLang('Tidak Ada Data Pasien'));         
		else {
			while(!$rs->EOF)
			{				
				if($rs->fields['is_inpatient']=='t')
				{
					$sqlx = "SELECT b.room_prefix||''||b.room_nr as ruang
							FROM hotel_bed a,hotel_room b,hotel_class c
							WHERE b.hrid=a.hrid AND c.hcid=b.hcid AND a.hbid=".$rs->fields['current_bed_nr'];
					$vdept = $base->dbGetOne($sqlx);				
				}
				else
				{ 	
					$vdept = $rs->fields['dept'];
				}
				
				$vprshn = "-";
				$sjm = '-';
			   	if($rs->fields['ifirm_id']!='')
				{
					$sql="SELECT ifirm_name FROM insurance_firm WHERE ifirm_id =".$rs->fields['ifirm_id'];
					$vprshn = $base->dbGetOne($sql);
					if($rs->fields['is_inpatient']=='t')
					{
						if($rs->fields['surat_jamin_masuk']=='f')
							$sjm = '[<a href="?mod=patient_surat_jamin_masuk&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&'.MYSID.'" onClick="NewWindow(this.href,\'add_nomor_jamin\',400,200,\'no\');return false;">Masukan</a>]';
						else
							$sjm = $rs->fields['surat_jamin_nomor'];
					}
				}
			
				$tpl->assignDynamic('row',array(
					'VNORM'			=>	$this->get_medical_record_id($rs->fields['pid']),
					'NU'			=> $rs->fields['urutan'],
					'VSEXX'   		=> $this->get_sex($rs->fields['sex']),
                	'VSEX'    		=> ($rs->fields['pid']==0)?$this->get_sex_image($rs->fields['sex_bebas']):$this->get_sex_image($rs->fields['sex']),
                	'VREG'    		=> $rs->fields['regpid'],
					'VPID'    		=> $rs->fields['pid'],
					'VNAMA'   		=> ($rs->fields['pid']==0)?$rs->fields['nama_bebas']:ucwords($rs->fields['name_real'])."&nbsp;".ucwords($rs->fields['name_marga']),
					'VALAMAT' 		=> ($rs->fields['pid']==0)?$rs->fields['alamat_bebas']:$rs->fields['addr_str'],					
                	'VDEPT'   		=> $vdept,
					'VTGL'    		=> $d->dbtstamp2stringlong($rs->fields['reg_date']),
					'VPRSHN'  		=>  $vprshn,
					'VSRT_JAMIN'	=> $sjm,
					'SID'			=> MYSID
				));
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}   
		$this->tpl = $tpl;
	}
	
	function _fill_static_patient_mcu($base,&$tpl)
    {
		$tpl->assign(array(
			'TITLE'		=>	$base->getLang('Daftar Pasien MCU'),
			'No.RM'		=>	$base->getLang('No. RM'),
			'No.Urut'	=>	$base->getLang('No. Urut'),
			'Nama'		=>	$base->getLang('Nama'),
			'Alamat'	=>	$base->getLang('Alamat'),
			'Keterangan'=>	$base->getLang('Keterangan'),
			'Tgl.Masuk'	=>	$base->getLang('Tgl. Masuk'),
			'Perusahaan'=>	$base->getLang('Perusahaan'),
			'Surat_Jaminan'	=>	$base->getLang('Surat Jaminan'),
		));
	}

  function sub_list_paket_mcu($base)/*{{{*/
  {
    	$tpl = $base->_get_tpl("mcu_list.html");
    	$tpl ->defineDynamicBlock('row');
    
    	$tpl->assign(array(
          	'SID'=>MYSID,
		  'Apakah_anda_yakin?'=>$base->getLang('Apakah anda yakin')." ?",
	));

    	$sql="SELECT * FROM mcu_paket WHERE is_active='t'";
    	$rs=$base->dbquery($sql);
    	$i=1;
    	if($rs->EOF)
      		$tpl->assign('row','<tr><td colspan="5" align="center" bgcolor="#FFFFFF">'.$base->getLang('Tidak Ada Paket Medical Check Up').'!</td></tr>');
    	while(!$rs->EOF){
      		$tpl->assignDynamic('row',array(
            		'VBG'   =>($i%2==0)?'#E0E4E4':'#EEEEEE',
            		'VNO'=>$i,
            		'VNMP'=>$rs->fields['paket_name'],
            		'VTARIF'=>$this->format_money($base,$rs->fields['tarif']),
            		'VDIS'=>$rs->fields['discount'],
            		'VTOT'=>'0',
            		'VMPID'=>$rs->fields['mpid'],
            		'SID'=> MYSID,
		));
      		$i++;
      		$rs->moveNext();
      		$tpl->parseConcatDynamic('row');
    	}
	
	$tpl->assign(array(
		'Daftar_Paket_MedicalCheckUp'=>$base->getlang('Daftar Paket Medical Check Up'),
		'Nama_Paket'=>$base->getlang('Nama Paket'),
		'Tambah_Paket'=>$base->getlang('Tambah paket'),
		'Tarif'=>$base->getlang('Tarif'),
		'Detail_Paket'=>$base->getlang('Detil Paket'),
		'Hapus_Paket'=>$base->getlang('Hapus Paket'),
		));
		
		
    $this->tpl =& $tpl;
  }/*}}}*/
  
  function sub_mcu_setup_module($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("mcu_module_view.html");
    $tpl ->defineDynamicBlock('row');
    
    $sql="SELECT * FROM mcu_module ORDER BY is_form DESC,mmid ASC";
    $rs=$base->dbquery($sql);
    $i=1; 
    
    while(!$rs->EOF)
    {
      $tpl->assignDynamic('row',array(
            'VNO'=>$i,
            'VMID'=>$rs->fields['mmid'],
            'VNM'=>$rs->fields['module_name'],
            'VTRF'=>$this->format_money($base,$rs->fields['tarif']),
            'VKET'=>$rs->fields['keterangan'],
            'SID'=>MYSID,
            ));
      
      $i++;
      $rs->moveNext();
      $tpl->parseConcatDynamic('row');
    }
	
	$tpl->assign(array(
		'Modul_Medical_Check_Up'=>$base->getlang('Modul Medical Check Up'),
		'Nama_Modul'=>$base->getlang('Nama Modul'),
		'Tarif'=>$base->getlang('Tarif'),
		'Keterangan'=>$base->getlang('Keterangan'),
		));

    $this->tpl =& $tpl;
  }/*}}}*/

  function sub_mcu_edit_module($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("mcu_module_form.html");
    $mmid=$this->get_var('mmid');
    
    $sql="SELECT * FROM mcu_module WHERE mmid='{$mmid}'";
    $rs=$base->dbquery($sql);
   
    $sql_a = "SELECT gmtcode||' '||gmtdesc,gmtid FROM gl_master_trans";
    $rs_a  = $base->dbquery($sql_a);
    $gmtid = $rs_a->getmenu2('gmtid',$rs->fields['gmtid'],false,false,0,'class="textbox"');

    $sql_d  = "SELECT name_short,did FROM department WHERE did NOT IN(17,5,24,23) AND did < 26";//manual bgt loh
    $rs_d   = $base->dbquery($sql_d);
    
    if($rs->fields['is_form']=='t')
      $dept   = $rs_d->getmenu2('did',$rs->fields['did'],false,false,0,'class="textbox"');
    else
      $dept   = $rs_d->getmenu2('did',$rs->fields['did'],true,false,0,'class="textbox" disabled');
   
    $dis="";
    if(($mmid=='8')||($mmid=='9'))//lab&radiologi       
    {
      $gmtid=" -- ";
      $dis= "disabled";
    }
    if($rs->fields['is_form']=='f')$dis= "disabled"; 
    $tpl->assign(array(
          'VMMID'=>$rs->fields['mmid'],
          'VNM'=>$rs->fields['module_name'],
          'VTRF'=>intval($rs->fields['tarif']),
          'VKET'=>$rs->fields['keterangan'],
          'VKOTR'=>$gmtid,
          'VDIS'=>$dis,
          'VDEPT'=>$dept,
          'VDOK_SHARE'=>$rs->fields['doctor_share'],
          'SID' => MYSID,
		  'Form_Edit_Module_MCU'=>$base->getLang('form edit mcu'),
		  'Nama_Modul'=>$base->getLang('Nama Modul'),
		  'Departemen'=>$base->getLang('Departemen'),
		  'Tarif'=>$base->getLang('Tarif'),
		  'Keterangan'=>$base->getLang('Keterangan'),
		  'Kode_Transaksi'=>$base->getLang('Kode Transaksi'),
		  'Sharing_Dokter'=>$base->getLang('Pemb. Dokter'),
		  'Batal'=>$base->getLang('batal'),
          )); 
    $this->tpl =& $tpl;
  }/*}}}*/

  function sub_mcu_act_module($base)/*{{{*/
  {
    $mmid=$this->get_var('mmid');
    
    $sql="SELECT * FROM mcu_module WHERE mmid='{$mmid}'";
    $rs=$base->dbquery($sql);
    
    $base->kcfg['soft_error'] = true;
    $base->db->beginTrans();
    
    
    $sql = $base->db->getUpdateSQL($rs,$this->P);
    $ok = $base->dbquery($sql);
    
    if (!$ok)
    {
      $errmsg = $base->db->errorMsg();
      $tpl = $base->getMessagePage($base->getLang('Error: ').$errmsg);
      $base->db->rollbackTrans();
    }
    else
    {
      $base->db->commitTrans();
    }
    
    $base->kcfg['soft_error'] = false;    
    
    die("<script language=\"javascript\">window.opener.location.reload();window.close();</script>");
    
  }/*}}}*/
  
  function sub_add_paket_mcu($base)/*{{{*/
  {
    	//$base->db->debug = true;
    	$tpl = $base->_get_tpl("mcu_paket_form.html");
    	$tpl ->defineDynamicBlock('row');
    	$tpl->assign(array(
          	'SID'=>MYSID,
		'Paket_MCU'=>$base->getLang('paket mcu'),
		'Modul_MedicalCheckUp'=>$base->getLang('modul medical check up'),
		'Nama'=>$base->getLang('nama'),
		'Tarif_Dasar'=>$base->getLang('tarif dasar'),
		'Harga'=>$base->getLang('harga'),
		'Keterangan'=>$base->getLang('keterangan'),
		'Simpan'=>$base->getLang('simpan'),
		'Tutup'=>$base->getLang('tutup'),
		'Nama_Paket'=>$base->getLang('Nama Paket'),
	));
    
    	
    	if($this->get_var('edit')=='1'){
    		$mpid = $this->get_var('mpid');
    		$sql="SELECT paket_name FROM mcu_paket WHERE mpid = ".$mpid ;
    		$rs_name = $base->dbGetOne($sql);    		
    	}
    	    	
    	$sql="SELECT * FROM mcu_module ORDER BY is_form DESC,mmid ASC";
    	$rs=$base->dbquery($sql);
    	
    	$i=1; 
    	$base->db->debug = true;
    	while(!$rs->EOF){		
		switch($rs->fields['mmid']){
				case 8:$von="if(MWJ_findObj('mmid[8]',0).checked)NewWindow('?mod=mcu1&cmd=mcu_lab_param_page&".MYSID."', 
		               		'mcu_lab',screen.width, '550', 'yes');else del_param_lab();";
		               		$ket='';
		               		$hrg='<div> &nbsp;</div>';
		               		$dis='';
					break;
				case 9:$von="if(MWJ_findObj('mmid[9]',0).checked)NewWindow('?mod=mcu1&cmd=mcu_rad_param_page&".MYSID."', 
		               		'mcu_rad','700', '550', 'yes');else del_param_rad();";
		               		$ket='';
		               		$hrg='<div> &nbsp;</div>';
		               		$dis='';
					break;
				default:$von='tarif();';
		                	$ket='<input name="ket['.$i.']" type="text" class="textbox">';
		                	$hrg='<input name="tarif['.$i.']" type="text" class="textbox" value="'.intval($rs->fields['tarif']).'" onBlur="tarif();" disabled>';
		                	$dis='display:none';
			}
		$tpl->assignDynamic('row',array(
            		'VIN'	=>$i,
	            	'VMID'	=>$rs->fields['mmid'],
	            	'VNM'	=>$rs->fields['module_name'],
	            	'VTRF'	=>$this->format_money($base,$rs->fields['tarif']),
	            	'VHRG'	=>$hrg,
	            	'VKET'	=>$ket,
			'VON'	=>$von,
	            	'VDIS'	=>$dis,	            		            	
		));
      		$i++;
      		$rs->moveNext();
      		$tpl->parseConcatDynamic('row');
    	}
    	$tpl->assign('package_name',$rs_name);
    	$this->tpl =& $tpl;
  }/*}}}*/

  	function sub_act_paket_mcu($base)/*{{{*/
  	{
  		$base->db->debug = true;
	    	$date=array();
	    	$data['paket_name']=$this->get_var('nama');
	    	$data['discount']=$this->get_var('dis');
	    	$data['tarif']=$this->get_var('total');
	    	$mmid=$this->get_var('mmid');
	    	$ket=$this->get_var('ket'); 
	    	$data['create_id']=$data['modify_id']=$_SESSION['userdata']->pid;
	    
	    	$del=$this->get_var('del');	    
	    	//del update is_active
	    	if($del=='yes'){ 
	      		$mpid=$this->get_var('mpid');
	      		$sql="UPDATE mcu_paket SET is_active='f',modify_id='{$_SESSION['userdata']->pid}' WHERE mpid='{$mpid}'";
	      		$base->dbquery($sql);
	      		return $this->sub_list_paket_mcu($base);
	    	}
	    	
	    	
	    	
	    	//insert paket mcu
	    	$base->kcfg['soft_error'] = true;
	    	$base->db->beginTrans();
	    
	    	$sql="SELECT * FROM mcu_paket WHERE 1=2";
	    	$rs=$base->dbquery($sql);
	    
	    	$sql = $base->db->getInsertSQL($rs,$data);
	    	$ok = $base->dbquery($sql);
	    
	    	$tarif=$this->get_var('tarif');
	    	if($ok){
	      		$data['mpid']=$base->dbGetOne("SELECT currval('mcu_paket_mpid_seq')");      
	      		$sql="SELECT * FROM mcu_paket_d WHERE 1=2";
	      		$rs=$base->dbquery($sql);
	      
		      	ksort($mmid);
		      	reset($mmid);
		      	ksort($this->P['lab']);
		      	reset($this->P['rad']);
		      	foreach($mmid as $k => $v){
	        		if(!$ok)break;
		        	$lab=$rad=false;
	        
	        		$data['mmid']=$v;
	        		$data['data']=$ket[$k];
	        		$data['tarif']=$tarif[$k];
	        
	        		if($v==8){
			          	if(!is_array($this->P['lab']))continue;
			          	$data['data']=serialize($this->P['lab']);
			          	$lab=true;
	        		}
	        
	        		if($v==9){
	          			if(!is_array($this->P['rad']))continue;
	          			$data['data']=serialize($this->P['rad']);
	          			$rad=true;
	        		}
	        
		        	$sql = $base->db->getInsertSQL($rs,$data);
		        	$ok = $base->dbquery($sql);
		
		        	//insert into mcu_paket_list
		        	if(($lab)||($rad)){
		          		$data1 = array();
		          		$data1['mpdid']=$base->dbGetOne("SELECT currval('mcu_paket_d_mpdid_seq')");
		          		$data1['create_id']=$data1['modify_id']=$_SESSION['userdata']->pid;
			          
		          		$sql1="SELECT * FROM mcu_paket_list WHERE 1=2";
		          		$rs1=$base->dbquery($sql1);
		        	}
		        
		        	if(($lab)&&($ok)){
		          		$data_lab=$this->P['lab'];
		          		$tar_lab=$this->get_var('tar_lab');  
		                    
			          	foreach($data_lab as $k=>$v){
			            		if(!$ok)break;
			            		$data1['ltpid']=$v[0];
			            		$data1['tarif']=$tar_lab[$k];
			
			            		$sql1 = $base->db->getInsertSQL($rs1,$data1);
			            		$ok = $base->dbquery($sql1);
			          	}
		        	}
		        
		        	if(($rad)&&($ok)){
		          		$data_rad=$this->P['rad'];
		          		$tar_rad=$this->get_var('tar_rad');  
		                    
		          		foreach($data_rad as $k=>$v){
		            			if(!$ok)break;
		            			$data1['rsid']=$v[0];
		            			$data1['tarif']=$tar_rad[$k];
		
		            			$sql1 = $base->db->getInsertSQL($rs1,$data1);
		            			$ok = $base->dbquery($sql1);
		          		}
		        	}
	      		}
	    	}
	   
	    	if (!$ok){
	      		$errmsg = $base->db->errorMsg();
	      		$tpl = $base->getMessagePage($base->getLang('Error: ').$errmsg);
	      		$base->db->rollbackTrans();
	    	}
	    	else{
	      		$base->db->commitTrans();
	    	}
	    
	    	$base->kcfg['soft_error'] = false;    
	    	die();
	    	die("<script language=\"javascript\">window.opener.location.reload();window.close();</script>");
    
  	}/*}}}*/

  function sub_view_paket_mcu($base)/*{{{*/ //TODO RAPIHIN BOS!!!!
  {
    $tpl = $base->_get_tpl("mcu_paket_view.html");
    
    $tpl1 =& $tpl->defineDynamicBlock('row');
    $tpl2 =& $tpl1->defineDynamicBlock('row1');
   
    $mpid=$this->get_var('mpid');

    $sql="SELECT a.*,b.module_name,b.tarif as trf 
          FROM mcu_paket_d a,mcu_module b 
          WHERE a.mmid=b.mmid AND mpid='{$mpid}'
          ORDER BY a.mpdid";
    $rs=$base->dbquery($sql);
    $i=1; $trf=0;
    while(!$rs->EOF)
    {
      $har=0;
		  if(($rs->fields['mmid']=='8')||($rs->fields['mmid']=='9'))
      {
        $data=unserialize($rs->fields['data']);
        
        $ket='';
        $tarif=$har=0;
        ksort($data);
        reset($data);
        foreach($data as $k=>$v)
        {
          $tarif+=$v[2];
          //$ket.=$v[1];
          //$ket.=($v==end($data))?'.':', ';
         
          $sql="SELECT tarif FROM mcu_paket_list WHERE mpdid={$rs->fields['mpdid']} AND (ltpid={$v[0]} OR rsid={$v[0]})";
          $hrg=$base->dbGetOne($sql);
          $har+=$hrg;
          $tpl1->assignDynamic('row1',array(
                'VDIS'=>'',
                'VNM1'=>$v[1],// haekal
                'VTRF1'=>$this->format_money($base,$v[2]),
                'VHRG1'=>$this->format_money($base,$hrg),
                ));          
          $tpl1->parseConcatDynamic('row1');
        }
      }
      else
      {
        $tarif=intval($rs->fields['trf']);
        $ket=$rs->fields['data'];
        $tam='';
        $har=intval($rs->fields['tarif']);
        $tpl1->assignDynamic('row1',array('VDIS'=>'display:none'));
        $tpl1->parseConcatDynamic('row1');
      }
      $tpl->assignDynamic('row',array(
            'VNO'=>$i,            
            'VNM'=>$rs->fields['module_name'],
            'VTRF'=>$this->format_money($base,$tarif),
            'VHRG'=>$this->format_money($base,$har),
            'VKET'=>$ket,
            'VTAM'=>$tam
            ));
      $trf+=$tarif;
      $i++;
      $rs->moveNext();
      $tpl->parseConcatDynamic('row');
      $tpl2->emptyparsedpage();
    }
    //$trf=$rs->fields['tarif']*100/(100-$rs->fields['discount']);
    $sql="SELECT * FROM mcu_paket WHERE mpid='{$mpid}'";
    $rs=$base->dbquery($sql);
    
    $tpl->assign(array(
          'VNAMA'=>$rs->fields['paket_name'],
          'VTARIF'=>$this->format_money($base,$trf),
          'VDIS'=>$rs->fields['discount'],
          'VTOTAL'=>$this->format_money($base,$rs->fields['tarif']),
          'SID'=>MYSID,
		  'Paket_ MCU'=>$base->getLang('paket mcu'),
		  'Modul_MedicalCheckUp'=>$base->getLang('modul medical check up'),
		  'Nama'=>$base->getLang('nama'),
		  'Tarif_Dasar'=>$base->getLang('tarif dasar'),
		  'Harga'=>$base->getLang('harga'),
		  'Keterangan'=>$base->getLang('keterangan'),
		  'Tutup'=>$base->getLang('tutup'),
		  'Nama_Paket'=>$base->getLang('Nama Paket'),
		  
          ));
    

    $this->tpl =& $tpl;
  }/*}}}*/

	function sub_mcu_lab_param_page($base)/*{{{*/
  {
    $tpl2 = $base->_get_tpl('mcu_lab_form.html');
    $tpl2->defineDynamicBlock('row');

    //lab test group
    $sql = "SELECT lpgid,lpgrname FROM lab_paramgroup";
    $rs = $base->dbquery($sql);
    if ($rs->EOF)
    {
	  	
      $tpl2->Assign('row','');
      $this->tpl = $tpl2;
      return;
    }

    $i = 1;$maxelement=0;
    while (!$rs->EOF)
    {
      $tpl3 = $base->_get_tpl('mcu_lab_group.html');
      $tpl3->defineDynamicBlock('row');
      $tpl3->assign('GROUP',$rs->fields['lpgrname']);
      $sql = "SELECT a.*,b.lpname FROM lab_test_param a,lab_param b WHERE a.lpgid='{$rs->fields['lpgid']}' AND a.lpid=b.lpid ORDER BY a.urutan";
      $rs2 = $base->dbquery($sql);
      if ($rs2->EOF)
      {
        $tpl3->assign('row','');
      }
      while (!$rs2->EOF)
      {
        $tpl3->assignDynamic('row',array(
          'PARAM'=>	$rs2->fields['lpname'],
          'LTPID' => $rs2->fields['ltpid'],
					'VHRG'	=> $rs2->fields['test_price']
					));
        $tpl3->parseConcatDynamic('row');
        $rs2->moveNext();
				$maxelement++;
			}
      $tpl2->assignDynamic('row',"P".$i,$tpl3->parsedPage());
      if ($i == 4)
      {
        $i=1;
        $tpl2->parseConcatDynamic('row');
      }
      else 
      {
        $i++;
      }
      $rs->moveNext();
    }
    if ($i <= 4)
    {
      for ($j=$i;$j<=4;$j++)
      {
        $tpl2->assignDynamic('row',"P".$j,'&nbsp;');
      }
      $tpl2->parseConcatDynamic('row');
    }
		$tpl2->assign('MAXELEMENT',$maxelement);
		
		$this->tpl =& $tpl2;
  }/*}}}*/

	function sub_mcu_rad_param_page($base)/*{{{*/
  {
    $tpl2 = $base->_get_tpl('mcu_radiologi_form.html');
    $tpl2->defineDynamicBlock('row');
		
    //lab test group
    $sql = "SELECT rsid,jenis_periksa,stdprice,is_reserve FROM radiologi_setup ORDER BY jenis_periksa";
    $rs = $base->dbquery($sql);
    if ($rs->EOF)
    {	  	
      $tpl2->Assign('row','');
      $this->tpl = $tpl2;
      return;
    }	
		$tpl3 = $base->_get_tpl('mcu_radiologi_group.html');
	  $tpl3->defineDynamicBlock('row');
		$maxelement=0;
    while (!$rs->EOF)
    {	
			if($rs->fields['is_reserve']=="t") 
			{
				$disable="";
				$bgcolor="#FE9576";
			}
			else 
			{
				$disable="";
				$bgcolor="#F5F5F5";
			}
		  $tpl3->assign('GROUP',$base->getLang('Nama Pemeriksaan'));
      $tpl3->assignDynamic('row',array(
          'RADIO'	=>	$rs->fields['jenis_periksa'],
          'DISABLE' => $disable,
          'BGCOLOR' => $bgcolor,
          'RSID' => $rs->fields['rsid'],
					'VHRG'	=>	$rs->fields['stdprice']
					));
      $tpl3->parseConcatDynamic('row');
	    $rs->moveNext();
			$maxelement++;
    }
		$tpl2->assign('MAXELEMENT',$maxelement);
		$tpl2->assignDynamic('row','P',$tpl3->parsedPage());
    
		$this->tpl =& $tpl2;
  }/*}}}*/

  function sub_paket_patient($base)/*{{{*/
  {

    $tpl = $base->_get_tpl("mcu_paket_patient.html");
    $tpl ->defineDynamicBlock('row');

    $regpid=$this->get_var('regpid');
    $pid=$this->get_var('pid');
    //header
    $sql="SELECT mpid,mpaid,doc_id FROM mcu_pasien WHERE regpid='{$regpid}'";
    $rs=$base->dbquery($sql);
	
	if($pid==0)
    	$nama=$this->_get_patient_bebas_name($base,$regpid);
	else
		$nama=$this->_get_patient_name($base,$pid);

	$tpl->assign(array(
          'VRM'=>$this->get_medical_record_id($pid),
          'VREG'=>$this->get_admit_id($regpid),
          'VNM'=>$nama,
		  'VPID'=>$pid,
          'VREGPID'=>$regpid,
          'VKOOR'=>$this->_get_doctor_name($base,$rs->fields['doc_id']),
          ));
        
    $mpid=$rs->fields['mpid'];
    $mpaid=$rs->fields['mpaid'];
        
    $sql="SELECT a.*,b.module_name,b.tarif 
          FROM mcu_paket_d a,mcu_module b 
          WHERE a.mmid=b.mmid AND a.mpid='{$mpid}'
          AND b.is_form ='t'
          ORDER BY a.mpdid";
    $rs=$base->dbquery($sql);
    $i=1; 
    while(!$rs->EOF)
    {
      //{{{ SWITCH MODULE
      switch($rs->fields['mmid'])
      {
        case 1:
          $von="NewWindow('?mod=mcu1&cmd=mcu_fisik&mpaid={$mpaid}&jenis={$rs->fields['mmid']}&".MYSID."', 
            'mcu_form{$i}', 970, 630, 'yes');";
          $vonp="NewWindow('?mod=mcu3&cmd=mcu_fisik_print&mpaid={$mpaid}&jenis={$rs->fields['mmid']}&".MYSID."', 
            'mcu_form_print{$i}', 900,630, 'yes');";
          break;
        case 2:
          $von="NewWindow('?mod=mcu1&cmd=mcu_gigi&mpaid={$mpaid}&jenis={$rs->fields['mmid']}&".MYSID."', 
            'mcu_form{$i}', 970, 630, 'yes');";
          $vonp="NewWindow('?mod=mcu3&cmd=mcu_gigi_print&mpaid={$mpaid}&jenis={$rs->fields['mmid']}&".MYSID."', 
            'mcu_form_print{$i}', 900, 630, 'yes');";
          break;
        case 3:
          $von="NewWindow('?mod=mcu1&cmd=mcu_mata&mpaid={$mpaid}&jenis={$rs->fields['mmid']}&".MYSID."', 
            'mcu_form{$i}', 970, 630, 'yes');";
          $vonp="NewWindow('?mod=mcu3&cmd=mcu_mata_print&mpaid={$mpaid}&jenis={$rs->fields['mmid']}&".MYSID."', 
            'mcu_form_print{$i}', 900, 630, 'yes');";
          break;
        case 4:
          $von="NewWindow('?mod=mcu1&cmd=mcu_tht&mpaid={$mpaid}&jenis={$rs->fields['mmid']}&".MYSID."', 
            'mcu_form{$i}', 970, 630, 'yes');";
          $vonp="NewWindow('?mod=mcu3&cmd=mcu_tht_print&mpaid={$mpaid}&jenis={$rs->fields['mmid']}&".MYSID."', 
            'mcu_form_print{$i}', 900, 630, 'yes');";
          break;
        case 5:
          $von="NewWindow('?mod=mcu1&cmd=mcu_kar&mpaid={$mpaid}&jenis={$rs->fields['mmid']}&".MYSID."', 
            'mcu_form{$i}', 970, 630, 'yes');";
          $von="alert('Pemeriksaan Kardiologi Diisikan Manual');";
          $vonp="NewWindow('?mod=mcu3&cmd=mcu_kar_print&mpaid={$mpaid}&jenis={$rs->fields['mmid']}&".MYSID."', 
            'mcu_form_print{$i}', 900, 630, 'yes');";
          break;
        case 6:
          $von="NewWindow('?mod=mcu1&cmd=mcu_neu&mpaid={$mpaid}&jenis={$rs->fields['mmid']}&".MYSID."', 
            'mcu_form{$i}', 970, 630, 'yes');";
          $vonp="NewWindow('?mod=mcu3&cmd=mcu_neu_print&mpaid={$mpaid}&jenis={$rs->fields['mmid']}&".MYSID."', 
            'mcu_form_print{$i}', 900, 630, 'yes');";
          break;
        case 7:
          $von="NewWindow('?mod=mcu1&cmd=mcu_bedah&mpaid={$mpaid}&jenis={$rs->fields['mmid']}&".MYSID."', 
            'mcu_form{$i}', 970, 630, 'yes');";
          $vonp="NewWindow('?mod=mcu3&cmd=mcu_bedah_print&mpaid={$mpaid}&jenis={$rs->fields['mmid']}&".MYSID."', 
            'mcu_form_print{$i}', 900, 630, 'yes');";
          break;
        case 8:
          $sql_lab="SELECT locid,finish_date FROM lab_order_chem WHERE regpid='{$regpid}'";
          $rs_lab=$base->dbquery($sql_lab);
          
          if($rs_lab->fields['finish_date']=='')
            $von="alert('".$base->getLang('Pemeriksaan Laboratorium Belum Selesai')."');";
          else
            $von="NewWindow('?mod=laboratorium_list_order_search_detail&locid=".$rs_lab->fields['locid'].
              "&".MYSID."', 'lab_list_order_detail', screen.width-15, screen.height-70,'yes');";

          $vonp="NewWindow('?mod=mcu3&cmd=mcu_lab_print&regpid={$regpid}&locid={$rs_lab->fields['locid']}&mpaid={$mpaid}&".
            MYSID."','mcu_form_print{$i}', 900, 630, 'yes');";
          break;
        case 9:
          $sql_rad="SELECT romid,tgl_selesai FROM radiologi_order_mst WHERE regpid='{$regpid}' ";
          $rs_rad=$base->dbquery($sql_rad);
          if($rs_rad->fields['tgl_selesai']=='')
            $von="alert('".$base->getLang('Pemeriksaan Radiologi Belum Selesai')."');";
          else
            $von="NewWindow('?mod=radiologi_result&romid=".$rs_rad->fields['romid'].
              "&".MYSID."', 'radiologi_result', screen.width-15, screen.height-100,'yes');";

          $vonp="NewWindow('?mod=mcu3&cmd=mcu_rad_print&regpid={$regpid}&romid={$rs_rad->fields['romid']}&mpaid={$mpaid}&".
            MYSID."','mcu_form_print{$i}', 900, 630, 'yes');";
          break;
        case 10:
          $von="NewWindow('?mod=mcu1&cmd=mcu_ekg&mpaid={$mpaid}&jenis={$rs->fields['mmid']}&".MYSID."', 
            'mcu_form{$i}', 970, 630, 'yes');";
          $vonp="NewWindow('?mod=mcu3&cmd=mcu_ekg_print&mpaid={$mpaid}&jenis={$rs->fields['mmid']}&".MYSID."', 
            'mcu_form_print{$i}', 900, 630, 'yes');";
          break;
        case 11:
          $von="NewWindow('?mod=mcu1&cmd=mcu_obs&mpaid={$mpaid}&jenis={$rs->fields['mmid']}&".MYSID."', 
            'mcu_form{$i}', 970, 630, 'yes');";
          $vonp="NewWindow('?mod=mcu3&cmd=mcu_obs_print&mpaid={$mpaid}&jenis={$rs->fields['mmid']}&".MYSID."', 
            'mcu_form_print{$i}', 900, 630, 'yes');";
          break;
        case 14:
          $von="NewWindow('?mod=mcu1&cmd=mcu_inter&mpaid={$mpaid}&jenis={$rs->fields['mmid']}&".MYSID."', 
            'mcu_form{$i}', 970, 630, 'yes');";
          $vonp="NewWindow('?mod=mcu3&cmd=mcu_inter_print&mpaid={$mpaid}&jenis={$rs->fields['mmid']}&".MYSID."', 
            'mcu_form_print{$i}', 900,630, 'yes');";

      }
		  //}}}

      if(($rs->fields['mmid']=='8')||($rs->fields['mmid']=='9'))
      {
        $data=unserialize($rs->fields['data']);
        
        $ket='';
        //$tarif=0;
        ksort($data);
        reset($data);
        foreach($data as $k=>$v)
        {
          $tarif+=$v[2];
          $ket.=$v[1];
          $ket.=($v==end($data))?'.':', ';
        }
      }
      else
      {
        $tarif=intval($rs->fields['tarif']);
        $ket=$rs->fields['data'];
      }

      $dok=$base->dbGetOne("SELECT doctor_id FROM mcu_dokter WHERE regpid='{$regpid}' AND mpdid='{$rs->fields['mpdid']}'");
      $tpl->assignDynamic('row',array(
            'VBG'=>($i%2==0)?'#f5f5f5':'#fafafa',
            'VNO'=>$i+1,
            'VMPAID'=>$mpaid,
            'VNM'=>$rs->fields['module_name'],
            'VDOK'=>($dok!='')?$this->_get_doctor_name($base,$dok):'--',
            'VKET'=>$ket,
            'VONCLICK'=>$von,
            'VONCLICKP'=>$vonp,
            ));
      $i++;
      $rs->moveNext();
      $tpl->parseConcatDynamic('row');
    }
    
    $sql="SELECT paket_name FROM mcu_paket WHERE mpid='{$mpid}'";
    $tpl->assign(array(
          'VBG1'=>($i%2==0)?'#f5f5f5':'#fafafa',
          'VNO1'=>$i+1,
          'VMPAID'=>$mpaid,
          'VNAMA'=>$base->dbGetOne($sql),
		  'No.Rekam_Medis'=>$base->getLang('no. rekam medis'),
		  'No.Registrasi'=>$base->getLang('no registrasi'),
		  'Nama_Pasien'=>$base->getLang('nama pasien'),
		  'Paket_Medical_Check_Up'=>$base->getLang('paket mcu'),
		  'Nama_Paket'=>$base->getLang('Nama Paket'),
		  'Koordinator_Team_Dokter'=>$base->getLang('koordinator tim dokter'),
		  'Modul_Medical_Check_Up'=>$base->getLang('modul mcu'),
		  'Nama'=>$base->getLang('nama'),
		  'Dokter'=>$base->getLang('dokter'),
		  'Keterangan'=>$base->getLang('keterangan'),
		  'Riwayat_Penyakit_Pasien'=>$base->getLang('riwayat penyakit pasien'),
		  'Kesimpulan'=>$base->getLang('kesimpulan'),
		  'Kesimpulan_Medical_Check_Up'=>$base->getLang('kesimpulan mcu'),
		  'Tutup'=>$base->getLang('tutup'),
		  'Riwayat_Penyakit'=>$base->getLang('riwayat penyakit'),
		  'Identitas_Patient'=>$base->getLang('identitas pasien'),
          'SID'=>MYSID,
          ));

    $this->tpl =& $tpl;
  }/*}}}*/
  
  function sub_mcu_riwayat($base)/*{{{*/
{
   $tpl = $base->_get_tpl("mcu_riwayat_form.html");
   $mpaid=$this->get_var('mpaid');
   
   $data_rec=unserialize($base->dbGetOne("SELECT data FROM mcu_pasien WHERE mpaid='{$mpaid}'"));
   
   $data=$data_rec['riwayat'];
   
   for($i=0;$i<=20;$i++)
   {
     $tpl->Assign('VCOL['.$i.']',$data[$i]);
     for($j=0;$j<=3;$j++)
     {
       $tpl->Assign('VCOL['.$i.']['.$j.']',$data[$i][$j]);
     }
   }
   $tpl->Assign(array(
         'VMPAID'=>$mpaid,
         'SID'  =>MYSID,
		 'Tutup'		=>$base->getLang('tutup'),
		 'Simpan'		=>$base->getLang('simpan'),
		 'Olahraga'		=>$base->getLang('Olahraga'),
		 'Merokok'		=>$base->getLang('merokok'),
		 'Minum_Alkohol'=>$base->getLang('minum alkohol'),
		 'Nafsu_Makan'	=>$base->getLang('nafsu makan'),
		 'Kebiasaan'	=>$base->getLang('kebiasaan'),
		 'Lainnya'		=>$base->getLang('lain-lain'),
		 'Gangguan_Jiwa'=>$base->getLang('gangguan jiwa'),
		 'Ginjal'		=>$base->getLang('penyakit ginjal'),
		 'Hipertensi'	=>$base->getLang('hipertensi'),
		 'Penyakit_Keluarga'=>$base->getLang('penyakit keluarga'),
		 'Lain-Lain'	=>$base->getLang('lain-lain'),
		 'Penyakit_Alergi'=>$base->getLang('alergi'),
		 'Penyakit_Ayan'=>$base->getLang('ayan'),
		 'Penyakit_Asma'=>$base->getLang('asma'),
		 'Penyakit_Ginjal'=>$base->getLang('penyakit ginjal'),
		 'Penyakit_Paru'=>$base->getLang('penyakit paru-paru'),
		 'Penyakit_Jantung'=>$base->getLang('penyakit jantung'),
		 'Penyakit_Darah_Tinggi'=>$base->getLang('hipertensi'),
		 'Penyakit_Kencing_Manis'=>$base->getLang('kencing manis'),
		 'Penyakit_yang_Pernah_Diderita'=>$base->getLang('penyakit yg pernah diderita'),
		 'Keluhan_Sekarang'=>$base->getLang('keluhan sekarang'),
		 'Riwayat_Penyakit'=>$base->getLang('riwayat penyakit'),
		 'Tahun'		=>$base->getLang('tahun')
         ));
   $this->tpl =& $tpl;
  }/*}}}*/
  
  function sub_mcu_fisik($base)/*{{{*/
  {
   $tpl = $base->_get_tpl("mcu_fisik_form.html");
   $mpaid=$this->get_var('mpaid');
   $jns=$this->get_var('jenis');
   
   $data_rec=unserialize($base->dbGetOne("SELECT data FROM mcu_pasien WHERE mpaid='{$mpaid}'"));
   $data=$data_rec[$jns];

   $triple = array(6,20,33);
   for($i=0;$i<=51;$i++)
   {
   		// PARSING yg double ajah
     $tpl->Assign('VCOL['.$i.']',$data[$i]);
	 if($data_rec['fisik_opt'][$i]=='t')
	 {
	 	$chk[$i]['t'] = 'checked';
		$chk[$i]['f'] = '';
	 }
	 else
	 {
	 	$chk[$i]['t'] = '';
		$chk[$i]['f'] = 'checked';
	 }
 	$tpl->Assign('VCHECK_T_'.$i , $chk[$i]['t']);
	$tpl->Assign('VCHECK_F_'.$i , $chk[$i]['f']);
	
		// PARSING yg triple
		if(in_array($i,$triple))
		{
			if($data_rec['fisik_opt'][$i]=='1')
			 {
				$chk[$i]['1'] = 'checked';
				$chk[$i]['2'] = '';
				$chk[$i]['3'] = '';
			 }
			 elseif($data_rec['fisik_opt'][$i]=='2')
			 {
				$chk[$i]['1'] = '';
				$chk[$i]['2'] = 'checked';
				$chk[$i]['3'] = '';
			 }
			 else
			 {
			 	$chk[$i]['1'] = '';
				$chk[$i]['2'] = '';
				$chk[$i]['3'] = 'checked';
			 }
			$tpl->Assign('VCHECK_1_'.$i , $chk[$i]['1']);
			$tpl->Assign('VCHECK_2_'.$i , $chk[$i]['2']);
			$tpl->Assign('VCHECK_3_'.$i , $chk[$i]['3']);
		}
   }
   
   $sql = "SELECT c.doctor_id, e.nama
			FROM   mcu_paket_d a, mcu_module b, mcu_dokter c, mcu_pasien d, list_dokter e
			WHERE  a.mmid=b.mmid AND a.mpid=d.mpid AND b.is_form ='t' AND b.mmid=1
				   AND c.regpid=d.regpid AND c.mpdid=a.mpdid
				   AND d.mpaid=".$mpaid." AND e.pid=c.doctor_id";
	$cur_dok = $base->dbGetOne($sql);
   
   $sql  = "SELECT nama,pid FROM list_dokter";
   $rs  = $base->dbQuery($sql);
   $list_dokter = $rs->getMenu2('doc_id',$cur_dok,$blank1stItem=false,$multiple=false,$size=0, $selectAttr='');   
   
   $tpl->Assign(array(
         'VMPAID'	=>$mpaid,
         'VJNS'		=>$jns,
		 'Pemeriksaan_Fisik'	=>$base->getLang('Pemeriksaan Fisik'),
		 'Nama_Pemeriksa'		=>$base->getLang('Nama pemeriksa'),
		 'Tekanan_Darah'		=>$base->getLang('Tekanan Darah'),
		 'Denyut_Nadi'			=>$base->getLang('Denyut Nadi'),
		 'Suhu'					=>$base->getLang('Suhu'),
		 'Frekuensi_pernafasan'	=>$base->getLang('Frekuensi pernafasan'),
		 'Tinggi_Badan'			=>$base->getLang('Tinggi Badan'),
		 'Berat_Badan'			=>$base->getLang('Berat Badan'),
		 'Massa_Indeks_Tubuh'	=>$base->getLang('Massa Indeks Tubuh'),
		 'Kepala'				=>$base->getLang('Kepala'),
		 'Bentuk'				=>$base->getLang('Bentuk'),
		 'Benjolan'				=>$base->getLang('Benjolan'),
		 'Warna_Rambut'			=>$base->getLang('warna rambut'),
		 'menit'				=>$base->getLang('Menit'),
		 'Uraian'				=>$base->getLang('Uraian'),
		 'Ya'					=>$base->getLang('ya'),
		 'Tidak'				=>$base->getLang('Tidak'),
		 'Tutup'				=>$base->getLang('Tutup'),	
		 'Simpan'				=>$base->getLang('Simpan'),
		 'Buta_Warna'			=>$base->getLang('Buta warna'),
		 'Mata'					=>$base->getLang('Mata'),
		 'Refleks_Cahaya'		=>$base->getLang('Reflek Cahaya'),
		 'Parsial'				=>$base->getLang('Parsial'),
		 'Hidung'				=>$base->getLang('Hidung'),
		 'Sekret'				=>$base->getLang('Sekret'),
		 'Telinga'				=>$base->getLang('Telinga'),
		 'Tenggorokan'			=>$base->getLang('Tenggorokan'),
		 'Bergranula'			=>$base->getLang('Granula'),
		 'Leher'				=>$base->getLang('Leher'),
		 'Kelenjar_Limfe'		=>$base->getLang('Kelenjar Limfe'),
		 'Dalam_diam_dan_pergerakan'=>$base->getLang('Dalam diam dan pergerakan'),
		 'kanan_dan_kiri'		=>$base->getLang('Kanan dan Kiri'),
		 'Simetris'				=>$base->getLang('Simetris'),
		 'Asimetris'			=>$base->getLang('Asimetris'),
		 'Sama_kuat'			=>$base->getLang('Sama Kuat'),
		 'Tak_sama_Kuat'		=>$base->getLang('Tak Sama Kuat'),
		 'Bunyi_paru'			=>$base->getLang('Bunyi Paru'),
		 'Bunyi_Jantung_I/II_murni'=>$base->getLang('Bunyi Jantung I/II Murni'),
		 'Jantung'				=>$base->getLang('Jantung'),
		 'Hepar_dan_Limpa'		=>$base->getLang('Hepar dan Limpa'),
		 'Teraba_membesar'		=>$base->getLang('Teraba Membesar'),
		 'Hangat'				=>$base->getLang('Hangat'),
		 'Panas'				=>$base->getLang('Panas'),
		 'Dingin'				=>$base->getLang('Dingin'),
		 'Ada'					=>$base->getLang('Ada'),
		 'Selesai'				=>$base->getLang('Selesai'),
		 'Teraba'				=>$base->getLang('Teraba'),
		 'Tak_Teraba'			=>$base->getLang('Tak Teraba'),
		 'Belum_Selesai'		=>$base->getLang('belum selesai'),
		 'VDOK'		=> $list_dokter,
         'SID'  	=>MYSID,
         ));
   $this->tpl =& $tpl;
  }/*}}}*/

  function sub_mcu_mata($base)/*{{{*/
  {
   $tpl = $base->_get_tpl("mcu_mata_form.html");
   
   $mpaid=$this->get_var('mpaid');
   $jns=$this->get_var('jenis');
   
   $data_rec=unserialize($base->dbGetOne("SELECT data FROM mcu_pasien WHERE mpaid='{$mpaid}'"));
   
   $data=$data_rec[$jns];
   
   for($i=0;$i<=7;$i++)
   {
     $tpl->Assign('VCOL['.$i.']',$data[$i]);
     for($j=0;$j<2;$j++)
     {
       $tpl->Assign('VCOL['.$i.']['.$j.']',$data[$i][$j]);
     }
   }
   $tpl->Assign(array(
         'VMPAID'=>$mpaid,
         'VJNS'=>$jns,
         'SID'  =>MYSID,
         ));
   $this->tpl =& $tpl;
  }/*}}}*/
  
  function sub_mcu_tht($base)/*{{{*/
  {
   $tpl = $base->_get_tpl("mcu_tht_form.html");
   $mpaid=$this->get_var('mpaid');
   $jns=$this->get_var('jenis');
   
   $data_rec=unserialize($base->dbGetOne("SELECT data FROM mcu_pasien WHERE mpaid='{$mpaid}'"));
   
   $data=$data_rec[$jns];
   
   for($i=0;$i<=4;$i++)
   {
     $tpl->Assign('VCOL['.$i.']',$data[$i]);
   }
   $tpl->Assign(array(
         'VMPAID'=>$mpaid,
         'VJNS'=>$jns,
         'SID'  =>MYSID,
         ));
   $this->tpl =& $tpl;
  }/*}}}*/
  
  function sub_mcu_neu($base)/*{{{*/
  {
   $tpl = $base->_get_tpl("mcu_neu_form.html");
   $mpaid=$this->get_var('mpaid');
   $jns=$this->get_var('jenis');
   
   $data_rec=unserialize($base->dbGetOne("SELECT data FROM mcu_pasien WHERE mpaid='{$mpaid}'"));
   
   $data=$data_rec[$jns];
   
   for($i=0;$i<=4;$i++)
   {
     $tpl->Assign('VCOL['.$i.']',$data[$i]);
   }
   $tpl->Assign(array(
         'VMPAID'=>$mpaid,
         'VJNS'=>$jns,
         'SID'  =>MYSID,
         ));
   $this->tpl =& $tpl;
  }/*}}}*/
  
  function sub_mcu_ekg($base)/*{{{*/
  {
   $tpl = $base->_get_tpl("mcu_ekg_form.html");
   $mpaid=$this->get_var('mpaid');
   $jns=$this->get_var('jenis');
   
   $data_rec=unserialize($base->dbGetOne("SELECT data FROM mcu_pasien WHERE mpaid='{$mpaid}'"));
   
   $data=$data_rec[$jns];
   
   for($i=0;$i<=4;$i++)
   {
     $tpl->Assign('VCOL['.$i.']',$data[$i]);
   }
   $tpl->Assign(array(
         'VMPAID'=>$mpaid,
         'VJNS'=>$jns,
         'SID'  =>MYSID,
         ));
   $this->tpl =& $tpl;
  }/*}}}*/

  function sub_mcu_simpul($base)/*{{{*/
  {
   $tpl = $base->_get_tpl("mcu_simpul_form.html");
   $mpaid=$this->get_var('mpaid');
   
   $data_rec=unserialize($base->dbGetOne("SELECT data FROM mcu_pasien WHERE mpaid='{$mpaid}'"));
   
   $data=$data_rec['simpul'];

   for($i=0;$i<=1;$i++)
   {
     $tpl->Assign('VCOL['.$i.']',$data[$i]);
   }
	if($data[2] == 't') $check_t = 'checked';
	if($data[2] == 'f') $check_f = 'checked';
   $tpl->Assign(array(
		'VCHECK_T'	=> $check_t, 
		'VCHECK_F'	=> $check_f,
         'VMPAID'=>$mpaid,
		 'Simpan'		=>$base->getLang('simpan'),
		 'Tutup'		=>$base->getLang('tutup'),
		 'Ya'			=>$base->getLang('ya'),
		 'Tidak'		=>$base->getLang('tidak'),
		 'Saran'		=>$base->getLang('saran'),
		 'Kesimpulan'	=>$base->getLang('kesimpulan'),
         'SID'  =>MYSID,
         ));

   $this->tpl =& $tpl;
  }/*}}}*/
  
  function sub_mcu_bedah($base)/*{{{*/
  {
   $tpl = $base->_get_tpl("mcu_bedah_form.html");
   $mpaid=$this->get_var('mpaid');
   $jns=$this->get_var('jenis');
   
   $data_rec=unserialize($base->dbGetOne("SELECT data FROM mcu_pasien WHERE mpaid='{$mpaid}'"));
   
   $data=$data_rec[$jns];
   
   for($i=0;$i<=18;$i++)
   {
     $tpl->Assign('VCOL['.$i.']',$data[$i]);
   }
   $tpl->Assign(array(
         'VMPAID'=>$mpaid,
         'VJNS'=>$jns,
         'SID'  =>MYSID,
         ));
   $this->tpl =& $tpl;
  }/*}}}*/
  
  function sub_mcu_obs($base)/*{{{*/
  {
   $tpl = $base->_get_tpl("mcu_obs_form.html");
   $mpaid=$this->get_var('mpaid');
   $jns=$this->get_var('jenis');
   
   $data_rec=unserialize($base->dbGetOne("SELECT data FROM mcu_pasien WHERE mpaid='{$mpaid}'"));
   
   $data=$data_rec[$jns];
   
   for($i=0;$i<=3;$i++)
   {
     $tpl->Assign('VCOL['.$i.']',$data[$i]);
   }
   $tpl->Assign(array(
         'VMPAID'=>$mpaid,
         'VJNS'=>$jns,
         'SID'  =>MYSID,
         ));
   $this->tpl =& $tpl;
  }/*}}}*/

  function sub_mcu_gigi($base)/*{{{*/
  {
   $tpl = $base->_get_tpl("mcu_gigi_form.html");
   $mpaid=$this->get_var('mpaid');
   $jns=$this->get_var('jenis');
   
   $data_rec=unserialize($base->dbGetOne("SELECT data FROM mcu_pasien WHERE mpaid='{$mpaid}'"));
   
   $data=$data_rec[$jns];
   
   for($i=0;$i<=8;$i++)
   {
     $tpl->Assign('VCOL['.$i.']',$data[$i]);
   }

   $did=$base->dbGetOne("SELECT did FROM department WHERE dept_code='Gigi'");
   
   $sqlj = "SELECT keterangan,dimgid FROM dept_image WHERE did='{$did}'";
   $rsj = $base->dbquery($sqlj);
   $tpl->Assign(array(
         'VISIMG' =>($data['is_img']=='t')?'':'disabled',
         'VMPAID' =>$mpaid,
         'VJNS'   =>$jns,
         'SID'    => MYSID,
         'DIMGID' => $rsj->fields['dimgid'],
         'SIMG'   => $rsj->getMenu2('dimgid',$dimgid,false,false,0,'class="textbox" onChange="document.drew.changeImage(\'index.php?mod=poly_image_show&cmd=real_show_image&dimgid=\'+this.options[this.selectedIndex].value + \'&'.MYSID.'&tipe=png.png\');"'),
         ));
   $this->tpl =& $tpl;
  }/*}}}*/
  
  function sub_show_image_gigi($base)/*{{{*/
  {
    $mpaid=$this->get_var('mpaid');
    
    header('Content-type: image/png');
    
    $data_rec=unserialize($base->dbGetOne("SELECT data FROM mcu_pasien WHERE mpaid='{$mpaid}'"));
    
    $data = $data_rec[2]['img'];
    if ($data == '')
    {
      $im = @ImageCreate (400, 400) or die ("Cannot Initialize new GD image stream");
      $background_color = ImageColorAllocate ($im, 255, 255, 255);

      ImagePng ($im);
      imagedestroy($im);
      exit;
    }
    else
    {
      echo base64_decode($data);
      exit;
    }
  }/*}}}*/ 
  
  function sub_mcu_kar($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("mcu_kar_form.html");
    $mpaid=$this->get_var('mpaid');
    $jns=$this->get_var('jenis');
    
    $data_rec=unserialize($base->dbGetOne("SELECT data FROM mcu_pasien WHERE mpaid='{$mpaid}'"));
    
    $data=$data_rec[$jns];
    
    for($i=0;$i<=9;$i++)
    {
      $tpl->Assign('VCOL['.$i.']',$data[$i]);
      
      for($j=0;$j<=3;$j++)
      {
        $tpl->Assign(array(
              'VCOL['.$i.']['.$j.']'=>$data[$i][$j],
              'VCOL['.$i.']['.$j.'][0]'=>'',
              'VCOL['.$i.']['.$j.'][1]'=>'',
              ));
        
        if((($i=='5')&&($j=='0'))||(($i=='6')&&($j=='0'))||(($i=='8')&&($j=='0'))||(($i=='8')&&($j=='1')))
        {
          if($data[$i][$j]=='Ya')$tpl->Assign('VCOL['.$i.']['.$j.'][0]','checked');
          if($data[$i][$j]=='Tidak')$tpl->Assign('VCOL['.$i.']['.$j.'][1]','checked');
        }
        if((($i=='5')&&($j=='3'))||(($i=='6')&&($j=='2')))
        {
          if($data[$i][$j]=='Bulan')$tpl->Assign('VCOL['.$i.']['.$j.'][0]','selected');
          if($data[$i][$j]=='Tahun')$tpl->Assign('VCOL['.$i.']['.$j.'][1]','selected');
        }
      }
     
      if(($i=='1')||($i=='7')||($i=='9'))
      {
        if($data[$i]=='Ya')$tpl->Assign('VCOL['.$i.'][0]','Checked');
        if($data[$i]=='Tidak')$tpl->Assign('VCOL['.$i.'][1]','Checked');
      }
    }
    $tpl->Assign(array(
          'VMPAID'=>$mpaid,
          'VJNS'=>$jns,
          'SID'  =>MYSID,
          ));

    $this->tpl =& $tpl;
  }/*}}}*/
	
  function sub_mcu_inter($base)/*{{{*/
  {
   $tpl = $base->_get_tpl("mcu_inter_form.html");
   $mpaid=$this->get_var('mpaid');
   $jns=$this->get_var('jenis');
   
   $data_rec=unserialize($base->dbGetOne("SELECT data FROM mcu_pasien WHERE mpaid='{$mpaid}'"));
   
   $data=$data_rec[$jns];
   
   for($i=0;$i<=16;$i++)
   {
     $tpl->Assign('VCOL['.$i.']',$data[$i]);
   }
   $tpl->Assign(array(
         'VMPAID'=>$mpaid,
         'VJNS'=>$jns,
         'SID'  =>MYSID,
         ));
   $this->tpl =& $tpl;
  }/*}}}*/

  function sub_act_mcu_patient($base)/*{{{*/
  {
  	//$base->db->debug = true;  	
    $jns=$this->get_var('jenis');
    $mpaid=$this->get_var('mpaid');
    $col=$this->get_var('col');
    $gmbr=$this->get_var('gmbr');
    $fin=$this->get_var('finish');
    $skr=date("Y-m-d H:i:s");
	
    $data_rec=unserialize($base->dbGetOne("SELECT data FROM mcu_pasien WHERE mpaid='{$mpaid}'"));
	// TEST fisik option/radio
    for($i; $i<=42; $i++)
	{
		$data_rec['fisik_opt'][$i] = $this->get_var('chk'.$i);
	}
    if($jns=='2')
    {
      //gambar gigi/*{{{*/
      if($gmbr=='t')
      {
        loadclass('modules.draw_applet');
        $dimgid = $this->get_var('dimgid',-1);
        $w = $this->get_var('w',500);
        $h = $this->get_var('h',400);
        $dt = $this->get_var('data');              
        $draw = draw_applet::sub_get_ops_image($base,$w,$h,$dimgid,$dt);
        $col['is_img']='t';
        $col['img']=$draw;
      }
      else
      {
        $col['is_img']=$data_rec[$jns]['is_img'];
        $col['img']   =$data_rec[$jns]['img'];
      }/*}}}*/
    }
    if(empty($data_rec[$jns]))
    {
      $col['create_id']=$_SESSION['userdata']->pid;
      $col['create_time']=$skr;
    }
    $col['modify_id']=$_SESSION['userdata']->pid;
    $col['modify_time']=$skr;
    
    $data_rec[$jns]=$col;
  
    $data=serialize($data_rec);

    $sql="UPDATE mcu_pasien SET 
      data='{$data}',modify_id='".$_SESSION['userdata']->pid."',modify_time='{$skr}' WHERE mpaid='{$mpaid}'";
    $base->dbquery($sql);

    $regpid=$base->dbGetOne("SELECT regpid FROM mcu_pasien WHERE mpaid='{$mpaid}'");
	$sql_and = (@intval($jenis) > 0)?" AND a.mmid='{$jns}'" : '';
    $mpdid=$base->dbGetOne("SELECT a.mpdid FROM mcu_paket_d a,mcu_paket b,mcu_pasien c
        WHERE a.mpid=b.mpid AND a.mpid=c.mpid AND c.mpaid='{$mpaid}' ".$sql_and."");
    
    $rec['modify_time']=$rec['tgl_periksa']=$skr;
    $rec['modify_id']=$_SESSION['userdata']->pid;
    $rec['is_finished']=($fin=='true')?'t':'f';

    $sql="SELECT * FROM mcu_dokter WHERE regpid='{$regpid}' AND mpdid='{$mpdid}'";
    $rs=$base->dbquery($sql);
    $sqlu[] = $base->db->getUpdateSQL($rs,$rec);
	
	#$base->db->debug = true;
	// UPDATE dokter fisik, is in table mcu_dokter
	
	$sql = "SELECT c.mcudid
			FROM   mcu_paket_d a, mcu_module b, mcu_dokter c, mcu_pasien d, list_dokter e
			WHERE  a.mmid=b.mmid AND a.mpid=d.mpid AND b.is_form ='t' AND b.mmid=1
				   AND c.regpid=d.regpid AND c.mpdid=a.mpdid
				   AND d.mpaid=".$mpaid." AND e.pid=c.doctor_id";
	$mcudid = $base->dbGetOne($sql);
	$rec_doc['doctor_id'] = $this->get_var('doc_id');
	if(!empty($rec_doc['doctor_id']) && !empty($mcudid))
	{		
		$sql = "SELECT doctor_id FROM mcu_dokter WHERE mcudid=".$mcudid;
		$rs  = $base->dbQuery($sql);
		$sqlu[] = $base->db->getUpdateSQL($rs,$rec_doc);
	}
	$base->kcfg['soft_error'] = true;
	$base->db->beginTrans();
	

	foreach($sqlu as $k => $v)
	{
		$ok = $base->dbQuery($v);
		if(!$ok)
		{
			$base->db->rollBackTrans();
			break;
		}
	}
	if($ok)
		$base->db->commitTrans();
		
	$base->kcfg['soft_error'] = false;

    die("<script language=\"javascript\">window.opener.location.reload();window.close();</script>");
  }/*}}}*/

  function sub_mcu_edit_team($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("mcu_edit_team.html");
    $tpl ->defineDynamicBlock('row');
    $mpaid=$this->get_var('mpaid'); 
    $regpid=$this->get_var('regpid');
    
    $sql="SELECT b.pid,d.paket_name,c.doc_id FROM regpatient b,mcu_pasien c,mcu_paket d 
      WHERE b.regpid=c.regpid AND c.mpid=d.mpid AND b.regpid='{$regpid}'";
    $rs=$base->dbquery($sql);
  
    $sql_doc = "SELECT a.nama, a.pid FROM list_dokter a, doctor_dept b 
      WHERE a.empid = b.empid AND a.is_discharged = 'f' AND a.is_dead = 'f' ORDER BY nama";
    $rs_doc = $base->dbQuery($sql_doc);
    
    $tpl->assign(array(
          'VRM'=>$this->get_medical_record_id($rs->fields['pid']),
          'VREG'=>$this->get_admit_id($regpid),
          'VNM'=>$this->_get_patient_name($base,$rs->fields['pid']),
          'VPAKET'=>$rs->fields['paket_name'],
          'VKOOR'=>$rs_doc->getMenu2('doc_id',$rs->fields['doc_id'], false, false, 0, 'class="textbox"'),
          'VREGPID'=>$regpid,
          'VMPAID'=>$mpaid,
          'SID' =>MYSID,
          ));

    $sql="SELECT c.module_name,a.doctor_id,c.mmid,a.is_finished FROM mcu_dokter a,mcu_paket_d b,mcu_module c 
      WHERE a.mpdid=b.mpdid AND b.mmid=c.mmid AND c.is_form='t' AND a.regpid='{$regpid}' ORDER BY c.mmid";
    $rs=$base->dbquery($sql);
    $i=1;
    while(!$rs->EOF)
    {
      //$scripts .= "if (!checkBlank(frm.doctor_id_" .           
        //$this->_mmidAliases[$mmid] .
        //")) return false;\n";
      
      $dis=($rs->fields['is_finished']=='t')?'disabled':''; 
      $rs_doc = $base->dbQuery($sql_doc);
      $doclist=$rs_doc->getMenu2('dok['.$rs->fields['mmid'].']',$rs->fields['doctor_id'], false, false, 0, 
          'class="textbox" '.$dis);
                                                                                                      
      $tpl->assignDynamic('row',array(
            'VBG'=>($i%2==0)?'#f5f5f5':'#fafafa',
            'VNO'=>$i,
            'VMOD'=>$rs->fields['module_name'],
            'VDOK'=>$doclist,
            ));
      $i++;
      $rs->moveNext();
      $tpl->parseConcatDynamic('row');
    }
    $this->tpl =& $tpl;
  }/*}}}*/

  function sub_mcu_act_edit_team($base)/*{{{*/
  {
    $sqla=array();
    $mpaid=$this->get_var('mpaid');
    $regpid=$this->get_var('regpid');
    $doc=$this->get_var('dok');
    
    $data['doc_id']=$this->get_var('doc_id');
    $sql="SELECT * FROM mcu_pasien WHERE mpaid='{$mpaid}'";
    $rs=$base->dbquery($sql);
    
    $sqla[0] = $base->db->getUpdateSQL($rs,$data);
    
    if(is_array($doc))
    {
      $i=1;
            
      ksort($doc);
      reset($doc);
      foreach($doc as $k=>$v)
      {
        $mpdid=$base->dbGetOne("SELECT a.mpdid FROM mcu_paket_d a,mcu_paket b,mcu_pasien c 
            WHERE a.mpid=b.mpid AND b.mpid=c.mpid AND c.mpaid={$mpaid}  AND a.mmid='{$k}'"); 
          
        $data1['doctor_id']=$v;
        $sql="SELECT * FROM mcu_dokter WHERE regpid='{$regpid}' AND mpdid='{$mpdid}'";
        $rs=$base->dbquery($sql);

        $sqla[$i]=$base->db->getUpdateSQL($rs,$data1);
        $i++;
      }
    }
    
    $base->kcfg['soft_error'] = true;
    $base->db->beginTrans();
    
    $ok=true;
    
    foreach($sqla as $k=>$v)
    {
      if(!$ok)break;
      if($v!='')$ok = $base->dbquery($v);
    }
    
    if (!$ok)
    {
      $errmsg = $base->db->errorMsg();
      $tpl = $base->getMessagePage($base->getLang('Error: ').$errmsg);
      $base->db->rollbackTrans();
    }
    else
    {
      $base->db->commitTrans();
    }
    
    $base->kcfg['soft_error'] = false;    
    
    die("<script language=\"javascript\">window.opener.location.reload();window.close();</script>");
  }/*}}}*/
  
}	
?>
