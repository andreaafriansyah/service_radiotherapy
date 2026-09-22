<?php

/*****************************************
 * 9/1/2004
 * Ary Andriansyah
 * Edit Yuniar Kurniawan 25 Agustus 2007
*****************************************/

loadClass('navbar.teranavbar');
loadClass('dateparse');
class makanan extends Modules
{
	var $tpl = "";
	var $modname = "Makanan";
	var $page_msg = "";
	var $_paket_items_cache = null;
  	var $_sqlku = "";
	
	//parameter 'base' is a caller class that extends base class
	function makanan(&$base,$submenu="")/*{{{*/
	{
    if (!defined("BASE_LOADED")) die("Makanan : base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("Makanan: no submenu '$submenu' function");
    return $this;
	}/*}}}*/

	/** controller, sub command dari module ini dari param 'cmd',
   *  dibuat spy file xml tdk terlalu banyak
  */
  function sub_controller($base)/*{{{*/
  {
    $submenu = $this->get_var('cmd');
    if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else return $this->sub_makanan_list($base);
  }/*}}}*/


  function sub_makanan_list($base)/*{{{*/
  {
  		// $base->db->debug = true;
		$tpl = $base->_get_tpl('patient_makanan_new.html');
		$tpl->defineDynamicBlock('row');
		
		
		$is_family = $this->get_var('is_family');
		$regpid=@intval($this->get_var('regpid'));
		$doc_id=@intval($this->get_var('doc_id'));
		$tanggal=$this->get_var('tanggal',date('d-m-Y'));
		$pid=@intval($this->get_var('pid'));
		
		$d = new dateparse;
		//$id_makan=$this->get_var('id_mak_var',-10);
	
		/*
		if($this->get_var('act')=='edit'){		
			foreach($this->Q as $row => $data_item){
				if(substr($row,0,6)=="value2"){				
					$key = substr($row,6);															
					$sql="UPDATE makanan SET diet='".$data_item."' WHERE idmak=".$key;
					$rs_update=$base->dbQuery($sql);
				}
				if(substr($row,0,6)=="value3"){				
					$key = substr($row,6);						
					$sql="UPDATE makanan SET keterangan='".$data_item."' WHERE idmak=".$key;													
					$rs_update=$base->dbQuery($sql);
				}			
			}		
		}	
		*/
		if($is_family=='t'){
			$aa = "none";
		}else {
			$aa = "";
		}
		$tpl->assign(array(
			//'IDMAK' => $id_makan,
			'DOC_ID' => $doc_id,
			'REGPID' => $regpid,
			'AA'	 => $aa,
			'PID' => $pid,
			'IS_FAMILY'	=> $is_family,
		));
	
/*	if($id_makan!=-10)
		{
			$rec_=array();
			$rec_['id_mak']=$id_makan;
			$rec_['regpid']=$regpid;
		
			$sq_cek="SELECT * FROM histori_food WHERE regpid='$regpid'";
			$rs_cek=$base->dbquery($sq_cek);
			if($rs_cek->EOF)
			{
				$rec_['id_key']= $base->dbGetOne("select nextval('histori_food_id_key_seq')");
				
				$sq_in = "SELECT * FROM histori_food WHERE 1=2";
				$rs_in = $base->dbQuery($sq_in);
				
				$sql_in = $base->db->getInsertSql($rs_in, $rec_);
				$base->dbQuery($sql_in);		
			}
			else
			{		
				$sql_ = "SELECT * FROM histori_food WHERE regpid=".$regpid;
				$rs_ = $base->dbQuery($sql_);
				
				$sqlu_ = $base->db->getUpdateSql($rs_, $rec_);
				$base->dbQuery($sqlu_);
			}
		
			$hr="window.opener.location.reload('?mod=konsul_gizi_menu2&cmd=manage_patient_order&SID=".MYSID."');window.close();";
			$tpl->assign('BUFF',$hr);	
		}
		else
		{
			$hr="window.close();";
			$tpl->assign('BUFF',$hr);	
		}
*/	
	
		/*------------------START header proses-------------------*/
		$this->_fill_header($base,$regpid,$tpl);
		if($is_family=='t')
		{
			$tpl->assign(array(
				'NOW'	=> date("Y-m-d"),
				'DISP_ADD_DAY'	=> '',
				'NONE'	=> '',
			));
		}
		else
		{
			$tpl->assign(array(
				'NOW'						=> '',
				'DISP_ADD_DAY'	=> 'none',
				'NONE'	=> 'none',
			));
		}
		
		
		$id_login=$_SESSION['userdata']->login_id;
		$sql_cek="SELECT A.login_name FROM web_users A WHERE A.login_id='$id_login'";
		$name_login=$base->dbGetOne($sql_cek);
		// cek umur pasien & nama dokter
		$sql_p ="SELECT	AGE(cast(cast(date_birth as text) as timestamp)) as umrp,
										TO_CHAR(date_birth,'DD Mon YYYY') as tgl_lhr,
										doctor_id 
						FROM 		person 
						INNER 	JOIN regpatient ON person.pid=regpatient.pid 
						WHERE 	regpatient.regpid='$regpid'";
		$rs=$base->dbquery($sql_p);	
		$sql_pl="	SELECT 	A.name_real 
							FROM 		person A 
							INNER JOIN emp B ON A.pid=B.pid 
							WHERE 	A.pid='$doc_id'
							";		
		$name_dok=$base->dbGetOne($sql_pl);		
		$umur = str_replace('mons','bln.',str_replace('days','hr.',str_replace('years','thn.',str_replace('17:00','',$rs->fields['umrp']))));
		$umur = str_replace('mon','bln.',$umur);
		/*------------------END header proses-------------------*/
	
		//$sqlr = "SELECT distinct(a.idmak), a.*
		$sqlr = "SELECT a.*,DATE(a.tanggal) AS tanggal2,idmak
							FROM makanan a
									 --LEFT JOIN makanan_d b ON a.idmak=b.idmak
									 --LEFT JOIN mst_menu c ON b.mid=c.mid
							WHERE a.regpid='$regpid' 
							";
		$sqlr .= ($is_family=='t')?"AND COALESCE(a.is_family,'f')='t'":"AND COALESCE(a.is_family,'f')='f'";
		$sqlr .= "ORDER BY a.tanggal";
		
		//echo "<pre>$sqlr</pre>";
		$rsr = $base->dbquery($sqlr);
		
		if($rsr->EOF)
		{			
			$tpl->assign('KOSONG',"<tr bgcolor=\"#DEE0E0\"><td align=\"center\" colspan=\"7\">".$base->getLang('Data Tidak ditemukan')."&nbsp;</td></tr>");
			$tpl->assign('row','');
		}
		else
		{
			$tpl->assign('KOSONG','');
		}
		$number=1;
		while(!$rsr->EOF)
		{					
			$hasil_bef=$rsr->fields['keterangan'];
			$ket1=$rsr->fields['keterangan'];
			// ----------------------- BEGIN PENGECEKAN CREATED ID OR MODIFY ID ---------- //
			
			if($rsr->fields['modify_id']=='')
			{
				$pid_=$rsr->fields['create_id'];
				
				$sq="SELECT B.login_name FROM person A INNER JOIN web_users B ON A.pid=B.pid WHERE B.login_id='$pid_'";
				$name_login=$base->dbGetOne($sq);
				
			}
			else
			{
				$pid_2=$rsr->fields['modify_id'];
				$sq="SELECT B.login_name FROM person A INNER JOIN web_users B ON A.pid=B.pid WHERE B.login_id='$pid_2'";
				$name_login=$base->dbGetOne($sq);
				
			}
				
			// ----------------------- END PENGECEKAN CREATED ID OR MODIFY ID -------------- //	
				if ($is_family=='t'){
					$sql_family = "AND d.is_family = 't'";				
				}else {
					$sql_family = "AND d.is_family IS NULL ";
				}
				$idmak = $rsr->fields['idmak'];
				$sql_jam1=$base->dbgetone( "select count(d.mdid)  from makanan a	LEFT JOIN makanan_d d on (d.idmak=a.idmak)
							LEFT JOIN mst_menu e on (e.mid=d.mid)
							LEFT JOIN mst_menu_cat f on (e.menu_cat_id=f.menu_cat_id) 
							WHERE a.regpid='$regpid'
							--AND d.is_billing IS NULL
							--AND d.is_family IS NULL
							AND ((d.waktu_d IS NULL AND e.waktu='3') OR (d.waktu_d IS NOT NULL AND d.waktu_d='3')) --AND a.tanggal = now()
							AND a.idmak='$idmak' {$sql_family} ");
								//echo "<pre>$sql_jam1</pre>";
				if($sql_jam1!=0){			
					
					$vbreakfast = "<a href='?mod=makanan&cmd=patient_food_list&regpid=".$regpid."&doc_id=".$doc_id."&pid=".$pid."&waktu=3&idmak=".$rsr->fields['idmak']."&is_family=".$is_family."&".MYSID."' onClick=\"NewWindow(this.href,'dietician','800','800','yes');return false;\"><img src='images/icons/legends/tick.png'></a>";
				}else{	
					$vbreakfast = "<a href='?mod=makanan&cmd=patient_food_list&regpid=".$regpid."&doc_id=".$doc_id."&pid=".$pid."&waktu=3&idmak=".$rsr->fields['idmak']."&is_family=".$is_family."&".MYSID."' onClick=\"NewWindow(this.href,'dietician','800','800','yes');return false;\"><img src='images/icons/topmenu/menu_makanan.png'></a>";
				}
				
				$sql_jam2=$base->dbgetone( "select count(d.mdid)  from makanan a	LEFT JOIN makanan_d d on (d.idmak=a.idmak)
							LEFT JOIN mst_menu e on (e.mid=d.mid)
							LEFT JOIN mst_menu_cat f on (e.menu_cat_id=f.menu_cat_id) 
							WHERE a.regpid='$regpid'
							--AND d.is_billing IS NULL
							--AND d.is_family IS NULL
							AND ((d.waktu_d IS NULL AND e.waktu='1') OR (d.waktu_d IS NOT NULL AND d.waktu_d='1')) --AND a.tanggal = now()
							AND a.idmak='$idmak' {$sql_family} ");
								//echo "<pre>$sql_jam1</pre>";
				if($sql_jam2!=0){			
					
					$vlunch = "<a href='?mod=makanan&cmd=patient_food_list&regpid=".$regpid."&doc_id=".$doc_id."&pid=".$pid."&waktu=1&idmak=".$rsr->fields['idmak']."&is_family=".$is_family."&".MYSID."' onClick=\"NewWindow(this.href,'dietician','800','800','yes');return false;\"><img src='images/icons/legends/tick.png'></a>";
				}else{	
					$vlunch = "<a href='?mod=makanan&cmd=patient_food_list&regpid=".$regpid."&doc_id=".$doc_id."&pid=".$pid."&waktu=1&idmak=".$rsr->fields['idmak']."&is_family=".$is_family."&".MYSID."' onClick=\"NewWindow(this.href,'dietician','800','800','yes');return false;\"><img src='images/icons/topmenu/menu_makanan.png'></a>";
				}
				
				$sql_jam3=$base->dbgetone( "select count(d.mdid)  from makanan a	LEFT JOIN makanan_d d on (d.idmak=a.idmak)
							LEFT JOIN mst_menu e on (e.mid=d.mid)
							LEFT JOIN mst_menu_cat f on (e.menu_cat_id=f.menu_cat_id) 
							WHERE a.regpid='$regpid'
							--AND d.is_billing IS NULL
							--AND d.is_family IS NULL
							AND ((d.waktu_d IS NULL AND e.waktu='2') OR (d.waktu_d IS NOT NULL AND d.waktu_d='2')) --AND a.tanggal = now()
							AND a.idmak='$idmak' {$sql_family} ");
								//echo "<pre>$sql_jam1</pre>";
				if($sql_jam3!=0){			
					
					$vdinner = "<a href='?mod=makanan&cmd=patient_food_list&regpid=".$regpid."&doc_id=".$doc_id."&pid=".$pid."&waktu=2&idmak=".$rsr->fields['idmak']."&is_family=".$is_family."&".MYSID."' onClick=\"NewWindow(this.href,'dietician','800','800','yes');return false;\"><img src='images/icons/legends/tick.png'></a>";
				}else{	
					$vdinner = "<a href='?mod=makanan&cmd=patient_food_list&regpid=".$regpid."&doc_id=".$doc_id."&pid=".$pid."&waktu=2&idmak=".$rsr->fields['idmak']."&is_family=".$is_family."&".MYSID."' onClick=\"NewWindow(this.href,'dietician','800','800','yes');return false;\"><img src='images/icons/topmenu/menu_makanan.png'></a>";
				}
				
				$sql_jam4=$base->dbgetone( "select count(d.mdid)  from makanan a	LEFT JOIN makanan_d d on (d.idmak=a.idmak)
							LEFT JOIN mst_menu e on (e.mid=d.mid)
							LEFT JOIN mst_menu_cat f on (e.menu_cat_id=f.menu_cat_id) 
							WHERE a.regpid='$regpid'
							--AND d.is_billing IS NULL
							--AND d.is_family IS NULL
							AND ((d.waktu_d IS NULL AND e.waktu='4') OR (d.waktu_d IS NOT NULL AND d.waktu_d='4')) --AND a.tanggal = now()
							AND a.idmak='$idmak' {$sql_family} ");
								//echo "<pre>$sql_jam1</pre>";
				if($sql_jam4!=0){			
					
					$vj10 = "<a href='?mod=makanan&cmd=patient_food_list&regpid=".$regpid."&doc_id=".$doc_id."&pid=".$pid."&waktu=4&idmak=".$rsr->fields['idmak']."&is_family=".$is_family."&".MYSID."' onClick=\"NewWindow(this.href,'dietician','800','800','yes');return false;\"><img src='images/icons/legends/tick.png'></a>";
				}else{	
					$vj10 = "<a href='?mod=makanan&cmd=patient_food_list&regpid=".$regpid."&doc_id=".$doc_id."&pid=".$pid."&waktu=4&idmak=".$rsr->fields['idmak']."&is_family=".$is_family."&".MYSID."' onClick=\"NewWindow(this.href,'dietician','800','800','yes');return false;\"><img src='images/icons/topmenu/menu_makanan.png'></a>";
				}
				
				$sql_jam5=$base->dbgetone( "select count(d.mdid)  from makanan a	LEFT JOIN makanan_d d on (d.idmak=a.idmak)
							LEFT JOIN mst_menu e on (e.mid=d.mid)
							LEFT JOIN mst_menu_cat f on (e.menu_cat_id=f.menu_cat_id) 
							WHERE a.regpid='$regpid'
							--AND d.is_billing IS NULL
							--AND d.is_family IS NULL
							AND ((d.waktu_d IS NULL AND e.waktu='5') OR (d.waktu_d IS NOT NULL AND d.waktu_d='5')) --AND a.tanggal = now()
							AND a.idmak='$idmak' {$sql_family} ");
								//echo "<pre>$sql_jam1</pre>";
				if($sql_jam5!=0){			
					
					$vj15 = "<a href='?mod=makanan&cmd=patient_food_list&regpid=".$regpid."&doc_id=".$doc_id."&pid=".$pid."&waktu=5&idmak=".$rsr->fields['idmak']."&is_family=".$is_family."&".MYSID."' onClick=\"NewWindow(this.href,'dietician','800','800','yes');return false;\"><img src='images/icons/legends/tick.png'></a>";
				}else{	
					$vj15 = "<a href='?mod=makanan&cmd=patient_food_list&regpid=".$regpid."&doc_id=".$doc_id."&pid=".$pid."&waktu=5&idmak=".$rsr->fields['idmak']."&is_family=".$is_family."&".MYSID."' onClick=\"NewWindow(this.href,'dietician','800','800','yes');return false;\"><img src='images/icons/topmenu/menu_makanan.png'></a>";
				}
				
				$sql_jam6=$base->dbgetone( "select count(d.mdid)  from makanan a	LEFT JOIN makanan_d d on (d.idmak=a.idmak)
							LEFT JOIN mst_menu e on (e.mid=d.mid)
							LEFT JOIN mst_menu_cat f on (e.menu_cat_id=f.menu_cat_id) 
							WHERE a.regpid='$regpid'
							--AND d.is_billing IS NULL
							--AND d.is_family IS NULL
							AND ((d.waktu_d IS NULL AND e.waktu='6') OR (d.waktu_d IS NOT NULL AND d.waktu_d='6')) --AND a.tanggal = now()
							AND a.idmak='$idmak' {$sql_family} ");
								//echo "<pre>$sql_jam1</pre>";
				if($sql_jam6!=0){			
					
					$vj21 = "<a href='?mod=makanan&cmd=patient_food_list&regpid=".$regpid."&doc_id=".$doc_id."&pid=".$pid."&waktu=6&idmak=".$rsr->fields['idmak']."&is_family=".$is_family."&".MYSID."' onClick=\"NewWindow(this.href,'dietician','800','800','yes');return false;\"><img src='images/icons/legends/tick.png'></a>";
				}else{	
					$vj21 = "<a href='?mod=makanan&cmd=patient_food_list&regpid=".$regpid."&doc_id=".$doc_id."&pid=".$pid."&waktu=6&idmak=".$rsr->fields['idmak']."&is_family=".$is_family."&".MYSID."' onClick=\"NewWindow(this.href,'dietician','800','800','yes');return false;\"><img src='images/icons/topmenu/menu_makanan.png'></a>";
				}
			  		
			$other 			= "<a href='?mod=makanan&cmd=patient_food_list&regpid=".$regpid."&doc_id=".$doc_id."&pid=".$pid."&waktu=6&idmak=".$rsr->fields['idmak']."&is_family=".$is_family."&".MYSID."' onClick=\"NewWindow(this.href,'dietician','800','800','yes');return false;\"><img src='images/icons/topmenu/menu_makanan.png'></a>";
			$mid = '';
			if($rsr->fields['mdid'])
			{
				$mdid = explode(':',$rsr->fields['mdid']);
				$first = 0;
				foreach ($mdid as $key => $value) {
					if($first==1)$koma='<br>';
					else $koma='';


					if(is_numeric($value))
					{
						$value = $base->dbGetOne("SELECT a.nama_diet FROM mst_diet a WHERE a.mdid=$value");
					}

					$mid .= $koma.'- '.$value;
					
					$first = 1;
				}
			}
						
			$tpl->assignDynamic('row',array(	      			
				'NO'			=>$number,
				'ID'			=>$rsr->fields['idmak'],
				'ID2'			=>$rsr->fields['idmak'],
				'ID3'			=>$rsr->fields['idmak'],	      			
				'VIDMAK'	=>$rsr->fields['idmak'],
				'VNOTES'	=>$rsr->fields['notes'],
				'DATE'		=>$d->dbtstamp2string(substr($rsr->fields['tanggal'],0,10)),
				'JAM' 		=>substr($rsr->fields['tanggal'],11,5),
				'VNOMENU'	=>'MKN'.str_pad((intval($rsr->fields['idmak'])+1),6,'0',STR_PAD_LEFT),
				'VDOKTER'	=>$this->_get_doctor_name($base,$doc_id),
				'VDOKTER2'=>$name_login,
				'VRUANGAN'	=>$this->_get_bed_name($base,$rsr->fields['hbid']),
				'VDIAGNOSA'	=>(empty($rsr->fields['diagnosa']))?'-':$rsr->fields['diagnosa'],
				'FAMILY'	=>$family,
				'VREGPID'	=>$rsr->fields['regpid'],
				'VDIET'		=>(empty($rsr->fields['diet']))?( ($mid) ? $mid : '-' ):$rsr->fields['diet'],
				'VKETERANGAN'=>(empty($ket1))?'-':$ket1,
				'VBREAKFAST' => $vbreakfast,
				'VLUNCH' 	=> $vlunch,
				'VDINNER' => $vdinner,
				'VJ10' => $vj10,
				'VOTHER' => $other,
				'VJ15' => $vj15,
				'VJ21' => $vj21,
				'VMENU'		=> $menu,
			));
			
			$tpl->parseConcatDynamic('row');			
			$rsr->moveNext();
			$number++;			
		}

		$tpl->assign(array(
			'id_login'		=>$id_login,
			'VDOKTER'			=>$name_dok,
			'UMUR'				=>$umur,
			'Nama_Login'		=>$name_login,
			'VTGL_LHR'		=>$rs->fields['tgl_lhr'],	
			'Umur'			=>$base->getLang('Umur'),
			'Dokter'		=>$base->getLang('Dokter'),
			'Hari/Tanggal'		=>$base->getLang('Hari/Tanggal'),
			'Tgl. Lahir'		=>$base->getLang('Tgl. Lahir'),		
			'MAKANAN PASIEN'	=>$base->getLang('Makanan Pasien'),
			'No.Registrasi'		=>$base->getLang('No Registrasi'),
			'No.Rekam_Medis'	=>$base->getLang('No. Rekam Medis'),
			'Nama Pasien'		=>$base->getLang('Nama Pasien'),
			'Alamat'		=>$base->getLang('Alamat'),
			'Info Ruang Inap'	=>$base->getLang('Info Ruang Inap'),
			'List Makanan Pasien'	=>$base->getLang('List Makanan Pasien'),
			'TANGGAL'		=>$base->getLang('TANGGAL'),
			'JAM'			=>$base->getLang('jam'),
			'MENU'			=>$base->getLang('Menu'),
			'DOKTER'		=>$base->getLang('dokter'),
			'RUANGAN'		=>$base->getLang('ruangan'),
			'Rubah'			=>$base->getLang('Rubah'),
			'Menu Baru'		=>$base->getLang('menu baru'),
			'Tutup'			=>$base->getLang('tutup'),
			'Keterangan'		=>$base->getLang('Keterangan'),
			'Pasien Baru'		=>$base->getLang('Pasien Baru'),
			'Perubahan Diet'	=>$base->getLang('Perubahan Diet'),
			'Pasien Pindah Kamar'	=>$base->getLang('Pasien Pindah Kamar'),
			'Pasien Pulang' 	=>$base->getLang('Pasien Pulang'),				
			'Pasien Puasa'  	=>$base->getLang('Pasien Puasa'),
			'Konsul Gizi'		=>$base->getLang('Konsul Gizi'),
			'Diagnosa'		=>$base->getLang('Diagnosa'),
			'Diet'			=>$base->getLang('Diet'),
			'Perawat'		=>$base->getLang('Perawat'),
			'Simpan'		=>$base->getLang('Simpan'),
			'Tutup'			=>$base->getLang('Tutup'),	
			'Nama Menu'		=>$base->getLang('Nama Menu'),
			'Pesan Makanan'		=>$base->getLang('Pesan Makanan'),
			'KETERANGAN'	=>$base->getLang('Keterangan'),	
			'BREAKFAST'	=>$base->getLang('Sarapan'),
			'LUNCH' =>$base->getLang('Makan Siang'),
			'Vtanggal' => $tanggal,
			'DINNER' =>$base->getLang('Makan Malam'),		
		));


		// JUMAT 24 AGUSTUS 2007
	
    $this->tpl = $tpl;
  }/*}}}*/
  
  
  function sub_family_food_list($base)/*{{{*/
  {
		//$base->db->debug = true;
	$d = new dateparse;
	$family=$this->get_var('fam');	
    	$tpl = $base->_get_tpl('family_food_list.html');
    	$tpl->defineDynamicBlock('row');
	$regpid=@intval($this->get_var('regpid'));
	$doc_id=@intval($this->get_var('doc_id'));
	$this->_fill_header($base,$regpid,$tpl);	
    	$dp = new dateparse;
		    	
	$id_login=$_SESSION['userdata']->login_id;
	$sql_cek="SELECT A.login_name FROM web_users A WHERE A.login_id='$id_login'";
	$name_login=$base->dbGetOne($sql_cek);
	
	$sql_p="SELECT 
			AGE(cast(cast(date_birth as text) as timestamp)) as umrp,
			TO_CHAR(date_birth,'DD Mon YYYY') as tgl_lhr,
			doctor_id 
		FROM person 
		INNER JOIN regpatient ON person.pid=regpatient.pid 		
		WHERE regpatient.regpid='$regpid'";
	$rs=$base->dbquery($sql_p);	
	
	$sql_pl="SELECT A.name_real 
			FROM person A 
			INNER JOIN emp B ON A.pid=B.pid 
			WHERE A.pid='$doc_id'
		";		
	$name_dok=$base->dbGetOne($sql_pl);		
	$umur = str_replace('mons','bln.',str_replace('days','hr.',str_replace('years','thn.',str_replace('17:00','',$rs->fields['umrp']))));
	$umur = str_replace('mon','bln.',$umur);
	
	$idmak=$this->get_var('idmak'); 
	$regpid=$this->get_var('regpid'); 
	//$sql="SELECT idmak FROM makanan WHERE regpid=$regpid";	
	//$rs=$base->dbQuery($sql);
	//$idmak = "";
//	SELECT mmc.name  || ' - ' || mm.nama FROM mst_menu mm 
//						LEFT JOIN mst_menu_cat mmc ON mmc.menu_cat_id = mm.menu_cat_id 
	
	$sql="SELECT  a.idmak,a.tanggal,d.jumlah,(f.name || ' - ' || e.nama) as nama,e.harga
			--SELECT  a.idmak,a.tanggal,d.jumlah,e.nama,e.harga
			FROM makanan a			
			LEFT join makanan_d d on (d.idmak=a.idmak)
			LEFT join mst_menu e on (e.mid=d.mid)
			LEFT join mst_menu_cat f on (e.menu_cat_id=f.menu_cat_id)
			WHERE a.is_family=TRUE 
			AND a.regpid = $regpid
			AND d.is_family=TRUE 
			AND d.is_billing=TRUE";
			
	/*$sql="SELECT makanan_d.*,mst_menu.nama,mst_menu.harga  FROM makanan_d 
		INNER JOIN makanan ON makanan.idmak = makanan_d.idmak
		LEFT join mst_menu on (mst_menu.mid=makanan_d.mid)
		WHERE makanan_d.is_family=TRUE ";*/
			
		$rss= $base->db->Execute($sql);
		//$count_row= $rss->RecordCount();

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
		}else $tpl->assign('PREVNEXT','');
		
		if($rs->EOF) $tpl->assign('row','');
		else {
			$no = ($base->kcfg['maxnum']*$this->get_var(row, 0));  
			$no = ($no==0)?$no=1:$no=$no;			
			while(!$rs->EOF)
			{								
				$tpl->assignDynamic('row',array(
					'VNO'			=>	$no++,
					'VTANGGAL'		=>	$dp->dbtstamp2string($rs->fields['tanggal']),
					'VDOK'			=>	$rs->fields['name_real'],
					'VITEMS'		=>	$rs->fields['nama'],
					'VJUM'			=>	$rs->fields['jumlah'],
					'VHRG'			=>	$this->format_money($base,$rs->fields['harga']),
					'VSUB'			=>	$this->format_money($base,@intval($rs->fields['jumlah'] * $rs->fields['harga'])),
					'IDMAK'			=>	$rs->fields['idmak'],
					'SID'			=>	MYSID,
				));
					
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		
		$tgls = "<select name=\"d\" class=\"textbox\">\r\n" .
              dateparse::get_combo_option_date($d) .
            "</select>&nbsp;/&nbsp;\r\n";
		$tgls .= "<select name=\"m\" class=\"textbox\">\r\n" .
				  dateparse::get_combo_option_month($m) .
				"</select>&nbsp;/&nbsp;\r\n";
		$tgls .= "<select name=\"y\" class=\"textbox\">\r\n" .
				  dateparse::get_combo_option_year($y,date('Y')-3,date('Y')) .
				"</select>\r\n";
		
		$tpl->assign(array(
			'Daftar Pesan Makanan Dokter / Perawat'	=>	$base->getLang('Daftar Pesan Makanan Dokter/Perawat'),
			'VTGLREG'	=>	$tgls,
			'NO'		=>	$base->getLang('No.'),
			'Tanggal'	=>	$base->getLang('Tanggal'),
			'Dokter'	=>	$base->getLang('Dokter'),
			'Makanan'	=>	$base->getLang('Makanan'),
			'Jumlah'	=>	$base->getLang('Jumlah'),
			'Harga Satuan'	=>	$base->getLang('Harga Satuan'),
			'Sub Total'	=>	$base->getLang('Sub Total'),
			'Fungsi'	=>	$base->getLang('Fungsi'),
			'TAMBAH'	=>	$base->getLang('Tambah'),
			'TUTUP'	=>	$base->getLang('Tutup'),
			'VREGPID'	=>	$regpid,
			'Pilih_tanggal'=>$base->getLang('Pilih tanggal'),
			'Pilih'=>$base->getLang('pilih'),
			'Delete_Pesan_Makanan'=>$base->getLang('Delete Pesan Makanan'),
			'Hapus_data_ini'=>$base->getLang('Hapus data ini'),
			'SID'		=>	MYSID
		));

	$tpl->assign(array(
				'id_login'		=>$id_login,
				'VDOKTER'		=>$name_dok,
				'UMUR'			=>$umur,
				'Nama_Login'	=>$name_login,
				'VTGL_LHR'		=>$rs->fields['tgl_lhr'],	
				'Umur'			=>$base->getLang('Umur'),
				'Dokter'		=>$base->getLang('Dokter'),
				'Hari/Tanggal'	=>$base->getLang('Hari/Tanggal'),
				'Tgl. Lahir'	=>$base->getLang('Tgl. Lahir'),		
				'MAKANAN PASIEN'=>$base->getLang('Makanan Pasien'),
				'No.Registrasi'	=>$base->getLang('No Registrasi'),
				'No.Rekam_Medis'=>$base->getLang('No. Rekam Medis'),
				'Nama Pasien'	=>$base->getLang('Nama Pasien'),
				'Alamat'		=>$base->getLang('Alamat'),
				'Info Ruang Inap'=>$base->getLang('Info Ruang Inap'),
				'List Makanan Keluarga Pasien'=>$base->getLang('List Makanan Keluarga Pasien'),
				'TANGGAL'		=>$base->getLang('TANGGAL'),
				'JAM'			=>$base->getLang('jam'),
				'NO MENU'		=>$base->getLang('no menu'),
				'DOKTER'		=>$base->getLang('dokter'),
				'RUANGAN'		=>$base->getLang('ruangan'),
				'Menu Baru'		=>$base->getLang('menu baru'),
				'Tutup'			=>$base->getLang('tutup'),
				'Keterangan'	=>$base->getLang('Keterangan'),
				'Pasien Baru'	=>$base->getLang('Pasien Baru'),
				'Perubahan Diet'=>$base->getLang('Perubahan Diet'),
				'Pasien Pindah Kamar'=>$base->getLang('Pasien Pindah Kamar'),
				'Pasien Pulang' =>$base->getLang('Pasien Pulang'),				
				'Pasien Puasa'  =>$base->getLang('Pasien Puasa'),
				'Konsul Gizi'	=>$base->getLang('Konsul Gizi'),
				'Diagnosa'		=>$base->getLang('Diagnosa'),
				'Diet'			=>$base->getLang('Diet'),
				'Perawat'		=>$base->getLang('Perawat'),
				'Simpan'		=>$base->getLang('Simpan'),
				'Tutup'			=>$base->getLang('Tutup'),	
				'Nama Menu'		=>$base->getLang('Nama Menu'),
				'Pesan Makanan'	=>$base->getLang('Pesan Makanan'),				
			));
    $this->tpl = $tpl;
  }/*}}}*/
	
	function sub_patient_food_list($base)
	{
		if($_SESSION['userdata']->pid == 1) $base->db->debug = true;
		$tpl = $base->_get_tpl('patient_food_list.html');
		$d = new dateparse;
		$regpid=@intval($this->get_var('regpid'));
		$waktu = @intval($this->get_var('waktu'));
		$idmak = @intval($this->get_var('idmak'));
		$pid = @intval($this->get_var('pid'));
		$doc_id = @intval($this->get_var('doc_id'));
		$is_family = $this->get_var('is_family');
		
		$tpl->defineDynamicBlock('row');
		$this->_fill_header($base,$regpid,$tpl);
		
		switch($waktu)
		{
			case 1:
				$vwaktu = "LUNCH";
				break;
			case 2:
				$vwaktu = "DINNER";
				break;
			case 3:
				$vwaktu = "BREAKFAST";
				break;

			case 4:
				$vwaktu = "SNACK PAGI";
				break;

			case 5:
				$vwaktu = "SNACK SIANG";
				break;

			case 6:
				$vwaktu = "SNACK MALAM";
				break;

			default:
				$vwaktu = "";
		}
		$sql = "SELECT  f.name || '-' ||e.nama as nama, d.jumlah, d.mdid 
						FROM makanan a			
							LEFT JOIN makanan_d d on (d.idmak=a.idmak)
							LEFT JOIN mst_menu e on (e.mid=d.mid)
							LEFT JOIN mst_menu_cat f on (e.menu_cat_id=f.menu_cat_id)
						WHERE a.regpid='$regpid'
							--AND d.is_billing IS NULL
							--AND d.is_family IS NULL
							--AND ((d.waktu_d IS NULL AND e.waktu='$waktu') OR (d.waktu_d IS NOT NULL AND d.waktu_d='$waktu'))
							AND d.waktu_d = '$waktu'
							--AND a.idmak='$idmak'";
		$sql .= ($is_family=='t')?" AND d.is_family='t'":" AND d.is_family IS NULL";
		$sql .= " ORDER BY d.create_time
						";
		//echo "<pre>".$sql."</pre>";
		/* TERA NAVBAR */
		foreach($this->P as $k => $v){
	      		$add_link .= "&".$k."=".$v;
	  }  
    $link .= "mod=report_usg&cmd=report_usg_list".$add_link;
	  global $QUERY_STRING;
	  $QUERY_STRING = $link; 
		
		$p = new TeraNavbar($base,'baris');

	  $maxnum = 10;
		$rs = $p->Execute($sql,$maxnum,$maxnum);
		$l = "";
		$links = $p->getlinks("all", "on");
		for ($y = 0; $y < count($links); $y++)
		{
			$l .= $links[$y] . "&nbsp;&nbsp;";
		}
		$tpl->assign('PREVNEXT',$l);
	
		$i=@intval($this->get_var('baris') * $maxnum);
	
		if($rs->EOF) 
		{
			$tpl->assign('PREVNEXT',"");
			$tpl->assign('row','<div class="tableTitle" style="margin: 0pt;">'.$base->getLang('Data Tidak Ada').'</div>');
		}
		/* END TERA NAVBAR */
		
					
		while(!$rs->EOF) 
		{			
			$tpl->assignDynamic('row', array(
				'VNO' => ++$no,
				'VMAKANAN' => $rs->fields['nama'],
				'VJUMLAH' => $rs->fields['jumlah'],
				'VTANGGAL'=>$d->dbtstamp2string(substr($rs->fields['tanggal'],0,10)),
				'VJAM' =>substr($rs->fields['tanggal'],11,5),
				'VEDIT' => $edit,
				'VMDID' => $rs->fields['mdid'],
			));
			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
		$sql2 = "SELECT (CASE WHEN a.is_inpatient='f' THEN to_char(a.lahir_bebas, 'DD Mon YYYY') 
													ELSE to_char(b.date_birth, 'DD Mon YYYY') END) AS date_birth
										--, to_char(AGE(DATE(NOW()),DATE(date_birth)),'YYYY')::integer as umur
										, AGE(DATE(NOW()),DATE(date_birth)) as umur
						 FROM regpatient a, person b
						 WHERE a.pid=b.pid AND a.regpid=$regpid";
		$rs2 = $base->dbQuery($sql2);
		
		$jumlahMenu = $base->dbGetone("SELECT COUNT(*) FROM makanan_d WHERE idmak = '$idmak' AND waktu_d = '$waktu'");
		
		if($jumlahMenu == 0) $tambah = $base->getLang('Tambah'); else { 
			$tpl->assign('HIDE_ADD', 'display: none;');
			$tambah = $base->getLang('Ubah');
		}

		$tpl->assign(array(
				'VREGPID'	=>	$regpid,
				'VIDMAK' =>$idmak,
				'Umur'			=>$base->getLang('Umur'),
				'Dokter'		=>$base->getLang('Dokter'),
				'Hari/Tanggal'	=>$base->getLang('Hari/Tanggal'),
				'Tgl. Lahir'	=>$base->getLang('Tgl. Lahir'),		
				'No.Registrasi'	=>$base->getLang('No Registrasi'),
				'No.Rekam_Medis'=>$base->getLang('No. Rekam Medis'),
				'Nama Pasien'	=>$base->getLang('Nama Pasien'),
				'Alamat'		=>$base->getLang('Alamat'),
				'Info Ruang Inap'=>$base->getLang('Info Ruang Inap'),
				'List Makanan Pasien'=>$base->getLang('List Makanan Pasien'),
				'TANGGAL'		=>$base->getLang('TANGGAL'),
				'JAM'			=>$base->getLang('jam'),
				'Tutup'			=>$base->getLang('Tutup'),
				'Makanan'	=>	$base->getLang('Makanan'),
				'MAKANAN_PASIEN'	=>	$base->getLang('MAKANAN PASIEN'),
				'Jumlah'	=>	$base->getLang('Jumlah'),
				'NO'		=>	$base->getLang('No.'),
				'Tanggal'	=>	$base->getLang('Tanggal'),
				'TAMBAH'	=>	$tambah,
				'TUTUP'	=>	$base->getLang('Tutup'),
				'Breakfast' => $base->getLang('Sarapan'),
				'Lunch' => $base->getLang('Makan Siang'),
				'Dinner' => $base->getLang('Makan Malam'),
				'VWAKTU' => $vwaktu,
				'VWAKTU2' => $waktu,
				'VDOC_ID' => $doc_id,
				'VPID' => $pid,
				'VTGL_LHR' => $rs2->fields['date_birth'],
				'UMUR'	=> $rs2->fields['umur'],
				'IS_FAMILY'	=> $is_family,
			));
		
		$this->tpl = $tpl;
	}



  // ===================== OLD FUNCTION GTU LOHHHH ====================== //
  
  /*
  function sub_makanan_list($base)/*{{{
  {
		$d = new dateparse;
    $tpl = $base->_get_tpl('patient_makanan.html');
    $tpl->defineDynamicBlock('row');
		$regpid=@intval($this->get_var('regpid'));
	  $this->_fill_header($base,$regpid,$tpl);	
    //----------- data row
		$sqlr="SELECT * FROM makanan a WHERE a.regpid='$regpid' ";
		$rsr = $base->dbquery($sqlr);
		
    if($rsr->EOF)
		{
			$tpl->assign(array(
									'row'=>'',
									'KOSONG'=>"<tr bgcolor=\"#DEE0E0\"><td align=\"center\" colspan=\"7\">".$base->getLang('Data Tidak ditemukan')."&nbsp;</td></tr>",
									'MAKANAN PASIEN'=>$base->getLang('Makanan Pasien'),
									'No.Registrasi'	=>$base->getLang('No Registrasi'),
									'No.Rekam_Medis'=>$base->getLang('No. Rekam Medis'),
									'Nama Pasien'	=>$base->getLang('Nama Pasien'),
									'Alamat'		=>$base->getLang('Alamat'),
									'Info Ruang Inap'=>$base->getLang('Info Ruang Inap'),
									'List Makanan Pasien'=>$base->getLang('List Makanan Pasien'),
									'TANGGAL'		=>$base->getLang('TANGGAL'),
									'JAM'			=>$base->getLang('jam'),
									'NO MENU'		=>$base->getLang('no menu'),
									'DOKTER'		=>$base->getLang('dokter'),
									'RUANGAN'		=>$base->getLang('ruangan'),
									'Menu Baru'		=>$base->getLang('menu baru'),
									'Tutup'			=>$base->getLang('tutup'),
									));
		}
    else
    {
			$tpl->assign('KOSONG','');
		}
    
		$no='1';
		while(!$rsr->EOF)
		{
      $tpl->assignDynamic('row',array(
            'VNO'=>$no,
            'VIDMAK'=>$rsr->fields['idmak'],
						'DATE'=>$d->dbtstamp2string(substr($rsr->fields['tanggal'],0,10)),
            'JAM' =>substr($rsr->fields['tanggal'],11,5),
						'VNOMENU'=>'MKN'.str_pad((intval($rsr->fields['idmak'])+1),6,'0',STR_PAD_LEFT),
						'VDOKTER'=>$this->_get_doctor_name($base,$rsr->fields['doc_id']),
						'VRUANGAN'=>$this->_get_bed_name($base,$rsr->fields['hbid']),
						));
				$tpl->parseConcatDynamic('row');
				$rsr->moveNext();
				$no++;
		}

    $this->tpl = $tpl;
  }/*}}}*/
  
  // ==================== END OF OLD FUNCTION ==================== //

  
  function sub_detail_menu($base)/*{{{*/
  {
  	//$base->db->debug = true;  	
    $d= new dateparse;    	
	$tpl = $base->_get_tpl('detail_menu.html');	
	$tpl->defineDynamicBlock('row');
	$tpl->defineDynamicBlock('row2');
	$idmak=$this->get_var('idmak'); 
	$tpl->assign('VIDMAK',$idmak);
	
	//print '<font color=blue>ID MAKANAN : ' . $idmak . '</font>';
	$sql="SELECT * FROM makanan_d WHERE idmak='{$idmak}'";
    	$rs=$base->dbquery($sql);
    	$family = $this->get_var('fam');
    	
	$no='1';$tot=0;
    	if(!$rs->EOF){    		
    		while(!$rs->EOF){
      			$menu_name="SELECT mmc.name  || ' - ' || mm.nama FROM mst_menu mm 
						LEFT JOIN mst_menu_cat mmc ON mmc.menu_cat_id = mm.menu_cat_id 
						WHERE mid ='{$rs->fields['mid']}'";
	      		$tpl->assignDynamic('row2',array(
	            		'VNO'  => $no,
	            		'VITEM'=> $base->dbGetOne($menu_name),
	            		//'VHARGA'=>$rs->fields['harga_sat'],
	            		'VJUMLAH'=>$rs->fields['jumlah'],
	            		//'VSUB' =>$rs->fields['sub_tot'],
	            	));
	      		$no++;
	      		$tot+=$rs->fields['sub_tot'];
	      		$tpl->parseConcatDynamic('row2');
	      		$rs->moveNext();
	    	}
	}
	else{
		//echo"GAK ADA DATA";
		$tpl->assign('row2',"");
	}	    
    
    	$sql="SELECT * FROM makanan WHERE idmak='{$idmak}'";
    	$rs=$base->dbquery($sql);
    	$regpid	= $rs->fields['regpid'];	
	// $this->_fill_header($base,&$regpid,&$tpl);	    
    	$tpl->assign(array(
		'VTGL'  => $d->dbtstamp2string(substr($rs->fields['tanggal'],0,10)),
          	'VJAM'  => substr($rs->fields['tanggal'],11,5),
          	'VRUANG'=> $this->_get_bed_name($base,$rs->fields['hbid']),
          	'VMENU' => 'MKN'.str_pad((intval($rs->fields['idmak'])+1),6,'0',STR_PAD_LEFT),
          	'VTOTAL'=> $tot,
          	'VIDMAK'=> $idmak,
          	'VDIS'=>($rs->fields['is_billed']=='t')?'disabled':'',
	));       
  
  	/////////////////////////////////////////////////////////////////////////////////
  	
    	$bill_stat=$base->dbGetOne("SELECT bill_status FROM regpatient WHERE regpid=$regpid");
    	if($bill_stat=='2'){
     		$tpl=die("<h3><center><br><br><font color=red><b>ANDA TIDAK BISA MENAMBAHKAN ITEM MAKANAN,<BR>TAGIHAN SUDAH DIKONFIRMASI OLEH BAGIAN KEUANGAN<BR><br>SILAHKAN HUBUNGI BAGIAN KEUANGAN</b></font><br><br><input type=button class=buttoms value=Tutup onclick=window.close()></center></h3>");
    	}
    	else{
		//$tpl = $base->_get_tpl('patient_menu_baru.html');
    	}
			
	$errmsg	= $this->page_msg;
    	$numitem = 0;
	$pid = $this->get_var('pid');
	$this->_fill_header($base,$regpid,$tpl);	
	
    	$item   = $this->get_var('item');
    	$mid    = $this->get_var('mid');
    	$idmak  = $this->get_var('idmak');
    
    	if($item=='baru'||$item=='edit')
    		unset($_SESSION['makan']); 
    
    	if($item=='edit'){
      		$sql="SELECT * FROM makanan_d WHERE idmak='{$idmak}' ORDER BY mdid";
      		$rs=$base->dbquery($sql);
      		$no=0;
      		while(!$rs->EOF){  
	        	$rs1=$base->dbquery("SELECT nama,harga FROM mst_menu WHERE mid='{$rs->fields['mid']}'");
	        	$_SESSION['makan'][$no]['mid']=$rs->fields['mid'];
	        	$_SESSION['makan'][$no]['nama']=$rs1->fields['nama'];
	        	$_SESSION['makan'][$no]['jumlah']=$rs->fields['jumlah'];
	        	$_SESSION['makan'][$no]['harga_sat']=$rs1->fields['harga'];
	        	$_SESSION['makan'][$no]['sub_tot']=$rs->fields['jumlah']*$rs1->fields['harga'];
	        	$no++;
	        	$rs->moveNext();
      		}
    	}    
    	if($item=='pilih')    
		{   //pilih dr popup
      		
			//print '<br><font color=red>MID : ' . $mid . '</font>';
			
			//$base->db->debug=true;
			$sql="SELECT * FROM mst_menu WHERE mid='{$mid}'";
      		$rs=$base->dbquery($sql);

      		$tpl->assign(array(
      			'VMID'    =>$mid,
            		'VNMITEM' =>$rs->fields['nama'],
            		'VJML'    => '1',
			'Makanan Pasien'=>$base->getLang('Makanan Pasien'),
			'No.Registrasi'	=>$base->getLang('No Registrasi'),
			'Nama Pasien'	=>$base->getLang('Nama Pasien'),
			'Info Ruang Inap'=>$base->getLang('Info Ruang Inap'),
			'List Item Menu Baru'=>$base->getLang('List Item Menu Baru'),
			'Nama_Item'		=>$base->getLang('Nama Item'),
			'Harga'			=>$base->getLang('Harga'),
			'Jumlah'		=>$base->getLang('Jumlah'),
			'Nama Menu'		=>$base->getLang('Nama Menu'),
			'Tutup'			=>$base->getLang('tutup'),
			'Simpan Data'	=>$base->getLang('Simpan'),
			'Pilihan Item'	=>$base->getLang('Pilihan Item'),
			'Harap Pilih Item'	=>$base->getLang('Harap Pilih Item'),
			'Simpan Data'		=>$base->getLang('Simpan Data'),
			'Simpan'			=>$base->getLang('Simpan'),
            	));
    	}
    	else{
      		$tpl->assign(array(
            		'VMID'    =>'',
            		'VNMITEM' =>'',
            		'VJML'    =>'',
			'Makanan Pasien'=>$base->getLang('Makanan Pasien'),
			'No.Registrasi'	=>$base->getLang('No Registrasi'),
			'Nama Pasien'	=>$base->getLang('Nama Pasien'),
			'Info Ruang Inap'=>$base->getLang('Info Ruang Inap'),
			'List Item Menu Baru'=>$base->getLang('List Item Menu Baru'),
			'Nama_Item'		=>$base->getLang('Nama Item'),
			'Harga'			=>$base->getLang('Harga'),
			'Jumlah'		=>$base->getLang('Jumlah'),
			'Nama Menu'		=>$base->getLang('Nama Menu'),
			'Tutup'			=>$base->getLang('tutup'),
			'Simpan Data'	=>$base->getLang('Simpan'),
			'Pilihan Item'	=>$base->getLang('Pilihan Item'),
			'Harap Pilih Item'	=>$base->getLang('Harap Pilih Item'),
			'Simpan Data'		=>$base->getLang('Simpan Data'),
			'Simpan'			=>$base->getLang('Simpan'),
            	));
    	}
	    
    	if($item=='remove')    {//hapus
		@intval($cur_mid=$_SESSION['makan'][$this->get_var('key')]['mid']);
		$mdid = $base->dbGetOne("select mdid from makanan_d where idmak=$idmak AND mid=$cur_mid");
		if($mdid!=""){
			$cek = $base->dbGetOne($sql="select bpid from bill_patient_row where regpid=$regpid AND bill_id=$mdid AND bphid=26");
			if($cek!=''){
				$pesan="Item ini tidak bisa dihapus karena pembayaran pasien telah selesai dilakukan ! \\n\\nHarap konfirmasi dengan bagian keuangan dan bagian kasir";
				die("<script language='javascript'>window.alert('".$pesan."');document.location='?mod=makanan&cmd=detail_menu&&idmak=".$idmak."&".MYSID."';</script>");
			}
		}

      		unset($_SESSION['makan'][$this->get_var('key')]);
      		if(count($_SESSION['makan'])==0)
      			unset($_SESSION['makan']);
    		}
    
	    	if($item=='insert')    {//insert ke session
	      		$banyak=$this->get_var('banyak');
	      		$ada=false;
	      		$no=0;
	      		if(is_array($_SESSION['makan'])){
	        		ksort($_SESSION['makan']);
	        		reset($_SESSION['makan']);
	        	foreach($_SESSION['makan'] as $k=>$v){
	          		if($mid==$_SESSION['makan'][$k]['mid']){
	            			$_SESSION['makan'][$k]['jumlah']+=$banyak;
	            			$_SESSION['makan'][$k]['is_employee']="";
	            			$_SESSION['makan'][$k]['is_billing']="";
	            			$_SESSION['makan'][$k]['sub_tot']=$_SESSION['makan'][$k]['jumlah']*$_SESSION['makan'][$k]['harga_sat'];
	            			$ada=true;
	          		}
	          		$no=$k+1;
	        	}
	      	}
	      	if(!$ada){
	        	$sql="SELECT * FROM mst_menu WHERE mid='{$mid}'";
	        	$rs=$base->dbquery($sql);
	        	$_SESSION['makan'][$no]['mid']=$mid;
	        	$_SESSION['makan'][$no]['nama']=$rs->fields['nama'];
	        	$_SESSION['makan'][$no]['jumlah']=$banyak;
	        	$_SESSION['makan'][$no]['harga_sat']=$rs->fields['harga'];
	        	$_SESSION['makan'][$no]['sub_tot']=$rs->fields['harga']*$banyak;
	      	}
    	}
    	$tpl->assign('DISPLAY2',"");
    	$s_item=$_SESSION['makan'];
    	if(is_array($s_item)){
    		$tpl->assign('DISPLAY',"");
    		$tpl->assign('DISPLAY2',"none");
      		$i=1;$tot=0;
      		foreach($s_item as $k=>$v){
        		$tpl->assignDynamic('row',array(
              			'VNO'   =>$i,
              			'VITEM' =>$v['nama'],
		              	'VHARGA'=>$v['harga_sat'],
		              	'VJUMLAH'=>$v['jumlah'],
		              	'VSUB'  =>$v['sub_tot'],
		              	'VKEY'  =>$k,
		              	'VIDMAK'=>$idmak,
			));
        		$tot+=$v['sub_tot'];
        		$i++;
        		$tpl->parseConcatDynamic('row');
      		}      
    	}
    	else{
      		$tpl->assign('row','');
      		$tpl->assign('DISPLAY',"none");      		
    	}
    
    	$tpl->assign(array(
            'VTOTAL'=>intval($tot),
            'VNUM'=>count($_SESSION['makan']),
            'VIDMAK'=>$idmak,
        ));
    
    	//$base->db->debug = true;
    	//add into db
    	if($item=='add'){      		 
    		$tpl->assign('DISPLAY2',"");
      		$sql ="SELECT * FROM makanan_d WHERE 1=2";
      		$rs  = $base->dbquery($sql);            		
      		if(count($_SESSION['makan'])>0){
	      			//echo "> 0";
	        		ksort($_SESSION['makan']);
	        		reset($_SESSION['makan']);
	        		foreach($_SESSION['makan'] as $k=>$v){
	        			//echo"<pre>";
	        			//print_r($_SESSION['makan']);	        			
	        			//echo"</pre>";
	          			$_SESSION['makan'][$k]['idmak']=$idmak;
	          			$sql = $base->db->getInsertSQL($rs,$_SESSION['makan'][$k]);
	          			$ok  = $base->dbquery($sql);
	          		if(!$ok)
	          			break;
	        	}
        	}
        	else{
        		echo "= 0";
        	}
        	$base->db->commitTrans();
        	unset($_SESSION['makan']);        	
        	//die();
        	/*die("<script language=\"JavaScript\">alert('Data Tersimpan');window.opener.location.reload('?mod=makanan&cmd=detail_menu&".MYSID."');</script>");      	
			
			*/
        	die("<script language=\"JavaScript\">alert('Data Tersimpan');window.location.replace('?mod=makanan&cmd=detail_menu&regpid=$regpid&idmak=$idmak&".MYSID."');</script>");      	
        	
    	}
	$tpl->assign(array(
		'Simpan'=>$base->getLang('Simpan'),
		'No.'=>'No.',
		'nama item'=>$base->getLang('nama item'),
		'harga'=>$base->getLang('Harga'),
		'Jumlah'=>$base->getLang('Jumlah'),
		'MAKANAN PASIEN'=>$base->getLang('Makanan Pasien'),
		'sub total'=>$base->getLang('sub total'),
	));    
	
	$this->tpl = $tpl;

  }/*}}}*/
//==========================================================================

  function sub_menu_baru($base)/*{{{*/
  {
	$regpid		= $this->get_var('regpid');	
    	$bill_stat=$base->dbGetOne("SELECT bill_status FROM regpatient WHERE regpid=$regpid");
    	if($bill_stat=='2'){
     		$tpl=die("<h3><center><br><br><font color=red><b>ANDA TIDAK BISA MENAMBAHKAN ITEM MAKANAN,<BR>TAGIHAN SUDAH DIKONFIRMASI OLEH BAGIAN KEUANGAN<BR><br>SILAHKAN HUBUNGI BAGIAN KEUANGAN</b></font><br><br><input type=button class=buttoms value=Tutup onclick=window.close()></center></h3>");
    	}
    	else{
		$tpl = $base->_get_tpl('patient_menu_baru.html');
    	}
		
		$tpl->defineDynamicBlock('row');
		
		
		// =========================== BEGIN FORM KETERANGAN ================ //
		
		
		$id_login=$_SESSION['userdata']->login_id;
		$sql_cek="SELECT A.login_name FROM web_users A WHERE A.login_id='$id_login'";
		$name_login=$base->dbGetOne($sql_cek);
	
		// cek umur pasien & nama dokter
		
		$sql_p="SELECT AGE(cast(cast(date_birth as text) as timestamp)) as umrp,TO_CHAR(date_birth,'DD Mon YYYY') as tgl_lhr,doctor_id FROM person INNER JOIN regpatient ON person.pid=regpatient.pid WHERE regpatient.regpid='$regpid'";
		$rs=$base->dbquery($sql_p);
		$doc_id=$rs->fields['doctor_id'];
		
		// ------
		$sql_pl="SELECT A.name_real FROM person A INNER JOIN emp B ON A.pid=B.pid WHERE A.pid='$doc_id'";
		$name_dok=$base->dbGetOne($sql_pl);
		
		
		
		$tpl->assign(array(
				'id_login'		=>$id_login,
				'Nama_Login'	=>$name_login,
				'Tutup'			=>$base->getLang('tutup'),
				'Keterangan'	=>$base->getLang('Keterangan'),
				'Pasien Baru'	=>$base->getLang('Pasien Baru'),
				'Perubahan Diet'=>$base->getLang('Perubahan Diet'),
				'Pasien Pindah Kamar'=>$base->getLang('Pasien Pindah Kamar'),
				'Pasien Pulang' =>$base->getLang('Pasien Pulang'),				
				'Pasien Puasa'  =>$base->getLang('Pasien Puasa'),
				'Konsul Gizi'	=>$base->getLang('Konsul Gizi'),
				'Diagnosa'		=>$base->getLang('Diagnosa'),
				'Diet'			=>$base->getLang('Diet'),
				'Perawat'		=>$base->getLang('Perawat'),
				'Simpan'		=>$base->getLang('Simpan'),
				'Tutup'			=>$base->getLang('Tutup'),	
				'Nama Menu'		=>$base->getLang('Nama Menu'),
				'Pesan Makanan'	=>$base->getLang('Pesan Makanan'),				
									));


		
		
		// ========================== END FORM KETERANGAN ===================== //
		
		
		
		
		// ============ BEGIN AMBIL VARIABEL ======================= //
		
		$p[0]=$this->get_var('check_num');
		$p[1]=$this->get_var('check_num2');
		$p[2]=$this->get_var('check_num3');
		$p[3]=$this->get_var('check_num4');
		$p[4]=$this->get_var('check_num5');
		$p[5]=$this->get_var('check_num6');
		
		$text_diet=$this->get_var('text_diet');
		$text_diag=$this->get_var('text_diag');
		$com_in=$this->get_var('com_in',0);
		
		$p2=array();
		$b=0;
		for($a=0;$a<=5;$a+=1)
		{
			if($p[$a]==0)
				continue;
			else
			{
				$p2[$b]=$p[$a];
				$b+=1;
			}
		}
		
		//die();
		
		// -------------------- FASILITAS EDIT DATA BARU --------------------------- //
		
		
		
		$tpl->assign(array(
			'VAL'=>0,
			'VAL2'=>0,
			'VAL3'=>0,
			'VAL4'=>0,
			'VAL5'=>0,
			'VAL6'=>0,
			'text_diag'=>'',
			'text_diet'=>'',
			));
		
		$id_mark2=$this->get_var('idmak');
		if($id_mark2!='')
		{
			$sq_tmp="SELECT A.diagnosa,A.diet,A.keterangan FROM makanan A WHERE A.idmak='$id_mark2'";
			$rs_tmp=$base->dbquery($sq_tmp);
		
			$hasil_ket=$rs_tmp->fields['keterangan'];
			$hasil_diag=$rs_tmp->fields['diagnosa'];
			$hasil_diet=$rs_tmp->fields['diet'];
			
			
			$tpl->assign('text_diag',$hasil_diag);
			$tpl->assign('text_diet',$hasil_diet);
			
			if($hasil_ket!=NULL)
			{
				$arr_=unserialize($hasil_ket);
				$ket1='';
				
				while(list($key,$val)=each($arr_))
				{
					if($val=='1')
					{
						$tpl->assign(array(
							'checked1'=>'checked',
							'VAL'=>1,
							));
					}
																
					if($val=='2')
					{
						$tpl->assign(array(
							'checked2'=>'checked',
							'VAL2'=>2,
							));
					}
					
						
					if($val=='3')
					{
						$tpl->assign(array(
							'checked3'=>'checked',
							'VAL3'=>3,
							));
					}
					
						
					if($val=='4')
					{
						$tpl->assign(array(
							'checked4'=>'checked',
							'VAL4'=>4,
							));
					}
					
						
						
					if($val=='5')
					{
						$tpl->assign(array(
							'checked5'=>'checked',
							'VAL5'=>5,
							));
							
					}
											
							
					if($val=='6')
					{
						$tpl->assign(array(
							'checked6'=>'checked',
							'VAL6'=>6,
							));
					}
					
										
				} // END OF WHILE
				
			}
		
		}
					
		// -------------------- END FASILITAS EDIT DATA BARU --------------------------- //
		
		
		
	$errmsg	= $this->page_msg;
    $numitem = 0;
	$pid = $this->get_var('pid');
    
	$this->_fill_header($base,$regpid,$tpl);	
	
    $item   = $this->get_var('item');
    $mid    = $this->get_var('mid');
    $idmak  = $this->get_var('idmak');
    
    if($item=='baru'||$item=='edit')unset($_SESSION['makan']); 
    
    if($item=='edit')
    {
      $sql="SELECT * FROM makanan_d WHERE idmak='{$idmak}' ORDER BY mdid";
      $rs=$base->dbquery($sql);
      $no=0;
      while(!$rs->EOF)
      {  
        $rs1=$base->dbquery("SELECT nama,harga FROM mst_menu WHERE mid='{$rs->fields['mid']}'");
        $_SESSION['makan'][$no]['mid']=$rs->fields['mid'];
        $_SESSION['makan'][$no]['nama']=$rs1->fields['nama'];
        $_SESSION['makan'][$no]['jumlah']=$rs->fields['jumlah'];
        $_SESSION['makan'][$no]['harga_sat']=$rs1->fields['harga'];
        $_SESSION['makan'][$no]['sub_tot']=$rs->fields['jumlah']*$rs1->fields['harga'];
        $no++;
        $rs->moveNext();
      }
    }
    
    if($item=='pilih')//pilih dr popup
    {
      $sql="SELECT * FROM mst_menu WHERE mid='{$mid}'";
      $rs=$base->dbquery($sql);

      $tpl->assign(array(
            'VMID'    =>$mid,
            'VNMITEM' =>$rs->fields['nama'],
            'VJML'    => '1',
			'Makanan Pasien'=>$base->getLang('Makanan Pasien'),
			'No.Registrasi'	=>$base->getLang('No Registrasi'),
			'Nama Pasien'	=>$base->getLang('Nama Pasien'),
			'Info Ruang Inap'=>$base->getLang('Info Ruang Inap'),
			'List Item Menu Baru'=>$base->getLang('List Item Menu Baru'),
			'Nama_Item'		=>$base->getLang('Nama Item'),
			'Harga'			=>$base->getLang('Harga'),
			'Jumlah'		=>$base->getLang('Jumlah'),
			'Nama Menu'		=>$base->getLang('Nama Menu'),
			'Tutup'			=>$base->getLang('tutup'),
			'Simpan Data'	=>$base->getLang('Simpan'),
			'Pilihan Item'	=>$base->getLang('Pilihan Item'),
			'Harap Pilih Item'	=>$base->getLang('Harap Pilih Item'),
			'Simpan Data'		=>$base->getLang('Simpan Data'),
			'Simpan'			=>$base->getLang('Simpan'),
            ));
    }
    else
    {
      $tpl->assign(array(
            'VMID'    =>'',
            'VNMITEM' =>'',
            'VJML'    =>'',
			'Makanan Pasien'=>$base->getLang('Makanan Pasien'),
			'No.Registrasi'	=>$base->getLang('No Registrasi'),
			'Nama Pasien'	=>$base->getLang('Nama Pasien'),
			'Info Ruang Inap'=>$base->getLang('Info Ruang Inap'),
			'List Item Menu Baru'=>$base->getLang('List Item Menu Baru'),
			'Nama_Item'		=>$base->getLang('Nama Item'),
			'Harga'			=>$base->getLang('Harga'),
			'Jumlah'		=>$base->getLang('Jumlah'),
			'Nama Menu'		=>$base->getLang('Nama Menu'),
			'Tutup'			=>$base->getLang('tutup'),
			'Simpan Data'	=>$base->getLang('Simpan'),
			'Pilihan Item'	=>$base->getLang('Pilihan Item'),
			'Harap Pilih Item'	=>$base->getLang('Harap Pilih Item'),
			'Simpan Data'		=>$base->getLang('Simpan Data'),
			'Simpan'			=>$base->getLang('Simpan'),
            ));
    }
    
    if($item=='remove')//hapus
    {
		@intval($cur_mid=$_SESSION['makan'][$this->get_var('key')]['mid']);
		$mdid = $base->dbGetOne("select mdid from makanan_d where idmak=$idmak AND mid=$cur_mid");
		$cek = $base->dbGetOne($sql="select bpid from bill_patient_row where regpid=$regpid AND bill_id=$mdid AND bphid=26");
		if($cek!='')
		{
			$pesan="Item ini tidak bisa dihapus karena pembayaran pasien telah selesai dilakukan ! \\n\\nHarap konfirmasi dengan bagian keuangan dan bagian kasir";
			die("<script language='javascript'>window.alert('".$pesan."');document.location='?mod=makanan&cmd=detail_menu&&idmak=".$idmak."&".MYSID."';</script>");
		}

      unset($_SESSION['makan'][$this->get_var('key')]);
      if(count($_SESSION['makan'])==0)unset($_SESSION['makan']);
    }
    
    if($item=='insert')//insert ke session
    {
      $banyak=$this->get_var('banyak');
      $ada=false;
      $no=0;
      if(is_array($_SESSION['makan']))
      {
        ksort($_SESSION['makan']);
        reset($_SESSION['makan']);
        foreach($_SESSION['makan'] as $k=>$v)
        {
          if($mid==$_SESSION['makan'][$k]['mid'])
          {
            $_SESSION['makan'][$k]['jumlah']+=$banyak;
            $_SESSION['makan'][$k]['sub_tot']=$_SESSION['makan'][$k]['jumlah']*$_SESSION['makan'][$k]['harga_sat'];
            $ada=true;
          }
          $no=$k+1;
        }
      }
      if(!$ada)
      {
        $sql="SELECT * FROM mst_menu WHERE mid='{$mid}'";
        $rs=$base->dbquery($sql);
        $_SESSION['makan'][$no]['mid']=$mid;
        $_SESSION['makan'][$no]['nama']=$rs->fields['nama'];
        $_SESSION['makan'][$no]['jumlah']=$banyak;
        $_SESSION['makan'][$no]['harga_sat']=$rs->fields['harga'];
        $_SESSION['makan'][$no]['sub_tot']=$rs->fields['harga']*$banyak;
      }
    }
    
    $s_item=$_SESSION['makan'];
    if(is_array($s_item))
    {
      $i=1;$tot=0;
      foreach($s_item as $k=>$v)
      {
        $tpl->assignDynamic('row',array(
              'VNO'   =>$i,
              'VITEM' =>$v['nama'],
              'VHARGA'=>$v['harga_sat'],
              'VJUMLAH'=>$v['jumlah'],
              'VSUB'  =>$v['sub_tot'],
              'VKEY'  =>$k,
              'VIDMAK'=>$idmak,
              ));
        $tot+=$v['sub_tot'];
        $i++;
        $tpl->parseConcatDynamic('row');
      }
      
    }
    else
    {
      $tpl->assign('row','');
    }
    
    $tpl->assign(array(
            'VTOTAL'=>intval($tot),
            'VNUM'=>count($_SESSION['makan']),
            'VIDMAK'=>$idmak,
            ));
    
    //$base->db->debug = true;
    //add into db
    if($item=='add')
    {
      $sql="SELECT doctor_id,current_bed_nr FROM regpatient WHERE regpid='{$regpid}'";
      $rs=$base->dbquery($sql);
      
	  
      $data=$data1=array();
      $data['regpid']=$regpid;
      $data['doc_id']=$rs->fields['doctor_id'];
      $data['hbid']  =$rs->fields['current_bed_nr'];
      $data['create_id']=$_SESSION['userdata']->login_id;
	  $data['keterangan']=serialize($p2);
	  $data['diagnosa']=$text_diag;
	  $data['diet']=$text_diet;
		
	  $id_o=$_SESSION['userdata']->login_id;
	  $arr_ket=serialize($p2);
	  	  
      $base->kcfg['soft_error'] = true;
      $base->db->BeginTrans();
      
      if($idmak!='')
      {
	  	$sq_update="UPDATE makanan SET modify_id='$id_o',diet='$text_diet',diagnosa='$text_diag',keterangan='$arr_ket'
				 WHERE idmak='{$idmak}'";
		$hsl=$base->dbquery($sq_update);
		
        $sql= "DELETE FROM makanan_d WHERE idmak='{$idmak}'";
        $ok = $base->dbquery($sql);
      }
      else
      {  
        $sql="SELECT * FROM makanan WHERE 1=2";
        $rs  = $base->dbquery($sql);
        $sql = $base->db->getInsertSQL($rs,$data);
      
        $ok  = $base->dbquery($sql);
      
        $idmak=$base->dbGetOne("SELECT currval('makanan_idmak_seq')");
      }
      
                         
      $sql ="SELECT * FROM makanan_d WHERE 1=2";
      $rs  = $base->dbquery($sql);
      
      if($ok)
      {
      	if(count($_SESSION['makan'])>0){
      		//echo "> 0";
        	ksort($_SESSION['makan']);
        	reset($_SESSION['makan']);
        	foreach($_SESSION['makan'] as $k=>$v)
        	{
          		$_SESSION['makan'][$k]['idmak']=$idmak;
          		$sql = $base->db->getInsertSQL($rs,$_SESSION['makan'][$k]);
          		$ok  = $base->dbquery($sql);
          		if(!$ok)break;
        	}
        }
        else{
        	//echo "= 0";
        }
      }
      //die();
      if (!$ok)
      {
        $errmsg = $base->db->errorMsg();
        $tpl = $base->getMessagePage($base->getLang('Error: ').$errmsg);
        $base->db->rollbackTrans();
      }
      else
      {
        $base->db->commitTrans();
        unset($_SESSION['makan']);
        die("<script language=\"JavaScript\">window.opener.location.reload();alert('Data Tersimpan');window.close();</script>");
      }

      $this->kcfg['soft_error'] = false;
    }
	
	$tpl->assign(array(
		'Simpan'=>$base->getLang('Simpan'),
		'No.'=>'No.',
		'nama item'=>$base->getLang('nama item'),
		'harga'=>$base->getLang('Harga'),
		'Jumlah'=>$base->getLang('Jumlah'),
		'MAKANAN PASIEN'=>$base->getLang('Makanan Pasien'),
		'sub total'=>$base->getLang('sub total'),
		));
		
   	$this->tpl = $tpl;

	}/*}}}*/
	
	
	// -------------------------- SELECT MENU NEW ----------------------------- //
	
	
	function sub_popup_select_item_new($base)/*{{{*/
  {
    	$tpl = $base->_get_tpl('select_menu.html');
    	$tpl->defineDynamicBlock(array('row'));
		
		//$base->db->debug=true;
		$idmak=$this->get_var('idmak');
		
		//print '<font color=red>ID MAK' . $idmak . '</font><br>';
		$keyw = strtolower($this->get_var('keyw',''));
		$sql = "SELECT * FROM mst_menu WHERE lower(nama) like '%%{$keyw}%%'";
		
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
    		$tpl->assign('PREVNEXT','');
    	

    	if ($rs->EOF)
    	{
      		$tpl->assign('row','<tr><td colspan="4" bgcolor="#E0E4E4" align="center"><B>'.$base->getLang('Item Tidak Tersedia').' !</B></td></tr>');
    	}
		
		
    	while (!$rs->EOF)
			{
				$tpl->assignDynamic('row', array(
					'VITEM' =>$rs->fields['nama'] ,
					'VMID'  => $rs->fields['mid'],
					'VREGPID'=>$this->get_var('regpid'),
					'VPID'  =>$this->get_var('pidd'),
					'VIDMAK'=>$idmak,
					'SID'   => MYSID,
					));
					
				$tpl->parseConcatDynamic('row');
					$rs->moveNext();
				
				//$tpl->assign(array(
				//'Nama Item'	=>$base->getLang('nama item'),
				//'Tutup'		=>$base->getLang('tutup'),
				//));
			}
			
    $this->tpl = $tpl;
  }/*}}}*/

	
	
	
	
	// -------------------------- END SELECT MENU NEW ----------------------- //
	
//==========================================================================
/**
     * Display list of menu order by category.
     *
     * @param object $base an instance ob mainpage object.
     *
     * @access public
     * @author Iwan Supratman <deon_tom@yahoo.com>
     * @since 2007/09/7
	 * Update Yuniar Kurniawan, 04 September 2007
     */
	function sub_popup_select_item($base)/*{{{*/
	{
    	//$base->db->debug=true;
		$tpl = $base->_get_tpl('select_menu.html'); 
		
		$tpl -> defineDynamicBlock('legend_entry');
       
        	$tpl1 = & $tpl->defineDynamicBlock('grp');
        	$tpl2 = & $tpl1->defineDynamicBlock('row');
        
        	$legend = array(
            	array(
                	'img'  => 'images/icon/waiting.gif',
                	'desc' => 'Edit Menu'
            	),
            	array(
                	'img'  => 'images/icon/cancel_admission.gif',
                	'desc' => 'Delete Menu'
            	)
        	);

        	$this->assignLegend($tpl, $legend);
		$tpl->assign(array(
                	'MENU_TITLE_LIST' => $base->getLang('Daftar Menu'),
                	'MENU_NO'         => $base->getLang('No.'),
                	'MENU_NAMA'       => $base->getLang('Nama'),
                	'MENU_HARGA'      => $base->getLang('Harga Umum'),
                	'MENU_HARGA_P'    => $base->getLang('Harga Perusahaan'),
                	'TIME'    		  => $base->getLang('Waktu'),
					'MENU_PAKET_ITEM' => $base->getLang('Menu Paket Item'),
					'ITEM_PAKET'	  => $base->getLang('Item Paket'),
                	'MENU_KET'        => $base->getLang('Keterangan'),
                	'MENU_STATUS'     => $base->getLang('Status makanan'),
					'Anda_yakin_akan_menghapus_data_menu' => $base->getLang('Anda yakin akan menghapus data menu'),
            	));

       
        //--ORDER BY mst_menu.menu_cat_id, mst_menu.mid
	// 110681
	$sql = "SELECT 	name AS menu_cat_name, 
			menu_cat_id AS menu_cat_id 
        	FROM mst_menu_cat WHERE is_del='f'
		ORDER BY menu_cat_id";
        
	$res = $base->dbQuery($sql);
        if (!$res->EOF) {
            	
		while(!$res->EOF) {		
			$tpl->assignDynamic('grp', array(
				'MENU_CAT_ID' => $res->fields['menu_cat_id'],
				'MENU_CAT_NAME' => $res->fields['menu_cat_name'],
			));						
			
			$sql2 = "SELECT a.menu_cat_id, 
					a.mid, 
					a.nama,
		        		a.harga,
		        		a.harga_p,
		        		a.keterangan,
		        		a.status,
		        		a.time,
						a.paket_item       				        	
					FROM mst_menu a 
					WHERE a.menu_cat_id = '".$res->fields['menu_cat_id']."'
					AND a.is_del=FALSE
					ORDER BY a.mid
			";			
			$rs2 = $base->dbQuery($sql2);
			$no2=1;
			if($rs2->EOF){
				$tpl1->assignDynamic('row','');
				//$tpl2->parseConcat();
				$tpl1->assignDynamic('row', array(
			                        'VMENU_ROW_BGCOLOR' => "",
			                        'VMENU_NO'          => "",
			                        'VMENU_NAMA'        => "",
			                        'VMENU_HARGA'       => "",
			                        'VMENU_HARGA_P'     => "",
									'VITEM_PAKET'		=> "",
			                        'VMENU_KET'         => "",
			                        'VTIME'             => "",
			                        'VMENU_STATUS'      => "",
			                        'VMENU_MID'         => "",
			                        'BEDIT' 	    => "",
			                        'BDELETE' 	    => "",
									'none'			=> "none",
			                        
			                ));	
			}
			else{
				while(!$rs2->EOF){
					
					$isTersedia = $res->fields['is_tersedia'] == 't' ? true : false ;
					if($rs2->fields['time']=="t")
						$time = "Lunch";
					else
						$time = "Dinner";
					
					$tv=$rs2->fields['paket_item'];
					// Refactor: baca dari mst_menu_item (replace unserialize paket_item)
					$paket = "";
					foreach ($this->_load_paket_items($base, $rs2->fields['mid']) as $b) {
						$paket .= $b . "<br>";
					}
											
					$tpl1->assignDynamic('row', array(
			                        'VMENU_ROW_BGCOLOR' => $isTersedia ? '#EEEEEE' : '#F4BBB5',
			                        'VMENU_NO'          => $no2,
									'none'				=> '',
			                        'VMENU_NAMA'        => $rs2->fields['nama'],
			                        'VMENU_HARGA'       => $this->format_money($base, $rs2->fields['harga']),
			                        'VMENU_HARGA_P'     => $this->format_money($base, $rs2->fields['harga_p']),
			                        'VMENU_KET'         => (empty($paket))?'-':$paket,
			                        'VIDMAK'			=> $this->get_var('idmak'),
									'VMID'				=> $rs2->fields['mid'],
									'VTIME'             => $time,
			                        'VMENU_STATUS'      => $rs2->fields['status'],
			                        'VMENU_MID'         => $rs2->fields['mid'],
			                        'SID'               => MYSID,
			                        'BEDIT' 	    => "<a href=\"#\" onClick=\"NewWindow('?mod=act_konsul_gizi_winpopup&cmd=manage_menu_act_show_edit&mid=".$rs2->fields['mid']."&".MYSID."','','700','515','yes');return false;\">EDIT</a>",
			                        'BDELETE' 	    => "<a href=\"?mod=konsul_gizi_menu&cmd=manage_menu_act_delete&mid=".$rs2->fields['mid']."&".MYSID."\" onClick=\"if(confirm('{Anda_yakin_akan_menghapus_data_menu} \'".$rs2->fields['nama']."\'?')) window.location.replace(this.href);return false;\">DELETE</a>",
			                ));	
			                
					$tpl1->parseConcatDynamic('row');					
					$rs2 -> movenext();				
					$no2++;                
				}	
			}
			$tpl->parseConcatDynamic('grp');
			$tpl2->emptyparsedpage();
	                $res->moveNext();                	                	             
		}
        } 
        else {
            	$tpl->assign('row', '');
        }

        $tpl->assign('PREVNEXT', $nav);


		$tpl->assign(array(
			'KETERANGAN'=>$base->getlang('KETERANGAN'),
			'Tidak_Tersedia'=>$base->getlang('Tidak Tersedia'),
			'Tutup'=>$base->getLang('Tutup'),
			));
		
		// MATI LAMPU
		
		/*		
		$tpl -> defineDynamicBlock('legend_entry');
		$tpl1 = & $tpl->defineDynamicBlock('grp');
		$tpl2 = & $tpl1->defineDynamicBlock('row');		
		$legend = array(
	            array(
	                	'img'  => 'images/icon/waiting.gif',
	                	'desc' => 'Edit Menu'
	            ),
	            array(
	                	'img'  => 'images/icon/cancel_admission.gif',
	                	'desc' => 'Delete Menu'
	            )
	        );
	        
		$keyw = strtolower($this->get_var('keyw',''));
		$this->assignLegend($tpl, $legend);
		$tpl->assign(array(
	                'MENU_TITLE_LIST' => $base->getLang('Daftar Menu'),
	                'MENU_NO'         => $base->getLang('No.'),
	                'MENU_NAMA'       => $base->getLang('Nama'),
	                'MENU_HARGA'      => $base->getLang('Harga Umum'),
	                'MENU_HARGA_P'    => $base->getLang('Harga Perusahaan'),
	                'TIME'    	  => $base->getLang('Waktu'),
	                'MENU_PAKET_ITEM' => $base->getLang('Paket ITem'),
	                'MENU_STATUS'     => $base->getLang('Status makanan'),
					'Anda_yakin_akan_menghapus_data_menu' => $base->getLang('Anda yakin akan menghapus data menu'),
					
	            )
	        );
		$keyw = strtolower($this->get_var('keyw',''));
		$sql = "SELECT 	name AS menu_cat_name, 
			menu_cat_id AS menu_cat_id 
        	FROM mst_menu_cat 
		ORDER BY menu_cat_id";
		
		// Build navigation page links.
	        $navbar = new TeraNavBar($base);
	        $res = $navbar->Execute($sql, $base->kcfg['maxnum'], $base->kcfg['maxnum']);
	        $links = $navbar->getLinks('all', 'on');
	        $nav = '';
	
	        if (!$res->EOF) {
	            	foreach ($links as $link) {
	                	$nav .= $link . '&nbsp;&nbsp;';
			}
	
		        $no = 1 + ($base->kcfg['maxnum'] * ((int)$this->get_var('row', 0)));        		            		
	    		while (!$res->EOF)
	    		{
	    			$tpl->assignDynamic('grp', array(
					'MENU_CAT_ID' => $res->fields['menu_cat_id'],
					'MENU_CAT_NAME' => $res->fields['menu_cat_name'],
				));						
				
	    			//$sql = "SELECT * FROM mst_menu WHERE lower(nama) like '%%{$keyw}%%'";    			
	    			$sql2 = "SELECT mst_menu.* 
						FROM mst_menu 
						WHERE menu_cat_id = ".$res->fields['menu_cat_id']."
						--AND lower(mst_menu.nama) like '%%{$keyw}%%'
						ORDER BY mst_menu.menu_cat_id
				";
	      			$rs2 = $base->dbQuery($sql2);
				if($rs2->EOF)
				{
					$tpl1->assign('row','');
				}
				$no=1;
				while(!$rs2->EOF){
					$isTersedia = $res->fields['is_tersedia'] == 't' ? true : false ;
					
					if($rs2->fields['time']=="t")
						$time = "Lunch";
					else
						$time = "Dinner";
					
					$paket = "";
					foreach ($this->_load_paket_items($base, $rs2->fields['mid']) as $b) {
						$paket .= $b . "<br>";
					}
				    	
				    	
					$tpl1->assignDynamic('row', array(
			                        'VMENU_ROW_BGCOLOR' => $isTersedia ? '#EEEEEE' : '#F4BBB5',
			                        'VMENU_NO'          => $no,
			                        'VMENU_NAMA'        => $rs2->fields['nama'],
			                        'VMENU_HARGA'       => $this->format_money($base, $rs2->fields['harga']),
			                        'VMENU_HARGA_P'     => $this->format_money($base, $rs2->fields['harga_p']),
			                        //'VMENU_KET'         => $rs2->fields['keterangan'],
			                        'VMENU_KET'         => $paket,
			                        'VTIME'             => $time,
			                        'VMENU_STATUS'      => $rs2->fields['status'],
			                        'VMENU_MID'         => $rs2->fields['mid'],
			                        'VREGPID'	    => $this->get_var('regpid'),
					        'VPID'              => $this->get_var('pidd'),
					        'VIDMAK'            => $this->get_var('idmak'),
					        'VMID'              => $rs2->fields['mid'],
			                        'SID'               => MYSID
			                ));										                
					$tpl1->parseConcatDynamic('row');	
					$rs2 -> movenext();
					$no++;                
				}	
				$tpl->parseConcatDynamic('grp');
				$tpl2->emptyparsedpage();
		                $res->moveNext();                	                	             
		  		
		  		$tpl->assign(array(
			  	'Nama Item'	=>$base->getLang('nama item'),
				'Tutup'		=>$base->getLang('tutup'),
			  	));
			}
		}
		$tpl->assign('PREVNEXT', $nav);
		/*if ($res->EOF){
      			$tpl->assign('row','<tr><td colspan="4" bgcolor="#E0E4E4" align="center"><B>'.$base->getLang('Item Tidak Tersedia').' !</B></td></tr>');
    		}*/
			
    $this->tpl = $tpl;
  }/*}}}*/

//==============================private==================
  function _get_bed_name($base,$hcid)/*{{{*/
  {
    if($hcid!='')
    {  
      $sql="SELECT (f.class_name||','||g.room_prefix||g.room_nr||','||h.bed_prefix||h.bed_nr) as namabed 
            FROM hotel_class f,hotel_room g,hotel_bed h 
            WHERE f.hcid=g.hcid AND g.hrid=h.hrid AND h.hbid='{$hcid}'";
      $bed_name=$base->dbGetOne($sql); 
    }
    else 
    {
      $bed_name='none';
    }
    return $bed_name;
  }/*}}}*/

  function _fill_header($base,&$regpid,&$tpl)/*{{{*/
  {
    //--------data header
		$sql= "SELECT a.*,TO_CHAR(a.reg_date,'DD mon YYYY') AS tgl_reg,TO_CHAR(a.reg_date,'HH:mm:ss') AS jam_reg,(select MAX(regpid) from regpatient where pid=a.pid and is_perjanjian ='f')as max_regpid,c.name_real,c.name_marga,c.addr_str,
            (SELECT f.class_name||', '||g.room_prefix||', '||h.bed_prefix FROM hotel_class f,hotel_room g,hotel_bed h WHERE f.hcid=g.hcid AND g.hrid=h.hrid AND h.hbid=a.current_bed_nr) as namabed
            FROM regpatient a,person c
            WHERE a.regpid='{$regpid}' AND a.pid=c.pid";

    $rs = $base->dbquery($sql);
    if ($rs->EOF)
    {
      $this->tpl = $base->getMessagePage($base->getLang('Data registrasi pasien tidak ditemukan'));
      return;
    }

		$tpl->assign(array(
			'VREGPID'		=>$regpid,
			'VPID'			=>$rs->fields['pid'],
      'NOREG' 		=> $this->get_admit_id($rs->fields['regpid']),
      'VNOREG' 		=> $this->get_medical_record_id($rs->fields['pid']),
      'NAME_REAL' => $rs->fields['name_real'],
      'NAME_FAMILY' => $rs->fields['name_marga'],
			'VALT'			=>$rs->fields['addr_str'],
      'RUANG' 		=> $rs->fields['namabed'],
			'VHARI_TGL'	=>$rs->fields['tgl_reg'],
			'VJAM'			=>$rs->fields['jam_reg'],
      'SID' 			=> MYSID,
      ));
  }/*}}}*/
	
	function sub_makanan_edit($base) /*{{{*/
	{
		#$base->db->debug = true;
		$doc_id = $this->get_var('doc_id');
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$is_family = $this->get_var('is_family');
		$doc_id = $this->get_var('doc_id');
		$cek = $this->get_var('cek');
		$text2 = $this->get_var('text2');
		$text3 = $this->get_var('text3');
				
		$sqlu = array();

		foreach($cek as $k => $v)
		{
			$record['diet'] = $text2[$k];
			$record['keterangan'] = $text3[$k];
			$record['modify_id'] = $_SESSION['userdata']->pid;
			$record['modify_time'] = "NOW()";
			$sql = "SELECT * FROM makanan WHERE idmak='".$k."'";
			$rs  = $base->dbQuery($sql);
			$sqlu[] = $base->db->getUpdateSql($rs, $record);
		}
		
		$base->db->beginTrans();
		$base->kcfg['soft_error'] = true;
		
		
		
		foreach($sqlu as $k => $v)
		{
			$ok = $base->dbQuery($v);
			if(!$ok)
			{
				$base->db->rollBackTrans();
				break;
			}
		}
		
		if($base->db->debug)
		{
			$base->db->rollBackTrans();
			die('END OF DEBUG');
		}
		
		if($ok)
			$base->db->commitTrans();
			
		$base->kcfg['soft_error'] = false;
		die('<script language="javascript">window.location.replace(\'?mod=makanan&is_family='.$is_family.'&doc_id='.$doc_id.'&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'\');</script>');
		
	} /*}}}*/
	
	function sub_new_order_food_family($base) /*{{{*/
	{
		#$base->db->debug = true;
		$base->db->beginTrans();
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$tanggal = $this->get_var('tanggal');
		
		$sqll = $base->dbgetone("SELECT COUNT(regpid) FROM makanan WHERE regpid ='$regpid' AND date(tanggal) = date('$tanggal') AND is_family IS TRUE");
		
		//die($tanggal);
		//die($sqll);
		if ($sqll!=0){
		//die('stop');
			die("<script language='javascript'>alert('Gagal Order,order sudah ada per hari ini');window.location.replace('?mod=makanan&is_family=t&doc_id=&regpid=".$regpid."&pid=".$pid."&".MYSID."');</script>");
		}
		
		$tgl = explode("-",$tanggal);
		//$tanggal = $tgl[2]."-".$tgl[1]."-".$tgl[0];
		$tanggal = "$tanggal ". date('H:i:s');
		
		// jika keluarga, dan makanan belum ada maka dibuatin dulu secara otomatis
		$rec_f['regpid'] 		= $regpid;
		$rec_f['create_id'] = $_SESSION['userdata']->pid;
		$rec_f['tanggal'] 	= $tanggal;
		$rec_f['is_family'] 	= 't';
		$sql = "SELECT * FROM makanan WHERE 1=2";
		$rs  = $base->dbQuery($sql);
		$sqli = $base->db->getInsertSql($rs, $rec_f);
		$ok = $base->dbQuery($sqli);
		$base->db->commitTrans();
		#$base->db->rollBackTrans();
		#die();
		die("<script language='javascript'>window.location.replace('?mod=makanan&is_family=t&doc_id=&regpid=".$regpid."&pid=".$pid."&".MYSID."');</script>");
	} /*}}}*/

	/**
	 * Preload seluruh item paket sekali per request ke $this->_paket_items_cache.
	 * Dipakai supaya _load_paket_items() yang dipanggil di dalam loop daftar menu
	 * tidak menembak DB per baris (N+1) — cukup lookup array di memori.
	 * Volume kecil (mst_menu ~250 baris), jadi aman di-load sekaligus.
	 */
	function _preload_paket_items(&$base)/*{{{*/
	{
		if ($this->_paket_items_cache !== null) return;

		$this->_paket_items_cache = array();
		$rs = $base->dbquery("SELECT mmi.mid, pi.nama_item
		                        FROM mst_menu_item mmi
		                        JOIN mst_paket_item pi ON pi.mpiid = mmi.mpiid
		                       ORDER BY mmi.mid, mmi.item_idx");
		while ($rs && !$rs->EOF) {
			$m = (int)$rs->fields['mid'];
			if (!isset($this->_paket_items_cache[$m])) {
				$this->_paket_items_cache[$m] = array();
			}
			$this->_paket_items_cache[$m][] = $rs->fields['nama_item'];
			$rs->moveNext();
		}
	} /*}}}*/

	/**
	 * Daftar nama item paket untuk satu menu — lookup dari cache, bukan query per baris.
	 * @return string[]  urut sesuai item_idx.
	 */
	function _load_paket_items(&$base, $mid)/*{{{*/
	{
		$mid = (int)$mid;
		if ($mid <= 0) return array();

		$this->_preload_paket_items($base);

		return isset($this->_paket_items_cache[$mid])
		     ? $this->_paket_items_cache[$mid]
		     : array();
	} /*}}}*/
	
	
}
?>
