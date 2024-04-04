<?php
/**
 * @author ary
 * Updated: Firman Wandayandi <firman@php.net>, 2005/01/05 13:36:30
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');

class konsul_gizi extends modules
{
	var $tpl = "";
	var $modname = "Konsultasi Gizi";
	var $pesan = "";
	
	//parameter 'base' is a caller class that extends base class
    function konsul_gizi(&$base,$submenu="")/*{{{*/
	{
    if (!defined("BASE_LOADED")) die("Kunsultasi Gizi: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("Kunsultasi Gizi: no submenu '$submenu' function");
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
    $tpl->assign('IMG','images/modul_kon_gizi.png');
		$this->tpl =& $tpl;
	}/*}}}*/


	function sub_menu_konsul_gizi($base)/*{{{*/
    {
		$tpl = $base->_get_tpl("top_menu.html");
		$tpl->defineDynamicBlock('lst');
		$menus = array(
			$base->getLang('Daftar Pesanan Konsultasi') => '?mod=konsul_gizi&cmd=list_pesan&' . MYSID,
            		$base->getLang('Menu Makanan')    => '?mod=konsul_gizi_menu&cmd=manage_menu_list&' . MYSID,
			$base->getLang('Daftar Pesanan Makanan') =>'?mod=konsul_gizi_menu2&cmd=manage_patient_order&' . MYSID,
		);

		foreach ($menus as $k=>$v)
		{
			$tpl->assignDynamic('lst',array(
                    'AHREF' => $v,
                    'TITLE' => $k
                )
             );
			$tpl->parseConcatDynamic('lst');
		}
          
		$this->tpl =& $tpl;
	}/*}}}*/
	
	// ================== SUB MENU FOOD ORDER LIST ================ //
	
	function sub_manage_menu_sub_menu2(&$base)
    {
        $tpl = &$base->_get_tpl("top_menu_sub2.html");
        $tpl->defineDynamicBlock('lst');

		$tpl->Assign('SUBMODULENAME',$base->getLang(' '));
        	$menus = array(
            	$base->getLang('Daftar Pesanan Dokter/Karyawan')    => '?mod=konsul_gizi_menu2&cmd=daftar_makan_dokper&' . MYSID,
            	$base->getLang('Daftar Pesanan Pasien')    => '?mod=konsul_gizi_menu2&cmd=manage_patient_order&' . MYSID,
            	$base->getLang('Makanan Tambahan & Keluarga')    => '?mod=konsul_gizi_menu2&cmd=manage_patient_order&fam=1&' . MYSID,
			
	    );

        foreach ($menus as $k=>$v) {
            $tpl->assignDynamic('lst',array(
                    'AHREF' => $v,
                    'TITLE' => $k
                )
            );
            $tpl->parseConcatDynamic('lst');
        }
        $this->tpl = $tpl;
    }
	
	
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
	
	function sub_manage_patient_order($base)/*{{{*/
	{
		$family = $this->get_var('fam');
		$tpl=$base->_get_tpl('patient_makanan_dok.html');
		$d = new dateparse;
		$tpl->defineDynamicBlock('row');
		/*
		$navbar = new TeraNavBar($base);
        	$res = $navbar->Execute($sql, $base->kcfg['maxnum'], $base->kcfg['maxnum']);
        	$links = $navbar->getLinks('all', 'on');
        	$nav = '';

        	if (!$res->EOF) {
        		foreach ($links as $link) {
	                	$nav .= $link . '&nbsp;&nbsp;';
            		}

            	$no = 1 + ($base->kcfg['maxnum'] * ((int)$this->get_var('row', 0)));
            	while (!$res->EOF) {
                $isTersedia = $res->fields['is_tersedia'] == 't' ? true : false ;

                $tpl->assignDynamic('row', array(
                        'VMENU_ROW_BGCOLOR' => $isTersedia ? '#EEEEEE' : '#F4BBB5',
                        'VMENU_NO'          => $no,
                        'VMENU_NAMA'        => $res->fields['nama'],
                        'VMENU_HARGA'       => $this->format_money($base, $res->fields['harga']),
                        'VMENU_HARGA_P'     => $this->format_money($base, $res->fields['harga_p']),
                        'VMENU_KET'         => $res->fields['keterangan'],
                        'VMENU_STATUS'      => $res->fields['status'],
                        'VMENU_MID'         => $res->fields['mid'],
                        'SID'               => MYSID
                    )
                );

                $tpl->parseConcatDynamic('row');
                $res->moveNext();
                $no++;
            }
        } else {
            $tpl->assign('row', '');
        }

        $tpl->assign('PREVNEXT', $nav);

if($res->EOF)
		{
			$tpl->assign('KOSONG',"<tr bgcolor=\"#DEE0E0\"><td align=\"center\" colspan=\"7\">".$base->getLang('Data Tidak ditemukan')."&nbsp;</td></tr>"
			);
		}
		else
			$tpl->assign('KOSONG','');
		
		*/
	
		//$base->db->debug = true;
		$sql="SELECT distinct(A.regpid),
			A.hbid,
			A.doc_id 
			FROM makanan A 
			WHERE A.regpid IS NOT NULL";		
		$navbar = new TeraNavBar($base);
        	$res = $navbar->Execute($sql, $base->kcfg['maxnum'], $base->kcfg['maxnum']);
        	$links = $navbar->getLinks('all', 'on');
        	$nav = '';
		
		if (!$res->EOF) 
		{
            		foreach ($links as $link) {
                		$nav .= $link . '&nbsp;&nbsp;';
            		}
			
			$no = 1 + ($base->kcfg['maxnum'] * ((int)$this->get_var('row', 0)));
			while(!$res->EOF)
			{
				
				$regpid=$res->fields['regpid'];
				$pid=$res->fields['doc_id'];
			
				// ================ BEGIN PENGECEKAN UMUR =================== //
				
					$sql_p="SELECT AGE(cast(cast(date_birth as text) as timestamp)) as umrp,TO_CHAR(date_birth,'DD Mon YYYY') as tgl_lhr,doctor_id FROM person INNER JOIN regpatient ON person.pid=regpatient.pid WHERE regpatient.regpid='$regpid'";
					$rs=$base->dbquery($sql_p);
				
					$umur = str_replace('mons','bln.',str_replace('days','hr.',str_replace('years','thn.',str_replace('17:00','',$rs->fields['umrp']))));
			
					$umur = str_replace('mon','bln.',$umur);
				
				// ================ END PENGECEKAN UMUR ==================== //
				
				
				
				
				// ================ BEGIN PENGECEKAN NAMA DOKTER ============ //
				
					$sql="SELECT A.name_real,A.sex FROM person A INNER JOIN regpatient B ON A.pid=B.pid WHERE B.regpid='$regpid'";
					$record=$base->dbquery($sql);
					$nama_patient=$record->fields['name_real'];
					$sex=$record->fields['sex'];
					
					if($sex=='f')
						$gbr="<img src='images/female.gif' border='0' />";
					else
						$gbr="<img src='images/male.gif' border='0' />";	
											
				// ================ END PENGECEKAN NAMA DOKTER ==============//
				
				
				
				// ================ BEGIN CEK PID ==================== //
				
					$sql="SELECT A.pid FROM regpatient A WHERE A.regpid='$regpid'";
					$pid=$base->dbGetOne($sql);
				
				// ================ END CEK PID ====================== //
				if($this->_get_bed_name($base,$res->fields['hbid'])=="none")
					$ruang = "MCU";
				else
					$ruang = $this->_get_bed_name($base,$res->fields['hbid']);
				$tpl->assignDynamic('row',array(
					'VNO'=>$no,
					'VIDMAK'=>$res->fields['idmak'],
					'DATE'=>$d->dbtstamp2string(substr($res->fields['tanggal'],0,10)),
					'JAM' =>substr($res->fields['tanggal'],11,5),
					'VNOMENU'=>'MKN'.str_pad((intval($rs->fields['idmak'])+1),6,'0',STR_PAD_LEFT),
					'VDOKTER'=>$this->_get_doctor_name($base,$res->fields['doc_id']),
					'VNOREG'=>$this->get_medical_record_id($pid),
					'VREGPID'=>$regpid,
					'VDOCID'=>$res->fields['doc_id'],
					'VPID'=>$pid,
					//'VRUANG'=>$this->_get_bed_name($base,$res->fields['hbid']),
					'VRUANG'=>$ruang,
					'VUMUR'=>$umur,
					'VNAMA_PATIENT'=>$nama_patient,
					'GBR_'=>$gbr,
					'SID'=>MYSID,
							));
			
				$tpl->parseConcatDynamic('row');
                $res->moveNext();
                $no++;
			}
		}
		else
			$tpl->assign('row',"<tr bgcolor=\"#DEE0E0\"><td align=\"center\" colspan=\"7\">".$base->getLang('Data Tidak ditemukan')."&nbsp;</td></tr>"
			);
			
		
		$tpl->assign('PREVNEXT', $nav);
			
		$tpl->assign(array(
				'NO'			=>$base->getLang('No'),
				'VTGL_LHR'		=>$rs->fields['tgl_lhr'],	
				'No.Rekam_Medis'=>$base->getLang('No. Rekam Medis'),
				'Nama Pasien'	=>$base->getLang('Nama Pasien'),
				'Info Ruang Inap'=>$base->getLang('Info Ruang Inap'),
				'List Makanan Pasien'=>$base->getLang('List Makanan Pasien'),
				'DOKTER'		=>$base->getLang('dokter'),
				'RUANGAN'		=>$base->getLang('ruangan'),
				'Menu Baru'		=>$base->getLang('menu baru'),
				'Keterangan'	=>$base->getLang('Keterangan'),
				'Pesan Makanan'	=>$base->getLang('Pesan Makanan'),	
				'Umur'			=>$base->getLang('Umur'),			
						));

		
		$this->tpl=$tpl;
	
	}/*}}}*/

	// ================== SUB MENU FOOD ======================= //
	function sub_manage_menu_sub_menu(&$base)
    {
        $tpl = &$base->_get_tpl("top_menu_sub2.html");
        $tpl->defineDynamicBlock('lst');

		$tpl->Assign('SUBMODULENAME',$base->getLang(' '));
        $menus = array(
            $base->getLang('Daftar Menu')             => '?mod=konsul_gizi_menu&cmd=manage_menu_list&' . MYSID,
            $base->getLang('Tambah Menu')             => '?mod=konsul_gizi_menu&cmd=manage_menu_act_add&' .MYSID,
            $base->getLang('Menu yang Telah Dihapus') => '?mod=konsul_gizi_menu&cmd=manage_menu_list_deleted&' . MYSID,
	    );

        foreach ($menus as $k=>$v) {
            $tpl->assignDynamic('lst',array(
                    'AHREF' => $v,
                    'TITLE' => $k
                )
            );
            $tpl->parseConcatDynamic('lst');
        }
        $this->tpl = $tpl;
    }
	
	
    function sub_list_pesan($base)/*{{{*/
		{
			$tpl = $base->_get_tpl('konsul_gizi_list.html');
			$tpl ->defineDynamicBlock('row');

			$tpl->assign(array(
				'TITLE_LIST_ORDER' =>$base->getLang('List Order Konsultasi Gizi'),
				'NO'				=>$base->getLang('No'),
				'NO_RM'			=>$base->getLang('No.RM'),
				'NO_REGISTRASI'		=>$base->getLang('No.Registrasi'),
				'NM_PASIEN'	=>$base->getLang('Nama Pasien'),
				'NO'	=>$base->getLang('No.'),
				'JNS_PASIEN'	=>$base->getLang('Tipe kunjungan'),
				'TGL_ORDER' =>$base->getLang('Tgl.Order'),
				'Penjamin'=>$base->getLang('penjamin'),
				//'EDIT'			=>$base->getLang('Isi Diagnosa'),
				'SID'					=>MYSID
				));

			//$base->db->debug = true;
			$sql = "SELECT *, 
					(SELECT d.name_short 
						FROM department d 
						WHERE d.did = b.current_dept_nr) AS deptname, 
					c.ifirm_id,
					c.pid,
					b.dsid,
					b.regpid
				FROM jangmed_order a,regpatient b,person c 
               			WHERE a.regpid=b.regpid 
               			AND b.pid=c.pid 
               			AND b.is_discharged = 'f' OR b.is_discharged=NULL
               			AND a.status='f' OR a.status=NULL
               			AND c.is_dead='f' OR c.is_dead=NULL
               			AND b.is_perjanjian='f' OR b.is_perjanjian=NULL
               			AND b.is_discharged='f' OR b.is_discharged=NULL
               			AND a.did=(SELECT d.did  
                        		FROM department d 
                        		WHERE d.dept_code='gizi') 
              			 	ORDER BY a.tgl_order DESC";  
			
			$rs = $base->dbquery($sql);			
			echo"<pre>";
			//print_r($rs->fields);
			echo"</pre>";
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
						$l .= $links[$y] ."&nbsp;&nbsp;";
					}
					$tpl->assign('PREVNEXT',$l);
			}else{
				$tpl->assign('PREVNEXT','');
			}
			
			$kosong = "<tr><td colspan=\"7\" align=\"center\"><font color=\"red\">".$base->getLang('Tidak ada data baru')." !</font></td></tr>";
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
				$bgcolor="#EEEEEE";
			while(!$rs->EOF)
			{
				$vnama_pasien = (@intval($rs->fields['pid'])==0) ? $rs->fields['nama_bebas'] : $rs->fields['name_real'].' '.$rs->fields['name_marga'];
				$img = "<a href=\"\" onClick=\"NewWindow('?mod=konsul_gizi1&cmd=discharged&jmid=".$rs->fields['jmid']."&regpid=".$rs->fields['regpid']."&".MYSID."','keluar','500','300','yes');return false;\"><img src=\"images/icon/discharge.gif\" alt=\"Pasien Keluar\" width=\"16\" height=\"16\" border=\"0\" align=\"absmiddle\"></a>";
					//if($rs->fields['tgl_selesai']=='')$img='';
				
		                $sql_diag = 'SELECT diagnosa, jmid ' .
		                            'FROM jangmed_order a '.
		                            "WHERE regpid = {$rs->fields['regpid']} AND ".
		                               'a.did=(SELECT c.did '.
		                                      'FROM department c '.
		                                      "WHERE c.dept_code='gizi') " .
		                            'ORDER BY tgl_selesai';
		
		                $imgnotify = '';
		                $rs_diag = $base->dbQuery($sql_diag);
		                echo"<pre>";
		               // print_r($rs_diag->fields);
		                echo"</pre>";
		                while ($row = $rs_diag->fetchRow()) {
					if (trim($row['diagnosa']) != '') {
		                        	$pesan = '<a href="" ' .sprintf('onClick="NewWindow(\'?mod=konsul_gizi1&cmd=list_hasil&regpid=%d&%s\',\'kamar\',\'600\',\'400\',\'yes\');' .'return false;"', $rs->fields['regpid'], MYSID) .'>'.'<img src="images/icon/data_medis.gif" alt="Lihat Catatan Pemesanan" width="16" height="16" border="0" align="absmiddle"></a>&nbsp;&nbsp;&nbsp;';
		                        	$pesan2 = "<a href=\"?mod=nutrient_order&cmd=answer_diagnosa&jmid=".$rs->fields['jmid']."&mode=edit&TMV2=a8f64aa1b505337eb08c463170d05515\" onClick=\"popFullScreen(this.href);return false;\">
		                        			<img src=\"images/icon/data_medis.gif\" alt=\"Lihat Catatan Pemesanan\" width='16' height='16' border='0' align='absmiddle'>
		                        		</a>";
                        			break;
                    			}
                		}
				
				//if($rs->fields['is_inpatient']=='t' || $row['jmid'] != '') {
				if($rs->fields['is_inpatient']=='t' || $rs->fields['jmid'] != '') {
					//$soap = '<a href="#" onClick="popFullScreen(\'?mod=patient_ops&cmd=select_catper&regpid='.$rs->fields['regpid'].'&pid='.$rs->fields['pid'].'&'.MYSID.'\');return false;"><img src="images/icon/patient_report.gif" width="20" height="20" align="absmiddle" border="0"></a>';
					$soap = "<a href='?mod=patient_ops&cmd=select_diagnosa&pid=".$rs->fields['pid']."&dsid=".$rs->fields['pid']."&regpid=".$rs->fields['regpid']."&TMV2=51328d5b21498433a8ff09dbe8d0b26c' onClick='popFullScreen(this.href);return false;' style='display:;'><img src='images/nurse_report.gif' alt='Progress Note' border=0 align='absmiddle'></a>";
				} else {
					//$soap = '&nbsp;&nbsp;&nbsp;<a href="#" onClick="popFullScreen(\'?mod=patient_ops&cmd=select_diagnosa&regpid='.$rs->fields['regpid'].'&pid='.$rs->fields['pid'].'&'.MYSID.'\');return false;"><img src="images/icon/patient_report.gif" width="20" height="20" align="absmiddle" border="0"></a>qweq';
					$soap = '';
				}
				

                		$tpl->assignDynamic('row',array(
	              			'VPEN'  => ($rs->fields['ifirm_id']=='')?'-':$base->dbGetOne('select ifirm_name from insurance_firm where ifirm_id='.$rs->fields['ifirm_id']),
					'VNO' => $no+$num,
					'VNO_RM' =>$this->get_medical_record_id($rs->fields['pid']),
					//'VNO_REGISTRASI' =>$this->get_admit_id($rs->fields['regpid']),
					'VNM_PASIEN' =>"<a href=?mod=patient_view_admit&jmid=".$rs->fields['jmid']."&pid=".$rs->fields['pid']."&regpid=".$rs->fields['regpid']."&".MYSID.">".$vnama_pasien."</a>",
					'VTGL_ORDER' =>	$d->dbtstamp2string($rs->fields['tgl_order']),
					'VSEX' =>	$this->get_sex_image($rs->fields['sex']),
					//'VNO_ORDER' =>	$this->get_admit_id($rs->fields['romid']),
					//'V_ROMID' =>	$rs->fields['romid'],
					'VREGPID' =>	$rs->fields['regpid'],
					'VJNS_PASIEN'=> $rs->fields['is_inpatient']=='t' ?$base->getlang('Rawat Inap') :$base->getlang('Rawat Jalan')." [{$rs->fields['deptname']}]",
					'BGCOLOR'		=>$bgcolor,
					//'PRT'			=>$print,
					'IMG'			=>$img,
	                            	//'IMGNOTIFY'     	=> $pesan,
	                            	'IMGNOTIFY2'     	=> $pesan2,
					'SOAP'			=> $soap,					
				));
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
				$no++;
			}
			$this->tpl =& $tpl;
		}/*}}}*/

