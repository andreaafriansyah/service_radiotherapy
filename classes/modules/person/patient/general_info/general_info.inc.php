<?php

/***************************
@ Yuniar Kurniawan
@ 18 September 2007
***************************/


Base::loadClass('dateparse');
class general_info extends patient
{
  
    var $modname = 'general_info';
    var $errmsg = '';
	
    function general_info(&$base, $submenu="")
    {
        if (!defined("BASE_LOADED")) die("General Info : base class not loaded");

        //run parent's constructor
        parent::Modules();

        if (method_exists($this,"sub_$submenu")) {
            $func = "sub_$submenu";
            $this->$func($base);
        } else {
            htmldie("general info: no submenu '$submenu' function");
        }
        return $this;

    }
  
    
    function sub_controller(&$base)
    {
        $submenu = $this->get_var('cmd');
        if (method_exists($this,"sub_$submenu") &&
            (!eregi('controller',$submenu)))
        {
            $func = "sub_$submenu";
            $this->$func($base);
        } else {
            return $this->sub_list_general_info($base);
        }
    }

    //last modif icep 280513
	function sub_list_general_info($base)/*{{{*/
	{
		$tpl=$base->_get_tpl('general_list_input.html');
		$tpl->defineDynamicBlock('row');		
		$regpid=$this->get_var('regpid');
	
		//Rio :Thu Jan 14 10:33:34 WIT 2010 : Block untuk pasien yg belum teregistrasi (tdk ada regpid)
		if($regpid==0 || $regpid=='')
                {
                        die("<h3><center><br><br><font color=red><b>".$base->getLang('Silahkan pilih nomor kunjungan terlebih dahulu. Klik tombol patient\'s visit list')."<BR></b></font><br><br></center></h3>");
                }
		
		$sql="SELECT A.*, TO_CHAR(A.first_date_haid,'DD-MM-YYYY') as first_date, TO_CHAR(A.last_date_haid,'DD-MM-YYYY') as last_date, TO_CHAR(A.next_vaccination,'DD-MM-YYYY') as nextvacc
				FROM general A WHERE A.regpid='$regpid'";
		$rs=$base->dbquery($sql);
		
		$vsex = $base->dbGetOne("SELECT sex FROM person WHERE pid=(SELECT DISTINCT pid FROM regpatient WHERE regpid=$regpid)");
		
		if($rs->fields['genid']=='')
			$genid=-1;
		else
			$genid=$rs->fields['genid'];
			
			
		if($rs->fields['alergi']=='t'){
			$tpl->assign(array('CHK1'=>'CHECKED','chk2'=>''));
			$vshow = '';
		}else{
			$vshow = 'none';
			$tpl->assign(array('chk2'=>'CHECKED','CHK1'=>''));
		}
        
        //start icep
        //*
        //($rs->fields['is_anak']=='t')? $vacc_anak = $rs->fields['vaccination']: $vacc_dewasa='';
        //($rs->fields['is_anak']=='f')? $vacc_anak = '': $vacc_dewasa = $rs->fields['vaccination'];
        //echo $rs->fields['vaccination'];
        $vacc_anak = trim($rs->fields['vaccination']);
        $sql = "SELECT vaccination as name, vaccination as val FROM vaccination WHERE is_anak IS TRUE ORDER BY vacid ASC";
		$rs_vacc = $base->dbquery($sql);
		$cb_vacc_anak = $rs_vacc->getMenu2('vacc_anak',$vacc_anak,true,false,0,'id="vacc_anak" class="textbox" style="display:{DISP_ISANAK1}"');
        $vacc_dewasa = trim($rs->fields['vaccination']);
        $sql = "SELECT vaccination as name, vaccination as val FROM vaccination WHERE is_dewasa IS TRUE ORDER BY vacid ASC";
		$rs_vacc = $base->dbquery($sql);
		$cb_vacc_dewasa = $rs_vacc->getMenu2('vacc_dewasa',$vacc_dewasa,true,false,0,'id="vacc_dewasa" class="textbox" style="display:{DISP_ISANAK2}"');
		//*/
        //end icep
		
		$tpl->assign(array(
			'alergi1'=>($rs->fields['alergi']=='t')?$base->getLang('Ya'):$base->getLang('Tidak'),
			'weight1'=>$rs->fields['weight']*1000,
			'height_21'=>$rs->fields['height'],
			'bmi1'=>$rs->fields['bmi'],
			'bp1'=>$rs->fields['bp'],
			'pr1'=>$rs->fields['pr'],
			'rr1'=>$rs->fields['rr'],
			'temperature1'=>$rs->fields['temperatur'],
			'obat_alergi1'=>$rs->fields['obt_alergi'],
			'head_circumference'=>$rs->fields['head_circumference'],
			
			'alergi'=>$rs->fields['alergi'],
			'weight'=>$rs->fields['weight']*1000,
			'height_2'=>$rs->fields['height'],
			'bmi'=>$rs->fields['bmi'],
			'bp'=>$rs->fields['bp'],
			'pr'=>$rs->fields['pr'],
			'rr'=>$rs->fields['rr'],
			'temperature'=>$rs->fields['temperatur'],
			'obat_alergi'=>$rs->fields['obt_alergi'],
			'vnextvacc'	=>$rs->fields['nextvacc'],	
			'vvacctype'	=>$rs->fields['vaccination'],
			'vketerangan_alergi' => $rs->fields['ket_alergi'],
			'vket_alergi'	=> $rs->fields['ket_alergi'],
			
			'Berat_Badan'=>$base->getLang('Berat Badan'),
			'Tinggi_Badan'=>$base->getLang('Tinggi Badan'),
			'BMI'=>$base->getLang('BMI'),
			'B/P'=>$base->getLang('Tekanan Darah'),
			'PR/Min'=>$base->getLang('Nadi'),
			'RR'=>$base->getLang('RR'),
			'Temperatur'=>$base->getLang('Temperatur'),
			'Alergi'=>$base->getLang('Alergi'),
			'Obat_Alergi'=>$base->getLang('Obat_Alergi'),
			'General_Info'=>$base->getLang('General Info'),
			'Obat_Alergi'=>$base->getLang('Obat Alergi'),
			'Ya'=>$base->getLang('Ya'),
			'Tidak'=>$base->getLang('Tidak'),
			'Simpan'=>$base->getLang('Simpan'),
			'keterangan_alergi'	=>$base->getLang('Keterangan Alergi'),
			'VREGPID'=>$regpid,
			'VGENID'=>$genid,
			'vshow' => $vshow,
			'Form_Input_General_Info'=>$base->getLang('Form Input General Info'),
			
			'Next_Vacc'=>$base->getLang('Imunisasi Selanjutnya'),
			'Vacc_Type'=>$base->getLang('Jenis Imunisasi '),
			'KETERANGAN_BADAN'	=> $base->getLang('Keterangan Tubuh'),
			'vket_badan'	=> $rs->fields['ket_tubuh'],
			
			'Haid Pertama'		=>	$base->getLang('Haid Pertama'),
			'Haid Terakhir'		=>	$base->getLang('Haid Terakhir'),
			'vfirst_date_haid'	=>	($rs->fields['first_date']!='')?$rs->fields['first_date']:'',
			'vlast_date_haid'	=>	($rs->fields['last_date']!='')?$rs->fields['last_date']:'',
			'vnext_vacc'		=>	($rs->fields['next_vaccination']!='')?$rs->fields['next_vaccination']:'',
			'vnone_haid'		=>	($vsex=='f')?'':'none',
            'VVACC_ANAK'        =>  $cb_vacc_anak,
            'VVACC_DEWASA'      =>  $cb_vacc_dewasa,
            'Anak'              =>  $base->getLang('Anak'),
            'Dewasa'            =>  $base->getLang('Dewasa'),
			'CHK_ISANAK1'              =>  ($rs->fields['is_anak']=='t')?'checked="checked"':'',
            'CHK_ISANAK2'              =>  ($rs->fields['is_anak']=='f' OR $rs->fields['is_anak']=='')?'checked="checked"':'',
            'DISP_ISANAK1'             =>  ($rs->fields['is_anak']=='t')?'':'none',
            'DISP_ISANAK2'             =>  ($rs->fields['is_anak']=='t')?'none':'',
            'vminum'             =>  ($rs->fields['minum']=='')?'':$rs->fields['minum'],
				));
		
		$this->tpl=$tpl;
	
	}/*}}}*/
	
	
	function sub_input_general($base)/*{{{*/
	{
		//$base->db->debug = true;
		$weight=$this->get_var('weight',0)/1000;
		$height_2=$this->get_var('height_2',0);
		$bmi=$this->get_var('bmi',0);
		$bp=$this->get_var('bp',0);
		$pr=$this->get_var('pr',0);
		$rr=$this->get_var('rr',0);
		$temperature=$this->get_var('temperature',0);
		$obat_alergi=$this->get_var('obt_alergi','');
		$alergi=$this->get_var('alergi','f');
		$regpid=$this->get_var('regpid');
		$minum=$this->get_var('minum');
		$genid=$this->get_var('genid',-1);			
		
		$data=array();
		$data['weight']=$weight;
		$data['height']=$height_2;
		$data['bmi']=$bmi;
		$data['bp']=$bp;
		$data['pr']=$pr;
		$data['rr']=$rr;
		$data['minum']=$minum;
		$data['temperatur']=$temperature;
		$data['obt_alergi']=$obat_alergi;
		$data['alergi']=$alergi;
		$data['regpid']=$regpid;
		$data['head_circumference']=$this->get_var('head_circumference');
		$data['create_id']=$_SESSION['userdata']->login_id;
		$data['first_date_haid']=$this->get_var('first_date_haid');
		$data['last_date_haid']=$this->get_var('last_date_haid');
		$data['next_vaccination']=$this->get_var('next_vacc');
		//$data['vaccination']=$this->get_var('vacctype');
		$data['ket_alergi']=$this->get_var('ket_alergi');
		$data['ket_tubuh']=$this->get_var('ket_tubuh');
		//icep
		$data['vaccination']=($this->get_var('is_anak')=='t')? $this->get_var('vacc_anak'):$this->get_var('vacc_dewasa');
		$data['is_anak']=$this->get_var('is_anak',NULL);
		
		$newgenid=$base->dbGetOne("SELECT nextval('general_genid_seq')");
				
		if($genid==-1)
		{
			// ADD
									
			$sql="SELECT * FROM general WHERE 1=2";
			$hasil=$base->dbquery($sql);
			
			$sq = $base->db->getInsertSQL($hasil,$data);
            $ok = $base->dbquery($sq);			
		}
		else
		{
			$sqc = "SELECT * FROM general WHERE genid='$genid'";
			$rc = $base->dbquery($sqc);
			
			$sq = $base->db->getUpdateSQL($rc,$data);
			$ok = $base->dbquery($sq);	
		}
		
		$data_ttv = array (
			'td'		=> $bp,
			'nadi'	=> $pr,
			'bb'		=> $weight,
			'tb'		=> $height_2,
		);
		
		$this->_syncronize_ttv_info_mcu($base,$regpid,$data_ttv,'info_patient');
		
		die("<script language='javascript'>window.location.replace('?mod=general_info&genid=".$newgenid."&regpid=".$regpid."&".MYSID."');</script>");
	
	}/*}}}*/

