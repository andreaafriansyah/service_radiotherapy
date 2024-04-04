<?php
/**
  * public access for teramedik
  * Rizal
  * last Monday, Wednesday, December 31, 2003
  * Last edited Friday, Feb 20, 2004 
  * TODO :
  * - Masukin PIN di sort berdasarkan karakter 
*/

loadclass('mybarcode');
loadClass('dateparse');
loadClass("calendar_jl");
//loadClass("printpopup");
class frontoffice extends modules
{
  function frontoffice($base,$submenu='')/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("frontoffice: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("frontoffice: no submenu '$submenu' function");
    return $this;

  }/*}}}*/

#Fungsi Untuk Menge-check value integer
function isInt( $val ) /*{{{*/
{
        $isInt = true;
        for ($i=0 ; $i<strlen($val) ; $i++)
        {
                $chr = ord(substr($val, $i, 1));
                if(!($chr >= ord('0') && $chr <= ord('9')))
                {
                        $isInt = false;
                        break;
                }
        }
        return $isInt;
}/*}}}*/

function sub_public_header($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("public_header.html");
    

    $this->tpl = $tpl;
  }/*}}}*/

function sub_public_form($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("public_form.html");
	$msg = $base->getlang('Masukan Nomor Medical Record');
	$msgw = $this->Q['msgw'];
	$tpl->assign('TITLE',$msg);
	$tpl->assign('WARNING',$msgw);
	$tpl->assign(array(
          'NOMOR_MEDICAL_RECORD'=> $base->getLang('Nomor Medical Record'),
		  'NOMOR_PIN' => $base->getLang('Nomor PIN')
		  ));
    $this->tpl = $tpl;
	$_SESSION['pubdata'] = '';
	$_SESSION['language'] = '';
	unset($_SESSION['pubdata']);
	unset($_SESSION['language']);
	unset($_SESSION['dsid']);
	session_destroy();
  }/*}}}*/

  function sub_public_form_check($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("public_form.html");
	$msg = $base->getlang('Masukan Nomor Medical Record');
	$tpl->assign('TITLE',$msg);
	$tpl->assign('WARNING',$base->getLang('Pasien sedang menjalani perawatan .. !'));
	$tpl->assign(array(
          'NOMOR_MEDICAL_RECORD'=> $base->getLang('Nomor Medical Record'),
	  'NOMOR_PIN' => $base->getLang('Nomor PIN')
	 ));

    $this->tpl = $tpl;
  }/*}}}*/

  function sub_public_form_check_login($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("public_form.html");
	$msg = $base->getlang('Masukan Nomor Medical Record');
	$tpl->assign('TITLE',$msg);
	$tpl->assign('WARNING',$base->getLang('Login gagal !'));
	$tpl->assign(array(
          'NOMOR_MEDICAL_RECORD'=> $base->getLang('Nomor Medical Record'),
		  'NOMOR_PIN' => $base->getLang('Nomor PIN')
		  ));

    $this->tpl = $tpl;
  }/*}}}*/

function sub_public_footer($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("public_footer.html");
    $this->info_rs($base, $tpl);

    $this->tpl = $tpl;
  }/*}}}*/

function sub_public_data($base)/*{{{*/
  {
	$d = new dateparse;
	$upid = @intval($this->Q['pid']);
    if (!$upid) $upid = $this->Q['pid'];

    $tpl = $base->_get_tpl("public_data.html");
	$tpl->defineDynamicBlock('row');
	$pid = $this->Q['pid'];
	$sql = "SELECT * FROM person WHERE pid='$pid'";
	$rs = $base->dbquery($sql);
	$tpl->assign(array(
           'DATA' =>  $base->getLang('DATA'),
	   'REGPID' => $rs->fields('regpid'),
	   'VPID' => $pid,
	   'NO_MEDICAL_RECORD' =>  $base->getLang('No Medical Record'),
	   'VNO_MEDICAL_RECORD' => $this->get_medical_record_id($rs->fields('pid')),
	   'NAME' =>  $base->getLang('Nama'),
	   'VNAME' => $rs->fields('name_real')." ".$rs->fields['name_marga'],
	   'NAME_FAMILY' =>  $base->getLang('Nama Keluarga'),
	   'VNAME_FAMILY' => $rs->fields('name_family'),
	   'NO_KTP' =>  $base->getLang('No KTP'),
	   'VNO_KTP' => $rs->fields('nat_id_nr'),
	   'TTL' =>  $base->getLang('Tempat, Tanggal Lahir'),
	   'DATE_BIRTH' => $d->dbtstamp2string($rs->fields('date_birth')),
	   'PLACE_BIRTH' => $rs->fields('birth_place'),
	   'SEX' =>  $base->getLang('Jenis Kelamin'),
	   'VSEX' => $rs->fields('sex'),
	   'NATION' =>  $base->getLang('Kebangsaan'),
	   'VNATION' => $rs->fields('citizenship'),
	   'RELIGION' =>  $base->getLang('Agama'),
	   'VRELIGION' => $rs->fields('religion'),
	   'EDUCATION' =>  $base->getLang('Pendidikan'),
	   'VEDUCATION' => $rs->fields('last_education'),
	   'JOB' =>  $base->getLang('Pekerjaan'),
	   'VJOB' => $rs->fields('job'),
	   'ADDRESS' =>  $base->getLang('Alamat'),
	   'VADDRESS' => $rs->fields('addr_str'),
	   'VCITY' => $rs->fields('addr_city'),
	   'VZIP' => $rs->fields('addr_zip'),
		 'ADDRESS' =>  $base->getLang('Alamat'),
		 'KELURAHAN' =>  $base->getLang('Kelurahan'),
		 'KECAMATAN' =>  $base->getLang('Kecamatan'),
		 'VKOTA' => $rs->fields('kabupaten'),
		 'VKELURAHAN' => $rs->fields('kelurahan'),
		 'VKECAMATAN' => $rs->fields('kecamatan'),
		 'VPROVINSI' => $rs->fields('addr_province'),
	   'SERVICE' =>  $base->getLang('Layanan'),
	   'RAWAT_INAP' =>  $base->getLang('Rawat Inap'),
	    ));
	if ($rs->fields['sex']=='f') {
		$tpl->assign('VSEX','<img src="../images/female.gif" width="25" height="15"> Wanita');
	} elseif ($rs->fields['sex']=='m') {
		$tpl->assign('VSEX','<img src="../images/male.gif" width="25" height="15"> Pria');
						}
		
	$sql2 = "SELECT * FROM poly_list order by name_short";
    $rs2 = $base->dbquery($sql2);

	if ($rs2->EOF)
    {
      $tpl->assign('row','');
    }
    while (!$rs2->EOF)
    {
      $tpl->AssignDynamic('row', array(
            'DEPT'    => strtoupper($rs2->fields['name_short']),
			'DID' => $rs2->fields('did')
			));

      $tpl->parseConcatDynamic('row');
      $rs2->moveNext();
    }

	$d = $this->get_var('d',date('j'));
    $m = $this->get_var('m',date('m'));
    $y = $this->get_var('y',date('Y'));
		$t = date("H");
    if ($d && $m && $y) $tstamp = mktime(date('G'),0,0,$m,$d,$y);
    else $tstamp = time();

	$dates = getdate($tstamp);		
		$numday = $dates['wday'];
		$tpl->assign(array(
				'DAY'	    =>	$d,
				'MONTH'	  =>	$m,
				'YEAR'	  =>	$y,
				'TIME'    =>  $t,
				'DID'	    =>	$did,
				//'DID' => $rs2->fields('did'),
				'PID'	    =>	$rs->fields['did'],
				'VNUMDAY'	=>	$numday
				));

    $this->tpl = $tpl;
  }/*}}}*/

function sub_public_form_pin($base,$msg)/*{{{*/
{
	$tpl = $base->_get_tpl("public_form_pin.html");
                $tpl->assign(array(
                'TITLE'         => $base->getLang('Masukan Nomor PIN Anda'),
                'NOMOR_PIN'     => $base->getLang('Nomor PIN'),
                'SUBMIT'        => $base->getLang('SUBMIT'),
                'CANCEL'        => $base->getLang('CANCEL'),
                'PID'           => $this->P['nrm'],
                'WARNING'       => $msg
                ));
                $this->tpl = $tpl;
}/*}}}*/

