<?php
/**
 *
 * @author Teguh 
 * @since 10 december 2012
 */
 
Base::loadClass('dateparse');
class idt extends patient
{
    var $tpl = null;
	var $modname = "idt";
    var $page_msg = "";
	
    function idt(&$base, $submenu = '')
    {
        if (!defined('BASE_LOADED')) {
            die('patient_idt: base class not loaded');
        }
        parent::Modules();

        $function = "sub_$submenu";
        if (method_exists($this, $function)) {
            $this->$function($base);
        } else {
            htmldie("patient_idt: undefined method $func");
        }
    }
	
    function sub_controller(&$base)
    {
        $submenu = $this->get_var('cmd');
        $function = "sub_$submenu";
        if (method_exists($this, $function) &&
            (!eregi('controller', $submenu)))
        {
            $this->$function($base);
        } else {
            $this->sub_admit_idt($base);
        }
    }
	
	function sub_view_flow(&$base)
    {
        $tpl =& $base->_get_tpl('patient_flow.html');
        $this->tpl =& $tpl;
    }
	
	function sub_admit_idt(&$base)
    {
        $tpl =& $base->_get_tpl('patient_form_admit_idt.html');
		$upid 	= $this->get_var('pid');		
        $regpid = $this->get_var('regpid');
        		
		$tpl->assign('ERR_MSG','');
        if ($this->page_msg != '') {
            $tpl->assign('ERR_MSG', $this->page_msg);
        }
		
		// Admit menus.
        $tpl->assign('ADMIT', $this->_get_admit_menu($base, $upid,'f',$this->get_var('is_perj')), 'template');

        // Medis menus.
        if($upid==0){ $tpl->assign('MED_MENU',''); }else{ $tpl->Assign('MED_MENU', $this->_get_med_menu($base,null), 'template'); }
		
		$sql = "SELECT * FROM person WHERE pid='$upid'";
        $rs = $base->dbquery($sql);
        $dp = new DateParse();
        $this->_fill_dynamic_patient_admit($base, $upid, $rs, $dp, $tpl);
		
		$sql_f = "SELECT a.tdkname, a.ptiid 
					FROM poly_tdk_list a , poly_tdk_list_sub b , poly_tdk_sub c, department d
					WHERE a.ptiid = b.ptiid AND
							b.ptsid = c.ptsid AND
							c.ptsid=22 AND
							c.did = d.did AND
							a.is_del='f' AND
							lower(d.dept_code) = 'facility'
					ORDER BY LOWER(a.tdkname)";
		$rs_f = $base->dbQuery($sql_f);
		$vfasilitas = $rs_f->getMenu2('ptiid', '', true, false, 0, 'class="textbox"');
        
		$sql_dr = "select nama,pid from list_dokter_perawat where is_discharged='f' and is_dead='f' ORDER BY nama ASC";
		$rs_dr 	= $base->dbQuery($sql_dr);
		$vdr 	= $rs_dr->getMenu2('doctor_id', '', true, false, 0, 'class="textbox" id="doctor_id"');
        
		$tpl->assign(array(
		'NOREG'					=>	$base->getLang('No. Registrasi'),
		'TGLREG'				=>	$base->getLang('Tgl. Registrasi'),
		'NORM'					=>	$base->getLang('No. RM'),
		'BIRTH'					=>	$base->getLang('Tgl. Lahir *'),
		'NAMA_PASIEN'			=>	$base->getLang('Nama Pasien *'),
		'JK'					=>	$base->getLang('Jenis Kelamin *'),
		'ALAMAT_RUMAH'			=>	$base->getLang('Alamat Rumah *'),
		'NAMA KONTAK'			=>	$base->getLang('Contact Person'),
		'FASILITAS'				=>	$base->getLang('Fasilitas'),
		'MOBILE_NR'				=>	$base->getLang('Nomor HP *'),
		'PH_NR'					=>	$base->getLang('Nomor Telepon'),
		'VFASILITAS'			=>	$vfasilitas,
		'REGISTRASI_IDT'	=>	$base->getLang('REGISTRASI DIAGNOSTIK'),
		'SAVE'					=>	$base->getLang('Simpan'),
		'BATAL'					=>	$base->getLang('Batal'),
		'DR'					=>	$base->getLang('Dokter Pemeriksa'),
		'VDR'					=>	$vdr,
		));
                
        $this->tpl =& $tpl;
    }