	/**
    * sub_update_episode_patient
    * update from RS Matar YAP
    * 23 Agustus 2016
    * json untuk proses update episode pasien (TRUE or FALSE)
    */
    function sub_update_episode_patient ($base) /*{{{*/
	{
		#if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

        $pid = $this->get_var('pid');
        $regpid = $this->get_var('regpid');
        $episode = $this->get_var('episode', 'f');

        if ($pid == null || $pid == "") {
            $dtJSON = array();
            $dtJSON[] = array('status'	=> '0', 'note'	=> 'error: PID belum dipilih');
            die(json_encode($dtJSON));
        }

        if ($regpid == null || $regpid == "") {
            $dtJSON = array();
            $dtJSON[] = array('status'	=> '0', 'note'	=> 'error: Registrasi pasien belum dipilih');
            die(json_encode($dtJSON));
        }

        //cek dulu data di pasien_episode sudah ada belum
        $eps_pas = $base->dbGetone("SELECT episode FROM pasien_episode WHERE pid = $pid AND regpid = ".$regpid);

        $base->kcfg['soft_error'] = true;
		$base->db->beginTrans();

        if ($eps_pas == '') //insert baru
        {
            $record = array();
            $record['pid'] 			= $pid;
            $record['regpid'] 		= $regpid;
            $record['episode']		= $episode;
            $record['create_id'] 	= $record['modify_id'] = $_SESSION['userdata']->pid;

            $sql = "SELECT * FROM pasien_episode WHERE 1 = 2";
			$rs = $base->dbQuery($sql);
			$sql_insert = $base->db->GetInsertSQL($rs, $record);
            $ok = $base->dbQuery($sql_insert);
        } else //update data yang sudah ada
        {
            $record = array();
   			$record['episode']  	= $episode;
            $record['modify_id'] 	= $_SESSION['userdata']->pid;
   			$record['modify_time']	= 'NOW()';

            $sql = "SELECT * FROM pasien_episode WHERE pid = $pid AND regpid = ".$regpid;
			$rs = $base->dbQuery($sql);
			$sql_update = $base->db->GetUpdateSQL($rs, $record);
            $ok = $base->dbQuery($sql_update);
        }

        if ($base->db->debug) {
            $base->db->rollbackTrans();
            die("DEBUG SYSTEM");
        }

		if (!$ok) {
			$base->db->rollBackTrans();
            $dtJSON = array();
            $dtJSON[] = array('status'	=> '0', 'note'	=> 'error: Process failed');
            die(json_encode($dtJSON));
		} else {
    		$base->db->commitTrans();
    		$base->kcfg['soft_error'] = false;
            $eps_pas_new = $base->dbGetone("SELECT episode FROM pasien_episode WHERE pid = $pid AND regpid = ".$regpid);

            if ($eps_pas == '')
                $dtJSON[] = array('status'	=> '1', 'note'	=> 'Process insert successful',	'eps'	=> $eps_pas_new);
            else
                $dtJSON[] = array('status'	=> '1', 'note'	=> 'Process update successful', 'eps'	=> $eps_pas_new);
		}

        die(json_encode($dtJSON));
	} /*}}}*/
	