 function sub_public_login($base)/*{{{*/
  {
    if ($this->P['login'] =='1')
    {
      if ($this->P['nrm'] != '' && $this->isInt($this->P['nrm'])== true)
      {
      	$sql = "SELECT * FROM person WHERE pid='{$this->P['nrm']}'";
	$rs = $base->dbquery($sql);
	if (($rs->fields['pid'] == '') OR ($rs->fields['is_doctor'] == 't') )
	{
		$this->sub_public_form_check_login($base);
	}
	else
	{
		$cek = $this->check_is_admitted($base,$this->P['nrm']);
        	if ($cek != '')
        	{
                	$this->sub_public_form_check($base);
                	return;
        	}
		$this->sub_public_form_pin($base,'');
	}
      }
      else
      {
      		$this->sub_public_form_check_login($base);	
      }
    }
  }/*}}}*/

  function sub_public_logout($base)/*{{{*/
  {
			$_SESSION['pubdata'] = '';
			$_SESSION['language'] = '';
			unset($_SESSION['pubdata']);
			unset($_SESSION['language']);
			unset($_SESSION['dsid']);
			session_destroy();
			die("<meta http-equiv='refresh' content='0; url={$base->kcfg['url']}public/index.php'>");

  }/*}}}*/

	//get user data (array), identik dengan row di db table member
	function get_pubdata($base,$user_id)/*{{{*/
	{
		$sql = "SELECT * FROM {$base->kcfg['table']['person']} WHERE pid='$user_id'";
		$rs = $base->dbquery($sql);
		if (($rs->fields['pid'] == '') AND ($rs->fields['is_doctor'] == 't')) return array();
		else
		{
			return $rs->fields;
		}
	}/*}}}*/

function sub_public_login_pin($base)/*{{{*/
{
	if($this->P['nrm']!='')
	{
		if ($this->_do_login($base) == true)
      		{
                    die("<meta http-equiv='refresh' content='0; url={$base->kcfg['url']}public/index.php?mod=public_data&pid={$this->P['nrm']}&".SID."'>");
      		}
      		else
      		{
		    $message = $base->getLang('Pin Yang Anda Masukin Salah');
                    $this->sub_public_form_pin($base,$message);
      		}

	}
}/*}}}*/

	//private, act dari login page
	function _do_login($base)/*{{{*/
	{
		if ($this->P['pin1'] == '' || $this->P['nrm'] == '')  return false;
		$pin = $this->P['pin1'].$this->P['pin2'].$this->P['pin3'].$this->P['pin4'];
		$sql = "SELECT * FROM person WHERE pid='{$this->P['nrm']}' AND pin_code='$pin'";
		$rs = $base->dbquery($sql);
		if (($rs->fields['pid'] == '') OR ($rs->fields['is_doctor'] == 't') )
		{
			return false;
		}
		else
		{
        $this->pid = $rs->fields['pid'];
        $this->name_real = $rs->fields['name_real'];
        $this->permission = unserialize($rs->fields['permission']);
	$_SESSION['pid'] = $rs->fields['pid'];
        $_SESSION['pubdata'] = $this;
        $_SESSION['language'] = $this->P['language'];
		  return true;
		}
	}/*}}}*/

	function sub_public_service_view($base)/*{{{*/
	{
		$d = new dateparse;
		$kal = new calendar_jl;
    $tpl1 = $base->_get_tpl('public_service_view.html');
		$tpl1->defineDynamicBlock('row');
		$tpl1->defineDynamicBlock('row3');
		$tpl2 =& $tpl1->defineDynamicBlock('row1');
		$tpl3 =& $tpl2->defineDynamicBlock('row2');
		
		$did = @intval($this->get_var('did'));
		$pid = @intval($this->get_var('pid'));
		$vpid = $this->Q['pid'];
		$year=$this->get_var('currYear');
		$month=$this->get_var('currMonth');
		$day=$this->get_var('currDay');
		define('URL_APPEND',"?mod=public_service_view&did=$did&pid=$pid&".SID);
		define('URL_REDIRECT_APPEND',"?mod=public_service_view&did=$did&pid=$pid&".SID);
		
		//untk tanggal
		$tstamp = mktime(date('G'),0,0,$month,$day,$year);
		$dates = getdate($tstamp);
		$numday = @intval($this->get_var('numday'));
		if (!$numday) $numday = $dates['wday'];
				
		$harini= date('l, j M Y',$tstamp);
		$tpl1->assign(array(
					'TUTUP'	=>	$base->getLang('Tutup'),
					'VHARI_VTGL'	=>	$harini,
					'BUTTON'=>"<input name=\"Button\" type=\"button\" class=\"buttons\" value=\"Kembali\" onClick=\"javascript:window.location.replace('?mod=public_data&pid={$this->Q['pid']}');\">",
					'LIHAT'	=>	$base->getLang('Lihat'),
					'KALENDER'	=>	$kal->mkcalendar($year,$month,$day),
					'VNUMDAY'	=>	$numday,
					'YEAR'	=>	$year,
					'MONTH'	=>	$month,
					'DAY'	=>	$day,
					'DID'	=>	$did,
					'PID'	=>	$vpid,
					'SID'	=>	SID
					));
		//info department
		$sql = "SELECT * FROM poly_list WHERE is_sub_dept='t' AND did='{$this->Q['did']}'";
		$rs = $base->dbquery($sql);

		$tpl1->assign(array(
					'NAMA'	=>	$base->getLang('Nama Poliklinik'),
					'VNAMA' => $rs->fields['name_formal'],
					'TELEPON'	=>	$base->getLang('Telepon'),
					'VTELEPON' => $rs->fields['iphone'],
					'JAM'	=>	$base->getLang('Jam Kerja'),
					'VSTART' => $rs->fields['start_hour'],
					'VEND' => $rs->fields['end_hour'],
					'LOKASI'	=>	$base->getLang('Lokasi'),
					'VLOKASI' => $rs->fields['dept_location'],
					'NAMA_DOKTER'	=>	$base->getLang('Nama Dokter'),
					'JAM_PRAKTEK'	=>	$base->getLang('Jam Praktek'),
					'WAITING_LIST'	=>	$base->getLang('Daftar Tunggu'),
					'VDSID'	=>	$dsid,
					'BUTTON2'=>"",
					));
		

		//assign department
		if ($rs->EOF)	$tpl1->assign('row','');
		while (!$rs->EOF)
		{
			if ($did==$rs->fields['did'])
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
		//die($sql);
		$rs = $base->dbquery($sql);
		if ($rs->EOF)
		{
			$tpl1->assign('KOSONG', $base->getLang('Tidak ada Jadwal dokter'));
			$tpl1->assign('row1','');
		}

		while (!$rs->EOF)
		{
			$tpl1->assign('KOSONG', "");
			$tpl1->assignDynamic('row1',array(					
					'VNM_DOKTER'	=>	$rs->fields['name_real'],
					'VPID'	=>	$rs->fields['pid'],
					'VDID'	=>	$rs->fields['did'],
					//'VDSID' => $rs->fields['dsid'],
					));

			$cek = $rs->fields['name_real'];
			if ($cek != '') {
				$tpl1->assign('BUTTON2', "<input name=\"submit\" type=\"submit\" class=\"buttons\" value=\"Daftar\">");
			}

			$i=0;
			$lanjut=FALSE;
			do
			{
				$doc_id=$rs->fields['pid'];
				$dsid[$i]=$rs->fields['dsid'];
				$awal[$i]=$rs->fields['start_hour'];
				$akhir[$i]=$rs->fields['end_hour'];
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
						$dsid_orig=$dsid[$j];
					}					
				}

				if ($isi)
				{
					$tpl2->assignDynamic('row2',array(					
										'VBGCOLOR'	=>	" bgcolor=\"#CC9966\"",
										'DOC_ID'	=>	$doc_id,
										'DSID'	=>	$dsid_orig
									));
				}
				else
				{
					$tpl2->assignDynamic('row2',array(					
										'VBGCOLOR'	=>	'',
										'DOC_ID'	=>	$doc_id,
										'DSID'	=>	$dsid_orig
									));
				}
				$tpl2->parseConcatDynamic('row2');
			}	
			$tpl1->parseConcatDynamic('row1');
			$tpl3->emptyparsedpage();
		}		

