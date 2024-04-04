<?php
/**
  * @author: luki@terakorp.com
  * @last modified: 2010-02-25 05:58:03 PM
**/

class custom_person_patient_mcu extends mcu
{
  var $tpl = '';

  function custom_petty_cash(&$base,$submenu="")/*{{{*/
  {
    //run parent's constructor
    return $this->sub_admit_mcu($base);
  }/*}}}*/
  
	function sub_do_admit_just_for_custom(&$base)
	{
		/*
		echo '<pre>';
		print_r($this->P);
		echo '</pre>';
		echo '<pre>';
		print_r($this->Q);
		echo '</pre>';*/
		if($this->S['userdata']->pid==1) {
		$base->kcfg['soft_error'] = true;
		$base->db->debug = true; # DEBUG
		$base->db->beginTrans();	
		}	
				
		$is_perj = $this->get_var('is_perj');
		$pid = (int) $this->get_var('pid');
		$regpid = (int) $this->get_var('regpid');
		$d = (int) $this->get_var('d', date('d'));
		$m = (int) $this->get_var('m', date('m'));
		$y = (int) $this->get_var('y', date('Y'));
		$mpid = (int) $this->get_var('mpid');
		$notes = $this->get_var('catatan', '');
		$rujukan = (int) $this->get_var('rujukan', 3);
		$tstamp = date('Y-m-d H:i:s',mktime(date('G'), date('i'), date('s'), $m, $d, $y));
		$now = date('Y-m-d H:i:s');
		$create=$this->S['userdata']->pid;
		
		$is_cancel = $this->get_var('is_cancel');
		$persentase_potongan = $this->get_var('persentase_pengurang');
        
		switch ($rujukan) 
		{
				case 1:
						$ref_dr = "Dalam R.S.";
						$ref_name = "";
						$ref_addr = "";
						$rdid = NULL;
						$ref_int_dr = $this->get_var('rujuk_id');
						break;
				case 2:
						$ref_dr = "Dari Luar";
						$ref_name = $this->get_var('nama_luar');
						$ref_addr = $this->get_var('alm_luar');
						$rdid = $this->get_var('id_luar');
						$ref_int_dr = "";
						break;
				case 3:
						$ref_dr = "".$base->getLang('Inisiatif Sendiri')."";
						$ref_name = "";
						$ref_addr = "";
						$rdid = NULL;
						$ref_int_dr = "";
						break;
		}

		$did = $base->dbGetOne("SELECT did FROM department WHERE dept_code = 'mcu'");
		$mode = empty($regpid) ? 'insert' : 'update';        
		$rec_regpatient=$rec_lab_order=$rec_lab_order_d=$rec_rad_order=$rec_rad_order_d=$rec_mcu_pasien=$rec_mcu_dok=$rec_papsmear=$rec_papsmear_d=$rec_usg=$rec_usg_d=array();
        
		// data regpatient
		if ($mode == 'insert') 
		{
				$rec_regpatient['pid'] = $pid;
				$rec_regpatient['is_inpatient'] = 'f';
				$rec_regpatient['is_icu'] = 'f';
				$rec_regpatient['is_discharged'] = 'f';
				$rec_regpatient['is_in_dept'] = 'f';
				$rec_regpatient['doctor_id'] =  $this->P['koor_dok'];
				$rec_regpatient['reg_date'] =  $tstamp;
				$rec_regpatient['create_time'] = $skr;
				$rec_regpatient['create_id'] = $create;
				$rec_regpatient['is_perjanjian'] = ($is_perj!='')?$is_perj:'f';
		}
        
		$rec_regpatient['referrer_name'] = $ref_name;
		$rec_regpatient['referrer_address'] = $ref_addr;
		$rec_regpatient['referrer_dr'] = $ref_dr;
		$rec_regpatient['referrer_internal_dr'] = $ref_int_dr;
		$rec_regpatient['rdid'] = $rdid;
		$rec_regpatient['current_dept_nr'] = $did;
		$rec_regpatient['modify_id'] = $create;
		$rec_regpatient['modify_time'] = $skr;
		$rec_regpatient['referrer_notes'] = $this->P['catatan'];
		$rec_regpatient['ifirm_id'] = (!empty($this->P['ifirm_id'])) ? (int) $this->P['ifirm_id'] : 'null';
		$rec_regpatient['firm_member'] = $this->get_var('firm_member');
		$rec_regpatient['bagian'] = $this->get_var('bagian');
		$rec_regpatient['subgroup'] = $this->get_var('subgroup');
		$rec_regpatient['nopeg'] = $this->get_var('nopeg');
		$rec_regpatient['nama_pegawai'] = $this->get_var('nama_pegawai');
		$rec_regpatient['hub_pegawai'] = $this->get_var('hub_pegawai');
		$rec_regpatient['nama_bebas'] = $this->get_var('nama_bebas');
		$rec_regpatient['alamat_bebas'] = $this->get_var('alamat_bebas');
		$rec_regpatient['lahir_bebas'] = $this->P['lahir_bebas_yy']."-".$this->P['lahir_bebas_mm']."-".$this->P['lahir_bebas_dd'];
		$rec_regpatient['lahir_bebas'] = ($rec_regpatient['lahir_bebas'] == '--')?'':$rec_regpatient['lahir_bebas'];
		$rec_regpatient['sex_bebas'] = $this->get_var('sex_bebas');
		$rec_regpatient['req_hcid'] = 0;
        
		//data mcu_patient
		$rec_mcu_pasien ['mpid']   = $mpid;
		$rec_mcu_pasien ['doc_id'] = $this->P['koor_dok'];
		$rec_mcu_pasien ['create_id']=$rec_mcu_pasien ['modify_id']=$create;
		
		$sql="SELECT b.* FROM mcu_paket_d b WHERE b.mpid='{$mpid}' ORDER BY b.mmid";
		$rs=$base->dbquery($sql);
		#$tarif_mcu = $rs->fields['total'];
		
		$lab=$rad=$obg=false;
		$i=$tarif_mcu=0;
    
		while (!$rs->EOF)
		{
			//  data mcu_dokter
			$is_form = $base->dbGetOne("SELECT is_form FROM mcu_module WHERE mmid='{$rs->fields['mmid']}'");
			if($is_form=='t')
			{
				#$rec_mcu_dok[$i]['persentase_potongan']=$persentase_potongan[$rs->fields['mmid']];				
				if($is_cancel[$rs->fields['mmid']]=='t') $rec_mcu_dok[$i]['persentase_pengurang_tarif']=$persentase_potongan[$rs->fields['mmid']];					
				
				if($rs->fields['mmid']!=0&&$rs->fields['mmid']!=8&&$rs->fields['mmid']!=9&&$rs->fields['mmid']!=26&&$rs->fields['mmid']!=31&&$rs->fields['mmid']!=33&&$rs->fields['mmid']!=34&&$rs->fields['mmid']!=35) {
					if($is_cancel[$rs->fields['mmid']]=='t') {
						$tarif_mcu += $rs->fields['tarif'] - (($persentase_potongan[$rs->fields['mmid']]/100) * $rs->fields['tarif']);
					} else {
						$tarif_mcu += $rs->fields['tarif'];
					}
				}
				
				#echo $rs->fields['mmid'] . ' : ' .$base->dbGetOne("SELECT module_name FROM mcu_module WHERE mmid = " . $rs->fields['mmid']) . ' = ' . $rs->fields['tarif'] . '<br>';
				
				if($rs->fields['mmid']!=8&&$rs->fields['mmid']!=9)//&&$rs->fields['mmid']!=0)//&&($rs->fields['mmid']<12))
				{
					$rec_mcu_dok[$i]['mpdid']=$rs->fields['mpdid'];
					$rec_mcu_dok[$i]['doctor_id']=$this->get_var('doctor_id_'.$this->_mmidAliases[$rs->fields['mmid']]);
					$rec_mcu_dok[$i]['create_id']=$rec_mcu_dok[$i]['modify_id']=$create;					
				}
			}
			else
			{
				$rec_mcu_dok[$i]['mpdid']=$rs->fields['mpdid'];
				$rec_mcu_dok[$i]['doctor_id']=$this->get_var('doctor_id_'.$this->_mmidAliases[$rs->fields['mmid']]);
				$rec_mcu_dok[$i]['create_id']=$rec_mcu_dok[$i]['modify_id']=$create;
				
				if($is_cancel[$rs->fields['mmid']]=='t') $rec_mcu_dok[$i]['persentase_pengurang_tarif']=$persentase_potongan[$rs->fields['mmid']];
				if($rs->fields['mmid']!=0&&$rs->fields['mmid']!=8&&$rs->fields['mmid']!=9&&$rs->fields['mmid']!=26&&$rs->fields['mmid']!=31&&$rs->fields['mmid']!=33&&$rs->fields['mmid']!=34&&$rs->fields['mmid']!=35) {
					if($is_cancel[$rs->fields['mmid']]=='t') {
						$tarif_mcu += $rs->fields['tarif'] - (($persentase_potongan[$rs->fields['mmid']]/100) * $rs->fields['tarif']);
					} else {
						$tarif_mcu += $rs->fields['tarif'];
					}
				}
				
				#echo $rs->fields['mmid'] . ' : ' .$base->dbGetOne("SELECT module_name FROM mcu_module WHERE mmid = " . $rs->fields['mmid']) . ' = ' . $rs->fields['tarif'] . '<br>';
			}
			// 
			
			if($rs->fields['mmid']==8)//lab
			{
				$lab=true;
				$rec_lab_order['create_id']=$rec_lab_order['modify_id']=$create;
				$rec_lab_order['doctor_id']=$this->P['koor_dok'];
				$rec_lab_order['tester_id']=$this->get_var('doctor_id_'.$this->_mmidAliases[$rs->fields['mmid']]);				
				#$rec_lab_order['is_valid']='t';

				$lpid=unserialize($rs->fields['data']);
										
				$j=0;
				foreach($lpid as $k => $v)
				{		
					$sql="SELECT tarif FROM mcu_paket_list WHERE lpid='{$v[0]}' AND mpdid={$rs->fields['mpdid']}";
					$rec_lab_order_d[$j]['lpid']=$v[0];
					$rec_lab_order_d[$j]['harga_rujukan']=$base->dbGetOne($sql);
					$rec_lab_order_d[$j]['is_mcu']='t';
					$rec_lab_order_d[$j]['create_id']=$rec_lab_order_d[$j]['modify_id']=$create;
					
					if(is_array($is_cancel) && $is_cancel[$rs->fields['mmid']][$v[0]]=='t') {
						$rec_lab_order_d[$j]['persentase_pengurang_tarif']=$persentase_potongan[$rs->fields['mmid']][$v[0]];
						$tarif_mcu += $rec_lab_order_d[$j]['harga_rujukan'] - (($persentase_potongan[$rs->fields['mmid']][$v[0]]/100) * $rec_lab_order_d[$j]['harga_rujukan']);
					} else {
						$tarif_mcu += $rec_lab_order_d[$j]['harga_rujukan'];
					}
					
					#echo $rs->fields['mmid'] . ' : ' .$base->dbGetOne("SELECT lpname FROM laboratory_param WHERE lpid = " . $v[0]) . ' = ' . $rec_lab_order_d[$j]['harga_rujukan'] . '<br>';
					
					$j++;
				}
			}		
			//
					
			//rad
			if($rs->fields['mmid']==9)
			{
				$rad=true;
				$rec_rad_order['create_id']=$rec_rad_order['modify_id']=$create;
				$rec_rad_order['perujuk_id']=$this->P['koor_dok'];
				#$rec_rad_order['is_valid']='t';            
				
				$rsid=unserialize($rs->fields['data']);
				$j=0;
				foreach($rsid as $k => $v)
				{
						$sql="SELECT tarif FROM mcu_paket_list WHERE rsid='{$v[0]}' AND mpdid={$rs->fields['mpdid']}";
						// data radiologi_order
						$rec_rad_order_d[$j]['rsid']=$v[0];
						$rec_rad_order_d[$j]['tarif']=$base->dbGetOne($sql);
						$rec_rad_order_d[$j]['is_mcu']='t';
						$rec_rad_order_d[$j]['tester_id']=$this->get_var('doctor_id_'.$this->_mmidAliases[$rs->fields['mmid']]);
						$rec_rad_order_d[$j]['create_id']=$rec_rad_order_d[$j]['modify_id']=$create;
						#echo 'rad: mmid = '.$rs->fields['mmid'] . ', rsid = ' . $v[0] . ' === ' . $persentase_potongan[$rs->fields['mmid']][$v[0]] . '<br>';
						
						if(is_array($is_cancel) && $is_cancel[$rs->fields['mmid']][$v[0]]=='t') {
							$rec_rad_order_d[$j]['persentase_pengurang_tarif']=$persentase_potongan[$rs->fields['mmid']][$v[0]];
							$tarif_mcu += $rec_rad_order_d[$j]['tarif'] - (($persentase_potongan[$rs->fields['mmid']][$v[0]]/100) * $rec_rad_order_d[$j]['tarif']);
						} else {
							$tarif_mcu += $rec_rad_order_d[$j]['tarif'];
						}
						
						#echo $rs->fields['mmid'] . ' : ' .$base->dbGetOne("SELECT jenis_periksa FROM radiologi_setup WHERE rsid = " . $v[0]) . ' = ' . $rec_rad_order_d[$j]['tarif'] . '<br>';
						
						$j++;
				}				  
			}
			//
			
			if($rs->fields['mmid']==0) // obgyn
			{
				$obg=true;				
				$rec_obg_order['tgl_tindakan'] = $tstamp;	
				$rec_obg_order['doctor_id'] = $this->get_var('doctor_id_'.$this->_mmidAliases[$rs->fields['mmid']]);				
				$rec_obg_order['modify_id'] = $rec_obg_order['create_id'] = $this->S['userdata']->pid;
				$rec_obg_order['modify_time'] = $rec_obg_order['create_time'] = $tstamp;					
				$rec_obg_order['jumlah'] = 1;
				$rec_obg_order['is_tub'] = 'n';
				$rec_obg_order['is_mcu'] = 't';		
				
				$sql_obg = "SELECT a.pttid as ptiid, a.tarif
							FROM mcu_paket_list a								 
							WHERE a.mpdid = (
											SELECT b.mpdid
											FROM mcu_paket a
												 JOIN mcu_paket_d b ON b.mpid=a.mpid
											WHERE a.mpid=$mpid AND b.mmid=0 AND a.is_active = 't' 
										  )";
				$rs_obg = $base->dbQuery($sql_obg);		
				while(!$rs_obg->EOF) {
					if(is_array($is_cancel) && $is_cancel[$rs->fields['mmid']][$rs_obg->fields['ptiid']]=='t') {						
						$tarif_mcu += $rs_obg->fields['tarif'] - (($persentase_potongan[$rs->fields['mmid']][$rs_obg->fields['ptiid']]/100) * $rs_obg->fields['tarif']);
					} else {
						$tarif_mcu += $rs_obg->fields['tarif'];
					}
					
					#echo $rs->fields['mmid'] . ' : ' .$base->dbGetOne("SELECT tdkname FROM poly_tdk_list WHERE ptiid = " . $rs_obg->fields['ptiid']) . ' = ' . $rs_obg->fields['tarif'] . '<br>';
					
					$rs_obg->moveNext();
				}
				
			}		
			//
			
			# Just For Kedoya Because Sysmex
			//lab : pap smear
			if($rs->fields['mmid']==31)
			{					
					#$rec_papsmear=$rec_papsmear_d
					$papsmear=true;
					$rec_papsmear['create_id']=$rec_papsmear['modify_id']=$create;
					$rec_papsmear['doctor_id']=$this->P['koor_dok'];
					$rec_papsmear['tester_id']=$this->get_var('doctor_id_'.$this->_mmidAliases[$rs->fields['mmid']]);
					
					#$sql="SELECT tarif FROM mcu_paket_list WHERE lpid='{$v[0]}' AND mpdid={$rs->fields['mpdid']}";
					$rec_papsmear_d['lpid']=323;#$v[0];
					$rec_papsmear_d['harga_rujukan']=0; #$base->dbGetOne($sql);
					$rec_papsmear_d['is_mcu']='t';
					$rec_papsmear_d['create_id']=$rec_papsmear_d['modify_id']=$create;			
					
					$sqlTarifPapSmear="SELECT tarif FROM mcu_paket_d WHERE mpdid={$rs->fields['mpdid']}";
					$harga_rujukan = $base->dbGetOne($sqlTarifPapSmear);
					if(is_array($is_cancel) && $is_cancel[$rs->fields['mmid']]=='t') {
						//$papsmear=false;
						$rec_papsmear_d['persentase_pengurang_tarif']=$persentase_potongan[$rs->fields['mmid']];
						$persentase_pengurang_tarif=$persentase_potongan[$rs->fields['mmid']];
						$tarif_mcu += $harga_rujukan - (($persentase_potongan[$rs->fields['mmid']]/100) * $harga_rujukan);
					} else {
						$tarif_mcu += $harga_rujukan;
					}
			}
			//
			
			# Just For Kedoya Because Sysmex
			//rad : usg abdomen
			if($rs->fields['mmid']==26)
			{
					#$rec_usg=$rec_usg_d
					$usg_abd=true;
					$rec_usg['create_id']=$rec_usg['modify_id']=$create;
					$rec_usg['perujuk_id']=$this->P['koor_dok'];		
					
					$rec_usg_d['rsid']=260;
					$rec_usg_d['tarif']=0;
					$rec_usg_d['is_mcu']='t';
					$rec_usg_d['tester_id']=$this->get_var('doctor_id_'.$this->_mmidAliases[$rs->fields['mmid']]);
					$rec_usg_d['create_id']=$rec_usg_d['modify_id']=$create;
					
					$sqlTarifPapSmear="SELECT tarif FROM mcu_paket_d WHERE mpdid={$rs->fields['mpdid']}";
					$harga_rujukan = $base->dbGetOne($sqlTarifPapSmear);
					if(is_array($is_cancel) && $is_cancel[$rs->fields['mmid']]=='t') {
						//$usg_abd=false;
						$rec_usg_d['persentase_pengurang_tarif']=$persentase_potongan[$rs->fields['mmid']];
						$persentase_pengurang_tarif=$persentase_potongan[$rs->fields['mmid']];
						$tarif_mcu += $harga_rujukan - (($persentase_potongan[$rs->fields['mmid']]/100) * $harga_rujukan);
					} else {
						$tarif_mcu += $harga_rujukan;
					}
			}
			//
			
			//rad : breast
			if($rs->fields['mmid']==33)
			{
					#$rec_usg=$rec_usg_d
					$breast=true;
					$rec_breast['create_id']=$rec_breast['modify_id']=$create;
					$rec_breast['perujuk_id']=$this->P['koor_dok'];		
					
					$rec_breast_d['rsid']=262;
					$rec_breast_d['tarif']=0;
					$rec_breast_d['is_mcu']='t';
					$rec_breast_d['tester_id']=$this->get_var('doctor_id_'.$this->_mmidAliases[$rs->fields['mmid']]);
					$rec_breast_d['create_id']=$rec_breast_d['modify_id']=$create;
					
					$sqlTarifBreast="SELECT tarif FROM mcu_paket_d WHERE mpdid={$rs->fields['mpdid']}";
					$harga_rujukan = $base->dbGetOne($sqlTarifBreast);
					if(is_array($is_cancel) && $is_cancel[$rs->fields['mmid']]=='t') {
						//$usg_abd=false;
						$rec_breast_d['persentase_pengurang_tarif']=$persentase_potongan[$rs->fields['mmid']];
						$persentase_pengurang_tarif=$persentase_potongan[$rs->fields['mmid']];
						$tarif_mcu += $harga_rujukan - (($persentase_potongan[$rs->fields['mmid']]/100) * $harga_rujukan);
					} else {
						$tarif_mcu += $harga_rujukan;
					}
			}
			//

			//rad : Carotis (2 sides)
			if($rs->fields['mmid']==34)
			{
					#$rec_usg=$rec_usg_d
					$carotis=true;
					$rec_carotis['create_id']=$rec_carotis['modify_id']=$create;
					$rec_carotis['perujuk_id']=$this->P['koor_dok'];		
					
					$rec_carotis_d['rsid']=336;
					$rec_carotis_d['tarif']=0;
					$rec_carotis_d['is_mcu']='t';
					$rec_carotis_d['tester_id']=$this->get_var('doctor_id_'.$this->_mmidAliases[$rs->fields['mmid']]);
					$rec_carotis_d['create_id']=$rec_carotis_d['modify_id']=$create;
					
					$sqlTarifCarotis="SELECT tarif FROM mcu_paket_d WHERE mpdid={$rs->fields['mpdid']}";
					$harga_rujukan = $base->dbGetOne($sqlTarifCarotis);
					if(is_array($is_cancel) && $is_cancel[$rs->fields['mmid']]=='t') {
						//$usg_abd=false;
						$rec_carotis_d['persentase_pengurang_tarif']=$persentase_potongan[$rs->fields['mmid']];
						$persentase_pengurang_tarif=$persentase_potongan[$rs->fields['mmid']];
						$tarif_mcu += $harga_rujukan - (($persentase_potongan[$rs->fields['mmid']]/100) * $harga_rujukan);
					} else {
						$tarif_mcu += $harga_rujukan;
					}
			}
			//
			
			//rad : Obstetric-Gynecology
			if($rs->fields['mmid']==35)
			{
					#$rec_usg=$rec_usg_d
					$obst=true;
					$rec_obst['create_id']=$rec_obst['modify_id']=$create;
					$rec_obst['perujuk_id']=$this->P['koor_dok'];		
					
					$rec_obst_d['rsid']=337;
					$rec_obst_d['tarif']=0;
					$rec_obst_d['is_mcu']='t';
					$rec_obst_d['tester_id']=$this->get_var('doctor_id_'.$this->_mmidAliases[$rs->fields['mmid']]);
					$rec_obst_d['create_id']=$rec_obst_d['modify_id']=$create;
					
					$sqlTarifObst="SELECT tarif FROM mcu_paket_d WHERE mpdid={$rs->fields['mpdid']}";
					$harga_rujukan = $base->dbGetOne($sqlTarifObst);
					if(is_array($is_cancel) && $is_cancel[$rs->fields['mmid']]=='t') {
						//$usg_abd=false;
						$rec_obst_d['persentase_pengurang_tarif']=$persentase_potongan[$rs->fields['mmid']];
						$persentase_pengurang_tarif=$persentase_potongan[$rs->fields['mmid']];
						$tarif_mcu += $harga_rujukan - (($persentase_potongan[$rs->fields['mmid']]/100) * $harga_rujukan);
					} else {
						$tarif_mcu += $harga_rujukan;
					}
			}
			//

			if($rs->fields['mmid']==36) // UROFLOWMETRI
			{
				$uro=true;				
				$rec_uro_order['tgl_tindakan'] = $tstamp;	
				$rec_uro_order['doctor_id'] = $this->get_var('doctor_id_'.$this->_mmidAliases[$rs->fields['mmid']]);				
				$rec_uro_order['modify_id'] = $rec_uro_order['create_id'] = $this->S['userdata']->pid;
				$rec_uro_order['modify_time'] = $rec_uro_order['create_time'] = $tstamp;					
				$rec_uro_order['jumlah'] = 1;
				$rec_uro_order['is_tub'] = 'n';
				$rec_uro_order['is_mcu'] = 't';		
				
				$sql_uro = "SELECT a.pttid as ptiid, a.tarif
							FROM mcu_paket_list a								 
							WHERE a.mpdid = (
											SELECT b.mpdid
											FROM mcu_paket a
												 JOIN mcu_paket_d b ON b.mpid=a.mpid
											WHERE a.mpid=$mpid AND b.mmid=36 AND a.is_active = 't' 
										  )";
				$rs_uro = $base->dbQuery($sql_uro);		
				while(!$rs_uro->EOF) {
					if(is_array($is_cancel) && $is_cancel[$rs->fields['mmid']][$rs_uro->fields['ptiid']]=='t') {						
						$tarif_mcu += $rs_uro->fields['tarif'] - (($persentase_potongan[$rs->fields['mmid']][$rs_uro->fields['ptiid']]/100) * $rs_uro->fields['tarif']);
					} else {
						$tarif_mcu += $rs_uro->fields['tarif'];
					}
					
					#echo $rs->fields['mmid'] . ' : ' .$base->dbGetOne("SELECT tdkname FROM poly_tdk_list WHERE ptiid = " . $rs_uro->fields['ptiid']) . ' = ' . $rs_uro->fields['tarif'] . '<br>';
					
					$rs_uro->moveNext();
				}
				
			}		
			//
			
			$i++;
			$rs->moveNext();
		}		
		
		// Silent mode on any errors.
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		$ok=false;

		$base->db->startTrans();
		if ($mode == 'insert')// Insert mode.
		{
			// {{{ insert into regpatient
			// Build insert SQL command for table regpatient.
			$sql = "SELECT * FROM regpatient WHERE 1=2";
			$res =& $base->dbQuery($sql);
			$sql = $base->db->getInsertSQL($res,$rec_regpatient);
			$ok = $base->dbquery($sql);			
			if($ok)
			{
				// Gets next insert id (regpid) for regpatient table.
				$sql = "SELECT currval('regpatient_regpid_seq'::text)";
				$newregpid = $base->dbGetOne($sql);
			}

			// {{{ insert into mcu_pasien
			// Build insert SQL command for table mcu_pasien.
			$rec_mcu_pasien['regpid'] = $newregpid;            

			$sql = 'SELECT * FROM mcu_pasien WHERE 1=2';
			$res =& $base->dbQuery($sql);
			$sql = $base->db->getInsertSQL($res, $rec_mcu_pasien);            
			if($ok) $ok = $base->dbquery($sql);
						
			// INSERT TAGIHAN ke bill_patient_row
			$sql = "SELECT currval('mcu_pasien_mpaid_seq'::text)";
						$newmpaid = $base->dbGetOne($sql);
			
			$sql = "SELECT * FROM mcu_paket WHERE mpid=".$mpid;
			$rs_mp = $base->dbQuery($sql);
						
			$rec_bpr['regpid'] = $newregpid;
			$rec_bpr['bphid'] = 32;
			$rec_bpr['bill_id'] = $newmpaid;
			#$rec_bpr['amount'] = $rs_mp->fields['tarif'];
			$rec_bpr['amount'] = $tarif_mcu;
			$rec_bpr['numcount'] = 1;
			$rec_bpr['description'] = $rs_mp->fields['paket_name']."(MCU)";
			$rec_bpr['modify_id'] = $this->S['userdata']->login_id;
			$rec_bpr['create_id'] = $this->S['userdata']->login_id;
			#$rec_bpr['real_amount'] = $rs_mp->fields['tarif'];
			$rec_bpr['real_amount'] = $tarif_mcu;
			$rec_bpr['paket_id'] = $mpid;
			
			# Account
			$coaid_header = $rs_mp->fields['coaid'];;
			$rec_bpr['coaid'] = $coaid_header;
						
			$sql = "SELECT * FROM bill_patient_row WHERE 1=2";
			$rs_bpr = $base->dbQuery($sql);
			$sqli = $base->db->getInsertSql($rs_bpr,$rec_bpr);
			$ok = $base->dbQuery($sqli);			
			// }}}
      
			//{{{ insert into mcu_dokter
			$sql="SELECT * FROM mcu_dokter WHERE 1=2";   
			$rs=$base->dbquery($sql);
            
			foreach($rec_mcu_dok as $k=>$v)
			{
				if(!$ok) break;
				$rec_mcu_dok[$k]['regpid']=$newregpid;
				$rec_mcu_dok[$k]['mpaid']=$newmpaid;
				$sql = $base->db->getInsertSQL($rs, $rec_mcu_dok[$k]);
				$ok = $base->dbquery($sql);
				 #echo $sql.'<br><br>';
			}
			//}}}
						
			//{{{ INSERT into mcu_firm
			$ifirm_id = $this->get_var('ifirm_id');
			if($ifirm_id!='')
			{
				$sql = "SELECT mcfid FROM mcu_firm WHERE ifirm_id=".$ifirm_id." AND is_closed='f'";
				$mcfid = $base->dbGetOne($sql);
				if($mcfid!='')
				{
					$rec_mcf['mcfid'] = $mcfid;
					$rec_mcf['regpid'] = $newregpid;
					$sql = "SELECT * FROM mcu_firm_d WHERE 1=2";
					$rs  = $base->dbquery($sql);
					$sql = $base->db->getInsertSQL($rs, $rec_mcf);
					$ok  = $base->dbquery($sql);
					#echo $sql.'<br><br>';
				}
			}
			//}}}
            
			if($lab && $ok)
			{
				// {{{ insert into lab_order_chem
		 
				// Build insert SQL command for tabel lab_order_chem.
				$rec_lab_order['regpid'] = $newregpid;				
				$rec_lab_order['mpaid'] = $newmpaid;

				$sql = 'SELECT * FROM laboratory_order_chem WHERE 1 = 2';
				$res =& $base->dbQuery($sql);
				$sql = $base->db->getInsertSQL($res, $rec_lab_order);
				$ok = $base->dbquery($sql);
				#echo $sql.'<br><br>';
				if($ok)
				{
					// Gets next insert id (locid) for lab_order_chem table).
					$sql = "SELECT currval('laboratory_order_chem_locid_seq'::text)";
					$newlocid = $base->dbGetOne($sql);
				}
				// }}}
            
				// {{{ insert into lab_order_chem_detail
				// Build insert SQL command for table lab_order_chem_detail.
				$sql = 'SELECT * FROM laboratory_order_chem_detail WHERE 1 = 2';
				$res =& $base->dbQuery($sql);
              
				foreach($rec_lab_order_d as $k=>$v)
				{					
					# jika ada cancel salah satu tindakan di lab
					#if($is_cancel[8][$rec_lab_order_d[$k]['lpid']]<>'t') {							
					//if((!$is_cancel && empty($is_cancel)) || ($is_cancel && is_array($is_cancel) && $is_cancel[8][$rec_lab_order_d[$k]['lpid']]<>'t')) {							
							if(!$ok)break;
							$rec_lab_order_d[$k]['locid'] = $newlocid;
							$rec_lab_order_d[$k]['is_bill'] = 't';
							$rec_lab_order_d[$k]['mpaid'] = $newmpaid;
							$sql = $base->db->getInsertSQL($res,$rec_lab_order_d[$k]);                
							$ok = $base->dbquery($sql);
							
							//ini untuk anak2 nya
							if($rec_lab_order_d[$k]['lpid'] != '')
							{
								$sql_child = "select * from laboratory_param_detail a, laboratory_param b where a.lpid = b.lpid and a.lpid_parent = ".$rec_lab_order_d[$k]['lpid'];
								$rs_child = $base->dbquery($sql_child);
								while(!$rs_child->EOF)
								{
									$sqli = "INSERT INTO laboratory_order_chem_detail(locid,lpid_parent,lpid,modify_id,create_id,harga_rujukan,is_cito,is_bill,mpaid) 
													 VALUES($newlocid,".$rec_lab_order_d[$k]['lpid'].",".$rs_child->fields['lpid'].",
																	".$this->S['userdata']->pid.",".$this->S['userdata']->pid.",0,false,false,".$newmpaid.")";
									$ok = $base->dbquery($sqli);
									if(!$ok) break;
									$rs_child->moveNext();
								}
							}
					//}
					#echo $sql.'<br><br>';
				}
				// }}}
				
				//insert into note_patient
        $note['locid'] = $newlocid;
        $note['regpid'] = $newregpid;
				$note['pid'] = $pid;
				$note['src'] = 'laboratorium';
				$note['description'] = 'Order Laboratorium';
        $note['create_id'] = $note['modify_id'] = $create;
				
				$cek_ada_konfirmasi = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'laboratori_confirm'");		
				if($cek_ada_konfirmasi == 'f') { # AUTO CONFIRM
					$recConfirm['is_valid'] = 't';
					$sql = "select * from laboratory_order_chem where locid = $newlocid";
					$rs = $base->dbquery($sql);
					$sqli = $base->db->getUpdateSql($rs,$recConfirm);	
					if($ok) $ok = $base->dbquery($sqli);
					
					$note['is_closed'] = 't';
				}	else {
					$note['is_closed'] = 'f';
				}	
				
				$sql = "select * from note_patient where 1=2";
				$rs  = $base->dbQuery($sql);
				$sqli = $base->db->getInsertSql($rs,$note);
				if($ok) $ok = $base->dbquery($sqli);
			}
			
			if($rad && $ok)
			{
				// {{{ insert radiologi_order_mst
											
				// Build insert SQL command for table radiologi_order_mst.
				$rec_rad_order['regpid'] = $newregpid;
				$rec_rad_order['mpaid'] = $newmpaid;
				$sql = 'SELECT * FROM radiologi_order_mst WHERE 1=2';
				$res =& $base->dbQuery($sql);
				$sql = $base->db->getInsertSQL($res, $rec_rad_order);              
				$ok = $base->dbquery($sql);
				#echo $sql.'<br><br>';
				if($ok)
				{
					// Gets next insert id (romid) for radiologi_order_mst.
					$sql = "SELECT currval('radiologi_order_mst_romid_seq'::text)";
					$newromid = $base->dbgetOne($sql);
				}
				// }}}

				// {{{ insert into radiologi_order              
				// Build insert SQL command for table radiologi_order.
				$sql = 'SELECT * FROM radiologi_order WHERE 1=2';
				$res =& $base->dbQuery($sql);
		
				foreach($rec_rad_order_d as $k=>$v)
				{
					# jika ada cancel salah satu tindakan di lab
					#if($is_cancel[9][$rec_rad_order_d[$k]['rsid']]<>'t') {
					//if((!$is_cancel && empty($is_cancel)) || ($is_cancel && is_array($is_cancel) && $is_cancel[9][$rec_rad_order_d[$k]['rsid']]<>'t')) {
							if(!$ok)break;
							$rec_rad_order_d[$k]['romid'] = $newromid;
							$rec_rad_order_d[$k]['regpid'] = $newregpid;
							$rec_rad_order_d[$k]['hcid']=0;
							$rec_rad_order_d[$k]['tester_id']=$this->get_var('rujuk_id');
							$rec_rad_order_d[$k]['mpaid']=$newmpaid;
							//echo "TESTER = ". $this->P['doctor_id'];
							$sql = $base->db->getInsertSQL($res,$rec_rad_order_d[$k]);
							$ok = $base->dbquery($sql);
							if(!$ok) break;
							#echo $sql.'<br><br>';
					//}
				}            
				// }}}	
				
				# Di pakai jika tidak ada konfirmasi tindakan
				$cek_ada_konfirmasi = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'radiologi_confirm'");
				if($cek_ada_konfirmasi == 'f') {
					$recConfirm['is_valid'] = 't';
					$sql = "select * from radiologi_order_mst where romid = $newromid";
					$rs = $base->dbquery($sql);
					$sqli = $base->db->getUpdateSql($rs,$recConfirm);
					if ($ok) $ok = $base->dbQuery($sqli);
					$data['is_closed'] = 't';
				}else{					
					$data['is_closed'] = 'f';
				}
				
				//insert into note_patient
				$data['pid'] = $pid;
				$data['create_id'] = $data['modify_id'] = $this->S['userdata']->pid;
				$data['src'] = 'Radiologi';
				$data['description'] = 'Radiologi Test Order';
				$data['regpid'] = $newregpid;
				$data['romid'] = $newromid;
				
				$sql = 'SELECT * FROM note_patient WHERE 1=2';
				$rs  = $base->dbQuery($sql);
				$sql = $base->db->getInsertSql($rs, $data);
				if($ok) $ok = $base->dbQuery($sql);
			}
			
			// ini adalah obgyn
			if($obg && $ok) 
			{
				if(!$ok) break;
				$sql_obg = "SELECT b.pttid, a.pttid as ptiid
							FROM mcu_paket_list a
								 JOIN poly_tdk_tarif b ON b.ptiid=a.pttid AND b.ttid = 1 AND b.fgid = 1 AND b.hcid = 0
							WHERE a.mpdid = (
											SELECT b.mpdid
											FROM mcu_paket a
												 JOIN mcu_paket_d b ON b.mpid=a.mpid
											WHERE a.mpid=$mpid AND b.mmid=0
										  )";
				$rs_obg = $base->dbQuery($sql_obg);
				
				$sql = 'SELECT * FROM patient_tindakan WHERE 1=2';
              	$res =& $base->dbQuery($sql);
			  
				while(!$rs_obg->EOF) {
					$rec_obg_order['pttid'] = $rs_obg->fields['pttid'];
					$rec_obg_order['ptiid'] = $rs_obg->fields['ptiid'];
					$rec_obg_order['regpid'] = $newregpid;
					$rec_obg_order['mpaid']=$newmpaid;
					if(is_array($is_cancel) && $is_cancel[0][$rs_obg->fields['ptiid']]=='t') $rec_obg_order['persentase_pengurang_tarif']=$persentase_potongan[0][$rs_obg->fields['ptiid']];	
					
					$sql = $base->db->getInsertSQL($res,$rec_obg_order);
          $ok = $base->dbquery($sql);
					if(!$ok) break;
					#echo $sql.'<br><br>';
					$rs_obg->moveNext();
				}
			}
			
			// ini adalah pap smear: just for kedoya
			if($papsmear && $ok)
			{
					#$rec_papsmear=$rec_papsmear_d
					$rec_papsmear['regpid'] = $newregpid;				
					$rec_papsmear['mpaid'] = $newmpaid;
	
					$sql = 'SELECT * FROM laboratory_order_chem WHERE 1 = 2';
					$res =& $base->dbQuery($sql);
					$sql = $base->db->getInsertSQL($res, $rec_papsmear);
					$ok = $base->dbquery($sql);
					#echo $sql.'<br><br>';
					if($ok)
					{
						// Gets next insert id (locid) for lab_order_chem table).
						$sql = "SELECT currval('laboratory_order_chem_locid_seq'::text)";
						$newlocidPapSmear = $base->dbGetOne($sql);
					}
					
					$sql = 'SELECT * FROM laboratory_order_chem_detail WHERE 1 = 2';
					$res =& $base->dbQuery($sql);
					
					$rec_papsmear_d['locid'] = $newlocidPapSmear;
					$rec_papsmear_d['is_bill'] = 't';
					$rec_papsmear_d['mpaid'] = $newmpaid;
					$sql = $base->db->getInsertSQL($res,$rec_papsmear_d);                
					if($ok) $ok = $base->dbquery($sql);					
					
					//insert into note_patient
					$note['locid'] = $newlocidPapSmear;
					$note['regpid'] = $newregpid;
					$note['pid'] = $pid;
					$note['src'] = 'laboratorium';
					$note['description'] = 'Order Laboratorium';
					$note['create_id'] = $note['modify_id'] = $create;
					
					$cek_ada_konfirmasi = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'laboratori_confirm'");		
					if($cek_ada_konfirmasi == 'f') { # AUTO CONFIRM
						$recConfirm['is_valid'] = 't';
						$sql = "select * from laboratory_order_chem where locid = $newlocidPapSmear";
						$rs = $base->dbquery($sql);
						$sqli = $base->db->getUpdateSql($rs,$recConfirm);	
						if($ok) $ok = $base->dbquery($sqli);
						
						$note['is_closed'] = 't';
					}	else {
						$note['is_closed'] = 'f';
					}	
					
					$sql = "select * from note_patient where 1=2";
					$rs  = $base->dbQuery($sql);
					$sqli = $base->db->getInsertSql($rs,$note);
					if($ok) $ok = $base->dbquery($sqli);
			}
			
			// ini adalah usg abdomen: just for kedoya
			if($usg_abd && $ok)
			{
					$rec_usg['regpid'] = $newregpid;
					$rec_usg['mpaid'] = $newmpaid;
					$sql = 'SELECT * FROM radiologi_order_mst WHERE 1=2';
					$res =& $base->dbQuery($sql);
					$sql = $base->db->getInsertSQL($res, $rec_usg);              
					$ok = $base->dbquery($sql);
					
					if($ok)
					{
						// Gets next insert id (romid) for radiologi_order_mst.
						$sql = "SELECT currval('radiologi_order_mst_romid_seq'::text)";
						$newromidUSG = $base->dbgetOne($sql);
					}
					
					$sql = 'SELECT * FROM radiologi_order WHERE 1=2';
					$res =& $base->dbQuery($sql);
					
					$rec_usg_d['romid'] = $newromidUSG;
					$rec_usg_d['regpid'] = $newregpid;
					$rec_usg_d['hcid']=0;
					$rec_usg_d['tester_id']=$this->get_var('rujuk_id');
					$rec_usg_d['mpaid']=$newmpaid;
					
					$sql = $base->db->getInsertSQL($res, $rec_usg_d);
					if($ok) $ok = $base->dbquery($sql);
					
					# Di pakai jika tidak ada konfirmasi tindakan
					$cek_ada_konfirmasi = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'radiologi_confirm'");
					if($cek_ada_konfirmasi == 'f') {
						$recConfirm['is_valid'] = 't';
						$sql = "select * from radiologi_order_mst where romid = $newromidUSG";
						$rs = $base->dbquery($sql);
						$sqli = $base->db->getUpdateSql($rs, $recConfirm);
						if ($ok) $ok = $base->dbQuery($sqli);
						$data['is_closed'] = 't';
					}else{					
						$data['is_closed'] = 'f';
					}
					
					//insert into note_patient
					$data['pid'] = $pid;
					$data['create_id'] = $data['modify_id'] = $this->S['userdata']->pid;
					$data['src'] = 'Radiologi';
					$data['description'] = 'Radiologi Test Order';
					$data['regpid'] = $newregpid;
					$data['romid'] = $newromid;
					
					$sql = 'SELECT * FROM note_patient WHERE 1=2';
					$rs  = $base->dbQuery($sql);
					$sql = $base->db->getInsertSql($rs, $data);
					if($ok) $ok = $base->dbQuery($sql);					
			}
			
			// ini adalah breast: just for kedoya
			if($breast && $ok)
			{
					$rec_breast['regpid'] = $newregpid;
					$rec_breast['mpaid'] = $newmpaid;
					$sql = 'SELECT * FROM radiologi_order_mst WHERE 1=2';
					$res =& $base->dbQuery($sql);
					$sql = $base->db->getInsertSQL($res, $rec_breast);              
					$ok = $base->dbquery($sql);
					
					if($ok)
					{
						// Gets next insert id (romid) for radiologi_order_mst.
						$sql = "SELECT currval('radiologi_order_mst_romid_seq'::text)";
						$newromidBreast = $base->dbgetOne($sql);
					}
					
					$sql = 'SELECT * FROM radiologi_order WHERE 1=2';
					$res =& $base->dbQuery($sql);
					
					$rec_breast_d['romid'] = $newromidBreast;
					$rec_breast_d['regpid'] = $newregpid;
					$rec_breast_d['hcid']=0;
					$rec_breast_d['tester_id']=$this->get_var('rujuk_id');
					$rec_breast_d['mpaid']=$newmpaid;
					
					$sql = $base->db->getInsertSQL($res, $rec_breast_d);
					if($ok) $ok = $base->dbquery($sql);
					
					# Di pakai jika tidak ada konfirmasi tindakan
					$cek_ada_konfirmasi = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'radiologi_confirm'");
					if($cek_ada_konfirmasi == 'f') {
						$recConfirm['is_valid'] = 't';
						$sql = "select * from radiologi_order_mst where romid = $newromidBreast";
						$rs = $base->dbquery($sql);
						$sqli = $base->db->getUpdateSql($rs, $recConfirm);
						if ($ok) $ok = $base->dbQuery($sqli);
						$data['is_closed'] = 't';
					}else{					
						$data['is_closed'] = 'f';
					}
					
					//insert into note_patient
					$data['pid'] = $pid;
					$data['create_id'] = $data['modify_id'] = $this->S['userdata']->pid;
					$data['src'] = 'Radiologi';
					$data['description'] = 'Radiologi Test Order';
					$data['regpid'] = $newregpid;
					$data['romid'] = $newromid;
					
					$sql = 'SELECT * FROM note_patient WHERE 1=2';
					$rs  = $base->dbQuery($sql);
					$sql = $base->db->getInsertSql($rs, $data);
					if($ok) $ok = $base->dbQuery($sql);					
			}

			// ini adalah Carotis (2 sides): just for kedoya
			if($carotis && $ok)
			{
					$rec_carotis['regpid'] = $newregpid;
					$rec_carotis['mpaid'] = $newmpaid;
					$sql = 'SELECT * FROM radiologi_order_mst WHERE 1=2';
					$res =& $base->dbQuery($sql);
					$sql = $base->db->getInsertSQL($res, $rec_carotis);              
					$ok = $base->dbquery($sql);
					
					if($ok)
					{
						// Gets next insert id (romid) for radiologi_order_mst.
						$sql = "SELECT currval('radiologi_order_mst_romid_seq'::text)";
						$newromidCarotis = $base->dbgetOne($sql);
					}
					
					$sql = 'SELECT * FROM radiologi_order WHERE 1=2';
					$res =& $base->dbQuery($sql);
					
					$rec_carotis_d['romid'] = $newromidCarotis;
					$rec_carotis_d['regpid'] = $newregpid;
					$rec_carotis_d['hcid']=0;
					$rec_carotis_d['tester_id']=$this->get_var('rujuk_id');
					$rec_carotis_d['mpaid']=$newmpaid;
					
					$sql = $base->db->getInsertSQL($res, $rec_carotis_d);
					if($ok) $ok = $base->dbquery($sql);
					
					# Di pakai jika tidak ada konfirmasi tindakan
					$cek_ada_konfirmasi = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'radiologi_confirm'");
					if($cek_ada_konfirmasi == 'f') {
						$recConfirm['is_valid'] = 't';
						$sql = "select * from radiologi_order_mst where romid = $newromidCarotis";
						$rs = $base->dbquery($sql);
						$sqli = $base->db->getUpdateSql($rs, $recConfirm);
						if ($ok) $ok = $base->dbQuery($sqli);
						$data['is_closed'] = 't';
					}else{					
						$data['is_closed'] = 'f';
					}
					
					//insert into note_patient
					$data['pid'] = $pid;
					$data['create_id'] = $data['modify_id'] = $this->S['userdata']->pid;
					$data['src'] = 'Radiologi';
					$data['description'] = 'Radiologi Test Order';
					$data['regpid'] = $newregpid;
					$data['romid'] = $newromid;
					
					$sql = 'SELECT * FROM note_patient WHERE 1=2';
					$rs  = $base->dbQuery($sql);
					$sql = $base->db->getInsertSql($rs, $data);
					if($ok) $ok = $base->dbQuery($sql);					
			}
			
			// ini adalah Obstetric-Gynecology: just for kedoya
			if($obst && $ok)
			{
					$rec_obst['regpid'] = $newregpid;
					$rec_obst['mpaid'] = $newmpaid;
					$sql = 'SELECT * FROM radiologi_order_mst WHERE 1=2';
					$res =& $base->dbQuery($sql);
					$sql = $base->db->getInsertSQL($res, $rec_obst);              
					$ok = $base->dbquery($sql);
					
					if($ok)
					{
						// Gets next insert id (romid) for radiologi_order_mst.
						$sql = "SELECT currval('radiologi_order_mst_romid_seq'::text)";
						$newromidObst = $base->dbgetOne($sql);
					}
					
					$sql = 'SELECT * FROM radiologi_order WHERE 1=2';
					$res =& $base->dbQuery($sql);
					
					$rec_obst_d['romid'] = $newromidObst;
					$rec_obst_d['regpid'] = $newregpid;
					$rec_obst_d['hcid']=0;
					$rec_obst_d['tester_id']=$this->get_var('rujuk_id');
					$rec_obst_d['mpaid']=$newmpaid;
					
					$sql = $base->db->getInsertSQL($res, $rec_obst_d);
					if($ok) $ok = $base->dbquery($sql);
					
					# Di pakai jika tidak ada konfirmasi tindakan
					$cek_ada_konfirmasi = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'radiologi_confirm'");
					if($cek_ada_konfirmasi == 'f') {
						$recConfirm['is_valid'] = 't';
						$sql = "select * from radiologi_order_mst where romid = $newromidObst";
						$rs = $base->dbquery($sql);
						$sqli = $base->db->getUpdateSql($rs, $recConfirm);
						if ($ok) $ok = $base->dbQuery($sqli);
						$data['is_closed'] = 't';
					}else{					
						$data['is_closed'] = 'f';
					}
					
					//insert into note_patient
					$data['pid'] = $pid;
					$data['create_id'] = $data['modify_id'] = $this->S['userdata']->pid;
					$data['src'] = 'Radiologi';
					$data['description'] = 'Radiologi Test Order';
					$data['regpid'] = $newregpid;
					$data['romid'] = $newromid;
					
					$sql = 'SELECT * FROM note_patient WHERE 1=2';
					$rs  = $base->dbQuery($sql);
					$sql = $base->db->getInsertSql($rs, $data);
					if($ok) $ok = $base->dbQuery($sql);					
			}

			// ini adalah UROFLOWMETRI
			if($uro && $ok) 
			{
				if(!$ok) break;
				$sql_uro = "SELECT b.pttid, a.pttid as ptiid
							FROM mcu_paket_list a
								 JOIN poly_tdk_tarif b ON b.ptiid=a.pttid AND b.ttid = 1 AND b.fgid = 1 AND b.hcid = 0
							WHERE a.mpdid = (
											SELECT b.mpdid
											FROM mcu_paket a
												 JOIN mcu_paket_d b ON b.mpid=a.mpid
											WHERE a.mpid=$mpid AND b.mmid=36
										  )";
				$rs_uro = $base->dbQuery($sql_uro);
				
				$sql = 'SELECT * FROM patient_tindakan WHERE 1=2';
              	$res =& $base->dbQuery($sql);
			  
				while(!$rs_uro->EOF) {
					$rec_uro_order['pttid'] = $rs_uro->fields['pttid'];
					$rec_uro_order['ptiid'] = $rs_uro->fields['ptiid'];
					$rec_uro_order['regpid'] = $newregpid;
					$rec_uro_order['mpaid']=$newmpaid;
					if(is_array($is_cancel) && $is_cancel[0][$rs_uro->fields['ptiid']]=='t') $rec_uro_order['persentase_pengurang_tarif']=$persentase_potongan[0][$rs_uro->fields['ptiid']];	
					
					$sql = $base->db->getInsertSQL($res,$rec_uro_order);
          $ok = $base->dbquery($sql);
					if(!$ok) break;
					#echo $sql.'<br><br>';
					$rs_uro->moveNext();
				}
			}
			
			/*-----------------------DEBUG-----------------------*/
			if($base->db->debug)
			{
				$base->db->rollBackTrans();
				die('END OF DEBUG');
			}
			/*-----------------------DEBUG------------------------*/
			
			// freeing memory.
			unset($rec_regpatient);
			unset($rec_mcu_pasien);
			unset($rec_mcu_dok);
			unset($rec_lab_order);
			unset($rec_lab_order_d);
			unset($rec_rad_order);
			unset($rec_rad_order_d);
			unset($rec_obg_order);
			
			if($ok)
				$base->db->commitTrans();
			else {
				$base->db->rollBackTrans();				
				die('<script language="javascript">
								alert(\'Gagal disimpan. Cek tarif.\');
								window.location.replace(\'?mod=patient_admit_mcu&is_perj=f&pid='.$pid.'&'.MYSID.'\');
						</script>');
			}
			$base->kcfg['soft_error'] = false;

			// Sets redirect URL.
			$url = "http://".$_SERVER['HTTP_HOST'].$_SERVER['PHP_SELF'].
						 "?mod=patient_view_admit&pid=$pid&regpid=$newregpid&".
						 MYSID;
		}

		
		#var_dump($base->db->completeTrans());
		
		// {{{ SQL execution.
		// All sql commands execution complete successfully, commit transaction.
		// Then redirect to view administration detail.
		if ($base->db->completeTrans())        
		{
				$base->db->CommitTrans();	
        //GUN: write sysmex files
        if($lab && $ok)
        {
          $this->_write_sysmax_file($base, $newlocid, 'NW');
        }			
				
				if($papsmear && $ok)
        {
          $this->_write_sysmax_file($base, $newlocidPapSmear, 'NW');
        }
		}
		else// One sql execution error, rollback transaction.
		{
			 $base->db->RollbackTrans();
			 $this->page_msg = $base->getLang('DB Error : ') . $sql . ' ' .
													$base->db->errormsg();
			 #die('---------------------------------------------'.$sql);
		}
		
		die("<script language='javascript'>window.parent.location.replace('?mod=patient_ops_select_diagnosa&page=registration&pid=".$pid."&regpid=".$newregpid."&".MYSID."');</script>");
	
     // }}}
	}


}
?>
