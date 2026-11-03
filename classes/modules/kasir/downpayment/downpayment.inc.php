<?php
/**
 * File containing extension kasir related to down payment
 * File yang berisi kelas module untuk menangani kasir.
 *
 * PHP versions 4 and 5
 *
 * Copyright (c) 2007 PT. Terakorp Indonesia.
 * All rights reserved.
 *
 * Author: dadan <developer7@gmail.com>, 2007/11/16
 *
 */

/**
 * Load TeraNavbar for page navigation.
 */
loadClass('navbar.teranavbar');

/**
 * Load DateParse for date parse.
 */
loadClass('dateparse');

class downpayment extends kasir
{
    // {{{ Properties

    /**
     * An instance of TeraTemplate object.
     *
     * @var object
     * @access protected
     */
    var $tpl = null;

    /**
     * Module name.
     *
     * @var string
     * @access protected
     */
    var $modname = 'Kasir';

    /**
     * Error message.
     *
     * @var string
     * @access protected
     */
    var $errmsg = '';

    // }}}
    // {{{ Constructor

    /**
     * PHP4 compatible constructor.
     *
     * @param object $base An instance of Base object.
     * @param string $submenu Submenu.
     *
     * @access public
     */
    function downpayment(&$base, $submenu = '')
    {
        $this->__construct($base, $submenu);
    }

    /**
     * PHP5 compatible constructor.
     *
     * @param object $base An instance of Base object.
     * @param string $submenu Submenu.
     *
     * @access public
     */
    function __construct(&$base, $submenu = '')
    {
        if (!defined("BASE_LOADED")) die("kasir.downpayment: base class not loaded");

        //run parent's constructor
        $this->modules();

        if (method_exists($this,"sub_$submenu"))
        {
            $func = "sub_$submenu";
            $this->$func($base);
        }
        else
        {
            htmldie("kasir.downpayment: no submenu '$submenu' function");
        }

        return $this;
    }

    // }}}

    /**
     * Controller for command using $_GET['cmd'].
     *
     * @param object $base An instance of Base object.
     *
     * @access public
     */
    function sub_controller($base)/*{{{*/
    {
        $submenu = $this->get_var('cmd');
        if (method_exists($this,"sub_$submenu") &&
            (!eregi('controller',$submenu)))
        {
            $func = "sub_$submenu";
            $this->$func($base);
        } else {
            return $this->sub_view_flow($base);
        }
    }
    // }}}
	
