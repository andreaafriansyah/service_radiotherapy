<?php
/**
 * @author  dadan <developer7@gmail.com>
*/
loadClass('dateparse');
class poli_dokter extends report
{
	var $tpl = "";
	var $modname = "poli_dokter";
	var $errormsg="";
	//parameter 'base' is a caller class that extends base class
	function poli_dokter(&$base,$submenu="")/*{{{*/
	{
    	if (!defined("BASE_LOADED")) die("poli_dokter: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("poli_dokter: no submenu '$submenu' function");
    return $this;
	}/*}}}*/

	function sub_controller(&$base,$submenu="")/*{{{*/
	{

		$submenu = $this->Q['cmd'];
		if (method_exists($this,"sub_$submenu"))
		{
		  $func = "sub_$submenu";
		  $this->$func($base);
		}
		else htmldie("poli_dokter: no submenu '$submenu' function");
		return $this;
	}/*}}}*/


	//revisi erik 2 Mei 2010
	function sub_poli_dok($base)/*{{{*/
	{
	    $url   = '?mod=report_poli_dokter_tablist';
        $judul = 'Rekapitulasi Data Kunjungan Pasien per Dokter';
		$this->_report_header($base,$type=1,$url,$judul);
	}/*}}}*/

    //last modifikasi by icep 20131029, filter by yearly
    function sub_poli_dok_tablist($base)/*{{{*/
	{
		$did	  = $this->get_var('dept');	
		//$base->db->debug = true;
		$start	  = $this->get_var('tgl1',date('d-m-Y'));		
	    $end	  = $this->get_var('tgl2',date('d-m-Y'));	
        $is_excel = $this->get_var('is_excel');	
        $rep      = trim($this->get_var('rep'));//echo "rep=".$rep;
        $yy       = $this->get_var('yy');
        
        if($is_excel==1){
            $tpl      = ($rep=='yearly')? $base->_get_tpl('lap_poli_dokter2_yy_excel.html') : $base->_get_tpl('lap_poli_dokter2_excel.html');
            header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=Rekapitulasi_Data_Kunjungan_Pasien_per_Dokter.'.xls);
			$save_to_excel = '';
            $print = 'none';
        }else if ($is_excel==2){
            $tpl      = ($rep=='yearly')? $base->_get_tpl('lap_poli_dokter2_yy_excel.html') : $base->_get_tpl('lap_poli_dokter2_excel.html');
            $save_to_excel = '';
            $print = '';
        }else{
            $tpl      = ($rep=='yearly')? $base->_get_tpl('lap_poli_dokter2_yy.html') : $base->_get_tpl('lap_poli_dokter2.html');
            $linkexcel = ($rep=='yearly')? "?mod=report_poli_dokter_tablist&yy=$yy&rep=$rep&dept=$did&is_excel=1".MYSID : "?mod=report_poli_dokter_tablist&tgl1=$start&tgl2=$end&dept=$did&is_excel=1".MYSID;
            $save_to_excel = "<input type='button' value='".$base->GetLang('Simpan Ke Excel')."' 
            onClick=\"window.location.replace('$linkexcel');\"  class='buttons' id='to_excel'>";
            $print = '';
        }
        $tpl->defineDynamicBlock('row');
		$nm_poli = ($did!='')? ' - '.$base->dbGetOne("SELECT name_formal FROM department WHERE did=".$did) : '';
		$tpl->assign(array(
    	'DATE'   => ($rep=='yearly')?  $base->getlang('PERIODE') . ' : ' . $yy . $nm_poli : $base->getlang('PERIODE') . ' : ' . $start.' - '.$end,
        'EXCEL'  => $save_to_excel, 
        'PRINT'  => $print,
		'SID'	 => MYSID,
		));
        
        $tpl->assign(array(
		'Dokter'              => $base->getlang('Dokter'),
        'Batal Registrasi'    => $base->getlang('Batal Registrasi'),
		'Pasien Teregistrasi' => $base->getlang('Pasien Teregistrasi'),
		'Pasien Umum'         => $base->getlang('Pasien Umum'),
		'Pasien Perusahaan'   => $base->getlang('Pasien Perusahaan'),
		'Lihat'               => $base->getlang('Lihat'),
        'Total'               => $base->getlang('Total'),
        'Jumlah'              => $base->getlang('Jumlah'),
		));
        
        //filter daily or yearly by icep 20131029, di bikin array dah biar gak lieur
		if($rep=='yearly'){
            //data
            if ($did > 0)
    		{
    			$addsql = " AND d.did = $did";
    			$addsql_dept = " AND x.current_dept_nr = $did ";
    		}
            $sql = "SELECT DISTINCT a.doctor_id,a.doctor_id AS pid
                           ,(SELECT x.name_real FROM person x WHERE x.pid=a.doctor_id) AS nama
                           /*,(SELECT COUNT(DISTINCT x.regpid)
                             FROM   regpatient x
                             WHERE  x.doctor_id=a.doctor_id 
                                    AND to_char(x.reg_date,'YYYY') = '".$yy."'
                                    AND x.is_inpatient='f' ".$addsql_dept.") AS jum_pasien*/
			   ,COUNT(DISTINCT a.regpid) as jum_pasien
                           ,date_part('month',a.reg_date) as bln
                    FROM   regpatient a, person b, emp c, doctor_dept d
                    WHERE  a.is_inpatient='f'
                           AND to_char(a.reg_date,'YYYY') = '".$yy."'
                           AND a.doctor_id IS NOT NULL
                           AND a.doctor_id = b.pid
                           AND b.pid = c.pid
                           AND c.empid = d.empid
                           ".$addsql."					   
                    GROUP BY a.doctor_id ,date_part('month',a.reg_date)
                    ORDER BY nama";
    		
    		$rs = $base->dbquery($sql);
            //if($_SESSION['userdata']->pid=='1'){ echo '<pre>'.$sql.'</pre>';}
            $arr = array();
            if($rs->EOF){
    			$tpl->assign('row' , '<tr align="center"><td colspan="17">'.$base->GetLang('Data tidak ditemukan').'</td></tr>');
    		}else{
    		    while (!$rs->EOF)
                {
                    $arr[$rs->fields['nama']][$rs->fields['bln']] = $rs->fields['jum_pasien'];
                    $rs->MoveNext();
                }
                
    		}
            
            //-------- bulannya ----------//
            $tpl->defineDynamicBlock(array('bln','trow'));
            $bulan=array("","Jan","Feb","Mar","Apr","May","Jun","Jul","Aug","Sep","Oct","Nov","Dec");//var_dump($bulan);
            $jml = count($bulan);
            $i=1;
            for($i==1;$i<$jml;$i++){	
                
    			$tpl->assignDynamic('bln', array(
    				'VBULAN'	=> $bulan[$i],						
    			));	
    			$tpl->parseConcatDynamic('bln');
    		}
            
            //--------- isi nya -----------//
            $jml_dok = count($arr); //menghitung jumlah dokter yg di tampilkan
            $jml_bln_total = 0;
            foreach($arr as $k => $v){
                $jml_bln = 0;
                $td = '<td align="left">'.$k.'</td>';
                for ($i=1; $i <= 12; $i++)
                {
                    if (!$v[$i]) {
                        $td .= "<td align='center'>0</td>";
                    }else {
                        $td .= "<td align='center'>{$v[$i]}</td>";
                    }
                    $jml_bln += $v[$i];
                    $jml_hari_total += $v[$i];
                    $total_bln[$i] += $v[$i] ;
                }
                $td .= "<td align='center'>$jml_bln</td>";
                $jml_bln_total += $jml_bln;
                $tpl->assignDynamic('row',array('TD'=>$td,'VPERSEN'=>''));
                $tpl->parseConcatDynamic('row');
            }
            $jml_all_total += $jml_bln_total;
            
            for($i=1;$i<=12;$i++){			
                $tpl->assignDynamic('trow', array(
    				'vjml'=> $total_bln[$i],						
     			));	
                $tpl->parseConcatDynamic('trow');
            } 
            $tpl->assign(array(
                'vjml_tot' => $jml_all_total,
            ));
            
		}else{
    		if ($did > 0)
    		{
    			$addsql = " AND d.did = $did";
    			$addsql_dept = " AND x.current_dept_nr = $did ";
    			$addsql_dept_cancel = " AND x.did = $did ";
    		}
    		$sql = "SELECT DISTINCT a.doctor_id,a.doctor_id AS pid
    					   ,(SELECT x.name_real FROM person x WHERE x.pid=a.doctor_id) AS nama
    					   ,(SELECT COUNT(DISTINCT x.regpid)
    						 FROM   regpatient x
    						 WHERE  x.doctor_id=a.doctor_id AND date(x.reg_date) BETWEEN date('$start') AND date('$end')
    								AND x.is_inpatient='f' $addsql_dept) AS jum_pasien
    					   ,(SELECT COUNT(DISTINCT x.regpid)
    						 FROM   regpatient x
    						 WHERE  x.doctor_id=a.doctor_id
    								AND x.is_inpatient='f'
    								AND date(x.reg_date) BETWEEN date('$start') AND date('$end')
    								AND x.ifirm_id IS NULL
    								$addsql_dept
    					   )AS jum_pasien_umum
    					   ,(SELECT COUNT(DISTINCT x.regpid)
    						 FROM   regpatient x
    						 WHERE  x.doctor_id=a.doctor_id
    								AND x.is_inpatient='f'
    								AND date(x.reg_date) BETWEEN date('$start') AND date('$end')
    								AND x.ifirm_id IS NOT NULL
    								$addsql_dept
    					   )AS jum_pasien_firm
    					   ,(SELECT COUNT(x.regpid)
                             FROM   regcancel x
                             WHERE  x.doctor_id=a.doctor_id
                                    AND x.did<>5
                                    AND date(x.reg_date) BETWEEN date('$start') AND date('$end')
    								$addsql_dept_cancel
                           ) AS jum_pasien_cancel_r
    				FROM   regpatient a, person b, emp c, doctor_dept d
    				WHERE  a.is_inpatient='f'
    					   AND date(a.reg_date) BETWEEN date('$start') AND date('$end')
    					   AND a.doctor_id IS NOT NULL
    					   AND a.doctor_id = b.pid
    					   AND b.pid = c.pid
    					   AND c.empid = d.empid
    					   $addsql
    				GROUP BY a.doctor_id
    				ORDER BY nama";
    		$rs = $base->dbquery($sql);
            //echo "<pre>".$sql."</pre>";
    		if($rs->EOF){
    			$tpl->assign('row' , '<tr align="center"><td colspan="10">'.$base->GetLang('Data tidak ditemukan').'</td></tr>');
    		}else{
                $id = 1;
    		    while (!$rs->EOF)
                {		
                    if($is_excel==1){
                        $href = "";
                    }else{
                        $link = "?mod=report_poli_dokter_detail&start=".$start."&end=".$end."&dok=".$rs->fields['pid']."&poli=".$rs->fields['did']."&SID=".MYSID;
            			$href = "<input type='button' value='Detail' onclick=\"NewWindow('".$link."','poli_detail','900','650','yes');\">";
        			}
                    
                    $tpl->assignDynamic('row',array(
    				'VBG'		  => ($i%2==0)?"#FFFFFF":"#F5F5F5",
    				'VDOK'		  => $rs->fields['nama'],
    				'VJUM_CANCEL' => $rs->fields['jum_pasien_cancel_r'],
    				'VJUM_P_ALL'  => $rs->fields['jum_pasien'],
    				'VJUM_P_UMUM' => $rs->fields['jum_pasien_umum'],
    				'VJUM_P_FIRM' => $rs->fields['jum_pasien_firm'],
    				'VDE'		  => $href,
                    'ID'          => $id++,
        			));
        			$tpl->parseConcatDynamic('row');
        			$rs->MoveNext();
                    $jmid = 1 + $jmid;
                }
                $tpl->assign('JMLID',$jmid);
            }        
		}//end : daily
        $this->tpl = $tpl;
	}/*}}}*/
	






  //====Lap poli dokter
	function sub_poli_dok2($base)/*{{{*/
	{
		//$base->db->debug = true;
		$tpl = $base->_get_tpl('lap_poli_dokter.html');
		$tpl->defineDynamicBlock('row');
		$is_paid = $this->get_var('is_paid');

		$dp = new dateparse;
		//$dt = $this->fill_date_options($base,$tpl);
		$start	= $this->get_var('tgl1',date('d-m-Y'));		
	    $end	= $this->get_var('tgl2',date('d-m-Y'));	
		$tpl->assign(array(
            'tgl1' => $start,
            'tgl2' => $end,
			'DATE' => $start.' - '.$end,
			'SID'	 => MYSID,
		));

		// OLD SQL;
/*		$sql = "SELECT DISTINCT a.doctor_id,a.doctor_id AS pid
					   ,(SELECT x.name_real FROM person x WHERE x.pid=a.doctor_id) AS nama
					   ,COUNT(a.doctor_id) AS jum_pasien
					   ,(SELECT COUNT(DISTINCT x.regpid)
						 FROM   regpatient x, bill_patient y --, bill_patient_row z
						 WHERE  x.doctor_id=a.doctor_id
								AND x.is_inpatient='f'
								AND date(x.reg_date) BETWEEN '".$dt['start']."' AND '".$dt['end']."'
								AND x.ifirm_id IS NULL
								AND y.regpid=x.regpid AND y.is_closed='t'
								-- AND y.bpid=z.bpid AND z.bphid=6
					   )AS jum_pasien_umum_paid
					   ,(SELECT COUNT(DISTINCT x.regpid)
						 FROM   regpatient x, bill_patient y --, bill_patient_row z
						 WHERE  x.doctor_id=a.doctor_id
								AND x.is_inpatient='f'
								AND date(x.reg_date) BETWEEN '".$dt['start']."' AND '".$dt['end']."'
								AND x.ifirm_id IS NOT NULL
								AND y.regpid=x.regpid AND y.is_closed='t'
								-- AND y.bpid=z.bpid AND z.bphid=6
					   )AS jum_pasien_firm_paid
					   ,(SELECT COUNT(DISTINCT x.regpid)
						 FROM   regpatient x
						 WHERE  x.doctor_id=a.doctor_id
								AND x.is_inpatient='f'
								AND date(x.reg_date) BETWEEN '".$dt['start']."' AND '".$dt['end']."'
								AND x.ifirm_id IS NULL
								AND x.regpid NOT IN(SELECT y.regpid
													FROM   bill_patient y, regpatient k
													WHERE  y.is_closed='t' AND y.regpid=k.regpid
                          AND k.doctor_id=a.doctor_id
												  AND date(k.reg_date) BETWEEN '".$dt['start']."' AND '".$dt['end']."'
												   )
					   )AS jum_pasien_umum_unpaid
					   ,(SELECT COUNT(DISTINCT x.regpid)
						 FROM   regpatient x
						 WHERE  x.doctor_id=a.doctor_id
								AND x.is_inpatient='f'
								AND date(x.reg_date) BETWEEN '".$dt['start']."' AND '".$dt['end']."'
								AND x.ifirm_id IS NOT NULL
								AND x.regpid NOT IN(SELECT y.regpid
													FROM   bill_patient y, regpatient k
													WHERE  y.is_closed='t' AND y.regpid=k.regpid
                          AND k.doctor_id=a.doctor_id
                          AND date(k.reg_date) BETWEEN '".$dt['start']."' AND '".$dt['end']."'
												   )
					   )AS jum_pasien_firm_unpaid
				FROM   regpatient a
				WHERE  a.is_inpatient='f'
					   AND date(a.reg_date) BETWEEN '".$dt['start']."' AND '".$dt['end']."'
					   AND a.doctor_id IS NOT NULL
				GROUP BY a.doctor_id
				ORDER BY nama";
*/
		// NEW SQL by dadan
		$sql = "SELECT DISTINCT a.doctor_id,a.doctor_id AS pid
					   ,(SELECT x.name_real FROM person x WHERE x.pid=a.doctor_id) AS nama
					   ,COUNT(a.doctor_id) AS jum_pasien
					   ,(SELECT COUNT(DISTINCT x.regpid)
						 FROM   regpatient x
						 WHERE  x.doctor_id=a.doctor_id
								AND x.is_inpatient='f'
								AND date(x.reg_date) BETWEEN '".$start."' AND '".$end."'
								AND x.ifirm_id IS NULL
					   )AS jum_pasien_umum
					   ,(SELECT COUNT(DISTINCT x.regpid)
						 FROM   regpatient x
						 WHERE  x.doctor_id=a.doctor_id
								AND x.is_inpatient='f'
								AND date(x.reg_date) BETWEEN '".$start."' AND '".$end."'
								AND x.ifirm_id IS NOT NULL
					   )AS jum_pasien_firm
					   ,(SELECT COUNT(x.regpid)
                         FROM   regcancel x
                         WHERE  x.doctor_id=a.doctor_id
                                AND x.did<>5
                                AND date(x.reg_date) BETWEEN '".$start."' AND '".$end."'
                       ) AS jum_pasien_cancel_r
				FROM   regpatient a
				WHERE  a.is_inpatient='f'
					   AND date(a.reg_date) BETWEEN '".$start."' AND '".$end."'
					   AND a.doctor_id IS NOT NULL
				GROUP BY a.doctor_id
				ORDER BY nama";
		#echo $sql;
		$rs = $base->dbquery($sql);
		if($rs->EOF)
		{
			$tpl->assign('row' , '<tr align="center"><td colspan="10">Data tidak ditemukan</td></tr>');
		}
		while (!$rs->EOF)
		{			
			$href="<a href=\"?mod=report_poli_dokter_detail&start=".$start."&end=".$end."&dok=".$rs->fields['pid']."&poli=".$rs->fields['did']."&SID=".MYSID."\" 
						onClick=\"NewWindow(this.href,'poli_detail','900','650','yes');return false;\">[ Detail ]</a>";
			
			$tpl->assignDynamic('row',array(
					'VBG'					=> ($i%2==0)?"#FFFFFF":"#F5F5F5",
					'VDOK'					=> $rs->fields['nama'],
					'VJUM_CANCEL'			=> $rs->fields['jum_pasien_cancel_r'],
					'VJUM_P_ALL'			=> $rs->fields['jum_pasien'],
					'VJUM_P_UMUM'		=> $rs->fields['jum_pasien_umum'],
					'VJUM_P_FIRM'		=> $rs->fields['jum_pasien_firm'],
					//'VJUM_P_UMUM_UNPAID'	=> $rs->fields['jum_pasien_umum_unpaid'],
					//'VJUM_P_FIRM_UNPAID'	=> $rs->fields['jum_pasien_firm_unpaid'],
					'VDE'					=> $href,
			));

			
			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
		}
		$tpl->assign(array(
			'VCHECK_F'	=> ($is_paid=='f')?'selected':'',
			'VCHECK_T'	=> ($is_paid=='t')?'selected':'',
		));
		
		
		$tpl->assign(array(
			'REKAPITULASI DATA KUNJUNGAN POLIKILNIK PER DOKTER'=>$base->getlang('Rekapitulasi Data Kunjungan Pasien per Dokter'),
			'PERIODA'=>$base->getlang('periode'),
			'Dokter'=>$base->getlang('Dokter'),
			'Pasien Teregistrasi'=>$base->getlang('Pasien Teregistrasi'),
			'Pasien Umum'=>$base->getlang('Pasien Umum'),
			'Pasien Perusahaan'=>$base->getlang('Pasien Perusahaan'),
			'Lihat'=>$base->getlang('Lihat'),
			'Sudah Bayar'=>$base->getlang('Sudah Bayar'),
			'Belum Bayar'=>$base->getlang('Belum Bayar'),
			'Tampil'=>$base->getlang('Tampil'),
			'Tutup'=>$base->getlang('Tutup'),
			
		
				));
		
		
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_poli_dok_detail($base)/*{{{*/
	{
		//$base->db->debug=true;
		$is_excel = $this->get_var('is_excel');
		$is_firm	= $this->get_var('is_firm','f');
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=rekap_lap_rawat_jln-row_'.$row.'.xls');
			//$tpl = $base->_get_tpl('rekam_medis_lap_pinjam_excel.html');
			if($is_firm=='t')
				$tpl = $base->_get_tpl('lap_poli_dokter_detail_perusahaan_excel.html');
			else
				$tpl = $base->_get_tpl('lap_poli_dokter_detail_excel.html');
			// CSS. dadan 2006-08-31
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
		{
			if($is_firm=='t')
				$tpl = $base->_get_tpl('lap_poli_dokter_detail_perusahaan.html');
			else
				$tpl = $base->_get_tpl('lap_poli_dokter_detail.html');
		}
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;

		$start=$this->get_var('start');
		$end		= $this->get_var('end');
		$dok		= $this->get_var('dok');
		$did		= $this->get_var('poli');
		
		
		$tpl->assign(array(
			'DATE' => $dp->isodate2string($start).' - '.$dp->isodate2string($end),
			'VDOK' => $this->_get_doctor_name($base,$dok),
			'VDEP' => $this->_get_dept_name($base,$did)
		));
		// elfan edite
		$sql = "SELECT * FROM(SELECT 	a.regpid,a.pid,a.reg_date,a.no_reg --add icep
									   ,b.bpid
									   ,d.name_real,d.name_marga,d.sex,d.addr_str,a.ifirm_id, a.regpid as regis,
									   (select count(pid) as jmlPid from regpatient z where z.pid=a.pid AND date(z.reg_date) <= DATE(a.reg_date)) as jmlpid
												FROM    regpatient a
												JOIN person d ON (a.pid = d.pid)
												LEFT JOIN bill_patient_row b ON (a.regpid = b.regpid AND b.bphid = 6)
												WHERE
														a.doctor_id=".$dok."
														AND a.is_inpatient='f'
														AND date(a.reg_date) BETWEEN '".$start."' AND '".$end."'
								";
		if($is_firm=='t') 
			$sql .= " AND a.ifirm_id <> 0";
		else
			$sql .= " AND coalesce(a.ifirm_id,0) = 0";
		$sql .= " ) x
LEFT JOIN bill_patient y
ON x.bpid=y.bpid
ORDER BY x.regpid";


	//end elfan edite
		//$rs = $base->dbquery($sql);
//echo $sql;
		$p = new TeraNavbar($base);
		if ($is_excel == 1) 
		{
			$rs = $base->dbQuery($sql);
		}else{
			$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		}
		
		$l = "";
		$links = $p->getlinks("all", "on");
		for ($y = 0; $y < count($links); $y++)
		{
				$l .= $links[$y] . "&nbsp;&nbsp;";
		}
		$tpl->assign('PREVNEXT',$l);

		if($rs->EOF)
		{
			$tpl->assign('row' , '<tr bgcolor="#F5F5F5" align="center"><td colspan="10">Data Tidak Ditemukan</td></tr>');
		}
		while (!$rs->EOF)
    	{
			
			//elfan edite lagi
					// pasien baru atau lama
					if($rs->fields['jmlpid'] > 1) {
					  $vlama = 'V';
							$vbaru = '';
							//$jpl += 1;
					} else {
					  $vbaru = 'V';
							$vlama = '';
							//$jpb += 1;
					}
			
			
			// end elfan edite lagi
		
			if($rs->fields['is_closed']=='f' || $rs->fields['is_closed']=='')
			{
				$sql = "SELECT count(regpid) FROM regpatient WHERE is_inpatient='t' AND pid=".$rs->fields['pid'];
				$inp = $base->dbGetOne($sql);
				if($inp > 0) // pasien rawat inap
					$bgcolor = '#E4FDCE';
				else
					$bgcolor = '#FFFFCC';
			}
			else
			{
				$bgcolor = '#F5F5F5';
			}
			
			$tpl->assignDynamic('row', array(
			//'VBGCOLOR'	=> ($rs->fields['is_closed']=='t')?'#F5F5F5':'#FFFFCC',
			'VBGCOLOR'	=> $bgcolor,
			'PID'		=> $rs->fields['pid'],
			'VNORM'		 => $this->get_medical_record_id($rs->fields['pid']),
			'VNOREG'   	=> $rs->fields['no_reg'],//$this->get_admit_key($rs->fields['regis']),//.$rs->fields['regpid'],
			'VTGLREG'  	=> $dp->dbtstamp2string($rs->fields['reg_date']),
			'VSEX'     	=> $this->get_sex_image($rs->fields['sex']),
			'NAMA'     	=> ucwords($rs->fields['name_real']).' '.ucwords($rs->fields['name_marga']),
			'SEX'      	=> $base->getLang($this->get_sex($rs->fields['sex'])),
			'VBARU'     => $vbaru,
			'VLAMA'     => $vlama,
			));        
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		if($is_firm=='t')
		{
			$color1 = "#CBD3D8";
			$color2 = "#B15DAB";
		}
		else
		{
			$color1 = "#B15DAB"; //"#728994";
			$color2 = "#CBD3D8";
		}
		$tpl->assign(array(
		'VBGCOLOR1'	=> $color1,
		'VBGCOLOR2'	=> $color2,
		));
		
		$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'print_no_style.php?mod=report_poli_dokter_detail&start='.$start.'&end='.$end.'&dok='.$dok.'&poli='.$did.'&is_firm='.$is_firm.'&is_excel=1&'.MYSID.'\');"  class="buttons">';
		
		
		$tpl->assign(array(
		'EXCEL'		=> $save_to_excel,
		'Daftar Pasien'=>$base->getlang('Daftar Pasien'),
		'Dokter'=>$base->getlang('Dokter'),
		'Tanggal'=>$base->getlang('Tanggal'),
		'No. RM'=>$base->getlang('No. RM'),
		'No. REG'=>$base->getlang('No. REG'),
		'Tgl. Kunjungan'=>$base->getlang('Tgl. Kunjungan'),
		'Nama'=>$base->getlang('Nama'),
		'pasien'=>$base->getlang('pasien'),
		'baru'=>$base->getlang('baru'),
		'lama'=>$base->getlang('lama'),
		));
	
		$this->tpl = $tpl;
	}/*}}}*/


}
?>
