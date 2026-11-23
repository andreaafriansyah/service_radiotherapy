<?php
/** 
  * @author Iwan S <deon_tom@yahoo.com>
  * September 2007
*/

/**
 * Load TeraNavbar for page navigation.
 */
loadClass('navbar.teranavbar');

/**
 * Load DateParse for date parse.
 */
loadClass('dateparse');

class cc_process extends modules
{
	var $tpl = "";
	var $modname = "Credit Card Process";
	var $errormsg="";
	
    	function cc_process(&$base,$submenu="")/*{{{*/
	{
    		if (!defined("BASE_LOADED")) die("cc_process: base class not loaded");
    		//run parent's constructor
    		$this->modules();

    		if (method_exists($this,"sub_$submenu")){
      			$func = "sub_$submenu";
      			$this->$func($base);
    		}
    		else htmldie("report: no submenu '$submenu' function");
    		return $this;
	}/*}}}*/
  
  	function sub_controller($base)/*{{{*/
  	{
    		$submenu = $this->get_var('cmd');
    		if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu))){
	      		$func = "sub_$submenu";
	      		$this->$func($base);
    		}
    		else return $this->sub_cc_payment_list($base);
	}/*}}}*/

	function sub_cc_payment_list($base){		/*{{{*/
		#print_r($this->Q);
		//$base->db->debug = true;
		#$base->db->beginTrans();
//	   if($this->S['userdata']->pid=='1')$base->db->debug = true;

        $dolist = $this->get_var('dolist'); // add icep
		$is_sett = $this->get_var('is_sett');

		if($dolist=='excel')
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=CCprocess.'.xls);
			$tpl=$base->_get_tpl('cc_payment_list_excel.html');

			$filename = $base->kcfg['basedir']."/images/style.css";
			$fd 			= fopen ($filename, "r");
			$css 			= fread ($fd, filesize ($filename));
			fclose ($fd);

			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
		{
			$tpl = $base->_get_tpl('cc_payment_list.html');
		}

		$tpl->defineDynamicBlock('row');
		$dp= new dateparse;
	    	$d = $this->get_var('d',date('d'));
	    	$m = $this->get_var('m',date('m'));
	    	$y = $this->get_var('y',date('Y'));
	    	// $h = $this->get_var('h',date('H'));
	    	// $mn = $this->get_var('mn',date('i'));
	    	$h = $this->get_var('h', 00);
	    	$mn = $this->get_var('mn', 00);
	    	$d2= $this->get_var('d2',date('d'));
	    	$m2= $this->get_var('m2',date('m'));
	    	$y2= $this->get_var('y2',date('Y'));
	    	// $h2 = $this->get_var('h2',date('H'));
	    	// $mn2 = $this->get_var('mn2',date('i'));
	    	$h2 = $this->get_var('h2', 23);
	    	$mn2 = $this->get_var('mn2', 59);

	    	$reference= $this->get_var('reference');
	    	$cc_type= $this->get_var('cc_type');
	    	$cc_type_real= $this->get_var('cc_type_real');
	    	$ac= $this->get_var('ac');
	    	$btch= $this->get_var('btch');
	    	$chsr= $this->get_var('chsr');
	    	$description= $this->get_var('description');
	    	$auth= $this->get_var('auth');
		$ccnumber = $this->get_var('ccnumber');

		$start=$d."-".$m."-".$y." ".$h.":".$mn.":00";
		$end=$d2."-".$m2."-".$y2." ".$h2.":".$mn2.":00";
		$start2=$y."-".$m."-".$d." ".$h.":".$mn.":00";
		$end2=$y2."-".$m2."-".$d2." ".$h2.":".$mn2.":00";

		// PROSES UPDATE
		if($this->get_var('act')=="edit")
		{
			//print_r($this->Q);exit;
			$nilai_disc = str_replace(',','.',str_replace(".","",$this->get_var('mydisc')));
			$nilai_more = str_replace(',','.',str_replace(".","",$this->get_var('mymore')));
			$nilai_total = str_replace(',','.',str_replace(".","",$this->get_var('mytotal')));
			$tgl = $this->get_var('tgl',date('d-m-Y'));
			$tgl = $dp->iddate2isodate($tgl);

			$sqla = array();
			$sqla[] = "INSERT INTO gl_trans (glstatus, gttid, trans_date, description, modify_id, create_id)
						VALUES (4, 16, '{$tgl}', 'Settlement Card #Ref: ".$reference." #Desc: ".$description."', ".$this->S['userdata']->pid.", ".$this->S['userdata']->pid.")";

			$totbank = 0;
			$coaid_bank = $base->dbGetOne("SELECT coaid_bank FROM insurance_firm WHERE ifirm_id=".@intval($cc_type_real));
			$coaid_cc = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE allow_post='t' AND default_account='MY_CC_PAYMENT'");
			$coaid_commission = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE allow_post='t' AND default_account='MY_CC_COMMISSION'");
			$coaid_hutang_lainlain = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'coaid_hutang_lainlain'");
			$coaid_hutang_lainlain = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE allow_post='t' AND coaid = $coaid_hutang_lainlain");

			$has_updates = false;

			//$this->myprint_r($this->Q);

			foreach($this->Q as $row => $data_item)
			{
				if(substr($row,0,5)=="value")
				{
					$key = substr($row,5);
					$nilai = str_replace(',','.',str_replace(".","",$data_item));
					$record['settled_amount']=$nilai;
					$totbank += $nilai;
					// $record['reference']=$this->Q['reference'];
					// $record['description']=$this->Q['description'];
					// $record['date_settled']=$tgl;
					// $record['company_id']=$this->Q['cc_type_real'];
					// $record['modify_id']=$this->S['userdata']->pid;
					// $record['modify_time']=date('Y-m-d H:i:s');
					//     	$record['settled_adjust'] = ($nilai/$nilai_total) * $nilai_disc;

					// $record['coaid_settled'] = $coaid_bank;
					// $sql = "SELECT * FROM bill_patient_payment WHERE COALESCE(settled_amount,0)<>COALESCE(amount,0) AND bpayid=".$key;
					// $rs_rec = $base->dbQuery($sql);

					if($key < 0)
					{
						$tkid = $key*-1;
						$total_paid_cc = $base->dbGetOne("SELECT total_paid_cc FROM transaksi_kasir WHERE tkid = ".$tkid." ");
						$amount_cc = $base->dbGetOne("SELECT amount FROM transaksi_kasir WHERE tkid = ".$tkid." ");
						$nama_kasir = $base->dbGetOne("SELECT name_real FROM person WHERE pid = (SELECT kasir_id FROM transaksi_kasir WHERE tkid = ".$tkid.") ");

						if($total_paid_cc == '') $total_paid_cc = 0;

						$record['total_paid_cc']=$nilai+$total_paid_cc;
						$record['is_processed_cc']='t';
						$record['is_done_settle_cc']=($amount_cc <= $record['total_paid_cc'] ? 't' : 'f');

						$sql = "SELECT * FROM transaksi_kasir WHERE tkid=".$tkid;
						$rs_rec = $base->dbQuery($sql);
						$regpidnya = 0;
					}
					else
						{
						$record['settled_amount']=$nilai;
						$record['reference']=$this->Q['reference'];
						$record['date_settled']=$tgl;
						$record['company_id']=$this->Q['cc_type_real'];
						$record['modify_id']=$this->S['userdata']->pid;
						$record['modify_time']=date('Y-m-d H:i:s');
						$record['settled_adjust'] = ($nilai/$nilai_total) * $nilai_disc;

						$record['coaid_settled'] = $coaid_bank;
						$sql = "SELECT * FROM bill_patient_payment WHERE COALESCE(settled_amount,0)<>COALESCE(amount,0) AND bpayid=".$key;
						$rs_rec = $base->dbQuery($sql);

						$regpidnya = $base->dbGetone("SELECT b.regpid FROM bill_patient_payment a JOIN bill_patient b ON (a.bpid = b.bpid) WHERE a.bpayid = ".$key);
            if($regpidnya){
							$noregnya = $base->dbGetOne("SELECT kode_reg||'#'||no_reg FROM regpatient WHERE regpid = $regpidnya");
            }else{
							$regpidnya = 0;
							$noregnya = '';
						}

					}

					if ($rs_rec->EOF)
					{
						continue;
					}

					$has_updates = true;

					$sqlu = $base->db->getUpdateSql($rs_rec,$record);
					//die('TEST: '.$sqlu);
					$sqla[] = $sqlu;
					//$excute = $base->dbQuery($sqlu);

					if ($nilai < 0)
					{
						$credit = 0;$debit = abs($nilai);
					}
					else
					{
						$credit = $nilai;$debit = 0;
					}
					//insert detail
					// $sqla[] = "INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,create_id,modify_id,reff_id,trans_date)
					// 			VALUES (CURRVAL('gl_trans_gltid_seq'),$coaid_cc,$debit,$credit,'Settlement Card #Ref: ".$reference." #Desc: ".$description." #NUMBER: {$rs_rec->fields['cc_number']} ,
					// 				batch #{$rs_rec->fields['batch_num']}',".$this->S['userdata']->pid.",".$this->S['userdata']->pid.",{$rs_rec->fields['bpayid']},'$tgl')";
					if($key < 0)
					{
						$tkid = $key*-1;
						$sqla[] = "INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,create_id,modify_id,reff_id,trans_date,regpid) 
									VALUES (CURRVAL('gl_trans_gltid_seq'),$coaid_cc,$debit,$credit,'Settlement Card #Ref: ".$reference." #Desc: ".$description." #NUMBER: {$rs_rec->fields['cc_number']} , 
											batch #{$rs_rec->fields['batch_num']} , kasir #{$nama_kasir} , {$noregnya}',".$this->S['userdata']->pid.",".$this->S['userdata']->pid.",{$key},'$tgl',{$regpidnya})";
					}
					else
					{
						$sqla[] = "INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,create_id,modify_id,reff_id,trans_date,regpid) 
									VALUES (CURRVAL('gl_trans_gltid_seq'),$coaid_cc,$debit,$credit,'Settlement Card #Ref: ".$reference." #Desc: ".$description." #NUMBER: {$rs_rec->fields['cc_number']}  , 
											batch #{$rs_rec->fields['batch_num']} {$noregnya}',".$this->S['userdata']->pid.",".$this->S['userdata']->pid.",{$rs_rec->fields['bpayid']},'$tgl',{$regpidnya})";
					}
				}
			}

			//bila ada commision
			if ($nilai_disc > 0)
			{
				$sqla[] = "INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,create_id,modify_id,trans_date)
							VALUES (CURRVAL('gl_trans_gltid_seq'),$coaid_commission,$nilai_disc,0,'Settlement Card #Ref: ".$reference." #Desc: ".$description."',".$this->S['userdata']->pid.",".$this->S['userdata']->pid.",'$tgl')";
			}

			//bila ada biaya lain-lain
			if ($nilai_more > 0)
			{
				$sqla[] = "INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,create_id,modify_id,trans_date)
							VALUES (CURRVAL('gl_trans_gltid_seq'),$coaid_hutang_lainlain,0,$nilai_more,'Settlement Card #Ref: ".$reference." #Desc: ".$description."',".$this->S['userdata']->pid.",".$this->S['userdata']->pid.",'$tgl')";
			}

			//debet bank
			// $bank_amount = intval($totbank - $nilai_disc);
			$bank_amount = intval($totbank - $nilai_disc + $nilai_more);
			$sqla[] = "INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,create_id,modify_id,trans_date)
						VALUES (CURRVAL('gl_trans_gltid_seq'),$coaid_bank,$bank_amount,0,'Settlement Card #Ref: ".$reference." #Desc: ".$description."',".$this->S['userdata']->pid.",".$this->S['userdata']->pid.",'$tgl')";

			$sqla[] = "UPDATE gl_trans SET is_posted='t' WHERE gltid=CURRVAL('gl_trans_gltid_seq')";

			//$this->myprint_r($sqla); 


			if ($has_updates)
			{
				$ret = $base->array_trans_execute($sqla, $base->db->debug);
				$dolist = 'yes';
				if ($ret != '') //error
				{
					echo "<h1>ERROR</h1> <b>$ret</b>";
				} else {
					echo('<script>
						window.location.replace(\''."index.php?mod=cc_process&cmd=cc_payment_list&d=$d&m=$m&y=$y&d2=$d2&m2=$m2&y2=$y2&is_sett=$is_sett&dolist=yes".'\');
					</script>');
				}
			}
			else
			{
				echo "<script>alert('Tidak ada data yang disimpan');</script>";
			}

			//die($has_updates); exit;
		}

		//$base->db->debug = true;

		$sql = "SELECT a.ifirm_name, a.ifirm_id FROM insurance_firm a, firm_type b
			WHERE a.ftid=b.ftid AND b.is_cc=TRUE";
		$rs_cc = $base->dbquery($sql);
		$cc_type2 = $rs_cc->getMenu2('cc_type',$this->get_var('cc_type'),true,false,0,'class="textbox"');
    	$rs_cc->moveFirst();
		$cc_type2_real = $rs_cc->getMenu2('cc_type_real',$this->get_var('cc_type'),true,false,0,'class="textbox" id="cc_type_real"');

		$frepay = ($cc_type2 != "" && $cc_type > 0) ? $base->db->getOne("SELECT frepay_value FROM insurance_firm WHERE ifirm_id=$cc_type") : 0;

		$sql = "SELECT coacode ||' '||coaname AS account, coaid
			from gl_coa WHERE default_account='B_ASSET_ACCT'
		";
		$rs_ac = $base->dbquery($sql);
		$ac2 = $rs_ac->getMenu2('ac',$this->get_var('ac'),false,false,0,'class="textbox"');

		$sql = "SELECT batch_num FROM bill_patient_payment
			WHERE date(pay_date) BETWEEN '$start2' AND '$end2'
			GROUP by batch_num
		";
		$rs_btch = $base->dbquery($sql);
		$btch2 = $rs_btch->getMenu2('btch',$this->get_var('btch'),true,false,0,'class="textbox"');

		$sql = "SELECT a.name_real FROM person a, bill_patient_payment b
			WHERE a.pid=b.create_id AND date(b.pay_date) BETWEEN '$start2' AND '$end2'
			GROUP by a.name_real";
		$rs_chsr = $base->dbquery($sql);
		$chsr2 = $rs_chsr->getMenu2('chsr',$this->get_var('chsr'),true,false,0,'class="textbox"');

		$type_cc = $this->get_var('type_cc');
		$sql_type = "SELECT 'Credit' AS type, '1' AS id UNION
			     SELECT 'Debet' AS type, '2' AS id
			     ORDER BY id";
		$rs_type = $base->dbquery($sql_type);
		$cbtype = $rs_type->getMenu2('type_cc', $type_cc, true, false, 0, 'class="textbox"');

		$dp = new dateparse;

		$tpl->assign(array(
			'TGL' 		=> date('d-m-Y'),
			'TGL1' 		=> $dp->isodate2string($start),
			'TGL2' 		=> $dp->isodate2string($end),
			'D'      	=> $d,
			'M'      	=> $m,
			'Y'      	=> $y,
			'D2'     	=> $d2,
			'M2'     	=> $m2,
			'Y2'     	=> $y2,
			'DESCRIPTION'  	=> $description,
			'REFERENCE'  	=> $reference,
			'CC_TYPE'   	=> $cc_type,
			'CC_TYPE_REAL'	=> $cc_type_real,
			'AC' 		=> $ac,
			'BATCH' 	=> $btch,
			'BTCH' 		=> $btch,
			'AUTH' 		=> $auth,
			'CASHIER' 	=> $chsr,
			'VTYPE_CC' 	=> $cbtype,
		));

		$tpl->Assign(array(
			'VDESCRIPTION'  => $description,
			'VREFERENCE'  	=> $reference,
			'VCC_TYPE'   	=> $cc_type2,
			'VCC_TYPE_REAL'   	=> $cc_type2_real,
			'VBANK_ACCOUNT' => $ac2,
			'VBATCH' 	=> $btch2,
			'VCASHIER' 	=> $chsr2,
			'DAYS'   	=> $dp->get_combo_option_date($d),
			'MONTHS' 	=> $dp->get_combo_option_month_long($m),
			'YEARS'  	=> $dp->get_combo_option_year($y,date('Y')-5,date('Y')+1),
			'HOURS'		=> $dp->get_combo_option_hour($h),
			'MINUTE'	=> $dp->get_combo_option_minute($mn),
			'DAYS2'  	=> $dp->get_combo_option_date($d2),
			'MONTHS2'	=> $dp->get_combo_option_month_long($m2),
			'YEARS2' 	=> $dp->get_combo_option_year($y2,date('Y')-5,date('Y')+1),
			'HOURS2'	=> $dp->get_combo_option_hour($h2),
			'MINUTE2'	=> $dp->get_combo_option_minute($mn2),

			'FREPAY'	=> $frepay,
		));

    		$tpl->assign(array(
    			'CC_REFERENCE'=>$base->getLang('Proses Kartu Kredit'),
			'Perioda_Tanggal'=>$base->getLang('Perioda Tanggal'),
			'Sampai'=>$base->getLang('Sampai'),
			'Proses'=>$base->getLang('Proses'),
			'Lihat'=>$base->getLang('Lihat'),
			'Batch_No'=>$base->getLang('Batch No.'),
			'Auth_No'=>$base->getLang('Auth No.'),
			'CC_Type'=>$base->getLang('Tipe Kartu Kredit'),
			'CC_Number'=>$base->getLang('Nomor Kartu Kredit'),
			'CC_Settled'=>$base->getLang('Status Pembayaran'),
			'CC_Type_REAL'=>'Settled ' . $base->getLang('Tipe Kartu Kredit'),
			'CHKIN'				=> ($is_sett == 't') ? 'checked' : '',
			'CHKOUT'				=> ($is_sett == 'f') ? 'checked' : '',
			'CHKALL'				=> ($is_sett == '') ? 'checked' : '',
			'Reference'=>$base->getLang('Referensi'),
			'Bank_Account'=>$base->getLang('Bank Akun'),
			'Description'=>$base->getLang('Keterangan'),
			'Paid'=>$base->getLang('Bayar'),
			'Card_No.'=>$base->getLang('No. Kartu'),
			'Payment_Date'=>$base->getLang('Tanggal Pembayaran'),
			'Receipt_Type'=>$base->getLang('Tipe Kwitansi'),
			'Receipt_No'=>$base->getLang('No. Kwitansi'),
			'Card_Amount'=>$base->getLang('Jumlah Nominal'),
			'Amt_Paid'=>$base->getLang('Jumlah Pembayaran'),
			'Outstanding Amount'=>$base->getLang('Sisa Jumlah Piutang'),
			'CC_PAYMENT_LIST'=>$base->getLang('Daftar Pembayaran Kartu Kredit'),
			'SID'=>MYSID,
		));


		// pay_type=2 ===>> untuk pembayaran pake credit card
        if ($dolist=='yes' || $dolist=='excel'){
		/*$sql = "SELECT * FROM bill_patient_payment
			WHERE (pay_type=2 OR pay_type=8 OR pay_type=9) AND date(pay_date) BETWEEN '$start' AND '$end'
		";
		if($btch!="")
			$sql.= " AND batch_num = '$btch' ";
		if($auth!="")
			$sql.= " AND auth_num = '$auth' ";
		if($cc_type!="")
			#$sql.= " AND company_id = $cc_type ";
			$sql.= " AND assurance_id = $cc_type ";					if($ccnumber!="")
			$sql.= " AND cc_number LIKE '%$ccnumber%'";
		*/
		/*if($reference!="")
			$sql.= " AND reference = $reference ";
		if($ac!="")
			$sql.= " AND coaid_settled = $ac ";
		if($chsr!="")
			$sql.= " AND create_id = $chsr ";*/

		//$sql.="ORDER BY batch_num,date(pay_date)";
		/*$sql = "SELECT a.*, (CASE WHEN a.bpid is NULL THEN
                               f.name_real
                             ELSE
                               (CASE WHEN c.pid=0 THEN c.nama_bebas ELSE d.name_real END)
                             END) as name_real,
                             (CASE WHEN a.bpid is NULL THEN
                                'Uang Muka'
                              ELSE
                                c.no_reg
                              END) as no_reg
                FROM bill_patient_payment a
                LEFT JOIN bill_patient b ON a.bpid = b.bpid
                LEFT JOIN regpatient c ON b.regpid = c.regpid
                LEFT JOIN person d ON d.pid = c.pid

                LEFT JOIN bill_patient_deposit e ON a.gmtid = e.bpdid
                LEFT JOIN person f ON e.pid = f.pid

			    WHERE (a.pay_type=2 OR a.pay_type=8 OR a.pay_type=9)
                  AND date(a.pay_date) BETWEEN '$start' AND '$end'
                  UNION ALL(
					SELECT
(a.tkid*-1) as bpayid,NULL as bpid,a.amount,b.trans_date as pay_date,NULL as coaid,2 as pay_type,a.cc_number,a.cc_id as assurance_id,a.cc_id as company_id,'kasir' as src,
NULL as history,NULL as status,b.reff_id,b.modify_time,b.reff_id,b.create_time,0 as depo_amount,NULL as gmtid,NULL as paid_by,'f' as is_acc_done,
a.total_paid_cc as settled_amount,NULL as reference,NULL as date_settled,NULL as coaid_settled,a.batch_num,a.auth_num,NULL as description,'f' as is_payble,
a.amount as amount_round,0 as settled_adjust,NULL as pid, 't' as cc_status, NULL as cc_status_done, NULL as change, NULL as fee_cc_rp, NULL as fee_cc_persen,
't' as check_ar, NULL as ifirm_id,NULL as date_doc,NULL as id_doc,NULL as amount_invoiced,'f' as is_draft,NULL as draft_id,NULL as draft_time,
NULL as draft_amount,(SELECT name_real FROM person WHERE pid = b.reff_id) as name_real,'Transaksi kasir' as no_reg
FROM transaksi_kasir a
LEFT JOIN gl_transdetail b ON (a.gltid = b.gltid)
WHERE a.tipe = 'cc'
GROUP BY a.tkid,a.amount,b.trans_date,a.cc_number,a.cc_id,a.cc_id,b.modify_id,b.modify_time,b.create_id,b.create_time,b.reff_id,
a.total_paid_cc,a.batch_num,a.auth_num,
a.amount
				)
				)xx WHERE 1=1";
		if($btch!="")
			$sql.= " AND a.batch_num = '$btch' ";
		if($auth!="")
			$sql.= " AND a.auth_num = '$auth' ";
		if($cc_type!="")
			#$sql.= " AND company_id = $cc_type ";
			$sql.= " AND a.assurance_id = $cc_type ";					if($ccnumber!="")
			$sql.= " AND a.cc_number LIKE '%$ccnumber%'";
		if($is_sett == 't')
			$sql.= " AND (COALESCE(a.amount,0) - COALESCE(a.settled_amount, 0)) = 0";
		if($is_sett == 'f')
			$sql.= " AND ((COALESCE(a.amount,0) - COALESCE(a.settled_amount, 0)) > 0 )";

		if($type_cc!='')
			$sql.= " AND (a.cc_status_done='".$type_cc."' OR e.cc_status='$type_cc')";
			// $sql.= " AND a.cc_status_done='".$type_cc."'";

		$sql.="ORDER BY a.batch_num,date(a.pay_date)";
        }
		else
		{
			$sql = "SELECT NULL";
		}*/
		$sql = "SELECT xx.* FROM ((SELECT a.*, (CASE WHEN a.bpid is NULL THEN
                               f.name_real
                             ELSE
                               (CASE WHEN c.pid=0 THEN c.nama_bebas ELSE d.name_real END)
                             END) as name_real,
                             (CASE WHEN a.bpid is NULL THEN
                                'Uang Muka'
                              ELSE
                                c.no_reg
                              END) as no_reg
                FROM bill_patient_payment a
                LEFT JOIN bill_patient b ON a.bpid = b.bpid
                LEFT JOIN regpatient c ON b.regpid = c.regpid
                LEFT JOIN person d ON d.pid = c.pid

                LEFT JOIN bill_patient_deposit e ON a.gmtid = e.bpdid
                LEFT JOIN person f ON e.pid = f.pid

			    WHERE (a.pay_type=2 OR a.pay_type=8 OR a.pay_type=9)
                  AND date(a.pay_date) BETWEEN '$start' AND '$end')
				UNION ALL(
					SELECT (a.tkid*-1) as bpayid,NULL as bpid,a.amount,b.trans_date as pay_date,NULL as coaid,2 as pay_type,a.cc_number,a.cc_id as assurance_id,a.cc_id as company_id,'kasir' as src,
							NULL as history,NULL as status,b.reff_id,b.modify_time,b.reff_id,b.create_time,0 as depo_amount,NULL as gmtid,NULL as paid_by,'f' as is_acc_done,
							a.total_paid_cc as settled_amount,NULL as reference,NULL as date_settled,NULL as coaid_settled,a.batch_num,a.auth_num,NULL as description,'f' as is_payble,
							a.amount as amount_round,0 as settled_adjust,NULL as pid, 't' as cc_status, NULL as cc_status_done, NULL as change, NULL as fee_cc_rp, NULL as fee_cc_persen,
							't' as check_ar, NULL as ifirm_id,NULL as date_doc,NULL as id_doc,NULL as amount_invoiced,'f' as is_draft,NULL as draft_id,NULL as draft_time,
							NULL as draft_amount,NULL as akuan_settle,null as plid,null as is_potong_jasmed,null as id_setor,null as pembulatan_akhir,(SELECT name_real FROM person WHERE pid = b.reff_id) as name_real,'Transaksi kasir' as no_reg
					FROM transaksi_kasir a
							LEFT JOIN gl_transdetail b ON (a.gltid = b.gltid)
					WHERE a.tipe = 'cc' AND date(b.trans_date) BETWEEN '$start' AND '$end'
					GROUP BY a.tkid,a.amount,b.trans_date,a.cc_number,a.cc_id,a.cc_id,b.modify_id,b.modify_time,b.create_id,b.create_time,b.reff_id,
							a.total_paid_cc,a.batch_num,a.auth_num,
							a.amount
				)
				)xx WHERE 1=1 ";
		if($btch!="")
			$sql.= " AND xx.batch_num = '$btch' ";
		if($auth!="")
			$sql.= " AND xx.auth_num = '$auth' ";
		if($cc_type!="")
			#$sql.= " AND company_id = $cc_type ";
			$sql.= " AND xx.assurance_id = $cc_type ";					if($ccnumber!="")
			$sql.= " AND xx.cc_number LIKE '%$ccnumber%'";
		if($is_sett == 't')
			$sql.= " AND (COALESCE(xx.amount,0) - COALESCE(xx.settled_amount,0)) = 0";
		if($is_sett == 'f')
			$sql.= " AND ((COALESCE(xx.amount,0) - COALESCE(xx.settled_amount,0)) > 0 )";

		if($type_cc!='')
			$sql.= " AND xx.cc_status_done='".$type_cc."'";

		$sql.=" ORDER BY xx.batch_num,date(xx.pay_date)";
        }
		else
		{
			$sql = "SELECT NULL";
		}

		//$this->myprint_r($sql);

        $rs = $base->dbQuery($sql);
		if($rs->EOF)
			$tpl->assign('row',"");
		$number=1;
		$disp1="none";
		$disp2="";

		$tcardamount = 0;
		$tamtpaid = 0;
		$tamount = 0;

		while(!$rs->EOF){
				$sisa = $rs->fields['amount']+$rs->fields['fee_cc_rp']-$rs->fields['settled_amount'];
			if($sisa==0 ) {
				$dsb="disabled";
				$cek = 'f';
			} else {
				$dsb="";
				$cek = 't';
			}
			if($disp1!=$disp2)
				$disp2="none";
			else
				$disp2="yes";

            //cek icep
		$noreg = $rs->fields['no_reg'];
            $napas = $rs->fields['name_real'];
			$tpl->assignDynamic('row',array(
				'DISP' 		=> $disp2,
				'NO' 		=> $number,
				'VNOREG'    => $noreg,
                'VNAPAS'    => $napas,
				'PAY_ID' 	=> $rs->fields['bpayid'],
				'ID' 		=> $rs->fields['bpayid'],
				'VCARDNO' 	=> $rs->fields['cc_number'],
				'VCHK_BEDA_BANK' 	=> $rs->fields['chk_beda_bank'],
				'FREPAY_ROW'	=> ($rs->fields['chk_beda_bank']=='t') ? $frepay : 0,
				'VPAYMENT_DATE' => $dp->dbtstamp2stringlong($rs->fields['pay_date']),
				'VBATCH_NO' 	=> ($dolist=='excel' && $rs->fields['batch_num']!='') ? "'".$rs->fields['batch_num'] : $rs->fields['batch_num'],
				'VAUTH_NO' 		=> ($dolist=='excel' && $rs->fields['auth_num']!='') ? "'".$rs->fields['auth_num'] : $rs->fields['auth_num'],
				'VRECEIPT_TYPE' => "OR",
				'VRECEIPT_NO' 	=> $rs->fields['bpayid'],
				'VCARD_AMOUNT' 	=> ($dolist=='excel') ? $rs->fields['amount']+$rs->fields['fee_cc_rp'] : $this->format_money($base,$rs->fields['amount']+$rs->fields['fee_cc_rp']),
				'VAMT_PAID' 	=> ($dolist=='excel') ? $rs->fields['settled_amount'] : $this->format_money($base,$rs->fields['settled_amount']),
				'VAMOUNT' 	=> ($dolist=='excel') ? $sisa : $this->format_money($base,$sisa),
				'VAMOUNT_ADJUST' 	=> $this->format_money($base,$rs->fields['settled_adjust']),
				'DISABLE' 	=> $dsb,
				'CEK' => $cek,
			));
			$tpl->parseConcatDynamic('row');

			$tcardamount += ($rs->fields['amount']+$rs->fields['fee_cc_rp']) ;
			$tamtpaid += $rs->fields['settled_amount'];
			$tamount += $sisa;

			$rs->moveNext();
			$number++;
			$disp2=$disp1;
		}

		if($dolist=='excel')
		{
			$tpl->assign(array(
				'VTCARD_AMOUNT'	=>$tcardamount,
				'VTAMT_PAID'	=>$tamtpaid,
				'VTAMOUNT'		=>$tamount,
			));
		}

		$jml_data=--$number;
		$tpl->assign('jml_data', $jml_data);

		$this->tpl=$tpl;
	}/*}}}*/
	
	function sub_cc_payment_list_29sep2020($base){		/*{{{*/
		
		//$base->db->debug = true;
		#$base->db->beginTrans();
	// if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
        $dolist = $this->get_var('dolist'); // add icep	
		$is_sett = $this->get_var('is_sett');
		
		if($dolist=='excel')
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=CCprocess.'.xls);
			$tpl=$base->_get_tpl('cc_payment_list_excel.html');
			
			$filename = $base->kcfg['basedir']."/images/style.css";
			$fd 			= fopen ($filename, "r");
			$css 			= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
		{
			$tpl = $base->_get_tpl('cc_payment_list.html');
		}
		
		$tpl->defineDynamicBlock('row');
		$dp= new dateparse;
	    	$d = $this->get_var('d',date('d'));
	    	$m = $this->get_var('m',date('m'));
	    	$y = $this->get_var('y',date('Y'));
	    	$h = $this->get_var('h',date('h'));
	    	$mn = $this->get_var('mn',date('i'));
	    	$d2= $this->get_var('d2',date('d'));
	    	$m2= $this->get_var('m2',date('m'));
	    	$y2= $this->get_var('y2',date('Y'));
	    	$h2 = $this->get_var('h2',date('h'));
	    	$mn2 = $this->get_var('mn2',date('i'));

	    	$reference= $this->get_var('reference');
	    	$cc_type= $this->get_var('cc_type');
	    	$cc_type_real= $this->get_var('cc_type_real');
	    	$ac= $this->get_var('ac');
	    	$btch= $this->get_var('btch');
	    	$chsr= $this->get_var('chsr');
	    	$description= $this->get_var('description');
	    	$auth= $this->get_var('auth');
		$ccnumber = $this->get_var('ccnumber');	

		$start=$d."-".$m."-".$y." ".$h.":".$mn.":00";
		$end=$d2."-".$m2."-".$y2." ".$h2.":".$mn2.":00";
		$start2=$y."-".$m."-".$d." ".$h.":".$mn.":00";
		$end2=$y2."-".$m2."-".$d2." ".$h2.":".$mn2.":00";	
		
		// PROSES UPDATE
		if($this->get_var('act')=="edit"){
      		//print_r($this->Q);exit;
      		#$base->db->debug = true;
			$nilai_disc = str_replace(',','.',str_replace(".","",$this->get_var('mydisc')));
			$nilai_total = str_replace(',','.',str_replace(".","",$this->get_var('mytotal')));
      		$tgl = $this->get_var('tgl',date('d-m-Y'));
      		$tgl = $dp->iddate2isodate($tgl);

      $sqla = array();
      $sqla[] = "INSERT INTO gl_trans (glstatus,gttid,trans_date,description,modify_id,create_id) VALUES (4,16,'{$tgl}','Settlement Card',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.")";
      
      $totbank = 0;
			$coaid_bank = $base->dbGetOne("SELECT coaid_bank FROM insurance_firm WHERE ifirm_id=".@intval($cc_type_real));
      $coaid_cc = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE allow_post='t' AND default_account='MY_CC_PAYMENT'");
      $coaid_commission = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE allow_post='t' AND default_account='MY_CC_COMMISSION'");

      $has_updates = false;
			foreach($this->Q as $row => $data_item)
      {
				if(substr($row,0,5)=="value")
        {
					$key = substr($row,5);
					$nilai = str_replace(',','.',str_replace(".","",$data_item));
					$record['settled_amount']=$nilai;
          $totbank += $nilai;
					$record['reference']=$this->Q['reference'];
					$record['date_settled']=$tgl;
					$record['company_id']=$this->Q['cc_type_real'];
					$record['modify_id']=$_SESSION['userdata']->pid;
					$record['modify_time']=date('Y-m-d H:i:s');
         	$record['settled_adjust'] = ($nilai/$nilai_total) * $nilai_disc;
					
					$record['coaid_settled'] = $coaid_bank;
					$sql = "SELECT * FROM bill_patient_payment WHERE COALESCE(settled_amount,0)<>COALESCE(amount,0) AND bpayid=".$key;
					$rs_rec = $base->dbQuery($sql);
          if ($rs_rec->EOF)
          {
            continue;
          }
          $has_updates = true;

					$sqlu = $base->db->getUpdateSql($rs_rec,$record);					
          			//die('TEST: '.$sqlu);
          $sqla[] = $sqlu;
					//$excute = $base->dbQuery($sqlu);

          if ($nilai < 0)
          {
            $credit = 0;$debit = abs($nilai);
          }
          else
          {
            $credit = $nilai;$debit = 0;
          }
          //insert detail
          $sqla[] = "INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,create_id,modify_id,reff_id,trans_date) VALUES (CURRVAL('gl_trans_gltid_seq'),$coaid_cc,$debit,$credit,'Settlement Card #{$rs_rec->fields['cc_number']} , batch #{$rs_rec->fields['batch_num']}',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",{$rs_rec->fields['bpayid']},'$tgl')";
          
				}
			}

      //bila ada commision
      if ($nilai_disc > 0)
      {
        $sqla[] = "INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,create_id,modify_id,trans_date)
              VALUES (CURRVAL('gl_trans_gltid_seq'),$coaid_commission,$nilai_disc,0,'Settlement Card',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",'$tgl')";
      }

      //debet bank
      $bank_amount = intval($totbank - $nilai_disc);
      $sqla[] = "INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,create_id,modify_id,trans_date)
              VALUES (CURRVAL('gl_trans_gltid_seq'),$coaid_bank,$bank_amount,0,'Settlement Card',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",'$tgl')";

      $sqla[] = "UPDATE gl_trans SET is_posted='t' WHERE gltid=CURRVAL('gl_trans_gltid_seq')";

     // print_r($sqla);exit;

      if ($has_updates)
      {
        $ret = $base->array_trans_execute($sqla);
		$dolist = 'yes';
        if ($ret != '') //error
        {
          echo "<h1>ERROR</h1> <b>$ret</b>";
        }
      }
		}
		
		//$base->db->debug = true;
		
		$sql = "SELECT a.ifirm_name, a.ifirm_id FROM insurance_firm a, firm_type b
				WHERE a.ftid=b.ftid AND b.is_cc=TRUE";
		$rs_cc = $base->dbquery($sql);
		$cc_type2 = $rs_cc->getMenu2('cc_type',$this->get_var('cc_type'),true,false,0,'class="textbox"');
    	$rs_cc->moveFirst();
		$cc_type2_real = $rs_cc->getMenu2('cc_type_real',$this->get_var('cc_type'),true,false,0,'class="textbox" id="cc_type_real"');
		
		$frepay = ($cc_type2 != "" && $cc_type > 0) ? $base->db->getOne("SELECT frepay_value FROM insurance_firm WHERE ifirm_id=$cc_type") : 0;		
		
		$sql = "SELECT coacode ||' '||coaname AS account, coaid
			from gl_coa WHERE default_account='B_ASSET_ACCT'
		";
		$rs_ac = $base->dbquery($sql);
		$ac2 = $rs_ac->getMenu2('ac',$this->get_var('ac'),false,false,0,'class="textbox"');
		
		$sql = "SELECT batch_num FROM bill_patient_payment 
			WHERE date(pay_date) BETWEEN '$start2' AND '$end2'
			GROUP by batch_num
		";
		$rs_btch = $base->dbquery($sql);
		$btch2 = $rs_btch->getMenu2('btch',$this->get_var('btch'),true,false,0,'class="textbox"');
		
		$sql = "SELECT a.name_real FROM person a, bill_patient_payment b 
			WHERE a.pid=b.create_id AND date(b.pay_date) BETWEEN '$start2' AND '$end2'
			GROUP by a.name_real";
		$rs_chsr = $base->dbquery($sql);
		$chsr2 = $rs_chsr->getMenu2('chsr',$this->get_var('chsr'),true,false,0,'class="textbox"');

		$type_cc = $this->get_var('type_cc');
		$sql_type = "SELECT 'Credit' AS type, '1' AS id UNION
			     SELECT 'Debet' AS type, '2' AS id UNION
			     SELECT 'Multipayment' AS type, '3' AS id 
			     ORDER BY id";
		$rs_type = $base->dbquery($sql_type);
		$cbtype = $rs_type->getMenu2('type_cc', $type_cc, true, false, 0, 'class="textbox"');
		
		$dp = new dateparse;
        
		$tpl->assign(array(
			'TGL' 		=> date('d-m-Y'),
			'TGL1' 		=> $dp->isodate2string($start),
			'TGL2' 		=> $dp->isodate2string($end),	      		
			'D'      	=> $d,
			'M'      	=> $m,
			'Y'      	=> $y,
			'D2'     	=> $d2,
			'M2'     	=> $m2,
			'Y2'     	=> $y2,
			'DESCRIPTION'  	=> $description,
			'REFERENCE'  	=> $reference,
			'CC_TYPE'   	=> $cc_type,
			'CC_TYPE_REAL'	=> $cc_type_real,
			'AC' 		=> $ac,
			'BATCH' 	=> $btch,
			'BTCH' 		=> $btch,
			'AUTH' 		=> $auth,
			'CASHIER' 	=> $chsr,
			'VTYPE_CC' 	=> $cbtype,
		));
      		
		$tpl->Assign(array(
			'VDESCRIPTION'  => $description,
			'VREFERENCE'  	=> $reference,
			'VCC_TYPE'   	=> $cc_type2,
			'VCC_TYPE_REAL'   	=> $cc_type2_real,
			'VBANK_ACCOUNT' => $ac2,
			'VBATCH' 	=> $btch2,
			'VCASHIER' 	=> $chsr2,
			'DAYS'   	=> $dp->get_combo_option_date($d),
			'MONTHS' 	=> $dp->get_combo_option_month_long($m),
			'YEARS'  	=> $dp->get_combo_option_year($y,date('Y')-5,date('Y')+1),
			'HOURS'		=> $dp->get_combo_option_hour($h),
			'MINUTE'	=> $dp->get_combo_option_minute($mn),
			'DAYS2'  	=> $dp->get_combo_option_date($d2),
			'MONTHS2'	=> $dp->get_combo_option_month_long($m2),
			'YEARS2' 	=> $dp->get_combo_option_year($y2,date('Y')-5,date('Y')+1),
			'HOURS2'	=> $dp->get_combo_option_hour($h2),
			'MINUTE2'	=> $dp->get_combo_option_minute($mn2),
						
			'FREPAY'	=> $frepay,
		));
			
    		$tpl->assign(array(
    			'CC_REFERENCE'=>$base->getLang('Proses Kartu Kredit'),
			'Perioda_Tanggal'=>$base->getLang('Periode'),
			'Sampai'=>$base->getLang('s/d'),
			'Proses'=>$base->getLang('Proses'),
			'Lihat'=>$base->getLang('Lihat'),			
			'Batch_No'=>$base->getLang('Batch No.'),
			'Auth_No'=>$base->getLang('Auth No.'),
			'CC_Type'=>$base->getLang('Tipe Kartu Kredit'),
			'CC_Number'=>$base->getLang('Nomor Kartu Kredit'),
			'CC_Settled'=>$base->getLang('Status Pembayaran'),
			'CC_Type_REAL'=>'Settled ' . $base->getLang('Tipe Kartu Kredit'),
			'CHKIN'				=> ($is_sett == 't') ? 'checked' : '',
			'CHKOUT'				=> ($is_sett == 'f') ? 'checked' : '',
			'CHKALL'				=> ($is_sett == '') ? 'checked' : '',
			'Reference'=>$base->getLang('Referensi'),
			'Bank_Account'=>$base->getLang('Bank Akun'),			
			'Description'=>$base->getLang('Keterangan'),
			'Paid'=>$base->getLang('Bayar'),
			'Card_No.'=>$base->getLang('No. Kartu'),
			'Payment_Date'=>$base->getLang('Tanggal Pembayaran'),
			'Receipt_Type'=>$base->getLang('Tipe Kwitansi'),
			'Receipt_No'=>$base->getLang('No. Kwitansi'),
			'Card_Amount'=>$base->getLang('Jumlah Kartu'),
			'Amt_Paid'=>$base->getLang('Jumlah Pembayaran'),
			'Outstanding Amount'=>$base->getLang('Sisa Jumlah Piutang'),
			'CC_PAYMENT_LIST'=>$base->getLang('Daftar Pembayaran Kartu Kredit'),			
			'SID'=>MYSID,
		));
		
		
		// pay_type=2 ===>> untuk pembayaran pake credit card
        if ($dolist=='yes' || $dolist=='excel'){
		/*$sql = "SELECT * FROM bill_patient_payment 
			WHERE (pay_type=2 OR pay_type=8 OR pay_type=9) AND date(pay_date) BETWEEN '$start' AND '$end'
		";		
		if($btch!="")
			$sql.= " AND batch_num = '$btch' ";
		if($auth!="")
			$sql.= " AND auth_num = '$auth' ";
		if($cc_type!="")
			#$sql.= " AND company_id = $cc_type ";
			$sql.= " AND assurance_id = $cc_type ";					if($ccnumber!="")
			$sql.= " AND cc_number LIKE '%$ccnumber%'";			
		*/
		/*if($reference!="")
			$sql.= " AND reference = $reference ";
		if($ac!="")
			$sql.= " AND coaid_settled = $ac ";
		if($chsr!="")
			$sql.= " AND create_id = $chsr ";*/				
			
		//$sql.="ORDER BY batch_num,date(pay_date)";
		$sql = "SELECT a.*, (CASE WHEN a.bpid is NULL THEN   
                               f.name_real 
                             ELSE 
                               (CASE WHEN c.pid=0 THEN c.nama_bebas ELSE d.name_real END)
                             END) as name_real, 
                             (CASE WHEN a.bpid is NULL THEN 
                                'Uang Muka'
                              ELSE
                                c.no_reg
                              END) as no_reg
                FROM bill_patient_payment a 
                LEFT JOIN bill_patient b ON a.bpid = b.bpid 
                LEFT JOIN regpatient c ON b.regpid = c.regpid
                LEFT JOIN person d ON d.pid = c.pid
                
                LEFT JOIN bill_patient_deposit e ON a.gmtid = e.bpdid
                LEFT JOIN person f ON e.pid = f.pid
                
			    WHERE (a.pay_type=2 OR a.pay_type=8 OR a.pay_type=9) 
                  AND date(a.pay_date) BETWEEN '$start' AND '$end' ";
		if($btch!="")
			$sql.= " AND a.batch_num = '$btch' ";
		if($auth!="")
			$sql.= " AND a.auth_num = '$auth' ";
		if($cc_type!="")
			#$sql.= " AND company_id = $cc_type ";
			$sql.= " AND a.assurance_id = $cc_type ";					if($ccnumber!="")
			$sql.= " AND a.cc_number LIKE '%$ccnumber%'";
		if($is_sett == 't')
			$sql.= " AND (COALESCE(a.amount,0) - COALESCE(a.settled_amount)) = 0";
		if($is_sett == 'f')
			$sql.= " AND ((COALESCE(a.amount,0) - COALESCE(a.settled_amount)) > 0 )";

		if($type_cc!='')
			$sql.= " AND a.cc_status_done='".$type_cc."'";
			
		#$sql.="ORDER BY a.batch_num,date(a.pay_date)";
		$sql.="ORDER BY a.pay_date";
        }
		else
		{
			$sql = "SELECT NULL";
		}
		#echo "<pre>$sql</pre>";
        
        $rs = $base->dbQuery($sql);			
		if($rs->EOF)
			$tpl->assign('row',"");
		$number=1;
		$disp1="none";
		$disp2="";
		
		$tcardamount = 0;
		$tamtpaid = 0;
		$tamount = 0;
		
		while(!$rs->EOF){
				$sisa = $rs->fields['amount']+$rs->fields['fee_cc_rp']-$rs->fields['settled_amount'];
			if($sisa==0 ) {
				$dsb="disabled";
				$cek = 'f';
			} else {
				$dsb="";			
				$cek = 't';
			}
			if($disp1!=$disp2)
				$disp2="none";
			else
				$disp2="yes";
							
            //cek icep
		$noreg = $rs->fields['no_reg'];
            $napas = $rs->fields['name_real'];
			$tpl->assignDynamic('row',array(
				'DISP' 		=> $disp2,
				'NO' 		=> $number,
				'VNOREG'    => $noreg,
                'VNAPAS'    => $napas,
				'PAY_ID' 	=> $rs->fields['bpayid'],
				'ID' 		=> $rs->fields['bpayid'],
				'VCARDNO' 	=> $rs->fields['cc_number'],
				'VPAYMENT_DATE' => $dp->dbtstamp2stringlong($rs->fields['pay_date']),
				'VBATCH_NO' 	=> ($dolist=='excel' && $rs->fields['batch_num']!='') ? "'".$rs->fields['batch_num'] : $rs->fields['batch_num'],
				'VAUTH_NO' 		=> ($dolist=='excel' && $rs->fields['auth_num']!='') ? "'".$rs->fields['auth_num'] : $rs->fields['auth_num'],
				'VRECEIPT_TYPE' => "OR", 
				'VRECEIPT_NO' 	=> $rs->fields['bpayid'],
				'VCARD_AMOUNT' 	=> ($dolist=='excel') ? $rs->fields['amount']+$rs->fields['fee_cc_rp'] : $this->format_money($base,$rs->fields['amount']+$rs->fields['fee_cc_rp']),
				'VAMT_PAID' 	=> ($dolist=='excel') ? $rs->fields['settled_amount'] : $this->format_money($base,$rs->fields['settled_amount']),
				'VAMOUNT' 	=> ($dolist=='excel') ? $sisa : $this->format_money($base,$sisa),
				'VAMOUNT_ADJUST' 	=> $this->format_money($base,$rs->fields['settled_adjust']),
				'DISABLE' 	=> $dsb,
				'CEK' => $cek,
			));
			$tpl->parseConcatDynamic('row');
			
			$tcardamount += ($rs->fields['amount']+$rs->fields['fee_cc_rp']) ;
			$tamtpaid += $rs->fields['settled_amount'];
			$tamount += $sisa;
			
			$rs->moveNext();
			$number++;
			$disp2=$disp1;
		}			

		if($dolist=='excel')
		{
			$tpl->assign(array(
				'VTCARD_AMOUNT'	=>$tcardamount,
				'VTAMT_PAID'	=>$tamtpaid,
				'VTAMOUNT'		=>$tamount,
			));
		}
		
		$jml_data=--$number;
		$tpl->assign('jml_data', $jml_data);
		
		$this->tpl=$tpl; 
	}/*}}}*/

	function sub_piutang_pegawai_payment_list($base){		/*{{{*/
		//print_r($this->P);
		// if($this->S['userdata']->pid=='1')$base->db->debug = true;
		//$base->db->debug = true;
		#$base->db->beginTrans();
		$exc = $this->get_var('exc');
		if ($exc == 't')
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=penyelesaian_piutang_pegawai.xls');

			$tpl = $base->_get_tpl('piutang_pegawai_payment_list_xls.html');

			$filename 	= $base->kcfg['basedir']."assets/styles/reset.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);

			$filename 	= $base->kcfg['basedir']."assets/styles/default.css";
			$fd 		= fopen ($filename, "r");
			$css 		.= fread ($fd, filesize ($filename));
			fclose ($fd);

			$newtpl     = $base->_get_tpl('one_var.html');
			$newtpl->assign('ONE', '<html><head><style>'.$css.'</style></head><body>');
			$newtpl->parseConcat();

			$this->no_format_money = true;
			$tpl->defineDynamicBlock('row');
		}
		else{
			$tpl = $base->_get_tpl('piutang_pegawai_payment_list.html');
			$tpl->defineDynamicBlock('row');
		}
		//$tpl = $base->_get_tpl('piutang_pegawai_payment_list.html');
		//$tpl->defineDynamicBlock('row');
		$dp= new dateparse;
	    	$d = $this->get_var('d',date('d'));
	    	$m = $this->get_var('m',date('m'));
	    	$y = $this->get_var('y',date('Y'));
	    	$h = $this->get_var('h',date('h'));
	    	$mn = $this->get_var('mn',date('i'));
	    	$d2= $this->get_var('d2',date('d'));
	    	$m2= $this->get_var('m2',date('m'));
	    	$y2= $this->get_var('y2',date('Y'));
	    	$h2 = $this->get_var('h2',date('h'));
	    	$mn2 = $this->get_var('mn2',date('i'));
			$doctor = $this->get_var('doctor');
			$coaid_transfer_dr = $this->get_var('coaid_transfer_dr');
			$is_telah_potong_jasa_medis = $this->get_var('is_telah_potong_jasa_medis','f');
			$id_akui = $this->get_var('id_akui');
			$stat_pay = $this->get_var('stat_pay');

	    	$reference= $this->get_var('reference');
	    	$cc_type= $this->get_var('cc_type');
				$coa_beban= $this->get_var('coa_beban');
				//die($coa_beban."yahya");

	    	$ac= $this->get_var('ac');
	    	$btch= $this->get_var('btch');
	    	$chsr= $this->get_var('chsr');
	    	$description= $this->get_var('description');
	    	$auth= $this->get_var('auth');
		$ccnumber = $this->get_var('ccnumber');

		$start=$d."-".$m."-".$y." ".$h.":".$mn.":00";
		$end=$d2."-".$m2."-".$y2." ".$h2.":".$mn2.":00";
		$start2=$y."-".$m."-".$d." ".$h.":".$mn.":00";
		$end2=$y2."-".$m2."-".$d2." ".$h2.":".$mn2.":00";
		//print_r($this->Q);

		// PROSES UPDATE
		if($this->get_var('act')=="edit"){
//			if($this->S['userdata']->pid=='1')$base->db->debug = true;
      //print_r($this->Q);exit;
			$nilai_disc = str_replace(',','.',str_replace(".","",$this->get_var('mydisc')));
			$nilai_total = str_replace(',','.',str_replace(".","",$this->get_var('mytotal')));
      		$tgl = $this->get_var('tgl',date('d-m-Y'));
      		$tgl = $dp->iddate2isodate($tgl);



      $sqla = array();

      //Jika telah dipotong dari menu payment ap doctor, penjurnalan diabaikan
      if($is_telah_potong_jasa_medis=='f')
      $sqla[] = "INSERT INTO gl_trans (glstatus,gttid,trans_date,description,modify_id,create_id) VALUES (4,61,'{$tgl}','Settlement Piutang Pegawai',".$this->S['userdata']->pid.",".$this->S['userdata']->pid.")";


      $totbank = 0;
//			echo $coa_beban; die();
			$coaid_beban = @intval($coa_beban);
			//die();


      $has_updates = false;
			foreach($this->Q as $row => $data_item)
      {
				if(substr($row,0,5)=="value")
        {
					$key = substr($row,5);
					$nilai = str_replace(',','.',str_replace(".","",$data_item));
          $totbank += $nilai;

          			//echo $nilai;
					# start kondisi block ketika coa piutang pegawai menggunakan fitur ceklis potongan jasa medis dokter - isal (9 juni 2020)
          			$cek_piutang_pegawai  = $base->dbGetone("SELECT count(bpayid) from bill_patient_payment where bpayid = ".$key." and coaid = 5704");
          			if($cek_piutang_pegawai > 0 && $is_telah_potong_jasa_medis=='yes'){
          				$base->db->rollBacktrans();
          				die("<script>alert('Potongan Jasa Medis Dokter hanya diperuntukan untuk COA Piutang Usaha Dokter.');window.location.replace('index.php?mod=cc_process&cmd=piutang_pegawai_payment_list&d=".$d."&m=".$m."&y=".$y."&h=".$h."&mn=".$mn."&d2=".$d2."&m2=".$m2."&y2=".$y2."&h2=".$h2."&mn2=".$mn2."&doctor=".$doctor."&coaid_transfer_dr=".$coaid_transfer_dr."&id_akui=".$id_akui."&stat_pay=".$stat_pay."');</script>");
          			}
          			# end kondisi block ketika coa piutang pegawai menggunakan fitur ceklis potongan jasa medis dokter - isal (9 juni 2020)

					$record['reference']=$this->Q['reference'];
					$record['date_settled']=$tgl;
					//$record['company_id']=$this->Q['cc_type_real'];
					$record['modify_id']=$this->S['userdata']->pid;
					$record['modify_time']=date('Y-m-d H:i:s');
         	$record['settled_adjust'] = ($nilai/$nilai_total) * $nilai_disc;
					$settled_adjust = ($nilai/$nilai_total) * $nilai_disc; # isal

					$record['coaid_settled'] = $coaid_beban;
					$sql = "SELECT * FROM bill_patient_payment WHERE COALESCE(settled_amount,0)<>COALESCE(amount,0) AND bpayid=".$key;
					$rs_rec = $base->dbQuery($sql);

          if ($rs_rec->EOF)
          {
            continue;
          }
          $has_updates = true;

					$record['settled_amount']=$rs_rec->fields['settled_amount'] + $nilai;

          if($is_telah_potong_jasa_medis=='yes')
						$record['is_potong_jasmed']=$is_telah_potong_jasa_medis; //REY

			//die ('berhenti');
					# start insert ke tabel laporan_piutang_dokter untuk kebutuhan laporan piutang dokter - isal (8 april 2020)
		          if($is_telah_potong_jasa_medis=='yes' && $nilai > 0){
				$rs_piutang = $base->dbQuery("SELECT amount,settled_amount FROM laporan_piutang_dokter WHERE is_cancel IS NOT TRUE AND settled_amount > 0 AND bpayid=".$rs_rec->fields['bpayid']." ORDER BY lspdid DESC LIMIT 1");
				if($rs_piutang->fields['amount'] !=''){
					$amount_settled = $rs_piutang->fields['amount'] - $rs_piutang->fields['settled_amount'];
				}
				else{
					$amount_settled = $rs_rec->fields['amount'];
				}
		          	$sqla[] = "INSERT INTO laporan_piutang_dokter (bpayid,date_settled,amount,settled_amount,settled_adjust,coaid_settled,create_id,create_time,keterangan) VALUES (".$rs_rec->fields['bpayid'].",'{$tgl}',".$amount_settled.",".$nilai.",".$settled_adjust.",".$coaid_beban.",".$this->S['userdata']->pid.",'now()','".$description."')";
		          }
		          # end insert ke tabel laporan_piutang_dokter untuk kebutuhan laporan piutang dokter - isal (8 april 2020)

					$sqlu = $base->db->getUpdateSql($rs_rec,$record);
          			//die('TEST: '.$sqlu);
          $sqla[] = $sqlu;
					//$excute = $base->dbQuery($sqlu);

          //Jika telah dipotong dari menu payment ap doctor, penjurnalan diabaikan
          if($is_telah_potong_jasa_medis=='yes') continue;

          if ($nilai < 0)
          {
            $credit = 0;$debit = abs($nilai);
          }
          else
          {
            $credit = $nilai;$debit = 0;
          }
          //insert detail

          	$coaid_piutang_pegawai[$key] = $this->get_var('coaid_tanggungan'.$key);//asalnya 4323 -> KAS BON PEGAWAI
          $sqla[] = "INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,create_id,modify_id,reff_id,trans_date) VALUES (CURRVAL('gl_trans_gltid_seq'),{$coaid_piutang_pegawai[$key]},$debit,$credit,'Settlement Piutang Pegawai #".$this->get_var('noreg'.$key)."',".$this->S['userdata']->pid.",".$this->S['userdata']->pid.",{$rs_rec->fields['bpayid']},'$tgl')";

				}
			}


      //debet piutang
      //Jika telah dipotong dari menu payment ap doctor, penjurnalan diabaikan
      	// echo $is_telah_potong_jasa_medis;
      if($is_telah_potong_jasa_medis=='f')
      {
        $bank_amount = intval($totbank - $nilai_disc);
		$sqla[] = "INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,create_id,modify_id,trans_date,other_text,other_code)
          VALUES (CURRVAL('gl_trans_gltid_seq'),$coaid_beban,$bank_amount,0,'Settlement Piutang Pegawai #',".$this->S['userdata']->pid.",".$this->S['userdata']->pid.",'$tgl','".$description."','".$doctor."')";


		$sqla[] = "UPDATE gl_trans SET is_posted='t' WHERE gltid=CURRVAL('gl_trans_gltid_seq')";
      }

      // myprint_r($sqla);exit;

      if ($has_updates)
      {
        $ret = $base->array_trans_execute($sqla, $base->db->debug);
        if ($ret != '') //error
        {
          echo "<h1>ERROR</h1> <b>$ret</b>";
        }
      }
		}
		//$base->db->debug = true;
		 /*$sql = "SELECT a.coacode||' - '||a.coaname, a.coaid FROM gl_coa a
			WHERE a.coaid IN (4889,4608,4602,4622)"; */
		$sql_old = "SELECT (a.coacode||' - '||a.coaname) as name, a.coaid as id FROM gl_coa a
				WHERE a.is_ar_emp = 't' OR a.coacode = '111100' OR a.coaname LIKE 'BANK%'
				UNION ALL
				SELECT (b.coacode||' - '||b.coaname) as name, b.coaid as id FROM gl_coa b WHERE b.coacode='559205'
			ORDER BY name";
		 $sql = "SELECT a.coacode||' - '||a.coaname, a.coaid FROM gl_coa a
                        WHERE a.is_ar_emp = 't'
                        ORDER BY a.coacode";
		$rs_coa_beban = $base->dbquery($sql);
		$coa_beban2 = $rs_coa_beban->getMenu2('coa_beban',$this->get_var('coa_beban'),true,false,0,'class="textbox" id="coa_beban"');

		$sql = "SELECT coacode ||' '||coaname AS account, coaid
			from gl_coa WHERE default_account='B_ASSET_ACCT'
		";
		$rs_ac = $base->dbquery($sql);
		$ac2 = $rs_ac->getMenu2('ac',$this->get_var('ac'),false,false,0,'class="textbox"');

		$sql = "SELECT batch_num FROM bill_patient_payment
			WHERE date(pay_date) BETWEEN '$start2' AND '$end2'
			GROUP by batch_num
		";
		$rs_btch = $base->dbquery($sql);
		$btch2 = $rs_btch->getMenu2('btch',$this->get_var('btch'),true,false,0,'class="textbox"');

		$sql = "SELECT a.name_real FROM person a, bill_patient_payment b
			WHERE a.pid=b.create_id AND date(b.pay_date) BETWEEN '$start2' AND '$end2'
			GROUP by a.name_real";
		$rs_chsr = $base->dbquery($sql);
		$chsr2 = $rs_chsr->getMenu2('chsr',$this->get_var('chsr'),true,false,0,'class="textbox"');

		$doctor_id = $this->get_var('doctor');
		// if($coaid_transfer_dr == '5464'){
		// 	$sqldoktor = "SELECT DISTINCT name_real,pid from person where is_emp is true AND is_doctor is true GROUP BY name_real,pid ORDER BY name_real ";
		// }
		// else{
		// 	$sqldoktor = "SELECT DISTINCT name_real,pid from person where is_nurse is true OR is_emp is true OR is_doctor is true GROUP BY name_real,pid ORDER BY name_real ";
		// }
		$sqldoktor = "SELECT DISTINCT name_real,pid from person where is_nurse is true OR is_emp is true OR is_doctor is true GROUP BY name_real,pid ORDER BY name_real ";
		$rs_doctor = $base->dbquery($sqldoktor);
		$doktorlist = $rs_doctor->getMenu2('doctor',$doctor_id,true,false,0,'id="doctor" class="textbox"');

		$stat_pay = $this->get_var('stat_pay');
		$sqlsp = "SELECT 'Lunas' AS name, 1 AS id UNION
				SELECT 'Belum Lunas' AS name, 2 AS id
				ORDER BY id";
		$rssp = $base->dbQuery($sqlsp);
		$cmb_statpay = $rssp->getMenu2('stat_pay', $stat_pay, true, false, 0, 'class="textbox" id="stat_pay"');


		# S : COMBO FILTER PENGAKUAN

		$sql_combo = "SELECT 'Belum Proses Invoice',0 UNION ALL
					  SELECT 'Sudah Proses Invoice',1";
		$rs_combo = $base->dbQuery($sql_combo);
		$combo_pengkuan = $rs_combo->getMenu2('id_akui',$this->get_var('id_akui',0),false,false,0,"class='textboxt'");

		# E : COMBO FILTER PENGAKUAN

		$dp = new dateparse;

		//NEW
		$coacode_piutang_pegawai = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_name='coa_piutang_pegawai'");
		$coacode_piutang_pegawai = str_replace(',',"','",$coacode_piutang_pegawai);

		$coacode_piutang_dokter = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_name='coa_piutang_dokter'");
		$coacode_piutang_dokter = str_replace(',',"','",$coacode_piutang_dokter);


		$coacode_piutang_b30 = $base->dbGetOne("SELECT setup_value FROM global_setup WHERE setup_name='coa_piutang_klinik'");
		$coacode_piutang_b30 = str_replace(',',"','",$coacode_piutang_b30);

	    $sq_transfer_dr = "SELECT a.coacode || ' - ' || a.coaname, a.coaid FROM gl_coa a WHERE coacode IN ('".$coacode_piutang_pegawai."','".$coacode_piutang_dokter."','".$coacode_piutang_b30."') ";

	    $rb_transfer_dr = $base->dbQuery($sq_transfer_dr);
