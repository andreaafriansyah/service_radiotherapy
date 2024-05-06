<?php
/**
 * @author Rio Riyanto <rio@terakorp.com> 
 * @last Thu Sep 30 11:06:07 WIT 2004 ///
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class report_hd extends hemodialisa
{
	var $tpl = "";
	var $modname = "Report Hemodialisa";
    
	//parameter 'base' is a caller class that extends base class
	function report_hd(&$base,$submenu="")/*{{{*/
	{
        if (!defined("BASE_LOADED")) die("report_hd: base class not loaded");
        //run parent's constructor
        $this->modules();
        if (method_exists($this,"sub_$submenu"))
        {
            $func = "sub_$submenu";
            $this->$func($base);
        }
        else htmldie("report_hd: no submenu '$submenu' function");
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
        else htmldie("report_hd: no submenu '$submenu' function");
    }/*}}}*/
    
    function sub_lp3($base)/*{{{*/
    {
        
    }
    
    

  function sub_setup_hemo($base)/*{{{*/
  {
    $ptiid=$this->get_var('ptiid',0);
    if ($ptiid)
    {
      $did=$base->dbGetOne("SELECT b.did FROM poly_tdk_list a,poly_tdk_sub b WHERE a.ptiid=$ptiid AND a.ptsid=b.ptsid");
    }
    else $did = $base->dbGetOne("SELECT did FROM department WHERE dept_code='hemo'");
    $tpl = $base->_get_tpl('list_tindakan_poliklinik.html');
    $tpl -> defineDynamicBlock('row');

    $act= $this->get_var('act');

    /*$sql1 = "SELECT name_short,did FROM poly_list ORDER BY name_short";
    $rs1  = $base->dbQuery($sql1);
    $lnd =  $rs1->getMenu2('did',$did,true,false,0, ' onchange="this.form.submit();" class="textbox"');
  */

    $tpl->assign(array(
              'TITLE'=>$base->getLang('Daftar Tindakan'),
              'ND'=>"",
              'LND'=>"",
              'KODE'=>$base->getLang('KODE'),
              'NAMA'=>$base->getLang('Nama Tindakan'),
              'TARIF'=>$base->getLang('Tarif Umum'),
              'TARIF_KHUSUS'=>$base->getLang('Tarif Khusus'),
              'ADD' =>  $base->getLang('Tambah Tindakan'),
              'DID'=>$did,
              'SID'=>MYSID
              ));

    $sql = ($did != '')?"SELECT a.* FROM poly_tdk_sub a WHERE a.did=$did ORDER BY a.ptsid":"SELECT a.* FROM poly_tdk_sub a WHERE a.did=-1 ORDER BY a.ptsid";
    $rs1 = $base->dbquery($sql);
    $kosong = ($did != '')? "<tr bgcolor=\"#EEEEEE\" height=\"20\"><td colspan='4'><center><font color='#6A6A6A'>Tidak ada data !</font></center></td></tr>": "<tr bgcolor=\"#EEEEEE\" height=\"20\"><td colspan='4'><center><font color='red'>Pilih Nama Departemen !</font></center></td></tr>";
    if ($rs1->EOF)
    {
      $tpl->assign('KOSONG' , $kosong);
      $tpl->assign('row','');
    }
    $no = 1;
    $max = 0;
    while (!$rs1->EOF):
      $tpl->assign('KOSONG' ,'');
      $ptsid=$rs1->fields['ptsid'];
      $sql = "SELECT * FROM poly_tdk_list WHERE ptsid=$ptsid ORDER BY ptiid";
      $rs2 = $base->dbquery($sql);

      $tpl->assignDynamic('row',array(
            'PARENT'  =>  '<tr height="2" bgcolor="#000000"><td colspan="4"></td></tr>',
            'BGCOLOR' =>  "#DEE0E0",
            'CHECK' =>  '<a href=""><img src="images/icon/waiting.gif" onClick="NewWindow(\'?mod=edit_subtindakan&act=polist&did='.$did.'&ptsid='.$ptsid.'&'.MYSID.'\',\'EditTindakan\',\'490\',\'150\',\'yes\');return false;" alt="Edit Nama Sub Tindakan" border=0></a> <a href="?mod=del_subtindakan&act=polist&did='.$did.'&ptsid='.$ptsid.'&'.MYSID.'"><img src="images/icon/cancel_admission.gif" onclick="return confirm(\'Anda yakin akan menghapus Sub+Data Tindakan ini?\');" alt="Delete Sub Tindakan" border=0></a>',
            'VKODE' =>  '<strong>&nbsp;'.$no.'<strong>',
            'VNAMA' =>  '<strong>&nbsp;'.$rs1->fields['subname'].'<strong>',
            'VTARIF'  =>  '',
            'VTARIF_KHUSUS'=>''
            ));

      $tpl->parseConcatDynamic('row');

      while (!$rs2->EOF):
        $ptiid = $rs2->fields['ptiid'];
        $kd_tdk = $rs2->fields['tdkcode'];
        $nm_tdk = $rs2->fields['tdkname'];
        $tarif = $this->format_money($base,$rs2->fields['tdkprice']);
        $tarif_khusus = '<a href="?mod=poly_harga_khusus&ptiid='.$ptiid.'&'.MYSID.'" OnClick="NewWindow(this.href,\'rehab_medik\',\'550\',\'500\',\'yes\');return false;"><img src="images/icon/rp.gif" alt="Lihat Harga Khusus" width="16" height="16" border="0" align="absmiddle"></a>';
        $tpl->assignDynamic('row',array(
            'PARENT'  =>  '',
            'CHECK' =>  '',
            'BGCOLOR' =>  "#F3F3F8",
            'VKODE' =>  '&nbsp;'.$kd_tdk,
            'VNAMA' =>  '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<a href="?mod=edit_list_tindakan&did='.$did.'&ptsid='.$ptsid.'&ptiid='.$ptiid.'&'.SID.'#aedit">'.$nm_tdk.'</a>',
            'VTARIF'  =>  $tarif,
            'VTARIF_KHUSUS' =>  $tarif_khusus
            ));
        $tpl->parseConcatDynamic('row');
        $rs2->moveNext();
        $max++;
      endwhile;
      $no++;
      $rs1->moveNext();
    endwhile;
    $this->tpl=$tpl;
  }/*}}}*/


	/*---------------------Daftar Tunggu Pasien Osteoporosis--------------------*/
			
	function sub_list_order_hemo($base)/*{{{*/
	{
		#$base->db->debug = true;
		$tpl = $base->_get_tpl('hemodialisa_list_order.html');
		$tpl ->defineDynamicBlock('row');
		$romid=$this->get_var('romid');
            
        $regpid = preg_replace("/\D/","",$this->get_var('regpid'));
		//$regpid = $this->get_reg_id($base,$regpid);
		//$pid = $this->get_var('pid');
        //edit icep
        $pid = trim($this->get_var('pid'));
        if($this->get_var('pid') != '')
		{
			$no_id = substr($pid,0,-9);
			if($no_id == '9000')
			{
				$rm_pas = substr($this->get_var('pid'),-9);
			}
			else
			{
				$rm_pas = $this->get_var('pid');
			}
		}
        $pid = preg_replace("/\D/","",$rm_pas);
		$nama=$this->get_var('nama');
		$stator=$this->get_var('stator','buka');
        
		$start = $this->get_var('startdate', date('d-m-Y'));
		$end = $this->get_var('enddate', date('d-m-Y'));
		
		$tgl = explode('-',$start);
		$tgl2 = explode('-',$end);
		
		$startdate = $tgl[2].''.$tgl[1].''.$tgl[0];
		$enddate = $tgl2[2].''.$tgl2[1].''.$tgl2[0];
		
		if($regpid!='')
			$addsql.= " AND b.regpid='$regpid'";
		
		if($pid!='')
			$addsql.= " AND b.pid='$pid'";
			
		if($nama!='')
			$addsql.= " AND lower(c.name_real) LIKE '%%".strtolower($nama)."%%'";
           
		$tpl->assign('JAVA','');
			$tpl->assign(array(
                'pid' => $this->get_var('pid'),
                'nama' => $nama,
                'regpid' => $regpid,
				
				'VSTART'	=> $start,
				'VEND'		=> $end,
                
				'PERIODE'			=>$base->getLang('Periode'),
				'SAMPAI'			=>$base->getLang('Sampai'),
				'STATUS'			=>$base->getLang('Status'),
				'STATUSORDER'		=>$base->getLang('Status Order'),
				'all'				=>$base->getLang('Semua'),
				'buka'				=>$base->getLang('Buka'),
				'tutup'				=>$base->getLang('Tutup'),
				
				'CHKBUKA'			=> ($stator=='buka') ? 'checked' : '',
				'CHKTUTUP'			=> ($stator=='tutup') ? 'checked' : '',
				'CHKALL'			=> ($stator=='all') ? 'checked' : '',
				'DISPPERIOD'		=> ($stator=='buka') ? 'style="display:none"' : '',
				'TITLE_LIST_ORDER'	=>$base->getLang('Daftar Pasien Unit Hemodialisa'),
				'NO'				=>$base->getLang('No'),
				'No.RM'				=>$base->getLang('No.RM'),
                'FIND'				=>$base->getLang('Cari'),
				'NO_REGISTRASI'		=>$base->getLang('No.Registrasi'),
				'NAMA'				=>$base->getLang('Nama Pasien'),
				'NO_ORDER'			=>$base->getLang('No.Order'),
                'NO_RM'				=>$base->getLang('No.RM'),
                'NM_PASIEN'			=>$base->getLang('Nama Pasien'),
				'JNS_PASIEN'		=>$base->getLang('Tipe kunjungan'),
				'TGL_ORDER'			=>$base->getLang('Tgl.Order'),
				'PAKET'				=>$base->getLang('Paket'),
				'EDIT'				=>$base->getLang('Isi Diagnosa'),
                'Diagnosa'			=>$base->getLang('Diagnosa'),
                'TINDAKAN PESANAN'	=>$base->getLang('TINDAKAN PESANAN'),
				'SID'				=>MYSID,
				'FUNGSI'			=>$base->getLang('Fungsi'),
			));
						
			if($stator == "buka")
			{
				//$addsqlfilter = " AND a.is_finished IS NOT TRUE ";
                //$addsqlfilter2 = " ";
                $addsqlfilter = " AND a.is_finished IS NOT TRUE AND DATE(a.tgl_order) BETWEEN '".$startdate."' AND '".$enddate."' ";
				$addsqlfilter2 = " AND 1=2 ";
			}
			if($stator == "tutup")
			{
				$addsqlfilter = " AND a.is_finished IS TRUE AND DATE(a.tgl_order) BETWEEN '".$startdate."' AND '".$enddate."' ";
				$addsqlfilter2 = " AND 1=2 ";
			}
			if($stator == "all")
			{
				$addsqlfilter = " AND DATE(a.tgl_order) BETWEEN '".$startdate."' AND '".$enddate."'  ";
				$addsqlfilter2 = " AND DATE(b.reg_date) BETWEEN '".$startdate."' AND '".$enddate."'  ";
			}
				
            $sql = "SELECT * FROM (SELECT a.regpid,
											a.tgl_order AS tgl_order,
											a.diagnosa AS diagnosa,
											a.jmid AS jmid,
											b.pid AS pid,
											b.regpid AS regpid,
											b.is_inpatient AS is_inpatient,
											b.nama_bebas AS nama_bebas,
											b.ifirm_id AS ifirm_id,
											c.name_real AS name_real,
											c.sex AS sex,
											c.name_marga AS name_marga,
											(SELECT d.name_short FROM department d WHERE TRUE $addsql  AND d.did = b.current_dept_nr) AS deptname,
											a.is_finished
									FROM jangmed_order a
											INNER JOIN regpatient b on (a.regpid=b.regpid AND b.is_perjanjian='f')
											inner join person c on (b.pid=c.pid AND c.is_dead='f')
									WHERE TRUE $addsql
												$addsqlfilter AND 
												a.status='f'
											/*AND a.did=(SELECT c.did 
														FROM department c
														WHERE c.dept_code='hemodialisa')*/									union all
									SELECT b.regpid,
											b.reg_date AS tgl_order,
											'' AS diagnosa,0 AS jmid,b.pid AS pid,
											b.regpid AS regpid,b.is_inpatient AS is_inpatient,
											b.nama_bebas AS nama_bebas,b.ifirm_id AS ifirm_id,
											c.name_real AS name_real,
											c.sex AS sex,c.name_marga AS name_marga,d.name_short AS deptname,
											'f' as is_finished
									 FROM regpatient b INNER JOIN person c ON b.pid=c.pid INNER JOIN department d
									 		ON b.current_dept_nr=d.did
									 WHERE TRUE 
									 		$addsql 
									 		$addsqlfilter2 AND 
											b.current_dept_nr='81' AND  
									 		b.regpid NOT IN (SELECT b.regpid FROM jangmed_order b )) XY 
					ORDER BY XY.tgl_order DESC";
			/*
            if($_SESSION['userdata']->pid == 1) {
				echo '<pre>';
				echo $sql;
				echo '</pre>';
			}*/
            /* closed by icep
			$rs = $base->dbquery($sql);

			$rss= $base->db->Execute($sql);
			$count_row= $rss->RecordCount();

			$p = new TeraNavbar($base);
			$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
			$l= "";
			$links = $p->getlinks("all","on");

			if($count_row > 15)
			{
				for ($y = 0; $y < count($links); $y++)
					{
						$l .= $links[$y]."&nbsp;&nbsp;";
					}
					$tpl->assign('PREVNEXT',$l);
			}else{
			$tpl->assign('PREVNEXT','');
			}
            */
            //new paging 9-4-12 
            
            $p = new TeraNavbar($base,'row');
            $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
            if ($this->get_var('xls') == 'yes')
            {
              $rs = $base->dbquery($sql); //ngga ada paging
            }
            else
            {
              $rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
            }
            foreach($this->P as $k => $v)
			{
				if($k!='row') $add_link .= "&".$k."=".$v."&cmd=list_order_hemo";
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
            
            
			$kosong = "<tr><td colspan=\"7\" align=\"center\"><font color=\"red\">Tidak ada data baru !</font></td></tr>";
			if($rs->EOF)
			{
				$tpl->assign(array(
								'row' => '',
								'KOSONG' => $kosong
								));
			}
			else
			{
				$tpl->assign('KOSONG','');
				$d = new DateParse;
			}

			$num =(@intval($this->Q['row']))*($base->kcfg['maxnum']);
			$no=1;
			$regpid='';
			$no_order='';
			while(!$rs->EOF)
			{

				$img = '<a href="" onClick="NewWindow(\'?mod=hemodialisa_nomenu&cmd=hemodialisa_finish&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&jmid='.$rs->fields['jmid'].'\',\'kamar\',500,300,\'yes\');return false;"><img src="images/icon/discharge.gif" title="'.$base->getLang('Pasien Selesai Hemodialisa').'" width="16" height="16" border="0" align="absmiddle"></a>';
				//add icep 9-4-12
                $hapus = '<a href="" onClick="NewWindow(\'?mod=hemodialisa_nomenu&cmd=hemodialisa_delete&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&jmid='.$rs->fields['jmid'].'\',\'kamar\',500,200,\'yes\');return false;"><img src="images/icon/rejected.gif" title="'.$base->getLang('Pasien Selesai Hemodialisa').'" width="16" height="16" border="0" align="absmiddle"></a>';
				$img_x = '<img src="images/icon/closed.gif" alt="'.$base->getLang('detail').'" width="18" height="18" border="0" align="absmiddle">';
				if($rs->fields['jmid']==0)
					$ket_href="<a href=?mod=tindakan_hemodialisa&pid=".$rs->fields['pid']."&regpid=".$rs->fields['regpid']."&".MYSID." onclick=\"popFullScreen(this.href);return false;\">".$img_x."</a>";
				else
					$ket_href="<a href=?mod=tindakan_hemodialisa&pid=".$rs->fields['pid']."&jmid=".$rs->fields['jmid']."&regpid=".$rs->fields['regpid']."&".MYSID. " onclick=\"popFullScreen(this.href);return false;\">".$img_x."</a>";	
				
				$bgcolor="#EEEEEE";
				$vnama_pasien = (@intval($rs->fields['pid'])==0) ? $rs->fields['nama_bebas'] : $rs->fields['name_real'].' '.$rs->fields['name_marga'];
				$url = "?mod=patient_select&pid=".$rs->fields['pid']."&regpid=".$rs->fields['regpid']."&cmd=view_detail&".MYSID;
				$vnama_pasien = "<a href=\"{$url}\">{$vnama_pasien}</a>";

				$jmid = $rs->fields['jmid'];
				
				$sql ="SELECT a.ptid, a.tgl_tindakan, a.paket_parent_ptid, a.diagnosa, b.tdkname, a.jml_tdk_paket
						FROM hemodialisa_tindakan_list a, poly_tdk_list b
						WHERE a.ptiid=b.ptiid AND a.regpid=".$rs->fields['regpid']." AND a.jmid = ".$jmid;
				
				$rs_diag = $base->dbQuery($sql);			
				$c2 = count($rs_diag->fields);				
				
				$tdk_diag2 = '';
				$order_treat ='';
				$tdk_diag ='';
				$order_treat ='';
				if($c2>1){
					while(!$rs_diag->EOF)
					{								
						// cek kalo paket, order nya itu tindakan yang keberapa
						if($rs_diag->fields['paket_parent_ptid']!='')
						{ 
							$counter_paket = $base->dbgetone("SELECT COUNT(ptid) 
															  FROM hemodialisa_tindakan_list 
															  WHERE paket_parent_ptid = ".$rs_diag->fields['paket_parent_ptid']."
															  		AND paket_parent_ptid <> ptid 
																	AND tgl_tindakan <= '".$rs_diag->fields['tgl_tindakan']."'");					
						}
						else
						{ 
							$counter_paket = '';
						}
						$tdk_diag .= $rs_diag->fields['tdkname'];
						$tdk_diag .= ($rs_diag->fields['jml_tdk_paket'] > 0) ? '<strong> [Paket='.$rs_diag->fields['jml_tdk_paket'].']</strong>' : '';
						$tdk_diag .= (($counter_paket < 1)? '' : ' ('.$base->getLang('Tindakan ke ').$counter_paket.')').",<br> ";
						
						if($rs_diag->fields['paket_parent_ptid']!='' && $rs_diag->fields['paket_parent_ptid'] == $rs_diag->fields['ptid'])
						{
							$counter_per_reg = $base->dbgetone("SELECT COUNT(ptid) 
															  FROM hemodialisa_tindakan_list 
															  WHERE paket_parent_ptid = ".$rs_diag->fields['paket_parent_ptid']."
																	AND paket_parent_ptid <> ptid 
																	AND regpid = ".$rs->fields['regpid']."
																	AND tgl_tindakan > '".$rs_diag->fields['tgl_tindakan']."'");		
						}
						
						if($rs_diag->fields['paket_parent_ptid'] == $rs_diag->fields['ptid'] && $rs_diag->fields['paket_parent_ptid'] !='' && $counter_per_reg < 1)
							$tdk_diag .= "<strong><font color='red'>".$base->getLang("BELUM ADA TINDAKAN")."</font></strong><br>";
						
						$diag = $rs_diag->fields['diagnosa'];
						$rs_diag->moveNext();
					}				

					//dipisah antara title tindakan dan detailnya
					//$tdk_diag2 .= $diag ."/ ". $tdk_diag;

					$tdk_diag2 .= $diag  . '<br />';
					$order_treat .=$tdk_diag;
				}
				else
				{
					$tdk_diag = $rs_diag->fields['diagnosa']."/ ". $rs_diag->fields['tdkname'];
					$tdk_diag = $rs_diag->fields['tdkname'];
				}                
								
				// list roid
				$tpl->assignDynamic('row',array(
							'VNO' => $no+$num,
							'VNO_RM' =>$this->get_medical_record_id($rs->fields['pid']),
							'VNOREG' =>$this->get_admit_id($rs->fields['regpid']),
							'VNM_PASIEN' =>	$vnama_pasien,
							'VTGL_ORDER' =>	$d->dbtstamp2stringlong($rs->fields['tgl_order']),
							'VNO_ORDER' =>	str_pad($rs->fields('jmid'),6,"0", STR_PAD_LEFT),
							'VSEX' =>	"<img src=\"images/".$this->get_sex_image($rs->fields['sex'])."\" border=\"0\">",
							'V_ROMID' =>	$rs->fields['jmid'],
							'VREGPID' =>	$rs->fields['regpid'],
							'VJNS_PASIEN'=>($rs->fields['is_inpatient']=='t')?$base->getlang('Rawat Inap'):$base->getlang('Rawat Jalan'),
							'BGCOLOR'			=>$bgcolor,
							'PRT'			=>$print,
							'vtindak' => $tdk_diag2,
							'VTREAT'  => $order_treat,	
							'VSTATUS' => ($rs->fields['is_finished']=='t') ? '<font color="red">'.$base->getLang('Tutup').'</font>' : $base->getLang('Buka'),
							'IMG' => ($rs->fields['is_finished']) ? '' : $img,
							'IMG_CONS'	=>$ket_href,
                            'IMG_DEL'	=>$hapus,
						));
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
				$no++;
			}
			$this->tpl = $tpl;
		}/*}}}*/ 

  function sub_rehab_list_order_edit($base)/*{{{*/
  {
    $regpid = @intval($this->get_var('regpid'));
    $pid = @intval($this->get_var('pid'));
    $d = new dateparse;
    $tpl = $base->_get_tpl('rehab_laporan_entry.html');
    $tpl->defineDynamicBlock('row');

    // disable page form
    if ($regpid < $base->dbgetOne("select MAX(regpid) from regpatient where pid='$pid' and is_perjanjian ='f'"))
     {
        $tpl->assign('DISABLE','onload="return disable_form(document.frm);"');
     }
     else
     {
        $tpl->assign('DISABLE',$regpid.'-'.$rs->fields['max_regpid']);
     }
    $sql = "SELECT AGE(cast(cast(d.date_birth as text) as timestamp)) as umurp,d.pid,c.regpid,a.jmid,
                    d.name_real,d.name_marga,d.sex,a.tgl_order,a.tgl_selesai,a.diagnosa,c.is_inpatient,
                    c.doctor_id AS doctor_rain,c.current_bed_nr,c.referrer_dr,c.referrer_internal_dr,
                    c.referrer_name,a.hsl_pemeriksaan
                    FROM jangmed_order a,regpatient c,person d
                    WHERE a.regpid=c.regpid AND c.pid=d.pid AND a.regpid='$regpid'";
    //$sql = "SELECT * FROM vregpatient_jalan WHERE regpid='{$regpid}'";

    $rs = $base->dbquery($sql);
      //pemilihan dokter yang meminta pemeriksaan untuk kondisi rain dan rajal
      if($rs->fields['is_inpatient']=='t')
      {
        $dr_peminta = $this->_get_doctor_name($base,$rs->fields['doctor_rain']);
        $ruang = $base->dbgetOne("SELECT d.room_prefix||' '||d.room_nr FROM hotel_room d,hotel_bed e WHERE d.hrid=e.hrid AND e.hbid={$rs->fields['current_bed_nr']}");
      }
      else
      {
        if($rs->fields['referrer_dr']=='Dokter BMC')
        {
          $dr_peminta = $this->_get_doctor_name($base,$rs->fields['referrer_internal_dr']);
        }
        elseif($rs->fields['referrer_dr']=='Dari Luar')
        {
         $dr_peminta = $rs->fields['referrer_name'];
        }
        else
        {
         $dr_peminta = $rs->fields['referrer_dr'];
         $ruang = "rawat Jalan";
        }
      }
  $tpl->assign('TITLE', $base->getLang('CATATAN HASIL PEMERIKSAAN REHABILITASI MEDIK') );
  $tpl->assign('NO_REG', $base->getLang('No. Registrasi') );
  $tpl->assign('NO_RM', $base->getLang('No. Rekam Medis') );
  $tpl->assign('INFO', $base->getLang('Info Ruang Inap') );
  $tpl->assign('NAME_PATIENT', $base->getLang('Nama Pasien') );
  $tpl->assign('TANGGAL', $base->getLang('Tanggal') );
  $tpl->assign('WAKTU', $base->getLang('Waktu') );
  $tpl->assign('CATATAN', $base->getLang('Catatan') );
  $tpl->assign('NAMA_OBAT', $base->getLang('Nama Obat') );
  $tpl->assign('DOKTER', $base->getLang('Dokter Peminta') );
  $tpl->assign('USE', $base->getLang('Gunakan Tanda Ini') );
  $tpl->assign('TUTUP', $base->getLang('Tutup') );
  $tpl->assign('SAVE', $base->getLang('Simpan') );
  $tpl->assign('RUANG_PEMINTA', $base->getLang('Ruang Peminta') );
  $tpl->assign('VRUANG', $ruang);
  $tpl->assign('NAME_DOKTER', $dr_peminta );
  $tpl->assign('DOC_ID',$_SESSION['userdata']->pid);
  $tpl->assign('JMID', $this->get_var('jmid') );
	$tpl->assign('SID',MYSID);
  $tpl->assign('URL', $base->kcfg['url'] );

  //$sqlj = "SELECT keterangan,dimgid FROM dept_image WHERE did='{$rs->fields['current_dept_nr']}'";
  //$rsj = $base->dbquery($sqlj);

  //$tpl->Assign(array(
  //    'SID'    => MYSID,
  //    'DIMGID' => $rsj->fields['dimgid'],
  //    'SIMG' => $rsj->getMenu2('dimgid',$dimgid,false,false,0,'class="textbox" onChange="document.drew.changeImage(\'index.php?mod=poly_image_show&cmd=real_show_image&dimgid=\'+this.options[this.selectedIndex].value + \'&{SID}&tipe=png.png\');"'),
  //));

  $sqldept = "SELECT
              a.name_real,a.name_marga,a.name_family,a.sex,a.addr_str,
              a.kabupaten,a.date_birth,b.*,date_part('day',b.reg_date) as day,
              date_part('month',b.reg_date) as month,
              date_part('year',b.reg_date) as year,
              (SELECT f.name_real FROM person f WHERE f.pid=b.create_id) as petugas,
              (SELECT g.name_real FROM person g WHERE g.pid=b.doctor_id) as dokter,
              c.name_formal
            FROM person a,regpatient b, department c
            WHERE
              b.regpid='{$regpid}' AND
              a.pid=b.pid AND
              b.current_dept_nr = c.did
              ";
  $rsdept = $base->dbquery($sqldept);
  $tpl->assign(array(
                'VNOREG' => $this->get_medical_record_id($rs->fields('pid')),
                'NOREG' => $this->get_admit_id($rs->fields('regpid')),
                'NAME_REAL' => $rs->fields('name_real')." ".$rs->fields('name_marga'),
                'NAME_FAMILY' => $rs->fields['name_family'],
                'VNORM' => $rs->fields['pid'],
                'KELAS' => $rs->fields['roomprefix'],
                'RUANG' => $rs->fields['room_prefix'],
                'BED' => $rs->fields['bed_prefix'],
                'DATENOW' => date('d-m-Y',time()),
                'TIMENOW' => date('H:m',time()),
                'REGPID' => $rs->fields['regpid'],
                'PID' => $rs->fields['pid'],
                'VPOLIKLINIK'=>$rsdept->fields['name_formal']
                                ));
	//buat sql dr ops_diagnosa
/*   $sql2 = "SELECT
      regpid, to_char(tgl_selesai,'HH24:MI') as jam, to_char(tgl_selesai,'YYYY-MM-dd') as tanggal, tester_id,diagnosa,hsl_pemeriksaan
      FROM jangmed_order WHERE tgl_selesai IS NOT NULL AND regpid='{$regpid}'";*/
		$sql2 = "SELECT 
			a.regpid, to_char(a.diag_date,'HH24:MI') as jam, to_char(a.diag_date,'YYYY-MM-dd') as tanggal, a.doctor_id, a.diagnosa, a.is_cat,a.img,a.odid
			FROM ops_diagnosa a
			WHERE a.regpid='$regpid'";
		
  $rs2 = $base->dbquery($sql2);

    if ($rs2->EOF)
        {
      $tpl->Assign('row','');
    }

     $i = 0;
    while (!$rs2->EOF)
    {
      $i++;
      $tpl->assignDynamic('row', array(
            'DATE' => $d->dbtstamp2string($rs2->fields['tanggal']),
            'TIME' => $rs2->fields['jam'],
            'NOTE' => $rs2->fields['diagnosa'],
            //'NAME_DOK' => $rs2->fields['tester_id'],
            'CHECKED' => ($rs2->fields['is_cat']=='t') ? '<img src="images/icon/warn2.gif" width="16" height="16" align="absmiddle">':'',
            //'IMG' => $img,

    ));

      $tpl->parseConcatDynamic('row');
      $rs2->moveNext();
  }

    $this->tpl = $tpl;
    return;

  }/*}}}*/

		function sub_rehab_list_order_act($base)/*{{{*/
		{
			$regpid = $this->get_var('regpid');
			$jmid = $this->get_var('jmid');
      $tgl_selesai = date("y-m-d H:i:s");
      $diagnosa ="<table width=98% align=center border=0 cellspacing=1 cellpadding=3><tr><td valign=top width=25><b>S : </b></td><td>".$this->P['diagnosa_s']."</td></tr><tr><td valign=top width=25><b>O : </b></td><td>".$this->P['diagnosa_o']."</td></tr><tr><td valign=top width=25><b>A : </b></td><td>".$this->P['diagnosa_a']."</td></tr><tr><td valign=top width=25><b>P : </b></td><td>".$this->P['diagnosa_p']."</td></tr></table>"; 
        
      //$result_note=

			$datenow = date('Y-m-d H:m:s', time());
			$record = array();
			$record['regpid']			= $this->Q['regpid'];
			$record['doctor_id']	= $this->P['doctor_id'];
			$record['diagnosa']		= $diagnosa;
			$record['diag_date']	= $datenow;
			$record['referrer_diag_date'] = $datenow;
			$record['modify_id']	= $_SESSION['userdata']->pid;
			$record['create_id']	= $_SESSION['userdata']->pid;
			$record['is_cat']			= $this->P['is_cat'];

			if($regpid)
			{
                $datenow = date('Y-m-d H:m:s', time());
                $tester_id = $_SESSION['userdata']->pid;
        
                 if($this->P['diagnosa_s'] =='' && $this->P['diagnosa_o'] =='' && $this->P['diagnosa_a'] =='' && $this->P['diagnosa_p'] =='')
                 {
                      die("<script language=\"javascript\">alert(\"Harap mengisi diagnosa !\");window.location.replace('?mod=rehab_laporan_detail&jmid=".$this->get_var('jmid')."&regpid=".$this->get_var('regpid')."&pid=".$this->get_var('pid')."&".MYSID."');</script>");
                 }
                 else
                 {
            				//insert in to ops_diagnosa 
            				
            						$base->kcfg['soft_error'] = true;
            						$base->db->BeginTrans();
            
            			$sql = "SELECT * FROM ops_diagnosa WHERE odid =-1";
            			$rs = $base->dbquery($sql);
            			$newsql = $base->db->getInsertSQL($rs,$record);
            			$ok =$base->dbquery($newsql);
            /*
            			if($ok){//update jangmed
            				$rec['tgl_selesai'] = $datenow;
            				//$rec['status'] = 't';	
            				$rec['modify_id'] = $_SESSION['userdata']->pid;
            				$rec['modify_time'] = $datenow;
            					
            				$sql1 = "SELECT * FROM jangmed_order WHERE jmid='".$this->Q['jmid']."'";
            				$rs1 = $base->dbquery($sql1);
            				$newsql1 = $base->db->getUpdateSQL($rs1,$rec);
            				$ok1 =$base->dbquery($newsql1);
            				
            			}
                  */
            				if(!$ok){
            					$this->page_msg = $base->getLang('Kesalahan input: ') . $base->db->errormsg();
            					$base->db->RollBackTrans();
            				}else{
            					$base->db->CommitTrans();
            				}
                }
        
                die("<script language=\"javascript\">alert('Data sudah disimpan'); window.location.replace('?mod=rehab_laporan_detail&jmid=".$this->get_var('jmid')."&regpid=".$this->get_var('regpid')."&pid=".$this->get_var('pid')."&".MYSID."');</script>");
			}
		}/*}}}*/
  
	function sub_discharged($base){/*{{{*/		
		
		$regpid = $this->get_var('regpid');
		$jmid		= $this->get_var('jmid');

    $tpl = $base->_get_tpl('patient_discharge_login.html');
		//check pass
			$upass = md5($this->P['pass']);
			$sql = "SELECT login_id FROM web_users
							WHERE login_id='{$_SESSION[userdata]->login_id}' AND login_pass='$upass'";
			$cek = $base->dbGetOne($sql);
			if ($this->P['dologin'] != '') //proses
		  {
			if ($cek != '') //okay
			{
				 $rs1=true;
				$base->kcfg['soft_error'] = true;
				$base->db->BeginTrans();
				
				if($base->dbgetOne("SELECT is_inpatient FROM regpatient WHERE regpid='$regpid'")=='f'){//pasien rawat jalan
					$sql1 = "UPDATE regpatient 
								 SET 
								 		is_discharged='t', 
										discharge_date=NOW(),
										modify_id = '{$_SESSION['userdata']->pid}',
										discharge_by = '{$_SESSION['userdata']->pid}',
										is_in_dept = 'f',
										reg_status = '{$this->P['reg_status']}'
								 WHERE 
								 		regpid='{$regpid}' OR parent_regpid='{$regpid}'";

					$rs1 = $base->dbquery($sql1);
				}
					$sql2="UPDATE jangmed_order SET status='t',modify_id='{$_SESSION['userdata']->pid}',modify_time=NOW()  where jmid=".$jmid;
					$rs2 = $base->dbquery($sql2);
					
						if($rs1&&$rs2){
							$base->db->CommitTrans();
							die("<script language='javascript'>window.close();window.opener.location.replace('?mod=rehab_medik_detail&cmd=list_order_rehab&".MYSID."');	</script>");
					
						}else{
								$this->errormsg = $base->getLang('kesalahan input: ') . $base->db->errormsg();// . "$sql1 : $sql2";
								$base->db->RollBackTrans();
						}
			}else{
				$this->errormsg = $base->getLang('Password salah.');
			}
		}
		$tpl->assign(array(
						'PID' => $this->Q['pid'],
						//'V_ROMID' => $romid,
						'REGPID' => $this->Q['regpid'] . '&'. MYSID,
						'TITLE' => $base->getLang('Pasien Keluar'),
						'LOGIN' => $base->getLang('Simpan'),
						'REASON' => $base->getLang('Alasan Keluar'),
						'ENTER' => $base->getLang('Password Autorisasi'),
						'CLOSE' => $base->getLang('Batal'),
						'VACT_REF' =>'discharged',
						'HREF' =>'rehab_medik1&cmd=discharged&jmid='.$jmid,
						'ERRMSG' => $this->errormsg
					));
		$this->tpl = $tpl;
		}/*}}}*/


	function sub_rekap_hemodialisa($base)/*{{{*/
	{
		/*~~~ by akim ~~~*/
		/*Edit all by zuly dan kalo ada yang mau ngedit ask me before hehehehe */
		#$base->db->debug=true;
        //edit dikdik :D
                
		$is_print = $this->get_var('is_print','');
		$is_excel = $this->get_var('is_excel','');
		
		if ($is_print == '1') {
			if ($is_excel == '1') {
				header('content-type: application/vnd.ms-excel');
				header('Content-Disposition: attachment; filename=rekap_hemodialisa.xls');
				$tpl = $base->_get_tpl('rekap_hemodialisa_print.html');
			} else	{
				$tpl = $base->_get_tpl('rekap_hemodialisa_print.html');
			}
		} else {
			$tpl = $base->_get_tpl('rekap_hemodialisa.html');
		}
		
		$tpl->defineDynamicBlock('row');
		$this->_fill_static_tindakan($base,$tpl);
		$dp=new dateparse;
		
		$ds=$this->get_var('ds',date('d'));
		$ms=$this->get_var('ms',date('m'));
		$ys=$this->get_var('ys',date('Y'));
		$de=$this->get_var('de',date('d'));
		$me=$this->get_var('me',date('m'));
		$ye=$this->get_var('ye',date('Y'));
		
		$sql="select 'Tanggal','0' as orderby  UNION select 'Nama Pasien','1' as orderby  UNION select 'Tindakan','2' as orderby";
		$sdate=$ys.'-'.$ms.'-'.$ds;
		$rs=$base->dbquery($sql);
		
		$tpl->Assign(array(
			'VORDER'=>$rs->getMenu2('orderby',$this->get_var('orderby'),true,false,0,"class=textbox"),
			'VSD'=>$dp->get_combo_option_date($ds),
			'VSM'=>$dp->get_combo_option_month($ms),
			'VSY'=>$dp->get_combo_option_year($ys,date('Y')-1,date('Y')+1),
			'VED'=>$dp->get_combo_option_date($de),
			'VEM'=>$dp->get_combo_option_month($me),
			'VEY'=>$dp->get_combo_option_year($ye,date('Y')-1,date('Y')+1),
			'LINK_EXCEL' => "?mod=hemodialisa_report_nh&cmd=rekap_hemodialisa&is_print=1&is_excel=1&ds=$ds&ms=$ms&ys=$ys&de=$de&me=$me&ye=$ye&".MYSID,
		));
	
		$sdate=$ys.'-'.$ms.'-'.$ds;
		$edate=$ye.'-'.$me.'-'.$de;
		$addsql =" AND date(e.tgl_tindakan) BETWEEN '".$sdate."' AND '".$edate."' ";
		
		if($this->get_var('orderby')=='')
			$addsql.= ' ORDER BY a.regpid ';	
		if($this->get_var('orderby')=='0')
			$addsql .= ' order by b.reg_date '; 
		if($this->get_var('orderby')=='1')
			$addsql.=' Order by c.name_real';
		if($this->get_var('orderby')=='2')
			$addsql.= ' Order by d.tdkname';	
				
		$sql.=$addsql . " ORDER BY c.name_real";

		
        $sql = "
				SELECT a.regpid,b.pid,c.name_real,d.tdkname,f.name_formal,
					   (select nama from list_dokter_perawat xx where xx.pid=e.doctor_id) as nama_dokter,
					   (select nama from list_dokter_perawat yy where yy.pid=e.doctor_id_k) as nama_dokter_k,
						CASE WHEN (b.ifirm_id IS NULL)  THEN d.tdkprice ELSE d.tdkprice_p END AS tarif,
						d.doctor_share, d.doctor_share_m,e.diagnosa,
						CASE WHEN (current_bed_nr IS NULL)  THEN '' ELSE(select zz.class_name from hotel_bed xx,hotel_room yy,hotel_class zz 
						where b.current_bed_nr=xx.hbid AND xx.hrid=yy.hrid AND zz.hcid=yy.hcid) END as hotel_class,
					CASE WHEN (b.ifirm_id is null) THEN '' ELSE (SELECT pp.ifirm_name FROM insurance_firm pp WHERE pp.ifirm_id=b.ifirm_id) END AS ifirm_name
				FROM jangmed_order a,regpatient b ,person c,poly_tdk_list d,hemodialisa_tindakan_list e,department f
				WHERE a.regpid=b.regpid AND b.pid=c.pid AND a.regpid=e.regpid AND d.ptiid=e.ptiid AND b.current_dept_nr=f.did
				$addsql";


		#echo "<pre>$sql</pre>";
		$rs=$base->dbquery($sql);
		
		if ($is_print != '1' || $is_excel != '1') {
			$count_row= $rs->RecordCount();

				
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
    	$tpl->assign('PREVNEXT',$l);
        
            
		} else {
			$tpl->assign('PREVNEXT','');
		}
				
		if ($rs->EOF)
		{$tpl->Assign('row','');}
		$no=1;		
		while (!$rs->EOF)
		{
			if($rs->fields['is_malam']!='t') {
				$jm = ($rs->fields['doctor_share'] / 100) * ($rs->fields['tarif']);
			} else {
				$jm = ($rs->fields['doctor_share_m'] / 100) * ($rs->fields['tarif']);
			}
			if($rs->fields['is_tub']=='t') {				
				$jrs = @intval($rs->fields['tarif'] - $jm);			
				$duit_dokter = 0;
			} else {							
				$jrs = @intval($rs->fields['tarif'] - $jm);			
				$duit_dokter = @intval($rs->fields['tarif'] - $jrs);				
			}
						
			$link_obat = '<a href="?mod=hemodialisa_nomenu&cmd=rekap_hemodialisa_obat_alkes&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'" onclick="NewWindow(this.href,\'hemodialisa\',\'800\',\'600\',\'yes\');return false;"><img src="images/icons/modules/obat.png" title="'.$base->getLang('Rekap Penggunaan Obat/Alkes Hemodialisa').'" width="16" height="16" border="0" align="absmiddle"></a>';
			
			$no_mesin = $base->dbGetOne("SELECT nomor_mesin FROM hemodialisa_mesin WHERE regpid={$rs->fields('regpid')}");
			if($no_mesin != '')
			{
				$mesin = $no_mesin;
			}
			else
			{
				$mesin = '';
			}
			
			$jam_mulai = $base->dbGetOne("SELECT mulai_jam FROM hemodialisa_mesin WHERE regpid={$rs->fields('regpid')}");
			$jam_selesai = $base->dbGetOne("SELECT selesai_jam FROM hemodialisa_mesin WHERE regpid={$rs->fields('regpid')}");
			if(($jam_mulai != '') and ($jam_selesai != ''))
			{
				$jam = $jam_mulai." S/D ".$jam_selesai;
			}
			else
			{
				$jam = '';
			}
			
			$tgl =  $base->dbGetOne("SELECT tgl FROM hemodialisa_mesin WHERE regpid={$rs->fields('regpid')}");
			if($tgl != '')
			{
				$tgl_mesin = $tgl;
			}
			else
			{
				$tgl_mesin = '';
			}
			
		   $tpl->assignDynamic('row',array(
			   'VNO'=>$no++,
			   'VREGPID'=>$this->get_medical_record_id($rs->fields('regpid')),
			   'VPID'=>$this->get_medical_record_id($rs->fields('pid')),
			   'VNAMA'=>$rs->fields('name_real'),
			   'VTINDAKAN'=>$rs->fields('tdkname'),	
			   'VDRPJ'=>$rs->fields('nama_dokter'),
			   'VDRK'=>$rs->fields('nama_dokter_k'),
			   //'VTARIF'=>$this->format_money2($base, $rs->fields('tdkprice')),
			   'VTARIFD'=>$this->format_money2($base, $duit_dokter),
			   'VTARIF'=>$this->format_money2($base, $jrs),
			   'VCATATAN'=>$rs->fields('diagnosa'),
			   'VRUANG'=>$rs->fields('name_formal'),
			   'VKELAS'=>$rs->fields['class_name'],
			   'VPENJAMIN'=>$rs->fields['ifirm_name'],
		   		'VMESIN'=>$mesin,
		   		'VTGL'=>'',//$rs->fields['tgl'],
		   		'VJAM'=>$jam,
		   		'VOBAT'=>$link_obat,
		   		'SID'=>MYSID,
		   ));
		   $tpl->parseConcatDynamic('row');
		   $rs->moveNext();
		}
		$this->tpl = $tpl;
    }/*}}}*/
    
    function sub_rekap_hemodialisa_obat_alkes($base)/*{{{*/
    {    
    	$tpl = $base->_get_tpl('rekap_hemodialisa_obat_alkes.html');
    	$tpl->defineDynamicBlock('row');
    	
    	$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		
		$tpl->assign(array(
			'Nama Pasien'	=> $base->getLang('Nama Pasien'),
			'norm'		=> $base->getLang('No. RM'),
			'Tipe Kunjungan'	=> $base->getLang('Tipe Kunjungan'),
			'noreg'			=> $base->getLang('No. Register'),
			'TITLE'		=> $base->getLang('Lap. Penggunan Obat/Alkes hemodialisa'),
			'Kode Barang'	=> $base->getLang('Kode Barang'),
			'Nama Barang'	=> $base->getLang('Nama Barang'),
			'Kode Satuan'	=> $base->getLang('Kode Satuan'),
			'Qty'	=> $base->getLang('Qty'),
			'Tutup'	=> $base->getLang('Tutup'),
		));
		
		$sql = "SELECT a.regpid,a.parent_regpid,a.pid,b.name_real,b.name_marga,a.nama_bebas,
					(SELECT e.short_id FROM emp e WHERE e.pid=a.doctor_id) AS gelar,
					(SELECT e.ir_code FROM emp e WHERE e.pid=a.doctor_id) AS gelar2,
					(SELECT c.name_real FROM person c WHERE c.pid=a.doctor_id) AS nama_dokter 
					,a.is_inpatient
					,referrer_dr,referrer_internal_dr,referrer_name,doctor_id
					, (SELECT f.hcid FROM hotel_class f,hotel_room g,hotel_bed h WHERE f.hcid=g.hcid AND g.hrid=h.hrid AND h.hbid=a.current_bed_nr) as hcid
				FROM regpatient a,person b 
				WHERE a.regpid=$regpid AND a.pid=$pid AND a.pid=b.pid";
				
		$rs = $base->dbquery($sql);
		
    	if(!$rs->EOF)
		{
			$bgcolor="#EEEEEE";
			$vnama_pasien = (@intval($rs->fields['pid'])==0) ? $rs->fields['nama_bebas'] : $rs->fields['name_real'].' '.$rs->fields['name_marga'];
			$url = "?mod=patient_select&pid=".$rs->fields['pid']."&regpid=".$rs->fields['regpid']."&cmd=view_detail&".MYSID;			
			$vnama_pasien = $vnama_pasien;
				
			$tpl->assign(array(
				'vnoreg'	=> $this->get_admit_id($rs->fields['regpid']),
				'vnorm'		=> $this->get_medical_record_id($rs->fields['pid']),
				'vnamapasien'	=> $vnama_pasien,
				'vtipe'			=> ($rs->fields['is_inpatient']=='t')?$base->getlang('Rawat Inap'):$base->getlang('Rawat Jalan'),			
			));
		}
    	
    	$sql2 = "SELECT b.kode_brg,b.banyak,b.nama_barang ,b.kode_satuan 
				 FROM transaksi a, transaksi_d b
				 WHERE a.noreg =$regpid and a.kode_trans = b.kode_trans";
		$rs2 = $base->dbQuery($sql2);
		
		$i = 1;
		
		if($rs2->EOF)
			$tpl->assign('row','');
		
		while(!$rs2->EOF)
		{
			$tpl->assignDynamic('row',array(
				'VNO'	=> $i,
				'VKODE'		=> $rs2->fields['kode_brg'],
				'VNAMA'	=> $rs2->fields['nama_barang'],
				'VSATUAN' => $rs2->fields['kode_satuan'],
				'VQTY'	=> $rs2->fields['banyak'],
			));
			$tpl->parseConcatDynamic('row');
			$rs2->moveNext();
			$i++;		
		}
		
    	$this->tpl = $tpl;
    }/*}}}*/
    
    function sub_hemodialisa_order($base)/*{{{*/
	{				
		#$base->db->debug = true;
		$tpl = $base->_get_tpl('hemodialisa_order.html');
		$tpl->defineDynamicBlock(array('row','rew'));
		$d = new dateparse();
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');					
    
	    //Disable form
	    if($this->is_orderable($base,$regpid)==false)
	    {
	      $tpl->assign('VMSG','<center><h1><font color=red>'.$this->error_message($base,1).'</font></h1></center>');
	      $tpl->assign('VDISPLAY1',' style="display:none"');
	      $tpl->assign('VDISPLAY2','');
	    }
	    else
	    {
	      $tpl->assign('VDISPLAY1','');
	      $tpl->assign('VDISPLAY2',' style="display:none"');
	    }		
		
	    // ==== BEGIN TAMBAHAN
		$diagnosa_s=$this->get_var('diagnosa_s');
		$diagnosa_o=$this->get_var('diagnosa_o');
		$diagnosa_a=$this->get_var('diagnosa_a');
		$diagnosa_p=$this->get_var('diagnosa_p');
		$weight=$this->get_var('weight');
		$height_2=$this->get_var('height_2');
		$bmi=$this->get_var('bmi');
		$bp=$this->get_var('bp');
		$pr=$this->get_var('pr');
		$c_vr=$this->get_var('c_vr',0);
		$textarea_2=$this->get_var('textarea_2');
		$regpid = (int) $this->get_var('regpid');
		$pid = (int) $this->get_var('pid');
		
		if($c_vr==0)
			$tpl->assign('VAR_P5',"window.close();");
		else
		{
			$tpl->assign('VAR_P5',"window.opener['frm_fisio'].location.replace('?mod=rehab_medik_order_soap&regpid=$regpid&pid=$pid&SID=".MYSID."');window.close();"
			);
		
			/*
			$tpl->assign('VAR_P5',"window.opener.location.replace('?mod=patient_ops&cmd=select_diagnosa&c_vr=".$c_vr."&regpid=".$regpid."&pid=".$pid."&diagnosa_s=".$diagnosa_s."&diagnosa_o=".$diagnosa_o."&diagnosa_a=".$diagnosa_a."&diagnosa_p=".$diagnosa_p."&height_2=".$height_2."&weight=".$weight."&bmi=".$bmi."&bp=".$bp."&pr=".$pr."&textarea_2=".$textarea_2."&SID=".MYSID."');window.close();");
			*/
		}
		
		$tpl->assign(array(
			'diagnosa_s'=>$diagnosa_s,
			'diagnosa_o'=>$diagnosa_o,
			'diagnosa_a'=>$diagnosa_a,
			'diagnosa_p'=>$diagnosa_p,
			'textarea_2'=>$textarea_2,
			'bmi'=>$bmi,
			'bp'=>$bp,
			'pr'=>$pr,
			'regpid'=>$regpid,
			'pid'=>$pid,
			'c_vr'=>$c_vr,
			'weight'=>$weight,
			'height_2'=>$height_2,
		));
			
		
		
		// === END TAMBAHAN
						
		//sql info	
		$sql = "SELECT a.regpid,a.parent_regpid,a.pid,b.name_real,b.name_marga,a.nama_bebas,
									(SELECT e.short_id FROM emp e WHERE e.pid=a.doctor_id) AS gelar,
									(SELECT e.ir_code FROM emp e WHERE e.pid=a.doctor_id) AS gelar2,
									(SELECT c.name_real FROM person c WHERE c.pid=a.doctor_id) AS nama_dokter 
									,a.is_inpatient
									,referrer_dr,referrer_internal_dr,referrer_name,doctor_id
									, (SELECT f.hcid FROM hotel_class f,hotel_room g,hotel_bed h WHERE f.hcid=g.hcid AND g.hrid=h.hrid AND h.hbid=a.current_bed_nr) as hcid
				FROM regpatient a,person b 
				WHERE a.regpid=$regpid AND a.pid=$pid AND a.pid=b.pid";
		$rs = $base->dbquery($sql);
		$hcid = $rs->fields['hcid'];
		$is_inpatient = $rs->fields['is_inpatient'];
		if($rs->fields['referrer_dr']=='Dokter BRAWIJAYA')
		{
			$name_dokter = $this->_get_doctor_name($base,$rs->fields['referrer_internal_dr'])."(Sariasih)";
		}
		elseif($rs->fields['referrer_dr']=='Dari Luar')
		{
			$name_dokter = $rs->fields['referrer_name']."(Dari Luar)"; 
		}
		elseif($rs->fields['doctor_id']!='')
		{
			$name_dokter = $this->_get_doctor_name($base,$rs->fields['doctor_id']); 
			$ruang = $this->_get_dept_name($base,$rs->fields['current_dept_nr']); 
		}
		else
		{
			$name_dokter = $rs->fields['referrer_dr'];
			$ruang = "";
		}
		//assign info
		$tpl->assign(array(
					'TITLE'			=>	$base->getLang('Rehab Medik'),
					'Diagnosa Awal'	=>	$base->getLang('Diagnosa Awal'),
					'DOKTERP'		=>	$base->getLang('Dokter Perujuk'),
					'Tindakan_Rehab_Medik'=>$base->getLang('TIndakan Rehab Medik'),
					'KODE_RADIO'	=>	$base->getLang('No Order'),
					'NM_RADIO'		=>	$base->getLang('Tgl Order'),
					'DIAGNOSA'		=>	$base->getLang('Lihat Hasil Pemeriksaan'),					
					'VNO_RM'		=>	$this->get_medical_record_id($rs->fields['pid']),
					'NOREG'			=>	$this->get_admit_id($rs->fields['regpid']),
					'NAME_REAL'		=>	(@intval($pid)==0)?$rs->fields['nama_bebas']:$rs->fields['name_real'],
					'NAME_FAMILY'	=>	(@intval($pid)==0)?'':$rs->fields['name_marga'],
					'NAME_DOKTER'	=>	$name_dokter,
					'VREGPID'		=>	$rs->fields['regpid'],
					'TUTUP'			=>	$base->getLang('Tutup'),
					'SAVE'			=>	$base->getLang('Submit'),
					'VPID'			=>	$rs->fields['pid'],
					'TIPE_RAWAT'	=>  $rs->fields['is_inpatient']=='f' ? $base->getLang('Rawat Jalan'):$base->getLang('Rawat Inap'),
					'REGPID'		=>	$regpid,
					'PID'			=>	$pid,
					'Tidak Ada Tindakan'	=>	$base->getLang('Tidak Ada Tindakan'),
					'Apakah Anda Yakin?'=>$base->getLang('Apakah Anda Yakin'),
					'hemodialisa_tindakan_list' => 't',
					));
		
		$this->_fill_static_tindakan($base,$tpl);
		            
		$sql = "
				SELECT a.ptid, a.regpid, a.ptiid, a.tgl_tindakan, b.tdkname, c.tarif_tdk as tarif
					   , c.cost_dr, d.class_name
                       , x.bill_id, x.is_confirmed 
					   , a.paket_parent_ptid
				FROM hemodialisa_tindakan_list a
					 JOIN poly_tdk_list b ON b.ptiid=a.ptiid
					 JOIN poly_tdk_tarif c ON c.pttid=a.pttid
					 JOIN hotel_class d ON d.hcid=c.hcid
                     LEFT JOIN bill_patient_row x
                        ON (x.bill_id=a.ptid AND x.bphid=3) 
				WHERE a.regpid=$regpid AND status='hemodialisa'
				";
		#echo $sql;		
		$rs = $base->dbquery($sql);

		
		$p = new TeraNavbar($base);
		$rs = $base->dbquery($sql);
		$tpl->assign('PREVNEXT',$l);
		if ($rs->EOF) {
			$tpl->assign(array('row'=>'','HAPUS'=>'','IS_TUB'=>''));			
		} else {
			$tpl->assign(array(
				'HAPUS'		=>	"<input type=\"submit\" value=\"".$base->getLang('Hapus')."\" class=\"buttons\" name=\"Hapus\">",
				'IS_TUB'	=>	" <input type=\"button\" value=\" [ FOC ] \" class=\"buttons\" name=\"FOC\" onClick=\"istub(this.form, $regpid, $pid);\">"
			));
		}
		while (!$rs->EOF)
		{		
			$tindakan_pasien = '<!--&nbsp;<a href="?mod=tindakan_pasien_inap&cmd=hemodialisa_stok&ptiid='.$rs->fields['ptiid'].'&'.MYSID.'" onClick="NewWindow(this.href,\'hemodialisa_stok\',600,700,\'yes\');return false;">-->' .$rs->fields['tdkname'].' '.$vdep.'<!--</a>-->';
			
			// subspecialist    
			if($rs->fields['is_subspecialist'] == 't') { 
				$persen_subspecialist = $base->dbGetOne("SELECT ROUND(data::numeric,2) FROM configs_rs WHERE confname='sub_specialist_prosentase'");
				if(($persen_subspecialist=='') || ($persen_subspecialist<=0)) $persen_subspecialist = 0.25;				
				$rs->fields['tarif'] = round($rs->fields['tarif'] * (1 + $persen_subspecialist),-2); 
				
				$class_subspecialist = 'spesialis';
			} else {
				$rs->fields['tarif'] = $rs->fields['tarif'];	
				$class_subspecialist = '';
			}
			
			// FOC
			if($rs->fields['is_malam']!='t') {
				$jm = ($rs->fields['doctor_share'] / 100) * ($rs->fields['tarif']);
			} else {
				$jm = ($rs->fields['doctor_share_m'] / 100) * ($rs->fields['tarif']);
			}
			
			if($rs->fields['is_tub']=='t') {				
				$jrs = round(@intval($rs->fields['tarif'] - $jm),-2);			
				$jdk = 0;
			} else {							
				$jrs = round(@intval($rs->fields['tarif'] - $jm),-2);			
				$jdk = round(@intval($rs->fields['tarif'] - $jrs),-2);				
			}
			
            if ($rs->fields["is_confirmed"])
            {
                $confm = "Confirmed";
            }
            else
            {
                $confm = "Unconfirmed";
            }
			
			// cek kalo paket, order nya itu tindakan yang keberapa
			if($rs->fields['paket_parent_ptid']!='')
			{
				$counter_paket = $base->dbgetone("SELECT COUNT(ptid) 
												  FROM hemodialisa_tindakan_list 
												  WHERE paket_parent_ptid = ".$rs->fields['paket_parent_ptid']."
														AND regpid <= ".$rs->fields['regpid']);
			}
			else
			{
				$counter_paket = '';
			}
			
			$nama_kelas = ($rs->fields['pttid'] !='')? $base->dbgetOne("select  a.class_name from hotel_class a,poly_tdk_tarif b where a.hcid=b.hcid and b.pttid=".$rs->fields['pttid'].""):"".$base->getLang('Standar')."";
									
			$tpl->assignDynamic('row',array(
				'VDEL'		=> $rs->fields['ptid'],
				'DATE' 		=> $d->dbtstamp2string($rs->fields['tgl_tindakan']),
				'TIME'   	=> $rs->userTimeStamp($rs->fields['tgl_tindakan'],'H:i'),
				'ACT'		=> $tindakan_pasien.(($counter_paket=='') ? '' : '<br/>('.$base->getLang('Tindakan ke ').' : '.$counter_paket.')'),
				'VT'		=> $this->format_money($base,$rs->fields['tarif']),
				'JDK'		=> $this->format_money($base,$jdk),
				'JRS'		=> $this->format_money($base,$jrs),
				'VDOKTER'	=> ($rs->fields['nama_dokter']=='')?'-':$rs->fields['nama_dokter'],
				'DOK_K'		=> ($rs->fields['dokter_id_k'] == '')?'-':$rs->fields['dokter_id_k'],
				'VKELAS'	=> $nama_kelas,
				'NOTE'		=> '&nbsp;' . $rs->fields['diagnosa'],
				'TUB' 		=> ($rs->fields['is_tub']=='t')?'&nbsp;[ FOC ]':'',	
				'class'		=> $class_subspecialist,	
                
                'STATUS'    => $confm,		
			));
		
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}

		$dok = $base->dbquery("select nama,pid from list_dokter_perawat where is_discharged='f' and is_dead='f'");
		$list_doc = $dok->getMenu2('doc_id',$doc_id,false,false,0,'class=textbox');		
						
		$tpl->assign(array(
			'PIL_DOK'	=> $list_doc,			
		));
		
		$sqt = "SELECT tdkname,ptiid
				FROM poly_tdk_list a,poly_tdk_sub b
				where a.ptsid=b.ptsid and b.did=81
				ORDER BY LOWER(tdkname)
				";
		
		$rt = $base->dbQuery($sqt);
		if($rt->EOF) {
			$tpl->assign('rew','');
		}

		while(!$rt->EOF) 
		{			
			// list kelas
			$sqk = "(SELECT '".$base->getLang('Standar')."' as class_name,-1 as pttid) UNION SELECT a.class_name as class_name,b.pttid as pttid FROM hotel_class a,poly_tdk_tarif b WHERE a.hcid=b.hcid AND b.ptiid=".$rt->fields['ptiid']." AND b.tarif_tdk !='0' order by pttid  ";
			$rk = $base->dbquery($sqk);			
		if (!$rk->EOF){
			/* tutup karena dirasa ga perlu
				if($is_inpatient=='t')
				{
					$hcid = @intval($hcid);
					$sql2 = "SELECT b.pttid as pttid FROM hotel_class a, poly_tdk_tarif b WHERE 	a.hcid=b.hcid AND b.ptiid='$ptiid' AND b.tarif_tdk !='0' AND b.hcid=".$hcid;
							echo ("<pre> $sql2 </pre>");
		
					$pttid = $base->dbGetOne($sql2);
				}*/
				if($pttid == 0) $pttid='-1';
				$kls = $rk->getMenu2('pttid',$pttid,true,false,0,'class=textbox');
			}else{
				$kls  = "<select name=\"pttid\" class=textbox>";
				$kls .= "<option></option><option selected value=''>Standar</option>";
				$kls .= "</select>";
			}
			
			
			if(@intval($hcid)=='0')
			{		
				$sql = "SELECT a.class_name as class_name,b.pttid as pttid FROM hotel_class a,poly_tdk_tarif b WHERE a.hcid=b.hcid AND b.ptiid='{$rt->fields['ptiid']}' AND b.hcid='0' AND b.tarif_tdk !='0' order by pttid  ";
			}
			else
			{
				$sql = "SELECT a.class_name as class_name,b.pttid as pttid FROM hotel_class a,poly_tdk_tarif b WHERE a.hcid=b.hcid AND b.ptiid='{$rt->fields['ptiid']}' AND b.hcid!='0' AND b.tarif_tdk !='0' order by pttid  ";
			}
			$rs2 = $base->dbquery($sql);						
			
			if (!$rs2->EOF)
			{
				if($is_inpatient=='t')
				{
					$rs->fields['hcid'] = @intval($hcid);
					$pttid = $base->dbGetOne("SELECT b.pttid as pttid FROM hotel_class a,poly_tdk_tarif b 
											WHERE a.hcid=b.hcid AND b.ptiid='".$rt->fields['ptiid']."' AND b.tarif_tdk !='0' 
												AND b.hcid=".$rs->fields['hcid']."
										");
				}
				else
				{
					$rs->fields['hcid'] = @intval($hcid);
					$pttid = $base->dbGetOne("	SELECT 	b.pttid as pttid FROM hotel_class a,poly_tdk_tarif b 
											WHERE 	a.hcid=b.hcid AND b.ptiid='".$rt->fields['ptiid']."' AND b.tarif_tdk !='0' 
													AND b.hcid=".$rs->fields['hcid']."
										");
				
				}
				if($pttid == 0) $pttid='-1';
				$kls = $rs2->getMenu2('pttid['.$rt->fields['ptiid'].']',$pttid,true,false,0,'class=textbox');
			}
			else
			{
				$kls  = "<select name=\"pttid\" class=\"textbox\" disabled>";
				$kls .= "<option></option><option selected value=''>".$base->getLang('Belum Ada Tarif')."</option>";
				$kls .= "</select>";
			}
			
			$tpl->assignDynamic('rew',array(
				'ID'		=>	$rt->fields['ptiid'],
				'VNAME'		=>	$rt->fields['tdkname'],
				'VCLASS' 	=> 	$kls
				));
				
			$tpl->parseConcatDynamic('rew');
			$rt->moveNext();
		}
		
		$this->tpl = $tpl;
	}/*}}}*/
    
    function _fill_static_tindakan($base,&$tpl)/*{{{*/
	{
		$cury = date('Y',time());
		$sy = $cury-1;
		$ey = $cury+1;
		
		$tpl->assign(array(
			'FROM'			=> $this->get_var('from'), //
			'NO_REG'  		=> $base->getLang('No Registrasi'), //
			'NAME_PATIENT'  => $base->getLang('Nama Pasien'), //
			'NO_RM'  		=> $base->getLang('No. Rekam Medis'), //
			'TANGGAL'  		=> $base->getLang('Tanggal'), //
			'CLASS'  		=> $base->getLang('Kelas'), //
			'WAKTU'  		=> $base->getLang('jam'), //
			'TINDAKAN'  	=> $base->getLang('Tindakan'), //
			'CATATAN'  		=> $base->getLang('Catatan'), //
			'DEPT'			=> $base->getLang('Departemen'),
			'SPLC'			=> $base->getLang('Subspecialist'), //			
			'Tarif'			=> $base->getLang('Tarif'), //
			'Jasa_Medik'	=> $base->getLang('Jasa Medik'), //
			'Dokter'		=> $base->getLang('Dokter'), //
			'Rumah_Sakit'	=> $base->getLang('Rumah Sakit'), //
			'Dokter_/_Perawat'	=> $base->getLang('Dokter')." / ".$base->getLang('Perawat')."", //
			'Dokter_Konsulen'	=> $base->getLang('Dokter Konsulen'), //	
			'Tanggal'			=> $base->getLang('Tanggal'), //
			'DATENOW'  			=> dateparse::get_combo_option_date(date('d',time())),
			'MONTHNOW'  		=> dateparse::get_combo_option_month(date('m',time())),
			'YEARNOW'  			=> dateparse::get_combo_option_year($cury,$sy,$ey),
			'TIMENOW'  			=> date('H:i',time()),
			'Kelas'				=> $base->getLang('Kelas'),
			'SID'				=> MYSID,
            'Nama'          =>  $base->getLang('Nama Pasien'),
            'Dr.P.Jawab'  =>  $base->getLang('Dokter'),
            'Dr.Konsul'   =>  $base->getLang('Perawat'),
            'Tindakan'  => $base->getLang('Tindakan'),
            'Unit/Ruang' => $base->getLang('Departemen'),
            'Penjamin' => $base->getLang('Penjamin'),
            'Catatan' => $base->getLang('Catatan'),
            'Tampil' => $base->getLang('Tampil'),
            'LAPORAN_KUNJUNGAN_PASIEN_HEMODIALISA' => $base->getLang('Lap. Kunjungan pasien hemodialisa'),
            'PERIODA' => $base->getLang('Periode'),
            'DIURUT_BERDASARKAN' => $base->getLang('Di urut berdasarkan'),
			'FUNGSI' => $base->getLang('Fungsi'),
			'tambah' => $base->getLang('Tambah Obat/Alkes'),
			'Tutup' => $base->getLang('Tutup'),
			'kembali'=> $base->getLang('Kembali'),
			'pilih' => $base->getLang('Pilih Obat/Alkes'),
			'NO'	=> $base->getLang('No'),
			'NAMA'	=> $base->getLang('Nama Obat/Alkes'),
			'QTY'	=> $base->getLang('Qty'),
			'SATUAN'	=> $base->getLang('Satuan'),			
			'no.registrasi'	=> $base->getLang('No. Registrasi'),
			'no.rm'	=> $base->getLang('No. RM'),
			'nama.pasien'	=> $base->getLang('Nama Pasien'),
			'tipe.kunjungan'	=> $base->getLang('Tipe Kunjungan'),
			'nomor mesin'	=> $base->getLang('Nomor Mesin'),
			'Penggunaan Obat/Alkes' => $base->getLang('Penggunaan Obat/Alkes'),
			'Penggunaan Mesin' => $base->getLang('Penggunaan Mesin'),
			'obat' => $base->getLang('Nama Obat'),
			'qty' => $base->getLang('qty'),
			'mesin' => $base->getLang('Nomor Mesin'),
			'tgl' => $base->getLang('Tanggal'),
			'jam' => $base->getLang('Mulai Jam'),
		));
	}/*}}}*/
	
	function sub_hemodialisa_finish($base) /*{{{*/
	{
		$tpl = $base->_get_tpl('patient_hemodialisa_finish_auth.html');
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$jmid = $this->get_var('jmid');
		$msg = $this->get_var('msg');
		
		$sql = "SELECT current_dept_nr FROM regpatient WHERE regpid='".$regpid."'";
		$did = $base->dbGetOne($sql);
		
		if($did==81)
		{
			$combo_reason = '
						<select class="textbox" name="reg_status" onChange="return select_ubah();">
							<option value="normal">'.$base->getlang('Anjuran Dokter (blh Pulang)').'</option>
							<option value="inpatient">'.$base->getlang('Masuk ke Rawat Inap').'</option>
							<option value="rujuk">'.$base->getlang('Dirujuk').'</option>
							<option value="dead">'.$base->getlang('Meninggal').'</option>
							<option value="refusal">Refusal</option>
							<option value="referral">Referral</option>
						</select>';
			$disp_reason = '';
		}
		else
		{
			$combo_reason = '';
			$disp_reason = 'none';
		}
		
		$tpl->assign(array(
			'ALERTMSG'	=> $msg,
			'ERRMSG'		=> '',
			'TITLE'			=> $base->getLang('Autorisasi'),
			'ENTER'			=> $base->getLang('Password'),
			'REASON'		=> $base->getLang('Alasan Keluar'),
			'VREASON'		=> $combo_reason,
			'LOGIN'			=> $base->getLang('&nbsp;OK&nbsp;'),
			'CLOSE'			=> $base->getLang('Batal'),
			'VACT_REF'	=> 'rehab_medik',
			'JMID'			=> $jmid,
			'PID'				=> $pid,
			'REGPID'		=> $regpid,
			'DISP_REA'	=> $disp_reason,
		));
		$this->tpl = $tpl;
	} /*}}}*/
	
	function sub_act_finish($base) /*{{{*/
	{
		#$base->db->debug = true;
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$jmid = $this->get_var('jmid');
		$pass = $this->get_var('pass');
		
		$sql = "SELECT login_pass FROM web_users WHERE pid='".$_SESSION['userdata']->pid."'";
		$db_pass = $base->dbGetOne($sql);
		if(md5($pass) != $db_pass)
		{
			die("<script language='javascript'>window.location.replace('?mod=hemodialisa_nomenu&cmd=hemodialisa_finish&pid=".$pid."&regpid=".$regpid."&jmid=".$jmid."&msg=Please Enter The Correct Password');</script>");
		}
		
		if($jmid == 0) // keluarkan pasien poly rehab medik
		{
			$sqlu = "UPDATE regpatient
                                 SET
                                        is_discharged='t',
                                        discharge_date=NOW(),
                                        modify_id = '{$_SESSION['userdata']->pid}',
                                        discharge_by = '{$_SESSION['userdata']->pid}',
                                        is_in_dept = 'f',
                                        reg_status = '{$this->P['reg_status']}'
                                 WHERE
                                        regpid='".$regpid."'";
		}
		else // order tindakan selain dari poly rehab medik
		{
			$sqlu = "UPDATE jangmed_order SET is_finished='t' WHERE jmid='".$jmid."'";
		}
		$base->db->beginTrans();
		
		$ok = $base->dbQuery($sqlu);
		
		if($base->db->debug)
		{
			$base->db->rollBackTrans();
			die('END OF DEBUG');
		}
		
		if($ok)
			$base->db->commitTrans();
		else
			$base->db->rollBackTrans();
		
		die("<script language='javascript'>window.opener.location.reload();window.close();</script>");
	} /*}}}*/
    
    /*
     * add by icep 090412
     * fungsi untuk otorisasi penghapusan order hemodialisa
    **/
    function sub_hemodialisa_delete($base) /*{{{*/
	{
		$tpl = $base->_get_tpl('patient_hemodialisa_delete_auth.html');
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$jmid = $this->get_var('jmid');
		$msg = $this->get_var('msg');
		
		$sql = "SELECT current_dept_nr FROM regpatient WHERE regpid='".$regpid."'";
		$did = $base->dbGetOne($sql);
		
		if($did==81)
		{
			$combo_reason = '
						<select class="textbox" name="reg_status" onChange="return select_ubah();">
							<option value="normal">'.$base->getlang('Anjuran Dokter (blh Pulang)').'</option>
							<option value="inpatient">'.$base->getlang('Masuk ke Rawat Inap').'</option>
							<option value="rujuk">'.$base->getlang('Dirujuk').'</option>
							<option value="dead">'.$base->getlang('Meninggal').'</option>
							<option value="refusal">Refusal</option>
							<option value="referral">Referral</option>
						</select>';
			$disp_reason = '';
		}
		else
		{
			$combo_reason = '';
			$disp_reason = 'none';
		}
		
		$tpl->assign(array(
			'ALERTMSG'	=> $msg,
			'ERRMSG'		=> '',
			'TITLE'			=> $base->getLang('Autorisasi'),
			'ENTER'			=> $base->getLang('Password'),
			'REASON'		=> $base->getLang('Alasan Keluar'),
			'VREASON'		=> $combo_reason,
			'LOGIN'			=> $base->getLang('&nbsp;OK&nbsp;'),
			'CLOSE'			=> $base->getLang('Batal'),
			'VACT_REF'	=> 'rehab_medik',
			'JMID'			=> $jmid,
			'PID'				=> $pid,
			'REGPID'		=> $regpid,
			'DISP_REA'	=> $disp_reason,
		));
		$this->tpl = $tpl;
	} /*}}}*/
    
    /*
     * add by icep 090412
     * fungsi untuk otorisasi penghapusan order hemodialisa
    **/
    function sub_hemodialisa_act_delete($base) /*{{{*/
	{
		#$base->db->debug = true;
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$jmid = $this->get_var('jmid');
		$pass = $this->get_var('pass');
		
		$sql = "SELECT login_pass FROM web_users WHERE pid='".$_SESSION['userdata']->pid."'";
		$db_pass = $base->dbGetOne($sql);
		if(md5($pass) != $db_pass)
		{
			die("<script language='javascript'>window.location.replace('?mod=hemodialisa_nomenu&cmd=hemodialisa_delete&pid=".$pid."&regpid=".$regpid."&jmid=".$jmid."&msg=Please Enter The Correct Password');</script>");
		}
		
		if($jmid == 0) // keluarkan pasien poly rehab medik
		{
			$sqlu = "UPDATE regpatient
                                 SET
                                        is_discharged='t',
                                        discharge_date=NOW(),
                                        modify_id = '{$_SESSION['userdata']->pid}',
                                        discharge_by = '{$_SESSION['userdata']->pid}',
                                        is_in_dept = 'f',
                                        reg_status = '{$this->P['reg_status']}'
                                 WHERE
                                        regpid='".$regpid."'";
		}
		else
		{
			$sqlu1 = "DELETE FROM hemodialisa_tindakan_list WHERE jmid='".$jmid."'";
            $ok = $base->dbQuery($sqlu1);
            if($ok){
                //die('ngeus ka delet');
                $base->db->commitTrans();
                $sqlu2 = "DELETE FROM jangmed_order WHERE jmid='".$jmid."'";
            }
			else
    			$base->db->rollBackTrans();
		}
		$base->db->beginTrans();
		
		$ok = $base->dbQuery($sqlu2);
		
		if($base->db->debug)
		{
			$base->db->rollBackTrans();
			die('END OF DEBUG');
		}
		
		if($ok)
			$base->db->commitTrans();
		else
			$base->db->rollBackTrans();
		
		die("<script language='javascript'>window.opener.location.reload();window.close();</script>");
	} /*}}}*/
	
	function sub_hemodialisa_obat_alkes($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('hemodialisa_obat_alkes.html');
		$regpid = $this->get_var('regpid');		
		$ptid = $this->get_var('ptid');
		$pid = $this->get_var('pid');
		$kode_gk = $this->get_var('kode_gk');
		$this->_fill_static_tindakan($base,$tpl);
		
		$sql_cb = "select otoritas_d,kode_otoritas_d from mst_otoritas_d where lower(otoritas_d) like '%hemodialisa%'";
		$rs_cb = $base->dbquery($sql_cb);
					
		$cmbgudang = $rs_cb->getmenu2('kode_gk',$kode_gk,false,false,0,'class="textbox" id="kode_gk" onchange="window.location.replace(\'?mod=hemodialisa_nomenu&cmd=hemodialisa_obat_alkes&kode_gk=\'+document.getElementById(\'kode_gk\').value+\'&pid='.$pid.'&regpid='.$regpid.'&ptid='.$ptid.'\');"');	
		
		$tpl->assign(array(
			'VNO'	=> '',
			'VNAMA'	=> '',
			'VQTY'	=> '',
			'VSATUAN'	=> '',
			'VFUNGSI' => '',
			'GUDANG'	=> $base->getLang('Gudang'),
			'CMBGUDANG'	=> $cmbgudang,
			'Kode'		=> $base->getLang('Kode BRG'),
			'submit'	=> 	$base->getLang('Submit'),
			'VPTID'		=>	$ptid,
			'VREGPID'	=>	$regpid,
			'VPID'		=>	$pid,//$_SESSION['userdata']->pid,
			'VKODEGK'	=>	$kode_gk,
			'TITLE'		=> $base->getLang('List Obat/Alkes Hemodialisa'),
		));
		
		$sql = "SELECT a.regpid,a.parent_regpid,a.pid,b.name_real,b.name_marga,a.nama_bebas,
						(SELECT e.short_id FROM emp e WHERE e.pid=a.doctor_id) AS gelar,
						(SELECT e.ir_code FROM emp e WHERE e.pid=a.doctor_id) AS gelar2,
						(SELECT c.name_real FROM person c WHERE c.pid=a.doctor_id) AS nama_dokter 
						,a.is_inpatient
						,referrer_dr,referrer_internal_dr,referrer_name,doctor_id
						, (SELECT f.hcid FROM hotel_class f,hotel_room g,hotel_bed h WHERE f.hcid=g.hcid AND g.hrid=h.hrid AND h.hbid=a.current_bed_nr) as hcid
				FROM regpatient a,person b 
				WHERE a.regpid=$regpid AND a.pid=$pid AND a.pid=b.pid";
				
		$rs = $base->dbquery($sql);
		
		if(!$rs->EOF)
		{

			$bgcolor="#EEEEEE";
			$vnama_pasien = (@intval($rs->fields['pid'])==0) ? $rs->fields['nama_bebas'] : $rs->fields['name_real'].' '.$rs->fields['name_marga'];
			$url = "?mod=patient_select&pid=".$rs->fields['pid']."&regpid=".$rs->fields['regpid']."&cmd=view_detail&".MYSID;
			//$vnama_pasien = "<a href=\"{$url}\">{$vnama_pasien}</a>";
			$vnama_pasien = $vnama_pasien;
				
			$tpl->assign(array(
				'vnoreg'	=> $this->get_admit_id($rs->fields['regpid']),
				'vnorm'		=> $this->get_medical_record_id($rs->fields['pid']),
				'vnamapasien'	=> $vnama_pasien,
				'vtipe'			=> ($rs->fields['is_inpatient']=='t')?$base->getlang('Rawat Inap'):$base->getlang('Rawat Jalan'),			
			));
		}
		
		$this->tpl = $tpl;
			
	}/*}}}*/
	
	function sub_simpan_items($base)/*{{{*/
	{
		//$base->db->debug = true;
		$ptid = $this->get_var('ptid');
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		
		$kode_gk= $this->get_var('kode_gk');
		$kode= $this->get_var('kode');
		$nama= $this->get_var('nama');
		$jumlah= $this->get_var('jumlah');
		$satuan= $this->get_var('satuan');
		
		$kode_gk = $this->get_var('kode_gk');
		
		foreach($kode as $k => $v)
		{		
			if($jumlah[$k] < 1)
			{
				$base->db->rollbackTrans();
				die("<script>alert('Jumlah Barang ".$nama[$k]." tidak boleh kosong');window.location.replace('?mod=hemodialisa_nomenu&cmd=hemodialisa_obat_alkes&pid=".$pid."&regpid=".$regpid."&ptid=".$ptid."');</script>");
			}
		}
		/*echo '<pre>';
		print_r($kode);
		print_r($nama);
		print_r($jumlah);
		print_r($satuan);
		echo '<pre>'; */
		
		$base->db->beginTrans();
				
		$sql = "SELECT * FROM hemodialisa_obat WHERE 2=1";
		$rs = $base->dbquery($sql);		
		
		foreach($kode as $k => $v)
		{		
			$record = array();
			$record['ptid'] = $ptid;
			$record['pid'] = $pid;
			$record['regpid'] = $regpid;			
			$record['kode_brg'] = $v;
			$record['qty'] = $jumlah[$k];
			$record['kode_satuan'] = $satuan[$k];
			$record['kode_gk'] = $kode_gk;
			
			$sqli = $base->db->getInsertSQL($rs,$record);
			$ok = $base->dbquery($sqli);
		
			if(!$ok)
			{
				$base->db->rollbackTrans();
				die("<script>window.location.replace('?mod=hemodialisa_nomenu&cmd=hemodialisa_obat_alkes&pid=".$pid."&regpid=".$regpid."&ptid=".$ptid."');</script>");
			}
		}
					
		if($base->db->debug == true)
		{
			$base->db->rollbackTrans();
			die('DEBUG');
		}
		
		if($ok)
		{
			$base->db->commitTrans();
			die("<script>window.location.replace('?mod=hemodialisa_nomenu&cmd=hemodialisa_obat_alkes&pid=".$pid."&regpid=".$regpid."&ptid=".$ptid."');</script>");
		}
	}/*}}}*/
	
	function sub_del_obat($base)/*{{{*/
	{
		$ptid = $this->get_var('ptid');
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$hoid = $this->get_var('hoid');
		
		$sql = "DELETE FROM hemodialisa_obat WHERE hoid = ".$hoid;
		$rs = $base->dbQuery($sql);
		
		die("<script>window.location.replace('?mod=hemodialisa_nomenu&cmd=hemodialisa_obat_alkes&pid=".$pid."&regpid=".$regpid."&ptid=".$ptid."');</script>");
		
	}/*}}}*/
	
	function sub_loadObat($base)/*{{{*/
	{
		$ptid = $this->get_var('ptid');
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		
		$sql = "SELECT b.hoid,b.kode_brg,b.qty,c.nama_brg,c.kode_satuan 
				FROM hemodialisa_obat b 
					JOIN mst_barang c ON (b.kode_brg=c.kode_brg)
				WHERE b.ptid=$ptid";
				
		$rs = $base->dbQuery($sql);
		
		if(!$rs->EOF)
		{
			$html = '<div class="listing">';
			$html .= '<table width="100%" id="mainTable">
			  	<thead> 
			    	<tr>
					<th width="5" align="center" >NO</th>
				    <th width="75" align="center" >'.$base->getLang('Nama Obat').'</th>
				    <th width="10" align="center">'.$base->getLang('Qty').'</th>
				    <th width="10" align="center">'.$base->getLang('Satuan').'</th>
				    <th width="10" align="center">'.$base->getLang('Fungsi').'</th>
			    	</tr>
				</thead><tbody>';		
		}

		$i = 1;
		while(!$rs->EOF)
		{
			$html .= '<tr>';
			$html .= '<td align="center">'.$i.'</td>';
	    	$html .= '<td align="center">'.$rs->fields['nama_brg'].'</td>';
		    $html .= '<td>'.$rs->fields['qty'].'</td>';
		    $html .= '<td align="left">'.$rs->fields['kode_satuan'].'</td>';
		    $html .= '<td align="left"><img src="images/icons/close.png" name="del" id="del" onclick="window.location.replace(\'?mod=hemodialisa_nomenu&cmd=del_obat&ptid='.$ptid.'&hoid='.$rs->fields['hoid'].'&regpid='.$regpid.'&pid='.$pid.'\');"/></td>';
		    $html .= '</tr>';
		    $rs->moveNext();
		    $i++;
		}
		
		if(!$rs->EOF)
		{
			$html .= '</tbody></table></div>';
		}
		echo $html;
		die;
	}/*}}}*/
	
	function sub_popup_select_item($base)
	{
		// $base->db->debug=true;
        $tpl = $base->_get_tpl('select_resep_hemo.html');
        $tpl->defineDynamicBlock(array('row'));
        $kode_gk = $this->get_var('kode_gk');
        $keyw = strtoupper($this->get_var('keyw',''));
		
        $nama_obat = $this->get_var('nama_obat','');
        $tpl->assign(array(
        'VNAMA_OBAT' => $nama_obat,
        'KODE_GK' => $kode_gk,
        'KEYW' => $keyw,
        ));	
       //$keyw=($nama_obat=='')?$keyw:$nama_obat;
		
		if ($this->get_var('iscari')=='t')
		{
			$addsql = "  AND (lower(cc.nama_brg) LIKE '%".strtolower($nama_obat)."%')";
		}
		else
		{$addsql = "  AND (UPPER(trim(aa.kode_brg)) LIKE '%".$keyw."%' OR UPPER(cc.nama_brg) LIKE '%".$keyw."%')";}
			
		//}

		if($kode_gk=='') 
			die('PILIH GUDANG TERLEBIH DAHULU');
					
        $sql = "SELECT aa.kode_brg,
					   cc.nama_brg,
					   cc.kode_satuan,
					   dd.stok_min,
					   SUM(aa.vol * bb.isikecil) AS stok,
					   SUM(CASE WHEN date (aa.reff_date) <= date (now()) THEN (aa.vol * bb.isikecil)
				  		   ELSE 0
						   END) AS volume_expired,
					   SUM(CASE WHEN date (aa.reff_date) <= date (now()) THEN 0
				  		   ELSE (aa.vol * bb.isikecil)
						   END) AS volume_sisa,
						ff.golongan
				FROM gl_transdetail aa LEFT JOIN mst_setup_minimal dd ON (aa.kode_brg = dd.kode_brg AND aa.kode_gk = dd.kode_gk),
					 barang_satuan bb,
					 mst_barang cc,
					 mst_kel_brg ee,
					 mst_golongan ff
				WHERE 1 = 1 
						$addsql AND			  
					  aa.kode_brg = bb.kode_brg AND
					  aa.kode_satuan = bb.kode_satuan AND
					  aa.kode_brg = cc.kode_brg AND
					  ee.kel_brg = cc.kel_brg AND
					  ee.coa_inv = aa.coaid AND
					  cc.kode_golbrg = ff.kode_golongan AND
					  aa.kode_gk = ".$kode_gk."  AND
					  aa.kode_brg IS NOT NULL AND
					  aa.kode_gk IS NOT NULL AND
					  aa.vol IS NOT NULL AND
					  aa.reff_date IS NOT NULL AND
					  aa.kode_satuan IS NOT NULL AND
					  aa.gttid IS NOT NULL AND
					  ((ff.is_log is Null) or (ff.is_log = 'f')) 
				GROUP BY aa.kode_brg,
						 cc.nama_brg,
						 dd.stok_min,
						 cc.kode_satuan,
						 ff.golongan";
		
		//echo '<pre>'.$sql.'</pre>';
		
		$p  = new TeraNavbar($base);
        $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
        $l  = "";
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
        {
            $tpl->assign('PREVNEXT','');
        }

        if ($rs->EOF)
        {
            $tpl->assign('row','<tr><td colspan="6" align="center">'.$base->getLang('Data Tidak Ditemukan').'</td></tr>');
        }
        $tglnow = $this->get_var('tanggal',date('d-m-Y'));
        $i = 1;
        while (!$rs->EOF)
        {
            //---
            $sql_sat = "SELECT b.kode_satuan,b.satuan 
            FROM barang_satuan a,mst_satuan b 
            WHERE a.kode_satuan=b.kode_satuan 
            AND a.kode_brg='{$rs->fields['kode_brg']}'
            ORDER BY a.isikecil";
            $rs_sat = $base->dbquery($sql_sat);
            $sats = '';
            while (!$rs_sat->EOF)
            {
                $sats .= ",'{$rs_sat->fields['kode_satuan']}','{$rs_sat->fields['satuan']}'";
                $rs_sat->moveNext();
            }
            //---

			$nm_brg = $rs->fields['nama_brg'];
            $allsat = $rs->fields['allsatuan'];
            $psat = ",'".str_replace(" ","','",trim($allsat))."'";
            if ($psat == ",''")
            {
                $psat = ",'{$rs->fields['kode_satuan']}'";
                $allsat = $rs->fields['kode_satuan'];
            }
						
            //$jmlb = @floatval($rs->fields['jml']);
            $jmlb = $stok = $base->dbGetOne("select get_item_qty('".rtrim($rs->fields['kode_brg'])."',$kode_gk,'".rtrim($rs->fields['kode_satuan'])."','".$tglnow."') as qty");
            if ($jmlb == '') $jmlb = 0;        
            if(($rs->RecordCount()==1)&&($this->get_var('auto')=='t'))
            {
                $script="<script language=\"JavaScript\">";
                $script.="window.opener.list_cbsatuan('{$rs->fields['kode_brg']}' {$sats},'".htmlentities($nm_brg)."'" . ",$jmlb,'{$rs->fields['kode_brg']}');window.opener.showNama('".htmlentities($nm_brg)."');";
                $script.="window.close();";
                $script.="</script>";
                die($script);
            }
            //end
            $tpl->AssignDynamic('row', array(
            'VKODE' => $rs->fields['kode_brg'],
            'VKODEASLI' => $rs->fields['kode_brg'],
            'VKODES'=> "'{$rs->fields['kode_brg']}' {$sats},'".htmlentities($nm_brg)."'" . ",$jmlb,'{$rs->fields['kode_brg']}'",
            'VITEM2' =>str_replace('"',' ',$nm_brg),
            'VITEM' =>$nm_brg,
            'VSAT'  => $allsat,
            'VJUM'  => $jmlb,
           	'no'	=> $i,
            ));
            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
            $i++;
		}
		
        $tpl->assign(array(
	        'Nama_Obat'	=> $base->getLang('Nama Obat'),
	        'Cari'	    => $base->getLang('Cari'),
	        'Kode_Item'	=> $base->getLang('Kode Item'),
	        'Nama_Item'	=> $base->getLang('Nama Item'),
	        'Satuan'	=> $base->getLang('Satuan'),
	        'Jumlah'	=> $base->getLang('Jumlah'),
	        'Tutup'		=> $base->getLang('tutup'),
        	'SID'	=> MYSID,
        ));	
        $this->tpl = $tpl;
	}/*}}}*/
	
	function sub_hemodialisa_catper($base)/*{{{*/
	{
		$dp = new dateparse;
		
		$btnprint = $this->get_var('btnprint');
		
		if($btnprint=="Print")
			$tpl = $base->_get_tpl('catatan_kep_hemodialisa_print.html');
		else
			$tpl = $base->_get_tpl('catatan_kep_hemodialisa.html');
						
		$jmid = $this->get_var('jmid');
		$regpid = $this->get_var('regpid');		
		$ptid = $this->get_var('ptid');
		$pid = $this->get_var('pid');
		
        $tpl->defineDynamicBlock('row');
        $tpl->defineDynamicBlock('riw');
        $tpl->defineDynamicBlock('raw');
        $tpl->defineDynamicBlock('rew');
		
		$sqlid = "SELECT *,date_part('year',age(now(), date_birth))||' thn '||date_part('month',age(now(), date_birth))||' bln '||date_part('year',age(now(), date_birth))||' hr ' as umur 
				  FROM person WHERE pid = ".$pid;
		$rsid = $base->dbquery($sqlid);
				
		$sql = "SELECT a.*, date_part('hour',a.tanggal) as jam, date_part('minute',a.tanggal) as menit, date(a.tanggal) as tgl, b.name_real,
					   date_part('year',age(now(), b.date_birth))||' thn '||date_part('month',age(now(),b.date_birth))||' bln '||date_part('year',age(now(),b.date_birth))||' hr ' as umur, c.name_real as nama_perawat
				FROM hemodialisa_catper a LEFT JOIN person c ON a.perawat = c.pid, person b
				WHERE a.pid = b.pid AND
					  a.ptid = $ptid AND 
					  a.pid = $pid AND 
					  a.regpid = $regpid AND
					  a.jmid = $jmid";
				
		$rs = $base->dbquery($sql);
		
		$dokter = $base->dbgetone("SELECT b.name_real FROM hemodialisa_tindakan_list a, person b WHERE a.doctor_id = b.pid AND a.ptid =".$ptid);
				
		$sql_cb = "select nama,pid from list_perawat order by nama";
		$rs_cb = $base->dbquery($sql_cb);
		
		if($rs->fields['perawat'] == '') $perawat_id = $_SESSION['userdata']->pid;
		else $perawat_id = $rs->fields['perawat'];
		$cmbperawat = $rs_cb->getmenu2('perawat',$perawat_id,true,false,0,'class="textbox"');	
		
		$jam_mulai = explode(':',$rs->fields['mulai_jam']);
		$jam_selesai = explode(':',$rs->fields['selesai_jam']);
		
		$imgcheck = '<img src="images/icon/boxcheck.png">';
		$imguncheck = '<img src="images/icon/boxuncheck.png">';
		
		$tpl->assign(array(
			  "CATATAN KEPERAWATAN HEMODIALISIS" => $base->getLang('CATATAN KEPERAWATAN HEMODIALISIS'),
			  "NamaPasien" => $base->getLang('Nama Pasien'),
			  "NORM" => $base->getLang('No RM'),
			  "UMUR" => $base->getLang('Umur'),
			  "ALERGI" => $base->getLang('Alergi'),
			  
			  "SUBMIT"	=> $base->getLang('Simpan'),
			  "CANCEL"	=> $base->getLang('Kembali'),
			  
			  "VDRNEPHROLOG" => $dokter,
			  "VNAMAPASIEN" => $rsid->fields['name_real'],
			  "VNORM" => $this->get_medical_record_id($rsid->fields['pid']),
			  "VUMUR" => $rsid->fields['umur'],
			  "MYSID" => MYSID,
			  		
			  "vpid" => $pid,
			  "vjmid" => $jmid, 
			  "vregpid" => $regpid, 
			  "vptid" => $ptid, 
			  "vhcpid" => $rs->fields['hcpid'],
			  "vhbsa6" => $rs->fields['hbsa6'], 
			  "vantihbs" => $rs->fields['antihbs'], 
			  "vantihcp" => $rs->fields['antihcp'], 
			  "vantihiv" => $rs->fields['antihiv'], 
			  
			  "kesadaran1" => ($rs->fields['kesadaran']==1) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  "kesadaran2" => ($rs->fields['kesadaran']==2) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  "kesadaran3" => ($rs->fields['kesadaran']==3) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  "kesadaran4" => ($rs->fields['kesadaran']==4) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''),  
			  "kesadaran5" => ($rs->fields['kesadaran']==5) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  
			  "kulit1" => ($rs->fields['kulit']==1) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  "kulit2" => ($rs->fields['kulit']==2) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  "kulit3" => ($rs->fields['kulit']==3) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  "kulit4" => ($rs->fields['kulit']==4) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''),  
			  "kulit5" => ($rs->fields['kulit']==5) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  
			  "skleramata1" => ($rs->fields['skleramata']==1) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  "skleramata2" => ($rs->fields['skleramata']==2) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  "skleramata3" => ($rs->fields['skleramata']==3) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  
			  "konjuctiva1" => ($rs->fields['konjuctiva']==1) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  "konjuctiva2" => ($rs->fields['konjuctiva']==2) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  "konjuctiva3" => ($rs->fields['konjuctiva']==3) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  
			  "ederma1" => ($rs->fields['ederma']==1) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  "ederma2" => ($rs->fields['ederma']==2) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  "ederma3" => ($rs->fields['ederma']==3) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  "ederma4" => ($rs->fields['ederma']==4) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''),  
			  "ederma5" => ($rs->fields['ederma']==5) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  
			  "kedatangan1" => ($rs->fields['kedatangan']==1) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  "kedatangan2" => ($rs->fields['kedatangan']==2) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  "kedatangan3" => ($rs->fields['kedatangan']==3) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  "kedatangan4" => ($rs->fields['kedatangan']==4) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''),  
			  			  
			  "shs1" => ($rs->fields['shs']==1) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  "shs2" => ($rs->fields['shs']==2) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  "shs3" => ($rs->fields['shs']==3) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  "shs4" => ($rs->fields['shs']==4) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  "shs5" => ($rs->fields['shs']==5) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  "shstxtdisable" => ($rs->fields['shs']==5) ? '' : 'disabled="disabled"', 
			  
			  "vshstxt" => $rs->fields['shstxt'], 
			  "vggk" => $rs->fields['ggk'], 
			  "vpostoperasi" => $rs->fields['postoperasi'], 
			  "vhdlalu" => $rs->fields['hdlalu'], 
			  "vdosisawal" => $rs->fields['dosisawal'], 
			  "vdosislanjut" => $rs->fields['dosislanjut'], 
			  "vprotamin" => $rs->fields['protamin'], 
			  			  
			  "type1" => ($rs->fields['type']==1) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  "type2" => ($rs->fields['type']==2) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  
			  "reuse1" => ($rs->fields['reuse']==1) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  "reuse2" => ($rs->fields['reuse']==2) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  "reuse3" => ($rs->fields['reuse']==3) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  "reuse4" => ($rs->fields['reuse']==4) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''),  
			  "reuse5" => ($rs->fields['reuse']==5) ? (($btnprint=='Print') ? $imgcheck : 'checked') : (($btnprint=='Print') ? $imguncheck : ''), 
			  
			  "vtotalvolum" => $rs->fields['totalvolum'], 
			  "vprimingvolum" => $rs->fields['primingvolum'], 
			  "vsisapriming" => $rs->fields['sisapriming'], 
			  "vpriming" => $rs->fields['priming'], 
			  "vultra" => $rs->fields['ultra'], 
			  "vminum" => $rs->fields['minum'], 
			  "vurine" => $rs->fields['urine'], 
			  "vngt" => $rs->fields['ngt'], 
			  "vcms" => $rs->fields['cms'], 
			  "vinfus" => $rs->fields['infus'], 
			  "vdrain" => $rs->fields['drain'], 
			  "vtranfusi" => $rs->fields['tranfusi'], 
			  "vwash" => $rs->fields['wash'], 
			  "vtotintake" => $rs->fields['totintake'], 
			  "vtotoutput" => $rs->fields['totoutput'], 
			  "vtotbalance" => $rs->fields['totbalance'], 
			  "vbbkering" => $rs->fields['bbkering'], 
			  "vbbhdlalu" => $rs->fields['bbhdlalu'], 
			  "vbbdatang" => $rs->fields['bbdatang'], 
			  "vbbhdpulang" => $rs->fields['bbhdpulang'], 
			  "vdialisis" => $rs->fields['dialisis'], 
			  "vmesin" => $rs->fields['mesin'], 
			  "vtanggal" => ($rs->fields['hcpid']=='') ? date('d-m-Y') : $dp->iddate2isodate($rs->fields['tgl']),
			  "VHH"   => ($btnprint=='Print') ? $rs->fields['jam'] : $dp->get_combo_option_hour(($rs->fields['jam']=='') ? date('HH') : $rs->fields['jam']),
			  "VMM"   => ($btnprint=='Print') ? $rs->fields['menit'] : $dp->get_combo_option_minute(($rs->fields['menit']=='') ? date('ii') : $rs->fields['menit']),
			  "vperawat" => $rs->fields['perawat'],
			  "VPERAWAT" => ($btnprint=='Print') ? $rs->fields['nama_perawat'] : $cmbperawat,
			  "valergi" => $rs->fields['alergi'],
			  
			  "INSTRUKSI DOKTER" => $base->getLang('Instruksi Dokter'),
			  "PARAFDOK" => $base->getLang('Paraf <br> Dokter'),
			  "PARAFNURSE" => $base->getLang('Paraf <br> Perawat'),
			  
			  'Mulai Jam' => $base->getLang('Mulai Jam'),
			  'Selesai Jam' => $base->getLang('Selesai Jam'),
			  'Consertante' => $base->getLang('Consertante'),
			  'Profil UF' => $base->getLang('Profil UF'),
			  'Profil Na' => $base->getLang('Profil Na'),
			  
			  'VMULAIJAM'		=> $jam_mulai[0],
			  'VMULAIMENIT'		=> $jam_mulai[1],
			  'VSELESAIJAM'		=> $jam_selesai[0],
			  'VSELESAIMENIT'	=> $jam_selesai[1],
			  'VCONSENTARTE'	=> $rs->fields['consentarte'],
			  'VPROFILUF'		=> $rs->fields['profiluf'],
			  'VPROFILNA'		=> $rs->fields['profilna'],
			  
			  "JAM" => $base->getLang('Jam'),
			  "TENSI" => $base->getLang('Tensi'),
			  "NADI" => $base->getLang('Nadi'),
			  "SUHU" => $base->getLang('Suhu'),
			  "RESP" => $base->getLang('Resp'),
			  "KET" => $base->getLang('Keterangan'),
			  'Qb' => $base->getLang('Qb'),
			  'UFG' => $base->getLang('UFG'),
			  'UFR' => $base->getLang('UFR'),
			  'UF' => $base->getLang('UF'),
			  'Cum.BV' => $base->getLang('Cum.BV'),
			  'Hep' => $base->getLang('Hep'),
			  
			  'KEISTIMEWAAN PASIEN'  => $base->getLang('KEISTIMEWAAN PASIEN'),
			  'PERENCANAAN HD SELANJUTNYA'  => $base->getLang('PERENCANAAN HD SELANJUTNYA'),
			  'VKEISTIMEWAANPASIEN'		=> $rs->fields['keistimewaan_pasien'],
			  'VPERENCANAANHDSELANJUTNYA'		=> $rs->fields['rencana_hd_selanjutnya'],
		));
		
		$ins_dok = unserialize($rs->fields['instruksi_dokter']);
		
		for ($i = 1; $i <= 7; $i++)
		{
			$tpl->assignDynamic('row',array(
				'VJAM' 		=> $ins_dok[$i]['jam'],
				'VMENIT' 	=> $ins_dok[$i]['menit'],
				'VINSTRUKSIDOKTER' 	=> $ins_dok[$i]['instruksi'],
			));
			$tpl->parseConcatDynamic('row');
		}		
				
		$pre_hd = unserialize($rs->fields['pre_hd']);
		
		for ($i = 1; $i <= 3; $i++)
		{
			$tpl->assignDynamic('riw',array(
				'VJAM' 		=> $pre_hd[$i]['jam'],
				'VMENIT' 	=> $pre_hd[$i]['menit'],
				'VTENSI' 	=> $pre_hd[$i]['tensi'],
				'VNADI' 	=> $pre_hd[$i]['nadi'],
				'VSUHU' 	=> $pre_hd[$i]['suhu'],
				'VRESP' 	=> $pre_hd[$i]['resp'],
				'VKET' 		=> $pre_hd[$i]['ket'],
			));
			$tpl->parseConcatDynamic('riw');
		}	
		
		$on_hd = unserialize($rs->fields['on_hd']);
		
		for ($i = 1; $i <= 20; $i++)
		{
			$tpl->assignDynamic('raw',array(
				'VJAM' 		=> $on_hd[$i]['jam'],
				'VMENIT' 	=> $on_hd[$i]['menit'],
				'VTENSI' 	=> $on_hd[$i]['tensi'],
				'VNADI' 	=> $on_hd[$i]['nadi'],
				'VSUHU' 	=> $on_hd[$i]['suhu'],
				'VRESP' 	=> $on_hd[$i]['resp'],
				'VQB' 		=> $on_hd[$i]['qb'],
				'VUFG' 		=> $on_hd[$i]['ufg'],
				'VUFR' 		=> $on_hd[$i]['ufr'],
				'VUF' 		=> $on_hd[$i]['uf'],
				'VCUMBV' 	=> $on_hd[$i]['cumbv'],
				'VHEP' 		=> $on_hd[$i]['hep'],
				'VKET' 		=> $on_hd[$i]['ket'],
			));
			$tpl->parseConcatDynamic('raw');
		}	
		
		$post_hd = unserialize($rs->fields['post_hd']);
		
		for ($i = 1; $i <= 3; $i++)
		{
			$tpl->assignDynamic('rew',array(
				'VJAM' 		=> $post_hd[$i]['jam'],
				'VMENIT' 	=> $post_hd[$i]['menit'],
				'VTENSI' 	=> $post_hd[$i]['tensi'],
				'VNADI' 	=> $post_hd[$i]['nadi'],
				'VSUHU' 	=> $post_hd[$i]['suhu'],
				'VRESP' 	=> $post_hd[$i]['resp'],
				'VKET' 		=> $post_hd[$i]['ket'],
			));
			$tpl->parseConcatDynamic('rew');
		}	
		
        $tpl->defineDynamicBlock('row');
        $tpl->defineDynamicBlock('riw');
        $tpl->defineDynamicBlock('raw');
        $tpl->defineDynamicBlock('rew');
		$this->tpl = $tpl;			
	}/*}}}*/
	
	function sub_hemodialisa_catper_act($base)/*{{{*/
	{
		//$base->db->debug =true;
		$jmid = $this->get_var('jmid');
		$regpid = $this->get_var('regpid');		
		$ptid = $this->get_var('ptid');
		$pid = $this->get_var('pid');
		$hcpid = $this->get_var('hcpid');
		$btnprint = $this->get_var('btnprint');
		
		$record = $this->P;  //beberapanya udah masuk dari sini, lainnya hanya untuk kondisi khusus
		
		$tgl = explode("-",$this->get_var('tanggal'));
		$jam = $this->get_var('jam','00');
		$menit = $this->get_var('menit','00');
		
		$tanggal = $tgl[2].'-'.$tgl[1].'-'.$tgl[0].' '.$jam.':'.$menit.':00';
		
		$record['tanggal'] = $tanggal;
		
		// INSTRUKSI --------------------------------------------------------
		$jam = $this->get_var('insjam');
		$menit = $this->get_var('insmenit');
		$instruksi_doc = $this->get_var('instruksi_doc');
		
		for($i=1; $i <=7;$i++)
		{
			$instruksi[$i]['jam'] = $jam[$i-1];
			$instruksi[$i]['menit'] = $menit[$i-1];
			$instruksi[$i]['instruksi'] = $instruksi_doc[$i-1];
		}
		
		$record['instruksi_dokter'] = serialize($instruksi);
				
		// PRE --------------------------------------------------------
		$jam = $this->get_var('prejam');
		$menit = $this->get_var('premenit');
		$tensi = $this->get_var('pretensi');
		$nadi = $this->get_var('prenadi');
		$suhu = $this->get_var('presuhu');
		$resp = $this->get_var('preresp');
		$ket = $this->get_var('preket');
		
		for($i=1; $i <=3;$i++)
		{
			$pre_hd[$i]['jam'] = $jam[$i-1];
			$pre_hd[$i]['menit'] = $menit[$i-1];
			$pre_hd[$i]['tensi'] = $tensi[$i-1];
			$pre_hd[$i]['nadi'] = $nadi[$i-1];
			$pre_hd[$i]['suhu'] = $suhu[$i-1];
			$pre_hd[$i]['resp'] = $resp[$i-1];
			$pre_hd[$i]['ket'] = $ket[$i-1];
		}
		
		$record['pre_hd'] = serialize($pre_hd);
		
		// ON -------------------------------------------------------------
		$mulaijam = $this->get_var('mulaijam');
		$mulaimenit = $this->get_var('mulaimenit');		
		
		$record['mulai_jam'] = $mulaijam.':'.$mulaimenit;
				
		$selesaijam = $this->get_var('selesaijam');
		$selesaimenit = $this->get_var('selesaimenit');		
		
		$record['selesai_jam'] = $selesaijam.':'.$selesaimenit;
		
		$record['consentarte'] = $this->get_var('consentarte');
		$record['ptofiluf'] = $this->get_var('profiluf');
		$record['profilna'] = $this->get_var('profilna');
			
		$jam = $this->get_var('onjam');
		$menit = $this->get_var('onmenit');
		$tensi = $this->get_var('ontensi');
		$nadi = $this->get_var('onnadi');
		$suhu = $this->get_var('onsuhu');
		$resp = $this->get_var('onresp');
		$qb = $this->get_var('onqb');
		$ufg = $this->get_var('onufg');
		$ufr = $this->get_var('onufr');
		$uf = $this->get_var('onuf');
		$cumbv = $this->get_var('oncumbv');
		$hep = $this->get_var('onhep');
		$ket = $this->get_var('onket');
		
		for($i=1; $i <=20;$i++)
		{
			$on_hd[$i]['jam'] = $jam[$i-1];
			$on_hd[$i]['menit'] = $menit[$i-1];
			$on_hd[$i]['tensi'] = $tensi[$i-1];
			$on_hd[$i]['nadi'] = $nadi[$i-1];
			$on_hd[$i]['suhu'] = $suhu[$i-1];
			$on_hd[$i]['resp'] = $resp[$i-1];
			$on_hd[$i]['qb'] = $qb[$i-1];
			$on_hd[$i]['ufg'] = $ufg[$i-1];
			$on_hd[$i]['ufr'] = $ufr[$i-1];
			$on_hd[$i]['uf'] = $uf[$i-1];
			$on_hd[$i]['cumbv'] = $cumbv[$i-1];
			$on_hd[$i]['hep'] = $hep[$i-1];
			$on_hd[$i]['ket'] = $ket[$i-1];
		}
		
		$record['on_hd'] = serialize($on_hd);
		
		// POST --------------------------------------------------------------
		$jam = $this->get_var('postjam');
		$menit = $this->get_var('postmenit');
		$tensi = $this->get_var('posttensi');
		$nadi = $this->get_var('postnadi');
		$suhu = $this->get_var('postsuhu');
		$resp = $this->get_var('postresp');
		$ket = $this->get_var('postket');
		
		for($i=1; $i <=3;$i++)
		{
			$post_hd[$i]['jam'] = $jam[$i-1];
			$post_hd[$i]['menit'] = $menit[$i-1];
			$post_hd[$i]['tensi'] = $tensi[$i-1];
			$post_hd[$i]['nadi'] = $nadi[$i-1];
			$post_hd[$i]['suhu'] = $suhu[$i-1];
			$post_hd[$i]['resp'] = $resp[$i-1];
			$post_hd[$i]['ket'] = $ket[$i-1];
		}
		
		$record['post_hd'] = serialize($post_hd);
				
		if($hcpid=='')
		{			
			unset($record['hcpid']);
			$sql = "SELECT * FROM hemodialisa_catper WHERE 2=1";
			$rs = $base->dbquery($sql);		
			$sqli = $base->db->getInsertSQL($rs,$record);
		}
		else
		{			
			$sql = "SELECT * FROM hemodialisa_catper WHERE hcpid = ".$hcpid;
			$rs = $base->dbquery($sql);		
			$sqli = $base->db->getUpdateSQL($rs,$record);
		}
				
		if($sqli!='')
			$ok = $base->dbquery($sqli);
		
		if($btnprint == "Print") 
		{
			die("<script>window.location.replace('?mod=hemodialisa_nomenu&cmd=hemodialisa_catper&jmid=".$jmid."&pid=".$pid."&regpid=".$regpid."&ptid=".$ptid."&btnprint=".$btnprint."');</script>");
		}
		else
		{		
			if($ok)
				$msg = $base->getLang('Catatan Keperawatan Sudah Disimpan');
			elseif($sqli=='')
				$msg = $base->getLang('Catatan Keperawatan tidak ada perubahan');
			else
				$msg = $base->getLang('Catatan Keperawatan GAGAL Disimpan');
				
			die("<script>alert('".$msg."');window.location.replace('?mod=hemodialisa_nomenu&cmd=hemodialisa_catper&jmid=".$jmid."&pid=".$pid."&regpid=".$regpid."&ptid=".$ptid."');</script>");
		}
	}/*}}}*/
		
	function sub_hemodialisa_mesin($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('hemodialisa_mesin.html');
		$jmid = $this->get_var('jmid');
		$regpid = $this->get_var('regpid');		
		$ptid = $this->get_var('ptid');
		$pid = $this->get_var('pid');
		$kode_gk = $this->get_var('kode_gk');
		$this->_fill_static_tindakan($base,$tpl);
		
		$tpl->assign(array(
			'VNO'	=> '',
			'VNAMA'		=> '',
			'VQTY'	=> '',
			'VSATUAN'	=> '',
			'VFUNGSI' => '',
			'submit'	=> 	$base->getLang('Submit'),
			'JMID'		=>	$jmid,
			'VPTID'		=>	$ptid,
			'VREGPID'	=>	$regpid,
			'VPID'		=>	$pid,//$_SESSION['userdata']->pid,
			'VKODEGK'	=>	$kode_gk,
			'TITLE'		=> $base->getLang('Penggunaan Mesin'),
			'tanggal'	=> $base->getLang('Tanggal'),
			'Jam mulai'	=> $base->getLang('Jam Mulai'),
			'Mesin Nomor'	=> $base->getLang('Mesin Nomor'),
			'catatan'	=> $base->getLang('Catatan'),
		));
		
		$sql = "SELECT a.regpid,a.parent_regpid,a.pid,b.name_real,b.name_marga,a.nama_bebas,
						(SELECT e.short_id FROM emp e WHERE e.pid=a.doctor_id) AS gelar,
						(SELECT e.ir_code FROM emp e WHERE e.pid=a.doctor_id) AS gelar2,
						(SELECT c.name_real FROM person c WHERE c.pid=a.doctor_id) AS nama_dokter 
						,a.is_inpatient
						,referrer_dr,referrer_internal_dr,referrer_name,doctor_id
						, (SELECT f.hcid FROM hotel_class f,hotel_room g,hotel_bed h WHERE f.hcid=g.hcid AND g.hrid=h.hrid AND h.hbid=a.current_bed_nr) as hcid
				FROM regpatient a,person b 
				WHERE a.regpid=$regpid AND a.pid=$pid AND a.pid=b.pid";
				
		$rs = $base->dbquery($sql);
		
		if(!$rs->EOF)
		{

			$bgcolor="#EEEEEE";
			$vnama_pasien = (@intval($rs->fields['pid'])==0) ? $rs->fields['nama_bebas'] : $rs->fields['name_real'].' '.$rs->fields['name_marga'];
			$url = "?mod=patient_select&pid=".$rs->fields['pid']."&regpid=".$rs->fields['regpid']."&cmd=view_detail&".MYSID;
			//$vnama_pasien = "<a href=\"{$url}\">{$vnama_pasien}</a>";
			$vnama_pasien = $vnama_pasien;
				
			$tpl->assign(array(
				'vnoreg'	=> $this->get_admit_id($rs->fields['regpid']),
				'vnorm'		=> $this->get_medical_record_id($rs->fields['pid']),
				'vnamapasien'	=> $vnama_pasien,
				'vtipe'			=> ($rs->fields['is_inpatient']=='t')?$base->getlang('Rawat Inap'):$base->getlang('Rawat Jalan'),			
			));
		}		
		$this->tpl = $tpl;			
	}/*}}}*/
	
	function sub_loadMesin($base)/*{{{*/
	{
		//$base->db->debug = true;
		$ptid = $this->get_var('ptid');
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$jmid = $this->get_var('jmid');
		
		$sql = "SELECT b.hmid, b.tgl,b.nomor_mesin,b.mulai_jam,b.selesai_jam,b.notes 
				FROM hemodialisa_mesin b 		
				WHERE b.ptid =$ptid";
		$rs = $base->dbQuery($sql);
		
		$html = '';
		$html .= '<table width="100%" id="mainTable">
			  	<thead> 
			    	<tr>
					<th width="5" align="center" >NO</th>
				    <th width="75" align="center">Nomor Mesin</th>
				    <th width="10" align="center">Tanggal</th>
				    <th width="10" align="center">Jam Mulai</th>
				    <th width="10" align="center">Catatan</th>
				    <th width="10" align="center">fungsi</th>
			    	</tr>
				</thead><tbody>';		


		$i = 1;
		while(!$rs->EOF)
		{
			$html .= '<tr>';
			$html .= '<td align="center">'.$i.'</td>';
	    	$html .= '<td align="center">'.$rs->fields['nomor_mesin'].'</td>';
		    $html .= '<td>'.$rs->fields['tgl'].'</td>';
		    $html .= '<td>'.$rs->fields['mulai_jam'].' s/d '.$rs->fields['selesai_jam'].'</td>';
		    $html .= '<td align="left">'.$rs->fields['notes'].'</td>';
		    $html .= '<td align="left"><img src="images/icons/close.png" name="del" id="del" onclick="window.location.replace(\'?mod=hemodialisa_nomenu&cmd=del_pakai_mesin&jmid='.$jmid.'&ptid='.$ptid.'&hmid='.$rs->fields['hmid'].'&regpid='.$regpid.'&pid='.$pid.'\');"/></td>';
		    $html .= '</tr>';
		    $rs->moveNext();
		    $i++;
		}

		$html .= '</tbody></table>';

		echo $html;
		die;
	}/*}}}*/
	
	function sub_simpan_mesin($base)/*{{{*/
	{
		//$base->db->debug = true;
		$ptid = $this->get_var('ptid');
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$jmid = $this->get_var('jmid');
		
		$cek = $base->dbgetone("select count(ptid) FROM hemodialisa_mesin WHERE ptid = ".$ptid);
				
		if($cek < 1)
		{
			$sql = "SELECT tgl,nomor_mesin,mulai_jam,selesai_jam,notes,regpid,pid ,ptid
					FROM hemodialisa_mesin 
					WHERE 2=1";
			$rs = $base->dbquery($sql);		
			
			$sqli = array();		
			$record = array();
			$record['ptid'] = $ptid;
			$record['pid'] = $pid;
			$record['regpid'] = $regpid;
			$record['tgl'] = $this->get_var('tgl');
			$record['nomor_mesin'] = $this->get_var('nomor_mesin');
			$record['mulai_jam'] = $this->get_var('mulai_jam');
			$record['selesai_jam'] = $this->get_var('selesai_jam');
			$record['notes'] = $this->get_var('notes');
					
			$sqli[] = $base->db->getInsertSQL($rs,$record);
					
			$ret = $base->array_trans_execute($sqli);
		}
		else
		{
			$ret = 'failed';
		}
		//$ret='';
		if ($ret == '')
		{
			echo json_encode(array('status'=>'ok'));			
		}
		else //error
		{
			echo json_encode(array('status'=>'failed'));			
		}
		die;
	}/*}}}*/
	
	function sub_del_pakai_mesin($base)/*{{{*/
	{
		$ptid = $this->get_var('ptid');
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$jmid = $this->get_var('jmid');
		$hmid = $this->get_var('hmid');
		
		$sql = "DELETE FROM hemodialisa_mesin WHERE hmid = ".$hmid;
		$rs = $base->dbQuery($sql);
		
		die("<script>window.location.replace('?mod=hemodialisa_nomenu&cmd=hemodialisa_mesin&jmid=".$jmid."&pid=".$pid."&regpid=".$regpid."&ptid=".$ptid."');</script>");
		
	}/*}}}*/
	
    //revisi pagging by icep
	function sub_paket_hemodialisa($base)/*{{{*/
	{
		#$base->db->debug = true;
		$tpl = $base->_get_tpl('hemodialisa_list_paket.html');
		$tpl ->defineDynamicBlock('row');
		$romid=$this->get_var('romid');
        $show = $this->get_var('show');    
        $regpid = $this->get_var('regpid');   
		//$regpid = $this->get_reg_id($base,$regpid);
		$pid = $this->get_var('pid');
		$nama=$this->get_var('nama');
		$stator=$this->get_var('stator','buka');
        
		$start = $this->get_var('startdate', date('d-m-Y'));
		$end = $this->get_var('enddate', date('d-m-Y'));
		
		$tgl = explode('-',$start);
		$tgl2 = explode('-',$end);
		
		$startdate = $tgl[2].'-'.$tgl[1].'-'.$tgl[0];
		$enddate = $tgl2[2].'-'.$tgl2[1].'-'.$tgl2[0];
		
        //add icep
        $mypid = str_replace("9000-","",$pid); // hapus dulu karakter '9000-'
        $pid2  = preg_replace("/\D/","",$mypid); // hilangkan semua karakter, yg di ambil cuma 0-9
        
		if($regpid!='')
			$addsql.= " AND b.no_reg LIKE '%$regpid%'";
		
		if($pid!='')
			$addsql.= " AND b.pid='$pid2'";
			
		if($nama!='')
			$addsql.= " AND lower(c.name_real) LIKE '%%".strtolower($nama)."%%'";
           
		$tpl->assign('JAVA','');
			$tpl->assign(array(
                'pid' => $pid,
                'nama' => $nama,
                'regpid' => $regpid,
				
				'VSTART'	=> $start,
				'VEND'		=> $end,
                
				'PERIODE'			=>$base->getLang('Periode'),
				'SAMPAI'			=>$base->getLang('Sampai'),
				'STATUS'			=>$base->getLang('Status'),
				'STATUSORDER'		=>$base->getLang('Status Order'),
				'all'				=>$base->getLang('Semua'),
				'buka'				=>$base->getLang('Buka'),
				'tutup'				=>$base->getLang('Tutup'),
				
				'CHKBUKA'			=> ($stator=='buka') ? 'checked' : '',
				'CHKTUTUP'			=> ($stator=='tutup') ? 'checked' : '',
				'CHKALL'			=> ($stator=='all') ? 'checked' : '',
				'DISPPERIOD'		=> ($stator=='buka') ? 'style="display:none"' : '',
				
				'TITLE_LIST_ORDER'	=>$base->getLang('Daftar Pasien Paket Hemodialisa'),
				'NO'				=>$base->getLang('No'),
				'No.RM'				=>$base->getLang('No.RM'),
                'FIND'				=>$base->getLang('Cari'),
				'NO_REGISTRASI'		=>$base->getLang('No.Registrasi'),
				'NAMA'				=>$base->getLang('Nama Pasien'),
				'NO_ORDER'			=>$base->getLang('No.Order'),
                'NO_RM'				=>$base->getLang('No.RM'),
                'NM_PASIEN'			=>$base->getLang('Nama Pasien'),
				'JNS_PASIEN'		=>$base->getLang('Tipe kunjungan'),
				'TGL_ORDER'			=>$base->getLang('Tgl.Order'),
				'PAKET'				=>$base->getLang('Paket'),
				'EDIT'				=>$base->getLang('Isi Diagnosa'),
                'Diagnosa'			=>$base->getLang('Diagnosa'),
                'TINDAKAN PESANAN'	=>$base->getLang('TINDAKAN PESANAN'),
                'SUDAH'				=>$base->getLang('Sudah').'<br>'.$base->getLang('Dilakukan'),
				'SID'				=>MYSID,
				'FUNGSI'			=>$base->getLang('Fungsi'),
			));
			//modif by icep			
			if($stator == "buka")
			{
				$addsqlfilter = " AND (a.is_paket_closed IS NOT TRUE AND a.jml_tdk_paket > coalesce(x.jml,0)) ";
			}
			if($stator == "tutup")
			{
				$addsqlfilter = " AND (a.is_paket_closed IS TRUE OR a.jml_tdk_paket <= coalesce(x.jml,0)) AND DATE(a.tgl_tindakan) BETWEEN '".$startdate."' AND '".$enddate."' ";
			}
			if($stator == "all")
			{
				$addsqlfilter = " AND DATE(a.tgl_tindakan) BETWEEN '".$startdate."' AND '".$enddate."'  ";
			}
			
            // add icep 
            if(!$show){
                $tpl->assign('DISP','none');
            }else{	
            $sqlold = "SELECT * 
					FROM hemodialisa_tindakan_list a, regpatient b, person c, poly_tdk_list d
					WHERE 1=1 AND
							a.ptiid = d.ptiid AND
							a.paket_parent_ptid = a.ptid AND
							a.regpid = b.regpid AND
							b.pid = c.pid 
							".$addsql."
							".$addsqlfilter."
					ORDER BY tgl_tindakan DESC";
			$sql = "SELECT b.pid,c.pid,b.regpid,c.name_real,a.tgl_tindakan,a.jmid,c.sex,d.tdkname,a.is_paket_closed,a.ptid,
                    a.paket_parent_ptid,a.jml_tdk_paket,a.jumlah,coalesce(x.jml,0) as jml_sudah
                    ,(CASE WHEN a.is_paket_closed='t' OR a.jml_tdk_paket <= coalesce(x.jml,0) THEN 'Tutup' ELSE 'Buka' END) AS status
                    FROM hemodialisa_tindakan_list a
                    LEFT JOIN (
                    SELECT count(coalesce(ptid,0)) as jml,paket_parent_ptid FROM hemodialisa_tindakan_list x
                    WHERE x.paket_parent_ptid <> x.ptid group by paket_parent_ptid)x
                        ON x.paket_parent_ptid=a.ptid
                    JOIN regpatient b ON  a.regpid = b.regpid
                    JOIN person c ON  b.pid = c.pid 
                    JOIN poly_tdk_list d ON  a.ptiid = d.ptiid
                    WHERE 1=1 AND a.paket_parent_ptid = a.ptid 
                            ".$addsql."
							".$addsqlfilter."
                    ORDER BY tgl_tindakan DESC";
			//echo '<pre>';
			//echo $sql;
			//echo '</pre>';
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
            //$rs = $p->Execute($sql,'20','20');
            $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
            $l = "";
            $links = $p->getlinks("all", "on");
            for ($y = 0; $y < count($links); $y++)
            {
            $l .= $links[$y] . "&nbsp;&nbsp;";
            }
            $tpl->assign('PREVNEXT',$l);
            
			$kosong = "<tr><td colspan=\"7\" align=\"center\"><font color=\"red\">Tidak ada data baru !</font></td></tr>";
			if($rs->EOF)
			{
				$tpl->assign(array(
								'row' => '',
								'KOSONG' => $kosong
								));
			}
			else
			{
				$tpl->assign('KOSONG','');
				$d = new DateParse;
			}

			$num =(@intval($this->Q['row']))*15;
			$no=1;
			$regpid='';
			$no_order='';
			while(!$rs->EOF)
			{
				 /*
                 $yangsudah = $base->dbgetone("SELECT count(ptid) FROM hemodialisa_tindakan_list 
				 								WHERE paket_parent_ptid <> ptid AND paket_parent_ptid = ".$rs->fields['ptid']);
				*/ 
				if($rs->fields['status']=='Tutup')
				 	$fungstat = "Buka";
				else
				 	$fungstat = "Tutup";
								 
				$fungsi = '<input type="button" name="btnstat" value="'.$fungstat.'" onclick="NewWindow(\'?mod=hemodialisa_nomenu&cmd=paket_ganti_status&regpid='.$rs->fields['regpid'].'&parent='.$rs->fields['ptid'].'\',\'morbiditas\',\'400\',\'300\',\'yes\');">';
				 
				$tpl->assignDynamic('row',array(
							'VNO' => $no+$num,
							'VNO_RM' =>$this->get_medical_record_id($rs->fields['pid']),
							'VNOREG' =>$this->get_admit_id($rs->fields['regpid']),
							'VNM_PASIEN' =>	$rs->fields['name_real'],
							'VTGL_ORDER' =>	$d->dbtstamp2stringlong($rs->fields['tgl_tindakan']),
							'VNO_ORDER' =>	str_pad($rs->fields('jmid'),6,"0", STR_PAD_LEFT),
							'VSEX' =>	"<img src=\"images/".$this->get_sex_image($rs->fields['sex'])."\" border=\"0\">",
							'VREGPID' =>	$rs->fields['regpid'],
							'BGCOLOR'			=>$bgcolor,
							'PRT'			=>$print,
							'vtindak' => $tdk_diag2,
							'VTREAT'  => $rs->fields['tdkname'],	
							'VSUDAH'  => $rs->fields['jml_sudah'],
							'VSTATUS' => ($rs->fields['status']=='Tutup') ? '<font color="red">'.$base->getLang('Tutup').'</font>' : $base->getLang('Buka'),
							'VFUNGSI'	=>$fungsi,
						));
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
				$no++;
			}
            }//end show
			$this->tpl = $tpl;
		
	}/*}}}*/
	
	function sub_paket_ganti_status($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('paket_hemodialisa_close.html');
		
		$act = $this->get_var('act');
		$regpid = $this->get_var('regpid');
		$parent = $this->get_var('parent');
		
		if($act=='simpan')
		{
			$pass = $this->get_var('vpass');
			$cek = $base->dbgetone("SELECT pid FROM web_users WHERE pid = ".$_SESSION['userdata']->pid." AND login_pass ='".md5($pass)."'");
			
			if($cek=='')
			{
				die("<script>alert('Password Salah.');window.close();</script>");
			}
			else
			{
				$status = $base->dbgetone("SELECT is_paket_closed FROM hemodialisa_tindakan_list WHERE ptid = ".$parent);
								
				$ok = $base->dbquery("UPDATE hemodialisa_tindakan_list
									  SET is_paket_closed = '".(($status=='t')? 'f' : 't')."'
									  WHERE paket_parent_ptid = ".$parent);
				if($ok)
					die("<script>alert('Status diubah.');window.opener.location.reload();window.close();</script>");
			}
		}
		else
		{	
			$status = $base->dbgetone("SELECT is_paket_closed FROM hemodialisa_tindakan_list WHERE ptid = ".$parent);
			$rs = $base->dbquery("SELECT * FROM regpatient a, person b WHERE a.pid = b.pid AND a.regpid =".$regpid);		
			
			if($status=='t')
				$msg = 'BUKA PAKET';
			else
				$msg = 'TUTUP PAKET';
			
			$tpl->assign(array(
				'KET'	=> $base->getLang($msg),
				'TITLE' => $base->getLang('GANTI STATUS PAKET'),
				'PARENT'		=> $parent,
				'REGPID'		=> $regpid,
				'RM'				=>$base->getLang('No.RM'),
				'NOREG'				=>$base->getLang('No.Reg'),
				'PASIEN'			=>$base->getLang('Nama Pasien'),
				'OTORITAS'			=>$base->getLang('User Akses'),
				'USER'			=>$base->getLang('User'),
				'PASS'			=>$base->getLang('Password'),
				'VRM'				=> $this->get_medical_record_id($rs->fields['pid']),
				'VNOREG'				=> $rs->fields['no_reg'],
				'VPASIEN'			=> $rs->fields['name_real'],
				'VUSER'				=> $_SESSION['userdata']->real_name,
			));
			
			$this->tpl = $tpl;
		}
	}/*}}}*/

	/*
	 * @created 2018 07 07
	 * Report HD Daily
	 */

	function sub_daily_report($base) /*{{{*/
	{

		//if($this->S['userdata']->pid == '1') $base->db->debug = 1;
		$dp = New DateParse;
		$xls = $this->get_var('xls');
		$tipe = $this->get_var('type','Daily');
		$m = $this->get_var('m',date('m'));
		$y = $this->get_var('y',date('Y'));
		$print = $this->get_var('print');
		$m = sprintf('%02d',$m);

		$tpl = $base->_get_tpl('hd_daily_report.html');

		$tpl->DefineDynamicBlock(array('row','filter'));
		if($xls) {
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=hd_daily_report_'.$tipe.'.xls');
			$tpl->assign(array(
				'filter'	=> '',
				'SHOWPRINT'	=> 'none',
			));
		}

		if($print) {
			$tpl->assign(array(
				'filter'	=> '',
				'SHOWPRINT'	=> 'none',
				'PRINTYES'	=> '<script>window.print();window.close();</script>'
			));
		}else{
			$tpl->assign('PRINTYES','');
		}

		$tpl->assign(array(
			'Daily Report'	=> ($tipe == 'Daily') ? "Daily Report" : "Monthly Report",
			'sid' => MYSID,
			'cbm' => $dp->get_combo_option_month_long($m),
			'cby' => $dp->get_combo_option_year($y,date('Y')-3,date('Y')),
			'vperiode' => $tipe=='Daily' ? ($dp->monthnamelong[ltrim($m,'0')] . ' ' . $y) : $y,
			'DSELECT'	=> ($tipe == 'Daily') ? 'selected' : '',
			'MSELECT'	=> ($tipe == 'Monthly') ? 'selected' : '',
		));


		if($tipe == 'Daily') {

			$jumhar = cal_days_in_month(CAL_GREGORIAN,$m,$y);

		}else{
			$jumhar = 12;
		}

			for($i=1;$i<=$jumhar;$i++) {
				$i = sprintf('%02d',$i);
				$tgl .= '<th>'.$i.'</th>';
				$arr[$i] = 0;
			}

			$w = round($jumhar / 7);

			$week[1] = ['1','7'];
			$week[2] = ['8','14'];
			$week[3] = ['15','21'];
			$week[4] = ['22','28'];
			if($jumhar > 28 ) $week[5] = ['29',$jumhar];

			foreach($week as $minggu) {
				$daily .= '<th>'.$minggu[0] .' - '. $minggu[1] .'</th>';
			}
			$rep['out_header'] = ['OUTPATIENT' ,'<td colspan="'.($jumhar + count($week) + 1).'"></td>'];
			$rep['out_bpjs'] = $arr;
			$rep['out_personal'] = $arr;
			$rep['out_subtotal'] = $arr;

			$rep['in_header'] = ['INPATIENT','<td colspan="'.($jumhar + count($week) + 1).'"></td>'];
			$rep['in_bpjs'] = $arr;
			$rep['in_personal'] = $arr;
			$rep['in_subtotal'] = $arr;
			$totalakhir = $arr;
			$gp['bpjs'] = $arr;
			$gp['personal'] = $arr;
			
			$addSQL = (($tipe == 'Daily') ? "TO_CHAR(c.tgl_tindakan,'DD') as tgl" : "TO_CHAR(c.tgl_tindakan,'MM') as tgl");

      $ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");

			$sql = "SELECT 
					SUM(case when (coalesce(a.ifirm_id,0) = {$ifirm_bpjs} and a.is_inpatient is false) then 1 else 0 END) as out_bpjs,
					SUM(case when (coalesce(a.ifirm_id,0) <> {$ifirm_bpjs} and a.is_inpatient is false) then 1 else 0 END) as out_personal,
					SUM(case when (coalesce(a.ifirm_id,0) = {$ifirm_bpjs} and a.is_inpatient is true) then 1 else 0 END) as in_bpjs,
					SUM(case when (coalesce(a.ifirm_id,0) <> {$ifirm_bpjs} and a.is_inpatient is true) then 1 else 0 END) as in_personal,
					$addSQL
					FROM hemodialisa_tindakan_list c
					JOIN poly_tdk_list d on c.ptiid = d.ptiid
					INNER JOIN regpatient a on a.regpid = c.regpid
					JOIN person b ON b.pid=a.pid
					LEFT JOIN insurance_firm e ON (a.ifirm_id=e.ifirm_id)
					";

			if($tipe == 'Daily') {
				$sql .= "WHERE TO_CHAR(c.tgl_tindakan,'MM-YYYY') = '$m-$y' group by TO_CHAR(c.tgl_tindakan,'DD')";
			}else{
				$sql .= "WHERE TO_CHAR(c.tgl_tindakan,'YYYY') = '$y' GROUP BY TO_CHAR(c.tgl_tindakan,'MM')";
			}



			$rs = $base->dbQuery($sql);

			while(!$rs->EOF) {

				$tanggal = $rs->fields['tgl'];
				$tglx = ltrim($tanggal,'0');
				$rep['out_bpjs'][$tanggal] += $rs->fields['out_bpjs'];
				$rep['out_personal'][$tanggal] += $rs->fields['out_personal'];
				$rep['out_subtotal'][$tanggal] += $rs->fields['out_bpjs'] + $rs->fields['out_personal'];

				$rep['in_bpjs'][$tanggal] += $rs->fields['in_bpjs'];
				$rep['in_personal'][$tanggal] += $rs->fields['in_personal'];
				$rep['in_subtotal'][$tanggal] += $rs->fields['in_bpjs'] + $rs->fields['in_personal'];

				$totalakhir[$tanggal] += $rep['out_subtotal'][$tanggal] + $rep['in_subtotal'][$tanggal];

				$gp['personal'][$tanggal] += $rs->fields['in_personal'] + $rs->fields['out_personal'];
				$gp['bpjs'][$tanggal] += $rs->fields['in_bpjs'] + $rs->fields['out_bpjs'];
				
				$rs->movenext();
			}

			$lheader = ['out_header','in_header'];
			$row = '';
			$no = 1;
			foreach($rep as $header => $detail) {

				if(in_array($header,$lheader)) {

					$row .= '<tr>
						<td>'.$no++.'</td>
						<td>'.$detail[0].'</td>
						'.$detail[1].'
					</tr>';

				}else{

					$hdrnya = ( ($header == 'out_personal' || $header == 'in_personal') ? '- Personal' : '-Askes/BPJS');
					if(in_array($header,['in_subtotal','out_subtotal']))
						$hdrnya = '<b>SUBTOTAL</b>';
					$row .= '<tr>
						<td></td>
						<td>'.$hdrnya.'</td>';

						
					$total = 0;
					$mng = array('1'=>0,'2'=>0,'3'=>0,'4'=>0,'5'=>0);
					foreach($detail as $n => $v) {
						$row .= '<td>'.$v.'</td>';
						$total += $v;

						$t = ltrim($n,'0');

						if($t <= 7) {
							$mng[1] += $v;
							if ($header == 'out_personal' || $header == 'in_personal')
							{$gpa['personal'][1] += $v;}elseif($header == 'out_bpjs' || $header == 'in_bpjs'){$gpa['bpjs'][1] += $v;}
						}else if($t <= 14 ) {
							$mng[2] += $v;
							if ($header == 'out_personal' || $header == 'in_personal')
							{$gpa['personal'][2] += $v;}elseif($header == 'out_bpjs' || $header == 'in_bpjs'){$gpa['bpjs'][2] += $v;}
						}else if($t <= 21) {
							$mng[3] += $v;
							if ($header == 'out_personal' || $header == 'in_personal')
							{$gpa['personal'][3] += $v;}elseif($header == 'out_bpjs' || $header == 'in_bpjs'){$gpa['bpjs'][3] += $v;}
						}else if($t <= 28) {
							$mng[4] += $v;
							if ($header == 'out_personal' || $header == 'in_personal')
							{$gpa['personal'][4] += $v;}elseif($header == 'out_bpjs' || $header == 'in_bpjs'){$gpa['bpjs'][4] += $v;}
						}else{
							$mng[5] += $v;
							if ($header == 'out_personal' || $header == 'in_personal')
							{$gpa['personal'][5] += $v;}elseif($header == 'out_bpjs' || $header == 'in_bpjs'){$gpa['bpjs'][5] += $v;}
						}

					}

					$row .= "<td>$total</td>";

					if($tipe == 'Daily') {
						foreach($mng as $mk => $vnya) {
							if($mk == '5' && $jumhar <= 28) continue;
							
							$row .= '<td>'.$vnya.'</td>';

							if(in_array($header,['in_subtotal','out_subtotal']))
								$ttlm[$mk] += $vnya;
						}
					}

					$row .= '<tr>';

				}
			}


			$add = '<tr>
				<td></td>
				<td><b>TOTAL</b></td>';

			foreach ($totalakhir as $idx => $value) {
				$add .= '<td>'.$value.'</td>';
				$ttl += $value;
			}
			$add .= '<td>'.$ttl.'</td>';

			if($tipe == 'Daily') {
				foreach($ttlm as $x) {
					$add .= '<td>'.$x.'</td>';
				}
			}

			$add .= '</tr>';

			$add .= '<tr>
			<td>3</td>
			<td>GUARANTEE PAYMENT</td>
			<td colspan="'.( $jumhar + count($week) + 1 ).'"></td>
			</tr>
			';

			$totalakhir = array();
			foreach ($gp as $type => $vtgl) {
				$add .= '<tr>
				<td></td>
				<td>'.( $type == 'bpjs' ? 'Askes/BPJS' : 'Personal' ).'</td>
				';

				$vtot = 0;
				foreach($vtgl as $t => $v) {
					$add .= '<td>'.$v.'</td>';
					$vtot += $v;
					$totalakhir[$t] += $v;
				}

				$add .= '<td>'.$vtot.'</td>';

				$vvtot += $vtot;


				if($tipe == 'Daily'):
					foreach($gpa[$type] as $_t => $x) {
						$add .= '<td>'.$x.'</td>';
						$vta[$_t] += $x;
					}
				endif;

				$add .= '</tr>';
			}

			$add .= '<tr>
			<td></td>
			<td><b>Total</b></td>
			';

			foreach($totalakhir as $v) {
				$add .= '<td>'.$v.'</td>';
			}

			$add .= '<td>'.$vvtot.'</td>';


			if($tipe == 'Daily'):
				foreach($vta as $x) {
					$add .= '<td>'.$x.'</td>';
				}
			endif;

			$add .= '</tr>';

			$tpl->assign(array(
				'ROW'	=> $row.$add
			));

		$tpl->assign(array(
			'LTGL'	=> $tgl,
			'colspan'	=> $jumhar,
			'Total'	=> ($tipe == 'Daily') ? 'Total' : 'YTD '.$y,
			'display_daily'	=> ($tipe == 'Daily') ? '' : 'none',
			'colspan_weekly'	=> count($week),
			'LW'	=> ($tipe == 'Daily') ? $daily : '',
		));


		

	  	$this->tpl = $tpl;
	}/*}}}*/
}
?>
