<?php
/**
  * @author Luki RUstianto
  * last: Fri Dec 26 14:56:28 WIT 2003
*/
loadclass('dateparse');
class kasir_laporan extends kasir
{
	var $modname = 'Kasir Laporan';
	var $errmsg = '';
	
	function kasir_laporan(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("kasir_laporan: base class not loaded"); $this->modules();
		if (method_exists($this,"sub_$submenu")){
			$func = "sub_$submenu";
			$this->$func($base);
		}else htmldie("kasir_laporan : no submenu '$submenu' function");
		return $this;
	}/*}}}*/

	function sub_controller($base)/*{{{*/
	{
		$submenu = $this->get_var('cmd');
		if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu))){
			$func = "sub_$submenu";
			$this->$func($base);
		}else return $this->sub_pemakaian_obat($base);
	}/*}}}*/
	
	function sub_pemakaian_obat($base)/*{{{*/
	{
		$is_excel = $this->get_var('is_excel');
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=laporan_pemakaian_obat.xls');
			$tpl = $base->_get_tpl('laporan_pemakaian_obat_xls.html');
			#CSS. dadan 2006-08-31
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
			$tpl = $base->_get_tpl('laporan_pemakaian_obat.html');
		$this->_static_pemakaian_obat($base, $tpl);
		$this->_list_pemakaian_obat($base, $tpl);
		$this->tpl=$tpl;
	}/*}}}*/
	
	function _static_pemakaian_obat(&$base, $tpl)/*{{{*/
	{
		$tpl->assign(array(
        'JUDUL' 		=> $base->getLang("Laporan Penjualan Obat (ADM)"),
		
		'PERIODE'     	=> $base->getLang("Tgl. Registrasi"),
		'SNAMA'     	=> $base->getLang("Nama Pasien"),
		'SOBAT'     	=> $base->getLang("Nama Obat"),
		'SHARGA'     	=> $base->getLang("Harga Obat @"),
		'SORDER'     	=> $base->getLang("Diurutkan"),
		'SGROUP'		=> $base->getLang("Group By"),
		'TAMPIL'     	=> $base->getLang("Tampil"),
		
		'NO'     		=> $base->getLang("No"),
        'TGLREG'		=> $base->getLang("Tgl. Registrasi"),
        'RM'   			=> $base->getLang("No. RM"),
        'NAMA'   		=> $base->getLang("Nama Pasien"),
		'TIPEK'			=> $base->getLang("Tipe Kunjungan"),
		'STATUSK'     	=> $base->getLang("Status Kunjungan"),
		'PENJAMIN'		=> $base->getLang("Penjamin"),
		'TGLRESEP'		=> $base->getLang("Tanggal Resep"),
        'KNOBAT'        => $base->getLang("Obat"),
		'QTY'			=> $base->getLang("Qty"),
		'HARGA'			=> $base->getLang("@ HARGA"),
		'TOTAL'			=> $base->getLang("TOTAL BAYAR"),
		));
	}/*}}}*/
	
	function _list_pemakaian_obat(&$base, $tpl)/*{{{*/
	{
		$addsql = '';
		
		//tanggal
		$exstart  = $this->get_var('tgl1',date('d-m-Y'));		
		$exend	  = $this->get_var('tgl2',date('d-m-Y'));	
		$exstart2 = explode("-",$exstart);
		$start	  = $exstart2[2]."-".$exstart2[1]."-".$exstart2[0];
		$exend2   = explode("-",$exend);
		$end	  = $exend2[2]."-".$exend2[1]."-".$exend2[0];
		if(($start)&&($end)) $addsql .= " AND date(r.reg_date) BETWEEN date('$start') AND ('$end') ";
		
		// RM
		$vrm = $this->get_var('vrm');
		$vrm = str_replace("-","",$vrm);
		$vrm = str_replace("/","",$vrm);
		$vrm = str_replace("\\","",$vrm);
		$vrm = @intval($vrm);
		if($vrm) $addsql .= " AND r.pid = ".$vrm." ";		
		
		//nama pasien
		$vsnama = $this->get_var('snama');
		if($vsnama) $addsql .= " AND ( ( lower(p.name_real)  LIKE '%".strtolower($vsnama)."%' ) OR
									   ( lower(p.name_marga)  LIKE '%".strtolower($vsnama)."%' ) )";
		
		//nama pasien
		$vsobat = $this->get_var('sobat');
		if($vsobat) $addsql .= " AND ( ( lower(b.description)  LIKE '%".strtolower($vsobat)."%' ) )";
		
		//parameter dan harga
		$par = $this->get_var('par',1);
		$vsharga = $this->get_var('harga','100000');
		$sqlpar = "select '>' , 1 UNION ALL
				   select '<' , 2 UNION ALL
				   select '=' , 3 ";
		$rspar  = $base->dbquery($sqlpar);
		$AR_par = array( 1 => '>' , 2 => '<' , 3 => '=' );
		$vpar   = $rspar->getmenu2('par',$par,false,false,0,'class="textbox"');
		if(($vsharga!='')&&(@intval($vsharga)>0)) 
			$addsql .= " AND ( (CASE WHEN b.is_fix = 1 or b.bill_id IS NOT NULL THEN
									coalesce(b.amount,0) + coalesce(b.discount,0) + coalesce(b.potongan,0)
							    ELSE
									z.jumlah
							    END) / COALESCE(numcount,1) ) $AR_par[$par] $vsharga";
				
		//order urutan
		$rs_urut = $base->dbquery("select 'Nama Obat', 1 UNION ALL
								  select 'Tangal Resep', 2 ");
		$urutan = $this->get_var('urutan',1);
        $cburut = $rs_urut->getMenu2('urutan',$urutan,false,false,0,'class=textbox id="urutan"');	
		$arr_urut = array(
		1 => 'r.regpid, b.description,b.input_date ',
		2 => 'r.regpid, b.input_date,b.description ',
		);
		$urutby = $arr_urut[$urutan];
		
		//order urutan
		$rs_grup = $base->dbquery("select ' ', 1 UNION ALL
								  select 'Nama Obat', 2 ");
		$grup = $this->get_var('grup',1);
        $cbgroup = $rs_grup->getMenu2('grup',$grup,false,false,0,'class=textbox id="grup"');	
		
		//saveexcel
		$add_link = '';
		$arr = $this->P;
		foreach($arr as $k => $v)
		{
			if($k=='mod') $v='kasir_laporan_nh';
			$add_link .= "&".$k."=".$v;
		}
	    $arr = $this->Q;
		foreach($arr as $k => $v)
		{
			if($k=='mod') $v='kasir_laporan_nh';
			$add_link .= "&".$k."=".$v;
		}
        $link_excel .= $add_link;
		$save_to_excel = '<input type="button" name="Button" value="'.$base->getLang('Simpan ke excel').'" class="buttons" 
						   onClick="window.location.replace(\'?'.$link_excel.'&is_excel=1\');">';
		
		$tpl->assign(array(
        'tgl1' 		=> $exstart,
        'tgl2' 		=> $exend,
		'VPAR' 		=> $vpar,
		'VSHARGA'	=> $vsharga,
		'VSNAMA'	=> $vsnama,
		'VRM'		=> ($vrm < 1) ? '' : $this->get_medical_record_id($vrm),
		'VSOBAT'	=> $vsobat,
		'VSORDER'	=> $cburut,
		'VSGROUP'	=> $cbgroup,
		'SAVE_TO_EXCEL' => $save_to_excel,
    	));
		$tpl ->defineDynamicBlock('row');
		
		$sql = "SELECT b.bprid, r.is_discharged, b.bill_id, b.description, r.ifirm_id, COALESCE(numcount,1)::integer as numcount,
					   COALESCE((SELECT ifirm_name FROM insurance_firm where ifirm_id = r.ifirm_id),'-') as ifirm_name,
					   r.regpid, r.pid, r.reg_date, r.is_inpatient, p.sex, 
					   (CASE WHEN r.pid!=0 THEN p.name_real ELSE r.nama_bebas END) as name_real, p.name_marga,
					   (SELECT c.name_short FROM department c WHERE c.did=r.current_dept_nr) as dept,
					   (CASE WHEN b.is_fix = 1 or b.bill_id IS NOT NULL THEN
					   		coalesce(b.amount,0) + coalesce(b.discount,0) + coalesce(b.potongan,0)
							-- knp dibuat begini? karena sebelum di simpan atau fix, kolom amount dan potongan bisa sama2 terisi
					   ELSE
					   		z.jumlah
					   END) as total,
					   b.amount, b.potongan, b.discount, 
					   b.input_date, 
					   (CASE WHEN b.numcount < 0 THEN
					   		y.kode_satuan
					   ELSE
					   		z.kode_satuan
					   END) as kode_satuan
				FROM bill_patient_row b LEFT JOIN transaksi_d z ON b.bill_id = z.kode_trans_d AND b.bphid = 16
										LEFT JOIN gl_transdetail y ON b.bill_id = y.gltid AND b.bphid = 16 AND b.numcount < 0 
													AND b.retur_bprid = y.other_id and y.debet > 0, 
					regpatient r LEFT JOIN person p ON r.pid = p.pid
				WHERE b.regpid = r.regpid 
					  AND b.bphid=16  
					  $addsql
				ORDER BY $urutby";
		
		if($grup==2){
		
			$sql = "SELECT aa.is_discharged,aa.description, aa.ifirm_id, SUM(COALESCE(aa.numcount,1)::integer) as numcount,
						   aa.regpid, aa.pid, aa.reg_date, aa.is_inpatient, aa.sex,
						   aa.name_real, aa.name_marga,
						   SUM(aa.total) as discount,
						   SUM(aa.amount) as amount, SUM(aa.potongan) as potongan, SUM(aa.discount) as discount, 
						   aa.kode_satuan
					FROM ($sql) aa 
					GROUP BY aa.is_discharged,aa.description, aa.ifirm_id, 
						   aa.regpid, aa.pid, aa.reg_date, aa.is_inpatient, aa.sex,
						   aa.name_real, aa.name_marga,
						   aa.kode_satuan
					ORDER BY aa.description";
		
		
			/* $sql = "SELECT r.is_discharged,b.description, r.ifirm_id, SUM(COALESCE(numcount,1)::integer) as numcount,
						   r.regpid, r.pid, r.reg_date, r.is_inpatient, p.sex,
						   (CASE WHEN r.pid!=0 THEN p.name_real ELSE r.nama_bebas END) as name_real, p.name_marga,
						   SUM(b.amount) as amount, SUM(b.potongan) as potongan, SUM(b.discount) as discount, 
						   (CASE WHEN b.numcount < 0 THEN
								y.kode_satuan
						   ELSE
								z.kode_satuan
						   END) as kode_satuan
					FROM bill_patient_row b LEFT JOIN transaksi_d z ON b.bill_id = z.kode_trans_d AND b.bphid = 16
										    LEFT JOIN gl_transdetail y ON b.bill_id = y.gltid AND b.bphid = 16 AND b.numcount < 0 AND b.retur_bprid = y.other_id,
						 regpatient r LEFT JOIN person p ON r.pid = p.pid
					WHERE b.regpid = r.regpid 
					  AND r.pid = p.pid
					  AND b.bphid=16  
					  $addsql 
					GROUP BY r.is_discharged, b.description, r.ifirm_id,
    					     r.regpid, r.pid, r.reg_date, r.is_inpatient, p.sex, p.name_real, r.nama_bebas, p.name_marga, 
						     (CASE WHEN b.numcount < 0 THEN
								y.kode_satuan
						     ELSE
								z.kode_satuan
						     END)
					ORDER BY $urutby"; */
		
		}
		//echo "<pre>$sql;</pre>";
		$rs = $base->dbquery($sql);
		$is_excel = $this->get_var('is_excel');
		if ($is_excel != 1) 
		{
			$rss= $base->db->Execute($sql);
			$count_row= $rss->RecordCount();
	
			$p = new TeraNavbar($base);
			$rs = $p->Execute($sql,50,50);
			foreach($this->P as $k => $v)
			{
				$add_link .= "&".$k."=".$v;
			}
			$link = "&cmd=list_order_hemo".$add_link;
			global $QUERY_STRING;
			$QUERY_STRING = $link; 
			$l = "";
			$links = $p->getlinks("all", "on");
			if($count_row > 50)
			{
				for ($y = 0; $y < count($links); $y++)
				{
					$l .= $links[$y] . "&nbsp;&nbsp;";
				}
				$tpl->assign('PREVNEXT',$l);
			}else{
				$tpl->assign('PREVNEXT','');
			}
		}else{
			$tpl->assign('PREVNEXT','');
		}
		
		if($rs->EOF)
		{
			$tpl->assign(array(
			'row' => '<tr><td colspan=21><center>'.$base->getLang('Data tidak ditemukan').'</center></td></tr>',
			));
		}else{
			$num =(@intval($this->Q['row']))*50;
			$d = new dateparse;
			$no=1;
			$regpid='';
			$no_order='';
			while(!$rs->EOF)
			{
				$vhidden = "";
				if($regpid == $rs->fields['regpid']){
					$vhidden = " style='display:none;' ";
				}
				 if($rs->fields['is_inpatient']=='t'){
					$vdept = 'Rawat Inap';
				}else{ 	
					$vdept = $rs->fields['dept'];
				}
				$numcountnya = $rs->fields['numcount'];
				
				if(($numcountnya==0)||($numcountnya==NULL)) $numcountnya = 1;
				
				$vtotal = $rs->fields['total'];
				
				$icharga = $vtotal / $numcountnya;
				
				$tpl->assignDynamic('row',array(
				'VNO' 		=> $no+$num,
				'VTGLREG'   => $d->dbtstamp2stringlong($rs->fields['reg_date']),
				'HREF'      => "?mod=patient_select&pid={$rs->fields['pid']}&cmd=view_detail&".MYSID."",

				'VNORM'     => $this->get_medical_record_id($rs->fields['pid']),
				'VSEX'      => $this->get_sex_image($rs->fields['sex']),
				'NAMA'      => ucwords($rs->fields['name_real']),
				'NAMA2'     => ucwords($rs->fields['name_marga']),
				'VHIDDEN'	=> $vhidden,
				'VTIPEK'    => $vdept,
				'VPENJAMIN' => ucwords($rs->fields['ifirm_name']),
				'VSTATUSK'	=> ($rs->fields['is_discharged']=='t')? 'Sudah pulang' : 'Belum pulang',
				'VKOBAT'	=>  $rs->fields['bill_id'],
				'VNOBAT'	=>  $rs->fields['description'],
				'VTGLRESEP'	=>  $d->dbtstamp2stringlong($rs->fields['input_date']),
				
				'VQTY'		=>  $rs->fields['numcount'].' '.$rs->fields['kode_satuan'],
				'VHARGA'	=>  $this->format_money($base,$icharga),
				'VTOTAL'	=>  $this->format_money($base,$vtotal),
				));
				$regpid = $rs->fields['regpid'];
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
				$no++;
			}
		}
	}/*}}}*/
	
	#begin 
	#@andri 
	#on 21072011
	#buat laporan paket pasien
	function sub_laporan_paket_pasien_old($base)/*{{{*/
	{
		#$base->db->debug=true; 
		$dp 	=new dateparse;	
		$tpl	=$base->_get_tpl('laporan_paket_pasien.html'); 
		$tpl->defineDynamicBlock('row'); 
		$tampil	=$this->get_var('kirim');
		if($tampil==2)
		{
			$tpl->defineDynamicBlock(array('search'));
			$tpl->Assign('search','');
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=Laporan_Paket_Pasien.xls');
			$filename   	= $base->kcfg['basedir']."/images/style.css";
			$fd     		= fopen ($filename, "r");
			$css    		= fread ($fd, filesize ($filename));
			fclose ($fd);
			$newtpl 		= $base->_get_tpl('laporan_paket_pasien.html');
			$newtpl->parseConcat();
		}
		else
		{
			$tpl->defineDynamicBlock(array('row'));
		} 
		
		$exstart 	= $this->get_var('tgl1',date('d-m-Y'));
		$exstart2	= explode("-",$exstart);
		$start	 	= $exstart2[2]."-".$exstart2[1]."-".$exstart2[0];
		
		$exend		= $this->get_var('tgl2',date('d-m-Y'));	
		$exend2 	= explode("-",$exend);
		$end		= $exend2[2]."-".$exend2[1]."-".$exend2[0];
		
		$VNAMA		=$this->get_var('vnama');
		$VREG 		=$this->get_var('vreg');
		
		$VRM = $this->get_var('vrm');
		$VRM = str_replace("-","",$VRM);
		$VRM = str_replace("/","",$VRM);
		$VRM = str_replace("\\","",$VRM);
		$VRM = @intval($VRM);
		
		$jenis_paket=$this->get_var('jenis_paket','rawat');
		$sqlpar = "	 
					select 'Rawat','rawat' 	UNION ALL
				    select 'MCU','mcu'			 
				  ";
		$rspar  = $base->dbquery($sqlpar);
		$vpar   = $rspar->getmenu2('jenis_paket',$jenis_paket,false,false,0,'onChange="ganti_paket()" id="jenis_paket"');
		
		
		
		$detail_mcu			=$this->get_var('detail_mcu');
		$detail_rawat		=$this->get_var('detail_rawat');
		
		$rs_mcu				=$base->dbquery("SELECT paket_name,mpid  FROM mcu_paket WHERE is_active=true ORDER BY paket_name;");
		$combo_jenis_mcu	=$rs_mcu->getMenu2('detail_mcu',$detail_mcu,true,false,0,'class="textbox" id="detail_mcu"');
		$rs_paket			=$base->dbquery("SELECT paket_nama,prid  FROM paket_rawat ORDER BY paket_nama;");
		$combo_jenis_paket	=$rs_paket->getMenu2('detail_rawat',$detail_paket,true,false,0,'class="textbox" id="detail_rawat"');
		
	
		if(($start)&&($end))		
		$add_sql	.-"AND c.reg_date BETWEEN date('$start') AND date('$end')";		
		if($jenis_paket=='rawat')
		{
			$nama_paket		=$this->get_var('detail_rawat');
			if($VNAMA) 		$add_nama 		=" AND ((lower(c.name_real) LIKE '%".strtolower($VNAMA)."%' ) OR (lower(c.name_marga)LIKE '%".strtolower($VNAMA)."%')) ";
			if($VRM) 		$add_vrm 		=" AND c.pid=$VRM ";
			if($VREG)		$add_reg  		=" AND b.no_reg='$VREG' ";	
			if($nama_paket)	$add_nama_paket	=" AND f.prid=$nama_paket ";
			
				$sql	="
						SELECT
						a.description,
					   (a.amount + a.potongan) as harga_paket,
						a.jkid,
						d.real_amount as harga_detail,
						d.bill_id,
						b.regpid,
						b.reg_date,
						b.no_reg,
						c.pid,
						c.ttid,
						c.name_real,
						e.ifirm_name,
						e.ifirm_id,
						d.description as detail_paket,
						d.bphid_type,
						k.fgid,
						l.bphid
						FROM
							bill_patient_row a
							LEFT  JOIN regpatient b 		ON (b.regpid=a.regpid)
							INNER JOIN person c				ON (c.pid=b.pid)
							LEFT  JOIN bill_patient_row d 	ON (a.bill_id = d.ppid AND d.regpid = a.regpid)  
							LEFT JOIN insurance_firm e 	ON (e.ifirm_id=d.ifirm_id)
							--LEFT  JOIN paket_pasien f 		ON (f.ppid = a.bill_id  AND a.regpid = f.regpid AND a.bphid = 31)
							--LEFT  JOIN paket_rawat	g		ON (g.prid=f.prid)
							--LEFT  JOIN paket_rawat_detail h	ON (h.prid=g.prid)
    						LEFT  JOIN firm_group k			ON (k.fgid=e.fgid)
							LEFT  JOIN bill_patient_header l	ON (l.bphid=a.bphid)
						WHERE
							l.bphid=31
						AND
							DATE(b.reg_date) BETWEEN date('$start') AND date('$end')
							$add_nama
							$add_vrm
							$add_reg
							$add_nama_paket
						ORDER BY DATE(b.reg_date)
						 ";
		}
		else if ($jenis_paket=='mcu')
		{ 			
			$nama_paket		=$this->get_var('detail_mcu');
			if($VNAMA) 		$add_nama 		=" AND ((lower(c.name_real) LIKE '%".strtolower($VNAMA)."%' ) OR (lower(c.name_marga)LIKE '%".strtolower($VNAMA)."%')) ";
			if($VRM) 		$add_vrm 		=" AND c.pid=$VRM ";
			if($VREG)		$add_reg  		=" AND b.no_reg='$VREG' ";	
			if($nama_paket)	$add_nama_paket	=" AND g.mpid=$nama_paket";
				
				$sql	="
						SELECT
							a.description,
							(a.amount + a.discount) as harga_paket,
							b.regpid,
							b.reg_date,
							b.no_reg,
							c.pid,
							c.name_real,
							e.ifirm_name,
							e.ifirm_id,
							d.description as detail_paket,
						    d.real_amount,
							d.bill_id,
							d.bphid_type,
							g.mpid,
							--h.tarif as harga_detail,
							h.mpid,
							i.mmid,
							k.fgid,
							l.bphid
						FROM
							bill_patient_row a
							LEFT  JOIN regpatient b 			ON (b.regpid=a.regpid)
							INNER JOIN person c					ON (c.pid=b.pid)
							LEFT  JOIN bill_patient_row d 		ON (d.is_paket = true AND d.regpid = a.regpid) 
							LEFT JOIN insurance_firm e 		ON (e.ifirm_id=d.ifirm_id)
							LEFT  JOIN mcu_pasien f 			ON (f.mpaid = a.bill_id AND a.regpid = f.regpid)
							LEFT  JOIN mcu_paket g				ON (g.mpid=f.mpid)
							--begin harga
								LEFT JOIN mcu_paket_d h			ON (g.mpid=h.mpid)
								INNER JOIN mcu_module i			ON (i.mmid=h.mmid)
							--end harga
							LEFT  JOIN firm_group k				ON (k.fgid=e.fgid)
							LEFT  JOIN bill_patient_header l	ON (l.bphid=a.bphid)
							
						WHERE
							l.bphid=32
						AND
							DATE(b.reg_date) BETWEEN date('$start') AND date('$end')
							$add_nama
							$add_vrm
							$add_reg
							$add_nama_paket
						ORDER BY DATE(b.reg_date)
						 ";
				
		}	
		$rs 	= $base->dbquery($sql);
		#begin paging 
		$p = new TeraNavbar($base,'row');
		$p->show_page_num = true;
		if ($tampil==2)
		{
			$rs = $base->dbquery($sql); #no paging
			$tpl->assign('PREVNEXT','');
		}
		else
		{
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
		}
		#end paging 
		if($rs->EOF)
		{
			$tpl->assign(array(
			'row' => '<tr><td colspan=5><center>'.$base->getLang('Data tidak ditemukan').'</center></td></tr>',
			));
		}
		else
		{
			$no_row		=($this->Q['row']* $base->kcfg['maxnum']) + 1; 
			WHILE(!$rs->EOF)
			{	 
				#echo "bphid		:".$rs->fields['bphid']."<br />";
				#echo "bill_id	:".$rs->fields['bill_id']."<br />";
				#echo "hcid		:".$rs->fields['hcid']."<br />";
				#echo "title		:".$rs->fields['detail_paket']."<br />";
				#echo "ifirm_id	:".$rs->fields['ifirm_id']."<br />";
				#echo "bphid_type:".$rs->fields['bphid_type']."<br />";
				#echo "ttid		:".$rs->fields['ttid']."<br />";
				#echo "fgid		:".$rs->fields['fgid']."<br />";
				#echo "-----------------------------------------<br />";
				/*
				$bphid		=$rs->fields['bphid'];
				$bill_id	=$rs->fields['bill_id'];
				if(($hcid		=$rs->fields['hcid'])=='')
					$hcid_x	='NULL';
				else
					$hcid_x	=$hcid;
				$title		=$rs->fields['detail_paket'];
				$ifirm_id	=$rs->fields['ifirm_id'];
				if(($bphid_type	=$rs->fields['bphid_type'])=='')
					$bphid_type_x	='NULL';
				else
					$bphid_type_x	=$bphid_type;
				if(($ttid	=$rs->fields['ttid'])=='')
					$ttid_x	='NULL';
				else
					$ttid_x	=$ttid;
				$fgid		=$rs->fields['fgid'];
				
				$sql_detail_harga	="SELECT get_bill_price_braw($bphid,$bill_id,$hcid_x,'$title',$ifirm_id,$bphid_type_x,$ttid_x,$fgid) AS harga_detail";
				$rs_detail_harga	=$base->dbquery($sql_detail_harga);
				*/
				if($jenis_paket=='rawat') {
				
				}
				else if ($jenis_paket=='mcu') {
					$sql_detail_harga		="SELECT a.lpid, a.tarif, a.cost_dr, a.sales_rs 
											  FROM mcu_paket_list a 
											  WHERE a.mpdid IN (
																SELECT x.mpdid 
																FROM mcu_paket_d x 
																WHERE x.mpid=".$rs->fields['mpid']." AND x.mmid=".$rs->fields['mmid']."
															   )
											 ";   
					$rs_detail_harga	=$base->dbquery($sql_detail_harga);
				}
				if($pid==$rs->fields['pid'])
				{
					$no++;		
					$VDBRM			="";
					$VDBNO_REG		="";
					$VDBTGL_REG		="";
					$VDBNAMA		="";
					$VDBHARGA		="";
					$VDBPENJAMIN	="";
					$VDBNAMA_PAKET	="";	
					$BEDA			=0;
				}
				else
				{	
					$no				=$no_row;
					$VDBRM			=$this->get_medical_record_id($rs->fields['pid']);
					$VDBNO_REG		=$rs->fields['no_reg'];
					$VDBTGL_REG		=date('d-m-Y',strtotime($rs->fields['reg_date']));
					$VDBNAMA		=$rs->fields['name_real'];
					$VDBHARGA		=$this->format_money2($base,$rs->fields['harga_paket']);
					$VDBPENJAMIN	=$rs->fields['ifirm_name'];
					$VDBNAMA_PAKET	=$rs->fields['description'];
					$BEDA			=1;
				}
				$pid=$rs->fields['pid'];
				$tpl->assignDynamic('row',array( 						
					'VDBRM'					=>$VDBRM,
					'VDBNO_REG'				=>$VDBNO_REG,
					'VDBTGL_REG'			=>$VDBTGL_REG,
					'VDBNAMA'				=>$VDBNAMA,
					'VDBNAMA_PAKET'			=>$VDBNAMA_PAKET,
					'VDBHARGA'				=>$VDBHARGA,
					'VDBPENJAMIN'			=>$VDBPENJAMIN,
					'VDBDETAIL_PAKET'		=>$rs->fields['detail_paket'],
					'VDBHARGA_DETAIL_PAKET'	=>$rs_detail_harga->fields['tarif'],
					'VDBCOUNT'				=>$no,
				));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
			}
		}
		if($jenis_paket=='rawat') 		$jenis	=$combo_jenis_paket;
		else if ($jenis_paket=='mcu') 	$jenis 	=$combo_jenis_mcu;
		$tpl->assign(array(
			'JUDUL'			=>$base->getLang('Laporan Paket Pasien'),
			'PERIODE'		=>$base->getLang('Periode'),
			'TGL1'			=>$exstart,
			'TGL2'			=>$exend,
			'NAMA'			=>$base->getLang('Nama Pasien'),
			'RM'			=>$base->getLang('No. RM'),
			'TAMPIL'		=>$base->getLang('TAMPIL'),
			'XLS'			=>$base->getLang('XLS'),
			'VNAMA'			=>$VNAMA,
			'VRM'			=>($VRM < 1) ? '' : $this->get_medical_record_id($VRM),
			'VREG'			=>$VREG,
			'VJENIS_MCU'	=>$combo_jenis_mcu,
			'VJENIS_PAKET'	=>$combo_jenis_paket,
			'JENIS_PAKET'	=>$base->getLang('Jenis Paket'),
			'PAKET_RAWAT'	=>$base->getLang('Paket Rawat'),
			'PAKET_MCU'		=>$base->getLang('Paket MCU'),
			'NAMA_PAKET'	=>$base->getLang('Nama Paket'),
			'PENJAMIN'		=>$base->getLang('PENJAMIN'),
			'HARGA_DETAIL_PAKET'		=>$base->getLang('Harga Detail'),
			'COUNT'			=>$base->getLang('No.'),
			
			'NO'			=>$base->getLang('No.'),
			'NO_RM'			=>$base->getLang('No. RM'),
			'NO_REG'		=>$base->getLang('No. Registrasi'),
			'TGL_REG'		=>$base->getLang('Tanggal Registrasi'),
			'HARGA_PAKET'	=>$base->getLang('Harga Paket'),
			'DETAIL_PAKET'	=>$base->getLang('Detail Paket'),
			'vpar'			=>$vpar,
			'vjenis'		=>$jenis, 
		));
		#saveexcel 
		$add_link 	= '';
		$arr 		= $this->P;
		foreach($arr as $k => $v)
		{
			if($k=='mod') $v='kasir_laporan_nh';
			$add_link .= "&".$k."=".$v;
		}
	    $arr = $this->Q;
		foreach($arr as $k => $v)
		{
			if($k=='mod') $v='kasir_laporan_nh';
			$add_link .= "&".$k."=".$v;
		}
      	$link_excel .= $add_link;
		$save_to_excel = '<input type="button" name="Button" value="'.$base->getLang('XLS').'" class="buttons" 
						   onClick="window.location.replace(\'?'.$link_excel.'&kirim=2\');">';
		$tpl->assign(array('SAVE_TO_EXCEL' 	=> $save_to_excel));
		
		$this	->tpl=$tpl;
	}/*}}}*/
	#end 
	#@andri 
	#on 21072011
	#buat laporan paket pasien
	
	//versi erik :D
	function sub_laporan_paket_pasien_unformatted($base)/*{{{*/
	{
		#$base->db->debug=true; 
		$dp 	=new dateparse;	
		$tpl	=$base->_get_tpl('laporan_paket_pasien.html'); 
		$tpl->defineDynamicBlock('row'); 
		$tampil	=$this->get_var('kirim');
		if($tampil==2)
		{
			$tpl->defineDynamicBlock(array('search'));
			$tpl->Assign('search','');
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=Laporan_Paket_Pasien.xls');
			$filename   	= $base->kcfg['basedir']."/images/style.css";
			$fd     		= fopen ($filename, "r");
			$css    		= fread ($fd, filesize ($filename));
			fclose ($fd);
			$newtpl 		= $base->_get_tpl('laporan_paket_pasien.html');
			$newtpl->parseConcat();
		}
		else
		{
			$tpl->defineDynamicBlock(array('row'));
		} 
		
		$exstart 	= $this->get_var('tgl1',date('d-m-Y'));
		$exstart2	= explode("-",$exstart);
		$start	 	= $exstart2[2]."-".$exstart2[1]."-".$exstart2[0];
		
		$exend		= $this->get_var('tgl2',date('d-m-Y'));	
		$exend2 	= explode("-",$exend);
		$end		= $exend2[2]."-".$exend2[1]."-".$exend2[0];
		
		$VNAMA		=$this->get_var('vnama');
		$VREG 		=$this->get_var('vreg');
		
		$VRM = $this->get_var('vrm');
		$VRM = str_replace("-","",$VRM);
		$VRM = str_replace("/","",$VRM);
		$VRM = str_replace("\\","",$VRM);
		$VRM = @intval($VRM);
		
		$jenis_paket=$this->get_var('jenis_paket','rawat');
		$sqlpar = "	 
					select 'Rawat','rawat' 	UNION ALL
				    select 'MCU','mcu'			 
				  ";
		$rspar  = $base->dbquery($sqlpar);
		$vpar   = $rspar->getmenu2('jenis_paket',$jenis_paket,false,false,0,'onChange="ganti_paket()" id="jenis_paket"');
		
		
		
		$detail_mcu			=$this->get_var('detail_mcu');
		$detail_paket		=$this->get_var('detail_rawat');
		
		$rs_mcu				=$base->dbquery("SELECT paket_name,mpid  FROM mcu_paket WHERE is_active=true ORDER BY paket_name;");
		$combo_jenis_mcu	=$rs_mcu->getMenu2('detail_mcu',$detail_mcu,true,false,0,'class="textbox" id="detail_mcu"');
		$rs_paket			=$base->dbquery("SELECT paket_nama,prid  FROM paket_rawat ORDER BY paket_nama;");
		$combo_jenis_paket	=$rs_paket->getMenu2('detail_rawat',$detail_paket,true,false,0,'class="textbox" id="detail_rawat"');
		
	
		if(($start)&&($end))		
		$add_sql	.-"AND c.reg_date BETWEEN date('$start') AND date('$end')";		
		if($jenis_paket=='rawat')
		{
			$nama_paket		=$this->get_var('detail_rawat');
			if($VNAMA) 		$add_nama 		=" AND ((lower(c.name_real) LIKE '%".strtolower($VNAMA)."%' ) OR (lower(c.name_marga)LIKE '%".strtolower($VNAMA)."%')) ";
			if($VRM) 		$add_vrm 		=" AND c.pid=$VRM ";
			if($VREG)		$add_reg  		=" AND b.no_reg='$VREG' ";	
			if($nama_paket)	$add_nama_paket	=" AND f.prid=$nama_paket ";
			
				$sql	="
						SELECT
							a.bill_id as paket_bill_id,
							a.bphid,
							a.description,
						   (a.amount + a.potongan) as harga_paket,
							(a.amount+ a.potongan ) as billed,
							a.discount,
							a.jkid,
							--d.real_amount as harga_detail,
							d.bill_id,
							b.regpid,
							b.reg_date,
							b.no_reg,
							c.pid,
							c.ttid,
							c.name_real,
							e.ifirm_name,
							e.ifirm_id,
							d.description as detail_paket,
							d.numcount * get_bill_price_braw(d.bphid, d.bill_id, COALESCE(m.hcid,0), d.title, b.ifirm_id, d.bphid_type, 1, e.fgid) as harga_detail,
							d.numcount * get_bill_price_braw(d.bphid, d.bill_id, COALESCE(m.hcid,0), d.title, b.ifirm_id, d.bphid_type, 1, 1) as harga_detail_std,
							d.cost_dr as beban_jasa,
							d.bphid_type,
							k.fgid
						FROM
							bill_patient_row a
							LEFT  JOIN regpatient b 		ON (b.regpid=a.regpid)
							LEFT JOIN vhotel_allbed m ON (b.current_bed_nr = m.hbid)
							INNER JOIN person c				ON (c.pid=b.pid)
							LEFT  JOIN bill_patient_row d 	ON (a.bill_id = d.ppid AND d.regpid = a.regpid)  
							LEFT JOIN insurance_firm e 	ON (e.ifirm_id=b.ifirm_id)
							LEFT  JOIN paket_pasien f 		ON (f.ppid = a.bill_id  AND a.regpid = f.regpid AND a.bphid = 31)
							--LEFT  JOIN paket_rawat	g		ON (g.prid=f.prid)
							--LEFT  JOIN paket_rawat_detail h	ON (h.prid=g.prid)
    						LEFT  JOIN firm_group k			ON (k.fgid=e.fgid)
							LEFT  JOIN bill_patient_header l	ON (l.bphid=a.bphid)
						WHERE
							l.bphid=31 AND
							DATE(b.reg_date) BETWEEN date('$start') AND date('$end')
							$add_nama
							$add_vrm
							$add_reg
							$add_nama_paket
						ORDER BY b.reg_date, c.name_real, d.bphid, d.description
						 ";
		}
		else if ($jenis_paket=='mcu')
		{ 			
			$nama_paket		=$this->get_var('detail_mcu');
			if($VNAMA) 		$add_nama 		=" AND ((lower(c.name_real) LIKE '%".strtolower($VNAMA)."%' ) OR (lower(c.name_marga)LIKE '%".strtolower($VNAMA)."%')) ";
			if($VRM) 		$add_vrm 		=" AND c.pid=$VRM ";
			if($VREG)		$add_reg  		=" AND b.no_reg='$VREG' ";	
			if($nama_paket)	$add_nama_paket	=" AND g.mpid=$nama_paket";
				
				$sql	="
						SELECT
							a.bill_id as paket_bill_id,
							l.bphid,
							a.description,
							(a.amount + a.potongan + a.discount) as harga_paket,
							(a.amount+ a.potongan ) as billed,
							a.discount,
							b.regpid,
							b.reg_date,
							b.no_reg,
							c.pid,
							c.name_real,
							e.ifirm_name,
							e.ifirm_id,
							d.description as detail_paket,
						    d.real_amount,
							d.bill_id,
							d.bphid_type,
							g.mpid,
							d.numcount * 
							(CASE WHEN d.bphid = 27 THEN
								h.tarif
							ELSE
								get_bill_price_braw(d.bphid, d.bill_id, COALESCE(m.hcid,0), d.title, b.ifirm_id, d.bphid_type, 1, e.fgid)
							END) as harga_detail,
							d.numcount * 
							(CASE WHEN d.bphid = 27 THEN
								NULL
							ELSE
								get_bill_price_braw(d.bphid, d.bill_id, COALESCE(m.hcid,0), d.title, b.ifirm_id, d.bphid_type, 1, 1)
							END) as harga_detail_std,
							d.cost_dr as beban_jasa,
							--x.tarif as harga_detail,
							--h.mpid,
							--i.mmid,
							k.fgid
						FROM
							bill_patient_row a
							LEFT  JOIN regpatient b 			ON (b.regpid=a.regpid)
							LEFT JOIN vhotel_allbed m ON (b.current_bed_nr = m.hbid)
							INNER JOIN person c					ON (c.pid=b.pid)
							LEFT  JOIN bill_patient_row d 		ON (d.is_paket = true AND d.regpid = a.regpid) 
							LEFT JOIN insurance_firm e 		ON (e.ifirm_id=d.ifirm_id)
							LEFT  JOIN mcu_pasien f 			ON (f.mpaid = a.bill_id AND a.regpid = f.regpid)
							LEFT  JOIN mcu_paket g				ON (g.mpid=f.mpid)
							 --begin harga
								LEFT JOIN mcu_paket_d h			ON (g.mpid=h.mpid AND d.base_id = h.mmid)
							--end harga
							/*	LEFT JOIN mcu_paket_list x      ON (h.mpdid = x.mpdid ) */
							LEFT  JOIN firm_group k				ON (k.fgid=e.fgid)
							LEFT  JOIN bill_patient_header l	ON (l.bphid=a.bphid)
							
						WHERE
							l.bphid=32
						AND
							DATE(b.reg_date) BETWEEN date('$start') AND date('$end')
							$add_nama
							$add_vrm
							$add_reg
							$add_nama_paket
						ORDER BY b.reg_date, c.name_real, d.bphid, d.description
						 ";
				
		}	
		$rs 	= $base->dbquery($sql);
		
		//echo '<pre>'.$sql.'</pre>';
		
		$rs = $base->dbquery($sql); #no paging
			
		if($rs->EOF)
		{
			$tpl->assign(array(
			'row' => '<tr><td colspan=5><center>'.$base->getLang('Data tidak ditemukan').'</center></td></tr>',
			));
		}
		else
		{
			$no2 = 1;
			$mytotaldetail = 0;
			WHILE(!$rs->EOF)
			{	 
				if($paket_bill_id == $rs->fields['paket_bill_id'])
				{
					$viewno 		="";
					$VDBRM			="";
					$VDBNO_REG		="";
					$VDBTGL_REG		="";
					$VDBNAMA		="";
					$VDBHARGA		="";
					$VDBBILL		="";
					$VDBPENJAMIN	="";
					$VDBNAMA_PAKET	="";	
					$BEDA			=0;
				}
				else
				{	
					$no2 			= 1;
					$no++;		
					$viewno = $no;
					$VDBRM			=$this->get_medical_record_id($rs->fields['pid']);
					$VDBNO_REG		=$rs->fields['no_reg'];
					$VDBTGL_REG		=date('d-m-Y',strtotime($rs->fields['reg_date']));
					$VDBNAMA		=$rs->fields['name_real'];
					
					if($rs->fields['discount'] > 0)
						$VDBNAMA_PAKET	=$rs->fields['description'].' [ Disc '.$this->format_money2($base,$rs->fields['discount']).' ]';
					else
						$VDBNAMA_PAKET	=$rs->fields['description'];
					
					$VDBHARGA		=$this->format_money2($base,$rs->fields['harga_paket']);
					$VDBBILL		=$this->format_money2($base,$rs->fields['billed']);
					$VDBPENJAMIN	=($rs->fields['ifirm_name']=='') ? '-' : $rs->fields['ifirm_name'];
					$BEDA			=1;
				}
				
				$paket_bill_id =$rs->fields['paket_bill_id'];
					
				$VDBHARGADETAIL = $rs->fields['harga_detail'];
				
				if($VDBHARGADETAIL == 0)
					$VDBHARGADETAIL = $rs->fields['harga_detail_std'];
				
				$mytotalheader = $this->format_money2($base,$rs->fields['harga_paket']);
				$mytotalbill = $this->format_money2($base,$rs->fields['billed']);
				$mytotaldetail 	+= $VDBHARGADETAIL;
				$mytotalbeban 	+= $rs->fields['beban_jasa'];
								
				$tpl->assignDynamic('row',array( 						
					'VDBRM'					=>$VDBRM,
					'VDBNO_REG'				=>$VDBNO_REG,
					'VDBTGL_REG'			=>$VDBTGL_REG,
					'VDBNAMA'				=>$VDBNAMA,
					'VDBNAMA_PAKET'			=>$VDBNAMA_PAKET,
					'VDBHARGA'				=>$VDBHARGA,
					'VBILL'					=> $VDBBILL,
					'VDBPENJAMIN'			=>$VDBPENJAMIN,
					'VDBDETAIL_PAKET'		=>$rs->fields['detail_paket'],
					'VDBHARGA_DETAIL_PAKET'	=>$this->format_money2($base,$VDBHARGADETAIL),
					'VBEBAN'				=>$this->format_money2($base,$rs->fields['beban_jasa']),
					'VDBCOUNT'				=>$viewno,
					'VNO2'					=> $no2++,
				));
				$rs->moveNext();
				
				// VIEW TOTAL
				if($paket_bill_id != $rs->fields['paket_bill_id'])
				{	
					$mytotaldetail = $this->format_money2($base,$mytotaldetail);
					$mytotalbeban = $this->format_money2($base,$mytotalbeban);
					
					$tpl->assignDynamic('row',array( 		
						'TOTAL'	=> '<tr>
										<td colspan="6" class="label" align="right"><strong>Total</strong></td>
										<td class="label" align="right"><strong>'.$mytotalheader.'</strong></td>
										<td class="label" align="right"><strong>'.$mytotalbill.'</strong></td>
										<td class="label" colspan="3"></td>
										<td class="label" align="right"><strong>'.$mytotaldetail.'</strong></td>
										<td class="label" align="right"><strong>'.$mytotalbeban.'</strong></td>
									</tr>',
					));
					$tpl->parseConcatDynamic('row');
					
					$mytotaldetail	=0;					
					$mytotalbeban	=0;
				}
				else
				{
					$tpl->assignDynamic('row',array( 		
						'TOTAL'	=> '',
					));
					$tpl->parseConcatDynamic('row');				
				}
				// END - VIEW TOTAL
			}
		}
		if($jenis_paket=='rawat') 		$jenis	=$combo_jenis_paket;
		else if ($jenis_paket=='mcu') 	$jenis 	=$combo_jenis_mcu;
		$tpl->assign(array(
			'JUDUL'			=>$base->getLang('Laporan Paket Pasien'),
			'PERIODE'		=>$base->getLang('Periode'),
			'TGL1'			=>$exstart,
			'TGL2'			=>$exend,
			'NAMA'			=>$base->getLang('Nama Pasien'),
			'RM'			=>$base->getLang('No. RM'),
			'TAMPIL'		=>$base->getLang('TAMPIL'),
			'XLS'			=>$base->getLang('XLS'),
			'VNAMA'			=>$VNAMA,
			'VRM'			=>($VRM < 1) ? '' : $this->get_medical_record_id($VRM),
			'VREG'			=>$VREG,
			'VJENIS_MCU'	=>$combo_jenis_mcu,
			'VJENIS_PAKET'	=>$combo_jenis_paket,
			'JENIS_PAKET'	=>$base->getLang('Jenis Paket'),
			'PAKET_RAWAT'	=>$base->getLang('Paket Rawat'),
			'PAKET_MCU'		=>$base->getLang('Paket MCU'),
			'NAMA_PAKET'	=>$base->getLang('Nama Paket'),
			'PENJAMIN'		=>$base->getLang('PENJAMIN'),
			'BILL'			=>$base->getLang('Bill'),
			'HARGA_DETAIL_PAKET'		=>$base->getLang('Harga').'<br>'.$base->getLang('Master'),
			'BEBAN'			=>$base->getLang('Beban').'<br>'.$base->getLang('Jasa'), 
			'COUNT'			=>$base->getLang('No.'),
			
			'NO'			=>$base->getLang('No.'),
			'NO_RM'			=>$base->getLang('No. RM.'),
			'NO_REG'		=>$base->getLang('No. Reg.'),
			'TGL_REG'		=>$base->getLang('Tgl. Reg.'),
			'HARGA_PAKET'	=>$base->getLang('Harga Paket'),
			'DETAIL_PAKET'	=>$base->getLang('Detail Paket'),
			'vpar'			=>$vpar,
			'vjenis'		=>$jenis, 
		));
		#saveexcel 
		$add_link 	= '';
		$arr 		= $this->P;
		foreach($arr as $k => $v)
		{
			if($k=='mod') $v='kasir_laporan_nh';
			$add_link .= "&".$k."=".$v;
		}
	    $arr = $this->Q;
		foreach($arr as $k => $v)
		{
			if($k=='mod') $v='kasir_laporan_nh';
			$add_link .= "&".$k."=".$v;
		}
      	$link_excel .= $add_link;
		$save_to_excel = '<input type="button" name="Button" value="'.$base->getLang('XLS').'" class="buttons" 
						   onClick="window.location.replace(\'?'.$link_excel.'&kirim=2\');">';
		$tpl->assign(array('SAVE_TO_EXCEL' 	=> $save_to_excel));
		
		$this	->tpl=$tpl;
	}/*}}}*/

	//versi erik :D
	function sub_laporan_paket_pasien($base)/*{{{*/
	{
		// if ($this->S['userdata']->pid == 1) $base->db->debug=true; 
		$dp  = new dateparse;
		$tpl = $base->_get_tpl('laporan_paket_pasien.html');
		$tpl->defineDynamicBlock('row');
		$tampil = $this->get_var('kirim');
		if($tampil==2) {
			$tpl->defineDynamicBlock(array('search'));
			$tpl->assign('search','<h1>Laporan Paket Pasien</h1>');
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=Laporan_Paket_Pasien.xls');
		} else if($tampil==1) {
			$tpl = $base->_get_tpl('laporan_paket_pasien_print.html');
			$tpl->defineDynamicBlock('row');
			$tpl->defineDynamicBlock(array('search'));
			$tpl->assign('search','<h1>Laporan Paket Pasien</h1>');
		} else {
			$tpl->defineDynamicBlock(array('row'));
		}

		$exstart        = $this->get_var('tgl1',date('d-m-Y'));
		$exstart2       = explode("-",$exstart);
		$start          = $exstart2[2]."-".$exstart2[1]."-".$exstart2[0];

		$exend          = $this->get_var('tgl2',date('d-m-Y'));
		$exend2         = explode("-",$exend);
		$end            = $exend2[2]."-".$exend2[1]."-".$exend2[0];

		$VNAMA          = $this->get_var('vnama');
		$VREG           = $this->get_var('vreg');

		$VRM = $this->get_var('vrm');
		$VRM = str_replace("-","",$VRM);
		$VRM = str_replace("/","",$VRM);
		$VRM = str_replace("\\","",$VRM);
		$VRM = @intval($VRM);

		$jenis_paket = $this->get_var('jenis_paket','rawat');
		$sqlpar = "SELECT 'Rawat','rawat' UNION ALL
			SELECT 'MCU','mcu'";
		$rspar  = $base->dbquery($sqlpar);
		$vpar   = $rspar->getmenu2('jenis_paket',$jenis_paket,false,false,0,'onChange="ganti_paket()" id="jenis_paket"');

		$doc_id = $this->get_var('doc_id');
		$sqls = "SELECT nama, pid FROM list_dokter ORDER BY UPPER(nama)";
		$rss = $base->dbQuery($sqls);
		$combo = $rss->getMenu2('doc_id', $doc_id, true, false, 0, 'class="textbox"');
		$tpl->assign('DOKTER_LIST', $combo);

		$detail_mcu = $this->get_var('detail_mcu');
		$detail_paket = $this->get_var('detail_rawat');

		$rs_mcu = $base->dbquery("SELECT paket_name,mpid  FROM mcu_paket WHERE is_active=true ORDER BY paket_name;");
		$combo_jenis_mcu = $rs_mcu->getMenu2('detail_mcu',$detail_mcu,true,false,0,'class="textbox" id="detail_mcu"');
		$rs_paket =$base->dbquery("SELECT paket_nama,prid  FROM paket_rawat ORDER BY paket_nama;");
		$combo_jenis_paket = $rs_paket->getMenu2('detail_rawat',$detail_paket,true,false,0,'class="textbox" id="detail_rawat"');

		if(($start)&&($end)) $add_sql .= "AND c.reg_date BETWEEN date('$start') AND date('$end')";

		if($jenis_paket=='rawat') {
			$nama_paket = $this->get_var('detail_rawat');
			if($VNAMA) $add_nama = " AND ((lower(c.name_real) LIKE '%".strtolower($VNAMA)."%' ) OR (lower(c.name_marga)LIKE '%".strtolower($VNAMA)."%')) ";
			if($VRM) $add_vrm = " AND c.pid=$VRM ";
			if($VREG) $add_reg = " AND b.no_reg='$VREG' ";
			if($nama_paket) $add_nama_paket =" AND f.prid=$nama_paket ";
			if($doc_id) $addsql .= " AND b.doctor_id = '$doc_id'";

			$sql    ="SELECT a.bill_id as paket_bill_id, a.bphid, a.description, (a.amount + a.potongan) as harga_paket, (a.amount+ a.potongan ) as billed,
					a.discount, a.jkid, d.bill_id, b.regpid, b.reg_date, b.no_reg, c.pid, c.ttid, c.name_real, e.ifirm_name, e.ifirm_id, d.description as detail_paket,
					d.numcount * get_bill_price_braw(d.bphid, d.bill_id, COALESCE(m.hcid,0), d.title, b.ifirm_id, d.bphid_type, 1, e.fgid, NOW()::TIMESTAMP, NULL::INTEGER) as harga_detail,
					d.numcount * get_bill_price_braw(d.bphid, d.bill_id, COALESCE(m.hcid,0), d.title, b.ifirm_id, d.bphid_type, 1, 1, NOW()::TIMESTAMP, NULL::INTEGER) as harga_detail_std,
					d.cost_dr as beban_jasa, d.bphid_type, k.fgid, get_name(b.doctor_id) as doc_name, coalesce(h.sales_rs+h.cost_dr,0) as tot_detail_paket
				FROM bill_patient_row a
				LEFT JOIN regpatient b ON (b.regpid=a.regpid)
				LEFT JOIN vhotel_allbed m ON (b.current_bed_nr = m.hbid)
				INNER JOIN person c ON (c.pid=b.pid)
				LEFT JOIN bill_patient_row d ON (a.bill_id = d.ppid AND d.regpid = a.regpid)  
				LEFT JOIN insurance_firm e ON (e.ifirm_id=b.ifirm_id)
				LEFT JOIN paket_pasien f ON (f.ppid = a.bill_id  AND a.regpid = f.regpid AND a.bphid = 31)
				LEFT JOIN paket_rawat_detail h ON (a.base_id=h.item_id and h.prid=f.prid)
				LEFT JOIN firm_group k ON (k.fgid=e.fgid)
				LEFT JOIN bill_patient_header l ON (l.bphid=a.bphid)
				WHERE l.bphid=31 AND DATE(b.reg_date) BETWEEN date('$start') AND date('$end') $add_nama $add_vrm $add_reg $add_nama_paket $addsql
				ORDER BY b.reg_date, c.name_real, d.bphid, d.description";
		} else if ($jenis_paket=='mcu') {
			$nama_paket = $this->get_var('detail_mcu');
			if($VNAMA) $add_nama = " AND ((lower(c.name_real) LIKE '%".strtolower($VNAMA)."%' ) OR (lower(c.name_marga)LIKE '%".strtolower($VNAMA)."%')) ";
			if($VRM) $add_vrm =" AND c.pid=$VRM ";
			if($VREG) $add_reg = " AND b.no_reg='$VREG' ";
			if($nama_paket) $add_nama_paket = " AND g.mpid=$nama_paket";

			$sql    ="SELECT a.bill_id as paket_bill_id, l.bphid, a.description, (a.amount + a.potongan + a.discount) as harga_paket, (a.amount+ a.potongan ) as billed,
					a.discount, b.regpid, b.reg_date, b.no_reg, c.pid, c.name_real, e.ifirm_name, e.ifirm_id, d.description as detail_paket, d.real_amount, d.bill_id,
					d.bphid_type, g.mpid,
					d.numcount * (CASE WHEN d.bphid = 27 THEN h.tarif ELSE get_bill_price_braw(d.bphid, d.bill_id, COALESCE(m.hcid,0), d.title, b.ifirm_id, d.bphid_type, 1, e.fgid, NOW()::timestamp, NULL::INTEGER) END) as harga_detail,
					d.numcount * (CASE WHEN d.bphid = 27 THEN NULL ELSE get_bill_price_braw(d.bphid, d.bill_id, COALESCE(m.hcid,0), d.title, b.ifirm_id, d.bphid_type, 1, 1, NOW()::timestamp, NULL::INTEGER) END) as harga_detail_std,
					d.cost_dr as beban_jasa, k.fgid
				FROM bill_patient_row a
				LEFT JOIN regpatient b ON (b.regpid=a.regpid)
				LEFT JOIN vhotel_allbed m ON (b.current_bed_nr = m.hbid)
				INNER JOIN person c ON (c.pid=b.pid)
				LEFT JOIN bill_patient_row d ON (d.is_paket = true AND d.regpid = a.regpid) 
				LEFT JOIN insurance_firm e ON (e.ifirm_id=d.ifirm_id)
				LEFT JOIN mcu_pasien f ON (f.mpaid = a.bill_id AND a.regpid = f.regpid)
				LEFT JOIN mcu_paket g ON (g.mpid=f.mpid)
				--begin harga
				LEFT JOIN mcu_paket_d h ON (g.mpid=h.mpid AND d.base_id = h.mmid)
				--end harga
				LEFT JOIN firm_group k ON (k.fgid=e.fgid)
				LEFT JOIN bill_patient_header l ON (l.bphid=a.bphid)
				WHERE l.bphid=32 AND DATE(b.reg_date) BETWEEN date('$start') AND date('$end') $add_nama $add_vrm $add_reg $add_nama_paket
				ORDER BY b.reg_date, c.name_real, d.bphid, d.description";
			}

			$rs = $base->dbquery($sql); #no paging

			if($rs->EOF) {
				$tpl->assign(array(
					'row' => '<tr><td colspan=5><center>'.$base->getLang('Data tidak ditemukan').'</center></td></tr>',
				));
			} else {
				$no2 = 1;
				$mytotaldetail = 0;
				while(!$rs->EOF) {
				if($paket_bill_id == $rs->fields['paket_bill_id']) {
					$viewno = "";
					$VDBRM = "";
					$VDBNO_REG = "";
					$VDBTGL_REG = "";
					$VDBNAMA = "";
					$VDBHARGA = "";
					$VDBBILL = "";
					$VDBPENJAMIN = "";
					$VDBNAMA_PAKET = "";
					$BEDA = 0;
				} else {
					$no2 = 1;
					$no++;
					$viewno = $no;
					$VDBRM = $this->get_medical_record_id($rs->fields['pid']);
					$VDBNO_REG = $rs->fields['no_reg'];
					$VDBTGL_REG = date('d-m-Y',strtotime($rs->fields['reg_date']));
					$VDBNAMA = $rs->fields['name_real'];

					if($rs->fields['discount'] > 0)
						$VDBNAMA_PAKET = $rs->fields['description'].' [ Disc '.$this->format_money2($base,$rs->fields['discount']).' ]';
					else
						$VDBNAMA_PAKET = $rs->fields['description'];

					$VDBHARGA = $this->format_money2($base,$rs->fields['harga_paket']);
					$VDBBILL = $this->format_money2($base,$rs->fields['billed']);
					$VDBPENJAMIN = ($rs->fields['ifirm_name']=='') ? '-' : $rs->fields['ifirm_name'];
					$BEDA = 1;
				}

				$paket_bill_id =$rs->fields['paket_bill_id'];

				$VDBHARGADETAIL = $rs->fields['harga_detail'];

				if($VDBHARGADETAIL == 0) $VDBHARGADETAIL = $rs->fields['harga_detail_std'];

				$mytotalheader = $this->format_money2($base,$rs->fields['harga_paket']);
				$mytotalbill = $this->format_money2($base,$rs->fields['billed']);
				$mytotaldetail += $VDBHARGADETAIL;
				$mytotaldetail_paket  += $rs->fields['tot_detail_paket'];
				$mytotalbeban  += $rs->fields['beban_jasa'];

				$tpl->assignDynamic('row',array(
					'VDBRM' => $VDBRM,
					'VDBNO_REG' => $VDBNO_REG,
					'VDBTGL_REG' => $VDBTGL_REG,
					'VDBNAMA' => $VDBNAMA,
					'VDBNAMA_PAKET' => $VDBNAMA_PAKET,
					'VDBHARGA' => $VDBHARGA,
					'VBILL' => $VDBBILL,
					'VDBPENJAMIN' => $VDBPENJAMIN,
					'VDBDETAIL_PAKET' => $rs->fields['detail_paket'],
					'VDBHARGA_DETAIL_PAKET' => $this->format_money2($base,$VDBHARGADETAIL),
					'VHARGA_DETAIL_PAKET' => $this->format_money2($base,$rs->fields['tot_detail_paket']),
					'VBEBAN' => $this->format_money2($base,$rs->fields['beban_jasa']),
					'VDBCOUNT' => $viewno,
					'VNO2' => $no2++,
					'VDOC_NAME' => $rs->fields['doc_name'],
					'HRGPAKET<HRGDETAIL' => ($VDBHARGA < $rs->fields['tot_detail_paket']) ? 'background: #ffcaca' : '',
				));
				$rs->moveNext();

				// VIEW TOTAL
				if($paket_bill_id != $rs->fields['paket_bill_id']) {
					$mytotaldetail = $this->format_money2($base,$mytotaldetail);
					$mytotalbeban = $this->format_money2($base,$mytotalbeban);

					$tpl->assignDynamic('row',array(
						'TOTAL' => '<tr>
							<td colspan="7" class="label" align="right"><strong>Total</strong></td>
							<td class="label" align="right"><strong>'.$mytotalheader.'</strong></td>
							<td class="label" align="right"><strong>'.$mytotalbill.'</strong></td>
							<td class="label" colspan="3"></td>
							<td class="label" align="right"><strong>'.$mytotaldetail_paket.'</strong></td>
							<td class="label" align="right"><strong>'.$mytotaldetail.'</strong></td>
							<td class="label" align="right"><strong>'.$mytotalbeban.'</strong></td>
						</tr>',
					));
					$tpl->parseConcatDynamic('row');

					$mytotaldetail = 0;
					$mytotalbeban  = 0;
				} else {
					$tpl->assignDynamic('row',array(
						'TOTAL' => '',
					));
					$tpl->parseConcatDynamic('row');
				}
				// END - VIEW TOTAL
			}
		}

		if($jenis_paket=='rawat') $jenis = $combo_jenis_paket;
		else if ($jenis_paket=='mcu') $jenis = $combo_jenis_mcu;

		$tpl->assign(array(
			'JUDUL' => $base->getLang('Laporan Paket Pasien'),
			'PERIODE' => $base->getLang('Periode'),
			'TGL1' => $exstart,
			'TGL2' => $exend,
			'NAMA' => $base->getLang('Nama Pasien'),
			'RM' => $base->getLang('No. RM'),
			'TAMPIL' => $base->getLang('TAMPIL'),
			'XLS' => $base->getLang('XLS'),
			'VNAMA' => $VNAMA,
			'VRM' => ($VRM < 1) ? '' : $this->get_medical_record_id($VRM),
			'VREG' => $VREG,
			'VJENIS_MCU' => $combo_jenis_mcu,
			'VJENIS_PAKET' => $combo_jenis_paket,
			'JENIS_PAKET' => $base->getLang('Jenis Paket'),
			'PAKET_RAWAT' => $base->getLang('Paket Rawat'),
			'PAKET_MCU' => $base->getLang('Paket MCU'),
			'NAMA_PAKET' => $base->getLang('Nama Paket'),
			'PENJAMIN' => $base->getLang('PENJAMIN'),
			'BILL' => $base->getLang('Bill'),
			'HARGA_DETAIL_PAKET' => $base->getLang('Harga').'<br>'.$base->getLang('Master'),
			'BEBAN' => $base->getLang('Beban').'<br>'.$base->getLang('Jasa'),
			'COUNT' => $base->getLang('No.'),
			'NO' => $base->getLang('No.'),
			'NO_RM' => $base->getLang('No. RM.'),
			'NO_REG' => $base->getLang('No. Reg.'),
			'TGL_REG' => $base->getLang('Tgl. Reg.'),
			'HARGA_PAKET' => $base->getLang('Harga Paket'),
			'DETAIL_PAKET' => $base->getLang('Detail Paket'),
			'vpar' => $vpar,
			'vjenis' => $jenis,
		));

		#saveexcel 
		$add_link = '';
		$arr = $this->P;
		foreach($arr as $k => $v) {
			if($k=='mod') $v='kasir_laporan_nh';
			$add_link .= "&".$k."=".$v;
		}
		$arr = $this->Q;
		foreach($arr as $k => $v) {
			if($k=='mod') $v='kasir_laporan_nh';
			$add_link .= "&".$k."=".$v;
		}
		$link_excel .= $add_link;
		$save_to_excel = '<input type="button" name="Button" value="'.$base->getLang('XLS').'" class="buttons" onClick="window.location.replace(\'?'.$link_excel.'&kirim=2\');">';
		$tpl->assign(array( 'SAVE_TO_EXCEL' => $save_to_excel ));

		$this->tpl = $tpl;
	}/*}}}*/

	function sub_report_dp_detail($base) 
	{
		// if ($_SESSION['userdata']->pid==1) $base->db->debug = true;

		$tpl = $base->_get_tpl("report_dp_new.html");

		$is_excel = $this->get_var('is_excel');
        $is_print = $this->get_var('is_print');
		if ($is_excel=='yes') {
            header('content-type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename=laporan_uang_muka.xls');
            $tpl = $base->_get_tpl('report_dp_prn.html');

            // CSS. dadan 2006-08-31
            $filename   = $base->kcfg['basedir']."/images/style.css";
            $fd         = fopen ($filename, "r");
            $css        = fread ($fd, filesize ($filename));
            fclose ($fd);
            $tpl->assign('STYLE.CSS', $css);

            $tpl->defineDynamicBlock('XLSHIDE');
            $tpl->assign('XLSHIDE', '');

            $this->no_format_money = true;
        } elseif ($is_print=='yes')
            $tpl = $base->_get_tpl('report_dp_prn.html');
		//$sdate=$this->get_var('stanggal_order',date('d-m-Y'));
		//$edate=$this->get_var('etanggal_order',date('d-m-Y'));
		$page = $this->get_var('row');
		$tpl->defineDynamicBlock('row');
		$pid = trim($this->get_var('nm_rm'));
		$name_real = trim($this->get_var('name_real'));
		$key_parse	= substr($pid,0,4);
		$tgl1 = $this->get_var('tgl1', date('d-m-Y'));
		$tgl2 = $this->get_var('tgl2', date('d-m-Y'));
		$deposit_type = $this->get_var('deposit_type', -1, 'int');
		$remaining_balance = $this->get_var('remaining_balance', 2);

		if($remaining_balance == "1") {
			$tpl->assign('REM1', 'checked');
		} else {
			$tpl->assign('REM2', 'checked');
		}
		
		$rm_code = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='medical_code_id'");
		if($rm_code != '0')
		{
			if ($key_parse == $rm_code){
			$pid	= substr($pid,4);	
			}
		}
		
		/*$sql = "SELECT a.bpdid,a.pid,a.amount,a.modify_time,a.batch_num,b.name_real,b.deposit,TO_CHAR(a.modify_time,'dd-MM-YYYY') as date_deposite
		FROM bill_patient_deposit a,person b
		WHERE DATE(a.modify_time) BETWEEN DATE('".$sdate."') AND DATE('".$edate."') AND a.pid=b.pid";*/
		/*$sql = "SELECT a.pid as rm,b.name_real,(b.deposit)::BIGINT as sisa,(SUM(a.amount))::BIGINT as jml_um
				FROM bill_patient_deposit a,person b
				WHERE a.pid=b.pid
				";*/
		/*$sql = "SELECT a.pid AS rm, b.name_real, b.deposit AS sisa, SUM(a.amount) AS jml_um, DATE(xx.pay_date) AS pay_date, xx.no_reg, DATE(a.deposit_date) AS dp_date
				FROM bill_patient_deposit a, person b
				LEFT JOIN (SELECT aa.regpid, aa.pid, aa.no_reg, bb.bpid, cc.pay_date, cc.amount
					FROM regpatient aa
				    LEFT JOIN bill_patient bb ON (aa.regpid=bb.regpid)
				    INNER JOIN bill_patient_payment cc ON (bb.bpid=cc.bpid AND cc.pay_type=5)) xx ON (b.pid=xx.pid)
				WHERE b.pid=a.pid AND DATE(xx.pay_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2')";*/
		/*$sql = "SELECT a.pid AS rm, b.name_real, (b.deposit)::BIGINT AS sisa, (SUM(a.amount))::BIGINT AS jml_um, DATE(a.deposit_date) AS dp_date
				FROM bill_patient_deposit a,person b
				WHERE a.pid=b.pid AND DATE(a.deposit_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2')"; */

		$sql = "SELECT a.pid AS rm, b.name_real, (b.deposit)::BIGINT AS sisa, (SUM(a.amount))::BIGINT AS jml_um, DATE(a.deposit_date) AS dp_date, a.deposit_type
				FROM bill_patient_deposit a,person b
				WHERE a.pid=b.pid AND DATE(a.deposit_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2')
				";
		/* SQL CHANGELOG:
			1. [JAPAR]: FORMAT BARU 09/10/2020
		*/
				
		if($pid !='')
		{
			$pid = preg_replace("/\D/","",$pid);
			
			if(strlen($pid)>9)
			{
				die("<script>alert('Masukan No RM dengan Benar!!');window.location.replace('?mod=kasir_laporan&cmd=report_dp_detail&{SID}');</script>");
			}
			$sql .= " AND a.pid={$pid}";
		}
		
		if($name_real !='')
		{
			$sql .= " AND lower(b.name_real) LIKE lower('%{$name_real}%')";
		}

		if($remaining_balance == "1") {
			$sql .= " AND b.deposit > 0";
		}

		if($deposit_type && $deposit_type != -1){
			$sql .= " AND a.deposit_type = $deposit_type";
		}
		
		#$sql .= " GROUP BY a.pid,b.name_real,b.deposit";
		#$sql .= " GROUP BY a.pid,b.name_real,b.deposit, DATE(xx.pay_date), xx.no_reg, DATE(a.deposit_date)";
		$sql .= " GROUP BY a.pid, b.name_real, b.deposit, a.deposit_date, a.deposit_type";
		// $sql .= " ORDER BY b.name_real, DATE(a.deposit_date) DESC";
		$sql .= " ORDER BY b.name_real, a.pid, a.deposit_date DESC";
		$rs=$base->dbQuery($sql);
		
		
	$rss= $base->db->Execute($sql);
	$count_row= $rss->RecordCount();

	$p = new TeraNavbar($base);
	//$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
	if ($is_excel=='yes' || $is_print=='yes')
		$rs = $base->dbQuery($sql);
	else
		$rs = $p->Execute($sql,20,20);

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
		
		if($rs->EOF)
		{
			$tpl->assignDynamic('row',array(
				'VNO'					=> '',
				'VNO_RM'				=> '',
				'VNAMA'					=> '',
				'VJML_UANG'				=> '',
				'VPEMAKAIAN_UANG_MUKA'	=> '',
				'VSISA'					=> '',
				'VDETAIL'				=> '',
				'VTGL_PAY'				=> '',
				'VNO_REG'				=> '',
				'VTGL_DP'				=> '',
			));
			$tpl->parseConcatDynamic('row');
		}
		$i=1;
		$pid_now = "";
		$totuser = array();
		while(!$rs->EOF)
		{
			if($i == 1) {
				$previous_pid = $rs->fields['rm'];
			}
		
		$totalum = $rs->fields['sisa'];
			
		
				$tpl->assignDynamic('row',array(
					'VNO'					=> (($page*20)+$i),
					'VNO_RM'				=> $this->get_medical_record_id($rs->fields['rm']),
					//$prefix.$this->get_kwitansi_id($rs->fields['bpdid']),
					'VNAMA'					=> $rs->fields['name_real'],
					//$rs->fields['date_deposite'],
					'VJML_UANG'				=> $this->format_money($base, $rs->fields['jml_um'], false),
					'VPEMAKAIAN_UANG_MUKA'	=> $this->format_money($base, ($rs->fields['jml_um']-$rs->fields['sisa']), false, 2),
					'VSISA'					=> $this->format_money($base, $rs->fields['sisa'], false, 2),
					/*'VDETAIL'				=> '<a onclick="NewWindow(\'?mod=kasir_laporan_noheader&cmd=report_dp_subdetail_result&pid='.$rs->fields['rm'].'&'.MYSID.'\',\'height=200,width=400\');"><img align="absmiddle" width="16" height="16" border="0" alt="Laporan Laboratorium" src="images/icon/data_medis.gif"></a>',*/
					'VDETAIL'	=> '',
					'VTGL_PAY'				=> date('d-m-Y', strtotime($rs->fields['pay_date'])),
					'VNO_REG'				=> $rs->fields['no_reg'],
					'VTGL_DP'				=> date('d-m-Y', strtotime($rs->fields['dp_date'])),
					'DETAIL_STYLE'			=> 'background-color: #e0e0e0 !important;',
					'ALIGN_TGLDP'			=> 'center',
                                        'VDEPO_TYPE' => $rs->fields['deposit_type'] == 2 ? 'Paket' : 'Regular',
				));
				$i++;
				$tpl->parseConcatDynamic('row');

				
			
			$totdp += $rs->fields['jml_um'];
			$totuse += ($rs->fields['jml_um']-$rs->fields['sisa']);
			$totsisa += $rs->fields['sisa'];
			if(!isset($totuser[$rs->fields['rm']])) { $totuser[$rs->fields['rm']] = 0; }
			$totuser[$rs->fields['rm']] += $rs->fields['jml_um'];

			$thisUserRemainingBalance = $rs->fields['sisa'];
			$thisUserPID = $rs->fields['rm'];

			
			// $tpl->parseConcatDynamic('row');
			$rs->moveNext();

			if($rs->fields['rm'] != $previous_pid && $previous_pid != "") {
				$tpl->assignDynamic('row',array(
					'VNO'					=> "",
					'VNO_RM'				=> "",
					//$prefix.$this->get_kwitansi_id($rs->fields['bpdid']),
					'VNAMA'					=> "",
					//$rs->fields['date_deposite'],
					'VJML_UANG'				=> $this->format_money($base, $totuser[$thisUserPID]), //Ini sisa
					'VPEMAKAIAN_UANG_MUKA'	=> $this->format_money($base, ($rs->fields['jml_um']-$rs->fields['sisa']), false, 2),
					'VSISA'					=> $this->format_money($base, $rs->fields['sisa'], false, 2),
					/*'VDETAIL'				=> '<a onclick="NewWindow(\'?mod=kasir_laporan_noheader&cmd=report_dp_subdetail_result&pid='.$thisUserPID.'&'.MYSID.'\',\'height=200,width=400\');"><img align="absmiddle" width="16" height="16" border="0" alt="Laporan Laboratorium" src="images/icon/data_medis.gif"></a>',*/
					'VDETAIL'	=> '',
					'VTGL_PAY'				=> "",
					'VNO_REG'				=> $rs->fields['no_reg'],
					'VTGL_DP'				=> "TOTAL",
					'DETAIL_STYLE'			=> 'background-color: white !important;',
					'ALIGN_TGLDP'			=> 'right',
                                        'VDEPO_TYPE' => '',
				));
					$tpl->parseConcatDynamic('row');

				$tpl->assignDynamic('row',array(
					'VNO'					=> "",
					'VNO_RM'				=> "",
					//$prefix.$this->get_kwitansi_id($rs->fields['bpdid']),
					'VNAMA'					=> "",
					//$rs->fields['date_deposite'],
					'VJML_UANG'				=> $this->format_money($base, $thisUserRemainingBalance), //Ini sisa
					'VPEMAKAIAN_UANG_MUKA'	=> $this->format_money($base, ($rs->fields['jml_um']-$rs->fields['sisa']), false, 2),
					'VSISA'					=> $this->format_money($base, $rs->fields['sisa'], false, 2),
					'VDETAIL'				=> '<a onclick="NewWindow(\'?mod=kasir_laporan_noheader&cmd=report_dp_subdetail_result&pid='.$thisUserPID.'&deposit_type='.$deposit_type.'&'.MYSID.'\',\'height=200,width=400\');"><img align="absmiddle" width="16" height="16" border="0" alt="Laporan Laboratorium" src="images/icon/data_medis.gif"></a>',
					'VTGL_PAY'				=> "",
					'VNO_REG'				=> $rs->fields['no_reg'],
					'VTGL_DP'				=> "SISA",
					'DETAIL_STYLE'			=> 'background-color: white !important;',
					'ALIGN_TGLDP'			=> 'right',
					'VDEPO_TYPE' => '',
				));
					$tpl->parseConcatDynamic('row');
				}

				$previous_pid = $rs->fields['rm'];
		}
		
		$tpl->assign(array(
			'TITLE' 		=> strtoupper($base->getLang('Laporan Penerimaan Uang Muka')),
			'NO'			=> $base->getLang('No'),
			'NO.RM'		=> $base->getLang('No. RM'),
			'NO_KWITANSI'		=> $base->getLang('No. Kwitansi'),
			'NAMA'				=> $base->getLang('Nama'),
			'TGL_PEMBAYARAN'	=> $base->getLang('Tanggal'),
			'JML_UANG'=> $base->getLang('Jumlah Uang'),
			'PEMAKAIAN_UANG_MUKA'			=> $base->getLang('Uang Muka Yang Dipakai'),
			'SISA'		=> $base->getLang('Sisa'),
			'TUTUP'		=> $base->getLang('Tutup'),
			//'TITLE' 		=> $base->getLang('Report Uang Muka'),
			'CARI_RM'		=> $base->getLang('No. RM'),
			'CARI_NAMA'		=> $base->getLang('Nama'),
			//'DARI_TANGGAL'	=> $base->getLang('Dari Tanggal'),
			//'SAMPAI_TANGGAL'=> $base->getLang('s/d'),
			'FIND'			=> $base->getLang('Cari'),
			#'VCARI_RM'		=> $pid,
			'VCARI_RM'		=> $this->get_var('nm_rm'),
			'VCARI_NAMA'	=> $name_real,
			//'VSCARI_TANGGAL'=> $sdate,
			//'VECARI_TANGGAL'=> $edate,
			'TGLAWAL'		=> $base->getLang('Tanggal Awal'),
			'VTGL1'			=> $tgl1,
			'TGLAKHIR'		=> $base->getLang('Tanggal Akhir'),
			'VTGL2'			=> $tgl2,
			'TGL_PAY'		=> $base->getLang('Tanggal Payment'),
			'NO_REG'		=> $base->getLang('No. Registrasi'),
			'TGL_DP'		=> $base->getLang('Tanggal DP'),
			'XLS'       	=> $base->getLang('Ekspor Ke Excel'),
            'PRINT'     	=> $base->getLang('Print'),
            'TUTUP'     	=> $base->getLang('Tutup'),
            'VTOTDP'     	=> $this->format_money($base, $totdp, false),
            'VTOTUSE'     	=> $this->format_money($base, $totuse, false),
            'VTOTSISA'     	=> $this->format_money($base, $totsisa, false),
	    		'DEPOSIT_TYPE' => $deposit_type,
			'CHK_DEPOSIT_TYPE_0' => $deposit_type == -1 ? 'checked' : '',
			'CHK_DEPOSIT_TYPE_1' => $deposit_type == 1 ? 'checked' : '',
			'CHK_DEPOSIT_TYPE_2' => $deposit_type == 2 ? 'checked' : '',
			'SID'			=> MYSID
		));

		$this->tpl=$tpl;
	}

	function sub_report_dp_detail15102020($base)
	{
		#if ($_SESSION['userdata']->pid==1) $base->db->debug = true;

		$tpl = $base->_get_tpl("report_dp.html");

		$is_excel = $this->get_var('is_excel');
        $is_print = $this->get_var('is_print');
		if ($is_excel=='yes') {
            header('content-type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename=laporan_uang_muka.xls');
            $tpl = $base->_get_tpl('report_dp_prn.html');

            // CSS. dadan 2006-08-31
            $filename   = $base->kcfg['basedir']."/images/style.css";
            $fd         = fopen ($filename, "r");
            $css        = fread ($fd, filesize ($filename));
            fclose ($fd);
            $tpl->assign('STYLE.CSS', $css);

            $tpl->defineDynamicBlock('XLSHIDE');
            $tpl->assign('XLSHIDE', '');

            $this->no_format_money = true;
        } elseif ($is_print=='yes')
            $tpl = $base->_get_tpl('report_dp_prn.html');
		//$sdate=$this->get_var('stanggal_order',date('d-m-Y'));
		//$edate=$this->get_var('etanggal_order',date('d-m-Y'));
		$page = $this->get_var('row');
		$tpl->defineDynamicBlock('row');
		$pid = trim($this->get_var('nm_rm'));
		$name_real = trim($this->get_var('name_real'));
		$key_parse	= substr($pid,0,4);
		$tgl1 = $this->get_var('tgl1', date('d-m-Y'));
		$tgl2 = $this->get_var('tgl2', date('d-m-Y'));
		
		$rm_code = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='medical_code_id'");
		if($rm_code != '0')
		{
			if ($key_parse == $rm_code){
			$pid	= substr($pid,4);	
			}
		}
		
		/*$sql = "SELECT a.bpdid,a.pid,a.amount,a.modify_time,a.batch_num,b.name_real,b.deposit,TO_CHAR(a.modify_time,'dd-MM-YYYY') as date_deposite
		FROM bill_patient_deposit a,person b
		WHERE DATE(a.modify_time) BETWEEN DATE('".$sdate."') AND DATE('".$edate."') AND a.pid=b.pid";*/
		/*$sql = "SELECT a.pid as rm,b.name_real,(b.deposit)::BIGINT as sisa,(SUM(a.amount))::BIGINT as jml_um
				FROM bill_patient_deposit a,person b
				WHERE a.pid=b.pid
				";*/
		/*$sql = "SELECT a.pid AS rm, b.name_real, b.deposit AS sisa, SUM(a.amount) AS jml_um, DATE(xx.pay_date) AS pay_date, xx.no_reg, DATE(a.deposit_date) AS dp_date
				FROM bill_patient_deposit a, person b
				LEFT JOIN (SELECT aa.regpid, aa.pid, aa.no_reg, bb.bpid, cc.pay_date, cc.amount
					FROM regpatient aa
				    LEFT JOIN bill_patient bb ON (aa.regpid=bb.regpid)
				    INNER JOIN bill_patient_payment cc ON (bb.bpid=cc.bpid AND cc.pay_type=5)) xx ON (b.pid=xx.pid)
				WHERE b.pid=a.pid AND DATE(xx.pay_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2')";*/
		$sql = "SELECT a.pid AS rm, b.name_real, (b.deposit)::BIGINT AS sisa, (SUM(a.amount))::BIGINT AS jml_um, DATE(a.deposit_date) AS dp_date
				FROM bill_patient_deposit a,person b
				WHERE a.pid=b.pid AND DATE(a.deposit_date) BETWEEN DATE('$tgl1') AND DATE('$tgl2')";
				
		if($pid !='')
		{
			$pid = preg_replace("/\D/","",$pid);
			
			if(strlen($pid)>9)
			{
				die("<script>alert('Masukan No RM dengan Benar!!');window.location.replace('?mod=kasir_laporan&cmd=report_dp_detail&{SID}');</script>");
			}
			$sql .= " AND a.pid={$pid}";
		}
		
		if($name_real !='')
		{
			$sql .= " AND lower(b.name_real) LIKE lower('%{$name_real}%')";
		}
		
		#$sql .= " GROUP BY a.pid,b.name_real,b.deposit";
		#$sql .= " GROUP BY a.pid,b.name_real,b.deposit, DATE(xx.pay_date), xx.no_reg, DATE(a.deposit_date)";
		$sql .= " GROUP BY a.pid, b.name_real, b.deposit, DATE(a.deposit_date)";
		$sql .= " ORDER BY b.name_real, DATE(a.deposit_date) DESC";
		$rs=$base->dbQuery($sql);
		
		
	$rss= $base->db->Execute($sql);
	$count_row= $rss->RecordCount();

	$p = new TeraNavbar($base);
	//$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
	if ($is_excel=='yes' || $is_print=='yes')
		$rs = $base->dbQuery($sql);
	else
		$rs = $p->Execute($sql,20,20);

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
		
		if($rs->EOF)
		{
			$tpl->assignDynamic('row',array(
				'VNO'					=> '',
				'VNO_RM'				=> '',
				'VNAMA'					=> '',
				'VJML_UANG'				=> '',
				'VPEMAKAIAN_UANG_MUKA'	=> '',
				'VSISA'					=> '',
				'VDETAIL'				=> '',
				'VTGL_PAY'				=> '',
				'VNO_REG'				=> '',
				'VTGL_DP'				=> '',
			));
			$tpl->parseConcatDynamic('row');
		}
		$i=1;
		while(!$rs->EOF)
		{
		
		$totalum = $rs->fields['sisa'];
			  
			$tpl->assignDynamic('row',array(
				'VNO'					=> (($page*20)+$i),
				'VNO_RM'				=> $this->get_medical_record_id($rs->fields['rm']),
				//$prefix.$this->get_kwitansi_id($rs->fields['bpdid']),
				'VNAMA'					=> $rs->fields['name_real'],
				//$rs->fields['date_deposite'],
				'VJML_UANG'				=> $this->format_money($base, $rs->fields['jml_um'], false, 2),
				'VPEMAKAIAN_UANG_MUKA'	=> $this->format_money($base, ($rs->fields['jml_um']-$rs->fields['sisa']), false, 2),
				'VSISA'					=> $this->format_money($base, $rs->fields['sisa'], false, 2),
				'VDETAIL'				=> '<a onclick="NewWindow(\'?mod=kasir_laporan_noheader&cmd=report_dp_subdetail_result&pid='.$rs->fields['rm'].'&'.MYSID.'\',\'height=200,width=400\');"><img align="absmiddle" width="16" height="16" border="0" alt="Laporan Laboratorium" src="images/icon/data_medis.gif"></a>',
				'VTGL_PAY'				=> date('d-m-Y', strtotime($rs->fields['pay_date'])),
				'VNO_REG'				=> $rs->fields['no_reg'],
				'VTGL_DP'				=> date('d-m-Y', strtotime($rs->fields['dp_date'])),
			));
			$i++;
			$totdp += $rs->fields['jml_um'];
			$totuse += ($rs->fields['jml_um']-$rs->fields['sisa']);
			$totsisa += $rs->fields['sisa'];
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
		$tpl->assign(array(
			'TITLE' 		=> strtoupper($base->getLang('Laporan Penerimaan Uang Muka')),
			'NO'			=> $base->getLang('No'),
			'NO.RM'		=> $base->getLang('No. RM'),
			'NO_KWITANSI'		=> $base->getLang('No. Kwitansi'),
			'NAMA'				=> $base->getLang('Nama'),
			'TGL_PEMBAYARAN'	=> $base->getLang('Tanggal'),
			'JML_UANG'=> $base->getLang('Jumlah Uang'),
			'PEMAKAIAN_UANG_MUKA'			=> $base->getLang('Uang Muka Yang Dipakai'),
			'SISA'		=> $base->getLang('Sisa'),
			'TUTUP'		=> $base->getLang('Tutup'),
			//'TITLE' 		=> $base->getLang('Report Uang Muka'),
			'CARI_RM'		=> $base->getLang('No. RM'),
			'CARI_NAMA'		=> $base->getLang('Nama'),
			//'DARI_TANGGAL'	=> $base->getLang('Dari Tanggal'),
			//'SAMPAI_TANGGAL'=> $base->getLang('s/d'),
			'FIND'			=> $base->getLang('Cari'),
			#'VCARI_RM'		=> $pid,
			'VCARI_RM'		=> $this->get_var('nm_rm'),
			'VCARI_NAMA'	=> $name_real,
			//'VSCARI_TANGGAL'=> $sdate,
			//'VECARI_TANGGAL'=> $edate,
			'TGLAWAL'		=> $base->getLang('Tanggal Awal'),
			'VTGL1'			=> $tgl1,
			'TGLAKHIR'		=> $base->getLang('Tanggal Akhir'),
			'VTGL2'			=> $tgl2,
			'TGL_PAY'		=> $base->getLang('Tanggal Payment'),
			'NO_REG'		=> $base->getLang('No. Registrasi'),
			'TGL_DP'		=> $base->getLang('Tanggal DP'),
			'XLS'       	=> $base->getLang('Ekspor Ke Excel'),
            'PRINT'     	=> $base->getLang('Print'),
            'TUTUP'     	=> $base->getLang('Tutup'),
            'VTOTDP'     	=> $this->format_money($base, $totdp, false, 2),
            'VTOTUSE'     	=> $this->format_money($base, $totuse, false, 2),
            'VTOTSISA'     	=> $this->format_money($base, $totsisa, false, 2),
			'SID'			=> MYSID
		));
		$this->tpl=$tpl;
	}


	function sub_report_dp_detail_kasbun($base)
	{
		$tpl = $base->_get_tpl("report_dp.html");
		//$sdate=$this->get_var('stanggal_order',date('d-m-Y'));
		//$edate=$this->get_var('etanggal_order',date('d-m-Y'));
		$page = $this->get_var('row');
		$tpl->defineDynamicBlock('row');
		$pid = trim($this->get_var('nm_rm'));
		$name_real = trim($this->get_var('name_real'));
		$key_parse	= substr($pid,0,4);
		
		$rm_code = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='medical_code_id'");
		if($rm_code != '0')
		{
			if ($key_parse == $rm_code){
			$pid	= substr($pid,4);	
			}
		}
		
		/*$sql = "SELECT a.bpdid,a.pid,a.amount,a.modify_time,a.batch_num,b.name_real,b.deposit,TO_CHAR(a.modify_time,'dd-MM-YYYY') as date_deposite
		FROM bill_patient_deposit a,person b
		WHERE DATE(a.modify_time) BETWEEN DATE('".$sdate."') AND DATE('".$edate."') AND a.pid=b.pid";*/
		$sql = "SELECT a.pid as rm,b.name_real,(b.deposit)::BIGINT as sisa,(SUM(a.amount))::BIGINT as jml_um
				FROM bill_patient_deposit a,person b
				WHERE a.pid=b.pid
				";
				
		if($pid !='')
		{
			$pid = preg_replace("/\D/","",$pid);
			
			if(strlen($pid)>9)
			{
				die("<script>alert('Masukan No RM dengan Benar!!');window.location.replace('?mod=kasir_laporan&cmd=report_dp_detail&{SID}');</script>");
			}
			$sql .= " AND a.pid={$pid}";
		}
		
		if($name_real !='')
		{
			$sql .= " AND lower(b.name_real) LIKE lower('%{$name_real}%')";
		}
		
		$sql .= " GROUP BY a.pid,b.name_real,b.deposit";
		$rs=$base->dbQuery($sql);
		
		
	$rss= $base->db->Execute($sql);
	$count_row= $rss->RecordCount();

	$p = new TeraNavbar($base);
	//$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
	$rs = $p->Execute($sql,20,20);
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
		
		if($rs->EOF)
		{
			$tpl->assignDynamic('row',array(
				'VNO'					=> '',
				'VNO_RM'				=> '',
				'VNAMA'					=> '',
				'VJML_UANG'				=> '',
				'VPEMAKAIAN_UANG_MUKA'	=> '',
				'VSISA'					=> '',
				'VDETAIL'				=> '',
			));
			$tpl->parseConcatDynamic('row');
		}
		$i=1;
		while(!$rs->EOF)
		{
		
		$totalum = $rs->fields['sisa'];
			  
			$tpl->assignDynamic('row',array(
				'VNO'					=> (($page*20)+$i),
				'VNO_RM'				=> $this->get_medical_record_id($rs->fields['rm']),
				//$prefix.$this->get_kwitansi_id($rs->fields['bpdid']),
				'VNAMA'					=> $rs->fields['name_real'],
				//$rs->fields['date_deposite'],
				'VJML_UANG'				=> $rs->fields['jml_um'],
				'VPEMAKAIAN_UANG_MUKA'	=>  ($rs->fields['jml_um'] -$rs->fields['sisa']),
				'VSISA'					=> $rs->fields['sisa'],
				'VDETAIL'				=> '<a onclick="NewWindow(\'?mod=kasir_laporan_noheader&cmd=report_dp_subdetail_result&pid='.$rs->fields['rm'].'&'.MYSID.'\',\'height=200,width=400\');"><img align="absmiddle" width="16" height="16" border="0" alt="Laporan Laboratorium" src="images/icon/data_medis.gif"></a>',
			));
			$i++;
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
		$tpl->assign(array(
			'TITLE' 		=> $base->getLang('Report Uang Muka'),
			'NO'			=> $base->getLang('No'),
			'NO.RM'		=> $base->getLang('No. RM'),
			'NO_KWITANSI'		=> $base->getLang('No. Kwitansi'),
			'NAMA'				=> $base->getLang('Nama'),
			'TGL_PEMBAYARAN'	=> $base->getLang('Tanggal'),
			'JML_UANG'=> $base->getLang('Jumlah Uang'),
			'PEMAKAIAN_UANG_MUKA'			=> $base->getLang('Uang Muka Yang Dipakai'),
			'SISA'		=> $base->getLang('Sisa'),
			'TUTUP'		=> $base->getLang('Tutup'),
			'TITLE' 		=> $base->getLang('Report Uang Muka'),
			'CARI_RM'		=> $base->getLang('No. RM'),
			'CARI_NAMA'		=> $base->getLang('Nama'),
			//'DARI_TANGGAL'	=> $base->getLang('Dari Tanggal'),
			//'SAMPAI_TANGGAL'=> $base->getLang('s/d'),
			'FIND'			=> $base->getLang('Cari'),
			'VCARI_RM'		=> $pid,
			'VCARI_NAMA'	=> $name_real,
			//'VSCARI_TANGGAL'=> $sdate,
			//'VECARI_TANGGAL'=> $edate,
			'SID'			=> MYSID
		));
		$this->tpl=$tpl;
	}

	// start hendri 21-07-2018
	function sub_report_dp_subdetail_result_new($base) {
		$tpl = $base->_get_tpl("report_dp_subdetail_new.html");
		$tpl->defineDynamicBlock('row');

		$date_now 	= date('d F Y');
		$now 		= date('d-m-Y h:i:s');
		$pid 		= $this->get_var('pid');

		$sql = "(
					SELECT a.bpdid as bpdid,TO_CHAR(a.create_time,'DD-MM-YYYY  HH:MM:SS') as create_time,(a.amount)::BIGINT as jml_um,null as depo_amount,'' as amount_back
					FROM bill_patient_deposit a WHERE a.pid={$pid} ORDER BY a.create_time
				)
				UNION ALL
				(
					SELECT a.bpid as bpdid,TO_CHAR(a.pay_date,'DD-MM-YYYY  HH:MM:SS') as create_time,null as jml_um,(a.depo_amount)::BIGINT as depo_amount,'' as amount_back
					FROM bill_patient_payment a,bill_patient b,regpatient c WHERE a.bpid=b.bpid AND b.regpid=c.regpid AND c.pid={$pid} AND a.depo_amount <> 0
					ORDER BY a.pay_date
				)
				UNION ALL
				(
					SELECT bppid as bpdid,TO_CHAR(payback_date,'DD-MM-YYYY  HH:MM:SS') as create_time,null as jml_um,null as depo_amount,(amount)::TEXT as amount_back
					FROM bill_patient_payback
					WHERE pid={$pid} ORDER BY payback_date
				)";			
		$rs=$base->dbQuery($sql);

		$name 			= $base->dbGetOne("SELECT name_real FROM person WHERE pid={$pid}");
		$petugas_kasir 	= '';	

		while(!$rs->EOF) {
			if($rs->fields['jml_um'] != null ) {
				$prefix = "DP";
				$kw = $this->get_kwitansi_id($rs->fields['bpdid']);
			} else if($rs->fields['depo_amount'] != null ) {
				$prefix = "";
				$kw = $this->get_patient_bill_no($base, $rs->fields['bpdid']);
			} else if($rs->fields['amount_back'] != '') {
				$prefix = "PU";
				$kw = $this->get_kwitansi_id($rs->fields['bpdid']);
			} else {
				$prefix = "";
				$kw = '';
			}
			
			if($rs->fields['amount_back'] != '') {
				$amount_back = intval($rs->fields['amount_back']);
			} else {
				$amount_back = '';
			}

			$terbilang = $base->money2string($rs->fields['jml_um'], $_SESSION['language']);
			
			$tpl->assignDynamic('row',array(
				'VNAMA'			=> $name,
				'VNO_KW'		=> $prefix.$kw,
				'VTGL_UM'		=> $rs->fields['create_time'],
				'VJML_UANG'		=> $this->format_money($base, $rs->fields['jml_um']).",-",
				'VTERBILANG'	=> "<i>".$terbilang." RUPIAH </i>",
				'VJML_BYR'		=> $rs->fields['depo_amount'],
				'VJML_BACK'		=> $amount_back
			));

			$total_um	+= $rs->fields['jml_um'];
			$total_byr	+= $rs->fields['depo_amount'];
			$total_back += $amount_back;

			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}

		$totalsisa = $base->dbGetOne("SELECT (deposit)::BIGINT FROM person WHERE pid = {$pid}");

		// $nama = ($rs->fields['pid']!='0')?$rs->fields['name_real'] .' '. $rs->fields['name_marga']:$this->_get_patient_bebas_name($base,$regpid);
		// $petugas_kasir = $rs->fields['namap'];

		$this->info_rs($base,$tpl);

		$tpl->assign(array(
			'KWITANSI'		=> $base->getLang('kwitansi'),
			'PETUGAS'		=> $base->getLang('Petugas Kasir'),
			'PENERIMA'		=> $base->getLang('Penerima'),
			'TANGGAL_CETAK'	=> $base->getLang('Tanggal Cetak'),
			'PRINT'			=> $base->getLang('print'),
			'CLOSE'			=> $base->getLang('close'),
			'VDATE'			=> $date_now,
			'VNOW'			=> $now,
			'VPETUGAS'		=> $petugas_kasir,
			'TITLE'			=> $base->getLang('Detail Pemakaian Uang Muka ').' ('.$name_real.')',
			'NO_RM'			=> $base->getLang('NO RM'),
			'NAMA'			=> $base->getLang('Nama'),
			'VNO_RM'		=> $this->get_medical_record_id($pid),
			'VNAMA'			=> $name_real,
			'TOTALUM'		=> $base->getLang('Total Uang Muka'),
			'TOTALBYR'		=> $base->getLang('Total Yang Sudah Dipakai'),
			'TOTAL_BACK'	=> $base->getLang('Total Yang Dikembalikan'),
			'JML_BACK'		=> $base->getLang('Jumlah Dikembalikan'),
			'VTOTAL_BACK'	=> $total_back,
			'VTOTAL_UM'		=> $total_um,
			'VTOTAL_BYR'	=> $total_byr,
			'VTOTALSISA'	=> $totalsisa,
			'TUTUP'			=> $base->getLang('Tutup'),
			'NO.KW'			=> $base->getLang('No Kwitansi'),
			'TGL_UM'		=> $base->getLang('Tanggal'),
			'JML_UANG'		=> $base->getLang('Jumlah Uang Muka'),
			'TGL_BYR'		=> $base->getLang('Tanggal Bayar'),
			'JML_BYR'		=> $base->getLang('Jumlah Dipakai'),
			'SISA'			=> $base->getLang('Sisa'),
		));
		$this->tpl=$tpl;
	}
	// end hendri 21-07-2018
	
	function sub_report_dp_subdetail_result($base)
	{
		if($this->S['userdata']->pid == 1) $base->db->debug = 1;
		$tpl = $base->_get_tpl("report_dp_subdetail.html");
		$pid = $this->get_var('pid', null, 'int');
		$deposit_type = $this->get_var('deposit_type', null, 'int');
		$addSqlDT = "";
		if($deposit_type && $deposit_type != -1){
			$addSqlDT = "AND a.deposit_type = $deposit_type";

			$pay_type = $deposit_type == 2 ? '12' : '5';
			$addSqlPT = "AND a.pay_type = $pay_type";

			$deposit_type2 = $deposit_type == 2 ? 'paket' : 'regular';
			$addSqlDT2 = "AND deposit_type = '$deposit_type2'";
		}
		$tpl->defineDynamicBlock('row');
		$name_real = $base->dbGetOne("SELECT name_real FROM person WHERE pid={$pid}");
		$sql = "(SELECT a.bpdid as bpdid,TO_CHAR(a.create_time,'DD-MM-YYYY  HH:MM:SS') as create_time,(a.amount)::BIGINT as jml_um,null as depo_amount,'' as amount_back, (CASE WHEN a.deposit_type = 2 THEN 'Paket' ELSE 'Regular' END) as deposit_type_txt
				FROM bill_patient_deposit a WHERE a.pid={$pid} $addSqlDT ORDER BY a.create_time)
				UNION ALL
				(SELECT a.bpid as bpdid,TO_CHAR(a.pay_date,'DD-MM-YYYY  HH:MM:SS') as create_time,null as jml_um,(a.depo_amount)::BIGINT as depo_amount,'' as amount_back, (CASE WHEN a.pay_type = 5 THEN 'Regular' WHEN a.pay_type = 12 THEN 'Paket' ELSE '' END) as deposit_type_txt
				FROM bill_patient_payment a,bill_patient b,regpatient c WHERE a.bpid=b.bpid AND b.regpid=c.regpid AND c.pid={$pid} AND a.depo_amount <> 0 $addSqlPT
				ORDER BY a.pay_date)
				UNION ALL
				(
					SELECT bppid as bpdid,TO_CHAR(payback_date,'DD-MM-YYYY  HH:MM:SS') as create_time,null as jml_um,null as depo_amount,(amount)::TEXT as amount_back, (CASE WHEN deposit_type = 'paket' THEN 'Paket' WHEN deposit_type = 'regular' THEN 'Regular' ELSE '' END) as deposit_type_txt
					FROM bill_patient_payback
					WHERE pid={$pid} $addSqlDT2 ORDER BY payback_date
				)";
		$rs=$base->dbQuery($sql);
		while(!$rs->EOF)
		{
			if($rs->fields['jml_um'] != null )
			{
				$prefix = "DP";
				$kw = $this->get_kwitansi_id($rs->fields['bpdid']);
			}
			else if($rs->fields['depo_amount'] != null )
			{
				$prefix = "";
				$kw = $this->get_patient_bill_no($base, $rs->fields['bpdid']);
			}
			else if($rs->fields['amount_back'] != '')
			{
				$prefix = "PU";
				$kw = $this->get_kwitansi_id($rs->fields['bpdid']);
			}
			else
			{
				$prefix = "";
				$kw = '';
			}
			
			if($rs->fields['amount_back'] != '')
			{
				$amount_back = intval($rs->fields['amount_back']);
			}
			else
			{
				$amount_back = '';
			}
			
			$tpl->assignDynamic('row',array(
				'VNO_KW'					=> $prefix.$kw,
				'VTGL_UM'				=> $rs->fields['create_time'],
				'VJML_UANG'					=> $rs->fields['jml_um'],
				'VJML_BYR'	=>  $rs->fields['depo_amount'],
				'VJML_BACK'	=> $amount_back,
				'VDEPO_TYPE' => $rs->fields['deposit_type_txt'],
			));
			$total_um+=$rs->fields['jml_um'];
			$total_byr+=$rs->fields['depo_amount'];
			$total_back +=$amount_back;
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
		$totalsisa = $base->dbGetOne("SELECT (deposit)::BIGINT FROM person WHERE pid = {$pid}");
		
		$tpl->assign(array(
			'TITLE'			=> $base->getLang('Detail Pemakaian Uang Muka ').' ('.$name_real.')',
			'NO_RM'			=> $base->getLang('NO RM'),
			'NAMA'			=> $base->getLang('Nama'),
			'VNO_RM'		=> $this->get_medical_record_id($pid),
			'VNAMA'			=> $name_real,
			'TOTALUM'		=> $base->getLang('Total Uang Muka'),
			'TOTALBYR'		=> $base->getLang('Total Yang Sudah Dipakai'),
			'TOTAL_BACK'	=> $base->getLang('Total Yang Dikembalikan'),
			'JML_BACK'		=> $base->getLang('Jumlah Dikembalikan'),
			'VTOTAL_BACK'	=> $total_back,
			'VTOTAL_UM'		=> $total_um,
			'VTOTAL_BYR'	=> $total_byr,
			'VTOTALSISA'	=> $totalsisa,
			'TUTUP'			=> $base->getLang('Tutup'),
			'NO.KW'			=> $base->getLang('No Kwitansi'),
			'TGL_UM'		=> $base->getLang('Tanggal'),
			'JML_UANG'		=> $base->getLang('Jumlah Uang Muka'),
			'TGL_BYR'		=> $base->getLang('Tanggal Bayar'),
			'JML_BYR'		=> $base->getLang('Jumlah Dipakai'),
			'SISA'			=> $base->getLang('Sisa'),
		));
		$this->tpl=$tpl;
	}
	
	/** list payback down payment */
  function sub_dp_payback_old($base)/*{{{*/
  {
	//$base->db->debug = true;
    $d = new dateparse;
    $tpl = $base->_get_tpl('payback_dp_pasien.html');
    $tpl->defineDynamicBlock('row');

    $tgl_awal = $this->get_var('tgl_awal',date('d-m-Y'));
    $tgl_akhir = $this->get_var('tgl_akhir',date('d-m-Y'));
    $name = $this->get_var('name');
    $pids = $this->get_var('pid');
	$pid = trim(str_replace('-','',$pids));
	
	$addSql='';
	if($tgl_awal != '' AND $tgl_akhir!='') $addSql .= "AND date(b.payback_date) BETWEEN date('$tgl_awal') AND date('$tgl_akhir')";
	if($name !='') $addSql .= "AND p.name_real ILIKE '%$name%' ";
	if($pid !='') $addSql .= "AND p.pid = $pid ";

    $this->_fill_static_bill($base,$tpl,$regpid);

	$sql = "SELECT p.pid, p.name_real, b.bppid,
				(select x.name_real from person x where x.pid = b.create_id) as create_by,
				b.payback_date, b.amount,b.pid,b.ket as description
			FROM bill_patient_payback b,person p
			WHERE b.pid=p.pid $addSql ORDER BY payback_date DESC";
	
	if(!empty($this->P))	$arr=$this->P;
	else if(!empty($this->Q))	$arr=$this->Q;
	foreach($arr as $k => $v){
		if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
	}  
		
	$link .= $add_link;
	global $QUERY_STRING;
	$QUERY_STRING = $link;
	
    $p = new TeraNavbar($base);
	$maxnum = 15;
    $rs = $p->Execute($sql,$maxnum ,10);
    $l = "";
    $links = $p->getlinks("all", "on");
		
	for ($y = 0; $y < count($links); $y++) {
		$l .= $links[$y] . "&nbsp;&nbsp;";
	}
	$tpl->assign('PREVNEXT',$l);

	if ($rs->EOF) {
			$tpl->Assign('row','');
	}
	$no = $arr['row']*$maxnum;
	
    while (!$rs->EOF) 
	{			
		$no++;
		$bgcol = "";
		#$tipe = "(".$base->getLang('Pengembalian Uang Muka').")";
		$prefix = "PU";
		$bppid = $rs->fields['bppid'];
		$nonecc = 'none';
		$pid = $rs->fields['pid'];
		
		$tipe = trim($rs->fields['description'] . ' (Create By : ' . $rs->fields['create_by'] . ')');
		
		$rm =  $this->get_medical_record_id($pid);
		$nama = $rs->fields['name_real'];
		
		$tpl->assignDynamic('row', array(
			'VNO'      => $no,
			'BPDID'    => $rs->fields['bpdid'],
			'SID'      => MYSID,
			'PID'      => $pid,
			'VNAME'      => $nama,
			'VRM'      => $rm,
			'BPPID'      => $bppid,
			'REGPID'   => $regpid,
			'PAYSTATUS'=> $status,
			'TIPE'=> $prefix,
			'VTIPE'=> $tipe,
			'BGCOL'=> $bgcol,
			'VNKWI'    => $prefix.$this->get_kwitansi_id($rs->fields['bppid']),
			'VTGLK'    => $d->dbtstamp2stringlong($rs->fields['payback_date']),
			'VJUMLAH'  => $this->format_money($base,$rs->fields['amount']),
			'SHOW'     =>($rs->fields['pay_type']==2) ? '' : 'none',
        ));
		$tpl->parseConcatDynamic('row');	
		
		$rs->moveNext();	 
    }

	$tpl->assign(array(
		'TITLE'		=> $base->getlang('Report Pengembalian Uang Muka'),
		'VTGL_AWAL'	=> $tgl_awal,
		'VTGL_AKHIR'	=> $tgl_akhir,
		'VNAME'	=> $name,
		'VNORM'	=> $pids,
	));

    $this->tpl = $tpl;
  }/*}}}*/

//last modified by cv 200816
  function sub_dp_payback($base)/*{{{*/
  {
	//$base->db->debug = true;
    $d = new dateparse;

    $tgl_awal = $this->get_var('tgl_awal',date('d-m-Y'));
    $tgl_akhir = $this->get_var('tgl_akhir',date('d-m-Y'));
    $name = $this->get_var('name');
    $pids = $this->get_var('pid');
    $kelasa = $this->get_var('kelas');
    $ruangana= $this->get_var('ruangan');
	$pid = trim(str_replace('-','',$pids));
    
    $excel      = $this->get_var('is_excel');    
    $prn        = $this->get_var('prn');
    
    $tpl = $base->_get_tpl('payback_dp_pasien_new.html');
    $tpl->defineDynamicBlock(array('row','print','search'));
    
    //XLS ATAU HTML ?
    if ($excel == 't')
    {
        $tpl->Assign('search','');
        $tpl->Assign('print','');
        $tableTitle = 'tableTitle';
        header('content-type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename=payback_dp_pasien_new.xls');
        
        $filename   = $base->kcfg['basedir']."/images/style.css";
        $fd         = fopen ($filename, "r");
        $css        = fread ($fd, filesize ($filename));
        fclose ($fd);
        $filename   = $base->kcfg['basedir']."assets/styles/reset.css";
        $fd         = fopen ($filename, "r");
        $css        .= fread ($fd, filesize ($filename));
        fclose ($fd);
        $filename   = $base->kcfg['basedir']."assets/styles/frame.css";
        $fd         = fopen ($filename, "r");
        $css        .= fread ($fd, filesize ($filename));
        fclose ($fd);
        $newtpl     = $base->_get_tpl('one_var.html');
        $newtpl->assign('ONE'  , '<html><head><style>'.$css.'</style></head><body>');
        $newtpl->parseConcat();
        $this->no_format_money = true;
    }
    else if($prn == 't')
    {
        $tpl->Assign('search','');
        $tableTitle = 'print';
    }else{
        $tpl->Assign('print','');
        $tableTitle = 'tableTitle';
    }

     //menampilkan kelas by icep 010612
        $sql = "SELECT class_name,hcid FROM hotel_class ORDER BY hcid ASC";
		$kelas = $base->dbquery($sql);
		
		//menampilkan ruangan by rino 
		#$sql_ruangan = "SELECT a.class_name||' - '||b.room_prefix,hrid FROM hotel_class a LEFT JOIN hotel_room b ON (a.hcid=b.hcid) WHERE a.hcid<>0 ORDER BY a.hcid,b.room_nr ASC";

		// Menampilkan Ruangan By Rahmat
		$sql_ruangan = "SELECT TRIM(room_prefix) AS name, TRIM(room_prefix) AS id FROM hotel_room GROUP BY TRIM(room_prefix) ORDER BY TRIM(room_prefix)";
		$ruangan = $base->dbquery($sql_ruangan);
    
    $tpl->assign(array(            
        'listing'   => ($this->get_var('prn') == 't')? 'print' : 'listing',
        'ACTION'	=> '?mod=kasir_laporan&cmd=dp_payback&'.MYSID,
        'mod_excel' => '?mod=kasir_laporan_noheader&cmd=dp_payback&'.MYSID,
        'sid'       => MYSID,
        	'VKELAS'		=> $kelas->getMenu2('kelas',$kelasa,true,0,true,'class="textbox" id="kelasq"'),
				'COMBORUANGAN'	=> $ruangan->getMenu2('ruangan',$ruangana,true,0,true,'class="textbox" id="ruanganq"'),
       
   	));
	
	$addSql='';
	if($tgl_awal != '' AND $tgl_akhir!='') $addSql .= "AND date(b.payback_date) BETWEEN date('$tgl_awal') AND date('$tgl_akhir')";
	if($name !='') $addSql .= "AND p.name_real ILIKE '%$name%' ";
	if($pid !='') $addSql .= "AND p.pid = $pid ";

	if($this->get_var('kelas') != '')
	{
		$addSql .= " AND (SELECT hcid from hotel_room where hrid = (SELECT hrid from hotel_bed where hbid = q.current_bed_nr)) = '".$this->get_var('kelas')."'";
	}

	if($this->get_var('ruangan') != '')
	{
		$addSql .= "AND lower((SELECT room_prefix from hotel_room where hrid = (SELECT hrid from hotel_bed where hbid = q.current_bed_nr))) like lower('%".$this->get_var('ruangan')."%')";
	}

	if($this->get_var('ruangan') != '' || $this->get_var('kelas') != '')
	{
		$add_join = "INNER JOIN regpatient q on (b.pid = q.pid and q.is_inpatient = 't')";
	}

    $this->_fill_static_bill($base,$tpl,$regpid);

	
    $sql = "
            SELECT p.pid, p.name_real, b.bppid,
				(select x.name_real from person x where x.pid = b.create_id) as create_by,
				b.payback_date, b.amount,b.pid,b.ket as description,
                (SELECT SUM(aa.amount) FROM bill_patient_deposit aa WHERE aa.pid=p.pid AND DATE(aa.deposit_date) <= DATE(b.payback_date)) AS total_um,
                (
                	SELECT SUM (CASE WHEN r.ins_pay_type = 1 THEN
                			aa.total_amount
                        WHEN r.ins_pay_type <> 1 THEN
                        	(aa.total_amount + aa.total_discount)
                    	ELSE 0 END)
                	FROM bill_patient aa
                    INNER JOIN bill_patient_payment bb ON (bb.bpid=aa.bpid)
                    INNER JOIN regpatient r ON (r.regpid = aa.regpid)
                    WHERE r.pid=p.pid AND bb.pay_type=5 AND DATE(bb.pay_date) <= DATE(b.payback_date)
                ) AS total_bill
			FROM bill_patient_payback b
            	INNER JOIN person p ON (b.pid=p.pid)
            	".$add_join."
			WHERE  1=1 ".$addSql."
            ORDER BY payback_date DESC
    ";
//echo "<pre>".$sql."</pre>";
  
	
	if(!empty($this->P))	$arr=$this->P;
	else if(!empty($this->Q))	$arr=$this->Q;
	foreach($arr as $k => $v){
		if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
	}  
		
	$link .= $add_link;
	global $QUERY_STRING;
	$QUERY_STRING = $link;
	
    $p = new TeraNavbar($base);
	//$maxnum = 15;
    //$rs = $p->Execute($sql,$maxnum ,10);
    if ($excel == 't')
    {
      $rs = $base->dbquery($sql); //ngga ada paging
    }
    else
    {
      $rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
    }
    $l = "";
    $links = $p->getlinks("all", "on");
		
	for ($y = 0; $y < count($links); $y++) {
		$l .= $links[$y] . "&nbsp;&nbsp;";
	}
	$tpl->assign('PREVNEXT',$l);

	if ($rs->EOF) {
			$tpl->Assign('row','');
	}
	$no = $arr['row']*$maxnum;
	
    while (!$rs->EOF) 
	{			
		$no++;
		$bgcol = "";
		#$tipe = "(".$base->getLang('Pengembalian Uang Muka').")";
		$prefix = "PU";
		$bppid = $rs->fields['bppid'];
		$nonecc = 'none';
		$pid = $rs->fields['pid'];
		
		$tipe = trim($rs->fields['description'] . ' (Create By : ' . $rs->fields['create_by'] . ')');
		
		$rm =  $this->get_medical_record_id($pid);
		$nama = $rs->fields['name_real'];
		
		$tpl->assignDynamic('row', array(
			'VNO'      => $no,
			'BPDID'    => $rs->fields['bpdid'],
			'SID'      => MYSID,
			'PID'      => $pid,
			'VNAME'      => $nama,
			'VRM'      => $rm,
			'BPPID'      => $bppid,
			'REGPID'   => $regpid,
			'PAYSTATUS'=> $status,
			'TIPE'=> $prefix,
			'VTIPE'=> $tipe,
			'BGCOL'=> $bgcol,
			'VNKWI'    => $prefix.$this->get_kwitansi_id($rs->fields['bppid']),
			'VTGLK'    => $d->dbtstamp2stringlong($rs->fields['payback_date']),
			'VJUMLAH'  => ($excel == 't')? $rs->fields['amount'] : $this->format_money($base,$rs->fields['amount']),
			'SHOW'     =>($rs->fields['pay_type']==2) ? '' : 'none',
            'VTOTUM'   => ($excel == 't')? $rs->fields['total_um'] : $this->format_money($base,$rs->fields['total_um']),
            'VTOTBILL' => ($excel == 't')? $rs->fields['total_bill'] : $this->format_money($base,$rs->fields['total_bill']),
        ));
		$tpl->parseConcatDynamic('row');	
		
		$rs->moveNext();	 
    }

	$tpl->assign(array(
		'TITLE'		=> strtoupper($base->getlang('Laporan Pengembalian Uang Muka')),
		'VTGL_AWAL'	=> $tgl_awal,
		'VTGL_AKHIR'	=> $tgl_akhir,
		'VNAME'	=> $name,
		'VNORM'	=> $pids,
	));

    $this->tpl = $tpl;
  }/*}}}*/

  function sub_report_acknowledge ($base) /*{{{*/
  {
		$base->db->debug = true;

		$dept_id = $this->get_var('id_luar');

		if ($this->get_var('cetak') == 'yes') $tpl = $base->_get_tpl('lap_acknowledge_print.html');
		else $tpl = $base->_get_tpl('lap_acknowledge.html');

		$tpl->defineDynamicBlock('row');

		$dp = New DateParse;
		$sql_layanan = $base->dbQuery("SELECT 'APOTEK', 1 UNION ALL SELECT 'RADIOLOGI', 2 UNION ALL SELECT 'LABORATORIUM', 3");
		$slc = $sql_layanan->GetMenu2('layanan', $this->get_var('layanan'), true, false, 0, 'class="textbox" id="layanan"');

		$start = $this->get_var('tgl1', date('d-m-Y'));
		$end = $this->get_var('tgl2', date('d-m-Y'));
		$layanan = $this->get_var('layanan');

		$tpl->assign(array(
			'tgl1'          => $start,
			'tgl2'          => $end,
			'VJENISLAYANAN' => $slc,
		));

		if ($layanan == 1) $addsql = " AND a.kode_trans IS NOT NULL";
		elseif ($layanan == 2) $addsql = " AND a.romid IS NOT NULL";
		elseif ($layanan == 3) $addsql = " AND a.locid IS NOT NULL";
		$sql = "SELECT a.create_id, TO_CHAR(a.create_time, 'DD MONTH YYYY HH24:MI:SS') AS create_time,
				b.pid, b.current_dept_nr, a.locid, a.kode_trans, a.romid, a.description, c.name_real,
				b.regpid, a.modify_id --, a.alasan_acknowledge
				,g.no_resep
				,h.class_name||' - '||h.room_prefix as ruangan
			FROM note_patient a
			JOIN regpatient b ON b.regpid = a.regpid
			JOIN person c ON c.pid = b.pid
			LEFT JOIN (
				SELECT MAX(kode_trans) as kode_trans,kode_trans_daily FROM transaksi
					GROUP BY kode_trans_daily
				) d ON (d.kode_trans_daily = a.kode_trans)
			LEFT JOIN laboratory_order_chem e ON (e.locid = a.locid)
			LEFT JOIN radiologi_order_mst f ON (f.romid = a.romid)
			LEFT JOIN transaksi_daily g ON (g.kode_trans = a.kode_trans)
			LEFT JOIN vhotel_allbed h ON (h.hbid = b.current_bed_nr AND b.is_inpatient='t')
			WHERE a.is_closed = 't' AND DATE(a.create_time) BETWEEN '$start' AND '$end' $addsql
			AND (CASE WHEN a.kode_trans IS NOT NULL THEN d.kode_trans ISNULL
				ELSE (CASE WHEN a.locid IS NOT NULL THEN e.is_valid = 'f'
				ELSE (CASE WHEN a.romid IS NOT NULL THEN f.is_valid = 'f'
				ELSE (1 = 1) END) END) END)";
		$rs = $base->dbQuery($sql);

		if ($rs->EOF)
			$tpl->assign('row', '<tr><td colspan="8" align="center">Data Tidak Ditemukan</td></tr>');

		$no = 1;
		while (!$rs->EOF)
		{
			$pidUser = $rs->fields['modify_id'];

			$sql = "SELECT name_real FROM person WHERE pid = ".$pidUser;
			$nameUser = $base->dbGetOne($sql);

			$dept = $rs->fields['current_dept_nr'];

			$sql = "SELECT name_formal FROM department WHERE did = ".$dept;
			$department = $base->dbGetOne($sql);

			$layanan = "";
			$desc = "";
			if ($rs->fields['locid'] != NULL)
			{
				$layanan = "Laboratorium";
				$desc = " No ".$rs->fields['locid'];
			}
			elseif ($rs->fields['kode_trans'] != NULL)
			{
				$layanan = "Apotik";
				//$sql = "SELECT no_resep FROM transaksi_daily WHERE kode_trans = ".$rs->fields['kode_trans'];
				$noResep = $rs->fields['no_resep'];//$base->dbGetOne($sql);

				$desc = " No ".$noResep;
			}
			elseif ($rs->fields['romid'] != NULL)
			{
				$layanan = "Radiologi";
				$desc =" No ".$rs->fields['romid'];
			}

			if ( $dept == 5 ) {
				$department .= ' <b>( '.$rs->fields['ruangan']. ' )</b> ';
			}

			$tpl->assignDynamic('row', array(
				'VNO'           => $no,
				'VNORM'         => $this->get_medical_record_id($rs->fields['pid']),
				// 'VACKNOWLEDGE'       =>$dp->dbtstamp2stringina($rs->fields['create_time']),
				'VACKNOWLEDGE'  => $rs->fields['create_time'],
				'VNAMA'         => $rs->fields['name_real'],
				'VUNIT'         => $department,
				'VLAYANAN'      => $layanan,
				'VUSER'         => $nameUser,
				'VDESC'         => $rs->fields['description'].$desc,
				'VDETAIL'       => '',
				'VALASAN'       => $rs->fields['alasan_acknowledge'],
				'VKODE_TRANS'   => $rs->fields['kode_trans'],
				'DISP_DETAIL' 	=> $rs->fields['kode_trans'] == '' ? 'hidden' : '',
				'SID'						=> MYSID,
			));

			$tpl->parseConcatDynamic('row');

			$no += 1;
			$rs->MoveNext();
		}

		$tpl->assign(array(
			'NO REG'                => $base->getLang('No. Registrasi'),
			'Laporan Acknowledge'   => $base->getLang('Laporan Acknowledge'),
			'Periode_Tanggal'       => $base->getlang('Periode Tanggal'),
			'Tipe_Kunjungan'        => $base->getLang('Tipe Kunjungan'),
			'Tampil'                => $base->getLang('Tampil'),
			'Tutup'                 => $base->getLang('Tutup'),
			'Tanggal Registrasi'    => $base->getlang('Tanggal registrasi'),
			'No.Rekam'              => $base->getLang('No.Rekam Medis'),
			'Nama_Pasien'           => $base->getLang('Nama Pasien'),
			'Unit'                  => $base->getLang('Unit Pelayanan'),
			'alamat'                => $base->getLang('alamat perujuk'),
			'Tanggal Acknowledge'   => $base->getLang('Tanggal Acknowledge'),
			'Layanan'               => $base->getLang('Layanan'),
			'Detail'                => $base->getLang('Detail'),
			'Desc'                  => $base->getLang('Deskripsi'),
			'User Aknowledge'       => $base->getLang('User Aknowledge'),
			'tgl_start'             => $start,
			'tgl_end'               => $end,
			'DATE'                  => 'Periode '.$start.' - '.$end,
			'SID'                   => MYSID,
		));

		$this->tpl = $tpl;

  }/*}}}*/

	function sub_detail_acknowledge ($base) /*{{{*/
	{
		// if ($this->S['userdata']->pid == 1) $base->db->debug = true;

		$tpl = $base->_get_tpl('detail_acknowledge.html');

		$kode_trans = $this->get_var('kode_trans');

		$sqh = "SELECT a.no_resep, a.nama_pasien, a.norm, a.asal_pasien, a.tanggal::date, a.status_pasien, a.kode_dr,
				a.acknowledge_time, get_name(a.userid_acknowledge) AS user_ack
			FROM transaksi_daily a 
			WHERE a.kode_trans = {$kode_trans}";
		$rh = $base->dbquery($sqh);

		$tpl->assign(array(
			'MRN' 								=> $this->get_medical_record_id($rh->fields['norm']),
			'DOCTOR' 							=> $this->_get_doctor_name($base, $rh->fields['kode_dr']),
			'NAME'                => $rh->fields['nama_pasien'],
			'vresep'              => $rh->fields['no_resep'],
			'vtanggal_ack' 				=> $rh->fields['tanggal'],   
			'vuser_ack' 					=> $rh->fields['user_ack'],
			'vasal_pasien'        => $rh->fields['asal_pasien'],
		));

		$sql = "SELECT a.kode_trans_d, a.kode_brg, a.nama_barang, a.signa, a.duration, a.banyak, c.satuan
			FROM transaksi_daily_d a
			LEFT JOIN mst_satuan c ON a.satuan_dosis ILIKE c.kode_satuan
			WHERE a.kode_trans = $kode_trans
			ORDER BY a.kode_trans_d";
		$rs = $base->dbQuery($sql);

		$tpl->defineDynamicBlock(array('row'));
		$no = 1;
		while(!$rs->EOF) {
			$tpl->assignDynamic('row', array(
				'VNO' => $no,
				'VNAMA_OBAT' => $rs->fields['nama_barang'],
				'VSIGNA' => $rs->fields['signa'],
				'VDURASI' => $rs->fields['duration'],
				'VQTY' => (float) $rs->fields['banyak'],
				'VSATUAN' => $rs->fields['satuan'],
			));
			$tpl->parseConcatDynamic('row');

			if ($rs->fields['kode_brg'] == 'OBT00000') {
				$sql_d = "SELECT a.kode_brg, a.nama_barang, a.banyak, c.satuan
					FROM transaksi_daily_puyer_d a
					LEFT JOIN mst_satuan c ON a.kode_satuan ILIKE c.kode_satuan
					WHERE a.kode_trans_d = {$rs->fields['kode_trans_d']}
					ORDER BY a.kode_trans_d_pd";
				$rs_d = $base->dbQuery($sql_d);

				$tpl->assignDynamic('row', array(
					'VNO' => '',
					'VNAMA_OBAT' => '',
					'VSIGNA' => '',
					'VDURASI' => '',
					'VQTY' => '',
					'VSATUAN' => '',
				));
				if ($rs_d->EOF) {
					$tpl->assignDynamic('row', array(
						'VNAMA_OBAT' => '&emsp;&emsp;'.'Tidak ada detail racikan',
					));
				}

				while(!$rs_d->EOF) {
					$tpl->assignDynamic('row', array(
						'VNAMA_OBAT' => $rs_d->fields['nama_barang'],
						'VQTY' => (float) $rs_d->fields['banyak'],
						'VSATUAN' => $rs_d->fields['satuan'],
					));
					$tpl->parseConcatDynamic('row');
					$rs_d->moveNext();
				}
			}

			$no++;
			$rs->moveNext();
		}

		$this->tpl = $tpl;
	} /*}}}*/

	function sub_report_acknowledge_old ($base) /*{{{*/
	{
	    // $base->db->debug = true;

	    $dept_id = $this->get_var('id_luar');

	    if ($this->get_var('cetak') == 'yes') $tpl = $base->_get_tpl('lap_acknowledge_print.html');
	    else $tpl = $base->_get_tpl('lap_acknowledge.html');

	    $tpl->defineDynamicBlock('row');

	    $dp = New DateParse;
	    $sql_layanan = $base->dbQuery("SELECT 'APOTEK', 1 UNION ALL SELECT 'RADIOLOGI', 2 UNION ALL SELECT 'LABORATORIUM', 3");
	    $slc = $sql_layanan->GetMenu2('layanan', $this->get_var('layanan'), true, false, 0, 'class="textbox" id="layanan"');

	    $start = $this->get_var('tgl1', date('d-m-Y'));
	    $end = $this->get_var('tgl2', date('d-m-Y'));
	    $layanan = $this->get_var('layanan');

	    $tpl->assign(array(
	        'tgl1' 			=> $start,
	        'tgl2'			=> $end,
	        'VJENISLAYANAN'	=> $slc,
	    ));

	    if ($layanan == 1) $addsql = " AND a.kode_trans IS NOT NULL";
	    elseif ($layanan == 2) $addsql = " AND a.romid IS NOT NULL";
	    elseif ($layanan == 3) $addsql = " AND a.locid IS NOT NULL";

	    $sql = "SELECT a.create_id, TO_CHAR(a.create_time, 'DD MONTH YYYY HH24:MI:SS') AS create_time,
	    			b.pid, b.current_dept_nr, a.locid, a.kode_trans, a.romid, a.description, c.name_real,
	    			b.regpid, a.modify_id --, a.alasan_acknowledge
	    		FROM note_patient a
	    		JOIN regpatient b ON b.regpid = a.regpid
	    		JOIN person c ON c.pid = b.pid
	    		WHERE a.is_closed = 't' AND DATE(a.create_time) BETWEEN '$start' AND '$end' $addsql
	    			AND (CASE WHEN a.kode_trans IS NOT NULL THEN (SELECT xx.kode_trans FROM transaksi xx WHERE xx.kode_trans_daily = a.kode_trans) IS NULL
	    				ELSE (CASE WHEN a.locid IS NOT NULL THEN (SELECT yy.is_valid FROM laboratory_order_chem yy WHERE yy.locid = a.locid) = 'f'
	    				ELSE (CASE WHEN a.romid IS NOT NULL THEN (SELECT zz.is_valid FROM radiologi_order_mst zz WHERE zz.romid = a.romid) = 'f'
	    				ELSE (1 = 1) END) END) END)";
	    $rs = $base->dbQuery($sql);

	    if ($rs->EOF)
	    	$tpl->assign('row', '<tr><td colspan="8" align="center">Data Tidak Ditemukan</td></tr>');

	    $no = 1;
	    while (!$rs->EOF)
	    {
	        $pidUser = $rs->fields['modify_id'];

	        $sql = "SELECT name_real FROM person WHERE pid = ".$pidUser;
	        $nameUser = $base->dbGetOne($sql);

	        $dept = $rs->fields['current_dept_nr'];

	        $sql = "SELECT name_formal FROM department WHERE did = ".$dept;
	        $department = $base->dbGetOne($sql);

	        $layanan = "";
	        $desc = "";
	        if ($rs->fields['locid'] != NULL)
	        {
	            $layanan = "Laboratorium";
	            $desc = " No ".$rs->fields['locid'];
	        }
	        elseif ($rs->fields['kode_trans'] != NULL)
	        {
	            $layanan = "Apotik";
	            $sql = "SELECT no_resep FROM transaksi_daily WHERE kode_trans = ".$rs->fields['kode_trans'];
	            $noResep = $base->dbGetOne($sql);

	            $desc = " No ".$noResep;
	        }
	        elseif ($rs->fields['romid'] != NULL)
	        {
	            $layanan = "Radiologi";
	            $desc =" No ".$rs->fields['romid'];
	        }

	        $tpl->assignDynamic('row', array(
	        	'VNO'          	=> $no,
	        	'VNORM'        	=> $this->get_medical_record_id($rs->fields['pid']),
	        	// 'VACKNOWLEDGE'	=>$dp->dbtstamp2stringina($rs->fields['create_time']),
	        	'VACKNOWLEDGE' 	=> $rs->fields['create_time'],
	        	'VNAMA'        	=> $rs->fields['name_real'],
	        	'VUNIT'        	=> $department,
	        	'VLAYANAN'     	=> $layanan,
	        	'VUSER'        	=> $nameUser,
	        	'VDESC'        	=> $rs->fields['description'].$desc,
	        	'VDETAIL'      	=> '',
	        	'VALASAN'      	=> $rs->fields['alasan_acknowledge'],
	        ));

	        $tpl->parseConcatDynamic('row');

	        $no += 1;
	        $rs->MoveNext();
	    }

	    $tpl->assign(array(
	        'NO REG'    			=> $base->getLang('No. Registrasi'),
	        'Laporan Acknowledge'	=> $base->getLang('Laporan Acknowledge'),
	        'Periode_Tanggal'       => $base->getlang('Periode Tanggal'),
	        'Tipe_Kunjungan'        => $base->getLang('Tipe Kunjungan'),
	        'Tampil'                => $base->getLang('Tampil'),
	        'Tutup'                 => $base->getLang('Tutup'),
	        'Tanggal Registrasi'    => $base->getlang('Tanggal registrasi'),
	        'No.Rekam'              => $base->getLang('No.Rekam Medis'),
	        'Nama_Pasien'           => $base->getLang('Nama Pasien'),
	        'Unit'                  => $base->getLang('Unit Pelayanan'),
	        'alamat'                => $base->getLang('alamat perujuk'),
	        'Tanggal Acknowledge'   => $base->getLang('Tanggal Acknowledge'),
	        'Layanan'               => $base->getLang('Layanan'),
	        'Detail'                => $base->getLang('Detail'),
	        'Desc'                  => $base->getLang('Deskripsi'),
	        'User Aknowledge'       => $base->getLang('User Aknowledge'),
	        'tgl_start'             => $start,
	        'tgl_end'               => $end,
	        'DATE'                  => 'Periode '.$start.' - '.$end,
	        'SID'                  	=> MYSID,
	    ));

	    $this->tpl = $tpl;
	} /*}}}*/

	function sub_rekap_pendapatan_kasir($base) /*{{{*/
	{
		// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
		$is_excel = $this->get_var('mode') == 'is_excel';
		$is_print = $this->get_var('mode') == 'is_print';
		$dp = new DateParse;
		$tgl1 = $this->get_var('tgl1', date('d-m-Y'));

		if ($is_excel)
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=rekap_pendapatan_kasir.xls');
			$tpl = $base->_get_tpl('rekap_pendapatan_kasir_prn.html');

			$filename   = $base->kcfg['basedir']."/images/style.css";
			$fd         = fopen ($filename, "r");
			$css        = fread ($fd, filesize ($filename));
			fclose ($fd);

			$tpl->assign('STYLE.CSS', $css);
			$this->no_format_money = true;

			$tpl->defineDynamicBlock(array('XLSHIDE', 'XLSHIDE_2'));
			$tpl->assign('XLSHIDE', '');
			$tpl->assign('XLSHIDE_2', '');
		} elseif ($is_print) {
			$tpl = $base->_get_tpl('rekap_pendapatan_kasir_prn.html');
		} else {
			$tpl = $base->_get_tpl('rekap_pendapatan_kasir.html');
		}

		$this->info_rs($base, $tpl);

		$header_excel = $this->temp_kop_excel($base);
    		$tpl->assign(array(
      			'header_excel' => ($is_excel) ? $header_excel : ''
    		));

		$tpl->assign(array(
			'TITLE' => $base->getLang('Rekap Pendapatan Harian Kasir'),
			'tgl1' => $tgl1,
			'PERIODE' => 'Periode : '.date('d-m-Y', strtotime($tgl1)),
		));

		$base->db->SetFetchMode(ADODB_FETCH_ASSOC);

		/* -- B: OLD SQL -- */
		/*
		$sql = "SELECT a.name_real,
				b.cash AS pay_cash, b.cc AS pay_cc, b.transfer AS pay_tf,
				c.cash AS dp_cash, b.cc AS dp_cc, b.transfer AS dp_tf
			FROM person a
			LEFT JOIN (
				SELECT a.create_id AS user_id, a.pay_date::date AS tgl_transaksi,
					SUM(a.amount) FILTER (WHERE a.pay_type = 1) AS cash,
					SUM(a.amount + COALESCE(a.fee_cc_rp, 0::numeric)) FILTER (WHERE a.pay_type = 2) AS cc,
					SUM(a.amount) FILTER (WHERE a.pay_type = 7) AS transfer
				FROM bill_patient_payment a
				WHERE a.pay_type IN (1,2,7) AND a.pay_date::date = '$tgl1'::date
				GROUP BY a.create_id, a.pay_date::date
			) b ON a.pid = b.user_id
			LEFT JOIN (
				SELECT a.create_id AS user_id, a.deposit_date::date AS tgl_transaksi,
					SUM(a.amount) FILTER (WHERE a.pay_type = 1) AS cash,
					SUM(a.amount) FILTER (WHERE a.pay_type = 2) AS cc,
					SUM(a.amount) FILTER (WHERE a.pay_type = 3) AS transfer
				FROM bill_patient_deposit a
				WHERE a.pay_type IN (1,2,3) AND a.deposit_date::date = '$tgl1'::date
				GROUP BY a.create_id, a.deposit_date::date
			) c ON a.pid = c.user_id
			WHERE ((b.cash + b.cc + b.transfer) > 0 OR (c.cash + c.cc + c.transfer) > 0)";
		*/
		/* -- E: OLD SQL -- */

		$sql = "SELECT a.name_real,
				b.cash AS pay_cash, b.cc AS pay_cc, b.transfer AS pay_tf,
				c.cash AS dp_cash, c.cc AS dp_cc, c.transfer AS dp_tf, COALESCE(c.tgl_setoran, b.tgl_setoran) AS tgl_setoran
			FROM kasir_modal d
			INNER JOIN person a ON d.kasir = a.pid
			LEFT JOIN (
				SELECT a.create_id AS user_id, a.pay_date::date AS tgl_transaksi, y.trans_date::date AS tgl_setoran,
					SUM(a.amount) FILTER (WHERE a.pay_type = 1) AS cash,
					SUM(a.amount + COALESCE(a.fee_cc_rp, 0::numeric)) FILTER (WHERE a.pay_type = 2) AS cc,
					SUM(a.amount) FILTER (WHERE a.pay_type = 7) AS transfer
				FROM bill_patient_payment a
				LEFT JOIN gl_transdetail y ON y.gttid = 67 AND y.gltid = a.id_setor AND y.reff_code = 'BANK_TERIMA'
				LEFT JOIN gl_transdetail z ON y.gltid = z.gltid AND z.reff_code = 'KASIR_SETOR'
				WHERE a.pay_type IN (1,2,7)
				GROUP BY a.create_id, a.pay_date::date, y.trans_date::date
			) b ON a.pid = b.user_id AND b.tgl_transaksi BETWEEN d.input_date::date AND d.close_date::date
			LEFT JOIN (
				SELECT a.create_id AS user_id, a.deposit_date::date AS tgl_transaksi, y.trans_date::date AS tgl_setoran,
					SUM(a.amount) FILTER (WHERE a.pay_type = 1) AS cash,
					SUM(a.amount) FILTER (WHERE a.pay_type = 2) AS cc,
					SUM(a.amount) FILTER (WHERE a.pay_type = 3) AS transfer
				FROM bill_patient_deposit a
				LEFT JOIN gl_transdetail y ON y.gttid = 67 AND y.gltid = a.id_setor AND y.reff_code = 'BANK_TERIMA'
				LEFT JOIN gl_transdetail z ON y.gltid = z.gltid AND z.reff_code = 'KASIR_SETOR'
				WHERE a.pay_type IN (1,2,3)
				GROUP BY a.create_id, a.deposit_date::date, y.trans_date::date
			) c ON a.pid = c.user_id AND c.tgl_transaksi BETWEEN d.input_date::date AND d.close_date::date
			WHERE d.input_date::date = '{$tgl1}'::date";

		$rs = $base->dbQuery($sql);
		$base->db->SetFetchMode(ADODB_FETCH_DEFAULT);

		$tpl->defineDynamicBlock('row');
		$no = 1;

		if ($rs->EOF)
			$tpl->assign('row', '<tr><td align="center" colspan="32">Data Tidak Ditemukan</td></tr>');

		$subtot = array(
			'subtot_pay_cash' => 0,
			'subtot_pay_cc' => 0,
			'subtot_pay_tf' => 0,
			'subtot_dp_cash' => 0,
			'subtot_dp_cc' => 0,
			'subtot_dp_tf' => 0,
			'subtot_setoran' => 0,
		);
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row', array(
				'VNO' => $no++,
				'VNAME_REAL' => $rs->fields['name_real'],
				'VPAY_CASH' => $this->format_money($base, $rs->fields['pay_cash']),
				'VPAY_CC' => $this->format_money($base, $rs->fields['pay_cc']),
				'VPAY_TF' => $this->format_money($base, $rs->fields['pay_tf']),
				'VDP_CASH' => $this->format_money($base, $rs->fields['dp_cash']),
				'VDP_CC' => $this->format_money($base, $rs->fields['dp_cc']),
				'VDP_TF' => $this->format_money($base, $rs->fields['dp_tf']),
				'VSETORAN' => $this->format_money($base, $rs->fields['setoran']),
				'VTGL_SETORAN' => $rs->fields['tgl_setoran'],
			));
			$subtot['subtot_pay_cash'] += $rs->fields['pay_cash'];
			$subtot['subtot_pay_cc'] += $rs->fields['pay_cc'];
			$subtot['subtot_pay_tf'] += $rs->fields['pay_tf'];
			$subtot['subtot_dp_cash'] += $rs->fields['dp_cash'];
			$subtot['subtot_dp_cc'] += $rs->fields['dp_cc'];
			$subtot['subtot_dp_tf'] += $rs->fields['dp_tf'];
			$subtot['subtot_setoran'] += $rs->fields['vsetoran'];
			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
		}
		foreach($subtot as $key => $mon) {
			$tpl->assign(array(
				$key => $this->format_money($base, $mon),
			));
		}

		$this->tpl = $tpl;
	} /*}}}*/

	function sub_laporan_paket_perawatan_pasien($base)/*{{{*/
	{
		// if ($this->S['userdata']->pid == 1) $base->db->debug = true; 
		$dp  = new dateparse;
		$tpl = $base->_get_tpl('laporan_paket_perawatan_pasien.html');
		$tpl->defineDynamicBlock('row');
		$tampil = $this->get_var('kirim');
		if($tampil==2) {
			$tpl->defineDynamicBlock(array('search'));
			$tpl->assign('search','<h1>Laporan Paket Perawatan Pasien</h1>');
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=Laporan_Paket_Perawatan_Pasien.xls');
		}
		$tpl->defineDynamicBlock(array('row'));

		$exstart        = $this->get_var('tgl1',date('d-m-Y'));
		$exstart2       = explode("-",$exstart);
		$start          = $exstart2[2]."-".$exstart2[1]."-".$exstart2[0];

		$exend          = $this->get_var('tgl2',date('d-m-Y'));
		$exend2         = explode("-",$exend);
		$end            = $exend2[2]."-".$exend2[1]."-".$exend2[0];

		$VNAMA          = $this->get_var('vnama');
		$VREG           = $this->get_var('vreg');

		$VRM = $this->get_var('vrm');
		$VRM = preg_replace('/\D/', '', $VRM);
		$VRM = @intval($VRM);

		$doc_id = $this->get_var('doc_id');
		$sqls = "SELECT nama, pid FROM list_dokter ORDER BY UPPER(nama)";
		$rss = $base->dbQuery($sqls);
		$combo = $rss->getMenu2('doc_id', $doc_id, true, false, 0, 'id="doc_id" class="textbox"');
		$tpl->assign('DOKTER_LIST', $combo);

		$item_paket = $this->get_var('item_paket');
		$rs_item_paket = $base->dbQuery("SELECT 'Hanya Munculkan Item Sesuai Paket', 1 UNION ALL
			SELECT 'Hanya Munculkan Item Di Luar Paket', 2 UNION ALL
			SELECT 'Hanya Munculkan Item Paket tidak diinput', 3");
		$cb_item_paket = $rs_item_paket->getMenu2('item_paket', $item_paket, true, false, 0, 'id="item_paket" class="textbox"');

		$detail_paket = $this->get_var('detail_rawat');
		$rs_paket = $base->dbquery("SELECT paket_nama,prid  FROM paket_rawat ORDER BY paket_nama;");
		$combo_jenis_paket = $rs_paket->getMenu2('detail_rawat',$detail_paket,true,false,0,'class="textbox" id="detail_rawat"');

		if(($start)&&($end)) $add_sql .= "AND date(a.reg_date) BETWEEN date('$start') AND date('$end')";

		$nama_paket = $this->get_var('detail_rawat');
		if($VNAMA) $add_sql .= " AND ((lower(g.name_real) LIKE '%".strtolower($VNAMA)."%' ) OR (lower(g.name_marga)LIKE '%".strtolower($VNAMA)."%')) ";
		if($VRM) $add_sql .= " AND a.pid=$VRM ";
		if($VREG) $add_sql .= " AND a.no_reg='$VREG' ";
		if($nama_paket) $add_sql .=" AND c.prid=$nama_paket ";
		if($doc_id) $add_sql .= " AND b.doctor_id = '$doc_id'";
		if($item_paket == 1) {
			$add_sql_1 .= " AND e.prdid IS NOT NULL";
			$add_sql_2 .= " AND 1=2";
		} else if($item_paket == 2) {
			$add_sql_1 .= " AND e.prdid IS NULL";
			$add_sql_2 .= " AND 1=2";
		} else if($item_paket == 3) {
			$add_sql_1 .= " AND 1=2";
		}

		$sql    ="SELECT format_rm(x.pid) AS norm, x.no_reg, to_char(x.reg_date, 'DD-MM-YYYY') AS reg_date,
				x.nama_pasien, x.paket_nama, COALESCE(SUM(x.harga_detail), 0) AS tot_detail_paket,
				COALESCE(xi.amount + xi.potongan, 0) AS bill_paket, x.ifirm_name, json_agg(xh ORDER BY xh.prdid, xh.id) AS detail_paket
			FROM (
				SELECT b.bprid AS id, a.regpid, b.description, e.item_text, d.paket_nama, b.cost_dr AS beban_jasa, b.doctor_id, b.ppid, b.bill_id,
					COALESCE(b.sales_rs + b.cost_dr, 0) AS billed, COALESCE(e.sales_rs + e.cost_dr, 0) AS harga_detail, b.numcount,
					b.bphid, b.bphid_type, h.name_real AS nama_dokter, e.prdid,
					get_bill_price_braw(b.bphid, b.bill_id, COALESCE(f.hcid,0), b.description, a.ifirm_id, b.bphid_type, 1, a.fgid, NOW()::TIMESTAMP, NULL::INTEGER) AS std,
					a.pid, a.no_reg, a.reg_date, a.ifirm_id, g.name_real AS nama_pasien, i.ifirm_name
				FROM regpatient a
				INNER JOIN bill_patient_row b ON a.regpid = b.regpid AND b.ppid IS NOT NULL
				INNER JOIN paket_pasien c ON a.regpid = c.regpid AND b.ppid = c.ppid
				INNER JOIN paket_rawat d ON c.prid = d.prid
				LEFT JOIN paket_rawat_detail e ON d.prid = e.prid AND b.base_id = e.item_id
				LEFT JOIN vhotel_allbed f ON a.current_bed_nr = f.hbid
				INNER JOIN person g ON a.pid = g.pid
				INNER JOIN person h ON b.doctor_id = h.pid
				LEFT JOIN insurance_firm i ON a.ifirm_id = i.ifirm_id
				WHERE 1=1 $add_sql $add_sql_1
				UNION ALL
				SELECT NULL AS id, a.regpid, NULL AS description, e.item_text, d.paket_nama, NULL AS beban_jasa, NULL AS doctor_id, c.ppid,
					NULL AS bill_id, 0 AS billed, COALESCE(e.sales_rs + e.cost_dr, 0) AS harga_detail, 0 AS numcount, e.bphid, NULL AS bphid_type,
					NULL AS nama_dokter, e.prdid, 0 AS std,
					a.pid, a.no_reg, a.reg_date, a.ifirm_id, g.name_real AS nama_pasien, i.ifirm_name
				FROM regpatient a
				INNER JOIN paket_pasien c ON a.regpid = c.regpid
				INNER JOIN paket_rawat d ON c.prid = d.prid
				INNER JOIN paket_rawat_detail e ON d.prid = e.prid
				LEFT JOIN bill_patient_row b ON a.regpid = b.regpid AND c.ppid = b.ppid AND e.item_id = b.base_id
				INNER JOIN person g ON a.pid = g.pid
				LEFT JOIN insurance_firm i ON a.ifirm_id = i.ifirm_id
				WHERE 1=1
					AND b.bprid IS NULL
					$add_sql $add_sql_2
			) x
			INNER JOIN LATERAL (
				SELECT x.*
			) xh ON TRUE
			LEFT JOIN bill_patient_row xi ON x.regpid = xi.regpid AND x.ppid = xi.bill_id AND xi.bphid = 31
			GROUP BY xi.bprid, x.regpid, x.pid, x.no_reg, x.reg_date, x.nama_pasien, x.ifirm_name, x.paket_nama";

			$rs = $base->dbquery($sql); #no paging

			if($rs->EOF) {
				$tpl->assign(array(
					'row' => '<tr><td colspan="16"><center>'.$base->getLang('Data tidak ditemukan').'</center></td></tr>',
				));
			}

			$no = 1;
			$mytotaldetail = 0;
			$no_render = array(
				'VDBCOUNT' => '',
				'VDBRM' => '',
				'VDBNO_REG' => '',
				'VDBTGL_REG' => '',
				'VDBNAMA' => '',
				'VDBNAMA_PAKET' => '',
				'VDBHARGA' => '',
				'VBILL' => '',
				'VDBPENJAMIN' => '',
				'TOTAL' => '',
			);
			while(!$rs->EOF) {
			$detail_paket = json_decode($rs->fields['detail_paket'], true);
			$mytotaldetail_paket = $mytotaldetail = $mytotalbeban = 0;
			foreach ($detail_paket as $i => $detail) {
				if ($i == 0) {
					$tpl->assignDynamic('row', array(
						'VDBCOUNT' => $no++,
						'VDBRM' => $rs->fields['norm'],
						'VDBNO_REG' => $rs->fields['no_reg'],
						'VDBTGL_REG' => $rs->fields['reg_date'],
						'VDBNAMA' => $rs->fields['nama_pasien'],
						'VDBNAMA_PAKET' => $rs->fields['paket_nama'],
						'VDBHARGA' => $rs->fields['tot_detail_paket'],
						'VBILL' => $rs->fields['bill_paket'],
						'VDBPENJAMIN' => $rs->fields['ifirm_name'],
						'TOTAL' => '',
					));
				} else {
					$tpl->assignDynamic('row', $no_render);
				}

				$status = '';
				if ($detail['item_text'] != '' && $detail['description'] != '') {
					$status = 'Sesuai Paket';
				} else if ($detail['id'] != '') {
					$status = 'Diluar Paket';
				} else {
					$status = 'Tidak Diinput';
				}
				$tpl->assignDynamic('row',array(
					'VNO2' => $i+1,
					'VDBDETAIL_MASTER_PAKET' => $detail['item_text'],
					'VDBDETAIL_PAKET' => $detail['description'],
					'VHARGA_DETAIL_PAKET' => $this->format_money2($base, $detail['harga_detail']),
					'VDBHARGA_DETAIL_PAKET' => $this->format_money($base, $detail['std']),
					'VBEBAN' => $this->format_money($base, $detail['beban_jasa']),
					'VDOC_NAME' => $detail['nama_dokter'],
					'VSTATUS' => $status,
				));

				$mytotaldetail_paket += $detail['harga_detail'];
				$mytotaldetail += $detail['std'];
				$mytotalbeban += $detail['beban_jasa'];
				if (count($detail_paket) - 1 == $i) {
					$tpl->assignDynamic('row',array(
						'TOTAL' => '<tr>
							<td colspan="7" class="label" align="right"><strong>Total</strong></td>
							<td class="label" align="right"><strong>'.$this->format_money($base, $rs->fields['tot_detail_paket']).'</strong></td>
							<td class="label" align="right"><strong>'.$this->format_money($base, $rs->fields['bill_paket']).'</strong></td>
							<td class="label" colspan="4"></td>
							<td class="label" align="right"><strong>'.$this->format_money($base, $mytotaldetail_paket).'</strong></td>
							<td class="label" align="right"><strong>'.$this->format_money($base, $mytotaldetail).'</strong></td>
							<td class="label" align="right"><strong>'.$this->format_money($base, $mytotalbeban).'</strong></td>
							<td class="label"></td>
						</tr>',
					));
				}

				$tpl->parseConcatDynamic('row');
			}
			$rs->moveNext();
		}

		$jenis = $combo_jenis_paket;
		$tpl->assign(array(
			'JUDUL' => $base->getLang('Laporan Paket Pasien'),
			'PERIODE' => $base->getLang('Periode'),
			'TGL1' => $exstart,
			'TGL2' => $exend,
			'NAMA' => $base->getLang('Nama Pasien'),
			'RM' => $base->getLang('No. RM'),
			'TAMPIL' => $base->getLang('TAMPIL'),
			'XLS' => $base->getLang('XLS'),
			'VNAMA' => $VNAMA,
			'VRM' => ($VRM < 1) ? '' : $this->get_medical_record_id($VRM),
			'VREG' => $VREG,
			'VJENIS_MCU' => $combo_jenis_mcu,
			'VJENIS_PAKET' => $combo_jenis_paket,
			'VITEM_PAKET' => $cb_item_paket,
			'JENIS_PAKET' => $base->getLang('Jenis Paket'),
			'PAKET_RAWAT' => $base->getLang('Paket Rawat'),
			'PAKET_MCU' => $base->getLang('Paket MCU'),
			'NAMA_PAKET' => $base->getLang('Nama Paket'),
			'PENJAMIN' => $base->getLang('PENJAMIN'),
			'BILL' => $base->getLang('Bill'),
			'HARGA_DETAIL_PAKET' => $base->getLang('Harga').'<br>'.$base->getLang('Master'),
			'BEBAN' => $base->getLang('Beban').'<br>'.$base->getLang('Jasa'),
			'COUNT' => $base->getLang('No.'),
			'NO' => $base->getLang('No.'),
			'NO_RM' => $base->getLang('No. RM.'),
			'NO_REG' => $base->getLang('No. Reg.'),
			'TGL_REG' => $base->getLang('Tgl. Reg.'),
			'HARGA_PAKET' => $base->getLang('Harga Paket'),
			'DETAIL_PAKET' => $base->getLang('Detail Paket'),
			'DETAIL_MASTER_PAKET' => $base->getLang('Detail Master Paket'),
			'vpar' => $vpar,
			'vjenis' => $jenis,
		));

		$this->tpl = $tpl;
	}/*}}}*/

	function sub_lap_backdate($base)
  {
     //$base->db->debug=true;

		$xls = $this->get_var('xls', '', 'txt');
      if ($xls == 'yes') {
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename=Laporan_Backdate.xls');
					$tpl = $base->_get_tpl('lap_backdate_excel.html');
					$filename 	= $base->kcfg['basedir']."/images/style.css";
					$fd 		= fopen ($filename, "r");
					$css 		= fread ($fd, filesize ($filename));
					fclose ($fd);

					$tpl->assign('STYLE.CSS'	, $css);
      } else {
			$tpl=$base->_get_tpl('lap_backdate.html');
		}


    $this->info_rs($base, $tpl);
    $tgl1  = $this->get_var('tgl1',date('d-m-Y'));   
    $tgl2  = $this->get_var('tgl2',date('d-m-Y')); 
    $cancel_from  = $this->get_var('cancel_from');  
    $asal_booking = $this->get_var('asal_booking'); 
    $did  = $this->get_var('did');  
	$no_rm = trim($this->get_var('norm'));
	$pid = intval(preg_replace('/\D/', '', $no_rm));
	$nama = trim($this->get_var('nama'));
	$no_reg = trim($this->get_var('noreg'));
	$no_bill = trim($this->get_var('bill'));
	$penjamin = $this->get_var('penjamin', '', 'txt');


	$sql_p = "SELECT ifirm_name, ifirm_id FROM insurance_firm ORDER BY ifirm_name";
    $cbpenjamin = $base->dbQuery($sql_p);

	$header_excel = $this->temp_kop_excel($base);

    $tpl->assign(array(
        'tgl1' => $tgl1,
        'tgl2' => $tgl2,
		'nama'	=> $nama,
		'no_rm'	=> $no_rm,
		'no_reg'	=> $no_reg,
		'no_bill'	=> $no_bill,
		'CPENJAMIN'         => $cbpenjamin->getMenu2('penjamin', $penjamin, true, false, 0, 'class="textbox" id="cek_jamin"'),
	'TITLE' => 'Laporan Backdate',
	'header_excel' => ($xls == 'yes') ? $header_excel : '',
	'PERIODE' => 'Periode : '.date('d-m-Y', strtotime($tgl1)).' s/d '.date('d-m-Y', strtotime($tgl1)),
    )); 

	$tpl->defineDynamicBlock(array('row', 'search'));
    $dp = new dateparse;

    $addsql = '';
    if ($nama != '') {
	  $addsql .= " AND LOWER(pat.name_real) LIKE '%" . strtolower($nama) . "%'";
    }

	if ($nama != '') {
	  $addsql .= " AND LOWER(pat.name_real) LIKE '%" . strtolower($nama) . "%'";
    }

	if($pid != '') {
		$addsql .= "AND pat.pid = $pid";
	}

	if($no_reg != '') {
		$addsql .= "AND reg.no_reg = '$no_reg'";
	}

	if($no_bill != '') {
		$addsql .= "AND bill.bill_no = '$no_bill'";
	}

	 if ($penjamin != '') {
		$addsql .= " AND reg.ifirm_id = ".$penjamin;
	 }

    $sql = "SELECT (CASE WHEN pat.pid = 0 THEN reg.nama_bebas ELSE pat.name_real END) AS pasien, 
							pat.pid as no_rm, 
							reg.no_reg, 
							lp.bpid,
							MAX(CASE WHEN reg.ifirm_id IS NULL THEN 'Umum' ELSE firm.ifirm_name END) as penjamin,
							TO_CHAR(reg.discharge_date, 'DD-MM-YYYY') as tgl_pulang,
							MAX(CASE WHEN lp.tipe = '5' THEN TO_CHAR(lp.date_before, 'DD-MM-YYYY') END) as before_tgl_keluar,
							MAX(CASE WHEN lp.tipe = '5' THEN TO_CHAR(lp.date_after, 'DD-MM-YYYY') END) as after_tgl_keluar,
							MAX(CASE WHEN lp.tipe = '3' THEN TO_CHAR(lp.date_before, 'DD-MM-YYYY') END) as before_tgl_payment,
							MAX(CASE WHEN lp.tipe = '3' THEN TO_CHAR(lp.date_after, 'DD-MM-YYYY') END) as after_tgl_payment,
							MAX(CASE WHEN lp.tipe = '2' THEN TO_CHAR(lp.date_before, 'DD-MM-YYYY') END) as before_tgl_billing,
							MAX(CASE WHEN lp.tipe = '2' THEN TO_CHAR(lp.date_after, 'DD-MM-YYYY') END) as after_tgl_billing,
							MAX(usr.name_real) as user,
							MAX(TO_CHAR(lp.create_time, 'DD-MM-YYYY HH24:MI:SS')) AS tgl_backdate,
							MAX(bill.bill_no),
                            MAX(TO_CHAR(bill.bill_date, 'DD-MM-YYYY')) as tgl_bill,
                            MAX(TO_CHAR(bill_p.pay_date, 'DD-MM-YYYY')) as tgl_payment,
							MAX(lp.notes) as notes
							FROM laporan_backdate_billing lp 
							JOIN person usr ON usr.pid = lp.create_id
							JOIN regpatient reg ON lp.regpid = reg.regpid
							JOIN person pat ON (reg.pid = pat.pid)
							JOIN bill_patient bill ON (lp.bpid = bill.bpid)
							JOIN bill_patient_payment bill_p ON (lp.bpid = bill_p.bpid)
							LEFT JOIN insurance_firm firm ON (reg.ifirm_id = firm.ifirm_id)
                          	WHERE DATE(lp.create_time)  BETWEEN TO_DATE('".$tgl1."', 'DD-MM-YYYY') AND TO_DATE('".$tgl2."', 'DD-MM-YYYY') $addsql
						  	GROUP BY pat.name_real, pat.pid, reg.no_reg, lp.bpid, reg.discharge_date, reg.nama_bebas
							ORDER BY reg.no_reg ";

	 $base->kcfg['maxnum'] = 50;
   
		$p = new TeraNavbar($base,'row');
        $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
        if ($xls)
        {
          $rs = $base->dbquery($sql); //ngga ada paging
        }
        else
        {
          $rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
        }
        foreach($this->P as $k => $v)
    {
      if($k!='row') $add_link .= "&".$k."=".$v."&cmd=lap_backdate";
    }
    $link = $add_link;
    global $QUERY_STRING;
    $QUERY_STRING = $link;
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

    if($rs->EOF) $tpl->assign('row',$base->getLang('<tr><td colspan=13>Data Tidak Ada</td></tr>'));
    else {
      $i = 1;
      while(!$rs->EOF) 
      {
        $mrn = $this->get_medical_record_id($rs->fields['no_rm']);
        $tpl->assignDynamic('row', array(
          'VNO'      =>  $i++,
          'NORM'     =>  $mrn,
          'NAMA'      =>  $rs->fields['nama'],
          'VPASIEN'      =>  $rs->fields['pasien'],
          'VPID'      =>  $rs->fields['no_rm'],
          'VNOREG'      =>  $rs->fields['no_reg'],
          'VNOBILL'      => $this->get_bill_number($base,$rs->fields['bpid']),
		  'VUSER'      =>  $rs->fields['user'],
          'VTGL_INPUT'      =>  $rs->fields['tgl_backdate'],
		  'VALASAN'      => $rs->fields['notes'],
		  'VPENJAMIN'      => $rs->fields['penjamin'],
		  // Sebelum Backdate
		 'VB_KELUAR' =>  ($rs->fields['before_tgl_keluar'] != '')? $rs->fields['before_tgl_keluar'] : $rs->fields['tgl_pulang'],
         'VB_PAYMENT' =>  ($rs->fields['before_tgl_payment'] != '') ? $rs->fields['before_tgl_payment'] : $rs->fields['tgl_payment'],
		 'VB_BILLING' =>  ($rs->fields['before_tgl_billing'] != '') ? $rs->fields['before_tgl_billing'] : $rs->fields['tgl_bill'],
		
		//Setelah Backdate
		 'VA_KELUAR' =>  ($rs->fields['after_tgl_keluar'] != '') ? $rs->fields['after_tgl_keluar'] : $rs->fields['tgl_pulang'],
         'VA_PAYMENT' =>  ($rs->fields['after_tgl_payment'] != '') ? $rs->fields['after_tgl_payment'] : $rs->fields['tgl_payment'],
		 'VA_BILLING' =>  ($rs->fields['after_tgl_billing'] != '') ? $rs->fields['after_tgl_billing'] : $rs->fields['tgl_bill'],

		 //Penanda untuk kolom yang diubah tanggalnya
		'STYLE_VA_KELUAR'  => ($rs->fields['after_tgl_keluar'] != '') ? ' style="background-color: #ffff99;"' : '',
		'STYLE_VA_PAYMENT' => ($rs->fields['after_tgl_payment'] != '') ? ' style="background-color: #ffff99;"' : '',
		'STYLE_VA_BILLING' => ($rs->fields['after_tgl_billing'] != '') ? ' style="background-color: #ffff99;"' : '',
		  
        ));
        
        $tpl->parseConcatDynamic('row');
        $rs->movenext();
      }
    }

    $this->tpl=$tpl;
  }
}
?>
