<?php
/**
 * dadan 	doohon@gmail.com
 * build 	2005-03-04 
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class pengeluaran extends kasir
{
        var $tpl = "";
        var $modname = "pengeluaran";
        var $page_msg = "";

        //parameter 'base' is a caller class that extends base class
    function pengeluaran(&$base,$submenu="")/*{{{*/
    {
      if (!defined("BASE_LOADED")) die("pengeluaran: base class not loaded");

     //run parent's constructor
     $this->Modules();

      if (method_exists($this,"sub_$submenu"))
      {
        $func = "sub_$submenu";
        $this->$func($base);
      }
      else htmldie("pengeluaran: no submenu '$submenu' function");
      return $this;
    }/*}}}*/
	
	function sub_pengeluaran_submenu($base)/*{{{*/
	{
		$tpl = $base->_get_tpl("top_menu_sub2.html");
		$tpl->Assign(array(
		  'SUBMODULENAME' => $this->modname));
		
		$tpl->defineDynamicBlock('lst');
		$menus = array(
					$base->getLang('Cari Pengeluaran') => '?mod=kasir_pengeluaran&cmd=pengeluaran_cari&' . SID,
					$base->getLang('Tambah Pengeluaran') => '?mod=kasir_pengeluaran&cmd=pengeluaran_add_edit&' . SID,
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
	
    function sub_controller($base)/*{{{*/
    {
        $submenu = $this->get_var('cmd');
        if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
        {
          $func = "sub_$submenu";
          $this->$func($base);
        }
        else return $this->sub_pengeluaran_cari($base);
    }/*}}}*/
		
	function sub_pengeluaran_cari($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('pengeluaran_cari.html');
		//die('test');
		$dp = new dateparse;
		if(!empty($this->P))
		{
			$date1[0] = $this->P['y'];
			$date1[1] = $this->P['m'];
			$date1[2] = $this->P['d'];
			$date2[0] = $this->P['yy'];
			$date2[1] = $this->P['mm'];
			$date2[2] = $this->P['dd'];
			$tgl_cari1 = $date1[0]."-".$date1[1]."-".$date1[2];
			$tgl_cari2 = $date2[0]."-".$date2[1]."-".$date2[2];
		}
		else
		{
			$date1[0] = $date2[0] = date('Y');
			$date1[1] = $date2[1] = date('m');
			$date1[2] = $date2[2] = date('d');
		}				
		$tpl->assign(array(
			'D'			=> $dp->get_combo_option_date($date1[2]),
			'M'			=> $dp->get_combo_option_month_long($date1[1]),
			'Y'			=> $dp->get_combo_option_year($date1[0],$date1[0]-5,$date1[0]+3),
			'DD'			=> $dp->get_combo_option_date($date2[2]),
			'MM'			=> $dp->get_combo_option_month_long($date2[1]),
			'YY'			=> $dp->get_combo_option_year($date2[0],$date2[0]-5,$date2[0]+3),
			'Pencarian'=>$base->getlang('Pencarian'),
			'Dari'=>$base->getlang('Dari'),
			'Sampai'=>$base->getlang('Sampai'),
			'Cari'=>$base->getlang('Cari'),
		));
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_pengeluaran_list($base)/*{{{*/
	{
		#print_r($this->P);
		#$base->db->debug = true;
		$print = $this->get_var('print');
		if($print=='yes')
			$tpl = $base->_get_tpl('pengeluaran_list_print.html');
		else
			$tpl = $base->_get_tpl('pengeluaran_list.html');
			
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;

		$date1[0] = $this->P['y'];
		$date1[1] = $this->P['m'];
		$date1[2] = $this->P['d'];
		$date2[0] = $this->P['yy'];
		$date2[1] = $this->P['mm'];
		$date2[2] = $this->P['dd'];
		$tgl_cari1 = $date1[0]."-".$date1[1]."-".$date1[2];
		$tgl_cari2 = $date2[0]."-".$date2[1]."-".$date2[2];
		if($print=='yes')
		{
			$tgl_cari1 = $this->get_var('start');
			$tgl_cari2 = $this->get_var('end');
		}
		$sql = "SELECT a.*
				,(SELECT name_real FROM person WHERE pid=a.create_id) as petugas
				,(SELECT COALESCE(SUM(x.amount),0) FROM kasir_pengeluaran_kembali x WHERE x.kpid=a.kpid) AS jumlah_kembali
				FROM kasir_pengeluaran a ";
		if(!empty($this->P) || $print=='yes')$sql .= " WHERE date(a.tanggal) BETWEEN '".$tgl_cari1."' AND '".$tgl_cari2."'";
			
		$sql .=	"ORDER BY a.kpid desc";//echo $sql;
        
#		echo $sql;
		//JUMLAH total query tanpa limit
		//$sql_sum = "SELECT SUM(jumlah) as all_keluar, SUM(jumlah_kembali) as all_kembali FROM(".$sql.")x";
		$sql_sum = "SELECT 	SUM(jumlah) as all_keluar
												,SUM(jumlah_kembali) as all_kembali 
								FROM(".$sql.")x";
		$rs_sum  = $base->dbQuery($sql_sum);
		
		$rss = $rs = $base->dbquery($sql);
		$count_row= $rss->RecordCount();

		$p = new TeraNavbar($base);
		$base->kcfg['maxnum'] = 40;
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$l= "";
		$links = $p->getlinks("all","on");

		// count total pages
		$tr = $p->total_records;
		$mod_tr = $tr % $base->kcfg['maxnum'];
		$sisa = ($mod_tr!=0)?1:0;
		$pages = (($tr-$mod_tr) / $base->kcfg['maxnum']) + $sisa;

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
		if($rs->EOF)
		{
			$tpl->assign('row', '<tr align="center" bgcolor="#CCCCCC"><td colspan="10">No Data Found</td></tr>');
		}
		$no = 1;
		while(!$rs->EOF)
		{
			$tgl = explode(" ",$rs->fields['tanggal']);
			//$edit  = '<a href="?mod=kasir_pengeluaran&cmd=pengeluaran_add_edit&kpid='.$rs->fields['kpid'].'&'.MYSID.'" title="Edit"><img src="images/documents.gif" border="0"></a>';
			$view  = '<a href="?mod=kasir_pengeluaran&cmd=pengeluaran_view&kpid='.$rs->fields['kpid'].'&'.MYSID.'" title="View"><img src="images/documents.gif" border="0"></a>';
			$hapus = '<a href="?mod=kasir_pengeluaran&cmd=pengeluaran_delete&kpid='.$rs->fields['kpid'].'&'.MYSID.'" title="'.$base->getLang('Hapus').'" onclick="return window.confirm(\''.$base->getLang('Hapus').' ?\');"><img src="images/cancel_admission.gif" border="0"></a>';
			
			$tot_keluar += $rs->fields['jumlah'];
			$tot_kembali += $rs->fields['jumlah_kembali'];
			
			if(@intval($rs->fields['penerima']) < 0)
				$penerima = $base->dbgetone('SELECT name_real FROM person WHERE pid = '.$rs->fields['penerima']);
			else
				$penerima = $rs->fields['penerima'];
			
			$tpl->assignDynamic('row',array(
				'VNO'		=> $no,
				'VNO_KPID'	=> $rs->fields['kpid'],
				'VTGL'		=> $dp->isodate2string($tgl[0]),
				'VOP'		=> $rs->fields['petugas'],
				'VPEN'		=> $penerima,
				'VJUM'		=> $this->format_money($base,$rs->fields['jumlah']),
				'VJUM_KEM'	=> $this->format_money($base,$rs->fields['jumlah_kembali']),
				'VJUM_R'	=> $this->format_money($base,$rs->fields['jumlah'] - $rs->fields['jumlah_kembali']),
				'VKET'		=> $rs->fields['kepentingan'],
				'VFUNGSI'	=> $view."&nbsp;".$hapus,
			));
			$tpl->parseConcatDynamic('row');
#			if($no >= 40)
				$rs->movenext();

			$no++;
		}
		$location = $base->dbGetOne("SELECT data FROM configs WHERE confname='city'");
		$now = date("d M Y");
		$tpl->assign(array(
			'ADD'	=> $base->getLang('Tambah'),
			'VTOTKEL'	=> $this->format_money($base,$tot_keluar),
			'VTOTKEM'	=> $this->format_money($base,$tot_kembali),
			'VTOTR'		=> $this->format_money($base,$tot_keluar - $tot_kembali),
			'VALLKEL'	=> $this->format_money($base,$rs_sum->fields['all_keluar']),
			'VALLKEM'	=> $this->format_money($base,$rs_sum->fields['all_kembali']),
			'VALLR'		=> $this->format_money($base,$rs_sum->fields['all_keluar'] - $rs_sum->fields['all_kembali']),
			'VLOC'		=> $location,
			'VNOW'		=> $now,
			'PAGE'		=> $this->get_var('row')=='' ? 1 : $this->get_var('row')+1,
			'PAGES'		=> $pages,
			'Pengeluaran_Kasir'		=>$base->getLang('pengeluaran kasir'),
			'No.Pengeluaran'		=>$base->getLang('no pengeluaran'),
			'Tanggal'				=>$base->getLang('tanggal'),
			'Petugas'				=>$base->getLang('petugas'),
			'Penerima'				=>$base->getLang('penerima'),
			'Jml_keluar'			=>$base->getLang('jumlah keluar'),
			'Jumlah_Kembali'		=>$base->getLang('jml kembali'),
			'Total_halaman_ini'		=>$base->getLang('total hal ini'),
			'Total_hasil_pencarian'	=>$base->getLang('total hasil pencarian'),
			'Jumlah'				=>$base->getLang('jumlah'),
			'Kepentingan'			=>$base->getLang('kepentingan'),
			'Fungsi'				=>$base->getLang('fungsi'),
			'Halaman'				=>$base->getLang('halaman'),
			'dari'					=>$base->getLang('dari')
		));
		$this->tpl = $tpl;
	}/*}}}*/
	function sub_pengeluaran_view($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('pengeluaran_view.html');
		$kpid = $this->get_var('kpid');
		$dp = new dateparse;
		$sql = "SELECT a.* 
				,(SELECT name_real FROM person WHERE pid=a.create_id) as petugas
				,(SELECT COALESCE(SUM(x.amount),0) FROM kasir_pengeluaran_kembali x WHERE x.kpid=a.kpid) AS jumlah_kembali
				FROM kasir_pengeluaran a WHERE a.kpid=".$kpid;
		$rs = $base->dbQuery($sql);

		$this->assign_static_pengeluaran($base,$tpl);

		$title_f 	= "VIEW";
		$date 		= explode(" ",$rs->fields['tanggal']);
		$petugas 	= $rs->fields['petugas'];
		$penerima 	= $rs->fields['penerima'];
		$kepentingan = $rs->fields['kepentingan'];
		$jumlah 	= $this->format_money($base,$rs->fields['jumlah']);
		$action 	= "?mod=kasir_pengeluaran&cmd=pengeluaran_add_edit&kpid=".$kpid."&".MYSID;
		$action2 	= "?mod=kasir_pengeluaran&cmd=pengembalian&kpid=".$kpid."&".MYSID;
		$tpl->assign(array(
			'ACTION'					=> $action,
			'ACTION2'					=> $action2,
			'VNO_KPID'				=> $rs->fields['kpid'],
			'TITLE_F'					=> $base->getLang('FORM '.$title_f),
			'VPETUGAS'				=> $petugas,
			'VTANGGAL'				=> $dp->isodate2string($date[0]),
			'VPENERIMA'				=> $penerima,
			'VKEPENTINGAN'		=> $kepentingan,
			'VJUMLAH'					=> 'Rp. '.$jumlah,
			'VJUMLAH_KEMBALI'	=> 'Rp. '.$this->format_money($base,$rs->fields['jumlah_kembali']),
			
			'SAVE'			=> 'Edit '.$base->getLang('Pengeluaran'),
			'RETURN'			=> 'Edit '.$base->getLang('Pengembalian'),
			'CLOSE'			=> $base->getLang('Kembali'),
		));
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_pengembalian($base) /*{{{*/
	{
		$tpl = $base->_get_tpl('pengembalian.html');
		$kpid = $this->get_var('kpid');
		$sql = "SELECT * FROM kasir_pengeluaran WHERE kpid=".$kpid;
		$rs  = $base->dbQuery($sql);
		$this->assign_static_pengeluaran($base,$tpl);
		
		$sql = "SELECT b.name_real,a.pid
						FROM   web_users a, person b
						WHERE  a.pid=b.pid AND a.pid <= 1
						ORDER BY b.name_real";
		$rsu = $base->dbQuery($sql);
		$user_id = $_SESSION['userdata']->pid;
		$cbu = $rsu->GetMenu2('user_id',$user_id,$blank1stItem=true,$multiple=false,$size=0, $selectAttr='disabled');
		$cbu .= '<input type="hidden" name="user_id" value="'.$user_id.'">';
		
		$tpl->assign(array(
			'VNO_KPID'		=> $kpid,
			'VINT_JUMLAH'	=> round($rs->fields['jumlah'],0),
			'VJUMLAH'			=> $this->format_money($base,$rs->fields['jumlah']),
			'VPENERIMA_KEMBALI'	=> $cbu,
			'VJUMLAH_KEMBALI'		=> @intval($rs->fields['jumlah_kembali']),
			
			'KETERANGAN'	=> $base->getLang('Keterangan'),
			'PENERIMA_KEMBALI'	=> $base->getLang('Petugas'),
			'SAVE'					=> $base->getLang('Simpan'),
			'CLOSE'					=> $base->getLang('Batal'),
			'ACTION'				=> "?mod=kasir_pengeluaran&cmd=pengembalian_act&kpid=".$kpid."&".MYSID,
			'TITLE_F'				=> 'Edit '.$base->getLang('Pengembalian'),
		));
		$this->tpl = $tpl;
	} /*}}}*/
	
	function sub_pengembalian_act($base) /*{{{*/
	{
		/****************kalo balikinnya nol ga usah masuk db***************/
		if(@intval($this->get_var('amount'))==0)
			die("<script language='javascript'>window.location.replace('?mod=kasir_pengeluaran&cmd=pengeluaran_view&kpid=".$kpid."&".MYSID."');</script>");
		/*******************************************************************/
		
		#$base->db->debug = true;
		$kpid = $this->get_var('kpid');
		
		$record['kpid'] 			= $kpid;
		$record['user_id'] 		= $this->P['user_id'];
		$record['create_id']	= $_SESSION['userdata']->pid;
		$record['keterangan']	= $this->P['keterangan'];
		$record['amount'] 		= @intval($this->P['amount']);
		
		$sql = "SELECT * FROM kasir_pengeluaran_kembali WHERE 1=2";
		$rs  = $base->dbQuery($sql);
		$sqli = $base->db->getInsertSql($rs, $record);
		
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		
		$ok = $base->dbQuery($sqli);
		
		if($base->db->debug)
		{
			$base->db->rollBackTrans();
			die('END OF DEBUG');
		}
		if(!$ok)
			$base->db->rollBackTrans();
		else
			$base->db->commitTrans();
		
		die("<script language='javascript'>window.location.replace('?mod=kasir_pengeluaran&cmd=pengeluaran_view&kpid=".$kpid."&".MYSID."');</script>");
	} /*}}}*/
	
	function sub_pengeluaran_add_edit($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('pengeluaran_add_edit.html');
		$kpid = $this->get_var('kpid');
		$dp = new dateparse;
		if($kpid == '')// add new
		{
			//$new_kpid = $base->dbGetOne("SELECT NEXTVAL('public.kasir_pengeluaran_kpid_seq'::text)");
			$new_kpid = 'Generated';
			$no_kpid = $new_kpid;
			$title_f = "".$base->getLang('TAMBAH')."";
			$petugas = $_SESSION['userdata']->real_name;
			$date[0] = date('Y');
			$date[1] = date('m');
			$date[2] = date('d');
			$action = "?mod=kasir_pengeluaran&cmd=pengeluaran_act&new_kpid=".$new_kpid."&".MYSID;
		}
		else// edit
		{
			$no_kpid = $kpid;
			$sql = "SELECT a.* 
					,(SELECT name_real FROM person WHERE pid=a.create_id) as petugas
					FROM kasir_pengeluaran a WHERE a.kpid=".$kpid;
			$now_pid = $_SESSION['userdata']->pid;
			$create_id = $rs->fields['create_id'];
			if($now_pid != $create_id && $_SESSION['userdata']->is_admin != 't')
			{
				die("<script language='javascript'>window.alert('Proses Edit Tidak Di Ijinkan!');window.location.replace('?mod=kasir_pengeluaran&cmd=pengeluaran_list&".MYSID."');</script>");
			}
			$rs  = $base->dbQuery($sql);		
			$title_f = "EDIT";
			$date 		= explode(" ",$rs->fields['tanggal']);
			$date 		= explode("-",$date[0]);
			$petugas_id 	= $rs->fields['petugas_id'];
			$peminjam_id 	= $rs->fields['peminjam_id'];
			$dept_id_peminjam 	= $rs->fields['dept_id_peminjam'];
			$kepentingan = $rs->fields['kepentingan'];
			$jumlah 	= round($rs->fields['jumlah'],0);
			$action 	= "?mod=kasir_pengeluaran&cmd=pengeluaran_act&kpid=".$kpid."&".MYSID;
		}
		$this->assign_static_pengeluaran($base,$tpl);
		
		/*--- peminjam ---*/
		$sql = "SELECT b.name_real,a.pid
						FROM   emp a, person b
						WHERE  a.pid=b.pid AND a.pid <= 1
						ORDER BY b.name_real";
		$rsp = $base->dbQuery($sql);
		$cbp = $rsp->GetMenu2('petugas_id',$petugas_id,$blank1stItem=true,$multiple=false,$size=0, $selectAttr='');
		/*--- department peminjam ---*/
		$sql = "SELECT a.dccname,a.dccid
						FROM   dept_cost_center a
						ORDER  BY a.dccname";
		$rsd = $base->dbQuery($sql);
		$cbd = $rsd->GetMenu2('dept_id_peminjam',$dept_id_peminjam,$blank1stItem=true,$multiple=false,$size=0, $selectAttr='');
		
		$tpl->assign(array(
			'ACTION'		=> $action,
			'VNO_KPID'		=> $no_kpid,
			'TITLE_F'		=> $base->getLang('FORM '.$title_f),
			'VPETUGAS'		=> $petugas,
			'DD'			=> $dp->get_combo_option_date($date[2]),
			'MM'			=> $dp->get_combo_option_month_long($date[1]),
			'YY'			=> $dp->get_combo_option_year($date[0],$date[0]-1,$date[0]+1),
			'VPENERIMA'		=> $penerima,
			'VPEMINJAM'		=> $cbp,
			'VDEPARTMENT'		=> $cbd,
			'VKEPENTINGAN'	=> $kepentingan,
			'VJUMLAH'		=> $jumlah,
			'SAVE'			=> $base->getLang('Simpan'),
			'CLOSE'			=> $base->getLang('Batal'),			
		));
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_pengeluaran_act($base)/*{{{*/
	{
		$kpid = $this->get_var('kpid');
		$rec['penerima'] 	= $this->P['petugas_id'];  //penerima
		$rec['kepentingan'] = $this->P['kepentingan'];
		$rec['jumlah'] 		= $this->P['jumlah'];
		if($kpid == '')// add
		{
			#$rec['kpid']		= $this->get_var('new_kpid');
			$rec['tanggal'] 	= $this->P['yy']."-".$this->P['mm']."-".$this->P['dd'];
			$rec['create_id']	= $_SESSION['userdata']->pid;
			$rec['modify_id']	= $_SESSION['userdata']->pid;
			$sql = "SELECT * FROM kasir_pengeluaran WHERE 1=2";
			$rs = $base->dbQuery($sql);
			$sqli[0] = $base->db->getInsertSql($rs,$rec);
		}
		else
		{
			$rec['tanggal'] 	= $this->P['yy']."-".$this->P['mm']."-".$this->P['dd'];
			$rec['modify_id']	= $_SESSION['userdata']->pid;		
			$sql = "SELECT * FROM kasir_pengeluaran WHERE kpid=".$kpid;
			$rs = $base->dbQuery($sql);
			$sqli[0] = $base->db->getUpdateSql($rs,$rec);
		}
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		foreach($sqli as $k => $v)
		{
			$ok = $base->dbQuery($v);
			if(!$ok)
			{
				die("sql error :<br>".$v);
				break;
			}
			
		}
		if(!$ok)
		{
			$base->db->rollbackTrans();
		}
		else
		{
			$base->db->commitTrans();
		}
		$base->kcfg['soft_error'] = false;
		die("<script language='javascript'>window.alert('".$base->getLang('Data Berhasil Masuk')."');window.location.replace('?mod=kasir_pengeluaran&cmd=pengeluaran_cari&".MYSID."');</script>");
	} /*}}}*/
	
	function sub_pengeluaran_delete($base)/*{{{*/
	{
		$kpid = $this->get_var('kpid');
		$now_pid = $_SESSION['userdata']->pid;
		$create_id = $base->dbGetOne('SELECT create_id FROM kasir_pengeluaran WHERE kpid='.$kpid);
		if($now_pid == $create_id || $_SESSION['userdata']->is_admin == 't')
		{
			$sql = "DELETE FROM kasir_pengeluaran WHERE kpid=".$kpid;
			$ok  = $base->dbQuery($sql);
			if(!$ok)
			{
				echo "<script language='javascript'>window.alert('".$base->getLang('Proses Penghapusan Gagal')."!');</script>";
			}
		}
		else
		{
			echo "<script language='javascript'>window.alert('".$base->getLang('Proses Penghapusan Tidak di Ijinkan')."!');</script>";
		}
		die("<script language='javascript'>window.location.replace('?mod=kasir_pengeluaran&cmd=pengeluaran_list&".MYSID."');</script>");
	}/*}}}*/
	
	function assign_static_pengeluaran($base,&$tpl)
	{
		$tpl->assign(array(
			'TITLE'			=> $base->getLang('Pengeluaran Kasir'),
			'NO_KPID'		=> $base->getLang('No Pengeluaran'),
			'PETUGAS'		=> $base->getLang('Petugas'),
			'TANGGAL'		=> $base->getLang('Tanggal'),
			'PENERIMA'		=> $base->getLang('Nama Penerima'),
			'KEPENTINGAN'	=> $base->getLang('Untuk Kepentingan'),
			'JUMLAH'		=> $base->getLang('Jumlah Keluar'),
			'JUMLAH_KEMBALI'=> $base->getLang('Jumlah pengembalian'),
		));
	}
}
?>
