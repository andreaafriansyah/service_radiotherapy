<?php
/**
  * @author cv <icep@terakorp.com>
  * on Mon 17 June,2015 @ 14:20:00
  * modul membership pasien RSIA Grand Family
*/

loadClass('dateparse');

class patient_member extends Patient
{
    var $modname = 'Registrasi Member';
    
    function patient_member(&$base,$submenu="")/*{{{*/
    {
        if (!defined("BASE_LOADED")) die("patient_member: base class not loaded");
        
        //run parent's constructor
        $this->modules();
        
        if (method_exists($this,"sub_$submenu"))
        {
          $func = "sub_$submenu";
          $this->$func($base);
        }
        else htmldie("patient_member: no submenu '$submenu' function");
        return $this;
    }/*}}}*/
    
    
    /** controller, sub command dari module ini dari param 'cmd',
    *  dibuat spy file xml tdk terlalu banyak
    */
    function sub_controller($base)/*{{{*/
    {
        $submenu = $this->get_var('cmd');
        if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
        {
          $func = "sub_$submenu";
          $this->$func($base);
        }else return $this->sub_reg_member($base);
    }/*}}}*/
    
    
    function sub_reg_member($base)/*{{{*/
    {
        //die('undercontruction');
        $pid = @intval($this->get_var('pid'));
        $mid = $this->get_var('mid');
        $d = new Dateparse();
        
        $tpl = $base->_get_tpl('reg_member.html');
        
        //cek keanggotaan
        //$mpid = $base->dbGetOne("SELECT mpid FROM membership_person WHERE pid=".$pid ." and date(dtend) >= date(now())");
        $sql = "SELECT mpid,mid,to_char(dtstart,'dd-mm-yyyy') as dtstart, to_char(dtend,'dd-mm-yyyy') as dtend FROM membership_person WHERE pid=".$pid ." and date(dtend) >= date(now())";
        $rsm = $base->dbQuery($sql);
        $mpid = $rsm->fields['mpid'];
        $mid  = $rsm->fields['mid'];
        
        if($mpid){
            $vact = 'edit';
            $disabled = 'disabled=""';
        }
        
        $sql= "Select to_char(now(),'dd-mm-yyyy') as hariini,pid,format_rm(pid) as mrn,name_real,title,sex,date_birth from person where pid=".$pid;
        $rsp = $base->dbQuery($sql);
        
        $sql = "SELECT member_name,mid FROM membership ORDER BY member_name";
		$res = $base->dbQuery($sql);
		$cb_membership = $res->getMenu2('mid', $mid, true,false, 0, 'class="textbox" id="mid" '.$disabled.' ');
        
        $tpl->assign(array(
			'VMRN'						=> $rsp->fields['mrn'],
			'VNAME'						=> ($rsp->fields['title'])? $rsp->fields['name_real']." ,".$rsp->fields['title'] : $rsp->fields['name_real'],
			'VDOB'						=> $d->isodate2string($rsp->fields['date_birth']),
			'VCB_MEMBERSHIP'	        => $cb_membership,
			'VPID'						=> $pid,
			'dtstart'					=> ($mpid)? $rsm->fields['dtstart'] : $rsp->fields['hariini'],
			'dtend'						=> ($mpid)? $rsm->fields['dtend'] : $rsp->fields['hariini'],
			'VMPID'						=> $mpid,
            'VPID'                      => $pid,
            'VACT'                      => $vact,
            'save'                      => ($mpid)? $base->getLang('Update') : $base->getLang('Save'),
            'DISP_NOTE'                 => ($mpid)? '' : 'none',
		));
        
        $this->tpl = $tpl;
    }/*}}}*/
    
    
    /**
     * sub_update_member_desc
     * form untuk update membership description
     * @author cv 18-06-2015
    */
    function sub_update_member_desc($base)/*{{{*/
    {
        //if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
        $pid = $this->get_var('pid');
        $mpid = $this->get_var('mpid');
	
        
        $sql_membership = "SELECT a.mpid,b.code, b.member_name, a.membership_no, a.mid , a.description
                            , TO_CHAR(a.dtstart,'YYYY-MM-DD') as tgl_start, TO_CHAR(a.dtend,'YYYY-MM-DD') as tgl_end	
                            , a.create_id, get_name(a.create_id) as user, TO_CHAR(a.create_time,'YYYY-MM-DD') as create_time
						  FROM membership_person a, membership b WHERE a.mid=b.mid AND a.pid={$pid} AND mpid={$mpid} AND date(a.dtend) >= date(now())";
    	$rs = $base->dbquery($sql_membership);
		
		$valergy = "<form name='frm' id='frm' action='?mod=patient_reg_member&cmd=act_reg_member&act=memdesc&mpid=".$mpid."&pid=".$pid."' method='post'>
				<textarea name='member_desc' class='textbox' placeholder='Membership Description' cols=40 rows=4 style='width:100%'>".$rs->fields['description']."</textarea><br>&nbsp;
				<input type='hidden' name='desc_old' id='desc_old' value='".$rs->fields['description']."' />
				<input type='submit' name='submit' value='submit' class='buttons'>
				</form>";
		echo "<br> $valergy";
		echo "<br>";
		
		
		$this->tpl = $tpl;
    }/*}}}*/
    
    
    function sub_act_reg_member($base)/*{{{*/
    {
        #if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
        $pid = @intval($this->get_var('pid'));
        $mpid = @intval($this->get_var('mpid'));
        $mid = @intval($this->get_var('mid'));
        $dtstart = $this->get_var('dtstart');
		$dtend = $this->get_var('dtend');
        $note_del = $this->get_var('note_del','-');
        $member_desc = $this->get_var('member_desc');
	$desc_old = $this->get_var('desc_old');
        $act = $this->get_var('act');
        
        $base->kcfg['soft_error'] = true;
	$base->db->beginTrans();

	//cek min max batasan usia untuk menjadi member
        if($act!='memdesc'){
            $rs_minmax = $base->dbquery("SELECT coalesce(min_age,0) as min_age,coalesce(max_age,0) as max_age FROM membership WHERE mid=".$mid);
            $age_pasien= $base->dbGetOne("SELECT EXTRACT(YEAR FROM age(a.date_birth)) FROM person a WHERE a.pid=".$pid);
            
            if($age_pasien >= $rs_minmax->fields['min_age'] && $age_pasien <= $rs_minmax->fields['max_age']){
                // no action
            }else{
                $msg = 'Usia pasien tidak memenuhi syarat untuk menjadi member !!!';
                die('<script language="javascript">
    					alert(\''.$msg.'\');
                        window.close();
    				</script>');
            }
        }

        if($act=='edit'){
            //update data
            //backup data membership_person to membership_person_backup
            $seqmpb_id = @intval($base->dbgetone('SELECT MAX(mpbid) FROM membership_person_backup')) + 1;
            $note_del = "Update Validate Date : ".$note_del;
    		$ok = $base->dbQuery("INSERT INTO membership_person_backup
                        SELECT ".$seqmpb_id." as mpbid,mpid,mid,pid,membership_no,dtstart,dtend,description,create_id,create_time,modify_id,modify_time,
                        '".$note_del."',".$_SESSION['userdata']->pid." as backup_id,'now()' as backup_time, 1 as backup_type
                        FROM membership_person WHERE mpid=".$mpid." AND pid=".$pid);
            
            $record=array();
            $record['dtstart']=$dtstart;
   			$record['dtend']=$dtend;
            $record['modify_id']=$_SESSION['userdata']->pid;;
   			$record['modify_time']= date('Y-m-d H:i:s');
            
            $sql="SELECT * FROM membership_person WHERE mpid=".$mpid." AND pid=".$pid." ";
			$rs=$base->dbquery($sql);

			$sql_update = $base->db->GetUpdateSQL($rs,$record);
            	
            if($ok)
                $ok = $base->db->Execute($sql_update);
            
        }else if($act=='memdesc'){
            // update member description
            $record=array();
   			$record['description']=$member_desc;
            $record['modify_id']=$_SESSION['userdata']->pid;;
   			$record['modify_time']= date('Y-m-d H:i:s');
            
            $sql="SELECT * FROM membership_person WHERE mpid=".$mpid." AND pid=".$pid." ";
			$rs=$base->dbquery($sql);

			$sql_update = $base->db->GetUpdateSQL($rs,$record);
            	
            $ok = $base->db->Execute($sql_update);
            
	    //add rahmat untuk history edit desc member nya 10-08-2015
            if ($ok){
                $mhdpid_new = @intval($base->dbgetone('SELECT MAX(mhdpid) FROM membership_history_desc_person')) + 1;

                $chkno = $base->dbGetOne("SELECT COUNT(mhdpid) AS mhdpid FROM membership_history_desc_person WHERE mpid=".$mpid);
                if ($chkno>0) {
                    $desc_no_new = @intval($base->dbgetone('SELECT MAX(desc_no) FROM membership_history_desc_person')) + 1;
                }else{
                    $desc_no_new = 1;
                }

                $sql = "INSERT INTO membership_history_desc_person (mhdpid, mpid, desc_new, desc_old, desc_no, create_id) 
                        VALUES ($mhdpid_new, $mpid, '$member_desc', '$desc_old', $desc_no_new, {$_SESSION['userdata']->pid})";
                $ok = $base->dbquery($sql);
            }   
        }else{
            //insert data
            //cek keanggotaan yang masih aktif
            $mpid = $base->dbGetOne("SELECT mpid FROM membership_person WHERE pid=".$pid ." and date(dtend) >= date(now())");
            
            if($mpid!=''){
                echo"<script language='javascript'>alert('Masih ada membership yg masih aktif!');</script>";
            }else{
                
                $last_no = $base->dbGetOne("SELECT membership_no FROM membership_person WHERE mid=".$mid ." order by membership_no desc limit 1" );
    			
    			if ($last_no !='')
                    $membership_no=$last_no+1;
    			else 
                    $membership_no =1;
    			
    			$record=array();
    			$record['pid']=$pid;
    			$record['mid']=$mid;
    			$record['membership_no']=$membership_no;
    			$record['dtstart']=$dtstart;
    			$record['dtend']=$dtend;
    			$record['create_id']=$_SESSION['userdata']->pid;;
    			//$record['date']= date('Y-m-d H:i:s');
    			
    			$sql="SELECT * FROM membership_person WHERE 1=2";
    			$rs=$base->dbquery($sql);
    
    			$sql_insert = $base->db->getInsertSQL($rs,$record);	
                $ok = $base->db->Execute($sql_insert);


		if ($ok) { //START: rahmat untuk biaya member 09 september 2015
                    $cek_reg = $base->dbGetOne("SELECT COALESCE(regpid,0) AS regpid FROM regpatient WHERE is_discharged IS FALSE AND pid=".$pid." LIMIT 1");
                    $create = $_SESSION['userdata']->pid;

                    if ($cek_reg!=0) { //jika ada regis yg aktif masuk sini
                        $newregpid = $cek_reg;
                        $is_otc = 'f';

                        $ok = true;
                    }else{  //jika tidak ada regis, regiskan pasien dengan otc
                        $sql_pid = "SELECT * FROM person WHERE pid=".$pid;
                        $rs_pid = $base->dbQuery($sql_pid);

                        $nama_bebas = $rs_pid->fields['name_real']." ".$rs_pid->fields['title']." [Registrasi Member]";
                        $alamat = $rs_pid->fields['addr_str1'];
                        $tgl_lahir = $rs_pid->fields['date_birth'];
                        $sex = $rs_pid->fields['sex'];
                        $cp = $rs_pid->fields['contact_person'];
                        $mobile_nr = $rs_pid->fields['mobile_nr'];
                        $phone_nr = $rs_pid->fields['ph_code'].$rs_pid->fields['ph_nr'];

                        $rec = array();
                        $rec['pid']                     = 0;
                        $rec['is_inpatient']            = 'f';
                        $rec['is_icu']                  = 'f';
                        $rec['is_discharged']           = 'f';
                        $rec['is_in_dept']              = 'f';
                        $rec['create_id']               = $rec['modify_id'] = $create;
                        $rec['is_perjanjian']           = 'f';
                        $rec['nama_bebas']              = $nama_bebas;
                        $rec['alamat_bebas']            = $alamat;
                        $rec['lahir_bebas']             = $tgl_lahir;
                        $rec['sex_bebas']               = $sex;
                        $rec['contact_person_bebas']    = $cp;
                        $rec['mobile_nr_bebas']         = $mobile_nr;
                        $rec['ph_nr_bebas']             = $phone_nr;
                        $rec['referrer_dr']             = $base->getLang('Inisiatif Sendiri');
                        $rec['current_dept_nr']         = $base->dbGetOne("SELECT did FROM department WHERE dept_code = 'Facility'");

                        //insert regpatient
                        $sql = "SELECT * FROM regpatient WHERE 1=2";
                        $res = $base->dbQuery($sql);
                        $sql = $base->db->getInsertSQL($res,$rec);
                        $ok = $base->dbquery($sql);

                        $newregpid = $base->dbGetOne("SELECT currval('regpatient_regpid_seq'::text)");
                        $is_otc = 't';
                    }

                    if ($ok) { //insert biaya registrasinya
                        $record = array();
                        $record['regpid']       = $newregpid;
                        $record['doctor_id']    = 0;
                        $record['create_id']    = $record['modify_id'] = $create;
                        $record['is_tub']       = 'n';

                        //insert tindakan
                        $cek_tdk = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='code_tdk_member'");
                        $id_tdk = $base->dbGetOne("SELECT COALESCE(ptiid, 0) AS ptiid FROM poly_tdk_list WHERE tdkcode='$cek_tdk'");

                        if ($id_tdk==0) { //jika tindakan nya kosong
                            $base->db->RollbackTrans();
                            die("<script language=\"\">
                                    alert('Kode Tindakan ".$cek_tdk." Tidak Ada Dalam Sistem');
                                    window.location.replace(\"?mod=patient_reg_member&cmd=reg_member&pid=$pid&".MYSID."\");
                                </script>");
                        }else{
                            $id_tarif = $base->dbGetOne("SELECT COALESCE(pttid,0) AS pttid FROM poly_tdk_tarif WHERE hcid=0 AND ttid=1 AND fgid=1 AND ptiid=".$id_tdk);

                            if($id_tarif==0){ //jika tarif belum di set
                                $namatdk =  $base->dbGetOne("SELECT a.tdkname FROM poly_tdk_list a WHERE a.ptiid=".@intval($v));
                                $base->db->RollbackTrans();
                                die("<script language=\"\">
                                        alert('Belum Ada Tarif untuk tindakan ".$namatdk."');
                                        window.location.replace(\"?mod=patient_reg_member&cmd=reg_member&pid=$pid&".MYSID."\");
                                    </script>");
                            }else{
                                $record['ptiid']  = @intval($id_tdk);
                                $record['pttid']  = $id_tarif;
                                $record['jumlah'] = 1;

                                $sqlx = 'SELECT * FROM patient_tindakan WHERE 1=2';
                                $resx = $base->dbQuery($sqlx);
                                $sqlx = $base->db->getInsertSQL($resx, $record);      
                                $ok = $base->dbquery($sqlx);
                            }
                        }

                        if ($ok) { //insert history registrasi
                            $record_new = array();
                            $record_new['pid']          = $pid;
                            $record_new['regpid']       = $newregpid;
                            $record_new['start_date']   = $dtstart;
                            $record_new['end_date']     = $dtend;
                            $record_new['mid']          = $mid;
                            $record_new['create_id']    = $record_new['modify_id'] = $create;
                            $record_new['ptid']         = $base->dbGetOne("SELECT currval('patient_tindakan_ptid_seq'::text)");
                            $record_new['is_otc']       = $is_otc;

                            $sql = 'SELECT * FROM regmember WHERE 1=2';
                            $rs = $base->dbQuery($sql);
                            $sql = $base->db->getInsertSQL($rs, $record_new);      
                            $ok = $base->dbquery($sql);
                        }
                    }
                }//END: rahmat untuk biaya member 09 september 2015
            }
        }
        
        if($base->db->debug)
        {
            $base->db->rollbackTrans();
            die("DEBUG CV...");
        } 
		if(!$ok) {
			$base->db->rollBackTrans();
            $msg = 'Process failed';
		} else {
    		$base->db->commitTrans();
    		$base->kcfg['soft_error'] = false;
            $msg = 'Process successful';
		} 
        
        die('<script language="javascript">
					alert(\''.$msg.'\');
					window.opener.location.reload();
                    window.close();
				</script>');
        
    }/*}}}*/
    
  
    /**
     * sub_delete_member
     * form untuk konfirmasi penghapusan member
     * @author cv 13-11-2014
    */
    function sub_delete_member($base)/*{{{*/
    {
        //if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
        $tpl = $base->_get_tpl('delete_membership.html');
        $pid    = $this->get_var('pid');
        $mpid   = $this->get_var('mpid');        
		$member_code = $this->get_var('member_code');	       
        $d = new dateparse;
        
        $sql = "SELECT a.mpid, b.member_name, a.membership_no, a.mid,c.pid,c.sex
                    , CASE WHEN c.title = '' THEN c.name_real ELSE c.name_real || ' ,' || c.title END as name_real
                    , TO_CHAR(a.dtstart,'YYYY-MM-DD') tgl_start , TO_CHAR(a.dtend,'YYYY-MM-DD') tgl_end
                FROM membership_person a, membership b, person c 
                WHERE a.mid=b.mid AND a.pid=c.pid AND a.pid=".$pid." AND a.mpid=".$mpid." ";
    	$rs = $base->dbQuery($sql);
        
        $keterangan = "Membership patient will be removed";  
		$tpl->assign(array(
			//'TITLE'		=> $base->getLang('Confirm Delete Membership'),
            'KET'       => $base->getLang($keterangan),
            
            'VNAME'     => $rs->fields['name_real'].' <strong>['.$this->get_medical_record_id($rs->fields['pid']).']</strong>',
            'VMEMBER'   => $rs->fields['member_name'].' <strong>['.$member_code.']</strong>',
            'VSDATE'    => $d->isodate2string($rs->fields['tgl_start']),
            'VEDATE'    => $d->isodate2string($rs->fields['tgl_end']),	
            'VPID'      => $pid,
            'VMPID'     => $mpid,
            'VMEMBER_CODE'=> $member_code,
            'SID'       => MYSID
		));
		$this->tpl = $tpl;
    }/*}}}*/
    
    
    /**
     * sub_act_delete_member
     * proses backup data ke tabel membership_person_backup dan hapus data di membership_person
     * @author cv 13-11-2014
    */
    function sub_act_delete_member($base)/*{{{*/
    {
      	if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
        $pid         = $this->get_var('pid');
        $mpid       = $this->get_var('mpid');        
		$member_code = $this->get_var('member_code');
        $note_del    = $this->get_var('note_del','-');
        
        if($pid=='' || $mpid==''){
            $base->db->rollBackTrans();
            $alert = $base->getLang('Data errors !');
			die('<script language="javascript">
					alert(\''.$alert.'\');
					window.opener.location.reload();
                    window.close();
				</script>');
            return false;
        }
        
        $base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
        		
        //backup data membership_person to membership_person_backup
        $seqmpb_id = @intval($base->dbgetone('SELECT MAX(mpbid) FROM membership_person_backup')) + 1;
		$ok = $base->dbQuery("INSERT INTO membership_person_backup
                    SELECT ".$seqmpb_id." as mpbid,mpid,mid,pid,membership_no,dtstart,dtend,description,create_id,create_time,modify_id,modify_time,
                    'Delete : ".$note_del."',".$_SESSION['userdata']->pid." as backup_id,'now()' as backup_time, 0 as backup_type
                    FROM membership_person WHERE mpid=".$mpid." AND pid=".$pid);
        
        //hapus data di tabel membership_person
        if($ok)
            $ok = $base->dbQuery("DELETE FROM membership_person WHERE mpid=".$mpid." AND pid=".$pid);
        
        //UPDATE Member Description  nya
        //if($ok)
        //    $ok = $base->dbQuery("UPDATE tbkokom set komen='',itpid=".$_SESSION['userdata']->pid.",create_date='now()' where createid=".$pid);
        
		if($base->db->debug)
        {
            $base->db->rollbackTrans();
            die("DEBUG...");
        } 
		if(!$ok) {
			$base->db->rollBackTrans();
            return false;
		} else {
    		$base->db->commitTrans();
    		$base->kcfg['soft_error'] = false;
    		$alert = $base->getLang($member_code.' membership has been removed.');
			die('<script language="javascript">
					alert(\''.$alert.'\');
					window.opener.location.reload();
                    window.close();
				</script>');
		} 
    }/*}}}*/
    
    
    function sub_cetak_member_card($base)/*{{{*/
    {
	$dp = new dateparse;
        $mid = $this->get_var('mid');
        $member_code = $this->get_var('member_code');
        
        switch($mid)
		{
			case 1 : $tpl = $base->_get_tpl('id_member_card.html');
				   break;
			default  : $tpl = $base->_get_tpl('starkidz_member_card.html');
				   break;
		}
        
        $autoprint = $this->get_var('autoprint');
        $pid = $this->get_var('pid');
    
        $sql = "SELECT
          (SELECT data FROM configs WHERE confname='company_name') as company,
          (SELECT data FROM configs WHERE confname='company_address') as addr,
          pid,name_real,name_family, name_marga,sex,date_birth,photo,member_id
          FROM person
          WHERE pid='{$pid}'";
    
        $rs = $base->dbquery($sql);
        if ($rs->EOF)
        {
          $tpl = $base->getMessagePage($base->getLang('Data tidak ditemukan'));
          $tpl->echoParsedPage();
          exit;
        }
    
        srand(time());
        $rnd = rand(0,1000);
    
    	switch($rs->fields['sex'])
    	{
    		case 'm' : $se='Male';
    				   break;
    		default  : $se='Female';
    				   break;
    	}
        
        if(file_exists('photo/'.$pid.'.'.$rs->fields['photo']))
        {
            $this->cropImage(77, 100, 'photo/'.$pid.'.'.$rs->fields['photo'], 'jpg', 'photo/card/'.$pid.'.'.$rs->fields['photo']);
            $photos = "<img src='photo/card/".$pid.".".$rs->fields['photo']."'>";
        }else{
            $photos = "";
        }

	$sql_member = "SELECT dtstart, dtend FROM membership_person WHERE pid=".$pid;
        $rs_member = $base->dbQuery($sql_member);
        
    	$ngaran = $rs->fields['name_real'] . ' ' . $rs->fields['name_marga'];
    	$ngaran = substr($ngaran, 0, 20);
        $tpl->assign(array(
            'NAMA'   => $ngaran,
            'PID'  => $pid,
            'TGL_LAHIR'=>$rs->fields['date_birth'],
    	    'SEX'	=> $se,
            //'PHOTO' => "<img src='photo/card/".$pid.".".$rs->fields['photo']."'>",
            'PHOTO' => $photos,
            'SID' => MYSID,
            'RND' => $rnd,
            'NORM' => $this->get_medical_record_id($pid),
    		'IDMEMBER' => $member_code,
	    'DTSTART' => "Since : ".date('m-Y',strtotime($rs_member->fields['dtstart'])),//.$dp->isodate2stringina(date('Y-m', strtotime($rs_member->fields['dtstart']))),
 	    'DTEND' => "Exp.Date : ".date('m-Y',strtotime($rs_member->fields['dtend'])),//.$dp->isodate2stringina(date('Y-m', strtotime($rs_member->fields['dtend']))),
        ));
        
        $tpl->echoParsedPage();
    	if($autoprint=='t')
    	{
    		$htm = "<html><body>" . $tpl->parsedPage() . "</body></html>";
    		$this->sub_autoprint_id_card($base,$htm);
    	}
        exit;
    }/*}}}*/
    
    
    function sub_autoprint_id_card($base,$htm) /*{{{*/
    {
		//$fname = $base->kcfg['tmp_dir'] . "/tm_" . time() . "_" . rand(1,10).".txt";
		$fname = @tempnam($base->kcfg['tmp_dir'],"tm");
		$fp = @fopen($fname,"w");
		if (!$fp) return;
		@fwrite($fp,$txt,strlen($txt));
		@fclose($fp);
		$cmd = sprintf($base->kcfg['print_tracer_cmd'],$fname);
		$a = array();
		$ret = 0;
		@exec($cmd,$a,$ret);
		@unlink($fname);
    } /*}}}*/
  
}
?>
