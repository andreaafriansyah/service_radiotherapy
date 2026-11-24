<?php
/**
 * Luki R <luki@terakorp.com>
 * lastupdated  2003-12-28
 * Last Updated: 2004/11/09 13:36:14, Firman Wandayandi <firman@php.net>
 * Last Updated: 2008/02/25 11:56:14, antio <antio_7@yahoo.com> (453)
 * Last Updated: 2010/08/02 15:26:14, Raden Mas Akim <yayasunarya@gmail.com>
 *     nambah fungsi sub_formula_resep_ip_add($base)
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
loadClass("calendar_jl");
class Doctor extends Modules
{
	var $tpl = "";
	var $modname = "Dokter";
	var $page_msg = "";
	
	//parameter 'base' is a caller class that extends base class
	function doctor(&$base,$submenu="")/*{{{*/
	{
    if (!defined("BASE_LOADED")) die("doctor: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("doctor: no submenu '$submenu' function");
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
		$tpl->assign('IMG','Dokter');
		$this->info_rs($base,$tpl);
		$this->tpl =& $tpl;
    //print_r($_SESSION['userdata']);
	}/*}}}*/

	function sub_doctor_schedule_submenu($base)/*{{{*/
  	{
    	$tpl = $base->_get_tpl("top_menu_sub2.html");
   	 	$tpl->Assign(array('SUBMODULENAME' => $this->modname));

    	$tpl->defineDynamicBlock('lst');
		  $menus = array(
				//$base->getLang('Jadwal Dokter Hari Ini') => '?mod=doctor_schedule_list_today&' . SID,
				$base->getLang('Jadwal Dokter Hari Ini') => '?mod=doctor_schedule_list_today_kel&' . SID,
				//$base->getLang('Setup Jadwal') => '?mod=doctor_add_schedule&' . SID,
				$base->getLang('Setup Jadwal') => '?mod=doctor_add_schedule2&' . SID,
				$base->getLang('Pembatalan Jadwal') => '?mod=doctor_unschedule&' . SID,
				
			);
			
    	foreach ($menus as $k=>$v)
    	{
      		$tpl->assignDynamic('lst',array(
        	'AHREF' => $v,
        	'TITLE' => $k));
      	$tpl->parseConcatDynamic('lst');
    	}
    	$this->tpl =& $tpl;
  	}/*}}}*/
	
	// =========================== BEGIN NORMAL VALUE =============================== //
	// ============================================================================== //
	
	function sub_formula_add($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('formula_add_dokter.html');
		$tpl->defineDynamicBlock('row');
	//	if($this->S['userdata']->pid==1) $base->db->debug=true;	
		$pid=$this->S['userdata']->pid;
		$tpid = $this->get_var('tpid','0');
		$cek_tpid = $base->dbGetOne("SELECT tpid FROM template_paket WHERE tpid = $tpid");
		$ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");	
		$kondisi=$base->dbGetOne("SELECT is_doctor FROM person WHERE pid='$pid'");

		// status obat BPJS: saat edit template ambil dari DB (template_paket.is_bpjs),
		// kecuali user baru saja toggle checkbox (parameter ifirm_id ada di request)
		$ifirm_id_sel = $this->get_var('ifirm_id');
		if ($cek_tpid != '' && !array_key_exists('ifirm_id', $_REQUEST)) {
			$is_bpjs_db = $base->dbGetOne("SELECT is_bpjs FROM template_paket WHERE tpid = $cek_tpid");
			$ifirm_id_sel = ($is_bpjs_db == 't') ? $ifirm_bpjs : '';
		}
		
		if(($kondisi=='f' || $this->S['userdata']->is_admin=='t') && $tpid=='0')
		{	
			$sql2="SELECT A.name_real,A.pid FROM person A WHERE A.is_doctor='t' ORDER BY A.name_real";
			$rs2=$base->dbquery($sql2);
			$get2=$rs2->getMenu2('doc_id','',false,false,0,'class="textbox" id="doc_id"');
			
			$tpl->assign('VDOKTER',$get2);
		}
		else
		{
			if($cek_tpid != '') $pid = $base->dbGetOne("SELECT doc_id FROM template_paket WHERE tpid = $tpid");
			$get2 = $this->_get_doctor_name($base,$pid);
			$get2 .= "<input type='hidden' name='doc_id' id='doc_id' value='$pid'>";
				
			$tpl->assign('VDOKTER',$get2);
		}
		
		if($cek_tpid == '') {
			$addTitle = $base->getLang('Tambah');
			$tpl->assign('row','');
		} else {
			$addTitle = $base->getLang('Edit');
			
			// BG-231255-TC95656-template_resep_dokter[AI] START
			// nama_barang di template_paket_d adalah salinan (denormalized) saat resep dibuat,
			// jadi tampilkan nama barang terkini dari mst_barang, fallback ke salinan lama untuk
			// kode_brg yang tidak ada di mst_barang (misal header racikan 'OBT00000')
			$sql = "SELECT a.*, b.*,
									--c.tppdid --, c.kode_brg AS kode_brg_puy, c.nama_barang AS nama_barang_puy,
									--c.vol AS vol_puy, c.kode_satuan AS kode_satuan_puy
									--, c.dosis,
									--c.satuan_dosis,
									db.kode_satuan AS satuan,--, dc.kode_satuan AS satuan_puy
									COALESCE(db.nama_brg, b.nama_barang) AS nama_brg_current
							FROM template_paket a
									INNER JOIN template_paket_d b ON (a.tpid=b.tpid)
									LEFT JOIN mst_barang db ON (db.kode_brg=b.kode_brg)
							WHERE a.tpid = $cek_tpid
							ORDER BY a.tpid,b.tpdid --,c.tppdid";
			// BG-231255-TC95656-template_resep_dokter[AI] END
			// $this->myprint_r($sql);
			$rs = $base->dbQuery($sql);
			
			$title = $rs->fields['title'];
			$desc = $rs->fields['description'];
			$row = 0;
			while(!$rs->EOF) {
				/*
				addItem(kode_brg,nama_brg,kode_satuan,jumlah,dosis,sat_dosis,signa,signa_add,iter) >> NON RACIKAN
				addItem_racikan(kode_brg,nama_brg,kode_satuan,jumlah,dosis,signa,signa_add,iter) >> RACIKAN HEADER
				add_detail_racikan(parentRow,kode_brg,nama_brg,kode_satuan,dosis,sat_dosis,list_satuan,signa,signa_add,jumlah) >> RACIKAN DETAIL
				*/
				$kode_brg = $rs->fields['kode_brg'];
				$nama_brg = $rs->fields['nama_brg_current']; // BG-231255-TC95656-template_resep_dokter[AI]
				$jumlah = str_replace(".00","",$rs->fields['vol']);
				$kode_satuan = $rs->fields['kode_satuan'];
				$signa = $rs->fields['signa'];
				$signa_add = $rs->fields['signa_tambahan'];
				$iter = $rs->fields['iter'];
				/*$kode_brg_puy = $rs->fields['kode_brg_puy'];
				$nama_brg_puy = $rs->fields['nama_barang_puy'];
				$jumlah_puy = str_replace(".00","",$rs->fields['vol_puy']);
				$kode_satuan_puy = $rs->fields['kode_satuan_puy'];
				*/
				$dosis = $rs->fields['dosis'];
				$sat_dosis = $rs->fields['satuan_dosis'];
				$list_satuan = $rs->fields['satuan'].':::'.$sat_dosis;
				//$list_satuan_puy = $rs->fields['satuan_puy'].':::'.$sat_dosis;
				
				$durasi = $rs->fields['duration'];
        $waktu_minum = $rs->fields['waktu_minum'];
        $waktu_minum_tambahan = $rs->fields['waktu_minum_tambahan'];
        $instruksi_tambahan = $rs->fields['peringatan'];
        $satuan_dosis = $rs->fields['satuan_dosis'];

				if($rs->fields['kode_brg']=='OBT00000') { //racikan
					$vadd_item = "addItem_racikan('$kode_brg','$nama_brg','$kode_satuan','$jumlah','','$signa','$signa_add','$iter','$durasi','$waktu_minum','$waktu_minum_tambahan','$instruksi_tambahan','$satuan_dosis','".$parent_row."_".$myrnd."');";
                                        //$vadd_item .= "add_detail_racikan($parentRow,'$kode_brg_puy','$nama_brg_puy','$kode_satuan_puy','$dosis','$sat_dosis','$list_satuan_puy','','','$jumlah_puy');";

                                        // BG-231255-TC95656-template_resep_dokter[AI] START
                                        // nama_barang di template_paket_puyer_d juga salinan lama, tampilkan nama terkini dari mst_barang
                                        $sql_puyer = "SELECT a.*, c.kode_satuan AS kode_satuan_default, c.nama_brg AS nama_brg_current
                                                    FROM template_paket_puyer_d a
                                                      JOIN template_paket_d b ON (b.tpdid=a.tpdid)
                                                      JOIN mst_barang c ON(a.kode_brg=c.kode_brg)
                                                      LEFT JOIN signa d ON(d.scode=c.komposisi AND d.type=5)
                                                    WHERE b.tpdid=".$rs->fields['tpdid'];
                                        // BG-231255-TC95656-template_resep_dokter[AI] END

                                        $rs_puyer = $base->dbQuery($sql_puyer);

                                        if( $rs_puyer->numRows() > 0 )
                                        {
                                                $child_row = 1;
                                                while(!$rs_puyer->EOF) {
                                                  $vadd_item .= "add_detail_racikan('".$parent_row."_".$myrnd."','{$rs_puyer->fields['kode_brg']}','{$rs_puyer->fields['nama_brg_current']}','{$rs_puyer->fields['kode_satuan']}','{$rs_puyer->fields['dosis']}','{$rs_puyer->fields['satuan_dosis']}','{$rs_puyer->fields['kode_satuan_default']}','','','".@intval($rs_puyer->fields['vol'])."');"; // BG-231255-TC95656-template_resep_dokter[AI]
                                                  $rs_puyer->moveNext();
                                                  $child_row++;
                                                }
                                        }

                                        $parent_row += $child_row;
        } else { //non racikan
          $parent_row++;
                                        $vadd_item = "addItem('$kode_brg','$nama_brg','$kode_satuan','$jumlah','','','$signa','$signa_add','$iter','$durasi','$waktu_minum','$waktu_minum_tambahan','$instruksi_tambahan','$satuan_dosis');";

        }
				$row++;
				
				$tpdid = $rs->fields['tpdid'];
				
				$tpl->assignDynamic('row',array(
					'VADD_ITEM'		=> $vadd_item,
				));
				$tpl->parseConcatDynamic('row');
				
				$rs->moveNext();
			}
		}
		
		$sql_cb = "	select * from(
									select '- tipe racikan -','null'
									union all
									(select tipe_racikan, tipe_racikan FROM mst_tipe_racikan WHERE is_active='t' ORDER BY mtrid)
								) xx";
		$rs_cb = $base->dbquery($sql_cb);			
		$cmbtiperacikan = $rs_cb->getmenu2('tipe_racikan','',false,false,0,'class="textbox" id="tipe_racikan" style="width:30%;"');
	
		$satuans = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'satuan_obat_resep_elektronik'");

                $o_satuan = '';

                if ( $satuans )
                {
                        foreach (explode(',', $satuans) as $satuan) {
                                $o_satuan .= '<option value="'.$satuan.'" class="satuan_config"> '.strtoupper($satuan).' </option>';
                        }
                }

                //satuan racikan
                $sql_r = "SELECT DISTINCT kode_satuan FROM barang_satuan where kode_brg = 'OBT00000' AND isikecil=1";
                $rs_r = $base->dbquery($sql_r);
                $rac_sat = '';
                while (!$rs_r->EOF)
                {
                  $rac_sat .= "<option value='{$rs_r->fields['kode_satuan']}'>{$rs_r->fields['kode_satuan']}</option>";
                  $rs_r->moveNext();
                }
                $tpl->Assign('RACIKAN_SATUAN', $rac_sat);

		$tpl->assign(array(
			'TAMBAH_TEMPLATE_RESEP'	=> $addTitle.' '.$base->getLang('Template Resep'),
			'CMD'	                  => 'formula_add_act',
			'SID'	                  => MYSID,
			'VTITLE'	              => $title,
			'VTPID'	              	=> ($cek_tpid != '') ? $tpid : '',
			'VDOC_ID'								=> $this->get_var('doc_id'),
			'VDESC'		              => $desc,
			'VISI'		              => '',
			'INFO'		              => $base->getLang('info'),
			'Formularium_Obat'      => $base->getLang('Formularium Obat'),
			'Judul'                 => $base->getLang('Judul'),
			'Template'              => $base->getLang('Template Resep'),
			'Deskripsi'             => $base->getLang('Keterangan'),
			'Simpan'                => $base->getLang('Simpan'),
			'Batal'                 => $base->getLang('Batal'),
			'Dokter'                => $base->getLang('Dokter'),
			'No' 				            => $base->getLang('No'),
			'Kode_Item' 		        => $base->getLang('Kode Obat'),
			'Nama_Item' 		        => $base->getLang('Nama Obat'),
			'Qty' 				          => $base->getLang('Jumlah'),
			'Satuan' 			          => $base->getLang('Satuan'),
			'Dosis' 			          => $base->getLang('Dosis'),
			'Signa' 			          => $base->getLang('Signa'),
			'CMBTIPERACIKAN' 				=> $cmbtiperacikan,
			'ifirm_id'							=> $ifirm_id_sel,
			'ifirm_bpjs'            => $ifirm_bpjs,
			'chkbpjs'								=> ($ifirm_id_sel != '' && $ifirm_id_sel == $ifirm_bpjs) ? 'checked="checked"' : '',
			'ronlybpjs'							=> '',
			'O_SATUAN'      => $o_satuan,
		));
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_formula_add_act($base)/*{{{*/
	{
		$data = $this->P;
				
		$data['create_id'] = $_SESSION['userdata']->pid;
		$data['modify_id'] = $_SESSION['userdata']->pid;
		$sql = "select * from formula_obat where 1=2";
		$rs  = $base->dbQuery($sql);
		$sqli = $base->db->getInsertSql($rs,$data);
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		$ok = $base->dbQuery($sqli);
		if(!$ok)
		{
			$base->db->rollBackTrans();
		}
		else
		{
			$base->db->commitTrans();
		}
		$base->kcfg['soft_error'] = false;
		if($this->get_var('type')=='')
			die("<script language='javascript'>document.location='?mod=formula_list&".MYSID."';</script>");
		else
			die("<script language='javascript'>document.location='?mod=dieticien_formula&cmd=formula_list&type=dieticien&".MYSID."';</script>");
	}/*}}}*/

	function sub_formula_list($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('formula_list_dokter.html');
		$tpl->defineDynamicBlock('row');
		$pid = $this->S['userdata']->pid;
		
		$judul = $this->get_var('judul');
		$deskripsi = $this->get_var('deskripsi');
		$doc_id = $this->get_var('doc_id',$pid);
		
		$kondisi=$base->dbGetOne("SELECT is_doctor FROM person WHERE pid='$pid'");
		
		if($kondisi=='f' || $this->S['userdata']->is_admin=='t')
		{	
			$sql2="SELECT A.name_real,A.pid FROM person A WHERE A.is_doctor='t' ORDER BY A.name_real";
			$rs2=$base->dbquery($sql2);
			$cb_dokter=$rs2->getMenu2('doc_id',$doc_id,false,false,0,'class="textbox" id="doc_id"');
		}
		else
		{
			$doc_id = $pid;
			$cb_dokter = $this->_get_doctor_name($base,$pid);
			$cb_dokter .= "<input type='hidden' name='doc_id' id='doc_id' value='$pid'>";
		}
		
		$tpl->assign(array(
			'VJUDUL'			=> $judul,
			'VDESKRIPSI'	=> $deskripsi,
			'CB_DOKTER'		=> $cb_dokter,
		));
		
		$sqlcari = "";
		
		if($judul!='')
			$sqlcari .= " AND LOWER(title) like '%".strtolower($judul)."%' ";
		
		if($deskripsi!='')
			$sqlcari .= " AND LOWER(description) like '%".strtolower($deskripsi)."%' ";
		
		if($doc_id !='' )
			$sqlcari .= " AND doc_id=$doc_id ";
		
		$sql = "SELECT * FROM template_paket
						WHERE coalesce(is_resep_dokter,'f')='t' AND tipe='3'
								$sqlcari 
						ORDER BY title";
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
			$tpl->assign('row' , '<tr><td colspan="4" align="center"><em>Data tidak ada</em></td></tr>');
		}
		
		while(!$rs->EOF)
		{

			if($rs->fields['is_bpjs'] == 't'){
        $bg = "#87fab4";
      }else{
        $bg = "";
      }

			$tpl->assignDynamic('row',array(
				'FOBID'		=> $rs->fields['tpid'],
				'VTITLE'	=> trim($rs->fields['title']),
				'VDESC'		=> $rs->fields['description'],
				'VISI'		=> nl2br(str_replace(" "," ",$rs->fields['isi'])),
				'VDOK'		=> $this->_get_doctor_name($base,$rs->fields['create_id']),
				'DOC_ID'	=> $rs->fields['doc_id'],
				'SID'			=> MYSID,
				'VBG'   	=> $bg,
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}		
		
		$tpl->assign(array(
			'INFO'	        => 'List Formula Obat',
			'Judul Resep'   =>$base->getlang('Judul Resep'),
			'Deskripsi'     =>$base->getlang('Deskripsi'),
			'Cari'          =>$base->getlang('Cari'),
			'TEMPLATE_RESEP'=>$base->getlang('Template Resep'),
			'Judul'         =>$base->getlang('Judul'),
			'Nilai_Normal'  =>$base->getlang('Nilai Normal'),
			'Deskripsi'     =>$base->getlang('Deskripsi'),
			'Fungsi'        =>$base->getlang('Fungsi'),
			'Ubah'          =>$base->getlang('Edit'),
			'Tambah'        =>$base->getlang('Tambah'),
			'Hapus'         =>$base->getlang('Hapus'),
			'Hapus formula' => 'Delete Template',
			'SID'		        => MYSID,
		));		
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_formula_list_lama($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('formula_list_dokter.html');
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
			$add.=" AND create_id=$pid";
		
		$sql = "SELECT * FROM formula_obat WHERE TRUE $add and is_farmasi is not true AND (is_lab='f' AND is_rad='f') $sqlcari ORDER BY title";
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
		
		
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row',array(
				'FOBID'		=> $rs->fields['fobid'],
				'VTITLE'	=> trim($rs->fields['title']),
				'VDESC'		=> $rs->fields['description'],
				'VISI'		=> nl2br(str_replace(" "," ",$rs->fields['isi'])),
				'VDOK'		=> $this->_get_doctor_name($base,$rs->fields['create_id']),
				'DOC_ID'	=> $rs->fields['doc_id'],
				'SID'		=> MYSID,
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}
		
		
		$tpl->assign(array(
			'INFO'	=> 'List Formula Obat',
			'Judul Resep'=>$base->getlang('Judul Resep'),
			'Deskripsi'=>$base->getlang('Deskripsi'),
			'Cari'=>$base->getlang('Cari'),
			'TEMPLATE_RESEP'=>$base->getlang('Template Resep'),
			'Judul'=>$base->getlang('Judul'),
			'Nilai_Normal'=>$base->getlang('Nilai Normal'),
			'Deskripsi'=>$base->getlang('Deskripsi'),
			'Fungsi'=>$base->getlang('Fungsi'),
			'Ubah'=>$base->getlang('Edit'),
			'Tambah'=>$base->getlang('Tambah'),
			'Hapus'=>$base->getlang('Hapus'),
			'Hapus formula'=> 'Delete Template',
			'SID'		=> MYSID,
		));
		
		
		$this->tpl = $tpl;
	}/*}}}*/
  
	function sub_formula_ubah($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('formula_add_dokter.html');
		$fobid = $this->get_var('fobid');
		$doc_id=$this->get_var('doc_id');
		
		$pid=$_SESSION['userdata']->pid;
		
		$kondisi=$base->dbGetOne("SELECT is_doctor FROM person WHERE pid='$pid'");
		
		if($kondisi=='f')
		{	
			$sql2="SELECT A.name_real,A.pid FROM person A WHERE A.is_doctor='t' ORDER BY A.name_real";
			$rs2=$base->dbquery($sql2);
			$get2=$rs2->getMenu2('doc_id',$doc_id,false,false,0,'class="textbox"');
			
			$tpl->assign('VDOKTER',$get2);
		}
		else
		{
			$tpl->assign(array(
				'none'=>'none',
				'doc_id'=>$pid,
				));		
		}
		
		
		$sql = "select * from formula_obat where fobid={$fobid} AND (is_lab='f' AND is_rad='f')";
		$rs  = $base->dbQuery($sql);
		$tpl->assign(array(
			'VTITLE'	=> $rs->fields['title'],
			'VDESC'		=> $rs->fields['description'],
			'VISI'		=> $rs->fields['isi'],
			'CMD'		=> 'formula_ubah_act&fobid='.$fobid,
			'INFO'		=>$base->getLang('info'),
			'TAMBAH_TEMPLATE_RESEP'=>$base->getlang('Edit Template Resep'),
                        'Judul'=>$base->getlang('Judul'),
                        'Template'=>$base->getlang('Template Resep'),
			'Formularium_Obat'=>$base->getLang('Formularium Obat'),
			'Test/Tindakan'=>$base->getLang('Test/Tindakan'),
			'Nilai_Normal'=>$base->getLang('Nilai Normal'),
			'Deskripsi'=>$base->getLang('Deskripsi'),
			'Simpan'=>$base->getLang('Simpan'),
			'Dokter'=>$base->getLang('Dokter'),
			'Batal'=>$base->getLang('Batal'),
			'SID'		=> MYSID,
		));
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_formula_ubah_act($base)/*{{{*/
	{
		$fobid = $this->get_var('fobid');
		$this->P['modify_id'] = $_SESSION['userdata']->pid;
		$sql = "select * from formula_obat where fobid=".$fobid;
		$rs  = $base->dbQuery($sql);
		$sqlu = $base->db->getUpdateSql($rs,$this->P);
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		$ok = $base->dbQuery($sqlu);
		if(!$ok)
		{
			$bas->db->rollBackTrans();
		}
		else
		{
			$base->db->commitTrans();
		}
		$base->kcfg['soft_error'] = false;
		
		if($this->get_var('type')=='')
			die("<script language='javascript'>document.location='?mod=formula_list&".MYSID."';</script>");
		else
			die("<script language='javascript'>document.location='?mod=dieticien_formula&cmd=formula_list&type=dieticien&".MYSID."';</script>");
						
	}/*}}}*/
	
	function sub_formula_hapus($base)/*{{{*/
	{	
		$fobid = $this->Q['fobid'];
		$tpid = $this->Q['tpid'];
		$template_paket = $this->get_var('template_paket','f');
		if($template_paket == 't'){
			$sql = "delete from template_paket where tpid = ".$tpid;
		}else{
			$sql = "delete from formula_obat where fobid=".$fobid;
		}
		$hapus = $base->dbQuery($sql);
		if(!$hapus)
		{
			die('Delete Failed...!');
		}
		else
		{
			die("<script language='javascript'>document.location='?mod=formula_list&".MYSID."';</script>");
		}
	}/*}}}*/
	
	// ============================================================================= //
	// =========================== END NORMAL VALUE ================================ //
	
	function sub_doctor_schedule_submenu2_old($base)/*{{{*/
  	{
    	$tpl = $base->_get_tpl("top_menu_sub2.html");
   	 	$tpl->Assign(array('SUBMODULENAME' => $this->modname));

    	$tpl->defineDynamicBlock('lst');
		$menus = array(
				$base->getLang('Daftar Nilai Normal') => '?mod=formula_list&' . SID,
				$base->getLang('Tambah Nilai Normal') => '?mod=formula_add&' . SID,
			);
			
    	foreach ($menus as $k=>$v)
    	{
      		$tpl->assignDynamic('lst',array(
        	'AHREF' => $v,
        	'TITLE' => $k));
      	$tpl->parseConcatDynamic('lst');
    	}
    	$this->tpl =& $tpl;
  	}/*}}}*/
	
	function sub_doctor_schedule_submenu2($base)/*{{{*/
  	{
    	$tpl = $base->_get_tpl("top_menu_sub2.html");
   	 	$tpl->Assign(array('SUBMODULENAME' => $this->modname));

    	$tpl->defineDynamicBlock('lst');
		$menus = array(
				$base->getLang('Daftar Nilai Normal') => ($this->get_var('type')=='') ? '?mod=formula_list&' . MYSID : '?mod=dieticien_formula&cmd=formula_list&type=dieticien&' . MYSID,
				$base->getLang('Tambah Nilai Normal') => ($this->get_var('type')=='') ? '?mod=formula_add&' . MYSID : '?mod=dieticien_formula&cmd=formula_add&type=dieticien&' . MYSID,
			);
			
    	foreach ($menus as $k=>$v)
    	{
      		$tpl->assignDynamic('lst',array(
        	'AHREF' => $v,
        	'TITLE' => $k));
      	$tpl->parseConcatDynamic('lst');
    	}
    	$this->tpl =& $tpl;
  	}/*}}}*/

	//**------ Add Doctor data -----**//
	function sub_doctor_assign($base)/*{{{*/
	{
		$d = new DateParse();
		$tpl = $base->_get_tpl('doctor_assign.html'); // SELASA 13 AGUSTUS
		$tpl->defineDynamicBlock(array('dept','class'));		
		
//		$base->db->debug=true;
		$this ->_fill_tpl_static_vars($base,$d,$tpl);   //static
		$this ->_fill_dynamic_vars($base,$d,$tpl,$rs);  //dynamic
		$pid = @intval($this->get_var('pid'));
		$mod = $this->get_var('mod');
		$action = $this->Q['action'];
		
		//combo buat tenaga medis by rino 
			$sql_tenaga = "SELECT title,tmid FROM tenaga_medis WHERE status=1";
			$rs_tenaga = $base->dbquery($sql_tenaga);
			
			$rs_tenaga2=$rs_tenaga->getmenu2('id_tenaga',$this->get_var('id_tenaga',$rs->fields['tmid']),true,false,0,'class=\"textbox\" id =\"id_tenaga\"');
			$tpl->assign('COM_TENAGA_MEDIS',$rs_tenaga2);

			$sql_coe = "SELECT coename,coeid FROM mst_coe WHERE is_aktif IS TRUE";
                        $rs_coe = $base->dbquery($sql_coe);

                        $rs_coe2 = $rs_coe->getmenu2('coeid',$this->get_var('coeid',$rs->fields['coeid']),true,false,0,'class=\"textbox\" id =\"coeid\"');
                        $tpl->assign('COM_COE',$rs_coe2);

		$link_pass = "<input name=\"login_name\" type=\"text\" class=\"textbox\" size=\"30\" maxlength=\"30\"><BR>Password&nbsp;&nbsp;<input name=\"login_pass\" type=\"password\" class=\"textbox\" size=\"15\" maxlength=\"15\">&nbsp;&nbsp;Konfirmasi password&nbsp;&nbsp;<input name=\"login_pass1\" type=\"password\" class=\"textbox\" size=\"15\" maxlength=\"15\">";

		$tpl->assign('VLOGIN_IDD',$link_pass);
					
		$link = "<a href=\"?mod=doctor_harga_khusus&pid=$pid\" OnClick=\"NewWindow(this.href,'550','500','auto');return false;\">[Setup Tarif Visiste]</a>";

		if((($mod == 'doctor_act_detail'))&&($mod == 'doctor_act_detail2')){
			$tpl->assign('VHARGA_DOKTER',$link);
		}else{
			$tpl->assign('VHARGA_DOKTER',''); 
			$tpl->assign('VACT','add');
		}
		
		// ==================== BEGIN MENU TARIF ===================== //
		
			$sq_trf="SELECT A.ttname,A.ttid FROM tariff_type A";
			$rs_trf=$base->dbquery($sq_trf);
			
			$rs_trf2=$rs_trf->getmenu2('id_trf',$this->get_var('id_trf'),false,false,0,'class=\"textbox\"');
			$tpl->assign('VMENU_TARIF',$rs_trf2);
		
		// ==================== END MENU TARIF ======================== //

		
			$sq_trf="SELECT A.nama_visite,A.ptvid FROM paket_tipe_visite A";
			$rs_trf=$base->dbquery($sq_trf);
			
			$rs_trf2=$rs_trf->getmenu2('ptvid',$this->get_var('ptvid'),false,false,0,'class=\"textbox\"');
			$tpl->assign('VCMBVISITE',$rs_trf2);

		
		// start dynamic tarif doctor visite ----
		$tpl->assign(array(
				'NAMA_CLASS'  =>$base->getLang('Nama Kelas'),
				'HARGA'       =>$base->getLang('Tarif Dokter'),
				'HARGA_UMUM' => $base->getLang('Umum'),
				'HARGA_PERU' => $base->getLang('Perusahaan'),
				'VPID'			=>$pid,
				'VACTION'			=>$action,
				'SID'  =>MYSID
									));

		$sql_hcid="SELECT hcid,class_name FROM hotel_class WHERE is_delete is not true and hcid <> 0 order by hcid";
		$rs = $base->dbQuery($sql_hcid);
		
		$sql_tarif="SELECT * FROM doctor_tarif_visite WHERE pid='$pid' AND hcid='%d' ";

		if($rs->EOF)
		{
			$tpl->assign('class','');
		}
		while(!$rs->EOF)
		{
			$i = $rs->fields['hcid'];
			$sqly = sprintf($sql_tarif,$i);
			$rs2 = $base->dbquery($sqly);
			($rs2->fields['tarif_khusus'] == '0.00' || $rs2->EOF )? $harga_umum = '' : $harga_umum = substr($rs2->fields['tarif_khusus'],0,strlen($rs2->fields['tarif_khusus'])-3);
			($rs2->fields['tarif_khusus_p'] == '0.00' || $rs2->EOF )? $harga_peru = '' : $harga_peru = substr($rs2->fields['tarif_khusus_p'],0,strlen($rs2->fields['tarif_khusus_p'])-3);

			$tpl->assignDynamic('class',array(
						'VNAMA_CLASS' => $rs->fields['class_name'],
						'VDTVID' =>$rs2->fields['dtvid'],
						'VHCID' => $rs->fields['hcid'],
						'VHARGA_UMUM' => $harga,
						'VHARGA_PERU' => $harga_peru
						));

			$tpl->parseConcatDynamic('class');
			$rs->moveNext();
		}
		// End dynamic tarif doctor visite --

		if ($this->page_msg != "")
		{
			$tpl->assign('ERRORMSG', $this->page_msg);
		}
		else
		{
			$tpl->assign('ERRORMSG', '');
		}
        /* close by icep 061112
		$sql = "SELECT a.did,a.name_short,b.ddid
				FROM department a
				LEFT JOIN doctor_dept b ON a.did=b.did AND b.empid=-1
				WHERE (a.admit_inpatient='t' OR a.admit_outpatient='t')
					AND a.is_inactive = 'f' AND a.is_delete='f'
					AND a.is_office = 'f'
		";
        */
        $sql = "SELECT a.did,a.name_short,b.ddid
				FROM department a
				LEFT JOIN doctor_dept b ON a.did=b.did AND b.empid=-1
				WHERE (a.admit_inpatient='t' OR a.admit_outpatient='t')
					AND a.is_inactive = 'f'
					AND a.is_office = 'f'
		";
		$rs = $base->dbquery($sql);

		if($rs->EOF) $tpl->assign('dept','');
		$no=0;
		while(!$rs->EOF)
		{	
			for($a=0;$a<4;$a++)
			{	
				($rs->fields['ddid'] != '')? $check ="CHECKED" :$check = "";
				($a == 0 )?$tr = "<tr>": $tr = "";
				($a == 3 )?$tre = "</tr>": $tre = "";
				$tpl->assignDynamic('dept',array(
							'TR' 			=>	$tr,
							'TRE' 			=>	$tre,
							'VNO' 			=> 	$no,
							'VDID'			=>	$rs->fields['did'],
							'VDDID'			=>	$rs->fields['ddid'],
							'VNAME_DEPT' 	=>	$rs->fields['name_short'],
							'CHECK'			=>	$check
						));
				if($rs->fields['did'] != '') $tpl->parseConcatDynamic('dept');
				$rs->moveNext();
				$no++;
			}
		}
	
		$tpl->assign(array(
				'Askes'				=>	$base->getlang('Askes'),
				'Poliklinik_Sore'	=>	$base->getlang('Poliklinik Sore'),
				'Poliklinik_Pagi'	=>	$base->getlang('Poliklinik Pagi'),
				'Pasien_Umum'		=>	$base->getlang('Pasien Umum'),
				'Pasien_Perusahaan'	=>	$base->getlang('Pasien Perusahaan'),
				'Tarif_Kesepakatan'	=>	$base->getlang('Tarif Kesepakatan'),
				'Tarif_Skb'			=>	$base->getlang('Tarif Skb'),
				'Rp.'				=>	$base->getlang('Rp.'),
			));
				
		$this ->tpl =& $tpl ;
	}/*}}}*/

	/** Top menu doctor module **/
	function sub_doctor_menu ($base) /*{{{*/
	{
		$tpl = $base->_get_tpl("top_menu.html");

		$tpl->defineDynamicBlock('lst');

		//CEK PAKET ANTRIAN ATAU TIDAK
    $cek_ant = $base->dbGetOne("SELECT is_show FROM appmenu_paket WHERE apmid = 903");
    if ($cek_ant != 't') {
    	$menus = array(
				$base->getLang('Jadwal Dokter')	=> array('jadwal_dokter.png', array(
					$base->getLang('Jadwal Dokter Hari Ini')	=> '?mod=doctor_schedule_list_today_kel&' . MYSID,
					$base->getLang('Setup Ruang') 				=> '?mod=poly_setup_ruang&' . MYSID,
					$base->getLang('Setup Jadwal') 				=> '?mod=doctor_add_schedule2&' . MYSID,
					$base->getLang('Cuti Dokter') 				=> '?mod=doctor_unschedule&' . MYSID,
					$base->getLang('Libur Nasional') 				=> '?mod=add_tanggal_merah&' . MYSID,
					$base->getLang('Setup Kuota JKN Spesial') => '?mod=doctor_schedule_special_kuota&' . MYSID,
				)),
				/* $base->getLang('Templates')	=> array('formularium.png', array(
					$base->getLang('Resep')       => array('formularium.png', array(
						$base->getLang('Resep Paten')       => '?mod=doctor_add_schedule_2&' . MYSID,
						$base->getLang('Resep Manual')       => '?mod=formula_resep_manual&' . MYSID,
					)),
				)), */
				$base->getLang('Template Resep')    => array('formularium.png', '?mod=doctor_add_schedule_2&' . MYSID),
        $base->getLang('Template SOAP') => array('formularium.png', '?mod=doctor_soap_template&' . MYSID), # myTask_template_soap
				// $base->getLang('Transaksi Dokter')	=> array('transaksi.png','?mod=doctor_rekap_patient&' . MYSID),
		 	);
    }else{
    	$menus = array(
				$base->getLang('Jadwal Dokter')	=> array('jadwal_dokter.png', array(
					$base->getLang('Jadwal Dokter Hari Ini')	=> '?mod=doctor_schedule_list_today_kel&' . MYSID,
					$base->getLang('Setup Ruang') 				=> '?mod=poly_setup_ruang&' . MYSID,
					$base->getLang('Setup Jadwal') 				=> '?mod=doctor_add_schedule2&' . MYSID,
					$base->getLang('Cuti Dokter') 				=> '?mod=doctor_unschedule&' . MYSID,
					$base->getLang('Libur Nasional') 				=> '?mod=add_tanggal_merah&' . MYSID,
					$base->getLang('Setup Kuota JKN Spesial') => '?mod=doctor_schedule_special_kuota&' . MYSID,
				)),
				//$base->getLang('Dokter - Pasien')	=> array('dokter_pasien.png','?mod=doctor_list_pasien&' . MYSID),
				// $base->getLang('Plasma') 			=> array('plasma.png','?mod=dept_plasma_antrian&cmd=plasma_pren&' . MYSID),
				/* $base->getLang('Templates')	=> array('formularium.png', array(
					$base->getLang('Resep')       => array('formularium.png', array(
						$base->getLang('Resep Paten')       => '?mod=doctor_add_schedule_2&' . MYSID,
						$base->getLang('Resep Manual')       => '?mod=formula_resep_manual&' . MYSID,
					)),
					//$base->getLang('Resep IP')	=> '?mod=formula_resep&cmd=formula_list_resep_ip&' . MYSID,
				)), */
				$base->getLang('Template Resep')    => array('formularium.png', '?mod=doctor_add_schedule_2&' . MYSID),
        $base->getLang('Template SOAP') => array('formularium.png', '?mod=doctor_soap_template&' . MYSID), # myTask_template_soap
				// $base->getLang('Transaksi Dokter')	=> array('transaksi.png','?mod=doctor_rekap_patient&' . MYSID),
				//$base->getLang('Dashboard')			=> array('transaksi.png','index5.php?mod=indexpage&' . MYSID),
		 	);
    }	

    if($this->S['userdata']->pid == 1) $menus[$base->getLang('Laporan SOAP')] = array('transaksi.png','?mod=doctor_report&cmd=report_soap&' . MYSID);

    /* FT-241456-TC99089-CR_2466_-_Dicom_Cathlab[AI] START */
    $menus[$base->getLang('Template Ekspertise Cathlab')] = array('formularium.png', '?mod=doctor_template&cmd=formula_list&tipe=cathlab&' . MYSID);
    /* FT-241456-TC99089-CR_2466_-_Dicom_Cathlab[AI] END */

		$mod = $this->get_var('mod');
    	$this->set_topmenu($menus, $tpl);

    	$this->tpl =& $tpl;
  	} /*}}}*/

  function sub_doctor_setup_submenu($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("top_menu_sub.html");
    $tpl->Assign(array(
      'SUBMODULENAME' => $this->modname));

    $tpl->defineDynamicBlock('lst');
    $menus = array(
			$base->getLang('Tambah Dokter') => '?mod=doctor_assign&' .MYSID,
			$base->getLang('Data Dokter')=> '?mod=doctor_list&' . MYSID,
			//$base->getLang('Kelompok Dokter')=> '?mod=doctor_group_tarif&' . MYSID,
		);
    foreach ($menus as $k=>$v)
    {
      $tpl->assignDynamic('lst',array(
        'AHREF' => $v,
        'TITLE' => $k));
      $tpl->parseConcatDynamic('lst');
    }
    //$this->tpl =& $tpl;  	
  }/*}}}*/

  function sub_doctor_add_schedule2($base)/*{{{*/
  {
    // if($_SESSION['userdata']->pid==1) $base->db->debug = true;
    $tpl = $base->_get_tpl('doctor_add_schedule2.html');
    $tpl->defineDynamicBlock('row');

    $did = $this->get_var('did');
    $pid = $this->get_var('pid');
    //echo $did;

    if($did != ''){
    	$add_dept = " AND a.did = $did";
    }

    if($pid != '' && $pid != -1){
    	$add_pid = " AND a.pid = $pid";
    }

    /* if($did == '' && ($pid == -1 || $pid == '')){
     	$limit = ' LIMIT 0';
    } */

//   echo  $did. ' | '.$pid;

    $sql = "SELECT a.* FROM department a 
    	    WHERE a.did NOT IN(18,5) 
	    	  AND   a.did IN(
  	  	              SELECT b.did FROM doctor_schedule b
		              WHERE b.did=a.did) $add_dept 
	    	ORDER BY a.name_formal $limit";
    $rs = $base->dbQuery($sql);
    if($rs->EOF)
    {
      $tpl->assign('row' , '<tr align="center"><td colspan="12"><font style="font-weight:bold;color:red">'.$base->getLang('Klik Cari Terlebih Dahulu Untuk Memunculkan Data').'</font></td></tr>');
    }
    
    while (!$rs->EOF)
    {
      $tpl->assignDynamic('row',array(
            'NAMA'        => '<b>'.$rs->fields['name_formal'].'<b>',
            'R'           => '<b>'.$rs->fields['dept_location'].'<b>',
            'SENIN'       => '',
            'SELASA'      => '',
            'RABU'        => '',
            'KAMIS'       => '',
            'JUMAT'       => '',
            'SABTU'       => '',
						'MINGGU'			=> '',
            'BGC'         => '#669999',
            ));

      $tpl->parseConcatDynamic('row');

      $sqd = "SELECT DISTINCT b.name_real, a.did, a.pid 
              FROM doctor_schedule a, person b 
              WHERE a.pid=b.pid $add_pid AND a.did={$rs->fields['did']}";
      $rd = $base->dbQuery($sqd);
      $n = 0;
      while(!$rd->EOF)
      {
      	$n++;

	$tpl->assignDynamic('row',array(
	       'BGC'   => ($n&1==1)?'#FFFFFF':'#F5F5F5'
	        ));
        /*
        $sqj = "SELECT
                    (SELECT x.start_hour||' - '||x.end_hour
                    FROM doctor_schedule x
                    WHERE x.weekday=1 AND x.pid={$rd->fields['pid']} AND x.did={$rs->fields['did']}) AS senin,
                    (SELECT x.start_hour||' - '||x.end_hour
                    FROM doctor_schedule x
                    WHERE x.weekday=2 AND x.pid={$rd->fields['pid']} AND x.did={$rs->fields['did']}) AS selasa,
                    (SELECT x.start_hour||' - '||x.end_hour
                    FROM doctor_schedule x
                    WHERE x.weekday=3 AND x.pid={$rd->fields['pid']} AND x.did={$rs->fields['did']}) AS rabu,
                    (SELECT x.start_hour||' - '||x.end_hour
                    FROM doctor_schedule x
                    WHERE x.weekday=4 AND x.pid={$rd->fields['pid']} AND x.did={$rs->fields['did']}) AS kamis,
                    (SELECT x.start_hour||' - '||x.end_hour
                    FROM doctor_schedule x
                    WHERE x.weekday=5 AND x.pid={$rd->fields['pid']} AND x.did={$rs->fields['did']}) AS jumat,
                    (SELECT x.start_hour||' - '||x.end_hour
                    FROM doctor_schedule x
                    WHERE x.weekday=6 AND x.pid={$rd->fields['pid']} AND x.did={$rs->fields['did']}) AS sabtu
                ";
        */
        $sqj = "SELECT a.weekday,to_char(a.start_hour,'00')||':'|| to_char(a.start_minute,'00') ||' - '||to_char(a.end_hour,'00') ||':'|| to_char(a.end_minute,'00') AS poe,a.dsid, a.daily_room,a.is_vip, a.spare_time, COALESCE(a.kuota_jkn, 0) AS kuota_jkn, a.kuota_non_jkn
                FROM   doctor_schedule a
                WHERE  a.pid=".$rd->fields['pid']."
                       AND a.did=".$rs->fields['did']."
                ORDER BY weekday, start_hour, start_minute";
        $rj = $base->dbQuery($sqj);
        $onClick = array("","-","-","-","-","-","-","-");
        $onClick = array();
        if($rj->EOF)
        {
           $onClick[$rj->fields['weekday']] = '<a href="?mod=pop_schedule_doctor&dsid='.$rj->fields['dsid'].'" onClick="NewWindow(\'this.href\',\'pop_schedule\',900,900,\'yes\');return false;">NaN</a>';
        }

        while(!$rj->EOF)
        { 
					// memperbaiki tampilan jam
					$rj->fields['poe'] = str_replace(': ',':',$rj->fields['poe']);

					$is_vip = ($rj->fields['is_vip'] == 't') ? "card-vip" : '';

					$content_dsid = "<div class=\"card {$is_vip}\">
						<table width=\"100%\">
							<tr>
								<td colspan=\"2\" align=\"center\">
									<a
										href=\"?mod=pop_schedule_doctor&dsid={$rj->fields['dsid']}\"
										onClick=\"NewWindow(this.href,'pop_schedule',900,900,'yes');return false;\"
										style=\"font-size: 1.25em;\"
									>
										{$rj->fields['poe']}
									</a>
								</td>
							</tr>
							<tr>
								<td align=\"center\">Kuota JKN</td>
								<td align=\"center\">{$rj->fields['kuota_jkn']}</td>
							</tr>
							<tr>
								<td colspan=\"2\">{$rj->fields['daily_room']}</td>
							</tr>
						</table>
					</div>";
					$onClick[$rj->fields['weekday']] = $onClick[$rj->fields['weekday']] . $content_dsid;

          $rj->movenext();
        }

        $tpl->assignDynamic('row',array(
            'NAMA'        => $rd->fields['name_real'],
            'R'           => '',
						'MINGGU'			=> $onClick[0],
            'SENIN'       => $onClick[1],
            'SELASA'      => $onClick[2],
            'RABU'        => $onClick[3],
            'KAMIS'       => $onClick[4],
            'JUMAT'       => $onClick[5],
            'SABTU'       => $onClick[6],
            //'BGC'         => ($n&1==1)?'#FFFFFF':'#ADC2B3',
            ));
        
        $tpl->parseConcatDynamic('row');
        $rd->moveNext();
      }
      
      $rs->moveNext();
    }

    // tampilan form untuk tambah jadwal dokter
    $d = new dateparse;
    $aksi = $this->get_var('act', 'f'); 
    $did = $this->get_var('did', -1);
    $rnd = rand(1,10000);
    $onclick = " onChange=\"window.location.replace('?mod=doctor_add_schedule2&rnd={$rnd}&did='+ this.options[this.selectedIndex].value +'&".MYSID."');message('Please Wait...');\"";
    //last edit sql dept by icep 24/04/12
    /*$sqd = "SELECT * 
						FROM
							 ((SELECT '--".$base->getLang('Pilih Departemen')."--' as name_formal,-1 as did,1 as vall) 
							 UNION 
							 (SELECT name_formal,did, 0 as vall FROM department where is_dept_list IN ('2','3') AND  is_del = FALSE AND is_inactive = FALSE)) a
						ORDER BY vall DESC, name_formal ASC";
    $rd = $base->dbQuery($sqd);*/
	$rd = $this->_get_data_department($base, 'f', '0', 't');
    $dept = $rd->getMenu2('did',$did,true,0,0,"class=\"textbox\" $onclick");

    if($did == '' || $did == -1){
    	$kosong = " WHERE 1=2";
    }
    
    $sqj =" (SELECT ' [".$base->getLang('Semua')."]' as nama,-1 as pid $kosong) 
			UNION ALL
			(SELECT a.nama as nama,a.pid 
			FROM list_dokter a,doctor_dept b where a.empid=b.empid AND b.did = '$did'  and is_discharged ='f' 
			ORDER BY nama)";
    $rj = $base->dbquery($sqj);
    $jdw = $rj->getMenu2('pid',$this->get_var('pid'),false,0,0,"class=\"textbox\"");

    $jam_sel='';
    for($i=0;$i<=24;$i++){
        $jam_sel .= "<option value=\"$i\">$i</option>";
    }
    
    $tpl->assign(array(
			'TITLE'				=> $base->getLang('Tambah Jadwal Dokter'),
			'NAMA_DEPARTEMEN'	=> $base->getLang('Departemen'),
			'NAMA_DOKTER'		=> $base->getLang('Dokter'),
			'JAM_PRAKTEK'		=> $base->getLang('Jam Praktek'),
			'HARI'				=> $base->getLang('Hari'),
			'JAM_AWAL'			=> $base->getLang('Jam Awal'),
			'JAM_AKHIR'			=> $base->getLang('Jam Akhir'),
			'Ruang'			=> $base->getLang('Ruang'),
			'Mohon Pilih Departemen dan Dokter'=> $base->getLang('Mohon Pilih Departemen dan Dokter'),
			/* ---------------------------------- */
			'SELDEPT2'			=> $dept,
			'DOCTSEL'			=> $jdw,
			'OPT_DAY'  			=> $d->get_combo_option_day($this->get_var('numday')),
			'OPT_HOUR' 			=> $d->get_combo_option_hour(),
			'OPT_HOUR_E' 		=> $jam_sel,
			'OPT_MINUTE_S'  	=> $d->get_combo_option_minute(0),
			'OPT_MINUTE_E'  	=> $d->get_combo_option_minute(0),
			'VSPARE_TIME'		=> '',
			'VROOM'			=> '',
			'BUTTON_ADD'		=> '',
			'ERRORMSG'			=> '',
			'TPB'				=> $base->getLang('Maksimal Pasien Datang Sendiri'),
			'TPP'				=> $base->getLang('Maksimal Pasien Perjanjian'),
			'PB'				=> '',
			'PP'				=> '',
			
    	));

    if($aksi == 't')
    {
    	$rec = $this->P;
			$rec['daily_room'] = $this->get_var('room');
			$rec['weekday'] = $this->get_var('bday');
			$rec['start_hour'] = $this->get_var('hour_start');
			$rec['end_hour'] = $this->get_var('hour_end');
			$rec['start_minute'] = $this->get_var('minute_start');
			$rec['end_minute'] = $this->get_var('minute_end');
			$rec['create_id'] = $rec['modify_id'] =$_SESSION['userdata']->pid;
			//KONSEP BARU INPUTAN BARU NAMUN MENGGUNAKAN FIELD YG SUDAH ADA t::fitur/ft-84048_penambahan_setup_kuotapasien_kioskv2
			$rec['max_slot'] = $this->get_var('maks_kuota');
			$rec['maks_pasien_kunjungan'] = $this->get_var('kuota_hari_ini');
			$rec['maks_pasien_perjanjian'] = $this->get_var('kuota_janji');
			//KONSEP BARU INPUTAN BARU NAMUN MENGGUNAKAN FIELD YG SUDAH ADA t::fitur/ft-84048_penambahan_setup_kuotapasien_kioskv2
			$rec['kuota_jkn'] = $this->get_var('kuota_jkn');
			$rec['kuota_non_jkn'] = $this->get_var('kuota_non_jkn');

		/*
		$sqc = "select * from doctor_schedule 
			where pid={$rec['pid']} and did={$rec['did']}
				  and weekday={$rec['weekday']} and start_hour={$rec['start_hour']}
				  and end_hour={$rec['end_hour']}";
		*/
		/*
		$sqc = "SELECT COUNT(dsid) as num_dsid FROM doctor_schedule
					WHERE weekday={$rec['weekday']} AND did={$rec['did']} AND
				  pid = {$rec['pid']}
				  AND
						  (
							((start_hour||':'||start_minute)::interval >= '{$rec['start_hour']}:{$rec['start_minute']}'::interval AND start_hour < {$rec['end_hour']} AND ) OR
							(start_hour <= {$rec['start_hour']} AND end_hour   > {$rec['start_hour']})
						  )";
		*/
		$base->db->SetFetchMode(ADODB_FETCH_ASSOC);
		$sqc = "
				SELECT dsid, LPAD(start_hour::text, 2, '0') AS start_hour, LPAD(start_minute::text, 2, '0') AS start_minute,
						LPAD(end_hour::text, 2, '0') AS end_hour, LPAD(end_minute::text, 2, '0') AS end_minute, is_vip
				FROM doctor_schedule
				WHERE weekday={$rec['weekday']} AND did={$rec['did']} AND pid = {$rec['pid']} 
				AND (
						((start_hour||':'||start_minute)::interval
						BETWEEN '{$rec['start_hour']}:{$rec['start_minute']}' AND '{$rec['end_hour']}:{$rec['end_minute']}')
						OR
						((end_hour||':'||end_minute)::interval
						BETWEEN '{$rec['start_hour']}:{$rec['start_minute']}' AND '{$rec['end_hour']}:{$rec['end_minute']}')
				  )
				";
		$exist_dsid = $base->dbQuery($sqc);		
		$base->db->SetFetchMode(ADODB_FETCH_DEFAULT);
		$num_dsid = $exist_dsid->RecordCount();		
		/* if ($this->S['userdata']->pid == 1) {
			$arr_dsid = $exist_dsid->GetArray();
			var_dump($rec['is_vip']);
			var_dump($num_dsid);
			myprint_r($_REQUEST);

			$bypass = true;
			foreach($arr_dsid as $dsid) {
				if ($dsid['is_vip'] == $rec['is_vip']) {
					$bypass = false;
					break;
				}

				myprint_r($dsid);
				$start_dsid = $dsid['start_hour'] .':'. $dsid['start_minute'];
				$start_rec = $rec['start_hour'] .':'. $rec['start_minute'];
				$end_dsid = $dsid['end_hour'] .':'. $dsid['end_minute'];
				$end_rec = $rec['end_hour'] .':'. $rec['end_hour'];
				var_dump($start_dsid);
				var_dump($start_rec);
				var_dump($end_dsid);
				var_dump($end_rec);
				var_dump(($start_rec >= $end_dsid));
				var_dump(($end_rec <= $start_dsid));
			}
			var_dump('bypass', $bypass);
			die('D.E.B.U.G');
		} */
		if($num_dsid < 1)
		{
			$rec['dsid'] = $base->dbGetOne("SELECT nextval('doctor_schedule_dsid_seq')");
			$sql = "SELECT * FROM doctor_schedule WHERE 1=2";
			$rs = $base->dbquery($sql);
			$sqli = $base->db->getInsertSQL($rs,$rec);
			$ok = $base->dbQuery($sqli);
		}
		else
		{
			die('<script language="javascript">alert(\'Jadwal sudah ada !\');window.opener.location.replace(\'?mod=doctor_add_schedule2&'.MYSID.'\');window.close();</script>');
		}
		// $this->myprint_r($rec);
		// die();
		// SYNC TO MOBILE
    $config = $this->set_config_api_upload($base);
  	$rsid = $config['rsid_v2'];
  	$token = $config['token_v2'];

		$arr_data['rskey'] = $token;
		$arr_data['rsid'] = $rsid;

		$arr_dsid = $base->dbGetOne("SELECT string_agg(d.dsid::text,';') as arr_dsid
																from poly_tdk_list a
																left join poly_tdk_list_sub b on b.ptiid = a.ptiid 
																left join poly_tdk_sub c on b.ptsid = c.ptsid 
																left join doctor_schedule d on d.did = c.did 
																left join person f ON f.pid = d.pid 
																where a.is_autocharge is true 
																and a.ptiid not in (select x.ptiid 
																		from poly_tdk_tarif  x
																		join poly_tdk_list y on (y.ptiid = x.ptiid and y.is_autocharge is true)
																		where x.tarif_tdk > 0 
																		and x.is_active is true
																		and x.periode_start <= now()
																		and x.ttid = f.ttid
																		group by x.ptiid
																	)
																and a.is_del is not true 
																");
		$arr_dsid = explode(';', $arr_dsid);
		
		if (in_array($rec['dsid'], $arr_dsid)) {
			$data['status']		= 'f';
		}else{
			$data['status']		= $rec['status'];
		}
		$item_act = 'add';
		$data['dsid']	= $rec['dsid'];
		$data['pid']		= $rec['pid'];
		$data['did']		= $rec['did'];
		$data['weekday']	= $rec['weekday'];
		$data['start_hour']		= $rec['start_hour'];
		$data['end_hour']		= $rec['end_hour'];
		$data['start_minute']	= $rec['start_minute'];
		$data['end_minute']		= $rec['end_minute'];
		$data['created_id']		= $rec['create_id'];
		$data['create_time']		= 'NOW()';//$rec['create_time'];
	
		$data['rsid']		= $rsid;
		$data['tipe']		= $rec['tipe'];
		$arr[] = $data;
		$arr_data['data'] = $arr;
		$json_data = json_encode($arr_data);

		$result_push = $this->sub_PushApi($base, '/push/hospital_save_skedul_dokter', $item_act, $json_data);
		$value = json_decode($result_push, true);
		if(count($value)>0){
			for($i=0;$i< count($value);$i++){
				$rx[$i] = $value[$i]; 
				if($rx[$i]['success'] > 0){
					//$res[$i] = $log->_wservices_log(conf::LOG_SKEDUL,$rx[$i]['data']['dsid']);
					echo $rx[$i]['success']." data : ".$i." => ".$rx[$i]['data']['dsid']." : ok<br/>";
					$up_regpid = ($up_regpid<$rx[$i]['data']['dsid'])?$rx[$i]['data']['dsid']:$up_regpid;
				} else {
					//$res[$i] = $log->_wservices_log(conf::LOG_SKEDUL,$rx['data']['dsid']);
					echo $rx[$i]['success']." data : ".$i." => ".$rx[$i]['data']['dsid']." : nothing<br/>";
				}
				$lastid = $rx[$i]['data']['dsid'];
			}				
			// $this->_wservices_log($base, $this->LOG_SKEDUL, $lastid);		
		} else {
			echo "nothing!";
			print_r($result);
		}

    // SYNC TO MOBILE

		die('<script language="javascript">window.opener.location.replace(\'?mod=doctor_add_schedule2&did='.$this->get_var('did').'&'.MYSID.'\');window.close();</script>');
    }
    
	$this->info_rs($base, $tpl);
	$tpl->assign(array(
		'POLIKLINIK'=>$base->getlang('POLIKLINIK'),
		//'JADWAL_PRAKTEK_DOKTER_RS_IBU_DAN_ANAK_BRAWIJAYA'=>$base->getlang('JADWAL PRAKTEK DOKTER RS IBU DAN ANAK BRAWIJAYA'),
		'Info&amp;Pdf_Via_Telp_Ext'=>$base->getlang('Info&Pdf Via Telp Ext'),
		'TELP'=>$base->getlang('TELP'),
		'RUANG'=>$base->getlang('RUANG'),
		'SENIN'=>$base->getlang('SENIN'),
		'SELASA'=>$base->getlang('SELASA'),
		'RABU'=>$base->getlang('RABU'),
		'KAMIS'=>$base->getlang('KAMIS'),
		'JUMAT'=>$base->getlang('JUMAT'),
		'SABTU'=>$base->getlang('SABTU'),
		'MINGGU'=>$base->getlang('MINGGU'),
		'Lama_Periksa_per_Pasien'=>$base->getlang('Lama Periksa per Pasien'),
		'Menit'=>$base->getlang('Menit'),
		'Orang'=>$base->getlang('Orang'),
		'Simpan'=>$base->getlang('Cari'),
		'Batal'=>$base->getlang('Batal'),
		));
	
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_doctor_add_schedule2_add($base) /*{{*/
  {
	  $tpl = $base->_get_tpl('pop_doctor_schedule_add.html');
	  $this->info_rs($base, $tpl);
	   $d = new dateparse;
    $aksi = $this->get_var('act', 'f');
    $did = $this->get_var('did', -1);
    $rnd = rand(1,10000);
		$onclick = " onChange=\"window.location.replace('?mod=doctor_add_schedule2_add_nh&rnd={$rnd}&did='+ this.options[this.selectedIndex].value +'&".MYSID."');message('Please Wait...');\"";
		$rd = $this->_get_data_department($base, 'f', '0', 't');
    $dept = $rd->getMenu2('did',$did,true,0,0," id=\"did\" class=\"textbox\" $onclick");
	$prid = $this->get_var('prid', null, 'int');

    if($did == -1 ){
        $add_did = "";
    }else{
        $add_did = " AND b.did = '$did' ";
    }

    $sqj ="(SELECT ' [".$base->getLang('Pilih dokter')."]' as nama,-1 as pid, NULL as kd_dpjp)
                        UNION ALL
                        (SELECT a.nama as nama, a.pid, c.kd_dpjp
                        FROM list_dokter a, doctor_dept b, emp c where a.empid=b.empid AND a.empid=c.empid AND b.did = '$did'  and a.is_discharged ='f'
                        ORDER BY nama)";
    $rj = $base->dbquery($sqj);
    $jdw = $rj->getMenu2('pid',$this->get_var('pid'),false,0,0,'class="textbox" id="pid"');
		$rj->moveFirst();
		$list_dokter = $rj->GetArray();

    $jam_sel='';
    for($i=0;$i<=24;$i++){
        $jam_sel .= "<option value=\"$i\">$i</option>";
    }

	$sql_ruang = "SELECT CONCAT(a.plname, ' - ', b.prname) as nama, b.prid
						FROM poly_lantai a
						INNER JOIN poly_ruang b ON a.plid = b.plid
						ORDER BY a.plname, b.prname";
$rs_ruang = $base->dbquery($sql_ruang);
$cb_ruang = $rs_ruang->getMenu2('prid', $prid, true, 0, true, 'class="textbox" id="prid"');


	  $tpl->assign([
				'TITLE' => $base->getLang('Tambah Jadwal Dokter'),
        'NAMA_DEPARTEMEN' => $base->getLang('Departemen'),
        'NAMA_DOKTER' => $base->getLang('Dokter'),
        'JAM_PRAKTEK' => $base->getLang('Jam Praktek'),
        'HARI' => $base->getLang('Hari'),
        'JAM_AWAL' => $base->getLang('Jam Awal'),
        'JAM_AKHIR' => $base->getLang('Jam Akhir'),
        'Ruang' => $base->getLang('Ruang'),
        'Jam mulai tidak boleh lebih besar dari jam selesai' => $base->getLang('Jam mulai tidak boleh lebih besar dari jam selesai'),
        'Lama periksa per pasien belum diisi !' => $base->getLang('Lama periksa per pasien belum diisi !'),
        'Dokter belum dipilih !' => $base->getLang('Dokter belum dipilih !'),
        'Mohon Pilih Departemen dan Dokter'=> $base->getLang('Mohon Pilih Departemen dan Dokter'),
        /* ---------------------------------- */
        'SELDEPT2'                      => $dept,
        'DOCTSEL'                       => $jdw,
        'OPT_DAY'                       => $d->get_combo_option_day($this->get_var('numday')),
        'OPT_HOUR'                      => $d->get_combo_option_hour(),
        'OPT_HOUR_E'            => $jam_sel,
        'OPT_MINUTE_S'          => $d->get_combo_option_minute(0),
        'OPT_MINUTE_E'          => $d->get_combo_option_minute(0),
        'VSPARE_TIME'           => '',
        'VROOM'                 => '',
        'BUTTON_ADD'            => '',
        'ERRORMSG'                      => '',
        'TPB'                           => $base->getLang('Maksimal Pasien Datang Sendiri'),
        'TPP'                           => $base->getLang('Maksimal Pasien Perjanjian'),
        'PB'                            => '',
        'PP'                            => '',
        'POLIKLINIK'=>$base->getlang('POLIKLINIK'),
        //'JADWAL_PRAKTEK_DOKTER_RS_IBU_DAN_ANAK_BRAWIJAYA'=>$base->getlang('JADWAL PRAKTEK DOKTER RS IBU DAN ANAK BRAWIJAYA'),
        'Info&amp;Pdf_Via_Telp_Ext'=>$base->getlang('Info&Pdf Via Telp Ext'),
        'TELP'=>$base->getlang('TELP'),
        'RUANG'=>$base->getlang('RUANG'),
        'SENIN'=>$base->getlang('SENIN'),
        'SELASA'=>$base->getlang('SELASA'),
        'RABU'=>$base->getlang('RABU'),
        'KAMIS'=>$base->getlang('KAMIS'),
        'JUMAT'=>$base->getlang('JUMAT'),
        'SABTU'=>$base->getlang('SABTU'),
        'MINGGU'=>$base->getlang('MINGGU'),
        'Lama_Periksa_per_Pasien'=>$base->getlang('Lama Periksa per Pasien'),
        'Menit'=>$base->getlang('Menit'),
        'Orang'=>$base->getlang('Orang'),
        'Simpan'=>$base->getlang('Submit'),
        'Batal'=>$base->getlang('Batal'),
        'disp_qc' => ($_SESSION["userdata"]->pid == 1) ? '' : 'none',

				'LIST_DOKTER' => json_encode($list_dokter, true),
    		'disp_cek_kuota' => $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'pendaftaran_cek_kuota'") == 't' ? '' : 'none',
				'VKUOTA_JKN' => $rs->fields['kuota_jkn'],
				'VKUOTA_NON_JKN' => $rs->fields['kuota_non_jkn'],
				'CBRUANG' => $cb_ruang,
    ]);

	  $this->tpl = $tpl;
  }

  function sub_pop_doctor_schedule($base)/*{{{*/
  {
  	//if ($this->S['userdata']->pid == 1) $base->db->debug = true;
  	$tpl = $base->_get_tpl('pop_doctor_schedule.html');
    $d = new dateparse;
    $act = $this->get_var('act', 0);
    $dsid = $this->get_var('dsid', 0);
    $dsid_new = $this->get_var('vdsid', $dsid);
    $sql = "select * from doctor_schedule where dsid=".$dsid;
    $rs = $base->dbQuery($sql);
    $did = $this->get_var('did', $rs->fields['did']);
    $pid = $this->get_var('pid', $rs->fields['pid']);
    $bday = $this->get_var('bday', $rs->fields['weekday']);
    $start_hour = $this->get_var('hour_start', $rs->fields['start_hour']);
    $start_minute = $this->get_var('minute_start', $rs->fields['start_minute']);
    $end_minute = $this->get_var('minute_end', $rs->fields['end_minute']);
    $max_slot = $this->get_var('maks_kuota', $rs->fields['max_slot']);
    $max_slot = $max_slot == '' ? 0 : $max_slot;
    $maks_pasien_kunjungan = $this->get_var('kuota_hari_ini', $rs->fields['maks_pasien_kunjungan']);
    $maks_pasien_kunjungan = $maks_pasien_kunjungan == '' ? 0 : $maks_pasien_kunjungan;
    $maks_pasien_perjanjian = $this->get_var('kuota_janji', $rs->fields['maks_pasien_perjanjian']);
    $maks_pasien_perjanjian = $maks_pasien_perjanjian == '' ? 0 : $maks_pasien_perjanjian;
    $persen_today = $max_slot == 0 ? 0 : round(($maks_pasien_kunjungan / $max_slot) * 100,2);
    $persen_janji = $max_slot == 0 ? 0 : round(($maks_pasien_perjanjian / $max_slot) * 100,2);
    $is_vip = $this->get_var('is_vip', $rs->fields['is_vip']);
	$prid = $this->get_var('prid', null, 'int');
	$is_active =   $this->get_var('is_active', $rs->fields['is_active']);

	//die($is_active);

    if(!$is_vip) $is_vip = 'f';

    if($act == 0) {  	
    	$rnd = rand(1,10000);
    	$onclick = " onChange=\"window.location.replace('?mod=pop_schedule_doctor&rnd={$rnd}&did='+ this.options[this.selectedIndex].value +'&vdsid=' + frm1.vdsid.value + '&".MYSID."');message('Please Wait...');\"";

			/*
    	$sqd = "(SELECT '[Pilih Departemen]' as name_formal,-1 as did) UNION SELECT name_formal,did FROM department where did NOT IN(17,5,15) ORDER BY name_formal DESC";
    	$rd = $base->dbQuery($sqd);
    	$dept = $rd->getMenu2('did',$did,false,0,0,"class=\"textbox\" $onclick");

    	$sqj ="(SELECT ' [Semua]' as nama,-1 as pid) UNION SELECT a.nama as nama,a.pid FROM list_dokter a,doctor_dept b where a.empid=b.empid and b.did='$did' and is_discharged ='f' ORDER BY nama";
    	$rj = $base->dbquery($sqj);
    	$jdw = $rj->getMenu2('pid',$pid,false,0,0,"class=\"textbox\"");
			*/

    	$jam_sel='';
    	for($i=0;$i<=24;$i++){
    		if($rs->fields['end_hour'] == $i) $selected = "selected";
				else $selected = "";
        $jam_sel .= "<option value=\"$i\" $selected>$i</option>";
    	}

			$rs_doc = $base->dbQuery("SELECT a.nama, b.kd_dpjp FROM list_dokter a, emp b WHERE a.empid = b.empid AND a.pid = {$rs->fields['pid']} ");

			$rs_prid = $base->dbQuery("SELECT a.plname||' - '||b.prname, b.prid FROM poly_lantai a, poly_ruang b WHERE a.plid = b.plid ORDER BY a.plname||' - '||b.prname");
			$cb_prid = $rs_prid->getMenu2('prid', $rs->fields['prid'], true, 0, false, 'id="prid"');
    	$tpl->assign(array(
    		'VDSID'			=> $dsid_new,
    		'disp_cek_kuota' => $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'pendaftaran_cek_kuota'") == 't' ? '' : 'none',
				'DSID'                 	=> $dsid,
      	'TITLE'                 => $base->getLang('Edit Jadwal Dokter'),
      	'NAMA_DEPARTEMEN'       => $base->getLang('Departemen'),
      	'NAMA_DOKTER'           => $base->getLang('Dokter'),
      	'HARI'                  => $base->getLang('Hari'),
      	'JAM_AWAL'              => $base->getLang('Jam Awal'),
      	'Ruang'              => $base->getLang('Ruang'),
				'VROOM'              => $base->getLang('Ruang'),
				// start hendri 20-05-2018
				'Lantai'              => $base->getLang('Lantai'),
				'VFLOOR'              => $this->get_var('floor', $rs->fields['daily_floor']),
				// end hendri 20-05-2018
				'JAM_AKHIR'             => $base->getLang('Jam Akhir'),
        	/* ---------------------------------- */
				'VPID'			=> $this->get_var('pid', $rs->fields['pid']),
				'VDID'			=> $this->get_var('did', $rs->fields['did']),
        	//'SELDEPT2'              => $dept,
				'SELDEPT2'		=> $base->dbGetOne('SELECT name_formal FROM department WHERE did='.$rs->fields['did']),
        	//'DOCTSEL'               => $jdw,
				'DOCTSEL'		=> $rs_doc->fields['nama'],
      	'OPT_DAY'               => $d->get_combo_option_day($bday),
      	'OPT_HOUR'              => $d->get_combo_option_hour($start_hour),
      	'OPT_HOUR_E'            => $jam_sel,
      	'OPT_MINUTE_S'          => $d->get_combo_option_minute($start_minute),
      	'OPT_MINUTE_E'          => $d->get_combo_option_minute($end_minute),
      	'VSPARE_TIME'           => $this->get_var('spare_time', $rs->fields['spare_time']),
      	'VROOM'           	=> $this->get_var('room', $rs->fields['daily_room']),
				'TPB'					=>	$base->getLang('Maksimal Pasien Datang Sendiri'),
				'TPP'					=>	$base->getLang('Maksimal Pasien Perjanjian'),
				'Menit'					=>$base->getLang('Menit'),
				'Lama Periksa per Pasien'=>$base->getLang('Lama Periksa per Pasien'),
				'Simpan'				=>$base->getLang('Simpan'),
				'Hapus'					=>$base->getLang('hapus'),
				'Batal'					=>$base->getLang('batal'),
				'Orang'					=>$base->getLang('Orang'),
				'PB'					=>	$rs->fields['maks_pasien_kunjungan'],
				'PP'					=>	$rs->fields['maks_pasien_perjanjian'],
				'DELAY'					=>	$base->getLang('Dokter Telat'),
				'delay_period'			=>	@intval($rs->fields['delay_period'])/60,
				'menit'					=>	$base->getLang('Menit'),
				'maks_kuota' => $max_slot,
				'kuota_hari_ini' => $maks_pasien_kunjungan,
				'kuota_janji' => $maks_pasien_perjanjian,
				'persen_hari_ini' => $persen_today,
				'persen_janji' => $persen_janji,
        'disp_qc' => ($_SESSION["userdata"]->pid == 1) ? '' : 'none',
				'chk_vip' => ($is_vip == 't') ? 'checked="checked"' : '',

				'VWEEKDAY' => $rs->fields['weekday'],
				'VKD_DPJP' => $rs_doc->fields['kd_dpjp'],
				'VKUOTA_JKN' => $rs->fields['kuota_jkn'],
				'VKUOTA_NON_JKN' => $rs->fields['kuota_non_jkn'],

				'CB_PRID' => $cb_prid,
				'chk_active' => ($is_active == 't') ? 'checked="checked"' : '',
      ));
			$this->tpl = $tpl;
    }elseif($act == 1) {
    	$rec = $this->P;

			$rec['daily_room'] = $this->get_var('room');
			// start hendri 20-05-2018
			$rec['daily_floor'] = $this->get_var('floor');
			// end hendri 20-05-2018
      $rec['weekday'] = $this->get_var('bday');
      $rec['start_hour'] = $this->get_var('hour_start');
      $rec['end_hour'] = $this->get_var('hour_end');
			$rec['start_minute'] = $this->get_var('minute_start');
      $rec['end_minute'] = $this->get_var('minute_end');
      $rec['create_id'] = $rec['modify_id'] =$_SESSION['userdata']->pid;
			//KONSEP BARU INPUTAN BARU NAMUN MENGGUNAKAN FIELD YG SUDAH ADA t::fitur/ft-84048_penambahan_setup_kuotapasien_kioskv2
			$rec['max_slot'] = $this->get_var('maks_kuota');
			$rec['maks_pasien_kunjungan'] = $this->get_var('kuota_hari_ini');
			$rec['maks_pasien_perjanjian'] = $this->get_var('kuota_janji');
			//KONSEP BARU INPUTAN BARU NAMUN MENGGUNAKAN FIELD YG SUDAH ADA t::fitur/ft-84048_penambahan_setup_kuotapasien_kioskv2
			$rec['delay_period'] = (($this->get_var('delay_period')!='') || ($this->get_var('delay_period')!=0))?@intval($this->get_var('delay_period'))*60:'';
			$rec['is_delay'] = (($this->get_var('delay_period')!='') || ($this->get_var('delay_period')!=0))?'t':'';
			$rec['delay_date'] = (($this->get_var('delay_period')!='') || ($this->get_var('delay_period')!=0))?date('Y-m-d H:i:s'):'';
			$rec['is_vip']  = $is_vip = $this->get_var('is_vip', 'f');
			$rec['kuota_jkn']  = $kuota_jkn = $this->get_var('kuota_jkn');
			$rec['kuota_non_jkn']  = $kuota_non_jkn = $this->get_var('kuota_non_jkn');
			$rec['prid']  = $prid = $this->get_var('prid', null, 'int');
			$rec['is_active']  = ($this->get_var('is_active') == 't') ? 't' : 'f';

			$sqc = "
				SELECT COUNT(dsid) as num_dsid
				FROM doctor_schedule
				WHERE weekday={$rec['weekday']} AND did={$rec['did']} AND pid = {$rec['pid']} AND dsid != {$dsid} 
				AND (
						((start_hour||':'||start_minute)::interval
						BETWEEN '{$rec['start_hour']}:{$rec['start_minute']}' AND '{$rec['end_hour']}:{$rec['end_minute']}')
						OR
						((end_hour||':'||end_minute)::interval
						BETWEEN '{$rec['start_hour']}:{$rec['start_minute']}' AND '{$rec['end_hour']}:{$rec['end_minute']}')
				  )
				";	
      $num_dsid = $base->dbGetOne($sqc);
      if($num_dsid == 0){
				$ok = TRUE;
				
				// BEGIN HISTORY TRACKING for EDIT - Ambil data LAMA sebelum diupdate
				$sql_history_select = "SELECT *, NOW() as changed_at, 'EDIT' as action_type, {$this->S['userdata']->pid} as changed_by, modify_time as valid_from, NOW()::date as valid_to FROM doctor_schedule WHERE dsid='$dsid_new'";
				$rs_history = $base->dbquery($sql_history_select);
				if (!$rs_history->EOF) {
					// Insert data lama ke history
					$sql_history_insert = "INSERT INTO doctor_schedule_history 
						(dsid, pid, did, weekday, start_hour, start_minute, end_hour, end_minute, spare_time, is_vip, valid_from, valid_to, action_type, changed_by, changed_at, kuota_jkn, kuota_non_jkn, prid, is_active)
						SELECT dsid, pid, did, weekday, start_hour, start_minute, end_hour, end_minute, spare_time, is_vip, valid_from, valid_to, action_type, changed_by, changed_at, kuota_jkn, kuota_non_jkn, prid, is_active
						FROM (" . $sql_history_select . ") AS hist_data";
					$base->dbquery($sql_history_insert);
				}
				// END HISTORY TRACKING


				$ok = $base->dbQuery("INSERT INTO doctor_schedule_backup
					SELECT nextval('doctor_schedule_backup_dsbid_seq'), {$this->S['userdata']->pid}, now(), 'edit-jadwal-dokter', *
					FROM doctor_schedule
					WHERE dsid = {$dsid_new}");

        $sql = "SELECT * FROM doctor_schedule WHERE dsid=".$dsid_new;
        $rs = $base->dbquery($sql);
		//die($is_active);
        $sqli = $base->db->getUpdateSQL($rs,$rec);
        $ok = $base->dbQuery($sqli);

        // SYNC TO MOBILE
        $config = $this->set_config_api_upload($base);
      	$rsid = $config['rsid_v2'];
      	$token = $config['token_v2'];

				$arr_data['rskey'] = $token;
				$arr_data['rsid'] = $rsid;

				$arr_dsid = $base->dbGetOne("SELECT string_agg(d.dsid::text,';') as arr_dsid
					from poly_tdk_list a
					left join poly_tdk_list_sub b on b.ptiid = a.ptiid
					left join poly_tdk_sub c on b.ptsid = c.ptsid
					left join doctor_schedule d on d.did = c.did
					left join person f ON f.pid = d.pid
					where a.is_autocharge is true
						and a.ptiid not in (select x.ptiid
							from poly_tdk_tarif  x
							join poly_tdk_list y on (y.ptiid = x.ptiid and y.is_autocharge is true)
							where x.tarif_tdk > 0
							and x.is_active is true
							and x.periode_start <= now()
							and x.ttid = f.ttid
							group by x.ptiid
						)
						and a.is_del is not true");

				$arr_dsid = explode(';', $arr_dsid);

				if (in_array($rec['dsid'], $arr_dsid)) {
					$data['status'] = 'f';
				}else{
					$data['status'] = $rec['status'];
				}

				$item_act             = 'add';
				$data['dsid']         = $rec['dsid'];
				$data['pid']          = $rec['pid'];
				$data['did']          = $rec['did'];
				$data['weekday']      = $rec['weekday'];
				$data['start_hour']   = $rec['start_hour'];
				$data['end_hour']     = $rec['end_hour'];
				$data['start_minute'] = $rec['start_minute'];
				$data['end_minute']   = $rec['end_minute'];
				$data['created_id']   = $rec['create_id'];
				$data['create_time']  = 'NOW()'; //$rec['create_time'];
				$data['rsid']         = $rsid;
				$data['tipe']         = $rec['tipe'];
				$data['is_vip']       = $rec['is_vip'];
				$data['is_active']    = $rec['is_active'];

				$arr[] = $data;
				$arr_data['data'] = $arr;
				$json_data = json_encode($arr_data);

				$result_push = $this->sub_PushApi($base, '/push/hospital_save_skedul_dokter', $item_act, $json_data);
				$value = json_decode($result_push, true);
				if(count($value)>0){
					for($i=0;$i< count($value);$i++){
						$rx[$i] = $value[$i]; 
						if($rx[$i]['success'] > 0){
							//$res[$i] = $log->_wservices_log(conf::LOG_SKEDUL,$rx[$i]['data']['dsid']);
							echo $rx[$i]['success']." data : ".$i." => ".$rx[$i]['data']['dsid']." : ok<br/>";
							$up_regpid = ($up_regpid<$rx[$i]['data']['dsid'])?$rx[$i]['data']['dsid']:$up_regpid;
						} else {
							//$res[$i] = $log->_wservices_log(conf::LOG_SKEDUL,$rx['data']['dsid']);
							echo $rx[$i]['success']." data : ".$i." => ".$rx[$i]['data']['dsid']." : nothing<br/>";
						}
						$lastid = $rx[$i]['data']['dsid'];
					}				
					// $this->_wservices_log($base, $this->LOG_SKEDUL, $lastid);		
				} else {
					echo "nothing!";
					print_r($result);
				}
        // SYNC TO MOBILE

				if($rec['delay_period']>0) {
					// insert dokter telat datang
					$sqli = "INSERT INTO regpatient_sequence(regpid,doc_id,dsid,did,reg_date,examine_period,urutan) VALUES (0,".$this->get_var('pid', $rs->fields['pid']).",".$dsid_new.",".$this->get_var('did', $rs->fields['did']).", '".date('Y-m-d H:i:s')."', ".$rec['delay_period'].",0)";
					if($ok) $ok = $base->dbQuery($sqli);
				}
				die('<script language="javascript">window.opener.location.reload();window.close();</script>');
      }else{
				die('<script language="javascript">alert(\''.$base->getLang('Jadwal Dokter sudah ada').' !\');window.location.replace(\'?mod=pop_schedule_doctor&dsid='.$dsid_new.'\');</script>');
			}
    }elseif($act == 2) {
  		//cek apakah pada jadwal tersebut sudah ada pasien perjanjian atau belum. 
      //(munculkan informasi apabila ada pasien yang sudah melakukan perjanjian).
      //request mang akims
      $qcek = "SELECT count(dsid) FROM perjanjian WHERE dsid=".$dsid_new;
      $cek  = $base->dbGetOne($qcek);
      if($cek>0){
      	die('<script language="javascript">alert(\''.$base->getLang('Jadwal Dokter sudah dipakai oleh pasien perjanjian, hapus gagal!').' !\');window.location.replace(\'?mod=pop_schedule_doctor&dsid='.$dsid_new.'\');</script>');
      }else{

      	$data_db = $base->dbQuery("SELECT * FROM doctor_schedule WHERE dsid = ".$dsid_new);

		// BEGIN HISTORY TRACKING for DELETE - Ambil data yang akan dihapus
        $sql_history_select = "SELECT *, NOW() as changed_at, 'DELETE' as action_type, {$this->S['userdata']->pid} as changed_by, modify_time as valid_from, NOW()::date as valid_to FROM doctor_schedule WHERE dsid='$dsid_new'";
        $rs_history = $base->dbquery($sql_history_select);
        if (!$rs_history->EOF) {
                // Insert data yang dihapus ke history
                $sql_history_insert = "INSERT INTO doctor_schedule_history 
                    (dsid, pid, did, weekday, start_hour, start_minute, end_hour, end_minute, spare_time, is_vip, valid_from, valid_to, action_type, changed_by, changed_at, kuota_jkn, kuota_non_jkn, prid, is_active)
                    SELECT dsid, pid, did, weekday, start_hour, start_minute, end_hour, end_minute, spare_time, is_vip, valid_from, valid_to, action_type, changed_by, changed_at, kuota_jkn, kuota_non_jkn, prid, is_active
                    FROM (" . $sql_history_select . ") AS hist_data";
                $base->dbquery($sql_history_insert);
        }
        // END HISTORY TRACKING


				$ok = $base->dbQuery("INSERT INTO doctor_schedule_backup
					SELECT nextval('doctor_schedule_backup_dsbid_seq'), {$this->S['userdata']->pid}, now(), 'delete-jadwal-dokter', *
					FROM doctor_schedule
					WHERE dsid = {$dsid_new}");

      	$sqli = "delete from doctor_schedule where dsid=".$dsid_new;
				$ok = $base->dbQuery($sqli);

        // SYNC TO MOBILE
		    $config = $this->set_config_api_upload($base);
		  	$rsid = $config['rsid_v2'];
		  	$token = $config['token_v2'];

				$arr_data['rskey'] = $token;
				$arr_data['rsid'] = $rsid;

				$item_act = 'add';
				$data['dsid']	= $data_db->fields['dsid'];
				$data['pid']		= $data_db->fields['pid'];
				$data['did']		= $data_db->fields['did'];
				$data['weekday']	= $data_db->fields['weekday'];
				$data['start_hour']		= $data_db->fields['start_hour'];
				$data['end_hour']		= $data_db->fields['end_hour'];
				$data['start_minute']	= $data_db->fields['start_minute'];
				$data['end_minute']		= $data_db->fields['end_minute'];
				$data['created_id']		= $data_db->fields['create_id'];
				$data['create_time']		= 'NOW()';//$data_db->fields['create_time'];
				$data['status']		= $data_db->fields['status'];
				$data['rsid']		= $rsid;
				$data['tipe']		= $rec['tipe'];
				$data['delete']		= 1;
				$arr[] = $data;
				$arr_data['data'] = $arr;
				$json_data = json_encode($arr_data);

				$result_push = $this->sub_PushApi($base, '/push/hospital_save_skedul_dokter', $item_act, $json_data);
				$value = json_decode($result_push, true);
				if(count($value)>0){
					for($i=0;$i< count($value);$i++){
						$rx[$i] = $value[$i]; 
						if($rx[$i]['success'] > 0){
							//$res[$i] = $log->_wservices_log(conf::LOG_SKEDUL,$rx[$i]['data']['dsid']);
							echo $rx[$i]['success']." data : ".$i." => ".$rx[$i]['data']['dsid']." : ok<br/>";
							$up_regpid = ($up_regpid<$rx[$i]['data']['dsid'])?$rx[$i]['data']['dsid']:$up_regpid;
						} else {
							//$res[$i] = $log->_wservices_log(conf::LOG_SKEDUL,$rx['data']['dsid']);
							echo $rx[$i]['success']." data : ".$i." => ".$rx[$i]['data']['dsid']." : nothing<br/>";
						}
						$lastid = $rx[$i]['data']['dsid'];
					}				
					// $this->_wservices_log($base, $this->LOG_SKEDUL, $lastid);		
				} else {
					echo "nothing!";
					print_r($result);
				}
				// die();
		    // SYNC TO MOBILE
                
        die('<script language="javascript">window.opener.location.reload();window.close();</script>');    
      }
    }
  }/*}}}*/

	/** Doctor Add Schedule **/
	function sub_doctor_add_schedule($base)/*{{{*/
	{
		#$base->db->debug =true;
		$tpl = $base->_get_tpl('doctor_add_schedule.html');
		$d = new DateParse();
		$did = @intval($this->get_var('did'));
		$did2 = $this->get_var('did2');
		$pid = @intval($this->get_var('pid'));

		
		$sql = "(SELECT '[".$base->getLang('Pilih Departemen')."]' as name_formal,-1 as did) UNION SELECT name_formal,did FROM department where did NOT IN(17,5,15) ORDER BY name_formal DESC";
		$rs1 = $base->dbquery($sql);
		
		if($did != ''){
		$sql1 = "SELECT name_short,did FROM department  WHERE did='".$did."'";
		$rs11 = $base->dbquery($sql1);
		}

		$sql ="(SELECT ' [Semua]' as nama,-1 as pid) UNION SELECT a.nama as nama,a.pid FROM list_dokter a,doctor_dept b where a.empid=b.empid and b.did='$did' and is_discharged ='f' ORDER BY nama"; 
		
		$rs2 = $base->dbquery($sql);

		if (!$did) $did = $rs1->fields['did'];
		if (!$pid) $pid = $rs2->fields['pid'];
		if ($pid == -1) //all
		{
			$sql = "";
		}
		else
		{
			$sql = " AND a.pid='$pid'";
		}
		
		$tpl->defineDynamicBlock('jadwal');
		$colisi = 'bgcolor="#CC9966"';
		/*///jadwal dokter spy ga bentrok
    //edited end_hour
		$sqlx = "SELECT a.start_hour,(a.end_hour-1)as end_hour,a.pid,a.did,a.weekday,a.dsid
						 FROM doctor_schedule a, list_dokter b
						 WHERE a.pid=b.pid AND a.weekday='%d'  AND is_discharged ='f' AND a.did='$did' $sql";
		//loop harii
		for ($i=0; $i<7; $i++)
		{
			$tpl->assignDynamic('jadwal',array('HARI' => $d->dayname[$i]));
			$sqly = sprintf($sqlx,$i);
			$rs3 = $base->dbquery($sqly);
		  //collect datas
			$jam = array();
			while (!$rs3->EOF)
			{
				$starth = $rs3->fields['start_hour'];
				$endh   = $rs3->fields['end_hour'];
				$jdid   = $rs3->fields['did'];
				$jpid   = $rs3->fields['pid'];
				$dsid   = $rs3->fields['dsid'];
				$wday   = $rs3->fields['weekday'];
				for ($k=$starth;$k<=$endh; $k++)
				{
					$dok_nm = $this->_get_doctor_name($base,@intval($jpid));
					$tip = "onMouseOver=\"toolTip('".$dok_nm.", Jam : ".$starth." -  ".($endh+1)." ', '#FF0000', '#FFFFFF','#000000')\" onMouseOut=\"toolTip()\"";
					$jam[$k] = "onClick=\"show_edit_form($starth,$endh,$jdid,$wday,$jpid,$dsid);\" style=\"cursor:hand\" ". $colisi.$tip;
				}
				$rs3->moveNext();
			}
			//loop jam
			for ($j=0; $j<24; $j++)
			{
				$tpl->assignDynamic('jadwal',array("BG$j" => $jam[$j]));
			}

			$tpl->parseConcatDynamic('jadwal');
		}
     */
    ///*
    //ary nyoba start
    //edited end_hour
		$sqlx = "SELECT a.start_hour,(a.end_hour-1)as end_hour,a.pid,a.did,a.weekday,a.dsid,a.spare_time
						 FROM doctor_schedule a, list_dokter b
						 WHERE a.pid=b.pid AND a.weekday='%d' AND ('%d' between a.start_hour and a.end_hour-1)
             AND is_discharged ='f' AND a.did='$did' $sql";#echo $sqlx;
		//loop harii
		for ($i=0; $i<7; $i++)
		{
			$tpl->assignDynamic(''.$base->getLang('jadwal').'',array(''.$base->getLang('HARI').'' => $d->dayname[$i]));
			$jam = array();
      //loop jam
      for ($j=0; $j<24; $j++)
			{
				$sqly = sprintf($sqlx,$i,$j);//echo $sqly."<BR>";
			  $rs3 = $base->dbquery($sqly);
        $jml=$rs3->RecordCount();
        if($jml > '1')
        {
          $ket='';
          while (!$rs3->EOF)
			    {
				    $starth = $rs3->fields['start_hour'];
				    $endh   = $rs3->fields['end_hour'];
				    $jdid   = $rs3->fields['did'];
				    $jpid   = $rs3->fields['pid'];
				    $dsid   = $rs3->fields['dsid'];
				    $wday   = $rs3->fields['weekday'];
					  $dok_nm = $this->_get_doctor_name($base,@intval($jpid));
            $ket.=$dok_nm.", Jam : ".$starth." -  ".($endh+1)."<BR>";
					    //$tip = "onMouseOver=\"toolTip('".$dok_nm.", Jam : ".$starth." -  ".($endh+1)." ', '#FF0000', '#FFFFFF','#000000')\" onMouseOut=\"toolTip()\"";
					    //$jam[$k] = "onClick=\"show_edit_form($starth,$endh,$jdid,$wday,$jpid,$dsid);\" style=\"cursor:hand\" ". $colisi.$tip;
				    $rs3->moveNext();
			    }
          $jam[$j] = "onMouseOver=\"toolTip('".$ket." ', '#FF0000', '#FFFFFF','#000000')\" onMouseOut=\"toolTip()\" bgcolor=\"#FF6666\" style=\"cursor:hand\"";  
        }
        elseif($jml == '1')
        {
          $starth = $rs3->fields['start_hour'];
				  $endh   = $rs3->fields['end_hour'];
				  $jdid   = $rs3->fields['did'];
				  $jpid   = $rs3->fields['pid'];
				  $dsid   = $rs3->fields['dsid'];
				  $wday   = $rs3->fields['weekday'];
					$dok_nm = $this->_get_doctor_name($base,@intval($jpid));
					$tip = "onMouseOver=\"toolTip('".$dok_nm.", Jam : ".$starth." -  ".($endh+1)." ', '#FF0000', '#FFFFFF','#000000')\" onMouseOut=\"toolTip()\"";
					$jam[$j] = "onClick=\"show_edit_form($starth,$endh,$jdid,$wday,$jpid,$dsid);\" style=\"cursor:hand\" ". $colisi.$tip;
					$arr_sparetime[$rs3->fields['dsid']] = $rs3->fields['spare_time'];

        }
        else
        {
          $jam[$j]='';
        }

        $tpl->assignDynamic(''.$base->getLang('jadwal').'',array("BG$j" => $jam[$j]));
			}
			$tpl->parseConcatDynamic('jadwal');
		}
		////ary nyoba start
    //*/
    $rnd = rand(1,10000);
		$onclick = " onChange=\"window.location.replace('?mod=doctor_add_schedule&rnd={$rnd}&did='+did.options[did.selectedIndex].value+'&pid='+pid.options[pid.selectedIndex].value+'&".MYSID."');message('Please Wait...');\"";

		$onclick_doc = " onChange=\"window.location.replace('?mod=doctor_add_schedule&did='+did.options[did.selectedIndex].value+'&did2='+did2.options[did2.selectedIndex].value+'&pid='+pid.options[pid.selectedIndex].value+'&".MYSID."'); return show_add_form(); \" ";

		$alldoctor = $rs2->getMenu2('pid',$pid,false,0,0,"class=\"textbox\" style=\"width:200\" $onclick");
		$rs2->moveFirst();
		//$rs2->moveNext();
		$doctor = $rs2->getMenu2('pid',$pid,false,0,0,"class=\"textbox\" style=\"width:200\" ");

		$dept1 = $rs1->getMenu2('did',$did,false,0,0,"class=\"textbox\" $onclick");
		$rs1->moveFirst();
		$dept2 = $rs11->fields['name_short'];
		
		$jam_sel='';
		for($i=0;$i<=24;$i++){
			$jam_sel .= "<option value=\"$i\">$i</option>";
		}

        /**
         * BUGS FIXED.
         *
         * Departemen kosong atau Dokter kosong, tidak boleh di tambah.
         *
         * @author Firman Wandayandi <firman@php.net>
         * @since 2004/11/09 13:50:45
         */
        if ($did != -1 && $pid != -1)
        // -1 = [Semua]
        {
            $button_add = '<input class="buttons" type="button" value="Tambah Jadwal" onClick="show_add_form();" >';
        } else {
            $button_add = '';
        }
		#print_r($arr_sparetime);
		if(!empty($arr_sparetime))
		{
			//$imp_sparetime = implode(',',$arr_sparetime);
			$var_java = "var arr_spare_time = new Array();
			";
			
			foreach($arr_sparetime as $k => $v)
			{
				$var_java .= "arr_spare_time[".$k."] = ". $v .";
				";	
			}
			
		}
        $tpl ->assign(array(
					'VAR_JAVA'	=> $var_java,
					'SELDEPT'  => $dept1,
					'SELDEPT2' => $dept2,
					'SELDOC'   => $alldoctor,
                    'BUTTON_ADD' => $button_add,
					'DOCTSEL'  => $doctor,
					'TITLE'    => $base->getLang('Tambah Jadwal Dokter'),
					'NAMA_DOKTER' =>$base->getLang('Pilih Dokter'),
					'PILIH1'      => "SELECTED",
					'NAMA_DEPARTEMEN' =>$base->getLang('Nama departemen'),
					'OPT_DAY'  => $d->get_combo_option_day(),
					'OPT_HOUR' => $d->get_combo_option_hour(),
					'OPT_HOUR_E' => $jam_sel,
					'OPT_MINUTE_S'  => $d->get_combo_option_minute(0),
					'OPT_MINUTE_E'  => $d->get_combo_option_minute(0),
					'HARI'     => $base->getLang('Hari'),
					'JAM_AWAL' => $base->getLang('Jam Mulai'),
					'JAM_AKHIR' => $base->getLang('Jam Selesai'),
					'VSPARE_TIME'	=> 10, 
					'SUBMIT'    => $base->getLang('SUBMIT'),
					'VDID' => $did
					));
		

		if ($this->page_msg != "")
			{
				$tpl->assign('ERRORMSG', $this->page_msg);
			}
			else
			{
				$tpl->assign('ERRORMSG', '');
			}
		
		$this ->tpl = $tpl;
	}/*}}}*/
	
			// * -------- action for submit schedule ----------*//
	  function sub_doctor_add_act_schedule($base)/*{{{*/
		{
			//$base->db->debug	= true;
			$pid				= $this->P['pid'];
			$did				= $this->P['did'];
			$bday				= $this->P['bday'];
			$hour_start = $this->P['hour_start'];
			$hour_end		= $this->P['hour_end'];
			$minute_start = $this->P['minute_start'];
			$minute_end = $this->P['minute_end'];
			$dsid = $this->P['dsid'];
			$spare_time = $this->P['spare_time'];
			$is_vip = $this->get_var('is_vip','f');
			
			$record = array(
							'pid' => $pid,
							'did'	=> $did,
							'modify_id' =>$_SESSION['userdata']->pid,
							'weekday' => $bday,
							'start_hour' => $hour_start,
							'end_hour' => $hour_end,
							'start_minute' => $minute_start,
							'end_minute' => $minute_end ,
							'spare_time' => $spare_time ,
							'is_vip' => $is_vip ,
							);


			if ($this->P['hapus'] != '') //delete
			{
				if ($dsid == '')
				{
					//silent ...
					return $this->sub_doctor_add_schedule($base);
				}

				$sql = "DELETE FROM doctor_schedule WHERE dsid='$dsid'";
				$base->dbquery($sql);
				return $this->sub_doctor_add_schedule($base);
			}

			$sqladd = "";
			
			if ($this->P['edit'] != '') //edit
			{
				if ($dsid == '')
				{
					//silent ...
					return $this->sub_doctor_add_schedule($base);
				}
				
				//check, except this record
				$sqladd = " AND dsid != '$dsid'";

				$sql = "SELECT * FROM doctor_schedule WHERE dsid='$dsid'";
				$rs = $base->dbquery($sql);
				if ($rs->EOF) return $this->sub_doctor_add_schedule($base);
				$sql = $base->db->getUpdateSQL($rs,$record);
			}
			else //add
			{	
				$record['create_id'] = $_SESSION['userdata']->pid;
				$sql = "SELECT * FROM doctor_schedule WHERE 1=2";
				$rs = $base->dbquery($sql);
				$sql = $base->db->getInsertSQL($rs,$record);
			}
			//die($hour_start.'-'.$hour_end.'-'.$dsid);

			//check hour on db  
			$sqlchk = "SELECT COUNT(dsid) FROM doctor_schedule 
								 WHERE
								 weekday='$bday' AND did='$did' AND
								 (
								  (start_hour >= $hour_start AND start_hour < $hour_end) OR 
								  (start_hour <= $hour_start AND end_hour   > $hour_start)
								 )";
			$sqlchk .= $sqladd;
			/*
      $num = $base->dbGetOne($sqlchk);
			if ($num > 0)
			{
				$this->page_msg = "<font color=\"red\">".$base->getLang('Jadwal sudah ada !') .$num. $base->db->errormsg()."</font>";
				return $this->sub_doctor_add_schedule($base);
			}
      */
			//update
			$base->kcfg['soft_error'] = true;
			$rs = $base->dbquery($sql);
			$base->kcfg['soft_error'] = false;	
			

			 //if error ...
    	if ($rs == FALSE)
    	{
				$this->page_msg = $base->getLang('Kesalahan sistem:') . $base->db->errormsg();
    	}

			$this->sub_doctor_add_schedule($base);
		}/*}}}*/

	/* Doctor schedule today */	
	function sub_doctor_schedule_list_today($base)/*{{{*/
	{	
		$d = new dateparse;
		$kal = new calendar_jl;
    $tpl1 = $base->_get_tpl('jadwal_dokter_today.html');
		$tpl1->defineDynamicBlock('row');

		// sub dynamic block
		$tpl2 =& $tpl1->defineDynamicBlock('row1');
		$tpl3 =& $tpl2->defineDynamicBlock('row2');
		$did = @intval($this->get_var('did'));

		if($did == ''){
		$kosong = "<font color='red'>".$base->getLang('Anda belum memilih Departemen')." ! </font>";
		}else{
		$kosong = "";
		}
		$pid = @intval($this->get_var('pid'));
		$mod=$this->get_var('mod');
		
		(@intval($this->get_var('currYear')) != '')?	$year=$this->get_var('currYear') : $year=$this->get_var('y',date('Y')); 
		(@intval($this->get_var('currMonth')) != '')? $month=$this->get_var('currMonth'): $month=$this->get_var('m',date('m')) ;
		(@intval($this->get_var('currDay')) != '')?	$day=$this->get_var('currDay') : $day= $this->get_var('d',date('j')) ;

		//untuk tanggal
		$tstamp = mktime(date('G'),0,0,$month,$day,$year);
		$dates = getdate($tstamp);

		$numday = @intval($this->get_var('numday'));
		if ($numday == '') $numday = $dates['wday'];
		
		//$harini= date('w, j M Y',$tstamp);//english dayname
		$hari = date("w",$tstamp);
		
		$harini = $d ->dayname[$hari].date(', j M Y',$tstamp); // indonesia dayname
		
		$ref = "doctor_schedule_list_today" ;
		$button = "";
		$link = "doctor_schedule_detail";
		define('URL_REDIRECT_APPEND',"?mod=doctor_schedule_list_today&did=$did&pid=$pid&".MYSID);
		define('URL_APPEND',"?mod=doctor_schedule_list_today&did=$did&pid=$pid&".MYSID);
		
		$tpl1->assign(array(
					'TUTUP'	=>	$base->getLang('Tutup'),
					'VHARI_VTGL'	=>	$harini,
					'BUTTON'=> $button,
					'PILIH' => $base->getLang('Pilih Departemen'),
					'LIHAT'	=>	$base->getLang('Lihat'),
					'KALENDER'	=>	$kal->mkcalendar($year,$month,$day),
					'VNUMDAY'	=>	$numday,
					'YEAR'	=>	$year,
					'MONTH'	=>	$month,
					'DAY'	=>	$day,
					'DID'	=>	$did,
					'LINK' => $link,
					'PID'	=>	$pid,
					'VMOD' => $ref,
					'SID'	=>	SID
					));

		
		$sql = "SELECT did,name_formal FROM department where dept_code NOT IN('adm','lab','RI') ORDER BY name_formal desc";
		$rs = $base->dbquery($sql);

		//assign department
		if ($rs->EOF)	$tpl1->assign('row','');

		while (!$rs->EOF)
		{
			if ($did == $rs->fields['did'])
			{
				$tpl1->assignDynamic('row',array(
					'PILIH'	=>	" SELECTED"
					));
			}
			else				
			{
				$tpl1->assignDynamic('row',array(
					'PILIH'	=>	''
					));
			}
			$tpl1->assignDynamic('row',array(
					'VDID'	=>	$rs->fields['did'],
					'VNM_DEPARTMENT'	=>	$rs->fields['name_formal']
					));			
			$tpl1->parseConcatDynamic('row');
			$rs->moveNext();
		}
		//sql
		$sql = "SELECT a.dsid,a.pid,a.did,a.weekday,a.start_hour,a.end_hour,b.name_real 
						FROM doctor_schedule a,person b,department c WHERE (a.did={$did} AND a.weekday={$numday} AND a.pid=b.pid AND a.did=c.did) ORDER BY a.pid";

		$rs = $base->dbquery($sql);
		if ($rs->EOF)
		{
			($did == '')? $tpl1->assign('KOSONG', $kosong) : $tpl1->assign('KOSONG', $base->getLang('Hari ini tidak ada data Jadwal dokter !'));
			
			$tpl1->assign('row1','');
		}

		while (!$rs->EOF)
		{
			$tpl1->assign('KOSONG', "" );
			$tpl1->assignDynamic('row1',array(					
					'VNM_DOKTER'	=>$this->_get_doctor_name($base,$rs->fields['pid']),
					'VPID'	=>	$rs->fields['pid'],
					'VDID'	=>	$rs->fields['did']
					));
			
			$i=0;
			$lanjut=FALSE;
			do
			{
				$doc_id=$rs->fields['pid'];
				$dsid[$i]=$rs->fields['dsid'];
				$awal[$i]=$rs->fields['start_hour'];
				$akhir[$i]=$rs->fields['end_hour'] -1;
			$rs->moveNext();
				
					if (!$rs->EOF)
					{
							if ($doc_id==$rs->fields['pid'])
							{
								$i++;			
							}
							else
							{
								$lanjut=TRUE;
							}
					}
					else
					{
						$lanjut=TRUE;
					}
		  } while (!$lanjut);
			
			for($jam=0;$jam<=23;$jam++)
			{
				$isi=FALSE;
				$dsid_orig='';
				for($j=0;$j<=$i;$j++)
				{
					if (($jam>=$awal[$j])&&($jam<=$akhir[$j]))
					{
						$isi=TRUE;
						$a = $awal[$j];
						$b = $akhir[$j];
						$dsid_orig=$dsid[$j];
					}					
				}

				if ($isi)
				{
					$tip = "onMouseOver=\"toolTip('Jam : ".$a." -  ".($b+1)." ', '#FF0000', '#FFFFFF','#000000')\" onMouseOut=\"toolTip()\"";
					$tpl2->assignDynamic('row2',array(					
										'VBGCOLOR'	=>	" bgcolor=\"#CC9966\" $tip ",
						
									));
				}
				else
				{
					$tpl2->assignDynamic('row2',array(					
										'VBGCOLOR'	=>	'',
				
									));
				}
				$tpl2->parseConcatDynamic('row2');
			}	
			$tpl1->parseConcatDynamic('row1');
			$tpl3->emptyparsedpage();
		}		
		
		$this->tpl = $tpl1;

	}/*}}}*/
	
	function sub_doctor_schedule_list_today_kel($base)/*{{{*/
	{
		// if ($_SESSION["userdata"]->pid == 1) $base->db->debug = true;

		$tpl = $base->_get_tpl('jadwal_dokter_today_kel.html');
		$tpl->defineDynamicBlock('row');
		$d = new dateparse;
		$kal = new calendar_jl;
		
		$did = @intval($this->get_var('did'));
		(@intval($this->get_var('currYear')) != '')?	$year=$this->get_var('currYear') : $year=$this->get_var('y',date('Y')); 
		(@intval($this->get_var('currMonth')) != '')? $month=$this->get_var('currMonth'): $month=$this->get_var('m',date('m')) ;
		(@intval($this->get_var('currDay')) != '')?	$day=$this->get_var('currDay') : $day= $this->get_var('d',date('j')) ;
		
		//untuk tanggal
		$tstamp = mktime(date('G'),0,0,$month,$day,$year);
		$dates = getdate($tstamp);

		$numday = @intval($this->get_var('numday'));
		if ($numday == '') $numday = $dates['wday'];

		$tglnya = $year.'-'.$month.'-'.$day;
		
        //sql lama
		/*$sqd = "SELECT '".$base->getLang('Pilih Departemen')."' as name_formal, 0 as did UNION
				SELECT name_formal, did 
				FROM department 
				where dept_code NOT IN('adm','lab','RI') 
				ORDER BY name_formal ASC";
        echo $sqd;*/
        
        //sql baru
        // last modif b icep 24/04/12
        /*$sqd = "SELECT * 
						FROM
							 ((SELECT '--".$base->getLang('Pilih Departemen')."--' as name_formal,-1 as did,1 as vall) 
							 UNION 
							 (SELECT name_formal,did, 0 as vall FROM department where is_dept_list IN ('2','3') AND  is_del = FALSE AND is_inactive = FALSE)) a
						ORDER BY vall DESC, name_formal ASC";
        //echo $sqd;        
		$rd = $base->dbquery($sqd);*/
		$rd = $this->_get_data_department($base, 'f', '0', 't');
		$vdept = $rd->getMenu2('did', $did, true, false, 0, 'onChange="this.form.submit();"');
		define('URL_REDIRECT_APPEND',"?mod=doctor_schedule_list_today_kel&did=$did&pid=$pid&".MYSID);
		define('URL_APPEND',"?mod=doctor_schedule_list_today_kel&did=$did&pid=$pid&".MYSID);
		
		//$harini= date('w, j M Y',$tstamp);//english dayname
		$hari = date("w",$tstamp);		
		$harini = $d ->dayname[$hari].date(', j M Y',$tstamp); // indonesia dayname
		
		$tpl->assign(array(
			'KALENDER'	=>	$kal->mkcalendar($year,$month,$day),
			'VMOD'		=>  'doctor_schedule_list_today_kel',
			'VNUMDAY'	=>	$numday,
			'YEAR'		=>	$year,
			'MONTH'		=>	$month,
			'DAY'		=>	$day,
			'DID'		=>	$did,
			'VDEPT'		=>	$vdept,
			'VHARI_VTGL'=>	$harini
		));
		
		$sql = "SELECT -- a.dsid,
						a.pid,a.did
						--,a.weekday,a.start_hour,a.end_hour
						,b.name_real 
						, (CASE WHEN
									(select d.pid
									 from doctor_schedule d
									 where d.pid=a.pid and d.did={$did} 
										   and d.weekday={$numday} group by d.pid) is null THEN
							   'teu aya'
						   ELSE
							   'ayaan'
						   END) as status
				FROM doctor_schedule a,person b,department c 
				WHERE (a.did={$did} 
						-- AND a.weekday={$numday} 
						AND a.pid=b.pid AND a.did=c.did) 
				group by a.pid,a.did,b.name_real 
				ORDER BY a.pid";
		
		$rs = $base->dbQuery($sql);		
		if($rs->EOF) {
			$tpl->assign('row','');
		} else {
			$i = 0;
			while(!$rs->EOF)
			{				
				$sq2 = "select a.dsid,weekday, a.start_hour
								, a.start_minute
								, a.end_hour
								, a.end_minute 
						from doctor_schedule a
						where did=".$rs->fields['did']." 
								and pid=".$rs->fields['pid'];
				$r2 = $base->dbQuery($sq2);
				if(!$r2->EOF) {					
					while(!$r2->EOF)
					{
            $sq3 = "SELECT a.duid
                FROM doctor_unschedule a, all_doctor_schedule b
                WHERE a.pid = ".$rs->fields['pid']." AND b.dsid =".$r2->fields['dsid']."
                  AND NOW() BETWEEN mulai AND akhir
                  --AND (SELECT EXTRACT(month FROM mulai)) = '".$month."' AND '".$day."'
                    --BETWEEN (SELECT EXTRACT(day FROM mulai)) AND (SELECT EXTRACT(day FROM akhir))
                    --AND (SELECT EXTRACT(year FROM mulai)) = '".$year."'
                    --AND (b.start_hour BETWEEN (SELECT EXTRACT(hour FROM mulai)) AND (SELECT EXTRACT(hour FROM akhir))
                    -- AND b.end_hour BETWEEN (SELECT EXTRACT(hour FROM mulai)) AND (SELECT EXTRACT(hour FROM akhir)))
                ";
						$check_schedule = $base->dbGetOne($sq3);
						
						if($check_schedule=='') {
							if($numday==$r2->fields['weekday'])
							{
								$aya[$rs->fields['pid']] = $r2->fields['weekday'];
								
								$r2->fields['start_hour'] = ($r2->fields['start_hour']<10)?'0'.$r2->fields['start_hour']:$r2->fields['start_hour'];
								$r2->fields['end_hour'] = ($r2->fields['end_hour']<10)?'0'.$r2->fields['end_hour']:$r2->fields['end_hour'];
								$r2->fields['start_minute'] = ($r2->fields['start_minute']<10)?'0'.$r2->fields['start_minute']:$r2->fields['start_minute'];
								$r2->fields['end_minute'] = ($r2->fields['end_minute']<10)?'0'.$r2->fields['end_minute']:$r2->fields['end_minute'];
								
								$kel = mktime($r2->fields['end_hour'],$r2->fields['end_minute']-1,0,$month,$day,$year);
								$dates_kel = getdate($kel);
								$jam[$rs->fields['pid']] .= $r2->fields['start_hour'].':'.$r2->fields['start_minute'].' - '.$r2->fields['end_hour'].':'.$r2->fields['end_minute'].'<br>';
								$fungs[$rs->fields['pid']] .= '<img src="img/system/icons/adjustment.png" border="0" alt="Buka Jadwal" onClick="window.location.replace(\'?mod=doctor_unschedule_act&pid='.$rs->fields['pid'].'&hour_start='.$r2->fields['start_hour'].'&minute_start='.$r2->fields['start_minute'].'&m='.$month.'&d='.$day.'&y='.$year.'&hour_end='.$dates_kel['hours'].'&minute_end='.$dates_kel['minutes'].'&m2='.$month.'&d2='.$day.'&y2='.$year.'&act=add&aksi=jadwal&did='.$rs->fields['did'].'&'.MYSID.'\');"><br>';
							} 							
						} else{
							if($numday==$r2->fields['weekday'])
							{
								$jam[$rs->fields['pid']] .= '<font color="#FF0000">Tutup</font><br>';
								$fungs[$rs->fields['pid']] .= '<img src="images/cancel_admission.gif" border="0" alt="Tutup Jadwal" onClick="if (confirm(\'Hapus Data Pembatalan Jadwal Ini ?\')) { window.location.replace(\'?mod=doctor_unschedule_del&aksi=jadwal&did='.$rs->fields['did'].'&currYear='.$year.'&currMonth='.$month.'&currDay='.$day.'&duid='.$check_schedule.'\'); return true; }else { return false; }"><br>';
							}							
						}
														
						$r2->moveNext();
					}
				}	
				
				if($rs->fields['status'] == 'teu aya') {
					$fungsi = '<img src="images/nurse_report_old.gif" border="0" alt="Tidak Ada Jadwal" onClick="window.location.replace(\'?mod=doctor_add_schedule2&did='.$did.'&pid='.$rs->fields['pid'].'&numday='.$numday.'&'.MYSID.'\');">';
					$jam_dokter = '<font color="#FF0000">Tidak Ada Jadwal</font>';
				} else {					
					//if($aya[$rs->fields['pid']]==$numday) {
						$fungsi = $fungs[$rs->fields['pid']];
						$jam_dokter = $jam[$rs->fields['pid']];
					//} else {
					//	$fungsi = '<img src="images/nurse_report.gif" border="0" alt="Tutup" onClick="if (confirm(\'Hapus data ini ?\')) { window.location.replace(\'?mod=doctor_unschedule_del&duid=x\'); return true; }else { return false; }">';
					//	$jam_dokter = '<font color="#FF0000">Tutup</font>';
					//}
				}

        $is_dok    = $base->dbGetOne("SELECT is_doctor FROM person WHERE pid='".$_SESSION['userdata']->pid."'");
        if ( $is_dok == 't' ) {
          $fungsi = '';
        }

        $sql_dus = "SELECT a.*
              FROM doctor_unschedule a, all_doctor_schedule b
              WHERE a.pid = ".$rs->fields['pid']." --AND b.dsid =".$r2->fields['dsid']."
                AND NOW() BETWEEN mulai AND akhir
                --AND (SELECT EXTRACT(month FROM mulai)) = '".$month."' AND '".$day."'
                  --BETWEEN (SELECT EXTRACT(day FROM mulai)) AND (SELECT EXTRACT(day FROM akhir))
                  --AND (SELECT EXTRACT(year FROM mulai)) = '".$year."'
                  --AND (b.start_hour BETWEEN (SELECT EXTRACT(hour FROM mulai)) AND (SELECT EXTRACT(hour FROM akhir)))";
        $rs_dus = $base->dbQuery($sql_dus);

        $info_cuti = "";
        if (!$rs_dus->EOF)
        {
          $alasan_cuti = $rs_dus->fields['alasan_cuti'] == "" ? "-" : $rs_dus->fields['alasan_cuti'];
          $mulai_cuti = date('d-m-Y H:i', strtotime($rs_dus->fields['mulai']));
          $akhir_cuti = date('d-m-Y H:i', strtotime($rs_dus->fields['akhir']));
          $info_cuti = '<font color="red" style="display: block;">( Alasan Cuti : '.$alasan_cuti.', Tanggal Cuti : '.$mulai_cuti.' S/D '.$akhir_cuti.' )</font>';
        }
				
				$tpl->assignDynamic('row', array(
					'BGC'		=>	($i++%2==1)?'#FFFFFF':'#C1C1C1',
					'NAMA'		=>	($aya[$rs->fields['pid']]==$numday)?'<!-- a href="?mod=doctor_schedule_detail_kel&pid='.$rs->fields['pid'].'&did='.$did.'&numday='.$numday.'&currYear='.$year.'&currMonth='.$month.'&currDay='.$day.'" -->'.$rs->fields['name_real'].'<!-- /a -->':'<font color="#FF0000">'.$rs->fields['name_real'].'</font>',
					'JAM'		=>	$jam_dokter,
					#'ALASAN'	=>	$jam_dokter == '<font color="#FF0000">Tutup</font><br>' ? '( ' . $base->dbGetOne("SELECT alasan_cuti FROM doctor_unschedule WHERE pid = " . $rs->fields['pid'] . " AND DATE(mulai) <= DATE('".$tglnya."') AND DATE(akhir) >= DATE('".$tglnya."')" ) . ' )' : '',
          'ALASAN'  =>  $info_cuti,
					'FUNGSI'	=>	$fungsi,	
				));
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		
		
		$tpl->assign(array(
			'Jadwal_Dokter_Harian'=>$base->getlang('Jadwal Dokter Harian'),
			'Departemen'=>$base->getlang('Departemen'),
			'Buka_Jadwal'=>$base->getlang('Buka Jadwal'),
			'Setup_Jadwal'=>$base->getlang('Setup Jadwal'),
			'Tutup_Jadwal'=>$base->getlang('Tutup Jadwal'),
			'NAMA_DOKTER'=>$base->getlang('NAMA DOKTER'),
			'JAM'=>$base->getlang('JAM'),
			'FUNGSI'=>$base->getlang('FUNGSI'),
			));
		$this->tpl = $tpl;
	}	/*}}}*/
	
	function sub_doctor_schedule_detail_kel($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('doctor_schedule_detail_kel.html');
		$tpl->defineDynamicBlock('row');
		$d = new dateparse;
		$did = @intval($this->get_var('did'));
		$pid = @intval($this->get_var('pid'));

		$tpl->assign(array(
			'NAMA_DOKTER'		=>	'Nama Dokter',
			'VNAMA_DOKTER'		=>	$base->dbGetOne('select name_real from person where pid='.$pid),
			'NAMA_DEPT'			=>	'Departemen',
			'VNAMA_DEPT'		=>	$base->dbGetOne('select name_short from department where did='.$did),
			'HARI'				=>	'HARI',
			'JAM'				=>	'JAM',
		));
						
		for($i=1;$i<7;$i++)
		{
			$sql="SELECT start_hour, end_hour FROM doctor_schedule 
					WHERE pid='$pid' AND did='$did' and weekday={$i}";
			$rs = $base->dbquery($sql);
		
			$tpl->assignDynamic('row',array(
				'HARI'		=>	$d->dayname[$i],
				'JAM'		=>	($rs->EOF)?'<font color="#FF0000">Tutup</font>':$rs->fields['start_hour'].' - '.$rs->fields['end_hour'],
			));
			
			$tpl->parseConcatDynamic('row');
		}
		
		
		$this->tpl = $tpl;
	}/*}}}*/

		/** Schedule detail Doctor per departemen**/
	function sub_doctor_schedule_detail($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('doctor_schedule_detail.html');
		$d = new dateParse();

		$did = @intval($this->get_var('did'));
		$pid = @intval($this->get_var('pid'));
		
		$sql="SELECT a.name_real,b.name_short,a.pid,c.did FROM person a,department b,doctor_schedule c 
					WHERE a.pid='$pid' AND b.did='$did' AND a.pid=c.pid";
		$rs = $base->dbquery($sql);

		$sql_dept = "select c.name_short from doctor_dept a,emp b,department c where a.empid=b.empid and a.did=c.did and b.pid='$pid'";  
		$rs_dept =$base->dbquery($sql_dept);
		
		//$koma = (!$rs_dept->EOF) ? ", ": "" ;
		while(!$rs_dept->EOF)
		{
			$dept .= $rs_dept->fields['name_short'];
			
			$rs_dept->movenext();
			$dept .= ($rs_dept->fields['name_short'] != '') ? ", ": "" ;
		}

		if(!$rs->EOF)
		{
		$tpl->assign(array(
							'NAMA_DOKTER' =>$base->getlang('Nama Dokter'),
							'NAMA_DEPT' =>$base->getlang('Departemen'),
							'JAM' =>$base->getlang('Jam'),
							'HARI' =>$base->getlang('Hari'),
							'VNAMA_DOKTER' =>$this->_get_doctor_name($base,$pid),
							'VNAMA_DEPT' =>$dept
				));
		}

		$tpl->defineDynamicBlock('jadwal');
		$colisi = 'bgcolor="#CC9966"';
		
		$sqlx = "SELECT a.start_hour,a.end_hour,a.pid,a.did,a.weekday,a.dsid
						 FROM doctor_schedule a, list_dokter b
						 WHERE a.pid=b.pid AND a.weekday='%d' AND a.did='$did' AND a.pid='$pid' ";
		//loop hari
		for ($i=0; $i<7; $i++)
		{
			$tpl->assignDynamic('jadwal',array('HARI' => $d->dayname[$i]));
			$sqly = sprintf($sqlx,$i);
			$rs3 = $base->dbquery($sqly);
			
			//collect datas
			$jam = array();
			// cek pada hari yang sama
			while (!$rs3->EOF) 
			{
				$starth = $rs3->fields['start_hour'];
				$endh   = $rs3->fields['end_hour']-1;
				$wday   = $rs3->fields['weekday'];
				for ($k=$starth;$k<=$endh; $k++)
				{
					$tip = "onMouseOver=\"toolTip('Jam : ".$starth." -  ".($endh+1)." ', '#FF0000', '#FFFFFF','#000000')\" onMouseOut=\"toolTip()\"";
					$jam[$k] = $colisi.$tip;
				}
				$rs3->moveNext();
			}
			//loop jam
			for ($j=0; $j<24; $j++)
			{
				$tpl->assignDynamic('jadwal',array("BG$j" => $jam[$j]));
			}
			$tpl->parseConcatDynamic('jadwal');
		}

	$this->tpl = $tpl;
	}/*}}}*/
	
	/** Search doctor **/
function sub_doctor_search($base)/*{{{*/
{
	$tpl = $base->_get_tpl('doctor_search.html');
	$nam_dok = $this->Q['nama_dokter'];

	($nam_dok != '' )? $tpl->assign('VNAMA_DOKTER', $nam_dok) : $tpl->assign('VNAMA_DOKTER', '');
	/*
    $sql_dept = $sql = "SELECT * 
						FROM
							 ((SELECT '--".$base->getLang('Semua Departemen')."--' as name_formal,-1 as did,1 as vall) 
							 UNION 
							 (SELECT name_formal,did, 0 as vall FROM department where is_del IS NOT TRUE AND dept_type = '0' AND did NOT IN(17,5))) a
						ORDER BY vall DESC, name_formal ASC";
	*/
    // icep 250412
    $sql_dept = $sql = "SELECT * 
						FROM
							 ((SELECT '--".$base->getLang('Semua Departemen')."--' as name_formal,-1 as did,1 as vall) 
							 UNION 
							 (SELECT name_formal,did, 0 as vall FROM department where is_dept_list IN ('2','3') AND  
                            --dept_type = '0' AND
                            is_del = FALSE AND is_inactive = FALSE)) a
						ORDER BY vall DESC, name_formal ASC";
				
	$rs = $base->dbquery($sql_dept);

	//assign static
	$tpl->assign(array(
		'AHREF' => '?mo',
		'TITLE' => $base->getLang('Search Doctor'),
		'CARI_DOKTER' => $base->getLang('Nama Dokter'),
		'HIDDEN' => "<input type=hidden name=\"mod\" value=\"doctor_search_result\">",
		'FIND' => $base->getLang('CARI'),
		'DEPT' => $base->getLang('Departemen'),
		'VDEPT'=>$rs->getmenu2('did',$this->get_var('did'),false,false,0,'id="did"')
		));

$this->tpl = $tpl;
}/*}}}*/

	/** View List Doctors **/
  function sub_doctor_list($base)/*{{{*/
  {
	if ($this->get_var('xls') != 'yes') { 
    	$tpl = $base->_get_tpl('doctor_list.html');
	}else {
		$tpl = $base->_get_tpl('doctor_list_excel.html');
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=list_data_dokter.xls');
		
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

	// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
    $nam_dok = $this->Q['nama_dokter'];
    $nam_dok = strtolower($nam_dok);
    $d = new dateParse();
    $did = $this->get_var('did');
    $tpl->defineDynamicBlock('row');
    //$tpl1 = $tpl->defineDynamicBlock('row');
	//$tpl2 = $tpl1->defineDynamicBlock('row_detail');
    $tpl->assign('LIST',$base->getLang('List of Doctor'));

    $sql = "SELECT DISTINCT(a.pid),a.name_real,a.pid,b.short_id,a.ph_code,a.ph_nr,a.mobile_nr, 
      		a.sex,b.job_function_title,b.ir_code,b.date_join,b.is_discharged,b.empid,c.ttname, b.ptiid
			,a.esign_certified, d.coename, e.description as spesialisasi, f.jenis_medis
    FROM person a
	JOIN emp b ON a.pid = b.pid
	JOIN tariff_type c ON a.ttid = c.ttid
	LEFT JOIN mst_coe d ON b.coeid = d.coeid
	LEFT JOIN tenaga_medis e ON a.tmid = e.tmid
	LEFT JOIN mst_jenis_medis f ON e.mjmid = f.mjmid
    WHERE a.is_dead='f' AND a.is_doctor='t'";

	if($nam_dok != '')
	{
	   $sql .= " AND ((LOWER(a.name_real) LIKE '%%{$nam_dok}%%') or (LOWER(a.name_marga) LIKE '%%{$nam_dok}%%'))";
	}
	
	$nama_dept ="";
	if($did != '-1')
	{
		$nama_dept = $base->dbquery("select name_formal from department where did='$did'");
		$nama_dept = "".$base->getLang('untuk departemen')." ".$nama_dept->fields['name_formal'];
		$sql .= " AND '$did' IN (SELECT c.did FROM doctor_dept c WHERE c.empid=b.empid AND c.did='$did')";
	}
		
	$sql .= " ORDER BY a.name_real";
	//echo "<pre>$sql</pre>";
    $rss= $base->db->Execute($sql);
	$count_row= $rss->RecordCount();
	if ($this->get_var('xls') != 'yes') {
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
			}else{
			$tpl->assign('PREVNEXT','');
		}
	}else {
		$rs = $base->dbQuery($sql);
	}
		
	$nama_dok = ($nam_dok !="" )? ucfirst($nam_dok) :""; 
	if ($rs->EOF)
    {
    	$tpl->assign('KOSONG',"<tr align='center'><td colspan='7' bgcolor=\"#EEEEEE\">".$base->getLang('Tidak ada dokter')." $nama_dok $nama_dept </td></tr>");
        $tpl->assign('row','');
    }
	$num=(@intval($this->Q['row']))*20;
	$no = 1;
    while (!$rs->EOF)
    {
		
		$sql_dept = "SELECT array(SELECT a.name_short FROM department a,doctor_dept b WHERE a.did=b.did AND 
									 b.empid='".$rs->fields['empid']."' order by a.did) a";
		$rs_dept = $base->dbgetone($sql_dept);
		$dept = str_replace('{',' ',$rs_dept);
		$dept = str_replace('}',' ',$dept);
		$dept = str_replace('"','',$dept);
		$dept = str_replace(',','<br>',$dept);
		//echo $dept;
		
		//echo $name_short;
		//echo $sql_dept."<br>";
        $tpl->assign('KOSONG', '');
	$status = ($rs->fields['is_discharged'] == 'f')? $base->getLang('Aktif') : $base->getLang('Non aktif') ;
	$dp = new dateparse;
	      if($rs->fields['pid'] !=''){
	          $user_edit = $base->dbQuery("SELECT a.name_real,b.modify_time from person a, doctor_tarif_visite b where a.pid=b.modify_id AND b.pid=".$rs->fields['pid']." ORDER BY b.modify_time DESC LIMIT 1");
	          $tgl_edit  = $dp->dbtstamp2stringlong($user_edit->fields['modify_time']);
	          $history_edit = $user_edit->fields['name_real'].'<br> <p1 style="color:red"> [ '.$tgl_edit.' ] </p1>';
		  $user_edit_emp = $base->dbQuery("SELECT (CASE WHEN b.modify_id < 0 THEN get_name(b.modify_id) ELSE get_name(c.pid) END) AS name_real,b.modify_time 
							FROM emp b 
							left join web_users c on b.modify_id = c.login_id
							where b.pid=".$rs->fields['pid']." ORDER BY b.modify_time DESC LIMIT 1");
		  $tgl_edit_emp = $dp->dbtstamp2stringlong($user_edit_emp->fields['modify_time']);
		  $history_edit_emp = $user_edit_emp->fields['name_real'].'<br> <p1 style="color:red"> [ '.$tgl_edit_emp.' ] </p1>';
	      }
        $tpl->AssignDynamic('row', array(
			'VNO'     => $no+$num,
			'TITEL'   => '&nbsp;' . $rs->fields['short_id'],
			'NAMA'    => ($this->get_var('xls')=='yes')?$this->_get_doctor_name($base,$rs->fields['pid']):"<a href='?mod=doctor_detail&pid={$rs->fields['pid']}&did={$did}&keys={$nam_dok}&cari=CARI'>".$this->_get_doctor_name($base,$rs->fields['pid'])." </a>",
			'VSEX'    => $this->get_sex_image($rs->fields['sex']),
			'SEX'     => $base->getLang($this->get_sex($rs->fields['sex'])),
			'JABATAN' => '&nbsp;' . $rs->fields['job_function_title'],
			'TELEPON' => '&nbsp;' . $rs->fields['ph_code'].'-'. $rs->fields['ph_nr'],
			'MOBILE'  => '&nbsp;' . $rs->fields['mobile_nr'],
			'JOIN'    => '&nbsp;' . $d->isodate2string($rs->fields['date_join']),
			'VSTATUS' => $status,
			'VDEPARTMEN' => $dept,
			'doc_id'  => $rs->fields['pid'],
			'pid'     => $rs->fields['pid'],
			'empid'   => $rs->fields['empid'],
			'VTIPETARIF' => $rs->fields['ttname'],
			'VHISTORY_EDIT'   =>$user_edit->fields['modify_time'] !='' ? $history_edit : '',
			'VHISTORY_EDIT_DOKTER'   =>$user_edit_emp->fields['modify_time'] !='' ? $history_edit_emp : '',
			'BTN_SETUP' => ($rs->fields['ptiid'] == '' || $rs->fields['ptiid'] == '0') ? 'btn-danger' : 'btn-success',
      		'VESIGN' => $rs->fields['esign_certified'] === 't' ? '<label style="color: green;">Certified</label>' : '<label style="color: red;">Not Certified</label>',
			'VCOE'		=> $rs->fields['coename'],
			'VSPES'		=> $rs->fields['spesialisasi'],
			'VTM'		=> $rs->fields['jenis_medis'],
			'SID'     => MYSID,
        ));
        $tpl->parseConcatDynamic('row');
		//$tpl2->emptyparsedpage();
        $rs->moveNext();
        $no++;
    }
    
    $tpl->assign(array(
		'Nama'    => $base->getlang('Nama'),
		'Jabatan' => $base->getlang('Jabatan'),
		'Telepon' => $base->getlang('Telepon'),
		'Mobile'  => $base->getlang('Mobile'),
		'Status'  => $base->getlang('Status'),
		'visite'  => $base->getlang('Tarif Visite'),
		'departemen'    => $base->getlang('Departemen'),
		'Tanggal Masuk' => $base->getlang('Tanggal Masuk'),
		'Departmen'	=> $base->getlang('Departement'),
		'Tipetarif'	=> $base->getLang('Tipe Tarif'),
		'GUDANG'	=> $base->getLang('Gudang'),
		'Fungsi'	=> $base->getLang('Fungsi'),
    ));

    $this->tpl = $tpl;
	
  }/*}}}*/


	/** view tarif askes doctor data */
	function sub_tarif_askes_dokter($base)/*{{{*/
	{		
		$tpl = $base->_get_tpl('doctor_tarif_askes.html');
		
		$tpl->defineDynamicBlock(array('doc_class'));
		$pid =@intval($this->get_var('doc_id'));
		$fgid = $this->get_var('fgid',1);
		$tdoc = $this->get_var('tdoc');
								
		$sql_cb = "select fgname,fgid from firm_group";
		$rs_cb = $base->dbquery($sql_cb);
		
		$cmb = $rs_cb->getmenu2('fgid',$fgid,false,false,0,'id="fgid" class="textbox" onchange="window.location.replace(\'?mod=popup_dokter&cmd=tarif_askes_dokter&periode_id=\'+document.getElementById(\'periode_id\').value+\'&fgid=\'+document.getElementById(\'fgid\').value+\'&doc_id='.$pid.'&'.MYSID.'\');"');	
		
		$use_skb=$base->db->getOne("select coalesce(use_skb,'f') as skb from firm_group where fgid=".$fgid);
		
		if($use_skb=='f')
		{
    		$tpl->assign(array( 'VIEWASKES'	=> "none", ));
    	}
		
		$sqlDok = "SELECT nama, pid from list_dokter where pid <> $pid order by upper(nama)";
		$rsDok = $base->dbQuery($sqlDok);
		$cbDok = $rsDok->getMenu2('tdoc', $tdoc, true, false, 0, 'class="textbox" onChange="window.location.replace(\'?mod=popup_dokter&cmd=tarif_askes_dokter&periode_id=\'+document.getElementById(\'periode_id\').value+\'&fgid=\'+document.getElementById(\'fgid\').value+\'&doc_id='.$pid.'&tdoc=\'+this.value+\'&'.MYSID.'\');"');
		
		$curr_periode_id = $base->dbgetone("select MAX(periode_id) FROM periode_tarif WHERE periode_start <= now()");	
		$periode_id = $this->get_var('periode_id',$curr_periode_id);	
		$sql4 = "SELECT periode_name||' [Start : '||to_char(periode_start,'dd-Mon-yyyy hh24:mi:ss')||']',periode_id 
			 FROM periode_tarif ORDER BY periode_start DESC";
		$rs4  = $base->dbQuery($sql4);
		$cmb_periode =  $rs4->getMenu2('periode_id',$periode_id,false,false,0, 'id="periode_id" class="textbox" onchange="window.location.replace(\'?mod=popup_dokter&cmd=tarif_askes_dokter&periode_id=\'+document.getElementById(\'periode_id\').value+\'&fgid=\'+document.getElementById(\'fgid\').value+\'&doc_id='.$pid.'&'.MYSID.'\');"');		
		
		$tpl->Assign(array(
			'Periode' => $base->getLang('Periode'),
			'CMBPERIODE' => $cmb_periode,
			'PERIODE_ID' => $periode_id,
		));

		// start doctor tarif detail 
		$tpl ->assign(array(
			'Firm Group'	=>$base->getLang('Tarif Group Perusahaan'),
			'TITLE_P'				=>$base->getLang('List Tarif Visite Dokter'),
			'CBFGID'	=> $cmb,
			'NAMA_CLASS' =>$base->getLang('KELAS'),
			'TYPE' =>$base->getLang('SHARE'),
			'COST_DR' =>$base->getLang('SHARE DR'),
			'COST_RS' =>$base->getLang('SHARE RS'),
			'TOTAL' =>$base->getLang('KESEPAKATAN'),
			'SKB' =>$base->getLang('SKB'),
			'IURBAYAR' =>$base->getLang('IURBAYAR'),
			'VPID' => $pid,
			'SID'=>MYSID,
			'READSKB' => ($fgid=='3') ? '' : ' readonly="readonly" ',
			'Harga Template Dokter'	=>	$base->getLang('Harga Template Dokter'),
			'CBDOK'	=>	$cbDok,
		));
			
		$sql_hcid="SELECT hcid,class_name FROM hotel_class WHERE is_delete IS NOT TRUE and hcid <> 0 order by hcid";
		$rs = $base->dbQuery($sql_hcid);
		
		if($tdoc) $sql_tarif="SELECT * FROM doctor_tarif_visite WHERE pid='$tdoc' and fgid='$fgid' AND hcid='%d' AND periode_id = ".$periode_id." ";
		else {
			$sql_tarif="SELECT * FROM doctor_tarif_visite WHERE pid='$pid' and fgid='$fgid' AND hcid='%d' AND periode_id = ".$periode_id." ";			
		}

		$none = '';
		if($rs->EOF)
		{
			$tpl->assign('class','');
		}
		while(!$rs->EOF)
		{			
			$i = $rs->fields['hcid'];
			$sqly = sprintf($sql_tarif,$i);
			$rs2 = $base->dbquery($sqly);
			if(!$rs2->EOF) {
					$none = 'none';
			}
			
			($rs2->fields['tarif_khusus']=='0.00' || $rs2->EOF)? $harga = '' : $harga = substr($rs2->fields['tarif_khusus'],0,strlen($rs2->fields['tarif_khusus'])-3);
            ($rs2->fields['tarif_khusus_p'] == 0 || $rs2->EOF)? $harga_p = '' : $harga_p = (int) $rs2->fields['tarif_khusus_p'];		
						
			//$harga_p = $rs2->fields['tarif_khusus_p'];
            $tpl->assignDynamic('doc_class',array(
				'VNAMA_CLASS' => $rs->fields['class_name'],
				'VDTVID' =>$rs2->fields['dtvid'],
				'VHCID' => $rs->fields['hcid'],
				'VDOKTER' => $harga,
				'VRS' => $harga_p,
				'VUNIT_COST' => $rs2->fields['unit_cost'],
				'VTOTAL' => ($rs2->fields['tarif_khusus']+ $rs2->fields['tarif_khusus_p']==0) ? '' : round($rs2->fields['tarif_khusus'] + $rs2->fields['tarif_khusus_p'],0),
				'VSKB' => ($rs2->fields['skb']==0) ? '' : round($rs2->fields['skb'],0),
				'VIURBAYAR' => ($rs2->fields['tarif_khusus']+ $rs2->fields['tarif_khusus_p'] - $rs2->fields['skb']< 1 || $fgid!='3') ? '' : round($rs2->fields['tarif_khusus']+ $rs2->fields['tarif_khusus_p'] - $rs2->fields['skb'],0),
			));

			$tpl->parseConcatDynamic('doc_class');
			$rs->moveNext();
		}
		
			$tpl->assign('none', $none);
					
	    $this->tpl = $tpl;
  	}/*}}}*/

	/** act tarif askes doctor data */
	function sub_act_tarif_askes($base)/*{{{*/
	{			
		#if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$hcid =$this->get_var('hcid');
		$fgid =$this->get_var('fgid');
		$pid =@intval($this->get_var('pid'));		
		
		$periode_id = $this->get_var('periode_id');
		$periode_start = $base->dbgetone("SELECT periode_start FROM periode_tarif WHERE periode_id = ".$periode_id);
		$is_active = $base->dbgetone("SELECT is_active FROM periode_tarif WHERE periode_id = ".$periode_id);
				
		$srs =$this->get_var('rs');
		$dr =$this->get_var('dr');
		$skb =$this->get_var('skb');
		$total =$this->get_var('total');
		$unit_cost =$this->get_var('unit_cost');
			
		$base->db->beginTrans();	
		
		foreach($hcid as $kk => $vv)
		{
			$ada = $base->dbgetone("select count(dtvid) from doctor_tarif_visite where fgid=".$fgid." AND periode_id=".$periode_id." AND pid = ".$pid." AND hcid = ".$vv);
			
			$rec1 = array();
			$rec1['tarif_khusus']=	($dr[$vv]=='') ? 0 : $dr[$vv];
			$rec1['tarif_khusus_p']=	($srs[$vv]=='') ? 0 : $srs[$vv];
			$rec1['skb']=($skb[$vv]=='') ? 0 : $skb[$vv];
			$rec1['unit_cost']=($unit_cost[$vv]=='') ? 0 : $unit_cost[$vv];
			//$rec1['tarif_kesepakatan']=($total[$vv]=='') ? 0 : $total[$vv];
			$rec1['modify_id']= $_SESSION['userdata']->pid;
			$rec1['modify_time']='now()';
			
			if($ada > 0) // update
			{			
				$sql = "SELECT * FROM doctor_tarif_visite WHERE pid = ".$pid." AND periode_id=".$periode_id." AND fgid=".$fgid." AND hcid = ".$vv;
				$rs = $base->db->Execute($sql);
				$sqlu = $base->db->GetUpdateSQL($rs, $rec1);
			}
			else //insert
			{
				$rec1['pid'] 			= $pid;
				$rec1['hcid'] 			= $vv;
				$rec1['fgid'] 			= $fgid;
				$rec1["periode_id"] 	= $periode_id;
				$rec1["periode_start"] 	= $periode_start;
				$rec1["is_active"]		= $is_active;
				$sql = "SELECT * FROM doctor_tarif_visite WHERE 1=1";
				$rs = $base->db->Execute($sql);
				$sqlu = $base->db->GetInsertSQL($rs, $rec1);
			}
			
			$ok = $base->dbquery($sqlu);
			
			if(!ok)
			{
				$base->db->rollBackTrans();
				die('<script language="JavaScript">alert("Data Gagal Disimpan");NewWindow(\'?mod=popup_dokter&cmd=tarif_askes_dokter&doc_id='.$pid.'&'.MYSID.'\',\'tarif Visite Askes\',\'800\',\'550\',\'yes\');</script>');
			}
		}

		if ($base->db->debug) {
			$base->db->rollBackTrans();
			die('DEBUG');
		}
				
		$base->db->commitTrans();
		die('<script language="JavaScript">alert("Data Berhasil Disimpan");window.close();</script>');
  	}/*}}}*/

	/** view detail doctor data */
	function sub_doctor_detail($base)/*{{{*/
	{		
		$tpl = $base->_get_tpl('doctor_detail.html'); // PENGAMBILAN DATA 
           
        //print_r($this->p);
        
		$d    = new DateParse;
		$pid  = @intval($this->get_var('pid'));
        $did  = @intval($this->get_var('did'));
        $keys = $this->get_var('keys');
        $cari = $this->get_var('cari');
		if($pid == '')
		{
		$this->sub_view_flow($base);
		return ;
		}

		$tpl->defineDynamicBlock(array('dept','doc_class'));

		$empid = $this->_get_doctor_empid($base,$pid);
		$cek_doctor = $this->_get_doctor_is_true($base,$pid);
		
		if ($cek_doctor)
		{
			$sql_dept = "SELECT a.did,a.name_short,a.dept_code,b.did as isi 
						 FROM department a,doctor_dept b 
						 WHERE a.did=b.did AND 
									 b.empid='$empid' order by a.did";
			$rs				= $base->dbQuery($sql_dept);
			
			while(!$rs->EOF)
			{	
				$tpl->assignDynamic('dept',array(
					'VDEPT_TARGET' => $rs->fields['name_short']
				));
				$rs->moveNext();
				$tpl->parseConcatDynamic('dept');
			}
		}
		else
		{
				$tpl->assign('dept',"<div align=\"right\"><a href=\"?mod=doctor_add_dept&pid=".$pid."&empid=".$empid."\" OnClick=\"NewWindow(this.href,'add_doctor_dept','700','425','yes');return false;\">[".$base->getLang('Data Departemen')."]</a></div>");
		}

		$sql = "SELECT a.*,b.*, to_char(guarantee_fee,'999,999,999,990') as guarantee_fee 
				FROM person a,emp b 
						WHERE a.is_doctor='t' AND a.pid='$pid' AND b.pid=a.pid" ;

		$rs = $base->dbquery($sql);
		
		if ($rs->EOF)
		{
			$tpl = $base->getMessagePage('Data tidak ada');
			$this->tpl = $tpl;
			return;
		}else{
			$tpl->assign('VEMPID',$empid);
		}
			
		$tpl->assign('VPID',$pid);
		$this->_fill_tpl_static_vars($base,$d,$tpl);
		$this->_fill_dynamic_vars($base,$d,$tpl,$rs);

		$mod = $this->get_var('mod');
		$link = "<a href=\"?mod=doctor_harga_khusus&pid=".$pid."&".MYSID."\" OnClick=\"NewWindow(this.href,'doctor_harga_khusus','400','500','yes');return false;\">[".$base->getLang('Setup Tarif Visite')."]</a>";
		
		$vlogin_id = "&nbsp;[<a href=\"?mod=doctor_login&pid=".$pid."&".MYSID."\" OnClick=\"NewWindow(this.href,'login','450','230','no');return false;\">".$base->getLang('Informasi Login')."</a>]";

		// start doctor tarif detail 
		$tpl ->assign(array(
        'TITLE'       => $base->getLang('List Harga Khusus Dokter'),
        'VACTION'     => $action,
        'NAMA_DOKTER' => $base->getLang('Nama Dokter'),
        'TYPE'        => $base->getLang('SHARE'),
        'COST_DR'     => $base->getLang('SHARE DOCTOR'),
        'COST_JP'     => $base->getLang('COST OTHER'),
        'COST_RS'     => $base->getLang('SHARE RS'),
        'COST_OTHER'  => $base->getLang('COST OTHER'),
        'TOTAL'       => $base->getLang('TOTAL'),
        'SKB'         => $base->getLang('SKB'),
        'IURBAYAR'    => $base->getLang('IURBAYAR'),
        'FUNGSI'      => $base->getLang('FUNGSI'),
        'SID'         => MYSID,
        'BNAMADOKTER' => $keys,
        'BDID'        => $did,
        'BCARI'       => $cari,	
        'kd_dpjp'     => '(kd_dpjp : '.$rs->fields['kd_dpjp'].')', // JKN Mobile 2.0
        ));

/*
		$sql_hcid="SELECT a.hcid,a.class_name,b.tarif_khusus, b.tarif_khusus_p,b.pid,b.dtvid ,b.skb
							 FROM hotel_class a ,doctor_tarif_visite b 
							 WHERE b.hcid=a.hcid AND b.pid='$pid' AND b.tarif_khusus !='0' 
							 ORDER BY hcid";
		$rs = $base->dbquery($sql_hcid);

        //print $sql_hcid;
		
		if($rs->EOF)
		{
		$tpl->assign('doc_class','');
		$tpl->assign(array(
								'NAMA_CLASS' =>'',
								'HARGA' =>'',
                                'HARGA_UMUM' => '',
                                'HARGA_PERU' => '',
							));
		}else{
		$tpl->assign(array(
								'NAMA_CLASS' =>$base->getLang('Nama Class'),
								'HARGA' =>$base->getLang('Tarif Dokter'),
								));
		}

		while(!$rs->EOF)
		{
			if($rs->fields['tarif_khusus'] == '0'){
			  $tarif = "";
			  $delete = '';
			}else{
				$delete = "[<a href=\"?mod=doctor_harga_khusus_act&dtvid=".$rs->fields['dtvid']."&pid=$pid&action=delete\">delete</a>]";
				$tarif = $this->format_money($base,$rs->fields['tarif_khusus']);
				$tarif_p = $this->format_money($base,$rs->fields['tarif_khusus_p']);
				$tot_tarif = $this->format_money($base,$rs->fields['tarif_khusus_p'] + $rs->fields['tarif_khusus']);
				$skb = $this->format_money($base,$rs->fields['skb']);
				$iurbayar = $this->format_money($base,$rs->fields['tarif_khusus_p'] + $rs->fields['tarif_khusus'] - $rs->fields['skb']);
			}
				$tpl->assignDynamic('doc_class',array(
						'NAMA_CLASS' =>$rs->fields['class_name'],
						'VPID' =>$pid,
						'FUNGSI1' => $delete,
						'VDOKTER' => $tarif,
						'VRS' => $tarif_p,
						'VTOTAL'	=> $tot_tarif,
						'VSKB' => $skb,
						'VIURBAYAR' => $iurbayar,
					));
			$tpl->ParseConcatDynamic('doc_class');
			$rs->moveNext();
		}
*/
		// end doctor tarif detail 
				
		$tpl->assign(array (
							'VLOGIN_IDD'=>$vlogin_id,
							'VHARGA_DOKTER'=>$link,
							'SID'=>MYSID
							));
					
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_doctor_act_detail($base)/*{{{*/
  	{
			$tpl = $base->_get_tpl('doctor_assign.html');
			$tpl->defineDynamicBlock(array('dept','class'));

			$d = new DateParse;
			$pid = $this->get_var('pid');
			$id_trf=$this->get_var('id_trf');
			
			
			//print 'Tarif ID : ' . $id_trf;
			
	    if ($pid == '' || $this->get_var('edit') == '')
    	{
				return $this->sub_doctor_detail($base);
    	}
			
			$sql = "SELECT a.*,b.*,login_name,c.login_pass,
							date_part('day',date_birth) as bday, 
            	date_part('month',date_birth) as bmonth, 
            	date_part('year',date_birth) as byear,
							
							date_part('day',date_join) as join_bdate, 
            	date_part('month',date_join) as join_bmonth, 
            	date_part('year',date_join) as join_byear,
							
							date_part('day',date_exit) as exit_bdate, 
            	date_part('month',date_exit) as exit_bmonth, 
            	date_part('year',date_exit) as exit_byear,

							date_part('day',contract_start) as con_start_bdate, 
            	date_part('month',contract_start) as con_start_bmonth, 
            	date_part('year',contract_start) as con_start_byear,
							
							date_part('day',contract_end) as con_end_bdate, 
            	date_part('month',contract_end) as con_end_bmonth, 
            	date_part('year',contract_end) as con_end_byear
								
			FROM person a,emp b,web_users c	WHERE a.pid='$pid' AND b.pid='$pid'";

			$rs = $base->dbquery($sql);
		
		
			// ==================== BEGIN MENU TARIF ===================== //
		
			$sq_trf="SELECT A.ttname,A.ttid FROM tariff_type A";
			$rs_trf=$base->dbquery($sq_trf);
			
			$rs_trf2=$rs_trf->getmenu2('id_trf',$this->get_var('id_trf',$rs->fields['ttid']),false,false,0,'class=\"textbox\"');
			$tpl->assign('VMENU_TARIF',$rs_trf2);
		
		// ==================== END MENU TARIF ======================== //
		
			$sq_trf="SELECT A.nama_visite,A.ptvid FROM paket_tipe_visite A";
			$rs_trf=$base->dbquery($sq_trf);
			
			$rs_trf2=$rs_trf->getmenu2('ptvid',$this->get_var('ptvid',$rs->fields['ptvid']),false,false,0,'class=\"textbox\"');
			$tpl->assign('VCMBVISITE',$rs_trf2);
			
			//combo buat tenaga medis by rino 
			$sql_tenaga = "SELECT title,tmid FROM tenaga_medis WHERE status=1";
			$rs_tenaga = $base->dbquery($sql_tenaga);
			
			$rs_tenaga2=$rs_tenaga->getmenu2('id_tenaga',$this->get_var('id_tenaga',$rs->fields['tmid']),true,false,0,'class=\"textbox\" id =\"id_tenaga\"');
			$tpl->assign('COM_TENAGA_MEDIS',$rs_tenaga2);

			$sql_coe = "SELECT coename,coeid FROM mst_coe WHERE is_aktif IS TRUE";
			$rs_coe = $base->dbquery($sql_coe);

			$rs_coe2 = $rs_coe->getmenu2('coeid',$this->get_var('coeid',$rs->fields['coeid']),true,false,0,'class=\"textbox\" id =\"coeid\"');
			$tpl->assign('COM_COE',$rs_coe2);
		
			$tpl->assign('VACT','edit');

		if ($rs->EOF)
		{
			$tpl = $base->getMessagePage('Data tidak ada');
			$this->tpl = $tpl;
			return;
		}
			
		$this->_fill_dynamic_vars($base,$d,$tpl,$rs);

		$empid = $this->_get_doctor_empid($base,$this->get_var('did')) ;

		$tpl->assign('dept',"<div align=\"right\"><a href=\"?mod=doctor_add_dept&pid=".$pid."&empid=".$empid."&".MYSID."\" OnClick=\"NewWindow(this.href,'doctor_add_dept','600','280','yes');return false;\">[".$base->getLang('Data Departemen')."]</a></div>");

		$vlogin_id = "&nbsp;[<a href=\"?mod=doctor_login&pid=".$pid."&".MYSID."\" OnClick=\"NewWindow(this.href,'login','450','230','no');return false;\">".$base->getLang('Informasi Login')."</a>]";
				
		$tpl->assign('VLOGIN_IDD',$vlogin_id);

		$mod = $this->get_var('mod');
		$link = "<a href=\"?mod=doctor_harga_khusus&pid=".$this->P['pid']."&".MYSID."\" OnClick=\"NewWindow(this.href,'doctor_harga_khusus','400','500','yes');return false;\">[".$base->getLang('Setup Tarif Visite')."]</a>";

		if((($mod == 'doctor_act_detail'))&&($mod == 'doctor_act_detail2')){
			$tpl->assign('VHARGA_DOKTER',$link);
			$tpl->assign('VDOCTOR_TARIF',substr($rs->fields['stdrate'],0,strlen($rs->fields['stdrate'])-3));
			$tpl->assign('VDOCTOR_TARIF_P',substr($rs->fields['stdrate_p'],0,strlen($rs->fields['stdrate_p'])-3));
			$tpl->assign('VDOCTOR_TARIF_NITE',substr($rs->fields['stdrate_malam'],0,strlen($rs->fields['stdrate_malam'])-3));
			$tpl->assign('VDOCTOR_TARIF_NITE_P',substr($rs->fields['stdrate_p_malam'],0,strlen($rs->fields['stdrate_p_malam'])-3));
			$tpl->assign('VTARIF_RS',substr($rs->fields['tarif_rs'],0,strlen($rs->fields['tarif_rs'])-3));
			$tpl->assign('VTARIF_RS_NITE',substr($rs->fields['tarif_rs_malam'],0,strlen($rs->fields['tarif_rs_malam'])-3));
			$tpl->assign('VTARIF_RS_P',substr($rs->fields['tarif_rs_p'],0,strlen($rs->fields['tarif_rs_p'])-3));
			$tpl->assign('VTARIF_RS_P_NITE',substr($rs->fields['tarif_rs_p_malam'],0,strlen($rs->fields['tarif_rs_p_malam'])-3));
			$tpl->assign('VTARIF_KESEPAKATAN',substr($rs->fields['stdrate_kesepakatan'],0,strlen($rs->fields['stdrate_kesepakatan'])-3));
			$tpl->assign('VTARIF_SKB',substr($rs->fields['stdrate_skb'],0,strlen($rs->fields['stdrate_skb'])-3));
		}else{
			$tpl->assign('VHARGA_DOKTER',''); 
		}

		// start dynamic tarif doctor visite ----
		$tpl->assign(array(
							  	'NAMA_CLASS'  =>$base->getLang('Nama Kelas'),
									'HARGA'       =>$base->getLang('Tarif Dokter '),
                                    'HARGA_UMUM'  => $base->getLang('Umum'),
                                    'HARGA_PERU'  => $base->getLang('Perusahaan'),
									'VPID'			=>$pid,
									'VACTION'	& $thid2004/10/25		=>$action,
									'SID'  =>MYSID
									));

		$sql_hcid="SELECT hcid,class_name FROM hotel_class order by hcid";
		$rs = $base->dbQuery($sql_hcid);
		
		$sql_tarif="SELECT * FROM doctor_tarif_visite WHERE pid='$pid' AND hcid='%d' ";

		if($rs->EOF)
		{
		$tpl->assign('class','');
		}
		while(!$rs->EOF)
		{
			
			$i = $rs->fields['hcid'];
			$sqly = sprintf($sql_tarif,$i);
			$rs2 = $base->dbquery($sqly);
			($rs2->fields['tarif_khusus'] == '0.00' || $rs2->EOF )? $harga = '' : $harga = substr($rs2->fields['tarif_khusus'],0,strlen($rs2->fields['tarif_khusus'])-3);
            ($rs2->fields['tarif_khusus_p'] == 0 || $rs2->EOF )? $harga_p = '' : $harga_p = (int) $rs2->fields['tarif_khusus_p'];
			//$harga_p = $rs2->fields['tarif_khusus_p'];
            $tpl->assignDynamic('class',array(
							'VNAMA_CLASS' => $rs->fields['class_name'],
							'VDTVID' =>$rs2->fields['dtvid'],
							'VHCID' => $rs->fields['hcid'],
							'VHARGA_UMUM' => $harga,
                            'VHARGA_PERU' => $harga_p
							));

			$tpl->parseConcatDynamic('class');
			$rs->moveNext();
		}

		// End dynamic tarif doctor visite --

		
			$tpl->assign('ERRORMSG', $this->page_msg);
				
			$this->_fill_tpl_static_vars($base,$d,$tpl);

			$this->tpl = $tpl;
  	}/*}}}*/

 /** act insert / update doctor */
	function sub_doctor_register($base)/*{{{*/
	{
 
   		// $base->kcfg['soft_error'] = true;
     //if ($this->S['userdata']->pid == 1) $base->db->debug = true; # DEBUG
		define('ADODB_FORCE_NULLS',1);
		//check
		$pid = @intval($this->P['pid']);
		$pid_delete=@intval($this->Q['pid']);
		$empid_delete=@intval($this->Q['empid']);
		$act= $this->Q['act'];

		$ttid=$this->get_var('id_trf');
		$ptvid=$this->get_var('ptvid');
    $esign_name = strtolower($this->get_var('esign_name', '', 'txt'));
    $esign_other = $this->get_var('esign_other', '', 'txt');
    $esign_certified = $this->get_var('esign_certified', 'f', 'txt');
    $email = $this->get_var('email', 'f', 'txt');
		
		if(($pid == ''||$pid==0) && $pid_delete == ''){
			if ((!$this->P['sex']))
			{
				$this->page_msg = $base->getLang('Harap mengisi field yang diperlukan');
				$this->sub_doctor_assign($base);
				return;
			}
		}


		$record = $this->_fill_record_from_db();
		$record2 = $this->_fill_record_from_db_emp();
				
		if($record['name_real']==''){
			echo $record['name_real'];
			$this->page_msg = $base->getLang('Harap mengisi field yang diperlukan');
			$this->sub_doctor_assign($base);
			return;
		}
		/*
        $path = $kcfg['basedir'].'images/photo/';
		$ok = true;
		$files = $base->get_uploaded_files('photo', array('jpg','png','gif','bmp'), $base64=false);
		if(count($files) > 0)
		{
			$record["photo"] =   $files[0]['name'];
			//die($path);
			if (is_file($path.'/'.$record["photo"])) 
					$ok = @unlink($path.'/'.$record["photo"]);
					
				$err = $ok ? '' : 'Failed while deleting old file.';
				if ($ok && $fp = @fopen($path.'/'.$record["photo"], 'w'))
				{
					$ok = @fwrite($fp, $files[0]['content']);
			          fclose($fp);
			          // add by dedi on 20/02/2007
			          LoadClass('image_thumbnail');
			          $simg = new image_thumbnail(200,200);
			          $simg->setInput($path.'/'.$record["photo"], 'file');
			          $simg->create();
			          $simg->save($path.'/'.$record["photo"]);
          //
				}
				else 
				{
					$ok = false;
					$err = 'Failed while saving file.';
				}		
		
		}
		die('asd;as das d === ' .  $err. 	$path. $record["photo"]);
		*/

		//begin : new upload photo by cv, 16-04-2015

        // NEW UPLOAD
        $path = $kcfg['basedir'].'photo_dokter/';

        if ($pid == '') // TAMBAH DOKTOR
	    	{
	    		$newpid = $this->get_next_doctor_id($base);
	    		$pidnya = abs($newpid);
	    	}else{
	    		$pidnya = abs($pid);
	    	}

        if(!is_dir($path)) //cv 160415, cek heula mang aya teu si folderna
        {
          mkdir($path,0777);//pami teu aya, ngadamel folderna nya
        }
        $files_photo = $_FILES['photo'];
        $rec_files_photo = $pidnya.'.'.$files_photo['name'];
		    $record["photo"] = $rec_files_photo;
        $files = $base->get_uploaded_files('photo', array('jpg','png','gif','bmp'), $base64=false);
				if(count($files) > 0)
				{
		            $namafile = $path.$rec_files_photo;

					if (is_file($namafile))
						$ok_file = @unlink($namafile);
					else
						$ok_file = true;

					$err = $ok_file ? '' : 'Failed while deleting old file.';
					$fp = @fopen($namafile, 'w');
					if ($ok_file && $fp = @fopen($namafile, 'w'))
					{
						$ok = @fwrite($fp, $files[0]['content']);
		                fclose($fp);
					}
					else
					{
						$ok = false;
						$err = 'Failed while saving file.';
					}
				}
        // NEW UPLOAD
        
		// $ok = true;
		// $files = $base->get_uploaded_files('photo', array('jpg','png','gif','bmp'), $base64=false);
		// if(count($files) > 0)
		// {
		// 	//$record["photo"] =   $files[0]['name'];
  //           $namafile = $pidnya.'.'.$files[0]['name'];
  //           if($files[0]['name']!=''){
  //           	$record["photo"] = $namafile;
  //           }
            
		// //	die($path);
		// 	if (is_file($path.'/'.$namafile))
		// 			$ok = @unlink($path.'/'.$namafile);
  //           if($this->P['photo_old']!=''){
  //               if(is_file($path.'/'.$pidnya.'.'.$this->P['photo_old']))
  //                   $ok = @unlink($path.'/'.$pidnya.'.'.$this->P['photo_old']);
  //           }

		// 	$err = $ok ? '' : 'Failed while deleting old file.';
		// 	if ($ok && $fp = @fopen($path.'/'.$namafile, 'w'))
		// 	{
		// 		$ok = @fwrite($fp, $files[0]['content']);
  //               fclose($fp);
  //               // ngga perlu di resize
  //               /*LoadClass('image_thumbnail');
  //               $simg = new image_thumbnail(200,200);
  //               $simg->setInput($path.'/'.$namafile, 'file');
  //               $simg->create();
  //               $simg->save($path.'/'.$namafile);*/
		// 	}
		// 	else
		// 	{
		// 		$ok = false;
		// 		$err = 'Failed while saving file.';
		// 	}
  //           //die('asd;as das d === ' .  $err. 	$path. $namafile);
		// }

		$rs_m = $base->dbquery("select login_pass from web_users where pid='$pid'");
		if($this->get_var('act') == 'edit' )
		{
			if($this->P['login_pass'] != '' )
			{
				if(md5($this->P['login_pass']) != $rs_m->fields['login_pass']) $record3['login_pass'] =  md5($this->P['login_pass']);
			}else{
				$record3['login_pass'] =  $rs_m->fields['login_pass'];
			}
		}
		if($this->get_var('act') == 'add' )
		{
			$record3['login_pass'] =  md5($this->P['login_pass']);
		}
		$record3 = array(
								'login_name' =>strtolower($this->P['login_name']),
								'modify_id' =>$_SESSION['userdata']->pid,
								'modify_time' =>time()
								);
		
		if($act != '') // delete
		{
			$sql = "DELETE FROM person WHERE pid='$pid_delete'";
			$base->dbquery($sql);
			return $this->sub_doctor_search($base);
		}


	

		$record2['kd_dpjp'] = $this->get_var('kd_dpjp'); // JKN Mobile 2.0
   	if ($pid == '') // TAMBAH DOKTOR
    {
			
			$record["create_id"] = $_SESSION['userdata']->login_id;
			$record['modify_id'] = $_SESSION['userdata']->login_id;
			$record2["create_id"] = $_SESSION['userdata']->login_id;
			$record2['modify_id'] = $_SESSION['userdata']->login_id;
			$record['ttid']=$ttid;
			$record['ptvid']=$ptvid;
			$record['pid'] = $newpid;
			$record['tmid'] = $this->get_var('id_tenaga');
			//unset($record['pid']);

			$record['email'] = $email;
      // B: e-Sign
      $record['esign_name'] = $esign_name;
      $record['esign_other'] = json_encode(array('data' => $esign_other));
      			//$record['esign_certified'] = $esign_certified;

			// Cek dlu apakah perlu update uuid_data
			$email_changed = ($rs->fields['email'] != $record['email']); // Cek apakah email berubah
			$mobile_changed = ($rs->fields['mobile_nr'] != $record['phone']); // Cek apakah nomor telepon berubah

			// Update esign_uuid hanya jika:
			// Email atau nomor telepon berubah
			if ($email_changed || $mobile_changed) {
				$record['esign_uuid'] = null;
			}
      // E: e-Sign
  		//insert

			$sql = "SELECT * FROM person WHERE pid= -1";
			$rs = $base->dbquery($sql);
			$newsql = $base->db->getInsertSQL($rs,$record);
					
			$base->kcfg['soft_error'] = true;

			$base->db->beginTrans();
			$add = $base->dbquery($newsql);

			if ($add)  // add emp
			{
				$sql = "select currval('person_pid_seq')";
    	  //$newpid = $base->dbGetOne($sql);
				$record2['pid'] = $newpid;
				$record2["empid"] = $base->dbGetOne("SELECT nextval('emp_empid_seq')");
				$sql2 = "SELECT * FROM emp WHERE empid= -1";
				$rs2 = $base->db->Execute($sql2);
	  			$newsql2 = $base->db->GetInsertSQL($rs2, $record2);
				$rs = $base->dbquery($newsql2);

				if($rs) // add emp
				{
					$sql_did = "SELECT currval('emp_empid_seq')";
					$newempid = $base->dbGetOne($sql_did);
					
					foreach($this->P['did'] as $k =>$v)
					{
							if($this->P['num_row'][$k] != '' && $this->P['ddid'][$k] == '') // add
							{
								//$record_dept['did'] = $this->P['check'][$k];
								$sql1 = "INSERT INTO doctor_dept (empid,did) VALUES ($newempid,".$this->P['did'][$k].")";
								$rs = $base->dbquery($sql1);
								if(!$rs) break ;
							}
					}

					$base->db->commitTrans();
				}
				else
				{
					$base->db->rollBackTrans();
				}
			}

    } 
		else 
		{
      //update
	  		$record['ttid']=$ttid;
			$record['ptvid']=$ptvid;
			$record['modify_id'] = $_SESSION['userdata']->pid;
			$record2['modify_id'] = $_SESSION['userdata']->pid;
			$record['modify_time'] = time();
			$record2['modify_time'] = time();
			$record['tmid'] = $this->get_var('id_tenaga');

      $record['email'] = $email;
      // B: e-Sign
      $record['esign_name'] = $esign_name;
      $record['esign_other'] = json_encode(array('data' => $esign_other));
      			//$record['esign_certified'] = $esign_certified;

			// Cek dlu apakah perlu update uuid_data
			$email_changed = ($rs->fields['email'] != $record['email']); // Cek apakah email berubah
			$mobile_changed = ($rs->fields['mobile_nr'] != $record['phone']); // Cek apakah nomor telepon berubah

			// Update esign_uuid hanya jika:
			// Email atau nomor telepon berubah
			if ($email_changed || $mobile_changed) {
				$record['esign_uuid'] = null;
			}
      // E: e-Sign

			$sql = "SELECT * FROM person WHERE pid = '$pid' ";
			$rs = $base->db->Execute($sql);
			$newsql = $base->db->GetUpdateSQL($rs, $record);

			$sql = "SELECT * FROM emp WHERE pid = '$pid'";
			$rs2 = $base->db->Execute($sql);
			$newsql2 = $base->db->GetUpdateSQL($rs2, $record2);//die($newsql2);
				
			$base->kcfg['soft_error'] = true;
			$base->db->beginTrans();
			$rs = $base->dbquery($newsql);

			if ($rs){ 
				$rs = $base->dbquery($newsql2);
			}
			
			if ($rs)
			{					
				$base->db->commitTrans();

				// SYNC MOBILE DATA
				$config = $this->set_config_api_upload($base);
	      $rsid = $config['rsid_v2'];
	      $token = $config['token_v2'];
	      $arr_data['rskey'] = $token;
      	$arr_data['rsid'] = $rsid;
	      $item_act = 'add';
	      $sql = "SELECT $rsid as rsid,  p.*, 
					--regexp_replace(e.npwp, '[^0-9]', '', 'g') 
					(-1 * p.pid)::varchar || '".$rsid."' || e.empid::varchar as nomor_dokter,e.kd_dpjp
					--e.nomor_dokter
					FROM person p
					left join emp e on p.pid = e.pid
					where 
						p.pid = ".$pid." and
						p.pid < 0 and 
						p.is_doctor is true and
						e.is_discharged is false and
						p.tmid is not null
					order by p.pid asc ";
				$data_db = $base->dbquery($sql);
				if (!$data_db->EOF)
      	{
					while(!$data_db->EOF) {
						$arr[] = $data_db->fields;
						$data_db->moveNext();
					}
					$arr_data['data'] = $arr;
				}
				$json_data = json_encode($arr_data);
				// $this->myprint_r($json_data);
				$result_push = $this->sub_PushApi($base, '/push/hospital_save_person', $item_act, $json_data);
				$value = json_decode($result_push, true);
				// SYNC MOBILE DATA
			}
			else
			{
				$emsg = $base->db->errormsg();
				$base->db->rollBackTrans();
			}
		}


	   $base->kcfg['soft_error'] = false;
	   
#die();
    //if error ...
    if ($rs == FALSE)
    {
			$this->page_msg = $base->getLang('Ada kesalahan  : ').$sql." ". $emsg;
			$this->sub_doctor_assign($base);
			return;
    }
		
    if ($pid == '')
    {
      $this->Q['pid'] = $newpid;
    } else {
      $this->Q['pid'] = $pid;
    }
	
	if($base->db->debug == true)
		die();
	
    die("<script>window.location.replace('?mod=doctor_detail&pid=".$this->Q['pid']."&".MYSID."')</script>");     
    //$this->sub_doctor_detail($base);
    //return;    
	}/*}}}*/

  function sub_doctor_list_pasien($base)/*{{{*/
  {
  	#if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

    $d = new dateparse;    
    $day=$this->get_var('d');
		if ($day) $m=$this->get_var('m');
    if (!$day) $day=date("d");
    if ($m) $y=$this->get_var('y');
    if (!$m) $m=date("m");
    if ($y) $tgl_reg=$y.'-'.$m.'-'.$day;
    if (!$y) $y=date("Y");
		$tstamp = mktime(date('G'),0,0,$m,$day,$y);
		$tgl_key = date('Y-m-d',$tstamp);
		$stgl_reg = $this->get_var('stanggal_reg',date('d-m-Y'));
		$etgl_reg = $this->get_var('etanggal_reg',date('d-m-Y'));
	
		$startdate_arr = explode('-',$stgl_reg);
		$dt = array(
		  'd2' => $startdate_arr[0],
		  'm2'  => $startdate_arr[1],
		  'y2' => $startdate_arr[2],
		  'end' => $d->iddate2isodate($stgl_reg),
		);

    $tipe = $this->get_var('tipe', 'jalan');
    $num = ($this->get_var('row',0) * $base->kcfg['maxnum']);
    $doctor_id = ($_SESSION['userdata']->is_admin=='t')?$this->get_var('doctor_id',-1):$_SESSION['userdata']->pid;
	
    //if ($doctor_id == -1) $doctor_id = $_SESSION['userdata']->pid;

    /**
		* Updated interface to tabbed menu for filtering patient type.
		* @author Firman Wandayandi <firman@php.net>
		* @since 2004/11/02 14:14:13
		*/
    $tpl_file = 'doctor_list_pasien_';
    switch (strtolower($tipe)) 
    {
		case 'icd':
			$tpl_file.= 'icd';
			break;
        case 'inap':
            $tpl_file .= 'rawat_inap';
            break;
        case 'perjanjian':
            $tpl_file .= 'perjanjian';
            break;
        case 'konsultasi':
            $tpl_file .= 'konsultasi';
            break;
        case 'mcu':
            $tpl_file .= 'mcu';
            break;
		case 'all_pasien':
			$tpl_file.='all_pasien';
			break;
		case 'on_call':
            $tpl_file .= 'on_call';
            break;
		case 'jalan_selesai':
            $tpl_file .= 'rawat_jalan_selesai';
            break;
        case 'konsul_dokter':
            $tpl_file .= 'dokter_konsul';
            break;
        default:
            $tpl_file .= 'rawat_jalan';
            break;
    }
    $tpl_file .= '.html';

		//echo $tpl_file;

    $tpl = $base->_get_tpl($tpl_file);
    $tpl->defineDynamicBlock(array('row', 'rowEmpty'));
    //$base->db->debug = 2;
    $dept_inap = $base->dbgetOne("select did from department where dept_code='RI'");
	
	//tabing tipe erik
	$artab_tipe = array(
	"all_pasien" 	=> "?mod=doctor_list_pasien&amp;tipe=all_pasien&amp;doctor_id={DOCTOR_ID}&amp;d={d}&amp;m={m}&amp;y={y}&amp;{SID}",
	"jalan" 		=> "?mod=doctor_list_pasien&amp;tipe=jalan&amp;doctor_id={DOCTOR_ID}&amp;d={d}&amp;m={m}&amp;y={y}&amp;{SID}",
	"inap" 			=> "?mod=doctor_list_pasien&amp;tipe=inap&amp;doctor_id={DOCTOR_ID}&amp;d={d}&amp;m={m}&amp;y={y}&amp;{SID}",
	"perjanjian" 	=> "?mod=doctor_list_pasien&amp;tipe=perjanjian&amp;doctor_id={DOCTOR_ID}&amp;d={d}&amp;m={m}&amp;y={y}&amp;{SID}",
	"mcu"			=> "?mod=doctor_list_pasien&amp;tipe=mcu&amp;doctor_id={DOCTOR_ID}&amp;d={d}&amp;m={m}&amp;y={y}&amp;{SID}",
	"on_call" 		=> "?mod=doctor_list_pasien&amp;tipe=on_call&amp;doctor_id={DOCTOR_ID}&amp;d={d}&amp;m={m}&amp;y={y}&amp;{SID}",
	"icd" 			=> "?mod=doctor_list_pasien&amp;tipe=icd&amp;doctor_id={DOCTOR_ID}&amp;d={d}&amp;m={m}&amp;y={y}&amp;{SID}",
	"konsul"		=> "?mod=doctor_list_pasien&amp;tipe=konsul_dokter&amp;doctor_id={DOCTOR_ID}&amp;d={d}&amp;m={m}&amp;y={y}&amp;{SID}",
	);
	$tab_tipe = '<ul class="pages-tab eight">';
	foreach($artab_tipe as $judul => $link){
		if($tipe==$judul){ $cuurent = 'class="current"'; }else{ $cuurent = ''; }
		$tab_tipe .= '<li><a href="'.$link.'" '.$cuurent.' ><span>{'.$judul.'}</span></a></li>';
	}
	$tab_tipe .= '</ul>';
	$tpl->assign(array(
	'TAB_TIPE' => $tab_tipe,
	//judul tabnya
	'all_pasien' 	=> $base->getLang('Semua'),
	'jalan'		 	=> $base->getLang('Rawat Jalan'),
	'inap'		 	=> $base->getLang('Rawat Inap'),
	'perjanjian'	=> $base->getLang('Perjanjian'),
	'mcu'		 	=> $base->getLang('MCU'),
	'on_call'		=> $base->getLang('On Call'),
	'icd'		 	=> $base->getLang('IGD'),
	'konsul'		=> $base->getLang('Konsulan'),
	));
	
    
//    echo $_SESSION['userdata']->pid;
    $is_perawat     = $base->dbGetOne("select is_nurse from person where pid='".$_SESSION['userdata']->pid."'");
    //$sql = "SELECT name_formal,did FROM department where dept_code NOT IN('adm','lab','RI') ORDER BY name_formal desc";
	if($_SESSION['userdata']->is_admin=='t')
    {
      $addsql="";
	  $def_doc = -1;
    }
    else
    {
		$def_doc = -1;
      	$addsql=" AND (a.pid={$_SESSION['userdata']->pid} OR a.pid IN ((SELECT DISTINCT dus.pid FROM doctor_unschedule dus WHERE dus.pid_change={$_SESSION['userdata']->pid})))";
	if($this->_is_perawat($base, $_SESSION['userdata']->pid)) $addsql = "";
    }
	
    
    if($this->get_var('tipe', 'jalan')=='jalan')
    {
		$disabled="";
		$doctor_id = $this->get_var('doctor_id', $def_doc);	 
		
        $is_dok    = $base->dbGetOne("SELECT is_doctor FROM person WHERE pid='".$_SESSION['userdata']->pid."'");
/*
        if ($is_dok=='t'){
            $doctor_id = $_SESSION['userdata']->pid;
            
        		$sql = "SELECT nama,pid FROM list_dokter where pid='".$doctor_id."' order by nama ";
            }else{
		  	$sql = "SELECT 	myconcats(a.name_real, myconcats(' (', myconcats(c.start_hour::varchar
						, myconcats(':', myconcats((CASE WHEN c.start_minute = 0
						  THEN '00' ELSE c.start_minute::varchar END)
						,myconcats('-',myconcats(c.end_hour::varchar
						,myconcats(':', myconcats((CASE WHEN c.end_minute = 0
						  THEN '00' ELSE c.end_minute::varchar END), ')'))))))))) as name_real,c.dsid
				FROM 	person a, emp b, doctor_schedule c, department d
				WHERE	a.pid=b.pid AND a.pid=c.pid AND c.did=d.did AND b.is_discharged='f'
					  AND c.weekday=".date('w')."{$addsql} 
				ORDER BY LOWER(a.name_real), c.start_hour
						";	
            }
			
			$disabled="";
      		$doctor_id = $this->get_var('doctor_id', $def_doc);	 

*/
      		/*if ($is_dok == 't') {
      			$doctor_id = $base->dbGetOne("SELECT id, dsid, start_hour, start_minute, end_hour, end_minute
											FROM (
												-- Mencari Data Di Antara Jam Sekarang
												(SELECT 1 AS id, dsid, start_hour, start_minute, end_hour, end_minute
											    FROM doctor_schedule
											    WHERE pid = -8 AND weekday = 1
											        AND DATE_PART('HOUR', NOW()) BETWEEN start_hour AND end_hour)
											    
											    UNION
											    
											    -- Mencari Data Di Bawah Jam Akhir
											    (SELECT 2 AS id, dsid, start_hour, start_minute, end_hour, end_minute
												FROM doctor_schedule
											    WHERE pid = -8 AND weekday = 1
											        AND end_hour <= DATE_PART('HOUR', NOW())
											    ORDER BY start_hour DESC LIMIT 1)

											    UNION

											    -- Mencari Data Di Atas Jam Awal
											    (SELECT 3 AS id, dsid, start_hour, start_minute, end_hour, end_minute
											    FROM doctor_schedule
											    WHERE pid = -8 AND weekday = 1
											        AND start_hour >= DATE_PART('HOUR', NOW())
											    ORDER BY start_hour LIMIT 1)) x
											ORDER BY id LIMIT 1");
      		}*/

      		$userid_vct = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'userid_show_poli_vct'");
	        $did_vct = $base->dbGetOne("SELECT did FROM department WHERE LOWER(dept_code) = 'vct'");
	        $arr_userid_vct = explode(',', $userid_vct);

	        $addDID = 'AND d.did = '.$did_vct;
	        if ($_SESSION['userdata']->pid == 1 || $_SESSION['userdata']->is_admin == 't' OR in_array($_SESSION['userdata']->pid, $arr_userid_vct))
	            $addDID = '';
						
	            $addDID = '';

$sql = "SELECT 	myconcats(a.name_real, myconcats(' (', myconcats(c.start_hour::varchar
					, myconcats(':', myconcats((CASE WHEN c.start_minute = 0
					  THEN '00' ELSE c.start_minute::varchar END)
					,myconcats('-',myconcats(c.end_hour::varchar
					,myconcats(':', myconcats((CASE WHEN c.end_minute = 0
					  THEN '00' ELSE c.end_minute::varchar END), ')'))))))))) as name_real,c.dsid
			FROM 	person a, emp b, doctor_schedule c, department d
			WHERE	a.pid=b.pid AND a.pid=c.pid AND c.did=d.did AND b.is_discharged='f'
				$addDID
				AND c.weekday = ".date('w')." $addsql
				AND LOWER(d.dept_code) != 'vct'
			ORDER BY LOWER(a.name_real), c.start_hour
					";	


    } else {
		$disabled="disabled";
		$sql = "SELECT nama,pid FROM list_dokter order by nama";
    }
	//echo '<pre>'.$sql.'</pre>';
	//$base -> db -> debug = true;
    $rs = $base->dbquery($sql);
	//$base -> db -> debug = false;
    if($_SESSION['userdata']->is_admin=='t' or $is_perawat=='t')    
      $tpl->assign('DOK',$rs->getMenu2('doctor_id',$doctor_id,true,false,0,'onChange="frm.submit();"'));
    else
      $tpl->assign('DOK',$rs->getMenu2('doctor_id',$doctor_id,true,false,0,''.$disabled.' onChange="frm.submit();"'));
    
	$tgls .= "<select name=\"d\" >\r\n".dateparse::get_combo_option_date($day)."</select>\r\n";
    $tgls .= "<select name=\"m\" >\r\n".dateparse::get_combo_option_month_long($m)."</select>\r\n";
    $tgls .= "<select name=\"y\" >\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";

    $tpl->assign(array(
		'TGL'			=> $tgls,
        'PATIENT_TYPE'  => $tipe,
        'DOCTOR_ID'     => $doctor_id,
        'SID'           => MYSID
    ));

    $nav = new TeraNavbar($base);
    $no = 1;
    $num = ((int) $this->Q['row']) * $base->kcfg['maxnum'];
    switch (strtolower($tipe)) {
		case 'icd':

				$sql="  SELECT A.regpid,B.sex,A.reg_date,B.name_real,B.pid,
							 C.ifirm_name FROM regpatient A
         				INNER JOIN person B ON A.pid=B.pid
         				LEFT JOIN  insurance_firm C ON (A.ifirm_id=C.ifirm_id)
        		 		WHERE TRUE AND A.current_dept_nr='18' 
							AND A.doctor_id='{$doctor_id}'  
							AND A.is_discharged='f' AND DATE(A.reg_date) BETWEEN DATE('".$stgl_reg."') AND DATE('".$etgl_reg."')
						ORDER BY B.name_real";


			//	print '<font color=blue>' . $sql . '</font>';
								
				$rs = $nav->Execute($sql, $base->kcfg['maxnum'], $base->kcfg['maxnum']);
				$links = $nav->getlinks("all", "on");
				$links_str = (is_array($links) && count($links) > 3) ? implode('&nbsp;&nbsp;', $links) : '';
				$tpl->assign('PREVNEXT',$links_str);



				if ($rs->EOF) 
				{
					$tpl->assign('row','');
					$tpl->assign('MSG',''.$base->getLang('Tidak ada pasien').'...');
				} 
				else 
					$tpl->assign('rowEmpty','');
				
				
				$no=1;
				while(!$rs->EOF)
				{
					 $tpl->AssignDynamic('row', array(
						'VNO'     => $no,
						'VRM'     => $this->get_medical_record_id($rs->fields['pid']),
						'PID'	  => $rs->fields['pid'],
						'REGPID'  => $rs->fields['regpid'],
						'SID'     => MYSID,
						'VTGL'    => $d->dbtstamp2string($rs->fields['reg_date']),
						'VIMG'    => $this->get_sex_image($rs->fields['sex']),
						'VALT'    => $this->get_sex($rs->fields['sex']),
						'VPASIEN' => $rs->fields['name_real'],
						'VPEN'	  => (empty($rs->fields['ifirm_name']))?'-':$rs->fields['ifirm_name'],
									
                			));
					
							
                	$tpl->parseConcatDynamic('row');
					$no+=1;
					$rs->MoveNext();
				}
							
		
				break;
	
		case 'all_pasien':
				
				//$base->db->debug=true;
				// ============== Begin All Pasien ===================== //
				
				$sql="
-- Rawat Inap
SELECT * FROM (
SELECT a.pid as mrn,a.sex as jk,a.name_real as nama_pasien,
       b.reg_date AS tanggal,'Rawat Inap' AS jenis
   FROM  person a,department c,regpatient b
      LEFT JOIN insurance_firm d on (d.ifirm_id=b.ifirm_id)
   WHERE
      a.pid=b.pid AND b.current_dept_nr=c.did 
	  AND b.doctor_id='{$doctor_id}' AND
      b.is_inpatient='t' AND b.is_discharged='f' AND is_perjanjian='f'
   --ORDER BY b.reg_date

-- Konsultasi 
   UNION ALL

   SELECT
      c.pid AS mrn,b.sex as jk,b.name_real AS nama_pasien,
      a.konsul_date AS tanggal,'Konsultasi' AS jenis
   FROM order_konsul a, person b, regpatient c
		LEFT JOIN insurance_firm d on (d.ifirm_id=c.ifirm_id)
            WHERE  (a.to_doctor_id = $doctor_id) AND a.is_finished='f' AND
                  (a.regpid = c.regpid AND c.pid = b.pid)					
                    --ORDER BY a.konsul_date
 
---- On Call
 
    UNION ALL
        SELECT
			a.pid AS mrn,a.sex as jk, a.name_real AS nama_pasien,
            b.reg_date AS tanggal,'On Call' AS jenis
        FROM
			person a, regpatient b, department c
		WHERE
			b.doctor_id='$doctor_id'
			AND	a.pid = b.pid 
			AND b.current_dept_nr = c.did
            AND b.is_discharged = 'f'
            AND is_perjanjian = 'f'
            AND b.urutan = 0

 
---- MCU

     UNION ALL


        SELECT
            e.pid AS mrn,e.sex as jk,e.name_real AS nama_pasien,
            a.tgl_periksa AS tanggal,'MCU' AS jenis
                 FROM
                    mcu_dokter a,mcu_paket_d b,mcu_module c,
                    person e, regpatient d
                 LEFT JOIN insurance_firm f
                    ON (f.ifirm_id=d.ifirm_id)
                 WHERE
				 	a.doctor_id='$doctor_id'
					AND a.mpdid=b.mpdid
                    AND b.mmid=c.mmid
                    --AND a.is_finished='f'
                    AND a.regpid = d.regpid
                    AND d.pid = e.pid

 
 -- perjanjian
        UNION ALL

              SELECT
                  a.pid as mrn,a.sex AS jk, a.nama AS nama_pasien,
                  a.tgl_janji AS tanggal,'Perjajian' AS jenis
              FROM
                  perjanjian a,department b              
              WHERE a.did=b.did AND doctor_id='$doctor_id' 
 
-- rawat Jalan
        UNION ALL

              SELECT
                  b.pid as mrn,b.sex AS jk, b.name_real AS nama_pasien,
                  a.reg_date AS tanggal,'Rawat Jalan' AS jenis
              FROM
                  regpatient a,person b              
              WHERE a.pid=b.pid AND a.is_inpatient='f' and a.current_dept_nr<>'18' AND a.doctor_id='$doctor_id' AND a.is_discharged='f'

---- IGD
		UNION ALL

     	 	SELECT B.pid AS mrn,B.sex AS jk,
                   B.name_real AS nama_pasien,
                   A.reg_date AS tanggal,
                   'IGD' AS jenis
		FROM regpatient A,person B
        	WHERE A.pid=B.pid AND A.current_dept_nr='18' AND A.doctor_id='$doctor_id'

---- Konsul Dokter
		UNION ALL

			SELECT b.pid AS mrn, c.sex AS jk, c.name_real AS nama_pasien,
				b.reg_date AS tanggal, 'KONSUL DOKTER' AS jenis
			FROM konsul_dokter a
			INNER JOIN regpatient b ON b.regpid = a.regpid
			INNER JOIN person c ON c.pid = b.pid
			WHERE b.is_discharged = 'f' AND b.is_perjanjian = 'f' AND a.doctor_id = $doctor_id

) xx
WHERE DATE(xx.tanggal) BETWEEN DATE('".$stgl_reg."') AND DATE('".$etgl_reg."')
 ";
			#echo '<pre>'.$sql.'</pre>';	
			
			$rs = $nav->Execute($sql, $base->kcfg['maxnum'], $base->kcfg['maxnum']);
            $links = $nav->getlinks("all", "on");
            $links_str = (is_array($links) && count($links) > 3) ? implode('&nbsp;&nbsp;', $links) : '';
            $tpl->assign('PREVNEXT',$links_str);
			 
            if ($rs->EOF) {
                $tpl->assign('row','');
                $tpl->assign('MSG',''.$base->getLang('Tidak ada pasien').'...');
            } else {
                $tpl->assign('rowEmpty','');
            }
            	
				$no=1;
				while(!$rs->EOF)
				{
															 
					 $tpl->AssignDynamic('row', array(
						'VNO'     => $no,
						'VRM'     => $this->get_medical_record_id($rs->fields['mrn']),
						'PID'	  => $rs->fields['pid'],
						'REGPID'  => $rs->fields['regpid'],
						'SID'     => MYSID,
						'VTGL'    => $d->dbtstamp2string($rs->fields['tanggal']),
						'VIMG'    => $this->get_sex_image($rs->fields['jk']),
						'VALT'    => $this->get_sex($rs->fields['jk']),
						'VPASIEN' => $rs->fields['nama_pasien'],
						'VKUNJUNGAN'=>$rs->fields['jenis'],
									
                			));
							
                	$tpl->parseConcatDynamic('row');
					
					$no+=1;
					$rs->MoveNext();
				}
				
				// ============== End All Pasien ======================= //
				
				
				
				break;
        
		
		case 'inap':
            // DAFTAR PASIEN RAWAT INAP./*{{{*/
            /*$sql = "SELECT 
                     a.pid,a.name_real,a.name_marga,
                     a.date_birth,a.birth_place,a.sex,
                     a.addr_str,
                     b.doctor_id,b.current_dept_nr,b.reg_date,b.regpid,
                     c.name_formal, d.ifirm_name,hc.hcid,b.current_bed_nr
                   FROM
                     person a,department c,regpatient b LEFT JOIN insurance_firm d on (d.ifirm_id=b.ifirm_id),
                     hotel_bed hb, hotel_room hr, hotel_class hc
                   WHERE 
                     b.current_bed_nr = hb.hbid AND
                     hb.hrid = hr.hrid AND
                     hr.hcid = hc.hcid AND
                     a.pid=b.pid AND b.current_dept_nr=c.did  AND
                     b.current_dept_nr='{$dept_inap}' AND
                     b.is_discharged='f' AND is_perjanjian='f' AND
                     b.doctor_id='{$doctor_id}'
					 AND DATE(b.reg_date) BETWEEN DATE('".$stgl_reg."') AND DATE('".$etgl_reg."')
                   ORDER BY
                     b.reg_date";*/

            $sql = "SELECT *
					FROM ((SELECT a.pid, a.name_real, a.name_marga, a.date_birth, a.birth_place, a.sex, a.addr_str, b.doctor_id,
					    	b.current_dept_nr, b.reg_date, b.regpid, c.name_formal, d.ifirm_name, hc.hcid, b.current_bed_nr, 'f' AS konsul_dokter
						FROM person a, department c, regpatient b
						LEFT JOIN insurance_firm d on (d.ifirm_id = b.ifirm_id), hotel_bed hb, hotel_room hr, hotel_class hc
						WHERE b.current_bed_nr = hb.hbid AND hb.hrid = hr.hrid AND hr.hcid = hc.hcid AND a.pid = b.pid
						    AND b.current_dept_nr = c.did AND b.current_dept_nr = '5' AND b.is_discharged = 'f'
						    AND is_perjanjian = 'f' AND b.doctor_id = $doctor_id
						    AND DATE(b.reg_date) <= '{$dt['end']}'
						ORDER BY b.reg_date)
						
						UNION  ALL

						(SELECT b.pid, c.name_real, c.name_marga, c.date_birth, c.birth_place, c.sex, c.addr_str, a.doctor_id,
						    b.current_dept_nr, b.reg_date, b.regpid, get_department_name(b.current_dept_nr) AS name_formal,
						    e.ifirm_name, d.hcid, b.current_bed_nr, 't' AS konsul_dokter
						FROM konsul_dokter a
						INNER JOIN regpatient b ON b.regpid = a.regpid
						INNER JOIN person c ON c.pid = b.pid
						INNER JOIN vhotel_allbed d ON d.hbid = b.current_bed_nr
						LEFT JOIN insurance_firm e ON b.ifirm_id = e.ifirm_id
						WHERE b.is_discharged = 'f' AND b.is_perjanjian = 'f' AND a.doctor_id = $doctor_id
						    AND DATE(b.reg_date) <= '{$dt['end']}'
						ORDER BY a.konsul_date)) aa";

            $rs = $nav->Execute($sql, $base->kcfg['maxnum'], $base->kcfg['maxnum']);
            $links = $nav->getlinks("all", "on");
            $links_str = (is_array($links) && count($links) > 3) ? implode('&nbsp;&nbsp;', $links) : '';
            $tpl->assign('PREVNEXT',$links_str);

            if ($rs->EOF) {
                $tpl->assign('row','');
                $tpl->assign('MSG',''.$base->getLang('Tidak ada pasien').'...');
            } else {
                $tpl->assign('rowEmpty','');
            }

            while (!$rs->EOF) 
			{
				
				$regpid=$rs->fields['regpid'];
				$hbid_to=$rs->fields['current_bed_nr'];
				
				// =================== BEGIN RUANGAN =================== //
				
					$sj="SELECT * FROM vregpatient WHERE regpid='$regpid'";
					$rj=$base->dbquery($sj);
					
					
					$kelas=$rj->fields['roomprefix'];
					$ruang=$rj->fields['room_prefix'] . " " . $rj->fields['room_nr'];
					$bed=$rj->fields['bed_prefix'] . " " . $rj->fields['bed_nr'];
					
					$vroom=$kelas . ' / ' . $ruang . ' / ' . $bed;
								
			
				// ================== END RUANGAN ====================== //
			
			
			
			
			
				// =================== BEGIN RUANGAN SEKARANG =================== //
				
					$sg="SELECT A.bed_prefix,A.bed_nr,B.room_prefix,C.class_name,B.room_nr 
						FROM hotel_bed A 
						INNER JOIN hotel_room B ON A.hrid=B.hrid
						INNER JOIN hotel_class C ON B.hcid=C.hcid
							WHERE A.hbid='$hbid_to'";
				
					$rg=$base->dbquery($sg);
				
					$vroom_now=$rg->fields['class_name']  . ' / ' . $rg->fields['room_prefix'] .  '  ' . $rg->fields['room_nr'] . ' / ' . $rg->fields['bed_nr'];
			
				// ================== END RUANGAN SEKARANG ====================== //
			
			
			
			
                $vno = $no + $num;
                $r = explode(' ',$rs->fields['reg_date']);
                $s = explode(':',$r[1]);
            			
				$id=$rs->fields['hcid'];
                if($id=="") $id = 0;
				$sq="SELECT A.roomprefix,A.class_name FROM hotel_class A WHERE A.hcid='$id'";
				$rs2=$base->dbquery($sq);

				if ($rs->fields['konsul_dokter'] != 't')
					$konsul = '&nbsp;<a href="?mod=popup_doctor&cmd=konsul_dokter_add&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&'.MYSID.'" onClick="NewWindow(this.href, \'konsul_dokter\', \'600\', \'250\', \'yes\');return false;"><img src="images/icon/admit.gif" alt="Konsul Dokter" border="0" width="16" height="16" align="absmiddle"></a>';
				else
					$konsul = '';
				
			    $tpl->AssignDynamic('row', array(
                    'VNO'     => $vno,
                    'PID'     => $rs->fields['pid'],
                    'VRM'     => $this->get_medical_record_id($rs->fields['pid']),
                    'REGPID'  => $rs->fields['regpid'],
                    'SID'     => MYSID,
                    'VTGL'    => $d->dbtstamp2string($rs->fields['reg_date']),
                    'VJAM'    => "{$s[0]}:{$s[1]}",
                    'VIMG'    => $this->get_sex_image($rs->fields['sex']),
                    'VALT'    => $this->get_sex($rs->fields['sex']),
                    'VPASIEN' => $rs->fields['name_real'].' '.$rs->fields['name_marga'],
					'VPEN'	  => ($rs->fields['ifirm_name']!='')?$rs->fields['ifirm_name']:'<center>-</center>',
                    'VDEPT'   => $rs->fields['name_formal'],
					'VKELAS'  => $vroom_now,//$rs2->fields['roomprefix'] . ', ' . $rs2->fields['class_name'],
					'KONSUL'  => $konsul,
                ));
                $tpl->parseConcatDynamic('row');
                $rs->moveNext();
                $no++;
            }/*}}}*/
            break;
        case 'perjanjian':
            // DAFTAR PASIEN PERJANJIAN./*{{{*/
            $tgl=date("Y-m-d");
            $sql = "SELECT
                     a.*, b.name_short,
                     (SELECT nama FROM list_dokter where pid=doctor_id) as nama_dokter
                   FROM
                     perjanjian a,department b
                   WHERE
                     a.did=b.did AND '$tgl' <= date(tgl_janji) AND
                     doctor_id='{$doctor_id}'";

            $rs = $nav->Execute($sql, $base->kcfg['maxnum'], $base->kcfg['maxnum']);
            $links = $nav->getlinks("all", "on");
            $links_str = (is_array($links) && count($links) > 3) ? implode('&nbsp;&nbsp;', $links) : '';
            $tpl->assign('PREVNEXT',$links_str);

            if ($rs->EOF) {
                $tpl->assign('row','');
                $tpl->assign('MSG',''.$base->getLang('Tidak ada pasien').'...');
            } else {
                $tpl->assign('rowEmpty','');
            }

            while (!$rs->EOF) {
                $vno = $no + $num;
                $r = explode(' ', $rs->fields['tgl_janji']);
                $s = explode(':', $r[1]);
                $tpl->AssignDynamic('row', array(
                    'VNO'     => $vno,
                    'VRM'     => $this->get_medical_record_id($rs->fields['pid']),
                    'PID'     => $rs->fields['pid'],
                    'SID'     => MYSID,
                    'VTGL'    => $d->dbtstamp2string($rs->fields['tgl_janji']),
                    'VJAM'    => "{$s[0]}:{$s[1]}",
                    'VIMG'    => $this->get_sex_image($rs->fields['sex']),
                    'VALT'    => $this->get_sex($rs->fields['sex']),
                    'VPASIEN' => $rs->fields['nama'],
                    'VDEPT'   => $rs->fields['name_short']
                ));
                $tpl->parseConcatDynamic('row');
                $rs->moveNext();
                $no++;
            }
/*}}}*/
            break;
        case 'konsultasi':
            // DAFTAR PASIEN KONSULTASI./*{{{*/
            $sql = "SELECT
                      a.okid, a.from_doctor_id, a.konsul_date,
                      b.name_real, b.name_marga, b.sex, c.pid,
                      (SELECT
                          MAX(doctor_dept.did) FROM doctor_dept
                       LEFT JOIN
                          emp
                       ON
                          emp.empid = doctor_dept.empid
                       WHERE
                          emp.pid = a.from_doctor_id)
                      AS doctor_did,
                      (SELECT
                          nama
                       FROM
                          list_dokter_perawat e
                       WHERE
                          e.pid = a.from_doctor_id)
                      AS nama_dokter, d.ifirm_name
                    FROM order_konsul a, person b, regpatient c 
									LEFT JOIN insurance_firm d on (d.ifirm_id=c.ifirm_id)
                    WHERE
                      (a.to_doctor_id = $doctor_id) AND a.is_finished='f' AND
                      (a.regpid = c.regpid AND c.pid = b.pid)
						AND DATE(c.reg_date) BETWEEN DATE('".$stgl_reg."') AND DATE('".$etgl_reg."')					  
                    ORDER BY
                      a.konsul_date";

            $rs = $nav->Execute($sql, $base->kcfg['maxnum'], $base->kcfg['maxnum']);
            $links = $nav->getlinks("all", "on");
            $links_str = (is_array($links) && count($links) > 3) ? implode('&nbsp;&nbsp;', $links) : '';
            $tpl->assign('PREVNEXT',$links_str);

            if ($rs->EOF) {
                $tpl->assign('row','');
                $tpl->assign('MSG',''.$base->getLang('Tidak ada pasien').'...');
            } else {
                $tpl->assign('rowEmpty','');
            }

            while (!$rs->EOF) {
                $vno = $no + $num;
                // Get doctor department name.
                $sqlx = 'SELECT name_formal FROM department '.
                        "WHERE did={$rs->fields['doctor_did']}";
                $dept = $base->dbgetOne($sqlx);

                $tpl->AssignDynamic('row', array(
                    'VNO'     => $vno,
                    'VRM'     => $this->get_medical_record_id($rs->fields['pid']),
                    'VTGL'    => $d->dbtstamp2string($rs->fields['konsul_date']),
                    'VDOK'    => $rs->fields['nama_dokter'],
                    'OKID'    => $rs->fields['okid'],
                    'SID'     => MYSID,
                    'VIMG'    => $this->get_sex_image($rs->fields['sex']),
                    'VALT'    => $this->get_sex($rs->fields['sex']),
                    'VPASIEN' => $rs->fields['name_real'].$rs->fields['name_marga'],
					'VPEN'	=> ($rs->fields['ifirm_name']!='')?$rs->fields['ifirm_name']:'<center>-</center>',
                    'VDEPT'   => $dept
                ));

                $tpl->parseConcatDynamic('row');
                $rs->moveNext();
                $no++;
            }
/*}}}*/
            break;
        case 'mcu':
            // DAFTAR PASIEN MCU./*{{{*/
            /*
            $cex=$base->dbGetOne("SELECT COUNT(mcudid) FROM mcu_dokter WHERE doctor_id='{$doctor_id}' AND is_finished='f'");  
            if($cex <= 0) {
                //$tpl->defineDynamicBlock('mcu');
                //$tpl->assign('mcu', '');
            }
            */

            $sql="SELECT
                    a.regpid,c.module_name,a.tgl_periksa as tgl_periksa_old, d.reg_date as tgl_periksa,c.mmid, e.pid, f.ifirm_name
                 FROM
                    mcu_dokter a,mcu_paket_d b,mcu_module c, person e 
					, regpatient d LEFT JOIN insurance_firm f ON (f.ifirm_id=d.ifirm_id)
                 WHERE
                    a.mpdid=b.mpdid AND b.mmid=c.mmid AND
                    --a.is_finished='f' AND 
					a.doctor_id='{$doctor_id}' AND
                    a.regpid = d.regpid AND d.pid = e.pid
					AND DATE(d.reg_date) BETWEEN DATE('".$stgl_reg."') AND DATE('".$etgl_reg."')
                 ORDER BY
                    d.reg_date desc, d.pid ";

            $rs = $nav->Execute($sql, $base->kcfg['maxnum'], $base->kcfg['maxnum']);
            $links = $nav->getlinks("all", "on");
            $links_str = (is_array($links) && count($links) > 3) ? implode('&nbsp;&nbsp;', $links) : '';
            $tpl->assign('PREVNEXT',$links_str);

            if ($rs->EOF) {
                $tpl->assign('row','');
                $tpl->assign('MSG',''.$base->getLang('Tidak ada pasien').'...');
            } else {
                $tpl->assign('rowEmpty','');
            }

            while (!$rs->EOF) {
                $vno = $no + $num;
                $sql="SELECT a.pid,a.sex FROM person a,regpatient b WHERE a.pid=b.pid AND b.regpid='{$rs->fields['regpid']}'";
                $rs1=$base->dbquery($sql);
                $mpaid=$base->dbGetOne("SELECT mpaid FROM mcu_pasien WHERE regpid='{$rs->fields['regpid']}'");
      
                // SWITCH MODULE/*{{{*/
                switch($rs->fields['mmid']) {
                    case 1:
                        $von = "NewWindow('?mod=mcu1&cmd=mcu_fisik&mpaid={$mpaid}&jenis={$rs->fields['mmid']}&".MYSID."', 
                               'mcu_form{$i}', 970, 630, 'yes');";
                        break;
                    case 2:
                        $von = "NewWindow('?mod=mcu1&cmd=mcu_gigi&mpaid={$mpaid}&jenis={$rs->fields['mmid']}&".MYSID."', 
                               'mcu_form{$i}', 970, 630, 'yes');";
                        break;
                    case 3:
                        $von = "NewWindow('?mod=mcu1&cmd=mcu_mata&mpaid={$mpaid}&jenis={$rs->fields['mmid']}&".MYSID."', 
                               'mcu_form{$i}', 970, 630, 'yes');";
                        break;
                    case 4:
                        $von = "NewWindow('?mod=mcu1&cmd=mcu_tht&mpaid={$mpaid}&jenis={$rs->fields['mmid']}&".MYSID."', 
                               'mcu_form{$i}', 970, 630, 'yes');";
                        break;
                    case 5:
                        $von = "NewWindow('?mod=mcu1&cmd=mcu_kar&mpaid={$mpaid}&jenis={$rs->fields['mmid']}&".MYSID."', 
                               'mcu_form{$i}', 970, 630, 'yes');";
                        break;
                    case 6:
                        $von = "NewWindow('?mod=mcu1&cmd=mcu_neu&mpaid={$mpaid}&jenis={$rs->fields['mmid']}&".MYSID."', 
                               'mcu_form{$i}', 970, 630, 'yes');";
                        break;
                    case 7:
                        $von = "NewWindow('?mod=mcu1&cmd=mcu_bedah&mpaid={$mpaid}&jenis={$rs->fields['mmid']}&".MYSID."', 
                               'mcu_form{$i}', 970, 630, 'yes');";
                        break;
                    case 8:
                        $sql_lab="SELECT locid,finish_date FROM lab_order_chem WHERE regpid='{$rs->fields['regpid']}'";
                        $rs_lab=$base->dbquery($sql_lab);

                        if ($rs_lab->fields['finish_date'] == '') {
                            $von = "alert('".$base->getLang('Pemeriksaan Laboratorium Belum Selesai')."');";
                        } else {
                            $von="NewWindow('?mod=laboratorium_list_order_search_detail&locid=".$rs_lab->fields['locid'].
                                 "&".MYSID."', 'lab_list_order_detail', screen.width-15, screen.height-70,'yes');";
                        }

                        break;
                    case 9:
                        $sql_rad="SELECT romid,tgl_selesai FROM radiologi_order_mst WHERE regpid='{$rs->fields['regpid']}' ";
                        $rs_rad=$base->dbquery($sql_rad);
                        if ($rs_rad->fields['tgl_selesai'] == '') {
                            $von="alert('".$base->getLang('Pemeriksaan Radiologi Belum Selesai')."');";
                        } else {
                            $von="NewWindow('?mod=radiologi_result&romid=".$rs_rad->fields['romid'].
                            "&".MYSID."', 'radiologi_result', screen.width-15, screen.height-100,'yes');";
                        }

                        break;
                    case 10:
                        $von = "NewWindow('?mod=mcu1&cmd=mcu_ekg&mpaid={$mpaid}&jenis={$rs->fields['mmid']}&".MYSID."', 
                               'mcu_form{$i}', 970, 630, 'yes');";
                        break;
                    case 11:
                        $von="NewWindow('?mod=mcu1&cmd=mcu_obs&mpaid={$mpaid}&jenis={$rs->fields['mmid']}&".MYSID."', 
                        'mcu_form{$i}', 970, 630, 'yes');";
                        break;
                }/*}}}*/

                $tpl->AssignDynamic('row', array(
                    'VNO'       => $vno,
                    'VTGL'      => $d->dbtstamp2string($rs->fields['tgl_periksa']),
                    'REGPID'    => $rs->fields['regpid'],
                    'VRM'       => $this->get_medical_record_id($rs->fields['pid']),
                    'VPASIEN'   => $this->_get_patient_name($base,$rs1->fields['pid']),
                    'VIMG'      => $this->get_sex_image($rs1->fields['sex']),
					'VPEN'		=> ($rs->fields['ifirm_name']!='')?$rs->fields['ifirm_name']:'<center>-</center>',
                    'VALT'      => $this->get_sex($rs1->fields['sex']),
                    'VMOD'      => $rs->fields['module_name'],
                    'VONCL'     => $von,
                    'SID'       => MYSID
                ));

                $rs->moveNext();
                $tpl->parseConcatDynamic('row');
                $no++;
            }
/*}}}*/
            break;
		case 'on_call':
			// MULAI DAFTAR PASIEN PANGGILAN  :) ............................ "TELEPON"
			$sql = "SELECT
									 a.pid, a.name_real, a.name_marga, a.date_birth,
									 a.birth_place, a.sex, a.addr_str, b.doctor_id,b.ifirm_id,
									 b.current_dept_nr, b.reg_date, b.regpid, c.name_formal,b.urutan,b.is_done
								   FROM
									 person a, regpatient b, department c
								   WHERE
									 a.pid = b.pid AND b.current_dept_nr = c.did AND
									 b.current_dept_nr != '{$dept_inap}' AND
									 b.is_discharged = 'f' AND is_perjanjian = 'f' AND 
									 b.doctor_id='{$doctor_id}' AND
									 b.urutan = 0 
					 ";
			$sql .= " AND date(b.reg_date)='".$tgl_key."'";
			$rs = $base->dbQuery($sql);
			$rs = $nav->Execute($sql, $base->kcfg['maxnum'], $base->kcfg['maxnum']);
			$links = $nav->getlinks("all", "on");
			$links_str = (is_array($links) && count($links) > 3) ? implode('&nbsp;&nbsp;', $links) : '';
			$tpl->assign('PREVNEXT',$links_str);

			if ($rs->EOF) {				
				$tpl->assign('row','');
				$tpl->assign('MSG',''.$base->getLang('Tidak ada pasien').'...');
				$tpl->assign('tr_none','none');				
			} else {				
				$tpl->assign('rowEmpty','');
				$tpl->assign('tr_none','');				
			}
			
			while(!$rs->EOF) {
				$vno = $no + $num;	
                $tpl->AssignDynamic('row', array(
                    'VNO'     => $vno,
                    'PID'     => $rs->fields['pid'],
                    'VRM'     => $this->get_medical_record_id($rs->fields['pid']),
                    'REGPID'  => $rs->fields['regpid'],
                    'SID'     => MYSID,
                    'VTGL'    => $d->dbtstamp2string($rs->fields['reg_date']),
                    'VJAM'    => $vjam,
                    'VIMG'    => $this->get_sex_image($rs->fields['sex']),
                    'VALT'    => $this->get_sex($rs->fields['sex']),
                    'VPASIEN' => $rs->fields['name_real'].' '.$rs->fields['name_marga'],
					'VPEN'	  => $ifirm_id2,
                    'VDEPT'   => $rs->fields['name_formal'],
					'urutan'	=>	$rs->fields['urutan'],
					'doctor_id'	=>	$doctor_id,					
                ));
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
			// TAMAT DAFTAR PASIEN PANGGILAN  :) ............................ "TELEPON"
			break;
		case 'konsul_dokter': // Khusus Tab Dokter Konsul Ranap
            $sql = "SELECT a.kdid, b.pid, c.name_real, c.name_marga, c.date_birth, c.birth_place, c.sex, c.addr_str, a.doctor_id,
					    b.current_dept_nr, b.reg_date, b.regpid, get_department_name(b.current_dept_nr) AS name_formal,
					    e.ifirm_name, d.hcid, b.current_bed_nr, 't' AS konsul_dokter
					FROM konsul_dokter a
					INNER JOIN regpatient b ON b.regpid = a.regpid
					INNER JOIN person c ON c.pid = b.pid
					INNER JOIN vhotel_allbed d ON d.hbid = b.current_bed_nr
					LEFT JOIN insurance_firm e ON b.ifirm_id = e.ifirm_id
					WHERE b.is_discharged = 'f' AND b.is_perjanjian = 'f' AND b.doctor_id = $doctor_id
					    AND DATE(a.konsul_date) BETWEEN DATE('$stgl_reg') AND DATE('$etgl_reg')
					ORDER BY a.konsul_date";

            $rs = $nav->Execute($sql, $base->kcfg['maxnum'], $base->kcfg['maxnum']);
            $links = $nav->getlinks("all", "on");
            $links_str = (is_array($links) && count($links) > 3) ? implode('&nbsp;&nbsp;', $links) : '';
            $tpl->assign('PREVNEXT',$links_str);

            if ($rs->EOF) {
                $tpl->assign('row', '');
                $tpl->assign('MSG', ''.$base->getLang('Tidak ada pasien').'...');
            } else
                $tpl->assign('rowEmpty', '');

            while (!$rs->EOF) {
				$regpid = $rs->fields['regpid'];
				$hbid_to = $rs->fields['current_bed_nr'];

				// =================== BEGIN RUANGAN =================== //
				$sj = "SELECT * FROM vregpatient WHERE regpid = ".$regpid;
				$rj = $base->dbQuery($sj);

				$kelas = $rj->fields['roomprefix'];
				$ruang = $rj->fields['room_prefix']." ".$rj->fields['room_nr'];
				$bed = $rj->fields['bed_prefix']." ".$rj->fields['bed_nr'];
				$vroom = $kelas.' / '.$ruang.' / '.$bed;
				// ================== END RUANGAN ====================== //

				// =================== BEGIN RUANGAN SEKARANG =================== //
				$sg = "SELECT A.bed_prefix, A.bed_nr, B.room_prefix, C.class_name, B.room_nr
						FROM hotel_bed A
						INNER JOIN hotel_room B ON A.hrid = B.hrid
						INNER JOIN hotel_class C ON B.hcid = C.hcid
						WHERE A.hbid = ".$hbid_to;
				$rg = $base->dbQuery($sg);

				$vroom_now = $rg->fields['class_name']. ' / ' .$rg->fields['room_prefix'].'  '.$rg->fields['room_nr']. ' / ' .$rg->fields['bed_nr'];
				// ================== END RUANGAN SEKARANG ====================== //

                $vno = $no + $num;
                $r = explode(' ', $rs->fields['reg_date']);
                $s = explode(':', $r[1]);

				$id = $rs->fields['hcid'];
                if ($id == "")
                	$id = 0;

				$sq = "SELECT A.roomprefix, A.class_name FROM hotel_class A WHERE A.hcid = ".$id;
				$rs2 = $base->dbQuery($sq);				
				
			    $tpl->AssignDynamic('row', array(
                    'VNO'     			=> $vno,
                    'VKDID'				=> $rs->fields['kdid'],
                    'PID'     			=> $rs->fields['pid'],
                    'VRM'     			=> $this->get_medical_record_id($rs->fields['pid']),
                    'REGPID'  			=> $rs->fields['regpid'],
                    'SID'     			=> MYSID,
                    'VTGL'    			=> $d->dbtstamp2string($rs->fields['reg_date']),
                    'VJAM'    			=> "{$s[0]}:{$s[1]}",
                    'VIMG'    			=> $this->get_sex_image($rs->fields['sex']),
                    'VALT'    			=> $this->get_sex($rs->fields['sex']),
                    'VPASIEN'			=> $rs->fields['name_real'].' '.$rs->fields['name_marga'],
                    'VDOKTER_KONSUL'	=> $this->_get_doctor_name($base, $rs->fields['doctor_id']),
					'VPEN'	  			=> ($rs->fields['ifirm_name'] != '') ? $rs->fields['ifirm_name'] : '<center>-</center>',
                    'VDEPT'   			=> $rs->fields['name_formal'],
					'VKELAS'  			=> $vroom_now,
                ));

                $tpl->parseConcatDynamic('row');
                $rs->moveNext();
                $no++;
            }
            break;
		default:
			// DAFTAR PASIEN RAWAT JALAN.						
				//echo $doctor_id." HUHUY ".$_SESSION['userdata']->pid;
			$sql = "
					SELECT * FROM (
							SELECT c.pid,b.regpid,(CASE WHEN c.pid=0 THEN b.nama_bebas ELSE  myconcats(c.name_real,myconcats(' (', myconcats(c.name_nick,')')))END) as name_real,c.name_nick
								   , d.ifirm_name, e.name_short,b.is_perjanjian
								   , a.is_done, c.sex, a.urutan, a.reg_date, a.dsid, a.doc_id, a.regseq
							FROM regpatient_sequence a
								 RIGHT JOIN regpatient b ON b.regpid=a.regpid AND a.is_perjanjian='f' AND b.is_discharged='f' 
								 LEFT JOIN person c ON c.pid=b.pid
								 LEFT JOIN insurance_firm d ON d.ifirm_id=b.ifirm_id
								 LEFT JOIN department e ON e.did=b.current_dept_nr
							UNION ALL
							SELECT c.pid,b.peid,(CASE WHEN b.pid=0 THEN b.nama ELSE myconcats(c.name_real,myconcats(' (', myconcats(c.name_nick,')'))) END) as name_real,c.name_nick
								   , '' as ifirm_name, 'Appointment' as name_short,'t' as is_perjanjian
								   , a.is_done, b.sex, a.urutan, a.reg_date, a.dsid, a.doc_id, a.regseq
							FROM regpatient_sequence a
								 RIGHT JOIN perjanjian b ON b.peid=a.regpid AND a.is_perjanjian='t'
								 LEFT JOIN person c ON c.pid=b.pid
								 LEFT JOIN department e ON e.did=b.did
							) x
					WHERE x.dsid=".$doctor_id." 
					AND DATE(x.reg_date) BETWEEN DATE('".$stgl_reg."') AND DATE('".$etgl_reg."')
					--AND DATE(x.reg_date) = '".$tgl_key."'
					ORDER BY x.urutan
					";
			#echo $sql;
			//$base -> db -> debug = true;
			$rs = $nav->Execute($sql, $base->kcfg['maxnum'], $base->kcfg['maxnum']);
            $links = $nav->getlinks("all", "on");
            $links_str = (is_array($links) && count($links) > 3) ? implode('&nbsp;&nbsp;', $links) : '';
            $tpl->assign('PREVNEXT',$links_str);
			
			$sqsd = "
					select a.dwbid, date_part('hour', a.date_work) as hour
								   , date_part('minute', a.date_work) as minute
								   , b.spare_time, b.start_hour, b.start_minute
								   , a.is_break 
							from doctor_work_begin a, doctor_schedule b
							where b.dsid=a.dsid and b.weekday=".date('w')." 
								  and date(a.date_work)=date(now())
								  and b.dsid=".$doctor_id."
					";
			$rsd = $base->dbQuery($sqsd);
			
            if ($rs->EOF) {				
                $tpl->assign('row','');
                $tpl->assign('MSG',''.$base->getLang('Tidak ada pasien').'...');
				$tpl->assign('tr_none','none');	
				$none_begin = 'none';					
            } else {				
                $tpl->assign('rowEmpty','');
				$tpl->assign('tr_none','');
				$none_begin = '';
            }	
			
			if($rsd->EOF) {
				$none_begin = '';
				if ($rs->EOF) $none_begin = 'none';	
			} else {
				if($rsd->fields['date_finish_work']==NULL)
				{
					 $none_begin = '';
					 $finish_work = $base->getLang('Selesai');
					 $is_finish = 't';
				}
				else $none_begin = 'none';			
			}		
			
			$doc_id = $base->dbGetOne('select pid from doctor_schedule where dsid='.$doctor_id);
			if($rsd->fields['is_break'] == 't') {
				$vis_break = 'f';
				$bbreak = 'Unbreak';
				$onclick = "window.location.replace('?mod=break_patient_queue&is_break=f&dsid=".$doctor_id."&doctor_id=".$doc_id."&".MYSID."');";			
			} else {
				$vis_break = 't';
				$bbreak = 'Break';	
				$onclick = "NewWindow('?mod=break_patient_estimate&is_break=t&dsid=".$doctor_id."&doctor_id=".$doc_id."&".MYSID."','break_estimate',180,120,'yes');return false;";
			}
			$none_break = ($rsd->EOF)?'none':'';
			$tpl->assign('ISTIRAHAT', "<input type=\"button\" name=\"Button\" value=\"".$bbreak."\" onclick=\"".$onclick."\" style=\"display:".$none_break."\" class=\"buttons\" />");
			
			// start : untuk menampilkan jam sebelum start dokter periksa pasien
			$sqds = "select b.spare_time, b.start_hour, b.start_minute from doctor_schedule b where b.dsid = " . $doctor_id;
			$rds = $base->dbQuery($sqds);
			// end : untuk menampilkan jam sebelum start dokter periksa pasien
			
			$vno = $vplasma = 1;
			$add_minute = 0;	
			//jika di setup jadwal dokter Lama Periksa per Pasien '0' maka default lama periksa pasien'a '10'
			$minute = ($rsd->fields['spare_time'] == '0') ? 10 : $rsd->fields['spare_time'] ;
			while (!$rs->EOF) 
			{	
				// masuk di plasma
				/*
				if(($vplasma <= $base->kcfg['plasma']) && ($rs->fields['is_done']=='f')) {
					$none_up = 'none';
					$plasma = 'plasma_doctor';
					if($rs->fields['name_short']=='Appointment') $plasma_plus = "plasma_doctor_appoinment";
					elseif($rs->fields['name_short']=='Consultation') $plasma_plus = "plasma_doctor_consultation";
					else  $plasma_plus = $plasma;
					$vplasma++;
				} else {
					if($vno < $base->kcfg['plasma']+2)
					$none_up = '';
					$plasma = '';
					if($rs->fields['name_short']=='Appointment') $plasma_plus = "plasma_doctor_appoinment";
					elseif($rs->fields['name_short']=='Consultation') $plasma_plus = "plasma_doctor_consultation";
					else  $plasma_plus = $plasma;
				}
				*/
				if($rs->fields['is_done']=='f') {
					if($vplasma <= $base->kcfg['plasma']) {
						$none_up = 'none';
						$plasma = 'plasma_doctor';
						if($rs->fields['name_short']=='Appointment') $plasma_plus = "plasma_doctor_appoinment";
						elseif($rs->fields['name_short']=='Consultation') $plasma_plus = "plasma_doctor_consultation";
						else  $plasma_plus = $plasma;						
					} else {						
						if($vplasma < $base->kcfg['plasma']+2) $none_up = 'none';
						else $none_up = '';
						$plasma = '';
						if($rs->fields['name_short']=='Appointment') $plasma_plus = "plasma_doctor_appoinment";
						elseif($rs->fields['name_short']=='Consultation') $plasma_plus = "plasma_doctor_consultation";
						else  $plasma_plus = $plasma;
					}
					
					// BEGIN HAEKAL 26 Nov '07 
					// karena ada kasus 
					// plasma, bila pasien yang di plasma antriannya tidak bisa dirubah secara sistem, 
					// bagaimana bila kasusnya ketiga pasien yang sudah masuk ke plasma ternyata tidak datang atau ada keperluan terlebih dahulu?	
					if($vplasma<2) {
						$none_up = 'none';
					} else {
						$none_up = '';
					}
					// END HAEKAL 26 Nov '07 
					
					$vplasma++;
				} else {
					$none_up = 'none';
				}
				
				// BEGIN HAEKAL 26 Nov '07 
				// karena ada kasus 
				// plasma, bila pasien yang di plasma antriannya tidak bisa dirubah secara sistem, 
				// bagaimana bila kasusnya ketiga pasien yang sudah masuk ke plasma ternyata tidak datang atau ada keperluan terlebih dahulu?							
				// END HAEKAL 26 Nov '07 
				
				$noresa = $base->dbGetone("SELECT no_reg FROM regpatient where regpid = '".$rs->fields['regpid']."'");

				// detail pasien linknya sesuai dengan tujuan masing2
				if($rs->fields['is_perjanjian']=='f') {
					$url_p = '?mod=patient_select&cmd=view_detail&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&' . MYSID;
					$url_p = 'index5.php#m/patient/patient_notes/?pid='.$rs->fields['pid'].'&regnum='.$noresa.'&regpid='.$rs->fields['regpid'].'&tab=tabSOAP';
					$konsul = '';
				} else {		
					$sqp = "select pid,dsid,did,doctor_id,nama, birth_place
								, date_part('day',date_birth) as hari
								, date_part('month',date_birth) as bulan, date_part('hour',tgl_janji) as jam
								, date_part('minutes',tgl_janji) as menit, date_part('year',tgl_janji) as thn
								, date_part('month',tgl_janji) as bln, date_part('day',tgl_janji) as hr
								, date_part('year',date_birth) as tahun, alamat, sex, telp, telp_kantor, peid, hcid, hrid, hbid 
							from perjanjian where peid=".$rs->fields['regpid'];
					$rp = $base->dbQuery($sqp);
					
					$url_p = '?mod=person_add&name_real='.$rp->fields['nama'].'&birth_place='.$rp->fields['birth_place'].'&bdate='.$rp->fields['hari'].'&bmonth='.$rp->fields['bulan'].'&byear='.$rp->fields['tahun'].'&addr_str='.$rp->fields['alamat'].'&sex='.$rp->fields['sex'].'&ph_nr='.$rp->fields['telp'].'&contact_phnr='.$rp->fields['telp_kantor'].'&peid='.$rp->fields['peid'].'&hcid='.$rp->fields['hcid'].'&hrid='.$rp->fields['hrid'].'&hbid='.$rp->fields['hbid'].'&' . MYSID;
					
					if($rp->fields['pid'] != '') {
						$url_p = '?mod=patient_admit&tipe=1&pid='.$rp->fields['pid'].'&dsid='.$rp->fields['dsid'].'&did='.$rp->fields['did'].'&doctor_id='.$rp->fields['doctor_id'].'&d='.$rp->fields['hr'].'&m='.$rp->fields['bln'].'&y='.$rp->fields['thn'].'&h='.$rp->fields['jam'].'&i='.$rp->fields['menit'].'&peid='.$rp->fields['peid'].'&hcid='.$rp->fields['hcid'].'&hrid='.$rp->fields['hrid'].'&hbid='.$rp->fields['hbid'].'&' . MYSID; 					
					}
					$konsul = '';
				} 
								
				if($rsd->EOF) {
					$none_soap = 'none';
					// jam pasien periksa
					$next_time = mktime($rds->fields['start_hour'],$rds->fields['start_minute']+$add_minute,0,$m,$day,$y);
					$vjam = date('H:i',$next_time);			
					//$add_minute += $rds->fields['spare_time'];
					$add_minute += $minute;
				} else {					
					$none_soap = '';
					if($rs->fields['name_short']=='Appointment') $none_soap = "none";
					// jam pasien periksa
					$vjam = explode(' ', $rs->fields['reg_date']);
					$vjam = explode(':', $vjam[1]);
					$vjam = $vjam[0].':'.$vjam[1];
				}				
					
				$s_count = $base->dbGetOne("SELECT max(urutan) FROM regpatient_sequence WHERE (is_done = 'f' OR is_done IS NULL) AND dsid = ".$rs->fields['dsid']." AND date(reg_date) = date('".$rs->fields['reg_date']."')");
				//echo $s_count;
				
				//echo "SELECT regseq FROM regpatient_sequence WHERE (is_done = 'f' OR is_done IS NULL) AND dsid = ".$doctor_id." AND date(reg_date) = '".$date_praktek."' AND regpid = ".$regpid." ";
				$antawal = "";
				for($y=1;$y<=$s_count;$y++){
					$regpid_lain[$y] = $base->dbGetOne("SELECT regpid from regpatient_sequence WHERE urutan = ".$y." AND (is_done = 'f' OR is_done IS NULL) AND dsid = ".$rs->fields['dsid']." AND date(reg_date) = '".$rs->fields['reg_date']."' order by modify_time asc limit 1 ");
					//echo $regpid_lain[$y]."&nbsp;&nbsp;&nbsp;";
					//echo "<pre>SELECT regpid FROM regpatient_sequence WHERE (is_done = 'f' OR is_done IS NULL) AND dsid = ".$doctor_id." AND date(reg_date) = '".$date_praktek."' AND urutan = ".$x."</pre>";
					if($regpid_lain[$y] != ""){
						$antawal .= $regpid_lain[$y].",";
					}
				}
				$tpl->AssignDynamic('row', array(
					'antawal' => $antawal,
                    'VNO'     => $vno, //
                    'PID'     => $rs->fields['pid'], //
                    'VRM'     => ($rs->fields['pid']=='')?'-':$this->get_medical_record_id($rs->fields['pid']), //
                    'REGPID'  => $rs->fields['regpid'], //
                    'SID'     => MYSID, //
                    'VTGL'    => $d->dbtstamp2string($rs->fields['reg_date']),
                    'VJAM'    => $vjam,
                    'VIMG'    => $this->get_sex_image($rs->fields['sex']), //
                    'VALT'    => $this->get_sex($rs->fields['sex']), //
                    'VPASIEN' => $rs->fields['name_real'], //
					'URL_P'		=> $url_p, //
					'VPEN'	  => $rs->fields['ifirm_name'], //
                    'VDEPT'   => $rs->fields['name_short'], //
					'urutan'	=>	$rs->fields['urutan'],
					'is_done'	=> 	$rs->fields['is_done'], //
					'DSID'	=>	$doctor_id,
					'doctor_id'	=>	$doctor_id,
					'plasma'	=>	$plasma, //
					'plasma_plus'	=>	$plasma_plus, //
					'none_up'	=>	$none_up, //
					'none_soap'	=>	$none_soap, //
					'bnext_none'=>	($doctor_id!='')?'':'none',
					'tipe'		=>	$rs->fields['tipe'],
					'no'		=>	$rs->fields['urutan'],					
					'vid'		=>	$rs->fields['regseq'],
					'vtgl'		=>	$rs->fields['reg_date'],
					'tipe_2'		=>	$tipe_2,
					'no_2'		=>	$no_2,					
					'vid_2'		=>	$vid_2,
					'vtgl_2'		=>	$vtgl_2,
					'KONSUL'	=>	$konsul, //
					'is_break'	=> 	$is_break, //
					'vis_break'	=> 	$vis_break, //
					'break'		=>	$base->getLang($bbreak), //
					//'dsid'		=>	$vdsid,
                ));
				
				$tipe_2 = $rs->fields['tipe'];
				$vid_2 = $rs->fields['regseq'];
				$vtgl_2 = $rs->fields['reg_date'];
				$no_2 = $rs->fields['urutan'];
				
				$vno++;
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
			
			break;			
    }

		$tpl->assign(array(
			'Tipe Kunjungan'=>$base->getlang('Tipe Kunjungan'),
			'All Pasien'=>$base->getLang('All Patients'),
			'Pasien_ICD'=>$base->getLang('Pasien IGD'),
			'DAFTAR_PASIEN_IGD'=>$base->getLang('Daftar Pasien IGD'),
			'DAFTAR_ALL_PASIEN'=>$base->getLang('Daftar Semua Pasien'),
			'Pasien_Rawat_Jalan'=>$base->getLang('Pasien Rawat Jalan'),
			'Pasien_Rawat_Inap'=>$base->getLang('Pasien Rawat Inap'),
			'Pasien_Perjanjian'=>$base->getLang('Pasien Perjanjian'),
			'Pasien_Konsultasi'=>$base->getLang('Pasien Konsultasi'),
			'Pasien_MCU'=>$base->getlang('Pasien MCU'),
			'Pasien_Telepon'=>$base->getlang('Dokter On Call'),
			'DAFTAR_PASIEN_RAWAT_JALAN'=>$base->getlang('Daftar Pasien Rawat Jalan'),
			'DAFTAR_PASIEN_RAWAT_INAP'=>$base->getlang('Daftar Pasien Rawat Inap'),
			'DAFTAR_PASIEN_ON_CALL'=>$base->getlang('Daftar Pasien Oncall'),
			'DAFTAR_PASIEN_KONSUL'=>$base->getlang('Daftar Pasien Dokter Konsul'),
			'd'	=> $this->get_var('d', date('d')),
			'm'	=> $this->get_var('m', date('m')),
			'y'	=> $this->get_var('y', date('Y')),
			'No'=>$base->getlang('No'),
			'Tanggal_Registrasi'=>$base->getlang('Tanggal Registrasi'),
			'Tanggal'=>$base->getlang('Tanggal'),
			'Jam'=>$base->getlang('Jam'),
			'No.RM'=>$base->getlang('No.Rm'),
			'Nama_Pasien'=>$base->getlang('Nama Pasien'),
			'Penjamin'=>$base->getlang('Penjamin'),
			'Departemen'=>$base->getlang('Departemen'),
			'SOAP'=>$base->getlang('SOAP'),
			'Pilih_Dokter'=>$base->getlang('Pilih Dokter'),
			'DAFTAR_PASIEN_PERJANJIAN'=>$base->getlang('Daftar Pasien Perjanjian'),
			'DAFTAR_PASIEN_KONSULTASI'=>$base->getlang('Daftar Pasien Konsultasi'),
			'DOKTER_KONSUL'=>$base->getlang('Dokter Konsul'),
			'Nama_Dokter'=>$base->getlang('Nama Dokter'),
			'DAFTAR_PASIEN_MEDICAL_CHECK_UP'=>$base->getlang('Daftar pasien MCU'),
			'Module'=>$base->getlang('Module'),
			'Fungsi'	=> $base->getLang('Fungsi'),
			'next'	=>	$base->getLang('Next'),
			'regpid'	=>	$next,
			'doctor_id'	=>	$doctor_id,			
			'break_none'	=>	($break!='')?'none':'',		
			'Catatan Perkembangan'=>$base->getLang('Catatan Perkembangan'),	
			'Search'		=>	$base->getLang('Cari'),	
			'Begin'   => ($finish_work!='')?$base->getLang('Selesai'):$base->getLang('Mulai'), 
			'none_begin'	=>	$none_begin,
			'none_next'		=>	($none_next!='')?'none':'',	
			'dsid'			=>	$vdsid,// TEST RABU SORE
			'is_finish'  => $is_finish,
			//'REFRESH'		=>	'<META http-equiv="refresh" content="30;URL='.$base->kcfg['url'].'index.php?mod=doctor_list_pasien&tipe=jalan&doctor_id='.$doctor_id.'&d='.$this->get_var('d').'&m='.$this->get_var('m').'&y='.$this->get_var('y').'&'.MYSID.'">',
			'Plasma'		=>	$base->getLang('Plasma'),
			'Perjanjian'	=>	$base->getLang('Perjanjian'),
			'Konsul'		=>	$base->getLang('Konsultasi'),
			'doc_id'		=>	$doctor_id,
			'day'			=>	$day,
			'month'			=>	$month,
			'year'			=>	$year,
			'Kelas'			=> $base->getLang('Paviliun/Bangsal'),			
			'Jadwal'		=> $base->getLang('Jadwal'),
			'CBDSID'		=> $cbdsid,
			'none'			=> $none,
			'VSCARI_TANGGAL'=> $stgl_reg,
			'VECARI_TANGGAL'=> $etgl_reg,
			'SCARI_TANGGAL'	=> $base->getLang('Tanggal'),
			'ECARI_TANGGAL'	=> $base->getLang('s/d'),
			'CARI'			=> $base->getLang('Cari'),
			));
	
    $this->tpl = $tpl;
  }/*}}}*/  
	
  function sub_doctor_list_pasien_old($base)/*{{{*/
  {
    $d   = new dateparse;    
	//if ($_SESSION['userdata'] == 1) $base->db->debug = true;
    $day = $this->get_var('d');
	if($day) $m=$this->get_var('m');
    if(!$day) $day=date("d");
    if($m) $y=$this->get_var('y');
    if(!$m) $m=date("m");
    if($y) $tgl_reg=$y.'-'.$m.'-'.$day;
    if(!$y) $y=date("Y");
	$tstamp  = mktime(date('G'),0,0,$m,$day,$y);
	$tgl_key = date('Y-m-d',$tstamp);
    $tipe 	 = $this->get_var('tipe', 'jalan');
    $num 	 = ($this->get_var('row',0) * $base->kcfg['maxnum']);
    $doctor_id = ($_SESSION['userdata']->is_admin=='t')?$this->get_var('doctor_id',-20000000):$_SESSION['userdata']->pid;
    /**
     * Updated interface to tabbed menu for filtering patient type.
     * @author Firman Wandayandi <firman@php.net>
     * @since 2004/11/02 14:14:13
     */
    $tpl_file = 'doctor_list_pasien_';
    switch (strtolower($tipe)) 
    {
		case 'icd':
			$tpl_file.= 'icd';
			break;
        case 'inap':
            $tpl_file .= 'rawat_inap';
            break;
        case 'perjanjian':
            $tpl_file .= 'perjanjian';
            break;
        case 'konsultasi':
            $tpl_file .= 'konsultasi';
            break;
        case 'mcu':
            $tpl_file .= 'mcu';
            break;
		case 'all_pasien':
			$tpl_file.='all_pasien';
			break;
		case 'on_call':
            $tpl_file .= 'on_call';
            break;
		case 'jalan_selesai':
            $tpl_file .= 'rawat_jalan_selesai';
            break;
        default:
            $tpl_file .= 'rawat_jalan';
            break;
    }
    $tpl_file .= '.html';
    $tpl = $base->_get_tpl($tpl_file);
    $tpl->defineDynamicBlock(array('row', 'rowEmpty'));
    $dept_inap = $base->dbgetOne("select did from department where dept_code='RI'");
	
	//tabing tipe erik
	$artab_tipe = array(
	"all_pasien" 	=> "?mod=doctor_list_pasien&amp;tipe=all_pasien&amp;doctor_id={DOCTOR_ID}&amp;d={d}&amp;m={m}&amp;y={y}&amp;{SID}",
	"jalan" 		=> "?mod=doctor_list_pasien&amp;tipe=jalan&amp;doctor_id={DOCTOR_ID}&amp;d={d}&amp;m={m}&amp;y={y}&amp;{SID}",
	//"jalan_selesai"	=> "?mod=doctor_list_pasien&amp;doctor_id={DOCTOR_ID}&amp;tipe=jalan_selesai&amp;d={d}&amp;m={m}&amp;y={y}&amp;{SID}",
	"inap" 			=> "?mod=doctor_list_pasien&amp;tipe=inap&amp;doctor_id={DOCTOR_ID}&amp;d={d}&amp;m={m}&amp;y={y}&amp;{SID}",
	"perjanjian" 	=> "?mod=doctor_list_pasien&amp;tipe=perjanjian&amp;doctor_id={DOCTOR_ID}&amp;d={d}&amp;m={m}&amp;y={y}&amp;{SID}",
	"mcu"			=> "?mod=doctor_list_pasien&amp;tipe=mcu&amp;doctor_id={DOCTOR_ID}&amp;d={d}&amp;m={m}&amp;y={y}&amp;{SID}",
	"on_call" 		=> "?mod=doctor_list_pasien&amp;tipe=on_call&amp;doctor_id={DOCTOR_ID}&amp;d={d}&amp;m={m}&amp;y={y}&amp;{SID}",
	"icd" 			=> "?mod=doctor_list_pasien&amp;tipe=icd&amp;doctor_id={DOCTOR_ID}&amp;d={d}&amp;m={m}&amp;y={y}&amp;{SID}",
	);
	$tab_tipe = '<ul class="tab">';
	foreach($artab_tipe as $judul => $link){
		if($tipe==$judul){ $cuurent = 'class="current"'; }else{ $cuurent = ''; }
		$tab_tipe .= '<li><a href="'.$link.'" '.$cuurent.' ><span>{'.$judul.'}</span></a></li>';
	}
	$tab_tipe .= '</ul>';
	$tpl->assign(array(
	'TAB_TIPE' => $tab_tipe,
	//judul tabnya
	'all_pasien' 	=> $base->getLang('Semua Pasien'),
	//'jalan'		 	=> $base->getLang('Pasien Perjanjian Rawat Jalan'),
	'jalan'		 	=> $base->getLang('Pasien Rawat Jalan'),
	//'jalan_selesai'	=> $base->getLang('Pasien Rawat Jalan'),
	'inap'		 	=> $base->getLang('Pasien Rawat Inap'),
	'perjanjian'	=> $base->getLang('Pasien Perjanjian'),
	'mcu'		 	=> $base->getLang('Pasien MCU'),
	'on_call'		=> $base->getLang('Dokter On Call'),
	'icd'		 	=> $base->getLang('Pasien IGD'),
	));
	
    
	if($_SESSION['userdata']->is_admin=='t' || $this->_is_perawat($base, $_SESSION['userdata']->pid) == 't')
    {
		$addsql	 = "";
		$def_doc = -20000000;
    }
    else
    {
		$addsql=" AND (a.pid={$_SESSION['userdata']->pid} OR a.pid IN ((SELECT DISTINCT dus.pid FROM doctor_unschedule dus WHERE dus.pid_change={$_SESSION['userdata']->pid})))";
		if($tipe=='jalan'){
			$def_doc = $base->dbGetOne("SELECT c.dsid
										FROM 	person a, emp b, doctor_schedule c, department d
										WHERE	a.pid=b.pid AND a.pid=c.pid AND c.did=d.did AND b.is_discharged='f'
											  AND c.weekday=".date('w')."{$addsql} 
										ORDER BY LOWER(a.name_real), c.start_hour 
										LIMIT 1");
			$def_doc = $_SESSION['userdata']->pid;
		}else{
			$def_doc = -20000000;
		}
    }
	
    if($tipe=='jalan'){
		$disabled="";
		$doctor_id = $this->get_var('doctor_id', $def_doc);	 			
		$sql = "SELECT 	myconcats(a.name_real, myconcats(' (', myconcats(c.start_hour::varchar
						, myconcats(':', myconcats((CASE WHEN c.start_minute = 0
						  THEN '00' ELSE c.start_minute::varchar END)
						,myconcats('-',myconcats(c.end_hour::varchar
						,myconcats(':', myconcats((CASE WHEN c.end_minute = 0
						  THEN '00' ELSE c.end_minute::varchar END), ')'))))))))) as name_real,c.dsid
				FROM 	person a, emp b, doctor_schedule c, department d
				WHERE	a.pid=b.pid AND a.pid=c.pid AND c.did=d.did AND b.is_discharged='f'
					  AND c.weekday=".date('w')."{$addsql} 
				ORDER BY LOWER(a.name_real), c.start_hour";

		$sql = "select a.name_real, a.pid 
						from person a, emp b 
									join (select distinct x.pid from doctor_schedule x where x.weekday=".date('w').") c on c.pid=b.pid
						where a.pid=b.pid and a.pid < 0 and a.is_doctor='t' and b.is_discharged<>'t' 
									{$addsql}
						order by upper(a.name_real)";
	
    }
	else if($this->get_var('tipe', 'icd')=='icd')
	{
		//yahya
		$doctor_id = $this->get_var('doctor_id');
		$disabled="";
		$sql_did = "select a.did from doctor_dept a, person b, emp c, department d where b.pid=c.pid and a.empid=c.empid and a.did=d.did and d.did=18 and b.pid='".$_SESSION['userdata']->pid."'";
		$dept_id = $base->dbgetOne($sql_did);
		$pid_dr = ($dept_id == 18) ? $_SESSION['userdata']->pid : -20000000;
		$sql = "SELECT nama,pid FROM list_dokter where pid IN($doctor_id,-104,".$pid_dr.") order by nama";
	}
	else
    {
      	//$disabled="disabled";
		//untuk perawat di izinkan saja.
		$disabled= ($this->_is_perawat($base, $_SESSION['userdata']->pid) == 't') ? "" : "disabled";
		$sql = "SELECT nama,pid FROM list_dokter order by nama";
    }
	
	$rs = $base->dbquery($sql);
	if($_SESSION['userdata']->is_admin=='t')      
		$tpl->assign('DOK',$rs->getMenu2('doctor_id',$doctor_id,true,false,0,'class="textbox" onChange="frm.submit();"'));
    else
		$tpl->assign('DOK',$rs->getMenu2('doctor_id',$doctor_id,false,false,0,'class="textbox" '.$disabled.' onChange="frm.submit();"'));
    
	$tgls .= "<select name=\"d\" >\r\n".dateparse::get_combo_option_date($day)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"m\" >\r\n".dateparse::get_combo_option_month_long($m)."</select>&nbsp;-&nbsp;\r\n";
    $tgls .= "<select name=\"y\" >\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";
	
    $tpl->assign(array(
	'TGL'			=> $tgls,
	'PATIENT_TYPE'  => $tipe,
	'DOCTOR_ID'     => $doctor_id,
	'SID'           => MYSID
    ));
	
    $nav = new TeraNavbar($base);
    $no = 1;
    $num = ((int) $this->Q['row']) * $base->kcfg['maxnum'];
    switch (strtolower($tipe)) {
	
		// ============== Begin ICD ===================== //
		case 'icd':
			$sql =
			"SELECT A.regpid,B.sex,A.reg_date,B.name_real,B.pid,
					C.ifirm_name 
			 FROM regpatient A
			 INNER JOIN person B ON A.pid=B.pid
			 LEFT JOIN  insurance_firm C ON (A.ifirm_id=C.ifirm_id)
			 WHERE TRUE AND A.current_dept_nr='18' 
			   AND A.doctor_id='{$doctor_id}'  
			   AND A.is_discharged='f'
			 ORDER BY B.name_real";					
			$rs = $nav->Execute($sql, $base->kcfg['maxnum'], $base->kcfg['maxnum']);
			$links = $nav->getlinks("all", "on");
			$links_str = (is_array($links) && count($links) > 3) ? implode('&nbsp;&nbsp;', $links) : '';
			$tpl->assign('PREVNEXT',$links_str);
			if ($rs->EOF) 
			{
				$tpl->assign('row','');
				$tpl->assign('MSG',''.$base->getLang('Tidak ada pasien').'...');
			} 
			else
			{
				$tpl->assign('rowEmpty','');
			}
			$no=1;
			while(!$rs->EOF)
			{
				$tpl->AssignDynamic('row', array(
				'VNO'     => $no,
				'VRM'     => $this->get_medical_record_id($rs->fields['pid']),
				'PID'	  => $rs->fields['pid'],
				'REGPID'  => $rs->fields['regpid'],
				'SID'     => MYSID,
				'VTGL'    => $d->dbtstamp2string($rs->fields['reg_date']),
				'VIMG'    => $this->get_sex_image($rs->fields['sex']),
				'VALT'    => $this->get_sex($rs->fields['sex']),
				'VPASIEN' => $rs->fields['name_real'],
				'VPEN'	  => (empty($rs->fields['ifirm_name']))?'-':$rs->fields['ifirm_name'],
				));
				$tpl->parseConcatDynamic('row');
				$no+=1;
				$rs->MoveNext();
			}
			break;
	
		// ============== Begin All Pasien ===================== //
		case 'all_pasien':
			$sql = 
			"
			-- Rawat Inap
			
			SELECT * FROM (
			SELECT a.pid as mrn,a.sex as jk,a.name_real as nama_pasien,
				   b.reg_date AS tanggal,'Rawat Inap' AS jenis
			   FROM  person a,department c,regpatient b
				LEFT JOIN insurance_firm d on (d.ifirm_id=b.ifirm_id), hotel_bed hb, hotel_room hr, hotel_class hc
             WHERE b.current_bed_nr = hb.hbid AND
				   hb.hrid = hr.hrid AND
				   hr.hcid = hc.hcid AND
				   a.pid=b.pid AND b.current_dept_nr=c.did  AND
				   b.current_dept_nr in (select did from department where dept_code='RI') AND
				   b.is_discharged='f' AND is_perjanjian='f' AND
				   b.doctor_id='$doctor_id'
			   --ORDER BY b.reg_date
			
			-- Konsultasi 
			   UNION ALL
			
			   SELECT
				  c.pid AS mrn,b.sex as jk,b.name_real AS nama_pasien,
				  a.konsul_date AS tanggal,'Konsultasi' AS jenis
			   FROM order_konsul a, person b, regpatient c
					LEFT JOIN insurance_firm d on (d.ifirm_id=c.ifirm_id)
						WHERE  (a.to_doctor_id = $doctor_id) AND a.is_finished='f' AND
							  (a.regpid = c.regpid AND c.pid = b.pid)					
								--ORDER BY a.konsul_date
						AND DATE(a.konsul_date)=DATE(now())
			 
			---- On Call
			 
				UNION ALL
					SELECT
						a.pid AS mrn,a.sex as jk, a.name_real AS nama_pasien,
						b.reg_date AS tanggal,'On Call' AS jenis
					FROM
						person a, regpatient b, department c
					WHERE a.pid = b.pid AND b.current_dept_nr = c.did AND
						 b.current_dept_nr != '{$dept_inap}' AND
						 b.is_discharged = 'f' AND is_perjanjian = 'f' AND 
						 b.doctor_id='$doctor_id' 
						 AND b.dsid is NULL
						 --AND b.urutan = 0
						AND DATE(b.reg_date)=DATE(now())
			
			 
			---- MCU
			
				 UNION ALL
			
			
					SELECT
						e.pid AS mrn,e.sex as jk,e.name_real AS nama_pasien,
						a.tgl_periksa AS tanggal,'MCU' AS jenis
							 FROM
								mcu_dokter a,mcu_paket_d b,mcu_module c,
								person e, regpatient d
							 LEFT JOIN insurance_firm f
								ON (f.ifirm_id=d.ifirm_id)
							 WHERE
								a.doctor_id='$doctor_id'
								AND a.mpdid=b.mpdid
								AND b.mmid=c.mmid
								--AND a.is_finished='f'
								AND a.regpid = d.regpid
								AND d.pid = e.pid
								AND DATE(a.tgl_periksa)=DATE(now())
			
			 
			 -- perjanjian
					UNION ALL
			
						  SELECT
							  a.pid as mrn,a.sex AS jk, a.nama AS nama_pasien,
							  a.tgl_janji AS tanggal,'Perjajian' AS jenis
						  FROM
							  perjanjian a,department b              
						  WHERE a.did=b.did AND doctor_id='$doctor_id' 
						   AND DATE(a.tgl_janji)=DATE(now())
			 
			-- rawat Jalan
					UNION ALL
			
						  SELECT
							  b.pid as mrn,b.sex AS jk, b.name_real AS nama_pasien,
							  a.reg_date AS tanggal,'Rawat Jalan' AS jenis
						  FROM
							  regpatient a,person b              
						  WHERE a.pid=b.pid AND a.is_inpatient='f' AND a.doctor_id='$doctor_id' AND a.is_discharged='f' AND a.dsid is not NULL
						  AND DATE(a.reg_date)=DATE(now())
			
			---- IGD
					UNION ALL
			
						SELECT B.pid AS mrn,B.sex AS jk,
							   B.name_real AS nama_pasien,
							   A.reg_date AS tanggal,
							   'IGD' AS jenis
					FROM regpatient A,person B
						WHERE A.pid=B.pid AND A.current_dept_nr='18' AND A.doctor_id='$doctor_id'
						AND DATE(A.reg_date)=DATE(now())
			
			) xx
			--WHERE DATE(xx.tanggal)=DATE(now())";
			$rs = $nav->Execute($sql, $base->kcfg['maxnum'], $base->kcfg['maxnum']);
            $links = $nav->getlinks("all", "on");
            $links_str = (is_array($links) && count($links) > 3) ? implode('&nbsp;&nbsp;', $links) : '';
            $tpl->assign('PREVNEXT',$links_str);
            if ($rs->EOF){
                $tpl->assign('row','');
                $tpl->assign('MSG',''.$base->getLang('Tidak ada pasien').'...');
            }else{
                $tpl->assign('rowEmpty','');
            }
            $no=1;
			while(!$rs->EOF)
			{
				$tpl->AssignDynamic('row', array(
				'VNO'     => $no,
				'VRM'     => $this->get_medical_record_id($rs->fields['mrn']),
				'PID'	  => $rs->fields['pid'],
				'REGPID'  => $rs->fields['regpid'],
				'SID'     => MYSID,
				'VTGL'    => $d->dbtstamp2string($rs->fields['tanggal']),
				'VIMG'    => $this->get_sex_image($rs->fields['jk']),
				'VALT'    => $this->get_sex($rs->fields['jk']),
				'VPASIEN' => $rs->fields['nama_pasien'],
				'VKUNJUNGAN'=>$rs->fields['jenis'],
                ));
				$tpl->parseConcatDynamic('row');
				$no+=1;
				$rs->MoveNext();
			}
			break;
        
		// ============== Begin Rawat Inap ===================== //
		case 'inap':
            $sql = 
			"SELECT a.pid,a.name_real,a.name_marga,
                    a.date_birth,a.birth_place,a.sex,
                    a.addr_str,
                    b.doctor_id,b.current_dept_nr,b.reg_date,b.regpid,
                    c.name_formal, d.ifirm_name,hc.hcid,b.current_bed_nr
             FROM person a,department c,regpatient b 
			 LEFT JOIN insurance_firm d on (d.ifirm_id=b.ifirm_id), hotel_bed hb, hotel_room hr, hotel_class hc
             WHERE b.current_bed_nr = hb.hbid AND
				   hb.hrid = hr.hrid AND
				   hr.hcid = hc.hcid AND
				   a.pid=b.pid AND b.current_dept_nr=c.did  AND
				   b.current_dept_nr='{$dept_inap}' AND
				   b.is_discharged='f' AND is_perjanjian='f' AND
				   b.doctor_id='{$doctor_id}'
             ORDER BY b.reg_date";
            $rs = $nav->Execute($sql, $base->kcfg['maxnum'], $base->kcfg['maxnum']);
            $links = $nav->getlinks("all", "on");
            $links_str = (is_array($links) && count($links) > 3) ? implode('&nbsp;&nbsp;', $links) : '';
            $tpl->assign('PREVNEXT',$links_str);
            if ($rs->EOF) {
                $tpl->assign('row','');
                $tpl->assign('MSG',''.$base->getLang('Tidak ada pasien').'...');
            }else{
                $tpl->assign('rowEmpty','');
            }

            while (!$rs->EOF) 
			{
				$regpid=$rs->fields['regpid'];
				$hbid_to=$rs->fields['current_bed_nr'];
				//BEGIN RUANGAN
				$sj="SELECT * FROM vregpatient WHERE regpid='$regpid'";
				$rj=$base->dbquery($sj);
				$kelas=$rj->fields['roomprefix'];
				$ruang=$rj->fields['room_prefix'] . " " . $rj->fields['room_nr'];
				$bed=$rj->fields['bed_prefix'] . " " . $rj->fields['bed_nr'];
				$vroom=$kelas . ' / ' . $ruang . ' / ' . $bed;
				//END RUANGAN
				//BEGIN RUANGAN SEKARANG
				$sg = "SELECT A.bed_prefix,A.bed_nr,B.room_prefix,C.class_name,B.room_nr 
					   FROM hotel_bed A 
					   INNER JOIN hotel_room B ON A.hrid=B.hrid
					   INNER JOIN hotel_class C ON B.hcid=C.hcid
					   WHERE A.hbid='$hbid_to'";
				$rg = $base->dbquery($sg);
				$vroom_now = $rg->fields['class_name'].' / '.$rg->fields['room_prefix'].'  '.$rg->fields['room_nr'].' / '.$rg->fields['bed_nr'];
				//END RUANGAN SEKARANG
                $vno = $no + $num;
                $r = explode(' ',$rs->fields['reg_date']);
                $s = explode(':',$r[1]);
				$id=$rs->fields['hcid'];
                if($id=="") $id = 0;
				$sq="SELECT A.roomprefix,A.class_name FROM hotel_class A WHERE A.hcid='$id'";
				$rs2=$base->dbquery($sq);
			    $tpl->AssignDynamic('row', array(
				'VNO'     => $vno,
				'PID'     => $rs->fields['pid'],
				'VRM'     => $this->get_medical_record_id($rs->fields['pid']),
				'REGPID'  => $rs->fields['regpid'],
				'SID'     => MYSID,
				'VTGL'    => $d->dbtstamp2string($rs->fields['reg_date']),
				'VJAM'    => "{$s[0]}:{$s[1]}",
				'VIMG'    => $this->get_sex_image($rs->fields['sex']),
				'VALT'    => $this->get_sex($rs->fields['sex']),
				'VPASIEN' => $rs->fields['name_real'].' '.$rs->fields['name_marga'],
				'VPEN'	  => ($rs->fields['ifirm_name']!='')?$rs->fields['ifirm_name']:'<center>-</center>',
				'VDEPT'   => $rs->fields['name_formal'],
				'VKELAS'  => $vroom_now,
                ));
                $tpl->parseConcatDynamic('row');
                $rs->moveNext();
                $no++;
            }/*}}}*/
            break;
			
		// ============== Begin Perjanjian ===================== //	
        case 'perjanjian':
            $tgl=date("Y-m-d");
            $sql = "SELECT
                     a.*, b.name_short,
                     (SELECT nama FROM list_dokter where pid=doctor_id) as nama_dokter
                   FROM
                     perjanjian a,department b
                   WHERE
                     a.did=b.did AND '$tgl' <= date(tgl_janji) AND
                     doctor_id='{$doctor_id}'";
            $rs = $nav->Execute($sql, $base->kcfg['maxnum'], $base->kcfg['maxnum']);
            $links = $nav->getlinks("all", "on");
            $links_str = (is_array($links) && count($links) > 3) ? implode('&nbsp;&nbsp;', $links) : '';
            $tpl->assign('PREVNEXT',$links_str);
            if($rs->EOF){
                $tpl->assign('row','');
                $tpl->assign('MSG',''.$base->getLang('Tidak ada pasien').'...');
            }else{
                $tpl->assign('rowEmpty','');
            }

            while (!$rs->EOF) {
                $vno = $no + $num;
                $r = explode(' ', $rs->fields['tgl_janji']);
                $s = explode(':', $r[1]);
                $tpl->AssignDynamic('row', array(
				'VNO'     => $vno,
				'VRM'     => $this->get_medical_record_id($rs->fields['pid']),
				'PID'     => $rs->fields['pid'],
				'SID'     => MYSID,
				'VTGL'    => $d->dbtstamp2string($rs->fields['tgl_janji']),
				'VJAM'    => "{$s[0]}:{$s[1]}",
				'VIMG'    => $this->get_sex_image($rs->fields['sex']),
				'VALT'    => $this->get_sex($rs->fields['sex']),
				'VPASIEN' => $rs->fields['nama'],
                'VDEPT'   => $rs->fields['name_short']
                ));
                $tpl->parseConcatDynamic('row');
                $rs->moveNext();
                $no++;
            }
            break;
			
		// ============== Begin Konsultasi ===================== //
        case 'konsultasi':
            $sql = "SELECT
                      a.okid, a.from_doctor_id, a.konsul_date,
                      b.name_real, b.name_marga, b.sex, c.pid,
                      (SELECT
                          MAX(doctor_dept.did) FROM doctor_dept
                       LEFT JOIN
                          emp
                       ON
                          emp.empid = doctor_dept.empid
                       WHERE
                          emp.pid = a.from_doctor_id)
                      AS doctor_did,
                      (SELECT
                          nama
                       FROM
                          list_dokter_perawat e
                       WHERE
                          e.pid = a.from_doctor_id)
                      AS nama_dokter, d.ifirm_name
                    FROM order_konsul a, person b, regpatient c 
									LEFT JOIN insurance_firm d on (d.ifirm_id=c.ifirm_id)
                    WHERE
                      (a.to_doctor_id = $doctor_id) AND a.is_finished='f' AND
                      (a.regpid = c.regpid AND c.pid = b.pid)					  
                    ORDER BY
                      a.konsul_date";

            $rs = $nav->Execute($sql, $base->kcfg['maxnum'], $base->kcfg['maxnum']);
            $links = $nav->getlinks("all", "on");
            $links_str = (is_array($links) && count($links) > 3) ? implode('&nbsp;&nbsp;', $links) : '';
            $tpl->assign('PREVNEXT',$links_str);
            if ($rs->EOF) {
                $tpl->assign('row','');
                $tpl->assign('MSG',''.$base->getLang('Tidak ada pasien').'...');
            } else {
                $tpl->assign('rowEmpty','');
            }
            while (!$rs->EOF) {
                $vno = $no + $num;
                $sqlx = 'SELECT name_formal FROM department '.
                        "WHERE did={$rs->fields['doctor_did']}";
                $dept = $base->dbgetOne($sqlx);
                $tpl->AssignDynamic('row', array(
				'VNO'     => $vno,
				'VRM'     => $this->get_medical_record_id($rs->fields['pid']),
				'VTGL'    => $d->dbtstamp2string($rs->fields['konsul_date']),
				'VDOK'    => $rs->fields['nama_dokter'],
				'OKID'    => $rs->fields['okid'],
				'SID'     => MYSID,
				'VIMG'    => $this->get_sex_image($rs->fields['sex']),
				'VALT'    => $this->get_sex($rs->fields['sex']),
				'VPASIEN' => $rs->fields['name_real'].$rs->fields['name_marga'],
				'VPEN'	  => ($rs->fields['ifirm_name']!='')?$rs->fields['ifirm_name']:'<center>-</center>',
				'VDEPT'   => $dept
                ));
                $tpl->parseConcatDynamic('row');
                $rs->moveNext();
                $no++;
            }
            break;
			
		// ============== Begin MCU ===================== //
        case 'mcu':
            $sql="SELECT
                    a.regpid,c.module_name,a.tgl_periksa as tgl_periksa_old, d.reg_date as tgl_periksa,c.mmid, e.pid, f.ifirm_name
                 FROM
                    mcu_dokter a,mcu_paket_d b,mcu_module c, person e 
					, regpatient d LEFT JOIN insurance_firm f ON (f.ifirm_id=d.ifirm_id)
                 WHERE
                    a.mpdid=b.mpdid AND b.mmid=c.mmid AND
                    --a.is_finished='f' AND 
					a.doctor_id='{$doctor_id}' AND
                    a.regpid = d.regpid AND d.pid = e.pid
                 ORDER BY
                    d.reg_date desc, d.pid ";
            $rs = $nav->Execute($sql, $base->kcfg['maxnum'], $base->kcfg['maxnum']);
            $links = $nav->getlinks("all", "on");
            $links_str = (is_array($links) && count($links) > 3) ? implode('&nbsp;&nbsp;', $links) : '';
            $tpl->assign('PREVNEXT',$links_str);
            if ($rs->EOF) {
                $tpl->assign('row','');
                $tpl->assign('MSG',''.$base->getLang('Tidak ada pasien').'...');
            } else {
                $tpl->assign('rowEmpty','');
            }

            while (!$rs->EOF) {
                $vno = $no + $num;
                $sql="SELECT a.pid,a.sex FROM person a,regpatient b WHERE a.pid=b.pid AND b.regpid='{$rs->fields['regpid']}'";
                $rs1=$base->dbquery($sql);
                $mpaid=$base->dbGetOne("SELECT mpaid FROM mcu_pasien WHERE regpid='{$rs->fields['regpid']}'");
                //SWITCH MODULE
                switch($rs->fields['mmid']) {
                    case 1:
                        $von = "NewWindow('?mod=mcu1&cmd=mcu_fisik&mpaid={$mpaid}&jenis={$rs->fields['mmid']}&".MYSID."', 
                               'mcu_form{$i}', 970, 630, 'yes');";
                        break;
                    case 2:
                        $von = "NewWindow('?mod=mcu1&cmd=mcu_gigi&mpaid={$mpaid}&jenis={$rs->fields['mmid']}&".MYSID."', 
                               'mcu_form{$i}', 970, 630, 'yes');";
                        break;
                    case 3:
                        $von = "NewWindow('?mod=mcu1&cmd=mcu_mata&mpaid={$mpaid}&jenis={$rs->fields['mmid']}&".MYSID."', 
                               'mcu_form{$i}', 970, 630, 'yes');";
                        break;
                    case 4:
                        $von = "NewWindow('?mod=mcu1&cmd=mcu_tht&mpaid={$mpaid}&jenis={$rs->fields['mmid']}&".MYSID."', 
                               'mcu_form{$i}', 970, 630, 'yes');";
                        break;
                    case 5:
                        $von = "NewWindow('?mod=mcu1&cmd=mcu_kar&mpaid={$mpaid}&jenis={$rs->fields['mmid']}&".MYSID."', 
                               'mcu_form{$i}', 970, 630, 'yes');";
                        break;
                    case 6:
                        $von = "NewWindow('?mod=mcu1&cmd=mcu_neu&mpaid={$mpaid}&jenis={$rs->fields['mmid']}&".MYSID."', 
                               'mcu_form{$i}', 970, 630, 'yes');";
                        break;
                    case 7:
                        $von = "NewWindow('?mod=mcu1&cmd=mcu_bedah&mpaid={$mpaid}&jenis={$rs->fields['mmid']}&".MYSID."', 
                               'mcu_form{$i}', 970, 630, 'yes');";
                        break;
                    case 8:
                        $sql_lab="SELECT locid,finish_date FROM lab_order_chem WHERE regpid='{$rs->fields['regpid']}'";
                        $rs_lab=$base->dbquery($sql_lab);

                        if ($rs_lab->fields['finish_date'] == '') {
                            $von = "alert('".$base->getLang('Pemeriksaan Laboratorium Belum Selesai')."');";
                        } else {
                            $von="NewWindow('?mod=laboratorium_list_order_search_detail&locid=".$rs_lab->fields['locid'].
                                 "&".MYSID."', 'lab_list_order_detail', screen.width-15, screen.height-70,'yes');";
                        }

                        break;
                    case 9:
                        $sql_rad="SELECT romid,tgl_selesai FROM radiologi_order_mst WHERE regpid='{$rs->fields['regpid']}' ";
                        $rs_rad=$base->dbquery($sql_rad);
                        if ($rs_rad->fields['tgl_selesai'] == '') {
                            $von="alert('".$base->getLang('Pemeriksaan Radiologi Belum Selesai')."');";
                        } else {
                            $von="NewWindow('?mod=radiologi_result&romid=".$rs_rad->fields['romid'].
                            "&".MYSID."', 'radiologi_result', screen.width-15, screen.height-100,'yes');";
                        }
                        break;
                    case 10:
                        $von = "NewWindow('?mod=mcu1&cmd=mcu_ekg&mpaid={$mpaid}&jenis={$rs->fields['mmid']}&".MYSID."', 
                               'mcu_form{$i}', 970, 630, 'yes');";
                        break;
                    case 11:
                        $von="NewWindow('?mod=mcu1&cmd=mcu_obs&mpaid={$mpaid}&jenis={$rs->fields['mmid']}&".MYSID."', 
                        'mcu_form{$i}', 970, 630, 'yes');";
                        break;
                }
                $tpl->AssignDynamic('row', array(
				'VNO'       => $vno,
				'VTGL'      => $d->dbtstamp2string($rs->fields['tgl_periksa']),
				'REGPID'    => $rs->fields['regpid'],
				'VRM'       => $this->get_medical_record_id($rs->fields['pid']),
				'VPASIEN'   => $this->_get_patient_name($base,$rs1->fields['pid']),
				'VIMG'      => $this->get_sex_image($rs1->fields['sex']),
				'VPEN'		=> ($rs->fields['ifirm_name']!='')?$rs->fields['ifirm_name']:'<center>-</center>',
				'VALT'      => $this->get_sex($rs1->fields['sex']),
				'VMOD'      => $rs->fields['module_name'],
				'VONCL'     => $von,
				'SID'       => MYSID
                ));
                $rs->moveNext();
                $tpl->parseConcatDynamic('row');
                $no++;
            }
            break;
			
		// ============== Begin Pasien On Call ===================== //
		case 'on_call':
			$sql = "SELECT a.pid, a.name_real, a.name_marga, a.date_birth,
						 a.birth_place, a.sex, a.addr_str, b.doctor_id,b.ifirm_id,
						 b.current_dept_nr, b.reg_date, b.regpid, c.name_formal,b.urutan,b.is_done
					FROM person a, regpatient b, department c
					WHERE a.pid = b.pid AND b.current_dept_nr = c.did AND
						 b.current_dept_nr != '{$dept_inap}' AND
						 b.is_discharged = 'f' AND is_perjanjian = 'f' AND 
						 b.doctor_id='{$doctor_id}' 
						 AND b.dsid is NULL
						 --AND b.urutan = 0
						 AND date(b.reg_date)='".$tgl_key."'";
			$rs = $base->dbQuery($sql);
			$rs = $nav->Execute($sql, $base->kcfg['maxnum'], $base->kcfg['maxnum']);
			$links = $nav->getlinks("all", "on");
			$links_str = (is_array($links) && count($links) > 3) ? implode('&nbsp;&nbsp;', $links) : '';
			$tpl->assign('PREVNEXT',$links_str);
			if ($rs->EOF) {				
				$tpl->assign('row','');
				$tpl->assign('MSG',''.$base->getLang('Tidak ada pasien').'...');
				$tpl->assign('tr_none','none');				
			} else {				
				$tpl->assign('rowEmpty','');
				$tpl->assign('tr_none','');				
			}
			while(!$rs->EOF) {
				$vno = $no + $num;	
                $tpl->AssignDynamic('row', array(
				'VNO'     => $vno,
				'PID'     => $rs->fields['pid'],
				'VRM'     => $this->get_medical_record_id($rs->fields['pid']),
				'REGPID'  => $rs->fields['regpid'],
				'SID'     => MYSID,
				'VTGL'    => $d->dbtstamp2string($rs->fields['reg_date']),
				'VJAM'    => $vjam,
				'VIMG'    => $this->get_sex_image($rs->fields['sex']),
				'VALT'    => $this->get_sex($rs->fields['sex']),
				'VPASIEN' => $rs->fields['name_real'].' '.$rs->fields['name_marga'],
				'VPEN'	  => $ifirm_id2,
				'VDEPT'   => $rs->fields['name_formal'],
				'urutan'	=>	$rs->fields['urutan'],
				'doctor_id'	=>	$doctor_id,
				'urlnya'	=> '?mod=patient_select&cmd=view_detail&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&'.MYSID,
                ));
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
			break;
		
		// ============== Begin Pasien Selesai Rawat Jalan ===================== //	
		case 'jalan_selesai':
			if ($doctor_id) $addsqlsel = " AND a.real_doctor_id = ".$doctor_id;
			/*$sql = "SELECT a.bpid, a.regpid, c.no_reg, myconcats(d.name_real,d.name_marga) as nama, d.pid, date(a.reg_date) as msk,
						   date(a.discharge_date) as krl, e.hdrname, trim(a.description) as description, sum(a.numcount) as numcount,
						   sum(a.discount) as discount, sum(a.amount) as amount,
						   --((a.amount+a.potongan)/a.numcount) as amountperunit,
						   sum(a.potongan) as potongan, a.bill_type, a.bphid, a.ifirm_id, c.is_inpatient, a.title_bill,a.bill_type,
					  	  (SELECT DISTINCT x.bpid FROM bill_patient_payment x WHERE x.bpid=a.bpid) AS bpayid,
						  d.name_real, d.sex, x.ifirm_name, y.name_short, c.is_perjanjian 
					FROM v_doctor_unbilled_braw_2 a,person d,bill_patient_header e, regpatient c 
					LEFT JOIN insurance_firm x ON x.ifirm_id=c.ifirm_id
					LEFT JOIN department y ON y.did=c.current_dept_nr
					WHERE a.regpid=c.regpid
					  AND c.pid=d.pid
					  AND a.bphid=e.bphid
					  AND date(c.reg_date)='".$tgl_key."' AND a.real_doctor_id = ".$doctor_id."
					  AND e.bphid<>29
					GROUP BY  a.bpid, a.regpid, d.name_real, d.name_marga,d.pid,date(a.reg_date), date(a.discharge_date), e.hdrname,trim(a.description), 
							  a.numcount, a.discount, a.amount,a.potongan, a.bill_type,a.ifirm_id,c.is_inpatient,a.bphid,a.title_bill,c.no_reg,
							  d.name_real, d.sex, x.ifirm_name, y.name_short, c.is_perjanjian
					ORDER BY a.regpid";*/
			if(!$doctor_id){ $doctor_id = '-9999999999999999'; }
			$sql = "SELECT a.regpid, c.no_reg, myconcats(d.name_real,d.name_marga) as nama, d.pid, date(a.reg_date) as msk,
						   date(a.discharge_date) as krl, a.ifirm_id, c.is_inpatient,
						  d.name_real, d.sex, x.ifirm_name, y.name_short, c.is_perjanjian 
					FROM v_doctor_unbilled_braw_3 a,person d,bill_patient_header e, regpatient c 
					LEFT JOIN insurance_firm x ON x.ifirm_id=c.ifirm_id
					LEFT JOIN department y ON y.did=c.current_dept_nr
					WHERE a.regpid=c.regpid 
					AND c.pid=d.pid
					  AND a.bphid=e.bphid
					 AND date(c.reg_date)='".$tgl_key."' AND c.doctor_id = ".$doctor_id."
					  AND e.bphid<>29
						AND c.is_inpatient ='f'
					GROUP BY a.regpid, d.name_real, d.name_marga,d.pid,date(a.reg_date), date(a.discharge_date), 
							  a.ifirm_id,c.is_inpatient,c.no_reg,
							  d.name_real, d.sex, x.ifirm_name, y.name_short, c.is_perjanjian
					ORDER BY a.regpid";	
			$rs = $base->dbQuery($sql);
			$rs = $nav->Execute($sql, $base->kcfg['maxnum'], $base->kcfg['maxnum']);
			$links = $nav->getlinks("all", "on");
			$links_str = (is_array($links) && count($links) > 3) ? implode('&nbsp;&nbsp;', $links) : '';
			$tpl->assign('PREVNEXT',$links_str);
			if ($rs->EOF) {				
				$tpl->assign('row','');
				$tpl->assign('MSG',''.$base->getLang('Tidak ada pasien').'...');
				$tpl->assign('tr_none','none');				
			} else {				
				$tpl->assign('rowEmpty','');
				$tpl->assign('tr_none','');				
			}
			$vnonya = 1;
			while(!$rs->EOF) {
				if($rs->fields['is_perjanjian']=='f') {
					$url_p = '?mod=patient_select&cmd=view_detail&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&' . MYSID;
					$konsul = '';
				} else {								
					$sqp = "select pid,dsid,did,doctor_id,nama, birth_place, date_part('day',date_birth) as hari
							, date_part('month',date_birth) as bulan, date_part('hour',tgl_janji) as jam, date_part('minutes',tgl_janji) as menit, date_part('year',tgl_janji) as thn, date_part('month',tgl_janji) as bln, date_part('day',tgl_janji) as hr
							, date_part('year',date_birth) as tahun, alamat, sex, telp, telp_kantor, peid, hcid, hrid, hbid 
							from perjanjian where peid=".$rs->fields['regpid'];
					$rp = $base->dbQuery($sqp);
					$url_p = '?mod=person_add&name_real='.$rp->fields['nama'].'&birth_place='.$rp->fields['birth_place'].'&bdate='.$rp->fields['hari'].'&bmonth='.$rp->fields['bulan'].'&byear='.$rp->fields['tahun'].'&addr_str='.$rp->fields['alamat'].'&sex='.$rp->fields['sex'].'&ph_nr='.$rp->fields['telp'].'&contact_phnr='.$rp->fields['telp_kantor'].'&peid='.$rp->fields['peid'].'&hcid='.$rp->fields['hcid'].'&hrid='.$rp->fields['hrid'].'&hbid='.$rp->fields['hbid'].'&' . MYSID;
					if($rp->fields['pid'] != '') {$url_p = '?mod=patient_admit&tipe=1&pid='.$rp->fields['pid'].'&dsid='.$rp->fields['dsid'].'&did='.$rp->fields['did'].'&doctor_id='.$rp->fields['doctor_id'].'&d='.$rp->fields['hr'].'&m='.$rp->fields['bln'].'&y='.$rp->fields['thn'].'&h='.$rp->fields['jam'].'&i='.$rp->fields['menit'].'&peid='.$rp->fields['peid'].'&hcid='.$rp->fields['hcid'].'&hrid='.$rp->fields['hrid'].'&hbid='.$rp->fields['hbid'].'&' . MYSID; 					
					}
					$konsul = '';
				} 
				$vno = $no + $num;	
                $tpl->AssignDynamic('row', array(
				'VNO'     => $vnonya,
				'PID'     => $rs->fields['pid'],
				'VRM'     => $this->get_medical_record_id($rs->fields['pid']),
				'REGPID'  => $rs->fields['regpid'],
				'SID'     => MYSID,
				'VTGL'    => $d->dbtstamp2string($rs->fields['reg_date']),
				'VJAM'    => $vjam,
				'VIMG'    => $this->get_sex_image($rs->fields['sex']),
				'VALT'    => $this->get_sex($rs->fields['sex']),
				'VPASIEN' => $rs->fields['name_real'],
				'VPEN'	  => $rs->fields['ifirm_name'],
				'VDEPT'   => $rs->fields['name_short'],
				'urutan'	=>	$rs->fields['urutan'],
				'doctor_id'	=>	$doctor_id,
				'URL_P'		=> $url_p,			
                ));
				$tpl->parseConcatDynamic('row');
				$vnonya++;
				$rs->moveNext();
			}
			break;
				
		// ============== Begin Pasien Rawat Jalan ===================== //	
		default:
			loadClass('modules.person.patient');
			$var = new patient($base);
			$var->toleransi_jadwal = 1;

			if(!$doctor_id){ $doctor_id = '-9999999999999999'; }

			# kedoya: karena pengen otomatis daftar pasiennya sesuai jadwal nya maka ada perubahan yaitu mencari dsid nya harus otomatis sesuai range waktunya;
			$sqc = "select count(dsid) from doctor_schedule where weekday=".date('w')." and pid = {$doctor_id}";
			#if($_SESSION['userdata']->pid == -63) echo $sqc;
			$csch = $base->dbGetOne($sqc);
			$pid_doc = $doctor_id;
			$sqcd = "select c.dsid, c.start_hour, c.end_hour
								from 	person a, emp b, doctor_schedule c
								where a.pid=b.pid AND a.pid=c.pid AND b.is_discharged='f'
											and c.weekday=".date('w')." and a.pid={$doctor_id}
											AND (((c.end_hour+".$var->toleransi_jadwal.") = ".date('H')." AND c.end_minute >= ".date('i').") OR (c.end_hour+".$var->toleransi_jadwal.") > ".date('H').")
								order by c.start_hour";
			$rcd = $base->dbQuery($sqcd);
			$doctor_id = $rcd->fields['dsid'];
			if($this->get_var('dsid')) $doctor_id = $this->get_var('dsid');
			if(!$doctor_id){ 
				$doctor_id = '-9999999999999999'; $none = 'none'; $cbdsid = ""; 
			} else { 
				$none = ''; 
				$sqldsid = "select myconcats(' (', myconcats(c.start_hour::varchar, myconcats(':', myconcats((case when c.start_minute = 0 then '00' else c.start_minute::varchar end), myconcats('-', myconcats(c.end_hour::varchar, myconcats(':', myconcats((case when c.end_minute = 0 then '00' else c.end_minute::varchar end), ')')))))))) as name_real,c.dsid from 	doctor_schedule c where	c.weekday=".date('w')." and c.pid={$pid_doc} order by c.start_hour"; 
				$rsdsid=$base->dbQuery($sqldsid); 
				$cbdsid = $rsdsid->getMenu2('dsid', $this->get_var('dsid', $doctor_id), true, false, 0, 'id="dsid" onChange="window.location.replace(\'?mod=doctor_list_pasien&tipe=jalan&doctor_id='.$pid_doc.'&dsid=\'+this.value+\'\');"'); 
			}

			$sql = "
					SELECT * FROM (
							SELECT c.pid,b.regpid,
								   (CASE WHEN c.pid=0 THEN b.nama_bebas ELSE myconcats(c.name_real,myconcats(' (', myconcats(c.name_nick,')'))) END) as name_real,
								   c.name_nick, d.ifirm_name, e.name_short,b.is_perjanjian
								   , a.is_done, c.sex, a.urutan, a.reg_date, a.dsid, a.doc_id, a.regseq
							FROM regpatient_sequence a
								 RIGHT JOIN regpatient b ON b.regpid=a.regpid AND a.is_perjanjian='f' AND b.is_discharged='f' 
								 LEFT JOIN person c ON c.pid=b.pid
								 LEFT JOIN insurance_firm d ON d.ifirm_id=b.ifirm_id
								 LEFT JOIN department e ON e.did=b.current_dept_nr
							UNION ALL
							SELECT c.pid,b.peid,(CASE WHEN b.pid IS NULL OR b.pid=0 THEN b.nama ELSE myconcats(c.name_real,myconcats(' (', myconcats(c.name_nick,')'))) END) as name_real,c.name_nick
								   , '' as ifirm_name, 'Appointment' as name_short,'t' as is_perjanjian
								   , a.is_done, b.sex, a.urutan, a.reg_date, a.dsid, a.doc_id, a.regseq
							FROM regpatient_sequence a
								 RIGHT JOIN perjanjian b ON b.peid=a.regpid AND a.is_perjanjian='t'
								 LEFT JOIN person c ON c.pid=b.pid
								 LEFT JOIN department e ON e.did=b.did
							) x
					WHERE x.dsid=".$doctor_id." 
					AND DATE(x.reg_date) = '".$tgl_key."'
					ORDER BY x.urutan";
					
			#if($_SESSION['userdata']->pid==2) echo "<pre>$sql</pre>";
			$rs = $nav->Execute($sql, $base->kcfg['maxnum'], $base->kcfg['maxnum']);
            $links = $nav->getlinks("all", "on");
            $links_str = (is_array($links) && count($links) > 3) ? implode('&nbsp;&nbsp;', $links) : '';
            $tpl->assign('PREVNEXT',$links_str);
			
			$sqsd = "select a.dwbid, date_part('hour', a.date_work) as hour
								   , date_part('minute', a.date_work) as minute
								   , b.spare_time, b.start_hour, b.start_minute
								   , a.is_break, a.date_finish_work
							from doctor_work_begin a, doctor_schedule b
							where b.dsid=a.dsid and b.weekday=".date('w')." 
								  and date(a.date_work)=date(now())
								  and b.dsid=".$doctor_id."
					";
			$rsd = $base->dbQuery($sqsd);
			if ($rs->EOF) {				
                $tpl->assign('row','');
                $tpl->assign('MSG',''.$base->getLang('Tidak ada pasien').'...');
				$tpl->assign('tr_none','none');	
				$none_begin = 'none';					
            }else{
                $tpl->assign('rowEmpty','');
				$tpl->assign('tr_none','');
				$none_begin = '';
            }	
			
			if($rsd->EOF) {
				$none_begin = '';
				if ($rs->EOF) $none_begin = 'none';	
			} else {
				if($rsd->fields['date_finish_work']==NULL)
				{
					 $none_begin = '';
					 $finish_work = $base->getLang('Selesai');
					 $is_finish = 't';
				}
				else $none_begin = 'none';			
			}		
			
			$doc_id = $base->dbGetOne('select pid from doctor_schedule where dsid='.$doctor_id);
			if($rsd->fields['is_break'] == 't') {
				$vis_break = 'f';
				$bbreak = 'Unbreak';
				$onclick = "window.location.replace('?mod=break_patient_queue&is_break=f&dsid=".$doctor_id."&doctor_id=".$doc_id."&".MYSID."');";			
			} else {
				$vis_break = 't';
				$bbreak = 'Break';	
				$onclick = "NewWindow('?mod=break_patient_estimate&is_break=t&dsid=".$doctor_id."&doctor_id=".$doc_id."&".MYSID."','break_estimate',180,120,'yes');return false;";
			}
			$none_break = ($rsd->EOF)?'none':'';
			$tpl->assign('ISTIRAHAT', "<input type=\"button\" name=\"Button\" value=\"".$bbreak."\" onclick=\"".$onclick."\" style=\"display:".$none_break."\" class=\"buttons\" />");
			
			// start : untuk menampilkan jam sebelum start dokter periksa pasien
			$sqds = "select b.spare_time, b.start_hour, b.start_minute from doctor_schedule b where b.dsid = " . $doctor_id;
			$rds = $base->dbQuery($sqds);
			// end : untuk menampilkan jam sebelum start dokter periksa pasien
			
			$vno = $vplasma = 1;
			$add_minute = 0;		
			while (!$rs->EOF) 
			{	
				// masuk di plasma
				/*
				if(($vplasma <= $base->kcfg['plasma']) && ($rs->fields['is_done']=='f')) {
					$none_up = 'none';
					$plasma = 'plasma_doctor';
					if($rs->fields['name_short']=='Appointment') $plasma_plus = "plasma_doctor_appoinment";
					elseif($rs->fields['name_short']=='Consultation') $plasma_plus = "plasma_doctor_consultation";
					else  $plasma_plus = $plasma;
					$vplasma++;
				} else {
					if($vno < $base->kcfg['plasma']+2)
					$none_up = '';
					$plasma = '';
					if($rs->fields['name_short']=='Appointment') $plasma_plus = "plasma_doctor_appoinment";
					elseif($rs->fields['name_short']=='Consultation') $plasma_plus = "plasma_doctor_consultation";
					else  $plasma_plus = $plasma;
				}
				*/
				if($rs->fields['is_done']=='f') {
					if($vplasma <= $base->kcfg['plasma']) {
						$none_up = 'none';
						$plasma = 'plasma_doctor';
						if($rs->fields['name_short']=='Appointment') $plasma_plus = "plasma_doctor_appoinment";
						elseif($rs->fields['name_short']=='Consultation') $plasma_plus = "plasma_doctor_consultation";
						else  $plasma_plus = $plasma;						
					} else {						
						if($vplasma < $base->kcfg['plasma']+2) $none_up = 'none';
						else $none_up = '';
						$plasma = '';
						if($rs->fields['name_short']=='Appointment') $plasma_plus = "plasma_doctor_appoinment";
						elseif($rs->fields['name_short']=='Consultation') $plasma_plus = "plasma_doctor_consultation";
						else  $plasma_plus = $plasma;
					}
					
					// BEGIN HAEKAL 26 Nov '07 
					// karena ada kasus 
					// plasma, bila pasien yang di plasma antriannya tidak bisa dirubah secara sistem, 
					// bagaimana bila kasusnya ketiga pasien yang sudah masuk ke plasma ternyata tidak datang atau ada keperluan terlebih dahulu?	
					if($vplasma<2) {
						$none_up = 'none';
					} else {
						$none_up = '';
					}
					// END HAEKAL 26 Nov '07 
					
					$vplasma++;
				} else {
					$none_up = 'none';
				}
				
				// BEGIN HAEKAL 26 Nov '07 
				// karena ada kasus 
				// plasma, bila pasien yang di plasma antriannya tidak bisa dirubah secara sistem, 
				// bagaimana bila kasusnya ketiga pasien yang sudah masuk ke plasma ternyata tidak datang atau ada keperluan terlebih dahulu?				
			
				// END HAEKAL 26 Nov '07 
				
				// detail pasien linknya sesuai dengan tujuan masing2
				if($rs->fields['is_perjanjian']=='f') {
					$url_p = '?mod=patient_select&cmd=view_detail&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&' . MYSID;
					$konsul = '';
				} else {								
					$sqp = "select pid,dsid,did,doctor_id,nama, birth_place, date_part('day',date_birth) as hari
							, date_part('month',date_birth) as bulan, date_part('hour',tgl_janji) as jam, date_part('minutes',tgl_janji) as menit, date_part('year',tgl_janji) as thn, date_part('month',tgl_janji) as bln, date_part('day',tgl_janji) as hr
							, date_part('year',date_birth) as tahun, alamat, sex, telp, telp_kantor, peid, hcid, hrid, hbid 
							from perjanjian where peid=".$rs->fields['regpid'];
					$rp = $base->dbQuery($sqp);
					$url_p = '?mod=person_add&name_real='.$rp->fields['nama'].'&birth_place='.$rp->fields['birth_place'].'&bdate='.$rp->fields['hari'].'&bmonth='.$rp->fields['bulan'].'&byear='.$rp->fields['tahun'].'&addr_str='.$rp->fields['alamat'].'&sex='.$rp->fields['sex'].'&ph_nr='.$rp->fields['telp'].'&contact_phnr='.$rp->fields['telp_kantor'].'&peid='.$rp->fields['peid'].'&hcid='.$rp->fields['hcid'].'&hrid='.$rp->fields['hrid'].'&hbid='.$rp->fields['hbid'].'&' . MYSID;
					if($rp->fields['pid'] != '') {$url_p = '?mod=patient_admit&tipe=1&pid='.$rp->fields['pid'].'&dsid='.$rp->fields['dsid'].'&did='.$rp->fields['did'].'&doctor_id='.$rp->fields['doctor_id'].'&d='.$rp->fields['hr'].'&m='.$rp->fields['bln'].'&y='.$rp->fields['thn'].'&h='.$rp->fields['jam'].'&i='.$rp->fields['menit'].'&peid='.$rp->fields['peid'].'&hcid='.$rp->fields['hcid'].'&hrid='.$rp->fields['hrid'].'&hbid='.$rp->fields['hbid'].'&' . MYSID; 					
					}
					$konsul = '';
				} 
				
				if($rsd->EOF) {
					$none_soap = 'none';
					// jam pasien periksa
					$next_time = mktime($rds->fields['start_hour'],$rds->fields['start_minute']+$add_minute,0,$m,$day,$y);
                  
					$vjam = date('H:i',$next_time);				
					$add_minute += $rds->fields['spare_time'];
				} else {					
					$none_soap = '';
					if($rs->fields['name_short']=='Appointment') $none_soap = "none";
					
                    // jam pasien periksa old
                    /*
					$vjam = explode(' ', $rs->fields['reg_date']);
					$vjam = explode(':', $vjam[1]);
					$vjam = $vjam[0].':'.$vjam[1]; 
                    */
                    //modif urutan jam 21/09/2010
                    $next_time = mktime($rsd->fields['hour'],$rsd->fields['minute']+$add_minute,0,$m,$day,$y);
					$vjam = date('H:i',$next_time);
                    $add_minute += $rds->fields['spare_time'];
                    
				}				
						
				$tpl->AssignDynamic('row', array(
				'VNO'     => $vno, //
				'PID'     => $rs->fields['pid'], //
				'VRM'     => ($rs->fields['pid']=='')?'-':$this->get_medical_record_id($rs->fields['pid']), //
				'REGPID'  => $rs->fields['regpid'], //
				'SID'     => MYSID, //
				'VTGL'    => $d->dbtstamp2string($rs->fields['reg_date']),
				'VJAM'    => $vjam,
				'VIMG'    => $this->get_sex_image($rs->fields['sex']), //
				'VALT'    => $this->get_sex($rs->fields['sex']), //
				'VPASIEN' => $rs->fields['name_real'], //
				'URL_P'		=> $url_p, //
				'VPEN'	  => $rs->fields['ifirm_name'], //
				'VDEPT'   => $rs->fields['name_short'], //
				'urutan'	=>	$rs->fields['urutan'],
				'doctor_id'	=>	$doctor_id,
				'plasma'	=>	$plasma, //
				'plasma_plus'	=>	$plasma_plus, //
				'none_up'	=>	$none_up, //
				'none_soap'	=>	$none_soap, //
				'bnext_none'=>	($doctor_id!='')?'':'none',
				'tipe'		=>	$rs->fields['tipe'],
				'no'		=>	$rs->fields['urutan'],					
				'vid'		=>	$rs->fields['regseq'],
				'vtgl'		=>	$rs->fields['reg_date'],
				'tipe_2'		=>	$tipe_2,
				'no_2'		=>	$no_2,					
				'vid_2'		=>	$vid_2,
				'vtgl_2'		=>	$vtgl_2,
				'KONSUL'	=>	$konsul, //
				'is_break'	=> 	$is_break, //
				'vis_break'	=> 	$vis_break, //
				'break'		=>	$base->getLang($bbreak), //
				//'dsid'		=>	$vdsid,
                ));
				
				$tipe_2 = $rs->fields['tipe'];
				$vid_2 = $rs->fields['regseq'];
				$vtgl_2 = $rs->fields['reg_date'];
				$no_2 = $rs->fields['urutan'];
				
				$vno++;
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}

			# change id
			$doctor_id = $pid_doc;
			if($this->get_var('dsid')) $vdsid = $this->get_var('dsid');
			else $vdsid = $rcd->fields['dsid'];
			
			break;			
    }

		$tpl->assign(array(
			'Tipe Kunjungan'=>$base->getlang('Tipe Kunjungan'),
			'All Pasien'=>$base->getLang('All Patients'),
			'Pasien_ICD'=>$base->getLang('Pasien IGD'),
			'DAFTAR_PASIEN_IGD'=>$base->getLang('Daftar Pasien IGD'),
			'DAFTAR_ALL_PASIEN'=>$base->getLang('Daftar Semua Pasien'),
			'Pasien_Rawat_Jalan'=>$base->getLang('Pasien Rawat Jalan'),
			'Pasien_Rawat_Inap'=>$base->getLang('Pasien Rawat Inap'),
			'Pasien_Perjanjian'=>$base->getLang('Pasien Perjanjian'),
			'Pasien_Konsultasi'=>$base->getLang('Pasien Konsultasi'),
			'Pasien_MCU'=>$base->getlang('Pasien MCU'),
			'Pasien_Telepon'=>$base->getlang('Dokter On Call'),
			'DAFTAR_PASIEN_RAWAT_JALAN'=>$base->getlang('Daftar Pasien Rawat Jalan'),
			'DAFTAR_PASIEN_RAWAT_INAP'=>$base->getlang('Daftar Pasien Rawat Inap'),
			'DAFTAR_PASIEN_ON_CALL'=>$base->getlang('Daftar Pasien Oncall'),
			'd'	=> $this->get_var('d', date('d')),
			'm'	=> $this->get_var('m', date('m')),
			'y'	=> $this->get_var('y', date('Y')),
			'No'=>$base->getlang('No'),
			'Tanggal_Registrasi'=>$base->getlang('Tanggal Registrasi'),
			'Tanggal'=>$base->getlang('Tanggal'),
			'Jam'=>$base->getlang('Jam'),
			'No.RM'=>$base->getlang('No.Rm'),
			'Nama_Pasien'=>$base->getlang('Nama Pasien'),
			'Penjamin'=>$base->getlang('Penjamin'),
			'Departemen'=>$base->getlang('Departemen'),
			'SOAP'=>$base->getlang('SOAP'),
			'Pilih_Dokter'=>$base->getlang('Pilih Dokter'),
			'DAFTAR_PASIEN_PERJANJIAN'=>$base->getlang('Daftar Pasien Perjanjian'),
			'DAFTAR_PASIEN_KONSULTASI'=>$base->getlang('Daftar Pasien Konsultasi'),
			'Nama_Dokter'=>$base->getlang('Nama Dokter'),
			'DAFTAR_PASIEN_MEDICAL_CHECK_UP'=>$base->getlang('Daftar pasien MCU'),
			'Module'=>$base->getlang('Module'),
			'Fungsi'	=> $base->getLang('Fungsi'),
			'next'	=>	$base->getLang('Next'),
			'regpid'	=>	$next,
			'doctor_id'	=>	$doctor_id,			
			'break_none'	=>	($break!='')?'none':'',		
			'Catatan Perkembangan'=>$base->getLang('Catatan Perkembangan'),	
			'Search'		=>	$base->getLang('Cari'),	
			'Begin'   => ($finish_work!='')?$base->getLang('Selesai'):$base->getLang('Mulai'), 
			'none_begin'	=>	$none_begin,
			'none_next'		=>	($none_next!='')?'none':'',	
			'dsid'			=>	$vdsid,// TEST RABU SORE
			'is_finish'  => $is_finish,
			//'REFRESH'		=>	'<META http-equiv="refresh" content="30;URL='.$base->kcfg['url'].'index.php?mod=doctor_list_pasien&tipe=jalan&doctor_id='.$doctor_id.'&d='.$this->get_var('d').'&m='.$this->get_var('m').'&y='.$this->get_var('y').'&'.MYSID.'">',
			'Plasma'		=>	$base->getLang('Plasma'),
			'Perjanjian'	=>	$base->getLang('Perjanjian'),
			'Konsul'		=>	$base->getLang('Konsultasi'),
			'doc_id'		=>	$doctor_id,
			'day'			=>	$day,
			'month'			=>	$month,
			'year'			=>	$year,
			'Kelas'			=> $base->getLang('Paviliun/Bangsal'),
			'Jadwal'		=> $base->getLang('Jadwal'),
			'CBDSID'		=> $cbdsid,
			'none'			=> $none,
			));
	
    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_break_patient_estimate($base)/*{{{*/
  {
  	$tpl = $base->_get_tpl('one_var.html');
	$vis_break = $this->get_var('is_break');
	$vdsid = $this->get_var('dsid');
	$doctor_id = $this->get_var('doctor_id');
	$one = '
			<form action="?mod=break_patient_queue&tutup=1&is_break='.$vis_break.'&dsid='.$vdsid.'&doctor_id='.$doctor_id.'&'.MYSID.'" method="post" name="frm">
			<table width="80%" border="0" cellspacing="2" cellpadding="1" id="tbl_normal">
			  <tr>
				<td class="subhead">Estimate Break</td>
			  </tr>
			  <tr>
				<td><input name="break_estimate" size="5" type="text" class="textbox" value="10">&nbsp;Minutes</td>
			  </tr>
			  <tr>
				<td align="center"><input name="submit" type="submit" class="buttons" value="'.$base->getLang('Submit').'"></td>
			  </tr>
			</table>
			</form>
		';
		
	$tpl->assign('ONE',$one);
	$this->tpl = $tpl;
  }/*}}}*/
  
  function sub_patient_queue_up($base)/*{{{*/
  {  	
  	//$base->db->debug = true;
  	$pid = $this->get_var('pid');
	$regpid = $this->get_var('regpid');
	$urutan = $this->get_var('urutan');
	$doctor_id = $this->get_var('doctor_id');
	$poli = $this->get_var('poli');
	$tipe = $this->get_var('tipe');
	
	// check di table mana pasien diatasnya
	$tipe = $this->get_var('tipe');
	$no = $this->get_var('no');
	$vid = $this->get_var('id');
	$vtgl = $this->get_var('tgl');
	$tipe_2 = $this->get_var('tipe_2');
	$no_2 = $this->get_var('no_2');		
	$vid_2 = $this->get_var('id_2');
	$vtgl_2 = $this->get_var('tgl_2');
	
	$sqlu = array();

	# s: adam
	// $s = $base->dbGetOne("SELECT urutan FROM regpatient_sequence WHERE (is_done = 'f' OR is_done IS NULL) AND dsid = ".$doctor_id." AND urutan < ".$urutan." ORDER BY urutan LIMIT 1");

	// $s2 = "SELECT urutan, regseq FROM regpatient_sequence WHERE (is_done = 'f' OR is_done IS NULL) AND dsid = ".$doctor_id." AND urutan < ".$urutan." AND regseq <> ".$vid." ORDER BY urutan";
	// $d = $base->dbQuery($s2);

	// $arr = array();

	// while ( !$d->EOF ) {
	// 	$arr[$d->fields['urutan']] = $d->fields['regseq'];
	// 	$d->moveNext();
	// }

	// foreach ($arr as $key => $value) {
	// 	$sqlu[] = "UPDATE regpatient_sequence SET urutan = ".($key+1).", modify_id = ".$_SESSION['userdata']->pid.", modify_time=NOW() WHERE regseq = ".$value.";";
	// }

	// $sqlu[] = "UPDATE regpatient_sequence SET urutan = ".$s.", modify_id = ".$_SESSION['userdata']->pid.", modify_time=NOW() WHERE regseq = ".$vid.";";

	
	$antawal = $this->get_var('antawal');
	$date_praktek = date('d-m-Y', strtotime($vtgl_2));
	$regpid_new = explode(",",$antawal);
	$s_count = $base->dbGetOne("SELECT max(urutan) FROM regpatient_sequence WHERE (is_done = 'f' OR is_done IS NULL) AND dsid = ".$doctor_id." AND date(reg_date) = '".$date_praktek."'");
	//echo $regpid_new[0];
	
	//echo "SELECT regseq FROM regpatient_sequence WHERE (is_done = 'f' OR is_done IS NULL) AND dsid = ".$doctor_id." AND date(reg_date) = '".$date_praktek."' AND regpid = ".$regpid." ";
	
	// for($y=2;$y<=$s_count;$y++){
	// 	$regpid_lain[$y] = $base->dbGetOne("SELECT regpid from regpatient_sequence WHERE urutan = ".$y." AND (is_done = 'f' OR is_done IS NULL) AND dsid = ".$doctor_id." AND date(reg_date) = '".$date_praktek."' order by modify_time asc limit 1 ");
	// 	echo $regpid_lain[$y]."&nbsp;&nbsp;&nbsp;";
	// 	//echo "<pre>SELECT regpid FROM regpatient_sequence WHERE (is_done = 'f' OR is_done IS NULL) AND dsid = ".$doctor_id." AND date(reg_date) = '".$date_praktek."' AND urutan = ".$x."</pre>";
	// 	if($y == $s_count){
	// 		$ok = 1;
	// 	}
	// }
	for($x=1;$x<=$s_count;$x++){
		if($x <= $urutan){
			$reg_lain = $base->dbGetOne("SELECT regpid from regpatient_sequence WHERE urutan = ".$x." AND (is_done = 'f' OR is_done IS NULL) AND dsid = ".$doctor_id." AND date(reg_date) = '".$date_praktek."' order by modify_time asc limit 1 ");
			if($regpid_new[$x-1] != ""){
				$sqli[$x] = "UPDATE regpatient_sequence 
						SET urutan = ".($x+1).", 
						modify_id = ".$_SESSION['userdata']->pid.", 
						modify_time=NOW() 
						WHERE regpid = ".$regpid_new[$x-1]."";
				//echo "<pre>".$sqli[$x]."</pre>";
				$ok = $base->dbQuery($sqli[$x]);
			}
			$a++;
		}
	}
	$sqli_test = "UPDATE regpatient_sequence SET urutan = 1, modify_id = ".$_SESSION['userdata']->pid.", modify_time=NOW() WHERE regpid = ".$regpid.";";
	$base->dbQuery($sqli_test);
	#die;
	$sql_baru = "UPDATE regpatient_sequence SET urutan = 2, modify_id = 1, modify_time=NOW() WHERE regpid = (SELECT regpid FROM regpatient_sequence WHERE urutan = 1 AND (is_done = 'f' OR is_done IS NULL) AND dsid = 3945 AND date(reg_date) = '25-08-2016' order by modify_time asc limit 1) ;UPDATE regpatient_sequence SET urutan = 3, modify_id = 1, modify_time=NOW() WHERE regpid = (SELECT regpid FROM regpatient_sequence WHERE urutan = 2 AND (is_done = 'f' OR is_done IS NULL) AND dsid = 3945 AND date(reg_date) = '25-08-2016' order by modify_time asc limit 1) ;UPDATE regpatient_sequence SET urutan = 1, modify_id = 1, modify_time=NOW() WHERE regpid = 158; ";
	//echo "<hr>$sqli</hr>";
	//$ret = $base->array_trans_execute($sqli, false);

	// foreach($sqlu as $k => $v) {
	// 	$base->dbQuery($v);
	// }

	// die;
	
	# e: adam

	# commend by adam
	# $sqlu[] = "update regpatient_sequence set urutan=".$no_2.", reg_date='".$vtgl_2."',modify_id=".$_SESSION['userdata']->pid.",modify_time=NOW() where regseq=".$vid;
	# $sqlu[] = "update regpatient_sequence set urutan=".$no.", reg_date='".$vtgl."',modify_id=".$_SESSION['userdata']->pid.",modify_time=NOW() where regseq=".$vid_2;
	# foreach($sqlu as $k => $v) {
	#	$base->dbQuery($v);
	# }
			
  	die('<script language="javascript">
			window.location.replace(\'?mod=doctor_list_pasien&tipe=jalan&doctor_id='.$doctor_id.'&'.MYSID.'\');
		</script>');
  }/*}}}*/
  
  function sub_patient_queue_next($base)/*{{{*/
  {   	
  	#$base->db->debug = true;
	$regpid = $this->get_var('regpid');
	$doc_id = $this->get_var('doctor_id');
	$tutup = $this->get_var('tutup');
	$dsid = $this->get_var('dsid');
	$time_now = date('Y-m-d H:i:s');
	$sqlu = array();
		
	$sql = "SELECT (
						date_part('seconds',
						age('".$time_now."'::timestamp, a.reg_date)
						)
						+
						date_part('minutes',
						age('".$time_now."'::timestamp, a.reg_date)
						)*60
						+
						date_part('hours',
						age('".$time_now."'::timestamp, a.reg_date)
						)*3600
						+
						date_part('days',
						age('".$time_now."'::timestamp, a.reg_date)
						)*86400
					) as examine_period, a.urutan, a.reg_date 
			FROM regpatient_sequence a
			WHERE a.regpid=$regpid AND a.dsid=$dsid AND DATE(a.reg_date)=date(now())";
	$rs = $base->dbQuery($sql);
	$examine_period = ($rs->fields['examine_period'] == NULL) ? 0 : $rs->fields['examine_period'];
	
	//-- apabila ada break doctor --//
	$sqb = "
			select (
					  date_part('seconds'
					  , age(a.finish_break, a.start_break)
						)
					  +
					  date_part('minutes'
					  , age(a.finish_break, a.start_break)
						) * 60
					  +
					  date_part('hour'
					  , age(a.finish_break, a.start_break)
						) * 3600
					  ) as break_period
			from doctor_work_begin a
			where a.start_break is not null
				  and a.finish_break is not null
				  and date(a.date_work) = date(now())
				  and a.dsid={$dsid} and a.doc_id={$doc_id}
			";
	$lama_istirahat_dokter = $base->dbGetOne($sqb);
	$lama_istirahat_dokter = ($lama_istirahat_dokter==NULL) ? 0 : $lama_istirahat_dokter;
	$examine_period = $examine_period - $lama_istirahat_dokter;	
	$examine_period = ($examine_period < 0) ? 0 : $examine_period;
	//-- apabila ada break doctor --//
	
	//UPDATE telah di periksa dokter
	$sqlu[] = "UPDATE regpatient_sequence SET is_done='t', examine_period=$examine_period WHERE regpid=$regpid AND dsid=$dsid AND DATE(reg_date)=date(now())";
	
	$sql2 = "SELECT * FROM (
				SELECT a.regpid, a.urutan, a.reg_date, a.is_perjanjian
				FROM regpatient_sequence a
					 INNER JOIN regpatient b ON b.regpid=a.regpid
				WHERE b.is_discharged='f' AND DATE(a.reg_date)=DATE(now())
					  AND a.is_done='f' AND a.is_perjanjian='f'
				UNION ALL
				SELECT a.regpid, a.urutan, a.reg_date, a.is_perjanjian
				FROM regpatient_sequence a
					 INNER JOIN perjanjian b ON b.peid=a.regpid
				WHERE a.is_perjanjian='t' AND DATE(a.reg_date)=DATE(now())
						  ) x
			WHERE x.regpid <> $regpid AND x.urutan > ".$rs->fields['urutan']." 
			ORDER BY x.is_perjanjian, x.urutan ASC";

  // BEGIN HAEKAL : 2007-11-19
  $sql2 = "
          SELECT * FROM (
SELECT * FROM (
        SELECT a.regpid, a.urutan, a.reg_date, a.is_perjanjian,a.dsid
        FROM regpatient_sequence a
           INNER JOIN regpatient b ON b.regpid=a.regpid
        WHERE b.is_discharged='f' AND DATE(a.reg_date)=DATE(now())
            AND a.is_done='f' AND a.is_perjanjian='f'
        UNION ALL
        SELECT a.regpid, a.urutan, a.reg_date, a.is_perjanjian,a.dsid
        FROM regpatient_sequence a
           INNER JOIN perjanjian b ON b.peid=a.regpid
        WHERE a.is_perjanjian='t' AND DATE(a.reg_date)=DATE(now())
      ) x
WHERE x.dsid=$dsid AND x.regpid <> $regpid --AND x.urutan > ".$rs->fields['urutan']." 
ORDER BY x.is_perjanjian ASC, x.urutan LIMIT ".$base->kcfg['plasma']." 
) xx
UNION ALL
SELECT * FROM (
SELECT * FROM (
        SELECT a.regpid, a.urutan, a.reg_date, a.is_perjanjian,a.dsid
        FROM regpatient_sequence a
           INNER JOIN regpatient b ON b.regpid=a.regpid
        WHERE b.is_discharged='f' AND DATE(a.reg_date)=DATE(now())
            AND a.is_done='f' AND a.is_perjanjian='f'
        UNION ALL
        SELECT a.regpid, a.urutan, a.reg_date, a.is_perjanjian,a.dsid
        FROM regpatient_sequence a
           INNER JOIN perjanjian b ON b.peid=a.regpid
        WHERE a.is_perjanjian='t' AND DATE(a.reg_date)=DATE(now())
      ) x
WHERE x.dsid=$dsid AND x.regpid <> $regpid --AND x.urutan > ".$rs->fields['urutan']." 
ORDER BY x.urutan
) yy
WHERE yy.regpid NOT IN (
                       SELECT x.regpid FROM (
        SELECT a.regpid, a.urutan, a.reg_date, a.is_perjanjian,a.dsid
        FROM regpatient_sequence a
           INNER JOIN regpatient b ON b.regpid=a.regpid
        WHERE b.is_discharged='f' AND DATE(a.reg_date)=DATE(now())
            AND a.is_done='f' AND a.is_perjanjian='f'
        UNION ALL
        SELECT a.regpid, a.urutan, a.reg_date, a.is_perjanjian,a.dsid
        FROM regpatient_sequence a
           INNER JOIN perjanjian b ON b.peid=a.regpid
        WHERE a.is_perjanjian='t' AND DATE(a.reg_date)=DATE(now())
      ) x
WHERE x.dsid=$dsid AND x.regpid <> $regpid --AND x.urutan > ".$rs->fields['urutan']." 
ORDER BY x.is_perjanjian ASC, x.urutan LIMIT ".$base->kcfg['plasma']." 
                       )
          ";
  
	$rs2 = $base->dbQuery($sql2);
		
	$spare_time = $base->dbGetOne('select spare_time from doctor_schedule where dsid='.$dsid);
	
	//jika di setup jadwal dokter Lama Periksa per Pasien '0' maka default lama periksa pasien'a '10'
	$spare_time = ($spare_time == '0' ) ? '10' : $spare_time ;
	
	$examine_period = round($examine_period/60);	
	$waktu = explode(' ', $rs->fields['reg_date']);
	$vwaktu = explode(':', $waktu[1]);	
	$vjam = date('H', mktime($vwaktu[0],$vwaktu[1]+$spare_time+$examine_period,0,date('m'),date('d'),date('Y')));
	$vmenit = date('i', mktime($vwaktu[0],$vwaktu[1]+$spare_time+$examine_period,0,date('m'),date('d'),date('Y')));
	$add_minute = 0;
	$no = $rs->fields['urutan'] + 1;
	while(!$rs2->EOF)
	{
		$reg_date = date('Y-m-d H:i:s',mktime($vjam,$vmenit+$add_minute,0,date('m'),date('d'),date('Y')));
		$sqlu[] = "UPDATE regpatient_sequence SET urutan=$no, reg_date='".$reg_date."' WHERE regpid=".$rs2->fields['regpid']." AND dsid=$dsid AND DATE(reg_date)=DATE(now())";
		$add_minute += $spare_time;
		$no++;
		$rs2->moveNext();
	}
	
	$base->kcfg['soft_error'] = true;
	$base->db->beginTrans();
	if((is_array($sqlu)) && ($sqlu!='')) 
	{	
		$ok = TRUE;
		foreach($sqlu as $k => $v) {
			if(!$ok) break;
			$ok = $base->dbQuery($v);
		}
	}
	
	//$base->array_trans_execute($sqlu,true);
	//die ("DEBUG");

	if ($base->db->debug) {
		$base->db->rollBackTrans();
		die('DEBUG');
	}
	
	if ($ok)
		$base->db->commitTrans();
	else
		$base->db->rollBackTrans();
	$base->kcfg['soft_error'] = false;
	
	if($tutup==1)
		die('<script language="javascript">
				window.opener.location.reload();window.close();
			</script>');
	else
	  	die('<script language="javascript">
			window.location.replace(\'?mod=doctor_list_pasien&tipe=jalan&doctor_id='.$dsid.'&'.MYSID.'\');
		</script>');	
  }/*}}}*/
  
  function sub_patient_queue_next20071102($base)/*{{{*/
  {  	
  	#$base->db->debug=true;
  
  	$doctor_id = $this->get_var('doctor_id');
	$tutup = $this->get_var('tutup');
	$dsid = $this->get_var('dsid');
	// query examine period patient
	$time_now = date('Y-m-d H:i:s');
	$date_now = date('d-m-Y');
	$sqe = "select (
						date_part('seconds',
						age('".$time_now."'::timestamp, a.date_work)
						)
						+
						date_part('minutes',
						age('".$time_now."'::timestamp, a.date_work)
						)*60
						+
						date_part('hours',
						age('".$time_now."'::timestamp, a.date_work)
						)*3600
						+
						date_part('days',
						age('".$time_now."'::timestamp, a.date_work)
						)*86400
					) as examine_period
			from doctor_work_begin a
			where a.doc_id={$doctor_id} and a.dsid={$dsid}
				  and date(a.date_work)='".date('Y-m-d')."'";
	$re = $base->dbQuery($sqe);		
	
	$sqr = "
			select a.examine_period
			from
			regpatient_sequence a
			where a.regpid<".$this->get_var('regpid')."
				  and date(a.reg_date) = date(now())
				  and a.dsid={$dsid} and a.doc_id={$doctor_id}
				  and a.is_done='t'
			order by a.urutan desc
			limit 1
			";
	$lama_periksa_pasien_sebelumnya = @intval($base->dbGetOne($sqr));
	// -- -- //
	
	//-- apabila ada break doctor --//
	$sqb = "
			select (
					  date_part('seconds'
					  , age(a.finish_break, a.start_break)
						)
					  +
					  date_part('minutes'
					  , age(a.finish_break, a.start_break)
						) * 60
					  +
					  date_part('hour'
					  , age(a.finish_break, a.start_break)
						) * 3600
					  ) as break_period
			from doctor_work_begin a
			where a.start_break is not null
				  and a.finish_break is not null
				  and date(a.date_work) = date(now())
				  and a.dsid={$dsid} and a.doc_id={$doctor_id}
			";
	$lama_istirahat_dokter = @intval($base->dbGetOne($sqb));
	//-- apabila ada break doctor --//
	
	$re->fields['examine_period'] = $re->fields['examine_period'] - $lama_periksa_pasien_sebelumnya - $lama_istirahat_dokter;
	// query examine period patient	
	
	$sqc = "
			SELECT * FROM (
							SELECT c.pid,b.regpid,myconcats(c.name_real,myconcats(' (', myconcats(c.name_nick,')'))) as name_real,c.name_nick
								   , d.ifirm_name, e.name_short,b.is_perjanjian
								   , a.is_done, c.sex, a.urutan, a.reg_date, a.dsid, a.doc_id, a.regseq
							FROM regpatient_sequence a
								 RIGHT JOIN regpatient b ON b.regpid=a.regpid AND a.is_perjanjian='f' AND b.is_discharged='f'
								 LEFT JOIN person c ON c.pid=b.pid
								 LEFT JOIN insurance_firm d ON d.ifirm_id=b.ifirm_id
								 LEFT JOIN department e ON e.did=b.current_dept_nr
							UNION ALL
							SELECT c.pid,b.peid,(CASE WHEN b.pid IS NULL THEN b.nama ELSE myconcats(c.name_real,myconcats(' (', myconcats(c.name_nick,')'))) END) as name_real,c.name_nick
								   , '' as ifirm_name, 'Appointment' as name_short,'t' as is_perjanjian
								   , a.is_done, b.sex, a.urutan, a.reg_date, a.dsid, a.doc_id, a.regseq
							FROM regpatient_sequence a
								 RIGHT JOIN perjanjian b ON b.peid=a.regpid AND a.is_perjanjian='t'
								 LEFT JOIN person c ON c.pid=b.pid
								 LEFT JOIN department e ON e.did=b.did
							) x
					WHERE x.dsid=".$dsid." AND DATE(x.reg_date) = date(now())
							and x.urutan > (select y.urutan from regpatient_sequence y where regpid=".$this->get_var('regpid')." and dsid=".$dsid." and DATE(reg_date)=DATE(now()))
					ORDER BY x.urutan
			";
	$rc = $base->dbQuery($sqc);
	
	$spare_time = $base->dbGetOne('select spare_time from doctor_schedule where dsid='.$dsid);
	$add_minute = 0;
	while(!$rc->EOF) 
	{		
		$reg_date = date('Y-m-d H:i:s',mktime(date('H'),date('i')+$add_minute,0,date('m'),date('d'),date('Y')));
		$sqlu[] = "update regpatient_sequence set reg_date='".$reg_date."' where regpid=".$rc->fields['regpid']." and dsid=".$rc->fields['dsid']." and DATE(reg_date)=DATE(now())";
		$add_minute += $spare_time;
		$rc->moveNext();
	}	
	
  	$sqlu[] = "update regpatient_sequence set is_done='t', examine_period='".$re->fields['examine_period']."' where regpid=".$this->get_var('regpid')." and dsid=".$dsid." and DATE(reg_date)=DATE(now())";	 
		
	$base->kcfg['soft_error'] = true;
	$base->db->beginTrans();
	if((is_array($sqlu)) && ($sqlu!='')) 
	{	
		$ok = TRUE;
		foreach($sqlu as $k => $v) {
			if(!$ok) break;
			$ok = $base->dbQuery($v);
		}
	}
	
	if ($ok)
		$base->db->commitTrans();
	else
		$base->db->rollBackTrans();
	$base->kcfg['soft_error'] = false;
	
	if($tutup==1){
		#$sqp = "SELECT pid FROM regpatient WHERE regpid=".$this->get_var('regpid');
		#$pid = $base->dbGetOne($sqp);
		die('<script language="javascript">top.window.opener.location.reload();top.window.close();</script>');
		/*die('<script language="javascript">window.location.replace(\'?mod=patient_ops&cmd=select_diagnosa&pid='.$pid.'&dsid='.$dsid.'&regpid='.$this->get_var('regpid').'&ok=1&'.MYSID.'\');</script>');*/
	}else{
	  	die('<script language="javascript">
			window.location.replace(\'?mod=doctor_list_pasien&tipe=jalan&doctor_id='.$dsid.'&stanggal_reg='.$date_now.'&etanggal_reg='.$reg_date.'&'.MYSID.'\');
		</script>');
		}	
  }/*}}}*/
  
  function sub_patient_queue_break($base)/*{{{*/
  {  	
	//$base->db->debug = true;
  	$doctor_id = $this->get_var('doctor_id');
	$dsid = $this->get_var('dsid');
	$tutup = $this->get_var('tutup');
	$is_break = $this->get_var('is_break');  	
	$sqlu = array();
	$rec['is_break'] = $is_break;
	$rec['break_estimate'] = @intval($this->get_var('break_estimate'))*60;
	//echo'<pre>';
	//print_r($this->Q);
	//echo'</pre>';
	if($is_break=='t') {		
		$rec['start_break'] = date('Y-m-d H:i:s');
	} else {
		$rec['finish_break'] = date('Y-m-d H:i:s');
	}
	
	$ok = TRUE;
	$sql = "select * from doctor_work_begin where doc_id='{$doctor_id}' and dsid=".$dsid;
	$rs = $base->dbQuery($sql);
	$sqlu2 = $base->db->getUpdateSql($rs,$rec);
	$ok = $base->dbQuery($sqlu2);
	
	// BEGIN HAEKAL : 2007-11-19
	$sqa = "
			SELECT * FROM (
				  SELECT a.is_done, a.reg_date, a.dsid, a.urutan, a.regpid
				  FROM regpatient_sequence a
					 RIGHT JOIN regpatient b ON b.regpid=a.regpid AND a.is_perjanjian='f'
					 LEFT JOIN person c ON c.pid=b.pid
					 LEFT JOIN insurance_firm d ON d.ifirm_id=b.ifirm_id
					 LEFT JOIN department e ON e.did=b.current_dept_nr
				  UNION ALL
				  SELECT a.is_done, a.reg_date, a.dsid, a.urutan, a.regpid
				  FROM regpatient_sequence a
					 RIGHT JOIN perjanjian b ON b.peid=a.regpid AND a.is_perjanjian='t'
					 LEFT JOIN person c ON c.pid=b.pid
					 LEFT JOIN department e ON e.did=b.did
			) x
			WHERE x.dsid=$dsid AND x.is_done='f' AND DATE(x.reg_date) = date(now())
			ORDER BY x.urutan			
			";
		// END HAEKAL : 2007-11-19

		$ra = $base->dbQuery($sqa);	

		$add_minute = 0;
		//jika di setup jadwal dokter Lama Periksa per Pasien '0' maka default lama periksa pasien'a '10'
		$minute = $base->dbGetOne('select spare_time from doctor_schedule where dsid='.$dsid);
	
		//jika di setup jadwal dokter Lama Periksa per Pasien '0' maka default lama periksa pasien'a '10'
		$minute = ($minute == '0' ) ? '10' : $minute ;

		while(!$ra->EOF) {
			
			$rec['reg_date'] = date('Y-m-d H:i:s',mktime(date('H'),date('i')+$add_minute,0,date('m'),date('d'),date('Y')));	
				
			$sql = "select * from regpatient_sequence where dsid=".$dsid." and DATE(reg_date)=DATE(now()) and regpid=".$ra->fields['regpid'];
			$rs = $base->dbQuery($sql);
			if($base->db->getUpdateSql($rs, $rec) != '' )
			$sqlu[] = $base->db->getUpdateSql($rs, $rec);			

			$add_minute += $minute;

			$ra->moveNext();
		}					
		
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		if((is_array($sqlu)) && ($sqlu!='')) {
			$ok = TRUE;
			foreach($sqlu as $k => $v) {
				if(!$ok) break;
				$ok = $base->dbQuery($v);
			}
		}
		
		//$base->array_trans_execute($sqlu,true);
		//die ("DEBUG");
		
		if(!$ok)		
			$base->db->rollBackTrans();			
		else		
			$base->db->commitTrans();		
		$base->kcfg['soft_error'] = false;
	
	#$base->db->debug = true;
	if($rec['break_estimate']>0 && $rec['is_break']=='t') {		
		$sqds = "select pid,did from doctor_schedule where dsid=".$dsid;
		$rds = $base->dbQuery($sqds);
		// insert dokter telat datang
		$sqli = "INSERT INTO regpatient_sequence(regpid,doc_id,dsid,did,reg_date,examine_period,urutan) VALUES (-1,".$rds->fields['pid'].",".$dsid.",".$rds->fields['did'].", '".date('Y-m-d H:i:s')."', ".$rec['break_estimate'].",-1)";				
	}
	if($rec['is_break']=='f') 
		$sqli = "DELETE FROM regpatient_sequence WHERE dsid=".$dsid." AND urutan < 1 AND DATE(reg_date)=DATE(now())";
	if($ok) $ok = $base->dbQuery($sqli);			
	
	#die();
	if ($base->db->debug == true) {
		$base->db->rollBackTrans();	
		die("DEBUG...");
	}
	
  	if($tutup==1){
		die('<script language="javascript">window.opener.location.reload();window.close();</script>');
	}else{
	  	die('<script language="javascript">
			window.location.replace(\'?mod=doctor_list_pasien&tipe=jalan&doctor_id='.$dsid.'&'.MYSID.'\');
		</script>');
		}
  }/*}}}*/
  
  function sub_doctor_work_begin($base)/*{{{*/
  {  	
	//$base->db->debug=true;
  	$dsid = $this->get_var('dsid');	
	$is_finish = $this->get_var('is_finish');
 
	if($is_finish=='t')
	{
		$sqlu = "UPDATE doctor_work_begin SET date_finish_work=now() WHERE dsid=".$dsid." and DATE(date_work)=DATE(now())";
		$ok = $base->dbQuery($sqlu);
		
		die('<script language="javascript">
		window.location.replace(\'?mod=doctor_list_pasien&tipe=jalan&doctor_id='.$dsid.'&'.MYSID.'\');
		</script>');
	}
 
	$sqsd = "select a.pid,a.start_hour,a.end_hour, a.start_minute, a.end_minute,a.spare_time 
			from doctor_schedule a 
			where a.dsid=".$dsid;
	//die($sqsd);		
	$rsd = $base->dbQuery($sqsd);
	$rec['doc_id']		=	$rsd->fields['pid'];
	$rec['dsid']		=	$this->get_var('dsid');
	$rec['date_work']	=	$rec['create_time'] = date('Y-m-d H:i:s');
	$rec['create_id']	=	$_SESSION['userdata']->pid;	
	
	$dat=explode('-',date('Y-m-d'));	
	$tstamp = mktime(date('G'),date('i'),0,$dat['1'],$dat['2'],$dat['0']);
	$dates = getdate($tstamp);	
	$sqc = "
			select a.dwbid 
			from doctor_work_begin a, doctor_schedule b
			where b.dsid=a.dsid and b.weekday=".date('w')."
				  and date(a.date_work)=date(now())
				  and b.dsid=".$dsid;
	$rc = $base->dbQuery($sqc);
	
	if($rc->EOF) {			
		$sqli = array();			
		$sqa = "
					SELECT * FROM (
							SELECT c.pid,b.regpid,myconcats(c.name_real,myconcats(' (', myconcats(c.name_nick,')'))) as name_real,c.name_nick
								   , d.ifirm_name, e.name_short,b.is_perjanjian
								   , a.is_done, c.sex, a.urutan, a.reg_date, a.dsid, a.doc_id
							FROM regpatient_sequence a
								 RIGHT JOIN regpatient b ON b.regpid=a.regpid AND a.is_perjanjian='f'
								 LEFT JOIN person c ON c.pid=b.pid
								 LEFT JOIN insurance_firm d ON d.ifirm_id=b.ifirm_id
								 LEFT JOIN department e ON e.did=b.current_dept_nr
							UNION ALL
							SELECT c.pid,b.peid as regpid,c.name_real,c.name_nick
								   , '' as ifirm_name, 'Appointment' as name_short,'t' as is_perjanjian
								   , a.is_done, c.sex, a.urutan, a.reg_date, a.dsid, a.doc_id
							FROM regpatient_sequence a
								 RIGHT JOIN perjanjian b ON b.peid=a.regpid AND a.is_perjanjian='t'
								 LEFT JOIN person c ON c.pid=b.pid
								 LEFT JOIN department e ON e.did=b.did
							) x
					WHERE x.dsid=".$dsid." AND DATE(x.reg_date) = date(now())
					ORDER BY x.is_perjanjian ASC, x.urutan
					";
    // BEGIN HAEKAL : 2007-11-19
    $sqa = "
			SELECT * FROM (
				SELECT * FROM (
					SELECT c.pid,b.regpid,myconcats(c.name_real,myconcats(' (', myconcats(c.name_nick,')'))) as name_real,c.name_nick
						, d.ifirm_name, e.name_short,b.is_perjanjian
						, a.is_done, c.sex, a.urutan, a.reg_date, a.dsid, a.doc_id
					FROM regpatient_sequence a
						RIGHT JOIN regpatient b ON b.regpid=a.regpid AND a.is_perjanjian='f'
						LEFT JOIN person c ON c.pid=b.pid
						LEFT JOIN insurance_firm d ON d.ifirm_id=b.ifirm_id
						LEFT JOIN department e ON e.did=b.current_dept_nr
					UNION ALL
					SELECT c.pid,b.peid as regpid,c.name_real,c.name_nick
						, '' as ifirm_name, 'Appointment' as name_short,'t' as is_perjanjian
						, a.is_done, c.sex, a.urutan, a.reg_date, a.dsid, a.doc_id
					FROM regpatient_sequence a
						RIGHT JOIN perjanjian b ON b.peid=a.regpid AND a.is_perjanjian='t'
						LEFT JOIN person c ON c.pid=b.pid
						LEFT JOIN department e ON e.did=b.did
				) x
				WHERE x.dsid=$dsid AND DATE(x.reg_date) = date(now())
				ORDER BY x.is_perjanjian ASC, x.urutan LIMIT ".$base->kcfg['plasma']."
			) xx
			UNION ALL
			SELECT * FROM (
				SELECT * FROM (
					  SELECT c.pid,b.regpid,myconcats(c.name_real,myconcats(' (', myconcats(c.name_nick,')'))) as name_real,c.name_nick
						   , d.ifirm_name, e.name_short,b.is_perjanjian
						   , a.is_done, c.sex, a.urutan, a.reg_date, a.dsid, a.doc_id
					  FROM regpatient_sequence a
						 RIGHT JOIN regpatient b ON b.regpid=a.regpid AND a.is_perjanjian='f'
						 LEFT JOIN person c ON c.pid=b.pid
						 LEFT JOIN insurance_firm d ON d.ifirm_id=b.ifirm_id
						 LEFT JOIN department e ON e.did=b.current_dept_nr
					  UNION ALL
					  SELECT c.pid,b.peid as regpid,c.name_real,c.name_nick
						   , '' as ifirm_name, 'Appointment' as name_short,'t' as is_perjanjian
						   , a.is_done, c.sex, a.urutan, a.reg_date, a.dsid, a.doc_id
					  FROM regpatient_sequence a
						 RIGHT JOIN perjanjian b ON b.peid=a.regpid AND a.is_perjanjian='t'
						 LEFT JOIN person c ON c.pid=b.pid
						 LEFT JOIN department e ON e.did=b.did
				) x
				WHERE x.dsid=$dsid AND DATE(x.reg_date) = date(now())
				ORDER BY x.urutan
			) yy
			WHERE yy.regpid NOT IN (
				SELECT x.regpid FROM (	
					SELECT b.regpid, b.is_perjanjian
						, a.urutan, a.reg_date, a.dsid
					FROM regpatient_sequence a
						RIGHT JOIN regpatient b ON b.regpid=a.regpid AND a.is_perjanjian='f'
						LEFT JOIN person c ON c.pid=b.pid
						LEFT JOIN insurance_firm d ON d.ifirm_id=b.ifirm_id
						LEFT JOIN department e ON e.did=b.current_dept_nr
					UNION ALL
					SELECT b.peid as regpid,'t' as is_perjanjian
						, a.urutan, a.reg_date, a.dsid
					FROM regpatient_sequence a
						RIGHT JOIN perjanjian b ON b.peid=a.regpid AND a.is_perjanjian='t'
						LEFT JOIN person c ON c.pid=b.pid
						LEFT JOIN department e ON e.did=b.did
				) x
				WHERE x.dsid=$dsid AND DATE(x.reg_date) = date(now())
				ORDER BY x.is_perjanjian ASC, x.urutan LIMIT ".$base->kcfg['plasma']."
			)
			";
		// END HAEKAL : 2007-11-19
		#die($sqa);
		$ra = $base->dbQuery($sqa);	
		$no_urut = 1;
		$add_minute = 0;
		//var_dump($rsd->fields['spare_time']);
		//jika di setup jadwal dokter Lama Periksa per Pasien '0' maka default lama periksa pasien'a '10'
		$minute = ($rsd->fields['spare_time'] == '0') ? 10 : $rsd->fields['spare_time'] ;
		//var_dump($minute);
		while(!$ra->EOF) {
			#$reca['urutan'] = $no_urut; commended by adam 
			$reca['reg_date'] = date('Y-m-d H:i:s',mktime(date('H'),date('i')+$add_minute,0,date('m'),date('d'),date('Y')));	
				
			$sql = "select * from regpatient_sequence where dsid=".$dsid." and DATE(reg_date)=DATE(now()) and regpid=".$ra->fields['regpid'];
			$rs = $base->dbQuery($sql);
			if($base->db->getUpdateSql($rs, $reca)!='')
			$sqli[] = $base->db->getUpdateSql($rs, $reca);			
			//$add_minute += $rsd->fields['spare_time'];
			$add_minute += $minute;
			$no_urut++;
			$ra->moveNext();
		}
				
		$rec['dwbid'] =	$base->dbGetOne("select nextval('doctor_work_begin_dwbid_seq')");
		$sql = "select * from doctor_work_begin where 1=2";
		$rs = $base->dbQuery($sql);
		$sqli[] = $base->db->getInsertSql($rs, $rec);
		#echo '<br><br>'.$base->db->getInsertSql($rs, $rec).'<br><br>';
		$sqli[] = "update doctor_schedule set is_delay='f', delay_period = null, delay_date = null where dsid = ". @intval($this->get_var('dsid'));
		
		$sqli[] = "delete from regpatient_sequence where regpid=0 and dsid=".@intval($this->get_var('dsid'))." and date(reg_date)=date(now())";
		
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		if((is_array($sqli)) && ($sqli!='')) {
			$ok = TRUE;
			foreach($sqli as $k => $v) {
				if(!$ok) break;
				$ok = $base->dbQuery($v);
			}
		}
		
		if ($base->db->debug == true) {
			$base->db->rollBackTrans();	
			die("DEBUG...");
		}
		
		if(!$ok)		
			$base->db->rollBackTrans();			
		else		
			$base->db->commitTrans();		
		$base->kcfg['soft_error'] = false;
		
		die('<script language="javascript">
			window.location.replace(\'?mod=doctor_list_pasien&tipe=jalan&doctor_id='.$dsid.'&'.MYSID.'\');
			</script>');		
	} else {
		die('<script language="javascript">alert(\''.$base->getLang('Sudah Mulai Periksa Sebelumnya').'\');
			window.location.replace(\'?mod=doctor_list_pasien&tipe=jalan&doctor_id='.$dsid.'&'.MYSID.'\');
		</script>');
	}  	
  }/*}}}*/

	//=========================private functions====================
		
	//============STATIC FUNCTIONS==============
  //mengisi record dari hasil POST add / edit doctor
  function _fill_record_from_db() /*{{{*/
  {
		$record = array();
							
		$record["name_family"] = $this->P['name_family'];
		$record["name_marga"] = $this->P['name_marga'];
		$record["name_real"] = $this->P['name_real'];
		$record["birth_place"] = $this->P['birth_place'];
   		 $date_birth = "{$this->P['byear']}-{$this->P['bmonth']}-{$this->P['bdate']}";
		$record["date_birth"] = $date_birth;
		$record["sex"] = $this->P['sex'];	
		$record["addr_str"] = $this->P['addr_str'];
		$record["job"] = $this->P['job'];
		$record["addr_zip"] = $this->P['addr_zip'];
		$record["kelurahan"] = $this->P['kelurahan'];
		$record["kecamatan"] = $this->P['kecamatan'];
		$record["kabupaten"] = $this->P['kabupaten'];
		$record["addr_province"] = $this->P['addr_prov'];
		$record["citizenship"] = $this->P['citizenship'];
		$record["ph_code"] = $this->P['ph_code'];
		$record["ph_nr"] = $this->P['ph_nr'];
		$record["office_ph_code"] = $this->P['oph_code'];
		$record["office_ph_nr"] = $this->P['oph_nr'];
		$record["mobile_nr"] = $this->P['mobile_nr'];
		$record["office_addr"] = $this->P['off_addr'];
		$record["last_education"] = $this->P['last_edu'];
		$record["nat_id_nr"] = $this->P['nat_idnr'];
		$record["religion"] = $this->P['religion'];
		//$record["ir_code"] = $this->P['ir_code'];
		$record["is_doctor"] = 't';
    $record['is_doc_tamu'] = $this->P['is_doc_tamu'];
		$record["pid"] = $this->P['pid'];
		$record["queuing_rules"] = $this->P['queuing_rules'];
    //$record["share_konsul"] = $this->P['share_konsul'];
    //$record["share_visite"] = $this->P['share_visite'];
		$record["modify_id"] = $_SESSION['userdata']->login_id;
		$record["ihs_nakes"] = $this->P['ihs_nakes'];
		$record["satusehat_nama"] = $this->P['satusehat_nama'];	

		//untuk upload files
		//$files = $base->get_uploaded_files('VPHOTO', array('jpg','png','gif','bmp'), $base64=false);
		//if(count($files) > 0)
			$record["photo"] =   $this->P['photo'];
			
    return $record;
		
  }/*}}}*/

	/* Hasil post untuk tabel employee */
		function _fill_record_from_db_emp() 	/*{{{*/
  {
		$record = array();		
		$record["short_id"] = $this->P['short_id'];
		$record["ir_code"] = $this->P['ir_code'];
		$record["job_function_title"] = $this->P['job_function_title'];
		$record["str"] = $this->P['str'];
		$record["expire_date"] = $this->P['expire_date'];
		$record["expire_date_str"] = $this->P['expire_date_str'];
		$record['coeid'] = $this->P['coeid'];
		$record['is_doc_mobile'] = isset($this->P['is_doc_mobile']) ? 't' : 'f';

		if ($this->P['join_byear'] != '')
		{
		$date_join = "{$this->P['join_byear']}-{$this->P['join_bmonth']}-{$this->P['join_bdate']}";
		$record["date_join"] = $date_join;
		}else{
		$record["date_join"] = '';
		}
		
		if ($this->P['exit_byear'] != '')
		{
		$date_exit = "{$this->P['exit_byear']}-{$this->P['exit_bmonth']}-{$this->P['exit_bdate']}";
		$record["date_exit"] = $date_exit;
		}else{
		$record["date_exit"] = '';
		}
		
		$record["contract_class"] 	= ($this->P['contract_class'] =='')? " ":$this->P['contract_class'] ;	
		//$record["stdrate"] 			= $this->P['doctor_tarif'];	
		//$record["stdrate_p"] 		= $this->P['doctor_tarif_p'];	
		//$record["stdrate_malam"] 	= $this->P['doctor_tarif_nite'];	
		//$record["stdrate_p_malam"] 	= $this->P['doctor_tarif_nite_p'];	
		//$record['tarif_rs']			= $this->P['tarif_rs'];
		//$record['tarif_rs_malam']	= $this->P['tarif_rs_nite'];
		//$record['tarif_rs_p']		= $this->P['tarif_rs_p'];
		//$record['tarif_rs_p_malam']	= $this->P['tarif_rs_p_nite'];
		//$record["stdrate_kesepakatan"] 			= $this->P['tarif_kesepakatan'];	
		//$record["stdrate_skb"] 			= $this->P['tarif_skb'];	
		
		$record["nomor_dokter"] = $this->P['doctor_id'];	
		if ($this->P['con_start_byear'] != '')
		{
		$contract_start  = "{$this->P['con_start_byear']}-{$this->P['con_start_bmonth']}-{$this->P['con_start_bdate']}";
		$record["contract_start"] = $contract_start;
		}else{
		$record["contract_start"] = '';
		}

		if ($this->P['con_end_byear'] != '')
		{
		$contract_end = "{$this->P['con_end_byear']}-{$this->P['con_end_bmonth']}-{$this->P['con_end_bdate']}";
		$record["contract_end"] = $contract_end;
		}else{
		$record["contract_end"] = '';
		}
    
    $record["share_konsul"] = str_replace(",",".",$this->P['share_konsul']);
	$record["share_konsul_m"] = str_replace(",",".",$this->P['share_konsul_m']);
    $record["share_visite"] = str_replace(",",".",$this->P['share_visite']);
	
	$record['egid']		= $this->P['egid'];
	$record['egname']	= $this->P['egname'];
  	
	$record['bank'] = $this->P['bank'];
  	$record['bank_cabang'] = $this->P['bank_cabang'];
  	$record['bank_an'] = $this->P['bank_an'];
  	$record['bank_norek'] = $this->P['bank_norek'];
	
  	$record['npwp'] = $this->P['npwp'];
  	$record['sip'] = $this->P['sip'];
  	$record['guarantee_fee'] = $this->P['guarantee_fee'];
  	$record['kd_dpjp'] = $this->P['kd_dpjp'];
	//$record['photo']	= $this->P['photo'];
		
		return $record;
		
  }  /*}}}*/
		
		/* Static Variables  */	
		function _fill_tpl_static_vars(&$base,&$d,&$tpl) /*{{{*/
		{
		$tpl->assign(array(
					'(Ayah/Ibu/Suami/Istri)'=> $base->getlang('(Ayah/Ibu/Suami/Istri)'),
					'Person registration'  => $base->getLang('Form Identitas Dokter'),
					'REG_DATE' => $base->getLang('Tanggal Registrasi'),
					'REG_TIME' => $base->getLang('Waktu Registrasi'),
					'DATENOW' => date('d M Y',time()),
					'TIMENOW' => date('H:m',time()),					
					'TITLE_P' => $base->getLang('Data Dokter'),
					'TITLE' => $base->getLang('Form Data Dokter'),
					'TITLE_DETAIL' => $base->getLang('Data Pribadi'),
					'ID_DOKTER'  => $base->getLang('No ID Dokter'),
					'DOCTOR_ID'	=> $base->getLang('No.ID dokter'),
					'DOCTOR_TARIF'	=> $base->getLang('Tarif Konsultasi Dokter'),
					'RS_TARIF'	=> $base->getLang('Jasa Rumah Sakit'),
					'DOCTOR_TARIF_P'	=> $base->getLang('Tarif Konsultasi Dokter'),
					'DOCTOR_TARIF_NITE'	=> $base->getLang('Tarif Konsultasi Dokter'),
					'DOCTOR_TARIF_ASKES'	=> $base->getLang('Tarif Konsultasi Dokter'),
					'RS_NITE_TARIF'	=> $base->getLang('Jasa Rumah Sakit'),
					'DOCTOR_TARIF_NITE_P'	=> $base->getLang('Tarif(Perusahaan) Poli malam'),
					'DOCTOR_TARIF_KHUSUS'	=> $base->getLang('Tarif Visite '),
					'Poliklinik_Sore'	=>$base->getLang('Poliklinik Sore'),
					'Poliklinik_Pagi'	=>$base->getLang('Poliklinik Pagi'),
					'Pasien_Umum'		=>$base->getLang('Pasien Umum'),
					'Pasien_Perusahaan'	=>$base->getLang('Pasien Perusahaan'),
					'Askes'				=>$base->getLang('Askes'),
					'Tarif_Kesepakatan'	=>$base->getLang('Tarif kesepakatan'),
					'Tarif_Skb'			=>$base->getLang('Tarif SKB'),
					'NAME'=> $base->getLang('Nama'),
					'NAME_DESC'      => $base->getLang('Nama Depan'),
					'NAME_FAMILY' => $base->getLang('Nama Belakang'),
					'NAME_MARGA' => $base->getLang('Nama Marga'),
					'NAME_REAL' => $base->getLang('Nama Asli'),
					'WORKPLACE' => $base->getLang('Tempat Kerja'),
					'TIPE_TARIF'=>$base->getLang('Tarif Dokter'),
					'JOB' => $base->getLang('Pekerjaan'),
					'BIRTH_PLACE' => $base->getLang('Tempat Lahir'),
					'DATE_BIRTH' => $base->getLang('tanggal Lahir'),
					'SEX' => $base->getLang('Jenis Kelamin'),
					'MALE' => $base->getLang('Laki-laki'),
					'FEMALE' => $base->getLang('Perempuan'),
					'BLOOD_GROUP' => $base->getLang('Golongan Darah'),
					'ADDR_DESC'  => $base->getLang('Alamat Rumah'),
					'ADDR_STR' => $base->getLang('Jalan'),
					'ADDR_CITY' => $base->getLang('Kota'),
					'ADDR_ZIP' => $base->getLang('Kode POS'),
					'KELURAHAN' => $base->getLang('Kelurahan'),
					'KECAMATAN' => $base->getLang('Kecamatan'),
					'KABUPATEN' => $base->getLang('Kabupaten'),
					'RELIGION'		=> $base->getLang('Agama'),
					'ADDR_PROV' => $base->getLang('Propinsi'),
					'CITIZENSHIP' => $base->getLang('Kewarganegaraan'),
					'PH_CODE' => $base->getLang('Kode Telepon'),
					'PH_NR' => $base->getLang('Telepon'),
					'OPH_CODE' => $base->getLang('Kode Telepon Kantor'),
					'OPH_NR' => $base->getLang('Telepon'),
					'MOBILE_NR' => $base->getLang('Handphone'),
					'OFF_ADDRESS' => $base->getLang('Alamat Kantor'),
					'OFF_ADDR' => $base->getLang('Alamat'),
					'FAX_CODE' => $base->getLang('Kode FAX'),
					'FAX_NR' => $base->getLang('Nomor FAX'),
					'EMAIL' => $base->getLang('Email'),
					'CIVIL_STATUS' => $base->getLang('Status'),
					'SINGLE' => $base->getLang('Belum Menikah'),
					'MARRIED' => $base->getLang('Nikah'),
					'DIVORCED' => $base->getLang('Divorced'),
					'WIDOWED' => $base->getLang('Widowed'),
					'SEPARATED' => $base->getLang('Separated'),
					'LAST_EDU' => $base->getLang('Pendidikan Terakhir'),
					'ETHNIC' => $base->getLang('Suku'),
					'OTHER_ID' => $base->getLang('ID Lain'),
					'OTHER_IDNR' => $base->getLang('Nomor ID Lain'),
					'NAT_IDNR' => $base->getLang('Nomor KTP'),
					'JOB_DESC' => $base->getLang('Keterangan Pekerjaan'),
					'SHORT_ID' => $base->getLang('Title'),
					'IR_CODE' => $base->getLang('Title Spesialis'),
					'CONTRACT_CLASS' => $base->getLang('Jenis Kontrak'),
					'JOB_FUNCTION_TITLE' =>$base->getLang('Jabatan'),
					'DOCTOR_TARIF_VISITE' =>$base->getLang('Tarif Dokter Visite'),
					'DATE_JOIN' => $base->getLang('Tanggal masuk'),  
					'DATE_EXIT' => $base->getLang('Tanggal keluar'),
					'CONTRACT_START' => $base->getLang('Tanggal awal kontrak'),    
					'CONTRACT_END' => $base->getLang('Tanggal akhir kontrak'),
					'GUARANTEE_FEE' => $base->getLang('Guarantee Fee'),
					'DOC_TAMU'    => $base->getLang('Dokter Mitra'),
					'DEPT_TUJUAN' => $base->getLang('Departemen'),
					'EDIT'		=>$base->getLang('Edit'),
					'SUBMIT' => $base->getLang('Simpan'),
					'DELETE' => $base->getLang('Delete'),
					'BACK'   => $base->getLang('Kembali'),
					'LOGIN_ID'=> $base->getLang('Login ID'),
					'PASS'		=>$base->getLang('Password'),
					'CONF_PASS' =>$base->getLang('Confirm Password'),
					'SID'			=>MYSID,
					'CANCEL' => $base->getLang('Batal'),
					'VACTIVE'=> $base->getLang('Aktivasi'),
					'SHARE_KONSUL'=>$base->getLang('Sharing Konsultasi'),
					'SHARE_VISITE'=>$base->getLang('Sharing Visite'),
					'checklist_jika_dokter_mobile'=>$base->getLang('Checklist jika dokter mobile'),
					'GROUP_TARIF'				=>$base->getLang('Kelompok Dokter'),
					'IMAGE_TITLE'			=>$base->getLang('Foto Dokter'),
					'PHOTONAME'				=>$base->getLang('Foto'),
					'BROWSE'				=>$base->getLang('Pilih File'),
					'DOC_MOBILE'    => $base->getLang('Dokter Mobile'),
					
					));
		
		}/*}}}*/

	  /* Dynamic variables*/
		function _fill_dynamic_vars(&$base,&$d,&$tpl,&$rs) /*{{{*/
		{
//			$base->db->debug=true;
		$d = new DateParse;
		($rs->fields['contract_end'] != '')? $vcontract_end = $d->isodate2string($rs->fields['contract_end']): $vcontract_end = "-";
		($rs->fields['contract_start'] != '')? $vcontract_start = $d->isodate2string($rs->fields['contract_start']): $vcontract_start = "-";
		($rs->fields['date_join'] != '')? $date_join = $d->isodate2string($rs->fields['date_join']) : $date_join = "-";
		($rs->fields['date_exit'] != '')? $date_exit = $d->isodate2string($rs->fields['date_exit']) : $date_exit = "-";
		($rs->fields['stdrate'] != '')? $vdoctor_tarif = $this->format_money($base,$rs->fields['stdrate']): $vdoctor_tarif = "";
		($rs->fields['stdrate_p'] != '')? $vdoctor_tarif_p = $this->format_money($base,$rs->fields['stdrate_p']): $vdoctor_tarif_p = "";
		($rs->fields['stdrate_malam'] != '')? $vdoctor_tarif_nite = $this->format_money($base,$rs->fields['stdrate_malam']): $vdoctor_tarif_nite = "";
		($rs->fields['stdrate_p_malam'] != '')? $vdoctor_tarif_nite_p = $this->format_money($base,$rs->fields['stdrate_p_malam']): $vdoctor_tarif_nite_p = "";
		($rs->fields['tarif_rs'] != '')? $vtarif_rs = $this->format_money($base,$rs->fields['tarif_rs']): $vtarif_rs = "";
		($rs->fields['tarif_rs_malam'] != '')? $vtarif_rs_nite = $this->format_money($base,$rs->fields['tarif_rs_malam']): $vtarif_rs_nite = "";
		($rs->fields['tarif_rs_p'] != '')? $vtarif_rs_p = $this->format_money($base,$rs->fields['tarif_rs_p']): $vtarif_rs = "";
		($rs->fields['tarif_rs_p_malam'] != '')? $vtarif_rs_p_nite = $this->format_money($base,$rs->fields['tarif_rs_p_malam']): $vtarif_rs_p_nite = "";
		
		($rs->fields['stdrate_kesepakatan'] != '')? $vtarif_kesepakatan = $this->format_money($base,$rs->fields['stdrate_kesepakatan']): $vtarif_kesepakatan = "";
		($rs->fields['stdrate_skb'] != '')? $vtarif_skb = $this->format_money($base,$rs->fields['stdrate_skb']): $vtarif_skb = "";
		$vexpire_date = ($rs->fields['expire_date'] != '') ? $d->isodate2string($rs->fields['expire_date']) : "";
		$vexpire_date_str = ($rs->fields['expire_date_str'] != '') ? $d->isodate2string($rs->fields['expire_date_str']) : "";
		$ttid_1=$rs->fields['ttid'];
		if(empty($ttid_1))
			$ttid_2=0;
		else
		{
			$cek_tipe="SELECT A.ttname FROM tariff_type A WHERE A.ttid='$ttid_1'";
			$ttname=$base->dbGetOne($cek_tipe);
		}
		$tenaga_medis = '';
		if($rs->fields['tmid']!=''){
			$tenaga_medis = $base->dbgetone("SELECT description FROM tenaga_medis WHERE tmid=".$rs->fields['tmid']);
		}
		$ptvid = $rs->fields['ptvid'];
		if($ptvid!='') $tipe_visite = $base->dbGetone("SELECT nama_visite FROM paket_tipe_visite WHERE ptvid = ".$ptvid);
		/* KODE DPJP BPJS */
		$ronly                = ($this->get_var('mod') == 'doctor_detail') ? true : false;
		$uid            			= $base->dbgetOne("SELECT data FROM configs_rs WHERE confname = 'user_jkn_bpjs'");
		$uri            			= $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'link_jkn_bpjs'");
		$url_get_dokter_dpjp  = $uri."ref/dokter";
		$user_key 						= $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='user_key_jkn'");
		$dokter_dpjp 					= $this->get_dokter_dpjp($base, $url_get_dokter_dpjp, $uid, $user_key);

    $cbdpjp      					= "<select name='kd_dpjp' id='kd_dpjp'><option></option>";
		$vdpjp       					= '';
    foreach($dokter_dpjp as $k => $v){
            $selected = $v['kodedokter'] == $rs->fields['kd_dpjp'] ? 'selected' : '';
            $cbdpjp .= "<option value='".$v['kodedokter']."' $selected>".$v['namadokter']."</option>";
            if($ronly == true && $selected != '') $vdpjp = $v['namadokter'];
		}
    $cbdpjp      .= "</select>";
    /* KODE DPJP BPJS */

		// B: e-Sign
		$esign = json_decode($rs->fields['esign_other'], true);
		$esign_other = isset($esign['data']) ? $esign['data'] : '';
		$esign_configs = !empty($this->S['userdata']->esign_configs);
		$esign_display = $esign_configs ? '' : 'display:none;';
		$esign_uuid = json_decode($rs->fields['esign_uuid']);
		// E: e-Sign

		$tpl->assign(array(
					'CBDPJP'					=> $ronly ? $vdpjp : $cbdpjp,
					'kd_dpjp'       => ' kd_dpjp : '.$rs->fields['kd_dpjp'], //JKN Mobile 2.0
					'VTIPE_TARIF'			=> $ttname,
					'VTIPEVISITE'			=> $tipe_visite,
					'VNAME_REAL' 			=> $rs->fields['name_real'],
					'VNAME_MARGA' 			=> $rs->fields['name_marga'],
					'VNAME_FAMILY' 			=> $rs->fields['name_family'],
					'male_checked' 			=> ($rs->fields['sex']=='m') ? 'checked':'',
					'female_checked' 		=> ($rs->fields['sex']=='f') ? 'checked':'',
					'VSEX' 					=> $this->get_sex($rs->fields['sex']) . "&nbsp;",
					'VNAT_IDNR' 			=> $rs->fields['nat_id_nr'],
					'VBIRTH_PLACE' 			=> $rs->fields['birth_place'],
					'VBIRTH_DATE'			=> $d->isodate2string($rs->fields['date_birth'])." &nbsp;",
					'OPT_DATE' 				=> $d->get_combo_option_date($rs->fields['bday']),
					'OPT_MONTH'  			=> $d->get_combo_option_month($rs->fields['bmonth']),
					'BYEAR'					=> $rs->fields['byear'],
					'VCITIZENSHIP' 			=> $rs->fields['citizenship'],
					'VRELIGION' 			=> $rs->fields['religion'],
					'VLAST_EDU' 			=> $rs->fields['last_education'],
					'VJOB'					=> $rs->fields['job'],
					'VLOGIN_ID'				=> $rs->fields['login_name'],
					'VPASS'					=> $rs->fields['login_pass'],
					'VADDR_STR' 			=> $rs->fields['addr_str'],
					'VKELURAHAN' 			=> $rs->fields['kelurahan'],
					'VKECAMATAN' 			=> $rs->fields['kecamatan'],
					'VKABUPATEN' 			=> $rs->fields['kabupaten'],
					'VADDR_PROV' 			=> $rs->fields['addr_province'],
					'VADDR_ZIP' 			=> $rs->fields['addr_zip'],
					'VMOBILE_NR'			=> $rs->fields['mobile_nr'],
					'VOFF_ADDR' 			=> $rs->fields['office_addr'],
					'VPH_CODE' 				=> $rs->fields['ph_code'],
					'VPH_NR' 				=> $rs->fields['ph_nr'],
					'VOPH_CODE' 			=> $rs->fields['office_ph_code'],
					'VOPH_NR' 				=> $rs->fields['office_ph_nr'],
					'VDATE_JOIN' 			=> $date_join ." &nbsp;",
					'VDATE_EXIT'		 	=> $date_exit ." &nbsp;",
					'VCONTRACT_START' 		=> $vcontract_start." &nbsp;", 
					'VCONTRACT_END' 		=> $vcontract_end." &nbsp;", 					
					'VSHORT_ID' 			=> $tenaga_medis,//$rs->fields['short_id'],
					'VIR_CODE' 				=> $rs->fields['ir_code'],
					'VDOCTOR_ID' 			=> $rs->fields['nomor_dokter'],
					'VDOCTOR_TARIF' 		=> $vdoctor_tarif ,
					'VDOCTOR_TARIF_P' 		=> $vdoctor_tarif_p ,
					'VDOCTOR_TARIF_NITE' 	=> $vdoctor_tarif_nite ,
					'VDOCTOR_TARIF_NITE_P' 	=> $vdoctor_tarif_nite_p ,
					'VTARIF_RS'				=> $vtarif_rs,
					'VTARIF_RS_NITE'		=> $vtarif_rs_nite,
					'VTARIF_RS_P'			=> $vtarif_rs_p,
					'VTARIF_RS_P_NITE'		=> $vtarif_rs_p_nite,
					'VTARIF_KESEPAKATAN'	=> $vtarif_kesepakatan,
					'VTARIF_SKB'			=> $vtarif_skb,
					'VCONTRACT_CLASS' 		=> $rs->fields['contract_class'],
					'VJOIN_BDATE'  			=> $d->get_combo_option_date($rs->fields['join_bdate']),
					'VJOIN_BMONTH'  		=> $d->get_combo_option_month($rs->fields['join_bmonth']),
					'VJOIN_BYEAR'			=> $rs->fields['join_byear'],
					'VEXIT_BDATE'  			=> $d->get_combo_option_date($rs->fields['exit_bdate']),
					'VEXIT_BMONTH'  		=> $d->get_combo_option_month($rs->fields['exit_bmonth']),
					'VEXIT_BYEAR'			=> $rs->fields['exit_byear'],
					'VCON_START_BDATE'  	=> $d->get_combo_option_date($rs->fields['con_start_bdate']),
					'VCON_START_BMONTH'  	=> $d->get_combo_option_month($rs->fields['con_start_bmonth']),
					'VCON_START_BYEAR'		=> $rs->fields['con_start_byear'],
					'VCON_END_BDATE'  		=> $d->get_combo_option_date($rs->fields['con_end_bdate']),
					'VCON_END_BMONTH'  		=> $d->get_combo_option_month($rs->fields['con_end_bmonth']),
					'VCON_END_BYEAR'		=> $rs->fields['con_end_byear'],
					'VGUARANTEE_FEE'		=> $rs->fields['guarantee_fee'],
					'CHECKLIST'         	=> ($rs->fields['is_doc_tamu'] == 't')?'checked':'',
					'VDOC_TAMU'         	=> ($rs->fields['is_doc_tamu'] == 't')?'Dokter Mitra':'Dokter Tetap',
					'VJOB_FUNCTION_TITLE' 	=> $rs->fields['job_function_title'],
					//'VWHOAMI' => $_SESSION['userdata']->login_name,
					'VWHOAMI' 				=> $this->P['user_id'],
					'VPID' 					=> $rs->fields['pid'],
					'VSHARE_KONSUL'			=> round($rs->fields['share_konsul'],3),
					'VSHARE_KONSUL_M'		=> round($rs->fields['share_konsul_m'],3),
					'VSHARE_VISITE'			=> round($rs->fields['share_visite'],3),
					//'egname'				=> ($rs->fields['egid']!='')?$base->dbGetOne('select egname from emp_group where egid='.$rs->fields['egname']):'',
					'egid'					=> ($rs->fields['egid']!='')?$rs->fields['egid']:'',
							//display doctor photo
					'VIMAGE'						=> 	$rs->fields['photo'] == ''? $base->getLang('Belum Ada Data') : 
																	(
																					 is_file('photo_dokter/'.$rs->fields['photo']) ? 
																						'<img src="photo_dokter/'.$rs->fields['photo']. '" width="150" border="1" />'
																					: $base->getLang('File tidak dapat ditemukan')
																	),
						'VBANK'   		=> $rs->fields['bank'],
						'VBANKCABANG'  => $rs->fields['bank_cabang'],
						'VBANKAN'   	=> $rs->fields['bank_an'],
						'VBANKNOREK'   => $rs->fields['bank_norek'],
						'VNPWP'   		=> $rs->fields['npwp'],
						'VSIP'   		=> $rs->fields['sip'],

						'queuing_rules' => $rs->fields['queuing_rules'],
						'VSTR' => $rs->fields['str'],
						'VEXPIRE_DATE' => $vexpire_date,
						'VEXPIRE_DATE_RAW' => $rs->fields['expire_date'],
						'VEXPIRE_DATE_STR' => $vexpire_date_str,
						'VEXPIRE_DATE_STR_RAW' => $rs->fields['expire_date_str'],

            // B: e-Sign
            'VESIGN_NAME' => $rs->fields['esign_name'],
            'VESIGN_OTHER' => $esign_other === '' ? '' : $esign_other,
            'VESIGN_DISPLAY' => $esign_display,
            'VESIGN_CERTIFIED' => $rs->fields['esign_certified'],
            'VDRIVER' => $this->S['userdata']->esign_configs->driver,
            'REGISTRATION_URL' => $esign_uuid->registration_url,
            // E: e-Sign
						'VEMAIL' => $rs->fields['email'],
			'VSATUSEHAT_NAMA' => $rs->fields['satusehat_nama'],
			'VIHS_NAKES' => $rs->fields['ihs_nakes'],
			'CHECKLIST_MOBILE'         	=> ($rs->fields['is_doc_mobile'] == 't') ? 'checked':'',
          ));
          
		  
		  
			
		}/*}}}*/

		/** siapakah dokter available pada dept_id dan waktu yang disupply 
			* @return array(id_dokter,nama_dokter)
		 */
 		function get_available_doctor($base,$dept_id,$tgl,$bln,$thn,$jam) /*{{{*/
		{
			$phptime = mktime($jam,0,0,$bln,$tgl,$thn);
			//cari nama weekday
			$arrdate = getdate($phptime);
			$weekday = $arrdate['wday'];//0=minggu, 6=sabtu
			//didatabase 1=senin, 7=minggu
			if ($weekday <= 0) $weekday = 7;

			$sql = "SELECT pid,short_id,name_real,ir_code
							FROM all_doctor_schedule
							WHERE did='$dept_id' AND regular_weekday='$weekday'";
			return $base->dbgetOne($sql);
		}/*}}}*/
		
		function _get_doctor_empid(&$base,$pid)/*{{{*/ 
		{
			if ($pid == '') $pid = @intval($this->get_var('pid'));
			$sql = "SELECT b.empid from person a,emp b WHERE a.pid=b.pid AND a.pid='$pid' ";
			return $base->dbgetOne($sql);
		}/*}}}*/

 		function _get_doctor_is_true(&$base,&$pid)/*{{{*/ 
		{
			$sql = "SELECT a.ddid from doctor_dept a,emp b,person c where a.empid=b.empid and b.pid=c.pid and c.pid='$pid'";
			$rs  = $base->dbQuery($sql);

			if(!$rs->EOF){
				return true;
			}else{
				return false;
			}
		}/*}}}*/

	function get_next_doctor_id($base)/*{{{*/
	{
		$sql = "SELECT 
							CASE WHEN (MIN(pid)-1 IS NULL OR MIN(pid)-1 > -2)  
							THEN -2
							ELSE (MIN(pid)-1) END 
						FROM person 
						--WHERE is_doctor='t' OR is_emp='t' OR is_nurse='t'
		";
		$ret = $base->dbGetOne($sql);
		if ($ret > -2) $ret = -2;
		return $ret;
	}/*}}}*/

  function sub_doctor_rekap_patient ($base) /*{{{*/
  {
    // if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

    switch ($this->get_var('mod'))
    {
      case 'kasir_rekap_patient':
        $tpl = $base->_get_tpl('kasir_rekap_patient.html');
        break;

      case 'poly_rekap_patient':
        $tpl = $base->_get_tpl('poly_rekap_patient.html');
        break;

      case 'medrec_rekap_patient':
        $tpl = $base->_get_tpl('medrec_rekap_patient.html');
        break;

      default:
        $tpl = $base->_get_tpl('doctor_rekap_patient.html');
    }

    $dp = New DateParse;
      $d = $this->get_var('d', date('d'));
      $m = $this->get_var('m', date('m'));
      $y = $this->get_var('y', date('Y'));
      $d2 = $this->get_var('d2', date('d'));
      $m2 = $this->get_var('m2', date('m'));
      $y2 = $this->get_var('y2', date('Y'));

    // changed by teguh
    $tgl1 = $this->get_var('tgl1', date('d-m-Y'));
    $tgl2 = $this->get_var('tgl2', date('d-m-Y'));
    $per_order = $this->get_var('per_order', 1);
    $stanggal = $this->get_var('stanggal', date('d-m-Y'));
    $etanggal = $this->get_var('etanggal', date('d-m-Y'));
    $is_admin = $_SESSION['userdata']->is_admin;
        $ceisdr = $base->dbGetOne("SELECT is_doctor FROM person WHERE pid = ".$_SESSION['userdata']->pid);

    if ($is_admin != 't' && $ceisdr == 't')
    {
      $readonly = 'disabled';
      $doctor_id = $_SESSION['userdata']->pid;
    }
    else
      $doctor_id = $this->get_var('doctor_id');

    if ($this->get_var('mod') == 'poly_rekap_patient')
    {
      $sql = "(SELECT 'ALL',NULL) UNION ALL
          (SELECT a.nama, a.pid FROM list_dokter a WHERE a.is_discharged = 'f' AND a.is_dead = 'f' ORDER BY LOWER(a.nama))";
    }
    else
      $sql = "SELECT a.nama, a.pid FROM list_dokter a WHERE a.is_discharged = 'f' AND a.is_dead = 'f' ORDER BY LOWER(a.nama)";

      $rs = $base->dbQuery($sql);
    $cb_doc = $rs->GetMenu2('doctor_id', $doctor_id, false, false, 0, 'class="textbox" '.$readonly);

    $tpl->assign(array(
      'LIHAT_TRANSAKSI_DOKTER'  => $base->getLang('Lihat Transaksi Dokter'),
      'Perioda_Tanggal'     => $base->getLang('Periode'),
      'Sampai'          => $base->getLang('Sampai'),
      'Departemen'        => $base->getLang('Departemen'),
      'Nama_Dokter'       => $base->getLang('Nama Dokter'),
      'Lihat'           => $base->getLang('Lihat'),
      'AP_Status'         => $base->getLang('Status Akun Pembayaran'),
      'ALL'           => $base->getLang('Semua'),
      'BELUM_DIBUAT_AP'     => $base->getLang('Belum dibuat akun pembayaran'),
      'SUDAH_DIBUAT_AP'     => $base->getLang('Sudah dibuat akun pembayaran'),
      'Sampai'          => $base->getLang('Sampai'),
      'VMOD'            => $this->get_var('mod'),
          'DAYS'            => $dp->get_combo_option_date($d),
          'MONTHS'          => $dp->get_combo_option_month_long($m),
          'YEARS'           => $dp->get_combo_option_year($y, date('Y') - 5, date('Y') + 1),
          'DAYS2'           => $dp->get_combo_option_date($d2),
          'MONTHS2'         => $dp->get_combo_option_month_long($m2),
          'YEARS2'          => $dp->get_combo_option_year($y2, date('Y') - 5, date('Y') + 1),
        'DEPT'            => $cb_dept,
          'LSTDOKTER'         => $cb_doc,
      'VSCARI_TANGGAL'      => $stanggal,
      'VECARI_TANGGAL'      => $etanggal,
      'tgl1'            => $tgl1,
      'tgl2'            => $tgl2,
      'REGIS'           => $base->getLang('Registrasi'),
      'TINDAKAN'          => $base->getLang('Tindakan'),
      'ECARI_TANGGAL'       => 'S/D',
      'RND'           => rand(999, 9999),
      'CHKPER1'         => $per_order == 1 ? 'selected' : '',
      'CHKPER2'         => $per_order == 2 ? 'selected' : '',
    ));

    $this->tpl = $tpl;
  } /*}}}*/

  function sub_doctor_rekap_patient_detail ($base) /*{{{*/
  {
    // if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

    $dolist = $this->get_var('dolist');
    if ($dolist == '') return;

    $is_excel = $this->get_var('is_excel');
    if ($is_excel == 1)
    {
      header('content-type: application/vnd.ms-excel');
      header('Content-Disposition: attachment; filename=rekap_pasien_'.rand(999,9999).'.xls');
      $tpl = $base->_get_tpl('doctor_rekap_patient_list_print_excel.html');
    }
    else
      $tpl = $base->_get_tpl('doctor_rekap_patient_list_print.html');

    $dp = New DateParse;
    $tpl->defineDynamicBlock('row');
    $doctor_id = $this->get_var('doctor_id');
        if (!$doctor_id) $doctor_id = $_SESSION['userdata']->pid;
    if ($doctor_id) $addsql = " AND a.real_doctor_id = ".$doctor_id;

    $per_order = $this->get_var('per_order', 1);
    $stanggal = $this->get_var('stanggal', date('d-m-Y'));
    $etanggal = $this->get_var('etanggal', date('d-m-Y'));

    if ($per_order == 1)
      $sql_per = " AND DATE(c.reg_date) BETWEEN DATE('$stanggal') AND DATE('$etanggal')";
    else
      $sql_per = " AND DATE(a.input_date) BETWEEN DATE('$stanggal') AND DATE('$etanggal')";

    // check configurasi show hide colom harga
    $sql_check = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'show_harga_transaksi_dokter'");
    $show_harga = $sql_check == 't' ? '' : '';

    $sql = "SELECT a.bpid,
          a.regpid,
          c.no_reg,
          myconcats(d.name_real, d.name_marga) AS nama,
          d.pid,
          DATE(a.reg_date) as msk,
              DATE(a.discharge_date) as krl,
          e.hdrname,
              TRIM(a.description) as description,
              a.numcount,
              a.discount,
              a.amount,
              a.amount_orig,
              -- ((a.amount + a.potongan) / a.numcount) AS amountperunit,
              a.potongan,
              a.bill_type,
              a.bphid,
              a.ifirm_id,
              c.is_inpatient,
          a.title_bill,
          a.bill_type,
          TO_CHAR(a.input_date, 'YYYY-mm-dd') AS input_date,
          get_department_name(c.current_dept_nr) AS department,
          a.amount_bill,
          (SELECT DISTINCT x.bpid FROM bill_patient_payment x WHERE x.bpid = a.bpid) AS bpayid
        FROM v_doctor_unbilled_braw_2 a, regpatient c, person d, bill_patient_header e
        WHERE c.regpid = a.regpid
          AND d.pid = c.pid
              AND e.bphid = a.bphid
              AND e.bphid <> 29
              AND (a.amount <> 0 OR a.amount_orig <> 0)
              $sql_per
              $addsql
            ORDER BY a.regpid";
    $rs = $base->dbQuery($sql);

    if ($rs->EOF)
      $tpl->assign('row', '<tr bgcolor="white"><td colspan="14">No Data Found</td></tr>');

    $no = 0;
    while (!$rs->EOF)
    {
      $bpid = $rs->fields['bpid'];

      if ($bpid != '')
      {
        $sql_ap = "SELECT bpid, amount, amount_paid FROM ap_medical_service WHERE bpid = $bpid AND pid = ".intval($doctor_id);
        $rs_ap = $base->dbQuery($sql_ap);

        $ap_created = $rs_ap->fields['bpid'];
        if ($ap_created != "")
          $udah_lunas = $rs_ap->fields['amount_paid'] >= $rs_ap->fields['amount'] ? 'Sudah Dibayarkan' : 'Belum Dibayarkan';
        elseif ($rs->fields['amount'] == 0)
          $udah_lunas = '';
        else
          $udah_lunas = 'Belum Dibayarkan';
      }

      $ctk = false;
      if ($rs->fields['regpid'] != $vregpid)
      {
        $ctk = true;

        if ($rs->fields['is_inpatient'] == 't') $a = "IP";
        else $a = "OP";

        $no++;
      }

      $bg_i = $rs->fields['bpayid'] == '' ? 'class="cito"' : ''; // can mayar
      $nama = $rs->fields['pid'] == '0' ? $this->_get_patient_bebas_name($base, $rs->fields['regpid']) : $this->_get_patient_name($base, $rs->fields['pid']);
      $vregpid = $rs->fields['regpid'];
      $unit = round($rs->fields['numcount'], 0);
      $title_bill = '';

      if ($rs->fields['bphid'] == 6 && $rs->fields['title_bill'] != '') $title_bill = ' ['.$rs->fields['title_bill'].']';

      $ket_disc = $rs->fields['bill_type'] == 'f' || $rs->fields['bill_type'] == 'd' ? '<b><font color="red">[DISC]</font></b> ' : '';

      if ($rs->fields['discount'] != 0)
      {
        $discount_all = $rs->fields['discount'] / ($rs->fields['amount_bill'] + $rs->fields['potongan'] + $rs->fields['discount']) * 100;
        // $amount_orig = (100 / (100 - $discount_all)) * $rs->fields['amount_orig'];
        $amount_orig = $rs->fields['amount_orig'];
        $discount = $amount_orig * $discount_all / 100;
      }
      else
      {
        $amount_orig = $rs->fields['amount'];
        $discount = $rs->fields['discount'];
      }

      $tpl->assignDynamic('row', array(
        'VNO'     => $ctk ? $no : '',
        'VSHOW2'    => $show_harga,
        'VSTATUS'   => $udah_lunas,
        'VHARGA'    => $this->format_money($base, $rs->fields['amount']),
        'VBG'     => $bg_i,
        'VREG_TYPE'   => $a,
        'VRM'     => $ctk ? $this->get_medical_record_id($rs->fields['pid']) : '',
        'VREG'      => $ctk ? $this->get_admit_id($rs->fields['regpid']) : '',
        'VNM'     => $ctk ? $nama : '',
        'VTGL'      => $ctk ? $dp->isodate2string($rs->fields['msk']) : '',
        'VMSK'      => $ctk ? $dp->isodate2string($rs->fields['msk']) : '',
        'VKRL'      => $ctk ? $dp->isodate2string($rs->fields['krl']) : '',
        // 'VKOM'     => $rs->fields['hdrname'].': '.$rs->fields['description'],
        'VKOM'      => $rs->fields['description'].$ket_disc.$title_bill,
        // 'VBILL_NO'   => $rs->fields['bpayid'],
        'VBILL_DATE'  => $dp->isodate2date($rs->fields['bill_date']),
        // 'VHAR'     => $this->format_money($base, round($rs->fields['amount'] / $rs->fields['numcount'], 2)),
            // 'VHAR'     => $this->format_money($base, round(($rs->fields['amount'] + $rs->fields['potongan']) / $rs->fields['numcount'], 2)),
        'VUNI'      => $unit,
        'VPOT'        => $this->format_money($base, $discount),
        // 'VPOT'       => $rs->fields['ifirm_id'] == '' ? $rs->fields['potongan'] : 0,
        'VHARGABD'    => $this->format_money($base, $amount_orig),
        'VNOREG'    => $ctk ? $rs->fields['no_reg'] : '',
        'VTGL_TDK'    => $dp->isodate2string($rs->fields['input_date']),
        'VDEPT'     => $rs->fields['department'],
        'VFIRM'     => $this->get_firm_name_by_reg($base, $rs->fields['regpid']),
        // 'VAMOUNT'    => $this->format_money($base, $rs->fields['amount']),
        // 'VWHT'     => $this->format_money($base, $wht),
        // 'VTOT'       => $this->format_money($base, $tot),
      ));

      $totUnit += $unit;
      $tot_hargabd += $amount_orig;
      $tot_pot += $discount;
      $tot_harga += $rs->fields['amount'];

      $tpl->parseConcatDynamic('row');
        $rs->MoveNext();

        $no_i++;
    }

    $tpl->assign(array(
      'VTOTUNIT'    => $totUnit,
      'VSHOW1'    => $show_harga,
      'STATUS'    => $base->getlang('Status Pembayaran AP'),
      'Sampai'    => $base->getLang('Sampai'),
      'HARGA'     => $base->getLang('Harga'),
      'VTOTHARGA'   => $this->format_money($base, $tot_harga),
      'VTOTHARGABD' => $this->format_money($base, $tot_hargabd),
      'VTOTPOT'   => $this->format_money($base, $tot_pot),
      'VDOKTER'   => $this->_get_doctor_name($base, $doctor_id),
      'Nama_Pasien' => $base->getLang('Nama Pasien'),
      'No.RM'     => $base->getLang('No.RM'),
      'No.Reg'    => $base->getLang('No.REG'),
      'Reg_Type'    => $base->getLang('Reg Type'),
      'BILL_DATE'   => $base->getLang('Bill Date'),
      'Komponen'    => $base->getLang('Description'),
      'Diskon'    => $base->getLang('Diskon'),
      'Jumlah'    => $base->getLang('Jumlah'),
      'Tutup'     => $base->getLang('tutup'),
      'No.Reg'    => $base->getLang('No.Reg'),
      'STANGGAL'    => $stanggal,
      'ETANGGAL'    => $etanggal,
      'doctor_id'   => $this->get_var('doctor_id'),
      'RND'     => rand(999, 9999),
      'DATE'      => $base->getLang('Tanggal Registrasi'),
      'TGL_TDK'   => $base->getLang('Tanggal Tindakan'),
    ));

    $this->tpl = $tpl;
  } /*}}}*/

  function _get_date_param($base)/*{{{*/
	  {
		$d = $this->get_var('d',date('d'));
		$m = $this->get_var('m',date('m'));
		$y = $this->get_var('y',date('Y'));
		$d2= $this->get_var('d2',date('d'));
		$m2= $this->get_var('m2',date('m'));
		$y2= $this->get_var('y2',date('Y'));
		return array('start'=>"$y-$m-$d",'end'=>"$y2-$m2-$d2",
			'd'=>$d,'m'=>$m,'y'=>$y,'d2'=>$d2,'m2'=>$m2,'y2'=>$y2);
	  }/*}}}*/
	
	function sub_konsul_dokter_add ($base) /*{{{*/
	{
		#if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$tpl = $base->_get_tpl('konsul_dokter_add.html');

		$regpid = @intval($this->get_var('regpid'));
		$pid = @intval($this->get_var('pid'));

		$get_doc_reg = $base->dbGetOne("SELECT doctor_id FROM regpatient WHERE regpid = ".$regpid);
		$sqld = "SELECT nama, pid FROM list_dokter WHERE is_dead IS FALSE AND is_discharged IS FALSE ORDER BY nama";
    	$rsd = $base->dbQuery($sqld);

    	$tpl->assign(array(
    		'TITLE'		=> $base->getLang('Tambah Konsul Antar Dokter'),
    		'VREGPID'	=> $regpid,
    		'VPID'		=> $pid,
    		'VDOC_REG'	=> $get_doc_reg,
    		'DOK'		=> $base->getLang('Dokter Konsul'),
    		'CBDOK'		=> $rsd->getMenu2('doctor_id', $doctor_id, true, false, 0, 'class="textbox" id="doctor_id" onChange="cekDokter();"'),
    		'NOTE'		=> $base->getLang('Keterangan'),
    		'SAVE'		=> $base->getLang('Simpan'),
    		'CLOSE'		=> $base->getLang('Tutup'),
    		'SID'		=> MYSID,
    	));

		$this->tpl = $tpl;
	} /*}}}*/

	function sub_konsul_dokter_act ($base) /*{{{*/
	{
		#if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$regpid = @intval($this->get_var('regpid'));
		$pid = @intval($this->get_var('pid'));
		$doc_reg = @intval($this->get_var('doc_reg'));
		$doctor_id = @intval($this->get_var('doctor_id'));
		$konsul_note = $this->get_var('konsul_note');
		$user_id = $_SESSION['userdata']->pid;
		$tgl = date('d-m-Y');

		$base->db->BeginTrans();

		$record = array();
		$record['regpid'] = $regpid;
		$record['pid'] = $pid;
		$record['doctor_reg'] = $doc_reg;
		$record['doctor_id'] = $doctor_id;
		$record['konsul_note'] = $konsul_note;
		$record['input_by'] = $record['create_id'] = $record['modify_id'] = $user_id;

		$sql = "SELECT * FROM konsul_dokter WHERE 1 = 2";
		$rs = $base->dbQuery($sql);
		$newsql = $base->db->GetInsertSQL($rs, $record);
		$ok = $base->dbQuery($newsql);

		if ($base->db->debug) {
			$base->db->RollBackTrans();
			die('DEBUG SYSTEM');
		}

		if ($ok) {
			$base->db->CommitTrans();
			die('<script language="javascript">
					window.alert(\'Data Berhasil Diproses !!!\');
					window.opener.location.replace(\'?mod=doctor_list_pasien&tipe=inap&doctor_id='.$doctor_id.'&stanggal_reg='.$tgl.'&etanggal_reg='.$tgl.'\');
					window.close();
				</script>');
		} else {
			$base->db->RollBackTrans();
			die('<script language="javascript">window.alert(\'Data Gagal Diproses !!!\');window.history.back();</script>');
		}
	} /*}}}*/

	function sub_konsul_dokter_delete ($base) /*{{{*/
	{
		#if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

		$kdid = @intval($this->get_var('kdid'));
		$regpid = @intval($this->get_var('regpid'));
		$doctor_id = $base->dbGetOne("SELECT doctor_id FROM konsul_dokter WHERE kdid = ".$kdid);
		$doctor_reg = $base->dbGetOne("SELECT doctor_reg FROM konsul_dokter WHERE kdid = ".$kdid);
		$tgl = date('d-m-Y');

		$base->db->BeginTrans();

		$cek_soap = $base->dbGetOne("SELECT COUNT(kdid) FROM kunjungan_dokter WHERE regpid = $regpid AND pid = ".$doctor_id);

		if ($cek_soap > 0)
			die('<script language="javascript">window.alert(\'Data Tidak Bisa Dihapus, Sudah Ada Inputan SOAP Untuk Dokter Konsul Tersebut !!!\');window.history.back();</script>');

		$sql = "DELETE FROM konsul_dokter WHERE kdid = ".$kdid;
		$ok = $base->dbQuery($sql);

		if ($base->db->debug) {
			$base->db->RollBackTrans();
			die('DEBUG SYSTEM');
		}

		if ($ok) {
			$base->db->CommitTrans();
			die('<script language="javascript">
					window.alert(\'Data Berhasil Dihapus !!!\');
					window.location.replace(\'?mod=doctor_list_pasien&tipe=konsul_dokter&doctor_id='.$doctor_reg.'&stanggal_reg='.$tgl.'&etanggal_reg='.$tgl.'&'.MYSID.'\');
				</script>');
		} else {
			$base->db->RollBackTrans();
			die('<script language="javascript">window.alert(\'Data Gagal Dihapus !!!\');window.history.back();</script>');
		}
	} /*}}}*/

	function HashBPJS($base){
    $uid = $base->dbgetOne("SELECT data FROM configs_rs WHERE confname='user_jkn_bpjs'");
    $timestmp = time();
    $str = $uid."&".$timestmp;
    $secret =  $base->dbgetOne("SELECT data FROM configs_rs WHERE confname='pass_jkn_bpjs'");
    $hasher = base64_encode(hash_hmac('sha256', utf8_encode($str), utf8_encode($secret), TRUE)); //signature;
    return $hasher;
  }

	function _send_request($url, $hashsignature, $uid, $timestmp, $user_key)
	{
    $session = curl_init($url);
    $arrheader =  array(
      'X-cons-id: '.$uid,
      'X-timestamp: '.$timestmp,
      'X-signature: '.$hashsignature,
      'user_key: ' . $user_key,
      'Accept: application/json',
    );

    curl_setopt($session, CURLOPT_HTTPHEADER, $arrheader);
    curl_setopt($session, CURLOPT_RETURNTRANSFER, TRUE);
    $response = curl_exec($session);

    return $response;
  }

  private function _stringDecrypt($key, $string)
  {
      $encrypt_method = 'AES-256-CBC';
      $key_hash = hex2bin(hash('sha256', $key));
      $iv = substr(hex2bin(hash('sha256', $key)), 0, 16);
      $output = openssl_decrypt(base64_decode($string), $encrypt_method, $key_hash, OPENSSL_RAW_DATA, $iv);
      require_once(KCFG_CLASSDIR . 'LZCompressor/LZString.php');
      require_once(KCFG_CLASSDIR . 'LZCompressor/LZReverseDictionary.php');
      require_once(KCFG_CLASSDIR . 'LZCompressor/LZData.php');
      require_once(KCFG_CLASSDIR . 'LZCompressor/LZUtil.php');
      $lz = new \LZCompressor\LZString;
      return $lz::decompressFromEncodedURIComponent($output);
  }

  function get_dokter_dpjp($base, $url, $uid, $user_key)
  {
    $timestamp  = time();
    $response   = $this->_send_request($url, $this->HashBPJS($base), $uid, $timestamp, $user_key);
    $data     	= json_decode($response, true);
    $hasil    	= array();

    $pas = $base->dbgetOne("SELECT data FROM configs_rs WHERE confname='pass_jkn_bpjs'");

    if($data['metadata']['code'] == '1')
    {

    	$key = $uid . $pas . $timestamp;
      $data['response'] = $this->_stringDecrypt($key, $data['response']);

	    if ($data['response'] == '')
	    {
	      die('encrypt gagal');
	    }

	    $dataArr = json_decode($data['response'], true);

      foreach ($dataArr as $key => $value) {
        array_push($hasil, $value);
      }
    }
    return $hasil;
  }

	function sub_setup_charge_doctor($base) {
		// $base->db->debug=true;
		$pid = $this->get_var('pid');
		$find = $base->dbQuery("SELECT c.name_real as last_edit_by, b.last_ptiid_change as last_edit_on, a.name_real, b.ptiid
			FROM person a 
			INNER JOIN emp b ON b.pid = a.pid
			LEFT JOIN person c ON c.pid = b.last_ptiid_change_pid
			WHERE a.pid = '$pid'");

		if($find->EOF) {
			die(json_encode(array(
				'error' => 1,
				'msg' => 'Data Dokter Tersebut Tidak Ditemukan Atau Mungkin Sudah Dihapus'
			)));
		}

		$data['doctor_name'] = $find->fields['name_real'];
		$data['ptiid'] = $find->fields['ptiid'];
		$data['ptiid_penunjang'] = $find->fields['ptiid_penunjang'];
		$data['ptiid_igd'] = $find->fields['ptiid_igd'];

		$sql_tdk2 = "SELECT a.tdkname,a.ptiid
			FROM poly_tdk_list a,poly_tdk_list_sub b,poly_tdk_sub c,doctor_dept d
			where a.ptiid = b.ptiid and b.ptsid = c.ptsid and a.is_del = 'f' and a.is_konsul='t' AND c.did = d.did
			GROUP BY a.tdkname,a.ptiid
			ORDER BY a.tdkname";
		$q = $base->dbQuery($sql_tdk2);
		$d = array();
		$i = 0;
		while(!$q->EOF) {
			$d[$i]['ptiid'] = $q->fields['ptiid'];
			$d[$i]['tdkname'] = $q->fields['tdkname'];
			$i++;
			$q->moveNext();
		}

		$data['consult'] = $d;
		$data['last_edit_by'] = $find->fields['last_edit_by'];
		$data['last_edit_on'] = date('d-m-Y H:i', strtotime($find->fields['last_edit_on']));

		die(json_encode($data));
	}

	function sub_apiSaveChargeDoctor($base) {
		$pid = $this->get_var('pid', '', 'int');
		$ptiid = $this->get_var('ptiid', '', 'int');
		$ptiid = empty($ptiid) ? 'null' : "'$ptiid'";
		// myprint_r($_REQUEST);

		$update = $base->dbQuery("UPDATE emp SET ptiid = $ptiid, last_ptiid_change = NOW(), last_ptiid_change_pid = '{$_SESSION['userdata']->pid}' WHERE pid = '{$pid}'");

		die(json_encode(array('status'=>'ok')));
	}

	function sub_sinkronisasi_kuota_jkn_jadwal_dokter($base) /*{{{*/
	{
		if ($this->get_var('debug') == 't') $base->db->debug = true;
		$sql = "SELECT a.dsid, a.weekday, a.kuota_jkn, a.kuota_non_jkn, b.did, b.bpjs_dept_code
			, c.empid, c.kd_dpjp, a.start_hour, a.start_minute, a.end_hour, a.end_minute
			, COALESCE(NULLIF(a.spare_time, 1), 5) AS spare_time
			, (((a.end_hour * 60 + end_minute) - (a.start_hour * 60 + a.start_minute)) / COALESCE(NULLIF(a.spare_time, 1), 5)) AS total_kuota
		FROM doctor_schedule a
		INNER JOIN department b ON a.did = b.did AND COALESCE(b.bpjs_dept_code, '') <> ''
		INNER JOIN emp c ON a.pid = c.pid AND COALESCE(c.kd_dpjp, 0) <> 0
		WHERE a.is_vip IS NOT TRUE
		ORDER BY a.weekday, b.bpjs_dept_code, a.dsid";
		$rs = $base->dbQuery($sql);

		$sqli = array();

		$referensi = null;
		$last_did = null;
		$last_weekday = null;
		LoadClass('modules.webservice_jknv2');
		$jkn = new webservice_jknv2($base);

		echo '<h1>Sinkronisasi Kuota JKN Pada Jadwal Dokter</h1>';

		while(!$rs->EOF) {
			$kuota_jkn_new = null;
			$kuota_non_jkn_new = null;

			if ($last_did != $rs->fields['did'] || $last_weekday != $rs->fields['weekday']) {
				$plus_days = 7 - date('w') + $rs->fields['weekday'];
				$tanggal_netral = strtotime('+'.$plus_days.' days');
				$tanggal = date('Y-m-d', $tanggal_netral);

				$_REQUEST['poli'] = $rs->fields['bpjs_dept_code'];
				$_REQUEST['tanggal'] = $tanggal;

				$referensi[$rs->fields['did']][$rs->fields['weekday']] = $jkn->sub_refrensi_jadwal_dokter($base, true);				
			}

			$s_curr_jadwal = sprintf('%02d', $rs->fields['start_hour']).":".sprintf('%02d', $rs->fields['start_minute']);
			$e_curr_jadwal = sprintf('%02d', $rs->fields['end_hour']).":".sprintf('%02d', $rs->fields['end_minute']);
			$curr_jadwal = "{$s_curr_jadwal}"."-"."{$e_curr_jadwal}";

			foreach ((array) $referensi[$rs->fields['did']][$rs->fields['weekday']] as $jadwal) {
				if (
					$jadwal['kodedokter'] == $rs->fields['kd_dpjp'] &&
					$jadwal['jadwal'] == $curr_jadwal &&
					($jadwal['kapasitaspasien'] != $rs->fields['kuota_jkn'] || 
					($rs->fields['total_kuota'] - $jadwal['kapasitaspasien']) != $rs->fields['kuota_non_jkn'] ||
					$this->get_var('all') == 't')
				) {
					$jadwal['kapasitaspasien'] = $jadwal['kapasitaspasien'] ?: 0;
					$kuota_jkn_new = $jadwal['kapasitaspasien'];
					$kuota_non_jkn_new = $rs->fields['total_kuota'] - $jadwal['kapasitaspasien'];
				}
			}

			echo '<div style="border: 5px ridge #6BD172; background-color: #B9E9BC; padding: 10px;">';
			myprint_r(array(
				'dsid' => $rs->fields['dsid'],
				'curr_jadwal' => $curr_jadwal,
				'kuota_jkn' => $rs->fields['kuota_jkn'], 
				'total_kuota' => $rs->fields['total_kuota'],
				'kuota_jkn_new' => $kuota_jkn_new,
				'kuota_non_jkn_new' => $kuota_non_jkn_new,
			));
			echo '</div>';

			if ($kuota_jkn_new) {
				$sqli[] = "INSERT INTO doctor_schedule_backup
					SELECT nextval('doctor_schedule_backup_dsbid_seq'), NULL, now(), 'crontab-kuota-jkn', *
					FROM doctor_schedule
					WHERE dsid = {$rs->fields['dsid']}";
				$sqli[] = "UPDATE public.doctor_schedule
					SET spare_time = {$rs->fields['spare_time']}
						, kuota_jkn = {$kuota_jkn_new}
						, kuota_non_jkn = {$kuota_non_jkn_new}
					WHERE dsid = {$rs->fields['dsid']}";
			}

			$last_did = $rs->fields['did'];
			$last_weekday = $rs->fields['weekday'];
			$rs->moveNext();
		}

		if ($base->db->debug) {
			$ret = $base->array_trans_execute($sqli, true);
			myprint_r('ret: '.$ret);
			myprint_r($sqli);
			die('D.E.B.U.G');
		} else {
			$ret = $base->array_trans_execute($sqli);
			myprint_r('ret: '.$ret);
		}

		die('D.E.B.U.G');
	} /*}}}*/

	function sub_doctor_schedule_special_kuota($base) /*{{{*/
	{
		$tpl = $base->_get_tpl('doctor_schedule_special_kuota.html');

		$tgl1 = $this->get_var('tgl1', date('d-m-Y'));
		$tgl2 = $this->get_var('tgl2', date('d-m-Y'));
		$pid = $this->get_var('pid', '', 'int');
		$did = $this->get_var('did', '', 'int');

		$rs_did = $base->dbQuery("SELECT name_formal, did FROM department ORDER BY name_formal");
		$cb_did = $rs_did->GetMenu2('did', $did, true, false, 0, 'id="did"');

		$rs_pid = $base->dbQuery("SELECT nama, pid FROM list_dokter ORDER BY nama");
		$cb_pid = $rs_pid->GetMenu2('pid', $pid, true, false, 0, 'id="pid"');

		$tpl->assign(array(
			'tgl1' => $tgl1,
			'tgl2' => $tgl2,
			'CB_DEPT' => $cb_did,
			'CB_DOCTOR' => $cb_pid,
		));

		$addSQL = " AND a.tanggal::date BETWEEN '{$tgl1}'::date AND '{$tgl2}'::date";

		if ($did != '') $addSQL .= " AND b.did = {$did}";
		if ($pid != '') $addSQL .= " AND b.pid = {$pid}";

		$sql = "SELECT a.*, c.name_formal, d.name_real AS doctor,  e.name_real AS user_input,
				LPAD(b.start_hour::TEXT, 2, '0')||':'||LPAD(b.start_minute::TEXT, 2, '0')
				||' - '||
				LPAD(b.end_hour::TEXT, 2, '0')||':'||LPAD(b.end_minute::TEXT, 2, '0')||' '||
				(CASE WHEN b.is_vip IS TRUE THEN '[Eksekutif]' ELSE '' END) AS schedule
			FROM doctor_schedule_setup_kuota a
			LEFT JOIN doctor_schedule b ON a.dsid = b.dsid
			LEFT JOIN department c ON b.did = c.did 
			LEFT JOIN person d ON b.pid = d.pid
			LEFT JOIN person e ON a.create_id = e.pid
			WHERE 1=1 {$addSQL}
			ORDER BY a.tanggal DESC";
		$rs = $base->dbQuery($sql);

		$tpl->defineDynamicBlock('row');

		if ($rs->EOF) {
			$tpl->assign('row', '<tr><td class="text-danger" align="center" colspan="6">Data tidak ditemukan...</td></tr>');
		}

		while (!$rs->EOF) {
			$no = 1;
			$tpl->assignDynamic('row', array(
				'VNO' => $no++,
				'VDSSKID' => $rs->fields['dsskid'],
				'VTANGGAL' => date('d F Y', strtotime($rs->fields['tanggal'])),
				'VDOC' => $rs->fields['doctor'],
				'VDEPT' => $rs->fields['name_formal'],
				'VSCHEDULE' => $rs->fields['schedule'],
				'VKUOTA_JKN' => $rs->fields['kuota_jkn'],
				'VKUOTA_NON_JKN' => $rs->fields['kuota_non_jkn'],
				'VUSER_INPUT' => $rs->fields['user_input'],
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}

		$this->tpl = $tpl;
	} /*}}}}*/

	function sub_add_doctor_schedule_special_kuota($base) /*{{{*/
	{
		$tpl = $base->_get_tpl('add_doctor_schedule_special_kuota.html');

		$rs_did = $base->dbQuery("SELECT name_formal, did FROM department ORDER BY name_formal");
		$cb_did = $rs_did->GetMenu2('did', $did, true, false, 0, 'id="did"');

		$rs_pid = $base->dbQuery("SELECT nama, pid FROM list_dokter ORDER BY nama");
		$cb_pid = $rs_pid->GetMenu2('pid', $pid, true, false, 0, 'id="pid"');

		$tpl->assign(array(
			'tgl1' => date('d-m-Y'),
			'tgl2' => date('d-m-Y'),
			'CB_DEPT' => $cb_did,
			'CB_DOCTOR' => $cb_pid,
		));

		$this->tpl = $tpl;
	} /*}}}}*/

	function sub_get_data_dsid_json($base) /*{{{*/
	{
		$pid = $this->get_var('pid');
		$did = $this->get_var('did');
		$weekday = $this->get_var('weekday');

		$sql = "SELECT
				c.name_formal||' : '||
				d.name_real||' : '||
				LPAD(a.start_hour::TEXT, 2, '0')||':'||LPAD(a.start_minute::TEXT, 2, '0')
				||' - '||
				LPAD(a.end_hour::TEXT, 2, '0')||':'||LPAD(a.end_minute::TEXT, 2, '0')||' '||
				(CASE WHEN a.is_vip IS TRUE THEN '[Eksekutif]' ELSE '' END) AS schedule
				, a.dsid
			FROM doctor_schedule a
			LEFT JOIN department c ON a.did = c.did 
			LEFT JOIN person d ON a.pid = d.pid
			WHERE 1=1 AND a.pid = $pid AND a.did = $did AND a.weekday = $weekday
			ORDER BY a.start_hour, a.start_minute";
		$rs_dsid = $base->dbQuery($sql);
		$cb_dsid = $rs_dsid->GetMenu2('dsid', $dsid, true, false, 0, 'id="dsid" required');

		die($cb_dsid);
	} /*}}}}*/

	function sub_act_doctor_schedule_special_kuota($base) /*{{{*/
	{
		// if ($this->S['userdata']->pid == 1) $base->db->debug = true;

		$tgl1 = $this->get_var('tgl1');
		$tgl2 = $this->get_var('tgl2');

    $currentDate = strtotime($tgl1);
    $endDate = strtotime($tgl2);

		$rs = $base->dbQuery("SELECT * FROM doctor_schedule_setup_kuota WHERE 1=2");
		$sqli = array();
    while ($currentDate <= $endDate) {
			$tanggal = date('Y-m-d', $currentDate);
			$weekday = date('w', $currentDate);
			$currentDate = strtotime('+1 day', $currentDate);

			if ($this->get_var('weekday') == $weekday) {
				$data = array(
					'dsid' => $this->get_var('dsid'),
					'tanggal' => $tanggal,
					'kuota_jkn' => $this->get_var('kuota_jkn'),
					'kuota_non_jkn' => $this->get_var('kuota_non_jkn'),
					'create_id' => $this->S['userdata']->pid,
					'create_time' => 'now()',
				);

				$rs = $base->dbQuery("SELECT * FROM doctor_schedule_setup_kuota
					WHERE dsid = {$data['dsid']} AND tanggal::date = '{$tanggal}'::date");

				if ($rs->EOF) {
					$sqli[] = $base->db->GetInsertSQL($rs, $data);
				} else {
					$sqli[] = $base->db->GetUpdateSQL($rs, $data);
				}
			}
    }

		if ($base->db->debug) {
			myprint_r($sqli);
			$ok = $base->array_trans_execute($sqli, true);
			echo 'ErrorMsg: ' . $ok;
			die('DEBUG');
		}

		$ok = $base->array_trans_execute($sqli, $base->db->debug);

		if ($ok != '') {
			echo 'Error: ' . $ok;
			die();
		}

		die('<script>window.opener.location.reload();window.close();</script>');
	} /*}}}}*/

	function sub_delete_doctor_schedule_special_kuota($base) /*{{{*/
	{
		// if ($this->S['userdata']->pid == 1) $base->db->debug = true;

		$dsskid = $this->get_var('dsskid');
		$base->db->beginTrans();

		$ok = $base->dbQuery("DELETE FROM doctor_schedule_setup_kuota WHERE dsskid = $dsskid");

		if ($base->db->debug) {
			$base->db->rollbackTrans();
			die('DEBUG');
		}

		if (!$ok) {
			echo 'Error : ' . $base->db->errormsg();
			$base->db->rollbackTrans();
			die();
		} else {
			$base->db->commitTrans();
		}

		die('<script>history.back(-1);</script>');
	} /*}}}}*/


	function sub_sync_doctor_schedule_vip_bulk($base)
	{
		$dsid_param = $this->get_var('dsid');
		if (!$dsid_param) {
			die('dsid kosong');
		}

		// dsid bisa: 1,2,3
		$arr_dsid = array_filter(array_map('intval', explode(',', $dsid_param)));
		if (count($arr_dsid) == 0) {
			die('dsid tidak valid');
		}

		/* =============================
		 * SET CONFIG API
		 * ============================= */
		$config = $this->set_config_api_upload($base);
		$rsid   = $config['rsid_v2'];
		$token  = $config['token_v2'];

		$arr_data = [
			'rskey' => $token,
			'rsid'  => $rsid,
			'data'  => []
		];

		foreach ($arr_dsid as $dsid) {

			/* =============================
			 * 1. UPDATE LOKAL (VIP = true)
			 * ============================= */
			$base->dbQuery("
	    UPDATE doctor_schedule
	    SET is_vip = 't'
	    WHERE dsid = {$dsid}
	");

	/* =============================
	 * 2. AMBIL DATA TERBARU
	 * ============================= */
	$rs = $base->dbQuery("
	    SELECT *
	    FROM doctor_schedule
	    WHERE dsid = {$dsid}
	");

	if ($rs->EOF) {
	    continue;
	}

	/* =============================
	 * 3. SIAPKAN PAYLOAD (FULL)
	 * ============================= */
	$data = [];
	$data['dsid']         = $rs->fields['dsid'];
	$data['pid']          = $rs->fields['pid'];
	$data['did']          = $rs->fields['did'];
	$data['weekday']      = $rs->fields['weekday'];
	$data['start_hour']   = $rs->fields['start_hour'];
	$data['end_hour']     = $rs->fields['end_hour'];
	$data['start_minute'] = $rs->fields['start_minute'];
	$data['end_minute']   = $rs->fields['end_minute'];
	$data['created_id']   = $rs->fields['create_id'];
	$data['create_time']  = 'NOW()';
	$data['rsid']         = $rsid;
	$data['tipe']         = $rs->fields['tipe'];
	$data['is_vip']       = 't';
	$data['is_active']    = $rs->fields['is_active'];

	$arr_data['data'][] = $data;
    }

    if (count($arr_data['data']) == 0) {
	die('tidak ada data yang dikirim');
    }

    /* =============================
     * 4. PUSH KE MOBILE (EXISTING)
     * ============================= */
    $json_data = json_encode($arr_data);
    $result = $this->sub_PushApi(
	$base,
	'/push/hospital_save_skedul_dokter',
	'add',
	$json_data
    );

    echo '<pre>';
    echo "TOTAL DSID: " . count($arr_data['data']) . "\n";
    echo "RESULT:\n";
    print_r(json_decode($result, true));
    echo '</pre>';
}

function sub_sync_bulk_schedule_mobile($base) {
	// 1. SETTING CONFIG
	$config = $this->set_config_api_upload($base);
	$rsid = $config['rsid_v2'];
	$token = $config['token_v2'];

	// Array untuk menampung log/hasil
	$log_sync = [
		'active_success' => 0,
		'active_failed' => 0,
		'delete_success' => 0,
		'delete_failed' => 0
	];

	// Ambil daftar dsid untuk pengecekan status autocharge
	$arr_dsid_str = $base->dbGetOne("SELECT string_agg(d.dsid::text,';') as arr_dsid
		from poly_tdk_list a
		left join poly_tdk_list_sub b on b.ptiid = a.ptiid
		left join poly_tdk_sub c on b.ptsid = c.ptsid
		left join doctor_schedule d on d.did = c.did
		left join person f ON f.pid = d.pid
		where a.is_autocharge is true
		and a.ptiid not in (select x.ptiid
		from poly_tdk_tarif  x
		join poly_tdk_list y on (y.ptiid = x.ptiid and y.is_autocharge is true)
		where x.tarif_tdk > 0
		and x.is_active is true
		and x.periode_start <= now()
		and x.ttid = f.ttid
		group by x.ptiid
	)
	and a.is_del is not true");
	$arr_dsid_autocharge = $arr_dsid_str ? explode(';', $arr_dsid_str) : [];

	// TAHAP 1: SYNC DATA AKTIF & UPDATE DARI TABEL REGULER
	$sql_active = "SELECT * FROM doctor_schedule";
	$rs_active = $base->dbQuery($sql_active);

	$payload_active = [];
	while (!$rs_active->EOF) {
		$rec = $rs_active->fields;

		$data = [];
		$data['dsid']         = $rec['dsid'];
		$data['pid']          = $rec['pid'];
		$data['did']          = $rec['did'];
		$data['weekday']      = $rec['weekday'];
		$data['start_hour']   = $rec['start_hour'];
		$data['end_hour']     = $rec['end_hour'];
		$data['start_minute'] = $rec['start_minute'];
		$data['end_minute']   = $rec['end_minute'];
		$data['created_id']   = isset($rec['create_id']) ? $rec['create_id'] : (isset($rec['created_id']) ? $rec['created_id'] : 1);
		$data['create_time']  = 'NOW()';
		$data['rsid']         = $rsid;
		$data['tipe']         = isset($rec['tipe']) ? $rec['tipe'] : '';
		$data['is_vip']       = $rec['is_vip'];
		$data['is_active']    = $rec['is_active'];

		// Pengecekan status autocharge
		if (in_array($rec['dsid'], $arr_dsid_autocharge)) {
			$data['status'] = 'f';
		} else {
			$data['status'] = $rec['status'];
		}

		$payload_active[] = $data;
		$rs_active->MoveNext();
	}

	// Eksekusi payload active dengan memecahnya (chunk) per 50 data
	$chunks_active = array_chunk($payload_active, 50);
	foreach ($chunks_active as $chunk) {
		$arr_data = ['rskey' => $token, 'rsid' => $rsid, 'data' => $chunk];
		$json_data = json_encode($arr_data);

		$result_push = $this->sub_PushApi($base, '/push/hospital_save_skedul_dokter', 'add', $json_data);
		$value = json_decode(json_encode($result_push), true);

		// --- BAGIAN YANG DIPERBAIKI ---
		$is_success = false;
		if (isset($value[0]['success']) && $value[0]['success'] == true) {
			$is_success = true;
		} elseif (isset($value['success']) && $value['success'] == true) {
			$is_success = true;
		}

		if ($is_success) {
			$log_sync['active_success'] += count($chunk);
		} else {
			$log_sync['active_failed'] += count($chunk);
			echo "<br><b>Error Active Sync:</b> "; print_r($value);
		}
		// -------------------------------
	}


	// TAHAP 2: SYNC DATA DELETE DARI TABEL BACKUP
	// Mencari data di tabel backup yang sudah TIDAK ADA di tabel doctor_schedule
	// Menggunakan DISTINCT ON (dsid) untuk mengambil backup terakhir jika ter-backup berkali-kali
	$sql_delete = "SELECT DISTINCT ON (dsid) *
		FROM doctor_schedule_backup
		WHERE dsid NOT IN (SELECT dsid FROM doctor_schedule)
		ORDER BY dsid, delete_time DESC";
	$rs_delete = $base->dbQuery($sql_delete);

	$payload_delete = [];
	while (!$rs_delete->EOF) {
		$rec = $rs_delete->fields;

		$data = [];
		$data['dsid']         = $rec['dsid'];
		$data['pid']          = $rec['pid'];
		$data['did']          = $rec['did'];
		$data['weekday']      = $rec['weekday'];
		$data['start_hour']   = $rec['start_hour'];
		$data['end_hour']     = $rec['end_hour'];
		$data['start_minute'] = $rec['start_minute'];
		$data['end_minute']   = $rec['end_minute'];
		$data['created_id']   = isset($rec['create_id']) ? $rec['create_id'] : 1;
		$data['create_time']  = 'NOW()';
		$data['status']       = isset($rec['status']) ? $rec['status'] : 'f';
		$data['rsid']         = $rsid;
		$data['tipe']         = isset($rec['tipe']) ? $rec['tipe'] : '';

		// FLAG UTAMA UNTUK DELETE KE MOBILE
		$data['delete']       = 1;

		$payload_delete[] = $data;
		$rs_delete->MoveNext();
	}

	// Eksekusi payload delete dengan chunk per 50 data
	$chunks_delete = array_chunk($payload_delete, 50);
	foreach ($chunks_delete as $chunk) {
		$arr_data = ['rskey' => $token, 'rsid' => $rsid, 'data' => $chunk];
		$json_data = json_encode($arr_data);

		$result_push = $this->sub_PushApi($base, '/push/hospital_save_skedul_dokter', 'add', $json_data);
		$value = json_decode(json_encode($result_push), true);

		$is_success = false;
		if (isset($value[0]['success']) && $value[0]['success'] == true) {
			$is_success = true;
		} elseif (isset($value['success']) && $value['success'] == true) {
			$is_success = true;
		}

		if ($is_success) {
			$log_sync['delete_success'] += count($chunk);
		} else {
			$log_sync['delete_failed'] += count($chunk);
			echo "<br><b>Error Delete Sync:</b> "; print_r($value);
		}
		// -------------------------------
	}

	// RESULT / OUTPUT
	echo "<h3>Hasil Bulk Sync Mobile</h3>";
	echo "<ul>";
	echo "<li><b>Data Aktif / Update tersinkronisasi:</b> {$log_sync['active_success']} Sukses, {$log_sync['active_failed']} Gagal</li>";
	echo "<li><b>Data Delete (Dari Backup) tersinkronisasi:</b> {$log_sync['delete_success']} Sukses, {$log_sync['delete_failed']} Gagal</li>";
	echo "</ul>";

	die();
}

}
?>