		//sql
		$sql = "SELECT b.pid AS id, a.dsid,a.pid,a.did,a.weekday,a.start_hour,a.end_hour,b.name_real ,
					(SELECT count(z.regpid) 
					 FROM regpatient z,doctor_schedule y 
					 WHERE 
						z.doctor_id=y.pid AND y.weekday=a.weekday AND y.pid=a.pid AND
						date_part('dow',z.reg_date)=a.weekday AND z.current_dept_nr=y.did AND y.dsid=a.dsid AND 
						z.is_discharged='f' AND z.is_in_dept='f' AND y.did=a.did AND y.weekday=a.weekday) as waitnum
				FROM 
					doctor_schedule a,person b,department c 
					WHERE (a.weekday={$numday} AND a.pid=b.pid AND a.did=c.did AND c.did='{$did}') ORDER BY a.pid";
		//htmldie($sql);
		$rs = $base->dbquery($sql);

		if ($rs->EOF)
		{
			$tpl1->assign('KOSONG', $base->getLang('Tidak ada data'));
			$tpl1->assign('row3','');
		}

		while (!$rs->EOF)
		{
			$tpl1->assign('KOSONG', "");

			$tpl1->assign(array(
					'VNAMA_DOKTER'	=>	$rs->fields('name_real'),
					'VID_DOKTER'	=>	$rs->fields('id'),
					'VSTART_TIME' => $rs->fields('start_hour'),
					'VEND' => $rs->fields('end_hour')
					));
			
			$tpl1->assignDynamic('row3',array(					
					'VNAMA_DOKTER'	=>	$rs->fields['name_real'],
					'VPID' => $rs->fields['pid'],
					'VSTART' => $rs->fields['start_hour'],
					'VEND' => $rs->fields['end_hour'],
					'DSID' => $rs->fields['dsid'],
					'VWAITING_LIST' => $rs->fields['waitnum'],

					));

			$tpl1->parseConcatDynamic('row3');
			$rs->moveNext();
		}

		
		$this->tpl = $tpl1;
	}/*}}}*/

	function sub_public_service($base)/*{{{*/
	{
		$d = new dateparse;
		$kal = new calendar_jl;
        $tpl1 = $base->_get_tpl('public_service.html');
		$tpl1->defineDynamicBlock('row');
		$tpl1->defineDynamicBlock('row1');
		$tpl2 =& $tpl1->defineDynamicBlock('row1');
		//$tpl3 =& $tpl2->defineDynamicBlock('row2');
		
		$did = @intval($this->get_var('did'));
		$pid = @intval($this->get_var('pid'));
		$vpid = $this->Q['pid'];
		$year=$this->get_var('currYear');
		$month=$this->get_var('currMonth');
		$day=$this->get_var('currDay');
		//$time = $this->get_var('currTime');
		$time = date("H");
		define('URL_APPEND',"?mod=public_service&did=$did&pid=$pid&".SID);
		define('URL_REDIRECT_APPEND',"?mod=public_service&did=$did&pid=$pid&".SID);
		
		//untk tanggal
		$tstamp = mktime(date('G'),0,0,$month,$day,$year);
		$dates = getdate($tstamp);
		$numday = @intval($this->get_var('numday'));
		if (!$numday) $numday = $dates['wday'];
				
		$harini= date('l, j M Y',$tstamp);
		$tpl1->assign(array(
					'TUTUP'	=>	$base->getLang('Tutup'),
					'VHARI_VTGL'	=>	$harini,
					'BUTTON'=>"<input name=\"Button\" type=\"button\" class=\"buttons\" value=\"Kembali\" onClick=\"javascript:window.location.replace('?mod=public_data&pid={$this->Q['pid']}');\">",
					'LIHAT' => "",
					'KALENDER'	=>	$kal->mkcalendar($year,$month,$day),
					'VNUMDAY'	=>	$numday,
					'YEAR'	=>	$year,
					'MONTH'	=>	$month,
					'DAY'	=>	$day,
					'DID'	=>	$did,
					'PID'	=>	$vpid,
					'SID'	=>	SID
					));
		//info department
		$sql = "SELECT * FROM poly_list WHERE is_sub_dept='t' AND did='{$this->Q['did']}'";
		$rs = $base->dbquery($sql);

		$tpl1->assign(array(
					'NAMA'	=>	$base->getLang('Nama Poliklinik'),
					'VNAMA' => $rs->fields['name_formal'],
					'TELEPON'	=>	$base->getLang('Telepon'),
					'VTELEPON' => $rs->fields['iphone'],
					'JAM'	=>	$base->getLang('Jam Kerja'),
					//'VSTART' => $rs->fields['start_hour'],

					//'VEND' => $rs->fields['end_hour'],
					'LOKASI'	=>	$base->getLang('Lokasi'),
					'VLOKASI' => $rs->fields['dept_location'],
					'VWAITING_LIST' => $rs->fields['waitnum'],
					'NAMA_DOKTER'	=>	$base->getLang('Nama Dokter'),
					'JAM_PRAKTEK'	=>	$base->getLang('Jam Praktek'),
					'WAITING_LIST'	=>	$base->getLang('Daftar Tunggu'),
					'VDSID'	=>	$dsid,
					));
		

		//assign department
		if ($rs->EOF)	$tpl1->assign('row','');
		while (!$rs->EOF)
		{
			if ($did==$rs->fields['did'])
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

		//$time_dead = $time - 0.5;		
		//sql
		$sql = "SELECT a.dsid,a.pid,a.did,a.weekday,a.start_hour,a.end_hour,b.pid AS id,b.name_real 
			FROM doctor_schedule a,person b,department c WHERE (a.did={$did} AND a.weekday={$numday} AND ({$time} BETWEEN a.start_hour AND a.end_hour ) AND a.pid=b.pid AND a.did=c.did) ORDER BY a.pid";

// Update By RIO (correct me if iam wrong!)
//		$sql = "SELECT a.dsid,a.pid,a.did,a.weekday,a.start_hour,a.end_hour,b.pid AS id,b.name_real
//                        FROM doctor_schedule a,person b,department c WHERE (a.did={$did} AND a.weekday={$numday} 
//			AND (a.start_hour>={$time} AND a.end_hour<={$time}) AND a.pid=b.pid AND a.did=c.did) ORDER BY a.pid";
	//htmldie($sql);
		$rs = $base->dbquery($sql);


			$start_time = $rs->fields['start_hour'];
		  $end_time = $rs->fields['end_hour'];
		  $dead_time = $end_time - 0.1;
			$tunggu = $rs->fields['waitnum'];
		
		if ($rs->EOF)
		{
			$tpl1->assign(array(
					'BUTTON2'=>"",
					'KOSONG' => $base->getLang('Tidak ada Jadwal dokter'),
					'LIHAT'=>"<input name=\"Button\" type=\"button\" class=\"buttons\" value=\"Lihat Jadwal Dokter\"  onClick=\"javascript:window.location.replace('?mod=public_service_view&did={$this->Q['did']}&pid={$this->Q['pid']}');\">",
					));
			$tpl1->assign('row1','');
			} elseif (($tunggu < 18) AND ($dead_time >= $time) OR ($end_time = $time)) { 
				$tpl1->assign(array(
					'BUTTON2'=>"",     
					'VSTART' => $start_time,
					'VNAMA_DOKTER'	=>	$rs->fields('name_real'),
					'VID_DOKTER'	=>	$rs->fields('id'),
					'VSTART_TIME' => $rs->fields('start_hour'),
					'VEND' => $rs->fields('end_hour'),
					'KOSONG' => $base->getLang('Tidak bisa melakukan pendaftaran karena waktu habis'),
					'LIHAT'=>"<input name=\"Button\" type=\"button\" class=\"buttons\" value=\"Lihat Jadwal Dokter\"  onClick=\"javascript:window.location.replace('?mod=public_service_view&did={$this->Q['did']}&pid={$this->Q['pid']}');\">",
					));
			  //$tpl1->assign('row1','');
		  }  elseif ($tunggu > 18) {
				$tpl1->assign(array(
					'BUTTON2'=>"",
					'KOSONG' => $base->getLang('Tidak bisa melakukan pendaftaran karena jumlah antrian penuh'),
					));
			} //elseif ($time = $start_hour) {

			

		
	  	
				
		while (!$rs->EOF)
		{
		
/*
		//pembatasan dengan jumlah daftar tunggu
		  if ($rs->fields['waitnum'] > 18) {
				$tpl1->assign(array(
					'BUTTON2'=>"",
					'KOSONG' => $base->getLang('Tidak bisa melakukan pendaftaran karena jumlah antrian penuh'),
					));
			  $tpl1->assign('row1','');
		
				
			} 
*/
		  
			$tpl1->assign(array(
					'VNAMA_DOKTER'	=>	$rs->fields('name_real'),
					'VID_DOKTER'	=>	$rs->fields('id'),
					'LIHAT' => '',
					'VSTART_TIME' => $rs->fields('start_hour'),
					'VEND' => $rs->fields('end_hour')
					));
			$tpl1->assign('KOSONG', "");
			$tpl1->assignDynamic('row1',array(					
					'VNM_DOKTER'	=>	$rs->fields['name_real'],
					'VPID'	=>	$rs->fields['pid'],
					'VSTART' => $start_time,
					'VDID'	=>	$rs->fields['did'],
					'BUTTON2'=>"<input name=\"Button\" type=\"button\" class=\"buttons\" value=\"Daftar\">",

					//'VDSID' => $rs->fields['dsid'],
					));

			$cek = $rs->fields['name_real'];
			if ($cek != '') {
				$tpl1->assign('BUTTON2', "<input name=\"submit\" type=\"submit\" class=\"buttons\" value=\"Daftar\">");
			}

			$i=0;
			$lanjut=FALSE;
			do
			{
				$doc_id=$rs->fields['pid'];
				$dsid[$i]=$rs->fields['dsid'];
				$awal[$i]=$rs->fields['start_hour'];
				$akhir[$i]=$rs->fields['end_hour'];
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
						$dsid_orig=$dsid[$j];
					}					
				}
			}	
			$tpl1->parseConcatDynamic('row1');
		}		

		//	}
		
		$this->tpl = $tpl1;
	}/*}}}*/


