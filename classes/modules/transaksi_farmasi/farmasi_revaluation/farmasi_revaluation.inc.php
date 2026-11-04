<?php 
class farmasi_revaluation extends transaksi_farmasi
{
    var $tpl = "";
    var $modname = "Stock Revaluation";
    var $page_msg = "";
    //parameter 'base' is a caller class that extends base class
    function farmasi_revaluation(&$base,$submenu="")/*{{{*/
    {
    if (!defined("BASE_LOADED")) die("Medical: base class not loaded");
		  //run parent's constructor
    	$this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("Stock Revaluation: no submenu '$submenu' function");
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
		htmldie("Stock Revaluation: no submenu '$submenu' function");
  }/*}}}*/
  
  function sub_stock_freeze($base)/*{{{*/
  { 
  	// if($this->S['userdata']->pid==1)$base->db->debug=true;
		$tpl = $base->_get_tpl('pharmacy_depot_stock_freeze.html');
		
		$tpl->defineDynamicBlock(array('row'));
		
    $tpl->assign(array(
          'LIST'  =>$base->getLang('STOK FREEZE'),
          'NO'  => $base->getLang('No'),
          'GUDANG'  => $base->getLang('Gudang'),
          'PILIH' => $base->getLang('Freeze'),
		  		'SIMPAN'=> $base->getLang('Simpan'),
		  		'SID'=> MYSID,
		));
		
		$sql = "SELECT b.otoritas_d AS nama_ruang,b.kode_otoritas_d AS kode_ruang, c.is_freeze
			, (CASE WHEN (SELECT SUM(aa.vol/cc.isikecil)
				FROM inventory_daily aa
				JOIN mst_barang bb ON bb.kode_brg = aa.kode_brg
				JOIN barang_satuan cc ON cc.kode_brg = bb.kode_brg
				JOIN mst_kel_brg dd ON dd.kel_brg = bb.kel_brg
				WHERE aa.kode_gk=b.kode_otoritas_d
				AND aa.reff_date > now()::date AND aa.trans_date <= now()::date
				AND dd.is_fixed_asset IS NOT TRUE) > 0 THEN TRUE ELSE FALSE END) AS is_have_stock
    FROM mst_otoritas_d b LEFT JOIN stock_take c ON b.kode_otoritas_d = c.kode_gk AND c.is_freeze = true
		WHERE b.is_show = true AND b.kode_otoritas_d > 0
		ORDER BY CASE 
             WHEN otoritas_d ~ '^[a-zA-Z]' THEN 1
             WHEN otoritas_d ~ '^[0-9]'    THEN 2
           END, otoritas_d";
		
    $rs = $base->dbquery($sql);
		
		$no = 1;
		
		$hitung_freeze = 0;
		while(!$rs->EOF)
		{

			if($rs->fields['is_freeze']=='t'){
				$hitung_freeze += 1;
			}

      $tpl->assignDynamic('row', array(
        'VNO'        		=> $no++,
				'VGUDANG'       => $rs->fields['nama_ruang'],
				'VKODE_GK'      => $rs->fields['kode_ruang'],
        'VCHKPILIH'     => ($rs->fields['is_freeze']=='t') ? ' checked="checked" ': '',
        'OLDSTATUS'     => ($rs->fields['is_freeze']=='t') ? 't': 'f',
        'VCLASS'        => ($rs->fields['is_freeze']=='t') ? 'green': '',
        'VBG_FREEZE'    => ($rs->fields['is_freeze']=='t') ? '#FDE3E3': '',
        'IS_HAVE_STOCK' => ($rs->fields['is_have_stock'] == 't') ? 'hidden': '',
			));
			
      $tpl->parseConcatDynamic('row');
			
			$rs->moveNext();
		}

		$tpl->Assign(array(
			'TOTAL_UNFREEZE'	=> $hitung_freeze,
		));
		
		$this->tpl = $tpl;
		
  }/*}}}*/
  
