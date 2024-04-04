<?php
/**
  * @author Jaya <jaya_studiocs@yahoo.com>
  * Edited By Jaya
  * last: Wed Jan 21 11:01:44 WIB 2004
*/
loadClass('dateparse');
class mcu_perusahaan extends mcu
{
  var $modname = 'mcu_perusahaan';
    function mcu_perusahaan(&$base,$submenu="")/*{{{*/
    {
		if (!defined("BASE_LOADED")) die("mcu_perusahaan: base class not loaded");
	
		//run parent's constructor
		$this->modules();
	
		if (method_exists($this,"sub_$submenu"))
		{
		  $func = "sub_$submenu";
		  $this->$func($base);
		}
		else htmldie("mcu_perusahaan: no submenu '$submenu' function");
		return $this;
    }/*}}}*/
	
	function sub_controller($base)/*{{{*/
    {
		$submenu = $this->Q['cmd'];
		if (method_exists($this,"sub_$submenu"))
		{
		  $func = "sub_$submenu";
		  $this->$func($base);
		}
		else htmldie("mcu_perusahaan: no submenu '$submenu' function");
		return $this;
    }/*}}}*/
	
	function sub_list_registrasi_perusahaan($base) /*{{{*/
	{
		$cari	= $this->get_var('cari');
		$status	= $this->get_var('status','buka');
		
		$tpl = $base->_get_tpl('list_mcu_perusahaan.html');
		$tpl->defineDynamicBlock('row');		
		
		$tpl->assign(array(
			'CARI'		=>	$base->getlang('Cari'),
			'FIRM'		=>	$base->getlang('Nama Perusahaan'),
			'STATUS'	=>	$base->getlang('Status'),
			'BUKA'		=>	$base->getlang('Buka'),
			'TUTUP'		=>	$base->getlang('Tutup'),
			'VCARI'		=> 	$cari,
			'VBUKA'		=>  ($status=='buka') ? 'checked="checked"' : '',
			'VTUTUP'	=>  ($status=='buka') ? '' : 'checked="checked"',
		));
		
		$sql = "SELECT 	a.*,b.ifirm_name 
						,(SELECT COUNT(x.mcfdid) FROM mcu_firm_d x WHERE mcfid=a.mcfid) AS total_konfir
						,(SELECT COUNT(x.mpapid) FROM mcu_pasien_perusahaan x WHERE mcfid=a.mcfid) AS total_belum
				FROM 	mcu_firm a, insurance_firm b
				WHERE	a.ifirm_id=b.ifirm_id AND LOWER(b.ifirm_name) LIKE LOWER('%{$cari}%') AND is_closed = '".(($status=='buka') ? 'f' : 't')."'
				ORDER BY a.mcf_regdate DESC";
		//$rs  = $base->dbQuery($sql);
		
		// NAVIGATION BAR
		// $rss = $base->db->Execute($sql);
		// $count_row = $rss->RecordCount();
		// $tpl->assign(array(
		// 	'VTOT_PASIEN'	=> $count_row,
		// ));

		$p = new TeraNavbar($base);
		$p->show_page_num = false;
		$base->kcfg['maxnum'] = 100;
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
		//-------------------------------------------------
		if($rs->EOF)
		{
			$tpl->assign('row' , '<tr align="center" bgcolor="#CCCCCC"><td colspan="5">'.$base->getLang('Data Tidak ditemukan').'</td></tr>');
		}
		$dp = new dateparse;
		$no = 1;
		$total_all = $total_belum = $total_sudah = 0;
		while(!$rs->EOF)
		{
			$tgl_reg = explode(" ",$rs->fields['mcf_regdate']);
			$xpdate = explode("-",$tgl_reg[0]);
			$vdate = "yy=".$xpdate[0]."&mm=".$xpdate[1]."&dd=".$xpdate[2];
			$tpl->assignDynamic('row',array(
				'VCLASS'		=> ($rs->fields['is_closed']=='t') ? 'class="red"' : "",
				'VNO'			=> $no,
				'VIFIRM_ID'		=> $rs->fields['ifirm_id'],
				'VDATE'			=> $vdate,
				'VMCFID'		=> $rs->fields['mcfid'],
				'VPRSHN'		=> $rs->fields['ifirm_name'],
				'VREG_DATE'		=> $dp->isodate2string($tgl_reg[0]),
				'VJUML_PASIEN'	=> $rs->fields['total_konfir'] + $rs->fields['total_belum'],
				'VBELUM'	=> $rs->fields['total_belum'],
				'VSUDAH'	=> $rs->fields['total_konfir'],
				'Tutup'			=> ($rs->fields['is_closed']=='t') ? $base->getlang('Buka') : $base->getlang('Tutup'),
				'Tutup_proses_MCU'=> ($rs->fields['is_closed']=='t') ? $base->getlang('BUKA Proses MCU') : $base->getlang('TUTUP Proses MCU'),
				'VAKSI'			=> ($rs->fields['is_closed']=='t') ? 'buka' : 'tutup',
			));

			$total_all += $rs->fields['total_konfir'] + $rs->fields['total_belum'];
			$total_belum += $rs->fields['total_belum'];
			$total_sudah += $rs->fields['total_konfir'];

			$tpl->parseConcatDynamic('row');
			$rs->movenext();
			$no++;
		}
		
		$tpl->assign(array(
			'total_all'	=> $total_all,
			'total_belum'	=> $total_belum,
			'total_sudah'	=> $total_sudah,
		));

		$tpl->assign(array(
			'Lis_ MCU_Perusahaan'=>$base->getlang('List MCU Perusahaan'),
			'Nama_Perusahaan'=>$base->getlang('Nama perusahaan'),
			'Tanggal_Registrasi'=>$base->getlang('Tanggal Registrasi'),
			'Jumlah_Pasien'=>$base->getlang('Jumlah Pasien'),
			'Fungsi'=>$base->getlang('Fungsi'),
			'Daftar_baru'=>$base->getlang('Daftar Baru'),
			'Perusahaan'=>$base->getlang('Perusahaan'),
			));
		
		$this->tpl = $tpl;
	} /*}}}*/
	
