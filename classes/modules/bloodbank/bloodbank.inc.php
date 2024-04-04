<?php
/**
 * @author ary andriansyah 
 * @author icep mulyana
 * modul bank darah versi baru September 2012 
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');

class bloodbank extends modules
{
	var $tpl = "";
	var $modname = "Blood Bank";
	var $pesan = "";
	
	//parameter 'base' is a caller class that extends base class
    function bloodbank(&$base,$submenu="")/*{{{*/
	{
        if (!defined("BASE_LOADED")) die("Blood Bank: base class not loaded");
    
        //run parent's constructor
        $this->modules();
    
        if (method_exists($this,"sub_$submenu"))
        {
          $func = "sub_$submenu";
          $this->$func($base);
        }
        else htmldie("Blood Bank: no submenu '$submenu' function");
        return $this;
	}/*}}}*/

	function sub_controller($base)/*{{{*/
    {
        $submenu = $this->get_var('cmd');
        if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
        {
          $func = "sub_$submenu";
          $this->$func($base);
        }
        else return $this->sub_view_flow($base);
	}/*}}}*/
	
	function sub_view_flow($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('module_flow.html');
        $tpl->assign('IMG','images/logo_big.gif');
		$this->tpl =& $tpl;
	}/*}}}*/
    
    //new modified @ icep 260712
    function sub_menu_bloodbank($base)/*{{{*/
    {
		$tpl = $base->_get_tpl("top_menu.html");
		$tpl->defineDynamicBlock('lst');
	 
		$menus = array(				
				$base->getLang('Pesan Baru') => array('pipette.png','?is_inp=f&is_bebas=f&is_lab=t&mod=bloodbank_order&' . MYSID),
				$base->getLang('Isi Hasil') => array('pipette-pencil.png','?mod=bloodbank&cmd=list_order&' . MYSID),
				$base->getLang('Inventory Darah') => array('pipette-minus.png',array(
                    $base->getLang('Permintaan')    => '?mod=bloodbank_inventory_new&cmd=permintaan_list&' . MYSID,
                    $base->getLang('Penerimaan')    => '?mod=bloodbank_inventory_new&cmd=penerimaan_list&K=A&' . MYSID,
                    $base->getLang('Retur')         => '?mod=bloodbank_inventory_new&cmd=retur_list&K=A&' . MYSID,
                    $base->getLang('Pengambilan Darah') => '?mod=bloodbank_inventory_new&cmd=list_ambil_darah&K=A&' . MYSID,
                )),
				$base->getLang('Transfer') => array('pipette-arrow.png','?mod=bloodbank_transfer&' . MYSID),
				$base->getLang('Setup Bloobank') => array('pipette-exclamation.png','?mod=setup_bloodbank&' . MYSID),
				//$base->getLang('Laporan') => array('pipette-plus.png','?is_inp=f&is_bebas=f&is_lab=t&mod=bloodbank_laporan&' . MYSID),
                $base->getLang('Laporan') => array('pipette-plus.png',array(
                    $base->getLang('Laporan Model Lama')    => '?is_inp=f&is_bebas=f&is_lab=t&mod=bloodbank_laporan&' . MYSID,
                    $base->getLang('Laporan New (under construction)')    => '?mod=bloodbank_report&' . MYSID,
                )),
                
	 		 );
			 
		$mod = $this->get_var('mod');
		$this->set_topmenu($menus,$tpl);
		$this->tpl =& $tpl;
    }/*}}}*/
	
	
	function sub_pesan_baru($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('bloodbank_add.html');
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_bloodbank_list_order($base)/*{{{*/
	{
		
	
	}/*}}}*/
	
	function sub_bloodbank_menu_setup ($base)/*{{{*/
	{
	
		$tpl = $base->_get_tpl("top_menu_sub_bloodbank.html");
		$tpl->defineDynamicBlock('lst');
		$mod = $this->get_var('mod');
		$K=$this->get_var('K');
		if($K!='') $mod='bloodbank_stok';
		
		
		
	    $tpl->Assign(array('SUBMODULENAME' => ''));
		$menus = array(
          //$base->getLang('Informasi Stok') => '?mod=bloodbank_informasi&K=A&' . MYSID,
          $base->getLang('View Stok')=> '?mod=bloodbank_inventory&cmd=view_stok&K=A&' . MYSID,
          $base->getLang('List Penerimaan Darah')=>'?mod=bloodbank_inventory&cmd=list_terima&K=A&'.MYSID,
          $base->getLang('Terima Darah')=>'?mod=bloodbank_inventory&cmd=inventori&K=A&'.MYSID,
          $base->getLang('Pengambilan Darah')=>'?mod=bloodbank_inventory&cmd=list_ambil_darah&K=A&'.MYSID,
          $base->getLang('List Retur Darah')=>'?mod=bloodbank_inventory&cmd=list_retur&K=A&'.MYSID,
          $base->getLang('Retur Darah')=>'?mod=bloodbank_inventory&cmd=retur&K=A&'.MYSID,
          //$base->getLang('Ubah Jenis Darah')=>'?mod=laboratorium_newtest&'.MYSID,
          //$base->getLang('Pengembalian Darah') => '?mod=laboratorium_listjob&' . MYSID,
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
	
    function sub_bloodbank_menu_transfer ($base)/*{{{*/
	{
	
		$tpl = $base->_get_tpl("top_menu_sub_bloodbank.html");
		$tpl->defineDynamicBlock('lst');
		$mod = $this->get_var('mod');
		$K=$this->get_var('K');
		if($K!='') $mod='bloodbank_stok';
		
		
		
	  $tpl->Assign(array('SUBMODULENAME' => ''));
		$menus = array(
          $base->getLang('List Transfer Darah')=>'?mod=bloodbank_transfer2&cmd=list_transfer&K=A&'.MYSID,
          $base->getLang('Transfer Darah')=>'?mod=bloodbank_transfer2&cmd=transfer&K=A&'.MYSID,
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

	/**-------------- Setup Bloodbank -----------------**/
	function sub_setup_bloodbank($base)//*{{{*/
	{
		$tpl=$base->_get_tpl('list_Setup_bloodbank.html');
		$tpl->defineDynamicBlock('row1');
		
		$tpl->assign(array(
		'TITLE'=>$base->getLang('Setup Bloodbank'),
		'ADD'=>$base->getLang('Tambah'),
		'NO'=>$base->getLang('No'),
		'GROUP'=>$base->getLang('Group'),
		'SHORTNAME'=>$base->getLang('Shortname'),
		'Nama'=>$base->getLang('Nama'),
		'Satuan'=>$base->getLang('Satuan'),
		'FUNGSI'=>$base->getLang('Fungsi'),
		'IMG1'	=> "<img src=\"images/icon/rp.gif\" alt=\"Lihat Tarif Khusus\" border=\"0\" align=\"absmiddle\">",
		'ALT1'	=> "Lihat Harga Khusus",
		'IMG2'=>"<img src=\"images/icon/waiting.gif\" alt=\"Edit Jenis Setup\" border=\"0\" align=\"absmiddle\">",
		'ALT2'	=> "Edit Jenis Setup",
		'IMG3'=>"<img src=\"images/icon/cancel_admission.gif\" alt=\"Delete Jenis Setup\" border=\"0\" align=\"absmiddle\">",
		'ALT3'=> "Delete Jenis setup",
		'SID' =>MYSID
		));
		
		//$sql="select distinct C.bbpg_name,A.bb_name,A.satuan,A.param_price 
			  //from bb_param A,bb_paramgroup C where A.bbpgid==C.bbpgid";
			  
		$sql="SELECT DISTINCT A.bbpg_name,B.bbpid,B.short_name,B.bb_name,B.tarif,B.tarif_p,B.Satuan FROM
			  bb_paramgroup A,bb_param B where A.bbpgid=B.bbpgid";
		$rs=$base->dbquery($sql);
		
		$rss=$base->db->Execute($sql);
		$count_row= $rss->RecordCount();
		
		$p=new TeraNavbar($base);
		$rs=$p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$l="";
		$links=$p->getlinks("all","on");
		
		if($count_row > 15)
		{
			for($y=0;	$y < count($links); $y++)
			{
				$l.=$links[$y]."&nbsp;&nbsp;";
			}
				
			$tpl->assign('PREVNEXT',$l);
		}else
		{
			$tpl->assign('PREVNEXT','');			
		}
		
		if($rs->EOF)
		{
			$tpl->assign('row1','');
			$tpl->assign('KET','Data Setup Bloodbank Masih Kosong');
		}
		else
		{
			$tpl->assign('KET','');
		}
		
		$no=1;
		$color[1]='#DEE0E0';
		$color[2]='#F3F3F8';
		
		$num=(@intval($this->Q['row']))*15;
		$n=1;
		
		while(!$rs->EOF)
		{
			
			($n==1)?$n=2:$n=1;
			$tpl->assignDynamic('row1',array(
						'VNO'	=>	$no+$num,
						'BGCOLOR'	=>	$color[$n],
						'VGROUP' =>$rs->fields['bbpg_name'],
						'VSHORT'=>$rs->fields['short_name'],
						'VNAMA'	=> $rs->fields['bb_name'],
						'VJNS'	=>	$rs->fields['satuan'],
						'VBHN_KON'	=> $this->format_money($base,$rs->fields['tarif']),
						'VB_HRP'	=> $this->format_money($base,$rs->fields['tarif_p']),
						'BBPID' => $rs->fields['bbpid'],
						'TRF_KHS' => 'Lihat Harga Khusus',
						'EDIT' => 'edit Jenis Setup',
						'DELETE'	=> 'Delete Jenis Setup',
            			'SID'	=>	MYSID
						));
			$tpl->parseConcatDynamic('row1');
			$rs->MoveNext();
			$no++;
		}
		
		$this->tpl=$tpl;
		
	}//*}}}*/
  
    /** ------------------ Edit Setup Bloodbank -------------------**/
    function sub_edit_bloodbank($base)//*{{{*/
    {	
    	$bbpid=$this->get_var('bbpid');
      	$tpl=$base->_get_tpl('edit_bloodbank.html');
    	
    	$sql="SELECT * FROM bb_param WHERE bbpid=$bbpid";
    	$rs=$base->dbquery($sql);
    	
    	$sql="SELECT * FROM bb_paramgroup";
    	
    	$gmtid = @intval($rs->fields['gmtid']);
    	$bbpgid= @intval($rs->fields['bbpgid']);	
    	
    	$sql="SELECT bbpg_name,bbpgid FROM bb_paramgroup";
    	$rsg=$base->dbquery($sql);
    	$A=$rsg->getmenu2('bbpgid',$bbpgid,false,false,0,'class="textbox"');
    	
    	/*$sql="SELECT bbpg_name,bbpgid FROM bb_paramgroup";
    	$rsg=$base->dbquery($sql);
    	$A=$rsg->getmenu2('bbpgid',$bbpgid,false,false,0,'class="textbox"');
    	*/
    	$sql4 = "SELECT gmtcode||' '||gmtdesc,gmtid FROM gl_master_trans ORDER BY gmtcode";
        $rs4 = $base->dbquery($sql4);
        $tpl->assign('V_KODE_TRANS', $rs4->getMenu2('gmtid',$gmtid,false,false,0, 'class="textbox"'));
    		
    	$tpl->assign(array(
    		'TITLE'=>$base->getLang('Edit Setup Bloodbank'),
    		'NAMA'=>$base->getLang('Nama'),
    		'GROUP'=>$base->getLang('Group'),
    		'VRAD_GROUP'=>$A,
    		'SATUAN'=>$base->getLang('Satuan'),
    		'SHORTNAME'=>$base->getLang('Shortname'),
    		'HARGA'=>$base->getLang('Harga'),
    		'HARGA_Pr'=>$base->getLang('Harga Perusahaan'),
    		'KODE_TRANSAKSI'=>$base->getLang('Kode Transaksi'),
    		'SIMPAN'=>$base->getLang('Edit'),
    		'BATAL'=>$base->getLang('Batal'),
    		'VNAMA'=>$rs->fields['bb_name'],
    		'VSATUAN'=>$rs->fields['satuan'],
    		'VSHORTNAME'=>$rs->fields['short_name'],
    		'V_HARGA'=>substr($rs->fields['tarif'],0,-3),
    		'V_HARGA_Pr'=>substr($rs->fields['tarif_p'],0,-3),
    		'BBPID'=>$rs->fields['bbpid'],
    		
    		));
    		
    	$this->tpl=$tpl;
 	
    }//*}}}*/
  
    /** ---------------- ACT Edit Setup Bloodbank ---------------- **/
    function sub_act_edit_bloodbank($base)//*{{{*/
    {
  
  	$base->db->debug=true;
	
  	$bbpid=$this->get_var('bbpid');
	$nama=$this->get_var('nama');
	$shortname=$this->get_var('shortname');
	$satuan=$this->get_var('satuan');
	$bbpgid=$this->get_var('bbpgid');
	$h1=$this->get_var('HRG');
	$h2=$this->get_var('HRG_PR');
  
  	$sql="update bb_param set satuan='$satuan',bb_name='$nama',short_name='$shortname',bbpgid='$bbpgid',
		  tarif='$h1',tarif_p='$h2' where bbpid='$bbpid'";
		  
	$rs=$base->dbquery($sql);
	
	
	die("<script language='javascript'>window.opener.location.reload();window.close();</script>"); 
  
    }//*}}}*/
  
    /** -------------------ADD Setup Bloodbank ------------------**/
    function sub_add_bloodbank($base)//*{{{*/
    {
  	$tpl=$base->_get_tpl('tambah_setup_bloodbank.html');
	
	$sql="SELECT  bbpg_name,bbpgid FROM bb_paramgroup";
	$rs=$base->dbquery($sql);
	$aku=$rs->getmenu2('bbpgid',$bbpgid,false,false,0,'class="textboc"');
	
	
	$sql4 = "SELECT gmtcode||' '||gmtdesc,gmtid FROM gl_master_trans ORDER BY gmtcode";
    $rs4 = $base->dbquery($sql4);
    $tpl->assign('V_KODE_TRANS', $rs4->getMenu2('gmtid',$gmtid,false,false,0, 'class="textbox"'));
	
		$tpl->assign(array(
		'TITLE' => $base->getLang('Tambah Setup Bloodbank'),
		'NAMA' => $base->getLang('Nama'),
		'GROUP' =>$base->getLang('Group'),
		'VRAD_GROUP' =>$aku,
		'SATUAN' => $base->getLang('Satuan'),
		'SHORTNAME'=>$base->getLang('Shortname'),
		'HARGA'=>$base->getLang('Harga'),
		'HARGA_Pr'=>$base->getLang('Harga Perusahaan'),
		'KODE_TRANS'=>$base->getLang('Kode Transaksi'),
		'SIMPAN' => $base->getLang('Simpan'),
		'BATAL' => $base->getLang('Batal')
		));
	
	$this->tpl=$tpl;
  
  
    }//*}}}*/
  
    /** ------------- ACT Add Bloodbank -------------------**/
    function sub_act_add_bloodbank($base)//*{{{*/
    {
  	
	$base->db->debug=true;
	$da=array();
  	$da['bb_name']=$this->get_var('nama');
	$da['gmtid']=$this->get_var('gmtid');
  	$da['satuan']=$this->get_var('satuan');
	$da['tarif']=$this->get_var('harga');
	$da['tarif_p']=$this->get_var('harga_pr');
	$da['bbpgid']=$this->get_var('bbpgid');
	$da['short_name']=$this->get_var('shortname');
	$da['create_id']=$da['modify_id']=$_SESSION['user_data']->pid;
	
	$base->kcfg['soft_error'] = true;
    $base->db->beginTrans();
    
    $sql="SELECT * FROM bb_param WHERE 1=2";
    $rs=$base->dbquery($sql);
    
    $sql = $base->db->getInsertSQL($rs,$da);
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
  
  
    }//*}}}*/
 
    /*$$$$$$$$$$$$$$$$$$$$$$$$$$$ TARIF RAWAT INAP $$$$$$$$$$$$$$$$$$$$$$$$$$$$$$$$$$$$$$$*/ 
    /** ------------- DELETE Setup Bloodbank ----------------- **/
    function sub_Del_Setup_Bloodbank($base)//*{{{*/
    {
  	$A=$this->get_var('bbpid');
	
  	$sql="DELETE FROM bb_param where bbpid='$A'";
	$rs=$base->dbquery($sql);
	
	$this->sub_setup_bloodbank($base);
  
  
    }//*}}}*/
  
  
    /** ------------- ORDER _Bloodbank_------------ **/
    // modified by icep 280912
    function sub_bloodbank_detail_inap2($base)//*{{{*/
    {
  	$d = new dateparse();
		$tpl = $base->_get_tpl('bloodbank_order.html');
		$tpl->defineDynamicBlock('rowjs');
    $tpl1 =& $tpl->defineDynamicBlock('row');
    $tpl2 =& $tpl1->defineDynamicBlock('row1');

		$regpid=$this->get_var('regpid');
		$pid=$this->get_var('pid');
		$is_inp=$this->get_var('is_inp');
		$is_igd=$this->get_var('is_igd');
		
		$sql="select A.name_real,A.date_birth,A.addr_str,A.sutri,A.pid,A.sex,B.regpid,B.nama_bebas,B.sex_bebas from person A ,regpatient B
			  where A.pid=B.pid and B.regpid='$regpid'";
		$sql.= ($is_inp!='') ? " And B.is_inpatient='$is_inp'" : "";
		
		$rs=$base->dbquery($sql);
		
		$sql2="select A.nama,A.pid from list_dokter A where A.is_dead='f' AND A.is_discharged='f'"; 
		$rsg=$base->dbquery($sql2);
		$DC=$rsg->getmenu2('docid','',false,false,0,'class="textbox"');
		
		if($is_inp=='t')$B="Rawat Inap"; else $B="Rawat Jalan";
		
		if($is_igd=='t')$B="IGD";
			
    $sql_b="
        SELECT 'Kebidanan' as dr,1 as id UNION
        SELECT 'Bedah',2 UNION
        SELECT 'Anak',3 UNION
        SELECT 'Penyakit Dalam',4 UNION
        SELECT 'Lain-lain',5
        ORDER BY id
        
        ";
    $rs_b=$base->dbquery($sql_b);
		$dr_bg=$rs_b->getmenu2('dr_bag','',true,false,0,'class="textbox"');
		if($rs->fields['pid']=='0')
		{
			$kelamin = $rs->fields['sex_bebas'];
		}
		else
		{
			$kelamin = $rs->fields['sex'];
		}
		
		if($kelamin=='f')
		{
			$vkelamin=$base->getLang('Perempuan');
		}
		elseif($kelamin=='m')
		{
			$vkelamin=$base->getLang('Laki-laki');
		}
		
		$tpl->assign(array(
			'V_REG'			=>$this->get_admit_id($rs->fields['regpid']),
			'V_REK'			=>$this->get_medical_record_id($rs->fields['pid']),
			'V_BG'			=>$B,
			'V_RS'			=>$base->dbGetOne("select data from configs where confname='company_name'"),
			'V_DOC'			=>$DC,
			'V_OS'			=>($rs->fields['pid']=='0')?$rs->fields['nama_bebas']:$rs->fields['name_real'],
			'V_NAMA_SUAMI'	=>$rs->fields['sutri'],
			'V_TGL_LAHIR'	=>$rs->fields['date_birth'],
			'V_ALAMAT'		=>$rs->fields['addr_str'],
			'VDD' 			=> $d->get_combo_option_date(date("d")),
			'VMM' 			=> $d->get_combo_option_month(date("m")),
			'VYY' 			=> $d->get_combo_option_year(date("y"),date('Y'),date('Y')+1),
			'VDD1' 			=> $d->get_combo_option_date(date("d")),
			'VMM1' 			=> $d->get_combo_option_month(date("m")),
			'VYY1' 			=> $d->get_combo_option_year(date("y"),date('Y'),date('Y')+1),
			'VREGPID'		=> $regpid,
			'VBAGIAN'   	=> $dr_bg, 
			'Vkelamin'		=> $vkelamin,
			'IMGLOGO'		=> $base->dbGetOne("select data from configs where confname='logo_print'"),
			));
			
			
    $sql="SELECT * FROM bb_paramgroup ORDER BY bbpgid";
    $rs=$base->dbquery($sql); 
	$jml = 0;
    while(!$rs->EOF)
    {
      $sql2="select * from bb_param WHERE bbpgid={$rs->fields['bbpgid']} ORDER BY bbpid";
      $rs2=$base->dbquery($sql2);
      while(!$rs2->EOF)
      {
	  	$jml++;
        $tpl1->assignDynamic('row1',array(
						'VPARAM'	=>$rs2->fields['bb_name'].' ('.$rs2->fields['short_name'].')',
            'VPARAMID'=>$rs2->fields['bbpid'],
			'VSATUAN'=>$rs2->fields['satuan'],
						));
			  $tpl1->parseConcatDynamic('row1');
        
        $tpl->assignDynamic('rowjs',array(
            'VPARAMID'=>$rs2->fields['bbpid'],
			'VSATUAN'=>$rs2->fields['satuan'],
						));
			  $tpl->parseConcatDynamic('rowjs');
			  
        $rs2->MoveNext();
		  }
      $tpl->assignDynamic('row',array(
						'VGROUP'	=>$rs->fields['bbpg_name'],
            ));
			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
      $tpl2->emptyParsedPage();
    }

    $sqc = "select tdkname, ptiid from poly_tdk_list where ptsid=69 order by tdkname";
    $rc = $base->dbquery($sqc);
    $vc = $rc->getMenu2('ptiid', $ptiid, true, false, 0, 'class="textbox"');
    $tpl->assign(array(
      'VC'  =>  $vc,
      'TTD' => $d->get_combo_option_date(date("d")),
        'TTM' => $d->get_combo_option_month(date("m")),
        'TTY' => $d->get_combo_option_year(date("y"),date('Y'),date('Y')+1),
    ));
	
	$tpl->assign('jml',$jml);
				
		$this->tpl = $tpl;
    }//*}}}*/
  
    /*================ ACT ORDER Blodbank ==================== */
    function sub_act_bloodbank_order($base)/*{{{*/
    {
    $rec  = array();
    $rec1 = array();
    $sqla = array();

    $coombtest = $this->get_var('coombtest');
    $darah = $this->get_var('darah');

    $rec['bboid']=$base->dbGetOne("SELECT nextval('bb_order_bboid_seq')");
    $rec['bb_type']=1;
    $rec['regpid']=$this->get_var('regpid');
    $rec['doctor_id']=$this->get_var('docid');
    $rec['order_date']=$this->get_var('yy').'-'.$this->get_var('mm').'-'.$this->get_var('dd');
    $rec['use_date']=$this->get_var('yy1').'-'.$this->get_var('mm1').'-'.$this->get_var('dd1');
    $rec['order_diag']=serialize($this->get_var('diag'));
    $rec['dr_bag']=$this->get_var('dr_bag');
    $rec['modify_id']=$rec['create_id']=$_SESSION['userdata']->pid;

    if($darah!='') {
      $sql = "SELECT * FROM bb_order WHERE 1=2";
      $rs  = $base->dbquery($sql);
      $sqla[] = $base->db->getInsertSQL($rs,$rec);

      $cc=$this->get_var('cc');
      $ktg=$this->get_var('ktg');
      foreach($cc as $k=>$v)
      {
        $rec1['bboid']=$rec['bboid'];
        $rec1['bbpid']=$k;
        $rec1['count']=1;
        $rec1['status']=9;
        $rec1['vol_tot']=$v;
        $rec1['modify_id']=$rec1['create_id']=$_SESSION['userdata']->pid;
      
        for($i=1;$i<=$ktg[$k];$i++)
        {
          $sql = "SELECT * FROM bb_order_detail WHERE 1=2";
          $rs  = $base->dbquery($sql);
          $sqla[] = $base->db->getInsertSQL($rs,$rec1);
        }
      }
    }

    if($coombtest!='') {
      $rec2['ptiid'] = $this->P['ptiid'];
      $rec2['tgl_tindakan'] = $this->P['tty'].'-'.$this->P['ttm'].'-'.$this->P['ttd'];
      $rec2['diagnosa'] = $this->P['diagnosa'];
      $rec2['doctor_id']=$this->get_var('docid');
      $rec2['modify_id']=$rec2['create_id']=$_SESSION['userdata']->pid;
      $rec2['regpid']=$this->get_var('regpid');
      $rec2['jumlah']=1;

      $sql = "select * from patient_tindakan where 1=2";
      $rs  = $base->dbquery($sql);
      $sqla[] = $base->db->getInsertSQL($rs,$rec2);
    }
    
    //$base->db->debug=true;
    $base->kcfg['soft_error'] = true;
    $ok = true;
    //print_r($sqla);die();
    foreach ($sqla as $k=>$v) $ok=$base->dbquery($v);
    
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
    //die();
    $base->kcfg['soft_error'] = false;
    die("<script language=\"javascript\">
        window.opener.location.replace('?mod=bloodbank&cmd=list_order&".MYSID."');window.close();
        </script>");
    }/*}}}*/

    function sub_list_order($base)/*{{{*/
    {
  	$d = new dateparse();
		$tpl = $base->_get_tpl('bloodbank_list_order.html');
		$tpl->defineDynamicBlock('row');
    
    $sql="SELECT * FROM regpatient b,bb_order c 
        WHERE b.regpid=c.regpid AND c.bb_type='1' AND c.is_finish='f'
        ORDER BY c.order_date";
    //$rs=$base->dbquery($sql);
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
      $tpl->assign('PREVNEXT',$l);
    }
    else
    {
      $tpl->assign('PREVNEXT','');
    }
	
	if($rs->EOF) $tpl->assign('row','Tidak Ada Data Pasien Pesan Darah');
    $i=1+($this->get_var('row')*$base->kcfg['maxnum']);
    while(!$rs->EOF)
    {
      $tpl->assignDynamic('row',array(
						'VNO'	=>$i,
            'VBBOID' => $rs->fields['bboid'],
            'VTGL_ORDER' => $d->dbtstamp2string($rs->fields['order_date']),
            'VNO_RM'  => $this->get_medical_record_id($rs->fields['pid']),
            'VNAMA' => $this->_get_patient_name($base,@intval($rs->fields['pid'])),
            'VNO_REGISTRASI' => $this->get_admit_id($rs->fields['regpid']),
            'VREGPID'=> $rs->fields['regpid'],
            'VNO_ORDER' => $rs->fields['bboid'],
            'VPEN'  => ($rs->fields['ifirm_id']=='')?'-':$base->dbGetOne('select ifirm_name from insurance_firm where ifirm_id='.$rs->fields['ifirm_id']),
            'SID' => MYSID
            ));
			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
      $i++;
    }
	
	$tpl->assign(array(
		'List_Order_Bloodbank'	=> $base->getLang('List Order Bloodbank'),
		'Tgl_Order'				=> $base->getLang('Tanggal Order'),
		'Nama_Pasien'			=> $base->getLang('Nama Pasien'),
		'Penjamin'				=> $base->getLang('Penjamin'),
		'Fungsi'				=> $base->getLang('Fungsi'),
	));
	
		$this->tpl = $tpl;
    }/*}}}*/
 
    function sub_bloodbank_hasil($base)/*{{{*/
    {
  	$d = new dateparse();
		$tpl = $base->_get_tpl('bloodbank_hasil.html');
    $tpl1 =& $tpl->defineDynamicBlock('row');
    $tpl2 =& $tpl1->defineDynamicBlock('row1');

    $regpid=$this->get_var('regpid');
    $bboid=$this->get_var('bboid');
	
    $A=$_SESSION['userdata']->pid;
    $sq="SELECT name_real from person where pid='$A'";
    $rf=$base->dbquery($sq);
	
    $sql="SELECT *,c.doctor_id FROM person a ,regpatient b,bb_order c
			  WHERE a.pid=b.pid AND b.regpid=c.regpid AND c.bboid='$bboid'";
		
    $rs=$base->dbquery($sql);
    
    if (!empty($rs->fields['data_cross']))return $this->sub_bb_hasil_kantong($base);

    $tpl->assign(array(
			'V_REG'			=>$this->get_admit_id($rs->fields['regpid']),
			'V_REK'			=>$this->get_medical_record_id($rs->fields['pid']),
			'V_BG'			=>($rs->fields['is_inpatient']=='f')?'Rawat Jalan':'Rawat Inap',
			'V_RM'			=>$base->getLang('RSHJ'),
			'V_DOC'			=>$this->_get_doctor_name($base,$rs->fields['doctor_id']),
			'V_OS'			=>$rs->fields['name_real'],
			'V_NAMA_SUAMI'	=>$rs->fields['sutri'],
			'V_TGL_LAHIR'	=> $d->dbtstamp2string($rs->fields['date_birth']),
			'V_ALAMAT'		=>$rs->fields['addr_str'],
      'V_TGLP'  => $d->dbtstamp2string($rs->fields['order_date']),
      'V_TGLD'  => $d->dbtstamp2string($rs->fields['use_date']),
      'VDD' => $d->get_combo_option_date(date("d")),
      'VMM' => $d->get_combo_option_month(date("m")),
      'VYY' => $d->get_combo_option_year(date("y"),date('Y'),date('Y')+1),
	  'JM'	=> date("H"),
	  'PTGS' =>$rf->fields['name_real'],
	  'MI'	=>date("i"),
      'VBBOID'=> $bboid,
      'VREGPID'=> $regpid,
			));
      $a=unserialize($rs->fields['order_diag']);
      
      foreach($a as $k=>$v)$tpl->assign('VDIAG'.$k,$v);
      $tpl->assign(array(
            'VDIAG2'=>($a[2]=='y')?'Ya':'Tidak',
            'VDIAG7'=>($a[7]=='y')?'Ya':'Tidak',
            'VDIAG10'=>($a[10]=='y')?'Ya':'Tidak',
            ));

      
      $sql="SELECT * FROM bb_paramgroup 
        WHERE bbpgid IN (SELECT bbpgid FROM bb_param a,bb_order_detail b WHERE a.bbpid=b.bbpid AND b.bboid='{$bboid}') 
        ORDER BY bbpgid";
      $rs=$base->dbquery($sql); 
      while(!$rs->EOF)
      {
        $sql2="select COUNT(b.bbodid) AS jml,a.bb_name,a.short_name,b.vol_tot from bb_param a,bb_order_detail b 
          WHERE a.bbpid=b.bbpid AND a.bbpgid={$rs->fields['bbpgid']} AND b.bboid='{$bboid}' 
          GROUP BY a.bbpid,a.bb_name,a.short_name,b.vol_tot
          ORDER BY a.bbpid";
        $rs2=$base->dbquery($sql2);
        while(!$rs2->EOF)
        {
          $tpl1->assignDynamic('row1',array(
                'VPARAM'	=>$rs2->fields['bb_name'].' ('.$rs2->fields['short_name'].')',
                'VCC'=>$rs2->fields['vol_tot'],
                'VKTG'=>$rs2->fields['jml'],
                ));			  
          $tpl1->parseConcatDynamic('row1');
        
          $rs2->MoveNext();
		    }
        $tpl->assignDynamic('row',array(
              'VGROUP'	=>$rs->fields['bbpg_name'],
              ));
			  $tpl->parseConcatDynamic('row');
			  $rs->MoveNext();
        $tpl2->emptyParsedPage();
      }
   
		$this->tpl = $tpl;
    }/*}}}*/
  
    function sub_act_bloodbank_hasil($base)/*{{{*/
    {
    $bboid=$this->get_var('bboid');
    $regpid=$this->get_var('regpid');
    $co=$this->get_var('co');
    $data_cross=serialize($co);
    
    $base->kcfg['soft_error'] = true;
    $ok = true;

    $sql="UPDATE bb_order_detail 
      SET gol='{$co[8]}',resus='{$co[9]}',modify_id='{$_SESSION['userdata']->pid}',modify_time='now();' 
      WHERE bboid='{$bboid}' ; ";
    $sql.="UPDATE bb_order SET data_cross='{$data_cross}',modify_id='{$_SESSION['userdata']->pid}',modify_time='now();' 
      WHERE bboid='{$bboid}';";
    $ok=$base->dbquery($sql);
        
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
    return $this->sub_bb_hasil_kantong($base);
    }/*}}}*/
  
    function sub_bb_hasil_kantong($base)/*{{{*/
    {
    $d = new dateparse();
		$tpl = $base->_get_tpl('bb_hasil_kantong.html');
		$this->info_rs($base, $tpl);
		$tpl->defineDynamicBlock('rowjs');
		$tpl->defineDynamicBlock('rowjs1');
    $tpl1 =& $tpl->defineDynamicBlock('row');
    $tpl2 =& $tpl1->defineDynamicBlock('row1');

    $tpla1 =& $tpl->defineDynamicBlock('rowa');
    $tpla2 =& $tpla1->defineDynamicBlock('rowa1');

    $regpid=$this->get_var('regpid');
    $bboid=$this->get_var('bboid');
    
    $sql="SELECT *,c.doctor_id FROM person a ,regpatient b,bb_order c
			  WHERE a.pid=b.pid AND b.regpid=c.regpid AND c.bboid='$bboid'";
		
		$rs=$base->dbquery($sql);
    $today = date("H"); 
    $tpl->assign(array(
			'V_REG'			=>$this->get_admit_id($rs->fields['regpid']),
			'V_REK'			=>$this->get_medical_record_id($rs->fields['pid']),
			'V_BG'			=>($rs->fields['is_inpatient']=='f')?'Rawat Jalan':'Rawat Inap',
			'V_RM'			=>$base->getLang('RSHJ'),
			'V_DOC'			=>$this->_get_doctor_name($base,$rs->fields['doctor_id']),
			'V_OS'			=>$rs->fields['name_real'],
			'V_NAMA_SUAMI'	=>$rs->fields['sutri'],
			'V_TGL_LAHIR'	=> $d->dbtstamp2string($rs->fields['date_birth']),
			'V_ALAMAT'		=>$rs->fields['addr_str'],
      'V_TGLP'  => $d->dbtstamp2string($rs->fields['order_date']),
      'V_TGLD'  => $d->dbtstamp2string($rs->fields['use_date']),
      'VDD' => $d->get_combo_option_date(date("d")),
      'VMM' => $d->get_combo_option_month(date("m")),
      'VYY' => $d->get_combo_option_year(date("y"),date('Y'),date('Y')+1),
	  'VBBOID'=> $bboid,
      'VREGPID'=> $regpid,
			));
      $a=unserialize($rs->fields['order_diag']);
      
      foreach($a as $k=>$v)$tpl->assign('VDIAG'.$k,$v);
      $tpl->assign(array(
            'VDIAG2'=>($a[2]=='y')?'Ya':'Tidak',
            'VDIAG7'=>($a[7]=='y')?'Ya':'Tidak',
            'VDIAG10'=>($a[10]=='y')?'Ya':'Tidak',
            ));
      
      $b=unserialize($rs->fields['data_cross']);	  
      foreach($b as $k=>$v)
      {
	  	//echo $k .' => '.$v.'<br>';
        $tpl->assign('VCO'.$k,$v);		
      }
	  
	  if($b[1]=='') $tpl->assign('VCO1','');
	  else $tpl->assign('VCO1',$b[1]);
      
      $sql="SELECT * FROM bb_paramgroup 
        WHERE bbpgid IN (SELECT bbpgid FROM bb_param a,bb_order_detail b WHERE a.bbpid=b.bbpid AND b.bboid='{$bboid}') 
        ORDER BY bbpgid";
      $rs=$base->dbquery($sql); 
      while(!$rs->EOF)
      {
        $sql2="select COUNT(b.bbodid) AS jml,a.bb_name,a.short_name,b.vol_tot from bb_param a,bb_order_detail b 
          WHERE a.bbpid=b.bbpid AND a.bbpgid={$rs->fields['bbpgid']} AND b.bboid='{$bboid}' 
          GROUP BY a.bbpid,a.bb_name,a.short_name,b.vol_tot
          ORDER BY a.bbpid";
        $rs2=$base->dbquery($sql2);
        while(!$rs2->EOF)
        {
          $tpl1->assignDynamic('row1',array(
                'VPARAM'	=>$rs2->fields['bb_name'].' ('.$rs2->fields['short_name'].')',
                'VCC'=>$rs2->fields['vol_tot'],
                'VKTG'=>$rs2->fields['jml'],
                ));			  
              $tpl1->parseConcatDynamic('row1');
        
          $rs2->MoveNext();
		    }
        $tpl->assignDynamic('row',array(
              'VGROUP'	=>$rs->fields['bbpg_name'],
              ));
			  $tpl->parseConcatDynamic('row');
			  $rs->MoveNext();
        $tpl2->emptyParsedPage();
      }
    
      //input kantong 
      $sql="SELECT * FROM bb_paramgroup 
        WHERE bbpgid IN (SELECT bbpgid FROM bb_param a,bb_order_detail b WHERE a.bbpid=b.bbpid AND b.bboid='{$bboid}') 
        ORDER BY bbpgid";
      $rs=$base->dbquery($sql); 
      $tmp=array();
      while(!$rs->EOF)
      {
        $sql2="SELECT * FROM bb_param a,bb_order_detail b 
          WHERE a.bbpid=b.bbpid AND a.bbpgid={$rs->fields['bbpgid']} AND b.bboid='{$bboid}' 
          ORDER BY a.bbpid";
        $rs2=$base->dbquery($sql2);
        $i=0;
        while(!$rs2->EOF)
        {
          $sqli="SELECT b.short_name||' | '||a.gol||' | '||a.resus||' | '||a.no_kantong,a.bbodid  
            FROM bb_order_detail a, bb_param b,bb_order c
            WHERE a.bbpid=b.bbpid AND a.bboid=c.bboid AND a.status='1' AND c.bb_type=2 AND c.is_finish='t'
            AND a.bbpid='{$rs2->fields['bbpid']}' AND a.gol='{$rs2->fields['gol']}' AND a.resus='{$rs2->fields['resus']}'";
          $rs4=$base->dbquery($sqli);
          
          $tpla1->assignDynamic('rowa1',array(
                'VPARAM'	=>$rs2->fields['bb_name'].' ('.$rs2->fields['short_name'].')',
                'VCC'=>$rs2->fields['vol_tot'],
                'VKTG'=>$rs4->getMenu2('pbbodid['.$rs2->fields['bbodid'].']',$bbodid,true,false,0, 'class="textbox"'),
                'VBBODID'=>$rs2->fields['bbodid'],
                ));			  
           $tpla1->parseConcatDynamic('rowa1');
           
           $tpl->assignDynamic('rowjs',array(
               'VBBODID'=>$rs2->fields['bbodid']
               ));
           $tpl->parseConcatDynamic('rowjs');
           $tmp[$rs2->fields['bbpid']][$i]=$rs2->fields['bbodid'];
           $rs2->MoveNext();
           $i++;
		    }
        $tpl->assignDynamic('rowa',array(
              'VGROUP'	=>$rs->fields['bbpg_name'],
              ));
			  $tpl->parseConcatDynamic('rowa');
			  $rs->MoveNext();
        $tpla2->emptyParsedPage();
      }
      foreach($tmp as $k=>$v)
      {
        foreach($v as $kk=>$vv)
        {
          foreach($v as $kk1=>$vv1)
          {
            if($vv1!=$vv)
            {
              $tpl->assignDynamic('rowjs1',array(
               'V1'=>$vv,
               'V2'=>$vv1
               ));
              $tpl->parseConcatDynamic('rowjs1');
            }
          }
        }
      }
		$this->tpl = $tpl;

  }/*}}}*/
 
  function sub_bb_hasil_kantong_act($base)/*{{{*/
  {
    //$base->db->debug=true;
    $base->kcfg['soft_error'] = true;
    $ok = true;

    $bboid=$this->get_var('bboid');
    $bbodid=$this->get_var('bbodid');
    $pbbodid=$this->get_var('pbbodid');
    $dd=$this->get_var('dd');
    $mm=$this->get_var('mm');
    $yy=$this->get_var('yy');
    //print_r($this->P);die(); 
    $sqla=array();
    $rec=array();
    $sql = "UPDATE bb_order SET bb_type=3,modify_id='{$_SESSION['userdata']->pid}',modify_time='now();' WHERE bboid='{$bboid}'";
    $base->dbquery($sql);
    
    foreach ($bbodid as $k => $v)
    {
      $rec['parent_bbodid']=$pbbodid[$k];
      $rec['tgl_ambil']=$yy[$k].'-'.$mm[$k].'-'.$dd[$k];
      $rec['no_kantong']=$base->dbGetOne("SELECT no_kantong FROM bb_order_detail WHERE bbodid='{$pbbodid[$k]}'");
      //echo "SELECT no_kantong FROM bb_order_detail WHERE bbodid='{$pbbodid[$k]}'".'<br>';
      $rec['modify_id']=$_SESSION['userdata']->pid;
      $rec['status']=2;
      $rec['modify_time']='now();';
      
      $sql="SELECT * FROM bb_order_detail WHERE bbodid={$v}";
      $rs  = $base->dbquery($sql);
      $sqla[] = $base->db->getUpdateSQL($rs,$rec);
      //if(!empty($sql))$sqla[] = $base->dbquery($sql);
      $sqla[] = "UPDATE bb_order_detail SET status='4',modify_id='{$_SESSION['userdata']->pid}',modify_time='now();' 
        WHERE bbodid='{$pbbodid[$k]}'";
    }
       
    foreach ($sqla as $k=>$v) 
    {
      if(!$ok)break;
      $ok=$base->dbquery($v);
    }
    
    if (!$ok)
    {
      $errmsg = $base->db->errorMsg();
      $tpl = $base->getMessagePage($base->getLang('Error: ').$errmsg);
      $base->db->rollbackTrans();
      die('error');
    }
    else
    {
      $base->db->commitTrans();
    }
    $base->kcfg['soft_error'] = false;
    die("<script language=\"javascript\"> 
        window.opener.location.reload();alert('Proses Pemesanan Selesai.');window.close();
        </script>");

    }/*}}}*/
  
    /** ----------- Tarif Harga Khusus ------------ **/
    function sub_tarif_khusus_bloodbank($base)//*{{{*/
    {
  	
		$tpl = $base->_get_tpl('bloodbank_harga_khusus.html');
		$bbpid = $this->get_var('bbpid');
		$tpl->defineDynamicBlock('row');

		$sql= "SELECT bbpid from bb_tarif WHERE bbpid='$bbpid' ";
		$rs = $base->dbquery($sql);
			
		if(!$rs->EOF){
			$action = 'edit' ;
		}else{
			$action = 'add'  ;
		}

		
		$tpl->assign(array(								
            'TITLE'		  =>$base->getLang('List Harga Khusus Rawat Inap'),
            'NAMA_CLASS'  =>$base->getLang('Nama Class'),
            'HARGA'       =>$base->getLang('Harga Umum  (Rp)'),
            'HARGA_P'     =>$base->getLang('Harga Perusahaan (Rp)'),
            'BBPID'	      =>$bbpid,
            'VACTION'     =>$action,
            'SID'         =>MYSID,
            'ADD_BUTTON'  =>(!$this->get_var('set'))?'<input type="submit" class="buttons" name="add" value="Add / Edit Data" >':''
							));
		
		
		$rs = $base->dbquery("SELECT a.hcid,a.class_name,b.tarif,b.tarif_p,b.bbtid 
        				      FROM hotel_class a LEFT JOIN bb_tarif b ON (b.hcid=a.hcid AND b.bbpid='$bbpid') ORDER BY A.hcid");
		
		While(!$rs->EOF)
		{
			if($rs->fields['tarif'] == '' ||  $rs->fields['tarif'] == '0.00')
      		{
        		$tarif = "";
        		$tarif_p= '';
        		$delete = '';
			}
      		else
      		{
        		$delete = "[<a href=\"?mod=bloodbank_harga_khusus_act&bbtid=".$rs->fields['bbtid']."&bbpid=$bbpid&action=delete\">delete</a>]";
        		$tarif =$rs->fields['tarif'];
        		$tarif_p=(($rs->fields['tarif_p']=='')||($rs->fields['tarif_p']=='0.00'))?" ":$rs->fields['tarif_p']; 
			}
      
			$tpl->assignDynamic('row',array(
				'VNAMA_CLASS'   =>$rs->fields['class_name'],
				'VHARGA'        =>$this->format_money($base,$tarif),
				'VHARGA_P'      =>$this->format_money($base,$tarif_p),
				'VDELETE'	    =>(!$this->get_var('set'))?$delete:''
						   ));
							
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();

		}
			$this->tpl = $tpl;
	
     }//*}}}*/
  
	/** ------------- ADD HARGA KHUSUS --------------- **/
	function sub_bloodbank_harga_khusus_add($base)//*{{{
	{
			
		$tpl= $base->_get_tpl('bloodbank_harga_khusus_add.html');

		$bbtid =@intval($this->get_var('bbtid'));
		$bbpid =@intval($this->get_var('bbpid'));
		$action = $this->get_var('action');

		$tpl->defineDynamicBlock('class');
		$tpl->assign(array(
						'TITLE_ADD'	  =>$base->getLang('Edit Harga Khusus Poliklinik'),
						'NAMA_CLASS'  =>$base->getLang('Nama Class'),
						'HARGA'       =>$base->getLang('Harga Umum'),
						'HARGA_P'     =>$base->getLang('Harga Perusahaan'),
						'BBPID'		  =>$bbpid,
						'VPTTID'	  =>$bbtid,
						'VACTION'	  =>$action
					));

		$sql_hcid="SELECT hcid,class_name FROM hotel_class order by hcid";
		$rs = $base->dbQuery($sql_hcid);
		
		$sql_tarif="SELECT * FROM bb_tarif WHERE bbpid='$bbpid' AND hcid='%d' ";

		if($rs->EOF)
		{
			$tpl->assign('class','');
		}
		while(!$rs->EOF)
		{
			
			$i = $rs->fields['hcid'];
			$sqly = sprintf($sql_tarif,$i);
			$rs2 = $base->dbquery($sqly);
			($rs2->fields['tarif'] == '0.00' || $rs2->EOF )? $harga = '' : $harga = $rs2->fields['tarif'];
			($rs2->fields['tarif_p'] == '0.00' || $rs2->EOF )? $harga_p = '' : $harga_p = $rs2->fields['tarif_p'];

			$tpl->assignDynamic('class',array(
							'VNAMA_CLASS'  => $rs->fields['class_name'],
							'BBPID'        =>$rs2->fields['bbpid'],
							'VHCID'        => $rs->fields['hcid'],
							'VHARGA'       => number_format($harga,0,',',''), 
							'VHARGA_P'     => number_format($harga_p,0,',','') 
							));
							
			$tpl->parseConcatDynamic('class');
			$rs->moveNext();
		}
		
		if ($this->page_msg != "")
			{
				$tpl->assign('ERRORMSG', $this->page_msg);
			}	
			else	
			{
				$tpl->assign('ERRORMSG', '');
			}

		$this->tpl = $tpl;
		
	}//*}}}*/
  
  	/** ------------- ACT HARGA KHUSUS --------------- **/
  	function sub_bloodbank_harga_khusus_act($base)//*{{{*/
	{
	
	
		$bbtid =@intval($this->get_var('bbtid'));
		$bbpid =@intval($this->get_var('bbpid'));
		$action = $this->get_var('action');
			
		$record['bbpid']= $bbpid ;
			
		if($action == 'add') 
		{			
			$record['create_id']= $_SESSION['userdata']->pid ;
			$record['modify_id']= $_SESSION['userdata']->pid ;
			$record['modify_time']= 'now()';
				
			for($d=0;$d<count($this->P['hcid']);$d++)
			{
				$record['hcid']= $this->P['hcid'][$d];
				$record['tarif']= $this->P['tarif_tdk'][$d];
				$record['tarif_p']= $this->P['tarif_tdk_p'][$d];
						
            	if($this->P['tarif_tdk'][$d] != '')
				{
					$sql_tarif="SELECT * FROM bb_tarif";
					$rs = $base->dbquery($sql_tarif);
					$sql_add = $base->db->getInsertSQL($rs,$record);
					$base ->dbQuery($sql_add);
				}
			}
		}
		
		if($action == 'edit')   
		{
			for($d=0;$d<count($this->P['hcid']);$d++)
			{	
				$sql_check = "select bbtid,hcid from bb_tarif WHERE bbpid='$bbpid' and hcid ='".$this->P['hcid'][$d]."'";
				$check = $base->dbquery($sql_check);

				$record['hcid']= $this->P['hcid'][$d];
				$record['modify_id']= $_SESSION['userdata']->pid ;
				$record['modify_time']= 'now()';

				if(!$check->EOF)
        		{
          			$record['tarif']= $this->P['tarif_tdk'][$d] ;
					$record['tarif_p']= $this->P['tarif_tdk_p'][$d] ;
					$sql ="SELECT * FROM bb_tarif WHERE bbtid='".$check->fields['bbtid']."'";
					$rs = $base->dbquery($sql);
					$sql_edit = $base->db->GetUpdateSQL($rs,$record);
				}
        		else
        		{
					$record['create_id']= $_SESSION['userdata']->pid ;
					$record['tarif']= $this->P['tarif_tdk'][$d];
					$record['tarif_p']= $this->P['tarif_tdk_p'][$d];
					$sql ="SELECT * FROM bb_tarif";
					$rs = $base->dbquery($sql);
					$sql_edit = $base->db->getInsertSQL($rs,$record);
				}
					$base ->dbQuery($sql_edit);
			}
		}


		if($action == 'delete')  
		{
			$sql = "DELETE FROM bb_tarif where bbtid='$bbtid'";
			$base->dbquery($sql);
		}
		 
		 die("<script language=\"javascript\">window.location.replace('?mod=tarif_khusus_bloodbank&bbpid=".$bbpid."&".MYSID."');</script>");
	
	}//*}}}*/
    
    //======================================================== NEW BLANK DARAH CONCEPT ===================================================//
    
    /*
    * fungsi sub_bloodbank_order_patient
    * digunakan untuk menampilkan form permintaan darah pasien
    * author @icep 280912
    */
    function sub_bloodbank_order_patient($base)//*{{{*/
    {
        //die('test');
        $dp = new dateparse();
        $tpl = $base->_get_tpl('bloodbank_order_patient.html');
        $tpl->defineDynamicBlock('row');
        
        $regpid   =$this->get_var('regpid');
		$pid      =$this->get_var('pid');
		$is_inp   =$this->get_var('is_inp');
		$is_igd   =$this->get_var('is_igd');
        $tgl1     = $this->get_var('tgl1',date('d-m-Y'));
        $tgl2     = $this->get_var('tgl2',date('d-m-Y'));
        $tgl3     = $this->get_var('tgl3',date('d-m-Y'));
        
        //DATA RUMAH SAKIT
        $company =  $base->dbGetOne("select data from configs where confname='company_name'");
		$address =  $base->dbGetOne("select data from configs where confname='company_address'");
        
        //DOKTER PEMINTA
        $sql_dok = "select A.nama,A.pid from list_dokter A where A.is_dead='f' AND A.is_discharged='f'"; 
        $rs_d    = $base->dbquery($sql_dok);
		$cmb_dok = $rs_d->getmenu2('docid','',true,false,0,'class="textbox" id="docid"');
        
        //DATA PASIEN
        $sql_p  = "SELECT a.pid, b.regpid, a.date_birth,a.sutri,
                    	CASE WHEN a.pid='0' THEN b.sex_bebas ELSE a.sex END as sex,
                    	CASE WHEN a.pid='0' THEN b.nama_bebas ELSE a.name_real ||' ,'|| a.title END as nama,
                        CASE WHEN a.pid='0' THEN b.alamat_bebas ELSE a.addr_str1 END as alamat
                    FROM person a, regpatient b
			        WHERE a.pid=b.pid and b.regpid='$regpid'";
        $sql_p .= ($is_inp!='') ? " And b.is_inpatient='$is_inp'" : "";
        $rs_p   = $base->dbquery($sql_p);
        //echo "<pre>".$sql_p."</pre>";
        //PETUGAS
        $petugas =  $base->dbGetOne("SELECT name_real FROM person WHERE pid=".$_SESSION['userdata']->pid);
        
        //DEPARTEMEN
        $sql="SELECT a.name_short,a.did FROM department a 
                where a.dept_type = '0'
                and a.is_del = FALSE
                and a.is_sub_dept = true
                ORDER BY name_short";
		$rs=$base->dbquery($sql);
		$dept=$rs->getMenu2('did',$dept,true,0,true,'class="textbox" id="combobox"');
        
        $tpl->assign(array(
			'VNAMA_RS'           => $base->getLang($company),
			'VALMT_RS'           => $base->getLang($address),
            'VDOKTER_MINTA'      => $cmb_dok,
            'VNAMA_PASIEN'       => $rs_p->fields['nama'],
            'VNO_RM'             => $this->get_medical_record_id($rs_p->fields['pid']),
            'VSEX'               => ($rs_p->fields['sex']=='f') ? $base->getLang('Perempuan') : $base->getLang('Laki-laki'),
            'VALMT_PASIEN'       => $rs_p->fields['alamat'],
            'VTGL_LAHIR'         => $rs_p->fields['date_birth'],
            'VPETUGAS'           => $petugas,
            'VDEPT'              => $dept,
		));
        
        $tpl->assign(array(
            'TITLE'                 => $base->getLang('FORM PERMINTAAN DARAH PASIEN'),
            'FORM_PERMINTAAN_DARAH' => $base->getLang('FORM PERMINTAAN DARAH'),
            'Rumah_sakit'           => $base->getLang('Rumah Sakit'),
            'Alamat'                => $base->getLang('Alamat'),
            'Dokter_peminta'        => $base->getLang('Dokter Peminta'),
            'Bagian'                => $base->getLang('Bagian'),
            'Nama_pasien'           => $base->getLang('Nama Pasien'),
            'Tgl_lahir'             => $base->getLang('Tanggal Lahir'),
            'No_rm'                 => $base->getLang('No. RM'),
            'Berat_bdn'             => $base->getLang('Berat Badan'),
            'Sex'                   => $base->getLang('Jenis Kelamin'),
            'Tgl_permintaan'        => $base->getLang('Tanggal Permintaan'),
            'Tgl_diperlukan'        => $base->getLang('Tanggal Diperlukan'),
            'Diagnosa'              => $base->getLang('Diagnosa Klinis'),
            'Rencana_operasi'       => $base->getLang('Rencana Operasi / Tindakan Invasif'),
            'Ya'                    => $base->getLang('Ya'),
            'Tidak'                 => $base->getLang('Tidak'),
            'Persetujuan_tdk_medis' => $base->getLang('Persetujuan Tindakan Medis'),
            'Ada'                   => $base->getLang('Ada'),
            'karena'                => $base->getLang('karena'),
            'J_permintaan'          => $base->getLang('Jenis Permintaan'),
            'Emergency_cross'       => $base->getLang('Emergency Cross'),
            '3jam'                  => $base->getLang('>= 3 Jam'),
            'Elektif'               => $base->getLang('Elektif'),
            'Permintaan_khusus'     => $base->getLang('Permintaan Khusus'),
            'Tidak_perlu'           => $base->getLang('Tidak perlu'),
            'Leukodepleted'         => $base->getLang('Leukodepleted'),
            'NAT'                   => $base->getLang('NAT'),
            'Aferis'                => $base->getLang('Aferis'),
            'Autologus'             => $base->getLang('Autologus'),
            'Transfusi_sebelumnya'  => $base->getLang('Transfusi Sebelumnya'),
            'Tanpa_reaksi'          => $base->getLang('Tanpa Reaksi'),
            'Dengan_reaksi'         => $base->getLang('Dengan Reaksi'),
            'Belum_pernah'          => $base->getLang('Belum Pernah'),
            'Tidak_tahu'            => $base->getLang('Tidak Tahu'),
            'Hamil'                 => $base->getLang('Hamil'),
            'Pernah'                => $base->getLang('Pernah'),
            'Tidak_pernah'          => $base->getLang('Tidak Pernah'),
            'Sedang_hamil'          => $base->getLang('Sedang Hamil'),
            'Minggu'                => $base->getLang('Minggu'),
            'R_keguguran_hdn'       => $base->getLang('Riwayat Keguguran dan HDN'),
            'R_transplantasi_st'    => $base->getLang('Riwayat Transplantasi Sumsum Tulang'),
            'R_pemeriksaan_rc'      => $base->getLang('Riwayat Pemeriksaan Rujukan Coombs'),
            'Dengan_hasil'          => $base->getLang('Dengan Hasil'),
            'Jenis_darah'           => $base->getLang('Jenis Darah'),
            'Jumlah'                => $base->getLang('Jumlah'),
            'Satuan'                => $base->getLang('Satuan'),
            'Alasan'                => $base->getLang('Dengan Alasan'),
            'Alasan'                => $base->getLang('Dengan Alasan'),
            'Departemen'            => $base->getLang('Departemen'),
            'Ruangan'               => $base->getLang('Ruangan'),
            'Petugas'               => $base->getLang('Petugas'),
            'Tgl_jam_pengambilan_sampel'=> $base->getLang('Tanggal dan Jam Pengambilan Sampel'),
            'tgl1'                  => $tgl1,
            'tgl2'                  => $tgl2,
            'tgl3'                  => $tgl3,
        ));
        
        $this->tpl = $tpl;
    }
    /*}}}*/
    
    /*
    * fungsi sub_bloodbank_op_isi_hasil
    * digunakan untuk menampilkan form isi hasil permintaan darah pasien
    * author @icep 280912
    */
    function sub_bloodbank_op_isi_hasil($base)//*{{{*/
    {
        //die('test');
        $dp = new dateparse();
        $tpl = $base->_get_tpl('bloodbank_order_patient_isi_hasil.html');
        //$tpl->defineDynamicBlock('row');
        
        $tgl1     = $this->get_var('tgl1',date('d-m-Y'));
        $tgl2     = $this->get_var('tgl2',date('d-m-Y'));
        
        //PETUGAS
        $petugas =  $base->dbGetOne("SELECT name_real FROM person WHERE pid=".$_SESSION['userdata']->pid);
        
        $tpl->assign(array(
            'TITLE'                 => $base->getLang('FORM ISI HASIL'),
            'FORM_ISI_HASIL'        => $base->getLang('FORM ISI HASIL'),
            'Petugas_penerima'      => $base->getLang('Petugas Penerima'),
            'Tgl_jam_terima'        => $base->getLang('Tanggal dan Jam Penerimaan Sampel'),
            'Golongan_darah'        => $base->getLang('Golongan Darah'),
            'Tidak_diperiksa'       => $base->getLang('Tidak Diperiksa'),
            'Diperiksa'             => $base->getLang('Diperiksa'),
            'Hasil'                 => $base->getLang('Hasil'),
            'Rhesus'                => $base->getLang('Rhesus'),
            'Pemeriksa'             => $base->getLang('Pemeriksa'),
            'Pemeriksaan_uji_pt'    => $base->getLang('Pemeriksaan Uji Pra Transfusi'),
            'Petugas_pemeriksa'     => $base->getLang('Petugas Pemeriksa'),
            'Tgl_pemeriksa'         => $base->getLang('Tanggal Pemeriksaan'),
            'Jam'                   => $base->getLang('Jam'),
            'tgl1'                  => $tgl1,
            'tgl2'                  => $tgl2,
            'VPETUGAS'              => $petugas,
        ));
        $this->tpl = $tpl;
    }
    /*}}}*/
    
    /*
    * fungsi sub_bloodbank_op_isi_hasil_data
    * digunakan untuk menampilkan form isi hasil permintaan darah pasien
    * author @icep 280912
    */
    function sub_bloodbank_op_isi_hasil_data($base)//*{{{*/
    {
        //die('test');
        $dp = new dateparse();
        $tpl = $base->_get_tpl('bloodbank_order_patient_isi_hasil_xml.html');
        $tpl->defineDynamicBlock(array('row','head'));
        //$tpl1 =& $tpl->defineDynamicBlock('row');
        //$tpl2 =& $tpl1->defineDynamicBlock('row1');
        
        $tpl->assign(array(
            'COL_HIDE'  => ($ifirm_id == 0) ? 'hidden="true"' : '', 
            'head'  => '',
        ));
        
        $tpl->assignDynamic('row', array(
                    'NO'        => ++$max_no,
                    'ID'        => 0,
                    'TGL'       => date('d M Y H:i:s'),
                    'KET'       => "Biaya Administrasi Rawat Inap",
                    'UNIT'      => 1,
                    'THARGA'       => $value,
                    'DISCOUNT_TYPE' => 'n',
                    'DISCOUNT_P'    => '', 
                    'DISCOUNT_RP'   => 0,
                    'DISCOUNT_RP_ORIG'   => 0,
                    'DIJAMIN_P' => '',
                    'DIJAMIN'   => $value_dijamin,
                    'DIJAMIN_ORIG'   => $value_dijamin,
                    'WAJIB'     => $value - $value_dijamin,
                    'WAJIB_ORIG'     => $value - $value_dijamin,
                    'BPHEADER' => $base->dbGetOne("SELECT hdrname FROM bill_patient_header WHERE bphid=24"),
                    'COST_DR'   => 0,
                    'SALES_RS'   => $value,
                    'COST_DR_ORIG'   => 0,
                    'SALES_RS_ORIG'   => $value,
                    'IS_PAKET'  => 'f',
                ));
                $tpl->parseConcatDynamic('row');
        
        $this->tpl = $tpl;
    }
    /*}}}*/
  	
}	
