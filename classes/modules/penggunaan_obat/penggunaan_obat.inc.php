<?php
/**
 * @author M.Shandy
 * @edited by adit(a_d_i_t@yahoo.com)
 * @Last update by Jaya On Jan 29th 2004 11:34:05 WIB
 * @edited by akim on November Rain 2007
 * @edited by antio on April  2008 (add user list)
 * @TODO : function sub_nurse_icd ...
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class penggunaan_obat extends Modules
{
	var $tpl      = "";
	var $modname  = "Penggunaan Obat";
	var $page_msg = "";
	var $_sqlku   = "";
	
	// Daftar gudang kecil yang yg stoknya boleh minus
	var $arr_mgk = array(
	#15,// OT2
	#43,// AE
	#44,// OPDNURSE
	81 // CASIER
	);
	
	//parameter 'base' is a caller class that extends base class
	function penggunaan_obat(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("Penggunaan Obat: base class not loaded");

		//run parent's constructor
		$this->Modules();

		if (method_exists($this,"sub_$submenu"))
		{
		  $func = "sub_$submenu";
		  $this->$func($base);
		}
		else htmldie("Penggunaan Obat: no submenu '$submenu' function");
		return $this;
	}/*}}}*/
    
    function sub_do_nothing(){
    
        return;
    }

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
    	}
        else return $this->sub_penggunaan_obat_list($base);
    }/*}}}*/


    function sub_penggunaan_obat_list($base)/*{{{*/
    {
        //if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
        $page = $this->get_var('page');

        $d = new dateparse;
        $tpl = $base->_get_tpl('patient_penggunaan_obat.html');
        $tpl->defineDynamicBlock('row');
		$regpid=@intval($this->get_var('regpid'));
		$kode_obat=$this->get_var('kode_obat');
		$nama_obat=$this->get_var('nama_obat');
		$satuan=$this->get_var('satuan');
		$ruang=$this->get_var('ruang');
		$doc_id = $this->get_var('doc_id');
		$penrek = $this->get_var('penrek');
		if($penrek=='') $tpl->assign('none', '');
		else $tpl->assign('none', 'none');

		$this->_fill_static_pemakaian($base,$tpl);
        $pid = @intval($this->get_var('pid'));
        
        //inisialisasi display daily dose ERIK=======================
        //cari flaging rawat inap pd patient, jika true hidden=======
        if($regpid){ $addregpid = "AND a.regpid = '$regpid'"; }else{ $addregpid=""; }
        $sqlCRI = "SELECT
          a.bill_status, a.regpid,a.pid,a.reg_date,is_discharged, a.is_inpatient,
          (SELECT b.name_formal FROM department b WHERE b.did=a.current_dept_nr) AS dept,
          (SELECT z.name_real||' '||y.ir_code FROM person z,emp y WHERE z.pid=a.doctor_id AND z.pid=y.pid) AS doctor
          , a.create_id as pid_user, a.referrer_notes as diag_awal
        FROM regpatient a
        WHERE pid='$pid' $addregpid
            AND parent_regpid IS NULL 
            AND is_discharged='f'
        order by a.regpid DESC";
        $resCRI = $base->dbquery($sqlCRI);
        $cekCRI = $resCRI->fields['is_inpatient'];
        //cari bilstatus ama is discharge ===========================
        $sqlbd = "SELECT a.bill_status, a.regpid, a.is_discharged,a.is_inpatient
        FROM regpatient a
        WHERE a.regpid='{$regpid}'";
        $resbd = $base->dbquery($sqlbd);
        $paskon = $resbd->fields['bill_status'];
        $paspul = $resbd->fields['is_discharged'];
        $is_inp = $resbd->fields['is_inpatient'];
  
		//--------data header
        $sql = "SELECT a.*,(select MAX(regpid) from regpatient where pid=a.pid and is_perjanjian ='f')as max_regpid,c.name_real,c.name_marga,c.addr_str,d.name_formal,
        (SELECT nama FROM list_dokter e WHERE e.pid=a.doctor_id) AS nama_dokter,
        (SELECT f.class_name||','||g.room_prefix||g.room_nr||','||h.bed_prefix||h.bed_nr FROM hotel_class f,hotel_room g,hotel_bed h WHERE f.hcid=g.hcid AND g.hrid=h.hrid AND h.hbid=a.current_bed_nr) as namabed
        FROM regpatient a,person c, department d
        WHERE a.regpid='{$regpid}' AND a.pid=c.pid AND a.current_dept_nr=d.did";

        $rs = $base->dbquery($sql);
        if ($rs->EOF)
        {
            $this->tpl = $base->getMessagePage($base->getLang('Data registrasi pasien tidak ditemukan'));
            return;
        }
        if($cekCRI=='f'){
            $display_daily_dose = 'none';
        }else{
            $display_daily_dose = '';
        }
        //untuk hidden by erik============================
		$valdados  = "";
		$valdados2 = "";
		//bypass jika dari kasir
		$tambahan_kasir = $this->get_var('tambahan_kasir');

        if($is_inp == 't')
        {
    		if(($paskon=="2")&&($paspul=='t')){
    			if($tambahan_kasir=='yes'){
    				$valdados2 = "none";
    				$display_daily_dose = 'none';
    			}else{
    				$valdados = "none";
    				$valdados2 = "none";
    			}
    		} 
        }
        else
        {
            if(($paspul=='t')){
                if($tambahan_kasir=='yes'){
                    $valdados2 = "none";
                    $display_daily_dose = 'none';
                }else{
                    $valdados = "none";
                    $valdados2 = "none";
                }
            } 
        }


		
        $tpl->assign(array(
        'VDISPLAY_DAILY_DOSE' => $display_daily_dose,
        'VALDADOS'      => $valdados,
		'VALDADOS2'      => $valdados2,
		));

        $tpl->assign(array(
        'NODEL'     => $base->getlang('Data tidak bisa di delete karena sudah pernah ditransaksikan.\nSilahkan hubungi bagian apotek'),
        'VREGPID'	=> $regpid,
        'penrek'	=> $penrek,
        'VPID'		=> $rs->fields['pid'],
        'NOREG' 	=> $this->get_admit_id($rs->fields['regpid']),
        'VNOREG' 	=> $this->get_medical_record_id($rs->fields['pid']),
        'NAME_UNIT' => $rs->fields['name_formal'],
        'NAME_REAL' => (@intval($rs->fields['pid'])==0)?$rs->fields['nama_bebas']:$rs->fields['name_real'],
        'NAME_FAMILY' => (@intval($rs->fields['pid'])==0)?'':$rs->fields['name_marga'],
        'VALT'		=> $rs->fields['addr_str'],
        'RUANG' 	=> $rs->fields['namabed'],
        'DOCTOR_ID' => $rs->fields['doctor_id'],
        'VKODE_OBAT'=> $kode_obat,
        'VNAMA_OBAT'=> $nama_obat,
        'VJML_OBAT'	=> '',
        'EQ' 		=> $equ,
        'EQCLASS' 	=> $kls,
        'REGPID'	=> $regpid,
        'PID'		=> $this->get_var('pid'),
        'VJUMLAH' 	=> $jml,
        'SID' 		=> MYSID,
        'NAME_DOKTER' => $rs->fields['nama_dokter'],
        'FUNCTION'	=> $base->getLang('Fungsi'),
        'USER' =>$base->getLang('Pengguna'),
        'PAGE'=>$page,
        'VFROM'=> $this->get_var('from'),
        'VJMID'=> $this->get_var('jmid'),
        ));

		//----------- data row

        //data migrasi
        $sql = "SELECT c.oe_tran_serial_no,c.edate,f.pid AS doctor_id,f.nama,
                SUM(a.t_amount) AS jml
                FROM raw_bill2 a 
                    JOIN raw_cm_lkp b 
                        ON (a.charge_master_serial_no=b.charge_master_serial_no  
                        AND b.item_type_serial_no=15)
                    JOIN raw_oetrans c 
                        ON (a.oe_trans_serial_no=c.oe_tran_serial_no)
                    JOIN raw_regp d 
                        ON (c.p_register=d.p_register AND c.p_visitno=d.p_visitno AND c.mrno=d.mrno)
                    LEFT JOIN  raw_doc e 
                        ON (a.doc_serial_no=e.doc_serial_no)
                    LEFT JOIN list_dokter f 
                        ON (e.pid=f.pid)
                WHERE 
                d.regpid=$regpid
                GROUP BY c.oe_tran_serial_no,c.edate,f.pid,f.nama";

        $sql ="SELECT false WHERE 1=2";
        
        $rsr = $base->dbquery($sql);
        $no  = 1; 
		while(!$rsr->EOF)
		{
			$tpl->assignDynamic('row',array(
			'VNO'		=> $no,
			'DATE'		=> $d->dbtstamp2string(substr($rsr->fields['edate'],0,10)),
			'VNORES'	=> '['.$rsr->fields['oe_tran_serial_no'].']',
			'VDOKTER'	=> $rsr->fields['nama'],
			'VDEP'		=> $rsr->fields['nm_dept'],
			'VRUANGAN'	=> $rsr->fields['nm_ru'],
			'VTOT'		=> $rsr->fields['jml'],
			'TRID'		=> $rsr->fields['oe_tran_serial_no'] * -1
			//'VKODE'=>$rs->fields['kode_brg'],
			//'VRG'=>$rs->fields['nama_ruang'],
			//'VNAMA_OBAT'=>$rs->fields['nama_brg'],
			//'VSAT'=>$rs->fields['kode_satuan'], 
			//'VJML'=>$rs->fields['jumlah'],
			//'VDOK_LIST'=>$this->_get_doctor_name($base,$rs->fields['doctor_id'])
			));
			$tpl->parseConcatDynamic('row');
			$rsr->moveNext();
			$no++;
		}

		//$rs=$base->dbquery("select a.*,b.nama_brg,c.otoritas_d as nama_ruang  from patient_barang a,mst_barang b,mst_otoritas_d c where a.kode_brg=b.kode_brg and c.kode_otoritas_d=a.kode_ruang and a.regpid='$regpid' order by a.pbid");
		$sqlr="SELECT a.*,c.otoritas_d AS nm_ru,get_name(a.create_id) as user,
					(SELECT nama 
                     FROM list_dokter d 
                     WHERE d.pid=a.kode_dr) AS nm_dok,
					(SELECT name_formal 
                     FROM department e 
                     WHERE b.current_dept_nr=e.did) AS nm_dept,
                    (SELECT SUM(e.jumlah) 
                    FROM transaksi_d e 
                    WHERE e.kode_trans=a.kode_trans) AS total_jumlah,
                    h.is_confirmed
                    
		      FROM transaksi a
                    LEFT JOIN (SELECT f.is_confirmed, g.kode_trans
                               FROM bill_patient_row f, transaksi_d g
                               WHERE f.bill_id=g.kode_trans_d  
                                    AND f.is_confirmed='t'                      
                                    AND (f.bphid=40 OR f.bphid=16)
                               LIMIT 1) h
                        ON (h.kode_trans=a.kode_trans)
              ,regpatient b,mst_otoritas_d c
			  WHERE a.not_billed IS FALSE AND
			  		c.kode_otoritas_d=a.kode_gk AND c.kode_otoritas='2' AND c.is_apotek='0' 
                    --AND c.is_apotek IN ('0', '1') --AND c.kode_otoritas_d <> 78
                AND a.noreg=b.regpid AND b.regpid='$regpid'";
			$rsr = $base->dbquery($sqlr);
		if($rsr->EOF && $no==1)
		{
			$tpl->assign(array(
												'row'=>'',
												'KOSONG'=>"<tr bgcolor=\"#DEE0E0\"><td align=\"center\" colspan=\"8\">".$base->getLang('Data Tidak ditemukan')."&nbsp;</td></tr>"
														));
		}else{
			$tpl->assign('KOSONG','');
			//echo "tesah";
		}
		//$no='1';
		while(!$rsr->EOF)
		{
		    if ($rsr->fields["is_confirmed"] == "t")
            {
                $is_confirm = "yes";
            }                    
            else
            {
                $is_confirm = "no";
            }
              
          
			$edit  = '<a href="javascript:;" onclick="edit_row(\''.$rsr->fields['kode_trans'].'\', this, \'edit\');"><img src="images/icon/note.gif" border=0></a>';
			$hapus = '<a  href="javascript:;" onclick="delete_row(\''.$rsr->fields['kode_trans'].'\', this, \'del\');"><img src="images/cancel_admission.gif" border=0></a>';
            $tpl->assignDynamic('row',array(
			'VNO'		=> $no,
			'DATE'		=> $d->dbtstamp2string(substr($rsr->fields['tanggal'],0,10)),
			'VNORES'	=> "[".$rsr->fields['no_resep']."]",
			'VDOKTER'	=> $rsr->fields['nm_dok'],
			'VDEP'		=> $rsr->fields['nm_dept'],
			'VRUANGAN'	=> $rsr->fields['nm_ru'],
			'VTOT'		=> $rsr->fields['total_jumlah'],
			'TRID'		=> $rsr->fields['kode_trans'],
			'VFUNC'		=> $edit." &nbsp; ".$hapus,
			'VUSER'		=> $rsr->fields['user'],
            'ROWID'		=> $rsr->fields['kode_trans'],
            'ISCONFM'   => "yes",//$is_confirm,
            
            'LOCATIONDETAIL'  => '?mod=patient_obat&cmd=detail_resep&transid='.$rsr->fields['kode_trans'].'&pid='.$this->get_var('pid').'&tambahan_kasir='.$tambahan_kasir.'&regpid='.$regpid.'&'.MYSID,
            'LOCATIONEDIT'    => '?mod=patient_obat&cmd=edit_resep&id_resep='.$rsr->fields['kode_trans'].'&pid='.$this->get_var('pid').'&tambahan_kasir='.$tambahan_kasir.'&regpid='.$regpid.'&'.MYSID,
            'LOCATIONDEL'     => '?mod=patient_obat&cmd=hapus_resep&transid='.$rsr->fields['kode_trans'].'&pid='.$this->get_var('pid').'&tambahan_kasir='.$tambahan_kasir.'&regpid='.$regpid.'&'.MYSID,
			));
			$tpl->parseConcatDynamic('row');
			$rsr->moveNext();
			$no++;
		}

		$this->get_data_insert($base,$tpl,$regpid,$kode_obat,$satuan,$doc_id,$ruang);    
    
   
    //$tpl->defineDynamicBlock('rowd');
    $tpl->assign(array(
	'Judul_Baru'	=> $base->getlang('Pemakaian Obat dan Alkes'),
	'Judul_Daily'	=> $base->getlang('Resep Harian'),
    ));
    /*
    $sqlr = "select count(*) as jml from transaksi_daily td where td.noreg=$regpid";
    $rsrr = $base->dbquery($sqlr);
    $jml = $rsrr->fields['jml'];
    if ($jml>0)
    { 
        $sqld = "select td.kode_trans, td.tgl_resep, td.no_resep, td.kode_dr, td.nama_user
                 from transaksi_daily td where td.noreg=$regpid
            GROUP BY td.kode_trans, td.tgl_resep, td.no_resep, td.kode_dr, td.nama_user";
        $rsrd = $base->dbquery($sqld);
        $no = 1; 
		while(!$rsrd->EOF)
		{
            $edit_d   = '<a href="#" onclick="edit_row_d(\''.$rsrd->fields['kode_trans'].'\', this, \'edit\');"><img src="images/icon/note.gif" border=0></a>';
			$hapus_d  = '<a href="#" onclick="delete_row_d(\''.$rsrd->fields['kode_trans'].'\', this, \'del\');"><img src="images/cancel_admission.gif" border=0></a>';
			$fungsi_d = $edit_d." &nbsp; ".$hapus_d;
            if(($paskon=="2")&&($paspul==true)){
                $fungsi_d = "";
            }    
            if ($rsrd->fields["is_confirmed"] == "t")
            {
                $is_confirm = "yes";
            }                    
            else
            {
                $is_confirm = "no";
            }
            
            //echo "$paskon $paspul";
            $tpl->assignDynamic('rowd',array(
			'VNO_D'		=> $no,
			'DATE_D'	=> $d->dbtstamp2string(substr($rsrd->fields['tgl_resep'],0,10)),
            'VNORES_D'	=> '['.$rsrd->fields['no_resep'].']',
			'VUSER_D'   => $rsrd->fields['nama_user'], 
            'VDOKTER_D'	=> $base->dbGetOne("select nama from list_dokter where pid='".$rsrd->fields['kode_dr']."'"),
			'VFUNC_D'	=> $fungsi_d,
            'ROWID_D'		   => $rsrd->fields['kode_trans'],
            'LOCATIONEDIT_D'   => '?mod=patient_obat&cmd=edit_resep_daily&id_resep='.$rsrd->fields['kode_trans'].'&pid='.$this->get_var('pid').'&tambahan_kasir='.$tambahan_kasir.'&regpid='.$regpid.'&'.MYSID,
            'LOCATIONDEL_D'    => '?mod=patient_obat&cmd=hapus_resep_daily&transid='.$rsrd->fields['kode_trans'].'&pid='.$this->get_var('pid').'&tambahan_kasir='.$tambahan_kasir.'&regpid='.$regpid.'&'.MYSID,
		    'LOCATIONDETAIL_D' => '?mod=patient_obat&cmd=detail_resep_daily&transid='.$rsrd->fields['kode_trans'].'&pid='.$this->get_var('pid').'&tambahan_kasir='.$tambahan_kasir.'&regpid='.$regpid.'&'.MYSID,
            'ISCONFM_D'        => "yes",//$is_confirm,
            ));
			$tpl->parseConcatDynamic('rowd');
			$rsrd->moveNext();
			$no++;
		}
    }
    else
    {
         $tpl->assign(array(
		 'rowd'=>"<tr bgcolor=\"#DEE0E0\"><td align=\"center\" colspan=\"6\">".$base->getLang('Data Tidak ditemukan')."&nbsp;</td></tr>"
		 ));
    }   */
    if($this->get_var('from')=='rehab')
    return $tpl;
    else
    $this->tpl = $tpl;
  }/*}}}*/
//==========================================================================
	function sub_detail_resep($base)/*{{{*/
  {
		$tpl = $base->_get_tpl('detail_resep.html');
		$tpl->defineDynamicBlock('row');
		$trid=$this->get_var('transid');
		$pid=$this->get_var('pid');
		$regpid=$this->get_var('regpid');

		$from_or = $this->get_var('from_or');
		$_SESSION['from_or'] = $from_or;

		$tpl->Assign(array(
		  'PID'    => $pid,
		  'TRID'   => $trid,
		  'REGPID' => $regpid,
		  'SID'    => MYSID,
		));

		$no='1';
    if ($trid < 0) //data migrasi
    {
      //data migrasi
      $sql = "SELECT c.oe_tran_serial_no,c.edate,f.pid AS doctor_id,f.nama,b.item_code,
              a.t_amount,b.item_desc,a.qty
              FROM raw_bill2 a JOIN raw_cm_lkp b ON (a.charge_master_serial_no=b.charge_master_serial_no  AND b.item_type_serial_no=15)
              JOIN raw_oetrans c ON (a.oe_trans_serial_no=c.oe_tran_serial_no)
              JOIN raw_regp d ON (c.p_register=d.p_register AND c.p_visitno=d.p_visitno AND c.mrno=d.mrno)
              LEFT JOIN  raw_doc e ON (a.doc_serial_no=e.doc_serial_no)
              LEFT JOIN list_dokter f ON (e.pid=f.pid)
              WHERE 
              d.regpid=$regpid";

      $sql ="SELECT false WHERE 1=2";  

      $rs = $base->dbquery($sql);
      while(!$rs->EOF)
      {
        $tpl->assignDynamic('row',array(
              'VNO'=>$no,
              'VKODE'=>$rs->fields['kode_brg'],
              'VKODENEW'=>$rs->fields['item_code'],
              'VITEM'=>$rs->fields['item_desc'],
              'JML'=>$rs->fields['qty'],
              'VSAT'=>$rs->fields['satuan'],
              'VATUR'=>$rs->fields['signa']
            ));
        $tpl->parseConcatDynamic('row');
        $rs->moveNext();
        $no++;
      }
			$tpl->assign('KOSONG','');

    }

    
		$sql="SELECT * FROM transaksi_d a,mst_barang b,mst_satuan c WHERE a.kode_brg=b.kode_brg 
				AND a.kode_satuan=c.kode_satuan AND a.kode_trans='$trid'";
		//echo $sql;
		$rs = $base->dbquery($sql);
		if($rs->EOF && $trid > 0)
		{
			$tpl->assign(array(
			'row'=>'',
			'KOSONG'=>"<tr bgcolor=\"#DEE0E0\"><td align=\"center\" colspan=\"7\">Tidak ada obat yang diresepkan&nbsp;</td></tr>"
			));
		}else{
			$tpl->assign('KOSONG','');
		}
		
		$no='1';
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row',array(
						'VNO'=>$no,
						'VKODE'=>$rs->fields['kode_brg'],
						'VKODENEW'=>$rs->fields['kode_brg'],
						'VITEM'=>$rs->fields['nama_brg'],
						'JML'=>($rs->fields['satuan_dosis']!='')?$rs->fields['isi_dosis']:$rs->fields['banyak'],
						'VSAT'=>($rs->fields['satuan_dosis']!='')?$rs->fields['satuan_dosis']:$rs->fields['satuan'],
						'VATUR'=>$rs->fields['signa']
					));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
			$no++;
		}
		
		$this->tpl = $tpl;

}//end detail resep/*}}}*/

//==========================================================================
	function sub_resep_baru_old($base)/*{{{*/   
  	{    
  	    //$base->db->debug = true;		
		$regpid	    = $this->get_var('regpid',-1);
        $rawat_inap = $base->dbGetOne("SELECT is_inpatient FROM regpatient WHERE regpid=$regpid");
        $tpl        = $base->_get_tpl('resep_baru.html');
		$tpl->defineDynamicBlock('row');

		// bill sudah confirm
		$tambahan_kasir = $this->get_var('tambahan_kasir');
		if($this->is_orderable($base,$regpid)==false)
		{
			if($tambahan_kasir=='yes'){
				$tpl->assign(array(
				'VMSG'     => '',
				'VDISPLAY' => '',
				'DISABLE1' => '',
				'DISABLE'  => ''
				));
			}else{
				$tpl->assign('VMSG','<h1><center><br><br><font color=red>'.$this->error_message($base,1).'</font><br><br></center></h1>');	
				$tpl->assign(array(
					  'VDISPLAY' => 'style="display:none"',
					  'HIDE'     => 'display: none;',
					  'DISABLE1' => 'onload="return disable_form(document.all);"',
					  'DISABLE'  => 'disabled'
				));
			}
		}
		else
		{
			$tpl->assign(array(
			'VMSG'     => '',
			'VDISPLAY' => '',
			'DISABLE1' => '',
			'DISABLE'  => ''
            ));
		}
        
		$tpl->assign('Anda_Tidak_Bisa_Input_Data_Untuk_Registrasi_Pasien_yang_Lalu' , $base->getLang('Anda tidak bisa input data untuk registrasi pasien yang lalu'));
		$errmsg	 = $this->page_msg;
		$numitem = 0;
		$pid	 = $this->get_var('pid');
		$trid	 = $this->get_var('id_resep');
		
		//$trans_date = $base->dbgetone("SELECT to_char(tanggal,'YYYY-MM-DD HH24:MI:SS') FROM transaksi WHERE kode_trans='$trid'");
		$tpl->assign(array(
		'tambahan_kasir' => $tambahan_kasir,
		'VTRANSDATE' => $trans_date,
		));
		$kode_gk	= $this->get_var('kode_gk');
		$ifirmid=$base->dbGetOne("SELECT ifirm_id  FROM regpatient WHERE regpid='$regpid'");
		//cari tuslah ...
		$std_tuslah = $this->get_tuslah($base);
   
    	if (($this->get_var('inp') == '') && ($this->get_var('pesan')==''))
		{			
            $_SESSION['input_res'] = array();
            if ($trid == '') { 
                //add
                $tpl->assign('row','');
            }
		    else 
			{ 
                //edit   
				$trans_date = $base->dbgetone("SELECT to_char(tanggal,'YYYY-MM-DD HH24:MI:SS') FROM transaksi WHERE kode_trans='$trid'");
        		$tpl->assign('VTRANSDATE', $trans_date);
                
				$sql = "SELECT a.*,b.nama_brg, x.is_confirmed, x.bill_id 
                        FROM transaksi_d a 
                             JOIN bill_patient_row x ON (x.bill_id=a.kode_trans_d AND (x.bphid=40 OR x.bphid=16) AND x.title<>'Retur')
                             ,mst_barang b 
                        WHERE a.kode_brg=b.kode_brg 
                          AND a.kode_trans='$trid'";
    			$rs = $base->dbquery($sql);
    			if (!$rs->EOF){$kode_gk = $base->dbGetOne("SELECT kode_gk FROM transaksi WHERE kode_trans='$trid'");}
    			while (!$rs->EOF)
				{
					if ($rs->fields["is_confirmed"] == "t")
                    {
                        $is_confirm = "yes";
                    }                    
                    else
                    {
                        $is_confirm = "no";
                    }
  				    $data = array();
					$jumlah = $rs->fields['jumlah'];
					if ($jumlah < 0) $jumlah = 0;
					$data['ktd'] 			= $rs->fields['kode_trans_d'];
                    $data['is_confirmed'] 	= $is_confirm;
                    $data['rowid']          = $rs->fields['bill_id'];
					$data['kode_brg']    	= $rs->fields['kode_brg'];
					$data['kode_brg_asli']  = $rs->fields['kode_brg'];
					$data['banyak']      	= $rs->fields['banyak'];
					$data['signa']      	= $rs->fields['signa'];
					$data['kode_satuan'] 	= $rs->fields['kode_satuan'];
					$data['nama_brg']    	= $rs->fields['nama_brg'];
					$data['harga_satuan']   = $rs->fields['harga_satuan'];
                    $data['is_dijamin']     = $rs->fields['is_dijamin'];
					$data['jumlah']      	= $jumlah;
					$data['tuslah']      	= $std_tuslah;
					$data['exp_date']       = $rs->fields['exp_date'];
					$data['kode_supp']      = $rs->fields['kode_supp'];
					$_SESSION['input_res'][] = $data;
					$rs->moveNext();
        		}// end while
      		}// end if $trid
        }
        else
        {
            //remove data list
            if ($this->get_var('inp') == 'remove')
			{
    			$sql = "SELECT bpid FROM bill_patient_row WHERE bphid=16 AND regpid=$regpid AND bill_id=".$this->get_var('ktd',-1);//echo $sql;
    			$cek = $base->dbGetOne($sql);
    			if ($cek != '')
    			{
    				$pesan = "".$base->getLang('Edit tidak bisa dilakukan')."\\n".$base->getLang('
    				Bila nomor tagihan pasien sudah di buat oleh kasir')."\\n".$base->getLang('atau pasien sudah melakukan pembayaran')."";
    				die("<script language='javascript'>window.alert('".$pesan."');document.location='?mod=patient_obat&cmd=edit_resep&pid=".$pid.
    				"&regpid=".$regpid."&id_resep=".$this->get_var('id_resep')."&".MYSID."';</script>");
    			}
				$num = @intval($this->get_var('num'));
				if (is_array($_SESSION['input_res']))
				{
					$_SESSION['input_res'][$num] = '';
					unset($_SESSION['input_res'][$num]);
				}
            }
            //insert data list
            elseif ($this->get_var('pesan') == '')
            {
      	        $kode_brg     = $this->get_var('kode_brg');
                $stokada      = $this->get_var('jmlitem');
                $kode_satuan  = $this->get_var('kode_satuan');
                $kode_sat_def = $this->get_var('kode_satuan_default');
                $isi_kecil    = $base->dbGetOne("SELECT get_isikecil('".$kode_brg."','".$kode_satuan."')");
    			
                $data = array();
    			$data['kode_brg']        = $kode_brg;
    			$data['kode_brg_asli']   = $this->get_var('kode_brg_asli');
    			$data['banyak']          = @floatval($this->get_var('banyak',0));
                $data['banyak_konversi'] = $data['banyak'] * $isi_kecil;
    			$data['kode_satuan']     = $kode_satuan;
    			$data['signa']           = $this->get_var('signa');
    		
                //data barang
    			$sqld = "SELECT nama_brg,harga_jual,get_convert_satuan({$data['banyak']},'{$data['kode_brg']}','{$data['kode_satuan']}',
    					        kode_satuan)*harga_jual AS jumlah_total FROM mst_barang WHERE kode_brg='{$data['kode_brg']}'";
    			$rsd  = $base->dbquery($sqld);
    
    			//init new value to session
    			$data['nama_brg']      = $rsd->fields['nama_brg'];
                $data['harga_satuan']  = $this->get_var('harga_perusahaan');//$this->_get_hargaobat($base,$data['kode_brg'],$data['kode_satuan'],$ifirmid,$rawat_inap,$regpid);
                if ($data['nama_brg'] == '') $errmsg = '\nError: Item '.$data['kode_brg'].' not found.';
    			if ($data['banyak'] <= 0) $errmsg .= '\nError: Amount must be positive. ';
    			$data['jumlah']		   = round(@floatval($this->get_var('banyak',0))*$data['harga_satuan'],0);//$rsd->fields['jumlah_total'];
    			$data['tuslah']        = $std_tuslah;
                $data['is_dijamin']    = $this->get_var('is_dijamin_input');
    			$regpid                = @intval($this->get_var('regpid',-1));
    			$doctor_id             = @intval($this->get_var('doctor_id',-1));
                if ($errmsg == '') //valid
    	        {
    				//check if same regpid and kode_brg and kode_satuan is exists
                    $total =$data['banyak_konversi'];
                    foreach ($_SESSION['input_res'] as $k=>$v)
         			{
         			    if (($v['regpid'] == $data['regpid']) && ($v['kode_brg'] == $data['kode_brg']))
    			   		{
    			   		    $total = $total + $_SESSION['input_res'][$k]['banyak_konversi'];
                        }    
                    }
                    
                    if($total <= $stokada)
                    {
                        $found = false;
                        foreach ($_SESSION['input_res'] as $k=>$v)
             			{
        			   		if (($v['regpid'] == $data['regpid']) && ($v['kode_brg'] == $data['kode_brg']) && ($v['kode_satuan'] == $data['kode_satuan']))
        			   		{
                                $found = true;
                                $_SESSION['input_res'][$k]['banyak'] += $data['banyak'];
                                $_SESSION['input_res'][$k]['banyak_konversi'] += $data['banyak_konversi'];
                                $_SESSION['input_res'][$k]['jumlah'] += $data['jumlah'];
                                break;
                            }
         			    }
                        if (!$found)
             			{//add to session
    				        $_SESSION['input_res'][] = $data;
                        }
                    }
                    else
                    {
                        echo "<script>alert('".$base->getLang('Stok tidak mencukupi, jumlah tersedia ').$stokada." ".$kode_sat_def."')</script>";
                    }
          		    
				}
            }
            //var_dump($_SESSION['input_res']);
        }// end if get_var('inp')

        if (isset($_SESSION['input_res']))
        {
            //loop through session data
            $j = 0;
            if (is_array($_SESSION['input_res']))
            foreach ($_SESSION['input_res'] as $k=>$v)
            {
                $j++;
        		$numitem++;
                $VPAS = $VNORM = '';
                if ($v['pid'])
                {
                    $VNORM = $this->get_medical_record_id($v['pid']);
                    $VPAS = '<a href="?mod=patient_select&pid='.$v['pid'].'&cmd=view_detail&'.MYSID.'">
                             <img src="images/icon/'.$this->get_sex_image($v['sex']).'" alt="'.
                    $this->get_sex($v['sex']).'" border="0" >'.$v['nama_pasien'].'</a>';
                }
                $v['harga_satuan'] = ($v['harga_satuan']==NULL)?0:$v['harga_satuan'];
        		$tpl->assignDynamic('row', array(
                'ROWID'     => $v['rowid'],
                'ISCONFM'   => $v['is_confirmed'],
                'VKTD'		=> $v['ktd'],
    			'VNORM'		=> $j,
    			'VPAS'		=> $VPAS,
    			'VKODE'   	=> $v['kode_brg'],
    			'VKODEASLI' => $v['kode_brg_asli'],
    			'VITEM'   	=> $v['nama_brg'],
    			'VJUMLAH' 	=> $v['banyak'],
    			'VHARGA'	=> $v['harga_satuan'],
                'ISDIJAMIN' => $v['is_dijamin'],
    			'VSUB'		=> round($v['harga_satuan'] * $v['banyak'],0),
    			'VNUM'    	=> $k,
    			'VSAT'    	=> $v['kode_satuan']
            	));
            	$tpl->parseConcatDynamic('row');
    			$jml=round($v['harga_satuan'] * $v['banyak'],0);
    			$tot=$tot + intval($jml);
            }
            if (count($_SESSION['input_res']) == 0){$tpl->assign('row','');}
        }
        $jml_tuslah = $std_tuslah * $numitem;
        $_gudang_person = $base->dbgetOne("SELECT gudang FROM web_users WHERE pid = ".$_SESSION['userdata']->pid);
        $_gudang_person_arr = ($_gudang_person != '') ? unserialize($_gudang_person) : array();
        $_gudang_person_in = implode(',', $_gudang_person_arr);
        
        if($_SESSION['userdata']->is_admin == 't') // admin
          $_addsql = "";
        else
          $_addsql = ($_gudang_person_in != '') ? " AND a.kode_otoritas_d IN (".$_gudang_person_in.") " : " AND 1=2"; 
   	    
         $sql = "SELECT a.otoritas_d,a.kode_otoritas_d FROM mst_otoritas_d a 
              WHERE a.is_apotek='0' AND kode_otoritas='2' {$_addsql} order by otoritas_d asc ";
        $rs  = $base->dbquery($sql);
        //only on gb
        $sql = "SELECT nama,pid FROM list_dokter";
        $rss = $base->dbquery($sql);
        //nomor resep
        $is_rawatinap = false;
        $tipe_admit = $this->get_admit_type($base,$regpid);
        if ($tipe_admit == 0) $is_rawatinap = true;
    	$dok = trim($this->get_var('dr_id'))!=''?$this->get_var('dr_id'):$base->dbGetOne("SELECT doctor_id  FROM regpatient WHERE regpid='$regpid'");
        $tpl->assign(array(
			'NOJAMIN'			=> $base->getLang('tidak dijamin oleh perusahaan.\nYakin proses akan tetap dilakukan?'),
			'NOHARGA'           => $base->getLang('belum memiliki harga sesuai group dan kelasnya.\nApakah transaksi akan diteruskan dengan memakai harga standar?'),
			'NOSTANDAR'         => $base->getLang('belum memiliki harga standar sesuai kelasnya.\nTambah data gagal'),
			'NOCUKUP'			=> $base->getLang('Jumlah tidak mencukupi, jumlah tersedia'),
			'CDEL'				=> $base->getLang('Data akan dihapus ?'),
		
			'LIST'				=> $base->getLang('Pemakaian Obat dan Alkes di Ruangan'),
			'TGL'				=> $base->getLang('Tanggal'),
			'PASIEN'			=> $base->getlang('Nama Pasien'),
			'NOREG'				=> $base->getlang('No Registrasi'),
			'DOK'				=> $base->getLang('Dokter'),
			'NORES'				=> $base->getLang('No Kode Resep'),
			'RUANG'				=> $base->getLang('Ruangan Pemakaian Obat dan Alkes'),
			'CARI_OBAT'				=> $base->getLang('Cari Nama Obat'),
			'simpan_data'		=> $base->getLang('simpan'),
			'Kode_Item'			=> $base->getLang('kode item'),
			'nama_Item'			=> $base->getLang('Nama item'),
			'Pilihan_Item'		=> $base->getLang('pilihan item'),
			'Harga'				=> $base->getLang('harga'),
			'Jumlah'			=> $base->getLang('jumlah'),
			'Satuan'			=> $base->getLang('satuan'),
			'Satuan_tes'		=> $base->getLang('Satuan tes'),
			'Tutup'				=> $base->getLang('tutup'),
			'SID'				=> MYSID,
			'NAMA_OBAT'		    => $base->getLang('Nama Obat'),
			'KODE_OBAT'		    => $base->getLang('Kode Obat'),
			'List_Resep_Baru'	=> $base->getLang('List resep baru'),
			'Nama_Item'		    => $base->getLang('Nama Item'),
			'JUMLAH'			=> $base->getLang('Jumlah'),
			'NAMA'			    => $base->getLang('Nama Pasien'),
			'SAT'				=> $base->getLang('Satuan'),
			'KET'				=> $base->getLang('Keterangan'),
			'INSERT'			=> $base->getLang('Insert To List'),
			'Pemakaian Obat/Alkes'=> $base->getLang('Pemakaian Obat/Alkes'),
			'Anda_tidak_boleh_input_resep_untuk_pasien_yang_sudah_keluar'=>$base->getLang('anda tidak boleh input pasien yang sudah keluar'),
			'Jumlah_tidak_mencukupi,jumlah_tersedia'=>$base->getLang('Jumlah tidak mencukupi,jumlah_tersedia'),
			'VRUANG'    => $rs->getMenu2('kode_gk',$kode_gk,true,false,0,'class="textbox" id="kode_gk" onChange="window.location.replace(\'?mod=patient_obat&cmd=resep_baru&regpid='.$regpid.'&pid='.$pid.'&kode_gk=\'+this.options[this.selectedIndex].value+\'&ooid='.$this->get_var('ooid').'&from_or='.$this->get_var('from_or').'&tambahan_kasir='.$this->get_var('tambahan_kasir', $this->get_var('tkasir')).'&'.MYSID.'\')"'),
			'VDOK'		=> $rss->getMenu2('dr_id',$dok,false,false,0,'class="textbox"'),
			'VKET'		=> $this->get_var('keterangan'),
			'VNORES'	=> $this->get_next_noresep($base,$is_rawatinap),
			'NORM'		=> $base->getLang('No RM'),
			'VPASIEN'	=> $base->dbGetOne("SELECT (coalesce(name_real,'')||' '||coalesce(name_marga,'')) as nama FROM person WHERE pid='$pid'"),
			'ERR'		=> $errmsg,
			'NUMVAL'	=> $numitem,
			'VTOT'		=> round($tot,2),
			'VREGPID'	=> $regpid,
			'VREGPIDNEW'=> $base->dbGetOne("SELECT no_reg FROM regpatient WHERE regpid='$regpid'"),
			'VPID'		=> $pid,
			'GK'		=> $base->getLang('Gudang Asal'),
			'OOID'		=> $this->get_var('ooid'),
			'FROM_OR'	=> $this->get_var('from_or'),
			'VTUSLAH'   => $jml_tuslah,
			'VTOTAL'    => round($tot+$jml_tuslah,2),
			'tambahan_kasir' => $this->get_var('tambahan_kasir', $this->get_var('tkasir', $this->get_var('penrek'))),
			'VPENREK'		 => $this->get_var('penrek'),
			'tkasir' 	=> $this->get_var('tkasir'),
			'Pemakaian_Obat' 	=> $base->getLang('Pemakaian Obat'),
			'Fungsi' 	=> $base->getLang('Fungsi'),
        ));

        $sql = "SELECT satuan,kode_satuan FROM mst_satuan";
        $rs  = $base->dbquery($sql);
    	$kd_br = $this->get_var('kd_br');
    	$sql_nm_br = "SELECT b.nama_brg FROM stok_gudang_kecil a,mst_barang b WHERE a.isold='f' and a.kode_brg=b.kode_brg and a.kode_gk='$kode_gk'
				and b.kode_brg='$kd_br' and date(now())<= date(a.exp_date)";
        $tpl->assign(array(
	  	'VITEM_NAME'=> ($kd_br)?$exist=$base->dbGetOne($sql_nm_br):'',
	  	'VITEM_KODE'=> ($exist!='')?$kd_br:'',
		'VITEM_KODE_ASLI'=> '',
	  	'VDISP'		=> ($exist!='')?'':'none',	  
	  	'JAVA'		=> ($exist=='' && $this->get_var('findItem')=='t')?"window.alert('Item tidak tersedia');":'',
      	'CBSAT'   	=> $rs->getMenu2('kode_satuan','',false,false,0,'class="textbox" id="kode_satuan"'),
      	'TRID'    	=> $this->get_var('id_resep'),
    	));				

        //cek bila pasien sdh keluar
        if ($regpid == '') $regpid = -1;
        $sql = "SELECT is_discharged FROM regpatient WHERE regpid=$regpid";
        $cek = $base->dbGetOne($sql);
        if (($cek == 't') && ($this->get_var('cmd') == 'resep_baru') && ($this->get_var('ktd') == ''))
        	{$tpl->assign('JAVA','disable_submit();window.close();');}
       	$this->tpl = $tpl;       
    }//end resep baru/*}}}*/
	
	function sub_resep_baru($base)/*{{{*/   
  	{    
  //	    $base->db->debug = true;
        
        $page = $this->get_var('page');
		$regpid	    = $this->get_var('regpid',-1);
        $rawat_inap = $base->dbGetOne("SELECT is_inpatient FROM regpatient WHERE regpid=$regpid");
        $tpl        = $base->_get_tpl('resep_baru.html');
		$tpl->defineDynamicBlock('row');
        $from = $this->get_var('from');
        $jmid= $this->get_var('jmid');

    	$this->check_login($base, $regpid,true);

		// bill sudah confirm
		$tambahan_kasir = $this->get_var('tambahan_kasir');
		if($this->is_orderable($base,$regpid)==false)
		{
			if($tambahan_kasir=='yes'){
				$tpl->assign(array(
				'VMSG'     => '',
				'VDISPLAY' => '',
				'DISABLE1' => '',
				'DISABLE'  => ''
				));
			}else{
				$tpl->assign('VMSG','<h1><center><br><br><font color=red>'.$this->error_message($base,1).'</font><br><br></center></h1>');	
				$tpl->assign(array(
					  'VDISPLAY' => 'style="display:none"',
					  'HIDE'     => 'display: none;',
					  'DISABLE1' => 'onload="return disable_form(document.all);"',
					  'DISABLE'  => 'disabled'
				));
			}
		}
		else
		{
			$tpl->assign(array(
			'VMSG'     => '',
			'VDISPLAY' => '',
			'DISABLE1' => '',
			'DISABLE'  => ''
            ));
		}
        
		$tpl->assign('Anda_Tidak_Bisa_Input_Data_Untuk_Registrasi_Pasien_yang_Lalu' , $base->getLang('Anda tidak bisa input data untuk registrasi pasien yang lalu'));
		$errmsg	 = $this->page_msg;
		$numitem = 0;
		$pid	 = $this->get_var('pid');
		$trid	 = $this->get_var('id_resep');
		
		//$trans_date = $base->dbgetone("SELECT to_char(tanggal,'YYYY-MM-DD HH24:MI:SS') FROM transaksi WHERE kode_trans='$trid'");
		$tpl->assign(array(
		'tambahan_kasir' => $tambahan_kasir,
		'VTRANSDATE' => $trans_date,
		));
		$kode_gk	= $this->get_var('kode_gk');
		$ifirmid=$base->dbGetOne("SELECT ifirm_id  FROM regpatient WHERE regpid='$regpid'");
		//cari tuslah ...
		$std_tuslah = $this->get_tuslah($base);
   
    	if (($this->get_var('inp') == '') && ($this->get_var('pesan')==''))
		{			
            $_SESSION['input_res'] = array();
            if ($trid == '') { 
                //add
                $tpl->assign('row','');
            }
		    else 
			{
                //edit   							
				$noresep = $base->dbGetOne("SELECT no_resep FROM transaksi Where kode_trans='$trid'");
				$trans_date = $base->dbgetone("SELECT to_char(tanggal,'YYYY-MM-DD HH24:MI:SS') FROM transaksi WHERE kode_trans='$trid'");
        		$tpl->assign('VTRANSDATE', $trans_date);
                
				$sql = "SELECT a.*,b.nama_brg, x.is_confirmed, x.bill_id, c.is_consignee,
                               CASE WHEN a.satuan_dosis ISNULL OR a.satuan_dosis='' THEN a.kode_satuan ELSE a.satuan_dosis || ':::' || a.kode_satuan END AS list_satuan 
                        FROM transaksi_d a 
                             JOIN bill_patient_row x ON (x.bill_id=a.kode_trans_d AND (x.bphid=40 OR x.bphid=43 OR x.bphid=16) AND x.title<>'Retur')
                             ,mst_barang b, mst_kel_brg c
                        WHERE a.kode_brg=b.kode_brg AND b.kel_brg=c.kel_brg
                          AND a.kode_trans='$trid'";
    			$rs = $base->dbquery($sql);
				
    			if (!$rs->EOF){
					$kode_gk = $base->dbGetOne("SELECT kode_gk FROM transaksi WHERE kode_trans='$trid'");					
				}
    			while (!$rs->EOF)
				{
					if ($rs->fields["is_confirmed"] == "t")
                    {
                        $is_confirm = "yes";
                    }                    
                    else
                    {
                        $is_confirm = "no";
                    }
					$jumlah = $rs->fields['jumlah'];
					if ($jumlah < 0) $jumlah = 0;
					
					$tpl->assignDynamic('row', array(
						'VPERIODE_ID'	=> $rs->fields['periode_id'],
						'ROWID'         => $rs->fields['bill_id'],
						'ISCONFM'       => $is_confirm,
						'VKTD'		    => $rs->fields['kode_trans_d'],
						'VNORM'		    => $no++,
						'VKODE_BRG'   	=> $rs->fields['kode_brg'],
						'VKODEASLI'     => $rs->fields['kode_brg'],
						'VNAMA_BRG'   	=> $rs->fields['nama_brg'],
						'VJUMLAH' 	    => ($rs->fields['satuan_dosis']!='')?str_replace('.00','',$rs->fields['isi_dosis']):str_replace('.00','',$rs->fields['banyak']),
						'VHARGA'	    => $rs->fields['harga_satuan'],
						'ISDIJAMIN'     => $rs->fields['is_dijamin'],
						'VSUB'		    => round($rs->fields['harga_satuan'] * $rs->fields['banyak'],0),
						'VSAT'    	    => $rs->fields['kode_satuan'],
						'VLIST_SATUAN'  => trim($rs->fields['list_satuan'],':::'),
						'VISI_DOSIS'    => $rs->fields['isi_dosis'],
						'VIS_CONSIGNEE' => $rs->fields['is_consignee'],
					));
					$tpl->parseConcatDynamic('row');
										
					$rs->moveNext();
        		}// end while
      		}// end if $trid
        }
        else
        {
            //remove data list
            if ($this->get_var('inp') == 'remove')
			{
    			$sql = "SELECT bpid FROM bill_patient_row WHERE bphid=16 AND regpid=$regpid AND bill_id=".$this->get_var('ktd',-1);//echo $sql;
    			$cek = $base->dbGetOne($sql);
    			if ($cek != '')
    			{
    				$pesan = "".$base->getLang('Edit tidak bisa dilakukan')."\\n".$base->getLang('
    				Bila nomor tagihan pasien sudah di buat oleh kasir')."\\n".$base->getLang('atau pasien sudah melakukan pembayaran')."";
    				die("<script language='javascript'>window.alert('".$pesan."');document.location='?mod=patient_obat&cmd=edit_resep&pid=".$pid.
    				"&regpid=".$regpid."&id_resep=".$this->get_var('id_resep')."&".MYSID."';</script>");
    			}
				$num = @intval($this->get_var('num'));
				if (is_array($_SESSION['input_res']))
				{
					$_SESSION['input_res'][$num] = '';
					unset($_SESSION['input_res'][$num]);
				}
            }
            //insert data list
            elseif ($this->get_var('pesan') == '')
            {
      	        $kode_brg     = $this->get_var('kode_brg');
                $stokada      = $this->get_var('jmlitem');
                $kode_satuan  = $this->get_var('kode_satuan');
                $kode_sat_def = $this->get_var('kode_satuan_default');
                $isi_kecil    = $base->dbGetOne("SELECT get_isikecil('".$kode_brg."','".$kode_satuan."')");
    			
                $data = array();
    			$data['kode_brg']        = $kode_brg;
    			$data['kode_brg_asli']   = $this->get_var('kode_brg_asli');
    			$data['banyak']          = @floatval($this->get_var('banyak',0));
                $data['banyak_konversi'] = $data['banyak'] * $isi_kecil;
    			$data['kode_satuan']     = $kode_satuan;
    			$data['signa']           = $this->get_var('signa');
    		
                //data barang
    			$sqld = "SELECT nama_brg,harga_jual,get_convert_satuan({$data['banyak']},'{$data['kode_brg']}','{$data['kode_satuan']}',
    					        kode_satuan)*harga_jual AS jumlah_total FROM mst_barang WHERE kode_brg='{$data['kode_brg']}'";
    			$rsd  = $base->dbquery($sqld);
    
    			//init new value to session
    			$data['nama_brg']      = $rsd->fields['nama_brg'];
                $data['harga_satuan']  = $this->get_var('harga_perusahaan');//$this->_get_hargaobat($base,$data['kode_brg'],$data['kode_satuan'],$ifirmid,$rawat_inap,$regpid);
                if ($data['nama_brg'] == '') $errmsg = '\nError: Item '.$data['kode_brg'].' not found.';
    			if ($data['banyak'] <= 0) $errmsg .= '\nError: Amount must be positive. ';
    			$data['jumlah']		   = round(@floatval($this->get_var('banyak',0))*$data['harga_satuan'],0);//$rsd->fields['jumlah_total'];
    			$data['tuslah']        = $std_tuslah;
                $data['is_dijamin']    = $this->get_var('is_dijamin_input');
    			$regpid                = @intval($this->get_var('regpid',-1));
    			$doctor_id             = @intval($this->get_var('doctor_id',-1));
                if ($errmsg == '') //valid
    	        {
    				//check if same regpid and kode_brg and kode_satuan is exists
                    $total =$data['banyak_konversi'];
                    foreach ($_SESSION['input_res'] as $k=>$v)
         			{
         			    if (($v['regpid'] == $data['regpid']) && ($v['kode_brg'] == $data['kode_brg']))
    			   		{
    			   		    $total = $total + $_SESSION['input_res'][$k]['banyak_konversi'];
                        }    
                    }
                    
                    if($total <= $stokada)
                    {
                        $found = false;
                        foreach ($_SESSION['input_res'] as $k=>$v)
             			{
        			   		if (($v['regpid'] == $data['regpid']) && ($v['kode_brg'] == $data['kode_brg']) && ($v['kode_satuan'] == $data['kode_satuan']))
        			   		{
                                $found = true;
                                $_SESSION['input_res'][$k]['banyak'] += $data['banyak'];
                                $_SESSION['input_res'][$k]['banyak_konversi'] += $data['banyak_konversi'];
                                $_SESSION['input_res'][$k]['jumlah'] += $data['jumlah'];
                                break;
                            }
         			    }
                        if (!$found)
             			{//add to session
    				        $_SESSION['input_res'][] = $data;
                        }
                    }
                    else
                    {
                        echo "<script>alert('".$base->getLang('Stok tidak mencukupi, jumlah tersedia ').$stokada." ".$kode_sat_def."')</script>";
                    }
          		    
				}
            }
            //var_dump($_SESSION['input_res']);
        }// end if get_var('inp')

        $jml_tuslah = $std_tuslah * $numitem;
        $_gudang_person = $base->dbgetOne("SELECT gudang FROM web_users WHERE pid = ".$_SESSION['userdata']->pid);
         $_gudang_person_arr = ($_gudang_person != '') ? unserialize($_gudang_person) : array();
         $_gudang_person_in = implode(',', $_gudang_person_arr);
       	
				$_gudang_person_arr = $base->dbGetOne("SELECT ARRAY(SELECT a.kode_gk FROM mst_gudang_poli a, regpatient b WHERE a.did = b.current_dept_nr AND b.regpid = $regpid)");
        $_gudang_person_in = trim($_gudang_person_arr, '{}"');
       	
				$_gudang_room_arr = $base->dbGetOne("SELECT ARRAY(SELECT a.kode_gk FROM mst_gudang_room a, regpatient b, vhotel_allbed c WHERE b.current_bed_nr = c.hbid AND c.room_prefix = a.room AND b.regpid = $regpid)");
        $_gudang_room_in = trim($_gudang_room_arr, '{}"');
        
        //if($_SESSION['userdata']->is_admin == 't') // admin
         // $_addsql = "";
        //else
          $_addsql = ($_gudang_person_in != '') ? " AND a.kode_otoritas_d IN (".$_gudang_person_in.") " : " AND 1=2"; 
          // $_addsql = ($_gudang_room_in != '') ? " AND a.kode_otoritas_d IN (".$_gudang_room_in.") " : " AND 1=2"; 
	//  $_addsql = ($_gudang_person != '') ? " AND a.kode_otoritas_d IN (".$_gudang_person.") " : " AND 1=2";
   	    
/*        if($regpid){
            $cek_dept = $base->dbGetone("SELECT current_dept_nr FROM regpatient WHERE regpid = ".$regpid);
            if($cek_dept == 5){
                    if(!$kode_gk){
                       $gudang_ranap = $base->dbGetone("SELECT setup_value FROM global_setup WHERE setup_name = 'gudang_ip' ");
                        //$gudang_ranap = 123;
//											echo $gudang_ranap;
  //                      $add_gudang = " AND a.kode_otoritas_d = $gudang_ranap";
                        $kode_gk = $gudang_ranap;
                    }
            }else if($cek_dept == 18){
                    if(!$kode_gk){
                       $gudang_ranap = $base->dbGetone("SELECT setup_value FROM global_setup WHERE setup_name = 'gudang_igd' ");
                        //$gudang_ranap = 81;
//                        $add_gudang = " AND a.kode_otoritas_d = $gudang_ranap";
                        $kode_gk = $gudang_ranap;
                    }
            }else{
                $add_gudang = "";
            }
        }
*/


        $sql = "SELECT a.otoritas_d, a.kode_otoritas_d FROM mst_otoritas_d a WHERE a.is_apotek = '0' AND a.kode_otoritas = '2' {$_addsql} {$add_gudang} ORDER BY a.otoritas_d";
        //echo $sql;
        $rs  = $base->dbquery($sql);
        //only on gb
        $sql = "SELECT nama,pid FROM list_dokter";
        $rss = $base->dbquery($sql);
        //nomor resep
        $is_rawatinap = false;
        $tipe_admit = $this->get_admit_type($base,$regpid);
        if ($tipe_admit == 0) $is_rawatinap = true;
    	$dok = trim($this->get_var('dr_id'))!=''?$this->get_var('dr_id'):$base->dbGetOne("SELECT doctor_id  FROM regpatient WHERE regpid='$regpid'");
        $tpl->assign(array(
			'NOJAMIN'			=> $base->getLang('tidak dijamin oleh perusahaan.\nYakin proses akan tetap dilakukan?'),
			'NOHARGA'           => $base->getLang('belum memiliki harga sesuai group dan kelasnya.\nApakah transaksi akan diteruskan dengan memakai harga standar?'),
			'NOSTANDAR'         => $base->getLang('belum memiliki harga standar sesuai kelasnya.\nTambah data gagal'),
			'NOCUKUP'			=> $base->getLang('Jumlah tidak mencukupi, jumlah tersedia'),
			'CDEL'				=> $base->getLang('Data akan dihapus ?'),
		
			'LIST'				=> $base->getLang('Pemakaian Obat dan Alkes di Ruangan'),
			'TGL'				=> $base->getLang('Tanggal'),
			'PASIEN'			=> $base->getlang('Nama Pasien'),
			'NOREG'				=> $base->getlang('No Pendaftaran'),
			'DOK'				=> $base->getLang('Dokter'),
			'NORES'				=> $base->getLang('No Kode Resep'),
			'RUANG'				=> $base->getLang('Ruangan Pemakaian Obat dan Alkes'),
			'CARI_OBAT'				=> $base->getLang('Cari Nama Obat'),
			'simpan_data'		=> $base->getLang('simpan'),
			'Kode_Item'			=> $base->getLang('kode item'),
			'nama_Item'			=> $base->getLang('Nama item'),
			'Pilihan_Item'		=> $base->getLang('pilihan item'),
			'Harga'				=> $base->getLang('harga'),
			'Jumlah'			=> $base->getLang('jumlah'),
			'Satuan'			=> $base->getLang('satuan'),
			'Satuan_tes'		=> $base->getLang('Satuan tes'),
			'Tutup'				=> $base->getLang('tutup'),
			'SID'				=> MYSID,
			'NAMA_OBAT'		    => $base->getLang('Nama Obat'),
			'KODE_OBAT'		    => $base->getLang('Kode Obat'),
			'List_Resep_Baru'	=> $base->getLang('List resep baru'),
			'Nama_Item'		    => $base->getLang('Nama Item'),
			'JUMLAH'			=> $base->getLang('Jumlah'),
			'NAMA'			    => $base->getLang('Nama Pasien'),
			'SAT'				=> $base->getLang('Satuan'),
			'KET'				=> $base->getLang('Keterangan'),
			'INSERT'			=> $base->getLang('Insert To List'),
			'Pemakaian Obat/Alkes'=> $base->getLang('Pemakaian Obat/Alkes'),
			'Anda_tidak_boleh_input_resep_untuk_pasien_yang_sudah_keluar'=>$base->getLang('anda tidak boleh input pasien yang sudah keluar'),
			'Jumlah_tidak_mencukupi,jumlah_tersedia'=>$base->getLang('Jumlah tidak mencukupi,jumlah_tersedia'),
			'VRUANG'    => $rs->getMenu2('kode_gk',$kode_gk,true,false,0,'class="textbox" id="kode_gk" onChange="window.location.replace(\'?mod=patient_obat&cmd=resep_baru&page='.$page.'&from='.$this->get_var('from').'&regpid='.$regpid.'&pid='.$pid.'&kode_gk=\'+this.options[this.selectedIndex].value+\'&ooid='.$this->get_var('ooid').'&from_or='.$this->get_var('from_or').'&tambahan_kasir='.$this->get_var('tambahan_kasir', $this->get_var('tkasir')).'&'.MYSID.'\')"'),
			'VDOK'		=> $rss->getMenu2('dr_id',$dok,false,false,0,'class="textbox"'),
			'VKET'		=> $this->get_var('keterangan'),
			// 'VNORES'	=> ($trid == '' )?$this->get_next_noresep($base,$is_rawatinap) : $noresep,
            # 'VNORES'    => $trid == '' ? $this->_get_next_noresep($base, $regpid) : $noresep,
            'VNORES'    => $trid == '' ? $this->get_no_resep_rev($base, 'f', $kode_gk) : $noresep,
			'NORM'		=> $base->getLang('No RM'),
			'VPASIEN'	=> $base->dbGetOne("SELECT (coalesce(name_real,'')||' '||coalesce(name_marga,'')) as nama FROM person WHERE pid='$pid'"),
			'ERR'		=> $errmsg,
			'NUMVAL'	=> $numitem,
			'VTOT'		=> round($tot,2),
			'VREGPID'	=> $regpid,
			'VREGPIDNEW'=> $base->dbGetOne("SELECT no_reg FROM regpatient WHERE regpid='$regpid'"),
			'VPID'		=> $pid,
			'GK'		=> $base->getLang('Gudang Asal'),
			'OOID'		=> $this->get_var('ooid'),
			'FROM_OR'	=> $this->get_var('from_or'),
			'VTUSLAH'   => $jml_tuslah,
			'VTOTAL'    => round($tot+$jml_tuslah,2),
			'tambahan_kasir' => $this->get_var('tambahan_kasir', $this->get_var('tkasir', $this->get_var('penrek'))),
			'VPENREK'		 => $this->get_var('penrek'),
			'tkasir' 	=> $this->get_var('tkasir'),
			'Pemakaian_Obat' 	=> $base->getLang('Pemakaian Obat'),
			'Fungsi' 	=> $base->getLang('Fungsi'),
            'PAGE'=>$page,
            'VFROM'=> $from,
            'VJMID'=> $jmid,
        ));

        $sql = "SELECT satuan,kode_satuan FROM mst_satuan";
        $rs  = $base->dbquery($sql);
    	$kd_br = $this->get_var('kd_br');
    	$sql_nm_br = "SELECT b.nama_brg FROM stok_gudang_kecil a,mst_barang b WHERE a.isold='f' and a.kode_brg=b.kode_brg and a.kode_gk='$kode_gk'
				and b.kode_brg='$kd_br' and date(now())<= date(a.exp_date)";
        $tpl->assign(array(
	  	'VITEM_NAME'=> ($kd_br)?$exist=$base->dbGetOne($sql_nm_br):'',
	  	'VITEM_KODE'=> ($exist!='')?$kd_br:'',
		'VITEM_KODE_ASLI'=> '',
	  	'VDISP'		=> ($exist!='')?'':'none',	  
	  	'JAVA'		=> ($exist=='' && $this->get_var('findItem')=='t')?"window.alert('Item tidak tersedia');":'',
      	'CBSAT'   	=> $rs->getMenu2('kode_satuan','',false,false,0,'class="textbox" id="kode_satuan"'),
      	'TRID'    	=> $this->get_var('id_resep'),
    	));				

        //cek bila pasien sdh keluar
        if ($regpid == '') $regpid = -1;
        $sql = "SELECT is_discharged FROM regpatient WHERE regpid=$regpid";
        $cek = $base->dbGetOne($sql);
        if (($cek == 't') && ($this->get_var('cmd') == 'resep_baru') && ($this->get_var('ktd') == ''))
        	{$tpl->assign('JAVA','disable_submit();window.close();');}
       	$this->tpl = $tpl;       
    }//end resep baru/*}}}*/

//function _get_hargaobat($base,$kode_brg,$kode_satuan,$ifirmid='',$rawat_inap)/*{{{*/
/*{	
	$sql="SELECT KODE_BRG,KODE_SATUAN,hna,persenop,persenip,sellingop,sellingip FROM MST_BARANG where kode_brg='{$kode_brg}'";
	$rs 	= $base->dbquery($sql);
	$sql	="SELECT * FROM BARANG_SATUAN WHERE KODE_BRG='{$kode_brg}' AND KODE_SATUAN ='{$kode_satuan}'";
    $rsd 	= $base->dbquery($sql);
	$pisi	= @intval($rsd->fields['isikecil']);
	$persen_default = 0;   
	   if ($ifirmid != '')
	   {	
			//jika pasien  rumah sakit penjamin rumah sakit
			if ($ifirmid == '6044') // Pasien karyawan ke harga dasar
			{
				$hrgjual= $rs->fields['hna']* $pisi;
			}
			elseif ($ifirmid == '0')
			{	
				if ($rawat_inap == 't')
				{
					$hrgjual= $rs->fields['sellingip']* $pisi;
				}
		    else
			{
				$hrgjual= $rs->fields['sellingop']* $pisi;
			}
		}		
        else //'perusahaan
        {
			$rec3 = $base->dbquery("select ifirm_id,pengali_harga_obat,parent_firm from insurance_firm where ifirm_id='{$ifirmid}'");
		  if (is_null($rec3->fields['pengali_harga_obat']) or $rec3->fields['pengali_harga_obat'] == 0)
          {
            $persen_default = 0;
          }
		  else
		  {
            $persen_default = @intval($rec3->fields['pengali_harga_obat']);
          }
         			
		  if ($rawat_inap == 't')
          { 
            $hrgjual=($rs->fields['sellingip']*$pisi) + (($persen_default / 100) * ($rs->fields['sellingip']* $pisi));
          }
          else
   		  {
            $hrgjual=($rs->fields['sellingop']*$pisi) + (($persen_default / 100) * ($rs->fields['sellingop']* $pisi));
          }
		}			
	  }	
      else  //  pasien biasa
      {
		 	//echo('MASUK SINI BUKAN perusahaan');
		if ($rawat_inap == 't')
        {
          $hrgjual= $rs->fields['sellingip'] * $pisi;
        }
        else
        {
          $hrgjual= $rs->fields['sellingop'] * $pisi;
        }
      } 
		return $hrgjual; 
    
}*//*}}}*/

//function _get_hargaobat($base,$kode_brg,$kode_satuan,$ifirmid='',$rawat_inap)/*{{{*/
/*{	
	$sql = "SELECT a.kode_brg, c.nama_brg, a.kode_satuan , 
                   d.selling as harga , c.hna,
                   SUM(a.vol*b.isikecil) AS volume_sisa 
            FROM gl_transdetail a
            JOIN barang_satuan b ON (a.kode_brg=b.kode_brg)
            JOIN mst_barang c ON (c.kode_brg=a.kode_brg  AND a.kode_satuan=b.kode_satuan)
            LEFT JOIN mst_harga_perusahaan d ON (a.kode_brg=d.kode_brg AND d.fgid=1 AND d.hcid=0)
            WHERE a.kode_brg = b.kode_brg 
              AND a.kode_satuan = b.kode_satuan
              AND a.kode_brg = '{$kode_brg}'
            GROUP BY a.kode_brg, c.nama_brg, a.kode_satuan,d.selling, c.hna 
            HAVING SUM(a.vol*b.isikecil) <> 0
            ORDER BY a.kode_brg";
    //print_r("<pre>".$sql."</pre>");
    $rs   = $base->dbquery($sql);
	$hargajual = @intval($rs->fields['harga']);
    $sql  = "SELECT * FROM BARANG_SATUAN WHERE KODE_BRG='{$kode_brg}' AND KODE_SATUAN ='{$kode_satuan}'";
    $rsd  = $base->dbquery($sql);
	$pisi = @intval($rsd->fields['isikecil']);
	$persen_default = 0;   
	if ($ifirmid != '')
	{	
		//jika pasien  rumah sakit penjamin rumah sakit
		if ($ifirmid == '6044') // Pasien karyawan ke harga dasar
		{
			$hrgjual= $hargajual* $pisi;
		}
		elseif ($ifirmid == '0')
		{	
			if ($rawat_inap == 't')
			{
				$hrgjual= $hargajual* $pisi;
			}
    	    else
    		{
    			$hrgjual= $hargajual * $pisi;
    		}
    	}		
        else //'perusahaan
        {
            $rec3 = $base->dbquery("select ifirm_id,pengali_harga_obat,parent_firm from insurance_firm where ifirm_id='{$ifirmid}'");
            if (is_null($rec3->fields['pengali_harga_obat']) or $rec3->fields['pengali_harga_obat'] == 0)
            {
                $persen_default = 0;
            }
            else
            {
                $persen_default = @intval($rec3->fields['pengali_harga_obat']);
            }
            
            if ($rawat_inap == 't')
            { 
                $hrgjual=($hargajual*$pisi) + (($persen_default / 100) * ($hargajual* $pisi));
            }
            else
            {
                $hrgjual=($hargajual*$pisi) + (($persen_default / 100) * ($hargajual* $pisi));
            }
        }			
    }	
    else  //  pasien biasa
    {
        //echo('MASUK SINI BUKAN perusahaan');
        if ($rawat_inap == 't')
        {
            $hrgjual= $hargajual * $pisi;
        }
        else
        {
            $hrgjual= $hargajual * $pisi;
        }
    } 
    
	return $hrgjual; 
    
}/*}}}*/

//ditutup erik tgl 22 juni 2010
//function _get_hargaobat($base,$kode_brg,$kode_satuan,$ifirmid=0,$rawat_inap,$regpid)/*{{{*/
/*{	
    //NB : pengecekan obat tidak dijamin pada saat insert di jquery
    //cek ifirm id jika ada atau tidakditemukan atau kosong atau habis kontrak
    $sql = "select count(*) from insurance_firm where ifirm_id = $ifirmid and end_date > now()";
	$jml = $base->dbGetOne($sql);
    if(($ifirmid!= 0)&&($jml>0))
	{
        //pasien dijamin
        //cari grup perusahaan FGID nya, init 1 sbg standar group
        $sqlg = "select a.fgid from insurance_firm a, firm_group b where a.fgid=b.fgid and a.ifirm_id = $ifirmid";
	    $fgid = $base->dbGetOne($sqlg);
        if(!$fgid) $fgid = 1;
        //cek rawat inap atau jalan, init 0 sbg standar kelas
        if($rawat_inap=="t")
        {
            //cari kelasnya
            $sqlk = "select d.hcid
            from regpatient a, hotel_bed b, hotel_room c, hotel_class d
            where a.current_bed_nr = b.hbid and
                  b.hrid = c.hrid and
                  c.hcid = d.hcid and
                  a.regpid = $regpid";
            $hcid = $base->dbGetOne($sqlk);
            if(!$hcid) $hcid = 0;     
        }
        else
        {
            $hcid = 0;
        }
        
    }
    else
    {
        //pasien kaga dijamin
        $fgid = 1;
        $hcid = 0;
    }
    $sqlh  = "select * from mst_harga_perusahaan where fgid=$fgid and hcid=$hcid and kode_brg='$kode_brg'";
    $harga = $base->dbquery($sqlh);
    print_r($sqlh. " ".$harga->fields['selling']);
    exit();
	return $hrgjual; 
    
}/*}}}*/
//==========

//==========================================================================
//function _get_hargaobat($base,$kode_brg,$kode_satuan,$ifirmid='',$rawat_inap)/*{{{*/
/*{	
	$sql="SELECT KODE_BRG,KODE_SATUAN,hna,persenop,persenip,sellingop,sellingip FROM MST_BARANG where kode_brg='{$kode_brg}'";
	$rs 	= $base->dbquery($sql);
	$sql	="SELECT * FROM BARANG_SATUAN WHERE KODE_BRG='{$kode_brg}' AND KODE_SATUAN ='{$kode_satuan}'";
    $rsd 	= $base->dbquery($sql);
	$pisi	= @intval($rsd->fields['isikecil']);
	$persen_default = 0;   
	   if ($ifirmid != '')
	   {	
			//jika pasien  rumah sakit penjamin rumah sakit
			if ($ifirmid == '6044') // Pasien karyawan ke harga dasar
			{
				$hrgjual= $rs->fields['hna']* $pisi;
			}
			elseif ($ifirmid == '0')
			{	
				if ($rawat_inap == 't')
				{
					$hrgjual= $rs->fields['sellingip']* $pisi;
				}
		    else
			{
				$hrgjual= $rs->fields['sellingop']* $pisi;
			}
		}		
        else //'perusahaan
        {
			$rec3 = $base->dbquery("select ifirm_id,pengali_harga_obat,parent_firm from insurance_firm where ifirm_id='{$ifirmid}'");
		  if (is_null($rec3->fields['pengali_harga_obat']) or $rec3->fields['pengali_harga_obat'] == 0)
          {
            $persen_default = 0;
          }
		  else
		  {
            $persen_default = @intval($rec3->fields['pengali_harga_obat']);
          }
         			
		  if ($rawat_inap == 't')
          { 
            $hrgjual=($rs->fields['sellingip']*$pisi) + (($persen_default / 100) * ($rs->fields['sellingip']* $pisi));
          }
          else
   		  {
            $hrgjual=($rs->fields['sellingop']*$pisi) + (($persen_default / 100) * ($rs->fields['sellingop']* $pisi));
          }
		}			
	  }	
      else  //  pasien biasa
      {
		 	//echo('MASUK SINI BUKAN perusahaan');
		if ($rawat_inap == 't')
        {
          $hrgjual= $rs->fields['sellingip'] * $pisi;
        }
        else
        {
          $hrgjual= $rs->fields['sellingop'] * $pisi;
        }
      } 
		return $hrgjual; 
    
}/*}}}*/
  
	function sub_resep_baru_reuse ($base)/*{{{*/   
  	{    
  //	    $base->db->debug = true;
        
        $page = $this->get_var('page');
		$regpid	    = $this->get_var('regpid',-1);
        $rawat_inap = $base->dbGetOne("SELECT is_inpatient FROM regpatient WHERE regpid=$regpid");
        $tpl        = $base->_get_tpl('resep_baru_reuse.html');
		$tpl->defineDynamicBlock('row');
        $from = $this->get_var('from');
        $jmid= $this->get_var('jmid');

    	$this->check_login($base, $regpid,true);

		// bill sudah confirm
		$tambahan_kasir = $this->get_var('tambahan_kasir');
		if($this->is_orderable($base,$regpid)==false)
		{
			if($tambahan_kasir=='yes'){
				$tpl->assign(array(
				'VMSG'     => '',
				'VDISPLAY' => '',
				'DISABLE1' => '',
				'DISABLE'  => ''
				));
			}else{
				$tpl->assign('VMSG','<h1><center><br><br><font color=red>'.$this->error_message($base,1).'</font><br><br></center></h1>');	
				$tpl->assign(array(
					  'VDISPLAY' => 'style="display:none"',
					  'HIDE'     => 'display: none;',
					  'DISABLE1' => 'onload="return disable_form(document.all);"',
					  'DISABLE'  => 'disabled'
				));
			}
		}
		else
		{
			$tpl->assign(array(
			'VMSG'     => '',
			'VDISPLAY' => '',
			'DISABLE1' => '',
			'DISABLE'  => ''
            ));
		}
        
		$tpl->assign('Anda_Tidak_Bisa_Input_Data_Untuk_Registrasi_Pasien_yang_Lalu' , $base->getLang('Anda tidak bisa input data untuk registrasi pasien yang lalu'));
		$errmsg	 = $this->page_msg;
		$numitem = 0;
		$pid	 = $this->get_var('pid');
		$trid	 = $this->get_var('id_resep');
		
		//$trans_date = $base->dbgetone("SELECT to_char(tanggal,'YYYY-MM-DD HH24:MI:SS') FROM transaksi WHERE kode_trans='$trid'");
		$tpl->assign(array(
		'tambahan_kasir' => $tambahan_kasir,
		'VTRANSDATE' => $trans_date,
		));
		$kode_gk	= $this->get_var('kode_gk');
		$ifirmid=$base->dbGetOne("SELECT ifirm_id  FROM regpatient WHERE regpid='$regpid'");
		//cari tuslah ...
		$std_tuslah = $this->get_tuslah($base);
   
    	if (($this->get_var('inp') == '') && ($this->get_var('pesan')==''))
		{			
            $_SESSION['input_res'] = array();
            if ($trid == '') { 
                //add
                $tpl->assign('row','');
            }
		    else 
			{
                //edit   							
				$noresep = $base->dbGetOne("SELECT no_resep FROM transaksi Where kode_trans='$trid'");
				$trans_date = $base->dbgetone("SELECT to_char(tanggal,'YYYY-MM-DD HH24:MI:SS') FROM transaksi WHERE kode_trans='$trid'");
        		$tpl->assign('VTRANSDATE', $trans_date);
                
				$sql = "SELECT a.*,b.nama_brg, x.is_confirmed, x.bill_id, c.is_consignee,
                               CASE WHEN a.satuan_dosis ISNULL OR a.satuan_dosis='' THEN a.kode_satuan ELSE a.satuan_dosis || ':::' || a.kode_satuan END AS list_satuan 
                        FROM transaksi_d a 
                             JOIN bill_patient_row x ON (x.bill_id=a.kode_trans_d AND (x.bphid=40 OR x.bphid=43 OR x.bphid=16) AND x.title<>'Retur')
                             ,mst_barang b, mst_kel_brg c
                        WHERE a.kode_brg=b.kode_brg AND b.kel_brg=c.kel_brg
                          AND a.kode_trans='$trid'";
    			$rs = $base->dbquery($sql);
				
    			if (!$rs->EOF){
					$kode_gk = $base->dbGetOne("SELECT kode_gk FROM transaksi WHERE kode_trans='$trid'");					
				}
    			while (!$rs->EOF)
				{
					if ($rs->fields["is_confirmed"] == "t")
                    {
                        $is_confirm = "yes";
                    }                    
                    else
                    {
                        $is_confirm = "no";
                    }
					$jumlah = $rs->fields['jumlah'];
					if ($jumlah < 0) $jumlah = 0;
					
					$tpl->assignDynamic('row', array(
						'VPERIODE_ID'	=> $rs->fields['periode_id'],
						'ROWID'         => $rs->fields['bill_id'],
						'ISCONFM'       => $is_confirm,
						'VKTD'		    => $rs->fields['kode_trans_d'],
						'VNORM'		    => $no++,
						'VKODE_BRG'   	=> $rs->fields['kode_brg'],
						'VKODEASLI'     => $rs->fields['kode_brg'],
						'VNAMA_BRG'   	=> $rs->fields['nama_brg'],
						'VJUMLAH' 	    => ($rs->fields['satuan_dosis']!='')?str_replace('.00','',$rs->fields['isi_dosis']):str_replace('.00','',$rs->fields['banyak']),
						'VHARGA'	    => $rs->fields['harga_satuan'],
						'ISDIJAMIN'     => $rs->fields['is_dijamin'],
						'VSUB'		    => round($rs->fields['harga_satuan'] * $rs->fields['banyak'],0),
						'VSAT'    	    => $rs->fields['kode_satuan'],
						'VLIST_SATUAN'  => trim($rs->fields['list_satuan'],':::'),
						'VISI_DOSIS'    => $rs->fields['isi_dosis'],
						'VIS_CONSIGNEE' => $rs->fields['is_consignee'],
					));
					$tpl->parseConcatDynamic('row');
										
					$rs->moveNext();
        		}// end while
      		}// end if $trid
        }
        else
        {
            //remove data list
            if ($this->get_var('inp') == 'remove')
			{
    			$sql = "SELECT bpid FROM bill_patient_row WHERE bphid=16 AND regpid=$regpid AND bill_id=".$this->get_var('ktd',-1);//echo $sql;
    			$cek = $base->dbGetOne($sql);
    			if ($cek != '')
    			{
    				$pesan = "".$base->getLang('Edit tidak bisa dilakukan')."\\n".$base->getLang('
    				Bila nomor tagihan pasien sudah di buat oleh kasir')."\\n".$base->getLang('atau pasien sudah melakukan pembayaran')."";
    				die("<script language='javascript'>window.alert('".$pesan."');document.location='?mod=patient_obat&cmd=edit_resep&pid=".$pid.
    				"&regpid=".$regpid."&id_resep=".$this->get_var('id_resep')."&".MYSID."';</script>");
    			}
				$num = @intval($this->get_var('num'));
				if (is_array($_SESSION['input_res']))
				{
					$_SESSION['input_res'][$num] = '';
					unset($_SESSION['input_res'][$num]);
				}
            }
            //insert data list
            elseif ($this->get_var('pesan') == '')
            {
      	        $kode_brg     = $this->get_var('kode_brg');
                $stokada      = $this->get_var('jmlitem');
                $kode_satuan  = $this->get_var('kode_satuan');
                $kode_sat_def = $this->get_var('kode_satuan_default');
                $isi_kecil    = $base->dbGetOne("SELECT get_isikecil('".$kode_brg."','".$kode_satuan."')");
    			
                $data = array();
    			$data['kode_brg']        = $kode_brg;
    			$data['kode_brg_asli']   = $this->get_var('kode_brg_asli');
    			$data['banyak']          = @floatval($this->get_var('banyak',0));
                $data['banyak_konversi'] = $data['banyak'] * $isi_kecil;
    			$data['kode_satuan']     = $kode_satuan;
    			$data['signa']           = $this->get_var('signa');
    		
                //data barang
    			$sqld = "SELECT nama_brg,harga_jual,get_convert_satuan({$data['banyak']},'{$data['kode_brg']}','{$data['kode_satuan']}',
    					        kode_satuan)*harga_jual AS jumlah_total FROM mst_barang WHERE kode_brg='{$data['kode_brg']}'";
    			$rsd  = $base->dbquery($sqld);
    
    			//init new value to session
    			$data['nama_brg']      = $rsd->fields['nama_brg'];
                $data['harga_satuan']  = $this->get_var('harga_perusahaan');//$this->_get_hargaobat($base,$data['kode_brg'],$data['kode_satuan'],$ifirmid,$rawat_inap,$regpid);
                if ($data['nama_brg'] == '') $errmsg = '\nError: Item '.$data['kode_brg'].' not found.';
    			if ($data['banyak'] <= 0) $errmsg .= '\nError: Amount must be positive. ';
    			$data['jumlah']		   = round(@floatval($this->get_var('banyak',0))*$data['harga_satuan'],0);//$rsd->fields['jumlah_total'];
    			$data['tuslah']        = $std_tuslah;
                $data['is_dijamin']    = $this->get_var('is_dijamin_input');
    			$regpid                = @intval($this->get_var('regpid',-1));
    			$doctor_id             = @intval($this->get_var('doctor_id',-1));
                if ($errmsg == '') //valid
    	        {
    				//check if same regpid and kode_brg and kode_satuan is exists
                    $total =$data['banyak_konversi'];
                    foreach ($_SESSION['input_res'] as $k=>$v)
         			{
         			    if (($v['regpid'] == $data['regpid']) && ($v['kode_brg'] == $data['kode_brg']))
    			   		{
    			   		    $total = $total + $_SESSION['input_res'][$k]['banyak_konversi'];
                        }    
                    }
                    
                    if($total <= $stokada)
                    {
                        $found = false;
                        foreach ($_SESSION['input_res'] as $k=>$v)
             			{
        			   		if (($v['regpid'] == $data['regpid']) && ($v['kode_brg'] == $data['kode_brg']) && ($v['kode_satuan'] == $data['kode_satuan']))
        			   		{
                                $found = true;
                                $_SESSION['input_res'][$k]['banyak'] += $data['banyak'];
                                $_SESSION['input_res'][$k]['banyak_konversi'] += $data['banyak_konversi'];
                                $_SESSION['input_res'][$k]['jumlah'] += $data['jumlah'];
                                break;
                            }
         			    }
                        if (!$found)
             			{//add to session
    				        $_SESSION['input_res'][] = $data;
                        }
                    }
                    else
                    {
                        echo "<script>alert('".$base->getLang('Stok tidak mencukupi, jumlah tersedia ').$stokada." ".$kode_sat_def."')</script>";
                    }
          		    
				}
            }
            //var_dump($_SESSION['input_res']);
        }// end if get_var('inp')

        $jml_tuslah = $std_tuslah * $numitem;
        $_gudang_person = $base->dbgetOne("SELECT gudang FROM web_users WHERE pid = ".$_SESSION['userdata']->pid);
		$_gudang_person_arr = ($_gudang_person != '') ? unserialize($_gudang_person) : array();
		$_gudang_person_in = implode(',', $_gudang_person_arr);
       	
		$_gudang_person_arr = $base->dbGetOne("SELECT ARRAY(SELECT a.kode_gk FROM mst_gudang_poli a, regpatient b WHERE a.did = b.current_dept_nr AND b.regpid = $regpid)");
        $_gudang_person_in = trim($_gudang_person_arr, '{}"');
       	
		$_gudang_room_arr = $base->dbGetOne("SELECT ARRAY(SELECT a.kode_gk FROM mst_gudang_room a, regpatient b, vhotel_allbed c WHERE b.current_bed_nr = c.hbid AND c.room_prefix = a.room AND b.regpid = $regpid)");
        $_gudang_room_in = trim($_gudang_room_arr, '{}"');
        
		$_addsql = ($_gudang_person_in != '') ? " AND a.kode_otoritas_d IN (".$_gudang_person_in.") " : " AND 1=2"; 

        $gk_reuse = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'gudang_reuse'");

        $sql = "SELECT a.otoritas_d, a.kode_otoritas_d FROM mst_otoritas_d a WHERE a.kode_otoritas_d IN ($gk_reuse) ORDER BY a.otoritas_d";
        //echo $sql;
        $rs  = $base->dbquery($sql);
        //only on gb
        $sql = "SELECT nama,pid FROM list_dokter";
        $rss = $base->dbquery($sql);
        //nomor resep
        $is_rawatinap = false;
        $tipe_admit = $this->get_admit_type($base,$regpid);
        if ($tipe_admit == 0) $is_rawatinap = true;
    	$dok = trim($this->get_var('dr_id'))!=''?$this->get_var('dr_id'):$base->dbGetOne("SELECT doctor_id  FROM regpatient WHERE regpid='$regpid'");
        $tpl->assign(array(
			'NOJAMIN'			=> $base->getLang('tidak dijamin oleh perusahaan.\nYakin proses akan tetap dilakukan?'),
			'NOHARGA'           => $base->getLang('belum memiliki harga sesuai group dan kelasnya.\nApakah transaksi akan diteruskan dengan memakai harga standar?'),
			'NOSTANDAR'         => $base->getLang('belum memiliki harga standar sesuai kelasnya.\nTambah data gagal'),
			'NOCUKUP'			=> $base->getLang('Jumlah tidak mencukupi, jumlah tersedia'),
			'CDEL'				=> $base->getLang('Data akan dihapus ?'),
		
			'LIST'				=> $base->getLang('Pemakaian Obat dan Alkes di Ruangan'),
			'TGL'				=> $base->getLang('Tanggal'),
			'PASIEN'			=> $base->getlang('Nama Pasien'),
			'NOREG'				=> $base->getlang('No Pendaftaran'),
			'DOK'				=> $base->getLang('Dokter'),
			'NORES'				=> $base->getLang('No Kode Resep'),
			'RUANG'				=> $base->getLang('Ruangan Pemakaian Obat dan Alkes'),
			'CARI_OBAT'				=> $base->getLang('Cari Nama Obat'),
			'simpan_data'		=> $base->getLang('simpan'),
			'Kode_Item'			=> $base->getLang('kode item'),
			'nama_Item'			=> $base->getLang('Nama item'),
			'Pilihan_Item'		=> $base->getLang('pilihan item'),
			'Harga'				=> $base->getLang('harga'),
			'Jumlah'			=> $base->getLang('jumlah'),
			'Satuan'			=> $base->getLang('satuan'),
			'Satuan_tes'		=> $base->getLang('Satuan tes'),
			'Tutup'				=> $base->getLang('tutup'),
			'SID'				=> MYSID,
			'NAMA_OBAT'		    => $base->getLang('Nama Obat'),
			'KODE_OBAT'		    => $base->getLang('Kode Obat'),
			'List_Resep_Baru'	=> $base->getLang('List resep baru'),
			'Nama_Item'		    => $base->getLang('Nama Item'),
			'JUMLAH'			=> $base->getLang('Jumlah'),
			'NAMA'			    => $base->getLang('Nama Pasien'),
			'SAT'				=> $base->getLang('Satuan'),
			'KET'				=> $base->getLang('Keterangan'),
			'INSERT'			=> $base->getLang('Insert To List'),
			'Pemakaian Obat/Alkes'=> $base->getLang('Pemakaian Obat/Alkes'),
			'Anda_tidak_boleh_input_resep_untuk_pasien_yang_sudah_keluar'=>$base->getLang('anda tidak boleh input pasien yang sudah keluar'),
			'Jumlah_tidak_mencukupi,jumlah_tersedia'=>$base->getLang('Jumlah tidak mencukupi,jumlah_tersedia'),
			'VRUANG'    => $rs->getMenu2('kode_gk',$kode_gk,false,false,0,'class="textbox" id="kode_gk"'),
			'VDOK'		=> $rss->getMenu2('dr_id',$dok,false,false,0,'class="textbox"'),
			'VKET'		=> $this->get_var('keterangan'),
			// 'VNORES'	=> ($trid == '' )?$this->get_next_noresep($base,$is_rawatinap) : $noresep,
            # 'VNORES'    => $trid == '' ? $this->_get_next_noresep($base, $regpid) : $noresep,
            'VNORES'    => $trid == '' ? $this->get_no_resep_rev($base, 'f', $kode_gk) : $noresep,
			'NORM'		=> $base->getLang('No RM'),
			'VPASIEN'	=> $base->dbGetOne("SELECT (coalesce(name_real,'')||' '||coalesce(name_marga,'')) as nama FROM person WHERE pid='$pid'"),
			'ERR'		=> $errmsg,
			'NUMVAL'	=> $numitem,
			'VTOT'		=> round($tot,2),
			'VREGPID'	=> $regpid,
			'VREGPIDNEW'=> $base->dbGetOne("SELECT no_reg FROM regpatient WHERE regpid='$regpid'"),
			'VPID'		=> $pid,
			'GK'		=> $base->getLang('Gudang Asal'),
			'OOID'		=> $this->get_var('ooid'),
			'FROM_OR'	=> $this->get_var('from_or'),
			'VTUSLAH'   => $jml_tuslah,
			'VTOTAL'    => round($tot+$jml_tuslah,2),
			'tambahan_kasir' => $this->get_var('tambahan_kasir', $this->get_var('tkasir', $this->get_var('penrek'))),
			'VPENREK'		 => $this->get_var('penrek'),
			'tkasir' 	=> $this->get_var('tkasir'),
			'Pemakaian_Obat' 	=> $base->getLang('Pemakaian Obat'),
			'Fungsi' 	=> $base->getLang('Fungsi'),
            'PAGE'=>$page,
            'VFROM'=> $from,
            'VJMID'=> $jmid,
        ));

        $sql = "SELECT satuan,kode_satuan FROM mst_satuan";
        $rs  = $base->dbquery($sql);
    	$kd_br = $this->get_var('kd_br');
    	$sql_nm_br = "SELECT b.nama_brg FROM stok_gudang_kecil a,mst_barang b WHERE a.isold='f' and a.kode_brg=b.kode_brg and a.kode_gk='$kode_gk'
				and b.kode_brg='$kd_br' and date(now())<= date(a.exp_date)";
        $tpl->assign(array(
	  	'VITEM_NAME'=> ($kd_br)?$exist=$base->dbGetOne($sql_nm_br):'',
	  	'VITEM_KODE'=> ($exist!='')?$kd_br:'',
		'VITEM_KODE_ASLI'=> '',
	  	'VDISP'		=> ($exist!='')?'':'none',	  
	  	'JAVA'		=> ($exist=='' && $this->get_var('findItem')=='t')?"window.alert('Item tidak tersedia');":'',
      	'CBSAT'   	=> $rs->getMenu2('kode_satuan','',false,false,0,'class="textbox" id="kode_satuan"'),
      	'TRID'    	=> $this->get_var('id_resep'),
    	));				

        //cek bila pasien sdh keluar
        if ($regpid == '') $regpid = -1;
        $sql = "SELECT is_discharged FROM regpatient WHERE regpid=$regpid";
        $cek = $base->dbGetOne($sql);
        if (($cek == 't') && ($this->get_var('cmd') == 'resep_baru') && ($this->get_var('ktd') == ''))
        	{$tpl->assign('JAVA','disable_submit();window.close();');}
       	$this->tpl = $tpl;       
    }//end resep baru/*}}}*/

	function sub_act_resep_baru_old($base)/*{{{*/
	{
		#if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;	
		// echo "<pre>";
		// print_r($this->P);
		// print_r($this->Q);
		// echo "</pre>";
		// die();		
        $page = $this->get_var('page');
		$base->kcfg['soft_error'] = false;
		$base->db->beginTrans();
		
        $kode_gk        = $this->get_var('kode_gk');
	$this->_lock_sql($base,$kode_gk);
		
		$regpid			= $this->get_var('regpid');
		$pid			= $this->get_var('pid');		
		$tambahan_kasir = $this->get_var('tambahan_kasir');
		$id_resep   	= $this->get_var('id_resep');
		$nores   		= $this->get_var('nores2');
		$trans_date 	= $this->get_var('trans_date');
		$is_rawatinap 	= false;
		$tipe_admit 	= $this->get_admit_type($base,$regpid);
		$penrek 		= $this->get_var('penrek');
		$nama_pasien 	= $base->dbGetOne("SELECT (name_real) as nama FROM person WHERE pid='$pid'");
		$psn_prshn		= $base->dbGetOne("select ifirm_id from regpatient where regpid='".$regpid."'");
		$rawat_inap 	= $base->dbGetOne("select is_inpatient from regpatient where regpid='".$regpid."'");
		
		$kode_brg 		= $this->get_var('kode_brg');
		$nama_brg 		= $this->get_var('nama_brg');
		$banyak 		= $this->get_var('jumlah');
		$harga_satuan	= $this->get_var('harga');
		$kode_satuan 	= $this->get_var('kode_satuan_default');
        $satuan_dosis   = $this->get_var('kode_satuan');
        $isi_dosis      = $this->get_var('isi_dosis',1);
		$periode_id			= $this->get_var('periode_id');
		
		if($penrek=='yes') $tambahan_kasir='yes';		
		if ($tipe_admit == '0') $is_rawatinap = true;
		
		$record['status']		 = 0;
		$record['kode_gk']		 = $this->get_var('kode_gk');
		$record['kode_dr']		 = $this->get_var('dr_id');
		//$record['total']		 = $this->get_var('total'); ngisi'a di bawah
		$record['nama_pasien']	 = $nama_pasien;		
		$record['noreg']		 = $regpid;
		$record['is_paid']		 = 't';
		$record['is_paketrawat'] = 't';
		$record['is_perusahaan'] = ($psn_prshn!="")?'t':'f';
		$record['noreg_new']	 = $this->get_var('noreg_new');
		$record['modify_id'] 	 = $_SESSION['userdata']->pid;
		$record['create_id'] 	 = $_SESSION['userdata']->pid;
		$record['total_nett']	 = $this->get_var('total');
		$record['asal_pasien']	 = ($is_rawatinap==true)?'RAWAT INAP':'RAWAT JALAN';
		$record['norm'] 		 = $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid='".$regpid."'");
		$record['nama_pasien']	 = $base->dbGetOne("select name_real from person where pid='".$pid."'");
		$record['nama_user']	 = $base->dbGetOne("select name_real from person where pid='".$_SESSION['userdata']->pid."'");
		$record['keterangan']	 = $this->get_var('keterangan');					
		
		//echo $rawat_inap;
		if ($rawat_inap=='t') {
			$current_bed_nr	= $base->dbGetOne("select current_bed_nr from regpatient where regpid='".$regpid."'");
			$kode_ruang		= $base->dbGetOne("select hcid from vhotel_bed where hbid=$current_bed_nr");
		} else {
			$kode_ruang	= $base->dbGetOne("select current_dept_nr from regpatient where regpid=".$regpid."");
		}
		
		$record['kode_ruang']	= $kode_ruang;
		
		if($id_resep!='') 
			$real_trans_date = $base->dbGetone("select tgl_resep from transaksi a where a.kode_trans = $id_resep");
			//$real_trans_date = $trans_date; 
		else 
			$real_trans_date = 'now()';		
			
		$record['tanggal']	= $real_trans_date;
		
		if($id_resep!='')
		{
			// cek dulu jumlah lama sebelum edit, kalo jumlah baru lebih besar maka batalkan proses edit
			//foreach($_SESSION['input_res'] as $kk=>$vv)
			$total=0;
			foreach($kode_brg as $kk=>$kde_brg)
			{				
				$sat_kcl = $base->dbgetone("SELECT kode_satuan FROM mst_barang WHERE kode_brg = '".$kde_brg."'");				
				$rscek   = $base->dbquery("SELECT a.kode_brg,a.banyak, a.kode_satuan
										 FROM transaksi_d a
										 WHERE a.kode_brg = '".$kde_brg."' AND a.kode_trans = ".$id_resep." ");
				$item_baru=false;
				if(!$rscek->EOF)
				{												 
					$jmlh_lama=$base->dbGetOne("select get_convert_satuan('".$rscek->fields['banyak']."','".$kde_brg."','".$rscek->fields['kode_satuan']."','".$sat_kcl."')");
				}
				else
				{
					$item_baru =true;
				}
				$jmlh_baru = $base->dbGetOne("select get_convert_satuan('".$banyak[$kk]."','".$kde_brg."','".$kode_satuan[$kk]."','".$sat_kcl."')");
				if($jmlh_baru > $jmlh_lama AND !$item_baru)
				{
					echo "<script language='JavaScript'>alert('".$base->getLang('Jumlah baru untuk item ').$nama_brg[$kk]." ".$base->getLang("yang diedit tidak boleh lebih besar dari jumlah lama. Kalau lebih besar, buat resep baru. Jumlah lama : ").$jmlh_lama." ".str_replace(" ","",$rscek->fields['kode_satuan']).". ".$base->getLang("Jumlah baru")." : ".$jmlh_baru." ".str_replace(" ","",$kode_satuan[$kk]).".');</script>";
					die("<script language='javascript'>window.location.replace('?mod=patient_obat&cmd=edit_resep&id_resep=$id_resep&pid=$pid&regpid=$regpid&".MYSID."');</script>");
					//return $this->sub_resep_baru($base);
				}
			}
			
			//delete transaksi
			$kode_resep = $base->dbgetone("select no_resep from transaksi where kode_trans = '".$id_resep."'");
			$ok = $base->dbquery("DELETE from transaksi where kode_trans = '".$id_resep."'");

			if(!$ok)
			{
				$base->db->rollbackTrans();
				die("<script language='JavaScript'>alert(".$base->getLang('Edit pemakaian obat dan alkes tidak dapat dilakukan').");window.close();</script>");
			}
			
			$ok = $base->dbquery("DELETE from transaksi_d where kode_trans = '".$id_resep."'");		
			if(!$ok)
			{
				$base->db->rollbackTrans();
				die("<script language='JavaScript'>alert(".$base->getLang('Edit pemakaian obat dan alkes tidak dapat dilakukan').");window.close();</script>");
			}
			//delete gl_transaksi
			$gltid =  $base->dbgetone("select gltid from gl_trans where gttid = 10 and reff_code = '".$kode_resep."'");
			if($gltid != '')
			{
			    if($ok)
				$ok = $base->dbquery("UPDATE gl_trans SET modify_id= ".$_SESSION['userdata']->pid.",  modify_time=now() WHERE gltid = ".$gltid." ");               
				if($ok)
                $ok = $base->dbquery("UPDATE gl_transdetail SET modify_id= ".$_SESSION['userdata']->pid.",  modify_time=now() WHERE gltid = ".$gltid." ");             
				if($ok)
                $ok = $base->dbquery("SELECT reverse_journal_by_gltid(".$gltid.")");
			}
			else
			{
				$ok = false;    
			}
			
			if(!$ok)
			{
				$base->db->rollbackTrans();
				die("<script language='JavaScript'>alert(".$base->getLang('Edit pemakaian obat dan alkes tidak dapat dilakukan').");window.close();</script>");
			}
		}
		
		//if (is_array($_SESSION['input_res']))
		if (!empty($this->P['kode_brg']))
		{
            
			$msg_error ='Proses Gagal !';  
			$std_tuslah = $this->get_tuslah($base);
			$record['no_resep']= ($id_resep=='')?$this->get_next_noresep($base,$is_rawatinap):$nores;
			$sqls = array();
			$sql  = "SELECT * FROM transaksi WHERE 1=2";
			$rs   = $base->dbquery($sql);
			$sql  = "SELECT * FROM transaksi_d WHERE 1=2";
			$rss  = $base->dbquery($sql);
				
			$record['kode_trans'] = $base->dbGetOne("select nextval('public.transapotik_seq'::text) as tid");
			$sql = $base->db->getInsertSQL($rs,$record);			
			
            $ok  = $base->dbquery($sql);

			if(!$ok)
			{
				$base->db->rollbackTrans();
				$this->page_msg = $base->getLang($msg_error);
				//die('debug');
				return $this->sub_resep_baru($base);
			}
			
			$ifirm_id = $this->get_firm_id_by_reg($base,$regpid);
			// masuk ke gl trans
			$rec_gl = array();
			$rec_gl['gttid'] = 10;
			$rec_gl['description'] = 'GS PID#'.$nama_pasien." ".$pid;
			$rec_gl['modify_id']   = $_SESSION['userdata']->pid;
			$rec_gl['create_id']   = $_SESSION['userdata']->pid;
			$rec_gl['trans_date']  = 'now()';//$real_trans_date;
			$rec_gl['gcid']        = 1;
			$rec_gl['is_posted']   = 'f';
			$rec_gl['kode_gk']     = $record['kode_gk'];
			$rec_gl['other_id']    = $pid;
			$rec_gl['reff_id']     = $this->get_var('dr_id');
			$rec_gl['regpid']      = $regpid;
			$rec_gl['reff_name']   = $nama_pasien;
			$rec_gl['reff_code']   = $record['no_resep'];
			
			$rs_gl = $base->dbquery("SELECT * FROM gl_trans WHERE 1=2");
			$sql_insert = $base->db->getInsertSQL($rs_gl,$rec_gl);
						
			if($ok)
				 $ok  = $base->dbquery($sql_insert);
			
			$gltid_curr  = $base->dbgetone("SELECT currval('gl_trans_gltid_seq')");
			$rs_gl_d_ins = $base->dbquery("SELECT * FROM gl_transdetail WHERE 1=2");
			
			//foreach($_SESSION['input_res'] as $k=>$v)
			foreach($kode_brg as $k=>$kd_brg)
			{
				$rec = array();
				
				//if($ifirm_id != '') $v['is_dijamin'] = 't';
				if(!$ok)
					break;
					
				if($this->get_var('is_dijamin')=='t'){
					$rec['harga_jaminan'] = $harga_satuan[$k];
				}else{
					$rec['harga_jaminan'] = 0;
				}
				
                if($kode_satuan[$k]!=$satuan_dosis[$k]){
                    
                    $jum_pesan               = $banyak[$k] / $isi_dosis[$k];
                    $rec['satuan_dosis']	 = $satuan_dosis[$k];
				    $rec['isi_dosis']	 	 = $isi_dosis[$k];
                }
                else {
                    
                    $jum_pesan               = $banyak[$k];    
                    $rec['satuan_dosis']	 = '';
				    $rec['isi_dosis']	 	 = 0;
                }
                
				$rec['periode_id']	 = $periode_id;
				$rec['kode_brg']	 = $kd_brg;
				$rec['banyak']	 	 = $jum_pesan;
				if($harga_satuan[$k]==0 || $harga_satuan[$k] =='' || $harga_satuan[$k] == 'null')
				{
					$base->db->rollbackTrans();
                    #die("<script language='JavaScript'>alert(".$base->getLang('Belum Ada Harga Untuk item : '.$nama_brg[$k].'').");window.close();</script>");
					die("<script language='JavaScript'>alert('Belum Ada Harga Untuk item ".$nama_brg[$k]."');window.close();</script>");
				}
				$rec['harga_satuan'] = $harga_satuan[$k];
				$rec['kode_satuan']  = $kode_satuan[$k];
				$rec['id_dijamin']   = $this->get_var('is_dijamin');
				$rec['nama_barang']  = $nama_brg[$k];
				$rec['jumlah']       = $jum_pesan*$harga_satuan[$k];
				$rec['kode_trans_d'] = $base->dbgetOne("select nextval('public.transapotik_d_seq'::text) as tdid");
				$rec['kode_trans']   = $record['kode_trans'];
				$rec['hargaratarata']= $base->dbGetOne("select get_avg_value_new('".$kd_brg."','".$kode_satuan[$k]."')");
				
				# DEFAULT DARI RUANGAN BPHID = 40
				$rec['bphid']   = 40;
				
				# CEK JIKA BARANG LOGISTIK MAKA BPHID = 43
				$sqc = "SELECT is_log FROM mst_barang a, mst_golongan b WHERE a.kode_golbrg = b.kode_golongan AND a.kode_brg = '".$kd_brg."'";
				$is_log = $base->dbGetOne($sqc);
				if($is_log == 't') $rec['bphid']   = 43;
				
				$sql_insert = $base->db->getInsertSQL($rss,$rec);
				
                if($ok)
				$ok  = $base->dbquery($sql_insert);
				
				//if ($base->db->debug) {
				if (!$ok) {
					$base->db->rollBackTrans();
					die('gagal insert transaksi detail!.');
				}
			
				$sql_stok_real="SELECT SUM(a.vol*b.isikecil/ff.isikecil) AS stok FROM gl_transdetail a
								INNER JOIN barang_satuan b ON(a.kode_brg=b.kode_brg AND a.kode_satuan=b.kode_satuan)
								INNER JOIN mst_barang c ON(a.kode_brg=c.kode_brg)
								INNER JOIN mst_kel_brg d ON(c.kel_brg=d.kel_brg AND d.coa_inv=a.coaid)
								INNER JOIN barang_satuan ff ON(a.kode_brg=ff.kode_brg AND TRIM(ff.kode_satuan)=TRIM('".$kode_satuan[$k]."'))
								WHERE a.kode_brg='".$kd_brg."' AND a.kode_gk=".$record['kode_gk']." AND
									  a.kode_satuan NOTNULL AND a.reff_date NOTNULL AND a.vol NOTNULL
									  AND DATE(a.reff_date) > DATE(NOW()) AND DATE(a.trans_date)<=DATE(NOW())";
				
				$rs_stok_real = $base->dbQuery($sql_stok_real);
				
				$banyak_stok = $rs_stok_real->fields['stok'];	
				//$banyak_stok = $base->dbgetone("select get_item_qty('".$kd_brg."',".$record['kode_gk'].",'".$kd_brg['kode_satuan']."',date('".$real_trans_date."')) ");			
				
				if($banyak_stok < $jum_pesan)
				{
				  $ok = false;
				  $msg_error = 'Stok '.$nama_brg[$k].' tidak mencukupi. Proses Gagal !';
				  break;  
				} 				
				
				//var_dump($banyak_stok, $ok);
				if (!$ok) break;								
				// masukin ke gl_transdetail
				//UPDATE: FARID jika in_patients=true maka coa nya ke cogs_inpatient 
				$fields_change = ($rawat_inap=='t')?'coa_cogs_inpatient':'coa_cogs'; 
				$sqlgl = "SELECT a.kode_brg,c.coa_inv,c.".$fields_change.",c.kode_satuan,
								(CASE WHEN a.vol<0 THEN a.reff_id ELSE a.gltdid END) AS stock_id , a.reff_date,
								CASE WHEN a.reff_date<=now() THEN 0 ELSE SUM(a.vol * b.IsiKecil) END AS volume_sisa
						FROM barang_satuan b, 
								 gl_transdetail a 
								 LEFT JOIN (SELECT a.coa_inv,a.".$fields_change.",b.kode_brg,b.kode_satuan 
											FROM mst_kel_brg a, mst_barang b 
											Where b.kel_brg = a.kel_brg 
											AND b.kode_brg ='".$kd_brg."'
											) c ON (a.kode_brg=c.kode_brg) 
						Where a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL 
									AND a.reff_date IS NOT NULL AND a.reff_date > '".$real_trans_date."' AND a.kode_satuan IS NOT NULL 
									AND a.kode_brg=b.kode_brg AND a.kode_satuan=b.kode_satuan 
									AND a.kode_brg ='".$kd_brg."' AND kode_gk= ".$record['kode_gk']." 
									AND date(a.trans_date) <= date(now()) 
						GROUP BY a.kode_brg,(CASE WHEN a.vol<0 THEN a.reff_id ELSE a.gltdid END), 
										 a.reff_date , c.coa_inv,c.".$fields_change.", c.kode_satuan 
						Having CASE WHEN a.reff_date<=now() THEN 0 ELSE SUM(a.vol * b.IsiKecil) END > 0 
						ORDER BY a.reff_date";
				$rs_gl_d = $base->dbquery($sqlgl);
				
				//echo $sqlgl;
				$NewJml = 0;
				$pIsi = 0;
				$pSelisih = 0;
				
				while(!$rs_gl_d->EOF)
				{
					if (!$ok) break;
					
					$pIsi = $rs_gl_d->fields['volume_sisa'];
								
					if($NewJml < 0)
							$pSelisih = $pIsi - (-1 * $NewJml);
					else
							$pSelisih = $pIsi - $jum_pesan;

					if($pSelisih >= 0)
					{
							if($NewJml < 0)
									$pKurangi = -1 * ($NewJml);
							else
									$pKurangi = $jum_pesan;
					}
					else
							$pKurangi = $pIsi;
					
					//inv					
					$rec_gl_d                    = array();
					$rec_gl_d['gltid']           = $gltid_curr;
					$rec_gl_d['gttid']           = '10';
					$rec_gl_d['coaid']           = $rs_gl_d->fields['coa_inv'];
					$rec_gl_d['vol']             = $pKurangi * -1;
					$rec_gl_d['kode_satuan']     = $rs_gl_d->fields['kode_satuan'];
					$rec_gl_d['credit']          = $pKurangi * $rec['hargaratarata'];
					$rec_gl_d['credit_curr']     = $pKurangi * $rec['hargaratarata'];
					$rec_gl_d['detailnote']      = 'GS BRG#'.$kd_brg.' '.$nama_brg[$k];
					$rec_gl_d['modify_id']       = $_SESSION['userdata']->pid;
					$rec_gl_d['create_id']       = $_SESSION['userdata']->pid;
					$rec_gl_d['trans_date']      = 'now()';//$real_trans_date;
					$rec_gl_d['gcid']            = 1;
					$rec_gl_d['gttid_type']      = $rec['kode_trans_d'];
					$rec_gl_d['kode_brg']        = $kd_brg;
					$rec_gl_d['kode_gk']         = $record['kode_gk'];
					$rec_gl_d['reff_id']         = $rs_gl_d->fields['stock_id'];
					$rec_gl_d['regpid']          = $regpid;
					$rec_gl_d['reff_code']       = $record['no_resep'];
					$rec_gl_d['other_reff_code'] = $nama_pasien;
					$rec_gl_d['reff_date']       = $rs_gl_d->fields['reff_date'];
					$rec_gl_d['other_id']        = $pid;
					$rec_gl_d['coid']            = $rs_gl_d->fields['coid'];
					
					$sql_insert = $base->db->getInsertSQL($rs_gl_d_ins,$rec_gl_d);
					if($ok)
                    $ok  = $base->dbquery($sql_insert);
					
					$gltdid_inv = $base->dbgetone("Select currval('gl_transdetail_gltdid_seq')");
					
					// cogs		
					$rec_gl_d = array();
					$rec_gl_d['gltid']       = $gltid_curr;
					$rec_gl_d['gttid']       = '10';
					$rec_gl_d['coaid']       = $rs_gl_d->fields[$fields_change];
					$rec_gl_d['vol']         = $pKurangi;
					$rec_gl_d['kode_satuan'] = $rs_gl_d->fields['kode_satuan'];
					$rec_gl_d['debet']       = $pKurangi * $rec['hargaratarata'];
					$rec_gl_d['debet_curr']  = $pKurangi * $rec['hargaratarata'];
					$rec_gl_d['detailnote']  = 'GS BRG#'.$kd_brg.' '.$nama_barang[$k];
					$rec_gl_d['modify_id']   = $_SESSION['userdata']->pid;
					$rec_gl_d['create_id']   = $_SESSION['userdata']->pid;
					$rec_gl_d['trans_date']  = 'now()';//$real_trans_date;
					$rec_gl_d['gcid']        = 1;
					$rec_gl_d['gttid_type']  = $rec['kode_trans_d'];
					$rec_gl_d['kode_brg']    = $kd_brg;
					$rec_gl_d['kode_gk']     = $record['kode_gk'];
					$rec_gl_d['reff_id']     = $gltdid_inv;
					$rec_gl_d['regpid']      = $regpid;
					$rec_gl_d['reff_code']   = $record['no_resep'];
					$rec_gl_d['coid']        = $rs_gl_d->fields['coid'];
																			
					if($ok)
					{
						$sql_insert = $base->db->getInsertSQL($rs_gl_d_ins,$rec_gl_d);
						$ok  = $base->dbquery($sql_insert);
					}
									   
					
					if($pSelisih >= 0)
					{
						break;
					}	
					else
							$NewJml = $pSelisih;
																	
					$rs_gl_d->movenext();
				}//END WHILE					
				
			} //END FOREACH
			
			if(!$ok)
			{
				$base->db->rollbackTrans();
				$this->page_msg = $base->getLang($msg_error);
				//die('debug');
				return $this->sub_resep_baru($base);
			}
			
		}
		else
		{
				$base->db->rollbackTrans();
				$this->page_msg = $base->getLang("Tidak ada Item yang di pesan");
				return $this->sub_resep_baru($base);
		}		
		
		//luki: semua trans barang harus autopost!
		if ($ok)
		{
			$sql = "UPDATE gl_trans SET is_posted='t' WHERE gltid='{$gltid_curr}'";
			$ok = $base->dbquery($sql);
		}
	
	  if ($ok)
		{
			
			if ($this->get_var('from_or') == 'yes') 
			{ //from mod=detail_pasop
				$sql = "SELECT * FROM or_order_trobat WHERE 1=2";
				$rs = $base->dbquery($sql);
				$kode_trans = $record['kode_trans'];
				$record = array();
				$record['ooid'] = $this->get_var('ooid');
				$record['kode_trans'] = $kode_trans;
				$record['modify_id'] = $_SESSION['userdata']->pid;
				$record['create_id'] = $_SESSION['userdata']->pid;
				$sql = $base->db->getInsertSql($rs,$record);
				$ok = $base->dbquery($sql);
				if ($ok)
				{
					$base->db->commitTrans();
					if($tambahan_kasir=='yes') 
					{	
						$_SESSION['input_res'] = '';
						unset($_SESSION['input_res']);
						die('<script language="javascript">
						window.opener.location.reload();
						window.close();
						</script>');
					}
					$tpl = $base->getMessagePage($base->getLang('Resep Sudah Diproses.').'<script language="javascript">
					window.opener.location.replace(\'?mod=detail_pasop&ooid='.$this->get_var('ooid').'&regpid='.$regpid.
					'&pid='.$pid.'&rnd='.rand(1,10000).'&'.MYSID.'\');window.close();</script><input type="button" value="'.
					$base->getLang('Tutup').'" class="buttons" onClick="window.opener.location.replace(\'?mod=detail_pasop&regpid='.
					$regpid.'&pid='.$pid.'&rnd='.rand(1,10000).'&'.MYSID.'\');window.close();">');
					//$_SESSION['input_res'] = '';
					//unset($_SESSION['input_res']);
				}
				else
				{				
					$this->page_msg = str_replace("\n","",addslashes("Error: ".$base->db->errorMsg()." [$sql]"));	
					$base->db->rollbackTrans();
					return $this->sub_resep_baru($base);
				}
				
			}
			else
			{
				$base->db->commitTrans();
				if($tambahan_kasir=='yes') {	
					$_SESSION['input_res'] = '';
					unset($_SESSION['input_res']);
					die('<script language="javascript">
							window.opener.location.reload();
							window.opener.reload_view_bill();
							window.close();
						 </script>');										
				}					
				if ($_SESSION['from_or'] == 'yes'){
						$tpl = $base->getMessagePage($base->getLang('Resep Sudah Diproses.').'<script language="javascript">window.close();
						</script><input type="button" value="'.$base->getLang('Tutup').'" class="buttons" onClick="window.close();">');
				}

                if($page == 'pengkajian_ranap_obat')
                {
                    die('<script language="javascript">window.opener.location.replace(\'?mod=ranap_pengkajian_obat_alkes&page='.$page.'&regpid='.$regpid.'&pid='.$pid.'&rnd='.rand(1,10000).
                    '&'.MYSID.'\');window.close();</script>');
                }
				else{
					die('<script language="javascript">window.opener.location.replace(\'?mod=patient_obat_menu&page=consumable&regpid='.$regpid.'&pid='.$pid.'&rnd='.rand(1,10000).
					'&'.MYSID.'\');window.close();</script>');
					/*$tpl = $base->getMessagePage($base->getLang('Resep Sudah Diproses.').'<script language="javascript">
					window.opener.location.replace(\'?mod=patient_obat_menu&page=consumable&regpid='.$regpid.'&pid='.$pid.'&rnd='.rand(1,10000).
					'&'.MYSID.'\');window.close();</script><input type="button" value="'.$base->getLang('Tutup').'" class="buttons" 
					onClick="window.opener.location.replace(\'?mod=patient_obat&page=consumable&regpid='.$regpid.'&pid='.$pid.'&rnd='.rand(1,10000).
					'&'.MYSID.'\');window.close();">');*/
				}
				$_SESSION['from_or'] = '';
				//$_SESSION['input_res'] = '';
				//unset($_SESSION['input_res']);
				
			}
		}
		else
		{  	
				if($edit_msg != "") //menampilkan pesan jika jumlah barang lebih besan dari stok
				{					
					$this->page_msg = str_replace("\n","",addslashes($edit_msg));
				}
				else
				{
					$this->page_msg = str_replace("\n","",addslashes("DB Error: $sql_insert ".$base->db->errorMsg()." $sql {$this->_sqlku}"));
				}
				$base->db->rollbackTrans();
				return $this->sub_resep_baru($base);
		}
				// comment
		if($base->db->debug)
		{
			$base->db->rollbackTrans();
			die("Caution : {$this->page_msg}");
		}

		$this->tpl = $tpl;
  	}/*}}}*/	

	function sub_act_resep_baru_reuse ($base) /*{{{*/
    {
        // if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

        # cek apakah pasien sudah discharge
        if ( intval($this->get_var('regpid')) )
        {
            $d = $base->dbQuery("SELECT bill_status, is_discharged, is_inpatient FROM regpatient WHERE regpid = " . $this->get_var('regpid'));
            if ( $d->fields['is_discharged'] == 't' )
            {
                $this->page_msg = "Proses GAGAL ! \n Pasien sudah keluar, silakan muat ulang halaman untuk mengupdate data";
                return $this->sub_resep_baru_reuse($base);
            }
        }
        else
        {
            $this->page_msg = "Data pasien tidak valid, silakan muat ulang halaman";
            return $this->sub_resep_baru_reuse($base);
        }

		$base->kcfg['soft_error'] = false;

        $base->db->beginTrans();

        $page           = $this->get_var('page');
        $kode_gk        = $this->get_var('kode_gk');
		$kode_brg 		= $this->get_var('kode_brg');
		$regpid         = $this->get_var('regpid');
        $pid            = $this->get_var('pid');
        $nama_brg       = $this->get_var('nama_brg');
        $banyak         = $this->get_var('jumlah');
        $harga_satuan   = $this->get_var('harga');
        $satuan_dosis   = $this->get_var('kode_satuan');
		$kode_reuse    = $this->get_var('kode_reuse');
		$harga			= $this->get_var('harga');
		$periode_id     = $this->get_var('periode_id');
		$px = $base->dbQuery("SELECT pid, ifirm_id, is_inpatient, current_bed_nr, current_dept_nr FROM regpatient WHERE regpid =".$regpid);
		$psn_prshn      = $px->fields['ifirm_id'];
        $rawat_inap     = $px->fields['is_inpatient'];

        $from = $this->get_var('from');
        $jmid = $this->get_var('jmid');

		$record['status']		 = 0;
		$record['kode_gk']		 = $this->get_var('kode_gk');		
		$record['noreg']		 = $regpid;
		$record['is_paid']		 = 't';
		$record['is_paketrawat'] = 't';
		$record['is_perusahaan'] = ($psn_prshn!="")?'t':'f';
		$record['noreg_new']	 = $this->get_var('noreg_new');
		$record['modify_id'] 	 = $_SESSION['userdata']->pid;
		$record['create_id'] 	 = $_SESSION['userdata']->pid;
		$record['total_nett']	 = $this->get_var('total');
		$record['asal_pasien']	 = ($is_rawatinap==true)?'RAWAT INAP':'RAWAT JALAN';
		$record['norm'] 		 = $px->fields['pid'];
		$record['nama_pasien']	 = $base->dbGetOne("select name_real from person where pid='".$pid."'");
		$record['nama_user']	 = $base->dbGetOne("select name_real from person where pid='".$_SESSION['userdata']->pid."'");
		$record['keterangan']	 = $this->get_var('keterangan');		
		
		if ($rawat_inap=='t') {
			$current_bed_nr	= $px->fields['current_bed_nr'];
			$kode_ruang		= $base->dbGetOne("select hcid from vhotel_bed where hbid=$current_bed_nr");
		} else {
			$kode_ruang	= $px->fields['current_dept_nr'];
		}
		
		$record['kode_ruang']	= $kode_ruang;
		
		if($id_resep!='') 
			$real_trans_date = $base->dbGetone("select tgl_resep from transaksi a where a.kode_trans = $id_resep");
			//$real_trans_date = $trans_date; 
		else 
			$real_trans_date = 'now()';		
			
		$record['tanggal']	= $real_trans_date;

		$sql  = "SELECT * FROM reuse_order WHERE 1=2";
		$rsuse  = $base->dbquery($sql);

		$ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");
		$cost_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'cost_bpjs'");
		$cost_non_bpjs_sc = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'cost_non_bpjs_sc'");
		$cost_bpjs_sc = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'cost_bpjs_sc'");

		$data = array();
		if (!empty($this->P['kode_reuse']))
		{

			$record['no_resep'] = $id_resep == '' ? $this->get_no_resep_rev($base, 'f', $record['kode_gk']) : $nores;

			$sqls = array();
			$sql  = "SELECT * FROM transaksi WHERE 1=2";
			$rs   = $base->dbquery($sql);
			$sql  = "SELECT * FROM transaksi_d WHERE 1=2";
			$rss  = $base->dbquery($sql);
				
			$record['kode_trans'] = $base->dbGetOne("select nextval('public.transapotik_seq'::text) as tid");
			$sql = $base->db->getInsertSQL($rs,$record);

            $ok  = $base->dbquery($sql);

			if(!$ok)
			{
				$base->db->rollbackTrans();
				$this->page_msg = $base->getLang($msg_error);
				//die('debug');
				return $this->sub_resep_baru_reuse($base);
			}
			
			$ifirm_id = $this->get_firm_id_by_reg($base,$regpid);

			// masuk ke gl trans
			$rec_gl = array();
			$rec_gl['gttid'] = 10;
			$rec_gl['description'] = 'GS PID#'.$nama_pasien." ".$pid;
			$rec_gl['modify_id']   = $_SESSION['userdata']->pid;
			$rec_gl['create_id']   = $_SESSION['userdata']->pid;
			$rec_gl['trans_date']  = 'now()';//$real_trans_date;
			$rec_gl['gcid']        = 1;
			$rec_gl['is_posted']   = 'f';
			$rec_gl['kode_gk']     = $record['kode_gk'];
			$rec_gl['other_id']    = $pid;
			$rec_gl['reff_id']     = $this->get_var('dr_id');
			$rec_gl['regpid']      = $regpid;
			$rec_gl['reff_name']   = $nama_pasien;
			$rec_gl['reff_code']   = $record['no_resep'];
			
			$rs_gl = $base->dbquery("SELECT * FROM gl_trans WHERE 1=2");
			$sql_insert = $base->db->getInsertSQL($rs_gl,$rec_gl);
						
			if($ok)
				$ok  = $base->dbquery($sql_insert);
			
			$gltid_curr  = $base->dbgetone("SELECT currval('gl_trans_gltid_seq')");
			$rs_gl_d_ins = $base->dbquery("SELECT * FROM gl_transdetail WHERE 1=2");

			foreach($kode_brg as $k=>$kd_brg)
			{
				$rec = array();
				
				//if($ifirm_id != '') $v['is_dijamin'] = 't';
				if(!$ok)
					break;
					
				if($this->get_var('is_dijamin')=='t'){
					$rec['harga_jaminan'] = $harga[$k];
				}else{
					$rec['harga_jaminan'] = 0;
				}

				$rec['satuan_dosis']	 = $satuan_dosis[$k];
				$rec['isi_dosis']	 	 = $isi_dosis[$k];
                
				$rec['periode_id']	 = $periode_id;
				$rec['kode_brg']	 = $kd_brg;
				$rec['banyak']	 	 = $banyak[$k];
				
				if($harga[$k]==0 || $harga[$k] =='' || $harga[$k] == 'null')
				{
					$base->db->rollbackTrans();
                    #die("<script language='JavaScript'>alert(".$base->getLang('Belum Ada Harga Untuk item : '.$nama_brg[$k].'').");window.close();</script>");
					die("<script language='JavaScript'>alert('Belum Ada Harga Untuk item ".$nama_brg[$k]."');window.close();</script>");
				}

				$dt_brg = $base->dbQuery("SELECT limit_reuse, special_reuse FROM mst_barang WHERE kode_brg = '".$kd_brg."'");

				$limit_reuse = $dt_brg->fields['limit_reuse'];
				$special_reuse = $dt_brg->fields['special_reuse'];

				if($special_reuse == 't'){
					if($limit_reuse == 1)
						$limit_reuse = 2;

					if($px->fields['ifirm_id'] == $ifirm_bpjs){
						$reduce_cost = $cost_bpjs_sc / 100;
					}else{
						$reduce_cost = $cost_non_bpjs_sc / 100;
					}
				}else{
					if($px->fields['ifirm_id'] == $ifirm_bpjs){
						if($limit_reuse == 1)
	                                                $limit_reuse = 2;

						$reduce_cost = $cost_bpjs / 100;
					}else{
						$reduce_cost = 1 / $limit_reuse;
					}
				}

				$rec['harga_satuan'] = $harga[$k];
				$rec['kode_satuan']  = $satuan_dosis[$k];
        			$rec['is_dijamin']   = $psn_prshn != "" ? 't' : 'f';
				$rec['nama_barang']  = $nama_brg[$k];
				$rec['jumlah']       = ($harga[$k] / ($limit_reuse * $reduce_cost)) * $banyak[$k];
				$rec['kode_trans_d'] = $base->dbgetOne("select nextval('public.transapotik_d_seq'::text) as tdid");
	        		$rec['gttid_type']   = $rec['kode_trans_d'];
				$rec['kode_trans']   = $record['kode_trans'];
				$rec['hargaratarata']= $base->dbGetOne("select get_avg_value_new('".$kd_brg."','".$satuan_dosis[$k]."')");
				$rec['is_reuse']	= 't';
				$rec['kode_reuse']		 = $kode_reuse[$k];
				
				# DEFAULT DARI RUANGAN BPHID = 40
				$rec['bphid']   = 40;				
				
				$sql_insert = $base->db->getInsertSQL($rss,$rec);
				
        			if($ok)
				  $ok  = $base->dbquery($sql_insert);

				$rc_reuse = array();
				$rc_reuse['status']		 = 1;
				$rc_reuse['kode_gk']	 = $this->get_var('kode_gk');		
				$rc_reuse['regpid']		 = $regpid;
				$rc_reuse['kode_reuse']	 = $kode_reuse[$k];
				$rc_reuse['jumlah']      = $banyak[$k];
				$rc_reuse['harga_satuan']= $harga[$k];
				$rc_reuse['kode_satuan'] = $satuan_dosis[$k];
				$rc_reuse['nama_barang'] = $nama_brg[$k];
				$rc_reuse['user_order']  = $_SESSION['userdata']->pid;
				$rc_reuse['reuse_ke']	 = 1;
				$rc_reuse['tgl_order']	 = 'now()';

				$sql_insert = $base->db->getInsertSQL($rsuse,$rc_reuse);
					
				$ok  = $base->dbquery($sql_insert);

				if (!$ok) {
					$base->db->rollBackTrans();
					die('gagal insert transaksi detail!.');
				}

				
				$jml_reuse = $base->dbGetOne("SELECT COUNT(kode_trans) 
							FROM transaksi_d
							WHERE kode_reuse = '".$kode_reuse[$k]."'");

				$limit_reuse = $base->dbGetOne("SELECT limit_reuse FROM mst_barang WHERE kode_brg = '".$kd_brg."'");	

				$sisa = intval($limit_reuse) - intval($jml_reuse);					

				if($sisa < 1){
					$status = '4';
				}else{
					$status = '3';
				}

				$ok = $base->dbQuery("UPDATE reuse_brg SET status = '$status' WHERE kode_reuse = '".$kode_reuse[$k]."'");
			}

			if(!$ok)
			{
				$base->db->rollbackTrans();
				$this->page_msg = $base->getLang($msg_error);
				//die('debug');
				return $this->sub_resep_baru_reuse($base);
			}
			
		}
		else
		{
			$base->db->rollbackTrans();
			$this->page_msg = $base->getLang("Tidak ada Item yang di pesan");
			return $this->sub_resep_baru_reuse($base);
		}

		if($base->db->debug)
        	{
            		$base->db->rollbackTrans();
		        die("Caution : {$this->page_msg}");
        	}
		
		if($ok){
			$base->db->commitTrans();

			if ($page == 'newframe'){
				die('<script language="javascript">window.close();window.opener.refreshAfterAdd();</script>');
			}
		}

		$this->tpl = $tpl;
	}

	function sub_act_resep_baru ($base) /*{{{*/
    {
    	// if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

        # cek apakah pasien sudah discharge
        if ( intval($this->get_var('regpid')) )
        {
            $d = $base->dbQuery("SELECT bill_status, is_discharged, is_inpatient FROM regpatient WHERE regpid = " . $this->get_var('regpid'));
            if ( $d->fields['is_discharged'] == 't' )
            {
                $this->page_msg = "Proses GAGAL ! \n Pasien sudah keluar, silakan muat ulang halaman untuk mengupdate data";
                return $this->sub_resep_baru_not_billed($base);
            }
            else if ( $d->fields['is_inpatient'] == 't' && $d->fields['bill_status'] == 2 )
            {
                $this->page_msg = "Proses GAGAL ! \n Pasien sudah dikonfirmasi oleh perawat, silakan muat ulang halaman untuk mengupdate data";
                return $this->sub_resep_baru_not_billed($base);
            }
        }
        else
        {
            $this->page_msg = "Data pasien tidak valid, silakan muat ulang halaman";
            return $this->sub_resep_baru($base);
        }

        $base->kcfg['soft_error'] = false;

        $base->db->beginTrans();

        $page           = $this->get_var('page');
        $kode_gk        = $this->get_var('kode_gk');
        #$this->_lock_sql($base, $kode_gk);
        $this->inventory_lock_system($base,$kode_gk,$kode_brg);

        $regpid         = $this->get_var('regpid');
        $pid            = $this->get_var('pid');
        $tambahan_kasir = $this->get_var('tambahan_kasir');
        $id_resep       = $this->get_var('id_resep');
        $nores          = $this->get_var('nores2');
        $trans_date     = $this->get_var('trans_date');
        $tipe_admit     = $this->get_admit_type($base, $regpid);
        $penrek         = $this->get_var('penrek');
        $nama_pasien    = $base->dbGetOne("SELECT (name_real) AS nama FROM person WHERE pid = ".$pid);
        $psn_prshn      = $base->dbGetOne("SELECT ifirm_id FROM regpatient WHERE regpid = ".$regpid);
        $rawat_inap     = $base->dbGetOne("SELECT is_inpatient FROM regpatient WHERE regpid = ".$regpid);
        $is_rawatinap   = false;
        
        $kode_brg       = $this->get_var('kode_brg');
        $nama_brg       = $this->get_var('nama_brg');
        $banyak         = $this->get_var('jumlah');
        $harga_satuan   = $this->get_var('harga');
        $kode_satuan    = $this->get_var('kode_satuan_default');
        $satuan_dosis   = $this->get_var('kode_satuan');
        $isi_dosis      = $this->get_var('isi_dosis',1);
        $periode_id     = $this->get_var('periode_id');
        $is_consignee   = $this->get_var('is_consignee');
        $from = $this->get_var('from');
        $jmid = $this->get_var('jmid');
		

      //  if($this->S['userdata']->pid==1) $this->myprint_r($this->P);


		if($penrek=='yes') $tambahan_kasir='yes';		
		if ($tipe_admit == '0') $is_rawatinap = true;
		
		$record['status']		 = 0;
		$record['kode_gk']		 = $this->get_var('kode_gk');
		$record['kode_dr']		 = $this->get_var('dr_id');
		//$record['total']		 = $this->get_var('total'); ngisi'a di bawah
		$record['nama_pasien']	 = $nama_pasien;		
		$record['noreg']		 = $regpid;
		$record['is_paid']		 = 't';
		$record['is_paketrawat'] = 't';
		$record['is_perusahaan'] = ($psn_prshn!="")?'t':'f';
		$record['noreg_new']	 = $this->get_var('noreg_new');
		$record['modify_id'] 	 = $_SESSION['userdata']->pid;
		$record['create_id'] 	 = $_SESSION['userdata']->pid;
		$record['total_nett']	 = $this->get_var('total');
		$record['asal_pasien']	 = ($is_rawatinap==true)?'RAWAT INAP':'RAWAT JALAN';
		$record['norm'] 		 = $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid='".$regpid."'");
		$record['nama_pasien']	 = $base->dbGetOne("select name_real from person where pid='".$pid."'");
		$record['nama_user']	 = $base->dbGetOne("select name_real from person where pid='".$_SESSION['userdata']->pid."'");
		$record['keterangan']	 = $this->get_var('keterangan');					
		
		//echo $rawat_inap;
		if ($rawat_inap=='t') {
			$current_bed_nr	= $base->dbGetOne("select current_bed_nr from regpatient where regpid='".$regpid."'");
			$kode_ruang		= $base->dbGetOne("select hcid from vhotel_bed where hbid=$current_bed_nr");
		} else {
			$kode_ruang	= $base->dbGetOne("select current_dept_nr from regpatient where regpid=".$regpid."");
		}
		
		$record['kode_ruang']	= $kode_ruang;
		
		if($id_resep!='') 
			$real_trans_date = $base->dbGetone("select tgl_resep from transaksi a where a.kode_trans = $id_resep");
			//$real_trans_date = $trans_date; 
		else 
			$real_trans_date = 'now()';		
			
		$record['tanggal']	= $real_trans_date;
		
		if($id_resep!='')
		{
			// cek dulu jumlah lama sebelum edit, kalo jumlah baru lebih besar maka batalkan proses edit
			//foreach($_SESSION['input_res'] as $kk=>$vv)
			$total=0;
			foreach($kode_brg as $kk=>$kde_brg)
			{				
				$sat_kcl = $base->dbgetone("SELECT kode_satuan FROM mst_barang WHERE kode_brg = '".$kde_brg."'");				
				$rscek   = $base->dbquery("SELECT a.kode_brg,a.banyak, a.kode_satuan
										 FROM transaksi_d a
										 WHERE a.kode_brg = '".$kde_brg."' AND a.kode_trans = ".$id_resep." ");
				$item_baru=false;
				if(!$rscek->EOF)
				{												 
					$jmlh_lama=$base->dbGetOne("select get_convert_satuan('".$rscek->fields['banyak']."','".$kde_brg."','".$rscek->fields['kode_satuan']."','".$sat_kcl."')");
				}
				else
				{
					$item_baru =true;
				}
				$jmlh_baru = $base->dbGetOne("select get_convert_satuan('".$banyak[$kk]."','".$kde_brg."','".$kode_satuan[$kk]."','".$sat_kcl."')");
				if($jmlh_baru > $jmlh_lama AND !$item_baru)
				{
					echo "<script language='JavaScript'>alert('".$base->getLang('Jumlah baru untuk item ').$nama_brg[$kk]." ".$base->getLang("yang diedit tidak boleh lebih besar dari jumlah lama. Kalau lebih besar, buat resep baru. Jumlah lama : ").$jmlh_lama." ".str_replace(" ","",$rscek->fields['kode_satuan']).". ".$base->getLang("Jumlah baru")." : ".$jmlh_baru." ".str_replace(" ","",$kode_satuan[$kk]).".');</script>";
					die("<script language='javascript'>window.location.replace('?mod=patient_obat&cmd=edit_resep&id_resep=$id_resep&pid=$pid&regpid=$regpid&".MYSID."');</script>");
					//return $this->sub_resep_baru($base);
				}
			}

				require_once($base->kcfg['basedir'] . 'templates/v5/modules/inventory/inventory_transaction/inventory_transaction.php');        
				$app = new inventory_transaction($base);
				$ok = $app->delete_resep($base, $regpid, $id_resep, $_SESSION['userdata']->pid, 'boolean','u');

			
			if(!$ok)
			{
				$base->db->rollbackTrans();
				die("<script language='JavaScript'>alert(".$base->getLang('Edit pemakaian obat dan alkes tidak dapat dilakukan').");window.close();</script>");
			}
		}
		
		//if (is_array($_SESSION['input_res']))
		if (!empty($this->P['kode_brg']))
		{
            
			$msg_error ='Proses Gagal !';  
			$std_tuslah = $this->get_tuslah($base);
			// $record['no_resep']= ($id_resep=='')?$this->get_next_noresep($base,$is_rawatinap):$nores;
            # $record['no_resep'] = $id_resep == '' ? $this->_get_next_noresep($base, $regpid) : $nores;
            $record['no_resep'] = $id_resep == '' ? $this->get_no_resep_rev($base, 'f', $record['kode_gk']) : $nores;

			$sqls = array();
			$sql  = "SELECT * FROM transaksi WHERE 1=2";
			$rs   = $base->dbquery($sql);
			$sql  = "SELECT * FROM transaksi_d WHERE 1=2";
			$rss  = $base->dbquery($sql);
				
			$record['kode_trans'] = $base->dbGetOne("select nextval('public.transapotik_seq'::text) as tid");
			$sql = $base->db->getInsertSQL($rs,$record);			
			
            $ok  = $base->dbquery($sql);

			if(!$ok)
			{
				$base->db->rollbackTrans();
				$this->page_msg = $base->getLang($msg_error);
				//die('debug');
				return $this->sub_resep_baru($base);
			}
			
			$ifirm_id = $this->get_firm_id_by_reg($base,$regpid);
			// masuk ke gl trans
			$rec_gl = array();
			$rec_gl['gttid'] = 10;
			$rec_gl['description'] = 'GS PID#'.$nama_pasien." ".$pid;
			$rec_gl['modify_id']   = $_SESSION['userdata']->pid;
			$rec_gl['create_id']   = $_SESSION['userdata']->pid;
			$rec_gl['trans_date']  = 'now()';//$real_trans_date;
			$rec_gl['gcid']        = 1;
			$rec_gl['is_posted']   = 'f';
			$rec_gl['kode_gk']     = $record['kode_gk'];
			$rec_gl['other_id']    = $pid;
			$rec_gl['reff_id']     = $this->get_var('dr_id');
			$rec_gl['regpid']      = $regpid;
			$rec_gl['reff_name']   = $nama_pasien;
			$rec_gl['reff_code']   = $record['no_resep'];
			
			$rs_gl = $base->dbquery("SELECT * FROM gl_trans WHERE 1=2");
			$sql_insert = $base->db->getInsertSQL($rs_gl,$rec_gl);
						
			if($ok)
				 $ok  = $base->dbquery($sql_insert);
			
			$gltid_curr  = $base->dbgetone("SELECT currval('gl_trans_gltid_seq')");
			$rs_gl_d_ins = $base->dbquery("SELECT * FROM gl_transdetail WHERE 1=2");
			
			$ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");
			$cost_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'cost_bpjs'");
			$cost_non_bpjs_sc = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'cost_non_bpjs_sc'");
			$cost_bpjs_sc = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'cost_bpjs_sc'");
			
			$map_reuse = array();
			if (count($kode_brg) > 0)
			{
				$kode_brg_in = array();
				foreach ($kode_brg as $kd) $kode_brg_in[] = "'".$this->safe_sql($kd, 'txt')."'";

				$rs_brg = $base->dbQuery("SELECT kode_brg, limit_reuse, special_reuse
															FROM mst_barang
															WHERE kode_brg IN (".implode(',', $kode_brg_in).")");
				while (!$rs_brg->EOF)
				{
					$map_reuse[$rs_brg->fields['kode_brg']] = array(
						'limit_reuse'   => $rs_brg->fields['limit_reuse'],
						'special_reuse' => $rs_brg->fields['special_reuse'],
					);
					$rs_brg->MoveNext();
				}
			}

            $sudah_pr = false;
            $zz = 1;
			//foreach($_SESSION['input_res'] as $k=>$v)
			$data = array();
			foreach($kode_brg as $k=>$kd_brg)
			{
				$rec = array();
				
				//if($ifirm_id != '') $v['is_dijamin'] = 't';
				if(!$ok)
					break;
					
				if($this->get_var('is_dijamin')=='t'){
					$rec['harga_jaminan'] = $harga_satuan[$k];
				}else{
					$rec['harga_jaminan'] = 0;
				}
				
                if($kode_satuan[$k]!=$satuan_dosis[$k]){
                    
                    $jum_pesan               = ceil($banyak[$k]) / $isi_dosis[$k];
                    $rec['satuan_dosis']	 = $satuan_dosis[$k];
				    $rec['isi_dosis']	 	 = $isi_dosis[$k];
                }
                else {
                    
                    $jum_pesan               = ceil($banyak[$k]);
                    $rec['satuan_dosis']	 = '';
				    $rec['isi_dosis']	 	 = 0;
                }
                
				$rec['periode_id']	 = $periode_id;
				$rec['kode_brg']	 = $kd_brg;
				$rec['banyak']	 	 = $jum_pesan;
				if($harga_satuan[$k]==0 || $harga_satuan[$k] =='' || $harga_satuan[$k] == 'null')
				{
					$base->db->rollbackTrans();
                    #die("<script language='JavaScript'>alert(".$base->getLang('Belum Ada Harga Untuk item : '.$nama_brg[$k].'').");window.close();</script>");
					die("<script language='JavaScript'>alert('Belum Ada Harga Untuk item ".$nama_brg[$k]."');window.close();</script>");
				}

				if (isset($map_reuse[$kd_brg]) && $map_reuse[$kd_brg]['special_reuse'] == 't')
				{
					$limit_reuse = $map_reuse[$kd_brg]['limit_reuse'];
					if ($limit_reuse == 1) $limit_reuse = 2;

					$reduce_cost = ($px->fields['ifirm_id'] == $ifirm_bpjs)
									? $cost_bpjs_sc / 100
									: $cost_non_bpjs_sc / 100;

					if ($limit_reuse > 0 && $reduce_cost > 0)
						$harga_satuan[$k] = $harga_satuan[$k] / ($limit_reuse * $reduce_cost);
				}

				$rec['harga_satuan'] = $harga_satuan[$k];
				$rec['kode_satuan']  = $kode_satuan[$k];
				#$rec['id_dijamin']   = $this->get_var('is_dijamin');
        		$rec['is_dijamin']   = $psn_prshn != "" ? 't' : 'f';
				$rec['nama_barang']  = $nama_brg[$k];
				$rec['jumlah']       = $jum_pesan*$harga_satuan[$k];
				$rec['kode_trans_d'] = $base->dbgetOne("select nextval('public.transapotik_d_seq'::text) as tdid");
        		$rec['gttid_type']   = $rec['kode_trans_d'];
				$rec['kode_trans']   = $record['kode_trans'];
				$rec['hargaratarata']= $base->dbGetOne("select get_avg_value_new('".$kd_brg."','".$kode_satuan[$k]."')");
				$rec['is_reuse']	= $base->dbGetOne("Select is_reuse from mst_barang where kode_brg = '".$kd_brg."'");
				
				# DEFAULT DARI RUANGAN BPHID = 40
				$rec['bphid']   = 40;
				
				# CEK JIKA BARANG LOGISTIK MAKA BPHID = 43
				$sqc = "SELECT is_log FROM mst_barang a, mst_golongan b WHERE a.kode_golbrg = b.kode_golongan AND a.kode_brg = '".$kd_brg."'";
				$is_log = $base->dbGetOne($sqc);
				if($is_log == 't') $rec['bphid']   = 43;
				
				$sql_insert = $base->db->getInsertSQL($rss,$rec);
				
        		if($ok)
				  $ok  = $base->dbquery($sql_insert);
				
				if (!$ok) {
					$base->db->rollBackTrans();
					die('gagal insert transaksi detail!.');
				}
			
        		$sql_stok_real = "SELECT get_valid_qty('{$kd_brg}', '{$kode_satuan[$k]}', '{$record['kode_gk']}') AS stok";
				$rs_stok_real = $base->dbQuery($sql_stok_real);
				$banyak_stok = $rs_stok_real->fields['stok'];	
				
				if($banyak_stok < $jum_pesan)
				{
				  $ok = false;
				  $msg_error = 'Stok '.$nama_brg[$k].' tidak mencukupi. Proses Gagal !';
				  break;  
				} 				
				
				//var_dump($banyak_stok, $ok);
				if (!$ok) break;	

                if($is_consignee[$k]=='t'){
                    if($ok AND !$sudah_pr){
												$is_inpatient    = $base->dbGetOne("SELECT is_inpatient FROM mst_otoritas_d WHERE kode_otoritas_d = $kode_gk") == 't' ? 't' : 'f';
												$kode_spbgk      = $base->dbGetOne("select get_next_kode_pr('PR PHARMACY', '$is_inpatient')");
                        $kode_po         = $base->dbGetOne("select nextval('spb_gudang_kecil_kode_po_seq') as kode");

												$kode_gk_pr = $base->dbGetOne("SELECT kode_otoritas_d FROM mst_otoritas_d a
													WHERE ((kode_otoritas = 1 AND is_farmasi IS TRUE AND is_inpatient = '$is_inpatient') AND is_req_gudang IS TRUE)
													ORDER BY otoritas_d LIMIT 1");
                        $ok = $base->dbquery("INSERT INTO spb_gudang_kecil(kode_spbgk,kode_po,tgl_spbgk,keterangan, status,total, kode_gk, petugas_peminta, create_id, modify_id, is_purchase, is_obat, kode_trans, is_inpatient) VALUES('".$kode_spbgk."',$kode_po,'".date('Y-m-d')."','Auto PR konsinyasi','1',0,$kode_gk_pr,'".trim(sprintf("%99s",$_SESSION['userdata']->real_name))."',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",'t','t',".$record['kode_trans'].", '$is_inpatient')");
                        $sudah_pr = true;
                    }

                    $kode_spbgk_d    = $this->_get_next_po_ruang_detail($kode_spbgk,$zz++);
                    $status          = 2;
                    $harga_beli = $base->dbGetone("SELECT harga_beli FROM mst_barang WHERE kode_brg='".$kode_brg[$k]."'");
                    $obatsupp = $base->dbQuery("SELECT harga, disc_persen, kode_supp FROM obatsupplier WHERE is_supplier_utama='t' AND kode_brg='".$kode_brg[$k]."'");
                    $harga_beli = ($obatsupplier->fields['harga']!='')?$obatsupplier->fields['harga']:$harga_beli;
                    $diskon_supp = ($obatsupplier->fields['disc_persen']=='')?0:$obatsupplier->fields['disc_persen'];
                    $subtotal_pr = $harga_beli * $banyak[$k];
                    if($ok){
                         $sql = "INSERT INTO spb_gudang_kecil_d 
                          (kode_spbgk_d, kode_po, kode_spbgk, kode_brg, kode_satuan,
                           banyak, harga_dasar, sub_total, status_item, 
                           kode_gk_ruangan, is_approve,discount_persen,kode_satuan_awal, keterangan_detail_pr, kode_supp)
                    VALUES('".$kode_spbgk_d."',".$kode_po.",'".$kode_spbgk."','".$kode_brg[$k]."','".$kode_satuan[$k]."',
                           ".$banyak[$k].",".$harga_beli.",".$subtotal_pr.",".$status.",
                           $kode_gk_pr,'f',".$diskon_supp.",'".$kode_satuan[$k]."','Auto PR konsinyasi','".$obatsupplier->fields['kode_supp']."')";
                    $ok  = $base->dbquery($sql);    
                    }
                }

                $rec['kode_gk'] = $record['kode_gk'];
                $rec['qty'] = $rec['banyak'];
                $rec['avg'] = $rec['hargaratarata'];
                $data['items'][] = $rec;
				
			} //END FOREACH

      if ($ok)
      {
        require_once($base->kcfg['basedir'] . 'templates/v5/modules/inventory/inventory_transaction/inventory_transaction.php');        
        $app = new inventory_transaction($base);
        $data['regpid'] = $regpid;
        $data['pid'] = $pid;
        $data['gttid'] = 10;
        $data['begin_trans'] = false;
        $data['lock_trans'] = false;
        $data['reff_code'] = $record['no_resep'];;
        $data['other_reff_code'] = $nama_pasien;
        $data['gltid'] = $gltid_curr;
        $data['post_gl'] = false;
        $data['check_pid'] = true;

        //create gl_transdetail & update inventory_daily
        $ok = $app->inventory_min($base, $data,'boolean');
        //testah
      }
			
			if(!$ok)
			{
				$base->db->rollbackTrans();
				$this->page_msg = $base->getLang($msg_error);
				//die('debug');
				return $this->sub_resep_baru($base);
			}
			
		}
		else
		{
				$base->db->rollbackTrans();
				$this->page_msg = $base->getLang("Tidak ada Item yang di pesan");
				return $this->sub_resep_baru($base);
		}		
		
		//luki: semua trans barang harus autopost!
		if ($ok)
		{
			$sql = "UPDATE gl_trans SET is_posted='t' WHERE gltid='{$gltid_curr}'";
			$ok = $base->dbquery($sql);
		}

        if($base->db->debug)
        {
            $base->db->rollbackTrans();
            die("Caution : {$this->page_msg}");
        }
	  if ($ok)
		{

            if($base->db->debug)
        {
            $base->db->rollbackTrans();
            die("Caution : {$this->page_msg}");
        }
			
			if ($this->get_var('from_or') == 'yes') 
			{ //from mod=detail_pasop
				$sql = "SELECT * FROM or_order_trobat WHERE 1=2";
				$rs = $base->dbquery($sql);
				$kode_trans = $record['kode_trans'];
				$record = array();
				$record['ooid'] = $this->get_var('ooid');
				$record['kode_trans'] = $kode_trans;
				$record['modify_id'] = $_SESSION['userdata']->pid;
				$record['create_id'] = $_SESSION['userdata']->pid;
				$sql = $base->db->getInsertSql($rs,$record);
				$ok = $base->dbquery($sql);
				if ($ok)
				{
					$base->db->commitTrans();
					if($tambahan_kasir=='yes') 
					{	
						$_SESSION['input_res'] = '';
						unset($_SESSION['input_res']);
						die('<script language="javascript">
						window.opener.location.reload();
						window.close();
						</script>');
					}
					$tpl = $base->getMessagePage($base->getLang('Resep Sudah Diproses.').'<script language="javascript">
					window.opener.location.replace(\'?mod=detail_pasop&ooid='.$this->get_var('ooid').'&regpid='.$regpid.
					'&pid='.$pid.'&rnd='.rand(1,10000).'&'.MYSID.'\');window.close();</script><input type="button" value="'.
					$base->getLang('Tutup').'" class="buttons" onClick="window.opener.location.replace(\'?mod=detail_pasop&regpid='.
					$regpid.'&pid='.$pid.'&rnd='.rand(1,10000).'&'.MYSID.'\');window.close();">');
					//$_SESSION['input_res'] = '';
					//unset($_SESSION['input_res']);
				}
				else
				{				
					$this->page_msg = str_replace("\n","",addslashes("Error: ".$base->db->errorMsg()." [$sql]"));	
					$base->db->rollbackTrans();
					return $this->sub_resep_baru($base);
				}
				
			}
            elseif($from=='rehab')
            {
                $base->db->commitTrans();
                die('<script language="javascript">window.opener.location.reload();window.close();</script>');
            } 
			else
			{
				$base->db->commitTrans();
				if($tambahan_kasir=='yes') {	
					$_SESSION['input_res'] = '';
					unset($_SESSION['input_res']);
					die('<script language="javascript">
							window.opener.location.reload();
							window.opener.reload_view_bill();
							window.close();
						 </script>');										
				}					
				if ($_SESSION['from_or'] == 'yes'){
						$tpl = $base->getMessagePage($base->getLang('Resep Sudah Diproses.').'<script language="javascript">window.close();
						</script><input type="button" value="'.$base->getLang('Tutup').'" class="buttons" onClick="window.close();">');
				}

                if($page == 'pengkajian_ranap_obat')
                {
                    die('<script language="javascript">window.opener.location.replace(\'?mod=ranap_pengkajian_obat_alkes&page='.$page.'&regpid='.$regpid.'&pid='.$pid.'&rnd='.rand(1,10000).
                    '&'.MYSID.'\');window.close();</script>');
                }
                elseif ($page == 'newframe')
                    die('<script language="javascript">window.close();window.opener.refreshAfterAdd();</script>');
				else{
					die('<script language="javascript">window.opener.location.replace(\'?mod=patient_obat_menu&page=consumable&regpid='.$regpid.'&pid='.$pid.'&rnd='.rand(1,10000).
					'&'.MYSID.'\');window.close();</script>');
					/*$tpl = $base->getMessagePage($base->getLang('Resep Sudah Diproses.').'<script language="javascript">
					window.opener.location.replace(\'?mod=patient_obat_menu&page=consumable&regpid='.$regpid.'&pid='.$pid.'&rnd='.rand(1,10000).
					'&'.MYSID.'\');window.close();</script><input type="button" value="'.$base->getLang('Tutup').'" class="buttons" 
					onClick="window.opener.location.replace(\'?mod=patient_obat&page=consumable&regpid='.$regpid.'&pid='.$pid.'&rnd='.rand(1,10000).
					'&'.MYSID.'\');window.close();">');*/
				}
				$_SESSION['from_or'] = '';
				//$_SESSION['input_res'] = '';
				//unset($_SESSION['input_res']);
				
			}
		}
		else
		{  	
				if($edit_msg != "") //menampilkan pesan jika jumlah barang lebih besan dari stok
				{					
					$this->page_msg = str_replace("\n","",addslashes($edit_msg));
				}
				else
				{
					$this->page_msg = str_replace("\n","",addslashes("DB Error: $sql_insert ".$base->db->errorMsg()." $sql {$this->_sqlku}"));
				}
				$base->db->rollbackTrans();
				return $this->sub_resep_baru($base);
		}
				// comment
		if($base->db->debug)
		{
			$base->db->rollbackTrans();
			die("Caution : {$this->page_msg}");
		}

		$this->tpl = $tpl;
  	}/*}}}*/	

//==========================================================================

  function sub_edit_resep($base)/*{{{*/
  {
		$regpid = @intval($this->get_var('regpid',0));
		$id_resep = @intval($this->get_var('id_resep',0));
		//check kalau2 bill sudah di closed ...
		$sql = "SELECT bpid FROM bill_patient_row WHERE bphid IN (16,40) AND regpid=$regpid AND bill_id=$id_resep";
		$bpid = $base->dbGetOne($sql);
		if ($bpid != '')
		{
			$this->tpl = $base->getMessagePage('<b><font color="red">ERROR<br> Edit tidak bisa dilakukan<br>Bila nomor tagihan pasien sudah di buat oleh kasir<br>atau pasien sudah melakukan pembayaran</font></b><br><input type="button" class="buttons" value="Tutup" onClick="window.close();">');
			return;
		}
    	return $this->sub_resep_baru($base);
  }/*}}}*/
  
  function sub_edit_resep_old($base)/*{{{*/
  {
		$regpid = @intval($this->get_var('regpid',0));
		$id_resep = @intval($this->get_var('id_resep',0));
		//check kalau2 bill sudah di closed ...
		$sql = "SELECT bpid FROM bill_patient_row WHERE bphid IN (16,40) AND regpid=$regpid AND bill_id=$id_resep";
		$bpid = $base->dbGetOne($sql);
		if ($bpid != '')
		{
			$this->tpl = $base->getMessagePage('<b><font color="red">ERROR<br> Edit tidak bisa dilakukan<br>Bila nomor tagihan pasien sudah di buat oleh kasir<br>atau pasien sudah melakukan pembayaran</font></b><br><input type="button" class="buttons" value="Tutup" onClick="window.close();">');
			return;
		}
    return $this->sub_resep_baru_old($base);
  }/*}}}*/

    //===========================================================================
    function sub_popup_select_item($base)/*{{{*/
    {
        //$base->db->debug=true;
        $tpl = $base->_get_tpl('select_resep.html');
        $tpl->defineDynamicBlock(array('row'));
        $kode_gk = $this->get_var('kode_gk');
    		$mbid = $this->get_var('mbid');
        $keyw = strtoupper($this->get_var('keyw',''));
        if ($keyw == '') $keyw = strtoupper($mbid);
		
        $nama_obat = $this->get_var('nama_obat','');
        if ($nama_obat == '') $nama_obat = $mbid;
        if ($nama_obat == '') $nama_obat = $keyw;

        $tpl->assign(array(
        'VNAMA_OBAT' => $nama_obat,
        'KODE_GK' => $kode_gk,
        'KEYW' => $keyw,
        ));	
       //$keyw=($nama_obat=='')?$keyw:$nama_obat;
		
		if ($this->get_var('iscari')=='t')
		{
			$addsql = "  AND (lower(cc.kode_brg||cc.nama_brg) LIKE '%".strtolower($nama_obat)."%')";
		}
		elseif ($this->get_var('mbid')!='')
		{
			$addsql = "  AND (lower(cc.kode_brg||cc.nama_brg) LIKE '%".strtolower($mbid)."%')";
		}
		else
		{$addsql = "  AND (lower(trim(cc.kode_brg||cc.nama_brg)) LIKE '%".strtolower($keyw)."%')";}
		
		#echo $addsql;
			
		//}
		
		
		
		
		if($kode_gk=='') $kode_gk = 0;

    /**LUKI: lama mang ...
        $sql = "SELECT
                    aa.kode_brg, cc.nama_brg, cc.kode_satuan,
                    SUM(aa.vol*bb.isikecil) AS stok,
                    SUM(CASE WHEN date(aa.reff_date) <= date(now()) THEN (aa.vol*bb.isikecil) ELSE 0 END) AS volume_expired,
                    SUM(CASE WHEN date(aa.reff_date) <= date(now()) THEN 0 ELSE (aa.vol*bb.isikecil) END) AS volume_sisa 
                FROM gl_transdetail aa
                INNER JOIN barang_satuan bb ON (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan)
                INNER JOIN mst_barang cc ON (aa.kode_brg=cc.kode_brg AND cc.is_aktif='t')
                INNER JOIN mst_kel_brg ee ON (ee.kel_brg=cc.kel_brg AND ee.coa_inv=aa.coaid)
                --INNER JOIN mst_golongan ff ON(cc.kode_golbrg=ff.kode_golongan AND (ff.is_log='f' OR ff.is_log IS NULL))
                
                WHERE 1=1
                    {$addsql}
                    AND aa.kode_gk={$kode_gk}
                    AND aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL 
                    AND aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL
                    AND aa.gttid IS NOT NULL
                GROUP BY aa.kode_brg, cc.nama_brg, cc.kode_satuan
                ORDER BY cc.nama_brg";	

                die("<pre> $sql</pre>");
        */


        $sql = "SELECT
                    aa.kode_brg, cc.nama_brg, cc.kode_satuan,
                    SUM(aa.vol*bb.isikecil) AS stok,
                    SUM(CASE WHEN date(aa.reff_date) <= date(now()) THEN (aa.vol*bb.isikecil) ELSE 0 END) AS volume_expired,
                    SUM(CASE WHEN date(aa.reff_date) <= date(now()) THEN 0 ELSE (aa.vol*bb.isikecil) END) AS volume_sisa 
                FROM gl_transdetail aa
                INNER JOIN barang_satuan bb ON (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan)
                INNER JOIN (SELECT * FROM mst_barang cc WHERE cc.is_aktif='t' {$addsql} ) cc ON (aa.kode_brg=cc.kode_brg)
                INNER JOIN mst_kel_brg ee ON (ee.kel_brg=cc.kel_brg AND ee.coa_inv=aa.coaid)
                
                WHERE 1=1
                    AND aa.kode_gk={$kode_gk}
                    AND aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL 
                    AND aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL
                    AND aa.gttid IS NOT NULL
                GROUP BY aa.kode_brg, cc.nama_brg, cc.kode_satuan
                ORDER BY cc.nama_brg";	

        //die("<pre> $sql</pre>");
		if(!empty($this->P))  
            $arr=$this->P;
        else if(!empty($this->Q)) 
            $arr=$this->Q;
        
        // add---------------
        $p = new TeraNavbar($base,'row');
        $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
        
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
        
        $tglnow = $this->get_var('tanggal',date('d-m-Y'));
		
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
            $nm_brg = str_replace("'", " ", $nm_brg);
            $nm_brg = str_replace('"',' ',$nm_brg);
            $jmlb   = $rs->fields['volume_sisa'];
            $allsat = $rs->fields['allsatuan'];
            $psat = ",'".str_replace(" ","','",trim($allsat))."'";
            if ($psat == ",''")
            {
                $psat = ",'{$rs->fields['kode_satuan']}'";
                $allsat = $rs->fields['kode_satuan'];
            }
						
            //$jmlb = $stok = $base->dbGetOne("select get_item_qty('".rtrim($rs->fields['kode_brg'])."',$kode_gk,'".rtrim($rs->fields['kode_satuan'])."','".$tglnow."') as qty");
            //if ($jmlb == '') $jmlb = 0;        
            
			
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
                  'VKODE'     => $rs->fields['kode_brg'],
                  'VKODEASLI' => $rs->fields['kode_brg'],
                  'VKODES'    => "'{$rs->fields['kode_brg']}' {$sats},'".addslashes($nm_brg)."'" . ",$jmlb,'{$rs->fields['kode_brg']}'",
                  'VITEM2'    => addslashes($nm_brg),
                  'VITEM'     => $nm_brg,
                  'VSAT'      => $rs->fields['kode_satuan'],
                  'VJUM'      => $jmlb
            ));
            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
		}
        $tpl->assign(array(
        'Nama_Obat'	=> $base->getLang('Kode / Nama Obat'),
        'Cari'	    => $base->getLang('Cari'),
        'Kode_Item'	=> $base->getLang('Kode Item'),
        'Nama_Item'	=> $base->getLang('Nama Item'),
        'Satuan'	=> $base->getLang('Satuan'),
        'Jumlah'	=> $base->getLang('Jumlah'),
        'Tutup'		=> $base->getLang('tutup'),
        ));	
        $this->tpl = $tpl;
    }/*}}}*/
	
	function sub_search_item($base) /*{{{*/
	{
        //$base->db->debug = true;

		$q   = $this->get_var('q');
		$kode_gk = $this->get_var('kode_gk');

        // 2021-02-02
		$sql = "SELECT a.kode_brg,nama_brg 
            FROM (SELECT DISTINCT kode_brg FROM inventory_daily WHERE kode_gk=$kode_gk GROUP BY kode_brg) a
            INNER JOIN mst_barang b ON(a.kode_brg=b.kode_brg)
            WHERE 
                b.kel_brg IN(".$base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'kategori_barang_bhp'").") 
                AND
                --AND b.is_aktif='t' 
                b.is_aktif='t' 
                AND lower(b.nama_brg) LIKE lower('%$q%')";

		$rs  = $base->dbQuery($sql);
		while(!$rs->EOF)
		{     
			echo $rs->fields['nama_brg'].'|'.$rs->fields['kode_brg']."\n";				
	
			$rs->moveNext();
		}
		
		die();
		
	}/*}}}*/

	function sub_search_item_reuse($base) /*{{{*/
	{
        //$base->db->debug = true;

		$q   = $this->get_var('q');
		$kode_gk = $this->get_var('kode_gk');

        // 2021-02-02
		$sql = "SELECT kode_brg, kode_reuse, nama_barang FROM reuse_brg WHERE status = '1' AND ( lower(nama_barang) LIKE lower('%$q%') or lower(kode_reuse) LIKE lower('%$q%') OR lower(kode_brg) LIKE lower('%$q%') )";

		$rs  = $base->dbQuery($sql);
		while(!$rs->EOF)
		{     
			echo $rs->fields['nama_barang'] . ' - ' . $rs->fields['kode_reuse'] .'|'.$rs->fields['kode_brg'] . '|' . $rs->fields['kode_reuse']."\n";				
	
			$rs->moveNext();
		}
		
		die();
		
	}/*}}}*/
    
	//===========================================================================
    function sub_popup_select_template($base)/*{{{*/
    {
       // $base->db->debug=true;
        $tpl = $base->_get_tpl('select_template.html');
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
			$addsql = "  AND (lower(a.title) LIKE '%".strtolower($nama_obat)."%')";
		}
		else
		{$addsql = "  AND (UPPER(trim(a.title)) LIKE '%".$keyw."%' OR UPPER(a.description) LIKE '%".$keyw."%')";}

			
		//}
		
		
		
		
		if($kode_gk=='') $kode_gk = 0;
					
		/*$sql = "SELECT a.kode_brg, c.nama_brg, a.kode_brg as kode_brg_asli, c.kode_satuan,
									SUM(CASE WHEN a.reff_date<=DATE(NOW()) THEN 
														0 
												ELSE 
														(a.vol*b.isikecil) 
												END) AS jml
						FROM gl_transdetail a , barang_satuan b, mst_barang c
						WHERE a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL AND a.reff_date IS NOT NULL AND a.kode_satuan IS NOT NULL
									AND a.kode_brg=c.kode_brg AND a.kode_brg=b.kode_brg AND a.kode_satuan=b.kode_satuan AND a.reff_date > now()
									AND a.gttid IS NOT NULL AND a.kode_gk= ".$kode_gk."
									$addsql
						GROUP BY a.kode_brg, c.nama_brg, c.kode_satuan";*/
        $sql = "SELECT a.fobid,a.title,a.description,a.isi,a.doc_id,b.name_real
				FROM formula_obat a
				LEFT JOIN person b ON (a.doc_id=b.pid)
				WHERE a.is_farmasi=TRUE $addsql";
		#echo $sql;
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
        while (!$rs->EOF)
        {  
            $tpl->AssignDynamic('row', array(
            'VTITLE' => $rs->fields['title'],
            'VDESC' => $rs->fields['description'],
            'VDOK'=> $rs->fields['name_real'],
            'VISI'=> $rs->fields['isi'],
            'VDOC_ID' => $rs->fields['doc_id'],
            ));
            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
		}
        $tpl->assign(array(
        'Nama_templ'	=> $base->getLang('Nama Template'),
        'Cari'	    => $base->getLang('Cari'),
        'title'	=> $base->getLang('Judul'),
        'desc'	=> $base->getLang('Deskripsi'),
        'dokter' => $base->getLang('Nama Dokter'),
        'Tutup'	 => $base->getLang('tutup'),
        'select template'	=> $base->getLang('Pilih Template'),
        'SID'	=> MYSID
        ));	
        $this->tpl = $tpl;
    }/*}}}*/

//============================================================
 function sub_penggunaan_obat_act($base)/*{{{*/
  {	 
		$regpid = @intval($this->get_var('regpid'));
		$jml_obat = $this->get_var('jml_obat');
		$kode_obat = $this->get_var('kode_obat');
		$satuan = $this->get_var('kode_satuan');
		$d = $this->get_var('d',date('d'));
    $m = $this->get_var('m',date('m'));
    $y = $this->get_var('y',date('Y'));
		
		//cek total jumlah obat berdasarkan satuan yg dipilih
		$jml=$base->dbquery("select sum(jumlah)as jum_tot,get_convert_satuan($jml_obat,'$kode_obat','$satuan','TBL')as jml_sat,get_convert_satuan(sum(jumlah),'$kode_obat','TBL','$satuan')as jml_gr_diambil from stok_ruangan where kode_brg='$kode_obat' and date(now())<= exp_date and jumlah !='0' group by jumlah ");

		if($jml->fields['jml_sat']>$jml->fields['jum_tot'])
		{
			$this->page_msg= "Jumlah obat melebihi Stok obat (".$jml->fields['jml_gr_diambil']." ".$satuan." ) ";
			return $this->sub_penggunaan_obat_list($base);
		}

		//die($jml->fields['jum_tot'].'-'.$jml->fields['jml_sat'].'-'.$jml->fields['jml_gr_diambil']);
		$hrg_sat =$base->dbgetOne("select harga_dasar from mst_barang where kode_brg='$kode_obat' ");

		$hrg_tot = $hrg_sat*$jml->fields['jml_sat'];

		$record['regpid']				=$regpid;
		$record['tgl_pemberian']		=date('Y-m-d',mktime(0,0,0,$m,$d,$y));
		$record['doctor_id']			=$this->get_var('doc_id');
		$record['kode_brg']				=$kode_obat;
		$record['jumlah']				=$jml_obat;
		$record['kode_satuan']			=$satuan;
		$record['harga_total']			=$hrg_tot;
		$record['kode_ruang']			=$this->get_var('ruangan');
		$record['modify_id']			=$_SESSION['userdata']->pid;
		$record['modify_time']			='now()';
		$record['create_id']			=$_SESSION['userdata']->pid;

		if($regpid !='')
		{
			$sql = "select * from patient_barang where pbid = -1";
			$rs=$base->dbquery($sql);
			$sql_add = $base->db->getInsertSql($rs,$record);
			$rs=$base->dbquery($sql_add);			
		}

	if($rs)
	{
		// update stok_ruangan untuk jml barang yang sudah dipakai diurutkan berdasarkan tanggal terdekat
		$jml_tot_sat_diambil =$jml->fields['jml_sat'] ; 

		$cek_jml = $base->dbquery("select *  from stok_ruangan where kode_brg='$kode_obat' and date(now())<= exp_date and jumlah !='0' order by exp_date");
		$sisa = $jml_tot_sat_diambil;
		
		while(!$cek_jml->EOF)
		{
			if ($sisa<=$cek_jml->fields['jumlah'])
			{ 
					if($sisa == $cek_jml->fields['jumlah'])
					{
						$base->dbquery("delete from stok_ruangan where kode_brg='$kode_obat' and strid=".$cek_jml->fields['strid']."");
					}else{
						$base->dbquery("update stok_ruangan set jumlah=(jumlah-'$sisa') where kode_brg='$kode_obat' and strid=".$cek_jml->fields['strid']." ");
					}
					$sisa = 0;
					break;
			}else{
					$sisa= $sisa - $cek_jml->fields['jumlah'];
					$base->dbquery("delete from stok_ruangan where kode_brg='$kode_obat' and strid=".$cek_jml->fields['strid']."");
			}
			
			if($sisa == 0){
					break;
			}else{
					$cek_jml->moveNext();
			}

		}

			return $this-> sub_penggunaan_obat_list($base);

	}else{
		$this->page_msg = "".$base->getLang('Ada Kesalahan Pengisian')." !";
	}

	return $this-> sub_penggunaan_obat_list($base);
	} /*}}}*/

//==============================private==================
  function _fill_static_pemakaian($base,&$tpl)/*{{{*/
  {
    $cury = date('Y',time());
    $sy = $cury-1;
    $ey = $cury+1;

		$tpl->assign(array(
      'NO_REG'  => $base->getLang('No Registrasi'),
      'NAME_PATIENT'  => $base->getLang('Nama Pasien'),
      'NO_RM'  => $base->getLang('No. Rekam Medis'),
      'INFO'  => $base->getLang('Info Ruang Inap'),
      'UNIT'  => $base->getLang('Departemen'),
      'DOKTER'  => $base->getLang('Dokter'),
      'TANGGAL'  => $base->getLang('Tanggal'),
			'RUANGAN'  => $base->getLang('Ruang'),
			'Tutup'=>$base->getLang('tutup'),
			'Pilih_Obat&amp;Alkes'=>$base->getLang('Pilih Obat dan Alkes'),
			'Daily_Dose'=>$base->getLang('Daily Dose'),
			'Template Obat'=>$base->getLang('Template Obat'),
			'Judul_Template'=>$base->getLang('Template Obat'),
			//'JML'  => $base->getLang('Jumlah'),
			//'DOKTER_PEM'  => $base->getLang('Dokter Pemeriksa'),
			//'SAT'  => $base->getLang('Satuan'),
			//'NAMA_OBAT'  => $base->getLang('Nama Obat/BHP'),
      //'JUMLAH'  => $base->getLang('Jumlah'),
      //'KODE'  => $base->getLang('Kode Obat/BHP'),
      'DATENOW'  => dateparse::get_combo_option_date(date('d',time())),
      'MONTHNOW'  => dateparse::get_combo_option_month(date('m',time())),
      'YEARNOW'  => dateparse::get_combo_option_year($cury,$sy,$ey),
      'TIMENOW'  => date('H:i',time()),
      'TITLE'   => $base->getLang('PEMAKAIAN OBAT dan ALKES DI RUANGAN'),
      //'KELAS'   => $base->getLang('Kelas'),
      //'SAVE'  => $base->getLang('Tambah'),
      //'TUTUP'   => $base->getLang('Tutup'),
			//'ERRALERT'=>($this->page_msg !='')? "onload=\"return error_alert('$this->page_msg');\"":'',
			//'ERRMSG'=>'',
			'ALT'=>$base->getLang('Alamat'),
			'LIST_RES'=>$base->getLang('Daftar Resep'),
			'NO'=>$base->getLang('No'),
			'NORES'=>$base->getLang('No Resep'),
			'DEP'=>$base->getLang('Department'),
			'TOT'=>$base->getLang('Total'),
			'SID'	=> SID
    ));
  }/*}}}*/
  
  function get_data_insert(&$base,&$tpl,&$regpid,&$kode_obat,&$satuan,&$doc_id,&$ruang)/*{{{*/
	{
		
		if($kode_obat =='')
		{
			$sql = "SELECT satuan,kode_satuan FROM mst_satuan";
			$rs  = $base->dbquery($sql); 
			$tpl->assign('CBSAT',$rs->getMenu2('kode_satuan',$satuan,false,false,0,' class="textbox"'));
		}else{
			$rs = $base->dbquery("SELECT get_satuan(a.kode_brg)as allsatuan,b.kode_satuan AS satuan FROM mst_barang a LEFT JOIN mst_barang b ON b.kode_brg=a.kode_brg WHERE a.kode_brg='$kode_obat'");
			
			$sat = ($rs->fields['allsatuan']=='')? $rs->fields['satuan']:$rs->fields['allsatuan'];
			$keywords = trim($sat);
			$arr_kode = explode(" ",$keywords);
			$list_kode = "<select name=\"kode_satuan\" class=\"textbox\">";
			
			foreach($arr_kode as $kode)
			{
				$sel = ($satuan == $kode)? "selected" : "";
				$list_kode .= "<option value=\"$kode\" $satuan>".$kode."</option>";
			}

			$list_kode .= "</select>";
			$tpl->assign('CBSAT',$list_kode);
		}

		$sql = "SELECT otoritas_d,kode_otoritas_d FROM mst_otoritas_d where kode_otoritas='3'"; //3 untuk ruangan
    $rs  = $base->dbquery($sql);
		$tpl->assign('VRG_SEL',$rs->getMenu2('ruangan',$ruang,false,false,0,'class="textbox" onchange="return remove_kode();"'));

		$sql = "SELECT nama,pid FROM list_dokter order by nama ";
    $rs  = $base->dbquery($sql);
		$tpl->assign('VDOK_SEL',$rs->getMenu2('doc_id',$doc_id,false,false,0,' class="textbox"'));


	}/*}}}*/

    function get_next_noresep ($base, $is_rawatinap) /*{{{*/
    {
        // get function _get_next_noresep modules.inc.php, biar seragam sama yg farmasi
        $no_resep = $this->_get_next_noresep($base, $is_rawatinap);

        return $no_resep;
    } /*}}}*/

  function get_next_noresep_old($base,$is_rawatinap)/*{{{*/
  {
    $default_len = 10;//16;//R071000005
    if ($is_rawatinap) $like = "I".substr(date('Y'),0,4).date('m');
    else $like = "R".substr(date('Y'),0,4).date('m');
   		// $sql = "SELECT CASE WHEN MAX(no_resep) IS NULL THEN '0' ELSE MAX(no_resep) END FROM transaksi WHERE no_resep LIKE '{$like}%'";
   		$sql = "SELECT max(substr(no_resep,8)) as kode FROM transaksi WHERE no_resep LIKE '{$like}%'";
   		$no_resep = $base->dbGetOne($sql);
		
		if($no_resep=='')
		{
			$nom = $like.'00001';
		}
		else
		{
			$len_no_resep = strlen($no_resep);
			if($len_no_resep > 5)			
				$nom = substr($no_resep, $len_no_resep - 5, 5);
			else
				$nom = $no_resep;
			
			$no_resep = intval($no_resep) + 1;
				
			$nom = 	$like.(str_pad($no_resep,5,'0',STR_PAD_LEFT));
		}
		
		//if ($len_no_resep <= 0) $len_no_resep = $default_len;
    	//$len_no_resep = $len_no_resep - 2;
    	//$len_no_resep = $default_len - 2;
   		//$nom = $like.str_pad( (intval(str_replace($like,'',$no_resep))+1),$len_no_resep,'0',STR_PAD_LEFT);
		//$len_no_resep = $default_len - 5;
		//$nom = $like.str_pad((intval(str_replace($like,'',$no_resep))+1),$len_no_resep,'0',STR_PAD_LEFT);
	    		
		return $nom;
  }/*}}}*/

	function get_tuslah($base)/*{{{*/
	{
		$std_tuslah = $base->dbGetOne("SELECT data FROM configs WHERE confname='tuslah'");
		return @floatval($std_tuslah);
	}/*}}}*/

	/*  New _act_update_resep
	 *  Author		: dadan
	 *  Create date	: 2008-01-04
	 * // belom siap dipake karena belom di test
	 * cek by akim 2008-08-12 and hasilnya .....
	 */
	function _act_update_resep($base,$record,$id_resep)/*{{{*/ 
	{
		//$base->db->debug = true;
		//echo "<pre>";print_r($_SESSION['input_res']);echo "</pre>";exit;
		
		$arr_res = $_SESSION['input_res'];
		$record['kode_trans']  = $id_resep;
		$ifirm_id = $this->get_firm_id_by_reg($base,$regpid);
		
		// Info Parent Transaksi
		$sql = "SELECT * FROM transaksi WHERE kode_trans=".$id_resep;
     	$rs  = $base->dbquery($sql);
		
		$sqlu = array();
		// DELETE item yg dihapus
		
		$total = 0;
    $xxx = 0;
		foreach($arr_res as $k => $v)
		{
      $xxx++;
			$v['ktd'] = intval($v['ktd']);
			$new_ktd .= " ".$v['ktd'];
			$total += $v['jumlah'];
			
			$byk_lama = 0;
			$byk_lamaUpdate=0;
			
			if($v['ktd']!=0)
			{
				// check Changes, kalo ga da perubahan maka lewat ajah
				$sql = "SELECT * FROM transaksi_d WHERE kode_trans_d=".$v['ktd']." AND kode_trans=".$id_resep;
				$rs_cek = $base->dbQuery($sql);
				if(intval($v['banyak'])==intval($rs_cek->fields['banyak']) && $v['kode_satuan']==$rs_cek->fields['kode_satuan'])
				// - no changes, LEWAT AZAH -
					continue;
				// --------------------------
				$byk_lama = intval($rs_cek->fields['banyak']);
				$sqlu[] = "DELETE FROM transaksi_d WHERE kode_trans_d=".$v['ktd']." AND kode_trans=".$id_resep;
			}
			else // Cek Untuk obat yang di remove dan di ganti jumlah obatnya menjadi lebih besar atau kecil
			{
				$new_ktd .= " "."-1";
				$new_ktd = trim($new_ktd);
				$new_ktd = str_replace(" ",",",$new_ktd);
				$sql = "SELECT * FROM transaksi_d WHERE kode_trans_d NOT IN(".$new_ktd.") AND kode_trans=".$id_resep." AND kode_brg='".$v['kode_brg']."'";
				$rs_cek = $base->dbQuery($sql);
				/*if ($rs_cek->fields['banyak']>0) 
				{
				if(intval($v['banyak'])==intval($rs_cek->fields['banyak']) && $v['kode_satuan']==$rs_cek->fields['kode_satuan'])
				// - no changes, LEWAT AZAH -
					continue;
				// --------------------------
				}*/
				$byk_lamaUpdate=intval($rs_cek->fields['banyak']);
			}
			
			// INIT data
			$sql="	SELECT *
					FROM   stok_gudang_kecil
					WHERE  isold='f' AND kode_gk='".$this->P['kode_gk']."'
						   AND kode_brg='".$v['kode_brg']."'
						   AND date(now())<= date(exp_date)
						   AND jumlah > 0
					ORDER BY id_stok,exp_date ";
					
			$rs_gk = $base->dbQuery($sql);
			$rec_1 = array();
			$rec_1['kode_trans_d'] 	= $base->dbgetOne("select nextval('public.transapotik_d_seq'::text) as tdid");
			$rec_1['kode_brg'] 		= $v['kode_brg'];
			$rec_1['kode_trans'] 	= $id_resep;
			$rec_1['banyak'] 		= $v['banyak'];
			$rec_1['jumlah'] 		= $v['jumlah'];
			$rec_1['harga_satuan'] 	= $v['harga_satuan'];
			$rec_1['kode_satuan'] 	= $v['kode_satuan'];
			$rec_1['signa'] 		= $v['signa'];
			$rec_1['nama_barang'] 	= $v['nama_brg'];
			$rec_1['kode_supp'] 	= $rs_gk->fields['kode_supp'];
			$rec_1['exp_date'] 		= $rs_gk->fields['exp_date'];
			$rec_1['tuslah'] 		= $v['harga_satuan'];
			$rec_1['is_apotik'] 	= 'f';
			$rec_1['is_dijamin'] 	= ($ifirm_id!='')?'t':'f';
			$rec_1['bphid'] 		= (substr($v['kode_brg'],0,3)=='OBT')?16:40;
			$rec_1['hargaratarata'] = $base->dbGetOne("SELECT hargaratarata FROM mst_barang WHERE kode_brg='".$v['kode_brg']."'");
			$rec_1['kode_gk_obat'] 	= $this->P['kode_gk'];
			
			// INSERT transaksi_d
			$sql = "SELECT * FROM transaksi_d WHERE 1=2";
			$rss = $base->dbquery($sql);
			$sqlu[] = $base->db->getInsertSql($rss,$rec_1);
			
			// UPDATE stok gudang kecil
			$sat_kcl = $base->dbGetOne("SELECT kode_satuan FROM mst_barang WHERE kode_brg='".$v['kode_brg']."'");
			$byk_psn = $base->dbGetOne("SELECT get_convert_satuan('".$v['banyak']."','".$v['kode_brg']."','".$v['kode_satuan']."','".$sat_kcl."')");
									
			if($byk_psn < 0) break;
			
			$byk_stok=$base->dbGetOne("select sum(jumlah) from stok_gudang_kecil where isold='f' and kode_gk='".$rec_1['kode_gk_obat']."' AND kode_brg='".$v['kode_brg']."' AND date(now())<= date(exp_date) group by kode_gk,kode_brg ");
			$temp_jumlahnow = $byk_psn-$byk_lama;//-$byk_lamaUpdate;
			
			if ($byk_psn < $byk_lamaUpdate)// ini untuk update jumlah pesan baru < dari jumlahlamaditransaksi
			{
				//echo('Akim:'.$byk_lamaUpdate);
				//die();
				$sql="	SELECT *
					FROM   stok_gudang_kecil
					WHERE  kode_gk='".$this->P['kode_gk']."'
						   AND kode_brg='".$rec_1['kode_brg'] ."'
						   AND date(now())<= date(exp_date)
						   AND isold = 'f'
					ORDER BY id_stok,exp_date
					LIMIT 1";
				$rs_gk = $base->dbQuery($sql);
				// UPDATE stok
				$sqlu[] = "UPDATE stok_gudang_kecil SET jumlah=(jumlah - ".intval($byk_psn).") WHERE id_stok=".$rs_gk->fields['id_stok'];
			}
			elseif($temp_jumlahnow > ($byk_stok+$byk_lamaUpdate) && (!in_array($rec_1['kode_gk_obat'],$this->arr_mgk)))//barang belum cukup    
			{
				return $this->sub_resep_baru($base);
			}
			else 
			{  // barang ada   				
    //die("byk_psn=$byk_psn :: byk_lama=$byk_lama :: temp_jumlahnow=$temp_jumlahnow ::: byk_stok=$byk_stok :: byk_lamaUpdate=$byk_lamaUpdate");
				$temp_jumlah = $byk_psn-$byk_lama;
				
				while($temp_jumlah != 0 && !$rs_gk->EOF)//pindah ke id_stock berikutnya mencegah jumlah bernilai negatif
				{
					if($temp_jumlah >$rs_gk->fields['jumlah'])
					{
						$sqlu[] = "UPDATE stok_gudang_kecil SET jumlah=0 WHERE id_stok=".$rs_gk->fields['id_stok'];
						$temp_jumlah = $temp_jumlah - $rs_gk->fields['jumlah'];
						$rs_gk->moveNext();
					}
					else
					{
						$sqlu[] = "UPDATE stok_gudang_kecil SET jumlah=(jumlah - ".$temp_jumlah.") WHERE id_stok=".$rs_gk->fields['id_stok'];
						$temp_jumlah = 0;
						$rs_gk->moveFirst();
					}
				}
        
        if ($temp_jumlah != 0)//krn edit: di hapus trus di add dgn jml lbh besar
        {
            //kurangin lagi dgn sisamya, nanti juga ditambah di bawah
						$rs_gk->moveFirst();
						$sqlu[] = "UPDATE stok_gudang_kecil SET jumlah=jumlah-$temp_jumlah WHERE id_stok=".$rs_gk->fields['id_stok'];
						$temp_jumlah = 0;
        }
			}
		}
		
		// DELETE transaksi_d dapdate Untuk yang di remove
		$new_ktd .= " "."-1";
		$new_ktd = trim($new_ktd);
		$new_ktd = str_replace(" ",",",$new_ktd);
		$sql = "SELECT * FROM transaksi_d WHERE kode_trans_d NOT IN(".$new_ktd.") AND kode_trans=".$id_resep;
		$rs_del = $base->dbQuery($sql);
		while(!$rs_del->EOF)
		{
			$sql="	SELECT *
					FROM   stok_gudang_kecil
					WHERE  kode_gk='".$this->P['kode_gk']."'
						   AND kode_brg='".$rs_del->fields['kode_brg']."'
						   AND date(now())<= date(exp_date)
						   AND isold = 'f'
					ORDER BY id_stok,exp_date
					LIMIT 1";
			$rs_gk = $base->dbQuery($sql);
			// UPDATE stok
			$sqlu[] = "UPDATE stok_gudang_kecil SET jumlah=(jumlah + ".intval($rs_del->fields['banyak']).") WHERE id_stok=".$rs_gk->fields['id_stok'];
			// DELETE transaksi_d yg di remove
			$sqlu[] = "DELETE FROM transaksi_d WHERE kode_trans_d=".$rs_del->fields['kode_trans_d']." AND kode_trans=".$id_resep;
			
			$rs_del->moveNext();
		}
		
		// UPDATE transaksi
		$sqlu[] = "UPDATE transaksi SET total=".$total.", total_nett=".$total." WHERE kode_trans=".$id_resep;


    //echo "<pre>";print_r($sqlu);echo "</pre>";exit;
		
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		
		foreach($sqlu as $k => $v)
		{
			$ok = $base->dbQuery($v);
			if(!$ok)
			{		
				$base->db->rollBackTrans();
				break;
			}
		}
		if($base->db->debug)
		{
			$base->db->rollBackTrans();
			die('END OF DEBUG');
		}
		if($ok)
		{
			$base->db->commitTrans();
		}
					
		$base->kcfg['soft_error'] = false;
		die("<script language='javascript'>alert('Update Success');window.close();</script>");
		
	} /*}}}*/
	
	function _act_update_resep_OLD($base,$record,$id_resep)/*{{{*/
  	{
  	#print_r($this->P);
	#print_r($_SESSION['input_res']);
	#die();
	 $arr_res = $_SESSION['input_res'];
	 $record['kode_trans']  = $id_resep;
     ///$record['petugas_peminta'] = sprintf("%99s",$_SESSION['userdata']->real_name);
	 $sqls = array();
     //inserting
     $sql = "SELECT * FROM transaksi WHERE kode_trans='$id_resep'";
     $rs  = $base->dbquery($sql);
	 $jml_tot = $rs->fields['total'];
     
	 if ($rs->EOF) return false;
     $sql = "SELECT * FROM transaksi_d WHERE 1=2";
     $rss = $base->dbquery($sql);
     
	 $sql = $base->db->getUpdateSQL($rs,$record);
	 
	 //$base->kcfg['soft_error'] = true;
     $base->db->beginTrans();
     $ok = $base->dbquery($sql);
      	//$sqls[] = $sql;
		//print_r ($_SESSION['input_res']);die();
      if ($ok)
      {
        //kembalikan jumlah obat
        	$sql = "SELECT a.*,b.kode_gk FROM transaksi_d a,transaksi b WHERE a.kode_trans=b.kode_trans AND a.kode_trans='$id_resep'";
        	$rs = $base->dbquery($sql);
        	while (!$rs->EOF)
				{
					if (!$ok) break;
					$rb = array();
				  	$tgl = $rs->fields['exp_date'];
				  	if ($tgl == '') $tgl = date('Y-m-d');
				  	$sat_kcl=$base->dbGetOne("select kode_satuan from mst_barang where kode_brg='".$rs->fields['kode_brg']."'");
				  	$byk_psn=$base->dbGetOne("select get_convert_satuan('".$rs->fields['banyak']."','".$rs->fields['kode_brg']."','".$rs->fields['kode_satuan']."','".$sat_kcl."')");
				  	$sql="select * from stok_gudang_kecil where kode_gk='".$rs->fields['kode_gk']."' AND kode_brg='".$rs->fields['kode_brg'].
				  	"' AND date(exp_date)=date('$tgl') and isold='f' ";
          			$rst = $base->dbquery($sql);
					if ($rst->EOF) //buat record baru stok
          				{
						$sql = "SELECT * FROM stok_gudang_kecil WHERE 1=2";
						$rsb = $base->dbquery($sql);
						$rb['kode_stokgk'] = $base->dbgetOne("SELECT CASE WHEN (MAX(kode_stokgk)+1) IS NULL THEN 1 ELSE (MAX(kode_stokgk)+1) 
						END FROM stok_gudang_kecil");
						$rb['kode_gk'] = $rs->fields['kode_gk'];
						$rb['exp_date'] = $tgl;
						$rb['kode_supp'] = $rs->fields['kode_supp'];
						$rb['kode_brg'] = $rs->fields['kode_brg'];
						$rb['jumlah'] = $byk_psn;
						$rb['harga_jual'] = $rs->fields['harga_satuan'];
						$rb['harga_beli'] = $base->dbgetOne("SELECT harga_dasar FROM mst_barang WHERE kode_brg='{$rs->fields['kode_brg']}'");
//						$rb['tgl_stok'] = date('Y-m-d');
						$rb['asal_barang'] = '3';
						$sql = $base->db->getInsertSQL($rsb,$rb);
						$ok = $base->dbquery($sql);
					 	}
          			else //update sajalah
          			{
						$rb['kode_gk'] = $rs->fields['kode_gk'];
						$rb['kode_brg'] = $rs->fields['kode_brg'];
						$rb['jumlah'] = $rst->fields['jumlah'] + $byk_psn;// $byk_psn = 7 - 5; 7=data_lama transaksi_d - data baru transaksi_d
						$sql = $base->db->getUpdateSQL($rst,$rb);
						$ok = $base->dbquery($sql);
			        }
          			$rs->moveNext();
        		}
        
        	if ($ok)
        	{ 
				$sql = "DELETE FROM transaksi_d WHERE kode_trans='$id_resep'";
          		$ok = $base->dbquery($sql);
        	}
      }

      //re-adding item
      foreach($_SESSION['input_res'] as $k=>$v)
      	{
			if (!$ok) break;
			$v['kode_trans_d'] = $base->dbgetOne("select nextval('public.transapotik_d_seq'::text) as tdid");
			$v['kode_trans']  = $record['kode_trans'];
			$sql = $base->db->getInsertSQL($rss,$v);
			$ok  = $base->dbquery($sql);
			//update gudang kecil
			if (!$ok) break;
			$sql="select * from stok_gudang_kecil where kode_gk='".$record['kode_gk']."' AND kode_brg='".$v['kode_brg']."'
						 AND date(now())<= date(exp_date) and isold='f' ";
			$sql .= (!in_array($record['kode_gk'],$this->arr_mgk))?" and jumlah > 0 ":'';
			$sql .= "ORDER BY tgl_stok,exp_date";
			$rsu=$base->dbquery($sql);
			$sat_kcl=$base->dbGetOne("select kode_satuan from mst_barang where kode_brg='".$v['kode_brg']."'");
			$byk_psn=$base->dbGetOne("select get_convert_satuan('".$v['banyak']."','".$v['kode_brg']."','".$v['kode_satuan']."','".$sat_kcl."')");
			if($byk_psn < 0)break;
			$byk_stok=$base->dbGetOne("select sum(jumlah) from stok_gudang_kecil where kode_gk='".$record['kode_gk']."'
					AND kode_brg='".$v['kode_brg']."' AND date(now())<= date(exp_date) and isold='f' group by kode_gk,kode_brg ");
			
			if($byk_psn > $byk_stok || (!in_array($record['kode_gk'],$this->arr_mgk)))
				{
					$this->page_msg = $base->getLang(" Item yang di pesan tidak mencukupi");
					return $this->sub_resep_baru($base);
					$ok=false;
					break;
				}
			else
				{
					while(!$rsu->EOF)
						{
							if($byk_psn=='0')break;
							if(!$ok)break;
							if($rsu->fields['jumlah'] > $byk_psn || (in_array($record['kode_gk'],$this->arr_mgk)))
								{
									$byk_psn=$rsu->fields['jumlah']-$byk_psn;
									$sql="UPDATE stok_gudang_kecil SET jumlah='".$byk_psn."' WHERE id_stok='".$rsu->fields['id_stok']."'";
									$ok=$base->dbquery($sql);
									break;
								}
              				else
              					{
									$byk_psn=$byk_psn-$rsu->fields['jumlah'];
									$sql="DELETE FROM stok_gudang_kecil WHERE id_stok='".$rsu->fields['id_stok']."'";
									$ok=$base->dbquery($sql);
								}
							$rsu->moveNext();
						}
				}
		}
      
	  $this->_sqlku = $sql;
      //update total harga
      $sql = "SELECT SUM(jumlah) FROM transaksi_d WHERE kode_trans=$id_resep";
      $totjum = @floatval($base->dbGetOne($sql));
      if (($totjum == '') || ($totjum < 0)) $totjum = 0;
      $sql = "UPDATE transaksi SET total=$totjum WHERE kode_trans=$id_resep";
      $ok = $base->dbquery($sql);
      $this->_sqlku = $sql;
      return $ok;
  }/*}}}*/
  
  /*  Hapus Resep									*
   *  Author 		: dadan <developer7@gmail.com>  *
   *  Create Date 	: 								*
   *												*/
	function sub_hapus_resep_old($base) /*{{{*/
	{
		$base->db->debug = false; # DEBUG
		$regpid = $this->get_var('regpid');
		$pid 	= $this->get_var('pid');
		$transid = $this->get_var('transid');
		$from = $this->get_var('from');
		        
		$sql = "SELECT kode_gk FROM transaksi WHERE kode_trans=".$transid;
		$rs  = $base->dbQuery($sql);
		$kode_gk = $rs->fields['kode_gk'];
				
		$kode_resep = $base->dbgetone("select no_resep from transaksi where kode_trans = '".$transid."'");
			
		$sqlu[] = "DELETE FROM transaksi_d WHERE kode_trans=".$transid;
		$sqlu[] = "DELETE FROM transaksi WHERE kode_trans=".$transid;
				
		//delete gl_transaksi
		$gltid =  $base->dbgetone("select gltid from gl_trans where gttid = 10 and reff_code = '".$kode_resep."'");
		
		if($gltid != '')
		{
			$sqlu[] = ("UPDATE gl_trans SET modify_id= ".$_SESSION['userdata']->pid.",  modify_time=now() WHERE gltid = ".$gltid." ");               
			$sqlu[] = ("UPDATE gl_transdetail SET modify_id= ".$_SESSION['userdata']->pid.",  modify_time=now() WHERE gltid = ".$gltid." ");             
			$sqlu[] = ("SELECT reverse_journal_by_gltid(".$gltid.")");
		}
		
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
			
		if($gltid != '')
		{
			foreach($sqlu as $k => $v)
			{
				$ok = $base->dbQuery($v);
				if(!$ok)
				{
					$base->db->rollBackTrans();
					$alert = "alert('Hapus Gagal kode resep: '".$kode_resep.");";
					break;
				}
			}				
		}
		else
		{
			$ok = false;
			$base->db->rollBackTrans();
			$alert = "alert('Hapus Gagal kode resep: '".$kode_resep.");";
		}
		
		if($base->db->debug)
		{
			$base->db->rollBackTrans();
			die('END OF DEBUG');
		}
		
		if($ok)
			$base->db->commitTrans();			
			
		$base->kcfg['soft_error'] = false;
        
        if($from=='not_billed'){
            die('<script language="javascript">'.$alert.'window.location.replace(\'?mod=patient_obat_not_billed&page=consumable&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'\');</script>');
		}else{
            /*die('<script language="javascript">window.opener.location.reload();'.$alert.'window.location.replace(\'?mod=patient_obat&page=consumable&tambahan_kasir='.$this->get_var('tambahan_kasir').'&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'\');</script>');*/
						die('<script language="javascript">'.$alert.'window.location.replace(\'?mod=patient_obat_menu&page=consumable&tambahan_kasir='.$this->get_var('tambahan_kasir').'&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'\');</script>');
		}
		
	} /*}}}*/
 
	function sub_hapus_resep(&$base) /*{{{*/
	{
		$base->db->debug = false; # DEBUG
		$regpid = $this->get_var('regpid');
		$pid 	= $this->get_var('pid');
		$transid = $this->get_var('transid');
		$from = $this->get_var('from');
        $jmid = $this->get_var('jmid');


    require_once($base->kcfg['basedir'] . 'templates/v5/modules/inventory/inventory_transaction/inventory_transaction.php');        
    $app = new inventory_transaction($base);
    $ok = $app->delete_resep($base, $regpid, $transid, $_SESSION['userdata']->pid, 'boolean');

    if (!$ok)
    {
      die("<script language=\"javascript\">alert('error: {$app->errmsg}')</script>");
    }
		        
        if($from=='not_billed'){
            die('<script language="javascript">'.$alert.'window.location.replace(\'?mod=patient_obat_not_billed&page=consumable&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'\');</script>');
		}
        elseif($from=='rehab')
        {
             die('<script language="javascript">alert("Berhasil Dihapus");window.opener.location.reload();window.close();</script>');
        }
        else{
            /*die('<script language="javascript">window.opener.location.reload();'.$alert.'window.location.replace(\'?mod=patient_obat&page=consumable&tambahan_kasir='.$this->get_var('tambahan_kasir').'&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'\');</script>');*/
						die('<script language="javascript">'.$alert.'window.location.replace(\'?mod=patient_obat_menu&page=consumable&tambahan_kasir='.$this->get_var('tambahan_kasir').'&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'\');</script>');
		}
		
	} /*}}}*/


    //tambahan daily by erik =================================
    //--------------------------------------------------------
    function sub_hapus_resep_daily($base) /*{{{*/
	{
		#$base->db->debug = true;
		$regpid = $this->get_var('regpid');
		$pid 	= $this->get_var('pid');
		$transid = $this->get_var('transid');
        $from = $this->get_var('from');

        $user = $_SESSION['userdata']->pid;
        $time = 'now()';

        # BACKUP PUYER
        $sqlu[] = "INSERT INTO transaksi_daily_puyer_d_backup SELECT *, $user, $time, 'hapus' FROM transaksi_daily_puyer_d WHERE kode_trans = $transid";

        # BACKUP DETAIL
        $sqlu[] = "INSERT INTO transaksi_daily_d_backup SELECT *, $user, $time, 'hapus' FROM transaksi_daily_d WHERE kode_trans = $transid";

        # BACKUP HEADER
        $sqlu[] = "INSERT INTO transaksi_daily_backup SELECT *, $user, $time, 'hapus' FROM transaksi_daily WHERE kode_trans = $transid";		
	
		$sqlu[] = "DELETE FROM transaksi_daily_d WHERE kode_trans=".$transid;
        $sqlu[] = "DELETE FROM note_patient WHERE kode_trans=".$transid;
		$sqlu[] = "DELETE FROM transaksi_daily WHERE kode_trans=".$transid;
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		foreach($sqlu as $k => $v)
		{
			$ok = $base->dbQuery($v);
			if(!$ok)
			{
				$base->db->rollBackTrans();
				$alert = "alert('Hapus Gagal kode resep: '".$kode_resep.");";
				break;
			}
		}		

		if($base->db->debug)
		{
			$base->db->rollBackTrans();
			die('END OF DEBUG');
		}
		
		if($ok)
			$base->db->commitTrans();			
			
		$base->kcfg['soft_error'] = false;
		
        if ( $from == 'newsoap' || $from == 'medication' ) {
            die('<script language="javascript">'.$alert.'window.location.replace(\'index5.php#m/patient/patient_medication/?pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'\');</script>');
        }
        else {
		  die('<script language="javascript">'.$alert.'window.location.replace(\'?mod=patient_daily_dose&page=consumable&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'\');</script>');
        }
		
	} /*}}}*/
    
    function sub_detail_resep_daily($base)/*{{{*/
    {
		$tpl = $base->_get_tpl('detail_resep_daily.html');
		$tpl->defineDynamicBlock('row');
		$trid=$this->get_var('transid');
		$pid=$this->get_var('pid');
		$regpid=$this->get_var('regpid');

		$from_or = $this->get_var('from_or');
		$_SESSION['from_or'] = $from_or;

		$tpl->Assign(array(
		  'PID'    => $pid,
		  'TRID'   => $trid,
		  'REGPID' => $regpid,
		  'SID'    => MYSID,
		));

		$sql="SELECT * FROM transaksi_daily_d a WHERE a.kode_trans='$trid'";
        $rs = $base->dbquery($sql);
		if($rs->EOF && $trid > 0)
		{
			$tpl->assign(array(
			'row'=>'',
			'KOSONG'=>"<tr bgcolor=\"#DEE0E0\"><td align=\"center\" colspan=\"7\">Tidak ada obat yang diresepkan&nbsp;</td></tr>"
			));
		}else{
			$tpl->assign('KOSONG','');
		}
		$no='1';
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row',array(
			'VNO'=>$no,
			'VKODE'=>$rs->fields['kode_brg'],
			'VKODENEW'=>$rs->fields['kode_brg'],
			'VITEM'=>$rs->fields['nama_barang'],
			'VQTY'=>$rs->fields['banyak'],
			'VSAT'=>$rs->fields['kode_satuan'],
			'VFREK'=>$rs->fields['jumlah']
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
			$no++;
		}
		$this->tpl = $tpl;
    }//end detail resep/*}}}*/
    
  function sub_edit_resep_daily($base)/*{{{*/
  {
		$regpid = @intval($this->get_var('regpid',0));
        $pid    = @intval($this->get_var('pid',0));
		$id_resep = @intval($this->get_var('id_resep',0));
		//check kalau2 bill sudah di closed ...
		/*$sql = "SELECT bpid FROM bill_patient_row WHERE bphid=16 AND regpid=$regpid AND bill_id=$id_resep";
		$bpid = $base->dbGetOne($sql);
		if ($bpid != '')
		{
			$this->tpl = $base->getMessagePage('<b><font color="red">ERROR<br> Edit tidak bisa dilakukan<br>Bila nomor tagihan pasien sudah di buat oleh kasir<br>atau pasien sudah melakukan pembayaran</font></b><br><input type="button" class="buttons" value="Tutup" onClick="window.close();">');
			return;
		}*/
        die('<script language="javascript">
        window.location.replace(\'?mod=patient_obat_daily&cmd=resep_daily&regpid='.$regpid.'&pid='.$pid.'&id_resep='.$id_resep.'&'.MYSID.'\');
        </script>');
  }/*}}}*/
 
 
  function sub_get_hargaobat($base)/*{{{*/
  {	
    //NB : pengecekan obat tidak dijamin pada saat insert di jquery
    $regpid      = $this->get_var('regpid'); if(!$regpid) die("Regpid kosong");
    $kode_brg    = $this->get_var('kode_brg');   
    $kode_satuan = $this->get_var('kode_satuan');
    
    $sqlpat      = "select * from regpatient where regpid = $regpid";
	$respat      = $base->dbquery($sqlpat);
    $ifirmid     = $respat->fields['ifirm_id'];
    $rawat_inap  = $respat->fields['is_inpatient'];
	
    //cari kelasnya
	$hcid = $this->get_patient_default_hcid($base,$regpid);	
    if(!$hcid) $hcid = 0;  
                
    if(($ifirmid)&&($ifirmid!="")&&($ifirmid!=null)&&(!empty($ifirmid))){
        //cek ifirm id jika ada atau tidakditemukan atau kosong atau habis kontrak
        $sql = "select count(*) from insurance_firm where ifirm_id = $ifirmid and end_date > now()";
    	$jml = $base->dbGetOne($sql);
        if(($ifirmid!= 0)&&($jml>0))
    	{
            //pasien dijamin
            //cari grup perusahaan FGID nya, init 1 sbg standar group
            $sqlg = "select a.fgid from insurance_firm a, firm_group b where a.fgid=b.fgid and a.ifirm_id = $ifirmid";
    	    $fgid = $base->dbGetOne($sqlg);
            if(!$fgid) $fgid = 1;
        }
        else
        {
            //pasien kaga dijamin
            $fgid = 1;
        }
    }
    else
    {
        //pasien kaga dijamin
        $fgid = 1;
    }
    #$kode_brg = str_replace(" ","",$kode_brg);
    $sqlhst  = "select selling from mst_harga_perusahaan where fgid=1 and hcid=0 and (kode_brg) =('$kode_brg')";
    $hargast = $base->dbGetOne($sqlhst);
    
    $sqlhgk  = "select selling from mst_harga_perusahaan where fgid=$fgid and hcid=$hcid and (kode_brg) = ('$kode_brg')";
    $hargagk = $base->dbGetOne($sqlhgk);
    $valueharga = $hargagk.";".$hargast;

	die($valueharga); 
  }/*}}}*/
     
  //end tambah:::::::::::::::::::::::::::::::::::::::::: 
  
   
    function sub_penggunaan_obat_list_not_billed($base)/*{{{*/
    {
        //if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
        $page = $this->get_var('page');
        $d = new dateparse;
        $tpl = $base->_get_tpl('patient_penggunaan_obat_not_billed.html');
        $tpl->defineDynamicBlock('row');
		$regpid=@intval($this->get_var('regpid'));
		$kode_obat=$this->get_var('kode_obat');
		$nama_obat=$this->get_var('nama_obat');
		$satuan=$this->get_var('satuan');
		$ruang=$this->get_var('ruang');
		$doc_id = $this->get_var('doc_id');
		$penrek = $this->get_var('penrek');
		if($penrek=='') $tpl->assign('none', '');
		else $tpl->assign('none', 'none');
		
		$this->_fill_static_pemakaian($base,$tpl);
        $pid = @intval($this->get_var('pid'));
                
        //cari bilstatus ama is discharge ===========================
        if($regpid){ $addregpid = "AND a.regpid = '$regpid'"; }else{ $addregpid=""; }
        $sqlbd = "SELECT a.bill_status, a.regpid, a.is_discharged,a.is_inpatient
        FROM regpatient a
        WHERE  a.regpid='{$regpid}'";
        $resbd = $base->dbquery($sqlbd);
        $paskon = $resbd->fields['bill_status'];
        $paspul = $resbd->fields['is_discharged'];
        $is_inp = $resbd->fields['is_inpatient'];


                
		//--------data header
        $sql = "SELECT a.*,(select MAX(regpid) from regpatient where pid=a.pid and is_perjanjian ='f')as max_regpid,c.name_real,c.name_marga,c.addr_str,d.name_formal,
        (SELECT nama FROM list_dokter e WHERE e.pid=a.doctor_id) AS nama_dokter,
        (SELECT f.class_name||','||g.room_prefix||g.room_nr||','||h.bed_prefix||h.bed_nr FROM hotel_class f,hotel_room g,hotel_bed h WHERE f.hcid=g.hcid AND g.hrid=h.hrid AND h.hbid=a.current_bed_nr) as namabed
        FROM regpatient a,person c, department d
        WHERE a.regpid='{$regpid}' AND a.pid=c.pid AND a.current_dept_nr=d.did";

        $rs = $base->dbquery($sql);
        if ($rs->EOF)
        {
            $this->tpl = $base->getMessagePage($base->getLang('Data registrasi pasien tidak ditemukan'));
            return;
        }

        $valdados = "";
        if($is_inp=='t')
        {
            if(($paskon==2)&&($paspul=='t'))
            {
                $valdados = "none";
            }
        }
        else
        {
            if($paspul=='t')
            {
                $valdados = "none";
            }
        }
		


        $tpl->assign(array(
            'VALDADOS'  => $valdados,
			'Judul_Baru'	=> $base->getlang('Pemakaian Obat/Alkes/BHP (Tidak Ditagihkan)'),
			'NODEL'     => $base->getlang('Data tidak bisa di delete karena sudah pernah ditransaksikan.\nSilahkan hubungi bagian apotek'),
			'VREGPID'	=> $regpid,
			'penrek'	=> $penrek,
			'VPID'		=> $rs->fields['pid'],
			'NOREG' 	=> $this->get_admit_id($rs->fields['regpid']),
			'VNOREG' 	=> $this->get_medical_record_id($rs->fields['pid']),
			'NAME_UNIT' => $rs->fields['name_formal'],
			'NAME_REAL' => (@intval($rs->fields['pid'])==0)?$rs->fields['nama_bebas']:$rs->fields['name_real'],
			'NAME_FAMILY' => (@intval($rs->fields['pid'])==0)?'':$rs->fields['name_marga'],
			'VALT'		=> $rs->fields['addr_str'],
			'RUANG' 	=> $rs->fields['namabed'],
			'DOCTOR_ID' => $rs->fields['doctor_id'],
			'VKODE_OBAT'=> $kode_obat,
			'VNAMA_OBAT'=> $nama_obat,
			'VJML_OBAT'	=> '',
			'EQ' 		=> $equ,
			'EQCLASS' 	=> $kls,
			'REGPID'	=> $regpid,
			'PID'		=> $this->get_var('pid'),
			'VJUMLAH' 	=> $jml,
			'SID' 		=> MYSID,
			'NAME_DOKTER' => $rs->fields['nama_dokter'],
			'FUNCTION'	=> $base->getLang('Fungsi'),
			'USER' =>$base->getLang('Pengguna'),
            'PAGE'=>$page,
            'VFROM'=> $this->get_var('from'),
            'VJMID'=> $this->get_var('jmid'),
        ));

		//----------- data row

        //data migrasi
        $sql = "SELECT c.oe_tran_serial_no,c.edate,f.pid AS doctor_id,f.nama,
                SUM(a.t_amount) AS jml
                FROM raw_bill2 a 
                    JOIN raw_cm_lkp b 
                        ON (a.charge_master_serial_no=b.charge_master_serial_no  
                        AND b.item_type_serial_no=15)
                    JOIN raw_oetrans c 
                        ON (a.oe_trans_serial_no=c.oe_tran_serial_no)
                    JOIN raw_regp d 
                        ON (c.p_register=d.p_register AND c.p_visitno=d.p_visitno AND c.mrno=d.mrno)
                    LEFT JOIN  raw_doc e 
                        ON (a.doc_serial_no=e.doc_serial_no)
                    LEFT JOIN list_dokter f 
                        ON (e.pid=f.pid)
                WHERE 
                d.regpid=$regpid
                GROUP BY c.oe_tran_serial_no,c.edate,f.pid,f.nama";

        $sql ="SELECT false WHERE 1=2";

        $rsr = $base->dbquery($sql);
        $no  = 1; 
		while(!$rsr->EOF)
		{
			$tpl->assignDynamic('row',array(
			'VNO'		=> $no,
			'DATE'		=> $d->dbtstamp2string(substr($rsr->fields['edate'],0,10)),
			'VNORES'	=> '['.$rsr->fields['oe_tran_serial_no'].']',
			'VDOKTER'	=> $rsr->fields['nama'],
			'VDEP'		=> $rsr->fields['nm_dept'],
			'VRUANGAN'	=> $rsr->fields['nm_ru'],
			'VTOT'		=> $rsr->fields['jml'],
			'TRID'		=> $rsr->fields['oe_tran_serial_no'] * -1
			));
			$tpl->parseConcatDynamic('row');
			$rsr->moveNext();
			$no++;
		}

		//$rs=$base->dbquery("select a.*,b.nama_brg,c.otoritas_d as nama_ruang  from patient_barang a,mst_barang b,mst_otoritas_d c where a.kode_brg=b.kode_brg and c.kode_otoritas_d=a.kode_ruang and a.regpid='$regpid' order by a.pbid");
		$sqlr="SELECT a.*,c.otoritas_d AS nm_ru,get_name(a.create_id) as user,
					(SELECT nama 
                     FROM list_dokter d 
                     WHERE d.pid=a.kode_dr) AS nm_dok,
					(SELECT name_formal 
                     FROM department e 
                     WHERE b.current_dept_nr=e.did) AS nm_dept,
                    (SELECT SUM(e.jumlah) 
                    FROM transaksi_d e 
                    WHERE e.kode_trans=a.kode_trans) AS total_jumlah,
                    h.is_confirmed
                    
		      FROM transaksi a
                    LEFT JOIN (SELECT f.is_confirmed, g.kode_trans
                               FROM bill_patient_row f, transaksi_d g
                               WHERE f.bill_id=g.kode_trans_d  
                                    AND f.is_confirmed='t'                      
                                    AND (f.bphid=40 OR f.bphid=16)
                               LIMIT 1) h
                        ON (h.kode_trans=a.kode_trans)
              ,regpatient b,mst_otoritas_d c
			  WHERE a.not_billed IS TRUE AND
			  		c.kode_otoritas_d=a.kode_gk AND c.kode_otoritas='2' AND c.is_apotek='0' AND a.noreg=b.regpid AND b.regpid='$regpid'";
			$rsr = $base->dbquery($sqlr);
		if($rsr->EOF && $no==1)
		{
			$tpl->assign(array(
												'row'=>'',
												'KOSONG'=>"<tr bgcolor=\"#DEE0E0\"><td align=\"center\" colspan=\"8\">".$base->getLang('Data Tidak ditemukan')."&nbsp;</td></tr>"
														));
		}else{
			$tpl->assign('KOSONG','');
			//echo "tesah";
		}
		//$no='1';
		while(!$rsr->EOF)
		{
		    if ($rsr->fields["is_confirmed"] == "t")
            {
                $is_confirm = "yes";
            }                    
            else
            {
                $is_confirm = "no";
            }
              
          
			$edit  = '<a href="javascript:;" onclick="edit_row(\''.$rsr->fields['kode_trans'].'\', this, \'edit\');"><img src="images/icon/note.gif" border=0></a>';
			$hapus = '<a  href="javascript:;" onclick="delete_row(\''.$rsr->fields['kode_trans'].'\', this, \'del\');"><img src="images/cancel_admission.gif" border=0></a>';
            $tpl->assignDynamic('row',array(
			'VNO'		=> $no,
			'DATE'		=> $d->dbtstamp2string(substr($rsr->fields['tanggal'],0,10)),
			'VNORES'	=> "[".$rsr->fields['no_resep']."]",
			'VDOKTER'	=> $rsr->fields['nm_dok'],
			'VDEP'		=> $rsr->fields['nm_dept'],
			'VRUANGAN'	=> $rsr->fields['nm_ru'],
			'VTOT'		=> $rsr->fields['total_jumlah'],
			'TRID'		=> $rsr->fields['kode_trans'],
			'VFUNC'		=> $edit." &nbsp; ".$hapus,
			'VUSER'		=> $rsr->fields['user'],
            'ROWID'		=> $rsr->fields['kode_trans'],
            'ISCONFM'   => "yes",//$is_confirm,
            
            'LOCATIONDETAIL'  => '?mod=patient_obat&cmd=detail_resep&transid='.$rsr->fields['kode_trans'].'&pid='.$this->get_var('pid').'&regpid='.$regpid.'&'.MYSID,
            'LOCATIONEDIT'    => '?mod=patient_obat&cmd=edit_resep_not_billed&id_resep='.$rsr->fields['kode_trans'].'&pid='.$this->get_var('pid').'&regpid='.$regpid.'&'.MYSID,
            'LOCATIONDEL'     => '?mod=patient_obat&cmd=hapus_resep&from=not_billed&transid='.$rsr->fields['kode_trans'].'&pid='.$this->get_var('pid').'&regpid='.$regpid.'&'.MYSID,
			));
			$tpl->parseConcatDynamic('row');
			$rsr->moveNext();
			$no++;
		}

		$this->get_data_insert($base,$tpl,$regpid,$kode_obat,$satuan,$doc_id,$ruang);    
    if($this->get_var('from')=='rehab')
    return $tpl;
    else
    $this->tpl = $tpl;
  }/*}}}*/
  
	function sub_resep_baru_not_billed_old($base)/*{{{*/   
  	{    
		$regpid	    = $this->get_var('regpid',-1);
        $rawat_inap = $base->dbGetOne("SELECT is_inpatient FROM regpatient WHERE regpid=$regpid");
        $tpl        = $base->_get_tpl('resep_baru_not_billed.html');
		$tpl->defineDynamicBlock('row');
        //$base->db->debug =true;	
		// bill sudah confirm
		if($this->is_orderable($base,$regpid)==false)
		{
			$tpl->assign(array(
                  'VMSG'     => '<h1><center><br><br><font color=red>'.$this->error_message($base,1).'</font><br><br></center></h1>',
                  'VDISPLAY' => 'style="display:none"',
                  'DISABLE1' => 'onload="return disable_form(document.all);"',
                  'DISABLE'  => 'disabled',
                  'HIDE'     => 'display: none;'
            ));
		}
		else
		{
			$tpl->assign(array(
                  'VMSG'     => '',
                  'VDISPLAY' => '',
                  'DISABLE1' => '',
                  'DISABLE'  => '',
                  'HIDE'     => ''
            ));
		}
        
		$tpl->assign('Anda_Tidak_Bisa_Input_Data_Untuk_Registrasi_Pasien_yang_Lalu' , $base->getLang('Anda tidak bisa input data untuk registrasi pasien yang lalu'));
		$errmsg	 = $this->page_msg;
		$numitem = 0;
		$pid	 = $this->get_var('pid');
		$trid	 = $this->get_var('id_resep');
		
		//$trans_date = $base->dbgetone("SELECT to_char(tanggal,'YYYY-MM-DD HH24:MI:SS') FROM transaksi WHERE kode_trans='$trid'");
		$tpl->assign(array(
		'VTRANSDATE' => $trans_date,
		));
		$kode_gk	= $this->get_var('kode_gk');
		$ifirmid=$base->dbGetOne("SELECT ifirm_id  FROM regpatient WHERE regpid='$regpid'");
		//cari tuslah ...
		$std_tuslah = $this->get_tuslah($base);
   
    	if (($this->get_var('inp') == '') && ($this->get_var('pesan')==''))
		{
            $_SESSION['input_res'] = array();
            if ($trid == '') { 
                //add
                $tpl->assign('row','');
            }
		    else 
			{ 
                //edit   
				$trans_date = $base->dbgetone("SELECT to_char(tanggal,'YYYY-MM-DD HH24:MI:SS') FROM transaksi WHERE kode_trans='$trid'");
				$tpl->assign(array(
				'VTRANSDATE' => $trans_date,
				));
				$sql = "SELECT a.*,b.nama_brg, false as is_confirmed, 0 as bill_id 
                        FROM transaksi_d a 
                             ,mst_barang b 
                        WHERE a.kode_brg=b.kode_brg 
                          AND a.kode_trans='$trid'";
    			$rs = $base->dbquery($sql);
    			if (!$rs->EOF){$kode_gk = $base->dbGetOne("SELECT kode_gk FROM transaksi WHERE kode_trans='$trid'");}
    			while (!$rs->EOF)
				{
					if ($rs->fields["is_confirmed"] == "t")
                    {
                        $is_confirm = "yes";
                    }                    
                    else
                    {
                        $is_confirm = "no";
                    }
  				    $data = array();
					$jumlah = $rs->fields['jumlah'];
					if ($jumlah < 0) $jumlah = 0;
					$data['ktd'] 			= $rs->fields['kode_trans_d'];
                    $data['is_confirmed'] 	= $is_confirm;
                    $data['rowid']          = $rs->fields['bill_id'];
					$data['kode_brg']    	= $rs->fields['kode_brg'];
					$data['kode_brg_asli']  = $rs->fields['kode_brg'];
					$data['banyak']      	= $rs->fields['banyak'];
					$data['signa']      	= $rs->fields['signa'];
					$data['kode_satuan'] 	= $rs->fields['kode_satuan'];
					$data['nama_brg']    	= $rs->fields['nama_brg'];
					$data['harga_satuan']   = $rs->fields['harga_satuan'];
                    $data['is_dijamin']     = $rs->fields['is_dijamin'];
					$data['jumlah']      	= $jumlah;
					$data['tuslah']      	= $std_tuslah;
					$data['exp_date']       = $rs->fields['exp_date'];
					$data['kode_supp']      = $rs->fields['kode_supp'];
					$_SESSION['input_res'][] = $data;
					$rs->moveNext();
        		}// end while
      		}// end if $trid
        }
        else
        {
            //remove data list
            if ($this->get_var('inp') == 'remove')
			{
    			$sql = "SELECT bpid FROM bill_patient_row WHERE bphid=16 AND regpid=$regpid AND bill_id=".$this->get_var('ktd',-1);//echo $sql;
    			$cek = $base->dbGetOne($sql);
    			if ($cek != '')
    			{
    				$pesan = "".$base->getLang('Edit tidak bisa dilakukan')."\\n".$base->getLang('
    				Bila nomor tagihan pasien sudah di buat oleh kasir')."\\n".$base->getLang('atau pasien sudah melakukan pembayaran')."";
    				die("<script language='javascript'>window.alert('".$pesan."');document.location='?mod=patient_obat&cmd=edit_resep&pid=".$pid.
    				"&regpid=".$regpid."&id_resep=".$this->get_var('id_resep')."&".MYSID."';</script>");
    			}
				$num = @intval($this->get_var('num'));
				if (is_array($_SESSION['input_res']))
				{
					$_SESSION['input_res'][$num] = '';
					unset($_SESSION['input_res'][$num]);
				}
            }
            //insert data list
            elseif ($this->get_var('pesan') == '')
            {
      	        $kode_brg     = $this->get_var('kode_brg');
                $stokada      = $this->get_var('jmlitem');
                $kode_satuan  = $this->get_var('kode_satuan');
                $kode_sat_def = $this->get_var('kode_satuan_default');
                $isi_kecil    = $base->dbGetOne("SELECT get_isikecil('".$kode_brg."','".$kode_satuan."')");
                
    			$data = array();
    			$data['kode_brg']        = $kode_brg;
    			$data['kode_brg_asli']   = $this->get_var('kode_brg_asli');
    			$data['banyak']          = @floatval($this->get_var('banyak',0));
                $data['banyak_konversi'] = $data['banyak'] * $isi_kecil;
    			$data['kode_satuan']     = $kode_satuan;
    			$data['signa']           = $this->get_var('signa');
    			
                //data barang
    			$sqld = "SELECT nama_brg,harga_jual,get_convert_satuan({$data['banyak']},'{$data['kode_brg']}','{$data['kode_satuan']}',
    					kode_satuan)*harga_jual AS jumlah_total FROM mst_barang WHERE kode_brg='{$data['kode_brg']}'";
    			$rsd  = $base->dbquery($sqld);
    			
                //init new value to session
    			$data['nama_brg']      = $rsd->fields['nama_brg'];
                $data['harga_satuan']  = $this->get_var('harga_perusahaan');//$this->_get_hargaobat($base,$data['kode_brg'],$data['kode_satuan'],$ifirmid,$rawat_inap,$regpid);
                if ($data['nama_brg'] == '') $errmsg = '\nError: Item '.$data['kode_brg'].' not found.';
    			if ($data['banyak'] <= 0) $errmsg .= '\nError: Amount must be positive.';
    			$data['jumlah']		   = round(@floatval($this->get_var('banyak',0))*$data['harga_satuan'],0);//$rsd->fields['jumlah_total'];
    			$data['tuslah']        = $std_tuslah;
                $data['is_dijamin']    = $this->get_var('is_dijamin_input');
    			$regpid                = @intval($this->get_var('regpid',-1));
    			$doctor_id             = @intval($this->get_var('doctor_id',-1));
                if ($errmsg == '') //valid
    	        {
    				//check if same regpid and kode_brg and kode_satuan is exists
         			$total =$data['banyak_konversi'];
                    foreach ($_SESSION['input_res'] as $k=>$v)
         			{
         			    if (($v['regpid'] == $data['regpid']) && ($v['kode_brg'] == $data['kode_brg']))
    			   		{
    			   		    $total = $total + $_SESSION['input_res'][$k]['banyak_konversi'];
                        }    
                    }
                    
                    if($total <= $stokada)
                    {
                        $found = false;
                        foreach ($_SESSION['input_res'] as $k=>$v)
             			{
        			   		if (($v['regpid'] == $data['regpid']) && ($v['kode_brg'] == $data['kode_brg']) && ($v['kode_satuan'] == $data['kode_satuan']))
        			   		{
                                $found = true;
                                $_SESSION['input_res'][$k]['banyak'] += $data['banyak'];
                                $_SESSION['input_res'][$k]['banyak_konversi'] += $data['banyak_konversi'];
                                $_SESSION['input_res'][$k]['jumlah'] += $data['jumlah'];
                                break;
                            }
         			    }
                        if (!$found)
             			{//add to session
    				        $_SESSION['input_res'][] = $data;
                        }
                    }
                    else
                    {
                        echo "<script>alert('".$base->getLang('Stok tidak mencukupi, jumlah tersedia ').$stokada." ".$kode_sat_def."')</script>";
                    }
				}
            }
        }// end if get_var('inp')

        if (isset($_SESSION['input_res']))
        {
            //loop through session data
            $j = 0;
            if (is_array($_SESSION['input_res']))
            foreach ($_SESSION['input_res'] as $k=>$v)
            {
                $j++;
        		$numitem++;
                $VPAS = $VNORM = '';
                if ($v['pid'])
                {
                    $VNORM = $this->get_medical_record_id($v['pid']);
                    $VPAS = '<a href="?mod=patient_select&pid='.$v['pid'].'&cmd=view_detail&'.MYSID.'">
                             <img src="images/icon/'.$this->get_sex_image($v['sex']).'" alt="'.
                    $this->get_sex($v['sex']).'" border="0" >'.$v['nama_pasien'].'</a>';
                }
                $v['harga_satuan'] = ($v['harga_satuan']==NULL)?0:$v['harga_satuan'];
        		$tpl->assignDynamic('row', array(
                'ROWID'     => $v['rowid'],
                'ISCONFM'   => $v['is_confirmed'],
                'VKTD'		=> $v['ktd'],
    			'VNORM'		=> $j,
    			'VPAS'		=> $VPAS,
    			'VKODE'   	=> $v['kode_brg'],
    			'VKODEASLI' => $v['kode_brg_asli'],
    			'VITEM'   	=> $v['nama_brg'],
    			'VJUMLAH' 	=> $v['banyak'],
    			'VHARGA'	=> $v['harga_satuan'],
                'ISDIJAMIN' => $v['is_dijamin'],
    			'VSUB'		=> round($v['harga_satuan'] * $v['banyak'],0),
    			'VNUM'    	=> $k,
    			'VSAT'    	=> $v['kode_satuan']
            	));
            	$tpl->parseConcatDynamic('row');
    			$jml=round($v['harga_satuan'] * $v['banyak'],0);
    			$tot=$tot + intval($jml);
            }
            if (count($_SESSION['input_res']) == 0){$tpl->assign('row','');}
        }
        $jml_tuslah = $std_tuslah * $numitem;
    	//$sql = "SELECT a.otoritas_d,a.kode_otoritas_d FROM mst_otoritas_d a WHERE a.is_apotek='0' AND kode_otoritas='2' order by otoritas_d asc ";
        $_gudang_person = $base->dbgetOne("SELECT gudang FROM web_users WHERE pid = ".$_SESSION['userdata']->pid);
        $_gudang_person_arr = ($_gudang_person != '') ? unserialize($_gudang_person) : array();
        $_gudang_person_in = implode(',', $_gudang_person_arr);
        if($_SESSION['userdata']->is_admin == 't') // admin
          $_addsql = "";
        else
          $_addsql = ($_gudang_person_in != '') ? " AND a.kode_otoritas_d IN (".$_gudang_person_in.") " : " AND 1=2"; 
   	    
         $sql = "SELECT a.otoritas_d,a.kode_otoritas_d FROM mst_otoritas_d a 
              WHERE a.is_apotek='0' AND kode_otoritas='2' {$_addsql} order by otoritas_d asc ";
        $rs  = $base->dbquery($sql);
        //only on gb
        $sql = "SELECT nama,pid FROM list_dokter";
        $rss = $base->dbquery($sql);
        //nomor resep
        $is_rawatinap = false;
        $tipe_admit = $this->get_admit_type($base,$regpid);
        if ($tipe_admit == 0) $is_rawatinap = true;
    	$dok = trim($this->get_var('dr_id'))!=''?$this->get_var('dr_id'):$base->dbGetOne("SELECT doctor_id  FROM regpatient WHERE regpid='$regpid'");
        $tpl->assign(array(
        'NOJAMIN'			=> $base->getLang('tidak dijamin oleh perusahaan.\nYakin proses akan tetap dilakukan?'),
        'NOHARGA'           => $base->getLang('belum memiliki harga sesuai group dan kelasnya.\nApakah transaksi akan diteruskan dengan memakai harga standar?'),
        'NOSTANDAR'         => $base->getLang('belum memiliki harga standar sesuai kelasnya.\nTambah data gagal'),
        'NOCUKUP'			=> $base->getLang('Jumlah tidak mencukupi, jumlah tersedia'),
        'CDEL'				=> $base->getLang('Yakin akan meremove data?'),
    	'TITLE'				=> $base->getLang('Pemakaian Obat dan Alkes di Ruangan <strong>[NOT BILLED]</strong>'),
		'LIST'				=> $base->getLang('Pemakaian Obat dan Alkes di Ruangan'),
		'TGL'				=> $base->getLang('Tanggal'),
		'PASIEN'			=> $base->getlang('Nama Pasien'),
		'NOREG'				=> $base->getlang('No Registrasi'),
		'DOK'				=> $base->getLang('Dokter'),
		'NORES'				=> $base->getLang('No Kode Resep'),
		'RUANG'				=> $base->getLang('Ruangan Pemakaian Obat dan Alkes'),
		'simpan_data'		=> $base->getLang('simpan'),
		'Kode_Item'			=> $base->getLang('kode item'),
		'nama_Item'			=> $base->getLang('nama item'),
		'Pilihan_Item'		=> $base->getLang('pilihan item'),
		'Harga'				=> $base->getLang('harga'),
		'Jumlah'			=> $base->getLang('jumlah'),
		'Satuan'			=> $base->getLang('satuan'),
		'Satuan_tes'		=> $base->getLang('Satuan tes'),
		'Tutup'				=> $base->getLang('tutup'),
		'SID'				=> MYSID,
		'NAMA_OBAT'		    => $base->getLang('Nama Obat'),
		'KODE_OBAT'		    => $base->getLang('Kode Obat'),
		'List_Resep_Baru'	=> $base->getLang('List resep baru'),
		'Nama_Item'		    => $base->getLang('NAMA ITEM'),
		'JUMLAH'			=> $base->getLang('Jumlah'),
		'NAMA'			    => $base->getLang('Nama Pasien'),
		'SAT'				=> $base->getLang('Satuan'),
		'KET'				=> $base->getLang('Keterangan'),
		'INSERT'			=> $base->getLang('Insert To List'),
		'Anda_tidak_boleh_input_resep_untuk_pasien_yang_sudah_keluar'=>$base->getLang('anda tidak boleh input pasien yang sudah keluar'),
		'Jumlah_tidak_mencukupi,jumlah_tersedia'=>$base->getLang('Jumlah tidak mencukupi,jumlah_tersedia'),
		'VRUANG'    => $rs->getMenu2('kode_gk',$kode_gk,true,false,0,'class="textbox" id="kode_gk" onChange="window.location.replace(\'?mod=patient_obat&cmd=resep_baru_not_billed&regpid='.$regpid.'&pid='.$pid.'&kode_gk=\'+this.options[this.selectedIndex].value+\'&ooid='.$this->get_var('ooid').'&from_or='.$this->get_var('from_or').'&tambahan_kasir='.$this->get_var('tambahan_kasir', $this->get_var('tkasir')).'&'.MYSID.'\')"'),
		'VDOK'		=> $rss->getMenu2('dr_id',$dok,false,false,0,'class="textbox"'),
		'VKET'		=> $this->get_var('keterangan'),
		'VNORES'	=> $this->get_next_noresep($base,$is_rawatinap),
		'NORM'		=> $base->getLang('No RM'),
		'VPASIEN'	=> $base->dbGetOne("SELECT (coalesce(name_real,'')||' '||coalesce(name_marga,'')) as nama FROM person WHERE pid='$pid'"),
		'ERR'		=> $errmsg,
		'NUMVAL'	=> $numitem,
		'VTOT'		=> round($tot,2),
		'VREGPID'	=> $regpid,
		'VREGPIDNEW'=> $base->dbGetOne("SELECT no_reg FROM regpatient WHERE regpid='$regpid'"),
		'VPID'		=> $pid,
		'GK'		=> $base->getLang('Gudang Asal'),
		'OOID'		=> $this->get_var('ooid'),
		'FROM_OR'	=> $this->get_var('from_or'),
		'VTUSLAH'   => $jml_tuslah,
		'VTOTAL'    => round($tot+$jml_tuslah,2),
		'tambahan_kasir' => $this->get_var('tambahan_kasir', $this->get_var('tkasir', $this->get_var('penrek'))),
		'VPENREK'		 => $this->get_var('penrek'),
		'tkasir' 	=> $this->get_var('tkasir'),
        ));

        $sql = "SELECT satuan,kode_satuan FROM mst_satuan";
        $rs  = $base->dbquery($sql);
    	$kd_br = $this->get_var('kd_br');
    	$sql_nm_br = "SELECT b.nama_brg FROM stok_gudang_kecil a,mst_barang b WHERE a.isold='f' and a.kode_brg=b.kode_brg and a.kode_gk='$kode_gk'
				and b.kode_brg='$kd_br' and date(now())<= date(a.exp_date)";
        $tpl->assign(array(
	  	'VITEM_NAME'=> ($kd_br)?$exist=$base->dbGetOne($sql_nm_br):'',
	  	'VITEM_KODE'=> ($exist!='')?$kd_br:'',
		'VITEM_KODE_ASLI'=> '',
	  	'VDISP'		=> ($exist!='')?'':'none',	  
	  	'JAVA'		=> ($exist=='' && $this->get_var('findItem')=='t')?"window.alert('Item tidak tersedia');":'',
      	'CBSAT'   	=> $rs->getMenu2('kode_satuan','',false,false,0,'class="textbox" id="kode_satuan"'),
      	'TRID'    	=> $this->get_var('id_resep'),
    	));				

        //cek bila pasien sdh keluar
        if ($regpid == '') $regpid = -1;
        $sql = "SELECT is_discharged FROM regpatient WHERE regpid=$regpid";
        $cek = $base->dbGetOne($sql);
        if (($cek == 't') && ($this->get_var('cmd') == 'resep_baru') && ($this->get_var('ktd') == ''))
        	{$tpl->assign('JAVA','disable_submit();window.close();');}
       	$this->tpl = $tpl;       
    }//end resep baru/*}}}*/
	
	//merubah sistem pencarian itemnya dari yg old
	function sub_resep_baru_not_billed($base)/*{{{*/   
  	{    
        $page = $this->get_var('page');
		$regpid	    = $this->get_var('regpid',-1);
        $from = $this->get_var('from');
        $jmid = $this->get_var('jmid');

        $this->check_login($base, $regpid, true);

        $rawat_inap = $base->dbGetOne("SELECT is_inpatient FROM regpatient WHERE regpid=$regpid");
        $tpl        = $base->_get_tpl('resep_baru_not_billed.html');
		$tpl->defineDynamicBlock('row');
        #$base->db->debug =true;	
		// bill sudah confirm
		if($this->is_orderable($base,$regpid)==false)
		{
			$tpl->assign(array(
                  'VMSG'     => '<h1><center><br><br><font color=red>'.$this->error_message($base,1).'</font><br><br></center></h1>',
                  'VDISPLAY' => 'style="display:none"',
                  'DISABLE1' => 'onload="return disable_form(document.all);"',
                  'DISABLE'  => 'disabled',
                  'HIDE'     => 'display: none;'
            ));
		}
		else
		{
			$tpl->assign(array(
                  'VMSG'     => '',
                  'VDISPLAY' => '',
                  'DISABLE1' => '',
                  'DISABLE'  => '',
                  'HIDE'     => ''
            ));
		}
        
		$tpl->assign('Anda_Tidak_Bisa_Input_Data_Untuk_Registrasi_Pasien_yang_Lalu' , $base->getLang('Anda tidak bisa input data untuk registrasi pasien yang lalu'));
		$errmsg	 = $this->page_msg;
		$numitem = 0;
		$pid	 = $this->get_var('pid',0);
		$trid	 = $this->get_var('id_resep');
		
		//$trans_date = $base->dbgetone("SELECT to_char(tanggal,'YYYY-MM-DD HH24:MI:SS') FROM transaksi WHERE kode_trans='$trid'");
		$tpl->assign(array(
		'VTRANSDATE' => $trans_date,
		));
		$kode_gk	= $this->get_var('kode_gk');
		$ifirmid=$base->dbGetOne("SELECT ifirm_id  FROM regpatient WHERE regpid='$regpid'");
		//cari tuslah ...
		$std_tuslah = $this->get_tuslah($base);
   
    	if (($this->get_var('inp') == '') && ($this->get_var('pesan')==''))
		{			
            $_SESSION['input_res'] = array();
            if ($trid == '') { 
                //add
                $tpl->assign('row','');
            }
		    else 
			{ 
                //edit   
				$noresep = $base->dbGetOne("SELECT no_resep FROM transaksi Where kode_trans='$trid'");
				$trans_date = $base->dbgetone("SELECT to_char(tanggal,'YYYY-MM-DD HH24:MI:SS') FROM transaksi WHERE kode_trans='$trid'");
				$tpl->assign(array(
				'VTRANSDATE' => $trans_date,
				));
				$sql = "SELECT a.*,b.nama_brg, false as is_confirmed, 0 as bill_id 
                        FROM transaksi_d a 
                             ,mst_barang b 
                        WHERE a.kode_brg=b.kode_brg 
                          AND a.kode_trans='$trid'";
    			$rs = $base->dbquery($sql);
    			if (!$rs->EOF){
					$kode_gk = $base->dbGetOne("SELECT kode_gk FROM transaksi WHERE kode_trans='$trid'");
				}
    			while (!$rs->EOF)
				{
					if ($rs->fields["is_confirmed"] == "t")
                    {
                        $is_confirm = "yes";
                    }                    
                    else
                    {
                        $is_confirm = "no";
                    }
					
					$jumlah = $rs->fields['jumlah'];
					if ($jumlah < 0) $jumlah = 0;
										
  				    $tpl->assignDynamic('row', array(
						'ROWID'     => $rs->fields['bill_id'],
						'ISCONFM'   => $is_confirm,
						'VKTD'		=> $rs->fields['kode_trans_d'],
						'VNORM'		=> $no++,
						'VKODE_BRG'   	=> $rs->fields['kode_brg'],
						'VKODEASLI' => $rs->fields['kode_brg'],
						'VNAMA_BRG'   	=> $rs->fields['nama_brg'],
						'VJUMLAH' 	=> str_replace('.00','',$rs->fields['banyak']),
						'VHARGA'	=> $rs->fields['harga_satuan'],
						'ISDIJAMIN' => $rs->fields['is_dijamin'],
						'VSUB'		=> round($rs->fields['harga_satuan'] * $rs->fields['banyak'],0),
						'VSAT'    	=> $rs->fields['kode_satuan'],
					));
					$tpl->parseConcatDynamic('row');
					$rs->moveNext();
        		}// end while
      		}// end if $trid
        }
        else
        {
            //remove data list
            if ($this->get_var('inp') == 'remove')
			{
    			$sql = "SELECT bpid FROM bill_patient_row WHERE bphid=16 AND regpid=$regpid AND bill_id=".$this->get_var('ktd',-1);//echo $sql;
    			$cek = $base->dbGetOne($sql);
    			if ($cek != '')
    			{
    				$pesan = "".$base->getLang('Edit tidak bisa dilakukan')."\\n".$base->getLang('
    				Bila nomor tagihan pasien sudah di buat oleh kasir')."\\n".$base->getLang('atau pasien sudah melakukan pembayaran')."";
    				die("<script language='javascript'>window.alert('".$pesan."');document.location='?mod=patient_obat&cmd=edit_resep&pid=".$pid.
    				"&regpid=".$regpid."&id_resep=".$this->get_var('id_resep')."&".MYSID."';</script>");
    			}
				$num = @intval($this->get_var('num'));
				if (is_array($_SESSION['input_res']))
				{
					$_SESSION['input_res'][$num] = '';
					unset($_SESSION['input_res'][$num]);
				}
            }
            //insert data list
            elseif ($this->get_var('pesan') == '')
            {
      	        $kode_brg     = $this->get_var('kode_brg');
                $stokada      = $this->get_var('jmlitem');
                $kode_satuan  = $this->get_var('kode_satuan');
                $kode_sat_def = $this->get_var('kode_satuan_default');
                $isi_kecil    = $base->dbGetOne("SELECT get_isikecil('".$kode_brg."','".$kode_satuan."')");
                
    			$data = array();
    			$data['kode_brg']        = $kode_brg;
    			$data['kode_brg_asli']   = $this->get_var('kode_brg_asli');
    			$data['banyak']          = @floatval($this->get_var('banyak',0));
                $data['banyak_konversi'] = $data['banyak'] * $isi_kecil;
    			$data['kode_satuan']     = $kode_satuan;
    			$data['signa']           = $this->get_var('signa');
    			
                //data barang
    			$sqld = "SELECT nama_brg,harga_jual,get_convert_satuan({$data['banyak']},'{$data['kode_brg']}','{$data['kode_satuan']}',
    					kode_satuan)*harga_jual AS jumlah_total FROM mst_barang WHERE kode_brg='{$data['kode_brg']}'";
    			$rsd  = $base->dbquery($sqld);
    			
                //init new value to session
    			$data['nama_brg']      = $rsd->fields['nama_brg'];
                $data['harga_satuan']  = $this->get_var('harga_perusahaan');//$this->_get_hargaobat($base,$data['kode_brg'],$data['kode_satuan'],$ifirmid,$rawat_inap,$regpid);
                if ($data['nama_brg'] == '') $errmsg = '\nError: Item '.$data['kode_brg'].' not found.';
    			if ($data['banyak'] <= 0) $errmsg .= '\nError: Amount must be positive.';
    			$data['jumlah']		   = round(@floatval($this->get_var('banyak',0))*$data['harga_satuan'],0);//$rsd->fields['jumlah_total'];
    			$data['tuslah']        = $std_tuslah;
                $data['is_dijamin']    = $this->get_var('is_dijamin_input');
    			$regpid                = @intval($this->get_var('regpid',-1));
    			$doctor_id             = @intval($this->get_var('doctor_id',-1));
                if ($errmsg == '') //valid
    	        {
    				//check if same regpid and kode_brg and kode_satuan is exists
         			$total =$data['banyak_konversi'];
                    foreach ($_SESSION['input_res'] as $k=>$v)
         			{
         			    if (($v['regpid'] == $data['regpid']) && ($v['kode_brg'] == $data['kode_brg']))
    			   		{
    			   		    $total = $total + $_SESSION['input_res'][$k]['banyak_konversi'];
                        }    
                    }
                    
                    if($total <= $stokada)
                    {
                        $found = false;
                        foreach ($_SESSION['input_res'] as $k=>$v)
             			{
        			   		if (($v['regpid'] == $data['regpid']) && ($v['kode_brg'] == $data['kode_brg']) && ($v['kode_satuan'] == $data['kode_satuan']))
        			   		{
                                $found = true;
                                $_SESSION['input_res'][$k]['banyak'] += $data['banyak'];
                                $_SESSION['input_res'][$k]['banyak_konversi'] += $data['banyak_konversi'];
                                $_SESSION['input_res'][$k]['jumlah'] += $data['jumlah'];
                                break;
                            }
         			    }
                        if (!$found)
             			{//add to session
    				        $_SESSION['input_res'][] = $data;
                        }
                    }
                    else
                    {
                        echo "<script>alert('".$base->getLang('Stok tidak mencukupi, jumlah tersedia ').$stokada." ".$kode_sat_def."')</script>";
                    }
				}
            }
        }// end if get_var('inp')
		
        $jml_tuslah = $std_tuslah * $numitem;
    	//$sql = "SELECT a.otoritas_d,a.kode_otoritas_d FROM mst_otoritas_d a WHERE a.is_apotek='0' AND kode_otoritas='2' order by otoritas_d asc ";
        $_gudang_person = $base->dbgetOne("SELECT gudang FROM web_users WHERE pid = ".$_SESSION['userdata']->pid);
        $_gudang_person_arr = ($_gudang_person != '') ? unserialize($_gudang_person) : array();
        $_gudang_person_in = implode(',', $_gudang_person_arr);

        //$_gudang_person_arr = $base->dbGetOne("SELECT ARRAY(SELECT a.kode_gk FROM mst_gudang_poli a, regpatient b WHERE a.did = b.current_dept_nr AND b.regpid = $regpid)");
        //$_gudang_person_in = trim($_gudang_person_arr, '{}"');

        if($_SESSION['userdata']->is_admin == 't') // admin
          $_addsql = "";
        else
          $_addsql = ($_gudang_person_in != '') ? " AND a.kode_otoritas_d IN (".$_gudang_person_in.") " : " AND 1=2"; 
   	    
        $sql = "SELECT a.otoritas_d,a.kode_otoritas_d FROM mst_otoritas_d a 
              WHERE /*a.is_apotek IN ('0', '1') AND kode_otoritas IN ('2', '6')*/
              a.is_apotek = '0' AND a.kode_otoritas = '2'
               {$_addsql} order by otoritas_d asc ";
        $rs  = $base->dbquery($sql);
        //only on gb
        $sql = "SELECT nama,pid FROM list_dokter";
        $rss = $base->dbquery($sql);
        //nomor resep
        $is_rawatinap = false;
        $tipe_admit = $this->get_admit_type($base,$regpid);
        if ($tipe_admit == 0) $is_rawatinap = true;
    	$dok = trim($this->get_var('dr_id'))!=''?$this->get_var('dr_id'):$base->dbGetOne("SELECT doctor_id  FROM regpatient WHERE regpid='$regpid'");
        $tpl->assign(array(
        'NOJAMIN'			=> $base->getLang('tidak dijamin oleh perusahaan.\nYakin proses akan tetap dilakukan?'),
        'NOHARGA'           => $base->getLang('belum memiliki harga sesuai group dan kelasnya.\nApakah transaksi akan diteruskan dengan memakai harga standar?'),
        'NOSTANDAR'         => $base->getLang('belum memiliki harga standar sesuai kelasnya.\nTambah data gagal'),
        'NOCUKUP'			=> $base->getLang('Jumlah tidak mencukupi, jumlah tersedia'),
        'CDEL'				=> $base->getLang('Yakin akan meremove data?'),
    	'TITLE'				=> $base->getLang('Pemakaian Obat dan Alkes di Ruangan <strong>[TIDAK DITAGIHKAN]</strong>'),
		'LIST'				=> $base->getLang('Pemakaian Obat dan Alkes di Ruangan'),
		'TGL'				=> $base->getLang('Tanggal'),
		'PASIEN'			=> $base->getlang('Nama Pasien'),
		'NOREG'				=> $base->getlang('No Pendaftaran'),
		'DOK'				=> $base->getLang('Dokter'),
		'NORES'				=> $base->getLang('No Kode Resep'),
		'RUANG'				=> $base->getLang('Ruangan Pemakaian Obat dan Alkes'),
		'simpan_data'		=> $base->getLang('simpan'),
		'Kode_Item'			=> $base->getLang('kode item'),
		'nama_Item'			=> $base->getLang('nama item'),
		'Pilihan_Item'		=> $base->getLang('pilihan item'),
		'Harga'				=> $base->getLang('harga'),
		'Jumlah'			=> $base->getLang('jumlah'),
		'Satuan'			=> $base->getLang('satuan'),
		'Satuan_tes'		=> $base->getLang('Satuan tes'),
		'Tutup'				=> $base->getLang('tutup'),
		'SID'				=> MYSID,
		'NAMA_OBAT'		    => $base->getLang('Nama Obat'),
		'KODE_OBAT'		    => $base->getLang('Kode Obat'),
		'List_Resep_Baru'	=> $base->getLang('List resep baru'),
		'Nama_Item'		    => $base->getLang('NAMA ITEM'),
		'JUMLAH'			=> $base->getLang('Jumlah'),
		'NAMA'			    => $base->getLang('Nama Pasien'),
		'SAT'				=> $base->getLang('Satuan'),
		'KET'				=> $base->getLang('Keterangan'),
		'INSERT'			=> $base->getLang('Insert To List'),
		'Anda_tidak_boleh_input_resep_untuk_pasien_yang_sudah_keluar'=>$base->getLang('anda tidak boleh input pasien yang sudah keluar'),
		'Jumlah_tidak_mencukupi,jumlah_tersedia'=>$base->getLang('Jumlah tidak mencukupi,jumlah_tersedia'),
		'VRUANG'    => $rs->getMenu2('kode_gk',$kode_gk,true,false,0,'class="textbox" id="kode_gk" onChange="window.location.replace(\'?mod=patient_obat&cmd=resep_baru_not_billed&page='.$page.'&from='.$this->get_var('from').'&regpid='.$regpid.'&pid='.$pid.'&kode_gk=\'+this.options[this.selectedIndex].value+\'&ooid='.$this->get_var('ooid').'&from_or='.$this->get_var('from_or').'&tambahan_kasir='.$this->get_var('tambahan_kasir', $this->get_var('tkasir')).'&'.MYSID.'\')"'),
		'VDOK'		=> $rss->getMenu2('dr_id',$dok,false,false,0,'class="textbox"'),
		'VKET'		=> $this->get_var('keterangan'),
		// 'VNORES'	=> ($trid == '' )?$this->get_next_noresep($base,$is_rawatinap) : $noresep,
        #'VNORES'    => $trid == '' ? $this->_get_next_noresep($base, $regpid) : $noresep,
        'VNORES'    => $trid == '' ? $this->get_no_resep_rev($base, 'f', $kode_gk) : $noresep,
		'NORM'		=> $base->getLang('No RM'),
		'Pemakaian_Obat'		=> $base->getLang('Pemakaian Obat'),
		'Fungsi'		=> $base->getLang('Fungsi'),
		'CARI_OBAT'		=> $base->getLang('Cari Obat'),
		'VPASIEN'	=> $base->dbGetOne("SELECT (coalesce(name_real,'')||' '||coalesce(name_marga,'')) as nama FROM person WHERE pid='$pid'"),
		'ERR'		=> $errmsg,
		'NUMVAL'	=> $numitem,
		'VTOT'		=> round($tot,2),
		'VREGPID'	=> $regpid,
		'VREGPIDNEW'=> $base->dbGetOne("SELECT no_reg FROM regpatient WHERE regpid='$regpid'"),
		'VPID'		=> $pid,
		'GK'		=> $base->getLang('Gudang Asal'),
		'OOID'		=> $this->get_var('ooid'),
		'FROM_OR'	=> $this->get_var('from_or'),
		'VTUSLAH'   => $jml_tuslah,
		'VTOTAL'    => round($tot+$jml_tuslah,2),
		'tambahan_kasir' => $this->get_var('tambahan_kasir', $this->get_var('tkasir', $this->get_var('penrek'))),
		'VPENREK'		 => $this->get_var('penrek'),
		'tkasir' 	=> $this->get_var('tkasir'),
        'PAGE'=>$page,
        'VFROM'=> $from,
        'VJMID'=> $jmid,
        ));

        $sql = "SELECT satuan,kode_satuan FROM mst_satuan";
        $rs  = $base->dbquery($sql);
    	$kd_br = $this->get_var('kd_br');
    	$sql_nm_br = "SELECT b.nama_brg FROM stok_gudang_kecil a,mst_barang b WHERE a.isold='f' and a.kode_brg=b.kode_brg and a.kode_gk='$kode_gk'
				and b.kode_brg='$kd_br' and date(now())<= date(a.exp_date)";
        $tpl->assign(array(
	  	'VITEM_NAME'=> ($kd_br)?$exist=$base->dbGetOne($sql_nm_br):'',
	  	'VITEM_KODE'=> ($exist!='')?$kd_br:'',
		'VITEM_KODE_ASLI'=> '',
	  	'VDISP'		=> ($exist!='')?'':'none',	  
	  	'JAVA'		=> ($exist=='' && $this->get_var('findItem')=='t')?"window.alert('Item tidak tersedia');":'',
      	'CBSAT'   	=> $rs->getMenu2('kode_satuan','',false,false,0,'class="textbox" id="kode_satuan"'),
      	'TRID'    	=> $this->get_var('id_resep'),
    	));				

        //cek bila pasien sdh keluar
        if ($regpid == '') $regpid = -1;
        $sql = "SELECT is_discharged FROM regpatient WHERE regpid=$regpid";
        $cek = $base->dbGetOne($sql);
        if (($cek == 't') && ($this->get_var('cmd') == 'resep_baru') && ($this->get_var('ktd') == ''))
        	{$tpl->assign('JAVA','disable_submit();window.close();');}
       	$this->tpl = $tpl;       
    }//end resep_baru_not_billed/*}}}*/

	function sub_resep_baru_gas_medis ($base)/*{{{*/   
  	{    
  	    // $base->db->debug = true;
        
        $page = $this->get_var('page');
		$regpid	    = $this->get_var('regpid',-1);
		$rs_px = $base->dbQuery("SELECT is_inpatient, ifirm_id FROM regpatient WHERE regpid = $regpid");
        $rawat_inap = $rs_px->fields['is_inpatient'];
        $tpl        = $base->_get_tpl('resep_baru_gas_medis.html');
		$tpl->defineDynamicBlock('row');
        $from = $this->get_var('from');
        $jmid= $this->get_var('jmid');

    	$this->check_login($base, $regpid,true);

		// bill sudah confirm
		$tambahan_kasir = $this->get_var('tambahan_kasir');
		if($this->is_orderable($base,$regpid)==false)
		{
			if($tambahan_kasir=='yes'){
				$tpl->assign(array(
				'VMSG'     => '',
				'VDISPLAY' => '',
				'DISABLE1' => '',
				'DISABLE'  => ''
				));
			}else{
				$tpl->assign('VMSG','<h1><center><br><br><font color=red>'.$this->error_message($base,1).'</font><br><br></center></h1>');	
				$tpl->assign(array(
					  'VDISPLAY' => 'style="display:none"',
					  'HIDE'     => 'display: none;',
					  'DISABLE1' => 'onload="return disable_form(document.all);"',
					  'DISABLE'  => 'disabled'
				));
			}
		}
		else
		{
			$tpl->assign(array(
			'VMSG'     => '',
			'VDISPLAY' => '',
			'DISABLE1' => '',
			'DISABLE'  => ''
            ));
		}
        
		$tpl->assign('Anda_Tidak_Bisa_Input_Data_Untuk_Registrasi_Pasien_yang_Lalu' , $base->getLang('Anda tidak bisa input data untuk registrasi pasien yang lalu'));
		$errmsg	 = $this->page_msg;
		$numitem = 0;
		$pid	 = $this->get_var('pid');
		$trid	 = $this->get_var('id_resep');
		
		//$trans_date = $base->dbgetone("SELECT to_char(tanggal,'YYYY-MM-DD HH24:MI:SS') FROM transaksi WHERE kode_trans='$trid'");
		$tpl->assign(array(
		'tambahan_kasir' => $tambahan_kasir,
		'VTRANSDATE' => $trans_date,
		));
		$kode_gk	= $this->get_var('kode_gk');
		$ifirmid = $rs_px->fields['ifirm_id'];
		//cari tuslah ...
		$std_tuslah = $this->get_tuslah($base);
   
    	if (($this->get_var('inp') == '') && ($this->get_var('pesan')==''))
		{			
            $_SESSION['input_res'] = array();
            if ($trid == '') { 
                //add
                $tpl->assign('row','');
            }
		    else 
			{
                //edit   							
				$noresep = $base->dbGetOne("SELECT no_resep FROM transaksi Where kode_trans='$trid'");
				$trans_date = $base->dbgetone("SELECT to_char(tanggal,'YYYY-MM-DD HH24:MI:SS') FROM transaksi WHERE kode_trans='$trid'");
        		$tpl->assign('VTRANSDATE', $trans_date);
                
				$sql = "SELECT a.*,b.nama_brg, x.is_confirmed, x.bill_id, c.is_consignee,
                               CASE WHEN a.satuan_dosis ISNULL OR a.satuan_dosis='' THEN a.kode_satuan ELSE a.satuan_dosis || ':::' || a.kode_satuan END AS list_satuan 
                        FROM transaksi_d a 
                             JOIN bill_patient_row x ON (x.bill_id=a.kode_trans_d AND (x.bphid=54) AND x.title<>'Retur')
                             ,mst_barang b, mst_kel_brg c
                        WHERE a.kode_brg=b.kode_brg AND b.kel_brg=c.kel_brg
                          AND a.kode_trans='$trid'";
    			$rs = $base->dbquery($sql);
				
    			if (!$rs->EOF){
					$kode_gk = $base->dbGetOne("SELECT kode_gk FROM transaksi WHERE kode_trans='$trid'");					
				}
    			while (!$rs->EOF)
				{
					if ($rs->fields["is_confirmed"] == "t")
                    {
                        $is_confirm = "yes";
                    }                    
                    else
                    {
                        $is_confirm = "no";
                    }
					$jumlah = $rs->fields['jumlah'];
					if ($jumlah < 0) $jumlah = 0;
					
					$tpl->assignDynamic('row', array(
						'VPERIODE_ID'	=> $rs->fields['periode_id'],
						'ROWID'         => $rs->fields['bill_id'],
						'ISCONFM'       => $is_confirm,
						'VKTD'		    => $rs->fields['kode_trans_d'],
						'VNORM'		    => $no++,
						'VKODE_BRG'   	=> $rs->fields['kode_brg'],
						'VKODEASLI'     => $rs->fields['kode_brg'],
						'VNAMA_BRG'   	=> $rs->fields['nama_brg'],
						'VJUMLAH' 	    => ($rs->fields['satuan_dosis']!='')?str_replace('.00','',$rs->fields['isi_dosis']):str_replace('.00','',$rs->fields['banyak']),
						'VHARGA'	    => $rs->fields['harga_satuan'],
						'ISDIJAMIN'     => $rs->fields['is_dijamin'],
						'VSUB'		    => round($rs->fields['harga_satuan'] * $rs->fields['banyak'],0),
						'VSAT'    	    => $rs->fields['kode_satuan'],
						'VLIST_SATUAN'  => trim($rs->fields['list_satuan'],':::'),
						'VISI_DOSIS'    => $rs->fields['isi_dosis'],
						'VIS_CONSIGNEE' => $rs->fields['is_consignee'],
						'VDOSIS_GAS'	=> $rs->fields['dosis_gas']
					));
					$tpl->parseConcatDynamic('row');
										
					$rs->moveNext();
        		}// end while
      		}// end if $trid
        }
        else
        {
            //remove data list
            if ($this->get_var('inp') == 'remove')
			{
    			$sql = "SELECT bpid FROM bill_patient_row WHERE bphid=16 AND regpid=$regpid AND bill_id=".$this->get_var('ktd',-1);//echo $sql;
    			$cek = $base->dbGetOne($sql);
    			if ($cek != '')
    			{
    				$pesan = "".$base->getLang('Edit tidak bisa dilakukan')."\\n".$base->getLang('
    				Bila nomor tagihan pasien sudah di buat oleh kasir')."\\n".$base->getLang('atau pasien sudah melakukan pembayaran')."";
    				die("<script language='javascript'>window.alert('".$pesan."');document.location='?mod=patient_obat&cmd=edit_resep&pid=".$pid.
    				"&regpid=".$regpid."&id_resep=".$this->get_var('id_resep')."&".MYSID."';</script>");
    			}
				$num = @intval($this->get_var('num'));
				if (is_array($_SESSION['input_res']))
				{
					$_SESSION['input_res'][$num] = '';
					unset($_SESSION['input_res'][$num]);
				}
            }
            //insert data list
            elseif ($this->get_var('pesan') == '')
            {
      	        $kode_brg     = $this->get_var('kode_brg');
                $stokada      = $this->get_var('jmlitem');
                $kode_satuan  = $this->get_var('kode_satuan');
                $kode_sat_def = $this->get_var('kode_satuan_default');
                $isi_kecil    = $base->dbGetOne("SELECT get_isikecil('".$kode_brg."','".$kode_satuan."')");
    			
                $data = array();
    			$data['kode_brg']        = $kode_brg;
    			$data['kode_brg_asli']   = $this->get_var('kode_brg_asli');
    			$data['banyak']          = @floatval($this->get_var('banyak',0));
                $data['banyak_konversi'] = $data['banyak'] * $isi_kecil;
    			$data['kode_satuan']     = $kode_satuan;
    			$data['signa']           = $this->get_var('signa');
    		
                //data barang
    			$sqld = "SELECT nama_brg,harga_jual,get_convert_satuan({$data['banyak']},'{$data['kode_brg']}','{$data['kode_satuan']}',
    					        kode_satuan)*harga_jual AS jumlah_total FROM mst_barang WHERE kode_brg='{$data['kode_brg']}'";
    			$rsd  = $base->dbquery($sqld);
    
    			//init new value to session
    			$data['nama_brg']      = $rsd->fields['nama_brg'];
                $data['harga_satuan']  = $this->get_var('harga_perusahaan');//$this->_get_hargaobat($base,$data['kode_brg'],$data['kode_satuan'],$ifirmid,$rawat_inap,$regpid);
                if ($data['nama_brg'] == '') $errmsg = '\nError: Item '.$data['kode_brg'].' not found.';
    			if ($data['banyak'] <= 0) $errmsg .= '\nError: Amount must be positive. ';
    			$data['jumlah']		   = round(@floatval($this->get_var('banyak',0))*$data['harga_satuan'],0);//$rsd->fields['jumlah_total'];
    			$data['tuslah']        = $std_tuslah;
                $data['is_dijamin']    = $this->get_var('is_dijamin_input');
    			$regpid                = @intval($this->get_var('regpid',-1));
    			$doctor_id             = @intval($this->get_var('doctor_id',-1));
                if ($errmsg == '') //valid
    	        {
    				//check if same regpid and kode_brg and kode_satuan is exists
                    $total =$data['banyak_konversi'];
                    foreach ($_SESSION['input_res'] as $k=>$v)
         			{
         			    if (($v['regpid'] == $data['regpid']) && ($v['kode_brg'] == $data['kode_brg']))
    			   		{
    			   		    $total = $total + $_SESSION['input_res'][$k]['banyak_konversi'];
                        }    
                    }
                    
                    if($total <= $stokada)
                    {
                        $found = false;
                        foreach ($_SESSION['input_res'] as $k=>$v)
             			{
        			   		if (($v['regpid'] == $data['regpid']) && ($v['kode_brg'] == $data['kode_brg']) && ($v['kode_satuan'] == $data['kode_satuan']))
        			   		{
                                $found = true;
                                $_SESSION['input_res'][$k]['banyak'] += $data['banyak'];
                                $_SESSION['input_res'][$k]['banyak_konversi'] += $data['banyak_konversi'];
                                $_SESSION['input_res'][$k]['jumlah'] += $data['jumlah'];
                                break;
                            }
         			    }
                        if (!$found)
             			{//add to session
    				        $_SESSION['input_res'][] = $data;
                        }
                    }
                    else
                    {
                        echo "<script>alert('".$base->getLang('Stok tidak mencukupi, jumlah tersedia ').$stokada." ".$kode_sat_def."')</script>";
                    }
          		    
				}
            }
            
        }

        $jml_tuslah = $std_tuslah * $numitem;
        $_gudang_person = $base->dbgetOne("SELECT gudang FROM web_users WHERE pid = ".$_SESSION['userdata']->pid);
		$_gudang_person_arr = ($_gudang_person != '') ? unserialize($_gudang_person) : array();
		$_gudang_person_in = implode(',', $_gudang_person_arr);
       	
		$_gudang_person_arr = $base->dbGetOne("SELECT ARRAY(SELECT a.kode_gk FROM mst_gudang_poli a, regpatient b WHERE a.did = b.current_dept_nr AND b.regpid = $regpid)");
        $_gudang_person_in = trim($_gudang_person_arr, '{}"');
       	
		$_gudang_room_arr = $base->dbGetOne("SELECT ARRAY(SELECT a.kode_gk FROM mst_gudang_room a, regpatient b, vhotel_allbed c WHERE b.current_bed_nr = c.hbid AND c.room_prefix = a.room AND b.regpid = $regpid)");
        $_gudang_room_in = trim($_gudang_room_arr, '{}"');
        
		$gk_gas_medis = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'gudang_gas_medis'");

        $sql = "SELECT a.otoritas_d, a.kode_otoritas_d FROM mst_otoritas_d a WHERE a.kode_otoritas_d IN ($gk_gas_medis) ORDER BY a.otoritas_d";
        //echo $sql;
        $rs  = $base->dbquery($sql);
        //only on gb
        $sql = "SELECT nama,pid FROM list_dokter";
        $rss = $base->dbquery($sql);
        //nomor resep
        $is_rawatinap = false;
        $tipe_admit = $this->get_admit_type($base,$regpid);
        if ($tipe_admit == 0) $is_rawatinap = true;
    	$dok = trim($this->get_var('dr_id'))!=''?$this->get_var('dr_id'):$base->dbGetOne("SELECT doctor_id  FROM regpatient WHERE regpid='$regpid'");

		$sql_dosis = "SELECT dosis, dosis FROM mst_dosis_gas ORDER BY dosis ASC";
        //echo $sql;
        $rs_dosis  = $base->dbquery($sql_dosis);
		$cb_dosis      =  $rs_dosis->getMenu2('dosis',false,false,0,' class="textbox" id="dosis" ');

        $tpl->assign(array(
			'NOJAMIN'			=> $base->getLang('tidak dijamin oleh perusahaan.\nYakin proses akan tetap dilakukan?'),
			'NOHARGA'           => $base->getLang('belum memiliki harga sesuai group dan kelasnya.\nApakah transaksi akan diteruskan dengan memakai harga standar?'),
			'NOSTANDAR'         => $base->getLang('belum memiliki harga standar sesuai kelasnya.\nTambah data gagal'),
			'NOCUKUP'			=> $base->getLang('Jumlah tidak mencukupi, jumlah tersedia'),
			'CDEL'				=> $base->getLang('Data akan dihapus ?'),
		
			'LIST'				=> $base->getLang('Pemakaian Obat dan Alkes di Ruangan'),
			'TGL'				=> $base->getLang('Tanggal'),
			'PASIEN'			=> $base->getlang('Nama Pasien'),
			'NOREG'				=> $base->getlang('No Pendaftaran'),
			'DOK'				=> $base->getLang('Dokter'),
			'NORES'				=> $base->getLang('No Kode Resep'),
			'RUANG'				=> $base->getLang('Ruangan Pemakaian Obat dan Alkes'),
			'CARI_OBAT'				=> $base->getLang('Cari Nama Obat'),
			'simpan_data'		=> $base->getLang('simpan'),
			'Kode_Item'			=> $base->getLang('kode item'),
			'nama_Item'			=> $base->getLang('Nama item'),
			'Pilihan_Item'		=> $base->getLang('pilihan item'),
			'Harga'				=> $base->getLang('harga'),
			'Jumlah'			=> $base->getLang('jumlah'),
			'Satuan'			=> $base->getLang('satuan'),
			'Satuan_tes'		=> $base->getLang('Satuan tes'),
			'Tutup'				=> $base->getLang('tutup'),
			'SID'				=> MYSID,
			'NAMA_OBAT'		    => $base->getLang('Nama Obat'),
			'KODE_OBAT'		    => $base->getLang('Kode Obat'),
			'List_Resep_Baru'	=> $base->getLang('List resep baru'),
			'Nama_Item'		    => $base->getLang('Nama Item'),
			'JUMLAH'			=> $base->getLang('Jumlah'),
			'NAMA'			    => $base->getLang('Nama Pasien'),
			'SAT'				=> $base->getLang('Satuan'),
			'KET'				=> $base->getLang('Keterangan'),
			'INSERT'			=> $base->getLang('Insert To List'),
			'Pemakaian Obat/Alkes'=> $base->getLang('Pemakaian Obat/Alkes'),
			'Anda_tidak_boleh_input_resep_untuk_pasien_yang_sudah_keluar'=>$base->getLang('anda tidak boleh input pasien yang sudah keluar'),
			'Jumlah_tidak_mencukupi,jumlah_tersedia'=>$base->getLang('Jumlah tidak mencukupi,jumlah_tersedia'),
			'VRUANG'    => $rs->getMenu2('kode_gk',$kode_gk,false,false,0,'class="textbox" id="kode_gk" onChange="window.location.replace(\'?mod=patient_obat&cmd=resep_baru&page='.$page.'&from='.$this->get_var('from').'&regpid='.$regpid.'&pid='.$pid.'&kode_gk=\'+this.options[this.selectedIndex].value+\'&ooid='.$this->get_var('ooid').'&from_or='.$this->get_var('from_or').'&tambahan_kasir='.$this->get_var('tambahan_kasir', $this->get_var('tkasir')).'&'.MYSID.'\')"'),
			'VDOK'		=> $rss->getMenu2('dr_id',$dok,false,false,0,'class="textbox"'),
			'VKET'		=> $this->get_var('keterangan'),
			// 'VNORES'	=> ($trid == '' )?$this->get_next_noresep($base,$is_rawatinap) : $noresep,
            # 'VNORES'    => $trid == '' ? $this->_get_next_noresep($base, $regpid) : $noresep,
            		'VNORES'    => $trid == '' ? $this->get_no_resep_gas_medis($base, 'f', $kode_gk) : $noresep,
			'NORM'		=> $base->getLang('No RM'),
			'VPASIEN'	=> $base->dbGetOne("SELECT (coalesce(name_real,'')||' '||coalesce(name_marga,'')) as nama FROM person WHERE pid='$pid'"),
			'ERR'		=> $errmsg,
			'NUMVAL'	=> $numitem,
			'VTOT'		=> round($tot,2),
			'VREGPID'	=> $regpid,
			'VREGPIDNEW'=> $base->dbGetOne("SELECT no_reg FROM regpatient WHERE regpid='$regpid'"),
			'VPID'		=> $pid,
			'GK'		=> $base->getLang('Gudang Asal'),
			'OOID'		=> $this->get_var('ooid'),
			'FROM_OR'	=> $this->get_var('from_or'),
			'VCB_DOSIS'	=> $cb_dosis,
			'VTUSLAH'   => $jml_tuslah,
			'VTOTAL'    => round($tot+$jml_tuslah,2),
			'tambahan_kasir' => $this->get_var('tambahan_kasir', $this->get_var('tkasir', $this->get_var('penrek'))),
			'VPENREK'		 => $this->get_var('penrek'),
			'tkasir' 	=> $this->get_var('tkasir'),
			'Pemakaian_Obat' 	=> $base->getLang('Pemakaian Obat'),
			'Fungsi' 	=> $base->getLang('Fungsi'),
            'PAGE'=>$page,
            'VFROM'=> $from,
            'VJMID'=> $jmid,
        ));

        $sql = "SELECT satuan,kode_satuan FROM mst_satuan";
        $rs  = $base->dbquery($sql);
    	$kd_br = $this->get_var('kd_br');
    	$sql_nm_br = "SELECT b.nama_brg FROM stok_gudang_kecil a,mst_barang b WHERE a.isold='f' and a.kode_brg=b.kode_brg and a.kode_gk='$kode_gk'
				and b.kode_brg='$kd_br' and date(now())<= date(a.exp_date)";
        $tpl->assign(array(
	  	'VITEM_NAME'=> ($kd_br)?$exist=$base->dbGetOne($sql_nm_br):'',
	  	'VITEM_KODE'=> ($exist!='')?$kd_br:'',
		'VITEM_KODE_ASLI'=> '',
	  	'VDISP'		=> ($exist!='')?'':'none',	  
	  	'JAVA'		=> ($exist=='' && $this->get_var('findItem')=='t')?"window.alert('Item tidak tersedia');":'',
      	'CBSAT'   	=> $rs->getMenu2('kode_satuan','',false,false,0,'class="textbox" id="kode_satuan"'),
      	'TRID'    	=> $this->get_var('id_resep'),
    	));				

        //cek bila pasien sdh keluar
        if ($regpid == '') $regpid = -1;
        $sql = "SELECT is_discharged FROM regpatient WHERE regpid=$regpid";
        $cek = $base->dbGetOne($sql);
        if (($cek == 't') && ($this->get_var('cmd') == 'resep_baru') && ($this->get_var('ktd') == ''))
        	{$tpl->assign('JAVA','disable_submit();window.close();');}
       	$this->tpl = $tpl;       
    }//end resep baru/*}}}*/


	function sub_act_resep_baru_not_billed_old($base)/*{{{*/
	{
		
		//$base->db->debug = true;	
		// echo "<pre>";
		// print_r($this->P);
		// print_r($this->Q);
		// echo "</pre>";
		// die();
        $page = $this->get_var('page');
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		
    $kode_gk = $this->get_var('kode_gk');
		$this->_lock_sql($base, $kode_gk) ;				
		
		//VARIABLE
		$regpid			= $this->get_var('regpid');
		$pid			= $this->get_var('pid');		
		$tambahan_kasir = $this->get_var('tambahan_kasir');
		$penrek 		= $this->get_var('penrek');
		$id_resep   	= $this->get_var('id_resep');
		$nores   		= $this->get_var('nores2');
		$trans_date 	= $this->get_var('trans_date');
		// var list insert barang
		$kode_brg 		= $this->get_var('kode_brg');
		$nama_brg 		= $this->get_var('nama_brg');
		$banyak 		= $this->get_var('jumlah');
		$harga_satuan	= $this->get_var('harga');
		$kode_satuan 	= $this->get_var('kode_satuan');
		$periode_id		= $this->get_var('periode_id');
		
		$is_rawatinap 	= false;
		
		$tipe_admit 	= $this->get_admit_type($base,$regpid);
		if($penrek=='yes') $tambahan_kasir='yes';		
		if ($tipe_admit == '0') $is_rawatinap = true;    			
		$nama_pasien 	= $base->dbGetOne("SELECT (name_real) as nama FROM person WHERE pid='$pid'");
		$psn_prshn 		= $base->dbGetOne("select ifirm_id from regpatient where regpid='".$regpid."'");
		$rawat_inap 	= $base->dbGetOne("select is_inpatient from regpatient where regpid='".$regpid."'");
		
		$record['status']		 = 0;
		$record['kode_gk']		 = $this->get_var('kode_gk');
		$record['kode_dr']		 = $this->get_var('dr_id');
		//$record['total']		 = $this->get_var('total');
		$record['nama_pasien']	 = $nama_pasien;		
		$record['noreg']		 = $regpid;
		$record['is_paid']		 = 't';
		$record['is_paketrawat'] = 't';
		$record['is_perusahaan'] = ($psn_prshn!="")?'t':'f';
		$record['noreg_new']	 = $this->get_var('noreg_new');
		$record['modify_id'] 	 = $_SESSION['userdata']->pid;
		$record['create_id'] 	 = $_SESSION['userdata']->pid;
		//$record['total_nett']	 = $this->get_var('total');
		$record['asal_pasien']	 = ($is_rawatinap==true)?'RAWAT INAP':'RAWAT JALAN';
		$record['norm'] 		 = $pid;
		$record['nama_pasien']	 = $base->dbGetOne("select name_real from person where pid='".$pid."'");
		$record['nama_user']	 = $base->dbGetOne("select name_real from person where pid='".$_SESSION['userdata']->pid."'");
		$record['keterangan']	 = $this->get_var('keterangan');					
				
		//echo $rawat_inap;
		if ($rawat_inap=='t')
		{
			$current_bed_nr=$base->dbGetOne("select current_bed_nr from regpatient where regpid='".$regpid."'");
			$kode_ruang=$base->dbGetOne("select hcid from vhotel_bed where hbid=$current_bed_nr");
		}
		else
		{
			$kode_ruang=$base->dbGetOne("select current_dept_nr from regpatient where regpid=".$regpid."");
		}
		
		$record['kode_ruang']=$kode_ruang;
		
		if($id_resep!='') $real_trans_date = $trans_date; else $real_trans_date = 'now()';		
		
		if($real_trans_date=='') $real_trans_date = 'now()';
		
		$record['tanggal']	= $real_trans_date;
		
		if($id_resep!='')
		{
			// cek dulu jumlah lama sebelum edit, kalo jumlah baru lebih besar maka batalkan proses edit
			//foreach($_SESSION['input_res'] as $kk=>$vv)			
			foreach($kode_brg as $kk=>$kd_brg)
			{				
				$sat_kcl = $base->dbgetone("SELECT kode_satuan FROM mst_barang WHERE kode_brg = '".$kd_brg."'");				
				$rscek   = $base->dbquery("SELECT a.kode_brg,a.banyak, a.kode_satuan
										 FROM transaksi_d a
										 WHERE a.kode_brg = '".$kd_brg."' AND a.kode_trans = ".$id_resep." ");
				if(!$rscek->EOF)
				{												 
					$jmlh_lama=$base->dbGetOne("select get_convert_satuan('".$rscek->fields['banyak']."','".$kd_brg."','".$rscek->fields['kode_satuan']."','".$sat_kcl."')");
				}
				$jmlh_baru = $base->dbGetOne("select get_convert_satuan('".$banyak[$kk]."','".$kd_brg."','".$kode_satuan[$kk]."','".$sat_kcl."')");
				if($jmlh_baru > $jmlh_lama)
				{
					echo "<script language='JavaScript'>alert('".$base->getLang('Jumlah baru untuk item ').$nama_brg[$kk]." ".$base->getLang("yang diedit tidak boleh lebih besar dari jumlah lama. Kalau lebih besar, buat resep baru. Jumlah lama : ").$jmlh_lama." ".str_replace(" ","",$rscek->fields['kode_satuan']).". ".$base->getLang("Jumlah baru")." : ".$jmlh_baru." ".str_replace(" ","",$kode_satuan[$kk]).".');</script>";
					die("<script language='javascript'>window.location.replace('?mod=patient_obat&cmd=edit_resep_not_billed&id_resep=$id_resep&pid=$pid&regpid=$regpid&".MYSID."');</script>");
					//return $this->sub_resep_baru_not_billed($base);
					
				}
			}
			
			//delete transaksi
			$kode_resep = $base->dbgetone("select no_resep from transaksi where kode_trans = '".$id_resep."'");
			$ok = $base->dbquery("DELETE from transaksi where kode_trans = '".$id_resep."'");

			if(!$ok)
			{
				$base->db->rollbackTrans();
				die("<script language='JavaScript'>alert(".$base->getLang('Edit pemakaian obat dan alkes tidak dapat dilakukan').");window.close();</script>");
			}
			
			$ok = $base->dbquery("DELETE from transaksi_d where kode_trans = '".$id_resep."'");		
			if(!$ok)
			{
				$base->db->rollbackTrans();
				die("<script language='JavaScript'>alert(".$base->getLang('Edit pemakaian obat dan alkes tidak dapat dilakukan').");window.close();</script>");
			}
			//delete gl_transaksi
			$gltid =  $base->dbgetone("select gltid from gl_trans where gttid = 10 and reff_code = '".$kode_resep."'");
			if($gltid != '')
			{
			    if($ok)
				$ok = $base->dbquery("UPDATE gl_trans SET modify_id= ".$_SESSION['userdata']->pid.",  modify_time=now() WHERE gltid = ".$gltid." ");               
				if($ok)
                $ok = $base->dbquery("UPDATE gl_transdetail SET modify_id= ".$_SESSION['userdata']->pid.",  modify_time=now() WHERE gltid = ".$gltid." ");             
				if($ok)
                $ok = $base->dbquery("SELECT reverse_journal_by_gltid(".$gltid.")");
			}
			else
            {
                $ok = false;    
            }
			
			if(!$ok)
			{
				$base->db->rollbackTrans();
				die("<script language='JavaScript'>alert(".$base->getLang('Edit pemakaian obat dan alkes tidak dapat dilakukan').");window.close();</script>");
			}
		}
				
		//if (is_array($_SESSION['input_res']))
		if (!empty($kode_brg))
		{
			$std_tuslah = $this->get_tuslah($base);
			$total = 0;
			foreach ($kode_brg as $kk => $vv){
				$total += $harga_satuan[$kk]*$banya[$kk];
			}
			$record['total_nett'] 	= $total;
			$record['total'] 		= $total;
			$record['no_resep']= ($id_resep=='')?$this->get_next_noresep($base,$is_rawatinap):$nores;
			$record['not_billed']	= 't';
			$sqls = array();
			$sql  = "SELECT * FROM transaksi WHERE 1=2";
			$rs   = $base->dbquery($sql);
			$sql  = "SELECT * FROM transaksi_d WHERE 1=2";
			$rss  = $base->dbquery($sql);
				
			$record['kode_trans'] = $base->dbGetOne("select nextval('public.transapotik_seq'::text) as tid");
			$sql = $base->db->getInsertSQL($rs,$record);			
			$ok  = $base->dbquery($sql);
			
			if (!$ok) {
			//if ($base->db->debug) {
				$base->db->rollbackTrans();
				die('Proses insert transaksi gagal!.');
			}
			
			$ifirm_id = $this->get_firm_id_by_reg($base,$regpid);
			// masuk ke gl trans
			$rec_gl = array();
			$rec_gl['gttid'] = 10;
			$rec_gl['description'] = 'GS PID#'.$nama_pasien." ".$pid;
			$rec_gl['modify_id'] = $_SESSION['userdata']->pid;
			$rec_gl['create_id'] = $_SESSION['userdata']->pid;
			$rec_gl['trans_date'] = 'now()';//$real_trans_date;
			$rec_gl['gcid'] = 1;
			$rec_gl['is_posted'] = 'f';
			$rec_gl['kode_gk'] = $record['kode_gk'];
			$rec_gl['other_id'] = $pid;
			$rec_gl['reff_id'] = $this->get_var('dr_id');
			$rec_gl['regpid'] = $regpid;
			$rec_gl['reff_name'] = $nama_pasien;
			$rec_gl['reff_code'] = $record['no_resep'];
			
			$rs_gl = $base->dbquery("SELECT * FROM gl_trans WHERE 1=2");
			$sql_insert = $base->db->getInsertSQL($rs_gl,$rec_gl);
            
            if($ok)
			     $ok  = $base->dbquery($sql_insert);
			
			$gltid_curr  = $base->dbgetone("Select currval('gl_trans_gltid_seq')");
			$rs_gl_d_ins = $base->dbquery("SELECT * FROM gl_transdetail WHERE 1=2");
			
			//foreach($_SESSION['input_res'] as $k=>$v)
			foreach($kode_brg as $k => $kde_brg)
			{
                if(!$ok) break;
                
				//if($ifirm_id != '') $rec['is_dijamin'] = 't';
                if($this->get_var('is_dijamin')=='t'){
                    $rec['harga_jaminan'] = $harga_satuan[$k];
                }else{
                    $rec['harga_jaminan'] = 0;
                }
                $rec['periode_id']      = $periode_id;
                $rec['kode_brg']      	= $kde_brg;
                $rec['banyak']        	= $banyak[$k];
				$rec['jumlah']       	= $banyak[$k]*$harga_satuan[$k];						
				$rec['harga_satuan']    = $harga_satuan[$k];						
				$rec['kode_trans']    	= $record['kode_trans'];
				$rec['kode_satuan']    	= $kode_satuan[$k];
				$rec['kode_trans_d']  	= $base->dbgetOne("select nextval('public.transapotik_d_seq'::text) as tdid");			
				$rec['nama_barang']   	= $nama_brg[$k];
                $rec['id_dijamin']    	= $this->get_var('is_dijamin');
				$rec['hargaratarata'] 	= $base->dbGetOne("select get_avg_value_new('".$kde_brg."','".$kode_satuan[$k]."')");
				$rec['not_billed']    	= 't';
				$sql_insert = $base->db->getInsertSQL($rss,$rec);
				
                if($ok)
                $ok  = $base->dbquery($sql_insert);
				
				if (!$ok) {
				//if ($base->db->debug) {
					$base->db->rollbackTrans();
					die('Proses insert transaksi detail gagal!.');
				}
									
				$sat_kcl = $base->dbGetOne("select kode_satuan from mst_barang where kode_brg='".$kde_brg."'");
				$byk_psn = $base->dbGetOne("select get_convert_satuan('".$banyak[$k]."','".$kde_brg."','".$kode_satuan[$k]."','".$sat_kcl."')");
				
				if($byk_psn < 0) 
                {
                    $ok = false;
                    break;
                }
                
                $sql_stok_real="SELECT SUM(a.vol*b.isikecil/ff.isikecil) AS stok FROM gl_transdetail a
                                INNER JOIN barang_satuan b ON(a.kode_brg=b.kode_brg AND a.kode_satuan=b.kode_satuan)
                                INNER JOIN mst_barang c ON(a.kode_brg=c.kode_brg)
                                INNER JOIN mst_kel_brg d ON(c.kel_brg=d.kel_brg AND d.coa_inv=a.coaid)
                                INNER JOIN barang_satuan ff ON(a.kode_brg=ff.kode_brg AND TRIM(ff.kode_satuan)=TRIM('".$kode_satuan[$k]."'))
                                WHERE a.kode_brg='".$kde_brg."' AND a.kode_gk=".$record['kode_gk']." AND
                                      a.kode_satuan NOTNULL AND a.reff_date NOTNULL AND a.vol NOTNULL
                                      AND DATE(a.reff_date) > DATE(NOW()) AND DATE(a.trans_date)<=DATE(NOW())";
                
                $rs_stok_real = $base->dbQuery($sql_stok_real);
                
                $banyak_stok = $rs_stok_real->fields['stok'];																				
				//$banyak_stok = $base->dbgetone("select get_item_qty('".$kde_brg."',".$record['kode_gk'].",'".$v['kode_satuan']."',date('".$real_trans_date."')) ");			
				if($banyak_stok < $byk_psn) 
                {
                    break;
                    $ok = false;
                }				
               								
				// masukin ke gl_transdetail
				//UPDATE: FARID jika in_patients=true maka coa nya ke cogs_inpatient
				$fields_change = ($rawat_inap=='t')?'coa_cogs_inpatient':'coa_cogs'; 
				$sqlgl = "SELECT a.kode_brg,c.coa_inv,c.".$fields_change.",c.kode_satuan, 
								(CASE WHEN a.vol<0 THEN a.reff_id ELSE a.gltdid END) AS stock_id , a.reff_date,
								CASE WHEN a.reff_date<=now() THEN 0 ELSE SUM(a.vol * b.isikecil) END As volume_sisa
						FROM barang_satuan b,
								 gl_transdetail a
								 LEFT JOIN (SELECT a.coa_inv,a.".$fields_change.",b.kode_brg,b.kode_satuan 
											FROM mst_kel_brg a, mst_barang b 
											Where b.kel_brg = a.kel_brg 
											AND b.kode_brg ='".$kde_brg."'
											) c ON (a.kode_brg=c.kode_brg) 
						Where a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL 
									AND a.reff_date IS NOT NULL AND a.reff_date > '".$real_trans_date."' AND a.kode_satuan IS NOT NULL 
									AND a.kode_brg=b.kode_brg AND a.kode_satuan=b.kode_satuan 
									AND a.kode_brg ='".$kde_brg."' AND kode_gk= ".$record['kode_gk']." 
									AND a.trans_date <= '".$real_trans_date."' 
						GROUP BY a.kode_brg,(CASE WHEN a.vol<0 THEN a.reff_id ELSE a.gltdid END), 
										 a.reff_date , c.coa_inv,c.".$fields_change.", c.kode_satuan
						Having CASE WHEN a.reff_date <= now() THEN 0 ELSE SUM(a.vol * b.IsiKecil) END > 0 
						ORDER BY a.reff_date";
				$rs_gl_d = $base->dbquery($sqlgl);
				
				//echo $sqlgl;
				$NewJml = 0;
				$pIsi = 0;
				$pSelisih = 0;
				
				while(!$rs_gl_d->EOF)
				{
				    if(!$ok) break;
                    
					$pIsi = $rs_gl_d->fields['volume_sisa'];
											
					if($NewJml < 0)
							$pSelisih = $pIsi - (-1 * $NewJml);
					else
							$pSelisih = $pIsi - $banyak[$k];

					if($pSelisih >= 0)
					{
							if($NewJml < 0)
									$pKurangi = -1 * ($NewJml);
							else
									$pKurangi = $banyak[$k];
					}
					else
							$pKurangi = $pIsi;
					
					//inv					
					$rec_gl_d = array();
					$rec_gl_d['gltid']           = $gltid_curr;
					$rec_gl_d['gttid']           = '10';
					$rec_gl_d['coaid']           = $rs_gl_d->fields['coa_inv'];
					$rec_gl_d['vol']             = $pKurangi * -1;
					$rec_gl_d['kode_satuan']     = $rs_gl_d->fields['kode_satuan'];
					$rec_gl_d['credit']          = $pKurangi * $rec['hargaratarata'];
					$rec_gl_d['credit_curr']     = $pKurangi * $rec['hargaratarata'];
					$rec_gl_d['detailnote']      = 'GS BRG#'.$kde_brg.' '.$nama_barang[$k];
					$rec_gl_d['modify_id']       = $_SESSION['userdata']->pid;
					$rec_gl_d['create_id']       = $_SESSION['userdata']->pid;
					$rec_gl_d['trans_date']      = 'now()';//$real_trans_date;
					$rec_gl_d['gcid']            = 1;
					$rec_gl_d['gttid_type']      = $v['kode_trans_d'];
					$rec_gl_d['kode_brg']        = $kde_brg;
					$rec_gl_d['kode_gk']         = $record['kode_gk'];
					$rec_gl_d['reff_id']         = $rs_gl_d->fields['stock_id'];
					$rec_gl_d['regpid']          = $regpid;
					$rec_gl_d['reff_code']       = $record['no_resep'];
					$rec_gl_d['other_reff_code'] = $nama_pasien;
					$rec_gl_d['reff_date']       = $rs_gl_d->fields['reff_date'];
					$rec_gl_d['other_id']        = $pid;
                    $rec_gl_d['coid']            = $rs_gl_d->fields['coid'];
			
					$sql_insert = $base->db->getInsertSQL($rs_gl_d_ins,$rec_gl_d);
					
                    if($ok)
                    $ok  = $base->dbquery($sql_insert);
					
					if (!$ok) break;
					
					$gltdid_inv = $base->dbgetone("Select currval('gl_transdetail_gltdid_seq')");
					
					// cogs		
					$rec_gl_d = array();
					$rec_gl_d['gltid']       = $gltid_curr;
					$rec_gl_d['gttid']       = '10';
					$rec_gl_d['coaid']       = $rs_gl_d->fields[$fields_change];
					$rec_gl_d['vol']         = $pKurangi;
					$rec_gl_d['kode_satuan'] = $rs_gl_d->fields['kode_satuan'];
					$rec_gl_d['debet']       = $pKurangi * $rec['hargaratarata'];
					$rec_gl_d['debet_curr']  = $pKurangi * $rec['hargaratarata'];
					$rec_gl_d['detailnote']  = 'GS BRG#'.$kde_brg.' '.$nama_barang[$k];
					$rec_gl_d['modify_id']   = $_SESSION['userdata']->pid;
					$rec_gl_d['create_id']   = $_SESSION['userdata']->pid;
					$rec_gl_d['trans_date']  = 'now()';//$real_trans_date;
					$rec_gl_d['gcid']        = 1;
					$rec_gl_d['gttid_type']  = $v['kode_trans_d'];
					$rec_gl_d['kode_brg']    = $kde_brg;
					$rec_gl_d['kode_gk']     = $record['kode_gk'];
					$rec_gl_d['reff_id']     = $gltdid_inv;
					$rec_gl_d['regpid']      = $regpid;
					$rec_gl_d['reff_code']   = $record['no_resep'];
                    $rec_gl_d['coid']        = $rs_gl_d->fields['coid'];
																			
					$sql_insert = $base->db->getInsertSQL($rs_gl_d_ins,$rec_gl_d);
                    
                    if($ok)
					   $ok  = $base->dbquery($sql_insert);
				
					if($pSelisih >= 0)
							break;
					else
							$NewJml = $pSelisih;
																	
					$rs_gl_d->movenext();
				} ///END WHILE					
			} //END FOREACH
            
            if (!$ok) 
            {
                $base->db->rollbackTrans();
				$this->page_msg = $base->getLang("Proses Gagal !");
				return $this->sub_resep_baru_not_billed($base);
            }
		}
		else
		{
					$base->db->rollbackTrans();
					$this->page_msg = $base->getLang("Tidak ada Item yang di pesan");
					return $this->sub_resep_baru_not_billed($base);
		}		
		
	    // comment
		if($base->db->debug)
		{
			$base->db->rollbackTrans();
			die("TEST: {$this->page_msg}");
		}

        //luki: semua trans barang harus autopost!
        if ($ok)
        {
            $sql = "UPDATE gl_trans SET is_posted='t' WHERE gltid='{$gltid_curr}'";
            $ok = $base->dbquery($sql);
        }
	
	  if ($ok)
		{
			if ($this->get_var('from_or') == 'yes') 
			{ //from mod=detail_pasop
				$sql = "SELECT * FROM or_order_trobat WHERE 1=2";
				$rs = $base->dbquery($sql);
				$kode_trans = $record['kode_trans'];
				$record = array();
				$record['ooid'] = $this->get_var('ooid');
				$record['kode_trans'] = $kode_trans;
				$record['modify_id'] = $_SESSION['userdata']->pid;
				$record['create_id'] = $_SESSION['userdata']->pid;
				$sql = $base->db->getInsertSql($rs,$record);
				$ok = $base->dbquery($sql);
				if ($ok)
				{
					$base->db->commitTrans();
					if($tambahan_kasir=='yes') 
					{	
						$_SESSION['input_res'] = '';
						unset($_SESSION['input_res']);
						die('<script language="javascript">
						window.opener.location.reload();
						window.close();
						</script>');
					}
					$tpl = $base->getMessagePage($base->getLang('Resep Sudah Diproses.').'<script language="javascript">
					window.opener.location.replace(\'?mod=detail_pasop&ooid='.$this->get_var('ooid').'&regpid='.$regpid.
					'&pid='.$pid.'&rnd='.rand(1,10000).'&'.MYSID.'\');window.close();</script><input type="button" value="'.
					$base->getLang('Tutup').'" class="buttons" onClick="window.opener.location.replace(\'?mod=detail_pasop&regpid='.
					$regpid.'&pid='.$pid.'&rnd='.rand(1,10000).'&'.MYSID.'\');window.close();">');
					$_SESSION['input_res'] = '';
					unset($_SESSION['input_res']);
				}
				else
				{				
					$this->page_msg = str_replace("\n","",addslashes("Error: ".$base->db->errorMsg()." [$sql]"));	
					$base->db->rollbackTrans();
					return $this->sub_resep_baru($base);
				}
			}
			else
			{
				$base->db->commitTrans();
				if($tambahan_kasir=='yes') {	
					$_SESSION['input_res'] = '';
					unset($_SESSION['input_res']);
					die('<script language="javascript">window.opener.location.reload();window.close();</script>');							
				}					
				if ($_SESSION['from_or'] == 'yes'){
						$tpl = $base->getMessagePage($base->getLang('Resep Sudah Diproses.').'<script language="javascript">window.close();
						</script><input type="button" value="'.$base->getLang('Tutup').'" class="buttons" onClick="window.close();">');
				}
                if($page == 'pengkajian_ranap_obat')
                    die('<script language="javascript">window.opener.location.replace(\'?mod=ranap_pengkajian_obat_not_billed&page='.$page.'&regpid='.$regpid.'&pid='.$pid.'&rnd='.rand(1,10000).
                    '&'.MYSID.'\');window.close();</script>');
				else{ 
					die('<script language="javascript">window.opener.location.replace(\'?mod=patient_obat_not_billed&page=consumable&regpid='.$regpid.'&pid='.$pid.'&rnd='.rand(1,10000).
					'&'.MYSID.'\');window.close();</script>');
					/*$tpl = $base->getMessagePage($base->getLang('Resep Sudah Diproses.').'<script language="javascript">
					window.opener.location.replace(\'?mod=patient_obat&cmd=penggunaan_obat_list_not_billed&regpid='.$regpid.'&pid='.$pid.'&rnd='.rand(1,10000).
					'&'.MYSID.'\');window.close();</script><input type="button" value="'.$base->getLang('Tutup').'" class="buttons" 
					onClick="window.opener.location.replace(\'?mod=patient_obat&cmd=penggunaan_obat_list_not_billed&regpid='.$regpid.'&pid='.$pid.'&rnd='.rand(1,10000).
					'&'.MYSID.'\');window.close();">');*/
				}
				$_SESSION['from_or'] = '';
				$_SESSION['input_res'] = '';
				unset($_SESSION['input_res']);
			}
      	}
      	else
		{	  	
				if($edit_msg != "") //menampilkan pesan jika jumlah barang lebih besan dari stok
				{					
					$this->page_msg = str_replace("\n","",addslashes($edit_msg));
				}
				else
				{
        			$this->page_msg = str_replace("\n","",addslashes("DB Error: $sql_insert ".$base->db->errorMsg()." $sql {$this->_sqlku}"));
        		}
				$base->db->rollbackTrans();
        		return $this->sub_resep_baru($base);
      	}	
    	$this->tpl = $tpl;
  	}/*}}}*/

	function sub_act_resep_baru_not_billed($base)/*{{{*/
    {
        //if($this->S['userdata']->pid == 1) $base->db->debug = 1;

        # cek apakah pasien sudah discharge
        if ( intval($this->get_var('regpid')) )
        {
            $d = $base->dbQuery("SELECT bill_status, is_discharged, is_inpatient FROM regpatient WHERE regpid = " . $this->get_var('regpid'));
            if ( $d->fields['is_discharged'] == 't' )
            {
                $this->page_msg = "Proses GAGAL ! \n Pasien sudah keluar, silakan muat ulang halaman untuk mengupdate data";
                return $this->sub_resep_baru_not_billed($base);
            }
            else if ( $d->fields['is_inpatient'] == 't' && $d->fields['bill_status'] == 2 )
            {
                $this->page_msg = "Proses GAGAL ! \n Pasien sudah dikonfirmasi oleh perawat, silakan muat ulang halaman untuk mengupdate data";
                return $this->sub_resep_baru_not_billed($base);
            }
        }
        else
        {
            $this->page_msg = "Data pasien tidak valid, silakan muat ulang halaman";
            return $this->sub_resep_baru_not_billed($base);
        }

        // s: inputan dari radiologi, motong stok ostomatis
        $citem = $this->get_var('citem');
        $kode_brg = $this->get_var('ckode_brg');
        $periode_id = $this->get_var('cperiode_id');
        $nama_brg = $this->get_var('cnama_brg');
        $qty_apotek = $this->get_var('cstok');
        $qty_rs = $this->get_var('cstok_rs');
        $jumlah = $this->get_var('cjumlah');
        $harga = $this->get_var('charga');
        $kode_satuan = $this->get_var('ckode_satuan');  

        $from = $this->get_var('from');
        $jmid = $this->get_var('jmid');    

        if($citem && count($citem) > 0 && is_array($citem)) 
        {
            $res = $base->dbQuery("SELECT no_reg, pid FROM regpatient WHERE regpid=".$this->get_var('regpid'));
            $this->P['pid'] = $res->fields['pid'];
            $this->P['dr_id'] = $this->get_var('doctor_id');
            $this->P['noreg_new'] = $res->fields['no_reg'];         
            $this->P['kode_gk'] = $base->dbGetone("SELECT kode_otoritas_d FROM mst_otoritas_d WHERE kode_gk_asli='RAD'");
            $this->P['keterangan'] = 'Automatically reduce stock from radiologi';

            foreach($citem as $croid => $varr) 
            {
                foreach($varr as $mbid => $cmbidval) 
                {   
                    $this->P['roid'][] = $croid;                
                    $this->P['kode_brg'][] = $kode_brg[$croid][$mbid];
                    $this->P['periode_id'][] = $periode_id[$croid][$mbid];
                    $this->P['nama_brg'][] = $nama_brg[$croid][$mbid];
                    $this->P['qty_apotek'][] = $qty_apotek[$croid][$mbid];
                    $this->P['qty_rs'][] = $qty_rs[$croid][$mbid];
                    $this->P['jumlah'][] = $jumlah[$croid][$mbid];
                    $this->P['harga'][] = $harga[$croid][$mbid];
                    $this->P['kode_satuan'][] = $kode_satuan[$croid][$mbid];
                }
            }
        }

        $rs_log = $base->dbquery("SELECT * FROM radiologi_stok_history WHERE 1=2");
        // e: inputan dari radiologi, motong stok ostomatis
        //$base->db->debug = true;  

         /*echo "<pre>";
         print_r($citem);        
         echo "</pre>";
        //$base->db->debug = true;  
         echo "<pre>";
         print_r($this->Q);      
         echo "</pre>";      
         echo "<pre>";
         print_r($this->P);      
         echo "</pre>";
         die('NOT BILLED IN RADIOLOGI');*/
    $ok = true;
    $page = $this->get_var('page');
        $base->kcfg['soft_error'] = true;
        $base->db->beginTrans();
        
    $kode_gk = $this->get_var('kode_gk');
        # $this->_lock_sql($base, $kode_gk) ;             
        $this->inventory_lock_system($base,$kode_gk,$kode_brg);
        
        //VARIABLE
        $regpid         = $this->get_var('regpid');
        $pid            = $this->get_var('pid');        
        $tambahan_kasir = $this->get_var('tambahan_kasir');
        $penrek         = $this->get_var('penrek');
	$id_resep       = $this->get_var('id_resep');

	//CEK NOT BIL ATAU BUKAN JIKA PINTU MASUKNYA DARI EDIT PADA PENUNJANG REHAB MEDIK
	if($id_resep){
	        $cek_bill = $base->dbGetone("SELECT not_billed FROM transaksi WHERE kode_trans = ".$id_resep);
	}
        //CEK NOT BIL ATAU BUKAN JIKA PINTU MASUKNYA DARI EDIT PADA PENUNJANG REHAB MEDIK

        $nores          = $this->get_var('nores2');
        $trans_date     = $this->get_var('trans_date');
        // var list insert barang
        $kode_brg       = $this->get_var('kode_brg');
        $nama_brg       = $this->get_var('nama_brg');
        $banyak         = $this->get_var('jumlah');
        $harga_satuan   = $this->get_var('harga');
        $kode_satuan    = $this->get_var('kode_satuan');
        $periode_id     = $this->get_var('periode_id');
        $roid           = $this->get_var('roid'); // inputan dari radiologi, motong stok ostomatis
        
        $is_rawatinap   = false;
        
        $tipe_admit     = $this->get_admit_type($base,$regpid);
        if($penrek=='yes') $tambahan_kasir='yes';       
        if ($tipe_admit == '0') $is_rawatinap = true;               
        $nama_pasien    = $base->dbGetOne("SELECT (name_real) as nama FROM person WHERE pid='$pid'");
        $psn_prshn      = $base->dbGetOne("select ifirm_id from regpatient where regpid='".$regpid."'");
        $rawat_inap     = $base->dbGetOne("select is_inpatient from regpatient where regpid='".$regpid."'");
        
        $record['status']        = 0;
        $record['kode_gk']       = $this->get_var('kode_gk');
        $record['kode_dr']       = $this->get_var('dr_id');
        //$record['total']       = $this->get_var('total');
        $record['nama_pasien']   = $nama_pasien;        
        $record['noreg']         = $regpid;
        $record['is_paid']       = 't';
        $record['is_paketrawat'] = 't';
        $record['is_perusahaan'] = ($psn_prshn!="")?'t':'f';
        $record['noreg_new']     = $this->get_var('noreg_new');
        $record['modify_id']     = $_SESSION['userdata']->pid;
        $record['create_id']     = $_SESSION['userdata']->pid;
        //$record['total_nett']  = $this->get_var('total');
        $record['asal_pasien']   = ($is_rawatinap==true)?'RAWAT INAP':'RAWAT JALAN';
        $record['norm']          = $pid;
        $record['nama_pasien']   = $base->dbGetOne("select name_real from person where pid='".$pid."'");
        $record['nama_user']     = $base->dbGetOne("select name_real from person where pid='".$_SESSION['userdata']->pid."'");
        $record['keterangan']    = $this->get_var('keterangan');                    
                
        //echo $rawat_inap;
        if ($rawat_inap=='t')
        {
            $current_bed_nr=$base->dbGetOne("select current_bed_nr from regpatient where regpid='".$regpid."'");
            $kode_ruang=$base->dbGetOne("select hcid from vhotel_bed where hbid=$current_bed_nr");
        }
        else
        {
            $kode_ruang=$base->dbGetOne("select current_dept_nr from regpatient where regpid=".$regpid."");
        }
        
        $record['kode_ruang']=$kode_ruang;
        
        if($id_resep!='') $real_trans_date = $trans_date; else $real_trans_date = 'now()';      
        
        if($real_trans_date=='') $real_trans_date = 'now()';
        
        $record['tanggal']  = $real_trans_date;
        
        if($id_resep!='')
        {
            // cek dulu jumlah lama sebelum edit, kalo jumlah baru lebih besar maka batalkan proses edit
            //foreach($_SESSION['input_res'] as $kk=>$vv)           
            foreach($kode_brg as $kk=>$kd_brg)
            {               
                $sat_kcl = $base->dbgetone("SELECT kode_satuan FROM mst_barang WHERE kode_brg = '".$kd_brg."'");                
                $rscek   = $base->dbquery("SELECT a.kode_brg,a.banyak, a.kode_satuan
                                         FROM transaksi_d a
                                         WHERE a.kode_brg = '".$kd_brg."' AND a.kode_trans = ".$id_resep." ");
                if(!$rscek->EOF)
                {                                                
                    $jmlh_lama=$base->dbGetOne("select get_convert_satuan('".$rscek->fields['banyak']."','".$kd_brg."','".$rscek->fields['kode_satuan']."','".$sat_kcl."')");
                }
                $jmlh_baru = $base->dbGetOne("select get_convert_satuan('".ceil($banyak[$kk])."','".$kd_brg."','".$kode_satuan[$kk]."','".$sat_kcl."')");
                if($jmlh_baru > $jmlh_lama)
                {
                    echo "<script language='JavaScript'>alert('".$base->getLang('Jumlah baru untuk item ').$nama_brg[$kk]." ".$base->getLang("yang diedit tidak boleh lebih besar dari jumlah lama. Kalau lebih besar, buat resep baru. Jumlah lama : ").$jmlh_lama." ".str_replace(" ","",$rscek->fields['kode_satuan']).". ".$base->getLang("Jumlah baru")." : ".$jmlh_baru." ".str_replace(" ","",$kode_satuan[$kk]).".');</script>";
                    die("<script language='javascript'>window.location.replace('?mod=patient_obat&cmd=edit_resep_not_billed&id_resep=$id_resep&pid=$pid&regpid=$regpid&".MYSID."');</script>");
                    //return $this->sub_resep_baru_not_billed($base);
                    
                }
            }
            
            //delete transaksi
      require_once($base->kcfg['basedir'] . 'templates/v5/modules/inventory/inventory_transaction/inventory_transaction.php');        
      $app = new inventory_transaction($base);
      $ok = $app->delete_resep($base, $regpid, $id_resep, $_SESSION['userdata']->pid, 'boolean','u');

            if(!$ok)
            {
                $base->db->rollbackTrans();
                die("<script language='JavaScript'>alert(".$base->getLang('Edit pemakaian obat dan alkes tidak dapat dilakukan').");window.close();</script>");
            }
        }
                
        //if (is_array($_SESSION['input_res']))
        if (!empty($kode_brg))
        {
            $std_tuslah = $this->get_tuslah($base);
            $total = 0;
            foreach ($kode_brg as $kk => $vv){
                $total += $harga_satuan[$kk]*$banya[$kk];
            }
            $record['total_nett']   = $total;
            $record['total']        = $total;
            #$record['no_resep']= ($id_resep=='')?$this->get_next_noresep($base,$is_rawatinap):$nores;
            # $record['no_resep']     = $id_resep == '' ? $this->_get_next_noresep($base, $regpid) : $nores;
	    $record['no_resep']     = $id_resep == '' ? $this->get_no_resep_rev($base, 'f', $record['kode_gk']) : $nores;
	    if($id_resep){
		     $record['not_billed']   = $cek_bill;
	    }else{
		    $record['not_billed']   = 't';
	    }
//            $record['not_billed']   = 't'; BUGS KARENA DI PINTU REHAB MEDIK
  //          $record['not_billed']   = $cek_bill;
            $sqls = array();
            $sql  = "SELECT * FROM transaksi WHERE 1=2";
            $rs   = $base->dbquery($sql);
            $sql  = "SELECT * FROM transaksi_d WHERE 1=2";
            $rss  = $base->dbquery($sql);
                
            $record['kode_trans'] = $base->dbGetOne("select nextval('public.transapotik_seq'::text) as tid");
            $sql = $base->db->getInsertSQL($rs,$record);            
            $ok  = $base->dbquery($sql);
            
            if (!$ok) {
                $base->db->rollbackTrans();
                if($citem && count($citem) > 0 && is_array($citem)) {
                    $ret['err'] = 2;
                    $ret['msg'] = 'Proses insert transaksi gagal!.';
                    return $ret;
                } else
                    die('Proses insert transaksi gagal!.');
            }
            
            $ifirm_id = $this->get_firm_id_by_reg($base,$regpid);
            // masuk ke gl trans
            $rec_gl = array();
            $rec_gl['gttid'] = 10;
            $rec_gl['description'] = 'GS PID#'.$nama_pasien." ".$pid;
            $rec_gl['modify_id'] = $_SESSION['userdata']->pid;
            $rec_gl['create_id'] = $_SESSION['userdata']->pid;
            $rec_gl['trans_date'] = 'now()';//$real_trans_date;
            $rec_gl['gcid'] = 1;
            $rec_gl['is_posted'] = 'f';
            $rec_gl['kode_gk'] = $record['kode_gk'];
            $rec_gl['other_id'] = $pid;
            $rec_gl['reff_id'] = $this->get_var('dr_id');
            $rec_gl['regpid'] = $regpid;
            $rec_gl['reff_name'] = $nama_pasien;
            $rec_gl['reff_code'] = $record['no_resep'];
            
            $rs_gl = $base->dbquery("SELECT * FROM gl_trans WHERE 1=2");
            $sql_insert = $base->db->getInsertSQL($rs_gl,$rec_gl);
            
      if($ok)
                 $ok  = $base->dbquery($sql_insert);
            
            $gltid_curr  = $base->dbgetone("Select currval('gl_trans_gltid_seq')");
            $rs_gl_d_ins = $base->dbquery("SELECT * FROM gl_transdetail WHERE 1=2");
            
            //foreach($_SESSION['input_res'] as $k=>$v)

      $data = array();
            foreach($kode_brg as $k => $kde_brg)
            {
        $kd_brg = $kde_brg;
                if(!$ok) break;
                
                //if($ifirm_id != '') $rec['is_dijamin'] = 't';
                if($this->get_var('is_dijamin')=='t'){
                    $rec['harga_jaminan'] = $harga_satuan[$k];
                }else{
                    $rec['harga_jaminan'] = 0;
                }
                $rec['periode_id']      = $periode_id;
                $rec['kode_brg']        = $kde_brg;
                $rec['banyak']          = ceil($banyak[$k]);
                $rec['jumlah']          = ceil($banyak[$k])*$harga_satuan[$k];
                $rec['harga_satuan']    = $harga_satuan[$k];                        
                if($harga_satuan[$k]==0 || $harga_satuan[$k] =='' || $harga_satuan[$k] == 'null')
                {
                    $base->db->rollbackTrans();
                    if($citem && count($citem) > 0 && is_array($citem)) {
                        $ret['err'] = 2;
                        $ret['msg'] = 'Belum Ada Harga Untuk item ".$nama_brg[$k]."';
                        return $ret;
                    } else
                        die("<script language='JavaScript'>alert('Belum Ada Harga Untuk item ".$nama_brg[$k]."');window.close();</script>");
                }

                $rec['kode_trans']      = $record['kode_trans'];
                $rec['kode_satuan']     = $kode_satuan[$k];
                $rec['kode_trans_d']    = $base->dbgetOne("select nextval('public.transapotik_d_seq'::text) as tdid");          
                $rec['gttid_type']      = $rec['kode_trans_d'];
                $rec['nama_barang']     = $nama_brg[$k];
                #$rec['id_dijamin']      = $this->get_var('is_dijamin');
                $rec['is_dijamin']      = $psn_prshn != "" ? 't' : 'f';
                $rec['hargaratarata']   = $base->dbGetOne("select get_avg_value_new('".$kde_brg."','".$kode_satuan[$k]."')");
                $rec['not_billed']      = 't';

                # DEFAULT DARI RUANGAN BPHID = 40
                $rec['bphid']           = 40;

                $sql_insert = $base->db->getInsertSQL($rss,$rec);
                //echo $sql_insert . '<br>';
                
        if($ok)
          $ok  = $base->dbquery($sql_insert);

                // s: inputan dari radiologi, motong stok ostomatis
                if($ok && $citem && count($citem) > 0 && is_array($citem)) 
                {
                    $rec_log = array();
                    $rec_log['roid'] = $roid[$k];
                    $rec_log['kode_trans_d'] = $rec['kode_trans_d'];
                    $rec_log['create_id'] = $_SESSION['userdata']->pid;

                    $sqli_log = $base->db->getInsertSQL($rs_log,$rec_log);
                    $ok  = $base->dbquery($sqli_log);
                }                
                // e: inputan dari radiologi, motong stok ostomatis
                
                if (!$ok) {
                    $base->db->rollbackTrans();
                    die('Proses insert transaksi detail gagal!.');
                }
                                    
                $sat_kcl = $base->dbGetOne("select kode_satuan from mst_barang where kode_brg='".$kde_brg."'");
                $byk_psn = $base->dbGetOne("select get_convert_satuan('".ceil($banyak[$k])."','".$kde_brg."','".$kode_satuan[$k]."','".$sat_kcl."')");
                
                if($byk_psn < 0) 
        {
                    $ok = false;
                    break;
        }
        
        /**
                $sql_stok_real="SELECT SUM(a.vol*b.isikecil/ff.isikecil) AS stok FROM gl_transdetail a
                                INNER JOIN barang_satuan b ON(a.kode_brg=b.kode_brg AND a.kode_satuan=b.kode_satuan)
                                INNER JOIN mst_barang c ON(a.kode_brg=c.kode_brg)
                                INNER JOIN mst_kel_brg d ON(c.kel_brg=d.kel_brg AND d.coa_inv=a.coaid)
                                INNER JOIN barang_satuan ff ON(a.kode_brg=ff.kode_brg AND TRIM(ff.kode_satuan)=TRIM('".$kode_satuan[$k]."'))
                                WHERE a.kode_brg='".$kde_brg."' AND a.kode_gk=".$record['kode_gk']." AND
                                      a.kode_satuan NOTNULL AND a.reff_date NOTNULL AND a.vol NOTNULL
                                      AND DATE(a.reff_date) > DATE(NOW()) AND DATE(a.trans_date)<=DATE(NOW())";
        **/
         $sql_stok_real = "SELECT get_valid_qty('{$kd_brg}', '{$kode_satuan[$k]}', '{$record['kode_gk']}') AS stok";
         $rs_stok_real = $base->dbQuery($sql_stok_real);
         $banyak_stok = $rs_stok_real->fields['stok'];                                                                              
                 if($banyak_stok < $byk_psn) 
         {
           //$base->db->rollbackTrans();
           //die( "KURANG??? $banyak_stok :: $byk_psn :: $jum_pesan");

            $ok = false;
                    $msg_error = 'Stok '.$nama_brg[$k].' tidak mencukupi. Proses Gagal !';
            break;
         }              

                if (!$ok) break;                                

         
        /**
                // masukin ke gl_transdetail
                //UPDATE: FARID jika in_patients=true maka coa nya ke cogs_inpatient
                $fields_change = ($rawat_inap=='t')?'coa_cogs_inpatient':'coa_cogs'; 
                $sqlgl = "SELECT a.kode_brg,c.coa_inv,c.".$fields_change.",c.kode_satuan, 
                                (CASE WHEN a.vol<0 THEN a.reff_id ELSE a.gltdid END) AS stock_id , a.reff_date,
                                CASE WHEN a.reff_date<=now() THEN 0 ELSE SUM(a.vol * b.isikecil) END As volume_sisa
                        FROM barang_satuan b,
                                 gl_transdetail a
                                 LEFT JOIN (SELECT a.coa_inv,a.".$fields_change.",b.kode_brg,b.kode_satuan 
                                            FROM mst_kel_brg a, mst_barang b 
                                            Where b.kel_brg = a.kel_brg 
                                            AND b.kode_brg ='".$kde_brg."'
                                            ) c ON (a.kode_brg=c.kode_brg) 
                        Where a.kode_brg IS NOT NULL AND a.kode_gk IS NOT NULL AND a.vol IS NOT NULL 
                                    AND a.reff_date IS NOT NULL AND a.reff_date > '".$real_trans_date."' AND a.kode_satuan IS NOT NULL 
                                    AND a.kode_brg=b.kode_brg AND a.kode_satuan=b.kode_satuan 
                                    AND a.kode_brg ='".$kde_brg."' AND kode_gk= ".$record['kode_gk']." 
                                    AND a.trans_date <= '".$real_trans_date."' 
                        GROUP BY a.kode_brg,(CASE WHEN a.vol<0 THEN a.reff_id ELSE a.gltdid END), 
                                         a.reff_date , c.coa_inv,c.".$fields_change.", c.kode_satuan
                        Having CASE WHEN a.reff_date <= now() THEN 0 ELSE SUM(a.vol * b.IsiKecil) END > 0 
                        ORDER BY a.reff_date";
                $rs_gl_d = $base->dbquery($sqlgl);
                
                //echo $sqlgl;
                $NewJml = 0;
                $pIsi = 0;
                $pSelisih = 0;
                
                while(!$rs_gl_d->EOF)
                {
                    if(!$ok) break;
                    
                    $pIsi = $rs_gl_d->fields['volume_sisa'];
                                            
                    if($NewJml < 0)
                            $pSelisih = $pIsi - (-1 * $NewJml);
                    else
                            $pSelisih = $pIsi - $banyak[$k];

                    if($pSelisih >= 0)
                    {
                            if($NewJml < 0)
                                    $pKurangi = -1 * ($NewJml);
                            else
                                    $pKurangi = $banyak[$k];
                    }
                    else
                            $pKurangi = $pIsi;
                    
                    //inv                   
                    $rec_gl_d = array();
                    $rec_gl_d['gltid']           = $gltid_curr;
                    $rec_gl_d['gttid']           = '10';
                    $rec_gl_d['coaid']           = $rs_gl_d->fields['coa_inv'];
                    $rec_gl_d['vol']             = $pKurangi * -1;
                    $rec_gl_d['kode_satuan']     = $rs_gl_d->fields['kode_satuan'];
                    $rec_gl_d['credit']          = $pKurangi * $rec['hargaratarata'];
                    $rec_gl_d['credit_curr']     = $pKurangi * $rec['hargaratarata'];
                    $rec_gl_d['detailnote']      = 'GS BRG#'.$kde_brg.' '.$nama_barang[$k];
                    $rec_gl_d['modify_id']       = $_SESSION['userdata']->pid;
                    $rec_gl_d['create_id']       = $_SESSION['userdata']->pid;
                    $rec_gl_d['trans_date']      = 'now()';//$real_trans_date;
                    $rec_gl_d['gcid']            = 1;
                    $rec_gl_d['gttid_type']      = $v['kode_trans_d'];
                    $rec_gl_d['kode_brg']        = $kde_brg;
                    $rec_gl_d['kode_gk']         = $record['kode_gk'];
                    $rec_gl_d['reff_id']         = $rs_gl_d->fields['stock_id'];
                    $rec_gl_d['regpid']          = $regpid;
                    $rec_gl_d['reff_code']       = $record['no_resep'];
                    $rec_gl_d['other_reff_code'] = $nama_pasien;
                    $rec_gl_d['reff_date']       = $rs_gl_d->fields['reff_date'];
                    $rec_gl_d['other_id']        = $pid;
                    $rec_gl_d['coid']            = $rs_gl_d->fields['coid'];
            
                    $sql_insert = $base->db->getInsertSQL($rs_gl_d_ins,$rec_gl_d);
                    
                    if($ok)
                    $ok  = $base->dbquery($sql_insert);
                    
                    if (!$ok) break;
                    
                    $gltdid_inv = $base->dbgetone("Select currval('gl_transdetail_gltdid_seq')");
                    
                    // cogs     
                    $rec_gl_d = array();
                    $rec_gl_d['gltid']       = $gltid_curr;
                    $rec_gl_d['gttid']       = '10';
                    $rec_gl_d['coaid']       = $rs_gl_d->fields[$fields_change];
                    $rec_gl_d['vol']         = $pKurangi;
                    $rec_gl_d['kode_satuan'] = $rs_gl_d->fields['kode_satuan'];
                    $rec_gl_d['debet']       = $pKurangi * $rec['hargaratarata'];
                    $rec_gl_d['debet_curr']  = $pKurangi * $rec['hargaratarata'];
                    $rec_gl_d['detailnote']  = 'GS BRG#'.$kde_brg.' '.$nama_barang[$k];
                    $rec_gl_d['modify_id']   = $_SESSION['userdata']->pid;
                    $rec_gl_d['create_id']   = $_SESSION['userdata']->pid;
                    $rec_gl_d['trans_date']  = 'now()';//$real_trans_date;
                    $rec_gl_d['gcid']        = 1;
                    $rec_gl_d['gttid_type']  = $v['kode_trans_d'];
                    $rec_gl_d['kode_brg']    = $kde_brg;
                    $rec_gl_d['kode_gk']     = $record['kode_gk'];
                    $rec_gl_d['reff_id']     = $gltdid_inv;
                    $rec_gl_d['regpid']      = $regpid;
                    $rec_gl_d['reff_code']   = $record['no_resep'];
                    $rec_gl_d['coid']        = $rs_gl_d->fields['coid'];
                                                                            
                    $sql_insert = $base->db->getInsertSQL($rs_gl_d_ins,$rec_gl_d);
                    
                    if($ok)
                       $ok  = $base->dbquery($sql_insert);
                
                    if($pSelisih >= 0)
                            break;
                    else
                            $NewJml = $pSelisih;
                                                                    
                    $rs_gl_d->movenext();
                } ///END WHILE                  

        **/

        $rec['kode_gk'] = $record['kode_gk'];
        $rec['qty'] = $rec['banyak'];
        $rec['avg'] = $rec['hargaratarata'];
        $data['items'][] = $rec;

            } //END FOREACH

      if ($ok)
      {
        require_once($base->kcfg['basedir'] . 'templates/v5/modules/inventory/inventory_transaction/inventory_transaction.php');        
        $app = new inventory_transaction($base);
        $data['regpid'] = $regpid;
        $data['pid'] = $pid;
        $data['gttid'] = 10;
        $data['begin_trans'] = false;
        $data['lock_trans'] = false;
        $data['reff_code'] = $record['no_resep'];;
        $data['other_reff_code'] = $nama_pasien;
        $data['gltid'] = $gltid_curr;
        $data['post_gl'] = false;
        $data['check_pid'] = true;

        //create gl_transdetail & update inventory_daily
        $ok = $app->inventory_min($base, $data,'boolean');
        //testah
      }
            
      if (!$ok) 
      {
        $base->db->rollbackTrans();
                $this->page_msg = $base->getLang("Proses Gagal [201] !");
                return $this->sub_resep_baru_not_billed($base);
      }

        }
        else
        {
                    $base->db->rollbackTrans();
                    $this->page_msg = $base->getLang("Tidak ada Item yang di pesan");
            if($citem && count($citem) > 0 && is_array($citem)) {
                $ret['err'] = 2;
                $ret['msg'] = $base->getLang("Tidak ada Item yang di pesan");
                return $ret;
            } else
                    return $this->sub_resep_baru_not_billed($base);
        }       
        
      // comment
        if($base->db->debug)
        {
            $base->db->rollbackTrans();

            if($citem && count($citem) > 0 && is_array($citem)) {
                $ret['err'] = 2;
                $ret['msg'] = 'DEBUG FROM PENGGUNAAN OBAT';
                return $ret;
            } 

            die("TEST: {$this->page_msg}");
        }

    //luki: semua trans barang harus autopost!
    if ($ok)
    {
      $sql = "UPDATE gl_trans SET is_posted='t' WHERE gltid='{$gltid_curr}'";
      $ok = $base->dbquery($sql);
    }
    
      if ($ok)
        {
            if ($this->get_var('from_or') == 'yes') 
            { //from mod=detail_pasop
                $sql = "SELECT * FROM or_order_trobat WHERE 1=2";
                $rs = $base->dbquery($sql);
                $kode_trans = $record['kode_trans'];
                $record = array();
                $record['ooid'] = $this->get_var('ooid');
                $record['kode_trans'] = $kode_trans;
                $record['modify_id'] = $_SESSION['userdata']->pid;
                $record['create_id'] = $_SESSION['userdata']->pid;
                $sql = $base->db->getInsertSql($rs,$record);
                $ok = $base->dbquery($sql);
                if ($ok)
                {
                    $base->db->commitTrans();
                    if($tambahan_kasir=='yes') 
                    {   
                        $_SESSION['input_res'] = '';
                        unset($_SESSION['input_res']);
                        die('<script language="javascript">
                        window.opener.location.reload();
                        window.close();
                        </script>');
                    }
                    if($citem && count($citem) > 0 && is_array($citem)) {
                        $ret['err'] = 1;                        
                        return $ret;
                    } 
                    $tpl = $base->getMessagePage($base->getLang('Resep Sudah Diproses.').'<script language="javascript">
                    window.opener.location.replace(\'?mod=detail_pasop&ooid='.$this->get_var('ooid').'&regpid='.$regpid.
                    '&pid='.$pid.'&rnd='.rand(1,10000).'&'.MYSID.'\');window.close();</script><input type="button" value="'.
                    $base->getLang('Tutup').'" class="buttons" onClick="window.opener.location.replace(\'?mod=detail_pasop&regpid='.
                    $regpid.'&pid='.$pid.'&rnd='.rand(1,10000).'&'.MYSID.'\');window.close();">');
                    $_SESSION['input_res'] = '';
                    unset($_SESSION['input_res']);
                }
                else
                {               
                    $this->page_msg = str_replace("\n","",addslashes("Error: ".$base->db->errorMsg()." [$sql]"));   
                    $base->db->rollbackTrans();
                    if($citem && count($citem) > 0 && is_array($citem)) {
                        $ret['err'] = 1;                        
                        $ret['msg'] = $this->page_msg;
                        return $ret;
                    } else
                        return $this->sub_resep_baru($base);
                }
            }
            elseif($from=='rehab')
            {
                $base->db->commitTrans();
                die('<script language="javascript">window.opener.location.reload();window.close();</script>');
            }   
            else
            {
                $base->db->commitTrans();
                if($tambahan_kasir=='yes') {    
                    $_SESSION['input_res'] = '';
                    unset($_SESSION['input_res']);
                    die('<script language="javascript">window.opener.location.reload();window.close();</script>');                          
                }                   
                if ($_SESSION['from_or'] == 'yes'){
                        $tpl = $base->getMessagePage($base->getLang('Resep Sudah Diproses.').'<script language="javascript">window.close();
                        </script><input type="button" value="'.$base->getLang('Tutup').'" class="buttons" onClick="window.close();">');
                }
                if($citem && count($citem) > 0 && is_array($citem)) {
                    $ret['err'] = 1;                        
                    return $ret;
                }
                if($page == 'pengkajian_ranap_obat')
                    die('<script language="javascript">window.opener.location.replace(\'?mod=ranap_pengkajian_obat_not_billed&page='.$page.'&regpid='.$regpid.'&pid='.$pid.'&rnd='.rand(1,10000).
                    '&'.MYSID.'\');window.close();</script>');
                elseif ($page == 'newframe')
                    die('<script language="javascript">window.opener.refreshAfterAdd();window.close();</script>');
                else{ 
                    die('<script language="javascript">window.opener.location.replace(\'?mod=patient_obat_not_billed&page=consumable&regpid='.$regpid.'&pid='.$pid.'&rnd='.rand(1,10000).
                    '&'.MYSID.'\');window.close();</script>');
                    /*$tpl = $base->getMessagePage($base->getLang('Resep Sudah Diproses.').'<script language="javascript">
                    window.opener.location.replace(\'?mod=patient_obat&cmd=penggunaan_obat_list_not_billed&regpid='.$regpid.'&pid='.$pid.'&rnd='.rand(1,10000).
                    '&'.MYSID.'\');window.close();</script><input type="button" value="'.$base->getLang('Tutup').'" class="buttons" 
                    onClick="window.opener.location.replace(\'?mod=patient_obat&cmd=penggunaan_obat_list_not_billed&regpid='.$regpid.'&pid='.$pid.'&rnd='.rand(1,10000).
                    '&'.MYSID.'\');window.close();">');*/
                }
                $_SESSION['from_or'] = '';
                $_SESSION['input_res'] = '';
                unset($_SESSION['input_res']);
            }
    }
    else
        {       
                if($edit_msg != "") //menampilkan pesan jika jumlah barang lebih besan dari stok
                {                   
                    $this->page_msg = str_replace("\n","",addslashes($edit_msg));
                }
                else
                {
                    $this->page_msg = str_replace("\n","",addslashes("DB Error: $sql_insert ".$base->db->errorMsg()." $sql {$this->_sqlku}"));
                }
                $base->db->rollbackTrans();
                if($citem && count($citem) > 0 && is_array($citem)) {
                    $ret['err'] = 1;
                    $ret['msg'] = $this->page_msg;
                    return $ret;
                } else
                    return $this->sub_resep_baru($base);
     }  
    $this->tpl = $tpl;
 }/*}}}*/

	  function sub_edit_resep_not_billed($base)/*{{{*/
	  {
			$regpid = @intval($this->get_var('regpid',0));
			$id_resep = @intval($this->get_var('id_resep',0));
			//check kalau2 bill sudah di closed ...
			$sql = "SELECT bpid FROM bill_patient_row WHERE bphid=16 AND regpid=$regpid AND bill_id=$id_resep";
			$bpid = $base->dbGetOne($sql);
			if ($bpid != '')
			{
				$this->tpl = $base->getMessagePage('<b><font color="red">ERROR<br> Edit tidak bisa dilakukan<br>Bila nomor tagihan pasien sudah di buat oleh kasir<br>atau pasien sudah melakukan pembayaran</font></b><br><input type="button" class="buttons" value="Tutup" onClick="window.close();">');
				return;
			}
		return $this->sub_resep_baru_not_billed($base);
	  }/*}}}*/

	  function sub_edit_resep_gas_medis($base)/*{{{*/
	  {
			$regpid = @intval($this->get_var('regpid',0));
			$id_resep = @intval($this->get_var('id_resep',0));
			//check kalau2 bill sudah di closed ...
			$sql = "SELECT bpid FROM bill_patient_row WHERE bphid=54 AND regpid=$regpid AND bill_id=$id_resep";
			$bpid = $base->dbGetOne($sql);
			if ($bpid != '')
			{
				$this->tpl = $base->getMessagePage('<b><font color="red">ERROR<br> Edit tidak bisa dilakukan<br>Bila nomor tagihan pasien sudah di buat oleh kasir<br>atau pasien sudah melakukan pembayaran</font></b><br><input type="button" class="buttons" value="Tutup" onClick="window.close();">');
				return;
			}
		return $this->sub_resep_baru_gas_medis($base);
	  }/*}}}*/
	  
      function sub_get_isi_kecil($base) /*{{{*/
      {
          $kode_brg = $this->get_var('kode_brg');
          $kode_satuan = $this->get_var('kode_satuan');
          
          $isi_kecil = $base->dbGetOne("SELECT get_isikecil('".$kode_brg."','".$kode_satuan."')");
          
          $dtJSON = array();
          if($rs->EOF)
          {
              $dtJSON[] = array('status'=>'0');
          }
          else
          {   
              $dtJSON[] = array('status'=>'1');
              $dtJSON[] = array('isi_kecil'=>$isi_kecil);
          }
              
          die(json_encode($dtJSON));
      }/*}}}*/
	  
	  
	  //erik menu obat/alkes
	function sub_patient_obat_ip_menu($base)/*{{{*/
	{
		#$base->db->debug=true;
        $mod = $this->get_var('mod');
		$cmd = $this->get_var('cmd');
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$tpl = $base->_get_tpl('patient_obat_ip_menu.html');
		$tpl->defineDynamicBlock('row');
		$tpl->assign('VPID',$pid);
		$tpl->assign('VREGPID',$regpid);
        $from  = $this->get_var('from');
        //echo "mod=".$mod." cmd=".$cmd." pid=".$pid." regpid=".$regpid;
		
		$menu_list = array(
		'PEMAKAIAN_OBAT' 		=> 	array(
									'mod'	=> 'patient_obat_menu',
									'url' 	=> "?mod=patient_obat_menu&page=consumable&regpid=$regpid&pid=$pid&".MYSID,
									'judul' => $base->getLang('Pemakaian Obat/Alkes/BHP'),
									),
		'PEMAKAIAN_OBAT2' 		=> 	array(
									'mod'	=> 'patient_obat_not_billed',
									'url' 	=> "?mod=patient_obat_not_billed&page=consumable&regpid=$regpid&pid=$pid&".MYSID,
									'judul' => $base->getLang('Pemakaian Obat/Alkes/BHP (Tidak Ditagihkan)'),
									),
		'DAILY_DOSE' 	 		=> 	array(
									'mod'	=> 'patient_daily_dose',
									'url' 	=> "?mod=patient_daily_dose&page=consumable&regpid=$regpid&pid=$pid&".MYSID,
									'judul' => $base->getLang('Resep Harian'),
									),
		'PEMAKAIAN_OBATAPOTIK' 	=> 	array(
									'mod'	=> 'patient_obat_apotik',
									'url' 	=> "?mod=patient_obat_apotik&page=consumable&regpid=$regpid&pid=$pid&".MYSID,
									'judul' => $base->getLang('Transaksi Resep Harian dari Apotik'),
									),
        'SUMMARY_OBAT_ALKES'    =>  array(
                                    'mod'   => 'patient_summary_obat_alkes',
                                    'url'   => "?mod=patient_summary_obat_alkes&page=consumable&regpid=$regpid&pid=$pid&".MYSID,
                                    'judul' => $base->getLang('Riwayat Obat / Alkes'),

                                    ),
        'PENG_OAM'              =>  array(
                                    'mod'   => 'rajal_pengobatan_oam',
                                    'url'   => "?mod=rajal_pengobatan_oam&page=rajal_pengobatan_oam&regpid=$regpid&pid=$pid&".MYSID,
                                    'judul' => $base->getLang('Pengobatan OAM'),
                                    ),
        );
		
        //cari flaging rawat inap pd patient, jika true hidden=======
        $sqlCRI = "SELECT is_inpatient FROM regpatient 
        WHERE regpid='$regpid'";
        $resCRI = $base->dbquery($sqlCRI);
        $cekCRI = $resCRI->fields['is_inpatient'];

	//cek pid user login
	$sqlCDOC = "SELECT is_doctor FROM person WHERE pid=".$_SESSION['userdata']->pid;
        $resDOC = $base->dbquery($sqlCDOC);
        $cekDOC = $resDOC->fields['is_doctor'];
		
		
		foreach($menu_list as $k => $v){
			//cek kalo dokter hidden pemakaian obat
			/*if(($k=='PEMAKAIAN_OBAT' || $k=='PEMAKAIAN_OBAT2')&&($cekDOC=='t')){
				continue;
			}*/
			//cek kalo rawat jalan hiden dadosnya
			if(($k=='DAILY_DOSE' || $k=='PEMAKAIAN_OBATAPOTIK')&&($cekCRI=='f')){
				continue;
			}
			$current = "";
			if($mod==$v['mod']){ $current = ' class="current" '; }
			$tpl->assignDynamic('row', array(
			'vurl'     	=> $v['url'],
			'vcurrent' 	=> $current,
			'vjudul'	=> $v['judul'],
			));
			$tpl->parseConcatDynamic('row');
			
		}
        
        if($this->get_var('from')=='rehab')
            return $tpl;
        else
		  $this->tpl = $tpl;
	}/*}}}*/
	

    function sub_daily_dose_list($base)/*{{{*/
    {
        //$base->db->debug = true;
        $page = $this->get_var('page');
        $d = new dateparse;
        $tpl = $base->_get_tpl('patient_daily_dose.html');
        $asal = 'billed';
        $regpid     = @intval($this->get_var('regpid'));
        $kode_obat  = $this->get_var('kode_obat');
        $nama_obat  = $this->get_var('nama_obat');
        $satuan     = $this->get_var('satuan');
        $ruang      = $this->get_var('ruang');
        $doc_id     = $this->get_var('doc_id');
        $penrek     = $this->get_var('penrek');
        if($penrek=='') $tpl->assign('none', '');
        else $tpl->assign('none', 'none');
        
        $this->_fill_static_pemakaian($base,$tpl);
        $pid = @intval($this->get_var('pid'));
        
        //inisialisasi display daily dose ERIK=======================
        //cari flaging rawat inap pd patient, jika true hidden=======
        if($regpid){ $addregpid = "AND a.regpid = '$regpid'"; }else{ $addregpid=""; }
        
        $sqlCRI = "SELECT
                                    a.bill_status, a.regpid,a.pid,a.reg_date,is_discharged, a.is_inpatient,
                                    (SELECT b.name_formal FROM department b WHERE b.did=a.current_dept_nr) AS dept,
                                    (SELECT z.name_real||' '||y.ir_code FROM person z,emp y WHERE z.pid=a.doctor_id AND z.pid=y.pid) AS doctor
                                    , a.create_id as pid_user, a.referrer_notes as diag_awal
                            FROM regpatient a
                            WHERE pid='$pid' $addregpid
                                    AND parent_regpid IS NULL 
                                    AND is_discharged='f'
                            order by a.regpid DESC";
        $resCRI = $base->dbquery($sqlCRI);
        $cekCRI = $resCRI->fields['is_inpatient'];
        //cari bilstatus ama is discharge ===========================
        $sqlbd = "SELECT a.bill_status, a.regpid, a.is_discharged
                            FROM regpatient a
                            WHERE a.regpid='{$regpid}'";
        $resbd = $base->dbquery($sqlbd);
        $paskon = $resbd->fields['bill_status'];
        $paspul = $resbd->fields['is_discharged'];
        
        //print_r($paskon."<br>".$paspul);
        
        if($cekCRI=='f'){
            $display_daily_dose = 'none';
        }else{
            $display_daily_dose = '';
        }
        
        $tpl->assign(array(
            'VDISPLAY_DAILY_DOSE' => $display_daily_dose,
        ));
        
        //--------data header
        $sql = "SELECT a.*,(select MAX(regpid) from regpatient where pid=a.pid and is_perjanjian ='f')as max_regpid,
                                c.name_real,c.name_marga,c.addr_str,d.name_formal,
                                (SELECT nama FROM list_dokter e WHERE e.pid=a.doctor_id) AS nama_dokter,
                                (SELECT h.class_name||','||h.room_prefix||h.room_nr||','||h.bed_prefix||h.bed_nr 
                                 FROM vhotel_allbed h WHERE h.hbid=a.current_bed_nr) as namabed
                        FROM regpatient a,person c, department d
                        WHERE a.regpid='{$regpid}' AND a.pid=c.pid AND a.current_dept_nr=d.did";

        $rs = $base->dbquery($sql);
        if ($rs->EOF)
        {
            $this->tpl = $base->getMessagePage($base->getLang('Data registrasi pasien tidak ditemukan'));
            return;
        }

        $tpl->assign(array(
            'NODEL'       => $base->getlang('Data tidak bisa di delete karena sudah pernah ditransaksikan.\nSilahkan hubungi bagian apotek'),
            'VREGPID'       => $regpid,
            'penrek'        => $penrek,
            'VPID'          => $rs->fields['pid'],
            'NOREG'         => $this->get_admit_id($rs->fields['regpid']),
            'VNOREG'        => $this->get_medical_record_id($rs->fields['pid']),
            'NAME_UNIT'   => $rs->fields['name_formal'],
            'NAME_REAL'   => (@intval($rs->fields['pid'])==0)?$rs->fields['nama_bebas']:$rs->fields['name_real'],
            'NAME_FAMILY' => (@intval($rs->fields['pid'])==0)?'':$rs->fields['name_marga'],
            'VALT'          => $rs->fields['addr_str'],
            'RUANG'         => $rs->fields['namabed'],
            'DOCTOR_ID'   => $rs->fields['doctor_id'],
            'VKODE_OBAT'  => $kode_obat,
            'VNAMA_OBAT'  => $nama_obat,
            'VJML_OBAT'   => '',
            'EQ'              => $equ,
            'EQCLASS'     => $kls,
            'REGPID'        => $regpid,
            'PID'             => $this->get_var('pid'),
            'VJUMLAH'     => $jml,
            'SID'           => MYSID,
            'NAME_DOKTER' => $rs->fields['nama_dokter'],
            'FUNCTION'    => $base->getLang('Fungsi'),
            'USER'        =>$base->getLang('User'),
            'PAGE'        =>$page,
        ));

        //untuk daily tambahan by erik============================
        $valdados = "";
        if(($paskon=="2")&&($paspul==true)){
            $valdados = "none";    
        }    
        $tpl->defineDynamicBlock('rowd');
        $tpl->assign(array(
            'Judul_Baru'      => $base->getlang('Pemakaian Obat dan Alkes'),
            'Judul_Daily'     => $base->getlang('Resep Harian'),
            'VALDADOS'      => $valdados,
            
            'NAMAITEM'        => $base->getlang('Nama Obat'),
            'DOSIS/HARI'      => $base->getlang('Pemberian Obat/Hari'),
            'BANYAK HARI'     => $base->getlang('Banyak Hari'),
            'MULAI'             => $base->getlang('Pemberian'),
            'SELESAI'           => $base->getlang('Selesai'),
            'TOTBERI'           => $base->getlang('Total Jml Obat'),
            'DIBERI'            => $base->getlang('Jml Obat Diberi'),
            'SISA'              => $base->getlang('Sisa Obat Diberi'),
            'SIGNA'             => $base->getlang('Signa'),
            'STATUS'            => $base->getlang('Status'),
        ));
    
        $sqlr = "select count(*) as jml from transaksi_daily td where td.noreg=$regpid AND td.type_data='1' ";
        $rsrr = $base->dbquery($sqlr);
        $jml = $rsrr->fields['jml'];
        if ($jml>0)
        {
            $sqld = "select td.kode_trans, td.tgl_resep, td.no_resep, td.kode_dr, td.nama_user, f.*, COALESCE(x.diberi,0) as diberi,td.kode_gk 
                             from transaksi_daily td 
                                        INNER JOIN transaksi_daily_d f ON (td.kode_trans=f.kode_trans)
                                        LEFT JOIN (SELECT t.kode_trans_daily, tr.kode_trans_d_daily, tr.kode_brg, sum(tr.banyak) as diberi 
                                                FROM transaksi t INNER JOIN transaksi_d tr ON (t.kode_trans=tr.kode_trans AND t.noreg=$regpid)
                                                GROUP BY t.kode_trans_daily, tr.kode_trans_d_daily, tr.kode_brg
                                        ) x ON (x.kode_trans_daily=td.kode_trans AND x.kode_trans_d_daily=f.kode_trans_d_awal AND x.kode_brg=f.kode_brg)
                             where td.noreg=$regpid
                                        AND td.kode_trans = f.kode_trans 
                                        AND td.type_data='1'
                             ORDER BY td.tgl_resep DESC,  td.no_resep, td.kode_trans ASC, f.kode_trans_d ASC";
            // $this->myprint_r($sqld);
            $rsrd = $base->dbquery($sqld);
            $no = 0; 
            $noresep = "";
            
            $img_puyer = "<img src='images/tree1.gif' style='border:none;' />";
            while(!$rsrd->EOF)
            {
                
                if($noresep!=$rsrd->fields['no_resep']){
                    $no++;
                    $edit_d   = '<a href="#" onclick="edit_row_d(\''.$rsrd->fields['kode_trans'].'\', this, \'edit\');">
                                                <img src="images/icon/note.gif" border=0></a>';
                    $hapus_d  = '<a href="#" onclick="delete_row_d(\''.$rsrd->fields['kode_trans'].'\', this, \'del\');">
                                                <img src="images/cancel_admission.gif" border=0></a>';
                    $fungsi_d = $edit_d." &nbsp; ".$hapus_d;
                    if(($paskon=="2")&&($paspul==true)){
                        $fungsi_d = "";
                    }    
                    if ($rsrd->fields["is_confirmed"] == "t")
                    {
                        $is_confirm = "yes";
                    }                    
                    else
                    {
                        $is_confirm = "no";
                    }
                    
                    $tpl->assignDynamic('rowd',array(
                        'VNORES_D'         => '['.$rsrd->fields['no_resep'].']',
                        
                        'VNO_D'              => $no,
                        'DATE_D'             => $d->dbtstamp2string(substr($rsrd->fields['tgl_resep'],0,10)),
                        'VUSER_D'          => $rsrd->fields['nama_user'], 
                        'VDOKTER_D'        => $base->dbGetOne("select nama from list_dokter where pid='".$rsrd->fields['kode_dr']."'"),
                        'VFUNC_D'            => $fungsi_d,
                        'ROWID_D'              => $rsrd->fields['kode_trans'],
                        'LOCATIONEDIT_D'   => '?mod=patient_obat_daily_v2&cmd=resep_daily_v2&kode_gk='.$rsrd->fields['kode_gk'].
                                                                    '&id_resep='.$rsrd->fields['kode_trans'].'&pid='.$this->get_var('pid').'&regpid='.$regpid.'&'.MYSID,
                        'LOCATIONDEL_D'    => '?mod=patient_obat&cmd=hapus_resep_daily&transid='.$rsrd->fields['kode_trans'].'
                                                                    &pid='.$this->get_var('pid').'&regpid='.$regpid.'&'.MYSID,
                        'LOCATIONDETAIL_D' => '?mod=patient_obat&cmd=detail_resep_daily&transid='.$rsrd->fields['kode_trans'].'
                                                                    &pid='.$this->get_var('pid').'&regpid='.$regpid.'&'.MYSID,
                        'ISCONFM_D'        => "yes",//$is_confirm,
                    ));
                }else{
                    $tpl->assignDynamic('rowd',array(
                        'VNORES_D'  => '',
                        'DATE_F'      => '',
                    
                        'VNO_D'       => '',
                        'DATE_D'      => '',
                        'VUSER_D'   => '', 
                        'VDOKTER_D' => '',
                        'VFUNC_D'     => '',
                    ));
                }
                $banyaknya = explode(".",$rsrd->fields['banyak']);
                if($banyaknya[1]>0){
                    $banyaknya[0] = $banyaknya[0].".".$banyaknya[1];
                }
                $ktrans_daily = $rsrd->fields['kode_trans'];
                $kbrg_daily   = $rsrd->fields['kode_brg'];
    
                
                $vtotalobat   = round($rsrd->fields['duration']*$banyaknya[0],0);
                $vdiberi      = $rsrd->fields['diberi'];
                $vsisa        = $vtotalobat - $vdiberi;
                
                $tanggal_f    = $base->dbGetOne("SELECT date('".$rsrd->fields['tgl_resep']."')+".@intval($rsrd->fields['duration'])."-1 ");
                $tpl->assignDynamic('rowd',array(
                    'DATE_F'      => $d->dbtstamp2string($tanggal_f),
                    'VNAMAITEM' => $rsrd->fields['nama_barang'],
                    'VHARI'       => $rsrd->fields['duration'],
                    'VDOSIS'      => $banyaknya[0]." ".$rsrd->fields['kode_satuan'],
                    'VTOTOBAT'  => $vtotalobat,
                    'VDIBERI'   => $vdiberi,
                    'VSIGNA'      => $rsrd->fields['signa'],
                    'VSISA'       => (($vsisa<1)||(strtolower($rsrd->fields['status'])=='stop'))? $vsisa : "<font color='#FF0000'>".$vsisa."</font>",
                    'VSTATUS'   => ($rsrd->fields['status']==2)? 'STOP' : '-',
                ));
                $noresep  = $rsrd->fields['no_resep'];
                
                //B:detail racikan
                if($kbrg_daily=='OBT00000') {
                    $sql_puyer = "SELECT a.* FROM transaksi_daily_puyer_d a
                                                        JOIN transaksi_daily_d b ON (b.kode_trans_d=a.kode_trans_d)
                                                WHERE b.kode_trans_d=".$rsrd->fields['kode_trans_d']."
                                                ORDER BY a.kode_trans_d_pd
                                            ";
                    $rs_puyer = $base->dbQuery($sql_puyer);
                    
                    $no2 = 1;
                    $tr_detail_puyer = "";
                    while(!$rs_puyer->EOF) 
                    {
                        $nma_brg = $img_puyer.' '.$rs_puyer->fields['nama_barang'];
                        $banyak = $rs_puyer->fields['banyak'].' '.$rs_puyer->fields['kode_satuan'];
                        $hari = $rsrd->fields['duration'];
                        $cari_dosis = $base->dbQuery("SELECT dosis,satuan_dosis FROM mst_barang WHERE kode_brg='{$rs_puyer->fields['kode_brg']}'");
                        
                        if($cari_dosis->fields['satuan_dosis'] == $rs_puyer->fields['kode_satuan']) {
                            $vtotalobat = ceil($banyaknya[0]*$banyak/$cari_dosis->fields['dosis']);
                            $vtotalobat = $hari*$vtotalobat;
                        } else {
                            $vtotalobat = round($hari*$banyak,0);
                        }
                        
                        $tr_detail_puyer .= "<tr>
                                                                    <td>&nbsp;</td>
                                                                    <td>&nbsp;</td>
                                                                    <td>&nbsp;</td>
                                                                    <td align='left'>$nma_brg</td>
                                                                    <td align='center'>$banyak</td>
                                                                    <td align='center'>$hari</td>
                                                                    <td>&nbsp;</td>
                                                                    <td align='center'><b>$vtotalobat</b></td>
                                                                    <td>&nbsp;</td>
                                                                    <td>&nbsp;</td>
                                                                    <td>&nbsp;</td>
                                                                    <td>&nbsp;</td>
                                                                    <td>&nbsp;</td>
                                                                </tr>";
                        $rs_puyer->moveNext();
                    }
                } else {
                    $tr_detail_puyer = '';
                }
                $tpl->assignDynamic('rowd',array(
                    'VTR_PUYER' => $tr_detail_puyer,
                ));
                //E:detail racikan
                
                //echo "$paskon $paspul";
                $tpl->parseConcatDynamic('rowd');
                $rsrd->moveNext();
            }
        }
        else
        {
            $tpl->assign(array(
                'rowd'=>"<tr bgcolor=\"#DEE0E0\"><td align=\"center\" colspan=\"16\">".$base->getLang('Data Tidak ditemukan')."&nbsp;</td></tr>"
            ));
        }   
        if($this->get_var('from')=='rehab')
            return $tpl;
        else
          $this->tpl = $tpl;
    }/*}}}*/

	//erik ddose
	function sub_daily_dose_list_asli($base)/*{{{*/
	{
		//$base->db->debug = true;
        $page = $this->get_var('page');
		$d = new dateparse;
		$tpl = $base->_get_tpl('patient_daily_dose.html');
		$asal = 'billed';
		$regpid		= @intval($this->get_var('regpid'));
		$kode_obat	= $this->get_var('kode_obat');
		$nama_obat	= $this->get_var('nama_obat');
		$satuan		= $this->get_var('satuan');
		$ruang		= $this->get_var('ruang');
		$doc_id 	= $this->get_var('doc_id');
		$penrek 	= $this->get_var('penrek');
		if($penrek=='') $tpl->assign('none', '');
		else $tpl->assign('none', 'none');
		
		$this->_fill_static_pemakaian($base,$tpl);
		$pid = @intval($this->get_var('pid'));
        
        //inisialisasi display daily dose ERIK=======================
        //cari flaging rawat inap pd patient, jika true hidden=======
        if($regpid){ $addregpid = "AND a.regpid = '$regpid'"; }else{ $addregpid=""; }
        
        $sqlCRI = "SELECT
          a.bill_status, a.regpid,a.pid,a.reg_date,is_discharged, a.is_inpatient,
          (SELECT b.name_formal FROM department b WHERE b.did=a.current_dept_nr) AS dept,
          (SELECT z.name_real||' '||y.ir_code FROM person z,emp y WHERE z.pid=a.doctor_id AND z.pid=y.pid) AS doctor
          , a.create_id as pid_user, a.referrer_notes as diag_awal
        FROM regpatient a
        WHERE pid='$pid' $addregpid
            AND parent_regpid IS NULL 
            AND is_discharged='f'
        order by a.regpid DESC";
        $resCRI = $base->dbquery($sqlCRI);
        $cekCRI = $resCRI->fields['is_inpatient'];
        //cari bilstatus ama is discharge ===========================
        $sqlbd = "SELECT a.bill_status, a.regpid, a.is_discharged
        FROM regpatient a
        WHERE 1=1 $addregpid";
        $resbd = $base->dbquery($sqlbd);
        $paskon = $resbd->fields['bill_status'];
        $paspul = $resbd->fields['is_discharged'];
        
        //print_r($paskon."<br>".$paspul);
        
        if($cekCRI=='f'){
            $display_daily_dose = 'none';
        }else{
            $display_daily_dose = '';
        }
        
        $tpl->assign(array(
					'VDISPLAY_DAILY_DOSE' => $display_daily_dose,
        ));
        
		//--------data header
        $sql = "SELECT a.*,(select MAX(regpid) from regpatient where pid=a.pid and is_perjanjian ='f')as max_regpid,c.name_real,c.name_marga,c.addr_str,d.name_formal,
        (SELECT nama FROM list_dokter e WHERE e.pid=a.doctor_id) AS nama_dokter,
        (SELECT f.class_name||','||g.room_prefix||g.room_nr||','||h.bed_prefix||h.bed_nr FROM hotel_class f,hotel_room g,hotel_bed h WHERE f.hcid=g.hcid AND g.hrid=h.hrid AND h.hbid=a.current_bed_nr) as namabed
        FROM regpatient a,person c, department d
        WHERE a.regpid='{$regpid}' AND a.pid=c.pid AND a.current_dept_nr=d.did";

        $rs = $base->dbquery($sql);
        if ($rs->EOF)
        {
            $this->tpl = $base->getMessagePage($base->getLang('Data registrasi pasien tidak ditemukan'));
            return;
        }

        $tpl->assign(array(
        'NODEL'     => $base->getlang('Data tidak bisa di delete karena sudah pernah ditransaksikan.\nSilahkan hubungi bagian apotek'),
        'VREGPID'	=> $regpid,
        'penrek'	=> $penrek,
        'VPID'		=> $rs->fields['pid'],
        'NOREG' 	=> $this->get_admit_id($rs->fields['regpid']),
        'VNOREG' 	=> $this->get_medical_record_id($rs->fields['pid']),
        'NAME_UNIT' => $rs->fields['name_formal'],
        'NAME_REAL' => (@intval($rs->fields['pid'])==0)?$rs->fields['nama_bebas']:$rs->fields['name_real'],
        'NAME_FAMILY' => (@intval($rs->fields['pid'])==0)?'':$rs->fields['name_marga'],
        'VALT'		=> $rs->fields['addr_str'],
        'RUANG' 	=> $rs->fields['namabed'],
        'DOCTOR_ID' => $rs->fields['doctor_id'],
        'VKODE_OBAT'=> $kode_obat,
        'VNAMA_OBAT'=> $nama_obat,
        'VJML_OBAT'	=> '',
        'EQ' 		=> $equ,
        'EQCLASS' 	=> $kls,
        'REGPID'	=> $regpid,
        'PID'		=> $this->get_var('pid'),
        'VJUMLAH' 	=> $jml,
        'SID' 		=> MYSID,
        'NAME_DOKTER' => $rs->fields['nama_dokter'],
        'FUNCTION'	=> $base->getLang('Fungsi'),
        'USER' =>$base->getLang('User'),
        'PAGE'=>$page,
        ));

		//untuk daily tambahan by erik============================
		$valdados = "";
		if(($paskon=="2")&&($paspul==true)){
			$valdados = "none";    
		}    
		$tpl->defineDynamicBlock('rowd');
		$tpl->assign(array(
		'Judul_Baru'	=> $base->getlang('Pemakaian Obat dan Alkes'),
		'Judul_Daily'	=> $base->getlang('Resep Harian'),
		'VALDADOS'      => $valdados,
		
		'NAMAITEM'		=> $base->getlang('Nama Obat'),
		'DOSIS/HARI'	=> $base->getlang('Pemberian Obat/Hari'),
		'BANYAK HARI'	=> $base->getlang('Banyak Hari'),
		'MULAI'			=> $base->getlang('Pemberian'),
		'SELESAI'		=> $base->getlang('Selesai'),
		'TOTBERI'		=> $base->getlang('Total Jml Obat'),
		'DIBERI'		=> $base->getlang('Jml Obat Diberi'),
		'SISA'			=> $base->getlang('Sisa Obat Diberi'),
		'SIGNA'			=> $base->getlang('Signa'),
		'STATUS'		=> $base->getlang('Status'),
		));
    
		$sqlr = "select count(*) as jml from transaksi_daily td where td.noreg=$regpid AND td.type_data='1' ";
		$rsrr = $base->dbquery($sqlr);
		$jml = $rsrr->fields['jml'];
		if ($jml>0)
		{
			$sqld = "select td.kode_trans, td.tgl_resep, td.no_resep, td.kode_dr, td.nama_user, f.*, COALESCE(x.diberi,0) as diberi,td.kode_gk 
					 from transaksi_daily td 
					 INNER JOIN transaksi_daily_d f ON (td.kode_trans=f.kode_trans)
					 LEFT JOIN (SELECT t.kode_trans_daily, tr.kode_brg, sum(tr.banyak) as diberi 
					 			FROM transaksi t INNER JOIN transaksi_d tr ON (t.kode_trans=tr.kode_trans AND t.noreg=$regpid)
								GROUP BY t.kode_trans_daily, tr.kode_brg
					 			) x ON (x.kode_trans_daily=td.kode_trans AND x.kode_brg=f.kode_brg)
					 where td.noreg=$regpid
					 AND td.kode_trans = f.kode_trans 
					 AND td.type_data='1'
					 ORDER BY td.tgl_resep DESC,  td.no_resep, td.kode_trans ASC";
					 
			$rsrd = $base->dbquery($sqld);
			$no = 0; 
			$noresep = "";
			while(!$rsrd->EOF)
			{
				
				if($noresep!=$rsrd->fields['no_resep']){
					$no++;
					 $edit_d   = '<a href="#" onclick="edit_row_d(\''.$rsrd->fields['kode_trans'].'\', this, \'edit\');">
					 <img src="images/icon/note.gif" border=0></a>';
					$hapus_d  = '<a href="#" onclick="delete_row_d(\''.$rsrd->fields['kode_trans'].'\', this, \'del\');">
					<img src="images/cancel_admission.gif" border=0></a>';
					$fungsi_d = $edit_d." &nbsp; ".$hapus_d;
					if(($paskon=="2")&&($paspul==true)){
						$fungsi_d = "";
					}    
					if ($rsrd->fields["is_confirmed"] == "t")
					{
						$is_confirm = "yes";
					}                    
					else
					{
						$is_confirm = "no";
					}
					
					$tpl->assignDynamic('rowd',array(
					'VNORES_D'	=> '['.$rsrd->fields['no_resep'].']',
					
					'VNO_D'		=> $no,
					'DATE_D'	=> $d->dbtstamp2string(substr($rsrd->fields['tgl_resep'],0,10)),
					'VUSER_D'   => $rsrd->fields['nama_user'], 
					'VDOKTER_D'	=> $base->dbGetOne("select nama from list_dokter where pid='".$rsrd->fields['kode_dr']."'"),
					'VFUNC_D'	=> $fungsi_d,
					'ROWID_D'		   => $rsrd->fields['kode_trans'],
					'LOCATIONEDIT_D'   => '?mod=patient_obat_daily_v2&cmd=resep_daily_v2&kode_gk='.$rsrd->fields['kode_gk'].
										  '&id_resep='.$rsrd->fields['kode_trans'].'&pid='.$this->get_var('pid').'&regpid='.$regpid.'&'.MYSID,
					'LOCATIONDEL_D'    => '?mod=patient_obat&cmd=hapus_resep_daily&transid='.$rsrd->fields['kode_trans'].'
											&pid='.$this->get_var('pid').'&regpid='.$regpid.'&'.MYSID,
					'LOCATIONDETAIL_D' => '?mod=patient_obat&cmd=detail_resep_daily&transid='.$rsrd->fields['kode_trans'].'
											&pid='.$this->get_var('pid').'&regpid='.$regpid.'&'.MYSID,
					'ISCONFM_D'        => "yes",//$is_confirm,
					));
				}else{
					$tpl->assignDynamic('rowd',array(
					'VNORES_D'	=> '',
					'DATE_F'	=> '',
				
					'VNO_D'		=> '',
					'DATE_D'	=> '',
					'VUSER_D'   => '', 
					'VDOKTER_D'	=> '',
					'VFUNC_D'	=> '',
					));
				}
				$banyaknya = explode(".",$rsrd->fields['banyak']);
				if($banyaknya[1]>0){
					$banyaknya[0] = $banyaknya[0].".".$banyaknya[1];
				}
				$ktrans_daily = $rsrd->fields['kode_trans'];
				$kbrg_daily   = $rsrd->fields['kode_brg'];
	
				
				$vtotalobat	  = round($rsrd->fields['duration']*$banyaknya[0],0);
				$vdiberi	  = $rsrd->fields['diberi'];
				$vsisa		  = $vtotalobat - $vdiberi;
				
				$tanggal_f 	  = $base->dbGetOne("SELECT date('".$rsrd->fields['tgl_resep']."')+".@intval($rsrd->fields['duration'])."-1 ");
				$tpl->assignDynamic('rowd',array(
				'DATE_F'	=> $d->dbtstamp2string($tanggal_f),
				'VNAMAITEM' => $rsrd->fields['nama_barang'],
				'VHARI' 	=> $rsrd->fields['duration'],
				'VDOSIS' 	=> $banyaknya[0]." ".$rsrd->fields['kode_satuan'],
				'VTOTOBAT' 	=> $vtotalobat,
				'VDIBERI' 	=> $vdiberi,
				'VSIGNA' 	=> $rsrd->fields['signa'],
				'VSISA' 	=> (($vsisa<1)||(strtolower($rsrd->fields['status'])=='stop'))? $vsisa : "<font color='#FF0000'>".$vsisa."</font>",
				'VSTATUS' 	=> ($rsrd->fields['status']==2)? 'STOP' : '-',
				));
				$noresep  = $rsrd->fields['no_resep'];
				//echo "$paskon $paspul";
				$tpl->parseConcatDynamic('rowd');
				$rsrd->moveNext();
			}
		}
		else
		{
			 $tpl->assign(array(
			 'rowd'=>"<tr bgcolor=\"#DEE0E0\"><td align=\"center\" colspan=\"16\">".$base->getLang('Data Tidak ditemukan')."&nbsp;</td></tr>"
			 ));
		}   
		if($this->get_var('from')=='rehab')
            return $tpl;
        else
		  $this->tpl = $tpl;
	}/*}}}*/
	
	
	function sub_penggunaan_obat_list_apotik($base)/*{{{*/
	{
		//$base->db->debug=true;
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$tpl = $base->_get_tpl('patient_penggunaan_obat_apotik.html');
		$dp = new dateparse;
		$tpl->defineDynamicBlock('row');
		$this->_fill_static_pemakaian($base,$tpl);
	
		$tpl->assign(array(
		'Judul_Baru'	=> $base->getLang('Pemakaian Obat Dan Alkes APOTIK'),
		'SID'			=> MYSID,
		'NAMA_OBAT' 	=> $base->getLang('Nama Obat'),
		'JML'			=> $base->getLang('Jumlah'),
		'SAT' 			=> $base->getLang('Satuan'),
		));
		$sql = "SELECT a.tanggal AS tgl_apotek, a.no_resep AS no_resep_apotek, c.tanggal, c.no_resep, b.nama_barang, b.banyak, b.kode_satuan
                FROM transaksi a 
				INNER JOIN transaksi_d b ON (a.kode_trans=b.kode_trans 
					AND a.kode_trans_daily is not NULL 
					AND a.kode_trans_daily<>0 
					AND a.noreg = ".$regpid." )
				INNER JOIN transaksi_daily c ON (a.kode_trans_daily=c.kode_trans AND c.type_data='1')";
		
	//	echo '<PRE>'.$sql.'</PRE>';
		$rs = $base->dbquery($sql);
		if($rs->EOF) $tpl->assign('row','<tr><td colspan="6" align="center">Data Kosong</td></tr>');
		$no = 1;
		$last_no = '';
		
		while(!$rs->EOF)
		{
			if($last_no == $rs->fields['no_resep_apotek'])
			{
				$tpl->assignDynamic('row',array(
				'VNO' 		=> '',
				'DATE2'     => '',
                'VNORES2'   => '',
                'DATE'      => '',
                'VNORES'    => '',
				'VNAMA'		=>  $rs->fields['nama_barang'],
				'VJUMLAH'	=>  @intval($rs->fields['banyak']),
				'VSAT'		=>  $rs->fields['kode_satuan'],
				));
			}
			else
			{
				$tpl->assignDynamic('row',array(
				'VNO' 		=> $no++,
                'DATE2'     => $dp->dbtstamp2stringina($rs->fields['tgl_apotek']).' '.date('H:i', strtotime($rs->fields['tgl_apotek'])),
                'VNORES2'   => $rs->fields['no_resep_apotek'],
				'DATE' 		=> $dp->dbtstamp2stringina($rs->fields['tanggal']).' '.date('H:i', strtotime($rs->fields['tanggal'])),
				'VNORES'	=> $rs->fields['no_resep'],
				'VNAMA'		=> $rs->fields['nama_barang'],
				'VJUMLAH'	=> @intval($rs->fields['banyak']),
				'VSAT'		=> $rs->fields['kode_satuan'],
				));
			}
			$tpl->parseConcatDynamic('row');
			$last_no = $rs->fields['no_resep_apotek'];
			$rs->movenext();
		}
		if($this->get_var('from')=='rehab')
            return $tpl;
        else
		  $this->tpl = $tpl;
	}/*}}}*/

    function sub_cek_barang_ruangan ($base) /*{{{*/
    {
        $regpid = @intval($this->get_var('regpid'));
        $kode_gk = @intval($this->get_var('kode_gk'));
        $kode_brg = $this->get_var('kode_brg');
        $nama_brg = $this->get_var('nama_brg');
        $kode_satuan = $this->get_var('kode_satuan');
        $qty = $this->get_var('qty');
        $msg = "";

        $cek_stok = $base->dbGetone("SELECT get_item_qty_new('$kode_brg', $kode_gk, '$kode_satuan', 'now()')");
        $cek_stok = $cek_stok == '' ? 0 : $cek_stok;

        if ($cek_stok <= 0)
            $msg = "Stok Untuk Item ".$nama_brg." Kosong";

        if ($cek_stok < $qty)
            $msg = "QTY Untuk Item ".$nama_brg." Melebihi Stok Sekarang";

        $periode_date = $this->_get_tanggal_periode_tarif($base, $regpid,'now()');
        $fgid = $this->get_patient_fgid($base, $regpid);
        $hcid = $this->get_patient_default_hcid($base, $regpid);
   
        $sql = "SELECT a.nama_brg, a.kode_brg, a.kode_satuan, b.selling AS harga, b.periode_id
                FROM mst_barang a
                LEFT JOIN (SELECT *
                    FROM mst_harga_perusahaan 
                    WHERE kode_brg = '$kode_brg' AND hcid = $hcid AND fgid = $fgid
                        AND periode_start <= '$periode_date' AND is_active = 't'
                    ORDER BY periode_start DESC LIMIT 1) b ON (a.kode_brg = b.kode_brg AND b.kode_brg = '$kode_brg' AND b.hcid = $hcid AND fgid = $fgid)
               WHERE a.kode_brg = '$kode_brg' AND a.is_aktif = 't'";
        $rs = $base->dbQuery($sql);

        $harga_satuan = $rs->fields['harga'];
        $harga_satuan = $harga_satuan == '' ? 0 : $harga_satuan;

        if ($harga_satuan == 0)
            $msg = "Harga Untuk Item ".$nama_brg." Belum Diset";

        die($msg);
    } /*}}}*/

    function sub_summary_penggunaan_obat_alkes ($base) /*{{{*/
    {
        #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

        $tpl = $base->_get_tpl('summary_penggunaan_obat_alkes.html');

        $is_excel = $this->get_var('is_excel');
        $is_print = $this->get_var('is_print');
        if ($is_excel == 'yes') {
            header('content-type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename=summary_penggunaan_obat_alkes.xls');
            $tpl = $base->_get_tpl('summary_penggunaan_obat_alkes_prn.html');

            // CSS. dadan 2006-08-31
            $filename   = $base->kcfg['basedir']."/images/style.css";
            $fd         = fopen ($filename, "r");
            $css        = fread ($fd, filesize ($filename));
            fclose ($fd);
            $tpl->assign('STYLE.CSS', $css);

            $tpl->defineDynamicBlock('XLSHIDE');
            $tpl->assign('XLSHIDE', '');
        } elseif ($is_print == 'yes')
            $tpl = $base->_get_tpl('summary_penggunaan_obat_alkes_prn.html');

        $dp = New DateParse;
        $tpl->defineDynamicBlock('row');
        $regpid = @intval($this->get_var('regpid'));

        $sql = "SELECT c.pid, d.name_real, c.no_reg, c.reg_date, get_department_name(c.current_dept_nr) AS poli,
                    c.doctor_id, f.class_name AS kelas, f.room_prefix AS ruangan, f.bed_nr AS bed_no, a.kode_brg,
                    a.nama_barang AS nama_brg, a.kode_satuan AS satuan, SUM(a.banyak) AS qty, e.vol AS retur
                FROM transaksi_d a
                INNER JOIN transaksi b ON b.kode_trans = a.kode_trans
                INNER JOIN regpatient c ON c.regpid = b.noreg
                INNER JOIN person d ON d.pid = c.pid
                LEFT JOIN (SELECT regpid, kode_brg, SUM(vol) AS vol
                    FROM gl_transdetail 
                    WHERE gttid = 55 AND gttid_type = 1
                    GROUP BY regpid, kode_brg) e ON a.kode_brg = e.kode_brg AND b.noreg = e.regpid
                LEFT JOIN vhotel_allbed f ON c.current_bed_nr = f.hbid
                WHERE a.kode_brg <> 'OBT00000' AND b.not_billed IS NOT TRUE AND c.regpid = $regpid
                GROUP BY c.pid, d.name_real, c.no_reg, c.reg_date, poli, c.doctor_id, kelas, ruangan, bed_no,
                    a.kode_brg, nama_brg, satuan, retur
                ORDER BY nama_brg";
        $rs = $base->dbQuery($sql);

        if ($rs->EOF)
            $tpl->assign('row', '<tr><td colspan="6" align="center">Data Tidak Ditemukan</td></tr>');

        $no = 1;
        while (!$rs->EOF) {
            $pid = $rs->fields['pid'];
            $nama_pasien = $rs->fields['name_real'];
            $no_reg = $rs->fields['no_reg'];
            $reg_date = $dp->dbtstamp2stringina($rs->fields['reg_date']);
            $doctor_id = $this->_get_doctor_name($base, $rs->fields['doctor_id']);
            $ruangan = $rs->fields['kelas'] == '' ? '' : $rs->fields['kelas'].' / '.$rs->fields['ruangan'].' - '.$rs->fields['bed_no'];
            $poli = $rs->fields['poli'].' / '.$ruangan;

            $tpl->assignDynamic('row', array(
                'VNO'       => $no++,
                'VKODE_BRG' => $rs->fields['kode_brg'],
                'VNAMA_BRG' => $rs->fields['nama_brg'],
                'VSAT'      => $rs->fields['satuan'],
                'VQTY'      => round($rs->fields['qty']),
                'VRETUR'    => round($rs->fields['retur']),
            ));

            $tpl->parseConcatDynamic('row');
            $rs->MoveNext();
        }

        $tpl->assign(array(
            'VREGPID'   => $regpid,
            'TITLE'     => $base->getLang('Riwayat Penggunaan Obat dan Alkes'),
            'SUBTITLE'  => $base->getLang('Daftar Penggunaan Obat / Alkes Billed Dan Not Billed Pasien'),
            'VRM'       => $this->get_medical_record_id($pid),
            'NAMA'      => $base->getLang('Nama Lengkap'),
            'VNAMA'     => $nama_pasien,
            'REG_DATE'  => $base->getLang('Tanggal Registrasi'),
            'VREG_DATE' => $reg_date,
            'NO_REG'    => $base->getLang('No. Registrasi'),
            'VNO_REG'   => $no_reg,
            'POLI'      => $base->getLang('Department'),
            'VPOLI'     => $poli,
            'DOK'       => $base->getLang('Dokter DPJP'),
            'VDOK'      => $doctor_id,
            'KODE_BRG'  => $base->getLang('Kode Obat'),
            'NAMA_BRG'  => $base->getLang('Nama Obat'),
            'SAT'       => $base->getLang('Satuan'),
            'QTY'       => $base->getLang('Jumlah'),
            'RETUR'     => $base->getLang('Retur'),
            'SID'       => MYSID,
        ));

        $this->tpl = $tpl;
    } /*}}}*/

    function sub_pengobatan_oam ($base) /*{{{*/
    {
        // if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

        $tpl = $base->_get_tpl('pengobatan_oam.html');

        $is_excel = $this->get_var('is_excel');
        $is_print = $this->get_var('is_print');
        if ($is_excel == 'yes') {
            header('content-type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename=pengobatan_oam.xls');
            $tpl = $base->_get_tpl('pengobatan_oam_prn.html');

            // CSS. dadan 2006-08-31
            $filename   = $base->kcfg['basedir']."/images/style.css";
            $fd         = fopen ($filename, "r");
            $css        = fread ($fd, filesize ($filename));
            fclose ($fd);
            $tpl->assign('STYLE.CSS', $css);

            $tpl->defineDynamicBlock('XLSHIDE');
            $tpl->assign('XLSHIDE', '');
        } elseif ($is_print == 'yes')
            $tpl = $base->_get_tpl('pengobatan_oam_prn.html');

        $dp = New DateParse;
        $tpl->defineDynamicBlock('row');
        $mod = $this->get_var('mod');
        $page = $this->get_var('page');
        $regpid = @intval($this->get_var('regpid'));
        $pid = @intval($this->get_var('pid'));
        $act = $this->get_var('act');
        $jenis_pengobatan = $this->get_var('jenis_pengobatan');
        $detail_non_oam = $this->get_var('detail_non_oam');
        $status = $this->get_var('status');
        $userid = $_SESSION['userdata']->pid;

        if ($act) {
            $base->db->BeginTrans();

            $sqlco = "SELECT * FROM regpatient WHERE regpid = ".$regpid;
            $rsco = $base->dbQuery($sqlco);

            if ($status == 'delete') {
                $jenis_pengobatan = $newdetail_non_oam = NULL;
                $status_oam = "DELETE";
            } else {
                $status_oam = "UPDATE";
                $newdetail_non_oam = ($jenis_pengobatan == 'NON_OAM') ? $detail_non_oam : NULL;
            }

            if ($rsco->fields['jenis_pengobatan']) {
                $record2 = array();
                $record2['regpid'] = $regpid;
                $record2['pid'] = $pid;
                $record2['jenis_pengobatan'] = $jenis_pengobatan;
                $record2['jenis_pengobatan_old'] = $rsco->fields['jenis_pengobatan'];
                $record2['detail_non_oam'] = $newdetail_non_oam;
                $record2['detail_non_oam_old'] = $rsco->fields['detail_non_oam'];
                $record2['status'] = $status_oam;
                $record2['update_by'] = $record2['create_id'] = $userid;

                $sql = "SELECT * FROM history_pengobatan_oam WHERE 1 = 2";
                $rs = $base->dbQuery($sql);
                $newsql = $base->db->GetInsertSQL($rs, $record2);
                $ok = $base->dbQuery($newsql);
            }

            $record = array();
            $record['jenis_pengobatan'] = $jenis_pengobatan;
            $record['detail_non_oam'] = $newdetail_non_oam;
            $record['oam_by'] = $userid;
            $record['oam_time'] = 'NOW()';

            $sql = "SELECT * FROM regpatient WHERE regpid = ".$regpid;
            $rs = $base->dbQuery($sql);
            $newsql = $base->db->GetUpdateSQL($rs, $record);
            $ok = $base->dbQuery($newsql);

            if ($base->db->debug) {
                $base->db->RollBackTrans();
                die('DEBUG SYSTEM');
            }

            if ($ok) {
                $base->db->CommitTrans();
                $msg = 'Data Berhasil Diproses !!!';
            } else {
                $base->db->RollBackTrans();
                $msg = 'Data Gagal Diproses !!!';
            }

            die('<script language="javascript">
                    window.alert(\''.$msg.'\');
                    window.location.replace(\'?mod='.$mod.'&page='.$page.'&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'\');
                </script>');
        }

        $sql = "SELECT jenis_pengobatan, detail_non_oam, oam_by, oam_time
                FROM regpatient
                WHERE regpid = ".$regpid;
        $rs = $base->dbQuery($sql);

        $jenis_pengobatan = $detail_non_oam = $btn_hapus = '';
        if (!$rs->EOF) {
            $jenis_pengobatan = $rs->fields['jenis_pengobatan'];
            $detail_non_oam = $rs->fields['detail_non_oam'];

            if ($jenis_pengobatan)
                $btn_hapus = '&nbsp;<input type="button" name="hapus" id="hapus" value="Hapus" onclick="delete_oam();" />';
        }

        $sqlh = "SELECT update_time, get_name(update_by) AS user_edit, jenis_pengobatan, jenis_pengobatan_old,
                    detail_non_oam, detail_non_oam_old, status
                FROM history_pengobatan_oam
                WHERE pid = $pid AND regpid = $regpid
                ORDER BY update_time DESC";
        $rsh = $base->dbQuery($sqlh);

        if ($rsh->EOF)
            $tpl->assign('row', '<tr><td align="center" colspan="8">History Kosong</td></tr>');

        $no = 1;
        while (!$rsh->EOF) {
            $history_detail_non_oam = $rsh->fields['detail_non_oam'] == 'Null' ? '' : $rsh->fields['detail_non_oam'];
            $history_detail_non_oam_old = $rsh->fields['detail_non_oam_old'] == 'Null' ? '' : $rsh->fields['detail_non_oam_old'];

            $tpl->assignDynamic('row', array(
                'VNO'           => $no++,
                'VTGLE'         => $dp->dbtstamp2stringina($rsh->fields['update_time']).' '.date('H:i', strtotime($rsh->fields['update_time'])),
                'VUSERE'        => $rsh->fields['user_edit'],
                'VJEN_PENG'     => $rsh->fields['jenis_pengobatan'],
                'VJEN_PENG_OLD' => $rsh->fields['jenis_pengobatan_old'],
                'VDET_PENG'     => $history_detail_non_oam,
                'VDET_PENG_OLD' => $history_detail_non_oam_old,
                'VSTAT'         => $rsh->fields['status'],
            ));

            $tpl->parseConcatDynamic('row');
            $rsh->MoveNext();
        }

        $sqlp = "SELECT 'OAM' AS name, 'OAM' AS id UNION
                SELECT 'NON OAM' AS name, 'NON_OAM' AS id
                ORDER BY id";
        $rsp = $base->dbQuery($sqlp);

        $sqljp = "SELECT 'CH' AS name, 'CH' AS id UNION
                SELECT 'SP' AS name, 'SP' AS id UNION
                SELECT 'KINA' AS name, 'KINA' AS id
                ORDER BY id";
        $rsjp = $base->dbQuery($sqljp);

        $tpl->assign(array(
            'VMOD'          => $mod,
            'VPAGE'         => $page,
            'VREGPID'       => $regpid,
            'VPID'          => $pid,
            'TITLE'         => $base->getLang('Pengobatan OAM'),
            'JEN_PENG'      => $base->getLang('Jenis Pengobatan'),
            'CBJEN_PENG'    => $rsp->getMenu2('jenis_pengobatan', $jenis_pengobatan, true, false, 0, 'class="textbox" id="jenis_pengobatan" onChange="changeDetail();"'),
            'DET_PENG'      => $base->getLang('Detail Non OAM'),
            'CBDET_PENG'    => $rsjp->getMenu2('detail_non_oam', $detail_non_oam, true, false, 0, 'class="textbox" id="detail_non_oam"'),
            'BTN_DEL'       => $btn_hapus,
            'SUBTITLE'      => $base->getLang('History Pengobatan OAM'),
            'TGLE'          => $base->getLang('Tanggal Edit'),
            'USERE'         => $base->getLang('User Edit'),
            'OLD'           => $base->getLang('Lama'),
            'STAT'          => $base->getLang('Status'),
            'SID'           => MYSID,
        ));

        $this->tpl = $tpl;
    } /*}}}*/

    function _get_next_po_ruang_detail($kode_po,$i)
    {
        if ($i <10){$nomor=$kode_po.'-000'.$i;}
        elseif ($i <100){$nomor=$kode_po.'-00'.$i;}
        elseif ($i <1000){$nomor=$kode_po.'-0'.$i;}
        else {$nomor=$kode_po.'-'.$i;}
        return $nomor;
    }

    /**
        * @author nur.ihsan@teramedik.com 2023-07-04
        * @description dibuat untuk stop resep langsung per resep bukan per item
    **/
    function sub_stop_resep_daily($base) /*{{{*/
    {
        // $base->db->debug = true;
        $regpid = $this->get_var('regpid');
        $pid    = $this->get_var('pid');
        $transid = $this->get_var('transid');

        $user = $_SESSION['userdata']->pid;
        $time = 'now()';
        $base->kcfg['soft_error'] = true;
        $base->db->beginTrans();

        $ok = $base->dbQuery("UPDATE transaksi_daily_d SET status = 2, tanggal_stop = now() WHERE kode_trans = $transid");

        if( $ok ) {
            $ok = $base->dbQuery("UPDATE transaksi_daily SET is_done='t' WHERE kode_trans = " . $transid);
            if ( $ok ) {
                $ok = $base->dbQuery("UPDATE note_patient SET is_closed='t' WHERE kode_trans = " . $transid);
            }
        }

        if($base->db->debug || !$ok)
        {
            $base->db->rollBackTrans();
            print_r($base->db->ErrorMsg());
            if ($base->db->debug) die('END OF DEBUG');
            else die('ERROR');
        }

        if($ok) $base->db->commitTrans();

        $base->kcfg['soft_error'] = false;

        die('<script language="javascript">'.$alert.'window.location.replace(\'index5.php#m/patient/patient_medication/?pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'\');</script>');

    } /*}}}*/

	function sub_act_resep_baru_gas_medis ($base) /*{{{*/
    {
        // if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

        # cek apakah pasien sudah discharge
        if ( intval($this->get_var('regpid')) )
        {
            $d = $base->dbQuery("SELECT b.name_real, b.pid, a.ifirm_id, bill_status, is_discharged, is_inpatient, a.current_bed_nr, a.current_dept_nr
								FROM regpatient a
								JOIN person b ON a.pid = b.pid
								WHERE regpid = " . $this->get_var('regpid'));
            if ( $d->fields['is_discharged'] == 't' )
            {
                $this->page_msg = "Proses GAGAL ! \n Pasien sudah keluar, silakan muat ulang halaman untuk mengupdate data";
                return $this->sub_resep_baru_gas_medis($base);
            }
            else if ( $d->fields['is_inpatient'] == 't' && $d->fields['bill_status'] == 2 )
            {
                $this->page_msg = "Proses GAGAL ! \n Pasien sudah dikonfirmasi oleh perawat, silakan muat ulang halaman untuk mengupdate data";
                return $this->sub_resep_baru_gas_medis($base);
            }
        }
        else
        {
            $this->page_msg = "Data pasien tidak valid, silakan muat ulang halaman";
            return $this->sub_resep_baru_gas_medis($base);
        }

        $base->kcfg['soft_error'] = false;

        $base->db->beginTrans();

        $page           = $this->get_var('page');
        $kode_gk        = $this->get_var('kode_gk');
        $this->inventory_lock_system($base,$kode_gk,$kode_brg);

        $regpid         = $this->get_var('regpid');
        $pid            = $this->get_var('pid');
        $tambahan_kasir = $this->get_var('tambahan_kasir');
        $id_resep       = $this->get_var('id_resep');
        $nores          = $this->get_var('nores2');
        $trans_date     = $this->get_var('trans_date');
        $tipe_admit     = $this->get_admit_type($base, $regpid);
        $penrek         = $this->get_var('penrek');
        $nama_pasien    = $d->fields['name_real'];
        $psn_prshn      = $d->fields['ifirm_id'];
        $rawat_inap     = $d->fields['is_inpatient'];
        $is_rawatinap   = false;
        
        $kode_brg       = $this->get_var('kode_brg');
        $nama_brg       = $this->get_var('nama_brg');
		$banyak         = $this->get_var('total_volume');
        $harga_satuan   = $this->get_var('harga');
        $kode_satuan    = $this->get_var('kode_satuan_default');
        $satuan_dosis   = $this->get_var('kode_satuan');
        $isi_dosis      = $this->get_var('isi_dosis',1);
        $periode_id     = $this->get_var('periode_id');
        $is_consignee   = $this->get_var('is_consignee');
		$dosis_gas		= $this->get_var('dosis_gas');
        $from = $this->get_var('from');
        $jmid = $this->get_var('jmid');

		if($penrek=='yes') $tambahan_kasir='yes';		
		if ($tipe_admit == '0') $is_rawatinap = true;
		
		$record['status']		 = 0;
		$record['kode_gk']		 = $this->get_var('kode_gk');
		$record['kode_dr']		 = $this->get_var('dr_id');
		$record['nama_pasien']	 = $nama_pasien;		
		$record['noreg']		 = $regpid;
		$record['is_paid']		 = 't';
		$record['is_paketrawat'] = 't';
		$record['is_perusahaan'] = ($psn_prshn!="")?'t':'f';
		$record['noreg_new']	 = $this->get_var('noreg_new');
		$record['modify_id'] 	 = $_SESSION['userdata']->pid;
		$record['create_id'] 	 = $_SESSION['userdata']->pid;
		$record['total_nett']	 = $this->get_var('total');
		$record['asal_pasien']	 = ($is_rawatinap==true)?'RAWAT INAP':'RAWAT JALAN';
		$record['norm'] 		 = $d->fields['pid'];
		$record['nama_pasien']	 = $d->fields['name_real'];
		$record['nama_user']	 = $base->dbGetOne("select name_real from person where pid='".$_SESSION['userdata']->pid."'");
		$record['keterangan']	 = $this->get_var('keterangan');					
		
		//echo $rawat_inap;
		if ($rawat_inap=='t') {
			$current_bed_nr	= $d->fields['current_bed_nr'];
			$kode_ruang		= $base->dbGetOne("select hcid from vhotel_bed where hbid=$current_bed_nr");
		} else {
			$kode_ruang	= $d->fields['current_bed_nr'];
		}
		
		$record['kode_ruang']	= $kode_ruang;
		
		if($id_resep!='') 
			$real_trans_date = $base->dbGetone("select tgl_resep from transaksi a where a.kode_trans = $id_resep"); 
		else 
			$real_trans_date = 'now()';		
			
		$record['tanggal']	= $real_trans_date;
		
		if($id_resep!='')
		{
			$total=0;
			foreach($kode_brg as $kk=>$kde_brg)
			{				
				$sat_kcl = $base->dbgetone("SELECT kode_satuan FROM mst_barang WHERE kode_brg = '".$kde_brg."'");				
				$rscek   = $base->dbquery("SELECT a.kode_brg,a.banyak, a.kode_satuan
										 FROM transaksi_d a
										 WHERE a.kode_brg = '".$kde_brg."' AND a.kode_trans = ".$id_resep." ");
				$item_baru=false;
				if(!$rscek->EOF)
				{												 
					$jmlh_lama=$base->dbGetOne("select get_convert_satuan('".$rscek->fields['banyak']."','".$kde_brg."','".$rscek->fields['kode_satuan']."','".$sat_kcl."')");
				}
				else
				{
					$item_baru =true;
				}
				$jmlh_baru = $base->dbGetOne("select get_convert_satuan('".$banyak[$kk]."','".$kde_brg."','".$kode_satuan[$kk]."','".$sat_kcl."')");
				if($jmlh_baru > $jmlh_lama AND !$item_baru)
				{
					echo "<script language='JavaScript'>alert('".$base->getLang('Jumlah baru untuk item ').$nama_brg[$kk]." ".$base->getLang("yang diedit tidak boleh lebih besar dari jumlah lama. Kalau lebih besar, buat resep baru. Jumlah lama : ").$jmlh_lama." ".str_replace(" ","",$rscek->fields['kode_satuan']).". ".$base->getLang("Jumlah baru")." : ".$jmlh_baru." ".str_replace(" ","",$kode_satuan[$kk]).".');</script>";
					die("<script language='javascript'>window.location.replace('?mod=patient_obat&cmd=edit_resep_gas_medis&id_resep=$id_resep&pid=$pid&regpid=$regpid&".MYSID."');</script>");
					//return $this->sub_resep_baru($base);
				}
			}

			require_once($base->kcfg['basedir'] . 'templates/v5/modules/inventory/inventory_transaction/inventory_transaction.php');        
			$app = new inventory_transaction($base);
			$ok = $app->delete_resep($base, $regpid, $id_resep, $_SESSION['userdata']->pid, 'boolean','u');
			
			if(!$ok)
			{
				$base->db->rollbackTrans();
				die("<script language='JavaScript'>alert(".$base->getLang('Edit pemakaian obat dan alkes tidak dapat dilakukan').");window.close();</script>");
			}
		}
		
		if (!empty($this->P['kode_brg']))
		{
            
			$msg_error ='Proses Gagal !';  
			$std_tuslah = $this->get_tuslah($base);
            		$record['no_resep'] = $id_resep == '' ? $this->get_no_resep_gas_medis($base, 'f', $record['kode_gk']) : $nores;

			$sqls = array();
			$sql  = "SELECT * FROM transaksi WHERE 1=2";
			$rs   = $base->dbquery($sql);
			$sql  = "SELECT * FROM transaksi_d WHERE 1=2";
			$rss  = $base->dbquery($sql);
				
			$record['kode_trans'] = $base->dbGetOne("select nextval('public.transapotik_seq'::text) as tid");
			$sql = $base->db->getInsertSQL($rs,$record);			
			
            $ok  = $base->dbquery($sql);

			if(!$ok)
			{
				$base->db->rollbackTrans();
				$this->page_msg = $base->getLang($msg_error);
				//die('debug');
				return $this->sub_resep_baru_gas_medis($base);
			}
			
			$ifirm_id = $d->fields['ifirm_id'];
			// masuk ke gl trans
			$rec_gl = array();
			$rec_gl['gttid'] = 10;
			$rec_gl['description'] = 'GS PID#'.$nama_pasien." ".$pid;
			$rec_gl['modify_id']   = $_SESSION['userdata']->pid;
			$rec_gl['create_id']   = $_SESSION['userdata']->pid;
			$rec_gl['trans_date']  = 'now()';//$real_trans_date;
			$rec_gl['gcid']        = 1;
			$rec_gl['is_posted']   = 'f';
			$rec_gl['kode_gk']     = $record['kode_gk'];
			$rec_gl['other_id']    = $pid;
			$rec_gl['reff_id']     = $this->get_var('dr_id');
			$rec_gl['regpid']      = $regpid;
			$rec_gl['reff_name']   = $nama_pasien;
			$rec_gl['reff_code']   = $record['no_resep'];
			
			$rs_gl = $base->dbquery("SELECT * FROM gl_trans WHERE 1=2");
			$sql_insert = $base->db->getInsertSQL($rs_gl,$rec_gl);
						
			if($ok)
				 $ok  = $base->dbquery($sql_insert);
			
			$gltid_curr  = $base->dbgetone("SELECT currval('gl_trans_gltid_seq')");
			$rs_gl_d_ins = $base->dbquery("SELECT * FROM gl_transdetail WHERE 1=2");
			
            $sudah_pr = false;
            $zz = 1;
			//foreach($_SESSION['input_res'] as $k=>$v)
      		$data = array();
			foreach($kode_brg as $k=>$kd_brg)
			{
				$rec = array();
				
				if(!$ok)
					break;
					
				if($this->get_var('is_dijamin')=='t'){
					$rec['harga_jaminan'] = $harga_satuan[$k];
				}else{
					$rec['harga_jaminan'] = 0;
				}
                    
				$jum_pesan               = ceil($banyak[$k]);
				$rec['satuan_dosis']	 = '';
				$rec['isi_dosis']	 	 = 0;

				$rec['periode_id']	 = $periode_id;
				$rec['kode_brg']	 = $kd_brg;
				$rec['banyak']	 	 = $jum_pesan;
				if($harga_satuan[$k]==0 || $harga_satuan[$k] =='' || $harga_satuan[$k] == 'null')
				{
					$base->db->rollbackTrans();
					die("<script language='JavaScript'>alert('Belum Ada Harga Untuk item ".$nama_brg[$k]."');window.close();</script>");
				}
				$rec['harga_satuan'] = $harga_satuan[$k];
				$rec['kode_satuan']  = $kode_satuan[$k];
        		$rec['is_dijamin']   = $psn_prshn != "" ? 't' : 'f';
				$rec['nama_barang']  = $nama_brg[$k];
				$rec['jumlah']       = $jum_pesan*$harga_satuan[$k];
				$rec['kode_trans_d'] = $base->dbgetOne("select nextval('public.transapotik_d_seq'::text) as tdid");
        		$rec['gttid_type']   = $rec['kode_trans_d'];
				$rec['kode_trans']   = $record['kode_trans'];
				$rec['hargaratarata']= $base->dbGetOne("select get_avg_value_new('".$kd_brg."','".$kode_satuan[$k]."')");
				$rec['dosis_gas'] = $dosis_gas[$k];
				
				# DEFAULT DARI RUANGAN BPHID = 40
				$rec['bphid']   = 54;
				
				# CEK JIKA BARANG LOGISTIK MAKA BPHID = 43
				$sqc = "SELECT is_log FROM mst_barang a, mst_golongan b WHERE a.kode_golbrg = b.kode_golongan AND a.kode_brg = '".$kd_brg."'";
				$is_log = $base->dbGetOne($sqc);
				if($is_log == 't') $rec['bphid']   = 43;
				
				$sql_insert = $base->db->getInsertSQL($rss,$rec);
				
        		if($ok)
				  $ok  = $base->dbquery($sql_insert);
				
				if (!$ok) {
					$base->db->rollBackTrans();
					die('gagal insert transaksi detail!.');
				}
			
        		$sql_stok_real = "SELECT get_valid_qty('{$kd_brg}', '{$kode_satuan[$k]}', '{$record['kode_gk']}') AS stok";
				$rs_stok_real = $base->dbQuery($sql_stok_real);
				$banyak_stok = $rs_stok_real->fields['stok'];	
				
				if($banyak_stok < $jum_pesan)
				{
				  $ok = false;
				  $msg_error = 'Stok '.$nama_brg[$k].' tidak mencukupi. Proses Gagal !';
				  break;  
				} 				
				
				if (!$ok) break;	

                if($is_consignee[$k]=='t'){
                    if($ok AND !$sudah_pr){
						$is_inpatient    = $base->dbGetOne("SELECT is_inpatient FROM mst_otoritas_d WHERE kode_otoritas_d = $kode_gk") == 't' ? 't' : 'f';
						$kode_spbgk      = $base->dbGetOne("select get_next_kode_pr('PR PHARMACY', '$is_inpatient')");
                        $kode_po         = $base->dbGetOne("select nextval('spb_gudang_kecil_kode_po_seq') as kode");

						$kode_gk_pr = $base->dbGetOne("SELECT kode_otoritas_d FROM mst_otoritas_d a
													WHERE ((kode_otoritas = 1 AND is_farmasi IS TRUE AND is_inpatient = '$is_inpatient') AND is_req_gudang IS TRUE)
													ORDER BY otoritas_d LIMIT 1");
                        $ok = $base->dbquery("INSERT INTO spb_gudang_kecil(kode_spbgk,kode_po,tgl_spbgk,keterangan, status,total, kode_gk, petugas_peminta, create_id, modify_id, is_purchase, is_obat, kode_trans, is_inpatient) VALUES('".$kode_spbgk."',$kode_po,'".date('Y-m-d')."','Auto PR konsinyasi','1',0,$kode_gk_pr,'".trim(sprintf("%99s",$_SESSION['userdata']->real_name))."',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",'t','t',".$record['kode_trans'].", '$is_inpatient')");
                        $sudah_pr = true;
                    }

                    $kode_spbgk_d    = $this->_get_next_po_ruang_detail($kode_spbgk,$zz++);
                    $status          = 2;
                    $harga_beli = $base->dbGetone("SELECT harga_beli FROM mst_barang WHERE kode_brg='".$kode_brg[$k]."'");
                    $obatsupp = $base->dbQuery("SELECT harga, disc_persen, kode_supp FROM obatsupplier WHERE is_supplier_utama='t' AND kode_brg='".$kode_brg[$k]."'");
                    $harga_beli = ($obatsupplier->fields['harga']!='')?$obatsupplier->fields['harga']:$harga_beli;
                    $diskon_supp = ($obatsupplier->fields['disc_persen']=='')?0:$obatsupplier->fields['disc_persen'];
                    $subtotal_pr = $harga_beli * $banyak[$k];
                    if($ok){
                         $sql = "INSERT INTO spb_gudang_kecil_d 
                          (kode_spbgk_d, kode_po, kode_spbgk, kode_brg, kode_satuan,
                           banyak, harga_dasar, sub_total, status_item, 
                           kode_gk_ruangan, is_approve,discount_persen,kode_satuan_awal, keterangan_detail_pr, kode_supp)
                    VALUES('".$kode_spbgk_d."',".$kode_po.",'".$kode_spbgk."','".$kode_brg[$k]."','".$kode_satuan[$k]."',
                           ".$banyak[$k].",".$harga_beli.",".$subtotal_pr.",".$status.",
                           $kode_gk_pr,'f',".$diskon_supp.",'".$kode_satuan[$k]."','Auto PR konsinyasi','".$obatsupplier->fields['kode_supp']."')";
                    $ok  = $base->dbquery($sql);    
                    }
                }

                $rec['kode_gk'] = $record['kode_gk'];
                $rec['qty'] = $rec['banyak'];
                $rec['avg'] = $rec['hargaratarata'];
                $data['items'][] = $rec;
				
			} //END FOREACH

      if ($ok)
      {
        require_once($base->kcfg['basedir'] . 'templates/v5/modules/inventory/inventory_transaction/inventory_transaction.php');        
        $app = new inventory_transaction($base);
        $data['regpid'] = $regpid;
        $data['pid'] = $pid;
        $data['gttid'] = 10;
        $data['begin_trans'] = false;
        $data['lock_trans'] = false;
        $data['reff_code'] = $record['no_resep'];;
        $data['other_reff_code'] = $nama_pasien;
        $data['gltid'] = $gltid_curr;
        $data['post_gl'] = false;
        $data['check_pid'] = true;

        //create gl_transdetail & update inventory_daily
        $ok = $app->inventory_min($base, $data,'boolean');
        //testah
      }
			
			if(!$ok)
			{
				$base->db->rollbackTrans();
				$this->page_msg = $base->getLang($msg_error);
				//die('debug');
				return $this->sub_resep_baru_gas_medis($base);
			}
			
		}
		else
		{
				$base->db->rollbackTrans();
				$this->page_msg = $base->getLang("Tidak ada Item yang di pesan");
				return $this->sub_resep_baru_gas_medis($base);
		}		
		
		//luki: semua trans barang harus autopost!
		if ($ok)
		{
			$sql = "UPDATE gl_trans SET is_posted='t' WHERE gltid='{$gltid_curr}'";
			$ok = $base->dbquery($sql);
		}

        if($base->db->debug)
        {
            $base->db->rollbackTrans();
            die("Caution : {$this->page_msg}");
        }
	  if ($ok)
		{

            if($base->db->debug)
        {
            $base->db->rollbackTrans();
            die("Caution : {$this->page_msg}");
        }
			
			if ($this->get_var('from_or') == 'yes') 
			{ //from mod=detail_pasop
				$sql = "SELECT * FROM or_order_trobat WHERE 1=2";
				$rs = $base->dbquery($sql);
				$kode_trans = $record['kode_trans'];
				$record = array();
				$record['ooid'] = $this->get_var('ooid');
				$record['kode_trans'] = $kode_trans;
				$record['modify_id'] = $_SESSION['userdata']->pid;
				$record['create_id'] = $_SESSION['userdata']->pid;
				$sql = $base->db->getInsertSql($rs,$record);
				$ok = $base->dbquery($sql);
				if ($ok)
				{
					$base->db->commitTrans();
					if($tambahan_kasir=='yes') 
					{	
						$_SESSION['input_res'] = '';
						unset($_SESSION['input_res']);
						die('<script language="javascript">
						window.opener.location.reload();
						window.close();
						</script>');
					}
					$tpl = $base->getMessagePage($base->getLang('Resep Sudah Diproses.').'<script language="javascript">
					window.opener.location.replace(\'?mod=detail_pasop&ooid='.$this->get_var('ooid').'&regpid='.$regpid.
					'&pid='.$pid.'&rnd='.rand(1,10000).'&'.MYSID.'\');window.close();</script><input type="button" value="'.
					$base->getLang('Tutup').'" class="buttons" onClick="window.opener.location.replace(\'?mod=detail_pasop&regpid='.
					$regpid.'&pid='.$pid.'&rnd='.rand(1,10000).'&'.MYSID.'\');window.close();">');
					//$_SESSION['input_res'] = '';
					//unset($_SESSION['input_res']);
				}
				else
				{				
					$this->page_msg = str_replace("\n","",addslashes("Error: ".$base->db->errorMsg()." [$sql]"));	
					$base->db->rollbackTrans();
					return $this->sub_resep_baru_gas_medis($base);
				}
				
			}
            elseif($from=='rehab')
            {
                $base->db->commitTrans();
                die('<script language="javascript">window.opener.location.reload();window.close();</script>');
            } 
			else
			{
				$base->db->commitTrans();
				if($tambahan_kasir=='yes') {	
					$_SESSION['input_res'] = '';
					unset($_SESSION['input_res']);
					die('<script language="javascript">
							window.opener.location.reload();
							window.opener.reload_view_bill();
							window.close();
						 </script>');										
				}					
				if ($_SESSION['from_or'] == 'yes'){
						$tpl = $base->getMessagePage($base->getLang('Resep Sudah Diproses.').'<script language="javascript">window.close();
						</script><input type="button" value="'.$base->getLang('Tutup').'" class="buttons" onClick="window.close();">');
				}

                if($page == 'pengkajian_ranap_obat')
                {
                    die('<script language="javascript">window.opener.location.replace(\'?mod=ranap_pengkajian_obat_alkes&page='.$page.'&regpid='.$regpid.'&pid='.$pid.'&rnd='.rand(1,10000).
                    '&'.MYSID.'\');window.close();</script>');
                }
                elseif ($page == 'newframe')
                    die('<script language="javascript">window.close();window.opener.refreshAfterAdd();</script>');
				else{
					die('<script language="javascript">window.opener.location.replace(\'?mod=patient_obat_menu&page=consumable&regpid='.$regpid.'&pid='.$pid.'&rnd='.rand(1,10000).
					'&'.MYSID.'\');window.close();</script>');
					/*$tpl = $base->getMessagePage($base->getLang('Resep Sudah Diproses.').'<script language="javascript">
					window.opener.location.replace(\'?mod=patient_obat_menu&page=consumable&regpid='.$regpid.'&pid='.$pid.'&rnd='.rand(1,10000).
					'&'.MYSID.'\');window.close();</script><input type="button" value="'.$base->getLang('Tutup').'" class="buttons" 
					onClick="window.opener.location.replace(\'?mod=patient_obat&page=consumable&regpid='.$regpid.'&pid='.$pid.'&rnd='.rand(1,10000).
					'&'.MYSID.'\');window.close();">');*/
				}
				$_SESSION['from_or'] = '';
				//$_SESSION['input_res'] = '';
				//unset($_SESSION['input_res']);
				
			}
		}
		else
		{  	
				if($edit_msg != "") //menampilkan pesan jika jumlah barang lebih besan dari stok
				{					
					$this->page_msg = str_replace("\n","",addslashes($edit_msg));
				}
				else
				{
					$this->page_msg = str_replace("\n","",addslashes("DB Error: $sql_insert ".$base->db->errorMsg()." $sql {$this->_sqlku}"));
				}
				$base->db->rollbackTrans();
				return $this->sub_resep_baru($base);
		}
				// comment
		if($base->db->debug)
		{
			$base->db->rollbackTrans();
			die("Caution : {$this->page_msg}");
		}

		$this->tpl = $tpl;
  	}/*}}}*/	
}