	function sub_registrasi_perusahaan($base) /*{{{*/
	{
		$tpl = $base->_get_tpl('register_mcu_perusahaan.html');
		$dp = new dateparse;
		$sql = "SELECT 	ifirm_name,ifirm_id
				FROM 	insurance_firm a
				WHERE 	a.ifirm_id NOT IN(SELECT b.ifirm_id FROM mcu_firm b WHERE is_closed='f')
						AND a.is_penjamin = 't' AND a.is_askes = 'f'
                        AND a.end_date > date(now())
                        ORDER BY ifirm_name 
						";
		$rs  = $base->dbQuery($sql);
		$cb_firm = $rs->GetMenu2('ifirm_id',$defstr='',$blank1stItem=true,$multiple=false,$size=0, $selectAttr='class="textbox"');
		$tpl->assign(array(
			'VIFIRM_ID'	=> $cb_firm,
			'D'			=> $dp->get_combo_option_date(date('d')),
			'M'			=> $dp->get_combo_option_month_long(date('m')),
			'Y'			=> $dp->get_combo_option_year(date('Y'),date('Y')-5,date('Y')+5),
			'Registrasi_MCU_Perusahaan'=>$base->getLang('MCU Company Register'),
			'Nama_Perusahaan'=>$base->getLang('Nama Perusahaan'),
			'Tanggal'=>$base->getLang('Tanggal'),
			'Batal'=>$base->getLang('batal'),
			'Simpan'=>$base->getLang('simpan'),
		));
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_act_registrasi_perusahaan($base) /*{{{*/
	{
		#$base->db->debug = true;
		$record['ifirm_id'] = $this->P['ifirm_id'];
		$record['mcf_regdate'] = $this->P['y']."-".$this->P['m']."-".$this->P['d'];
		$sql = "SELECT * FROM mcu_firm WHERE 1=2";
		$rs  = $base->dbQuery($sql);
		$sqli = $base->db->getInsertSql($rs, $record);
		$ok  = $base->dbQuery($sqli);
		if(!$ok)
		{
		
		}
		else
		{
		
		}
		die("<script language='javascript'>window.location.replace('?mod=mcu_perusahaan&cmd=list_registrasi_perusahaan&".MYSID."');</script>");

	}/*}}}*/
	
	function sub_close_mcu_perusahaan($base) /*{{{*/
	{
		$mcfid = $this->get_var('mcfid');
		$aksi = $this->get_var('aksi');
		
		$stat = ($aksi=='buka') ? 'f' : 't';
		
		$sql = "UPDATE mcu_firm SET is_closed='".$stat."' WHERE mcfid=".$mcfid;
		$ok  = $base->dbQuery($sql);
		if(!$ok)
		{
			$msg = "MCU perusahaan GAGAL di ".$aksi.".";
		}
		else
		{
			$msg = "MCU perusahaan sudah di ".$aksi.".";		
		}
		die("<script language='javascript'>alert('".$msg."');window.location.replace('?mod=mcu_perusahaan&cmd=list_registrasi_perusahaan&status=".$aksi."&".MYSID."');</script>"); 
	} /*}}}*/

/*------------------------------------Luthfi Mawardi try----------------------------------------------------------*/
	function sub_report_mcu_perdok($base) /*{{{*/
	{
	
	  $cetak = $this->get_var('cetak');
		if ($cetak!='')
		{
			$tpl = $base->_get_tpl("print_report_mcu_perdok.html");
		}
		else
		{
			$tpl = $base->_get_tpl("report_mcu_perdok.html");
		}

       $dp = new dateparse;
		
		/*$d	= $this->get_var('d',1);				
		$m	= $this->get_var('m',date("m"));		
		$y	= $this->get_var('y',date("Y"));		
		$dd	= $this->get_var('dd',date("d",mktime(0,0,0,$m+1,$d-1,$y)));
		$mm	= $this->get_var('mm',date("m"));
		$yy	= $this->get_var('yy',date("Y"));
		
		// CEK tanggal di kanan
		$check_range = date("d",mktime(0,0,0,$mm,$dd,$yy));
		if($dd != $check_range) // jika tanggal tidak ada
		{
			$dd = date("d",mktime(0,0,0,$m+1,$d-1,$y)); // UBAH value $dd ke tanggal yg mungkin
		}
		$start = $y."-".$m."-".$d;
		$end = $yy."-".$mm."-".$dd;
	*/
    
    $start	= $this->get_var('tgl1',date('d-m-Y'));		
	$end	= $this->get_var('tgl2',date('d-m-Y'));	
    $tpl->assign(array(
        'tgl1' => $start,
        'tgl2' => $end,
    ));
    
	$tpl->defineDynamicBlock('row');
	//coba make sql sarkodan
	$sql = "SELECT  d.name_real AS nama_dok,date(a.reg_date) AS tanggal,count(a.regpid) AS jumlah,c.paket_name,
			(SELECT x.ifirm_name FROM insurance_firm x WHERE x.ifirm_id=a.ifirm_id) AS perusahaan
			FROM    regpatient a, mcu_pasien b, mcu_paket c, person d
			WHERE   date(a.reg_date) BETWEEN date('".$start."') AND date('".$end."')
					AND a.current_dept_nr=27
					AND a.regpid=b.regpid
					AND b.mpid=c.mpid
					AND b.doc_id = d.pid
			GROUP BY d.name_real,date(a.reg_date),c.paket_name,a.ifirm_id
			ORDER BY d.name_real";
	$rs = $rs2 = $base->db->Execute($sql);

	
	if($rs->EOF)
		{
			$tpl->assign('row' , '<tr align="center" ><td colspan="5">'.$base->getLang('Data Tidak ditemukan').'</td></tr>');
		}
	$sum_pasien = 0;
	while(!$rs->EOF)
	{
	/*---------------------------------------------------------------------------------------*/
			if($nama_dok != $rs->fields['nama_dok'])
			{
				$nama_dok = $rs->fields['nama_dok'];
				$print_dok = $nama_dok;
			}
			else
			{
				$print_dok = '';
			}

			$rs2->movenext();
			$sum_pasien += $rs->fields['jumlah'];
			if($rs2->fields['nama_dok'] != $rs->fields['nama_dok'])
			{
				$total_pasien = " <tr>
								  <td>&nbsp;</td>
								  <td align=\"right\"><b>Total :<b></td>
								  <td align=\"left\"><b>".$sum_pasien."</b> ".$base->getLang('Orang')." </td>
								  <td>&nbsp;</td>
								  <td>&nbsp;</td>
								</tr>";
				$total_all += $sum_pasien;
				$sum_pasien = 0;
			}
			else
				$total_pasien = '';
				
			
	/*-----------------------------------------------------------------------------*/
	$tpl->assignDynamic('row',array(
		'VDOK_P' => $print_dok,
		'VTGL'	 => $dp->isodate2string($rs->fields['tanggal']),
		'VJML'	 => $rs->fields['jumlah'],
		'VJENIS' => $rs->fields['paket_name'],
		'VPERUM' => ($rs->fields['perusahaan']=='')?"".$base->getLang('Pasien Umum')."":$rs->fields['perusahaan'],
		'VTOT_PASIEN' => $total_pasien,
	));
	$tpl->parseConcatDynamic('row');
	$rs->movenext();
	}

	
	$tpl->assign(array(
			'VAWAL'		=> $dp->isodate2string($start),
			'VAKHIR'	=> $dp->isodate2string($end),
			'VTOT_ALL'	=> $total_all,
			//'D'			=> $dp->get_combo_option_date($date1[0]),
			//'M'			=> $dp->get_combo_option_month_long($m),
			//'Y'			=> $dp->get_combo_option_year($y,$y-5,$y+5),
			//'DD'		=> $dp->get_combo_option_date($dd),
			//'MM'		=> $dp->get_combo_option_month_long($mm),
			//'YY'		=> $dp->get_combo_option_year($yy,$yy-5,$yy+5),
		));
		
		
		
	$tpl->assign(array(
		'LAPORAN_MEDICAL_CHECK_UP_PER_DOKTER'=>$base->getlang('Laporan Medical Check Up Per Dokter'),	
		'Dokter_Pemeriksa'=>$base->getlang('Dokter Pemeriksa'),	
		'Tgl.'=>$base->getlang('Tanggal')." of ",
		'Jumlah_Pasien_MCU'=>$base->getlang('Jumlah Pasien MCU'),
		'Jenis_MCU'=>$base->getlang('Jenis MCU'),
		'Perusahaan'=>$base->getlang('Perusahaan'),
		'Umum'		=>$base->getlang('Umum'),
		'Cetak'=>$base->getlang('Cetak'),
		'Tampil'=>$base->getlang('Tampil'),
		'Tutup'=>$base->getlang('Tutup'),
		'Periode Tanggal'=>$base->getlang('Periode Tanggal'),
		'Total_Jumlah_Pasien_MCU'=>$base->getlang('Total Jumlah Pasien MCU'),
		'adalah'=>$base->getlang('Adalah'),
		'orang'=>$base->getlang('Orang'),
		'Jumlah Pasien MCU'	=> $base->getlang('Jumlah Pasien MCU'),
		'Periode tanggal'	=> $base->getlang('Periode tanggal'),
		'sampai'			=> $base->getlang('sampai'),
			));
		
	$this->tpl = $tpl;
	}
	/*}}}*/

function sub_rekap_kunj_pershn($base) /*{{{*/
	{
	 $cetak = $this->get_var('cetak');
	 $is_excel = $this->get_var('is_excel');
	 
	 	if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_company_visit.xls');
			$tpl=$base->_get_tpl('print_rekap_kunj_pershn.html');
			
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
			$rs = $base->dbquery($sql);
		} elseif ($cetak!='')
		{
			$tpl = $base->_get_tpl("print_rekap_kunj_pershn.html");
		}
		else
		{
			$tpl = $base->_get_tpl("rekap_kunj_pershn.html");
		}
	    $dp = new dateparse;
		$start	= $this->get_var('tgl1',date('d-m-Y'));		
    	$end	= $this->get_var('tgl2',date('d-m-Y'));	
        $tpl->assign(array(
            'tgl1' => $start,
            'tgl2' => $end,
		'VAWAL' => $start,
            'VAKHIR' => $end,
        ));
    
	/*	$d	= $this->get_var('d',1);				
		$m	= $this->get_var('m',date("m"));		
		$y	= $this->get_var('y',date("Y"));		
		$dd	= $this->get_var('dd',date("d",mktime(0,0,0,$m+1,$d-1,$y)));
		$mm	= $this->get_var('mm',date("m"));
		$yy	= $this->get_var('yy',date("Y"));
		
		// CEK tanggal di kanan
		$check_range = date("d",mktime(0,0,0,$mm,$dd,$yy));
		if($dd != $check_range) // jika tanggal tidak ada
		{
			$dd = date("d",mktime(0,0,0,$m+1,$d-1,$y)); // UBAH value $dd ke tanggal yg mungkin
		}
		$start = $y."-".$m."-".$d;
		$end = $yy."-".$mm."-".$dd;*/
	
	$tpl->defineDynamicBlock('row');
	$sql = "SELECT ifirm_id, ifirm_name FROM insurance_firm ORDER BY ifirm_name";
	$rs =$base->db->Execute($sql);
	
	
	if($rs->EOF)
		{
			$tpl->assign('row' , '<tr align="center" bgcolor="#CCCCCC"><td colspan="4">'.$base->getLang('Data Tidak ditemukan').'</td></tr>');
		}
    
	$no = 1;
	while(!$rs->EOF)
	{
	$sql1 ="SELECT count(pid) FROM regpatient WHERE is_inpatient = 't' AND ifirm_id =".$rs->fields['ifirm_id']."AND 				            date(reg_date)BETWEEN '".$start."' AND '".$end."'";
	$jml_rain = $base->dbGetOne($sql1);
	$jml_tot_rain += $jml_rain;
	
	$sql2 ="SELECT count(pid) FROM regpatient WHERE current_dept_nr <> 27 AND is_inpatient = 'f' AND ifirm_id =".$rs->fields['ifirm_id']."AND 				            date(reg_date)BETWEEN '".$start."' AND '".$end."'";
	$jml_rajal = $base->dbGetOne($sql2);
	$jml_tot_rajal += $jml_rajal;
	
	// perubahan untuk mengakomodir sensus MCU perusahaan (Antio)
	$sql3 ="SELECT count(pid) FROM regpatient  WHERE current_dept_nr = 27 AND ifirm_id =".$rs->fields['ifirm_id'].	"AND date(reg_date)BETWEEN '".$start."' AND '".$end."'";
	$jml_mcu = $base->dbGetOne($sql3);
	$jml_tot_mcu += $jml_mcu;
	
	$tpl->assignDynamic('row',array(
	'VNO'        => $no,
	'VPRSHN'	 => $rs->fields['ifirm_name'],
	'VRAJAL'	 => $jml_rajal,
	'VRAIN'      => $jml_rain,
	'VMCU'       => $jml_mcu,
	));
	
	$no++;
	$tpl->parseConcatDynamic('row');
	$rs->movenext();
	}
	
	/*$sql3 = "SELECT count(pid) FROM regpatient
			 WHERE current_dept_nr = 27 AND date(reg_date)
			 BETWEEN '".$start."' AND '".$end."'";
    $jml_mcu = $base->dbGetOne($sql3);*/
	
	$total   = $jml_tot_rajal + $jml_tot_rain + $jml_tot_mcu;
	$tpl->assign(array(
	        'VJAL'		=> $jml_tot_rajal,
			'VIN'		=> $jml_tot_rain,
			'VTMCU'		=> $jml_tot_mcu,
			'VTOT'		=> $total,	
			//'VAWAL'		=>   $dp->isodate2string($start),
			//'VAKHIR'	=>   $dp->isodate2string($end),
			//'D'			=> $dp->get_combo_option_date($date1[0]),
			//'M'			=> $dp->get_combo_option_month_long($m),
			//'Y'			=> $dp->get_combo_option_year($y,$y-5,$y+5),
			//'DD'		=> $dp->get_combo_option_date($dd),
			//'MM'		=> $dp->get_combo_option_month_long($mm),
			//'YY'		=> $dp->get_combo_option_year($yy,$yy-5,$yy+5),
		));
		
		$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'?mod=rekap_kunj_pershn&&tgl1='.$start.'&tgl2='.$end.'&is_excel=1&'.MYSID.'\');"  class="buttons">';
	
    $this->info_rs($base, $tpl);	
	$tpl->assign(array(
		'REKAPAN_KUNJUNGAN_PERUSAHAAN_REKANAN'=>$base->getlang('Rekapan Kunjungan Perusahaan Rekanan'),
		'Periode_Tanggal'=>$base->getlang('Periode Tanggal'),
		'Tampil'=>$base->getlang('Tampil'),
		'Cetak'=>$base->getlang('Cetak'),
		'Tutup'=>$base->getlang('Tutup'),
		'No'=>$base->getlang('No'),
		'Nama_Perusahaan'=>$base->getlang('Nama Perusahaan'),
		'Rawat_Jalan'=>$base->getlang('Rawat Jalan'),
		'Rawat_Inap'=>$base->getlang('Rawat Inap'),
		'Jumlah'	=> $base->getlang('Jumlah'),
		'SAVE_TO_EXCEL'	=>	$save_to_excel,
		));	
		
	$this->tpl = $tpl;
	}
	/*}}}*/


}
?>