  function sub_act_stock_freeze($base)/*{{{*/
  { 
//	if($this->S['userdata']->pid==1)$base->db->debug=true;
		$pilih = $this->get_var('vpilih');
		$old_status = $this->get_var('old_status');
		
		$data = array();
		
		if(is_array($old_status))
		{
			foreach($old_status as $k => $v)
			{
				$pilihan = ($pilih[$k]=='t') ? 't' : 'f';
				if($pilihan != $v)
				{
					if($pilihan=='t')  	// freeze
					{
						$data['kode_gk'] = $k;
						$data['is_freeze'] = 't';			
						$data['freeze_sdate'] = 'now()';			
						$data['createid_freeze'] = $_SESSION['userdata']->pid;	

						# start block double unfreeze - isal ( 13 april 2020 )
						$cek_freeze = $base->dbGetOne("select count(stid) from stock_take where kode_gk='$k' AND is_freeze IS TRUE");

						if($cek_freeze > 0){
							$gudang = $base->dbGetOne("SELECT otoritas_d from mst_otoritas_d where kode_otoritas_d =".$k);
							die("<script language=\"JavaScript\">alert('".$base->getLang('Gagal menyimpan data, sudah ada proses Freeze '.$gudang.'')."');
																						window.location.replace('?mod=farmasi_revaluation&cmd=stock_freeze&".MYSID."');</script>");
						}
						# end block double unfreeze - isal ( 13 april 2020 )
						
						$rs  = $base->dbquery("select * from stock_take where 1=2");
						$sql_act[] = $base->db->getInsertSql($rs,$data);
					}
					else								// un-freeze
					{
						$data['is_freeze'] = 'f';			
						$data['is_finish'] = 't';			
						$data['freeze_edate'] = 'now()';			
						$data['createid_unfreeze'] = $_SESSION['userdata']->pid;	
						
						// # start block double unfreeze - isal ( 13 april 2020 )
						// $cek_unfreeze = $base->dbGetOne("select count(stid) from stock_take where kode_gk='$k' AND is_freeze IS NOT TRUE");

						// if($cek_unfreeze > 0){
						// 	$gudang = $base->dbGetOne("SELECT otoritas_d from mst_otoritas_d where kode_otoritas_d =".$k);
						// 	die("<script language=\"JavaScript\">alert('".$base->getLang('Gagal menyimpan data, sudah ada proses Unfreeze '.$gudang.'')."');
						// 																window.location.replace('?mod=farmasi_revaluation&cmd=stock_freeze&".MYSID."');</script>");
						// }
						// # end block double unfreeze - isal ( 13 april 2020 )
						
						$rs  = $base->dbquery("select * from stock_take where kode_gk='$k' AND is_freeze IS TRUE");
						
						$sql_act[] = $base->db->getUpdateSql($rs,$data);
						$sql_cek[]='select stid as jml from stock_take a where is_freeze IS TRUE and a.kode_gk='.$k;
						$gk_cek[]=$k;
					}						
				}
			}
		}
	
	if (is_array($sql_cek))
		{
			foreach($sql_cek as $k => $v)
			{
				$stid=$base->dbGetOne($v);
				$jml=$base->dbGetOne('select count(is_save_adj) as jml from stock_take_detail where is_save_adj=false and stid='.$stid);
				//echo $jml;
				if ($jml>0)
				{
					$nama=$base->dbGetOne("select otoritas_d from mst_otoritas_d where kode_otoritas_d=".$gk_cek[$k]);
					die("<script language=\"JavaScript\">alert('".$base->getLang('Gudang '.$nama.' masih ada obat yang belum di save final')."');
					window.location.replace('?mod=farmasi_revaluation&cmd=stock_freeze&".MYSID."');</script>");		
				}
			}
			
		}
		$base->db->BeginTrans();	
		$ret = $base->array_execute($sql_act);
		if ($ret != '')// jika ada error
		{
			$base->db->RollBackTrans();
			die("<script language=\"JavaScript\">alert('".$base->getLang('Gagal menyimpan data')."');
																						window.location.replace('?mod=farmasi_revaluation&cmd=stock_freeze&".MYSID."');</script>");
		}
		else
		{
			$base->db->CommitTrans();
			die("<script language=\"JavaScript\">alert('".$base->getLang('Data telah disimpan.')."');
																						window.location.replace('?mod=farmasi_revaluation&cmd=stock_freeze&".MYSID."');</script>");
		}
  }/*}}}*/
  
  function sub_get_rak($base)/*{{{*/
  {
    
    $kode_gk = $this->get_var('_value',0);   
    
    // $sql = "SELECT nama_rak, mrpid FROM mst_rak_penyimpanan WHERE kode_gk=$kode_gk UNION ALL SELECT 'NON RAK','-1' ORDER BY nama_rak";
    $sql = "SELECT * FROM (
				SELECT nama_rak, mrpid, 2 AS urutan
				FROM mst_rak_penyimpanan
				WHERE kode_gk=$kode_gk
				UNION ALL
				SELECT 'NON RAK','-1', 1 AS urutan
			) x
			ORDER BY x.urutan, CAST(NULLIF(regexp_replace(x.nama_rak, '[^0-9]', '', 'g'), '') AS numeric), x.nama_rak";
    
    $rs = $base->dbQuery($sql);
        
    $dtJSON = array();
    
    $dtJSON[] = array("" => "");  
    while(!$rs->EOF)
    {
        $dtJSON[] = array($rs->fields['mrpid'] => $rs->fields['nama_rak']);
        $rs->movenext();
    }
       
    die(json_encode($dtJSON));

  }/*}}}*/
	
  function sub_stock_take($base)/*{{{*/
  {
		#if($_SESSION['userdata']->pid=='1')$base->db->debug =true;
		$sql_act=array();
		
		$tpl = $base->_get_tpl('pharmacy_depot_stock_take.html');
		$tpl->defineDynamicBlock(array('row'));
        
		$kode_gk     = $this->get_var('kode_gk',0);
		$kel_brg     = $this->get_var('kel_brg');
		$brg         = $this->get_var('brg');
		$save        = $this->get_var('save');		
		$save_all    = $this->get_var('save_all');
		$isdraft     = $this->get_var('isdraft');
		$iduser      = $_SESSION['userdata']->pid;
		$kode_golbrg = $this->get_var('kode_golbrg');
        $mrpid       = $this->get_var('mrpid');
        $jenis_brg   = $this->get_var('jenis_brg','f'); //true or false
        //$istampil    = $this->get_var('tampil');
        $istampil    = $this->get_var('tampil','1');
		$checked     = ($istampil=='1')?'checked':'';
        
		//echo 'draft:'.$isdraft;
		$kode_satuansearch= $this->get_var('kode_satuansearch');
		
		if($save=='yes')// INI SIMPAN BY ROW
		{		
				$edit = $this->get_var('edit');		
				$data['kode'][0] = $this->get_var('kode_brg');
                $data['nama_brg'][0] = $this->get_var('nama_brg');
				$data['adj'][0] =$this->get_var('adj');
				$data['exp_date'][0] = $this->get_var('exp_date');
				$data['exp_date_asli'][0] = $this->get_var('exp_date_asli');
				$data['satuan'][0] = $this->get_var('satuan');
				$data['nobatch'][0] = $this->get_var('nobatch');
				$data['nobatch_asli'][0] = $this->get_var('nobatch_asli');
				$data['keterangan'][0] = $this->get_var('keterangan');
				$data['id_stock'][0]= $this->get_var('id_stock','Null');
				$data['stidd'][0]=$this->get_var('stidd','');
				$data['gltid'][0]=$this->get_var('gltid');
				$data['sisa'][0]=$this->get_var('sisa');
				$data['move'][0]= $this->get_var('move');
				$data['real'][0]= $this->get_var('real');
				$data['selisih'][0]=$this->get_var('selisih');
				$data['isdraft2']=$isdraft;
				$data['kodegk_all']=$kode_gk;
				$data['stid']=$this->get_var('stid');
				$data['is_save_take'][0]=$this->get_var('is_save_take');
				$data['is_save_adj'][0]=$this->get_var('is_save_adj');
                $data['id_parent'][0]=$this->get_var('id_parent');
				//if($edit == 'yes'){$sql_act[] = "delete from stock_take_detail where stidd = ".$data['stidd'][0];}
		}
        elseif($save_all=='yes') // INI SIMPAN ALL ROW
        {
            $data=$this->P;
			$i=1;
		}
			//die($data['id_parent'][0]);
		#print_r($data);	
		if( $save=='yes' || $save_all=='yes')	// jika ad proses draft atau final
		{
		$base->db->BeginTrans();
//		$base->db->Query($this->lock_sql);
# $this->_lock_sql($base,$kode_gk);
$base->dbquery($this->_new_lock_sql_gk($base,$kode_gk));
	
	$dccid=$base->dbGetOne("SELECT a.dccid FROM mst_otoritas_d a WHERE a.kode_otoritas_d=".$data['kodegk_all']);
        /*
        $cek_stok = array();
		foreach ($data['kode'] as $k=>$v)
        {
            $cek_stok[$v][$data['satuan'][$k]] +=$data['adj'][$k];
        }
        
        if($_SESSION['userdata']->pid=='1') var_dump($cek_stok);die();
        foreach($cek_stok as $id=>$value)
        {
            $stok_sistem = $base->dbGetOne("SELECT get_item_qty('".$id."',".$data['kodegk_all'].",'".$data['satuan'][$k]."','".date('Y-m-d')."')");
            $stok_akhir = ($stok_sistem) + ($value);
            if($stok_akhir < 0)
            {
                $kode_gk=($kode_gk=='')?$data['kodegk_all']:$kode_gk;
				
				    die('<script language="javascript"> alert( \'Terjadi pergerakan stok yang menyebabkan stok '.$id.' di sistem negatif. Proses dibatalkan !\'); window.location.replace(
    					\'?mod=farmasi_revaluation&cmd=stock_take&kode_golbrg='.$this->get_var('kode_golbrg').'&brg='.$this->get_var('brg').'&tampil='.$this->get_var('istampil').'&kode_gk='.$kode_gk.'&isdraft='.$this->get_var('isdraft2').'&stid='.$this->get_var('stid').'&mrpid='.$this->get_var('mrpid').'&halstok='.$this->get_var('halstok').'&row='
    					.$this->get_var('row').'\');</script>');
						
                break;
            }
                
        }
    if($_SESSION['userdata']->pid=='1') die("DEBUG by cx");
        */
        
        $ok = true;
		foreach ($data['stidd'] as $k=>$v)
		  {
			if(!$ok) break;
            
			$coaadj=$base->dbGetOne("SELECT coa_adjustment FROM mst_kel_brg a,mst_barang b WHERE a.kel_brg=b.kel_brg and (b.kode_brg)='".$data['kode'][$k]."'");
			$coainv=$base->dbGetOne("SELECT a.coa_inv FROM mst_kel_brg a,mst_barang b WHERE a.kel_brg=b.kel_brg and (b.kode_brg)='".$data['kode'][$k]."'");
			
			if($coaadj != '' && $coainv != '') // JIKA COANYA SUDAH ADA
			{						
				$idstock_asal=$data['id_stock'][$k];
				// Cari Harga rata-ratanya
				$pavg=$base->dbGetOne("SELECT get_avg_value_new('".$data['kode'][$k]."','".$data['satuan'][$k]."') as credit ");
				
				/*$pavg=$base->dbGetOne("select case when sum(a.vol*f.isikecil)=0 then 0 else sum(a.debet-a.credit)/sum(a.vol*f.isikecil) 
										end as wac from gl_transdetail a,gl_trans b,mst_barang c,mst_kel_brg d, mst_golongan e,barang_satuan f
										WHERE a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL AND 
										a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL and (a.kode_brg)=(f.kode_brg) and (a.kode_satuan)=(f.kode_satuan)
										and a.gltid=b.gltid and (a.kode_brg)=(c.kode_brg) AND c.kode_golbrg=e.kode_golongan AND coalesce(e.is_log,'f')='f'
										AND a.coaid=d.coa_inv AND d.kel_brg=c.kel_brg AND d.is_freeze='t' AND a.kode_brg='".$data['kode'][$k]."'");
				*/
				$pavg=($pavg=='')?0:$pavg;
				// jika avg=0 maka cari ke grn terakhir dan apabila grn juga tidak ada cari ke master barang dan kalo masterbarangnya juga
				// masih NOl maka isi dulu harga master barangnya.. kalo masih nol juga .. biasanya sih nyuruh bagian IT untuk inject data..
				// ceuk urang sunda mah cenah katempuhan...
				
				if ($pavg==0)
				{
					
				$pavg=$base->dbGetOne("select case when (a.vol*f.isikecil)=0 then 0 else (a.debet)/(a.vol*f.isikecil) 
									end as wac from gl_transdetail a,gl_trans b,mst_barang c,mst_kel_brg d, mst_golongan e,barang_satuan f
									WHERE a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL AND a.reff_date IS NOT NULL 
									AND a.kode_satuan IS NOT NULL and (a.kode_brg)=(f.kode_brg) and (a.kode_satuan)=(f.kode_satuan)
									and a.gltid=b.gltid and (a.kode_brg)=(c.kode_brg) AND c.kode_golbrg=e.kode_golongan AND coalesce(e.is_log,'f')='f'
									AND a.coaid=d.coa_inv AND d.kel_brg=c.kel_brg AND d.is_freeze='t' AND a.gttid=5 AND a.kode_brg='".$data['kode'][$k]."'
									order by gltdid desc limit 1 ");
				}
				
				if ($pavg==0) {$pavg=$base->dbGetOne("select harga_dasar from mst_barang where kode_brg='".$data['kode'][$k]."'");}
				if ($pavg==0)
					{
					$stid = $base->dbgetone("SELECT stid FROM stock_take WHERE kode_gk = ".$data['kodegk_all']." AND is_freeze IS TRUE");
                    $base->db->rollbackTrans();
					die('<script language="javascript"> alert( \'Untuk Obat '.$data['kode'][$k].' Isi Harga beli/dasar di master obat\'); window.location.replace(
					\'?mod=farmasi_revaluation&cmd=stock_take&kode_golbrg='.$kode_golbrg.'&brg='.$brg.'&tampil='.$istampil.'&kode_gk='.$kode_gk.'&isdraft='.$isdraft.'&stid='.$stid.'&mrpid='.$this->get_var('mrpid').'&halstok='
					.$this->get_var('halstok').'\');</script>');
					}
				
				// jika yang di rubah adalah Expiredatenya dan atau no batch 
				// dan kondisi ini hanya berlaku untuk save draft
				if ($data['exp_date_asli'][$k] != $data['exp_date'][$k])
					{				
						if ($data['isdraft2']=='t')
						{
							if ($v!='') // jika sudah di draft dan mau diedit 
							{
								
                                if($data['id_parent'][$k]=='')
                                {
    								//belum ditambah modidy_time untuk perubahan stok take draft
    								$datamove=($data['move'][$k]=='')?0:$data['move'][$k];
    								$idstidd=$base->dbGetOne("SELECT nextval('stock_take_detail_stidd_seq')");
    								$sisa=$data['sisa'][$k];
    								$move=$data['move'][$k];
    								
                                    if($ok)
                                    {
                                        $ok = $base->dbQuery("UPDATE stock_take_detail SET 
                                                        real_stock=0,
                                                        selisih=".($data['sisa'][$k]*-1).",
                                                        movement_adj=0,
                                                        adj_stock=".(($sisa + $move) * -1).",
                                                        hargaratarata=".$pavg." 
                                               WHERE stidd=$v");
                                    } else {break;}
                                    
                                    if($ok)
                                    {
                                        $ok = $base->dbQuery("INSERT INTO stock_take_detail(stid,kode_brg,kode_satuan,exp_date,sisa_stock,real_stock,selisih,movement_adj,adj_stock,hargaratarata,gltid,is_save_take,id_stock,nobatch,keterangan,pid_draft) 
    								           VALUES(".$data['stid'].",'".$data['kode'][$k]."','".$data['satuan'][$k]."','".$data['exp_date'][$k]."',
                							   0 ,".$data['real'][$k].",".$data['real'][$k].", 0 ,".$data['real'][$k].",".$pavg.",Null,true ,$v,'-','".$data['keterangan'][$k]."',$iduser)");    
                                    } else {break;}																
								}
                                else
                                {
                                    if($ok)
                                    {
                                        $ok = $base->dbQuery("UPDATE stock_take_detail SET exp_date='".$data['exp_date'][$k]."',
                                                                           sisa_stock=0,
                                                                           real_stock=".$data['real'][$k].",
                                                                           selisih=".$data['real'][$k].",
                                                                           movement_adj=0,
                                                                           adj_stock=".$data['real'][$k].",
                                                                           is_save_take=true,
                                                                           keterangan='".$data['keterangan'][$k]."',
                                                                           pid_draft=$iduser 
                                               WHERE stidd=".$v);
                                    } else {break;}
                                }
							}
							else // jika belum di save draft
							{
								$idstidd=$base->dbGetOne("SELECT nextval('stock_take_detail_stidd_seq')");
                                $reff_id = $base->dbGetOne("SELECT currval('stock_take_detail_stidd_seq')");
								$sisa=$data['sisa'][$k];
								$move=$data['move'][$k];
								
                                //data ori
                                if($ok)
                                {
                                    $ok = $base->dbQuery("INSERT INTO stock_take_detail(stidd,stid,kode_brg,kode_satuan,exp_date,sisa_stock,real_stock,selisih,movement_adj,adj_stock,hargaratarata,gltid,is_save_take,nobatch,pid_draft) 
                                           VALUES($idstidd,".$data['stid'].",'".$data['kode'][$k]."','".$data['satuan'][$k]."','".$data['exp_date_asli'][$k]."',".$sisa.",0,".($data['sisa'][$k]*-1).",
					       	                      0,".(($sisa + $move) * -1).",".$pavg.",Null,true,'-',$iduser)");
                                } else {break;}
                                
                                if($ok)
                                {
                                    //data baru
									$ok = $base->dbQuery("INSERT INTO stock_take_detail(stid,kode_brg,kode_satuan,exp_date,sisa_stock,real_stock,selisih,movement_adj,adj_stock,hargaratarata,gltid,is_save_take,id_stock,nobatch,keterangan,pid_draft) 
									               VALUES(".$data['stid'].",'".$data['kode'][$k]."','".$data['satuan'][$k]."','".$data['exp_date'][$k]."',
									               0 ,".$data['real'][$k].",".$data['real'][$k]." , 0 ,".$data['real'][$k]." ,".$pavg.",Null,true ,$reff_id,'-','".$data['keterangan'][$k]."',$iduser)");
                                } else {break;}
							}
						}
                        
					}
				else // jika Expired date dan no batch TIDAK DIRUBAH
					{
						  if ($v!='')// stidd ieu teh
							 {		
									  $id_stock=$base->dbGetOne("SELECT COALESCE(id_stock,Null) from stock_take_detail where stidd=$v");
									  $id_stock=($id_stock =='')?'NULL':$id_stock;
									  $stidd=$v;
							 }
						  else {$id_stock='NULL';}
						
						if ($data['isdraft2']=='t') // // Jika AKSI SAVE DRAFT
							{
								if ($data['is_save_take'][$k]=='') // Jika Belum di save draft
								{
									
									$idstidd=$base->dbGetOne("SELECT nextval('stock_take_detail_stidd_seq')");	
									
                                    if($ok)
                                    {
                                        $ok = $base->dbQuery("INSERT INTO stock_take_detail(stidd,stid,kode_brg,kode_satuan,exp_date,sisa_stock,real_stock,selisih,movement_adj,adj_stock,hargaratarata,gltid,is_save_take,id_stock,nobatch,keterangan,pid_draft) 
            									VALUES($idstidd,".$data['stid'].",'".($data['kode'][$k])."','".$data['satuan'][$k]."'
            									,'".$data['exp_date'][$k]."', ".$data['sisa'][$k]." ,".$data['real'][$k].", ".$data['selisih'][$k]." 
            									, ".$data['move'][$k]." ,".$data['adj'][$k].",".$pavg.",NULL,true,$id_stock,'-','".$data['keterangan'][$k]."',$iduser)");
                                    } else{break;}
                                    
								}
								else // jika sudah di save draft DAN BELUM di save FINAL
								{
								  if ($v!='' && $data['is_save_adj'][$k]=='f')
								  {
									  //belum ditambah modidy_time untuk perubahan stok take draft
									  $datamove=($data['move'][$k]=='')?0:$data['move'][$k];
									  
                                      if($ok)
                                      {
                                          $ok = $base->dbQuery("UPDATE stock_take_detail SET 
                                                                       real_stock=".$data['real'][$k].",selisih=".$data['selisih'][$k].",
                                                                       movement_adj=".$datamove.",adj_stock=".$data['adj'][$k].",nobatch='-',
                                                                       hargaratarata=".$pavg.",keterangan='".$data['keterangan'][$k]."',
                                                                       pid_draft=$iduser 
                                                                WHERE stidd=$v");
                                      } else {break;}
								  }  
								}
							}
						
						elseif ($data['isdraft2']=='f') // Jika AKSI SAVE FINAL
							{
							// fungsi ini hanya mengeksekusi Stok take yang belum Final dan hanya yang di adjusment yang dimasukan ke gl trans detail
							// yang NOL dan tidak ada adjusment di masukan ke stok take detail sebagai history stok take
							// kenapa di simpan ? sebagai history saja takut anak cucu kita menanyakan ...supaya kita bisa menjawabnya
							
						 	if ($data['is_save_adj'][$k]=='f')// jika belum disave  final yang sudah disave final gak bisa di apa apakan
							{
								$stidd = $v;		
								$sisa = $data['adj'][$k];
								$isgltrans='f';
									
                                // update stok take detail
                                if($ok)
                                {
                                    $ok = $base->dbQuery("UPDATE stock_take_detail set sisa_stock=".$data['sisa'][$k].",real_stock=".$data['real'][$k].",
                        										  selisih=".$data['selisih'][$k].",movement_adj=".$data['move'][$k].",adj_stock=".$data['adj'][$k].",
                        										  hargaratarata=".$pavg.",keterangan='".$data['keterangan'][$k]."',pid_adj=$iduser,adj_date=now(),is_save_adj=true
                        								  WHERE stidd=$stidd");
                                } else {break;}
									
								$sql_cari = "SELECT (CASE WHEN a.vol<0 THEN a.reff_id ELSE a.gltdid END) AS stock_id
									              ,SUM(a.vol*b.isikecil) AS volume_sisa FROM gl_transdetail a , barang_satuan b
    										 WHERE a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL 
            									   AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL AND a.kode_brg=b.kode_brg AND a.kode_satuan=b.kode_satuan
            									   AND kode_gk=".$data['kodegk_all']." and (a.kode_brg)='".$data['kode'][$k]."' 
            									   AND a.reff_date = '".$data['exp_date_asli'][$k]."'
    										 GROUP BY a.kode_brg,(CASE WHEN a.vol<0 THEN a.reff_id ELSE a.gltdid END), a.reff_date
    										 ORDER BY reff_date desc ";
									#echo $sql_cari.'<br>';
								$rs_cari = $base->dbquery($sql_cari);
                                
								if(!$rs_cari->EOF && $data['adj'][$k] != 0) // jika ada  di stok dan jika ada ajusment
								{
									//-- Step 1;
									$isgltrans='t';
									$id_gltid1= $base->db->getOne(" select nextval('gl_trans_gltid_seq') as gltid ");
									
                                    if($ok)
                                    {
                                        $ok=$base->dbQuery("INSERT INTO gl_trans(gltid,gttid,description,modify_id,create_id,gcid,kode_gk,reff_code)
                                                            VALUES($id_gltid1,53,'STOCK OPNAME',$iduser,$iduser,1,".$data['kodegk_all'].",'GSO')");
                                    } else {break;}  
								}
								
								if($rs_cari->EOF && $data['adj'][$k] != 0) // jika menemukan obat baru akibat perubahan expdate dan atau no batch
								{
									//die('akim');
									$kode_gk=$data['kodegk_all'];
									$isgltrans='t';
									$idstock_asal=($idstock_asal=='')?'NULL':$idstock_asal;
									$id_gltid1 = $base->db->getOne(" select nextval('gl_trans_gltid_seq') as gltid ");
									
                                    if($ok)
                                    {
                                        $ok=$base->dbQuery("INSERT INTO gl_trans(gltid,gttid,description,modify_id,create_id,gcid,kode_gk,reff_code,cawid)
									         VALUES($id_gltid1,53,'STOCK OPNAME',$iduser,$iduser,1,$kode_gk,'GSO',$idstock_asal)");
                                    } else {break;}
                                    
									$credit=($data['adj'][$k]<0)?$pavg*abs($data['adj'][$k]):0;
									$debet=($data['adj'][$k]>0)?$pavg*abs($data['adj'][$k]):0;
									
									$id_gltdid1 = $base->db->getOne(" select nextval('gl_transdetail_gltdid_seq') as gltdid ");
									
                                    if($ok)
                                    {
                                        $ok=$base->dbQuery("INSERT INTO gl_transdetail (gltdid,gltid, gttid ,coaid,vol,kode_satuan,other_value,credit
    										,debet,credit_curr,debet_curr,detailnote ,modify_id,create_id,gcid ,gttid_type,kode_brg
    										,kode_gk,reff_code ,reff_date,log_data,other_id) VALUES ($id_gltdid1,
    										$id_gltid1,53,$coainv,".$data['adj'][$k].",'".$data['satuan'][$k]."'
    										,0,$credit,$debet,$credit,$debet
    										,'GADJ BRG#".trim($data['kode'][$k])."(".$data['adj'][$k]." ".$data['satuan'][$k].")'
    										,$iduser,$iduser,1 ,1,'".trim($data['kode'][$k])."',".$data['kodegk_all']."
    										,'GADJ2','".$data['exp_date'][$k]."'
    										,'ADJ STOCK OPNAME ".$data['keterangan'][$k]."',".$stidd.")");
                                    } else {break;}												
									
									if ($credit!=0)
										{$debet=$credit;$credit=0;}
									else
										{$credit=$debet;$debet=0;}
									
									//-- Step 2.2 : insert dengan jumlah volume adj ,reff_date DIHILANGKAN, reff_id Step 2.1
									// INSERT COA BEBAN
									
                                    if($ok)
                                    {
                                        $sqlact="INSERT INTO gl_transdetail (gltid, gttid ,coaid ,credit,debet,credit_curr,debet_curr ,
            									detailnote ,modify_id,create_id,gcid ,kode_brg ,kode_gk,reff_code,gttid_type,log_data,other_id,reff_id,vol";
            									$sqlact .=($dccid=='')?')':',dccid)';
            									$sqlact .="VALUES ($id_gltid1,53,$coaadj,$credit,$debet,$credit,$debet
            									,'GADJ BRG#".trim($data['kode'][$k])."(".$data['adj'][$k]." ".$data['satuan'][$k].") ".$data['keterangan'][$k]."'
            									,$iduser,$iduser,1,'".trim($data['kode'][$k])."',".$data['kodegk_all'].",'GADJ2',2
            									,'ADJ STOCK OPNAME ".$data['keterangan'][$k]."',".$data['stidd'][0].",$id_gltdid1,".$data['adj'][$k]."";
            									$sqlact .=($dccid=='')?")":",".$dccid.")";
                                        $ok = $base->dbQuery($sqlact);
                                    } else{break;}	
								}
								else //===> jika obat tersebut ada 
								{
									while(!$rs_cari->EOF)
									{
										if($sisa != 0) //jika obat tersebut di ajdusment ($sisa = $data['adj'][$k];) diatas ada
										{
                                            //$sisa = $data['adj'][$k] = jumlah yang di adjustment
                                            //Jika diadjustment positif(stok bertambah)
                        
											if($sisa > 0)
											{
												//$sisa = $sisa - $data['adj'][$k];
												//$jmlupdate = $data['adj'][$k];
                                                
                                                $jmlupdate = $sisa;
                                                $sisa = 0;
												
											}
                                            //jika di adjustment negatif (stok berkurang), maka cek apakah adjustment(pengurangan stok) yg dilakukan
                                            //melebihi record positif(stok) yg tersedia atau tidak
                                            //jika tidak melebihi stok record yg tersedia maka isi vol digl_transdetail sesuai dengan $sisa
                                            //& $sisa diupdate jd nol biar lanjut ke obat ato list berikutnya coy
                                            //jika melebihi maka liat aja koding dibawah, cape uy jelasinnya :D
											if($sisa < 0)
											{
												if(($sisa * -1) > $rs_cari->fields['volume_sisa'])
												{
													$jmlupdate = -1 * $rs_cari->fields['volume_sisa'];
													$sisa = $sisa + $rs_cari->fields['volume_sisa'];
												}
												else
												{
													$jmlupdate = $sisa;				
													$sisa = 0;				
												}
											}
											$credit=($jmlupdate<0)?$pavg*abs($jmlupdate):0;
											$debet=($jmlupdate>0)?$pavg*abs($jmlupdate):0;	
											$idnya=($rs_cari->fields['stock_id']=='')?'NULL':$rs_cari->fields['stock_id'];
											$id_gltdid1= $base->db->getOne("select nextval('gl_transdetail_gltdid_seq') as gltid ");
											
                                            if($ok)
                                            {
                                                $ok=$base->dbQuery("INSERT INTO gl_transdetail (gltdid,gltid, gttid ,coaid,vol,kode_satuan,other_value,credit
        											,debet,credit_curr,debet_curr,detailnote ,modify_id,create_id,gcid ,gttid_type,kode_brg
        											,kode_gk,reff_id,reff_code ,reff_date,log_data,other_id) VALUES ($id_gltdid1,
        											$id_gltid1,53,$coainv,".$jmlupdate.",'".$data['satuan'][$k]."'
        											,".$rs_cari->fields['volume_sisa'].",$credit,$debet,$credit,$debet
        											,'GADJ BRG#".trim($data['kode'][$k])."(".$jmlupdate." ".$data['satuan'][$k].")'
        											,$iduser,$iduser,1 ,1,'".trim($data['kode'][$k])."',".$data['kodegk_all']."
        											,".$idnya.",'GADJ2','".$data['exp_date'][$k]."'
        											,'ADJ STOCK OPNAME',$stidd)");
                                            } else {break;}
                                            	
											if ($credit!=0)
												{$debet=$credit;$credit=0;}
											else
												{$credit=$debet;$debet=0;}
											//-- Step 2.4 : insert dengan jumlah volume adj ,reff_date DIHILANGKAN, reff_id 
											// INSERT COA BEBAN
											
                                            if($ok)
                                            {
                                                $sqlact="INSERT INTO gl_transdetail (gltid, gttid ,coaid ,credit,debet,credit_curr,debet_curr ,
            											detailnote ,modify_id,create_id,gcid ,kode_brg ,kode_gk,reff_code,reff_id,gttid_type,log_data,vol";
            											$sqlact .=($dccid=='')?')':',dccid)';
            											$sqlact .="VALUES ($id_gltid1,53,$coaadj,$credit,$debet,$credit,$debet,'GADJ BRG#".$data['kode'][$k]
            										."(".$jmlupdate." ".$data['satuan'][$k].") ".$data['keterangan'][$k]."',$iduser,$iduser,1,'".$data['kode'][$k]."'
            											,".$data['kodegk_all'].",'GADJ2',$id_gltdid1,2,'ADJ STOCK OPNAME',$jmlupdate";
            											$sqlact .=($dccid=='')?")":",".$dccid.")";
											    $ok = $base->dbQuery($sqlact);
                                            } else{break;}
											
										}
									
										$rs_cari->movenext();
									}// end while 
						
								}//end if pencarian obat ke stoknya
                                
                                //Dibreak foreachnya agar jika terjadi error input & $sisa masih negatif karena proses berhenti ditengah looping while 
                                //maka program tidak diteruskan ke sript bawah agar tidak terjadi kesalahan informasi errornya(error karena gagal insert bukan karena stok minus)
                                if(!$ok) break;  
                               $sisa = round($sisa,4); 
								if($sisa <0) //jika jum adjusment negatif
								{   $ok = false;
									$kode_gk=($kode_gk=='')?$data['kodegk_all']:$kode_gk;
									$base->db->RollBackTrans();
									$stid = $base->dbgetone("SELECT stid FROM stock_take WHERE kode_gk = ".$kode_gk." AND is_freeze IS TRUE");
									$retss = 'Terjadi pergerakan stok yang menyebabkan '
									.$data['nama_brg'][$k].' exp date '.$data['exp_date'][$k].' di sistem negatif. \nProses Save Final ditolak !';
									$isdraft=$data['isdraft2'];
									$kode_gk=$data['kodegk_all'];
									$this->redirect('?mod=farmasi_revaluation&cmd=stock_take&kode_golbrg='.$kode_golbrg.'&brg='.$brg.
									'&kode_gk='.$kode_gk.'&tampil='.$istampil.'&isdraft='.$isdraft.'&stid='.$stid.'&mrpid='.$this->get_var('mrpid').'&row='.$this->get_var('row').'&halstok='.$this->get_var('halstok'), $retss);
                                    break;
							    }
						
								if ($isgltrans=='t') 
                                {
                                    if($ok)
                                    {
                                        $ok=$base->dbQuery("UPDATE gl_trans SET is_posted=true WHERE gltid=$id_gltid1 ");
                                    } else{break;}
								    
                                }
							}// end if ($data['is_save_adj'][$k]=='f')
							} //end elseif ($data['isdraft2']=='f')
					}
			}
			else // JIKA COANYA ORA ONO
			{
				$base->db->RollBackTrans();
				if($coaadj == '')
					die ('<script language="JavaScript">alert(\'Data gagal disimpan. COA ADJUSTMENT'.$data['nama_brg'][$k].' belum ada.\')</script>');
				if($coainv == '')
					die ('<script language="JavaScript">alert(\'Data gagal disimpan. COA INVENTORY '.$data['nama_brg'][$k].'belum ada.\')</script>');
			}	
		} // end foreach
			$isdraft=$data['isdraft2'];
			$kode_gk=$data['kodegk_all'];
			
			// MULAI INSERT KE SYSTEM
			#die("DEBUG");
            if (!$ok || $base->db->debug == true)
			{
				$base->db->RollBackTrans();
				echo($ret);
				$stid = $base->dbgetone("SELECT stid FROM stock_take WHERE kode_gk = ".$kode_gk." AND is_freeze IS TRUE");
				die('<script language="javascript"> alert( \'Proses Gagal ! \'); window.location.replace(
				\'?mod=farmasi_revaluation&cmd=stock_take&kode_golbrg='.$kode_golbrg.'&tampil='.$istampil.'&brg='.$brg.'&kode_gk='.$kode_gk.'&isdraft='.$isdraft.'&stid='.$stid.'&mrpid='.$this->get_var('mrpid').'&mrpid='.$this->get_var('mrpid').'&halstok='
				.$this->get_var('halstok').'\');</script>');
			}
			else
			{
				$base->db->CommitTrans();
			}	
		
			$stid = $base->dbgetone("SELECT stid FROM stock_take WHERE kode_gk = ".$kode_gk." AND is_freeze IS TRUE");
			die('<script language="javascript"> alert(\'Data Berhasil di edit\');window.location.replace("?mod=farmasi_revaluation&cmd=stock_take&kode_golbrg='.$kode_golbrg.'&brg='.$brg.'&kode_gk='.$kode_gk.'&tampil='.$istampil.'&isdraft='.$isdraft.'&stid='.$stid.'&mrpid='.$this->get_var('mrpid').'&halstok='.$this->get_var('halstok').'&kel_brg='.$kel_brg.'");</script>');
      
		}
		
		$sql1 = "SELECT b.otoritas_d AS nama_ruang,b.kode_otoritas_d AS kode_ruang, c.is_freeze
             	FROM mst_otoritas_d b, stock_take c
			 	WHERE b.kode_otoritas_d = c.kode_gk AND c.is_freeze = true
				ORDER BY b.otoritas_d";
		$rs1 = $base->dbquery($sql1);
		
		$sql = "SELECT kel_brg,kel_brg FROM mst_barang GROUP BY kel_brg ORDER BY kel_brg";
		$rst = $base->dbquery($sql);
		$namalist=($isdraft=='t')?$base->getLang('STOK TAKE DRAFT'):$base->getLang('STOK TAKE FINAL');
		$sql_gol_obat = "select distinct (kode_golongan || ' | ' || golongan) as name,kode_golongan as id,is_log from mst_golongan where is_log is Null or is_log='f' ORDER BY kode_golongan";			
		$rsgol = $base->dbquery($sql_gol_obat);	
		$rssat = $base->dbquery("select (kode_satuan || ' | ' || satuan) as satuan,kode_satuan from mst_satuan order by satuan");	
		
		if ($isdraft=='t')
			{$display='Tampilkan Data yang sudah di Save';}
		else
		  {$display='Tampilkan Data yang sudah di Save FINAL';}		
		
		$rs_rak = $base->dbQuery("SELECT nama_rak, mrpid FROM mst_rak_penyimpanan WHERE kode_gk=$kode_gk");
		$tpl->assign(array(
			  'LIST'               => $namalist,
			  'BRG'                => $brg,
			  'KEL'                => $base->getLang('Kategori Barang'),
			  'NMBRG'              => $base->getLang('Nama/Kode Barang'),
			  'TIPE_ITEM'          => $base->getLang('Tipe Item'),
			  'GUDANG'             => $base->getLang('Ruangan'),
			  'SEMUA_GDG'          => $base->getLang('Semua'),
			  'LIHAT'              => $base->getLang('Lihat'),
			  'PRINT STOCK COUNT'  => $base->getLang('Print Stock Count'),
			  'KODE'               => $base->getLang('Kode'),
			  'NM_ITEM'            => $base->getLang('Nama Item'),
			  'TERSEDIA'           => $base->getLang('Tersedia'),
			  'REAL'               => $base->getLang('Real'),
			  'UNIT'               => $base->getLang('Satuan'),
			  'EXP'                => $base->getLang('Expired'),
			  'SELISIH'            => $base->getLang('Selisih'),
			  'MOVEMENT'           => $base->getLang('Pergerakan'),
			  'ADJ'                => $base->getLang('Adjustment'),
			  'AKHIR'              => $base->getLang('Stok Akhir'),
			  'SAVE'               => $base->getLang('Simpan'),
			  'Samakan Stok'       => $base->getLang('Samakan Stok'), 
			  'Save All'           => $base->getLang('Save All'), 
			  'NOBATCH'            => $base->getLang('No Batch'),
			  'WACOST'             => $base->getLang('WACOST'),
			  'Amount'             => $base->getLang('AMOUNT'),
			  'GOLBRG'             => $base->getLang('Golongan Barang'),
			  'Satuankecil'		   => $base->getLang('Satuan Terkecil'),	
			  'SGUDANG'            => $rs1->getMenu2('kode_gk',$kode_gk,true,false,0," id='kode_gk' class='textbox'"),
			  'KEL_BRG'            => $rst->getMenu2('kel_brg',$kel_brg,true,false,0," id='kel_brg' class='textbox'"),
              'VKEL_BRG'           => $kel_brg,
			  'VGOLBRG'            => $rsgol->getMenu2('kode_golbrg',$kode_golbrg,true,false,0," id='kode_golbrg' class='textbox'"),
			  'VSATKECIL'		   => $rssat->getMenu2('kode_satuansearch',$kode_satuansearch,true,false,0," id='kode_satuansearch' class='textbox'"),	
			  'SID'                => MYSID,
			  'isdraft'			   => $isdraft,	
			  'VBUTTON'			   => ($isdraft=='t')?'button':'hidden',
			  'kodegk_all'		   => $kode_gk,
			  'KETERANGAN'			=>$base->getLang('Keterangan'),	
			  'TAMPILKAN'			=>$base->getLang($display),
			  'Halaman'				=>$base->getLang('Halaman'),	
              'VHAL'                =>$this->get_var('halstok',1),
              'VCB_RAK'             => $rs_rak->getMenu2('mrpid',$mrpid,true,false,0,'id="mrpid"'),
              'VMRPID'              => $this->get_var('mrpid'),
              'CHK1'                => ($jenis_brg=='f')?'checked="true"':"",
              'CHK2'                => ($jenis_brg=='t')?'checked="true"':"",
              'SELECTED1'           => ($istampil=='1')?'selected="selected"':'',
              'SELECTED2'           => ($istampil=='2')?'selected="selected"':'',
              'SELECTED3'           => ($istampil=='3')?'selected="selected"':'',
		 ));
		
	// UNtuk Tampilannya
	
	$sqlgkstoktake='';
	$sqlgkc='';
    $kondisi='';
	if($kode_gk!='')
		{
			$sqlgk = ' AND a.kode_gk = '.$kode_gk.' ';
			$sqlgkstoktake = ' AND ax.kode_gk = '.$kode_gk.' ';
		}
    
    if ($kel_brg != '')
		{
		  $kondisi .= " AND c.kel_brg='$kel_brg'";
		  $sqlgkstoktake .= " AND cx.kel_brg = '$kel_brg'";
		}    
    if ($brg != '')
		{
		  //$sqlgkc .= " AND lower(c.kode_brg||c.nama_brg) ILIKE '%".strtolower($brg)."%'";
		  $sqlgkstoktake .= " AND lower(bx.kode_brg||cx.nama_brg) LIKE '%".strtolower($brg)."%'";
          $addSQL1 = " INNER JOIN (SELECT kode_brg,nama_brg FROM mst_barang c WHERE lower(c.kode_brg||c.nama_brg) ILIKE '%$brg%') 
                                    z on z.kode_brg=a.kode_brg";
          $kondisi .= " AND lower(c.kode_brg||c.nama_brg) ILIKE '%$brg%'";
		}
		
	if ($kode_golbrg != '')
		{
		  $kondisi .= " AND c.kode_golbrg='$kode_golbrg'";
		  $sqlgkstoktake .= " AND cx.kode_golbrg = '$kode_golbrg'";
		} 
	if ($kode_satuansearch != '')
	{
		$kondisi .= " AND c.kode_satuan='$kode_satuansearch'";
		$sqlgkstoktake .= " AND bx.kode_satuan='$kode_satuansearch'";		
	}   
    
    if($mrpid!='')
    {
        $addJOIN = "INNER JOIN (SELECT kode_gk, kode_brg FROM mst_setup_minimal WHERE mrpid=$mrpid AND kode_gk=$kode_gk GROUP BY kode_gk, kode_brg) c ON(a.kode_gk=c.kode_gk AND a.kode_brg=c.kode_brg)";
        $addJOIN2 = "INNER JOIN (SELECT kode_gk, kode_brg FROM mst_setup_minimal WHERE mrpid=$mrpid AND kode_gk=$kode_gk GROUP BY kode_gk, kode_brg) c ON(ax.kode_gk=c.kode_gk AND bx.kode_brg=c.kode_brg)";
    } 
	
    //Hard code print yang tidak punya rak
    /*
    if($_SESSION['userdata']->pid=='1')
    {
        $mrpid = -1;
        $addJOIN = "LEFT JOIN (SELECT kode_gk, kode_brg FROM mst_setup_minimal WHERE mrpid=$mrpid AND kode_gk=$kode_gk GROUP BY kode_gk, kode_brg) c ON(a.kode_gk=c.kode_gk AND a.kode_brg=c.kode_brg)";
        $addJOIN2 = "LEFT JOIN (SELECT kode_gk, kode_brg FROM mst_setup_minimal WHERE mrpid=$mrpid AND kode_gk=$kode_gk GROUP BY kode_gk, kode_brg) c ON(ax.kode_gk=c.kode_gk AND bx.kode_brg=c.kode_brg)";
        $add_cx = " AND c.kode_brg ISNULL";
    }
    */
	if($kode_gk!='')
		{			
			$stid = $base->dbgetone("SELECT stid FROM stock_take WHERE kode_gk = ".$kode_gk." AND is_freeze IS TRUE");
			
			
			$tpl->assign(array(
					'STID' => $stid,
					'ROW' => $this->get_var('row'),
			));
			
			$freeze_time = $base->dbgetone("SELECT freeze_sdate FROM stock_take WHERE kode_gk = ".$kode_gk." AND is_freeze IS TRUE");
	
			$mypage = $this->get_var('halstok', 1);
			$mypage = ($mypage==0)? 1 : $mypage;
			$myrowperhal = 30;
			
            if($brg!='')
            $start_row = 0;
            else
			$start_row = ($mypage - 1) * $myrowperhal;
		
                
            if ($isdraft=='f')
			{   /*
				if ($istampil=='1')
				{  
				  $sqltampil =" Where cc.is_save_take=true AND cc.is_save_adj='t' ";  
                }
				else
				{
				  $sqltampil =" Where cc.is_save_adj=false ";
                }
                */
                if($istampil=='1') $sqltampil = '';
                elseif($istampil=='2') $sqltampil =" WHERE cc.is_save_adj=false ";
                elseif($istampil=='3') $sqltampil =" WHERE cc.is_save_take=true AND cc.is_save_adj='t' ";
			}
			else
			{   /*
				if ($istampil!='1')
					{$sqltampil =" Where cc.is_save_take is not true ";}
                else
				{
				  $sqltampil =" Where cc.is_save_adj=false ";
                }
                */
                if($istampil=='1') $sqltampil = '';
                elseif($istampil=='2') $sqltampil =" Where cc.is_save_take is not true ";
                elseif($istampil=='3') $sqltampil =" Where cc.is_save_adj=false ";
			}
                
            $sqlasli = "SELECT aa.kode_brg, aa.nama_brg, aa.kode_satuan, aa.reff_date, ROUND(aa.volume_sisa::NUMERIC,4) AS volume_sisa, aa.volume_movement,
                					 cc.selisih as volume_selisih,cc.real_stock as volume_real,
                                     cc.movement_adj, cc.adj_stock as volume_adj, cc.stidd, cc.gltid,
                                     cc.is_save_take,cc.hargaratarata,cc.is_save_adj,cc.keterangan ,cc.id_stock
                    FROM (
                    SELECT * FROM (
                            SELECT a.kode_brg,
                                   (SELECT nama_brg FROM mst_barang aa WHERE aa.kode_brg=a.kode_brg) AS nama_brg, 
                                   (SELECT kode_satuan FROM mst_barang aa WHERE aa.kode_brg=a.kode_brg) AS kode_satuan,
                                   (CASE WHEN SUM(CASE WHEN a.trans_date < '$freeze_time' THEN
                                                a.vol*b.isikecil ELSE 0 END)= 0 THEN '2050-01-01' ELSE a.reff_date END) AS reff_date,
                                   SUM(CASE WHEN a.trans_date < '$freeze_time' THEN
                                        a.vol*b.isikecil ELSE 0 END) AS volume_sisa,
                                   SUM(CASE WHEN (a.trans_date >= '$freeze_time') THEN
                                        a.vol*b.isikecil ELSE 0 END) AS volume_movement
                            FROM gl_transdetail a
                            INNER JOIN barang_satuan b ON (a.kode_brg=b.kode_brg AND a.kode_satuan=b.kode_satuan)
                            $addJOIN
                            INNER JOIN (SELECT kode_brg,nama_brg FROM mst_barang c WHERE is_aktif='t' AND is_logistik='$jenis_brg' $kondisi) z on z.kode_brg=a.kode_brg
                            WHERE a.kode_brg IS NOT NULL AND a.kode_satuan IS NOT NULL AND
                                           a.reff_date IS NOT NULL AND a.kode_gk IS NOT NULL
                                           AND a.gttid <> 6 AND (CASE WHEN (a.trans_date >= '$freeze_time' AND a.gttid=53) THEN FALSE ELSE TRUE END)
                                           $sqlgk $sqlgkc  $add_cx
                            GROUP BY a.kode_brg,a.reff_date
                            HAVING (SUM(CASE WHEN a.trans_date < '$freeze_time' THEN a.vol*b.isikecil ELSE 0 END) > 0) OR 
                                   (MAX(a.kode_brg) IN(SELECT ab.kode_brg 
                                                                                 FROM gl_transdetail ab, barang_satuan b WHERE ab.kode_brg=b.kode_brg AND ab.kode_satuan=b.kode_satuan AND
                                                                                 ab.kode_brg IS NOT NULL AND ab.kode_satuan IS NOT NULL AND
                                                                                    ab.kode_gk IS NOT NULL
                                                                                   AND ab.gttid <> 6 $hack1
                                                                                    AND ab.kode_gk = $kode_gk 
                                                                                 GROUP BY ab.kode_brg 
                                                                                 HAVING SUM(CASE WHEN ab.trans_date < '$freeze_time' THEN
                                                                                ab.vol*b.isikecil ELSE 0 END) = 0)) 
                            ORDER BY (SELECT nama_brg FROM mst_barang aa WHERE aa.kode_brg=a.kode_brg), a.reff_date desc) xx 
                            GROUP BY xx.kode_brg, xx.nama_brg, xx.kode_satuan, xx.reff_date, xx.volume_sisa, xx.volume_movement
                            ORDER BY xx.nama_brg, xx.reff_date desc
                          ) aa
                    LEFT JOIN
                          (SELECT bx.*,cx.nama_brg,ax.kode_gk
                           FROM stock_take_detail  bx
                           INNER JOIN stock_take ax ON ax.stid=bx.stid
                           INNER JOIN mst_barang cx ON bx.kode_brg=cx.kode_brg
                           $addJOIN2
            			   WHERE bx.stid =".$stid." $sqlgkstoktake AND bx.id_stock is null 
                           ORDER BY cx.nama_brg,exp_date
                           ) cc 
                    ON (aa.kode_brg = cc.kode_brg AND aa.reff_date = cc.exp_date)
                    $sqltampil            
                    ORDER BY nama_brg ASC ,reff_date desc,volume_sisa desc 
                    LIMIT ".$myrowperhal." OFFSET ".$start_row;
            	
			#echo '<PRE>'.$sqlasli.'</PRE>';
			//die('DIE');
				
			$base->db->beginTrans();
        	/* $base->dbquery("CREATE TEMPORARY TABLE tmp_stok_opname AS ".$sqlasli);	*/
			//$sql = "SELECT * FROM tmp_stok_opname ORDER BY nama_brg ASC ,volume_sisa desc,reff_date desc,nobatch";
			// kalo yang ini coy untuk mengambil stok yang nol dan expdate ayng paling gede 
			/* $sql = "select * from (
                    select * FROM tmp_stok_opname where volume_sisa <> 0
                    UNION ALL
                    select aa.* from 
                               (select * FROM tmp_stok_opname  where volume_sisa = 0) aa 
                               INNER JOIN 
                               (  select DISTINCT kode_brg,MAX(reff_date) as reff_date
					,max(nobatch) as nobatch
                                  FROM tmp_stok_opname where volume_sisa = 0 group by kode_brg
                               ) bb ON aa.kode_brg=bb.kode_brg AND aa.reff_date=bb.reff_date 
					AND aa.nobatch=bb.nobatch
                           
              ) x ORDER BY nama_brg ASC ,volume_sisa desc,reff_date desc,nobatch "; */
			  $sql = $sqlasli;
			//echo '<PRE>'.$sql.'</PRE>';
			$add_link .= "?mod=".$this->Q['mod'];
			$add_link .= "&cmd=".$this->Q['cmd'];
			$add_link .= "&cmd=".$this->Q['cmd'];
			$add_link .="&kode_gk=".$kode_gk."&isdraft=".$isdraft."&stid=".$stid."&brg=".$brg."&tampil=".$istampil."&jenis_brg=".$jenis_brg."&mrpid=".$this->get_var('mrpid')."&kode_satuansearch=".$kode_satuansearch;
			$add_link .="&kode_golbrg=".$kode_golbrg."&kel_brg=".$kel_brg;
			$linkprev = $add_link."&halstok=".($mypage - 1);
			if($mypage == 1)	
				$prev = "Previous";
			else			
				$prev = "<a href=".$linkprev.">Previous</a>";
			
			$linknext = $add_link."&halstok=".($mypage + 1);
			$next = "<a href=".$linknext.">Next</a>";
			
			//echo $linkprev.'<br>'.$linknext;
			
			$tpl->assign('PREV',$prev);
			$tpl->assign('NEXT',$next);
			
			/*
			$p = new TeraNavbar($base);
			if ($this->get_var('row')=='')
			{
				$pg=$this->get_var('halstok');
				$p->row = $pg-1;
			}
			else
			{
				$p->row = $this->get_var('row');
			}
			
			//$p->row = $this->get_var('row');
			$p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
			$pagecount=30;
			$rs = $p->Execute($sql,$pagecount,$pagecount);
			$l= "";
			$links = $p->getlinks("all","on");
			//echo 'akim '.count($links);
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
			} */
			
			$rs = $base->dbquery($sql);
			
			if($rs->EOF)
			{
				$tpl->Assign('row','<tr><td colspan="13">Data tidak ditemukan</td></tr>');
			}
			
			$no = 0;
			$sudah=0;
			while (!$rs->EOF)
			{
				if (($rs->fields['is_save_adj']=='t') and ($rs->fields['is_save_take']=='t' ) )
				{
					$warna='brown';
					$vdis='style="display:none"';
					$btnsave='';
					$sudah ++;
					$vread='readonly="readonly"';
				}
				elseif(($rs->fields['is_save_take']=='t') and ($isdraft=='t')) 
			  	{
				 $warna='green';
				 $vdis='style="display:none"';
				 $btnsave='Edit';
				 $vread='';
				 }
				elseif(($rs->fields['is_save_take']=='t') and ($isdraft=='f')) 
			  	{
					$warna='green';
				 	$vdis='';
				 	$btnsave='Save Final';
					$vread='readonly="readonly"';
				}
				else {$warna='';$vdis='style="display:none"';$btnsave='Simpan';}
			     
                $is_parent ='';
                 
                //Aduh terpaksa mas bro query disini, Query ngejar tayang stok take 8des2011 
                $stidd_parent = ($rs->fields['stidd']=='')?-100:$rs->fields['stidd']; 
                $rs_dtbaru =$base->dbQuery("SELECT a.*, b.nama_brg, a.exp_date AS reff_date FROM stock_take_detail a, mst_barang b WHERE id_stock=".$stidd_parent." AND a.kode_brg=b.kode_brg");
                
                if(!$rs_dtbaru->EOF)
                {
                    //$dmove=($rs_dtbaru->fields['volume_movement']=='')?0:$rs_dtbaru->fields['volume_movement'];
                    $dmove =0;
                    if (($rs_dtbaru->fields['is_save_take']=='t') and ($isdraft=='f'))
                    {
    					if($rs_dtbaru->fields['real_stock']==0 and $dmove < 0 and $rs_dtbaru->fields['volume_sisa']==0)
    					{
    						$vadjakhir= $rs_dtbaru->fields['selisih'];
    					}
    					else
    					{
    						$vadjakhir= $rs_dtbaru->fields['adj_stock'];
    					}	
    					
    				}	
    				else
    				{
    					$vadjakhir= $rs_dtbaru->fields['adj_stock'];
    				}
                    /*
                    $no += 1;
                    $data_old ='<input type="hidden" name="is_save_take[$no]" id="is_save_take[$no]" value="{VSAVETAKE}" />
                                <input type="hidden" name="is_save_adj[$no}]" id="is_save_adj[$no]" value="{VSAVEADJ}" />
                                <input type="hidden" name="kode[$no]" id="kode[$no]" value="{CODES}" />
                                <input type="hidden" name="nama_brg[{VNO}]" id="nama_brg[{VNO}]" value="{NAME}" readonly="readonly"/>
                                <input type="hidden" name="exp_date[{VNO}]" id="exp_date[{VNO}]" value="{EXP_UNIT}" size="8" />
							    <input type="hidden" name="exp_date_asli[{VNO}]" id="exp_date_asli[{VNO}]" value="{EXP_UNIT}" />
                                <input type="hidden" name="satuan[{VNO}]" id="satuan[{VNO}]" value="{VUNIT}" />
                                <input type="hidden" name="sisa[{VNO}]" id="sisa[{VNO}]" value="{ONHAND}" />
                                <input name="real[{VNO}]" type="hidden" id="real[{VNO}]" size="5" value="{VREAL}" />
                                <input type="hidden" name="realasli[{VNO}]" id="realasli[{VNO}]" value="{VREAL}" />
                                <input name="selisih[{VNO}]" type="hidden" id="selisih[{VNO}]" size="5" readonly="readonly" value="{VSELISIH}" />
                                <input type="hidden" name="move[{VNO}]" id="move[{VNO}]" value="{VMOVEMENT}" />
                                <input name="adj[{VNO}]" type="hidden" id="adj[{VNO}]" value="{VADJ}" />
                                <input type="hidden" name="adjasli[{VNO}]" id="adjasli[{VNO}]" value="{VADJ}" />
                                <input name="akhir[{VNO}]" type="hidden" id="akhir[{VNO}]" size="5" readonly="readonly" value="{VAKHIR}" />
                                <input name="keterangan[{VNO}]" type="hidden" id="keterangan[{VNO}]"  value="{VKET}" onKeyPress="cekKeterangan({VNO});" />
                                <input type="hidden" name="gltid[{VNO}]" id="gltid[{VNO}]" value="{GLTID}" />
        					    <input type="hidden" name="stidd[{VNO}]" id="stidd[{VNO}]" value="{STIDD}" />
                                <input type="hidden" name="id_stock[{VNO}]" id="id_stock[{VNO}]" value="{vid_stock}" />';
                                
                    */
                    $tpl->assignDynamic('row', array(
    					'VNO'          => $no++,
    					'CODES'        => $rs_dtbaru->fields['kode_brg'],
    					'NAME'         => $rs_dtbaru->fields['nama_brg'],
    					'EXP_UNIT'     => date('Y-m-d',strtotime($rs_dtbaru->fields['reff_date'])),
    					'EXP_UNITTXT'  => ($rs_dtbaru->fields['movement_adj']!='') ? $rs_dtbaru->fields['reff_date'] : '',
    					'VUNIT'        => $rs_dtbaru->fields['kode_satuan'],
    					'ONHAND'       => '0',//$rs_dtbaru->fields['volume_sisa'],
    					'VREAL'        => $rs_dtbaru->fields['real_stock'],
    					'VSELISIH'     => $rs_dtbaru->fields['selisih'],
    					'VMOVEMENT'    => '0',//($rs_dtbaru->fields['is_save_adj']=='t')?$rs_dtbaru->fields['movement_adj']:$dmove,
    					'VADJ'         => $vadjakhir,
    					'VADJAM'       => ($rs_dtbaru->fields['is_save_take']||$rs_dtbaru->fields['is_save_adj'])? number_format($adjakhir*$rs->fields['hargaratarata'],2,',','.'):0,	
    					'VAKHIR'       => ($rs_dtbaru->fields['movement_adj']!='') ? $rs_dtbaru->fields['volume_sisa'] + $rs_dtbaru->fields['movement_adj'] + $vadjakhir : '',
    					'HIDEIFFINISH' => ($rs_dtbaru->fields['movement_adj']!='') ? 'none' : '',
    					'CLASSFINISH'  => $warna,
    					'GLTID'		   => $rs_dtbaru->fields['gltid'],
    					'STIDD'		   => $rs_dtbaru->fields['stidd'],
    					'BTNSAVE'	   => $btnsave,	
    					'VWACOST'	   => ($rs_dtbaru->fields['is_save_take']) ? round($rs->fields['hargaratarata'],2) : round($rs->fields['wac'],2),	
    					'VAMOUNT'	   => ($rs_dtbaru->fields['is_save_take']) ? number_format($rs->fields['hargaratarata']*$rs_dtbaru->fields['volume_sisa'],2,',','.') : number_format($rs->fields['wac']*$rs_dtbaru->fields['volume_sisa'],2,',','.'),	
    					'VBATCH'	   => '-', //ltrim($rs->fields['nobatch']),	
    					'VSAVETAKE'	   => $rs->fields['is_save_take'],	
    					'VSAVEADJ'	   => $rs->fields['is_save_adj'],
    					'VDIS'		   => $vdis,
    					'VREAD'		   => $vread,
    					'VKET'		   => $rs_dtbaru->fields['keterangan'],
    					'vid_stock'	   => '',
                        'VID_PARENT'   => $rs->fields['stidd'],
                        'VIS_PARENT'   => ''
					));
				    $tpl->parseConcatDynamic('row');
                    
                    //Parentnya udah ga bisa diotak-atik lagi exp_datenya, 
                    //karena recordnya sudah diganti sama anaknya yg diatas(tidak bisa diganti 2kali, 
                    //ribet di savenya ntar karena apa yg diview harus sama dengan yg ada di print-nan)
                    //Jadi satu record volume dari gl_transdetail, 
                    //maksimal mempunyai 1 record tambahan baru di stok take draft jika terjadi perubahan exp date
                    $vread='readonly="readonly"'; 
                    $is_parent ='yes';
                } //END IF rs_dtbaru
                
				$dmove=($rs->fields['volume_movement']=='')?0:$rs->fields['volume_movement'];
				
				if (($rs->fields['is_save_take']=='t') and ($isdraft=='f'))
                {
					if($rs->fields['volume_real']==0 and $dmove < 0 and $rs->fields['volume_sisa']==0)
					{
						$vadjakhir= $rs->fields['volume_selisih'];
					}
					else
					{
						$vadjakhir= $rs->fields['volume_adj'];
					}	
					
				}	
				else
				{
					$vadjakhir= $rs->fields['volume_adj'];
				}
                  
				 $tpl->assignDynamic('row', array(
					'VNO'          => $no++,
					'CODES'        => $rs->fields['kode_brg'],
					'NAME'         => $rs->fields['nama_brg'],
					'EXP_UNIT'     => $rs->fields['reff_date'],
					'EXP_UNITTXT'  => ($rs->fields['movement_adj']!='') ? $rs->fields['reff_date'] : '',
					'VUNIT'        => $rs->fields['kode_satuan'],
					'ONHAND'       => round($rs->fields['volume_sisa'],4),
					'VREAL'        => $rs->fields['volume_real'],
					'VSELISIH'     => round($rs->fields['volume_selisih'],4),
					//'VMOVEMENT'    => (is_null($rs->fields['volume_movement']))?0:$rs->fields['volume_movement'],
					'VMOVEMENT'    => ($rs->fields['is_save_adj']=='t')?$rs->fields['movement_adj']:$dmove,
					//($rs->fields['movement_adj']!='') ? $rs->fields['movement_adj'] : $rs->fields['volume_movement'],
					'VADJ'         => $vadjakhir,//$rs->fields['volume_adj'],
					//'VAKHIR'       => $rs->fields['volume_sisa'] + $rs->fields['volume_movement']+ $rs->fields['volume_adj'],
					'VADJAM'  => ($rs->fields['is_save_take']||$rs->fields['is_save_adj'])? number_format($adjakhir*$rs->fields['hargaratarata'],2,',','.'):0,	
					//'VAKHIR'       =>($rs->fields['movement_adj']!='') ? $rs->fields['volume_sisa'] + $rs->fields['movement_adj'] + $rs->fields['volume_adj'] : '',
					//'VAKHIR'       =>($rs->fields['movement_adj']!='') ? $rs->fields['volume_sisa'] + $rs->fields['movement_adj'] + $vadjakhir : '',
					'VAKHIR'       =>($rs->fields['movement_adj']!='') ? round($rs->fields['volume_sisa'] + $rs->fields['movement_adj'] + $vadjakhir,3) : '',
					'HIDEIFFINISH' => ($rs->fields['movement_adj']!='') ? 'none' : '',
					'CLASSFINISH'  => $warna,
					'GLTID'		   => $rs->fields['gltid'],
					'STIDD'		   => $rs->fields['stidd'],
					'BTNSAVE'	   => $btnsave,
					//'VWACOST'	   => ($rs->fields['is_save_take']) ? number_format($rs->fields['hargaratarata'],2,',','.') : number_format($rs->fields['wac'],2,',','.'),	
					//'VWACOST'	   => ($rs->fields['is_save_take']) ? number_format($rs->fields['hargaratarata'],2,',','.') : number_format($rs->fields['wac'],2,',','.'),	
					'VWACOST'	   => ($rs->fields['is_save_take']) ? round($rs->fields['hargaratarata'],2) : round($rs->fields['wac'],2),	
					'VAMOUNT'	   => ($rs->fields['is_save_take']) ? number_format($rs->fields['hargaratarata']*$rs->fields['volume_sisa'],2,',','.') : number_format($rs->fields['wac']*$rs->fields['volume_sisa'],2,',','.'),	
					'VBATCH'	   => '-', //ltrim($rs->fields['nobatch']),	
					'VSAVETAKE'	   => $rs->fields['is_save_take'],	
					'VSAVEADJ'	   => $rs->fields['is_save_adj'],
					'VDIS'		   => $vdis,
					'VREAD'		   => $vread,
					'VKET'		   => $rs->fields['keterangan'],
					'vid_stock'	   =>$rs->fields['id_stock'],
                    'VID_PARENT'   => '',
                    'VIS_PARENT'   => $is_parent
					));
				 $tpl->parseConcatDynamic('row');
				$rs->movenext();
			}
			
			$tpl->Assign(array(
					'getrow' => $this->get_var('row', 0),
					'kodegk_all'	=>$kode_gk,
					'isdraft'=>$isdraft,
					'stid'=>$stid,
					'brg2'=>$brg,
					'CHECKEDVAL'=>$checked,
					'TAMPILNYA'=>$istampil,
					));
		}
		else
		{
      		$tpl->Assign('row','');
			$tpl->assign('PREVNEXT','');
		}
		$display='';
		if ($sudah==$no)
		{ $display='style="display:none"'; }
		$tpl->Assign('VBDIS',$display);
		
		$base->db->rollbackTrans();
		$this->tpl = $tpl;
  }/*}}}*/
  
  function sub_print_stockcount($base) /*{{{*/
    {
        $tpl = $base->_get_tpl('print_stockcount.html');
        $tpl->defineDynamicBlock('row');
        #if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
        $kode_gk = $this->get_var('kode_gk');
        $isdraft=$this->get_var('isdraft');
		$kel_brg = $this->get_var('kel_brg');
		$brg = $this->get_var('brg');
		$kode_golbrg= $this->get_var('kode_golbrg');
		$kode_satuansearch= $this->get_var('kode_satuansearch');
		$mrpid = $this->get_var('mrpid');
        $jenis_brg = $this->get_var('jenis_brg');
        
		$namagudang=$base->dbgetone("select otoritas_d from mst_otoritas_d where kode_otoritas_d=$kode_gk");
		$namagol=$base->dbgetone("select golongan from mst_golongan where kode_golongan='".$kode_golbrg."'");
		
        $tpl->assign(array(
              'STOCK COUNT REPORT' => $base->getLang('STOCK COUNT REPORT'),
              'Tanggal'            => $base->getLang('Tanggal'),
              'NAMA BARANG'        => $base->getLang('NAMA BARANG'),
              'SATUAN'             => $base->getLang('SATUAN'),
              'TERSEDIA'           => $base->getLang('TERSEDIA'),
              'REAL'               => $base->getlang('REAL'),
			  'AMOUNT'			   => $base->getlang('AMOUNT'),
              'EXPIRED'            => $base->getLang('EXPIRED'),
              'VTGL'               => date('d F Y'), 
			  'NOBATCH'				=> $base->getLang('NOBATCH'),
			  'GUDANG'				=>$namagudang,
			  'NAMAGOL'				=>($namagol=='')?'':'Nama Golongan : '.$namagol,
			  
        ));
		$sqlgkstoktake='';
		$sqlgkc='';
		if($kode_gk!='')
			{
				$sqlgk = ' AND a.kode_gk = '.$kode_gk.' ';
				$sqlgkstoktake = ' AND ax.kode_gk = '.$kode_gk.' ';
			}
		if ($kel_brg != '')
			{
			  $kondisi .= " AND c.kel_brg='$kel_brg'";
			  $sqlgkstoktake .= " AND cx.kel_brg = '$kel_brg'";
			} 
		if ($kode_golbrg != '')
			{
			  $kondisi .= " AND c.kode_golbrg='$kode_golbrg'";
			  $sqlgkstoktake .= " AND cx.kode_golbrg = '$kode_golbrg'";
			}    
			
		if ($brg != '')
		{
		  //$sqlgkc .= " AND lower(c.kode_brg||c.nama_brg) ILIKE '%".strtolower($brg)."%'";
		  $sqlgkstoktake .= " AND lower(bx.kode_brg||cx.nama_brg) ILIKE '%".strtolower($brg)."%'";
          $kondisi = " AND lower(c.kode_brg||c.nama_brg) ILIKE '%$brg%'";
		}
		if ($kode_satuansearch != '')
		{
			$kondisi .= " AND c.kode_satuan='$kode_satuansearch'";
			$sqlgkstoktake .= " AND bx.kode_satuan='$kode_satuansearch'";	
		}
		
        if($kode_gk!='')
		{	
        $stid = $base->dbgetone("SELECT stid FROM stock_take WHERE kode_gk = ".$kode_gk." AND is_freeze IS TRUE");
		$freeze_time = $base->dbgetone("SELECT freeze_sdate FROM stock_take WHERE kode_gk = ".$kode_gk." AND is_freeze IS TRUE");
	        
            if(($mrpid!='') AND ($mrpid!='0'))
            {
                $addJOIN = "INNER JOIN mst_setup_minimal c ON(a.kode_gk=c.kode_gk AND a.kode_brg=c.kode_brg AND c.kode_gk=$kode_gk AND c.mrpid=$mrpid)";
                $addJOIN2 = "INNER JOIN mst_setup_minimal c ON(ax.kode_gk=c.kode_gk AND bx.kode_brg=c.kode_brg AND c.kode_gk=$kode_gk AND c.mrpid=$mrpid)";
            }
                
            //Hard code print
            /*
            if($_SESSION['userdata']->pid=='1')
            {
                $mrpid = -1;
                $addJOIN = "LEFT JOIN (SELECT kode_gk, kode_brg FROM mst_setup_minimal WHERE mrpid=$mrpid AND kode_gk=$kode_gk GROUP BY kode_gk, kode_brg) c ON(a.kode_gk=c.kode_gk AND a.kode_brg=c.kode_brg)";
                $addJOIN2 = "LEFT JOIN (SELECT kode_gk, kode_brg FROM mst_setup_minimal WHERE mrpid=$mrpid AND kode_gk=$kode_gk GROUP BY kode_gk, kode_brg) c ON(ax.kode_gk=c.kode_gk AND bx.kode_brg=c.kode_brg)";
                $add_cx = " AND c.kode_brg ISNULL";
            }
            */
            $sql = "SELECT aa.kode_brg, aa.nama_brg, aa.kode_satuan, aa.reff_date, aa.volume_sisa, aa.volume_movement,
                					 cc.selisih as volume_selisih,cc.real_stock as volume_real,
                                     cc.movement_adj, cc.adj_stock as volume_adj, cc.stidd, cc.gltid,
                                     cc.is_save_take,cc.hargaratarata,cc.is_save_adj,cc.keterangan ,cc.id_stock
                    FROM (
                    SELECT * FROM (
                            SELECT a.kode_brg,
                                   (SELECT nama_brg FROM mst_barang aa WHERE aa.kode_brg=a.kode_brg) AS nama_brg, 
                                   (SELECT kode_satuan FROM mst_barang aa WHERE aa.kode_brg=a.kode_brg) AS kode_satuan,
                                   (CASE WHEN SUM(CASE WHEN a.trans_date < '$freeze_time' THEN
                                                a.vol*b.isikecil ELSE 0 END)= 0 THEN '2050-01-01' ELSE a.reff_date END) AS reff_date,
                                   SUM(CASE WHEN a.trans_date < '$freeze_time' THEN
                                        a.vol*b.isikecil ELSE 0 END) AS volume_sisa,
                                   SUM(CASE WHEN (a.trans_date >= '$freeze_time') THEN
                                        a.vol*b.isikecil ELSE 0 END) AS volume_movement
                            FROM gl_transdetail a
                            INNER JOIN barang_satuan b ON (a.kode_brg=b.kode_brg AND a.kode_satuan=b.kode_satuan)
                            $addJOIN
                            INNER JOIN (SELECT kode_brg,nama_brg FROM mst_barang c WHERE c.is_aktif='t' AND is_logistik='$jenis_brg' $kondisi) z on z.kode_brg=a.kode_brg
                            WHERE a.kode_brg IS NOT NULL AND a.kode_satuan IS NOT NULL AND
                                           a.reff_date IS NOT NULL AND a.kode_gk IS NOT NULL
                                           AND a.gttid <> 6 AND (CASE WHEN (a.trans_date >= '$freeze_time' AND a.gttid=53) THEN FALSE ELSE TRUE END)
                                           $sqlgk $sqlgkc  $add_cx
                            GROUP BY a.kode_brg,a.reff_date
                            HAVING (SUM(CASE WHEN a.trans_date < '$freeze_time' THEN a.vol*b.isikecil ELSE 0 END) > 0) OR 
                                   (MAX(a.kode_brg) IN(SELECT ab.kode_brg 
                                                                                 FROM gl_transdetail ab, barang_satuan b WHERE ab.kode_brg=b.kode_brg AND ab.kode_satuan=b.kode_satuan AND
                                                                                 ab.kode_brg IS NOT NULL AND ab.kode_satuan IS NOT NULL AND
                                                                                    ab.kode_gk IS NOT NULL
                                                                                   AND ab.gttid <> 6 
                                                                                    AND ab.kode_gk = $kode_gk 
                                                                                 GROUP BY ab.kode_brg 
                                                                                 HAVING SUM(CASE WHEN ab.trans_date < '$freeze_time' THEN
                                                                                ab.vol*b.isikecil ELSE 0 END) = 0)) 
                            ORDER BY (SELECT nama_brg FROM mst_barang aa WHERE aa.kode_brg=a.kode_brg), a.reff_date desc) xx 
                            GROUP BY xx.kode_brg, xx.nama_brg, xx.kode_satuan, xx.reff_date, xx.volume_sisa, xx.volume_movement
                            ORDER BY xx.nama_brg, xx.reff_date desc
                          ) aa
                    LEFT JOIN
                          (SELECT bx.*,cx.nama_brg,ax.kode_gk
                           FROM stock_take_detail  bx
                           INNER JOIN stock_take ax ON ax.stid=bx.stid
                           INNER JOIN mst_barang cx ON bx.kode_brg=cx.kode_brg
                           $addJOIN2
            			   WHERE bx.stid =".$stid." $sqlgkstoktake AND bx.id_stock is null 
                           ORDER BY cx.nama_brg,exp_date
                           ) cc 
                    ON (aa.kode_brg = cc.kode_brg AND aa.reff_date = cc.exp_date)
                                
                    ORDER BY nama_brg ASC ,reff_date desc,volume_sisa desc ";
			
			//$base->db->beginTrans();
        	
            /*$base->dbquery("CREATE TEMPORARY TABLE tmp_stok_opname AS ".$sql);		
			
			$sql = " select * from (
                    select * FROM tmp_stok_opname where volume_sisa <> 0
                    UNION ALL
                    select aa.* from 
                               (select * FROM tmp_stok_opname  where volume_sisa = 0) aa 
                               INNER JOIN 
                               (  select DISTINCT kode_brg,MAX(reff_date) as reff_date
					,max(nobatch) as nobatch
                                  FROM tmp_stok_opname where volume_sisa = 0 group by kode_brg
                               ) bb ON aa.kode_brg=bb.kode_brg AND aa.reff_date=bb.reff_date 
					AND aa.nobatch=bb.nobatch
                           
              ) x ORDER BY nama_brg ASC ,volume_sisa desc,reff_date desc,nobatch ";
			*/
			//$rs =$base->dbquery($sql);	
			$p = new TeraNavbar($base);
			$prow=$this->get_var('row',0);
			$p->show_page_num =false; //ngga ada nomor halaman biar querynya cepat ...
			//$rs = $p->Execute($sql,($base->kcfg['maxnum']*2),($base->kcfg['maxnum']*2));
			$rs = $p->Execute($sql,1350,1350);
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
				$tpl->Assign('row','');
			}
		}
		$i=1;
		//$prow=($prow==0)?$prow:$prow+1;
		$j=1;
        $rak = $base->dbGetOne("SELECT nama_rak FROM mst_rak_penyimpanan WHERE mrpid=$mrpid");
        while(!$rs->EOF)
        {
           // $wac=$base->dbGetOne("SELECT get_avg_value('".$rs->fields['kode_brg']."','".$rs->fields['kode_satuan']."')");
		   $wac=($rs->fields['is_save_take'])?$rs->fields['hargaratarata']:$rs->fields['amount'];
		   
			
            $is_parent ='';
                 
                //Aduh terpaksa mas bro query disini, Query ngejar tayang stok take 8des2011 
                $stidd_parent = ($rs->fields['stidd']=='')?-100:$rs->fields['stidd']; 
                $rs_dtbaru =$base->dbQuery("SELECT a.*, b.nama_brg, a.exp_date AS reff_date FROM stock_take_detail a, mst_barang b WHERE id_stock=".$stidd_parent." AND a.kode_brg=b.kode_brg");
                
                if(!$rs_dtbaru->EOF)
                {
                    //$dmove=($rs_dtbaru->fields['volume_movement']=='')?0:$rs_dtbaru->fields['volume_movement'];
                    $dmove =0;
                    if (($rs_dtbaru->fields['is_save_take']=='t') and ($isdraft=='f'))
                    {
    					if($rs_dtbaru->fields['real_stock']==0 and $dmove < 0 and $rs_dtbaru->fields['volume_sisa']==0)
    					{
    						$vadjakhir= $rs_dtbaru->fields['selisih'];
    					}
    					else
    					{
    						$vadjakhir= $rs_dtbaru->fields['adj_stock'];
    					}	
    					
    				}	
    				else
    				{
    					$vadjakhir= $rs_dtbaru->fields['adj_stock'];
    				}
        
                    $tpl->assignDynamic('row', array(
    					'VNO'          => $no++,
    					'VKODE_BRG'        => $rs_dtbaru->fields['kode_brg'],
    					'VNAMA_BRG'         => $rs_dtbaru->fields['nama_brg'],
    					'VEXPIRED'     => date('Y-m-d',strtotime($rs_dtbaru->fields['reff_date'])),
    					'VSATUAN'        => $rs_dtbaru->fields['kode_satuan'],
    					'ONHAND'       => '0',//$rs_dtbaru->fields['volume_sisa'],
    					'VREAL'        => $rs_dtbaru->fields['real_stock'],
    					'VSELISIH'     => $rs_dtbaru->fields['selisih'],
    					'VMOVEMENT'    => '0',//($rs_dtbaru->fields['is_save_adj']=='t')?$rs_dtbaru->fields['movement_adj']:$dmove,
    					'VADJ'         => $vadjakhir,
    					'VADJAM'       => ($rs_dtbaru->fields['is_save_take']||$rs_dtbaru->fields['is_save_adj'])? number_format($adjakhir*$rs->fields['hargaratarata'],2,',','.'):0,	
    					'VAKHIR'       => ($rs_dtbaru->fields['movement_adj']!='') ? $rs_dtbaru->fields['volume_sisa'] + $rs_dtbaru->fields['movement_adj'] + $vadjakhir : '',
    					'HIDEIFFINISH' => ($rs_dtbaru->fields['movement_adj']!='') ? 'none' : '',
    					'CLASSFINISH'  => $warna,
    					'GLTID'		   => $rs_dtbaru->fields['gltid'],
    					'STIDD'		   => $rs_dtbaru->fields['stidd'],
    					'BTNSAVE'	   => $btnsave,	
    					'VWACOST'	   => ($rs_dtbaru->fields['is_save_take']) ? round($rs->fields['hargaratarata'],2) : round($rs->fields['wac'],2),	
    					'VAMOUNT'	   => ($rs_dtbaru->fields['is_save_take']) ? number_format($rs->fields['hargaratarata']*$rs_dtbaru->fields['volume_sisa'],2,',','.') : number_format($rs->fields['wac']*$rs_dtbaru->fields['volume_sisa'],2,',','.'),	
    					'VBATCH'	   => '-', //ltrim($rs->fields['nobatch']),	
    					'VSAVETAKE'	   => $rs->fields['is_save_take'],	
    					'VSAVEADJ'	   => $rs->fields['is_save_adj'],
    					'VDIS'		   => $vdis,
    					'VREAD'		   => $vread,
    					'VKET'		   => $rs_dtbaru->fields['keterangan'],
    					'vid_stock'	   => '',
                        'VID_PARENT'   => $rs->fields['stidd'],
                        'VIS_PARENT'   => '',
                        'VBREAK'       => ''
					));
				    $tpl->parseConcatDynamic('row');
                    
                    //Parentnya udah ga bisa diotak-atik lagi exp_datenya, 
                    //karena recordnya sudah diganti sama anaknya yg diatas(tidak bisa diganti 2kali, 
                    //ribet di savenya ntar karena apa yg diview harus sama dengan yg ada di print-nan)
                    //Jadi satu record volume dari gl_transdetail, 
                    //maksimal mempunyai 1 record tambahan baru di stok take draft jika terjadi perubahan exp date
                    $vread='readonly="readonly"'; 
                    $is_parent ='yes';
                } //END IF rs_dtbaru
                
           $tpl->assignDynamic('row',array(
			  	 'VBREAK'	  =>($i%30==0)? '
				  				
								</tbody>
								</table>
								<div style="font-style:italic"> HAL : '.(($prow*45)+($j++)).' Gudang : '.$namagudang.', Rak Penyimpanan : '.$rak.' </div>
								<div style="page-break-after: always;"> </div>
								
								<table width="100%" style="margin:0;padding:0;font-size:8pt;">
								<tr>
								<th width="3cm">KODE BRG</th>
								<th>{NAMA BARANG}</th>
								<th width="1.5cm">{SATUAN}</th>
								<th width="2cm">{EXPIRED}</th>
								<th width="1cm">{REAL}</th>
								</tr>
								
								<tbody>':'',						   
				 
				  'VNO'		  => $i++,	
				 
                  'VKODE_BRG' => $rs->fields['kode_brg'],
                  'VNAMA_BRG' => $rs->fields['nama_brg'],
                  'VSATUAN'   => $rs->fields['kode_satuan'],
                  'VEXPIRED'  => ($rs->fields['exp_date_new']=='')?date('Y-m-d',strtotime($rs->fields['reff_date'])):date('Y-m-d',strtotime($rs->fields['exp_date_new'])),
                  'VWAC'      => number_format($wac,2,',','.'), 
				  'VAMOUNT'   => number_format($wac*$rs->fields['volume_sisa'],2,',','.'), 
                  'VTERSEDIA' => $rs->fields['volume_sisa'],
                  'VREAL'     => $rs->fields['volume_real'],
				  'VNOBATCH'	=>$rs->fields['nobatch'],
				 
	        ));
           
            $tpl->parseConcatDynamic('row');
            $rs->movenext();
            
            if($rs->EOF)
            {
                $tpl->assignDynamic('row',array(
			  	 'VBREAK'	  =>'
								</tbody>
								</table>
                                <div style="font-style:italic"> HAL : '.(($prow*45)+($j++)).' Gudang : '.$namagudang.', Rak Penyimpanan : '.$rak.' </div>
                                <div style="page-break-after: always;"> </div>',
                 'VNO'		  => '',	
				 
                  'VKODE_BRG' => '',
                  'VNAMA_BRG' => '',
                  'VSATUAN'   => '',
                  'VEXPIRED'  => '',
                  'VWAC'      => '', 
				  'VAMOUNT'   => '', 
                  'VTERSEDIA' => '',
                  'VREAL'     => '',
				  'VNOBATCH'  => '',
				));
                $tpl->parseConcatDynamic('row');
            }  
        }
        
		$base->db->rollbackTrans();
        $this->tpl  =$tpl;
        
    }/*}}}*/

	
	//stock_opname_report	
  function sub_stock_opname_report($base)/*{{{*/
  { 
		$dt = new DateParse();
		if($this->get_var('xls') == 'yes'){
			header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=stock_opname_report.xls');
			$tpl = $base->_get_tpl('pharmacy_depot_stock_opname_excel.html');
		}else{
			$tpl = $base->_get_tpl('pharmacy_depot_stock_opname.html');
		}
		$tpl->defineDynamicBlock(array('row'));
				
		$kode_gk = $this->get_var('kode_gk');
		$tgl1 = $this->get_var('tgl1',date('d-m-Y'));
		$tgl2 = $this->get_var('tgl2',date('d-m-Y'));

	//	$base->db->debug = true;
		$sql1 = "SELECT distinct b.otoritas_d AS nama_ruang,b.kode_otoritas_d AS kode_ruang, c.is_freeze
             			 FROM mst_otoritas_d b, stock_take c
						 WHERE b.kode_otoritas_d = c.kode_gk AND c.is_finish = true
						 ORDER BY b.otoritas_d ";
		
    $rs1 = $base->dbquery($sql1);
				
    $tpl->assign(array(
         // 'LIST'  => $base->getLang('STOK OPNAME REPORT'), 
          'LIST'  => $base->getLang('LAPORAN STOK OPNAME'), // andri faj
          // 'GUDANG'  => $base->getLang('Ruangan'), 
          'GUDANG'  => $base->getLang('Bagian'), // andri faj
          'UNIT_BAGIAN'  => $base->getLang('UNIT/BAGIAN'), // andri faj
          'SGUDANG' => $rs1->getMenu2('kode_gk',$kode_gk,true,false,0," id='kode_gk' class='textbox'"),
          // 'LIHAT' => $base->getLang('Lihat'), 
          'LIHAT' => $base->getLang('view'), // andri faj
					
          'NO' => $base->getLang('No'),
          // 'SDATE' => $base->getLang('Waktu Freeze'), 
          'SDATE' => $base->getLang('TGL. PEMBEKUAN STOK'), // andri faj
          // 'SUSER' => $base->getLang('User Freeze'), 
          'SUSER' => $base->getLang('PETUGAS YG MEMBEKUKAN'), // andri faj
          // 'EDATE' => $base->getLang('Waktu Un-freeze'), 
          'EDATE' => $base->getLang('TGL. AKTIVASI STOK
'), // andri faj
          // 'EUSER' => $base->getLang('User Un-freeze'),
          'EUSER' => $base->getLang('PETUGAS YG MENGAKTIVASI'), // andri faj
					'VTGL1' => $tgl1,
					'VTGL2' => $tgl2,
					'KODE_GK' => $kode_gk,
		  		'SID'=>MYSID
	  ));
	 
	 	if($kode_gk!='')
			$sql_add = " AND a.kode_gk = ".$kode_gk." ";
	 
	  $sql = "SELECT a.*,d.otoritas_d , b.name_real as id_freeze, c.name_real as id_unfreeze
					  FROM stock_take a, person b, person c, mst_otoritas_d d
					  WHERE a.createid_freeze = b.pid AND a.createid_unfreeze = c.pid AND a.kode_gk = d.kode_otoritas_d ".$sql_add."
						AND DATE(a.freeze_sdate) BETWEEN '".$tgl1."' AND '".$tgl2."'
					  ORDER BY d.otoritas_d, a.freeze_edate desc"; 
		 
		$p = new TeraNavbar($base);
    $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
    if ($this->get_var('xls') == 'yes')
    {
      $rs = $base->dbquery($sql); //ngga ada paging
    }
    else
    {
      $rs = $p->Execute($sql,($base->kcfg['maxnum']*2),($base->kcfg['maxnum']*2));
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

    //$rs = $base->dbquery($sql);
    if ($rs->EOF)
    {
      $tpl->Assign('row','');
    }
		
		$row = $this->get_var('row');
		$rows = $row * $base->kcfg['maxnum'] * 2;
		$no =1+$rows;
    while (!$rs->EOF)
    {
      $tpl->assignDynamic('row', array(
					'VNO'						=> $no++,
					'VGUDANG'       => $rs->fields['otoritas_d'],
          'VSDATE' 				=> $dt->dbtstamp2stringlong($rs->fields['freeze_sdate']),
          'VSUSER' 				=> $rs->fields['id_freeze'],
          'VEDATE' 				=> $dt->dbtstamp2stringlong($rs->fields['freeze_edate']),
          'VEUSER' 				=> $rs->fields['id_unfreeze'],
          'STID' 				=> $rs->fields['stid'],
          'KODE_GK' 			=> $rs->fields['kode_gk'],
      ));
      $tpl->parseConcatDynamic('row');
			$rs->movenext();
		}
		
		$this->tpl = $tpl;
  }/*}}}*/
	
	
	//stock_opname_report	
  function sub_stock_opname_report_detail($base)/*{{{*/
  { 
		$dt = new DateParse();
		
		$tpl = $base->_get_tpl('pharmacy_depot_stock_opname_detail.html');
		$xls = $this->get_var('xls');
		
    if ($xls == 'yes')
    {
			
      $tpl->defineDynamicBlock(array('row','xlshide'));
      $tpl->Assign('xlshide','');
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=stock_opname_report.xls');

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
		
		$stid = $this->get_var('stid');
		
		$sql = "SELECT to_char(a.freeze_sdate,'YYYY-MM-DD HH:MI:SS') as freeze_sdate,
									 to_char(a.freeze_edate,'YYYY-MM-DD HH:MI:SS') as freeze_edate, 
									 b.otoritas_d
						FROM stock_take a, mst_otoritas_d b
						WHERE a.kode_gk = b.kode_otoritas_d AND a.stid = ".$stid." ";
		$rs = $base->dbquery($sql);
		$gudang = $rs->fields['otoritas_d'];	
    $tpl->assign(array(
          'STID'  => $stid ,
          'LIST'  => $base->getLang('LAPORAN STOK OPNAME'),
          'VGUDANG'  => $base->getLang('Gudang').' : '.$rs->fields['otoritas_d'],
          'STARTENDDATE'  => $dt->dbtstamp2stringlong($rs->fields['freeze_sdate']).' - '.$dt->dbtstamp2stringlong($rs->fields['freeze_edate']),
          'KODE'  => $base->getLang('Kode'),
          'NM_ITEM'  => $base->getLang('Nama Item'),
          'TERSEDIA'  => $base->getLang('Tersedia'),
          'REAL'  => $base->getLang('Real'),
          'PRC'  => $base->getLang('Harga Rata - Rata'),
          'UNIT'  => $base->getLang('Satuan'),
          'EXP'  => $base->getLang('KADALUARSA'),
          'SELISIH'=> $base->getLang('Selisih'),
          'MOVEMENT'=> $base->getLang('Pergerakan'),
          'ADJ'=> $base->getLang('Penyesuaian'),
          'AKHIR'=> $base->getLang('Stok Akhir'),
          'ADJPRC'=> $base->getLang('Penyesuaian').' (*'.$base->getLang('HARGA RATA-RATA').')',
          'AKHIRPRC'=> $base->getLang('Stok Akhir').' (*'.$base->getLang('HARGA RATA-RATA').')',
		  'STOKTAKE'=> $base->getLang('Stok Take').' (*'.$base->getLang('HARGA RATA-RATA').')',
          'Kembali'=> $base->getLang('Kembali'),
		  'NOBATCH'=> $base->getLang('NoBATCH'),
		  'SID'=>MYSID,
		  'USER'=>$base->getLang('Petugas'),
     ));
		 
	 /* $sql = "SELECT a.*, b.nama_brg,c.name_real as nama_final, d.name_real as nama_draft
	  ,(e.debet+e.credit)/abs(coalesce(e.vol,1)) as wac
					  FROM stock_take_detail a
					  JOIN mst_barang b ON a.kode_brg = b.kode_brg
					  LEFT JOIN person c ON a.pid_adj=c.pid
					  LEFT JOIN person d ON a.pid_draft=d.pid
					  LEFT JOIN gl_transdetail e ON a.stidd=e.other_id and e.gttid=53
					  WHERE  a.stid = ".$stid." and a.is_save_adj=true
					  ORDER BY b.nama_brg "; 
	$sql = "SELECT distinct a.kode_brg,a.sisa_stock,a.real_stock,a.selisih,a.movement_adj,a.adj_stock,exp_date
	, b.nama_brg,c.name_real as nama_final, d.name_real as nama_draft,a.nobatch
	, 
	CASE WHEN 
         (case when e.vol=0 then (e.debet+e.credit)/1 ELse (e.debet+e.credit)/abs(coalesce(e.vol,1)) end) is null
         then (a.hargaratarata)
    ELSE     
    	(case when e.vol=0 then (e.debet+e.credit)/1 ELse (e.debet+e.credit)/abs(coalesce(e.vol,1)) end)
    END
     as wac
					  FROM stock_take_detail a
					  JOIN mst_barang b ON a.kode_brg = b.kode_brg
					  LEFT JOIN person c ON a.pid_adj=c.pid
					  LEFT JOIN person d ON a.pid_draft=d.pid
					  LEFT JOIN gl_transdetail e ON a.stidd=e.other_id and e.gttid=53
					  WHERE  a.stid = ".$stid." and a.is_save_adj=true 
					 -- group by a.kode_brg,a.kode_satuan,a.sisa_stock,a.real_stock,a.selisih,a.movement_adj,a.adj_stock,exp_date
					 -- , b.nama_brg,c.name_real , d.name_real ,a.nobatch
					  ORDER BY b.nama_brg "; */	
					  
					  $sql = "SELECT distinct a.kode_brg,a.sisa_stock,a.real_stock,a.selisih,a.movement_adj,a.adj_stock,exp_date
					  , b.nama_brg,c.name_real as nama_final, d.name_real as nama_draft,a.nobatch,a.hargaratarata  as wac,a.kode_satuan,b.is_aktif
					  FROM stock_take_detail a
					  JOIN mst_barang b ON (a.kode_brg = b.kode_brg)
					  LEFT JOIN person c ON a.pid_adj=c.pid
					  LEFT JOIN person d ON a.pid_draft=d.pid
					  WHERE  a.stid = ".$stid." and a.is_save_adj=true 
					  ORDER BY b.nama_brg "; 
					  
					  
		//echo '<PRE>'.$sql.'</PRE>';		  
		 
		$p = new TeraNavbar($base);
    $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
    if ($xls == 'yes')
    {
      $rs = $base->dbquery($sql); //ngga ada paging
      $this->no_format_money =true;
    }
    else
    {
      $rs = $p->Execute($sql,30,30);
    }
    $l= "";
    $links = $p->getlinks("all","on");
	
    if(count($links) > 0 && $xls != 'yes')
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

    //$rs = $base->dbquery($sql);
    if ($rs->EOF)
    {
      $tpl->Assign('row','<tr><td colspan=15>'.$base->getlang('Data Tidak Ditemukan').'</td></tr>');
    }
	
		$no =1;
    while (!$rs->EOF)
    {
				$stokakhir =  $rs->fields['sisa_stock'] + $rs->fields['movement_adj'] + $rs->fields['adj_stock'];
				$wac_ori = $rs->fields['wac'];
				$wac = $this->format_money($base,$wac_ori);
				$wac_so = $this->format_money($base,$rs->fields['sisa_stock']*$wac_ori);
				$wac_adj = $this->format_money($base,$rs->fields['adj_stock'] * $wac_ori);				
				$wac_akhir = $this->format_money($base,$stokakhir * $wac_ori);
				$tpl->assignDynamic('row', array(
					'VNO'        		=> $no++,
					'VGUDANG'				=> $gudang,
					'CODES'        	=> $rs->fields['kode_brg'],
					'NAME'        	=> $rs->fields['nama_brg'],
					'VPRC'        	=> $wac,//$this->format_money($base,$rs->fields['wac']),
					'VEXP'      		=> ($xls == 'yes') ? date('Y-m-d',strtotime($rs->fields['exp_date']))  : $dt->dbtstamp2string($rs->fields['exp_date']),
					'VUNIT'        	=> $rs->fields['kode_satuan'],
					'ONHAND'        => $rs->fields['sisa_stock'],
					'VSTOKTAKE'     => $wac_so,//$this->format_money($base,$rs->fields['sisa_stock'] * $rs->fields['wac']),
					'VREAL'        	=> $rs->fields['real_stock'],
					'VSELISIH'      => $rs->fields['selisih'],
					'VMOVEMENT'     => $rs->fields['movement_adj'],
					'VADJ'        	=> $rs->fields['adj_stock'],
					'VAKHIR'        => $stokakhir ,
					'VADJPRC'       => $wac_adj,//$this->format_money($base,$rs->fields['adj_stock'] * $rs->fields['wac']),
					//'VAKHIRPRC'     => ($xls=='yes') ? ($stokakhir * $rs->fields['hargaratarata']) : $this->format_money($base,$stokakhir * $rs->fields['wac']),
					'VAKHIRPRC'     => $wac_akhir,//$this->format_money($base,$stokakhir * $rs->fields['wac']),
					'VNOBATCH'=> $rs->fields['nobatch'],
					'VUSER'=> $rs->fields['nama_final'].'   '.$rs->fields['adj_date'] ,
					'bg_naktif'=> $rs->fields['is_aktif'] == 't' ? '' : '#FF7272',
					//.'   ===> WAC:'.$rs->fields['wac']/$rs->fields['adj_stock']
				));
				$tpl->parseConcatDynamic('row');
				
				$totaladj 	+= $rs->fields['adj_stock'] * $rs->fields['wac'];
				$totalakhir += $stokakhir * $rs->fields['wac'];
				
			$rs->movenext();
		}
		$this->tpl = $tpl;
  }/*}}}*/
	
  function sub_stock_adjustment($base)/*{{{*/
  { 
     #$base->db->debug = true;
		$tpl = $base->_get_tpl('pharmacy_depot_stock_adjustment.html');
    $mode = $this->get_var('mode');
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

    $kode_gk = $this->get_var('kode_gk');
    $kel_brg = $this->get_var('kel_brg');
    $brg = $this->get_var("brg");
		$awal = $this->get_var("awal");
    
    $status = $this->get_var('status');
		$_gudang_person = $base->dbgetOne("SELECT gudang FROM web_users WHERE pid = ".$_SESSION['userdata']->pid);
    $_gudang_person_arr = ($_gudang_person != '') ? unserialize($_gudang_person) : array();
    $_gudang_person_in = implode(',', $_gudang_person_arr);

    if($_SESSION['userdata']->pid == 1) // admin
    	$_addsql = "";
    else
      $_addsql = ($_gudang_person_in != '') ? " AND kode_otoritas_d IN (".$_gudang_person_in.") " : " AND 1=2";

    $sql = "SELECT b.otoritas_d AS nama_ruang,b.kode_otoritas_d AS kode_ruang 
             FROM mst_otoritas_d b
             WHERE b.is_show='t' 
             AND kode_otoritas_d NOT IN ('-3','-2')  $_addsql
			 ORDER BY b.otoritas_d ";
    $rs  = $base->dbquery($sql);
	
    $sql = "SELECT kel_brg,kel_brg FROM mst_barang GROUP BY kel_brg ORDER BY kel_brg";
    $rst = $base->dbquery($sql);
	
    $listxt = $base->getLang('Stock Adjustment');
    $tpl->assign(array(
          'LIST'  => $listxt,
          'MODE'  => $mode,
          'BRG' => $brg,
		  'TGL_ADJ'=> $base->getLang('Tanggal Adjustment'),
          'NMBRG' => $base->getLang('Nama/Kode Barang'),
          'TIPE_ITEM'  => $base->getLang('Tipe Item'),
          'GUDANG'  => $base->getLang('Ruangan'),
          'SEMUA_GDG'  => $base->getLang('Semua'),
          'LIHAT'  => $base->getLang('Lihat'),
          'KODE'  => $base->getLang('Kode'),
          'NM_ITEM'  => $base->getLang('Nama Item'),
          'TERSEDIA'  => $base->getLang('Tersedia'),
          'DLM_PESANAN'  => $base->getLang('Dlm Pesanan'),
          'UNIT'  => $base->getLang('Satuan'),
          'EXP'  => $base->getLang('Expired'),
          'MIN'  => $base->getLang('Min Qty'),
          'FUNGSI'  => $base->getLang('Fungsi'),
          'EXP_TIME'=> $base->getLang('Kategori Barang'),
          'SGUDANG' => $rs->getMenu2('kode_gk',$kode_gk,true,false,0,"class='textbox' id='kode_gk'"),
          'KEL_BRG' => $rst->getMenu2('kel_brg',$kel_brg,true,false,0,"class='textbox' id='kel_brg'"),
		  'SID'=>MYSID
          ));

    $addsql = '';
    if ($kode_gk != '' && $kode_gk !='0')
    {
      $addsql = " AND a.kode_gk='$kode_gk' ";
    }
    elseif ($kode_gk == '')
    {
		$addsql = " AND 1=2";
	}
    if ($kel_brg != '')
    {
      $addsql1 .= " AND y.kel_brg='$kel_brg'";
    }
    
    if ($brg != '')
    {
      $addsql1 .= " AND lower(y.kode_brg||y.nama_brg) ILIKE '%".strtolower($brg)."%'";
    }

   if ($awal=='true')
    {
      $addsql1 .= " AND 1=2 ";
    }
      
     //Query SQL untuk mengetahui mana saja row dari penerimaan barang yang masih menyisakan sejumlah barang adalah sbb:
   //luki: lambat mang ...
   /*
	$sql =" Select y.kode_brg,y.nama_brg,y.kode_satuan,coalesce(x.total,0) as total,coalesce(x.volume_sisa,0) as volume_sisa ,coalesce(x.volume_exp,0) as volume_exp,tgl_adj  from 
				mst_barang y left JOIN 
				(
				SELECT (a.kode_brg) as kode_brg,SUM(a.vol*b.isikecil) as total,
				SUM( CASE WHEN  date(a.reff_date) > date(now()) THEN a.vol*b.isikecil else 0 END ) AS volume_sisa,
				SUM( CASE WHEN  date(a.reff_date) < date(now()) THEN a.vol*b.isikecil else 0 END ) AS volume_exp,
				max(CASE WHEN a.gttid=20 THEN a.trans_date ELSE NULL end) AS tgl_adj
				FROM gl_transdetail a 
				INNER JOIN barang_satuan b ON (a.kode_brg)=(b.kode_brg) AND (a.kode_satuan)=(b.kode_satuan)
				INNER JOIN mst_barang cc ON (a.kode_brg=cc.kode_brg)
				INNER JOIN mst_kel_brg ee ON (ee.kel_brg=cc.kel_brg AND ee.coa_inv=a.coaid)
			WHERE a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL
				$addsql 
				GROUP BY (a.kode_brg)
				HAVING SUM(a.vol*b.isikecil) <>0 
				)x ON (x.kode_brg)=(y.kode_brg) 
				where 1=1 and y.is_aktif=true $addsql1 ORDER BY y.nama_brg asc ";
  */

  $sql = "	SELECT yy.kode_brg,yy.nama_brg,yy.kode_satuan,coalesce(x.total,0) as total,coalesce(x.volume_sisa,0) as volume_sisa
			,coalesce(x.volume_exp,0) as volume_exp,x.tgl_adj 
			FROM
				(select * from mst_barang y, mst_kel_brg x WHERE x.kel_brg=y.kel_brg AND x.is_fixed_asset!='t' AND y.is_aktif=true  $addsql1 ) yy
				LEFT JOIN
						( SELECT cc.nama_brg,cc.kode_satuan,a.kode_brg,SUM(coalesce(a.vol*b.isikecil,0)) as total,
							SUM( CASE WHEN  date(a.reff_date) > date(now()) THEN coalesce(a.vol*b.isikecil,0) else 0 END ) AS volume_sisa,
							SUM( CASE WHEN  date(a.reff_date) < date(now()) THEN coalesce(a.vol*b.isikecil,0) else 0 END ) AS volume_exp,
							max(CASE WHEN a.gttid=20 THEN a.trans_date ELSE NULL end) AS tgl_adj
							FROM 
							 (
								SELECT * FROM gl_transdetail a WHERE a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL 
								AND a.vol IS NOT NULL AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL
								$addsql
							 ) a
							INNER JOIN (select * from mst_barang y WHERE y.is_aktif=true $addsql1 ) cc ON (a.kode_brg=cc.kode_brg)
							INNER JOIN barang_satuan b ON (a.kode_brg)=(b.kode_brg) AND (a.kode_satuan)=(b.kode_satuan)
							INNER JOIN mst_kel_brg ee ON (ee.kel_brg=cc.kel_brg AND ee.coa_inv=a.coaid)
							GROUP BY a.kode_brg, cc.nama_brg,cc.kode_satuan
							HAVING SUM(a.vol*b.isikecil) <>0 
						) x ON (yy.kode_brg=x.kode_brg)
			ORDER BY yy.nama_brg asc 
    	";

    $p = new TeraNavbar($base);
    $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
    if ($this->get_var('xls') == 'yes')
    {
      $rs = $base->dbquery($sql); //ngga ada paging
    }
    else
    {
      $rs = $p->Execute($sql,($base->kcfg['maxnum']*2),($base->kcfg['maxnum']*2));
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

    //$rs = $base->dbquery($sql);
    if ($rs->EOF)
    {
      $tpl->Assign('row','');
    }
		
    while (!$rs->EOF)
    {
		$del_ref="<a href=\"\" onclick=\"NewWindow('?mod=farmasi_revaluation_popup&cmd=add_adjustment&kode_gk=".$kode_gk."&nama_brg=".urlencode($rs->fields['nama_brg'])."&kode_brg=".$rs->fields['kode_brg']."&referer=farmasi_revaluation&likenama=".$brg."&kel_brg=".$kel_brg."&".MYSID."','add adjustment','1200','600','yes');return false\">[Adjustment]</a>" ;
			$del = $del_ref;
      $tpl->assignDynamic('row', array(
        'CODE'        => $rs->fields['kode_brg'],
		'CODES'       => $rs->fields['kode_brg']/*$rs->fields['kode_brg_asli']*/ ,
        'NAME'        => $rs->fields['nama_brg'],
        'ONHAND'      => round($rs->fields['volume_sisa'],4),//$rs->fields['volume_sisa']/*$rs->fields['banyak']*/,
        'ONORDER'     => $rs->fields['pesanan'],
        'UNIT'        => $rs->fields['kode_satuan'],
        'EXP_UNIT'    => $rs->fields['volume_exp'],
		'VTGL_ADJ'	  =>$rs->fields['tgl_adj'],
        'MIN_UNIT'    => '',//$rs->fields['total'],
		'DEL_BUTT'	  => $del,
        'ADJUST'      => ''
      ));
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }
	$this->tpl = $tpl;
	
  }/*}}}*/

function sub_add_adjustment($base)/*{{{*/
  { 
  	//if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
	$tpl = $base->_get_tpl('pharmacy_depot_add_adjustment.html');
	$tpl->defineDynamicBlock(array('row'));
    //$d = new dateparse;
	
    $kode_gk = $this->get_var('kode_gk');
    $kode_brg = $this->get_var('kode_brg');
	$nama_brg = urldecode($this->get_var('nama_brg'));
	$ruangan = $this->get_var('ruangan');
	$referer = $this->get_var('referer');
 
    //Query SQL untuk mengetahui mana saja row dari penerimaan barang yang masih menyisakan sejumlah barang adalah sbb:
	
	
$sql="
		SELECT '".$kode_brg."' as kode_brg,to_char(date(now()+ interval '3 year'),'DD-MM-YYYY') as reff_date1,date('1-1-1990') as reff_date, 0 AS volume_sisa 
		union

		SELECT (a.kode_brg) as kode_brg,to_char(a.reff_date,'DD-MM-YYYY') as reff_date1,a.reff_date,
		round(sum(a.vol*b.isikecil)::NUMERIC,4) AS volume_sisa
		FROM 
		gl_transdetail a 
				INNER JOIN  barang_satuan b ON (a.kode_brg)=(b.kode_brg) AND (a.kode_satuan)=(b.kode_satuan)
				INNER JOIN mst_barang cc ON (a.kode_brg=cc.kode_brg)
				INNER JOIN mst_kel_brg ee ON (ee.kel_brg=cc.kel_brg AND ee.coa_inv=a.coaid AND ee.is_fixed_asset!='t')
		WHERE a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL
	 
		AND a.kode_gk=$kode_gk and (a.kode_brg)=('$kode_brg')
		GROUP BY (a.kode_brg), a.reff_date
		 
		HAVING round(sum(a.vol*b.isikecil)::NUMERIC,4) <>0
		ORDER BY reff_date desc";
	//echo '<PRE>'.$sql.'</PRE>';
			
    $rs = $base->dbquery($sql); //ngga ada paging
  if ($rs->EOF)
    {
      $tpl->Assign('row','');
    }
	$i=1;
	$hrgdasar=$base->dbGetOne("SELECT harga_dasar FROM mst_barang WHERE kode_brg='$kode_brg'");
	
    $kode_satuan = $base->dbGetOne("SELECT kode_satuan FROM mst_barang WHERE kode_brg='$kode_brg'");
    
    $pavg=$base->dbGetOne("SELECT get_avg_value_new('$kode_brg','$kode_satuan') as credit ");
    
    if($pavg=='' OR $pavg < 0.49){  
        $pavg=$base->dbGetOne("SELECT CASE WHEN (a.vol*f.isikecil)=0 THEN 0 ELSE (a.debet)/(a.vol*f.isikecil) END AS wac 
                               FROM gl_transdetail a, barang_satuan f
                               WHERE a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL AND a.reff_date IS NOT NULL AND 
                                     a.kode_satuan IS NOT NULL and a.kode_brg=f.kode_brg and a.kode_satuan=f.kode_satuan AND a.gttid=5 AND a.kode_brg='$kode_brg'
                               ORDER BY a.trans_date DESC, a.gltdid DESC
                               LIMIT 1");
    }
    
	#$hrgdasar=number_format(($pavg=='')?$hrgdasar:$pavg,0,'','');
	#$hrgdasar=number_format(($pavg=='' or $pavg==0)?$hrgdasar:$pavg,0,'','');
	$hrgdasar=($pavg=='' or $pavg==0)?$hrgdasar:$pavg;

    while (!$rs->EOF)
    {
		$sumjml +=$rs->fields['volume_sisa'];
      	$tpl->assignDynamic('row', array(
		'VNO'=>$i++,
		'VGLTDID'     => $rs->fields['stock_id'],
        'VKODE'     => $rs->fields['kode_brg'],
		'NAME'      => $rs->fields['nama_brg'],
        'VJUMLAH'   => $rs->fields['volume_sisa']*1/*$rs->fields['banyak']*/,
        'VEXP'		=>	$rs->fields['reff_date1'],
	    'UNIT'      => $rs->fields['kode_satuan'],
        'EXP_UNIT'  => $rs->fields['volume_exp'],
		// jika stoknya koosong ambil harga dasarnya??????????????????????????????????
		'VAVG'		=>$hrgdasar,
		//'VAVG'		=>$pavg,
		
	  ));
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }
	
	$vhide=(($i-1)==1)?'style="display:none"':'style="display:none"';
	//echo 'i:'.$i;
	$tpl->assign(array(
          'VCODE'        => $kode_brg,
		  'VCODE_GK'        => $kode_gk,
		  'VCODE_SAT' =>$base->dbGetOne("SELECT kode_satuan FROM mst_barang WHERE kode_brg='$kode_brg'"),
		  'VRUANGAN' =>$base->dbGetOne("SELECT otoritas_d FROM mst_otoritas_d a WHERE a.kode_otoritas_d=$kode_gk AND a.is_show='t'"),
			'VREFERER' =>$referer,
          'ADD_ADJ'  => $base->getLang('Adjustment'),
		  'Jumlah ADJ'  => $base->getLang('Jumlah Adjustment'),
          'VNMBRG' => $nama_brg,
		  'TGL_ADJ'=> $base->getLang('Tanggal Adjustment'),
          'TIPE_ITEM'  => $base->getLang('Tipe Item'),
          'Nama_Ruangan'  => $base->getLang('Ruangan'),
		  'Satuan'=>$base->getLang('Kode Satuan'),
		  'Harga Rata-Rata'=>$base->getLang('Harga Rata-Rata'),
		  'Jumlah'  => $base->getLang('Stock System'),
		  'Jumlah Baru'  => $base->getLang('Stock Fisik'),
          'KODE'  => $base->getLang('Kode'),
          'NM_ITEM'  => $base->getLang('Nama Item'),
          'SUMVJUMLAH'	  =>$sumjml,
		  'UNIT'  => $base->getLang('Satuan'),
          'EXP'  => $base->getLang('Expired'),
		  'Keterangan'  => $base->getLang('Keterangan'),
          'TUTUP'  => $base->getLang('TUTUP'),
          'SAVE'  => $base->getLang('Simpan'),
          'VLINE'=> $i-1,
          'SID'=>MYSID,
		  'VHIDE'=>$vhide,
          ));
	$this->tpl = $tpl;
	
  }/*}}}*/


  function sub_act_adjustment_old($base)/*{{{*/
  { 
  	//if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
	$data=$this->P;
	$kode_gk = $this->get_var('kode_gk');
    $kode_brg = $this->get_var('kode_brg');
	$nama_brg = $this->get_var('nama_brg');
	$ruangan = $this->get_var('ruangan');
	$likenama = $this->get_var('likenama');
	$kel_brg = $this->get_var('kel_brg');
	$kode_satuan =$data['kode_satuan'];
	$brg=$likenama;
	$iduser=$_SESSION['userdata']->pid;
	$data['gltdid']=($data['gltdid']=='')?0:$data['gltdid'];
   // print_r($data);
    $base->db->BeginTrans();
//	$base->db->Query($this->lock_sql);
	$this->_lock_sql($base,$kode_gk);

	$stok_min ='';
	 
	$coaadj=$base->dbGetOne("SELECT coa_adjustment FROM mst_kel_brg a,mst_barang b WHERE a.kel_brg=b.kel_brg and b.kode_brg='$kode_brg'");
	$coainv=$base->dbGetOne("SELECT a.coa_inv FROM mst_kel_brg a,mst_barang b WHERE a.kel_brg=b.kel_brg and b.kode_brg='$kode_brg'");
	$dccid=$base->dbGetOne("SELECT a.dccid FROM mst_otoritas_d a WHERE a.kode_otoritas_d=".$kode_gk);
	$dccid=($dccid=='')?"NULL":$dccid;
	if($coaadj != '' && $coainv != '') // JIKA COANYA SUDAH ADA
	{	
		if ($data['ToJmlLine']==1) // jka menemukan obat baru
		{	
			$pavg=$data['avg'][1];
			
		}
		else
		{
			$pavg=$base->dbGetOne("SELECT get_avg_value_new('$kode_brg','$kode_satuan') as credit ");
			/*$pavg=$base->dbGetOne("select 
										case when sum(a.vol*f.isikecil)=0 then 0 else sum(a.debet-a.credit)/sum(a.vol*f.isikecil) 
										end as wac
										from gl_transdetail a,gl_trans b,mst_barang c
										,mst_kel_brg d, mst_golongan e,barang_satuan f
										  WHERE a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL AND 
										  a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL
										  and (a.kode_brg)=(f.kode_brg) and (a.kode_satuan)=(f.kode_satuan)
										  and a.gltid=b.gltid
										  and (a.kode_brg)=(c.kode_brg)
										  AND c.kode_golbrg=e.kode_golongan AND coalesce(e.is_log,'f')='f'
										  AND a.coaid=d.coa_inv AND d.kel_brg=c.kel_brg AND d.is_freeze='t' 
										  AND a.kode_brg='".$kode_brg."'");
			*/
			// jika avg=0 maka cari ke grn terakhir dan apabila grn juga tidak ada cari ke master barang dan kalo masterbarangnya juga
				// masih NOl maka isi dulu harga master barangnya.. kalo masih nol juga .. biasanya sih nyuruh bagian IT untuk inject data..
				// ceuk urang sunda mah cenah katempuhan...
				
				if ($pavg==0)
					{
						$pavg=$base->dbGetOne("select case when (a.vol*f.isikecil)=0 then 0 else (a.debet)/(a.vol*f.isikecil) 
										end as wac from gl_transdetail a,gl_trans b,mst_barang c,mst_kel_brg d, mst_golongan e,barang_satuan f
										WHERE a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL AND a.reff_date IS NOT NULL 
										AND a.kode_satuan IS NOT NULL and (a.kode_brg)=(f.kode_brg) and (a.kode_satuan)=(f.kode_satuan)
										and a.gltid=b.gltid and (a.kode_brg)=(c.kode_brg) AND c.kode_golbrg=e.kode_golongan AND coalesce(e.is_log,'f')='f'
										AND a.coaid=d.coa_inv AND d.kel_brg=c.kel_brg AND d.is_freeze='t' AND a.gttid=5 AND a.kode_brg='".$kode_brg."'
										order by gltdid desc limit 1 ");
					}
				
				if ($pavg==0) {$pavg=$base->dbGetOne("select harga_dasar from mst_barang where kode_brg='".$kode_brg."'");}
				if ($pavg==0)
					{
					die('<script language="javascript"> alert( \'Untuk Obat '.$kode_brg.' Isi Harga beli/dasar di master obat\'); </script>');
					}
		}
		
		
		
		//echo '$pavg awal = ' . $pavg.'<br>';
		$stok_update =0;
        
	//-- Step 1;
		$ok= $base->dbQuery("INSERT INTO gl_trans(gttid,description,modify_id,create_id,gcid,kode_gk,reff_code) values(20,'ADJUSTMENT STOK GUDANG $ruangan',$iduser,$iduser,1,$kode_gk,'GADJ2')");
		$i=1;
		/*echo '$pavg awal = ' . $pavg.'<br>';
		echo '$kode_brg awal = ' . $kode_brg.'<br>';
		*/
        //Variable ini digunakan untuk mengecek apakah ada jurnal yang terjadi atau tidak, kalau tidak maka nanti diakhir baris, gl_transnya dihapus, bukan diupdate
        $ada_detail = false;
        
		foreach ($data['gltdid'] as $k=>$v)
		{
            if(!$ok) break;
            
			// //-- Step 2 :
			// jika expired diubah & stok asli tidak nol, kalo stok asli nol apanya yg mau diubah coy 
			if ($data['tglAsli'][$i]!=$data['tgl'][$i] AND $data['jmlAsli'][$i]!='0') 
			{
			    $ada_detail = true;
				//-- Step 2.1 : insert dengan jumlah volume(negatif),tgl expired lama dan subid=1
				
                $rs_stok = $base->dbQuery("SELECT (CASE WHEN a.vol<0 THEN a.reff_id ELSE a.gltdid END) AS stock_id,SUM(a.vol*b.isikecil) AS volume_sisa 
                                           FROM gl_transdetail a , barang_satuan b
                                           WHERE a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL 
                    						   AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL AND a.kode_brg=b.kode_brg AND a.kode_satuan=b.kode_satuan
                    						   AND kode_gk=".$kode_gk." and (a.kode_brg)='".$kode_brg."' 
                    						   AND a.reff_date = '".date($data['tglAsli'][$i])."'
                					      GROUP BY a.kode_brg,(CASE WHEN a.vol<0 THEN a.reff_id ELSE a.gltdid END), a.reff_date
                                          HAVING SUM(a.vol*b.isikecil) > 0.0001");
                
                $sisa_stok = $data['jmlAsli'][$i];
                     
                while(!$rs_stok->EOF)
                {
                   if(!$ok) break;
                    
                   if($sisa_stok == 0) break;
                    
                   if($sisa_stok<=$rs_stok->fields['volume_sisa'])
                   {
                       $qty_adj = $sisa_stok*-1;
                        
                       $sisa_stok = 0;
                   }
                   else
                   {
                       $qty_adj = $rs_stok->fields['volume_sisa']*-1;
                       $sisa_stok = $sisa_stok - $rs_stok->fields['volume_sisa'];
                   }
                    
                   $debet = 0;
                    
                   $credit = abs($qty_adj) * $pavg;
                    
                   if($ok)
    			   $ok = $base->dbQuery("INSERT INTO gl_transdetail (gltid, gttid ,coaid,vol,kode_satuan,other_value,credit,debet ,credit_curr,debet_curr,detailnote ,
                                         modify_id,create_id,gcid ,gttid_type,kode_brg ,kode_gk,reff_id,reff_code ,reff_date,log_data) VALUES (
    			                         currval('gl_trans_gltid_seq'),20,$coainv,".$qty_adj.",'$kode_satuan',".$data['jmlAsli'][$i].",$credit,
    				                     $debet,$credit,$debet,'GADJ BRG#".$kode_brg."(".$qty_adj." $kode_satuan) ADJ EXPIRED DATE FROM ".$data['tglAsli'][$i]." TO ".$data['tgl'][$i]."',$iduser,$iduser,
    				                     1 ,1,'$kode_brg',$kode_gk,".$rs_stok->fields['stock_id'].",'GADJ2','".date($data['tglAsli'][$i])."','".$data['keterangan'][$i]."')");
                    
                   $rs_stok->movenext();
                }
                 
                if($sisa_stok>0)
                {
                   echo"<script>alert('Terjadi pergerakan stok, expired ".$data['tgl'][$i]." menjadi minus !')</script>";
                   $ok = false;
                }
                     
				$debet=$pavg*abs($data['jmlAsli'][$i]);
                $credit = 0;
				//-- Step 2.2 : insert kembali dengan jumlah volume lama ,tgl expired yang baru dan subid=1
				if($ok)
                $ok = $base->dbQuery("INSERT INTO gl_transdetail (gltid, gttid ,coaid,vol,kode_satuan,other_value,
					debet,debet_curr ,detailnote ,modify_id,create_id,gcid ,gttid_type,kode_brg ,kode_gk,
					reff_code ,reff_date,subid,log_data) VALUES (
					currval('gl_trans_gltid_seq'),20,$coainv,".$data['jmlAsli'][$i].",'$kode_satuan',0,
					$debet,$debet ,'GADJ BRG#".$kode_brg."(".$data['jmlAsli'][$i]." $kode_satuan) ADJ EXPIRED DATE FROM ".$data['tglAsli'][$i]." TO ".$data['tgl'][$i]."',$iduser,$iduser,
					1 ,1,'$kode_brg',$kode_gk,'GADJ2','".date($data['tgl'][$i])."',1,'".$data['keterangan'][$i]."')");
			}
            
            //-- Step 2.3 : insert dengan jumlah volume adj ,tgl expired yang baru, reff_id Step 2.2
			if ($data['jml2'][$i]!=0) //dan jumlah nya juga di rubah 
			{
			    $ada_detail = true;
                 
			    if($data['jml2'][$i]<0) //jika adjustment negatif wajib cek ulang sisa stok
                {
                    $rs_stok = $base->dbQuery("SELECT (CASE WHEN a.vol<0 THEN a.reff_id ELSE a.gltdid END) AS stock_id,SUM(a.vol*b.isikecil) AS volume_sisa 
                                                 FROM gl_transdetail a , barang_satuan b
                                                 WHERE a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL 
                            						   AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL AND a.kode_brg=b.kode_brg AND a.kode_satuan=b.kode_satuan
                            						   AND kode_gk=".$kode_gk." and (a.kode_brg)='".$kode_brg."' 
                            						   AND a.reff_date = '".date($data['tgl'][$i])."'
                        					    GROUP BY a.kode_brg,(CASE WHEN a.vol<0 THEN a.reff_id ELSE a.gltdid END), a.reff_date
                                                HAVING SUM(a.vol*b.isikecil) > 0.0001");
                        
                     if($rs_stok->EOF)
                     {
                        echo"<script>alert('Expired ".$data['tgl'][$i]." tidak ditemukan !');</script>";
                        $ok = false;
                     }
                     
                     $sisa_stok = $data['jml2'][$i]*-1;
                     
                     while(!$rs_stok->EOF)
                     {
                        if(!$ok) break;
                        
                        if($sisa_stok == 0) break;
                        
                        if($sisa_stok<=$rs_stok->fields['volume_sisa'])
                        {
                            $qty_adj = $sisa_stok*-1;
                            
                            $sisa_stok = 0;
                        }
                        else
                        {
                            $qty_adj = $rs_stok->fields['volume_sisa']*-1;
                            $sisa_stok = $sisa_stok - $rs_stok->fields['volume_sisa'];
                        }
                        
                        $debet = 0;
                        
                        $credit = abs($qty_adj) * $pavg;
                        
                        if($ok)
        				$ok = $base->dbQuery("INSERT INTO gl_transdetail (gltid, gttid ,coaid,vol,kode_satuan,other_value,credit,debet ,credit_curr,debet_curr,detailnote ,
                                              modify_id,create_id,gcid ,gttid_type,kode_brg ,kode_gk,reff_id,reff_code ,reff_date,log_data) VALUES (
        				                      currval('gl_trans_gltid_seq'),20,$coainv,".$qty_adj.",'$kode_satuan',".$data['jmlAsli'][$i].",$credit,
        				                      $debet,$credit,$debet,'GADJ BRG#".$kode_brg."(".$qty_adj." $kode_satuan) ".$data['keterangan'][$i]."',$iduser,$iduser,
        				                      1 ,1,'$kode_brg',$kode_gk,".$rs_stok->fields['stock_id'].",'GADJ2','".date($data['tgl'][$i])."','".$data['keterangan'][$i]."')");
                        
                        $rs_stok->movenext();
                     }
                     
                     if($sisa_stok>0)
                     {
                        echo"<script>alert('Terjadi pergerakan stok, expired ".$data['tgl'][$i]." menjadi minus !')</script>";
                        $ok = false;
                     }
                      $debet = $pavg*abs($data['jml2'][$i]);
					 
                     $credit = 0;
                    
                     if($ok)	
    				 $ok = $base->dbQuery("INSERT INTO gl_transdetail (gltid, gttid ,coaid ,credit,debet,credit_curr,debet_curr ,detailnote ,modify_id,create_id,gcid ,
    				                       kode_brg ,kode_gk,reff_code,reff_id,gttid_type,log_data,dccid,vol) VALUES (currval('gl_trans_gltid_seq'),20,$coaadj,$credit,$debet,$credit,$debet,
    				                       'GADJ BRG#".$kode_brg."(".$data['jml2'][$i]." $kode_satuan) ".$data['keterangan'][$i]."',$iduser,$iduser,1,'$kode_brg',$kode_gk,
    				                       'GADJ2',currval('gl_transdetail_gltdid_seq')-1,2,'".$data['keterangan'][$i]."',$dccid,".$data['jml2'][$i].")");
                }
			    else //Jika adjustment positif tidak usah query stok
                {
                    $credit=0;
					$debet=$pavg*$data['jml2'][$i];
                
                    if($ok)
    				$ok = $base->dbQuery("INSERT INTO gl_transdetail (gltid, gttid ,coaid,vol,kode_satuan,other_value,credit,debet ,
    				credit_curr,debet_curr,detailnote ,modify_id,create_id,gcid ,gttid_type,kode_brg ,kode_gk,
    				reff_code ,reff_date,log_data) VALUES (
    				currval('gl_trans_gltid_seq'),20,$coainv,".$data['jml2'][$i].",'$kode_satuan',".$data['jmlAsli'][$i].",$credit,
    				$debet,$credit,$debet,'GADJ BRG#".$kode_brg."(".$data['jml2'][$i]." $kode_satuan)',$iduser,$iduser,
    				1 ,1,'$kode_brg',$kode_gk,'GADJ2','".date($data['tgl'][$i])."','".$data['keterangan'][$i]."')");
    				//-- Step 2.4 : insert dengan jumlah volume adj ,reff_date DIHILANGKAN, reff_id Step 2.3
    				
    				$credit=$debet;	
					$debet=0;
                    
                    if($ok)	
    				$ok = $base->dbQuery("INSERT INTO gl_transdetail (gltid, gttid ,coaid ,credit,debet,credit_curr,debet_curr ,detailnote ,modify_id,create_id,gcid ,
    				kode_brg ,kode_gk,reff_code,gttid_type,log_data,dccid,vol) VALUES (currval('gl_trans_gltid_seq'),20,$coaadj,$credit,$debet,$credit,$debet,
    				'GADJ BRG#".$kode_brg."(".$data['jml2'][$i]." $kode_satuan) ".$data['keterangan'][$i]."',$iduser,$iduser,1,'$kode_brg',$kode_gk,
    				'GADJ2',2,'".$data['keterangan'][$i]."',$dccid,".$data['jml2'][$i].")");
                }
			}
            $i++;
		}
        
        if($ada_detail)
        {
            if($ok)	
            $ok = $base->dbQuery("UPDATE gl_trans SET is_posted=true WHERE gltid=currval('gl_trans_gltid_seq')");    
        }
        else
        {   //Jika tidak ada jurnal yang terjadi maka hapus aja lagi headernya
            if($ok)	
            $ok = $base->dbQuery("DELETE FROM gl_trans WHERE gltid=currval('gl_trans_gltid_seq')");
        }
		
		
    }
	else // JIKA COANYA ORA ONO
	{
		if($coaadj == '')
		{	/*echo '<script language="JavaScript">alert(\'Data gagal disimpan. COA ADJUSTMENT belum ada.\')
			</script>';*/	
			
			$this->redirect('?mod=farmasi_revaluation_popup&cmd=add_adjustment&kode_gk='.$kode_gk.'&nama_brg='.$nama_brg.'&kode_brg='.$kode_brg.'&referer=farmasi_revaluation&likenama='.$nama_brg.'&kel_brg='.$kel_brg.'&'.MYSID, 'Data gagal disimpan. COA ADJUSTMENT belum ada');
		}
		if($coainv == '')
		{/*	echo '<script language="JavaScript">alert(\'Data gagal disimpan. COA INVENTORY belum ada.\')</script>';*/
		$this->redirect('?mod=farmasi_revaluation_popup&cmd=add_adjustment&kode_gk='.$kode_gk.'&nama_brg='.$nama_brg.'&kode_brg='.$kode_brg.'&referer=farmasi_revaluation&likenama='.$nama_brg.'&kel_brg='.$kel_brg.'&'.MYSID, 'Data gagal disimpan. COA INVENTORY belum ada');
		}
	}
        
    if($base->db->debug)
    {
        $base->db->rollbackTrans();
        die("DEBUG CX . . .");
    }
    if($ok)
    {
        $base->db->commitTrans();
        if($this->get_var('referer')=='farmasi_revaluation')
		{
			echo '<script>';
			echo 'window.opener.document.frm.submit();';
			echo 'window.close();';
			echo '</script>';
		}
		else
		{
			$this->redirect('?mod=farmasi_revaluation&cmd=stock_adjustment&kode_gk='.$kode_gk.'&brg='.$brg.'&kel_brg='.$kel_brg.'&'.MYSID, 'Data berhasil diupdate');
		}
    }
    else
    {
        $base->db->RollBackTrans();
        echo"<script>alert('Proses adjustment GAGAL');window.close();</script>";
    }
		
  }/*}}}*/

  function sub_act_adjustment($base)/*{{{*/
  { 
  	// if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
	$data=$this->P;
	$kode_gk = $this->get_var('kode_gk');
    $kode_brg = $this->get_var('kode_brg');
	$nama_brg = $this->get_var('nama_brg');
	$ruangan = $this->get_var('ruangan');
	$likenama = $this->get_var('likenama');
	$kel_brg = $this->get_var('kel_brg');
	$kode_satuan =$data['kode_satuan'];
	$brg=$likenama;
	$iduser=$_SESSION['userdata']->pid;
	$data['gltdid']=($data['gltdid']=='')?0:$data['gltdid'];
   // print_r($data);
    $base->db->BeginTrans();
//	$base->db->Query($this->lock_sql);
	# $this->_lock_sql($base,$kode_gk);
	$this->inventory_lock_system($base,$kode_gk,[$kode_brg]);

	$stok_min ='';
	 
	$gk = $base->db->Execute("SELECT a.dccid, b.tipe FROM mst_otoritas_d a, dept_cost_center b WHERE a.dccid = b.dccid AND a.kode_otoritas_d = ?", array($kode_gk));
	$dccid = $gk->fields['dccid'];
	$tipe = $gk->fields['tipe'];
	$coaadj=$base->dbGetOne("SELECT (CASE WHEN '{$tipe}' = '1' THEN coa_adjustment ELSE coa_adjustment_non_medis END) AS coa_adjustment FROM mst_kel_brg a,mst_barang b WHERE a.kel_brg=b.kel_brg and b.kode_brg='$kode_brg'");
	$coainv=$base->dbGetOne("SELECT a.coa_inv FROM mst_kel_brg a,mst_barang b WHERE a.kel_brg=b.kel_brg and b.kode_brg='$kode_brg'");
	$dccid=($dccid=='')?"NULL":$dccid;
	if($coaadj != '' && $coainv != '') // JIKA COANYA SUDAH ADA
	{	
		if ($data['ToJmlLine']==1) // jka menemukan obat baru
		{	
			$pavg=$data['avg'][1];
			
		}
		else
		{
			$pavg=$base->dbGetOne("SELECT get_avg_value_new('$kode_brg','$kode_satuan') as credit ");
			/*$pavg=$base->dbGetOne("select 
										case when sum(a.vol*f.isikecil)=0 then 0 else sum(a.debet-a.credit)/sum(a.vol*f.isikecil) 
										end as wac
										from gl_transdetail a,gl_trans b,mst_barang c
										,mst_kel_brg d, mst_golongan e,barang_satuan f
										  WHERE a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL AND 
										  a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL
										  and (a.kode_brg)=(f.kode_brg) and (a.kode_satuan)=(f.kode_satuan)
										  and a.gltid=b.gltid
										  and (a.kode_brg)=(c.kode_brg)
										  AND c.kode_golbrg=e.kode_golongan AND coalesce(e.is_log,'f')='f'
										  AND a.coaid=d.coa_inv AND d.kel_brg=c.kel_brg AND d.is_freeze='t' 
										  AND a.kode_brg='".$kode_brg."'");
			*/
			// jika avg=0 maka cari ke grn terakhir dan apabila grn juga tidak ada cari ke master barang dan kalo masterbarangnya juga
				// masih NOl maka isi dulu harga master barangnya.. kalo masih nol juga .. biasanya sih nyuruh bagian IT untuk inject data..
				// ceuk urang sunda mah cenah katempuhan...
				
				if ($pavg==0)
					{
						$pavg=$base->dbGetOne("select case when (a.vol*f.isikecil)=0 then 0 else (a.debet)/(a.vol*f.isikecil) 
										end as wac from gl_transdetail a,gl_trans b,mst_barang c,mst_kel_brg d, mst_golongan e,barang_satuan f
										WHERE a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL AND a.reff_date IS NOT NULL 
										AND a.kode_satuan IS NOT NULL and (a.kode_brg)=(f.kode_brg) and (a.kode_satuan)=(f.kode_satuan)
										and a.gltid=b.gltid and (a.kode_brg)=(c.kode_brg) AND c.kode_golbrg=e.kode_golongan AND coalesce(e.is_log,'f')='f'
										AND a.coaid=d.coa_inv AND d.kel_brg=c.kel_brg AND d.is_freeze='t' AND a.gttid=5 AND a.kode_brg='".$kode_brg."'
										order by gltdid desc limit 1 ");
					}
				
				if ($pavg==0) {$pavg=$base->dbGetOne("select harga_dasar from mst_barang where kode_brg='".$kode_brg."'");}
				if ($pavg==0)
					{
					die('<script language="javascript"> alert( \'Untuk Obat '.$kode_brg.' Isi Harga beli/dasar di master obat\'); </script>');
					}
		}
		
		
		
		//echo '$pavg awal = ' . $pavg.'<br>';
		$stok_update =0;
        
	//-- Step 1;
		$ok= $base->dbQuery("INSERT INTO gl_trans(gttid,description,modify_id,create_id,gcid,kode_gk,reff_code) values(20,'ADJUSTMENT STOK GUDANG $ruangan',$iduser,$iduser,1,$kode_gk,'GADJ2')");
		$i=1;
		/*echo '$pavg awal = ' . $pavg.'<br>';
		echo '$kode_brg awal = ' . $kode_brg.'<br>';
		*/
        //Variable ini digunakan untuk mengecek apakah ada jurnal yang terjadi atau tidak, kalau tidak maka nanti diakhir baris, gl_transnya dihapus, bukan diupdate
        $ada_detail = false;
       
		foreach ($data['gltdid'] as $k=>$v)
		{
            if(!$ok) break;
            
			// //-- Step 2 :
			// jika expired diubah & stok asli tidak nol, kalo stok asli nol apanya yg mau diubah coy 
			if ($data['tglAsli'][$i]!=$data['tgl'][$i] AND $data['jmlAsli'][$i]!='0') 
			{
			    $ada_detail = true;
				//-- Step 2.1 : insert dengan jumlah volume(negatif),tgl expired lama dan subid=1
				
                $rs_stok = $base->dbQuery("SELECT MIN(a.gltdid) AS stock_id,SUM(a.vol*b.isikecil) AS volume_sisa 
                                           FROM gl_transdetail a , barang_satuan b
                                           WHERE a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL 
                    						   AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL AND a.kode_brg=b.kode_brg AND a.kode_satuan=b.kode_satuan
                    						   AND kode_gk=".$kode_gk." and (a.kode_brg)='".$kode_brg."' 
                    						   AND a.reff_date = '".date($data['tglAsli'][$i])."'
                					      GROUP BY a.kode_brg,a.reff_date
                                          HAVING SUM(a.vol*b.isikecil) > 0.0001");
                
                $sisa_stok = $data['jmlAsli'][$i];
                     
                while(!$rs_stok->EOF)
                {
                   if(!$ok) break;
                    
                   if($sisa_stok == 0) break;
                    
                   if($sisa_stok<=$rs_stok->fields['volume_sisa'])
                   {
                       $qty_adj = $sisa_stok*-1;
                        
                       $sisa_stok = 0;
                   }
                   else
                   {
                       $qty_adj = $rs_stok->fields['volume_sisa']*-1;
                       $sisa_stok = $sisa_stok - $rs_stok->fields['volume_sisa'];
                   }
                    
                   $debet = 0;
                    
                   $credit = abs($qty_adj) * $pavg;
                    
                   if($ok)
    			   $ok = $base->dbQuery("INSERT INTO gl_transdetail (gltid, gttid ,coaid,vol,kode_satuan,other_value,credit,debet ,credit_curr,debet_curr,detailnote ,
                                         modify_id,create_id,gcid ,gttid_type,kode_brg ,kode_gk,reff_id,reff_code ,reff_date,log_data) VALUES (
    			                         currval('gl_trans_gltid_seq'),20,$coainv,".$qty_adj.",'$kode_satuan',".$data['jmlAsli'][$i].",$credit,
    				                     $debet,$credit,$debet,'GADJ BRG#".$kode_brg."(".$qty_adj." $kode_satuan) ADJ EXPIRED DATE FROM ".$data['tglAsli'][$i]." TO ".$data['tgl'][$i]."',$iduser,$iduser,
    				                     1 ,1,'$kode_brg',$kode_gk,".$rs_stok->fields['stock_id'].",'GADJ2','".date($data['tglAsli'][$i])."','".$data['keterangan'][$i]."')");
                    
                   $rs_stok->movenext();
                }
                 
                if($sisa_stok>0)
                {
                   echo"<script>alert('Terjadi pergerakan stok, expired ".$data['tgl'][$i]." menjadi minus !')</script>";
                   $ok = false;
                }
                     
				$debet=$pavg*abs($data['jmlAsli'][$i]);
                $credit = 0;
				//-- Step 2.2 : insert kembali dengan jumlah volume lama ,tgl expired yang baru dan subid=1
				if($ok)
                $ok = $base->dbQuery("INSERT INTO gl_transdetail (gltid, gttid ,coaid,vol,kode_satuan,other_value,
					debet,debet_curr ,detailnote ,modify_id,create_id,gcid ,gttid_type,kode_brg ,kode_gk,
					reff_code ,reff_date,subid,log_data) VALUES (
					currval('gl_trans_gltid_seq'),20,$coainv,".$data['jmlAsli'][$i].",'$kode_satuan',0,
					$debet,$debet ,'GADJ BRG#".$kode_brg."(".$data['jmlAsli'][$i]." $kode_satuan) ADJ EXPIRED DATE FROM ".$data['tglAsli'][$i]." TO ".$data['tgl'][$i]."',$iduser,$iduser,
					1 ,1,'$kode_brg',$kode_gk,'GADJ2','".date($data['tgl'][$i])."',1,'".$data['keterangan'][$i]."')");
			}
            
            //-- Step 2.3 : insert dengan jumlah volume adj ,tgl expired yang baru, reff_id Step 2.2
			if ($data['jml2'][$i]!=0) //dan jumlah nya juga di rubah 
			{
			    $ada_detail = true;
                 
			    if($data['jml2'][$i]<0) //jika adjustment negatif wajib cek ulang sisa stok
                {
                    $rs_stok = $base->dbQuery("SELECT MIN(a.gltdid) AS stock_id,SUM(a.vol*b.isikecil) AS volume_sisa 
                                                 FROM gl_transdetail a , barang_satuan b
                                                 WHERE a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL 
                            						   AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL AND a.kode_brg=b.kode_brg AND a.kode_satuan=b.kode_satuan
                            						   AND kode_gk=".$kode_gk." and (a.kode_brg)='".$kode_brg."' 
                            						   AND a.reff_date = '".date($data['tgl'][$i])."'
                        					    GROUP BY a.kode_brg, a.reff_date
                                                HAVING SUM(a.vol*b.isikecil) > 0.0001");
                        
                     if($rs_stok->EOF)
                     {
                        echo"<script>alert('Expired ".$data['tgl'][$i]." tidak ditemukan !');</script>";
                        $ok = false;
                     }
                     
                     $sisa_stok = $data['jml2'][$i]*-1;
                     
                     while(!$rs_stok->EOF)
                     {
                        if(!$ok) break;
                        
                        if($sisa_stok == 0) break;
                        
                        if($sisa_stok<=$rs_stok->fields['volume_sisa'])
                        {
                            $qty_adj = $sisa_stok*-1;
                            
                            $sisa_stok = 0;
                        }
                        else
                        {
                            $qty_adj = $rs_stok->fields['volume_sisa']*-1;
                            $sisa_stok = $sisa_stok - $rs_stok->fields['volume_sisa'];
                        }
                        
                        $debet = 0;
                        
                        $credit = abs($qty_adj) * $pavg;
                        
                        if($ok)
        				$ok = $base->dbQuery("INSERT INTO gl_transdetail (gltid, gttid ,coaid,vol,kode_satuan,other_value,credit,debet ,credit_curr,debet_curr,detailnote ,
                                              modify_id,create_id,gcid ,gttid_type,kode_brg ,kode_gk,reff_id,reff_code ,reff_date,log_data) VALUES (
        				                      currval('gl_trans_gltid_seq'),20,$coainv,".$qty_adj.",'$kode_satuan',".$data['jmlAsli'][$i].",$credit,
        				                      $debet,$credit,$debet,'GADJ BRG#".$kode_brg."(".$qty_adj." $kode_satuan) ".$data['keterangan'][$i]."',$iduser,$iduser,
        				                      1 ,1,'$kode_brg',$kode_gk,".$rs_stok->fields['stock_id'].",'GADJ2','".date($data['tgl'][$i])."','".$data['keterangan'][$i]."')");
                        
                        $rs_stok->movenext();
                     }
                     
                     if($sisa_stok>0)
                     {
                        echo"<script>alert('Terjadi pergerakan stok, expired ".$data['tgl'][$i]." menjadi minus !')</script>";
                        $ok = false;
                     }
                      $debet = $pavg*abs($data['jml2'][$i]);
					 
                     $credit = 0;
                    
                     if($ok)	
    				 $ok = $base->dbQuery("INSERT INTO gl_transdetail (gltid, gttid ,coaid ,credit,debet,credit_curr,debet_curr ,detailnote ,modify_id,create_id,gcid ,
    				                       kode_brg ,kode_gk,reff_code,reff_id,gttid_type,log_data,dccid,vol) VALUES (currval('gl_trans_gltid_seq'),20,$coaadj,$credit,$debet,$credit,$debet,
    				                       'GADJ BRG#".$kode_brg."(".$data['jml2'][$i]." $kode_satuan) ".$data['keterangan'][$i]."',$iduser,$iduser,1,'$kode_brg',$kode_gk,
    				                       'GADJ2',currval('gl_transdetail_gltdid_seq')-1,2,'".$data['keterangan'][$i]."',$dccid,".$data['jml2'][$i].")");
                }
			    else //Jika adjustment positif tidak usah query stok
                {
                    $credit=0;
					$debet=$pavg*$data['jml2'][$i];
                
                    if($ok)
    				$ok = $base->dbQuery("INSERT INTO gl_transdetail (gltid, gttid ,coaid,vol,kode_satuan,other_value,credit,debet ,
    				credit_curr,debet_curr,detailnote ,modify_id,create_id,gcid ,gttid_type,kode_brg ,kode_gk,
    				reff_code ,reff_date,log_data) VALUES (
    				currval('gl_trans_gltid_seq'),20,$coainv,".$data['jml2'][$i].",'$kode_satuan',".$data['jmlAsli'][$i].",$credit,
    				$debet,$credit,$debet,'GADJ BRG#".$kode_brg."(".$data['jml2'][$i]." $kode_satuan)',$iduser,$iduser,
    				1 ,1,'$kode_brg',$kode_gk,'GADJ2','".date($data['tgl'][$i])."','".$data['keterangan'][$i]."')");
    				//-- Step 2.4 : insert dengan jumlah volume adj ,reff_date DIHILANGKAN, reff_id Step 2.3
    				
    				$credit=$debet;	
					$debet=0;
                    
                    if($ok)	
    				$ok = $base->dbQuery("INSERT INTO gl_transdetail (gltid, gttid ,coaid ,credit,debet,credit_curr,debet_curr ,detailnote ,modify_id,create_id,gcid ,
    				kode_brg ,kode_gk,reff_code,gttid_type,log_data,dccid,vol) VALUES (currval('gl_trans_gltid_seq'),20,$coaadj,$credit,$debet,$credit,$debet,
    				'GADJ BRG#".$kode_brg."(".$data['jml2'][$i]." $kode_satuan) ".$data['keterangan'][$i]."',$iduser,$iduser,1,'$kode_brg',$kode_gk,
    				'GADJ2',2,'".$data['keterangan'][$i]."',$dccid,".$data['jml2'][$i].")");
                }
			}
            $i++;
		}
        
        if($ada_detail)
        {
            if($ok)	
            $ok = $base->dbQuery("UPDATE gl_trans SET is_posted=true WHERE gltid=currval('gl_trans_gltid_seq')");    

            if ($ok)
              $ok = $base->dbquery("SELECT refresh_inventory_daily(DATE(NOW()), DATE(NOW()), $kode_gk, ARRAY['$kode_brg'])");
        }
        else
        {   //Jika tidak ada jurnal yang terjadi maka hapus aja lagi headernya
            if($ok)	
            $ok = $base->dbQuery("DELETE FROM gl_trans WHERE gltid=currval('gl_trans_gltid_seq')");
        }
		
		
    }
	else // JIKA COANYA ORA ONO
	{
		if($coaadj == '')
		{	/*echo '<script language="JavaScript">alert(\'Data gagal disimpan. COA ADJUSTMENT belum ada.\')
			</script>';*/	
			
			$this->redirect('?mod=farmasi_revaluation_popup&cmd=add_adjustment&kode_gk='.$kode_gk.'&nama_brg='.$nama_brg.'&kode_brg='.$kode_brg.'&referer=farmasi_revaluation&likenama='.$nama_brg.'&kel_brg='.$kel_brg.'&'.MYSID, 'Data gagal disimpan. COA ADJUSTMENT belum ada');
		}
		if($coainv == '')
		{/*	echo '<script language="JavaScript">alert(\'Data gagal disimpan. COA INVENTORY belum ada.\')</script>';*/
		$this->redirect('?mod=farmasi_revaluation_popup&cmd=add_adjustment&kode_gk='.$kode_gk.'&nama_brg='.$nama_brg.'&kode_brg='.$kode_brg.'&referer=farmasi_revaluation&likenama='.$nama_brg.'&kel_brg='.$kel_brg.'&'.MYSID, 'Data gagal disimpan. COA INVENTORY belum ada');
		}
	}
        
    if($base->db->debug)
    {
        $base->db->rollbackTrans();
        die("DEBUG CX . . .");
    }
    if($ok)
    {
        $base->db->commitTrans();
        if($this->get_var('referer')=='farmasi_revaluation')
		{
			echo '<script>';
			echo 'window.opener.document.frm.submit();';
			echo 'window.close();';
			echo '</script>';
		}
		else
		{
			$this->redirect('?mod=farmasi_revaluation&cmd=stock_adjustment&kode_gk='.$kode_gk.'&brg='.$brg.'&kel_brg='.$kel_brg.'&'.MYSID, 'Data berhasil diupdate');
		}
    }
    else
    {
        $base->db->RollBackTrans();
        echo"<script>alert('Proses adjustment GAGAL');window.close();</script>";
    }
		
  }/*}}}*/
  
  function sub_adjustment_delete_old($base)/*{{{*/
  {	
  		//$base->db->debug = true;
		$gltdid = $this->get_var('gltdid','');
		$gltid = $this->get_var('gltid','');
		$kode_gk= $this->get_var('kode_gk');
		$kel_brg= $this->get_var('kel_brg');
		$brg= $this->get_var('brg');
		$tgl1 = $this->get_var('tgl1',date('d-m-Y'));
	    $tgl2 = $this->get_var('tgl2',date('d-m-Y'));
		
		// cek dulu apakah obat tersebut sudah dipakai atau belum
		$sql="SELECT a.gltdid
					FROM gl_transdetail  a , (SELECT gltdid,kode_brg,kode_gk FROM
					gl_transdetail a WHERE gltid=$gltid and a.kode_gk IS NOT NULL AND a.vol
					IS NOT NULL AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL
					) b
					WHERE a.vol < 0 AND a.reff_id=b.gltdid and a.gltid<>$gltid
					AND a.kode_gk=b.kode_gk
					AND a.kode_brg=b.kode_brg
					AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL AND a.reff_date IS NOT
					NULL AND a.kode_satuan IS NOT NULL
					LIMIT 1";
			//$sql="select gltdid from gl_transdetail where gltid=$gltid";
			
			$rs=$base->db->Query($sql);
			if (!empty($rs->fields['gltdid'])) 
				{  
					$this->redirect('?mod=pharmacy_depot&cmd=adjustment&sr=adj&kode_gk='.$kode_gk.'&brg='.$brg.'&kel_brg='.$kel_brg.'&tgl1='.$tgl1.'&tgl2='.$tgl2.'&'.MYSID, 'Obat / Barang Tidak Bisa Di Hapus, Sudah Terpakai');
				}
		 	else
		 	{
				//die('delete mang');
				$base->db->BeginTrans();
				$base->db->Query($this->lock_sql);
				//baru query check yg laen
				$sql = "INSERT INTO gl_trans_backup SELECT * FROM gl_trans WHERE gltid=$gltid";
				$sqli[] = $sql;
				$sql = "INSERT INTO gl_transdetail_backup SELECT * FROM gl_transdetail WHERE gltid=$gltid";
				$sqli[] = $sql;
				//update whois del ...
				$sqli[] = "UPDATE gl_transdetail_backup SET modify_id=".$_SESSION['userdata']->pid.",modify_time=NOW() WHERE gltid=$gltid";
				$sqli[] = "UPDATE gl_trans_backup SET modify_id=".$_SESSION['userdata']->pid.",modify_time=NOW() WHERE gltid=$gltid";
				//skip check
				$sqli[] = "UPDATE gl_transdetail SET is_fast_update='t' WHERE gltid=$gltid";
				//update gl_summary
				$sqli[] = "UPDATE gl_trans SET is_fast_update='t',is_posted='f' WHERE gltid=$gltid";
				//delete
				$sql = "DELETE FROM gl_transdetail WHERE gltid=$gltid";
				$sqli[] = $sql;
				$sql = "DELETE FROM gl_trans WHERE gltid=$gltid";
				$sqli[] = $sql;
		
				//exec tanpa commit
				$ret = $base->array_execute($sqli);
				if ($ret != '')// maka error
					{
						$base->db->RollBackTrans();
						$this->redirect('?mod=pharmacy_depot&cmd=adjustment&sr=adj&kode_gk='.$kode_gk.'&brg='.$brg.'&kel_brg='.$kel_brg.'&tgl1='.$tgl1.'&tgl2='.$tgl2.'&'.MYSID, 'GAGAL MENGHAPUS ADJUSTMENT');
					}
				
				else
					{	
						$base->db->CommitTrans();
						/*echo "<script>";
						echo "window.document.frm.submit();";
						echo "</script>";*/
						$this->redirect('?mod=pharmacy_depot&cmd=adjustment&sr=adj&kode_gk='.$kode_gk.'&brg='.$brg.'&kel_brg='.$kel_brg.'&tgl1='.$tgl1.'&tgl2='.$tgl2.'&'.MYSID, 'Data berhasil dihapus');
					}
		 }
				
	}/*}}}*/

  function sub_adjustment_delete($base)/*{{{*/
  {	
  		//$base->db->debug = true;

		$gltdid = $this->get_var('gltdid','');
		$gltid = $this->get_var('gltid','');
		$kode_gk= $this->get_var('kode_gk');
		$kel_brg= $this->get_var('kel_brg');
		$brg= $this->get_var('brg');
		$tgl1 = $this->get_var('tgl1',date('d-m-Y'));
	    $tgl2 = $this->get_var('tgl2',date('d-m-Y'));
		
		// cek dulu
		$sql="SELECT SUM(CASE WHEN a.vol > 0 THEN a.vol ELSE 0 END) AS vol, kode_brg, reff_date, kode_gk, kode_satuan, MIN(trans_date) AS trans_date
					FROM gl_transdetail  a 
					WHERE a.gltid=$gltid
					AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL AND a.reff_date IS NOT
					NULL AND a.kode_satuan IS NOT NULL AND a.kode_brg IS NOT NULL
          GROUP BY kode_brg, reff_date, kode_gk, kode_satuan
					";
    $rs=$base->db->Query($sql);
    $ok = false;

    $kode_brg_arr = array();

    if ($rs->EOF)
    {
      $ok = true;
    }
    $kode_gk = $rs->fields['kode_gk'];
    $kode_brg = "'{$rs->fields['kode_brg']}'";
    $trans_date = $rs->fields['trans_date'];

    $base->db->BeginTrans();
    # $this->_lock_sql($base, $kode_gk);
    $this->inventory_lock_system($base,$kode_gk,[$rs->fields['kode_brg']]);

    while (!$rs->EOF)
    {
      $kode_brg_arr[$rs->fields['kode_brg']] = $rs->fields['kode_brg'];
	
      if ($rs->fields['vol'] > 0) //yg minus ga ussah di check
      {
        //cek minus per tanggal
        $sql = "SELECT get_minus_date(?,?,?,?,?,?) AS cek";
        $rsc = $base->db->Execute($sql, array($rs->fields['kode_brg'], $rs->fields['kode_satuan'], $rs->fields['kode_gk'], $rs->fields['reff_date'], $rs->fields['vol'], $rs->fields['trans_date']));
        if ($rsc->fields['cek'] != '')
        {
          $base->db->rollbackTrans();
          return $this->redirect('?mod=pharmacy_depot&cmd=adjustment&sr=adj&kode_gk='.$kode_gk.'&brg='.$brg.'&kel_brg='.$kel_brg.'&tgl1='.$tgl1.'&tgl2='.$tgl2.'&'.MYSID, 'Obat / Barang Tidak Bisa Di Hapus, Sudah Terpakai');
        }
        $kode_brg .= ",'{$rs->fields['kode_brg']}'";
      }
      $rs->moveNext();
    }

	//baru query check yg laen
	$sql = "INSERT INTO gl_trans_backup SELECT * FROM gl_trans WHERE gltid=$gltid";
	$sqli[] = $sql;
	$sql = "INSERT INTO gl_transdetail_backup SELECT * FROM gl_transdetail WHERE gltid=$gltid";
	$sqli[] = $sql;
	//update whois del ...
	$sqli[] = "UPDATE gl_transdetail_backup SET modify_id=".$_SESSION['userdata']->pid.",modify_time=NOW() WHERE gltid=$gltid";
	$sqli[] = "UPDATE gl_trans_backup SET modify_id=".$_SESSION['userdata']->pid.",modify_time=NOW() WHERE gltid=$gltid";
	//skip check
	$sqli[] = "UPDATE gl_transdetail SET is_fast_update='t' WHERE gltid=$gltid";
	//update gl_summary
	$sqli[] = "UPDATE gl_trans SET is_fast_update='t',is_posted='f' WHERE gltid=$gltid";
	//delete
	$sql = "DELETE FROM gl_transdetail WHERE gltid=$gltid";
	$sqli[] = $sql;
	$sql = "DELETE FROM gl_trans WHERE gltid=$gltid";
	$sqli[] = $sql;

	if ($ok)
        {
          // PERBAIKAN WACC
          //echo 'START WACC FIX';
          // ngga pakai tanggal karena penerimaan ngga ada jam nya, jadi ngga akurat  , pakai > gltid
          //lsg ke module migrasi_import aja ... bair seragam
          loadClass('modules.migrasi_import');
          $app = new migrasi_import($base, '_dummy');
          foreach($kode_brg_arr as $id => $brg)
          {
            $app->Q = array();
            $app->P = array(
              'real' => 'yes',
              'tipe' => 'real',
              'tgl1' => '',
              'tgl2' => '',
              'brg' => $brg,
              'gltid' => $gltid, // akan make ini
            );

            $ok = $app->sub_fix_wac_transaction($base, true);
          }

          //update inventory_daily
          //lock smeua gudang (terpaksa)
          if ($ok)
          {
            $sql = "SELECT refresh_inventory_daily(DATE('{$trans_date}'), DATE(NOW()), {$kode_gk}, ARRAY[{$kode_brg}])";
            $sqli[] = $sql;
 
          }
        }
	
	//exec tanpa commit
	$ret = $base->array_execute($sqli);
	if ($ret != '')// maka error
	{
		$base->db->RollBackTrans();
		$this->redirect('?mod=pharmacy_depot&cmd=adjustment&sr=adj&kode_gk='.$kode_gk.'&brg='.$brg.'&kel_brg='.$kel_brg.'&tgl1='.$tgl1.'&tgl2='.$tgl2.'&'.MYSID, 'GAGAL MENGHAPUS ADJUSTMENT');
	}else{	
            if ($base->db->debug != true)
  		$base->db->CommitTrans();
            else
            {
              $base->db->rollbackTrans();
              die("DEBUG!");
            }
	     $this->redirect('?mod=pharmacy_depot&cmd=adjustment&sr=adj&kode_gk='.$kode_gk.'&brg='.$brg.'&kel_brg='.$kel_brg.'&tgl1='.$tgl1.'&tgl2='.$tgl2.'&'.MYSID, 'Data berhasil dihapus');
	}
				
	}/*}}}*/


function sub_cek_stok_minus ($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('one_var.html');

    $real = $this->get_var('real');
    if ($real == 'y')
    {
      $doreal = 'checked';
    }
    $kode_gk = $this->get_var('kode_gk');
    $kode_brg = $this->get_var('kode_brg');
    $kel_brg = $this->get_var('kel_brg');

    //gudang
    $sql = "SELECT otoritas_d,kode_otoritas_d FRom mst_otoritas_d order by otoritas_d";
    $rsg = $base->dbquery($sql);
	
	while(!$rsg->EOF)
    {
      $no++;
      $kode_gk = $rsg->fields['kode_otoritas_d'];
	  
	  //kel_brg
       $sql = "SELECT kel_brg,kel_brg FROM mst_kel_brg ORDER BY coa_inv";
       $rsk = $base->dbquery($sql);
	 	while(!$rsk->EOF)
    	{ 
			$kel_brg = $rsk->fields['kel_brg'];
			
			$sql = "SELECT aa.nama_brg, aa.kode_brg FROM (
                  SELECT a.kode_brg, cc.nama_brg, 
                         ---SUM(a.vol*b.isikecil) AS volume_sisa
                         round(sum(a.vol*b.isikecil)::NUMERIC,2) AS volume_sisa  
                  FROM gl_transdetail a 
                  INNER JOIN  barang_satuan b ON (a.kode_brg)=(b.kode_brg) AND (a.kode_satuan)=(b.kode_satuan)
                  INNER JOIN mst_barang cc ON (a.kode_brg=cc.kode_brg)
                  INNER JOIN mst_kel_brg ee ON (ee.kel_brg=cc.kel_brg AND ee.coa_inv=a.coaid)
                  WHERE a.kode_gk=$kode_gk AND cc.kel_brg='$kel_brg' AND a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL
                  GROUP BY (a.kode_brg), cc.nama_brg, (CASE WHEN a.vol<0 THEN a.reff_id ELSE a.gltdid END), a.reff_date
                 --- HAVING SUM(a.vol*b.isikecil) <>0) aa
                  HAVING round(sum(a.vol*b.isikecil)::NUMERIC,2) <>0) aa
            WHERE aa.volume_sisa<0 GROUP BY aa.nama_brg, aa.kode_brg ORDER BY aa.nama_brg";
			
			    if ($kode_gk == '' || $kel_brg == '')
				{
				  $sql = "SELECT 1,1 WHERE 1=2";
				}
				$rsb = $base->dbquery($sql);
				
				while(!$rsb->EOF)
    			{		
					echo $rsb->fields['kode_brg']." - ".$rsb->fields['nama_brg']."<br>";
					$rsb->movenext();
    			}
	
	
			
	  		$rsk->movenext();
    	}
	  
      $rsg->movenext();
    }

    



    $tpl->Assign("ONE", "
        <script src=\"images/calendar2.js\" type=\"text/javascript\"></script>

        <script src=\"images/calendar2-en.js\" type=\"text/javascript\"></script>
        <script src=\"images/calendar2-start.js\" type=\"text/javascript\"></script>

        <h1>Fix Stock Yang Minus Saat Mau di Adjustment </h1>
      <form id='frm' name='frm' action='?mod=farmasi_revaluation&cmd=fix_stok' method=get>
      <input type='hidden' name='mod' value='farmasi_revaluation'>
      <input type='hidden' name='cmd' value='fix_stok'>
      <input type='hidden' name='dl' value=''>
      <!--
      Per Tanggal: 
      <input type=\"text\" name=\"tgl1\" id=\"tgl1\" size=\"20\" maxlength=\"10\" readonly=\"readonly\" value=\"{$tgl1}\" onChange=\"frm.cmd.value='fix_stok';frm.target='';frm.submit();\" /> 
                    <img src=\"images/date_picker.gif\" width=\"16\"  align=\"top\" onclick=\"return showCalendar('tgl1', 'dd-mm-y')\" />
                    <br>
      -->
      Gudang: $xkode_gk <br>
      Kategori: $xkel_brg <br>
      Item: $xkode_brg <br><br>
      <!--
      Real Save ? <input type=checkbox name='real' value='y' $doreal> <br>
      <input value='FIX ITEM' type='button' disabled='disabled' onCLick='frm.mod.value=\"farmasi_revaluation\";frm.cmd.value=\"fix_stok_act\";frm.target=\"_blank\";frm.submit();'>
      &nbsp;&nbsp;
      <input value='DOWNLOAD SQL' type=button onCLick='frm.mod.value=\"farmasi_revaluation\";frm.cmd.value=\"fix_stok_act\";frm.dl.value=\"sql\";frm.target=\"_blank\";frm.submit();frm.dl.value=\"\";'>
      &nbsp;&nbsp;
      -->
      <input value='SHOW DETAIL' type=button onCLick='frm.mod.value=\"farmasi_revaluation\";frm.cmd.value=\"fix_stok_detail\";frm.target=\"_blank\";frm.submit();'>
      &nbsp;&nbsp;
      <input type='button' value='FIX ITEM V2' onclick='frm.mod.value=\"farmasi_revaluation\";frm.cmd.value=\"act_fix_stock2\";frm.target=\"_blank\";frm.submit();' />
      <input type='button' value='FIX ALL ITEMS' onclick='frm.mod.value=\"farmasi_revaluation\";frm.cmd.value=\"fix_all_stok\";frm.target=\"_blank\";frm.submit();' />
      </form>
    ");
    $this->tpl = $tpl;
  }/*}}}*/
  
  
  function sub_fix_stok ($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('one_var.html');

    $real = $this->get_var('real');
    if ($real == 'y')
    {
      $doreal = 'checked';
    }
    $kode_gk = $this->get_var('kode_gk');
    $kode_brg = $this->get_var('kode_brg');
    $kel_brg = $this->get_var('kel_brg');
    $tgl1 = $this->get_var('tgl1',date('d-m-Y'));

    //gudang
    $sql = "SELECT otoritas_d,kode_otoritas_d FRom mst_otoritas_d order by otoritas_d";
    $rsg = $base->dbquery($sql);
    $xkode_gk = $rsg->getMenu2('kode_gk',$kode_gk,true,false,0,'onChange="frm.cmd.value=\'fix_stok\';frm.target=\'\';frm.submit();" class="textbox"');

    //kel_brg
    $sql = "SELECT kel_brg,kel_brg FROM mst_kel_brg ORDER BY coa_inv";
    $rsk = $base->dbquery($sql);
    $xkel_brg = $rsk->getMenu2('kel_brg',$kel_brg,true,false,0,'onChange="frm.cmd.value=\'fix_stok\';frm.target=\'\';frm.submit();" class="textbox"');

    //cari list 
    $sql = "
      SELECT 
      /*SUM(b.vol*e.isikecil) AS vol, */ 
      DISTINCT ON (d.nama_brg, b.kode_brg) d.nama_brg, b.kode_brg
      FROM gl_trans a, gl_transdetail b, mst_kel_brg c, mst_barang d, barang_satuan e
      WHERE a.gltid=b.gltid AND b.coaid=c.coa_inv AND b.kode_brg=d.kode_brg AND c.kel_brg=d.kel_brg AND b.kode_brg=e.kode_brg AND b.kode_satuan=e.kode_satuan
      AND b.kode_brg IS NOT NULL AND b.kode_satuan IS NOT NULL AND b.kode_gk IS NOT NULL AND b.reff_date IS NOT NULL
      AND b.kode_gk=$kode_gk
      AND c.kel_brg ='$kel_brg'
      GROUP BY (CASE WHEN (b.vol>=0) THEN b.gltdid ELSE COALESCE(b.reff_id,0) END), b.kode_brg,d.nama_brg
      HAVING SUM(b.vol*e.isikecil) < -0.001
      ORDER BY d.nama_brg";
    $sql = "SELECT aa.nama_brg, aa.kode_brg FROM (
                  SELECT a.kode_brg, cc.nama_brg, 
                         ---SUM(a.vol*b.isikecil) AS volume_sisa
                         round(sum(a.vol*b.isikecil)::NUMERIC,2) AS volume_sisa  
                  FROM gl_transdetail a 
                  INNER JOIN  barang_satuan b ON (a.kode_brg)=(b.kode_brg) AND (a.kode_satuan)=(b.kode_satuan)
                  INNER JOIN mst_barang cc ON (a.kode_brg=cc.kode_brg)
                  INNER JOIN mst_kel_brg ee ON (ee.kel_brg=cc.kel_brg AND ee.coa_inv=a.coaid)
                  WHERE a.kode_gk=$kode_gk AND cc.kel_brg='$kel_brg' AND a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL
                  GROUP BY (a.kode_brg), cc.nama_brg, (CASE WHEN a.vol<0 THEN a.reff_id ELSE a.gltdid END), a.reff_date
                 --- HAVING SUM(a.vol*b.isikecil) <>0) aa
                  HAVING round(sum(a.vol*b.isikecil)::NUMERIC,2) <>0) aa
            WHERE aa.volume_sisa<0 GROUP BY aa.nama_brg, aa.kode_brg ORDER BY aa.nama_brg";
	  #echo '<PRE>'.$sql.'</PRE>';
    if ($kode_gk == '' || $kel_brg == '')
    {
      $sql = "SELECT 1,1 WHERE 1=2";
    }
    $rsb = $base->dbquery($sql);
    $xkode_brg = $rsb->getMenu2('kode_brg',$kode_brg,true,false,0,'class="textbox"');


    $tpl->Assign("ONE", "
        <script src=\"images/calendar2.js\" type=\"text/javascript\"></script>

        <script src=\"images/calendar2-en.js\" type=\"text/javascript\"></script>
        <script src=\"images/calendar2-start.js\" type=\"text/javascript\"></script>

        <h1>Fix Stock Yang Minus Saat Mau di Adjustment </h1>
      <form id='frm' name='frm' action='?mod=farmasi_revaluation&cmd=fix_stok' method=get>
      <input type='hidden' name='mod' value='farmasi_revaluation'>
      <input type='hidden' name='cmd' value='fix_stok'>
      <input type='hidden' name='dl' value=''>
      <!--
      Per Tanggal: 
      <input type=\"text\" name=\"tgl1\" id=\"tgl1\" size=\"20\" maxlength=\"10\" readonly=\"readonly\" value=\"{$tgl1}\" onChange=\"frm.cmd.value='fix_stok';frm.target='';frm.submit();\" /> 
                    <img src=\"images/date_picker.gif\" width=\"16\"  align=\"top\" onclick=\"return showCalendar('tgl1', 'dd-mm-y')\" />
                    <br>
      -->
      Gudang: $xkode_gk <br>
      Kategori: $xkel_brg <br>
      Item: $xkode_brg <br><br>
      <!--
      Real Save ? <input type=checkbox name='real' value='y' $doreal> <br>
      <input value='FIX ITEM' type='button' disabled='disabled' onCLick='frm.mod.value=\"farmasi_revaluation\";frm.cmd.value=\"fix_stok_act\";frm.target=\"_blank\";frm.submit();'>
      &nbsp;&nbsp;
      <input value='DOWNLOAD SQL' type=button onCLick='frm.mod.value=\"farmasi_revaluation\";frm.cmd.value=\"fix_stok_act\";frm.dl.value=\"sql\";frm.target=\"_blank\";frm.submit();frm.dl.value=\"\";'>
      &nbsp;&nbsp;
      -->
      <input value='SHOW DETAIL' type=button onCLick='frm.mod.value=\"farmasi_revaluation\";frm.cmd.value=\"fix_stok_detail\";frm.target=\"_blank\";frm.submit();'>
      &nbsp;&nbsp;
      <input type='button' value='FIX ITEM V2' onclick='frm.mod.value=\"farmasi_revaluation\";frm.cmd.value=\"act_fix_stock2\";frm.target=\"_blank\";frm.submit();' />
      <input type='button' value='FIX ALL ITEMS' onclick='frm.mod.value=\"farmasi_revaluation\";frm.cmd.value=\"fix_all_stok\";frm.target=\"_blank\";frm.submit();' />
      </form>
    ");
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_fix_stok_detail ($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('one_var.html');
    $kode_gk = $this->get_var('kode_gk',-1); //harus ada
    $kel_brg = $this->get_var('kel_brg',''); //harus ada
    $kode_brg = $this->get_var('kode_brg','');

    $sql = "
      SELECT (CASE WHEN (b.vol>=0) THEN b.gltdid ELSE COALESCE(b.reff_id,0) END) AS id, MIN(b.trans_date) AS trans_date, MAX(b.vol * e.isikecil) AS vol_asal,
      b.kode_brg,SUM(b.vol*e.isikecil) AS vol,d.nama_brg,d.kode_satuan
      FROM gl_trans a, gl_transdetail b, mst_kel_brg c, mst_barang d, barang_satuan e
      WHERE a.gltid=b.gltid AND b.coaid=c.coa_inv AND b.kode_brg=d.kode_brg AND c.kel_brg=d.kel_brg AND b.kode_brg=e.kode_brg AND b.kode_satuan=e.kode_satuan
      AND b.kode_brg IS NOT NULL AND b.kode_satuan IS NOT NULL AND b.kode_gk IS NOT NULL AND b.reff_date IS NOT NULL
      AND b.kode_gk=$kode_gk
      AND c.kel_brg ='$kel_brg'
      AND b.kode_brg = '$kode_brg'
      GROUP BY (CASE WHEN (b.vol>=0) THEN b.gltdid ELSE COALESCE(b.reff_id,0) END), b.kode_brg,nama_brg,d.kode_satuan
      HAVING SUM(b.vol*e.isikecil) < -0.001
      --AND MAX(b.vol * e.isikecil) > 0
      ORDER BY b.kode_brg,id";
    $rs = $base->dbquery($sql);

    $tpl->Assign('ONE',"<div class=\"listing\">List Row Minus kode_brg:$kode_brg ({$rs->fields['nama_brg']}) di kode_gk:$kode_gk
        <table><tr><th>gltdid / reff_id</th><th>Vol Asal</th><th>Vol Sekarang</th><th>Satuan</th></tr>\n");
    $tpl->parseConcat();

    $reff_ids = "(0";
    while (!$rs->EOF)
    {
      $tpl->Assign('ONE',"<tr><td>{$rs->fields['id']}</td><td>{$rs->fields['vol_asal']}</td><td>{$rs->fields['vol']}</td><td>{$rs->fields['kode_satuan']}</td></tr>\n");
      $tpl->parseConcat();
      $reff_ids .= ",{$rs->fields['id']}";
      $rs->moveNext();
    }
    $reff_ids .= ")";
    $tpl->Assign('ONE',"</table>\n");
    $tpl->parseConcat();
    $tpl->Assign('ONE',"<br><br>List Detail Pengeluarannya
        <table><tr><th>gltid</th><th>gltdid</th><th>reff_id</th><th>Tanggal</th><th>Vol</th><th>Satuan</th></tr>\n");
    $tpl->parseConcat();

    $sql = "SELECT b.*,(-1 * b.vol * e.isikecil) AS vol_out
        ,f.kode_satuan AS satuan_default
        ,(b.credit/ABS(b.vol * e.isikecil)) AS harga_satuan
        FROM gl_transdetail b, barang_satuan e, mst_barang f
        WHERE b.kode_brg=e.kode_brg AND b.kode_satuan=e.kode_satuan AND
        b.kode_brg=f.kode_brg AND
        b.kode_brg='{$kode_brg}' AND b.reff_id IN {$reff_ids} 
        AND b.vol<0
        AND b.kode_gk=$kode_gk
        AND b.kode_brg IS NOT NULL AND b.kode_satuan IS NOT NULL AND b.kode_gk IS NOT NULL AND b.reff_date IS NOT NULL
        ORDER BY b.reff_id,b.trans_date";
    $rs = $base->dbquery($sql);
    while (!$rs->EOF)
    {
      $tpl->Assign('ONE',"<tr><td>{$rs->fields['gltid']}</td><td>{$rs->fields['gltdid']}</td><td>{$rs->fields['reff_id']}</td><td>{$rs->fields['trans_date']}</td><td>{$rs->fields['vol']}</td><td>{$rs->fields['kode_satuan']}</td></tr>\n");
      $tpl->parseConcat();
      $reff_ids .= ",{$rs->fields['id']}";
      $rs->moveNext();
    }


    $tpl->Assign('ONE',"</table>\n</div>\n");

    $this->tpl = $tpl;


  }/*}}}*/

  function sub_fix_all_stok ($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('one_var.html');
    
    $kode_gk = $this->get_var('kode_gk');
    $kel_brg = $this->get_var('kel_brg');
    $jum_item = $this->get_var('jum_item');

        if(($kel_brg=='') OR ($kode_gk=='')) die("Kelompok Barang & Asal Ruangan Belum dipilih");
        $addSQL = "";
        if($jum_item!='') $addSQL = " LIMIT ".$jum_item." OFFSET 0";
  
    /*
    $item    = $base->dbgetOne("SELECT array(SELECT DISTINCT b.kode_brg
                                FROM gl_trans a, gl_transdetail b, mst_kel_brg c, mst_barang d, barang_satuan e
                                WHERE a.gltid=b.gltid AND b.coaid=c.coa_inv AND b.kode_brg=d.kode_brg AND c.kel_brg=d.kel_brg AND b.kode_brg=e.kode_brg AND b.kode_satuan=e.kode_satuan
                                AND b.kode_brg IS NOT NULL AND b.kode_satuan IS NOT NULL AND b.kode_gk IS NOT NULL AND b.reff_date IS NOT NULL
                                AND b.kode_gk=$kode_gk
                                AND c.kel_brg ='{$kel_brg}'
                                GROUP BY (CASE WHEN (b.vol>=0) THEN b.gltdid ELSE COALESCE(b.reff_id,0) END), b.kode_brg,d.nama_brg, d.kode_satuan
                                HAVING SUM(b.vol*e.isikecil) < -0.001)");*/
    $item    = $base->dbgetOne("SELECT array(SELECT aa.kode_brg FROM (
                                SELECT a.kode_brg, cc.nama_brg, 
                                       ---SUM(a.vol*b.isikecil) AS volume_sisa
                                       round(sum(a.vol*b.isikecil)::NUMERIC,2) AS volume_sisa  
                                FROM gl_transdetail a 
                                INNER JOIN  barang_satuan b ON (a.kode_brg)=(b.kode_brg) AND (a.kode_satuan)=(b.kode_satuan)
                                INNER JOIN mst_barang cc ON (a.kode_brg=cc.kode_brg)
                                INNER JOIN mst_kel_brg ee ON (ee.kel_brg=cc.kel_brg AND ee.coa_inv=a.coaid)
                                WHERE a.kode_gk=$kode_gk AND cc.kel_brg='$kel_brg' AND a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL
                                GROUP BY (a.kode_brg), cc.nama_brg, (CASE WHEN a.vol<0 THEN a.reff_id ELSE a.gltdid END), a.reff_date
                                ---HAVING SUM(a.vol*b.isikecil) <>0) aa
                                HAVING round(sum(a.vol*b.isikecil)::NUMERIC,2) <>0) aa
                                WHERE aa.volume_sisa<0 GROUP BY aa.kode_brg $addSQL)");
    //cari list 
    /*
    $sql = "
      SELECT DISTINCT ON (d.nama_brg, b.kode_brg, d.kode_satuan) d.nama_brg, b.kode_brg, d.kode_satuan
      FROM gl_trans a, gl_transdetail b, mst_kel_brg c, mst_barang d, barang_satuan e
      WHERE a.gltid=b.gltid AND b.coaid=c.coa_inv AND b.kode_brg=d.kode_brg AND c.kel_brg=d.kel_brg AND b.kode_brg=e.kode_brg AND b.kode_satuan=e.kode_satuan
      AND b.kode_brg IS NOT NULL AND b.kode_satuan IS NOT NULL AND b.kode_gk IS NOT NULL AND b.reff_date IS NOT NULL
      AND b.kode_gk=$kode_gk
      AND c.kel_brg ='$kel_brg'
      GROUP BY (CASE WHEN (b.vol>=0) THEN b.gltdid ELSE COALESCE(b.reff_id,0) END), b.kode_brg,d.nama_brg, d.kode_satuan
      HAVING SUM(b.vol*e.isikecil) < -0.001
      ORDER BY d.nama_brg";
    */
    $sql = "SELECT aa.nama_brg, aa.kode_brg, SUM(aa.volume_sisa) FROM (
            SELECT a.kode_brg, cc.nama_brg, 
                   ---SUM(a.vol*b.isikecil) AS volume_sisa
                   round(sum(a.vol*b.isikecil)::NUMERIC,2) AS volume_sisa  
            FROM gl_transdetail a 
            INNER JOIN  barang_satuan b ON (a.kode_brg)=(b.kode_brg) AND (a.kode_satuan)=(b.kode_satuan)
            INNER JOIN mst_barang cc ON (a.kode_brg=cc.kode_brg)
            INNER JOIN mst_kel_brg ee ON (ee.kel_brg=cc.kel_brg AND ee.coa_inv=a.coaid)
            WHERE a.kode_gk=$kode_gk AND cc.kel_brg='$kel_brg' AND a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL
            GROUP BY (a.kode_brg), cc.nama_brg, (CASE WHEN a.vol<0 THEN a.reff_id ELSE a.gltdid END), a.reff_date
           --- HAVING SUM(a.vol*b.isikecil) <>0) aa
            HAVING round(sum(a.vol*b.isikecil)::NUMERIC,2) <>0) aa
            WHERE aa.volume_sisa<0 GROUP BY aa.kode_brg, aa.nama_brg ORDER BY aa.kode_brg $addSQL";
    $rs = $base->dbQuery($sql);
          
    $total = $rs->recordCount();
    
    $tpl->Assign("ONE", "<center>
          <h1>List barang bermasalah. Total Item = $total</h1>
          <form id='frm' name='frm' action='?mod=farmasi_revaluation&cmd=fix_stok' method='get' style=\"width: 600px\">
          <input type='hidden' name='mod' value='farmasi_revaluation'>
          <input type='hidden' name='cmd' value='act_fix_all_stok'>
          <input type='hidden' name='item' id='item'  value='$item'>
          <input type='hidden' name='kode_gk' id='kode_gk' value='$kode_gk' />
          <input type='hidden' name='kel_brg' id='kel_brg' value='$kel_brg' />
          <table width='100%'>
          <tr><td class=\"label\" width='30%'>Jumlah item yang akan dieksekusi</td><td><input type='text' name='jum_item' id='jum_item' value='$jum_item' /> <input type='checkbox' name='all' id='all' value='yes' /> All Items</td></tr>
          </table>
          <input type='button' value='FIX ITEMS' onclick='frm.mod.value=\"farmasi_revaluation\";frm.cmd.value=\"act_fix_all_stok\";frm.target=\"_blank\";frm.submit();' >
          <input type='button' value='VIEW ITEMS' onclick='frm.mod.value=\"farmasi_revaluation\";frm.cmd.value=\"fix_all_stok\";document.getElementById(\"item\").value=\"\"; frm.submit();'>
          </form></table><br><div class=\"listing\" style=\"width: 600px\">
          <table width='100%'><tr><th>Kode Barang</th><th>Nama Barang</th><th>Satuan</th></tr>\n");
                   
      while(!$rs->EOF)
      {
          $tpl->parseConcat();
          $tpl->Assign("ONE", "<tr><td>{$rs->fields['kode_brg']}</td><td>{$rs->fields['nama_brg']}</td><td>{$rs->fields['kode_satuan']}</td></tr>\n");
          $rs->moveNext();
      }  
      
      $tpl->parseConcat();
      $tpl->Assign("ONE","</table></div></center>");
      
    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_act_fix_stock2($base) /*{{{*/
  {
      $kode_brg   = $this->get_var('kode_brg');
      $kode_gk    = $this->get_var('kode_gk');
      $tgl_hack   = date('d-m-Y');
      $tgl_expire = '22/2/2013';
      
      if(($kode_brg=='') OR ($kode_gk=='')) die("Kode Barang & Asal Ruangan Belum dipilih");
      
      #$base->db->debug = true;
      $base->db->beginTrans();
      $base->db->Query($this->lock_sql);
      //Cari total pengeluaran stok (recoed negatif)
      //===========================================================================================================
      $vol = $base->dbGetOne("SELECT SUM(a.vol*d.isikecil) as vol 
                              FROM gl_transdetail a
                              INNER JOIN mst_barang b ON(a.kode_brg=b.kode_brg AND b.kode_brg='{$kode_brg}')
                              INNER JOIN mst_kel_brg c ON(b.kel_brg=c.kel_brg AND a.coaid=c.coa_inv)
                              INNER JOIN barang_satuan d ON(d.kode_brg='{$kode_brg}' AND a.kode_brg=d.kode_brg AND a.kode_satuan=d.kode_satuan)
                              WHERE a.kode_brg='{$kode_brg}' AND a.kode_gk=$kode_gk AND a.vol <0 AND
                              a.kode_brg NOTNULL AND a.kode_satuan NOTNULL AND a.kode_gk NOTNULL AND a.reff_date NOTNULL AND a.vol NOTNULL");
       $vol = $vol * -1;
       
      //cari coa inventory & coa adjustment
      $rs_coa = $base->dbQuery("SELECT a.coa_inv, a.coa_adjustment, b.kode_satuan FROM mst_kel_brg a, mst_barang b WHERE a.kel_brg=b.kel_brg AND b.kode_brg='{$kode_brg}'");
    
      $coa_inv     = $rs_coa->fields['coa_inv'];
      $coaadj      = $rs_coa->fields['coa_adjustment'];
      $kode_satuan = $rs_coa->fields['kode_satuan'];
      $dccid       = $base->dbGetOne("SELECT a.dccid FROM mst_otoritas_d a WHERE a.kode_otoritas_d=".$kode_gk);
	  $dccid       = ($dccid=='')?"NULL":$dccid;
      
    
      $gltid = $base->dbGetOne("SELECT nextval('gl_trans_gltid_seq')");
    
      //Sett Tanggal transaksi
      $tgl_transaksi =$base->dbGetOne("SELECT min(create_time) FROM gl_trans");
    
      //Insert Header adjustment Positif
      $sql = "INSERT INTO gl_trans(gltid,gttid,description,modify_id,create_id,gcid,kode_gk,reff_code, create_time, modify_time, trans_date) 
                          VALUES($gltid,20,'GADJ-HD:".$tgl_hack."',1,1,1,$kode_gk,'GADJ2','{$tgl_transaksi}','{$tgl_transaksi}','{$tgl_transaksi}')";
      $ok = $base->dbQuery($sql);
    
      $gltdid_new = $base->dbGetOne("SELECT nextval('gl_transdetail_gltdid_seq')");
    
      //Insert Record Adjustment Inventory Positif
      if($ok)
      {
          $sql = "INSERT INTO gl_transdetail (gltid, gltdid, gttid,coaid,vol,kode_satuan,other_value,credit,debet,
    	  				 credit_curr,debet_curr ,detailnote ,modify_id,create_id,gcid ,gttid_type,kode_brg ,kode_gk ,
    					 reff_code ,reff_date,log_data,trans_date, create_time, modify_time) 
                         VALUES ({$gltid},{$gltdid_new},20,{$coa_inv},{$vol},'$kode_satuan',0,0,0,0,0,'GADJ BRG#".$kode_brg."(".$vol." $kode_satuan)',1,1,
    					 1 ,1,'$kode_brg',$kode_gk,'GADJ2','{$tgl_expire}','HD_ADM:{$tgl_hack}','$tgl_transaksi','$tgl_transaksi','$tgl_transaksi')";
          $ok = $base->dbQuery($sql);
      }
    
      //Insert Record Adjustment Pembalik
      if($ok)
      {
          $sql = "INSERT INTO gl_transdetail (gltid, gttid ,coaid ,credit,debet,credit_curr,debet_curr ,detailnote ,modify_id,create_id,gcid,
    					kode_brg ,kode_gk,reff_code,gttid_type,log_data,dccid,vol,trans_date, create_time, modify_time) 
                        VALUES ({$gltid},20,$coaadj,0,0,0,0,
    					'GADJ BRG#".$kode_brg."(".$vol." $kode_satuan)',1,1,1,'$kode_brg',$kode_gk,
    					'GADJ2',2,'HD_ADM:{$tgl_hack}',$dccid,$vol,'$tgl_transaksi','$tgl_transaksi','$tgl_transaksi')";
          $ok = $base->dbQuery($sql);
      }
      
    
      //Ganti link record pengeluaran barang sesuai dengan record adjustment baru
      //log_data nya dibedakan agar bisa difilter mana inputan user & mana hack data admin
      //Jika transaksi asli dari user log data hanya HD:
      //Ini agar penambahan & pengurangan stok(adjustment) dari admin bisa dihide dari aplikasi
      if($ok)
      {
          $sql = "UPDATE gl_transdetail SET reff_id=$gltdid_new, reff_date='{$tgl_expire}', log_data='HD:'||reff_id||':'||reff_date
                  WHERE kode_brg='$kode_brg' AND kode_gk=$kode_gk AND coaid={$coa_inv} AND vol <0 AND
                  kode_brg NOTNULL AND kode_satuan NOTNULL AND kode_gk NOTNULL AND reff_date NOTNULL AND vol NOTNULL";
          $ok = $base->dbQuery($sql);
      } 
    
      $gltid2 = $base->dbGetOne("SELECT nextval('gl_trans_gltid_seq')");
    
      //Insert Header adjustment Negatif
      if($ok)
      {
          $sql = "INSERT INTO gl_trans(gltid,gttid,description,modify_id,create_id,gcid,kode_gk,reff_code) 
                              VALUES($gltid2,20,'GADJ-HD:".$tgl_hack."',1,1,1,$kode_gk,'GADJ2')";
          $ok = $base->dbQuery($sql);
      }
      
      if($ok)
      {
          //Cari Record Inventory positif
          //===========================================================================================================
          $rs_stok = $base->dbQuery("SELECT SUM(a.vol*d.isikecil) as vol, a.kode_brg, a.gltdid, a.reff_date
                                     FROM gl_transdetail a
                                     INNER JOIN mst_barang b ON(a.kode_brg=b.kode_brg AND b.kode_brg='{$kode_brg}')
                                     INNER JOIN mst_kel_brg c ON(b.kel_brg=c.kel_brg AND a.coaid=c.coa_inv)
                                     INNER JOIN barang_satuan d ON(d.kode_brg='{$kode_brg}' AND a.kode_brg=d.kode_brg AND a.kode_satuan=d.kode_satuan)
                                     WHERE a.kode_brg='{$kode_brg}' AND a.kode_gk=$kode_gk AND a.vol >0 AND a.gltdid<>{$gltdid_new} AND
                                     a.kode_brg NOTNULL AND a.kode_satuan NOTNULL AND a.kode_gk NOTNULL AND a.reff_date NOTNULL AND a.vol NOTNULL
                                     GROUP BY a.gltdid, a.kode_brg, a.reff_date
                                     ORDER BY a.reff_date"); 
                                     
          $sql_insert  = "INSERT INTO gl_transdetail (gltid, gttid,coaid,vol,kode_satuan,credit,debet,credit_curr,debet_curr, detailnote, 
                                 modify_id, create_id, gcid, gttid_type, kode_brg, kode_gk,reff_code ,reff_date,log_data, reff_id)";
          $first_row = true;
          $vol_temp = 0; 
          $jum_row  =1;   
          while(!$rs_stok->EOF)
          {
              if($vol==0) break;
              
              $vol_temp = $vol - $rs_stok->fields['vol'];
              if($vol_temp <=0)
              {
                  if($first_row) $sql_insert .="VALUES";
                  $sql_insert .="(".$gltid2.",20,".$coa_inv.",".($vol*-1).",'{$kode_satuan}',0,0,0,0,'GADJ BRG#".$kode_brg."(".($vol*-1)." {$kode_satuan})',";
                  $sql_insert .=" 1,1,1,1,'{$kode_brg}',$kode_gk,'GADJ2','".$rs_stok->fields['reff_date']."','HD_ADM:{$tgl_hack}',".$rs_stok->fields['gltdid'].")";
                  break;
              }
              else
              {
                  if($first_row) $sql_insert .="VALUES";
                  $sql_insert .="(".$gltid2.",20,".$coa_inv.",".($rs_stok->fields['vol']*-1).",'{$kode_satuan}',0,0,0,0,'GADJ BRG#".$kode_brg."(".($rs_stok->fields['vol']*-1)." {$kode_satuan})',";
                  $sql_insert .=" 1,1,1,1,'{$kode_brg}',$kode_gk,'GADJ2','".$rs_stok->fields['reff_date']."','HD_ADM:{$tgl_hack}',".$rs_stok->fields['gltdid']."),";
                  
                  $vol = $vol - $rs_stok->fields['vol']; 
              }
              $first_row = false;
              $jum_row++;
              $rs_stok->moveNext();
          }
          
          if($vol > 0)
          $sql_insert = rtrim($sql_insert, "H,");
          
          if($ok)
             $ok = $base->dbQuery($sql_insert);
          
          if($ok)
          {
              //Insert Record Adjustment Pembalik
              $sql_insert2 = "INSERT INTO gl_transdetail (gltid, gttid ,coaid ,credit,debet,credit_curr,debet_curr ,detailnote ,modify_id,create_id,gcid,
        					         kode_brg ,kode_gk,reff_code,gttid_type,log_data,dccid,vol) 
                            VALUES ({$gltid},20,$coaadj,0,0,0,0,'GADJ BRG#".$kode_brg."(".($vol*-1)." $kode_satuan)',1,1,1,
                                     '$kode_brg',$kode_gk,'GADJ2',2,'HD_ADM:{$tgl_hack}',$dccid,$vol)";
             $ok = $base->dbQuery($sql_insert2);
          }
      }
      
    
      if($base->db->debug==true)
      {
          $base->db->rollbackTrans();
          die("DEBUG");
      }
      
      if($ok)
      {
          $base->db->commitTrans();
          echo"<b>KODE ITEM $kode_brg SUKSES :)</br>";
      }
      else
      {
          $base->db->rollbackTrans();
          echo"<b>KODE ITEM $kode_brg GAGAL :)</br>";
      }
          
  }/*}}}*/
  
  function sub_act_fix_all_stok($base)/*{{{*/
  {
      $s = str_replace("{", "array('", $this->get_var('item'));
      $s = str_replace("}", "')", $s);   
      $s = str_replace(",", "','", $s); 
      $s = "\$item = $s;";
      eval($s);
      
      $jum_item   = $this->get_var('jum_item');
      $from       = $this->get_var('from');
      $all        = $this->get_var('all');
      $kode_gk    = $this->get_var('kode_gk');
      $tgl_hack   = date('d-m-Y');
      $tgl_expire = '22/2/2013';
      
      if($kode_gk=='') die("Gudang Asalnya Belum dipilih Mas bro !");
      //var_dump($retval);
      $id=1;
      foreach ($item as $id=>$value)
      {   
          if(($id==$jum_item) AND ($all!='yes')) break;
          $id++; 
          
          $kode_brg   = $value;
          
          #$base->db->debug = true;
          $base->db->beginTrans();
          $base->db->Query($this->lock_sql);
          //Cari total pengeluaran stok (recoed negatif)
          //===========================================================================================================
          $vol = $base->dbGetOne("SELECT SUM(a.vol*d.isikecil) as vol 
                                  FROM gl_transdetail a
                                  INNER JOIN mst_barang b ON(a.kode_brg=b.kode_brg AND b.kode_brg='{$kode_brg}')
                                  INNER JOIN mst_kel_brg c ON(b.kel_brg=c.kel_brg AND a.coaid=c.coa_inv)
                                  INNER JOIN barang_satuan d ON(d.kode_brg='{$kode_brg}' AND a.kode_brg=d.kode_brg AND a.kode_satuan=d.kode_satuan)
                                  WHERE a.kode_brg='{$kode_brg}' AND a.kode_gk=$kode_gk AND a.vol <0 AND
                                  a.kode_brg NOTNULL AND a.kode_satuan NOTNULL AND a.kode_gk NOTNULL AND a.reff_date NOTNULL AND a.vol NOTNULL");
           $vol = $vol * -1;
           
          //cari coa inventory & coa adjustment
          $rs_coa = $base->dbQuery("SELECT a.coa_inv, a.coa_adjustment, b.kode_satuan FROM mst_kel_brg a, mst_barang b WHERE a.kel_brg=b.kel_brg AND b.kode_brg='{$kode_brg}'");
        
          $coa_inv     = $rs_coa->fields['coa_inv'];
          $coaadj      = $rs_coa->fields['coa_adjustment'];
          $kode_satuan = $rs_coa->fields['kode_satuan'];
          $dccid       = $base->dbGetOne("SELECT a.dccid FROM mst_otoritas_d a WHERE a.kode_otoritas_d=".$kode_gk);
    	  $dccid       = ($dccid=='')?"NULL":$dccid;
          
        
          $gltid = $base->dbGetOne("SELECT nextval('gl_trans_gltid_seq')");
        
          //Sett Tanggal transaksi
          $tgl_transaksi =$base->dbGetOne("SELECT min(create_time) FROM gl_trans");
        
          //Insert Header adjustment Positif
          $sql = "INSERT INTO gl_trans(gltid,gttid,description,modify_id,create_id,gcid,kode_gk,reff_code, create_time, modify_time, trans_date) 
                              VALUES($gltid,20,'GADJ-HD:".$tgl_hack."',1,1,1,$kode_gk,'GADJ2','{$tgl_transaksi}','{$tgl_transaksi}','{$tgl_transaksi}')";
          $ok = $base->dbQuery($sql);
        
          $gltdid_new = $base->dbGetOne("SELECT nextval('gl_transdetail_gltdid_seq')");
        
          //Insert Record Adjustment Inventory Positif
          if($ok)
          {
              $sql = "INSERT INTO gl_transdetail (gltid, gltdid, gttid,coaid,vol,kode_satuan,other_value,credit,debet,
        	  				 credit_curr,debet_curr ,detailnote ,modify_id,create_id,gcid ,gttid_type,kode_brg ,kode_gk ,
        					 reff_code ,reff_date,log_data,trans_date, create_time, modify_time) 
                             VALUES ({$gltid},{$gltdid_new},20,{$coa_inv},{$vol},'$kode_satuan',0,0,0,0,0,'GADJ BRG#".$kode_brg."(".$vol." $kode_satuan)',1,1,
        					 1 ,1,'$kode_brg',$kode_gk,'GADJ2','{$tgl_expire}','HD_ADM:{$tgl_hack}','$tgl_transaksi','$tgl_transaksi','$tgl_transaksi')";
              $ok = $base->dbQuery($sql);
          }
        
          //Insert Record Adjustment Pembalik
          if($ok)
          {
              $sql = "INSERT INTO gl_transdetail (gltid, gttid ,coaid ,credit,debet,credit_curr,debet_curr ,detailnote ,modify_id,create_id,gcid,
        					kode_brg ,kode_gk,reff_code,gttid_type,log_data,dccid,vol,trans_date, create_time, modify_time) 
                            VALUES ({$gltid},20,$coaadj,0,0,0,0,
        					'GADJ BRG#".$kode_brg."(".$vol." $kode_satuan)',1,1,1,'$kode_brg',$kode_gk,
        					'GADJ2',2,'HD_ADM:{$tgl_hack}',$dccid,$vol,'$tgl_transaksi','$tgl_transaksi','$tgl_transaksi')";
              $ok = $base->dbQuery($sql);
          }
          
        
          //Ganti link record pengeluaran barang sesuai dengan record adjustment baru
          //log_data nya dibedakan agar bisa difilter mana inputan user & mana hack data admin
          //Jika transaksi asli dari user log data hanya HD:
          //Ini agar penambahan & pengurangan stok(adjustment) dari admin bisa dihide dari aplikasi
          if($ok)
          {
              $sql = "UPDATE gl_transdetail SET reff_id=$gltdid_new, reff_date='{$tgl_expire}', log_data='HD:'||reff_id||':'||reff_date
                      WHERE kode_brg='$kode_brg' AND kode_gk=$kode_gk AND coaid={$coa_inv} AND vol <0 AND
                      kode_brg NOTNULL AND kode_satuan NOTNULL AND kode_gk NOTNULL AND reff_date NOTNULL AND vol NOTNULL";
              $ok = $base->dbQuery($sql);
          } 
        
          $gltid2 = $base->dbGetOne("SELECT nextval('gl_trans_gltid_seq')");
        
          //Insert Header adjustment Negatif
          if($ok)
          {
              $sql = "INSERT INTO gl_trans(gltid,gttid,description,modify_id,create_id,gcid,kode_gk,reff_code) 
                                  VALUES($gltid2,20,'GADJ-HD:".$tgl_hack."',1,1,1,$kode_gk,'GADJ2')";
              $ok = $base->dbQuery($sql);
          }
          
          if($ok)
          {
              //Cari Record Inventory positif
              //===========================================================================================================
              $rs_stok = $base->dbQuery("SELECT SUM(a.vol*d.isikecil) as vol, a.kode_brg, a.gltdid, a.reff_date
                                         FROM gl_transdetail a
                                         INNER JOIN mst_barang b ON(a.kode_brg=b.kode_brg AND b.kode_brg='{$kode_brg}')
                                         INNER JOIN mst_kel_brg c ON(b.kel_brg=c.kel_brg AND a.coaid=c.coa_inv)
                                         INNER JOIN barang_satuan d ON(d.kode_brg='{$kode_brg}' AND a.kode_brg=d.kode_brg AND a.kode_satuan=d.kode_satuan)
                                         WHERE a.kode_brg='{$kode_brg}' AND a.kode_gk=$kode_gk AND a.vol >0 AND a.gltdid<>{$gltdid_new} AND
                                         a.kode_brg NOTNULL AND a.kode_satuan NOTNULL AND a.kode_gk NOTNULL AND a.reff_date NOTNULL AND a.vol NOTNULL
                                         GROUP BY a.gltdid, a.kode_brg, a.reff_date
                                         ORDER BY a.reff_date"); 
                                         
              $sql_insert  = "INSERT INTO gl_transdetail (gltid, gttid,coaid,vol,kode_satuan,credit,debet,credit_curr,debet_curr, detailnote, 
                                     modify_id, create_id, gcid, gttid_type, kode_brg, kode_gk,reff_code ,reff_date,log_data, reff_id)";
              $first_row = true;
              $vol_temp = 0;    
              while(!$rs_stok->EOF)
              {
                  if($vol==0) break;
                  
                  $vol_temp = $vol - $rs_stok->fields['vol'];
                  if($vol_temp <=0)
                  {
                      if($first_row) $sql_insert .="VALUES";
                      $sql_insert .="(".$gltid2.",20,".$coa_inv.",".($vol*-1).",'{$kode_satuan}',0,0,0,0,'GADJ BRG#".$kode_brg."(".($vol*-1)." {$kode_satuan})',";
                      $sql_insert .=" 1,1,1,1,'{$kode_brg}',$kode_gk,'GADJ2','".$rs_stok->fields['reff_date']."','HD_ADM:{$tgl_hack}',".$rs_stok->fields['gltdid'].")";
                      break;
                  }
                  else
                  {
                      if($first_row) $sql_insert .="VALUES";
                      $sql_insert .="(".$gltid2.",20,".$coa_inv.",".($rs_stok->fields['vol']*-1).",'{$kode_satuan}',0,0,0,0,'GADJ BRG#".$kode_brg."(".($rs_stok->fields['vol']*-1)." {$kode_satuan})',";
                      $sql_insert .=" 1,1,1,1,'{$kode_brg}',$kode_gk,'GADJ2','".$rs_stok->fields['reff_date']."','HD_ADM:{$tgl_hack}',".$rs_stok->fields['gltdid']."),";
                      
                      $vol = $vol - $rs_stok->fields['vol']; 
                  }
                  $first_row = false;
                  $rs_stok->moveNext();
              }
              
              if($vol > 0)
                 $sql_insert = rtrim($sql_insert, ",");
              
              if($ok)
                 $ok = $base->dbQuery($sql_insert);
              
              if($ok)
              {
                  //Insert Record Adjustment Pembalik
                  $sql_insert2 = "INSERT INTO gl_transdetail (gltid, gttid ,coaid ,credit,debet,credit_curr,debet_curr ,detailnote ,modify_id,create_id,gcid,
            					         kode_brg ,kode_gk,reff_code,gttid_type,log_data,dccid,vol) 
                                VALUES ({$gltid},20,$coaadj,0,0,0,0,'GADJ BRG#".$kode_brg."(".($vol*-1)." $kode_satuan)',1,1,1,
                                         '$kode_brg',$kode_gk,'GADJ2',2,'HD_ADM:{$tgl_hack}',$dccid,$vol)";
                 $ok = $base->dbQuery($sql_insert2);
              }
          }
          
        
          if($base->db->debug==true)
          {
              $base->db->rollbackTrans();
              die("DEBUG");
          }
          
          if($ok)
          {
              $base->db->commitTrans();
              echo"<b>KODE ITEM $kode_brg SUKSES :)</br>";
          }
          else
          {
              $base->db->rollbackTrans();
              echo"<b>KODE ITEM $kode_brg GAGAL :(</b></br>";
          }
          
      } 
  
  }/*}}}*/
  
  function sub_stock_opname_summary($base)/*{{{*/
  {
		
//		 if($_SESSION['userdata']->pid==1) $base->db->debug = true;
    $tpl = $base->_get_tpl('list_stok_opname.html');
    
    $tpl->defineDynamicBlock(array('row'));
    
// if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
    
    $isdraft = $this->get_var('isdraft','t');
    
    $kode_gk = $this->get_var('kode_gk',-100);
    
    $jenis_brg = $this->get_var('jenis_brg','f');
    
    $kel_brg = $this->get_var('kel_brg');
    
    $mrpid = $this->get_var('mrpid');
    
    $halstok = $this->get_var('halstok',1);
    
    $rs_opname = $base->dbQuery("SELECT freeze_sdate, stid, total_item_farmasi, total_item_logistik FROM stock_take WHERE kode_gk=$kode_gk AND is_freeze='t'");
    
    if(!$rs_opname->EOF)
    {   
        
        if($isdraft=='t') //hitung yang sudah save draft
            
            $total_save = $base->dbGetOne('SELECT COUNT(kode_brg) FROM stock_take_detail WHERE stid='.$rs_opname->fields['stid']." AND is_save_take='t'");
        else //hitung yang sudah di save final
            
            $total_save = $base->dbGetOne('SELECT COUNT(kode_brg) FROM stock_take_detail WHERE stid='.$rs_opname->fields['stid']." AND is_save_take='t' AND is_save_adj='t'");
        
        $sisa_belum_save = ($jenis_brg=='f')?$rs_opname->fields['total_item_farmasi']:$rs_opname->fields['total_item_logidtik'];    
    }
    else
    {
        $total_save = $sisa_belum_save = 0; 
    }
    
    $sisa_belum_save = $sisa_belum_save - $total_save;
    
    $tgl_freeze = $rs_opname->fields['freeze_sdate'];
    
    $stid = $rs_opname->fields['stid'];//$this->get_var('stid');
    
    $mykode_brg = $this->get_var('mykode_brg');
    
    $mynama_brg = $this->get_var('mynama_brg');
    
    $tampil = $this->get_var('tampil');
    
    $view_data = $this->get_var('view_data');
    
    $rs_gudang = $base->dbquery("SELECT b.otoritas_d AS nama_ruang,b.kode_otoritas_d AS kode_ruang
                             	 FROM mst_otoritas_d b, stock_take c
                    		 	 WHERE b.kode_otoritas_d = c.kode_gk AND c.is_freeze = true
                    			 ORDER BY b.otoritas_d");
    
    $rs_rak = $base->dbQuery("SELECT * FROM (
				SELECT nama_rak, mrpid, 2 AS urutan
				FROM mst_rak_penyimpanan
				WHERE kode_gk=$kode_gk
				UNION ALL
				SELECT 'NON RAK','-1', 1 AS urutan
			) x
			ORDER BY x.urutan, CAST(NULLIF(regexp_replace(x.nama_rak, '[^0-9]', '', 'g'), '') AS numeric), x.nama_rak");
    
    $rs_kategori = $base->dbquery("SELECT kel_brg,kel_brg FROM mst_barang GROUP BY kel_brg ORDER BY kel_brg");
    

    $sql_ket = "SELECT keterangan FROM mst_keterangan_so UNION ALL
    			SELECT 'lain lain' as keterangan";
    $rk      = $base->dbQuery($sql_ket);


    $select_combo = "<select name='keterangan[]' id='keterangan[]' onChange='cek_nilai(this);'><option></option>";

   	if(!$rk->EOF)
   	{

   		while(!$rk->EOF)
   		{
	   		$select_combo .= "<option value='".$rk->fields['keterangan']."'>".$rk->fields['keterangan']."</option>";

	   		$rk->moveNext();
   		}
   	}
	
   	$select_combo .= "</select>";

		$rk->moveFirst();
		$select_combo1 = $rk->getMenu2('keterangan[]','tidak di tagihkan ke pasien',true,false,1,'id="keterangan[]"');
		$rk->moveFirst();
    $select_combo2 = $rk->getMenu2('keterangan[]','tidak di CIU kan',true,false,1,'id="keterangan[]"');
	  $rk->moveFirst();
    $select_combo3 = $rk->getMenu2('keterangan[]','Hilang',true,false,1,'id="keterangan[]"');


    $tpl->assign(array(
          'TITLES'      => ($isdraft=='t')?'Stock Opname Draft':'Stock Opname Final',
          'COMBO_KETERANGAN'=> $select_combo,
					'COMBO_tidak di tagihkan ke pasien' => $select_combo1,
					'COMBO_tidak di CIU kan' => $select_combo2,
				  'COMBO_Hilang' => $select_combo3,
          'SGUDANG'     => $rs_gudang->getMenu2('kode_gk',$kode_gk,true,false,1,'id="kode_gk"'),
          'VCB_RAK'     => $rs_rak->getMenu2('mrpid',$mrpid,true,false,1,'id="mrpid"'),
          'SKEL_BRG'    => $rs_kategori->getMenu2('kel_brg',$kel_brg,true,false,1,'id="kel_brg"'),
          'VHAL'        => $halstok,
          'VTGL_FREEZE' => $tgl_freeze,
          'SEL1'        => ($jenis_brg=='f')?'selected="selected"':'',
          'SEL2'        => ($jenis_brg=='t')?'selected="selected"':'',
          'SELECTED1'   => ($tampil=='1')?'selected="selected"':'',
          'SELECTED2'   => ($tampil=='2')?'selected="selected"':'',
          'SELECTED3'   => ($tampil=='3')?'selected="selected"':'',
          'SID'         => MYSID,
          'VSISA'       => $sisa_belum_save,
          'VTOTAL'      => ($jenis_brg=='f')?$rs_opname->fields['total_item_farmasi']:$rs_opname->fields['total_item_logistik'],
          'VMYKODE_BRG' => $mykode_brg,
          'VMYNAMA_BRG' => $mynama_brg,
          'VSTID'       => $stid,
          'VISDRAFT'    => $isdraft,
          'vstat_btn'   => ($isdraft=='t')?'Draft':'Final',
          'PREV'        => '',
          'NEXT'        => '',
    ));
 
    if($view_data=='yes')
    {
        $mypage = $halstok;
		$mypage = ($mypage==0)? 1 : $mypage;
		$myrowperhal = 30;
		
        if($mynama_brg!='' OR $mykode_brg!='')
        $start_row = 0;
        else
		$start_row = ($mypage - 1) * $myrowperhal;
        
        #$base->db->debug =true;
        
        //order by nama_brg akan sangat berat querynya jika datanya sudah byk
        $sql_order = " ORDER BY b.nama_brg"; // kita coba
        // $sql_order = " ORDER BY a.kode_brg";
        
        if($mykode_brg!='') {$add_sql = " AND a.kode_brg='$mykode_brg'"; $add_sql2 = " AND b.kode_brg='$mykode_brg'"; $sql_order="";}
        
        if($mynama_brg!='') {$add_sql2 .=" AND lower(b.nama_brg) LIKE '%".strtolower($mynama_brg)."%'"; $sql_order="";}
        
        if($kel_brg!='') {$add_sql2 .=" AND b.kel_brg='$kel_brg'";}
        
        if($isdraft=='f') {$add_sql3 =" AND b.is_save_take='t'";}
        
        if($tampil=='2' AND $isdraft=='t') {$add_sql3 .=" AND b.is_save_take ISNULL";}
        
        if($tampil=='3' AND $isdraft=='t') {$add_sql3 .=" AND b.is_save_take='t'";}
        
        if($tampil=='3' AND $isdraft=='f') {$add_sql3 .=" AND b.is_save_adj='t'";}
        
        if($tampil=='2' AND $isdraft=='f') {$add_sql3 .=" AND b.is_save_adj='f'";}
        $addmrp='';

				// if ($mrpid=='-1')
				if ($mrpid=='-1' || $mrpid=='')
				{
					$add_join = " LEFT JOIN mst_setup_minimal c ON (c.kode_brg=a.kode_brg AND c.kode_gk=$kode_gk)";
					$add_join .= " LEFT JOIN mst_rak_penyimpanan d ON (d.mrpid=c.mrpid)";
					if ($mrpid=='-1') $add_sql3 .=" AND  COALESCE(c.mrpid,0) = 0";
					$addmrp = " ,c.mrpid, COALESCE(d.nama_rak, 'Non Rak') AS nama_rak";
				}
      	else if($mrpid!='')
        {
					$add_join = " INNER JOIN mst_setup_minimal c ON (c.kode_brg=a.kode_brg AND c.kode_gk=$kode_gk AND c.mrpid=$mrpid)";
					$add_join .= " LEFT JOIN mst_rak_penyimpanan d ON (d.mrpid=c.mrpid)";
					$addmrp = " ,c.mrpid, COALESCE(d.nama_rak, 'Non Rak') AS nama_rak";
				}

        $sql = "SELECT a.*, b.nama_brg, b.kode_satuan, b.sisa_stock AS stok_sistem_final, b.real_stock, b.selisih,
        			b.movement_adj AS pergerakan_final, b.adj_stock, b.keterangan, b.is_save_take, b.is_save_adj,
        			COALESCE(b.stidd, -1) AS stidd, b.mbid, b.harga_dasar AS hna
        			$addmrp
        		FROM (
        			SELECT a.kode_brg, a.kode_gk, SUM(CASE WHEN a.trans_date <= '$tgl_freeze' THEN (a.vol * b.isikecil) ELSE 0 END) AS stok_sistem,
        				SUM(CASE WHEN a.trans_date > '$tgl_freeze' THEN (a.vol * b.isikecil) ELSE 0 END) AS pergerakan, MAX(a.reff_date) AS exp_date
        			FROM gl_transdetail a
					INNER JOIN barang_satuan b ON b.kode_brg = a.kode_brg AND b.kode_satuan = a.kode_satuan
					INNER JOIN mst_barang c ON c.kode_brg = a.kode_brg
					INNER JOIN mst_kel_brg d ON d.kel_brg = c.kel_brg AND d.coa_inv = a.coaid
					WHERE a.kode_brg NOTNULL AND a.kode_satuan NOTNULL AND a.vol NOTNULL AND a.reff_date NOTNULL AND a.kode_gk NOTNULL
						AND a.kode_gk = $kode_gk $add_sql
					GROUP BY a.kode_brg, a.kode_gk
				) a
				INNER JOIN (
					SELECT b.kode_brg, b.nama_brg, b.kode_satuan, b.kel_brg, d.sisa_stock, d.real_stock, d.selisih,
						d.movement_adj, d.adj_stock, d.keterangan, d.is_save_take, d.is_save_adj, COALESCE(d.stidd, -1) AS stidd,
						b.mbid, b.harga_dasar
					FROM mst_barang b
					INNER JOIN mst_kel_brg c ON c.kel_brg = b.kel_brg AND c.is_fixed_asset = 'f'
					LEFT JOIN stock_take_detail d ON b.kode_brg = d.kode_brg AND d.stid = {$rs_opname->fields['stid']}
					WHERE b.kode_brg <> 'OBT00000' AND b.is_logistik = '$jenis_brg' AND b.is_aktif = 't' $add_sql2
				) b ON b.kode_brg = a.kode_brg
				$add_join
				WHERE 1 = 1 $add_sql3
				$sql_order
				LIMIT $myrowperhal OFFSET ".$start_row;
        $rs = $base->dbQuery($sql);

		// if($_SESSION['userdata']->pid == 1) $this->myprint_r($sql);
		
        $add_link .= "?mod=".$this->Q['mod'];
		$add_link .= "&cmd=".$this->Q['cmd'];
		$add_link .="&kode_gk=".$kode_gk."&isdraft=".$isdraft."&stid=".$stid."&mykode_brg=".$mykode_brg."&tampil=".$istampil."&jenis_brg=".$jenis_brg."&mrpid=".$mrpid;
		$add_link .="&kel_brg=".$kel_brg."&view_data=yes&tampil=".$tampil."&halstok=".$halstok."&mynama_brg=".$mynama_brg;
		$linkprev = $add_link."&halstok=".($mypage - 1);
		if($mypage == 1)	
			$prev = "Previous";
		else			
			$prev = "<a href=".$linkprev.">Previous</a>";
		
		$linknext = $add_link."&halstok=".($mypage + 1);
		$next = "<a href=".$linknext.">Next</a>";
		
		//echo $linkprev.'<br>'.$linknext;
		
		$tpl->assign('PREV',$prev);
		$tpl->assign('NEXT',$next);
        
        if($rs->EOF) $tpl->assign('row','');
        while(!$rs->EOF)
        {   
            
            $pergerakan = ($rs->fields['is_save_adj']=='t')?$rs->fields['pergerakan_final']:$rs->fields['pergerakan'];
            
            $stok_sistem = ($rs->fields['is_save_adj']=='t')?$rs->fields['stok_sistem_final']:$rs->fields['stok_sistem'];
            
            if($rs->fields['stidd']=='-1') 
            $stok_akhir ='';
            else
            $stok_akhir = round($stok_sistem,4) + round($pergerakan,4) + round($rs->fields['adj_stock'],4);
              
            $tpl->assignDynamic('row',array(
                'vkode_brg'     => $rs->fields['kode_brg'],
                'vnama_brg'     => addslashes($rs->fields['nama_brg']),
                'vkode_satuan'  => $rs->fields['kode_satuan'],
                'vexp_date'     => $rs->fields['exp_date'],
                'vstok_sistem'  => round($stok_sistem,4)*1,
                'vstok_fisik'   => $rs->fields['real_stock'],
                'vpergerakan'   => $pergerakan,
                'vselisih'      => $rs->fields['selisih'],
                'vadjustment'   => $rs->fields['adj_stock'],
                'vstok_akhir'   => $stok_akhir,
                'vis_save_take' => $rs->fields['is_save_take'],
                'vis_save_adj'  => $rs->fields['is_save_adj'],
                'vketerangan'   => $rs->fields['keterangan'],
                'vmbid'         => $rs->fields['mbid'],
                'vstidd'        => $rs->fields['stidd'],
                'vhna'        	=> $rs->fields['hna'],
                'vnama_rak'     => $rs->fields['nama_rak'],
            ));
            
            $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }
    }
    else
    {
        $tpl->assign(array(
              'row'     => '',
              'VSISA'   => '0',
              'VTOTAL'  => '0'
        ));
    
    }
    $this->tpl = $tpl;
  }/*}}}*/
 
 function sub_get_total_barang_gudang($base)/*{{{*/
 {
    $kode_gk = $this->get_var('kode_gk',-100);
    $jenis_brg = $this->get_var('jenis_brg','f');
    $isdraft = $this->get_var('isdraft','f');
    #$base->db->debug =true;
    $data = array();
    $rs_total = 0;
    
    $rs_opname = $base->dbQuery("SELECT MAX(a.freeze_sdate) AS freeze_sdate, a.stid, COUNT(b.kode_brg) AS telah_diinput, 
                                        MAX(a.total_item_farmasi) AS total_item_farmasi, MAX(a.total_item_logistik) AS total_item_logistik
                                 FROM stock_take a
                                 LEFT JOIN 
                                    (SELECT b.stid, b.kode_brg FROM stock_take_detail b, mst_barang c WHERE b.kode_brg=c.kode_brg AND c.is_logistik='$jenis_brg') b ON(a.stid=b.stid)
                                 WHERE a.kode_gk=$kode_gk AND a.is_freeze='t'
                                 GROUP BY a.stid");
                             
    if($jenis_brg=='f') $rs_total = $rs_opname->fields['total_item_farmasi'];
    
    if($jenis_brg=='t') $rs_total = $rs_opname->fields['total_item_logistik']; 
    /*
    if($kode_gk!=-100 AND $rs_total=='0')
    {
        $rs_total = $base->dbGetOne("SELECT COUNT(DISTINCT b.kode_brg) FROM gl_transdetail a, mst_barang b 
                                 WHERE a.kode_gk=$kode_gk AND a.kode_brg=b.kode_brg AND a.kode_satuan NOTNULL AND a.reff_date NOTNULL AND a.vol >0 AND  b.is_aktif='t' AND b.is_logistik='$jenis_brg'");
        
        $tgl_count_total = $base->dbGetOne("SELECT MAX(create_time) FROM mst_barang_temp");
        
        $tgl_count_total = ($tgl_count_total=='')?'now()':$tgl_count_total;
        
        $rs_total = $base->dbGetOne("SELECT COUNT(DISTINCT kode_brg) FROM
                                    (
                                        SELECT a.kode_brg
                                        FROM gl_transdetail a, mst_barang b
                                        WHERE a.kode_gk=$kode_gk AND a.kode_brg=b.kode_brg AND a.kode_satuan NOTNULL 
                                        AND a.reff_date NOTNULL AND a.vol >0 AND  b.is_aktif='t' AND b.is_logistik='$jenis_brg' 
                                        AND DATE(a.trans_date) > DATE('$tgl_count_total')
                                        GROUP BY a.kode_brg
                                        UNION 
                                        SELECT a.kode_brg FROM mst_barang_temp a WHERE a.kode_gk=$kode_gk AND a.is_logistik='$jenis_brg'
                                    ) aa");
        //Biar tidak berat pada saat load cari total item simpan hasil pencarian difields total_item_farmasi & total_item_logistik    
        if($jenis_brg=='t') $rs = $base->dbQuery("UPDATE stock_take SET total_item_logistik=".$rs_total." WHERE kode_gk=$kode_gk AND is_freeze='t'");
        
        if($jenis_brg=='f') $rs = $base->dbQuery("UPDATE stock_take SET total_item_farmasi=".$rs_total." WHERE kode_gk=$kode_gk AND is_freeze='t'");
    }
    */
    $data[0] = $rs_total;
    $data[1] = $rs_opname->fields['freeze_sdate'];
    $data[2] = $rs_opname->fields['stid'];
    $data[3] = $rs_total - $rs_opname->fields['telah_diinput'];
    
    $data = json_encode($data); 
    die($data);
 }/*}}}*/
 
 function sub_get_item($base)/*{{{*/
 {
    $mbid 	     = $this->get_var('mbid');
	$kode_gk	 = $this->get_var('kode_gk');
    $stid        = $this->get_var('stid',-100);
    $jenis_brg   = $this->get_var('jenis_brg','f');
    
    $rs = $base->dbQuery("SELECT a.mbid, a.kode_brg, a.kode_satuan, a.nama_brg, real_stock AS stok_fisik, 
														COALESCE(keterangan,'') AS keterangan, COALESCE(b.stidd,-1) AS stidd,
														b.is_save_take, b.is_save_adj, b.selisih, b.real_stock AS stok_fisik, sisa_stock AS stok_sistem, 
														adj_stock AS adjustment, movement_adj AS pergerakan, a.harga_dasar
														, e.mrpid, e.nama_rak
                          FROM mst_barang a
                          LEFT JOIN stock_take_detail b ON(a.kode_brg=b.kode_brg AND b.stid=$stid)
                          LEFT JOIN stock_take c ON(c.stid=b.stid AND c.stid=$stid AND c.kode_gk=$kode_gk)
													LEFT JOIN mst_setup_minimal d ON (a.kode_brg=d.kode_brg AND d.kode_gk=c.kode_gk)
													LEFT JOIN mst_rak_penyimpanan e ON (e.mprid=d.mrpid)
                          WHERE a.mbid=$mbid LiMIT 1");
    
    $cek_barang_gudang = $base->dbGetOne("SELECT kode_brg FROM gl_transdetail WHERE kode_brg='".$rs->fields['kode_brg']."' AND kode_gk=".$kode_gk);
    
    $dtJSON = array();
    if($rs->EOF)
    {
        $dtJSON[] = array('status'=>'0');
    }
    else
    {   
        if($cek_barang_gudang=='')
        {
            $dtJSON[] = array('status'=>'0');
        }
        else
        {
            $dtJSON[] = array('status'=>'1');
        
            $dtJSON[] = $rs->fields;    
        }
        
        
    }
        
    die(json_encode($dtJSON));
 }/*}}}*/
 
 function sub_get_stok($base)/*{{{*/
 {
    $kode_brg 	 = $this->get_var('kode_brg');
	$kode_gk	 = $this->get_var('kode_gk');
    $tgl_freeze  = $this->get_var('tgl_freeze');
	
    $data = array();
    
    $rs = $base->dbQuery("SELECT SUM(CASE WHEN a.trans_date<='$tgl_freeze' THEN a.vol*b.isikecil ELSE 0 END) AS stok, 
                                 SUM(CASE WHEN a.trans_date>'$tgl_freeze' THEN a.vol*b.isikecil ELSE 0 END) AS pergerakan,
                                 MAX(a.reff_date) as exp_date
                           FROM gl_transdetail a, barang_satuan b
                           WHERE a.kode_brg=b.kode_brg AND a.kode_satuan=b.kode_satuan AND a.kode_brg='$kode_brg' 
                        	   AND a.kode_gk=$kode_gk AND a.vol NOTNULL AND a.reff_date NOTNULL
                         ");
    
    $data[0] = round($rs->fields['stok'],4)*1;
    
    $data[1] = round($rs->fields['pergerakan'],4)*1;
    
    $data[2] = $rs->fields['exp_date'];
    
    $data = json_encode($data);
    
    die($data);
 } /*}}}*/ 

 function sub_act_stock_opname_summary_old($base)/*{{{*/
 {
    $stid           = $this->get_var('stid');
    $isdraft        = $this->get_var('isdraft_d','t');
    $kode_gk        = $this->get_var('kode_gk_d');
    $from           = $this->get_var('from');
    $halstok        = $this->get_var('halstok_d');
    $jenis_brg      = $this->get_var('jenis_brg_d');
    $mynama_brg     = $this->get_var('mynama_brg_d');
    $mykode_brg     = $this->get_var('mykode_brg_d');
    $mrpid          = $this->get_var('mrpid_d');
    $tampil         = $this->get_var('tampil_d');
    $kel_brg        = $this->get_var('kel_brg_d');
    $kode_brg       = $this->get_var('kode_brg');
    $nama_brg       = $this->get_var('nama_brg');
    $kode_satuan    = $this->get_var('kode_satuan');
    $exp_date       = $this->get_var('exp_date');
    $stok_fisik     = $this->get_var('stok_fisik');
    $stok_sistem    = $this->get_var('stok_sistem');
    $selisih        = $this->get_var('selisih');
    $pergerakan     = $this->get_var('pergerakan');
    $adjustment     = $this->get_var('adjustment');
    $stok_akhir     = $this->get_var('stok_akhir');
    $keterangan     = $this->get_var('keterangan');
    $stidd          = $this->get_var('stidd');
    $iduser         = $_SESSION['userdata']->pid;
    $dtJSON         = array();
    
    $data_gudang = $base->dbQuery("SELECT a.dccid, a.otoritas_d AS nama_gudang FROM mst_otoritas_d a WHERE a.kode_otoritas_d=".$kode_gk." LIMIT 1");
            
    $dccid = ($data_gudang->fields['dccid']=='')?'null':$data_gudang->fields['dccid'];
    
    $nama_gudang = $data_gudang->fields['nama_gudang'];
    
# if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
    
    $base->db->beginTrans();
    $base->db->Query($this->lock_sql); //Biar konsisten tidak double input pada saat save draft pun sudah dilock
    $ok = true;
    
    //-----------------------------
    //Jika save final & save per page, maka tampung perhitungan wac dalam table temporary biar ga berat
    if($isdraft=='f' AND $from!='one_row')
    {
        $base->dbQuery("CREATE TEMP TABLE temp_barang ( kode_brg VARCHAR(80) ) ON COMMIT DELETE ROWS;");   
        #$base->dbquery("set work_mem to '400MB'");
        foreach($kode_brg as $id=>$value)
        {
            $base->dbQuery("INSERT INTO temp_barang VALUES('".$value."')");
        }
        
        $rs_avg = $base->dbQuery("SELECT c.kode_brg,
                                        CASE WHEN round(sum(a.vol*b.isikecil)::NUMERIC,4) <> 0 THEN 
                                        SUM(CASE WHEN a.debet>0 THEN a.debet ELSE (-1 * a.credit) END) / SUM(a.vol*b.isikecil) ELSE  0 END AS wac
                                  FROM gl_transdetail a,barang_satuan b, temp_barang c
                                  WHERE a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL
                                        AND a.kode_satuan IS NOT NULL AND a.reff_date IS NOT NULL
                                        AND a.kode_brg=c.kode_brg AND a.kode_brg=b.kode_brg AND a.kode_satuan=b.kode_satuan 
                                        AND COALESCE((a.vol*b.isikecil),0) <> 0
                                  GROUP BY c.kode_brg
                                  HAVING SUM(a.vol*b.isikecil)<>0");
        
        $data = array();
    
        while(!$rs_avg->EOF)
        {
            $data[$rs_avg->fields['kode_brg']] = $rs_avg->fields['wac'];
            
            $rs_avg->movenext();
        }
        
    }
    
    //------------------------------
    foreach($kode_brg as $id=>$value)
    {
        if(!$ok) break;
        
        if($exp_date[$id]=='null' OR $exp_date[$id]=='') $exp_date[$id] = Date('d-m-Y', strtotime("+365 days"));
        
        if($stidd[$id]=='-1')
        {
            //Cek ulang jika ternyata sudah ada inputan sebelumnya (save bersamaan)
            $stidd_new = $base->dbQuery("SELECT stidd, is_save_adj FROM stock_take_detail WHERE stid=$stid AND kode_brg='".$kode_brg[$id]."'");
            
            if($stidd_new->fields['stidd']=='')
            {
                if($ok)
                $ok = $base->dbQuery("INSERT INTO stock_take_detail
                                            (stid,kode_brg,kode_satuan, exp_date, sisa_stock,real_stock,selisih,movement_adj,adj_stock,gltid,is_save_take,keterangan,pid_draft) 
        							  VALUES(".$stid.",'".($kode_brg[$id])."','".$kode_satuan[$id]."','".$exp_date[$id]."',".$stok_sistem[$id]." ,".$stok_fisik[$id].", ".$selisih[$id].", 
        							         ".$pergerakan[$id].",".$adjustment[$id].",NULL,true,'".$keterangan[$id]."',$iduser)");
                $stidd[$id] = $base->dbGetOne("SELECT currval('stock_take_detail_stidd_seq')");    
              
            }
            else
            {
                //Jika sudah save final maka abaikan proses insert/update
                if($stidd_new->fields['is_save_adj']=='t') continue; 
                
                if($ok)
                $ok = $base->dbQuery("UPDATE stock_take_detail SET
                                             sisa_stock=".$stok_sistem[$id].",
                                             real_stock=".$stok_fisik[$id].",
                                             selisih=".$selisih[$id].",
                                             movement_adj=".$pergerakan[$id].",
                                             adj_stock=".$adjustment[$id].",
                                             keterangan='".$keterangan[$id]."',
                                             pid_draft=".$iduser.",
                                             modify_time='now()'
                                     WHERE stidd=".$stidd_new->fields['stidd']);
                                     
                 $stidd[$id] = $stidd_new->fields['stidd'];     
            }
            
        }
        else
        {
            //Cek ulang sudah save final kah ? Kalau sudah abaikan proses update/insert, jangan pernah percaya status dari html. Menyesatkan :D
            $is_save_adj = $base->dbGetOne("SELECT is_save_adj FROM stock_take_detail WHERE stidd=".$stidd[$id]);
            
            if($is_save_adj=='t') continue;
            
            if($ok)
            $ok = $base->dbQuery("UPDATE stock_take_detail SET
                                         sisa_stock=".$stok_sistem[$id].",
                                         real_stock=".$stok_fisik[$id].",
                                         selisih=".$selisih[$id].",
                                         movement_adj=".$pergerakan[$id].",
                                         adj_stock=".$adjustment[$id].",
                                         keterangan='".$keterangan[$id]."',
                                         pid_draft=".$iduser.",
                                         modify_time='now()'
                                 WHERE stidd=".$stidd[$id]);
        }
        
        if($from=='one_row')
        {
            $return_stidd = $stidd[$id];
        }
            
        //jika save final maka create jurnal
        if($isdraft=='f')
        {
            if($from=='one_row')
            $wac=$base->dbGetOne("SELECT get_avg_value_new('".$kode_brg[$id]."','".$kode_satuan[$id]."')");
	        else
            $wac=$data[$kode_brg[$id]];
            
			$wac=($wac=='')?0:$wac;
            #var_dump($wac,$kode_brg[$id],$kode_satuan[$id]);
            //Jika wac belum ada atau nol, maka gunakan harga beli dari master barang
			if ($wac==0) {$wac=$base->dbGetOne("select harga_beli from mst_barang where kode_brg='".$kode_brg[$id]."'");}
            
            if($wac==0 OR $wac=='')
            {
                $base->db->rollbackTrans();
                
                if($from=='one_row')
                {   
                    $dtJSON[0] = array('status'=>'2'); // Messages : wac belum disetting 
        
                    die($dtJSON);
                }
                else
                {
                    $ok = false;
                    die("<script language='javascript'>
                                alert('WAC / Harga beli barang ".addslashes($nama_brg[$id])." tidak tersedia. \\nSetting master harga beli terlebih dahulu !');
                                window.location.replace('?mod=farmasi_revaluation&cmd=stock_opname_summary&kode_gk=$kode_gk&halstok=$halstok&jenis_brg=$jenis_brg&view_data=yes&mykode_brg=$mykode_brg&mrpid=$mrpid&tampil=$tampil&kel_brg=$kel_brg&mynama_brg=$mynama_brg&isdraft=$isdraft');         
                            </script>");
                }
                
                break;
            }
            
            //jika tidak ada adjustment (stok adjustment nol) maka hanya update status saja & abaikan query stock
            if($adjustment[$id]==0) 
            {
                if($ok)
                $ok = $base->dbQuery("UPDATE stock_take_detail SET is_save_adj='t', pid_adj=$iduser, hargaratarata=$wac, adj_date='now()' WHERE stidd=".$stidd[$id]);
                
                continue;    
            }
            
            $master_coa = $base->dbQuery("SELECT coa_inv, coa_adjustment FROM mst_barang a, mst_kel_brg b WHERE a.kel_brg=b.kel_brg AND a.kode_brg='".$kode_brg[$id]."' LIMIT 1");
            
            $coainv = $master_coa->fields['coa_inv'];
            
            $coa_adjustment = $master_coa->fields['coa_adjustment'];
            
            $gltid =  $base->dbGetOne("SELECT nextval('gl_trans_gltid_seq')");
            
            if($ok)
                $ok=$base->dbQuery("INSERT INTO gl_trans(gltid,gttid,description,modify_id,create_id,gcid,kode_gk,reff_code)
                                    VALUES($gltid,53,'STOCK OPNAME',$iduser,$iduser,1,".$kode_gk.",'GSO')");
                                                  
            //jika adjustment plus maka abaikan pengecekan stok
            if($adjustment[$id] > 0)
            {
                $credit = 0;
                $debet = $wac * $adjustment[$id];
                
                if($ok)
                $ok = $base->dbQuery("INSERT INTO gl_transdetail (gltid, gttid ,coaid,vol,kode_satuan,other_value,credit,debet,credit_curr,debet_curr,detailnote ,modify_id,create_id,gcid ,gttid_type,kode_brg
    										,kode_gk,reff_code ,reff_date,log_data,other_id) 
                                      VALUES ($gltid,53,$coainv,".$adjustment[$id].",'".$kode_satuan[$id]."',0,$credit,$debet,$credit,$debet
    										,'GADJ BRG#".$kode_brg[$id]." ".addslashes($nama_brg[$id])." ".$keterangan[$id]."(".$adjustment[$id]." ".$kode_satuan[$id].")',$iduser,$iduser,1 ,1,'".trim($kode_brg[$id])."',".$kode_gk."
    										,'GADJ2','".$exp_date[$id]."','ADJ STOCK OPNAME ".$keterangan[$id]."',".$stidd[$id].")");
               
               if($ok)
               {
                    $credit = $wac * $adjustment[$id];
                    $debet = 0;
                    
                    $ok = $base->dbQuery("INSERT INTO gl_transdetail (gltid, gttid ,coaid ,credit,debet,credit_curr,debet_curr,detailnote ,modify_id,create_id,gcid ,kode_brg ,kode_gk,reff_code,gttid_type,log_data,other_id,vol, dccid)
							VALUES ($gltid,53,$coa_adjustment,$credit,$debet,$credit,$debet,'GADJ BRG#".$kode_brg[$id]." ".addslashes($nama_brg[$id])." ".$keterangan[$id]."(".$adjustment[$id]." ".$kode_satuan[$id].") ".$keterangan[$id]."'
							,$iduser,$iduser,1,'".trim($kode_brg[$id])."',".$kode_gk.",'GADJ2',2,'ADJ STOCK OPNAME ".$keterangan[$id]."',".$stidd[$id].",".$adjustment[$id].",$dccid)");
                   
               }
            } //end adjustment positif
            else
            {
                //Insert untuk adjustment negatif
                
                $rs = $base->dbQuery("SELECT (CASE WHEN a.vol<0 THEN a.reff_id ELSE a.gltdid END) AS stock_id
        					              ,SUM(a.vol*b.isikecil) AS volume_sisa, a.reff_date 
                                     FROM gl_transdetail a , barang_satuan b
        							 WHERE a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL 
        								   AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL AND a.kode_brg=b.kode_brg AND a.kode_satuan=b.kode_satuan
        								   AND kode_gk=".$kode_gk." and a.kode_brg='".$kode_brg[$id]."'
        							 GROUP BY a.kode_brg,(CASE WHEN a.vol<0 THEN a.reff_id ELSE a.gltdid END), a.reff_date
                                     HAVING  SUM(a.vol * b.isikecil) > 0.00001
        							 ORDER BY reff_date");
                
                if($rs->EOF)
                {
                    $base->db->rollbackTrans();
                    $ok = false;
                    echo "<script language='javascript'>
                             window.alert('Barang ".$nama_brg[$id]." tidak ditemukan di gudang ".$nama_gudang.". \\nAdjustment negatif ditolak !'); 
                             window.location.replace('?mod=farmasi_revaluation&cmd=stock_opname_summary&kode_gk=$kode_gk&halstok=$halstok&jenis_brg=$jenis_brg&view_data=yes&mykode_brg=$mykode_brg&mrpid=$mrpid&tampil=$tampil&kel_brg=$kel_brg&mynama_brg=$mynama_brg&isdraft=$isdraft');        
                          </script>";
                    break;
                }
                
                $qty_adjustment = $adjustment[$id]*-1;
                
                while(!$rs->EOF)
                {   
                    if(!$ok) break;
                    
                    //Jika volume adjustment telah nol maka hentikan looping
                    if($qty_adjustment <= 0)
					{
						break;
					}
					
                    $temp = $qty_adjustment;
					$qty_adjustment = $qty_adjustment - $rs->fields['volume_sisa'];
					
					if ($qty_adjustment<=0)
					{
						$vol = $temp;
					}           
					else
					{
						$vol = $rs->fields['volume_sisa'];
					}
                    
                    $credit = $wac * $vol;
                    $debet = 0;
                    
                    if($ok)
                    $ok = $base->dbQuery("INSERT INTO gl_transdetail (gltid, gttid ,coaid,vol,kode_satuan,other_value,credit,debet,credit_curr,debet_curr,detailnote ,modify_id,create_id,gcid ,gttid_type,kode_brg
        										,kode_gk,reff_code ,reff_date,log_data,other_id, reff_id) 
                                          VALUES ($gltid,53,$coainv,".($vol*-1).",'".$kode_satuan[$id]."',0,$credit,$debet,$credit,$debet
        										,'GADJ BRG#".$kode_brg[$id]." ".addslashes($nama_brg[$id])." ".$keterangan[$id]."(".($vol*-1)." ".$kode_satuan[$id].")',$iduser,$iduser,1 ,1,'".trim($kode_brg[$id])."',".$kode_gk."
        										,'GADJ2','".$rs->fields['reff_date']."','ADJ STOCK OPNAME ".$keterangan[$id]."',".$stidd[$id].",".$rs->fields['stock_id'].")");
                   
                   if($ok)
                   {
                        $credit = 0;
                        $debet = $wac * $vol;
                        
                        $ok = $base->dbQuery("INSERT INTO gl_transdetail (gltid, gttid ,coaid ,credit,debet,credit_curr,debet_curr,detailnote ,modify_id,create_id,gcid ,kode_brg ,kode_gk,reff_code,gttid_type,log_data,other_id,vol, dccid)
    							VALUES ($gltid,53,$coa_adjustment,$credit,$debet,$credit,$debet,'GADJ BRG#".$kode_brg[$id]." ".addslashes($nama_brg[$id])." ".$keterangan[$id]."(".($vol*-1)." ".$kode_satuan[$id].") ".$keterangan[$id]."'
    							,$iduser,$iduser,1,'".trim($kode_brg[$id])."',".$kode_gk.",'GADJ2',2,'ADJ STOCK OPNAME ".$keterangan[$id]."',".$stidd[$id].",".($vol*-1).",$dccid)");
                       
                   }
                    
                    $rs->movenext();
                } //end while looping sisa stok 
                
                //jika setelah sisa stok disistem dikurang-kurangi, ternyata nilai yang diadjusment minus masih ada, yah apa boleh buat nak, batalin aja transaksinya
                if($qty_adjustment > 0 )
                {
                    $base->db->rollbackTrans();
                    $ok = false;
                    
                    if($from=='one_row')
                    {   
                        $dtJSON[] = array('status'=>'3'); // Messages : gagal 
                    
                        die($dtJSON);
                    }
                    else
                    {
                        echo "<script language='javascript'>
                                 window.alert('Terjadi pergerakan barang ".$nama_brg[$id]." menyebabkan stok akhir negatif !'); 
                                 window.location.replace('?mod=farmasi_revaluation&cmd=stock_opname_summary&kode_gk=$kode_gk&halstok=$halstok&jenis_brg=$jenis_brg&view_data=yes&mykode_brg=$mykode_brg&mrpid=$mrpid&tampil=$tampil&kel_brg=$kel_brg&mynama_brg=$mynama_brg&isdraft=$isdraft');        
                              </script>";
                    }
                    
                    break;
                }
                
            } // end Adjustment Minus
            
            if($ok)
            $ok = $base->dbQuery("UPDATE gl_trans SET is_posted='t' WHERE gltid=".$gltid);
            
            if($ok)
            $ok = $base->dbQuery("UPDATE stock_take_detail SET is_save_adj='t', pid_adj=$iduser, gltid=$gltid, hargaratarata=$wac, adj_date='now()' WHERE stidd=".$stidd[$id]);
            
        }//end save final
    } //end foreach looping list item
    
    if($base->db->debug)
    {
        $base->db->rollbackTrans();
        
        die("DEBUGCX");
    }
    #$ok = false;
    #$base->dbquery("set work_mem to DEFAULT");
    if($ok){
        
        $base->db->commitTrans();
        #$base->db->rollbackTrans();
        
        if($from=='one_row')
        {   
            $dtJSON[] = array('status'=>'1'); // Messages : sukses 
            $dtJSON[] = array('stidd' => $return_stidd);
            die(json_encode($dtJSON));
        }
        else
        {
            echo "<script language='javascript'>
                        window.alert('Data telah disimpan !');
                        window.location.replace('?mod=farmasi_revaluation&cmd=stock_opname_summary&kode_gk=$kode_gk&halstok=$halstok&jenis_brg=$jenis_brg&view_data=yes&mykode_brg=$mykode_brg&mrpid=$mrpid&tampil=$tampil&isdraft=$isdraft&kel_brg=$kel_brg&mynama_brg=$mynama_brg');         
                    </script>";
        }
    }
    else
    {
        
        $base->db->rollbackTrans();
        
        if($from=='one_row')
        {   
            $dtJSON[] = array('status'=>'0'); // Messages : gagal 
        
            die($dtJSON);
        }
        else
        {
            $this->P['redirect_from'] = 'save_action';
            echo "<script language='javascript'>
                        window.alert('Data gagal disimpan !'); 
                        window.location.replace('?mod=farmasi_revaluation&cmd=stock_opname_summary&kode_gk=$kode_gk&halstok=$halstok&jenis_brg=$jenis_brg&view_data=yes&mykode_brg=$mykode_brg&mrpid=$mrpid&tampil=$tampil&kel_brg=$kel_brg&mynama_brg=$mynama_brg&isdraft=$isdraft');        
                    </script>";
            #$this->sub_stock_opname_summary($base,$this->P);    
        }
        
    }
    
 }/*}}}*/

 function sub_act_stock_opname_summary($base)/*{{{*/
 {
    // if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;
    $stid           = $this->get_var('stid');
    $isdraft        = $this->get_var('isdraft_d','t');
    $kode_gk        = $this->get_var('kode_gk_d');
    $from           = $this->get_var('from');
    $halstok        = $this->get_var('halstok_d');
    $jenis_brg      = $this->get_var('jenis_brg_d');
    $mynama_brg     = $this->get_var('mynama_brg_d');
    $mykode_brg     = $this->get_var('mykode_brg_d');
    $mrpid          = $this->get_var('mrpid_d');
    $tampil         = $this->get_var('tampil_d');
    $kel_brg        = $this->get_var('kel_brg_d');
    $kode_brg       = $this->get_var('kode_brg');
    $nama_brg       = $this->get_var('nama_brg');
    $kode_satuan    = $this->get_var('kode_satuan');
    $exp_date       = $this->get_var('exp_date');
    $stok_fisik     = $this->get_var('stok_fisik');
    $stok_sistem    = $this->get_var('stok_sistem');
    $selisih        = $this->get_var('selisih');
    $pergerakan     = $this->get_var('pergerakan');
    $adjustment     = $this->get_var('adjustment');
    $stok_akhir     = $this->get_var('stok_akhir');
    $keterangan     = $this->get_var('keterangan');
    $stidd          = $this->get_var('stidd');
    $iduser         = $_SESSION['userdata']->pid;
    $dtJSON         = array();
    
    $data_gudang = $base->dbQuery("SELECT a.dccid, a.otoritas_d AS nama_gudang FROM mst_otoritas_d a WHERE a.kode_otoritas_d=".$kode_gk." LIMIT 1");
            
    $dccid = ($data_gudang->fields['dccid']=='')?'null':$data_gudang->fields['dccid'];
    
    $nama_gudang = $data_gudang->fields['nama_gudang'];
    
# if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
    
    $base->db->beginTrans();
    # $this->_lock_sql($base, $kode_gk); //Biar konsisten tidak double input pada saat save draft pun sudah dilock
    $this->inventory_lock_system($base,$kode_gk,$kode_brg);
    $ok = true;
    
    //-----------------------------
    //Jika save final & save per page, maka tampung perhitungan wac dalam table temporary biar ga berat
    if($isdraft=='f' AND $from!='one_row')
    {
        $base->dbQuery("CREATE TEMP TABLE temp_barang ( kode_brg VARCHAR(80) ) ON COMMIT DELETE ROWS;");   
        #$base->dbquery("set work_mem to '400MB'");
        foreach($kode_brg as $id=>$value)
        {
            $base->dbQuery("INSERT INTO temp_barang VALUES('".$value."')");
        }
        
        $rs_avg = $base->dbQuery("SELECT c.kode_brg,
                                        CASE WHEN round(sum(a.vol*b.isikecil)::NUMERIC,4) <> 0 THEN 
                                        SUM(CASE WHEN a.debet>0 THEN a.debet ELSE (-1 * a.credit) END) / SUM(a.vol*b.isikecil) ELSE  0 END AS wac
                                  FROM gl_transdetail a,barang_satuan b, temp_barang c
                                  WHERE a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL
                                        AND a.kode_satuan IS NOT NULL AND a.reff_date IS NOT NULL
                                        AND a.kode_brg=c.kode_brg AND a.kode_brg=b.kode_brg AND a.kode_satuan=b.kode_satuan 
                                        AND COALESCE((a.vol*b.isikecil),0) <> 0
                                  GROUP BY c.kode_brg
                                  HAVING SUM(a.vol*b.isikecil)<>0");
        
        $data = array();
    
        while(!$rs_avg->EOF)
        {
            $data[$rs_avg->fields['kode_brg']] = $rs_avg->fields['wac'];
            
            $rs_avg->movenext();
        }
        
    }
    
    //------------------------------
    foreach($kode_brg as $id=>$value)
    {
        if(!$ok) break;
        
        if($exp_date[$id]=='null' OR $exp_date[$id]=='') $exp_date[$id] = Date('d-m-Y', strtotime("+365 days"));
        
        if($stidd[$id]=='-1')
        {
            //Cek ulang jika ternyata sudah ada inputan sebelumnya (save bersamaan)
            $stidd_new = $base->dbQuery("SELECT stidd, is_save_adj FROM stock_take_detail WHERE stid=$stid AND kode_brg='".$kode_brg[$id]."'");
            
            if($stidd_new->fields['stidd']=='')
            {
                if($ok)
                $ok = $base->dbQuery("INSERT INTO stock_take_detail
                                            (stid,kode_brg,kode_satuan, exp_date, sisa_stock,real_stock,selisih,movement_adj,adj_stock,gltid,is_save_take,keterangan,pid_draft) 
        							  VALUES(".$stid.",'".($kode_brg[$id])."','".$kode_satuan[$id]."','".$exp_date[$id]."',".$stok_sistem[$id]." ,".$stok_fisik[$id].", ".$selisih[$id].", 
        							         ".$pergerakan[$id].",".$adjustment[$id].",NULL,true,'".$keterangan[$id]."',$iduser)");
                $stidd[$id] = $base->dbGetOne("SELECT currval('stock_take_detail_stidd_seq')");    
              
            }
            else
            {
                //Jika sudah save final maka abaikan proses insert/update
                if($stidd_new->fields['is_save_adj']=='t') continue; 
                
                if($ok)
                $ok = $base->dbQuery("UPDATE stock_take_detail SET
                                             sisa_stock=".$stok_sistem[$id].",
                                             real_stock=".$stok_fisik[$id].",
                                             selisih=".$selisih[$id].",
                                             movement_adj=".$pergerakan[$id].",
                                             adj_stock=".$adjustment[$id].",
                                             keterangan='".$keterangan[$id]."',
                                             pid_draft=".$iduser.",
                                             modify_time='now()'
                                     WHERE stidd=".$stidd_new->fields['stidd']);
                                     
                 $stidd[$id] = $stidd_new->fields['stidd'];     
            }
            
        }
        else
        {
            //Cek ulang sudah save final kah ? Kalau sudah abaikan proses update/insert, jangan pernah percaya status dari html. Menyesatkan :D
            $is_save_adj = $base->dbGetOne("SELECT is_save_adj FROM stock_take_detail WHERE stidd=".$stidd[$id]);
            
            if($is_save_adj=='t') continue;
            
            if($ok)
            $ok = $base->dbQuery("UPDATE stock_take_detail SET
                                         sisa_stock=".$stok_sistem[$id].",
                                         real_stock=".$stok_fisik[$id].",
                                         selisih=".$selisih[$id].",
                                         movement_adj=".$pergerakan[$id].",
                                         adj_stock=".$adjustment[$id].",
                                         keterangan='".$keterangan[$id]."',
                                         pid_draft=".$iduser.",
                                         modify_time='now()'
                                 WHERE stidd=".$stidd[$id]);
        }
        
        if($from=='one_row')
        {
            $return_stidd = $stidd[$id];
        }
            
        //jika save final maka create jurnal
        if($isdraft=='f')
        {
            if($from=='one_row')
            $wac=$base->dbGetOne("SELECT get_avg_value_new('".$kode_brg[$id]."','".$kode_satuan[$id]."')");
	        else
            $wac=$data[$kode_brg[$id]];
            
			$wac=($wac=='')?0:$wac;
            #var_dump($wac,$kode_brg[$id],$kode_satuan[$id]);
            //Jika wac belum ada atau nol, maka gunakan harga beli dari master barang
			if ($wac==0) {$wac=$base->dbGetOne("select harga_beli from mst_barang where kode_brg='".$kode_brg[$id]."'");}
            
            if($wac==0 OR $wac=='')
            {
                $base->db->rollbackTrans();
                
                if($from=='one_row')
                {   
                    $dtJSON[0] = array('status'=>'2'); // Messages : wac belum disetting 
        
                    die($dtJSON);
                }
                else
                {
                    $ok = false;
                    die("<script language='javascript'>
                                alert('WAC / Harga beli barang ".addslashes($nama_brg[$id])." tidak tersedia. \\nSetting master harga beli terlebih dahulu !');
                                window.location.replace('?mod=farmasi_revaluation&cmd=stock_opname_summary&kode_gk=$kode_gk&halstok=$halstok&jenis_brg=$jenis_brg&view_data=yes&mykode_brg=$mykode_brg&mrpid=$mrpid&tampil=$tampil&kel_brg=$kel_brg&mynama_brg=$mynama_brg&isdraft=$isdraft');         
                            </script>");
                }
                
                break;
            }
            
            //jika tidak ada adjustment (stok adjustment nol) maka hanya update status saja & abaikan query stock
            if($adjustment[$id]==0) 
            {
                if($ok)
                $ok = $base->dbQuery("UPDATE stock_take_detail SET is_save_adj='t', pid_adj=$iduser, hargaratarata=$wac, adj_date='now()' WHERE stidd=".$stidd[$id]);
                
                continue;    
            }
            
            $master_coa = $base->dbQuery("SELECT coa_inv, coa_adjustment FROM mst_barang a, mst_kel_brg b WHERE a.kel_brg=b.kel_brg AND a.kode_brg='".$kode_brg[$id]."' LIMIT 1");
            
            $coainv = $master_coa->fields['coa_inv'];
            
            $coa_adjustment = $master_coa->fields['coa_adjustment'];
            
            $gltid =  $base->dbGetOne("SELECT nextval('gl_trans_gltid_seq')");
            
            if($ok)
                $ok=$base->dbQuery("INSERT INTO gl_trans(gltid,gttid,description,modify_id,create_id,gcid,kode_gk,reff_code)
                                    VALUES($gltid,53,'STOCK OPNAME',$iduser,$iduser,1,".$kode_gk.",'GSO')");
                                                  
            //jika adjustment plus maka abaikan pengecekan stok
            if($adjustment[$id] > 0)
            {
                $credit = 0;
                $debet = $wac * $adjustment[$id];
                
                if($ok)
                $ok = $base->dbQuery("INSERT INTO gl_transdetail (gltid, gttid ,coaid,vol,kode_satuan,other_value,credit,debet,credit_curr,debet_curr,detailnote ,modify_id,create_id,gcid ,gttid_type,kode_brg
    										,kode_gk,reff_code ,reff_date,log_data,other_id) 
                                      VALUES ($gltid,53,$coainv,".$adjustment[$id].",'".$kode_satuan[$id]."',0,$credit,$debet,$credit,$debet
    										,'GADJ BRG#".$kode_brg[$id]." ".addslashes($nama_brg[$id])." ".$keterangan[$id]."(".$adjustment[$id]." ".$kode_satuan[$id].")',$iduser,$iduser,1 ,1,'".trim($kode_brg[$id])."',".$kode_gk."
    										,'GADJ2','".$exp_date[$id]."','ADJ STOCK OPNAME ".$keterangan[$id]."',".$stidd[$id].")");
               
               if($ok)
               {
                    $credit = $wac * $adjustment[$id];
                    $debet = 0;
                    
                    $ok = $base->dbQuery("INSERT INTO gl_transdetail (gltid, gttid ,coaid ,credit,debet,credit_curr,debet_curr,detailnote ,modify_id,create_id,gcid ,kode_brg ,kode_gk,reff_code,gttid_type,log_data,other_id,vol, dccid)
							VALUES ($gltid,53,$coa_adjustment,$credit,$debet,$credit,$debet,'GADJ BRG#".$kode_brg[$id]." ".addslashes($nama_brg[$id])." ".$keterangan[$id]."(".$adjustment[$id]." ".$kode_satuan[$id].") ".$keterangan[$id]."'
							,$iduser,$iduser,1,'".trim($kode_brg[$id])."',".$kode_gk.",'GADJ2',2,'ADJ STOCK OPNAME ".$keterangan[$id]."',".$stidd[$id].",".$adjustment[$id].",$dccid)");
                   
               }
            } //end adjustment positif
            else
            {
                //Insert untuk adjustment negatif
                
                $rs = $base->dbQuery("SELECT MAX(a.gltdid) AS stock_id
        					              ,SUM(a.vol*b.isikecil) AS volume_sisa, a.reff_date 
                                     FROM gl_transdetail a , barang_satuan b
        							 WHERE a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL 
        								   AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL AND a.kode_brg=b.kode_brg AND a.kode_satuan=b.kode_satuan
        								   AND kode_gk=".$kode_gk." and a.kode_brg='".$kode_brg[$id]."'
        							 GROUP BY a.kode_brg, a.reff_date
                                     HAVING  SUM(a.vol * b.isikecil) > 0.00001
        							 ORDER BY reff_date");
                
                if($rs->EOF)
                {
                    $base->db->rollbackTrans();
                    $ok = false;
                    echo "<script language='javascript'>
                             window.alert('Barang ".$nama_brg[$id]." tidak ditemukan di gudang ".$nama_gudang.". \\nAdjustment negatif ditolak !'); 
                             window.location.replace('?mod=farmasi_revaluation&cmd=stock_opname_summary&kode_gk=$kode_gk&halstok=$halstok&jenis_brg=$jenis_brg&view_data=yes&mykode_brg=$mykode_brg&mrpid=$mrpid&tampil=$tampil&kel_brg=$kel_brg&mynama_brg=$mynama_brg&isdraft=$isdraft');        
                          </script>";
                    break;
                }
                
                $qty_adjustment = $adjustment[$id]*-1;
                
                while(!$rs->EOF)
                {   
                    if(!$ok) break;
                    
                    //Jika volume adjustment telah nol maka hentikan looping
                    if($qty_adjustment <= 0)
					{
						break;
					}
					
                    $temp = $qty_adjustment;
					$qty_adjustment = $qty_adjustment - $rs->fields['volume_sisa'];
					
					if ($qty_adjustment<=0)
					{
						$vol = $temp;
					}           
					else
					{
						$vol = $rs->fields['volume_sisa'];
					}
                    
                    $credit = $wac * $vol;
                    $debet = 0;
                    
                    if($ok)
                    $ok = $base->dbQuery("INSERT INTO gl_transdetail (gltid, gttid ,coaid,vol,kode_satuan,other_value,credit,debet,credit_curr,debet_curr,detailnote ,modify_id,create_id,gcid ,gttid_type,kode_brg
        										,kode_gk,reff_code ,reff_date,log_data,other_id, reff_id) 
                                          VALUES ($gltid,53,$coainv,".($vol*-1).",'".$kode_satuan[$id]."',0,$credit,$debet,$credit,$debet
        										,'GADJ BRG#".$kode_brg[$id]." ".addslashes($nama_brg[$id])." ".$keterangan[$id]."(".($vol*-1)." ".$kode_satuan[$id].")',$iduser,$iduser,1 ,1,'".trim($kode_brg[$id])."',".$kode_gk."
        										,'GADJ2','".$rs->fields['reff_date']."','ADJ STOCK OPNAME ".$keterangan[$id]."',".$stidd[$id].",".$rs->fields['stock_id'].")");
                   
                   if($ok)
                   {
                        $credit = 0;
                        $debet = $wac * $vol;
                        
                        $ok = $base->dbQuery("INSERT INTO gl_transdetail (gltid, gttid ,coaid ,credit,debet,credit_curr,debet_curr,detailnote ,modify_id,create_id,gcid ,kode_brg ,kode_gk,reff_code,gttid_type,log_data,other_id,vol, dccid)
    							VALUES ($gltid,53,$coa_adjustment,$credit,$debet,$credit,$debet,'GADJ BRG#".$kode_brg[$id]." ".addslashes($nama_brg[$id])." ".$keterangan[$id]."(".($vol*-1)." ".$kode_satuan[$id].") ".$keterangan[$id]."'
    							,$iduser,$iduser,1,'".trim($kode_brg[$id])."',".$kode_gk.",'GADJ2',2,'ADJ STOCK OPNAME ".$keterangan[$id]."',".$stidd[$id].",".($vol*-1).",$dccid)");
                       
                   }
                    
                    $rs->movenext();
                } //end while looping sisa stok 
                
                //jika setelah sisa stok disistem dikurang-kurangi, ternyata nilai yang diadjusment minus masih ada, yah apa boleh buat nak, batalin aja transaksinya
                if($qty_adjustment > 0 )
                {
                    $base->db->rollbackTrans();
                    $ok = false;
                    
                    if($from=='one_row')
                    {   
                        $dtJSON[] = array('status'=>'3'); // Messages : gagal 
                    
                        die($dtJSON);
                    }
                    else
                    {
                        echo "<script language='javascript'>
                                 window.alert('Terjadi pergerakan barang ".$nama_brg[$id]." menyebabkan stok akhir negatif !'); 
                                 window.location.replace('?mod=farmasi_revaluation&cmd=stock_opname_summary&kode_gk=$kode_gk&halstok=$halstok&jenis_brg=$jenis_brg&view_data=yes&mykode_brg=$mykode_brg&mrpid=$mrpid&tampil=$tampil&kel_brg=$kel_brg&mynama_brg=$mynama_brg&isdraft=$isdraft');        
                              </script>";
                    }
                    
                    break;
                }
                
            } // end Adjustment Minus
            
            if($ok)
            $ok = $base->dbQuery("UPDATE gl_trans SET is_posted='t' WHERE gltid=".$gltid);

            if($ok)
            $ok = $base->dbQuery("UPDATE stock_take_detail SET is_save_adj='t', pid_adj=$iduser, gltid=$gltid, hargaratarata=$wac, adj_date='now()' WHERE stidd=".$stidd[$id]);

            //update inventoryt daily
            if ($ok)
              $ok = $base->dbquery("SELECT refresh_inventory_daily(DATE(NOW()), DATE(NOW()), $kode_gk, ARRAY['{$kode_brg[$id]}'])");
            
        }//end save final
    } //end foreach looping list item
    
    if($base->db->debug)
    {
        $base->db->rollbackTrans();
        
        die("DEBUGCX");
    }
    #$ok = false;
    #$base->dbquery("set work_mem to DEFAULT");
    if($ok){
        
        $base->db->commitTrans();
        #$base->db->rollbackTrans();
        
        if($from=='one_row')
        {   
            $dtJSON[] = array('status'=>'1'); // Messages : sukses 
            $dtJSON[] = array('stidd' => $return_stidd);
            die(json_encode($dtJSON));
        }
        else
        {
            echo "<script language='javascript'>
                        window.alert('Data telah disimpan !');
                        window.location.replace('?mod=farmasi_revaluation&cmd=stock_opname_summary&kode_gk=$kode_gk&halstok=$halstok&jenis_brg=$jenis_brg&view_data=yes&mykode_brg=$mykode_brg&mrpid=$mrpid&tampil=$tampil&isdraft=$isdraft&kel_brg=$kel_brg&mynama_brg=$mynama_brg');         
                    </script>";
        }
    }
    else
    {
        
        $base->db->rollbackTrans();
        
        if($from=='one_row')
        {   
            $dtJSON[] = array('status'=>'0'); // Messages : gagal 
        
            die($dtJSON);
        }
        else
        {
            $this->P['redirect_from'] = 'save_action';
            echo "<script language='javascript'>
                        window.alert('Data gagal disimpan !'); 
                        window.location.replace('?mod=farmasi_revaluation&cmd=stock_opname_summary&kode_gk=$kode_gk&halstok=$halstok&jenis_brg=$jenis_brg&view_data=yes&mykode_brg=$mykode_brg&mrpid=$mrpid&tampil=$tampil&kel_brg=$kel_brg&mynama_brg=$mynama_brg&isdraft=$isdraft');        
                    </script>";
            #$this->sub_stock_opname_summary($base,$this->P);    
        }
        
    }
    
 }/*}}}*/
 
 function sub_print_selisih_stock_so($base)/*{{{*/
 {
    $tpl = $base->_get_tpl('print_selisih_stock_so.html');
		// if($this->S['userdata']->pid == 1) $base->db->debug = true;
    
    if ($this->get_var('xls') == 'yes')
    {
      $tpl->defineDynamicBlock(array('row','search'));
      $tpl->Assign('search','');
      $this->no_format_money =true;
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=selisih_so.xls');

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
        $tpl->defineDynamicBlock('row');
    }
    $stid = $this->get_var('stid');
    
    $kode_gk = $this->get_var('kode_gk');
    
    $mrpid = $this->get_var('mrpid');
    
    $jenis_brg = $this->get_var('jenis_brg','f');

    if($mrpid!='0' AND $mrpid!=''){
      
      $nama_rak = $base->dbGetOne("SELECT 'RAK : ' || nama_rak FROM mst_rak_penyimpanan WHERE mrpid=$mrpid");
      if($mrpid=='-1'){
      	$add_join = " LEFT JOIN mst_setup_minimal f ON(b.kode_brg=f.kode_brg AND f.kode_gk=$kode_gk )";
				$addsql = " AND COALESCE(f.mrpid,0) = 0";
      }
      else{
		$add_join = " INNER JOIN mst_setup_minimal f ON(b.kode_brg=f.kode_brg AND f.kode_gk=$kode_gk AND f.mrpid=$mrpid)";      	
      }
      
    }
    $nama_gudang = $base->dbGetOne("SELECT otoritas_d FROM mst_otoritas_d WHERE kode_otoritas_d=".$kode_gk);
// if($_SESSION['userdata']->pid=='1') $base->db->debug =true; 
    $base->db->beginTrans();
    $rs = $base->dbQuery("SELECT c.nama_brg, c.kode_satuan,b.kode_brg, b.sisa_stock AS stok_sistem, b.real_stock AS stok_fisik, 
                                 b.movement_adj AS pergerakan, b.is_save_adj, b.selisih, b.keterangan
                          FROM stock_take_detail b
                          INNER JOIN mst_barang c ON(b.kode_brg=c.kode_brg AND c.is_logistik='".$jenis_brg."')
                          $add_join
                          WHERE b.stid= $stid $addsql AND b.adj_stock<>0 ORDER BY c.nama_brg ASC");
                          
    $base->dbquery("CREATE TEMPORARY TABLE list_kode_brg AS (SELECT kode_brg FROM stock_take_detail WHERE stid=$stid AND adj_stock<>0)");
    
    $rs_avg = $base->dbQuery("SELECT c.kode_brg,
                                    CASE WHEN round(sum(a.vol*b.isikecil)::NUMERIC,4) <> 0 THEN 
                                    SUM(CASE WHEN a.debet>0 THEN a.debet ELSE (-1 * a.credit) END) / SUM(a.vol*b.isikecil) ELSE  0 END AS wac
                              FROM gl_transdetail a,barang_satuan b, list_kode_brg c
                              WHERE a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL
                                    AND a.kode_satuan IS NOT NULL AND a.reff_date IS NOT NULL
                                    AND a.kode_brg=c.kode_brg AND a.kode_brg=b.kode_brg AND a.kode_satuan=b.kode_satuan 
                                    AND COALESCE((a.vol*b.isikecil),0) <> 0
                              GROUP BY c.kode_brg
                              HAVING SUM(a.vol*b.isikecil)<>0");
    
    $data = array();
    
    while(!$rs_avg->EOF)
    {
        $data[$rs_avg->fields['kode_brg']] = round($rs_avg->fields['wac'],2);
        
        $rs_avg->movenext();
    }
    
    if($rs->EOF)
    {
        $tpl->assign('row','<tr><td colspan="8">Data tidak ditemukan</td></tr>');
    }
    
    $total = 0;
    while(!$rs->EOF)
    {
        
        $total = $total + ($data[$rs->fields['kode_brg']] * $rs->fields['selisih']);
        
        $tpl->assignDynamic('row',array(
              'vkode_brg'       => $rs->fields['kode_brg'],
              'vnama_brg'       => $rs->fields['nama_brg'],
              'vkode_satuan'    => $rs->fields['kode_satuan'],
              'vwac'            => $this->format_money($base,$data[$rs->fields['kode_brg']],2),
              'vstok_sistem'    => $rs->fields['stok_sistem']*1,
              'vstok_fisik'     => $rs->fields['stok_fisik']*1,
              'vselisih'        => $rs->fields['selisih']*1,
              'vketerangan'     => $rs->fields['keterangan'],
              'vnominal'        => $this->format_money($base,$data[$rs->fields['kode_brg']] * $rs->fields['selisih'],2),
              'vpergerakan'     => $rs->fields['pergerakan'],
        ));
        
        $tpl->parseConcatDynamic('row');
        $rs->movenext();
    }
    
    $base->db->commitTrans();
    $halaman = $this->get_var('isdraft')=='t' ? $base->getLang('DRAFT ') : $base->getLang('FINAL ');
    $tpl->assign(array(
          'vtotal'  => $this->format_money($base,$total,2),
          'vgudang' => $halaman . $nama_gudang.' '.$nama_rak,
          'VTGL'    => date('d-M-Y'),
          'vkode_gk'    => $kode_gk,
          'vstid'       => $stid,
          'vmrpid'      => $mrpid,
          'vjenis_brg'  => $jenis_brg
    ));
    
    if ($this->get_var('xls') == 'yes')
    {
      $newtpl->assign('ONE',$tpl,'template');
      $newtpl->parseConcat();
      $newtpl->assign('ONE','</body></html>');
      $newtpl->parseConcat();
      $newtpl->echoParsedPage();
      exit;
    }
    
    $this->tpl = $tpl;
 }/*}}}*/
 
 function sub_print_stockcount_summary($base) /*{{{*/
    {
        $xls = $this->get_var('xls');     
        $tpl = $base->_get_tpl('print_stockcount_summary.html');
        if($xls == 't') 
      {
        $tpl = $base->_get_tpl('xls_stockcount_summary.html');
        header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename=print_stockcount_summary.xls');
      }
        $tpl->defineDynamicBlock('row');
    
        $kode_gk = $this->get_var('kode_gk');
        $isdraft=$this->get_var('isdraft');
		$kel_brg = $this->get_var('kel_brg');
		$mrpid = $this->get_var('mrpid');
        $jenis_brg = $this->get_var('jenis_brg');
        $stid = $this->get_var('stid');
		$mykode_brg = $this->get_var('mykode_brg');    
		$mynama_brg = $this->get_var('mynama_brg');
        $tampil = $this->get_var('tampil');
        #if($_SESSION['userdata']->pid=='1')$base->db->debug =true;
		$namagudang=$base->dbgetone("select otoritas_d from mst_otoritas_d where kode_otoritas_d=$kode_gk");
		$namagol=$base->dbgetone("select golongan from mst_golongan where kode_golongan='".$kode_golbrg."'");
		$tgl_freeze = $base->dbGetOne("SELECT freeze_sdate FROM stock_take WHERE stid=".$stid);
        $tpl->assign(array(
              'STOCK COUNT REPORT' => $base->getLang('STOCK COUNT REPORT'),
              'Tanggal'            => $base->getLang('Tanggal'),
              'NAMA BARANG'        => $base->getLang('NAMA BARANG'),
              'SATUAN'             => $base->getLang('SATUAN'),
              'TERSEDIA'           => $base->getLang('TERSEDIA'),
              'REAL'               => $base->getlang('REAL'),
			  'AMOUNT'			   => $base->getlang('AMOUNT'),
              'EXPIRED'            => $base->getLang('EXPIRED'),
              'VTGL'               => date('d F Y'), 
			  'NOBATCH'				=> $base->getLang('NOBATCH'),
			  'GUDANG'				=>$namagudang,
			  'NAMAGOL'				=>($namagol=='')?'':'Nama Golongan : '.$namagol,
			  
        ));
		
        // $sql_order = " ORDER BY a.kode_brg";
        $sql_order = " ORDER BY b.nama_brg";
        
        if($kel_brg!='') {$add_sql2 .=" AND b.kel_brg='$kel_brg'";}
        
        if($isdraft=='f') {$add_sql3 =" AND b.is_save_take='t'";}
        
        if($tampil=='2' AND $isdraft=='t') {$add_sql3 .=" AND b.is_save_take ISNULL";}
        
        if($tampil=='3' AND $isdraft=='t') {$add_sql3 .=" AND b.is_save_take='t'";}
        
        if($tampil=='3' AND $isdraft=='f') {$add_sql3 .=" AND b.is_save_adj='t'";}
        
       $addmrp='';
	   	   
        if ($mrpid=='-1')
        {
			$add_join = " LEFT JOIN mst_setup_minimal c ON (c.kode_brg=a.kode_brg AND c.kode_gk=$kode_gk)";
			$add_sql3 .=" AND COALESCE(c.mrpid,0) = 0";
			$addmrp= " ,c.mrpid ";
        }
        else if($mrpid!='' && $mrpid <> 0)
        {
			$add_join = " INNER JOIN mst_setup_minimal c ON (c.kode_brg=a.kode_brg AND c.kode_gk=$kode_gk AND c.mrpid=$mrpid)";
		}
		else{
			$add_join = " LEFT JOIN mst_setup_minimal c ON (c.kode_brg=a.kode_brg AND c.kode_gk=$kode_gk)";
			$add_sql3 .="";
			$addmrp= " ,c.mrpid ";
		}

		if($mykode_brg!='') {$add_sql = " AND a.kode_brg='$mykode_brg'"; $add_sql2 .= " AND b.kode_brg='$mykode_brg'"; /*$sql_order="";*/}
        
        if($mynama_brg!='') {$add_sql2 .=" AND lower(b.nama_brg) LIKE '%".strtolower($mynama_brg)."%'"; /*$sql_order="";*/}

	//if($mrpid!='0')
       // $add_join = " INNER JOIN (SELECT kode_brg, kode_gk FROM mst_setup_minimal WHERE kode_gk=$kode_gk AND mrpid=$mrpid GROUP BY kode_brg, kode_gk) c ON (c.kode_brg=b.kode_brg)";
        
        $sql = "SELECT a.*, b.nama_brg, b.kode_satuan, a.stok_sistem, b.real_stock AS stok_fisik, b.selisih, b.movement_adj, b.adj_stock, b.keterangan,
                     b.is_save_take, b.is_save_adj, COALESCE(b.stidd,-1) AS stidd, b.mbid, c.locator $addmrp
              FROM
              (
                SELECT a.kode_brg, a.kode_gk,
                      ----, SUM(a.vol*b.isikecil) AS stok_sistem
                      SUM(CASE WHEN a.trans_date <'$tgl_freeze' THEN a.vol*b.isikecil ELSE 0 END) AS stok_sistem
                      ----SUM(CASE WHEN a.trans_date >'$tgl_freeze' THEN a.vol*b.isikecil ELSE 0 END) AS pergerakan, MAX(a.reff_date) AS exp_date
                FROM gl_transdetail a
                INNER JOIN barang_satuan b ON(a.kode_brg=b.kode_brg AND a.kode_satuan=b.kode_satuan)
                WHERE a.kode_gk=$kode_gk AND a.kode_brg NOTNULL AND a.kode_satuan NOTNULL 
                      AND a.vol NOTNULL AND a.reff_date NOTNULL AND a.kode_gk NOTNULL 
					  $add_sql
                GROUP BY a.kode_brg, a.kode_gk
              ) a
              INNER JOIN
              (SELECT b.kode_brg, b.nama_brg, b.kode_satuan, b.kel_brg,
            	    d.sisa_stock, d.real_stock, d.selisih, d.movement_adj, d.adj_stock, d.keterangan,
                    d.is_save_take, d.is_save_adj, COALESCE(d.stidd,-1) AS stidd, b.mbid
               FROM mst_barang b
               INNER JOIN mst_kel_brg c ON(b.kel_brg=c.kel_brg AND c.is_fixed_asset='f')
               LEFT JOIN stock_take_detail d ON(d.stid=".$stid." AND d.kode_brg=b.kode_brg)
               WHERE b.kode_brg<>'OBT00000' AND b.is_logistik='$jenis_brg' AND b.is_aktif='t' 
					$add_sql2
              ) b ON(a.kode_brg=b.kode_brg)
              $add_join
              WHERE 1=1 $add_sql3
              $sql_order";
		
			$p = new TeraNavbar($base);
			$prow=$this->get_var('row',0);
			$p->show_page_num =false; //ngga ada nomor halaman biar querynya cepat ...
			//$rs = $p->Execute($sql,($base->kcfg['maxnum']*2),($base->kcfg['maxnum']*2));
			$rs = $p->Execute($sql,1350,1350);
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
				$tpl->Assign('row','');
			}
		
		$i=1;
		//$prow=($prow==0)?$prow:$prow+1;
		$j=1;
		$no = 1;//add cv
		$jml_row = $rs->_numOfRows;	
		$total_page = $jml_row / 30;
		$total_page = ceil($total_page);
		$rak = ($mrpid=='-1') ? 'NON RAK' : $base->dbGetOne("SELECT nama_rak FROM mst_rak_penyimpanan WHERE mrpid=$mrpid");
		
        while(!$rs->EOF)
        {
           // $wac=$base->dbGetOne("SELECT get_avg_value('".$rs->fields['kode_brg']."','".$rs->fields['kode_satuan']."')");
		   $wac=($rs->fields['is_save_take'])?$rs->fields['hargaratarata']:$rs->fields['amount'];
		   
			
           $tpl->assignDynamic('row',array(
			  	 'VBREAK'	  =>($i%30==0)? '
				  				
								</tbody>
								<tfoot>
                                <tr>
                                    <td  colspan="4" style="border:0px">
                                    <table width="100%" align="center" class="cleared">
                                    <tr>
                                        <td width="33%" align="center" style="border: none;">
                                        Petugas Penginput<br /><br /><br /><br /><NOBR>
                                        (<u> .............................................................. </u>) </td>
                                        <td width="33%" align="center">
                                        Petugas Penghitung<br /><br /><br /><br /><NOBR>
                                        (<u> .............................................................. </u>) 
                                        </td>
                                        </td>
                                        <td width="33%" align="center">
                                        Petugas Penulis<br /><br /><br /><br /><NOBR>
                                        (<u> .............................................................. </u>)
                                        </td>
                                    </tr>
                                    </table>
                                    </td>
                                </tr>
                                </tfoot>
								</table>
								<div style="font-style:italic"> HAL : '.(($prow*45)+($j++)).' / '.$total_page.' Gudang : '.$namagudang.', Rak Penyimpanan : '.$rak.' </div>
								<div style="page-break-after: always;"> </div>

                ' . ($xls == 't' ? '<table><tr><td>&nbsp;</td></tr></table>' : '') . '
								
								<table width="100%" style="margin:0;padding:0;font-size:10pt;" class="garis">
								<tr>
								<th width="2cm">NO</th>
								<th width="3cm">KODE BRG</th>
								<th>{NAMA BARANG}</th>
                <th width="2cm">LOKASI</th>
								<th width="2cm">{SATUAN}</th>
                                <th width="2cm" class="css">STOK SISTEM</th>                                 
								<th width="2cm">STOK FISIK</th>
								<th width="2cm">EXPIRED DATE</th>
								</tr>
								
								<tbody>':'',						   
				 
				  'VNO'		  => $i++,	
				'VNOMER'	  => $no,//add cv
				 
                  'VKODE_BRG' => $rs->fields['kode_brg'],
                  'VNAMA_BRG' => $rs->fields['nama_brg'],
                  'VSATUAN'   => $rs->fields['kode_satuan'],
                  'VEXPIRED'  => ($rs->fields['exp_date_new']=='')?date('Y-m-d',strtotime($rs->fields['reff_date'])):date('Y-m-d',strtotime($rs->fields['exp_date_new'])),
                  'VWAC'      => number_format($wac,2,',','.'), 
				  'VAMOUNT'   => number_format($wac*$rs->fields['volume_sisa'],2,',','.'), 
                  'VTERSEDIA' => round($rs->fields['stok_sistem'],5)*1,
                  'VREAL'     => $rs->fields['stok_fisik'],
				  'VNOBATCH'  => $rs->fields['nobatch'],
				  'locator'  => $rs->fields['locator'],
				 
	        ));
           
            $tpl->parseConcatDynamic('row');
            $rs->movenext();
            
            if($rs->EOF)
            {
                $tpl->assignDynamic('row',array(
			  	 'VBREAK'	  =>'
								</tbody>
								<tfoot>
                                <tr>
                                    <td  colspan="4" style="border:0px">
                                    <table width="100%" align="center" class="cleared">
                                    <tr>
                                        <td width="33%" align="center" style="border: none;">
                                        Petugas Penginput<br /><br /><br /><br /><NOBR>
                                        (<u> .............................................................. </u>) </td>
                                        <td width="33%" align="center">
                                        Petugas Penghitung<br /><br /><br /><br /><NOBR>
                                        (<u> .............................................................. </u>) 
                                        </td>
                                        </td>
                                        <td width="33%" align="center">
                                        Mengetahui <br /><br /><br /><br /><NOBR>
                                        (<u> .............................................................. </u>)
                                        </td>
                                    </tr>
                                    </table>
                                    </td>
                                </tr>
                                </tfoot>
								</table>
                                <div style="font-style:italic"> HAL : '.(($prow*45)+($j++)).' / .'.$total_page.' Gudang : '.$namagudang.', Rak Penyimpanan : '.$rak.' </div>
                                <div style="page-break-after: always;"> </div>',
                 'VNO'		  => '',	
		'VNOMER'	  => '',//add cv
				 
                  'VKODE_BRG' => '',
                  'VNAMA_BRG' => '',
                  'VSATUAN'   => '',
                  'VEXPIRED'  => '',
                  'VWAC'      => '', 
				  'VAMOUNT'   => '', 
                  'VTERSEDIA' => '',
                  'VREAL'     => '',
				  'VNOBATCH'  => '',
				  'locator'  => '',
				));
                $tpl->parseConcatDynamic('row');
            }  

		if($i%30==1) $no = 0;//add cv 
            $no ++;//add cv
        }
        
		$base->db->rollbackTrans();
        $this->tpl  =$tpl;
        
    }/*}}}*/

    function sub_print_selisih_so($base)/*{{{*/
 {
    $tpl = $base->_get_tpl('print_selisih_so.html');
    
    if ($this->get_var('xls') == 'yes')
    {
      $tpl->defineDynamicBlock(array('row','search'));
      $tpl->Assign('search','');
      $this->no_format_money =true;
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=selisih_so.xls');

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
        $tpl->defineDynamicBlock('row');
    }
    $stid = $this->get_var('stid');
    
    $kode_gk = $this->get_var('kode_gk');
    
    $mrpid = $this->get_var('mrpid');
    
    $jenis_brg = $this->get_var('jenis_brg','f');

    if($mrpid!='0' AND $mrpid!=''){
      
      $nama_rak = $base->dbGetOne("SELECT 'RAK : ' || nama_rak FROM mst_rak_penyimpanan WHERE mrpid=$mrpid");
      if($mrpid=='-1'){
      	$add_join = " LEFT JOIN mst_setup_minimal f ON(b.kode_brg=f.kode_brg AND f.kode_gk=$kode_gk AND  COALESCE(f.mrpid,0) = 0)";
      }
      else{
		$add_join = " INNER JOIN mst_setup_minimal f ON(b.kode_brg=f.kode_brg AND f.kode_gk=$kode_gk AND f.mrpid=$mrpid)";      	
      }
      
    }
    $nama_gudang = $base->dbGetOne("SELECT otoritas_d FROM mst_otoritas_d WHERE kode_otoritas_d=".$kode_gk);
// if($_SESSION['userdata']->pid=='1') $base->db->debug =true; 
    $base->db->beginTrans();
    $rs = $base->dbQuery("SELECT c.nama_brg, c.kode_satuan,b.kode_brg, b.sisa_stock AS stok_sistem, b.real_stock AS stok_fisik, 
                                 b.movement_adj AS pergerakan, b.is_save_adj, b.selisih, b.keterangan,b.hargaratarata  as wac
                          FROM stock_take_detail b
                          INNER JOIN mst_barang c ON(b.kode_brg=c.kode_brg AND c.is_aktif='t')
                          $add_join
                          WHERE b.stid=$stid and b.is_save_adj=true and b.selisih <> 0");
                          
    // $base->dbquery("CREATE TEMPORARY TABLE list_kode_brg AS (SELECT kode_brg FROM stock_take_detail WHERE stid=$stid AND adj_stock<>0)");
    
    // $rs_avg = $base->dbQuery("SELECT c.kode_brg,
    //                                 CASE WHEN round(sum(a.vol*b.isikecil)::NUMERIC,4) <> 0 THEN 
    //                                 SUM(CASE WHEN a.debet>0 THEN a.debet ELSE (-1 * a.credit) END) / SUM(a.vol*b.isikecil) ELSE  0 END AS wac
    //                           FROM gl_transdetail a,barang_satuan b, list_kode_brg c
    //                           WHERE a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL
    //                                 AND a.kode_satuan IS NOT NULL AND a.reff_date IS NOT NULL
    //                                 AND a.kode_brg=c.kode_brg AND a.kode_brg=b.kode_brg AND a.kode_satuan=b.kode_satuan 
    //                                 AND COALESCE((a.vol*b.isikecil),0) <> 0
    //                           GROUP BY c.kode_brg
    //                           HAVING SUM(a.vol*b.isikecil)<>0");
    
    // $data = array();
    
    // while(!$rs_avg->EOF)
    // {
    //     $data[$rs_avg->fields['kode_brg']] = round($rs_avg->fields['wac'],2);
        
    //     $rs_avg->movenext();
    // }
    
    if($rs->EOF)
    {
        $tpl->assign('row','<tr><td colspan="8">Data tidak ditemukan</td></tr>');
    }
    
    $total = 0;
    while(!$rs->EOF)
    {
        
        $total = $total + ($rs->fields['wac'] * $rs->fields['selisih']);
        
        $tpl->assignDynamic('row',array(
              'vkode_brg'       => $rs->fields['kode_brg'],
              'vnama_brg'       => $rs->fields['nama_brg'],
              'vkode_satuan'    => $rs->fields['kode_satuan'],
              'vwac'            => $this->format_money($base,$rs->fields['wac']),
              'vstok_sistem'    => $rs->fields['stok_sistem']*1,
              'vstok_fisik'     => $rs->fields['stok_fisik']*1,
              'vselisih'        => $rs->fields['selisih']*1,
              'vketerangan'     => $rs->fields['keterangan'],
              'vnominal'        => $this->format_money($base,$rs->fields['wac'] * $rs->fields['selisih'],2)
        ));
        
        $tpl->parseConcatDynamic('row');
        $rs->movenext();
    }
    
    $base->db->commitTrans();
    $halaman = $this->get_var('isdraft')=='t' ? $base->getLang('DRAFT ') : $base->getLang('FINAL ');
    $tpl->assign(array(
          'vtotal'  => $this->format_money($base,$total,2),
          'vgudang' => $nama_gudang.' '.$nama_rak,
          'VTGL'    => date('d-M-Y'),
          'vkode_gk'    => $kode_gk,
          'vstid'       => $stid,
          'vmrpid'      => $mrpid,
          'vjenis_brg'  => $jenis_brg
    ));
    
    if ($this->get_var('xls') == 'yes')
    {
      $newtpl->assign('ONE',$tpl,'template');
      $newtpl->parseConcat();
      $newtpl->assign('ONE','</body></html>');
      $newtpl->parseConcat();
      $newtpl->echoParsedPage();
      exit;
    }
    
    $this->tpl = $tpl;
 }/*}}}*/
  
}