function sub_list_hasil($base)/*{{{*/
  {
    $regpid = $this->get_var('regpid');		
    if ($regpid == '')
    {
      $this->tpl = $base->getMessagePage('Harap memilih pasien.');
      return;
    }
    $regpid = @intval($regpid);
    $tpl = $base->_get_tpl('or_list_kg.html');
		$tpl->defineDynamicBlock('row');

		$nama=$base->dbGetOne("SELECT a.name_real FROM regpatient b,person a WHERE a.pid=b.pid AND regpid='$regpid'")." ".$base->dbGetOne("SELECT a.name_marga as name FROM regpatient b,person a WHERE a.pid=b.pid AND regpid='$regpid'");

		$tpl->assign(array(
				'LIST'		=>$base->getLang('List Konsultasi Gizi'),
				'NO'						=>$base->getLang('No'),
				'TGL'						=>$base->getLang('Tanggal'),
				'WAKTU'					=>$base->getLang('jam'),
				'No.Registrasi'	=>$base->getLang('no registrasi'),
				'No.Rekam_Medis'=>$base->getLang('no. rekam medis'),
				'Nama Pasien'	=>$base->getLang('nama pasien'),
				'DIAGNOSA'			=>$base->getLang('DIAGNOSA AWAL'),
				'LAP'						=>$base->getLang('Laporan'),
				'ADDNEW'				=>$base->getLang('Order Baru'),
				'CLOSE'					=>$base->getLang('Tutup'),
				'VRM'						=>$this->get_medical_record_id($base->dbGetOne("SELECT pid FROM regpatient WHERE regpid='$regpid'")),
				'VREG'					=>$this->get_admit_id($regpid),
				'VNAME'					=>$nama,
				'REGPID'				=>$regpid,
				'PID'						=>$this->get_var('pid'),
				'SID'						=>MYSID
				));

			$sql="SELECT a.*,to_char(tgl_order,'HH24:MI') as jam,to_char(tgl_order,'YYYY-MM-dd') as tgl FROM jangmed_order a WHERE a.regpid='$regpid' AND a.did=(select did from department where dept_code='gizi') ORDER BY a.tgl_order ASC ";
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
						$l .= $links[$y] ."&nbsp;&nbsp;";
					}
					$tpl->assign('PREVNEXT',$l);
			}else{
				$tpl->assign('PREVNEXT','');
			}
			
			$kosong = "".$base->getLang('Tidak ada data')." !";
			if($rs->EOF)
			{
				$tpl->assign(array(
								'row' => '',
								'KET' => $kosong
								));
			}
			else
			{
				$tpl->assign('KET','');
				$d = new DateParse;
			}
			$num =(@intval($this->Q['row']))*15;
			$no=1;

			while(!$rs->EOF)
			{
				$tpl->assignDynamic('row',array(
							'VNO'				=> $no+$num,
							'VTGL'			=> $rs->fields['tgl'],
							'VWAKTU'		=> $rs->fields['jam'],
							'VDIAGNOSA'	=> $rs->fields['diagnosa'],
							'JMID'			=> $rs->fields['jmid'],
							'VLAP'			=> $rs->fields['status']=='t'?'Lihat Hasil':'Input',
							'CMD'				=> 'diagnosa',
							));
			$tpl->parseConcatDynamic('row');
				$rs->moveNext();
				$no++;
			}
		 $this->tpl = $tpl;
  }/*}}}*/

  function sub_add_gizi($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('real_order_kg.html');
    $d = new DateParse();
	 
	 $regpid = $this->get_var('regpid');		
    if ($regpid == '')
    {
      $this->tpl = $base->getMessagePage('Harap memilih pasien.');
      return;
    }
   // $regpid = @intval($regpid);
    
		$nama=$base->dbGetOne("SELECT a.name_real FROM regpatient b,person a WHERE a.pid=b.pid AND regpid='$regpid'")." ".$base->dbGetOne("SELECT a.name_marga as name FROM regpatient b,person a WHERE a.pid=b.pid AND regpid='$regpid'");

		$tpl->assign(array(
				'TITLE'					=>$base->getLang('Order Konsultasi Gizi'),
				'TITLE_P'				=>$base->getLang('Registrasi Konsultasi Gizi'),
				'VTGL'					=>$base->getLang(date("F d Y")),
				'VNORM'					=>$this->get_medical_record_id($base->dbGetOne("SELECT pid FROM regpatient WHERE regpid='$regpid'")),
				'VREGPID'				=>$this->get_admit_id($regpid),
				'VNM'						=>$nama,
				'REGPID'				=>$regpid,
				'Diagnosa Klinik'		=>$base->getLang('Diagnosa Klinik'),
				'No.Rekam_Medis'		=>$base->getLang('no. rekam medis'),
				'Nama'					=>$base->getLang('nama'),
				'No.Registrasi'			=>$base->getLang('no registrasi'),
				'Tanggal'				=>$base->getLang('tanggal'),
				'Tutup'					=>$base->getLang('tutup'),
				'PID'						=>$this->get_var('pid'),
				'SID'						=>MYSID
				));
		
	$this->tpl = $tpl;
	}/*}}}*/
	
  function sub_act_add($base)//add rawat patient jalan/*{{{*/
  {
	  $d = new DateParse();
		$regpid = $this->get_var('regpid');
		$pid		= $this->get_var('pid');
	  $rec['regpid']					=$regpid;
		$rec['status']					='f';
		$rec['did']							=$base->dbGetOne("SELECT did FROM department WHERE dept_code='gizi'");
		$rec['diagnosa']				=$this->get_var('cat');
		
			$sql			= "select * from jangmed_order where jmid = -1";
			$rs				= $base->dbquery($sql);
			$sql_reg	= $base->db->getInsertSql($rs,$rec);

		$ok = $base->dbquery($sql_reg);
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();

		if($ok)
			{
				$base->db->commitTrans();
			}	else	{
				$emsg = $base->db->errormsg();
				$base->db->rollBackTrans();

				$this->page_msg = ("<script language=javascript>alert(\"Ada Kesalahan pengisian form !\");window.location.replace(\"?mod=konsul_gizi1&tipe=6&cmd=add_gizi&regpid=".$regpid."&pid=".$pid."\");</script>");
			}
		die("<script language='javascript'>window.location.replace('?mod=konsul_gizi1&cmd=list_hasil&regpid=$regpid&pid=$pid&".MYSID."');</script>");
	}/*}}}*/


	function sub_diagnosa($base){/*{{{*/

		$regpid = $this->get_var('regpid');
    $pid = $this->get_var('pid');
		$jmid = $this->get_var('jmid');
		//die($pid);
		$tpl = $base->_get_tpl('gizi_laporan_entry.html');		
		$d = new DateParse();
		$tpl->defineDynamicBlock('row');
		
		// disable page form
    if(($regpid<$base->dbgetOne("select MAX(regpid) from regpatient where pid='$pid' and is_perjanjian ='f'"))&&($pid!='0'))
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
         $ruang = "Rawat Jalan";
        }
      }
		////$sql_dr = "SELECT * FROM vregpatient_jalan WHERE regpid='{$regpid}'";
		////$rs_dr = $base->dbquery($sql_dr);

  $tpl->assign('TITLE', $base->getLang('CATATAN HASIL PEMERIKSAAN KONSULTASI GIZI') );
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
  $tpl->assign('DOC_ID', $_SESSION['userdata']->pid);
	$tpl->assign('SID',MYSID);
	$tpl->assign('JMID',$jmid);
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
                'REGPID'	=> $rs->fields['regpid'],
                'PID'			=> $rs->fields['pid'],
                'VPOLIKLINIK'=>$rsdept->fields['name_formal']
                                ));
		

			//$dept=$base->dbGetOne("SELECT c.did FROM department c WHERE c.dept_code='gizi'");
			$sql2 = "SELECT 
			a.regpid, to_char(a.diag_date,'HH24:MI') as jam, to_char(a.diag_date,'YYYY-MM-dd') as tanggal, a.doctor_id, a.diagnosa, a.is_cat,a.img,a.odid
			FROM ops_diagnosa a
			WHERE a.regpid='$regpid'";
  //$sql2 = "SELECT
    //  regpid, to_char(tgl_selesai,'HH24:MI') as jam, to_char(tgl_selesai,'YYYY-MM-dd') as tanggal, tester_id,diagnosa,hsl_pemeriksaan
     // FROM jangmed_order WHERE tgl_selesai IS NOT NULL AND status <>'t' AND regpid='{$regpid}'";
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
	}/*}}}*/

  function sub_act_diagnosa($base){ /*{{{*/
	
		$diagnosa = "<b>S : </b>".$this->P['diagnosa_s']."<br><b>O : </b>".$this->P['diagnosa_o']."<br><b>A : </b>".$this->P['diagnosa_a']."<br><b>P : </b>".$this->P['diagnosa_a'].'<br>';

    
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
		//$record['img'] = $data;

		
		if($this->P['diagnosa_s'] =='' && $this->P['diagnosa_o'] =='' && $this->P['diagnosa_a'] =='' && $this->P['diagnosa_p'] =='')
		{
			die("<script language=\"javascript\">alert(\"Harap mengisi diagnosa !\");window.location.replace('?mod=konsul_gizi1&cmd=diagnosa&jmid=".$this->get_var('jmid')."&regpid=".$this->get_var('regpid')."&pid=".$this->get_var('pid')."&".MYSID."');</script>");
		}else{

				$base->kcfg['soft_error'] = true;
				$base->db->BeginTrans();

			$sql = "SELECT * FROM ops_diagnosa WHERE odid =-1";
			$rs = $base->dbquery($sql);
			$newsql = $base->db->getInsertSQL($rs,$record);
			$ok =$base->dbquery($newsql);

			if($ok){
				$rec['tgl_selesai'] = $datenow;
				//$rec['status'] = 't';	
				$rec['modify_id'] = $_SESSION['userdata']->pid;
				$rec['modify_time'] = $datenow;
					
				$sql1 = "SELECT * FROM jangmed_order WHERE jmid='".$this->Q['jmid']."'";
				$rs1 = $base->dbquery($sql1);
				$newsql1 = $base->db->getUpdateSQL($rs1,$rec);
				$ok1 =$base->dbquery($newsql1);
				
			}
				if(!$ok||!$ok1){
					$this->page_msg = $base->getLang('Kesalahan input: ') . $base->db->errormsg();
					$base->db->RollBackTrans();
				}else{
					$base->db->CommitTrans();
				}
		} 

		die("<script language=\"javascript\">alert('Data sudah disimpan'); window.location.replace('?mod=konsul_gizi1&cmd=diagnosa&jmid=".$this->get_var('jmid')."&regpid=".$this->get_var('regpid')."&pid=".$this->get_var('pid')."&".MYSID."');</script>");
	
		}/*}}}*/

  function sub_discharged($base)/*{{{*/
  {
		$regpid = $this->get_var('regpid');
		$jmid		= $this->get_var('jmid');

    $tpl = $base->_get_tpl('patient_discharge_auth.html');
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
							die("<script language='javascript'>window.close();window.opener.location.replace('?mod=konsul_gizi&cmd=list_pesan&".MYSID."');	</script>");
					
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
                        'ALERTMSG'  => $base->getLang('Pasien Selesai Konsultasi Gizi'),
						'REGPID' => $this->Q['regpid'] . '&'. MYSID,
						'TITLE' => $base->getLang('Autorisasi'),
						'LOGIN' => $base->getLang('&nbsp;OK&nbsp;'),
						'REASON' => $base->getLang('Alasan Keluar'),
						'ENTER' => $base->getLang('Password Autorisasi'),
						'CLOSE' => $base->getLang('Batal'),
						'Langsung Masuk Rawat Inap'	=> $base->getLang('Langsung Masuk Rawat Inap'),
						'VACT_REF' => $base->getLang('discharged'),
						'YA'	=> $base->getLang('YA'),
						'HREF' =>'konsul_gizi1&cmd=discharged&jmid='.$jmid,
						'ERRMSG' => $this->errormsg
					));
		$this->tpl = $tpl;
		}/*}}}*/

    // {{{ sub_manage_menu_sub_menu()

    /**
     * Build sub menu for menu management.
     *
     * @param object $base an instance ob mainpage object.
     *
     * @access public
     * @author Firman Wandayandi <firman@php.net>
     * @since 2004/09/02 12:14:02
     */
    

    // }}}
    // {{{ sub_manage_menu_act_list()
    
    /**
     * Display list of menu.
     *
     * @param object $base an instance ob mainpage object.
     *
     * @access public
     * @author Firman Wandayandi <firman@php.net>
     * @since 2004/09/02 13:09:04
     */
    function sub_manage_menu_list(&$base)
    {
        $tpl = &$base->_get_tpl('konsul_gizi_list_menu.html');
        $tpl->defineDynamicBlock(array('row', 'legend_entry'));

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
                'MENU_KET'        => $base->getLang('Keterangan'),
                'MENU_STATUS'     => $base->getLang('Status makanan'),
				'Anda_yakin_akan_menghapus_data_menu' => $base->getLang('Anda yakin akan menghapus data menu'),
				
            )
        );

        $sql = "SELECT * FROM mst_menu WHERE is_del='f' ORDER BY mid, nama";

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
            while (!$res->EOF) {
                $isTersedia = $res->fields['is_tersedia'] == 't' ? true : false ;

                $tpl->assignDynamic('row', array(
                        'VMENU_ROW_BGCOLOR' => $isTersedia ? '#EEEEEE' : '#F4BBB5',
                        'VMENU_NO'          => $no,
                        'VMENU_NAMA'        => $res->fields['nama'],
                        'VMENU_HARGA'       => $this->format_money($base, $res->fields['harga']),
                        'VMENU_HARGA_P'     => $this->format_money($base, $res->fields['harga_p']),
                        'VMENU_KET'         => $res->fields['keterangan'],
                        'VMENU_STATUS'      => $res->fields['status'],
                        'VMENU_MID'         => $res->fields['mid'],
                        'SID'               => MYSID
                    )
                );

                $tpl->parseConcatDynamic('row');
                $res->moveNext();
                $no++;
            }
        } else {
            $tpl->assign('row', '');
        }

        $tpl->assign('PREVNEXT', $nav);


		$tpl->assign(array(
			'KETERANGAN'=>$base->getlang('KETERANGAN'),
			'Tidak_Tersedia'=>$base->getlang('Tidak Tersedia'),
			));
			
        $this->tpl = &$tpl;
    }

    // }}}
    // {{{ sub_manage_menu_list_deleted()

    /**
     * Display list of deleted menu.
     *
     * @param object $base an instance ob mainpage object.
     *
     * @access public
     * @author Firman Wandayandi <firman@php.net>
     * @since 2004/09/02 13:09:12
     */
    function sub_manage_menu_list_deleted(&$base)
    {
        $tpl = &$base->_get_tpl('konsul_gizi_list_menu_deleted.html');
        $tpl->defineDynamicBlock(array('row', 'rowActStatus'));

        $legend = array(
            array(
                'img'  => 'images/icon/waiting.gif',
                'desc' =>$base->getLang('Batalkan Penghapusan')
            )
        );

        $this->assignLegend($tpl, $legend);

        $tpl->assign(array(
                'MENU_TITLE_LIST' => $base->getLang('Daftar Menu yang Telah Dihapus'),
                'MENU_NO'         => $base->getLang('No.'),
                'MENU_NAMA'       => $base->getLang('Nama'),
                'MENU_HARGA'      => $base->getLang('Harga Umum'),
                'MENU_HARGA_P'    => $base->getLang('Harga Perusahaan'),
                'MENU_KET'        => $base->getLang('Keterangan'),
                'MENU_STATUS'     => $base->getLang('Status'),
				'Anda_yakin_akan_membatalkan_penghapusan_data_menu'=>$base->getLang('Anda yakin akan membatalkan penghapusan data menu')
            )
        );

        $sql = "SELECT * FROM mst_menu WHERE is_del='t' ORDER BY mid, nama";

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
            while (!$res->EOF) {
                $isTersedia = $res->fields['is_tersedia'] == 't' ? true : false ;

                $tpl->assignDynamic('row', array(
                        'VMENU_ROW_BGCOLOR' => $isTersedia ? '#EEEEEE' : '#F4BBB5',
                        'VMENU_NO'          => $no,
                        'VMENU_NAMA'        => $res->fields['nama'],
                        'VMENU_HARGA'       => $this->format_money($base, $res->fields['harga']),
                        'VMENU_HARGA_P'     => $this->format_money($base, $res->fields['harga_p']),
                        'VMENU_KET'         => $res->fields['keterangan'],
                        'VMENU_STATUS'      => $res->fields['status'],
                        'VMENU_MID'         => $res->fields['mid'],
						'BATAL'				=> $base->getlang('BATAL'),
                        'SID'               => MYSID
                    )
                );

                $tpl->parseConcatDynamic('row');
                $res->moveNext();
                $no++;
            }
        } else {
            $tpl->assign('row', '');
        }

        $tpl->assign('PREVNEXT', $nav);
        $tpl->assign('rowActStatus', '');

		$tpl->assign(array(
			'KETERANGAN'=>$base->getlang('KETERANGAN'),
			'Tidak_Tersedia'=>$base->getlang('Tidak Tersedia'),
			
			));
	
        $this->tpl = &$tpl;
    }

    // }}}
    // {{{ sub_manage_menu_act_add()

    /**
     * Handling add data menu procedure.
     *
     * @param object $base an instance ob mainpage object.
     *
     * @access public
     * @author Firman Wandayandi <firman@php.net>
     * @since 2004/09/02 13:09:21
     */
    function sub_manage_menu_act_add(&$base)
    {
        $tpl = &$base->_get_tpl('konsul_gizi_menu_add.html');

        $nama = $this->get_var('menuNama', '');
        $harga = $this->get_var('menuHarga', '');
        $harga_p = $this->get_var('menuHarga_p', '');
        $ket = $this->get_var('menuKet', '');
        $status = $this->get_var('menuStatus', '');
        $create_id = $_SESSION['userdata']->pid;

        $tersediaYa = $tersediaTidak = '';
        if ($this->get_var('menuIsTersedia', 't') == 't') {
            $tersediaYa = ' checked';
            $tersedia = 't';
        } else {
            $tersediaTidak = ' checked';
            $tersedia = 'f';
        }

        $tpl->assign(array(
                'MENU_HEADER'         => $base->getLang('Edit Menu'),
                'MENU_NAMA'           => $base->getLang('Nama'),
                'MENU_HARGA'          => $base->getLang('Harga Umum'),
                'MENU_HARGA_P'        => $base->getLang('Harga Perusahaan'),
                'MENU_KET'            => $base->getLang('Keterangan'),
                'MENU_STATUS'         => $base->getLang('Status'),
                'MENU_ISTERSEDIA'     => $base->getLang('Tersedia'),
				'TAMBAH_DATA_MENU'	  => $base->getlang('TAMBAH DATA MENU'),
                'DATA_MENU'			  => $base->getlang('DATA MENU'),
				'Simpan'			  => $base->getlang('Simpan'),
				'Batal'				  => $base->getlang('Batal'),
				'Ya'				  => $base->getlang('Ya'),
				'Tidak'				  => $base->getlang('Tidak'),
				'SID'                 => MYSID,
                'VMENU_NAMA'          => $nama,
                'VMENU_HARGA'         => $harga,
                'VMENU_HARGA_P'       => $harga_p,
                'VMENU_KET'           => $ket,
                'VMENU_STATUS'        => $status,
                'VMENU_TERSEDIA_YA'   => $tersediaYa,
                'VMENU_TERSEDIA_TDK'  => $tersediaTidak
            )
        );

        if ($this->get_var('isSubmitted', null) !== null) {
            $sql = 'INSERT INTO mst_menu('.
                      'nama, harga, harga_p, keterangan, status, is_tersedia, create_id, modify_id'.
                   ')'.
                   'VALUES('.
                        sprintf("'%s', '%s', '%s', '%s', '%s', '%s', %d, %d",
                                pg_escape_string($nama), $harga, $harga_p,
                                pg_escape_string($ket), pg_escape_string($status),
                                $tersedia, $_SESSION['userdata']->pid,
                                $_SESSION['userdata']->pid).
                   ')';
            $base->dbQuery($sql);
            
            $url = 'http://'. $_SERVER['HTTP_HOST'] . $_SERVER['PHP_SELF'].
                   '?mod=konsul_gizi_menu&cmd=manage_menu_list&'. MYSID;
            if (!headers_sent()) {
                @header('Location: ' . $url);
            }
        }

        $this->tpl = &$tpl;
    }

    // }}}
    // {{{ sub_manage_menu_act_show_edit()

    /**
     * Display edit form for data menu.
     *
     * @param object $base an instance ob mainpage object.
     *
     * @access public
     * @author Firman Wandayandi <firman@php.net>
     * @since 2004/09/02 13:10:30
     */
    function sub_manage_menu_act_show_edit(&$base)
    {
        $tpl = &$base->_get_tpl('konsul_gizi_menu_edit.html');

        $mid = $this->get_var('mid', null);
        $tpl->assign(array(
                'MENU_HEADER'     => $base->getLang('Edit Menu'),
                'MENU_NAMA'       => $base->getLang('Nama'),
                'MENU_HARGA'      => $base->getLang('Harga Umum'),
                'MENU_HARGA_P'    => $base->getLang('Harga Perusahaan'),
                'MENU_KET'        => $base->getLang('Keterangan'),
                'MENU_STATUS'     => $base->getLang('Status'),
                'MENU_ISTERSEDIA' => $base->getLang('Tersedia'),
				'DATA_MENU'		=> $base->getLang('DATA MENU'),
				'EDIT_DATA_MENU'=> $base->getLang('EDIT DATA MENU'),
				'Ya'=> $base->getLang('Ya'),
				'Tidak'=> $base->getLang('Tidak'),
				'Simpan'=> $base->getLang('SIMPAN'),
				'Tutup'=> $base->getLang('TUTUP'),
                'SID'             => MYSID
            )
        );

        $fields = array(
            'nama'        => '',
            'harga'       => '',
            'harga_p'     => '',
            'keterangan'  => '',
            'status'      => '',
            'is_tersedia' => ''
        );

        if ($mid !== null) {
            $sql = sprintf('SELECT nama, harga, harga_p, keterangan, status, is_tersedia '.
                           'FROM mst_menu WHERE mid=%d', (int)$mid);
            $res = $base->dbQuery($sql);

            if ($res && !$res->EOF) {
                $fields = $res->fetchRow();
            }
        }

        $tersediaYa = $tersediaTidak = '';
        if ($fields['is_tersedia'] == 't') 
        {
            $tersediaYa = ' checked';
        } 
        else 
        {
            $tersediaTidak = ' checked';
        }

        $tpl->assign(array(
                    'VMENU_CMD'           => 'menu_act_edit',
                    'VMENU_MID'           => $mid,
                    'VMENU_NAMA'          => $fields['nama'],
                    'VMENU_HARGA'         => number_format($fields['harga'],0,',',''),
                    'VMENU_HARGA_P'       => number_format($fields['harga_p'],0,',',''),
                    'VMENU_KET'           => $fields['keterangan'],
                    'VMENU_STATUS'        => $fields['status'],
                    'VMENU_TERSEDIA_YA'   => $tersediaYa,
                    'VMENU_TERSEDIA_TDK'  => $tersediaTidak
            )
        );

        $this->tpl = &$tpl;
        
    }

    // }}}
    // {{{ sub_manage_menu_act_edit()

    /**
     * Handling data menu editing.
     *
     * @param object $base an instance ob mainpage object.
     *
     * @access public
     * @author Firman Wandayandi <firman@php.net>
     * @since 2004/09/02 13:10:36
     */
    function sub_manage_menu_act_edit(&$base)
    {
        $this->sub_manage_menu_act_show_edit($base);
        $tpl = &$this->tpl;

        $mid = $this->get_var('menuMid', '');
        $nama = pg_escape_string($this->get_var('menuNama', ''));
        $harga = $this->get_var('menuHarga', '');
        $harga_p = $this->get_var('menuHarga_p', '');
        $ket = pg_escape_string($this->get_var('menuKet', ''));
        $status = pg_escape_string($this->get_var('menuStatus', ''));
        $modify_id = $_SESSION['userdata']->pid;

        $tersediaYa = $tersediaTidak = '';
        if ($this->get_var('menuIsTersedia', 't') == 't') {
            $tersediaYa = ' checked';
            $tersedia = 't';
        } else {
            $tersediaTidak = ' checked';
            $tersedia = 'f';
        }

        if ($mid != '') {
            $sql = 'UPDATE mst_menu ' .
                   'SET ' .
                      "nama='$nama', harga=$harga, harga_p=$harga_p, keterangan='$ket', " .
                      "status='$status', is_tersedia='$tersedia', ".
                      "modify_id=$modify_id, modify_time=now()" .
                   "WHERE mid=$mid";

            $base->dbQuery($sql);
            $actStatusMsg = 'Data telah disimpan.';
        }

        $tpl->assign(array(
                    'VMENU_MID'           => $mid,
                    'VMENU_NAMA'          => $nama,
                    'VMENU_HARGA'         => $harga,
                    'VMENU_HARGA_P'       => $harga_p,
                    'VMENU_KET'           => $ket,
                    'VMENU_STATUS'        => $status,
                    'VMENU_TERSEDIA_YA'   => $tersediaYa,
                    'VMENU_TERSEDIA_TDK'  => $tersediaTidak
            )
        );
        die("<script language=\"javascript\">window.opener.location.replace('?mod=konsul_gizi_menu&cmd=manage_menu_list&".MYSID."');window.close();</script>");
    }

    // }}}
    // {{{ sub_manage_menu_act_delete()

    /**
     * Handle data menu deleting (just update is_del = 't').
     *
     * @param object $base an instance ob mainpage object.
     *
     * @access public
     * @author Firman Wandayandi <firman@php.net>
     * @since 2004/09/02 13:10:42
     */
    function sub_manage_menu_act_delete(&$base)
    {
        $mid = $this->get_var('mid', null);

        if ($mid !== null) {
            $sql = sprintf("UPDATE mst_menu SET is_del='t', modify_id=%d WHERE mid=%d",
                           $_SESSION['userdata']->pid, $mid);
            $base->dbQuery($sql);
            $url = 'http://'. $_SERVER['HTTP_HOST'] . $_SERVER['PHP_SELF'].
                   '?mod=konsul_gizi_menu&cmd=manage_menu_list&'. MYSID;
            if (!headers_sent()) {
                @header('Location: ' . $url);
            }
        }
    }

    // }}}
    // {{{ sub_manage_menu_act_cancel_delete()

    /**
     * Handling cancel deleting data menu (just update is_del = 'f').
     *
     * @param object $base an instance ob mainpage object.
     *
     * @access public
     * @author Firman Wandayandi <firman@php.net>
     * @since 2004/09/02 13:10:47
     */
    function sub_manage_menu_act_cancel_delete(&$base)
    {
        $mid = $this->get_var('mid', null);

        if ($mid !== null) {
            $sql = sprintf("UPDATE mst_menu SET is_del='f', modify_id=%d WHERE mid=%d",
                           $_SESSION['userdata']->pid, $mid);
            $base->dbQuery($sql);
            $url = 'http://'. $_SERVER['HTTP_HOST'] . $_SERVER['PHP_SELF'].
                   '?mod=konsul_gizi_menu&cmd=manage_menu_list_deleted&'. MYSID;
            if (!headers_sent()) {
                @header('Location: ' . $url);
            }
        }
    }
	
	
	function sub_daftar_makan_dokper($base)
	{
		$tpl = $base->_get_tpl('daftar_makan_dokper.html');
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		
		// tgl search
		$d=$this->get_var('d');
		if ($d) $m=$this->get_var('m');
		if (!$d)	$d=date("d");
		if ($m) $y=$this->get_var('y');
		if (!$m)	$m=date("m");
		if ($y) $tgl_reg=$y.'-'.$m.'-'.$d;
		if (!$y)	$y=date("Y");
		$tgl = $y.'-'.$m.'-'.$d;
		
		$sql = "select a.idmak, c.name_real, a.tanggal
				from makanan a
					 left join regpatient b on (a.regpid=b.regpid)
					 left join person c on (c.pid=b.pid)
				--where c.pid<0";
		$sql = "SELECT a.idmak,c.name_real,a.tanggal,d.jumlah,e.nama,e.harga
			FROM makanan a
			LEFT join person c on (c.pid=a.doc_id)
			LEFT join makanan_d d on (d.idmak=a.idmak)
			LEFT join mst_menu e on (e.mid=d.mid)
			WHERE c.pid<0 and d.is_employee = 'TRUE' and date(a.tanggal) = '".$tgl."' 
			
			";
			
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
			'Pilih_tanggal'=>$base->getLang('Pilih tanggal'),
			'Pilih'=>$base->getLang('pilih'),
			'Delete_Pesan_Makanan'=>$base->getLang('Delete Pesan Makanan'),
			'Hapus_data_ini'=>$base->getLang('Hapus data ini'),
			'SID'		=>	MYSID
		));
		
		$this->tpl = $tpl;
	}
	
	function sub_daftar_makan_dokper_edit($base)
	{		
		//unset($_SESSION['makanan']);
		$tpl = $base->_get_tpl('daftar_makan_dokper_edit.html');
		$tpl->defineDynamicBlock(array('row','rew'));
		$regpid = $this->get_var('regpid');		
		$keydok = $this->get_var('keydok');
		$dp = new dateparse;
						
		// MENU sementara ------------------------------------------
		#unset($_SESSION['makanan']);
		#print_r($_SESSION['makanan']);
		$no = 1;
		if(empty($_SESSION['makanan']))
		{
			$tpl->assign('rew' , '<tr bgcolor="#CCCCCC" align="center"><td colspan="10">'.$base->getLang('Menu belum dipilih').'</td></tr>');
			$tpl->assign('SAVE' , '');
		}
		if(!empty($_SESSION['makanan']))
		{
			foreach($_SESSION['makanan'] as $k => $v)
			{
				$sql = "SELECT * FROM mst_menu WHERE mid=".$v['mid'];
				$rs = $base->dbQuery($sql);
				
				$tpl->assignDynamic('rew',array(
					'VNO'		=> $no,
					'VMID'		=> $v['mid'],
					'VMAK'		=> $rs->fields['nama'],
					'VJML'		=> $v['jml'],
					'VHARGA_S'	=> $rs->fields['harga'],
				));
				$tpl->parseConcatDynamic('rew');
				$no++;
			}
			$tpl->assign('SAVE' , '<input type="submit" name="Submit" value="'.$base->getLang('Simpen').'" class="buttons" onclick="return window.confirm(\''.$base->getLang('Simpan Pesanan Makanan').' ?\');">');
		}
		// ----------------------------------------------------------
				
		$tpl->assign(array(
			'KEYDOK'	=> $keydok,
			'REGPID'	=> $regpid,
			'Tambah_Menu/Makanan'=>$base->getLang('Tambah Menu'),
			'Dokter'=>$base->getLang('Dokter'),
			'Menu'=>$base->getLang('Menu'),
			'Makanan'=>$base->getLang('Makanan'),
			'Jumlah'=>$base->getLang('Jumlah'),
			'Harga_Satuan'=>$base->getLang('Harga Satuan'),
			'Tambah_ke_List'=>$base->getLang('Tambah ke List'),
			'SID'		=> MYSID,
		));
		$this->tpl = $tpl;
	}
	
	function sub_dokper_list($base)
	{
		#$base->db->debug = true;
		$tpl = $base->_get_tpl('pr_select_dokper.html');
    	$tpl->defineDynamicBlock(array('row'));
		
		$keyw = strtolower($this->get_var('keydok',''));
		$sql = "SELECT name_real,pid FROM person WHERE is_dead='f' and lower(name_real) like '%%{$keyw}%%'
		and ((is_doctor='t') or (is_nurse='t'))";
		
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
		{
			$tpl->assign('PREVNEXT','');
		}

		if ($rs->EOF)
		{
		  $tpl->assign('row','<tr><td colspan="4" bgcolor="#E0E4E4" align="center"><B>Item Tidak Tersedia !</B></td></tr>');
		}
		while (!$rs->EOF)
		{
			$tpl->AssignDynamic('row', array(
				'VITEM' 	=> $rs->fields['name_real'] ,
				'VREGPID'  	=> $rs->fields['pid'],		
				'SID'   	=> MYSID,
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		
		$tpl->assign(array(
		'Nama_Item'=>$base->getLang('nama item'),
				'Tutup'	=>$base->getLang('Tutup')
				));
    	$this->tpl = $tpl;
	}
	
	function sub_makanan_act_add_tmp($base)
	{	
		$regpid = $this->get_var('regpid');
		$keydok = $this->get_var('keydok');
		$idmak = $this->get_var('idmak');		
		$mid = $this->get_var('tmp_mid');
		$jml = $this->get_var('tmp_jml');		
		$_SESSION['makanan'][] = array('mid'=>$mid,'jml'=>$jml);		
		die("<script language='javascript'>window.location.replace('?mod=konsul_gizi&cmd=daftar_makan_dokper_edit&regpid=".$regpid."&keydok=".$keydok."&".MYSID."');</script>");
	}
	
	function sub_makanan_list($base)
	{
		$tpl = $base->_get_tpl('pr_select_menu.html');
    	$tpl->defineDynamicBlock(array('row'));
		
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
		{
			$tpl->assign('PREVNEXT','');
		}

		if ($rs->EOF)
		{
		  $tpl->assign('row','<tr><td colspan="4" bgcolor="#E0E4E4" align="center"><B>'.$base->getLang('Item Tidak Tersedia').' !</B></td></tr>');
		}
		while (!$rs->EOF)
		{
			$tpl->AssignDynamic('row', array(
				'VITEM' 	=> $rs->fields['nama'] ,
				'VMID'  	=> $rs->fields['mid'],
				'VREGPID'	=> $this->get_var('regpid'),
				'VPID'  	=> $this->get_var('pid'),
				'VIDMAK'	=> $this->get_var('idmak'),
				'SID'   	=> MYSID,
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		$tpl->assign(array(
			'Nama_Item'=> $base->getLang('nama item'),
			'Tutup'=> $base->getLang('tutup'),
			'Pilih'	=> $base->getLang('Pilih'),
			));
    	$this->tpl = $tpl;
	}
	
	function sub_daftar_makan_dokper_edit_act($base)
	{
		//$base->db->debug = true;
		$dokper = $this->get_var('dokper');		
		$mid = $this->get_var('mid');
		$jml = $this->get_var('jml');
		
		$idmak = $base->dbGetOne("SELECT nextval('makanan_idmak_seq')");
		
		
		$record['idmak'] 	= $idmak;
		$record['doc_id'] 	= $dokper;
		$record['create_id'] = $_SESSION['userdata']->pid;
		$record['modify_id'] = $_SESSION['userdata']->pid;
		$sql = "SELECT * FROM makanan WHERE 1=2";
		$rs  = $base->dbQuery($sql);
		$sqli[] = $base->db->getInsertSql($rs, $record);
		
		
		$sql = "SELECT * FROM makanan_d WHERE 1=2";
		$rs  = $base->dbQuery($sql);
		foreach($mid as $k => $v)
		{
			$rec['is_employee'] 	= 'TRUE';
			$rec['is_billing'] 	= '';
			$rec['idmak'] 	= $idmak;
			$rec['mid']		= $v;
			$rec['jumlah']	= $jml[$k];
			$rec['create_id'] = $_SESSION['userdata']->pid;
			$rec['modify_id'] = $_SESSION['userdata']->pid;
			$sqli[] = $base->db->getInsertSql($rs, $rec); 
		}
		
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		foreach($sqli as $k => $v)
		{
			$ok = $base->dbQuery($v);
			if(!$ok) 
			{
				break;
				$base->db->rollBackTrans();
				unset($_SESSION['makanan']);
			}
		}
		if($ok)
		{
			$base->db->commitTrans();
			unset($_SESSION['makanan']);
		}
		//die();
		die('<script language="javascript">
				window.opener.location.reload();window.close();
			</script>');
	}
	
	function sub_daftar_makan_dokper_delete($base)
	{
		$idmak = $this->get_var('idmak');		
		$sqld[] = "DELETE FROM makanan_d WHERE idmak=".$idmak;
		$sqld[] = "DELETE FROM makanan WHERE idmak=".$idmak;
		
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		foreach($sqld as $k => $v)
		{
			$ok = $base->dbQuery($v);
			if(!$ok) 
			{
				break;
				$base->db->rollBackTrans();
			}
		}
		if($ok)
		{
			$base->db->commitTrans();
		}
		die('<script language="javascript">
			window.location.replace(\'?mod=konsul_gizi&cmd=daftar_makan_dokper&'.MYSID.'\');
			</script>');
	}

    // }}}
}
