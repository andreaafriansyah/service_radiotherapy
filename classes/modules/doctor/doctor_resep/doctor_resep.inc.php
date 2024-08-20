<?php
/**
  * Last Updated: 2010/08/02 15:26:14, Raden Mas Akim <yayasunarya@gmail.com>
  * menampilkan formula resep untuk yang rawat inap
*/
class doctor_resep extends Doctor
{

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
	
	function sub_formula_list_resep_ip($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('formula_list_resep_ip.html');
		$tpl->defineDynamicBlock('row');
		$pid = $_SESSION['userdata']->pid;
		
		$judul = $this->get_var('judul');
		$deskripsi = $this->get_var('deskripsi');
		
		$tpl->assign(array(
				'VJUDUL'	=> $judul,
				'VDESKRIPSI'	=> $deskripsi,
		));
		
		if($judul!='')
			$sqlcari = " AND LOWER(title) like '%".strtolower($judul)."%' ";
		if($deskripsi!='')
			$sqlcari .= " AND LOWER(description) like '%".strtolower($deskripsi)."%' ";
		
		$add="";
		
		if($pid!=1)
			$add.=" AND a.create_id=$pid";
		
		$sql = "SELECT a.*,b.name_real FROM formula_obat a,person b WHERE b.is_doctor='t' and b.pid=a.doc_id and  TRUE $add AND (is_farmasi='t') $sqlcari ORDER BY title";
		$p = new TeraNavbar($base);
		
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$l = "";
		$links = $p->getlinks("all", "on");
		for ($y = 0; $y < count($links); $y++)
		{
				$l .= $links[$y] . "&nbsp;&nbsp;";
		}
		$tpl->assign('PREVNEXT',$l);

		
		if($rs->EOF)
		{
			$tpl->assign('row' , '<tr><td colspan="5" align="center"><em>Data tidak ada</em></td></tr>');
		}
		
		$isitampil='';
		while(!$rs->EOF)
		{
			$arrobt=split(':',$rs->fields['isi']);
			//print_r ($arrobt);
			$isitampil='';
			foreach ($arrobt as $k=>$v)
			{
				
				$isi=split(';',$v);
				$isitampil .='/R ';
				foreach ($isi as $kk=>$vv)
				{
					$isitampil .= $vv."&nbsp;&nbsp;&nbsp;&nbsp;";
				}
				$isitampil .='<br>';
			}
			$tpl->assignDynamic('row',array(
				'FOBID'		=> $rs->fields['fobid'],
				'VTITLE'	=> trim($rs->fields['title']),
				'VNAMA'	=> trim($rs->fields['name_real']),
				'VDESC'		=> $rs->fields['description'],
				'VISI'		=> $isitampil, //nl2br(str_replace(" "," ",$rs->fields['isi'])),
				'VDOK'		=> $this->_get_doctor_name($base,$rs->fields['create_id']),
				'DOC_ID'	=> $rs->fields['doc_id'],
				'SID'		=> MYSID,
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}
		
		
		$tpl->assign(array(
			'INFO'	=> 'List Formula Obat',
			'Judul Resep'=>$base->getlang('Kode Resep'),
			'Deskripsi'=>$base->getlang('Deskripsi'),
			'Cari'=>$base->getlang('Cari'),
			'TEMPLATE_RESEP'=>$base->getlang('Template Resep Rawat Inap'),
			'Judul'=>$base->getlang('Kode Resep'),
			'Nilai_Normal'=>$base->getlang('Nilai Normal'),
			'Deskripsi'=>$base->getlang('Deskripsi'),
			'Fungsi'=>$base->getlang('Fungsi'),
			'Ubah'=>$base->getlang('Edit'),
			'Tambah'=>$base->getlang('Tambah'),
			'Hapus'=>$base->getlang('Hapus'),
			'Hapus formula'=> 'Delete Template',
			'SID'		=> MYSID,
			'Nama Dokter'=>$base->getlang('Nama Dokter'),
		));
		
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_formula_resep_ip_act($base)/*{{{*/
	{
		#$base->db->debug=true;
		$tpl = $base->_get_tpl('add_resep_template_ip.html');
		$tpl->defineDynamicBlock('row');
		$pid=$_SESSION['userdata']->pid;
		$act=$this->get_var('act');
		$obat=$this->get_var('obat');
		$kondisi=$base->dbGetOne("SELECT is_doctor FROM person WHERE pid='$pid'");
		$fobid=$this->get_var('fobid');
		$doc_id=$this->get_var('doc_id');
		$idx=$this->get_var('idx')-1;
		$title=$this->get_var('title');
		$description=$this->get_var('desc');
		
		$data = $this->P;
		$data['is_farmasi']='t';
		$data['create_id'] = $_SESSION['userdata']->pid;
		$data['modify_id'] = $_SESSION['userdata']->pid;
		
		if($kondisi=='f')
		{	
			$sql2="SELECT A.name_real,A.pid FROM person A WHERE A.is_doctor='t' ORDER BY A.name_real";
			$rs2=$base->dbquery($sql2);
			$get2=$rs2->getMenu2('doc_id',$doc_id,false,false,0,'class="textbox"');
			$tpl->assign('VDOK',$get2);
		}
		else
		{
			$tpl->assign(array(
				'none'=>'none',
				'doc_id'=>$pid,
				));		
		}		
		
		if ($act=='viewedit')
			{
				$hdr='Edit Template Resep Rawat Inap ';
				$sql = "select * from formula_obat where fobid={$fobid}";
				$rs  = $base->dbQuery($sql);
				$isi=split(':',$rs->fields['isi']);
				$_SESSION['FORMULARESEP']=$isi;
				$title=$rs->fields['title'];
				$description=$rs->fields['description'];
			}
		elseif ($act=='viewadd'){unset($_SESSION['FORMULARESEP']);}
		elseif ($act=='hapusdetail')
			{	
			  $hdr='Edit Template Resep Rawat Inap ';
			  $this->_get_dataobat($base,$data,$obat,$act);
			  unset($_SESSION['FORMULARESEP'][$idx]);
			}
		elseif ($act=='adddetail')
			{
				$hdr='Tambah Template Resep Rawat Inap ';
				$title=$this->get_var('title','');
				$description=$data['description'];
				$this->_get_dataobat($base,$data,$obat,$act);
			}
		else// ACT tambah,edit hapus formula 
		{ 
				
			$data['isi']=$this->_get_dataobat($base,$data,$obatbaru,$act);
			
			if ($act=='hapus') #hapus formula nih..
			{
				$sqli = "delete from formula_obat where fobid=".$fobid;
			 }
			elseif ($data['fobid']=='') #tambah formula
			{
				$data['fobid']=$base->dbGetOne("select nextval('formula_obat_fobid_seq')");
				$sql = "select * from formula_obat where 1=2";
				$rs  = $base->dbQuery($sql);
				$sqli = $base->db->getInsertSql($rs,$data);
			}
			elseif ($data['fobid']!='')# edit formula
			{
				$sql = "select * from formula_obat where fobid={$fobid}";
				$rs  = $base->dbQuery($sql);
				$sqli = $base->db->getUpdateSql($rs,$data);
			}
			
				$base->kcfg['soft_error'] = true;
				$base->db->beginTrans();
				$ok = $base->dbQuery($sqli);
				if(!$ok)
					{
						
						$base->db->rollBackTrans();
						$base->kcfg['soft_error'] = false;
						die("<script language='javascript'> alert('Data Gagal diupdate');document.location='?mod=formula_resep&cmd=formula_list_resep_ip&".MYSID."';</script>");	
					
					}
				else
				{
					$base->db->commitTrans();
					$base->kcfg['soft_error'] = false;
					unset($_SESSION['FORMULARESEP']);
					die("<script language='javascript'> alert('Data Berhasil diupdate');document.location='?mod=formula_resep&cmd=formula_list_resep_ip&".MYSID."';</script>");	
				}
				

				
		}
			
		
		$tpl->assign(array(
			'VTITLE'	=> $title,
			'VDESC'		=> $description,
			'CMD'		=> 'formula_ubah_act&fobid='.$fobid,
			'INFO'		=>$base->getLang('info'),
			'FOBID'		=>$fobid,
			'tambah_template'=>$base->getlang($hdr),
            'Kode'=>$base->getLang('Kode Formularium'),
			'Keterangan'=>$base->getLang('Keterangan'),
			'Simpan'=>$base->getLang('Simpan'),
			'Dokter'=>$base->getLang('Dokter'),
			'Batal'=>$base->getLang('Batal'),
			'SID'		=> MYSID,
			'Kode_Item'=>$base->getLang('Kode Obat'),
			'Nama_Item'=>$base->getLang('Nama Obat'),
			'Banyak'=>$base->getLang('Jumlah'),
			'Satuan'=>$base->getLang('Satuan'),
			'Aturan_Pakai'=>$base->getLang('Aturan Pakai'),
			'fungsi'=>$base->getLang('Fungsi'),
			'Tambah Obat'=>$base->getLang('Tambah Obat'),
			'Hapus'=>$base->getLang('Hapus'),
			'doc_id'=>$doc_id,
		));
		
		//print_r($_SESSION['FORMULARESEP']);
		
		if (!empty($_SESSION['FORMULARESEP']))
		  {
				foreach ($_SESSION['FORMULARESEP'] as $k=>$v)
				 {
					$isi=split(';',$v);
					$tpl->assignDynamic('row',array(
					'VNO'		=> $k+1,
					'VKODE'		=> $isi[0],
					'VNAMA'		=> $isi[1],
					'VBANYAK'	=> $isi[2],
					'VSATUAN'	=> $isi[3],
					'VATURAN'	=> $isi[4],
					));
					$tpl->parseConcatDynamic('row');
				 }
				 $tpl->assign('VJML',$k+1);
		  }
		else
		{$tpl->assign(array(
							'row'=>'',
							'VJML'=>'',
				));
		}
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function _get_dataobat($base,$data,$obatbaru,$status)/*{{{*/
	{
		unset($buffarray);
		if ($status=='adddetail' || $status=='hapusdetail')
		{
			unset($_SESSION['FORMULARESEP']);
			if (!empty($data['kode']))
			{
			  foreach($data['kode'] as $k=>$v)
				{
					if ($data['kode'][$k]!='')
						{
							$_SESSION['FORMULARESEP'][]  .=$data['kode'][$k].';'.$data['nama'][$k].';'.$data['banyak'][$k].';'.$data['satuan'][$k].';'.$data['aturan'][$k];
							$buffarray[]=$data['kode'][$k];	
						}
				}
			}
			if ($status=='adddetail') 
			{	
				$yangbaru=split(';',$obatbaru);
				if (!empty($buffarray[0]))
				{
				$key = strlen(array_search($yangbaru[0],$buffarray));
				}
				else
				{$key =0;}
				if ($key == 0){$_SESSION['FORMULARESEP'][]=$obatbaru;}
				
			}
			return true;
		}
		
		
			if (!empty($data['kode']))
		  	   {
				  foreach($data['kode'] as $k=>$v)
					{
					if ($data['kode'][$k]!='')
						{
						$data['isi']  .=$data['kode'][$k].';'.$data['nama'][$k].';'.$data['banyak'][$k].';'.$data['satuan'][$k].';'.$data['aturan'][$k].':';}
						}
					 $data['isi']=substr($data['isi'],0,strlen($data['isi'])-1);
					 return $data['isi'];
				}
				
				
	}/*}}}*/

	function sub_select_obat_racikan($base)/*{{{*/
	{
		$tpl = $base->_get_tpl("select_obat_racikan.html");
		$tpl->defineDynamicBlock('row');
		
		//$base->db->debug = true;
		$thisRow = $this->get_var('thisRow');
		$kode_gk = $this->get_var('kode_gk');
		$key_item = $this->get_var('key_item');
		$is_ranap = $this->get_var('is_ranap');
		
		$addSql1 = $addSql2 = $addSql3 = "";
		if ($kode_brg != '') {
			$addSql1 .= "AND kode_brg='$kode_brg'";
			$addSql3 .= "AND a.kode_brg='$kode_brg'";
		}
		
		if($key_item !='') {
			$addSql3 .= "AND (UPPER(a.kode_brg) LIKE UPPER('%".trim($key_item)."%') OR UPPER(a.nama_brg) LIKE UPPER('%".trim($key_item)."%'))";
		}

		$sql ="SELECT a.nama_brg, a.kode_brg, a.kode_satuan, a.komposisi AS zat_aktif, c.sdesc AS zat_aktif2, COALESCE(a.dosis,'') AS dosis, 
							CASE WHEN a.satuan_dosis ISNULL OR a.satuan_dosis='' THEN a.kode_satuan ELSE a.kode_satuan || ':::' || 	a.satuan_dosis END AS list_satuan
							,(CASE WHEN a.is_askes = 't' OR a.kode_lokasi = '12001' THEN 't' ELSE 'f' END) AS is_fornas,
							a.satuan_dosis
					 FROM mst_barang a
							LEFT JOIN signa c ON(c.scode=a.komposisi AND c.type=5)
					 WHERE a.kode_brg<>'OBT00000' AND a.is_aktif='t'
							AND a.kel_brg IN('OBAT', 'OBAT KONSINYASI') 
							$addSql3
					 ORDER BY a.kel_brg, a.nama_brg ";
					 
		// $this->myprint_r($sql);
		
		if($rs->EOF) {
			$tpl->assign('row',"<tr><td colspan='5' align='center'>".$base->getLang('Data tidak ditemukan')."</td></tr>");
		} else {
			$p = new TeraNavbar($base);   
			$p->show_page_num = false;
			
			$maxRow = 15;
			$maxLink = 20;
			$rs = $rss = $p->Execute($sql,$maxRow,$maxLink);
	
			$l = "";
			$links = $p->getlinks("all", "on");
			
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
          $tpl->assign('row',"<tr><td colspan='5'>".$base->getLang('Data tidak ditemukan')."</td></tr>"); 
			
			$no = ($this->get_var('row')*$maxRow)+1;
			$id = 0;
			while(!$rs->EOF) {
				
				$list_satuan = explode(":::",$rs->fields['list_satuan']);
				$cb_list_satuan = "<select name='kode_satuan[]' id='kode_satuan[{$rs->fields['kode_brg']}]'>";
				foreach($list_satuan as $k => $v ) {
					$cb_list_satuan .= "<option value='$v' >$v</option>";
				}
				$cb_list_satuan .= "</select>";
				
				$tpl->assignDynamic('row',array(
					'VNO'					=> $no++,
					'VID'					=> $id++,
					'VKODE_ITEM'	=> $rs->fields['kode_brg'],
					'VNAMA_ITEM'	=> $rs->fields['nama_brg'],
					'VSATUAN'			=> $cb_list_satuan,
					'VHARGA'			=> $rs->fields['harga'],
					'VZAT_AKTIF'	=> $rs->fields['zat_aktif'],
					'VZAT_AKTIF2'	=> $rs->fields['zat_aktif2'],
					'VDOSIS'			=> $rs->fields['dosis'],
					'VSATUAN_DOSIS'	=> $rs->fields['satuan_dosis'],
					'VIS_FORNAS'	=> $rs->fields['is_fornas'],
					'VPERIODE_ID'	=> $rs->fields['periode_id'],
					'VLIST_SATUAN'=> $rs->fields['list_satuan'],
				));
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
				
			}
		}
		
		$ARR_MYSID = explode("=",MYSID);
		
		$tpl->assign(array(
			'TITLE'			=> $base->getLang("Cari Data Obat"),
			'THISROW'				=> $thisRow,
			'KODE_GK'		=> $kode_gk,
			'REGPID'		=> $regpid,
			'vkey_item'	=> $key_item,
			'IS_RANAP'	=> $is_ranap,
			'MYSID1'		=> $ARR_MYSID[0],
			'MYSID2'		=> $ARR_MYSID[1],
      'VMOD'    => $this->get_var('mod'),
		));
		
		$this->tpl = $tpl;
	}	 /*}}}*/
	
	function sub_search_obat($base) /*{{{*/
	{
		loadclass('modules.masterdata.template_paket');
    $app = new template_paket($base,'_dummy');
    $app->sub_searchLim($base);
	} /*}}}*/
	
  function sub_formula_resep_op_act($base) /*{{{*/
  {
    $base->kcfg['soft_error'] = true;
    $base->db->beginTrans();
  //   if($this->S['userdata']->pid==1) $base->db->debug = true;
    
    // $this->myprint_r($this->P);
    // die();
    
    if(empty($this->P['kode_brg'])) {
      die("<script type='text/javascript'>alert('Detail obat tidakada!');window.location.replace('?mod=formula_add&".MYSID."');</script>");
    }
    
    //header
    $id_resep = $this->get_var('tpid');
    $doc_id = $this->get_var('doc_id');
    $title = $this->get_var('title');
    $description = $this->get_var('description');
    
    //detail obat
    $kode_brg = $this->get_var('kode_brg');
    $nama_brg = $this->get_var('nama_brg');
    $jumlah = $this->get_var('jumlah');
    $kode_satuan = $this->get_var('kode_satuan');
    $list_satuan = $this->get_var('list_satuan');
    $dosis = $this->get_var('dosis');
    $sat_dosis = $this->get_var('sat_dosis');
    $signa = $this->get_var('signa');
    $signa_add = $this->get_var('signa_add');
    $iter = $this->get_var('iter');
  	$is_bpjs = $this->get_var('is_bpjs');

		$randomId = $this->get_var('randomId','');
    $waktu_minum1 = $this->get_var('waktu_minum1','');
    $waktu_minum2 = $this->get_var('waktu_minum2','');
    $waktu_minum3 = $this->get_var('waktu_minum3','');
    $waktu_minum4 = $this->get_var('waktu_minum4','');
    $waktu_minum5 = $this->get_var('waktu_minum5','');
    $instruksi_tambahan = $this->get_var('instruksi_tambahan');
    $satuan_dosis = $this->get_var('satuan_obat');
    $waktu_minum_tambahan = $this->get_var('waktu_minum_tambahan');
    $durasi = $this->get_var('durasi');
  
    $is_racikan = $this->get_var('is_racikan');
    $head_racikan = $this->get_var('head_racikan');
    $row_parent = $this->get_var('row_parent');
   
    $template['doc_id'] = $doc_id;
    $template['title'] = trim(str_replace("'","`",$title));
    $template['description'] = trim(str_replace("'","`",$description));
    
    if ($id_resep == '') {//insert
      $template['tpid'] = $base->dbGetOne("select nextval('public.template_paket_tpid_seq') as tpid");
      $template['tipe'] = '3'; // 1 = paket;2 = racikan;3 = resep baru
      $template['is_resep_dokter'] = 't';
      $template['modify_id']     = $this->S['userdata']->pid;
      $template['create_id']     = $this->S['userdata']->pid;
      $template['modify_time']   = 'now()';
      $template['create_time']   = 'now()';
			$template['is_bpjs']			 = ($is_bpjs != '') ? 't' : 'f';    
 
      //insert ke master
      $base->db->beginTrans();
      $sql_tp       = "SELECT * FROM template_paket WHERE 1=2";
      $field_tp     = $base->dbquery($sql_tp);
      $sql_insert   = $base->db->getInsertSQL($field_tp,$template);
      $ok           = $base->dbquery($sql_insert);
      $tpidnya      = $template['tpid'];
    } else { //update
      $template['modify_id']     = $this->S['userdata']->pid;
      $template['modify_time']   = 'now()';
      
      //update ke master
      $sql_tp       = "SELECT * FROM template_paket WHERE tpid='".$id_resep."'";
      $field_tp     = $base->dbquery($sql_tp);    
      $sql_update   = $base->db->getUpdateSQL($field_tp,$template);
      $ok           = $base->dbquery($sql_update);

      $tpidnya = $id_resep;
      //delete detail sebelumnya dan insert yg baru
      $base->dbQuery("DELETE FROM template_paket_d WHERE tpid='".$id_resep."'");
      $base->dbQuery("DELETE FROM template_paket_puyer_d WHERE tpid='".$id_resep."'");
    }
    
    $resep_elektronik .= "Isi Resep :<br>";
    $resep_elektronik .= "-----------------------------";
    
    $sql = "SELECT * FROM template_paket_d WHERE 1=2";
    $rss = $base->dbquery($sql);
    
    $sql_puyer = "SELECT * FROM template_paket_puyer_d WHERE 1=2";
    $rs_puyer = $base->dbquery($sql_puyer);
    
    if(!empty($this->P['kode_brg'])){
      foreach($kode_brg as $k=>$v)
      {
        if(!$ok) break;
        $template_d['kode_brg'] = $kode_brg[$k];
        $template_d['nama_barang'] = $nama_brg[$k];
        $template_d['vol'] = $jumlah[$k];
        $template_d['kode_satuan'] = $kode_satuan[$k];
        $template_d['signa'] = $signa[$k];
        $template_d['signa_tambahan'] = $signa_add[$k];
        $template_d['iter'] = $iter[$k];
        $template_d['tpid'] = $tpidnya;
        
				$waktu_minum = array();

        if ( $waktu_minum1[$randomId[$k]] ) array_push($waktu_minum, $waktu_minum1[$randomId[$k]]);
        if ( $waktu_minum2[$randomId[$k]] ) array_push($waktu_minum, $waktu_minum2[$randomId[$k]]);
        if ( $waktu_minum3[$randomId[$k]] ) array_push($waktu_minum, $waktu_minum3[$randomId[$k]]);
        if ( $waktu_minum4[$randomId[$k]] ) array_push($waktu_minum, $waktu_minum4[$randomId[$k]]);
        if ( $waktu_minum5[$randomId[$k]] ) array_push($waktu_minum, $waktu_minum5[$randomId[$k]]);

        $template_d['waktu_minum'] = implode(',',$waktu_minum);
        $template_d['peringatan'] = $instruksi_tambahan[$k];
        $template_d['dosis'] = $dosis_pakai[$k];
        $template_d['satuan_dosis'] = $satuan_dosis[$k];
        $template_d['waktu_minum_tambahan'] = $waktu_minum_tambahan[$k];
        $template_d['duration'] = $durasi[$k];

        $simbol_r = "R/ ";
        if($is_racikan[$k] == 't') { //racikan
          if($head_racikan[$k] == 't') {//header
            $template_d['tpdid']= $base->dbgetOne("select nextval('public.template_paket_d_tpdid_seq') as tpdid");
            $tpdid[$row_parent[$k]] = $template_d['tpdid'];
            $sql_insert = $base->db->getInsertSQL($rss,$template_d);
            $ok  = $base->dbquery($sql_insert);
          } else { //detail
            $simbol_r = "&nbsp;&nbsp;&nbsp;&nbsp;";
            $template_p_d['tpid'] = $tpidnya;
            $template_p_d['tpdid'] = $tpdid[$row_parent[$k]];
            $template_p_d['kode_brg'] = $kode_brg[$k];
            $template_p_d['nama_barang'] = $nama_brg[$k];
            $template_p_d['vol'] = $jumlah[$k];
            $template_p_d['kode_satuan'] = $kode_satuan[$k];
            $template_p_d['dosis'] = $dosis[$k];
            $template_p_d['satuan_dosis'] = $sat_dosis[$k];
            
            $sql_insert = $base->db->getInsertSQL($rs_puyer,$template_p_d);
            $ok  = $base->dbquery($sql_insert); 
          }
        } else { //non racikan
          $template_d['tpdid']= $base->dbgetOne("select nextval('public.template_paket_d_tpdid_seq') as tpdid");
          $sql_insert = $base->db->getInsertSQL($rss,$template_d);
          $ok  = $base->dbquery($sql_insert);
        }
        
        $resep_elektronik .= "<br>".$simbol_r.htmlspecialchars($nama_brg[$k]);
        $resep_elektronik .= "&nbsp;&nbsp;&nbsp;".$jumlah[$k]." ".$kode_satuan[$k];
        $resep_elektronik .= "&nbsp;&nbsp;&nbsp;".$signa[$k]."  ".$signa_add[$k];
      }
    }
    
    if($ok) {
      $sqlu = "UPDATE template_paket SET isi = '$resep_elektronik' WHERE tpid=$tpidnya ";
      $ok = $base->dbquery($sqlu);
    }
    
    if($base->db->debug==true)
    {
      $base->db->rollbackTrans();
      die('DEBUG sub_act_resep_elektronik');
    }
    
    if($ok)
    {
      $base->db->commitTrans();
      die("<script>alert('Resep berhasil disimpan.');window.location.replace('?mod=doctor_add_schedule_2&doc_id=$doc_id&".MYSID."');</script>");
    }
    else
    {
      $base->db->rollBackTrans();
      die("<script>window.alert('Data GAGAL Disimpan!');window.location.replace('?mod=doctor_add_schedule_2&doc_id=$doc_id&".MYSID."');</script>");
    }
  } /*}}}*/

	function sub_formula_resep_op_act_220119($base) /*{{{*/
	{
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		// if($this->S['userdata']->pid==1) $base->db->debug = true;
		
		// $this->myprint_r($this->P);
		// die();
		
		if(empty($this->P['kode_brg'])) {
			die("<script type='text/javascript'>alert('Detail obat tidakada!');window.location.replace('?mod=formula_add&".MYSID."');</script>");
		}
		
		//header
		$id_resep = $this->get_var('tpid');
		$doc_id = $this->get_var('doc_id');
		$title = $this->get_var('title');
		$description = $this->get_var('description');
		
		//detail obat
		$kode_brg = $this->get_var('kode_brg');
		$nama_brg = $this->get_var('nama_brg');
		$jumlah = $this->get_var('jumlah');
		$kode_satuan = $this->get_var('kode_satuan');
		$list_satuan = $this->get_var('list_satuan');
		$dosis = $this->get_var('dosis');
		$sat_dosis = $this->get_var('sat_dosis');
		$signa = $this->get_var('signa');
		$signa_add = $this->get_var('signa_add');
		$iter = $this->get_var('iter');
		
		$is_racikan = $this->get_var('is_racikan');
		$head_racikan = $this->get_var('head_racikan');
		$row_parent = $this->get_var('row_parent');
		
		$template['doc_id'] = $doc_id;
		$template['title'] = trim(str_replace("'","`",$title));
		$template['description'] = trim(str_replace("'","`",$description));
		
		if ($id_resep == '') {//insert
			$template['tpid'] = $base->dbGetOne("select nextval('public.template_paket_tpid_seq') as tpid");
			$template['tipe'] = '3'; // 1 = paket;2 = racikan;3 = resep baru
			$template['is_resep_dokter'] = 't';
			$template['modify_id'] 	 	 = $this->S['userdata']->pid;
			$template['create_id'] 	 	 = $this->S['userdata']->pid;
			$template['modify_time']	 = 'now()';
			$template['create_time']	 = 'now()';
			
			//insert ke master
			$base->db->beginTrans();
			$sql_tp       = "SELECT * FROM template_paket WHERE 1=2";
			$field_tp 		= $base->dbquery($sql_tp);
			$sql_insert   = $base->db->getInsertSQL($field_tp,$template);
			$ok           = $base->dbquery($sql_insert);
			$tpidnya 			= $template['tpid'];
		} else { //update
			$template['modify_id'] 	 	 = $this->S['userdata']->pid;
			$template['modify_time']	 = 'now()';
			
			//update ke master
			$sql_tp       = "SELECT * FROM template_paket WHERE tpid='".$id_resep."'";
			$field_tp 		= $base->dbquery($sql_tp);		
			$sql_update   = $base->db->getUpdateSQL($field_tp,$template);
			$ok           = $base->dbquery($sql_update);

			$tpidnya = $id_resep;
			//delete detail sebelumnya dan insert yg baru
			$base->dbQuery("DELETE FROM template_paket_d WHERE tpid='".$id_resep."'");
			$base->dbQuery("DELETE FROM template_paket_puyer_d WHERE tpid='".$id_resep."'");
		}
		
		$resep_elektronik .= "Isi Resep :<br>";
		$resep_elektronik .= "-----------------------------";
		
		$sql = "SELECT * FROM template_paket_d WHERE 1=2";
		$rss = $base->dbquery($sql);
		
		$sql_puyer = "SELECT * FROM template_paket_puyer_d WHERE 1=2";
		$rs_puyer = $base->dbquery($sql_puyer);
		
		if(!empty($this->P['kode_brg'])){
			foreach($kode_brg as $k=>$v)
			{
				if(!$ok) break;
				$template_d['kode_brg'] = $kode_brg[$k];
				$template_d['nama_barang'] = $nama_brg[$k];
				$template_d['vol'] = $jumlah[$k];
				$template_d['kode_satuan'] = $kode_satuan[$k];
				$template_d['signa'] = $signa[$k];
				$template_d['signa_tambahan'] = $signa_add[$k];
				$template_d['iter'] = $iter[$k];
				$template_d['tpid'] = $tpidnya;
				
				$simbol_r = "R/ ";
				if($is_racikan[$k] == 't') { //racikan
					if($head_racikan[$k] == 't') {//header
						$template_d['tpdid']= $base->dbgetOne("select nextval('public.template_paket_d_tpdid_seq') as tpdid");
						$tpdid[$row_parent[$k]] = $template_d['tpdid'];
						$sql_insert = $base->db->getInsertSQL($rss,$template_d);
						$ok  = $base->dbquery($sql_insert);
					} else { //detail
						$simbol_r = "&nbsp;&nbsp;&nbsp;&nbsp;";
						$template_p_d['tpid'] = $tpidnya;
						$template_p_d['tpdid'] = $tpdid[$row_parent[$k]];
						$template_p_d['kode_brg'] = $kode_brg[$k];
						$template_p_d['nama_barang'] = $nama_brg[$k];
						$template_p_d['vol'] = $jumlah[$k];
						$template_p_d['kode_satuan'] = $kode_satuan[$k];
						$template_p_d['dosis'] = $dosis[$k];
						$template_p_d['satuan_dosis'] = $sat_dosis[$k];
						
						$sql_insert = $base->db->getInsertSQL($rs_puyer,$template_p_d);
						$ok  = $base->dbquery($sql_insert);	
					}
				} else { //non racikan
					$template_d['tpdid']= $base->dbgetOne("select nextval('public.template_paket_d_tpdid_seq') as tpdid");
					$sql_insert = $base->db->getInsertSQL($rss,$template_d);
					$ok  = $base->dbquery($sql_insert);
				}
				
				$resep_elektronik .= "<br>".$simbol_r.htmlspecialchars($nama_brg[$k]);
				$resep_elektronik .= "&nbsp;&nbsp;&nbsp;".$jumlah[$k]." ".$kode_satuan[$k];
				$resep_elektronik .= "&nbsp;&nbsp;&nbsp;".$signa[$k]."  ".$signa_add[$k];
			}
		}
		
		if($ok) {
			$sqlu = "UPDATE template_paket SET isi = '$resep_elektronik' WHERE tpid=$tpidnya ";
			$ok = $base->dbquery($sqlu);
		}
		
		if($base->db->debug==true)
		{
			$base->db->rollbackTrans();
			die('DEBUG sub_act_resep_elektronik');
		}
		
		if($ok)
		{
			$base->db->commitTrans();
			die("<script>alert('Resep berhasil disimpan.');window.location.replace('?mod=doctor_add_schedule_2&doc_id=$doc_id&".MYSID."');</script>");
		}
		else
		{
			$base->db->rollBackTrans();
			die("<script>window.alert('Data GAGAL Disimpan!');window.location.replace('?mod=doctor_add_schedule_2&doc_id=$doc_id&".MYSID."');</script>");
		}
	} /*}}}*/
}
?>