	  /** list down payment */
  function sub_down_payment($base)/*{{{*/
  {
    if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;
    $d = new dateparse;
    $tpl = $base->_get_tpl('bill_dp_pasien.html');
    $tpl->defineDynamicBlock('row');

    $regpid = $this->get_var('regpid');
    $pid = $this->get_var('pid');
    $doctor_id = -1;

	if($pid == 0)
	{
		die("<script>
				alert('Tidak ada DP untuk pasien OTC');
				window.location.replace('?mod=kasir_lihat_bill&from=&pid=0&regpid=".$regpid."&".MYSID."');
			 </script>");
	}

    $this->_fill_static_bill($base,$tpl,$regpid);
    $this->_fill_dynamic_bill($base,$regpid,$pid,$doctor_id,$tpl);
    $this->_fill_downpayment_paket($base, $tpl);

		$sql = "
			SELECT * FROM
			(
			 SELECT a.bpdid,(select x.name_real from person x where x.pid = a.create_id) as create_by, a.deposit_date,a.amount,a.pid,bool ('t') AS is_deposit,description, a.pay_type 
			 FROM bill_patient_deposit a
			 WHERE a.deposit_type = 1
			 UNION
			 SELECT b.bppid,(select x.name_real from person x where x.pid = b.create_id) as create_by,b.payback_date, b.amount,b.pid,bool ('f'),b.ket as description, NULL  
			 FROM bill_patient_payback b
			 WHERE b.deposit_type <> 'paket'
			) AS c WHERE c.pid='$pid' ORDER BY deposit_date DESC";

    $rs = $base->dbQuery($sql);

		if ($rs->EOF)
		{
				$tpl->Assign('row','');
		}

		$sql = "SELECT deposit FROM person WHERE pid=$pid";
		$totalum = (float) $base->dbgetOne($sql);
    $i = $amount = 0;
    $show_btn_edit_dp = true;
    $show_btn_hapus_dp = true;
    $show_btn_edit_refund = true;
    $show_btn_hapus_refund = true;
    while (!$rs->EOF)
    {			
      $i++;
	$nonecc = 'none';
      if ($rs->fields['is_deposit'] == 'f') //pengembalian uang muka
      {
				$bgcol = "#f5bbbb";
        #$tipe = "(".$base->getLang('Pengembalian Uang Muka').")";
				$prefix = "PU";
				$bppid = $rs->fields['bpdid'];
				$nonecc = 'none';

        // if ($show_btn_edit_refund) $btn_edit = '<input class="btn btn-default" type="button" name="btn_edit" value="Edit" onclick="editRDP('.$rs->fields['bpdid'].');" />';
        // else $btn_edit = '';

        if ($show_btn_hapus_refund) $btn_hapus = '<input class="btn btn-default" type="button" name="btn_hapus" value="Hapus" onclick="hapusRDP('.$rs->fields['bpdid'].');" />';
        else $btn_hapus = '';

        $show_btn_edit_refund = false;
        $show_btn_hapus_refund = false;
      }
      else //sudah di ambil
      {
				$amount += $rs->fields['amount'];
				$bgcol = "#f5f5f5";				
				if($amount<=$totalum) {
					$bgcol = "#a1d287";#eaf5e4
					$totalum -= $amount;
				}
        #$tipe = ''.$base->getLang('Penerimaan Uang Muka').'';
				$prefix = "DP";
				$bppid = '';	
				if($rs->fields['pay_type']==2) $nonecc = '';
				else $nonecc = 'none';		

        // if ($show_btn_edit_dp) $btn_edit = '<input class="btn btn-default" type="button" name="btn_edit" value="Edit" onclick="editDP('.$rs->fields['bpdid'].');" />';
        // else $btn_edit = '';

        if ($show_btn_hapus_dp) $btn_hapus = '<input class="btn btn-default" type="button" name="btn_hapus" value="Hapus" onclick="hapusDP('.$rs->fields['bpdid'].');" />';
        else $btn_hapus = '';

        $show_btn_edit_dp = false;
        $show_btn_hapus_dp = false;
      }
		
		  $tipe = trim($rs->fields['description'] . ' (Create By : ' . $rs->fields['create_by'] . ')');
		
      $tpl->assignDynamic('row', array(
        'VNO'      => $i,
        'BPDID'    => $rs->fields['bpdid'],
        'SID'      => MYSID,
        'PID'      => $pid,
        'BPPID'      => $bppid,
        'REGPID'   => $regpid,
        'PAYSTATUS'=> $status,
        'TIPE'=> $prefix,
        'VTIPE'=> $tipe,
        'BGCOL'=> $bgcol,
        'VNKWI'    => $prefix.$this->get_kwitansi_id($rs->fields['bpdid']),
        'VTGLK'    => $d->dbtstamp2stringlong($rs->fields['deposit_date']),
        'VJUMLAH'  => $this->format_money($base,$rs->fields['amount']),
        'SHOW'     =>($rs->fields['pay_type']==2) ? '' : 'none',
        'BTN_EDIT'  => $btn_edit,
        'BTN_HAPUS' => $btn_hapus,
        ));
      $tpl->parseConcatDynamic('row');			
      $rs->moveNext();
	 
    }

	$tpl->assign(array(
		'NOMENU'	=> ($this->get_var('from')=='apotek')?'_nomenu':'',
		'FROM'		=> $this->get_var('from'),
	));

    $this->tpl = $tpl;
  }/*}}}*/

  function _fill_downpayment_paket($base, $tpl){
    $d = new dateparse;
    $regpid = $this->get_var('regpid');
    $pid = $this->get_var('pid');
    $doctor_id = -1;

    $tpl->defineDynamicBlock('row_paket');
    $sql = "
                        SELECT * FROM
                        (
                         SELECT a.bpdid,(select x.name_real from person x where x.pid = a.create_id) as create_by, a.deposit_date,a.amount,a.pid,bool ('t') AS is_deposit,description, a.pay_type
                         FROM bill_patient_deposit a
			 WHERE a.deposit_type = '2'
                         UNION
                         SELECT b.bppid,(select x.name_real from person x where x.pid = b.create_id) as create_by,b.payback_date, b.amount,b.pid,bool ('f'),b.ket as description, NULL
                         FROM bill_patient_payback b
       WHERE b.deposit_type = 'paket'
                        ) AS c WHERE c.pid='$pid' ORDER BY deposit_date DESC";
    $rs = $base->dbQuery($sql);

                if ($rs->EOF)
                {
                                $tpl->Assign('row_paket','');
                }

                $sql = "SELECT deposit FROM person WHERE pid=$pid";
                $totalum = (float) $base->dbgetOne($sql);
    $i = $amount = 0;
    $show_btn_edit_dp = true;
    $show_btn_hapus_dp = true;
    $show_btn_edit_refund = true;
    $show_btn_hapus_refund = true;
    while (!$rs->EOF)
    {
      $i++;
        $nonecc = 'none';
      if ($rs->fields['is_deposit'] == 'f') //pengembalian uang muka
      {
                                $bgcol = "#f5bbbb";
        #$tipe = "(".$base->getLang('Pengembalian Uang Muka').")";
                                $prefix = "PU";
                                $bppid = $rs->fields['bpdid'];
                                $nonecc = 'none';

        if ($show_btn_hapus_refund) $btn_hapus = '<input class="btn btn-default" type="button" name="btn_hapus" value="Hapus" onclick="hapusRDP('.$rs->fields['bpdid'].');" />';
        else $btn_hapus = '';

        $show_btn_edit_refund = false;
        $show_btn_hapus_refund = false;
      }
      else //sudah di ambil
      {
                                $amount += $rs->fields['amount'];
                                $bgcol = "#f5f5f5";
                                if($amount<=$totalum) {
                                        $bgcol = "#a1d287";#eaf5e4
                                        $totalum -= $amount;
                                }
        #$tipe = ''.$base->getLang('Penerimaan Uang Muka').'';
                                $prefix = "DP";
                                $bppid = '';
                                if($rs->fields['pay_type']==2) $nonecc = '';
                                else $nonecc = 'none';

        if ($show_btn_hapus_dp) $btn_hapus = '<input class="btn btn-default" type="button" name="btn_hapus" value="Hapus" onclick="hapusDP('.$rs->fields['bpdid'].');" />';
        else $btn_hapus = '';

        $show_btn_edit_dp = false;
        $show_btn_hapus_dp = false;
      }

                  $tipe = trim($rs->fields['description'] . ' (Create By : ' . $rs->fields['create_by'] . ')');

      $tpl->assignDynamic('row_paket', array(
        'VNO'      => $i,
        'BPDID'    => $rs->fields['bpdid'],
        'SID'      => MYSID,
        'PID'      => $pid,
        'BPPID'      => $bppid,
        'REGPID'   => $regpid,
        'PAYSTATUS'=> $status,
        'TIPE'=> $prefix,
        'VTIPE'=> $tipe,
        'BGCOL'=> $bgcol,
        'VNKWI'    => $prefix.$this->get_kwitansi_id($rs->fields['bpdid']),
        'VTGLK'    => $d->dbtstamp2stringlong($rs->fields['deposit_date']),
        'VJUMLAH'  => $this->format_money($base,$rs->fields['amount']),
        'SHOW'     =>($rs->fields['pay_type']==2) ? '' : 'none',
        'BTN_EDIT'  => $btn_edit,
        'BTN_HAPUS' => $btn_hapus,
        ));
      $tpl->parseConcatDynamic('row_paket');
      $rs->moveNext();

    }
  }

  function sub_add_down_payment($base)/*{{{*/
  {
    $d = new dateparse;
    $tpl = $base->_get_tpl('bill_dp_pasien_add.html');
    $tpl->defineDynamicBlock('row_reg');
    $regpid = $this->get_var('regpid');
    $pid = $this->get_var('pid');

		$sql = "SELECT (myconcats(a.ifirm_name,'')) AS nmfirm,a.ifirm_id FROM insurance_firm a,firm_type b WHERE a.ftid=b.ftid AND b.is_cc='t' --AND status_kontrak='t'";
		$rs  = $base->dbquery($sql);
		
		// $sqlTransfer = "SELECT coacode || ' - ' || coaname, coaid FROM gl_coa WHERE default_account IN ('B_ASSET_ACCT', 'DISCOUNT_PATIENT')";
		$coaid_transfer = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'coaid_default_transfer_masuk_dp'") ?: 0;
		$sqlTransfer = "SELECT coacode || ' - ' || coaname, coaid FROM gl_coa WHERE coaid IN ({$coaid_transfer})";
		//$sq_coa = "SELECT coacode||' '||coaname, coaid FROM gl_coa WHERE coaid=4911";

		$rsTransfer = $base->dbquery($sqlTransfer);
		$cbTransfer = $rsTransfer->getMenu2('coaid', $coaid_transfer, true, false, 0, 'class="textbox"');

    $tpl->assign(array(
      'TGL'   => $d->isodate2string(date('Y-m-d',time())),
      'REGPID'  => $regpid,
      'PID'  => $pid,
	    'Tambah Uang Muka Pasien'	=> $base->getLang('Tambah Uang Muka Pasien'),
		  'Tanggal'				=> $base->getLang('Tanggal'),
		  'Tipe Pembayaran'		=> $base->getLang('Tipe Pembayaran'),
		  'Jumlah'				=> $base->getLang('Jumlah'),
		  'Keterangan'			=> $base->getLang('Keterangan'),
		  'Simpan'				=> $base->getLang('simpan'),
		  'Kembali'				=> $base->getLang('kembali'),
		  'Tambah Uang Muka baru'=> $base->getLang('Tambah Uang Muka baru'),
		  'Kartu Kredit'		=> $base->getLang('Kartu Kredit'),
		  'CC'   => $rs->getMenu2('cc_id[1]','',false,false,0, 'class="textbox" id="cc_id[1]"'),
			'Tipe Kartu'			=> $base->getLang('Tipe Kartu'),
		  'Nomor Kartu'			=> $base->getLang('No Kartu'),
		  'Origin'				=> $base->getLang('origin'),
		  'AUTH_NUM'			=> $base->getLang('Nomor Otorisasi'),
		  'BATCH_NUM'			=> $base->getLang('Nomor Batch'),
      'SID'  => MYSID,
      'NOREG' => $base->getLang('No. Registrasi'),
      'REGDATE' => $base->getLang('Tgl. Registrasi'),
      'TIPE_KUNJUNGAN'  => $base->getLang('Tipe Kunjungan'),
			'Transfer'				=>	$base->getLang('Transfer'),
			'Transfer To'			=>	$base->getLang('Transfer To'),
			'Transfer From'		=>	$base->getLang('Transfer From'),
			'Account No'			=>	$base->getLang('Account No'),
			'an'							=>	$base->getLang('an'),
			'cbTransfer'			=>	$cbTransfer,
      ));
      
    $sql = "SELECT regpid, reg_date, is_inpatient,(SELECT x.name_short FROM department x WHERE x.did=a.current_dept_nr) as dept 
            FROM regpatient a WHERE a.pid={$pid} AND COALESCE(a.is_discharged,'f') = 'f'";
    $rs = $base->dbQuery($sql);

    if($rs->EOF)
      $tpl->assign('row_reg', '<tr><td colspan=4>Tidak ada registrasi yang aktif</td></tr>');
    
    while(!$rs->EOF)
    {
      $dept = ($rs->fields['is_inpatient']=='t') ? 'Rawat Inap' : $rs->fields['dept'];
      $tpl->assignDynamic('row_reg', array(
        'VNOREG' => $this->get_admit_id($rs->fields['regpid']),
        'VREGDATE' => $d->dbtstamp2string($rs->fields['reg_date']),
        'VTYPE_KUNJUNGAN' => $dept,
        'ACT_REGPID'  => $rs->fields['regpid']
      ));  
      $tpl->parseConcatDynamic('row_reg');
      
      $rs->moveNext();
    }
    
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_act_add_down_payment ($base) /*{{{*/
  {
     #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

    $regpid = $this->get_var('regpid');
    $pid = $this->get_var('pid');
    $jml = round(@floatval($this->get_var('jml')), 2);
    $cc_id = $this->get_var('cc_id');
    $cc_status = $this->get_var('cc_status');
    $cc_number = $this->get_var('cc_number');
    $auth_num = $this->get_var('auth_num');
    $batch_num = $this->get_var('batch_num');
    $cc_amount = $this->get_var('cc_amount');
    $coaid_transfer = $this->get_var('coaid');
    $transfer_from = $this->get_var('transfer_from');
    $account_no = $this->get_var('account_no');
    $tipe_uang_muka = $this->get_var('tipe_uang_muka');
    $an = $this->get_var('an');
    $tipe = $this->get_var('tipe');
    $description = $this->get_var('description');
    $is_notall = $this->get_var('dp_alocation') == 'active_reg' ? 't' : 'f';
    $act_reg = $this->get_var('act_reg', array());
    $myid = $_SESSION['userdata']->pid;
    $bpdid = $tipe != 'cc' ? $base->dbGetOne("SELECT NEXTVAL('bill_patient_deposit_bpdid_seq')") : 0;

  	$sql = array();
    if ($tipe != 'cc' && $jml <= 0)
    {
      $this->tpl = $base->getMessagePage($base->getLang('Pembayaran invalid.'));
      return;
    }

    if ($tipe == 'cc')
    {
      foreach ($cc_id as $k => $v)
      {
        $bpdid = $base->dbGetOne("SELECT NEXTVAL('bill_patient_deposit_bpdid_seq')");

        if ($v == '' || $cc_number[$k] == '')
        {
          $this->tpl = $base->getMessagePage($base->getLang('Harap mengisi data Credit Card.'));
          return;
        }

        $gmtid = $base->dbGetOne("SELECT gmtid_um FROM insurance_firm WHERE ifirm_id = ".$v);
        $sql[] = "INSERT INTO bill_patient_deposit (bpdid, pid, amount, modify_id, create_id, cc_id, cc_number, description, auth_num, batch_num, is_notall, cc_status, pay_type, deposit_type)
                  VALUES ($bpdid, $pid, {$cc_amount[$k]}, $myid, $myid, $v, '{$cc_number[$k]}', '$description', '{$auth_num[$k]}', '{$batch_num[$k]}', '$is_notall', '{$cc_status[$k]}', 2, $tipe_uang_muka)";
      }
    }
    elseif ($tipe == 'transfer')
    {
      if ($coaid_transfer == '' || $transfer_from == '' || $account_no == '' || $an == '')
      {
        $this->tpl = $base->getMessagePage($base->getLang('Harap mengisi data transfer.'));
        return;
      }

      // kalo transfer ngga ada ke insurance_firm, langsung pake COA
      // $gmtid = $base->dbGetOne("SELECT gmtid_um FROM insurance_firm WHERE ifirm_id = ".$cc_id);
      $gmtid = 'null';
      $sql[] = "INSERT INTO bill_patient_deposit (bpdid, pid, amount, modify_id, create_id, transfer_from, account_no, an, description, auth_num, batch_num, is_notall, coaid, pay_type, deposit_type)
                VALUES ($bpdid, $pid, $jml, $myid, $myid, '$transfer_from', '$account_no', '$an', '$description', '$auth_num', '$batch_num', '$is_notall', '$coaid_transfer', 3, $tipe_uang_muka)";
    }
    else
    {
      $gmtid = $base->dbGetOne("SELECT gmtid FROM system_gmt WHERE keyname = 'pp_um_cash'");
      $sql[] = "INSERT INTO bill_patient_deposit (bpdid, pid, amount, modify_id, create_id, description, is_notall, deposit_type)
                VALUES ($bpdid, $pid, $jml, $myid, $myid, '$description', '$is_notall', $tipe_uang_muka)";
    }

    if ($is_notall == 't')
    {
      foreach ($act_reg as $k => $v)
        $sql[] = "INSERT INTO bill_patient_deposit_detail (bpdid, regpid, pid, create_id)
                  VALUES ($bpdid, $v, $pid, $myid)";
    }

    $dnow = $base->dbGetOne("SELECT (DATE(reg_date) <= DATE(NOW())) FROM regpatient WHERE regpid = ".$regpid);
    $base->kcfg['soft_error'] = true;

    $base->db->BeginTrans();

    $sql = array_filter($sql);
    $ret = $base->array_trans_execute($sql,$base->db->debug);

    if ($base->db->debug)
    {
      $base->db->RollBackTrans();
      die('DEBUG SYSTEM');
    }

    if ($ret == '') $ok = true;

    if ($ok && $dnow == 't')
    {
      $sql = "UPDATE regpatient SET is_perjanjian = 'f' WHERE regpid = ".$regpid;
      $ok = $base->dbquery($sql);
    }

    $base->kcfg['soft_error'] = false;

    if ($ok)
      $base->db->CommitTrans();
    else
    {
      $errm = $base->db->errormsg();
      $this->tpl = $base->getMessagePage($base->getLang("DB Error: {$errm}."));
      $base->db->RollbackTrans();
    }

    // add icep 14-05-12
    die('<script language="javascript">
				  alert(\'Sukses\');
				  window.location.replace("?mod=kasir_down_payment&from=&pid='.$pid.'&regpid='.$regpid.'");
				  window.close();
			  </script>');
  } /*}}}*/

  function sub_printout_kwitansi_dp($base)/*{{{*/
  {
		// if ($this->S['userdata']->pid == 1) $base->db->debug =true;
	$vold   = $this->get_var('old');
    $tpl_print =& $base->_get_tpl('print_tpl.html');
    $tpl_print->defineDynamicBlock('page');
	
	if($vold == 't')
		$tpl = $base->_get_tpl('print_uangmuka2_oldversion.html');
	else
    	$tpl = $base->_get_tpl('print_uangmuka2.html');
	
	if ($this->get_var('printable') == 'yes')
	{
		$tpl = $base->_get_tpl('print_uangmuka_printable.html');
  }
  
  // start hendri 21-07-2018
  $now 		= date('d-m-Y h:i:s');
  $date_now 	= date('d F Y');
  // end hendri 21-07-2018
	
	$this->info_rs($base,$tpl);

  	$tpl->assign(array(
	  'NEXT_BR'    => '',
    'BSUBDETAIL' => '',
    // start hendri 21-07-2018
    'TANGGAL_CETAK'	=> $base->getLang('Tanggal Cetak'),
    'VNOW'			    => $now,
    'VDATE'         => $date_now
    // end hendri 21-07-2018
    ));

    //==========statik vars
		//$base->db->debug = true;
		$d = New dateparse;
		$pid   = $this->get_var('pid');
		$bpdid   = $this->get_var('bpdid');
    $bppid   = $this->get_var('bppid');
    $regpid = @intval($this->get_var('regpid'));
		$tipe   = $this->get_var('tipe');
		
		//-----begin fill static DB

		if ($tipe =='DP')
		{
			$sql = "SELECT
          (select bb.room_location from hotel_bed aa left join hotel_room bb ON (aa.hrid = bb.hrid) where aa.hbid = a.current_bed_nr) as ruangan,
          b.*, '' as dokter, x.name_short,x.dept_code, a.reg_date,a.discharge_date,a.financial_class_nr,a.referrer_dr,a.current_dept_nr,a.pid,
          c.name_real,c.name_marga,c.name_family,c.addr_str,c.addr_city,c.contact_person, c.addr_province,AGE(c.date_birth) as age,-1 as jml_bayar,
          -1 as tot_tagihan,a.regpid, a.no_reg
          , json_agg(json_build_object('signer_id', ay.pid, 'signer_name_real', az.name_real, 'sign_url', ay.sign_url)) AS data_signer
          , (CASE
            WHEN bool_and(ay.signer_status = 1) THEN 2
            WHEN bool_or(ay.signer_status = 1) THEN 1
            WHEN ax.edid IS NOT NULL THEN 0
            ELSE -1
          END) AS esign_status
        FROM bill_patient_deposit b
        LEFT JOIN regpatient a ON a.regpid = $regpid
        LEFT JOIN person c ON b.pid = c.pid
        LEFT JOIN department x ON x.did = a.current_dept_nr
        LEFT JOIN esign_document ax ON b.bpdid = ax.reff_id AND ax.source = 'deposit'
        LEFT JOIN esign_document_signer ay ON ax.edid = ay.edid
        LEFT JOIN person az ON ay.pid = az.pid
        WHERE
        b.bpdid='$bpdid'
        GROUP BY b.bpdid, a.regpid, c.pid, x.did, ax.edid";
			$tpl->assign(array(
				'dpnone'	=> 'none',
				'pengembalian'	=> '',
				//'TITLE' => 'KWITANSI PEMBAYARAN SEMENTARA',
				'TITLE' => 'BUKTI PEMBAYARAN UANG MUKA',
			));
      $esignSource = 'deposit';
    }
    else
    {
      $sql = "SELECT        
          (select bb.room_location from hotel_bed aa left join hotel_room bb ON (aa.hrid = bb.hrid) where aa.hbid = a.current_bed_nr) as ruangan,
          b.*, '' as dokter, x.name_short,x.dept_code, a.reg_date,a.discharge_date,a.financial_class_nr,a.referrer_dr,a.current_dept_nr,a.pid,
          c.name_real,c.name_marga,c.name_family,c.addr_str,c.addr_city,c.contact_person, c.addr_province,AGE(c.date_birth) as age,-1 as jml_bayar,
          -1 as tot_tagihan, a.no_reg, a.regpid
          , json_agg(json_build_object('signer_id', ay.pid, 'signer_name_real', az.name_real, 'sign_url', ay.sign_url)) AS data_signer
          , (CASE
            WHEN bool_and(ay.signer_status = 1) THEN 2
            WHEN bool_or(ay.signer_status = 1) THEN 1
            WHEN ax.edid IS NOT NULL THEN 0
            ELSE -1
          END) AS esign_status
        FROM bill_patient_payback b
        INNER JOIN regpatient a ON a.regpid = {$regpid}
        INNER JOIN person c ON b.pid = c.pid
        INNER JOIN department x ON x.did = a.current_dept_nr
        LEFT JOIN esign_document ax ON b.bppid = ax.reff_id AND ax.source = 'payback'
        LEFT JOIN esign_document_signer ay ON ax.edid = ay.edid
        LEFT JOIN person az ON ay.pid = az.pid
        WHERE
        b.bppid='$bppid'
        GROUP BY b.bppid, a.regpid, c.pid, x.did, ax.edid";
			$tpl->assign(array(
				'dpnone'	=> '',
				'pengembalian'	=> $base->getLang('PENGEMBALIAN'),
				'TITLE' => 'BUKTI PENGEMBALIAN UANG',
			));
      $esignSource = 'payback';
    }
    
    $rs = $base->dbquery($sql);

    // B: E-Sign
    loadClass('modules.e_sign');
    $e_s = new e_sign($base, '_dummy');
    $tpl->assign(array(
      'VSTATUS_ESIGN' => $e_s->status_req_disp[$rs->fields['esign_status']] ?: '-',
      'VDATA_ESIGN' => $rs->fields['esign_status'].'|'.$rs->fields['create_id'].'|'.$rs->fields['data_signer'],
      'VREFF_ID' => ($tipe =='DP') ? $bpdid : $bppid,
      'VSOURCE_ESIGN' => $esignSource,
      'RANDOM_ID' => uniqid('',true),
      'DISP_PRINT'    => $print == 't' ? '' : 'hidden',
      'DISP_NO_PRINT' => $print == 't' ? 'hidden' : '',
    ));

    $signature = $this->get_var('signature', array(), 'txt');
    if (!empty($signature)) {
      $signature_pid = implode(',', array_column($signature, 'signer_id'));
      $rs_signer = $base->dbQuery("SELECT pid, name_real FROM person WHERE pid IN ($signature_pid)");
      $arr_signer = $rs_signer->GetAssoc();
      foreach ($signature as $k => $v) {
        $tpl->assign(array(
          'VSIGNATURE_'.$k.'_NAME_REAL' => $arr_signer[$v['signer_id']],
        ));
      }
    }
    // E: E-Sign
    
$addtxt = ' (tunai)';
        $insu = $rs->fields['assurance_id'];
        $ccnu = $rs->fields['cc_number'];

/*
if($tipe=='PU' and $insu !='' and $ccnu !=''){
        $ccc = $base->dbGetOne("SELECT ifirm_name FROM insurance_firm WHERE ifirm_id='{$rs->fields['assurance_id']}'");
        $addtxt = " (via CreditCard $ccc No. {$rs->fields['cc_number']})";
}
*/

   // echo $sql;
    
    if ($rs->EOF)
    {
      $this->tpl = $base->getMessagePage($base->getLang('Data tidak ditemukan.'));
      return;
    }

    // PF-235370-TC97909-Penyesuaian_Kuitansi_DP[AI] START
    $tgl_bayar_raw = ($tipe == 'DP') ? $rs->fields['deposit_date'] : $rs->fields['payback_date'];
    if (!empty($tgl_bayar_raw))
    {
      $now      = date('d-m-Y h:i:s', strtotime($tgl_bayar_raw));
      $date_now = date('d F Y', strtotime($tgl_bayar_raw));
      $tpl->assign(array(
        'VNOW'  => $now,
        'VDATE' => $date_now,
      ));
    }
    // PF-235370-TC97909-Penyesuaian_Kuitansi_DP[AI] END

    $addr = $rs->fields['addr_str'] .' '. $rs->fields['addr_city'] .' '. $rs->fields['addr_province'];
    //$nama = $rs->fields['name_real'] .' '. $rs->fields['name_marga'];
    // $reg  = $this->get_admit_id($rs->fields['regpid']);
    $reg  = $rs->fields['no_reg'];
    $nmr  = $this->get_medical_record_id($rs->fields['pid']);
    $nkw  = $this->get_kwitansi_id($bpid);
    $nama = ($rs->fields['pid']!='0')?$rs->fields['name_real'] .' '. $rs->fields['name_marga']:$this->_get_patient_bebas_name($base,$regpid);
    if ($rs->fields['is_closed'] == 't')
    {
      $belum = '';
    }
    else
    {
      $belum = $base->getLang('B E L U M') . "&nbsp;&nbsp;&nbsp;&nbsp;";
    }
/*
    $subtot   = $this->format_money($base,$rs->fields['total_amount']);
    $bayar    = $this->format_money($base,$rs->fields['jml_bayar']);
    $totbayar = $subtot;

    $jml_bayar = $rs->fields['jml_bayar'];
    $jml_total = $rs->fields['total_amount'];
*/
	// by ddn @ 05-02-15
	$subtot   = $this->format_money($base,$rs->fields['tot_tagihan']);
   	$bayar    = $this->format_money($base,$rs->fields['jml_bayar']);
	$totbayar = $subtot;

	$jml_bayar = $rs->fields['jml_bayar'];
	$jml_total = $rs->fields['tot_tagihan'];


    //print_r($rs->fields);
    //if ($this->isPatientFirm($base, $regpid)) {
        $sisa = ($jml_total) - $jml_bayar;
    //}
    //$sisa = $jml_total - $jml_bayar;

    $regdate = $d->dbtstamp2string($rs->fields['reg_date']);
    $tgl = $d->dbtstamp2string($rs->fields['deposit_date']);
		$jams = explode(" ", (($tipe =='DP') ? $rs->fields['deposit_date'] : $rs->fields['payback_date']));
		$j = explode(":",$jams[1]);
		$jam = "{$j[0]}:{$j[1]}";

    $this->_infors($base, $tpl);
	$umur = str_replace("years","THN",str_replace("mons","BLN",str_replace("days","HR",$rs->fields['age'])));
    $tpl->Assign(array(
      'PID'         => $rs->fields['pid'],
      'RUANGAN'         => $rs->fields['ruangan'],
      'REGPID'      => $rs->fields['regpid'],
      'RM'          => $this->get_medical_record_id($rs->fields['pid']),
	  'VREG_DATE'	=> $d->dbtstamp2string($rs->fields['reg_date']),
	  'VUMUR'		=> $umur,
	  'VPJAWAB'		=> $rs->fields['contact_person'],
      'SID'         => MYSID,
      'BPID'        => $this->get_var('bpid'),
      'NKW'         => $nkw,
      'NOREG'       => $reg,
      'NOPID'       => $this->get_medical_record_id($rs->fields['pid']),
      'ADDR'        => wordwrap(ucwords($addr), 50, "\n&nbsp;"),
      'PEMB_TYPE'   => 'Uang Muka',
      'REGDATE'     => '-',//$regdate,
      'DISCDATE'    => '',//($rs->fields['discharge_date']!='')?$d->dbtstamp2string($rs->fields['discharge_date']):'0/00',
      'DOKTER'      => '',//ucwords($rs->fields['dokter']),
      'OLEH'        => $_SESSION['userdata']->real_name,
      'JAM'	    => $jam,
      'BAYAR'       => $bayar,
        'PRINT'				=> $base->getLang('Print'),
        'PRINT_ALL'   => $base->getLang('Print All'),
      'PRINT_REKAP'	=> $base->getLang('Print Rekap'),
			'CLOSE'				=> $base->getLang('Tutup'),
      'BELUM'       => $belum
          ));
          
          
		//-----end fill static DB

/*
    $d = new DateParse;
		$bppid   = $this->get_var('bppid',-1);
		$bpid   = $this->get_var('bpid',-1);
		$bpdid   = $this->get_var('bpdid',-1);
		$pid   = $this->get_var('pid');
    $regpid = @intval($this->get_var('regpid'));
    $prin   = $this->get_var('print');
    if ($prin != '')
    {
      $tpl->assign('PRINT','<script language="javascript">window.print();</script>');
    }
    else
    {
      $tpl->Assign('PRINT','<input type="button" value=" Print " class="buttons" onClick="parent[\'printable\'].focus();parent[\'printable\'].print();">&nbsp;&nbsp;&nbsp;<input type="button" value=" Tutup " class="buttons" onClick="window.close();">');
    }
*/
		if ($bppid <= 0)
		{
			$txtum = "Uang Muka";
			$prefix = "DP";
    $sql = "SELECT
              b.*,
              c.pid, c.name_real,c.name_marga,
              c.name_family, c.addr_str,c.addr_city, c.addr_province,
              b.amount as jml_bayar,
              (SELECT myconcats(g.name_real,g.name_marga) FROM person g WHERE g.pid=b.modify_id) as namap
            FROM
              bill_patient_deposit b,person c
            WHERE
              b.pid=c.pid AND b.pid='$pid' AND b.bpdid='$bpdid'
              ";
		}
		else
		{
			$txtum = "Pengembalian Uang Muka";
			$prefix = "PU";
			$sql = "SELECT b.*, c.name_real, c.name_marga, c.name_family, c.addr_str, c.addr_city, c.addr_province, b.pid,
                b.amount AS jml_bayar, d.assurance_id AS cc_id, d.cc_number
              FROM bill_patient_payback b
              INNER JOIN person c ON c.pid = b.pid
              LEFT JOIN bill_patient_payment d ON b.bpayid = d.bpayid
              WHERE b.pid = $pid AND b.bppid = ".$bppid;
		}

    $rs = $base->dbquery($sql);
    
    if ($rs->EOF)
    {
      $this->tpl = $base->getMessagePage($base->getLang('Data tidak ditemukan.'));
      return;
    }

    $company = $base->dbgetOne("SELECT DATA FROM configs WHERE confname='company_name'");
    $comaddr = $base->dbgetOne("SELECT DATA FROM configs WHERE confname='company_address'");
    $comphone = $base->dbgetOne("SELECT DATA FROM configs WHERE confname='company_phone'");

    $addr = $rs->fields['addr_str'] .' '. $rs->fields['addr_city'] .' '. $rs->fields['addr_province'];
    //$nama = $rs->fields['name_real'] .' '. $rs->fields['name_marga'];
//    $reg  = '-';
    $nmr  = $this->get_medical_record_id($rs->fields['pid']);
    $nkw  = $prefix . $this->get_kwitansi_id($rs->fields['bpdid']);
    $nama = ($rs->fields['pid']!='0')?$rs->fields['name_real'] .' '. $rs->fields['name_marga']:$this->_get_patient_bebas_name($base,$regpid);
    $nama_penerima = ucwords($this->get_var('pembayar', $nama, 'txt'));
    if($rs->fields['nama_penerima']) $nama_penerima = $rs->fields['nama_penerima'];

    if ($rs->fields['is_closed'] == 't')
    {
      $belum = '';
    }
    else
    {
      $belum = $base->getLang('B E L U M') . "&nbsp;&nbsp;&nbsp;&nbsp;";
    }
    $subtot   = $this->format_money($base,$rs->fields['total_amount']);
    $bayar    = $this->format_money($base,$rs->fields['jml_bayar']);
    $totbayar = $subtot;

    $jml_bayar = $rs->fields['jml_bayar'];
    $jml_total = $rs->fields['total_amount'];
    $sisa = $jml_total - $jml_bayar;

    $regdate = $d->dbtstamp2string($rs->fields['reg_date']);
    $tgl = ($bppid <= 0) ? $d->dbtstamp2string($rs->fields['deposit_date']) : $d->dbtstamp2string($rs->fields['payback_date']);

    if (($rs->fields['cc_id'] != '') && ($rs->fields['cc_number'] != '') && ($rs->fields['pay_type'] == 2))
    {
      $ccc = $base->dbGetOne("SELECT ifirm_name FROM insurance_firm WHERE ifirm_id='{$rs->fields['cc_id']}'");
      if($rs->fields['cc_status'] == 1)
        $addtxt = " (via Credit Card $ccc No. {$rs->fields['cc_number']})";
      else
        $addtxt = " (via Debit Card $ccc No. {$rs->fields['cc_number']})";
    } elseif ($rs->fields['pay_type'] == 3)
      $addtxt = " (via Transfer Account No. {$rs->fields['account_no']})";

    // otorisasi_cetak_ulang_kwitansi_dp[AI] START
    $otorisasi_cetak_ulang_aktif = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'otorisasi_cetak_ulang_kwitansi'");
    $autgid_cetak_ulang = ($otorisasi_cetak_ulang_aktif == 't')
        ? $base->dbGetOne("SELECT autgid FROM auth_group WHERE description = 'Otorisasi Cetak Ulang Kuitansi'")
        : '';

    if ($bppid <= 0)
    {
        $hasil_counter = $base->dbGetOne("SELECT count(id_kwi_print) FROM histori_print_kwitansi_dp WHERE tipe = 'DP' AND bpdid = '".intval($bpdid)."'");
    }
    else
    {
        $hasil_counter = $base->dbGetOne("SELECT count(id_kwi_print) FROM histori_print_kwitansi_dp WHERE tipe = 'PU' AND bppid = '".intval($bppid)."'");
    }
    $counter_copy = ($hasil_counter > 0) ? 'COPY KE- ' . $hasil_counter : 'ASLI';
    // otorisasi_cetak_ulang_kwitansi_dp[AI] END

    $tpl->Assign(array(
      // otorisasi_cetak_ulang_kwitansi_dp[AI] START
      'OTORISASI_CETAK_ULANG_AKTIF' => ($otorisasi_cetak_ulang_aktif == 't') ? 't' : 'f',
      'AUTGID_CETAK_ULANG'          => $autgid_cetak_ulang,
      'COUNTER_COPY'                => $counter_copy,
      'HC1'                         => ($hasil_counter == 0) ? 'checked' : '',
      'HC2'                         => ($hasil_counter > 0)  ? 'checked' : '',
      // otorisasi_cetak_ulang_kwitansi_dp[AI] END
      // PF-235370-TC97909-Penyesuaian_Kuitansi_DP[AI] START
      'DISABLED_KET' => ($hasil_counter > 0) ? 'disabled="disabled" readonly="readonly"' : '',
      // PF-235370-TC97909-Penyesuaian_Kuitansi_DP[AI] END
      'COMNAME'     => $company,
      'COMADDR'     => $comaddr,
      'COMPHONE'    => $comphone,
      'BIL'         => '-',
      'NKP'         => $nkw,
      'NKW'         => '-',
      'NAMA_PENERIMA' => $nama_penerima,
      'NAMA'        => ucwords($this->get_var('pembayar', $nama, 'txt')),
      'NOREG'       => $reg,
      'NOPID'       => $this->get_medical_record_id($rs->fields['pid']),
      'ADDR'        => $addr,
      'SISA'        => $this->format_money($base,$sisa),
      'REGDATE'     => $regdate,
      'DOKTER'      => $rs->fields['dokter'],
      'OLEH'        => $_SESSION['userdata']->real_name,
      'TANGGAL'     => $tgl.' / '.$jam,
      'BPID'        => $bpid,
      'BPPID'     	=> $bppid,
      'BPDID'     	=> $bpdid,
      'REGPID'     	=> $regpid,
      'TIPE'     	=> $tipe,
      'SID'     	=> MYSID,
      'PID'     	=> $pid,
      'SUBTOT'      => $subtot,
      'TOTBAYAR'    => $totbayar,
      'BAYAR'       => $bayar,
      'VPETUGAS'    => $rs->fields['namap'],
      'BELUM'       => $belum,
      'UNTUK'       => $base->getLang($txtum) . $addtxt . "<br> &nbsp;&nbsp;".$rs->fields['description'],
      'PEMB_TYPE'   => $base->getLang($txtum),
	));
		  
	$nokwi = ($tipe =='DP')? 'DP'.str_pad($rs->fields['bpdid'],8,"0",STR_PAD_LEFT) : 'PU'.str_pad($rs->fields['bppid'],8,"0",STR_PAD_LEFT);
		  
	$katakata = ($tipe =='DP')? $base->getLang('Sudah terima dari') : $base->getLang('Sudah diberikan kepada');
	// UNTUK
	$tpl->assign(array(
  //    'TANGGAL'     => $tgl.' / '.$jam,
        'TEXT_BAYAR'        => $print == 't' ? nl2br($this->get_var('ket', '', 'txt')) : $base->getLang($txtum) . $addtxt,
        'BAYAR'       		=> $bayar,
		'Sudah terima dari'	=> $katakata,
		'Banyaknya uang'	=> $base->getLang('Banyaknya uang'),
		'Jumlah'			=> $base->getLang('jumlah'),
		'Untuk pembayaran'	=> $base->getLang('Untuk pembayaran'),
		'VTERBILANG'		=> "(".$base->money2string(intval($rs->fields['jml_bayar']),$_SESSION['language'])." RUPIAH)",
		'DATE'				=> $d->dbtstamp2string(date('Y-m-d')),
		'VLOGIN'			=> $_SESSION['userdata']->real_name,
		'COUNTER'			=> $nokwi,
		'Cetak'				=> $base->getLang('Cetak'),
		'Tutup'				=> $base->getLang('Tutup'),
    ));
	/*	  
	loadclass('nominal');
	$nml = new nominal;
    $tpl->defineDynamicBlock('row_pembayaran_detail');
    $tpl->assignDynamic('row_pembayaran_detail',array(
        'TANGGAL'     => $tgl,
        'UNTUK'       => $base->getLang($txtum) . $addtxt,
        'BAYAR'       => $bayar,
    ));
    $tpl->parseConcatDynamic('row_pembayaran_detail');
	$tpl->assignDynamic('row_pembayaran_detail',array(
        'TANGGAL'     => $tgl,
        'UNTUK'       => '',
        'BAYAR'       => "(".$nml->money2string(intval($rs->fields['jml_bayar']))." rupiah)",
    ));
    $tpl->parseConcatDynamic('row_pembayaran_detail');
    $tpl->assignDynamic('row_pembayaran_detail',array(
        'TANGGAL'     => '',
        'UNTUK'       => "Untuk : ".$rs->fields['description'],
        'BAYAR'       => '',
    ));
    $tpl->parseConcatDynamic('row_pembayaran_detail');
	*/

    $tpl_print->assignDynamic('page', 'HALAMAN', $tpl->parsedPage());
    $tpl_print->parseConcatDynamic('page');
    $this->tpl =& $tpl_print;
  }/*}}}*/

	
	function sub_act_payback_deposit($base)/*{{{*/
	{
		#if($_SESSION['userdata']->pid == 1) $base->db->debug = true;
		$pid = $this->get_var('pid',-1);
		$regpid = $this->get_var('regpid',-1);
		$pass = $this->get_var('pass','');
		$amount = $this->get_var('jml',0);
		$create_id = $_SESSION['userdata']->pid;
		$ket = $this->get_var('ket');
		$coaid = $this->get_var('coaid');
		$pcbid = $this->get_var('pcbid');
		$coaid_tr = $this->get_var('coaid_tr');
		$deposit_type = $this->get_var('deposit_type', 'regular', 'txt');
		$nama_penerima = $this->get_var('nama_penerima', '-', 'txt');

		//cek password
    	$sql = "SELECT b.pid,b.name_real,b.name_marga FROM {$base->kcfg['table']['web_users']} a,person b WHERE a.pid=b.pid AND a.pid='{$_SESSION['userdata']->pid}' AND a.login_pass='".md5("{$pass}") ."'";
		$rsu = $base->dbquery($sql);
		if ($rsu->EOF)
		{
			die("<b><font color='red'>ERROR: ".$base->getLang('Anda salah memasukkan password').".</font><br><input type='button' class='btn btn-default' value='".$base->getLang('Kembali')."' onClick=\"history.go(-1);\">");
		}

		// Check existing person 
		$sql = "SELECT pid,name_real FROM person WHERE pid=$pid";
		$rs = $base->dbquery($sql);
		if ($rs->EOF)
		{
			die("<b><font color='red'>ERROR: ".$base->getLang('Pasien tidak ditemukan').".</font><br><input type='button' class='btn btn-default' value='".$base->getLang('Kembali')."' onClick=\"history.go(-1);\">");
		}

		$pasien = '<b>'.$this->get_medical_record_id($rs->fields['pid']).'</b> '.$rs->fields['name_real'];

		if($deposit_type == 'paket'){
			$sql = "SELECT deposit_paket FROM person WHERE pid=$pid";
		} else {
			$sql = "SELECT deposit FROM person WHERE pid=$pid";
		}
		$total = @intval($base->dbgetOne($sql));
		$totum = $this->format_money($base,$total);

		//cek jumlah pengembalian
		if ($total < $amount)
		{
			die("<b><font color='red'>ERROR: ".$base->getLang('Jumlah pengembalian harus lebih kecil dari sisa uang muka')." .</font><br><input type='button' class='btn btn-default' value='".$base->getLang('Kembali')."' onClick=\"history.go(-1);\">");
		}

		//update sisa deposit
		$sisa = $total - $amount;
		if($deposit_type == 'paket'){
			$sql = "UPDATE person SET deposit_paket=$sisa WHERE pid=$pid";
		} else {
			$sql = "UPDATE person SET deposit=$sisa WHERE pid=$pid";
		}
		$sqls = array();
		$sqls[0] = $sql;
		$rec 				= array();
		
		if($this->P['return_option']=='cash') 
		{
			$coaid = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account='BILLING_FLOAT'");
			$rec['coaid'] = $pcbid;  
			$rec['pay_type'] 					= 1;
		}
 		// dadan(instruksi dr pak luki) : jika pengembalian uang muka ke pasien dgn kartu kredit		
		elseif($this->P['return_option']=='cc')
		{
			$bpayid = $base->dbGetOne("SELECT NEXTVAL('bill_patient_payment_bpayid_seq')");
			$reco['bpayid'] 	= $bpayid;
			$reco['pid'] 		= $pid;
			$reco['amount'] 	= $amount - ($amount * 2); // biar nilainya jadi minus
			$reco['pay_type'] 	= '8'; // 8=balikin um dgn kartu kredit
			$reco['assurance_id']= $this->P['cc_id'];
			$reco['cc_number'] 	= $this->P['cc_number'];
			$reco['batch_num'] 	= $this->P['batch_num'];
			$reco['auth_num'] 	= $this->P['auth_num'];
			$reco['src'] 		= 'kasir';
			$reco['create_id'] 	= $_SESSION['userdata']->pid;
			$reco['modify_id'] 	= $_SESSION['userdata']->pid;
			$reco['paid_by'] 	= $_SESSION['userdata']->name_real;
			$reco['description']= $this->P['ket'];
			$reco['cc_status_done'] = $this->P['pay_type'];
			$sql = "SELECT * FROM bill_patient_payment WHERE 1=2";
			$rs  = $base->dbQuery($sql);
			$sqls[] = $base->db->getInsertSQL($rs,$reco);
			
			$rec['pay_type'] 					= 2;
			$rec['cc_status'] 				= $this->P['pay_type'];
		}
		elseif($this->P['return_option']=='transfer')
		{
				$rec['pay_type'] 					= 3;  
				$rec['coaid'] 					= $coaid_tr;  
				$rec['transfer_form']	= $this->P['transfer_form'];
				$rec['account_no'] 		= $this->P['account_no'];
				$rec['an'] 						= $this->P['an'];
		}
		

		//record data

		$sql 				= "SELECT * FROM bill_patient_payback WHERE 1=2";
		$rs 				= $base->dbquery($sql);
		//$rec 				= array();
		$rec['pid'] 		= $pid;
		$rec['amount'] 		= $amount;
		$rec['create_id'] 	= $_SESSION['userdata']->pid;
		$rec['payback_by'] 	= $_SESSION['userdata']->pid;
		$rec['ket'] 		= $ket;
		$rec['bpayid'] 		= $bpayid;
		$rec['deposit_type']	= $deposit_type;
		$rec['nama_penerima']   = $nama_penerima;
    //if($this->P['return_option']=='cash')
      //$rec['coaid'] = $coaid;  
		$sqls[] = $base->db->getInsertSQL($rs,$rec);
    
		#$sqls[1] = $sql;
		//print_r($sqls);
		
		
		
		//transaction
		$base->db->beginTrans();
		$base->kcfg['soft_error'] = true;
		
		foreach ($sqls as $k=>$v)
		{
			$ok = $base->dbquery($v);
			if (!$ok) break;
		}
		/* ----- debug purpose ----- */
		if($base->db->debug)
		{
			$base->db->rollBackTrans();
			die('debug');
		}
		/* ----- debug purpose ----- */
		if ($ok)
		{
			$base->db->commitTrans();
			if($this->get_var('bayar')=='yes')
				die("<script language=\"javascript\">window.opener.location.reload();window.close();</script>");
			else
				$msg = "".$base->getLang('Pengembalian Selesai').".<script language=\"javascript\">window.opener.location.replace('?mod=kasir_down_payment&pid=$pid&regpid=$regpid&rnd=".rand(1,10000)."&".MYSID."');window.close();</script>";
		}
		else
		{
			$msg = "error: " . $base->db->errormsg();
			$base->db->rollBackTrans();
		}
		//$tpl = $base->_get_tpl('kasir_payback_deposit.html');


		$this->tpl = $base->getMessagePage($msg);
	}/*}}}*/

 	    // {{{ sub_payback_um()

    /**
     * Pengembalian uang muka.
     *
     * @param object $base An instance of Base object.
     *
     * @access public
     */
    function sub_payback_um($base)
    {
	#if($this->S['userdata']->pid == 1) $base->db->debug = 1;
        $tpl = $base->_get_tpl('kasir_payback_deposit.html');
        $tpl->defineDynamicBlock(array('blockPayback'));
        $coaid = $this->get_var('coaid');
		$coaid_tr = $this->get_var('coaid_tr');
        $pid = $this->get_var('pid',-1);
        $regpid = $this->get_var('regpid',-1);
	$deposit_type = $this->get_var('deposit_type', null, 'txt');

        $coaid_bank = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account = 'BILLING_FLOAT' LIMIT 1");
		    $pcbid = $this->get_var('pcbid', $coaid_bank);
        $sql = "SELECT pid,name_real FROM person WHERE pid=$pid";
        $rs = $base->dbquery($sql);
        if ($rs->EOF) {
            die("<b>".$base->getLang('Pasien tidak ditemukan').".</b>");
        }

        $pasien = '<b>'.$this->get_medical_record_id($rs->fields['pid']).'</b> '.$rs->fields['name_real'];

	if($deposit_type == 'paket'){
		$sql = "SELECT deposit_paket FROM person WHERE pid=$pid";
	} else {
		$sql = "SELECT deposit FROM person WHERE pid=$pid";
	}
        $total = (float) $base->dbgetOne($sql);
        $totalum = $total;

        //default value back dp
/*        $sql = 'SELECT (' .
                 '(a.total_amount + a.total_discount) - ( ' .
                     'SELECT CASE WHEN SUM(b.amount) IS NULL THEN 0 ELSE SUM(b.amount) END ' .
                     'FROM bill_patient_payment b WHERE b.bpid=a.bpid' .
                   ') ' .
                 ') AS sisa ' .
               'FROM bill_patient a  '.
               'WHERE a.regpid=' . $regpid . ' AND a.is_closed=\'f\'';
*/      
				$sql = "SELECT SUM(a.total_amount) -
											 (
											 SELECT SUM(d.amount)
											 FROM   bill_patient_payment d, bill_patient a, regpatient b, person c
											 WHERE  d.bpid=a.bpid AND a.regpid=b.regpid AND b.pid=c.pid
															--AND d.pay_type<>3
															AND b.pid='".$pid."'
											 )
								FROM   bill_patient a, regpatient b, person c
								WHERE  a.regpid=b.regpid AND b.pid=c.pid
											 AND b.pid='".$pid."'";
											 
#$base -> db -> debug = true;
				$sisa = (float) $base->dbGetOne($sql);
#$base -> db -> debug = false;

/*        $sql = 'SELECT SUM(c.amount) ' .
               'FROM bill_patient_row c ' .
               'WHERE c.regpid=' . $regpid . ' AND c.bpid IS NULL';
        $sisa += (float) $base->dbGetOne($sql);
*/
        // dadan: hack, agar deposit OTC bisa dibalikin
       if($pid=='0') $sisa = 0;#echo $sisa;
			 
				// UM Boleh dibalikin walaupun UM lebih kecil dari bill
				/*
        if($total > $sisa) 
				{
            $total = $total - $sisa;
        } else {
            $total = 0;
        }
				*/
        if ($total > 0) {
            $alert = ''.$base->getLang('PERHATIAN PROSES INI TIDAK DAPAT DI EDIT/DIULANG').' ' .
                     ''.$base->getLang('HARAP TELITI SAAT MELAKUKAN PENGEMBALIAN').'!';
            $tpl->parseConcatDynamic('blockPayback');
        } else {
            $alert = ''.$base->getLang('TIDAK ADA UANG MUKA YANG TERSISA').'';
            $tpl->assign('blockPayback', '');
        }

		// CREDIT card
		$sql = "SELECT a.ifirm_name, a.ifirm_id FROM insurance_firm a, firm_type b
				WHERE a.ftid=b.ftid AND b.is_cc=TRUE";
		$rs2 = $base->dbQuery($sql);
		
		#$sq_coa = "SELECT coacode||' '||coaname, coaid FROM gl_coa WHERE default_account IN ('B_ASSET_ACCT', 'BILLING_FLOAT')";
		#$sq_coa = "SELECT coacode||' '||coaname, coaid FROM gl_coa WHERE coaid=4911";
		$coacode_bank = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'bank_coaid_transfer'");
    if ($coacode_bank == '')
      $sq_coa = "SELECT '',''";
    else
      $sq_coa = "SELECT a.coacode || ' - ' || a.coaname, a.coaid FROM gl_coa a WHERE coaid = 6217--coaid IN (".$coacode_bank.")";

		$rs_coa = $base->dbQuery($sq_coa);
		$rs_coa_tr = $base->dbQuery($sq_coa);
		
		$default_coaid_cash = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'coaid_default_pengembalian_um'");
		$sq_cash = "SELECT description, coaid FROM petty_cash_book WHERE coaid = {$default_coaid_cash} ORDER BY description";
		$rs_cash = $base->dbquery($sq_cash);

        $tpl->assign(array(
            'ALERT' => $alert,
            'VPAS'  => $pasien,
            'VBAYAR'=> $this->get_var('dr_bayar'),
            'TOTAL' => $total,
            'TOTALUM' => $totalum,
            'TOTUM' => modules::format_money($base, $totalum),
            'TGL'   => date('d M Y',time()),
            'VPET'  => $_SESSION['userdata']->real_name,
            'SID'   => MYSID,
            'PID'   => $pid,
            'REGPID'=> $regpid,
			'RETURN_TYPE'	=>  $base->getLang('Return Type'),
			'INIT_RET_TYPE'	=> $this->get_var('ret_type','cash'),
			
			'Pengembalian Uang Muka Pasien'	=> $base->getLang('Pengembalian Uang Muka Pasien'),
			'Tipe Kartu'	=>	$base->getLang('Tipe Kartu'),
			'Pasien'=> $base->getLang('Pasien'),
			'Sisa Uang Muka'	=> $base->getLang('Sisa Uang Muka'),
			'Tanggal'			=> $base->getLang('Tanggal'),
			'Keterangan'		=> $base->getLang('Keterangan'),
			'Petugas'			=> $base->getLang('Petugas'),
			'Jumlah Pengembalian'=> $base->getLang('Jumlah Pengembalian'),
			'Simpan'			=> $base->getLang('simpan'),
			'Tutup'				=> $base->getLang('tutup'),
			'Kembalikan Uang Muka'=> $base->getLang('Kembalikan Uang Muka'),
			'CC'   				=> $rs2->getMenu2('cc_id','',false,false,0, 'class="textbox"'),
		  	'Nomor Kartu'		=> $base->getLang('No Kartu')	,
		    'Origin'			=> $base->getLang('origin'),
			'Nomor Otorisasi'=> $base->getLang('Nomor Otorisasi'),
				'Nomor Batch'			=> $base->getLang('Nomor Batch'),
			'VCOA'  => $rs_coa->getMenu2('coaid', $coaid, false, false),
			'VCOA_TR'	=> $rs_coa_tr->getMenu2('coaid_tr', $coaid_tr, false, false),
			'VCOACASH' => $rs_cash->getMenu2('pcbid', $pcbid ?: $default_coaid_cash, false, false, 0, 'class="textbox" id="pcbid"'),
		'DEPOSIT_TYPE' => $deposit_type,			
        ));

        $this->tpl = $tpl;
    }
    
    /*
     * add by icep, copas from kedoya 192.168.3.2
     * 9-4-2012 
     */
    function sub_info_cc_edit($base)
	{
		//$base->db->debug = true;
        $tpl = $base->_get_tpl('info_cc_edit.html');
		$bpdid = $this->get_var('bpdid');
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		
		$sql = "select * from bill_patient_deposit where bpdid=$bpdid";
		$rs = $base->dbQuery($sql);
		
		$sql = "SELECT (myconcats(a.ifirm_name,'')) AS nmfirm,a.ifirm_id FROM insurance_firm a,firm_type b WHERE a.ftid=b.ftid AND b.is_cc='t'";
		$rs_cc=$base->dbquery($sql);
        
        $sqlOLD = "SELECT a.settled_amount
                FROM bill_patient_payment a, bill_patient_deposit b
                WHERE b.bpdid=$bpdid
                AND b.pay_type=2 AND a.amount=b.amount AND a.cc_number=b.cc_number AND a.assurance_id=b.cc_id
                AND a.batch_num=b.batch_num AND a.auth_num=b.auth_num AND a.create_time=b.create_time";
        // new 17-04-12 by icep
        $sql_cek = "SELECT *
                FROM bill_patient_payment a, bill_patient_deposit b
                WHERE b.bpdid=$bpdid
                AND b.pay_type=2 AND 
                (CASE WHEN COALESCE(a.gmtid,0) > 0 THEN a.gmtid=b.bpdid ELSE (
                a.amount=b.amount AND a.cc_number=b.cc_number AND a.assurance_id=b.cc_id
                AND a.batch_num=b.batch_num AND a.auth_num=b.auth_num AND a.create_time=b.create_time )END)";
		$rs_cek=$base->dbquery($sql_cek);
        if($rs_cek->EOF){
            die('<script language="javascript">
				alert(\'Data tidak dapat di edit !\');
				window.opener.location.replace("?mod=kasir_down_payment&from=&pid='.$pid.'&regpid='.$regpid.'");
				window.close();
			  </script>');
        }
        $sisa = $rs_cek->fields['settled_amount'];
        //die($sisa);
        //end new 17-04-12
        if ($sisa>0){
            //$disab = 'disabled="disabled"';
            die('<script language="javascript">
				alert(\'Data sudah di settlement !\');
				window.opener.location.replace("?mod=kasir_down_payment&from=&pid='.$pid.'&regpid='.$regpid.'");
				window.close();
			  </script>');
        }
		if($rs->fields['cc_status']==1) { # credit
			$cc1 = 'checked'; $cc2 = $cc3 = '';
		} elseif($rs->fields['cc_status']==2) { # debet
			$cc2 = 'checked'; $cc1 = $cc3 = '';
		} else { # bca card
			$cc3 = 'checked'; $cc2 = $cc1 = '';
		}
        $sql = "SELECT (myconcats(a.ifirm_name,'')) AS nmfirm,a.ifirm_id FROM insurance_firm a,firm_type b WHERE a.ftid=b.ftid AND b.is_cc='t' AND ifirm_id='".$rs->fields['cc_id']."'";
		$rs_info=$base->dbquery($sql);
		$origin = $rs_info->fields['nmfirm'];
        
		$tpl->assign(array(
			'bpdid'  => $bpdid,
			'regpid' => $regpid,
			'pid'    => $pid,
			'NOMOR'	 => $base->getLang('No. CC'),
			'ORIGIN' => $base->getLang('Origin'),
			'TYPE'	 => $base->getLang('Tipe CC'),
			'NAUTH'	 => $base->getLang('Authorization Number '),
			'BATCH'	 => $base->getLang('Batch Number'),
			//'VORIGIN'	=> ($isa>=0)? $origin : $rs_cc->getMenu2('cc_id', $rs->fields['cc_id'],false,false,0,'class="textbox" id="cc_id" {DISAB}'),
            'VORIGIN'	=> $rs_cc->getMenu2('cc_id', $rs->fields['cc_id'],false,false,0,'class="textbox" id="cc_id" {DISAB}'),
			'cc_number' => $rs->fields['cc_number'],
			'cc1' => $cc1,
			'cc2' => $cc2,
			'cc3' => $cc3,
			'auth_num' => $rs->fields['auth_num'],
			'batch' => $rs->fields['batch_num'],
			'SIMPAN' => $base->getLang('Simpan'),
            'DISAB'  => $disab,
            'vcc_id'    => ($isa>0)? $rs->fields['cc_id'] : '',
            'vcc_status'    => ($isa>0)? $rs->fields['cc_status'] : '',
			'sid' => MYSID
		));
		
		$this->tpl = $tpl;
	}
	
    /*
     * add by icep, copas from kedoya 192.168.3.2
     * 9-4-2012 
     */
	function sub_info_cc_edit_act($base)
	{
		$bpdid = $this->get_var('bpdid');
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		
		$sql = "select * from bill_patient_deposit where bpdid=$bpdid";
		$rs = $base->dbQuery($sql);
		
		$rec['cc_number'] = $this->get_var('cc_number');
		$rec['cc_id'] = $this->get_var('cc_id');
		$rec['cc_status'] = $this->get_var('cc_status');
		$rec['auth_num'] = $this->get_var('auth_num');
		$rec['batch_num'] = $this->get_var('batch_num');
		
		$sqlu = $base->db->getUpdateSql($rs, $rec);
		$ok = $base->dbQuery($sqlu);
        //edit by icep
        die('<script language="javascript">
				alert(\'Sukses\');
				window.opener.location.replace("?mod=kasir_down_payment&from=&pid='.$pid.'&regpid='.$regpid.'");
				window.close();
			  </script>');
        /*
		die('<script language="javascript">
				alert(\'Sukses\');
				window.opener.location.reload();
				window.close();
			  </script>');
		*/	  
	}

  function sub_delete_down_payment ($base) /*{{{*/
  {
    //if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

    $pid = $this->get_var('pid');
    $regpid = $this->get_var('regpid');
    $bpdid = $this->get_var('bpdid', 0);
    $mypid = $_SESSION['userdata']->pid;

    $sql = array();
    if ($pid == 0 || $pid == '')
    {
      $this->tpl = $base->getMessagePage($base->getLang('Pasien Invalid.'));
      return;
    }

    if ($bpdid == 0 || $bpdid == '')
    {
      $this->tpl = $base->getMessagePage($base->getLang('Uang Muka Invalid.'));
      return;
    }

    $bill = $base->dbQuery("SELECT bpid FROM bill_patient WHERE regpid = $regpid");
    while(!$bill->EOF){
	$bpid = $bill->fields['bpid'];
    	// Pengecekan apakah DP sudah disetorkan
    	$sql_check = "
        	SELECT COUNT(*)
        	FROM gl_transdetail
        	WHERE gttid = 67
        	AND log_data::json->>'bpid' = '".$bpid."'
    	";
    	$is_setor = $base->dbGetOne($sql_check);

    	if ($is_setor > 0) {
        	// Jika sudah ada setoran kasir, blokir penghapusan
        	$this->tpl = $base->getMessagePage("DP tidak dapat dihapus karena sudah dilakukan setoran kasir.");
        	return;
    	}
    	$bill->moveNext();
    }

    $deposit_type = $base->dbGetOne("SELECT deposit_type FROM bill_patient_deposit WHERE bpdid = $bpdid");
    if($deposit_type == 2){
    	$dp_sekarang = $base->dbGetOne("SELECT deposit_paket FROM person WHERE pid = ".$pid);
    } else {
    	$dp_sekarang = $base->dbGetOne("SELECT deposit FROM person WHERE pid = ".$pid);
    }

    $amount_dp = $base->dbGetOne("SELECT amount FROM bill_patient_deposit WHERE bpdid = ".$bpdid);

    $sisa_dp = floatval($dp_sekarang - $amount_dp);

    if ($sisa_dp < 0)
    {
      $this->tpl = $base->getMessagePage($base->getLang('Uang Muka Tidak Bisa Dihapus, Karena Akan Terjadi Minus.'));
      return;
    }

    $sql[] = "INSERT INTO bill_patient_deposit_detail_backup SELECT *, $mypid AS delete_id, NOW() AS delete_time FROM bill_patient_deposit_detail WHERE bpdid = ".$bpdid;

    $sql[] = "INSERT INTO bill_patient_deposit_backup SELECT *, $mypid AS delete_id, NOW() AS delete_time FROM bill_patient_deposit WHERE bpdid = ".$bpdid;

    $sql[] = "DELETE FROM bill_patient_deposit_detail WHERE bpdid = ".$bpdid;

    $sql[] = "DELETE FROM bill_patient_deposit WHERE bpdid = ".$bpdid;

    $base->kcfg['soft_error'] = true;

    $base->db->BeginTrans();

    $sql = array_filter($sql);

    $ret = $base->array_trans_execute($sql, $base->db->debug);

    if ($base->db->debug)
    {
      $base->db->RollBackTrans();
      die('DEBUG SYSTEM');
    }

    if ($ret == '') $ok = true;

    $base->kcfg['soft_error'] = false;

    if ($ok) $base->db->CommitTrans();
    else
    {
      $errm = $base->db->errormsg();
      $this->tpl = $base->getMessagePage($base->getLang("DB Error: {$errm}."));
    }
      $base->db->RollbackTrans();

    die('<script language="javascript">
          alert(\'Uang Muka Berhasil Dihapus\');
          window.opener.location.reload();
          window.close();
        </script>');
  } /*}}}*/

  function sub_delete_refund_down_payment ($base) /*{{{*/
  {
    #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

    $pid = $this->get_var('pid');
    $regpid = $this->get_var('regpid');
    $bppid = $this->get_var('bppid', 0);
    $mypid = $_SESSION['userdata']->pid;
    $deposit_type = $base->dbGetOne("SELECT deposit_type FROM bill_patient_payback WHERE bppid = $bppid");

    $sql = array();
    if ($pid == 0 || $pid == '')
    {
      $this->tpl = $base->getMessagePage($base->getLang('Pasien Invalid.'));
      return;
    }

    if ($bppid == 0 || $bppid == '')
    {
      $this->tpl = $base->getMessagePage($base->getLang('Pengembalian Uang Muka Invalid.'));
      return;
    }

    if($deposit_type == 'paket'){
	$dp_sekarang = $base->dbGetOne("SELECT deposit_paket FROM person WHERE pid = ".$pid);
    } else {
    	$dp_sekarang = $base->dbGetOne("SELECT deposit FROM person WHERE pid = ".$pid);
    }

    $amount_dp = $base->dbGetOne("SELECT amount FROM bill_patient_payback WHERE bppid = ".$bppid);

    $sisa_dp = floatval($dp_sekarang + $amount_dp);

    $sql[] = "INSERT INTO bill_patient_payback_backup SELECT *, $mypid AS delete_id, NOW() AS delete_time FROM bill_patient_payback WHERE bppid = ".$bppid;

    $sql[] = "DELETE FROM bill_patient_payback WHERE bppid = ".$bppid;

    $base->kcfg['soft_error'] = true;

    $base->db->BeginTrans();

    $sql = array_filter($sql);

    $ret = $base->array_trans_execute($sql, $base->db->debug);

    if ($base->db->debug)
    {
      $base->db->RollBackTrans();
      die('DEBUG SYSTEM');
    }

    if ($ret == '') $ok = true;

    $base->kcfg['soft_error'] = false;

    if ($ok) $base->db->CommitTrans();
    else
    {
      $errm = $base->db->errormsg();
      $this->tpl = $base->getMessagePage($base->getLang("DB Error: {$errm}."));
    }
      $base->db->RollbackTrans();

    die('<script language="javascript">
          alert(\'Pengembalian Uang Muka Berhasil Dihapus\');
          window.opener.location.reload();
          window.close();
        </script>');
  } /*}}}*/

    // }}}	

	
	
}
?>