	function _syncronize_ttv_info_mcu($base,$regpid,$data_ttv,$from) /*{{{*/
	{
		$base->db->beginTrans();
		// $base->db->debug = true;		
		// $this->myprint_r($data_ttv);
		
		$mpaid = $base->dbGetOne("SELECT mpaid FROM mcu_pasien WHERE regpid=$regpid");
		if ($mpaid != '') {
			$now = date("Y-m-d H:i:s");
			$pid = $_SESSION['userdata']->pid;
			$data_rec=unserialize($base->dbGetOne("SELECT data FROM mcu_pasien WHERE mpaid='{$mpaid}'"));
			
			if ($from == 'info_patient') {
				/*
					Proses input dari info patient, inputannya update juga ke TTV MCU
				*/
				// $this->myprint_r($data_rec[1]);
				$data_rec['1']['1'] = $data_ttv['tb'];
				$data_rec['1']['2'] = $data_ttv['bb'];
				$data_rec['1']['3'] = $data_ttv['td'];
				$data_rec['1']['4'] = $data_ttv['nadi'];
				$data_rec['1']['modify_id']=$pid;
				$data_rec['1']['modify_time']=$now; 
				// $this->myprint_r($data_rec[1]);
				
				$data=serialize($data_rec);	
				$sql="UPDATE mcu_pasien SET data='{$data}',modify_id='".$pid."',modify_time='{$now}' WHERE mpaid='{$mpaid}'";
				$ok = $base->dbQuery($sql);
			} else {
				/*
					Proses input dari MCU, inputannya update juga ke TTV info patient
				*/
				
				//hitung bmi juga untuk di info
				$height = $data_rec['1']['1']/100; //dibuat ke m
				$weight = $data_rec['1']['2']; //dibuat ke kg
				$bmi = $weight/($height*$height);
				$bmi = round($bmi,2);
				
				$rec_data_ttv = array();
				$rec_data_ttv['height'] = $data_rec['1']['1'];
				$rec_data_ttv['weight'] = $data_rec['1']['2'];
				$rec_data_ttv['bp'] = $data_rec['1']['3'];
				$rec_data_ttv['pr'] = $data_rec['1']['4'];
				$rec_data_ttv['bmi'] = $bmi;
				$rec_data_ttv['modify_id'] = $pid;
				$rec_data_ttv['modify_time'] = $now;
				
				$sqc = "SELECT * FROM general WHERE regpid=$regpid";
				$rc = $base->dbquery($sqc);
				
				$sq = $base->db->getUpdateSQL($rc,$rec_data_ttv);
				$ok = $base->dbquery($sq);	

			}
			
			
		}
		
		if($base->db->debug){
			$base->db->rollbackTrans();
			die('DEBUG');
		}
		
		if ($ok) {
			$base->db->commitTrans();
		} else {
			$base->db->rollbackTrans();
		}
	} /*}}}*/
}


?>