    function sub_searchTindakan($base) /*{{{*/
	{
		$q   = $this->get_var('q');
		
		$sql = "SELECT a.ptiid,a.tdkname 
					FROM poly_tdk_list a , poly_tdk_list_sub b , poly_tdk_sub c, department d
					WHERE a.ptiid = b.ptiid AND
							b.ptsid = c.ptsid AND
							c.ptsid=22 AND
							c.did = d.did AND
							a.is_del='f' AND
							c.did=54
					ORDER BY LOWER(a.tdkname)";
		$rs  = $base->dbQuery($sql);
		while(!$rs->EOF)
		{    
		 	echo $rs->fields['tdkname'].'|'.$rs->fields['ptiid']."\n";				
		 	$rs->moveNext();
		}
		die();
	}/*}}}*/
	
  	
	function sub_popup_tambah_idt($base)/*{{{*/
    {
        $tpl = $base->_get_tpl('select_facility.html');
        $tpl->defineDynamicBlock(array('row'));
        $keyw = strtolower($this->get_var('keyw',''));
        $tpl->assign(array(
        'SID'  => MYSID,
        'KEYW' => $keyw,
        ));
		
		if($keyw!='') $addsql = " AND ( lower(a.tdkname) LIKE lower('%$keyw%') OR lower(a.tdkcode) LIKE lower('%$keyw%')) ";
        $sql = "SELECT a.ptiid,a.tdkname,a.tdkcode 
				FROM poly_tdk_list a 
				INNER JOIN (SELECT * FROM poly_tdk_sub b WHERE b.did=54) b ON (a.ptsid=b.ptsid)
		        WHERE 1=1 $addsql ";	
				
		if(!empty($this->P))  
            $arr=$this->P;
        else if(!empty($this->Q)) 
            $arr=$this->Q;
        $p = new TeraNavbar($base,'row');
        $p->show_page_num = false;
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
        if($rs->EOF)
        {
          $tpl->assign('row',"<tr><td colspan='6'>".$base->getLang('Data tidak ditemukan')."</td></tr>");
        }
		$no = ($this->get_var('row')*$base->kcfg['maxnum'])+1;
        while (!$rs->EOF)
        {
            $tpl->AssignDynamic('row', array(
			'VNO'	   => $no++,
			'VTDKNAME' => $rs->fields['tdkname'],
			'VTDKCODE' => $rs->fields['tdkcode'],
			'VPTIID'   => $rs->fields['ptiid'],
            ));
            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
		}
        $this->tpl = $tpl;
    }/*}}}*/
	