function sub_public_view_detail($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("public_view_detail.html");
	$did = @intval($this->get_var('did'));
	$pid = @intval($this->get_var('pid'));
	$id = @intval($this->get_var('id'));
	$year=$this->get_var('currYear');
	$month=$this->get_var('currMonth');
	$day=$this->get_var('currDay');
	$start = $this->P['start'];
	$time = date('H');

	$d = $this->get_var('d',date('j'));
    $m = $this->get_var('m',date('m'));
    $y = $this->get_var('y',date('Y'));
    if ($d && $m && $y) $tstamp = mktime(date('G'),0,0,$m,$d,$y);
    else $tstamp = time();

	$tstamp = mktime(date('G'),0,0,$month,$day,$year);
	$dates = getdate($tstamp);
	$numday = @intval($this->get_var('numday'));
	if (!$numday) $numday = $dates['wday'];

	/*
	$sql = "SELECT a.dsid,a.pid,a.did,a.weekday,a.start_hour,a.end_hour,b.name_real ,d.did, d.name_formal, 
		d.dept_location,(SELECT count(z.regpid) FROM regpatient z,doctor_schedule y WHERE 
		z.doctor_id=y.pid AND y.weekday=a.weekday AND y.pid=a.pid AND
		date_part('dow',z.reg_date)=a.weekday AND z.current_dept_nr=y.did AND y.dsid=a.dsid AND 
		z.is_discharged='f' AND z.is_in_dept='f' AND y.did=a.did AND y.weekday=a.weekday) as waitnum
		FROM 
		doctor_schedule a,person b,department c, poly_list d
		WHERE (a.weekday={$numday} AND a.pid=b.pid AND a.did=c.did AND d.did='{$did}' 
		AND b.pid='{$this->P['choice']}' AND c.did='{$did}') ORDER BY a.pid";
*/
$sql = "SELECT a.dsid,a.pid,a.did,a.weekday,a.start_hour,a.end_hour,b.name_real ,d.did, d.name_formal, 
		d.dept_location,(SELECT count(z.regpid) FROM regpatient z,doctor_schedule y WHERE 
		z.doctor_id=y.pid AND y.weekday=a.weekday AND y.pid=a.pid AND
		date_part('dow',z.reg_date)=a.weekday AND z.current_dept_nr=y.did AND y.dsid=a.dsid AND 
		z.is_discharged='f' AND z.is_in_dept='f' AND y.did=a.did AND y.weekday=a.weekday) as waitnum,
    e.stdrate, f.amount
		FROM 
		doctor_schedule a,person b,department c, poly_list d, emp e, tarif_statis f
		WHERE (a.weekday={$numday} AND a.pid=b.pid AND a.did=c.did AND d.did='{$did}' 
		AND b.pid='{$id}' AND c.did='{$did}') AND f.tstype=1 AND e.pid='{$id}' AND ({$time} BETWEEN a.start_hour AND a.end_hour) ORDER BY a.pid";
//die ($sql);
	$rs = $base->dbquery($sql);

	$tpl->assign(array(
		'DATA' => 		$base->getLang('Data Registrasi Pelayanan'),
		'DOCTOR_ID' => 		$rs->fields['pid'],
		'VDSID' => 		$rs->fields['dsid'],
		'VDID' => 		$this->Q['did'],
		'KONFIRMASI' => 	$base->getLang('Apa Anda yakin ingin mendaftar ??'),
		'NAMA_POLIKLINIK'=>	$base->getLang('Nama Poliklinik'),
		'VNAMA_POLIKLINIK' => 	$rs->fields['name_formal'],
		'JAM_PRAKTEK'	=>	$base->getLang('Jam Kerja'),
		'LOKASI'	=>	$base->getLang('Lokasi'),
		'VLOKASI' => 		$rs->fields['dept_location'],
		'NAMA_DOKTER'	=>	$base->getLang('Nama Dokter'),
		'VNAMA_DOKTER' => 	$rs->fields['name_real'],
		'JAM_PRAKTEK'	=>	$base->getLang('Jam Praktek'),
		'VSTART' => 		$rs->fields['start_hour'],
		'VEND' => 		$rs->fields['end_hour'],
    'BIAYA' => 		$base->getLang('Biaya'),
		'VBIAYA' => $rs->fields['stdrate'] + $rs->fields['amount'], 
		'NO_URUT'=>		$base->getLang('No Urut'),
		'VNO_URUT' => 		($rs->fields['waitnum'] + 1),
		'VPID'	=>		$pid,
		'BUTTON'=>		"<input name=\"tracer\" type=\"submit\" class=\"buttons\" value=\"DAFTAR\">",
		'BUTTON2'=>		"<input name=\"submit\" type=\"submit\" class=\"buttons\" value=\"Batal\">"
		
					));

    $this->tpl = $tpl;
  }/*}}}*/