//	    $bank_transfer_dr = $rb_transfer_dr->getMenu2('coaid_transfer_dr', $coaid_transfer_dr, true, false,0, 'class="textbox" id="coaid_transfer_dr" onChange="window.location.replace(\'?mod=cc_process&cmd=piutang_pegawai_payment_list&d='.$d.'&m='.$m.'&y='.$y.'&h='.$h.'&mn='.$mn.'&d2='.$d2.'&m2='.$m2.'&y2='.$y2.'&h2='.$h2.'&mn2='.$mn2.'&stat_pay='.$stat_pay.'&id_akui='.$this->get_var('id_akui').'&coaid_transfer_dr=\'+this.value);"');
	     $bank_transfer_dr = $rb_transfer_dr->getMenu2('coaid_transfer_dr', $coaid_transfer_dr, true, false,0, 'class="textbox" id="coaid_transfer_dr"');
		//NEW


		$tpl->assign(array(
				'BANK_TRANSFER_DR' => $bank_transfer_dr,
				'COMBO_PENGAKUAN'=> $combo_pengkuan,
				'VID_AKUI'	=>$this->get_var('id_akui',0),
	      		'TGL' 		=> date('d-m-Y'),
	      		'TGL1' 		=> $dp->isodate2string($start),
	      		'TGL2' 		=> $dp->isodate2string($end),
			'D'      	=> $d,
	      		'M'      	=> $m,
	      		'Y'      	=> $y,
	      		'D2'     	=> $d2,
	      		'M2'     	=> $m2,
	      		'Y2'     	=> $y2,
	      		'DESCRIPTION'  	=> $description,
			'REFERENCE'  	=> $reference,
      			'CC_TYPE'   	=> $cc_type,
      			'COA_BEBAN'   	=> $coa_beban,
      			'AC' 		=> $ac,
      			'BATCH' 	=> $btch,
      			'BTCH' 		=> $btch,
      			'AUTH' 		=> $auth,
      			'CASHIER' 	=> $chsr,
				'doctor' 	=> $doctor,
				'DOCTORLIST' 	=> $doktorlist,
				'CBSTAT_PAY' 	=> $cmb_statpay,
				'KARYAWAN_ID' 	=> $doctor_id,
				'VTGL1' 		=> $start,
				'VTGL2' 		=> $end,
      		));

		$tpl->Assign(array(
			'VDESCRIPTION'  => $description,
			'VREFERENCE'  	=> '-',//$reference,
      			'VCC_TYPE'   	=> $cc_type2,
      			'VCC_TYPE_REAL'   	=> $coa_beban2,
      			'VBANK_ACCOUNT' => $ac2,
      			'VBATCH' 	=> $btch2,
      			'VCASHIER' 	=> $chsr2,
	      		'DAYS'   	=> $dp->get_combo_option_date(1),
	      		'MONTHS' 	=> $dp->get_combo_option_month_long($m),
	      		'YEARS'  	=> $dp->get_combo_option_year($y,date('Y')-5,date('Y')+1),
	      		'HOURS'		=> $dp->get_combo_option_hour(00),
	      		'MINUTE'	=> $dp->get_combo_option_minute(00),
	      		'DAYS2'  	=> $dp->get_combo_option_date($d2),
	      		'MONTHS2'	=> $dp->get_combo_option_month_long($m2),
	      		'YEARS2' 	=> $dp->get_combo_option_year($y2,date('Y')-5,date('Y')+1),
	     		'HOURS2'	=> $dp->get_combo_option_hour(23),
	      		'MINUTE2'	=> $dp->get_combo_option_minute(59),

    		));

		if ($doctor!='')
			$addSql .=  " and b.pid = '$doctor'";

		if ($stat_pay == 1)
			$addSql .=  " AND COALESCE(COALESCE(a.amount, 0) - COALESCE(a.settled_amount, 0), 0) = 0";
		elseif ($stat_pay == 2)
			$addSql .=  " AND COALESCE(COALESCE(a.amount, 0) - COALESCE(a.settled_amount, 0), 0) <> 0";


		if($this->get_var('id_akui',0) == 0)
		{
			$addSql .= " AND (coalesce(a.akuan_settle,0) = ".$this->get_var('id_akui',0)." and settled_amount = 0)";
		}
		else
		{
			$addSql .= " AND (coalesce(a.akuan_settle,0) = ".$this->get_var('id_akui',0)." or settled_amount > 0) ";
		}

		if ($coaid_transfer_dr) $addSql .= " AND a.coaid = ".$coaid_transfer_dr;

		// pay_type=2 ===>> untuk pembayaran pake credit card
		$sql_old = "SELECT a.*, split_part(replace(description, ' Penjamin.', ''), ' ', 1)::text as pegawai_id FROM bill_patient_payment a ,person b
				WHERE a.pay_type=10 AND date(a.pay_date) BETWEEN '$start' AND '$end'  AND split_part(replace(description, ' Penjamin.', ''), ' ', 1)::integer = b.pid

				{$addSql}

		";
		$sql = "SELECT a.*, split_part(replace(description, ' Penjamin.', ''), ' ', 1)::text as pegawai_id,c.coaname, SUM(d.nominal) as nominal
				,(CASE WHEN f.pid = 0 THEN f.nama_bebas ELSE g.name_real END) as nama_pasien,f.kode_reg,f.no_reg
				FROM bill_patient_payment a
				INNER JOIN person b ON split_part(replace(description, ' Penjamin.', ''), ' ', 1)::integer = b.pid
				INNER JOIN gl_coa c ON a.coaid = c.coaid
				LEFT JOIN piutang_dokter_list d ON a.bpayid = d.bpayid
				INNER JOIN bill_patient e ON (a.bpid = e.bpid)
				INNER JOIN regpatient f ON (e.regpid = f.regpid)
				INNER JOIN person g ON (f.pid = g.pid)
				WHERE a.pay_type=10 AND date(a.pay_date) BETWEEN '$start' AND '$end'

				{$addSql}
				group by a.bpayid,c.coaname,(CASE WHEN f.pid = 0 THEN f.nama_bebas ELSE g.name_real END),f.kode_reg,f.no_reg 
		";
