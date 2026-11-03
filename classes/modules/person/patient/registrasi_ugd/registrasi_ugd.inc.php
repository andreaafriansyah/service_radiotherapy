<?php
/**
  * @author Jaya <jaya_wm@jtk.polban.ac.id>
	* Last edited by adit<a_d_i_t[at]yahoo[dot]com>
  * on Mon 08 March,2004 @ 14:20:00
  * @author Firman Wandayandi <firman@php.net>
  * update: Wed, Sep 29, 2004 15:52:50
*/
loadclass('dateparse');
class Registrasi_UGD extends Patient
{
  var $modname = 'Registrasi UGD';
	
  function registrasi_ugd(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("Registrasi_UGD: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("registrasi_ugd: no submenu '$submenu' function");
    return $this;

  }
  /*}}}*/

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
    }else return $this->sub_admit_ugd($base);
    //else return $this->sub_list_registrasi_ugd($base);
  }/*}}}*/

  function sub_admit_ugd($base)/*{{{*/
  {
		$_SESSION['from']='';
		$pid = $this->get_var('pid');
		$emg_type = $this->get_var('emg_type');
		$illnes_category = $this->get_var('illnes_category');
		$is_perj = $this->get_var('is_perj');
		$ugd_type = $this->get_var('ugd_type', 1);
			
    	if ($pid == ''){
      		$this->tpl = $base->getMessagePage(''.$base->getLang('Harap memilih pasien').'.');
      		return;
    	}
    	$pid = @intval($pid);
    	$did = $base->dbGetOne("SELECT did FROM department WHERE dept_code='ugd'");

    	// cek blackist
    	if($this->_is_blackist($base, $pid) == 't') die('<script language="javascript">alert(\'Status pasien dalam daftar hitam! (blacklist) \'); window.top.location.replace(\''.$base->kcfg['url'].'index5.php#m/patient/patient_profile/?pid='.$pid.'\');</script>');
		
		// cek departemen selain UGD
		if($this->get_var('did') != $did && $this->get_var('did')!='')
		{
			 $this->tpl = $base->getMessagePage("<script language=javascript>alert(\"".$base->getLang('Anda tidak memilih departemen IGD')."\");window.location.replace(\"?mod=patient_admit_ugd&cmd=admit_ugd&pid=".$pid."\");</script>");
      		return ;
		}

	    //echo 'test : '.$this->get_var('is_ambulan');
		if($this->get_var('is_ambulan')=='t')
			$tpl = $base->_get_tpl('patient_form_admit_ambulan.html');
		else

      $set_mode = $base->dbgetone("select data from configs_rs where confname = 'pendaftaran_dan_tpa'");

      if($set_mode == 't'){
	    	$tpl = $base->_get_tpl('patient_form_admit_ugd.html');
      }else{
        $tpl = $base->_get_tpl('patient_form_admit_ugd_ori.html');
      }
	
		$tpl->defineDynamicBlock('radio');
		$tpl->assign('TIPE',$this->get_var('tipe'));
    	$tpl->assign('ERR_MSG','');
	    if ($this->page_msg != '')
	    {
	      $tpl->assign('ERR_MSG', $this->page_msg);
	    } 
	
		$tpl->assign(array(
			'VRUJUK_LUAR' 		=> ($this->get_var('rujukan', 3) == 1) ? 'selected="selected"' : '',
			'VRUJUK_DALAM' 		=> ($this->get_var('rujukan', 3) == 2) ? 'selected="selected"' : '',
      'VRUJUK_SENDIRI'	=> ($this->get_var('rujukan', 3) == 3) ? 'selected="selected"' : '',
			'VRUJUK_BPJS'		=> ($this->get_var('rujukan', 3) == 4 || $no_sjp!='') ? 'selected="selected"' : '',
	));
    	
    // emergency type
    $sq_emg_type = "SELECT 'Darurat', 'Darurat' as name
					UNION SELECT 'Gawat Darurat', 'Gawat Darurat' as name
					UNION SELECT 'Gawat Tidak Darurat', 'Gawat Tidak Darurat' as name
					UNION SELECT 'Darurat Tidak Gawat', 'Darurat Tidak Gawat' as name
					ORDER BY name";
    $rs_emg_type = $base->dbQuery($sq_emg_type);
    $cb_emg_type = $rs_emg_type->getMenu2('emg_type', $emg_type, true, false); 
    $tpl->assign(array(
      'VTYPE_EMERGENCY' => $cb_emg_type,
      'TYPE_EMERGENCY'  => $base->getLang('Type Emergency'), 
    ));
    
    // type pelayanan
    $sq_pelayanan_type = "SELECT * FROM(
                    SELECT 'Bedah', 1 as id UNION SELECT 'Non bedah', 2 as id
                    UNION SELECT 'Kebidanan', 3 as id UNION SELECT 'Psikiatric', 4 as id UNION SELECT 'Anak', 5 as id) a ORDER BY id";
    $rs_pelayanan_type = $base->dbQuery($sq_pelayanan_type);
    $cb_pelayanan_type = $rs_pelayanan_type->getMenu2('illnes_category', $illnes_category, true, false); 
    $tpl->assign(array(
      'VJENIS_PELAYANAN' => $cb_pelayanan_type,
      'JENIS_PELAYANAN'  => $base->getLang('Type Pelayanan'), 
    ));
    
    //admit menu
    $tpl->Assign('ADMIT', $this->_get_admit_menu($base,$pid,'f',$is_perj), 'template');
    //medis menu
    $tpl->Assign('MED_MENU', $this->_get_med_menu($base,null), 'template');

    $sql = "SELECT * FROM person WHERE pid='$pid'";
    $rs = $base->dbquery($sql);

    $d = new DateParse();

    $this->_fill_static_patient_admit($base,$tpl);
    $this->_fill_dynamic_patient_admit($base,$pid,$rs,$d,$tpl);//di patient.inc.php
    $this->_fill_static_registrasi_ugd($base,$tpl);

    $d = @intval($this->get_var('d',date('j')));
    $m = @intval($this->get_var('m',date('m')));
    $y = @intval($this->get_var('y',date('Y')));

    if ($d && $m && $y) $tstamp = mktime(date('G'),0,0,$m,$d,$y);
    else $tstamp = time();

    $reload_str = "onChange=\"window.location.replace('?mod=patient_admit_ugd&cmd=admit_ugd&pid={$pid}&did='+{$did}+'&d='+d.options[d.selectedIndex].value+'&m='+m.options[m.selectedIndex].value+'&y='+y.options[y.selectedIndex].value+'&".MYSID ."');\"";


    $tgls = "<select name=\"d\" disabled=\"\" class=\"textbox\" style='display:none;' $reload_str>\r\n" .
              dateparse::get_combo_option_date($d) .
            "</select>\r\n";
    $tgls .= "<select name=\"m\" disabled=\"\" class=\"textbox\" style='display:none;' $reload_str>\r\n" .
              dateparse::get_combo_option_month($m) .
            "</select>\r\n";
    $tgls .= "<select name=\"y\" disabled=\"\" class=\"textbox\" style='display:none;' $reload_str>\r\n" .
              dateparse::get_combo_option_year($y,date('Y'),date('Y')+1) .
            "</select>\r\n";
    $tpl->Assign('VTGLREG',$d.' / '.$m.' / '.$y.' '.$tgls);
    
    loadclass('modules.doctorservice');
    $ds = new doctorservice($base);

    $sesi = $ds->get_available_session($base,$did,$tstamp);
    $dsid = $this->get_var('dsid');
    $jstr = "<script language=\"javascript\">\r\nvar antri=new Array();\r\nvar astatus=new Array();\r\n";
    $strs = "<select name=\"dsid\" class=\"textbox\" onChange=\"var a=this.options[this.selectedIndex].value;if (antri[a]) {antrian.innerHTML=antri[a] + ' pasien ' + astatus[a];nomer_urut.value=(intval(antri[a])+1);nourut.innerHTML=(intval(antri[a])+1)}else{ antrian.innerHTML='[".$base->getLang('jadwal tidak terdaftar')."]';nomer_urut.value=1;nourut.innerHTML='1';}\">\r\n";
    $jml_antri = "?";
    $i = 0;
    $default_antrian = "?";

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
	
		$doc_id =@intval($this->get_var('doctor_id'));
		$dsid_cek = @intval($this->get_var('dsid'));

		//cek jadwal sebelumnya berdasarkan tanggal dan jam 
		$sql = "select a.* from doctor_unschedule a,all_doctor_schedule b 
							 where a.pid='$doc_id' and b.dsid='$dsid_cek' and (select EXTRACT(month from mulai))='$m' 
												 and '$d' BETWEEN (select EXTRACT(day from mulai)) and (select EXTRACT(day from akhir)) 
												 and (select EXTRACT(year from mulai))='$y'  
												 and (b.start_hour BETWEEN (select EXTRACT(hour from mulai)) and (select EXTRACT(hour from akhir)) or b.end_hour BETWEEN (select EXTRACT(hour from mulai)) and (select EXTRACT(hour from akhir)))";

		$rs_cek = $base->dbquery($sql);
		$id_dok = $rs_cek->fields['pid'];
		$str_doc =($rs_cek->fields['pid'] == $doc_id && $doc_id !='')? "".$base->getLang('Dokter sedang berhalangan')."": '';

		//menampilkan dokter cadangan
		$sql_doc_cad = "select a.nama,a.pid from list_dokter a,doctor_dept b where a.empid=b.empid 
																and a.is_discharged='f' AND a.is_dead='f' and b.did='$did' and a.pid !='$doc_id'";
		$rs= $base->dbquery($sql_doc_cad);
		$str_doc_backup = $rs->getmenu2('doc_cad',$doc_cad,true,false,0,'class="textbox"');

		$dok_backup = ($str_doc !='' )? 	"<tr valign=\"top\"><td align=\"left\" bgcolor=\"EAF6EC\">".$base->getLang('Dokter Pengganti')."</td><td colspan=\"3\" align=\"left\" bgcolor=\"#F5F5F5\">".$str_doc_backup."</td></tr>": "";
		
		$jam_masuk = date("H",mktime(date('H'),date('i'),0,date('m'),date('d'),date('Y')));				
		// BEGIN HAEKAL 21 Nov '07 : rubah jam tayang user 
		if($jam_masuk >= 8 && $jam_masuk <= 19) // pagi
		{
			$select_pagi = "SELECTED";
			$select_sore = "";
		}
		else 
		{
			$select_pagi = "";
			$select_sore = "SELECTED";
		}
		// END HAEKAL 21 Nov '07 : rubah jam tayang user

		$ifirm_bpjs     = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ifirm_bpjs'");
		//B : cek udah ada regis UGD pake BPJS di tanggal yg sama
		$sql_reg_ugd = "SELECT count(regpid) FROM regpatient
										WHERE pid=$pid  and is_inpatient ='f'
												AND ifirm_id IN ($ifirm_bpjs) AND DATE(reg_date) = DATE(now())";
		$cek_reg_ugd = $base->dbGetOne($sql_reg_ugd);
		//E : cek udah ada regis UGD pake BPJS di tanggal yg sama

		$sq_ugd_type = "SELECT  'IGD Umum' as name,1
					
					ORDER BY name desc";
	    $rs_ugd_type = $base->dbQuery($sq_ugd_type);
	    $cb_ugd_type = $rs_ugd_type->getMenu2('ugd_type', $ugd_type, true, false,0,' id="ugd_type" '); 


    $tpl->assign(array(
					'CEK_REG_UGD'=>$cek_reg_ugd,
					'DISABLE_DOCTOR'=>($str_doc !='')? 'true':'false',
					'IS_PERJ'	=>	($is_perj!='')?$is_perj:'f',
					'DID'=>$did,
		            'VDOKTER' => $str,
		            'SESI'    => $jstr . $strs,
		            'NOURUT'    => $nourut,
					'SID' =>MYSID,
					'CEK_DOK'=>$str_doc,
					'DOC_CADANGAN'=>$dok_backup,
					'MM'=>$m,
					'DD'=>$d,
					'YY'=>$y,
					'DDOCTOR_ID'=>($this->get_var('doctor_id') =='' && $default_doctor_id !='')? $default_doctor_id : $this->get_var('doctor_id'),
					'Tidak' => $base->getLang('tidak'),
					'DDSID'=>($this->get_var('dsid') =='' && $dsid !='')?$dsid:$this->get_var('dsid'),
					'DDID'=>$did, // id igd
					'SELECT_PAGI'		=> $select_pagi,
					'SELECT_SORE'		=> $select_sore,
          			'VANTRI'  => $jml_antri,
          			'TIPE_UGD'=> $base->getLang('Tipe IGD'),
          			'CMB_UGD'=> $cb_ugd_type,
                'VPTRID' => intval($this->get_var('ptrid', 0, 'int')),
          ));
     $tpl->Assign('VTGLSEP',$this->get_var('tgl_sep'));


    //list dokter ugd
    $sql = "SELECT a.nama, a.pid
    		FROM list_dokter a, doctor_dept b, department c
    		WHERE a.empid = b.empid AND b.did = c.did AND a.is_dead = 'f'
    			AND a.is_discharged = 'f' AND c.dept_code = 'ugd'
    		ORDER BY TRIM(UPPER(a.nama))";
    $rs = $base->dbQuery($sql);
    $tpl->assign('LSTDOKTER',$rs->getMenu2('doctor_id',$doctor_id,true,false,0,'class="textbox" id="listdok"'));
    //list dokter perujuk
    $sql = "SELECT a.nama,a.pid FROM list_dokter a";
    $rs = $base->dbquery($sql);
    $tpl->assign('DLIST',$rs->getMenu2('rujuk_id','',true,false,0,'class="textbox" id="rujuk_id"'));		
		
    $this->tpl = $tpl;
  }/*}}}*/
	
 	function sub_act_admit_ugd ($base)/*{{{*/
	{
		// if($_SESSION['userdata']->pid == 1) $base->db->debug = true;
    $pid = $this->get_var('pid');
		$is_perj = $this->get_var('is_perj');
		//$a = $this->get_var('jrk_lbh');
			
		$is_ambulan = $this->get_var('is_ambulan');	
	
		if ($is_ambulan != 't') 	
		$tstamp = mktime(date('G'),date('i'),00,$this->get_var('mm'),$this->get_var('dd'),$this->get_var('yy'));

      	# $reg_date =($is_ambulan == 't') ? date('Y-m-d H:i:s') : date('Y-m-d H:i:s',$tstamp);
      	$reg_date = date('Y-m-d H:i:s');
		
// sementara registrasi di backdate sampai migrasi beres
//		$reg_date = 'now()';
		#echo 'REGDATE'.$reg_date;
		$date_now = date('Y-m-d');
		$doc_id = $this->get_var('doctor_id');
		$dsid = @intval($this->get_var('ddsid'));
		$prmedis = $this->get_var('prmedis');
		$jam_lebih = $this->get_var('jam_lbh');
		$descripsi = $this->get_var('description');
		$ugd_type = $this->get_var('ugd_type');

		 $tpa_id = $this->get_var('tpa_id');
        $firm_tpa = $this->get_var('firm_tpa');
        $coorporate = $this->get_var('coorporate');

                $is_config_tpa = $base->dbGetone("select data from configs_rs a where a.confname = 'pendaftaran_dan_tpa'");

		$curr_dept = $this->get_var('ddid');

		if ($ugd_type == 2)
			$curr_dept = $base->dbGetOne("SELECT did FROM department WHERE dept_code = 'ponek'");
		
		//cek isi fields
		if($doc_id =='' && $is_ambulan!='t')
		{
			$this->page_msg = "".$base->getLang('Harap memilih Dokter')."";
			return $this->sub_admit_ugd($base);
		}
		
    /*{{{*/  //my comment is zero
		//$jam_jadwal = $base->dbgetOne("select end_hour from doctor_schedule where dsid='$dsid'");
		
		/*// cek tanggal dan jam
		if (date('Y-m-d',$tstamp) <= $date_now)
		{
				if(date('Y-m-d',$tstamp) == $date_now && date('H') > $jam_jadwal)
				{
					$this->page_msg = "<script language=javascript>alert('Tidak boleh memilih waktu sebelum sekarang !');</script>";
					return $this->sub_admit_ugd($base);
				}elseif(date('Y-m-d',$tstamp) < $date_now){
					$this->page_msg = "<script language=javascript>alert('Tidak boleh memilih waktu sebelum Hari sekarang !');</script>";
					return $this->sub_admit_ugd($base);	
				}
		}*/
    /*}}}*/
		$perj = (date('Y-m-d',$tstamp) == date('Y-m-d'))? 'f':'t';
		
		if($is_ambulan == 't') {
			$doc_id = 0;
			$curr_dept = $this->get_var('did_ambulance');
		}
		
	//check reg double doktor di IGD
		$check_double=$base->dbgetone("SELECT 'ada' FROM regpatient
									WHERE    is_discharged='f'
											 AND doctor_id = $doc_id
											 AND is_inpatient='f'
											 --AND current_dept_nr = 18
											 AND current_dept_nr = $curr_dept
											 AND reg_date BETWEEN (now() - (INTERVAL '2 hour')) AND now()
											 AND pid=$pid LIMIT 1");
		//echo "$check_double";
		$doktor = $this->_get_doctor_name($base,$doc_id);
	if ($check_double!='' && (!in_array($curr_dept,array(29,311)))){
		die("<script language='javascript'>alert('pasien sudah terdaftar pada dokter yang sama (" .$doktor.")');window.parent.location.replace('?mod=patient_select&cmd=view_detail&pid=".$pid."&".MYSID."');</script>");		
	}else {
		
      $cek = $this->check_is_admitted($base,$pid);
      if ($cek  != '')
      {
        $this->tpl = $cek;
        return;
      }

				$rujukan = $this->get_var('rujukan',3);
				
		$diterima_kembali = null;
		if($rujukan == '1')//dr dari dalam
		{
			$ref_dr = "Dalam R.S.";
			$ref_name = "";
			$ref_addr = "";
			$rdid = NULL;
			$ref_int_dr = @intval($this->get_var('rujuk_id'));
			$diterima_kembali = null;
			$ref_spesialis = "";
			// FT-236929-TC98696-Environment_Testing_Salesforce[AI] START
			$ref_ind_per = "";
			// FT-236929-TC98696-Environment_Testing_Salesforce[AI] END

		}
		elseif($rujukan == '2')  //dr dari luar
		{
			$ref_dr = "Dari Luar";
			$ref_name = $this->get_var('nama_luar');
			$ref_addr = $this->get_var('alm_luar');
			// FT-236929-TC98696-Environment_Testing_Salesforce[AI] START
			// rdid yang disimpan harus leaf (Sub Asal Rujukan kalau ada), bukan Asal Rujukan mentah -
			// sesuai aturan parent (FASKES/KOMUNITAS) tidak boleh punya data perujuk langsung
			$sub_tipe_luar = $this->get_var('sub_tipe_luar', '', 'int');
			$rdid = $sub_tipe_luar ? $sub_tipe_luar : $this->get_var('id_luar', '', 'int');
			// individu_perujuk diisi otomatis dari teks Nama Perujuk yang dipilih di dropdown mapping (plnprid).
			// Field-nya "individu_perujuk_luar" (bukan "individu_perujuk") karena nama itu sudah dipakai field
			// Nama Perujuk milik section Faskes BPJS pada template ini (beda konteks).
			$ref_ind_per = $this->get_var('individu_perujuk_luar');
			// FT-236929-TC98696-Environment_Testing_Salesforce[AI] END
			$ref_int_dr = @intval($this->get_var('rujuk_id'));
			$diterima_kembali = $this->get_var('diterima_kembali', 'f', 'txt');
			$ref_spesialis = $this->get_var('specialist_id');
		}
		elseif($rujukan == '3')	//keinginan sendiri
		{
			$ref_dr = "Keinginan Sendiri";
			$ref_name = "";
			$ref_addr = "";
			$rdid = NULL;
			$ref_int_dr = @intval($this->get_var('rujuk_id'));
			$diterima_kembali = null;
			$ref_spesialis = "";
			// FT-236929-TC98696-Environment_Testing_Salesforce[AI] START
			$ref_ind_per = "";
			// FT-236929-TC98696-Environment_Testing_Salesforce[AI] END
		}elseif($rujukan == '4'){   //bpjs
			$ref_dr = "Faskes BPJS";
			$ref_name = "";
			$ref_ind_per = "";
			$ref_addr = "";
			$rdid = NULL;
			$ref_int_dr = "";
			$diterima_kembali = null;
			$ref_spesialis = "";
		}
		//echo 'RUJUKAN'.$rujukan.'HUHUY'.$ref_int_dr;
		$ref_notes = $this->get_var('catatan');
		//$pay = $this->get_var('pay');
		$no_urut = $this->get_var('nomer_urut');
		$create_id = $_SESSION['userdata']->pid;
   $ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ifirm_bpjs'");

		//insert into regpatient
		$record_reg = array();
		$record_reg['pid'] = $pid;
		// FT-236929-TC98696-Environment_Testing_Salesforce[AI] START
		// autosave perujuk (luar rs) - DINONAKTIFKAN, sama seperti di act_admit_jalan/act_admit_inap/registrasi_radiologi/dst.
		// Institusi (perujuk_luar) sekarang hanya boleh dibuat lewat masterdata, tidak lagi auto-create di sini.
		/*
		if($rujukan==2 && $this->get_var('plid')=="")
		{
			$sql_cek_perujuk = "select * from perujuk_luar where telp='{$this->get_var('telp_luar')}'";
			$rs_cek_perujuk = $base->dbQuery($sql_cek_perujuk);

			if($rs_cek_perujuk->EOF)
			{
				$plid = $base->dbGetOne("select nextval('perujuk_luar_plid_seq')");
				$_POST['plid'] = $plid;
				if ($is_config_tpa == 't') {
                                                        $sql_rujuk = "insert into perujuk_luar(plid,nama,individu_perujuk,telp,alamat,tipe_perujuk,specialist_id,create_id,modify_id)
                                values({$plid},'{$this->get_var('nama_luar')}','{$this->get_var('individu_perujuk')}','{$this->get_var('telp_luar')}','{$this->get_var('alm_luar')}',{$this->get_var('id_luar')},{$this->get_var('specialist_id')},{$_SESSION['userdata']->pid},{$_SESSION['userdata']->pid})";
                                                } else {
                                                        $sql_rujuk = "insert into perujuk_luar(plid,nama,individu_perujuk,telp,alamat,tipe_perujuk,create_id,modify_id)
                                                                values({$plid},'{$this->get_var('nama_luar')}','{$this->get_var('individu_perujuk')}','{$this->get_var('telp_luar')}','{$this->get_var('alm_luar')}',{$this->get_var('id_luar')},{$_SESSION['userdata']->pid},{$_SESSION['userdata']->pid})";
                                                }
				$ok = $base->dbQuery($sql_rujuk);
			} else {
				$plid = $rs_cek_perujuk->fields['plid'];
				$ref_name = $rs_cek_perujuk->fields['nama'];
				$ref_addr = $rs_cek_perujuk->fields['alamat'];
				if ($is_config_tpa == 't') {
                                                        $ref_spesialis = $rs_cek_perujuk->fields['specialist_id'];
                                                }
			}
		}
		*/
		// FT-236929-TC98696-Environment_Testing_Salesforce[AI] END

		$record_reg['id_perujuk_luar'] = $this->get_var('plid', $plid);
		$record_reg['emg_type'] =$this->get_var('emg_type');
		$record_reg['is_perjanjian'] = ($is_perj!='')?$is_perj:'f';
		$record_reg['doctor_id'] = $doc_id;
		$record_reg['current_dept_nr'] = $curr_dept;
		$record_reg['reg_date'] = $reg_date;
		$record_reg['referrer_notes'] = $ref_notes;
		$record_reg['referrer_dr'] = $ref_dr;
		$record_reg['referrer_name'] = $ref_name;
		// FT-236929-TC98696-Environment_Testing_Salesforce[AI] START
		$record_reg['referrer_individu_perujuk'] = $ref_ind_per;
		// FT-236929-TC98696-Environment_Testing_Salesforce[AI] END
		$record_reg['referrer_address'] = $ref_addr;
		$record_reg['diterima_kembali'] = $diterima_kembali;
		$record_reg['surat_rujukan'] = $this->get_var('surat_rujuk','f');
		$record_reg['rdid'] = $rdid;
		$record_reg['referrer_internal_dr'] = $ref_int_dr;
		$record_reg['modify_id'] = $create_id;
		$record_reg['create_id'] = $create_id;
		$record_reg['create_time'] = 'now()';
		$record_reg['modify_time'] = 'now()';
		$record_reg['ifirm_id'] = (!empty($this->P['ifirm_id']))?(int)$this->P['ifirm_id']:'null';
		$record_reg['firm_member'] = $this->get_var('firm_member');
		$record_reg['bagian'] = $this->get_var('bagian');
		$record_reg['subgroup'] = $this->get_var('subgroup');
		$record_reg['nopeg'] = $this->get_var('nopeg');
		$record_reg['nama_pegawai'] = $this->get_var('nama_pegawai');
		$record_reg['hub_pegawai'] = $this->get_var('hub_pegawai');
		//$record_reg['is_malam'] = $this->get_var('is_malam','f');
		$record_reg['reg_reason'] = $this->get_var('reg_reason');
		$record_reg['illnes_category'] = $this->get_var('illnes_category');
		
		$record_reg['nama_bebas'] 	= $this->get_var('nama_bebas');
		$record_reg['alamat_bebas'] = $this->get_var('alamat_bebas');
		$record_reg['sex_bebas'] 	= $this->get_var('sex_bebas');
		$record_reg['firm_txt'] = $this->get_var('firm_txt');

		if ($is_config_tpa == 't') {

		$record_reg['tpa_id'] =$tpa_id;

		// S: Asuransi TPA
		$firm_tpa_raw = $this->get_var('firm_tpa', '', 'txt');

		if (strpos($firm_tpa_raw, 'IF_') === 0) {
			$record_reg['firm_tpa']        = intval(substr($firm_tpa_raw, 3));
			$record_reg['firm_tpa_source'] = 'insurance_firm';
		} elseif (strpos($firm_tpa_raw, 'MA_') === 0) {
			$record_reg['firm_tpa']        = intval(substr($firm_tpa_raw, 3));
			$record['firm_tpa_source'] = 'master_asuransi';
		} else {
			$record_reg['firm_tpa']        = '';
			$record_reg['firm_tpa_source'] = '';
		}
		// E: Asuransi TPA

		$record_reg['coorperate_id'] =$coorporate;
		}
		
		if($this->get_var('is_ambulan')=='t')
		{
			#$record_reg['lahir_bebas'] 	= $this->P['lahir_bebas_yy']."-".$this->P['lahir_bebas_mm']."-".$this->P['lahir_bebas_dd'];
			$record_reg['lahir_bebas'] 		= "'".$this->get_var('lahir_bebas')."'";
			$record_reg['current_dept_nr'] = $this->get_var('did_ambulance',29);
		}
		// by icep 15-3-12
		$record_reg['mobile_nr_bebas'] 	= (@intval($pid)==0)? $this->get_var('mobile_nr_bebas') : '';
		$record_reg['ph_code_bebas'] 	= (@intval($pid)==0)? $this->get_var('ph_code_bebas') : '';
		$record_reg['ph_nr_bebas'] 		= (@intval($pid)==0)? $this->get_var('ph_nr_bebas') : '';
		$record_reg['kartu_pasien'] = ($this->get_var('kartu_pasien')=='t')? $this->get_var('kartu_pasien'): 'f'; // add icep 100413
		//luki cari nourut
		$sql = "SELECT COUNT(regpid) FROM regpatient WHERE DATE(reg_date)=DATE('$reg_date')";
		$urutan = intval($base->dbGetOne($sql)) + 1;
		$record_reg['urutan'] = $urutan;
		$record_reg['status'] = $urutan;
		$record_reg['no_sep']= $this->get_var('no_sjp');
		$record_reg['tgl_sep']= ($this->get_var('no_sjp') != '' ) ? $this->get_var('tgl_sep').' '.date('H:i:s') : '' ;
		$record_reg['ugd_type'] = $ugd_type;
		
		if($this->P['ifirm_id'] == $ifirm_bpjs){
      $record_reg['ins_pay_type'] = 1;
    }

		// promo
		$record_reg['plid'] = ($this->get_var('promo_plid') > 0) ? $this->get_var('promo_plid') : NULL;
		$record_reg['pmid'] = ($this->get_var('pmid') > 0) ? $this->get_var('pmid') : NULL;
		// END - PROMO


		$sql = "select * from regpatient where 1=2";
		$rs = $base->dbquery($sql);
		$sql_reg = $base->db->getInsertSql($rs,$record_reg);
		//die($sql_reg);
		
		//$base->kcfg['soft_error'] = true;
		
		$base->db->beginTrans();
		$add_reg = $base->dbquery($sql_reg);
                            
		$regpid = $base->dbgetOne("SELECT CURRVAL('regpatient_regpid_seq')");

		// ★ Inject regpid & pid ke tabel-tabel triase jika berasal dari proses triase
		$ptrid_inject = intval($this->get_var('ptrid', 0, 'int'));
		if ($ptrid_inject && $regpid) {

			// Ambil adlid dari patient_triase
			$adlid_inject = $base->dbGetOne(
				"SELECT adlid FROM patient_triase WHERE ptrid = " . $ptrid_inject
			);

			// A. Update askep_data_list
			if ($adlid_inject) {
				$base->dbQuery("
		UPDATE askep_data_list
		SET    regpid = {$regpid}, pid = {$pid}
		WHERE  adlid  = {$adlid_inject}
		  AND  (regpid IS NULL OR regpid = 0)
	    ");
	}

	// B. Update patient_triase
	$base->dbQuery("
	    UPDATE patient_triase
	    SET    regpid = {$regpid}, pid = {$pid}
	    WHERE  ptrid  = {$ptrid_inject}
	      AND  (regpid IS NULL OR regpid = 0)
	");

	// C. Update patient_vital_signs
	$base->dbQuery("
	    UPDATE patient_vital_signs
	    SET    regpid = {$regpid}, pid = {$pid}
	    WHERE  reff_triase_ptrid = '{$ptrid_inject}'
	      AND  (regpid IS NULL OR regpid = 0)
	");
    }
    
		 if($add_reg)
		 {
			if($is_ambulan=='t')
			{
				$pttid = $base->dbgetone("SELECT pttid 
											FROM poly_tdk_tarif 
											WHERE hcid = 0 AND ptiid=".$this->P['ptiid']." AND fgid = 1
													AND periode_start <= now() AND is_active = 't' AND tarif_tdk > 0
											ORDER BY periode_start DESC
											LIMIT 1");
				$jml_tdk = ($this->get_var('is_double')=='t') ? 2 : 1;
				$sql = "INSERT INTO patient_tindakan(regpid,doctor_id,pttid,ptiid,jumlah,modify_id,create_id, did)
						VALUES(".$regpid.",$doc_id,$pttid,".$this->P['ptiid'].",".$jml_tdk.",$create_id,$create_id, ".$record_reg['current_dept_nr'].")";
				$ok = $base->dbQuery($sql);
				
				$coacode = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ambulance_op_coaid'");					
				$coaid = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE coacode='".$coacode."'");
				
				// KALO kelebihan jarak
				$jarak_lebih = $this->get_var('jrk_lbh');
				if($jarak_lebih > 0)
				{
					if($coaid=='') die('COA Ambulance di control panel belum di set');
					$km_price = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ambulance_per_kilometer'");
					$amount = $jarak_lebih * $km_price;
					$sql = "INSERT INTO bill_patient_row(regpid,coaid,bphid,bill_id,amount,numcount,description,modify_id,create_id)
							VALUES(".$regpid.",".$coaid.",17,-1,".$amount.",".$jarak_lebih.",'Kelebihan Jarak Tempuh',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.")";
					$ok = $base->dbQuery($sql);
					$jam_lebih = $this->get_var('jam_lbh');
				}
				
				//kalo kelebihan jam rino
				if ($jam_lebih > 0 ){
					if($coaid=='') die('COA Ambulance di control panel belum di set');
				//die ('test');
					$jam_price = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ambulance_per_waktu'");
					$amountt_jam = $jam_lebih * $jam_price;
					$sql_jam = "INSERT INTO bill_patient_row(regpid,coaid,bphid,bill_id,amount,numcount,description,modify_id,create_id)
						VALUES(".$regpid.",".$coaid.",17,-1,".$amountt_jam.",".$jam_lebih.",'Kelebihan Jam Tempuh',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.")";
					$ok = $base->dbQuery($sql_jam);
				}
				$prmedis = $this->get_var('prmedis');
				$descripsi = $this->get_var('description');
				//kalo kelebihan jasa paramedis
				if ($prmedis > 0 ){
					if($coaid=='') die('COA Ambulance di control panel belum di set');
				//die ('stopp');
					$prmediss = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ambulance_per_paramedis'");
					$amount_prmedis = $prmedis * $prmediss;
					$sql_prmedis = "INSERT INTO bill_patient_row(regpid, coaid,bphid,bill_id,amount,numcount,description,modify_id,create_id)
						VALUES(".$regpid.",".$coaid.",17,-1,".$amount_prmedis.",".$prmedis.",'Kelebihan Biaya Paramedis,".$descripsi."',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.")";
					$ok = $base->dbQuery($sql_prmedis);
				}
			}
			else
			{
				
				// B : PEMDOK UGD
				/*
					Charge otomatis pemeriksaan dokter UGD
					tindakan yg otomatis ke charge-nya ambil dari kode tindakan yg di set di configs_rs
					Auto Charge Tindakan pemeriksaan dokter UGD dari configs_rs => confname:code_tdk_ugd_auto_bill
				*/
				// echo('BEGIN PEMDOK UGD');
				
				$code_tdk = trim($base->dbGetOne("SELECT data FROM configs_rs WHERE confname='code_tdk_ugd_auto_bill'"));
				
				if ($code_tdk!=NULL && $code_tdk!='' && $code_tdk!='-' && $doc_id!='') {
					//$sql_tdk = "SELECT tdkname, ptiid FROM poly_tdk_list WHERE tdkcode IN ($code_tdk) ORDER BY tdkcode, tdkname";
					#$did_nya = 18;
					$did_nya = $curr_dept;
					$is_mitra = $base->dbGetOne("SELECT COALESCE(is_doc_tamu,'f') FROM person WHERE pid=$doc_id");
					
					$sql_tdk = "SELECT a.ptiid
											FROM poly_tdk_list a
													LEFT JOIN poly_tdk_list_sub b ON (a.ptiid=b.ptiid)
													LEFT JOIN poly_tdk_sub c ON (b.ptsid=c.ptsid)
											WHERE tdkcode IN ($code_tdk) AND c.did= $did_nya
													AND (case when a.status_mitra = '0' then '$is_mitra'
																		when a.status_mitra = '1' then 'f'
																		when a.status_mitra = '2' then 't'
															end) = '$is_mitra'
											ORDER BY tdkcode DESC LIMIT 1";
					
					$vptiid = $base->dbGetOne($sql_tdk);
					
					
					if ($vptiid != '') {
						$myinput_date = $base->dbGetOne("SELECT get_tanggal_periode_tarif($regpid, '$reg_date')");
						
						$sql_pttid = "SELECT pttid
													FROM poly_tdk_tarif
													WHERE ptiid = $vptiid AND
																hcid = 0 AND
																ttid = (SELECT ttid FROM person WHERE pid = $doc_id) AND
																fgid = COALESCE((SELECT fgid FROM insurance_firm WHERE ifirm_id = COALESCE({$record_reg['ifirm_id']},0)),1) AND
																periode_start <= '$myinput_date'::TIMESTAMP AND 
																is_active ='t' AND 
																tarif_tdk > 0 
													ORDER BY periode_start DESC 
													LIMIT 1";
						
						$mypttid = $base->dbGetOne($sql_pttid);
						
						if($mypttid > 0) {
							$rec_tdk = array();
							$rec_tdk['regpid'] = $regpid;
							$rec_tdk['tgl_tindakan'] = $reg_date;
							$rec_tdk['doctor_id'] = $doc_id;
							$rec_tdk['ptiid'] = $vptiid;
							$rec_tdk['modify_id'] = $create_id;
							$rec_tdk['create_id'] = $create_id;
							$rec_tdk['jumlah'] = 1;
							$rec_tdk['pttid'] = $mypttid;
							$rec_tdk['did'] = $did_nya;
							
							$sqli_tdk1 = "select * from patient_tindakan where 1=2";
							$rsi_tdk1 = $base->dbquery($sqli_tdk1);
							$sqli_tdk2 = $base->db->getInsertSql($rsi_tdk1,$rec_tdk);
							$rsi_tdk2 = $base->dbquery($sqli_tdk2);
						}
					}
						/*
        
            -- kalau ada tarif di insert
            IF mypttid > 0 THEN            
          INSERT INTO patient_tindakan (regpid, tgl_tindakan, doctor_id, ptiid, modify_id, create_id, jumlah, pttid )
                VALUES (NEW.regpid, NEW.reg_date, NEW.doctor_id, a.ptiid, NEW.modify_id, NEW.create_id, 1, mypttid);
            END IF;
					*/
					// $this->myprint_r($sql_tdk);									
				}
				// echo('END PEMDOK UGD');
				// E : PEMDOK UGD

				// B : Autocharge UGD by shift 1 dan 2
				/*
					Charge otomatis tindakan UGD
					tindakan yg otomatis ke charge-nya ambil dari ptiid yang di set di configs_rs
				*/
				$autocharge_tindakan_ugd = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'autocharge_tindakan_ugd'");
				if ($autocharge_tindakan_ugd == 't') {
          $tm = new DateTime();
          $ptiid_ugd = array();
          $shift_1 = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'shift_time_ugd_1'");
          $shift_1 = explode('-', $shift_1);
          $shift_1[0] = new DateTime($shift_1[0]);
          $shift_1[1] = new DateTime($shift_1[1]);
          if ($tm->getTimestamp() > $shift_1[0]->getTimestamp() && $tm->getTimestamp() <= $shift_1[1]->getTimestamp()) {
            $ptiid_ugd[] = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'tindakan_ugd_shift_1'");
          }
          $shift_2 = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'shift_time_ugd_2'");
          $shift_2 = explode('-', $shift_2);
          $shift_2[0] = new DateTime($shift_2[0]);
          $shift_2[1] = new DateTime($shift_2[1]);
          if ($shift_2[1] < $shift_2[0]) {
            $cek_before = $tm->getTimestamp() > $shift_2[0]->modify('- 1 days')->getTimestamp() && $tm->getTimestamp() <= $shift_2[1]->getTimestamp();
            $shift_2[0]->modify('+ 1 days');
            $shift_2[1]->modify('+ 1 days');
          }
					$cek_after = $tm->getTimestamp() > $shift_2[0]->getTimestamp() && $tm->getTimestamp() <= $shift_2[1]->getTimestamp();
          if ($cek_before || $cek_after) {
            $ptiid_ugd[] = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'tindakan_ugd_shift_2'");
          }

					foreach($ptiid_ugd as $ptiid) {
						if ($ptiid != '') {
							$myinput_date = $base->dbGetOne("SELECT get_tanggal_periode_tarif($regpid, '$reg_date')");
							
							$sql_cek_pttid = "SELECT pttid
														FROM poly_tdk_tarif
														WHERE ptiid = $ptiid AND
															hcid = get_effective_hcid(0, $regpid) AND
															ttid = (SELECT ttid FROM person WHERE pid = $doc_id) AND
															fgid = COALESCE((SELECT fgid FROM insurance_firm WHERE ifirm_id = COALESCE({$record_reg['ifirm_id']},0)),1) AND
															periode_start <= '$myinput_date'::TIMESTAMP AND 
															is_active ='t' AND 
															tarif_tdk > 0 
														ORDER BY periode_start DESC 
														LIMIT 1";
							
							$mypttid = $base->dbGetOne($sql_cek_pttid);
							
							if($mypttid > 0) {
								$rec_tdk = array();
								$rec_tdk['regpid'] = $regpid;
								$rec_tdk['tgl_tindakan'] = $reg_date;
								$rec_tdk['doctor_id'] = $doc_id;
								$rec_tdk['ptiid'] = $ptiid;
								$rec_tdk['modify_id'] = $create_id;
								$rec_tdk['create_id'] = $create_id;
								$rec_tdk['jumlah'] = 1;
								$rec_tdk['pttid'] = $mypttid;
								$rec_tdk['did'] = $record_reg['current_dept_nr'];
								
								$sqli_tdk1 = "SELECT * FROM patient_tindakan WHERE 1=2";
								$rsi_tdk1 = $base->dbQuery($sqli_tdk1);
								$sqli_tdk2 = $base->db->GetInsertSQL($rsi_tdk1,$rec_tdk);
								$rsi_tdk2 = $base->dbQuery($sqli_tdk2);
							}
						}
					}
				}
				// E : Autocharge UGD by shift 1 dan 2
			}
			
			if($base->db->debug == true)
			{
			   $base->db->rollBackTrans();
			   die('DEBUG');
			}

		   $base->db->commitTrans();

		   // FT-236929-TC98696-Environment_Testing_Salesforce[AI] START
		   // catat Asal Rujukan (rdid) - dan Nama Perujuk (plnprid) kalau ada institusinya - ke perujuk_luar_registrasi_ref
		   if ($rujukan == 2 && $rdid)
		   {
		       $plnprid = $this->get_var('plnprid', '', 'int');
		       $sudah_ada = $base->dbGetOne("SELECT COUNT(plrrid) FROM perujuk_luar_registrasi_ref WHERE regpid = {$regpid}");
		       if ($sudah_ada < 1)
		       {
		           $rs_plrr = $base->dbQuery("SELECT * FROM perujuk_luar_registrasi_ref WHERE 1=2");
		           $rec_plrr = array();
		           // FT-236929-TC98696-Environment_Testing_Salesforce[AI] START
		           // field kedua disimpan sbg plid_child (DOKTER/PRIVATE_INSURANCE/FASKES) atau mnpid (tipe lain) -
		           // keduanya entitas asli (perujuk_luar.plid / mst_nama_perujuk.mnpid), bukan lagi ID tabel mapping
		           $plid_parent = $this->get_var('plid', '', 'int');
		           $rdid_code = $this->get_effective_referrer_dept_code($base, $rdid);
		           $rec_plrr['plid_parent'] = $plid_parent ? $plid_parent : null;
		           if ($rdid_code == 'DOKTER' || $rdid_code == 'PRIVATE_INSURANCE' || $rdid_code == 'FASKES') $rec_plrr['plid_child'] = $plnprid ? $plnprid : null;
		           else $rec_plrr['mnpid'] = $plnprid ? $plnprid : null;
		           // FT-236929-TC98696-Environment_Testing_Salesforce[AI] END
		           $rec_plrr['rdid']    = $rdid;
		           $rec_plrr['regpid']  = $regpid;
		           $base->dbQuery($base->db->getInsertSQL($rs_plrr, $rec_plrr));
		       }
		   }
		   // FT-236929-TC98696-Environment_Testing_Salesforce[AI] END
		 }
		 else
		 {
		   $emsg = $base->db->errormsg();
		   $base->db->rollBackTrans();
		 }
		 
		$ifirm_bpjs     = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ifirm_bpjs'");
		$arr_ifirm_bpjs     = explode(",",$ifirm_bpjs);

		// if($this->P['ifirm_id']==$ifirm_bpjs){
		if (in_array($this->P['ifirm_id'],$arr_ifirm_bpjs)) {
			//UPDATE VCLAIM 2.0 (03.12.2021)
			// $this-> _add_for_bpjs($base,$this->P['pid'],$regpid,$this->P['ifirm_id']);
			loadclass('modules.webservice.vclaim');
			$ws_bpjs = new vclaim($base,'_dummy');
			$ws_bpjs->_add_for_bpjs($base,$this->P['pid'], $regpid, $this->P['ifirm_id']);
		}
     
		 $base->kcfg['soft_error'] = false;
		 if ($regpid == '')
		 {
		   //lihat person pid baru
		   $sql = "select currval('regpatient_regpid_seq')";
		   $newpid = $base->dbGetOne($sql);
		   $this->Q['regpid'] = $newpid;
		 }           
		 else
		 {
		   $this->Q['regpid'] = $regpid;
		 }

     // ★ Inject regpid & pid ke tabel-tabel triase jika berasal dari proses triase
    $ptrid_inject = intval($this->get_var('ptrid', 0, 'int'));
    if ($ptrid_inject && $regpid) {

        // Ambil adlid dari patient_triase
        $adlid_inject = $base->dbGetOne(
            "SELECT adlid FROM patient_triase WHERE ptrid = " . $ptrid_inject
        );

        // A. Update askep_data_list
        if ($adlid_inject) {
            $base->dbQuery("
                UPDATE askep_data_list
                SET    regpid = {$regpid}, pid = {$pid}
                WHERE  adlid  = {$adlid_inject}
                  AND  (regpid IS NULL OR regpid = 0)
            ");
        }

        // B. Update patient_triase
        $base->dbQuery("
            UPDATE patient_triase
            SET    regpid = {$regpid}, pid = {$pid}
            WHERE  ptrid  = {$ptrid_inject}
              AND  (regpid IS NULL OR regpid = 0)
        ");

        // C. Update patient_vital_signs
        $base->dbQuery("
            UPDATE patient_vital_signs
            SET    regpid = {$regpid}, pid = {$pid}
            WHERE  reff_triase_ptrid = '{$ptrid_inject}'
              AND  (regpid IS NULL OR regpid = 0)
        ");
    }
		 
		$sql = "select count(pid) from regpatient where pid='".$pid."'";		
		$count_pid = $base->dbGetOne($sql);		
		
		//OKE here ...
		LoadClass('modules.person.patient.printpopup');
		$tpr = new PrintPopUp($base,'do_nothing');
		// $tpr->tmp_regpid = $this->Q['regpid'];
		// $tpr->sub_print_tracer($base);

		$checktracer = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'print_tracer_pemakaian'");
		if ($checktracer == 't') {
			$_REQUEST['pid'] = $pid;
			$_REQUEST['regpid'] = $this->Q['regpid'];
			$_REQUEST['send_tracer'] = 't';
			$tpr->sub_print_label_rm($base);
		}

		$regnum = $base->dbgetone("SELECT no_reg FROM regpatient WHERE regpid={$regpid}");
		die('<script language="javascript">
				window.top.location.replace(\'index5.php#m/patient/registration_detail/?pid='.$pid.'&regpid='.$regpid.'&regnum='.$regnum.'&'.MYSID.'\');
				// window.open(\'cetak.php?mod=print_tracer&pid='.$pid.'&dari_detail=yes&regpid='.$regpid.'\',\'print_tracer\', \'toolbar=no,  width=600, height=400, top=100, left=100\');
			</script>');		
		}
		
	}/*}}}*/
	
	//==============================private==================
  function _fill_static_registrasi_ugd($base,&$tpl)/*{{{*/
  {
    $cury = date('Y',time());
    $sy = $cury-1;
    $ey = $cury+1;

    $jml = $this->Get_Jumlah_Antri_UGD($base);
    $num = $jml+1;

    $sql = "SELECT * FROM department WHERE dept_code='ugd'";
    $rs = $base->dbquery($sql);

		$d = $this->get_var('d',date('j'));
    $m = $this->get_var('m',date('m'));
    $y = $this->get_var('y',date('Y'));

    if ($d && $m && $y) $tstamp = mktime(date('G'),0,0,$m,$d,$y);

		$dates = getdate($tstamp);		
		$numday = $dates['wday'];
		$d = $this->get_var('d',date('j'));
    $m = $this->get_var('m',date('m'));
    $y = $this->get_var('y',date('Y'));

		$tpl->assign(array(
		  'LIHAT_JADWAL_DOKTER'=>$base->getLang('Lihat Jadwal Dokter'),
      'REGISTRASI'  => $base->getLang('REGISTRASI IGD'),
      'PID'  => $this->get_var('pid'),
      'SESI' => $rs->fields['start_hour'] .' - '.$rs->fields['end_hour'],
      'JUMLAH_ANTRI' => $base->getLang('Jumlah Antrian'),
			'VNUMDAY'=>$numday,
			'DAY'	    =>	$d,
			'MONTH'	  =>	$m,
			'YEAR'	  =>	$y,
      'VANTRI' => ' '.$jml,
      'NOURUT' => $num,
      'DATENOW'  => dateparse::get_combo_option_date(date('d',time())),
      'MONTHNOW'  => dateparse::get_combo_option_month(date('m',time())),
      'YEARNOW'  => dateparse::get_combo_option_year($cury,$sy,$ey),
      'TIMENOW'  => date('H:i',time()),
      'SAVE'  => $base->getLang('Simpan'),	 
      'TUTUP'   => $base->getLang('Tutup'),
	  'Daerah_Tujuan'	=> $base->getLang('Daerah Tujuan'),
	  'Daerah_Terdekat'	=> $base->getLang('Daerah Terdekat'),
	  'Kelebihan_Jarak'	=> $base->getLang('Kelebihan Jarak'),
	  'Antar_Jemput'	=> $base->getLang('Antar Jemput'),
	  'Ya'				=> $base->getLang('Ya'),
	  'Tidak'			=> $base->getLang('Tidak'),
			'SID'	=> SID
    ));
  }/*}}}*/

  function sub_add_registrasi_radiologi($base)/*{{{*/
  {
    $doctor_id = $this->get_var('doctor_id');
    $regpid = $this->get_var('regpid');
    $tm = $this->get_var('tgl').'-'.$this->get_var('bln').'-'. $this->get_var('thn') .' '.$this->get_var('waktu');
    
    $sql = "SELECT * FROM patient_registrasi_lab WHERE 1=2";
    $rs = $base->dbquery($sql);
    $tm = $rs->UserTimeStamp($tm);
    if ($tm == '') $tm = date('Y-m-d H:i',time());

    $record = array();
    $record['tgl_registrasi_lab'] = $tm;
    $record['ptiid'] = $this->get_var('ptiid');
    $record['regpid'] = $this->get_var('regpid');
    $record['doctor_id'] = $this->get_var('doctor_id');
    $record['diagnosa'] = $this->get_var('diagnosa');
    $record['create_id'] = $_SESSION['userdata']->pid;
    $record['modify_id'] = $_SESSION['userdata']->pid;

    $sql = $base->db->getInsertSQL($rs,$record);

    $base->kcfg['soft_error'] = TRUE;
    $base->dbquery($sql);
    $base->kcfg['soft_error'] = FALSE;

    if ($rs == false)
    {
      $this->errmsg = $base->getLang('Kesalahan Insert.');
    }
    return $this->sub_list_registrasi_lab($base);
  }/*}}}*/

  //=======================static================
  function Get_Jumlah_Antri_UGD($base)/*{{{*/
  {
    $sql ="SELECT COUNT(b.regpid) 
           FROM regpatient b
           WHERE 
            b.is_discharged='f' AND
            b.reg_date > (date (NOW())-interval '1 days') AND
            b.reg_date < (date(NOW())+interval '24 hours') GROUP BY b.regpid";
    return $base->dbGetOne($sql);
  }/*}}}*/

	function sub_value_param($base) /*{{{*/
	{
		$this->sub_admit_ugd($base);
	}/*}}}*/
	
	// BEGIN HAEKAL 21 Nov '07 : buat fasilitas tambahan di link popup patient's list IGD mengenai catatan perawat untuk pasien
	function sub_ugd_notes($base)
  {
    $tpl = $base->_get_tpl('igd_notes.html');
    $regpid = $this->get_var('regpid');
    $pid = $this->get_var('pid');
    $is_poly = $this->get_var('is_poly');
    $d = new dateparse;
    
    $sql = "SELECT COALESCE(c.reg_reason, a.reg_reason) AS reg_reason, COALESCE(c.emg_type, a.emg_type) AS emg_type,
          -- COALESCE(c.reg_status, a.reg_status)
          COALESCE(c.reg_status, 'IGD Note Belum Diisi') AS reg_status, COALESCE(c.treatment_notes_igd, a.treatment_notes_igd) AS treatment_notes_igd,
          b.pid, b.name_real, a.reg_date, COALESCE(c.illnes_category, a.illnes_category) AS illnes_category,
          a.reg_type, a.regpid, a.a_counter, a.v_counter, a.no_reg, COALESCE(c.dead_time, a.dead_time) AS dead_time,
          get_doctor_name(a.doctor_id) AS dokter, COALESCE(c.keadaan_keluar, a.keadaan_keluar) AS keadaan_keluar,
          COALESCE(c.is_discharged, a.is_discharged) AS is_discharged, COALESCE(c.discharge_by, a.discharge_by) AS discharge_by,
          COALESCE(c.js_kematian, a.js_kematian) AS js_kematian,c.patient_luka
        FROM regpatient a
        JOIN person b ON b.pid = a.pid
        LEFT JOIN igd_notes c ON a.regpid = c.regpid
        WHERE a.regpid = ".$regpid;
    $rs = $base->dbQuery($sql);
    
    // $sql = "SELECT * FROM (
    //       SELECT '".$base->getLang('Kecelakaan')."'   AS desc, 1 AS reg_reason UNION
    //       SELECT '".$base->getLang('Kecelakaan Kerja')."'   AS desc, 2 AS reg_reason UNION
    //       SELECT '".$base->getLang('Perkelahian')."' AS desc, 3 AS reg_reason UNION
    //       SELECT '".$base->getLang('Keracunan')."' AS desc, 4 AS reg_reason UNION
    //       --SELECT '".$base->getLang('Melahirkan')."'    AS desc, 5 AS reg_reason UNION
    //       SELECT '".$base->getLang('Sakit')."'    AS desc, 6 AS reg_reason
    //     ) x ORDER BY reg_reason";
    $sql = "SELECT $base->getLang('Kecelakaan lalu lintas darat')  AS desc, 7 AS reg_reason UNION
            SELECT $base->getLang('Kecelakaan lalu lintas perairan')  AS desc, 8 AS reg_reason UNION
            SELECT $base->getLang('Kecelakaan lalu lintas udara')  AS desc, 9 AS reg_reason UNION
            SELECT $base->getLang('Bedah lainnya (non kecelakaan)')  AS desc, 10 AS reg_reason UNION
            SELECT $base->getLang('Kekerasan terhadap Perempuan (≥18 tahun)')  AS desc, 11 AS reg_reason UNION
            SELECT $base->getLang('Kekerasan terhadap Anak (<18 tahun)')  AS desc, 12 AS reg_reason UNION
            SELECT $base->getLang('Kekerasan lainnya')  AS desc, 13 AS reg_reason UNION
            SELECT $base->getLang('Non bedah lainnya')  AS desc, 14 AS reg_reason UNION
            SELECT $base->getLang('Kebidanan')  AS desc, 15 AS reg_reason UNION
            SELECT $base->getLang('Psikiatrik')  AS desc, 16 AS reg_reason UNION
            SELECT $base->getLang('Bayi')  AS desc, 17 AS reg_reason UNION
            SELECT $base->getLang('Anak')  AS desc, 18 AS reg_reason UNION
            SELECT $base->getLang('Geriatri')  AS desc, 19 AS reg_reason
            ";
    $rr = $base->dbQuery($sql);
    $reg_reason = $rr->GetMenu2('reg_reason',$rs->fields['reg_reason'],$blank1stItem=true,$multiple=false,$size=0, $selectAttr='class="textbox"');
    
    // emergency type   
    /*$sql = "SELECT 'Pasien Gawat Darurat' as emg_type, 0 as id UNION ALL
        SELECT 'Pasien Gawat Tidak Darurat' as emg_type, 1 as id UNION ALL
        SELECT 'Pasien Tidak Gawat Darurat' as emg_type, 2 as id UNION ALL
        SELECT 'Pasien Tidak Gawat Tidak Darurat' as emg_type, 3 as id 
        ";*/
    $sql = "SELECT 'Darurat' as emg_type, 'Darurat' as id UNION ALL
                SELECT 'Gawat Darurat' as emg_type, 'Gawat Darurat' as id UNION ALL
                SELECT 'True Emergency' as emg_type, 'True Emergency' as id UNION ALL
                SELECT 'False Emergency' as emg_type, 'False Emergency' as id UNION ALL
                SELECT 'Gawat Tidak Darurat' as emg_type, 'Gawat Tidak Darurat' as id UNION ALL
                SELECT 'Darurat Tidak Gawat' as emg_type, 'Darurat Tidak Gawat' as id UNION ALL
        SELECT 'Tidak Darurat' as emg_type, 'Tidak Darurat' as id
        ";
    $re = $base->dbQuery($sql);
    $emg_type = $re->getMenu2('emg_type', $rs->fields['emg_type'],false,false,0,'class="textbox"');
    
    // illnes category
    $sql = "SELECT '' as illnes_category, 0 as id UNION ALL
        SELECT 'Bedah' as illnes_category, 1 as id UNION ALL
        SELECT 'Non Bedah' as illnes_category, 2 as id UNION ALL
        SELECT 'Kebidanan' as illnes_category, 3 as id UNION ALL
        SELECT 'Anak' as illnes_category, 4 as id UNION ALL
        SELECT 'Psikiatrik' as illnes_category, 5 as id
        ";
    $ri = $base->dbQuery($sql);
    $illnes_category = $ri->getMenu2('illnes_category', $rs->fields['illnes_category'],false,false,0,'class="textbox"');
    
    $tipe_2= $this->get_admit_type_name($base,$rs->fields['regpid']);
    if($tipe_2=='Rawat Jalan')
    {
      $nilai_2='V' . $rs->fields['v_counter'];      
    }
    else 
    {
      if($tipe_2=='MCU') 
      {     
        $nilai_2='V' . $rs->fields['v_counter'];
      } 
      else 
      {
        $nilai_2='A' . $rs->fields['a_counter'];        
      }     
    }
    
    switch($rs->fields['reg_status'])
    {
      case 'inpatient':
        $sel_ip = 'selected';
        break;
      case 'refusal':
        $sel_refusal = 'selected';
        $show_dead = 'none';
        $show_dead1 = 'none';
        break;
      case 'rujuk':
        $sel_rujuk = 'selected';
        $show_dead = 'none';
        $show_dead1 = 'none';
        break;
      case 'dead':
        $sel_dead = 'selected';
        $show_dead = '';
        $show_dead1 = 'none';
        break;
      case 'normal':
        $sel_normal = 'selected';
        $show_dead = 'none';
        $show_dead1 = 'none';
        break;
      case 'sembuh':
        $sel_normal = 'selected';
        $show_dead = 'none';
        $show_dead1 = 'none';
        break;
      case 'tidak_tahu':
          $sel_tidak_tahu = 'selected';
          $show_dead = 'none';
          $show_dead1 = 'none';
          break;
      case 'pasien_kabur':
          $sel_pasien_kabur = 'selected';
          $show_dead = 'none';
          $show_dead1 = 'none';
          break;
      case 'pulang_paksa':
          $sel_paksa = 'selected';
          $show_dead = 'none';
          $show_dead1 = 'none';
          break;
      case 'aps':
          $sel_aps = 'selected';
          $show_dead = 'none';
          $show_dead1 = 'none';
          break;
      case 'berobat_jalan':
          $sel_berobat_jalan = 'selected';
          $show_dead = 'none';
          $show_dead1 = 'none';
          break;
      default:
        $sel_blank = 'selected';
        $show_dead = 'none';
        $show_dead1 = 'none';
        break;
    }
    
    /*if($rs->fields['dead_time']==24)
      $sel24 ='checked';
    else if($rs->fields['dead_time']==72)
      $sel72 ='checked';
    else
    {
      $sel24 ='';
      $sel72 ='';
    }*/

    if($rs->fields['keadaan_keluar']==4)
      $sel24 ='checked';
    else if($rs->fields['keadaan_keluar']==5)
      $sel72 ='checked';
    else
    {
      $sel24 ='';
      $sel72 ='';
    }
    

    if($rs->fields['js_kematian']==dnr)
      $dnr ='checked';
    else if($rs->fields['js_kematian']==doa){
      $doa ='checked';
      $sel_doa = 'selected';
      $show_dead = 'none';
      $show_dead1 = 'none';
    }
    else
    {
      $dnr='';
      $doa='';
    }
    
    $jenis_catatan = ($is_poly == 't') ? 'Catatan Poliklinik' : 'Catatan IGD';

    $tpl->assign(array(
      'NAME'        => $base->getLang('Name'),
      'VNAME'       => $rs->fields['name_real'] . ' ( ' . $this->get_medical_record_id($rs->fields['pid']) . ' )',
      'DOC'       => $base->getLang('Dokter'),
      'VDOC'        => $rs->fields['dokter'],
      'No. Reg'     => $base->getLang('No. Reg'),
      'VREG'        => $rs->fields['no_reg'] . ' ( ' . $nilai_2 . ' )',
      'VREG_REASON'   => $reg_reason, 
      'VREG_DATE'     => $d->dbtstamp2stringlong($rs->fields['reg_date']),
      'VEMERGENCY_TYPE' => $emg_type,
      'VILLNES_CATEGORY'  => $illnes_category,
      'VTREAT'      => $rs->fields['treatment_notes_igd'],
      'Catatan IGD'   => $base->getLang($jenis_catatan),
      'REG_REASON'    => $base->getLang('Jenis Kasus'),
      'EMERGENCY_TYPE'  => $base->getLang('Tipe Emergensi'),
      'Tindakan'      => $base->getLang('Tindakan'),
      'regpid'      => $regpid,
      'pid'       => $pid,
      'SAVE'        => $base->getLang('Simpan'),  
      'CLOSE'       => $base->getLang('Tutup'),
      'DISCHARGE_REASON'  => $base->getLang('Alasan Keluar'),
      'PULANG'      => $base->getLang('anjuran dokter (blh pulang)'),
      'TOLAK_RAWAT'   => $base->getLang('Tolak Rawat'),
      'DIRUJUK'     => $base->getLang('Dirujuk'),
      'MENINGGAL'     => $base->getLang('Meninggal'),
      'Kurang dari'   => $base->getLang('Kurang Dari'),
      'Lebih dari'    => $base->getLang('Lebih Dari'),
      'Jam'       => $base->getLang('jam '),
      'REG DATE'      => $base->getLang('Tgl Reg'),
      'DEAD_TIME'     => $base->getLang('Waktu Meninggal'),
      'RAWAT_INAP'    => $base->getLang('Rawat Inap'),
      'sel24'       => $sel24,
      'sel72'       => $sel72,
      'dnr'       => $dnr,
      'doa'       => $doa,
      'sel_normal'    => $sel_normal,
      'sel_refusal'   => $sel_refusal,
      'sel_rujuk'     => $sel_rujuk,
      'sel_dead'      => $sel_dead,
      'sel_doa'     => $sel_doa,
      'sel_ip'      => $sel_ip,
      'sel_tidak_tahu'  => $sel_tidak_tahu,
      'sel_pasien_kabur'  => $sel_pasien_kabur,
      'sel_paksa'     => $sel_paksa,
      'sel_aps'     => $sel_aps,
      'sel_berobat_jalan' => $sel_berobat_jalan,
      'VSHOW_DEAD'    => $show_dead,
      'VSHOW_DEAD1'   => $show_dead1,
      'is_discharged'   => $is_discharged,
      'discharge_date'  => $exit_date,
      'discharge_by'    => $discharge_by,
      'sel_tidak_luka' => $rs->fields['patient_luka'] == 'f' ? 'selected' : '',
      'sel_luka'     => $rs->fields['patient_luka'] == 't' ? 'selected' : '',
    ));
    
    $this->tpl = $tpl;
  }
  
  function sub_ugd_notes_act($base)
  {
    // if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

    $base->db->BeginTrans();

    $regpid = $this->get_var('regpid');
    $pid = $this->get_var('pid');

    if ($this->P['reg_status'] == '')
      $this->P['is_discharged'] = 'f';
    else
    {
      $this->P['dead_time']     = NULL;
      $this->P['is_discharged']   = 't';
      $this->P['discharge_date']  = 'NOW()';
      $this->P['dead_place']    = 'UGD';
      $this->P['discharge_by']  = $_SESSION['userdata']->pid;

      if ($this->P['reg_status'] == 'dead')
      {
        $this->P['dead_time'] = 'NOW()';

        if ($this->P['keadaan_keluar'] == 6)
        {
          $this->P['keadaan_keluar']  = NULL;
          $this->P['js_kematian']   = 'dnr';
        }
        else
          $this->P['js_kematian'] = NULL;
      }

      if ($this->P['reg_status'] == 'doa')
      {
        $this->P['reg_status']    = 'dead';
        $this->P['dead_time']     = 'NOW()';
        $this->P['dead_place']    = 'UGD';
        $this->P['keadaan_keluar']  = NULL;
        $this->P['js_kematian']   = 'doa';
      }
    }

    $rec = $this->P;
    // $ok = TRUE;
    /*
    $sql = "SELECT reg_reason, emg_type, treatment_notes_igd, illnes_category, reg_status, dead_place,
          keadaan_keluar, is_discharged, discharge_date, dead_time, discharge_by, js_kematian
        FROM regpatient
        WHERE regpid = ".$regpid;
    */

    $sql = "SELECT * FROM igd_notes WHERE pid = $pid AND regpid = ".$regpid;
    $rs = $base->dbQuery($sql);

    if ($rs->EOF)
    {
      $rec['create_id'] = $_SESSION['userdata']->pid;
      $rec['modify_id'] = $_SESSION['userdata']->pid;

      $sqlu = $base->db->GetInsertSQL($rs, $rec);
    }
    else
    {
      $rec['modify_id']   = $_SESSION['userdata']->pid;
      $rec['modify_time'] = 'NOW()';

      $sqlu = $base->db->GetUpdateSQL($rs, $rec);
    }

    $ok = $base->dbQuery($sqlu);

    if ($base->db->debug)
    {
      $base->db->RollBackTrans();
      die('DEBUG SQL');
    }

    if ($ok)
    {
      $base->db->CommitTrans();
      die('<script language="javascript">
          window.opener.location.reload();
          window.close();
        </script>');
    }
    else
    {
      $base->db->RollBackTrans();
      die('<script language="javascript">
          alert(\''.$base->getLang('Error Insert').'\');
          window.location.replace(\'?mod=ugd_popup&cmd=ugd_notes&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'\');
        </script>');
    }
  }
	// END HAEKAL 21 Nov '07 : buat fasilitas tambahan di link popup patient's list IGD mengenai catatan perawat untuk pasien

  function sub_list_pasien_triase($base)
  {
    //if($_SESSION['userdata']->pid == 1) $base->db->debug = true;
    $dp = new dateparse;
    $tpl = $base->_get_tpl("list_pasien_triase.html");
    $tpl->defineDynamicBlock('row');

    $startdate =$this->get_var('startdate',date('d-m-Y'));
    $enddate =$this->get_var('enddate',date('d-m-Y'));
    $cari_no_rm = $this->get_var('cari_no_rm','','txt');
    $cari_nama_pasien = $this->get_var('cari_nama_pasien','','txt');
    $cari_doc_id = $this->get_var('cari_doc_id','','txt');

    $label = $this->get_var('label', '', 'txt');
    $regis = $this->get_var('regis', '', 'txt');

    $sql_cb = "select name_real,pid as doc_id from person WHERE is_doctor IS TRUE ORDER BY name_real";
    $rs_cb = $base->dbquery($sql_cb);
    $cmbdoc = $rs_cb->getmenu2('cari_doc_id',$cari_doc_id,true,false,0,'id="cari_doc_id" class="textbox"');

    $sql_cblabel = "SELECT 'Merah' AS name, 'merah' AS id 
                    UNION ALL 
                    SELECT 'Kuning' AS name, 'kuning' AS id 
                    UNION ALL 
                    SELECT 'Hijau' AS name, 'hijau' AS id
                    UNION ALL 
                    SELECT 'Hitam' AS name, 'hitam' AS id";
    $rs_cblabel = $base->dbquery($sql_cblabel);
    $cmblabel = $rs_cblabel->getmenu2('label',$label,true,false,0,'id="label" class="textbox"');

    $sql_cbregis = "SELECT 'Semua (All)' AS name, '' AS id 
                    UNION ALL 
                    SELECT 'Sudah Registrasi' AS name, 'sudah' AS id 
                    UNION ALL 
                    SELECT 'Belum Registrasi' AS name, 'belum' AS id";
    $rs_cbregis = $base->dbquery($sql_cbregis);
    $cmbregis = $rs_cbregis->getmenu2('regis',$regis,false,false,0,'id="regis" class="textbox"');

    $tpl->assign(array(
      'MYDATE1'           => $startdate,
      'MYDATE2'           => $enddate,
      'VCARINORM'         => $cari_no_rm,
      'VCARINAMAPASIEN'   => $cari_nama_pasien,
      'CMBDOC'            => $cmbdoc,
      'CMBLABEL'          => $cmblabel,
      'CMBREGIS'          => $cmbregis,
    ));

    $sqladd = " AND DATE(a.waktu_kedatangan) BETWEEN '".$startdate."' AND '".$enddate."'";
    if($cari_no_rm != '')
    {
      $pid = preg_replace("/\D/", "", $cari_no_rm);
      if($pid) {
        $sqladd .= " AND a.pid = ".$pid." ";
      }
    }

    if($cari_nama_pasien != '') {
      $sqladd .= " AND LOWER(a.name_real) LIKE '%".strtolower($cari_nama_pasien)."%'";
    }

    if($cari_doc_id!='') {
      $sqladd .= " AND a.doctor_id = ".$cari_doc_id." ";
    }

    if ($label != '') {
      $sqladd .= "AND LOWER(a.triase_label) = '".$label."' ";
    }

    if ($regis == 'sudah') {
      $sqladd .= " AND a.regpid IS NOT NULL ";
    } elseif ($regis == 'belum') {
      $sqladd .= " AND (a.regpid IS NULL) ";
    }

    // Query dashboard stats (mengikuti filter aktif)
    $sql_stats = "SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN a.regpid IS NOT NULL THEN 1 ELSE 0 END) AS sudah_regis,
        SUM(CASE WHEN a.regpid IS NULL     THEN 1 ELSE 0 END) AS belum_regis,
        SUM(CASE WHEN LOWER(a.triase_label) = 'merah'  THEN 1 ELSE 0 END) AS label_merah,
        SUM(CASE WHEN LOWER(a.triase_label) = 'kuning' THEN 1 ELSE 0 END) AS label_kuning,
        SUM(CASE WHEN LOWER(a.triase_label) = 'hijau'  THEN 1 ELSE 0 END) AS label_hijau,
        SUM(CASE WHEN LOWER(a.triase_label) = 'hitam'  THEN 1 ELSE 0 END) AS label_hitam
      FROM patient_triase a
      WHERE a.is_triase = 't' ".$sqladd;
    $base->dbsetMode(ADODB_FETCH_ASSOC);
    $rs_stats = $base->dbQuery($sql_stats);
    $tpl->assign(array(
      'DASH_TOTAL'       => intval($rs_stats->fields['total']),
      'DASH_SUDAH_REGIS' => intval($rs_stats->fields['sudah_regis']),
      'DASH_BELUM_REGIS' => intval($rs_stats->fields['belum_regis']),
      'DASH_MERAH'       => intval($rs_stats->fields['label_merah']),
      'DASH_KUNING'      => intval($rs_stats->fields['label_kuning']),
      'DASH_HIJAU'       => intval($rs_stats->fields['label_hijau']),
      'DASH_HITAM'       => intval($rs_stats->fields['label_hitam']),
    ));

    $sql = "SELECT a.*, COALESCE(c.name_real, a.name_real) AS name_real, format_rm(a.pid) as no_rm, b.name_real as dokter, c.mobile_nr1, d.no_reg as no_reg, COALESCE(c.nat_id_nr, a.nik) as nik, COALESCE(EXTRACT(YEAR FROM AGE(c.date_birth))::VARCHAR, a.umur) as umur
            FROM patient_triase a
            LEFT JOIN person b ON a.doctor_id = b.pid
            LEFT JOIN person c ON a.pid = c.pid
            LEFT JOIN regpatient d ON a.regpid = d.regpid AND a.regpid IS NOT NULL
            WHERE a.is_triase = 't' ".$sqladd."
            ORDER BY 
              CASE LOWER(a.triase_label)
                WHEN 'merah'  THEN 1
                WHEN 'kuning' THEN 2
                WHEN 'hijau'  THEN 3
                WHEN 'hitam'  THEN 4
                ELSE 5 
              END ASC,
              a.waktu_kedatangan ASC";
    
    foreach($this->P as $k => $v)
    {
      $add_link .= "&".$k."=".$v;
    }
            
    foreach($this->Q as $k => $v)
    {
      if($k != 'row' && $k != 'mod' && $k != 'cmd')
      $add_link .= "&".$k."=".$v;
    }

    $row = $this->get_var('row',0, 'int');
    $link = '&mod='.$this->get_var('mod').'&cmd='.$this->get_var('cmd').''.$add_link;
    global $QUERY_STRING;
    $QUERY_STRING = $link; 
    $p = new TeraNavbar($base);
    $p->show_page_num=true;
    $rowperpage = 10;
    $rs = $p->Execute($sql,$rowperpage,$rowperpage);
    $l = "";
    $links = $p->getlinks("all", "on");
    for ($y = 0; $y < count($links); $y++)
    {
      $l .= $links[$y] . "&nbsp;&nbsp;";
    }
    $tpl->assign('PREVNEXT',$l);

    if($rs->EOF)
      $tpl->assign('row','<tr><td colspan="5">'.$base->getLang('Data Kosong').'</td></tr>');

    while(!$rs->EOF)
    {
      if($rs->fields['regpid'] == '') {
          $nama_triase = addslashes($rs->fields['name_real']);
          $nik_triase  = $rs->fields['nik'];
          $ptrid       = $rs->fields['ptrid'];

          $btntriase = '
              <input class="btn btn-warning" type="button" value="Verifikasi Pasien"
                  onClick="bukaHalamanCariPasien(' . $ptrid . ', \'' . $nama_triase . '\', \'' . $nik_triase . '\');">
          ';
      } else {
          $btntriase = 'NO. REGISTRASI:<br><span class="text-danger">' . $rs->fields['no_reg'] . '</span>';
      }

      $label_color = 'secondary';

					switch (strtolower($rs->fields['triase_label'])) {
						case 'merah':  $label_color = 'danger';  break;
						case 'kuning': $label_color = 'warning'; break;
						case 'hijau':  $label_color = 'success'; break;
						case 'hitam':  $label_color = 'dark';    break;
					}

      // Nama pasien: jadi link jika sudah registrasi
      $nama_pasien = ucwords($rs->fields['name_real']);
      if (!empty($rs->fields['regpid']) && !empty($rs->fields['pid'])) {
        $url_modul_pasien = "index5.php#m/patient/registration_detail/?pid=".$rs->fields['pid']."&regpid=".$rs->fields['regpid']."&regnum=".$rs->fields['no_reg']."&".MYSID;
        $nama_display = '<a href="" onclick="window.top.location.replace(\''.str_replace("'", "\\'", $url_modul_pasien).'\');return false;" title="Buka Modul Pasien" style="color:#216295;font-weight:bold;">'.$nama_pasien.'</a>';
      } else {
        $nama_display = $nama_pasien;
      }

      $tpl->assignDynamic('row',array(
          'VNO'       => ($row*$rowperpage) + ++$no,
          'VWAKTU_KEDATANGAN' => $dp->dbtstamp2stringlong($rs->fields['waktu_kedatangan']),
          'VNAME_REAL'    => $nama_display,
          'VNORM'   => $rs->fields['no_rm'] ? $rs->fields['no_rm'] : 'Belum memiliki No.RM',
          'VNIK'   => $rs->fields['nik'] ? $rs->fields['nik'] : '-',
          'VUMUR'   => $rs->fields['umur'] ? $rs->fields['umur'].' Tahun' : '-',
          'VTAHUN_LAHIR'   => $rs->fields['tahun_lahir'] ? $rs->fields['tahun_lahir'] : '-',
          'VDOKTER'   => $rs->fields['dokter'],
          'TRIASE_ID' => $rs->fields['triase_id'],
					'TRIASE_BADGE' => '<span class="badge-triase badge-'.$label_color.'"> </span>',
          'VBTNTRIASE'   => $btntriase,
      ));
      $tpl->parseConcatDynamic('row');
      $rs->movenext();
    }

    $this->tpl =& $tpl;
  }

  function sub_update_person_triase($base)
  {
    $base->db->beginTrans();
    $pid = $this->get_var('pid');
    $mobile_nr1 = $this->get_var('mobile_nr1');

    $sql = "UPDATE person SET mobile_nr1 = '$mobile_nr1' WHERE pid = ".$pid;
    $ok = $base->dbQuery($sql);

    if($ok) {
        $base->db->commitTrans();
        $result = array(
            "success" => true,
            "message" => 'Data Berhasil Diperbarui.'
        );
    } else {
        $base->db->rollBackTrans();
        $result = array(
            "success" => false,
            "message" => 'Data Gagal Diperbarui. Silahkan Coba Kembali Sesaat Lagi.'
        );
    }

    header('Content-Type: application/json');
    echo json_encode($result);
    die();
  }

  function sub_check_registrasi_igd_aktif($base)
  {
    $pid = @intval($this->get_var('pid','','int'));
    $sql = "SELECT COUNT(a.regpid) as count
            FROM regpatient a
            WHERE a.pid = {$pid} AND a.is_discharged = 'f' AND a.current_dept_nr = 18";
    $count = $base->dbGetOne($sql);

    header('Content-Type: application/json');
    echo json_encode(['has_active' => $count > 0]);
    die();
  }

  function sub_registrasi_igd_aktif($base)
  {
    // if($_SESSION['userdata']->pid == 1) $base->db->debug = true;
    $tpl = $base->_get_tpl("registrasi_igd_aktif.html");
    $tpl->defineDynamicBlock('row');

    $pid = @intval($this->get_var('pid','','int'));
    $ptrid = @intval($this->get_var('ptrid','','int'));
    $dp = new dateparse;

    $sql = "SELECT format_rm(a.pid) as no_rm, b.name_real, a.regpid, a.no_reg, a.reg_date, c.name_real as dokter
            FROM regpatient a
            INNER JOIN person b ON a.pid = b.pid
            INNER JOIN person c ON a.doctor_id = c.pid
            WHERE a.pid = {$pid} AND a.is_discharged = 'f' AND a.current_dept_nr = 18
            ORDER BY a.reg_date DESC";
    $rs = $base->dbquery($sql);

    $no = 1;
    while(!$rs->EOF)
    {
        $name_real = ucwords($rs->fields['name_real']);
        $btnpilih = '<input class="btn btn-primary" type="button" name="pilih" id="pilih" value="Pilih" onClick="pilih('.$ptrid.','.$pid.', \''.$name_real.'\', \''.$rs->fields['regpid'].'\');">';
       
      $tpl->assignDynamic('row',array(
          'VNO'       => $no++,
          'VNAME_REAL'    => ucwords($rs->fields['name_real']),
          'VNORM'   => $rs->fields['no_rm'] ? $rs->fields['no_rm'] : 'Belum memiliki No.RM',
          'VNOREG'   => $rs->fields['no_reg'] ? 'RJ#'.$rs->fields['no_reg'] : 'Belum memiliki Registrasi',
          'VBTNPILIH'   => $btnpilih,
          'VREGDATE'   => $rs->fields['reg_date'] ? $dp->dbtstamp2stringlong($rs->fields['reg_date']) : '-',
          'VDOKTER'   => $rs->fields['dokter'],
      ));
      $tpl->parseConcatDynamic('row');
      $rs->movenext();
    }

    $this->tpl =& $tpl;
  }

  function sub_insert_keregis_aktif($base)
  {
    $base->db->beginTrans();
    $pid = @intval($this->get_var('pid','','int'));
    $regpid = @intval($this->get_var('regpid','','int'));

    // Cek jika ada data triase
    $ptrid = @intval($this->get_var('ptrid', '', 'int'));
    $sql_triase = "SELECT * FROM patient_triase WHERE ptrid = '".$ptrid."'";
    $rs_triase = $base->dbquery($sql_triase);

    $alid = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='alid_triase'");
    if ($rs_triase->fields['pid'] || $pid !='') {
        $record_patient_triase = ['regpid' => $regpid, 'pid' => $pid];
        $record_askep = ['alid' => $alid, 'regpid' => $regpid, 'pid' => $pid];
        $record_keluhan_utama = ['keluhan_utama' => $rs_triase->fields['keluhan_utama']];

        $pid_new = $rs_triase->fields['pid'] ? $rs_triase->fields['pid'] : $pid;

        // Update patient_triase
        $rs_patient_triase = $base->dbquery("SELECT * FROM patient_triase WHERE ptrid = '".$ptrid."'");
        $ok = $base->dbquery($base->db->getUpdateSql($rs_patient_triase, $record_patient_triase));

        // Update askep
        $rs_askep = $base->dbquery("SELECT * FROM askep_data_list WHERE adlid = ".$rs_triase->fields['adlid']);
        $ok = $base->dbquery($base->db->getUpdateSql($rs_askep, $record_askep));

        // Update keluhan utama untuk ke regpatient
        /*if($rs_triase->fields['keluhan_utama'] != '') {
          $rs_keluhan_utama = $base->dbquery("SELECT * FROM regpatient WHERE regpid = ".$regpid);
          $ok = $base->dbquery($base->db->getUpdateSql($rs_keluhan_utama, $record_keluhan_utama));
        }*/

         // Cek dan update ttv jika ada data
         $sql_check_ttv = "SELECT COUNT(*) FROM patient_vital_signs WHERE reff_triase_ptrid = '".$ptrid."'";
         $ttv_count = $base->dbGetOne($sql_check_ttv);
         
         if ($ttv_count > 0) {
             $rs_ttv = $base->dbquery("SELECT * FROM patient_vital_signs WHERE reff_triase_ptrid = '".$ptrid."'");
             $ok = $base->dbquery($base->db->getUpdateSql($rs_ttv, $record_patient_triase));
         }
    } 

    if($ok) {
        $base->db->commitTrans();
        $result = array(
            "success" => true,
            "message" => 'Data Berhasil Diperbarui.'
        );
    } else {
        $base->db->rollBackTrans();
        $result = array(
            "success" => false,
            "message" => 'Data Gagal Diperbarui. Silahkan Coba Kembali Sesaat Lagi.'
        );
    }

    header('Content-Type: application/json');
    echo json_encode($result);
    die();
  }

  function sub_verifikasi_pasien_triase($base)
  {
      // Reuse class yang sudah ada (patient admission)
      LoadClass('modules.person.patient');
      $adm = new patient($base); // sesuaikan nama class-nya

      // Teruskan parameter pencarian dari request
      $nama  = $this->get_var('nama', '', 'txt');
      $nik   = $this->get_var('nik', '', 'txt');
      $ptrid = $this->get_var('ptrid', '', 'int');

      $adm->Q['keyword1']  = $nama;
      $adm->Q['nik']       = $nik;
      $adm->Q['is_nama']   = 't';
      $adm->Q['is_nik']    = $nik ? 't' : 'f';
      $adm->Q['ptrid']     = $ptrid;

      // Panggil pencarian — hasil render tpl dari sub_patient_search_result
      // tapi kita override tombol "Pilih" menjadi "Gunakan Data Ini" → arahkan ke person_add dengan pid

      // Alternatif lebih simpel: redirect ke popup search dengan param ptrid
      $nama_enc = urlencode($nama);
      $nik_enc  = urlencode($nik);

      // Redirect ke halaman pencarian yang sudah ada, tambah param ptrid
      header("Location: ?mod=patient_admission&cmd=search_to_admit&keyword1={$nama_enc}&nik={$nik_enc}&is_nama=t&is_nik=t&ptrid={$ptrid}&from_triase=t");
      die();
  }

  function sub_cari_pasien_triase($base)
  {
      $tpl = $base->_get_tpl("cari_pasien_triase.html");
      $tpl->defineDynamicBlock('row');

      $ptrid      = intval($this->get_var('ptrid', 0, 'int'));
      $is_form_submit = ($this->get_var('searched', '', 'txt') === '1');

      if ($is_form_submit) {
          // User sudah submit form → pakai nilai dari input form, tidak ada prefill
          $keyword1   = $this->get_var('keyword1', '', 'txt');
          $nik        = $this->get_var('nik', '', 'txt');
          $pid_cari   = $this->get_var('pid', '', 'txt');
          $date_birth = $this->get_var('date_birth', '', 'txt');
      } else {
          // Pertama kali popup dibuka → prefill dari parameter bukaHalamanCariPasien
          $keyword1   = $this->get_var('nama', '', 'txt');  // param 'nama' dari JS
          $nik        = $this->get_var('nik', '', 'txt');
          $pid_cari   = '';
          $date_birth = '';
      }

      $use_konsol   = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'use_konsol'");
      $site_initial = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'inisial_site'");
      $do_search    = ($keyword1 != '' || $nik != '' || $pid_cari != '' || $date_birth != '');
      $found_any    = false;

      // Assign nilai form
      $tpl->assign(array(
          'PTRID'          => $ptrid,
          'VNIK'           => htmlspecialchars($nik),
          'VNORM'          => htmlspecialchars($pid_cari),
          'VNAMA'          => htmlspecialchars($keyword1),
          'VTGL_LAHIR'     => htmlspecialchars($date_birth),
          'VDISP_HASIL'    => $do_search ? '' : 'none',
          'BTN_DAFTAR_BARU' => '',
      ));

      if ($do_search) {

          /* -------- PENCARIAN LOKAL -------- */
          $sql = "SELECT pid, format_rm(pid) as no_rm, name_real, nat_id_nr,
                        to_char(date_birth,'DD-MM-YYYY') as tgl_lahir, mobile_nr1
                  FROM person
                  WHERE is_doctor='f' AND is_nurse='f' AND is_emp='f'
                        AND pid > 1 AND merge_pid IS NULL";

          if ($pid_cari != '') {
              $pid_clean = intval(preg_replace("/\D/", "", $pid_cari));
              if ($pid_clean) $sql .= " AND pid = " . $pid_clean;
          }
          if ($keyword1 != '')   $sql .= " AND LOWER(name_real) LIKE '%" . strtolower($keyword1) . "%'";
          if ($nik != '')        $sql .= " AND nat_id_nr = '" . $nik . "'";
          if ($date_birth != '') $sql .= " AND date_birth = '" . $date_birth . "'";
          $sql .= " ORDER BY name_real LIMIT 30";

          $rs = $base->dbquery($sql);

          while (!$rs->EOF) {
              $found_any = true;
              $pid_found = $rs->fields['pid'];
              $name_esc  = addslashes(ucwords($rs->fields['name_real']));
              $mobile    = $rs->fields['mobile_nr1'];

              $btn = "<button class='btn btn-primary btn-sm'
                          onclick=\"window.opener.showValidasiModal(
                              {$ptrid}, {$pid_found}, '{$name_esc}', '{$mobile}'
                          ); window.close(); return false;\">
                          Registrasikan ke IGD
                      </button>";

              $tpl->assignDynamic('row', array(
                  'VSUMBER'           => '<span class="badge badge-info">Lokal</span>',
                  'VNO_RM'            => $rs->fields['no_rm'],
                  'VNAMA_PASIEN'      => ucwords($rs->fields['name_real']),
                  'VNIK_PASIEN'       => $rs->fields['nat_id_nr'] ?: '-',
                  'VTGL_LAHIR_PASIEN' => $rs->fields['tgl_lahir'] ?: '-',
                  'VBTN'              => $btn,
              ));
              $tpl->parseConcatDynamic('row');
              $rs->movenext();
          }

          /* -------- PENCARIAN KONSOL -------- */
          if ($use_konsol == 't') {
              LoadClass('modules.konsolidasi');
              $console = new konsolidasi($base);
              $console->Q['from']      = 'old_patient';
              $console->Q['nama']      = $keyword1;
              $console->Q['nik']       = $nik;
              $console->Q['tgl_lahir'] = $date_birth;

              $returnConsole = json_decode($console->sub_searchDataPatient($base), true);

              if (!isset($returnConsole['error']) &&
                  $returnConsole['metadata']['code'] == '200' &&
                  !isset($returnConsole['response']['data'][0]['message']))
              {
                  foreach ($returnConsole['response']['data'] as $row) {
                      $rm_site     = '';
                      $rm_pusat    = '';
                      $hasThisSite = false;

                      if (is_array($row['source'])) {
                          foreach ($row['source'] as $s) {
                              if ($s['site_initial'] === $site_initial && $s['pid_site'] != 'Belum Terdaftar') {
                                  $hasThisSite = true;
                                  $rm_site     = intval(str_replace('-', '', $s['pid_site']));
                              }
                          }
                          if ($row['pid']) $rm_pusat = $row['pid'];
                      }

                      $found_any = true;
                      $name_esc  = addslashes(ucwords($row['name_real']));

                      if ($hasThisSite) {
                          // Pasien sudah ada RM di site ini → Registrasikan ke IGD
                          $mobile  = $base->dbGetOne("SELECT mobile_nr1 FROM person WHERE pid = " . $rm_site);
                          $btn     = "<button class='btn btn-primary btn-sm'
                                          onclick=\"window.opener.showValidasiModal(
                                              {$ptrid}, {$rm_site}, '{$name_esc}', '{$mobile}'
                                          ); window.close(); return false;\">
                                          Registrasikan ke IGD
                                      </button>";
                          $sumber       = '<span class="badge badge-warning">Konsol (Ada di Sini)</span>';
                          $no_rm_display = $rm_site;
                      } else {
                          // Hanya ada di site lain → Daftarkan dengan data ini
                          $btn     = "<button class='btn btn-success btn-sm'
                                          onclick=\"daftarkanPasienBaru({$ptrid}, '{$rm_pusat}'); return false;\">
                                          Gunakan Data Ini
                                      </button>";
                          $sumber       = '<span class="badge badge-secondary">Site Lain</span>';
                          $no_rm_display = '-';
                      }

                      $tpl->assignDynamic('row', array(
                          'VSUMBER'           => $sumber,
                          'VNO_RM'            => $no_rm_display,
                          'VNAMA_PASIEN'      => ucwords($row['name_real']),
                          'VNIK_PASIEN'       => $row['nat_id_nr'] ?: '-',
                          'VTGL_LAHIR_PASIEN' => !empty($row['date_birth'])
                                                  ? date('d-m-Y', strtotime($row['date_birth']))
                                                  : '-',
                          'VBTN'              => $btn,
                      ));
                      $tpl->parseConcatDynamic('row');
                  }
              }
          }

          // Jika tidak ada hasil sama sekali
          if (!$found_any) {
              $tpl->assign('row',
                  '<tr><td colspan="6" class="text-center" style="color:#999;">
                      <em>Pasien tidak ditemukan. Silahkan daftarkan sebagai pasien baru.</em>
                  </td></tr>'
              );
          }

          // Tombol Daftarkan Pasien Baru — selalu tampil setelah pencarian
          $tpl->assign('BTN_DAFTAR_BARU',
              "<a href='?mod=person_add&ptrid={$ptrid}'
                  class='btn btn-warning'
                  onclick=\"NewWindow(this.href,'register_pasien','1000','650','yes'); return false;\">
                  Daftarkan Pasien Baru
              </a>"
          );
      }

      $this->tpl =& $tpl;
  }


}
?>