    function sub_do_admit(&$base)
    {		
		#$base->db->debug=true;
		//print_r($this->P);
		$pid 	= (int) $this->get_var('pid');
        $regpid = (int) $this->get_var('regpid');
		$create	= $_SESSION['userdata']->pid;
		$tstamp = date('Y-m-d H:i:s',mktime(date('G'), date('i'), date('s'), date('m'), date('d'), date('Y')));
        $now 	= date('Y-m-d H:i:s');
        $create	= $_SESSION['userdata']->pid;
	$doctor_id = $this->get_var('doctor_id',0);
		
		$rec_regpatient['pid'] 			 = $pid;
		$rec_regpatient['is_inpatient']  = 'f';
		$rec_regpatient['is_icu'] 		 = 'f';
		$rec_regpatient['is_discharged'] = 'f';
		$rec_regpatient['is_in_dept'] 	 = 'f';
		$rec_regpatient['reg_date'] 	 =  $tstamp;
		$rec_regpatient['create_time'] 	 = $rec_regpatient['modify_time'] = $now;
		$rec_regpatient['create_id'] 	 = $rec_regpatient['modify_id'] = $create;
		$rec_regpatient['is_perjanjian'] = 'f';
		
		$rec_regpatient['nama_bebas'] 	 = $this->get_var('nama_bebas');
		$rec_regpatient['alamat_bebas']  = $this->get_var('alamat_bebas');
		$rec_regpatient['lahir_bebas']   = $this->P['lahir_bebas_yy']."-".$this->P['lahir_bebas_mm']."-".$this->P['lahir_bebas_dd'];
		$rec_regpatient['lahir_bebas'] 	 = ($rec_regpatient['lahir_bebas'] == '--')?'':$rec_regpatient['lahir_bebas'];
		$rec_regpatient['sex_bebas'] 	 = $this->get_var('sex_bebas');		
		$rec_regpatient['contact_person_bebas']	= $this->get_var('contact_person');
		$rec_regpatient['mobile_nr_bebas'] 	 	= $this->get_var('mobile_nr_bebas');		
		$rec_regpatient['ph_nr_bebas']			= $this->get_var('ph_code_bebas').$this->get_var('ph_nr_bebas');
		
		$ref_dr 	= "".$base->getLang('Inisiatif Sendiri')."";
		$ref_name 	= "";
		$ref_addr 	= "";
		$rdid 		= "null";
		$ref_int_dr = "";
		$rec_regpatient['referrer_name'] 	= $ref_name;
        $rec_regpatient['referrer_address'] = $ref_addr;
        $rec_regpatient['referrer_dr'] 		= $ref_dr;
        $rec_regpatient['referrer_internal_dr'] = $ref_int_dr;
		$rec_regpatient['rdid'] = $rdid;
		$rec_regpatient['doctor_id'] 		= $doctor_id;
				
		$did = $base->dbGetOne("SELECT did FROM department WHERE dept_code = 'diagnostik'");
		$rec_regpatient['current_dept_nr'] = $did;
		
		$base->kcfg['soft_error'] = true;	
		$ok = false;		
		$base->db->beginTrans();
		
		//insert regpatient
		$sql  = "SELECT * FROM regpatient WHERE 1=2";
		$res  =& $base->dbQuery($sql);
		$sql  = $base->db->getInsertSQL($res,$rec_regpatient);
		$ok  = $base->dbquery($sql);
		
		if($ok)
		{
			$sql = "SELECT currval('regpatient_regpid_seq'::text)";
			$newregpid = $base->dbGetOne($sql);
		}
		//$doctor_id = $this->get_var('doctor_id',0);
		$rec_facility['regpid'] 		= $newregpid;
		$rec_facility['tgl_tindakan'] 	= $tstamp;
		$rec_facility['doctor_id'] 		= $doctor_id;
		$rec_facility['create_time'] 	= $rec_facility['modify_time'] = $skr;
		$rec_facility['create_id'] 		= $rec_facility['modify_id'] = $create;
		$rec_facility['is_tub'] 		= 'n';
		
		//insert tindakan
		$ptiid = $this->P['ptiid'];
		if(!empty($ptiid)){
			foreach($ptiid as $k=>$v)
			{
				$sql_pttid = "SELECT b.pttid
				FROM poly_tdk_list a
					 JOIN poly_tdk_tarif b ON b.ptiid=a.ptiid
				WHERE a.ptiid=".@intval($v)." AND b.hcid=0 AND b.ttid=1";
				$pttid = $base->dbGetOne($sql_pttid);
				if($pttid==NULL){
					$namatdk =  $base->dbGetOne("SELECT a.tdkname FROM poly_tdk_list a WHERE a.ptiid=".@intval($v));
					$base->db->RollbackTrans();
					die("<script language=\"\">alert('Belum Ada Tarif untuk tindakan ".$namatdk."');window.location.replace(\"?mod=patient_admit_facility&pid=$pid&".MYSID."\");<//script>");
				}else{
					$rec_facility['ptiid'] 	= @intval($v);
					$rec_facility['pttid']  = $pttid; // ?
					$rec_facility['jumlah'] = $this->P['jumlah'][$k];
					$sqlx = 'SELECT * FROM patient_tindakan WHERE 1=2';
					$resx =& $base->dbQuery($sqlx);
					$sqlx = $base->db->getInsertSQL($resx, $rec_facility);		
					if($ok) $ok = $base->dbquery($sqlx);
				}
			}
		}
		
		if($base->db->debug==true){
			$base->db->RollbackTrans();
            $this->page_msg = $base->getLang('DEBUG : ') . $sql . ' ' . $base->db->errormsg();
			die();
		}
		
		if($ok)
        {
			$base->db->commitTrans();
			die("<script language='javascript'>window.parent.location.replace('?mod=patient_ops_select_diagnosa&pid=0&regpid=".$newregpid."&".MYSID."');</script>");
		}
        else
        {
			$base->db->RollbackTrans();
			$this->page_msg = $base->getLang('DB Error : ') . $sql . ' ' . $base->db->errormsg();
        }
	   
    }

}
?>