/*		if($btch!="")
			$sql.= " AND batch_num = '$btch' ";
		if($auth!="")
			$sql.= " AND auth_num = '$auth' ";
		if($cc_type!="")
			#$sql.= " AND company_id = $cc_type ";
			$sql.= " AND assurance_id = $cc_type ";					if($ccnumber!="")
			$sql.= " AND cc_number LIKE '%$ccnumber%'";
*/		/*if($reference!="")
			$sql.= " AND reference = $reference ";
		if($ac!="")
			$sql.= " AND coaid_settled = $ac ";
		if($chsr!="")
			$sql.= " AND create_id = $chsr ";*/

		$sql.="ORDER BY date(pay_date)";
		#echo $sql;


		$rs = $base->dbQuery($sql);



		#  S: SHOW CANCEL DAN SIMPAN PENGAKUAN
		$tpl->assign(array(
			'vdisp1'			=> ($this->get_var('id_akui',0) == 1 && $rs->recordCount() > 0) ? '' : 'none',
			'vdisp2'			=> ($this->get_var('id_akui',0) == 0 && $rs->recordCount() > 0) ? '' : 'none',
			));
		#  E: SHOW CANCEL DAN SIMPAN PENGAKUAN


		if($rs->EOF)
			$tpl->assign('row',"");
		$number=1;
		$disp1="none";
		$disp2="";
		while(!$rs->EOF){
			$sisa = $rs->fields['amount']-$rs->fields['settled_amount'];
			if($sisa==0) $dsb="disabled";
			else $dsb="";
			if($disp1!=$disp2)
				$disp2="none";
			else
				$disp2="yes";



			$sql = "SELECT name_real FROM person WHERE pid='".$rs->fields['pegawai_id']."'";
			$name_real = $base->dbGetOne($sql);


			# AMBIL COAID YANG DIPAKE PAYMENT DITANGGU DOKTER / KARYAWAN

			$coaid_tanggungan = $rs->fields['coaid'];

			$noreg = $base->dbGetOne("SELECT no_reg FROM regpatient WHERE regpid = (SELECT regpid  FROM bill_patient WHERE bpid = ".$rs->fields['bpid'].")");
			$regpid = $base->dbGetOne("SELECT regpid  FROM bill_patient WHERE bpid = ".$rs->fields['bpid']);
			$pid = $base->dbGetOne("SELECT pid FROM regpatient WHERE regpid = (SELECT regpid  FROM bill_patient WHERE bpid = ".$rs->fields['bpid'].")");

			$dp = new dateparse;
			if($rs->fields['amount'] <> $rs->fields['settled_amount'] && $rs->fields['settled_amount'] > 0){
				$card_amount = $rs->fields['amount'] - $rs->fields['settled_amount'];
			}
			else{
				$card_amount = $rs->fields['amount'];
			}

			$tpl->assignDynamic('row',array(
				'regpid' 		=> $regpid,
				'pid' 		=> $pid,
				'bpid' 		=> $rs->fields['bpid'],
				'DISP' 		=> $disp2,
				'NO' 		=> $number,
				'VCOAID_TANGGUNG'=> $coaid_tanggungan,
				'PAY_ID' 	=> $rs->fields['bpayid'],
				'ID' 		=> $rs->fields['bpayid'],
				'VCARDNO' 	=> $rs->fields['cc_number'],
				'VPAYMENT_DATE' => $rs->fields['pay_date'],
				'VPAYMENT_DATE2' => $dp->dbtstamp2stringlong($rs->fields['pay_date']),
				'VBATCH_NO' 	=> $rs->fields['batch_num'],
				'VAUTH_NO' 	=> $rs->fields['auth_num'],
				'NOREG' 	=> $noreg,
				'VNAMA' 	=> $name_real,
				'VNAMA_PASIEN'   => $rs->fields['nama_pasien'],
				'VPEGAWAI_ID' => $rs->fields['pegawai_id'],
				'VRECEIPT_TYPE' => "OR",
				'VRECEIPT_NO' 	=> $rs->fields['bpayid'],
				'VCARD_AMOUNT' 	=> $this->format_money($base,$rs->fields['amount']),
				'VDEF_AMOUNT' 	=> $card_amount,
				'VAMT_PAID' 	=> $this->format_money($base,$rs->fields['settled_amount']),
				'VAMOUNT' 	=> $this->format_money($base,$sisa),
				'VAMOUNT_ADJUST' 	=> $this->format_money($base,$rs->fields['settled_adjust']),
				'DISABLE' 	=> $dsb,
				'BG_PEGAWAI'	=> $rs->fields['coaid'] == '5704' ? '#14c4fa' : '',
				'VCOA'		=> $rs->fields['coaname'],
				'VNOMINAL_POTONG'		=> $this->format_money($base,$rs->fields['nominal']),
				'DISPNYA' => ($this->get_var('id_akui') == 1) ? '' : 'none',
				'VNOREG' => $rs->fields['kode_reg']."-".$rs->fields['no_reg'], 
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
			$number++;
			$disp2=$disp1;
		}

		$tpl->assign(array(
    		'CC_REFERENCE'=>$base->getLang('Proses Kartu Kredit'),
			// 'Perioda_Tanggal'=>$base->getLang('Perioda Tanggal'),
			'Perioda_Tanggal'=>$base->getLang('Periode'),
			// 'DOCTOR'=>$base->getLang('Doctor / Pegawai'),
			'DOCTOR'=>$base->getLang('Dokter/Pegawai'), // andri faj
			'Sampai'=>$base->getLang('<b>s/d</b>'), //andri faj
			'TITLE'=>$base->getLang('Penyelesaian Piutang Karyawan'),
			'Proses'=>$base->getLang('Proses'),
			'Lihat'=>$base->getLang('Lihat'),
			'Batch_No'=>$base->getLang('Batch No.'),
			'Auth_No'=>$base->getLang('Auth No.'),
			'CC_Type'=>$base->getLang('Tipe Kartu Kredit'),
			'CC_Number'=>$base->getLang('Nomor Kartu Kredit'),
			'CC_Type_REAL'=>'C O A ',// . $base->getLang('Tipe Kartu Kredit'),
			'Reference'=>$base->getLang('Referensi'),
			'Bank_Account'=>$base->getLang('Bank Akun'),
			'Description'=>$base->getLang('Keterangan'),
			'Nama_Pegawai'=>$base->getLang('Nama'),
			'Paid'=>$base->getLang('Bayar'),
			'Card_No.'=>$base->getLang('No. Kartu'),
			'Payment_Date'=>$base->getLang('Tanggal Pembayaran'),
			'Receipt_Type'=>$base->getLang('Tipe Kwitansi'),
			'Receipt_No'=>$base->getLang('No. Kwitansi'),
			'Card_Amount'=>$base->getLang('Jumlah'),
			'Amt_Paid'=>$base->getLang('Jumlah Pembayaran'),
			'Outstanding Amount'=>$base->getLang('Sisa Jumlah Piutang'),
			'CC_PAYMENT_LIST'=>$base->getLang('Daftar Pembayaran Kartu Kredit'),
			'STAT_PAY'=>$base->getLang('Status Pembayaran'),
			'SID'=>MYSID,
		));

		$this->tpl=$tpl;
	}/*}}}*/

	function sub_piutang_pegawai_payment_list_17juli2020($base){		/*{{{*/
		//print_r($this->P);
		// if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
		#$base->db->beginTrans();
		$tpl = $base->_get_tpl('piutang_pegawai_payment_list.html');
		$tpl->defineDynamicBlock('row');
		$dp= new dateparse;
	    	$d = $this->get_var('d',date('d'));
	    	$m = $this->get_var('m',date('m'));
	    	$y = $this->get_var('y',date('Y'));
	    	$h = $this->get_var('h',date('h'));
	    	$mn = $this->get_var('mn',date('i'));
	    	$d2= $this->get_var('d2',date('d'));
	    	$m2= $this->get_var('m2',date('m'));
	    	$y2= $this->get_var('y2',date('Y'));
	    	$h2 = $this->get_var('h2',date('h'));
	    	$mn2 = $this->get_var('mn2',date('i'));
			$doctor = $this->get_var('doctor');
			$is_telah_potong_jasa_medis = $this->get_var('is_telah_potong_jasa_medis');
			$id_akui = $this->get_var('id_akui');
			$stat_pay = $this->get_var('stat_pay');

	    	$reference= $this->get_var('reference');
	    	$cc_type= $this->get_var('cc_type');
				$coa_beban= $this->get_var('coa_beban');
				//die($coa_beban."yahya");

	    	$ac= $this->get_var('ac');
	    	$btch= $this->get_var('btch');
	    	$chsr= $this->get_var('chsr');
	    	$description= $this->get_var('description');
	    	$auth= $this->get_var('auth');
		$ccnumber = $this->get_var('ccnumber');

		$start=$d."-".$m."-".$y." ".$h.":".$mn.":00";
		$end=$d2."-".$m2."-".$y2." ".$h2.":".$mn2.":00";
		$start2=$y."-".$m."-".$d." ".$h.":".$mn.":00";
		$end2=$y2."-".$m2."-".$d2." ".$h2.":".$mn2.":00";
		//print_r($this->Q);

		// PROSES UPDATE
		if($this->get_var('act')=="edit"){
      //print_r($this->Q);exit;
			$nilai_disc = str_replace(',','.',str_replace(".","",$this->get_var('mydisc')));
			$nilai_total = str_replace(',','.',str_replace(".","",$this->get_var('mytotal')));
      		$tgl = $this->get_var('tgl',date('d-m-Y'));
      		$tgl = $dp->iddate2isodate($tgl);



      $sqla = array();

      //Jika telah dipotong dari menu payment ap doctor, penjurnalan diabaikan
      if($is_telah_potong_jasa_medis=='')
      $sqla[] = "INSERT INTO gl_trans (glstatus,gttid,trans_date,description,modify_id,create_id) VALUES (4,61,'{$tgl}','Settlement Piutang Pegawai',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.")";


      $totbank = 0;
//			echo $coa_beban; die();
			$coaid_beban = @intval($coa_beban);
			//die();


      $has_updates = false;
			foreach($this->Q as $row => $data_item)
      {
				if(substr($row,0,5)=="value")
        {
					$key = substr($row,5);
					$nilai = str_replace(',','.',str_replace(".","",$data_item));
          $totbank += $nilai;

          			//echo $nilai;

          			# start kondisi block ketika coa piutang pegawai menggunakan fitur ceklis potongan jasa medis dokter - isal (9 juni 2020)
          			$cek_piutang_pegawai  = $base->dbGetone("SELECT count(bpayid) from bill_patient_payment where bpayid = ".$key." and coaid = 5704");
          			if($cek_piutang_pegawai > 0 && $is_telah_potong_jasa_medis=='yes'){
          				$base->db->rollBacktrans();
          				die("<script>alert('Potongan Jasa Medis Dokter hanya diperuntukan untuk COA Piutang Usaha Dokter.');window.location.replace('index.php?mod=cc_process&cmd=piutang_pegawai_payment_list&d=".$d."&m=".$m."&y=".$y."&h=".$h."&mn=".$mn."&d2=".$d2."&m2=".$m2."&y2=".$y2."&h2=".$h2."&mn2=".$mn2."&doctor=".$doctor."&coaid_transfer_dr=".$coaid_transfer_dr."&id_akui=".$id_akui."&stat_pay=".$stat_pay."');</script>");
          			}
          			# end kondisi block ketika coa piutang pegawai menggunakan fitur ceklis potongan jasa medis dokter - isal (9 juni 2020)

					$record['reference']=$this->Q['reference'];
					$record['date_settled']=$tgl;
					//$record['company_id']=$this->Q['cc_type_real'];
					$record['modify_id']=$_SESSION['userdata']->pid;
					$record['modify_time']=date('Y-m-d H:i:s');
         			$record['settled_adjust'] = ($nilai/$nilai_total) * $nilai_disc;
         			$settled_adjust = ($nilai/$nilai_total) * $nilai_disc; #isal

					$record['coaid_settled'] = $coaid_beban;
					$sql = "SELECT * FROM bill_patient_payment WHERE COALESCE(settled_amount,0)<>COALESCE(amount,0) AND bpayid=".$key;
					$rs_rec = $base->dbQuery($sql);

          if ($rs_rec->EOF)
          {
            continue;
          }
          $has_updates = true;
					$record['settled_amount']=$rs_rec->fields['settled_amount'] + $nilai;
					# start tambah flag potongan jasmed di bill_patient_payment - isal (9 juni 2020)
					if($is_telah_potong_jasa_medis!=''){
						$record['is_potong_jasmed']=$is_telah_potong_jasa_medis; //REY
					}
					# end tambah flag potongan jasmed di bill_patient_payment - isal (9 juni 2020)
					# start insert ke tabel laporan_piutang_dokter untuk kebutuhan laporan piutang dokter - isal (9 juni 2020)
		          if($is_telah_potong_jasa_medis=='yes' && $nilai > 0){
		          	$sqla[] = "INSERT INTO laporan_piutang_dokter (bpayid,date_settled,amount,settled_amount,settled_adjust,coaid_settled,create_id,create_time,keterangan) VALUES (".$rs_rec->fields['bpayid'].",'{$tgl}',".$rs_rec->fields['amount'].",".$nilai.",".$settled_adjust.",".$coaid_beban.",".$this->S['userdata']->pid.",'now()','".$description."')";
		          }
		          # end insert ke tabel laporan_piutang_dokter untuk kebutuhan laporan piutang dokter - isal (9 juni 2020)

					$sqlu = $base->db->getUpdateSql($rs_rec,$record);
          			//die('TEST: '.$sqlu);
          $sqla[] = $sqlu;
					//$excute = $base->dbQuery($sqlu);

          //Jika telah dipotong dari menu payment ap doctor, penjurnalan diabaikan
          if($is_telah_potong_jasa_medis=='yes') continue;

          if ($nilai < 0)
          {
            $credit = 0;$debit = abs($nilai);
          }
          else
          {
            $credit = $nilai;$debit = 0;
          }
          //insert detail

          	$coaid_piutang_pegawai[$key] = $this->get_var('coaid_tanggungan'.$key);//asalnya 4323 -> KAS BON PEGAWAI

          $sqla[] = "INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,create_id,modify_id,reff_id,trans_date) VALUES (CURRVAL('gl_trans_gltid_seq'),{$coaid_piutang_pegawai[$key]},$debit,$credit,'Settlement Piutang Pegawai #',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",{$rs_rec->fields['bpayid']},'$tgl')";

				}
			}


      //debet piutang
      //Jika telah dipotong dari menu payment ap doctor, penjurnalan diabaikan
      if($is_telah_potong_jasa_medis=='')
      {
        $bank_amount = intval($totbank - $nilai_disc);
		$sqla[] = "INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,create_id,modify_id,trans_date,other_text,other_code)
          VALUES (CURRVAL('gl_trans_gltid_seq'),$coaid_beban,$bank_amount,0,'Settlement Piutang Pegawai #',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",'$tgl','".$description."','".$doctor."')";


		$sqla[] = "UPDATE gl_trans SET is_posted='t' WHERE gltid=CURRVAL('gl_trans_gltid_seq')";
      }

      //print_r($sqla);exit;

      if ($has_updates)
      {
        $ret = $base->array_trans_execute($sqla);
        if ($ret != '') //error
        {
          echo "<h1>ERROR</h1> <b>$ret</b>";
        }
      }
		}
		//$base->db->debug = true;
		 /*$sql = "SELECT a.coacode||' - '||a.coaname, a.coaid FROM gl_coa a
			WHERE a.coaid IN (4889,4608,4602,4622)"; */
		$sql = "SELECT (a.coacode||' - '||a.coaname) as name, a.coaid as id FROM gl_coa a
				WHERE a.is_ar_emp = 't' OR a.coacode = '111100' OR a.coaname LIKE 'BANK%'
				UNION ALL
				SELECT (b.coacode||' - '||b.coaname) as name, b.coaid as id FROM gl_coa b WHERE b.coacode='559205'
			ORDER BY name";
		$rs_coa_beban = $base->dbquery($sql);
		$coa_beban2 = $rs_coa_beban->getMenu2('coa_beban',$this->get_var('coa_beban'),true,false,0,'class="textbox" id="coa_beban"');

		$sql = "SELECT coacode ||' '||coaname AS account, coaid
			from gl_coa WHERE default_account='B_ASSET_ACCT'
		";
		$rs_ac = $base->dbquery($sql);
		$ac2 = $rs_ac->getMenu2('ac',$this->get_var('ac'),false,false,0,'class="textbox"');

		$sql = "SELECT batch_num FROM bill_patient_payment
			WHERE date(pay_date) BETWEEN '$start2' AND '$end2'
			GROUP by batch_num
		";
		$rs_btch = $base->dbquery($sql);
		$btch2 = $rs_btch->getMenu2('btch',$this->get_var('btch'),true,false,0,'class="textbox"');

		$sql = "SELECT a.name_real FROM person a, bill_patient_payment b
			WHERE a.pid=b.create_id AND date(b.pay_date) BETWEEN '$start2' AND '$end2'
			GROUP by a.name_real";
		$rs_chsr = $base->dbquery($sql);
		$chsr2 = $rs_chsr->getMenu2('chsr',$this->get_var('chsr'),true,false,0,'class="textbox"');

		$doctor_id = $this->get_var('doctor');
		$sqldoktor = "SELECT DISTINCT name_real,pid from person where is_nurse is true OR is_emp is true OR is_doctor is true GROUP BY name_real,pid ORDER BY name_real ";
		$rs_doctor = $base->dbquery($sqldoktor);
		$doktorlist = $rs_doctor->getMenu2('doctor',$doctor_id,true,false,0,'class="textbox"');

		$stat_pay = $this->get_var('stat_pay');
		$sqlsp = "SELECT 'Lunas' AS name, 1 AS id UNION
				SELECT 'Belum Lunas' AS name, 2 AS id
				ORDER BY id";
		$rssp = $base->dbQuery($sqlsp);
		$cmb_statpay = $rssp->getMenu2('stat_pay', $stat_pay, true, false, 0, 'class="textbox" id="stat_pay"');


		# S : COMBO FILTER PENGAKUAN

		$sql_combo = "SELECT 'Belum Proses Invoice',0 UNION ALL
					  SELECT 'Sudah Proses Invoice',1";
		$rs_combo = $base->dbQuery($sql_combo);
		$combo_pengkuan = $rs_combo->getMenu2('id_akui',$this->get_var('id_akui',0),false,false,0,"class='textboxt'");

		# E : COMBO FILTER PENGAKUAN

		$dp = new dateparse;
		$tpl->assign(array(
				'COMBO_PENGAKUAN'=> $combo_pengkuan,
				'VID_AKUI'	=>$this->get_var('id_akui',0),
	      		'TGL' 		=> date('d-m-Y'),
	      		'TGL1' 		=> $dp->isodate2string($start),
	      		'TGL2' 		=> $dp->isodate2string($end),
			'D'      	=> $d,
	      		'M'      	=> $m,
	      		'Y'      	=> $y,
	      		'D2'     	=> $d2,
	      		'M2'     	=> $m2,
	      		'Y2'     	=> $y2,
	      		'DESCRIPTION'  	=> $description,
			'REFERENCE'  	=> $reference,
      			'CC_TYPE'   	=> $cc_type,
      			'COA_BEBAN'   	=> $coa_beban,
      			'AC' 		=> $ac,
      			'BATCH' 	=> $btch,
      			'BTCH' 		=> $btch,
      			'AUTH' 		=> $auth,
      			'CASHIER' 	=> $chsr,
				'doctor' 	=> $doctor,
				'DOCTORLIST' 	=> $doktorlist,
				'CBSTAT_PAY' 	=> $cmb_statpay,
				'KARYAWAN_ID' 	=> $doctor_id,
				'VTGL1' 		=> $start,
				'VTGL2' 		=> $end,
      		));

		$tpl->Assign(array(
			'VDESCRIPTION'  => $description,
			'VREFERENCE'  	=> '-',//$reference,
      			'VCC_TYPE'   	=> $cc_type2,
      			'VCC_TYPE_REAL'   	=> $coa_beban2,
      			'VBANK_ACCOUNT' => $ac2,
      			'VBATCH' 	=> $btch2,
      			'VCASHIER' 	=> $chsr2,
	      		'DAYS'   	=> $dp->get_combo_option_date($d),
	      		'MONTHS' 	=> $dp->get_combo_option_month_long($m),
	      		'YEARS'  	=> $dp->get_combo_option_year($y,date('Y')-5,date('Y')+1),
	      		'HOURS'		=> $dp->get_combo_option_hour($h),
	      		'MINUTE'	=> $dp->get_combo_option_minute($mn),
	      		'DAYS2'  	=> $dp->get_combo_option_date($d2),
	      		'MONTHS2'	=> $dp->get_combo_option_month_long($m2),
	      		'YEARS2' 	=> $dp->get_combo_option_year($y2,date('Y')-5,date('Y')+1),
	     		'HOURS2'	=> $dp->get_combo_option_hour($h2),
	      		'MINUTE2'	=> $dp->get_combo_option_minute($mn2),

    		));

		if ($doctor!='')
			$addSql .=  " and b.pid = '$doctor'";

		if ($stat_pay == 1)
			$addSql .=  " AND COALESCE(COALESCE(a.amount, 0) - COALESCE(a.settled_amount, 0), 0) = 0";
		elseif ($stat_pay == 2)
			$addSql .=  " AND COALESCE(COALESCE(a.amount, 0) - COALESCE(a.settled_amount, 0), 0) <> 0";


		if($this->get_var('id_akui',0) == 0)
		{
			$addSql .= " AND (coalesce(a.akuan_settle,0) = ".$this->get_var('id_akui',0)." and settled_amount = 0)";
		}
		else
		{
			$addSql .= " AND (coalesce(a.akuan_settle,0) = ".$this->get_var('id_akui',0)." or settled_amount > 0) ";
		}

		// pay_type=2 ===>> untuk pembayaran pake credit card
		$sql_old = "SELECT a.*, split_part(replace(description, ' Penjamin.', ''), ' ', 1)::text as pegawai_id FROM bill_patient_payment a ,person b
				WHERE a.pay_type=10 AND date(a.pay_date) BETWEEN '$start' AND '$end'  AND split_part(replace(description, ' Penjamin.', ''), ' ', 1)::integer = b.pid

				{$addSql}

		";

		$sql = "SELECT a.*, split_part(replace(description, ' Penjamin.', ''), ' ', 1)::text as pegawai_id,c.coaname, d.nominal
				FROM bill_patient_payment a
				INNER JOIN person b ON split_part(replace(description, ' Penjamin.', ''), ' ', 1)::integer = b.pid
				INNER JOIN gl_coa c ON a.coaid = c.coaid
				LEFT JOIN piutang_dokter_list d ON a.bpayid = d.bpayid
				WHERE a.pay_type=10 AND date(a.pay_date) BETWEEN '$start' AND '$end'

				{$addSql}
		";
/*		if($btch!="")
			$sql.= " AND batch_num = '$btch' ";
		if($auth!="")
			$sql.= " AND auth_num = '$auth' ";
		if($cc_type!="")
			#$sql.= " AND company_id = $cc_type ";
			$sql.= " AND assurance_id = $cc_type ";					if($ccnumber!="")
			$sql.= " AND cc_number LIKE '%$ccnumber%'";
*/		/*if($reference!="")
			$sql.= " AND reference = $reference ";
		if($ac!="")
			$sql.= " AND coaid_settled = $ac ";
		if($chsr!="")
			$sql.= " AND create_id = $chsr ";*/

		$sql.="ORDER BY date(pay_date)";
		#echo $sql;


		$rs = $base->dbQuery($sql);



		#  S: SHOW CANCEL DAN SIMPAN PENGAKUAN
		$tpl->assign(array(
			'vdisp1'			=> ($this->get_var('id_akui',0) == 1 && $rs->recordCount() > 0) ? '' : 'none',
			'vdisp2'			=> ($this->get_var('id_akui',0) == 0 && $rs->recordCount() > 0) ? '' : 'none',
			));
		#  E: SHOW CANCEL DAN SIMPAN PENGAKUAN


		if($rs->EOF)
			$tpl->assign('row',"");
		$number=1;
		$disp1="none";
		$disp2="";
		while(!$rs->EOF){
			$sisa = $rs->fields['amount']-$rs->fields['settled_amount'];
			if($sisa==0) $dsb="disabled";
			else $dsb="";
			if($disp1!=$disp2)
				$disp2="none";
			else
				$disp2="yes";



			$sql = "SELECT name_real FROM person WHERE pid='".$rs->fields['pegawai_id']."'";
			$name_real = $base->dbGetOne($sql);


			# AMBIL COAID YANG DIPAKE PAYMENT DITANGGU DOKTER / KARYAWAN

			$coaid_tanggungan = $rs->fields['coaid'];



			$tpl->assignDynamic('row',array(
				'DISP' 		=> $disp2,
				'NO' 		=> $number,
				'VCOAID_TANGGUNG'=> $coaid_tanggungan,
				'PAY_ID' 	=> $rs->fields['bpayid'],
				'ID' 		=> $rs->fields['bpayid'],
				'VCARDNO' 	=> $rs->fields['cc_number'],
				'VPAYMENT_DATE' => $rs->fields['pay_date'],
				'VBATCH_NO' 	=> $rs->fields['batch_num'],
				'VAUTH_NO' 	=> $rs->fields['auth_num'],
				'VNAMA' 	=> $name_real,
				'VRECEIPT_TYPE' => "OR",
				'VRECEIPT_NO' 	=> $rs->fields['bpayid'],
				'VCARD_AMOUNT' 	=> $this->format_money($base,$rs->fields['amount']),
				'VAMT_PAID' 	=> $this->format_money($base,$rs->fields['settled_amount']),
				'VAMOUNT' 	=> $this->format_money($base,$sisa),
				'VAMOUNT_ADJUST' 	=> $this->format_money($base,$rs->fields['settled_adjust']),
				'DISABLE' 	=> $dsb,
				'BG_PEGAWAI'	=> $rs->fields['coaid'] == '5704' ? '#f76e6e' : '',
				'VCOA'		=> $rs->fields['coaname'],
				'VNOMINAL_POTONG'		=> $this->format_money($base,$rs->fields['nominal']),
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
			$number++;
			$disp2=$disp1;
		}

		$tpl->assign(array(
    		'CC_REFERENCE'=>$base->getLang('Proses Kartu Kredit'),
			// 'Perioda_Tanggal'=>$base->getLang('Perioda Tanggal'),
			'Perioda_Tanggal'=>$base->getLang('Periode'),
			// 'DOCTOR'=>$base->getLang('Doctor / Pegawai'),
			'DOCTOR'=>$base->getLang('Dokter/Pegawai'), // andri faj
			'Sampai'=>$base->getLang('<b>s/d</b>'), //andri faj
			'TITLE'=>$base->getLang('Penyelesaian Piutang Karyawan'),
			'Proses'=>$base->getLang('Proses'),
			'Lihat'=>$base->getLang('Lihat'),
			'Batch_No'=>$base->getLang('Batch No.'),
			'Auth_No'=>$base->getLang('Auth No.'),
			'CC_Type'=>$base->getLang('Tipe Kartu Kredit'),
			'CC_Number'=>$base->getLang('Nomor Kartu Kredit'),
			'CC_Type_REAL'=>'C O A ',// . $base->getLang('Tipe Kartu Kredit'),
			'Reference'=>$base->getLang('Referensi'),
			'Bank_Account'=>$base->getLang('Bank Akun'),
			'Description'=>$base->getLang('Keterangan'),
			'Nama_Pegawai'=>$base->getLang('Nama'),
			'Paid'=>$base->getLang('Bayar'),
			'Card_No.'=>$base->getLang('No. Kartu'),
			'Payment_Date'=>$base->getLang('Tanggal Pembayaran'),
			'Receipt_Type'=>$base->getLang('Tipe Kwitansi'),
			'Receipt_No'=>$base->getLang('No. Kwitansi'),
			'Card_Amount'=>$base->getLang('Jumlah'),
			'Amt_Paid'=>$base->getLang('Jumlah Pembayaran'),
			'Outstanding Amount'=>$base->getLang('Sisa Jumlah Piutang'),
			'CC_PAYMENT_LIST'=>$base->getLang('Daftar Pembayaran Kartu Kredit'),
			'STAT_PAY'=>$base->getLang('Status Pembayaran'),
			'SID'=>MYSID,
		));

		$this->tpl=$tpl;
	}/*}}}*/
	
	function sub_piutang_pegawai_payment_list_10juni2020($base){		/*{{{*/
		//print_r($this->P);
		//if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
		#$base->db->beginTrans();
		$tpl = $base->_get_tpl('piutang_pegawai_payment_list.html');
		$tpl->defineDynamicBlock('row');
		$dp= new dateparse;
	    	$d = $this->get_var('d',date('d'));
	    	$m = $this->get_var('m',date('m'));
	    	$y = $this->get_var('y',date('Y'));
	    	$h = $this->get_var('h',date('h'));
	    	$mn = $this->get_var('mn',date('i'));
	    	$d2= $this->get_var('d2',date('d'));
	    	$m2= $this->get_var('m2',date('m'));
	    	$y2= $this->get_var('y2',date('Y'));
	    	$h2 = $this->get_var('h2',date('h'));
	    	$mn2 = $this->get_var('mn2',date('i'));
			$doctor = $this->get_var('doctor');
			$is_telah_potong_jasa_medis = $this->get_var('is_telah_potong_jasa_medis');

	    	$reference= $this->get_var('reference');
	    	$cc_type= $this->get_var('cc_type');
				$coa_beban= $this->get_var('coa_beban');
				//die($coa_beban."yahya");
				
	    	$ac= $this->get_var('ac');
	    	$btch= $this->get_var('btch');
	    	$chsr= $this->get_var('chsr');
	    	$description= $this->get_var('description');
	    	$auth= $this->get_var('auth');
		$ccnumber = $this->get_var('ccnumber');		

		$start=$d."-".$m."-".$y." ".$h.":".$mn.":00";
		$end=$d2."-".$m2."-".$y2." ".$h2.":".$mn2.":00";
		$start2=$y."-".$m."-".$d." ".$h.":".$mn.":00";
		$end2=$y2."-".$m2."-".$d2." ".$h2.":".$mn2.":00";	
		//print_r($this->Q);
		
		// PROSES UPDATE
		if($this->get_var('act')=="edit"){
      //print_r($this->Q);exit;
			$nilai_disc = str_replace(',','.',str_replace(".","",$this->get_var('mydisc')));
			$nilai_total = str_replace(',','.',str_replace(".","",$this->get_var('mytotal')));
      		$tgl = $this->get_var('tgl',date('d-m-Y'));
      		$tgl = $dp->iddate2isodate($tgl);
					
		
			
      $sqla = array();
	  
      //Jika telah dipotong dari menu payment ap doctor, penjurnalan diabaikan
      if($is_telah_potong_jasa_medis=='') 	
      $sqla[] = "INSERT INTO gl_trans (glstatus,gttid,trans_date,description,modify_id,create_id) VALUES (4,61,'{$tgl}','Settlement Piutang Pegawai',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.")";
			
      
      $totbank = 0;
//			echo $coa_beban; die();
			$coaid_beban = @intval($coa_beban);
			//die();
      

      $has_updates = false;
			foreach($this->Q as $row => $data_item)
      {
				if(substr($row,0,5)=="value")
        {
					$key = substr($row,5);
					$nilai = str_replace(',','.',str_replace(".","",$data_item));
          $totbank += $nilai;

          			//echo $nilai;
		 
					$record['reference']=$this->Q['reference'];
					$record['date_settled']=$tgl;
					//$record['company_id']=$this->Q['cc_type_real'];
					$record['modify_id']=$_SESSION['userdata']->pid;
					$record['modify_time']=date('Y-m-d H:i:s');
         	$record['settled_adjust'] = ($nilai/$nilai_total) * $nilai_disc;
					
					$record['coaid_settled'] = $coaid_beban;
					$sql = "SELECT * FROM bill_patient_payment WHERE COALESCE(settled_amount,0)<>COALESCE(amount,0) AND bpayid=".$key;
					$rs_rec = $base->dbQuery($sql);
					
          if ($rs_rec->EOF)
          {
            continue;
          }
          $has_updates = true;
					$record['settled_amount']=$rs_rec->fields['settled_amount'] + $nilai;
			//die ('berhenti');
					$sqlu = $base->db->getUpdateSql($rs_rec,$record);					
          			//die('TEST: '.$sqlu);
          $sqla[] = $sqlu;
					//$excute = $base->dbQuery($sqlu);
          
          //Jika telah dipotong dari menu payment ap doctor, penjurnalan diabaikan
          if($is_telah_potong_jasa_medis=='yes') continue;
          
          if ($nilai < 0)
          {
            $credit = 0;$debit = abs($nilai);
          }
          else
          {
            $credit = $nilai;$debit = 0;
          }
          //insert detail
			
          	$coaid_piutang_pegawai[$key] = $this->get_var('coaid_tanggungan'.$key);//asalnya 4323 -> KAS BON PEGAWAI

          $sqla[] = "INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,create_id,modify_id,reff_id,trans_date) VALUES (CURRVAL('gl_trans_gltid_seq'),{$coaid_piutang_pegawai[$key]},$debit,$credit,'Settlement Piutang Pegawai #',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",{$rs_rec->fields['bpayid']},'$tgl')";
          
				}
			}


      //debet piutang
      //Jika telah dipotong dari menu payment ap doctor, penjurnalan diabaikan
      if($is_telah_potong_jasa_medis=='')
      {
        $bank_amount = intval($totbank - $nilai_disc);
		$sqla[] = "INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,create_id,modify_id,trans_date,other_text,other_code)
          VALUES (CURRVAL('gl_trans_gltid_seq'),$coaid_beban,$bank_amount,0,'Settlement Piutang Pegawai #',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",'$tgl','".$description."','".$doctor."')";
		
		
		$sqla[] = "UPDATE gl_trans SET is_posted='t' WHERE gltid=CURRVAL('gl_trans_gltid_seq')";  
      }
      
      //print_r($sqla);exit;

      if ($has_updates)
      {
        $ret = $base->array_trans_execute($sqla);
        if ($ret != '') //error
        {
          echo "<h1>ERROR</h1> <b>$ret</b>";
        }
      }
		}		
		//$base->db->debug = true;
		 /*$sql = "SELECT a.coacode||' - '||a.coaname, a.coaid FROM gl_coa a
			WHERE a.coaid IN (4889,4608,4602,4622)"; */			
		$sql = "SELECT (a.coacode||' - '||a.coaname) as name, a.coaid as id FROM gl_coa a
				WHERE a.is_ar_emp = 't' OR a.coacode = '111100' OR a.coaname LIKE 'BANK%'
				UNION ALL
				SELECT (b.coacode||' - '||b.coaname) as name, b.coaid as id FROM gl_coa b WHERE b.coacode='559205'
			ORDER BY name";
		$rs_coa_beban = $base->dbquery($sql);
		$coa_beban2 = $rs_coa_beban->getMenu2('coa_beban',$this->get_var('coa_beban'),true,false,0,'class="textbox" id="coa_beban"');
		
		$sql = "SELECT coacode ||' '||coaname AS account, coaid
			from gl_coa WHERE default_account='B_ASSET_ACCT'
		";
		$rs_ac = $base->dbquery($sql);
		$ac2 = $rs_ac->getMenu2('ac',$this->get_var('ac'),false,false,0,'class="textbox"');
		
		$sql = "SELECT batch_num FROM bill_patient_payment 
			WHERE date(pay_date) BETWEEN '$start2' AND '$end2'
			GROUP by batch_num
		";
		$rs_btch = $base->dbquery($sql);
		$btch2 = $rs_btch->getMenu2('btch',$this->get_var('btch'),true,false,0,'class="textbox"');
		
		$sql = "SELECT a.name_real FROM person a, bill_patient_payment b 
			WHERE a.pid=b.create_id AND date(b.pay_date) BETWEEN '$start2' AND '$end2'
			GROUP by a.name_real";
		$rs_chsr = $base->dbquery($sql);
		$chsr2 = $rs_chsr->getMenu2('chsr',$this->get_var('chsr'),true,false,0,'class="textbox"');
		
		$doctor_id = $this->get_var('doctor');
		$sqldoktor = "SELECT DISTINCT name_real,pid from person where is_nurse is true OR is_emp is true OR is_doctor is true GROUP BY name_real,pid ORDER BY name_real ";
		$rs_doctor = $base->dbquery($sqldoktor);
		$doktorlist = $rs_doctor->getMenu2('doctor',$doctor_id,true,false,0,'class="textbox"');

		$stat_pay = $this->get_var('stat_pay');
		$sqlsp = "SELECT 'Lunas' AS name, 1 AS id UNION
				SELECT 'Belum Lunas' AS name, 2 AS id
				ORDER BY id";
		$rssp = $base->dbQuery($sqlsp);
		$cmb_statpay = $rssp->getMenu2('stat_pay', $stat_pay, true, false, 0, 'class="textbox" id="stat_pay"');
		

		# S : COMBO FILTER PENGAKUAN

		$sql_combo = "SELECT 'Belum Proses Invoice',0 UNION ALL
					  SELECT 'Sudah Proses Invoice',1";
		$rs_combo = $base->dbQuery($sql_combo);
		$combo_pengkuan = $rs_combo->getMenu2('id_akui',$this->get_var('id_akui',0),false,false,0,"class='textboxt'");

		# E : COMBO FILTER PENGAKUAN

		$dp = new dateparse;
		$tpl->assign(array(
				'COMBO_PENGAKUAN'=> $combo_pengkuan,
				'VID_AKUI'	=>$this->get_var('id_akui',0),
	      		'TGL' 		=> date('d-m-Y'),
	      		'TGL1' 		=> $dp->isodate2string($start),
	      		'TGL2' 		=> $dp->isodate2string($end),	      		
			'D'      	=> $d,
	      		'M'      	=> $m,
	      		'Y'      	=> $y,
	      		'D2'     	=> $d2,
	      		'M2'     	=> $m2,
	      		'Y2'     	=> $y2,
	      		'DESCRIPTION'  	=> $description,
			'REFERENCE'  	=> $reference,
      			'CC_TYPE'   	=> $cc_type,
      			'COA_BEBAN'   	=> $coa_beban,
      			'AC' 		=> $ac,
      			'BATCH' 	=> $btch,
      			'BTCH' 		=> $btch,
      			'AUTH' 		=> $auth,
      			'CASHIER' 	=> $chsr,
				'doctor' 	=> $doctor,
				'DOCTORLIST' 	=> $doktorlist,
				'CBSTAT_PAY' 	=> $cmb_statpay,
				'KARYAWAN_ID' 	=> $doctor_id,
				'VTGL1' 		=> $start,
				'VTGL2' 		=> $end,
      		));
      		
		$tpl->Assign(array(
			'VDESCRIPTION'  => $description,
			'VREFERENCE'  	=> '-',//$reference,
      			'VCC_TYPE'   	=> $cc_type2,
      			'VCC_TYPE_REAL'   	=> $coa_beban2,
      			'VBANK_ACCOUNT' => $ac2,
      			'VBATCH' 	=> $btch2,
      			'VCASHIER' 	=> $chsr2,
	      		'DAYS'   	=> $dp->get_combo_option_date($d),
	      		'MONTHS' 	=> $dp->get_combo_option_month_long($m),
	      		'YEARS'  	=> $dp->get_combo_option_year($y,date('Y')-5,date('Y')+1),
	      		'HOURS'		=> $dp->get_combo_option_hour($h),
	      		'MINUTE'	=> $dp->get_combo_option_minute($mn),
	      		'DAYS2'  	=> $dp->get_combo_option_date($d2),
	      		'MONTHS2'	=> $dp->get_combo_option_month_long($m2),
	      		'YEARS2' 	=> $dp->get_combo_option_year($y2,date('Y')-5,date('Y')+1),
	     		'HOURS2'	=> $dp->get_combo_option_hour($h2),
	      		'MINUTE2'	=> $dp->get_combo_option_minute($mn2),

    		));

		if ($doctor!='')
			$addSql .=  " and b.pid = '$doctor'";

		if ($stat_pay == 1)
			$addSql .=  " AND COALESCE(COALESCE(a.amount, 0) - COALESCE(a.settled_amount, 0), 0) = 0";
		elseif ($stat_pay == 2)
			$addSql .=  " AND COALESCE(COALESCE(a.amount, 0) - COALESCE(a.settled_amount, 0), 0) <> 0";
		

		if($this->get_var('id_akui',0) == 0)
		{
			$addSql .= " AND (coalesce(a.akuan_settle,0) = ".$this->get_var('id_akui',0)." and settled_amount = 0)";
		}
		else
		{
			$addSql .= " AND (coalesce(a.akuan_settle,0) = ".$this->get_var('id_akui',0)." or settled_amount > 0) ";
		}
		
		// pay_type=2 ===>> untuk pembayaran pake credit card
		$sql = "SELECT a.*, split_part(replace(description, ' Penjamin.', ''), ' ', 1)::text as pegawai_id FROM bill_patient_payment a ,person b
				WHERE a.pay_type=10 AND date(a.pay_date) BETWEEN '$start' AND '$end'  AND split_part(replace(description, ' Penjamin.', ''), ' ', 1)::integer = b.pid 
				
				{$addSql}

		";		
/*		if($btch!="")
			$sql.= " AND batch_num = '$btch' ";
		if($auth!="")
			$sql.= " AND auth_num = '$auth' ";
		if($cc_type!="")
			#$sql.= " AND company_id = $cc_type ";
			$sql.= " AND assurance_id = $cc_type ";					if($ccnumber!="")
			$sql.= " AND cc_number LIKE '%$ccnumber%'";			
*/		/*if($reference!="")
			$sql.= " AND reference = $reference ";
		if($ac!="")
			$sql.= " AND coaid_settled = $ac ";
		if($chsr!="")
			$sql.= " AND create_id = $chsr ";*/				
			
		$sql.="ORDER BY date(pay_date)";
		#echo $sql;


		$rs = $base->dbQuery($sql);			



		#  S: SHOW CANCEL DAN SIMPAN PENGAKUAN
		$tpl->assign(array(
			'vdisp1'			=> ($this->get_var('id_akui',0) == 1 && $rs->recordCount() > 0) ? '' : 'none',
			'vdisp2'			=> ($this->get_var('id_akui',0) == 0 && $rs->recordCount() > 0) ? '' : 'none',
			));
		#  E: SHOW CANCEL DAN SIMPAN PENGAKUAN


		if($rs->EOF)
			$tpl->assign('row',"");
		$number=1;
		$disp1="none";
		$disp2="";
		while(!$rs->EOF){
			$sisa = $rs->fields['amount']-$rs->fields['settled_amount'];
			if($sisa==0) $dsb="disabled";
			else $dsb="";			
			if($disp1!=$disp2)
				$disp2="none";
			else
				$disp2="yes";
				
			
				
			$sql = "SELECT name_real FROM person WHERE pid='".$rs->fields['pegawai_id']."'";
			$name_real = $base->dbGetOne($sql);			


			# AMBIL COAID YANG DIPAKE PAYMENT DITANGGU DOKTER / KARYAWAN

			$coaid_tanggungan = $rs->fields['coaid'];


		
			$tpl->assignDynamic('row',array(
				'DISP' 		=> $disp2,
				'NO' 		=> $number,
				'VCOAID_TANGGUNG'=> $coaid_tanggungan,
				'PAY_ID' 	=> $rs->fields['bpayid'],
				'ID' 		=> $rs->fields['bpayid'],
				'VCARDNO' 	=> $rs->fields['cc_number'],
				'VPAYMENT_DATE' => $rs->fields['pay_date'],
				'VBATCH_NO' 	=> $rs->fields['batch_num'],
				'VAUTH_NO' 	=> $rs->fields['auth_num'],
				'VNAMA' 	=> $name_real,
				'VRECEIPT_TYPE' => "OR", 
				'VRECEIPT_NO' 	=> $rs->fields['bpayid'],
				'VCARD_AMOUNT' 	=> $this->format_money($base,$rs->fields['amount']),
				'VAMT_PAID' 	=> $this->format_money($base,$rs->fields['settled_amount']),
				'VAMOUNT' 	=> $this->format_money($base,$sisa),
				'VAMOUNT_ADJUST' 	=> $this->format_money($base,$rs->fields['settled_adjust']),
				'DISABLE' 	=> $dsb,
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
			$number++;
			$disp2=$disp1;
		}

		$tpl->assign(array(
    		'CC_REFERENCE'=>$base->getLang('Proses Kartu Kredit'),
			// 'Perioda_Tanggal'=>$base->getLang('Perioda Tanggal'),
			'Perioda_Tanggal'=>$base->getLang('Periode'),
			// 'DOCTOR'=>$base->getLang('Doctor / Pegawai'),
			'DOCTOR'=>$base->getLang('Dokter/Pegawai'), // andri faj
			'Sampai'=>$base->getLang('<b>s/d</b>'), //andri faj
			'TITLE'=>$base->getLang('Penyelesaian Piutang Karyawan'),
			'Proses'=>$base->getLang('Proses'),
			'Lihat'=>$base->getLang('Lihat'),			
			'Batch_No'=>$base->getLang('Batch No.'),
			'Auth_No'=>$base->getLang('Auth No.'),
			'CC_Type'=>$base->getLang('Tipe Kartu Kredit'),
			'CC_Number'=>$base->getLang('Nomor Kartu Kredit'),
			'CC_Type_REAL'=>'C O A ',// . $base->getLang('Tipe Kartu Kredit'),
			'Reference'=>$base->getLang('Referensi'),
			'Bank_Account'=>$base->getLang('Bank Akun'),			
			'Description'=>$base->getLang('Keterangan'),
			'Nama_Pegawai'=>$base->getLang('Nama'),
			'Paid'=>$base->getLang('Bayar'),
			'Card_No.'=>$base->getLang('No. Kartu'),
			'Payment_Date'=>$base->getLang('Tanggal Pembayaran'),
			'Receipt_Type'=>$base->getLang('Tipe Kwitansi'),
			'Receipt_No'=>$base->getLang('No. Kwitansi'),
			'Card_Amount'=>$base->getLang('Jumlah'),
			'Amt_Paid'=>$base->getLang('Jumlah Pembayaran'),
			'Outstanding Amount'=>$base->getLang('Sisa Jumlah Piutang'),
			'CC_PAYMENT_LIST'=>$base->getLang('Daftar Pembayaran Kartu Kredit'),			
			'STAT_PAY'=>$base->getLang('Status Pembayaran'),
			'SID'=>MYSID,
		));

		$this->tpl=$tpl; 
	}/*}}}*/

	function sub_update_pengakuan_settle($base)
	{
		$bpayid = $this->get_var('bpayid');
		$is_cancel = $this->get_var('is_cancel');

		if($is_cancel == 1)
		{
			$nilai = 0;
		}
		else
		{
			$nilai = 1;
		}

		$sql = "UPDATE bill_patient_payment SET akuan_settle = '".$nilai."' WHERE bpayid in ($bpayid)";
		$base->dbQuery($sql);
		# start update is_cancel untuk kebutuhan laporan piutang dokter - isal (9 juni 2020)
		$sql2 = "UPDATE laporan_piutang_dokter SET is_cancel = 't',cancel_id=".$this->S['userdata']->pid.",cancel_time='now()'  WHERE bpayid in ($bpayid)";
		$base->dbQuery($sql2);
		# end update is_cancel untuk kebutuhan laporan piutang dokter - isal (9 juni 2020)
		die($bpayid);
	}

	function sub_update_pengakuan_settle_10juni2020($base)
	{
		$bpayid = $this->get_var('bpayid');
		$is_cancel = $this->get_var('is_cancel');

		if($is_cancel == 1)
		{
			$nilai = 0;
		}
		else
		{
			$nilai = 1;
		}

		$sql = "UPDATE bill_patient_payment SET akuan_settle = '".$nilai."' WHERE bpayid in ($bpayid)";
		$base->dbQuery($sql);
		die($bpayid);
	}

	function sub_piutang_pegawai_payment_listold_27juli2017($base){		/*{{{*/
		//print_r($this->P);
		//if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
		#$base->db->beginTrans();
		$tpl = $base->_get_tpl('piutang_pegawai_payment_list.html');
		$tpl->defineDynamicBlock('row');
		$dp= new dateparse;
	    	$d = $this->get_var('d',date('d'));
	    	$m = $this->get_var('m',date('m'));
	    	$y = $this->get_var('y',date('Y'));
	    	$h = $this->get_var('h',date('h'));
	    	$mn = $this->get_var('mn',date('i'));
	    	$d2= $this->get_var('d2',date('d'));
	    	$m2= $this->get_var('m2',date('m'));
	    	$y2= $this->get_var('y2',date('Y'));
	    	$h2 = $this->get_var('h2',date('h'));
	    	$mn2 = $this->get_var('mn2',date('i'));
			$doctor = $this->get_var('doctor');
			$is_telah_potong_jasa_medis = $this->get_var('is_telah_potong_jasa_medis');

	    	$reference= $this->get_var('reference');
	    	$cc_type= $this->get_var('cc_type');
				$coa_beban= $this->get_var('coa_beban');
				//die($coa_beban."yahya");
				
	    	$ac= $this->get_var('ac');
	    	$btch= $this->get_var('btch');
	    	$chsr= $this->get_var('chsr');
	    	$description= $this->get_var('description');
	    	$auth= $this->get_var('auth');
		$ccnumber = $this->get_var('ccnumber');		

		$start=$d."-".$m."-".$y." ".$h.":".$mn.":00";
		$end=$d2."-".$m2."-".$y2." ".$h2.":".$mn2.":00";
		$start2=$y."-".$m."-".$d." ".$h.":".$mn.":00";
		$end2=$y2."-".$m2."-".$d2." ".$h2.":".$mn2.":00";	
		//print_r($this->Q);
		
		// PROSES UPDATE
		if($this->get_var('act')=="edit"){
      //print_r($this->Q);exit;
			$nilai_disc = str_replace(',','.',str_replace(".","",$this->get_var('mydisc')));
			$nilai_total = str_replace(',','.',str_replace(".","",$this->get_var('mytotal')));
      		$tgl = $this->get_var('tgl',date('d-m-Y'));
      		$tgl = $dp->iddate2isodate($tgl);
					
			//$coaid_piutang_pegawai = 4323;
			
      $sqla = array();
	  
      //Jika telah dipotong dari menu payment ap doctor, penjurnalan diabaikan
      if($is_telah_potong_jasa_medis=='') 	
      $sqla[] = "INSERT INTO gl_trans (glstatus,gttid,trans_date,description,modify_id,create_id) VALUES (4,61,'{$tgl}','Settlement Piutang Pegawai',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.")";
			
      
      $totbank = 0;
//			echo $coa_beban; die();
			$coaid_beban = @intval($coa_beban);
			//die();
      

      $has_updates = false;
			foreach($this->Q as $row => $data_item)
      {
				if(substr($row,0,5)=="value")
        {
					$key = substr($row,5);
					$nilai = str_replace(',','.',str_replace(".","",$data_item));
          $totbank += $nilai;
		 
					$record['reference']=$this->Q['reference'];
					$record['date_settled']=$tgl;
					//$record['company_id']=$this->Q['cc_type_real'];
					$record['modify_id']=$_SESSION['userdata']->pid;
					$record['modify_time']=date('Y-m-d H:i:s');
         	$record['settled_adjust'] = ($nilai/$nilai_total) * $nilai_disc;
					
					$record['coaid_settled'] = $coaid_beban;
					$sql = "SELECT * FROM bill_patient_payment WHERE COALESCE(settled_amount,0)<>COALESCE(amount,0) AND bpayid=".$key;
					$rs_rec = $base->dbQuery($sql);
					
          if ($rs_rec->EOF)
          {
            continue;
          }
          $has_updates = true;
					$record['settled_amount']=$rs_rec->fields['settled_amount'] + $nilai;
			//die ('berhenti');
					$sqlu = $base->db->getUpdateSql($rs_rec,$record);					
          			//die('TEST: '.$sqlu);
          $sqla[] = $sqlu;
					//$excute = $base->dbQuery($sqlu);
          
          //Jika telah dipotong dari menu payment ap doctor, penjurnalan diabaikan
          if($is_telah_potong_jasa_medis=='yes') continue;
          
          if ($nilai < 0)
          {
            $credit = 0;$debit = abs($nilai);
          }
          else
          {
            $credit = $nilai;$debit = 0;
          }
          //insert detail
			
	   $coaid_piutang_pegawai[$key] = $this->get_var('coaid_tanggungan'.$key);//asalnya 4323 -> KAS BON PEGAWAI
		
          $sqla[] = "INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,create_id,modify_id,reff_id,trans_date) VALUES (CURRVAL('gl_trans_gltid_seq'),{$coaid_piutang_pegawai[$key]},$debit,$credit,'Settlement Piutang Pegawai #',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",{$rs_rec->fields['bpayid']},'$tgl')";
          
				}
			}


      //debet piutang
      //Jika telah dipotong dari menu payment ap doctor, penjurnalan diabaikan
      if($is_telah_potong_jasa_medis=='')
      {
        $bank_amount = intval($totbank - $nilai_disc);
		$sqla[] = "INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,create_id,modify_id,trans_date)
          VALUES (CURRVAL('gl_trans_gltid_seq'),$coaid_beban,$bank_amount,0,'Settlement Piutang Pegawai #',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",'$tgl')";
		
		
		$sqla[] = "UPDATE gl_trans SET is_posted='t' WHERE gltid=CURRVAL('gl_trans_gltid_seq')";  
      }
      
      //print_r($sqla);exit;

      if ($has_updates)
      {
        $ret = $base->array_trans_execute($sqla);
        if ($ret != '') //error
        {
          echo "<h1>ERROR</h1> <b>$ret</b>";
        }
      }
		}		
		//$base->db->debug = true;
		 /*$sql = "SELECT a.coacode||' - '||a.coaname, a.coaid FROM gl_coa a
			WHERE a.coaid IN (4889,4608,4602,4622)"; */			
		$sql = "SELECT a.coacode||' - '||a.coaname, a.coaid FROM gl_coa a
			WHERE a.is_ar_emp = 't' OR a.coacode = '111100' OR a.coaname LIKE 'BANK%'
			ORDER BY a.coacode";
		$rs_coa_beban = $base->dbquery($sql);
		$coa_beban2 = $rs_coa_beban->getMenu2('coa_beban',$this->get_var('coa_beban'),true,false,0,'class="textbox" id="coa_beban"');
		
		$sql = "SELECT coacode ||' '||coaname AS account, coaid
			from gl_coa WHERE default_account='B_ASSET_ACCT'
		";
		$rs_ac = $base->dbquery($sql);
		$ac2 = $rs_ac->getMenu2('ac',$this->get_var('ac'),false,false,0,'class="textbox"');
		
		$sql = "SELECT batch_num FROM bill_patient_payment 
			WHERE date(pay_date) BETWEEN '$start2' AND '$end2'
			GROUP by batch_num
		";
		$rs_btch = $base->dbquery($sql);
		$btch2 = $rs_btch->getMenu2('btch',$this->get_var('btch'),true,false,0,'class="textbox"');
		
		$sql = "SELECT a.name_real FROM person a, bill_patient_payment b 
			WHERE a.pid=b.create_id AND date(b.pay_date) BETWEEN '$start2' AND '$end2'
			GROUP by a.name_real";
		$rs_chsr = $base->dbquery($sql);
		$chsr2 = $rs_chsr->getMenu2('chsr',$this->get_var('chsr'),true,false,0,'class="textbox"');
		
		$doctor_id = $this->get_var('doctor');
		$sqldoktor = "SELECT DISTINCT name_real,pid from person where is_nurse is true OR is_emp is true OR is_doctor is true GROUP BY name_real,pid ORDER BY name_real ";
		$rs_doctor = $base->dbquery($sqldoktor);
		$doktorlist = $rs_doctor->getMenu2('doctor',$doctor_id,true,false,0,'class="textbox"');

		$stat_pay = $this->get_var('stat_pay');
		$sqlsp = "SELECT 'Lunas' AS name, 1 AS id UNION
				SELECT 'Belum Lunas' AS name, 2 AS id
				ORDER BY id";
		$rssp = $base->dbQuery($sqlsp);
		$cmb_statpay = $rssp->getMenu2('stat_pay', $stat_pay, true, false, 0, 'class="textbox" id="stat_pay"');
		
		$dp = new dateparse;
		$tpl->assign(array(
	      		'TGL' 		=> date('d-m-Y'),
	      		'TGL1' 		=> $dp->isodate2string($start),
	      		'TGL2' 		=> $dp->isodate2string($end),	      		
			'D'      	=> $d,
	      		'M'      	=> $m,
	      		'Y'      	=> $y,
	      		'D2'     	=> $d2,
	      		'M2'     	=> $m2,
	      		'Y2'     	=> $y2,
	      		'DESCRIPTION'  	=> $description,
			'REFERENCE'  	=> $reference,
      			'CC_TYPE'   	=> $cc_type,
      			'COA_BEBAN'   	=> $coa_beban,
      			'AC' 		=> $ac,
      			'BATCH' 	=> $btch,
      			'BTCH' 		=> $btch,
      			'AUTH' 		=> $auth,
      			'CASHIER' 	=> $chsr,
				'doctor' 	=> $doctor,
				'DOCTORLIST' 	=> $doktorlist,
				'CBSTAT_PAY' 	=> $cmb_statpay,
				'KARYAWAN_ID' 	=> $doctor_id,
				'VTGL1' 		=> $start,
				'VTGL2' 		=> $end,
      		));
      		
		$tpl->Assign(array(
			'VDESCRIPTION'  => $description,
			'VREFERENCE'  	=> '-',//$reference,
      			'VCC_TYPE'   	=> $cc_type2,
      			'VCC_TYPE_REAL'   	=> $coa_beban2,
      			'VBANK_ACCOUNT' => $ac2,
      			'VBATCH' 	=> $btch2,
      			'VCASHIER' 	=> $chsr2,
	      		'DAYS'   	=> $dp->get_combo_option_date($d),
	      		'MONTHS' 	=> $dp->get_combo_option_month_long($m),
	      		'YEARS'  	=> $dp->get_combo_option_year($y,date('Y')-5,date('Y')+1),
	      		'HOURS'		=> $dp->get_combo_option_hour($h),
	      		'MINUTE'	=> $dp->get_combo_option_minute($mn),
	      		'DAYS2'  	=> $dp->get_combo_option_date($d2),
	      		'MONTHS2'	=> $dp->get_combo_option_month_long($m2),
	      		'YEARS2' 	=> $dp->get_combo_option_year($y2,date('Y')-5,date('Y')+1),
	     		'HOURS2'	=> $dp->get_combo_option_hour($h2),
	      		'MINUTE2'	=> $dp->get_combo_option_minute($mn2),

    		));

		if ($doctor!='')
			$addSql .=  " and b.pid = '$doctor'";
		
		if ($stat_pay == 1)
			$addSql .=  " AND COALESCE(COALESCE(a.amount, 0) - COALESCE(a.settled_amount, 0), 0) = 0";
		elseif ($stat_pay == 2)
			$addSql .=  " AND COALESCE(COALESCE(a.amount, 0) - COALESCE(a.settled_amount, 0), 0) <> 0";
		
		// pay_type=2 ===>> untuk pembayaran pake credit card
		$sql = "SELECT a.*, split_part(replace(description, ' Penjamin.', ''), ' ', 1)::text as pegawai_id FROM bill_patient_payment a ,person b
			WHERE a.pay_type=10 AND date(a.pay_date) BETWEEN '$start' AND '$end'  AND split_part(replace(description, ' Penjamin.', ''), ' ', 1)::integer = b.pid {$addSql}
		";		
/*		if($btch!="")
			$sql.= " AND batch_num = '$btch' ";
		if($auth!="")
			$sql.= " AND auth_num = '$auth' ";
		if($cc_type!="")
			#$sql.= " AND company_id = $cc_type ";
			$sql.= " AND assurance_id = $cc_type ";					if($ccnumber!="")
			$sql.= " AND cc_number LIKE '%$ccnumber%'";			
*/		/*if($reference!="")
			$sql.= " AND reference = $reference ";
		if($ac!="")
			$sql.= " AND coaid_settled = $ac ";
		if($chsr!="")
			$sql.= " AND create_id = $chsr ";*/				
			
		$sql.="ORDER BY date(pay_date)";
		#echo $sql;
		$rs = $base->dbQuery($sql);			
		if($rs->EOF)
			$tpl->assign('row',"");
		$number=1;
		$disp1="none";
		$disp2="";
		while(!$rs->EOF){
			$sisa = $rs->fields['amount']-$rs->fields['settled_amount'];
			if($sisa==0) $dsb="disabled";
			else $dsb="";			
			if($disp1!=$disp2)
				$disp2="none";
			else
				$disp2="yes";
				
			
				
			$sql = "SELECT name_real FROM person WHERE pid='".$rs->fields['pegawai_id']."'";
			$name_real = $base->dbGetOne($sql);			
		
			# AMBIL COAID YANG DIPAKE PAYMENT DITANGGU DOKTER / KARYAWAN

			$coaid_tanggungan = $rs->fields['coaid'];


			$tpl->assignDynamic('row',array(
				'DISP' 		=> $disp2,
				'VCOAID_TANGGUNG'=> $coaid_tanggungan,
				'NO' 		=> $number,
				'PAY_ID' 	=> $rs->fields['bpayid'],
				'ID' 		=> $rs->fields['bpayid'],
				'VCARDNO' 	=> $rs->fields['cc_number'],
				'VPAYMENT_DATE' => $rs->fields['pay_date'],
				'VBATCH_NO' 	=> $rs->fields['batch_num'],
				'VAUTH_NO' 	=> $rs->fields['auth_num'],
				'VNAMA' 	=> $name_real,
				'VRECEIPT_TYPE' => "OR", 
				'VRECEIPT_NO' 	=> $rs->fields['bpayid'],
				'VCARD_AMOUNT' 	=> $this->format_money($base,$rs->fields['amount']),
				'VAMT_PAID' 	=> $this->format_money($base,$rs->fields['settled_amount']),
				'VAMOUNT' 	=> $this->format_money($base,$sisa),
				'VAMOUNT_ADJUST' 	=> $this->format_money($base,$rs->fields['settled_adjust']),
				'DISABLE' 	=> $dsb,
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
			$number++;
			$disp2=$disp1;
		}

		$tpl->assign(array(
    		'CC_REFERENCE'=>$base->getLang('Proses Kartu Kredit'),
			'Perioda_Tanggal'=>$base->getLang('Periode'),
			'DOCTOR'=>$base->getLang('Dokter/Pegawai'),
			'Sampai'=>$base->getLang('<b>s/d</b>'),
			'TITLE'=>$base->getLang('Tambah Settlement Piutang Pegawai'),
			'Proses'=>$base->getLang('Proses'),
			'Lihat'=>$base->getLang('Lihat'),			
			'Batch_No'=>$base->getLang('Batch No.'),
			'Auth_No'=>$base->getLang('Auth No.'),
			'CC_Type'=>$base->getLang('Tipe Kartu Kredit'),
			'CC_Number'=>$base->getLang('Nomor Kartu Kredit'),
			'CC_Type_REAL'=>'C O A ',// . $base->getLang('Tipe Kartu Kredit'),
			'Reference'=>$base->getLang('Referensi'),
			'Bank_Account'=>$base->getLang('Bank Akun'),			
			'Description'=>$base->getLang('Keterangan'),
			'Nama_Pegawai'=>$base->getLang('Nama'),
			'Paid'=>$base->getLang('Bayar'),
			'Card_No.'=>$base->getLang('No. Kartu'),
			'Payment_Date'=>$base->getLang('Tanggal Pembayaran'),
			'Receipt_Type'=>$base->getLang('Tipe Kwitansi'),
			'Receipt_No'=>$base->getLang('No. Kwitansi'),
			'Card_Amount'=>$base->getLang('Jumlah'),
			'Amt_Paid'=>$base->getLang('Jumlah Pembayaran'),
			'Outstanding Amount'=>$base->getLang('Sisa Jumlah Piutang'),
			'CC_PAYMENT_LIST'=>$base->getLang('Daftar Pembayaran Kartu Kredit'),
			'STAT_PAY'=>$base->getLang('Status Pembayaran'),			
			'SID'=>MYSID,
		));

		$this->tpl=$tpl; 
	}/*}}}*/
	
	function sub_piutang_pegawai_payment_list_old_asli($base){		/*{{{*/
		#print_r($this->Q);
		//$base->db->debug = true;
		#$base->db->beginTrans();
		$tpl = $base->_get_tpl('piutang_pegawai_payment_list.html');
		$tpl->defineDynamicBlock('row');
		$dp= new dateparse;
	    	$d = $this->get_var('d',date('d'));
	    	$m = $this->get_var('m',date('m'));
	    	$y = $this->get_var('y',date('Y'));
	    	$h = $this->get_var('h',date('h'));
	    	$mn = $this->get_var('mn',date('i'));
	    	$d2= $this->get_var('d2',date('d'));
	    	$m2= $this->get_var('m2',date('m'));
	    	$y2= $this->get_var('y2',date('Y'));
	    	$h2 = $this->get_var('h2',date('h'));
	    	$mn2 = $this->get_var('mn2',date('i'));

	    	$reference= $this->get_var('reference');
	    	$cc_type= $this->get_var('cc_type');
				$coa_beban= $this->get_var('coa_beban');
				//die($coa_beban."yahya");
				
	    	$ac= $this->get_var('ac');
	    	$btch= $this->get_var('btch');
	    	$chsr= $this->get_var('chsr');
	    	$description= $this->get_var('description');
	    	$auth= $this->get_var('auth');
		$ccnumber = $this->get_var('ccnumber');		

		$start=$d."-".$m."-".$y." ".$h.":".$mn.":00";
		$end=$d2."-".$m2."-".$y2." ".$h2.":".$mn2.":00";
		$start2=$y."-".$m."-".$d." ".$h.":".$mn.":00";
		$end2=$y2."-".$m2."-".$d2." ".$h2.":".$mn2.":00";	
		
		// PROSES UPDATE
		if($this->get_var('act')=="edit"){
      //print_r($this->Q);exit;
			$nilai_disc = str_replace(',','.',str_replace(".","",$this->get_var('mydisc')));
			$nilai_total = str_replace(',','.',str_replace(".","",$this->get_var('mytotal')));
      		$tgl = $this->get_var('tgl',date('d-m-Y'));
      		$tgl = $dp->iddate2isodate($tgl);

      $sqla = array();
      $sqla[] = "INSERT INTO gl_trans (glstatus,gttid,trans_date,description,modify_id,create_id) VALUES (4,61,'{$tgl}','Settlement Piutang Pegawai',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.")";
      
      $totbank = 0;
//			echo $coa_beban; die();
			$coaid_beban = @intval($coa_beban);
			//die();
      $coaid_piutang_pegawai = 4323;

      $has_updates = false;
			foreach($this->Q as $row => $data_item)
      {
				if(substr($row,0,5)=="value")
        {
					$key = substr($row,5);
					$nilai = str_replace(',','.',str_replace(".","",$data_item));
					$record['settled_amount']=$nilai;
          $totbank += $nilai;
					$record['reference']=$this->Q['reference'];
					$record['date_settled']=$tgl;
					//$record['company_id']=$this->Q['cc_type_real'];
					$record['modify_id']=$_SESSION['userdata']->pid;
					$record['modify_time']=date('Y-m-d H:i:s');
         	$record['settled_adjust'] = ($nilai/$nilai_total) * $nilai_disc;
					
					$record['coaid_settled'] = $coaid_beban;
					$sql = "SELECT * FROM bill_patient_payment WHERE COALESCE(settled_amount,0)<>COALESCE(amount,0) AND bpayid=".$key;
					$rs_rec = $base->dbQuery($sql);
          if ($rs_rec->EOF)
          {
            continue;
          }
          $has_updates = true;

					$sqlu = $base->db->getUpdateSql($rs_rec,$record);					
          			//die('TEST: '.$sqlu);
          $sqla[] = $sqlu;
					//$excute = $base->dbQuery($sqlu);

          if ($nilai < 0)
          {
            $credit = 0;$debit = abs($nilai);
          }
          else
          {
            $credit = $nilai;$debit = 0;
          }
          //insert detail
          $sqla[] = "INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,create_id,modify_id,reff_id,trans_date) VALUES (CURRVAL('gl_trans_gltid_seq'),$coaid_piutang_pegawai,$debit,$credit,'Settlement Piutang Pegawai #',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",{$rs_rec->fields['bpayid']},'$tgl')";
          
				}
			}


      //debet piutang
      $bank_amount = intval($totbank - $nilai_disc);
      $sqla[] = "INSERT INTO gl_transdetail (gltid,coaid,debet,credit,detailnote,create_id,modify_id,trans_date)
              VALUES (CURRVAL('gl_trans_gltid_seq'),$coaid_beban,$bank_amount,0,'Settlement Piutang Pegawai #',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",'$tgl')";

      $sqla[] = "UPDATE gl_trans SET is_posted='t' WHERE gltid=CURRVAL('gl_trans_gltid_seq')";

      //print_r($sqla);exit;

      if ($has_updates)
      {
        $ret = $base->array_trans_execute($sqla);
        if ($ret != '') //error
        {
          echo "<h1>ERROR</h1> <b>$ret</b>";
        }
      }
		}		
		//$base->db->debug = true;
		$sql = "SELECT a.coaname, a.coaid FROM gl_coa a
			WHERE a.coaid IN (4889,4608,4602,4622)";
		$rs_coa_beban = $base->dbquery($sql);
		$coa_beban2 = $rs_coa_beban->getMenu2('coa_beban',$this->get_var('coa_beban'),true,false,0,'class="textbox" id="coa_beban"');
		
		$sql = "SELECT coacode ||' '||coaname AS account, coaid
			from gl_coa WHERE default_account='B_ASSET_ACCT'
		";
		$rs_ac = $base->dbquery($sql);
		$ac2 = $rs_ac->getMenu2('ac',$this->get_var('ac'),false,false,0,'class="textbox"');
		
		$sql = "SELECT batch_num FROM bill_patient_payment 
			WHERE date(pay_date) BETWEEN '$start2' AND '$end2'
			GROUP by batch_num
		";
		$rs_btch = $base->dbquery($sql);
		$btch2 = $rs_btch->getMenu2('btch',$this->get_var('btch'),true,false,0,'class="textbox"');
		
		$sql = "SELECT a.name_real FROM person a, bill_patient_payment b 
			WHERE a.pid=b.create_id AND date(b.pay_date) BETWEEN '$start2' AND '$end2'
			GROUP by a.name_real";
		$rs_chsr = $base->dbquery($sql);
		$chsr2 = $rs_chsr->getMenu2('chsr',$this->get_var('chsr'),true,false,0,'class="textbox"');
		
		$dp = new dateparse;
		$tpl->assign(array(
	      		'TGL' 		=> date('d-m-Y'),
	      		'TGL1' 		=> $dp->isodate2string($start),
	      		'TGL2' 		=> $dp->isodate2string($end),	      		
			'D'      	=> $d,
	      		'M'      	=> $m,
	      		'Y'      	=> $y,
	      		'D2'     	=> $d2,
	      		'M2'     	=> $m2,
	      		'Y2'     	=> $y2,
	      		'DESCRIPTION'  	=> $description,
			'REFERENCE'  	=> $reference,
      			'CC_TYPE'   	=> $cc_type,
      			'COA_BEBAN'   	=> $coa_beban,
      			'AC' 		=> $ac,
      			'BATCH' 	=> $btch,
      			'BTCH' 		=> $btch,
      			'AUTH' 		=> $auth,
      			'CASHIER' 	=> $chsr,
      		));
      		
		$tpl->Assign(array(
			'VDESCRIPTION'  => $description,
			'VREFERENCE'  	=> '-',//$reference,
      			'VCC_TYPE'   	=> $cc_type2,
      			'VCC_TYPE_REAL'   	=> $coa_beban2,
      			'VBANK_ACCOUNT' => $ac2,
      			'VBATCH' 	=> $btch2,
      			'VCASHIER' 	=> $chsr2,
	      		'DAYS'   	=> $dp->get_combo_option_date($d),
	      		'MONTHS' 	=> $dp->get_combo_option_month_long($m),
	      		'YEARS'  	=> $dp->get_combo_option_year($y,date('Y')-5,date('Y')+1),
	      		'HOURS'		=> $dp->get_combo_option_hour($h),
	      		'MINUTE'	=> $dp->get_combo_option_minute($mn),
	      		'DAYS2'  	=> $dp->get_combo_option_date($d2),
	      		'MONTHS2'	=> $dp->get_combo_option_month_long($m2),
	      		'YEARS2' 	=> $dp->get_combo_option_year($y2,date('Y')-5,date('Y')+1),
	     		'HOURS2'	=> $dp->get_combo_option_hour($h2),
	      		'MINUTE2'	=> $dp->get_combo_option_minute($mn2),

    		));
    		$tpl->assign(array(
    			'CC_REFERENCE'=>$base->getLang('Proses Kartu Kredit'),
			'Perioda_Tanggal'=>$base->getLang('Perioda Tanggal'),
			'Sampai'=>$base->getLang('Sampai'),
			'Proses'=>$base->getLang('Proses'),
			'Lihat'=>$base->getLang('Lihat'),			
			'Batch_No'=>$base->getLang('Batch No.'),
			'Auth_No'=>$base->getLang('Auth No.'),
			'CC_Type'=>$base->getLang('Tipe Kartu Kredit'),
			'CC_Number'=>$base->getLang('Nomor Kartu Kredit'),
			'CC_Type_REAL'=>'C O A ',// . $base->getLang('Tipe Kartu Kredit'),
			'Reference'=>$base->getLang('Referensi'),
			'Bank_Account'=>$base->getLang('Bank Akun'),			
			'Description'=>$base->getLang('Keterangan'),
			'Nama_Pegawai'=>$base->getLang('Nama'),
			'Paid'=>$base->getLang('Bayar'),
			'Card_No.'=>$base->getLang('No. Kartu'),
			'Payment_Date'=>$base->getLang('Tanggal Pembayaran'),
			'Receipt_Type'=>$base->getLang('Tipe Kwitansi'),
			'Receipt_No'=>$base->getLang('No. Kwitansi'),
			'Card_Amount'=>$base->getLang('Jumlah'),
			'Amt_Paid'=>$base->getLang('Jumlah Pembayaran'),
			'Outstanding Amount'=>$base->getLang('Sisa Jumlah Piutang'),
			'CC_PAYMENT_LIST'=>$base->getLang('Daftar Pembayaran Kartu Kredit'),			
			'SID'=>MYSID,
		));
		
		
		// pay_type=2 ===>> untuk pembayaran pake credit card
		$sql = "SELECT a.*, split_part(replace(description, ' Penjamin.', ''), ' ', 1)::text as pegawai_id FROM bill_patient_payment a
			WHERE a.pay_type=10 AND date(a.pay_date) BETWEEN '$start' AND '$end'
		";		
/*		if($btch!="")
			$sql.= " AND batch_num = '$btch' ";
		if($auth!="")
			$sql.= " AND auth_num = '$auth' ";
		if($cc_type!="")
			#$sql.= " AND company_id = $cc_type ";
			$sql.= " AND assurance_id = $cc_type ";					if($ccnumber!="")
			$sql.= " AND cc_number LIKE '%$ccnumber%'";			
*/		/*if($reference!="")
			$sql.= " AND reference = $reference ";
		if($ac!="")
			$sql.= " AND coaid_settled = $ac ";
		if($chsr!="")
			$sql.= " AND create_id = $chsr ";*/				
			
		$sql.="ORDER BY date(pay_date)";
		#echo $sql;
		$rs = $base->dbQuery($sql);			
		if($rs->EOF)
			$tpl->assign('row',"");
		$number=1;
		$disp1="none";
		$disp2="";
		while(!$rs->EOF){
			$sisa = $rs->fields['amount']-$rs->fields['settled_amount'];
			if($sisa==0) $dsb="disabled";
			else $dsb="";			
			if($disp1!=$disp2)
				$disp2="none";
			else
				$disp2="yes";
				
			$sql = "SELECT name_real FROM person WHERE pid='".$rs->fields['pegawai_id']."'";
			$name_real = $base->dbGetOne($sql);			
		
			$tpl->assignDynamic('row',array(
				'DISP' 		=> $disp2,
				'NO' 		=> $number,
				'PAY_ID' 	=> $rs->fields['bpayid'],
				'ID' 		=> $rs->fields['bpayid'],
				'VCARDNO' 	=> $rs->fields['cc_number'],
				'VPAYMENT_DATE' => $rs->fields['pay_date'],
				'VBATCH_NO' 	=> $rs->fields['batch_num'],
				'VAUTH_NO' 	=> $rs->fields['auth_num'],
				'VNAMA' 	=> $name_real,
				'VRECEIPT_TYPE' => "OR", 
				'VRECEIPT_NO' 	=> $rs->fields['bpayid'],
				'VCARD_AMOUNT' 	=> $this->format_money($base,$rs->fields['amount']),
				'VAMT_PAID' 	=> $this->format_money($base,$rs->fields['settled_amount']),
				'VAMOUNT' 	=> $this->format_money($base,$sisa),
				'VAMOUNT_ADJUST' 	=> $this->format_money($base,$rs->fields['settled_adjust']),
				'DISABLE' 	=> $dsb,
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
			$number++;
			$disp2=$disp1;
		}					
		$this->tpl=$tpl; 
	}/*}}}*/
	
	function sub_cancel_settlement_credit_card($base)
	{
			//$base->db->debug = true; # DEBUG

			$gltid = $this->get_var('gltid');

			$sql = "SELECT b.reff_id as bpayid
							FROM gl_trans a, gl_transdetail b
							WHERE a.gltid = b.gltid AND b.reff_id IS NOT NULL AND a.gltid = $gltid";
			$rs = $base->dbQuery($sql);
			
			$base->kcfg['soft_error'] = true;
    		$base->db->beginTrans();

			$ok = true; $rec = array();
			if(!$rs->EOF) while(!$rs->EOF) 
			{
				if($rs->fields['bpayid'] > 0) // untuk payment biasa
				{
					$rec['settled_amount']='null';
					$rec['reference']='null';
					$rec['date_settled']='null';
					$rec['company_id']='null';
					$rec['modify_id']=$_SESSION['userdata']->pid;
					$rec['modify_time']=date('Y-m-d H:i:s');
					$rec['settled_adjust'] = 'null';
					$rec['coaid_settled'] = 'null';
								
					$sqd = "SELECT * FROM bill_patient_payment WHERE bpayid = " . $rs->fields['bpayid'];
					$rd = $base->dbQuery($sqd);
				}
				elseif ($rs->fields['bpayid'] < 0)  //untuk transaksi kasir
				{
					$tkid = $rs->fields['bpayid'] * -1;

					$rec['total_paid_cc'] = 'null';
					$rec['is_processed_cc'] = 'f';
					$rec['is_done_settle_cc'] = 'f';

					$sqd = "SELECT * FROM transaksi_kasir WHERE tkid = " . $tkid;
					$rd = $base->dbQuery($sqd);
				}

				$sqlu = $base->db->getUpdateSql($rd, $rec);
				if($ok) $ok = $base->dbQuery($sqlu);
				else break;
				
				$rs->moveNext();
			}
			
			# REFRESH JOURNAL			
			if($ok) {
				$sqlu = "SELECT reverse_journal_by_gltid($gltid);";
				$ok = $base->dbQuery($sqlu);
			}
			
			/* ----------------------------- DEBUG ------------------------------*/
			if($base->db->debug)
			{
				$base->db->rollBacktrans();
				die('******************************* DEBUG ***************************************');
			}
			/* ----------------------------- DEBUG ------------------------------*/
			
			if ($ok)
				$base->db->CommitTrans();
			else 
				$base->db->RollbackTrans();
			$base->kcfg['soft_error'] = false;
			
			die('<script language="javascript">
								window.location.replace(\'?mod=cc_process&cmd=list_settlement&'.MYSID.'\');
						</script>');
	}



  function sub_list_settlement ($base)/*{{{*/
  {
		if($this->S['userdata']->pid==1)$base->db->debug=true;
	$startdate 		 = $this->get_var('startdate',date('d-m-Y'));
	$enddate		 = $this->get_var('enddate',date('d-m-Y'));
	$bank			 = trim(strtoupper($this->get_var('bank')));
	$trans			 = trim($this->get_var('trans'));
    $show			 = $this->get_var('show');
    $is_rekap		 = $this->get_var('is_rekap','f');
	
    $is_excel		 = $this->get_var('is_excel','f');
	
	if ($is_excel == 't') 
	{
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=settlement_list_excel.'.xls);
		$tpl=$base->_get_tpl('settlement_list_excel.html');
		
		$filename = $base->kcfg['basedir']."/images/style.css";
		$fd 			= fopen ($filename, "r");
		$css 			= fread ($fd, filesize ($filename));
		fclose ($fd);
		
		$tpl->assign('STYLE.CSS'	, $css);
	}
	else
    	$tpl = $base->_get_tpl('settlement_list.html');
	
    $tpl->defineDynamicBlock(array('row'));

    $bank = str_replace('|', '&', $bank);
	
	if ($bank !=""){$addbank	= "AND UPPER(c.coaname) like '%$bank%' ";}
	if ($trans !=""){$addtrans	= "AND gaa.glcode = '$trans' ";}
	
	$tmptgl = explode("-",$startdate);
	$tglawal = $tmptgl[2].'-'.$tmptgl[1].'-'.$tmptgl[0];
	$tmptgl = explode("-",$enddate);
	$tglakhir = $tmptgl[2].'-'.$tmptgl[1].'-'.$tmptgl[0];
	
    if($show=='t'){
	$sql	= "SELECT gaa.gltid, DATE(gaa.trans_date) as trans_date,
						gaa.glcode,
						c.coaname,
						SUM(b.debet-b.credit) AS amount,
						get_list_status('list_ap',4,'?mod=accounting&cmd=detail_jurnal&__submenu=1&gltid='||gaa.gltid||'&TMV3X1=fdd7698761cb74b4102e57a4aa2bc66e') as mystat
        FROM v_gl_trans gaa, gl_transdetail b, gl_coa c 
        WHERE  gaa.gttid=16 AND gaa.gltid=b.gltid AND b.coaid=c.coaid
				AND DATE(gaa.trans_date) BETWEEN DATE('$tglawal') AND DATE('$tglakhir')
				AND (c.coacode LIKE '1010102%' OR c.coacode LIKE '112%') 
				$addbank $addtrans
        GROUP BY gaa.gltid, b.coaid,gaa.glcode,c.coaname,gaa.gltid,DATE(gaa.trans_date)
        ORDER BY DATE(gaa.trans_date) DESC
       	";
	
	if($is_rekap=='t')
	{
		$sql = "SELECT aa.coaname, SUM(amount) as amount
				FROM (".$sql.") aa
				GROUP BY aa.coaname";
	}
	
	// echo "<pre>".$sql."</pre>";	
	if(!empty($this->P))  $arr=$this->P;
	else if(!empty($this->Q)) $arr=$this->Q;
	
	foreach($arr as $k => $v)
	{
	  if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v."&cmd=list_settlement";
	}
	$link .= $add_link;

	global $QUERY_STRING;
	$QUERY_STRING = $link;  
	  
	$p = new TeraNavbar($base,'row');
	$p->show_page_num = false;
	if ($this->get_var('is_excel') == 't')
	{
	  $rs = $base->dbquery($sql); //ngga ada paging
	}
	else
	{
	  $rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
	}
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

	if ($rs->recordCount()<1)
	{
	  $tpl->assign('row','<tr><td colspan="11" align="center">'.$base->getLang('Data tidak ditemukan').'</td></tr>');
	}

	$no=1*$arr['row']*$base->kcfg['maxnum'];

		$coaid_hutang_lainlain = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'coaid_hutang_lainlain'");
		$coaid_hutang_lainlain = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE allow_post='t' AND coaid = $coaid_hutang_lainlain");
    while (!$rs->EOF)
    {
		// detail
		$detail = '';
		if($is_rekap=='dt')
		{
			$sqldetail = "SELECT a.detailnote, (a.credit-a.debet) as amount, a.dccid, a.coaid
							FROM gl_transdetail a 
							WHERE (a.reff_id IS NOT NULL or a.dccid IS NOT NULL  OR a.coaid = $coaid_hutang_lainlain) AND a.gltid = ".$rs->fields['gltid']."
							ORDER BY a.dccid";
			$rsdetail = $base->dbquery($sqldetail);
			$subno = 0;
			while(!$rsdetail->EOF)
			{
				if($rsdetail->fields['dccid']!='' || $rsdetail->fields['coaid'] == $coaid_hutang_lainlain) 
					$ket = ' - '.$base->dbgetone("SELECT coaname FROM gl_coa WHERE coaid = ".$rsdetail->fields['coaid']);
				else
					$ket = "";
					
				$detail .= "<tr>
								<td></td>
								<td align='right'>".(++$subno).".</td>
								<td colspan='2'>".$rsdetail->fields['detailnote'].$ket."</td>
								<td align='right'>".(($is_excel == 't') ? $rsdetail->fields['amount'] : $this->format_money($base,$rsdetail->fields['amount']))."</td>
								<td></td>

								</td>
						   </tr>";
				$rsdetail->movenext();
			}
		}
		
        $tpl->assignDynamic('row',array(
              'VNO'         			=> ++$no,
			  'LABEL'					=> ($is_rekap=='dt') ? 'green' : '',
              'VBANK'         			=> $rs->fields['coaname'],
              'VTRANS'         			=> $rs->fields['glcode'],
              'VDATE'         			=> $rs->fields['trans_date'],
              'VSTAT'         			=> $rs->fields['mystat'],
              'VBANK#'         			=> ($is_excel == 't') ? $rs->fields['amount'] : $this->format_money($base,$rs->fields['amount']),
			  'DETAIL'					=> $detail,
        ));
        
        $tpl->parseConcatDynamic('row');
        $rs->movenext();
    }
    }else{
        $tpl->assign('row','<tr><td colspan="11" align="center">'.$base->getLang('Klik tampil !').'</td></tr>');
        $tpl->assign('PREVNEXT','');
	}//end 
    
	$sql = "SELECT c.coaname, REPLACE (c.coaname, '&', '|') AS coaname -- c.coaname
			FROM insurance_firm a, firm_type b, gl_coa c
			WHERE a.ftid = b.ftid AND b.is_cc = TRUE AND a.coaid_bank = c.coaid
			ORDER BY c.coaname";
	$rs_cc = $base->dbquery($sql);
	$cmbbank = $rs_cc->getMenu2('bank',$this->get_var('bank'),true,false,0,'class="textbox"');
	
	$tpl->Assign(array(
      'TITLE' 			=> $base->getLang('Daftar Penyelesaian Transaksi Kartu Kredit'),
      'NO'	 			=> $base->getLang('NO'),
      'BANK#'	 		=> $base->getLang('Nominal'),
      'STATUS' 			=> $base->getLang('Status'),
      'DATE' 			=> $base->getLang('DATE'),
      'BANK' 			=> $base->getLang('Bank'),
      'TRANS' 			=> $base->getLang('No. Transaksi'),
      'PERIODA'			=> $base->getLang('Periode'),
      'Tampil'			=> $base->getLang('Tampil'),
      'BANKVALUE'		=> $this->get_var('bank'),
      'TRANSVALUE'		=> $this->get_var('trans'),
	  'CMBBANK'			=> $cmbbank,
	  'TGLS'			=> $startdate,
	  'TGLE'			=> $enddate,
	  'CHKREKAP'		=> ($is_rekap=='t') ? 'checked' : '',
	  'CHKDETAIL'		=> ($is_rekap=='f') ? 'checked' : '',
	  'CHKDETAILTRANS'	=> ($is_rekap=='dt') ? 'checked' : '',
      'ACTION'			=> "?mod=cc_process&cmd=list_settlement&".MYSID,
	  'ACTIONEXCEL'		=> "?mod=cc_process_nomenu&cmd=list_settlement&".MYSID,
      'SID' 			=> MYSID,
	));
    $this->tpl = $tpl;

  }


  function sub_list_settlement_jadul ($base)/*{{{*/
  {
    loadclass('modules.autogen');
    $tpl = $base->_get_tpl('one_var.html');
    $urladd = "?mod=accounting&cmd=detail_jurnal&__submenu=1&gltid=";
    $key = strtolower($this->get_var('key'));

    //$tpl->Assign('ONE',"<form id=x name=x><input type=button class=buttons onClick=\"location.replace('?mod=cc_process&cmd=cc_payment_list&".MYSID."')\" value=\"Add Credit Card Settlement\"></form><br>");
    $tpl->Assign('ONE',"");
    $tpl->parseConcat();

    $sql = "SELECT DATE(gaa.trans_date) as trans_date,
        gaa.glcode,
        c.coaname,
        SUM(b.debet-b.credit) AS amount,
        get_list_status('list_ap',4,'{$urladd}'||gaa.gltid||'&".MYSID."') as mystat

        FROM v_gl_trans gaa, gl_transdetail b, gl_coa c 
        WHERE  gaa.gttid=16 AND gaa.gltid=b.gltid AND b.coaid=c.coaid
        AND c.coacode LIKE '111%' {OWHERE}
        GROUP BY b.coaid,gaa.glcode,c.coaname,gaa.gltid,DATE(gaa.trans_date)
        ORDER BY DATE(gaa.trans_date) DESC";
    //echo "$sql";
    //hack: set global values for autogen
    $ag = new autogen($base,'dummy');
    $ag->sub_preprocess($base,'list_ap','list');
    //hack: replace sql from us
    $ag->modval['list']['title'] = 'List Credit Card Settlements';
    $ag->modval['list']['sql'] = $sql;
    $ag->modval['list']['orderby'] = "f[coaname]=y";
    $ag->modval['list']['gridHeader'] = "f[]=Date&f[]=Trans#&f[]=Bank#&f[]=Amount to Bank&f[]=Status";
    $ag->modval['list']['search_fields'] = "f[c.coaname]=Bank&f[DATE(gaa.trans_date)]=Date&f[gaa.glcode]=Trans#&";
     $ag->modval['list']['export_xls'] = 'y';
     $ag->modval['list']['format_money_cols'] = "f[3]=y";
    //$ag->modval['list']['filter_fields'] = "f[mystatus@eq@2]=Not Processed&f[mystatus@eq@3]=Tobe Approved by Manajer&f[mystatus@eq@1]=Rejected&f[mystatus@eq@4]=Tobe Approved by VP/PresDir&f[mystatus@neq@-1]=ALL";


    $ag->do_list($base);
    $tpl->assign('ONE',$ag->tpl,'template');$tpl->parseConcat();
    /*

    $tpl->Assign('ONE','<br><table border="0" cellpadding="0" cellspacing="0" width="100%"><tr>
        <td width="100%" align="left" valign="middle" style="border: none;" ><div style="padding: 5px; border: 1px solid #ccc;">Legend :
        <img src="images/mark2.gif" width="16" height="16" align="absmiddle"> Not Processed&nbsp;&nbsp;
        <img src="images/mark3.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Tobe Approved by Manajer&nbsp;&nbsp;
        <img src="images/mark1.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Rejected&nbsp;&nbsp;
        <img src="images/mark4.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Approved&nbsp;&nbsp;
        </td></tr></table>');
    $tpl->parseConcat();
    */
    $this->tpl = $tpl;


  }/*}}}*/
	
	
	function sub_list_piutang_pegawai_settled_lama ($base)/*{{{*/
  {
    loadclass('modules.autogen');
    $tpl = $base->_get_tpl('one_var.html');
    $urladd = "?mod=accounting&cmd=detail_jurnal&__submenu=1&gltid=";
    $key = strtolower($this->get_var('key'));

    //$tpl->Assign('ONE',"<form id=x name=x><input type=button class=buttons onClick=\"location.replace('?mod=cc_process&cmd=cc_payment_list&".MYSID."')\" value=\"Add Credit Card Settlement\"></form><br>");
    $tpl->Assign('ONE',"");
    $tpl->parseConcat();

    $sql = "SELECT DATE(gaa.trans_date) as trans_date,
        gaa.glcode,
        c.coaname,
        SUM(b.credit-b.debet) AS amount,
        get_list_status('list_ap',4,'{$urladd}'||gaa.gltid||'&".MYSID."') as mystat

        FROM v_gl_trans gaa, gl_transdetail b, gl_coa c 
        WHERE  gaa.gttid=61 AND gaa.gltid=b.gltid AND b.coaid=c.coaid
        AND c.coacode LIKE '11512%' {OWHERE}
        GROUP BY b.coaid,gaa.glcode,c.coaname,gaa.gltid,DATE(gaa.trans_date)
        ORDER BY DATE(gaa.trans_date) DESC";
    echo "<pre>$sql</pre>";
    //hack: set global values for autogen
    $ag = new autogen($base,'dummy');
    $ag->sub_preprocess($base,'list_ap','list');
    //hack: replace sql from us
    $ag->modval['list']['title'] = 'List Piutang Pegawai Settlements';
    $ag->modval['list']['sql'] = $sql;
    $ag->modval['list']['orderby'] = "f[coaname]=y";
    $ag->modval['list']['gridHeader'] = "f[]=Date&f[]=Trans#&f[]=#&f[]=Amount to Expense&f[]=Status";
    $ag->modval['list']['search_fields'] = "f[DATE(gaa.trans_date)]=Date&f[gaa.glcode]=Trans#&";
     $ag->modval['list']['export_xls'] = 'y';
     $ag->modval['list']['format_money_cols'] = "f[3]=y";
    //$ag->modval['list']['filter_fields'] = "f[mystatus@eq@2]=Not Processed&f[mystatus@eq@3]=Tobe Approved by Manajer&f[mystatus@eq@1]=Rejected&f[mystatus@eq@4]=Tobe Approved by VP/PresDir&f[mystatus@neq@-1]=ALL";


    $ag->do_list($base);
    $tpl->assign('ONE',$ag->tpl,'template');$tpl->parseConcat();
    /*

    $tpl->Assign('ONE','<br><table border="0" cellpadding="0" cellspacing="0" width="100%"><tr>
        <td width="100%" align="left" valign="middle" style="border: none;" ><div style="padding: 5px; border: 1px solid #ccc;">Legend :
        <img src="images/mark2.gif" width="16" height="16" align="absmiddle"> Not Processed&nbsp;&nbsp;
        <img src="images/mark3.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Tobe Approved by Manajer&nbsp;&nbsp;
        <img src="images/mark1.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Rejected&nbsp;&nbsp;
        <img src="images/mark4.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Approved&nbsp;&nbsp;
        </td></tr></table>');
    $tpl->parseConcat();
    */
    $this->tpl = $tpl;


  }/*}}}*/
  
  function sub_list_piutang_pegawai_settled ($base)/*{{{*/
  {
    /*loadclass('modules.autogen');
    $tpl = $base->_get_tpl('one_var.html');
    $urladd = "?mod=accounting&cmd=detail_jurnal&__submenu=1&gltid=";
    $key = strtolower($this->get_var('key'));*/
		// if($this->S['userdata']->pid==1)$base->db->debug=true;
		$is_print = $this->get_var('is_print') == 't';
		$is_excel = $this->get_var('is_excel') == 't';

		if ($is_print || $is_excel) {
			$tpl = $base->_get_tpl('daftar_piutang_pegawai_settled_prn.html');
			if ($is_excel) {
				header('content-type: application/vnd.ms-excel');
				header('Content-Disposition: attachment; filename=daftar_piutang_pegawai_settled.xls');
				$this->no_format_money = true;

				$tpl->defineDynamicBlock(array('XLSHIDE', 'XLSHIDE_2'));
				$tpl->assign('XLSHIDE', '');
				$tpl->assign('XLSHIDE_2', '');
			}
			$this->info_rs($base, $tpl);
		} else {
			$tpl = $base->_get_tpl('daftar_piutang_pegawai_settled.html');
		}
		$dp = new dateparse;
	
		//$this->tpl =& $tpl;
		$tgl1 	= $this->get_var('tgl1', date('d-m-Y'));
		$tgl2	= $this->get_var('tgl2', date('d-m-Y'));
		$trans = $this->get_var('trans');
		$tpl->defineDynamicBlock(array('row'));
    //$tpl->Assign('ONE',"<form id=x name=x><input type=button class=buttons onClick=\"location.replace('?mod=cc_process&cmd=cc_payment_list&".MYSID."')\" value=\"Add Credit Card Settlement\"></form><br>");

		$sq_p = "SELECT DISTINCT name_real,pid from person where is_nurse is true OR is_emp is true OR is_doctor is true GROUP BY name_real,pid ORDER BY name_real";
		$rp  = $base->dbQuery($sq_p);
		$combo_pegawai = $rp->getMenu2('pegawai_id',$this->get_var('pegawai_id'),true,false,0,"class='texboxt'");

   $tpl->assign(array(
					'tgl_awal'				=> $base->getLang("Periode"),
					'tgl_akhir'				=> $base->getLang("Tgl. Akhir"),
					'combo_pegawai'			=> $combo_pegawai,
					
					'LEGEND'				=>  '<img src="images/mark1.gif" width="16" height="16" align="absmiddle"> Not Processed&nbsp;&nbsp;
					                            <img src="images/mark4.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Processed&nbsp;&nbsp;',
					'TRANS'			=> $base->getLang("No. Transaksi"),
					'TITLE'     	=> $base->getLang("Daftar Penyelesaian Piutang Pegawai"),
					'tgl1'      	=> $tgl1,
					'reff'      	=> $reff,
					'tgl2'      	=> $tgl2,
					'suplieur'		=> $suplieur,
					'trans'			=> $trans,
					'no_invoice'	=> $no_invoice,
					'per'			=> $per,
					'SID'			=> MYSID,
					
				));
				
				if(!empty($this->P))  
					$arr=$this->P;
			else if(!empty($this->Q)) 
					$arr=$this->Q;
	if ($trans!='')
	$addSql .= $trans ? " and lower(gaa.glcode) like '%".strtolower($trans)."%'" : "";
	

	if($this->get_var('pegawai_id')!='')
	{
		$addSql .= "AND (SELECT count(x.*) 
            		FROM bill_patient_payment x 
                    where x.bpayid in(SELECT y.reff_id 
                    						FROM gl_transdetail y 
                                            	where y.reff_id is not null 
                                                and y.gltid=gaa.gltid)
            	    AND split_part(replace(x.description, ' Penjamin.', ''), ' ', 1)::integer = '".$this->get_var('pegawai_id')."'
        		 ) > 0";
	}


    $sql1 = "SELECT DATE(gaa.trans_date) as trans_date,
        gaa.glcode,
        c.coaname,
        --SUM(b.credit-b.debet) AS amount,gaa.gltid
	SUM(b.debet-b.credit) AS amount,gaa.gltid
        --get_list_status('list_ap',4,'{$urladd}'||gaa.gltid||'&".MYSID."') as mystat

        FROM v_gl_trans gaa, gl_transdetail b, gl_coa c 
        WHERE  gaa.gttid=61 AND gaa.gltid=b.gltid AND b.coaid=c.coaid AND date (gaa.trans_date) >= '".$tgl1."' and date (gaa.trans_date) <= '".$tgl2."'
        	AND (c.is_ar_emp = 't' OR c.coacode = '111100' OR c.coaname LIKE 'BANK%') {$addSql}
        GROUP BY b.coaid,gaa.glcode,c.coaname,gaa.gltid,DATE(gaa.trans_date)
        ORDER BY DATE(gaa.trans_date) DESC";
   // echo "<pre>$sql1</pre>";
   $p = new TeraNavbar($base,'row');
            $p->show_page_num = true; //ngga ada nomor halaman biar querynya cepat ...
            if ($is_excel || $is_print)
            {
              $rs = $base->dbquery($sql1); //ngga ada paging
            }
            else
            {
              $rs = $p->Execute($sql1,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
            }
        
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
			
			
			if ($rs->EOF) 
        $tpl->assign('row',"<tr><td colspan='10'>".$base->getLang('Data tidak ditemukan')."</td></tr>");
		 $first = true;
		$no=1*$this->Q['row']*$base->kcfg['maxnum']*2;
		loadclass('dateparse');
		
		$no=1*$arr['row']*$base->kcfg['maxnum'];
		
			$dp = new dateparse;
			$i = 1;
			$first=true;
									
			$no=1*$arr['row']*$base->kcfg['maxnum'];
			while(!$rs->EOF)
    		{	
				
                            //<img src="images/mark4.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Processed&nbsp;&nbsp;
							
				if ($rs->fields['mystatus']=='4'){
				  $proses='';
				  $belum='none';
				}else {
					$proses='none';
					$belum='';
				}
		/*$fungsi='<a href="?mod=finance_ap&cmd=register_invoice&__submenu=5&no_reg='.$rs->fields['no_reg'].'&norm='.$rs->fields['norm'].'&ifrim_id='.$rs->fields['ifirm_id'].'" "> <img src="images/mark4.gif" width="16" height="16" align="absmiddle"> </a>';
				$fungsi1 = '';*/
              
			  		#AMBIL_NAMA_PEGAWAI 

					$nama_peg = $this->get_nama_pegawai($base,$rs->fields['gltid']);
						

					$tpl->assignDynamic('row', array(
							'vno'	    	=> ++$no,
							'vnama_peg'			=> $nama_peg,
							'vtransdate' 		=> date('d F Y',strtotime(substr($rs->fields['trans_date'],0,19))),
							'vglcoa' 		=> $rs->fields['glcode'],
							'vcoaname' 		=> $rs->fields['coaname'],
							'vsupplier'		=> $rs->fields['coname'],
							'vcoid'			=> $rs->fields['coid'],
							'vammountinvoice'	=> $this->format_money($base,$rs->fields['format_money']),
							'vamount' 		=> $this->format_money($base,$rs->fields['amount']),
							'VMYSTATUS' 	=> $this->format_money($base,$rs->fields['mystatus']),
							'VGLTID'	 	=> $rs->fields['gltid'],
							'VGLTDID'	 	=> $rs->fields['gltdid'],
							'VBPAYID'	 	=> $rs->fields['reff_id'],
							//'VFUNGSI'		=> $fungsi,
							'VFUNGSI2'		=> $fungsi1,
							'proses'		=> $proses,
							'belum'			=> $belum,
							
					));
					
					$tpl->parseConcatDynamic('row');
      				$rs->movenext();
		 }
    $this->tpl = $tpl;


  }/*}}}*/

    function get_nama_pegawai($base,$gltid)
    {
    	$sql ="SELECT split_part(replace(x.description, ' Penjamin.', ''), ' ', 1)::integer 
            		FROM bill_patient_payment x 
                    where x.bpayid in(SELECT y.reff_id 
                    						FROM gl_transdetail y 
                                            	where y.reff_id is not null 
                                                and y.gltid=".$gltid.")";
         $nama = $base->dbGetOne("SELECT name_real FROM person where pid = '".$base->dbGetOne($sql)."'");

         return $nama;
    }
  
   function sub_cancel_settlement_pegawai ($base)/*{{{*/
      {
	  	$base->db->debug =false;

			$base->db->beginTrans();

   		 $gltid = $this->get_var('gltid',0);
		 
		 //$amount = $this->get_var('amount');
		 
		 //$bpayid = $this->get_var('bpayid');
		 $gltdid = $this->get_var('gltdid');
		 	
		$amountt = "SELECT 
        SUM(b.credit-b.debet) AS amount,b.reff_id
        --get_list_status('list_ap',4,''||gaa.gltid||'&TMV3=5daaf2c43e84adc71e90ea91d95b1f2c') as mystat

        FROM v_gl_trans gaa, gl_transdetail b, gl_coa c 
        WHERE  gaa.gttid=61 AND gaa.gltid=b.gltid AND b.coaid=c.coaid --AND date (gaa.trans_date) >= '09-04-2012' and date (gaa.trans_date) <= '10-04-2012'
        	--AND c.coacode LIKE '11512%' 
        	--AND (c.is_ar_emp = 't' OR c.coacode = '111100' OR c.coaname LIKE 'BANK%')
		AND b.reff_id IS NOT NULL
        	AND gaa.gltid = '$gltid'
        GROUP BY b.coaid,gaa.glcode,c.coaname,gaa.gltid,DATE(gaa.trans_date),b.reff_id
        ORDER BY DATE(gaa.trans_date) ASC";
		$rs = $base->dbquery($amountt);
		
		while(!$rs->EOF)
    		{	
			$bpayid = $rs->fields['reff_id'];
			$amount = $rs->fields['amount'];
    
    //die();
      $sqlupdate = $base->dbQuery("UPDATE bill_patient_payment SET settled_amount = settled_amount-$amount where bpayid = $bpayid");
	  //echo "$sqlupdate";
	  //die ('berhenti');
	  $rs->movenext();
	  }
	  if ($sqlupdate)
	  
      $sql = "SELECT reverse_journal_by_gltid($gltid) ";
	  $ok = $base->dbquery($sql);
	  //echo "$ok";
      if($base->db->debug==true)
      {
        $base->db->rollbackTrans();
        die("DEBUG");
      }
      if ($ok) //ok
      {	//$base->db->debug =true;
	  	//die('debug');
        $base->db->commitTrans();
        $this->redirect("?mod=cc_process&cmd=list_piutang_pegawai_settled&__submenu=1&".MYSID);
      }
      else //error
      {
        $base->db->rollbackTrans();
        $this->tpl = $base->getMessagePage('Cancel The Payment Fails. Please wait ...<script language="javascript">alert("Update Error. '.$ret.'");location.replace(\'?mod=cc_process&cmd=piutang_pegawai_payment_list&__submenu=1&'.MYSID.'\');</script>\')');
      }     
   } /*}}}*/

   	function sub_print_invoice_piutang_pegawai ($base) /*{{{*/
   	{
   		#if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

   		$tpl = $base->_get_tpl('print_invoice_piutang_pegawai.html');

   		$dp = New DateParse;
   		$tpl->defineDynamicBlock('row');
   		$pegawai_id = $this->get_var('pegawai_id', 0);
   		$bpayid = $this->get_var('bpayid', 0);
   		$bank_id = $this->get_var('bank_id', '1');

   		$sql = "SELECT c.no_reg, (CASE WHEN c.pid = 0 THEN c.nama_bebas ELSE d.name_real END) AS nama_pasien, c.is_inpatient,
   					get_department_name(c.current_dept_nr) AS poli, a.bpayid, a.pay_date, a.amount,
   					(e.class_name || ' - ' || e.room_prefix || ' - ' || e.room_nr || ' - ' || e.bed_nr) AS ruangan
				FROM (SELECT *, split_part(replace(description, ' Penjamin.', ''), ' ', 1)::INTEGER AS pegawai_id
					FROM bill_patient_payment
					WHERE pay_type = 10) a
				INNER JOIN bill_patient b ON b.bpid = a.bpid
				INNER JOIN regpatient c ON c.regpid = b.regpid
				INNER JOIN person d ON d.pid = c.pid
				LEFT JOIN vhotel_allbed e ON c.current_bed_nr = e.hbid
				WHERE a.pegawai_id = $pegawai_id AND a.bpayid IN ($bpayid)";
		$rs = $base->dbQuery($sql);

		if ($rs->EOF)
			$tpl->assign('row', '<tr><td colspan="7" align="center">Data Tidak Ditemukan</td></tr>');

		$no = 1;
		while (!$rs->EOF) {
			$tpl->assignDynamic('row', array(
				'VNO'			=> $no++,
				'VNO_REG'		=> $rs->fields['no_reg'],
				'VNAMA_PASIEN'	=> $rs->fields['nama_pasien'],
				'VPOLI_RUANG'	=> $rs->fields['is_inpatient'] == 't' ? $rs->fields['ruangan'] : $rs->fields['poli'],
				'VNO_KWI'		=> $rs->fields['bpayid'],
				'VTGL_PAY'		=> $dp->dbtstamp2stringina($rs->fields['pay_date']).' '.date('H:i:s', strtotime($rs->fields['pay_date'])),
				'VJML'			=> $this->format_money($base, $rs->fields['amount']),
			));

			$tot_tagihan += $rs->fields['amount'];

			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
		}

		$sqlb = "SELECT a.data, a.nilai
				FROM (SELECT a.id, a.data || ' - No. Rek : ' || c.val AS data, a.data || ';' || b.val || ';' || c.val || ';' || d.val AS nilai
				    FROM (SELECT 1 AS id, data, data AS val FROM configs_rs WHERE confname = 'bank_account') a
				    LEFT JOIN (SELECT 1 AS id, data, data AS val FROM configs_rs WHERE confname = 'bank_branch') b ON a.id = b.id
				    LEFT JOIN (SELECT 1 AS id, data, data AS val FROM configs_rs WHERE confname = 'bank_transfer') c ON a.id = c.id
				    LEFT JOIN (SELECT 1 AS id, data, data AS val FROM configs_rs WHERE confname = 'ar_company_rek') d ON a.id = d.id

				    UNION ALL

				    SELECT a.id, a.data || ' - No. Rek : ' || c.val AS data, a.data || ';' || b.val || ';' || c.val || ';' || d.val AS nilai
				    FROM (SELECT 2 AS id, data, data AS val FROM configs_rs WHERE confname = 'bank_account_2') a
				    LEFT JOIN (SELECT 2 AS id, data, data AS val FROM configs_rs WHERE confname = 'bank_branch_2') b ON a.id = b.id
				    LEFT JOIN (SELECT 2 AS id, data, data AS val FROM configs_rs WHERE confname = 'bank_transfer_2') c ON a.id = c.id
				    LEFT JOIN (SELECT 2 AS id, data, data AS val FROM configs_rs WHERE confname = 'ar_company_rek_2') d ON a.id = d.id) AS a
				ORDER BY a.id";
		$rsb = $base->dbQuery($sqlb);

		$info_bank = explode(';', $rsb->fields['nilai']);

   		$this->_infors($base, $tpl);
   		$tpl->assign(array(
   			'NOTE'			=> $base->getLang('Ganti Bank'),
   			'CMBBANK'		=> $rsb->getMenu2('bank_id', $bank_id, false, false, 0, 'class="textbox" id="bank_id" onchange="changeBank();"'),
   			'TITLE'         => $base->getLang('Commercial Invoice'),
   			'PEGAWAI'		=> $base->getLang('Pegawai'),
   			'VPEGAWAI'		=> $base->dbGetOne("SELECT get_name($pegawai_id)"),
   			'MYTGL'         => $dp->dbtstamp2stringina(date('Y-m-d')),
   			'NO_REG'		=> $base->getLang('No. Registrasi'),
   			'NAMA_PASIEN'	=> $base->getLang('Nama Pasien'),
   			'POLI_RUANG'	=> $base->getLang('Poli / Ruang'),
   			'NO_KWI'		=> $base->getLang('No. Kwitansi'),
   			'TGL_PAY'		=> $base->getLang('Tanggal Pembayaran'),
   			'JML'         	=> $base->getLang('Jumlah'),
   			'TOTAL'			=> $base->getLang('TOTAL'),
   			'VTOTAL'		=> $this->format_money($base, $tot_tagihan),
   			'NAMA_BANK'		=> $base->getLang('Nama Bank'),
   			'VNAMA_BANK'	=> $info_bank[0],
   			'CAB'			=> $base->getLang('Cabang'),
   			'VCAB'			=> $info_bank[1],
   			'NO_REK'		=> $base->getLang('No. Rekening'),
   			'VNO_REK'		=> $info_bank[2],
   			'AN_BANK'		=> $base->getLang('Atas Nama'),
   			'VAN_BANK'		=> $info_bank[3],
   			'VNAMA' 		=> $_SESSION['userdata']->real_name,
   			'VJAB' 			=> $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ar_jabatan_finance'"),
            'SID'           => MYSID,
   		));

   		$this->tpl = $tpl;
   	} /*}}}*/
		
	function sub_bukti_pembayaran_pegawai($base) /*{{{*/
	{
//		if($this->S['userdata']->pid==1)$base->db->debug=true;
		$dp = new dateparse;
		$tpl = $base->_get_tpl("bukti_pembayaran_pegawai.html");
		$tpl->defineDynamicBlock('row');
		$this->info_rs($base,$tpl);
		$gltid = $this->get_var('gltid');
		
		$sql = "select date(a.trans_date) tgl_trx, a.glcode,(b.credit-b.debet) bayar,
								c.bpid, c.description,date(c.pay_date) tgl_piutang,e.coaname as bank
						from v_gl_trans a
								join gl_transdetail b on (a.gltid=b.gltid)
								join bill_patient_payment c on (b.reff_id=c.bpayid)
								join gl_transdetail d ON (b.gltid = d.gltid AND d.debet > 0)
								join gl_coa e ON (d.coaid = e.coaid)
						where a.gttid=61 and a.gltid=$gltid";
		$rs = $base->dbQuery($sql);
		
		$gltida = $rs->fields['gltid'];
		$tanggal_transaksi = $rs->fields['tgl_trx'];
		$glcode = $rs->fields['glcode'];
		
		if($rs->EOF)
		{
			$tpl->assign('row','<tr><td>Tidak Ada Data/td></tr>');
		}
		else
		{
			$no = 0;
			$total_invoice = 0;
			$pegawai2 = '';
			while(!$rs->EOF)
			{
				$pegawai = $rs->fields['description'];
				$bank = $rs->fields['bank'];
				 // Penjamin.-377 Wanda Sule Linda, AMK
				$pegawai = str_replace("Penjamin.","",$pegawai);
				$arr_pegawai = explode(" ",$pegawai);
				$pid_pegawai = $arr_pegawai[0];
				
				unset($arr_pegawai[0]);
				unset($arr_pegawai[1]);
				$pegawai = implode(" ",$arr_pegawai);
				
				if($pegawai2=='') $koma=''; else $koma=';&nbsp;&nbsp;';
				if ($pegawai3 != $pegawai) {
					$pegawai2 .= $koma.$pegawai;
				}
				$pegawai3 = $pegawai;
				
				$tpl->assignDynamic('row',array(
					'VNO'						=> $no++,
					'VINVOICE'			=> ($rs->fields['bpid']!='') ? ' - ' . $pegawai . ' (' . $this->get_bill_number($base,$rs->fields['bpid']) . ')' : '',
					'VTGLINVOICE'		=> $dp->dbtstamp2string($rs->fields['tgl_piutang']),
					'VAMOUNTINVOICE'=> $this->format_money($base,$rs->fields['bayar'],false,2),
				));
				$tpl->parseConcatDynamic('row');
				
				$total_invoice += $rs->fields['bayar'];
				
				$rs->moveNext();
			}
		}
		
		$total_invoice_txt = $total_invoice;
		
		$tpl->assign(array(
			'VBANK'=> $bank,
			'VINSTANSI'=> $pegawai2,
			'VTRANS_DATE'=> $dp->dbtstamp2string($tanggal_transaksi),
			'VJAM'=> date('H:i'),
			'VTOTAMOUNTINVOICE'=> $this->format_money($base,$total_invoice,false,2),
			'VTOTALINVOICETEXT'=> strtoupper($base->money2string($total_invoice_txt, $_SESSION['language']) . ' RUPIAH'),
			'VUSER'=> ($si_payment != '') ? $base->dbGetOne("SELECT name_real from person where pid = '".$si_payment."'") : '',
			'VCODE'=> $glcode,
		));
		
		$this->tpl = $tpl;
	} /*}}}*/

	function sub_report_outstanding_cc($base){
                // if($this->S['userdata']->pid=='1' AND  $this->get_var('xls')!=1)$base->db->debug = true;
                $is_excel       = $this->get_var('xls');
		$show 		= $this->get_var('show');
		$rekap       = $this->get_var('rekap','f');
                $d                      = new dateparse;
                if($is_excel == 1){
                        header('content-type: application/vnd.ms-excel');
                        header('Content-Disposition: attachment; filename=report_outstanding_cc_xls.xls');
//                        $tpl = $base->_get_tpl('report_outstanding_cc_xls.html');
			if ($rekap=='t') {
		    		$tpl = $base->_get_tpl('report_outstanding_cc_xls_rekap.html');
		    	}else{
		    		$tpl = $base->_get_tpl('report_outstanding_cc_xls.html');
		    	}
                        $tpl->defineDynamicBlock('row');
                }else{
			if ($rekap=='t') {
	    		$tpl = $base->_get_tpl('report_outstanding_cc_rekap.html');
	    	}else{
	    		$tpl = $base->_get_tpl('report_outstanding_cc.html');
	    	}
//                        $tpl = $base->_get_tpl('report_outstanding_cc.html');
                }

                $tpl->defineDynamicBlock('row');

                $tgl1 = $this->get_var('tgl1',date('d-m-Y'));

		$rs_rekap = $base->dbQuery("SELECT 'Detail','f' UNION ALL SELECT 'Rekap','t'");
    	        $cbtipe = $rs_rekap->getMenu2('rekap',$rekap,true,false,0,'class="textbox" id="rekap"');

                $tpl->assign(array(
                        'tgl_awal'  => $base->getlang('Tanggal'),
                        'vtgl1'     => $tgl1,
                        'TITLES'    => $base->getlang('Outstanding Credit Card Control Account'),
			'cbtipe'     => $cbtipe,
			'header_excel' => ($is_excel == 1) ? $this->temp_kop_excel($base) : '',
                ));
if($show == ''){
	$sql = "SELECT 1 WHERE 1=2";
}
else{
if ($rekap=='t') {
			 $sql = "SELECT AA.assurance_id,SUM(AA.sisa) as sisa
							FROM
							(
								SELECT aa.no_reg,aa.pid,aa.nama_pasien,aa.cc_number,aa.batch_num,aa.auth_num,aa.ket , aa.bpayid,aa.pay_date,sum(aa.sisa) as sisa,aa.pay_type,aa.assurance_id
			                   	FROM
			                        (
			                            SELECT aa.bpayid,cc.bpid,dd.bpdid,ee.bppid,ff.no_reg,gg.pid,bb.pay_type,bb.assurance_id,
			                                   CASE WHEN gg.pid = 0 THEN ff.nama_bebas ELSE gg.name_real END as nama_pasien, --, bb.cc_number, bb.batch_num, bb.auth_num,
			                                    (
				                                    CASE WHEN ff.no_reg is NULL
				                                    AND gg.pid is NULL
				                                    AND (
				                                            CASE WHEN gg.pid = 0 THEN ff.nama_bebas ELSE gg.name_real END
				                                    ) is NULL THEN '' ELSE bb.cc_number END
			                                    ) as cc_number,
			                                    (
			                                        CASE WHEN ff.no_reg is NULL
			                                        AND gg.pid is NULL
			                                        AND (
			                                                CASE WHEN gg.pid = 0 THEN ff.nama_bebas ELSE gg.name_real END
			                                        ) is NULL THEN '' ELSE bb.batch_num END
			                                    ) as batch_num,
			                                    (
			                                        CASE WHEN ff.no_reg is NULL
			                                        AND gg.pid is NULL
			                                        AND (
			                                                CASE WHEN gg.pid = 0 THEN ff.nama_bebas ELSE gg.name_real END
			                                        ) is NULL THEN '' ELSE bb.auth_num END
			                                    ) as auth_num,
			                                    CASE WHEN cc.bpid NOTNULL THEN 'Payment Pasien CC' WHEN dd.bpdid NOTNULL THEN 'Pasien Deposit' WHEN ee.bppid NOTNULL THEN 'Pasien Payback' ELSE '' END as ket,
			                                    (
			                                        CASE WHEN ff.no_reg is NULL
			                                        AND gg.pid is NULL
			                                        AND (
			                                                CASE WHEN gg.pid = 0 THEN ff.nama_bebas ELSE gg.name_real END
			                                        ) is NULL THEN NULL ELSE bb.pay_date END
			                                    ) as pay_date,
			                                    SUM(aa.amount_gl) AS sisa
			                                FROM
			                                    (
			                                        SELECT
			                                            CASE WHEN a.gttid = 18 THEN g.bpayid WHEN a.gttid = 8 THEN h.bpayid ELSE d.bpayid END as bpayid,f.bpdid,h.bppid,(b.debet - b.credit) AS amount_gl,coalesce(e.regpid, a.regpid) as myregpid,a.gttid,f.pid,a.gltid,d.assurance_id,DATE(e.bill_date) AS bill_date --,d.batch_num,d.auth_num,
			                                        FROM
			                                            (
			                                                    SELECT gltid,gttid,a.regpid,a.reff_id
			                                                    FROM gl_trans a
			                                                    WHERE DATE(a.trans_date) <= '$tgl1' AND a.is_posted = 't'
			                                            ) a
			                                       	JOIN gl_transdetail b ON a.gltid = b.gltid
			                                        LEFT JOIN bill_patient_deposit f ON ((a.reff_id = f.bpdid AND a.gttid = 18))
			                                        LEFT JOIN bill_patient_payback h ON (a.reff_id = h.bppid AND a.gttid = 8)
			                                        LEFT JOIN bill_patient_payment d ON ((a.reff_id = d.bpayid AND a.gttid = 15) OR (b.reff_id = d.bpayid AND a.gttid in (16)))
			                                        LEFT JOIN bill_patient_payment g ON (f.bpdid = g.gmtid AND a.gttid = 18)
			                                        LEFT JOIN bill_patient e ON (d.bpid = e.bpid),
			                                        gl_coa c
			                                    	WHERE b.coaid = c.coaid AND c.coaid = 4318 --AND CASE WHEN a.gttid = 18 THEN g.bpayid WHEN a.gttid = 8 THEN h.bpayid ELSE d.bpayid END =626
			                                                                --AND d.bpayid = 887879
			                                                                --AND a.gltid = 14489869
			                                                                --AND CASE WHEN a.gttid = 18 THEN g.bpayid ELSE d.bpayid END = 139810
			                                                                --ORDER BY gltdid DESC
			                                    ) aa
			                                    LEFT JOIN bill_patient_payment bb ON (aa.bpayid = bb.bpayid)
			                                    LEFT JOIN bill_patient cc ON (bb.bpid = cc.bpid)
			                                    LEFT JOIN bill_patient_deposit dd ON (bb.gmtid = dd.bpdid)
			                                    LEFT JOIN bill_patient_payback ee ON (ee.bpayid = aa.bpayid)
			                                    LEFT JOIN regpatient ff ON (cc.regpid = ff.regpid)
			                                    LEFT JOIN person gg ON ((ff.pid = gg.pid) OR (dd.pid = gg.pid) OR (ee.pid = gg.pid)) --WHERE bpayid = 145789
			                                    GROUP BY aa.bpayid,cc.bpid,dd.bpdid,ee.bppid,ff.no_reg,gg.pid,gg.name_real,ff.nama_bebas,bb.cc_number,bb.batch_num,bb.auth_num,aa.bpdid,bb.pay_date,bb.pay_type,bb.assurance_id
			                                    HAVING SUM(aa.amount_gl)<> 0
			                                ) aa
			                	GROUP BY aa.no_reg,aa.pid,aa.nama_pasien,aa.cc_number,aa.batch_num,aa.auth_num,aa.ket ,aa.bpayid,aa.pay_type,aa.pay_date,aa.assurance_id
			                    HAVING ABS(SUM(aa.sisa)) > 0.5
							) AA
							GROUP BY AA.assurance_id";
			$rs = $base->dbquery($sql);
            if($rs->EOF) $tpl->assign('row','<tr><td colspan="2">'.$base->getLang('Data tidak ditemukan').'</td></tr>');

            $tot_amount     = $tot_settle = $tot_sisa = 0;
            while(!$rs->EOF)
            {
                $tot_amount += $rs->fields['sisa'];
                if($rs->fields['assurance_id'])
                {
                	$bank = $base->dbGetOne("SELECT ifirm_name FROM insurance_firm WHERE ifirm_id = ".$rs->fields['assurance_id']);
                }else{
                	$bank="uncategories";
                }

                $tpl->assignDynamic('row',array(
                        'VBANK'       => $bank,
                        'VOUTSTANDING' => ($is_excel==1)?$rs->fields['sisa']:$this->format_money($base,$rs->fields['sisa']),
                ));
                $tpl->parseConcatDynamic('row');
                $rs->movenext();
            }

            $tpl->assign(array(
                    'VTOT_OUTSTANDING'  => ($is_excel==1)?$tot_amount:$this->format_money($base,$tot_amount),
            ));
		}else{
$sql    = "
                        SELECT
                                aa.no_reg,
                                aa.pid,
                                aa.nama_pasien,
                                aa.nama_kasir,
                                aa.cc_number,
                                aa.batch_num,
                                aa.auth_num,
                                aa.ket , aa.bpayid
                                ,
                                aa.pay_date,
                                sum(aa.sisa) as sisa,aa.pay_type
                        FROM
                                (
                                        SELECT
                                                aa.bpayid,
                                                cc.bpid,
                                                dd.bpdid,
                                                ee.bppid,
                                                ff.no_reg,
                                                gg.pid,
						bb.pay_type,
                                                CASE WHEN gg.pid = 0 THEN ff.nama_bebas ELSE gg.name_real END as nama_pasien --, bb.cc_number, bb.batch_num, bb.auth_num
                                                ,
                                                (
                                                        CASE WHEN ff.no_reg is NULL
                                                        AND gg.pid is NULL
                                                        AND (
                                                                CASE WHEN gg.pid = 0 THEN ff.nama_bebas ELSE gg.name_real END
                                                        ) is NULL THEN '' ELSE bb.cc_number END
                                                ) as cc_number,
                                                (
                                                        CASE WHEN ff.no_reg is NULL
                                                        AND gg.pid is NULL
                                                        AND (
                                                                CASE WHEN gg.pid = 0 THEN ff.nama_bebas ELSE gg.name_real END
                                                        ) is NULL THEN '' ELSE bb.batch_num END
                                                ) as batch_num,
                                                (
                                                        CASE WHEN ff.no_reg is NULL
                                                        AND gg.pid is NULL
                                                        AND (
                                                                CASE WHEN gg.pid = 0 THEN ff.nama_bebas ELSE gg.name_real END
                                                        ) is NULL THEN '' ELSE bb.auth_num END
                                                ) as auth_num,
                                                CASE WHEN cc.bpid NOTNULL THEN 'Payment Pasien CC' WHEN dd.bpdid NOTNULL THEN 'Pasien Deposit' WHEN ee.bppid NOTNULL THEN 'Pasien Payback' ELSE '' END as ket,
                                                (
                                                        CASE WHEN ff.no_reg is NULL
                                                        AND gg.pid is NULL
                                                        AND (
                                                                CASE WHEN gg.pid = 0 THEN ff.nama_bebas ELSE gg.name_real END
                                                        ) is NULL THEN NULL ELSE bb.pay_date END
                                                ) as pay_date,
                                                SUM(aa.amount_gl) AS sisa, ii.name_real as nama_kasir
                                        FROM
                                                (
                                                        SELECT
                                                                CASE WHEN a.gttid = 18 THEN g.bpayid WHEN a.gttid = 8 THEN h.bpayid ELSE d.bpayid END as bpayid,
                                                                CASE WHEN a.gttid = 8 THEN h.create_id ELSE d.create_id END as id_kasir,
                                                                f.bpdid,
                                                                h.bppid,
                                                                (b.debet - b.credit) AS amount_gl,
                                                                coalesce(e.regpid, a.regpid) as myregpid,
                                                                a.gttid,
                                                                f.pid,
                                                                a.gltid,
                                                                d.assurance_id --,d.batch_num,d.auth_num
                                                                ,
                                                                DATE(e.bill_date) AS bill_date
                                                        FROM
                                                                (
                                                                        SELECT
                                                                                gltid,
                                                                                gttid,
                                                                                a.regpid,
                                                                                a.reff_id
                                                                        FROM
                                                                                gl_trans a
                                                                        WHERE
                                                                                DATE(a.trans_date) <= '$tgl1'
                                                                                AND a.is_posted = 't'
                                                                ) a
                                                                JOIN gl_transdetail b ON a.gltid = b.gltid
                                                                LEFT JOIN bill_patient_deposit f ON (
                                                                        (
                                                                                a.reff_id = f.bpdid
                                                                                AND a.gttid = 18
                                                                        )
                                                                )
                                                                LEFT JOIN bill_patient_payback h ON (
                                                                        a.reff_id = h.bppid
                                                                        AND a.gttid = 8
                                                                )
                                                                LEFT JOIN bill_patient_payment d ON (
                                                                        (
                                                                                a.reff_id = d.bpayid
                                                                                AND a.gttid = 15
                                                                        )
                                                                        OR (
                                                                                b.reff_id = d.bpayid
                                                                                AND a.gttid in (16)
                                                                        )
                                                                )
                                                                LEFT JOIN bill_patient_payment g ON (
                                                                        f.bpdid = g.gmtid
                                                                        AND a.gttid = 18
                                                                )
                                                                LEFT JOIN bill_patient e ON (d.bpid = e.bpid),
                                                                gl_coa c
                                                        WHERE
                                                                b.coaid = c.coaid
                                                                AND c.coaid = 4318 --AND CASE WHEN a.gttid = 18 THEN g.bpayid WHEN a.gttid = 8 THEN h.bpayid ELSE d.bpayid END =626
                                                                --AND d.bpayid = 887879
                                                                --AND a.gltid = 14489869
                                                                --AND CASE WHEN a.gttid = 18 THEN g.bpayid ELSE d.bpayid END = 139810
                                                                --ORDER BY gltdid DESC
                                                                ) aa
                                                LEFT JOIN bill_patient_payment bb ON (aa.bpayid = bb.bpayid)
                                                LEFT JOIN bill_patient cc ON (bb.bpid = cc.bpid)
                                                LEFT JOIN bill_patient_deposit dd ON (bb.gmtid = dd.bpdid)
                                                LEFT JOIN bill_patient_payback ee ON (ee.bpayid = aa.bpayid)
                                                LEFT JOIN regpatient ff ON (cc.regpid = ff.regpid)
                                                LEFT JOIN person gg ON (
                                                        (ff.pid = gg.pid)
                                                        OR (dd.pid = gg.pid)
                                                        OR (ee.pid = gg.pid)
                                                ) --WHERE bpayid = 145789
																								LEFT JOIN person ii ON (aa.id_kasir = ii.pid)
                                        GROUP BY
                                                aa.bpayid,
                                                cc.bpid,
                                                dd.bpdid,
                                                ee.bppid,
                                                ff.no_reg,
                                                gg.pid,
                                                gg.name_real,
                                                ff.nama_bebas,
                                                bb.cc_number,
                                                bb.batch_num,
                                                bb.auth_num,
                                                aa.bpdid,
                                                bb.pay_date,bb.pay_type,ii.name_real
                                        HAVING
                                                SUM(aa.amount_gl)<> 0
                                ) aa
                        GROUP BY
                                aa.no_reg,
                                aa.pid,
                                aa.nama_pasien,
                                aa.cc_number,
                                aa.batch_num,
                                aa.auth_num,
                                aa.ket ,aa.bpayid,aa.pay_type,aa.nama_kasir
                                ,
                                aa.pay_date
                        HAVING
                                ABS(
                                        SUM(aa.sisa)
                                ) > 0.5
                ";
                $rs     = $base->dbquery($sql);
                if($rs->EOF) $tpl->assign('row','<tr><td colspan="8" class="table-content">'.$base->getLang('Data tidak ditemukan').'</td></tr>');

                $tot_amount     = $tot_settle = $tot_sisa = 0;
                while(!$rs->EOF){
			if($rs->fields['bpayid']){
			$firm_id = $base->dbGetOne("SELECT assurance_id FROM bill_patient_payment WHERE bpayid = ".$rs->fields['bpayid']);
			$bank = $base->dbGetOne("SELECT ifirm_name FROM insurance_firm WHERE ifirm_id = ".$firm_id);
			}else{$bank="uncategories";}

                        $tot_amount += $rs->fields['sisa'];
                        $mydate = ($is_excel==1) ? date('m-d-Y', strtotime($rs->fields['pay_date'])) : date('d-m-Y', strtotime($rs->fields['pay_date']));
                        $tpl->assignDynamic('row',array(
                                'VDATE_BAYAR' => $mydate,//date('d-m-Y',strtotime($rs->fields['pay_date'])),//$d->dbtstamp2string($rs->fields['pay_date']),
                                'VNAMA_PASIEN'=> $rs->fields['nama_pasien'],
                                'VNAMA_KASIR' => $rs->fields['nama_kasir'],
                                'VRM'         => $this->get_medical_record_id($rs->fields['pid']),
                                'VNO_REG'     => ($rs->fields['pay_type']==5 || $rs->fields['pay_type']==8 || $rs->fields['pay_type']==9)?'Uang Muka': $rs->fields['no_reg'],
//                                'VBANK'       => $rs->fields['ifirm_name'],
				'VBANK'       => $bank,
                                'VBAYAR'      => ($is_excel==1)?$rs->fields['amount']:$this->format_money($base,$rs->fields['amount']),
                                'VSETTLE'     => ($is_excel==1)?$rs->fields['amount_settle']:$this->format_money($base,$rs->fields['amount_settle']),
                                'VOUTSTANDING' => ($is_excel==1)?$rs->fields['sisa']:$this->format_money($base,$rs->fields['sisa']),
                        ));
                        $tpl->parseConcatDynamic('row');
                        $rs->movenext();
                }

                $tpl->assign(array(
                        'VTOT_OUTSTANDING'  => ($is_excel==1)?$tot_amount:$this->format_money($base,$tot_amount),
                ));
}
}

                $this->tpl = $tpl;

	}

	function sub_list_piutang_pegawai_settled_dokter($base)
	{
        // $base->db->debug=true;
        $tgl1   = $this->get_var('tgl1', date('d-m-Y'));
        $tgl2   = $this->get_var('tgl2', date('d-m-Y'));
        $exc   = $this->get_var('exc');
        $rekap = $this->get_var('rekap','f');

        if ($exc == 't')
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=daftar_piutang_pegawai_settled.xls');
			if($rekap=='t'){
				$tpl = $base->_get_tpl('daftar_piutang_pegawai_settled_dokter_rekap_xls.html');
			}
			else{
				$tpl = $base->_get_tpl('daftar_piutang_pegawai_settled_dokter_xls.html');
			}

			$filename 	= $base->kcfg['basedir']."assets/styles/reset.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);

			$filename 	= $base->kcfg['basedir']."assets/styles/default.css";
			$fd 		= fopen ($filename, "r");
			$css 		.= fread ($fd, filesize ($filename));
			fclose ($fd);

			$newtpl     = $base->_get_tpl('one_var.html');
			$newtpl->assign('ONE', '<html><head><style>'.$css.'</style></head><body>');
			$newtpl->parseConcat();

			$this->no_format_money = true;
		}
		elseif ($this->get_var('prn'))
		{
				$tpl = $base->_get_tpl('daftar_piutang_pegawai_settled_dokter_prn.html');
		}
		else{
			$tpl = $base->_get_tpl('daftar_piutang_pegawai_settled_dokter.html');
		}
        $tpl->defineDynamicBlock(array('row'));

	$doctor_id = $this->get_var('doctor');
		$sqldoktor = "SELECT DISTINCT name_real,pid from person where is_nurse is true OR is_emp is true OR is_doctor is true GROUP BY name_real,pid ORDER BY name_real ";
		$rs_doctor = $base->dbquery($sqldoktor);
		$doktorlist = $rs_doctor->getMenu2('doctor',$doctor_id,true,false,0,'id="doctor" class="textbox"');

/*        $rs_old = $base->dbQuery("SELECT a.* , b.no_reg FROM bill_patient_payment a,regpatient b,bill_patient c WHERE a.bpid = c.bpid AND c.regpid = b.regpid AND akuan_settle = 1 AND is_potong_jasmed is TRUE AND date(date_settled) BETWEEN date('".$tgl1."') AND date('".$tgl2."') ORDER BY bpayid,date_settled");*/

	if ($doctor_id!=''){
		$addSql .=  " and e.pid = '$doctor_id'";
	}

	if($rekap=='t'){
		$rs = $base->dbQuery("SELECT sum(d.settled_amount) as settled_amount, split_part(replace(a.description, ' Penjamin.', ''), ' ', 1)::text as pegawai_id
			FROM bill_patient_payment a,regpatient b,bill_patient c,laporan_piutang_dokter d,person e
			WHERE a.bpayid=d.bpayid AND a.bpid = c.bpid AND c.regpid = b.regpid AND d.is_cancel IS NOT TRUE
			AND date(d.date_settled) BETWEEN date('".$tgl1."') AND date('".$tgl2."') AND split_part(replace(description, ' Penjamin.', ''), ' ', 1)::integer = e.pid
			$addSql
			GROUP BY a.description");
	}
	else{
		$rs = $base->dbQuery("SELECT d.*,a.description, b.no_reg, split_part(replace(a.description, ' Penjamin.', ''), ' ', 1)::text as pegawai_id
				FROM bill_patient_payment a,regpatient b,bill_patient c,laporan_piutang_dokter d,person e
				WHERE a.bpayid=d.bpayid AND a.bpid = c.bpid AND c.regpid = b.regpid AND d.is_cancel IS NOT TRUE
				AND date(d.date_settled) BETWEEN date('".$tgl1."') AND date('".$tgl2."') AND split_part(replace(description, ' Penjamin.', ''), ' ', 1)::integer = e.pid
				$addSql
				ORDER BY d.bpayid,d.date_settled");
	}

        if ($rs->EOF)
        $tpl->assign('row',"<tr><td colspan='5' align='center'>".$base->getLang('Data tidak ditemukan')."</td></tr>");
        $no = 0;
        while (!$rs->EOF) {
                $tpl->assignDynamic('row', array(
                                'vno'         => ++$no,
                                'vid'         => $rs->fields['lspdid'],
                                'vbpayid'     => $rs->fields['bpayid'],
                                'noreg'       => $rs->fields['no_reg'],
                                'vtransdate'  => date('d-m-Y',strtotime($rs->fields['date_settled'])),
                                'vnama_peg'   => $base->dbGetone("SELECT name_real from person where pid='".$rs->fields['pegawai_id']."'"),
                                'vcoaname'    => $rs->fields['coaid_settled'] ? $base->dbGetOne("SELECT coaname FROM gl_coa WHERE coaid = ".$rs->fields['coaid_settled']) : '',
                                'vamount'     => $this->format_money($base,$rs->fields['settled_amount']),
                                'vketerangan' => $rs->fields['keterangan'],
                                'DISP_REKAP'	=> $rekap == 't' ? 'none' :'',
                ));

                $total_amount += $rs->fields['settled_amount'];
                $tpl->parseConcatDynamic('row');
                $rs->movenext();
        }

        $tpl->Assign(array(
		'DOCTORLIST' 	=> $doktorlist,
      		'tgl1'                    => $tgl1,
          	'tgl2'                        => $tgl2,
          	'noreg'                       => $noreg,
          	'VTOTAL_ALL'          => $this->format_money($base,$total_amount),
          	'CHK_REKAP1'	=> $rekap == 't' ? 'checked="checked"' : '',
			'CHK_REKAP2'	=> $rekap == 'f' ? 'checked="checked"' : '',
			'DISP_REKAP'	=> $rekap == 't' ? 'none' :'',
			'DISP_COLS'	=> $rekap == 't' ? '1' :'5',
      		'SID'                     => MYSID,
        ));

        $this->tpl      = $tpl;
	}

	function sub_bukti_pembayaran_dokter($base) /*{{{*/
	{
		$dp = new dateparse;
		$tpl = $base->_get_tpl("bukti_pembayaran_dokter.html");
		$tpl->defineDynamicBlock('row');
		$this->info_rs($base,$tpl);
		$lspdid = $this->get_var('id');

		$sql = "select date(a.date_settled) tgl_trx,a.settled_amount as bayar,
								c.bpid, c.description,date(c.pay_date) tgl_piutang,c.amount,c.settled_amount,d.total_amount, split_part(replace(c.description, ' Penjamin.', ''), ' ', 1)::text as pegawai_id
						from laporan_piutang_dokter a
								join bill_patient_payment c on (a.bpayid=c.bpayid)
								INNER JOIN bill_patient d ON c.bpid = d.bpid
						where a.lspdid=$lspdid";
		$rs = $base->dbQuery($sql);

		$gltida = $rs->fields['gltid'];
		$tanggal_transaksi = $rs->fields['tgl_trx'];

		if($rs->EOF)
		{
			$tpl->assign('row','<tr><td>Tidak Ada Data/td></tr>');
		}
		else
		{
			$no = 0;
			$total_invoice = 0;
			$pegawai2 = '';
			while(!$rs->EOF)
			{
				$pegawai = $base->dbGetone("SELECT name_real from person where pid=".$rs->fields['pegawai_id']);

				if($pegawai2=='') $koma=''; else $koma=';&nbsp;&nbsp;';
				if ($pegawai3 != $pegawai) {
					$pegawai2 .= $koma.$pegawai;
				}
				$pegawai3 = $pegawai;

				$tpl->assignDynamic('row',array(
					'VNO'						=> $no++,
					'VINVOICE'			=> ($rs->fields['bpid']!='') ? ' - ' . $pegawai . ' (' . $this->get_bill_number($base,$rs->fields['bpid']) . ')' : '',
					'VTGLINVOICE'		=> $dp->dbtstamp2string($rs->fields['tgl_piutang']),
					'VAMOUNTINVOICE'=> $this->format_money($base,$rs->fields['bayar'],false,2),
					'TAGIHAN'=> $this->format_money($base,$rs->fields['total_amount'],false,2),
					'JAMIN'=> $this->format_money($base,$rs->fields['amount'],false,2),
				));
				$tpl->parseConcatDynamic('row');

				$total_invoice += $rs->fields['bayar'];

				$rs->moveNext();
			}
		}

		$total_invoice_txt = $total_invoice;

		$tpl->assign(array(
			'VINSTANSI'=> $pegawai2,
			'VTRANS_DATE'=> $dp->dbtstamp2string($tanggal_transaksi),
			'VJAM'=> date('H:i'),
			'KEPALA' => $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'kepala_akunting'"),
			'VTOTAMOUNTINVOICE'=> $this->format_money($base,$total_invoice,false,2),
			'VTOTALINVOICETEXT'=> strtoupper($base->money2string($total_invoice_txt, $this->S['language']) . ' RUPIAH'),
			'VUSER'=> ($si_payment != '') ? $base->dbGetOne("SELECT name_real from person where pid = '".$si_payment."'") : '',
		));

		$this->tpl = $tpl;
	} /*}}}*/

	function sub_cancel_pengakuan($base){
        	$lspdid  = $this->get_var('id');
        	$bpayid  = $this->get_var('bpayid');
        	if($bpayid !=''){
        		$tot_settle = $base->dbGetOne("SELECT settled_amount from bill_patient_payment where bpayid=".$bpayid." AND is_potong_jasmed IS TRUE");
        		$nominal_settle = $base->dbGetOne("SELECT b.settled_amount from bill_patient_payment a,laporan_piutang_dokter b where a.bpayid = b.bpayid AND b.bpayid=".$bpayid." AND b.lspdid=".$lspdid." AND is_potong_jasmed IS TRUE");

        		$settled_amount = $tot_settle - $nominal_settle;

        		// echo $settled_amount;
        		if($settled_amount==0){
        			$sql = "UPDATE bill_patient_payment SET settled_amount = ".$settled_amount.",akuan_settle=0 WHERE bpayid=".$bpayid." AND is_potong_jasmed IS TRUE";
				    $ok = $base->dbquery($sql);
        		}
        		else{
        			$sql = "UPDATE bill_patient_payment SET settled_amount = ".$settled_amount." WHERE bpayid=".$bpayid." AND is_potong_jasmed IS TRUE";
				  	$ok = $base->dbquery($sql);
        		}

				  if($ok){
				  		$sql = "UPDATE laporan_piutang_dokter SET is_cancel = 't',cancel_id = ".$this->S['userdata']->pid." ,cancel_time = 'now()' WHERE bpayid=".$bpayid." AND lspdid=".$lspdid."";
				  		$ok = $base->dbquery($sql);
				  }
				  //echo "$ok";
			      if($base->db->debug==true)
			      {
			        $base->db->rollbackTrans();
			        die("DEBUG DOSOL");
			      }
			      if ($ok) //ok
			      {	//$base->db->debug =true;
				  	//die('debug');
			        $base->db->commitTrans();
			        die("<script>alert('Pengakuan Berhasil Dibatalkan.');window.opener.location.reload();window.close();</script>");
			      }
			      else //error
			      {
			        $base->db->rollbackTrans();
			        die("<script>alert('Pengakuan Gagal Dibatalkan.');window.opener.location.reload();window.close();</script>");
			      }
        	}
        }
}
?>
