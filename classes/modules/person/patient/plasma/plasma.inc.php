<?php
/**
  * @author Haekal <haikal@terakorp.com>  
  * last: Wed Aug 08 10:21:44 WIB 2007
  * plasma ini pake sistem teranavbar
  * konsekuensi pake sistem teranavbar kalo ada penambahan dokter 
  * maka urutan dokter nya akan tidak pasti
  * ada perubahan list untuk pasien 8840 line 466 (antio) 29022008
*/
loadClass('dateparse');
class Plasma extends Patient
{
  var $modname = 'Plasma';
	
	function sub_controller($base) /*{{{*/
	{
		$submenu = $this->Q['cmd'];
		$func = "sub_".$submenu;
		if(method_exists($this,$func))
		{
			return $this->$func($base);
		}
		else
		{
			die("controller : no submenu '".$submenu."'");
		}
	} /*}}}*/
	
	function sub_plasma_antrian_patient($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('one_var.html');
		$tpl->assign('ONE','<script language="javascript">
								NewWindow(\'plasma.php?mod=plasma_antrian&cmd=plasma_antrian_patient_list&'.MYSID.'\',\'plasma\',1024,1024,\'no\');				
								//popFullPlasma(\'plasma.php?mod=plasma_antrian&cmd=plasma_antrian_patient_list&'.MYSID.'\');
							</script>');
		$this->tpl = $tpl;		
	}/*}}}*/
	
	function sub_plasma_antrian_patient_list($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('plasma_antrian_patient_list.html');
		$tpl1   =& $tpl->defineDynamicBlock('row1');
		$tpl2   =& $tpl1->defineDynamicBlock('row');
		$tgl_key = date('Y-m-d');
		
		$sql = "
				select a.pid,b.sex,b.name_real,e.name_formal,e.name_short,a.dsid
					, (CASE WHEN date(a.delay_date) = date(now()) THEN
							a.delay_period
						ELSE
							0
						END
						) as delay_period
				from doctor_schedule a
					 inner join person b on a.pid=b.pid
					 inner join emp c on c.pid=b.pid
					 inner join doctor_dept d on d.empid=c.empid
					 left join department e on (e.did=d.did)
				where a.weekday=".date('w')."
					  and ( (date_part('hour', now()) between a.start_hour
											   and a.end_hour) or
					  (date_part('hour', now())+1 between a.start_hour
					  and a.end_hour) )
				order by a.start_hour,b.name_real
				";				
		$rs = $base->dbQuery($sql);
		if($rs->EOF) {
			$tpl->assignDynamic('row1', array(
					'doctor'	=>	$base->getLang('Dokter'),
					'vdoctor'	=>	'-',
				));
		}
		else {
			$no = 0; $lu = $li = 1;
			while(!$rs->EOF)
			{
				// query check apakah dokter sudah mulai periksa				
				$sqdwb = "
						select date_part('hour', a.date_work) as start_hour
							   , date_part('minute', a.date_work) as start_minute
						from doctor_work_begin a
						where a.dsid=1662 and date(a.date_work) = date(now())
						";
				$rdwb = $base->dbQuery($sqdwb);
				if(!$rdwb->EOF) {
					// query check pasien dalam urutan berapa
					$sqp = "";
					// query check pasien dalam urutan berapa						
				}
				// query check apakah dokter sudah mulai periksa
				
				$sqb = "
						select a.is_break
						from doctor_work_begin a
						where a.doc_id=".$rs->fields['pid']." and date(a.date_work)=date(now())
							  and a.dsid=".@intval($rs->fields['dsid']);
				$doc_break = $base->dbGetOne($sqb);
				$ket = (($doc_break!='') || ($doc_break=='t'))? '<font color=\"red\"><b><i>-- Break --</i></b></font> ':'';			
				$ket = ($rs->fields['delay_period']!=0)? ' Delayed : ' . @intval($rs->fields['delay_period'])/60 . $base->getLang('Menit'):$ket;
								
				$tpl->assignDynamic('row1', array(	
					'NO'			=>	$no,				
					'no'		=>	$no++,
					'doctor'	=>	$base->getLang('Dokter'),
					'vdoctor'	=>	$rs->fields['name_real'],
					'vpoly'		=>	$rs->fields['name_short'],					
					'sex'		=>	($rs->fields['sex']=='f')?'doc_fem':'doc_male',
					'KET'		=>	'',
				));
				$doctor_id = $rs->fields['pid'];
				$sqd = "
						(SELECT * FROM (
										 SELECT a.name_real, b.reg_date, 'a' as tipe, b.urutan		 
													   FROM
														 person a, regpatient b, department c
													   WHERE
														 a.pid = b.pid AND b.current_dept_nr = c.did AND
														 b.current_dept_nr != (select did from department where dept_code='RI') AND
														 b.is_discharged = 'f' AND is_perjanjian = 'f' AND
														 b.doctor_id='{$doctor_id}'
											AND date(b.reg_date)='".$tgl_key."' and b.is_done='f' 
									UNION ALL
										  SELECT 'Appointment' as name_real,a.tgl_janji as reg_date, 'b' as tipe, a.urutan
														FROM perjanjian a
														WHERE date(a.tgl_janji)='".$tgl_key."' and a.doctor_id='{$doctor_id}'
										 UNION ALL
										 SELECT b.name_real, a.konsul_date as reg_date, 'c' as tipe, a.urutan
														FROM order_konsul a, person b, regpatient c
														WHERE (a.to_doctor_id = '{$doctor_id}') AND a.is_finished='f' AND
															  (a.regpid = c.regpid AND c.pid = b.pid)
															  and date(a.konsul_date)='".$tgl_key."'
									) z
									ORDER BY date(reg_date),tipe,urutan LIMIT ".$base->kcfg['plasma'].")
						";				
				$rd = $base->dbQuery($sqd);
				
				if($rd->EOF) {
					$tpl1->assignDynamic('row',array(
						'status'	=>	'Now',
						'patient'	=>	'-',						
						'patstatus'	=>	'patnow',
					));
					$tpl1->parseConcatDynamic('row');
					
					$tpl1->assignDynamic('row',array(
						'status'	=>	'Next',
						'patient'	=>	'-',						
						'patstatus'	=>	'patnow',
					));
					$tpl1->parseConcatDynamic('row');
					
					$tpl1->assignDynamic('row',array(
						'status'	=>	'Next',
						'patient'	=>	'-',						
						'patstatus'	=>	'patNow',
					));
					$tpl1->parseConcatDynamic('row');
				}
				$x = 1;
				while(!$rd->EOF)
				{
					if($x==1) {
						$status = 'Now';						
						$rd->fields['name_real'] = $ket;
					} elseif($x==2) {
						$status = 'Next';						
					} else {
						$status = 'Next';						
					}
					
					$patstatus = 'patnow';
					if($rd->fields['tipe']=='b') $patstatus = 'patApp';
					
					$tpl1->assignDynamic('row',array(
						'status'	=>	$status,
						'patient'	=>	$rd->fields['name_real'],
						'patstatus'	=>	$patstatus,
					));
																				
					$x++;
					$tpl1->parseConcatDynamic('row');
					$rd->moveNext();
				}
																	
				if($lu % 2 == 0 && $lu>1) {
					if($li>2) {
						$li1 = '</li><li>';		
						$li = 0;		
					} else  {
						$li1 = '';		
					}
										
					
					$tpl->assignDynamic('row1', array(
						'DINAMIK'	=>	'		</td>
											</tr>
										</table>
										
										'.$li1.'
										<table width="100%" border="0" cellspacing="0" cellpadding="0">
										<tr>
											<td width="50%" valign="top">',
					));					
					
				} else {
					$tpl->assignDynamic('row1', array(
						'DINAMIK'	=>	'</td><td valign="top">',
					));
					
				}
				
				$tpl->assignDynamic('row1', array(
						'LI1'	=>	$li1,
						//'LI2'	=>	$li2,
					));
				
				$lu++;$li++;
				$tpl->parseConcatDynamic('row1');
      			$tpl2->emptyparsedpage();
				$rs->moveNext();
				/*
				if($rs->EOF) {					
					die('<script language="javascript">
							window.location.replace(\'?mod=plasma_antrian&cmd=plasma_antrian_patient&'.MYSID.'\');
						</script>');					
				}	
				*/			
			}
		}
		
		$dp = new dateparse;
		$tpl->assign(array(
			'RS'				=> $base->dbGetOne("select description from configs_rs where confname='plasma_title'"),
			'DATE'				=> $base->getLang('Tanggal'),
			'VDAY'				=> date('l'),
			'VDATE'				=> $dp->dbtstamp2string(date('Y-m-d')),
			'TIME'				=> $base->getLang('Jam'),
			'VTIME'				=> date('H').':'.date('i'),
			'VURL'				=> $base->kcfg['url'] . 'index.php?mod=plasma_antrian&cmd=plasma_antrian_patient_list&' . MYSID,
			));
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_plasma_antrian_patient_list_old($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('plasma_antrian_patient_list.html');
		$tpl1   =& $tpl->defineDynamicBlock('row1');
		$tpl2   =& $tpl1->defineDynamicBlock('row');
		$tgl_key = date('Y-m-d');
		
		$sql = "
				select a.pid,b.name_real
				from doctor_schedule a, person b
				where a.pid=b.pid and a.weekday=".date('w')."
					  and (
						  (date_part('hour', now())
						  between a.start_hour and a.end_hour)
						  or
						  (date_part('hour', now())+1
						  between a.start_hour and a.end_hour)
						  )
				order by a.start_hour,b.name_real
				";				
		$rs = $base->dbQuery($sql);
		if($rs->EOF) {
			$tpl->assignDynamic('row1', array(
					'doctor'	=>	$base->getLang('Dokter'),
					'vdoctor'	=>	'-',
				));
		}
		else {
			$no = 0; $lu = 1;
			while(!$rs->EOF)
			{
				$tpl->assignDynamic('row1', array(					
					'no'		=>	$no++,
					'doctor'	=>	$base->getLang('Dokter'),
					'vdoctor'	=>	$rs->fields['name_real'],
				));
				$doctor_id = $rs->fields['pid'];
				$sqd = "
						(SELECT * FROM (
										 SELECT a.name_real, b.reg_date, 'a' as tipe, b.urutan		 
													   FROM
														 person a, regpatient b, department c
													   WHERE
														 a.pid = b.pid AND b.current_dept_nr = c.did AND
														 b.current_dept_nr != (select did from department where dept_code='RI') AND
														 b.is_discharged = 'f' AND is_perjanjian = 'f' AND
														 b.doctor_id='{$doctor_id}'
											AND date(b.reg_date)='".$tgl_key."' and b.is_done='f' 
									UNION ALL
										  SELECT 'Appointment' as name_real,a.tgl_janji as reg_date, 'b' as tipe, a.urutan
														FROM perjanjian a
														WHERE date(a.tgl_janji)='".$tgl_key."' and a.doctor_id='{$doctor_id}'
										 UNION ALL
										 SELECT b.name_real, c.reg_date, 'c' as tipe, '100' as urutan
														FROM order_konsul a, person b, regpatient c
														WHERE (a.to_doctor_id = '{$doctor_id}') AND a.is_finished='f' AND
															  (a.regpid = c.regpid AND c.pid = b.pid)
															  and date(a.konsul_date)='".$tgl_key."'
									) z
									ORDER BY date(reg_date),tipe,urutan LIMIT ".$base->kcfg['plasma'].")
						";				
				$rd = $base->dbQuery($sqd);
				
				if($rd->EOF) {
					$tpl1->assignDynamic('row',array(
						'status'	=>	'Now',
						'patient'	=>	'-',
					));
					$tpl1->parseConcatDynamic('row');
					
					$tpl1->assignDynamic('row',array(
						'status'	=>	'Next',
						'patient'	=>	'-',
					));
					$tpl1->parseConcatDynamic('row');
					
					$tpl1->assignDynamic('row',array(
						'status'	=>	'Next',
						'patient'	=>	'-',
					));
					$tpl1->parseConcatDynamic('row');
				}
				$x = 1;
				while(!$rd->EOF)
				{
					if($x>1) $status = 'Next';
					else $status = 'Now';
					$tpl1->assignDynamic('row',array(
						'status'	=>	'Now',
						'patient'	=>	$rd->fields['name_real'],
					));
					$x++;
					$tpl1->parseConcatDynamic('row');
					$rd->moveNext();
					if($rd->EOF) {						
						if($x<3) {
							$tpl1->assignDynamic('row',array(
								'status'	=>	'Next',
								'patient'	=>	'-',
							));
							$tpl1->parseConcatDynamic('row');
							
							$tpl1->assignDynamic('row',array(
								'status'	=>	'Next',
								'patient'	=>	'-',
							));
							$tpl1->parseConcatDynamic('row');
						} elseif($x<4) {
							$tpl1->assignDynamic('row',array(
								'status'	=>	'Next',
								'patient'	=>	'-',
							));
							$tpl1->parseConcatDynamic('row');
						}
						
					}
				}
								
				if($lu==5) {					
					$tpl->assignDynamic('row1',array(
						'LI1'	=>	'<li>',	
						'LI2'	=>	'',	
					));
					$lu = 1;
				} else {
					if($lu>1) $li = '';
					else $li = '<li>';
					
					if($lu==4) $li2 = '</li>';
					else $li2 = '';
					$tpl->assignDynamic('row1',array(
						'LI1'	=>	$li,	
						'LI2'	=>	$li2,					
					));
				}
				
				$lu++;
				$tpl->parseConcatDynamic('row1');
      			$tpl2->emptyparsedpage();
				$rs->moveNext();
			}
		}
		
		$dp = new dateparse;
		$tpl->assign(array(
			'RS'				=> $base->dbGetOne("select data from configs where confname='company_name'"),
			'DATE'				=> $base->getLang('Tanggal'),
			'VDATE'				=> $dp->dbtstamp2string(date('Y-m-d')),
			'TIME'				=> $base->getLang('Jam'),
			'VTIME'				=> date('H').':'.date('i'),
			'VURL'				=> $base->kcfg['url'] . 'index.php?mod=plasma_antrian&cmd=plasma_antrian_patient_list&' . MYSID,
			'VURLOK'				=> $base->kcfg['url'] . 'index.php?mod=plasma_antrian&cmd=plasma_antrian_patient_list&' . MYSID,
			));
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_plasma_pren($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('doctor.department_plasma_antrian.html');
		$show = $this->get_var('show', 'f');
		$plid = $this->get_var('plid');
		
		$sql = "SELECT plname, plid FROM plasma_lokasi ORDER BY plid";
		$rs = $base->dbQuery($sql);
		$deptPlasma = $rs->getMenu2('plid', $plid, true, false, 0, 'id="plid"');
		
		$tpl->assign(array(
			'Plasma Antrian Pasien'	=>	$base->getLang('Plasma Antrian Pasien'),
			'Lokasi Plasma'	=>	$base->getlang('Lokasi Plasma'),
			'VDEPTPLASMA'		=>	$deptPlasma,
			'SUBMIT'				=>	$base->getlang('Show Plasma'),
			'ONE'						=>	'',
			'MYSID'					=>	MYSID
		));
		
		if ($show == 't') {
			if ($plid) {
					$tpl->assign('ONE','<script language="javascript">
											NewWindow(\'plasma.php?mod=ant_awal&cmd=ant_plasma_poli&new=t&plid='.$plid.'&drf=poli\',\'plasma\',1024,1024,\'no\');
										</script>');
			}else{
				$tpl->assign('ONE','<script language="javascript">alert("JADWAL UNTUK RUANG BELUM DI SET !")</script>');
			}
		}

		$this->tpl = $tpl;		
	}/*}}}*/
	
	function sub_plasma_antrian($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('plasma_antrian.html');
		$plid = $this->get_var('plid');
		$tpl->assign(array(
			'PLID'	=> $plid,
			'SID'		=> MYSID
		));
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_plasma_header($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('plasma_header.html');
		$tpl->assign(array(
			'RS'				=> $base->dbGetOne("select description from configs_rs where confname='plasma_title'"),
			'RS'				=> $base->dbGetOne("select description from configs_rs where confname='plasma_title'"),
			'VURL'				=> $base->kcfg['url'] . 'plasma.php?mod=plasma_antrian&cmd=plasma_header&' . MYSID,
			));
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_plasma_antrian_patient_list_anyar__old($base)/*{{{*/
	{		
		$tpl = $base->_get_tpl('plasma_antrian_patient_list_anyar.html');
		$tpl1   =& $tpl->defineDynamicBlock('row1');
		$tpl2   =& $tpl1->defineDynamicBlock('row');
		$tgl_key = date('Y-m-d');
		
		$sql = "
				select a.pid,b.sex,b.name_real,e.name_formal,e.name_short,a.dsid
					, (CASE WHEN date(a.delay_date) = date(now()) THEN
							a.delay_period
						ELSE
							0
						END
						) as delay_period,a.start_hour,a.start_minute,a.end_hour,a.end_minute
				from doctor_schedule a
					 inner join person b on a.pid=b.pid
					 inner join emp c on c.pid=b.pid
					 inner join doctor_dept d on d.empid=c.empid
					 left join department e on (e.did=d.did)
				where a.weekday=".date('w')."
					  and ( (date_part('hour', now()) between a.start_hour
											   and a.end_hour) or
					  (date_part('hour', now())+1 between a.start_hour
					  and a.end_hour) )
				order by a.start_hour,b.name_real
				";			
					
		$rss= $base->db->Execute($sql);
		$count_row= $rss->RecordCount();
		
		$p = new TeraNavbar($base);
		$base->kcfg['maxnum'] = 4;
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
		
		if($rs->EOF) {
			$tpl->assignDynamic('row1', array(
					'doctor'	=>	$base->getLang('Dokter'),
					'vdoctor'	=>	'-',
				));
		}
		else {
			$no = 0; $lu = $li = 1;
			while(!$rs->EOF)
			{
				// query check apakah dokter sudah mulai periksa				
				$sqdwb = "
						select date_part('hour', a.date_work) as start_hour
							   , date_part('minute', a.date_work) as start_minute
						from doctor_work_begin a
						where a.dsid=".$rs->fields['dsid']." and date(a.date_work) = date(now())
						";
				
				$sqdwb = "
							select a.dwbid, date_part('hour', a.date_work) as hour
								   , date_part('minute', a.date_work) as minute
								   , b.spare_time, b.start_hour, b.start_minute, a.break_estimate 
							from doctor_work_begin a, doctor_schedule b
							where a.doc_id=".$rs->fields['pid']." and b.pid=a.doc_id and b.weekday=".date('w')."
								  and date(a.date_work)=date(now())
								  and b.dsid=".$rs->fields['dsid']." 								  
							";
				$rdwb = $base->dbQuery($sqdwb);				
				// query check apakah dokter sudah mulai periksa
				
				$sqb = "
						select a.is_break
						from doctor_work_begin a
						where a.doc_id=".$rs->fields['pid']." and date(a.date_work)=date(now())
							  and a.dsid=".@intval($rs->fields['dsid']);				
				$doc_break = $base->dbGetOne($sqb);
				$ket = ($doc_break=='t')? '<font color="red"><b><i> Break ' . (@intval($rdwb->fields['break_estimate']) / 60) . ' ' . $base->getLang('Menit') . '</i></b></font> ':'';			
				$ket = ($rs->fields['delay_period']!=0)? '<font color="green"><b><i> Delayed ' . @intval($rs->fields['delay_period'])/60 . ' '.$base->getLang('Menit').'</i></b></font>':$ket;
								
				$tpl->assignDynamic('row1', array(	
					'NO'			=>	$no,				
					'no'		=>	$no++,
					'doctor'	=>	$base->getLang('Dokter'),
					'vdoctor'	=>	$rs->fields['name_real'],
					'vpoly'		=>	$rs->fields['name_short'],	
					'vjam'		=>	'['.$rs->fields['start_hour'].':'.((strlen($rs->fields['start_minute'])==1)?'0'.$rs->fields['start_minute']:$rs->fields['start_minute']).' - '.$rs->fields['end_hour'].':'.((strlen($rs->fields['start_minute'])==1)?'0'.$rs->fields['start_minute']:$rs->fields['end_minute']).']',
					'sex'		=>	($rs->fields['sex']=='f')?'doc_fem':'doc_male',
					'KET'		=>	'',
				));
				$doctor_id = $rs->fields['pid'];
				$is_show = 0;
				if($rdwb->EOF) {
				$is_show = 1;
				$sqd = "SELECT * FROM ( ";
				$sqd .= "SELECT
						 (CASE WHEN a.name_nick is null THEN
															  a.name_real
														 ELSE
															 a.name_nick
														 END) as name_real, b.reg_date, 'a' as tipe, b.urutan, a.pid
					   FROM
						 person a, regpatient b, department c
					   WHERE
						 a.pid = b.pid AND b.current_dept_nr = c.did AND
						 b.current_dept_nr != (select did from department where dept_code='RI') AND
						 b.is_discharged = 'f' AND is_perjanjian = 'f' AND 
						 b.doctor_id='{$doctor_id}' AND 
						 b.urutan <> 0 
						 ";
				$sqd .= " AND date(b.reg_date)='".$tgl_key."'";
				$sqd .= " UNION ALL 
						SELECT a.nama as name_real,a.tgl_janji as reg_date, 'b' as tipe, a.urutan, a.pid
						FROM perjanjian a
						WHERE date(a.tgl_janji)='".$tgl_key."' and a.doctor_id='{$doctor_id}' 
						";
				$sqd .= " UNION ALL
						SELECT b.name_real, a.konsul_date as reg_date, 'c' as tipe, a.urutan, b.pid
						FROM order_konsul a, person b, regpatient c
						WHERE (a.to_doctor_id = '{$doctor_id}') AND a.is_finished='f' AND
							  (a.regpid = c.regpid AND c.pid = b.pid)
							  and date(a.konsul_date)='".$tgl_key."'
						";
				$sqd .= ") z ";
				$sqd .= " ORDER BY date(reg_date),urutan LIMIT ".$base->kcfg['plasma'];
				
				//
				}
				else 
				{
				$sqd = "
						(SELECT * FROM (
										 SELECT (CASE WHEN a.name_nick is null THEN
															  a.name_real
														 ELSE
															 a.name_nick
														 END) as name_real, b.reg_date, 'a' as tipe, b.urutan, a.pid		 
													   FROM
														 person a, regpatient b, department c
													   WHERE
														 a.pid = b.pid AND b.current_dept_nr = c.did AND
														 b.current_dept_nr != (select did from department where dept_code='RI') AND
														 b.is_discharged = 'f' AND is_perjanjian = 'f' AND
														 b.doctor_id='{$doctor_id}'
											AND date(b.reg_date)='".$tgl_key."' and b.is_done='f' 
									UNION ALL
										  SELECT a.nama as name_real,a.tgl_janji as reg_date, 'b' as tipe, a.urutan, a.pid
														FROM perjanjian a
														WHERE date(a.tgl_janji)='".$tgl_key."' and a.doctor_id='{$doctor_id}'
										 UNION ALL
										 SELECT b.name_real, a.konsul_date as reg_date, 'c' as tipe, a.urutan, b.pid
														FROM order_konsul a, person b, regpatient c
														WHERE (a.to_doctor_id = '{$doctor_id}') AND a.is_finished='f' AND
															  (a.regpid = c.regpid AND c.pid = b.pid)
															  and date(a.konsul_date)='".$tgl_key."'
									) z
									ORDER BY date(reg_date),tipe,urutan LIMIT ".$base->kcfg['plasma'].")
						";				
				}
				$rd = $base->dbQuery($sqd);
				$row_rd = $base->dbQuery($sqd);
				$z = 0;
				while(!$row_rd->EOF) {					
					$z++;
					$row_rd->moveNext();
				}
				
				if($rd->EOF) {
					$tpl1->assignDynamic('row',array(
						'status'	=>	'Now',
						'patient'	=>	($ket=='')?'-':$ket,						
						'patstatus'	=>	'patnow',
					));
					$tpl1->parseConcatDynamic('row');
					
					$tpl1->assignDynamic('row',array(
						'status'	=>	'Next',
						'patient'	=>	'-',						
						'patstatus'	=>	'patnow',
					));
					$tpl1->parseConcatDynamic('row');
					
					$tpl1->assignDynamic('row',array(
						'status'	=>	'Next',
						'patient'	=>	'-',						
						'patstatus'	=>	'patNow',
					));
					$tpl1->parseConcatDynamic('row');
				}
				$x = 1;
				while(!$rd->EOF)
				{
					if($x==1) {
						$status = 'Now';						
						//if($ket!='') $rd->fields['name_real'] = $ket;						
					} elseif($x==2) {
						$status = 'Next';						
					} else {
						$status = 'Next';						
					}
					
					$app = '';
					if($rd->fields['tipe'] == 'b') $app = ' <font color="red"><b><i>(App)</i></b></font>';
					
					if(($ket!='') && ($x==1)) {
						$norm = '';
						$patient = $ket;
					} elseif ($ket=='') {
						$jam = '';
						$norm = ($rd->fields['pid']!='')?'['.$this->get_medical_record_id($rd->fields['pid']).']':'';
						$patient = $rd->fields['name_real']. $app;
					}
					
					$patstatus = 'patnow';
					if($rd->fields['tipe']=='b') $patstatus = 'patApp';					
					$tpl1->assignDynamic('row',array(
						'status'	=>	$status,
						//'patient'	=>	$rd->fields['name_real'] . $app,
						'patient'	=>	$norm.' '.$patient .' '. $jam,
						'patstatus'	=>	$patstatus,
					));
					
					if($ket!='') {
						$norm = ($rd->fields['pid']!='')?'['.$this->get_medical_record_id($rd->fields['pid']).']':'';
						$patient = $rd->fields['name_real']. $app;
					} 
																				
					$x++;
					$tpl1->parseConcatDynamic('row');
					$rd->moveNext();	
					
					if($rd->EOF) {						
						if($x==2) {							
							$tpl1->assignDynamic('row',array(
								'status'	=>	'Next',
								'patient'	=>	(($patient!='') && ($is_show==1))?$norm.' '.$patient:'-',					
								'patstatus'	=>	'patnow',
							));
							$tpl1->parseConcatDynamic('row');
							
							$tpl1->assignDynamic('row',array(
								'status'	=>	'Next',
								'patient'	=>	'-',						
								'patstatus'	=>	'patnow',
							));
							$tpl1->parseConcatDynamic('row');
						}
						
						if($x==3) {							
 							$tpl1->assignDynamic('row',array(
								'status'	=>	'Next',
								'patient'	=>	(($patient!='') && ($is_show==1))?$norm.' '.$patient:'-',						
								'patstatus'	=>	'patNow',
							));
							$tpl1->parseConcatDynamic('row');
						}
					}				
				}
																	
				if($lu % 2 == 0 && $lu>1) {
					if($li>2) {
						$li1 = '</li><li>';		
						$li = 0;		
					} else  {
						$li1 = '';		
					}
										
					
					$tpl->assignDynamic('row1', array(
						'DINAMIK'	=>	'		</td>
											</tr>
										</table>
										
										
										<table width="100%" border="0" cellspacing="0" cellpadding="0">
										<tr>
											<td width="50%" valign="top">',
					));					
					
				} else {
					$tpl->assignDynamic('row1', array(
						'DINAMIK'	=>	'</td><td valign="top">',
					));
					
				}
				
				$tpl->assignDynamic('row1', array(
						'LI1'	=>	$li1,
						//'LI2'	=>	$li2,
					));
				
				$lu++;$li++;
				$tpl->parseConcatDynamic('row1');
      			$tpl2->emptyparsedpage();
				$rs->moveNext();				
			}
		}
		
		$dp = new dateparse;
		$num_page = round($count_row/4);
		
		$row = $this->get_var('row', 0);		
		$row = $row + 1;
		if($row>=$num_page) $row = 0;
		$tpl->assign(array(			
			'DATE'				=> $base->getLang('Tanggal'),
			'VDAY'				=> date('l'),
			'VDATE'				=> $dp->dbtstamp2string(date('Y-m-d')),
			'TIME'				=> $base->getLang('Jam'),
			'VTIME'				=> date('H').':'.date('i'),
			'row'				=>	$row,
			'VURL'				=> $base->kcfg['url'] . 'plasma.php?mod=plasma_antrian&cmd=plasma_antrian_patient_list_anyar&row='.$row.'&' . MYSID,
			));
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_plasma_footer($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('plasma_footer.html');
		$tpl->assign(array(			
			'RS'				=> $base->dbGetOne("select description from configs_rs where confname='plasma_title'"),
			'VURL'				=> $base->kcfg['url'] . 'plasma.php?mod=plasma_antrian&cmd=plasma_footer&' . MYSID,
			));
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_plasma_antrian_patient_list_anyar_old($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('plasma_antrian_patient_list_anyar.html');
		$tpl->defineDynamicBlock('row');
		
		$sql = "
				select a.pid,b.sex,b.name_real,e.name_formal,e.name_short,a.dsid
					, (CASE WHEN date(a.delay_date) = date(now()) THEN
							a.delay_period
						ELSE
							0
						END
						) as delay_period
				from doctor_schedule a
					 inner join person b on a.pid=b.pid
					 inner join emp c on c.pid=b.pid
					 inner join doctor_dept d on d.empid=c.empid
					 left join department e on (e.did=d.did)
				where a.weekday=".date('w')."
					  and ( (date_part('hour', now()) between a.start_hour
											   and a.end_hour) or
					  (date_part('hour', now())+1 between a.start_hour
					  and a.end_hour) )
				order by a.start_hour,b.name_real
				";
		$rs = $base->dbQuery($sql);
		if($rs->EOF) {
			/* Belum Kpikiran */
		} else {
			$i = 0;
			while(!$rs->EOF) {
				$sqb = "
						select a.is_break
						from doctor_work_begin a
						where a.doc_id=".$rs->fields['pid']." and date(a.date_work)=date(now())
							  and a.dsid=".@intval($rs->fields['dsid']);
				$doc_break = $base->dbGetOne($sqb);
				$ket = (($doc_break!='') || ($doc_break=='t'))? '<font color=\"red\"><b><i>-- Break --</i></b></font> ':'';			
				$ket = ($rs->fields['delay_period']!=0)? ' Delayed : ' . @intval($rs->fields['delay_period'])/60 . $base->getLang('Menit'):$ket;
			
				$doctor_id = $rs->fields['pid'];
				$data[$rs->fields['pid']]['sex'] = $rs->fields['sex'];
				$data[$rs->fields['pid']]['dokter'] = $rs->fields['name_real'];
				$data[$rs->fields['pid']]['pesan'] = $ket;
				$data[$rs->fields['pid']]['name_short'] = $rs->fields['name_short'];
				
				$sqd = "
						(SELECT * FROM (
							 SELECT a.name_real, b.reg_date, 'a' as tipe, b.urutan		
										   FROM
											 person a, regpatient b, department c
										   WHERE
											 a.pid = b.pid AND b.current_dept_nr = c.did AND
											 b.current_dept_nr != (select did from department where dept_code='RI') AND
											 b.is_discharged = 'f' AND is_perjanjian = 'f' AND
											 b.doctor_id='{$doctor_id}'
								AND date(b.reg_date)=date(now()) and b.is_done='f'
						UNION ALL
							  SELECT 'Appointment' as name_real,a.tgl_janji as reg_date, 'b' as tipe, a.urutan
											FROM perjanjian a
											WHERE date(a.tgl_janji)=date(now()) and a.doctor_id='{$doctor_id}'
							 UNION ALL
							 SELECT b.name_real, a.konsul_date as reg_date, 'c' as tipe, a.urutan
											FROM order_konsul a, person b, regpatient c
											WHERE (a.to_doctor_id = '{$doctor_id}') AND a.is_finished='f' AND
												  (a.regpid = c.regpid AND c.pid = b.pid)
												  and date(a.konsul_date)=date(now())
						) z
						ORDER BY date(reg_date),tipe,urutan LIMIT 3)
						";
				$rd = $base->dbQuery($sqd);
				if($rd->EOF) {
					/* Belum Kpikiran */
				} else {
					while(!$rd->EOF) {
						$data[$rs->fields['pid']][] = $rd->fields['name_real'];					
						$rd->moveNext();
					}
				}
								
				$i++;
				$rs->moveNext();
			}
		}
		
		$count_data = count($data);		
						
		foreach($data as $k=>$v)
		{
			$tpl->assignDynamic('row', array(
				'dokter'	=>	$v['dokter'],
				'poly'		=>	$v['name_short'],
				'now'		=>	$v[0],
				'status'	=>	$v['pesan'],
				'next1'		=>	$v[1],
				'next2'		=>	$v[2],
			));
			
			$tpl->parseConcatDynamic('row');
		}
		
		$this->tpl = $tpl;
	}/*}}}*/

  //Function Name : sub_rawat_inap
  //Author        : rio@labs.karet.org
  //Create Date   : Fri Aug 24 10:31:23 WIT 2007
  //Description   : [Plasma Rawat Inap]: Fungsi untuk menampilkan full popup window
  function sub_rawat_inap($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('one_var.html');
    $hnsid=$this->get_var('hnsid');
    $tpl->assign('ONE','<script language="javascript">
                NewWindow(\'plasma.php?mod=plasma_antrian&cmd=plasma_rain&hnsid='.$hnsid.'&'.MYSID.'\',\'plasma\',1024,1024,\'no\');
              </script>');
    $this->tpl = $tpl;
  }/*}}}*/

  //Function Name : sub_plasma_rain
  //Author        : rio@labs.karet.org
  //Create Date   : Fri Aug 24 10:51:23 WIT 2007
  //Description   : [Plasma Rawat Inap]: Fungsi untuk mengambil html template utama
  function sub_plasma_rain($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('plasma_rawatinap.html'); // HTML ini berisi iframe utl nge-list pasien
    $tpl->assign('SID', MYSID);
    $tpl->assign('HNSID', $this->get_var('hnsid'));
    $this->tpl = $tpl;
  }/*}}}*/
  
  // testing icep
  function sub_plasma_patient_list_rain($base)/*{{{*/
  {
    $dt = new dateparse;
    $hnsid = $this->get_var('hnsid'); //value ngambil dari querystring, sebagai id dari lantai
    $tpl = $base->_get_tpl('plasma_rain_patient_list.html'); //get html template
    $tpl->defineDynamicBlock('row');
    $tpl->assign(array(
      'ROOM'        => $base->getLang('RUANG'),
      'BED_NUM'        => $base->getLang('Bed #'),
      'NAME'        => $base->getLang('Nama Pasien'),
      'DOCTOR'        => $base->getLang('Dokter'),
      'REG_DATE'        => $base->getLang('Tgl Reg'),
      'VURL'        => $base->kcfg['url'] . 'plasma.php?mod=plasma_antrian&cmd=plasma_patient_list_rain&hnsid='.$hnsid.'&' . MYSID,
      ));
    //Query list pasien dan bed/kamar. Ditampilin hanya bed/room yg ada pasien dirawat.
      $sql="SELECT a.pid,a.regpid,a.reg_date,b.name_real,b.name_marga,b.sex,d.room_prefix,d.room_nr,e.bed_nr,e.start_booked,a.doctor_id
            FROM regpatient a,person b,hotel_class c,hotel_room d,hotel_bed e,hotel_nurse_station f
            WHERE a.pid=b.pid AND a.is_discharged='f' AND a.is_inpatient='t' AND a.current_bed_nr IS NOT NULL AND a.current_bed_nr=e.hbid AND
                  c.hcid=d.hcid AND d.hrid=e.hrid AND d.hnsid=f.hnsid AND d.hnsid={$hnsid}";
      
      //Query untuk menampilkan list pasien sekaligus dengan list bed/kamar yg tidak ada pasien nya
      /*
      $sql ="SELECT   d.name_real,d.name_marga,d.sex,d.regpid,
                    b.room_prefix,b.room_nr,
                    c.hbid,c.status,c.bed_nr,
                    d.reg_date,c.start_booked,d.bill_status,a.hcid
            FROM  hotel_class a,hotel_room b, hotel_bed c
            LEFT JOIN (
                      SELECT  f.pid,f.sex,f.name_real,f.name_marga,g.regpid,g.current_bed_nr,g.is_inpatient,g.reg_date,g.is_in_dept,
                              g.is_differ,g.bill_status
                      FROM person f,regpatient g
                      WHERE f.pid=g.pid AND g.is_discharged='f' AND g.parent_regpid IS NULL  AND g.is_inpatient='t'
                            AND g.current_bed_nr IS NOT NULL) d ON d.current_bed_nr=c.hbid AND c.is_booked='t'
            WHERE a.hcid=b.hcid AND b.hrid=c.hrid AND a.is_temp_closed='f' AND b.is_temporary_closed='f' AND b.is_del='f' AND c.is_del='f'
                  AND b.hnsid={$hnsid} ORDER BY c.hrid,c.bed_nr";
    */
    $rs = $base->dbQuery($sql);
    if($rs->EOF)
    {
       $tpl->assign('ROOMNO',"");
       $tpl->assign('BEDNO',"");
       $tpl->assign('SEXIMG',"");
       $tpl->assign('NAMA',"");
       $tpl->assign('VSTAR',"");
       $tpl->assign('VTANGGAL_MSK',"");
       $tpl->assign('VDOCTOR',"");
       $tpl->assign('MARQUE',"");
       $tpl->assign('END_MARQUE',"");
        $tpl->assign('VMRN',"");
    }
    else
    {
      $tpl->assign('MARQUE',"<marquee behavior=\"scroll\" direction=\"down\" scrollamount=\"2\" scrolldelay=\"10\" height=\"420\" width=\"100%\" onmouseover=\"this.stop()\" onmouseout=\"this.start()\">");
      $tpl->assign('END_MARQUE',"</marquee>");
    }
    while (!$rs->EOF)
    {
        $img = '<img src="images/icon/'. $this->get_sex_image($rs->fields['sex']) .'" align="absmiddle" border="0" alt="'.$base->getLang($this->get_sex($rs->fields['sex'])).'">'; //Untuk munculin icon jenis kelamin (l/p)
        $room_no="{$rs->fields['room_prefix']} {$rs->fields['room_nr']}"; // Untuk menampilkan format nama room dan nomer room

        if($rs->fields['regpid'])// Kalau ada pasien yang menempati, maka tanggal booked ditampilin, kalo gak ada gak usah
        {
          $tglmsk = $dt->dbtstamp2string($rs->fields['start_booked']); // Tanggal mulai pasien dimasukankedalam kamar (tanggal book)
        }
        else
        {
          $tglmsk = "";
        }
		
		//perubahan sementara (antio)
		if($rs->fields['pid'] == '8840')
		{
			$nama = '-';
		}
		else
		{
			$nama = $rs->fields['name_real'].' '.$rs->fields['name_marga'];
		}
		
        $tpl->assignDynamic('row', array( //assign value to show on html format
          'ROOMNO'      => $room_no,
          'BEDNO'       => "{$rs->fields['bed_nr']} ",
          'SEXIMG'      => $img,
          'VDOCTOR'      => $this->_get_doctor_name($base,$rs->fields['doctor_id']),
          'SEX'         => $base->getLang($this->get_sex($rs->fields['sex'])),
          
		  // 'NAMA'        => $rs->fields['name_real'].' '.$rs->fields['name_marga'],
          'NAMA'        => $nama,
		  
          'VTANGGAL_MSK'     => $tglmsk,
          'BGCOL'       => $colisi[$col],
          'IDPASIEN'    => $rs->fields['pid'],
          'VMRN'        => "[".$this->get_medical_record_id($rs->fields['pid'])."]",
          'VSTAR'       => $star,
          'SID'         => MYSID
          ));
        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
    }    
    $this->tpl = $tpl; 
    $this->tpl = $tpl;
  }/*}}}*/

  //Function Name : sub_plasma_patient_list_rain
  //Author        : rio@labs.karet.org
  //Create Date   : Fri Aug 24 11:13:23 WIT 2007
  //Description   : [Plasma Rawat Inap]: Fungsi untuk menampilkan list pasien rawat inap,
  //                Pasien yang ditampilkan di sort berdasarkan lantai Rumah Sakit. Variable lantai diambil dari querystring ($hnsid).
  function sub_plasma_patient_list_rain_old($base)/*{{{*/ 
  {
    $dt = new dateparse;
     $hnsid = $this->get_var('hnsid'); //value ngambil dari querystring, sebagai id dari lantai
    $tpl = $base->_get_tpl('plasma_rain_patient_list.html'); //get html template
    $tpl->defineDynamicBlock('row');
    $tpl->assign(array(
      'ROOM'        => $base->getLang('RUANG'),
      'BED_NUM'        => $base->getLang('Bed #'),
      'NAME'        => $base->getLang('Nama Pasien'),
      'DOCTOR'        => $base->getLang('Dokter'),
      'REG_DATE'        => $base->getLang('Tgl Reg'),
      'VURL'        => $base->kcfg['url'] . 'plasma.php?mod=plasma_antrian&cmd=plasma_patient_list_rain&hnsid='.$hnsid.'&' . MYSID,
      ));
      //Query list pasien dan bed/kamar. Ditampilin hanya bed/room yg ada pasien dirawat.
      $sql="SELECT a.pid,a.regpid,a.reg_date,b.name_real,b.name_marga,b.sex,d.room_prefix,d.room_nr,e.bed_nr,e.start_booked,a.doctor_id
            FROM regpatient a,person b,hotel_class c,hotel_room d,hotel_bed e,hotel_nurse_station f
            WHERE a.pid=b.pid AND a.is_discharged='f' AND a.is_inpatient='t' AND a.current_bed_nr IS NOT NULL AND a.current_bed_nr=e.hbid AND
                  c.hcid=d.hcid AND d.hrid=e.hrid AND d.hnsid=f.hnsid AND d.hnsid={$hnsid}";
      
      //Query untuk menampilkan list pasien sekaligus dengan list bed/kamar yg tidak ada pasien nya
      /*
      $sql ="SELECT   d.name_real,d.name_marga,d.sex,d.regpid,
                    b.room_prefix,b.room_nr,
                    c.hbid,c.status,c.bed_nr,
                    d.reg_date,c.start_booked,d.bill_status,a.hcid
            FROM  hotel_class a,hotel_room b, hotel_bed c
            LEFT JOIN (
                      SELECT  f.pid,f.sex,f.name_real,f.name_marga,g.regpid,g.current_bed_nr,g.is_inpatient,g.reg_date,g.is_in_dept,
                              g.is_differ,g.bill_status
                      FROM person f,regpatient g
                      WHERE f.pid=g.pid AND g.is_discharged='f' AND g.parent_regpid IS NULL  AND g.is_inpatient='t'
                            AND g.current_bed_nr IS NOT NULL) d ON d.current_bed_nr=c.hbid AND c.is_booked='t'
            WHERE a.hcid=b.hcid AND b.hrid=c.hrid AND a.is_temp_closed='f' AND b.is_temporary_closed='f' AND b.is_del='f' AND c.is_del='f'
                  AND b.hnsid={$hnsid} ORDER BY c.hrid,c.bed_nr";
    */
    $rs = $base->dbQuery($sql);
    if($rs->EOF)
    {
       $tpl->assign('ROOMNO',"");
       $tpl->assign('BEDNO',"");
       $tpl->assign('SEXIMG',"");
       $tpl->assign('NAMA',"");
       $tpl->assign('VSTAR',"");
       $tpl->assign('VTANGGAL_MSK',"");
       $tpl->assign('VDOCTOR',"");
       $tpl->assign('MARQUE',"");
       $tpl->assign('END_MARQUE',"");
    }
    else
    {
      $tpl->assign('MARQUE',"<marquee behavior=\"scroll\" direction=\"down\" scrollamount=\"2\" scrolldelay=\"10\" height=\"420\" width=\"100%\" onmouseover=\"this.stop()\" onmouseout=\"this.start()\">");
      $tpl->assign('END_MARQUE',"</marquee>");
    }
    while (!$rs->EOF)
    {
        $img = '<img src="images/icon/'. $this->get_sex_image($rs->fields['sex']) .'" align="absmiddle" border="0" alt="'.$base->getLang($this->get_sex($rs->fields['sex'])).'">'; //Untuk munculin icon jenis kelamin (l/p)
        $room_no="{$rs->fields['room_prefix']} {$rs->fields['room_nr']}"; // Untuk menampilkan format nama room dan nomer room

        if($rs->fields['regpid'])// Kalau ada pasien yang menempati, maka tanggal booked ditampilin, kalo gak ada gak usah
        {
          $tglmsk = $dt->dbtstamp2string($rs->fields['start_booked']); // Tanggal mulai pasien dimasukankedalam kamar (tanggal book)
        }
        else
        {
          $tglmsk = "";
        }
		
		//perubahan sementara (antio)
		if($rs->fields['pid'] == '8840')
		{
			$nama = '-';
		}
		else
		{
			$nama = $rs->fields['name_real'].' '.$rs->fields['name_marga'];
		}
		
        $tpl->assignDynamic('row', array( //assign value to show on html format
          'ROOMNO'      => $room_no,
          'BEDNO'       => "{$rs->fields['bed_nr']} ",
          'SEXIMG'      => $img,
          'VDOCTOR'      => $this->_get_doctor_name($base,$rs->fields['doctor_id']),
          'SEX'         => $base->getLang($this->get_sex($rs->fields['sex'])),
          
		  // 'NAMA'        => $rs->fields['name_real'].' '.$rs->fields['name_marga'],
          'NAMA'        => $nama,
		  
          'VTANGGAL_MSK'     => $tglmsk,
          'BGCOL'       => $colisi[$col],
          'IDPASIEN'    => $rs->fields['pid'],
          'VMRN'        => "[".$this->get_medical_record_id($rs->fields['pid'])."]",
          'VSTAR'       => $star,
          'SID'         => MYSID
          ));
        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
    }    
    $this->tpl = $tpl; 
  }/*}}}*/
  
  	/*
	function sub_plasma_antrian_patient_list_anyar($base)
	{		
		$tpl = $base->_get_tpl('plasma_antrian_patient_list_anyar.html');
		$tpl1   =& $tpl->defineDynamicBlock('row1');
		$tpl2   =& $tpl1->defineDynamicBlock('row');
		$tgl_key = date('Y-m-d');
		
		$sql = "
				select a.pid,b.sex,b.name_real,e.name_formal,e.name_short,a.dsid
					, (CASE WHEN date(a.delay_date) = date(now()) THEN
							a.delay_period
						ELSE
							0
						END
						) as delay_period,a.start_hour,a.start_minute,a.end_hour,a.end_minute
				from doctor_schedule a
					 inner join person b on a.pid=b.pid
					 inner join emp c on c.pid=b.pid
					 inner join doctor_dept d on d.empid=c.empid
					 left join department e on (e.did=d.did)
				where a.weekday=".date('w')."
					  and ( (date_part('hour', now()) between a.start_hour
											   and a.end_hour) or
					  (date_part('hour', now())+1 between a.start_hour
					  and a.end_hour) )
				order by a.start_hour,b.name_real
				";			
					
		$rss= $base->db->Execute($sql);
		$count_row= $rss->RecordCount();
		
		$p = new TeraNavbar($base);
		$base->kcfg['maxnum'] = 4;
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
		
		if($rs->EOF) {
			$tpl->assignDynamic('row1', array(
					'doctor'	=>	$base->getLang('Dokter'),
					'vdoctor'	=>	'-',
				));
		}
		else {
			$no = 0; $lu = $li = 1;
			while(!$rs->EOF)
			{
				// query check apakah dokter sudah mulai periksa				
				$sqdwb = "
						select date_part('hour', a.date_work) as start_hour
							   , date_part('minute', a.date_work) as start_minute
						from doctor_work_begin a
						where a.dsid=".$rs->fields['dsid']." and date(a.date_work) = date(now())
						";
				
				$sqdwb = "
							select a.dwbid, date_part('hour', a.date_work) as hour
								   , date_part('minute', a.date_work) as minute
								   , b.spare_time, b.start_hour, b.start_minute, a.break_estimate 
							from doctor_work_begin a, doctor_schedule b
							where a.doc_id=".$rs->fields['pid']." and b.pid=a.doc_id and b.weekday=".date('w')."
								  and date(a.date_work)=date(now())
								  and b.dsid=".$rs->fields['dsid']." 								  
							";
				$rdwb = $base->dbQuery($sqdwb);				
				// query check apakah dokter sudah mulai periksa
				
				$sqb = "
						select a.is_break
						from doctor_work_begin a
						where a.doc_id=".$rs->fields['pid']." and date(a.date_work)=date(now())
							  and a.dsid=".@intval($rs->fields['dsid']);				
				$doc_break = $base->dbGetOne($sqb);
				$ket = ($doc_break=='t')? '<font color="red"><b><i> Break ' . (@intval($rdwb->fields['break_estimate']) / 60) . ' ' . $base->getLang('Menit') . '</i></b></font> ':'';			
				$ket = ($rs->fields['delay_period']!=0)? '<font color="green"><b><i> Delayed ' . @intval($rs->fields['delay_period'])/60 . ' '.$base->getLang('Menit').'</i></b></font>':$ket;
								
				$tpl->assignDynamic('row1', array(	
					'NO'			=>	$no,				
					'no'		=>	$no++,
					'doctor'	=>	$base->getLang('Dokter'),
					'vdoctor'	=>	$rs->fields['name_real'],
					'vpoly'		=>	$rs->fields['name_short'],	
					'vjam'		=>	'['.$rs->fields['start_hour'].':'.((strlen($rs->fields['start_minute'])==1)?'0'.$rs->fields['start_minute']:$rs->fields['start_minute']).' - '.$rs->fields['end_hour'].':'.((strlen($rs->fields['start_minute'])==1)?'0'.$rs->fields['start_minute']:$rs->fields['end_minute']).']',
					'sex'		=>	($rs->fields['sex']=='f')?'doc_fem':'doc_male',
					'KET'		=>	'',
				));
				$doctor_id = $rs->fields['pid'];
				$is_show = 0;
				if($rdwb->EOF) $is_show = 1;
				
				$sqd = "
						SELECT * FROM (
								SELECT c.pid,(CASE WHEN c.name_nick is null THEN
																  c.name_real
															 ELSE
																 c.name_nick
															 END) as name_real								
									   , a.is_done, a.urutan, a.reg_date, 'a' as  tipe, b.doctor_id, myconcats(date_part('hour', a.reg_date)::varchar, myconcats(':', date_part('minute', a.reg_date)::varchar)) as jam
								FROM regpatient_sequence a
									 RIGHT JOIN regpatient b ON b.regpid=a.regpid AND a.is_perjanjian='f' AND b.is_discharged='f'
									 LEFT JOIN person c ON c.pid=b.pid
									 LEFT JOIN insurance_firm d ON d.ifirm_id=b.ifirm_id
									 LEFT JOIN department e ON e.did=b.current_dept_nr
								UNION ALL
								SELECT c.pid,(CASE WHEN b.pid IS NULL THEN b.nama ELSE (CASE WHEN c.name_nick is null THEN c.name_real ELSE c.name_nick END) END) as name_real								
									   , a.is_done, a.urutan, a.reg_date, 'b' as  tipe, b.doctor_id, myconcats(date_part('hour', a.reg_date)::varchar, myconcats(':', date_part('minute', a.reg_date)::varchar)) as jam
								FROM regpatient_sequence a
									 RIGHT JOIN perjanjian b ON b.peid=a.regpid AND a.is_perjanjian='t'
									 LEFT JOIN person c ON c.pid=b.pid
									 LEFT JOIN department e ON e.did=b.did
								) x
						WHERE DATE(x.reg_date) = '".$tgl_key."' AND x.is_done='f'
							  AND x.doctor_id='{$doctor_id}' ORDER BY x.urutan LIMIT ".$base->kcfg['plasma']." 
						";
				$rd = $base->dbQuery($sqd);
				$row_rd = $base->dbQuery($sqd);
				$z = 0;
				while(!$row_rd->EOF) {					
					$z++;
					$row_rd->moveNext();
				}
				
				if($rd->EOF) {
					$tpl1->assignDynamic('row',array(
						'status'	=>	'Now',
						'patient'	=>	($ket=='')?'-':$ket,						
						'patstatus'	=>	'patnow',
					));
					$tpl1->parseConcatDynamic('row');
					
					$tpl1->assignDynamic('row',array(
						'status'	=>	'Next',
						'patient'	=>	'-',						
						'patstatus'	=>	'patnow',
					));
					$tpl1->parseConcatDynamic('row');
					
					$tpl1->assignDynamic('row',array(
						'status'	=>	'Next',
						'patient'	=>	'-',						
						'patstatus'	=>	'patNow',
					));
					$tpl1->parseConcatDynamic('row');
				}
				$x = 1;
				while(!$rd->EOF)
				{					
					if($x==1) {
						$status = 'Now';						
						//if($ket!='') $rd->fields['name_real'] = $ket;						
					} elseif($x==2) {
						$status = 'Next';						
					} else {
						$status = 'Next';						
					}
					
					$app = '';
					if($rd->fields['tipe'] == 'b') $app = ' <font color="red"><b><i>(App)</i></b></font>';
					
					if(($ket!='') && ($x==1)) {
						$jam = '';
						$norm = '';
						$patient = $ket;
					} elseif ($ket=='') {
						$jam = ' ('.$rd->fields['jam'].')';
						$norm = ($rd->fields['pid']!='')?'['.$this->get_medical_record_id($rd->fields['pid']).']':'';
						$patient = $rd->fields['name_real']. $app;
					}
					
					$patstatus = 'patnow';
					if($rd->fields['tipe']=='b') $patstatus = 'patApp';					
					$tpl1->assignDynamic('row',array(
						'status'	=>	$status,
						//'patient'	=>	$rd->fields['name_real'] . $app,
						'patient'	=>	$norm.' '.$patient .'  '. $jam,
						'patstatus'	=>	$patstatus,
					));
					
					if($ket!='') {
						$jam = ' ('.$rd->fields['jam'].')';
						$norm = ($rd->fields['pid']!='')?'['.$this->get_medical_record_id($rd->fields['pid']).']':'';
						$patient = $rd->fields['name_real']. $app;
					} 
																				
					$x++;
					$tpl1->parseConcatDynamic('row');
					$rd->moveNext();	
					
					if($rd->EOF) {						
						if($x==2) {							
							$tpl1->assignDynamic('row',array(
								'status'	=>	'Next',
								'patient'	=>	(($patient!='') && ($is_show==1))?$norm.' '.$patient:'-',					
								'patstatus'	=>	'patnow',
							));
							$tpl1->parseConcatDynamic('row');
							
							$tpl1->assignDynamic('row',array(
								'status'	=>	'Next',
								'patient'	=>	'-',						
								'patstatus'	=>	'patnow',
							));
							$tpl1->parseConcatDynamic('row');
						}
						
						if($x==3) {							
 							$tpl1->assignDynamic('row',array(
								'status'	=>	'Next',
								'patient'	=>	(($patient!='') && ($is_show==1))?$norm.' '.$patient:'-',						
								'patstatus'	=>	'patNow',
							));
							$tpl1->parseConcatDynamic('row');
						}
					}				
				}
																	
				if($lu % 2 == 0 && $lu>1) {
					if($li>2) {
						$li1 = '</li><li>';		
						$li = 0;		
					} else  {
						$li1 = '';		
					}
										
					
					$tpl->assignDynamic('row1', array(
						'DINAMIK'	=>	'		</td>
											</tr>
										</table>
										
										
										<table width="100%" border="0" cellspacing="0" cellpadding="0">
										<tr>
											<td width="50%" valign="top">',
					));					
					
				} else {
					$tpl->assignDynamic('row1', array(
						'DINAMIK'	=>	'</td><td valign="top">',
					));
					
				}
				
				$tpl->assignDynamic('row1', array(
						'LI1'	=>	$li1,
						//'LI2'	=>	$li2,
					));
				
				$lu++;$li++;
				$tpl->parseConcatDynamic('row1');
      			$tpl2->emptyparsedpage();
				$rs->moveNext();				
			} // end while $rs
		}
		
		$dp = new dateparse;
		$num_page = round($count_row/4);
		
		$row = $this->get_var('row', 0);		
		$row = $row + 1;
		if($row>=$num_page) $row = 0;
		$tpl->assign(array(			
			'DATE'				=> $base->getLang('Tanggal'),
			'VDAY'				=> date('l'),
			'VDATE'				=> $dp->dbtstamp2string(date('Y-m-d')),
			'TIME'				=> $base->getLang('Jam'),
			'VTIME'				=> date('H').':'.date('i'),
			'row'				=>	$row,
			'VURL'				=> $base->kcfg['url'] . 'plasma.php?mod=plasma_antrian&cmd=plasma_antrian_patient_list_anyar&row='.$row.'&' . MYSID,
			));
		
		$this->tpl = $tpl;
	}
  */
  
	function sub_plasma_antrian_patient_list_anyar($base)
	{		
		$tpl = $base->_get_tpl('plasma_antrian_patient_list_anyar.html');
		$tpl1   =& $tpl->defineDynamicBlock('row1');
		$tpl2   =& $tpl1->defineDynamicBlock('row');
		$plid = $this->get_var('plid', -1);
		
		
/*		$sql = "
				select a.pid,b.sex,b.name_real,e.name_formal,e.name_short,a.dsid
					, (CASE WHEN date(a.delay_date) = date(now()) THEN
							a.delay_period
						ELSE
							0
						END
						) as delay_period,a.start_hour,a.start_minute,a.end_hour,a.end_minute, f.is_break
				from doctor_schedule a
					 inner join person b on a.pid=b.pid
					 inner join emp c on c.pid=b.pid
					 inner join doctor_dept d on d.empid=c.empid
					 left join department e on (e.did=d.did)
					 left join doctor_work_begin f on f.doc_id=a.pid and f.dsid=a.dsid and date(f.date_work)=date(now())
				where a.weekday=".date('w')."
					  and ( (date_part('hour', now()) between a.start_hour
											   and a.end_hour) or
					  (date_part('hour', now())+1 between a.start_hour
					  and a.end_hour) )
				order by a.start_hour,b.name_real
				";	
*/		
/*		$sql = "SELECT * FROM (
					select a.pid,b.sex,b.name_real,e.name_formal,e.name_short,a.dsid
										, (CASE WHEN date(a.delay_date) = date(now()) THEN
												a.delay_period
											ELSE
												0
											END
											) as delay_period,a.start_hour,a.start_minute,a.end_hour,a.end_minute, f.is_break
									from doctor_schedule a
										 inner join person b on a.pid=b.pid
										 inner join emp c on c.pid=b.pid
										 inner join doctor_dept d on d.empid=c.empid
										 left join department e on (e.did=d.did)
										 left join doctor_work_begin f on f.doc_id=a.pid and f.dsid=a.dsid and date(f.date_work)=date(now())
									where a.weekday=".date('w')."
										  and ( (date_part('hour', now()) between a.start_hour
																   and a.end_hour) or
										  (date_part('hour', now())+1 between a.start_hour
										  and a.end_hour) ) AND a.dsid NOT IN (
										  			SELECT a.dsid
													FROM doctor_work_begin a
													WHERE DATE(a.date_work)=DATE(now())
						  								AND a.date_finish_work IS NULL
														--AND (a.date_finish_work IS NULL OR (a.date_finish_work IS NOT NULL AND f.end_hour+2 < date_part('hour', date(now()))))
						  									) AND e.is_sub_dept='t' AND e.dept_type='0' AND e.dept_code <> 'ugd'									
					UNION ALL
					SELECT a.doc_id, b.sex,b.name_real,e.name_formal,e.name_short,a.dsid
						   , (CASE WHEN date(f.delay_date) = date(now()) THEN
								   f.delay_period
							  ELSE
								   0
							  END
							  ) as delay_period, f.start_hour,f.start_minute,f.end_hour,f.end_minute, a.is_break
					FROM doctor_work_begin a
						 INNER JOIN person b ON b.pid=a.doc_id
						 INNER JOIN emp c on c.pid=b.pid
						 INNER JOIN doctor_dept d on d.empid=c.empid
						 LEFT JOIN department e on (e.did=d.did)
						 INNER JOIN doctor_schedule f ON f.dsid=a.dsid
					WHERE DATE(a.date_work)=DATE(now())
						  AND a.date_finish_work IS NULL
						  --AND (a.date_finish_work IS NULL OR (a.date_finish_work IS NOT NULL AND f.end_hour+2 < date_part('hour', date(now()))))
						  AND e.is_sub_dept='t' AND e.dept_type='0' AND e.dept_code <> 'ugd'  
						  ) x
					ORDER BY x.start_hour,x.name_real";
*/
			$sql = "SELECT * FROM (
					select a.pid,b.sex
										,(CASE WHEN g.pid_change IS NOT NULL THEN
											  (b.name_real||' > '||get_doctor_name(g.pid_change))
										  ELSE b.name_real END)AS name_real
										,e.name_formal,e.name_short,a.dsid
										, (CASE WHEN date(a.delay_date) = date(now()) THEN
												a.delay_period
											ELSE
												0
											END
											) as delay_period,a.start_hour,a.start_minute,a.end_hour,a.end_minute, f.is_break
											,g.pid_change
									from doctor_schedule a
										 inner join person b on a.pid=b.pid
										 inner join emp c on c.pid=b.pid
										 inner join doctor_dept d on d.empid=c.empid
										 left join department e on (e.did=d.did)
										 left join doctor_work_begin f on f.doc_id=a.pid and f.dsid=a.dsid and date(f.date_work)=date(now())
										 LEFT JOIN doctor_unschedule g ON g.pid=a.pid AND DATE(g.mulai)=DATE(NOW())
									where a.weekday=".date('w')." AND plid = $plid 
										  and ( (date_part('hour', now()) between a.start_hour
																   and a.end_hour) or
										  (date_part('hour', now())+1 between a.start_hour
										  and a.end_hour) ) AND a.dsid NOT IN (SELECT a.dsid
					FROM doctor_work_begin a
					WHERE DATE(a.date_work)=DATE(now())
						  AND a.date_finish_work IS NULL)		
						  AND e.is_sub_dept='t' AND e.dept_type='0' AND e.dept_code <> 'ugd'							
					UNION ALL
					SELECT a.doc_id, b.sex
							,(CASE WHEN g.pid_change IS NOT NULL THEN
											  (b.name_real||' > '||get_doctor_name(g.pid_change))
										  ELSE b.name_real END)AS name_real
						   ,e.name_formal,e.name_short,a.dsid
						   , (CASE WHEN date(f.delay_date) = date(now()) THEN
								   f.delay_period
							  ELSE
								   0
							  END
							  ) as delay_period, f.start_hour,f.start_minute,f.end_hour,f.end_minute, a.is_break
							  ,NULL AS pid_change
					FROM doctor_work_begin a
						 INNER JOIN person b ON b.pid=a.doc_id
						 INNER JOIN emp c on c.pid=b.pid
						 INNER JOIN doctor_dept d on d.empid=c.empid
						 LEFT JOIN department e on (e.did=d.did)
						 INNER JOIN doctor_schedule f ON f.dsid=a.dsid
						 LEFT JOIN doctor_unschedule g ON g.pid=a.doc_id AND DATE(g.mulai)=DATE(NOW())
					WHERE DATE(a.date_work)=DATE(now())
						  AND a.date_finish_work IS NULL
						  AND e.is_sub_dept='t' AND e.dept_type='0' AND e.dept_code <> 'ugd'
						  ) x
					ORDER BY x.start_hour,x.name_real";	#echo '<pre>'.$sql.'</pre>';						
		$rss= $base->db->Execute($sql);
		$count_row= $rss->RecordCount();
		
		$p = new TeraNavbar($base);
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
				$tpl->assign('PREVNEXT',$l);
			}else{
			$tpl->assign('PREVNEXT','');
		}
		
		if($rs->EOF) {
            $tpl->assign('row1','<center><b>Tidak Ada Jadwal</b></center>');		  
			/*$tpl->assignDynamic('row1', array(					
					'vdoctor'	=>	'-',
				));*/                
		} else {
			$no = 0; $lu = $li = 1;
			$ket = "";
			while(!$rs->EOF)
			{											
				#$ket = (($rs->fields['is_break']!='') || ($rs->fields['is_break']=='t'))? '<font color=\"red\"><strong>-- Break --</strong></font> ':'';			
				$ket = ($rs->fields['is_break']=='t')? '<span style="color:red; float: right;">-- Break --</span>':'';			
				#$ket = ($rs->fields['delay_period']!=0)? ' Delayed : ' . @intval($rs->fields['delay_period'])/60 . $base->getLang('Menit'):$ket;
				
				$tpl->assignDynamic('row1', array(
					'sex'		=>	($rs->fields['sex']=='f')?'doc_fem':'doc_male',
					'vdoctor'	=>	$rs->fields['name_real'] . ' ' . $ket,
					'vpoly'		=>	$rs->fields['name_short'],	
//					'vjam'		=>	'['.$rs->fields['start_hour'].':'.((strlen($rs->fields['start_minute'])==1)?'0'.$rs->fields['start_minute']:$rs->fields['start_minute']).' - '.$rs->fields['end_hour'].':'.((strlen($rs->fields['start_minute'])==1)?'0'.$rs->fields['start_minute']:$rs->fields['end_minute']).']',
					'vjam'		=>	'['.((strlen($rs->fields['start_hour'])==1)?'0'.$rs->fields['start_hour']:$rs->fields['start_hour']).':'.((strlen($rs->fields['start_minute'])==1)?'0'.$rs->fields['start_minute']:$rs->fields['start_minute']).' - '.$rs->fields['end_hour'].':'.((strlen($rs->fields['end_minute'])==1)?'0'.$rs->fields['end_minute']:$rs->fields['end_minute']).']',
						));
						
				$sq2 = "
						SELECT * FROM (
								SELECT (CASE WHEN a.urutan=-1 THEN
											 'Break'
										ELSE
											 myconcats('Delayed', myconcats((a.examine_period/60)::varchar, ' Minutes'))
										END) as name_real, '' as nick 
										, a.reg_date, a.doc_id as doctor_id, 0 as dsid 
										, '' as jam, a.urutan, 'f' as is_perjanjian
								FROM regpatient_sequence a WHERE a.urutan<1 AND a.examine_period IS NOT NULL
								UNION ALL 
								SELECT (CASE WHEN c.name_nick IS NULL THEN
											 c.name_real
										ELSE c.name_nick
										END) as name_real, c.name_real as nick 
										, a.reg_date, b.doctor_id, b.dsid 
										, myconcats('(',myconcats(date_part('hour', a.reg_date)::varchar
										  , myconcats(':', myconcats(date_part('minute'
											, a.reg_date)::varchar,')')))) as jam, a.urutan, a.is_perjanjian
								FROM regpatient_sequence a
									 LEFT JOIN regpatient b ON b.regpid=a.regpid
															   AND a.is_perjanjian='f'
															   AND b.is_discharged='f'
															   AND a.is_done='f'
									 LEFT JOIN person c ON c.pid=b.pid
								UNION ALL
								SELECT (CASE WHEN b.pid IS NULL THEN
											 b.nama
										ELSE
											(CASE WHEN c.name_nick IS NULL THEN
												  c.name_real
											 ELSE c.name_nick
											 END)
										END
									   ) as name_real, c.name_real as nick, a.reg_date, b.doctor_id, b.dsid 
									   , myconcats('(',myconcats(date_part('hour', a.reg_date)::varchar
										  , myconcats(':', myconcats(date_part('minute'
											, a.reg_date)::varchar,')')))) as jam, a.urutan, a.is_perjanjian
								FROM regpatient_sequence a
									 LEFT JOIN perjanjian b ON  b.peid=a.regpid
															   AND a.is_perjanjian='t'
															   AND a.is_done='f'
									 LEFT JOIN person c ON c.pid=b.pid
						) x
						WHERE DATE(x.reg_date) = DATE(now()) 
								--AND x.doctor_id=".$rs->fields['pid']."
								AND x.dsid=".$rs->fields['dsid']."
						ORDER BY x.urutan LIMIT " . $base->kcfg['plasma'];
				$r2 = $base->dbQuery($sq2);
				$row_rd = $base->dbQuery($sq2);
				$z = 0;
				while(!$row_rd->EOF) {					
					$z++;
					$row_rd->moveNext();
				}
				
				if($r2->EOF) {
					$tpl1->assignDynamic('row',array(
						'status'	=>	'Now',
						'patient'	=>	'-', 						
						'patstatus'	=>	'patnow',
					));
					$tpl1->parseConcatDynamic('row');
					
					$tpl1->assignDynamic('row',array(
						'status'	=>	'Next',
						'patient'	=>	'-',						
						'patstatus'	=>	'patnow',
					));
					$tpl1->parseConcatDynamic('row');
					
					$tpl1->assignDynamic('row',array(
						'status'	=>	'Next',
						'patient'	=>	'-',						
						'patstatus'	=>	'patNow',
					));
					$tpl1->parseConcatDynamic('row');
				}
				else
				{
					$x = 1;
					while(!$r2->EOF)
					{
						if($x==1) {
							$status = 'Now';													
						}
						elseif($x==2) $status = 'Next';						
						else $status = 'Next';				
						$norm = ($rd->fields['pid']!='')?'['.$this->get_medical_record_id($r2->fields['pid']).']':'';
						$patstatus = 'patnow';
						$app = '';						
						if($r2->fields['is_perjanjian']=='t') {
							$patstatus = 'patApp';
							#$app = ' <font color="red"><strong>(App)</strong></font>';							
							$app = '<span style="color:red; display: inline;">(App)</span>';							
						}
						
						$nama = ($r2->fields['name_real']!='')?$r2->fields['name_real']:$r2->fields['nick'];
						if($r2->fields['urutan']==0) $nama = '<font color="green"><strong> '. $r2->fields['name_real'] .' </strong></font>';
						elseif($r2->fields['urutan']==-1) $nama = '<font color="red"><strong> '. $r2->fields['name_real'] .' </strong></font>';						
						$r2->fields['jam'] = '';
						$tpl1->assignDynamic('row',array(
							'status'	=>	$status,							
							'patient'	=>	$norm.' '. $nama .' '. $app .'  '. $r2->fields['jam'],
							'patstatus'	=>	$patstatus,
						));
						
						$x++;
						$tpl1->parseConcatDynamic('row');
						$r2->moveNext();
						
						if($r2->EOF) {						
							if($x==2) {							
								$tpl1->assignDynamic('row',array(
									'status'	=>	'Next',
									'patient'	=>	'-',					
									'patstatus'	=>	'patnow',
								));
								$tpl1->parseConcatDynamic('row');
								
								$tpl1->assignDynamic('row',array(
									'status'	=>	'Next',
									'patient'	=>	'-',						
									'patstatus'	=>	'patnow',
								));
								$tpl1->parseConcatDynamic('row');
							}
							
							if($x==3) {							
								$tpl1->assignDynamic('row',array(
									'status'	=>	'Next',
									'patient'	=>	'-',						
									'patstatus'	=>	'patNow',
								));
								$tpl1->parseConcatDynamic('row');
							}
						}
					}
				}
			
				if($lu % 2 == 0 && $lu>1) {
					if($li>2) $li = 0;							
					$tpl->assignDynamic('row1', array(
						'DINAMIK'	=>	'		</td>
											</tr>
										</table>
										
										
										<table width="100%" border="0" cellspacing="0" cellpadding="0">
										<tr>
											<td width="50%" valign="top">',
					));					
					
				} else {
					$tpl->assignDynamic('row1', array(
						'DINAMIK'	=>	'</td><td valign="top">',
					));
					
				}
				
				$lu++;$li++;
				$tpl->parseConcatDynamic('row1');
      			$tpl2->emptyparsedpage();
				$rs->moveNext();
			} // end while
		}
		
		$num_page = round($count_row/4);			
		if($num_page<($count_row/4)) {
			$num_page++;
		}
		$row = $this->get_var('row', 0);
		$row++;		
		if($row>=$num_page) $row = 0;
		$tpl->assign(array(
			'row'				=>	@intval($row),
			'VURL'				=> $base->kcfg['url'] . 'plasma.php?mod=plasma_antrian&cmd=plasma_antrian_patient_list_anyar&plid='.$plid.'&row='.$row.'&' . MYSID,
		));		
		
		$this->tpl = $tpl;
	}

	function sub_plasma_ranap_new($base)
	{
		$tpl = $base->_get_tpl('plasma_ranap_new.html');
		$hnsid = $this->get_var('hnsid', 0);

		$runtext  = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'plasma_runtext' ");
		$piklan   = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'plasma_iklan' ");
		$pvideo   = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'plasma_video' ");
		$vidlink  = $base->dbGetOne("SELECT data FROM show_antrian_plasma WHERE tipe = 4 AND show is true");
		$ipnodejs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ip_nodejs'");

		$tpl->assign(array(
			'RSNAME'    => $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_name'"),
			'akid'      => $akid,
			'atid'      => $atid,
			'hnsid'			=> $hnsid,
			'VRTEXT'    => $runtext, //'Running Text Rumah Sakit Dr Cipto Mangunkusumo',
			'VADS'      => $piklan, //'file_antrian/iklan/iklan.gif',
			'VVIDEO'    => $pvideo, //'file_antrian/video/video.mp4',
			'VIDEO'     => $vidlink,
			'VFROM'     => $from,
			'ipnodejs'  => $ipnodejs,
			'nama_plasma' => $base->getLang('PLASMA RAWAT INAP'),
		));

		$this->tpl = $tpl;
	}

	function sub_plasma_ranap_new_data($base)
	{
		// $base->db->debug = true;
		$hnsid = $this->get_var('hnsid', 0);
		if (!empty($hnsid)) $addSQL = "AND hr.hnsid = {$hnsid} ";
		$base->db->SetFetchMode(ADODB_FETCH_ASSOC);
		$sql = "SELECT va.hrid, va.hcid, class_name
				, (va.room_prefix||' '||va.room_nr) AS 	room_prefix
				, count(va.hbid) AS total_bed
				, count(va.hbid) FILTER (WHERE va.is_booked IS TRUE) AS bed_terisi
				, count(va.hbid) FILTER (WHERE va.is_booked IS NOT TRUE) AS bed_kosong
			FROM vhotel_allbed va, hotel_room hr, hotel_bed hb 
			WHERE (is_class_closed OR is_room_closed OR is_bed_closed OR hb.is_del) IS NOT TRUE
				AND (hr.is_aktif AND hb.is_aktif) IS TRUE
				AND va.hrid = hr.hrid AND va.hbid = hb.hbid $addSQL
			GROUP BY va.hrid, va.hcid, class_name, va.room_prefix, va.room_nr
			ORDER BY class_name, room_prefix";
		$rs = $base->dbQuery($sql);

		$response = $rs->GetArray();

		header('Content-Type: application/json; charset=utf-8');
		echo json_encode($response);
		die();
	}

	public static function update_dashboard_ranap($ip_nodejs, $data) {
		/* kirim data ke socket */
		$url = $ip_nodejs.'/ranap/update-dashboard';
		$payload = json_encode($data);
		$session = curl_init($url);
		curl_setopt($session, CURLOPT_HTTPHEADER, array(
			'Content-Type: application/json',
			'Content-Length: ' . strlen($payload))
		);
		curl_setopt($session, CURLOPT_RETURNTRANSFER, TRUE);
		curl_setopt($session, CURLOPT_POST, 1);
		curl_setopt($session,CURLOPT_CONNECTTIMEOUT,5); //Limit
		curl_setopt($session,CURLOPT_TIMEOUT,5); //Limit
		curl_setopt($session, CURLOPT_POSTFIELDS, $payload);
		$response = curl_exec($session);

		return $response;
	}

	public static function send_print_rm($ip_nodejs, $data) {
		/* kirim data ke socket */
		$url = $ip_nodejs.'/ranap/send-print-rm';
		$payload = json_encode($data);
		$session = curl_init($url);
		curl_setopt($session, CURLOPT_HTTPHEADER, array(
			'Content-Type: application/json',
			'Content-Length: ' . strlen($payload))
		);
		curl_setopt($session, CURLOPT_RETURNTRANSFER, TRUE);
		curl_setopt($session, CURLOPT_POST, 1);
		curl_setopt($session,CURLOPT_CONNECTTIMEOUT,5); //Limit
		curl_setopt($session,CURLOPT_TIMEOUT,5); //Limit
		curl_setopt($session, CURLOPT_POSTFIELDS, $payload);
		$response = curl_exec($session);

		return $response;
	}
  
}
?>
