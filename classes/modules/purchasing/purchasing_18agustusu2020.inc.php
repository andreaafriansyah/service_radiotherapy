<?php
/**
 * @author sarkem (yayasunarya@gmail.com)
 * approval proses
 * 
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class purchasing extends Modules
{
	var $tpl = "";
	var $modname = "Purchasing";
	var $page_msg = "";
    var $sql_lock ="SELECT * FROM global_setup a WHERE a.setup_group='lock' AND a.setup_name='Approval' FOR UPDATE";

	//parameter 'base' is a caller class that extends base class
	function purchasing(&$base,$submenu="")/*{{{*/
	{
    	if (!defined("BASE_LOADED")) die("purchasing: base class not loaded");
		    //run parent's constructor
	    	$this->Modules();
	    if (method_exists($this,"sub_$submenu"))
    		{   $func = "sub_$submenu";
			    $this->$func($base);
			}
    	else htmldie("purchasing: no submenu '$submenu' function");
    	return $this;
	}/*}}}*/

	function sub_view_flow($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('module_flow.html');
		$tpl->assign('IMG', 'purchasing');
        $this->info_rs($base,$tpl);
		$this->tpl =& $tpl;
	}/*}}}*/

	/** Top menu purchasing_menu module **/
  function sub_purchasing_menu($base)/*{{{*/
  {
		$tpl = $base->_get_tpl("top_menu.html");
		$tpl->defineDynamicBlock('lst');
		$menus = array(
        $base->getLang('Order') => array('pesanan.png', array(
          $base->getLang('Permintaan Pembelian Obat/Alkes') => '?mod=farmasi_purchasing&cmd=list_pr&is_log=f',
          $base->getLang('Permintaan Pembelian Logistik') => '?mod=farmasi_purchasing&cmd=list_pr&is_log=t',
          $base->getLang('Surat Pesanan Obat/Alkes') => '?mod=farmasi_purchasing&cmd=list_po&is_log=f&is_lab=f',
          $base->getLang('Surat Pesanan Logistik') => '?mod=farmasi_purchasing&cmd=list_po&is_log=t&is_lab=f',
          // $base->getLang('Surat Pesanan Laboratorium') => '?mod=farmasi_purchasing&cmd=list_po&is_log=f&is_lab=t',
          $base->getLang('Surat Pesanan Jasa/Perintah kerja') => '?mod=farmasi_purchasing&cmd=po_jasa_spk&'.MYSID,
          )),
        $base->getLang('Approval') => array('approval.png', array(
          //$base->getLang('Approval Pharmacy')     => '?mod=approval_purchasing&cmd=list_approval_request&aptype=1&' . MYSID,  
          //$base->getLang('Purchasing Manager')     => '?mod=approval_purchasing&cmd=list_outstandingpr&ordertype=approval&aptype=1&' . MYSID,
          //$base->getLang('Approval Non-Pharmacy') => '?mod=approval_purchasing&cmd=approve_non',
		  //$base->getLang('Approval Non-Pharmacy') => array('asas',array('sdfds'=>'dfsdsf')),
          //$base->getLang('Technical Expert') 	  => '?mod=approval_purchasing&cmd=list_outstandingpr&ordertype=approval&aptype=2&' . MYSID,
          //$base->getLang('Finance Manager') 	  => '?mod=approval_purchasing&cmd=list_outstandingpr&ordertype=approval&aptype=3&' . MYSID,
		  //$base->getLang('C E O') 			      => '?mod=approval_purchasing&cmd=list_outstandingpr&ordertype=approval&aptype=4&' . MYSID,

          #$base->getLang('Kepala Gudang / Kepala Logistik') => '?mod=approval_purchasing&cmd=list_outstandingpr&ordertype=approval&aptype=1&' . MYSID,// rename icep 240414
          #$base->getLang('Kepala Instalasi') => '?mod=approval_purchasing&cmd=list_outstandingpr&ordertype=approval&aptype=4&' . MYSID,// rename icep 240414
          $base->getLang('Pengadaan') => '?mod=approval_purchasing&cmd=list_outstandingpr&ordertype=approval&aptype=1&' . MYSID,
   	      $base->getLang('Pelayanan') => '?mod=approval_purchasing&cmd=list_outstandingpr&ordertype=approval&aptype=4&' . MYSID,
          $base->getLang('Keuangan') => '?mod=approval_purchasing&cmd=list_outstandingpr&ordertype=approval&aptype=5&' . MYSID,
          $base->getLang('Operasional') => '?mod=approval_purchasing&cmd=list_outstandingpr&ordertype=approval&aptype=6&' . MYSID,
 				 )),
        $base->getLang('Laporan') => array('laporan.png', array(
          //$base->getLang('Faktur Farmasi Jauh Tempo') => '?mod=farmasi_report_stat&cmd=jatuh_tempo&'.MYSID,
          //$base->getLang('Daftar Persetujuan Mutasi Barang') => '?mod=approval_report&'.MYSID,
	  $base->getLang('Daftar Persetujuan PP') => '?mod=approval_report&'.MYSID, 
          $base->getLang('Daftar Mutasi PP') => '?mod=movement_pr_report&'.MYSID,
          //$base->getLang('Laporan Surat Pesanan Yang Ditunda') => '?mod=report_cancel_po&'.MYSID,
	$base->getLang('Daftar SP Yang Dibatalkan') => '?mod=report_cancel_po&'.MYSID,  
	$base->getLang('Daftar Tanda Terima Barang') => '?mod=list_ttb&from=purchas&'.MYSID,
	  $base->getLang('Status Permintaan Pembelian') => '?mod=farmasi_purchasing&cmd=report_outstanding_pr&'.MYSID,
          $base->getLang('Laporan SP Turunan') => '?mod=farmasi_purchasing&cmd=report_sp_turunan&'.MYSID,  
          $base->getLang('Laporan Lead Time PR') => '?mod=farmasi_purchasing&cmd=report_lead_time_pr&'.MYSID,  
	)),
          );
	$mod = $this->get_var('mod');
    $this->set_topmenu($menus,$tpl);

    $this->tpl =& $tpl;
  }/*}}}*/

  /** controller, sub command dari module ini dari param 'cmd',
   *  dibuat spy file xml tdk trlalu banyak*/
  function sub_controller($base)/*{{{*/
  { $submenu = $this->get_var('cmd');
    if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
    	{ $func = "sub_$submenu";$this->$func($base);}
    else return $this->sub_view_flow($base);
  }/*}}}*/


function sub_purchasing_submenu($base) /*{{{*/
    {/*
        $tpl = &$base->_get_tpl("top_menu_sub2.html");
        $tpl->defineDynamicBlock('lst');
		$tpl->Assign('SUBMODULENAME',$base->getLang(' '));
			$menus = array(
            	$base->getLang('View Outstanding Approval PR')=> '?mod=purchasing&cmd=list_outstandingpr&ordertype=approval&aptype='.$this->get_var(aptype).'&' . MYSID,
            	$base->getLang('List Of PR')=> '?mod=purchasing&cmd=list_outstandingpr&ordertype=pr&aptype='.$this->get_var(aptype).'&' .MYSID,
	    		);
			foreach ($menus as $k=>$v) {
            	$tpl->assignDynamic('lst',array(
                    'AHREF' => $v,
                    'TITLE' => $k
                	));
            		$tpl->parseConcatDynamic('lst');
        		}
        $this->tpl = $tpl;*/
    }/*}}}*/
	
function sub_list_outstandingpr_OLD23112010($base) /*{{{*/
    {
        $tpl = &$base->_get_tpl("pharmacy_approval_main.html");
	    
        $tgl1 = $this->get_var('tgl1');
        $tgl2 = $this->get_var('tgl2');
        
		$ordertype = $this->get_var('ordertype');
		//echo('ordernya:'.$ordertype);
		if ($ordertype=='approval')
        {
            $vcapp='Checked="Checked"';
            $vcpr='';$is_app='t';$ordtype='';
            $none='none';
        }
		else
        {
            $vcapp='';
            $vcpr='Checked="Checked"';
            $is_app='f';$ordtype='pr';
            $none='';
        }	
        if ($this->get_var(aptype)==1){$judul='Purchasing Manager Approval Form';}
		if ($this->get_var(aptype)==2){$judul='Technical Expert Approval Form';}
		if ($this->get_var(aptype)==3){$judul='Finance Manager Approval Form';}
		if ($this->get_var(aptype)==4){$judul='C E O Approval Form';}
				
		$tpl->assign(array(
			'JUDUL_APPROVAL'=>$base->getlang($judul),
			'PERIODE'		=>$base->getlang('Periode'), 
			'CONFIRM'		=>$base->getlang('Confirmed'), 
			'LIST'			=>$base->getlang('List Detail'), 
			'CLOSED'		=>$base->getlang('Closed'), 
			'APPROVED'		=>$base->getlang('Approved'), 
			'PENDING'		=>$base->getlang('Pending'), 
			'REJECTED'		=>$base->getlang('Rejected'), 
            'tgl1'          =>$tgl1,
            'tgl2'          =>$tgl2,
			'SID'			=>MYSID,
			'VAPTYPE'		=>$this->get_var('aptype'),
			'VCAPP'			=>$vcapp,
			'VCPR'			=>$vcpr,	
			'NONE'			=>$none,
			'VORDERTYPE'	=>$ordtype,
			'VNAMA'			=>$this->get_var('keysearch'),
            'CEKLIST'       =>($this->get_var('viewAll')=='yes')?"checked='checked'":"",		
			));
			$viewAll = $this->get_var('viewAll');
            $btnview = trim($this->get_var('view'));
            $tpl->assign('VLISTDOWNLINER',$this->sub_approval_list_downliner($base,$tgl1,$tgl2,$this->get_var(aptype),$is_app,$viewAll,$btnview,
						 strtolower($this->get_var(keysearch))),'template');
			$apid=($this->get_var(apid)=='')?-1:$this->get_var(apid);
			$apid_parent=($this->get_var(apid_parent)=='')?-1:$this->get_var(apid_parent);

			if($this->get_var('detailItem')=='')
                $tpl->assign('VDETAILBARANG','');
			else 
                $tpl->assign('VDETAILBARANG',$this->sub_approval_detail_barang($base,$apid,$this->get_var('pr'),$this->get_var(aptype),$apid_parent,$is_app,$this->get_var('nomorpr')),'template');

			//$tpl->assign('DESC',$this->sub_approval_list_downliner_detail($base,$apid,$this->get_var(aptype)),'template');
        $this->tpl = $tpl;
    }/*}}}*/
	
	function sub_approval_list_downliner_OLD23112010($base,$tgl1,$tgl2,$aptype=0,$is_app,$viewAll,$btnview,$keysearch) /*{{{*/
    {
        #$base->db->debug = true;
        $tpl = &$base->_get_tpl("pharmacy_approval_downliner.html");
		$tpl->defineDynamicBlock(array('row'));
		$dp = new DateParse;

		if($tgl1!='')
            $tgl1 = date('Y-m-d',strtotime($tgl1));

        if($tgl2!='')
            $tgl2 = date('Y-m-d',strtotime($tgl2));
  
        //------------------------START---------------------------------->
        
        //jika PM
        $addsqlPM  ='';
        $sqlJoinPM ='';
        if ($btnview=='View' AND $aptype=='1')
        {
            if ($keysearch != '')
            {
                $addsqlPM .= " AND (LOWER(a.keterangan) LIKE lower('%".$keysearch."%') OR LOWER(a.kode_spbgk) LIKE LOWER('%".$keysearch."%'))";
            }
            if ($tgl1 != '' && $tgl2 != '')
            {
                $addsqlPM .= " AND DATE(a.tgl_spbgk) BETWEEN '$tgl1' AND '$tgl2'";
            }
            elseif ($tgl1 != '')
            {
                $addsqlPM .= " AND DATE(a.tgl_spbgk) = '$tgl1'";
            }
            if ($viewAll=='yes')//tampilkan semua data baik yg telah done, proses maupun not proses
            {
                $addsqlPM .= "";
                $sqlJoinPM = "AND d.approval_type ='1'";
            }
            else //tampilkan data PR yang belum dproses dan sedang diproses pada PM
            {
                $addsqlPM .= " AND a.status ='1'";
                $sqlJoinPM = "AND d.approval_type ='1' AND is_proccesed_all ='f'";
            }
        }
        else //jika tombol view tidak diklik, tampilkan data PR yang belum dproses dan sedang diproses pada PM 
        {
            $addsqlPM .= " AND a.status ='1'";
            $sqlJoinPM = "AND d.approval_type ='1' AND d.is_proccesed_all ='f'";
        }
        
        //jika FM
        $addsqlFM  ='';
        $sqlJoinFM =''; 
        if (($btnview=='View') AND ($aptype=='3'))
        {
            if ($keysearch != '')
            {
                $addsqlFM .= " AND (LOWER(c.keterangan) LIKE LOWER('%".$keysearch."%') OR LOWER(a.nomorpr) LIKE LOWER('%".$keysearch."%'))";
            }
            if ($tgl1 != '' && $tgl2 != '')
            {
                $addsqlFM .= " AND DATE(c.tgl_spbgk) BETWEEN '$tgl1' AND '$tgl2'";
            }
            elseif ($tgl1 != '')
            {
                $addsqlFM .= " AND DATE(c.tgl_spbgk) = '$tgl1'";
            }
            if ($viewAll=='yes') //tampilkan semua data baik yg telah done, proses maupun not proses
            {
                $sqlJoinFM .= "";
            }
            else //tampilkan data yg telah done pada PM dan belum dproses dan sedang diproses pada FM
            {       
                $sqlJoinFM = "AND nomorpr NOT IN
								(	
						         SELECT a.nomorpr 
                                 FROM approval_proses a,spb_gudang_kecil c 
								 WHERE c.kode_spbgk=a.nomorpr AND a.approval_type='3' AND a.is_proccesed_all='t'   
								 UNION ALL
								 SELECT a.nomorpr 
                                 FROM approval_proses a,spb_gudang_kecil c 
								 WHERE c.kode_spbgk=a.nomorpr AND a.approval_type='4'
								)";
            }
        }
        else //jika tombol view tidak diklik, tampilkan data yg telah done pada PM, belum dproses dan sedang diproses pada FM
        {
            $addsqlFM .= "";
            $sqlJoinFM = "AND nomorpr NOT IN
								(	
						         SELECT a.nomorpr 
                                 FROM approval_proses a,spb_gudang_kecil c 
								 WHERE c.kode_spbgk=a.nomorpr AND a.approval_type='3' AND a.is_proccesed_all='t'   
								 UNION ALL
								 SELECT a.nomorpr 
                                 FROM approval_proses a,spb_gudang_kecil c 
								 WHERE c.kode_spbgk=a.nomorpr AND a.approval_type='4'
								)";
        }
        
        //jika CEO
        $addsqlCEO  ='';
        $sqlJoinCEO =''; 
        if (($btnview=='View') AND ($aptype=='4'))
        {
            if ($keysearch != '')
            {
                $addsqlCEO .= " AND (LOWER(c.keterangan) LIKE lower('%".$keysearch."%') OR LOWER(a.nomorpr) LIKE LOWER('%".$keysearch."%'))";
            }
            if ($tgl1 != '' && $tgl2 != '')
            {
                $addsqlCEO .= " AND DATE(c.tgl_spbgk) BETWEEN '$tgl1' AND '$tgl2'";
            }
            elseif ($tgl1 != '')
            {
                $addsqlCEO .= " AND DATE(c.tgl_spbgk) = '$tgl1'";
            }
            if ($viewAll=='yes') //tampilkan semua data baik yg telah done(PM,TE,FM,CEO), proses maupun not proses (oleh FM&CEO)
            {
                $addsqlCEO  .= "AND a.approval_type IN('1','2','3')";
            }
            else //tampilkan data yg telah done pada FM dan belum dproses dan sedang diproses pada CEO
            {      
                $addsqlCEO .= "AND a.approval_type='3' 
                               AND nomorpr NOT IN
		                          (SELECT a.nomorpr 
                                   FROM approval_proses a,spb_gudang_kecil c 
		                           WHERE c.kode_spbgk=a.nomorpr AND a.is_proccesed_all='t' AND a.approval_type='4')";
            }
        }
        else //jika tombol view tidak diklik, tampilkan data yg telah done pada PM, belum dproses dan sedang diproses pada FM
        {
            $addsqlCEO .= "AND a.approval_type='3' 
                           AND nomorpr NOT IN
		                          (SELECT a.nomorpr 
                                   FROM approval_proses a,spb_gudang_kecil c 
		                           WHERE c.kode_spbgk=a.nomorpr AND a.is_proccesed_all='t' AND a.approval_type='4')";
        }
        //----------------------------END---------------------------------------------->
        
        
        //Query untuk menampilkan data sesuai level yg diberikan($aptype)
        if ($aptype==1) // purchasing manager
        {   
            $sql= " SELECT DISTINCT a.kode_spbgk, a.tgl_spbgk, a.keterangan, a.kode_gk, e.otoritas_d AS ruangan,
                           a.status, d.nomorpr, d.is_proccesed_all, d.approval_type
                    FROM spb_gudang_kecil a
                        INNER JOIN spb_gudang_kecil_d b ON b.kode_spbgk = a.kode_spbgk 
                        LEFT JOIN mst_otoritas_d e ON e.kode_otoritas_d = b.kode_gk_ruangan
                        LEFT JOIN approval_proses d ON d.nomorpr = a.kode_spbgk {$sqlJoinPM} 
                    WHERE a.is_closed='f' AND a.is_purchase='t' AND a.is_farmasi = 't' {$addsqlPM}
                    ORDER BY a.status DESC, a.tgl_spbgk DESC ";
        }
       
		if ($aptype==3) // finance hanya dari purchasing manager
		{
		    /*-------- 04-Maret-2010
			$sql=" SELECT * FROM 
						(SELECT distinct a.nomorpr,c.tgl_spbgk,a.apid,a.apid_parent,c.keterangan,c.kode_gk, is_proccesed_all 
                         FROM approval_proses a,spb_gudang_kecil c,spb_gudang_kecil_d d ,mst_barang e
				         WHERE d.kode_brg=e.kode_brg AND c.kode_po=d.kode_po AND c.kode_spbgk=a.nomorpr
							  AND a.is_te=False AND a.is_proccesed_all='t' AND a.approval_type='1' {$addsqlFM}
                        ) x
			       {$sqlJoinFM}
				   ORDER BY nomorpr";
			----------*/
            $sql="  SELECT DISTINCT a.nomorpr, c.tgl_spbgk, a.apid, a.apid_parent, c.keterangan, c.kode_gk, f.otoritas_d AS ruangan, is_proccesed_all 
                           FROM approval_proses a, spb_gudang_kecil c, spb_gudang_kecil_d d, mst_otoritas_d f
   
                    WHERE c.kode_po=d.kode_po AND c.kode_spbgk=a.nomorpr {$addsqlFM}
                                AND a.is_te=False AND a.is_proccesed_all='t' AND a.approval_type='1' AND f.kode_otoritas_d = c.kode_gk 
                                {$sqlJoinFM}
                    ORDER BY nomorpr";			
					
		}				
		if ($aptype==4) // CEO
		{		  	 
            $sql="SELECT a.nomorpr,c.tgl_spbgk, c.keterangan, f.otoritas_d AS ruangan,
                          MAX(CASE WHEN a.approval_type=1 THEN a.apid END) AS apid1,
                          MAX(CASE WHEN a.approval_type=2 THEN a.apid END) AS apid2,
                          MAX(CASE WHEN a.approval_type=3 THEN a.apid END) AS apid3,
                          MAX(CASE WHEN a.approval_type=4 THEN a.apid END) AS apid4,
                          MAX(CASE WHEN a.approval_type=1 THEN a.is_proccesed_all||'' END) AS is_processed_all1,
                          MAX(CASE WHEN a.approval_type=2 THEN a.is_proccesed_all||'' END) AS is_processed_all2,
                          MAX(CASE WHEN a.approval_type=3 THEN a.is_proccesed_all||'' END) AS is_processed_all3,
                          MAX(CASE WHEN a.approval_type=4 THEN a.is_proccesed_all||'' END) AS is_processed_all4
                   FROM approval_proses a,spb_gudang_kecil c, spb_gudang_kecil_d d,mst_barang e, mst_otoritas_d f
                   WHERE d.kode_brg=e.kode_brg AND c.kode_po=d.kode_po AND c.kode_spbgk=a.nomorpr
                          AND a.is_proccesed_all='t' AND f.kode_otoritas_d = c.kode_gk {$addsqlCEO}
                   GROUP BY a.nomorpr,c.tgl_spbgk, c.keterangan, f.otoritas_d";
				
		}		 
		$p = new TeraNavbar($base);
		
		#echo $sql;
		
		$rs = $p->Execute($sql,'25','25');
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
			$tpl->assign('row',"<tr><td colspan='11'>".$base->getLang('Data tidak ditemukan')."</td></tr>");
    	}
		$i=($this->get_var('row', 0) * 25)+1;
		$tpl->assign(array(
			'VJUDUL'=>$judul,
			//'NONE'=>$vnone,
		));
		
      //$base->db->debug = true;
		while(!$rs->EOF)
		{
			$nomorpr=$rs->fields['nomorpr'];	
            //var_dump($rs->fields['is_proccesed_all']);
			$vte = array();
			$ve = array();
			for($k=1,$n=1;$k<=4;$k++,$n++)	
				{	
					// start get detail nomor pr with approval type 
                    $sql="select * from approval_proses where nomorpr='{$nomorpr}' and approval_type='{$k}'";
					$rsd=$base->dbquery($sql);	
					//var_dump($rsd->fields['apid'],$rsd->fields['apid_parent'],$rsd->fields['nomorpr']);
                    $vte[$k]='<img src="images/not_processed.gif" border="0" width="16" height="16"
									align="absmiddle"/>';
	                $ve[$k]='notproses';
                    
                    //jika berada pd PM maka apid rujukan sesuai dgn apid PM
                    //hal ini menjaga agar detail brg yg ditampilkan sesuai dgn list PR awal 
                    //bukan list yg telah diubah(reject) oleh level di atasnya
                    
                    if($aptype=='1')
                    {
                      if($k==1)
                        $apid = $rsd->fields['apid']; 
                    } 
                    else
                    {
                        $apid = $rsd->fields['apid'];
                    }    
					if ($rsd->RecordCount()==1)
						{
							//echo('type ke - '.$k.'---'.$rsd->fields['apid'].'<br>');
                            $conf='<input type="button" name="buton123" value="proses"
								onclick="window.location.replace('."'".'?mod=purchasing&cmd=approval_process_action&aptype='
								.$aptype.'&apid='.$apid.'&apid_parent='.$rsd->fields['apid_parent'].'&nomorpr='
								.$nomorpr.'&'.MYSID."'".')" class="buttons"/>';
                                
                            $detail='<input type="button" name="buton123" value="detail"
								onclick="window.location.replace('."'".'?mod=purchasing&cmd=list_outstandingpr&detailItem=yes&apid='.
                                $apid.'&apid_parent='.$rsd->fields['apid_parent'].'&tgl1='.$tgl1.'&tgl2='.$tgl2.'&viewAll='.$viewAll
                                .'&aptype='.$aptype.'&nomorpr='.$nomorpr.'&ordertype='.$ordtype.'&keysearch='.$keysearch.'&view='.$btnview
        			             //.'&aptype='.$aptype.'&nomorpr='.$nomorpr.'&ordertype='.$ordtype.'&keysearch='.$keysearch
                                .'&'.MYSID."'".')" class="buttons"/>';
						}
					 
          //echo "$k:$n $url<br>\r\n";
				
					if ($rsd->fields['is_proccesed_all']=='t')
						{	//$apid_type='done';
							$vte[$k]=' <img src="images/icns/approved.gif" border="0" width="16" height="16"
									align="absmiddle" title="Approval Date: '.$dp->dbtstamp2string($rsd->fields['approval_date']).'"/>';
							$ve[$k]='done';
						}
					elseif($rsd->fields['is_proccesed_all']=='f')
						{	//$apid_type='proses';
							$vte[$k]='<img src="images/icon/processed.gif" border="0" width="16" height="16"
									align="absmiddle" title="Proses Date: '.$dp->dbtstamp2string($rsd->fields['approval_date']).'"/>';
							$ve[$k]='proses';//echo ('masuk sini'.'----'.$k.'='.$nomorpr.'<br>');
						}	
					else
						{	
						if ($k==2)
						{
							$sql="select * from approval_proses where nomorpr='{$nomorpr}' and approval_type=1";
							$rsdd=$base->dbquery($sql);	
							
							if ($rsdd->fields['is_te']=='f')
							{
							
    							$vte[$k]='<img src="images/icon/admit.gif" border="0"
    									width="16" height="16" align="absmiddle" />';
    							$ve[$k]='bypass';
    							$conf='<input type="button" name="buton123" value="proses"
    									onclick="window.location.replace('."'"
    									.'?mod=purchasing&cmd=approval_process_action&aptype='
    									.$aptype.'&apid='.$rsdd->fields['apid'].'&apid_parent='
    									.$rsdd->fields['apid_parent'].'&nomorpr='
    								.$nomorpr.'&'.MYSID."'".')" class="buttons"/>';
							}
							
							if ($is_app=='f')
							{
								$sql="select * from approval_proses where nomorpr='{$nomorpr}' and approval_type=4";
								$rsdd=$base->dbquery($sql);	
								if ($rsdd->RecordCount()>=1){
									$vte[$k]='<img src="images/icon/admit.gif" border="0" width="16"
											 height="16" align="absmiddle" />';
									$ve[$k]='bypass';}
							}	
								
						}
							elseif($k==3)
								{	
									//$sql="select nomorpr from approval_proses where nomorpr='{$nomorpr}' and approval_type=2";
									//$rsdd=$base->dbquery($sql);	
									//if ($rsdd->RecordCount()<=0)
									//	{   
									  // var_dump($rs->fields['approval_type']);
                                            
											$sql="SELECT nomorpr FROM approval_proses WHERE nomorpr='{$nomorpr}' AND approval_type=4";
											$rsdd=$base->dbquery($sql);	
											if ($rsdd->RecordCount()>=1){
												$vte[$k]='<img src="images/icon/admit.gif" border="0" width="16" height="16"
												align="absmiddle" />';
												$ve[$k]='bypass';
                                                $conf="";
                                                /*
                                                $conf='<input type="button" name="buton123" value="proses"
								                        onclick="window.location.replace('."'".'?mod=purchasing&cmd=approval_process_action&aptype='
								                        .$aptype.'&apid='.$apid.'&apid_parent='.$rsd->fields['apid_parent'].'&nomorpr='
								                        .$nomorpr.'&'.MYSID."'".')" class="buttons"/>';
                                                */        
                                            }
								//		}
								//	else
                                /*
									$sql="select nomorpr from approval_proses where nomorpr='{$nomorpr}' and approval_type=4";
									$rsdd=$base->dbquery($sql);	
									if ($rsdd->RecordCount()>=1){$conf='';}
                                */
								}           	
							else
							{
							    $vte[$k]=' <img src="images/not_processed.gif" border="0" width="16" height="16"
								           align="absmiddle" />';
                                $ve[$k]='';
                            }
						}
                    if($nomorpr=='')
                    {
                        $vte[$k]='<img src="images/not_processed.gif" border="0" width="16" height="16" align="absmiddle"/>';
					    $ve[$k]='notproses';
                        $conf='<input type="button" name="buton123" value="proses"
								onclick="window.location.replace('."'".'?mod=purchasing&cmd=approval_process_action&aptype=1&pr=yes&apid=0&nomorpr='.$rs->fields['kode_spbgk'].'&'.MYSID."'".')" class="buttons"/>';
                        $detail='<input type="button" name="buton123" value="detail"
								onclick="window.location.replace('."'".'?mod=purchasing&cmd=list_outstandingpr&aptype=1&detailItem=yes&pr=yes&nomorpr='.$rs->fields['kode_spbgk'].'&'.MYSID."'".')" class="buttons"/>';
                    }
					//end detail
                    
				}//end for
                 //$prs=$conf;
			     if ($aptype==2)
                 {
                    if ($ve[$aptype]=='done' or $ve[$aptype]=='bypass')
                    {
                        $conf='-';
                    }
                 }
			     elseif ($aptype==3)
                 {	
					if ($ve[$aptype-1]=='bypass' or $ve[$aptype-1]=='done'){$conf=$conf;}
					else {$conf='';}
					if($ve[$aptype]=='done' or $ve[$aptype]=='bypass'){$conf='';}
                    
                    /*cookie code, mengijinkan FM memproses data yg telah diapprove CEO
					$sql="select nomorpr from approval_proses where nomorpr='{$nomorpr}' and approval_type=4";
					$rsdd=$base->dbquery($sql);	
					if (($rsdd->RecordCount()>=1) AND ($ve[$aptype]=='bypass')){$conf=$prs;}
                    */
                    
                    //jika sedang diproses pada FM, kemudian PR tsb diambil alih oleh CEO, maka FM tidak bisa melanjutkan proses PR
					$sql="select nomorpr from approval_proses where nomorpr='{$nomorpr}' and approval_type=4";
					$rsdd=$base->dbquery($sql);	
					if (($rsdd->RecordCount()>=1)) $conf="";
                    
				 }
			     //elseif ($aptype==4){if ($ve[$aptype]=='done'){$conf='';}}
		    
            //jika purchase telah done maka tombol proses dihilangkan untuk level PM
            if($aptype=='1')
            {
              $proses=$conf;    
              if(($rs->fields['is_proccesed_all']=='t') OR ($rs->fields[approval_type]!='1'))
                 $conf='';
              if($rs->fields['nomorpr']=='')
                 $conf=$proses;
            }
            
                
            
			$tpl->AssignDynamic('row', array(
				'VREQDATE'	=>$dp->dbtstamp2string($rs->fields['tgl_spbgk']),
				'VNOPR'		=>($rs->fields['nomorpr']=='')?$rs->fields['kode_spbgk']:$nomorpr,
				'VDESC'		=>$rs->fields['keterangan'],
                'VROOM'     =>$rs->fields['ruangan'], 
				'VPM'		=>$vte[1],
				'VTE'		=>$vte[2],
				'VFM'		=>$vte[3],
				'VCEO'		=>$vte[4],
				'VNO'		=>$i,
				'VDET'		=>'',
                'VCONF'		=>$conf,
				//'VCONF'		=>(($rs->fields['is_proccesed_all']=='t') AND ($aptype=='1'))?'':$conf,//($ve[$aptype-1]=='done' or $ve[$aptype-1]=='bypass')?$conf:'-',
                'VDETAIL'   =>$detail
				/*
				'VCONF'=>'',
				'VNOAPPUP'=>($is_app=='t')?$noappup:$this->_get_str_apid($base,$nomorpr,'4'),
				'VNOAPPUPDATE'=>($is_app=='t')?$dp->dbtstamp2string($noappupdate):$dp->dbtstamp2string($this->_get_date_apid($base,$nomorpr,'4')),
				'VNOAPP'=>($is_app=='t')?$rs->fields['str_apid']:$this->_get_str_apid($base,$nomorpr,'3'),
				'VTGL'	=>($is_app=='t')?$dp->dbtstamp2string($rs->fields['approval_date'])
						:$dp->dbtstamp2string($this->_get_date_apid($base,$nomorpr,'3')),
			
				'VDET'=>'<a href="?mod=purchasing&cmd=list_outstandingpr&apiddone='.$apiddone
						.'&d1='.$d1.'&m1='.$m1.'&y1='.$y1.'&d2='.$d2.'&m2='.$m2.'&y2='.$y2.'&aptype='
						.$aptype.'&apid='.$rs->fields['apid'].'&apid_parent='.$rs->fields['apid_parent']
						.'&nomorpr='.$nomorpr.'&strapiddone='.$noappup.'&ordertype='.$ordtype.'&'.MYSID
						.'"><img src="images/icon/documents.gif" border="0" width="16" height="16" align="absmiddle"/></a>',
				*/
			));
			$tpl->parseConcatDynamic('row');
			$i++;
		    $rs->moveNext();
		}
        return $tpl;
    }/*}}}*/
	
    function sub_list_outstandingpr($base) /*{{{*/
    {
        $tpl = &$base->_get_tpl("pharmacy_approval_main.html");
	    
        $tgl1        = $this->get_var('tgl1');
        $tgl2        = $this->get_var('tgl2');
        $viewAll     = $this->get_var('viewAll');
        $tampil      = $this->get_var('tampil','yes');
        $apid        = ($this->get_var(apid)=='')?-1:$this->get_var(apid);
	    $apid_parent = ($this->get_var(apid_parent)=='')?-1:$this->get_var(apid_parent);
		$ordertype   = $this->get_var('ordertype');

		if ($ordertype=='approval')
        {
            $vcapp='Checked="Checked"';
            $vcpr='';$is_app='t';$ordtype='';
            $none='none';
        }
		else
        {
            $vcapp='';
            $vcpr='Checked="Checked"';
            $is_app='f';$ordtype='pr';
            $none='';
        }	
	        //if ($this->get_var(aptype)==1){$judul='Purchasing Manager Approval Form';}
		if ($this->get_var(aptype)==2){$judul='Technical Expert Approval Form';}
		if ($this->get_var(aptype)==3){$judul='Finance Manager Approval Form';}
		//if ($this->get_var(aptype)==4){$judul='C E O Approval Form';}
		//new icep 240414
	        if ($this->get_var(aptype)==1){$judul='FORMULIR PERSETUJUAN KEPALA GUDANG';}
		if ($this->get_var(aptype)==4){$judul='FORMULIR PERSETUJUAN PENANGGUNGJAWAB';}
				
		$tpl->assign(array(
			'JUDUL_APPROVAL'=>$base->getlang($judul),
			'PERIODE'		=>$base->getlang('Periode'), 
			'CONFIRM'		=>$base->getlang('Confirmed'), 
			'LIST'			=>$base->getlang('List Detail'), 
			'CLOSED'		=>$base->getlang('Closed'), 
			'APPROVED'		=>$base->getlang('Disetujui'), 
			'PENDING'		=>$base->getlang('Ditunda'), 
			'REJECTED'		=>$base->getlang('Ditolak'), 
           	 	'tgl1'          =>$tgl1,
            		'tgl2'          =>$tgl2,
			'SID'			=>MYSID,
			'VAPTYPE'		=>$this->get_var('aptype'),
			'VCAPP'			=>$vcapp,
			'VCPR'			=>$vcpr,	
			'NONE'			=>$none,
			'VORDERTYPE'	=>$ordtype,
			'VNAMA'			=>$this->get_var('keysearch'),
            		'CEKLIST'       =>($this->get_var('viewAll')=='yes')?"checked='checked'":"",
			'CEKLISTLOG'    =>($this->get_var('is_log')=='t')?"checked='checked'":"",//add cv
            		'SID'           => MYSID		
			));
            
            $tpl->assign('VLISTDOWNLINER',$this->sub_approval_list_downliner($base,$tgl1,$tgl2,$this->get_var(aptype),$is_app,$viewAll,$tampil,
						 strtolower($this->get_var(keysearch))),'template');
                         
			if($this->get_var('detailItem')=='')
                $tpl->assign('VDETAILBARANG','');
			else 
                $tpl->assign('VDETAILBARANG',$this->sub_approval_detail_barang($base,$apid,$this->get_var('pr'),$this->get_var(aptype),$apid_parent,$is_app,$this->get_var('nomorpr')),'template');

			//$tpl->assign('DESC',$this->sub_approval_list_downliner_detail($base,$apid,$this->get_var(aptype)),'template');
        $this->tpl = $tpl;
    }/*}}}*/
    
   	function sub_approval_list_downliner($base,$tgl1,$tgl2,$aptype=0,$is_app,$viewAll,$tampil,$keysearch) /*{{{*/
    {
       // if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
        $tpl = &$base->_get_tpl("pharmacy_approval_downliner.html");
				$tpl->defineDynamicBlock('row');        
  
        if($tgl1!='')
            $tgl1 = date('Y-m-d',strtotime($tgl1));

        if($tgl2!='')
            $tgl2 = date('Y-m-d',strtotime($tgl2));
 
				$is_log = $this->get_var('is_log'); 
 
        //------------------------START---------------------------------->
        
        //jika PM
        $addsqlPM  ='';
        $sqlJoinPM ='';
        if ($tampil=='yes' AND $aptype=='1')
        {
            if ($keysearch != '')
            {
                $addsqlPM .= " AND (LOWER(a.keterangan) LIKE lower('%".$keysearch."%') OR LOWER(a.kode_spbgk) LIKE LOWER('%".$keysearch."%'))";
            }
            if ($tgl1 != '' && $tgl2 != '')
            {
                $addsqlPM .= " AND DATE(a.tgl_spbgk) BETWEEN DATE('$tgl1') AND DATE('$tgl2')";
            }
            elseif ($tgl1 != '')
            {
                $addsqlPM .= " AND DATE(a.tgl_spbgk) = DATE('$tgl1')";
            }
            if ($viewAll=='yes')//tampilkan semua data baik yg telah done, proses maupun not proses
            {
                $addsqlPM .= "";
                $sqlJoinPM = "AND d.approval_type ='3'";
            }
            else //tampilkan data PR yang belum dproses dan sedang diproses pada PM
            {
                $addsqlPM .= " AND a.status ='1'";
                $sqlJoinPM = "AND d.approval_type ='3' AND is_proccesed_all ='f'";
            }
	
						//add cv 170615
            if($is_log)
                $addsqlPM .= " AND b.kode_brg IN (SELECT x.kode_brg FROM mst_barang x, mst_golongan y WHERE y.kode_golongan=x.kode_golbrg AND y.is_log='t')";
        }
        else //jika tombol view tidak diklik, tampilkan data PR yang belum dproses dan sedang diproses pada PM 
        {
            $addsqlPM .= " AND a.status ='1'";
            $sqlJoinPM = "AND d.approval_type ='4' AND d.is_proccesed_all ='f'";
        }
        
        //jika FM
        $addsqlFM  ='';
        $sqlJoinFM =''; 
        if (($tampil=='yes') AND ($aptype=='3'))
        {
            if ($keysearch != '')
            {
                $addsqlFM .= " AND (LOWER(c.keterangan) LIKE LOWER('%".$keysearch."%') OR LOWER(a.nomorpr) LIKE LOWER('%".$keysearch."%'))";
            }
            if ($tgl1 != '' && $tgl2 != '')
            {
                $addsqlFM .= " AND DATE(c.tgl_spbgk) BETWEEN DATE('$tgl1') AND DATE('$tgl2')";
            }
            elseif ($tgl1 != '')
            {
                $addsqlFM .= " AND DATE(c.tgl_spbgk) = ('$tgl1')";
            }
            if ($viewAll=='yes') //tampilkan semua data baik yg telah done, proses maupun not proses
            {
                $sqlJoinFM .= "";
            }
            else //tampilkan data yg telah done pada PM dan belum dproses dan sedang diproses pada FM
            {       
                $sqlJoinFM = "AND a.nomorpr NOT IN
								(	
						         SELECT a.nomorpr 
                                 FROM approval_proses a,spb_gudang_kecil c 
								 WHERE c.kode_spbgk=a.nomorpr AND a.approval_type='3' AND a.is_proccesed_all='t'   
								 UNION ALL
								 SELECT a.nomorpr 
                                 FROM approval_proses a,spb_gudang_kecil c 
								 WHERE c.kode_spbgk=a.nomorpr AND a.approval_type='4'
								)";
            }

						//add cv 170615
            if($is_log)
                $addsqlFM .= " AND c.kode_spbgk IN (SELECT z.kode_spbgk FROM mst_barang x, mst_golongan y, spb_gudang_kecil_d z
                          						WHERE y.kode_golongan=x.kode_golbrg AND y.is_log='t' AND z.kode_brg=x.kode_brg)";
        }
        else //jika tombol view tidak diklik, tampilkan data yg telah done pada PM, belum dproses dan sedang diproses pada FM
        {
            $addsqlFM .= "";
            $sqlJoinFM = "AND a.nomorpr NOT IN
								(	
						         SELECT a.nomorpr 
                                 FROM approval_proses a,spb_gudang_kecil c 
								 WHERE c.kode_spbgk=a.nomorpr AND a.approval_type='3' AND a.is_proccesed_all='t'   
								 UNION ALL
								 SELECT a.nomorpr 
                                 FROM approval_proses a,spb_gudang_kecil c 
								 WHERE c.kode_spbgk=a.nomorpr AND a.approval_type='4'
								)";
        }
        
        //jika CEO
        $addsqlCEO  ='';
        $sqlJoinCEO =''; 
        if (($tampil=='yes') AND ($aptype=='4'))
        {
            if ($keysearch != '')
            {
                $addsqlCEO .= " AND (LOWER(c.keterangan) LIKE lower('%".$keysearch."%') OR LOWER(a.nomorpr) LIKE LOWER('%".$keysearch."%'))";
            }
            if ($tgl1 != '' && $tgl2 != '')
            {
                $addsqlCEO .= " AND DATE(c.tgl_spbgk) BETWEEN '$tgl1' AND '$tgl2'";
            }
            elseif ($tgl1 != '')
            {
                $addsqlCEO .= " AND DATE(c.tgl_spbgk) = '$tgl1'";
            }
            if ($viewAll=='yes') //tampilkan semua data baik yg telah done(PM,TE,FM,CEO), proses maupun not proses (oleh FM&CEO)
            {
                $addsqlCEO  .= "AND a.approval_type IN('1','2','3')";
            }
            else //tampilkan data yg telah done pada FM dan belum dproses dan sedang diproses pada CEO
            {      
                $addsqlCEO .= "AND a.approval_type='3' 
                               AND a.nomorpr NOT IN
		                          (SELECT a.nomorpr 
                                   FROM approval_proses a,spb_gudang_kecil c 
		                           WHERE c.kode_spbgk=a.nomorpr AND a.is_proccesed_all='t' AND a.approval_type='4')";
            } 

						//add cv 170615
            if($is_log)
                $addsqlCEO .= " AND c.kode_spbgk IN (SELECT z.kode_spbgk FROM mst_barang x, mst_golongan y, spb_gudang_kecil_d z
                          						WHERE y.kode_golongan=x.kode_golbrg AND y.is_log='t' AND z.kode_brg=x.kode_brg)";
        }
        else //jika tombol view tidak diklik, tampilkan data yg telah done pada PM, belum dproses dan sedang diproses pada FM
        {
            $addsqlCEO .= "AND a.approval_type='3' 
                           AND a.nomorpr NOT IN
		                          (SELECT a.nomorpr 
                                   FROM approval_proses a,spb_gudang_kecil c 
		                           WHERE c.kode_spbgk=a.nomorpr AND a.is_proccesed_all='t' AND a.approval_type='4')";
        }
        //----------------------------END---------------------------------------------->
        


        
        if($aptype=='1')
        {
            if($viewAll!='yes')
            {
                $addSQL = " AND a.status='1'";
            }
            else
            {
                $addSQL = "";
                $addsqlPM.= " and c.is_proccesed_all <> 'f'";

            }
            
            $sql = "SELECT DISTINCT a.kode_spbgk AS nomorpr, d.apid, a.tgl_spbgk, d.approval_date, a.keterangan, a.kode_gk, e.otoritas_d AS ruangan,
                         a.status, d.is_proccesed_all, d.approval_type, c.status_pm, c.status_fm, c.status_ceo, a.is_obat
                    FROM spb_gudang_kecil a
                        INNER JOIN spb_gudang_kecil_d b ON (b.kode_spbgk = a.kode_spbgk) 
                        LEFT JOIN mst_otoritas_d e ON (e.kode_otoritas_d = b.kode_gk_ruangan)
                        LEFT JOIN approval_proses d ON (d.nomorpr = a.kode_spbgk {$sqlJoinPM} ) 
                        LEFT JOIN (
                        	SELECT a.nomorpr,a.is_proccesed_all,
                                   MAX(CASE 
                                        WHEN a.approval_type=1 AND a.nomorpr IS NULL THEN '1' 
                                        WHEN (a.approval_type=1 AND a.nomorpr NOTNULL AND a.is_proccesed_all=TRUE) THEN '3' 
                                        WHEN (a.approval_type=1 AND a.nomorpr NOTNULL AND a.is_proccesed_all=FALSE) THEN '2' 
                                   END) AS status_pm,
                                   MAX(CASE 
                                        WHEN a.approval_type=2 AND a.is_proccesed_all='t' THEN '3'
                                        WHEN a.approval_type=2 AND a.is_proccesed_all=FALSE THEN '2'
                                        ELSE '1' 
                                   END) AS status_te,
                                   MAX(CASE 
                                        WHEN a.approval_type=3 AND a.is_proccesed_all='t' THEN '3' 
                                        WHEN a.approval_type=3 AND a.is_proccesed_all=FALSE THEN '2' 
                                        ELSE '3'
                                   END) AS status_fm,
                                   MAX(CASE 
                                        WHEN a.approval_type=4 AND a.is_proccesed_all='t' THEN '3' 
                                        WHEN a.approval_type=4 AND a.is_proccesed_all=FALSE THEN '2' 
                                        ELSE '1'
                                   END) AS status_ceo
                            FROM approval_proses a
                            GROUP BY a.nomorpr,a.is_proccesed_all
                        ) c ON(d.nomorpr=c.nomorpr)
                    
                    WHERE a.is_closed='f' AND a.is_purchase='t' AND a.is_farmasi = 't' {$addsqlPM}
                    ORDER BY a.status DESC, a.tgl_spbgk DESC ";
        }
        elseif($aptype=='3')
        {

             if($viewAll=='yes')
             {
                $addsqlFM .= " AND st.is_proccesed_all <> 'f'";  
             }

              $sql = "SELECT DISTINCT a.nomorpr, a.approval_date, a.approval_type, c.tgl_spbgk, st.apid, c.keterangan, c.is_obat,
                                    f.otoritas_d AS ruangan, is_proccesed_all, st.status_pm, st.status_fm, st.status_ceo
                    FROM approval_proses a
                    INNER JOIN spb_gudang_kecil c ON(c.kode_spbgk=a.nomorpr)
                    INNER JOIN mst_otoritas_d f ON(f.kode_otoritas_d = c.kode_gk)
                    LEFT JOIN (
                      SELECT aa.nomorpr,aa.is_proccesed_all,
                             MAX(CASE 
                                  WHEN aa.approval_type=1 AND aa.nomorpr IS NULL THEN '1' 
                                  WHEN (aa.approval_type=1 AND aa.nomorpr NOTNULL AND aa.is_proccesed_all=TRUE) THEN '3' 
                                  WHEN (aa.approval_type=1 AND aa.nomorpr NOTNULL AND aa.is_proccesed_all=FALSE) THEN '2' 
                             END) AS status_pm,
                             MAX(CASE 
                                  WHEN aa.approval_type=2 AND aa.is_proccesed_all='t' THEN '3'
                                  WHEN aa.approval_type=2 AND aa.nomorpr NOTNULL AND aa.is_proccesed_all=FALSE THEN '2'
                                  ELSE '1' 
                             END) AS status_te,
                             MAX(CASE 
                                  WHEN aa.approval_type=3 AND aa.is_proccesed_all='t' THEN '3' 
                                  WHEN aa.approval_type=3 AND aa.nomorpr NOTNULL AND aa.is_proccesed_all=FALSE THEN '2' 
                                  ELSE '1'
                             END) AS status_fm,
                             MAX(CASE 
                                  WHEN aa.approval_type=4 AND aa.nomorpr NOTNULL AND aa.is_proccesed_all='t' THEN '3' 
                                  WHEN aa.approval_type=4 AND aa.nomorpr NOTNULL AND aa.is_proccesed_all=FALSE THEN '2' 
                                  ELSE '1'
                             END) AS status_ceo,
                             MAX(aa.apid) AS apid
                      FROM approval_proses aa
                      GROUP BY aa.nomorpr,aa.is_proccesed_all
                    ) st ON(a.nomorpr=st.nomorpr)
                    WHERE  
                                a.is_te=False AND a.is_proccesed_all='t' AND a.approval_type='1' {$addsqlFM}
                                {$sqlJoinFM}
                    ORDER BY a.nomorpr";
        }  
        elseif($aptype=='4')
        {   

            $sql = "SELECT DISTINCT a.nomorpr, c.tgl_spbgk, c.keterangan, f.otoritas_d AS ruangan, c.is_obat,
                    				st.status_pm, st.status_fm, st.status_ceo, st.app_date_pm, st.app_date_fm, st.app_date_ceo, st.apid
                    FROM approval_proses a
                    INNER JOIN spb_gudang_kecil c ON(c.kode_spbgk=a.nomorpr)
                    INNER JOIN mst_otoritas_d f ON(f.kode_otoritas_d = c.kode_gk)
                    LEFT JOIN (
                        SELECT aa.nomorpr,aa.is_proccesed_all,
                               MAX(CASE 
                                    WHEN aa.approval_type=1 AND aa.nomorpr IS NULL THEN '1' 
                                    WHEN (aa.approval_type=1 AND aa.nomorpr NOTNULL AND aa.is_proccesed_all=TRUE) THEN '3' 
                                    WHEN (aa.approval_type=1 AND aa.nomorpr NOTNULL AND aa.is_proccesed_all=FALSE) THEN '2' 
                               END) AS status_pm,
                               MAX(CASE 
                                    WHEN aa.approval_type=2 AND aa.is_proccesed_all='t' THEN '3'
                                    WHEN aa.approval_type=2 AND aa.nomorpr NOTNULL AND aa.is_proccesed_all=FALSE THEN '2'
                                    ELSE '1' 
                               END) AS status_te,
                               MAX(CASE 
                                    WHEN aa.approval_type=3 AND aa.is_proccesed_all='t' THEN '3' 
                                    WHEN aa.approval_type=3 AND aa.nomorpr NOTNULL AND aa.is_proccesed_all=FALSE THEN '2' 
                                    ELSE '1'
                               END) AS status_fm,
                               MAX(CASE 
                                    WHEN aa.approval_type=4 AND aa.nomorpr NOTNULL AND aa.is_proccesed_all='t' THEN '3' 
                                    WHEN aa.approval_type=4 AND aa.nomorpr NOTNULL AND aa.is_proccesed_all=FALSE THEN '2' 
                                    ELSE '1'
                               END) AS status_ceo,
                               MAX(CASE WHEN aa.approval_type=1 THEN aa.approval_date END) AS app_date_pm,
                               MAX(CASE WHEN aa.approval_type=3 THEN aa.approval_date END) AS app_date_fm,
                               MAX(CASE WHEN aa.approval_type=4 THEN aa.approval_date END) AS app_date_ceo,
                               MAX(aa.apid) AS apid
                        FROM approval_proses aa
                        GROUP BY aa.nomorpr,aa.is_proccesed_all
                    ) st ON(a.nomorpr=st.nomorpr)
                    WHERE 
                    	  a.is_proccesed_all='t' {$addsqlCEO}
                          AND a.apid IN (SELECT apid FROM approval_proses_d aa JOIN mst_barang bb ON aa.kode_brg = bb.kode_brg --AND is_logistik = 'f'
                            )
                    ORDER BY a.nomorpr";
        }
		      
     // if($this->S['userdata']->pid==1)  echo "<pre>$sql</pre> ";
        if(!empty($this->P))	$arr=$this->P;
				else if(!empty($this->Q))	$arr=$this->Q;
				foreach($arr as $k => $v){
					if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
				}  
				$link .= $add_link;
 		
				global $QUERY_STRING;
				$QUERY_STRING = $link; 
		
				$p = new TeraNavbar($base,'row');
				$p->show_page_num=false;
				$maxnum = 30;
				$rs = $p->Execute($sql,$maxnum,$maxnum);
				$l = "";
				$links = $p->getlinks("all", "on");
				for ($y = 0; $y < count($links); $y++)
				{
					$l .= $links[$y] . "&nbsp;&nbsp;";
				}
				$tpl->assign('PREVNEXT',$l);
	
        if($rs->recordCount()<1)
					$tpl->assign('row','<tr><td align="left" colspan="11">Tidak ada data</td></tr>');
        
        
        $no=1*$arr['row']*30;
        while(!$rs->EOF)
        {
            //Status PM
            if(($rs->fields['status_pm']=='') OR ($rs->fields['status_pm']=='1'))
                $status_pm = "<img src='images/not_processed.gif' border='0' width='16' height='16' />";
            
            elseif($rs->fields['status_pm']=='2')
                $status_pm = "<img src='images/icon/processed.gif' border='0' width='16' height='16' title='Proses Date: ".date('d F Y',strtotime($rs->fields['approval_date']))."'/>";
            
            elseif($rs->fields['status_pm']=='3')
                $status_pm = "<img src='images/icns/approved.gif' border='0' width='16' height='16' title='Approved Date: ".date('d F Y H:i:s',strtotime($rs->fields['approval_date']))."'/>";
           
            //Status FM
            if($rs->fields['status_ceo']>1 AND ($rs->fields['status_fm']=='' OR $rs->fields['status_fm']=='1'))
                $status_fm = "<img src='images/icon/admit.gif' border='0' width='16' height='16' />";
                
            elseif(($rs->fields['status_fm']=='') OR ($rs->fields['status_fm']=='1'))
                $status_fm = "<img src='images/not_processed.gif' border='0' width='16' height='16' />";
            
            elseif($rs->fields['status_fm']=='2')
                $status_fm = "<img src='images/icon/processed.gif' border='0' width='16' height='16' title='Proses Date: ".date('d F Y H:i:s',strtotime($rs->fields['approval_date']))."'/>";
            
            elseif($rs->fields['status_fm']=='3')
                $status_fm = "<img src='images/icns/approved.gif' border='0' width='16' height='16' title='Approved Date: ".date('d F Y H:i:s',strtotime($rs->fields['approval_date']))."'/>";
           
            //Status CEO
            if(($rs->fields['status_ceo']=='') OR ($rs->fields['status_ceo']=='1'))
                $status_ceo = "<img src='images/not_processed.gif' border='0' width='16' height='16' />";
            
            elseif($rs->fields['status_ceo']=='2')
                $status_ceo = "<img src='images/icon/processed.gif' border='0' width='16' height='16' title='Proses Date: ".date('d F Y',strtotime($rs->fields['approval_date']))."'/>";
            
            elseif($rs->fields['status_ceo']=='3')
                $status_ceo = "<img src='images/icns/approved.gif' border='0' width='16' height='16' title='Approved Date: ".date('d F Y H:i:s',strtotime($rs->fields['approval_date']))."'/>";
						//if($rs->fields['is_obat'] =='f')$status_ceo = "";
           
           
            $pr=($rs->fields['apid']=='')?'yes':'';
           
            $conf="<input type='button' name='btn_proses' value='proses'
						onclick=\"window.location.replace('?mod=purchasing&cmd=approval_process_action&aptype=".$aptype."&apid=".$rs->fields['apid']."&nomorpr=".$rs->fields['nomorpr']."&pr=".$pr."&".MYSID."');\" />";
                
            $detail="<input type='button' name='btn_detail' value='detail'
						onclick=\"window.location.replace('?mod=purchasing&cmd=list_outstandingpr&detailItem=yes&apid=".$rs->fields['apid']."&tgl1=".$tgl1."&tgl2=".$tgl2."&tampil=".$tampil."&viewAll=".$viewAll."&aptype=".$aptype."&nomorpr=".$rs->fields['nomorpr']."&ordertype=".$ordtype."&keysearch=".$keysearch."&view=".$btnview.
                    "&".MYSID."');\" />";
          
            //Jika status PR DONE maka pr tidak bisa diproses lagi, kecuali CEO
            if(($rs->fields['status_pm']=='3') AND ($aptype=='1'))
                $conf = '';
            elseif(($aptype=='3' AND $rs->fields['status_fm']=='3') OR ($rs->fields['status_ceo']>1 AND $aptype=='3'))
                $conf = '';
                
            $tpl->AssignDynamic('row', array(
								'VNO'       => ++$no,
								'VREQDATE'	=> date('d F Y',strtotime($rs->fields['tgl_spbgk'])),
								'VNOPR'		=> $rs->fields['nomorpr'],
								'VDESC'		=> $rs->fields['keterangan'],
								'VROOM'     => $rs->fields['ruangan'], 
								'VPM'		=> $status_pm,
								'VFM'		=> $status_fm,
								'VCEO'		=> $status_ceo,
								'VDET'		=> '',
								'VCONF'		=>$conf,
								'VDETAIL'   =>$detail
						));
						$tpl->parseConcatDynamic('row');
						$i++;
						$rs->moveNext();
        }
        
        if($aptype=='1')
        {
            $total = $base->dbGetOne("SELECT SUM(b.sub_total) AS tot
																			FROM spb_gudang_kecil a
																					INNER JOIN spb_gudang_kecil_d b ON (b.kode_spbgk = a.kode_spbgk)                 
																			WHERE a.is_closed='f' AND a.is_purchase='t' AND a.is_farmasi = 't'  AND a.status ='1'");
        }
        elseif($aptype=='3')
        {
            $total = $base->dbGetOne("SELECT SUM(c.subtotal_app) AS jum
																			FROM approval_proses a
																			INNER JOIN approval_proses_d c ON(c.apid=a.apid)
																			WHERE  
																					a.is_te=False AND a.is_proccesed_all='t' AND a.approval_type='1' 
																					AND a.nomorpr NOT IN
																					(	
																					 SELECT a.nomorpr 
																					 FROM approval_proses a,spb_gudang_kecil c 
																					 WHERE c.kode_spbgk=a.nomorpr AND a.approval_type='3' AND a.is_proccesed_all='t'   
																					 UNION ALL
																					 SELECT a.nomorpr 
																					 FROM approval_proses a,spb_gudang_kecil c 
																					 WHERE c.kode_spbgk=a.nomorpr AND a.approval_type='4'
																					)");
        }
        elseif($aptype=='4')
        {
            $total = $base->dbGetOne("SELECT SUM(c.subtotal_app) AS total
																			FROM approval_proses a
																			INNER JOIN approval_proses_d c ON(c.apid=a.apid)
																			WHERE 
																						a.is_proccesed_all='t' AND a.approval_type='3' 
																						 AND a.nomorpr NOT IN
																										(SELECT a.nomorpr 
																										 FROM approval_proses a,spb_gudang_kecil c 
																										 WHERE c.kode_spbgk=a.nomorpr AND a.is_proccesed_all='t' AND a.approval_type='4')");
        }
        $tpl->assign('VTOTAL',$this->format_money($base,$total,false,2));
        return $tpl;
    }/*}}}*/
    
    
	function _get_status_app($base,$nomorpr,$type,$isbypass) /*{{{*/
	{
		$rs=$base->dbquery("select * from approval_proses where nomorpr='{$nomorpr}' and approval_type='{$type}'");
		if ($rs->RecordCount()>=1)
			{ 
				$_SESSION['kode_apid']=$rs->fields['apid'];
 			    $_SESSION['kode_apid_parent']=$rs->fields['apid_parent'];
				$_SESSION['app_date']=$rs->fields['approval_date'];
				
				if ($rs->fields['is_proccesed_all']=='t'){return 'done';}
			  	else{return 'proses';}
			  
			}
		else
			{
				if ($type==2 and $isbypass==1)
					return 'bypass';
				else
					{return 'no';}
			}	
	}/*}}}*/
	
	function _get_str_apid($base,$nomorpr,$type)/*{{{*/
	{
		$strapid=$base->dbGetOne("select str_apid from approval_proses where nomorpr='{$nomorpr}' and approval_type='{$type}' order by apid");
		return $strapid;
	}/*}}}*/

	function _get_date_apid($base,$nomorpr,$type)/*{{{*/
	{
		$strapid=$base->dbGetOne("select approval_date from approval_proses where nomorpr='{$nomorpr}' and approval_type='{$type}' order by apid");
		return $strapid;
	}/*}}}*/
	
	function sub_approval_list_downliner_detail($base,$apid,$aptype) /*{{{*/
    {
        $tpl = &$base->_get_tpl("pharmacy_approval_downliner_detail.html");
		$dp = new DateParse;
		$sql = "select * from approval_proses where apid='{$apid}'";
		if ($aptype=='2')
			{
				$vjudul1='Approval Purchasing Manager';
				$vjudul2='Approval Technical Expert';
			}
		elseif ($aptype=='3')
			{	$vjudul1='Approval Technical Expert';
				$vjudul2='Approval Finance Manager';
			}
		elseif ($aptype=='4')
			{	$vjudul1='Approval Finance Manager';
				$vjudul2='Approval C E O ';
			}
		$rs=$base->dbquery($sql);
		$tpl->assign(array(
			'Kode_approval_pm'	=>$base->getlang('No.Approval'),
			'Tanggal'			=>$base->getlang('Tanggal'), 
			'Total_approved'	=>$base->getlang('Total Approved'), 
			'Total_pending' 	=>$base->getlang('Total Pending'),
			'Total_reject'		=>$base->getlang('Total Rejected'),
			'Keterangan'		=>$base->getlang('Keterangan'),
			'SID'				=>MYSID,
			'VKODE'				=>$rs->fields['str_apid'],
			'VTGL'				=>$dp->dbtstamp2string($rs->fields['approval_date']),
			'VTOTAPP'			=>$this->format_money($base,$rs->fields['total_app']),
			'VTOTPEN'			=>$this->format_money($base,$rs->fields['total_pending']),
			'VTOTREJ'			=>$this->format_money($base,$rs->fields['total_reject']),
			'VKET'				=>$rs->fields['keterangan'],
			'VJUDUL1'			=>$vjudul1,
			'VJUDUL2'			=>$vjudul2,			
			));
			//---- untuk detailnya
			$sql = "select * from approval_proses where apid_parent='{$apid}'";
			$rs=$base->dbquery($sql);
			$tpl->assign(array(
			'VKODE2'			=>$rs->fields['str_apid'],
			'VTGL2'				=>$dp->dbtstamp2string($rs->fields['approval_date']),
			'VTOTAPP2'			=>$this->format_money($base,$rs->fields['total_app']),
			'VTOTPEN2'			=>$this->format_money($base,$rs->fields['total_pending']),
			'VTOTREJ2'			=>$this->format_money($base,$rs->fields['total_reject']),
			'VKET2'				=>$rs->fields['keterangan'],
			));
        return $tpl;
    }/*}}}*/
	
function sub_approval_detail_barang($base,$apid,$pr,$aptype,$apid_parent,$is_app,$kode_spbgk) /*{{{*/
{   
    //$base->db->debug = true;
    $tpl = &$base->_get_tpl("pharmacy_approval_detail_barang.html");
    $tpl->defineDynamicBlock('row');
    $nomorpr = $this->get_var('nomorpr');

	$tpl->assign(array(
        'SID'			=>MYSID,
		'Kode_Item'		=>$base->getlang('Kode Item'),
		'Nama_Item'		=>$base->getlang('Nama Item'),
		'Kode_Satuan'	=>$base->getlang('Kode Satuan'),
		'jml'			=>$base->getlang('Jumlah'),
		'Requested_items'=>$base->getlang('Requested Items'),
		'Approved_items'=>$base->getlang('Approved Items'),
		'Harga'			=>$base->getlang('Harga'),
        'Disc'          =>$base->getlang('Disc'),
		'Sub_Total'		=>$base->getlang('Sub Total'),
		'Supplier'		=>$base->getlang('Supplier'),
		'Ruang'			=>$base->getlang('Ruang'),
		'APP'			=>($aptype==1) ? 'HEAD OF DIVISION' : (($aptype<=2)?'PURCHASING MANAGER':(($aptype==3)?'FINANCE MANAGER':'CEO')),
	));

    $sql ="SELECT a.kode_spbgk_d, MAX(CASE a.status_item WHEN 1 THEN 'Urgent' ELSE 'Reguler' END) AS status, 
             a.kode_brg, f.nama_brg, a.kode_satuan, a.banyak, MAX(bb.nama_supp) AS nama_supp,
             MAX(aa.jumlah_app) AS jumlah_app, MAX(aa.harga_app) AS harga_app, MAX(aa.discount_app) AS discount_app,
              MAX(CASE
                       WHEN substr(b.apidd_app_type,1,1)='1' AND d.is_proccesed_all='f' THEN 'processed' 
                       WHEN b.apidd_app_type='1a' AND d.is_proccesed_all='t' THEN 'approved' 
                       WHEN b.apidd_app_type='1b' THEN 'pending'
                       WHEN b.apidd_app_type='1c' AND d.is_proccesed_all='t' THEN 'rejected'
                  END) AS status_pm,
              MAX(CASE
                       WHEN b.apidd_app_type='2a' AND d.is_proccesed_all='t' THEN 'approved' 
                       WHEN b.apidd_app_type='2b' THEN 'pending'
                       WHEN b.apidd_app_type='2c' AND d.is_proccesed_all='t' THEN 'rejected'
                       WHEN substr(b.apidd_app_type,1,1)='2' AND d.is_proccesed_all='f' THEN 'processed'
                  END) AS status_te,    
              MAX(CASE  
                       WHEN b.apidd_app_type='3a' AND d.is_proccesed_all='t' THEN 'approved' 
                       WHEN b.apidd_app_type='3b' THEN 'pending'
                       WHEN b.apidd_app_type='3c' AND d.is_proccesed_all='t' THEN 'rejected'
                       WHEN substr(b.apidd_app_type,1,1)='3' AND d.is_proccesed_all='f' THEN 'processed'
                  END) AS status_fm,
              MAX(CASE
                       WHEN b.apidd_app_type='4a' AND d.is_proccesed_all='t' THEN 'approved' 
                       WHEN b.apidd_app_type='4b' THEN 'pending'
                       WHEN b.apidd_app_type='4c' AND d.is_proccesed_all='t' THEN 'rejected'
                       WHEN substr(b.apidd_app_type,1,1)='4' AND d.is_proccesed_all='f' THEN 'processed'
                  END) AS status_ceo
        FROM spb_gudang_kecil_d a
        LEFT JOIN approval_proses_d b ON (b.nomorpr_d = a.kode_spbgk_d)
        INNER JOIN spb_gudang_kecil c ON (c.kode_spbgk = a.kode_spbgk AND c.is_purchase='t') 
        LEFT JOIN approval_proses d ON (d.nomorpr = c.kode_spbgk AND b.apid=d.apid)
        INNER JOIN mst_barang f ON f.kode_brg = a.kode_brg
        LEFT JOIN approval_proses_d aa ON(aa.nomorpr_d=b.nomorpr_d AND SUBSTRING(aa.apidd_app_type,1,1)='$aptype')
        LEFT JOIN mst_supplier bb ON(TRIM(aa.kode_supp_app)=TRIM(bb.kode_supp))
        WHERE 1=1 AND a.kode_spbgk='{$kode_spbgk}'
        GROUP BY a.kode_spbgk_d, a.kode_brg, c.tgl_spbgk,  f.nama_brg, a.kode_satuan, a.banyak
        ORDER BY f.nama_brg";

        #echo "<pre>$sql</pre>";
                
        $rs=$base->dbQuery($sql);
       
		if ($rs->EOF) {$tpl->assign('row',"<tr><td colspan='12'>".$base->getLang('Data tidak ditemukan')."</td></tr>");}
        $i = 1;
		
        $status_pm = $status_fm = $status_ceo = "";
        while(!$rs->EOF)
		{   
		    if($rs->fields['status_pm']=='approved')
                $status_pm = "<img src='images/icon/approved.gif' border='0' width='16' height='16' align='absmiddle' />";
            elseif($rs->fields['status_pm']=='pending') 
                $status_pm = "<img src='images/icon/pending.gif' border='0' width='16' height='16' align='absmiddle' />";
            elseif($rs->fields['status_pm']=='rejected')
                $status_pm = "<img src='images/icon/rejected.gif' border='0' width='16' height='16' align='absmiddle' />";
            elseif($rs->fields['status_pm']=='processed')
                $status_pm = "<img src='images/icon/processed.gif' border='0' width='16' height='16' align='absmiddle' />";
            
            if($rs->fields['status_fm']=='approved')
                $status_fm = "<img src='images/icon/approved.gif' border='0' width='16' height='16' align='absmiddle' />";
            elseif($rs->fields['status_fm']=='pending') 
                $status_fm = "<img src='images/icon/pending.gif' border='0' width='16' height='16' align='absmiddle' />";
            elseif($rs->fields['status_fm']=='rejected')
                $status_fm = "<img src='images/icon/rejected.gif' border='0' width='16' height='16' align='absmiddle' />";
                
            if($rs->fields['status_ceo']=='approved')
                $status_ceo = "<img src='images/icon/approved.gif' border='0' width='16' height='16' align='absmiddle' />";
            elseif($rs->fields['status_ceo']=='pending') 
                $status_ceo = "<img src='images/icon/pending.gif' border='0' width='16' height='16' align='absmiddle' />";
            elseif($rs->fields['status_ceo']=='rejected')
                $status_ceo = "<img src='images/icon/rejected.gif' border='0' width='16' height='16' align='absmiddle' />";
			
            $tpl->assignDynamic('row', array(
                'VNO'     => $i,
				'VKODEPR' => $rs->fields['kode_spbgk_d'],
                'VKODE'   => $rs->fields['kode_brg'],
                'VSTATUS' => $rs->fields['status'],
				'VITEM'   => $rs->fields['nama_brg'],
				'VJMLR'   => $rs->fields['banyak'],
				'VSATR'   => $rs->fields['kode_satuan'],
				'VITEMA'  => $rs->fields['nama_brg'],
				'VJMLA'   => $rs->fields['jumlah_app'],
				'VHRGA'   => $rs->fields['harga_app'],
                'VDISC'   => $rs->fields['discount_app'],  
				'VSUPA'   => $rs->fields['nama_supp'],
				'VPM'	  => $status_pm,
				'VFM'	  => $status_fm,
				'VCE'	  => $status_ceo,
				'URGENT'  =>($rs->fields['status']=='Urgent')?'style="color: red;"':'',
			));
			$tpl->parseConcatDynamic('row');
		    $rs->movenext();
            $i++;
		}
	    return $tpl;
    }/*}}}*/
	
	function sub_items_approval_descripion($base)/*{{{*/
	{
	$tpl = $base->_get_tpl('pharmacy_approval_detail_keterangan.html');
	$dp=new Dateparse;
	$sql='select a.kode_brg as kode_brgreq,a.nomorpr_d,a.app_desc,a.status_item,b.nama_brg,c.otoritas_d,a.nomorpr_d_old
		from approval_proses_d a,mst_barang b ,mst_otoritas_d c
		where a.kode_brg_app=b.kode_brg and a.kode_gk_ruangan=c.kode_otoritas_d and apidd='.$this->get_var(apidd);
		//echo($sql);
	$rs=$base->dbquery($sql);
		if ($this->get_var(aptype)==1){$vapp='Purchasing Manager';}
		if ($this->get_var(aptype)==2){$vapp='Technical Expert';}
		if ($this->get_var(aptype)==3){$vapp='Finance Manager';}		
		if ($this->get_var(aptype)==4){$vapp='C E O';}		
		$tpl->assign(array(
		'VAPP'		=>$vapp,
		'VAPPSTA'	=>'',
		'VNAMABRG'	=>"[".$rs->fields['kode_brg']."] ".$rs->fields['nama_brg'],
		'VNOPR'		=>$rs->fields['nomorpr_d'],
		'VNOPRREJ'	=>$rs->fields['nomorpr_d_old'],
		'VSTAT'		=>($rs->fields['status_item']==1)?'URGENT':'REGULER',
		'VDEPT'		=>$rs->fields['otoritas_d'],
		'VDESC'		=>$rs->fields['app_desc'],
		'SID'		=>MYSID,
		//'VREQITEM'	=>"[".$base->dbGetOne("select kode_brg_asli from mst_barang where kode_brg='{$rs->fields['kode_brgreq']}'")."] ".$base->dbGetOne("select nama_brg from mst_barang where kode_brg='{$rs->fields['kode_brgreq']}'"),
	));	

	$this->tpl = $tpl;	
	}/*}}}*/
	
	
	function _get_status($base,$apid,$aptype,$kode_brg,$nomorpr)
	{
      	$sql ="select b.apidd_app_type,b.app_desc from approval_proses a,approval_proses_d b where a.apid=b.apid ";
		$sql.="and b.kode_brg='{$kode_brg}' and a.approval_type='{$aptype}' and a.nomorpr='{$nomorpr}' and apid='{$apid}'";
		
		$rs=$base->dbquery($sql);
		$myvalue=substr($rs->fields['apidd_app_type'],1,1);
		$_SESSION['appdesc']=$rs->fields['app_desc'];
		if ($myvalue=='')
		{
			$sql ="select b.apidd_app_type,b.app_desc from approval_proses a,approval_proses_d b where a.apid=b.apid ";
			$sql.="and apidd='{$apidd_parent}' and approval_type='{$aptype}'";
			//echo('kedua : '.$sql.'<br>');
			$rs=$base->dbquery($sql);
			$myvalue=substr($rs->fields['apidd_app_type'],1,1);
			$_SESSION['appdesc']=$rs->fields['app_desc'];
		}
		return $myvalue;
	}
	
	
	function sub_approval_process_action($base) /*{{{*/
	{
		// $base->db->debug = true;
    $tpl = &$base->_get_tpl("pharmacy_approval_process.html");
		$dp = new DateParse;
        
		/*if ($this->get_var(aptype)==1){
			$judul='PURCHASE MANAGER Approval';
			$app='PURCHASE MANAGER';
			$vdis='';}*/
		//icep 240414
		if ($this->get_var(aptype)==1){
			$judul='KEPALA GUDANG Approval';
			$app='KEPALA BAGIAN';
			$vdis='';}
		//end icep
		if ($this->get_var(aptype)==2){
			$judul='Technical Expert Approval';
			$app='TECHNICAL EXPERT';
			$vdis='disabled';}
		if ($this->get_var(aptype)==3){
			$judul='FINANCE MANAGER Approval';
			$app='FINANCE MANAGER';
			$vdis='';}
		/*if ($this->get_var(aptype)==4){
			$judul='C E O Approval';
			$app='C E O';
			$vdis='';}*/
		//icep 240414
		if ($this->get_var(aptype)==4){
			$judul='KEPALA INSTALASI Approval';
			$app='PURCHASE MANAGER';
			$vdis='';
		}
	        //end icep

        $note_revisi_batal = $this->get_var('note_revisi');
        $tipe_batal  = $this->get_var('tipe_alasan');
        //echo $tipe_batal;
        
		$is_final=$this->get_var('final');
		$tpl->assign(array(
			'JUDUL_APPROVAL' =>$base->getlang($judul),
			'VAPP'			 =>$this->get_var(aptype),
			'SID'			 =>MYSID,
			'VAPPDONE'		 =>$this->get_var(strapiddone),
			'VAPTYPE'		 =>$this->get_var(aptype),
			'Tanggal'		 =>$base->getlang('Tanggal'),
			'Keterangan'	 =>$base->getlang('Keterangan'),
			'Ruang'			 =>$base->getlang('Ruang'),
			'User'			 =>$base->getlang('User'),
			'Kode_Item'		 =>$base->getlang('Kode Item'),
			'Jumlah'		 =>$base->getlang('Jumlah'),
			'Satuan'		 =>$base->getlang('Satuan'),
			'Ruangan'		 =>$base->getlang('Ruang'),
			'VKET'			 =>'',
			'APP'			 =>$app,
			'VPURCHASE'      =>$this->get_var('pr'),
			'VAPIDDONE'		 =>$this->get_var('apiddone'),
			// start hendri 14-05-2018
			'note_revisi'	 =>$this->get_var('note_revisi', ''),
			'tipe_alasan'	 =>$this->get_var('tipe_alasan'),
			'index'	 		 =>$this->get_var('index',1),
            'note_revisi_batal' => $note_revisi_batal,
            'tipe_batal'        => $tipe_batal,
			// end hendri 14-05-2018
			));
		$nomorpr = $this->get_var('nomorpr');
        
		$sql="SELECT a.*,b.otoritas_d,c.name_real 
              FROM spb_gudang_kecil a,mst_otoritas_d b,person c 
              WHERE a.kode_gk=b.kode_otoritas_d AND a.create_id=c.pid AND a.kode_spbgk='{$nomorpr}'";
		$rs = $base->dbquery($sql);
		
		$totPr=number_format($rs->fields['total'],'0','','');
        
		$tpl->assign(array(
			'VPR'		=>$rs->fields['kode_spbgk'],
			'VTGLR'		=>$dp->dbtstamp2string($rs->fields['tgl_spbgk']),
			'VRUANGR'	=>$rs->fields['otoritas_d'],
			'VUSERR'	=>$rs->fields['name_real'],
			'VKETR'		=>$rs->fields['keterangan']  
			));		
		
		$tpl->defineDynamicBlock(array('row'));
		
		$tpl->assign(array(
			'SID'			=>MYSID,
			'Kode_Item'		=>$base->getlang('Kode Item'),
			'Nama_Item'		=>$base->getlang('Nama Item'),
			'Kode_Satuan'	=>$base->getlang('Kode Satuan'),
			'jml'			=>$base->getlang('Jumlah'),
			'STOK_SEL'		=>$base->getlang('Stok Seluruh'),
			'Requested_items'=>$base->getlang('Requested Items'),
			'Approved_items'=>$base->getlang('Approved Items'),
			'Harga'			=>$base->getlang('Harga'),
			'Sub_Total'		=>$base->getlang('Sub Total'),
			'Supplier'		=>$base->getlang('Supplier'),
			));
		
		$apid=$this->get_var(apid);
		
		//die($apid);
		
		$apid_parent=$this->get_var(apid_parent);
		
		$aptype=$this->get_var(aptype);
		
		$apiddone=$this->get_var(apiddone);
            
		if($this->get_var('pr')=='yes')
		{
			//last edit icep 240414, tambah INNER JOIN barang_satuan e ON (a.kode_brg=e.kode_brg AND a.kode_satuan=e.kode_satuan) dan ,e.isikecil
			$sql = "SELECT a.kode_brg AS kode_brg_app, d.kode_supp AS kode_supp_app, a.discount AS discount_app, 
										b.nama_brg,c.kode_spbgk AS nomorpr,c.total AS total_pr, a.status_item, 
										a.kode_gk_ruangan, a.banyak AS jumlah_app, a.kode_satuan AS satuan_app, a.sub_total AS subtotal_app, 
										a.harga_dasar AS harga_app, a.keterangan_detail_pr AS app_desc, a.kode_spbgk_d AS nomorpr_d, c.modify_time
										,e.isikecil, c.is_obat, a.alasan_pembelian
							FROM spb_gudang_kecil_d a 
										INNER JOIN mst_barang b ON b.kode_brg = a.kode_brg 
										INNER JOIN spb_gudang_kecil c ON c.kode_spbgk = a.kode_spbgk 
										LEFT JOIN (SELECT kode_brg, MAX(kode_supp) AS kode_supp FROM obatsupplier WHERE is_supplier_utama='t' GROUP BY kode_brg) d ON(a.kode_brg=d.kode_brg)
										INNER JOIN barang_satuan e ON (a.kode_brg=e.kode_brg AND a.kode_satuan=e.kode_satuan)
							WHERE a.kode_spbgk='{$nomorpr}' order by a.kode_spbgk";        
		}       
		elseif($aptype=='1')
		{//last edit icep 240414 isikecil
		  $sql = "SELECT a.*,b.nama_brg,c.nomorpr,c.total_pr, c.pid_te, c.keterangan, d.modify_time ,
									e.isikecil, d.is_obat,right(a.apidd_app_type,1) as row_status, f.alasan_pembelian
							FROM approval_proses_d a
                  INNER JOIN mst_barang b ON(a.kode_brg=b.kode_brg)
                  INNER JOIN approval_proses c ON(a.apid=c.apid)
                  INNER JOIN spb_gudang_kecil d ON(c.nomorpr=d.kode_spbgk) 
                  INNER JOIN spb_gudang_kecil_d f ON f.kode_spbgk_d = a.nomorpr_d
									INNER JOIN barang_satuan e ON (a.kode_brg=e.kode_brg AND a.satuan=e.kode_satuan)
							WHERE  a.apid='{$apid}' 
							ORDER BY a.apidd  ";
		}
		elseif($aptype=='3')
		{ //last edit icep 240414 isikecil
			$sql = "SELECT a.*,b.nama_brg,c.nomorpr,c.total_pr, c.pid_te, c.keterangan ,
									d.isikecil, e.is_obat,right(a.apidd_app_type,1) as row_status, f.alasan_pembelian
							FROM approval_proses_d a
                            LEFT JOIN spb_gudang_kecil_d f ON f.kode_spbgk_d = a.nomorpr_d,mst_barang b,
									approval_proses c
											LEFT JOIN spb_gudang_kecil e ON(c.nomorpr=e.kode_spbgk) 
									,barang_satuan d 
							WHERE a.apid=c.apid AND a.kode_brg=b.kode_brg AND a.apid='{$apid}' 
									AND a.apidd_app_type<>'1c' 
									AND d.kode_brg=a.kode_brg AND d.kode_satuan=a.satuan
							ORDER BY a.apidd  ";        
		}
		//CEO bisa memproses ulang PR yg telah di reject oleh FM
		if($aptype=='4') //last edit icep 240414 isikecil
		{
		  $sql = "SELECT a.*,b.nama_brg,c.nomorpr,c.total_pr, c.pid_te, c.keterangan ,
									d.isikecil, e.is_obat,right(a.apidd_app_type,1) as row_status, f.alasan_pembelian
							FROM approval_proses_d a
                            LEFT JOIN spb_gudang_kecil_d f ON f.kode_spbgk_d = a.nomorpr_d,mst_barang b,
									approval_proses c 
											LEFT JOIN spb_gudang_kecil e ON(c.nomorpr=e.kode_spbgk) 
									, barang_satuan d 
							WHERE a.apid=c.apid AND a.kode_brg=b.kode_brg AND a.apid='{$apid}' AND a.apidd_app_type<>'1c' 
									--AND b.is_logistik ='f'
									AND d.kode_brg=a.kode_brg AND d.kode_satuan=a.satuan
							ORDER BY a.apidd  ";
		}
		$rs=$base->dbquery($sql);
				
		if ($rs->EOF) {$tpl->assign('row',"<tr><td colspan='16'>".$base->getLang('Data tidak ditemukan')."</td></tr>");}
		// echo "<pre>$sql</pre>";
		$tgl = explode(' ',$rs->fields['approval_date']);
		$tgl = explode('-',$tgl[0]);
		$dd = ($tgl[2]=='')?date('d'):$tgl[2];
		$mm = ($tgl[1]=='')?date('m'):$tgl[1];
		$yy = ($tgl[0]=='')?date('Y'):$tgl[0];
				
		$d1 = $dp->get_combo_option_date($d11=$this->get_var('d1',$dd));
		$m1 = $dp->get_combo_option_month($m11=$this->get_var('m1',$mm));
		$y1 = $dp->get_combo_option_year($y11=$this->get_var('y1',$yy),date('Y')-1,date('Y')+1);
		
    
		if($rs->fields['is_te'] == 't')
		{
			$tpl->assign(array(
					'pilihte' =>"checked='checked'",
					'pilihfm' =>"",
					'VNAMATE' =>$base->dbGetOne("SELECT name_real FROM person WHERE pid='{$rs->fields['pid_te']}'"),
					'VPID_TE' =>$rs->fields['pid_te'],
			));
		}
		else
		{
			$tpl->assign(array(
					'pilihte' =>"",
					'pilihfm' =>"checked='checked'",
					'VNAMATE' =>"",
					'VPID_TE' =>""
			));
		}
		
		$tpl->assign(array(
			'VAPID_PARENT' =>$this->get_var(apid),//$rs->fields['apid'],
			'VAPID'		   =>$rs->fields['apid'],//$rs->fields['apid'],
			'VKET'		   =>$rs->fields['keterangan'],
			'IS_OBAT' =>$rs->fields['is_obat'],
			'VTGL1'        =>($rs->fields['approval_date']!='')?date('d-m-Y',$rs->fields['approval_date']):date('d-m-Y'), 
			'VJMLROW'	   =>$rs->RecordCount(),
			'D1'		   =>$d1,
			'M1'		   =>$m1,
			'Y1'		   =>$y1,
			'VLAST_UPDATE_PR'=> $rs->fields['modify_time']
		));
		
		$k=1;
		
		$tot_pr       = $rs->fields['total_pr'];
		$tot_app      = 0;
		$tot_pan      = 0;
		$tot_can      = 0;
		$tot_disc_app = 0; 
		$tot_disc_pr  = 0;
		$tot_disc_can = 0; 
		$tot_disc_pan = 0;
		
		while(!$rs->EOF)
		{
			//query stok ambil dari sub_popup_approval_info
			$sqlStok = "SELECT
											--aa.kode_brg, ee.otoritas_d AS gudang, MAX(dd.stok_min) AS stok_min,
											--SUM(aa.vol*bb.isikecil) AS stok,
											--SUM(CASE WHEN date(aa.reff_date) <= date(now()) THEN (aa.vol*bb.isikecil) ELSE 0 END) AS volume_expired,
											SUM(CASE WHEN date(aa.reff_date) <= date(now()) THEN 0 ELSE (aa.vol*bb.isikecil) END) AS volume_sisa 
									FROM gl_transdetail aa
											INNER JOIN barang_satuan bb ON (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan)
											INNER JOIN mst_barang cc ON (aa.kode_brg=cc.kode_brg)
											INNER JOIN mst_kel_brg ff ON (ff.kel_brg=cc.kel_brg AND ff.coa_inv=aa.coaid)
											INNER JOIN mst_otoritas_d ee ON (aa.kode_gk=ee.kode_otoritas_d)
											LEFT JOIN mst_setup_minimal dd ON(aa.kode_brg=dd.kode_brg AND aa.kode_gk=dd.kode_gk)
									WHERE aa.kode_brg='".$rs->fields['kode_brg_app']."'
											AND aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL 
											AND aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL
											AND aa.gttid IS NOT NULL";										
			$sql_stok = $base->dbgetone($sqlStok);
			//end query
			//===============
			$subtot_after_discount = ($rs->fields['jumlah_app']*($rs->fields['harga_app'] - $rs->fields['discount_app']));
			$tot_disc = ($rs->fields['jumlah_app'] * $rs->fields['discount_app']);
			
			//===============
      
			if (substr($rs->fields['apidd_app_type'],1,1)== 'a')
			{
				$tot_app=($tot_app)+$rs->fields['subtotal_app'];
				$tot_disc_app += $tot_disc;
			}
			elseif(substr($rs->fields['apidd_app_type'],1,1)== 'b')
			{
				$tot_pan=($tot_pan)+$rs->fields['subtotal_app'];
				$tot_disc_pan += $tot_disc;
			}
			else
			{
				$tot_can=($tot_can)+$rs->fields['subtotal_app'];
				$tot_disc_can += $tot_disc;
			}
			
			$isa='';$isb='';$isc='';$va='';$vb='';$vc='';$vall='';
			if ($rs->fields['apidd_app_type'] == '1a'){$isa='Checked'; $va='a';}
			elseif ($rs->fields['apidd_app_type'] == '1b'){$isb='Checked';$vb='b';}
			elseif ($rs->fields['apidd_app_type'] == '1c'){$isc='Checked';$vc='c';}
			elseif ($rs->fields['apidd_app_type'] == '2a'){$isa='Checked';$va='a';}
			elseif ($rs->fields['apidd_app_type'] == '2b'){$isb='Checked';$vb='b';}
			elseif ($rs->fields['apidd_app_type'] == '2c'){$isc='Checked';$vc='c';}						
			elseif ($rs->fields['apidd_app_type'] == '3a'){$isa='Checked';$va='a';}
			elseif ($rs->fields['apidd_app_type'] == '3b'){$isb='Checked';$vb='b';}
			elseif ($rs->fields['apidd_app_type'] == '3c'){$isc='Checked';$vc='c';}	
			elseif ($rs->fields['apidd_app_type'] == '4a'){$isa='Checked';$va='a';}
			elseif ($rs->fields['apidd_app_type'] == '4b'){$isb='Checked';$vb='b';}
			elseif ($rs->fields['apidd_app_type'] == '4c'){$isc='Checked';$vc='c';}	
						
			$sql = "SELECT kode_satuan,kode_satuan FROM barang_satuan where kode_brg='".$rs->fields['kode_brg']."'";
			$rss  = $base->dbquery($sql);
			//echo($rs->fields['apidd_parent'].'<br>');
			
			if($this->get_var('pr')=='yes')
			{
					$apidparent='0';
					$isa='Checked';$va='a';
			}
			else
			{
					if($rs->fields['apidd_parent']=='0' AND $this->get_var('aptype')!='1' )
							$apidparent=$rs->fields['apidd'];
					else
							$apidparent=$rs->fields['apidd_parent'];
			}
			//var_dump($apidparent);
			if($rs->fields['harga_app']=='0' OR $rs->fields['harga_app']=='')
					$diskon_persen = 0;
			else
					$diskon_persen = floatval(number_format(($rs->fields['discount_app']/$rs->fields['harga_app'])*100,2,'.',''));
			
			$tpl->AssignDynamic('row', array(
				//'CBSAT'	=>$rss->getMenu2('satuan_app['.$k.']',$rs->fields['kode_satuan'],false,false,0,'class="textbox"'),
				'VNO'=>$k,
				'VOK'=>$isa,
				'VPND'=>$isb,
				'VCNL'=>$isc,
                'VALL'=> $rs->fields['row_status'],
				'VA'=>$va,
				'VB'=>$vb,
				'VC'=>$vc,
				'VKODE_BRG' =>($this->get_var('pr')=='yes')?$rs->fields['kode_brg_app']:$rs->fields['kode_brg'],
				'VKODE_SAT' =>($this->get_var('pr')=='yes')?$rs->fields['satuan_app']:$rs->fields['satuan'],
				'VKODE_SUPP'=>($this->get_var('pr')=='yes')?$rs->fields['kode_supp_app']:$rs->fields['kode_supp'],
				'VDISCOUNT' =>($this->get_var('pr')=='yes')?$rs->fields['discount_app']:$rs->fields['discount'],
				'VDISC'     =>number_format($rs->fields['discount_app'],'0','',''),
				'VDISCPERSEN'=> $diskon_persen,
				'VHARGA'    =>($this->get_var('pr')=='yes')?number_format($rs->fields['harga_app'],0,'',''):number_format($rs->fields['harga'],0,'',''),
				'VJUMLAH'   =>($this->get_var('pr')=='yes')?$rs->fields['jumlah_app']:$rs->fields['jumlah'],
				'VSUBTOTAL' =>$rs->fields['subtotal'],
				
				'VAPIDD_PARENT'=>$apidparent,
				//'VAPIDD_PARENT'=>($rs->fields['apidd_parent']=='0')?$rs->fields['apidd']:$rs->fields['apidd_parent'],
				//'VAPIDD_PARENT'=>$rs->fields['apidd_parent'],
				
				'VKODE'=>$rs->fields['kode_brg'],
				'VKODEBRGASLI'=>$rs->fields['kode_brg'],
				'VITEM'=>($this->get_var('pr')=='yes')?$base->dbGetOne("select nama_brg from mst_barang where kode_brg='{$rs->fields['kode_brg_app']}'"):$rs->fields['nama_brg'],
				'VJMLR'=>($this->get_var('pr')=='yes')?$rs->fields['jumlah_app']:$rs->fields['jumlah'],
				'VSATR'=>($this->get_var('pr')=='yes')?$rs->fields['satuan_app']:$rs->fields['satuan'],
				'VHRGR'=>($this->get_var('pr')=='yes')?number_format($rs->fields['harga_app'],0,'',''):number_format($rs->fields['harga'],0,'',''),
				'VTOTR'=>($this->get_var('pr')=='yes')?number_format($rs->fields['subtotal_app'],'0','',''):$rs->fields['subtotal'],
				'VSUPR'=>$base->dbGetOne("select nama_supp from mst_supplier where TRIM(kode_supp)=TRIM('{$rs->fields['kode_supp']}')"),
							
				'VKODE_BRGA'=>$rs->fields['kode_brg_app'],
				'VKODEBRGASLIA'=>$rs->fields['kode_brg_app'],
				'VITEMA'=>$base->dbGetOne("select nama_brg from mst_barang where kode_brg='{$rs->fields['kode_brg_app']}'"),
				'VJMLA'=>$rs->fields['jumlah_app'],
				'VSATA'=>$rs->fields['satuan_app'],
				'VHRGA'=>number_format($rs->fields['harga_app'],0,'',''),
				'VTOTA'=> number_format($subtot_after_discount,0,'',''),
                //TASK :: ALL SUPPLIER
                'VSUPA'=> $rs->fields['kode_supp_app'] == '' ? $base->dbGetOne("select nama_supp from mst_supplier where TRIM(kode_supp)=TRIM('SCMM')") : $base->dbGetOne("select nama_supp from mst_supplier where TRIM(kode_supp)=TRIM('{$rs->fields['kode_supp_app']}')"),
                'VKODESUPA'=>$rs->fields['kode_supp_app'] == '' ? 'SCMM' : $rs->fields['kode_supp_app'],
                //TASK :: ALL SUPPLIER
				'VDIS'	=>$vdis,
				'VCAPEX'	=>($rs->fields['is_capex']=='t')?'t':'f',
				'VGAM'=>($rs->fields['is_capex']=='t')?'<img src="images/icon/ceklist.gif" width="12" height="12" align="absmiddle" />':'-',
				'VAPPDESC'=>$rs->fields['app_desc'],
				'VKODEGKRUANGAN'=>$rs->fields['kode_gk_ruangan'],
				'VRUANGAN'=>$base->dbGetOne("select otoritas_d from mst_otoritas_d where kode_otoritas_d='{$rs->fields['kode_gk_ruangan']}'"),
				'VNOPR'=>$rs->fields['nomorpr_d'],
				'VNOMORPROLD'=>$rs->fields['nomorpr_d_old'],
				'VSTATUSITEM'=>$rs->fields['status_item'],
				'VSTOK_SEL'	=>($sql_stok=='')?0:$sql_stok,
				'VDISCOUNT'=>(is_null($rs->fields['discount']))? 0:$rs->fields['discount'],
				//'VCLASS'=>($rs->fields['status_item']==1)?'bgcolor="#FFCC00"':'',
				'VCLASS'=>($rs->fields['status_item']==1)?'class="urgent"':'',
				'VKODE_SATUANA' =>($this->get_var('pr')=='yes')?$rs->fields['satuan_app']:$rs->fields['satuan'],//add icep 240414
				'SID'   => MYSID,//add icep 240414
				'VISIKECIL' => $rs->fields['isikecil'],//add icep 240414
                'VAPIDD'=> $rs->fields['apidd'],
                'alasan_pembelian'=> $rs->fields['alasan_pembelian'],
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
			$k++;
		//	}	
		} //end while
		
		if($this->get_var('pr')=='yes')
		{
			$tpl->assign(array(
				'VTOTAPP_AFTER_DISC'=>$totPr,
				'VTOTPND_AFTER_DISC'=>'0',
				'VTOTREJ_AFTER_DISC'=>'0',
				'VTOTAPP'           =>$totPr,
				'VTOTPND'           =>'0',
				'VTOTREJ'           =>'0',
				'VTOTPR'            =>$totPr,
				'VTOTPR_AFTER_DISC' =>$totPr,
				'VTOTDISC'          =>'0'
			));
		} 
		else
		{
		  $tpl->assign(array(
				'VTOTAPP_AFTER_DISC'=>$tot_app,
				'VTOTPND_AFTER_DISC'=>$tot_pan,
				'VTOTREJ_AFTER_DISC'=>$tot_can,
				'VTOTAPP'           =>$tot_app+$tot_disc_app,
				'VTOTPND'           =>$tot_pan+$tot_disc_pan,
				'VTOTREJ'           =>$tot_can+$tot_disc_can,
				'VTOTPR'            =>$tot_app+$tot_pan+$tot_can+($tot_disc_app+$tot_disc_pan+$tot_disc_can),
				'VTOTPR_AFTER_DISC' =>$tot_pr,
				//'VTOTPR_AFTER_DISC' =>$tot_app+$tot_pan+$tot_can,
				'VTOTDISC'          =>$tot_disc_app+$tot_disc_pan+$tot_disc_can
		  ));
		}
		/* /isi tambah barang
			$sql = "SELECT satuan,trim(both ' ' from kode_satuan) as kode_satuan FROM mst_satuan";
    		$rs  = $base->dbquery($sql);
    		$tpl->assign(array(
				'CBSAT'	=>$rs->getMenu2('kode_satuan','',false,false,0,'class="textbox"'),
				'Pilihan_Item'=>$base->getlang('Pilihan Item'),
				));
		*/		
		$this->tpl = $tpl;
	}/*}}}*/
    
    
 function sub_approval_process_action_org4may2009($base) /*{{{*/
    {
      //$base->db->debug = true;
    $tpl = &$base->_get_tpl("pharmacy_approval_process.html");
		$dp = new DateParse;
		
		
		if ($this->get_var(aptype)==2){
			$judul='Technical Expert Approval';
			$app='TECHNICAL EXPERT';
			$vdis='disabled';}
		if ($this->get_var(aptype)==3){
			$judul='FINANCE MANAGER Approval';
			$app='FINANCE MANAGER';
			$vdis='';}
		if ($this->get_var(aptype)==4){
			$judul='C E O Approval';
			$app='C E O';
			$vdis='';}
				
		$tpl->assign(array(
			'JUDUL_APPROVAL'	=>$base->getlang($judul),
			'VAPP'						=>$this->get_var(aptype),
			'SID'							=>MYSID,
			'VAPPDONE'				=>$this->get_var(strapiddone),
			'VAPTYPE'					=>$this->get_var(aptype),
			'Tanggal'					=>$base->getlang('Tanggal'),
			'Keterangan'			=>$base->getlang('Keterangan'),
			'Ruang'						=>$base->getlang('Ruang'),
			'User'						=>$base->getlang('User'),
			'Kode_Item'				=>$base->getlang('Kode Item'),
			'Jumlah'					=>$base->getlang('Jumlah'),
			'Satuan'					=>$base->getlang('Satuan'),
			'Ruangan'					=>$base->getlang('Ruang'),
			'VKET'						=>'',
			'APP'							=>$app,
			'VAPIDDONE'				=>$this->get_var(apiddone),
			
			));
		
		$sql="select a.*,b.otoritas_d,c.name_real from spb_gudang_kecil a,mst_otoritas_d b,person c where a.kode_gk=b.kode_otoritas_d and a.create_id=c.pid and kode_spbgk='".$this->get_var(nomorpr)."'";
		$rs = $base->dbquery($sql);
		
		$tpl->assign(array(
			'VPR'		=>$rs->fields['kode_spbgk'],
			'VTGLR'		=>$dp->dbtstamp2string($rs->fields['tgl_spbgk']),
			'VRUANGR'	=>$rs->fields['otoritas_d'],
			'VUSERR'	=>$rs->fields['name_real'],
			'VKETR'		=>$rs->fields['keterangan'],
			));		
		
		$tpl->defineDynamicBlock(array('row'));
		
		$tpl->assign(array(
			'SID'			=>MYSID,
			'Kode_Item'		=>$base->getlang('Kode Item'),
			'Nama_Item'		=>$base->getlang('Nama Item'),
			'Kode_Satuan'	=>$base->getlang('Kode Satuan'),
			'jml'			=>$base->getlang('Jumlah'),
			'Requested_items'=>$base->getlang('Requested Items'),
			'Approved_items'=>$base->getlang('Approved Items'),
			'Harga'			=>$base->getlang('Harga'),
			'Sub_Total'		=>$base->getlang('Sub Total'),
			'Supplier'		=>$base->getlang('Supplier'),
			));
		
		$apid=$this->get_var(apid);
		
		//die($apid);
		
		$apid_parent=$this->get_var(apid_parent);
		
		$aptype=$this->get_var(aptype);
		
		$apiddone=$this->get_var(apiddone);
		
		$sql = "select a.*,b.nama_brg,c.nomorpr,c.total_pr from
					approval_proses_d a,mst_barang b,approval_proses c where a.apid=c.apid 
					and a.kode_brg=b.kode_brg and a.apid='{$apid}' order by a.apidd  ";

		
		
		//pak jul 78: STOK TERAKHIR - stok_gudang_kecil
    //hARGA TERAKHIR - stb_gudang_kecil_d
		
		//if($rs->EOF) // jika belom
		//	{
				/*
				if ($aptype==2){$sql.=" and a.apid='{$apid}' order by a.apidd )" ;}
				elseif ($aptype==3){
					//$apidp=$base->dbgetone("select approval_type from approval_proses where apid='{$apid}'");
					// if ($apidp=='1'){
						$sql= "
						(select a.*,b.nama_brg,b.kode_brg_asli,c.nomorpr,c.total_pr from
						approval_proses_d a,mst_barang b,approval_proses c where a.apid=c.apid 
						and a.kode_brg=b.kode_brg and a.apid='{$apid}' 
						--and is_capex='t' and a.is_proccesed='t'
						order by is_capex asc,a.apidd)";}
					 //else{$sql.=" and a.apid='{$apid}' order by a.apidd)";}	
					}
				elseif ($aptype==4){$sql.=" and a.apid='{$apid}' order by is_capex asc,a.apidd)";}
				*/
		//		$notyet=true;	
		//	}	
		//else
		//	{ 
								//echo('sudah');
		//			$sql="select a.*,b.nama_brg,c.keterangan,c.approval_date,c.total_app,total_reject,c.apidd_parent,
		//			total_pending,total_pr,b.kode_brg_asli,c.nomorpr from
		//			approval_proses_d a,mst_barang b,approval_proses c where a.apid=c.apid and a.kode_brg=b.kode_brg and
		//			 a.apid='{$apid}'";
					/*if ($this->get_var(aptype)==2){$sql.=" c.apid_parent='{$apid}' and is_capex='f' order by a.apidd )" ;}
					elseif ($this->get_var(aptype)==3)
					{	//if ($rs->fields['is_proseste']=='t') 
						//	{$sql.=" c.apid_parent='{$apid}' order by is_capex,a.apidd)";}
						//else
						$sql.=" c.apid='{$apiddone}' order by is_capex,a.apidd)";
						$notyet=false;
					}
					elseif ($this->get_var(aptype)==4){$sql.=" a.apid='{$apiddone}' order by is_capex asc,a.apidd)";
					}*/
			//		$notyet=false;	
		//	}	

				$rs=$base->dbquery($sql);
				
				#echo $sql;
				
				if ($rs->EOF) {$tpl->assign('row',"<tr><td colspan='16'>".$base->getLang('Data tidak ditemukan')."</td></tr>");}
				
				$tgl = explode(' ',$rs->fields['approval_date']);
				$tgl = explode('-',$tgl[0]);
				$dd = ($tgl[2]=='')?date('d'):$tgl[2];
				$mm = ($tgl[1]=='')?date('m'):$tgl[1];
				$yy = ($tgl[0]=='')?date('Y'):$tgl[0];
				
				$d1 = $dp->get_combo_option_date($d11=$this->get_var('d1',$dd));
    		$m1 = $dp->get_combo_option_month($m11=$this->get_var('m1',$mm));
    		$y1 = $dp->get_combo_option_year($y11=$this->get_var('y1',$yy),date('Y')-1,date('Y')+1);
			    
				$tpl->assign(array(
					'VAPID_PARENT'		=>$this->get_var(apid),//$rs->fields['apid'],
					'VAPID'						=>$rs->fields['apid'],//$rs->fields['apid'],
					'VKET'						=>$rs->fields['keterangan'],
					'VJMLROW'					=>$rs->RecordCount(),
					'D1'							=>$d1,
					'M1'							=>$m1,
					'Y1'							=>$y1,
					));
		
				$k=1;
		
				$tot_pr=0;$tot_app=0;$tot_pan=0;$tot_can=0;
        $tot_disc_app = 0; $tot_disc_pr = 0;
        $tot_disc_can = 0; $tot_disc_pan = 0;
		
				while(!$rs->EOF)
					{
            //===============
            $subtot_after_discount = ($rs->fields['jumlah']*($rs->fields['harga_app'] - $rs->fields['discount_app']));
            $tot_disc = ($rs->fields['jumlah'] * $rs->fields['discount_app']);
            //===============

							if (substr($rs->fields['apidd_app_type'],1,1)== 'a')
							{
                $tot_app=($tot_app)+$rs->fields['subtotal_app'];
                $tot_disc_app += $tot_disc;
              }
							elseif(substr($rs->fields['apidd_app_type'],1,1)== 'b')
							{
                $tot_pan=($tot_pan)+$rs->fields['subtotal_app'];
                $tot_disc_pan += $tot_disc;
              }
							else
							{
                $tot_can=($tot_can)+$rs->fields['subtotal_app'];
                $tot_disc_can += $tot_disc;
              }
							
							
							$isa='';$isb='';$isc='';$va='';$vb='';$vc='';
							if ($rs->fields['apidd_app_type'] == '1a'){$isa='Checked'; $va='a';}
							elseif ($rs->fields['apidd_app_type'] == '1b'){$isb='Checked';$vb='b';}
							elseif ($rs->fields['apidd_app_type'] == '1c'){$isc='Checked';$vc='c';}
							elseif ($rs->fields['apidd_app_type'] == '2a'){$isa='Checked';$va='a';}
							elseif ($rs->fields['apidd_app_type'] == '2b'){$isb='Checked';$vb='b';}
							elseif ($rs->fields['apidd_app_type'] == '2c'){$isc='Checked';$vc='c';}						
							elseif ($rs->fields['apidd_app_type'] == '3a'){$isa='Checked';$va='a';}
							elseif ($rs->fields['apidd_app_type'] == '3b'){$isb='Checked';$vb='b';}
							elseif ($rs->fields['apidd_app_type'] == '3c'){$isc='Checked';$vc='c';}	
							elseif ($rs->fields['apidd_app_type'] == '4a'){$isa='Checked';$va='a';}
							elseif ($rs->fields['apidd_app_type'] == '4b'){$isb='Checked';$vb='b';}
							elseif ($rs->fields['apidd_app_type'] == '4c'){$isc='Checked';$vc='c';}	
						
							$sql = "SELECT kode_satuan,kode_satuan FROM barang_satuan where kode_brg='".$rs->fields['kode_brg']."'";
    					$rss  = $base->dbquery($sql);
							//echo($rs->fields['apidd_parent'].'<br>');
                        
                        

						$tpl->AssignDynamic('row', array(
							//'CBSAT'	=>$rss->getMenu2('satuan_app['.$k.']',$rs->fields['kode_satuan'],false,false,0,'class="textbox"'),
							'VNO'=>$k,
							'VOK'=>$isa,
							'VPND'=>$isb,
							'VCNL'=>$isc,
							'VA'=>$va,
							'VB'=>$vb,
							'VC'=>$vc,
							'VKODE_BRG'=>$rs->fields['kode_brg'],
							'VKODE_SAT'=>$rs->fields['satuan'],
							'VKODE_SUPP'=>$rs->fields['kode_supp'],
							'VDISCOUNT'=>$rs->fields['discount'],
							'VDISC'=>$rs->fields['discount_app'],
							'VHARGA'=>$rs->fields['harga'],
							'VJUMLAH'=>$rs->fields['jumlah'],
							'VSUBTOTAL'=>$rs->fields['subtotal'],
							
							'VAPIDD_PARENT'=>$apidparent,
							//'VAPIDD_PARENT'=>$rs->fields['apidd_parent'],
							
							'VKODE'=>$rs->fields['kode_brg'],
							'VKODEBRGASLI'=>$rs->fields['kode_brg'],
							'VITEM'=>$rs->fields['nama_brg'],
							'VJMLR'=>$rs->fields['jumlah'],
							'VSATR'=>$rs->fields['satuan'],
							'VHRGR'=>$rs->fields['harga'],
							'VTOTR'=>$rs->fields['subtotal'],
							'VSUPR'=>$base->dbGetOne("select nama_supp from mst_supplier where kode_supp='{$rs->fields['kode_supp']}'"),
							
							'VKODE_BRGA'=>$rs->fields['kode_brg_app'],
							'VKODEBRGASLIA'=>$rs->fields['kode_brg_app'],
							'VITEMA'=>$base->dbGetOne("select nama_brg from mst_barang where kode_brg='{$rs->fields['kode_brg_app']}'"),
							'VJMLA'=>$rs->fields['jumlah_app'],
							'VSATA'=>$rs->fields['satuan_app'],
							'VHRGA'=>$rs->fields['harga_app'],
							'VTOTA'=> $subtot_after_discount,
							'VSUPA'=>$base->dbGetOne("select nama_supp from mst_supplier where kode_supp='{$rs->fields['kode_supp_app']}'"),
							'VKODESUPA'=>$rs->fields['kode_supp_app'],
							'VDIS'	=>$vdis,
							'VCAPEX'	=>($rs->fields['is_capex']=='t')?'t':'f',
							'VGAM'=>($rs->fields['is_capex']=='t')?'<img src="images/icon/ceklist.gif" width="12" height="12" align="absmiddle" />':'-',
							'VAPPDESC'=>$rs->fields['app_desc'],
							'VKODEGKRUANGAN'=>$rs->fields['kode_gk_ruangan'],
							'VRUANGAN'=>$base->dbGetOne("select otoritas_d from mst_otoritas_d where kode_otoritas_d='{$rs->fields['kode_gk_ruangan']}'"),
							'VNOPR'=>$rs->fields['nomorpr_d'],
							'VNOMORPROLD'=>$rs->fields['nomorpr_d_old'],
							'VSTATUSITEM'=>$rs->fields['status_item'],
							'VDISCOUNT'=>(is_null($rs->fields['discount']))? 0:$rs->fields['discount'],
							//'VCLASS'=>($rs->fields['status_item']==1)?'bgcolor="#FFCC00"':'',
							'VCLASS'=>($rs->fields['status_item']==1)?'class="urgent"':'',
							));
							$tpl->parseConcatDynamic('row');
					    $rs->moveNext();
				$k++;
		//	}	
		} //end else if
		$tpl->assign(array(
				'VTOTAPP_AFTER_DISC'=>$tot_app,
				'VTOTPND_AFTER_DISC'=>$tot_pan,
				'VTOTREJ_AFTER_DISC'=>$tot_can,
				'VTOTAPP'=>$tot_app+$tot_disc_app,
				'VTOTPND'=>$tot_pan+$tot_disc_pan,
				'VTOTREJ'=>$tot_can+$tot_disc_can,
				'VTOTPR' =>$tot_app+$tot_pan+$tot_can+($tot_disc_app+$tot_disc_pan+$tot_disc_can),
				'VTOTPR_AFTER_DISC' =>$tot_app+$tot_pan+$tot_can,
				'VTOTDISC' =>$tot_disc_app+$tot_disc_pan+$tot_disc_can,
		));
		/* /isi tambah barang
			$sql = "SELECT satuan,trim(both ' ' from kode_satuan) as kode_satuan FROM mst_satuan";
    		$rs  = $base->dbquery($sql);
    		$tpl->assign(array(
				'CBSAT'	=>$rs->getMenu2('kode_satuan','',false,false,0,'class="textbox"'),
				'Pilihan_Item'=>$base->getlang('Pilihan Item'),
				));
		*/		
        $this->tpl = $tpl;
    }/*}}}*/   
    
	
	function sub_approval_process_act_old($base) /*{{{*/
	{
			$data=$this->P;
			//print_r($data);
			//die();
			//$sql="select apid_parent from approval_proses where apid_parent='{$data['apid']}' and is_proccesed_all='t'";
			//$rs=$base->dbquery($sql);
			//if ($rs->RecordCount()>0)
			//if($data['apiddone']!='')
			//{
				//echo($data['apid_parent']);
				//die();
				if ($this->get_var(aptype)==2)
				{$sql="select apid from approval_proses where  apid='{$data['apid_parent']}' and is_done_te='t' ";}
				else
				{$sql="select apid_parent from approval_proses where apid_parent='{$data['apid']}' and is_proccesed_all='t'";}
			    $rs=$base->dbquery($sql);
			    if ($rs->RecordCount()>0){
				die("<script language='javascript'>alert('Nomor PR Sudah
						DiSetujui');window.location.replace('?mod=purchasing&cmd=list_outstanding&aptype="
						.$data['aptype']."&".MYSID."');</script>");}
			//}
			

			$tgl=$data['y1'].'-'.$data['m1'].'-'.$data['d1'];
			$rs=$base->dbquery("select nextval('approval_proses_apid_seq') as kode");
      		$kode_apid =$rs->fields['kode'];
		  	if ($this->get_var(aptype)==2){$status_app = 2;}
      		if ($this->get_var(aptype)==3){$status_app = 3;}
			if ($this->get_var(aptype)==4){$status_app = 4;}
			
			
			if ($data['btndraft']=='save draft')
				{
					$sql="select * from approval_proses where apid='{$data['apid']}' and approval_type='{$status_app}'";
					$rs=$base->dbquery($sql);
					if ($rs->RecordCount()>=1){$is_add='0';}
					else{$is_add='1';}
					$is_draft=true;
				}
			elseif($data['btnfinal']=='save final')	
				{	
					$sql="select * from approval_proses where apid='{$data['apid']}' and approval_type='{$status_app}'";
					$rs=$base->dbquery($sql);
					if ($rs->RecordCount()>=1){$is_add='0';}
					else{$is_add='1';}
					$is_draft=false;
				}
			
			$adapending=false;
			
			for($i=1;$i<=$data['jmlrow'];$i++)
				{
					if ($data['CHK'][$i]=='b')
						{
							$adapending=true;
							break;
						}
				}
				
				if($is_add=='0')
						{
							$kode_apid=$data['apid'];//$data['apid'];
							$sql_add = "Update approval_proses set approval_date='{$tgl}',keterangan='{$data['keterangan']}',
							modify_id='{$_SESSION['userdata']->
							pid}',total_pr='{$data['total_pr']}',total_app='{$data['total_app']}',
							total_reject='{$data['total_reject']}',total_pending='{$data['total_pending']}'";
							if ($is_draft==true)
								{
									$sql_add.=",is_proccesed_all='f' ";
									if ($status_app == 2){$sql_add.=",is_approve_te='1' ";}
								}
							else 
								{
										
									if ($adapending==false)			
										{$sql_add.=",is_proccesed_all='t' ";}
									else
										{$sql_add.=",is_proccesed_all='f' ";}
										
									if ($status_app == 2){$sql_add.=",is_approve_te='1' ";}
								}
							$sql_add.= " where apid='{$data['apid']}'";
							$sqli[0]=$sql_add;
							$sqli[1] = "delete from approval_proses_d where apid='{$data['apid']}'";
						}
				else
						{
							$kode_app = $this->_get_kode_app($base,$this->get_var(aptype));

							$sql_add = "Insert Into approval_proses(apid,nomorpr,approval_date,keterangan,create_id,modify_id,
							total_pr,total_app,approval_type,total_reject,total_pending,apid_parent,is_proccesed_all,str_apid ";
							if ($status_app == 2){$sql_add.=",is_approve_te)";}
							else{$sql_add.=")";}
							
							$sql_add.="values('{$kode_apid}','{$data['nomorpr']}','{$tgl}','{$data['keterangan']}'
										,'{$_SESSION['userdata']->pid}','{$_SESSION['userdata']->
										pid}','{$data['total_pr']}','{$data['total_app']}','{$status_app}',";
							if ($is_draft==true)
								{	$sql_add.="'{$data['total_reject']}','{$data['total_pending']}',
									'{$data['apid_parent']}','f','{$kode_app}' ";
									if ($status_app == 2){$sql_add.=",'1')";}
									else{$sql_add.=")";}
								}
							else
								{	
									
									if ($adapending==false)			
										{$sql_add.="'{$data['total_reject']}','{$data['total_pending']}',
										'{$data['apid_parent']}','t','{$kode_app}'";}
									else
										{$sql_add.="'{$data['total_reject']}','{$data['total_pending']}',
										'{$data['apid_parent']}','f','{$kode_app}'";}
									
				//$sql_add.="'{$data['total_reject']}','{$data['total_pending']}','{$data['apid_parent']}','t','{$kode_app}'";
									if ($status_app == 2){$sql_add.=",'1')";}
									else{$sql_add.=")";}
								}
							$sqli[0]=$sql_add;	
							
						}
				//print_r($sqli[0]);
				//die();
			// insert detail
			
			for($i=1;$i<=$data['jmlrow'];$i++)
				{$apidd_type_app=$status_app.$data['CHK'][$i];
				$z=$z+($i+1);
				$sqli[$i+1]="Insert Into approval_proses_d(apid,kode_brg,satuan,jumlah,
				harga,subtotal,kode_supp,jumlah_app,harga_app,subtotal_app,kode_supp_app,apidd_app_type,is_proccesed
				,apidd_parent,is_capex,app_desc,kode_gk_ruangan,nomorpr_d,status_item,kode_brg_app,
				satuan_app,nomorpr_d_old,discount,discount_app)
				values('{$kode_apid}',
				'{$data['kode_brg'][$i]}','{$data['satuan'][$i]}','{$data['jumlah'][$i]}','{$data['harga'][$i]}'
				,'{$data['subtotal'][$i]}','{$data['kode_supp'][$i]}','{$data['jumlah_app'][$i]}','{$data['harga_app'][$i]}'
				,'{$data['subtotal_app'][$i]}','{$data['kode_supp_app'][$i]}','{$apidd_type_app}','t'
				,'{$data['apidd_parent'][$i]}','{$data['is_capex'][$i]}','{$data['app_desc'][$i]}'
				,'{$data['kode_gk_ruangan'][$i]}','{$data['nomorpr_d'][$i]}'
				,'{$data['status_item'][$i]}','{$data['kode_brg_app'][$i]}','{$data['satuan_app'][$i]}'
				,'{$data['nomorpr_d_old'][$i]}','{$data['discount'][$i]}','{$data['discount_app'][$i]}')";
				
				
			}//end for detail
			
			for($k=1;$k<=$data['jmlrow'];$k++)
			{	
				if (($status_app == 2) and ($is_draft==false) )
				{
					$z=$z+1;
					$sqli[$z]="Update approval_proses_d set kode_brg_app='{$data['kode_brg_app'][$k]}'
								,harga_app='{$data['harga_app'][$k]}',subtotal_app='{$data['subtotal_app'][$k]}'
                ,discount_app='{$data['discount_app'][$k]}'
								,kode_supp_app='{$data['kode_supp_app'][$k]}',app_desc='{$data['app_desc'][$k]}'
								where apidd='{$data['apidd_parent'][$k]}'";
				}
			}	
			
			if ($is_draft==false)
				{
					if ($status_app == 2)
						{ 
							if ($adapending==false)	
								{$sqli[$z+1]="Update approval_proses set is_approve_te=2 where approval_type=1 and
								nomorpr='{$data['nomorpr']}'";}
						}
				}	
			//echo "<pre>";print_r($sqli);echo "</pre>";exit;
			/*for($i=0;$i<=500;$i++)
			{
			print_r('<br>'.$i."==".$sqli[$i]);
			}
			die();
			*/
			$this->kcfg['soft_error'] = true;
			$base->db->beginTrans();
			$ok = true;
				foreach ($sqli as $k=>$v)
				{
				  if (!$ok) break;
				  $sql = $v;
				  $ok = $base->dbquery($sql);
				}
				if (!$ok)
				{
				  $errmsg = $base->db->errorMsg();
				  $tpl = $base->getMessagePage($base->getLang('Error: ').$errmsg);
				  $base->db->rollbackTrans();
				}
				else
				{
				  $tpl = $base->getMessagePage($base->getLang('Proses Approval Selesai.'));
				  $base->db->commitTrans();
				}
				$this->kcfg['soft_error'] = false;
				$this->tpl = $tpl;
				
	}/*}}}*/

	function sub_approval_process_act($base) /*{{{*/
	{
		$data=$this->P;
           
		// $base->db->debug =true;

		$apptipe=$this->get_var(aptype);
		
		if ($this->get_var(aptype)==2)
		{$sql="select apid from approval_proses where  apid='{$data['apid_parent']}' and is_done_te='t' ";}
		elseif ($this->get_var(pr)!='yes')
		{$sql="select apid_parent from approval_proses where apid_parent='{$data['apid']}' and is_proccesed_all='t'";}
		else
		{$sql="select apid from approval_proses where 1=2";}//get empty record
		$rs=$base->dbquery($sql);
		
		if ($rs->RecordCount()>0 AND $apptipe!=4 ){
		die("<script language='javascript'>alert('Nomor PR Sudah
						DiSetujui');window.location.replace('?mod=purchasing&cmd=list_outstanding&aptype="
						.$data['aptype']."&".MYSID."');</script>");}
		
		$current_edit_pr = $base->dbQuery("SELECT a.modify_time, b.name_real, a.kode_spbgk FROM spb_gudang_kecil a, person b WHERE kode_spbgk='".$data['nomorpr']."' AND a.modify_id=b.pid LIMIT 1");
		
		if($current_edit_pr->fields['kode_spbgk']=='')
		die('<script language="javascript">
								window.alert(\'PR telah dihapus. Proses approval ditolak ! \');                                     
								window.location.replace(\'?mod=approval_purchasing&cmd=list_outstandingpr&ordertype=approval&aptype='.$apptipe.'&'.MYSID.'\');
				</script>');
		
		if(($this->get_var('last_update_pr')!=$current_edit_pr->fields['modify_time']) AND ($apptipe==1))
		die('<script language="javascript">
								window.alert(\'User '.strtoupper($current_edit_pr->fields['name_real']).' telah melakukan perubahan pada item-item PR. Proses approval harus diulang ! \');                                     
								window.location.replace(\'?mod=approval_purchasing&cmd=list_outstandingpr&ordertype=approval&aptype='.$apptipe.'&'.MYSID.'\');
				</script>');
				
		//}
						 
		//$tgl=$data['y1'].'-'.$data['m1'].'-'.$data['d1'];
		$tgl = $this->get_var('tgl1').date(' H:i:s');
		$rs=$base->dbquery("select max(apid) as kode FROM approval_proses");
		$kode_apid =$rs->fields['kode']+1;
		//if ($this->get_var(aptype)==1){$status_app = 1;} 
		if ($this->get_var(aptype)==1){$status_app = 3;}//loncat ke 3, yang 1 sama 2 di skip 
		if ($this->get_var(aptype)==2){$status_app = 2;}
		if ($this->get_var(aptype)==3){$status_app = 3;}
		if ($this->get_var(aptype)==4){$status_app = 4;}
         
		if ($data['btnClick']=='draft')
		{
				if($this->get_var('pr')=='yes')
						$sql="select * from approval_proses where 1=2"; //get empty record
				else
						$sql="select * from approval_proses where apid='{$data['apid']}' and approval_type='{$status_app}'";
				$rs=$base->dbquery($sql);
				if ($rs->RecordCount()>=1)
						$is_add='0';
				else
						$is_add='1';
				$is_draft=true;
		}
		elseif($data['btnClick']=='final')
		{
				if($this->get_var('pr')=='yes')
						$sql="select * from approval_proses where 1=2"; //get empty record
				else
						$sql="select * from approval_proses where apid='{$data['apid']}' and approval_type='{$status_app}'";
				$rs=$base->dbquery($sql);
				if ($rs->RecordCount()>=1)
						$is_add='0';
				else
				$is_add='1';
				$is_draft=false;
		}
            
		$adapending=false;
        
		for($i=1;$i<=$data['jmlrow'];$i++)
		{
				if ($data['CHK'][$i]=='b')
						{
								$adapending=true;
								break;
						}
		}
               
		//BEGIN : cv 010217 cek double approve PR
    if($this->get_var('pr')=='yes' && $is_add==1){
      //echo " cek double";
      $sql_cekpr = "SELECT * FROM approval_proses WHERE  approval_type='".$status_app."' AND nomorpr='".$data['nomorpr']."' ";
      $rs_cekpr=$base->dbquery($sql_cekpr);
        if ($rs_cekpr->RecordCount()>=1){
          if($apptipe=='1')
            $app_bagian = 'Kepala Gudang / Kepala Logistik';
          else if ($apptipe=='4')
            $app_bagian = 'Kepala Instalasi';

          die('<script language="javascript">
                window.alert(\'PR '.$data['nomorpr'].' sudah di approve oleh '.$app_bagian.' (Double approval). Proses approval ditolak ! \');                                     
                window.location.replace(\'?mod=approval_purchasing&cmd=list_outstandingpr&ordertype=approval&aptype='.$apptipe.'&'.MYSID.'\');
          </script>');
        }
    }
    //END : cv 010217 cek double approve PR
 
		if($is_add=='0')
		{
				$kode_apid=$data['apid'];//$data['apid'];
				$sql_add = "Update approval_proses set approval_date='{$tgl}',keterangan='{$this->get_var('keterangan')}',
				modify_id='{$_SESSION['userdata']->
				pid}',total_pr='{$data['total_pr']}',total_app='{$data['total_app']}',
				total_reject='{$data['total_reject']}',total_pending='{$data['total_pending']}'";
				if ($is_draft==true)
				{
						$sql_add.=",is_proccesed_all='f' ";
						if ($status_app == 2){$sql_add.=",is_approve_te='1' ";}
				}
				else 
				{
								
						if ($adapending==false)         
								{$sql_add.=",is_proccesed_all='t' ";}
						else
								{$sql_add.=",is_proccesed_all='f' ";}
								
						if ($status_app == 2){$sql_add.=",is_approve_te='1' ";}
				}
				$sql_add.= " where apid='{$data['apid']}'";
				$sqli[0]=$sql_add;
				$sqli[1] = "DELETE FROM approval_proses_d WHERE apid='{$data['apid']}'";
		}
		else
		{
				$kode_app = $this->_get_kode_app($base,$this->get_var(aptype));

				$sql_add = "Insert Into approval_proses(apid,nomorpr,approval_date,keterangan,create_id,modify_id,
				total_pr,total_app,approval_type,total_reject,total_pending,is_proccesed_all,str_apid ";
				if ($status_app == 2){$sql_add.=",is_approve_te)";}
				else{$sql_add.=")";}
				
				$sql_add.="values('{$kode_apid}','{$data['nomorpr']}','{$tgl}','{$data['keterangan']}'
										,'{$_SESSION['userdata']->pid}','{$_SESSION['userdata']->
										pid}','{$data['total_pr']}','{$data['total_app']}','{$status_app}',";
				if ($is_draft==true)
				{   $sql_add.="'{$data['total_reject']}','{$data['total_pending']}','f','{$kode_app}' ";
						if ($status_app == 2){$sql_add.=",'1')";}
						else{$sql_add.=")";}
				}
				else
				{   
						
						if ($adapending==false)         
								{$sql_add.="'{$data['total_reject']}','{$data['total_pending']}','t','{$kode_app}'";}
						else
								{$sql_add.="'{$data['total_reject']}','{$data['total_pending']}','f','{$kode_app}'";}
						
						//$sql_add.="'{$data['total_reject']}','{$data['total_pending']}','{$data['apid_parent']}','t','{$kode_app}'";
						if ($status_app == 2){$sql_add.=",'1')";}
						else{$sql_add.=")";}
				}
				$sqli[0]=$sql_add;  
				
		}
		//print_r($sqli[0]);
		//die();
		// insert detail
		$z=0;
		for($i=1;$i<=$data['jmlrow'];$i++)
		{
				$apidd_type_app=$status_app.$data['CHK'][$i];
				$z=$z+($i+1);
				// icep, tambah {$data['discount_persen'][$i]}
				$sqli[$i+1]="Insert Into approval_proses_d(apid,kode_brg,satuan,jumlah,
				harga,subtotal,kode_supp,jumlah_app,harga_app,subtotal_app,kode_supp_app,apidd_app_type,is_proccesed
				,apidd_parent,is_capex,app_desc,kode_gk_ruangan,nomorpr_d,status_item,kode_brg_app,
				satuan_app,nomorpr_d_old,discount,discount_app,disc_persen_app)
				values('{$kode_apid}',
				'{$data['kode_brg'][$i]}','{$data['satuan'][$i]}','{$data['jumlah'][$i]}','{$data['harga'][$i]}'
				,'{$data['subtotal'][$i]}','{$data['kode_supp'][$i]}','{$data['jumlah_app'][$i]}','{$data['harga_app'][$i]}'
				,'{$data['subtotal_app'][$i]}','{$data['kode_supp_app'][$i]}','{$apidd_type_app}','t'
				,'{$data['apidd_parent'][$i]}','{$data['is_capex'][$i]}','{$data['app_desc'][$i]}'
				,'{$data['kode_gk_ruangan'][$i]}','{$data['nomorpr_d'][$i]}'
				,'{$data['status_item'][$i]}','{$data['kode_brg_app'][$i]}','{$data['satuan_app'][$i]}'
				,'{$data['nomorpr_d_old'][$i]}','{$data['discount'][$i]}','{$data['discount_app'][$i]}','{$data['discount_persen'][$i]}')";
				
				#echo $sqli[$i+1];
				
				
		}//end for detail
            
            
		for($k=1;$k<=$data['jmlrow'];$k++)
		{   
				if (($status_app == 2) and ($is_draft==false) )
				{
						$z=$z+1;
						$sqli[$z]="Update approval_proses_d set kode_brg_app='{$data['kode_brg_app'][$k]}'
										,harga_app='{$data['harga_app'][$k]}',subtotal_app='{$data['subtotal_app'][$k]}'
														,discount_app='{$data['discount_app'][$k]}'
										,kode_supp_app='{$data['kode_supp_app'][$k]}',app_desc='{$data['app_desc'][$k]}'
										,disc_persen_app='{$data['discount_persen'][$k]}'
										where apidd='{$data['apidd_parent'][$k]}'";
				}
		}   
            
		if ($is_draft==false)
		{
				if ($adapending==false) 
				{
						$sqli[$z+1]="UPDATE spb_gudang_kecil SET status=0 WHERE kode_spbgk='{$data['nomorpr']}'";
						$z=$z+1;
				}
				if ($status_app == 2)
				{ 
					if ($adapending==false)  {
						$sqli[$z+1]="Update approval_proses set is_approve_te=2 where approval_type=1 and nomorpr='{$data['nomorpr']}'";
					}
				}
		}
            
		//var_dump($sqli);
		// $base->array_trans_execute($sqli,true);
            
		$this->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		$base->dbQuery($this->sql_lock);
		$ok = true;
            
		foreach ($sqli as $k=>$v)
		{
			if (!$ok) break;
			$sql = $v;
			if($sql!='')
			$ok = $base->dbquery($sql);
			
		}

		if($base->db->debug==true)
		{
				$base->db->rollbackTrans();
				 die("DEBUG");
		}

		if (!$ok)
		{
			$errmsg = $base->db->errorMsg();
			$tpl = $base->getMessagePage($base->getLang('Error: ').$errmsg);
			$base->db->rollbackTrans();
		}
		else
		{
				//$base->db->rollbackTrans();   
				$base->db->commitTrans();   
		
				echo"<script language='javascript'>location.replace('".$kcfg['url']."index.php?mod=purchasing&cmd=list_outstandingpr&ordertype=approval&aptype=".$apptipe."');</script>";
		}
                
		$this->kcfg['soft_error'] = false;
		$this->tpl = $tpl;
                
	}/*}}}*/
	
	function sub_approval_process_act_oldd($base) /*{{{*/
	{
	       $data=$this->P;
		   
            #$base->db->debug =true;
 
				$apptipe=$this->get_var(aptype);
				
				if ($this->get_var(aptype)==2)
				{$sql="select apid from approval_proses where  apid='{$data['apid_parent']}' and is_done_te='t' ";}
				elseif ($this->get_var(pr)!='yes')
				{$sql="select apid_parent from approval_proses where apid_parent='{$data['apid']}' and is_proccesed_all='t'";}
                else
                {$sql="select apid from approval_proses where 1=2";}//get empty record
			    $rs=$base->dbquery($sql);
                
			    if ($rs->RecordCount()>0 AND $apptipe!=4 ){
				die("<script language='javascript'>alert('Nomor PR Sudah
						DiSetujui');window.location.replace('?mod=purchasing&cmd=list_outstanding&aptype="
						.$data['aptype']."&".MYSID."');</script>");}
                
                $current_edit_pr = $base->dbQuery("SELECT a.modify_time, b.name_real, a.kode_spbgk FROM spb_gudang_kecil a, person b WHERE kode_spbgk='".$data['nomorpr']."' AND a.modify_id=b.pid LIMIT 1");
                
                if($current_edit_pr->fields['kode_spbgk']=='')
                die('<script language="javascript">
							window.alert(\'PR telah dihapus. Proses approval ditolak ! \');										
							window.location.replace(\'?mod=approval_purchasing&cmd=list_outstandingpr&ordertype=approval&aptype='.$apptipe.'&'.MYSID.'\');
					</script>');
                
                if(($this->get_var('last_update_pr')!=$current_edit_pr->fields['modify_time']) AND ($apptipe==1))
                die('<script language="javascript">
							window.alert(\'User '.strtoupper($current_edit_pr->fields['name_real']).' telah melakukan perubahan pada item-item PR. Proses approval harus diulang ! \');										
							window.location.replace(\'?mod=approval_purchasing&cmd=list_outstandingpr&ordertype=approval&aptype='.$apptipe.'&'.MYSID.'\');
					</script>');
                    
			//}
             
			//$tgl=$data['y1'].'-'.$data['m1'].'-'.$data['d1'];
			$tgl = $this->get_var('tgl1').date(' H:i:s');
        	$rs=$base->dbquery("select max(apid) as kode FROM approval_proses");
      		$kode_apid =$rs->fields['kode']+1;
	        //if ($this->get_var(aptype)==1){$status_app = 1;} 
		if ($this->get_var(aptype)==1){$status_app = 4;}//loncat ke 3, yang 1 sama 2 di skip 
	  	if ($this->get_var(aptype)==2){$status_app = 2;}
      		if ($this->get_var(aptype)==3){$status_app = 3;}
		if ($this->get_var(aptype)==4){$status_app = 4;}
         
			if ($data['btnClick']=='draft')
				{
				    if($this->get_var('pr')=='yes')
                        $sql="select * from approval_proses where 1=2"; //get empty record
                    else
					    $sql="select * from approval_proses where apid='{$data['apid']}' and approval_type='{$status_app}'";
					$rs=$base->dbquery($sql);
					if ($rs->RecordCount()>=1)
                        $is_add='0';
					else
                        $is_add='1';
					$is_draft=true;
				}
			elseif($data['btnClick']=='final')
				{
				    if($this->get_var('pr')=='yes')
                        $sql="select * from approval_proses where 1=2"; //get empty record
                    else
					    $sql="select * from approval_proses where apid='{$data['apid']}' and approval_type='{$status_app}'";
					$rs=$base->dbquery($sql);
					if ($rs->RecordCount()>=1)
                        $is_add='0';
					else
                    $is_add='1';
					$is_draft=false;
				}
			
			$adapending=false;
		
			for($i=1;$i<=$data['jmlrow'];$i++)
				{
					if ($data['CHK'][$i]=='b')
						{
							$adapending=true;
							break;
						}
				}
				
				if($is_add=='0')
				{
					$kode_apid=$data['apid'];//$data['apid'];
					$sql_add = "Update approval_proses set approval_date='{$tgl}',keterangan='{$this->get_var('keterangan')}',
					modify_id='{$_SESSION['userdata']->
					pid}',total_pr='{$data['total_pr']}',total_app='{$data['total_app']}',
					total_reject='{$data['total_reject']}',total_pending='{$data['total_pending']}'";
					if ($is_draft==true)
						{
							$sql_add.=",is_proccesed_all='f' ";
							if ($status_app == 2){$sql_add.=",is_approve_te='1' ";}
						}
					else 
						{
								
							if ($adapending==false)			
								{$sql_add.=",is_proccesed_all='t' ";}
							else
								{$sql_add.=",is_proccesed_all='f' ";}
								
							if ($status_app == 2){$sql_add.=",is_approve_te='1' ";}
						}
					$sql_add.= " where apid='{$data['apid']}'";
					$sqli[0]=$sql_add;
					$sqli[1] = "DELETE FROM approval_proses_d WHERE apid='{$data['apid']}'";
				}
				else
				{
					$kode_app = $this->_get_kode_app($base,$this->get_var(aptype));

					$sql_add = "Insert Into approval_proses(apid,nomorpr,approval_date,keterangan,create_id,modify_id,
					total_pr,total_app,approval_type,total_reject,total_pending,is_proccesed_all,str_apid ";
					if ($status_app == 2){$sql_add.=",is_approve_te)";}
					else{$sql_add.=")";}
					
					$sql_add.="values('{$kode_apid}','{$data['nomorpr']}','{$tgl}','{$data['keterangan']}'
								,'{$_SESSION['userdata']->pid}','{$_SESSION['userdata']->
								pid}','{$data['total_pr']}','{$data['total_app']}','{$status_app}',";
					if ($is_draft==true)
						{	$sql_add.="'{$data['total_reject']}','{$data['total_pending']}','f','{$kode_app}' ";
							if ($status_app == 2){$sql_add.=",'1')";}
							else{$sql_add.=")";}
						}
					else
						{	
							
							if ($adapending==false)			
								{$sql_add.="'{$data['total_reject']}','{$data['total_pending']}','t','{$kode_app}'";}
							else
								{$sql_add.="'{$data['total_reject']}','{$data['total_pending']}','f','{$kode_app}'";}
							
		//$sql_add.="'{$data['total_reject']}','{$data['total_pending']}','{$data['apid_parent']}','t','{$kode_app}'";
							if ($status_app == 2){$sql_add.=",'1')";}
							else{$sql_add.=")";}
						}
					$sqli[0]=$sql_add;	
					
				}
				//print_r($sqli[0]);
				//die();
			// insert detail
			     $z=0;
			for($i=1;$i<=$data['jmlrow'];$i++)
				{$apidd_type_app=$status_app.$data['CHK'][$i];
				$z=$z+($i+1);
				// icep, tambah {$data['discount_persen'][$i]}
				$sqli[$i+1]="Insert Into approval_proses_d(apid,kode_brg,satuan,jumlah,
				harga,subtotal,kode_supp,jumlah_app,harga_app,subtotal_app,kode_supp_app,apidd_app_type,is_proccesed
				,apidd_parent,is_capex,app_desc,kode_gk_ruangan,nomorpr_d,status_item,kode_brg_app,
				satuan_app,nomorpr_d_old,discount,discount_app,disc_persen_app)
				values('{$kode_apid}',
				'{$data['kode_brg'][$i]}','{$data['satuan'][$i]}','{$data['jumlah'][$i]}','{$data['harga'][$i]}'
				,'{$data['subtotal'][$i]}','{$data['kode_supp'][$i]}','{$data['jumlah_app'][$i]}','{$data['harga_app'][$i]}'
				,'{$data['subtotal_app'][$i]}','{$data['kode_supp_app'][$i]}','{$apidd_type_app}','t'
				,'{$data['apidd_parent'][$i]}','{$data['is_capex'][$i]}','{$data['app_desc'][$i]}'
				,'{$data['kode_gk_ruangan'][$i]}','{$data['nomorpr_d'][$i]}'
				,'{$data['status_item'][$i]}','{$data['kode_brg_app'][$i]}','{$data['satuan_app'][$i]}'
				,'{$data['nomorpr_d_old'][$i]}','{$data['discount'][$i]}','{$data['discount_app'][$i]}','{$data['discount_persen'][$i]}')";
				
				#echo $sqli[$i+1];
				
				
			}//end for detail
			
            
			for($k=1;$k<=$data['jmlrow'];$k++)
			{	
				if (($status_app == 2) and ($is_draft==false) )
				{
					$z=$z+1;
					$sqli[$z]="Update approval_proses_d set kode_brg_app='{$data['kode_brg_app'][$k]}'
							,harga_app='{$data['harga_app'][$k]}',subtotal_app='{$data['subtotal_app'][$k]}'
					                ,discount_app='{$data['discount_app'][$k]}'
							,kode_supp_app='{$data['kode_supp_app'][$k]}',app_desc='{$data['app_desc'][$k]}'
							,disc_persen_app='{$data['discount_persen'][$k]}'
							where apidd='{$data['apidd_parent'][$k]}'";
				}
			}	
			
			if ($is_draft==false)
			{
                if ($adapending==false)	
                    {
                        $sqli[$z+1]="UPDATE spb_gudang_kecil SET status=0 WHERE kode_spbgk='{$data['nomorpr']}'";
                        $z=$z+1;
                    }
				if ($status_app == 2)
				{ 
				if ($adapending==false)	
				    {$sqli[$z+1]="Update approval_proses set is_approve_te=2 where approval_type=1 and
                                  nomorpr='{$data['nomorpr']}'";}
				}
            }
            
            //var_dump($sqli);
           	
			$this->kcfg['soft_error'] = true;
			$base->db->beginTrans();
            $base->dbQuery($this->sql_lock);
			$ok = true;
            
				foreach ($sqli as $k=>$v)
				{
				  if (!$ok) break;
				  $sql = $v;
                  if($sql!='')
				  $ok = $base->dbquery($sql);
                  
				}
				if (!$ok)
				{
				  $errmsg = $base->db->errorMsg();
				  $tpl = $base->getMessagePage($base->getLang('Error: ').$errmsg);
				  $base->db->rollbackTrans();
				}
				else
				{
                    //$base->db->rollbackTrans();   
				    $base->db->commitTrans();	
				
				    echo"<script language='javascript'>location.replace('".$kcfg['url']."index.php?mod=purchasing&cmd=list_outstandingpr&ordertype=approval&aptype=".$apptipe."');</script>";
				}
                
				$this->kcfg['soft_error'] = false;
				$this->tpl = $tpl;
				
	}/*}}}*/
    
    function sub_approval_process_act_OLD13Agsts2010($base) /*{{{*/
	{
			$data=$this->P;
		
           //$base->db->debug =true;
 
				$apptipe=$this->get_var(aptype);
				
				if ($this->get_var(aptype)==2)
				{$sql="select apid from approval_proses where  apid='{$data['apid_parent']}' and is_done_te='t' ";}
				elseif ($this->get_var(pr)!='yes')
				{$sql="select apid_parent from approval_proses where apid_parent='{$data['apid']}' and is_proccesed_all='t'";}
                else
                {$sql="select apid from approval_proses where 1=2";}//get empty record
			    $rs=$base->dbquery($sql);
			    if ($rs->RecordCount()>0){
				die("<script language='javascript'>alert('Nomor PR Sudah
						DiSetujui');window.location.replace('?mod=purchasing&cmd=list_outstanding&aptype="
						.$data['aptype']."&".MYSID."');</script>");}
			//}
			 
			$tgl=$data['y1'].'-'.$data['m1'].'-'.$data['d1'];
			$rs=$base->dbquery("select max(apid) as kode FROM approval_proses");
      		$kode_apid =$rs->fields['kode']+1;
            if ($this->get_var(aptype)==1){$status_app = 1;} 
		  	if ($this->get_var(aptype)==2){$status_app = 2;}
      		if ($this->get_var(aptype)==3){$status_app = 3;}
			if ($this->get_var(aptype)==4){$status_app = 4;}
         
			if ($data['btndraft']=='Save Draft')
				{
				    if($this->get_var('pr')=='yes')
                        $sql="select * from approval_proses where 1=2"; //get empty record
                    else
					    $sql="select * from approval_proses where apid='{$data['apid']}' and approval_type='{$status_app}'";
					$rs=$base->dbquery($sql);
					if ($rs->RecordCount()>=1){$is_add='0';}
					else{$is_add='1';}
					$is_draft=true;
				}
			elseif($data['btnfinal']=='Process')	
				{	
				    if($this->get_var('pr')=='yes')
                        $sql="select * from approval_proses where 1=2"; //get empty record
                    else
					    $sql="select * from approval_proses where apid='{$data['apid']}' and approval_type='{$status_app}'";
					$rs=$base->dbquery($sql);
					if ($rs->RecordCount()>=1){$is_add='0';}
					else{$is_add='1';}
					$is_draft=false;
				}
			
			$adapending=false;
		
			for($i=1;$i<=$data['jmlrow'];$i++)
				{
					if ($data['CHK'][$i]=='b')
						{
							$adapending=true;
							break;
						}
				}
				
				if($is_add=='0')
						{
							$kode_apid=$data['apid'];//$data['apid'];
							$sql_add = "Update approval_proses set approval_date='{$tgl}',keterangan='{$this->get_var('keterangan')}',
							modify_id='{$_SESSION['userdata']->
							pid}',total_pr='{$data['total_pr']}',total_app='{$data['total_app']}',
							total_reject='{$data['total_reject']}',total_pending='{$data['total_pending']}'";
							if ($is_draft==true)
								{
									$sql_add.=",is_proccesed_all='f' ";
									if ($status_app == 2){$sql_add.=",is_approve_te='1' ";}
								}
							else 
								{
										
									if ($adapending==false)			
										{$sql_add.=",is_proccesed_all='t' ";}
									else
										{$sql_add.=",is_proccesed_all='f' ";}
										
									if ($status_app == 2){$sql_add.=",is_approve_te='1' ";}
								}
							$sql_add.= " where apid='{$data['apid']}'";
							$sqli[0]=$sql_add;
							$sqli[1] = "DELETE FROM approval_proses_d WHERE apid='{$data['apid']}'";
						}
				else
						{
							$kode_app = $this->_get_kode_app($base,$this->get_var(aptype));

							$sql_add = "Insert Into approval_proses(apid,nomorpr,approval_date,keterangan,create_id,modify_id,
							total_pr,total_app,approval_type,total_reject,total_pending,apid_parent,is_proccesed_all,str_apid ";
							if ($status_app == 2){$sql_add.=",is_approve_te)";}
							else{$sql_add.=")";}
							
							$sql_add.="values('{$kode_apid}','{$data['nomorpr']}','{$tgl}','{$data['keterangan']}'
										,'{$_SESSION['userdata']->pid}','{$_SESSION['userdata']->
										pid}','{$data['total_pr']}','{$data['total_app']}','{$status_app}',";
							if ($is_draft==true)
								{	$sql_add.="'{$data['total_reject']}','{$data['total_pending']}',
									'{$data['apid_parent']}','f','{$kode_app}' ";
									if ($status_app == 2){$sql_add.=",'1')";}
									else{$sql_add.=")";}
								}
							else
								{	
									
									if ($adapending==false)			
										{$sql_add.="'{$data['total_reject']}','{$data['total_pending']}',
										'{$data['apid_parent']}','t','{$kode_app}'";}
									else
										{$sql_add.="'{$data['total_reject']}','{$data['total_pending']}',
										'{$data['apid_parent']}','f','{$kode_app}'";}
									
				//$sql_add.="'{$data['total_reject']}','{$data['total_pending']}','{$data['apid_parent']}','t','{$kode_app}'";
									if ($status_app == 2){$sql_add.=",'1')";}
									else{$sql_add.=")";}
								}
							$sqli[0]=$sql_add;	
							
						}
				//print_r($sqli[0]);
				//die();
			// insert detail
			     $z=0;
			for($i=1;$i<=$data['jmlrow'];$i++)
				{$apidd_type_app=$status_app.$data['CHK'][$i];
				$z=$z+($i+1);
				$sqli[$i+1]="Insert Into approval_proses_d(apid,kode_brg,satuan,jumlah,
				harga,subtotal,kode_supp,jumlah_app,harga_app,subtotal_app,kode_supp_app,apidd_app_type,is_proccesed
				,apidd_parent,is_capex,app_desc,kode_gk_ruangan,nomorpr_d,status_item,kode_brg_app,
				satuan_app,nomorpr_d_old,discount,discount_app)
				values('{$kode_apid}',
				'{$data['kode_brg'][$i]}','{$data['satuan'][$i]}','{$data['jumlah'][$i]}','{$data['harga'][$i]}'
				,'{$data['subtotal'][$i]}','{$data['kode_supp'][$i]}','{$data['jumlah_app'][$i]}','{$data['harga_app'][$i]}'
				,'{$data['subtotal_app'][$i]}','{$data['kode_supp_app'][$i]}','{$apidd_type_app}','t'
				,'{$data['apidd_parent'][$i]}','{$data['is_capex'][$i]}','{$data['app_desc'][$i]}'
				,'{$data['kode_gk_ruangan'][$i]}','{$data['nomorpr_d'][$i]}'
				,'{$data['status_item'][$i]}','{$data['kode_brg_app'][$i]}','{$data['satuan_app'][$i]}'
				,'{$data['nomorpr_d_old'][$i]}','{$data['discount'][$i]}','{$data['discount_app'][$i]}')";
				
				#echo $sqli[$i+1];
				
				
			}//end for detail
			
            
			for($k=1;$k<=$data['jmlrow'];$k++)
			{	
				if (($status_app == 2) and ($is_draft==false) )
				{
					$z=$z+1;
					$sqli[$z]="Update approval_proses_d set kode_brg_app='{$data['kode_brg_app'][$k]}'
								,harga_app='{$data['harga_app'][$k]}',subtotal_app='{$data['subtotal_app'][$k]}'
                ,discount_app='{$data['discount_app'][$k]}'
								,kode_supp_app='{$data['kode_supp_app'][$k]}',app_desc='{$data['app_desc'][$k]}'
								where apidd='{$data['apidd_parent'][$k]}'";
				}
			}	
			
			if ($is_draft==false)
			{
                if ($adapending==false)	
                    {
                        $sqli[$z+1]="UPDATE spb_gudang_kecil SET status=0 WHERE kode_spbgk='{$data['nomorpr']}'";
                        $z=$z+1;
                    }
				if ($status_app == 2)
				{ 
				if ($adapending==false)	
				    {$sqli[$z+1]="Update approval_proses set is_approve_te=2 where approval_type=1 and
                                  nomorpr='{$data['nomorpr']}'";}
				}
            }
            
            //var_dump($sqli);
           	
			$this->kcfg['soft_error'] = true;
			$base->db->beginTrans();
			$ok = true;
            
				foreach ($sqli as $k=>$v)
				{
				  if (!$ok) break;
				  $sql = $v;
                  if($sql!='')
				  $ok = $base->dbquery($sql);
                  
				}
				if (!$ok)
				{
				  $errmsg = $base->db->errorMsg();
				  $tpl = $base->getMessagePage($base->getLang('Error: ').$errmsg);
				  $base->db->rollbackTrans();
				}
				else
				{
					//$tpl = &$base->_get_tpl("pharmacy_approval_main.html");
                 //$base->db->rollbackTrans();   
				 $base->db->commitTrans();	
					///$tpl = $base->getMessagePage($base->getLang('Proses Approval Selesai.'));
				  ///$tpl = $base->get_refresh_page($kcfg['url']."index.php?mod=purchasing&cmd=list_outstandingpr&ordertype=approval&aptype=2&" . MYSID);
			      
				  echo"<script language='javascript'>location.replace('".$kcfg['url']."index.php?mod=purchasing&cmd=list_outstandingpr&ordertype=approval&aptype=".$apptipe."');</script>";
				 
				  exit;
				 
				  
				}
                
				$this->kcfg['soft_error'] = false;
				$this->tpl = $tpl;
				
	}/*}}}*/
	
	function _get_kode_app($base,$aptype)/*{{{*/
	{
	    if ($aptype==1){$strkode ='KB'.date('y').date('m');}
		if ($aptype==2){$strkode ='TE'.date('y').date('m');}
		if ($aptype==3){$strkode ='FM'.date('y').date('m');}
		if ($aptype==4){$strkode ='CE'.date('y').date('m');}
		$sql="select max(substr(str_apid,7)) as kode from approval_proses where str_apid like '".$strkode."%'";
		$rs=$base->dbquery($sql);
		if ($rs->EOF){$strkode.='00001';}
        else
           {
		    $No = (is_null($rs->fields['kode']))? 1:($rs->fields['kode'])+1;
             	if ($No < 10){$strkode.='0000'.$No;}
			 				elseif ($No < 100){$strkode.='000'.$No;}
			 				elseif ($No < 1000){$strkode.='00'.$No;}
			 				elseif ($No < 10000){$strkode.='0'.$No;}
			 				else {$strkode.=$No;}
			} 
	  	return $strkode;
	}/*}}}*/
	
  function sub_popup_select_te($base)/*{{{*/
    {
        $tpl = $base->_get_tpl('select_te.html');
        $tpl->defineDynamicBlock(array('row'));
        $sql = "SELECT b.pid, a.tename, c.name_real  
                FROM technical_expert a 
                    LEFT JOIN technical_expert_member b ON b.teid = a.teid
                    LEFT JOIN person c ON c.pid = b.pid
                ORDER BY a.tename";
        /*         
	    $p = new TeraNavbar($base,'row');
        $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
        $rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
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
        */
        $rs = $base->dbquery($sql);
        if ($rs->EOF)
        {
            $tpl->assign('row','');
        }
        $no=1;
        while (!$rs->EOF)
        {
            if($rs->fields['pid']=='' OR $rs->fields['name_real']=='')
                $button = "<input type='button' class='buttons' value='Select' onClick=\"pesan('{$rs->fields['tename']}');\">";
            else
                $button = "<input type='button' class='buttons' value='Select' onClick=\"window.opener.getTE('{$rs->fields['pid']}','{$rs->fields['name_real']}');input_kode();\">";
            
            $tpl->AssignDynamic('row', array(
                'VNO'     => $no++, 
                'VUNIT'   => $rs->fields['tename'],
                'VNAME'   => $rs->fields['name_real'],
                'VPID'    => $rs->fields['pid'],
                'VBUTTON' => $button
        ));
            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
        }
 
        $this->tpl = $tpl;
    }
    
  function sub_popup_select_supp_approval($base)/*{{{*/
  {
    //$base->db->debug=true;
	$tpl = $base->_get_tpl('select_supp_approval.html');
	$tpl->defineDynamicBlock(array('row'));	
	$key      = $this->get_var('key');
    $nama_brg = $this->get_var('nama_brg');
    $kode_brg = $this->get_var('kode_brg');
    $ind      = $this->get_var('i');
    
    $addsql ="";
	if($key!='') 
        // $addsql = " WHERE LOWER(e.nama_supp) LIKE LOWER('%{$key}%')";
        $addsql = " AND LOWER(e.nama_supp) LIKE LOWER('%{$key}%')";
    
    $sql = "SELECT *, COALESCE(harga_default,harga_beli) AS harga_item, e.kode_supp As kodesupp FROM mst_supplier e LEFT JOIN
            (
            SELECT DISTINCT ON (c.kode_brg,c.coid) 
                c.kode_brg, c.coid, d.kode_satuan, d.harga_beli
                ,((c.debet+c.other_value)/(COALESCE(c.vol*e.isikecil,1))) AS harga_grn
                , (((c.other_value/(COALESCE(c.vol*e.isikecil,1)))/(((CASE WHEN c.debet+c.other_value = 0 THEN 1 ELSE c.debet+c.other_value END)/COALESCE(c.vol*e.isikecil,1)))*100)) AS disc
                , (c.other_value/(COALESCE(c.vol*e.isikecil,1))) AS diskon
                , (c.debet/COALESCE(c.vol*e.isikecil,1)) AS after_disc, bbb.tgl
            FROM gl_transdetail c,mst_barang d, barang_satuan e,                
                (SELECT MAX(DATE(bb.trans_date)) AS tgl, bb.kode_brg, bb.coid
                 FROM gl_transdetail bb 
                 WHERE bb.gttid=5 GROUP BY bb.coid,bb.kode_brg) bbb
            WHERE DATE(c.trans_date)=bbb.tgl AND c.coid=bbb.coid AND c.kode_brg=bbb.kode_brg AND bbb.kode_brg='{$kode_brg}'
                 AND c.gttid=5 AND c.kode_brg IS NOT NULL AND c.kode_satuan IS NOT NULL AND c.kode_gk IS NOT NULL AND c.reff_date IS NOT NULL
                 AND c.kode_brg=d.kode_brg AND d.kode_brg=e.kode_brg AND c.kode_satuan=e.kode_satuan   
                 AND c.vol > 0             
            ) f ON (e.coid=f.coid)
            LEFT JOIN 
            (SELECT kode_supp, kode_brg, harga AS harga_default, disc_persen AS disc_default FROM obatsupplier) g ON(TRIM(g.kode_supp)=TRIM(e.kode_supp) AND g.kode_brg='{$kode_brg}')
            WHERE e.is_aktif IS TRUE {$addsql}              
            --ORDER BY tgl, e.nama_supp
	    ORDER BY harga_grn 
	";      
                   
	#$rs = $base->dbQuery($sql);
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
	if ($rs->EOF) 
        $tpl->assign('row',"<tr><td colspan='7'>".$base->getLang('Data tidak ditemukan')."</td></tr>");
	else 
    {
        //$discpersen = ($rs->fields['diskon']/$rs->fields['harga_dasar'])*100;
		while(!$rs->EOF)
		{
			$coa_name = $base->dbGetOne("SELECT coaname FROM gl_coa where coaid=".$rs->fields['coaid_ap']);
			$tpl->assignDynamic('row',array(
					'VTGL_GRN'	  => ($rs->fields['tgl']=='')?'':date('d-M-Y',strtotime($rs->fields['tgl'])),
					'SUP'	      => $rs->fields['nama_supp'],
					'COA'         => '<br><p1 style="color:red"> [ '.$coa_name.' ] </p1>',
					'VHARGA_VIEW' => number_format($rs->fields['harga_default'],2,',','.'),
					'VHARGA'      => $rs->fields['harga_default'],
                    'VDISC'       => number_format($rs->fields['disc_default'],2,',','.')*1,
                    'VDISCS'      => ($rs->fields['disc_default']=='')?'0':$rs->fields['disc_default'],
                    'VHARGA_GRN'  => number_format($rs->fields['harga_grn'],2,',','.')*1,
                    'VHARGA_USED' => ($rs->fields['harga_grn']=='')?$rs->fields['harga_default']:$rs->fields['harga_grn'],
					'HD'	      => $rs->fields['harga_dasar'],
					'KSUP'	      => trim($rs->fields['kodesupp']),
                    'VDISKON_GRN' => number_format($rs->fields['diskon'],2,',','.')*1,
                    'VAFTER_DISC' => number_format($rs->fields['after_disc'],2,',','.')*1,
                    'VDISC_GRN'   => ($rs->fields['disc']=='')?'0':number_format($rs->fields['disc'],2,'.',',')*1,
					'VIND'	      => $ind,
				));
  
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
    }
    
    $tpl->assign(array(
            'VKODE_ITEM'     => $kode_brg,
            'VITEM'          => $base->dbGetOne("SELECT nama_brg FROM mst_barang WHERE kode_brg='{$kode_brg}'"),
            'Cari Supplier'  => $base->getLang('Cari Supplier'),
            'Nama Supplier'  => $base->getLang('Nama Supplier'),
            'Kode Item'	     => $base->getLang('Kode Item'),
            'Nama Item'	     => $base->getLang('Nama Item'),
            'Tgl GRN'	     => $base->getLang('Tgl GRN'),
            'Kode GRN'	     => $base->getLang('Kode GRN'),
            'Nama Supplier'	 => $base->getLang('Nama Supplier'),
            'Harga'	         => $base->getLang('Harga'),
            'Diskon'	     => $base->getLang('Diskon'),
            'Setelah Diskon' => $base->getLang('Setelah Diskon'),
            'Action'         => $base->getLang('Action'),
            'Tutup'          => $base->getLang('Tutup')   
    ));
      
	$this->tpl = $tpl;
  }/*}}}*/

function sub_popup_select_item_approval($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('select_mst_barang_approval.html');
    $tpl->defineDynamicBlock(array('row'));
	$ind=$this->get_var('i');
	
	$tpl->assign('VII',$ind);
		//$base->db->debug = true;
		$keyw = strtoupper($this->get_var('keyw',''));
		$sql = "SELECT * FROM (SELECT kode_brg,nama_brg,kode_satuan,get_satuan(kode_brg) AS allsatuan,harga_beli,harga_dasar   
					FROM 	mst_barang 
					WHERE 	kode_brg LIKE '%%{$keyw}%%' OR UPPER(nama_brg) LIKE '%%{$keyw}%%' 
					ORDER BY kode_brg 
					LIMIT 	300) x ";
	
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

    if ($rs->EOF)
    {
      $tpl->assign('row','');
    }
	$k=1;
    while (!$rs->EOF)
    {
			//---
			$sql_sat = "SELECT b.kode_satuan,b.satuan FROM barang_satuan a,mst_satuan b WHERE a.kode_satuan=b.kode_satuan AND a.kode_brg='{$rs->fields['kode_brg']}'";
			$rs_sat = $base->dbquery($sql_sat);
			/*
			$sats = '';
			while (!$rs_sat->EOF)
			{
				$sats .= ",'{$rs_sat->fields['kode_satuan']}','{$rs_sat->fields['satuan']}'";
				$rs_sat->moveNext();
			}
			//---
			$nm_brg = $rs->fields['nama_brg'];
      		$allsat = $rs->fields['allsatuan'];
      		$psat = ",'".str_replace(" ","','",trim($allsat))."'";

			  if ($psat == ",''")
			  {
				$psat = ",'{$rs->fields['kode_satuan']}'";
				$allsat = trim($rs->fields['kode_satuan']);
			  }
      
		  if(($rs->RecordCount()==1)&&($this->get_var('auto')=='t'))
		  {
			$kode="'{$rs->fields['kode_brg']}' {$sats},'".htmlentities($nm_brg)."'";
			$script="<script language=\"JavaScript\">";
			$script.="window.opener.list_cbsatuan(".$ind.");";
			$script.="window.close();";
			$script.="</script>";
			die($script);
		  }
		  */

		  $tpl->AssignDynamic('row', array(
			'VKODEBRG' 	=> $rs->fields['kode_brg'],
			'VKODEASLI' => $rs->fields['kode_brg'],
			'VHARGA'	=> ($rs->fields['harga_beli']==0)?$rs->fields['harga_dasar']:$rs->fields['harga_beli'],
			'VNAMABRG' 	=>$rs->fields['nama_brg'] ,
			'VKODEBRGASLI' 	=> $rs->fields['kode_brg'],
			'VKODE' 	=> $rs->fields['kode_brg'],
			//'VKODES'	=> 'BEBEL',//"'{$rs->fields['kode_brg']}' {$sats},'".htmlentities($nm_brg)."'",
			//paste_barang('{VKODEBRG}','{VKODEBRGASLI}','{VNAMABRG}',{VHARGA},{VI})
			'VKODES'=> "'".$ind."',"."'{$rs->fields['kode_brg']}' {$sats},'".htmlentities($nm_brg)."'".",'{$rs->fields['kode_brg']}','{$rs->fields['harga_beli']}'",
			'VITEM' 	=> $rs->fields['nama_brg'] ,
			//'VSAT'  	=> $allsat,
			'VSAT'		=> $rs_sat->getMenu2('satuan_app['.$k++.']',$rs->fields['kode_satuan'],false,false,0,'class="textbox"'),
			'VKODESAT'	=> trim($rs->fields['kode_satuan']),
			//'VKONVERSI'	=> $base->dbGetOne("select isi_kecil from barang_satuan where kode_brg='{$rs->fields['kode_brg']}' and kode_satuan='{$rs->fields['kode_satuan']}'"),
			'VI'		=> $ind,
		  ));
		  $tpl->parseConcatDynamic('row');
		  $rs->moveNext();
    }

    $this->tpl = $tpl;
  }/*}}}*/

///// dari sini ke bawah ada di medical_depot.inc.php

function sub_popup_select_item_for_po($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('select_barang_for_po.html');
    $tpl->defineDynamicBlock(array('row'));
	$ind=$this->get_var('i');
	$kode_supp_app=$this->get_var('kode_supp');
	$urgent=$this->get_var('urgent');
	$reguler=$this->get_var('reguler');	
	$sqp = "select nama_supp, kode_supp from mst_supplier order by nama_supp";
	$rp = $base->dbQuery($sqp);
	
	
	$tpl->assign(array(
		'SID'	=> MYSID,
		'VSUPP'	=>$rp->getMenu2('kode_supp', $this->get_var('kode_supp',trim($ri->fields['kode_supp'])),true,false,0,'class="textbox"'),
	));
		//$base->db->debug = true;
		$keyw = strtoupper($this->get_var('keyw',''));
		$sql = " SELECT a.kode_brg,a.nama_brg,b.satuan as kode_satuan,
				a.harga_beli,a.harga_dasar,b.jumlah,b.jumlah_app,b.jumlah_order_po,c.nomorpr,b.apidd,b.kode_supp FROM mst_barang a,approval_proses_d b,approval_proses c
				where a.kode_brg=b.kode_brg and b.apid=c.apid and b.jumlah_app>jumlah_order_po and b.apidd_app_type='4a'  ";
		if ($urgent!='' and $reguler!=''){ $sql.=" and (status_item=1 or status_item=2) ";
			$vcu='checked="checked"';
			$vcr='checked="checked"';}
		elseif ($urgent!=''){$sql.=" and status_item=1";$vcu='checked="checked"';}
		elseif ($reguler!=''){$sql.=" and status_item=2";$vcr='checked="checked"';}
		$sql.="	and b.is_proccesed='t' and UPPER(a.nama_brg) LIKE '%%{$keyw}%%' and trim(kode_supp_app) like '%%{$kode_supp_app}%%' 
			ORDER BY b.kode_supp_app,kode_brg,nomorpr";
		$tpl->assign(array(
			'VCU'=>$vcu,
			'VCR'=>$vcr,
		));
			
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

    if ($rs->EOF)
    {
      $tpl->assign('row','');
    }
	$i=0;
    while (!$rs->EOF)
    {
		  $nm_brg = $rs->fields['nama_brg'];
		  $tpl->AssignDynamic('row', array(
			'VKODEBRG' 	=> $rs->fields['kode_brg'],
			'VKODEASLI' => $rs->fields['kode_brg'],
			'VHARGA'	=> ($rs->fields['harga_beli']==0)?$rs->fields['harga_dasar']:$rs->fields['harga_beli'],
			'VNAMABRG' 	=> $nm_brg ,
			'VKODEBRGASLI' 	=> $rs->fields['kode_brg'],
			'VKODE' 	=> $rs->fields['kode_brg'],
			'VKODES'	=> "'{$rs->fields['kode_brg']}' {$sats},'".htmlentities($nm_brg)."'",
			'VITEM' 	=> $nm_brg ,
			'VSAT'  	=> $rs->fields['kode_satuan'],
			'VQTY'  	=> $rs->fields['jumlah_app']-$rs->fields['jumlah_order_po'],
			'VNO'		=> $i++,
			'VNOPR'		=> $rs->fields['nomorpr'],
			'VHARGA'	=> ($rs->fields['harga_beli']==0)?$rs->fields['harga_dasar']:$rs->fields['harga_beli'],
			'VAPIDD'	=> $rs->fields['apidd'],
			'VSUPPNAME'	=> $base->dbGetOne("select nama_supp from mst_supplier where kode_supp='{$rs->fields['kode_supp_app']}'"),
		  ));
		  $tpl->parseConcatDynamic('row');
		  $rs->moveNext();
    }

    $this->tpl = $tpl;
  }/*}}}*/

function sub_create_po($base)
  {  	
  	
	
	$tpl = $base->_get_tpl('pharmacy_depot_pengadaan_edit.html');
	$tpl->defineDynamicBlock('row');
	$dp=new Dateparse;
	$kode_brg=$this->get_var(kode_brg);
	$jml=$this->get_var(jml);
	$jml_order=$this->get_var(jml_order);
	$kode_sat=$this->get_var(kodesat);
	$kode_brg_asli=$this->get_var(kode_brg_asli);
	$nama_brg=$this->get_var(nama_brg);
	
	$_SESSION['frmmain']=$this->P;
	if ($this->get_var(status)=='add')
		{
			$_SESSION['barangpo'][$kode_brg]['kode_brg']=$kode_brg;
			$_SESSION['barangpo'][$kode_brg]['kode_brg_asli']=$kode_brg_asli;
			$_SESSION['barangpo'][$kode_brg]['nama_brg']=$nama_brg;
			$_SESSION['barangpo'][$kode_brg]['jml']=$jml;
			$_SESSION['barangpo'][$kode_brg]['jml_order']=$jml_order;
			$_SESSION['barangpo'][$kode_brg]['kodesat']=$kode_sat;
			$_SESSION['barangpo'][$kode_brg]['harga']=$this->get_var(harga);
			$_SESSION['barangpo'][$kode_brg]['apidd']=$this->get_var(apidd);
		}	
	else
	{
		//print_r($kode_brg);
		unset($_SESSION['barangpo'][$kode_brg]);
	}
	
	
	$i=1; $totalnya=0;
	$xx='f';
	foreach($_SESSION['barangpo'] as $k => $v)
		{
		 if (is_array($_SESSION['barangpo'][$k]))  
				{
				
					foreach($_SESSION['barangpo'][$k] as $kk => $vv)
						{
						$xx='t';
						$tpl->assignDynamic('row', array(
							'VNORM'		=>$i,
							'VKODEASLI'	=>$_SESSION['barangpo'][$k]['kode_brg_asli'],
							'VITEM'	=>$_SESSION['barangpo'][$k]['nama_brg'],
							'VKODE'	=>$_SESSION['barangpo'][$k]['kode_brg'],
							'VKSAT'	=>$_SESSION['barangpo'][$k]['kodesat'],
							'VBYK'	=>$_SESSION['barangpo'][$k]['jml_order'],
							'VHARGA'	=>$_SESSION['barangpo'][$k]['harga'],
							'VSUBTOT'	=>$_SESSION['barangpo'][$k]['harga']*$_SESSION['barangpo'][$k]['jml_order'],
							'VREMOVE'=>'<input type="button" name="removeitem" value="remove" class="buttons" onclick="remove_item('."'".$_SESSION['barangpo'][$k]['kode_brg']."'".');">',
							'VAPIDD'	=>$_SESSION['barangpo'][$k]['apidd'],
							));
						
						}
						$totalnya=$totalnya+$_SESSION['barangpo'][$k]['harga']*$_SESSION['barangpo'][$k]['jml_order']	;
						$i++;
						$tpl->parseConcatDynamic('row');
				}	
		}
	if($xx=='f'){$tpl->assign('row','');}
	$header = 'Add';

	$sqp = "select nama_supp, kode_supp from mst_supplier order by nama_supp";
	$rp = $base->dbQuery($sqp);
	
	$tgl = explode(' ',$ri->fields['tgl_spbgb']);
	$tgl = explode('-',$tgl[0]);
	$dd = ($tgl[2]=='')?date('d'):$tgl[2];
	$mm = ($tgl[1]=='')?date('m'):$tgl[1];
	$yy = ($tgl[0]=='')?date('Y'):$tgl[0];
    $d = $this->get_var('d',$dd);
    $m = $this->get_var('m',$mm);
    $y = $this->get_var('y',$yy);
    $optd  = $dp->get_combo_option_date($d);
    $optm  = $dp->get_combo_option_month($m);
    $opty  = $dp->get_combo_option_year($y,date('Y')-1,date('Y')+1);	
	$i=$i-1;
	$tpl->assign(array(
		'LIST'		=>	$header."&nbsp;".''.$base->getLang('Pengadaan').'',
		'TGL_PO'	=>	$base->getLang('Tanggal PO'),
		'RUANG'		=>	$base->getLang('Ruangan'),
		'SUPP'		=>	'Supplier',
		'VSUPP'		=>	$rp->getMenu2('kode_supp', $this->get_var('kode_supp',trim($ri->fields['kode_supp'])),true,false,0,'class="textbox"'),
		'KET'		=>	$base->getLang('Keterangan'),
		'VKET'		=>	$this->get_var('keterangan',$ri->fields['keterangan']),
		'Kode_Item'	=>$base->getLang('Kode Item'),
		'Nama_Item'=>$base->getLang('Nama Item'),
		'Jml.Pesan_Ruangan'=>$base->getLang('Jml.Pesan'),
		'Kode_Satuan'=>$base->getLang('Kode Satuan'),
		'Jml.Pesan'=>$base->getLang('Jml.Pesan'),
		'Pesan Item'=>$base->getLang('Pesan Item'),
		'Harga'=>$base->getLang('Harga'),
		'Sub_Total'=>$base->getLang('Sub Total'),
		'NONE'		=>	$none,
		'D'         =>  $optd,
      	'M'         =>  $optm,
      	'Y'         =>  $opty,
		'SID'		=>	MYSID,
		'VROW'		=>	$i,
		'VTOTAL'	=>$totalnya,
		'Create_PO'=>'<input type="submit" name="btnpesan" value=" Create PO " class="buttons" {VDIS}  />',
		'POID'		=>$this->P['po_id'],
		'KODEPO'	=>$this->P['kodepo'],

	));	

	$this->tpl = $tpl;
  }	

	//------------------------------------------------
	
function sub_popup_item_approval_info($base)/*{{{*/
{
	$tpl = $base->_get_tpl('purchase_approval_item_info.html');
	$tpl->defineDynamicBlock(array('row'));	
	//$base->db->debug=true;
    
    $kode_brg = $this->get_var('kode_brg');
    $nama_brg = $this->get_var('nama_brg');
	$ind      = $this->get_var('i');

    $sql = "SELECT
                aa.kode_brg, ee.otoritas_d AS gudang, MAX(dd.stok_min) AS stok_min,
                SUM(aa.vol*bb.isikecil) AS stok,
                SUM(CASE WHEN date(aa.reff_date) <= date(now()) THEN (aa.vol*bb.isikecil) ELSE 0 END) AS volume_expired,
                SUM(CASE WHEN date(aa.reff_date) <= date(now()) THEN 0 ELSE (aa.vol*bb.isikecil) END) AS volume_sisa 
            FROM gl_transdetail aa
            INNER JOIN barang_satuan bb ON (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan)
            INNER JOIN mst_barang cc ON (aa.kode_brg=cc.kode_brg)
            INNER JOIN mst_kel_brg ff ON (ff.kel_brg=cc.kel_brg AND ff.coa_inv=aa.coaid)
            INNER JOIN mst_otoritas_d ee ON (aa.kode_gk=ee.kode_otoritas_d)
            LEFT JOIN mst_setup_minimal dd ON(aa.kode_brg=dd.kode_brg AND aa.kode_gk=dd.kode_gk)
            WHERE aa.kode_brg='{$kode_brg}'
                AND aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL 
                AND aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL
                AND aa.gttid IS NOT NULL
            GROUP BY aa.kode_brg, aa.kode_gk, ee.otoritas_d
            ORDER BY ee.otoritas_d";
                
    $rs = $base->dbQuery($sql);
    
	$tpl->assign(array(
		'ITEM'		      => $base->dbGetOne("SELECT nama_brg FROM mst_barang WHERE kode_brg='$kode_brg'"),
		'ITEM_CODE'	      => $kode_brg,
        'VUOM'            => $base->dbGetOne("SELECT kode_satuan FROM mst_barang WHERE kode_brg='$kode_brg'"),
		'Gudang'	      => $base->getLang('Gudang'),
		'Available Stock' => $base->getLang('Available Stock'),
        'Expired'	      => $base->getLang('Expired'),
        'Minimum Stock'   => $base->getLang('minimum Stock'),
        'Total Stock'     => $base->getLang('Total Stock'),
        'Tutup'           => $base->getLang('Tutup')  
	));	
    
    if($rs->EOF)
        $tpl->assign('row','');
    
    $tot1 = $tot2 = $tot3 =0;
    while(!$rs->EOF)
    {
        $tpl->AssignDynamic('row', array(
                'VGUDANG' => $rs->fields['gudang'],
                'VSTOCK'  => $rs->fields['stok'],
                'VMIN'    => ($rs->fields['stok_min']=='')?'0':$rs->fields['stok_min'],
                'VEXPIRED'=> $rs->fields['volume_expired'],
                'VSISA'   => $rs->fields['volume_sisa']   
            ));
        
        $tot1 = $tot1 + $rs->fields['stok'];
        $tot2 = $tot2 + $rs->fields['volume_expired'];
        $tot3 = $tot3 + $rs->fields['volume_sisa'];   
        $tpl->parseConcatDynamic('row');
        $rs->moveNext();    
    }
    
    $tpl->assign(array(
            'VTOT1' => $tot1,
            'VTOT2' => $tot2,
            'VTOT3' => $tot3   
        ));
    
	$this->tpl = $tpl;
}/*}}}*/
	
	//-----------------------------------------------

	/*=====================END AKIM======================*/
}

?>
<?php
/**
 * @author sarkem (yayasunarya@gmail.com)
 * approval proses
 * 
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class purchasing extends Modules
{
  var $tpl = "";
  var $modname = "Purchasing";
  var $page_msg = "";
    var $sql_lock ="SELECT * FROM global_setup a WHERE a.setup_group='lock' AND a.setup_name='Approval' FOR UPDATE";

  //parameter 'base' is a caller class that extends base class
  function purchasing(&$base,$submenu="")/*{{{*/
  {
      if (!defined("BASE_LOADED")) die("purchasing: base class not loaded");
        //run parent's constructor
        $this->Modules();
      if (method_exists($this,"sub_$submenu"))
        {   $func = "sub_$submenu";
          $this->$func($base);
      }
      else htmldie("purchasing: no submenu '$submenu' function");
      return $this;
  }/*}}}*/

  function sub_view_flow($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('module_flow.html');
    $tpl->assign('IMG', 'purchasing');
        $this->info_rs($base,$tpl);
    $this->tpl =& $tpl;
  }/*}}}*/

  /** Top menu purchasing_menu module **/
  function sub_purchasing_menu($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("top_menu.html");
    $tpl->defineDynamicBlock('lst');
    $menus = array(
        $base->getLang('Order') => array('pesanan.png', array(
          $base->getLang('Permintaan Pembelian Obat/Alkes') => '?mod=farmasi_purchasing&cmd=list_pr&is_log=f',
          $base->getLang('Permintaan Pembelian Logistik') => '?mod=farmasi_purchasing&cmd=list_pr&is_log=t',
          $base->getLang('Surat Pesanan Obat/Alkes') => '?mod=farmasi_purchasing&cmd=list_po&is_log=f&is_lab=f',
          $base->getLang('Surat Pesanan Logistik') => '?mod=farmasi_purchasing&cmd=list_po&is_log=t&is_lab=f',
          // $base->getLang('Surat Pesanan Laboratorium') => '?mod=farmasi_purchasing&cmd=list_po&is_log=f&is_lab=t',
          $base->getLang('Surat Pesanan Jasa/Perintah kerja') => '?mod=farmasi_purchasing&cmd=po_jasa_spk&'.MYSID,
          )),
        $base->getLang('Approval') => array('approval.png', array(
          //$base->getLang('Approval Pharmacy')     => '?mod=approval_purchasing&cmd=list_approval_request&aptype=1&' . MYSID,  
          //$base->getLang('Purchasing Manager')     => '?mod=approval_purchasing&cmd=list_outstandingpr&ordertype=approval&aptype=1&' . MYSID,
          //$base->getLang('Approval Non-Pharmacy') => '?mod=approval_purchasing&cmd=approve_non',
      //$base->getLang('Approval Non-Pharmacy') => array('asas',array('sdfds'=>'dfsdsf')),
          //$base->getLang('Technical Expert')    => '?mod=approval_purchasing&cmd=list_outstandingpr&ordertype=approval&aptype=2&' . MYSID,
          //$base->getLang('Finance Manager')     => '?mod=approval_purchasing&cmd=list_outstandingpr&ordertype=approval&aptype=3&' . MYSID,
      //$base->getLang('C E O')             => '?mod=approval_purchasing&cmd=list_outstandingpr&ordertype=approval&aptype=4&' . MYSID,

          #$base->getLang('Kepala Gudang / Kepala Logistik') => '?mod=approval_purchasing&cmd=list_outstandingpr&ordertype=approval&aptype=1&' . MYSID,// rename icep 240414
          #$base->getLang('Kepala Instalasi') => '?mod=approval_purchasing&cmd=list_outstandingpr&ordertype=approval&aptype=4&' . MYSID,// rename icep 240414
          $base->getLang('Pengadaan') => '?mod=approval_purchasing&cmd=list_outstandingpr&ordertype=approval&aptype=1&' . MYSID,
          $base->getLang('Pelayanan') => '?mod=approval_purchasing&cmd=list_outstandingpr&ordertype=approval&aptype=4&' . MYSID,
          $base->getLang('Keuangan') => '?mod=approval_purchasing&cmd=list_outstandingpr&ordertype=approval&aptype=5&' . MYSID,
          $base->getLang('Operasional') => '?mod=approval_purchasing&cmd=list_outstandingpr&ordertype=approval&aptype=6&' . MYSID,
         )),
        $base->getLang('Laporan') => array('laporan.png', array(
          //$base->getLang('Faktur Farmasi Jauh Tempo') => '?mod=farmasi_report_stat&cmd=jatuh_tempo&'.MYSID,
          //$base->getLang('Daftar Persetujuan Mutasi Barang') => '?mod=approval_report&'.MYSID,
    $base->getLang('Daftar Persetujuan PP') => '?mod=approval_report&'.MYSID, 
          $base->getLang('Daftar Mutasi PP') => '?mod=movement_pr_report&'.MYSID,
          //$base->getLang('Laporan Surat Pesanan Yang Ditunda') => '?mod=report_cancel_po&'.MYSID,
  $base->getLang('Daftar SP Yang Dibatalkan') => '?mod=report_cancel_po&'.MYSID,  
  $base->getLang('Daftar Tanda Terima Barang') => '?mod=list_ttb&from=purchas&'.MYSID,
    $base->getLang('Status Permintaan Pembelian') => '?mod=farmasi_purchasing&cmd=report_outstanding_pr&'.MYSID,
          $base->getLang('Laporan SP Turunan') => '?mod=farmasi_purchasing&cmd=report_sp_turunan&'.MYSID,  
          $base->getLang('Laporan Lead Time PR') => '?mod=farmasi_purchasing&cmd=report_lead_time_pr&'.MYSID,  
  )),
          );
  $mod = $this->get_var('mod');
    $this->set_topmenu($menus,$tpl);

    $this->tpl =& $tpl;
  }/*}}}*/

  /** controller, sub command dari module ini dari param 'cmd',
   *  dibuat spy file xml tdk trlalu banyak*/
  function sub_controller($base)/*{{{*/
  { $submenu = $this->get_var('cmd');
    if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
      { $func = "sub_$submenu";$this->$func($base);}
    else return $this->sub_view_flow($base);
  }/*}}}*/


function sub_purchasing_submenu($base) /*{{{*/
    {/*
        $tpl = &$base->_get_tpl("top_menu_sub2.html");
        $tpl->defineDynamicBlock('lst');
    $tpl->Assign('SUBMODULENAME',$base->getLang(' '));
      $menus = array(
              $base->getLang('View Outstanding Approval PR')=> '?mod=purchasing&cmd=list_outstandingpr&ordertype=approval&aptype='.$this->get_var(aptype).'&' . MYSID,
              $base->getLang('List Of PR')=> '?mod=purchasing&cmd=list_outstandingpr&ordertype=pr&aptype='.$this->get_var(aptype).'&' .MYSID,
          );
      foreach ($menus as $k=>$v) {
              $tpl->assignDynamic('lst',array(
                    'AHREF' => $v,
                    'TITLE' => $k
                  ));
                $tpl->parseConcatDynamic('lst');
            }
        $this->tpl = $tpl;*/
    }/*}}}*/
  
function sub_list_outstandingpr_OLD23112010($base) /*{{{*/
    {
        $tpl = &$base->_get_tpl("pharmacy_approval_main.html");
      
        $tgl1 = $this->get_var('tgl1');
        $tgl2 = $this->get_var('tgl2');
        
    $ordertype = $this->get_var('ordertype');
    //echo('ordernya:'.$ordertype);
    if ($ordertype=='approval')
        {
            $vcapp='Checked="Checked"';
            $vcpr='';$is_app='t';$ordtype='';
            $none='none';
        }
    else
        {
            $vcapp='';
            $vcpr='Checked="Checked"';
            $is_app='f';$ordtype='pr';
            $none='';
        } 
        if ($this->get_var(aptype)==1){$judul='Purchasing Manager Approval Form';}
    if ($this->get_var(aptype)==2){$judul='Technical Expert Approval Form';}
    if ($this->get_var(aptype)==3){$judul='Finance Manager Approval Form';}
    if ($this->get_var(aptype)==4){$judul='C E O Approval Form';}
        
    $tpl->assign(array(
      'JUDUL_APPROVAL'=>$base->getlang($judul),
      'PERIODE'   =>$base->getlang('Periode'), 
      'CONFIRM'   =>$base->getlang('Confirmed'), 
      'LIST'      =>$base->getlang('List Detail'), 
      'CLOSED'    =>$base->getlang('Closed'), 
      'APPROVED'    =>$base->getlang('Approved'), 
      'PENDING'   =>$base->getlang('Pending'), 
      'REJECTED'    =>$base->getlang('Rejected'), 
            'tgl1'          =>$tgl1,
            'tgl2'          =>$tgl2,
      'SID'     =>MYSID,
      'VAPTYPE'   =>$this->get_var('aptype'),
      'VCAPP'     =>$vcapp,
      'VCPR'      =>$vcpr,  
      'NONE'      =>$none,
      'VORDERTYPE'  =>$ordtype,
      'VNAMA'     =>$this->get_var('keysearch'),
            'CEKLIST'       =>($this->get_var('viewAll')=='yes')?"checked='checked'":"",    
      ));
      $viewAll = $this->get_var('viewAll');
            $btnview = trim($this->get_var('view'));
            $tpl->assign('VLISTDOWNLINER',$this->sub_approval_list_downliner($base,$tgl1,$tgl2,$this->get_var(aptype),$is_app,$viewAll,$btnview,
             strtolower($this->get_var(keysearch))),'template');
      $apid=($this->get_var(apid)=='')?-1:$this->get_var(apid);
      $apid_parent=($this->get_var(apid_parent)=='')?-1:$this->get_var(apid_parent);

      if($this->get_var('detailItem')=='')
                $tpl->assign('VDETAILBARANG','');
      else 
                $tpl->assign('VDETAILBARANG',$this->sub_approval_detail_barang($base,$apid,$this->get_var('pr'),$this->get_var(aptype),$apid_parent,$is_app,$this->get_var('nomorpr')),'template');

      //$tpl->assign('DESC',$this->sub_approval_list_downliner_detail($base,$apid,$this->get_var(aptype)),'template');
        $this->tpl = $tpl;
    }/*}}}*/
  
  function sub_approval_list_downliner_OLD23112010($base,$tgl1,$tgl2,$aptype=0,$is_app,$viewAll,$btnview,$keysearch) /*{{{*/
    {
        #$base->db->debug = true;
        $tpl = &$base->_get_tpl("pharmacy_approval_downliner.html");
    $tpl->defineDynamicBlock(array('row'));
    $dp = new DateParse;

    if($tgl1!='')
            $tgl1 = date('Y-m-d',strtotime($tgl1));

        if($tgl2!='')
            $tgl2 = date('Y-m-d',strtotime($tgl2));
  
        //------------------------START---------------------------------->
        
        //jika PM
        $addsqlPM  ='';
        $sqlJoinPM ='';
        if ($btnview=='View' AND $aptype=='1')
        {
            if ($keysearch != '')
            {
                $addsqlPM .= " AND (LOWER(a.keterangan) LIKE lower('%".$keysearch."%') OR LOWER(a.kode_spbgk) LIKE LOWER('%".$keysearch."%'))";
            }
            if ($tgl1 != '' && $tgl2 != '')
            {
                $addsqlPM .= " AND DATE(a.tgl_spbgk) BETWEEN '$tgl1' AND '$tgl2'";
            }
            elseif ($tgl1 != '')
            {
                $addsqlPM .= " AND DATE(a.tgl_spbgk) = '$tgl1'";
            }
            if ($viewAll=='yes')//tampilkan semua data baik yg telah done, proses maupun not proses
            {
                $addsqlPM .= "";
                $sqlJoinPM = "AND d.approval_type ='1'";
            }
            else //tampilkan data PR yang belum dproses dan sedang diproses pada PM
            {
                $addsqlPM .= " AND a.status ='1'";
                $sqlJoinPM = "AND d.approval_type ='1' AND is_proccesed_all ='f'";
            }
        }
        else //jika tombol view tidak diklik, tampilkan data PR yang belum dproses dan sedang diproses pada PM 
        {
            $addsqlPM .= " AND a.status ='1'";
            $sqlJoinPM = "AND d.approval_type ='1' AND d.is_proccesed_all ='f'";
        }
        
        //jika FM
        $addsqlFM  ='';
        $sqlJoinFM =''; 
        if (($btnview=='View') AND ($aptype=='3'))
        {
            if ($keysearch != '')
            {
                $addsqlFM .= " AND (LOWER(c.keterangan) LIKE LOWER('%".$keysearch."%') OR LOWER(a.nomorpr) LIKE LOWER('%".$keysearch."%'))";
            }
            if ($tgl1 != '' && $tgl2 != '')
            {
                $addsqlFM .= " AND DATE(c.tgl_spbgk) BETWEEN '$tgl1' AND '$tgl2'";
            }
            elseif ($tgl1 != '')
            {
                $addsqlFM .= " AND DATE(c.tgl_spbgk) = '$tgl1'";
            }
            if ($viewAll=='yes') //tampilkan semua data baik yg telah done, proses maupun not proses
            {
                $sqlJoinFM .= "";
            }
            else //tampilkan data yg telah done pada PM dan belum dproses dan sedang diproses pada FM
            {       
                $sqlJoinFM = "AND nomorpr NOT IN
                ( 
                     SELECT a.nomorpr 
                                 FROM approval_proses a,spb_gudang_kecil c 
                 WHERE c.kode_spbgk=a.nomorpr AND a.approval_type='3' AND a.is_proccesed_all='t'   
                 UNION ALL
                 SELECT a.nomorpr 
                                 FROM approval_proses a,spb_gudang_kecil c 
                 WHERE c.kode_spbgk=a.nomorpr AND a.approval_type='4'
                )";
            }
        }
        else //jika tombol view tidak diklik, tampilkan data yg telah done pada PM, belum dproses dan sedang diproses pada FM
        {
            $addsqlFM .= "";
            $sqlJoinFM = "AND nomorpr NOT IN
                ( 
                     SELECT a.nomorpr 
                                 FROM approval_proses a,spb_gudang_kecil c 
                 WHERE c.kode_spbgk=a.nomorpr AND a.approval_type='3' AND a.is_proccesed_all='t'   
                 UNION ALL
                 SELECT a.nomorpr 
                                 FROM approval_proses a,spb_gudang_kecil c 
                 WHERE c.kode_spbgk=a.nomorpr AND a.approval_type='4'
                )";
        }
        
        //jika CEO
        $addsqlCEO  ='';
        $sqlJoinCEO =''; 
        if (($btnview=='View') AND ($aptype=='4'))
        {
            if ($keysearch != '')
            {
                $addsqlCEO .= " AND (LOWER(c.keterangan) LIKE lower('%".$keysearch."%') OR LOWER(a.nomorpr) LIKE LOWER('%".$keysearch."%'))";
            }
            if ($tgl1 != '' && $tgl2 != '')
            {
                $addsqlCEO .= " AND DATE(c.tgl_spbgk) BETWEEN '$tgl1' AND '$tgl2'";
            }
            elseif ($tgl1 != '')
            {
                $addsqlCEO .= " AND DATE(c.tgl_spbgk) = '$tgl1'";
            }
            if ($viewAll=='yes') //tampilkan semua data baik yg telah done(PM,TE,FM,CEO), proses maupun not proses (oleh FM&CEO)
            {
                $addsqlCEO  .= "AND a.approval_type IN('1','2','3')";
            }
            else //tampilkan data yg telah done pada FM dan belum dproses dan sedang diproses pada CEO
            {      
                $addsqlCEO .= "AND a.approval_type='3' 
                               AND nomorpr NOT IN
                              (SELECT a.nomorpr 
                                   FROM approval_proses a,spb_gudang_kecil c 
                               WHERE c.kode_spbgk=a.nomorpr AND a.is_proccesed_all='t' AND a.approval_type='4')";
            }
        }
        else //jika tombol view tidak diklik, tampilkan data yg telah done pada PM, belum dproses dan sedang diproses pada FM
        {
            $addsqlCEO .= "AND a.approval_type='3' 
                           AND nomorpr NOT IN
                              (SELECT a.nomorpr 
                                   FROM approval_proses a,spb_gudang_kecil c 
                               WHERE c.kode_spbgk=a.nomorpr AND a.is_proccesed_all='t' AND a.approval_type='4')";
        }
        //----------------------------END---------------------------------------------->
        
        
        //Query untuk menampilkan data sesuai level yg diberikan($aptype)
        if ($aptype==1) // purchasing manager
        {   
            $sql= " SELECT DISTINCT a.kode_spbgk, a.tgl_spbgk, a.keterangan, a.kode_gk, e.otoritas_d AS ruangan,
                           a.status, d.nomorpr, d.is_proccesed_all, d.approval_type
                    FROM spb_gudang_kecil a
                        INNER JOIN spb_gudang_kecil_d b ON b.kode_spbgk = a.kode_spbgk 
                        LEFT JOIN mst_otoritas_d e ON e.kode_otoritas_d = b.kode_gk_ruangan
                        LEFT JOIN approval_proses d ON d.nomorpr = a.kode_spbgk {$sqlJoinPM} 
                    WHERE a.is_closed='f' AND a.is_purchase='t' AND a.is_farmasi = 't' {$addsqlPM}
                    ORDER BY a.status DESC, a.tgl_spbgk DESC ";
        }
       
    if ($aptype==3) // finance hanya dari purchasing manager
    {
        /*-------- 04-Maret-2010
      $sql=" SELECT * FROM 
            (SELECT distinct a.nomorpr,c.tgl_spbgk,a.apid,a.apid_parent,c.keterangan,c.kode_gk, is_proccesed_all 
                         FROM approval_proses a,spb_gudang_kecil c,spb_gudang_kecil_d d ,mst_barang e
                 WHERE d.kode_brg=e.kode_brg AND c.kode_po=d.kode_po AND c.kode_spbgk=a.nomorpr
                AND a.is_te=False AND a.is_proccesed_all='t' AND a.approval_type='1' {$addsqlFM}
                        ) x
             {$sqlJoinFM}
           ORDER BY nomorpr";
      ----------*/
            $sql="  SELECT DISTINCT a.nomorpr, c.tgl_spbgk, a.apid, a.apid_parent, c.keterangan, c.kode_gk, f.otoritas_d AS ruangan, is_proccesed_all 
                           FROM approval_proses a, spb_gudang_kecil c, spb_gudang_kecil_d d, mst_otoritas_d f
   
                    WHERE c.kode_po=d.kode_po AND c.kode_spbgk=a.nomorpr {$addsqlFM}
                                AND a.is_te=False AND a.is_proccesed_all='t' AND a.approval_type='1' AND f.kode_otoritas_d = c.kode_gk 
                                {$sqlJoinFM}
                    ORDER BY nomorpr";      
          
    }       
    if ($aptype==4) // CEO
    {        
            $sql="SELECT a.nomorpr,c.tgl_spbgk, c.keterangan, f.otoritas_d AS ruangan,
                          MAX(CASE WHEN a.approval_type=1 THEN a.apid END) AS apid1,
                          MAX(CASE WHEN a.approval_type=2 THEN a.apid END) AS apid2,
                          MAX(CASE WHEN a.approval_type=3 THEN a.apid END) AS apid3,
                          MAX(CASE WHEN a.approval_type=4 THEN a.apid END) AS apid4,
                          MAX(CASE WHEN a.approval_type=1 THEN a.is_proccesed_all||'' END) AS is_processed_all1,
                          MAX(CASE WHEN a.approval_type=2 THEN a.is_proccesed_all||'' END) AS is_processed_all2,
                          MAX(CASE WHEN a.approval_type=3 THEN a.is_proccesed_all||'' END) AS is_processed_all3,
                          MAX(CASE WHEN a.approval_type=4 THEN a.is_proccesed_all||'' END) AS is_processed_all4
                   FROM approval_proses a,spb_gudang_kecil c, spb_gudang_kecil_d d,mst_barang e, mst_otoritas_d f
                   WHERE d.kode_brg=e.kode_brg AND c.kode_po=d.kode_po AND c.kode_spbgk=a.nomorpr
                          AND a.is_proccesed_all='t' AND f.kode_otoritas_d = c.kode_gk {$addsqlCEO}
                   GROUP BY a.nomorpr,c.tgl_spbgk, c.keterangan, f.otoritas_d";
        
    }    
    $p = new TeraNavbar($base);
    
    #echo $sql;
    
    $rs = $p->Execute($sql,'25','25');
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
      $tpl->assign('row',"<tr><td colspan='11'>".$base->getLang('Data tidak ditemukan')."</td></tr>");
      }
    $i=($this->get_var('row', 0) * 25)+1;
    $tpl->assign(array(
      'VJUDUL'=>$judul,
      //'NONE'=>$vnone,
    ));
    
      //$base->db->debug = true;
    while(!$rs->EOF)
    {
      $nomorpr=$rs->fields['nomorpr'];  
            //var_dump($rs->fields['is_proccesed_all']);
      $vte = array();
      $ve = array();
      for($k=1,$n=1;$k<=4;$k++,$n++)  
        { 
          // start get detail nomor pr with approval type 
                    $sql="select * from approval_proses where nomorpr='{$nomorpr}' and approval_type='{$k}'";
          $rsd=$base->dbquery($sql);  
          //var_dump($rsd->fields['apid'],$rsd->fields['apid_parent'],$rsd->fields['nomorpr']);
                    $vte[$k]='<img src="images/not_processed.gif" border="0" width="16" height="16"
                  align="absmiddle"/>';
                  $ve[$k]='notproses';
                    
                    //jika berada pd PM maka apid rujukan sesuai dgn apid PM
                    //hal ini menjaga agar detail brg yg ditampilkan sesuai dgn list PR awal 
                    //bukan list yg telah diubah(reject) oleh level di atasnya
                    
                    if($aptype=='1')
                    {
                      if($k==1)
                        $apid = $rsd->fields['apid']; 
                    } 
                    else
                    {
                        $apid = $rsd->fields['apid'];
                    }    
          if ($rsd->RecordCount()==1)
            {
              //echo('type ke - '.$k.'---'.$rsd->fields['apid'].'<br>');
                            $conf='<input type="button" name="buton123" value="proses"
                onclick="window.location.replace('."'".'?mod=purchasing&cmd=approval_process_action&aptype='
                .$aptype.'&apid='.$apid.'&apid_parent='.$rsd->fields['apid_parent'].'&nomorpr='
                .$nomorpr.'&'.MYSID."'".')" class="buttons"/>';
                                
                            $detail='<input type="button" name="buton123" value="detail"
                onclick="window.location.replace('."'".'?mod=purchasing&cmd=list_outstandingpr&detailItem=yes&apid='.
                                $apid.'&apid_parent='.$rsd->fields['apid_parent'].'&tgl1='.$tgl1.'&tgl2='.$tgl2.'&viewAll='.$viewAll
                                .'&aptype='.$aptype.'&nomorpr='.$nomorpr.'&ordertype='.$ordtype.'&keysearch='.$keysearch.'&view='.$btnview
                           //.'&aptype='.$aptype.'&nomorpr='.$nomorpr.'&ordertype='.$ordtype.'&keysearch='.$keysearch
                                .'&'.MYSID."'".')" class="buttons"/>';
            }
           
          //echo "$k:$n $url<br>\r\n";
        
          if ($rsd->fields['is_proccesed_all']=='t')
            { //$apid_type='done';
              $vte[$k]=' <img src="images/icns/approved.gif" border="0" width="16" height="16"
                  align="absmiddle" title="Approval Date: '.$dp->dbtstamp2string($rsd->fields['approval_date']).'"/>';
              $ve[$k]='done';
            }
          elseif($rsd->fields['is_proccesed_all']=='f')
            { //$apid_type='proses';
              $vte[$k]='<img src="images/icon/processed.gif" border="0" width="16" height="16"
                  align="absmiddle" title="Proses Date: '.$dp->dbtstamp2string($rsd->fields['approval_date']).'"/>';
              $ve[$k]='proses';//echo ('masuk sini'.'----'.$k.'='.$nomorpr.'<br>');
            } 
          else
            { 
            if ($k==2)
            {
              $sql="select * from approval_proses where nomorpr='{$nomorpr}' and approval_type=1";
              $rsdd=$base->dbquery($sql); 
              
              if ($rsdd->fields['is_te']=='f')
              {
              
                  $vte[$k]='<img src="images/icon/admit.gif" border="0"
                      width="16" height="16" align="absmiddle" />';
                  $ve[$k]='bypass';
                  $conf='<input type="button" name="buton123" value="proses"
                      onclick="window.location.replace('."'"
                      .'?mod=purchasing&cmd=approval_process_action&aptype='
                      .$aptype.'&apid='.$rsdd->fields['apid'].'&apid_parent='
                      .$rsdd->fields['apid_parent'].'&nomorpr='
                    .$nomorpr.'&'.MYSID."'".')" class="buttons"/>';
              }
              
              if ($is_app=='f')
              {
                $sql="select * from approval_proses where nomorpr='{$nomorpr}' and approval_type=4";
                $rsdd=$base->dbquery($sql); 
                if ($rsdd->RecordCount()>=1){
                  $vte[$k]='<img src="images/icon/admit.gif" border="0" width="16"
                       height="16" align="absmiddle" />';
                  $ve[$k]='bypass';}
              } 
                
            }
              elseif($k==3)
                { 
                  //$sql="select nomorpr from approval_proses where nomorpr='{$nomorpr}' and approval_type=2";
                  //$rsdd=$base->dbquery($sql); 
                  //if ($rsdd->RecordCount()<=0)
                  //  {   
                    // var_dump($rs->fields['approval_type']);
                                            
                      $sql="SELECT nomorpr FROM approval_proses WHERE nomorpr='{$nomorpr}' AND approval_type=4";
                      $rsdd=$base->dbquery($sql); 
                      if ($rsdd->RecordCount()>=1){
                        $vte[$k]='<img src="images/icon/admit.gif" border="0" width="16" height="16"
                        align="absmiddle" />';
                        $ve[$k]='bypass';
                                                $conf="";
                                                /*
                                                $conf='<input type="button" name="buton123" value="proses"
                                        onclick="window.location.replace('."'".'?mod=purchasing&cmd=approval_process_action&aptype='
                                        .$aptype.'&apid='.$apid.'&apid_parent='.$rsd->fields['apid_parent'].'&nomorpr='
                                        .$nomorpr.'&'.MYSID."'".')" class="buttons"/>';
                                                */        
                                            }
                //    }
                //  else
                                /*
                  $sql="select nomorpr from approval_proses where nomorpr='{$nomorpr}' and approval_type=4";
                  $rsdd=$base->dbquery($sql); 
                  if ($rsdd->RecordCount()>=1){$conf='';}
                                */
                }             
              else
              {
                  $vte[$k]=' <img src="images/not_processed.gif" border="0" width="16" height="16"
                           align="absmiddle" />';
                                $ve[$k]='';
                            }
            }
                    if($nomorpr=='')
                    {
                        $vte[$k]='<img src="images/not_processed.gif" border="0" width="16" height="16" align="absmiddle"/>';
              $ve[$k]='notproses';
                        $conf='<input type="button" name="buton123" value="proses"
                onclick="window.location.replace('."'".'?mod=purchasing&cmd=approval_process_action&aptype=1&pr=yes&apid=0&nomorpr='.$rs->fields['kode_spbgk'].'&'.MYSID."'".')" class="buttons"/>';
                        $detail='<input type="button" name="buton123" value="detail"
                onclick="window.location.replace('."'".'?mod=purchasing&cmd=list_outstandingpr&aptype=1&detailItem=yes&pr=yes&nomorpr='.$rs->fields['kode_spbgk'].'&'.MYSID."'".')" class="buttons"/>';
                    }
          //end detail
                    
        }//end for
                 //$prs=$conf;
           if ($aptype==2)
                 {
                    if ($ve[$aptype]=='done' or $ve[$aptype]=='bypass')
                    {
                        $conf='-';
                    }
                 }
           elseif ($aptype==3)
                 {  
          if ($ve[$aptype-1]=='bypass' or $ve[$aptype-1]=='done'){$conf=$conf;}
          else {$conf='';}
          if($ve[$aptype]=='done' or $ve[$aptype]=='bypass'){$conf='';}
                    
                    /*cookie code, mengijinkan FM memproses data yg telah diapprove CEO
          $sql="select nomorpr from approval_proses where nomorpr='{$nomorpr}' and approval_type=4";
          $rsdd=$base->dbquery($sql); 
          if (($rsdd->RecordCount()>=1) AND ($ve[$aptype]=='bypass')){$conf=$prs;}
                    */
                    
                    //jika sedang diproses pada FM, kemudian PR tsb diambil alih oleh CEO, maka FM tidak bisa melanjutkan proses PR
          $sql="select nomorpr from approval_proses where nomorpr='{$nomorpr}' and approval_type=4";
          $rsdd=$base->dbquery($sql); 
          if (($rsdd->RecordCount()>=1)) $conf="";
                    
         }
           //elseif ($aptype==4){if ($ve[$aptype]=='done'){$conf='';}}
        
            //jika purchase telah done maka tombol proses dihilangkan untuk level PM
            if($aptype=='1')
            {
              $proses=$conf;    
              if(($rs->fields['is_proccesed_all']=='t') OR ($rs->fields[approval_type]!='1'))
                 $conf='';
              if($rs->fields['nomorpr']=='')
                 $conf=$proses;
            }
            
                
            
      $tpl->AssignDynamic('row', array(
        'VREQDATE'  =>$dp->dbtstamp2string($rs->fields['tgl_spbgk']),
        'VNOPR'   =>($rs->fields['nomorpr']=='')?$rs->fields['kode_spbgk']:$nomorpr,
        'VDESC'   =>$rs->fields['keterangan'],
                'VROOM'     =>$rs->fields['ruangan'], 
        'VPM'   =>$vte[1],
        'VTE'   =>$vte[2],
        'VFM'   =>$vte[3],
        'VCEO'    =>$vte[4],
        'VNO'   =>$i,
        'VDET'    =>'',
                'VCONF'   =>$conf,
        //'VCONF'   =>(($rs->fields['is_proccesed_all']=='t') AND ($aptype=='1'))?'':$conf,//($ve[$aptype-1]=='done' or $ve[$aptype-1]=='bypass')?$conf:'-',
                'VDETAIL'   =>$detail
        /*
        'VCONF'=>'',
        'VNOAPPUP'=>($is_app=='t')?$noappup:$this->_get_str_apid($base,$nomorpr,'4'),
        'VNOAPPUPDATE'=>($is_app=='t')?$dp->dbtstamp2string($noappupdate):$dp->dbtstamp2string($this->_get_date_apid($base,$nomorpr,'4')),
        'VNOAPP'=>($is_app=='t')?$rs->fields['str_apid']:$this->_get_str_apid($base,$nomorpr,'3'),
        'VTGL'  =>($is_app=='t')?$dp->dbtstamp2string($rs->fields['approval_date'])
            :$dp->dbtstamp2string($this->_get_date_apid($base,$nomorpr,'3')),
      
        'VDET'=>'<a href="?mod=purchasing&cmd=list_outstandingpr&apiddone='.$apiddone
            .'&d1='.$d1.'&m1='.$m1.'&y1='.$y1.'&d2='.$d2.'&m2='.$m2.'&y2='.$y2.'&aptype='
            .$aptype.'&apid='.$rs->fields['apid'].'&apid_parent='.$rs->fields['apid_parent']
            .'&nomorpr='.$nomorpr.'&strapiddone='.$noappup.'&ordertype='.$ordtype.'&'.MYSID
            .'"><img src="images/icon/documents.gif" border="0" width="16" height="16" align="absmiddle"/></a>',
        */
      ));
      $tpl->parseConcatDynamic('row');
      $i++;
        $rs->moveNext();
    }
        return $tpl;
    }/*}}}*/
  
    function sub_list_outstandingpr($base) /*{{{*/
    {
        $tpl = &$base->_get_tpl("pharmacy_approval_main.html");
      
        $tgl1        = $this->get_var('tgl1');
        $tgl2        = $this->get_var('tgl2');
        $viewAll     = $this->get_var('viewAll');
        $tampil      = $this->get_var('tampil','yes');
        $apid        = ($this->get_var(apid)=='')?-1:$this->get_var(apid);
      $apid_parent = ($this->get_var(apid_parent)=='')?-1:$this->get_var(apid_parent);
    $ordertype   = $this->get_var('ordertype');

    if ($ordertype=='approval')
        {
            $vcapp='Checked="Checked"';
            $vcpr='';$is_app='t';$ordtype='';
            $none='none';
        }
    else
        {
            $vcapp='';
            $vcpr='Checked="Checked"';
            $is_app='f';$ordtype='pr';
            $none='';
        } 
          //if ($this->get_var(aptype)==1){$judul='Purchasing Manager Approval Form';}
    if ($this->get_var(aptype)==2){$judul='Technical Expert Approval Form';}
    if ($this->get_var(aptype)==3){$judul='Finance Manager Approval Form';}
    //if ($this->get_var(aptype)==4){$judul='C E O Approval Form';}
    //new icep 240414
          if ($this->get_var(aptype)==1){$judul='FORMULIR PERSETUJUAN KEPALA GUDANG';}
    if ($this->get_var(aptype)==4){$judul='FORMULIR PERSETUJUAN PENANGGUNGJAWAB';}
        
    $tpl->assign(array(
      'JUDUL_APPROVAL'=>$base->getlang($judul),
      'PERIODE'   =>$base->getlang('Periode'), 
      'CONFIRM'   =>$base->getlang('Confirmed'), 
      'LIST'      =>$base->getlang('List Detail'), 
      'CLOSED'    =>$base->getlang('Closed'), 
      'APPROVED'    =>$base->getlang('Disetujui'), 
      'PENDING'   =>$base->getlang('Ditunda'), 
      'REJECTED'    =>$base->getlang('Ditolak'), 
              'tgl1'          =>$tgl1,
                'tgl2'          =>$tgl2,
      'SID'     =>MYSID,
      'VAPTYPE'   =>$this->get_var('aptype'),
      'VCAPP'     =>$vcapp,
      'VCPR'      =>$vcpr,  
      'NONE'      =>$none,
      'VORDERTYPE'  =>$ordtype,
      'VNAMA'     =>$this->get_var('keysearch'),
                'CEKLIST'       =>($this->get_var('viewAll')=='yes')?"checked='checked'":"",
      'CEKLISTLOG'    =>($this->get_var('is_log')=='t')?"checked='checked'":"",//add cv
                'SID'           => MYSID    
      ));
            
            $tpl->assign('VLISTDOWNLINER',$this->sub_approval_list_downliner($base,$tgl1,$tgl2,$this->get_var(aptype),$is_app,$viewAll,$tampil,
             strtolower($this->get_var(keysearch))),'template');
                         
      if($this->get_var('detailItem')=='')
                $tpl->assign('VDETAILBARANG','');
      else 
                $tpl->assign('VDETAILBARANG',$this->sub_approval_detail_barang($base,$apid,$this->get_var('pr'),$this->get_var(aptype),$apid_parent,$is_app,$this->get_var('nomorpr')),'template');

      //$tpl->assign('DESC',$this->sub_approval_list_downliner_detail($base,$apid,$this->get_var(aptype)),'template');
        $this->tpl = $tpl;
    }/*}}}*/
    
    function sub_approval_list_downliner($base,$tgl1,$tgl2,$aptype=0,$is_app,$viewAll,$tampil,$keysearch) /*{{{*/
    {
       // if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
        $tpl = &$base->_get_tpl("pharmacy_approval_downliner.html");
        $tpl->defineDynamicBlock('row');        
  
        if($tgl1!='')
            $tgl1 = date('Y-m-d',strtotime($tgl1));

        if($tgl2!='')
            $tgl2 = date('Y-m-d',strtotime($tgl2));
 
        $is_log = $this->get_var('is_log'); 
 
        //------------------------START---------------------------------->
        
        //jika PM
        $addsqlPM  ='';
        $sqlJoinPM ='';
        if ($tampil=='yes' AND $aptype=='1')
        {
            if ($keysearch != '')
            {
                $addsqlPM .= " AND (LOWER(a.keterangan) LIKE lower('%".$keysearch."%') OR LOWER(a.kode_spbgk) LIKE LOWER('%".$keysearch."%'))";
            }
            if ($tgl1 != '' && $tgl2 != '')
            {
                $addsqlPM .= " AND DATE(a.tgl_spbgk) BETWEEN DATE('$tgl1') AND DATE('$tgl2')";
            }
            elseif ($tgl1 != '')
            {
                $addsqlPM .= " AND DATE(a.tgl_spbgk) = DATE('$tgl1')";
            }
            if ($viewAll=='yes')//tampilkan semua data baik yg telah done, proses maupun not proses
            {
                $addsqlPM .= "";
                $sqlJoinPM = "AND d.approval_type ='3'";
            }
            else //tampilkan data PR yang belum dproses dan sedang diproses pada PM
            {
                $addsqlPM .= " AND a.status ='1'";
                $sqlJoinPM = "AND d.approval_type ='3' AND is_proccesed_all ='f'";
            }
  
            //add cv 170615
            if($is_log)
                $addsqlPM .= " AND b.kode_brg IN (SELECT x.kode_brg FROM mst_barang x, mst_golongan y WHERE y.kode_golongan=x.kode_golbrg AND y.is_log='t')";
        }
        else //jika tombol view tidak diklik, tampilkan data PR yang belum dproses dan sedang diproses pada PM 
        {
            $addsqlPM .= " AND a.status ='1'";
            $sqlJoinPM = "AND d.approval_type ='4' AND d.is_proccesed_all ='f'";
        }
        
        //jika FM
        $addsqlFM  ='';
        $sqlJoinFM =''; 
        if (($tampil=='yes') AND ($aptype=='3'))
        {
            if ($keysearch != '')
            {
                $addsqlFM .= " AND (LOWER(c.keterangan) LIKE LOWER('%".$keysearch."%') OR LOWER(a.nomorpr) LIKE LOWER('%".$keysearch."%'))";
            }
            if ($tgl1 != '' && $tgl2 != '')
            {
                $addsqlFM .= " AND DATE(c.tgl_spbgk) BETWEEN DATE('$tgl1') AND DATE('$tgl2')";
            }
            elseif ($tgl1 != '')
            {
                $addsqlFM .= " AND DATE(c.tgl_spbgk) = ('$tgl1')";
            }
            if ($viewAll=='yes') //tampilkan semua data baik yg telah done, proses maupun not proses
            {
                $sqlJoinFM .= "";
            }
            else //tampilkan data yg telah done pada PM dan belum dproses dan sedang diproses pada FM
            {       
                $sqlJoinFM = "AND a.nomorpr NOT IN
                ( 
                     SELECT a.nomorpr 
                                 FROM approval_proses a,spb_gudang_kecil c 
                 WHERE c.kode_spbgk=a.nomorpr AND a.approval_type='3' AND a.is_proccesed_all='t'   
                 UNION ALL
                 SELECT a.nomorpr 
                                 FROM approval_proses a,spb_gudang_kecil c 
                 WHERE c.kode_spbgk=a.nomorpr AND a.approval_type='4'
                )";
            }

            //add cv 170615
            if($is_log)
                $addsqlFM .= " AND c.kode_spbgk IN (SELECT z.kode_spbgk FROM mst_barang x, mst_golongan y, spb_gudang_kecil_d z
                                      WHERE y.kode_golongan=x.kode_golbrg AND y.is_log='t' AND z.kode_brg=x.kode_brg)";
        }
        else //jika tombol view tidak diklik, tampilkan data yg telah done pada PM, belum dproses dan sedang diproses pada FM
        {
            $addsqlFM .= "";
            $sqlJoinFM = "AND a.nomorpr NOT IN
                ( 
                     SELECT a.nomorpr 
                                 FROM approval_proses a,spb_gudang_kecil c 
                 WHERE c.kode_spbgk=a.nomorpr AND a.approval_type='3' AND a.is_proccesed_all='t'   
                 UNION ALL
                 SELECT a.nomorpr 
                                 FROM approval_proses a,spb_gudang_kecil c 
                 WHERE c.kode_spbgk=a.nomorpr AND a.approval_type='4'
                )";
        }
        
        //jika CEO
        $addsqlCEO  ='';
        $sqlJoinCEO =''; 
        if (($tampil=='yes') AND ($aptype=='4'))
        {
            if ($keysearch != '')
            {
                $addsqlCEO .= " AND (LOWER(c.keterangan) LIKE lower('%".$keysearch."%') OR LOWER(a.nomorpr) LIKE LOWER('%".$keysearch."%'))";
            }
            if ($tgl1 != '' && $tgl2 != '')
            {
                $addsqlCEO .= " AND DATE(c.tgl_spbgk) BETWEEN '$tgl1' AND '$tgl2'";
            }
            elseif ($tgl1 != '')
            {
                $addsqlCEO .= " AND DATE(c.tgl_spbgk) = '$tgl1'";
            }
            if ($viewAll=='yes') //tampilkan semua data baik yg telah done(PM,TE,FM,CEO), proses maupun not proses (oleh FM&CEO)
            {
                $addsqlCEO  .= "AND a.approval_type IN('1','2','3')";
            }
            else //tampilkan data yg telah done pada FM dan belum dproses dan sedang diproses pada CEO
            {      
                $addsqlCEO .= "AND a.approval_type='3' 
                               AND a.nomorpr NOT IN
                              (SELECT a.nomorpr 
                                   FROM approval_proses a,spb_gudang_kecil c 
                               WHERE c.kode_spbgk=a.nomorpr AND a.is_proccesed_all='t' AND a.approval_type='4')";
            } 

            //add cv 170615
            if($is_log)
                $addsqlCEO .= " AND c.kode_spbgk IN (SELECT z.kode_spbgk FROM mst_barang x, mst_golongan y, spb_gudang_kecil_d z
                                      WHERE y.kode_golongan=x.kode_golbrg AND y.is_log='t' AND z.kode_brg=x.kode_brg)";
        }
        else //jika tombol view tidak diklik, tampilkan data yg telah done pada PM, belum dproses dan sedang diproses pada FM
        {
            $addsqlCEO .= "AND a.approval_type='3' 
                           AND a.nomorpr NOT IN
                              (SELECT a.nomorpr 
                                   FROM approval_proses a,spb_gudang_kecil c 
                               WHERE c.kode_spbgk=a.nomorpr AND a.is_proccesed_all='t' AND a.approval_type='4')";
        }
        //----------------------------END---------------------------------------------->
        


        
        if($aptype=='1')
        {
            if($viewAll!='yes')
            {
                $addSQL = " AND a.status='1'";
            }
            else
            {
                $addSQL = "";
                $addsqlPM.= " and c.is_proccesed_all <> 'f'";

            }
            
            $sql = "SELECT DISTINCT a.kode_spbgk AS nomorpr, d.apid, a.tgl_spbgk, d.approval_date, a.keterangan, a.kode_gk, e.otoritas_d AS ruangan,
                         a.status, d.is_proccesed_all, d.approval_type, c.status_pm, c.status_fm, c.status_ceo, a.is_obat
                    FROM spb_gudang_kecil a
                        INNER JOIN spb_gudang_kecil_d b ON (b.kode_spbgk = a.kode_spbgk) 
                        LEFT JOIN mst_otoritas_d e ON (e.kode_otoritas_d = b.kode_gk_ruangan)
                        LEFT JOIN approval_proses d ON (d.nomorpr = a.kode_spbgk {$sqlJoinPM} ) 
                        LEFT JOIN (
                          SELECT a.nomorpr,a.is_proccesed_all,
                                   MAX(CASE 
                                        WHEN a.approval_type=1 AND a.nomorpr IS NULL THEN '1' 
                                        WHEN (a.approval_type=1 AND a.nomorpr NOTNULL AND a.is_proccesed_all=TRUE) THEN '3' 
                                        WHEN (a.approval_type=1 AND a.nomorpr NOTNULL AND a.is_proccesed_all=FALSE) THEN '2' 
                                   END) AS status_pm,
                                   MAX(CASE 
                                        WHEN a.approval_type=2 AND a.is_proccesed_all='t' THEN '3'
                                        WHEN a.approval_type=2 AND a.is_proccesed_all=FALSE THEN '2'
                                        ELSE '1' 
                                   END) AS status_te,
                                   MAX(CASE 
                                        WHEN a.approval_type=3 AND a.is_proccesed_all='t' THEN '3' 
                                        WHEN a.approval_type=3 AND a.is_proccesed_all=FALSE THEN '2' 
                                        ELSE '3'
                                   END) AS status_fm,
                                   MAX(CASE 
                                        WHEN a.approval_type=4 AND a.is_proccesed_all='t' THEN '3' 
                                        WHEN a.approval_type=4 AND a.is_proccesed_all=FALSE THEN '2' 
                                        ELSE '1'
                                   END) AS status_ceo
                            FROM approval_proses a
                            GROUP BY a.nomorpr,a.is_proccesed_all
                        ) c ON(d.nomorpr=c.nomorpr)
                    
                    WHERE a.is_closed='f' AND a.is_purchase='t' AND a.is_farmasi = 't' {$addsqlPM}
                    ORDER BY a.status DESC, a.tgl_spbgk DESC ";
        }
        elseif($aptype=='3')
        {

             if($viewAll=='yes')
             {
                $addsqlFM .= " AND st.is_proccesed_all <> 'f'";  
             }

              $sql = "SELECT DISTINCT a.nomorpr, a.approval_date, a.approval_type, c.tgl_spbgk, st.apid, c.keterangan, c.is_obat,
                                    f.otoritas_d AS ruangan, is_proccesed_all, st.status_pm, st.status_fm, st.status_ceo
                    FROM approval_proses a
                    INNER JOIN spb_gudang_kecil c ON(c.kode_spbgk=a.nomorpr)
                    INNER JOIN mst_otoritas_d f ON(f.kode_otoritas_d = c.kode_gk)
                    LEFT JOIN (
                      SELECT aa.nomorpr,aa.is_proccesed_all,
                             MAX(CASE 
                                  WHEN aa.approval_type=1 AND aa.nomorpr IS NULL THEN '1' 
                                  WHEN (aa.approval_type=1 AND aa.nomorpr NOTNULL AND aa.is_proccesed_all=TRUE) THEN '3' 
                                  WHEN (aa.approval_type=1 AND aa.nomorpr NOTNULL AND aa.is_proccesed_all=FALSE) THEN '2' 
                             END) AS status_pm,
                             MAX(CASE 
                                  WHEN aa.approval_type=2 AND aa.is_proccesed_all='t' THEN '3'
                                  WHEN aa.approval_type=2 AND aa.nomorpr NOTNULL AND aa.is_proccesed_all=FALSE THEN '2'
                                  ELSE '1' 
                             END) AS status_te,
                             MAX(CASE 
                                  WHEN aa.approval_type=3 AND aa.is_proccesed_all='t' THEN '3' 
                                  WHEN aa.approval_type=3 AND aa.nomorpr NOTNULL AND aa.is_proccesed_all=FALSE THEN '2' 
                                  ELSE '1'
                             END) AS status_fm,
                             MAX(CASE 
                                  WHEN aa.approval_type=4 AND aa.nomorpr NOTNULL AND aa.is_proccesed_all='t' THEN '3' 
                                  WHEN aa.approval_type=4 AND aa.nomorpr NOTNULL AND aa.is_proccesed_all=FALSE THEN '2' 
                                  ELSE '1'
                             END) AS status_ceo,
                             MAX(aa.apid) AS apid
                      FROM approval_proses aa
                      GROUP BY aa.nomorpr,aa.is_proccesed_all
                    ) st ON(a.nomorpr=st.nomorpr)
                    WHERE  
                                a.is_te=False AND a.is_proccesed_all='t' AND a.approval_type='1' {$addsqlFM}
                                {$sqlJoinFM}
                    ORDER BY a.nomorpr";
        }  
        elseif($aptype=='4')
        {   

            $sql = "SELECT DISTINCT a.nomorpr, c.tgl_spbgk, c.keterangan, f.otoritas_d AS ruangan, c.is_obat,
                            st.status_pm, st.status_fm, st.status_ceo, st.app_date_pm, st.app_date_fm, st.app_date_ceo, st.apid
                    FROM approval_proses a
                    INNER JOIN spb_gudang_kecil c ON(c.kode_spbgk=a.nomorpr)
                    INNER JOIN mst_otoritas_d f ON(f.kode_otoritas_d = c.kode_gk)
                    LEFT JOIN (
                        SELECT aa.nomorpr,aa.is_proccesed_all,
                               MAX(CASE 
                                    WHEN aa.approval_type=1 AND aa.nomorpr IS NULL THEN '1' 
                                    WHEN (aa.approval_type=1 AND aa.nomorpr NOTNULL AND aa.is_proccesed_all=TRUE) THEN '3' 
                                    WHEN (aa.approval_type=1 AND aa.nomorpr NOTNULL AND aa.is_proccesed_all=FALSE) THEN '2' 
                               END) AS status_pm,
                               MAX(CASE 
                                    WHEN aa.approval_type=2 AND aa.is_proccesed_all='t' THEN '3'
                                    WHEN aa.approval_type=2 AND aa.nomorpr NOTNULL AND aa.is_proccesed_all=FALSE THEN '2'
                                    ELSE '1' 
                               END) AS status_te,
                               MAX(CASE 
                                    WHEN aa.approval_type=3 AND aa.is_proccesed_all='t' THEN '3' 
                                    WHEN aa.approval_type=3 AND aa.nomorpr NOTNULL AND aa.is_proccesed_all=FALSE THEN '2' 
                                    ELSE '1'
                               END) AS status_fm,
                               MAX(CASE 
                                    WHEN aa.approval_type=4 AND aa.nomorpr NOTNULL AND aa.is_proccesed_all='t' THEN '3' 
                                    WHEN aa.approval_type=4 AND aa.nomorpr NOTNULL AND aa.is_proccesed_all=FALSE THEN '2' 
                                    ELSE '1'
                               END) AS status_ceo,
                               MAX(CASE WHEN aa.approval_type=1 THEN aa.approval_date END) AS app_date_pm,
                               MAX(CASE WHEN aa.approval_type=3 THEN aa.approval_date END) AS app_date_fm,
                               MAX(CASE WHEN aa.approval_type=4 THEN aa.approval_date END) AS app_date_ceo,
                               MAX(aa.apid) AS apid
                        FROM approval_proses aa
                        GROUP BY aa.nomorpr,aa.is_proccesed_all
                    ) st ON(a.nomorpr=st.nomorpr)
                    WHERE 
                        a.is_proccesed_all='t' {$addsqlCEO}
                          AND a.apid IN (SELECT apid FROM approval_proses_d aa JOIN mst_barang bb ON aa.kode_brg = bb.kode_brg --AND is_logistik = 'f'
                            )
                    ORDER BY a.nomorpr";
        }
          
     // if($this->S['userdata']->pid==1)  echo "<pre>$sql</pre> ";
        if(!empty($this->P))  $arr=$this->P;
        else if(!empty($this->Q)) $arr=$this->Q;
        foreach($arr as $k => $v){
          if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
        }  
        $link .= $add_link;
    
        global $QUERY_STRING;
        $QUERY_STRING = $link; 
    
        $p = new TeraNavbar($base,'row');
        $p->show_page_num=false;
        $maxnum = 30;
        $rs = $p->Execute($sql,$maxnum,$maxnum);
        $l = "";
        $links = $p->getlinks("all", "on");
        for ($y = 0; $y < count($links); $y++)
        {
          $l .= $links[$y] . "&nbsp;&nbsp;";
        }
        $tpl->assign('PREVNEXT',$l);
  
        if($rs->recordCount()<1)
          $tpl->assign('row','<tr><td align="left" colspan="11">Tidak ada data</td></tr>');
        
        
        $no=1*$arr['row']*30;
        while(!$rs->EOF)
        {
            //Status PM
            if(($rs->fields['status_pm']=='') OR ($rs->fields['status_pm']=='1'))
                $status_pm = "<img src='images/not_processed.gif' border='0' width='16' height='16' />";
            
            elseif($rs->fields['status_pm']=='2')
                $status_pm = "<img src='images/icon/processed.gif' border='0' width='16' height='16' title='Proses Date: ".date('d F Y',strtotime($rs->fields['approval_date']))."'/>";
            
            elseif($rs->fields['status_pm']=='3')
                $status_pm = "<img src='images/icns/approved.gif' border='0' width='16' height='16' title='Approved Date: ".date('d F Y H:i:s',strtotime($rs->fields['approval_date']))."'/>";
           
            //Status FM
            if($rs->fields['status_ceo']>1 AND ($rs->fields['status_fm']=='' OR $rs->fields['status_fm']=='1'))
                $status_fm = "<img src='images/icon/admit.gif' border='0' width='16' height='16' />";
                
            elseif(($rs->fields['status_fm']=='') OR ($rs->fields['status_fm']=='1'))
                $status_fm = "<img src='images/not_processed.gif' border='0' width='16' height='16' />";
            
            elseif($rs->fields['status_fm']=='2')
                $status_fm = "<img src='images/icon/processed.gif' border='0' width='16' height='16' title='Proses Date: ".date('d F Y H:i:s',strtotime($rs->fields['approval_date']))."'/>";
            
            elseif($rs->fields['status_fm']=='3')
                $status_fm = "<img src='images/icns/approved.gif' border='0' width='16' height='16' title='Approved Date: ".date('d F Y H:i:s',strtotime($rs->fields['approval_date']))."'/>";
           
            //Status CEO
            if(($rs->fields['status_ceo']=='') OR ($rs->fields['status_ceo']=='1'))
                $status_ceo = "<img src='images/not_processed.gif' border='0' width='16' height='16' />";
            
            elseif($rs->fields['status_ceo']=='2')
                $status_ceo = "<img src='images/icon/processed.gif' border='0' width='16' height='16' title='Proses Date: ".date('d F Y',strtotime($rs->fields['approval_date']))."'/>";
            
            elseif($rs->fields['status_ceo']=='3')
                $status_ceo = "<img src='images/icns/approved.gif' border='0' width='16' height='16' title='Approved Date: ".date('d F Y H:i:s',strtotime($rs->fields['approval_date']))."'/>";
            //if($rs->fields['is_obat'] =='f')$status_ceo = "";
           
           
            $pr=($rs->fields['apid']=='')?'yes':'';
           
            $conf="<input type='button' name='btn_proses' value='proses'
            onclick=\"window.location.replace('?mod=purchasing&cmd=approval_process_action&aptype=".$aptype."&apid=".$rs->fields['apid']."&nomorpr=".$rs->fields['nomorpr']."&pr=".$pr."&".MYSID."');\" />";
                
            $detail="<input type='button' name='btn_detail' value='detail'
            onclick=\"window.location.replace('?mod=purchasing&cmd=list_outstandingpr&detailItem=yes&apid=".$rs->fields['apid']."&tgl1=".$tgl1."&tgl2=".$tgl2."&tampil=".$tampil."&viewAll=".$viewAll."&aptype=".$aptype."&nomorpr=".$rs->fields['nomorpr']."&ordertype=".$ordtype."&keysearch=".$keysearch."&view=".$btnview.
                    "&".MYSID."');\" />";
          
            //Jika status PR DONE maka pr tidak bisa diproses lagi, kecuali CEO
            if(($rs->fields['status_pm']=='3') AND ($aptype=='1'))
                $conf = '';
            elseif(($aptype=='3' AND $rs->fields['status_fm']=='3') OR ($rs->fields['status_ceo']>1 AND $aptype=='3'))
                $conf = '';
                
            $tpl->AssignDynamic('row', array(
                'VNO'       => ++$no,
                'VREQDATE'  => date('d F Y',strtotime($rs->fields['tgl_spbgk'])),
                'VNOPR'   => $rs->fields['nomorpr'],
                'VDESC'   => $rs->fields['keterangan'],
                'VROOM'     => $rs->fields['ruangan'], 
                'VPM'   => $status_pm,
                'VFM'   => $status_fm,
                'VCEO'    => $status_ceo,
                'VDET'    => '',
                'VCONF'   =>$conf,
                'VDETAIL'   =>$detail
            ));
            $tpl->parseConcatDynamic('row');
            $i++;
            $rs->moveNext();
        }
        
        if($aptype=='1')
        {
            $total = $base->dbGetOne("SELECT SUM(b.sub_total) AS tot
                                      FROM spb_gudang_kecil a
                                          INNER JOIN spb_gudang_kecil_d b ON (b.kode_spbgk = a.kode_spbgk)                 
                                      WHERE a.is_closed='f' AND a.is_purchase='t' AND a.is_farmasi = 't'  AND a.status ='1'");
        }
        elseif($aptype=='3')
        {
            $total = $base->dbGetOne("SELECT SUM(c.subtotal_app) AS jum
                                      FROM approval_proses a
                                      INNER JOIN approval_proses_d c ON(c.apid=a.apid)
                                      WHERE  
                                          a.is_te=False AND a.is_proccesed_all='t' AND a.approval_type='1' 
                                          AND a.nomorpr NOT IN
                                          ( 
                                           SELECT a.nomorpr 
                                           FROM approval_proses a,spb_gudang_kecil c 
                                           WHERE c.kode_spbgk=a.nomorpr AND a.approval_type='3' AND a.is_proccesed_all='t'   
                                           UNION ALL
                                           SELECT a.nomorpr 
                                           FROM approval_proses a,spb_gudang_kecil c 
                                           WHERE c.kode_spbgk=a.nomorpr AND a.approval_type='4'
                                          )");
        }
        elseif($aptype=='4')
        {
            $total = $base->dbGetOne("SELECT SUM(c.subtotal_app) AS total
                                      FROM approval_proses a
                                      INNER JOIN approval_proses_d c ON(c.apid=a.apid)
                                      WHERE 
                                            a.is_proccesed_all='t' AND a.approval_type='3' 
                                             AND a.nomorpr NOT IN
                                                    (SELECT a.nomorpr 
                                                     FROM approval_proses a,spb_gudang_kecil c 
                                                     WHERE c.kode_spbgk=a.nomorpr AND a.is_proccesed_all='t' AND a.approval_type='4')");
        }
        $tpl->assign('VTOTAL',$this->format_money($base,$total,false,2));
        return $tpl;
    }/*}}}*/
    
    
  function _get_status_app($base,$nomorpr,$type,$isbypass) /*{{{*/
  {
    $rs=$base->dbquery("select * from approval_proses where nomorpr='{$nomorpr}' and approval_type='{$type}'");
    if ($rs->RecordCount()>=1)
      { 
        $_SESSION['kode_apid']=$rs->fields['apid'];
          $_SESSION['kode_apid_parent']=$rs->fields['apid_parent'];
        $_SESSION['app_date']=$rs->fields['approval_date'];
        
        if ($rs->fields['is_proccesed_all']=='t'){return 'done';}
          else{return 'proses';}
        
      }
    else
      {
        if ($type==2 and $isbypass==1)
          return 'bypass';
        else
          {return 'no';}
      } 
  }/*}}}*/
  
  function _get_str_apid($base,$nomorpr,$type)/*{{{*/
  {
    $strapid=$base->dbGetOne("select str_apid from approval_proses where nomorpr='{$nomorpr}' and approval_type='{$type}' order by apid");
    return $strapid;
  }/*}}}*/

  function _get_date_apid($base,$nomorpr,$type)/*{{{*/
  {
    $strapid=$base->dbGetOne("select approval_date from approval_proses where nomorpr='{$nomorpr}' and approval_type='{$type}' order by apid");
    return $strapid;
  }/*}}}*/
  
  function sub_approval_list_downliner_detail($base,$apid,$aptype) /*{{{*/
    {
        $tpl = &$base->_get_tpl("pharmacy_approval_downliner_detail.html");
    $dp = new DateParse;
    $sql = "select * from approval_proses where apid='{$apid}'";
    if ($aptype=='2')
      {
        $vjudul1='Approval Purchasing Manager';
        $vjudul2='Approval Technical Expert';
      }
    elseif ($aptype=='3')
      { $vjudul1='Approval Technical Expert';
        $vjudul2='Approval Finance Manager';
      }
    elseif ($aptype=='4')
      { $vjudul1='Approval Finance Manager';
        $vjudul2='Approval C E O ';
      }
    $rs=$base->dbquery($sql);
    $tpl->assign(array(
      'Kode_approval_pm'  =>$base->getlang('No.Approval'),
      'Tanggal'     =>$base->getlang('Tanggal'), 
      'Total_approved'  =>$base->getlang('Total Approved'), 
      'Total_pending'   =>$base->getlang('Total Pending'),
      'Total_reject'    =>$base->getlang('Total Rejected'),
      'Keterangan'    =>$base->getlang('Keterangan'),
      'SID'       =>MYSID,
      'VKODE'       =>$rs->fields['str_apid'],
      'VTGL'        =>$dp->dbtstamp2string($rs->fields['approval_date']),
      'VTOTAPP'     =>$this->format_money($base,$rs->fields['total_app']),
      'VTOTPEN'     =>$this->format_money($base,$rs->fields['total_pending']),
      'VTOTREJ'     =>$this->format_money($base,$rs->fields['total_reject']),
      'VKET'        =>$rs->fields['keterangan'],
      'VJUDUL1'     =>$vjudul1,
      'VJUDUL2'     =>$vjudul2,     
      ));
      //---- untuk detailnya
      $sql = "select * from approval_proses where apid_parent='{$apid}'";
      $rs=$base->dbquery($sql);
      $tpl->assign(array(
      'VKODE2'      =>$rs->fields['str_apid'],
      'VTGL2'       =>$dp->dbtstamp2string($rs->fields['approval_date']),
      'VTOTAPP2'      =>$this->format_money($base,$rs->fields['total_app']),
      'VTOTPEN2'      =>$this->format_money($base,$rs->fields['total_pending']),
      'VTOTREJ2'      =>$this->format_money($base,$rs->fields['total_reject']),
      'VKET2'       =>$rs->fields['keterangan'],
      ));
        return $tpl;
    }/*}}}*/
  
function sub_approval_detail_barang($base,$apid,$pr,$aptype,$apid_parent,$is_app,$kode_spbgk) /*{{{*/
{   
    //$base->db->debug = true;
    $tpl = &$base->_get_tpl("pharmacy_approval_detail_barang.html");
    $tpl->defineDynamicBlock('row');
    $nomorpr = $this->get_var('nomorpr');

  $tpl->assign(array(
        'SID'     =>MYSID,
    'Kode_Item'   =>$base->getlang('Kode Item'),
    'Nama_Item'   =>$base->getlang('Nama Item'),
    'Kode_Satuan' =>$base->getlang('Kode Satuan'),
    'jml'     =>$base->getlang('Jumlah'),
    'Requested_items'=>$base->getlang('Requested Items'),
    'Approved_items'=>$base->getlang('Approved Items'),
    'Harga'     =>$base->getlang('Harga'),
        'Disc'          =>$base->getlang('Disc'),
    'Sub_Total'   =>$base->getlang('Sub Total'),
    'Supplier'    =>$base->getlang('Supplier'),
    'Ruang'     =>$base->getlang('Ruang'),
    'APP'     =>($aptype==1) ? 'HEAD OF DIVISION' : (($aptype<=2)?'PURCHASING MANAGER':(($aptype==3)?'FINANCE MANAGER':'CEO')),
  ));

    $sql ="SELECT a.kode_spbgk_d, MAX(CASE a.status_item WHEN 1 THEN 'Urgent' ELSE 'Reguler' END) AS status, 
             a.kode_brg, f.nama_brg, a.kode_satuan, a.banyak, MAX(bb.nama_supp) AS nama_supp,
             MAX(aa.jumlah_app) AS jumlah_app, MAX(aa.harga_app) AS harga_app, MAX(aa.discount_app) AS discount_app,
              MAX(CASE
                       WHEN substr(b.apidd_app_type,1,1)='1' AND d.is_proccesed_all='f' THEN 'processed' 
                       WHEN b.apidd_app_type='1a' AND d.is_proccesed_all='t' THEN 'approved' 
                       WHEN b.apidd_app_type='1b' THEN 'pending'
                       WHEN b.apidd_app_type='1c' AND d.is_proccesed_all='t' THEN 'rejected'
                  END) AS status_pm,
              MAX(CASE
                       WHEN b.apidd_app_type='2a' AND d.is_proccesed_all='t' THEN 'approved' 
                       WHEN b.apidd_app_type='2b' THEN 'pending'
                       WHEN b.apidd_app_type='2c' AND d.is_proccesed_all='t' THEN 'rejected'
                       WHEN substr(b.apidd_app_type,1,1)='2' AND d.is_proccesed_all='f' THEN 'processed'
                  END) AS status_te,    
              MAX(CASE  
                       WHEN b.apidd_app_type='3a' AND d.is_proccesed_all='t' THEN 'approved' 
                       WHEN b.apidd_app_type='3b' THEN 'pending'
                       WHEN b.apidd_app_type='3c' AND d.is_proccesed_all='t' THEN 'rejected'
                       WHEN substr(b.apidd_app_type,1,1)='3' AND d.is_proccesed_all='f' THEN 'processed'
                  END) AS status_fm,
              MAX(CASE
                       WHEN b.apidd_app_type='4a' AND d.is_proccesed_all='t' THEN 'approved' 
                       WHEN b.apidd_app_type='4b' THEN 'pending'
                       WHEN b.apidd_app_type='4c' AND d.is_proccesed_all='t' THEN 'rejected'
                       WHEN substr(b.apidd_app_type,1,1)='4' AND d.is_proccesed_all='f' THEN 'processed'
                  END) AS status_ceo
        FROM spb_gudang_kecil_d a
        LEFT JOIN approval_proses_d b ON (b.nomorpr_d = a.kode_spbgk_d)
        INNER JOIN spb_gudang_kecil c ON (c.kode_spbgk = a.kode_spbgk AND c.is_purchase='t') 
        LEFT JOIN approval_proses d ON (d.nomorpr = c.kode_spbgk AND b.apid=d.apid)
        INNER JOIN mst_barang f ON f.kode_brg = a.kode_brg
        LEFT JOIN approval_proses_d aa ON(aa.nomorpr_d=b.nomorpr_d AND SUBSTRING(aa.apidd_app_type,1,1)='$aptype')
        LEFT JOIN mst_supplier bb ON(TRIM(aa.kode_supp_app)=TRIM(bb.kode_supp))
        WHERE 1=1 AND a.kode_spbgk='{$kode_spbgk}'
        GROUP BY a.kode_spbgk_d, a.kode_brg, c.tgl_spbgk,  f.nama_brg, a.kode_satuan, a.banyak
        ORDER BY f.nama_brg";

        #echo "<pre>$sql</pre>";
                
        $rs=$base->dbQuery($sql);
       
    if ($rs->EOF) {$tpl->assign('row',"<tr><td colspan='12'>".$base->getLang('Data tidak ditemukan')."</td></tr>");}
        $i = 1;
    
        $status_pm = $status_fm = $status_ceo = "";
        while(!$rs->EOF)
    {   
        if($rs->fields['status_pm']=='approved')
                $status_pm = "<img src='images/icon/approved.gif' border='0' width='16' height='16' align='absmiddle' />";
            elseif($rs->fields['status_pm']=='pending') 
                $status_pm = "<img src='images/icon/pending.gif' border='0' width='16' height='16' align='absmiddle' />";
            elseif($rs->fields['status_pm']=='rejected')
                $status_pm = "<img src='images/icon/rejected.gif' border='0' width='16' height='16' align='absmiddle' />";
            elseif($rs->fields['status_pm']=='processed')
                $status_pm = "<img src='images/icon/processed.gif' border='0' width='16' height='16' align='absmiddle' />";
            
            if($rs->fields['status_fm']=='approved')
                $status_fm = "<img src='images/icon/approved.gif' border='0' width='16' height='16' align='absmiddle' />";
            elseif($rs->fields['status_fm']=='pending') 
                $status_fm = "<img src='images/icon/pending.gif' border='0' width='16' height='16' align='absmiddle' />";
            elseif($rs->fields['status_fm']=='rejected')
                $status_fm = "<img src='images/icon/rejected.gif' border='0' width='16' height='16' align='absmiddle' />";
                
            if($rs->fields['status_ceo']=='approved')
                $status_ceo = "<img src='images/icon/approved.gif' border='0' width='16' height='16' align='absmiddle' />";
            elseif($rs->fields['status_ceo']=='pending') 
                $status_ceo = "<img src='images/icon/pending.gif' border='0' width='16' height='16' align='absmiddle' />";
            elseif($rs->fields['status_ceo']=='rejected')
                $status_ceo = "<img src='images/icon/rejected.gif' border='0' width='16' height='16' align='absmiddle' />";
      
            $tpl->assignDynamic('row', array(
                'VNO'     => $i,
        'VKODEPR' => $rs->fields['kode_spbgk_d'],
                'VKODE'   => $rs->fields['kode_brg'],
                'VSTATUS' => $rs->fields['status'],
        'VITEM'   => $rs->fields['nama_brg'],
        'VJMLR'   => $rs->fields['banyak'],
        'VSATR'   => $rs->fields['kode_satuan'],
        'VITEMA'  => $rs->fields['nama_brg'],
        'VJMLA'   => $rs->fields['jumlah_app'],
        'VHRGA'   => $rs->fields['harga_app'],
                'VDISC'   => $rs->fields['discount_app'],  
        'VSUPA'   => $rs->fields['nama_supp'],
        'VPM'   => $status_pm,
        'VFM'   => $status_fm,
        'VCE'   => $status_ceo,
        'URGENT'  =>($rs->fields['status']=='Urgent')?'style="color: red;"':'',
      ));
      $tpl->parseConcatDynamic('row');
        $rs->movenext();
            $i++;
    }
      return $tpl;
    }/*}}}*/
  
  function sub_items_approval_descripion($base)/*{{{*/
  {
  $tpl = $base->_get_tpl('pharmacy_approval_detail_keterangan.html');
  $dp=new Dateparse;
  $sql='select a.kode_brg as kode_brgreq,a.nomorpr_d,a.app_desc,a.status_item,b.nama_brg,c.otoritas_d,a.nomorpr_d_old
    from approval_proses_d a,mst_barang b ,mst_otoritas_d c
    where a.kode_brg_app=b.kode_brg and a.kode_gk_ruangan=c.kode_otoritas_d and apidd='.$this->get_var(apidd);
    //echo($sql);
  $rs=$base->dbquery($sql);
    if ($this->get_var(aptype)==1){$vapp='Purchasing Manager';}
    if ($this->get_var(aptype)==2){$vapp='Technical Expert';}
    if ($this->get_var(aptype)==3){$vapp='Finance Manager';}    
    if ($this->get_var(aptype)==4){$vapp='C E O';}    
    $tpl->assign(array(
    'VAPP'    =>$vapp,
    'VAPPSTA' =>'',
    'VNAMABRG'  =>"[".$rs->fields['kode_brg']."] ".$rs->fields['nama_brg'],
    'VNOPR'   =>$rs->fields['nomorpr_d'],
    'VNOPRREJ'  =>$rs->fields['nomorpr_d_old'],
    'VSTAT'   =>($rs->fields['status_item']==1)?'URGENT':'REGULER',
    'VDEPT'   =>$rs->fields['otoritas_d'],
    'VDESC'   =>$rs->fields['app_desc'],
    'SID'   =>MYSID,
    //'VREQITEM'  =>"[".$base->dbGetOne("select kode_brg_asli from mst_barang where kode_brg='{$rs->fields['kode_brgreq']}'")."] ".$base->dbGetOne("select nama_brg from mst_barang where kode_brg='{$rs->fields['kode_brgreq']}'"),
  )); 

  $this->tpl = $tpl;  
  }/*}}}*/
  
  
  function _get_status($base,$apid,$aptype,$kode_brg,$nomorpr)
  {
        $sql ="select b.apidd_app_type,b.app_desc from approval_proses a,approval_proses_d b where a.apid=b.apid ";
    $sql.="and b.kode_brg='{$kode_brg}' and a.approval_type='{$aptype}' and a.nomorpr='{$nomorpr}' and apid='{$apid}'";
    
    $rs=$base->dbquery($sql);
    $myvalue=substr($rs->fields['apidd_app_type'],1,1);
    $_SESSION['appdesc']=$rs->fields['app_desc'];
    if ($myvalue=='')
    {
      $sql ="select b.apidd_app_type,b.app_desc from approval_proses a,approval_proses_d b where a.apid=b.apid ";
      $sql.="and apidd='{$apidd_parent}' and approval_type='{$aptype}'";
      //echo('kedua : '.$sql.'<br>');
      $rs=$base->dbquery($sql);
      $myvalue=substr($rs->fields['apidd_app_type'],1,1);
      $_SESSION['appdesc']=$rs->fields['app_desc'];
    }
    return $myvalue;
  }
  
  
  function sub_approval_process_action($base) /*{{{*/
  {
    // $base->db->debug = true;
    $tpl = &$base->_get_tpl("pharmacy_approval_process.html");
    $dp = new DateParse;
        
    /*if ($this->get_var(aptype)==1){
      $judul='PURCHASE MANAGER Approval';
      $app='PURCHASE MANAGER';
      $vdis='';}*/
    //icep 240414
    if ($this->get_var(aptype)==1){
      $judul='KEPALA GUDANG Approval';
      $app='KEPALA BAGIAN';
      $vdis='';}
    //end icep
    if ($this->get_var(aptype)==2){
      $judul='Technical Expert Approval';
      $app='TECHNICAL EXPERT';
      $vdis='disabled';}
    if ($this->get_var(aptype)==3){
      $judul='FINANCE MANAGER Approval';
      $app='FINANCE MANAGER';
      $vdis='';}
    /*if ($this->get_var(aptype)==4){
      $judul='C E O Approval';
      $app='C E O';
      $vdis='';}*/
    //icep 240414
    if ($this->get_var(aptype)==4){
      $judul='KEPALA INSTALASI Approval';
      $app='PURCHASE MANAGER';
      $vdis='';
    }
          //end icep

        $note_revisi_batal = $this->get_var('note_revisi');
        $tipe_batal  = $this->get_var('tipe_alasan');
        //echo $tipe_batal;
        
    $is_final=$this->get_var('final');
    $tpl->assign(array(
      'JUDUL_APPROVAL' =>$base->getlang($judul),
      'VAPP'       =>$this->get_var(aptype),
      'SID'      =>MYSID,
      'VAPPDONE'     =>$this->get_var(strapiddone),
      'VAPTYPE'    =>$this->get_var(aptype),
      'Tanggal'    =>$base->getlang('Tanggal'),
      'Keterangan'   =>$base->getlang('Keterangan'),
      'Ruang'      =>$base->getlang('Ruang'),
      'User'       =>$base->getlang('User'),
      'Kode_Item'    =>$base->getlang('Kode Item'),
      'Jumlah'     =>$base->getlang('Jumlah'),
      'Satuan'     =>$base->getlang('Satuan'),
      'Ruangan'    =>$base->getlang('Ruang'),
      'VKET'       =>'',
      'APP'      =>$app,
      'VPURCHASE'      =>$this->get_var('pr'),
      'VAPIDDONE'    =>$this->get_var('apiddone'),
      // start hendri 14-05-2018
      'note_revisi'  =>$this->get_var('note_revisi', ''),
      'tipe_alasan'  =>$this->get_var('tipe_alasan'),
      'index'      =>$this->get_var('index',1),
            'note_revisi_batal' => $note_revisi_batal,
            'tipe_batal'        => $tipe_batal,
      // end hendri 14-05-2018
      ));
    $nomorpr = $this->get_var('nomorpr');
        
    $sql="SELECT a.*,b.otoritas_d,c.name_real 
              FROM spb_gudang_kecil a,mst_otoritas_d b,person c 
              WHERE a.kode_gk=b.kode_otoritas_d AND a.create_id=c.pid AND a.kode_spbgk='{$nomorpr}'";
    $rs = $base->dbquery($sql);
    
    $totPr=number_format($rs->fields['total'],'0','','');
        
    $tpl->assign(array(
      'VPR'   =>$rs->fields['kode_spbgk'],
      'VTGLR'   =>$dp->dbtstamp2string($rs->fields['tgl_spbgk']),
      'VRUANGR' =>$rs->fields['otoritas_d'],
      'VUSERR'  =>$rs->fields['name_real'],
      'VKETR'   =>$rs->fields['keterangan']  
      ));   
    
    $tpl->defineDynamicBlock(array('row'));
    
    $tpl->assign(array(
      'SID'     =>MYSID,
      'Kode_Item'   =>$base->getlang('Kode Item'),
      'Nama_Item'   =>$base->getlang('Nama Item'),
      'Kode_Satuan' =>$base->getlang('Kode Satuan'),
      'jml'     =>$base->getlang('Jumlah'),
      'STOK_SEL'    =>$base->getlang('Stok Seluruh'),
      'Requested_items'=>$base->getlang('Requested Items'),
      'Approved_items'=>$base->getlang('Approved Items'),
      'Harga'     =>$base->getlang('Harga'),
      'Sub_Total'   =>$base->getlang('Sub Total'),
      'Supplier'    =>$base->getlang('Supplier'),
      ));
    
    $apid=$this->get_var(apid);
    
    //die($apid);
    
    $apid_parent=$this->get_var(apid_parent);
    
    $aptype=$this->get_var(aptype);
    
    $apiddone=$this->get_var(apiddone);
            
    if($this->get_var('pr')=='yes')
    {
      //last edit icep 240414, tambah INNER JOIN barang_satuan e ON (a.kode_brg=e.kode_brg AND a.kode_satuan=e.kode_satuan) dan ,e.isikecil
      $sql = "SELECT a.kode_brg AS kode_brg_app, d.kode_supp AS kode_supp_app, a.discount AS discount_app, 
                    b.nama_brg,c.kode_spbgk AS nomorpr,c.total AS total_pr, a.status_item, 
                    a.kode_gk_ruangan, a.banyak AS jumlah_app, a.kode_satuan AS satuan_app, a.sub_total AS subtotal_app, 
                    a.harga_dasar AS harga_app, a.keterangan_detail_pr AS app_desc, a.kode_spbgk_d AS nomorpr_d, c.modify_time
                    ,e.isikecil, c.is_obat, a.alasan_pembelian
              FROM spb_gudang_kecil_d a 
                    INNER JOIN mst_barang b ON b.kode_brg = a.kode_brg 
                    INNER JOIN spb_gudang_kecil c ON c.kode_spbgk = a.kode_spbgk 
                    LEFT JOIN (SELECT kode_brg, MAX(kode_supp) AS kode_supp FROM obatsupplier WHERE is_supplier_utama='t' GROUP BY kode_brg) d ON(a.kode_brg=d.kode_brg)
                    INNER JOIN barang_satuan e ON (a.kode_brg=e.kode_brg AND a.kode_satuan=e.kode_satuan)
              WHERE a.kode_spbgk='{$nomorpr}' order by a.kode_spbgk";        
    }       
    elseif($aptype=='1')
    {//last edit icep 240414 isikecil
      $sql = "SELECT a.*,b.nama_brg,c.nomorpr,c.total_pr, c.pid_te, c.keterangan, d.modify_time ,
                  e.isikecil, d.is_obat,right(a.apidd_app_type,1) as row_status, f.alasan_pembelian
              FROM approval_proses_d a
                  INNER JOIN mst_barang b ON(a.kode_brg=b.kode_brg)
                  INNER JOIN approval_proses c ON(a.apid=c.apid)
                  INNER JOIN spb_gudang_kecil d ON(c.nomorpr=d.kode_spbgk) 
                  INNER JOIN spb_gudang_kecil_d f ON f.kode_spbgk_d = a.nomorpr_d
                  INNER JOIN barang_satuan e ON (a.kode_brg=e.kode_brg AND a.satuan=e.kode_satuan)
              WHERE  a.apid='{$apid}' 
              ORDER BY a.apidd  ";
    }
    elseif($aptype=='3')
    { //last edit icep 240414 isikecil
      $sql = "SELECT a.*,b.nama_brg,c.nomorpr,c.total_pr, c.pid_te, c.keterangan ,
                  d.isikecil, e.is_obat,right(a.apidd_app_type,1) as row_status, f.alasan_pembelian
              FROM approval_proses_d a
                            LEFT JOIN spb_gudang_kecil_d f ON f.kode_spbgk_d = a.nomorpr_d,mst_barang b,
                  approval_proses c
                      LEFT JOIN spb_gudang_kecil e ON(c.nomorpr=e.kode_spbgk) 
                  ,barang_satuan d 
              WHERE a.apid=c.apid AND a.kode_brg=b.kode_brg AND a.apid='{$apid}' 
                  AND a.apidd_app_type<>'1c' 
                  AND d.kode_brg=a.kode_brg AND d.kode_satuan=a.satuan
              ORDER BY a.apidd  ";        
    }
    //CEO bisa memproses ulang PR yg telah di reject oleh FM
    if($aptype=='4') //last edit icep 240414 isikecil
    {
      $sql = "SELECT a.*,b.nama_brg,c.nomorpr,c.total_pr, c.pid_te, c.keterangan ,
                  d.isikecil, e.is_obat,right(a.apidd_app_type,1) as row_status, f.alasan_pembelian
              FROM approval_proses_d a
                            LEFT JOIN spb_gudang_kecil_d f ON f.kode_spbgk_d = a.nomorpr_d,mst_barang b,
                  approval_proses c 
                      LEFT JOIN spb_gudang_kecil e ON(c.nomorpr=e.kode_spbgk) 
                  , barang_satuan d 
              WHERE a.apid=c.apid AND a.kode_brg=b.kode_brg AND a.apid='{$apid}' AND a.apidd_app_type<>'1c' 
                  --AND b.is_logistik ='f'
                  AND d.kode_brg=a.kode_brg AND d.kode_satuan=a.satuan
              ORDER BY a.apidd  ";
    }
    $rs=$base->dbquery($sql);
        
    if ($rs->EOF) {$tpl->assign('row',"<tr><td colspan='16'>".$base->getLang('Data tidak ditemukan')."</td></tr>");}
    // echo "<pre>$sql</pre>";
    $tgl = explode(' ',$rs->fields['approval_date']);
    $tgl = explode('-',$tgl[0]);
    $dd = ($tgl[2]=='')?date('d'):$tgl[2];
    $mm = ($tgl[1]=='')?date('m'):$tgl[1];
    $yy = ($tgl[0]=='')?date('Y'):$tgl[0];
        
    $d1 = $dp->get_combo_option_date($d11=$this->get_var('d1',$dd));
    $m1 = $dp->get_combo_option_month($m11=$this->get_var('m1',$mm));
    $y1 = $dp->get_combo_option_year($y11=$this->get_var('y1',$yy),date('Y')-1,date('Y')+1);
    
    
    if($rs->fields['is_te'] == 't')
    {
      $tpl->assign(array(
          'pilihte' =>"checked='checked'",
          'pilihfm' =>"",
          'VNAMATE' =>$base->dbGetOne("SELECT name_real FROM person WHERE pid='{$rs->fields['pid_te']}'"),
          'VPID_TE' =>$rs->fields['pid_te'],
      ));
    }
    else
    {
      $tpl->assign(array(
          'pilihte' =>"",
          'pilihfm' =>"checked='checked'",
          'VNAMATE' =>"",
          'VPID_TE' =>""
      ));
    }
    
    $tpl->assign(array(
      'VAPID_PARENT' =>$this->get_var(apid),//$rs->fields['apid'],
      'VAPID'      =>$rs->fields['apid'],//$rs->fields['apid'],
      'VKET'       =>$rs->fields['keterangan'],
      'IS_OBAT' =>$rs->fields['is_obat'],
      'VTGL1'        =>($rs->fields['approval_date']!='')?date('d-m-Y',$rs->fields['approval_date']):date('d-m-Y'), 
      'VJMLROW'    =>$rs->RecordCount(),
      'D1'       =>$d1,
      'M1'       =>$m1,
      'Y1'       =>$y1,
      'VLAST_UPDATE_PR'=> $rs->fields['modify_time']
    ));
    
    $k=1;
    
    $tot_pr       = $rs->fields['total_pr'];
    $tot_app      = 0;
    $tot_pan      = 0;
    $tot_can      = 0;
    $tot_disc_app = 0; 
    $tot_disc_pr  = 0;
    $tot_disc_can = 0; 
    $tot_disc_pan = 0;
    
    while(!$rs->EOF)
    {
      //query stok ambil dari sub_popup_approval_info
      $sqlStok = "SELECT
                      --aa.kode_brg, ee.otoritas_d AS gudang, MAX(dd.stok_min) AS stok_min,
                      --SUM(aa.vol*bb.isikecil) AS stok,
                      --SUM(CASE WHEN date(aa.reff_date) <= date(now()) THEN (aa.vol*bb.isikecil) ELSE 0 END) AS volume_expired,
                      SUM(CASE WHEN date(aa.reff_date) <= date(now()) THEN 0 ELSE (aa.vol*bb.isikecil) END) AS volume_sisa 
                  FROM gl_transdetail aa
                      INNER JOIN barang_satuan bb ON (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan)
                      INNER JOIN mst_barang cc ON (aa.kode_brg=cc.kode_brg)
                      INNER JOIN mst_kel_brg ff ON (ff.kel_brg=cc.kel_brg AND ff.coa_inv=aa.coaid)
                      INNER JOIN mst_otoritas_d ee ON (aa.kode_gk=ee.kode_otoritas_d)
                      LEFT JOIN mst_setup_minimal dd ON(aa.kode_brg=dd.kode_brg AND aa.kode_gk=dd.kode_gk)
                  WHERE aa.kode_brg='".$rs->fields['kode_brg_app']."'
                      AND aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL 
                      AND aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL
                      AND aa.gttid IS NOT NULL";                    
      $sql_stok = $base->dbgetone($sqlStok);
      //end query
      //===============
      $subtot_after_discount = ($rs->fields['jumlah_app']*($rs->fields['harga_app'] - $rs->fields['discount_app']));
      $tot_disc = ($rs->fields['jumlah_app'] * $rs->fields['discount_app']);
      
      //===============
      
      if (substr($rs->fields['apidd_app_type'],1,1)== 'a')
      {
        $tot_app=($tot_app)+$rs->fields['subtotal_app'];
        $tot_disc_app += $tot_disc;
      }
      elseif(substr($rs->fields['apidd_app_type'],1,1)== 'b')
      {
        $tot_pan=($tot_pan)+$rs->fields['subtotal_app'];
        $tot_disc_pan += $tot_disc;
      }
      else
      {
        $tot_can=($tot_can)+$rs->fields['subtotal_app'];
        $tot_disc_can += $tot_disc;
      }
      
      $isa='';$isb='';$isc='';$va='';$vb='';$vc='';$vall='';
      if ($rs->fields['apidd_app_type'] == '1a'){$isa='Checked'; $va='a';}
      elseif ($rs->fields['apidd_app_type'] == '1b'){$isb='Checked';$vb='b';}
      elseif ($rs->fields['apidd_app_type'] == '1c'){$isc='Checked';$vc='c';}
      elseif ($rs->fields['apidd_app_type'] == '2a'){$isa='Checked';$va='a';}
      elseif ($rs->fields['apidd_app_type'] == '2b'){$isb='Checked';$vb='b';}
      elseif ($rs->fields['apidd_app_type'] == '2c'){$isc='Checked';$vc='c';}           
      elseif ($rs->fields['apidd_app_type'] == '3a'){$isa='Checked';$va='a';}
      elseif ($rs->fields['apidd_app_type'] == '3b'){$isb='Checked';$vb='b';}
      elseif ($rs->fields['apidd_app_type'] == '3c'){$isc='Checked';$vc='c';} 
      elseif ($rs->fields['apidd_app_type'] == '4a'){$isa='Checked';$va='a';}
      elseif ($rs->fields['apidd_app_type'] == '4b'){$isb='Checked';$vb='b';}
      elseif ($rs->fields['apidd_app_type'] == '4c'){$isc='Checked';$vc='c';} 
            
      $sql = "SELECT kode_satuan,kode_satuan FROM barang_satuan where kode_brg='".$rs->fields['kode_brg']."'";
      $rss  = $base->dbquery($sql);
      //echo($rs->fields['apidd_parent'].'<br>');
      
      if($this->get_var('pr')=='yes')
      {
          $apidparent='0';
          $isa='Checked';$va='a';
      }
      else
      {
          if($rs->fields['apidd_parent']=='0' AND $this->get_var('aptype')!='1' )
              $apidparent=$rs->fields['apidd'];
          else
              $apidparent=$rs->fields['apidd_parent'];
      }
      //var_dump($apidparent);
      if($rs->fields['harga_app']=='0' OR $rs->fields['harga_app']=='')
          $diskon_persen = 0;
      else
          $diskon_persen = floatval(number_format(($rs->fields['discount_app']/$rs->fields['harga_app'])*100,2,'.',''));
      
      $tpl->AssignDynamic('row', array(
        //'CBSAT' =>$rss->getMenu2('satuan_app['.$k.']',$rs->fields['kode_satuan'],false,false,0,'class="textbox"'),
        'VNO'=>$k,
        'VOK'=>$isa,
        'VPND'=>$isb,
        'VCNL'=>$isc,
                'VALL'=> $rs->fields['row_status'],
        'VA'=>$va,
        'VB'=>$vb,
        'VC'=>$vc,
        'VKODE_BRG' =>($this->get_var('pr')=='yes')?$rs->fields['kode_brg_app']:$rs->fields['kode_brg'],
        'VKODE_SAT' =>($this->get_var('pr')=='yes')?$rs->fields['satuan_app']:$rs->fields['satuan'],
        'VKODE_SUPP'=>($this->get_var('pr')=='yes')?$rs->fields['kode_supp_app']:$rs->fields['kode_supp'],
        'VDISCOUNT' =>($this->get_var('pr')=='yes')?$rs->fields['discount_app']:$rs->fields['discount'],
        'VDISC'     =>number_format($rs->fields['discount_app'],'0','',''),
        'VDISCPERSEN'=> $diskon_persen,
        'VHARGA'    =>($this->get_var('pr')=='yes')?number_format($rs->fields['harga_app'],0,'',''):number_format($rs->fields['harga'],0,'',''),
        'VJUMLAH'   =>($this->get_var('pr')=='yes')?$rs->fields['jumlah_app']:$rs->fields['jumlah'],
        'VSUBTOTAL' =>$rs->fields['subtotal'],
        
        'VAPIDD_PARENT'=>$apidparent,
        //'VAPIDD_PARENT'=>($rs->fields['apidd_parent']=='0')?$rs->fields['apidd']:$rs->fields['apidd_parent'],
        //'VAPIDD_PARENT'=>$rs->fields['apidd_parent'],
        
        'VKODE'=>$rs->fields['kode_brg'],
        'VKODEBRGASLI'=>$rs->fields['kode_brg'],
        'VITEM'=>($this->get_var('pr')=='yes')?$base->dbGetOne("select nama_brg from mst_barang where kode_brg='{$rs->fields['kode_brg_app']}'"):$rs->fields['nama_brg'],
        'VJMLR'=>($this->get_var('pr')=='yes')?$rs->fields['jumlah_app']:$rs->fields['jumlah'],
        'VSATR'=>($this->get_var('pr')=='yes')?$rs->fields['satuan_app']:$rs->fields['satuan'],
        'VHRGR'=>($this->get_var('pr')=='yes')?number_format($rs->fields['harga_app'],0,'',''):number_format($rs->fields['harga'],0,'',''),
        'VTOTR'=>($this->get_var('pr')=='yes')?number_format($rs->fields['subtotal_app'],'0','',''):$rs->fields['subtotal'],
        'VSUPR'=>$base->dbGetOne("select nama_supp from mst_supplier where TRIM(kode_supp)=TRIM('{$rs->fields['kode_supp']}')"),
              
        'VKODE_BRGA'=>$rs->fields['kode_brg_app'],
        'VKODEBRGASLIA'=>$rs->fields['kode_brg_app'],
        'VITEMA'=>$base->dbGetOne("select nama_brg from mst_barang where kode_brg='{$rs->fields['kode_brg_app']}'"),
        'VJMLA'=>$rs->fields['jumlah_app'],
        'VSATA'=>$rs->fields['satuan_app'],
        'VHRGA'=>number_format($rs->fields['harga_app'],0,'',''),
        'VTOTA'=> number_format($subtot_after_discount,0,'',''),
                //TASK :: ALL SUPPLIER
                'VSUPA'=> $rs->fields['kode_supp_app'] == '' ? $base->dbGetOne("select nama_supp from mst_supplier where TRIM(kode_supp)=TRIM('SCMM')") : $base->dbGetOne("select nama_supp from mst_supplier where TRIM(kode_supp)=TRIM('{$rs->fields['kode_supp_app']}')"),
                'VKODESUPA'=>$rs->fields['kode_supp_app'] == '' ? 'SCMM' : $rs->fields['kode_supp_app'],
                //TASK :: ALL SUPPLIER
        'VDIS'  =>$vdis,
        'VCAPEX'  =>($rs->fields['is_capex']=='t')?'t':'f',
        'VGAM'=>($rs->fields['is_capex']=='t')?'<img src="images/icon/ceklist.gif" width="12" height="12" align="absmiddle" />':'-',
        'VAPPDESC'=>$rs->fields['app_desc'],
        'VKODEGKRUANGAN'=>$rs->fields['kode_gk_ruangan'],
        'VRUANGAN'=>$base->dbGetOne("select otoritas_d from mst_otoritas_d where kode_otoritas_d='{$rs->fields['kode_gk_ruangan']}'"),
        'VNOPR'=>$rs->fields['nomorpr_d'],
        'VNOMORPROLD'=>$rs->fields['nomorpr_d_old'],
        'VSTATUSITEM'=>$rs->fields['status_item'],
        'VSTOK_SEL' =>($sql_stok=='')?0:$sql_stok,
        'VDISCOUNT'=>(is_null($rs->fields['discount']))? 0:$rs->fields['discount'],
        //'VCLASS'=>($rs->fields['status_item']==1)?'bgcolor="#FFCC00"':'',
        'VCLASS'=>($rs->fields['status_item']==1)?'class="urgent"':'',
        'VKODE_SATUANA' =>($this->get_var('pr')=='yes')?$rs->fields['satuan_app']:$rs->fields['satuan'],//add icep 240414
        'SID'   => MYSID,//add icep 240414
        'VISIKECIL' => $rs->fields['isikecil'],//add icep 240414
                'VAPIDD'=> $rs->fields['apidd'],
                'alasan_pembelian'=> $rs->fields['alasan_pembelian'],
      ));
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
      $k++;
    //  } 
    } //end while
    
    if($this->get_var('pr')=='yes')
    {
      $tpl->assign(array(
        'VTOTAPP_AFTER_DISC'=>$totPr,
        'VTOTPND_AFTER_DISC'=>'0',
        'VTOTREJ_AFTER_DISC'=>'0',
        'VTOTAPP'           =>$totPr,
        'VTOTPND'           =>'0',
        'VTOTREJ'           =>'0',
        'VTOTPR'            =>$totPr,
        'VTOTPR_AFTER_DISC' =>$totPr,
        'VTOTDISC'          =>'0'
      ));
    } 
    else
    {
      $tpl->assign(array(
        'VTOTAPP_AFTER_DISC'=>$tot_app,
        'VTOTPND_AFTER_DISC'=>$tot_pan,
        'VTOTREJ_AFTER_DISC'=>$tot_can,
        'VTOTAPP'           =>$tot_app+$tot_disc_app,
        'VTOTPND'           =>$tot_pan+$tot_disc_pan,
        'VTOTREJ'           =>$tot_can+$tot_disc_can,
        'VTOTPR'            =>$tot_app+$tot_pan+$tot_can+($tot_disc_app+$tot_disc_pan+$tot_disc_can),
        'VTOTPR_AFTER_DISC' =>$tot_pr,
        //'VTOTPR_AFTER_DISC' =>$tot_app+$tot_pan+$tot_can,
        'VTOTDISC'          =>$tot_disc_app+$tot_disc_pan+$tot_disc_can
      ));
    }
    /* /isi tambah barang
      $sql = "SELECT satuan,trim(both ' ' from kode_satuan) as kode_satuan FROM mst_satuan";
        $rs  = $base->dbquery($sql);
        $tpl->assign(array(
        'CBSAT' =>$rs->getMenu2('kode_satuan','',false,false,0,'class="textbox"'),
        'Pilihan_Item'=>$base->getlang('Pilihan Item'),
        ));
    */    
    $this->tpl = $tpl;
  }/*}}}*/
    
    
 function sub_approval_process_action_org4may2009($base) /*{{{*/
    {
      //$base->db->debug = true;
    $tpl = &$base->_get_tpl("pharmacy_approval_process.html");
    $dp = new DateParse;
    
    
    if ($this->get_var(aptype)==2){
      $judul='Technical Expert Approval';
      $app='TECHNICAL EXPERT';
      $vdis='disabled';}
    if ($this->get_var(aptype)==3){
      $judul='FINANCE MANAGER Approval';
      $app='FINANCE MANAGER';
      $vdis='';}
    if ($this->get_var(aptype)==4){
      $judul='C E O Approval';
      $app='C E O';
      $vdis='';}
        
    $tpl->assign(array(
      'JUDUL_APPROVAL'  =>$base->getlang($judul),
      'VAPP'            =>$this->get_var(aptype),
      'SID'             =>MYSID,
      'VAPPDONE'        =>$this->get_var(strapiddone),
      'VAPTYPE'         =>$this->get_var(aptype),
      'Tanggal'         =>$base->getlang('Tanggal'),
      'Keterangan'      =>$base->getlang('Keterangan'),
      'Ruang'           =>$base->getlang('Ruang'),
      'User'            =>$base->getlang('User'),
      'Kode_Item'       =>$base->getlang('Kode Item'),
      'Jumlah'          =>$base->getlang('Jumlah'),
      'Satuan'          =>$base->getlang('Satuan'),
      'Ruangan'         =>$base->getlang('Ruang'),
      'VKET'            =>'',
      'APP'             =>$app,
      'VAPIDDONE'       =>$this->get_var(apiddone),
      
      ));
    
    $sql="select a.*,b.otoritas_d,c.name_real from spb_gudang_kecil a,mst_otoritas_d b,person c where a.kode_gk=b.kode_otoritas_d and a.create_id=c.pid and kode_spbgk='".$this->get_var(nomorpr)."'";
    $rs = $base->dbquery($sql);
    
    $tpl->assign(array(
      'VPR'   =>$rs->fields['kode_spbgk'],
      'VTGLR'   =>$dp->dbtstamp2string($rs->fields['tgl_spbgk']),
      'VRUANGR' =>$rs->fields['otoritas_d'],
      'VUSERR'  =>$rs->fields['name_real'],
      'VKETR'   =>$rs->fields['keterangan'],
      ));   
    
    $tpl->defineDynamicBlock(array('row'));
    
    $tpl->assign(array(
      'SID'     =>MYSID,
      'Kode_Item'   =>$base->getlang('Kode Item'),
      'Nama_Item'   =>$base->getlang('Nama Item'),
      'Kode_Satuan' =>$base->getlang('Kode Satuan'),
      'jml'     =>$base->getlang('Jumlah'),
      'Requested_items'=>$base->getlang('Requested Items'),
      'Approved_items'=>$base->getlang('Approved Items'),
      'Harga'     =>$base->getlang('Harga'),
      'Sub_Total'   =>$base->getlang('Sub Total'),
      'Supplier'    =>$base->getlang('Supplier'),
      ));
    
    $apid=$this->get_var(apid);
    
    //die($apid);
    
    $apid_parent=$this->get_var(apid_parent);
    
    $aptype=$this->get_var(aptype);
    
    $apiddone=$this->get_var(apiddone);
    
    $sql = "select a.*,b.nama_brg,c.nomorpr,c.total_pr from
          approval_proses_d a,mst_barang b,approval_proses c where a.apid=c.apid 
          and a.kode_brg=b.kode_brg and a.apid='{$apid}' order by a.apidd  ";

    
    
    //pak jul 78: STOK TERAKHIR - stok_gudang_kecil
    //hARGA TERAKHIR - stb_gudang_kecil_d
    
    //if($rs->EOF) // jika belom
    //  {
        /*
        if ($aptype==2){$sql.=" and a.apid='{$apid}' order by a.apidd )" ;}
        elseif ($aptype==3){
          //$apidp=$base->dbgetone("select approval_type from approval_proses where apid='{$apid}'");
          // if ($apidp=='1'){
            $sql= "
            (select a.*,b.nama_brg,b.kode_brg_asli,c.nomorpr,c.total_pr from
            approval_proses_d a,mst_barang b,approval_proses c where a.apid=c.apid 
            and a.kode_brg=b.kode_brg and a.apid='{$apid}' 
            --and is_capex='t' and a.is_proccesed='t'
            order by is_capex asc,a.apidd)";}
           //else{$sql.=" and a.apid='{$apid}' order by a.apidd)";} 
          }
        elseif ($aptype==4){$sql.=" and a.apid='{$apid}' order by is_capex asc,a.apidd)";}
        */
    //    $notyet=true; 
    //  } 
    //else
    //  { 
                //echo('sudah');
    //      $sql="select a.*,b.nama_brg,c.keterangan,c.approval_date,c.total_app,total_reject,c.apidd_parent,
    //      total_pending,total_pr,b.kode_brg_asli,c.nomorpr from
    //      approval_proses_d a,mst_barang b,approval_proses c where a.apid=c.apid and a.kode_brg=b.kode_brg and
    //       a.apid='{$apid}'";
          /*if ($this->get_var(aptype)==2){$sql.=" c.apid_parent='{$apid}' and is_capex='f' order by a.apidd )" ;}
          elseif ($this->get_var(aptype)==3)
          { //if ($rs->fields['is_proseste']=='t') 
            //  {$sql.=" c.apid_parent='{$apid}' order by is_capex,a.apidd)";}
            //else
            $sql.=" c.apid='{$apiddone}' order by is_capex,a.apidd)";
            $notyet=false;
          }
          elseif ($this->get_var(aptype)==4){$sql.=" a.apid='{$apiddone}' order by is_capex asc,a.apidd)";
          }*/
      //    $notyet=false;  
    //  } 

        $rs=$base->dbquery($sql);
        
        #echo $sql;
        
        if ($rs->EOF) {$tpl->assign('row',"<tr><td colspan='16'>".$base->getLang('Data tidak ditemukan')."</td></tr>");}
        
        $tgl = explode(' ',$rs->fields['approval_date']);
        $tgl = explode('-',$tgl[0]);
        $dd = ($tgl[2]=='')?date('d'):$tgl[2];
        $mm = ($tgl[1]=='')?date('m'):$tgl[1];
        $yy = ($tgl[0]=='')?date('Y'):$tgl[0];
        
        $d1 = $dp->get_combo_option_date($d11=$this->get_var('d1',$dd));
        $m1 = $dp->get_combo_option_month($m11=$this->get_var('m1',$mm));
        $y1 = $dp->get_combo_option_year($y11=$this->get_var('y1',$yy),date('Y')-1,date('Y')+1);
          
        $tpl->assign(array(
          'VAPID_PARENT'    =>$this->get_var(apid),//$rs->fields['apid'],
          'VAPID'           =>$rs->fields['apid'],//$rs->fields['apid'],
          'VKET'            =>$rs->fields['keterangan'],
          'VJMLROW'         =>$rs->RecordCount(),
          'D1'              =>$d1,
          'M1'              =>$m1,
          'Y1'              =>$y1,
          ));
    
        $k=1;
    
        $tot_pr=0;$tot_app=0;$tot_pan=0;$tot_can=0;
        $tot_disc_app = 0; $tot_disc_pr = 0;
        $tot_disc_can = 0; $tot_disc_pan = 0;
    
        while(!$rs->EOF)
          {
            //===============
            $subtot_after_discount = ($rs->fields['jumlah']*($rs->fields['harga_app'] - $rs->fields['discount_app']));
            $tot_disc = ($rs->fields['jumlah'] * $rs->fields['discount_app']);
            //===============

              if (substr($rs->fields['apidd_app_type'],1,1)== 'a')
              {
                $tot_app=($tot_app)+$rs->fields['subtotal_app'];
                $tot_disc_app += $tot_disc;
              }
              elseif(substr($rs->fields['apidd_app_type'],1,1)== 'b')
              {
                $tot_pan=($tot_pan)+$rs->fields['subtotal_app'];
                $tot_disc_pan += $tot_disc;
              }
              else
              {
                $tot_can=($tot_can)+$rs->fields['subtotal_app'];
                $tot_disc_can += $tot_disc;
              }
              
              
              $isa='';$isb='';$isc='';$va='';$vb='';$vc='';
              if ($rs->fields['apidd_app_type'] == '1a'){$isa='Checked'; $va='a';}
              elseif ($rs->fields['apidd_app_type'] == '1b'){$isb='Checked';$vb='b';}
              elseif ($rs->fields['apidd_app_type'] == '1c'){$isc='Checked';$vc='c';}
              elseif ($rs->fields['apidd_app_type'] == '2a'){$isa='Checked';$va='a';}
              elseif ($rs->fields['apidd_app_type'] == '2b'){$isb='Checked';$vb='b';}
              elseif ($rs->fields['apidd_app_type'] == '2c'){$isc='Checked';$vc='c';}           
              elseif ($rs->fields['apidd_app_type'] == '3a'){$isa='Checked';$va='a';}
              elseif ($rs->fields['apidd_app_type'] == '3b'){$isb='Checked';$vb='b';}
              elseif ($rs->fields['apidd_app_type'] == '3c'){$isc='Checked';$vc='c';} 
              elseif ($rs->fields['apidd_app_type'] == '4a'){$isa='Checked';$va='a';}
              elseif ($rs->fields['apidd_app_type'] == '4b'){$isb='Checked';$vb='b';}
              elseif ($rs->fields['apidd_app_type'] == '4c'){$isc='Checked';$vc='c';} 
            
              $sql = "SELECT kode_satuan,kode_satuan FROM barang_satuan where kode_brg='".$rs->fields['kode_brg']."'";
              $rss  = $base->dbquery($sql);
              //echo($rs->fields['apidd_parent'].'<br>');
                        
                        

            $tpl->AssignDynamic('row', array(
              //'CBSAT' =>$rss->getMenu2('satuan_app['.$k.']',$rs->fields['kode_satuan'],false,false,0,'class="textbox"'),
              'VNO'=>$k,
              'VOK'=>$isa,
              'VPND'=>$isb,
              'VCNL'=>$isc,
              'VA'=>$va,
              'VB'=>$vb,
              'VC'=>$vc,
              'VKODE_BRG'=>$rs->fields['kode_brg'],
              'VKODE_SAT'=>$rs->fields['satuan'],
              'VKODE_SUPP'=>$rs->fields['kode_supp'],
              'VDISCOUNT'=>$rs->fields['discount'],
              'VDISC'=>$rs->fields['discount_app'],
              'VHARGA'=>$rs->fields['harga'],
              'VJUMLAH'=>$rs->fields['jumlah'],
              'VSUBTOTAL'=>$rs->fields['subtotal'],
              
              'VAPIDD_PARENT'=>$apidparent,
              //'VAPIDD_PARENT'=>$rs->fields['apidd_parent'],
              
              'VKODE'=>$rs->fields['kode_brg'],
              'VKODEBRGASLI'=>$rs->fields['kode_brg'],
              'VITEM'=>$rs->fields['nama_brg'],
              'VJMLR'=>$rs->fields['jumlah'],
              'VSATR'=>$rs->fields['satuan'],
              'VHRGR'=>$rs->fields['harga'],
              'VTOTR'=>$rs->fields['subtotal'],
              'VSUPR'=>$base->dbGetOne("select nama_supp from mst_supplier where kode_supp='{$rs->fields['kode_supp']}'"),
              
              'VKODE_BRGA'=>$rs->fields['kode_brg_app'],
              'VKODEBRGASLIA'=>$rs->fields['kode_brg_app'],
              'VITEMA'=>$base->dbGetOne("select nama_brg from mst_barang where kode_brg='{$rs->fields['kode_brg_app']}'"),
              'VJMLA'=>$rs->fields['jumlah_app'],
              'VSATA'=>$rs->fields['satuan_app'],
              'VHRGA'=>$rs->fields['harga_app'],
              'VTOTA'=> $subtot_after_discount,
              'VSUPA'=>$base->dbGetOne("select nama_supp from mst_supplier where kode_supp='{$rs->fields['kode_supp_app']}'"),
              'VKODESUPA'=>$rs->fields['kode_supp_app'],
              'VDIS'  =>$vdis,
              'VCAPEX'  =>($rs->fields['is_capex']=='t')?'t':'f',
              'VGAM'=>($rs->fields['is_capex']=='t')?'<img src="images/icon/ceklist.gif" width="12" height="12" align="absmiddle" />':'-',
              'VAPPDESC'=>$rs->fields['app_desc'],
              'VKODEGKRUANGAN'=>$rs->fields['kode_gk_ruangan'],
              'VRUANGAN'=>$base->dbGetOne("select otoritas_d from mst_otoritas_d where kode_otoritas_d='{$rs->fields['kode_gk_ruangan']}'"),
              'VNOPR'=>$rs->fields['nomorpr_d'],
              'VNOMORPROLD'=>$rs->fields['nomorpr_d_old'],
              'VSTATUSITEM'=>$rs->fields['status_item'],
              'VDISCOUNT'=>(is_null($rs->fields['discount']))? 0:$rs->fields['discount'],
              //'VCLASS'=>($rs->fields['status_item']==1)?'bgcolor="#FFCC00"':'',
              'VCLASS'=>($rs->fields['status_item']==1)?'class="urgent"':'',
              ));
              $tpl->parseConcatDynamic('row');
              $rs->moveNext();
        $k++;
    //  } 
    } //end else if
    $tpl->assign(array(
        'VTOTAPP_AFTER_DISC'=>$tot_app,
        'VTOTPND_AFTER_DISC'=>$tot_pan,
        'VTOTREJ_AFTER_DISC'=>$tot_can,
        'VTOTAPP'=>$tot_app+$tot_disc_app,
        'VTOTPND'=>$tot_pan+$tot_disc_pan,
        'VTOTREJ'=>$tot_can+$tot_disc_can,
        'VTOTPR' =>$tot_app+$tot_pan+$tot_can+($tot_disc_app+$tot_disc_pan+$tot_disc_can),
        'VTOTPR_AFTER_DISC' =>$tot_app+$tot_pan+$tot_can,
        'VTOTDISC' =>$tot_disc_app+$tot_disc_pan+$tot_disc_can,
    ));
    /* /isi tambah barang
      $sql = "SELECT satuan,trim(both ' ' from kode_satuan) as kode_satuan FROM mst_satuan";
        $rs  = $base->dbquery($sql);
        $tpl->assign(array(
        'CBSAT' =>$rs->getMenu2('kode_satuan','',false,false,0,'class="textbox"'),
        'Pilihan_Item'=>$base->getlang('Pilihan Item'),
        ));
    */    
        $this->tpl = $tpl;
    }/*}}}*/   
    
  
  function sub_approval_process_act_old($base) /*{{{*/
  {
      $data=$this->P;
      //print_r($data);
      //die();
      //$sql="select apid_parent from approval_proses where apid_parent='{$data['apid']}' and is_proccesed_all='t'";
      //$rs=$base->dbquery($sql);
      //if ($rs->RecordCount()>0)
      //if($data['apiddone']!='')
      //{
        //echo($data['apid_parent']);
        //die();
        if ($this->get_var(aptype)==2)
        {$sql="select apid from approval_proses where  apid='{$data['apid_parent']}' and is_done_te='t' ";}
        else
        {$sql="select apid_parent from approval_proses where apid_parent='{$data['apid']}' and is_proccesed_all='t'";}
          $rs=$base->dbquery($sql);
          if ($rs->RecordCount()>0){
        die("<script language='javascript'>alert('Nomor PR Sudah
            DiSetujui');window.location.replace('?mod=purchasing&cmd=list_outstanding&aptype="
            .$data['aptype']."&".MYSID."');</script>");}
      //}
      

      $tgl=$data['y1'].'-'.$data['m1'].'-'.$data['d1'];
      $rs=$base->dbquery("select nextval('approval_proses_apid_seq') as kode");
          $kode_apid =$rs->fields['kode'];
        if ($this->get_var(aptype)==2){$status_app = 2;}
          if ($this->get_var(aptype)==3){$status_app = 3;}
      if ($this->get_var(aptype)==4){$status_app = 4;}
      
      
      if ($data['btndraft']=='save draft')
        {
          $sql="select * from approval_proses where apid='{$data['apid']}' and approval_type='{$status_app}'";
          $rs=$base->dbquery($sql);
          if ($rs->RecordCount()>=1){$is_add='0';}
          else{$is_add='1';}
          $is_draft=true;
        }
      elseif($data['btnfinal']=='save final') 
        { 
          $sql="select * from approval_proses where apid='{$data['apid']}' and approval_type='{$status_app}'";
          $rs=$base->dbquery($sql);
          if ($rs->RecordCount()>=1){$is_add='0';}
          else{$is_add='1';}
          $is_draft=false;
        }
      
      $adapending=false;
      
      for($i=1;$i<=$data['jmlrow'];$i++)
        {
          if ($data['CHK'][$i]=='b')
            {
              $adapending=true;
              break;
            }
        }
        
        if($is_add=='0')
            {
              $kode_apid=$data['apid'];//$data['apid'];
              $sql_add = "Update approval_proses set approval_date='{$tgl}',keterangan='{$data['keterangan']}',
              modify_id='{$_SESSION['userdata']->
              pid}',total_pr='{$data['total_pr']}',total_app='{$data['total_app']}',
              total_reject='{$data['total_reject']}',total_pending='{$data['total_pending']}'";
              if ($is_draft==true)
                {
                  $sql_add.=",is_proccesed_all='f' ";
                  if ($status_app == 2){$sql_add.=",is_approve_te='1' ";}
                }
              else 
                {
                    
                  if ($adapending==false)     
                    {$sql_add.=",is_proccesed_all='t' ";}
                  else
                    {$sql_add.=",is_proccesed_all='f' ";}
                    
                  if ($status_app == 2){$sql_add.=",is_approve_te='1' ";}
                }
              $sql_add.= " where apid='{$data['apid']}'";
              $sqli[0]=$sql_add;
              $sqli[1] = "delete from approval_proses_d where apid='{$data['apid']}'";
            }
        else
            {
              $kode_app = $this->_get_kode_app($base,$this->get_var(aptype));

              $sql_add = "Insert Into approval_proses(apid,nomorpr,approval_date,keterangan,create_id,modify_id,
              total_pr,total_app,approval_type,total_reject,total_pending,apid_parent,is_proccesed_all,str_apid ";
              if ($status_app == 2){$sql_add.=",is_approve_te)";}
              else{$sql_add.=")";}
              
              $sql_add.="values('{$kode_apid}','{$data['nomorpr']}','{$tgl}','{$data['keterangan']}'
                    ,'{$_SESSION['userdata']->pid}','{$_SESSION['userdata']->
                    pid}','{$data['total_pr']}','{$data['total_app']}','{$status_app}',";
              if ($is_draft==true)
                { $sql_add.="'{$data['total_reject']}','{$data['total_pending']}',
                  '{$data['apid_parent']}','f','{$kode_app}' ";
                  if ($status_app == 2){$sql_add.=",'1')";}
                  else{$sql_add.=")";}
                }
              else
                { 
                  
                  if ($adapending==false)     
                    {$sql_add.="'{$data['total_reject']}','{$data['total_pending']}',
                    '{$data['apid_parent']}','t','{$kode_app}'";}
                  else
                    {$sql_add.="'{$data['total_reject']}','{$data['total_pending']}',
                    '{$data['apid_parent']}','f','{$kode_app}'";}
                  
        //$sql_add.="'{$data['total_reject']}','{$data['total_pending']}','{$data['apid_parent']}','t','{$kode_app}'";
                  if ($status_app == 2){$sql_add.=",'1')";}
                  else{$sql_add.=")";}
                }
              $sqli[0]=$sql_add;  
              
            }
        //print_r($sqli[0]);
        //die();
      // insert detail
      
      for($i=1;$i<=$data['jmlrow'];$i++)
        {$apidd_type_app=$status_app.$data['CHK'][$i];
        $z=$z+($i+1);
        $sqli[$i+1]="Insert Into approval_proses_d(apid,kode_brg,satuan,jumlah,
        harga,subtotal,kode_supp,jumlah_app,harga_app,subtotal_app,kode_supp_app,apidd_app_type,is_proccesed
        ,apidd_parent,is_capex,app_desc,kode_gk_ruangan,nomorpr_d,status_item,kode_brg_app,
        satuan_app,nomorpr_d_old,discount,discount_app)
        values('{$kode_apid}',
        '{$data['kode_brg'][$i]}','{$data['satuan'][$i]}','{$data['jumlah'][$i]}','{$data['harga'][$i]}'
        ,'{$data['subtotal'][$i]}','{$data['kode_supp'][$i]}','{$data['jumlah_app'][$i]}','{$data['harga_app'][$i]}'
        ,'{$data['subtotal_app'][$i]}','{$data['kode_supp_app'][$i]}','{$apidd_type_app}','t'
        ,'{$data['apidd_parent'][$i]}','{$data['is_capex'][$i]}','{$data['app_desc'][$i]}'
        ,'{$data['kode_gk_ruangan'][$i]}','{$data['nomorpr_d'][$i]}'
        ,'{$data['status_item'][$i]}','{$data['kode_brg_app'][$i]}','{$data['satuan_app'][$i]}'
        ,'{$data['nomorpr_d_old'][$i]}','{$data['discount'][$i]}','{$data['discount_app'][$i]}')";
        
        
      }//end for detail
      
      for($k=1;$k<=$data['jmlrow'];$k++)
      { 
        if (($status_app == 2) and ($is_draft==false) )
        {
          $z=$z+1;
          $sqli[$z]="Update approval_proses_d set kode_brg_app='{$data['kode_brg_app'][$k]}'
                ,harga_app='{$data['harga_app'][$k]}',subtotal_app='{$data['subtotal_app'][$k]}'
                ,discount_app='{$data['discount_app'][$k]}'
                ,kode_supp_app='{$data['kode_supp_app'][$k]}',app_desc='{$data['app_desc'][$k]}'
                where apidd='{$data['apidd_parent'][$k]}'";
        }
      } 
      
      if ($is_draft==false)
        {
          if ($status_app == 2)
            { 
              if ($adapending==false) 
                {$sqli[$z+1]="Update approval_proses set is_approve_te=2 where approval_type=1 and
                nomorpr='{$data['nomorpr']}'";}
            }
        } 
      //echo "<pre>";print_r($sqli);echo "</pre>";exit;
      /*for($i=0;$i<=500;$i++)
      {
      print_r('<br>'.$i."==".$sqli[$i]);
      }
      die();
      */
      $this->kcfg['soft_error'] = true;
      $base->db->beginTrans();
      $ok = true;
        foreach ($sqli as $k=>$v)
        {
          if (!$ok) break;
          $sql = $v;
          $ok = $base->dbquery($sql);
        }
        if (!$ok)
        {
          $errmsg = $base->db->errorMsg();
          $tpl = $base->getMessagePage($base->getLang('Error: ').$errmsg);
          $base->db->rollbackTrans();
        }
        else
        {
          $tpl = $base->getMessagePage($base->getLang('Proses Approval Selesai.'));
          $base->db->commitTrans();
        }
        $this->kcfg['soft_error'] = false;
        $this->tpl = $tpl;
        
  }/*}}}*/

  function sub_approval_process_act($base) /*{{{*/
  {
    $data=$this->P;
           
    // $base->db->debug =true;

    $apptipe=$this->get_var(aptype);
    
    if ($this->get_var(aptype)==2)
    {$sql="select apid from approval_proses where  apid='{$data['apid_parent']}' and is_done_te='t' ";}
    elseif ($this->get_var(pr)!='yes')
    {$sql="select apid_parent from approval_proses where apid_parent='{$data['apid']}' and is_proccesed_all='t'";}
    else
    {$sql="select apid from approval_proses where 1=2";}//get empty record
    $rs=$base->dbquery($sql);
    
    if ($rs->RecordCount()>0 AND $apptipe!=4 ){
    die("<script language='javascript'>alert('Nomor PR Sudah
            DiSetujui');window.location.replace('?mod=purchasing&cmd=list_outstanding&aptype="
            .$data['aptype']."&".MYSID."');</script>");}
    
    $current_edit_pr = $base->dbQuery("SELECT a.modify_time, b.name_real, a.kode_spbgk FROM spb_gudang_kecil a, person b WHERE kode_spbgk='".$data['nomorpr']."' AND a.modify_id=b.pid LIMIT 1");
    
    if($current_edit_pr->fields['kode_spbgk']=='')
    die('<script language="javascript">
                window.alert(\'PR telah dihapus. Proses approval ditolak ! \');                                     
                window.location.replace(\'?mod=approval_purchasing&cmd=list_outstandingpr&ordertype=approval&aptype='.$apptipe.'&'.MYSID.'\');
        </script>');
    
    if(($this->get_var('last_update_pr')!=$current_edit_pr->fields['modify_time']) AND ($apptipe==1))
    die('<script language="javascript">
                window.alert(\'User '.strtoupper($current_edit_pr->fields['name_real']).' telah melakukan perubahan pada item-item PR. Proses approval harus diulang ! \');                                     
                window.location.replace(\'?mod=approval_purchasing&cmd=list_outstandingpr&ordertype=approval&aptype='.$apptipe.'&'.MYSID.'\');
        </script>');
        
    //}
             
    //$tgl=$data['y1'].'-'.$data['m1'].'-'.$data['d1'];
    $tgl = $this->get_var('tgl1').date(' H:i:s');
    $rs=$base->dbquery("select max(apid) as kode FROM approval_proses");
    $kode_apid =$rs->fields['kode']+1;
    //if ($this->get_var(aptype)==1){$status_app = 1;} 
    if ($this->get_var(aptype)==1){$status_app = 3;}//loncat ke 3, yang 1 sama 2 di skip 
    if ($this->get_var(aptype)==2){$status_app = 2;}
    if ($this->get_var(aptype)==3){$status_app = 3;}
    if ($this->get_var(aptype)==4){$status_app = 4;}
         
    if ($data['btnClick']=='draft')
    {
        if($this->get_var('pr')=='yes')
            $sql="select * from approval_proses where 1=2"; //get empty record
        else
            $sql="select * from approval_proses where apid='{$data['apid']}' and approval_type='{$status_app}'";
        $rs=$base->dbquery($sql);
        if ($rs->RecordCount()>=1)
            $is_add='0';
        else
            $is_add='1';
        $is_draft=true;
    }
    elseif($data['btnClick']=='final')
    {
        if($this->get_var('pr')=='yes')
            $sql="select * from approval_proses where 1=2"; //get empty record
        else
            $sql="select * from approval_proses where apid='{$data['apid']}' and approval_type='{$status_app}'";
        $rs=$base->dbquery($sql);
        if ($rs->RecordCount()>=1)
            $is_add='0';
        else
        $is_add='1';
        $is_draft=false;
    }
            
    $adapending=false;
        
    for($i=1;$i<=$data['jmlrow'];$i++)
    {
        if ($data['CHK'][$i]=='b')
            {
                $adapending=true;
                break;
            }
    }
               
    //BEGIN : cv 010217 cek double approve PR
    if($this->get_var('pr')=='yes' && $is_add==1){
      //echo " cek double";
      $sql_cekpr = "SELECT * FROM approval_proses WHERE  approval_type='".$status_app."' AND nomorpr='".$data['nomorpr']."' ";
      $rs_cekpr=$base->dbquery($sql_cekpr);
        if ($rs_cekpr->RecordCount()>=1){
          if($apptipe=='1')
            $app_bagian = 'Kepala Gudang / Kepala Logistik';
          else if ($apptipe=='4')
            $app_bagian = 'Kepala Instalasi';

          die('<script language="javascript">
                window.alert(\'PR '.$data['nomorpr'].' sudah di approve oleh '.$app_bagian.' (Double approval). Proses approval ditolak ! \');                                     
                window.location.replace(\'?mod=approval_purchasing&cmd=list_outstandingpr&ordertype=approval&aptype='.$apptipe.'&'.MYSID.'\');
          </script>');
        }
    }
    //END : cv 010217 cek double approve PR
 
    if($is_add=='0')
    {
        $kode_apid=$data['apid'];//$data['apid'];
        $sql_add = "Update approval_proses set approval_date='{$tgl}',keterangan='{$this->get_var('keterangan')}',
        modify_id='{$_SESSION['userdata']->
        pid}',total_pr='{$data['total_pr']}',total_app='{$data['total_app']}',
        total_reject='{$data['total_reject']}',total_pending='{$data['total_pending']}'";
        if ($is_draft==true)
        {
            $sql_add.=",is_proccesed_all='f' ";
            if ($status_app == 2){$sql_add.=",is_approve_te='1' ";}
        }
        else 
        {
                
            if ($adapending==false)         
                {$sql_add.=",is_proccesed_all='t' ";}
            else
                {$sql_add.=",is_proccesed_all='f' ";}
                
            if ($status_app == 2){$sql_add.=",is_approve_te='1' ";}
        }
        $sql_add.= " where apid='{$data['apid']}'";
        $sqli[0]=$sql_add;
        $sqli[1] = "DELETE FROM approval_proses_d WHERE apid='{$data['apid']}'";
    }
    else
    {
        $kode_app = $this->_get_kode_app($base,$this->get_var(aptype));

        $sql_add = "Insert Into approval_proses(apid,nomorpr,approval_date,keterangan,create_id,modify_id,
        total_pr,total_app,approval_type,total_reject,total_pending,is_proccesed_all,str_apid ";
        if ($status_app == 2){$sql_add.=",is_approve_te)";}
        else{$sql_add.=")";}
        
        $sql_add.="values('{$kode_apid}','{$data['nomorpr']}','{$tgl}','{$data['keterangan']}'
                    ,'{$_SESSION['userdata']->pid}','{$_SESSION['userdata']->
                    pid}','{$data['total_pr']}','{$data['total_app']}','{$status_app}',";
        if ($is_draft==true)
        {   $sql_add.="'{$data['total_reject']}','{$data['total_pending']}','f','{$kode_app}' ";
            if ($status_app == 2){$sql_add.=",'1')";}
            else{$sql_add.=")";}
        }
        else
        {   
            
            if ($adapending==false)         
                {$sql_add.="'{$data['total_reject']}','{$data['total_pending']}','t','{$kode_app}'";}
            else
                {$sql_add.="'{$data['total_reject']}','{$data['total_pending']}','f','{$kode_app}'";}
            
            //$sql_add.="'{$data['total_reject']}','{$data['total_pending']}','{$data['apid_parent']}','t','{$kode_app}'";
            if ($status_app == 2){$sql_add.=",'1')";}
            else{$sql_add.=")";}
        }
        $sqli[0]=$sql_add;  
        
    }
    //print_r($sqli[0]);
    //die();
    // insert detail
    $z=0;
    for($i=1;$i<=$data['jmlrow'];$i++)
    {
        $apidd_type_app=$status_app.$data['CHK'][$i];
        $z=$z+($i+1);
        // icep, tambah {$data['discount_persen'][$i]}
        $sqli[$i+1]="Insert Into approval_proses_d(apid,kode_brg,satuan,jumlah,
        harga,subtotal,kode_supp,jumlah_app,harga_app,subtotal_app,kode_supp_app,apidd_app_type,is_proccesed
        ,apidd_parent,is_capex,app_desc,kode_gk_ruangan,nomorpr_d,status_item,kode_brg_app,
        satuan_app,nomorpr_d_old,discount,discount_app,disc_persen_app)
        values('{$kode_apid}',
        '{$data['kode_brg'][$i]}','{$data['satuan'][$i]}','{$data['jumlah'][$i]}','{$data['harga'][$i]}'
        ,'{$data['subtotal'][$i]}','{$data['kode_supp'][$i]}','{$data['jumlah_app'][$i]}','{$data['harga_app'][$i]}'
        ,'{$data['subtotal_app'][$i]}','{$data['kode_supp_app'][$i]}','{$apidd_type_app}','t'
        ,'{$data['apidd_parent'][$i]}','{$data['is_capex'][$i]}','{$data['app_desc'][$i]}'
        ,'{$data['kode_gk_ruangan'][$i]}','{$data['nomorpr_d'][$i]}'
        ,'{$data['status_item'][$i]}','{$data['kode_brg_app'][$i]}','{$data['satuan_app'][$i]}'
        ,'{$data['nomorpr_d_old'][$i]}','{$data['discount'][$i]}','{$data['discount_app'][$i]}','{$data['discount_persen'][$i]}')";
        
        #echo $sqli[$i+1];
        
        
    }//end for detail
            
            
    for($k=1;$k<=$data['jmlrow'];$k++)
    {   
        if (($status_app == 2) and ($is_draft==false) )
        {
            $z=$z+1;
            $sqli[$z]="Update approval_proses_d set kode_brg_app='{$data['kode_brg_app'][$k]}'
                    ,harga_app='{$data['harga_app'][$k]}',subtotal_app='{$data['subtotal_app'][$k]}'
                            ,discount_app='{$data['discount_app'][$k]}'
                    ,kode_supp_app='{$data['kode_supp_app'][$k]}',app_desc='{$data['app_desc'][$k]}'
                    ,disc_persen_app='{$data['discount_persen'][$k]}'
                    where apidd='{$data['apidd_parent'][$k]}'";
        }
    }   
            
    if ($is_draft==false)
    {
        if ($adapending==false) 
        {
            $sqli[$z+1]="UPDATE spb_gudang_kecil SET status=0 WHERE kode_spbgk='{$data['nomorpr']}'";
            $z=$z+1;
        }
        if ($status_app == 2)
        { 
          if ($adapending==false)  {
            $sqli[$z+1]="Update approval_proses set is_approve_te=2 where approval_type=1 and nomorpr='{$data['nomorpr']}'";
          }
        }
    }
            
    //var_dump($sqli);
    // $base->array_trans_execute($sqli,true);
            
    $this->kcfg['soft_error'] = true;
    $base->db->beginTrans();
    $base->dbQuery($this->sql_lock);
    $ok = true;
            
    foreach ($sqli as $k=>$v)
    {
      if (!$ok) break;
      $sql = $v;
      if($sql!='')
      $ok = $base->dbquery($sql);
      
    }

    if($base->db->debug==true)
    {
        $base->db->rollbackTrans();
         die("DEBUG");
    }

    if (!$ok)
    {
      $errmsg = $base->db->errorMsg();
      $tpl = $base->getMessagePage($base->getLang('Error: ').$errmsg);
      $base->db->rollbackTrans();
    }
    else
    {
        //$base->db->rollbackTrans();   
        $base->db->commitTrans();   
    
        echo"<script language='javascript'>location.replace('".$kcfg['url']."index.php?mod=purchasing&cmd=list_outstandingpr&ordertype=approval&aptype=".$apptipe."');</script>";
    }
                
    $this->kcfg['soft_error'] = false;
    $this->tpl = $tpl;
                
  }/*}}}*/
  
  function sub_approval_process_act_oldd($base) /*{{{*/
  {
         $data=$this->P;
       
            #$base->db->debug =true;
 
        $apptipe=$this->get_var(aptype);
        
        if ($this->get_var(aptype)==2)
        {$sql="select apid from approval_proses where  apid='{$data['apid_parent']}' and is_done_te='t' ";}
        elseif ($this->get_var(pr)!='yes')
        {$sql="select apid_parent from approval_proses where apid_parent='{$data['apid']}' and is_proccesed_all='t'";}
                else
                {$sql="select apid from approval_proses where 1=2";}//get empty record
          $rs=$base->dbquery($sql);
                
          if ($rs->RecordCount()>0 AND $apptipe!=4 ){
        die("<script language='javascript'>alert('Nomor PR Sudah
            DiSetujui');window.location.replace('?mod=purchasing&cmd=list_outstanding&aptype="
            .$data['aptype']."&".MYSID."');</script>");}
                
                $current_edit_pr = $base->dbQuery("SELECT a.modify_time, b.name_real, a.kode_spbgk FROM spb_gudang_kecil a, person b WHERE kode_spbgk='".$data['nomorpr']."' AND a.modify_id=b.pid LIMIT 1");
                
                if($current_edit_pr->fields['kode_spbgk']=='')
                die('<script language="javascript">
              window.alert(\'PR telah dihapus. Proses approval ditolak ! \');                   
              window.location.replace(\'?mod=approval_purchasing&cmd=list_outstandingpr&ordertype=approval&aptype='.$apptipe.'&'.MYSID.'\');
          </script>');
                
                if(($this->get_var('last_update_pr')!=$current_edit_pr->fields['modify_time']) AND ($apptipe==1))
                die('<script language="javascript">
              window.alert(\'User '.strtoupper($current_edit_pr->fields['name_real']).' telah melakukan perubahan pada item-item PR. Proses approval harus diulang ! \');                   
              window.location.replace(\'?mod=approval_purchasing&cmd=list_outstandingpr&ordertype=approval&aptype='.$apptipe.'&'.MYSID.'\');
          </script>');
                    
      //}
             
      //$tgl=$data['y1'].'-'.$data['m1'].'-'.$data['d1'];
      $tgl = $this->get_var('tgl1').date(' H:i:s');
          $rs=$base->dbquery("select max(apid) as kode FROM approval_proses");
          $kode_apid =$rs->fields['kode']+1;
          //if ($this->get_var(aptype)==1){$status_app = 1;} 
    if ($this->get_var(aptype)==1){$status_app = 4;}//loncat ke 3, yang 1 sama 2 di skip 
      if ($this->get_var(aptype)==2){$status_app = 2;}
          if ($this->get_var(aptype)==3){$status_app = 3;}
    if ($this->get_var(aptype)==4){$status_app = 4;}
         
      if ($data['btnClick']=='draft')
        {
            if($this->get_var('pr')=='yes')
                        $sql="select * from approval_proses where 1=2"; //get empty record
                    else
              $sql="select * from approval_proses where apid='{$data['apid']}' and approval_type='{$status_app}'";
          $rs=$base->dbquery($sql);
          if ($rs->RecordCount()>=1)
                        $is_add='0';
          else
                        $is_add='1';
          $is_draft=true;
        }
      elseif($data['btnClick']=='final')
        {
            if($this->get_var('pr')=='yes')
                        $sql="select * from approval_proses where 1=2"; //get empty record
                    else
              $sql="select * from approval_proses where apid='{$data['apid']}' and approval_type='{$status_app}'";
          $rs=$base->dbquery($sql);
          if ($rs->RecordCount()>=1)
                        $is_add='0';
          else
                    $is_add='1';
          $is_draft=false;
        }
      
      $adapending=false;
    
      for($i=1;$i<=$data['jmlrow'];$i++)
        {
          if ($data['CHK'][$i]=='b')
            {
              $adapending=true;
              break;
            }
        }
        
        if($is_add=='0')
        {
          $kode_apid=$data['apid'];//$data['apid'];
          $sql_add = "Update approval_proses set approval_date='{$tgl}',keterangan='{$this->get_var('keterangan')}',
          modify_id='{$_SESSION['userdata']->
          pid}',total_pr='{$data['total_pr']}',total_app='{$data['total_app']}',
          total_reject='{$data['total_reject']}',total_pending='{$data['total_pending']}'";
          if ($is_draft==true)
            {
              $sql_add.=",is_proccesed_all='f' ";
              if ($status_app == 2){$sql_add.=",is_approve_te='1' ";}
            }
          else 
            {
                
              if ($adapending==false)     
                {$sql_add.=",is_proccesed_all='t' ";}
              else
                {$sql_add.=",is_proccesed_all='f' ";}
                
              if ($status_app == 2){$sql_add.=",is_approve_te='1' ";}
            }
          $sql_add.= " where apid='{$data['apid']}'";
          $sqli[0]=$sql_add;
          $sqli[1] = "DELETE FROM approval_proses_d WHERE apid='{$data['apid']}'";
        }
        else
        {
          $kode_app = $this->_get_kode_app($base,$this->get_var(aptype));

          $sql_add = "Insert Into approval_proses(apid,nomorpr,approval_date,keterangan,create_id,modify_id,
          total_pr,total_app,approval_type,total_reject,total_pending,is_proccesed_all,str_apid ";
          if ($status_app == 2){$sql_add.=",is_approve_te)";}
          else{$sql_add.=")";}
          
          $sql_add.="values('{$kode_apid}','{$data['nomorpr']}','{$tgl}','{$data['keterangan']}'
                ,'{$_SESSION['userdata']->pid}','{$_SESSION['userdata']->
                pid}','{$data['total_pr']}','{$data['total_app']}','{$status_app}',";
          if ($is_draft==true)
            { $sql_add.="'{$data['total_reject']}','{$data['total_pending']}','f','{$kode_app}' ";
              if ($status_app == 2){$sql_add.=",'1')";}
              else{$sql_add.=")";}
            }
          else
            { 
              
              if ($adapending==false)     
                {$sql_add.="'{$data['total_reject']}','{$data['total_pending']}','t','{$kode_app}'";}
              else
                {$sql_add.="'{$data['total_reject']}','{$data['total_pending']}','f','{$kode_app}'";}
              
    //$sql_add.="'{$data['total_reject']}','{$data['total_pending']}','{$data['apid_parent']}','t','{$kode_app}'";
              if ($status_app == 2){$sql_add.=",'1')";}
              else{$sql_add.=")";}
            }
          $sqli[0]=$sql_add;  
          
        }
        //print_r($sqli[0]);
        //die();
      // insert detail
           $z=0;
      for($i=1;$i<=$data['jmlrow'];$i++)
        {$apidd_type_app=$status_app.$data['CHK'][$i];
        $z=$z+($i+1);
        // icep, tambah {$data['discount_persen'][$i]}
        $sqli[$i+1]="Insert Into approval_proses_d(apid,kode_brg,satuan,jumlah,
        harga,subtotal,kode_supp,jumlah_app,harga_app,subtotal_app,kode_supp_app,apidd_app_type,is_proccesed
        ,apidd_parent,is_capex,app_desc,kode_gk_ruangan,nomorpr_d,status_item,kode_brg_app,
        satuan_app,nomorpr_d_old,discount,discount_app,disc_persen_app)
        values('{$kode_apid}',
        '{$data['kode_brg'][$i]}','{$data['satuan'][$i]}','{$data['jumlah'][$i]}','{$data['harga'][$i]}'
        ,'{$data['subtotal'][$i]}','{$data['kode_supp'][$i]}','{$data['jumlah_app'][$i]}','{$data['harga_app'][$i]}'
        ,'{$data['subtotal_app'][$i]}','{$data['kode_supp_app'][$i]}','{$apidd_type_app}','t'
        ,'{$data['apidd_parent'][$i]}','{$data['is_capex'][$i]}','{$data['app_desc'][$i]}'
        ,'{$data['kode_gk_ruangan'][$i]}','{$data['nomorpr_d'][$i]}'
        ,'{$data['status_item'][$i]}','{$data['kode_brg_app'][$i]}','{$data['satuan_app'][$i]}'
        ,'{$data['nomorpr_d_old'][$i]}','{$data['discount'][$i]}','{$data['discount_app'][$i]}','{$data['discount_persen'][$i]}')";
        
        #echo $sqli[$i+1];
        
        
      }//end for detail
      
            
      for($k=1;$k<=$data['jmlrow'];$k++)
      { 
        if (($status_app == 2) and ($is_draft==false) )
        {
          $z=$z+1;
          $sqli[$z]="Update approval_proses_d set kode_brg_app='{$data['kode_brg_app'][$k]}'
              ,harga_app='{$data['harga_app'][$k]}',subtotal_app='{$data['subtotal_app'][$k]}'
                          ,discount_app='{$data['discount_app'][$k]}'
              ,kode_supp_app='{$data['kode_supp_app'][$k]}',app_desc='{$data['app_desc'][$k]}'
              ,disc_persen_app='{$data['discount_persen'][$k]}'
              where apidd='{$data['apidd_parent'][$k]}'";
        }
      } 
      
      if ($is_draft==false)
      {
                if ($adapending==false) 
                    {
                        $sqli[$z+1]="UPDATE spb_gudang_kecil SET status=0 WHERE kode_spbgk='{$data['nomorpr']}'";
                        $z=$z+1;
                    }
        if ($status_app == 2)
        { 
        if ($adapending==false) 
            {$sqli[$z+1]="Update approval_proses set is_approve_te=2 where approval_type=1 and
                                  nomorpr='{$data['nomorpr']}'";}
        }
            }
            
            //var_dump($sqli);
            
      $this->kcfg['soft_error'] = true;
      $base->db->beginTrans();
            $base->dbQuery($this->sql_lock);
      $ok = true;
            
        foreach ($sqli as $k=>$v)
        {
          if (!$ok) break;
          $sql = $v;
                  if($sql!='')
          $ok = $base->dbquery($sql);
                  
        }
        if (!$ok)
        {
          $errmsg = $base->db->errorMsg();
          $tpl = $base->getMessagePage($base->getLang('Error: ').$errmsg);
          $base->db->rollbackTrans();
        }
        else
        {
                    //$base->db->rollbackTrans();   
            $base->db->commitTrans(); 
        
            echo"<script language='javascript'>location.replace('".$kcfg['url']."index.php?mod=purchasing&cmd=list_outstandingpr&ordertype=approval&aptype=".$apptipe."');</script>";
        }
                
        $this->kcfg['soft_error'] = false;
        $this->tpl = $tpl;
        
  }/*}}}*/
    
    function sub_approval_process_act_OLD13Agsts2010($base) /*{{{*/
  {
      $data=$this->P;
    
           //$base->db->debug =true;
 
        $apptipe=$this->get_var(aptype);
        
        if ($this->get_var(aptype)==2)
        {$sql="select apid from approval_proses where  apid='{$data['apid_parent']}' and is_done_te='t' ";}
        elseif ($this->get_var(pr)!='yes')
        {$sql="select apid_parent from approval_proses where apid_parent='{$data['apid']}' and is_proccesed_all='t'";}
                else
                {$sql="select apid from approval_proses where 1=2";}//get empty record
          $rs=$base->dbquery($sql);
          if ($rs->RecordCount()>0){
        die("<script language='javascript'>alert('Nomor PR Sudah
            DiSetujui');window.location.replace('?mod=purchasing&cmd=list_outstanding&aptype="
            .$data['aptype']."&".MYSID."');</script>");}
      //}
       
      $tgl=$data['y1'].'-'.$data['m1'].'-'.$data['d1'];
      $rs=$base->dbquery("select max(apid) as kode FROM approval_proses");
          $kode_apid =$rs->fields['kode']+1;
            if ($this->get_var(aptype)==1){$status_app = 1;} 
        if ($this->get_var(aptype)==2){$status_app = 2;}
          if ($this->get_var(aptype)==3){$status_app = 3;}
      if ($this->get_var(aptype)==4){$status_app = 4;}
         
      if ($data['btndraft']=='Save Draft')
        {
            if($this->get_var('pr')=='yes')
                        $sql="select * from approval_proses where 1=2"; //get empty record
                    else
              $sql="select * from approval_proses where apid='{$data['apid']}' and approval_type='{$status_app}'";
          $rs=$base->dbquery($sql);
          if ($rs->RecordCount()>=1){$is_add='0';}
          else{$is_add='1';}
          $is_draft=true;
        }
      elseif($data['btnfinal']=='Process')  
        { 
            if($this->get_var('pr')=='yes')
                        $sql="select * from approval_proses where 1=2"; //get empty record
                    else
              $sql="select * from approval_proses where apid='{$data['apid']}' and approval_type='{$status_app}'";
          $rs=$base->dbquery($sql);
          if ($rs->RecordCount()>=1){$is_add='0';}
          else{$is_add='1';}
          $is_draft=false;
        }
      
      $adapending=false;
    
      for($i=1;$i<=$data['jmlrow'];$i++)
        {
          if ($data['CHK'][$i]=='b')
            {
              $adapending=true;
              break;
            }
        }
        
        if($is_add=='0')
            {
              $kode_apid=$data['apid'];//$data['apid'];
              $sql_add = "Update approval_proses set approval_date='{$tgl}',keterangan='{$this->get_var('keterangan')}',
              modify_id='{$_SESSION['userdata']->
              pid}',total_pr='{$data['total_pr']}',total_app='{$data['total_app']}',
              total_reject='{$data['total_reject']}',total_pending='{$data['total_pending']}'";
              if ($is_draft==true)
                {
                  $sql_add.=",is_proccesed_all='f' ";
                  if ($status_app == 2){$sql_add.=",is_approve_te='1' ";}
                }
              else 
                {
                    
                  if ($adapending==false)     
                    {$sql_add.=",is_proccesed_all='t' ";}
                  else
                    {$sql_add.=",is_proccesed_all='f' ";}
                    
                  if ($status_app == 2){$sql_add.=",is_approve_te='1' ";}
                }
              $sql_add.= " where apid='{$data['apid']}'";
              $sqli[0]=$sql_add;
              $sqli[1] = "DELETE FROM approval_proses_d WHERE apid='{$data['apid']}'";
            }
        else
            {
              $kode_app = $this->_get_kode_app($base,$this->get_var(aptype));

              $sql_add = "Insert Into approval_proses(apid,nomorpr,approval_date,keterangan,create_id,modify_id,
              total_pr,total_app,approval_type,total_reject,total_pending,apid_parent,is_proccesed_all,str_apid ";
              if ($status_app == 2){$sql_add.=",is_approve_te)";}
              else{$sql_add.=")";}
              
              $sql_add.="values('{$kode_apid}','{$data['nomorpr']}','{$tgl}','{$data['keterangan']}'
                    ,'{$_SESSION['userdata']->pid}','{$_SESSION['userdata']->
                    pid}','{$data['total_pr']}','{$data['total_app']}','{$status_app}',";
              if ($is_draft==true)
                { $sql_add.="'{$data['total_reject']}','{$data['total_pending']}',
                  '{$data['apid_parent']}','f','{$kode_app}' ";
                  if ($status_app == 2){$sql_add.=",'1')";}
                  else{$sql_add.=")";}
                }
              else
                { 
                  
                  if ($adapending==false)     
                    {$sql_add.="'{$data['total_reject']}','{$data['total_pending']}',
                    '{$data['apid_parent']}','t','{$kode_app}'";}
                  else
                    {$sql_add.="'{$data['total_reject']}','{$data['total_pending']}',
                    '{$data['apid_parent']}','f','{$kode_app}'";}
                  
        //$sql_add.="'{$data['total_reject']}','{$data['total_pending']}','{$data['apid_parent']}','t','{$kode_app}'";
                  if ($status_app == 2){$sql_add.=",'1')";}
                  else{$sql_add.=")";}
                }
              $sqli[0]=$sql_add;  
              
            }
        //print_r($sqli[0]);
        //die();
      // insert detail
           $z=0;
      for($i=1;$i<=$data['jmlrow'];$i++)
        {$apidd_type_app=$status_app.$data['CHK'][$i];
        $z=$z+($i+1);
        $sqli[$i+1]="Insert Into approval_proses_d(apid,kode_brg,satuan,jumlah,
        harga,subtotal,kode_supp,jumlah_app,harga_app,subtotal_app,kode_supp_app,apidd_app_type,is_proccesed
        ,apidd_parent,is_capex,app_desc,kode_gk_ruangan,nomorpr_d,status_item,kode_brg_app,
        satuan_app,nomorpr_d_old,discount,discount_app)
        values('{$kode_apid}',
        '{$data['kode_brg'][$i]}','{$data['satuan'][$i]}','{$data['jumlah'][$i]}','{$data['harga'][$i]}'
        ,'{$data['subtotal'][$i]}','{$data['kode_supp'][$i]}','{$data['jumlah_app'][$i]}','{$data['harga_app'][$i]}'
        ,'{$data['subtotal_app'][$i]}','{$data['kode_supp_app'][$i]}','{$apidd_type_app}','t'
        ,'{$data['apidd_parent'][$i]}','{$data['is_capex'][$i]}','{$data['app_desc'][$i]}'
        ,'{$data['kode_gk_ruangan'][$i]}','{$data['nomorpr_d'][$i]}'
        ,'{$data['status_item'][$i]}','{$data['kode_brg_app'][$i]}','{$data['satuan_app'][$i]}'
        ,'{$data['nomorpr_d_old'][$i]}','{$data['discount'][$i]}','{$data['discount_app'][$i]}')";
        
        #echo $sqli[$i+1];
        
        
      }//end for detail
      
            
      for($k=1;$k<=$data['jmlrow'];$k++)
      { 
        if (($status_app == 2) and ($is_draft==false) )
        {
          $z=$z+1;
          $sqli[$z]="Update approval_proses_d set kode_brg_app='{$data['kode_brg_app'][$k]}'
                ,harga_app='{$data['harga_app'][$k]}',subtotal_app='{$data['subtotal_app'][$k]}'
                ,discount_app='{$data['discount_app'][$k]}'
                ,kode_supp_app='{$data['kode_supp_app'][$k]}',app_desc='{$data['app_desc'][$k]}'
                where apidd='{$data['apidd_parent'][$k]}'";
        }
      } 
      
      if ($is_draft==false)
      {
                if ($adapending==false) 
                    {
                        $sqli[$z+1]="UPDATE spb_gudang_kecil SET status=0 WHERE kode_spbgk='{$data['nomorpr']}'";
                        $z=$z+1;
                    }
        if ($status_app == 2)
        { 
        if ($adapending==false) 
            {$sqli[$z+1]="Update approval_proses set is_approve_te=2 where approval_type=1 and
                                  nomorpr='{$data['nomorpr']}'";}
        }
            }
            
            //var_dump($sqli);
            
      $this->kcfg['soft_error'] = true;
      $base->db->beginTrans();
      $ok = true;
            
        foreach ($sqli as $k=>$v)
        {
          if (!$ok) break;
          $sql = $v;
                  if($sql!='')
          $ok = $base->dbquery($sql);
                  
        }
        if (!$ok)
        {
          $errmsg = $base->db->errorMsg();
          $tpl = $base->getMessagePage($base->getLang('Error: ').$errmsg);
          $base->db->rollbackTrans();
        }
        else
        {
          //$tpl = &$base->_get_tpl("pharmacy_approval_main.html");
                 //$base->db->rollbackTrans();   
         $base->db->commitTrans();  
          ///$tpl = $base->getMessagePage($base->getLang('Proses Approval Selesai.'));
          ///$tpl = $base->get_refresh_page($kcfg['url']."index.php?mod=purchasing&cmd=list_outstandingpr&ordertype=approval&aptype=2&" . MYSID);
            
          echo"<script language='javascript'>location.replace('".$kcfg['url']."index.php?mod=purchasing&cmd=list_outstandingpr&ordertype=approval&aptype=".$apptipe."');</script>";
         
          exit;
         
          
        }
                
        $this->kcfg['soft_error'] = false;
        $this->tpl = $tpl;
        
  }/*}}}*/
  
  function _get_kode_app($base,$aptype)/*{{{*/
  {
      if ($aptype==1){$strkode ='KB'.date('y').date('m');}
    if ($aptype==2){$strkode ='TE'.date('y').date('m');}
    if ($aptype==3){$strkode ='FM'.date('y').date('m');}
    if ($aptype==4){$strkode ='CE'.date('y').date('m');}
    $sql="select max(substr(str_apid,7)) as kode from approval_proses where str_apid like '".$strkode."%'";
    $rs=$base->dbquery($sql);
    if ($rs->EOF){$strkode.='00001';}
        else
           {
        $No = (is_null($rs->fields['kode']))? 1:($rs->fields['kode'])+1;
              if ($No < 10){$strkode.='0000'.$No;}
              elseif ($No < 100){$strkode.='000'.$No;}
              elseif ($No < 1000){$strkode.='00'.$No;}
              elseif ($No < 10000){$strkode.='0'.$No;}
              else {$strkode.=$No;}
      } 
      return $strkode;
  }/*}}}*/
  
  function sub_popup_select_te($base)/*{{{*/
    {
        $tpl = $base->_get_tpl('select_te.html');
        $tpl->defineDynamicBlock(array('row'));
        $sql = "SELECT b.pid, a.tename, c.name_real  
                FROM technical_expert a 
                    LEFT JOIN technical_expert_member b ON b.teid = a.teid
                    LEFT JOIN person c ON c.pid = b.pid
                ORDER BY a.tename";
        /*         
      $p = new TeraNavbar($base,'row');
        $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
        $rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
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
        */
        $rs = $base->dbquery($sql);
        if ($rs->EOF)
        {
            $tpl->assign('row','');
        }
        $no=1;
        while (!$rs->EOF)
        {
            if($rs->fields['pid']=='' OR $rs->fields['name_real']=='')
                $button = "<input type='button' class='buttons' value='Select' onClick=\"pesan('{$rs->fields['tename']}');\">";
            else
                $button = "<input type='button' class='buttons' value='Select' onClick=\"window.opener.getTE('{$rs->fields['pid']}','{$rs->fields['name_real']}');input_kode();\">";
            
            $tpl->AssignDynamic('row', array(
                'VNO'     => $no++, 
                'VUNIT'   => $rs->fields['tename'],
                'VNAME'   => $rs->fields['name_real'],
                'VPID'    => $rs->fields['pid'],
                'VBUTTON' => $button
        ));
            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
        }
 
        $this->tpl = $tpl;
    }
    
  function sub_popup_select_supp_approval($base)/*{{{*/
  {
    //$base->db->debug=true;
  $tpl = $base->_get_tpl('select_supp_approval.html');
  $tpl->defineDynamicBlock(array('row')); 
  $key      = $this->get_var('key');
    $nama_brg = $this->get_var('nama_brg');
    $kode_brg = $this->get_var('kode_brg');
    $ind      = $this->get_var('i');
    
    $addsql ="";
  if($key!='') 
        // $addsql = " WHERE LOWER(e.nama_supp) LIKE LOWER('%{$key}%')";
        $addsql = " AND LOWER(e.nama_supp) LIKE LOWER('%{$key}%')";
    
    $sql = "SELECT *, COALESCE(harga_default,harga_beli) AS harga_item, e.kode_supp As kodesupp FROM mst_supplier e LEFT JOIN
            (
            SELECT DISTINCT ON (c.kode_brg,c.coid) 
                c.kode_brg, c.coid, d.kode_satuan, d.harga_beli
                ,((c.debet+c.other_value)/(COALESCE(c.vol*e.isikecil,1))) AS harga_grn
                , (((c.other_value/(COALESCE(c.vol*e.isikecil,1)))/(((CASE WHEN c.debet+c.other_value = 0 THEN 1 ELSE c.debet+c.other_value END)/COALESCE(c.vol*e.isikecil,1)))*100)) AS disc
                , (c.other_value/(COALESCE(c.vol*e.isikecil,1))) AS diskon
                , (c.debet/COALESCE(c.vol*e.isikecil,1)) AS after_disc, bbb.tgl
            FROM gl_transdetail c,mst_barang d, barang_satuan e,                
                (SELECT MAX(DATE(bb.trans_date)) AS tgl, bb.kode_brg, bb.coid
                 FROM gl_transdetail bb 
                 WHERE bb.gttid=5 GROUP BY bb.coid,bb.kode_brg) bbb
            WHERE DATE(c.trans_date)=bbb.tgl AND c.coid=bbb.coid AND c.kode_brg=bbb.kode_brg AND bbb.kode_brg='{$kode_brg}'
                 AND c.gttid=5 AND c.kode_brg IS NOT NULL AND c.kode_satuan IS NOT NULL AND c.kode_gk IS NOT NULL AND c.reff_date IS NOT NULL
                 AND c.kode_brg=d.kode_brg AND d.kode_brg=e.kode_brg AND c.kode_satuan=e.kode_satuan   
                 AND c.vol > 0             
            ) f ON (e.coid=f.coid)
            LEFT JOIN 
            (SELECT kode_supp, kode_brg, harga AS harga_default, disc_persen AS disc_default FROM obatsupplier) g ON(TRIM(g.kode_supp)=TRIM(e.kode_supp) AND g.kode_brg='{$kode_brg}')
            WHERE e.is_aktif IS TRUE {$addsql}              
            --ORDER BY tgl, e.nama_supp
      ORDER BY harga_grn 
  ";      
                   
  #$rs = $base->dbQuery($sql);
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
  if ($rs->EOF) 
        $tpl->assign('row',"<tr><td colspan='7'>".$base->getLang('Data tidak ditemukan')."</td></tr>");
  else 
    {
        //$discpersen = ($rs->fields['diskon']/$rs->fields['harga_dasar'])*100;
    while(!$rs->EOF)
    {
      $coa_name = $base->dbGetOne("SELECT coaname FROM gl_coa where coaid=".$rs->fields['coaid_ap']);
      $tpl->assignDynamic('row',array(
          'VTGL_GRN'    => ($rs->fields['tgl']=='')?'':date('d-M-Y',strtotime($rs->fields['tgl'])),
          'SUP'       => $rs->fields['nama_supp'],
          'COA'         => '<br><p1 style="color:red"> [ '.$coa_name.' ] </p1>',
          'VHARGA_VIEW' => number_format($rs->fields['harga_default'],2,',','.'),
          'VHARGA'      => $rs->fields['harga_default'],
                    'VDISC'       => number_format($rs->fields['disc_default'],2,',','.')*1,
                    'VDISCS'      => ($rs->fields['disc_default']=='')?'0':$rs->fields['disc_default'],
                    'VHARGA_GRN'  => number_format($rs->fields['harga_grn'],2,',','.')*1,
                    'VHARGA_USED' => ($rs->fields['harga_grn']=='')?$rs->fields['harga_default']:$rs->fields['harga_grn'],
          'HD'        => $rs->fields['harga_dasar'],
          'KSUP'        => trim($rs->fields['kodesupp']),
                    'VDISKON_GRN' => number_format($rs->fields['diskon'],2,',','.')*1,
                    'VAFTER_DISC' => number_format($rs->fields['after_disc'],2,',','.')*1,
                    'VDISC_GRN'   => ($rs->fields['disc']=='')?'0':number_format($rs->fields['disc'],2,'.',',')*1,
          'VIND'        => $ind,
        ));
  
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }
    }
    
    $tpl->assign(array(
            'VKODE_ITEM'     => $kode_brg,
            'VITEM'          => $base->dbGetOne("SELECT nama_brg FROM mst_barang WHERE kode_brg='{$kode_brg}'"),
            'Cari Supplier'  => $base->getLang('Cari Supplier'),
            'Nama Supplier'  => $base->getLang('Nama Supplier'),
            'Kode Item'      => $base->getLang('Kode Item'),
            'Nama Item'      => $base->getLang('Nama Item'),
            'Tgl GRN'      => $base->getLang('Tgl GRN'),
            'Kode GRN'       => $base->getLang('Kode GRN'),
            'Nama Supplier'  => $base->getLang('Nama Supplier'),
            'Harga'          => $base->getLang('Harga'),
            'Diskon'       => $base->getLang('Diskon'),
            'Setelah Diskon' => $base->getLang('Setelah Diskon'),
            'Action'         => $base->getLang('Action'),
            'Tutup'          => $base->getLang('Tutup')   
    ));
      
  $this->tpl = $tpl;
  }/*}}}*/

function sub_popup_select_item_approval($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('select_mst_barang_approval.html');
    $tpl->defineDynamicBlock(array('row'));
  $ind=$this->get_var('i');
  
  $tpl->assign('VII',$ind);
    //$base->db->debug = true;
    $keyw = strtoupper($this->get_var('keyw',''));
    $sql = "SELECT * FROM (SELECT kode_brg,nama_brg,kode_satuan,get_satuan(kode_brg) AS allsatuan,harga_beli,harga_dasar   
          FROM  mst_barang 
          WHERE   kode_brg LIKE '%%{$keyw}%%' OR UPPER(nama_brg) LIKE '%%{$keyw}%%' 
          ORDER BY kode_brg 
          LIMIT   300) x ";
  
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

    if ($rs->EOF)
    {
      $tpl->assign('row','');
    }
  $k=1;
    while (!$rs->EOF)
    {
      //---
      $sql_sat = "SELECT b.kode_satuan,b.satuan FROM barang_satuan a,mst_satuan b WHERE a.kode_satuan=b.kode_satuan AND a.kode_brg='{$rs->fields['kode_brg']}'";
      $rs_sat = $base->dbquery($sql_sat);
      /*
      $sats = '';
      while (!$rs_sat->EOF)
      {
        $sats .= ",'{$rs_sat->fields['kode_satuan']}','{$rs_sat->fields['satuan']}'";
        $rs_sat->moveNext();
      }
      //---
      $nm_brg = $rs->fields['nama_brg'];
          $allsat = $rs->fields['allsatuan'];
          $psat = ",'".str_replace(" ","','",trim($allsat))."'";

        if ($psat == ",''")
        {
        $psat = ",'{$rs->fields['kode_satuan']}'";
        $allsat = trim($rs->fields['kode_satuan']);
        }
      
      if(($rs->RecordCount()==1)&&($this->get_var('auto')=='t'))
      {
      $kode="'{$rs->fields['kode_brg']}' {$sats},'".htmlentities($nm_brg)."'";
      $script="<script language=\"JavaScript\">";
      $script.="window.opener.list_cbsatuan(".$ind.");";
      $script.="window.close();";
      $script.="</script>";
      die($script);
      }
      */

      $tpl->AssignDynamic('row', array(
      'VKODEBRG'  => $rs->fields['kode_brg'],
      'VKODEASLI' => $rs->fields['kode_brg'],
      'VHARGA'  => ($rs->fields['harga_beli']==0)?$rs->fields['harga_dasar']:$rs->fields['harga_beli'],
      'VNAMABRG'  =>$rs->fields['nama_brg'] ,
      'VKODEBRGASLI'  => $rs->fields['kode_brg'],
      'VKODE'   => $rs->fields['kode_brg'],
      //'VKODES'  => 'BEBEL',//"'{$rs->fields['kode_brg']}' {$sats},'".htmlentities($nm_brg)."'",
      //paste_barang('{VKODEBRG}','{VKODEBRGASLI}','{VNAMABRG}',{VHARGA},{VI})
      'VKODES'=> "'".$ind."',"."'{$rs->fields['kode_brg']}' {$sats},'".htmlentities($nm_brg)."'".",'{$rs->fields['kode_brg']}','{$rs->fields['harga_beli']}'",
      'VITEM'   => $rs->fields['nama_brg'] ,
      //'VSAT'    => $allsat,
      'VSAT'    => $rs_sat->getMenu2('satuan_app['.$k++.']',$rs->fields['kode_satuan'],false,false,0,'class="textbox"'),
      'VKODESAT'  => trim($rs->fields['kode_satuan']),
      //'VKONVERSI' => $base->dbGetOne("select isi_kecil from barang_satuan where kode_brg='{$rs->fields['kode_brg']}' and kode_satuan='{$rs->fields['kode_satuan']}'"),
      'VI'    => $ind,
      ));
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }

    $this->tpl = $tpl;
  }/*}}}*/

///// dari sini ke bawah ada di medical_depot.inc.php

function sub_popup_select_item_for_po($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('select_barang_for_po.html');
    $tpl->defineDynamicBlock(array('row'));
  $ind=$this->get_var('i');
  $kode_supp_app=$this->get_var('kode_supp');
  $urgent=$this->get_var('urgent');
  $reguler=$this->get_var('reguler'); 
  $sqp = "select nama_supp, kode_supp from mst_supplier order by nama_supp";
  $rp = $base->dbQuery($sqp);
  
  
  $tpl->assign(array(
    'SID' => MYSID,
    'VSUPP' =>$rp->getMenu2('kode_supp', $this->get_var('kode_supp',trim($ri->fields['kode_supp'])),true,false,0,'class="textbox"'),
  ));
    //$base->db->debug = true;
    $keyw = strtoupper($this->get_var('keyw',''));
    $sql = " SELECT a.kode_brg,a.nama_brg,b.satuan as kode_satuan,
        a.harga_beli,a.harga_dasar,b.jumlah,b.jumlah_app,b.jumlah_order_po,c.nomorpr,b.apidd,b.kode_supp FROM mst_barang a,approval_proses_d b,approval_proses c
        where a.kode_brg=b.kode_brg and b.apid=c.apid and b.jumlah_app>jumlah_order_po and b.apidd_app_type='4a'  ";
    if ($urgent!='' and $reguler!=''){ $sql.=" and (status_item=1 or status_item=2) ";
      $vcu='checked="checked"';
      $vcr='checked="checked"';}
    elseif ($urgent!=''){$sql.=" and status_item=1";$vcu='checked="checked"';}
    elseif ($reguler!=''){$sql.=" and status_item=2";$vcr='checked="checked"';}
    $sql.=" and b.is_proccesed='t' and UPPER(a.nama_brg) LIKE '%%{$keyw}%%' and trim(kode_supp_app) like '%%{$kode_supp_app}%%' 
      ORDER BY b.kode_supp_app,kode_brg,nomorpr";
    $tpl->assign(array(
      'VCU'=>$vcu,
      'VCR'=>$vcr,
    ));
      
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

    if ($rs->EOF)
    {
      $tpl->assign('row','');
    }
  $i=0;
    while (!$rs->EOF)
    {
      $nm_brg = $rs->fields['nama_brg'];
      $tpl->AssignDynamic('row', array(
      'VKODEBRG'  => $rs->fields['kode_brg'],
      'VKODEASLI' => $rs->fields['kode_brg'],
      'VHARGA'  => ($rs->fields['harga_beli']==0)?$rs->fields['harga_dasar']:$rs->fields['harga_beli'],
      'VNAMABRG'  => $nm_brg ,
      'VKODEBRGASLI'  => $rs->fields['kode_brg'],
      'VKODE'   => $rs->fields['kode_brg'],
      'VKODES'  => "'{$rs->fields['kode_brg']}' {$sats},'".htmlentities($nm_brg)."'",
      'VITEM'   => $nm_brg ,
      'VSAT'    => $rs->fields['kode_satuan'],
      'VQTY'    => $rs->fields['jumlah_app']-$rs->fields['jumlah_order_po'],
      'VNO'   => $i++,
      'VNOPR'   => $rs->fields['nomorpr'],
      'VHARGA'  => ($rs->fields['harga_beli']==0)?$rs->fields['harga_dasar']:$rs->fields['harga_beli'],
      'VAPIDD'  => $rs->fields['apidd'],
      'VSUPPNAME' => $base->dbGetOne("select nama_supp from mst_supplier where kode_supp='{$rs->fields['kode_supp_app']}'"),
      ));
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }

    $this->tpl = $tpl;
  }/*}}}*/

function sub_create_po($base)
  {   
    
  
  $tpl = $base->_get_tpl('pharmacy_depot_pengadaan_edit.html');
  $tpl->defineDynamicBlock('row');
  $dp=new Dateparse;
  $kode_brg=$this->get_var(kode_brg);
  $jml=$this->get_var(jml);
  $jml_order=$this->get_var(jml_order);
  $kode_sat=$this->get_var(kodesat);
  $kode_brg_asli=$this->get_var(kode_brg_asli);
  $nama_brg=$this->get_var(nama_brg);
  
  $_SESSION['frmmain']=$this->P;
  if ($this->get_var(status)=='add')
    {
      $_SESSION['barangpo'][$kode_brg]['kode_brg']=$kode_brg;
      $_SESSION['barangpo'][$kode_brg]['kode_brg_asli']=$kode_brg_asli;
      $_SESSION['barangpo'][$kode_brg]['nama_brg']=$nama_brg;
      $_SESSION['barangpo'][$kode_brg]['jml']=$jml;
      $_SESSION['barangpo'][$kode_brg]['jml_order']=$jml_order;
      $_SESSION['barangpo'][$kode_brg]['kodesat']=$kode_sat;
      $_SESSION['barangpo'][$kode_brg]['harga']=$this->get_var(harga);
      $_SESSION['barangpo'][$kode_brg]['apidd']=$this->get_var(apidd);
    } 
  else
  {
    //print_r($kode_brg);
    unset($_SESSION['barangpo'][$kode_brg]);
  }
  
  
  $i=1; $totalnya=0;
  $xx='f';
  foreach($_SESSION['barangpo'] as $k => $v)
    {
     if (is_array($_SESSION['barangpo'][$k]))  
        {
        
          foreach($_SESSION['barangpo'][$k] as $kk => $vv)
            {
            $xx='t';
            $tpl->assignDynamic('row', array(
              'VNORM'   =>$i,
              'VKODEASLI' =>$_SESSION['barangpo'][$k]['kode_brg_asli'],
              'VITEM' =>$_SESSION['barangpo'][$k]['nama_brg'],
              'VKODE' =>$_SESSION['barangpo'][$k]['kode_brg'],
              'VKSAT' =>$_SESSION['barangpo'][$k]['kodesat'],
              'VBYK'  =>$_SESSION['barangpo'][$k]['jml_order'],
              'VHARGA'  =>$_SESSION['barangpo'][$k]['harga'],
              'VSUBTOT' =>$_SESSION['barangpo'][$k]['harga']*$_SESSION['barangpo'][$k]['jml_order'],
              'VREMOVE'=>'<input type="button" name="removeitem" value="remove" class="buttons" onclick="remove_item('."'".$_SESSION['barangpo'][$k]['kode_brg']."'".');">',
              'VAPIDD'  =>$_SESSION['barangpo'][$k]['apidd'],
              ));
            
            }
            $totalnya=$totalnya+$_SESSION['barangpo'][$k]['harga']*$_SESSION['barangpo'][$k]['jml_order'] ;
            $i++;
            $tpl->parseConcatDynamic('row');
        } 
    }
  if($xx=='f'){$tpl->assign('row','');}
  $header = 'Add';

  $sqp = "select nama_supp, kode_supp from mst_supplier order by nama_supp";
  $rp = $base->dbQuery($sqp);
  
  $tgl = explode(' ',$ri->fields['tgl_spbgb']);
  $tgl = explode('-',$tgl[0]);
  $dd = ($tgl[2]=='')?date('d'):$tgl[2];
  $mm = ($tgl[1]=='')?date('m'):$tgl[1];
  $yy = ($tgl[0]=='')?date('Y'):$tgl[0];
    $d = $this->get_var('d',$dd);
    $m = $this->get_var('m',$mm);
    $y = $this->get_var('y',$yy);
    $optd  = $dp->get_combo_option_date($d);
    $optm  = $dp->get_combo_option_month($m);
    $opty  = $dp->get_combo_option_year($y,date('Y')-1,date('Y')+1);  
  $i=$i-1;
  $tpl->assign(array(
    'LIST'    =>  $header."&nbsp;".''.$base->getLang('Pengadaan').'',
    'TGL_PO'  =>  $base->getLang('Tanggal PO'),
    'RUANG'   =>  $base->getLang('Ruangan'),
    'SUPP'    =>  'Supplier',
    'VSUPP'   =>  $rp->getMenu2('kode_supp', $this->get_var('kode_supp',trim($ri->fields['kode_supp'])),true,false,0,'class="textbox"'),
    'KET'   =>  $base->getLang('Keterangan'),
    'VKET'    =>  $this->get_var('keterangan',$ri->fields['keterangan']),
    'Kode_Item' =>$base->getLang('Kode Item'),
    'Nama_Item'=>$base->getLang('Nama Item'),
    'Jml.Pesan_Ruangan'=>$base->getLang('Jml.Pesan'),
    'Kode_Satuan'=>$base->getLang('Kode Satuan'),
    'Jml.Pesan'=>$base->getLang('Jml.Pesan'),
    'Pesan Item'=>$base->getLang('Pesan Item'),
    'Harga'=>$base->getLang('Harga'),
    'Sub_Total'=>$base->getLang('Sub Total'),
    'NONE'    =>  $none,
    'D'         =>  $optd,
        'M'         =>  $optm,
        'Y'         =>  $opty,
    'SID'   =>  MYSID,
    'VROW'    =>  $i,
    'VTOTAL'  =>$totalnya,
    'Create_PO'=>'<input type="submit" name="btnpesan" value=" Create PO " class="buttons" {VDIS}  />',
    'POID'    =>$this->P['po_id'],
    'KODEPO'  =>$this->P['kodepo'],

  )); 

  $this->tpl = $tpl;
  } 

  //------------------------------------------------
  
function sub_popup_item_approval_info($base)/*{{{*/
{
  $tpl = $base->_get_tpl('purchase_approval_item_info.html');
  $tpl->defineDynamicBlock(array('row')); 
  //$base->db->debug=true;
    
    $kode_brg = $this->get_var('kode_brg');
    $nama_brg = $this->get_var('nama_brg');
  $ind      = $this->get_var('i');

    $sql = "SELECT
                aa.kode_brg, ee.otoritas_d AS gudang, MAX(dd.stok_min) AS stok_min,
                SUM(aa.vol*bb.isikecil) AS stok,
                SUM(CASE WHEN date(aa.reff_date) <= date(now()) THEN (aa.vol*bb.isikecil) ELSE 0 END) AS volume_expired,
                SUM(CASE WHEN date(aa.reff_date) <= date(now()) THEN 0 ELSE (aa.vol*bb.isikecil) END) AS volume_sisa 
            FROM gl_transdetail aa
            INNER JOIN barang_satuan bb ON (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan)
            INNER JOIN mst_barang cc ON (aa.kode_brg=cc.kode_brg)
            INNER JOIN mst_kel_brg ff ON (ff.kel_brg=cc.kel_brg AND ff.coa_inv=aa.coaid)
            INNER JOIN mst_otoritas_d ee ON (aa.kode_gk=ee.kode_otoritas_d)
            LEFT JOIN mst_setup_minimal dd ON(aa.kode_brg=dd.kode_brg AND aa.kode_gk=dd.kode_gk)
            WHERE aa.kode_brg='{$kode_brg}'
                AND aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL 
                AND aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL
                AND aa.gttid IS NOT NULL
            GROUP BY aa.kode_brg, aa.kode_gk, ee.otoritas_d
            ORDER BY ee.otoritas_d";
                
    $rs = $base->dbQuery($sql);
    
  $tpl->assign(array(
    'ITEM'          => $base->dbGetOne("SELECT nama_brg FROM mst_barang WHERE kode_brg='$kode_brg'"),
    'ITEM_CODE'       => $kode_brg,
        'VUOM'            => $base->dbGetOne("SELECT kode_satuan FROM mst_barang WHERE kode_brg='$kode_brg'"),
    'Gudang'        => $base->getLang('Gudang'),
    'Available Stock' => $base->getLang('Available Stock'),
        'Expired'       => $base->getLang('Expired'),
        'Minimum Stock'   => $base->getLang('minimum Stock'),
        'Total Stock'     => $base->getLang('Total Stock'),
        'Tutup'           => $base->getLang('Tutup')  
  )); 
    
    if($rs->EOF)
        $tpl->assign('row','');
    
    $tot1 = $tot2 = $tot3 =0;
    while(!$rs->EOF)
    {
        $tpl->AssignDynamic('row', array(
                'VGUDANG' => $rs->fields['gudang'],
                'VSTOCK'  => $rs->fields['stok'],
                'VMIN'    => ($rs->fields['stok_min']=='')?'0':$rs->fields['stok_min'],
                'VEXPIRED'=> $rs->fields['volume_expired'],
                'VSISA'   => $rs->fields['volume_sisa']   
            ));
        
        $tot1 = $tot1 + $rs->fields['stok'];
        $tot2 = $tot2 + $rs->fields['volume_expired'];
        $tot3 = $tot3 + $rs->fields['volume_sisa'];   
        $tpl->parseConcatDynamic('row');
        $rs->moveNext();    
    }
    
    $tpl->assign(array(
            'VTOT1' => $tot1,
            'VTOT2' => $tot2,
            'VTOT3' => $tot3   
        ));
    
  $this->tpl = $tpl;
}/*}}}*/
  
  //-----------------------------------------------

  /*=====================END AKIM======================*/
}

?>
