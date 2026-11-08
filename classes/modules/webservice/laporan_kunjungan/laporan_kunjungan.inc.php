<?php
/** 
  * @author Megaloman 
  * Januari 2019
*/
loadClass('dateparse');
class laporan_kunjungan extends webservice
{
	var $tpl = "";
	var $modname = "Laporan Kunjungan Peserta";
	var $errormsg="";
	
	function laporan_kunjungan(&$base,$submenu="")/*{{{*/
	{
    		if (!defined("BASE_LOADED")) die("webservice.laporan_kunjungan: base class not loaded");

    		//run parent's constructor
    		$this->modules();

    		if (method_exists($this,"sub_$submenu")){
      			$func = "sub_$submenu";
      			$this->$func($base);
    		}
    		else htmldie("webservice.laporan_kunjungan: no submenu '$submenu' function");
    		return $this;
	}/*}}}*/
  
  	function sub_controller($base)/*{{{*/
  	{
    		$submenu = $this->get_var('cmd');
    		if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu))){
	      		$func = "sub_$submenu";
	      		$this->$func($base);
    		}
    		else return $this->sub_laporan_kunjungan_peserta($base);
	}/*}}}*/
	
	function sub_laporan_kunjungan_peserta($base)/*{{{*/
	{
		//$base->db->debug = 1;
		$dp = new dateparse;
		$is_inp = $this->get_var('is_inp', 't');
		$xls = $this->get_var('xls');
		$is_print = $this->get_var('is_print');
		if ($xls == 't') 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_pasien_masuk.xls');
			$tpl=$base->_get_tpl('bpjs_laporan_kunjungan_peserta_xls.html');
			
		}
		elseif($is_print == 1)
		{
			$tpl=$base->_get_tpl('bpjs_laporan_kunjungan_peserta_prn.html');
		}
		else
		{
			$tpl=$base->_get_tpl('bpjs_laporan_kunjungan_peserta.html');
		}
		$this->info_rs($base, $tpl);
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		
		// FT-248897-TC105384-CR_Casemix_-_Poin_1&2[AI] START
		$start	= $this->get_var('tgl1', date('d-m-Y'), 'txt');
		$end	= $this->get_var('tgl2', date('d-m-Y'), 'txt');
		$status_rk	= $this->get_var('status_rk','','txt');
		$cari_by	= $this->get_var('cari_by','name_real','txt');
		$cari_key	= $this->get_var('cari_key','','txt');

		$filter = '';
		if ($status_rk == '1')
			$filter .= " AND rk.no_surat IS NOT NULL";
		elseif ($status_rk == '0')
			$filter .= " AND rk.no_surat IS NULL";

		if (trim($cari_key) != '')
		{
			$kolom_pencarian = array(
				'name_real'			=> 'c.name_real',
				'no_reg'			=> 'b.no_reg',
				'sep'				=> 'a.sep',
				'no_surat'			=> 'rk.no_surat',
				'kode_booking_jkn'	=> 'rk.kode_booking_jkn',
			);
			$kolom = isset($kolom_pencarian[$cari_by]) ? $kolom_pencarian[$cari_by] : 'c.name_real';
			$kata_kunci = trim($cari_key);

			if ($kolom == 'c.name_real')
				$filter .= " AND UPPER(c.name_real) LIKE UPPER('%".$kata_kunci."%')";
			else
				/* no_reg, sep, no_surat, dan kode_booking_jkn dicari exact match
				   supaya index kolomnya terpakai (data tersimpan huruf kapital) */
				$filter .= " AND ".$kolom." = '".strtoupper($kata_kunci)."'";
		}

		$rs_status_rk = $base->dbQuery("SELECT 'Semua' AS nama, '' AS id
										UNION ALL SELECT 'Sudah dibuatkan', '1'
										UNION ALL SELECT 'Belum dibuatkan', '0'");
		$cb_status_rk = $rs_status_rk->getMenu2('status_rk', $status_rk, false, false, 0, 'class="float textbox" style="width: 30%"');

		$rs_cari_by = $base->dbQuery("SELECT 'Nama Pasien' AS nama, 'name_real' AS id
									UNION ALL SELECT 'No Registrasi', 'no_reg'
									UNION ALL SELECT 'No SEP', 'sep'
									UNION ALL SELECT 'No Rencana Kontrol', 'no_surat'
									UNION ALL SELECT 'No Kode Booking', 'kode_booking_jkn'");
		$cb_cari_by = $rs_cari_by->getMenu2('cari_by', $cari_by, false, false, 0, 'class="float textbox" style="width: 30%"');
		// FT-248897-TC105384-CR_Casemix_-_Poin_1&2[AI] END
		$tpl->assign(array(
			'tgl1' => $start,
			'tgl2' => $end,
			// FT-248897-TC105384-CR_Casemix_-_Poin_1&2[AI] START
			'CMBSTATUSRK'	=> $cb_status_rk,
			'CMBCARIBY'		=> $cb_cari_by,
			'cari_key'		=> htmlspecialchars($cari_key),
			// FT-248897-TC105384-CR_Casemix_-_Poin_1&2[AI] END
		));	

		$sql = "SELECT c.name_real, b.is_inpatient, b.no_reg, a.sep, a.no_kartu, 
					TO_CHAR(b.reg_date, 'DD-MM-YYYY HH24:MI:SS') as reg_date,
					TO_CHAR(b.discharge_date, 'DD-MM-YYYY HH24:MI:SS') as discharge_date,
					TO_CHAR(c.date_birth, 'DD-MM-YYYY') as date_birth,
					-- FT-248897-TC105384-CR_Casemix_-_Poin_1&2[AI] START
					rk.no_surat, rk.nama_poli,
					TO_CHAR(rk.tgl_kontrol, 'DD-MM-YYYY') as tgl_kontrol,
					rk.kode_booking_jkn
					-- FT-248897-TC105384-CR_Casemix_-_Poin_1&2[AI] END
				FROM verifikasi_bpjs a 
					INNER JOIN regpatient b ON b.regpid = a.regpid
					INNER JOIN person c ON c.pid = b.pid
					-- FT-248897-TC105384-CR_Casemix_-_Poin_1&2[AI] START
					LEFT JOIN LATERAL (SELECT r.no_surat, r.nama_poli, r.tgl_kontrol, r.kode_booking_jkn
									FROM vclaim_rencana_kontrol_inap r
									WHERE r.sep = a.sep
										AND r.jns_kontrol = '2'
									ORDER BY r.vrkiid DESC
									LIMIT 1) rk ON TRUE
					-- FT-248897-TC105384-CR_Casemix_-_Poin_1&2[AI] END
				WHERE DATE(b.reg_date) BETWEEN '{$start}' AND '{$end}'
					-- FT-248897-TC105384-CR_Casemix_-_Poin_1&2[AI] START
					" . $filter . "
					-- FT-248897-TC105384-CR_Casemix_-_Poin_1&2[AI] END
				ORDER BY b.reg_date DESC";
		// echo "<pre>".$sql."</pre>";
		if ($xls == 't')
		{
			$rs = $base->dbQuery($sql);
		}
		else
		{
			foreach($this->P as $k => $v)
			{
				$add_link .= "&".$k."=".$v;
			}	
					
			foreach($this->Q as $k => $v)
			{
				if($k!='row' && $k!='mod' && $k!='cmd')
				$add_link .= "&".$k."=".$v;
			}	
					
			$link = '&mod='.$this->get_var('mod').'&cmd='.$this->get_var('cmd').''.$add_link;
			global $QUERY_STRING;
			$QUERY_STRING = $link; 
			$p = new TeraNavbar($base);
			$p->show_page_num=false;
			$rs = $p->Execute($sql,'25','25');
			$l = "";
			$links = $p->getlinks("all", "on");
			for ($y = 0; $y < count($links); $y++)
			{
				 $l .= $links[$y] . "&nbsp;&nbsp;";
			}

			$tpl->assign('PREVNEXT', $l);
		}		
		
		if($rs->EOF) 
			$tpl->assign('row','<tr><td colspan="14">'.$base->getLang('Data Tidak Ada').'</td></tr>');
		else 
		{
			$no = ($this->get_var('row')*25)+1;
			while(!$rs->EOF) 
			{				
				$tpl->assignDynamic('row', array(
					'no'				=> $no++,
					'name_real'			=> $rs->fields['name_real'],
					'no_reg'			=> $rs->fields['no_reg'],					
					'sep'				=> $rs->fields['sep'],
					'no_kartu'			=> $rs->fields['no_kartu'],
					'reg_date'			=> $rs->fields['reg_date'],
					'discharge_date'	=> $rs->fields['discharge_date'],
					'date_birth'		=> $rs->fields['date_birth'],
					// FT-248897-TC105384-CR_Casemix_-_Poin_1&2[AI] START
					'status_rk'			=> $rs->fields['no_surat'] != '' ? $base->getLang('Sudah dibuatkan') : $base->getLang('Belum dibuatkan'),
					'no_surat'			=> $rs->fields['no_surat'],
					'nama_poli'			=> $rs->fields['nama_poli'],
					'tgl_kontrol'		=> $rs->fields['tgl_kontrol'],
					'kode_booking_jkn'	=> $rs->fields['kode_booking_jkn']
					// FT-248897-TC105384-CR_Casemix_-_Poin_1&2[AI] END
				));
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		
		$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'print_no_style.php?mod=report_vk&tgl1='.$start.'&tgl2='.$end.'&is_excel=1&is_inp='.$is_inp.'&'.MYSID.'\');"  class="buttons">';
				
		$tpl->assign(array(
			'SAVE_TO_EXCEL'	=>	$save_to_excel,
			'sid' => MYSID
		));
		
		$this->tpl=$tpl;
	}/*}}}*/

}
?>
