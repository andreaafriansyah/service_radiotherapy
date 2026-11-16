<?php
/**
 * @author ary  
 * Updated: Tue, Oct 05, 2004 14:35:33, Firman Wandayandi <firman@php.net>
*/
loadClass('navbar.teranavbar');
loadClass('dateparse'); 
loadClass("calendar_jl");
class perjanjian extends modules
{
	var $tpl = "";
	var $modname = "Customer Service";
	var $pesan = "";
	
	//parameter 'base' is a caller class that extends base class
    function perjanjian(&$base,$submenu="")/*{{{*/
	{
    if (!defined("BASE_LOADED")) die("perjanjian: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("perjanjian: no submenu '$submenu' function");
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
    else return $this->sub_search($base);
  }/*}}}*/
  
  function sub_search_new($base)
  {
  	$tpl = $base->_get_tpl('search_perjanjian_new.html');
	$dp = new dateparse;
	
    	$tpl->assign(array(
          'AHREF'   => '?' . MYSID,
          'NAMA'    => 'Nama',
          'ALAMAT'  => 'Alamat',
		  'PASIEN_BEBAS'	=> $base->getLang('Pasien Bebas'),
		  '(Contoh:21-12-1998)'=>$base->getLang('(Contoh:21-12-1998)'),
		  'Tgl.Lahir'		=>$base->getLang('tanggal lahir'),
		  'No.HP'			=>$base->getLang('no hp'),
		  'Tanggal'			=> $base->getLang('Tanggal'),
          'FIND'    => '&nbsp;'.$base->getLang('Cari').'&nbsp;',
          'HIDDEN'  => "<input type=hidden name=mod value='patient_search_admission'><input type='hidden' name='cmd' value='admission'>",
          'TITLE'   => $base->getLang('Cari Pasien Untuk Reservasi Poliklinik'),
		  
	));

    $this->tpl = $tpl;	
  }

	
 function sub_search($base)/*{{{*/
  {  	
    $_SESSION['janji'] = '';
    unset($_SESSION['janji']);

    $tpl = $base->_get_tpl('search_perjanjian.html');

    $tpl->assign(array(
		'AHREF'   		=> '?' . MYSID,
		'SID'			=>MYSID,
		'NAMA'   	 	=> $base->getLang('Nama'),
		'ALAMAT'  		=> $base->getLang('Alamat'),
		'NEW'			=> $base->getlang('Pasien Baru'),	 	
		'NEW_KEL'		=> 'Pasien Baru Versi Kel',
		'FIND'    		=> '&nbsp;'.$base->getLang('Cari').'&nbsp;',
		'HIDDEN'  		=> "<input type=hidden name=mod value='perjanjian_list'>",
		'SID'			=>	MYSID,
		
		'No.HP'			=>	$base->getLang('No. HP'),
		'Tgl.Lahir'		=>	$base->getLang('Tgl. Lahir'),
		'(Contoh:21-12-1998)'	=>	$base->getLang('(Contoh:21-12-1998)'),
		
		'TITLE'   => $base->getLang('Cari Pasien untuk reservasi')));

    $this->tpl = $tpl;
  }/*}}}*/
 
 function sub_list($base)/*{{{*/
  {  	
   $d = new DateParse;
    $tpl = $base->_get_tpl('patient_list.html');
    $tpl->defineDynamicBlock('row');
	
	$dbirth =  explode("-",$this->Q['date_birth']);
	$date_birth = @intval($dbirth[2])."-".@intval($dbirth[1])."-".@intval($dbirth[0]);
	
	//pencarian nama minimal 3 huruf
	//if ($this->get_var('pid') == '' && strlen($this->get_var('keyword1'))<3)
	//{
	if($nama!='') {
		if (strlen($nama)<3){	
	  		$pid = -9999999;
	  		$serrmsg = ("<br>ERROR:".$base->getLang('Pencarian berdasar nama minimal harus 3 huruf').".<br>");		  
	  		die('<script language="javascript">
				alert(\''.$base->getLang('Pencarian berdasar nama minimal harus 3 huruf').'.\');
				window.location.replace(\'?mod=perjanjian&'.MYSID.'\');
			</script>');		  
		}
	}
	#$base->db->debug = true;
    //from admission search
    if (isset($this->Q['pid']))
    {
      $pid = preg_replace("/\D/","",$this->Q['pid']); //change this to reflect medrec numbering format
      $keyword1 =  rtrim(strtolower($this->Q['keyword1']));
      $keyword2 =  rtrim(strtolower($this->Q['keyword2']));

      $sql = "SELECT pid,name_real,name_marga, date_birth
	  				,birth_place,sex,addr_str1, ifirm_id, old_rm,COALESCE(mobile_nr,mobile_nr1) as no_hp,nat_id_nr as nik
	  		  FROM person WHERE ";
      $sql.= " is_doctor='f' AND is_nurse='f' AND is_emp='f' AND pid > 1";
      
      if($pid !='')
      {
        $chars = preg_split('//', $pid, -1, PREG_SPLIT_NO_EMPTY);
        foreach($chars as $k=>$v)
        {
          if($v>0)
          {
            $pid=substr($pid,$k);
            break;
          }
        }
        $sql.=" AND pid='$pid'";
      }
      	if($keyword1 != '')
        	$sql.=" AND ((LOWER(name_real) LIKE '%%{$keyword1}%%') OR (LOWER(name_marga) LIKE '%%{$keyword1}%%'))";
      	if ($keyword2 != '')
        	$sql.=" AND (LOWER(addr_str1) LIKE '%%{$keyword2}%%')";
      	if ($keyword3 != '')
        	$sql.=" AND ((LOWER(mobile_nr) LIKE '%%{$keyword3}%%') OR (LOWER(ph_nr) LIKE '%%{$keyword3}%%'))";
	if (!empty($this->Q['date_birth']))
	  	$sql .=" AND (date(date_birth)='".$date_birth."')";
    }
  $sql .=" AND COALESCE(merge_pid,0) = 0";  
  $sql .=($sortby=$this->get_var('sortby')!='')?" ORDER BY ".$this->get_var('sortby'):" ORDER BY pid";
  
  // to get incoming url
  $link = "?";
    foreach($this->Q as $k => $v)
  {
    $link .= $k."=".$v."&";
  }

    $tpl->Assign(array(
    'TITLE' => $base->getLang('Hasil pencarian pasien'),
    'ACT_BYNAMA'  => $link."sortby=LOWER(name_real)",
    'ACT_BYNORM'  => $link."sortby=pid",
	'No.RM'			=>$base->getLang('no.rm'),
	'Nama'			=>$base->getLang('Nama'),
	'Alamat'		=>$base->getLang('Alamat'),
	'Tempat,Tgl_Lahir'=>$base->getLang('Tempat, Tgl Lahir'),
	'Penjamin'		=>$base->getLang('Penjamin'),
  ));
	
		// for PREVNEXT 
    $rss= $base->db->Execute($sql);
		$count_row= $rss->RecordCount();

		$p = new TeraNavbar($base);
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$l= "";
		$links = $p->getlinks("all","on");

	if ($rs->recordCount() == 1) // by pass ke data user
    {
			$dead = $base->dbGetOne("SELECT reg_status FROM regpatient WHERE pid=".$rs->fields['pid']." AND reg_status='dead'");
			if (!$dead){				
				die("<script language=\"javascript\">window.location.replace('?mod=perjanjian_baru&pid={$rs->fields['pid']}&cmd=janji_baru&".MYSID."');</script>");
				$this->Q['pid'] = $rs->fields['pid'];
				$this->Q['cmd'] = 'view_detail';
				
				return $this->sub_patient_detail($base);
			}
			else
			{
	  		die('<script language="javascript">
				alert(\''.$base->getLang('Data tidak ditemukan').'.\');
				window.location.replace(\'?mod=perjanjian&'.MYSID.'\');
				</script>');		  		
			}
    }	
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

			if ($rs->EOF)
			{
				$tpl->Assign('row','<tr><td colspan=10><center>'.$base->getLang('Data Tidak Ditemukan').'</center></td></tr>');
			}
	

    while (!$rs->EOF)
    {
      $penjamin = ($rs->fields['ifirm_id'] == '')? '-':$base->dbGetOne('SELECT ifirm_name FROM insurance_firm WHERE ifirm_id='.$rs->fields['ifirm_id']);
      
      $tpl->assignDynamic('row', array(
      	'VNORM'   => $this->get_medical_record_id($rs->fields['pid']),
				'VOLDRM'	=> ($rs->fields['old_rm']=='') ? '-' : $rs->fields['old_rm'],
				'HREF'    => "?mod=perjanjian_baru&pid={$rs->fields['pid']}&cmd=janji_baru&".MYSID."",
				'VSEX'    => $this->get_sex_image($rs->fields['sex']),
        'NAMA'     => ucwords($rs->fields['name_real']),
        'NAMA2'     => ucwords($rs->fields['name_marga']),
        'SEX'      => $base->getLang($this->get_sex($rs->fields['sex'])),
        'ALAMAT'   => "&nbsp;". $rs->fields['addr_str1'],
        'BPLACE'   => "&nbsp;". $rs->fields['birth_place'],
        'BIRTH'    => "&nbsp;". $d->isodate2date($rs->fields['date_birth']),
        'PENJAMIN' => $penjamin,
				'NIK' 		 => $rs->fields['nik'],
				'NOTELP'	 => $rs->fields['no_hp'],
				'VPID'		 => $rs->fields['pid'],
        //'PILIH'    => "<a href='?mod=perjanjian_baru&pid={$rs->fields['pid']}&cmd=janji_baru&".SID."'>".$base->getLang('Pilih')."</a>"
	   ));
        
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }

	$this->tpl = $tpl;
  }/*}}}*/
  
  /** lihat ketersediaan */
  function sub_view_occupation($base)/*{{{*/
  {
    $tpl  = $base->_get_tpl('view_room_perjanjian.html');
		$tpl->defineDynamicBlock('row');

		$colisi[0] = 'class="yellow"';
		$colisi[1] = '';
		$colisi[2] = 'class="green"';
		$colisi[3] = 'class="pink"';
		$colisi[4] = 'class="blue"';	
		
	$exp_date = date("Y-m-d",mktime(0,0,0,date("m"),date("d")+@intval($this->get_var('exp_date')),date("Y")));
    $hcid = @intval($this->P['hcid']);
    if (!$hcid) $hcid = @intval($this->Q['hcid']);
    if (!$hcid) $hcid = @intval($base->dbGetOne("SELECT MIN(hcid) FROM hotel_class WHERE is_temp_closed='f'"));
    
    $sql = "SELECT class_name,hcid FROM hotel_class WHERE is_temp_closed='f' AND status <> '2' ORDER BY hcid";
    $rs2 = $base->dbquery($sql);
    

		//static assign
    $tpl->Assign(array(
        'KETERSEDIAAN_KAMAR_UNTUK_KELAS'   	=> $base->getLang('Ketersediaan Kamar untuk kelas'),
        'RUANG_/_KAMAR'   					=> $base->getLang('Ruang'),
        'NO._TEMPAT_TIDUR'   				=> $base->getLang('No Tempat Tidur'),
        'NAMA_PASIEN'   					=> $base->getLang('Nama Pasien'),
        'KET'   							=> $base->getLang('Ket'),
		'HREF'								=> 'hotelservice_perjanjian_view',
        'JENIS_KELAMIN'   					=> $base->getLang('Jenis Kelamin'),
        'NO_PASIEN'   						=> $base->getLang('No. Pasien'),
        'PILIH'   							=> $base->getLang('Lihat'),
		'Pasien sudah masuk kamar'			=> $base->getLang('Pasien sudah masuk kamar'),
		'Tutup'								=> $base->getLang('Tutup'),
        'Pasien_sudah_masuk_kamar'	     	=> $base->getLang('Pasien sudah masuk kamar'),
        'Kamar_tidak_bisa_ditempati'		=> $base->getLang('Kamar tidak bisa ditempati'),
        'Pasien_belum_masuk_kamar'			=> $base->getLang('Pasien belum masuk kamar'),
        'Pasien_titipan'					=> $base->getLang('Pasien titipan'),
		'Kamar tidak bisa ditempati'		=> $base->getLang('Kamar tidak bisa ditempati'),
		'Pasien belum masuk kamar'			=> $base->getLang('Pasien belum masuk kamar'),
		'Pasien titipan'					=> $base->getLang('Pasien titipan'),
		'No. Reg'							=> $base->getLang('No. Registrasi'),
		'exp_date'							=> $this->get_var('exp_date'),
        'ROOM_CLASS'  						=> $rs2->getMenu2('hcid',$hcid,false,false,0,'class="textbox"  onChange="submit();"')
        ));

		$sql = "SELECT 
							d.regpid,d.name_real,d.name_marga,d.sex,
							a.is_temp_closed AS class_closed,
							d.is_in_dept,
							a.class_name,
							d.is_differ,
							b.is_temporary_closed AS room_closed,b.room_prefix,b.hrid,b.room_nr,
							c.is_temporary_closed AS bed_closed,c.hbid,c.status,c.bed_nr,c.description,c.is_booked,a.hcid, c.patient_in
						FROM hotel_class a,hotel_room b, hotel_bed c
						
						LEFT JOIN (
						  SELECT f.pid,f.sex,f.name_real,f.name_marga,g.regpid,g.current_bed_nr,g.is_inpatient,g.is_in_dept,g.is_differ 
						  FROM person f,regpatient g 
						  WHERE f.pid=g.pid AND g.is_discharged='f' AND g.parent_regpid IS NULL  AND g.is_inpatient='t' AND g.current_bed_nr IS NOT NULL
						) d ON d.current_bed_nr=c.hbid AND c.is_booked='t'
						
						WHERE a.hcid=$hcid AND a.hcid=b.hcid AND b.hrid=c.hrid AND a.is_temp_closed='f' AND b.is_temporary_closed='f' AND c.is_temporary_closed='f' AND b.is_del='f' AND c.is_del='f'
						ORDER BY c.hrid,c.bed_nr";
							
		$rs = $base->dbquery($sql);
#echo "$sql";

		if ($rs->EOF)
		{
			$tpl->assign('row','');
		}
		$roompre=''; $roomnr='';
		while (!$rs->EOF)
		{
			if ($rs->fields['regpid'] != '') //booked
			{
				if ($rs->fields['is_in_dept']=='t') 
				{
					$col = ($rs->fields['is_differ']=='t')?4:0;
					$status = $base->getLang('Terisi');
				}
				else
				{
					$col = 2;
					$status = $base->getLang('Booked');
				}
				$img = '<img src="images/icon/'. $this->get_sex_image($rs->fields['sex']) .'" align="absmiddle" border="0" alt="'.$base->getLang($this->get_sex($rs->fields['sex'])).'">';
				$noreg = $this->get_admit_id($rs->fields['regpid']);
			}
			else
			{
				$col = 1;
				$img = '';
				$noreg='';
				$status = '<a href="#" onClick="dopilih_kamar(\''.$rs->fields['class_name'].'\',\''.$rs->fields['room_prefix'].' '.$rs->fields['room_nr'].'\','.$rs->fields['hrid'].','.$rs->fields['hbid'].','.$rs->fields['hcid'].');window.close();"><img src="images/icon/en_assign_here.gif" width="105" height="16" border="0"></a>';
			}
			if (($roompre==$rs->fields['room_prefix'])&&($roomnr==$rs->fields['room_nr'])) 
			{
				$room_no='';
			}
			else
			{
				$room_no="{$rs->fields['room_prefix']} {$rs->fields['room_nr']}";
				$roompre=$rs->fields['room_prefix']; $roomnr=$rs->fields['room_nr'];
			}
			// utk status lockin
			if ($rs->fields['bed_closed']=='t') // lockin
			{
				$col = 3;
				$status = $base->getLang('Lockin');
			}		
            
            //icep 190613
            // utk status bed belum bisa dipakai
			if ($rs->fields['is_booked']=='t' && $rs->fields['regpid'] == NULL) // lockin
			{
				$col = 3;
				$status = '';
			}	
			
			// haekal
			// modified by dadan : status booked jgn keterusan. ada batasnya.
			$sqp = "select peid,nama,pid,sex 
							from perjanjian 
							where hcid=".$rs->fields['hcid']." 
										and hrid=".$rs->fields['hrid']."
										and hbid=".$rs->fields['hbid']." 
										and hcid is not null
										and date(tgl_janji) >= date(now())";
			#echo $sqp;
			$rp = $base->dbQuery($sqp);
			
			if($rp->fields['peid'] != '')  //booked by perjanjian
			{
				$col = 2;
				$status = $base->getLang('Booked');	
				$rs->fields['name_real'] = $rp->fields['nama'];					
				$rs->fields['sex'] = $rp->fields['sex'];
				//$noreg = $this->get_admit_id($rp->fields['regpid']);
			}
            
            //icep 190613
            if($colisi[3]){
                //pasien sudah dipulangkan di kasir, tapi kamar belum dibereskan
                //jika kamar yang terisi, trus pasiennya dibatalkan regitrasinya maka status tidak akan masuk sini, status langsung "assign here"
                // status masuk sini jika kamar terisi, trus pasien di pulangkandi kasir
				if($rs->fields['patient_in']=='t')
                    $img_empty='<a href="?mod=hotelservice_bed_ussage&regpid='.$regpid.'&hbid='.$rs->fields['hbid'].'&patient_in=f&'.MYSID.'" onClick="'.$jsalert.' NewWindow(this.href,\'Bed\',600,300,\'yes\'); return false;">Pasien siap pulang (lunas) tapi masih di kamar</a>';
                else
                    $img_empty='<a href="?mod=hotelservice_bed_ussage&regpid='.$regpid.'&hbid='.$rs->fields['hbid'].'&'.MYSID.'" onClick="'.$jsalert.' NewWindow(this.href,\'Bed\',600,300,\'yes\'); return false;">Belum Siap Ditempati</a>';
            }
			else
            {
                if($rs->fields['patient_in']=='t')
                    $img_empty='<a href="?mod=hotelservice_bed_ussage&regpid='.$regpid.'&hbid='.$rs->fields['hbid'].'&patient_in=f&'.MYSID.'" onClick="'.$jsalert.' NewWindow(this.href,\'Bed\',600,300,\'yes\'); return false;">Pasien siap pulang (lunas) tapi masih di kamar</a>';
                else
                    $img_empty="";
            }
									
			$tpl->assignDynamic('row', array(
					'ROOMNO'   => $room_no,
					'BEDNO'    => "{$rs->fields['bed_nr']} ",
					'SEXIMG'   => $img,
					'SEX'      => $base->getLang($this->get_sex($rs->fields['sex'])),
					'NOREG'    => $noreg,
					'NAMA'     => $rs->fields['name_real'].' '.$rs->fields['name_marga'],
					'VKET'     => $rs->fields['description'] . "&nbsp;",
					'BGCOL'    => $colisi[$col],
					//'STATUS'   => $status
                    'STATUS'   => (empty($status))?$img_empty:$status,//icep 190613
					));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}

    $this->tpl = $tpl;

  }/*}}}*/
function _janji_ok($base,&$tpl) {
		$oaid = '';
		$rs_tipean 	= $base->dbquery("SELECT oa_name, oaid FROM or_anastesi ORDER BY oa_name");
		$CBTIPE_ANAS	= $rs_tipean->getMenu2('oaid',$oaid,true,false,0," id='oaid' class='textbox' ");
		
		$or_tdk = '';
		$rs_or_tdk = $base->dbquery("SELECT b.nama||' - '||a.tdkname as tdkname,a.otdkid FROM or_tindakan a, or_jenis b WHERE a.orjid = b.orjid ORDER BY tdkname");
		$CBTINDAKAN = $rs_or_tdk->getmenu2('or_tdk', $or_tdk,true,false,0,' id="or_tdk" class="textbox" ');
		
		$dok_or_op = '';
		$rs_dr_or = $base->dbquery("SELECT nama,pid FROM list_dokter ORDER BY nama");
		$CBDR_OPERATOR = $rs_dr_or->getmenu2('dok_or_op',$dok_or_op,true,false,0,'id="dok_or_op" class="textbox"');
		
		$doc_or_anas = '';
		$rs_dr_anas = $base->dbquery("SELECT nama,pid FROM list_dokter WHERE empid IN (SELECT empid FROM doctor_dept WHERE did = 66) ORDER BY nama");
		$CBDR_ANAS = $rs_dr_anas->getmenu2('dok_or_anas', $doc_or_anas,true,false,0,'id="dok_or_anas" class="textbox"');
		
		$tpl->assign(array(
			'CBTIPE_ANAS'	 => $CBTIPE_ANAS,
			'CBTINDAKAN'     => $CBTINDAKAN,
			'CBDR_OPERATOR'  => $CBDR_OPERATOR,
			'CBDR_ANAS' 	 => $CBDR_ANAS,
		));
		
		$this->tpl = $tpl;
	}
   function sub_janji_baru($base)/*{{{*/
	{
		//$base->db->debug = true; # DEBUG
//die('tes');
		$tpl = $base->_get_tpl('perjanjian_form.html');
		$tpl->defineDynamicBlock('rawat');
		$tpl->defineDynamicBlock('poli');
		$tpl->defineDynamicBlock('tom');
		$tpl->defineDynamicBlock('ok');
		$tpl->defineDynamicBlock('row_lab'); # perj_lab
		$tpl->defineDynamicBlock('row_rad'); # perj_lab
		$d = new DateParse();
		$lay=$this->get_var('lay');
		$peid=$this->get_var('peid');
		$from_poli=$this->get_var('from_poli');
		if($peid) {
				$this->Q['pid'] = $base->dbGetOne("SELECT pid FROM perjanjian WHERE peid = $peid");
				if($this->Q['pid']==0) $this->Q['pid'] = 'NULL';
		}
		$pid=$this->get_var('pid', 'NULL');
		$regpid=$this->get_var('regpid');
		
        $sqlri = "select count(*) from regpatient a
                where a.is_inpatient = true
                and a.pid = $pid
                and a.bill_status <> 2
                and a.is_discharged = false";
		// $this->myprint_r($sqlri);
        // $hasilri = $this->get_var($base->dbGetOne($sqlri),0);
		$hasilri = $base->dbGetOne($sqlri);
        
        //add cv 151116
        $doc_id_ri = $this->get_var('doc_id_ri');
        $rs_dr_ri 	= $base->dbquery("SELECT nama,pid FROM list_dokter WHERE is_discharged='f' ORDER BY nama");
        $cb_dr_ri  = $rs_dr_ri->getmenu2('doc_id_ri',$doc_id_ri,true,false,0,'id="doc_id_ri" class="textbox" ');

		$use_konsol  = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'use_konsol'");

		LoadClass('modules.konsolidasi');
		$console = new konsolidasi($base);
		if($use_konsol == 't'){
			$initial_site = $base->dbGetOne("SELECT data from configs_rs WHERE confname = 'inisial_site'");
			$site_initial = $this->get_var('site_initial', $initial_site, 'txt');
			$site_sid = $this->get_var('site_sid', null, 'int');
	
			$is_get_from_console = true;
			if($site_initial == null || $site_initial == '' || $initial_site == $site_initial){
				$is_get_from_console = false;
			}
	
			$console->Q['sid'] = $site_sid;
		}
		
		
        
        $tpl->assign(array(
        'STATRI'  => $hasilri,
        'ALERTRI' => $base->getLang('Pasien sedang menjalani Rawat Inap'),
        'RB_LAYANAN'=>'<input type="radio" name="lay" value="1" onclick="return hilang();" {SE1} />
		               {Rawat_Inap}
                       <input type="radio" name="lay" value="2" onclick="return hilang();" {SE2} />
		               {Rawat_Jalan}
		               <!--<input type="radio" name="lay" value="3" onclick="return hilang();" {SE3} />
                       {ODC}-->
		               <input type="radio" name="lay" value="4" onclick="return hilang();" {SE4} />
                       {OK}
                       <input type="radio" name="lay" value="5" onclick="return hilang();" {SE5} />
                       Fisioterapi
                       <input type="radio" name="lay" value="6" onclick="return hilang();" {SE6} />
                       Laboratorium
                       <input type="radio" name="lay" value="7" onclick="return hilang();" {SE7} />
		       Radiologi
		       <input type="radio" name="lay" value="8" onclick="return hilang();" {SE8} />
                       Radiotherapy
		       '
                       , # myTask : perj_lab
        'CB_DOKTER' => $cb_dr_ri,//add cv 151116
        ));
		
	$this->_janji_ok($base,$tpl);


		$tpl->defineDynamicBlock('rowpaketkunjungan');
		$sql = "SELECT (case when a.ppkid is null then ppk.pppid else a.ppkid end) as ppkid, a.prid, b.paket_nama, COUNT(c.ppid) as kunjunganke
				FROM 
					paket_pasien_kunjungan a
					JOIN paket_rawat b on a.prid = b.prid and a.prid = b.prid -- and b.is_paket_radiotherapy = 't'
					LEFT JOIN paket_pasien_perjanjian ppk on ppk.pppid = a.pppid
					LEFT JOIN paket_pasien c ON c.ppkid = a.ppkid
				WHERE a.status = 0 AND a.pid = $pid
				GROUP BY ppk.pppid, ppk.prid, b.paket_nama, a.ppkid
				ORDER BY a.ppkid   ";
		//$this->myprint_r($sql);
		$rspaket = $base->dbquery($sql);

		if($rspaket->EOF)
			$tpl->assign('rowpaketkunjungan','');

		while(!$rspaket->EOF)
		{
		
			$kunjunganke = $rspaket->fields['kunjunganke'] + 1;
			$tpl->assignDynamic('rowpaketkunjungan',array(
				'VPPKID' 		=> $rspaket->fields['ppkid'],
				'VPAKET' 		=> $rspaket->fields['paket_nama'],
				'VKUNJUNGAN'	=> $kunjunganke,
			));
			$tpl->parseConcatDynamic('rowpaketkunjungan');

			$ppkid =  $rspaket->fields['ppkid'];
			
			$rspaket->movenext();
		}
		// END - paket kunjungan

		
  /*      if($lay=='')
		{
		
		$sql1= "select *, TO_CHAR(date_birth, 'DD') as tgl,TO_CHAR(date_birth, 'MM') as bln,
					TO_CHAR(date_birth, 'YYYY') as thn from perjanjian where peid=$peid";
		$rss= $base->db->Execute($sql1);
		//$rs1[0]	=$this->get_var('nama');
		$tpl->assign(array(
				
				'VPID'	=> $this->get_medical_record_id($pid),
				'VNAMA'	=> $rss->fields['nama'],
				'VALT'	=> $rss->fields['alamat'],
				'VKTR'	=> $rss->fields['nama_kantor'],
				'VTLP'	=> $rss->fields['telp_kantor'],
				'VTLP1'	=> $rss->fields['telp'],
				'VBIRTH_PLACE' => $rss->fields['birth_place'],
					
				'BYEAR'     => $rss->fields['thn'],
				'OPT_DATE'  => $d->get_combo_option_date($rss->fields['tgl']),
				'OPT_MONTH'  => $d->get_combo_option_date($rss->fields['bln']),
				'SE1'		=> '',
				'SE2'		=> $lay=='2'?'checked':'',
				'SEXL'	=> $rss->fields['sex']=='m'?'checked':'',
				'SEXP'	=> $rss->fields['sex']=='f'?'checked':'',
			));
		}
		else
		
   */ 
		if($pid != 'NULL'){
			$dataPerson = $base->dbQuery("SELECT name_real, pid, nat_id_nr, mobile_nr1 FROM person WHERE pid = $pid");
		} else $dataPerson = $base->dbQuery("SELECT * FROM person WHERE 1=2");

		if($lay=='2')
		{	
			$pid=@intval($this->get_var('pid'))=='0'?'':$pid;
      if($this->get_var('que') == 'w' && $this->get_var('pid') != '')
      {
        $sqw ="select a.*,a.name_real||''||coalesce(a.name_marga,'') as nama from person a where a.pid=$pid";
        $rw = $base->db->Execute($sqw);
      }

			$rs1[0]	=$this->get_var('nama', $rw->fields['nama']);
			$rs1[1]	=$this->get_var('alt', $rw->fields['addr_str1']);
			$rs1[2]	=$this->get_var('ktr', $rw->fields['workplace']);
			$rs1[3]	=$this->get_var('tlp', $rw->fields['ph_nr']);
			$rs1[4]	=$this->get_var('tlp1', $rw->fields['mobile_nr1']);
			$rs1[5]	=$this->get_var('sex', $rw->fields['sex']);
			//luthfi
			$rs1[6]	=$this->get_var('birth_place', $rw->fields['birth_place']);
			//$date_birth = $this->get_var('byear')."-".$this->get_var('bmonth')."-".$this->get_var('bdate');
			//$rs1[7]	=$date_birth; //$rsl= $date_birth; 	
			$rs1[7]	=$this->get_var('byear', $this->date_part_year($rw->fields['birth_place']));
			$rs1[8]	=$d->get_combo_option_date($this->get_var('bdate', $this->date_part_day($rw->fields['date_birth'])));
			$rs1[9]	=$d->get_combo_option_month($this->get_var('bmonth', $this->date_part_month($rw->fields['date_birth'])));
			$rs1[10] = $this->get_var('nik', $dataPasien->fields['nat_id_nr']);
			//
			$tpl->assign(array(
			'VPID'	=> $this->get_medical_record_id($pid),
			'VNAMA'	=> $rs1[0],
			'VALT'	=> $rs1[1],
			'VNIK'  => $rs1[10],
			'VKTR'	=> $rs1[2],
			'VTLP'	=> $rs1[3],
			'VTLP1'	=> $rs1[4],
			'VBIRTH_PLACE' => $rs1[6],
				
			'BYEAR'     => $rs1[7],
			'OPT_DATE'  => $rs1[8],
			'OPT_MONTH'  =>$rs1[9],
			'SE1'		=> '',
			'SE2'		=> $lay=='2'?'checked':'',
			'SEXL'	=> $rs1[5]=='m'?'checked':'',
			'SEXP'	=> $rs1[5]=='f'?'checked':'',
			'VNOTES' => '',
			'VALASAN' => '',
			'DISP_ALASAN' => $this->get_var('mode') == 'edit' ? '' : 'none',
            'VLAY'  =>$lay,
			));
			
		 }
		 else
		 {
		 	
			 if($pid!='')
			{
					$sql	="select a.*,a.name_real||''||coalesce(a.name_marga,'') as nama from person a where a.pid=$pid";
					$rs	= $base->db->Execute($sql);
			}
			else
			{
					$pid	='';
					$rs[]='';
			}
			$tgl = $rs->fields['date_birth'];
						
			$tpl->assign(array(
			'VPID'	=> $this->get_medical_record_id($pid),
			'VNAMA'	=> $rs->fields['nama'],
			'VALT'	=> $rs->fields['addr_str1'],
			'VNIK'  => $rs->fields['nat_id_nr'],
			'VKTR'	=> $rs->fields['workplace'],
			'VTLP'	=> $rs->fields['ph_nr'],
			'VTLP1'	=> $rs->fields['mobile_nr1'],
			'VBIRTH_PLACE' => $rs->fields['birth_place'],			
			'BYEAR'     => $this->date_part_year($tgl),
			'OPT_DATE'  => $d->get_combo_option_date($this->date_part_day($tgl)),
			'OPT_MONTH'  => $d->get_combo_option_month($this->date_part_month($tgl)),
			'SE1'		=> '',
			'SE2'		=> '',
			'SEXL'	=> $rs->fields['sex']=='m'?'checked':'',
			'SEXP'	=> $rs->fields['sex']=='f'?'checked':'',
			'VNOTES' => '',
			'VALASAN' => '',
			'DISP_ALASAN' => $this->get_var('mode') == 'edit' ? '' : 'none',
             'VLAY'  =>'',
			));
		}
		$pilih = $this->get_var('pilih');
			
		//elfan
		if(($peid!='')&&(empty($pilih))&&$lay!=6&&$lay!=7){ # perj_lab
			$sql1 = "select *, TO_CHAR(a.date_birth, 'DD') as tgl, TO_CHAR(a.date_birth, 'MM') as bln, TO_CHAR(a.date_birth, 'YYYY') as thn,
							TO_CHAR(tgl_janji, 'DD') as d_janji, TO_CHAR(tgl_janji, 'MM') as m_janji, TO_CHAR(tgl_janji, 'YYYY') as y_janji,
							TO_CHAR(tgl_janji, 'HH24:mi') as t_janji, tgl_janji, no_urut, doctor_id, did, dsid, a.nat_id_nr AS nik  
					 from perjanjian 
                     JOIN person a ON perjanjian.pid = a.pid  
		     where peid=$peid";
			$rss  = $base->db->Execute($sql1);
			//$rs1[0]	=$this->get_var('nama');
			$tpl->assign(array(
			'VPID'		=> $this->get_medical_record_id($pid),
			'VNAMA'		=> $rss->fields['nama'],
			'VALT'		=> $rss->fields['alamat'],
			'VNIK'		=> ($rss->fields['nik']) ? $rss->fields['nik'] : $dataPasien->fields['nat_id_nr'],
			'VKTR'		=> $rss->fields['nama_kantor'],
			'VTLP'		=> $rss->fields['telp_kantor'],
			'VTLP1'		=> $rss->fields['telp'],
			'VBIRTH_PLACE' => $rss->fields['birth_place'],
				
			'BYEAR'     => $rss->fields['thn'],
			'OPT_DATE'  => $d->get_combo_option_date($rss->fields['tgl']),
			'OPT_MONTH' => $d->get_combo_option_date($rss->fields['bln']),
			'SE1'		=> '',
			'SE2'		=> $lay=='2'?'checked':'',
			'SEXL'		=> $rss->fields['sex']=='m'?'checked':'',
			'SEXP'		=> $rss->fields['sex']=='f'?'checked':'',
			'VNOTES'	=> $rss->fields['notes'],
			));
			//erik
			$d_janji = $rss->fields['d_janji'];
			$m_janji = $rss->fields['m_janji'];
			$y_janji = $rss->fields['y_janji'];
			$t_janji = $rss->fields['t_janji'];
			$u_janji = $rss->fields['no_urut'];
			$doc_janji = $rss->fields['doctor_id'];
			$did_janji = $rss->fields['did'];
			$dsid_janji = $rss->fields['dsid'];
		}
		elseif($peid!="" && $lay==6 ) # perj_lab
		{

			/* KHUSUS LOOPING DATA PEMERIKSAAN */
			if($peid != '')
			{
				$sql_lab = "SELECT * FROM laboratory_order_chem_detail_perj WHERE locid = " . $peid;
				$rb      = $base->dbquery($sql_lab);

				if(!$rb->EOF)
				{
					while(!$rb->EOF)
					{
						$tpl->assignDynamic('row_lab',array(
							'VLPID' => $rb->fields['lpid'],
							'VNAMA_PARAM'=> $base->dbgetone("SELECT lpname FROM laboratory_param WHERE lpid = ".$rb->fields['lpid']),
						));
						$tpl->parseConcatDynamic('row_lab');
						$rb->moveNext();

					}
				}
			}	
			else
			{
				$tpl->assign('row_lab','');
			}
			/* KHUSUS LOOPING DATA PEMERIKSAAN */

			$sql1 = "SELECT *, TO_CHAR(tgl_lahir_pasien, 'DD') as tgl, TO_CHAR(tgl_lahir_pasien, 'MM') as bln, TO_CHAR(tgl_lahir_pasien, 'YYYY') as thn,
							TO_CHAR(order_date, 'DD') as d_janji, DATE_PART('month',order_date) as m_janji, TO_CHAR(order_date, 'YYYY') as y_janji,
							TO_CHAR(order_date, 'HH24:mi') as t_janji, order_date, tester_id as doclab_id , pid_pasien
					 FROM laboratory_order_chem_perj where locid = $peid";
			$rss  = $base->db->Execute($sql1);
			
			$pid = $rss->fields['pid_pasien'];
			$tpl->assign(array(
				'VPID'		=> $this->get_medical_record_id($pid),
				'VNAMA'		=> $rss->fields['nama_pasien'],
				'VALT'		=> $rss->fields['alamat_pasien'],
				'VNIK'		=> ($rss->fields['nik']) ? $rss->fields['nik'] : $dataPasien->fields['nat_id_nr'],
				'VKTR'		=> $rss->fields['kantor_pasien'],
				'VTLP'		=> $rss->fields['telp_pasien'],
				'VTLP1'		=> $rss->fields['hp_pasien'],
				'VBIRTH_PLACE' => $rss->fields['tempat_lahir_pasien'],
				'VPLABID'	=> $rss->fields['locid'],
					
				'BYEAR'     => $rss->fields['thn'],
				'OPT_DATE'  => $d->get_combo_option_date($rss->fields['tgl']),
				'OPT_MONTH' => $d->get_combo_option_date($rss->fields['bln']),
				'SE1'		=> '',
				'SE2'		=> $lay=='2'?'checked':'',
				'SEXL'		=> $rss->fields['jk_pasien']=='m'?'checked':'',
				'SEXP'		=> $rss->fields['jk_pasien']=='f'?'checked':'',
				'VNOTES'	=> $rss->fields['notes'],
				'VDAY_NEW'	=> $rss->fields['d_janji']*1,
				'VMON_NEW'	=> $rss->fields['m_janji']*1,
				'VYEAR_NEW'	=> $rss->fields['y_janji'],
				'VNOTES_LAB'=> $rss->fields['order_note'],
			));
			
			$d_janji = $rss->fields['d_janji'];
			$m_janji = $rss->fields['m_janji'];
			$y_janji = $rss->fields['y_janji'];
			$t_janji = $rss->fields['t_janji'];
			$u_janji = $rss->fields['no_urut'];
			$doclab_id = $rss->fields['doclab_id'];
			$notes_lab = $rss->fields['diagnosa'];
			$did_janji = 15;
			$dsid_janji ='';
		}
		elseif($peid!="" && $lay==7 )
		{

			/* KHUSUS LOOPING DATA PEMERIKSAAN */
			if($this->get_var('peid')!='')
			{
				$sql_rad = "SELECT * FROM perjanjian_rad_list WHERE pradid = (SELECT pradid FROM perjanjian_rad WHERE peid = '".$this->get_var('peid')."')";
				$rb      = $base->dbquery($sql_rad);

				if(!$rb->EOF)
				{
					while(!$rb->EOF)
					{
						$tpl->assignDynamic('row_rad',array(
							'VRSID' => $rb->fields['rsid'],
							'VNAMA_PARAM'=> $base->dbgetone("SELECT jenis_periksa FROM radiologi_setup WHERE rsid = ".$rb->fields['rsid']),
						));
						$tpl->parseConcatDynamic('row_rad');
						$rb->moveNext();

					}
				}
			}	
			else
			{
				$tpl->assign('row_rad','');
			}
			/* KHUSUS LOOPING DATA PEMERIKSAAN */

			$sql1 = "SELECT *, TO_CHAR(tanggal_lahir, 'DD') as tgl, TO_CHAR(tanggal_lahir, 'MM') as bln, TO_CHAR(tanggal_lahir, 'YYYY') as thn,
							TO_CHAR(tgl_perjanjian, 'DD') as d_janji, DATE_PART('month',tgl_perjanjian) as m_janji, TO_CHAR(tgl_perjanjian, 'YYYY') as y_janji,
							TO_CHAR(tgl_perjanjian, 'HH24:mi') as t_janji, tgl_perjanjian, docrad_id 
					 FROM perjanjian_rad where peid=$peid";
			$rss  = $base->db->Execute($sql1);
			
			$tpl->assign(array(
				'VPID'		=> $this->get_medical_record_id($pid),
				'VNAMA'		=> $rss->fields['nama'],
				'VALT'		=> $rss->fields['alamat'],
				'VNIK'		=> ($rss->fields['nik']) ? $rss->fields['nik'] : $dataPasien->fields['nat_id_nr'],
				'VKTR'		=> $rss->fields['nama_kantor'],
				'VTLP'		=> $rss->fields['telp_kantor'],
				'VTLP1'		=> $rss->fields['telp'],
				'VBIRTH_PLACE' => $rss->fields['tempat_lahir'],
				'VPRADID'	=> $rss->fields['pradid'],
					
				'BYEAR'     => $rss->fields['thn'],
				'OPT_DATE'  => $d->get_combo_option_date($rss->fields['tgl']),
				'OPT_MONTH' => $d->get_combo_option_date($rss->fields['bln']),
				'SE1'		=> '',
				'SE2'		=> $lay=='2'?'checked':'',
				'SEXL'		=> $rss->fields['sex']=='m'?'checked':'',
				'SEXP'		=> $rss->fields['sex']=='f'?'checked':'',
				'VNOTES'	=> $rss->fields['notes'],
				'VDAY_NEW'	=> $rss->fields['d_janji'],
				'VMON_NEW'	=> $rss->fields['m_janji'],
				'VYEAR_NEW'	=> $rss->fields['y_janji'],
			));

			$d_janji = $rss->fields['d_janji'];
			$m_janji = $rss->fields['m_janji'];
			$y_janji = $rss->fields['y_janji'];
			$t_janji = $rss->fields['t_janji'];
			$u_janji = $rss->fields['no_urut'];
			$docrad_id = $rss->fields['docrad_id'];
			$notes_rad = $rss->fields['diagnosa'];
			$did_janji = 16;
			$dsid_janji ='';
		}
		else
		{
			if($this->get_var('darimana') != 'perjanjian_upj'){
				$tpl->assign('row_rad','');
				$tpl->assign('row_lab','');
			}
		}

		//end elfan	
		$rs_kelas=$base->dbquery("SELECT class_name,hcid from hotel_class order by hcid ");
		if($is_get_from_console == true){
			$getPenjamin = $console->sub_masterdataListPenjamin($base);
			$getPenjamin = json_decode($getPenjamin, true);
			$dataPenjamin = $getPenjamin['response']['data'];
			$cbo_firm = $this->_getMenuFromArray('ifirm_id',$dataPenjamin,['ifirm_id','ifirm_name'],$this->get_var('ifirm_id'),true,'','onChange="'.$on_ch.'"  id="ifirm_id"');
		} else {
			$res_firm = $base->dbQuery("SELECT a.ifirm_name, a.ifirm_id
				FROM insurance_firm a,firm_type b
				WHERE a.is_valid = 't' AND b.is_cc='f' AND a.is_penjamin='t'  AND a.ftid=b.ftid AND a.status_aktif = 't' $addsql
				AND a.end_date >= now()
							ORDER BY LOWER(a.ifirm_name)
							");
			$cbo_firm = $res_firm->getMenu2('ifirm_id', $this->get_var('ifirm_id'),
											true, false, 0, 'onChange="'.$on_ch.'"  id="ifirm_id"');
		}
		$tpl->assign(array(
			'PPKID'		=> $ppkid,
			'Harap tidak mengosongkan nama, tempat tanggal lahir dan alamat' => 
			$base->getLang('Harap tidak mengosongkan nama, tempat tanggal lahir dan alamat'),
			//'poli'							=> 	'',
			'MODE'								=>	$this->get_var('mode'),
			'PEID'								=>	$this->get_var('peid'),
			'KELAS'								=>	$base->getLang('Kelas'),
			'NOTES'								=>	$base->getLang('Notes'),
			'EXP_DATE'							=>	$base->getLang('Waktu Validasi Pemesanan'),
			'CONTACT_NAME'							=>	$base->getLang('Nama Kontak yang Dihubungi'),
			'CONTACT_PHONE'							=>	$base->getLang('No. Telepon kontak'),
			'ETC'								=>	$base->getLang('Informasi Lain'),
			'HARI'								=>	$base->getLang('Hari'),
			'VKELAS'							=>	$rs_kelas->getmenu2('hcid',$hcid,true,false,0,'class="textbox"'),
			'CLNAME'							=>	$this->get_var('clname'),
			'VROOM_NR'							=>	$this->get_var('room_nr'),
			'VBED_NR'							=>	$this->get_var('bed_nr'),
			
			'OK'							=>	$base->getLang('OK'),
			'VK'							=>	$base->getLang('VK'),
            'RIB'							=>	$base->getLang('Rawat Inap Biasa'),
            'surg_type_alert'               =>  $base->getLang('Harap memilih jenis perawatan'),
			
			'LIHAT_KETERSEDIAAN_KAMAR_RAWAT'		=>	$base->getLang('Pilih Kamar Rawat'),
			'KAMAR_/_RUANG'							=>	$base->getLang('Kamar / Ruang'),
			'NO._TEMPAT_TIDUR'						=>	$base->getLang('No Tempat Tidur'),
			'Isi_Waktu_Validasi_Pemesanan_Maksimum2hari'			=> $base->getLang('Isi Waktu Validasi Pemesanan Maksimum 2 hari'),
			'Maksimum 2 Hari'						=> $base->getLang('Maksimum 2 Hari'),
			'Harap Mengisi Jadwal Dokter'		    => $base->getLang('Harap Mengisi Jadwal Dokter'),
			'Pemesanan harus masa yang akan datang'	=> $base->getLang('Pemesanan harus masa yang akan datang'),
			'Harap memilih jenis kelamin'		    => $base->getLang('Harap memilih jenis kelamin'),
			'Harap memilih Layanan'				    => $base->getLang('Harap memilih Layanan'),
			'ROOM_BOOK_DATE'			            => $base->getLang('Janji Untuk Tanggal'),
			'SURGERY_TYPE'				            => $base->getLang('Jenis Perawatan'),
			'DOCTOR'				                => $base->getLang('Dokter Operasi'),
			'SURG_BOOK_DATE'				        => $base->getLang('Tanggal Operasi'),
			'SURG_ROOM_VK'				            => $base->getLang('Kamar Operasi VK'),
			'SURG_ROOM_OK'				            => $base->getLang('Kamar Operasi OK'),
			'DIAGNOSE'				                => $base->getLang('Diagnosa Awal'),
			'CB_PENJAMIN'						=> $cbo_firm,
			//'JUMLAH_ANTRI'      => $base->getLang('Jumlah Antrian').' : ',
		));
		//break;
		//case 2:
		//rawat jalan
		//$tpl->Assign('rawat','');

		//B: buat_mobile_jkn
		$use_type     = "";
		$sql_use_type = "SELECT UPPER(utname), utid FROM use_type ORDER BY utname ASC";
		$rs_use_type  = $base->dbQuery($sql_use_type);
		$use_type     = $rs_use_type->getMenu2('use_type', '', true, false, 0, 'id="use_type" class="textbox"');

		$sqlto = "SELECT 'OK UMUM' AS name, 1 AS id UNION
			SELECT 'OK MATA' AS name, 2 AS id
			ORDER BY id";
		$rsto = $base->dbQuery($sqlto);

		$rsdept = $base->dbQuery("SELECT xx.* FROM (
								SELECT 'Rawat Inap' as name_formal, 5 as did, 1 as id
								UNION ALL SELECT name_formal, did, 2 as id FROM department WHERE did <> 5 ORDER BY name_formal ASC
								) xx ORDER BY xx.id");

		$tpl->assign(array(
			'CB_USE'			=> $use_type, 
			'CBTYPE_OK'			=> $rsto->getMenu2('type_ok', '', true, false, 0, 'class="textbox" id="type_ok"'),
			'CBDEPT'			=> $rsdept->getMenu2('did', '', false, false, 0, 'class="textbox" id="did"'),
		));
		//E: buat_mobile_jkn

		$tpl->assign(array(
			//'rawat'			=> '',
			'LIHAT_JADWAL_DOKTER'		=>$base->getLang('Pilih Jadwal Dokter'),
			'TGLREG'			=>$base->getLang('Tanggal Registrasi'),
			'KLINIK_/_DEPARTMENT'		=>$base->getLang('Poliklinik'),
			'SESI_PERIKSA'			=>$base->getLang('Waktu Praktek'),
			'No_Urut'			=>$base->getLang('No Urut'),
			'Jam_Masuk_Pasien'		=>$base->getLang('Jam Masuk Pasien'),
			'NAMA_DOKTER'			=>$base->getLang('Dokter Pemeriksa'),
			'JUMLAH_ANTRI'			=> $base->getLang('Jumlah Antrian').' : ',
			'PID'				=> $pid,
			'REGPID'			=> $regpid,
		));
	
		//utk tgl 
		//$tgl_skr = date("Y, m, j");
		$d = @intval($this->get_var('d',date('j')));
		$m = @intval($this->get_var('m',date('m')));
		$y = @intval($this->get_var('y',date('Y')));
		$d1 = @intval(date('j'));
		$m1 = @intval(date('m'));
		$y1 = @intval(date('Y'));
		$pilih = $this->get_var('pilih');
		
		if ($d && $m && $y){ 
			$tstamp = mktime(date('G'),0,0,$m,$d,$y);
		}else{ 
			$tstamp = time();
		}
	
		if($pilih=='') {
			//$tstamp = mktime(date('G'),0,0,$m,$d+1,$y);
			//erik
			if(($peid!='')&&(empty($pilih))){  
				$tstamp = mktime(date('G'),0,0,$m_janji,$d_janji,$y_janji);
			}else{
				$tstamp = mktime(date('G'),0,0,$m,$d,$y);
			}
			$d = date('d',$tstamp);
			$m = date('m',$tstamp);
			$y = date('Y',$tstamp);
			$d1 = date('d',$tstamp);
			$m1 = date('m',$tstamp);
			$y1 = date('Y',$tstamp);
		}
		// tgl untuk registrasi
		/*$tgls = "<select name=\"d\" class=\"textbox\">\r\n" .
				  dateparse::get_combo_option_date($d) .
				"</select>\r\n";
		$tgls .= "<select name=\"m\" class=\"textbox\">\r\n" .
				  dateparse::get_combo_option_month($m) .
				"</select>\r\n";
		$tgls .= "<select name=\"y\" class=\"textbox\">\r\n" .
				  dateparse::get_combo_option_year($y,date('Y'),date('Y')+1) .
				"</select>\r\n";*/
				
		// tgl untuk surgery
		$tglsurg = "<select name=\"d_surg\" class=\"textbox\">\r\n" .
				  dateparse::get_combo_option_date($d) .
				"</select>\r\n";
		$tglsurg .= "<select name=\"m_surg\" class=\"textbox\">\r\n" .
				  dateparse::get_combo_option_month($m) .
				"</select>\r\n";
		$tglsurg .= "<select name=\"y_surg\" class=\"textbox\">\r\n" .
				  dateparse::get_combo_option_year($y,date('Y'),date('Y')+1) .
				"</select>\r\n";
   
		$defdid = '';
		$did=$this->get_var('did');
		if ($did == '') $did = $defdid;
		$did = @intval($did);
		
		//erik
		if(($peid!='')&&(empty($pilih))){  
			$did = $did_janji;
		}

		//utk dept
		if($is_get_from_console == true){
			$getConsoleDept = $console->sub_masterdataListDepartment($base);
			$getConsoleDept = json_decode($getConsoleDept,true);
			$consoleDept = $getConsoleDept['response']['data'];
			$comboDoc = $this->_getMenuFromArray('did',$consoleDept,['did','name_short'],$did,true,'','class="textbox" style="pointer-events:none;"');
		} else {
			$sql = "SELECT name_formal,did FROM department WHERE is_sub_dept='t'";
			$rs2 = $base->dbquery($sql);
			$comboDoc = $rs2->getMenu2('did',$did,true,false,0,"class=\"textbox\" style=\"pointer-events:none\"");
		}
		
		//Utk link lihat dokter
		$dates = getdate($tstamp);
		//$rdates = getdate($rdate);		
		$numday = $dates['wday'];
		//$numday = $rdates['wday'];
		
		// buat combo or_room
		$sql = "SELECT room_name,orrid FROM or_room";
		$rs_orr  = $base->dbQuery($sql);
		
		// buat combo or_room
		$sql = "SELECT room_name,obrid FROM ob_room WHERE type=1";
		$rs_obr  = $base->dbQuery($sql);
		
		// buat combo daftar dokter
		$sql = "SELECT nama,pid FROM list_dokter";
		$rs_doc  = $base->dbQuery($sql);
		
		$tpl->assign(array(
				
				'DAY'			=> $d,
				'MONTH'		=> $m,
				'YEAR'		=> $y,
				'DATE_JALAN' => ($pilih=='yes') ? $d.'-'.$m.'-'.$y : '',
				'H'				=> $this->get_var('h'),
				'I'				=> $this->get_var('i'),
				'MM'			=> $m,
				'DD'			=> $d,
				'YY'			=> $y,
				'MM1'			=> $m1,
				'DD1'			=> $d1,
				'YY1'			=> $y1,
				'DDID'		=>$this->get_var('did',$did),
				'VNUMDAY'	=> $numday,
				
			  'VDOCTOR'		=> $rs_doc->getMenu2('doc_id',$doc_id,false,false,0,"class=\"textbox\""),
			  'VTGLREG'		=> $tgls,
			  'VSURG_DATE'		=>$tglsurg,
			  'VSURG_ROOM_OK' => $rs_orr->getMenu2('orrid',$orrid,false,false,0,"class=\"textbox\""),
			  'VSURG_ROOM_VK' => $rs_obr->getMenu2('obrid',$obrid,false,false,0,"class=\"textbox\""),
			  'SELECT'       => $comboDoc,
			
			));	
	
		loadclass('modules.doctorservice');
		$ds = new doctorservice($base);
	
		$sesi = $ds->get_available_session($base,$did,$tstamp);
		$jstr = "<script language=\"javascript\">\r\nvar antri=new Array();\r\nvar astatus=new Array();\r\n";
		$strs = "<select style=\"pointer-events:none\" name=\"dsid\" class=\"textbox\" onChange=\"var a=this.options[this.selectedIndex].value;if (antri[a]) {antrian.innerHTML=antri[a] + ' pasien ' + astatus[a];nomer_urut.value=(intval(antri[a])+1);nourut.innerHTML=(intval(antri[a])+1)}else{ antrian.innerHTML='[".$base->getLang('jadwal tidak terdaftar')."]';nomer_urut.value=1;nourut.innerHTML='1';}\" >\r\n";
	
		$jml_antri = "?";
		$i = 0;
		$default_antrian = "?";
		
		$strs .= "<option></option>";
		$dsid=@intval($this->get_var('dsid'));
		if(($peid!='')&&(empty($pilih))){  
			$dsid = $dsid_janji;
		}

		$jadwalConsole = array();
		if($is_get_from_console == true){
			$console->Q['did'] = $did;
			$getJadwalConsole = $console->sub_masterdataListDoctorSchedule($base);
			$getJadwalConsole = json_decode($getJadwalConsole,true);
			$jadwalConsole = $getJadwalConsole['response']['data'];
			// cari selected dsdi
			$selectedDoc = $this->_filterArray($jadwalConsole,function($val, $key) use ($dsid){
				return $val['dsid'] === $dsid;
			})[0];
			$doctor_id = $selectedDoc['doc_id'];
			$comboSesi = $this->_getMenuFromArray('dsid',$jadwalConsole,['dsid','jam_praktek'],$dsid,true,'','class="textbox" style="pointer-events:none;"');
		} else {
			foreach ($sesi as $k=>$v)
			{
			  if ($dsid != '')
			  {
				$v['selected'] = '';
				if ($dsid == $v['dsid'])
				{          
							$v['selected'] = 'selected';
				}
			  }
			  $jstr .= "antri[{$v['dsid']}] = '<strong>{$v['jml']}</strong>';\r\n";
			  $jstr .= "astatus[{$v['dsid']}] = '<font color=red>{$v['status']}</font>';\r\n";
			  $strs .= "<option value='{$v['dsid']}' {$v['selected']}>{$v['jadwal']}</option>\r\n";
			  if ($v['selected'] != '')
			  {
				$dsid = $v['dsid'];
				$jml_antri = $v['jml'] . ' <font color=red>'. $v['status'].'</font>';
				$doctor_id = $v['doctor_id'];
			  }
			  if ($i == 0)
			  {
				$default_antrian = $v['jml'];
				$default_doctor_id = $v['doctor_id'];
			  }
			  $i++;
			}
			$strs  .= "</select>\r\n";
			
			$jstr .= "</script>\r\n";
			$comboSesi = $jstr . $strs;
		}
	
	
		$nourut = 1;		
		if (($jml_antri == "?") && ($default_antrian != "?"))
		{
		  $jml_antri = "<strong>$default_antrian</strong> ".$base->getLang('pasien').""; //row pertama pasti ke select
		  $nourut = intval($default_antrian) + 1;
		}
		elseif ($jml_antri != "?")
		{			
		  $nourut = $jml_antri + 1;
		  $jml_antri = "<strong>$jml_antri</strong> ".$base->getLang('pasien')."";
		}
		
		if ($jml_antri == "?")
		{
		  $jml_antri = '['.$base->getLang('jadwal tidak terdaftar').']';
		}
	
		if ($doctor_id == '') $doctor_id = $default_doctor_id;
		
		$y = @intval($this->get_var('y'));
		$m = @intval($this->get_var('m'));
		$d = @intval($this->get_var('d'));
		$doc_id = @intval($this->get_var('doctor_id'));
		$dsid = @intval($this->get_var('dsid'));
		
		//erik
		if(($peid!='')&&(empty($pilih))){  
			$doctor_id = $doc_janji;
		}

		if($is_get_from_console == true){
			$console->Q['did'] = $did;
			$getDoctors = $console->sub_masterdataListDoctor($base);
			$getDoctors = json_decode($getDoctors,true);
			$dataDoctors = $getDoctors['response']['data'];
			$str = $this->_getMenuFromArray('doctor_id',$dataDoctors,['pid','name_real'],$doctor_id,true,'','class="textbox" style="pointer-events:none;"');

			// check cuti
			$console->Q['dsid'] = $dsid;
			$console->Q['doctor_id'] = $doc_id;
			$console->Q['tanggal'] = "$y-$m-$d";
			$getCutis = $console->sub_masterdataListDoctorUnschedule($base);
			$getCutis = json_decode($getCutis,true);
			$dataCutis = $getCutis['response']['data'];
			$dataCuti = $dataCutis[0];

			
			if($dataCuti != null && $doc_id !=''){ // kalau dokter berhalangan
				$tpl->assign('IS_DOK_HALANG','t');
				$str_doc = "Dokter sedang berhalangan";
				$doc_cad = $dataCuti['pid_change'];

				$dataDocBackup = $this->_filterArray($dataDoctors, function($val, $key) use ($doc_id){
					return $val['pid'] != $doc_id;
				});
				
				$str_doc_backup = $this->_getMenuFromArray('doc_cad',$dataDocBackup,['pid','name_real'],$doc_cad,true,'','class="textbox" ');
				$dok_backup = ($str_doc !='' ) ? "<tr valign=\"top\"><td align=\"left\" bgcolor=\"EAF6EC\">Dokter Pengganti</td><td colspan=\"3\" align=\"left\" bgcolor=\"#F5F5F5\">".$str_doc_backup."</td></tr>" : "";
			}
			else{
				$tpl->assign('IS_DOK_HALANG','f');
				$str_doc = "";
			}
		} else {
			$sql_doc = "SELECT b.pid,b.name_real,c.ir_code,c.short_id
				FROM
				  person b,emp c,doctor_dept d
				WHERE
				  b.is_doctor='t' AND b.pid=c.pid AND
				  c.is_discharged='f' AND b.is_dead='f' AND c.empid=d.empid AND
				  d.did='$did'";
			$rs = $base->dbquery($sql_doc); 
			$str  = '<select name="doctor_id" class="textbox" style="pointer-events:none">';
			$str .= '<option></option>';

			while (!$rs->EOF)
			{
			$sel = '';
			if ($rs->fields['pid'] == $doctor_id) $sel = 'selected';
			$str .= "<option value=\"{$rs->fields['pid']}\" $sel>".$rs->fields['short_id'] .' '. $rs->fields['name_real'] . ' ' . $rs->fields['ir_code'] . "</option>\r\n";
			$rs->moveNext();
			}
			$str  .= "</select>\r\n";
			
			//cek jadwal sebelumnya berdasarkan tanggal dan jam
			$sql = "select a.* from doctor_unschedule a,all_doctor_schedule b 
								where a.pid='$doc_id' and b.dsid='$dsid' and (select EXTRACT(month from mulai))='$m' 
													and '$d' BETWEEN (select EXTRACT(day from mulai)) and (select EXTRACT(day from akhir)) 
													and (select EXTRACT(year from mulai))='$y'  
													and (b.start_hour BETWEEN (select EXTRACT(hour from mulai)) and (select EXTRACT(hour from akhir)) or b.end_hour BETWEEN (select EXTRACT(hour from mulai)) and (select EXTRACT(hour from akhir)))";

			$rs_cek = $base->dbquery($sql);
			$id_dok = $rs_cek->fields['pid'];
			$str_doc =($rs_cek->fields['pid'] == $doc_id && $doc_id !='')? "Dokter sedang berhalangan": '';
			if($rs_cek->fields['pid'] == $doc_id && $doc_id !='')  // kalu dokter berhalangan
				$tpl->assign('IS_DOK_HALANG','t');
			else
				$tpl->assign('IS_DOK_HALANG','f');

			if($rs_cek->fields['pid'] == $doc_id && $doc_id !='' && $rs_cek->fields['pid_change']!='') $doc_cad = $rs_cek->fields['pid_change'];

			// menampilkan dokter cadangan
			$sql_doc_cad = "select a.nama,a.pid from list_dokter a,doctor_dept b where a.empid=b.empid 
																	and a.is_discharged='f' AND a.is_dead='f' and b.did='$did' and a.pid !='$doc_id'";
			$rs= $base->dbquery($sql_doc_cad);
			$str_doc_backup = $rs->getmenu2('doc_cad',$doc_cad,true,false,0,'class="textbox"');

			$dok_backup = ($str_doc !='' )? 	"<tr valign=\"top\"><td align=\"left\" bgcolor=\"EAF6EC\">Dokter Pengganti</td><td colspan=\"3\" align=\"left\" bgcolor=\"#F5F5F5\">".$str_doc_backup."</td></tr>": "";
		}

        $queued = false;
		if($dsid!=''){
            // <--
            // @since 2004/10/04 15:11:00
            #$base->kcfg['soft_error'] = true;
            #$base->db->debug = true;

            $reg_date = date("Y-m-d",mktime(0,0,0,date($m),date($d),date($y)));

            $sql = 'SELECT '.
                        'COUNT(peid) '.
                   'FROM '.
                        'perjanjian '.
                   'WHERE '.
                        "DATE(tgl_janji) = DATE('$reg_date') AND ".
                         "dsid = $dsid";
            $jml_antri = $base->dbgetOne($sql);

            $sql = 'SELECT '.
                        'COUNT(1) '.
                   'FROM '.
                        'regpatient '.
                   'WHERE '.
                        "DATE(reg_date) = DATE('$reg_date') AND ".
                         "dsid = $dsid";

            $jml_antri += $base->dbgetOne($sql);

            $vpid = $pid == '' ? 0 : $pid;
            $sql = 'SELECT urutan '.
                   'FROM perjanjian '.
                   'WHERE '.
                        "DATE(tgl_janji) = DATE('$reg_date') AND ".
                        "pid = $vpid AND ".
                        "dsid = $dsid";
            $res = $base->dbQuery($sql);
            if (!$res->EOF) {				
                $nourut = $res->fields['urutan'];
                $queued = true;
            }
			#echo "nourut1 : ".$nourut;
			
            $sql = 'SELECT ' .
                     'MAX(max_urut) ' .
                   'FROM (' .
                     'SELECT ' .
                       'MAX(urutan) AS max_urut '.
                     'FROM perjanjian '.
                     "WHERE DATE(tgl_janji) = DATE('$reg_date') AND dsid = $dsid" .
                     'UNION '.
                     'SELECT '.
                       'MAX(urutan) AS max_urut '.
                     'FROM regpatient '.
                     "WHERE DATE(reg_date) = DATE('$reg_date') AND dsid = $dsid".
                   ') AS tb_urut';

            $nourut = ((int) $base->dbGetOne($sql)) + 1;			

            // s: cek que
            if(!$peid) {
            	$sql_que = "SELECT a.regseq, d.name_real, d.pid
	                  FROM regpatient_sequence a                    
	                    LEFT JOIN perjanjian c ON c.peid = a.peid
	                    LEFT JOIN person d ON d.pid = c.pid
	                  WHERE a.doc_id = {$this->get_var('doctor_id')} AND a.dsid = {$dsid} 
	                    AND a.is_perjanjian IN ('f','t') AND DATE(a.reg_date_orig) = DATE('$reg_date') 
	                    AND a.urutan = {$this->get_var('nourut')}";
	            $rs_que = $base->dbquery($sql_que);

	            if(!$rs_que->EOF)
	            {             
	              $alert_que = 'Pasien '.$rs_que->fields['name_real'].' ('.$this->get_medical_record_id($rs_que->fields['pid']).') sudah melakukan perjanjian';
	              die('<script language="javascript">
	                alert(\''.$alert_que.'\');
	                window.location.replace(\'?mod=perjanjian_baru&pid='.$pid.'&cmd=janji_baru&lay=2&que=w&'.MYSID.'\');
	                </script>');
	        /*$dsid = ''; $this->Q['dsid'] = '';
	        $default_doctor_id = ''; $this->Q['doctor_id'] = '';
	        $this->Q['did'] = '';
	        $this->Q['nourut'] = '';*/
	            }
            }
            // e: cek que
			
        }
		else
		{
			$nourut = 0;
		}
			
        if (($jml_antri == "?") && ($default_antrian != "?")) 
		{
            $jml_antri = "<strong>$default_antrian</strong> pasien"; //row pertama pasti ke select
        } 
		elseif ($jml_antri != "?") 
		{
            #$nourut =  ($queued) ? $nourut : $jml_antri + 1;
            $jml_antri = "<strong>$jml_antri</strong> pasien";
        }
		
		// dadan. 
		$h = $this->add_zero(@intval($this->get_var('h')),2);
		$i = $this->add_zero(@intval($this->get_var('i')),2);
		//erik
		if(($peid!='')&&(empty($pilih))){  
			$jam_masuk = $t_janji;
			$nourutnya = $u_janji;
		}else{
			$jam_masuk = $h.":".$i;
			$nourutnya = $this->curr_slot_time($base,$dsid,$jam_masuk);

			# adam
			/*
			if ( $this->get_var('doctor_id') ) {
				$doc_idna = $this->get_var('doctor_id');
				$total_pasien = $base->dbGetOne("SELECT COUNT(regseq) FROM regpatient_sequence WHERE doc_id=$doc_idna AND is_perjanjian IN ('f','t') AND date(reg_date) =date(now())");
				$nourutnya = $total_pasien + 1;
			}
			*/			
		}

		/* s: que reg */   
//    $que = $this->_quereg($base, $dsid, $d, $m, $y, 't', $peid);
    //$nourutnya = $que['quereg'];
    $nourutnya = $this->get_var('nourut'); // karena keputusan terkahir, minta ada slot time
		$time_slot = $que['time_slot'];
		/*echo "<pre>";
    print_r($this->Q);
    echo "</pre><hr>";
    echo "<pre>";
    print_r($this->P);
    echo "</pre><hr>";*/
    /* e : que reg */
    if($peid){
			$rs_oldd = $base->dbquery("SELECT * FROM perjanjian where peid = ".$peid);
    }else{
    	$rs_oldd = $base->dbquery("SELECT 1=2");
    }
		$tpl->assign(array(
					'DISABLE_DOCTOR'=>($str_doc !='')? 'true':'false',
					'CEK_DOK'=>$str_doc,
					'DOC_CADANGAN'=>$dok_backup,
          'VDOKTER' => $str,
					'DDOCTOR_ID'=>($this->get_var('doctor_id') =='' && $default_doctor_id !='')? $default_doctor_id : $this->get_var('doctor_id'),
					 'DDSID'=>($this->get_var('dsid') =='' && $dsid !='')?$dsid:$this->get_var('dsid'),
					//'DDSID'=> ($peid) ? $rs_oldd->fields['dsid'] : (($this->get_var('dsid') =='' && $dsid !='')?$dsid:$this->get_var('dsid')),
          'SESI'    	=> $comboSesi,
          //'NOURUT'    => $nourut,
		  'NOURUT'		=> ($peid) ? ($nourutnya) ? $nourutnya : $rs_oldd->fields['no_urut'] : $nourutnya, //$this->curr_slot_time($base,$dsid,$jam_masuk),
		  'VANTRI'  	=> $jml_antri,
		  'JAM_MASUK'	=> $jam_masuk,
	  	'time_slot' => $time_slot,
	  ));

    //no. panggil & waktu masuk pasien
    $sql = "SELECT a.start_hour,a.end_hour FROM doctor_schedule a WHERE a.dsid='$dsid'";
    $rs = $base->dbquery($sql);
    if (!$rs->EOF)
    {
      $js = intval($rs->fields['start_hour']);
      $je = intval($rs->fields['end_hour']);
      $jd = ($je-$js) * 60;
      $bg = $base->kcfg['lama_periksa'];
    }	


    #Fisio

    $sql_cb = "SELECT nama, pid as dochemo_id
			   FROM list_dokter a, doctor_dept b, department c
			   WHERE a.empid = b.empid 
			   		 AND b.did = c.did
					 AND lower(c.dept_code) like '%rehab%'
			   GROUP BY nama, dochemo_id
			   ORDER BY a.nama";
	$rs_cb = $base->dbquery($sql_cb);				
	$cmbdokter_hemo = $rs_cb->getmenu2('dochemo_id',$dochemo_id,true,false,0,'class="textbox"');	

	$sql_terapis = $base->dbquery("SELECT a.name_real,(a.pid)::TEXT as pid,b.is_discharged,a.is_nurse, b.empid,c.did,d.name_formal
							            FROM person a,emp b,doctor_dept c,department d
							            WHERE a.pid=b.pid AND c.did = d.did  AND b.is_discharged='f'  AND b.empid=c.empid AND c.did=23 ORDER BY a.name_real ");
	$list_terapis = $sql_terapis->getMenu2('terapis', $terapis, false, false, 0, 'class=textbox');	


	$sql_cb = "SELECT '(' || b.subname || ')## - ' || tdkname as tdkname, c.ptiid 
			   FROM department a, poly_tdk_sub b, poly_tdk_list c, poly_tdk_list_sub d
			   WHERE a.did = b.did 
			   		 AND b.ptsid = d.ptsid 
					 AND c.ptiid = d.ptiid
					 AND lower(a.dept_code) like '%rehab%'
					 AND c.is_del <> 't'
			   ORDER BY b.ptsid,c.tdkname";

	$rs_cb = $base->dbquery($sql_cb);				
	$cmbaddpaket = $rs_cb->getmenu2('ptiid',$ptiid,true,false,0,'class="textbox" id="ptiid"');	

	# perj_lab
	$sql_cbl = "SELECT b.nama as nama,(b.pid)::TEXT as pid 
              	FROM doctor_dept a,list_dokter b  
              	WHERE a.did=15 AND b.empid=a.empid AND b.is_dead='f' AND b.is_discharged='f'
			   	ORDER BY b.nama";
	$rs_cbl = $base->dbquery($sql_cbl);				
	$cmbdokter_lab = $rs_cbl->getmenu2('doclab_id',$doclab_id,true,false,0,'class="textbox"');	

	$sql_cbr = "SELECT a.name_real AS doctor,a.pid
                FROM person a 
                  INNER JOIN emp b ON a.pid=b.pid 
                  INNER JOIN doctor_dept c ON b.empid=c.empid
                WHERE a.is_doctor='t' AND b.is_discharged='f' 
                  AND a.is_dead='f'
                  AND c.did IN (SELECT did FROM department WHERE LOWER(dept_code)='rad') 
                ORDER BY a.name_real";
	$rs_cbr = $base->dbquery($sql_cbr);				
	$cmbdokter_rad = $rs_cbr->getmenu2('docrad_id',$docrad_id,true,false,0,'class="textbox"');

	# console: get list site #FT-173185-Perjanjian_Antar_Site
	$get_sites = $console->sub_masterdataGetListSite($base);
	$data_sites = json_decode($get_sites,true);
	
	$cbsites = '<select class="textbox" name="site" onchange="onDropdownSiteChange(this)">';
	$branches = [];
	if(count($data_sites['response']['data']) > 0){
		foreach($data_sites['response']['data'] as $data){
			$use_branch = ($data['use_branch']) ? 'true' : 'false';
			$sel = ($data['site_initial'] == $site_initial) ? 'selected' : '';
			$cbsites .= '<option value="'.$data['site_initial'].'" data-usebranch="'.$use_branch.'" data-sitesid="'.$data['sid'].'" '.$sel.'>'.$data['site_name'].'</option>';
			if($use_branch == 'true'){
				if(!isset($branches[$data['sid']])) $branches[$data['sid']] = array();
				foreach($data['branchs'] as $branch){
					array_push($branches[$data['sid']],$branch);
				}
			}
		}
	}
	$cbsites .= "</select>";
	$branches = json_encode($branches,JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
	$sql_cbrd = "SELECT a.name_real AS doctor,a.pid
                FROM person a 
                  INNER JOIN emp b ON a.pid=b.pid 
                  INNER JOIN doctor_dept c ON b.empid=c.empid
                WHERE a.is_doctor='t' AND b.is_discharged='f' 
                  AND a.is_dead='f'
                  AND c.did IN (SELECT did FROM department WHERE LOWER(dept_code)='radioterapi') 
                ORDER BY a.name_real";
	$rs_cbrd = $base->dbquery($sql_cbrd);				
	$cmbdokter_radioterapi = $rs_cbrd->getmenu2('docrdt_id',$docrdt_id,true,false,0,'class="textbox"');

	$tgl_order = $this->get_var('arr_tgl_order', date('Y-m-d'), 'txt');

	// Ubah ke timestamp
	//$timestamp = strtotime($tgl_order_awal);
// Decode URL (%20 jadi spasi)
$tgl_order_awal = urldecode($tgl_order);

// Ubah "Sept" jadi "Sep" agar dikenali strtotime
$tgl_order_awal = str_replace('Sept', 'Sep', $tgl_order_awal);

// Ubah ke timestamp
$timestamp = strtotime($tgl_order_awal);

// Format hasil akhir
$tgl_order_awal = date("d-m-Y H:i:s", $timestamp);
	// Format dengan tanda "-"
	$tgl_order_awal = date("d-M-Y H:i:s", $timestamp);
	//if($this->S['userdata']->pid == 1){
		//echo $tgl_order_awal;
		
	
	//}
    $tpl->assign(array(
		'BRANCHES' => $branches,
	    'CBSITES' => $cbsites,
          'AHREF'   => '?mod=perjanjian_baru&cmd=act_janji&'.MYSID,
          'CMBDOKTER_LAB'			=> $cmbdokter_lab, # perj_lab
          'CMBDOKTER_RAD'			=> $cmbdokter_rad, # perj_lab
	  'CMBDOKTER_HEMO'			=> $cmbdokter_hemo,
	 'CMBDOKTER_RDT'			=> $cmbdokter_radioterapi,

          'CB_TERAPIS'			=> $list_terapis,
          'CMBADDPAKET'	=> $cmbaddpaket,
		  'MODE'   => $this->get_var('mode'),
		  'PEID'   => $this->get_var('peid'),
          'NAMA'    => $base->getlang('Nama'),	
		  'TTL'		=> $base->getlang('Tempat Lahir, Tanggal Lahir'),
          'ALAMAT'  => $base->getlang('Alamat'),
		  'KANTOR'  => $base->getlang('Kantor'),
		  'LAYANAN'	=> $base->getlang('Layanan'),
		  'TLP'			=> $base->getlang('No.Telepon'),
		  'TLP1'		=> $base->getlang('Mobile Phone'),
		  'HIDDEN'  => "<input type=hidden name=mod value='perjanjian_baru'><input type=hidden name=cmd value='act_janji'><input type=hidden name=pid value='".$pid."'>",
          'TITLE'   => $base->getlang('Registrasi Perjanjian Pasien'),
		  'SUBMIT'	=> 'Submit',
		  'SID'			=> MYSID,
		  'Jenis_Kelamin' => $base->getlang('Jenis Kelamin'),
		  'Laki-laki'=>$base->getlang('Laki-laki'),
		  'Perempuan'=>$base->getlang('Perempuan'),
		  'Rawat_Inap'=>$base->getlang('Rawat Inap'),
		  'Rawat_Jalan'=>$base->getlang('Rawat Jalan'),
		  'ODC'=>$base->getlang('ODC'),
		  'OK'=>$base->getlang('Ruang Operasi'),
		  'SE4'		=> $lay=='4'?'checked':'',
		  'FROM_POLI'	=> $from_poli,
		  'SE6'		=> $lay=='6'?'checked':'', # perj_lab
		  'SE7'		=> $lay=='7'?'checked':'', # perj_lab
		  'VLAY'	=> $lay, # perj_lab
		  'VNOTES_LAB'=> $notes_lab,
		  'VNOTES_RAD'=> $notes_rad,
		'VNOTES_RDT'=> $notes_rdt,

			'darimana' => $this->get_var('darimana'),
			'alasan_perjanjian' => $this->get_var('alasan'),
			'regpidnya' => $this->get_var('regpid'),
			'arr_bill_id' => $this->get_var('arr_bill_id'),
			'SITE_SID' => $site_sid,
			'tgl_order' => htmlspecialchars($tgl_order_awal),
			'notes_awal' => $this->get_var('notes_awal'),
			'notes_diag' => $this->get_var('notes_diag')
		));

		if($this->get_var('darimana') == 'perjanjian_upj'){
			if($lay == 6){
				$arr_lpid = $this->get_var('arr_base_id'); 
				$sql_lab = "SELECT * FROM laboratory_param WHERE lpid IN ($arr_lpid)";
        $rb      = $base->dbquery($sql_lab);

        if(!$rb->EOF)
        {
          while(!$rb->EOF)
          {
            $tpl->assignDynamic('row_lab',array(
              'VLPID' => $rb->fields['lpid'],
              'VNAMA_PARAM'=> $rb->fields['lpname'],
            ));

            $tpl->parseConcatDynamic('row_lab');
            $rb->moveNext();

          }
        }
			}else if($lay == 7){
        $arr_rsid = $this->get_var('arr_base_id');
        $sql_rad = "SELECT * FROM radiologi_setup WHERE rsid IN ($arr_rsid)";
        $rb      = $base->dbquery($sql_rad);

        if(!$rb->EOF)
        {
          while(!$rb->EOF)
          {
            $tpl->assignDynamic('row_rad',array(
              'VRSID' => $rb->fields['rsid'],
              'VNAMA_PARAM'=> $rb->fields['jenis_periksa'],
            ));

            $tpl->parseConcatDynamic('row_rad');
            $rb->moveNext();

          }
        }
      }

		}

    $this->tpl = $tpl;
  }/*}}}*/
	function sub_janji_baru_27Apr2016($base)/*{{{*/
	{
		$base->db->debug = false; # DEBUG
		$tpl = $base->_get_tpl('perjanjian_form.html');
		$tpl->defineDynamicBlock('rawat');
		$tpl->defineDynamicBlock('poli');
		$tpl->defineDynamicBlock('tom');
		$d = new DateParse();
		$lay=$this->get_var('lay');
		$peid=$this->get_var('peid');
		if($peid) {
				$this->Q['pid'] = $base->dbGetOne("SELECT pid FROM perjanjian WHERE peid = $peid");
				if($this->Q['pid']==0) $this->Q['pid'] = 'NULL';
		}
		$pid=$this->get_var('pid', 'NULL');
		
        $sqlri = "select count(*) from regpatient a
                where a.is_inpatient = true
                and a.pid = $pid
                and a.bill_status <> 2
                and a.is_discharged = false";
        $hasilri = $this->get_var($base->dbGetOne($sqlri),0);
        $tpl->assign(array(
        'STATRI'  => $hasilri,
        'ALERTRI' => $base->getLang('Pasien sedang menjalani Rawat Inap'),
        'RB_LAYANAN'=>'<input type="radio" name="lay" value="1" onclick="return hilang();" {SE1} />
		               {Rawat_Inap}
                       <input type="radio" name="lay" value="2" onclick="return hilang();" {SE2} />
		               {Rawat_Jalan}
		               <input type="radio" name="lay" value="3" onclick="return hilang();" {SE3} />
                       {ODC}'
        ));
  /*      if($lay=='')
		{
		
		$sql1= "select *, TO_CHAR(date_birth, 'DD') as tgl,TO_CHAR(date_birth, 'MM') as bln,
					TO_CHAR(date_birth, 'YYYY') as thn from perjanjian where peid=$peid";
		$rss= $base->db->Execute($sql1);
		//$rs1[0]	=$this->get_var('nama');
		$tpl->assign(array(
				
				'VPID'	=> $this->get_medical_record_id($pid),
				'VNAMA'	=> $rss->fields['nama'],
				'VALT'	=> $rss->fields['alamat'],
				'VKTR'	=> $rss->fields['nama_kantor'],
				'VTLP'	=> $rss->fields['telp_kantor'],
				'VTLP1'	=> $rss->fields['telp'],
				'VBIRTH_PLACE' => $rss->fields['birth_place'],
					
				'BYEAR'     => $rss->fields['thn'],
				'OPT_DATE'  => $d->get_combo_option_date($rss->fields['tgl']),
				'OPT_MONTH'  => $d->get_combo_option_date($rss->fields['bln']),
				'SE1'		=> '',
				'SE2'		=> $lay=='2'?'checked':'',
				'SEXL'	=> $rss->fields['sex']=='m'?'checked':'',
				'SEXP'	=> $rss->fields['sex']=='f'?'checked':'',
			));
		}
		else
		
		*/ if($lay=='2')
		{	
			$pid=@intval($this->get_var('pid'))=='0'?'':$pid;
			$rs1[0]	=$this->get_var('nama');
			$rs1[1]	=$this->get_var('alt');
			$rs1[2]	=$this->get_var('ktr');
			$rs1[3]	=$this->get_var('tlp');
			$rs1[4]	=$this->get_var('tlp1');
			$rs1[5]	=$this->get_var('sex');
			//luthfi
			$rs1[6]	=$this->get_var('birth_place');
			//$date_birth = $this->get_var('byear')."-".$this->get_var('bmonth')."-".$this->get_var('bdate');
			//$rs1[7]	=$date_birth; //$rsl= $date_birth; 	
			$rs1[7]	=$this->get_var('byear');
			$rs1[8]	=$d->get_combo_option_date($this->get_var('bdate'));
			$rs1[9]	=$d->get_combo_option_month($this->get_var('bmonth'));
			//
			$tpl->assign(array(
			'VPID'	=> $this->get_medical_record_id($pid),
			'VNAMA'	=> $rs1[0],
			'VALT'	=> $rs1[1],
			'VKTR'	=> $rs1[2],
			'VTLP'	=> $rs1[3],
			'VTLP1'	=> $rs1[4],
			'VBIRTH_PLACE' => $rs1[6],
				
			'BYEAR'     => $rs1[7],
			'OPT_DATE'  => $rs1[8],
			'OPT_MONTH'  =>$rs1[9],
			'SE1'		=> '',
			'SE2'		=> $lay=='2'?'checked':'',
			'SEXL'	=> $rs1[5]=='m'?'checked':'',
			'SEXP'	=> $rs1[5]=='f'?'checked':'',
			'VNOTES' => '',
			));
			
		 }
		 else
		 {
		 	
			 if($pid!='')
			{
					$sql	="select a.*,a.name_real||''||coalesce(a.name_marga,'') as nama from person a where a.pid=$pid";
					$rs	= $base->db->Execute($sql);
			}
			else
			{
					$pid	='';
					$rs[]='';
			}
			$tgl = $rs->fields['date_birth'];
						
			$tpl->assign(array(
			'VPID'	=> $this->get_medical_record_id($pid),
			'VNAMA'	=> $rs->fields['nama'],
			'VALT'	=> $rs->fields['addr_str1'],
			'VKTR'	=> $rs->fields['workplace'],
			'VTLP'	=> $rs->fields['ph_nr'],
			'VTLP1'	=> $rs->fields['mobile_nr'],
			'VBIRTH_PLACE' => $rs->fields['birth_place'],			
			'BYEAR'     => $this->date_part_year($tgl),
			'OPT_DATE'  => $d->get_combo_option_date($this->date_part_day($tgl)),
			'OPT_MONTH'  => $d->get_combo_option_month($this->date_part_month($tgl)),
			'SE1'		=> '',
			'SE2'		=> '',
			'SEXL'	=> $rs->fields['sex']=='m'?'checked':'',
			'SEXP'	=> $rs->fields['sex']=='f'?'checked':'',
			'VNOTES' => '',
			));
		}
		$pilih = $this->get_var('pilih');
			
		//elfan
		if(($peid!='')&&(empty($pilih))){  
			$sql1 = "select *, TO_CHAR(date_birth, 'DD') as tgl, TO_CHAR(date_birth, 'MM') as bln, TO_CHAR(date_birth, 'YYYY') as thn,
							TO_CHAR(tgl_janji, 'DD') as d_janji, TO_CHAR(tgl_janji, 'MM') as m_janji, TO_CHAR(tgl_janji, 'YYYY') as y_janji,
							TO_CHAR(tgl_janji, 'HH24:mi') as t_janji, tgl_janji, no_urut, doctor_id, did, dsid  
					 from perjanjian where peid=$peid";
			$rss  = $base->db->Execute($sql1);
			//$rs1[0]	=$this->get_var('nama');
			$tpl->assign(array(
			'VPID'		=> $this->get_medical_record_id($pid),
			'VNAMA'		=> $rss->fields['nama'],
			'VALT'		=> $rss->fields['alamat'],
			'VKTR'		=> $rss->fields['nama_kantor'],
			'VTLP'		=> $rss->fields['telp_kantor'],
			'VTLP1'		=> $rss->fields['telp'],
			'VBIRTH_PLACE' => $rss->fields['birth_place'],
				
			'BYEAR'     => $rss->fields['thn'],
			'OPT_DATE'  => $d->get_combo_option_date($rss->fields['tgl']),
			'OPT_MONTH' => $d->get_combo_option_date($rss->fields['bln']),
			'SE1'		=> '',
			'SE2'		=> $lay=='2'?'checked':'',
			'SEXL'		=> $rss->fields['sex']=='m'?'checked':'',
			'SEXP'		=> $rss->fields['sex']=='f'?'checked':'',
			'VNOTES'	=> $rss->fields['notes'],
			));
			//erik
			$d_janji = $rss->fields['d_janji'];
			$m_janji = $rss->fields['m_janji'];
			$y_janji = $rss->fields['y_janji'];
			$t_janji = $rss->fields['t_janji'];
			$u_janji = $rss->fields['no_urut'];
			$doc_janji = $rss->fields['doctor_id'];
			$did_janji = $rss->fields['did'];
			$dsid_janji = $rss->fields['dsid'];
		}
		//end elfan	
		$rs_kelas=$base->dbquery("SELECT class_name,hcid from hotel_class order by hcid ");

		$tpl->assign(array(
			'Harap tidak mengosongkan nama, tempat tanggal lahir dan alamat' => 
			$base->getLang('Harap tidak mengosongkan nama, tempat tanggal lahir dan alamat'),
			//'poli'							=> 	'',
			'MODE'								=>	$this->get_var('mode'),
			'PEID'								=>	$this->get_var('peid'),
			'KELAS'								=>	$base->getLang('Kelas'),
			'NOTES'								=>	$base->getLang('Notes'),
			'EXP_DATE'							=>	$base->getLang('Waktu Validasi Pemesanan'),
			'CONTACT_NAME'							=>	$base->getLang('Nama Kontak yang Dihubungi'),
			'CONTACT_PHONE'							=>	$base->getLang('No. Telepon kontak'),
			'ETC'								=>	$base->getLang('Informasi Lain'),
			'HARI'								=>	$base->getLang('Hari'),
			'VKELAS'							=>	$rs_kelas->getmenu2('hcid',$hcid,true,false,0,'class="textbox"'),
			'CLNAME'							=>	$this->get_var('clname'),
			'VROOM_NR'							=>	$this->get_var('room_nr'),
			'VBED_NR'							=>	$this->get_var('bed_nr'),
			
			'OK'							=>	$base->getLang('OK'),
			'VK'							=>	$base->getLang('VK'),
            'RIB'							=>	$base->getLang('Rawat Inap Biasa'),
            'surg_type_alert'               =>  $base->getLang('Harap memilih jenis perawatan'),
			
			'LIHAT_KETERSEDIAAN_KAMAR_RAWAT'		=>	$base->getLang('Pilih Kamar Rawat'),
			'KAMAR_/_RUANG'							=>	$base->getLang('Kamar / Ruang'),
			'NO._TEMPAT_TIDUR'						=>	$base->getLang('No Tempat Tidur'),
			'Isi_Waktu_Validasi_Pemesanan_Maksimum2hari'			=> $base->getLang('Isi Waktu Validasi Pemesanan Maksimum 2 hari'),
			'Maksimum 2 Hari'						=> $base->getLang('Maksimum 2 Hari'),
			'Harap Mengisi Jadwal Dokter'		    => $base->getLang('Harap Mengisi Jadwal Dokter'),
			'Pemesanan harus masa yang akan datang'	=> $base->getLang('Pemesanan harus masa yang akan datang'),
			'Harap memilih jenis kelamin'		    => $base->getLang('Harap memilih jenis kelamin'),
			'Harap memilih Layanan'				    => $base->getLang('Harap memilih Layanan'),
			'ROOM_BOOK_DATE'			            => $base->getLang('Janji Untuk Tanggal'),
			'SURGERY_TYPE'				            => $base->getLang('Jenis Perawatan'),
			'DOCTOR'				                => $base->getLang('Dokter Operasi'),
			'SURG_BOOK_DATE'				        => $base->getLang('Tanggal Operasi'),
			'SURG_ROOM_VK'				            => $base->getLang('Kamar Operasi VK'),
			'SURG_ROOM_OK'				            => $base->getLang('Kamar Operasi OK'),
			'DIAGNOSE'				                => $base->getLang('Diagnosa Awal'),
			//'JUMLAH_ANTRI'      => $base->getLang('Jumlah Antrian').' : ',
		));
		//break;
		//case 2:
		//rawat jalan
		//$tpl->Assign('rawat','');
		$tpl->assign(array(
			//'rawat'			=> '',
			'LIHAT_JADWAL_DOKTER'		=>$base->getLang('Pilih Jadwal Dokter'),
			'TGLREG'			=>$base->getLang('Tanggal Registrasi'),
			'KLINIK_/_DEPARTMENT'		=>$base->getLang('Poliklinik'),
			'SESI_PERIKSA'			=>$base->getLang('Waktu Praktek'),
			'No_Urut'			=>$base->getLang('No Urut'),
			'Jam_Masuk_Pasien'		=>$base->getLang('Jam Masuk Pasien'),
			'NAMA_DOKTER'			=>$base->getLang('Dokter Pemeriksa'),
			'JUMLAH_ANTRI'			=> $base->getLang('Jumlah Antrian').' : ',
			'PID'									=> $pid,
		));
	
		//utk tgl 
		//$tgl_skr = date("Y, m, j");
		$d = @intval($this->get_var('d',date('j')));
		$m = @intval($this->get_var('m',date('m')));
		$y = @intval($this->get_var('y',date('Y')));
		$d1 = @intval(date('j'));
		$m1 = @intval(date('m'));
		$y1 = @intval(date('Y'));
		$pilih = $this->get_var('pilih');
		
		if ($d && $m && $y){ 
			$tstamp = mktime(date('G'),0,0,$m,$d,$y);
		}else{ 
			$tstamp = time();
		}
	
		if($pilih=='') {
			//$tstamp = mktime(date('G'),0,0,$m,$d+1,$y);
			//erik
			if(($peid!='')&&(empty($pilih))){  
				$tstamp = mktime(date('G'),0,0,$m_janji,$d_janji,$y_janji);
			}else{
				$tstamp = mktime(date('G'),0,0,$m,$d,$y);
			}
			$d = date('d',$tstamp);
			$m = date('m',$tstamp);
			$y = date('Y',$tstamp);
			$d1 = date('d',$tstamp);
			$m1 = date('m',$tstamp);
			$y1 = date('Y',$tstamp);
		}
		// tgl untuk registrasi
		$tgls = "<select name=\"d\" class=\"textbox\">\r\n" .
				  dateparse::get_combo_option_date($d) .
				"</select>&nbsp;/&nbsp;\r\n";
		$tgls .= "<select name=\"m\" class=\"textbox\">\r\n" .
				  dateparse::get_combo_option_month($m) .
				"</select>&nbsp;/&nbsp;\r\n";
		$tgls .= "<select name=\"y\" class=\"textbox\">\r\n" .
				  dateparse::get_combo_option_year($y,date('Y'),date('Y')+1) .
				"</select>\r\n";
				
		// tgl untuk surgery
		$tglsurg = "<select name=\"d_surg\" class=\"textbox\">\r\n" .
				  dateparse::get_combo_option_date($d) .
				"</select>&nbsp;/&nbsp;\r\n";
		$tglsurg .= "<select name=\"m_surg\" class=\"textbox\">\r\n" .
				  dateparse::get_combo_option_month($m) .
				"</select>&nbsp;/&nbsp;\r\n";
		$tglsurg .= "<select name=\"y_surg\" class=\"textbox\">\r\n" .
				  dateparse::get_combo_option_year($y,date('Y'),date('Y')+1) .
				"</select>\r\n";
		//utk dept
		$sql = "SELECT name_formal,did FROM department WHERE is_sub_dept='t'";
		$rs2 = $base->dbquery($sql);
   
		$defdid = '';
		$did=$this->get_var('did');
		if ($did == '') $did = $defdid;
		$did = @intval($did);
		
		//erik
		if(($peid!='')&&(empty($pilih))){  
			$did = $did_janji;
		}
		
		//Utk link lihat dokter
		$dates = getdate($tstamp);
		//$rdates = getdate($rdate);		
		$numday = $dates['wday'];
		//$numday = $rdates['wday'];
		
		// buat combo or_room
		$sql = "SELECT room_name,orrid FROM or_room";
		$rs_orr  = $base->dbQuery($sql);
		
		// buat combo or_room
		$sql = "SELECT room_name,obrid FROM ob_room WHERE type=1";
		$rs_obr  = $base->dbQuery($sql);
		
		// buat combo daftar dokter
		$sql = "SELECT nama,pid FROM list_dokter";
		$rs_doc  = $base->dbQuery($sql);
		
		$tpl->assign(array(
				
				'DAY'			=> $d,
				'MONTH'		=> $m,
				'YEAR'		=> $y,
				'H'				=> $this->get_var('h'),
				'I'				=> $this->get_var('i'),
				'MM'			=> $m,
				'DD'			=> $d,
				'YY'			=> $y,
				'MM1'			=> $m1,
				'DD1'			=> $d1,
				'YY1'			=> $y1,
				'DDID'		=>$this->get_var('did'),
				'VNUMDAY'	=> $numday,
				
			  'VDOCTOR'		=> $rs_doc->getMenu2('doc_id',$doc_id,false,false,0,"class=\"textbox\""),
			  'VTGLREG'		=> $tgls,
			  'VSURG_DATE'		=>$tglsurg,
			  'VSURG_ROOM_OK' => $rs_orr->getMenu2('orrid',$orrid,false,false,0,"class=\"textbox\""),
			  'VSURG_ROOM_VK' => $rs_obr->getMenu2('obrid',$obrid,false,false,0,"class=\"textbox\""),
			  'SELECT'       => $rs2->getMenu2('did',$did,true,false,0,"class=\"textbox\"")
			
			));	
	
		loadclass('modules.doctorservice');
		$ds = new doctorservice($base);
	
		$sesi = $ds->get_available_session($base,$did,$tstamp);
		$jstr = "<script language=\"javascript\">\r\nvar antri=new Array();\r\nvar astatus=new Array();\r\n";
		$strs = "<select name=\"dsid\" class=\"textbox\" onChange=\"var a=this.options[this.selectedIndex].value;if (antri[a]) {antrian.innerHTML=antri[a] + ' pasien ' + astatus[a];nomer_urut.value=(intval(antri[a])+1);nourut.innerHTML=(intval(antri[a])+1)}else{ antrian.innerHTML='[".$base->getLang('jadwal tidak terdaftar')."]';nomer_urut.value=1;nourut.innerHTML='1';}\" >\r\n";
	
		$jml_antri = "?";
		$i = 0;
		$default_antrian = "?";
		
		$strs .= "<option></option>";
		$dsid=@intval($this->get_var('dsid'));
		if(($peid!='')&&(empty($pilih))){  
			$dsid = $dsid_janji;
		}
		foreach ($sesi as $k=>$v)
		{
		  if ($dsid != '')
		  {
			$v['selected'] = '';
			if ($dsid == $v['dsid'])
			{          
						$v['selected'] = 'selected';
			}
		  }
		  $jstr .= "antri[{$v['dsid']}] = '<strong>{$v['jml']}</strong>';\r\n";
		  $jstr .= "astatus[{$v['dsid']}] = '<font color=red>{$v['status']}</font>';\r\n";
		  $strs .= "<option value='{$v['dsid']}' {$v['selected']}>{$v['jadwal']}</option>\r\n";
		  if ($v['selected'] != '')
		  {
			$dsid = $v['dsid'];
			$jml_antri = $v['jml'] . ' <font color=red>'. $v['status'].'</font>';
			$doctor_id = $v['doctor_id'];
		  }
		  if ($i == 0)
		  {
			$default_antrian = $v['jml'];
			$default_doctor_id = $v['doctor_id'];
		  }
		  $i++;
		}
		$strs  .= "</select>\r\n";
		
		$jstr .= "</script>\r\n";
	
	
		$nourut = 1;		
		if (($jml_antri == "?") && ($default_antrian != "?"))
		{
		  $jml_antri = "<strong>$default_antrian</strong> ".$base->getLang('pasien').""; //row pertama pasti ke select
		  $nourut = intval($default_antrian) + 1;
		}
		elseif ($jml_antri != "?")
		{			
		  $nourut = $jml_antri + 1;
		  $jml_antri = "<strong>$jml_antri</strong> ".$base->getLang('pasien')."";
		}
		
		if ($jml_antri == "?")
		{
		  $jml_antri = '['.$base->getLang('jadwal tidak terdaftar').']';
		}
	
		if ($doctor_id == '') $doctor_id = $default_doctor_id;
		
		$sql_doc = "SELECT b.pid,b.name_real,c.ir_code,c.short_id
				FROM
				  person b,emp c,doctor_dept d
				WHERE
				  b.is_doctor='t' AND b.pid=c.pid AND
				  c.is_discharged='f' AND b.is_dead='f' AND c.empid=d.empid AND
				  d.did='$did'";
		$rs = $base->dbquery($sql_doc); 
		$str  = '<select name="doctor_id" class="textbox">';
		$str .= '<option></option>';
			
		$y = @intval($this->get_var('y'));
		$m = @intval($this->get_var('m'));
		$d = @intval($this->get_var('d'));
		$doc_id = @intval($this->get_var('doctor_id'));
		$dsid = @intval($this->get_var('dsid'));
		
		//erik
		if(($peid!='')&&(empty($pilih))){  
			$doctor_id = $doc_janji;
		}
		
		while (!$rs->EOF)
		{
		  $sel = '';
		  if ($rs->fields['pid'] == $doctor_id) $sel = 'selected';
		  $str .= "<option value=\"{$rs->fields['pid']}\" $sel>".$rs->fields['short_id'] .' '. $rs->fields['name_real'] . ' ' . $rs->fields['ir_code'] . "</option>\r\n";
		  $rs->moveNext();
		}
		$str  .= "</select>\r\n";
		
		
		
		//cek jadwal sebelumnya berdasarkan tanggal dan jam
		$sql = "select a.* from doctor_unschedule a,all_doctor_schedule b 
							 where a.pid='$doc_id' and b.dsid='$dsid' and (select EXTRACT(month from mulai))='$m' 
												 and '$d' BETWEEN (select EXTRACT(day from mulai)) and (select EXTRACT(day from akhir)) 
												 and (select EXTRACT(year from mulai))='$y'  
												 and (b.start_hour BETWEEN (select EXTRACT(hour from mulai)) and (select EXTRACT(hour from akhir)) or b.end_hour BETWEEN (select EXTRACT(hour from mulai)) and (select EXTRACT(hour from akhir)))";

		$rs_cek = $base->dbquery($sql);
		$id_dok = $rs_cek->fields['pid'];
		$str_doc =($rs_cek->fields['pid'] == $doc_id && $doc_id !='')? "Dokter sedang berhalangan": '';
		if($rs_cek->fields['pid'] == $doc_id && $doc_id !='')  // kalu dokter berhalangan
			$tpl->assign('IS_DOK_HALANG','t');
		else
			$tpl->assign('IS_DOK_HALANG','f');

		if($rs_cek->fields['pid'] == $doc_id && $doc_id !='' && $rs_cek->fields['pid_change']!='') $doc_cad = $rs_cek->fields['pid_change'];

		// menampilkan dokter cadangan
		$sql_doc_cad = "select a.nama,a.pid from list_dokter a,doctor_dept b where a.empid=b.empid 
																and a.is_discharged='f' AND a.is_dead='f' and b.did='$did' and a.pid !='$doc_id'";
		$rs= $base->dbquery($sql_doc_cad);
		$str_doc_backup = $rs->getmenu2('doc_cad',$doc_cad,true,false,0,'class="textbox"');

		$dok_backup = ($str_doc !='' )? 	"<tr valign=\"top\"><td align=\"left\" bgcolor=\"EAF6EC\">Dokter Pengganti</td><td colspan=\"3\" align=\"left\" bgcolor=\"#F5F5F5\">".$str_doc_backup."</td></tr>": "";

        $queued = false;
		if($dsid!=''){
            // <--
            // @since 2004/10/04 15:11:00
            #$base->kcfg['soft_error'] = true;
            #$base->db->debug = true;

            $reg_date = date("Y-m-d",mktime(0,0,0,date($m),date($d),date($y)));

            $sql = 'SELECT '.
                        'COUNT(peid) '.
                   'FROM '.
                        'perjanjian '.
                   'WHERE '.
                        "DATE(tgl_janji) = DATE('$reg_date') AND ".
                         "dsid = $dsid";
            $jml_antri = $base->dbgetOne($sql);

            $sql = 'SELECT '.
                        'COUNT(1) '.
                   'FROM '.
                        'regpatient '.
                   'WHERE '.
                        "DATE(reg_date) = DATE('$reg_date') AND ".
                         "dsid = $dsid";

            $jml_antri += $base->dbgetOne($sql);

            $vpid = $pid == '' ? 0 : $pid;
            $sql = 'SELECT urutan '.
                   'FROM perjanjian '.
                   'WHERE '.
                        "DATE(tgl_janji) = DATE('$reg_date') AND ".
                        "pid = $vpid AND ".
                        "dsid = $dsid";
            $res = $base->dbQuery($sql);
            if (!$res->EOF) {				
                $nourut = $res->fields['urutan'];
                $queued = true;
            }
			#echo "nourut1 : ".$nourut;
			
            $sql = 'SELECT ' .
                     'MAX(max_urut) ' .
                   'FROM (' .
                     'SELECT ' .
                       'MAX(urutan) AS max_urut '.
                     'FROM perjanjian '.
                     "WHERE DATE(tgl_janji) = DATE('$reg_date') AND dsid = $dsid" .
                     'UNION '.
                     'SELECT '.
                       'MAX(urutan) AS max_urut '.
                     'FROM regpatient '.
                     "WHERE DATE(reg_date) = DATE('$reg_date') AND dsid = $dsid".
                   ') AS tb_urut';

            $nourut = ((int) $base->dbGetOne($sql)) + 1;			
			
        }
		else
		{
			$nourut = 0;
		}
			
        if (($jml_antri == "?") && ($default_antrian != "?")) 
		{
            $jml_antri = "<strong>$default_antrian</strong> pasien"; //row pertama pasti ke select
        } 
		elseif ($jml_antri != "?") 
		{
            #$nourut =  ($queued) ? $nourut : $jml_antri + 1;
            $jml_antri = "<strong>$jml_antri</strong> pasien";
        }
		
		// dadan. 
		$h = $this->add_zero(@intval($this->get_var('h')),2);
		$i = $this->add_zero(@intval($this->get_var('i')),2);
		//erik
		if(($peid!='')&&(empty($pilih))){  
			$jam_masuk = $t_janji;
			$nourutnya = $u_janji;
		}else{
			$jam_masuk = $h.":".$i;
			$nourutnya = $this->curr_slot_time($base,$dsid,$jam_masuk);
		}
		
		$tpl->assign(array(
					'DISABLE_DOCTOR'=>($str_doc !='')? 'true':'false',
					'CEK_DOK'=>$str_doc,
					'DOC_CADANGAN'=>$dok_backup,
          'VDOKTER' => $str,
					'DDOCTOR_ID'=>($this->get_var('doctor_id') =='' && $default_doctor_id !='')? $default_doctor_id : $this->get_var('doctor_id'),
					'DDSID'=>($this->get_var('dsid') =='' && $dsid !='')?$dsid:$this->get_var('dsid'),
          'SESI'    	=> $jstr . $strs,
          //'NOURUT'    => $nourut,
		  'NOURUT'		=> $nourutnya, //$this->curr_slot_time($base,$dsid,$jam_masuk),
		  'VANTRI'  	=> $jml_antri,
		  'JAM_MASUK'	=> $jam_masuk,
	  
	  ));

    //no. panggil & waktu masuk pasien
    $sql = "SELECT a.start_hour,a.end_hour FROM doctor_schedule a WHERE a.dsid='$dsid'";
    $rs = $base->dbquery($sql);
    if (!$rs->EOF)
    {
      $js = intval($rs->fields['start_hour']);
      $je = intval($rs->fields['end_hour']);
      $jd = ($je-$js) * 60;
      $bg = $base->kcfg['lama_periksa'];
    }

    
    $tpl->assign(array(
          'AHREF'   => '?mod=perjanjian_baru&cmd=act_janji&'.MYSID,
		  'MODE'   => $this->get_var('mode'),
		  'PEID'   => $this->get_var('peid'),
          'NAMA'    => $base->getlang('Nama'),	
		  'TTL'		=> $base->getlang('Tempat Lahir, Tanggal Lahir'),
          'ALAMAT'  => $base->getlang('Alamat'),
		  'KANTOR'  => $base->getlang('Kantor'),
		  'LAYANAN'	=> $base->getlang('Layanan'),
		  'TLP'			=> $base->getlang('No.Telepon'),
		  'TLP1'		=> $base->getlang('Mobile Phone'),
		  'HIDDEN'  => "<input type=hidden name=mod value='perjanjian_baru'><input type=hidden name=cmd value='act_janji'><input type=hidden name=pid value='".$pid."'>",
          'TITLE'   => $base->getlang('Registrasi Perjanjian Pasien'),
		  'SUBMIT'	=> 'Submit',
		  'SID'			=> MYSID,
		  'Jenis_Kelamin' => $base->getlang('Jenis Kelamin'),
		  'Laki-laki'=>$base->getlang('Laki-laki'),
		  'Perempuan'=>$base->getlang('Perempuan'),
		  'Rawat_Inap'=>$base->getlang('Rawat Inap'),
		  'Rawat_Jalan'=>$base->getlang('Rawat Jalan'),
		  'ODC'=>$base->getlang('ODC'),
		));

    $this->tpl = $tpl;
  }/*}}}*/
  
  
  /* -------- BEGIN : JANGIR ----------- */
  function _fill_tpl_static_vars(&$base,&$d,&$tpl)/*{{{*/
  {
    $tpl->assign(array(
          				'REG_DATE' => $base->getLang('Tanggal Registrasi'),
          				'REG_DATE' => 'Tanggal Registrasi 111',
					'REG_TIME' => $base->getLang('Waktu Registrasi'),
          				'TITLE_P' => $base->getLang('KETERANGAN TENTANG PASIEN'),
					'TITLE' => $base->getLang('Title'),
          				'NAME_PATIENT'=> $base->getLang('nama sendiri'),
          				'NAME_F'      => $base->getLang('nama keluarga'),
					'NAME_FAMILY' => $base->getLang('Nama Keluarga'),
					'NAME_REAL' => $base->getLang('Nama Asli'),
					'WORKPLACE' => $base->getLang('Tempat Kerja'),
					'JOB' => $base->getLang('Pekerjaan'),
					'BIRTH_PLACE' => $base->getLang('Tempat Lahir'),
					'DATE_BIRTH' => $base->getLang('Tanggal Lahir'),
					'SEX' => $base->getLang('Jenis Kelamin'),
					'STATUS' => $base->getLang('Status'),
					'MALE' => $base->getLang('Laki-laki'),
					'FEMALE' => $base->getLang('Perempuan'),
					'BLOOD_GROUP' => $base->getLang('Golongan Darah'),
         		    		'ADDR_DESC'  => $base->getLang('Informasi Alamat'),
					'ADDR_STR' => $base->getLang('Jalan'),
					'ADDR_CITY' => $base->getLang('Kota'),
					'ADDR_ZIP' => $base->getLang('Kode POS'),
					'KELURAHAN' => $base->getLang('Kelurahan'),
					'KECAMATAN' => $base->getLang('Kecamatan'),
					'KABUPATEN' => $base->getLang('Kabupaten'),
					'ADDR_PROV' => $base->getLang('Propinsi'),
					'ETHNIC_ORIG' => $base->getLang('Suku'),
					'CITIZENSHIP' => $base->getLang('Kewarganegaraan'),
					'PH_CODE' => $base->getLang('Kode Telepon'),
					'PH_NR' => $base->getLang('Nomor Telepon'),
					'OPH_CODE' => $base->getLang('Kode Telepon Kantor'),
					'OPH_NR' => $base->getLang('Nomor Telepon Kantor'),
					'MOBILE_NR' => $base->getLang('Nomor Hp'),
					'WORKPLACE'	=> $base->getLang('Nama Kantor'),
					'OFF_ADDR' => $base->getLang('Alamat Kantor'),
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
					'RELIGION' => $base->getLang('Agama'),
					'GUARANTOR' => $base->getLang('Penanggung Biaya'),
					'ALERGY' => $base->getLang('Alergi'),
					'CONTACT_PERSON' => $base->getLang('Keluarga Terdekat yang dapat di hubungi'),
					'CONTACT_RELATION' => $base->getLang('Hubungan Keluarga'),
          				'KETERANGAN KELUARGA' => $base->getLang('KETERANGAN KELUARGA'),
					'KETERANGAN KESEHATAN' => $base->getLang('KETERANGAN KESEHATAN'),
          				'CONTACT_ADDR_DESC' => $base->getLang('Informasi domisili'),
					'CONTACT_ADDR' => $base->getLang('Alamat Famili'),
					'CONTACT_CITY' => $base->getLang('Kota'),
					'CONTACT_ZIP' => $base->getLang('Kode POS'),
					'CONTACT_KELURAHAN' => $base->getLang('Kelurahan'),
					'CONTACT_KECAMATAN' => $base->getLang('Kecamatan'),
					'CONTACT_KABUPATEN' => $base->getLang('Kabupaten'),
					'CONTACT_PROV' => $base->getLang('Propinsi'),
					'CONTACT_PHCODE' => $base->getLang('Kode Telepon'),
					'CONTACT_PHNR' => $base->getLang('Nomor Telepon'),
					'CONTACT_MOBILENR' => $base->getLang('Nomor Hp'),
					'PATIENT_TYPE' => $base->getLang('Tipe Pasien'),
					'PENJAMIN' => $base->getLang('Penjamin'),
					'PENJAMIN_A'=>$base->getLang('Perusahaan'),
					'NOPEG'=>$base->getLang('No Pegawai'),
					'NAMAPEG'=>$base->getLang('Nama Pegawai'),
					'BAGIAN'  =>$base->getLang('Bagian'),
					'GROUP'=>$base->getLang('Group'),
					'HUBPEG'=>$base->getLang('Hubungan'),
					'IS_DEAD' => $base->getLang('IS DEAD'),
					'IS_EMP' => $base->getLang('Pegawai Negeri'),
					'IS_DOCTOR' => $base->getLang('Dokter'),
					'IS_NURSE' => $base->getLang('Perawat'),
					'IS_DEL' => $base->getLang('IS DEL'),
					'YES' => $base->getLang('Ya'),
					'NO' => $base->getLang('Tidak'),
					'SUBMIT' => $base->getLang('Simpan'),
					'CANCEL' => $base->getLang('Batal')));

  }/*}}}*/
  
  function sub_janji_baru_new($base)
  {
    $d = new DateParse();
    $tpl = $base->_get_tpl("perjanjian_add.html");
    //static
    $this->_fill_tpl_static_vars($base,$d,$tpl);
    //dynamic
    if($this->get_var('peid')!=='')
	{
	 	$disb= "disabled=\"disabled\"";
	}
	else
	{
		$disb ='';
	}
	
		$edu = array('Tidak sekolah','Belum / Tidak tamat SD','Tamat SD','Tamat SMTP','Tamat SLTA','Tamat PT');
		$last_edu = "<select name=\"last_edu\"  style=\"width:200\" class=\"textbox\">\r\n";
		$last_edu .= "<option></option>\r\n";
		foreach($edu as $id => $name)
		{
			$sel = ($name == $this->P['last_edu'])?  "SELECTED" :"";
			$last_edu .= "<option value=\"{$name}\" $sel>{$name}</option>\r\n";
		}
			$last_edu .="</select>\r\n";

		$st_name = array ('Belum Kawin ','Kawin      ','Janda           ','Duda           ');
		foreach($st_name as $name)
		{
			$check = ($name == $this->P['status'])?  "CHECKED" :"";
			$status .= "<input type=\"radio\" name=\"status\" value=\"{$name}\"  $check>$name  ";
		}

			$on_ch = "_reload();";
		    $res_firm = $base->dbQuery("SELECT a.ifirm_name, a.ifirm_id 
            FROM insurance_firm a,firm_type b 
            WHERE a.is_valid = 't' AND b.is_cc='f' AND a.is_penjamin='t'  AND a.ftid=b.ftid ORDER BY a.ifirm_name");
            $cbo_firm = $res_firm->getMenu2('ifirm_id', $this->get_var('ifirm_id'),
                                        true, false, 0, 'class="textbox" onChange="'.$on_ch.'"');
										
		if($this->get_var('ifirm_id')!='')
        {
          $res_firm1 = $base->dbQuery("SELECT a.ifirm_name, a.ifirm_id
              FROM insurance_firm a,firm_type b
              WHERE a.ftid=b.ftid AND  a.is_valid = 't' AND b.is_cc='f' AND a.is_penjamin='f' 
              AND a.parent_firm='".$this->get_var('ifirm_id')."'ORDER BY a.ifirm_name");
          $cbo_firm1 = $res_firm1->getMenu2('firm_member', $this->get_var('firm_member'),
              true, false, 0, 'class="textbox"');
          $dis_jamin='';
        }

    $sqa = "select name_area, aid 
            from area where level=2 
            order by name_area";
    $ra = $base->dbQuery($sqa);
    $vkel = $ra->getMenu2('aid',$this->get_var('aid', 0),true,false,0,'class="textbox" onChange="search_area(this)"');

    $sqa2 = "select a.aid as id_kel ,a.name_area as kelurahan, a.zip_code
                  , b.ref_aid as id_kec, b.name_area as kecamatan
             from area a, area b
             where b.aid=a.ref_aid and a.aid=".$this->get_var('aid', 0);
    $ra2 = $base->dbQuery($sqa2);
   
    if($ra2->fields['id_kec'] == '') $ra2->fields['id_kec'] = 0;
    else $ra2->fields['id_kec'] = $ra2->fields['id_kec'];
    $sqa3 = "select a.ref_aid as id_kab, a.name_area as kabupaten 
             from area a 
             where a.aid=".$ra2->fields['id_kec'];
    $ra3 = $base->dbQuery($sqa3);

    $sqp = "select 'Pelajar/Mahasiswa' as job, 'K01' as kd_kerjaan UNION 
    	    select 'Akademik/Pengajar' as job, 'K02' as kd_kerjaan UNION
	    select 'Karyawan Swasta' as job, 'K03' as kd_kerjaan UNION
	    select 'Tidak Bekerja' as job, 'K09' as kd_kerjaan UNION
	    select 'Lain-Lain' as job, 'K10' as kd_kerjaan UNION
	    select 'Pemerintahan/Militer' as job, 'K05' as kd_kerjaan UNION
	    select 'Karyawan BUMN' as job, 'K08' as kd_kerjaan UNION
	    select 'Profesional(dokter, pengacara, dll)' as job, 'K07' as kd_kerjaan UNION
	    select 'Pensiunan' as job, 'K06' as kd_kerjaan UNION
	    select 'wiraswasta/Pengusaha' as job, 'K04' as kd_kerjaan
	    ORDER BY kd_kerjaan";
    $rp = $base->dbQuery($sqp);
    $vk = $rp->getMenu2('kd_kerjaan',$this->get_var('kd_kerjaan'),true,false,0,'class="textbox"');
    			
    $tpl->assign(array(
    	
          			'Person registration'  => $base->getLang('Form Identitas Pasien Baru'),
					'DATENOW'	=> date('d M Y',time()),
          			'TIMENOW' => date('H:m',time()),					
					'VTITLE' => $this->P['title'],
					'VDISB' => $disb,
					'VNAME_FAMILY' => $this->P['name_family'],
					'VNAME_REAL' => $this->get_var('name_real'),
          			'VNAME_MARGA'  => $this->P['name_marga'],
					'VWORKPLACE' => $this->P['workplace'],
          			'MALE_CHECKED' => ($this->get_var('sex')=='m') ? 'checked':'',
          			'FEMALE_CHECKED' => ($this->get_var('sex')=='f') ? 'checked':'',
					'CHK_RELIGION_1'	=> ($this->get_var('religion')=='islam') ? 'checked':'',
					'CHK_RELIGION_2'	=> ($this->get_var('religion')=='kristen') ? 'checked':'',
					'CHK_RELIGION_3'	=> ($this->get_var('religion')=='katholik') ? 'checked':'',
					'CHK_RELIGION_4'	=> ($this->get_var('religion')=='budha') ? 'checked':'',
					'CHK_RELIGION_5'	=> ($this->get_var('religion')=='hindu') ? 'checked':'',
					'CHK_RELIGION_6'	=> ($this->get_var('religion')=='kepercayaan') ? 'checked':'',
					'CHK_RELIGION_7'	=> ($this->get_var('religion')=='lain2') ? 'checked':'',
					//'VBIRTH_PLACE' => $this->get_var('birth_place'),
          'VBIRTH_PLACE' => 'Jakarta',
					'VDATE_BIRTH' => $this->P['date_birth'],					
				  	'BYEAR'     => $this->get_var('byear'),
				  	#'OPT_DATE'  => $d->get_combo_option_date($this->get_var('bdate')),
				  	#'OPT_MONTH'  => $d->get_combo_option_month($this->get_var('bmonth')),
						'BDATE'  => $this->get_var('bdate'),
				  	'BMONTH'  => $this->get_var('bmonth'),
					'VADDR_STR' => $this->get_var('addr_str'),
					'VADDR_CITY' => $this->P['addr_city'],
					'VADDR_ZIP' => $this->P['addr_zip'],
					'VKELURAHAN' => $this->get_var('kelurahan', $ra2->fields['kelurahan']),
          'VKEL'       => $vkel,
					'VKECAMATAN' => $ra2->fields['kecamatan'],
					'VKABUPATEN' => $ra3->fields['kabupaten'],
					'VADDR_PROV' => $this->P['addr_prov'],
					'VSTATUS' => $status,
					'VETHNIC_ORIG' => $this->P['ethnic_orig'],
					'VCITIZENSHIP' => $this->P['citizenship'],
          			'VJOB'     => $this->P['job'],
					'VK'		=> $vk,
					'VPH_CODE' => $this->get_var('ph_code'),
					'VPH_NR' => $this->get_var('ph_nr'),
					'VOPH_CODE' => $this->P['oph_code'],
					'VOPH_NR' => $this->P['oph_nr'],
					'VMOBILE_NR' => $this->P['mobile_nr'],
					'VWORKPLACE'	=> $this->P['workplace'],
					'VOFF_ADDR' => $this->P['off_addr'],
					'VFAX_CODE' => $this->P['fax_code'],
					'VFAX_NR' => $this->P['fax_nr'],
					'VEMAIL' => $this->P['email'],
					'VLAST_EDU' => $last_edu,
					'VETHNIC' => $this->P['ethnic'],
					'VOTHER_ID' => $this->P['other_id'],
					'VOTHER_IDNR' => $this->P['other_idnr'],
					'VNAT_IDNR' => $this->P['nat_idnr'],
					'VRELIGION' => $this->P['religion'],
					'VGUARANTOR' => $this->P['guarantor'],
					'VBLOOD_GROUP' => $this->P['blood_group'],
					'VALERGY' => $this->P['alergy'],
					'VCONTACT_PERSON' => $this->P['contact_person'],
					'VCONTACT_RELATION' => $this->P['contact_relation'],
					'VCONTACT_ADDR' => $this->P['contact_addr'],
					'VCONTACT_CITY' => $this->P['contact_city'],
					'VCONTACT_ZIP' => $this->P['contact_zip'],
					'VCONTACT_KELURAHAN' => $this->P['contact_kelurahan'],
					'VCONTACT_KECAMATAN' => $this->P['contact_kecamatan'],
					'VCONTACT_KABUPATEN' => $this->P['contact_kabupaten'],
					'VCONTACT_PROV' => $this->P['contact_prov'],
					'VCONTACT_PHCODE' => $this->P['contact_phcode'],
					'VCONTACT_PHNR' => $this->get_var('contact_phnr'),
					'VCONTACT_MOBILENR' => $this->P['contact_mobilenr'],
					'VPID' => $this->P['pid'],
					'VPENJAMIN' => $cbo_firm,
          			'VPENJAMIN_A'=>$cbo_firm1,
					'VDISJAMIN'=>$dis_jamin,
					'DISP'			=> ($this->P['ifirm_id']=='') ? 'none' : '',
					'VBAGIAN'  =>$this->get_var('bagian'),
					'VGROUP'=>$this->get_var('subgroup'),
					'VNOPEG'=>$this->get_var('nopeg'),
					'VNAMAPEG'=>$this->get_var('nama_pegawai'),
					'VHUBPEG'=>$this->get_var('hub_pegawai'),
					'REGISTRASI'	=> $base->getLang('PENJAMIN'),
					'VPEID' => $this->get_var('peid'),
					'VWHOAMI' => $this->P['user_id'],
					'VVIP_POSITION' => $this->get_var('vip_position'),
					
					'VKD_KERJAAN'	=> $this->get_var('kd_kerjaan'),
					'VNO_KTP'			=> $this->get_var('no_ktp'),
					'VKAMPUNG'		=> $this->get_var('kampung'),
					'VRT'					=> $this->get_var('rt'),
					'VRW'					=> $this->get_var('rw'),
					'VAYAH'				=> $this->get_var('ayah'),
					'VIBU'				=> $this->get_var('ibu'),
					'VSUTRI'			=> $this->get_var('sutri'),
					'VKERJA_AYAH'	=> $this->get_var('kerja_ayah'),
					'VKERJA_IBU'	=> $this->get_var('kerja_ibu'),
					'VKERJA_SUTRI'	=> $this->get_var('kerja_sutri'),
					
					));
		
		if ($this->page_msg != "")
		{
			$tpl->assign('ERRORMSG', $this->page_msg);
		}
		else
		{
			$tpl->assign('ERRORMSG', '');
		}
		
    $this->tpl =& $tpl;
  }/*}}}*/
  
  function sub_janji_baru_act($base)
  {
  	// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
  	//check
	if ((!$this->P['name_real']) || (!$this->P['sex']))
	{
		$this->page_msg = $base->getLang('Harap mengisi field yang diperlukan');
		$this->sub_janji_baru_new($base);
		return;
	}
	
	$record = $this->_fill_record_from_db();	
	$pid = $this->P['pid'];
    if ($pid == '')
    {
  		//insert
      $record['pid'] = '';
      unset($record['pid']);
		  $record["create_id"] = $_SESSION['userdata']->pid;
	  	$sql = "SELECT * FROM person WHERE pid = -1";
		  $rs = $base->db->Execute($sql);
  		$newsql = $base->db->GetInsertSQL($rs, $record);
    }
    else
    {
      //update
	  	$sql = "SELECT * FROM person WHERE pid = $pid";
		  $rs = $base->db->Execute($sql);
  		$newsql = $base->db->GetUpdateSQL($rs, $record);
    }
	
	//tidk usah langsung die()
    $base->kcfg['soft_error'] = true;
		$rs = $base->dbquery($newsql);
    $base->kcfg['soft_error'] = false;
	
	//if error ...
    if ($rs == FALSE)
    {
			$this->page_msg = $base->getLang('Kesalahan sistem: ') . $base->db->errormsg();
			$this->sub_janji_baru_new($base);
			return;
    }
	
	if ($pid == '')
    {     
	  //lihat person pid baru
      $sql = "select currval('person_pid_seq')";
      $newpid = $base->dbGetOne($sql);
      $this->Q['pid'] = $newpid;
	 
		//die("<SCRIPT LANGUAGE=\"JavaScript\">window.location.replace('?mod=patient_admit&tipe=1&is_perj=t&pid=".$newpid."&pop_jadwal=yes&".MYSID."');</SCRIPT>");
	  
    }
    else
    {
      $this->Q['pid'] = $pid;
	  $this->sub_person_detail($base);
    }	
  }
  /* -------- END : JANGIR ----------- */  
  
  //mengisi record dari hasil POST add / edit person
  function _fill_record_from_db()/*{{{*/
  {
		$record = array();

		$record['kd_kerjaan'] = $this->P['kd_kerjaan'];
		if($record['kd_kerjaan'] == 'K01') $record['job'] = 'Pelajar/Mahasiswa';
		elseif($record['kd_kerjaan'] == 'K02') $record['job'] = 'Akademik/Pengajar';
		elseif($record['kd_kerjaan'] == 'K03') $record['job'] = 'Karyawan Swasta';
		elseif($record['kd_kerjaan'] == 'K09') $record['job'] = 'Tidak Bekerja';
		elseif($record['kd_kerjaan'] == 'K10') $record['job'] = 'Lain-Lain';
		elseif($record['kd_kerjaan'] == 'K05') $record['job'] = 'Pemerintahan/Militer';
		elseif($record['kd_kerjaan'] == 'K08') $record['job'] = 'Karyawan BUMN';
		elseif($record['kd_kerjaan'] == 'K07') $record['job'] = 'Profesional(dokter, pengacara, dll)';
		elseif($record['kd_kerjaan'] == 'K06') $record['job'] = 'Pensiunan';
		elseif($record['kd_kerjaan'] == 'K04') $record['job'] = 'Wiraswasta/Pengusaha';
				
		$record["title"] = $this->P['title'];
		$record["name_family"] = $this->P['name_family'];
		$record["name_marga"] = $this->P['name_marga'];
		$record["name_real"] = $this->P['name_real'];
		$record["workplace"] = $this->P['workplace'];
		$record["birth_place"] = $this->P['birth_place'];
    $date_birth = "{$this->P['byear']}-{$this->P['bmonth']}-{$this->P['bdate']}";
		$record["date_birth"] = $date_birth;
		$record["sex"] = $this->P['sex'];	
		$record["status"] = $this->P['status'];	
		$record["addr_str"] = $this->P['addr_str'];
		//$record["job"] = $this->P['job'];
		$record["addr_zip"] = $this->P['addr_zip'];
		$record["kelurahan"] = $this->P['kelurahan'];
		$record["kecamatan"] = $this->P['kecamatan'];
		$record["kabupaten"] = $this->P['kabupaten'];
		$record["addr_province"] = $this->P['addr_prov'];
		$record["ethnic_orig"] = $this->P['ethnic_orig'];
		$record["citizenship"] = $this->P['citizenship'];
		$record["ph_code"] = $this->P['ph_code'];
		$record["ph_nr"] = $this->P['ph_nr'];
		$record["office_ph_code"] = $this->P['oph_code'];
		$record["office_ph_nr"] = $this->P['oph_nr'];
		$record["mobile_nr"] = $this->P['mobile_nr'];
		$record["office_addr"] = $this->P['off_addr'];
		$record["fax_code"] = $this->P['fax_code'];
		$record["fax_nr"] = $this->P['fax_nr'];
		$record["email"] = $this->P['email'];
		$record["civil_status"] = $this->P['civil_status'];					
		$record["last_education"] = $this->P['last_edu'];
		$record["other_id"] = $this->P['other_id'];
		$record["other_id_nr"] = $this->P['other_idnr'];
		$record["nat_id_nr"] = $this->P['nat_idnr'];
		$record["religion"] = $this->P['religion'];
		$record["guarantor"] = $this->P['guarantor'];
		$record["blood_group"] = $this->P['blood_group'];
		$record["alergy"] = $this->P['alergy'];
		$record["contact_person"] = $this->P['contact_person'];
		$record["contact_relation"] = $this->P['contact_relation'];
		$record["contact_addr"] = $this->P['contact_addr'];
		$record["contact_city"] = $this->P['contact_city'];
		$record["contact_zip"] = $this->P['contact_zip'];
		$record["contact_kelurahan"] = $this->P['contact_kelurahan'];
		$record["contact_kecamatan"] = $this->P['contact_kecamatan'];
		$record["contact_kabupaten"] = $this->P['contact_kabupaten'];
		$record["contact_province"] = $this->P['contact_prov'];
		$record["contact_ph_code"] = $this->P['contact_phcode'];
		$record["contact_ph_nr"] = $this->P['contact_phnr'];
		$record["contact_mobile_nr"] = $this->P['contact_mobilenr'];
		$record["vip_position"] = ($this->P['vip_position']=='')?"null":$this->P['vip_position'];
		//$record["is_dead"] = 'f';
		//$record["is_emp"] = 'f';
		//$record["is_doctor"] = 'f';
		//$record["is_nurse"] = 'f';
		$record["is_perjanjian"] = 't';
		$record["modify_id"] = $_SESSION['userdata']->pid;
		$record["create_id"] = $_SESSION['userdata']->pid;
		$record["modify_time"] = date("Y-m-d H:i:s",time());
		//$record['kd_kerjaan'] = $this->P['kd_kerjaan'];
		$record['no_ktp'] = $this->P['no_ktp'];
		$record['kampung'] = $this->P['kampung'];
		$record['rt'] 	= $this->P['rt'];
		$record['rw'] 	= $this->P['rw'];

		$record['ayah'] = $this->P['ayah'];
		$record['ibu'] 	= $this->P['ibu'];
		$record['sutri'] = $this->P['sutri'];
		$record['kerja_ayah'] = $this->P['kerja_ayah'];
		$record['kerja_ibu'] 	= $this->P['kerja_ibu'];
		$record['kerja_sutri'] = $this->P['kerja_sutri'];
		
		//tambahan by luthfi < luthfi.mawardi@gmail.com >
		$record["ifirm_id"] = $this->P['ifirm_id'];
		$record["firm_member"] = $this->P['firm_member'];
		$record["bagian"] = $this->P['bagian'];
		$record["subgroup"] = $this->P['subgroup'];
		$record["nopeg"] = $this->P['nopeg'];
		$record["nama_pegawai"] = $this->P['nama_pegawai'];
		$record["hub_pegawai"] = $this->P['hub_pegawai'];
		
    return $record;
  }/*}}}*/

  function sub_act_janji_console($base, $data){
	$site_sid = $this->get_var('site_sid', null, 'txt');
	$pid = $data['pid'];
	
	LoadClass('modules.konsolidasi');
	$console = new konsolidasi($base);
	$console->Q['sid'] = $site_sid;

	$person = $base->dbQuery("SELECT * FROM person WHERE pid = $pid");
	// kalo belum konsol, konsol dulu
	if($person->fields['primary_pid'] == null){
		$consolePerson = $console->sub_saveDataPatient($base,null,$person->fields);
		$consolePerson = json_decode($consolePerson, true);
		if($consolePerson['metadata']['code'] != 200){
			if($consolePerson['metadata']['code'] == 500){
				die("<script type='text/javascript'>alert('Gagal melakukan konsolidasi pasien: Server Internal Error');history.back(-1);</script>");
			}
			die("<script type='text/javascript'>alert('{$consolePerson['metadata']['message']}');history.back(-1);</script>");
		}
		$primary_pid = $consolePerson['response']['pid'];
	} else {
		$primary_pid = $person->fields['primary_pid'];
	}

	foreach($data as $key => $data){
		$console->Q[$key] = $data;
	}
	$console->Q['primary_pid'] = $primary_pid;

	$insert = $console->sub_registrasiPerjanjian($base);
	$insert = json_decode($insert,true);
	if($insert['metadata']['code'] != 200){
		if($insert['metadata']['message'] == null || $insert['metadata']['message'] == ''){
			$errMessage = 'Konsolidasi error: gagal bikin perjanjian.';
		} else {
			$errMessage = $insert['metadata']['message'];
		}
		die("<script type='text/javascript'>alert('{$insert['metadata']['message']}');history.back(-1);</script>");
	}

	die("<script language=javascript>window.alert('".$base->getLang('Proses Sukses')."');window.location.replace('?mod=patient_perjanjian&did=&doctor_id=&is_inpatient=f&".MYSID."');</script>");
  }

  	function sub_act_janji ($base) /*{{{*/
	{
		//if ($this->S['userdata']->pid == 1) $base->db->debug = true;

		$initial_site = $base->dbGetOne("SELECT data from configs_rs WHERE confname = 'inisial_site'");
		$site_initial = $this->get_var('site', $initial_site, 'txt');
		$site_sid = $this->get_var('site_sid', null, 'txt');

		$is_get_from_console = true;
		if($site_initial == null || $site_initial == '' || $initial_site == $site_initial){
			$is_get_from_console = false;
		}

		$d = new DateParse();	
		$date_birth = $this->get_var('byear')."-".$this->get_var('bmonth')."-".$this->get_var('bdate');
    	$lay = $this->get_var('lay');
		$peid = $this->get_var('peid','');
        $mode = $this->get_var('mode','');
		$pid = $this->get_var('pid');
		$nik = $this->get_var('nik',null,'txt');
		$regpid = $this->get_var('regpid');
        $tgl_janji = $this->get_var('tgl_janji');
        $did = $this->get_var('ddid');
		$from_poli=$this->get_var('from_poli');	
		$ifirm_id = $this->get_var('ifirm_id');
		$tgl_order = $this->get_var('tgl_order');

		$notes_awal = $this->get_var('notes_awal');
		$this->myprint_r($this->P);
		#die($this->get_var('lay'));
		#

		$doc_id = $this->get_var('ddoctor_id',$this->P['doc_id']);
                $dsid = $this->get_var('ddsid');

		if ($is_get_from_console == false AND $doc_id != '') {
			$check_cuti_sql = $base->dbquery("select duid, pid_change from doctor_unschedule where pid = $doc_id and
				mulai::date <= '".$tgl_janji."' and akhir::date >= '".$tgl_janji."'");
			if(!empty($check_cuti_sql->fields['duid'])) {
				if(!empty($check_cuti_sql->fields['pid_change'])) {
					$doc_change = $check_cuti_sql->fields['pid_change'];
				} else {
					$message = 'Dokter Sedang Cuti!';
					die("<script type='text/javascript'>alert('{$message}');history.back(-1);</script>");
				}
			}
		}

		if ($is_get_from_console == false AND $doc_id != '') {
			$tgl_formatted = date('Y-m-d', strtotime($tgl_janji));
			$check_libur =  $base->dbquery("SELECT tmid, event FROM perjanjian_tanggal_merah WHERE DATE(tanggal) = '".$tgl_formatted."' ");

			if(!empty($check_libur->fields['tmid'])) {
				$nama_libur = $check_libur->fields['event']; 
        		$message = "Mohon maaf, tidak dapat membuat perjanjian pada tanggal tersebut karena hari libur nasional ({$nama_libur}). Silakan pilih tanggal lain.";

        		$message_escaped = addslashes($message);
				die("<script type='text/javascript'>alert('{$message_escaped}');history.back(-1);</script>");
			}
		
		}

		if ($peid == '' && $is_get_from_console == false)
		{
			$data['peid'] = $base->dbGetOne("SELECT NEXTVAL('perjanjian_peid_seq')");
			$this->P['peid'] = $data['peid'];
		}

		# check nik
		if($pid && $nik){
			$checkNik = $base->dbQuery("SELECT name_real FROM person WHERE pid > 0 AND pid <> $pid AND nat_id_nr = '$nik' AND merge_pid iS NULL");
			if(!$checkNik->EOF){
				die("<script type='text/javascript'>alert('NIK \'$nik\' sudah digunakan!');history.back(-1);</script>");
			}
			$base->db->beginTrans();
			$ok = $base->dbQuery("UPDATE person SET nat_id_nr = '$nik' WHERE pid = $pid");
			if($base->db->debug == 1){
				$base->db->rollBackTrans();
			} else {
				if($ok) $base->db->commitTrans();
				else {
					$base->db->rollBackTrans();
					die("<script type='text/javascript'>alert('Gagal update NIK');history.back(-1);</script>");
				}
			}
		}

		//cek janjinya
		if ($pid != '' && $is_get_from_console == false) {
			if ($peid == '' && $lay <> 8){
				$cek_janji = $this->_cek_janji($base,$lay,$pid,$tgl_janji,$did) ;
				$cek_janji = explode('#',$cek_janji);
				if ($cek_janji[0] == '1') { 
					die("<script type='text/javascript'>alert('".$cek_janji[1]."');history.back(-1);</script>");
				}
			}
		}
		
		if ($this->get_var('lay') == '4') {			
			$this->_act_tambah_janji_ok($base,$this->get_var('pid'));
		}

		if ($this->get_var('lay') == '5') {
			$this->_act_tambah_janji_fisio($base,$this->get_var('pid'));
		}

		# perj_lab
		if ($this->get_var('lay') == '6') {
			$this->_act_tambah_janji_lab($base,$this->get_var('pid'));
		}

		if ($this->get_var('lay') == '7') {
			$this->_act_tambah_janji_rad($base,$this->get_var('pid'));
		}

		if ($this->get_var('lay') == '8') {
			$this->_act_tambah_janji_rdt($base,$this->get_var('pid'));
		}


		$data=array();
		$data['pid']		  =$this->get_var('pid');
		$data['nama']		  =$this->get_var('nama');
		$data['alamat']		  =$this->get_var('alt');
        $data['workplace']		  =$this->get_var('ktr');
		$data['telp_kantor']  =$this->get_var('tlp');
		$data['birth_place']  =$this->get_var('birth_place');
		$data['date_birth']   =$date_birth;
		$data['nama_kantor']  =$this->get_var('ktr');
		$data['did']		  =$this->get_var('ddid');
		$data['doctor_id']	  = $check_cuti_sql->fields['duid'] != 0 ? $doc_change : $this->get_var('ddoctor_id',$this->P['doc_id']);
		$data['telp']		  =$this->get_var('tlp1');
		$data['create_id']	  =$_SESSION['userdata']->pid;
		$data['dsid']		  =$this->get_var('ddsid')==''?'null':$this->get_var('ddsid');
		$data['ifirm_id']	= $ifirm_id;	
		#echo 'dsid: '.$this->get_var('ddsid');
		$data['sex']		  =$this->get_var('sex');
		$data['notes']		  =$this->get_var('notes');
		$data['asal_booking']		  =$this->get_var('asal_booking') == 't' ? 'on-call' : 'on-site';
		$data['nik']	= $this->get_var('nik');

		//B: buat_mobile_jkn
		$depan = substr(str_shuffle("ABCDEFGHIJKLMNOPQRSTUVWXYZ"), 0, 1);
		$huruf = substr(str_shuffle("ABCDEFGHIJKLMNOPQRSTUVWXYZ"), 0, 4);
		$tahun = date('y');
		$bulan = date('m');
		$kode_booking = $tahun.$depan.$bulan.$huruf;
		$data['kode_booking'] = $kode_booking;
		//E: buat_mobile_jkn

		//B: cek kuota JKN / Non JKN
		if($is_get_from_console == false){
			$is_use_kuota_jkn = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'is_use_kuota_jkn'");
			if ($is_use_kuota_jkn == 't' && intval($data['dsid']) != 0) {
				$ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ifirm_bpjs'");
				$is_bpjs = $ifirm_id == $ifirm_bpjs ? 't' : 'f';
				$time = date('Y-m-d', strtotime($tgl_janji));
				if ($is_bpjs == 't') $sisa_kuota = $base->dbGetOne("SELECT get_sisa_kuota_jadwal_dokter({$data['dsid']}, '{$is_bpjs}', '$time'::date)");
				else $sisa_kuota = 1; // khusus non JKN untuk saat ini unlimited
				if (@intval($sisa_kuota) < 1) {
					$d = new dateparse;
					$jkn_text = $is_bpjs == 't' ? 'JKN' : 'Non JKN';
					$message = 'Kuota pasien '.$jkn_text.' untuk jadwal dokter ini di tanggal '.$d->isodate2stringina($time).' sudah habis!';
					die("<script type='text/javascript'>alert('{$message}');history.back(-1);</script>");
				}
			}
		}
		//E: cek kuota JKN / Non JKN

    $base->kcfg['soft_error'] = true;
    $base->db->beginTrans();

    // s: lock
    $lock_sql = "SELECT * FROM global_setup WHERE setup_name = 'registration_sequence' FOR UPDATE";
    $base->dbQuery($lock_sql);
    // e: lock

		/* s: que reg */  
    /* catatan: hanya untuk mencari jumlah antrian */ 
//    $que = $this->_quereg($base, $data['dsid'], date(@intval($this->get_var('dd'))), date(@intval($this->get_var('mm'))), date(@intval($this->get_var('yy'))), 't', $peid);
//		$time_slot = $que['time_slot'];
//		if($quereg > $time_slot) $data['is_waiting_list'] = 't';
    /* e : que reg */

    //B:Cek urutan lagi
    if($lay==1){

    } else {
    	if(!$peid){
	    	$c_urut = $base->dbGetOne("SELECT urutan FROM regpatient_sequence WHERE DATE(reg_date) = DATE('{$tgl_janji}') AND dsid = ".$data['dsid']." AND urutan = ".$this->get_var('urutan'));
		    if($c_urut) {
		      $nama_dok = $base->dbGetOne("SELECT name_real FROM person WHERE pid = ".$data['doctor_id']);
		      $base->db->rollBackTrans();
		      die("<script type='text/javascript'>alert('Nomor Urut ".$c_urut." di Tanggal ".date('d/m/Y',strtotime($tgl_janji))." ke Dokter ".$nama_dok." Sudah Digunakan, Harap Pilih Jadwal Dokter Kembali !!');history.back(-1);</script>");
		    }
    	}
    }
    //E:Cek urutan lagi

		$data['urutan']       = $data['no_urut'] = $this->get_var('urutan');
		$data['doc_change']		  =$this->get_var('doc_cad');
		if($lay == 1)
		{
			$data['hcid']		  =$this->get_var('hcid');
			$data['hrid']		  =$this->get_var('hrid');
			$data['hbid']		  =$this->get_var('hbid');
            $data['doctor_id']	  =$this->get_var('doc_id_ri',$this->P['doc_id_ri']); //add cv 161116
		}	

		if ($lay == 5) $data['doctor_id'] = $this->get_var('dochemo_id');

		// Dadan 	: TIPE janji
		// mapping 	: key=$lay , value=tipe_janji.
		// see column 'tipe_janji' in table perjanjian.
		// --------------------------------------------
		$tipe_janji[1] = 1; // rawat inap
		$tipe_janji[2] = 0; // rawat jalan
		$tipe_janji[3] = 2; // ODC
		$tipe_janji[4] = 4; // OK
		$tipe_janji[5] = 5; // Fisio
		$data['tipe_janji']   = $tipe_janji[$lay];
		// --------------------------------------------
				
		if($this->get_var('ddid')==5)
		{
			// echo $this->get_var('date_inap');
			#$tgl_jan = date("Y-m-d",mktime(0,0,0,date("m"),date("d")+@intval($this->get_var('exp_date')),date("Y")));
			//$tgl_jan = date("Y-m-d",mktime(0,0,0,date("m"),date("d"),date("Y")));
			$tgl_jan =date("Y-m-d",strtotime($this->get_var('date_inap')));
			$date_tgl_jan = $tgl_jan;
		}
		else
		{
			$tgl_jan =date("Y-m-d H:i:s",mktime(date(@intval($this->get_var('h'))),date(@intval($this->get_var('i'))),0,date(@intval($this->get_var('mm'))),date(@intval($this->get_var('dd'))),date(@intval($this->get_var('yy')))));
			$date_tgl_jan =date("Y-m-d",mktime(date(@intval($this->get_var('h'))),date(@intval($this->get_var('i'))),0,date(@intval($this->get_var('mm'))),date(@intval($this->get_var('dd'))),date(@intval($this->get_var('yy')))));
		}
			
		
		$data['tgl_janji'] = $tgl_jan;		
    
    $cek_tgl_jan = $base->dbGetOne("SELECT tgl_janji FROM perjanjian WHERE tgl_janji='".$data['tgl_janji']."' AND dsid=".$data['dsid']." AND DATE(tgl_janji)='".$date_tgl_jan."' FOR UPDATE");
		if($cek_tgl_jan == $tgl_jan)
    {
      /*die("<script language=javascript>window.alert('".$base->getLang('Proses gagal, jam perjanjian sudah digunakan pasien lain. \n Silahkan pilih jam perjanjian lain.')."');window.history.back();</script>");*/
    }
	
		if($peid==''){
			if($is_get_from_console == true){
				return $this->sub_act_janji_console($base, $data);
			}
			$sql = "SELECT * FROM perjanjian WHERE 1=2";
			$rs  = $base->dbquery($sql);
			$sqli[] = $base->db->getInsertSQL($rs,$data);
		}else{
		    //echo ' did:'.$data['did'].' doc:'.$data['doctor_id'].' dsid:'.$data['dsid'].' tgl'.$tgl_jan;//die();
            //jika di edit, data2 yg di disable isinya jadi null, maka ngambil ke data yg sebelumnya [by icep]
			$rsold = $base->dbquery("SELECT * FROM perjanjian WHERE peid=$peid");
						$data['notes']		  =$this->get_var('notes');
            if($data['did']==''){//untuk pasien rajal
                $data['did'] = $rsold->fields['did'];
                $data['doctor_id'] = $rsold->fields['doctor_id'];
                $data['dsid'] = $rsold->fields['dsid'];
                $data['create_time'] = $rsold->fields['create_time'];
            }

            if($rsold->fields['his_log'] === NULL){
                $data_log[0]['tgl_janji'] = $rsold->fields['tgl_janji'];
                $data_log[0]['doctor_id'] = $rsold->fields['doctor_id'];
                $data_log[0]['dsid'] = $rsold->fields['dsid'];
                $data_log[0]['did'] = $rsold->fields['did'];
                $data_log[0]['alasan'] = $rsold->fields['alasan'];
            }else{
                $arr_data_log = json_decode($rsold->fields['his_log']);
                $i = count($arr_data_log);
                $data_log2[$i]['tgl_janji'] = $rsold->fields['tgl_janji'];
                $data_log2[$i]['doctor_id'] = $rsold->fields['doctor_id'];
                $data_log2[$i]['dsid'] = $rsold->fields['dsid'];
                $data_log2[$i]['did'] = $rsold->fields['did'];
                $data_log2[$i]['alasan'] = $rsold->fields['alasan'];
                $data_log = array_merge($arr_data_log,$data_log2);
            }
            $data_rubah = json_encode($data_log);

            $data['his_log']		  =$data_rubah;
            $data['alasan']		  =$this->get_var('alasan');

            //echo ' <br>did:'.$data['did'].' doc:'.$data['doctor_id'].' dsid:'.$data['dsid'].' tgl'.$tgl_jan;//die();
            $sql = "SELECT * FROM perjanjian WHERE peid = $peid";
			$rs = $base->db->Execute($sql);
			$sqli[] = $base->db->GetUpdateSQL($rs,$data); //die('cekicep'.$sqli);
		}

	//	$this->myprint_r($data);
		/*
		 * ..dadan..
		 * JIKa pasien OK ato VK ada aksi insert detail operasi
		 * yg masuk ke tabel perjanjian_ok_vk
		 */
		if($lay==1 || $lay==3)
		{
			// ODC or not
			$is_odc = ($this->P['is_odc']=='') ? 'f' : 't';
			// tipe operasi. ok ato vk
			if($this->P['surg_type']=='ok')
			{
				$surg_type = 1;
				$this->P['obrid'] = '';
			}
			if($this->P['surg_type']=='vk')
			{
				$surg_type = 2;
				$this->P['orrid'] = '';
			}
            
			if($this->P['surg_type']=='rib')
			{
				$surg_type = 3;
                $this->P['obrid'] = '';
				$this->P['orrid'] = '';
			}
            
			$data_op['peid'] 		= $data['peid'];
            if($this->P['surg_type']!='rib')
			{
			     $data_op['doctor_id'] 	= $this->P['doc_id'];
			     $data_op['tgl_operasi'] = $this->P['y_surg']."-".$this->P['m_surg']."-".$this->P['d_surg'];
            }
			$data_op['log_operasi'] = $this->P['diagnose'];
			$data_op['modify_id'] 	= $_SESSION['userdata']->pid;
			$data_op['create_id'] 	= $_SESSION['userdata']->pid;
			$data_op['hcid'] 		= $data['hcid'];
			$data_op['orrid'] 		= $this->P['orrid'];
			$data_op['obrid'] 		= $this->P['obrid'];
			$data_op['is_odc'] 		= $is_odc;
			$data_op['tipe_operasi']= $surg_type;
			
			$sql = "SELECT * FROM perjanjian_ok_vk WHERE 1=2";
			$rs  = $base->dbquery($sql);
			$sqli[] = $base->db->getInsertSQL($rs,$data_op);
		}
		
		//bila ada error jgn langsung die, tp kembali ke page awal 	  	
		foreach($sqli as $k => $v)
		{
            $ok = $base->dbquery($v);
			if(!$ok)
			{
                $this->errormsg = $base->getLang('kesalahan: ') . $base->db->errormsg();
				$base->db->rollBackTrans();
				break;
			}
            
		}
		
		if($base->db->debug)
		{
			$base->db->rollBackTrans();
			die('END OF DEBUGING');
		}	
		if($ok) {
			$base->db->commitTrans();

			/*// send mobile app
			if($peid=='') $value_peid = $data['peid'];
			else $value_peid = $peid;
			$ret = $this->_sendMobileAppointment($base, $value_peid);
			if($ret['result'] === FALSE) {        
        die($ret['ch']);
      			}
      // send mobile app*/

      //B: BEGIN BUAT WABLAS
      if($peid == '')
      {
          if($pid != '' && $ddsid != '' && $tgl_janji !=''){
              $peid = $base->dbGetOne("SELECT peid FROM perjanjian WHERE pid = $pid AND dsid=".$ddsid." AND DATE(tgl_janji)='".$tgl_janji."' ORDER BY create_time DESC LIMIT 1");
          }
      }
      
      if($peid != '')
      {
        LoadClass('modules.wablas');
        $wa = new wablas($base, 'do_nothing');

        $is_success = 0;
        $is_send_wa = 'f';

        $pid = $this->get_var('pid');
        $no_wa = $base->dbGetOne("SELECT mobile_nr1 FROM person WHERE pid = ".$pid);
        $notif_wa = $base->dbGetOne("SELECT notif_wa FROM person WHERE pid = ".$pid);

        if ($pid > 0 && $no_wa != '' && $notif_wa != '')
        {
            $data_notif_wa = unserialize($notif_wa);

            $is_send_wa = $data_notif_wa['is_kirim']['perjanjian'];
            if ($is_send_wa == 't')
            {
                $returnya = $wa->sub_send_wa_from_unit($base, $peid, 10, $no_wa);
                $is_success = $returnya['status'] == 'true' ? 1 : 0;

            }

        }
    	}
			//E: END BUAT WABLAS
		}

		$base->kcfg['soft_error'] = false;
		if($mode=='edit'){
		  //die("mode edit");
          die("<script language=javascript>window.alert('".$base->getLang('Proses Sukses')."');window.location.replace('?mod=patient_perjanjian&is_inpatient=f&".MYSID."');</script>");
		}else{
			if ($from_poli=='t') {
				$urlnya = "mod=perjanjian_baru_poli&cmd=janji_baru&from_poli=t&regpid=$regpid&pid=$pid";
				die("<script language=javascript>window.alert('".$base->getLang('Proses Sukses')."');window.location.replace('?$urlnya&".MYSID."');</script>");
			} else {
				if($data['tipe_janji']==1)
				{
					die("<script language=javascript>window.alert('".$base->getLang('Proses Sukses')."');window.location.replace('?mod=patient_perjanjian&did=&doctor_id=".$data['doctor_id']."&is_inpatient=t&".MYSID."');</script>");
				}
				elseif($data['tipe_janji']==0)
				{
					die("<script language=javascript>window.alert('".$base->getLang('Proses Sukses')."');window.location.replace('?mod=patient_perjanjian&did=".$data['did']."&doctor_id=".$data['doctor_id']."&is_inpatient=f&".MYSID."');</script>");
				}
				else
				{
					die("<script language=javascript>window.alert('".$base->getLang('Proses Sukses')."');window.location.replace('?mod=patient_perjanjian&did=&doctor_id=&is_inpatient=f&".MYSID."');</script>");
				}
			}
		}
        #$this->tpl = $tpl;
	}/*}}}*/
 
	function sub_act_janji_27Apr2016($base)/*{{{*/
	{
		//print_r($this->P);exit();
        //die();
		$base->db->debug = false;
		$d = new DateParse();	
		$date_birth = $this->get_var('byear')."-".$this->get_var('bmonth')."-".$this->get_var('bdate');
    	$lay = $this->get_var('lay');
		$peid = $this->get_var('peid','');
        $mode = $this->get_var('mode','');
        //die($mode);
		$data=array();
		if($peid==''){
			$data['peid']		  =$base->dbGetOne("SELECT NEXTVAL('perjanjian_peid_seq')");
		}
		$data['pid']		  =$this->get_var('pid');
		$data['nama']		  =$this->get_var('nama');
		$data['alamat']		  =$this->get_var('alt');
		$data['telp_kantor']  =$this->get_var('tlp');
		$data['birth_place']  =$this->get_var('birth_place');
		$data['date_birth']   =$date_birth;
		$data['nama_kantor']  =$this->get_var('ktr');
		$data['did']		  =$this->get_var('ddid');
		$data['doctor_id']	  =$this->get_var('ddoctor_id',$this->P['doc_id']);
		$data['telp']		  =$this->get_var('tlp1');
		$data['create_id']	  =$_SESSION['userdata']->pid;
		$data['dsid']		  =$this->get_var('ddsid')==''?'null':$this->get_var('ddsid');
		
		#echo 'dsid: '.$this->get_var('ddsid');
		$data['sex']		  =$this->get_var('sex');
		$data['notes']		  =$this->get_var('notes');
		$data['urutan']       = $data['no_urut'] = $this->get_var('urutan');
		$data['doc_change']		  =$this->get_var('doc_cad');
		if($lay == 1)
		{
			$data['hcid']		  =$this->get_var('hcid');
			$data['hrid']		  =$this->get_var('hrid');
			$data['hbid']		  =$this->get_var('hbid');
		}	
		
		// Dadan 	: TIPE janji
		// mapping 	: key=$lay , value=tipe_janji.
		// see column 'tipe_janji' in table perjanjian.
		// --------------------------------------------
		$tipe_janji[1] = 1; // rawat inap
		$tipe_janji[2] = 0; // rawat jalan
		$tipe_janji[3] = 2; // ODC		
		$data['tipe_janji']   = $tipe_janji[$lay];
		// --------------------------------------------
				
		if($this->get_var('ddid')==5)
    {
      #$tgl_jan = date("Y-m-d",mktime(0,0,0,date("m"),date("d")+@intval($this->get_var('exp_date')),date("Y")));
			$tgl_jan = date("Y-m-d",mktime(0,0,0,date("m"),date("d"),date("Y")));
      $date_tgl_jan = $tgl_jan;
    }
		else
    {
      $tgl_jan =date("Y-m-d H:i:s",mktime(date(@intval($this->get_var('h'))),date(@intval($this->get_var('i'))),0,date(@intval($this->get_var('mm'))),date(@intval($this->get_var('dd'))),date(@intval($this->get_var('yy')))));
      $date_tgl_jan =date("Y-m-d",mktime(date(@intval($this->get_var('h'))),date(@intval($this->get_var('i'))),0,date(@intval($this->get_var('mm'))),date(@intval($this->get_var('dd'))),date(@intval($this->get_var('yy')))));
    }
			
		
		$data['tgl_janji'] = $tgl_jan;		
    
    $cek_tgl_jan = $base->dbGetOne("SELECT tgl_janji FROM perjanjian WHERE tgl_janji='".$data['tgl_janji']."' AND dsid=".$data['dsid']." AND DATE(tgl_janji)='".$date_tgl_jan."' FOR UPDATE");
		if($cek_tgl_jan == $tgl_jan)
    {
      die("<script language=javascript>window.alert('".$base->getLang('Proses gagal, jam perjanjian sudah digunakan pasien lain. \n Silahkan pilih jam perjanjian lain.')."');window.history.back();</script>");
    }
    
		if($peid==''){
			$sql = "SELECT * FROM perjanjian WHERE 1=2";
			$rs  = $base->dbquery($sql);
			$sqli[] = $base->db->getInsertSQL($rs,$data);
		}else{
		    //echo ' did:'.$data['did'].' doc:'.$data['doctor_id'].' dsid:'.$data['dsid'].' tgl'.$tgl_jan;//die();
            //jika di edit, data2 yg di disable isinya jadi null, maka ngambil ke data yg sebelumnya [by icep]
			$rsold = $base->dbquery("SELECT * FROM perjanjian WHERE peid=$peid");
            if($data['did']==''){//untuk pasien rajal
                $data['did'] = $rsold->fields['did'];
                $data['doctor_id'] = $rsold->fields['doctor_id'];
                $data['dsid'] = $rsold->fields['dsid'];
                $data['create_time'] = $rsold->fields['create_time'];
            }
            //echo ' <br>did:'.$data['did'].' doc:'.$data['doctor_id'].' dsid:'.$data['dsid'].' tgl'.$tgl_jan;//die();
            $sql = "SELECT * FROM perjanjian WHERE peid = $peid";
			$rs = $base->db->Execute($sql);
			$sqli[] = $base->db->GetUpdateSQL($rs,$data); //die('cekicep'.$sqli);
		}
		/*
		 * ..dadan..
		 * JIKa pasien OK ato VK ada aksi insert detail operasi
		 * yg masuk ke tabel perjanjian_ok_vk
		 */
		if($lay==1 || $lay==3)
		{
			// ODC or not
			$is_odc = ($this->P['is_odc']=='') ? 'f' : 't';
			// tipe operasi. ok ato vk
			if($this->P['surg_type']=='ok')
			{
				$surg_type = 1;
				$this->P['obrid'] = '';
			}
			if($this->P['surg_type']=='vk')
			{
				$surg_type = 2;
				$this->P['orrid'] = '';
			}
            
			if($this->P['surg_type']=='rib')
			{
				$surg_type = 3;
                $this->P['obrid'] = '';
				$this->P['orrid'] = '';
			}
            
			$data_op['peid'] 		= $data['peid'];
            if($this->P['surg_type']!='rib')
			{
			     $data_op['doctor_id'] 	= $this->P['doc_id'];
			     $data_op['tgl_operasi'] = $this->P['y_surg']."-".$this->P['m_surg']."-".$this->P['d_surg'];
            }
			$data_op['log_operasi'] = $this->P['diagnose'];
			$data_op['modify_id'] 	= $_SESSION['userdata']->pid;
			$data_op['create_id'] 	= $_SESSION['userdata']->pid;
			$data_op['hcid'] 		= $data['hcid'];
			$data_op['orrid'] 		= $this->P['orrid'];
			$data_op['obrid'] 		= $this->P['obrid'];
			$data_op['is_odc'] 		= $is_odc;
			$data_op['tipe_operasi']= $surg_type;
			
			$sql = "SELECT * FROM perjanjian_ok_vk WHERE 1=2";
			$rs  = $base->dbquery($sql);
			$sqli[] = $base->db->getInsertSQL($rs,$data_op);
		}
		
		//bila ada error jgn langsung die, tp kembali ke page awal 	  	
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		foreach($sqli as $k => $v)
		{
            $ok = $base->dbquery($v);
			if(!$ok)
			{
                $this->errormsg = $base->getLang('kesalahan: ') . $base->db->errormsg();
				$base->db->rollBackTrans();
				break;
			}
            
		}
		
		if($base->db->debug)
		{
			$base->db->rollBackTrans();
			die('END OF DEBUGING');
		}	
		if($ok) $base->db->commitTrans();
		$base->kcfg['soft_error'] = false;
		if($mode=='edit'){
		  //die("mode edit");
          die("<script language=javascript>window.alert('".$base->getLang('Proses Sukses')."');window.location.replace('?mod=patient_perjanjian&is_inpatient=f&".MYSID."');</script>");
		}else{
		  die("<script language=javascript>window.alert('".$base->getLang('Proses Sukses')."');window.location.replace('?mod=perjanjian_baru&".MYSID."');</script>");
		}
        #$this->tpl = $tpl;
	}/*}}}*/
	
	function _cek_janji($base,$lay,$pid,$tgl_janji,$did) {
		$dp = new dateparse;
		$tgl_janji1 = $dp->iddate2isodate($tgl_janji);
		
		
		if ($lay == '4') { //operasi
			$sql =  "select a.pid, a.name_real as nama, get_name(a.dr_operator) as dokter
							,a.tgl_operasi, a.jam_operasi
						from perjanjian_operasi a
						where a.pid=$pid and date(a.tgl_operasi)=date('$tgl_janji1')
						order by a.tgl_operasi desc limit 1";
		} else { //rajal & ranap
			$sql = "select a.pid, a.nama, get_name(a.doctor_id) as dokter,
						get_department_name(a.did) as dept, a.tgl_janji,
						a.tipe_janji,a.hbid
					from perjanjian a 
					where a.pid=$pid and did=$did
						 and date(a.tgl_janji) = date('$tgl_janji1')
					order by a.tgl_janji desc limit 1";
		}
		
		// $this->myprint_r($sql);			
		$rs = $base->dbQuery($sql);
		
		if ($rs->EOF) {
			$res='0';
			$msg='';
		} else {
			$res='1';
			if ($lay=='4') {
				$msg = "Pasien ".$rs->fields['nama']." (".$this->get_medical_record_id($rs->fields['pid']).") sudah melakukan perjanjian operasi untuk tanggal ".$dp->dbtstamp2string($rs->fields['tgl_operasi'])." ".$rs->fields['jam_operasi'];
			} else {
				if ($rs->fields['tipe_janji'] == '0') { //rajal
					$addMsg = 'rawat jalan';
					$addMsg2 = ' dengan Dokter '.$rs->fields['dokter'];
				} else if ($rs->fields['tipe_janji'] == '1'){ //ranap				
					$addMsg = '';
					
					$kamar = $base->dbGetOne("select c.class_name||' - '||b.room_location||' - '||a.bed_prefix
																from hotel_bed a
																	left join hotel_room b on (a.hrid=b.hrid)
																	left join hotel_class c on (b.hcid=c.hcid)
																where a.hbid=".$rs->fields['hbid']);
					$addMsg2 = '  '.$kamar;
				} 
				
				$msg = 'Pasien '.$rs->fields['nama'].' ('.$this->get_medical_record_id($rs->fields['pid']).') sudah melakukan perjanjian '.$addMsg.' ke '.$rs->fields['dept'].$addMsg2.' untuk tanggal '.$dp->dbtstamp2stringlong($rs->fields['tgl_janji']);
			}
		}
		
		$ret = $res.'#'.$msg;
		/* $ret = array(
			'success'=>$res,
			'message'=>$msg
		);
		echo json_encode($ret); */
		return $ret;
	}
	
	function _act_tambah_janji_fisio($base,$pid)/*{{{*/
	{

		//$base->db->debug = true;
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();

		$id 				= $this->get_var('id','-1');
		$norm 		 		= $pid;
		$nama 		 		= $this->get_var('nama');
		$regpid 		 	= $this->get_var('regpid');
		$mode 		 		= $this->get_var('mode');
		$peid 		 		= $this->get_var('peid');
		$statusri 		 	= $this->get_var('statusri');
		$from_poli 		 	= $this->get_var('from_poli');
		$tgl_janji 		 	= $this->get_var('tgl_janji');
		$birth_place 		= $this->get_var('birth_place');
		$bdate 		 		= $this->get_var('bdate');
		$bmonth 		 	= $this->get_var('bmonth');
		$byear 		 		= $this->get_var('byear');
		$alt 		 		= $this->get_var('alt');
		$sex 		 		= $this->get_var('sex');
		$ktr 		 		= $this->get_var('ktr');
		$tlp 		 		= $this->get_var('tlp');
		$tlp1 		 		= $this->get_var('tlp1');
		$did 		 		= $this->get_var('ddid');
		$dochemo_id 		= $this->get_var('dochemo_id');
		$terapis 		 	= $this->get_var('terapis');
		$ptiid 		 		= $this->get_var('ptiid');
		$jmltdkpaket 		= $this->get_var('jmltdkpaket');
		$masker_anak 		= $this->get_var('masker_anak');
		$masker_dewasa 		= $this->get_var('masker_dewasa');
		$diagnose 		 	= $this->get_var('diagnose');
		$catatan 		 	= $this->get_var('catatan');

		$sql = "SELECT * FROM perjanjian_fisioterapi WHERE pfid=$id";
		$rs  = $base->dbquery($sql);

		$record['peid']				= $peid;
		$record['pid'] 				= $norm;
		$record['nama'] 			= $nama;
		$record['tempat_lahir'] 	= $birth_place;
		$record['tanggal_lahir'] 	= $byear.'-'.$bmonth.'-'.$bdate;
		$record['alamat'] 			= $alt;
		$record['sex'] 				= $sex;
		$record['nama_kantor'] 		= $ktr;
		$record['telp_kantor'] 		= $tlp;
		$record['telp'] 			= $tlp1;
		$record['tgl_perjanjian'] 	= $tgl_janji;
		$record['dochemo_id'] 		= $dochemo_id;
		$record['terapis'] 			= $terapis;
		$record['ptiid'] 			= $ptiid;
		$record['jmltdkpaket'] 		= $jmltdkpaket;
		$record['masker_anak'] 		= ($this->get_var('masker_anak')=='')? 'f': 't'; // add icep 040613;
		$record['masker_dewasa'] 	= ($this->get_var('masker_dewasa')=='')? 'f': 't';  // add icep 040613
		$record['diagnosa'] 		= $diagnose;
		$record['catatan'] 			= $catatan;

		if($rs->EOF){

			$record['create_id'] 	= $_SESSION['userdata']->pid;
			$record['modify_id'] 	= $_SESSION['userdata']->pid;
			$record['create_time'] 	= 'now()';
			$record['modify_time'] 	= 'now()';

			$sql = $base->db->getInsertSQL($rs,$record);

		}else{

			$record['modify_id'] 	= $_SESSION['userdata']->pid;
			$record['modify_time'] 	= 'now()';

			$sql = $base->db->getUpdateSQL($rs,$record);

		}

		$ok  = $base->dbquery($sql);

		$urlback = "?mod=janji_fisio&".MYSID;

		if($base->db->debug)
		{
			$base->db->rollbackTrans();
			die("DEBUG");
		}
		if($ok)
		{
			$base->db->commitTrans();

			die ("<script language='javascript'>window.alert('Proses ".$ketact." Sukses');window.location.replace('".$urlback."');</script>");
		}
		else 
		{
			$base->db->rollbackTrans();
			die ("<script language='javascript'>window.alert('Proses ".$ketact." Gagal');window.location.replace('".$urlback."');</script>");
		}

	}

	function _act_tambah_janji_ok($base,$pid)/*{{{*/
	{
		//echo "<pre>";print_r($this->P);echo "</pre>";
		#$base->db->debug = true;
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		$id 	= $this->get_var('id');
		$from_poli 	= $this->get_var('from_poli');
		$regpid 	= $this->get_var('regpid');
		$act 	= $this->get_var('act',1);
    $tdk_list = $this->get_var('tdk_list');
		
		if ($from_poli=='t') {
			$urlback = "?mod=perjanjian_baru_poli&cmd=janji_baru&from_poli=t&regpid=$regpid&pid=$pid&".MYSID;
		} else{			
			$urlback = "?mod=janji_operasi&".MYSID;
		}

		if(($act=="2" && $id=="")||($act=="3" && $id=="")){
			
			echo "<script>alert('Submit gagal! Parameter id kosong');window.location.replace('$urlback');</script>";
			exit;
		}
		
		if(($act=="2")||($act=="1")){
			$norm 		 = $pid;
			$nama 		 = $this->get_var('nama');
			$birth_place = $this->get_var('birth_place');
			$bdate 		 = $this->get_var('bdate');
			$bmonth 	 = $this->get_var('bmonth');
			$byear 		 = $this->get_var('byear');
			$alamat 	 = $this->get_var('alt');
			$sex 		 = $this->get_var('sex');
			$ktr 		 = $this->get_var('ktr');
			$tlp 		 = $this->get_var('tlp');
			$tlp1 		 = $this->get_var('tlp1');
			$ruang_ok 	 = $this->get_var('ruang_ok');
			$tgl_ok 	 = $this->get_var('tgl_ok');
			$jam_ok 	 = $this->get_var('jam_ok');
			$lama_ok 	 = $this->get_var('lama_ok','0');
			$orrid_pilih = $this->get_var('orrid_pilih');
			$jam 		 = $this->get_var('jam');
			$menit 		 = $this->get_var('menit','00');
			$oaid 		 = $this->get_var('oaid');
			$or_tdk 	 = $this->get_var('or_tdk',null);
			$dok_or_op   = $this->get_var('dok_or_op');
			$dok_or_anas = $this->get_var('dok_or_anas'); 
			$pid_res 	 = $this->get_var('pid_res');
			$diagnosa 	 = $this->get_var('diagnosa');
			$catatan 	 = $this->get_var('catatan');
			$rrid 	 	 = $this->get_var('rrid');
			$ifirm_id 	 = $this->get_var('ifirm_id');
      $workplace   = $this->get_var('ktr');

      //echo "if(($byear=='')||($sex=='')||($orrid_pilih=='')||($tgl_ok=='')||($jam=='')||($oaid=='')||($or_tdk=='')||($dok_or_op==''))"; die();
			if(($byear=='')||($sex=='')||($orrid_pilih=='')||($tgl_ok=='')||($jam=='')||($oaid=='')||($dok_or_op==''))
			{
				if ($from_poli=='t') {
					$urlback = "?mod=perjanjian_baru_poli&cmd=janji_baru&from_poli=t&regpid=$regpid&pid=$pid&".MYSID;
				} else{
					$urlback = "?mod=perjanjian_baru&pid=$pid&cmd=janji_baru&".MYSID;
				}
				echo "<script>alert('Submit gagal! Parameter wajib ada yang kosong');window.location.replace('$urlback');</script>";
				exit;
			}
		}
		
		//tips 1 = add , 2 = edit , 3 = hapus
		$timenow = date("Y-m-d H:i:s");
		if($act=='1')
		{
			$ketact = $base->getLang('Tambah');
      $poid = $base->dbGetOne("SELECT NEXTVAL('perjanjian_operasi_poid_seq')");

			//lock tabel perjanjian
			$sqllok = "SELECT * FROM global_setup 
					   WHERE setup_name = 'perjanjian_ok_related' 
					   FOR UPDATE";
			$rslok = $base->dbQuery($sqllok);
			
			//cek jadwal lg
			$tgl_mulai = $tgl_ok.' '.$jam.':'.$menit.':00';
			$wkt_mulai = $base->dbGetOne("select to_timestamp('$tgl_mulai','DD-MM-YYYY hh24:mi:ss')");
			$wkt_akhir = $base->dbGetOne("select to_timestamp('$tgl_mulai','DD-MM-YYYY hh24:mi:ss')+ interval '$lama_ok minutes'");
			$sqlnya = "SELECT count(*) FROM perjanjian_operasi po 
						WHERE date(po.tgl_operasi) = date('{$tgl_ok}') 
						  AND po.orrid = {$orrid_pilih}
						  AND po.wkt_selesai > '{$wkt_mulai}' 
						  AND po.wkt_mulai < '{$wkt_akhir}' ";
			$result = $base->dbGetOne($sqlnya);
			if($result>0){
				$base->db->rollbackTrans();
				echo "<script>alert('Submit gagal! Jam operasi sudah ada yang membooking');window.location.replace('$urlback');</script>";
				exit;
			}
			
			//insert ke operasi
      $record['poid']     = $poid;
			$record['pid'] 			= $norm;
			$record['name_real'] 	= $nama;
			$record['birth_place'] 	= $birth_place;
			$record['date_birth'] 	= $byear.'-'.$bmonth.'-'.$bdate;
			$record['sex'] 			= $sex;
			$record['alamat'] 		= $alamat;
			$record['workplace'] 	= $ktr;
			$record['ph_nr'] 		= $tlp;
			$record['mobile_phone'] = $tlp1;
			$record['orrid'] 		= $orrid_pilih;
			$record['tgl_operasi']  = $tgl_ok;
			$record['jam_operasi']  = $jam_ok;
			$record['estimasi_waktu'] = $lama_ok;
			$record['dr_operator'] 	= $dok_or_op;
			$record['dr_anas']	 	= $dok_or_anas;
			$record['dr_resident'] 	= $pid_res;
			$record['oaid'] 		= $oaid;
			$record['otdkid'] 		= $or_tdk;
			$record['create_id'] 	= $_SESSION['userdata']->pid;
			$record['create_time'] 	= $timenow;
			$record['modify_id'] 	= $_SESSION['userdata']->pid;
			$record['modify_time'] 	= $timenow;
			$record['wkt_mulai'] 	= $wkt_mulai;
			$record['wkt_selesai'] 	= $wkt_akhir;
			$record['diagnosa'] 	= $diagnosa;
			$record['catatan'] 	= $catatan;
			$record['workplace'] 	= $workplace;

			$record['use_type'] = $this->get_var('use_type'); // buat_mobile_jkn
			$record['type_ok'] = $this->get_var('type_ok'); // buat_mobile_jkn
			$record['did'] = $this->get_var('did'); // buat_mobile_jkn
			$record['is_bpjs'] = $this->get_var('is_bpjs','f'); // buat_mobile_jkn
			$record['no_kartu_bpjs'] = $this->get_var('no_kartu_bpjs',''); // buat_mobile_jkn

			//B: buat_mobile_jkn
			$depan = substr(str_shuffle("ABCDEFGHIJKLMNOPQRSTUVWXYZ"), 0, 1);
			$huruf = substr(str_shuffle("ABCDEFGHIJKLMNOPQRSTUVWXYZ"), 0, 4);
			$tahun = date('y');
			$bulan = date('m');
			$kode_booking = $tahun.$depan.$bulan.$huruf;
			$record['kode_booking'] = $kode_booking;
			//E: buat_mobile_jkn

			if($rrid!=0) $record['rrid'] = $rrid;
			if($ifirm_id!=0) $record['ifirm_id'] = $ifirm_id;
			
			$sql = "SELECT * FROM perjanjian_operasi WHERE 1=2";
			$rs  = $base->dbquery($sql);
			$sql = $base->db->getInsertSQL($rs,$record);
		}
		else if($act=="2" && $id!="")
		{
			$ketact = $base->getLang('Edit');
      $poid = $id;

			//lock tabel perjanjian
			$sqllok = "SELECT * FROM global_setup 
					   WHERE setup_name = 'perjanjian_ok_related' 
					   FOR UPDATE";
			$rslok = $base->dbQuery($sqllok);
			
			//cek jadwal lg
			$tgl_mulai = $tgl_ok.' '.$jam.':'.$menit.':00';
			$wkt_mulai = $base->dbGetOne("select to_timestamp('$tgl_mulai','DD-MM-YYYY hh24:mi:ss')");
			$wkt_akhir = $base->dbGetOne("select to_timestamp('$tgl_mulai','DD-MM-YYYY hh24:mi:ss')+ interval '$lama_ok minutes'");
			$sqlnya = "SELECT count(*) FROM perjanjian_operasi po 
						WHERE date(po.tgl_operasi) = date('{$tgl_ok}') 
						  AND po.orrid = {$orrid_pilih}
						  AND po.wkt_selesai > '{$wkt_mulai}' 
						  AND po.wkt_mulai < '{$wkt_akhir}' 
						  AND po.poid <> $id ";

			$result = $base->dbGetOne($sqlnya);
			if($result>0){
				$base->db->rollbackTrans();
				echo "<script>alert('Submit gagal! Jam operasi sudah ada yang membooking');window.location.replace('$urlback');</script>";
				exit;
			}
			
			//insert ke operasi
			$record['pid'] 			= $norm;
			$record['name_real'] 	= $nama;
			$record['birth_place'] 	= $birth_place;
			$record['date_birth'] 	= $byear.'-'.$bmonth.'-'.$bdate;
			$record['sex'] 			= $sex;
			$record['alamat'] 		= $alamat;
			$record['workplace'] 	= $ktr;
			$record['ph_nr'] 		= $tlp;
			$record['mobile_phone'] = $tlp1;
			$record['orrid'] 		= $orrid_pilih;
			$record['tgl_operasi']  = $tgl_ok;
			$record['jam_operasi']  = $jam_ok;
			$record['estimasi_waktu'] = $lama_ok;
			$record['dr_operator'] 	= $dok_or_op;
			$record['dr_anas']	 	= $dok_or_anas;
			$record['dr_resident'] 	= $pid_res;
			$record['oaid'] 		= $oaid;
			$record['otdkid'] 		= $or_tdk;
			$record['create_id'] 	= $_SESSION['userdata']->pid;
			$record['create_time'] 	= $timenow;
			$record['modify_id'] 	= $_SESSION['userdata']->pid;
			$record['wkt_mulai'] 	= $wkt_mulai;
			$record['wkt_selesai'] 	= $wkt_akhir;
			$record['diagnosa'] 	= $diagnosa;
			$record['catatan'] 		= $catatan;

			$record['use_type'] = $this->get_var('use_type'); // buat_mobile_jkn
			$record['type_ok'] = $this->get_var('type_ok'); // buat_mobile_jkn
			$record['did'] = $this->get_var('did'); // buat_mobile_jkn
			$record['is_bpjs'] = $this->get_var('is_bpjs','f'); // buat_mobile_jkn
			$record['no_kartu_bpjs'] = $this->get_var('no_kartu_bpjs',''); // buat_mobile_jkn

			if($rrid!=0) {$record['rrid'] = $rrid;
			} else{ $record['rrid']='null';
			}
			if($ifirm_id!=0) {$record['ifirm_id'] = $ifirm_id;
			} else {$record['ifirm_id'] ='null';
			}
			
			$sql = "SELECT * FROM perjanjian_operasi WHERE poid=$id";
			$rs  = $base->dbquery($sql);
			$sql = $base->db->getUpdateSQL($rs,$record);
		}
		else if($act=="3" && $id!="")
		{
			$ketact = $base->getLang('Hapus');

			//B: buat_mobile_jkn
			$rs_backup = $base->dbQuery("INSERT INTO perjanjian_operasi_backup SELECT *
				,{$this->get_var('batal',1)},'{$this->get_var('delete_note')}','NOW()',{$this->S['userdata']->pid}
				FROM perjanjian_operasi WHERE poid = ".$id);
			//E: buat_mobile_jkn

			$sql = "DELETE FROM perjanjian_operasi WHERE poid = ".$id;
		}
		
		if($sql!='')
		{
			$ok  = $base->dbquery($sql);

      if ($ok && $act != "3")
      {
        if ( $tdk_list )
        {
          foreach ($tdk_list as $k => $v)
          {
            $q = "INSERT INTO perjanjian_or_order_rencana_tdk (poid, otdkid) VALUES ($poid, $v)";
            $ok = $base->dbQuery($q);

            if ( !$ok ) break;
          }
        }
      }
		}

		//B: buat_mobile_jkn
		if($ok){
			if($act=="1"){
				$id = $base->dbGetOne("SELECT CURRVAL('perjanjian_operasi_poid_seq')");
			}
			LoadClass('modules.webservice');
	        $tpr 		= new webservice($base);
	        if($act == "1") $aksi_ok = 'tambah_janji';
	        elseif($act == "2") $aksi_ok = 'edit_janji';
	        elseif($act == "3") $aksi_ok = 'hapus_janji';
	        $ok	= $tpr->sub_send_jkn_ok($base,$aksi_ok,$id);
		}
		//E: buat_mobile_jkn

		if($base->db->debug)
		{
			$base->db->rollbackTrans();
			die("DEBUG");
		}
		if($ok)
		{
			$base->db->commitTrans();
			//B: buat_mobile_jkn
			/*
			if($act=="1"){
				$id = $base->dbGetOne("SELECT CURRVAL('perjanjian_operasi_poid_seq')");
			}
			*/
			//E: buat_mobile_jkn
			//if((($act=="2") && ($oaid!=3)) || (($act=="1") && ($oaid!=3))){
			/*if((($act=="2")) || (($act=="1"))){
				//echo "<script language='javascript'>window.open('?mod=janji_operasi_nh&cmd=print_label_perjanjian&poid=".$id."','label perjanjian','scrollbars=1, width=400,height=300,top='+((screen.height-300)/2)+',left='+((screen.width-400)/2));</script>";
                echo "<script language='javascript'>window.location.replace('?mod=janji_operasi&cmd=print_label_perjanjian&poid=".$id."','label perjanjian','scrollbars=1, width=400,height=300,top='+((screen.height-300)/2)+',left='+((screen.width-400)/2));</script>";
			} */
			echo "<script language='javascript'>window.alert('Proses ".$ketact." Sukses');window.location.replace('".$urlback."');</script>";
		}/*else {
                        echo "<script language='javascript'>window.open('?mod=janji_operasi_nh&cmd=print_label_perjanjian_inap&poid=".$id."','label perjanjian','scrollbars=1, width=800,height=700,top='+((screen.height-300)/2)+',left='+((screen.width-400)/2));</script>";
                        }*/
		else 
		{
			$base->db->rollbackTrans();
			echo "<script language='javascript'>window.alert('Proses ".$ketact." Gagal');window.location.replace('".$urlback."');</script>";
		}
		
	}/*}}}*/
    
    
    /**
   * function view_occupation_class
   * fungsi untuk melihat ketersediaan kelas saat reservasi rawat inap
   * @author cv 15-13-2016 copy from YAP
   */
  function sub_view_occupation_class($base)/*{{{*/
  {
    $tpl  = $base->_get_tpl('view_occupation_class.html');
	$tpl->defineDynamicBlock('row');
    
    $sql = "SELECT a.hcid,a.class_name,a.description,
				(SELECT COUNT(b.hrid) 
					FROM hotel_room b 
					WHERE b.hcid=a.hcid 
					AND b.is_temporary_closed='f' 
					AND b.is_del='f'
				) AS jml_room,
				(SELECT COUNT(c.hbid) 
					FROM hotel_bed c,hotel_room d 
					WHERE c.hrid=d.hrid 
					AND d.hcid=a.hcid 
					AND c.is_del='f'
				) AS jml_bed,
                (SELECT COUNT(r.regpid)
                	FROM regpatient r, hotel_bed tb, hotel_room tr
                	WHERE r.is_discharged='f' AND r.parent_regpid IS NULL  AND r.is_inpatient='t' AND r.current_bed_nr IS NOT NULL
                	AND tb.hrid = tr.hrid AND r.current_bed_nr = tb.hbid AND tb.is_booked='t' AND tr.hcid=a.hcid
                ) AS jml_terisi,
                (SELECT COUNT(p.peid)
                	FROM perjanjian p
                    WHERE p.hcid IS NOT NULL AND DATE(p.tgl_janji) >= DATE(now()) AND p.hcid=a.hcid
                ) AS jml_reservasi
				
			FROM hotel_class a 
			WHERE a.hcid!=0 AND a.is_temp_closed='f' 
			ORDER BY a.urutan ";
    $rs = $base->dbquery($sql);	
	if ($rs->EOF)
	{
	   $tpl->assign('row','');
	}
	while (!$rs->EOF)
	{
        $status = '<a href="#" onClick="dopilih_kelas(\''.$rs->fields['class_name'].'\','.$rs->fields['hcid'].');window.close();"><img src="images/icon/en_assign_here.gif" width="105" height="16" border="0"></a>';
        $tpl->assignDynamic('row', array(
            'VKELAS'    => $rs->fields['class_name'], 
            'VKET'      => $rs->fields['description'],
            'VJMLRUANG' => $rs->fields['jml_room'],
            'VJMLBED'   => $rs->fields['jml_bed'],
            'VJMLISI'   => $rs->fields['jml_terisi'],
            'VJMLRVI'   => $rs->fields['jml_reservasi'],
            'VHCID'     => $rs->fields['hcid'],
            'VFUNGSI'   => $status,
        ));
        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
	}
    
    $this->tpl = $tpl;
  }/*}}}*/

function convert_to_timestamptz($tgl)
{
    $bulan = [
        'Januari' => 'January',
        'Februari' => 'February',
        'Maret' => 'March',
        'April' => 'April',
        'Mei' => 'May',
        'Juni' => 'June',
        'Juli' => 'July',
        'Agustus' => 'August',
        'Agust' => 'August',
        'Sept' => 'September',
        'Oktober' => 'October',
        'November' => 'November',
        'Desember' => 'December',
    ];

    foreach ($bulan as $indo => $en) {
        if (stripos($tgl, $indo) !== false) {
            $tgl = str_ireplace($indo, $en, $tgl);
            break;
        }
    }

    $timestamp = strtotime($tgl);
    if ($timestamp === false) return null;

    // Format ke ISO 8601 dengan timezone (misal WIB +07:00)
    return date('Y-m-d H:i:sP', $timestamp);
}


  function _act_tambah_janji_lab($base,$pid)/*{{{*/
	{

		//if($this->S['userdata']->pid == 1)  $base->db->debug = true;
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();

		$id 				= $this->get_var('id','-1');
		$norm 		 		= $pid;
		$nama 		 		= $this->get_var('nama');
		$regpid 		 	= $this->get_var('regpid');
		$plabid_first       = intval($this->get_var('plabid'));
		$mode 		 		= $this->get_var('mode');
		$peid 		 		= $this->get_var('peid');
		$statusri 		 	= $this->get_var('statusri');
		$from_poli 		 	= $this->get_var('from_poli');
		$tgl_janji 		 	= $this->get_var('tgl_janji');
		$birth_place 		= $this->get_var('birth_place');
		$bdate 		 		= $this->get_var('bdate');
		$bmonth 		 	= $this->get_var('bmonth');
		$byear 		 		= $this->get_var('byear');
		$alt 		 		= $this->get_var('alt');
		$sex 		 		= $this->get_var('sex');
		$ktr 		 		= $this->get_var('ktr');
		$tlp 		 		= $this->get_var('tlp');
		$tlp1 		 		= $this->get_var('tlp1');
		$did 		 		= $this->get_var('ddid');
		$diagnose 		 	= $this->get_var('diagnose');
		$doclab_id          = $this->get_var('doclab_id');
		$darimana = $this->get_var('darimana');
		$regpidnya = $this->get_var('regpidnya');
		$tgl_order_awal = $this->get_var('tgl_order_awal');
		$tgl_order_awal = urldecode($tgl_order_awal);
		$tgl_order = $this->convert_to_timestamptz($tgl_order_awal);	
		$notes_awal = $this->get_var('notes_awal');
		$notes_diagnosa_awal = $this->get_var('notes_diagnosis_awal');
    if($regpidnya){
      $noreg_pasien = $base->dbGetOne("SELECT kode_reg||'-'||no_reg FROM regpatient WHERE regpid = $regpidnya");
    }
		$ifirm_id = $this->get_var('ifirm_id');


		/*if($peid!='' && $plabid_first != '{VPLABID}')
		{
			$plabid = $base->dbgetone("SELECT plabid FROM perjanjian_lab WHERE peid = ".$peid);
			$sql = "DELETE FROM perjanjian_lab_list WHERE plabid = ".$plabid;
			$ok  = $base->dbquery($sql);
			$sql = "DELETE FROM perjanjian_lab WHERE plabid = ".$plabid;
			$ok  = $base->dbquery($sql);
		}
		*/

		$sql = "SELECT * FROM laboratory_order_chem_perj WHERE locid = $plabid_first";
		$rs  = $base->dbquery($sql);

		# $record['peid']					= $peid;
		$record['pid_pasien'] 			= $norm;
		$record['nama_pasien'] 			= $nama;
		$record['tempat_lahir_pasien'] 	= $birth_place;
		$record['tanggal_lahir_pasien'] = $byear.'-'.$bmonth.'-'.$bdate;
		$record['alamat_pasien'] 		= $alt;
		$record['jk_pasien']			= $sex;
		$record['kantor_pasien'] 		= $ktr;
		$record['telp_pasien'] 			= $tlp;
		$record['hp_pasien'] 			= $tlp1;
		$record['order_date'] 			= $tgl_janji;
		$record['tester_id'] 			= $doclab_id;
		$record['order_note'] 			= $diagnose;
		$record['noreg_pasien']			= $noreg_pasien;
		$record['ifirm_id']     = $ifirm_id;
		$record['tgl_order_awal'] = $tgl_order;
		$record['notes_awal'] = $notes_awal;
		$record['notes_diagnosis_awal'] = $notes_diagnosa_awal;
		$record['regpid'] = $regpid;
		if($rs->EOF)
		{
			$record['create_id'] 	= $_SESSION['userdata']->pid;
			$record['modify_id'] 	= $_SESSION['userdata']->pid;
			$record['create_time'] 	= 'now()';
			$record['modify_time'] 	= 'now()';

			$sql = $base->db->getInsertSQL($rs,$record);
			$ok  = $base->dbquery($sql);

			$plabid_first = $base->dbGetOne("SELECT CURRVAL('laboratory_order_chem_perj_locid_seq')");
		}
		else
		{
			$record['modify_id'] 	= $_SESSION['userdata']->pid;
			$record['modify_time'] 	= 'now()';

			$sql = $base->db->getUpdateSQL($rs,$record);
			$ok  = $base->dbquery($sql);
		}

		if ( $ok ) {
			$ok = $base->dbQuery("DELETE FROM laboratory_order_chem_detail_perj WHERE locid = $plabid_first");
		}

		if($ok)
		{
			/* INSERT DETAIL PEMERIKSAAN LAB NYA */ 

			$lpid = $this->get_var('lpid');
			$lgdid = $this->get_var('lgdid');
			$qty = $this->get_var('qty');
			if(!empty($lpid))
			{
				foreach ($lpid as $key => $value) {
					for ( $i = 0; $i < $qty[$value]; $i++ )
					{
						$record2 = array();
						$record2['locid'] = $plabid_first;
						$record2['lpid']  = $value;
						$sqla = "SELECT * FROM laboratory_order_chem_detail_perj WHERE 1=2";
						$ra   = $base->dbquery($sqla);
						$insert = $base->db->getInsertSQL($ra,$record2);
						$ok     = $base->dbquery($insert);
					}
				}
			}

			/* INSERT DETAIL PEMERIKSAAN LAB NYA */
		}
//	echo $darimana;
		if($darimana == 'perjanjian_upj'){
//echo $this->get_var('arr_bill_id');
			$arr_bill_id = $this->get_var('arr_bill_id');
			$arr_bill_id = explode(',',$arr_bill_id);
			$user_id = $_SESSION['userdata']->pid;
			$alasan_perjanjian = $this->get_var('alasan_perjanjian');
			foreach ($arr_bill_id as $key => $value)
      {
				// di backup dulu
				$order_id = $base->dbGetOne("SELECT locid FROM laboratory_order_chem_detail WHERE lodid = $value");

        $cek_kepala  = $base->dbgetone("SELECT locid FROM laboratory_order_chem_for_backup WHERE locid = ".$order_id);

        // ngga usah backup kalau sudah ada kepalanya
        if($cek_kepala=='')
            $ok = $base->dbquery("INSERT INTO laboratory_order_chem_for_backup
                                    SELECT *, ".$user_id.", NOW(), 'Hapus Order Karena Perjanjian UPJ'
                                    FROM laboratory_order_chem
                                    WHERE locid = ".$order_id);

        // backup detailnya
        $ok = $base->dbquery("INSERT INTO laboratory_order_chem_detail_for_backup
                                SELECT *, ".$user_id.", NOW(), 'Hapus Order Karena Perjanjian UPJ'
                                FROM laboratory_order_chem_detail
                                WHERE lodid = ".intval($value));

        // Hapus Anak Parameternya
        $no_urut_param = $base->dbGetone("SELECT no_urut FROM laboratory_order_chem_detail WHERE lodid = ".intval($value));
        if ($no_urut_param == '') $no_urut_param = 0;

        $ok = $base->dbquery("DELETE FROM laboratory_order_chem_detail WHERE no_urut = $no_urut_param AND locid = ".$order_id);

        // hapus detail
        // $ok = $base->dbquery("DELETE FROM laboratory_order_chem_detail WHERE lodid = ".$bill_id[$key]);

        // cek ada detail lain atau ngga dalam orderan yang sama
        $cek_lain = $base->dbgetone("SELECT COUNT(lodid) FROM laboratory_order_chem_detail WHERE locid = ".$order_id);

        // kalau kosong hapus juga orderannya
        if($cek_lain==0)
        {
            $ok = $base->dbquery("DELETE FROM laboratory_order_chem WHERE locid = ".$order_id);

            $sql_notes ="DELETE FROM note_patient WHERE locid = ".$order_id;
            if ($ok) $ok = $base->dbQuery($sql_notes);
        }	
			}	
		}

		$urlback = "?mod=janji_lab&".MYSID;

		if($base->db->debug)
		{
			$base->db->rollbackTrans();
			die("DEBUG");
		}
		if($ok)
		{
			$base->db->commitTrans();
			if($darimana == 'perjanjian_upj'){
				die ("<script language='javascript'>window.alert('Proses ".$ketact." Sukses');window.opener.location.reload();window.close();</script>");
			}else{
				die ("<script language='javascript'>window.alert('Proses ".$ketact." Sukses');window.location.replace('".$urlback."');</script>");
			}
		}
		else 
		{
			$base->db->rollbackTrans();
			if($darimana == 'perjanjian_upj'){
				die ("<script language='javascript'>window.alert('Proses ".$ketact." Gagal');window.opener.location.reload();window.close();</script>");
			}else{
				die ("<script language='javascript'>window.alert('Proses ".$ketact." Gagal');window.location.replace('".$urlback."');</script>");
			}
		}

	}

	function _act_tambah_janji_rdt($base,$pid)/*{{{*/
	{

		//if($this->S['userdata']->pid == 1)  $base->db->debug = true;
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();

		$id 				= $this->get_var('id','-1');
		$norm 		 		= $pid;
		$nama 		 		= $this->get_var('nama');
		$regpid 		 	= $this->get_var('regpid');
		$prid       			= $this->get_var('rsid');
		$mode 		 		= $this->get_var('mode');
		$peid 		 		= $this->get_var('peid');
		$statusri 		 	= $this->get_var('statusri');
		$from_poli 		 	= $this->get_var('from_poli');
		$tgl_janji 		 	= $this->get_var('date_rdt');
		$birth_place 		= $this->get_var('birth_place');
		$bdate 		 		= $this->get_var('bdate');
		$bmonth 		 	= $this->get_var('bmonth');
		$byear 		 		= $this->get_var('byear');
		$alt 		 		= $this->get_var('alt');
		$sex 		 		= $this->get_var('sex');
		$ktr 		 		= $this->get_var('ktr');
		$tlp 		 		= $this->get_var('tlp');
		$tlp1 		 		= $this->get_var('tlp1');
		$did 		 		= $this->get_var('ddid');
		$diagnose 		 	= $this->get_var('diagnose');
		$docrad_id          = $this->get_var('docrad_id');
		$darimana = $this->get_var('darimana');
    		$regpidnya = $this->get_var('regpidnya');
		$ifirm_id = $this->get_var('ifirm_id');
		$ppkid = $this->get_var('ppkid');
		
		if(!empty($ppkid) && is_array($ppkid))
		{
				
			foreach($ppkid as $row => $ppkidval)
			{
				$get_data = $base->dbquery("SELECT * FROM paket_pasien_kunjungan WHERE ppkid = ".$ppkidval);
				
				$pppid = $base->dbGetOne("select nextval('paket_pasien_perjanjian_pppid_seq')");

						$record['pppid']		= $pppid;

				$record['pid'] 			= $norm;
				$record['tgl_register_paket'] 	= $tgl_janji;
				$record['doctor_id'] 		= $docrad_id;
				$record['diagnosa'] 		= $diagnose;
				$record['prid'] 		= $get_data->fields['prid'];
				$record['status']		= 0;
				$record['regpid']		= null;
				$record['create_time']  	= 'now()';
				$record['create_id']		= $this->S['userdata']->pid;
				$record['hcid']			= 0;
				$record['tarif']		= $get_data->fields['tarif'];
				
				$ppkid_ = $ppkidval;
				
			}
		}
			
		$sql = "SELECT * FROM paket_pasien_perjanjian WHERE 1=2";

		//$record['peid']				= $peid;
		if(!empty($prid))
		{
			foreach ($prid as $key => $value) {
				//$this->myprint_r($qty);
				$pppid = $base->dbGetOne("select nextval('paket_pasien_perjanjian_pppid_seq')");

						$record['pppid']		= $pppid;
						$record['pid'] 			= $norm;
						$record['tgl_register_paket'] 	= $tgl_janji;
						$record['doctor_id'] 		= $docrad_id;
						$record['diagnosa'] 		= $diagnose;
						$record['prid'] 		= $value;
						$record['status']		= 0;
						$record['regpid']		= null;
						$record['create_time']  	= 'now()';
						$record['create_id']		= $this->S['userdata']->pid;
						$record['hcid']			= 0;
						$record['tarif']		= $base->dbgetone('select tarif from paket_tarif where prid = '.$value.' and fgid = 1 and hcid = 0 limit 1');
				}
			}

            $rs   = $base->dbquery($sql);
            $insert = $base->db->getInsertSQL($rs,$record);
	    $ok     = $base->dbquery($insert);

	    if($pppid != '' && $ppkid_ != '') {
			$upd = $base->dbquery("UPDATE paket_pasien_kunjungan SET pppid = ".$pppid." WHERE ppkid = ".$ppkid_);
 		}
	    

	    $urlback = "?mod=janji_rdt&".MYSID;

		if($base->db->debug)
		{
			$base->db->rollbackTrans();
			die("DEBUG");
		}
		if($ok)
		{
			$base->db->commitTrans();
				die ("<script language='javascript'>window.alert('Proses ".$ketact." Sukses');window.location.replace('".$urlback."');</script>");
		}
		else 
		{
			$base->db->rollbackTrans();
			die ("<script language='javascript'>window.alert('Proses ".$ketact." Gagal');window.location.replace('".$urlback."');</script>");
		}

	}


	function _act_tambah_janji_rad($base,$pid)/*{{{*/
	{

	//	if($this->S['userdata']->pid == 1)  $base->db->debug = true;
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();

		$id 				= $this->get_var('id','-1');
		$norm 		 		= $pid;
		$nama 		 		= $this->get_var('nama');
		$regpid 		 	= $this->get_var('regpid');
		$plabid_first       = $this->get_var('pradid');
		$mode 		 		= $this->get_var('mode');
		$peid 		 		= $this->get_var('peid');
		$statusri 		 	= $this->get_var('statusri');
		$from_poli 		 	= $this->get_var('from_poli');
		$tgl_janji 		 	= $this->get_var('tgl_janji');
		$birth_place 		= $this->get_var('birth_place');
		$bdate 		 		= $this->get_var('bdate');
		$bmonth 		 	= $this->get_var('bmonth');
		$byear 		 		= $this->get_var('byear');
		$alt 		 		= $this->get_var('alt');
		$sex 		 		= $this->get_var('sex');
		$ktr 		 		= $this->get_var('ktr');
		$tlp 		 		= $this->get_var('tlp');
		$tlp1 		 		= $this->get_var('tlp1');
		$did 		 		= $this->get_var('ddid');
		$diagnose 		 	= $this->get_var('diagnose');
		$docrad_id          = $this->get_var('docrad_id');
		$darimana = $this->get_var('darimana');
		$tgl_order = $this->get_var('tgl_order_awal');
		$notes_awal = $this->get_var('notes_awal');
		$notes_diagnosa_awal = $this->get_var('notes_diagnosis_awal');
		if($darimana == 'perjanjian_upj')
		{
			$tgl_janji = $this->get_var('date_rad');
		}
    $regpidnya = $this->get_var('regpidnya');
    if($regpidnya){
      $noreg_pasien = $base->dbGetOne("SELECT kode_reg||'-'||no_reg FROM regpatient WHERE regpid = $regpidnya");
    }
		$ifirm_id = $this->get_var('ifirm_id');


/*		if($peid!='' && $pradid_first != '{VPRADID}' AND is_numeric($pradid_first))
		{
			$plabid = $base->dbgetone("SELECT pradid FROM perjanjian_rad WHERE peid = ".$peid);
			$sql = "DELETE FROM perjanjian_rad_list WHERE pradid = ".$pradid;
			$ok  = $base->dbquery($sql);
			$sql = "DELETE FROM perjanjian_rad WHERE pradid = ".$pradid;
			$ok  = $base->dbquery($sql);
		}
*/	

		$sql = "SELECT * FROM radiologi_order_mst_perj WHERE romid=0";
		$rs  = $base->dbquery($sql);

		//$record['peid']				= $peid;
		$record['pid_pasien'] 				= $norm;
		$record['regpid']             = $regpid;
		$record['nama_pasien'] 			= $nama;
		$record['tempat_lahir_pasien'] 	= $birth_place;
		$record['tgl_lahir_pasien'] 	= $byear.'-'.$bmonth.'-'.$bdate;
		$record['alamat_pasien'] 			= $alt;
		$record['jk_pasien'] 				= $sex;
		$record['kantor_pasien'] 		= $ktr;
		$record['telp_pasien'] 			= $tlp;
		$record['hp_pasien']      = $tlp1;
		$record['tgl_perjanjian'] 	= $tgl_janji;
		$record['tgl_order']       = $tgl_janji;
		$record['docrad_id'] 		= $docrad_id;
		$record['notes'] 		= $diagnose;
		$record['noreg_pasien']     = $noreg_pasien;
		$record['ifirm_id']     = $ifirm_id;
		$record['tgl_order_awal'] = $tgl_order;
		$record['notes_awal'] = $notes_awal;
		$record['notes_diagnosis_awal'] = $notes_diagnosa_awal;
		if($rs->EOF){

			$record['create_id'] 	= $_SESSION['userdata']->pid;
			$record['modify_id'] 	= $_SESSION['userdata']->pid;
			$record['create_time'] 	= 'now()';
			$record['modify_time'] 	= 'now()';

			$sql = $base->db->getInsertSQL($rs,$record);
			$ok  = $base->dbquery($sql);

      $plabid_first = $base->dbGetOne("SELECT CURRVAL('radiologi_order_mst_perj_romid_seq')");
		}
		else
		{
			$record['modify_id'] 	= $_SESSION['userdata']->pid;
			$record['modify_time'] 	= 'now()';

			$sql = $base->db->getUpdateSQL($rs,$record);
			$ok  = $base->dbquery($sql);
		}

		if ( $ok ) {
      			$ok = $base->dbQuery("DELETE FROM radiologi_order_perj WHERE romid = $plabid_first");
    		}

		if($ok)
		{
			/* INSERT DETAIL PEMERIKSAAN LAB NYA */ 

			$rsid = $this->get_var('rsid');
			$rgrid = $this->get_var('rgrid');
			$qty = $this->get_var('qty');
			if(!empty($rsid))
			{
				foreach ($rsid as $key => $value) {
					for ( $i = 0; $i < $qty[$value]; $i++ )
         	{
            $record2 = array();
            $record2['romid'] = $plabid_first;
            $record2['rsid']  = $value;
						$record2['regpid']             = $regpid;
            $sqla = "SELECT * FROM radiologi_order_perj WHERE 1=2";
            $ra   = $base->dbquery($sqla);
            $insert = $base->db->getInsertSQL($ra,$record2);
            $ok     = $base->dbquery($insert);
          }
				}
			}
			/* INSERT DETAIL PEMERIKSAAN LAB NYA */
		}

		if($darimana == 'perjanjian_upj'){
//echo $this->get_var('arr_bill_id');
      $arr_bill_id = $this->get_var('arr_bill_id');
      $arr_bill_id = explode(',',$arr_bill_id);
      $user_id = $_SESSION['userdata']->pid;
			$alasan_perjanjian = $this->get_var('alasan_perjanjian');
      foreach ($arr_bill_id as $key => $value)
      {
			// di backup dulu
			$order_id = $base->dbGetOne("SELECT romid FROM radiologi_order WHERE roid = $value");

      $cek_kepala  = $base->dbgetone("SELECT romid FROM radiologi_order_mst_for_backup WHERE romid = ".$order_id);

      // ngga usah backup kalau sudah ada kepalanya
      if($cek_kepala=='')
          $ok = $base->dbquery("INSERT INTO radiologi_order_mst_for_backup
                                  SELECT *, ".$user_id.", NOW(), 'Hapus Order Karena Perjanjian UPJ'
                                  FROM radiologi_order_mst
                                  WHERE romid = ".$order_id);

      // backup detailnya
      $ok = $base->dbquery("INSERT INTO radiologi_order_for_backup
                              SELECT *, ".$user_id.", NOW(), 'Hapus Order Karena Perjanjian UPJ'
                              FROM radiologi_order
                              WHERE roid = ".$value);

      // hapus detail
      $ok = $base->dbquery("DELETE FROM radiologi_order WHERE roid = ".$value);

      // cek ada detail lain atau ngga dalam orderan yang sama
      $cek_lain = $base->dbgetone("SELECT COUNT(roid) FROM radiologi_order WHERE romid = ".$order_id);

      // kalau kosong hapus juga orderannya
      if($cek_lain==0)
      {
          $ok = $base->dbquery("DELETE FROM radiologi_order_mst WHERE romid = ".$order_id);

          $sql_notes ="DELETE FROM note_patient WHERE romid = ".$order_id;
          if ($ok) $ok = $base->dbQuery($sql_notes);
      }


      }
    }

		$urlback = "?mod=janji_rad&".MYSID;

		if($base->db->debug)
		{
			$base->db->rollbackTrans();
			die("DEBUG");
		}
		if($ok)
		{
			$base->db->commitTrans();
			if($darimana == 'perjanjian_upj'){
				die ("<script language='javascript'>window.alert('Proses ".$ketact." Sukses');window.opener.location.reload();window.close();</script>");
			}else{
				die ("<script language='javascript'>window.alert('Proses ".$ketact." Sukses');window.location.replace('".$urlback."');</script>");
			}
		}
		else 
		{
			$base->db->rollbackTrans();
			if($darimana == 'perjanjian_upj'){
				die ("<script language='javascript'>window.alert('Proses ".$ketact." Sukses');window.opener.location.reload();window.close();</script>");
			}else{
				die ("<script language='javascript'>window.alert('Proses ".$ketact." Gagal');window.location.replace('".$urlback."');</script>");
			}
		}

	}
	function sub_add_tanggal_merah($base){

        $tpl = $base->_get_tpl('add_tanggal_merah.html');

        $download = $this->get_var("download");
        $upload = $this->get_var("upload");

        if ($download == 't') {
        	// echo "download";
        	require_once(KCFG_CLASSDIR."phpexcel/phpexcel.php");
        	$phpExcel = new PHPExcel;
        	$writer = PHPExcel_IOFactory::createWriter($phpExcel, "Excel5");
			    $sheet = $phpExcel ->getActiveSheet();
			    $sheet->setTitle('List Data Libur Nasional');
			    $sheet ->getCell('A1')->setValue('Tanggal');
					$sheet ->getCell('B1')->setValue('Nama Event');
					$sheet ->getCell('A2')->setValue('01|01|2023');
					$sheet ->getCell('B2')->setValue('INI HANYA CONTOH PENGINPUTAN TANGGAL');
					$xls = 'upload_libur_nasional';
			    header('Content-Type: application/vnd.ms-excel');
			    header('Content-Disposition: attachment;filename="'.$xls.'.xls"');
			    header('Cache-Control: max-age=0');
			    ob_end_clean();
					$writer->save('php://output');
			    exit;
        }

        if ($upload == 't') {
        	// print_r($_FILES['file']);
        	loadClass('Spreadsheet_Excel_Reader');
          $xls = new Spreadsheet_Excel_Reader;
		      $xls->read($_FILES['file']['tmp_name']);
		      $datas = $xls->sheets[0]['cells'];
		      $no=1;
		      foreach($datas as $key=>$col)
      		{
      			if($key>=3){
      				$date = explode('|', $col[1]);
      				$tgl = $date[2]."-".$date[1]."-".$date[0];
      				$event = $col[2];
      				$sql = "SELECT * FROM perjanjian_tanggal_merah WHERE 1 = 2";
              $rs = $base->dbQuery($sql);
      				$rec['tanggal'] = $tgl;
      				$rec['event'] = $event;
      				$rec['create_id'] = $this->S['userdata']->pid;
      				$rec['create_time'] = 'now()';
              $sql = $base->db->getInsertSQL($rs, $rec);
              
              $data_db[$no] = $base->dbgetone($sql. 'RETURNING tmid');
							$no++;
      			}
      		}
      		$tmid = implode(',', $data_db);
      		$config = $this->set_config_api_upload($base);
		    	$rsid = $config['rsid_v2'];
		    	$token = $config['token_v2'];

					$arr_data['rskey'] = $token;
					$arr_data['rsid'] = $rsid;
					$sql = "SELECT $rsid as rsid, tmid , tanggal, event
					FROM perjanjian_tanggal_merah
					WHERE tmid IN ($tmid) 
					order by tmid";
      		$data_db = $base->dbquery($sql);
      		if (!$data_db->EOF)
	      	{
						while(!$data_db->EOF) {
							$data['idlibur']	= $data_db->fields['tmid'];
							$data['start_date']		= $data_db->fields['tanggal'];
							$data['end_date']		= $data_db->fields['tanggal'];
							$data['event']	= $data_db->fields['event'];
							$data['rsid']		= $data_db->fields['rsid'];

							$arr[] = $data;

							$data_db->moveNext();
						}

						$arr_data['data'] = $arr;
						if(is_array($arr_data['data'])){
							$json_data = json_encode($arr_data);
							// $this->myprint_r($json_data);
							$result_push = $this->sub_PushApi($base, '/push/hospital_save_libur', 'add', $json_data);
							$value = json_decode($result_push,true);
						}
					}


        }

        $this->_fill_static_vars_add_tanggal_merah($base, $tpl);
        $this->_fill_dynamic_vars_add_tanggal_merah($base, $tpl);


        $this->tpl = $tpl;

        }
 
 function _fill_static_vars_add_tanggal_merah($base, &$tpl)/*{{{*/
        {

                $tpl->assign(array(
                        'VLISTTANGGALMERAH' => $base->getLang('List Libur Nasional'),
                        'VTAHUN' => $base->getLang('Pilih Tahun'),
                        'Tampil' => $base->getLang('Tampil'),
                        'TambahBaru' => $base->getLang('Tambah Baru'),
                        'LinkAddBaru' => '?mod=add_tanggal_merah_nh&'.MYSID
                        )
                );
        }/*}}}*/
  function _fill_dynamic_vars_add_tanggal_merah($base, &$tpl)/*{{{*/
        {
                $d = new DateParse;
                extract($this->Q);
                if(!$tahun) $tahun = date('Y');

		$endYear   = date('Y') + 1;

                $listTahun = array();
                for($i = 2022 ; $i <= $endYear; $i++){
    						$listTahun[$i] = $i;
								}
                $selectTahun = "<select name = 'tahun'>";
                foreach($listTahun as $t)
                {
                        $sel = $t == $tahun ? 'selected' : '';
                        $selectTahun .= "<option value = '".$t."' $sel>".$t." ";
                }

                $selectTahun .= "</select>";



                $this->_list_tanggal_merah($tahun, $tpl);


                $tpl->assign(array(
                        'STAHUN' => $selectTahun,

                        )
 );
                }/*}}}*/
function _list_tanggal_merah($tahun, &$tpl) {
                GLOBAL $base;
                $d = new DateParse;
                $sql = "SELECT * FROM perjanjian_tanggal_merah
                                WHERE EXTRACT(Year FROM tanggal) = $tahun
                                ORDER BY tanggal ASC";



                $rs = $base->dbQuery($sql);
                $tpl->defineDynamicBlock('row');
                if($rs->EOF)
                {
                        $tpl->assign('row','<tr><td colspan = "4" align = "center">'.$base->getLang('Tidak ada data').'</td></tr>');
                }
                $no = 1;
                while(!$rs->EOF)
                {
                        //echo $rs->fields['tmid'];
                        $tpl->assignDynamic('row', array('VNO' => $no,
                        'VTANGGAL' => $d->dbtstamp2string($rs->fields['tanggal']),
                        'VEVENT' => $rs->fields['event'],
                        'VEDIT' => '<a  href = "?mod=add_tanggal_merah_nh&tmid='.$rs->fields['tmid'].'&mode=edit" onclick = "NewWindow(this.href,\'Cek\',\'600\',\'400\',\'yes\');return false"><input class="btn btn-primary m-3" type = "button" value = "'.$base->getLang('edit').'"></a>',
                        'VHAPUS' => '<input class="btn btn-warning m-3" type = "button" value = "'.$base->getLang('Hapus').'" onclick = "hapusTglMerah(\'?mod=perjanjian_nh&cmd=form_add_tanggal_merah_act&tmid='.$rs->fields['tmid'].'&mode=hapus\')">',
                   ));

                        $tpl->parseConcatDynamic('row');
                        $no++;
                        $rs->moveNext();
                }
        }
 /** begin fungsi form add_tangal_merah **/
  function sub_form_add_tanggal_merah($base){
                extract($this->Q);

                $tpl = $base->_get_tpl('add_tanggal_merah_form.html');
                $tgl = date('d-m-Y');

                $VTGL = $tgl;
                $VEVENT = '';
                $inputHidden = '';
                $simpan = 'Simpan';

                if($mode == 'edit')
                {
                        $sql = "SELECT * FROM perjanjian_tanggal_merah WHERE tmid = $tmid ";
                        $rs = $base->dbQuery($sql);
                        if(!$rs->EOF)
                        {
                                $VTGL = date('d-m-Y',strtotime($rs->fields['tanggal']));
                                $VEVENT = $rs->fields['event'];
                                $simpan = 'Revisi';
                                $inputHidden = '<input type = "hidden" name = "tmid" value = "'.$rs->fields['tmid'].'">';
                        }
                }
                $tpl->assign(array(
                        'tgl' => $VTGL,
                        'STambahTanggalMerah' => $base->getLang('Tambah Libur Nasional'),
                        'Periode_Tanggal' => $base->getLang('Tanggal'),
                        'simpan' => $simpan,
                        'tutup' => $base->getLang('Tutup'),
                        'event' => $base->getLang('Event'),
                        'VEVENT' => $VEVENT,
                        'inputHidden' => $inputHidden,
                ));
                $this->tpl = $tpl;

        }
	
	function sub_reschedule_janji($base){
            //$base->db->debug=true;
            $peid = $this->get_var('peid');
						$lay = $this->get_var('lay');
            $is_aksi = $this->get_var('is_aksi');
            if($is_aksi == 't'){
              $tgl_janji = $this->get_var('tgl_janji');
              if($peid){
								if($lay == 6){
                	$ok = $base->dbQuery("UPDATE laboratory_order_chem_perj SET order_date = '".$tgl_janji."' WHERE locid = $peid ");
								}else{
									$ok = $base->dbQuery("UPDATE radiologi_order_mst_perj SET tgl_order = '".$tgl_janji."' WHERE romid = $peid ");
								}
              }
							if($ok){
              	die("<script>alert('Edit Tanggal Janji Berhasil');window.opener.location.reload();window.close();</script>");
							}else{
								die("<script>alert('Edit Tanggal Janji Gagal');window.opener.location.reload();window.close();</script>");
							}

            }else{
              if($peid){
								if($lay == 6){
                	$rs_janji = $base->dbQuery("SELECT DATE(order_date) as tgl_janji, nama_pasien FROM laboratory_order_chem_perj WHERE locid = $peid");
								}else{
									$rs_janji = $base->dbQuery("SELECT DATE(tgl_order) as tgl_janji, nama_pasien FROM radiologi_order_mst_perj WHERE romid = $peid");
								}
              }

              $tpl = $base->_get_tpl('reschedule_janji.html');
              $tpl->assign(array(
                'tgl_janji' => date('d-m-Y',strtotime($rs_janji->fields['tgl_janji'])),
								'nama_pasien' => $rs_janji->fields['nama_pasien'],
                'peid'=> $peid,
								'lay'=> $lay,
              ));

              $this->tpl = $tpl;
            }
        }
	
				
 				function sub_form_add_tanggal_merah_act($base)/*{{{*/
        {
                $recs = array();
                $fields = array('tanggal', 'event');
                foreach($fields as $r)
                {
                        $recs[$r] = $this->P[$r];
                }

                $table = 'perjanjian_tanggal_merah';


                if($this->Q['mode'] == 'hapus')
                {
                        $tmid = $this->get_var('tmid');
                        $sql = "DELETE FROM $table WHERE tmid =".$tmid;
                        $rs = $base->dbQuery($sql);
                        $date = date('Y-m-d',strtotime($this->get_var('tanggal')));
                        // SYNC TO MOBILE
												$config = $this->set_config_api_upload($base);
												$rsid = $config['rsid_v2'];
												$token = $config['token_v2'];

												$arr_data['rskey'] = $token;
												$arr_data['rsid'] = $rsid;
												$data_db = $base->dbQuery($sql);

												$data['idlibur']	= $tmid;
												$data['start_date']	= $date;
												$data['end_date']	= $date;
												$data['event']	= $this->get_var('event');
												$data['delete']	= 1;
												$arr[] = $data;
												$arr_data['data'] = $arr;

												$json_data = json_encode($arr_data);
												$this->myprint_r($json_data);
												$item_act = $this->Q['mode'] == 'hapus';
												$result_push = $this->sub_PushApi($base, '/push/hospital_save_libur', $item_act, $json_data);


												$value = json_decode($result_push, true);

                        die('<script>window.location.replace("?mod=add_tanggal_merah&'.MYSID.'")</script>');
                }

                if($this->P['simpan'] == 'Simpan')
                {

                        $recs['create_id'] = $this->S['userdata']->pid;
                        $recs['modify_id'] = $this->S['userdata']->pid;
                        $sql = "SELECT * FROM $table WHERE 1 = 2";
                        $rs = $base->dbQuery($sql);
                        $sql = $base->db->getInsertSQL($rs, $recs);
                        $date = date('Y-m-d',strtotime($this->get_var('tanggal')));
												// SYNC TO MOBILE
												$config = $this->set_config_api_upload($base);
												$rsid = $config['rsid_v2'];
												$token = $config['token_v2'];

												$arr_data['rskey'] = $token;
												$arr_data['rsid'] = $rsid;

												$data_db = $base->dbgetone($sql. 'RETURNING tmid');

												$data['idlibur']	= $data_db;
												$data['start_date']	= $date;
												$data['end_date']	= $date;
												$data['event']	= $this->get_var('event');
												$arr[] = $data;
												$arr_data['data'] = $arr;

												$json_data = json_encode($arr_data);
												$this->myprint_r($json_data);
												$item_act = $this->P['simpan'] == 'Simpan';
												$result_push = $this->sub_PushApi($base, '/push/hospital_save_libur', $item_act, $json_data);


												$value = json_decode($result_push, true);
											
												// SYNC TO MOBILE
                }
                else if($this->P['simpan'] == 'Revisi')
                {
                        $recs['modify_time'] = 'now()';
                        $recs['modify_id'] = $this->S['userdata']->pid;
                        $sql = "SELECT * FROM $table WHERE tmid = ".$this->P['tmid'];
                        $rs = $base->dbQuery($sql);
                        $sql = $base->db->GetUpdateSQL($rs, $recs);
                        $rs = $base->dbQuery($sql);
                        $date = date('Y-m-d',strtotime($this->get_var('tanggal')));
                         $tmid = $this->get_var('tmid');
                        // SYNC TO MOBILE
												$config = $this->set_config_api_upload($base);
												$rsid = $config['rsid_v2'];
												$token = $config['token_v2'];

												$arr_data['rskey'] = $token;
												$arr_data['rsid'] = $rsid;
												$data_db = $base->dbQuery($sql);

												$data['idlibur']	= $tmid;
												$data['start_date']	= $date;
												$data['end_date']	= $date;
												$data['event']	= $this->get_var('event');
												$arr[] = $data;
												$arr_data['data'] = $arr;

												$json_data = json_encode($arr_data);
												$this->myprint_r($json_data);
												$item_act = $this->P['simpan'] == 'Revisi';
												$result_push = $this->sub_PushApi($base, '/push/hospital_save_libur', $item_act, $json_data);


												$value = json_decode($result_push, true);
												
												// SYNC TO MOBILE


                }
                //die($this->P['simpan']);
                die('<script>window.opener.location.reload();window.close()</script>');
        }

		function normalizePhone($phone) {
			// Hilangkan spasi, strip, titik, dsb.
			$phone = preg_replace('/[^0-9\+]/', '', $phone);

			// Jika ada prefix +62
			if (substr($phone, 0, 3) === '+62') {
				$phone = '62' . substr($phone, 3);
			}
			// Jika mulai dengan 0
			elseif (substr($phone, 0, 1) === '0') {
				$phone = '62' . substr($phone, 1);
			}
			// Jika sudah mulai dengan 62 (biarkan saja)
			elseif (substr($phone, 0, 2) === '62') {
				$phone = $phone;
			}
			// Jika tidak sesuai format apapun → fallback (opsional)
			else {
				$phone = '62' . $phone;
			}

			return $phone;
		}


		function sub_send_api_reminder_perjanjian($base){

			//$base->db->debug = false;
			session_start();
			header('Content-Type: application/json');

			// =========================
			// Query Data
			// =========================
			$sql = "
				SELECT 
					pj.kode_booking,
					pj.kode_booking_jkn,
					pj.nama AS nama_pasien,
					CASE WHEN pj.pid = 0 THEN pj.mobile_nr ELSE p.mobile_nr1 END AS phone,	
					pj.tgl_janji,
					d.name_formal AS poli,
					dds.name_real AS dokter,
					(CASE 
						WHEN pj.ifirm_id != 0 
						THEN firm.ifirm_name 
						ELSE 'UMUM' 
					END) AS penjamin
				FROM perjanjian pj
				JOIN person p ON p.pid=pj.pid
				JOIN doctor_schedule ds ON ds.dsid=pj.dsid
				JOIN department d ON d.did=ds.did
				JOIN person dds ON dds.pid=ds.pid
				LEFT JOIN insurance_firm firm 
					ON firm.ifirm_id=pj.ifirm_id
				WHERE pj.tgl_janji::date IN
				(
					CURRENT_DATE+INTERVAL '1 day'
				)
				AND p.mobile_nr1 IS NOT NULL
				AND pj.kode_booking_jkn IS NULL AND COALESCE(pj.ifirm_id, 0) != 1000	
			";

			$rs = $base->dbQuery($sql);

			if(!$rs || $rs->EOF){
				die(json_encode([
					'status'=>'success',
					'message'=>'Tidak ada data'
				]));
			}

			// =========================
			// Config API
			// =========================
			$access_key = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'access_key_vendor' ");
			$api_url = "https://sentramedika-api.diginect.id/teramedik/reminder-pasien";
			$api_key = $access_key;
			$rsid    = "216";

			$results=[];

			while(!$rs->EOF){

				$kode_booking = $rs->fields['kode_booking_jkn']
					? $rs->fields['kode_booking_jkn']
					: $rs->fields['kode_booking'];

				// Format tanggal Indo
				$tgl = strtotime($rs->fields['tgl_janji']);
				$tanggal_konsultasi = date('d-m-Y',$tgl);
				$waktu_konsultasi   = date('H:i',$tgl).' WIB';

				// =========================
				// Payload
				// =========================
				$payload = [
					"to" => $this->normalizePhone($rs->fields['phone']),
					"nama_pasien" => $rs->fields['nama_pasien'],
					"rumah_sakit" => "RS Sentra Medika Cibinong",
					"poliklinik" => $rs->fields['poli'],
					"nama_dokter" => $rs->fields['dokter'],
					"tanggal_konsultasi" => $tanggal_konsultasi,
					"waktu_konsultasi" => $waktu_konsultasi,
					"jenis_pembayaran" => $rs->fields['penjamin'],
					"kode_booking" => $kode_booking,
					"rsid" => $rsid
				];

				// =========================
				// INSERT LOG AWAL
				// =========================
				$sql_log="
					INSERT INTO booking_log
					(
						rsid,
						booking_code,
						request_payload,
						reminder_status,
						created_at
					)
					VALUES
					(
						'$rsid',
						'$kode_booking',
						'".pg_escape_string(json_encode($payload))."'::jsonb,
						'proses',
						NOW()
					)
				";

				$base->dbQuery($sql_log);

				// =========================
				// CURL SEND
				// =========================
				$ch = curl_init();

                                curl_setopt_array($ch,[
                                        CURLOPT_URL=>$api_url,
                                        CURLOPT_POST=>true,
                                        CURLOPT_RETURNTRANSFER=>true,
                                        CURLOPT_HTTPHEADER=>[
                                                "Content-Type: application/json",
                                                "x-access-key: $api_key"
                                        ],
                                        CURLOPT_POSTFIELDS=>json_encode($payload)
                                ]);

                                $resp = curl_exec($ch);
                                $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                                $curl_error = curl_error($ch);
                                curl_close($ch);

                                $status = ($http==200)?'sukses':'gagal';

                                // =========================
                                // UPDATE RESPONSE LOG
                                // =========================

                                //var_dump($http, $resp); exit;

                                $status = ($http==200)?'sukses':'gagal';

                                if ($resp === false || empty($resp)) {
                                        $safe_resp = json_encode([
                                                "error" => $curl_error ?: "Empty response",
                                                "http_code" => $http
                                        ]);
                                } else {
                                        $decoded = json_decode($resp, true);
                                        if (json_last_error() === JSON_ERROR_NONE) {
                                                $safe_resp = $resp; // sudah valid json
                                        } else {
                                                $safe_resp = json_encode([
                                                        "raw_response" => $resp,
                                                        "note" => "invalid json from API"
                                                ]);
                                        }
                                }

                                $sql_up="UPDATE booking_log
                                        SET
                                        response_data='".pg_escape_string($safe_resp)."'::jsonb,
                                        reminder_status='$status',
                                        updated_at=NOW()
                                        WHERE booking_code='$kode_booking'";

                                $base->dbQuery($sql_up);

                                $results[]=[
                                        'booking_code'=>$kode_booking,
                                        'status'=>$status
                                ];

                                $rs->MoveNext();
                        }	

			echo json_encode([
				'status'=>'done',
				'mode'=>$mode,
				'results'=>$results
			]);
			exit;
		}

		function sub_rencana_kontrol_non_jkn_add($base) /*{{{*/
		{
			// if ($this->S['userdata']->pid == 1) $base->db->debug = true;

			$regpid = intval($this->get_var('regpid'));
			if (!$regpid) die("<script>alert('Parameter regpid tidak valid.');window.close();</script>");

			$data_reg = $base->dbQuery("
				SELECT a.doctor_id, a.ifirm_id, a.reg_date, a.pid, a.is_inpatient,
					b.name_real AS doctor_name,
					format_rm(a.pid) AS no_rm,
					c.name_real AS nama_pasien,
					d.did, d.name_formal AS dept_name
				FROM regpatient a
				LEFT JOIN person b ON a.doctor_id = b.pid
				LEFT JOIN person c ON a.pid = c.pid
				LEFT JOIN department d ON a.current_dept_nr = d.did
				WHERE a.regpid = $regpid
			");

			if ($data_reg->EOF) die("<script>alert('Data registrasi tidak ditemukan.');window.close();</script>");

			$doctor_id   = $data_reg->fields['doctor_id'];
			$ifirm_id    = $data_reg->fields['ifirm_id'];
			$reg_date    = $data_reg->fields['reg_date'];
			$pid         = $data_reg->fields['pid'];
			$doctor_name = $data_reg->fields['doctor_name'];
			$no_rm       = $data_reg->fields['no_rm'];
			$nama_pasien = $data_reg->fields['nama_pasien'];
			$did         = $data_reg->fields['did'];
			$dept_name   = $data_reg->fields['dept_name'];
			$is_inpatient = ($data_reg->fields['is_inpatient'] === 't');

			$min_days = intval($base->dbGetOne("SELECT COALESCE(data,'5') FROM configs_rs WHERE confname = 'rk_non_jkn_min_days'"));
			if ($min_days < 1) $min_days = 5;

			$tgl_min     = date('Y-m-d', strtotime("+{$min_days} days", strtotime($reg_date)));
			$tgl_min_fmt = date('d-m-Y', strtotime($tgl_min));

			// -- QUERY DIPERBAIKI --
			// weekday: 1=Senin s/d 7=Minggu → cocok dengan EXTRACT(ISODOW FROM date)
			// maks_pasien_perjanjian = 0 artinya unlimited (tidak ada batasan)
			// jam dibangun dari start_hour + start_minute

			if ($is_inpatient) {
				// Pasien rawat inap: departemen dipilih dari master data (yang punya jadwal VIP)
				$dept_rs = $base->dbQuery("
					SELECT DISTINCT d.did, d.name_formal
					FROM department d
					JOIN doctor_schedule ds ON ds.did = d.did
					WHERE ds.is_vip IS TRUE
					ORDER BY d.name_formal
				");
				$dept_options = '<option value=""> -- Pilih Poli / Departemen --</option>';
				while (!$dept_rs->EOF) {
					$dept_options .= '<option value="' . $dept_rs->fields['did'] . '">' . htmlspecialchars($dept_rs->fields['name_formal']) . '</option>';
					$dept_rs->MoveNext();
				}
				$doctor_options  = '<option value=""> -- Pilih Dokter (pilih dept dulu) --</option>';
				$vonchange_dept  = 'loadDoctorsByDept();';
				$vis_inpatient_js = 'true';
				$dsid            = '';
				$slot_info       = '<span style="color:#888;">Silakan pilih Poli / Departemen dan Dokter terlebih dahulu.</span>';
				$dis_submit      = 'none';
			} else {
				// Pasien rawat jalan: departemen dan dokter sudah fix dari registrasi
				$dept_options = '<option value=""> -- Pilih Poli / Departemen --</option>';
				$dept_options .= '<option value="' . $did . '" selected>' . htmlspecialchars($dept_name) . '</option>';
				$doctor_options = '<option value=""> -- Pilih Dokter --</option>';
				$doctor_options .= '<option value="' . $doctor_id . '" selected>' . htmlspecialchars($doctor_name) . '</option>';
				$vonchange_dept  = 'cekSlotNonJkn();';
				$vis_inpatient_js = 'false';

				// Cari jadwal awal untuk tanggal minimum
				$jadwal = $base->dbQuery("
					SELECT a.dsid,
						LPAD(a.start_hour::text, 2, '0') || ':' || LPAD(a.start_minute::text, 2, '0') AS jam_mulai,
						COALESCE(a.maks_pasien_perjanjian, 0) AS slot_max,
						COUNT(b.peid) AS terpakai
					FROM doctor_schedule a
					LEFT JOIN perjanjian b
						ON b.dsid = a.dsid
						AND DATE(b.tgl_janji) = '{$tgl_min}'
					WHERE a.pid       = {$doctor_id}
					AND a.did       = {$did}
					--AND a.is_active IS TRUE
					AND a.is_vip IS TRUE
					AND EXTRACT(ISODOW FROM '{$tgl_min}'::date) = a.weekday
					GROUP BY a.dsid, a.start_hour, a.start_minute, a.maks_pasien_perjanjian
					HAVING
						COALESCE(a.maks_pasien_perjanjian, 0) = 0
						OR (COALESCE(a.maks_pasien_perjanjian, 0) - COUNT(b.peid)) > 0
					ORDER BY a.start_hour ASC, a.start_minute ASC
					LIMIT 1
				");

				$dsid      = '';
				$jam_mulai = '';
				$slot_info = '';
				if (!$jadwal->EOF) {
					$dsid      = $jadwal->fields['dsid'];
					$jam_mulai = $jadwal->fields['jam_mulai'];
					$slot_max  = intval($jadwal->fields['slot_max']);
					$terpakai  = intval($jadwal->fields['terpakai']);
					$sisa      = $slot_max == 0 ? 'Unlimited' : ($slot_max - $terpakai);
					$slot_info = "Jam {$jam_mulai} | Sisa slot: {$sisa}";
				}
				$dis_submit = $dsid ? '' : 'none';
				$slot_info  = $dsid ? $slot_info : '<span style="color:red;">Tidak ada jadwal tersedia di tanggal ini. Silakan pilih tanggal lain.</span>';
			}

			$list_perjanjian = $base->dbQuery("
				SELECT 
					p.peid,
					DATE(p.tgl_janji) AS tgl,
					TO_CHAR(p.tgl_janji, 'DD-MM-YYYY') AS tgl_fmt,
					LPAD(ds.start_hour::text,2,'0') || ':' || LPAD(ds.start_minute::text,2,'0') AS jam,
					dp.name_formal AS dept_name,
					dr.name_real AS doctor_name,
					p.kode_booking
				FROM perjanjian p
				LEFT JOIN doctor_schedule ds ON p.dsid = ds.dsid
				LEFT JOIN department dp ON p.did = dp.did
				LEFT JOIN person dr ON p.doctor_id = dr.pid
				WHERE p.pid = {$pid}
				AND DATE(p.tgl_janji) >= CURRENT_DATE
				ORDER BY p.tgl_janji ASC
			");

			$html_list_perjanjian = '';
			if (!$list_perjanjian->EOF) {
				$html_list_perjanjian .= '<table width="100%" class="typ1 strp" style="font-size:12px;">
					<thead>
					<tr style="background:#3276B1; color:#fff;">
						<th>Tanggal</th><th>Jam</th><th>Poli</th><th>Dokter</th><th>Kode Booking</th>
					</tr>
					</thead><tbody>';
				while (!$list_perjanjian->EOF) {
					$html_list_perjanjian .= '<tr>
						<td>' . $list_perjanjian->fields['tgl_fmt'] . '</td>
						<td>' . $list_perjanjian->fields['jam'] . '</td>
						<td>' . htmlspecialchars($list_perjanjian->fields['dept_name']) . '</td>
						<td>' . htmlspecialchars($list_perjanjian->fields['doctor_name']) . '</td>
						<td><b>' . htmlspecialchars($list_perjanjian->fields['kode_booking']) . '</b></td>
					</tr>';
					$list_perjanjian->MoveNext();
				}
				$html_list_perjanjian .= '</tbody></table>';
			} else {
				$html_list_perjanjian = '<i style="color:#888;">Tidak ada perjanjian aktif.</i>';
			}


			$tpl = $base->_get_tpl("rencana_kontrol_non_jkn_add.html");
			$tpl->assign(array(
				'REGPID'           => $regpid,
				'VPID'             => $pid,
				'VNORM'            => $no_rm,
				'VNAMA'            => $nama_pasien,
				'VDOCTOR_ID'       => $doctor_id,
				'VDOCTOR_NAME'     => $doctor_name,
				'VDID'             => $did,
				'VDEPT_NAME'       => $dept_name,
				'VIFIRM_ID'        => $ifirm_id,
				'VTGL_KONTROL'     => $tgl_min_fmt,
				'VTGL_MIN'         => $tgl_min_fmt,
				'VMIN_DAYS'        => $min_days,
				'VDSID'            => $dsid,
				'VSLOT_INFO'       => $slot_info,
				'VDIS_SUBMIT'      => $dis_submit,
				'VDSID_SELECTED'   => '',
				'VDEPT_OPTIONS'    => $dept_options,
				'VDOCTOR_OPTIONS'  => $doctor_options,
				'VONCHANGE_DEPT'   => $vonchange_dept,
				'VIS_INPATIENT_JS' => $vis_inpatient_js,
				'VLIST_PERJANJIAN' => $html_list_perjanjian,
				'SID'              => MYSID,
			));

			$this->tpl =& $tpl;
		} /*}}}*/

		function sub_rencana_kontrol_non_jkn_cek_slot($base) /*{{{*/
        {
            $doctor_id   = intval($this->get_var('doctor_id'));
            $did         = intval($this->get_var('did'));
            $tgl_kontrol = $this->get_var('tgl_kontrol', '', 'txt');
            $regpid      = intval($this->get_var('regpid'));
			$pid         = intval($this->get_var('pid'));

            $arr     = explode('-', $tgl_kontrol);
            $tgl_ymd = $arr[2] . '-' . $arr[1] . '-' . $arr[0];
			$tgl_dmy = $arr[0] . '-' . $arr[1] . '-' . $arr[2];

            $reg_date = $base->dbGetOne("SELECT reg_date FROM regpatient WHERE regpid = $regpid");
            $min_days = intval($base->dbGetOne("SELECT COALESCE(data,'5') FROM configs_rs WHERE confname = 'rk_non_jkn_min_days'"));
            if ($min_days < 1) $min_days = 5;
            $tgl_min = date('Y-m-d', strtotime("+{$min_days} days", strtotime($reg_date)));

			$today = date('Y-m-d');
			if ($tgl_ymd == $today) {
				echo json_encode(array(
					'options_html' => '<option value=""> -- Jadwal Tidak Tersedia --</option>',
					'slot_info'    => '<span style="color:red;">Perjanjian tidak dapat dibuat untuk hari ini. Minimal H+' . $min_days . ' dari tanggal registrasi.</span>',
					'ok'           => false,
				));
				die();
			}

            if ($tgl_ymd < $tgl_min) {
                echo json_encode(array(
                    'options_html' => '<option value=""> -- Jadwal Tidak Tersedia --</option>',
                    'slot_info'    => 'Tanggal tidak boleh kurang dari ' . date('d-m-Y', strtotime($tgl_min)),
                    'ok'           => false,
                ));
                die();
            }

			if ($pid) {
				$cek_duplikat = $base->dbGetOne("
					SELECT COUNT(peid) FROM perjanjian
					WHERE pid = $pid
					AND DATE(tgl_janji) = '$tgl_ymd'
				");
				if (intval($cek_duplikat) > 0) {
					echo json_encode(array(
						'options_html' => '<option value=""> -- Jadwal Tidak Tersedia --</option>',
						'slot_info'    => '<span style="color:red;"><b>Perhatian:</b> Pasien ini sudah memiliki perjanjian pada tanggal <b>' . $tgl_dmy . '</b>. Silakan cek daftar perjanjian di bawah.</span>',
						'ok'           => false,
					));
					die();
				}
			}

			$ada_jadwal = $base->dbGetOne("
				SELECT COUNT(dsid) FROM doctor_schedule
				WHERE pid = {$doctor_id}
				AND did = {$did}
				--AND is_active IS TRUE
				AND is_vip IS TRUE
				AND EXTRACT(ISODOW FROM '{$tgl_ymd}'::date) = (CASE WHEN weekday = 0 THEN 7 ELSE weekday END)
			");

			if (intval($ada_jadwal) == 0) {
				// Jadwal memang tidak ada sama sekali
				echo json_encode(array(
					'options_html' => '<option value=""> -- Jadwal Tidak Tersedia --</option>',
					'slot_info'    => '<span style="color:red;">Jadwal Ekskutif Tidak Tersedia Pada Tanggal ' . $tgl_dmy . '.</span>',
					'ok'           => false,
				));
				die();
			}

            // AMBIL DATA WAKTU DAN HITUNG TERPAKAI KHUSUS PERJANJIAN
            $jadwal = $base->dbQuery("
                SELECT a.dsid,
                    a.start_hour, a.start_minute, a.end_hour, a.end_minute,
                    LPAD(a.start_hour::text, 2, '0') || ':' || LPAD(a.start_minute::text, 2, '0') AS jam_mulai,
                    LPAD(a.end_hour::text, 2, '0') || ':' || LPAD(a.end_minute::text, 2, '0') AS jam_selesai,
                    COALESCE(a.spare_time, 15) AS spare_time,
                    (SELECT COUNT(peid) FROM perjanjian WHERE dsid = a.dsid AND DATE(tgl_janji) = '{$tgl_ymd}') AS terpakai_perjanjian
                FROM doctor_schedule a
                WHERE a.pid = {$doctor_id}
                AND a.did = {$did}
                --AND a.is_active IS TRUE
				AND a.is_vip IS TRUE
                AND EXTRACT(ISODOW FROM '{$tgl_ymd}'::date) = (CASE WHEN a.weekday = 0 THEN 7 ELSE a.weekday END)
                ORDER BY a.start_hour ASC, a.start_minute ASC
            ");

            $options_html = '<option value=""> -- Pilih Jadwal --</option>';
            $jadwal_tersedia = false;

			$jadwal_tersedia = false;
            
            $is_first_available = true;

            while (!$jadwal->EOF) {
                $dsid        = $jadwal->fields['dsid'];
                $jam_mulai   = $jadwal->fields['jam_mulai'];
                $jam_selesai = $jadwal->fields['jam_selesai'];
                
                // Variabel kalkulasi durasi
                $start_hour   = intval($jadwal->fields['start_hour']);
                $start_minute = intval($jadwal->fields['start_minute']);
                $end_hour     = intval($jadwal->fields['end_hour']);
                $end_minute   = intval($jadwal->fields['end_minute']);
                $spare_time   = intval($jadwal->fields['spare_time']);
                if ($spare_time <= 0) $spare_time = 15; // Keamanan division by zero

                // Hitung total menit
                $start_mins = ($start_hour * 60) + $start_minute;
                $end_mins   = ($end_hour * 60) + $end_minute;
                
                // Antisipasi jadwal lewat tengah malam
                if ($end_mins < $start_mins) {
                    $end_mins += (24 * 60); 
                }

                $durasi_menit = $end_mins - $start_mins;
                $total_slot   = floor($durasi_menit / $spare_time);
                
                // Rasio 4:1
                $kuota_perjanjian = floor($total_slot * 0.8);
                
                // Hitung Sisa untuk Perjanjian
                $terpakai = intval($jadwal->fields['terpakai_perjanjian']);
                $sisa     = $kuota_perjanjian - $terpakai;
                
                if ($sisa > 0) {
                    $teks_jadwal = "Jam {$jam_mulai} - {$jam_selesai} (Sisa Kuota: {$sisa})";
                    
                    // Otomatis terpilih untuk jadwal paling awal, jika penuh, maka ambil jadwal selanjutnya
                    if ($is_first_available) {
                        $options_html .= "<option value='{$dsid}' selected='selected'>{$teks_jadwal}</option>";
                        $is_first_available = false; 
                    } else {
                        $options_html .= "<option value='{$dsid}'>{$teks_jadwal}</option>";
                    }
                    
                    $jadwal_tersedia = true;
                }
                
                $jadwal->MoveNext();
            }

            if ($jadwal_tersedia) {
                echo json_encode(array(
                    'options_html' => $options_html,
                    'slot_info'    => '<span style="color:green;">Jadwal tersedia, silakan pilih jadwal.</span>',
                    'ok'           => true,
                ));
                die();
            }  else {
				echo json_encode(array(
					'options_html' => '<option value=""> -- Slot Penuh --</option>',
					'slot_info'    => '<span style="color:red;">Jadwal Ekskutif ada pada tanggal ' . $tgl_dmy . ', namun <b>semua slot sudah penuh</b>. Silakan pilih tanggal lain.</span>',
					'ok'           => false,
				));
			}
        } /*}}}*/

		function sub_rencana_kontrol_non_jkn_get_doctors($base) /*{{{*/
		{
			$did = intval($this->get_var('did'));
			if (!$did) {
				echo json_encode(array('options_html' => '<option value=""> -- Departemen tidak valid --</option>'));
				die();
			}

			$rs = $base->dbQuery("
				SELECT DISTINCT p.pid, p.name_real
				FROM person p
				JOIN doctor_schedule ds ON ds.pid = p.pid
				WHERE ds.did = $did
				--AND ds.is_active IS TRUE
				AND ds.is_vip IS TRUE
				ORDER BY p.name_real
			");

			$count = 0;
			$options = '<option value=""> -- Pilih Dokter --</option>';
			while (!$rs->EOF) {
				$options .= '<option value="' . $rs->fields['pid'] . '">' . htmlspecialchars($rs->fields['name_real']) . '</option>';
				$rs->MoveNext();
				$count++;
			}

			if ($count === 0) {
				$options = '<option value=""> -- Tidak ada dokter tersedia --</option>';
			}

			echo json_encode(array('options_html' => $options));
			die();
		} /*}}}*/

		function sub_rencana_kontrol_non_jkn_act($base) /*{{{*/
		{
			//if ($this->S['userdata']->pid == 1) $base->db->debug = true;

			$regpid      = intval($this->get_var('regpid'));
			$pid         = intval($this->get_var('pid'));
			$doctor_id   = intval($this->get_var('doctor_id'));
			$did         = intval($this->get_var('did'));
			$ifirm_id    = $this->get_var('ifirm_id', '', 'txt');
			$tgl_kontrol = $this->get_var('tgl_kontrol', '', 'txt'); // d-m-Y
			$dsid        = intval($this->get_var('dsid'));

			if (!$regpid || !$pid || !$doctor_id || !$dsid) {
				die("<script>alert('Parameter tidak lengkap.');window.close();</script>");
			}

			// Konversi d-m-Y ke Y-m-d
			$arr     = explode('-', $tgl_kontrol);
			$tgl_ymd = $arr[2] . '-' . $arr[1] . '-' . $arr[0];

			// Validasi tanggal minimum
			$reg_date = $base->dbGetOne("SELECT reg_date FROM regpatient WHERE regpid = $regpid");
			$min_days = intval($base->dbGetOne("SELECT COALESCE(data,'5') FROM configs_rs WHERE confname = 'rk_non_jkn_min_days'"));
			if ($min_days < 1) $min_days = 5;
			$tgl_min = date('Y-m-d', strtotime("+{$min_days} days", strtotime($reg_date)));

			if ($tgl_ymd < $tgl_min) {
				die("<script>alert('Tanggal kontrol minimal " . date('d-m-Y', strtotime($tgl_min)) . "');history.back();</script>");
			}

			$today = date('Y-m-d');
			if ($tgl_ymd == $today) {
				die("<script>alert('Perjanjian tidak dapat dibuat untuk hari ini. Minimal " . $min_days . " hari dari tanggal registrasi.');history.back();</script>");
			}

			$cek_duplikat = $base->dbGetOne("
				SELECT COUNT(peid) FROM perjanjian
				WHERE pid = $pid
				AND DATE(tgl_janji) = '$tgl_ymd'
			");
			if (intval($cek_duplikat) > 0) {
				die("<script>alert('Pasien sudah memiliki perjanjian pada tanggal $tgl_kontrol. Tidak dapat membuat perjanjian ganda di tanggal yang sama.');history.back();</script>");
			}

			// Cek hari libur (tanggal merah)
			$cek_libur = $base->dbQuery("SELECT tmid, event FROM perjanjian_tanggal_merah WHERE DATE(tanggal) = '$tgl_ymd'");
			if (!$cek_libur->EOF) {
				$nama_libur = $cek_libur->fields['event'];
				die("<script>alert('Tidak dapat membuat perjanjian, tanggal tersebut adalah hari libur ($nama_libur).');history.back();</script>");
			}

			// Cek cuti dokter
			$cek_cuti = $base->dbQuery("SELECT duid FROM doctor_unschedule WHERE pid = $doctor_id AND mulai::date <= '$tgl_ymd' AND akhir::date >= '$tgl_ymd'");
			if (!$cek_cuti->EOF) {
				die("<script>alert('Dokter sedang cuti pada tanggal tersebut. Silakan pilih tanggal lain.');history.back();</script>");
			}

			// -- QUERY DIPERBAIKI: ambil durasi untuk hitung rasio 4:1 --
            $jadwal_row = $base->dbQuery("
                SELECT a.start_hour, a.start_minute, a.end_hour, a.end_minute, 
                       COALESCE(a.spare_time, 15) AS spare_time
                FROM doctor_schedule a
                WHERE a.dsid = $dsid
            ");

            if ($jadwal_row->EOF) {
                die("<script>alert('Jadwal dokter tidak ditemukan.');history.back();</script>");
            }

            $start_hour   = intval($jadwal_row->fields['start_hour']);
            $start_minute = intval($jadwal_row->fields['start_minute']);
            $end_hour     = intval($jadwal_row->fields['end_hour']);
            $end_minute   = intval($jadwal_row->fields['end_minute']);
            $spare_time   = intval($jadwal_row->fields['spare_time']);
            if ($spare_time <= 0) $spare_time = 15;

            // Jam mulai untuk insert
            $jam_mulai = sprintf('%02d:%02d:00', $start_hour, $start_minute);

            // Hitung Kuota Perjanjian 4:1
            $start_mins = ($start_hour * 60) + $start_minute;
            $end_mins   = ($end_hour * 60) + $end_minute;
            if ($end_mins < $start_mins) $end_mins += (24 * 60);

            $durasi_menit = $end_mins - $start_mins;
            $total_slot   = floor($durasi_menit / $spare_time);
            $kuota_perjanjian = floor($total_slot * 0.8); // 4/5 untuk perjanjian

            // Hitung jumlah perjanjian yang sudah dibuat di dsid & tanggal tersebut
            $urutan_terpakai = intval($base->dbGetOne("
                SELECT COUNT(peid) FROM perjanjian 
                WHERE dsid = $dsid AND DATE(tgl_janji) = '$tgl_ymd'
            "));
            $urutan_baru = $urutan_terpakai + 1;

            // Cek jika Perjanjian melebihi rasio
            if ($urutan_baru > $kuota_perjanjian) {
                die("<script>alert('Gagal! Slot perjanjian sudah penuh (Kapasitas: {$kuota_perjanjian}). Sisa kuota hanya diperuntukkan bagi Walk-In.');history.back();</script>");
            }

			$tgl_janji_full = $tgl_ymd . ' ' . $jam_mulai;

			// Generate kode booking
			$kode_booking = date('y')
				. substr(str_shuffle("ABCDEFGHIJKLMNOPQRSTUVWXYZ"), 0, 1)
				. date('m')
				. substr(str_shuffle("ABCDEFGHIJKLMNOPQRSTUVWXYZ"), 0, 4);

			$data_person = $base->dbQuery("SELECT name_real, addr_str1, mobile_nr1, sex FROM person WHERE pid = $pid");

			$data                 = array();
			$data['pid']          = $pid;
			$data['nama']         = $data_person->fields['name_real'];
			$data['alamat']       = $data_person->fields['addr_str1'];
			$data['telp']         = $data_person->fields['mobile_nr1'];
			$data['sex']          = $data_person->fields['sex'];
			$data['doctor_id']    = $doctor_id;
			$data['did']          = $did;
			$data['dsid']         = $dsid;
			$data['tgl_janji']    = $tgl_janji_full;
			$data['urutan']       = $urutan_baru;
			$data['no_urut']      = $urutan_baru;
			$data['ifirm_id']     = $ifirm_id;
			$data['tipe_janji']   = 0; // rawat jalan
			$data['create_id']    = $_SESSION['userdata']->pid;
			$data['asal_booking'] = 'on-site';
			$data['kode_booking'] = $kode_booking;
			$data['notes']        = 'Rencana Kontrol Non JKN dari regpid ' . $regpid;

			$base->db->beginTrans();
			$base->dbQuery("SELECT * FROM global_setup WHERE setup_name = 'registration_sequence' FOR UPDATE");

			$data['peid'] = $base->dbGetOne("SELECT NEXTVAL('perjanjian_peid_seq')");

			$sql  = "SELECT * FROM perjanjian WHERE 1=2";
			$rs   = $base->dbQuery($sql);
			$sqli = $base->db->getInsertSQL($rs, $data);
			$ok   = $base->dbQuery($sqli);

			if ($base->db->debug) {
				$base->db->rollBackTrans();
				die('END DEBUGGING');
			}

			if ($ok) {
				$base->db->commitTrans();
				die("<script>alert('Rencana Kontrol berhasil dibuat untuk tanggal $tgl_kontrol.');window.close();window.opener.location.reload();</script>");
			} else {
				$base->db->rollBackTrans();
				die("<script>alert('Gagal menyimpan perjanjian: " . addslashes($base->db->errormsg()) . "');history.back();</script>");
			}
		} /*}}}*/


	/*
	 * PARAM:
	 * $name = name dari element select nya
	 * $arrayData = array data option
	 * $keyVal = index ke 0: value option | index ke 1: label option nya
	 * 	   = bisa custom kalo key nya string: ['id', 'name'] / ['namena', 'labelna']
	 * $selectedVal = selected value
	 * $addEmpty = add empty option
	 * $defaultText = text untuk opsi kosong
	 * $attrs = atribut tambahan pada element
	 *
	 * kurang lebih sama kaya getmenu2
	 *
	 * */
	function _getMenuFromArray($name, $arrayData, $keyVal, $selectedVal = '', $addEmpty = false, $defaultText = '', $attrs = '') {
                $html = "<select name=\"$name\" $attrs>\n";

                // Tambahkan opsi kosong jika diminta
                if ($addEmpty) {
                    $label = $defaultText ?: '-- Pilih --';
                    $html .= "<option value=\"\">$label</option>\n";
                }

                // Loop isi array
                foreach ($arrayData as $key => $data) {
                    $selected = ($data[$keyVal[0]] == $selectedVal) ? 'selected' : '';
                    $html .= "<option value=\"".$data[$keyVal[0]]."\" $selected>".$data[$keyVal[1]]."</option>\n";
                }

                $html .= "</select>\n";
                return $html;
        }

	function _filterArray(array $array, callable $callback){
		$res = array();
		foreach ($array as $key => $value) {
			if ($callback($value, $key)) {
				array_push($res, $value);
			}
		}
		return $res;
	}
}
