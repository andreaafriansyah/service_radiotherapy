<?php
/**
  * @author erik <erik@terakorp.com>  
  * last: des 08 10:21:44 WIB 2011
*/
loadClass('dateparse');
class ant_awal extends Modules
{
	var $modname = 'Antrian awal';
	function ant_awal(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("authentifikasi: base class not loaded");
		#run parent's constructor
		$this->Modules();
		if (method_exists($this,"sub_$submenu"))
		{
		  $func = "sub_$submenu";
		  $this->$func($base);
		}
		else
		{
		  htmldie("authentifikasi: no submenu '$submenu' function");
		}
		return $this;
	}/*}}}*/
	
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
	}/*}}}*/
	
	function sub_ant_kiostombol($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('ant_kiostombol.html');
		$tpl->defineDynamicBlock(array('row'));
		$akid = $this->get_var("akid",1);
		$sql = "SELECT * 
				FROM ant_kiostombol kt 
				INNER JOIN ant_kios k ON (kt.akid=k.akid) 
				INNER JOIN ant_tombol t ON (kt.atid=t.atid) 
				where kt.akid = ".$akid." ORDER BY t.atid";
		$rs = $base->dbQuery($sql);
		$no = 1;
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row', array(
			'no'	 => $no,
			'aktid'  => $rs->fields['aktid'],
			'atname' => ucwords(strtolower($rs->fields['atname'])),
			));
			$no++;
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_ant_kiostombol_jaminan($base)/*{{{*/
        {
                $tpl = $base->_get_tpl('ant_kiostombol.html');
                $tpl->defineDynamicBlock(array('row'));
                $akid = $this->get_var("akid",2);
                $sql = "SELECT *
                                FROM ant_kiostombol kt
                                INNER JOIN ant_kios k ON (kt.akid=k.akid)
                                INNER JOIN ant_tombol t ON (kt.atid=t.atid)
                                where kt.akid = ".$akid." ORDER BY t.atid";
                $rs = $base->dbQuery($sql);
                $no = 1;
                while(!$rs->EOF)
                {
                        $tpl->assignDynamic('row', array(
                        'no'     => $no,
                        'aktid'  => $rs->fields['aktid'],
                        'atname' => ucwords(strtolower($rs->fields['atname'])),
                        ));
                        $no++;
                        $tpl->parseConcatDynamic('row');
                        $rs->moveNext();
                }
                $this->tpl = $tpl;
        }/*}}}*/

	
	function sub_act_klik($base)/*{{{*/
	{
		//$base->db->debug = true;
		$aktid  = $this->get_var('aktid');
		$dtJSON = array();
		if($aktid==""){
			$dtJSON[] = array('status'=>0);
			die(json_encode($dtJSON));
		}
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		$time = date("Y-m-d H:i:s");
		
		$kode = $base->dbGetOne("SELECT kode FROM ant_klik_kiostombol WHERE aktid=$aktid LIMIT 1");
		
		$sqllok = "SELECT * FROM global_setup x 
				   WHERE x.setup_name = 'antrian_awal_related' 
				   FOR UPDATE";
		$rslok = $base->dbQuery($sqllok);
		
		$jumlah = $base->dbGetOne("SELECT MAX(x.count) FROM ant_klik_kiostombol x WHERE kode='$kode' AND date(x.create_time) = date('".date('Y-m-d')."') ");
		$jumlahnya = @intval($jumlah)+1;
  		$sqlc = "SELECT * 
				FROM ant_kiostombol kt 
				INNER JOIN ant_kios k ON (kt.akid=k.akid) 
				INNER JOIN ant_tombol t ON (kt.atid=t.atid) 
				where kt.aktid = ".$aktid;
		$rsc = $base->dbQuery($sqlc);
  		$record['aktid'] 	= $aktid;
		$record['akid'] 	= $rsc->fields['akid'];
		$record['akname'] 	= $rsc->fields['akname'];
		$record['atid'] 	= $rsc->fields['atid'];
		$record['atname'] 	= $rsc->fields['atname'];
		$record['create_time'] 	= $time;
		$record['count'] 	= $jumlahnya;
		$record['kode'] 	= $rsc->fields['kode'];
		$sql = "SELECT * FROM ant_klik_kiostombol WHERE 1=2";
		$rs  = $base->dbquery($sql);
		$sql = $base->db->getInsertSQL($rs,$record);
		if($sql!='')
		{
			$ok  = $base->dbquery($sql);
		}
		if($base->db->debug)
		{
			$base->db->rollbackTrans();
			die("DEBUG");
		}
		if($ok)
		{
			$base->db->commitTrans();
			$dtJSON[] = array('status'=>1);
			$dtJSON[] = array('antrian'=> $rsc->fields['atname'].' : '.$jumlahnya );
		}
		else 
		{
			$base->db->rollbackTrans();
			$dtJSON[] = array('status'=>0);
		}
		die(json_encode($dtJSON));
	}/*}}}*/
	
	function sub_ant_next($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('ant_next.html');
		
		$sql = "SELECT atname, atid FROM ant_tombol ORDER BY atid";
		$rs = $base->dbQuery($sql);
		$cbtombol = $rs->getMenu2('atid', $atid, false, false, 0, 'id="atid"');
		
		$tpl->assign(array(
		'CBTOMBOL' => $cbtombol,
		));
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_print_antrian($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('print_antrian.html');
		$tanggal = date('d-M-Y H:i:s');
		$hasil = $this->get_var('hasil');
		$hasil = explode(':',$hasil);
		
		$sql = "SELECT kode FROM ant_tombol WHERE UPPER(atname)=UPPER('".str_replace(' ','',$hasil[0])."')";
      	$kode = $base->dbGetOne($sql);
		//die($sql);
		$tpl->assign(array(
		'ANTRIAN' => $kode.''.$hasil[1],
		'PRS' => $hasil[0],
		'JAM' => $tanggal,
		));
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_act_next($base)/*{{{*/
	{
		//$base->db->debug = true;
		$konteur = $this->get_var('konteur');
		$atid    = $this->get_var('atid');
		$dtJSON = array();
		if($atid==""){
			$dtJSON[] = array('status'=>0);
			$dtJSON[] = array('next'=> 'Parsing id failed' );
			die(json_encode($dtJSON));
		}
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		
		$sqllok = "SELECT * FROM global_setup x 
				   WHERE x.setup_name = 'antrian_awal_related' 
				   FOR UPDATE";
		$rslok = $base->dbQuery($sqllok);
		
		//cek nextnya siapa
		$time = date("Y-m-d H:i:s");
		$sqlc = "SELECT kkt.akktid, kkt.atname, kkt.count 
				FROM ant_klik_kiostombol kkt
				WHERE kkt.atid = $atid 
				  AND date(kkt.create_time) = date('".date('Y-m-d')."') 
				  AND kkt.akktid NOT IN 
					  (SELECT an.akktid FROM ant_next an 
					   WHERE an.atid = $atid 
						 AND date(an.create_time) = date('".date('Y-m-d')."') ) 
				ORDER BY kkt.count ASC ";
		$rsc = $base->dbQuery($sqlc);
		if(!$rsc->EOF){
			$record['akktid'] 	= $rsc->fields['akktid'];
			$record['konteur'] 	= $konteur;
			$record['atid'] 	= $atid;
			$record['atname'] 	= $rsc->fields['atname'];
			$record['count'] 	= $rsc->fields['count'];
			$record['create_time'] 	= $time;
			$record['create_id'] 	= $_SESSION['userdata']->pid;
			
			$sql = "SELECT * FROM ant_next WHERE 1=2";
			$rs  = $base->dbquery($sql);
			$sql = $base->db->getInsertSQL($rs,$record);
			if($sql!='')
			{
				$ok  = $base->dbquery($sql);
			}
			if($base->db->debug)
			{
				$base->db->rollbackTrans();
				die("DEBUG");
			}
			if($ok)
			{
				$base->db->commitTrans();
				
				$kodenya = $base->dbGetOne("SELECT kode FROM ant_tombol WHERE atid = $atid");
				
				$dtJSON[] = array('status'=>1);
				//$dtJSON[] = array('next'=> $rsc->fields['atname'].' : '.$rsc->fields['count'] );
				$dtJSON[] = array(
				'next'  => $rsc->fields['count'],
				'loket' => $konteur,
				'kode'	=> $kodenya,
				);
			}
			else 
			{
				$base->db->rollbackTrans();
				$dtJSON[] = array('status'=>0);
				$dtJSON[] = array('next'=> 'Insert gagal' );
			}
		}else{
			$dtJSON[] = array('status'=>0);
			$dtJSON[] = array('next'=> 'Tidak ada pasien' );
		}
		die(json_encode($dtJSON));
	}/*}}}*/
	
	function sub_act_ulangi($base)/*{{{*/
	{
		$konteur = $this->get_var('konteur');
		$atid    = $this->get_var('atid');
		$dtJSON = array();
		if($atid==""){
			$dtJSON[] = array('status'=>0);
			$dtJSON[] = array('next'=> 'Parsing id failed' );
			die(json_encode($dtJSON));
		}
		//$base->db->debug = true;
		//cek max next siapa
		$time = date("Y-m-d");
		$usernya = $_SESSION['userdata']->pid;
		if($usernya=='') 
			$userid = 'AND an.create_id IS NULL ';
		else
			$userid = 'AND an.create_id = '.$usernya;
			
		$sqlc = "SELECT * FROM ant_next an 
				 WHERE date(an.create_time) = date('$time') 
				   AND an.atid = $atid 
				   
				   AND an.konteur = $konteur
				 ORDER BY an.anid DESC LIMIT 1";
		$rsc = $base->dbQuery($sqlc);
		if(!$rsc->EOF){
			$dtJSON[] = array('status'=>1);
			$kodenya = $base->dbGetOne("SELECT kode FROM ant_tombol WHERE atid = $atid");
			$dtJSON[] = array(
			'next'=> $rsc->fields['count'],
			'loket'=> $konteur,
			'kode'	=> $kodenya,
			);
		}else{
			$dtJSON[] = array('status'=>0);
			$dtJSON[] = array('next'=> 'Tidak ada pasien' );
		}
		die(json_encode($dtJSON));
	}/*}}}*/
	
	function sub_ant_plasma($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('ant_plasma2.html');
		$tpl->defineDynamicBlock(array('row','row_blink','row_call','row_call2'));
		$akid = $this->get_var("akid",1);
		$tpl->assign(array(
		'akid' => $akid,
		));
		$now  = date('Y-m-d');
		$sql = "SELECT kt.aktid, z.jml, t.atname, z.kode,
						   (SELECT xx.konteur 
							FROM ant_next xx 
							INNER JOIN ant_klik_kiostombol yy ON (xx.akktid=yy.akktid) 
							WHERE date(xx.create_time) BETWEEN date('$now') AND date('$now')
							  AND xx.count = z.jml
							  AND yy.akid = z.akid
							  AND yy.aktid = z.aktid
						   ) as konteur
					FROM ant_kiostombol kt 
					INNER JOIN ant_kios k ON (kt.akid=k.akid) 
					INNER JOIN ant_tombol t ON (kt.atid=t.atid)
					LEFT JOIN 
					   (SELECT y.akid, y.aktid,y.kode, MAX(x.count) as jml
					    FROM ant_next x 
					    INNER JOIN ant_klik_kiostombol y ON (x.akktid=y.akktid) 
					    WHERE date(x.create_time) BETWEEN date('$now') AND date('$now') 
					    AND y.akid = $akid
					    GROUP BY y.akid,y.aktid,y.kode) z ON (z.aktid = kt.aktid) 
					WHERE kt.akid = $akid 
					ORDER BY t.atid";
					
		$rs = $base->dbQuery($sql);
		$no = 1;
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row', array(
			'no'	 	=> $no,
			'aktid'  	=> $rs->fields['aktid'],
			'atname' 	=> ucwords(strtolower($rs->fields['atname'])),
			'vno'		=> $rs->fields['kode'].$rs->fields['jml'],
			'vantrian'  => ($rs->fields['konteur']=='')? "" : "Ke Loket ".$rs->fields['konteur'] ,
			));
			
			$tpl->assignDynamic('row_blink', array(
			'no'	 => $no,
			));
			
			$tpl->assignDynamic('row_call', array(
			'no'	 => $no,
			));
			
			$tpl->assignDynamic('row_call2', array(
			'no'	 => $no,
			));
			
			$no++;
			$tpl->parseConcatDynamic('row');
			$tpl->parseConcatDynamic('row_blink');
			$tpl->parseConcatDynamic('row_call');
			$tpl->parseConcatDynamic('row_call2');
			$rs->moveNext();
		}
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_cek_call_pasien($base)/*{{{*/
	{
		$old_ant_next = intval($_SESSION['auto_refresh']['ant_next']);
		
		$akid = $this->get_var('akid',1);
		$now  = date('Y-m-d');
		$sqlant_next = "SELECT count(x.anid) 
						FROM ant_next x 
						INNER JOIN ant_klik_kiostombol y ON (x.akktid=y.akktid) 
						WHERE date(x.create_time) BETWEEN date('$now') AND date('$now') 
						  AND y.akid = ".$akid;	
		$ant_next 	 = intval($base->dbGetOne($sqlant_next));
		
		$dtJSON = array();
		if($ant_next==$old_ant_next)
		{
			$dtJSON[] = array('status'=>'0');
		}
		elseif($ant_next!=$old_ant_next)
		{
			$dtJSON[] = array('status'=>'1');
			
			$sql = "SELECT kt.aktid, z.jml, z.kode, 
						   (SELECT xx.konteur 
							FROM ant_next xx 
							INNER JOIN ant_klik_kiostombol yy ON (xx.akktid=yy.akktid) 
							WHERE date(xx.create_time) BETWEEN date('$now') AND date('$now')
							  AND xx.count = z.jml
							  AND yy.akid = z.akid
							  AND yy.aktid = z.aktid
						   ) as konteur
					FROM ant_kiostombol kt 
					INNER JOIN ant_kios k ON (kt.akid=k.akid) 
					INNER JOIN ant_tombol t ON (kt.atid=t.atid)
					LEFT JOIN 
					   (SELECT y.akid, y.aktid, y.kode, MAX(x.count) as jml
					    FROM ant_next x 
					    INNER JOIN ant_klik_kiostombol y ON (x.akktid=y.akktid) 
					    WHERE date(x.create_time) BETWEEN date('$now') AND date('$now') 
					    AND y.akid = $akid
					    GROUP BY y.akid,y.aktid,y.kode) z ON (z.aktid = kt.aktid) 
					WHERE kt.akid = $akid 
					ORDER BY t.atid";
			$rs  = $base->dbQuery($sql);
			$i = 1;
			while(!$rs->EOF)
			{
				$dtJSON[] = array(
				'count'	  => $rs->fields['jml'],
				'kode'   => $rs->fields['kode'],
				'konteur' => ($rs->fields['konteur']=='')? "" : "Ke Loket ".$rs->fields['konteur'] ,
				);
				$i++;
				$rs->movenext();
			}
		}
		$_SESSION['auto_refresh']['ant_next'] = $ant_next;
		die(json_encode($dtJSON));
	}/*}}}*/

	function sub_setting_plasma($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('ant_setting_pheader.html');

		$atid = $this->get_var('atid');
		$sql = "(SELECT 'ALL',-1) UNION ALL
						(SELECT atname,atid FROM ant_tombol ORDER BY atname)";
		$rstombol  = $base->dbquery($sql);

		$plasmoid = $this->get_var('plasmoid');
		$sql = "(SELECT 1, 1) UNION ALL
					(SELECT 2, 2) UNION ALL
					(SELECT 3, 3) UNION ALL
					(SELECT 4, 4) UNION ALL
					(SELECT 5, 5)";
		$rsloket  = $base->dbquery($sql);

		$tpl->assign(array(
		'CBTOMBOL' => $rstombol->getMenu2('atid',$atid,false,false,0,'id="atid" style="width:100%" '),
		'CBLOKET'  => $rsloket->getMenu2('plasmoid',$plasmoid,false,false,0,'id="plasmoid"'),
		));

		//jika sudah klik pilih tampilkan menu plasma usernya
		if($this->get_var('btnpilih')!='')
		{
				$pu = $this->_plasmauser_view($base);
				$tpl->assign('PLASMAUSER', $pu->parsedPage());
		}
		else
		{
				$tpl->assign('PLASMAUSER', '');
		}
		$this->tpl = $tpl;
	}
	
	function _plasmauser_view($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('ant_setting_pview.html');
		$tpl->defineDynamicBlock(array('row','rowx'));
		$plasmoid = $this->get_var('plasmoid');
		$atid = $this->get_var('atid');
		$addsql = "";
		if($atid!=-1) $addsql .= " AND atid = $atid ";
		$sql = "SELECT * FROM ant_tombol WHERE 1=1 $addsql ORDER BY atid";
		$rs = $base->dbQuery($sql);
		if($rs->EOF)
		{
			$tpl->assign('row','');
			$tpl->assign('rowx','');
		}
		else
		{
			$no = 1;
			while(!$rs->EOF)
			{
			    $sqlx = $this->_query_current_daftar($base, $rs->fields['atid'],$plasmoid);
				$curr = $base->dbQuery($sqlx);
				if($curr->EOF){ 
					$vcr = "0";
					$vdis_snr = 'none';
					$vcurrcount = 0;
				}else{ 
					$vcr = $curr->fields['kode'].$curr->fields['count'];
					$vdis_snr = '';
					$vcurrcount = $curr->fields['count'];
				}
				$tpl->assignDynamic('row', array(
				'VNO'	 	=> $no,
				'NM_TOMBOL' => 'Pasien '.$rs->fields['atname'],
				'VKODE'  	=> $rs->fields['kode'],
				'atid' 		=> $rs->fields['atid'],
				'SID'		=> MYSID,
				'VCNR'		=> $vcr, 
				'vdis_snr'	=> $vdis_snr,
				'warna'		=> $rs->fields['warna'],
				'VCOUNT'	=> $vcurrcount,
				));
				$tpl->parseConcatDynamic('row');
				
				$tpl->assignDynamic('rowx', array(
				'atid' 		=> $rs->fields['atid'],
				));
				$tpl->parseConcatDynamic('rowx');
				
				$no++;
				$rs->moveNext();
			}
		}
		switch ($plasmoid) {
		case 1: $tplasmo = "satu"; break;
		case 2: $tplasmo = "dua"; break;
		case 3: $tplasmo = "tiga"; break;
		case 4: $tplasmo = "empat"; break;
		case 5: $tplasmo = "lima"; break;
		}
		$tpl->assign(array(
		'atid' => $atid,
		'SID'  => MYSID,
		'lokplas' => $plasmoid,
		'tplasmo' => $tplasmo,
		));
		return $tpl;
	}
	
	function _query_current_daftar($base, $atid, $plasmoid)/*{{{*/
	{
		$sql = "SELECT *  
				FROM ant_klik_kiostombol a
				WHERE date(a.create_time) = date('".date('d-m-Y')."') 
				AND a.plasmocur = true 
				AND a.atid = $atid 
                AND isshow_antrian = 't' 
				AND ( a.plasmoid IS NULL OR a.plasmoid = $plasmoid ) ";
		return $sql;
	}
	
	function sub_plasmauser_reslist($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('ant_setting_reslist.html');
		$tpl->defineDynamicBlock(array('row'));
		$atid = $this->get_var('atid');
		$plasmoid = $this->get_var('plasmoid',1);
		$vcr  = "300";
		$tpl->assign(array(
		'atid'	    => $atid,
		'plasmoid'	=> $plasmoid,
		'SID'		=> MYSID,
		'rnr_limit' => $vcr,
		));
		
		if($atid!=-1) $addsql .= " AND a.atid = $atid ";
		$sqlx = "SELECT a.*, b.jml FROM ant_tombol a 
				LEFT JOIN 
				(SELECT count(aktid) as jml, atid FROM ant_klik_kiostombol 
				WHERE date(create_time) = date('".date('d-m-Y')."') 
				AND isshow_antrian = 't' 
				GROUP BY atid) b ON a.atid = b.atid
				WHERE 1=1 $addsql ORDER BY atid";
		$rsx = $base->dbQuery($sqlx); 
		$no = 1;
		while(!$rsx->EOF)
		{
			$tpl->assignDynamic('row', array(
			'VNO'	 	=> $no,
			'NMTOMBOL'  => $rsx->fields['atname'],
			'JML'		=> intval($rsx->fields['jml']),
			'atid'		=> $rsx->fields['atid'],
			));
			$tpl->parseConcatDynamic('row');
			$no++;
			$rsx->moveNext();
		}
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_listantri($base)/*{{{*/
	{
		$atid = $this->get_var('atid');
		$awal = $this->get_var('awal');
		$plasmoid = $this->get_var('plasmoid');
		$addsql = "";
		if($atid!=-1) $addsql .= " AND a.atid = $atid ";
		
		$sql = "SELECT a.* , b.warna 
				FROM ant_klik_kiostombol a 
				INNER JOIN ant_tombol b ON a.atid = b.atid 
				WHERE date(a.create_time) = date('".date('d-m-Y')."') 
				AND isshow_antrian = 't' $addsql 
				ORDER BY a.create_time DESC";
		$rs  = $base->dbquery($sql);
		$no = 1;
		$beda = false;
		$jml = array();
		while(!$rs->EOF)
		{
			$dtJSON[$no] = array(
			'vnoantrian' => $rs->fields['kode'].$rs->fields['count'],
			'status'	 => $rs->fields['status_panggil'],
			'create_time'=> $rs->fields['create_time'],
			'plasmocur'	 => $rs->fields['plasmocur'],
			'plasmoid'	 => ($rs->fields['plasmoid']=="")? '' : $rs->fields['plasmoid'],
			'warna'	     => ($rs->fields['plasmocur']=='t')? $rs->fields['warna'] : '',
			);
			if($_SESSION['user_daftar'][$no]!=$dtJSON[$no]){
				$beda = true;
			}
			$jml[$rs->fields['atid']] += 1;
			$no++;
			$rs->moveNext();
		}
		if(($beda == true)||($awal==0)){
			$sql = "SELECT a.* FROM ant_tombol a 
					WHERE 1=1 $addsql ORDER BY atname";
			$rs = $base->dbQuery($sql);
			$not = 0;
			while(!$rs->EOF)
			{
				$dtJSON['jml'.$rs->fields['atid']] = $jml[$rs->fields['atid']];
				$rs->moveNext();
				$not++;
			}
			$dtJSON[0] = array(
			'status'  =>'1',
			'no'	  => $no,
			'not'	  => $not,
			);
		}else{
			$dtJSON = '';
			$dtJSON[0] = array(
			'status'  =>'0',
			);
		}
		$_SESSION['user_farmasi_list_resep'] = $dtJSON;
		die(json_encode($dtJSON));
	}
	
	function sub_cekdaftar($base)/*{{{*/
	{
		$curr  = @intval($this->get_var('curr'));
		$atid = $this->get_var('atid');
		$type  = $this->get_var('type'); // next, before, panggil
		$jumpno  = $this->get_var('jumpno');

		$vnoawal = 0;
		$add_jenis = " AND a.atid = $atid ";
		//add extra tambahan wejangan pa luki, ktnya kalo di transaksi udah ada nilai plasmoid nya gak bisa ditake over ama plasma lain
		//intinya cman bisa ngakses yg null atau yg plasmanya sendiri
		//6-8-2012
		$plasma = $this->get_var('plasma');
		$add_jenis .= " AND ( a.plasmoid IS NULL OR a.plasmoid = $plasma ) ";
		
		if($type=='next'){
			$sql = "SELECT a.* , b.warna 
					FROM ant_klik_kiostombol a 
					INNER JOIN ant_tombol b ON a.atid = b.atid 
					WHERE a.count > $curr 
					  AND date(a.create_time) = date('".date('d-m-Y')."') 
                      -- tambahan pas bayar baru muncul
                      AND a.isshow_antrian = 't' 
					  $add_jenis 
					ORDER BY a.count ASC 
					LIMIT 1"; 
		}else if($type=='before'){
			$sql = "SELECT a.* , b.warna 
					FROM ant_klik_kiostombol a 
					INNER JOIN ant_tombol b ON a.atid = b.atid 
					WHERE a.count < $curr 
					  AND date(a.create_time) = date('".date('d-m-Y')."') 
                      -- tambahan pas bayar baru muncul
                      AND a.isshow_antrian = 't' 
					  $add_jenis 
					ORDER BY a.count DESC 
					LIMIT 1";
		}else if($type=='first'){
			//ini no antriannya ASC limit satu dah dapet first
			$sql = "SELECT a.* , b.warna 
					FROM ant_klik_kiostombol a 
					INNER JOIN ant_tombol b ON a.atid = b.atid 
					WHERE date(a.create_time) = date('".date('d-m-Y')."') 
					  -- tambahan pas bayar baru muncul
                      AND a.isshow_antrian = 't' 
					  $add_jenis 
					ORDER BY a.count ASC 
					LIMIT 1";
		}else if($type=='last'){
			//ini no antriannya DESC limit satu dah dapet last
			$sql = "SELECT a.* , b.warna 
					FROM ant_klik_kiostombol a 
					INNER JOIN ant_tombol b ON a.atid = b.atid 
					WHERE date(a.create_time) = date('".date('d-m-Y')."') 
					  -- tambahan pas bayar baru muncul
                      AND a.isshow_antrian = 't' 
					  $add_jenis 
					ORDER BY a.count DESC 
					LIMIT 1";
		}else if($type=='jump'){
			$jumpno  = $this->get_var('jumpno');
			$sql = "SELECT a.* , b.warna 
					FROM ant_klik_kiostombol a 
					INNER JOIN ant_tombol b ON a.atid = b.atid 
					WHERE a.count = $jumpno 
					  AND date(a.create_time) = date('".date('d-m-Y')."') 
					  -- tambahan pas bayar baru muncul
                      AND a.isshow_antrian = 't' 
					  $add_jenis 
					ORDER BY a.count DESC 
					LIMIT 1";
		}
		$rs  = $base->dbquery($sql);
		if($rs->EOF){
			$dtJSON[] = array('status'=>'0');
		}else{
			$no = 1;
			while(!$rs->EOF)
			{
				$dtJSON[$no] = array(
				'vnoantrian' => $rs->fields['kode'].$rs->fields['count'],
				'count'      => $rs->fields['count'],
				'atid'	 	 => $rs->fields['atid'],
				);
				$no++;
				$rs->moveNext();
			}
			$dtJSON[0] = array(
			'status'  =>'1',
			);
		}
		die(json_encode($dtJSON));
	}
	
	function sub_uppanggil($base)/*{{{*/
	{
		$curr  = @intval($this->get_var('curr')); // current antrian
		$kode  = $this->get_var('kode'); // kode antrian
		$atid = $this->get_var('atid'); // nr = nonracikan, r = racikan
		$plasma	  = $this->get_var('plasma');
		//update jika antrian tidak 000 //dan noresep dan regpid ada //cecked ada
		if( ($curr!=0) && ($atid!=""))
		{
			$oke = $this->_update_current($base,$kode, $curr, $atid, $plasma);
			if(!$oke){
				$dtJSON[] = array('status'=>'0');
			}else{
				$dtJSON[] = array('status'  =>'1');
			}	
		}else{
			$dtJSON[] = array('status'=>'0');
		}	
		die(json_encode($dtJSON));
	}
	
	function _update_current($base,$kode, $curr, $atid, $plasma)/*{{{*/
	{
		$oke = false;
		//cek dulu kalo ternyata plasmoid nya udah disiian gak bisa
		//terkait wejangan pa luki multiplasma
		$cek = $base->dbGetOne("SELECT plasmoid FROM ant_klik_kiostombol WHERE count = '".$curr."' 
				AND atid = ".$atid." AND date(create_time) = date('".date('d-m-Y')."') ");
		if(($cek=='')||($cek==$plasma))
		{
			//update yg lain false dulu untuk jeninsya nonracikan dan racikan
			//jadi intinya dalam sehari dalam 1 plasma hanya boleh ada 2 plasmocur row true
			$base->db->begintrans();
			
			$ok = $base->dbQuery("UPDATE ant_klik_kiostombol SET plasmocur = false
								  WHERE atid = $atid  
								  -- hari ini
								  AND date(create_time) = date('".date('d-m-Y')."') 
								  -- husus plasmanya aja");
			$ok = $base->dbQuery("UPDATE ant_klik_kiostombol SET 
								  plasmocur = true, 
								  plasmoid = $plasma 
								  WHERE count = '".$curr."' 
								AND atid = ".$atid." AND date(create_time) = date('".date('d-m-Y')."') ");

			$ok = $base->dbQuery("UPDATE ant_klik_kiostombol SET clicked='f' WHERE clicked='t'");
			$ok = $base->dbQuery("UPDATE ant_klik_kiostombol SET clicked='t' WHERE kode='$kode' AND count = '".$curr."' 
								AND date(create_time) = date('".date('d-m-Y')."') ");
			
			if ($ok){
				$base->db->commitTrans();
				$oke = true; 
			}else{
				$base->db->rollBackTrans();
			}
		}
		return $oke;
	}
	
	function sub_reset_clicked($base){
		//$base->db->debug=true;
		$akktid = $this->get_var('akktid');
		$ok = $base->dbQuery("UPDATE ant_klik_kiostombol SET clicked='f' WHERE akktid=$akktid");
		
		if ($base->db->debug==true){
			$base->db->rollBackTrans();
			die('debug');
		}
		if ($ok){
			$base->db->commitTrans();
			$oke = true; 
		}else{
			$base->db->rollBackTrans();
			$oke = false; 
		}
		
		die();
	}
	
	
}
?>