function sub_public_view_detail_dua($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("public_view_detail_dua.html");
	$did = @intval($this->get_var('did'));
	$pid = @intval($this->get_var('pid'));
	//$id = @intval($this->get_var('id'));
	$id = $this->Q['id'];
	$year=$this->get_var('currYear');
	$month=$this->get_var('currMonth');
	$day=$this->get_var('currDay');
	$start = $this->P['start'];
	$time = date('H');

	$d = $this->get_var('d',date('j'));
    $m = $this->get_var('m',date('m'));
    $y = $this->get_var('y',date('Y'));
    if ($d && $m && $y) $tstamp = mktime(date('G'),0,0,$m,$d,$y);
    else $tstamp = time();

	$tstamp = mktime(date('G'),0,0,$month,$day,$year);
	$dates = getdate($tstamp);
	$numday = @intval($this->get_var('numday'));
	if (!$numday) $numday = $dates['wday'];

	
	$sql = "SELECT a.dsid,a.pid,a.did,a.weekday,a.start_hour,a.end_hour,b.name_real ,d.did, d.name_formal, 
		d.dept_location,(SELECT count(z.regpid) FROM regpatient z,doctor_schedule y WHERE 
		z.doctor_id=y.pid AND y.weekday=a.weekday AND y.pid=a.pid AND
		date_part('dow',z.reg_date)=a.weekday AND z.current_dept_nr=y.did AND y.dsid=a.dsid AND 
		z.is_discharged='f' AND z.is_in_dept='f' AND y.did=a.did AND y.weekday=a.weekday) as waitnum,
	  e.stdrate, f.amount
		FROM 
		doctor_schedule a,person b,department c, poly_list d, emp e, tarif_statis f
		WHERE (a.weekday={$numday} AND a.pid=b.pid AND a.did=c.did AND d.did='{$did}' 
		AND b.pid='{$this->P['choice']}' AND c.did='{$did}') AND f.tstype=1 AND e.pid='{$this->P['choice']}' ORDER BY a.pid";
/*
$sql = "SELECT a.dsid,a.pid,a.did,a.weekday,a.start_hour,a.end_hour,b.name_real ,d.did, d.name_formal, 
		d.dept_location,(SELECT count(z.regpid) FROM regpatient z,doctor_schedule y WHERE 
		z.doctor_id=y.pid AND y.weekday=a.weekday AND y.pid=a.pid AND
		date_part('dow',z.reg_date)=a.weekday AND z.current_dept_nr=y.did AND y.dsid=a.dsid AND 
		z.is_discharged='f' AND z.is_in_dept='f' AND y.did=a.did AND y.weekday=a.weekday) as waitnum,
    e.stdrate, f.amount
		FROM 
		doctor_schedule a,person b,department c, poly_list d, emp e, tarif_statis f
		WHERE (a.weekday={$numday} AND a.pid=b.pid AND a.did=c.did AND d.did='{$did}' 
		AND b.pid='{$id}' AND c.did='{$did}') AND f.tstype=1 AND e.pid='{$id}' AND ORDER BY a.pid";
*/
//die ($sql);
	$rs = $base->dbquery($sql);

	$tpl->assign(array(
		'DATA' => 		$base->getLang('Data Registrasi Pelayanan'),
		'DOCTOR_ID' => 		$rs->fields['pid'],
		'VDSID' => 		$rs->fields['dsid'],
		'VDID' => 		$this->Q['did'],
		'KONFIRMASI' => 	$base->getLang('Apa Anda yakin ingin mendaftar ??'),
		'NAMA_POLIKLINIK'=>	$base->getLang('Nama Poliklinik'),
		'VNAMA_POLIKLINIK' => 	$rs->fields['name_formal'],
		'JAM_PRAKTEK'	=>	$base->getLang('Jam Kerja'),
		'LOKASI'	=>	$base->getLang('Lokasi'),
		'VLOKASI' => 		$rs->fields['dept_location'],
		'NAMA_DOKTER'	=>	$base->getLang('Nama Dokter'),
		'VNAMA_DOKTER' => 	$rs->fields['name_real'],
		'JAM_PRAKTEK'	=>	$base->getLang('Jam Praktek'),
		'VSTART' => 		$rs->fields['start_hour'],
		'VEND' => 		$rs->fields['end_hour'],
    'BIAYA' => 		$base->getLang('Biaya'),
		'VBIAYA' => $rs->fields['stdrate'] + $rs->fields['amount'], 
		'NO_URUT'=>		$base->getLang('No Urut'),
		'VNO_URUT' => 		($rs->fields['waitnum'] + 1),
		'VPID'	=>		$pid,
		'BUTTON'=>		"<input name=\"tracer\" type=\"submit\" class=\"buttons\" value=\"DAFTAR\">",
		'BUTTON2'=>		"<input name=\"submit\" type=\"submit\" class=\"buttons\" value=\"Batal\">"
		
					));

    $this->tpl = $tpl;
  }/*}}}*/


  function sub_public_detail_add($base)/*{{{*/
  {
			$sql = "SELECT start_hour FROM doctor_schedule WHERE dsid='{$this->Q['dsid']}'";
			$start_hour = $base->dbGetOne($sql);

			$d = $this->get_var('d',date('j'));
			$m = $this->get_var('m',date('m'));
			$y = $this->get_var('y',date('Y'));
			$dokter_id = $this->P['doctor_id'];
			
			$tstamp = mktime($start_hour,0,0,$m,$d,$y);
			
			$record = array();
	    //$record['doctor_id'] = $this->P['doctor_id'];
			if ($this->P['regpid'] == '') //add
			{
			$record['pid'] = $this->Q['pid'];
			$record['is_inpatient'] = 'f';
			$record['is_icu'] = 'f';
			$record['regtype_id'] ='2';
  		$record['is_discharged'] = 'f';
			$record['is_in_dept']  = 'f';
			$record['doctor_id'] = $dokter_id;
  		$record['reg_date']    = "'". $base->db->dbtimestamp($tstamp) . "'";
    	$record['create_time'] = "'".$base->db->dbtimestamp(time()) ."'";
			$record['create_id']   = $_SESSION['userdata']->pid;
			$record['status']   = $this->P['nomer_urut'];
			}
  		$record['current_dept_nr'] = $this->Q['did'];
			$record['modify_id']   = $_SESSION['userdata']->pid;
			$record['modify_time'] = "'".$base->db->dbtimestamp(time())."'";
			$record['referrer_diagnosis'] = $this->P['diag'];
			$record['referrer_dr'] = 'Keinginan Sendiri';
			$record['referrer_recom_therapy'] = $this->P['terapi'];
			$record['referrer_notes'] = $this->P['catatan'];
			$record['financial_class_nr'] = '3';
			$record['insurance_class_nr'] = $this->P['asuransi'];
	
			$sql = "SELECT * FROM regpatient WHERE regpid=-1";
  		$rs = $base->dbquery($sql);
			$newsql = $base->db->getInsertSQL($rs,$record);
			$base->dbquery($newsql);
			//die ($newsql);

			$_SESSION['pubdata'] = '';
			$_SESSION['language'] = '';
			unset($_SESSION['pubdata']);
			unset($_SESSION['language']);
			unset($_SESSION['dsid']);
			session_destroy();
			die("<meta http-equiv='refresh' content='0; url={$base->kcfg['url']}public/index.php'>");

  }/*}}}*/

 /** lihat ketersediaan */
  function sub_public_view_room_orig($base)/*{{{*//*{{{*/
  {
    $tpl  = $base->_get_tpl('public_view_room.html');
		$tpl->defineDynamicBlock('row');

		$colisi[0] = "#FFE9A6";
		$colisi[1] = "#EAF6EC";
		$colisi[2] = "#9BCBE8";

    $hcid = @intval($this->P['hcid']);
	  $pid = @intval($this->Q['pid']);
    if (!$hcid) $hcid = @intval($this->Q['hcid']);
    if (!$hcid) $hcid = @intval($base->dbGetOne("SELECT MIN(hcid) FROM hotel_class WHERE is_temp_closed='f'"));
    
    $sql = "SELECT class_name,hcid FROM hotel_class WHERE is_temp_closed='f' ORDER BY hcid";
    $rs2 = $base->dbquery($sql);
    

		//static assign
    $tpl->Assign(array(
        'KETERSEDIAAN_KAMAR_UNTUK_KELAS'   => $base->getLang('Ketersediaan Kamar untuk kelas'),
			  'PILIH_DOKTER'   => $base->getLang('Nama Dokter'),
        'RUANG_/_KAMAR'   => $base->getLang('Ruang'),
        'NO._TEMPAT_TIDUR'   => $base->getLang('No.Tmp Tidur'),
        'NAMA_PASIEN'   => $base->getLang('Nama Pasien'),
        'KET'   => $base->getLang('Ket'),
        'JENIS_KELAMIN'   => $base->getLang('Jenis Kelamin'),
        'NO_PASIEN'   => $base->getLang('No. Registrasi'),
        'PILIH'   => $base->getLang('Lihat'),
		    'PID' => $pid,
        'ROOM_CLASS'  => $rs2->getMenu2('hcid',$hcid,false,false,0,'class="textbox"'),
		'DOBACK' => "<input name=\"button\" type=\"button\" class=\"buttons\" value=\"Kembali\" onClick=\"javascript:window.location.replace('?mod=public_data&pid={$this->Q['pid']}');\">"
        ));

		$sql = "SELECT 
							d.regpid,d.name_real,d.sex,
							a.is_temp_closed AS class_closed,d.is_in_dept,
							b.is_temporary_closed AS room_closed,b.room_prefix,b.hrid,b.room_nr,
							c.is_temporary_closed AS bed_closed,c.hbid,c.status,c.bed_nr,c.description
						FROM hotel_class a,hotel_room b, hotel_bed c
						LEFT JOIN (
						  SELECT f.pid,f.sex,f.name_real,g.regpid,g.current_bed_nr,g.is_inpatient,g.is_in_dept 
						  FROM person f,regpatient g 
						  WHERE f.pid=g.pid AND g.is_discharged='f' AND g.parent_regpid IS NULL  AND g.is_inpatient='t' AND g.current_bed_nr IS NOT NULL
						) d ON d.current_bed_nr=c.hbid AND c.is_booked='t'
						WHERE a.hcid=$hcid AND a.hcid=b.hcid AND b.hrid=c.hrid
						ORDER BY c.hrid,c.bed_nr";
							
		$rs = $base->dbquery($sql);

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
					$col = 0;
					$status = $base->getLang('Terisi');
				}
				else
				{
					$col = 2;
					$status = $base->getLang('Booked');
				}
				$img = '<img src="../images/icon/'. $this->get_sex_image($rs->fields['sex']) .'" align="absmiddle" border="0" alt="'.$base->getLang($this->get_sex($rs->fields['sex'])).'">';
				$noreg = $this->get_admit_id($rs->fields['regpid']);
			}
			else
			{
				$col = 1;
				$img = '';
				$noreg='';
				$status = '<img src="../images/icon/en_assign_here.gif" width="105" height="16" border="0" onclick="hrid.value=\''.$rs->fields['hrid'].'\';hbid.value=\''.$rs->fields['hbid'].'\';room_nr.value=\''.$rs->fields['room_nr'].'\';bed_nr.value=\''.$rs->fields['bed_nr'].'\';form_doc.submit()">';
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
			$tpl->assignDynamic('row', array(
					'ROOMNO'   => $room_no,
					'BEDNO'    => "{$rs->fields['bed_nr']} ",
					'HRID'     => "{$rs->fields['hrid']} ",
					'HBID'	   => "{$rs->fields['hbid']} ",
					'SEXIMG'   => $img,
					'SEX'      => $base->getLang($this->get_sex($rs->fields['sex'])),
					'NOREG'    => $noreg,
					'NAMA'     => $rs->fields['name_real'],
					'VKET'     => $rs->fields['description'] . "&nbsp;",
					'BGCOL'    => $colisi[$col],
					'STATUS'   => $status
					));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
	
	 $sql = "SELECT a.pid,a.name_real,b.short_id,b.ir_code FROM person a,emp b
            WHERE a.pid=b.pid AND a.is_doctor='t' AND a.is_dead='f' AND b.is_discharged='f'";
    $rs = $base->dbquery($sql);
    $doctor_id = $this->get_var('doctor_id');
    $str = "<select name=\"doctor_id\" class=\"textbox\">\r\n";
    while (!$rs->EOF)
    {
      $sel = "";

      $str .= "<option value=\"{$rs->fields['pid']}\">{$rs->fields['short_id']} {$rs->fields['name_real']} {$rs->fields['ir_code']}</option>\r\n";

	  $dsid = $rs->fields['pid'];
      $rs->moveNext();
    }
    $str .= "</select>\r\n";
    
		$tpl->assign('SELECT_DOCTOR',$str);

    $this->tpl = $tpl;

  }/*}}}*//*}}}*/

 	function sub_public_view_room($base)/*{{{*//*{{{*/
	{
		$dt = new dateparse;
		$tpl  = $base->_get_tpl('public_view_room.html');
		$tpl->defineDynamicBlock('row');

		$colisi[0] = "#FFE9A6";
		$colisi[1] = "#EAF6EC";
		$colisi[2] = "#9BCBE8";
		$colisi[3] = "#FFDFDF";			

    $hcid = @intval($this->P['hcid']);
	  $pid = @intval($this->Q['pid']);		
		
    if (!$hcid) $hcid = @intval($this->Q['hcid']);
    if (!$hcid) $hcid = @intval($base->dbGetOne("SELECT MIN(hcid) FROM hotel_class WHERE is_temp_closed='f'"));
    
    $sql = "SELECT class_name,hcid FROM hotel_class WHERE is_temp_closed='f' ORDER BY hcid";
    $rs2 = $base->dbquery($sql);
    
		//select dokter
		$sql = "SELECT a.pid,a.name_real,b.short_id,b.ir_code FROM person a,emp b
            WHERE a.pid=b.pid AND a.is_doctor='t' AND a.is_dead='f' AND b.is_discharged='f'";
    $rs = $base->dbquery($sql);
    $doctor_id = $this->get_var('doctor_id');
    $str = "<select name=\"doctor_id\" class=\"textbox\">\r\n";
    while (!$rs->EOF)
    {
      $sel = "";

      $str .= "<option value=\"{$rs->fields['pid']}\">{$rs->fields['short_id']} {$rs->fields['name_real']} {$rs->fields['ir_code']}</option>\r\n";

	  $dsid = $rs->fields['pid'];
      $rs->moveNext();
    }
    $str .= "</select>\r\n";
    
		$tpl->assign('SELECT_DOCTOR',$str);			
		
		//static assign
    $tpl->Assign(array(
				'INFO_RUANG'	=>	$base->getLang('Informasi Ruangan'),
			  'PILIH_DOKTER'   => $base->getLang('Nama Dokter'),
        'KETERSEDIAAN_KAMAR_UNTUK_KELAS'   => $base->getLang('Ketersediaan Kamar untuk kelas'),
        'RUANG_/_KAMAR'   => $base->getLang('Ruang'),
        'NO._TEMPAT_TIDUR'   => $base->getLang('No.Tmp Tidur'),
        'NAMA_PASIEN'   => $base->getLang('Nama Pasien'),
				'TANGGAL_REG'   => $base->getLang('Tanggal Reg'),
				'TANGGAL_MSK'   => $base->getLang('Tanggal Masuk'),
        'JENIS_KELAMIN'   => $base->getLang('Jenis Kelamin'),
		    'PID' => $pid,
        'NO_PASIEN'   => $base->getLang('No.RM'),
        'PILIH'   => $base->getLang('Lihat'),
		    'DOBACK' => "<input name=\"button\" type=\"button\" class=\"buttons\" value=\"Kembali\" onClick=\"javascript:window.location.replace('?mod=public_data&pid={$this->Q['pid']}');\">",

        'ROOM_CLASS'  => $rs2->getMenu2('hcid',$hcid,false,false,0,'onchange="this.form.submit();" class="textbox"')
        ));

		$sql = "SELECT 
							d.pid,d.regpid,d.name_real,d.name_marga,d.sex,
							a.is_temp_closed AS class_closed,d.is_in_dept,
							b.is_temporary_closed AS room_closed,b.room_prefix,b.hrid,b.room_nr,
							c.is_temporary_closed AS bed_closed,c.hbid,c.status,c.bed_nr,c.description,d.reg_date,c.start_booked FROM hotel_class a,hotel_room b, hotel_bed c
						LEFT JOIN (
						  SELECT f.pid,f.sex,f.name_real,f.name_marga,g.regpid,g.current_bed_nr,g.is_inpatient,g.reg_date,g.is_in_dept 
						  FROM person f,regpatient g 
						  WHERE f.pid=g.pid AND g.is_discharged='f' AND g.parent_regpid IS NULL  AND g.is_inpatient='t' AND g.current_bed_nr IS NOT NULL
						) d ON d.current_bed_nr=c.hbid AND c.is_booked='t'
						WHERE a.hcid=$hcid AND a.hcid=b.hcid AND b.hrid=c.hrid AND a.is_temp_closed='f' AND b.is_temporary_closed='f'
						ORDER BY c.hrid,c.bed_nr";		
		$rs = $base->dbquery($sql);

		if ($rs->EOF)
		{
			$tpl->assign('row','');
		}
		$roompre=''; $roomnr='';		
		while (!$rs->EOF)
		{
			if ($rs->fields['regpid']) //booked
			{
				if ($rs->fields['is_in_dept']=='t') 
				{
					$col = 0;

					//$status = '<img src="../images/icon/en_assign_here.gif" width="105" height="16" border="0" onclick="hrid.value=\''.$rs->fields['hrid'].'\';hbid.value=\''.$rs->fields['hbid'].'\';room_nr.value=\''.$rs->fields['room_nr'].'\';bed_nr.value=\''.$rs->fields['bed_nr'].'\';form_doc.submit()">';

					
					//$status = '<a href="" onClick="NewWindow(\'?mod=patient_discharge&regpid='.$rs->fields['regpid'].'&'.SID.'\',\'kamar\',\'500\',\'300\',\'yes\');return false;"><img src="../images/icon/discharge.gif" align="absmiddle" border="0" alt="'.$base->getLang('Pasien Keluar').'"></a> <a href="" onclick="NewWindow(\'?mod=pasien_transfer&pid='.$pid.'&nama='.$nm.'&regpid='.$rs->fields['regpid'].'&hbid='.$rs->fields['hbid'].'&'.SID.'\',\'transfer\',\'650\',\'440\',\'yes\');return false;"><img src="../images/icon/transfer.gif" align="absmiddle" border="0" alt="'.$base->getLang('Transfer Pasien').'"></a> &nbsp; <a href="?mod=kasir_lihat_tagihan&regpid='.$rs->fields['regpid'].'&pid='.$rs->fields['pid'].'&'.SID.'" onCLick="NewWindow(this.href,\'kamar\',\'500\',\'600\',\'yes\');return false;"><img src="../images/icon/rp.gif" border="0" alt="'.$base->getLang('Lihat tagihan').'"></a>';
					$status = $base->getLang('Terisi');
				}
				else
				{
					$col = 2;
					$status = '<a href="?mod=pasien_masuk_bed&pid='.$pid.'&nama='.$nm.'&regpid='.$rs->fields['regpid'].'&hbid='.$rs->fields['hbid'].'&'.SID.'" onclick="return confirm(\'Pasien benar akan dimasukkan?\');"><img src="../images/icon/nurse_report.gif" align="absmiddle" border="0" alt="'.$base->getLang('Pasien Masuk').'"></a>';
					//$status = $base->getLang('Booked');
				}
				$img = '<img src="../images/icon/'. $this->get_sex_image($rs->fields['sex']) .'" align="absmiddle" border="0" alt="'.$base->getLang($this->get_sex($rs->fields['sex'])).'">';				
				$noreg = $this->get_medical_record_id($rs->fields['pid']);
				$tglreg = $dt->dbtstamp2string($rs->fields['reg_date']);
				$tglmsk = $dt->dbtstamp2string($rs->fields['start_booked']);
			}
			else
			{
				$col = 1;
				$img = '';
				//$status = '';

				$status = '<img src="../images/icon/en_assign_here.gif" width="105" height="16" border="0" onclick="hrid.value=\''.$rs->fields['hrid'].'\';hbid.value=\''.$rs->fields['hbid'].'\';room_nr.value=\''.$rs->fields['room_nr'].'\';bed_nr.value=\''.$rs->fields['bed_nr'].'\';form_doc.submit()">';
				
				$noreg = '';
				$tglreg = '';
				$tglmsk = '';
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
			$tpl->assignDynamic('row', array(
					'ROOMNO'   => $room_no,
					'BEDNO'    => "{$rs->fields['bed_nr']} ",
					'SEXIMG'   => $img,
					'SEX'      => $base->getLang($this->get_sex($rs->fields['sex'])),
					'NOREG'    => $noreg,
					'NAMA'     => $rs->fields['name_real'].' '.$rs->fields['name_marga'],
					'VTANGGAL_REG'     => $tglreg,					
					'VTANGGAL_MSK'     => $tglmsk,
					'BGCOL'    => $colisi[$col],
					'IDPASIEN'    => $rs->fields['pid'],
					'STATUS'   => $status
					));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}

    $this->tpl = $tpl;
	}/*}}}*//*}}}*/

  function sub_public_add_rawat_inap($base) /*{{{*/
  {
		$hbid = @intval($this->P['hbid']);
		$regpid = @intval($this->P['regpid']);

		if ($this->P['regpid'] != '') //edit
		{
			$sql = "SELECT b.current_bed_nr FROM regpatient b WHERE b.regpid='{$this->P['regpid']}'";
			$oldhbid = $base->dbgetOne($sql);
			if ($this->P['hbid'] != $oldhbid) //transfer
			{
				$sql = "SELECT hbid FROM hotel_bed WHERE hbid='$hbid' AND is_booked='f' AND is_temporary_closed='f'";
			}
		}
		else //add
		{
			$sql = "SELECT hbid FROM hotel_bed WHERE hbid='$hbid' AND is_booked='f' AND is_temporary_closed='f'";
		}
		//check room ... again !!
    $chbid = $base->dbGetOne($sql);

    if ((!$chbid) || ($chbid != $hbid)) // weird ...
    {
      $this->sub_public_view_room($base);
	  //$this->tpl = $base->getMessagePage($base->getLang('Bed ini tidak dapat di tempati.'));
      return;
    }

    //update regpatient
    $record = array();
    if ($this->P['doctor_id'] != '')
  	  $record['doctor_id'] = $this->P['doctor_id'];
		if ($regpid == '') //add
		{
	    $record['pid'] = $this->Q['pid'];
      $record['current_dept_nr'] = '5';
	    $record['is_inpatient'] = 't';
	    $record['is_icu'] = 'f';
  	    $record['is_disharged'] = 'f';
	    $record['is_in_dept']  = 'f';
			$record['doctor_id'] = $this->P['doctor_id'];
  	  $record['reg_date']    = "'". $base->db->dbtimestamp(time()) . "'";
    	$record['create_time'] = "'".$base->db->dbtimestamp(time()) ."'";
	    $record['create_id']   = $_SESSION['userdata']->pid;
		}
  	$record['current_bed_nr'] = $this->P['hbid'];
    $record['modify_id']   = $_SESSION['userdata']->pid;
    $record['modify_time'] = "'".$base->db->dbtimestamp(time())."'";
    $record['referrer_diagnosis'] = $this->P['diag'];
    $record['referrer_dr'] = 'Keinginan Sendiri';
    $record['referrer_recom_therapy'] = $this->P['terapi'];
    $record['referrer_notes'] = $this->P['catatan'];
    $record['financial_class_nr'] = '3';
    $record['insurance_class_nr'] = $this->P['asuransi'];

		if ($this->P['regpid'] == '') //add baru
		{
	    $sql = "SELECT * FROM regpatient WHERE regpid=-1";
  	    $rs = $base->dbquery($sql);
	    $sql = $base->db->getInsertSQL($rs,$record);
	    $sql1 = "UPDATE hotel_bed SET is_booked='t' WHERE hbid='{$this->P['hbid']}'";


	    //bila ada error jgn langsung die, tp kembali ke page awal
  	  $base->kcfg['soft_error'] = true;

	    $base->db->BeginTrans();
  	    $rss = $base->dbquery($sql);
    	if ($rss) $rss = $base->dbquery($sql1);
	    if ($rss) $base->db->CommitTrans();
  	    else
			{
      	$this->page_msg = $base->getLang('Kesalahan input: ') . $base->db->errormsg();
				$base->db->RollBackTrans();
			}

	    $base->kcfg['soft_error'] = false;
		}
		else //update , pindah ruang 
		{
	    $sql = "SELECT * FROM regpatient WHERE regpid='{$this->P['regpid']}'";
  	    $rs = $base->dbquery($sql);
			$sql2 = '';
			if ($rs->fields['current_bed_nr'] != $this->P['hbid'])
			{
				//TODO: action when transfer patient to other room !!!!!!!!!!!
	    	$sql2 = "UPDATE hotel_bed SET is_booked='f' WHERE hbid='{$rs->fields['current_bed_nr']}'";
			}
	    $sql = $base->db->getUpdateSQL($rs,$record);
	    $sql1 = "UPDATE hotel_bed SET is_booked='t' WHERE hbid='{$this->P['hbid']}'";


	    //bila ada error jgn langsung die, tp kembali ke page awal
  	  $base->kcfg['soft_error'] = true;

	    $base->db->BeginTrans();
  	    $rss = $base->dbquery($sql);
    	if ($rss) $rss = $base->dbquery($sql1);
    	if (($rss) && ($sql2 != ''))
			{
				$rss = $base->dbquery($sql2);
			}
	    if ($rss) $base->db->CommitTrans();
  	    else
			{
      	$this->page_msg = $base->getLang('Kesalahan input: ') . $base->db->errormsg();
				$base->db->RollBackTrans();
			}

	    $base->kcfg['soft_error'] = false;
		}
		
    if ($rss == false)
    {
      $this->sub_public_view_room($base);
      return;
    }

    if ($regpid == '')
    {
      //lihat person pid baru
      $sql = "select currval('regpatient_regpid_seq')";
      $newpid = $base->dbGetOne($sql);
      $this->P['regpid'] = $newpid;
    }
    else
    {
      $this->P['regpid'] = $regpid;
    }

    $this->sub_public_logout($base);
	}/*}}}*//*}}}*/


function sub_public_print_tracer($base)/*{{{*//*{{{*/
	{
		$d = new dateparse;
    $tpl = $base->_get_tpl('public_print_tracer.html');
		
		$regpid = $this->get_var('regpid');
    $regpid = @intval($regpid);
		
    $sql = "SELECT 
              a.name_real,a.name_marga,a.name_family,b.*,b.status AS nopanggil,
		(SELECT f.name_real FROM person f WHERE f.pid=b.create_id) as petugas,
		(SELECT h.short_id FROM emp h WHERE h.pid=b.doctor_id) as dokter_title,
		(SELECT g.name_real FROM person g WHERE g.pid=b.doctor_id) as dokter,
		c.name_formal,c.dept_location,
		(SELECT d.room_prefix FROM hotel_room d,hotel_bed e WHERE d.hrid=e.hrid AND b.current_bed_nr=e.hbid) AS room_prefix,
		(SELECT z.room_nr FROM hotel_room z,hotel_bed y WHERE z.hrid=y.hrid AND b.current_bed_nr=y.hbid) AS room_nr
            	FROM person a,regpatient b, department c
            	WHERE 
		b.regpid='{$regpid}' AND
		b.parent_regpid IS NULL AND
		a.pid=b.pid AND
		b.current_dept_nr = c.did
		";
		die ($sql);
    $rs = $base->dbquery($sql);

    if ($rs->EOF)
    {
      $this->tpl = $base->getMessagePage($base->getLang('Data tidak ditemukan.'));
      return;
    }
    $nomer_urut = intval($rs->fields['nopanggil']);
    if ($nomer_urut == 0) $nomer_urut = 1;
		$tpl->assign(array(
        'VNO_REG' => $this->get_admit_id($rs->fields['regpid']),
        'VTERTANGGAL'  => $d->dbtstamp2string($rs->fields['reg_date']),
        'VNO_MEDICAL_REC' => $this->get_medical_record_id($rs->fields['pid']),
        'VNM_PASIEN'    => ucwords($rs->fields['name_real'])." ".$rs->fields['name_marga'],
        'VRUANGAN_INAP'   => $rs->fields['room_prefix'] ." ". $rs->fields['room_nr'],
        'VRUANGAN_JLN'    => $rs->fields['dept_location'],
	      'VDOKTER_TITLE'    => $rs->fields['dokter_title'],
	      'VPANGGIL'    => $rs->fields['status'],
	      'VDOKTER'    => $rs->fields['dokter'],
	      'VNM_PEMINJAM'	=> $rs->fields['name_formal'],
	      'VNO_PANGGIL'	=> $nomer_urut
         ));
		
		$this->tpl = $tpl;
	}/*}}}*//*}}}*/

}

?>
