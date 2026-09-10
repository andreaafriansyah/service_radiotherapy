<?php
/**
 * @author rio@terakorp.com
 * @last modified:Thu Sep 27 17:40:13 WIT 2007 
 * Showing main App doctor_ap
 *
 * 
*/

LoadClass("dateparse");
class doctor_ap extends modules
{
  var $tpl = "";
  var $modname = "Finance";
  var $pesan = "";
	var $msg = '';
	var $bulan = array('', 'JAN', 'FEB', 'MAR', 'APR', 'MEI', 'JUN', 'JUL', 'AGUS', 'SEP', 'OKT', 'NOV', 'DES');
  //parameter 'base' is a caller class that extends base class
    function doctor_ap(& $base,$submenu="")/*{{{*/
    {
    if (!defined("BASE_LOADED")) die("doctor_ap: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("doctor_ap: no submenu '$submenu' function");
    return $this;
  }/*}}}*/

  function sub_controller($base)/*{{{*/
  {
    $submenu = $this->get_var('cmd');
    if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else return;
  }/*}}}*/

  function sub_view_module_name($base)/*{{{*/
  {
    $this->tpl = $base->_get_tpl('one_var.html');
    $this->tpl->assign('ONE','<h1 class="CTitle">'.$this->modname.' </h1>');
  }/*}}}*/
  
  function sub_get_pph21_payment($base,$total_income=0,$prev_tax_payment=0)/*{{{*/
  {
    $doc_id =$this->get_var('doc_id');
    $total_income = $this->get_var('total_income', $total_income);
    $prev_tax_payment = $this->get_var('prev_tax_payment', $prev_tax_payment);
    $ret_type = $this->get_var('ret_type');
    $cbiid = $this->get_var('cbiid');
    $tahun_pajak = $this->get_var('tahun_pajak');
		
		if($tahun_pajak > 2023)
    {
      return $this->sub_get_pph21_payment_2024($base,$total_income);
    }
	  
		if($cbiid) {
		  $tax = $base->dbGetOne("select pph from cashbank_inout where cbiid=$cbiid");
		  echo $tax; exit;
	  }
    
    $cek_npwp = $base->dbGetOne('SELECT npwp FROM emp WHERE pid='.$doc_id);

    /**** PPh21 calculation *****/
    $taxable_income = 0.5 * $total_income; //penghasilan kena pajak = 50%*gross income
	//echo "0.5 * {$total_income}<br>\n";
    $tax = 0;

    if($tahun_pajak < 2022)
    {
      // UU LAMA
      $tax_calc = array(
        500000000 => 0.3,
        250000000 => 0.25,
        50000000  => 0.15,
        0         => 0.05
      );
    }
    else
    {
      // RUU BARU, tapi sudah ada email resmi dari client ke teramedik walaupun masih RUU
      $tax_calc = array(
        5000000000 => 0.35,
        500000000  => 0.3,
        250000000  => 0.25,
        60000000   => 0.15,
        0          => 0.05
      );
    }
    
    do
    {
      foreach($tax_calc as $k => $v)
      {
        //echo "$k:$v<br>\n";
        if($taxable_income > $k)
        {
          $amount = ($taxable_income - $k);
          $mytax = $v * $amount;
          $tax += $v * $amount;
          //echo "mytax=$mytax = v=$v * amount tax=$tax amount=$amount taxable_income=$taxable_income k=$k break<br>\n";
          //$taxable_income -= $amount;
          break;
        }
      }
       
      //echo "taxaable income = $taxable_income - $amount\n<br>";
      $taxable_income -= $amount;
      
    }while($taxable_income > 0);
    
    //$is_npwp = $base->dbGetOne("");
    
    
    //$tax -= $prev_tax_payment;
    if($cek_npwp == '')
        $tax = $tax*1.2;
	  //echo "{$tax} - {$prev_tax_payment}<br>\n";
    $tax -= $prev_tax_payment;
    //echo " => $tax";
	
    if($ret_type == 'ajax')
    {
      echo $tax; exit;
    }
    else
      return $tax;
      
  }/*}}}*/

	function sub_get_pph21_payment_2024($base,$total_income=0)/*{{{*/
  {
    $doc_id =$this->get_var('doc_id','','int');
    $total_income = $this->get_var('total_income', $total_income,'txt');
    $prev_tax_payment = $this->get_var('prev_tax_payment', $prev_tax_payment,'txt');
    $ret_type = $this->get_var('ret_type','','txt');
    
    $cek_npwp = $base->dbGetOne('SELECT npwp FROM emp WHERE pid='.$doc_id);

    /**** PPh21 calculation *****/
    $taxable_income = 0.5 * $total_income; //penghasilan kena pajak = 50%*gross income

    $tax = 0;
    $calpph21 = '';

    $tax_calc = array(
      5000000000 => 0.35,
      500000000  => 0.3,
      250000000  => 0.25,
      60000000   => 0.15,
      0          => 0.05
    );
    
    do
    {
      foreach($tax_calc as $k => $v)
      {
        //echo "$k:$v<br>\n";
        if($taxable_income > $k)
        {
          $amount = ($taxable_income - $k);
          $mytax = $v * $amount;
          $tax += $v * $amount;

          $calpph21 .= "{$this->format_money($base, $taxable_income)} - {$this->format_money($base, $k)} = {$this->format_money($base, $amount)} <br>";
          $calpph21 .= 'PPh 21 = '.($v*100) . "% * {$this->format_money($base, $amount)} = <strong>{$this->format_money($base, $mytax)} </strong> <br>";

          break;
        }
      }
       
      //echo "taxaable income = $taxable_income - $amount\n<br>";
      $taxable_income -= $amount;
      
    }while($taxable_income > 0);

    if($cek_npwp == '')
        $tax = $tax*1.2;
  
    $tax -= $prev_tax_payment;
    
    if($calpph21 =='') $calpph21 = 0;

    if($ret_type == 'ajax')
    {
      echo $tax.'::'.$calpph21; 
      exit;
    }
    else
      return $tax;
      
  }/*}}}*/

  // Function Name    : sub_list_ap
  // Author           : rio@labs.karet.org
  // Date created     : Fri Sep 28 14:16:13 WIT 2007
  // Description      : Fungsi untuk menampilkan sorting data sebelum masuk kedalam list ap dokter,             
  function sub_list_ap ($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('doctor_ap_form.html');
      //$sql = "SELECT  a.nama,a.pid,lower(a.nama) FROM  list_dokter a order by a.nama"; // Select all doctor name
      // Select all doctor name            
      //$sql = "SELECT  a.nama,a.pid,lower(a.nama) FROM  list_dokter a order by a.nama";       

    //$base->db->debug = true;
      $sql ="--SELECT 'All' AS name_real, 0 AS pid
      --UNION ALL
      SELECT  DISTINCT a.name_real, a.pid 
      		FROM person a, ap_medical_service b
      		WHERE a.pid=b.pid
      		GROUP BY a.pid, a.name_real
      ";      
      $rs = $base->dbquery($sql);
      $cb_doc = $rs->getMenu2('doctor_id',$this->get_var('doctor_id',-1),true,false,0,'class="textbox"');
      $tpl->assign(array(
        'AP_DOKTER'     => $base->getLang('DOCTORS PAYABLE LIST'),
        'Nama_Dokter'   => $base->getLang('Nama Dokter'),
        'LSTDOKTER'     => $cb_doc,
        'VMOD'          => $this->get_var('mod'),
        'Lihat'         => $base->getLang('Lihat'),
      ));
    $this->tpl = $tpl;
  }/*}}}*/

  // Function Name    : sub_list_unpaid_ap
  // Author           : rio@labs.karet.org
  // Date created     : Fri Sep 28 14:24:56 WIT 2007
  // Description      : Fungsi untuk menampilkan hasil sorting fungsi 'sub_list_ap',sebagai tahap kedua, yang menampilkan listnya
  //                    adalah fungsi sub_list_unpaid_ap
  function sub_list_ap_step2($base)/*{{{*/
  {
  	$cbistatus=$this->get_var('cbistatus',2); 
	$cbiid = $this->get_var('cbiid',0);
	$msg = $this->get_var('msg','f');
	$tid_tpo = $this->get_var('tid_tpo',0);
	$gaaid=$this->get_var('gaaid',0);
	$coid = $this->get_var('coid',0);
    	$tpl = $base->_get_tpl('any_var.html');
    	//Untuk nampilin filter lagi
    	$t   = $this->sub_list_ap($base);
    	$tpl_frm = $t['tpl'];
    	$tpl->assign('ANY',$tpl_frm,'template');
    	$tpl->parseConcat();
    
    	if($this->get_var('dolist') != ''){
      		$this->sub_list_unpaid_ap($base);
      		$tpl_lst = $this->tpl;
      		$tpl->assign('ANY',$tpl_lst,'template');
      		$tpl->parseConcat(); 
    	}

    $this->tpl = $tpl;
  }/*}}}*/
 
  // Function Name    : sub_list_unpaid_ap
  // Author           : rio@labs.karet.org
  // Date Created     : Fri Sep 28 18:01:28 WIT 2007
  // Description      : Fungsi untuk menampilkan list detail ap dokter dari table ap_medical_service, yang statusnya belum lunas 
  function sub_list_unpaid_ap($base)/*{{{*/
  {
    //$base->db->debug = true;
      $doctor_id = @intval($this->get_var('doctor_id'));
      $tpl = $base->_get_tpl('doctor_ap_list.html');
      $tpl->defineDynamicBlock('row');
      
      // Select all doctor name            
      //$sql = "SELECT  a.nama,a.pid,lower(a.nama) FROM  list_dokter a order by a.nama";       
      $sql ="--SELECT 'All' AS name_real, 0 AS pid
      --UNION ALL
      SELECT  DISTINCT a.name_real, a.pid 
      		FROM person a, ap_medical_service b
      		WHERE a.pid=b.pid
      		GROUP BY a.pid, a.name_real
      ";
      $rs = $base->dbquery($sql);      
      $cb_doc = $rs->getMenu2('doctor_id',$this->get_var('doctor_id',-1),true,false,0,'class="textbox"');
      	//iwenk
      	/*loadclass('modules.payment');
	$app = new payment($base,'_dummy');
	$app->sub_input_payment($base,'finance_ap');
	$this->tpl = $app->tpl;
      	$sql = "SELECT a.coacode||' '||a.coaname,a.coaid
	      	      FROM gl_coa a
		            left join company0 b on a.coaid=b.reffid
		            WHERE b.is_bank=true
	";
	*/
      	$sql = "SELECT a.coacode||' '||a.coaname,a.coaid
	      	      FROM gl_coa a
		            WHERE a.default_account='B_ASSET_ACCT'";
	$r2 = $base->dbquery($sql);	
      	$sql = "SELECT a.coacode||' '||a.coaname,b.coid
	            FROM gl_coa a
	            left join company0 b on a.coaid=b.reffid
	            WHERE b.is_bank=true
	";
     	$r2b = $base->dbquery($sql);
	if ($cbiid==0){
      		$bank_id = $this->get_var('bank_id',$r2b->fields['coid']);
      		$cbidate = $this->get_var('cbidate',date('Y-m-d'));
    	}
    	else{
      		$bank_id = $base->dbGetOne("SELECT bank_id FROM cashbank_inout a WHERE a.cbiid=$cbiid");
      		$cbidate = $base->dbGetOne("SELECT DATE(cbidate) FROM cashbank_inout a WHERE a.cbiid=$cbiid");
      		$cbistatus=$base->dbGetOne("SELECT cbistatus FROM cashbank_inout a WHERE a.cbiid=$cbiid");      
    	}
      	
      	$gcid = intval($gcid);
    	$sql = "select a.isocode||'-'|| a.description from gl_currency a where gcid=".$gcid;
    	$gccom = $base->dbGetOne($sql);

    	$sql = "--SELECT 'Cash / Tunai', 1 as payment_type UNION 
      		SELECT 'Giro', 2 as payment_type UNION
      		SELECT 'Transfer', 3  as payment_type
      		ORDER BY payment_type";
	    $rp = $base->dbQuery($sql);

	    $sql = "SELECT coacode||' '||coaname,coaid  
      		    FROM gl_coa 
      		    WHERE default_account='V_LIABILITY_ACCT' AND is_valid='t'
      	      ";
    	$r1 = $base->dbquery($sql);
	// GIRO ......
	/*if (($bank_id)&&($paytype==2)){
      		$tot = 0;      
      		$tpl->assign('giro_form','');
      		$tpl->defineDynamicBlock(array('giro_list'));      
      		$addsql = '';
      		if ($reado=='readonly') $addsql = " AND cbiid=$cbiid";//jgn tampilkan giro selain yg dipilih
      		$sql = "select * from gl_giro a where a.bank_coid=$bank_id and (a.giro_status=2 or cbiid=$cbiid) $addsql AND supplier_coid=$coid order by glgid";
      		$rs  = $base->dbQuery($sql);
      		if ($rs->EOF)
        		$tpl->assign('giro_list','');      
      		$giro = $this->get_var('giro',array());
      
      		while(!$rs->EOF){
        		if ($giro[$rs->fields['glgid']]==$rs->fields['giro_value'])
          			$checked = 'checked';
        		else
          			$checked = '';

        		if(count($giro)==0){
          			$checked = ($rs->fields['cbiid']?'checked':'');
        		}         

        		if ($reado=='readonly')
          			$checked .= " disabled";

        		$tpl->assignDynamic('giro_list', array(
          			'glgid'       => $rs->fields['glgid'],
          			'giro_code'   => $rs->fields['giro_code'],
          			'value'       => $rs->fields['giro_value'],        
          			'giro_value'  => $this->format_money($base,$rs->fields['giro_value']),
          			'check'       => $checked,
        		));
		$tot += ($checked=="")?0:$rs->fields['giro_value'];
        	$tpl->parseConcatDynamic('giro_list');
        	$rs->moveNext();
      	}
      	$tpl->assign('TOTAL',$this->format_money($base,$tot));      
    	}
    	else      
      		$tpl->assign('giro_form','display:none');        
      	*/	
      		
      	$tpl->assign(array(
      		'Bank'     	=> $base->getLang('Bank'),
      		'Tanggal'     	=> $base->getLang('Tanggal'),
      		'VBANK'     	=> $bank2,
        	'AP_DOKTER'     => $base->getLang('DOCTORS PAYABLE LIST'),
        	'Nama_Dokter'   => $base->getLang('Nama Dokter'),
        	'LSTDOKTER'     => $cb_doc,
        	'VMOD'          => $this->get_var('mod'),
        	'Lihat'         => $base->getLang('Lihat'),
        	'ref_id' => $gaaid,
		      'tid_tpo' => $tid_tpo,
		      'sjln' => $sjln,
		      'MYAMOUNT' => $MYAMOUNT,
		      'cbiid' => $cbiid,
		      'cbistatus' => $this->get_var('cbistatus',$rscb->fields['cbistatus']),
		      'cbidate' => $this->get_var('cbidate',($cbiid!=0)? $rscb->fields['cbidate']:date('d-m-Y')),
        	'paydate' => $this->get_var('paydate',($cbiid!=0)? $rscb->fields['paydate']:date('d-m-Y')),
        	'paycode' => $this->get_var('paycode',$rscb->fields['paycode']),
		      'payket' => $this->get_var('payket',$rscb->fields['payket']),
        	'cbinote' => $this->get_var('cbinote',$rscb->fields['cbinote']),
        	//'paytype' 	=> $rp->getMenu2('paytype', $this->get_var('paytype',$rscb->fields['paytype']), false, false, 0, 'class="box" //onChange="if (this.value==2) {MWJ_findObj(\'paytype1\').style.display=\'none\';MWJ_findObj(\'paytype2\').style.display=\'none\';MWJ_findObj(\'paytype3\').style.display=\'none\';MWJ_findObj(\'paytype4\').style.display=\'\';}else{MWJ_findObj(\'paytype1\').style.display=\'\';MWJ_findObj(\'paytype2\').style.display=\'\';MWJ_findObj(\'paytype3\').style.display=\'\';MWJ_findObj(\'paytype4\').style.display=\'none\';}" '.$disabled),
        	'paytype' 	=> $rp->getMenu2('paytype', $this->get_var('paytype',$rscb->fields['paytype']), false, false, 0, 'class="box" id="paytype" '),
        	//'showt' => intval($this->get_var('paytype',$rscb->fields['paytype']))<=2 ? 'none':'', 
        	'bank_id' => $r2b->getMenu2('bank_id', $bank_id, false, false, 0, 'class="box" id="bank_id" onChange="changeBank(frm1)" '.$disabled),	      
        	//'payment_hutang' => $r2->getMenu2('payment_hutang', $this->get_var('payment_hutang',$arr_coaid[0]), false, false, 0, 'class="box"'.$disabled),
	      	//'vpayment_hutang_amount' => $this->get_var('payment_hutang_amount',$arr_debet[0]),
	      	//'vpayment_hutang_note' => $this->get_var('payment_hutang_note',$arr_note[0]),
		      'gcid' => $gccom,      
	      	//'payment_coaid' => $r1->getMenu2('payment_coaid', $this->get_var('payment_coaid',$arr_coaid[1]), false, false, 0, 'class="box"'.$disabled),
	      	//'vpayment_coaid_amount' => $this->get_var('payment_coaid_amount',$arr_credit[1]),
	      	//'vpayment_coaid_note' => $this->get_var('payment_coaid_note',$arr_note[1]),
      	));
      $tpl->assign(array(
          'VDOKTER' 	=> $rs->fields['nama'],
          'WTH' 	=> $base->getLang('PPH'),
          'DOC_ID' 	=> $doctor_id,
          'SID'    	=> MYSID,
          'DOCTOR PAYABLE DETAIL'=>$base->getLang('DOCTOR PAYABLE DETAIL'),
          'CREATE_AP_PAYMENT'=>$base->getLang('CREATE AP PAYMENT'),
          'Nama_Dokter'=>$base->getLang('nama dokter'),
          'No. RM'=>$base->getLang('No. RM'),
          'Nama_Pasien'=>$base->getLang('Nama Pasien'),
          'No.REG'=>$base->getLang('No.REG'),
          'No.Bill'=>$base->getLang('No.Bill'),
          'Total_Biaya_Dokter'=>$base->getLang('Total Biaya Dokter'),
          'Status_Pembayaran'=>$base->getLang('Status Pembayaran'),
          'Bill_Total'=>$base->getLang('Total Tagihan'),
          'Total_Payment'=>$base->getLang('Total Pembayaran'),
          'Fungsi'=>$base->getLang('Fungsi'),
          'Tanggal_Masuk'=>$base->getLang('Tanggal Masuk'),
          'Tanggal_Keluar'=>$base->getLang('Tanggal Keluar'),
          'Cetak_Detail'=>$base->getLang('Cetak detail'),
          'AP CREATE DATE'=>$base->getLang('AP CREATE DATE'),
          'AMOUNT PAID'=>$base->getLang('Amount Paid'),
          'O/S AMOUNT'=>$base->getLang('O/s Amount'),
          'AGE_AP'=>$base->getLang('Aging'),
        ));
        
        if($doctor_id!=0)
        	$sql_wh=" AND ap.pid={$doctor_id}";
          $sql = "SELECT d.pid,h.regpid,format_id_date(c.reg_date) AS tgl,ap.bpid,myconcats(d.name_real,d.name_marga) as nama,ap.amsid,ap.apdate,ap.amount,ap.pph_doc,ap.status,ap.amount_paid,(ap.amount-ap.amount_paid) AS os_amount,AGE(date(now()),date(ap.apdate)) AS age
            ,ap.old_patient,ap.old_billno,ap.old_regpid,h.bill_no,h.bill_type
          		FROM ap_medical_service ap 
              LEFT JOIN bill_patient h ON (ap.bpid=h.bpid)
              LEFT JOIN bill_patient_row a ON (ap.bpid=a.bpid)
              LEFT JOIN regpatient c ON (h.regpid=c.regpid)
              LEFT JOIN person d ON (c.pid=d.pid)
              		WHERE
                	(ap.status=0 OR (ap.amount<>ap.amount_paid))
                	$sql_wh
              		GROUP BY 
               		ap.status,format_id_date(c.reg_date),ap.amsid,ap.amount,ap.amount_paid,os_amount,ap.apdate,nama,h.regpid,d.pid,ap.bpid,age,ap.pph_doc
                  ,ap.old_patient,ap.old_billno,ap.old_regpid,h.bill_no,h.bill_type
              		ORDER BY age DESC
              	";
      //echo $sql;
      $rs = $base->dbquery($sql);
      $number=1;
      if($rs->EOF){
      		$tpl->assign('row','');
      		$tpl->assign('DISP','none');
	    }
	    else{
		    $tpl->assign('DISP','');
      		while (!$rs->EOF){
        		if($rs->fields['pid']=='0'){
          			$nama=$this->_get_patient_bebas_name($base,$rs->fields['regpid']);
        		}
        		else{
          			$nama=$rs->fields['nama'];
        		}

            $tgl = $rs->fields['tgl'];

        		//echo $rs->fields['os_amount'];
        		if($rs->fields['status']==1 && $rs->fields['os_amount']<1)
        			$dsb = "disabled";
        		else
        			$dsb = "";

            $bill = $rs->fields['bill_type'].'-'.$rs->fields['bill_no'];
            if (intval($rs->fields['regpid']) == 0) //pau:data migrasi
            {
              $sql = "SELECT a.regpid,a.pid,b.name_real,format_id_date(a.reg_date) AS tgl FROM regpatient a,person b WHERE a.pid=b.pid AND a.regpid=".intval($rs->fields['old_regpid']);
              $rsn = $base->dbquery($sql);
              $rs->fields['pid'] = $rsn->fields['pid'];
              $rs->fields['regpid'] = $rsn->fields['regpid'];
              $nama = $rsn->fields['old_patient'] . $rsn->fields['name_real'];
              $bill = $rs->fields['old_billno'];
              $tgl = $rsn->fields['tgl'];
            }
            
        		$tpl->assignDynamic('row', array(
		          'NO' 		=> $number,
		          'DOC_ID' 	=> $rs->fields['doctor_id'],
		          'VSUB_DOC'   	=> $this->format_money($base,$rs->fields['amount']),
		          'VAMT_PAID'   => $this->format_money($base,$rs->fields['amount_paid']),
		          //'VOS_AMT'   => $rs->fields['os_amount'],
		          'SID'    	=> MYSID,
		          'AMSID'    	=> $rs->fields['amsid'],
		          'BPID'    	=> $rs->fields['bpid'],
		          'VRM'    	=> $this->get_medical_record_id($rs->fields['pid']),
		          'VREG'   	=> $this->get_admit_id($rs->fields['regpid']),
		          'VBILL'  	=> $bill,//$rs->fields['bpid'],
		          'VPPH'  	=> $this->format_money($base,$rs->fields['pph_doc']),
		          'VAMOUNT_PAID'=> $this->format_money($base,$rs->fields['amount_paid']),
		          //'VAMOUNT'	=> $this->format_money($base,$rs->fields['amount']),
		          'VOS_AMOUNT'  => $this->format_money($base,$rs->fields['os_amount']),
		          'VNAME'  	=> $nama,
		          'VREGDATE'  	=> $tgl,
		          'VAGE_AP'  	=> $rs->fields['age'],
		          'VAP_CREATE_DATE' =>$rs->fields['apdate'],
		          'DISABLE' 	=>$dsb,
			      ));
        		$tpl->parseConcatDynamic('row');
        		$rs->moveNext();
        		$number++;
      		}
      	}
      //echo $sql;
      $this->tpl = $tpl;
  }/*}}}*/

  // Function name    : sub_act_doctor_paid_ap
  // Author           : rio@labs.karet.org
  // Create Date      : Fri Sep 28 21:42:04 WIT 2007
  // Description      : Fungsi untuk mengupdate table ap_medical_service, sebagai tanda sudah pernah dibayar, sekaligus 
  //                    insert ke table ap_medical_service_log sebagai data history pembayaran.
  //                    Fungsi untuk memasukan data ke table cashbank_inout sebagai header dan cashbank_inoutdetail debagai detai pembayaran 
  //                    dan akan diproses oleh triger untuk perlakuan akuntansinya.
  	function sub_act_doctor_paid_ap($base)/*{{{*/
  	{
  		//$base->db->debug = true;
    		//$doctor_id=$this->P['doctor_id'];    
      $base->kcfg['soft_error'] = true;
    		$doctor_id=$this->get_var('doctor_id');    
    		if($this->get_var('act')=="edit"){
    			// ngambil nilai pph_doc ke global_setup    			
    			//$sql_p = "SELECT setup_value FROM global_setup WHERE setup_group ='accounting' AND setup_name = 'pph_doc'";		
    			$sql_p = "SELECT tax_rate FROM emp WHERE pid={$doctor_id}";		
			$pph_ = $base->dbGetone($sql_p);
      if (intval($pph_)==0)
      {
    		$sql_p = "SELECT setup_value FROM global_setup WHERE setup_group ='accounting' AND setup_name = 'pph_doc'";		
			  $pph_ = $base->dbGetone($sql_p);
      }

      //print_r($this->Q);exit;

      $base->db->beginTrans();
      $ok = true;

			foreach($this->Q as $row => $data_item){	
				if(substr($row,0,5)=="value"){					
					$key = substr($row,5);					
					$nilai = str_replace(".","",$data_item);
					$total_amount+=$nilai;
				}
			}
			$total_pph=$total_amount*$pph_;
    			// Iwenk: Insert ke table cashbank_inout sebagai header    	    			
    			// case (paytype) ->>> 1:cash 2:cash; 3:bank transfer;
    			$cbidate 		= $this->Q['cbidate'];
    			$cbinote 		= $this->Q['cbinote'];
		    	$paytype 		= $this->Q['paytype'];
		    	$paydate 		= $this->Q['paydate'];
		    	$payrel 		= $this->Q['payrel'];
		    	$payket 		= $this->Q['payket'];
		    	$bank_id 		= $this->Q['bank_id'];
		    	$pay_amount 		= $total_amount;
		    	$pay_amount_curr	= $this->Q['pay_amount_curr'];
		    	$pph			= $this->Q['pph'];
		    	$pph_curr		= $this->Q['pph_curr'];
		    	
		    	// ngambil next id_sequence nya :
		        $sql = "SELECT nextval('cashbank_inout_cbiid_seq')";
		        $cbiid = $base->dbGetOne($sql);
		        $rcd['cbiid']	=$cbiid;		    	
		    	// cbitype=4 : khusus untuk pembayaran dokter di table cashbank_inout
		        $rcd['cbitype']		= 4;		        
		        $rcd['cbinote']		= $cbinote;
		        $rcd['cbidate']		= $cbidate;
		        // sementara cbistatus diset = 1 karena NOT NULL, artinyanya status udah di transfer 
		        // tp blm tau jg, harus nanya lagi pa luki
		        $rcd['cbistatus']	= 1;
		        $rcd['paytype']		= $paytype;
		        $rcd['paycode']		= $paycode;
		        $rcd['paydate']		= $paydate;
		        $rcd['payrel']		= $payrel;
		        $rcd['payket']		= $payket;
		        $rcd['bank_id']		= $bank_id;
		        $rcd['pay_amount']	= $pay_amount;
		        $rcd['pay_amount_curr']	= $pay_amount_curr;
		        $rcd['pph']		= $total_pph;
		        $rcd['pph_curr']	= $pph_curr;
		        $rcd['create_id']	= $_SESSION['userdata']->pid;
			$rcd['create_time']	= date('Y-m-d H:i:s');
		        
		        $sql = "SELECT * FROM cashbank_inout WHERE 1=2";
		        $rs = $base->dbQuery($sql);
		        $req = $base->db->getInsertSQL($rs,$rcd);		        		        
            //die($req);
            if ($ok)
            {
  		        $ex_ = $base->dbQuery($req);
              $ok = $ex_;
              if (!$ok) $this->err_msg = $base->db->errormsg();
            }
            else
            {
              $base->db->rollbackTrans();
              die("ERROR: ".$this->err_msg);
            }
		        //echo $req."<br>";
		        echo"<pre>";
		        //print_r($this->Q);
		        echo"</pre>";
	      		//foreach($this->P['amsid'] as $data => $row){
            		$number=1;
	      		foreach($this->Q as $row => $data_item){	
				if(substr($row,0,5)=="value"){	      				
					//print_r ($this->Q);
				      	$key = substr($row,5);										
					$nilai = str_replace(".","",$data_item);
					$pph_detail=$nilai*$pph_;
					$bpid = $this->Q["bpid".$key];      										
		      			//$amount_paid = str_replace(".","",$this->P['os_amount'][$row]);
	      				// Iwenk: Insert ke cashbank_inoutdetail sebagai detail dari table cashbank_inout      
	      				// ref_id=amsid : referensi didapat dari id table ap_medical_services				
				    	$rc['cbiid']	= $cbiid;
				        $rc['ref_id']	= $key;
				        $rc['credit']	= $nilai;		        				        
				        $rc['pph']	= $pph_detail;				        
				        $rc['create_id']	= $_SESSION['userdata']->pid;
				        $rc['create_time']	= date('Y-m-d H:i:s');
				        $sql = "SELECT * FROM cashbank_inoutdetail WHERE 1=2";
				        $rs_2 = $base->dbQuery($sql);
				        $req_2 = $base->db->getInsertSQL($rs_2,$rc);
                if ($ok)
                {
  				        $ex_2 = $base->dbQuery($req_2);			        
                  $ok = $ex_2;
                  if (!$ok) $this->err_msg = $base->db->errormsg();
                }
                else
                {
                  $base->db->rollbackTrans();
                  die("ERROR: ".$this->err_msg);
                }
                
				    	$amsid 		= $key;
				        //echo "$req_2<br>";
					// --------------------------------------------------------------------------------------------------
	        			//Update table ap_medical_service, untuk merubah status pembayaran dan jumlah amount yg dibayar
	        			$amount_paid_before=$base->dbGetOne("SELECT amount_paid FROM ap_medical_service WHERE amsid=".$amsid);	        				        			
	        			$os_amount = str_replace(".","",$nilai);
	        			$amount_paid= $amount_paid_before+$os_amount;        				        		
	        			
	        			//$pph_doc_before=$base->dbGetOne("SELECT pph_doc FROM ap_medical_service WHERE bpid=".$bpid);	        			
	        			//$pph_doc_now= $pph_doc_before+$pph_detail;        			
	        			$sql="UPDATE ap_medical_service 
	        				    SET amount_paid=$amount_paid,
	                  				status=1,
	                  				--pph_doc=$pph_doc_now,
		                  			modify_id={$_SESSION['userdata']->pid},
	                  				modify_time=NOW()
		              			WHERE amsid=".$amsid;				
		              		//echo "$sql<br>";
                if ($ok)
                {
  		        		$rs = $base->dbquery($sql);
                  $ok = $rs;
                  if (!$ok) $this->err_msg = $base->db->errormsg();
                }
                else
                {
                  $base->db->rollbackTrans();
                  die("ERROR: ".$this->err_msg);
                }
		        		
		        		// Insert into table ap_medical_service_log, sebagai log pembayaran dokter
		        		$record['bpid']=$bpid;
		        		$record['create_id']=$_SESSION['userdata']->pid;
			        	$record['amount_paid']=$amount_paid;
			        	$record['pph_doc']=$pph_detail;
		        		$sql = "SELECT * FROM ap_medical_service_log WHERE 1=2";	        		
		        		$rs = $base->dbQuery($sql);
		        		$sql = $base->db->getInsertSQL($rs,$record);
                if ($ok)
                {
  		        		$ex  = $base->dbQuery($sql);
                  $ok = $ex;
                  if (!$ok) 
                  { 
                    $this->err_msg = $base->db->errormsg();
                    $base->db->rollbackTrans();
                    die("ERROR: ".$this->err_msg);
                  }
                }
                
		        	}
			      }

            //Update table cashbank_inout set cbistatus=4 untuk memberi signal ke triger supaya memasukan transaksi ke gl trans
            $sql_update = "UPDATE cashbank_inout SET cbistatus=4,ref_id={$doctor_id} WHERE cbiid={$cbiid}";
            if ($ok)
            {
              $rs_update = $base->dbQuery($sql_update); 
              $ok = $rs_update;
              if (!$ok) 
              { 
                $this->err_msg = $base->db->errormsg();
                $base->db->rollbackTrans();
                die("ERROR: ".$this->err_msg);
              }
            }

            if ($ok)
            {
              $base->db->commitTrans();
            }
			//die();
      			die("<script language='javascript'>alert('Data saved'); window.location.replace('?mod=doctor_ap&cmd=list_ap_step2&dolist=yes&doctor_id=".$doctor_id."&".MYSID."');document.frm.submit();</script>");
    		}
    		else
        {
      		die("<script language='javascript'>alert('No was data saved !'); window.location.replace('?mod=doctor_ap&cmd=list_ap_step2&dolist=yes&doctor_id=".$doctor_id."&".MYSID."');document.frm.submit();</script>");
    		}    		
  	}/*}}}*/

  function sub_list_doctor_payment_OLD ($base)/*{{{*/
  {
    loadclass('modules.autogen');
    $tpl = $base->_get_tpl('one_var.html');
    $urladd = "?mod={$srcmod}&cmd=input_payment&__submenu=6";
    $key = strtolower($this->get_var('key'));

    $tpl->Assign('ONE',"<form id=x name=x><input type=button class=buttons onClick=\"location.replace('?mod=doctor_ap&cmd=input_payment&".MYSID."')\" value=\"Add Doctor Payment A/P\"></form><br>");
    $tpl->parseConcat();

    $sql = "SELECT DATE(a.cbidate),b.nama,a.pay_amount, a.pph FROM cashbank_inout a
      LEFT JOIN list_dokter b ON (a.ref_id=b.pid)
      WHERE a.cbitype=4 {OWHERE}";

    //hack: set global values for autogen
    $ag = new autogen($base,'dummy');
    $ag->sub_preprocess($base,'list_payment','list');
    //hack: replace sql from us
    $ag->modval['list']['sql'] = $sql;
    $ag->modval['list']['search_fields'] = "f[c.coname]=Supplier&f[cbidate]=Tanggal&f[format_paycode(d.outcode,a.form_id,cbidate)]=Payment#&";
    $ag->modval['list']['search_date_range'] = "f[cbidate]=y";
    //filter
    $ag->modval['list']['filter_fields'] = "f[cbistatus@eq@2]=Status Not Processed&f[cbistatus@eq@4]=Status Approved&f[cbistatus@eq@1]=Status Rejected&f[cbistatus@ne@-1]=ALL";
    //export to excell
    $ag->modval['list']['export_xls'] = 'y';

    $ag->modval['list']['gridHeader'] = "f[]=Doctor&f[]=PAYCODE&f[]=DATE&f[]=PAYTYPE&f[]=AMOUNT&f[]=STATUS";
    $ag->do_list($base);
    $tpl->assign('ONE',$ag->tpl,'template');$tpl->parseConcat();

    

    $this->tpl = $tpl;

  }/*}}}*/
  
  function sub_list_doctor_payment($base)/*{{{*/
  {
  	#$base->db->debug = true;
  	$tpl = $base->_get_tpl('doctor_list_payment.html');
	$tpl->defineDynamicBlock('row');
	
	$doc_id = $this->get_var('doc_id',0);
	$cbistatus = $this->get_var('cbistatus',2);
	
	$select_1=($cbistatus==1)?'selected':'';
	$select_2=($cbistatus==2)?'selected':'';
	$select_4=($cbistatus==4)?'selected':'';
	$select_0=($cbistatus==0)?'selected':'';
    $tgl1 = $this->get_var('tgl1',date('01-m-Y'));
    $tgl2 = $this->get_var('tgl2',date('d-m-Y'));
	
	$tpl->assign(array(
		'SELECT_1'	=> $select_1,
		'SELECT_2'	=> $select_2,
		'SELECT_4'	=> $select_4,
		'SELECT_0'	=> $select_0,
		'TITLE'		=> $base->getlang('PEMBAYARAN HUTANG DOKTER'),
        'vtgl1'     =>  $tgl1,
        'vtgl2'     =>  $tgl2,
	));
	//$base->db->debug = true;
	$sql = "SELECT 	a.*,b.name_real,b.pid
					,(SELECT SUM(x.debet)-SUM(x.credit) FROM cashbank_inoutdetail x WHERE x.cbiid=a.cbiid) - a.pph AS cbid_amount
			FROM    cashbank_inout a, person b
			WHERE  	a.ref_id=b.pid
					AND a.cbitype=4 
			";
    if($doc_id!=0)
    $add_sql .= " AND a.ref_id=$doc_id";
    
    if($cbistatus!=0)
    $add_sql .=" AND a.cbistatus=$cbistatus";
    
	$sql = "SELECT a.cbistatus,a.ref_id, a.cbiid, a.paycode, a.paydate,a.cbidate, b.name_real, b.pid, SUM(c.debet - c.credit) - a.pph AS cbid_amount
            FROM cashbank_inout a
            INNER JOIN person b ON a.ref_id = b.pid
            INNER JOIN cashbank_inoutdetail c ON a.cbiid=c.cbiid
            WHERE a.cbitype = 4 AND date(a.paydate) BETWEEN date('$tgl1') AND date('$tgl2') $add_sql
            GROUP BY a.cbistatus,a.ref_id, a.cbiid, a.paycode, a.paydate,a.cbidate, b.name_real, b.pid, a.pph, a.prev_payment
            ORDER BY a.paydate, b.name_real";
    
	if(!empty($this->P))  
        $arr=$this->P;
    else if(!empty($this->Q)) 
        $arr=$this->Q;
    
    // add---------------
    $p = new TeraNavbar($base,'row');
    $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
    
    $base->kcfg['maxnum'] = 250;
    if ($this->get_var('xls') == 'yes')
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
	
	if($rs->EOF)
	{
		$tpl->assign('row' , '');
	}
	
	$imgstat[2] = 'images/mark2.gif';
	$imgstat[4] = 'images/mark4.gif';
	$imgstat[1] = 'images/mark1.gif';
	$no = 1;
	while(!$rs->EOF)
	{
		$imgstat2 = $imgstat[$rs->fields['cbistatus']];
		$status = '<a  href="?mod=doctor_ap&cmd=input_payment&cbiid='.$rs->fields['cbiid'].'&doc_id='.$rs->fields['ref_id'].'&'.MYSID.'"><img src="'.$imgstat2.'" border="0"></a>';
		// $print_detail = ($rs->fields['cbistatus'] == 2 || $rs->fields['cbistatus'] == 4) ? 
  //     '<img src="images/icon/printer.png" height=18 width=16 title="Print Detail" onClick="NewWindow(\'?mod=doctor_ap_popup&cmd=print_ap_doctor_payment_old24April2013&cbiid='.$rs->fields['cbiid'].'&doc_id='.$rs->fields['ref_id'].'&'.MYSID.'\', \'detail_doc_payment\',900,600,\'yes\')" style="cursor:pointer;" />' : '';
    $print_detail = ($rs->fields['cbistatus'] == 2 || $rs->fields['cbistatus'] == 4) ? 
      '<img src="images/icon/printer.png" height=18 width=16 title="Print Detail" onClick="NewWindow(\'cetak.php?mod=doctor_ap_popup&cmd=print_payment_ap_doctor_new&is_rekap=no&cbiid='.$rs->fields['cbiid'].'&doc_id='.$rs->fields['ref_id'].'&'.MYSID.'\', \'detail_doc_payment\',900,600,\'yes\')" style="cursor:pointer;" />' : '';
    $excel_detail = ($rs->fields['cbistatus'] == 2 || $rs->fields['cbistatus'] == 4) ? 
      '<img src="images/icon/sysmex.png" height=18 width=16 title="Excel Detail" onClick="NewWindow(\'cetak.php?mod=doctor_ap_popup&cmd=print_payment_ap_doctor_new&is_rekap=no&is_excel=t&cbiid='.$rs->fields['cbiid'].'&doc_id='.$rs->fields['ref_id'].'&'.MYSID.'\', \'detail_doc_payment\',900,600,\'yes\')" style="cursor:pointer;" />' : '';
    	$dp = new dateparse;
        $tpl->assignDynamic('row',array(
    			'VNO'		=> $no,
    			'VDOC'		=> $rs->fields['name_real'],
    			'VPAYCODE'	=> $rs->fields['paycode'],
    			'VDATE'		=> $dp->dbtstamp2string($rs->fields['paydate']),
          'VDATE2'   => $dp->dbtstamp2string($rs->fields['cbidate']),
    			'VAMOUNT'	=> $this->format_money($base,$rs->fields['cbid_amount']),
    			'VSTATUS'	=> $status,
					'PRINT_DETAIL'  => $print_detail,
					'EXCEL_DETAIL'  => $excel_detail,
    	));
        $no++;
    	$tpl->parseConcatDynamic('row');
    	$rs->moveNext();
	}
	
	$sql_list_dok ="SELECT a.name_real, a.pid 
                    FROM person a
                    --INNER JOIN cashbank_inout b ON a.pid=b.ref_id 
                    WHERE a.is_doctor='t' AND a.is_del='f' -- AND b.cbitype=4
                    --GROUP BY a.name_real, a.pid
                    ORDER BY a.name_real
                    ";
                    
    $rs_doc = $base->dbQuery($sql_list_dok);
  $tpl->assign(array(
    'cb_doc'  => $rs_doc->getMenu2('doc_id', $doc_id, true, false, 0, 'class="box"'),
  ));
	
	$this->tpl = $tpl;
  }/*}}}*/
  
  function sub_kwitansi_doctor_payment($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('print_kwitansi_doctor_payment.html');
    $cbiid = $this->get_var('cbiid',0);
    $doc_id = $this->get_var('doc_id');
    $nama = $this->get_var('pembayar');
    $print = $this->get_var('prin');
    
    if($print == 'yes')
      $tpl = $base->_get_tpl('print_kwitansi_doctor_payment_2.html');
    
    $dp = new dateparse();
    
    $sql = "SELECT a.*,b.name_real,b.pid, to_char(paydate, 'd Month yyyy') as payment_date
            ,(SELECT SUM(x.debet)-SUM(x.credit) FROM cashbank_inoutdetail x WHERE x.cbiid=a.cbiid) AS cbid_amount
            , a.modify_id
            FROM    cashbank_inout a, person b
            WHERE  a.ref_id=b.pid
            AND a.cbitype=4 AND cbiid=".$cbiid."";
    $rs = $base->dbQuery($sql);
    
    $vlogo = $base->dbgetone("SELECT data FROM configs WHERE confname = 'logo_print' ");
		$vcompanyname = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_name' ");
		$vcompanyaddress = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_address' ");
		$vcompanyphone = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_phone' ");
		$vcompanyfax = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_fax' ");
		$vcompanycity = $base->dbgetone("SELECT data FROM configs WHERE confname = 'city' ");
		$vcompanyprovinsi = $base->dbgetone("SELECT data FROM configs WHERE confname = 'provinsi' ");
    
    $terbilang = $base->money2string($rs->fields['cbid_amount'],$_SESSION['language']);
    $tpl->assign(array(
      'NAMA'    => $nama,
      'VPAYNO'  => $rs->fields['paycode'],
      'VDOKTER' => $rs->fields['name_real'],
      'BAYAR'   => $this->format_money($base, $rs->fields['cbid_amount']),
      'VDATE'   => $rs->fields['payment_date'],
      'VTERBILANG'  => $terbilang . ' RUPIAH',
      'Sudah terima dari'	=> $base->getLang('Sudah terima dari'),
      'Banyaknya uang'	=> $base->getLang('Banyaknya uang'),
			'Untuk pembayaran'	=> $base->getLang('Untuk pembayaran'),
      'DOKTER'  => $base->getLang('Dokter'),
      'Jumlah'			=> $base->getLang('Jumlah'),
      'DATE'				=> $dp->dbtstamp2string(date('Y-m-d')),
			'VLOGIN'			=> $base->dbGetOne("SELECT name_real FROM person WHERE pid=".$rs->fields['modify_id'].""),
      'Tutup'				=> $base->getLang('tutup'),
			'Cetak'				=> $base->getLang('Cetak'),
      'CBIID'       => $cbiid,
      'DOC_ID'      => $doc_id,
      'TEXT_BAYAR'  => 'Jasa Dokter',
      
      'VLOGO' => $vlogo,
			'VCOMPANY' => $vcompanyname,
			'VADDRESS' => $vcompanyaddress,
			'VPHONE' => $vcompanyphone,
			'VFAX' => $vcompanyfax,
			'VCITY' => $vcompanycity,
			'VPROV' => $vcompanyprovinsi,
    ));
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_print_ap_doctor_payment($base)/*{{{*/
  {
	$tpl = $base->_get_tpl('print_jasa_dokter.html');
	if($this->get_var('exc')=='t')
        {
                $tpl = $base->_get_tpl("print_jasa_dokter_exc.html");
                header('content-type: application/vnd.ms-excel');
                header('Content-Disposition: attachment; filename=print_kwitansi_jasa_dokter.'.xls);
        }
	$d = new dateparse();
	$cbiid=$this->get_var('cbiid');
	$doc_id=$this->get_var('doc_id');
	if($_SESSION['userdata']->pid=='1') $base->db->debug =false;
	$sql = "select a.ref_id, to_char(a.cbidate, 'Month YYYY') as tgl, b.name_real as dr_name, 
					(a.pay_amount-a.pph) as total_jasa_bersih, a.pph, 
					sum(case when c.cbid_type is null then c.debet else 0 end) as jumlah_jasa,
					sum(case when c.cbid_type=2 and c.debet>0 then c.debet else 0 end) as jumlah_penambahan,
					sum(case when c.cbid_type=2 and c.credit>0 then c.credit else 0 end) as jumlah_pengurangan,
					sum(c.debet) as jasa_bruto, sum(d.amount_gross) as gross, a.gross_addless
			from cashbank_inout a
				inner join person b on a.ref_id=b.pid
				inner join cashbank_inoutdetail c on a.cbiid=c.cbiid 
				left join ap_medical_service d on d.amsid=c.ref_id
			where a.cbitype = 4 and a.cbiid={$cbiid}
			group by a.ref_id, a.cbidate, b.name_real, a.pay_amount, a.pph, a.gross_addless";
	$rs = $base->dbQuery($sql);
	
	loadclass('nominal');
	$nm = new nominal;

	$ada = $base->dbGetOne("SELECT count(1) FROM list_dokter_perawat a, doctor_dept b 
							WHERE a.empid=b.empid AND b.did IN (15,16) AND a.pid=".$rs->fields['ref_id']);
	$rs->fields['total_jasa_bersih'] = round($rs->fields['total_jasa_bersih']);
	if($ada>0)
		$rs->fields['jasa_kena_pajak'] = $rs->fields['jumlah_jasa']+$rs->fields['gross_addless']+$rs->fields['jumlah_penambahan']-$rs->fields['jumlah_pengurangan'];
	else
		$rs->fields['jasa_kena_pajak'] = $rs->fields['gross']+$rs->fields['gross_addless']+$rs->fields['jumlah_penambahan']-$rs->fields['jumlah_pengurangan'];
	$rs->fields['jasa_bruto'] = $rs->fields['jumlah_jasa']+$rs->fields['jumlah_penambahan']-$rs->fields['jumlah_pengurangan'];

	$potongan = $base->dbGetOne("select sum(credit) from cashbank_inoutdetail WHERE cbiid={$cbiid} AND ref_id<0 AND cbid_type = 1");

	$tpl->assign(array(
		'cbiid' => $cbiid,
		'doc_id' => $doc_id,
		'vperiode' => $rs->fields['tgl'],
		'vuntuk_jasa_dokter' => $rs->fields['dr_name'],
		'vsebesar_nominal' => $this->format_money($base, $rs->fields['total_jasa_bersih']),		
		'vsebesar' => $base->money2string($rs->fields['total_jasa_bersih'], $_SESSION['language']) . ' RUPIAH',
		'vjumlah_jasa' => $this->format_money($base, $rs->fields['jumlah_jasa']),
		'vjumlah_penambahan' => $this->format_money($base, $rs->fields['jumlah_penambahan']),
		'vjumlah_pengurangan' => $this->format_money($base, $rs->fields['jumlah_pengurangan']),
		'vjasa_bruto' => $this->format_money($base, $rs->fields['jasa_bruto']),
		'vjasa_kena_pajak' => $this->format_money($base, $rs->fields['jasa_kena_pajak']),
		'vpph21' => $this->format_money($base, $rs->fields['pph']),
		'vtotal_jasa_bersih' => $this->format_money($base, $rs->fields['total_jasa_bersih']),
		'vpotongan' => $this->format_money($base, $potongan),
		'sid' => MYSID
	));
	
	//header
	$vlogo = $base->dbgetone("SELECT data FROM configs WHERE confname = 'logo_print' ");
	$vcompanyname = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_name' ");
	$vcompanyaddress = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_address' ");
	$vcompanyphone = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_phone' ");
	$vcompanyfax = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_fax' ");
	$vcompanycity = $base->dbgetone("SELECT data FROM configs WHERE confname = 'city' ");
	$vcompanyprovinsi = $base->dbgetone("SELECT data FROM configs WHERE confname = 'provinsi' ");
	$vcompanynpwp = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_npwp' ");

	$tpl->assign(array(
			'VLOGO' => $base->kcfg['url'].$vlogo,
			'VCOMPANY' => $vcompanyname,
			'VADDRESS' => $vcompanyaddress,
			'VPHONE' => $vcompanyphone,
			'VFAX' => $vcompanyfax,
			'VCITY' => $vcompanycity,
			'VPROV' => $vcompanyprovinsi,
			'VNPWP' => $vcompanynpwp,
			'VTANGGAL'  => $d->isodate2string(date('Y-m-d')),
			'vhour'  => date('H:i:s'),
			
			'Kwitansi Jasa Dokter' => $base->getLang('Kwitansi Jasa Dokter'),
			'Periode' => $base->getLang('Periode'),
			'Sudah Terima Dari' => $base->getLang('Sudah Terima Dari'),
			'Untuk Jasa Dokter' => $base->getLang('Untuk Jasa Dokter'),
			'Sebesar' => $base->getLang('Sebesar'),
			'Jasa Dokter' => $base->getLang('Jasa Dokter'),
			'Jumlah Jasa' => $base->getLang('Jumlah Jasa'),
			'Jumlah Penambahan' => $base->getLang('Jumlah Penambahan'),
			'Jumlah Pengurangan' => $base->getLang('Jumlah Pengurangan'),
			'Jasa Brutto' => $base->getLang('Jasa Brutto'),
			'Jasa Kena Pajak' => $base->getLang('Jasa Kena Pajak'),
			'Pajak PPh 21' => $base->getLang('Pajak PPh 21'),
			'Total Jasa Bersih' => $base->getLang('Total Jasa Bersih'),
			'Potongan' => $base->getLang('Potongan'),
			'Jumlah Potongan' => $base->getLang('Jumlah Potongan'),
			'sid' => MYSID
	));
	
	$this->tpl = $tpl;
  }/*}}}*/
  
  function sub_print_ap_doctor_payment_old24April2013($base)/*{{{*/
  {
	#if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
   // $tpl = $base->_get_tpl('print_ap_doctor_payment.html');
    $tpl = $base->_get_tpl('print_payment_ap_doctor.html');
    $tpl->defineDynamicBlock(array('row','row_addlessap','row_addless'));
    $doc_id = $this->get_var('doc_id',0);
    $cbiid = $this->get_var('cbiid',0);
    $d = new dateparse();
    
	$sql_ket = "SELECT payket,paycode,paydate,paytype FROM cashbank_inout WHERE cbiid=$cbiid ";
	$rs_ket = $base->dbquery($sql_ket);
	$tpl->assign(array(
		'CARA_BAYAR'	=> $base->getlang("Cara Pembayaran"),
		'NOREK'			=> $base->getlang("Nomor Rekening"),
		'TGL_BAYAR'		=> $base->getlang("Tanggal Pembayaran"),
		'KETERANGAN'	=> $base->getlang("Keterangan"),
		'VCARA_BAYAR'	=> ($rs_ket->fields['paytype'] == 3)? 'Transfer' : 'Lainnya' ,
		'VNOREK'		=> $rs_ket->fields['paycode'],
		'VTGL_BAYAR'	=> $d->dbtstamp2string($rs_ket->fields['paydate']),
		'VKETERANGAN'	=> $rs_ket->fields['payket'],
	));
	
    if($cbiid==0)
  	{

      $sql = "SELECT f.bill_date ,a.*,f.bill_type||'-'|| f.bill_no AS billno,format_rm(g.pid) AS mrno,h.name_real, i.ifirm_name
  				FROM   ap_medical_service a, bill_patient f, 
					regpatient g 
						LEFT JOIN insurance_firm i ON (g.ifirm_id = i.ifirm_id), 
					person h
  				WHERE  a.pid='".$doc_id."' AND a.status=0
  					   AND a.amount_paid < a.amount
  					   AND a.bpid=f.bpid AND f.regpid=g.regpid AND g.pid=h.pid
               ORDER BY f.bpid,a.amount
  				";
  	}
  	else
  	{
  		$sql = "SELECT f.bill_date ,a.*,b.debet,f.bill_type||'-'|| f.bill_no AS billno,format_rm(g.pid) AS mrno,h.name_real, g.no_reg,
                        (a.amount_gross) AS myamount_gross, i.ifirm_name
						, (CASE WHEN g.ifirm_id > 0 THEN 't' ELSE 'f' END) as is_asuransi, g.is_inpatient
				        , (SELECT x.bpayid FROM bill_patient_payment x WHERE x.bpid=a.bpid AND x.pay_type=2 AND x.cc_status_done<>'2' LIMIT 1) as cc
  				FROM   ap_medical_service a
                 JOIN (
                	   SELECT SUM(CASE WHEN a.is_gross_net='t' THEN sales_rs ELSE 0 END) AS bhp_alat, doctor_id, bpid 
                	   FROM bill_patient_row a 
                       WHERE a.bpid NOTNULL AND a.doctor_id NOTNULL AND a.cost_dr<>0
                       GROUP BY doctor_id, bpid
                       
                     ) bil ON(bil.bpid=a.bpid AND a.pid=bil.doctor_id)    
                  , cashbank_inoutdetail b, bill_patient f, 
				  regpatient g LEFT JOIN 
					insurance_firm i ON (g.ifirm_id = i.ifirm_id)
				  , person h
  				WHERE  a.amsid=b.ref_id
  					   AND b.cbiid=".$cbiid." AND b.cbid_type IS NULL
  					   AND a.bpid=f.bpid AND f.regpid=g.regpid AND g.pid=h.pid
               ORDER BY (CASE WHEN g.ifirm_id > 0 THEN 't' ELSE 'f' END) DESC, g.is_inpatient, f.bpid,a.amount
  				";
  	}
  	$rs  = $base->dbQuery($sql);
    //echo "<pre>{$sql}</pre>";
    if($rs->EOF)
      $tpl->assign('row', '');
    
    $total = 0;
    $vno = 1;
    $total_gross = 0;
	$total_cc = 0;
	$is_asuransi = $is_rawat = "";
    while(!$rs->EOF)
    {
		if($is_asuransi != $rs->fields['is_asuransi'])
		{
			$is_asuransi = $rs->fields['is_asuransi'];
			$pelunasan = '<tr><td colspan="8" class="label td_border">'.($is_asuransi=='t'?$base->getLang('PELUNASAN PERIODE SEBELUMNYA'):$base->getLang('PELUNASAN BULAN INI')).'</td></tr>';
		}
		else
		{
			$pelunasan = '';
		}
		
		if($is_rawat != $rs->fields['is_inpatient'])
		{
			$is_rawat = $rs->fields['is_inpatient'];
			$typerawat = '<tr><td colspan="8" class="label td_border">'.($is_rawat=='t'?$base->getLang('RAWAT INAP'):$base->getLang('RAWAT JALAN')).'</td></tr>';
		}
		else
		{
			$typerawat = '';
		}
		
      $tpl->assignDynamic('row', array(
        'VTGL_AP_DOKTER'      => $d->isodate2string($rs->fields['apdate']),
        'VTGL_BILL'      => $d->dbtstamp2string($rs->fields['bill_date']),
		'VNO'			=> $vno,
        'VNAMA_PASIEN'  => $rs->fields['name_real'],
        'VNO_REG'       => $rs->fields['no_reg'],
        'VPEN'       => $rs->fields['ifirm_name'],
		'VGROSS'		=> $this->format_money($base, $rs->fields['myamount_gross']),
		'VSALESRS'		=> $this->format_money($base, $rs->fields['myamount_gross'] - $rs->fields['amount']),
        'VJUMLAH'       => $this->format_money($base, $rs->fields['amount']),
		'PELUNASAN'		=> $pelunasan,
		'TYPERAWAT'		=> $typerawat,
		'VTB'			=> ($rs->fields['cc'] > 0) ? 'c' : '',
      ));
	  $total_cc += ($rs->fields['cc'] > 0) ? $rs->fields['amount'] : 0;
	  $total_gross += $rs->fields['myamount_gross'];
      $total += $rs->fields['amount'];
	$vno ++;
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }
	
	#add/less
	$sql = "SELECT ref_id,debet,credit,cbdnote,coaid,cbid_type FROM cashbank_inoutdetail WHERE cbiid=".$cbiid." AND ref_id<0 AND cbid_type IN (1,2)";
  	$rs_min = $base->dbQuery($sql);
    
	if ($rs_min->EOF) {
		$tpl->assign('row_addlessap','');
		$tpl->assign('row_addless','');
	} else {
		$nref = 0;
		$tot_db_ap = $tot_cr_ap = 0;
		while(!$rs_min->EOF)
		{ //if($cbiid == 0) $rs_min->fields['ref_id'] = --$nref;		
			if($rs_min->fields['cbid_type']==1)
			{
				$tot_db += $rs_min->fields['debet'];
				$tot_cr += $rs_min->fields['credit'];
				$db_cr = ($rs_min->fields['debet'] == 0) ? $rs_min->fields['credit']: $rs_min->fields['debet'] ;
				
				$tpl->assignDynamic('row_addless', array(
					'keterangan'	=> $rs_min->fields['cbdnote'],
					'db/cr'			=> ($rs_min->fields['debet'] == 0) ? 'Cr' : 'D',
					'VADD_LESS'	=> $this->format_money($base,$db_cr),
				));
				$tpl->parseConcatDynamic('row_addless');
			}
			else #add/less AP
			{							
				$tot_db_ap += $rs_min->fields['debet'];
				$tot_cr_ap += $rs_min->fields['credit'];
				$db_cr_ap = ($rs_min->fields['debet'] == 0) ? $rs_min->fields['credit']: $rs_min->fields['debet'] ;
				
				$tpl->assignDynamic('row_addlessap', array(
					'keterangan'	=> $rs_min->fields['cbdnote'],
					'db/cr'			=> ($rs_min->fields['debet'] == 0) ? 'Cr' : 'D',
					'VADD_LESS_AP'	=> $this->format_money($base,$db_cr_ap),
				));
				$tpl->parseConcatDynamic('row_addlessap');				  
			}
		  
			$rs_min->moveNext();
		}
	}
	
	if($tot_cr == 0 && $tot_db ==0)	
		$tpl->assign('row_addless','');
	
	if($tot_cr_ap == 0 && $tot_db_ap ==0)	
		$tpl->assign('row_addlessap','');
	
/*
    $coaid_pot_cc = $base->dbGetOne("SELECT b.coaid FROM global_setup a, gl_coa b WHERE b.coacode=a.setup_value AND setup_name='potongan_cc'");
	if($cbiid != 0) 
      $tot_pot_cc = $base->dbGetOne("SELECT credit FROM cashbank_inoutdetail WHERE cbiid=".$cbiid." AND coaid=".$coaid_pot_cc." AND cbid_type=3");
*/


      
    $coaid_keskar = $base->dbGetOne("SELECT b.coaid FROM global_setup a, gl_coa b WHERE b.coacode=a.setup_value AND setup_name='potongan_rs'");
	if($cbiid != 0) 
      $tot_keskar = $base->dbGetOne("SELECT COALESCE(credit,0) as credit FROM cashbank_inoutdetail WHERE cbiid=".$cbiid." AND coaid=".$coaid_keskar." AND cbid_type=5");
	  
    $pph21 = $base->dbGetOne("SELECT pph FROM cashbank_inout WHERE cbiid=".$cbiid);
    $doc_name = $base->dbGetOne("SELECT name_real FROM person WHERE pid=".$doc_id);
    $bayar_hutang = $tot_bayar_hutang = $base->dbGetOne("SELECT credit FROM cashbank_inoutdetail WHERE cbiid=".$cbiid." AND ref_id=".$doc_id." AND cbdnote LIKE 'Pembayaran Hutang Pasien Dijamin Dokter%'");
    $pot_rajal = $base->dbGetOne("SELECT credit FROM cashbank_inoutdetail WHERE cbid_type = 21 AND cbiid = ".$cbiid);
    $pot_ranap = $base->dbGetOne("SELECT credit FROM cashbank_inoutdetail WHERE cbid_type = 22 AND cbiid = ".$cbiid);
	
	// total kartu kredit		
	$vcc = $total_cc;
    
    $tpl->assign(array(
      'TANGGAL'     => $base->getLang('Tanggal Cetak'),
      'NAMA_PASIEN' => $base->getLang('Nama Pasien'),
      'NO_REG'  => $base->getLang('No. Reg'),
      'JUMLAH'  => $base->getLang('Jumlah'),
      'SUBTOTAL_AP'   => $base->getLang('Sub Total A/P'),
      'PPH21'   => $base->getLang('Pajak Penghasilan (PPh 21)'),
      'POT_CC'   => $base->getLang('Potongan Kartu Kredit(2%)'),
      'KESKAR'   => $base->getLang('Potongan Rumah Sakit(10%)'),
      'TOTAL_RECEIVE' => strtoupper($base->getLang('Total yang diterima')),
      'VSUB_TOTAL_GROSS'  => $this->format_money($base, $total_gross),
	  'VSUB_TOTAL_RS'	=> $this->format_money($base, $total_gross - $total),
      'VSUB_TOTAL_AP'  => $this->format_money($base, $total),
      'VPPH21'  => $this->format_money($base, $pph21),
      'VPOT_CC'  => $this->format_money($base, $tot_pot_cc),
      'VKESKAR'  => ($tot_keskar > 0 ) ? "(" . $this->format_money($base, $tot_keskar) . ")" : 0 ,
      'VTOTAL_RECEIVE'  => $this->format_money($base, ($total-$pph21-$bayar_hutang-$tot_pot_cc-$tot_keskar+$tot_db_ap-$tot_cr_ap+$tot_db-$tot_cr-$pot_rajal-$pot_ranap)),
      'VNAMA_DOCTOR'  => $doc_name,
      'NAMA_DOCTOR' => $base->getLang('Nama Dokter'),
      'VTANGGAL'  => $d->isodate2string(date('Y-m-d')),
      'HUTANG_DR' => $base->getLang('Pembayaran hutang pasien dijamin dokter'),
      'HUTANG_PASIEN' => $base->getLang('Hutang pasien dijamin dokter'),
      'VHUTANG_DR'  => $this->format_money($base, $bayar_hutang),
      'VHUTANG_PASIEN'  => $this->format_money($base, $bayar_hutang),
	  
	  'SUB_TOTAL_ADDLESSAP'	=> $base->getLang('Sub Total Add/Less A/P'),
	  'SUB_TOTAL_ADDLESS'	=> $base->getLang('Sub Total Add/Less'),
	  'VSUB_TOTAL_ADDLESSAP'=> $this->format_money($base,$tot_db_ap-$tot_cr_ap),
	  'VSUB_TOTAL_ADDLESS'=> $this->format_money($base,$tot_db-$tot_cr),
	  'TOTAL A/P'=> $base->getlang('Total A/P'),
	  'VTOTAL_AP'=> $this->format_money($base,$total+$tot_db_ap-$tot_cr_ap),
	  'TGL_AP_DOKTER'=> $base->getlang('Tanggal AP Dokter'),
	  'NO'=> $base->getlang('No'),
	  'TGL_BILL'=> $base->getlang('Tanggal Bill'),
	  'TYPE BAYAR'=> $base->getlang('Type Bayar'),
	  'KARTU KREDIT'=> $base->getlang('Kartu Kredit'),
	  'VCC' => $this->format_money($base, $vcc),
	  'PENJAMIN'		=> $base->getlang('Penjamin'),
	  'TARIFDR'		=> $base->getlang('Tarif Dokter'),
    'SUBTOTAL'    => $base->getlang('Subtotal'),
    'POT_RAJAL'   => $this->format_money($base, $pot_rajal),
	  'POT_RANAP'		=> $this->format_money($base, $pot_ranap),
    ));

	// start: rincian pajak
	//$total_gross = 0;
	$txt_total_gross = "";
	$calpph21 = "";
	/*
	$sqa = "SELECT format_rm(g.pid) AS mrno,h.name_real, g.no_reg,(a.amount_gross - bil.bhp_alat) AS amount_gross
			  FROM   ap_medical_service a
			  JOIN (
                	   SELECT SUM(cost_other_orig+cost_jp_orig) AS bhp_alat, doctor_id, bpid 
                	   FROM bill_patient_row a 
                       WHERE a.bpid NOTNULL AND a.doctor_id NOTNULL AND a.cost_dr<>0
                       GROUP BY doctor_id, bpid
                       
                     ) bil ON(bil.bpid=a.bpid AND a.pid=bil.doctor_id)
			  
			  , cashbank_inoutdetail b, bill_patient f, person h, regpatient g
                LEFT JOIN insurance_firm penjamin ON(penjamin.ifirm_id=g.ifirm_id)
			  WHERE  a.amsid=b.ref_id
				AND b.cbiid={$cbiid} AND b.cbid_type IS NULL
				AND a.bpid=f.bpid AND f.regpid=g.regpid AND g.pid=h.pid				
              ORDER BY f.bpid,a.amount";
	$ra = $base->dbQuery($sqa);
	
	while(!$ra->EOF)
	{
		$txt_total_gross .= '<span style="float:right;"><b>' . $this->format_money($base, $ra->fields['amount_gross']) . '</b></span>(A/P) No.Reg: ' . $ra->fields['no_reg'] . ' - ' . $ra->fields['name_real'] . '('.$ra->fields['mrno'].')<br>';
		$total_gross += $ra->fields['amount_gross'];
		$ra->moveNext();
	}
	*/
	
	//$base->db->debug = true;
	$addless_ap = $this->_tot_addless_ap($base,$cbiid);
	$ap_rad = $this->_tot_ap_rad($base,$cbiid,$doc_id);
	$ap_lab = $this->_tot_ap_lab($base,$cbiid,$doc_id);
	$ap_med = $this->_tot_ap_med($base,$cbiid,$doc_id);
	
	$txt_total_gross .= '<span style="float:right;"><b>' . $this->format_money($base,$total_gross) . '</b></span>Total Gross <strong>(C)</strong>:<br>';
	$txt_total_gross .= '<span style="float:right;"><b>' . $this->format_money($base, $addless_ap) . '</b></span>Add/Less A/P <strong>(B)</strong>:<br>';
	$txt_total_gross .= '<span style="float:right;"><b>' . $this->format_money($base, $ap_rad) . '</b></span>Outstanding Radiologi:<br>';
	$txt_total_gross .= '<span style="float:right;"><b>' . $this->format_money($base, $ap_lab) . '</b></span>Outstanding Laboratorium:<br>';
	$txt_total_gross .= '<span style="float:right;"><b>' . $this->format_money($base, $ap_med) . '</b></span>Outstanding Medical Equipment:<br>';
	
	$total_addless_ap = $addless_ap + $ap_rad + $ap_lab + $ap_med;
	
	$total_gross += $total_addless_ap;
	
	$sqb = "SELECT SUM(a.pph) as pph, SUM(b.cbid_amount) as cbid_amount
            FROM cashbank_inout a
            JOIN (SELECT cbiid, SUM(COALESCE(cbid_amount,0)) as cbid_amount FROM (
            	  SELECT cbiid, c.amount_gross as cbid_amount 
                  FROM cashbank_inoutdetail b, ap_medical_service c
                  WHERE b.ref_id=c.amsid AND b.cbid_type IS NULL
            	    
                  UNION ALL
                  SELECT cbiid, (COALESCE(debet,0)-COALESCE(credit,0)) as cbid_amount
                  FROM cashbank_inoutdetail
                  WHERE ref_id IN (-1,-2,-3,-4,-5) AND cbid_type=2
                  )ax GROUP BY cbiid
              ) b ON (a.cbiid=b.cbiid)
            WHERE  a.cbitype=4 AND a.ref_id={$doc_id} AND a.cbistatus=4
              AND date_part('year',paydate)=".date('Y')." AND a.cbiid <> {$cbiid}";
	$rb = $base->dbQuery($sqb);
	
	//opening balance gross income dan pph21
    $opbal = unserialize($base->dbGetOne("SELECT history FROM emp WHERE pid={$doc_id}"));
    if (!is_array($opbal)) $opbal = array();
    
    $gross_addless_prev = $base->dbGetOne("SELECT SUM(gross_addless) FROM cashbank_inout WHERE ref_id={$doc_id} AND cbiid<>".$cbiid." AND date_part('year',paydate)=".date('Y'));
    
    $sql = "SELECT date_part('year',cbidate) AS thn FROM cashbank_inout WHERE cbiid=".$cbiid;
    $thn = $base->dbGetOne($sql);
	
    $opbal_gross = $opbal[$thn]['gross'];
	$opbal_tax = $opbal[$thn]['tax'];
	$prev_tax_payment = $rb->fields['pph'] + $opbal_tax;
	
	$txt_total_gross .= '<span style="float:right;"><b>'.$this->format_money($base, $rb->fields['cbid_amount']+$gross_addless_prev) . '</b></span>Previous Total Gross Income:<br>';
	$txt_total_gross .= '<span style="float:right;"><b>'.$this->format_money($base, $opbal_gross) . '</b></span>Gross Income Opening Balance:<br>';
	
	$total_gross += ($rb->fields['cbid_amount'] + $opbal_gross + $gross_addless_prev);
	
	$gross_addless_ap = $base->dbGetOne("SELECT gross_addless FROM cashbank_inout WHERE cbiid=".$cbiid);
	$txt_total_gross .= '<span style="float:right;"><b>'.$this->format_money($base, $gross_addless_ap) . '</b></span>Gross Add/Less A/P:<br>';
	$total_gross += $gross_addless_ap;
	
	$cek_npwp = $base->dbGetOne('SELECT npwp FROM emp WHERE pid='.$doc_id);
	
	$txt_total_gross .= "<hr>";
	
	$taxable_income = 0.5 * $total_gross; //penghasilan kena pajak = 50%*gross income
	$calpph21 .= "50% * {$this->format_money($base, $total_gross)} = {$this->format_money($base, $taxable_income)} <br>";
    $tax = 0;
    
    $tax_calc = array(
      500000000 => 0.3,
      250000000 => 0.25,
      50000000  => 0.15,
      0         => 0.05
    );
    
    do
    {
      foreach($tax_calc as $k => $v)
      {
        //echo "$k:$v<br>\n";
        if($taxable_income > $k)
        {
          $amount = ($taxable_income - $k);		  
          $mytax = $v * $amount;
          $tax += $v * $amount;
		  
		  $calpph21 .= "{$this->format_money($base, $taxable_income)} - {$this->format_money($base, $k)} = {$this->format_money($base, $amount)} <br>";
		  $calpph21 .= ($v*100) . "% * {$this->format_money($base, $amount)} = {$this->format_money($base, $mytax)} <br>";
          break;
        }
      }
       
      $taxable_income -= $amount;
      
    }while($taxable_income != 0);
	
	if($cek_npwp == '')
	{
		$calpph21 .= "{$this->format_money($base, $tax)} * <b style=\"color:#f00;\">120%</b> = ".$this->format_money($base, ($tax*1.2))." <br>";
        $tax = $tax*1.2;		
	}
	
	$calpph21 .= "{$this->format_money($base, $tax)} - {$this->format_money($base, $prev_tax_payment)} = ".$this->format_money($base, ($tax - $prev_tax_payment))." <br>";
	$tax -= $prev_tax_payment;
	
	$tpl->assign(array(
        'RINCIAN'                         => $base->getLang('Rincian Pajak Penghasilan (PPh 21)'),
        'Current Total Gross Income'      => $base->getLang('Current Total Gross Income'),
        'Previous Total Income Tax 21'    => $base->getLang('Previous Total Income Tax 21'),
        'NPWP (Tersedia/Tidak Tersedia)'  => $base->getLang('NPWP (Tersedia / Tidak Tersedia)'),
        'Tidak Tersedia berarti naik'     => $base->getLang('Tidak Tersedia Berarti Naik'),
        'PPh21 calculation'               => $base->getLang('PPh21 Calculation'),
		'Rincian Pajak Penghasilan (PPh 21)' => $base->getLang('Rincian Pajak Penghasilan (PPh 21)'),
		'CURRGROSS' => $txt_total_gross.'<span style="text-align:right"><b>'.$this->format_money($base, $total_gross).'</b></span>',
		'VPREVTAX21' => $this->format_money($base, $prev_tax_payment),
		'VDOCNPWP' => $cek_npwp?"Tersedia":"Tidak Tersedia",
		'VCALPPh21' => $calpph21,
	));
	// end: rincian pajak
	
	//header
	$vlogo = $base->dbgetone("SELECT data FROM configs WHERE confname = 'logo_print' ");
	$vcompanyname = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_name' ");
	$vcompanyaddress = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_address' ");
	$vcompanyphone = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_phone' ");
	$vcompanyfax = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_fax' ");
	$vcompanycity = $base->dbgetone("SELECT data FROM configs WHERE confname = 'city' ");
	$vcompanyprovinsi = $base->dbgetone("SELECT data FROM configs WHERE confname = 'provinsi' ");
	$vcompanynpwp = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_npwp' ");

	$tpl->assign(array(
			'VLOGO' => $vlogo,
			'VCOMPANY' => $vcompanyname,
			'VADDRESS' => $vcompanyaddress,
			'VPHONE' => $vcompanyphone,
			'VFAX' => $vcompanyfax,
			'VCITY' => $vcompanycity,
			'VPROV' => $vcompanyprovinsi,
			'VNPWP' => $vcompanynpwp,
	));
    $this->tpl = $tpl;
  }/*}}}*/
  
  function sub_print_ap_doctor_payment_old24April2013_old30Nov2013($base)/*{{{*/
  {
	#if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
    $tpl = $base->_get_tpl('print_ap_doctor_payment.html');
    $tpl->defineDynamicBlock(array('row','row_addlessap','row_addless'));
    $doc_id = $this->get_var('doc_id',0);
    $cbiid = $this->get_var('cbiid',0);
    $d = new dateparse();
    
	$sql_ket = "SELECT payket,paycode,paydate,paytype FROM cashbank_inout WHERE cbiid=$cbiid ";
	$rs_ket = $base->dbquery($sql_ket);
	$tpl->assign(array(
		'CARA_BAYAR'	=> $base->getlang("Cara Pembayaran"),
		'NOREK'			=> $base->getlang("Nomor Rekening"),
		'TGL_BAYAR'		=> $base->getlang("Tanggal Pembayaran"),
		'KETERANGAN'	=> $base->getlang("Keterangan"),
		'VCARA_BAYAR'	=> ($rs_ket->fields['paytype'] == 3)? 'Transfer' : 'Lainnya' ,
		'VNOREK'		=> $rs_ket->fields['paycode'],
		'VTGL_BAYAR'	=> $d->dbtstamp2string($rs_ket->fields['paydate']),
		'VKETERANGAN'	=> $rs_ket->fields['payket'],
	));
	
    if($cbiid==0)
  	{

      $sql = "SELECT f.bill_date ,a.*,f.bill_type||'-'|| f.bill_no AS billno,format_rm(g.pid) AS mrno,h.name_real
  				FROM   ap_medical_service a, bill_patient f, regpatient g, person h
  				WHERE  a.pid='".$doc_id."' AND a.status=0
  					   AND a.amount_paid < a.amount
  					   AND a.bpid=f.bpid AND f.regpid=g.regpid AND g.pid=h.pid
               ORDER BY f.bpid,a.amount
  				";
  	}
  	else
  	{
  		$sql = "SELECT f.bill_date ,a.*,b.debet,f.bill_type||'-'|| f.bill_no AS billno,format_rm(g.pid) AS mrno,h.name_real, g.no_reg,
                        (a.amount_gross) AS myamount_gross
  				FROM   ap_medical_service a
                 JOIN (
                	   SELECT SUM(CASE WHEN a.is_gross_net='t' THEN sales_rs ELSE 0 END) AS bhp_alat, doctor_id, bpid 
                	   FROM bill_patient_row a 
                       WHERE a.bpid NOTNULL AND a.doctor_id NOTNULL AND a.cost_dr<>0
                       GROUP BY doctor_id, bpid
                       
                     ) bil ON(bil.bpid=a.bpid AND a.pid=bil.doctor_id)    
                  , cashbank_inoutdetail b, bill_patient f, regpatient g, person h
  				WHERE  a.amsid=b.ref_id
  					   AND b.cbiid=".$cbiid." AND b.cbid_type IS NULL
  					   AND a.bpid=f.bpid AND f.regpid=g.regpid AND g.pid=h.pid
               ORDER BY f.bpid,a.amount
  				";
  	}
  	$rs  = $base->dbQuery($sql);
    //echo "<pre>{$sql}</pre>";
    if($rs->EOF)
      $tpl->assign('row', '');
    
    $total = 0;
    $total_gross = 0;
    while(!$rs->EOF)
    {
      $tpl->assignDynamic('row', array(
        'VTGL_AP_DOKTER'      => $d->isodate2string($rs->fields['apdate']),
        'VTGL_BILL'      => $d->dbtstamp2string($rs->fields['bill_date']),
        'VNAMA_PASIEN'  => $rs->fields['name_real'],
        'VNO_REG'       => $rs->fields['no_reg'],
		'VGROSS'		=> $this->format_money($base, $rs->fields['myamount_gross']),
		'VSALESRS'		=> $this->format_money($base, $rs->fields['myamount_gross'] - $rs->fields['amount']),
        'VJUMLAH'       => $this->format_money($base, $rs->fields['amount']),
      ));
	  $total_gross += $rs->fields['myamount_gross'];
      $total += $rs->fields['amount'];
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }
	
	#add/less
	$sql = "SELECT ref_id,debet,credit,cbdnote,coaid,cbid_type FROM cashbank_inoutdetail WHERE cbiid=".$cbiid." AND ref_id<0 AND cbid_type IN (1,2)";
  	$rs_min = $base->dbQuery($sql);
    
	if ($rs_min->EOF) {
		$tpl->assign('row_addlessap','');
		$tpl->assign('row_addless','');
	} else {
		$nref = 0;
		$tot_db_ap = $tot_cr_ap = 0;
		while(!$rs_min->EOF)
		{ //if($cbiid == 0) $rs_min->fields['ref_id'] = --$nref;		
			if($rs_min->fields['cbid_type']==1)
			{
				$tot_db += $rs_min->fields['debet'];
				$tot_cr += $rs_min->fields['credit'];
				$db_cr = ($rs_min->fields['debet'] == 0) ? $rs_min->fields['credit']: $rs_min->fields['debet'] ;
				
				$tpl->assignDynamic('row_addless', array(
					'keterangan'	=> $rs_min->fields['cbdnote'],
					'db/cr'			=> ($rs_min->fields['debet'] == 0) ? 'Cr' : 'D',
					'VADD_LESS'	=> $this->format_money($base,$db_cr),
				));
				$tpl->parseConcatDynamic('row_addless');
			}
			else #add/less AP
			{							
				$tot_db_ap += $rs_min->fields['debet'];
				$tot_cr_ap += $rs_min->fields['credit'];
				$db_cr_ap = ($rs_min->fields['debet'] == 0) ? $rs_min->fields['credit']: $rs_min->fields['debet'] ;
				
				$tpl->assignDynamic('row_addlessap', array(
					'keterangan'	=> $rs_min->fields['cbdnote'],
					'db/cr'			=> ($rs_min->fields['debet'] == 0) ? 'Cr' : 'D',
					'VADD_LESS_AP'	=> $this->format_money($base,$db_cr_ap),
				));
				$tpl->parseConcatDynamic('row_addlessap');				  
			}
		  
			$rs_min->moveNext();
		}
	}
	
	if($tot_cr == 0 && $tot_db ==0)	
		$tpl->assign('row_addless','');
	
	if($tot_cr_ap == 0 && $tot_db_ap ==0)	
		$tpl->assign('row_addlessap','');
	
    $coaid_pot_cc = $base->dbGetOne("SELECT b.coaid FROM global_setup a, gl_coa b WHERE b.coacode=a.setup_value AND setup_name='potongan_cc'");
	if($cbiid != 0) 
      $tot_pot_cc = $base->dbGetOne("SELECT credit FROM cashbank_inoutdetail WHERE cbiid=".$cbiid." AND coaid=".$coaid_pot_cc." AND cbid_type=3");

    $coaid_keskar = $base->dbGetOne("SELECT b.coaid FROM global_setup a, gl_coa b WHERE b.coacode=a.setup_value AND setup_name='potongan_keskar'");
	if($cbiid != 0) 
      $tot_keskar = $base->dbGetOne("SELECT credit FROM cashbank_inoutdetail WHERE cbiid=".$cbiid." AND coaid=".$coaid_keskar." AND cbid_type=5");
	  
    $pph21 = $base->dbGetOne("SELECT pph FROM cashbank_inout WHERE cbiid=".$cbiid);
    $doc_name = $base->dbGetOne("SELECT name_real FROM person WHERE pid=".$doc_id);
    $bayar_hutang = $tot_bayar_hutang = $base->dbGetOne("SELECT credit FROM cashbank_inoutdetail WHERE cbiid=".$cbiid." AND ref_id=".$doc_id." AND cbdnote LIKE 'Pembayaran Hutang Pasien Dijamin Dokter%'");
    
    $tpl->assign(array(
      'TANGGAL'     => $base->getLang('Tanggal Cetak'),
      'NAMA_PASIEN' => $base->getLang('Nama Pasien'),
      'NO_REG'  => $base->getLang('No. Reg'),
      'JUMLAH'  => $base->getLang('Jumlah'),
      'SUBTOTAL_AP'   => $base->getLang('Sub Total A/P'),
      'PPH21'   => $base->getLang('Pajak Penghasilan (PPh 21)'),
      'POT_CC'   => $base->getLang('Potongan Kartu Kredit(2%)'),
      'KESKAR'   => $base->getLang('Potongan Keskar(2%)'),
      'TOTAL_RECEIVE' => strtoupper($base->getLang('Total yang diterima')),
      'VSUB_TOTAL_GROSS'  => $this->format_money($base, $total_gross),
	  'VSUB_TOTAL_RS'	=> $this->format_money($base, $total_gross - $total),
      'VSUB_TOTAL_AP'  => $this->format_money($base, $total),
      'VPPH21'  => $this->format_money($base, $pph21),
      'VPOT_CC'  => $this->format_money($base, $tot_pot_cc),
      'VKESKAR'  => $this->format_money($base, $tot_keskar),
      'VTOTAL_RECEIVE'  => $this->format_money($base, ($total-$pph21-$bayar_hutang-$tot_pot_cc-$tot_keskar+$tot_db_ap-$tot_cr_ap+$tot_db-$tot_cr)),
      'VNAMA_DOCTOR'  => $doc_name,
      'NAMA_DOCTOR' => $base->getLang('Nama Doktor'),
      'VTANGGAL'  => $d->isodate2string(date('Y-m-d')),
      'HUTANG_DR' => $base->getLang('Pembayaran hutang pasien dijamin dokter'),
      'HUTANG_PASIEN' => $base->getLang('Hutang pasien dijamin dokter'),
      'VHUTANG_DR'  => $this->format_money($base, $bayar_hutang),
      'VHUTANG_PASIEN'  => $this->format_money($base, $bayar_hutang),
	  
	  'SUB_TOTAL_ADDLESSAP'	=> $base->getLang('Sub Total Add/Less A/P'),
	  'SUB_TOTAL_ADDLESS'	=> $base->getLang('Sub Total Add/Less'),
	  'VSUB_TOTAL_ADDLESSAP'=> $this->format_money($base,$tot_db_ap-$tot_cr_ap),
	  'VSUB_TOTAL_ADDLESS'=> $this->format_money($base,$tot_db-$tot_cr),
	  'TOTAL A/P'=> $base->getlang('Total A/P'),
	  'VTOTAL_AP'=> $this->format_money($base,$total+$tot_db_ap-$tot_cr_ap),
	  'TGL_AP_DOKTER'=> $base->getlang('Tanggal AP Dokter'),
	  'TGL_BILL'=> $base->getlang('Tanggal Bill'),
    ));

	// start: rincian pajak
	//$total_gross = 0;
	$txt_total_gross = "";
	$calpph21 = "";
	/*
	$sqa = "SELECT format_rm(g.pid) AS mrno,h.name_real, g.no_reg,(a.amount_gross - bil.bhp_alat) AS amount_gross
			  FROM   ap_medical_service a
			  JOIN (
                	   SELECT SUM(cost_other_orig+cost_jp_orig) AS bhp_alat, doctor_id, bpid 
                	   FROM bill_patient_row a 
                       WHERE a.bpid NOTNULL AND a.doctor_id NOTNULL AND a.cost_dr<>0
                       GROUP BY doctor_id, bpid
                       
                     ) bil ON(bil.bpid=a.bpid AND a.pid=bil.doctor_id)
			  
			  , cashbank_inoutdetail b, bill_patient f, person h, regpatient g
                LEFT JOIN insurance_firm penjamin ON(penjamin.ifirm_id=g.ifirm_id)
			  WHERE  a.amsid=b.ref_id
				AND b.cbiid={$cbiid} AND b.cbid_type IS NULL
				AND a.bpid=f.bpid AND f.regpid=g.regpid AND g.pid=h.pid				
              ORDER BY f.bpid,a.amount";
	$ra = $base->dbQuery($sqa);
	
	while(!$ra->EOF)
	{
		$txt_total_gross .= '<span style="float:right;"><b>' . $this->format_money($base, $ra->fields['amount_gross']) . '</b></span>(A/P) No.Reg: ' . $ra->fields['no_reg'] . ' - ' . $ra->fields['name_real'] . '('.$ra->fields['mrno'].')<br>';
		$total_gross += $ra->fields['amount_gross'];
		$ra->moveNext();
	}
	*/
	
	//$base->db->debug = true;
	$addless_ap = $this->_tot_addless_ap($base,$cbiid);
	$ap_rad = $this->_tot_ap_rad($base,$cbiid,$doc_id);
	$ap_lab = $this->_tot_ap_lab($base,$cbiid,$doc_id);
	$ap_med = $this->_tot_ap_med($base,$cbiid,$doc_id);
	
	$txt_total_gross .= '<span style="float:right;"><b>' . $this->format_money($base,$total_gross) . '</b></span>Total Gross <strong>(C)</strong>:<br>';
	$txt_total_gross .= '<span style="float:right;"><b>' . $this->format_money($base, $addless_ap) . '</b></span>Add/Less A/P <strong>(B)</strong>:<br>';
	$txt_total_gross .= '<span style="float:right;"><b>' . $this->format_money($base, $ap_rad) . '</b></span>Outstanding Radiologi:<br>';
	$txt_total_gross .= '<span style="float:right;"><b>' . $this->format_money($base, $ap_lab) . '</b></span>Outstanding Laboratorium:<br>';
	$txt_total_gross .= '<span style="float:right;"><b>' . $this->format_money($base, $ap_med) . '</b></span>Outstanding Medical Equipment:<br>';
	
	$total_addless_ap = $addless_ap + $ap_rad + $ap_lab + $ap_med;
	
	$total_gross += $total_addless_ap;
	
	$sqb = "SELECT SUM(a.pph) as pph, SUM(b.cbid_amount) as cbid_amount
            FROM cashbank_inout a
            JOIN (SELECT cbiid, SUM(COALESCE(cbid_amount,0)) as cbid_amount FROM (
            	  SELECT cbiid, c.amount_gross as cbid_amount 
                  FROM cashbank_inoutdetail b, ap_medical_service c
                  WHERE b.ref_id=c.amsid AND b.cbid_type IS NULL
            	    
                  UNION ALL
                  SELECT cbiid, (COALESCE(debet,0)-COALESCE(credit,0)) as cbid_amount
                  FROM cashbank_inoutdetail
                  WHERE ref_id IN (-1,-2,-3,-4,-5) AND cbid_type=2
                  )ax GROUP BY cbiid
              ) b ON (a.cbiid=b.cbiid)
            WHERE  a.cbitype=4 AND a.ref_id={$doc_id} AND a.cbistatus=4
              AND date_part('year',paydate)=".date('Y')." AND a.cbiid <> {$cbiid}";
	$rb = $base->dbQuery($sqb);
	
	//opening balance gross income dan pph21
    $opbal = unserialize($base->dbGetOne("SELECT history FROM emp WHERE pid={$doc_id}"));
    if (!is_array($opbal)) $opbal = array();
    
    $gross_addless_prev = $base->dbGetOne("SELECT SUM(gross_addless) FROM cashbank_inout WHERE ref_id={$doc_id} AND cbiid<>".$cbiid." AND date_part('year',paydate)=".date('Y'));
    
    $sql = "SELECT date_part('year',cbidate) AS thn FROM cashbank_inout WHERE cbiid=".$cbiid;
    $thn = $base->dbGetOne($sql);
	
    $opbal_gross = $opbal[$thn]['gross'];
	$opbal_tax = $opbal[$thn]['tax'];
	$prev_tax_payment = $rb->fields['pph'] + $opbal_tax;
	
	$txt_total_gross .= '<span style="float:right;"><b>'.$this->format_money($base, $rb->fields['cbid_amount']+$gross_addless_prev) . '</b></span>Previous Total Gross Income:<br>';
	$txt_total_gross .= '<span style="float:right;"><b>'.$this->format_money($base, $opbal_gross) . '</b></span>Gross Income Opening Balance:<br>';
	
	$total_gross += ($rb->fields['cbid_amount'] + $opbal_gross + $gross_addless_prev);
	
	$gross_addless_ap = $base->dbGetOne("SELECT gross_addless FROM cashbank_inout WHERE cbiid=".$cbiid);
	$txt_total_gross .= '<span style="float:right;"><b>'.$this->format_money($base, $gross_addless_ap) . '</b></span>Gross Add/Less A/P:<br>';
	$total_gross += $gross_addless_ap;
	
	$cek_npwp = $base->dbGetOne('SELECT npwp FROM emp WHERE pid='.$doc_id);
	
	$txt_total_gross .= "<hr>";
	
	$taxable_income = 0.5 * $total_gross; //penghasilan kena pajak = 50%*gross income
	$calpph21 .= "50% * {$this->format_money($base, $total_gross)} = {$this->format_money($base, $taxable_income)} <br>";
    $tax = 0;
    
    $tax_calc = array(
      500000000 => 0.3,
      250000000 => 0.25,
      50000000  => 0.15,
      0         => 0.05
    );
    
    do
    {
      foreach($tax_calc as $k => $v)
      {
        //echo "$k:$v<br>\n";
        if($taxable_income > $k)
        {
          $amount = ($taxable_income - $k);		  
          $mytax = $v * $amount;
          $tax += $v * $amount;
		  
		  $calpph21 .= "{$this->format_money($base, $taxable_income)} - {$this->format_money($base, $k)} = {$this->format_money($base, $amount)} <br>";
		  $calpph21 .= ($v*100) . "% * {$this->format_money($base, $amount)} = {$this->format_money($base, $mytax)} <br>";
          break;
        }
      }
       
      $taxable_income -= $amount;
      
    }while($taxable_income != 0);
	
	if($cek_npwp == '')
	{
		$calpph21 .= "{$this->format_money($base, $tax)} * <b style=\"color:#f00;\">120%</b> = ".$this->format_money($base, ($tax*1.2))." <br>";
        $tax = $tax*1.2;		
	}
	
	$calpph21 .= "{$this->format_money($base, $tax)} - {$this->format_money($base, $prev_tax_payment)} = ".$this->format_money($base, ($tax - $prev_tax_payment))." <br>";
	$tax -= $prev_tax_payment;
	
	$tpl->assign(array(
		'Rincian Pajak Penghasilan (PPh 21)' => $base->getLang('Rincian Pajak Penghasilan (PPh 21)'),
		'CURRGROSS' => $txt_total_gross.'<span style="text-align:right"><b>'.$this->format_money($base, $total_gross).'</b></span>',
		'VPREVTAX21' => $this->format_money($base, $prev_tax_payment),
		'VDOCNPWP' => $cek_npwp?"Tersedia":"Tidak Tersedia",
		'VCALPPh21' => $calpph21,
	));
	// end: rincian pajak
	
	//header
	$vlogo = $base->dbgetone("SELECT data FROM configs WHERE confname = 'logo_print' ");
	$vcompanyname = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_name' ");
	$vcompanyaddress = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_address' ");
	$vcompanyphone = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_phone' ");
	$vcompanyfax = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_fax' ");
	$vcompanycity = $base->dbgetone("SELECT data FROM configs WHERE confname = 'city' ");
	$vcompanyprovinsi = $base->dbgetone("SELECT data FROM configs WHERE confname = 'provinsi' ");
	$vcompanynpwp = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_npwp' ");

	$tpl->assign(array(
			'VLOGO' => $vlogo,
			'VCOMPANY' => $vcompanyname,
			'VADDRESS' => $vcompanyaddress,
			'VPHONE' => $vcompanyphone,
			'VFAX' => $vcompanyfax,
			'VCITY' => $vcompanycity,
			'VPROV' => $vcompanyprovinsi,
			'VNPWP' => $vcompanynpwp,
	));
    $this->tpl = $tpl;
  }/*}}}*/
  
/*
	 	|	Author	: dadan @ 2008-01-10	|
	 	|	Buat bikin A/P					|
 */
  function sub_input_payment ($base)/*{{{*/
  {
    //if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
  	$tpl = $base->_get_tpl('payment_doctor_edit.html');
  	$tpl->defineDynamicBlock('list_ap');
  	
  	$cbistatus = $this->get_var('cbistatus',2); 
  	$cbiid = $this->get_var('cbiid',0);
  	$doc_id = $this->get_var('doc_id',0);
  	$msg = $this->get_var('msg','f');
  	$cbidate = $this->get_var('cbidate',date("d-m-Y"));
  	$sdate = $this->get_var('sdate',date("d-m-Y"));
    $edate = $this->get_var('edate',date("d-m-Y"));
    $paydate = $this->get_var('paydate',$cbidate);
    $gi = $this->get_var('gi','0');
		$bulan_pajak = intval($this->get_var('bulan_pajak','','txt'));
    $tahun_pajak = $this->get_var('tahun_pajak',date('Y'),'txt');
    $coaid_addless_before_tax = $base->dbGetone("SELECT coaid FROM gl_coa WHERE coacode = '433800'");
    $prev_payment = $this->get_var('prev_payment',0);
    $cbiid_prev = $this->get_var('cbiid_prev');
    $pot_gi = $this->get_var('pot_gi',0);
    $list_bprid = $this->get_var('list_bprid');

    $lookup = array();
    for ($j=1; $j<=10; $j++)
    {
      $lookup[$j] = "<img src='images/icons/soap/his.png' title='Lookup Subledger' onClick=\"NewWindow2('?mod=accounting_noheader&cmd=pop_search_subledger&gltdid=-{$j}&from=dr_ap&coaid=' + MWJ_findObj('coaid_al_ap[-{$j}]').value ,'search_subledger', 800, 800, 'yes'); return false;\" >";
    }

    //opening balance gross income dan pph21
    $opbal = unserialize($base->dbGetOne("SELECT history FROM emp WHERE pid=$doc_id"));
    if (!is_array($opbal)) $opbal = array();

    if ($cbiid != 0)
    {
      //$sql = "SELECT tahun_pajak AS thn FROM cashbank_inout WHERE cbiid=".$cbiid;
      //$thn = $tahun_pajak = $base->dbGetOne($sql);

      //$tgl_payment = $base->dbGetOne("SELECT cbidate FROM cashbank_inout WHERE cbiid = ".$cbiid);
      //$tgl_payment = date('d-m-Y', strtotime($tgl_payment));

			$rs_cbi = $base->dbQuery("SELECT * FROM cashbank_inout WHERE cbiid = ".$cbiid);
      $thn = $tahun_pajak = $rs_cbi->fields['tahun_pajak'];
      $bulan_pajak = $rs_cbi->fields['bulan_pajak'];
      $tgl_payment = date('d-m-Y', strtotime($rs_cbi->fields['cbidate']));
    }
    else
    {
      $thn = $tahun_pajak;
      $tgl_payment = $cbidate;
    }
    $opbal_gross = $opbal[$thn]['gross'];
    $opbal_tax = $opbal[$thn]['tax'];

  	
  	$disp_cancel = "";
  	$readonly2 = "readonly";
  	if($cbiid!=0)
  	{
  		$sql = "SELECT *,TO_CHAR(cbidate, 'DD-MM-YYYY') AS cdate,TO_CHAR(paydate, 'DD-MM-YYYY') AS pdate, gross_addless FROM cashbank_inout WHERE cbiid=".$cbiid;
  		$rs_info = $base->dbQuery($sql);
  		$cbidate = $rs_info->fields['cdate'];
  		$paydate = $rs_info->fields['pdate'];
  		$doc_id  = $rs_info->fields['ref_id'];
  		$pph  	 = $rs_info->fields['pph'];
  		$disabled = "disabled";
  		$readonly = "readonly";
  		$mycbistatus = $rs_info->fields['cbistatus'];
      $gi = $rs_info->fields['guarantee_income'];
      $prev_payment = $rs_info->fields['prev_payment']*1;
      $pot_gi = $rs_info->fields['pot_gi']*1;
      //cancel bisaq di semua saat
  		//$disp_cancel = ($mycbistatus==4)?"none":'';
      $disp_save = "none";
      $lookup = null;
      $lookup = array();

		$sdate = $base->dbGetone("SELECT TO_CHAR(MIN(a.apdate), 'DD-MM-YYYY') FROM ap_medical_service a, cashbank_inoutdetail b WHERE b.ref_id = a.amsid AND b.cbiid = ".$cbiid);
      $edate = $base->dbGetone("SELECT TO_CHAR(MAX(a.apdate), 'DD-MM-YYYY') FROM ap_medical_service a, cashbank_inoutdetail b WHERE b.ref_id = a.amsid AND b.cbiid = ".$cbiid);
  	}
  //echo $pph;
  	if ($mycbistatus==1 || $mycbistatus==4 || $cbiid==0)
  	{
  		$tpl->defineDynamicBlock(array('approval_form'));
  		$tpl->Assign('approval_form','');
		
		if($mycbistatus==1) $disp_cancel = "none";
  	}
  	if ($mycbistatus==4)
  	{
  		$tpl->defineDynamicBlock(array('showhide_save'));
  		$tpl->Assign('showhide_save','');
  		
  		//KODE GL : gltid
  		$sql = "SELECT gltid,glcode FROM v_gl_trans WHERE gttid=19 AND reff_id=".$cbiid."";
  		$rs_vgl = $base->dbQuery($sql);
  		$img_glcode = 'GL# <a href="?mod=accounting_noheader&cmd=detail_jurnal&__submenu=1&drid=&gltid='.$rs_vgl->fields['gltid'].'&'.MYSID.'" onClick="NewWindow(this.href,\'popup_jurnal\',900,600,\'yes\');return false;"><image src="images/icns/browse.gif" border="0" title="Detail");"> '.$rs_vgl->fields['glcode'].'</a>';
    	}
    /**
      if ($mycbistatus =! 4)
      {
        $tpl->defineDynamicBlock(array('cancel'));
        $tpl->Assign('cancel','');
      }
    **/
  
  
  	// COMBO dokter
/*  	if($cbiid!=0)
	{
		$add_table = " , ap_medical_service b";
		$add_filter = " AND a.pid=b.pid";
	}*/
	
	$sql = "SELECT  DISTINCT a.nama,a.pid
				FROM    list_dokter a  $add_table
				WHERE   1=1 $add_filter
				";
	//echo $doc_id;
	//$sql .= ($cbiid == 0) ? "AND b.amount_paid<b.amount" : "";
  	$sql .= ($cbiid != 0)?"AND a.pid=".$doc_id:"";
	$sql .= " ORDER BY a.nama";
  	$rs_doc = $base->dbQuery($sql);

  	// COMBO bank
  	$sql = "SELECT a.coacode||' '||a.coaname,b.coid
        FROM gl_coa a, company0 b
  			--left join company0 b on a.coaid=b.reffid
  			WHERE b.is_bank=true and a.coaid=b.reffid AND b.coid = 102
  			";
  
  	$sql .= ($cbiid!=0)?"AND b.coid=".$rs_info->fields['bank_id']:"";
      $r2b = $base->dbquery($sql);	
    $bank_id =  $this->get_var('bank_id', $rs_info->fields['bank_id']);
  	// PAYTYPE	
  	$sql = "  SELECT 'Cash / Tunai', 1 as payment_type UNION 
  			  --SELECT 'Giro', 2 as payment_type UNION
  			  SELECT 'Transfer', 3  as payment_type
  			  ORDER BY payment_type";
      $rp = $base->dbQuery($sql);
  	
  	// TAX_RATE dokter
  	$sql = "SELECT (CASE WHEN COALESCE(a.tax_rate,0)<>0 THEN a.tax_rate
  					ELSE (SELECT data::NUMERIC FROM configs_rs WHERE confname='doc_tax_rate')
  					END ) AS tax_rate
  			FROM   emp a
  			WHERE  a.pid=".$doc_id."";
  	$tax_rate = $base->dbGetOne($sql);
  	
	$sqldok = "SELECT * FROM emp WHERE pid = ".$doc_id;	
	$rs_dok = $base->dbquery($sqldok);
	
    $norek1 = (trim($this->get_var('norek'))==trim($rs_dok->fields['bank_norek']))?'selected="selected"':'';
    
    $norek2 = (trim($this->get_var('norek'))==trim($rs_dok->fields['bank_norek2']))?'selected="selected"':'';
    
    $list_norek  = '<select name="norek" id="norek">';
    
    if($rs_dok->fields['bank_norek']!='') $list_norek .='<option value="'.$rs_dok->fields['bank_norek'].'" '.$norek1.'>'.$rs_dok->fields["bank_norek"].'</option>';
    
    if($rs_dok->fields['bank_norek2']!='') $list_norek.='<option value="'.$rs_dok->fields['bank_norek2'].'" '.$norek2.'>'.$rs_dok->fields['bank_norek2'].'</option>';
    
    $list_norek .= '</select>';
    
	$guarantee_fee 	= ($rs_dok->fields['guarantee_fee']=='') 	? 0 : round($rs_dok->fields['guarantee_fee']);
	$bank 			= ($rs_dok->fields['bank']=='') 			? '-' : $rs_dok->fields['bank'];
	$bank_cabang 	= ($rs_dok->fields['bank_cabang']=='') 		? '-' : $rs_dok->fields['bank_cabang'];
	$bank_an 		= ($rs_dok->fields['bank_an']=='') 			? '-' : $rs_dok->fields['bank_an'];
	$bank_norek 	= ($rs_dok->fields['bank_norek']=='') 		? '-' : $rs_dok->fields['bank_norek'];
	$npwp 			= ($rs_dok->fields['npwp']=='') 		? '-' : $rs_dok->fields['npwp'];


    for ($j=1; $j<=10; $j++)
    {
      $tpl->Assign('SUBLEDGER'.$j, $lookup[$j]);
    }

	if ($cbiid == 0){
		$arr_thn = explode('-', $cbidate);
		$vgross_addless = '';//$base->dbGetOne("SELECT sum(gross_addless) from cashbank_inout where cbistatus<>1 and date_part('year', cbidate) = '$arr_thn[2]' and ref_id={$doc_id}");
		if($vgross_addless=='') $vgross_addless = 0;
	} else {
		$vgross_addless = $rs_info->fields['gross_addless'];
	}
   
	  $cb_bulan_pajak = "<select name='bulan_pajak' id='bulan_pajak' ".$disabled." onchange='changeList(frm1);'>";
    //echo $bulan_pajak;
    foreach($this->bulan as $i => $blnName)
    {
      if($bulan_pajak==($i))
        $cb_bulan_pajak .= "<option value='".($i)."' selected='selected'>$blnName</option>";
      else
        $cb_bulan_pajak .= "<option value='".($i)."'>$blnName</option>";

    }
    $cb_bulan_pajak .="</select>";

    $cb_tahun_pajak = "<select name='tahun_pajak' id='tahun_pajak'  ".$disabled." onchange='changeList(frm1);'>";
    $tahun1 = date('Y');
    $tahun2 = $tahun1 - 3;
    
    for($i=$tahun1;$i>=$tahun2;$i--){
        if($tahun_pajak==$i)
        $cb_tahun_pajak .="<option value='$i' selected='selected'>$i</option>";
        else    
        $cb_tahun_pajak .="<option value='$i'>$i</option>";
    }
    $cb_tahun_pajak .="</select>";
	
  	$tpl->assign(array(
  		'cbiid'		=> $cbiid,
  		'cb_doc'	=> $rs_doc->getMenu2('doc_id', $doc_id, true, false, 0, 'class="box" id="doc_id" onChange="changeDoctor(frm1)" '.$disabled),
  		//'bank_id' 	=> $r2b->getMenu2('bank_id', $bank_id, true, false, 0, 'class="box" onChange="changeBank(frm1)" '.$disabled),
  		'bank_id' 	=> $r2b->getMenu2('bank_id', $bank_id, true, false, 0, 'class="box" '.$disabled ),
  		'gcid' 		=> $gccom,
  		'paytype' 	=> $rp->getMenu2('paytype',$this->get_var('paytype',3), false, false, 0, 'class="box" onChange="if (this.value==2) {MWJ_findObj(\'paytype1\').style.display=\'none\';MWJ_findObj(\'paytype2\').style.display=\'none\';MWJ_findObj(\'paytype3\').style.display=\'none\';MWJ_findObj(\'paytype4\').style.display=\'\';}else{MWJ_findObj(\'paytype1\').style.display=\'\';MWJ_findObj(\'paytype2\').style.display=\'\';MWJ_findObj(\'paytype3\').style.display=\'\';MWJ_findObj(\'paytype4\').style.display=\'none\';}" '.$disabled),
  		'paycode' 	=> $this->get_var('paycode',$rs_info->fields['paycode']),
  		'paydate' 	=> $paydate,
  		'payket' 	=> $this->get_var('payket',$rs_info->fields['payket']),
  		'cbinote' 	=> $this->get_var('cbinote',$rs_info->fields['cbinote']),
  		'cbidate' 	=> $cbidate,
		'sdate' 	=> $sdate,
		'edate' 	=> $edate,
  		'disabled'	=> $disabled,
  		'reado'		=> $readonly,
  		'reado2'		=> $readonly2,
  		'disp_cancel'	=> $disp_cancel,
		'disp_save' => $disp_save,
  		'MSG'		=> '',
  		'tax_rate'	=> $tax_rate,
  		'VGL'		=> $img_glcode,
  		'pph'		=> $pph,
        'DOC_ID'    => $doc_id,
        'doc_id'    => $doc_id,
		'VDOCBANK'	=> $bank,
		'VDOKCABANG'=> $bank_cabang,
		'VDOKAN'	=> $bank_an,
		'VDOKREK'	=> $list_norek,//$bank_norek,
		'VDOKNPWP'	=> $npwp,
		'KETNPWP'   => ($rs_dok->fields['npwp']=='')    ? 'Tidak Tersedia, Naik:20%' : 'Tersedia',
    'KETNPWP2'   => ($rs_dok->fields['npwp']=='')    ? '* Naik:20%' : '',
		'Guaranteefee' => $base->getLang('Guarantee Fee'),
		'VGuaranteefee'	=> $this->format_money($base,$guarantee_fee),
		'VGuaranteefeeValue'	=> $guarantee_fee,
		'vgross_addless' => $vgross_addless,
    'vgi'                   => $this->format_money($base,$gi),
 	     'SID'   => MYSID,
			 	 'DISPBULANPAJAK'     => $tahun_pajak < 2024 ? 'none' : '',
         'VBULANPAJAK'      => $this->bulan[$bulan_pajak],
         'cb_bulan_pajak'    => $cb_bulan_pajak,
         'cb_tahun_pajak'    => $cb_tahun_pajak,
         'tahun_pajak'    => $tahun_pajak,
      'FIRM_BPJS'    => $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'"),
      
  	));
	
  	/*-------------------- START ADD/LESS --------------------*/	

		// COA
  	$sql = "SELECT 	coacode||' '||coaname AS coaname,coaid
  			FROM 	gl_coa
  			WHERE  	(substr(coacode,1,1) IN ('1','2','4','5','6','7'))
				AND allow_post='t'
				AND coaid NOT IN (6360, 4804)
  			ORDER BY coacode";
  	$rs_coa_al = $base->dbQuery($sql);
  	
	/*Default Jasa Doctor payment dari lab dan radiologi*/
	
	$lab = $this-> _add_laboratory($base,$doc_id,$cbiid);
	$rad = $this-> _add_radiologi($base,$doc_id,$cbiid);
	$med = $this-> _add_medical_equip($base,$doc_id,$cbiid);
	$tpl->assign('PAY_LAB',$lab);
	$tpl->assign('PAY_RAD',$rad);
	$tpl->assign('PAY_MED',$med);
	
	
	/*END Default Jasa Doctor payment dari lab dan radiologi*/
    
  	// Debt - credit
  	$paydb[-1] = $paydb[-2] = $paydb[-3] = $paydb[-4] = $paydb[-5] = 0;
  	$paycr[-1] = $paycr[-2] = $paycr[-3] = $paycr[-4] = $paycr[-5] = 0; 
	
	for ($i=-1;$i>=-10;$i--)
    {
		$paydb_ap[$i] = 0;
		$paycr_ap[$i] = 0;
	}
  	$sql = "SELECT ref_id,debet,credit,cbdnote,coaid,cbid_type FROM cashbank_inoutdetail WHERE cbiid=".$cbiid." AND ref_id<0 AND cbid_type IN (1,2)";
    //$this->myprint_r($sql);
    /*if($cbbid == 0)
    {
      $sql = "SELECT 0 as debet, a.amount as credit, 'Pembayaran Pasien Dijamin Dokter, id.'||bpayid as cbdnote, a.coaid FROM bill_patient_payment a WHERE pay_type=10 AND split_part(replace(description, ' Penjamin.', ''), ' ', 1)::text = '".$doc_id."'"; 
    }*/

  	$rs_min = $base->dbQuery($sql);

	for ($i = -1; $i >= -10; $i--)
      $coaid_al_ap[$i] = $coaid_addless_before_tax;
    
    $nref = 0;
  	while(!$rs_min->EOF)
  	{ //if($cbiid == 0) $rs_min->fields['ref_id'] = --$nref;		
  		if($rs_min->fields['cbid_type']==1)
      {
			$paydb[$rs_min->fields['ref_id']] = intval($rs_min->fields['debet']);
    		$paycr[$rs_min->fields['ref_id']] = intval($rs_min->fields['credit']);
    		$alket[$rs_min->fields['ref_id']] = $rs_min->fields['cbdnote'];
    		$coaid_al[$rs_min->fields['ref_id']] = intval($rs_min->fields['coaid']);
      }
      else #add/less AP
      {
			$paydb_ap[$rs_min->fields['ref_id']] = intval($rs_min->fields['debet']);
    		$paycr_ap[$rs_min->fields['ref_id']] = intval($rs_min->fields['credit']);
    		$alket_ap[$rs_min->fields['ref_id']] = $rs_min->fields['cbdnote'];
    		$coaid_al_ap[$rs_min->fields['ref_id']] = intval($rs_min->fields['coaid']);
			
      }
      
  		$rs_min->moveNext();
	}

	$exclude_coa = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='exclude_al'");
        $sql_coa = '';
        if (empty(array_filter($coaid_al_ap))) {
                $sql_coa = " AND coaid NOT IN (".$exclude_coa.")";
        }

         // COA
        $sql = "SELECT  coacode||' '||coaname AS coaname,coaid
                        FROM    gl_coa
                        WHERE   (substr(coacode,1,1) IN ('1','2','4','5','6','7'))
                                        AND allow_post='t'
                                        $sql_coa
                        ORDER BY coacode";
        $rs_coa_al = $base->dbQuery($sql);
    
    $cb_coa_al_1 = $rs_coa_al->getMenu2('coaid_al[-1]', $coaid_al[-1], true, false, 0, 'class="combobox" id="coaid_al[-1]"'); $rs_coa_al->moveFirst();
  	$cb_coa_al_2 = $rs_coa_al->getMenu2('coaid_al[-2]', $coaid_al[-2], true, false, 0, 'class="combobox" id="coaid_al[-2]"'); $rs_coa_al->moveFirst();
  	$cb_coa_al_3 = $rs_coa_al->getMenu2('coaid_al[-3]', $coaid_al[-3], true, false, 0, 'class="combobox" id="coaid_al[-3]"'); $rs_coa_al->moveFirst();
  	$cb_coa_al_4 = $rs_coa_al->getMenu2('coaid_al[-4]', $coaid_al[-4], true, false, 0, 'class="combobox" id="coaid_al[-4]"'); $rs_coa_al->moveFirst();
  	$cb_coa_al_5 = $rs_coa_al->getMenu2('coaid_al[-5]', $coaid_al[-5], true, false, 0, 'class="combobox" id="coaid_al[-5]"'); $rs_coa_al->moveFirst();

	for ($i=-1;$i>=-5;$i--)
    {
		$cb_coa_al_ap[$i] = $rs_coa_al->getMenu2('coaid_al_ap['.$i.']', $coaid_al_ap[$i], true, false, 0, 'class="combobox" id="coaid_al_ap['.$i.']" '); 
		
		if ( $i > -5 ) $rs_coa_al->moveFirst();
		
		$tpl->assign("COA_AP$i",$cb_coa_al_ap[$i]);
		
		$tpl->assign("ket_ap$i",$alket_ap[$i]);
		$tpl->assign("paydb_ap$i",$paydb_ap[$i]);
		$tpl->assign("paycr_ap$i",$paycr_ap[$i]);
	}
  	
  	$tpl->assign(array(
  		'ket-1'		=> $alket[-1],
  		'ket-2'		=> $alket[-2],
  		'ket-3'		=> $alket[-3],
  		'ket-4'		=> $alket[-4],
  		'ket-5'		=> $alket[-5],
		
  		'paydb-1'	=> $paydb[-1],
  		'paydb-2'	=> $paydb[-2],
  		'paydb-3'	=> $paydb[-3],
  		'paydb-4'	=> $paydb[-4],
  		'paydb-5'	=> $paydb[-5],
		
  		'paycr-1'	=> $paycr[-1],
  		'paycr-2'	=> $paycr[-2],
  		'paycr-3'	=> $paycr[-3],
  		'paycr-4'	=> $paycr[-4],
  		'paycr-5'	=> $paycr[-5],
		
  		'COA-1'		=> $cb_coa_al_1,
  		'COA-2'		=> $cb_coa_al_2,
  		'COA-3'		=> $cb_coa_al_3,
  		'COA-4'		=> $cb_coa_al_4,
  		'COA-5'		=> $cb_coa_al_5,
      
		/*
		'ket_ap-1'		=> $alket_ap[-1],
  		'ket_ap-2'		=> $alket_ap[-2],
  		'ket_ap-3'		=> $alket_ap[-3],
  		'ket_ap-4'		=> $alket_ap[-4],
  		'ket_ap-5'		=> $alket_ap[-5],
		
  		'paydb_ap-1'	=> $paydb_ap[-1],
  		'paydb_ap-2'	=> $paydb_ap[-2],
  		'paydb_ap-3'	=> $paydb_ap[-3],
  		'paydb_ap-4'	=> $paydb_ap[-4],
  		'paydb_ap-5'	=> $paydb_ap[-5],
		
  		'paycr_ap-1'	=> $paycr_ap[-1],
  		'paycr_ap-2'	=> $paycr_ap[-2],
  		'paycr_ap-3'	=> $paycr_ap[-3],
  		'paycr_ap-4'	=> $paycr_ap[-4],
  		'paycr_ap-5'	=> $paycr_ap[-5],
		
  		'COA_AP-1'		=> $cb_coa_al_ap_1,
  		'COA_AP-2'		=> $cb_coa_al_ap_2,
  		'COA_AP-3'		=> $cb_coa_al_ap_3,
  		'COA_AP-4'		=> $cb_coa_al_ap_4,
  		'COA_AP-5'		=> $cb_coa_al_ap_5,
		*/
  	));
	$rs_coa_al->moveFirst();
	$option_coa = '<option></option>';
	if(!$rs_coa_al->EOF){
		foreach($rs_coa_al as $key => $rca){
			$option_coa .= '<option value="'.$rca['coaid'].'">'.$rca['coaname'].'</option>';
		}
	}
	$tpl->assign(array(
		'option_coa' => $option_coa,
	));
  	/*-------------------- END ADD/LESS --------------------*/
  		
  	// APPROVAL history / sejarah approval	
  	// approval log
      $tpl->defineDynamicBlock('log');
      $sql  = "
        SELECT TO_CHAR(al.aldate, 'DD-Mon-YYYY') AS aldate,
  			al.alnote, al.alstatus, p.name_real
  			FROM approval_log al, person p
        WHERE al.alby=p.pid AND al.altype=26 AND ref_id={$cbiid} ";
      $rs = $base->dbQuery($sql);
      
      if ($rs->EOF) $tpl->assign('log', '');
      while(!$rs->EOF)
      {
        $tpl->assignDynamic('log', array(
  		  'log_date'  => $rs->fields['aldate'],
  		  'log_note'  => $rs->fields['alnote'],
  		  'log_by'    => $rs->fields['name_real'],
  		  'log_app'   => $rs->fields['alstatus']==1 ? 'Approved' : 'Rejected',
        ));
        $tpl->parseConcatDynamic('log');
        $rs->moveNext();
      }/**/
  	
  	//$base->db->debug = true;
	//var_dump($cbiid);
  	// SQL buat dynamic row
	$addsql =" AND DATE(a.apdate) BETWEEN '$sdate' AND '$edate'";

    $ifirm_jaspel_bpjs = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'ifirm_jaspel_bpjs'");
	
  	if($cbiid==0)
  	{
  		
  		$sql = "SELECT g.is_inpatient,a.amsid, a.bpid, a.amount, a.apdate, a.apdate_due, a.pid, a.status, a.amount_paid, a.pph_doc, a.old_billno, a.old_patient,
						a.old_regpid, a.amstype, (a.amount_gross) AS amount_gross, --bil.bhp_alat,
						f.bill_type||'-'|| f.bill_no AS billno,format_rm(g.pid) AS mrno,h.name_real
						, coalesce(i.persen_pot_cc,0)*amount as pot_cc,g.regpid as paid, g.no_reg, 
                        CASE WHEN penjamin.ifirm_name ISNULL THEN 'Pribadi' ELSE penjamin.ifirm_name END AS nama_penjamin, g.ifirm_id
              , ((a.amount - a.amount_paid) * 0.6) AS pot_60
  				FROM   ap_medical_service a

                -- query bhp_alat ngga dipake, bikin berat aja, karena subquery wherenya ngga jelas
                /*JOIN (
                	   SELECT SUM(CASE WHEN a.is_gross_net='t' THEN sales_rs ELSE 0 END) AS bhp_alat, a.doctor_id, bpid 
                	   FROM bill_patient_row a 
                          JOIN regpatient b ON a.regpid = b.regpid
                       WHERE a.bpid NOTNULL AND a.doctor_id NOTNULL AND (CASE WHEN b.ifirm_id IN ($ifirm_jaspel_bpjs) THEN TRUE ELSE a.cost_dr<>0 END)
                       GROUP BY a.doctor_id, bpid
                       
                     ) bil ON(bil.bpid=a.bpid AND a.pid=bil.doctor_id)  */
                  , bill_patient f
					LEFT JOIN (SELECT DISTINCT ii.bpid, 0.02 as persen_pot_cc FROM bill_patient_payment ii WHERE ii.pay_type=2 AND ii.cc_status_done='1'
						) i ON (i.bpid=f.bpid)
					, person h, regpatient g
                    LEFT JOIN insurance_firm penjamin ON(penjamin.ifirm_id=g.ifirm_id)
  				WHERE  a.pid='".$doc_id."' AND COALESCE(a.status,0)=0
					---AND (CASE WHEN a.amount >= 0 THEN (a.amount_paid < a.amount) ELSE (a.amount_paid > a.amount) END)
					AND a.bpid=f.bpid AND f.regpid=g.regpid AND g.pid=h.pid
					$addsql
				ORDER BY g.is_inpatient ASC, f.bpid,a.amount
  			   ";
				// $this->myprint_r($sql);
  	}
  	else
  	{
      $sql = "SELECT g.is_inpatient,a.amsid, a.bpid, a.amount, a.apdate, a.apdate_due, a.pid, a.status, a.amount_paid, a.pph_doc, a.old_billno, a.old_patient,
					 a.old_regpid, a.amstype, (a.amount_gross) AS amount_gross, --bil.bhp_alat, 
	  				 b.debet,f.bill_type||'-'|| f.bill_no AS billno,format_rm(g.pid) AS mrno,h.name_real, g.no_reg, 
                     CASE WHEN penjamin.ifirm_name ISNULL THEN 'Pribadi' ELSE penjamin.ifirm_name END AS nama_penjamin, a.norek_dok, g.ifirm_id, b.pot_60, bil.jkp
		     FROM ap_medical_service a
		     INNER JOIN cashbank_inoutdetail b ON a.amsid = b.ref_id
		     INNER JOIN bill_patient f ON a.bpid = f.bpid 
		     INNER JOIN regpatient g ON f.regpid = g.regpid 
		     INNER JOIN person h ON g.pid = h.pid
		     LEFT JOIN insurance_firm penjamin ON penjamin.ifirm_id = g.ifirm_id
		     LEFT JOIN LATERAL (
    SELECT 
	SUM(CASE 
	    WHEN bpr.is_gross_net = 't' THEN
		(COALESCE(bpr.cost_dr, 0) - COALESCE(bpr.selisih_dr,0) + COALESCE(bpr.selisih_dr_plus,0))
	    WHEN bpr.ifirm_id IN (1000) THEN
		(COALESCE(bpr.cost_dr, 0) - COALESCE(bpr.selisih_dr,0) + COALESCE(bpr.selisih_dr_plus,0))
	    ELSE
		(COALESCE(bpr.cost_dr, 0) + COALESCE(bpr.cost_jp, 0) + COALESCE(bpr.cost_other, 0) + COALESCE(bpr.sales_rs, 0) - COALESCE(bpr.sales_bahp, 0) - COALESCE(bpr.cost_jp, 0) - COALESCE(bpr.cost_other, 0))
	    END
	) AS jkp
    FROM bill_patient_row bpr
    -- Kondisi join dimasukkan langsung ke dalam WHERE subquery
    WHERE bpr.bpid = a.bpid 
      AND bpr.doctor_id = a.pid
      AND (COALESCE(bpr.cost_dr, 0) - COALESCE(bpr.selisih_dr,0) + COALESCE(bpr.selisih_dr_plus,0)) <> 0
) bil ON true

                -- query bhp_alat ngga dipake, bikin berat aja, karena subquery wherenya ngga jelas
			 /* JOIN (
                	   SELECT SUM(CASE WHEN a.is_gross_net='t' THEN sales_rs ELSE 0 END) AS bhp_alat, a.doctor_id, bpid 
                	   FROM bill_patient_row a 
                          JOIN regpatient b ON a.regpid = b.regpid
                       WHERE a.bpid NOTNULL AND a.doctor_id NOTNULL AND (CASE WHEN b.ifirm_id IN ($ifirm_jaspel_bpjs) THEN TRUE ELSE a.cost_dr<>0 END)
                       GROUP BY a.doctor_id, bpid
                       
                    ) bil ON(bil.bpid=a.bpid AND a.pid=bil.doctor_id)*/
			  
			  WHERE  a.amsid=b.ref_id
				AND b.cbiid=".$cbiid." AND b.cbid_type IS NULL
              ORDER BY g.is_inpatient ASC, f.bpid,a.amount";
        
  	}
  	$rs  = $base->dbQuery($sql);
  	//echo '<pre>'.$sql.'</pre>';
    
    if($cbiid!='0')
    {
        $rs_dok->movefirst();
           
        $list_norek  = '<select name="norek" id="norek">';
        
        $norek1 = ($rs_dok->fields['bank_norek']==$rs->fields['norek_dok'])?'selected="selected"':'';
        
        $norek2 = ($rs_dok->fields['bank_norek2']==$rs->fields['norek_dok'])?'selected="selected"':'';
     
        if($rs_dok->fields['bank_norek']!='') $list_norek .='<option value="'.$rs_dok->fields['bank_norek'].'" '.$norek1.' >'.$rs_dok->fields["bank_norek"].'</option>';
        
        if($rs_dok->fields['bank_norek2']!='') $list_norek.='<option value="'.$rs_dok->fields['bank_norek2'].'" '.$norek2.' >'.$rs_dok->fields['bank_norek2'].'</option>';
        
        $list_norek .= '</select>';
        
        $tpl->assign(array(
              'VDOKREK'	=> $list_norek,
        ));
    }
        
  	if($rs->EOF)
  	{
  		$tpl->assign('list_ap','');
  	}
  	$no = 1;
	$tot_gross = 0;
  	while(!$rs->EOF)
  	{

		$sisa = ($rs->fields['amount'] - $rs->fields['amount_paid']);

  		$amount = ($rs->fields['debet']);
  		$tpl->assignDynamic('list_ap',array(
  			'VNO'		=> $no,
  			'due_date'	=> $rs->fields['apdate_due'],
			   'apdate'	=> $rs->fields['apdate'],
  			'ket'		=> "<strong class=\"txt-color-greenDark\">".$rs->fields['name_real']."</strong><span class=\"text-danger\">".$rs->fields['mrno']." - [ ".$rs->fields['billno']." ]</span>",
            'VPENJAMIN' => $rs->fields['nama_penjamin'],
  			'ket1'		=> '<span class="far fa-2x fa-file-alt txt-color-teal" style="cursor: pointer;float:left;padding: 5px; margin-right: 5px;" onclick="get_detail('.$doc_id.','.$rs->fields['bpid'].');"></span>',
  			'myamount'	=> $this->format_money($base, $rs->fields['amount']),
  			'sisa'		=> $this->format_money($base, $sisa),
  			'sisa2'		=> ($cbiid==0)?$sisa:$amount,
  			'pay'		=> ($cbiid==0)?$sisa:$amount,
  			'pay2'		=> ($cbiid==0)?$sisa:$amount,
  			'invcode'	=> $rs->fields['amsid'],
  			'id_inv'	=> $rs->fields['amsid'],
  			'pot_cc'	=> '0',//intval($rs->fields['pot_cc']),
			'gross_income'  => $this->format_money($base,$rs->fields['jkp']),
			'gross_income2'  => $rs->fields['amount_gross'],
			'paid'		=> $rs->fields['paid'],
      'no_reg'  => $rs->fields['no_reg'],
      'isin'  => $rs->fields['is_inpatient'],
      'DISISIN' => ($rs->fields['is_inpatient']=='t')?'#E0F5E2':'',
      'VFIRM_ID'  => $rs->fields['ifirm_id'],
      'VPOT_60' => $rs->fields['pot_60'],
			'VCHKPOT_60'	=> $rs->fields['pot_60'] > 0 ? 'checked="checked"' : '',
  		));
      
		$tot_pot_cc += $rs->fields['pot_cc'];
		$tot_gross += $rs->fields['amount_gross'];
  		$tpl->parseConcatDynamic('list_ap');
  		$rs->moveNext();
  		$no++;
  	}
    
    //$tahun_pajak = ($cbiid!=0)?$base->dbGetOne("SELECT tahun_pajak FROM cashbank_inout WHERE cbiid=$cbiid"):$tahun_pajak;
   
    //PPh21
    //$addsql_pph21 = ($cbiid != "") ? " AND a.cbiid <> ".$cbiid : "";
		$addsql_pph21 = ($cbiid != "") ? " AND (CASE WHEN DATE(a.cbidate) = '$tgl_payment' THEN
                                              a.cbiid < ".$cbiid."
                                           ELSE
                                              a.cbiid <> ".$cbiid."
                                           END)" : "";

		if($tahun_pajak >= 2024)
      $addsql_pph21 .= " AND a.bulan_pajak = $bulan_pajak ";

		$sql = "SELECT SUM(a.pph) AS pph, SUM(b.cbid_amount) AS cbid_amount
            FROM cashbank_inout a
            JOIN (
              SELECT cbiid, (CASE WHEN SUM(COALESCE(cbid_amount, 0)) > MAX(guarantee_fee) THEN SUM(COALESCE(cbid_amount, 0)) ELSE MAX(guarantee_fee) END) AS cbid_amount
              FROM (
                SELECT a.cbiid, c.amount_gross AS cbid_amount, (CASE WHEN COALESCE(a.guarantee_income, 0) > 0 THEN COALESCE(a.dasar_gi, 0) ELSE 0 END) AS guarantee_fee
                FROM cashbank_inout a
                LEFT JOIN cashbank_inoutdetail b ON a.cbiid = b.cbiid AND b.cbid_type IS NULL
                LEFT JOIN ap_medical_service c ON b.ref_id = c.amsid
                WHERE a.ref_id = $doc_id

                UNION ALL

                SELECT a.cbiid, (COALESCE(a.debet, 0) - COALESCE(a.credit, 0)) AS cbid_amount, 0 AS guarantee_fee
                FROM cashbank_inoutdetail a, cashbank_inout b
                WHERE a.ref_id IN (-1, -2, -3, -4, -5, -7, -8, -9, -10) AND a.cbid_type IN (2, 7) AND b.cbiid = a.cbiid AND b.ref_id = $doc_id AND b.cbitype = 4
                ) ax
              GROUP BY cbiid
              ) b ON a.cbiid = b.cbiid
            WHERE a.cbitype = 4 --AND a.cbistatus = 4 --ngga perlu nunggu di approve, karena sudah dihitung dan bill sudah dipakai
              AND a.ref_id = $doc_id
              AND DATE(a.cbidate) <= '$tgl_payment'
              AND a.tahun_pajak = $tahun_pajak
              $addsql_pph21";
    
    //$gross_addless_prev = $base->dbGetOne("SELECT SUM(gross_addless) FROM cashbank_inout WHERE ref_id = $doc_id AND DATE(cbidate) <= '$tgl_payment' AND tahun_pajak = $tahun_pajak AND cbiid <> ".$cbiid);
    //$gross_addless_prev = $base->dbGetOne("SELECT SUM(gross_addless) FROM cashbank_inout WHERE ref_id={$doc_id} AND cbiid<>".$cbiid." AND date_part('year',paydate)='2015'");

		$gross_addless_prev = $base->dbGetOne("SELECT SUM(a.gross_addless) 
                                          FROM cashbank_inout a
                                          WHERE a.ref_id = $doc_id AND DATE(a.cbidate) <= '$tgl_payment' AND a.tahun_pajak = $tahun_pajak 
                                             $addsql_pph21");

//	echo "<pre>{$sql}</pre>";
    $rs = $base->dbQuery($sql);
  	//print_r($rs->fields);
    //$this->myprint_r($sql);

    if ($cbiid != 0) {
      $coaid_dokter_tetap = $base->dbGetone("SELECT b.coaid FROM configs_rs a, gl_coa b WHERE b.coacode = a.data AND a.confname = 'potongan_dokter_tetap'");
      $pot_dokter_tetap = 0;//$base->dbGetOne("SELECT credit FROM cashbank_inoutdetail WHERE cbiid = ".$cbiid." AND coaid = ".$coaid_dokter_tetap." AND cbid_type = 23");
      $dokter_tetap = $pot_dokter_tetap;
    } else {
      $pot_dokter_tetap = 0;
      $dokter_tetap = $this->get_var('dokter_tetap');
    }

  	$tpl->assign(array(
      'totpay'        => '',
  		'totpot_60'	    => '',
  		'totpaydb'	    => '',
  		'totpaycr'	    => '',
      'totpayap_all'	=> '',
      'RANAP'         =>'',
      'RAJAL'         => '',
      'CHKDT40'       => $dokter_tetap == '' ? '' : 'checked="checked"',
      'VDT40'         => $pot_dokter_tetap,
  		'totpaydb_ap'	  => '',
  		'totpaycr_ap'	  => '',
      'VPREV_GROSS'   => $this->format_money($base, ($rs->fields['cbid_amount'] + $opbal_gross + $gross_addless_prev)),
      'VPREV_TAX'     => $this->format_money($base, ($rs->fields['pph'] + $opbal_tax)),
      'VPREV_TAX2'    => $rs->fields['pph'] + $opbal_tax,
	    'VTOTGROSS'     => $tot_gross,

			'VPPH21_2024_PREV_GROSS'  => $this->format_money($base, ($rs->fields['cbid_amount'] + $gross_addless_prev)),
      'VPPH21_2024_PAID_TAX'    => $this->format_money($base, ($rs->fields['pph'])),
      'PPH21_2024_CALC'         => 0,
  	));
    
    //hutang dokter

    $sql_old = "SELECT sum(COALESCE(a.amount,0) - COALESCE(a.settled_amount,0)) /*COALESCE(b.bayar,0)*/  as credit, a.coaid 
        FROM bill_patient_payment a
            LEFT JOIN (
              SELECT SUM(a.credit) as bayar 
              FROM cashbank_inoutdetail a
                LEFT JOIN cashbank_inout b ON (a.cbiid=b.cbiid)
              WHERE a.ref_id=".$doc_id." 
                AND a.cbdnote LIKE 'Pembayaran Hutang Pasien Dijamin Dokter%'
                AND b.cbistatus <> 1
            ) b ON 1=1
            WHERE pay_type=10 AND split_part(replace(description, ' Penjamin.', ''), ' ', 1)::text = '".$doc_id."'
            GROUP BY a.coaid";

     $sql = "SELECT (SUM(z.settled_amount) - COALESCE(b.bayar,0))  as credit, a.coaid
                                FROM bill_patient_payment a
        JOIN laporan_piutang_dokter z ON (a.bpayid=z.bpayid)
                                                LEFT JOIN (
                                                        SELECT SUM(nominal) as bayar,pid,bpayid FROM piutang_dokter_list GROUP BY pid,bpayid
                                                ) b ON (b.pid = '".$doc_id."' AND b.bpayid = a.bpayid)
            WHERE pay_type=10 AND z.is_hide IS NOT TRUE AND z.is_cancel IS NOT TRUE AND a.is_potong_jasmed ='t' AND split_part(replace(description, ' Penjamin.', ''), ' ', 1)::text = '".$doc_id."'  AND a.settled_amount > 0 AND (b.bayar IS NULL OR b.bayar <> a.settled_amount) AND z.amount <> 0
            GROUP BY a.coaid,b.bayar";
    $rs = $base->dbQuery($sql);
	
    while(!$rs->EOF)
    {
      $coa_hutang_dr = $rs->fields['coaid'];
      $tot_hutang += $rs->fields['credit'];
      $rs->moveNext();
    }
	
	
    
    $tot_bayar_hutang = $base->dbGetOne("SELECT credit FROM cashbank_inoutdetail WHERE cbiid=".$cbiid." AND ref_id=".$doc_id." AND cbid_type=4");
    
    $settle_ambil_cash = $base->dbGetOne("SELECT credit FROM cashbank_inoutdetail WHERE cbiid=".$cbiid." AND ref_id=".$doc_id." AND cbid_type=10");

    $coaid_pot_cc = $base->dbGetOne("SELECT b.coaid FROM global_setup a, gl_coa b WHERE b.coacode=a.setup_value AND setup_name='potongan_cc'");
    
	if($cbiid ==0)
	{
		$total_jasa_yg_diambil = $base->dbGetOne("SELECT SUM(b.debet)::INTEGER FROM gl_trans a,gl_transdetail b WHERE a.gttid=66 AND a.gltid=b.gltid AND a.cbiid is null AND a.reff_id=".$doc_id);
	}
	else
	{
		$total_jasa_yg_diambil = $base->dbGetOne("SELECT SUM(b.debet)::INTEGER FROM gl_trans a,gl_transdetail b WHERE a.gttid=66 AND a.gltid=b.gltid AND a.cbiid=".$cbiid." AND a.reff_id=".$doc_id);
	}
	
/*
    if($cbiid != 0) 
      $tot_pot_cc = $base->dbGetOne("SELECT credit FROM cashbank_inoutdetail WHERE cbiid=".$cbiid." AND coaid=".$coaid_pot_cc." AND cbid_type=3");
*/	  
	$pot_cc = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='potongan_kartu_kredit_A/P_dokter'");
	$disp_pot_cc ='';
	if($pot_cc != 't') { 
    	$tot_pot_cc = 0;
    	$disp_pot_cc = 'none';
    }
    
    //Hard Code Khusus prikasih Aminah tidak ada potongan kartu kredit  di roemani oge kitu da master,,,,
    $tot_pot_cc = 0;
      $tot_pot_cc = 0;
      $disp_pot_cc = 'none';

	//opening balance gross income dan pph21
    $opbal = unserialize($base->dbGetOne("SELECT history FROM emp WHERE pid={$doc_id}"));
	$cbidate = $base->dbGetOne("select date_part('year', cbidate) from cashbank_inout where cbitype=4 and cbistatus=4 and ref_id={$doc_id}");
	
	// if($opbal[$cbidate]=='' && empty($opbal[$cbidate]) && !is_array($opbal[$cbidate]))
  if($opbal[$thn]=='' && empty($opbal[$thn]) && !is_array($opbal[$thn]))
		$none_set_income_op = "";
	else
		$none_set_income_op = "none";

	$coaid_keskar = $base->dbGetOne("SELECT b.coaid FROM global_setup a, gl_coa b WHERE b.coacode=a.setup_value AND setup_name='potongan_rs'");
	if($cbiid != 0) 
      $tot_keskar = 0;//$base->dbGetOne("SELECT credit FROM cashbank_inoutdetail WHERE cbiid=".$cbiid." AND coaid=".$coaid_keskar." AND cbid_type=5");
	  
	$persen_keskar = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='persen_keskar' ");
	$vpersen_keskar = (is_numeric($persen_keskar)) ? $persen_keskar/100 : 0 ;
	
    $tot_ambil_tunai = $base->dbGetOne("SELECT SUM(nominal-nominal_settle) FROM piutang_dokter WHERE pid_dokter=$doc_id");
    $tpl->assign(array(
      'VTOT_HUTANG'         => $this->format_money($base,$tot_hutang), 
      'VTOT_HUTANG_ORIG'    => ($tot_hutang == '') ? 0 : $tot_hutang,
      'VCOA_HUTANG_DR'      => $coa_hutang_dr,
      'VTOTBAYAR_HUTANG'    => $tot_bayar_hutang,
	  'VKASIRJASA_DOKTER'   => ($total_jasa_yg_diambil!='')?$total_jasa_yg_diambil:0,
      'vpot_cc'             => $tot_pot_cc,
      'disp_pot_cc'         => $disp_pot_cc,
      'OPBAL_GROSS'         => $opbal_gross,
      'OPBAL_TAX'           => $opbal_tax,
      'none_set_income_op'  => $none_set_income_op,
      'vkeskar'             => $tot_keskar?$tot_keskar:0,
	  'PERSEN_KESKAR'	=> $persen_keskar,
	  'VPERSEN_KESKAR'	=> $vpersen_keskar,
    'vtot_ambil_tunai'    => $this->format_money($base,$tot_ambil_tunai),
    'vtotal_ambil_cash'   => $settle_ambil_cash,
    'vprev_payment'       => $this->format_money($base,$prev_payment),
    'vpot_gi' => $this->format_money($base,$pot_gi),
    ));
	
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_input_payment_10juni2020 ($base)/*{{{*/
  {
    //if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
  	$tpl = $base->_get_tpl('payment_doctor_edit.html');
  	$tpl->defineDynamicBlock('list_ap');
  	
  	$cbistatus = $this->get_var('cbistatus',2); 
  	$cbiid = $this->get_var('cbiid',0);
  	$doc_id = $this->get_var('doc_id',0);
  	$msg = $this->get_var('msg','f');
  	$cbidate = $this->get_var('cbidate',date("d-m-Y"));
  	$sdate = $this->get_var('sdate',date("d-m-Y"));
    $edate = $this->get_var('edate',date("d-m-Y"));
    $paydate = $this->get_var('paydate',date("d-m-Y"));
    $gi = $this->get_var('gi','0');
    $tahun_pajak = $this->get_var('tahun_pajak',date('Y'));
    $coaid_addless_before_tax = $base->dbGetone("SELECT coaid FROM gl_coa WHERE coacode = '433800'");
    $prev_payment = $this->get_var('prev_payment',0);
    $cbiid_prev = $this->get_var('cbiid_prev');
    $pot_gi = $this->get_var('pot_gi',0);
    $list_bprid = $this->get_var('list_bprid');

    $lookup = array();
    for ($j=1; $j<=10; $j++)
    {
      $lookup[$j] = "<img src='images/icons/soap/his.png' title='Lookup Subledger' onClick=\"NewWindow2('?mod=accounting_noheader&cmd=pop_search_subledger&gltdid=-{$j}&from=dr_ap&coaid=' + MWJ_findObj('coaid_al_ap[-{$j}]').value ,'search_subledger', 800, 800, 'yes'); return false;\" >";
    }

    //opening balance gross income dan pph21
    $opbal = unserialize($base->dbGetOne("SELECT history FROM emp WHERE pid=$doc_id"));
    if (!is_array($opbal)) $opbal = array();

    if ($cbiid != 0)
    {
      $sql = "SELECT tahun_pajak AS thn FROM cashbank_inout WHERE cbiid=".$cbiid;
      $thn = $tahun_pajak = $base->dbGetOne($sql);

      $tgl_payment = $base->dbGetOne("SELECT cbidate FROM cashbank_inout WHERE cbiid = ".$cbiid);
      $tgl_payment = date('d-m-Y', strtotime($tgl_payment));
    }
    else
    {
      $thn = $tahun_pajak;
      $tgl_payment = $cbidate;
    }
    $opbal_gross = $opbal[$thn]['gross'];
    $opbal_tax = $opbal[$thn]['tax'];

  	
  	$disp_cancel = "";
  	$readonly2 = "readonly";
  	if($cbiid!=0)
  	{
  		$sql = "SELECT *,TO_CHAR(cbidate, 'DD-MM-YYYY') AS cdate,TO_CHAR(paydate, 'DD-MM-YYYY') AS pdate, gross_addless FROM cashbank_inout WHERE cbiid=".$cbiid;
  		$rs_info = $base->dbQuery($sql);
  		$cbidate = $rs_info->fields['cdate'];
  		$paydate = $rs_info->fields['pdate'];
  		$doc_id  = $rs_info->fields['ref_id'];
  		$pph  	 = $rs_info->fields['pph'];
  		$disabled = "disabled";
  		$readonly = "readonly";
  		$mycbistatus = $rs_info->fields['cbistatus'];
      $gi = $rs_info->fields['guarantee_income'];
      $prev_payment = $rs_info->fields['prev_payment']*1;
      $pot_gi = $rs_info->fields['pot_gi']*1;
      //cancel bisaq di semua saat
  		//$disp_cancel = ($mycbistatus==4)?"none":'';
      $disp_save = "none";
      $lookup = null;
      $lookup = array();

		$sdate = $base->dbGetone("SELECT TO_CHAR(MIN(a.apdate), 'DD-MM-YYYY') FROM ap_medical_service a, cashbank_inoutdetail b WHERE b.ref_id = a.amsid AND b.cbiid = ".$cbiid);
      $edate = $base->dbGetone("SELECT TO_CHAR(MAX(a.apdate), 'DD-MM-YYYY') FROM ap_medical_service a, cashbank_inoutdetail b WHERE b.ref_id = a.amsid AND b.cbiid = ".$cbiid);
  	}
  //echo $pph;
  	if ($mycbistatus==1 || $mycbistatus==4 || $cbiid==0)
  	{
  		$tpl->defineDynamicBlock(array('approval_form'));
  		$tpl->Assign('approval_form','');
		
		if($mycbistatus==1) $disp_cancel = "none";
  	}
  	if ($mycbistatus==4)
  	{
  		$tpl->defineDynamicBlock(array('showhide_save'));
  		$tpl->Assign('showhide_save','');
  		
  		//KODE GL : gltid
  		$sql = "SELECT gltid,glcode FROM v_gl_trans WHERE gttid=19 AND reff_id=".$cbiid."";
  		$rs_vgl = $base->dbQuery($sql);
  		$img_glcode = 'GL# <a href="?mod=accounting_noheader&cmd=detail_jurnal&__submenu=1&drid=&gltid='.$rs_vgl->fields['gltid'].'&'.MYSID.'" onClick="NewWindow(this.href,\'popup_jurnal\',900,600,\'yes\');return false;"><image src="images/icns/browse.gif" border="0" title="Detail");"> '.$rs_vgl->fields['glcode'].'</a>';
    	}
    /**
      if ($mycbistatus =! 4)
      {
        $tpl->defineDynamicBlock(array('cancel'));
        $tpl->Assign('cancel','');
      }
    **/
  
  
  	// COMBO dokter
  	if($cbiid!=0)
	{
		$add_table = " , ap_medical_service b";
		$add_filter = " AND a.pid=b.pid";
	}
	
	$sql = "SELECT  DISTINCT a.nama,a.pid
				FROM    list_dokter a  $add_table
				WHERE   1=1 $add_filter
				";
	//echo $doc_id;
	//$sql .= ($cbiid == 0) ? "AND b.amount_paid<b.amount" : "";
  	$sql .= ($cbiid != 0)?"AND b.pid=".$doc_id:"";
	$sql .= " ORDER BY a.nama";
  	$rs_doc = $base->dbQuery($sql);

  	// COMBO bank
  	$sql = "SELECT a.coacode||' '||a.coaname,b.coid
        FROM gl_coa a, company0 b
  			--left join company0 b on a.coaid=b.reffid
  			WHERE b.is_bank=true and a.coaid=b.reffid
  			";
  
  	$sql .= ($cbiid!=0)?"AND b.coid=".$rs_info->fields['bank_id']:"";
      $r2b = $base->dbquery($sql);	
    $bank_id =  $this->get_var('bank_id', $rs_info->fields['bank_id']);
  	// PAYTYPE	
  	$sql = "  SELECT 'Cash / Tunai', 1 as payment_type UNION 
  			  --SELECT 'Giro', 2 as payment_type UNION
  			  SELECT 'Transfer', 3  as payment_type
  			  ORDER BY payment_type";
      $rp = $base->dbQuery($sql);
  	
  	// TAX_RATE dokter
  	$sql = "SELECT (CASE WHEN COALESCE(a.tax_rate,0)<>0 THEN a.tax_rate
  					ELSE (SELECT data::NUMERIC FROM configs_rs WHERE confname='doc_tax_rate')
  					END ) AS tax_rate
  			FROM   emp a
  			WHERE  a.pid=".$doc_id."";
  	$tax_rate = $base->dbGetOne($sql);
  	
	$sqldok = "SELECT * FROM emp WHERE pid = ".$doc_id;	
	$rs_dok = $base->dbquery($sqldok);
	
    $norek1 = (trim($this->get_var('norek'))==trim($rs_dok->fields['bank_norek']))?'selected="selected"':'';
    
    $norek2 = (trim($this->get_var('norek'))==trim($rs_dok->fields['bank_norek2']))?'selected="selected"':'';
    
    $list_norek  = '<select name="norek" id="norek">';
    
    if($rs_dok->fields['bank_norek']!='') $list_norek .='<option value="'.$rs_dok->fields['bank_norek'].'" '.$norek1.'>'.$rs_dok->fields["bank_norek"].'</option>';
    
    if($rs_dok->fields['bank_norek2']!='') $list_norek.='<option value="'.$rs_dok->fields['bank_norek2'].'" '.$norek2.'>'.$rs_dok->fields['bank_norek2'].'</option>';
    
    $list_norek .= '</select>';
    
	$guarantee_fee 	= ($rs_dok->fields['guarantee_fee']=='') 	? 0 : round($rs_dok->fields['guarantee_fee']);
	$bank 			= ($rs_dok->fields['bank']=='') 			? '-' : $rs_dok->fields['bank'];
	$bank_cabang 	= ($rs_dok->fields['bank_cabang']=='') 		? '-' : $rs_dok->fields['bank_cabang'];
	$bank_an 		= ($rs_dok->fields['bank_an']=='') 			? '-' : $rs_dok->fields['bank_an'];
	$bank_norek 	= ($rs_dok->fields['bank_norek']=='') 		? '-' : $rs_dok->fields['bank_norek'];
	$npwp 			= ($rs_dok->fields['npwp']=='') 		? '-' : $rs_dok->fields['npwp'];


    for ($j=1; $j<=10; $j++)
    {
      $tpl->Assign('SUBLEDGER'.$j, $lookup[$j]);
    }

	if ($cbiid == 0){
		$arr_thn = explode('-', $cbidate);
		$vgross_addless = '';//$base->dbGetOne("SELECT sum(gross_addless) from cashbank_inout where cbistatus<>1 and date_part('year', cbidate) = '$arr_thn[2]' and ref_id={$doc_id}");
		if($vgross_addless=='') $vgross_addless = 0;
	} else {
		$vgross_addless = $rs_info->fields['gross_addless'];
	}
    
    $cb_tahun_pajak = "<select name='tahun_pajak' id='tahun_pajak' onchange='changeList(frm1);'>";
    $tahun1 = date('Y');
    $tahun2 = $tahun1 - 3;
    
    for($i=$tahun1;$i>=$tahun2;$i--){
        if($tahun_pajak==$i)
        $cb_tahun_pajak .="<option value='$i' selected='selected'>$i</option>";
        else    
        $cb_tahun_pajak .="<option value='$i'>$i</option>";
    }
    $cb_tahun_pajak .="</select>";
	
  	$tpl->assign(array(
  		'cbiid'		=> $cbiid,
  		'cb_doc'	=> $rs_doc->getMenu2('doc_id', $doc_id, true, false, 0, 'class="box" id="doc_id" onChange="changeDoctor(frm1)" '.$disabled),
  		//'bank_id' 	=> $r2b->getMenu2('bank_id', $bank_id, true, false, 0, 'class="box" onChange="changeBank(frm1)" '.$disabled),
  		'bank_id' 	=> $r2b->getMenu2('bank_id', $bank_id, true, false, 0, 'class="box" '.$disabled ),
  		'gcid' 		=> $gccom,
  		'paytype' 	=> $rp->getMenu2('paytype',$this->get_var('paytype',3), false, false, 0, 'class="box" onChange="if (this.value==2) {MWJ_findObj(\'paytype1\').style.display=\'none\';MWJ_findObj(\'paytype2\').style.display=\'none\';MWJ_findObj(\'paytype3\').style.display=\'none\';MWJ_findObj(\'paytype4\').style.display=\'\';}else{MWJ_findObj(\'paytype1\').style.display=\'\';MWJ_findObj(\'paytype2\').style.display=\'\';MWJ_findObj(\'paytype3\').style.display=\'\';MWJ_findObj(\'paytype4\').style.display=\'none\';}" '.$disabled),
  		'paycode' 	=> $this->get_var('paycode',$rs_info->fields['paycode']),
  		'paydate' 	=> $paydate,
  		'payket' 	=> $this->get_var('payket',$rs_info->fields['payket']),
  		'cbinote' 	=> $this->get_var('cbinote',$rs_info->fields['cbinote']),
  		'cbidate' 	=> $cbidate,
		'sdate' 	=> $sdate,
		'edate' 	=> $edate,
  		'disabled'	=> $disabled,
  		'reado'		=> $readonly,
  		'reado2'		=> $readonly2,
  		'disp_cancel'	=> $disp_cancel,
		'disp_save' => $disp_save,
  		'MSG'		=> '',
  		'tax_rate'	=> $tax_rate,
  		'VGL'		=> $img_glcode,
  		'pph'		=> $pph,
        'DOC_ID'    => $doc_id,
        'doc_id'    => $doc_id,
		'VDOCBANK'	=> $bank,
		'VDOKCABANG'=> $bank_cabang,
		'VDOKAN'	=> $bank_an,
		'VDOKREK'	=> $list_norek,//$bank_norek,
		'VDOKNPWP'	=> $npwp,
		'Guaranteefee' => $base->getLang('Guarantee Fee'),
		'VGuaranteefee'	=> $this->format_money($base,$guarantee_fee),
		'VGuaranteefeeValue'	=> $guarantee_fee,
		'vgross_addless' => $vgross_addless,
    'vgi'                   => $this->format_money($base,$gi),
 	     'SID'   => MYSID,
         'cb_tahun_pajak'    => $cb_tahun_pajak,
         'tahun_pajak'    => $tahun_pajak,
      'FIRM_BPJS'    => $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'"),
      
  	));
	
  	/*-------------------- START ADD/LESS --------------------*/
  	// COA
  	$sql = "SELECT 	coacode||' '||coaname AS coaname,coaid
  			FROM 	gl_coa
  			WHERE  	(substr(coacode,1,1) IN ('1','2','4','5','6','7'))
  					AND allow_post='t'
  			ORDER BY coacode";
  	$rs_coa_al = $base->dbQuery($sql); 
  	
	/*Default Jasa Doctor payment dari lab dan radiologi*/
	
	$lab = $this-> _add_laboratory($base,$doc_id,$cbiid);
	$rad = $this-> _add_radiologi($base,$doc_id,$cbiid);
	$med = $this-> _add_medical_equip($base,$doc_id,$cbiid);
	$tpl->assign('PAY_LAB',$lab);
	$tpl->assign('PAY_RAD',$rad);
	$tpl->assign('PAY_MED',$med);
	
	
	/*END Default Jasa Doctor payment dari lab dan radiologi*/
    
  	// Debt - credit
  	$paydb[-1] = $paydb[-2] = $paydb[-3] = $paydb[-4] = $paydb[-5] = 0;
  	$paycr[-1] = $paycr[-2] = $paycr[-3] = $paycr[-4] = $paycr[-5] = 0; 
	
	for ($i=-1;$i>=-10;$i--)
    {
		$paydb_ap[$i] = 0;
		$paycr_ap[$i] = 0;
	}
  	$sql = "SELECT ref_id,debet,credit,cbdnote,coaid,cbid_type FROM cashbank_inoutdetail WHERE cbiid=".$cbiid." AND ref_id<0 AND cbid_type IN (1,2)";
    //$this->myprint_r($sql);
    /*if($cbbid == 0)
    {
      $sql = "SELECT 0 as debet, a.amount as credit, 'Pembayaran Pasien Dijamin Dokter, id.'||bpayid as cbdnote, a.coaid FROM bill_patient_payment a WHERE pay_type=10 AND split_part(replace(description, ' Penjamin.', ''), ' ', 1)::text = '".$doc_id."'"; 
    }*/

  	$rs_min = $base->dbQuery($sql);

	for ($i = -1; $i >= -10; $i--)
      $coaid_al_ap[$i] = $coaid_addless_before_tax;
    
    $nref = 0;
  	while(!$rs_min->EOF)
  	{ //if($cbiid == 0) $rs_min->fields['ref_id'] = --$nref;		
  		if($rs_min->fields['cbid_type']==1)
      {
			$paydb[$rs_min->fields['ref_id']] = intval($rs_min->fields['debet']);
    		$paycr[$rs_min->fields['ref_id']] = intval($rs_min->fields['credit']);
    		$alket[$rs_min->fields['ref_id']] = $rs_min->fields['cbdnote'];
    		$coaid_al[$rs_min->fields['ref_id']] = intval($rs_min->fields['coaid']);
      }
      else #add/less AP
      {
			$paydb_ap[$rs_min->fields['ref_id']] = intval($rs_min->fields['debet']);
    		$paycr_ap[$rs_min->fields['ref_id']] = intval($rs_min->fields['credit']);
    		$alket_ap[$rs_min->fields['ref_id']] = $rs_min->fields['cbdnote'];
    		$coaid_al_ap[$rs_min->fields['ref_id']] = intval($rs_min->fields['coaid']);
			
      }
      
  		$rs_min->moveNext();
  	}
    
    $cb_coa_al_1 = $rs_coa_al->getMenu2('coaid_al[-1]', $coaid_al[-1], false, false, 0, '" '); $rs_coa_al->moveFirst();
  	$cb_coa_al_2 = $rs_coa_al->getMenu2('coaid_al[-2]', $coaid_al[-2], false, false, 0, '" '); $rs_coa_al->moveFirst();
  	$cb_coa_al_3 = $rs_coa_al->getMenu2('coaid_al[-3]', $coaid_al[-3], false, false, 0, '" '); $rs_coa_al->moveFirst();
  	$cb_coa_al_4 = $rs_coa_al->getMenu2('coaid_al[-4]', $coaid_al[-4], false, false, 0, '" '); $rs_coa_al->moveFirst();
  	$cb_coa_al_5 = $rs_coa_al->getMenu2('coaid_al[-5]', $coaid_al[-5], false, false, 0, '" '); $rs_coa_al->moveFirst();

	for ($i=-1;$i>=-10;$i--)
    {
		$cb_coa_al_ap[$i] = $rs_coa_al->getMenu2('coaid_al_ap['.$i.']', $coaid_al_ap[$i], false, false, 0, '" '); 
		
		if ( $i > -10 ) $rs_coa_al->moveFirst();
		
		$tpl->assign("COA_AP$i",$cb_coa_al_ap[$i]);
		
		$tpl->assign("ket_ap$i",$alket_ap[$i]);
		$tpl->assign("paydb_ap$i",$paydb_ap[$i]);
		$tpl->assign("paycr_ap$i",$paycr_ap[$i]);
	}
  	
  	$tpl->assign(array(
  		'ket-1'		=> $alket[-1],
  		'ket-2'		=> $alket[-2],
  		'ket-3'		=> $alket[-3],
  		'ket-4'		=> $alket[-4],
  		'ket-5'		=> $alket[-5],
		
  		'paydb-1'	=> $paydb[-1],
  		'paydb-2'	=> $paydb[-2],
  		'paydb-3'	=> $paydb[-3],
  		'paydb-4'	=> $paydb[-4],
  		'paydb-5'	=> $paydb[-5],
		
  		'paycr-1'	=> $paycr[-1],
  		'paycr-2'	=> $paycr[-2],
  		'paycr-3'	=> $paycr[-3],
  		'paycr-4'	=> $paycr[-4],
  		'paycr-5'	=> $paycr[-5],
		
  		'COA-1'		=> $cb_coa_al_1,
  		'COA-2'		=> $cb_coa_al_2,
  		'COA-3'		=> $cb_coa_al_3,
  		'COA-4'		=> $cb_coa_al_4,
  		'COA-5'		=> $cb_coa_al_5,
      
		/*
		'ket_ap-1'		=> $alket_ap[-1],
  		'ket_ap-2'		=> $alket_ap[-2],
  		'ket_ap-3'		=> $alket_ap[-3],
  		'ket_ap-4'		=> $alket_ap[-4],
  		'ket_ap-5'		=> $alket_ap[-5],
		
  		'paydb_ap-1'	=> $paydb_ap[-1],
  		'paydb_ap-2'	=> $paydb_ap[-2],
  		'paydb_ap-3'	=> $paydb_ap[-3],
  		'paydb_ap-4'	=> $paydb_ap[-4],
  		'paydb_ap-5'	=> $paydb_ap[-5],
		
  		'paycr_ap-1'	=> $paycr_ap[-1],
  		'paycr_ap-2'	=> $paycr_ap[-2],
  		'paycr_ap-3'	=> $paycr_ap[-3],
  		'paycr_ap-4'	=> $paycr_ap[-4],
  		'paycr_ap-5'	=> $paycr_ap[-5],
		
  		'COA_AP-1'		=> $cb_coa_al_ap_1,
  		'COA_AP-2'		=> $cb_coa_al_ap_2,
  		'COA_AP-3'		=> $cb_coa_al_ap_3,
  		'COA_AP-4'		=> $cb_coa_al_ap_4,
  		'COA_AP-5'		=> $cb_coa_al_ap_5,
		*/
  	));
  	/*-------------------- END ADD/LESS --------------------*/
  		
  	// APPROVAL history / sejarah approval	
  	// approval log
      $tpl->defineDynamicBlock('log');
      $sql  = "
        SELECT TO_CHAR(al.aldate, 'DD-Mon-YYYY') AS aldate,
  			al.alnote, al.alstatus, p.name_real
  			FROM approval_log al, person p
        WHERE al.alby=p.pid AND al.altype=26 AND ref_id={$cbiid} ";
      $rs = $base->dbQuery($sql);
      
      if ($rs->EOF) $tpl->assign('log', '');
      while(!$rs->EOF)
      {
        $tpl->assignDynamic('log', array(
  		  'log_date'  => $rs->fields['aldate'],
  		  'log_note'  => $rs->fields['alnote'],
  		  'log_by'    => $rs->fields['name_real'],
  		  'log_app'   => $rs->fields['alstatus']==1 ? 'Approved' : 'Rejected',
        ));
        $tpl->parseConcatDynamic('log');
        $rs->moveNext();
      }/**/
  	
  	//$base->db->debug = true;
	//var_dump($cbiid);
  	// SQL buat dynamic row
	$addsql =" AND DATE(a.apdate) BETWEEN '$sdate' AND '$edate'";

    $ifirm_jaspel_bpjs = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'ifirm_jaspel_bpjs'");
	
  	if($cbiid==0)
  	{
  		
  		$sql = "SELECT g.is_inpatient,a.amsid, a.bpid, a.amount, a.apdate, a.apdate_due, a.pid, a.status, a.amount_paid, a.pph_doc, a.old_billno, a.old_patient,
						a.old_regpid, a.amstype, (a.amount_gross) AS amount_gross, --bil.bhp_alat,
						f.bill_type||'-'|| f.bill_no AS billno,format_rm(g.pid) AS mrno,h.name_real
						, coalesce(i.persen_pot_cc,0)*amount as pot_cc,g.regpid as paid, g.no_reg, 
                        CASE WHEN penjamin.ifirm_name ISNULL THEN 'Pribadi' ELSE penjamin.ifirm_name END AS nama_penjamin, g.ifirm_id
              , ((a.amount - a.amount_paid) * 0.6) AS pot_60
  				FROM   ap_medical_service a

                -- query bhp_alat ngga dipake, bikin berat aja, karena subquery wherenya ngga jelas
                /*JOIN (
                	   SELECT SUM(CASE WHEN a.is_gross_net='t' THEN sales_rs ELSE 0 END) AS bhp_alat, a.doctor_id, bpid 
                	   FROM bill_patient_row a 
                          JOIN regpatient b ON a.regpid = b.regpid
                       WHERE a.bpid NOTNULL AND a.doctor_id NOTNULL AND (CASE WHEN b.ifirm_id IN ($ifirm_jaspel_bpjs) THEN TRUE ELSE a.cost_dr<>0 END)
                       GROUP BY a.doctor_id, bpid
                       
                     ) bil ON(bil.bpid=a.bpid AND a.pid=bil.doctor_id)  */
                  , bill_patient f
					LEFT JOIN (SELECT DISTINCT ii.bpid, 0.02 as persen_pot_cc FROM bill_patient_payment ii WHERE ii.pay_type=2 AND ii.cc_status_done='1'
						) i ON (i.bpid=f.bpid)
					, person h, regpatient g
                    LEFT JOIN insurance_firm penjamin ON(penjamin.ifirm_id=g.ifirm_id)
  				WHERE  a.pid='".$doc_id."' AND COALESCE(a.status,0)=0
					---AND (CASE WHEN a.amount >= 0 THEN (a.amount_paid < a.amount) ELSE (a.amount_paid > a.amount) END)
					AND a.bpid=f.bpid AND f.regpid=g.regpid AND g.pid=h.pid
					$addsql
				ORDER BY g.is_inpatient ASC, f.bpid,a.amount
  			   ";
				// $this->myprint_r($sql);
  	}
  	else
  	{
      $sql = "SELECT g.is_inpatient,a.amsid, a.bpid, a.amount, a.apdate, a.apdate_due, a.pid, a.status, a.amount_paid, a.pph_doc, a.old_billno, a.old_patient,
					 a.old_regpid, a.amstype, (a.amount_gross) AS amount_gross, --bil.bhp_alat, 
	  				 b.debet,f.bill_type||'-'|| f.bill_no AS billno,format_rm(g.pid) AS mrno,h.name_real, g.no_reg, 
                     CASE WHEN penjamin.ifirm_name ISNULL THEN 'Pribadi' ELSE penjamin.ifirm_name END AS nama_penjamin, a.norek_dok, g.ifirm_id, b.pot_60
			  FROM   ap_medical_service a

                -- query bhp_alat ngga dipake, bikin berat aja, karena subquery wherenya ngga jelas
			 /* JOIN (
                	   SELECT SUM(CASE WHEN a.is_gross_net='t' THEN sales_rs ELSE 0 END) AS bhp_alat, a.doctor_id, bpid 
                	   FROM bill_patient_row a 
                          JOIN regpatient b ON a.regpid = b.regpid
                       WHERE a.bpid NOTNULL AND a.doctor_id NOTNULL AND (CASE WHEN b.ifirm_id IN ($ifirm_jaspel_bpjs) THEN TRUE ELSE a.cost_dr<>0 END)
                       GROUP BY a.doctor_id, bpid
                       
                    ) bil ON(bil.bpid=a.bpid AND a.pid=bil.doctor_id)*/
			  
			  , cashbank_inoutdetail b, bill_patient f, person h, regpatient g
                LEFT JOIN insurance_firm penjamin ON(penjamin.ifirm_id=g.ifirm_id)
			  WHERE  a.amsid=b.ref_id
				AND b.cbiid=".$cbiid." AND b.cbid_type IS NULL
				AND a.bpid=f.bpid AND f.regpid=g.regpid AND g.pid=h.pid
				
              ORDER BY g.is_inpatient ASC, f.bpid,a.amount";
        
  	}
  	$rs  = $base->dbQuery($sql);
  	//echo '<pre>'.$sql.'</pre>';
    
    if($cbiid!='0')
    {
        $rs_dok->movefirst();
           
        $list_norek  = '<select name="norek" id="norek">';
        
        $norek1 = ($rs_dok->fields['bank_norek']==$rs->fields['norek_dok'])?'selected="selected"':'';
        
        $norek2 = ($rs_dok->fields['bank_norek2']==$rs->fields['norek_dok'])?'selected="selected"':'';
     
        if($rs_dok->fields['bank_norek']!='') $list_norek .='<option value="'.$rs_dok->fields['bank_norek'].'" '.$norek1.' >'.$rs_dok->fields["bank_norek"].'</option>';
        
        if($rs_dok->fields['bank_norek2']!='') $list_norek.='<option value="'.$rs_dok->fields['bank_norek2'].'" '.$norek2.' >'.$rs_dok->fields['bank_norek2'].'</option>';
        
        $list_norek .= '</select>';
        
        $tpl->assign(array(
              'VDOKREK'	=> $list_norek,
        ));
    }
        
  	if($rs->EOF)
  	{
  		$tpl->assign('list_ap','');
  	}
  	$no = 1;
	$tot_gross = 0;
  	while(!$rs->EOF)
  	{

		$sisa = ($rs->fields['amount'] - $rs->fields['amount_paid']);

  		$amount = ($rs->fields['debet']);
  		$tpl->assignDynamic('list_ap',array(
  			'VNO'		=> $no,
  			'due_date'	=> $rs->fields['apdate_due'],
			   'apdate'	=> $rs->fields['apdate'],
  			'ket'		=> "<strong class=\"txt-color-greenDark\">".$rs->fields['name_real']."</strong><span class=\"text-danger\">".$rs->fields['mrno']." - [ ".$rs->fields['billno']." ]</span>",
            'VPENJAMIN' => $rs->fields['nama_penjamin'],
  			'ket1'		=> '<span class="far fa-2x fa-file-alt txt-color-teal" style="cursor: pointer;float:left;padding: 5px; margin-right: 5px;" onclick="get_detail('.$doc_id.','.$rs->fields['bpid'].');"></span>',
  			'myamount'	=> $this->format_money($base, $rs->fields['amount']),
  			'sisa'		=> $this->format_money($base, $sisa),
  			'sisa2'		=> ($cbiid==0)?$sisa:$amount,
  			'pay'		=> ($cbiid==0)?$sisa:$amount,
  			'pay2'		=> ($cbiid==0)?$sisa:$amount,
  			'invcode'	=> $rs->fields['amsid'],
  			'id_inv'	=> $rs->fields['amsid'],
  			'pot_cc'	=> '0',//intval($rs->fields['pot_cc']),
			'gross_income'  => $this->format_money($base,$rs->fields['amount_gross']),
			'gross_income2'  => $rs->fields['amount_gross'],
			'paid'		=> $rs->fields['paid'],
      'no_reg'  => $rs->fields['no_reg'],
      'isin'  => $rs->fields['is_inpatient'],
      'DISISIN' => ($rs->fields['is_inpatient']=='t')?'#E0F5E2':'',
      'VFIRM_ID'  => $rs->fields['ifirm_id'],
      'VPOT_60' => $rs->fields['pot_60'],
			'VCHKPOT_60'	=> $rs->fields['pot_60'] > 0 ? 'checked="checked"' : '',
  		));
      
		$tot_pot_cc += $rs->fields['pot_cc'];
		$tot_gross += $rs->fields['amount_gross'];
  		$tpl->parseConcatDynamic('list_ap');
  		$rs->moveNext();
  		$no++;
  	}
    
    $tahun_pajak = ($cbiid!=0)?$base->dbGetOne("SELECT tahun_pajak FROM cashbank_inout WHERE cbiid=$cbiid"):$tahun_pajak;
   
    //PPh21
    $addsql_pph21 = ($cbiid != "") ? " AND a.cbiid <> ".$cbiid : "";
    /*$sql = "SELECT SUM(a.pph) as pph, SUM(b.cbid_amount) as cbid_amount
            FROM cashbank_inout a
            JOIN (SELECT cbiid, SUM(COALESCE(cbid_amount,0)) as cbid_amount FROM (
            	  SELECT cbiid, c.amount_gross as cbid_amount 
                  FROM cashbank_inoutdetail b, ap_medical_service c
                  WHERE b.ref_id=c.amsid AND b.cbid_type IS NULL
            	    
                  UNION ALL
                  SELECT cbiid, (COALESCE(debet,0)-COALESCE(credit,0)) as cbid_amount
                  FROM cashbank_inoutdetail
                  WHERE ref_id IN (-1,-2,-3,-4,-5,-6,-7,-8,-9,-10) AND cbid_type=2
                  UNION ALL
                  SELECT cbiid, COALESCE(guarantee_income,0) - COALESCE(prev_payment,0) - COALESCE(pot_gi,0) as cbid_amount
                  FROM cashbank_inout a
                  WHERE tahun_pajak={$tahun_pajak} AND a.cbitype=4 AND a.ref_id={$doc_id} AND a.cbistatus<>1 {$addsql_pph21} 
                  )ax GROUP BY cbiid
              ) b ON (a.cbiid=b.cbiid)
            WHERE  a.cbitype=4 AND a.ref_id={$doc_id} AND a.cbistatus<>1
              AND tahun_pajak='".$tahun_pajak."' {$addsql_pph21} 
               
            ";*/
    $sql = "SELECT SUM(a.pph) AS pph, SUM(b.cbid_amount) AS cbid_amount
            FROM cashbank_inout a
            JOIN (
              SELECT cbiid, (CASE WHEN SUM(COALESCE(cbid_amount, 0)) > MAX(guarantee_fee) THEN SUM(COALESCE(cbid_amount, 0)) ELSE MAX(guarantee_fee) END) AS cbid_amount
              FROM (
                SELECT a.cbiid, c.amount_gross AS cbid_amount, (CASE WHEN COALESCE(a.guarantee_income, 0) > 0 THEN COALESCE(a.dasar_gi, 0) ELSE 0 END) AS guarantee_fee
                FROM cashbank_inout a
                LEFT JOIN cashbank_inoutdetail b ON a.cbiid = b.cbiid AND b.cbid_type IS NULL
                LEFT JOIN ap_medical_service c ON b.ref_id = c.amsid
                WHERE a.ref_id = $doc_id

                UNION ALL

                SELECT a.cbiid, (COALESCE(a.debet, 0) - COALESCE(a.credit, 0)) AS cbid_amount, 0 AS guarantee_fee
                FROM cashbank_inoutdetail a, cashbank_inout b
                WHERE a.ref_id IN (-1, -2, -3, -4, -5, -7, -8, -9, -10) AND a.cbid_type IN (2, 7) AND b.cbiid = a.cbiid AND b.ref_id = $doc_id AND b.cbitype = 4
                ) ax
              GROUP BY cbiid
              ) b ON a.cbiid = b.cbiid
            WHERE a.cbitype = 4 AND a.cbistatus = 4
              AND a.ref_id = $doc_id
              AND DATE(a.cbidate) <= '$tgl_payment'
              AND a.tahun_pajak = $tahun_pajak
              $addsql_pph21";
    
    $gross_addless_prev = $base->dbGetOne("SELECT SUM(gross_addless) FROM cashbank_inout WHERE ref_id = $doc_id AND DATE(cbidate) <= '$tgl_payment' AND tahun_pajak = $tahun_pajak AND cbiid <> ".$cbiid);
    //$gross_addless_prev = $base->dbGetOne("SELECT SUM(gross_addless) FROM cashbank_inout WHERE ref_id={$doc_id} AND cbiid<>".$cbiid." AND date_part('year',paydate)='2015'");

//	echo "<pre>{$sql}</pre>";
    $rs = $base->dbQuery($sql);
  	//print_r($rs->fields);
    //$this->myprint_r($sql);

    if ($cbiid != 0) {
      $coaid_dokter_tetap = $base->dbGetone("SELECT b.coaid FROM configs_rs a, gl_coa b WHERE b.coacode = a.data AND a.confname = 'potongan_dokter_tetap'");
      $pot_dokter_tetap = 0;//$base->dbGetOne("SELECT credit FROM cashbank_inoutdetail WHERE cbiid = ".$cbiid." AND coaid = ".$coaid_dokter_tetap." AND cbid_type = 23");
      $dokter_tetap = $pot_dokter_tetap;
    } else {
      $pot_dokter_tetap = 0;
      $dokter_tetap = $this->get_var('dokter_tetap');
    }

  	$tpl->assign(array(
      'totpay'        => '',
  		'totpot_60'	    => '',
  		'totpaydb'	    => '',
  		'totpaycr'	    => '',
      'totpayap_all'	=> '',
      'RANAP'         =>'',
      'RAJAL'         => '',
      'CHKDT40'       => $dokter_tetap == '' ? '' : 'checked="checked"',
      'VDT40'         => $pot_dokter_tetap,
  		'totpaydb_ap'	  => '',
  		'totpaycr_ap'	  => '',
      'VPREV_GROSS'   => $this->format_money($base, ($rs->fields['cbid_amount'] + $opbal_gross + $gross_addless_prev)),
      'VPREV_TAX'     => $this->format_money($base, ($rs->fields['pph'] + $opbal_tax)),
      'VPREV_TAX2'    => $rs->fields['pph'] + $opbal_tax,
	    'VTOTGROSS'     => $tot_gross
  	));
    
    //hutang dokter

    $sql = "SELECT sum(COALESCE(a.amount,0) - COALESCE(a.settled_amount,0)) /*COALESCE(b.bayar,0)*/  as credit, a.coaid 
        FROM bill_patient_payment a
            LEFT JOIN (
              SELECT SUM(a.credit) as bayar 
              FROM cashbank_inoutdetail a
                LEFT JOIN cashbank_inout b ON (a.cbiid=b.cbiid)
              WHERE a.ref_id=".$doc_id." 
                AND a.cbdnote LIKE 'Pembayaran Hutang Pasien Dijamin Dokter%'
                AND b.cbistatus <> 1
            ) b ON 1=1
            WHERE pay_type=10 AND split_part(replace(description, ' Penjamin.', ''), ' ', 1)::text = '".$doc_id."'
            GROUP BY a.coaid";
    $rs = $base->dbQuery($sql);
	
    while(!$rs->EOF)
    {
      $coa_hutang_dr = $rs->fields['coaid'];
      $tot_hutang += $rs->fields['credit'];
      $rs->moveNext();
    }
	
	
    
    $tot_bayar_hutang = $base->dbGetOne("SELECT credit FROM cashbank_inoutdetail WHERE cbiid=".$cbiid." AND ref_id=".$doc_id." AND cbid_type=4");
    
    $settle_ambil_cash = $base->dbGetOne("SELECT credit FROM cashbank_inoutdetail WHERE cbiid=".$cbiid." AND ref_id=".$doc_id." AND cbid_type=10");

    $coaid_pot_cc = $base->dbGetOne("SELECT b.coaid FROM global_setup a, gl_coa b WHERE b.coacode=a.setup_value AND setup_name='potongan_cc'");
    
	if($cbiid ==0)
	{
		$total_jasa_yg_diambil = $base->dbGetOne("SELECT SUM(b.debet)::INTEGER FROM gl_trans a,gl_transdetail b WHERE a.gttid=66 AND a.gltid=b.gltid AND a.cbiid is null AND a.reff_id=".$doc_id);
	}
	else
	{
		$total_jasa_yg_diambil = $base->dbGetOne("SELECT SUM(b.debet)::INTEGER FROM gl_trans a,gl_transdetail b WHERE a.gttid=66 AND a.gltid=b.gltid AND a.cbiid=".$cbiid." AND a.reff_id=".$doc_id);
	}
	
/*
    if($cbiid != 0) 
      $tot_pot_cc = $base->dbGetOne("SELECT credit FROM cashbank_inoutdetail WHERE cbiid=".$cbiid." AND coaid=".$coaid_pot_cc." AND cbid_type=3");
*/	  
	$pot_cc = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='potongan_kartu_kredit_A/P_dokter'");
	$disp_pot_cc ='';
	if($pot_cc != 't') { 
    	$tot_pot_cc = 0;
    	$disp_pot_cc = 'none';
    }
    
    //Hard Code Khusus prikasih Aminah tidak ada potongan kartu kredit  di roemani oge kitu da master,,,,
    $tot_pot_cc = 0;
      $tot_pot_cc = 0;
      $disp_pot_cc = 'none';

	//opening balance gross income dan pph21
    $opbal = unserialize($base->dbGetOne("SELECT history FROM emp WHERE pid={$doc_id}"));
	$cbidate = $base->dbGetOne("select date_part('year', cbidate) from cashbank_inout where cbitype=4 and cbistatus=4 and ref_id={$doc_id}");
	
	// if($opbal[$cbidate]=='' && empty($opbal[$cbidate]) && !is_array($opbal[$cbidate]))
  if($opbal[$thn]=='' && empty($opbal[$thn]) && !is_array($opbal[$thn]))
		$none_set_income_op = "";
	else
		$none_set_income_op = "none";

	$coaid_keskar = $base->dbGetOne("SELECT b.coaid FROM global_setup a, gl_coa b WHERE b.coacode=a.setup_value AND setup_name='potongan_rs'");
	if($cbiid != 0) 
      $tot_keskar = 0;//$base->dbGetOne("SELECT credit FROM cashbank_inoutdetail WHERE cbiid=".$cbiid." AND coaid=".$coaid_keskar." AND cbid_type=5");
	  
	$persen_keskar = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='persen_keskar' ");
	$vpersen_keskar = (is_numeric($persen_keskar)) ? $persen_keskar/100 : 0 ;
	
    $tot_ambil_tunai = $base->dbGetOne("SELECT SUM(nominal-nominal_settle) FROM piutang_dokter WHERE pid_dokter=$doc_id");
    $tpl->assign(array(
      'VTOT_HUTANG'         => $this->format_money($base,$tot_hutang), 
      'VTOT_HUTANG_ORIG'    => ($tot_hutang == '') ? 0 : $tot_hutang,
      'VCOA_HUTANG_DR'      => $coa_hutang_dr,
      'VTOTBAYAR_HUTANG'    => $tot_bayar_hutang,
	  'VKASIRJASA_DOKTER'   => ($total_jasa_yg_diambil!='')?$total_jasa_yg_diambil:0,
      'vpot_cc'             => $tot_pot_cc,
      'disp_pot_cc'         => $disp_pot_cc,
      'OPBAL_GROSS'         => $opbal_gross,
      'OPBAL_TAX'           => $opbal_tax,
      'none_set_income_op'  => $none_set_income_op,
      'vkeskar'             => $tot_keskar?$tot_keskar:0,
	  'PERSEN_KESKAR'	=> $persen_keskar,
	  'VPERSEN_KESKAR'	=> $vpersen_keskar,
    'vtot_ambil_tunai'    => $this->format_money($base,$tot_ambil_tunai),
    'vtotal_ambil_cash'   => $settle_ambil_cash,
    'vprev_payment'       => $this->format_money($base,$prev_payment),
    'vpot_gi' => $this->format_money($base,$pot_gi),
    ));
	
    $this->tpl = $tpl;
  }/*}}}*/
 
  function sub_popup_setup_opbal ($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('one_var.html');
    $doc_id = $this->get_var('doc_id',0);
    $cbiid = $this->get_var('cbiid',0);
    $year = date('Y');
    if ($cbiid != 0)
    {
      $sql = "SELECT date_part('year',cbidate) AS thn FROM cashbank_inout WHERE cbiid=".$cbiid;
      $year = $base->dbGetOne($sql);
    }
    $sql = "SELECT name_real,b.history FROM person a, emp b WHERE a.pid=$doc_id AND a.pid=b.pid";
    $rs = $base->dbquery($sql);
    $dr = $rs->fields['name_real'];

    $opbal = unserialize($rs->fields['history']);
    if (!is_array($opbal)) $opbal = array();
    $opbal_gross = '';//$opbal[$year]['gross'];
    $opbal_tax = '';//$opbal[$year]['tax'];

    if ($this->get_var('real') == 'yes')
    {
      $sql = "SELECT history FROM emp WHERE pid=$doc_id";
      $rs = $base->dbquery($sql);
      $rec = array();
      
      $opbal_prev = unserialize($rs->fields['history']);
      if (!is_array($opbal_prev)) $opbal_prev = array();
      $opbal_gross = $opbal_prev[$year]['gross'];
      $opbal_tax = $opbal_prev[$year]['tax'];
    
      $opbal[$year]['gross'] = $this->get_var('opbal_gross') + ($opbal_gross);
      $opbal[$year]['tax'] = $this->get_var('opbal_tax') + ($opbal_tax);
      $rec['history'] = serialize($opbal);
      $sql = $base->db->getUpdateSQL($rs,$rec);
      $base->dbquery($sql);
      echo "<script>alert('done');window.opener.location.replace(window.opener.location);window.close();</script>";
      exit;
    }

    
    $tpl->Assign('ONE',
        "
        <h2>Setup Opening Balance $year</h2>
        <form action='?mod=doctor_ap_popup&cmd=popup_setup_opbal&real=yes&doc_id={$doc_id}&cbiid={$cbiid}' method='post'>
        <table>
        <tr><td>Doctor Name</td><td>{$dr}</td></tr>
        <tr><td>Gross Income</td><td><input type='text' name='opbal_gross' value='$opbal_gross' size='15'/></td></tr>
        <tr><td>Income Tax (Pph21) </td><td><input type='text' name='opbal_tax' value='$opbal_tax' size='15'/><td></td></tr>
        <tr><td colspan=2><input type='submit' value=' Save ' onClick='if(confirm(\"Save ?\")) return true;else return false;'></td></tr>
        </table>
        </form>
        "
    );
    $this->tpl = $tpl;
  }/*}}}*/

  function _add_laboratory($base,$doc_id,$cbiid)
  {
		// COA
		$sql = "SELECT 	coacode||' '||coaname AS coaname,coaid
				FROM 	gl_coa
				WHERE  	(substr(coacode,1,1) IN ('1','2','4','5'))
						AND allow_post='t'
				ORDER BY coacode";
		$rs_coa_al = $base->dbQuery($sql); 
		
		if($doc_id != '')
		{
			if($cbiid==0)
			{
				$dis_lab=' ';
				$add_sql = " AND f.is_payment is null ";
			}
			else
			{
				$dis_lab='readonly';
				$add_sql = " AND f.is_payment is not null AND f.cbiid=".$cbiid;
			}
			//LABORATORY
			$sql_lab="SELECT b.amount, CASE WHEN d.pid=0 THEN d.nama_bebas ELSE e.name_real END AS nama_pasien,a.locid,a.regpid,b.bpid,(CASE WHEN d.is_inpatient='t' THEN (SELECT coaid_cost FROM department_coa WHERE did=15 AND mytype='treatment_in')  ELSE (SELECT coaid_cost FROM department_coa WHERE did=15 AND mytype='treatment_out') END) as coaid
					FROM laboratory_order_chem a
					JOIN (SELECT x.locid,y.bpid, SUM(
						COALESCE(y.amount,0)+COALESCE(y.potongan,0)) as amount
					  FROM laboratory_order_chem_detail x, bill_patient_row y
					  WHERE y.bphid=4 and x.lodid=y.bill_id
					  GROUP BY x.locid,y.bpid) b ON a.locid=b.locid
					JOIN regpatient d ON(d.regpid=a.regpid)
					LEFT JOIN person e ON(d.pid=e.pid)
					LEFT JOIN payment_doc_lab_rad f ON (a.locid = f.locid AND f.romid is null)
					WHERE 1=1 $add_sql AND b.bpid is not null
					and a.doctor_id=".$doc_id."
					";			
			$row_lab="";
			$i=1;
			$persen_komisi_pengirim = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='komisi_dok_pengirim_lab'");
			$tot_lab=0;
			
			if ($persen_komisi_pengirim>0){
        //kalau ada komisi baru eksekusi!
			  $rs_lab = $base->dbQuery($sql_lab);
        if($rs_lab->EOF)
        {
          $row_lab = "<tr><td colspan='4' align='center'><i><strong> No Data </strong></i></td></tr>";
        }

				while(!$rs_lab->EOF)
				{
					$lab_coaid = '<input type="hidden" name="coaid_lab_'.$rs_lab->fields['locid'].'" value="'. $rs_lab->fields['coaid'] .'">'.$rs_coa_al->getMenu2('coaid_al_ap_lab', $rs_lab->fields['coaid'], false, false, 0, '" disabled '); $rs_coa_al->moveFirst();
					
					$lab_check="<input type='hidden' $dis_lab name='locid[".$i."]' id='locid[".$i."]' value='".$rs_lab->fields['locid']."' checked >
								<input type='hidden' name='vlocid[".$i."]' id='vlocid[".$i."]' value='".$rs_lab->fields['locid']."'>";
					$row_lab .='
					<tr>
					  <td align="center">'.$lab_check.' '.$lab_coaid.'</td>
					  <td align="center"><input name="lab_db_'.$rs_lab->fields['locid'].'" type="text" id="lab_db['.$i.']" style="text-align:right" value="'.$rs_lab->fields['amount']*$persen_komisi_pengirim.'" size="15" maxlength="15" readonly /></td>
					  <td align="center"><input name="lab_cr_'.$rs_lab->fields['locid'].'" type="text" id="lab_cr['.$i.']" style="text-align:right" value="0" size="15" maxlength="15" readonly /></td>
					  <td align="center"><input name="lab_ket_'.$rs_lab->fields['locid'].'" '.$dis_lab.' type="text" id="lab_ket['.$i.']" value="JASA MERUJUK LABORATORY '.$rs_lab->fields['nama_pasien'].'  No Order:'.$this->get_admit_key($rs_lab->fields['locid']).' Pada No Reg: '.$this->get_admit_id($rs_lab->fields['regpid']).'" size="60" /></td>
					</tr>';
					$tot_lab +=($rs_lab->fields['amount']*$persen_komisi_pengirim);
					$i++;
					$rs_lab->moveNext();
				}
			
			$totpaydb_ap_lab = $tot_lab;
			$row_lab .= '<tr>
			  <td align="right">Total : </td>
			  <td align="center"><input name="totpaydb_ap_lab" type="text" id="totpaydb_ap_lab" style="text-align:right;" value="'.$this->format_money($base,$totpaydb_ap_lab).'" size="15" onkeyup="entryFormatMoneyFloat(this)" readonly /></td>
			  <td align="center"><input name="totpaycr_lab" type="text" id="totpaycr_ap_lab" style="text-align:right;" value="0" onkeyup="entryFormatMoneyFloat(this)" size="15" readonly /></td>
			  <td align="center"></td>
			</tr>
			';
		}else{
			$row_lab = "<tr><td colspan='4' align='center'><i><strong> No Data <strong></i></td></tr>";
			$row_lab .= '<tr>
			  <td align="right">Total : </td>
			  <td align="center"><input name="totpaydb_ap_lab" type="text" id="totpaydb_ap_lab" style="text-align:right;" value="0" size="15"  onkeyup="entryFormatMoneyFloat(this)" readonly /></td>
			  <td align="center"><input name="totpaycr_lab" type="text" id="totpaycr_ap_lab" style="text-align:right;" value="0" size="15" onkeyup="entryFormatMoneyFloat(this)" readonly /></td>
			  <td align="center"></td>
			</tr>
			';		
		}
	}
	else
	{
		$row_lab = "<tr><td colspan='4' align='center'><i><strong> No Data <strong></i></td></tr>";
		$row_lab .= '<tr>
          <td align="right">Total : </td>
          <td align="center"><input name="totpaydb_ap_lab" type="text" id="totpaydb_ap_lab" style="text-align:right;" value="0" size="15"  onkeyup="entryFormatMoneyFloat(this)" readonly /></td>
          <td align="center"><input name="totpaycr_lab" type="text" id="totpaycr_ap_lab" style="text-align:right;" value="0" size="15" onkeyup="entryFormatMoneyFloat(this)" readonly /></td>
          <td align="center"></td>
        </tr>
		';
	}
	
	return $row_lab;
  }
  
  function _add_radiologi($base,$doc_id,$cbiid)
  {
		//COA
	  	$sql = "SELECT 	coacode||' '||coaname AS coaname,coaid
				FROM 	gl_coa
				WHERE  	(substr(coacode,1,1) IN ('1','2','4','5'))
						AND allow_post='t'
				ORDER BY coacode";
		$rs_coa_al = $base->dbQuery($sql); 
		

	  if($doc_id != '')
	  {
		if($cbiid==0)
		{
			$dis_rad=' ';
			$add_sql2 = " AND f.is_payment is null ";
		}
		else
		{
			$dis_rad='readonly';
			$add_sql2 = " AND f.is_payment is not null AND f.cbiid=".$cbiid;
		}
		/***
		$sql_rad = "SELECT b.amount, CASE WHEN d.pid=0 THEN d.nama_bebas ELSE e.name_real END AS nama_pasien,a.romid,a.regpid,b.bpid,(CASE WHEN d.is_inpatient='t' THEN (SELECT coaid_cost FROM department_coa WHERE did=15 AND mytype='treatment_in')  ELSE (SELECT coaid_cost FROM department_coa WHERE did=16 AND mytype='treatment_out') END) as coaid
            FROM radiologi_order_mst a
            JOIN (SELECT x.romid,y.bpid, SUM(
                	COALESCE(y.amount,0)+COALESCE(y.potongan,0)) as amount
                  FROM radiologi_order x, bill_patient_row y
                  WHERE y.bphid=5 and x.roid=y.bill_id
                  GROUP BY x.romid,y.bpid) b ON a.romid=b.romid
            INNER JOIN person c ON c.pid=coalesce(a.perujuk_id,0)
            JOIN regpatient d ON(d.regpid=a.regpid)
            LEFT JOIN person e ON(d.pid=e.pid)
			LEFT JOIN payment_doc_lab_rad f ON (a.romid = f.romid AND f.locid is null)
            WHERE 1=1 $add_sql2 AND b.bpid is not null
			and a.perujuk_id=".$doc_id."
			";
    ***/
                $sql_rad = "SELECT SUM(COALESCE(y.amount,0)+COALESCE(y.potongan,0)) as amount
        , CASE WHEN d.pid=0 THEN d.nama_bebas ELSE e.name_real END AS nama_pasien,a.romid,a.regpid,y.bpid,(CASE WHEN d.is_inpatient='t' THEN (SELECT coaid_cost FROM department_coa WHERE did=15 AND mytype='treatment_in')  ELSE (SELECT coaid_cost FROM department_coa WHERE did=16 AND mytype='treatment_out') END) as coaid
            FROM radiologi_order_mst a
            JOIN person c ON c.pid=coalesce(a.perujuk_id,0)
            JOIN regpatient d ON(d.regpid=a.regpid)
            join radiologi_order x on (a.romid=x.romid)
            join bill_patient_row y on (x.roid=y.bill_id and y.bphid=5)

            LEFT JOIN person e ON(d.pid=e.pid)
                        LEFT JOIN payment_doc_lab_rad f ON (a.romid = f.romid AND f.locid is null)
            WHERE 1=1 $add_sql2 AND y.bpid is not null
                        and a.perujuk_id=".$doc_id."
            group by y.bpid , a.romid , a.regpid ,y.bpid ,d.pid ,d.nama_bebas,e.name_real,d.is_inpatient
                        ";
    
		$row_rad=" ";
		$persen_komisi_pengirim = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='komisi_dok_pengirim_rad'");
		$j=1;
		$tot_rad=0;
		
		if ($persen_komisi_pengirim>0){
      //kalau ada komisi utk rujuk rad baru eksekusi query di atas
      $rs_rad = $base->dbQuery($sql_rad);
      if($rs_rad->EOF)
      {
        $row_rad = "<tr><td colspan='4' align='center'><i><strong> No Data </strong></i></td></tr>";
      }


			while(!$rs_rad->EOF)
			{
				
				$rad_coaid = '<input type="hidden" name="coaid_rad_'.$rs_rad->fields['romid'].'" value="'. $rs_rad->fields['coaid'] .'">'.$rs_coa_al->getMenu2('coaid_al_ap_rad', $rs_rad->fields['coaid'], false, false, 0, '" disabled '); $rs_coa_al->moveFirst();
				
							
				$rad_cheked="<input type='hidden' name='romid[".$j."]' $dis_rad id='romid[".$j."]' value='".$rs_rad->fields['romid']."' checked >
				<input type='hidden' name='vromid[".$j."]' id='vromid[".$j."]' value='".$rs_rad->fields['romid']."'>";
				
				$row_rad .='
				<tr>
				  <td align="center">'.$rad_cheked.' '.$rad_coaid.'</td>
				  <td align="center">
									<input name="rad_db_'.$rs_rad->fields['romid'].'" type="text" id="rad_db['.$j.']" style="text-align:right" value="'.$rs_rad->fields['amount']*$persen_komisi_pengirim.'" size="15" maxlength="15" readonly />
				 </td>
				  <td align="center">
									<input name="rad_cr_'.$rs_rad->fields['romid'].'" type="text" id="rad_cr['.$j.']" style="text-align:right" value="0" size="15" maxlength="15" readonly />
				</td>
				  <td align="center">
									<input name="rad_ket_'.$rs_rad->fields['romid'].'" '.$dis_rad.' type="text" id="rad_ket['.$j.']" value="JASA MERUJUK RADIOLOGI '.$rs_rad->fields['nama_pasien'].'  No Order:'.$this->get_admit_key($rs_rad->fields['romid']).' Pada No Reg: '.$this->get_admit_id($rs_rad->fields['regpid']).'" size="60" />
				</td>
				</tr>';
				
				$j++;
				$tot_rad +=($rs_rad->fields['amount']*$persen_komisi_pengirim);
				$rs_rad->moveNext();
			}
			
			$totpaydb_ap_rad = $tot_rad;
			
			$row_rad .='
				<tr>
			  <td align="right">Total : </td>
			  <td align="center"><input name="totpaydb_ap_rad" type="text" id="totpaydb_ap_rad" style="text-align:right;" value="'.$this->format_money($base,$totpaydb_ap_rad).'" size="15" onkeyup="entryFormatMoneyFloat(this)" readonly /></td>
			  <td align="center"><input name="totpaycr_rad" type="text" id="totpaycr_ap_rad" style="text-align:right;" value="0" size="15" onkeyup="entryFormatMoneyFloat(this)" readonly /></td>
			  <td align="center" ></td>
			</tr>
			';
		}else {
			$row_rad = "<tr><td colspan='4' align='center'><i><strong> No Data <strong></i></td></tr>";
			$row_rad .='
				<tr>
			  <td align="right">Total : </td>
			  <td align="center"><input name="totpaydb_ap_rad" type="text" id="totpaydb_ap_rad" style="text-align:right;" value="0" size="15" onkeyup="entryFormatMoneyFloat(this)" readonly /></td>
			  <td align="center"><input name="totpaycr_rad" type="text" id="totpaycr_ap_rad" style="text-align:right;" value="0" size="15" onkeyup="entryFormatMoneyFloat(this)" readonly /></td>
			  <td align="center" ></td>
			</tr>
			';	
		}
	}
	else
	{
		$row_rad = "<tr><td colspan='4' align='center'><i><strong> No Data <strong></i></td></tr>";
		$row_rad .='
			<tr>
          <td align="right">Total : </td>
          <td align="center"><input name="totpaydb_ap_rad" type="text" id="totpaydb_ap_rad" style="text-align:right;" value="0" size="15" onkeyup="entryFormatMoneyFloat(this)" readonly /></td>
          <td align="center"><input name="totpaycr_rad" type="text" id="totpaycr_ap_rad" style="text-align:right;" value="0" size="15" onkeyup="entryFormatMoneyFloat(this)" readonly /></td>
          <td align="center" ></td>
        </tr>
		';
	}
	
	return $row_rad;
  }
  
  function _add_medical_equip($base,$doc_id,$cbiid)
  {
		//$base->db->debug = true;
		//COA
	  	$sql = "SELECT 	coacode||' '||coaname AS coaname,coaid
				FROM 	gl_coa
				WHERE  	(substr(coacode,1,1) IN ('1','2','4','5'))
						AND allow_post='t'
				ORDER BY coacode";
		$rs_coa_al = $base->dbQuery($sql); 
		
		
		if($doc_id != '')
		{
			if($cbiid==0)
			{
				$dis_med = '';
				$add_sql3 = " AND z.is_payment is null ";
			}
			else
			{
				$dis_med = ' readonly ';
				$add_sql3 = " AND z.is_payment is not null AND z.cbiid=".$cbiid;
			}
			
			$sql_med = "(SELECT a.paid,0  as debit,(y.cost_dr::INTEGER * a.persen_share_dok_pengganti / 100) as credit,a.regpid,
					 CASE WHEN b.pid=0 THEN b.nama_bebas ELSE c.name_real END AS nama_pasien,('Diganti oleh dokter ' || get_doctor_name(a.dokter_pengganti_id) || 'Untuk Pasien: '  || CASE WHEN b.pid=0 THEN b.nama_bebas ELSE c.name_real END || ' No Reg:' || b.no_reg) as ket
					FROM patient_alat a
					LEFT JOIN regpatient b ON (a.regpid=b.regpid) JOIN person c ON (b.pid = c.pid)
					LEFT JOIN bill_patient_row y ON (y.bphid=2 and y.bill_id=a.paid)
					LEFT JOIN payment_equipment_ap z ON (a.paid = z.paid AND z.status='CM') WHERE 1=1 $add_sql3 AND
					a.doctor_id=".$doc_id." and a.dokter_pengganti_id is not null AND a.persen_share_dok_pengganti <> 0 and y.cost_dr <> 0 
					AND y.bpid is not null)
					UNION ALL 
					(SELECT a.paid,(y.cost_dr::INTEGER * a.persen_share_dok_pengganti / 100) as debit,0 as credit,a.regpid,
					 CASE WHEN b.pid=0 THEN b.nama_bebas ELSE c.name_real END AS nama_pasien,('Menggantikan dokter' || get_doctor_name(a.doctor_id) || 'Untuk Pasien: '  || CASE WHEN b.pid=0 THEN b.nama_bebas ELSE c.name_real END || ' No Reg:' || b.no_reg)  as ket
					FROM patient_alat a
					LEFT JOIN regpatient b ON (a.regpid=b.regpid) JOIN person c ON (b.pid = c.pid)
					LEFT JOIN bill_patient_row y ON (y.bphid=2 and y.bill_id=a.paid) 
					LEFT JOIN payment_equipment_ap z ON (a.paid = z.paid AND z.status='DM') WHERE 1=1 $add_sql3
					and a.dokter_pengganti_id=".$doc_id." AND a.persen_share_dok_pengganti <> 0 and y.cost_dr <> 0 AND y.bpid is not null)
					ORDER BY paid
				";
			$rs_med = $base->dbQuery($sql_med);
			
			$row_med=" ";
			$k=1;
			$tot_med=0;
			if($rs_med->EOF)
			{
				$row_med = "<tr><td colspan='4' align='center'><i><strong> No Data </strong></i></td></tr>";
			}
			
			$totpaydb_ap_med =0;
			$totpaycr_ap_med = 0;
			$coaid_jasa_dokter = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account = 'MY_DR_AP_CTRL_ACC'");
			
			while(!$rs_med->EOF)
			{
				$med_coaid = '<input type="hidden" name="coaid_med_'.$rs_med->fields['paid'].'" value="'. $coaid_jasa_dokter .'">'.$rs_coa_al->getMenu2('coaid_al_ap_med', $coaid_jasa_dokter, false, false, 0, '" disabled '); $rs_coa_al->moveFirst();
				
							
				$med_cheked="<input type='hidden' name='paid[".$k."]' id='paid_".$rs_med->fields['regpid']."' value='".$rs_med->fields['paid']."' onchange='pil_alat(this,".$rs_med->fields['paid'].",".$rs_med->fields['debit'].",".$rs_med->fields['credit'].")' checked >
				<input type='hidden' name='vpaid[".$k."]' id='vpaid_".$rs_med->fields['paid']."' value='".$rs_med->fields['paid']."'>";
			
				$row_med .='
				<tr id="row_alat_'.$rs_med->fields['paid'].'" style="display:">
				  <td align="center">'.
										$med_cheked.' '.$med_coaid
				  .'</td>
				  <td align="center">
										<input name="med_db_'.$rs_med->fields['paid'].'" type="text" id="med_db['.$k.']" style="text-align:right" value="'.$rs_med->fields['debit'].'" size="15" maxlength="15" readonly  />
				  </td>
				  <td align="center"><input name="med_cr_'.$rs_med->fields['paid'].'" type="text" id="med_cr['.$k.']" style="text-align:right" value="'.$rs_med->fields['credit'].'" size="15" maxlength="15" readonly  /></td>
				  <td align="center"><input name="med_ket_'.$rs_med->fields['paid'].'" '.$dis_med.' type="text" id="med_ket['.$k.']" value="'.$rs_med->fields['ket'].'" size="60" /></td>
				</tr>';
				
				$totpaycr_ap_med += $rs_med->fields['credit'];
				$totpaydb_ap_med += $rs_med->fields['debit'];
				$k++;
				$rs_med->moveNext();
			}
			
			$row_med .='
				<tr>
				  <td align="right">Total : </td>
				  <td align="center"><input name="totpaydb_ap_med" type="text" id="totpaydb_ap_med" style="text-align:right;" value="'.$this->format_money($base,$totpaydb_ap_med).'" size="15" readonly /></td>
				  <td align="center"><input name="totpaycr_ap_med" type="text" id="totpaycr_ap_med" style="text-align:right;" value="'.$this->format_money($base,$totpaycr_ap_med).'" size="15" readonly /></td>
				  <td align="center"></td>
				</tr>
			';
		}
		else
		{
			$row_med = "<tr><td colspan='4' align='center'><i><strong> No Data <strong></i></td></tr>";
			$row_med .='
				<tr>
				  <td align="right">Total : </td>
				  <td align="center"><input name="totpaydb_ap_med" type="text" id="totpaydb_ap_med" style="text-align:right;" value="0" size="15" readonly /></td>
				  <td align="center"><input name="totpaycr_ap_med" type="text" id="totpaycr_ap_med" style="text-align:right;" value="0" size="15" readonly /></td>
				  <td align="center"></td>
				</tr>
			';
		}
		
		return $row_med;
  }
      

    function sub_list_doctor_jaspel_old($base) /*{{{*/
    {
      //$base->db->debug = true;

      $dp = new dateparse;
      $tpl = $base->_get_tpl('list_doctor_jaspel.html');

      $tpl->defineDynamicBlock('row_op');    
      $tpl->defineDynamicBlock('row_ip');

      $sdate = $this->get_var('sdate',date("d-m-Y"));
      $edate = $this->get_var('edate',date("d-m-Y"));
      $doc_id = $this->get_var('doc_id',0);
      $is_inpatient = $this->get_var('is_inpatient', 'all');
      $prosesstat = $this->get_var('prosesstat','not_proses');

      $sql = "SELECT  DISTINCT a.nama,a.pid
            FROM  list_dokter a, ap_medical_service b 
            WHERE   a.pid=b.pid
                  AND COALESCE(b.status,0)=0
                  --AND DATE(b.apdate) BETWEEN DATE('".date('Y-m-d', strtotime($sdate))."') AND DATE('".date('Y-m-d', strtotime($edate))."')
          ";
      $sql .= " ORDER BY a.nama";
      $rs_doc = $base->dbQuery($sql);
      $cb_doc = $rs_doc->getMenu2('doc_id', $doc_id, true, false, 0, 'class="box" id="doc_id" ');

      $rs_prosstat = $base->dbQuery("SELECT 'Semua', 'all' UNION SELECT 'Belum Diproses', 'not_proses' UNION SELECT 'Sudah Diproses', 'proses'");
      $cb_prosstat = $rs_prosstat->getMenu2('prosesstat', $prosesstat, false, false,0,'class="box" id="prosesstat"');

      $rs_RegType = $base->dbQuery("SELECT 'Semua', 'all' UNION SELECT 'OP', 'f' UNION SELECT 'IP', 't'");
      $cb_RegType = $rs_RegType->getMenu2('is_inpatient', $this->get_var('is_inpatient'), false, false, 0, 'id="is_inpatient"');

      $tpl->assign(array(
          'SDATE'         => $sdate,
          'EDATE'         => $edate,
          'CB_DOC'        => $cb_doc,
          'CBREGTYPE'     => $cb_RegType,
          'VPAY_STATUS'   => $cb_prosstat,
          'TGLAP'         => $dp->isodate2stringina(date('Y-m-d', strtotime($sdate))) . ' s/d '.$dp->isodate2stringina(date('Y-m-d', strtotime($edate))),
          'VDOKTER'       => ($doc_id)? $base->dbGetOne("SELECT name_real FROM person WHERE pid='".$doc_id."' ") : '',
          'VDRID'         => $doc_id,
          'SID'           => MYSID,
      ));

      $addsql = "";
      
      if ($sdate != '' && $edate != '')
      {
        $addsql .= " AND DATE(a.apdate) BETWEEN DATE('".date('Y-m-d', strtotime($sdate))."') AND DATE('".date('Y-m-d', strtotime($edate))."') ";
      }

      if($is_inpatient!=''){
        if($is_inpatient=='all')
          $addsql .= " ";
        if($is_inpatient=='t')
          $addsql .= " AND c.is_inpatient IS TRUE ";
        if($is_inpatient=='f')
          $addsql .= " AND c.is_inpatient IS FALSE ";
      }

      if($prosesstat=='all')
          $addsql .= " ";
      if($prosesstat=='not_proses')
          $addsql .= " AND a.is_final IS NOT TRUE ";
      if($prosesstat=='proses')
          $addsql .= " AND a.is_final IS TRUE ";

      $tarif_penunjang = array();
      //$tarif_penunjang['lab'] = $base->dbGetone("SELECT jasmed_bpjs FROM department WHERE dept_code = 'lab'");
      //$tarif_penunjang['rad'] = $base->dbGetone("SELECT jasmed_bpjs FROM department WHERE dept_code = 'rad'");
      //$tarif_penunjang['rehab'] = $base->dbGetone("SELECT jasmed_bpjs FROM department WHERE dept_code = 'rehab'");
      //$tarif_penunjang['hemo'] = $base->dbGetone("SELECT jasmed_bpjs FROM department WHERE dept_code = 'hemo'");

      // OUTPATIENT     ===========================================

      $sql = "SELECT a.amsid,a.bpid, a.amount, a.amount_gross, a.amount_draft, a.amount_gross_draft, a.is_final, c.regpid,
                      b.bill_type||'-'|| b.bill_no AS billno, (CASE WHEN c.pid = 0 THEN c.nama_bebas ELSE d.name_real END) as nama_pasien, c.pid,
                      COALESCE(fn_bpjs_total_inacbg_new(b.regpid, a.bpid), 0) AS tarif_inacbg,
                      MAX(CASE WHEN f.is_konsul IS TRUE THEN e.cost_dr ELSE 0 END) as cost_dr,
                      g.jasmed_bpjs,
                      MAX(CASE WHEN e.bphid = 4 THEN
                                'lab' 
                              WHEN e.bphid = 5 THEN
                                'rad' 
                              WHEN e.bphid = 42 THEN
                                'hemo' 
                              WHEN e.bphid = 48 THEN
                                'rehab' 
                              ELSE 
                                NULL 
                              END) as penunjang
              FROM ap_medical_service a
                  INNER JOIN bill_patient b ON (b.bpid=a.bpid)
                  INNER JOIN regpatient c ON (c.regpid=b.regpid)
                  INNER JOIN person d ON (c.pid=d.pid)
                  LEFT JOIN bill_patient_row e ON a.bpid = e.bpid AND e.doctor_id = a.pid
                  LEFT JOIN poly_tdk_list f ON e.bphid = 3 AND e.base_id = f.ptiid
                  LEFT JOIN department g ON c.current_dept_nr = g.did
              WHERE a.pid='{$doc_id}' AND COALESCE(a.status,0)=0 AND a.amount_draft <> 0
                    AND c.is_inpatient IS FALSE
                    {$addsql}
              GROUP BY a.amsid,a.bpid, a.amount, a.amount_gross, a.amount_draft, a.amount_gross_draft,a.is_final, c.regpid, billno, nama_pasien, c.pid, tarif_inacbg, g.jasmed_bpjs
              ORDER BY a.amsid";
      $rs = $base->dbquery($sql);

      if($rs->EOF)
      {
        $tpl->assign('row_op', '<tr><td colspan=8>Data Tidak Ditemukan</td></tr>');
      }

      $no = 1;

      while(!$rs->EOF)
      {

        if($tarif_penunjang[$rs->fields['penunjang']]=='')
          $penunjang = 0;
        else
          $penunjang = $tarif_penunjang[$rs->fields['penunjang']];

        $tpl->assignDynamic('row_op',array(
          'VNO'                 => $no++,

          'DIS_CHK_OP'          => $rs->fields['is_final'] == 't' ? 'disabled="disabled"' : '',

          'VAMSID'              => $rs->fields['amsid'],
          'VInvoiceAP'          => $rs->fields['amsid'],

          'Vregpid'             => $rs->fields['regpid'],
          'Vbpid'               => $rs->fields['bpid'],
          'Vis_inpatient'       => 'f',
          'Vamount_draft'       => $rs->fields['amount_draft'],
          'Vamount_gross_draft' => $rs->fields['amount_gross_draft'],

          'VKeterangan'         => "[".$this->get_medical_record_id($rs->fields['pid'])."] / " .$rs->fields['billno']."<br/>" .$rs->fields['nama_pasien'],
          'Vinvoice'            => $rs->fields['amount_draft'],

          'VtxtTarifINACBG'     => $this->format_money($base,$rs->fields['tarif_inacbg']),
          'VTarifINACBG'        => $rs->fields['tarif_inacbg'],

          'VtxtDPJP'            => $this->format_money($base,$rs->fields['jasmed_bpjs']),
          'VDPJP'               => $rs->fields['jasmed_bpjs'],

          'VtxtPenunjang'       => $this->format_money($base,$penunjang),
          'VPenunjang'          => $penunjang,
        ));
        $tpl->parseConcatDynamic('row_op'); 

        $rs->movenext();
      }

      // INPATIENT     ===========================================
      $sql= "select 't' from person a, tenaga_medis b WHERE a.tmid = b.tmid AND LOWER(b.title) = 'umum' AND a.pid = '{$doc_id}'";
      $is_doctor_umum = $base->dbGetOne($sql);

      // kenapa angkanya banyak? suapay bisa disisipin di tengah
      $hirarki_dr = array();
      $hirarki_dr[0]  = 'Dr Umum';
      $hirarki_dr[10] = 'Dr Operator';
      $hirarki_dr[20] = 'Dr Anastesi';
      $hirarki_dr[30] = 'Dr Anak';
      $hirarki_dr[40] = 'Dr DPJP';
      $hirarki_dr[50] = 'Dr RABER';

      $persen_jasmed = array();
      $persen_jasmed['umum']            = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'tarif_jasmed_bpjs_visit_umum'");
      $persen_jasmed['operator']        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'persentase_jasmed_bpjs_operator'");
      $persen_jasmed['operator_raber']  = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'persentase_jasmed_bpjs_operator_raber'");
      $persen_jasmed['anastesi']        = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'persentase_jasmed_bpjs_anastesi'");
      $persen_jasmed['anak']            = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'persentase_jasmed_bpjs_anak'");
      $persen_jasmed['dpjp']            = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'persentase_jasmed_bpjs_dpjp'");
      $persen_jasmed['dpjp_raber']      = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'persentase_jasmed_bpjs_dpjp_raber'");
      $persen_jasmed['raber']           = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'persentase_jasmed_bpjs_raber'");

      $sql = "SELECT a.amsid,a.bpid, a.amount, a.amount_gross, a.amount_draft, a.amount_gross_draft, a.is_final, c.regpid,
                      b.bill_type||'-'|| b.bill_no AS billno, (CASE WHEN c.pid = 0 THEN c.nama_bebas ELSE d.name_real END) as nama_pasien, c.pid,
                      COALESCE(fn_bpjs_total_inacbg_new(b.regpid, a.bpid), 0) AS tarif_inacbg,
                      MAX(CASE WHEN f.is_konsul IS TRUE THEN e.cost_dr ELSE 0 END) as cost_dr,
                      g.jasmed_bpjs,
                      MAX(CASE WHEN e.bphid = 4 THEN
                                'lab' 
                              WHEN e.bphid = 5 THEN
                                'rad' 
                              WHEN e.bphid = 42 THEN
                                'hemo' 
                              WHEN e.bphid = 48 THEN
                                'rehab' 
                              ELSE 
                                NULL 
                              END) as penunjang,
                      MIN(CASE WHEN '{$is_doctor_umum}' = 't' THEN
                                  0
                              WHEN e.doctor_id = {$doc_id} AND ((e.bphid = 10 AND e.title = 'kepala') OR (e.bphid = 14 AND h.ob_detail_type = 2)) THEN
                                  10 -- operator
                              WHEN e.doctor_id = {$doc_id} AND ((e.bphid = 11 AND e.title = 'anasthesy') OR (e.bphid = 14 AND h.ob_detail_type = 4)) THEN
                                  20 -- anastesi
                              WHEN e.doctor_id = {$doc_id} AND ((e.bphid = 10 AND e.title = 'resusitator') OR (e.bphid = 14 AND h.ob_detail_type = 3)) THEN
                                  30 -- anak
                              WHEN c.doctor_id = {$doc_id} THEN
                                  40 -- dpjp
                              WHEN c.doctor_id <> {$doc_id} THEN
                                  50 -- raber
                              END) as hirarki,
                      COUNT(CASE WHEN e.bphid NOT IN (4, 5, 42, 48, 16, 9, 10, 11, 12, 14) AND e.doctor_id <> {$doc_id} THEN
                                  1
                                ELSE
                                  NULL
                            END) as jml_dr
              FROM ap_medical_service a
                  INNER JOIN bill_patient b ON (b.bpid=a.bpid)
                  INNER JOIN regpatient c ON (c.regpid=b.regpid)
                  INNER JOIN person d ON (c.pid=d.pid)
                  LEFT JOIN bill_patient_row e ON a.bpid = e.bpid
                  LEFT JOIN poly_tdk_list f ON e.bphid = 3 AND e.base_id = f.ptiid
                  LEFT JOIN department g ON c.current_dept_nr = g.did
                  LEFT JOIN ob_order_detail h ON e.bphid = 14 AND e.bill_id = h.obodid 
              WHERE a.pid='{$doc_id}' AND COALESCE(a.status,0)=0 AND a.amount_draft <> 0 
                    AND c.is_inpatient IS TRUE
                    {$addsql}
              GROUP BY a.amsid,a.bpid, a.amount, a.amount_gross, a.amount_draft, a.amount_gross_draft,a.is_final, c.regpid, billno, nama_pasien, c.pid, tarif_inacbg, g.jasmed_bpjs
              ORDER BY a.amsid";
      $rs = $base->dbquery($sql);

      if($rs->EOF)
      {
        $tpl->assign('row_ip', '<tr><td colspan=8>Data Tidak Ditemukan</td></tr>');
      }

      $no = 1;

      while(!$rs->EOF)
      {

        if($rs->fields['jml_dr'] > 0 AND $rs->fields['hirarki']!=5 AND $rs->fields['hirarki']!=0)
          $raber_txt = ' (RABER)';
        else
          $raber_txt = '';

        $umum       = 0;
        $operator   = 0;
        $anastesi   = 0;
        $anak       = 0;
        $dpjp       = 0;
        $raber      = 0;
        $penunjang  = 0;

        // umum
        if($rs->fields['hirarki']==0)
          $umum = $persen_jasmed['umum'];

        // non raber
        if($rs->fields['jml_dr'] == 0)
          $tarif_operator = ($persen_jasmed['operator'] / 100) * $rs->fields['tarif_inacbg'];
        else // raber
          $tarif_operator = ($persen_jasmed['operator_raber'] / 100) * $rs->fields['tarif_inacbg'];

        // operator
        if($rs->fields['hirarki']==10) 
          $operator = $tarif_operator;

        // anastesi
        if($rs->fields['hirarki']==20)
          $anastesi = ($persen_jasmed['anastesi'] / 100) * $tarif_operator;

        // anak
        if($rs->fields['hirarki']==30)
          $anak = ($persen_jasmed['anak'] / 100) * $tarif_operator;

        // dpjp
        if($rs->fields['hirarki']==40)
        {
          if($rs->fields['jml_dr'] == 0) // raber
            $dpjp = ($persen_jasmed['dpjp'] / 100) * $rs->fields['tarif_inacbg'];
          else
            $dpjp = ($persen_jasmed['dpjp_raber'] / 100) * $rs->fields['tarif_inacbg'];
        }

        // raber
        if($rs->fields['hirarki']==50)
          $raber = ($persen_jasmed['raber'] / 100) * $rs->fields['tarif_inacbg'];

        // penunjang
        if($rs->fields['penunjang']!='')
          $penunjang = $tarif_penunjang[$rs->fields['penunjang']];

        $tpl->assignDynamic('row_ip',array(
          'VNO'                 => $no++,

          'DIS_CHK_IP'          => $rs->fields['is_final'] == 't' ? 'disabled="disabled"' : '',

          'VAMSID'              => $rs->fields['amsid'],
          'VInvoiceAP'          => $rs->fields['amsid'],

          'Vregpid'             => $rs->fields['regpid'],
          'Vbpid'               => $rs->fields['bpid'],
          'Vis_inpatient'       => 't',
          'Vamount_draft'       => $rs->fields['amount_draft'],
          'Vamount_gross_draft' => $rs->fields['amount_gross_draft'],

          'Vkode_penunjang'     => $rs->fields['penunjang'],
          'Vhirarki_dr'         => $rs->fields['hirarki'],
          'Vjml_tdk_raber'      => $rs->fields['jml_dr'],

          'VKeterangan'         => "[".$this->get_medical_record_id($rs->fields['pid'])."] / " .$rs->fields['billno']."<br/>" .$rs->fields['nama_pasien'],

          'Vtxtinvoice'         => $this->format_money($base,$rs->fields['amount_draft']),
          'Vinvoice'            => $rs->fields['amount_draft'],

          'VStatusDr'           => $hirarki_dr[$rs->fields['hirarki']].$raber_txt,

          'VtxtTarifINACBG'     => $this->format_money($base,$rs->fields['tarif_inacbg']),
          'VTarifINACBG'        => $rs->fields['tarif_inacbg'],          

          'VtxtOperator'        => $this->format_money($base,$operator),
          'VOperator'           => $operator,

          'VtxtAnastesi'        => $this->format_money($base,$anastesi),
          'VAnastesi'           => $anastesi,

          'VtxtAnak'            => $this->format_money($base,$anak),
          'VAnak'               => $anak,

          'VtxtDPJP'            => $this->format_money($base,$dpjp),
          'VDPJP'               => $dpjp,

          'VtxtRaber'           => $this->format_money($base,$raber),
          'VRaber'              => $raber,

          'VtxtUmum'            => $this->format_money($base,$umum),
          'VUmum'               => $umum,

          'VtxtPenunjang'       => $this->format_money($base,$penunjang),
          'VPenunjang'          => $penunjang,
        ));
        $tpl->parseConcatDynamic('row_ip'); 

        $rs->movenext();
      }

      $this->tpl = $tpl;
    }
    /*}}}*/

    function sub_act_doctor_jaspel($base) /*{{{*/
    {
      //if($this->S['userdata']->pid=='1') $base->db->debug = true;

      $doctor_id       = $this->get_var('dr_id');

      $this->myprint_r($this->Q);
      $this->myprint_r($this->P);

      // VAR OUT PATIENT 
      $amsid_op       = $this->get_var('amsid_op');
      $is_inpatient   = $this->get_var('is_inpatient');
      $regpid         = $this->get_var('regpid');
      $bpid           = $this->get_var('bpid');
      $amount_draft         = $this->get_var('amount_draft');
      $amount_gross_draft   = $this->get_var('amount_gross_draft');
      $status               = $this->get_var('status');

      $tarif_inacbgs  = $this->get_var('tarif_inacbgs');
      $dpjp           = $this->get_var('dpjp');
      $penunjang      = $this->get_var('penunjang');

      // VAR INPATIENT
      $amsid_ip         = $this->get_var('amsid_ip');
      $is_inpatient     = $this->get_var('is_inpatient');
      $regpid           = $this->get_var('regpid');
      $bpid             = $this->get_var('bpid');
      $amount_draft         = $this->get_var('amount_draft');
      $amount_gross_draft   = $this->get_var('amount_gross_draft');
      $status               = $this->get_var('status');
      $kode_penunjang   = $this->get_var('kode_penunjang');
      $hirarki_dr       = $this->get_var('hirarki');
      $jml_tdk_raber    = $this->get_var('jml_tdk_raber');

      $tarif_inacbgs    = $this->get_var('tarif_inacbgs');
      $operator         = $this->get_var('operator');
      $anastesi         = $this->get_var('anastesi');
      $anak             = $this->get_var('anak');
      $dpjp             = $this->get_var('dpjp');
      $raber            = $this->get_var('raber');
      $umum             = $this->get_var('umum');
      $penunjang        = $this->get_var('penunjang');

      $base->db->beginTrans(); 

      $sql    = "SELECT * FROM ap_jaspel WHERE 1=2";
      $rsi    = $base->dbquery($sql);

      // OUT PATIENT
      if(!empty($amsid_op))
      {
        foreach($amsid_op as $idx => $amsid) 
        {

          // INSERT ap_jaspel
          $rec = array();

          $ajid_op = $base->dbGetOne("SELECT nextval('ap_jaspel_ajid_seq')");

          $rec['ajid']                = $ajid_op;
          $rec['amsid']               = $amsid;
          $rec['bpid']                = $bpid[$amsid];
          $rec['regpid']              = $regpid[$amsid];
          $rec['doctor_id']           = $doctor_id;
          $rec['tarif_inacbgs']       = $tarif_inacbgs[$amsid];
          $rec['amount_draft']        = $amount_draft[$amsid];
          $rec['amount_gross_draft']  = $amount_gross_draft[$amsid];
          $rec['is_inpatient']        = $is_inpatient[$amsid];

          $rec['status']              = $status[$amsid];
          $rec['kode_penunjang']      = $kode_penunjang[$amsid];
          $rec['hirarki_dr']          = $hirarki_dr[$amsid];
          $rec['jml_tdk_raber']       = $jml_tdk_raber[$amsid];

          $rec['dpjp']                = $dpjp[$amsid];
          $rec['penunjang']           = $penunjang[$amsid];

          $sqli = $base->db->getInsertSql($rsi,$rec);
          $ok = $base->dbQuery($sqli);

          $cost_dr =  $rec['dpjp'] + $rec['penunjang'];

          // UPDATE ap_medical_service
          $sqli = "UPDATE ap_medical_service 
                    SET amount=".$cost_dr." ,
                        amount_gross=".$cost_dr." ,
                        is_final='t',
                        modify_id=".$this->S['userdata']->pid." ,
                        modify_time='now()' 
                    WHERE amsid=".$amsid." "; 
          $ok = $base->dbQuery($sqli);

        }
      }

      // IN PATIENT
      if(!empty($amsid_ip))
      {
        foreach($amsid_ip as $idx => $amsid) 
        {

          // INSERT ap_jaspel
          $rec = array();

          $ajid_op = $base->dbGetOne("SELECT nextval('ap_jaspel_ajid_seq')");

          $rec['ajid']                = $ajid_op;
          $rec['amsid']               = $amsid;
          $rec['bpid']                = $bpid[$amsid];
          $rec['regpid']              = $regpid[$amsid];
          $rec['doctor_id']           = $doctor_id;
          $rec['tarif_inacbgs']       = $tarif_inacbgs[$amsid];
          $rec['amount_draft']        = $amount_draft[$amsid];
          $rec['amount_gross_draft']  = $amount_gross_draft[$amsid];
          $rec['is_inpatient']        = $is_inpatient[$amsid];

          $rec['status']              = $status[$amsid];
          $rec['kode_penunjang']      = $kode_penunjang[$amsid];
          $rec['hirarki_dr']          = $hirarki_dr[$amsid];
          $rec['jml_tdk_raber']       = $jml_tdk_raber[$amsid];

          $rec['operator']            = $operator[$amsid];
          $rec['anastesi']            = $anastesi[$amsid];
          $rec['anak']                = $anak[$amsid];
          $rec['umum']                = $umum[$amsid];
          $rec['dpjp']                = $dpjp[$amsid];
          $rec['raber']               = $raber[$amsid];
          $rec['penunjang']           = $penunjang[$amsid];

          $sqli = $base->db->getInsertSql($rsi,$rec);
          $ok = $base->dbQuery($sqli);

          $cost_dr =  $rec['operator'] + $rec['anastesi'] + $rec['anak'] + $rec['umum'] + $rec['dpjp'] + $rec['raber'] + $rec['penunjang'];

          // UPDATE ap_medical_service
          $sqli = "UPDATE ap_medical_service 
                    SET amount=".$cost_dr." ,
                        amount_gross=".$cost_dr." ,
                        is_final='t',
                        modify_id=".$this->S['userdata']->pid." ,
                        modify_time='now()' 
                    WHERE amsid=".$amsid." "; 
          $ok = $base->dbQuery($sqli);

        }
      }

      /*********************** DEBUG ***********************/
      if($base->db->debug)
      {
        $base->db->rollBackTrans();
        die("DEBUG...");
      }
      /*********************** DEBUG ***********************/
      
      if(!$ok) {
          $base->db->rollBackTrans();
          $msg = 'Process failed';
      } else {
          $base->db->commitTrans();
          $msg = 'Process successful';
      } 
          
      echo "<script type='text/javascript'>
              alert('".$msg." !');
              window.location.replace('?mod=doctor_ap&cmd=list_doctor_jaspel&".MYSID."');
            </script>   
      ";
    }
    /*}}}*/

    function sub_input_payment_act ($base)/*{{{*/
  {
//if($_SESSION['userdata']->pid=='1') $base->db->debug = true;
#$base->db->debug = true;
	//print_r($this->P); die();
  	loadclass('dateparse');
	$dp = new dateparse;
	$cbiid = $this->get_var('cbiid',0);
    $payket = $this->get_var('payket');
	$paycode = $this->get_var('paycode');
	$paydate = dateparse::iddate2isodate($this->get_var('paydate'));
	$paytype = $this->get_var('paytype');
	$doc_id  = $this->get_var('doc_id');
	$doctor_name = $base->dbGetOne("SELECT nama FROM list_dokter WHERE pid=".intval($doc_id));
	$cbidate = dateparse::iddate2isodate($this->get_var('cbidate'));
    $cbinote = $this->get_var('cbinote');
	$bank_id = $this->get_var('bank_id',0);
	$pph = $this->get_var('pph',0);
    $pot = $this->get_var('pot',0);
    $tot_hutang = $this->get_var('tot_hutang');
	$kasir_dokter = $this->get_var('kasir_dokter');
    $coaid_hutang_dr = $this->get_var('coa_hutang_dr');
    $pot_cc = $this->get_var('pot_cc',0);
	$keskar = $this->get_var('keskar',0);
	$gross_addless = $this->get_var('gross_addless',0);
  $guarantee_income = $this->get_var('gi',0);
  $guarantee_fee = $this->get_var('guarantee_fee',0);
  $nominal_ap = $this->get_var('totpayap_all',0);
  $norek = $this->get_var('norek');
	$bulan_pajak = $this->get_var('bulan_pajak','','int');
  $tahun_pajak = $this->get_var('tahun_pajak','','int');
	if($tahun_pajak < 2024) $bulan_pajak =  'null';
  $settle_ambil_cash = $this->get_var('settle_ambil_cash');
  $list_pdid = $this->get_var('list_pdid');
  $list_pdid = trim($list_pdid,',');
  $list_settle = $this->get_var('list_settle');
  $prev_payment = $this->get_var('prev_payment',0);
  $cbiid_prev = $this->get_var('cbiid_prev','null');
  $pot_gi = $this->get_var('pot_gi',0);
  $list_bprid = $this->get_var('list_bprid');
  $list_bprid = trim($list_bprid,',');
  $list_settle_diskon_dokter = $this->get_var('list_settle_diskon_dokter');
  $nom_pay = $this->get_var('nom_pay',array());
	//lock and check
    $base->kcfg['soft_error'] = true;
    $base->db->beginTrans();
	//print_r($this->P); die();
	$sqli = array();
	if($cbiid==0)// INSERT
	{
		// cek double input, (mencegah double input saat back pada browser)
/*    $checkDouble = $base->dbGetOne("SELECT cbiid FROM cashbank_inout WHERE cbitype=4 and paycode = '".$paycode."' ");
    if($checkDouble != '')
    {
      $base->db->rollbackTrans();
      die("<script>
            alert('Proses Cancelled. Sudah ada pembayaran sebelumnya dengan nomor yang sama (Nomor: ".$paycode.").');
            history.go(-1);
            </script>");      
    }
	*/
		//LOCK
		$sql = "SELECT form_id FROM cashbank_inout a WHERE a.cbitype=4 and (to_char(a.cbidate,'YY')=to_char(CURRENT_DATE,'YY')) FOR UPDATE";
		$base->dbquery($sql);
		// GET form id
		$form_id = $base->dbGetOne("SELECT coalesce(count(a.form_id),0)+1
			from cashbank_inout a
			where a.cbitype=4 and (to_char(a.cbidate,'YY')=to_char(CURRENT_DATE,'YY'))");

		// INPUT HEADER
		$sqli[] = "INSERT INTO cashbank_inout
			(ref_id,form_id,payket,paycode,paydate,paytype,cbitype,cbistatus,cbinote,cbidate,is_valid,modify_id,create_id,bank_id,pph,pph_curr,pot,gross_addless, no_rek, bulan_pajak, tahun_pajak, guarantee_income, dasar_gi, nominal_ap, prev_payment, cbiid_prev, pot_gi,list_bprid)
			VALUES ({$doc_id},$form_id,'".$payket."','".$paycode."','".$paydate."',$paytype,4,2,'Pembayaran A/P Dokter: {$doctor_name} ".$cbinote."','".$cbidate."','t',".
			$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",{$bank_id},$pph,$pph,$pot,$gross_addless,'".$norek."',$bulan_pajak,$tahun_pajak,".$guarantee_income.",".$guarantee_fee.",".$nominal_ap.",".$prev_payment.",".$cbiid_prev.",".$pot_gi.",'".$list_bprid."')";
	}

	$pay  = array();
	$pay2 = array();
    $pay  = $this->get_var('pay');
  $pay2 = $this->get_var('pay2');
	$pot_60 = $this->get_var('pot_60');

	#var_dump ($pay2);
	if ($pay!=''){
	foreach($pay as $k=>$v)
    {
		#$debet = $pay[$k];
    #$debet = intval($v);
		$debet = floatval($v);

		//------ kalo pembayaran nol lewat saja ato buat pembayaran nanti ------
		if($debet==0)
			continue;
		//----------------------------------------------------------------------

	if ($cbiid == 0) //INSERT : Hutang Usaha
        {
		 //----------LOCK/CHECK: sudah pernah dipay belum-----------------------
		$sql = "SELECT * FROM ap_medical_service WHERE amsid=$k FOR UPDATE";
		$rscek = $base->dbquery($sql);
		if ($rscek->fields['amount_paid'] > 0) //sudah pernah dibayar
		{
			$base->db->rollbackTrans();
			//die("Proses Cancelled. A/P #$k sudah ada pembayaran sebelumnya.<br>". $base->kcfg['backh']);
			die("<script>
            alert('Proses Cancelled. A/P #$k sudah ada pembayaran sebelumnya.');
            history.go(-1);
            </script>");
		}
		// INSERT ke cashbank_inout
			$sqli[] = "INSERT INTO cashbank_inoutdetail
					  		(debet,credit,ref_id,modify_id,create_id,cbiid,cbdnote,debet_curr,credit_curr, pot_60)
					  VALUES ({$debet},0,$k,".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.
					  		",CURRVAL('cashbank_inout_cbiid_seq'),'Pembayaran A/P Dokter: {$doctor_name} INV# {$k}',{$v},0, $pot_60[$k])";

			//UPDATE ap_medical_service
			#$sqli[] = "UPDATE ap_medical_service SET status=1 WHERE amsid=".$k." AND pid=".$doc_id;
			$sqli[] = "	UPDATE ap_medical_service SET amount_paid=(amount_paid+{$debet}), norek_dok='{$norek}' WHERE amsid=$k";
		}
		else // UPDATE
		{
			$sqli[] = "UPDATE cashbank_inoutdetail
					  		SET debet={$debet}
								,modify_id=".$_SESSION['userdata']->pid."
								,modify_time='NOW()'
								,debet_curr={$debet}
						WHERE cbiid=".$cbiid." AND ref_id=".$k."
					  ";
		}
		$total_debet += $debet;
	}
	}
  /*
	//Payment Laboratory dan radiologi dan medical equipment
	$vromid_arr = $this->get_var('vromid');
	if($vromid_arr!='')
	{
		foreach($vromid_arr as $romid)
		{
			if($romid != -1)
			{
				$create_id = $_SESSION['userdata']->pid;
				$debit_rd = $this->get_var('rad_db_'.$romid);
				$credit_rd = $this->get_var('rad_cr_'.$romid);
				$ket_rd = $this->get_var('rad_ket_'.$romid);
				$coaid_rd = $this->get_var('coaid_rad_'.$romid);
				$sqli[] = "INSERT INTO payment_doc_lab_rad (romid,create_id,create_time,is_payment,cbiid,status,debit,credit,keterangan,coaid) VALUES (".$romid.",".$create_id.",now(),'f',CURRVAL('cashbank_inout_cbiid_seq'),'R',".$debit_rd.",".$credit_rd.",'".$ket_rd."',".$coaid_rd.")";
				//ap_type merupakan Radiologi dan berpengaruh ke trigger
				$sqli[] = "	INSERT INTO cashbank_inoutdetail
					  		(debet,credit,ref_id,modify_id,create_id,cbiid,cbdnote,debet_curr,credit_curr,coaid,cbid_type,ap_type)
					  	VALUES (".$debit_rd.",".$credit_rd.",".$romid.",".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid."
							,CURRVAL('cashbank_inout_cbiid_seq'),'".$ket_rd."',".$debit_rd.",".$credit_rd.",".$coaid_rd.",2,'Radiologi')";

				$total_debet += $debit_rd;
				$total_debet -= $credit_rd;
			}
		}
	}

	$vlocid_arr = $this->get_var('vlocid');
	if($vlocid_arr !='')
	{
		foreach($vlocid_arr as $locid)
		{
			if($locid != -1)
			{
				$create_id = $_SESSION['userdata']->pid;
				$debit_lb = $this->get_var('lab_db_'.$locid);
				$credit_lb = $this->get_var('lab_cr_'.$locid);
				$ket_lb = $this->get_var('lab_ket_'.$locid);
				$coaid_lb = $this->get_var('coaid_lab_'.$locid);
				$sqli[] = "INSERT INTO payment_doc_lab_rad (locid,create_id,create_time,is_payment,cbiid,status,debit,credit,keterangan,coaid) VALUES (".$locid.",".$create_id.",now(),'f',CURRVAL('cashbank_inout_cbiid_seq'),'L',".$debit_lb.",".$credit_lb.",'".$ket_lb."',".$coaid_lb.")";
				//ap_type merupakan Laboratory dan berpengaruh ke trigger
				$sqli[] = "	INSERT INTO cashbank_inoutdetail
					  		(debet,credit,ref_id,modify_id,create_id,cbiid,cbdnote,debet_curr,credit_curr,coaid,cbid_type,ap_type)
					  	VALUES (".$debit_lb.",".$credit_lb.",".$locid.",".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid."
							,CURRVAL('cashbank_inout_cbiid_seq'),'".$ket_lb."',".$debit_lb.",".$credit_lb.",".$coaid_lb.",2,'Laboratory')";

				$total_debet += $debit_lb;
				$total_debet -= $credit_lb;
			}
		}
	}

	$vpaid_arr = $this->get_var('vpaid');
	if($vpaid_arr != '')
	{
		foreach($vpaid_arr as $paid)
		{
			if($paid != -1)
			{
				$create_id = $_SESSION['userdata']->pid;
				$debit_med = $this->get_var('med_db_'.$paid);
				$credit_med = $this->get_var('med_cr_'.$paid);
				$ket_med = $this->get_var('med_ket_'.$paid);
				$coaid_med = $this->get_var('coaid_med_'.$paid);

				if($debit_med != 0)
				{
					$status = 'DM';
				}
				else
				{
					$status = 'CM';
				}

				$sqli[] = "INSERT INTO payment_equipment_ap (paid,create_id,create_time,is_payment,cbiid,status,debit,credit,keterangan,coaid) VALUES (".$paid.",".$create_id.",now(),'f',CURRVAL('cashbank_inout_cbiid_seq'),'".$status."',".$debit_med.",".$credit_med.",'".$ket_med."',".$coaid_med.")";
				//ap_type merupakan pemakaian alat dan berpengaruh ke trigger
				$sqli[] = "	INSERT INTO cashbank_inoutdetail
					  		(debet,credit,ref_id,modify_id,create_id,cbiid,cbdnote,debet_curr,credit_curr,coaid,cbid_type,ap_type)
					  	VALUES (".$debit_med.",".$credit_med.",".$paid.",".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid."
							,CURRVAL('cashbank_inout_cbiid_seq'),'".$ket_med."',".$debit_med.",".$credit_med.",".$coaid_med.",2,'Pemakaian Alat')";

				$total_debet += $debit_med;
				$total_debet -= $credit_med;
			}
		}
	}
	//End Payment Laboratory dan radiologi dan medical equipment
	*/
	// INSERT BUAT add/less AP
	$paydb_ap = $paycr = $adles_ket = $adles = array();
	$paydb_ap = $this->get_var('paydb_ap', array());
	$paycr_ap = $this->get_var('paycr_ap', array());
	$adles_ket_ap = $this->get_var('adles_ket_ap', array());
	$coaid_al_ap = $this->get_var('coaid_al_ap', array());
	foreach($paydb_ap as $k => $v)
	{
		if($cbiid==0)
		{
			if($v > 0 || $paycr_ap[$k] > 0)
			{
				$sqli[] = "	INSERT INTO cashbank_inoutdetail
					  		(debet,credit,ref_id,modify_id,create_id,cbiid,cbdnote,debet_curr,credit_curr,coaid,cbid_type)
					  	VALUES ({$v},".$paycr_ap[$k].",".($k).",".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid."
							,CURRVAL('cashbank_inout_cbiid_seq'),'".$adles_ket_ap[$k]."',{$v},".$paycr_ap[$k].",".$coaid_al_ap[$k].",2)";
			}
		}
		else
		{
			$ada_al = $base->dbGetOne("SELECT 'ada' FROM cashbank_inoutdetail WHERE cbiid=".$cbiid." AND ref_id=".($k)." AND cbid_type=2");
			if($ada_al=='') // Kalo belom ada add/less, INSERT ajah
				$sqli[] = "	INSERT INTO cashbank_inoutdetail
					  		(debet,credit,ref_id,modify_id,create_id,cbiid,cbdnote,debet_curr,credit_curr,coaid,cbid_type)
					  	VALUES ({$v},".$paycr_ap[$k].",".($k).",".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid."
							,".$cbiid.",'".$adles_ket_ap[$k]."',{$v},".$paycr_ap[$k].",".$coaid_al_ap[$k].",2)";

			else // kalo udah ada add/less, UPDATE dong..
				$sqli[] = "UPDATE cashbank_inoutdetail
								SET debet={$v},credit=".$paycr_ap[$k].",cbdnote='".$adles_ket_ap[$k]."'
									,modify_id=".$_SESSION['userdata']->pid.",modify_time='NOW()'
									,debet_curr={$v},credit_curr=".$paycr_ap[$k].",coaid=".$coaid_al_ap[$k].",cbid_type=2
							WHERE cbiid=".$cbiid." AND ref_id=".($k)." AND cbid_type=2
						  ";
		}
		$total_debet += $v;
		$total_debet -= $paycr_ap[$k];
	}

  // INSERT BUAT add/less
	$paydb = $paycr = $adles_ket = $adles = array();
	$paydb = $this->get_var('paydb');
	$paycr = $this->get_var('paycr');
	$adles_ket = $this->get_var('adles_ket');
	$coaid_al = $this->get_var('coaid_al');
	foreach($paydb as $k => $v)
	{
		if($cbiid==0)
		{
			if($v > 0 || $paycr[$k] > 0)
			{
				$sqli[] = "	INSERT INTO cashbank_inoutdetail
					  		(debet,credit,ref_id,modify_id,create_id,cbiid,cbdnote,debet_curr,credit_curr,coaid,cbid_type)
					  	VALUES ({$v},".$paycr[$k].",$k,".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid."
							,CURRVAL('cashbank_inout_cbiid_seq'),'".$adles_ket[$k]."',{$v},".$paycr[$k].",".$coaid_al[$k].",1)";
			}
		}
		else
		{
			$ada_al = $base->dbGetOne("SELECT 'ada' FROM cashbank_inoutdetail WHERE cbiid=".$cbiid." AND ref_id=".$k." AND cbid_type=1");
			if($ada_al=='') // Kalo belom ada add/less, INSERT ajah
				$sqli[] = "	INSERT INTO cashbank_inoutdetail
					  		(debet,credit,ref_id,modify_id,create_id,cbiid,cbdnote,debet_curr,credit_curr,coaid,cbid_type)
					  	VALUES ({$v},".$paycr[$k].",$k,".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid."
							,".$cbiid.",'".$adles_ket[$k]."',{$v},".$paycr[$k].",".$coaid_al[$k].",1)";

			else // kalo udah ada add/less, UPDATE dong..
				$sqli[] = "UPDATE cashbank_inoutdetail
								SET debet={$v},credit=".$paycr[$k].",cbdnote='".$adles_ket[$k]."'
									,modify_id=".$_SESSION['userdata']->pid.",modify_time='NOW()'
									,debet_curr={$v},credit_curr=".$paycr[$k].",coaid=".$coaid_al[$k]."
							WHERE cbiid=".$cbiid." AND ref_id=".$k." AND cbid_type=1
						  ";
		}
		$total_debet += $v;
		$total_debet -= $paycr[$k];
	}

  //hutang dokter untuk pasien dijamin dokter
  if($tot_hutang > 0)
  {
    $sqcek = $base->dbGetOne("SELECT 1 FROM cashbank_inoutdetail WHERE cbiid=".$cbiid." AND ref_id=".$doc_id." AND cbid_type=4");
    if($sqcek == '')
    {
      $sqli[] = "INSERT INTO cashbank_inoutdetail
    					  		(debet,credit,ref_id,modify_id,create_id,cbiid,cbdnote,debet_curr,credit_curr,coaid,cbid_type)
             VALUES(0,".$tot_hutang.",".$doc_id.",".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",CURRVAL('cashbank_inout_cbiid_seq')
             ,'Pembayaran Hutang Pasien Dijamin Dokter: ".$doc_id." ".$doctor_name."',0,".$tot_hutang.", ".$coaid_hutang_dr.", 4)";
    }
    else
    {
      $sqli[] = "UPDATE cashbank_inoutdetail
              SET debet=0,credit=".$tot_hutang.",ref_id=".$doc_id.",modify_id=".$_SESSION['userdata']->pid."
              ,cbiid=".$cbiid.",cbdnote='Pembayaran Hutang Pasien Dijamin Dokter: ".$doc_id." ".$doctor_name."'
              ,debet_curr=0,credit_curr=".$tot_hutang.",coaid=".$coaid_hutang_dr."
              WHERE cbiid=".$cbiid." AND coaid=".$coaid_hutang_dr." AND cbid_type=4";
    }
    $total_debet -= $tot_hutang;

    $nilai_belum = array();
    if(count($nom_pay)>0){
       foreach ($nom_pay as $key => $value) {

         $nilai_belum[$key] = $base->dbGetone("SELECT nominal FROM piutang_dokter_list WHERE pid = '".$doc_id."' AND bpayid = '".$key."'");
         $nilai_belum[$key] = ($nilai_belum[$key] == '') ? 0 : $nilai_belum[$key];


         //$sqli[] = "UPDATE bill_patient_payment SET settled_amount = coalesce(settled_amount,0)+".($value)." WHERE bpayid IN (".$key.")";
         $sqli[] = "INSERT INTO piutang_dokter_list (pid,cbiid,bpayid,nominal,create_id,create_time) VALUES (".$doc_id.",CURRVAL('cashbank_inout_cbiid_seq'),".$key.",".$value.",".$this->S['userdata']->pid.",'now()')";
       }
    }
  }

  //jika ada settlement untuk pengambilan tunai dokter
  if($settle_ambil_cash > 0)
  {
    $sqcek = $base->dbGetOne("SELECT 1 FROM cashbank_inoutdetail WHERE cbiid=".$cbiid." AND ref_id=".$doc_id." AND cbid_type=10");
    if($sqcek == '')
    {
      $coaid_piutang_dokter = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account='MYCOA_PIUTANG_DOKTER'");
      if($coaid_piutang_dokter ==''){
            die("<script>
                    alert('COA Piutang dokter belum disetting !');
                </script>");
       }else{
             $coaid_piutang_dokter = 5637;
       }

      $sqli[] = "INSERT INTO cashbank_inoutdetail
                    (debet,credit,ref_id,modify_id,create_id,cbiid,cbdnote,debet_curr,credit_curr,coaid,cbid_type, data_lab, list_pdid)
             VALUES(0,".$settle_ambil_cash.",".$doc_id.",".$this->S['userdata']->pid.",".$this->S['userdata']->pid.",CURRVAL('cashbank_inout_cbiid_seq')
             ,'Settlement Pengambilan tunai dokter: ".$doc_id." ".$doctor_name."',0,".$settle_ambil_cash.", ".$coaid_piutang_dokter.", 10, '$list_settle','$list_pdid')";

    $list_settle2 = str_replace('\"','"',$list_settle);
      $list_settle2 = json_decode($list_settle2);
      foreach ($list_settle2 as $key => $value) {
        if ($value != '' )
      $sqli[] = "UPDATE piutang_dokter SET cbiid=CURRVAL('cashbank_inout_cbiid_seq'), nominal_settle = nominal_settle + ".$value->nominal." WHERE pdid=".$value->pdid;
      }

    }
    else
    {
      $sqli[] = "UPDATE cashbank_inoutdetail
              SET debet=0,credit=".$settle_ambil_cash.",ref_id=".$doc_id.",modify_id=".$this->S['userdata']->pid."
              ,cbiid=".$cbiid.",cbdnote='Settlement Pengambilan tunai dokter: ".$doc_id." ".$doctor_name."'
              ,debet_curr=0,credit_curr=".$settle_ambil_cash.",coaid=".$coaid_piutang_dokter."
              WHERE cbiid=".$cbiid." AND coaid=".$coaid_piutang_dokter." AND cbid_type=10";
      $sqli[] = "UPDATE piutang_dokter SET cbiid=$cbiid WHERE pdid IN($list_pdid)";
    }

    $total_debet -= $settle_ambil_cash;
  }

  if($pot_cc > 0)
  {
    $coaid_pot_cc = $base->dbGetOne("SELECT b.coaid FROM global_setup a, gl_coa b WHERE b.coacode=a.setup_value AND setup_name='potongan_cc'");
    if($this->get_var('cbiid',0) == 0)
    {
      $sqli[] = "INSERT INTO cashbank_inoutdetail
    					  		(debet,credit,ref_id,modify_id,create_id,cbiid,cbdnote,debet_curr,credit_curr,coaid,cbid_type)
             VALUES(0,".$pot_cc.",".$doc_id.",".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",CURRVAL('cashbank_inout_cbiid_seq')
             ,'Potongan Kartu Kredit Dokter: ".$doc_id." ".$doctor_name."',0,".$pot_cc.", ".$coaid_pot_cc.",3)";
    }
    else
    {
      $sqli[] = "UPDATE cashbank_inoutdetail
              SET debet=0,credit=".$pot_cc.",modify_id=".$_SESSION['userdata']->pid."
              ,cbiid=".$cbiid.",cbdnote='Potongan Kartu Kredit'
              ,debet_curr=0,credit_curr=".$pot_cc.",coaid=".$coaid_pot_cc."
              WHERE cbiid=".$cbiid." AND coaid=".$coaid_pot_cc." AND cbid_type=3";
    }

    $total_debet -= $pot_cc;
  }
  $keskar = 0;
  if($keskar > 0)
  {
    //$coaid_keskar = $base->dbGetOne("SELECT b.coaid FROM global_setup a, gl_coa b WHERE b.coacode=a.setup_value AND setup_name='potongan_keskar'");
    $coaid_keskar = $base->dbGetOne("SELECT b.coaid FROM global_setup a, gl_coa b WHERE b.coacode=a.setup_value AND setup_name='potongan_rs'");
    if($this->get_var('cbiid',0) == 0)
    {
      $sqli[] = "INSERT INTO cashbank_inoutdetail
    					  		(debet,credit,ref_id,modify_id,create_id,cbiid,cbdnote,debet_curr,credit_curr,coaid,cbid_type)
             VALUES(0,".$keskar.",".$doc_id.",".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",CURRVAL('cashbank_inout_cbiid_seq')
             ,'Potongan Pendapatan Dokter: ".$doc_id." ".$doctor_name."',0,".$keskar.", ".$coaid_keskar.",5)";
    }
    else
    {
      $sqli[] = "UPDATE cashbank_inoutdetail
              SET debet=0,credit=".$keskar.",modify_id=".$_SESSION['userdata']->pid."
              ,cbiid=".$cbiid.",cbdnote='Potongan Keskar'
              ,debet_curr=0,credit_curr=".$keskar.",coaid=".$coaid_keskar."
              WHERE cbiid=".$cbiid." AND coaid=".$coaid_keskar." AND cbid_type=5";
    }

    $total_debet -= $keskar;
  }

  if($guarantee_income > 0)
  {
    $coaid_gi = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account='MY_GUARANTEE_INCOME'");
    if($this->get_var('cbiid',0) == 0)
    {
      $sqli[] = "INSERT INTO cashbank_inoutdetail
                    (debet,credit,ref_id,modify_id,create_id,cbiid,cbdnote,debet_curr,credit_curr,coaid,cbid_type)
             VALUES(".$guarantee_income.", 0,".$doc_id.",".$this->S['userdata']->pid.",".$this->S['userdata']->pid.",CURRVAL('cashbank_inout_cbiid_seq')
             ,'Guarantee Income Dokter: ".$doc_id." ".$doctor_name."',".$guarantee_income.", 0,".$coaid_gi.",6)";
    }
    else
    {
      $sqli[] = "UPDATE cashbank_inoutdetail
              SET credit=0,debet=".$guarantee_income.",modify_id=".$this->S['userdata']->pid."
              ,cbiid=".$cbiid.",cbdnote='Guarantee Income'
              ,credit_curr=0,debet_curr=".$guarantee_income.",coaid=".$coaid_gi."
              WHERE cbiid=".$cbiid." AND coaid=".$coaid_gi." AND cbid_type=6";
    }

    $total_debet += $guarantee_income;
  }

  /*if($prev_payment > 0)
  {

    $total_debet -= $prev_payment;
  }*/

  if($pot_gi > 0)
  {

    $total_debet -= $pot_gi;
  }

  $totranap = $this->get_var('totranap');
  if($totranap > 0)
  {

    //$coaid_keskar = $base->dbGetOne("SELECT b.coaid FROM global_setup a, gl_coa b WHERE b.coacode=a.setup_value AND setup_name='potongan_keskar'");
    $coaid_potongan = $base->dbGetOne("SELECT b.coaid FROM global_setup a, gl_coa b WHERE b.coacode=a.setup_value AND setup_name='potongan_rs'");
    if($this->get_var('cbiid',0) == 0)
    {
      $sqli[] = "INSERT INTO cashbank_inoutdetail
                    (debet,credit,ref_id,modify_id,create_id,cbiid,cbdnote,debet_curr,credit_curr,coaid,cbid_type)
             VALUES(0,".$totranap.",".$doc_id.",".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",CURRVAL('cashbank_inout_cbiid_seq')
             ,'Potongan Pendapatan Dokter: ".$doc_id." ".$doctor_name."',0,".$totranap.", ".$coaid_potongan.",22)";
    }
    else
    {
      $sqli[] = "UPDATE cashbank_inoutdetail
              SET debet=0,credit=".$totranap.",modify_id=".$_SESSION['userdata']->pid."
              ,cbiid=".$cbiid.",cbdnote='Potongan Keskar'
              ,debet_curr=0,credit_curr=".$totranap.",coaid=".$coaid_potongan."
              WHERE cbiid=".$cbiid." AND coaid=".$coaid_potongan." AND cbid_type=22";
    }

    $total_debet -= $totranap;
  }

  $totrajal = $this->get_var('totrajal');
  if($totrajal > 0)
  {

    //$coaid_keskar = $base->dbGetOne("SELECT b.coaid FROM global_setup a, gl_coa b WHERE b.coacode=a.setup_value AND setup_name='potongan_keskar'");
    $coaid_potongan = $base->dbGetOne("SELECT b.coaid FROM global_setup a, gl_coa b WHERE b.coacode=a.setup_value AND setup_name='potongan_rs'");
    if($this->get_var('cbiid',0) == 0)
    {
      $sqli[] = "INSERT INTO cashbank_inoutdetail
                    (debet,credit,ref_id,modify_id,create_id,cbiid,cbdnote,debet_curr,credit_curr,coaid,cbid_type)
             VALUES(0,".$totrajal.",".$doc_id.",".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",CURRVAL('cashbank_inout_cbiid_seq')
             ,'Potongan Pendapatan Dokter: ".$doc_id." ".$doctor_name."',0,".$totrajal.", ".$coaid_potongan.",21)";
    }
    else
    {
      $sqli[] = "UPDATE cashbank_inoutdetail
              SET debet=0,credit=".$totrajal.",modify_id=".$_SESSION['userdata']->pid."
              ,cbiid=".$cbiid.",cbdnote='Potongan Keskar'
              ,debet_curr=0,credit_curr=".$totrajal.",coaid=".$coaid_potongan."
              WHERE cbiid=".$cbiid." AND coaid=".$coaid_potongan." AND cbid_type=22";
    }

    $total_debet -= $totrajal;
  }

  $dokter_tetap_disc = $this->get_var('dokter_tetap_disc', 0);
  if ($dokter_tetap_disc > 0) {
    $coaid_dokter_tetap = $base->dbGetOne("SELECT b.coaid FROM configs_rs a, gl_coa b WHERE b.coacode = a.data AND a.confname = 'potongan_dokter_tetap'");

    if ($this->get_var('cbiid', 0) == 0) {
      $sqli[] = "INSERT INTO cashbank_inoutdetail (debet, credit, ref_id, modify_id, create_id, cbiid, cbdnote, debet_curr, credit_curr, coaid, cbid_type)
                VALUES(0, ".$dokter_tetap_disc.", ".$doc_id.", ".$_SESSION['userdata']->pid.", ".$_SESSION['userdata']->pid.", CURRVAL('cashbank_inout_cbiid_seq'),
                  'Potongan Pendapatan Dokter: ".$doc_id." ".$doctor_name."', 0, ".$dokter_tetap_disc.", ".$coaid_dokter_tetap.", 23)";
    } else {
      $sqli[] = "UPDATE cashbank_inoutdetail
                SET debet     = 0,
                  credit      = ".$dokter_tetap_disc.",
                  modify_id   = ".$_SESSION['userdata']->pid.",
                  cbiid       = ".$cbiid.",
                  cbdnote     = 'Potongan Pendapatan Dokter: ".$doc_id." ".$doctor_name."',
                  debet_curr  = 0,
                  credit_curr = ".$dokter_tetap_disc.",
                  coaid       = ".$coaid_dokter_tetap."
                WHERE cbiid = ".$cbiid." AND coaid = ".$coaid_dokter_tetap." AND cbid_type = 23";
    }

    $total_debet -= $dokter_tetap_disc;
  }

  if($kasir_dokter > 0)
  {
	if($cbiid==0)
	{
		//if($cbiid == 0) $cbiid = "CURRVAL('cashbank_inout_cbiid_seq')";
		$sqli[] = "INSERT INTO cashbank_inoutdetail
    					  		(debet,credit,ref_id,modify_id,create_id,cbiid,cbdnote,debet_curr,credit_curr,coaid,cbid_type)
             VALUES(0,".$kasir_dokter.",".$doc_id.",".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",CURRVAL('cashbank_inout_cbiid_seq')
             ,'Potongan Jasa dokter yang sudah diambil: ".$doctor_name."',0,".$cbiid.", ". 4860 .",3)";

		$sqli[] ="UPDATE gl_trans SET cbiid=CURRVAL('cashbank_inout_cbiid_seq') WHERE reff_id={$doc_id} AND gttid=66";
	}
	else
	{
		$sqli[] = "UPDATE cashbank_inoutdetail
              SET debet=0,credit=".$kasir_dokter.",modify_id=".$_SESSION['userdata']->pid."
              ,debet_curr=0,credit_curr=".$kasir_dokter."
              WHERE cbiid=".$cbiid." AND coaid=". 4860 ." AND cbid_type=3";
	}

	$total_debet -= $kasir_dokter;
  }

	// UPDATE pay_amount cashbank_inout
	if($cbiid==0)
	{
		$sqli[] = "	UPDATE 	cashbank_inout SET pay_amount={$total_debet},pay_amount_curr={$total_debet}
					WHERE 	cbiid=CURRVAL('cashbank_inout_cbiid_seq')";
	}
	else
	{
		$sqli[] = "	UPDATE 	cashbank_inout SET pay_amount={$total_debet},pay_amount_curr={$total_debet},pph={$pph},pph_curr={$pph}
					WHERE 	cbiid=".$cbiid."";
	}

	//JOURNAL CREDIT
/*	if($total_debet!=0)
    {
		$desc = "Pembayaran A/P Dokter: {$doctor_name} ".' via TRANSFER# '.$paycode .' TGL: '.$dp->isodate2date($paydate).' KET: '.$payket;
		$sqli[] = "INSERT INTO cashbank_inoutdetail
				(debet_curr,credit_curr,modify_id,create_id,cbiid,cbdnote,debet,credit)
		VALUES (0,{$total_debet},".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.
				",CURRVAL('cashbank_inout_cbiid_seq'),'$desc',0,".$total_debet.")";
	}
*/
	//print_r($sqli); die();
	//$base->kcfg['soft_error'] = true;
	//$base->db->beginTrans();

	foreach($sqli as $k => $v)
	{
		$ok = $base->dbQuery($v);
		if(!$ok)
		{
			$base->db->rollBackTrans();
			break;
		}
	}

	/*********************** DEBUG ***********************/
	if($base->db->debug)
	{
		$base->db->rollBackTrans();
		die('END OF DEBUG');
	}
	/*********************** DEBUG ***********************/

	if($ok)
	{
		$base->db->commitTrans();
	}

	$base->kcfg['soft_error'] = false;


	#$ret = $base->array_trans_execute($sqli);
    #$this->pesan = '<font color=red>'.$ret.'</font>';

/*	die("<script language='javascript'>window.location.replace('');</script>");*/

    $this->sub_list_doctor_payment($base);

  }/*}}}*/

  function sub_input_payment_act_10juni2020 ($base)/*{{{*/
  {
#if($_SESSION['userdata']->pid=='1') $base->db->debug = true;
#$base->db->debug = true;
	//print_r($this->P); die();
  	loadclass('dateparse');
	$dp = new dateparse;
	$cbiid = $this->get_var('cbiid',0);
    $payket = $this->get_var('payket');
	$paycode = $this->get_var('paycode');
	$paydate = dateparse::iddate2isodate($this->get_var('paydate'));
	$paytype = $this->get_var('paytype');
	$doc_id  = $this->get_var('doc_id');
	$doctor_name = $base->dbGetOne("SELECT nama FROM list_dokter WHERE pid=".intval($doc_id));
	$cbidate = dateparse::iddate2isodate($this->get_var('cbidate'));
    $cbinote = $this->get_var('cbinote');
	$bank_id = $this->get_var('bank_id',0);
	$pph = $this->get_var('pph',0);
    $pot = $this->get_var('pot',0);
    $tot_hutang = $this->get_var('tot_hutang');
	$kasir_dokter = $this->get_var('kasir_dokter');
    $coaid_hutang_dr = $this->get_var('coa_hutang_dr');
    $pot_cc = $this->get_var('pot_cc',0);
	$keskar = $this->get_var('keskar',0);
	$gross_addless = $this->get_var('gross_addless',0);
  $guarantee_income = $this->get_var('gi',0);
  $guarantee_fee = $this->get_var('guarantee_fee',0);
  $nominal_ap = $this->get_var('totpayap_all',0);
  $norek = $this->get_var('norek');
  $tahun_pajak = $this->get_var('tahun_pajak');
  $settle_ambil_cash = $this->get_var('settle_ambil_cash');
  $list_pdid = $this->get_var('list_pdid');
  $list_pdid = trim($list_pdid,',');
  $list_settle = $this->get_var('list_settle');
  $prev_payment = $this->get_var('prev_payment',0);
  $cbiid_prev = $this->get_var('cbiid_prev','null');
  $pot_gi = $this->get_var('pot_gi',0);
  $list_bprid = $this->get_var('list_bprid');
  $list_bprid = trim($list_bprid,',');
  $list_settle_diskon_dokter = $this->get_var('list_settle_diskon_dokter');
  $nom_pay = $this->get_var('nom_pay',array());
	//lock and check
    $base->kcfg['soft_error'] = true;
    $base->db->beginTrans(); 
	//print_r($this->P); die();
	$sqli = array();
	if($cbiid==0)// UPDATE
	{
		//LOCK
		$sql = "SELECT form_id FROM cashbank_inout a WHERE a.cbitype=4 and (to_char(a.cbidate,'YY')=to_char(CURRENT_DATE,'YY')) FOR UPDATE";
		$base->dbquery($sql);
		// GET form id
		$form_id = $base->dbGetOne("SELECT coalesce(count(a.form_id),0)+1
			from cashbank_inout a
			where a.cbitype=4 and (to_char(a.cbidate,'YY')=to_char(CURRENT_DATE,'YY'))");
			  
		// INPUT HEADER
		$sqli[] = "INSERT INTO cashbank_inout 
			(ref_id,form_id,payket,paycode,paydate,paytype,cbitype,cbistatus,cbinote,cbidate,is_valid,modify_id,create_id,bank_id,pph,pph_curr,pot,gross_addless, no_rek, tahun_pajak, guarantee_income, dasar_gi, nominal_ap, prev_payment, cbiid_prev, pot_gi,list_bprid) 
			VALUES ({$doc_id},$form_id,'".$payket."','".$paycode."','".$paydate."',$paytype,4,2,'Pembayaran A/P Dokter: {$doctor_name} ".$cbinote."','".$cbidate."','t',".
			$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",{$bank_id},$pph,$pph,$pot,$gross_addless,'".$norek."',$tahun_pajak,".$guarantee_income.",".$guarantee_fee.",".$nominal_ap.",".$prev_payment.",".$cbiid_prev.",".$pot_gi.",'".$list_bprid."')"; 
	}
	
	$pay  = array();
	$pay2 = array();
    $pay  = $this->get_var('pay');
  $pay2 = $this->get_var('pay2');
	$pot_60 = $this->get_var('pot_60');
	
	#var_dump ($pay2);
	if ($pay!=''){
	foreach($pay as $k=>$v)
    {
		#$debet = $pay[$k];
    #$debet = intval($v);
		$debet = floatval($v);
		
		//------ kalo pembayaran nol lewat saja ato buat pembayaran nanti ------
		if($debet==0)
			continue;
		//----------------------------------------------------------------------	
		
	if ($cbiid == 0) //INSERT : Hutang Usaha
        {
		 //----------LOCK/CHECK: sudah pernah dipay belum----------------------- 
		$sql = "SELECT * FROM ap_medical_service WHERE amsid=$k FOR UPDATE";
		$rscek = $base->dbquery($sql);
		if ($rscek->fields['amount_paid'] > 0) //sudah pernah dibayar
		{
			$base->db->rollbackTrans();
			die("Proses Cancelled. A/P #$k sudah ada pembayaran sebelumnya.<br>". $base->kcfg['backh']);
		}			
		// INSERT ke cashbank_inout
			$sqli[] = "INSERT INTO cashbank_inoutdetail 
					  		(debet,credit,ref_id,modify_id,create_id,cbiid,cbdnote,debet_curr,credit_curr, pot_60) 
					  VALUES ({$debet},0,$k,".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.
					  		",CURRVAL('cashbank_inout_cbiid_seq'),'Pembayaran A/P Dokter: {$doctor_name} INV# {$k}',{$v},0, $pot_60[$k])";
							
			//UPDATE ap_medical_service
			#$sqli[] = "UPDATE ap_medical_service SET status=1 WHERE amsid=".$k." AND pid=".$doc_id;
			$sqli[] = "	UPDATE ap_medical_service SET amount_paid=(amount_paid+{$debet}), norek_dok='{$norek}' WHERE amsid=$k";
		}
		else // UPDATE
		{
			$sqli[] = "UPDATE cashbank_inoutdetail 
					  		SET debet={$debet}
								,modify_id=".$_SESSION['userdata']->pid."
								,modify_time='NOW()'
								,debet_curr={$debet}
						WHERE cbiid=".$cbiid." AND ref_id=".$k."
					  ";
		}
		$total_debet += $debet;
	}
	}
  /*
	//Payment Laboratory dan radiologi dan medical equipment
	$vromid_arr = $this->get_var('vromid');
	if($vromid_arr!='')
	{
		foreach($vromid_arr as $romid)
		{
			if($romid != -1)
			{
				$create_id = $_SESSION['userdata']->pid;
				$debit_rd = $this->get_var('rad_db_'.$romid);
				$credit_rd = $this->get_var('rad_cr_'.$romid);
				$ket_rd = $this->get_var('rad_ket_'.$romid);
				$coaid_rd = $this->get_var('coaid_rad_'.$romid);
				$sqli[] = "INSERT INTO payment_doc_lab_rad (romid,create_id,create_time,is_payment,cbiid,status,debit,credit,keterangan,coaid) VALUES (".$romid.",".$create_id.",now(),'f',CURRVAL('cashbank_inout_cbiid_seq'),'R',".$debit_rd.",".$credit_rd.",'".$ket_rd."',".$coaid_rd.")";
				//ap_type merupakan Radiologi dan berpengaruh ke trigger
				$sqli[] = "	INSERT INTO cashbank_inoutdetail 
					  		(debet,credit,ref_id,modify_id,create_id,cbiid,cbdnote,debet_curr,credit_curr,coaid,cbid_type,ap_type) 
					  	VALUES (".$debit_rd.",".$credit_rd.",".$romid.",".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid."
							,CURRVAL('cashbank_inout_cbiid_seq'),'".$ket_rd."',".$debit_rd.",".$credit_rd.",".$coaid_rd.",2,'Radiologi')";
				
				$total_debet += $debit_rd;
				$total_debet -= $credit_rd;
			}
		}
	}
				
	$vlocid_arr = $this->get_var('vlocid');
	if($vlocid_arr !='')
	{
		foreach($vlocid_arr as $locid)
		{
			if($locid != -1)
			{
				$create_id = $_SESSION['userdata']->pid;
				$debit_lb = $this->get_var('lab_db_'.$locid);
				$credit_lb = $this->get_var('lab_cr_'.$locid);
				$ket_lb = $this->get_var('lab_ket_'.$locid);
				$coaid_lb = $this->get_var('coaid_lab_'.$locid);
				$sqli[] = "INSERT INTO payment_doc_lab_rad (locid,create_id,create_time,is_payment,cbiid,status,debit,credit,keterangan,coaid) VALUES (".$locid.",".$create_id.",now(),'f',CURRVAL('cashbank_inout_cbiid_seq'),'L',".$debit_lb.",".$credit_lb.",'".$ket_lb."',".$coaid_lb.")";
				//ap_type merupakan Laboratory dan berpengaruh ke trigger
				$sqli[] = "	INSERT INTO cashbank_inoutdetail 
					  		(debet,credit,ref_id,modify_id,create_id,cbiid,cbdnote,debet_curr,credit_curr,coaid,cbid_type,ap_type) 
					  	VALUES (".$debit_lb.",".$credit_lb.",".$locid.",".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid."
							,CURRVAL('cashbank_inout_cbiid_seq'),'".$ket_lb."',".$debit_lb.",".$credit_lb.",".$coaid_lb.",2,'Laboratory')";
				
				$total_debet += $debit_lb;
				$total_debet -= $credit_lb;
			}
		}
	}
	
	$vpaid_arr = $this->get_var('vpaid');
	if($vpaid_arr != '')
	{
		foreach($vpaid_arr as $paid)
		{
			if($paid != -1)
			{
				$create_id = $_SESSION['userdata']->pid;
				$debit_med = $this->get_var('med_db_'.$paid);
				$credit_med = $this->get_var('med_cr_'.$paid);
				$ket_med = $this->get_var('med_ket_'.$paid);
				$coaid_med = $this->get_var('coaid_med_'.$paid);
				
				if($debit_med != 0)
				{
					$status = 'DM';
				}
				else
				{
					$status = 'CM';
				}
				
				$sqli[] = "INSERT INTO payment_equipment_ap (paid,create_id,create_time,is_payment,cbiid,status,debit,credit,keterangan,coaid) VALUES (".$paid.",".$create_id.",now(),'f',CURRVAL('cashbank_inout_cbiid_seq'),'".$status."',".$debit_med.",".$credit_med.",'".$ket_med."',".$coaid_med.")";
				//ap_type merupakan pemakaian alat dan berpengaruh ke trigger
				$sqli[] = "	INSERT INTO cashbank_inoutdetail 
					  		(debet,credit,ref_id,modify_id,create_id,cbiid,cbdnote,debet_curr,credit_curr,coaid,cbid_type,ap_type) 
					  	VALUES (".$debit_med.",".$credit_med.",".$paid.",".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid."
							,CURRVAL('cashbank_inout_cbiid_seq'),'".$ket_med."',".$debit_med.",".$credit_med.",".$coaid_med.",2,'Pemakaian Alat')";
				
				$total_debet += $debit_med;
				$total_debet -= $credit_med;
			}
		}
	}
	//End Payment Laboratory dan radiologi dan medical equipment
	*/	
	// INSERT BUAT add/less AP
	$paydb_ap = $paycr = $adles_ket = $adles = array();
	$paydb_ap = $this->get_var('paydb_ap', array());
	$paycr_ap = $this->get_var('paycr_ap', array());
	$adles_ket_ap = $this->get_var('adles_ket_ap', array());
	$coaid_al_ap = $this->get_var('coaid_al_ap', array());
	foreach($paydb_ap as $k => $v)
	{
		if($cbiid==0)
		{
			if($v > 0 || $paycr_ap[$k] > 0)
			{
				$sqli[] = "	INSERT INTO cashbank_inoutdetail 
					  		(debet,credit,ref_id,modify_id,create_id,cbiid,cbdnote,debet_curr,credit_curr,coaid,cbid_type) 
					  	VALUES ({$v},".$paycr_ap[$k].",".($k).",".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid."
							,CURRVAL('cashbank_inout_cbiid_seq'),'".$adles_ket_ap[$k]."',{$v},".$paycr_ap[$k].",".$coaid_al_ap[$k].",2)";
			}
		}
		else
		{
			$ada_al = $base->dbGetOne("SELECT 'ada' FROM cashbank_inoutdetail WHERE cbiid=".$cbiid." AND ref_id=".($k)." AND cbid_type=2");
			if($ada_al=='') // Kalo belom ada add/less, INSERT ajah
				$sqli[] = "	INSERT INTO cashbank_inoutdetail 
					  		(debet,credit,ref_id,modify_id,create_id,cbiid,cbdnote,debet_curr,credit_curr,coaid,cbid_type) 
					  	VALUES ({$v},".$paycr_ap[$k].",".($k).",".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid."
							,".$cbiid.",'".$adles_ket_ap[$k]."',{$v},".$paycr_ap[$k].",".$coaid_al_ap[$k].",2)";
							
			else // kalo udah ada add/less, UPDATE dong..
				$sqli[] = "UPDATE cashbank_inoutdetail 
								SET debet={$v},credit=".$paycr_ap[$k].",cbdnote='".$adles_ket_ap[$k]."'
									,modify_id=".$_SESSION['userdata']->pid.",modify_time='NOW()'
									,debet_curr={$v},credit_curr=".$paycr_ap[$k].",coaid=".$coaid_al_ap[$k].",cbid_type=2
							WHERE cbiid=".$cbiid." AND ref_id=".($k)." AND cbid_type=2
						  ";
		}
		$total_debet += $v;
		$total_debet -= $paycr_ap[$k];
	}
  
  // INSERT BUAT add/less
	$paydb = $paycr = $adles_ket = $adles = array();
	$paydb = $this->get_var('paydb');
	$paycr = $this->get_var('paycr');
	$adles_ket = $this->get_var('adles_ket');
	$coaid_al = $this->get_var('coaid_al');
	foreach($paydb as $k => $v)
	{
		if($cbiid==0)
		{
			if($v > 0 || $paycr[$k] > 0)
			{
				$sqli[] = "	INSERT INTO cashbank_inoutdetail 
					  		(debet,credit,ref_id,modify_id,create_id,cbiid,cbdnote,debet_curr,credit_curr,coaid,cbid_type) 
					  	VALUES ({$v},".$paycr[$k].",$k,".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid."
							,CURRVAL('cashbank_inout_cbiid_seq'),'".$adles_ket[$k]."',{$v},".$paycr[$k].",".$coaid_al[$k].",1)";
			}
		}
		else
		{
			$ada_al = $base->dbGetOne("SELECT 'ada' FROM cashbank_inoutdetail WHERE cbiid=".$cbiid." AND ref_id=".$k." AND cbid_type=1");
			if($ada_al=='') // Kalo belom ada add/less, INSERT ajah
				$sqli[] = "	INSERT INTO cashbank_inoutdetail 
					  		(debet,credit,ref_id,modify_id,create_id,cbiid,cbdnote,debet_curr,credit_curr,coaid,cbid_type) 
					  	VALUES ({$v},".$paycr[$k].",$k,".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid."
							,".$cbiid.",'".$adles_ket[$k]."',{$v},".$paycr[$k].",".$coaid_al[$k].",1)";
							
			else // kalo udah ada add/less, UPDATE dong..
				$sqli[] = "UPDATE cashbank_inoutdetail 
								SET debet={$v},credit=".$paycr[$k].",cbdnote='".$adles_ket[$k]."'
									,modify_id=".$_SESSION['userdata']->pid.",modify_time='NOW()'
									,debet_curr={$v},credit_curr=".$paycr[$k].",coaid=".$coaid_al[$k]."
							WHERE cbiid=".$cbiid." AND ref_id=".$k." AND cbid_type=1
						  ";
		}
		$total_debet += $v;
		$total_debet -= $paycr[$k];
	}
  
  //hutang dokter untuk pasien dijamin dokter
  if($tot_hutang > 0)
  {
    $sqcek = $base->dbGetOne("SELECT 1 FROM cashbank_inoutdetail WHERE cbiid=".$cbiid." AND ref_id=".$doc_id." AND cbid_type=4");
    if($sqcek == '')
    {
      $sqli[] = "INSERT INTO cashbank_inoutdetail 
    					  		(debet,credit,ref_id,modify_id,create_id,cbiid,cbdnote,debet_curr,credit_curr,coaid,cbid_type)
             VALUES(0,".$tot_hutang.",".$doc_id.",".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",CURRVAL('cashbank_inout_cbiid_seq')
             ,'Pembayaran Hutang Pasien Dijamin Dokter: ".$doc_id." ".$doctor_name."',0,".$tot_hutang.", ".$coaid_hutang_dr.", 4)";    
    }
    else
    {
      $sqli[] = "UPDATE cashbank_inoutdetail
              SET debet=0,credit=".$tot_hutang.",ref_id=".$doc_id.",modify_id=".$_SESSION['userdata']->pid."
              ,cbiid=".$cbiid.",cbdnote='Pembayaran Hutang Pasien Dijamin Dokter: ".$doc_id." ".$doctor_name."'
              ,debet_curr=0,credit_curr=".$tot_hutang.",coaid=".$coaid_hutang_dr."
              WHERE cbiid=".$cbiid." AND coaid=".$coaid_hutang_dr." AND cbid_type=4";
    }
    $total_debet -= $tot_hutang;

    $nilai_belum = array();
    if(count($nom_pay)>0){
       foreach ($nom_pay as $key => $value) {

         $nilai_belum[$key] = $base->dbGetone("SELECT nominal FROM piutang_dokter_list WHERE pid = '".$doc_id."' AND bpayid = '".$key."'");
         $nilai_belum[$key] = ($nilai_belum[$key] == '') ? 0 : $nilai_belum[$key];
 

         $sqli[] = "UPDATE bill_patient_payment SET settled_amount = coalesce(settled_amount,0)+".($value)." WHERE bpayid IN (".$key.")";
         $sqli[] = "INSERT INTO piutang_dokter_list (pid,cbiid,bpayid,nominal,create_id,create_time) VALUES (".$doc_id.",CURRVAL('cashbank_inout_cbiid_seq'),".$key.",".$value.",".$this->S['userdata']->pid.",'now()')";
       }
    }
  }

  //jika ada settlement untuk pengambilan tunai dokter
  if($settle_ambil_cash > 0)
  {
    $sqcek = $base->dbGetOne("SELECT 1 FROM cashbank_inoutdetail WHERE cbiid=".$cbiid." AND ref_id=".$doc_id." AND cbid_type=10");
    if($sqcek == '')
    {
      $coaid_piutang_dokter = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account='MYCOA_PIUTANG_DOKTER'");
      if($coaid_piutang_dokter ==''){
            die("<script>
                    alert('COA Piutang dokter belum disetting !');
                </script>");
       }  

      $sqli[] = "INSERT INTO cashbank_inoutdetail 
                    (debet,credit,ref_id,modify_id,create_id,cbiid,cbdnote,debet_curr,credit_curr,coaid,cbid_type, data_lab, list_pdid)
             VALUES(0,".$settle_ambil_cash.",".$doc_id.",".$this->S['userdata']->pid.",".$this->S['userdata']->pid.",CURRVAL('cashbank_inout_cbiid_seq')
             ,'Settlement Pengambilan tunai dokter: ".$doc_id." ".$doctor_name."',0,".$settle_ambil_cash.", ".$coaid_piutang_dokter.", 10, '$list_settle','$list_pdid')";    
    
    $list_settle2 = str_replace('\"','"',$list_settle);
      $list_settle2 = json_decode($list_settle2);
      foreach ($list_settle2 as $key => $value) {
        if ($value != '' )
      $sqli[] = "UPDATE piutang_dokter SET cbiid=CURRVAL('cashbank_inout_cbiid_seq'), nominal_settle = nominal_settle + ".$value->nominal." WHERE pdid=".$value->pdid;  
      }
      
    }
    else
    {
      $sqli[] = "UPDATE cashbank_inoutdetail
              SET debet=0,credit=".$settle_ambil_cash.",ref_id=".$doc_id.",modify_id=".$this->S['userdata']->pid."
              ,cbiid=".$cbiid.",cbdnote='Settlement Pengambilan tunai dokter: ".$doc_id." ".$doctor_name."'
              ,debet_curr=0,credit_curr=".$settle_ambil_cash.",coaid=".$coaid_piutang_dokter."
              WHERE cbiid=".$cbiid." AND coaid=".$coaid_piutang_dokter." AND cbid_type=10";
      $sqli[] = "UPDATE piutang_dokter SET cbiid=$cbiid WHERE pdid IN($list_pdid)";
    }
    
    $total_debet -= $settle_ambil_cash;
  }
  
  if($pot_cc > 0)
  {
    $coaid_pot_cc = $base->dbGetOne("SELECT b.coaid FROM global_setup a, gl_coa b WHERE b.coacode=a.setup_value AND setup_name='potongan_cc'");
    if($this->get_var('cbiid',0) == 0)
    {
      $sqli[] = "INSERT INTO cashbank_inoutdetail 
    					  		(debet,credit,ref_id,modify_id,create_id,cbiid,cbdnote,debet_curr,credit_curr,coaid,cbid_type)
             VALUES(0,".$pot_cc.",".$doc_id.",".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",CURRVAL('cashbank_inout_cbiid_seq')
             ,'Potongan Kartu Kredit Dokter: ".$doc_id." ".$doctor_name."',0,".$pot_cc.", ".$coaid_pot_cc.",3)";
    }
    else
    {
      $sqli[] = "UPDATE cashbank_inoutdetail
              SET debet=0,credit=".$pot_cc.",modify_id=".$_SESSION['userdata']->pid."
              ,cbiid=".$cbiid.",cbdnote='Potongan Kartu Kredit'
              ,debet_curr=0,credit_curr=".$pot_cc.",coaid=".$coaid_pot_cc."
              WHERE cbiid=".$cbiid." AND coaid=".$coaid_pot_cc." AND cbid_type=3";
    }
    
    $total_debet -= $pot_cc;
  }
  $keskar = 0;
  if($keskar > 0)
  {
    //$coaid_keskar = $base->dbGetOne("SELECT b.coaid FROM global_setup a, gl_coa b WHERE b.coacode=a.setup_value AND setup_name='potongan_keskar'");
    $coaid_keskar = $base->dbGetOne("SELECT b.coaid FROM global_setup a, gl_coa b WHERE b.coacode=a.setup_value AND setup_name='potongan_rs'");
    if($this->get_var('cbiid',0) == 0)
    {
      $sqli[] = "INSERT INTO cashbank_inoutdetail 
    					  		(debet,credit,ref_id,modify_id,create_id,cbiid,cbdnote,debet_curr,credit_curr,coaid,cbid_type)
             VALUES(0,".$keskar.",".$doc_id.",".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",CURRVAL('cashbank_inout_cbiid_seq')
             ,'Potongan Pendapatan Dokter: ".$doc_id." ".$doctor_name."',0,".$keskar.", ".$coaid_keskar.",5)";
    }
    else
    {
      $sqli[] = "UPDATE cashbank_inoutdetail
              SET debet=0,credit=".$keskar.",modify_id=".$_SESSION['userdata']->pid."
              ,cbiid=".$cbiid.",cbdnote='Potongan Keskar'
              ,debet_curr=0,credit_curr=".$keskar.",coaid=".$coaid_keskar."
              WHERE cbiid=".$cbiid." AND coaid=".$coaid_keskar." AND cbid_type=5";
    }
    
    $total_debet -= $keskar;
  }

  if($guarantee_income > 0)
  {
    $coaid_gi = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account='MY_GUARANTEE_INCOME'");
    if($this->get_var('cbiid',0) == 0)
    {
      $sqli[] = "INSERT INTO cashbank_inoutdetail 
                    (debet,credit,ref_id,modify_id,create_id,cbiid,cbdnote,debet_curr,credit_curr,coaid,cbid_type)
             VALUES(".$guarantee_income.", 0,".$doc_id.",".$this->S['userdata']->pid.",".$this->S['userdata']->pid.",CURRVAL('cashbank_inout_cbiid_seq')
             ,'Guarantee Income Dokter: ".$doc_id." ".$doctor_name."',".$guarantee_income.", 0,".$coaid_gi.",6)";
    }
    else
    {
      $sqli[] = "UPDATE cashbank_inoutdetail
              SET credit=0,debet=".$guarantee_income.",modify_id=".$this->S['userdata']->pid."
              ,cbiid=".$cbiid.",cbdnote='Guarantee Income'
              ,credit_curr=0,debet_curr=".$guarantee_income.",coaid=".$coaid_gi."
              WHERE cbiid=".$cbiid." AND coaid=".$coaid_gi." AND cbid_type=6";
    }
    
    $total_debet += $guarantee_income;
  }

  /*if($prev_payment > 0)
  {
    
    $total_debet -= $prev_payment;
  }*/

  if($pot_gi > 0)
  {
    
    $total_debet -= $pot_gi;
  }

  $totranap = $this->get_var('totranap');
  if($totranap > 0)
  {

    //$coaid_keskar = $base->dbGetOne("SELECT b.coaid FROM global_setup a, gl_coa b WHERE b.coacode=a.setup_value AND setup_name='potongan_keskar'");
    $coaid_potongan = $base->dbGetOne("SELECT b.coaid FROM global_setup a, gl_coa b WHERE b.coacode=a.setup_value AND setup_name='potongan_rs'");
    if($this->get_var('cbiid',0) == 0)
    {
      $sqli[] = "INSERT INTO cashbank_inoutdetail 
                    (debet,credit,ref_id,modify_id,create_id,cbiid,cbdnote,debet_curr,credit_curr,coaid,cbid_type)
             VALUES(0,".$totranap.",".$doc_id.",".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",CURRVAL('cashbank_inout_cbiid_seq')
             ,'Potongan Pendapatan Dokter: ".$doc_id." ".$doctor_name."',0,".$totranap.", ".$coaid_potongan.",22)";
    }
    else
    {
      $sqli[] = "UPDATE cashbank_inoutdetail
              SET debet=0,credit=".$totranap.",modify_id=".$_SESSION['userdata']->pid."
              ,cbiid=".$cbiid.",cbdnote='Potongan Keskar'
              ,debet_curr=0,credit_curr=".$totranap.",coaid=".$coaid_potongan."
              WHERE cbiid=".$cbiid." AND coaid=".$coaid_potongan." AND cbid_type=22";
    }
    
    $total_debet -= $totranap;
  }

  $totrajal = $this->get_var('totrajal');
  if($totrajal > 0)
  {

    //$coaid_keskar = $base->dbGetOne("SELECT b.coaid FROM global_setup a, gl_coa b WHERE b.coacode=a.setup_value AND setup_name='potongan_keskar'");
    $coaid_potongan = $base->dbGetOne("SELECT b.coaid FROM global_setup a, gl_coa b WHERE b.coacode=a.setup_value AND setup_name='potongan_rs'");
    if($this->get_var('cbiid',0) == 0)
    {
      $sqli[] = "INSERT INTO cashbank_inoutdetail 
                    (debet,credit,ref_id,modify_id,create_id,cbiid,cbdnote,debet_curr,credit_curr,coaid,cbid_type)
             VALUES(0,".$totrajal.",".$doc_id.",".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",CURRVAL('cashbank_inout_cbiid_seq')
             ,'Potongan Pendapatan Dokter: ".$doc_id." ".$doctor_name."',0,".$totrajal.", ".$coaid_potongan.",21)";
    }
    else
    {
      $sqli[] = "UPDATE cashbank_inoutdetail
              SET debet=0,credit=".$totrajal.",modify_id=".$_SESSION['userdata']->pid."
              ,cbiid=".$cbiid.",cbdnote='Potongan Keskar'
              ,debet_curr=0,credit_curr=".$totrajal.",coaid=".$coaid_potongan."
              WHERE cbiid=".$cbiid." AND coaid=".$coaid_potongan." AND cbid_type=22";
    }
    
    $total_debet -= $totrajal;
  }

  $dokter_tetap_disc = $this->get_var('dokter_tetap_disc', 0);
  if ($dokter_tetap_disc > 0) {
    $coaid_dokter_tetap = $base->dbGetOne("SELECT b.coaid FROM configs_rs a, gl_coa b WHERE b.coacode = a.data AND a.confname = 'potongan_dokter_tetap'");

    if ($this->get_var('cbiid', 0) == 0) {
      $sqli[] = "INSERT INTO cashbank_inoutdetail (debet, credit, ref_id, modify_id, create_id, cbiid, cbdnote, debet_curr, credit_curr, coaid, cbid_type)
                VALUES(0, ".$dokter_tetap_disc.", ".$doc_id.", ".$_SESSION['userdata']->pid.", ".$_SESSION['userdata']->pid.", CURRVAL('cashbank_inout_cbiid_seq'),
                  'Potongan Pendapatan Dokter: ".$doc_id." ".$doctor_name."', 0, ".$dokter_tetap_disc.", ".$coaid_dokter_tetap.", 23)";
    } else {
      $sqli[] = "UPDATE cashbank_inoutdetail
                SET debet     = 0,
                  credit      = ".$dokter_tetap_disc.",
                  modify_id   = ".$_SESSION['userdata']->pid.",
                  cbiid       = ".$cbiid.",
                  cbdnote     = 'Potongan Pendapatan Dokter: ".$doc_id." ".$doctor_name."',
                  debet_curr  = 0,
                  credit_curr = ".$dokter_tetap_disc.",
                  coaid       = ".$coaid_dokter_tetap."
                WHERE cbiid = ".$cbiid." AND coaid = ".$coaid_dokter_tetap." AND cbid_type = 23";
    }
    
    $total_debet -= $dokter_tetap_disc;
  }  
  
  if($kasir_dokter > 0)
  {
	if($cbiid==0)
	{
		//if($cbiid == 0) $cbiid = "CURRVAL('cashbank_inout_cbiid_seq')";
		$sqli[] = "INSERT INTO cashbank_inoutdetail 
    					  		(debet,credit,ref_id,modify_id,create_id,cbiid,cbdnote,debet_curr,credit_curr,coaid,cbid_type)
             VALUES(0,".$kasir_dokter.",".$doc_id.",".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.",CURRVAL('cashbank_inout_cbiid_seq')
             ,'Potongan Jasa dokter yang sudah diambil: ".$doctor_name."',0,".$cbiid.", ". 4860 .",3)";
		
		$sqli[] ="UPDATE gl_trans SET cbiid=CURRVAL('cashbank_inout_cbiid_seq') WHERE reff_id={$doc_id} AND gttid=66";
	}
	else
	{
		$sqli[] = "UPDATE cashbank_inoutdetail
              SET debet=0,credit=".$kasir_dokter.",modify_id=".$_SESSION['userdata']->pid."
              ,debet_curr=0,credit_curr=".$kasir_dokter."
              WHERE cbiid=".$cbiid." AND coaid=". 4860 ." AND cbid_type=3";
	}
	
	$total_debet -= $kasir_dokter;
  }
	
	// UPDATE pay_amount cashbank_inout
	if($cbiid==0)
	{
		$sqli[] = "	UPDATE 	cashbank_inout SET pay_amount={$total_debet},pay_amount_curr={$total_debet} 
					WHERE 	cbiid=CURRVAL('cashbank_inout_cbiid_seq')";
	}
	else
	{
		$sqli[] = "	UPDATE 	cashbank_inout SET pay_amount={$total_debet},pay_amount_curr={$total_debet},pph={$pph},pph_curr={$pph} 
					WHERE 	cbiid=".$cbiid."";
	}
	
	//JOURNAL CREDIT
/*	if($total_debet!=0)
    {
		$desc = "Pembayaran A/P Dokter: {$doctor_name} ".' via TRANSFER# '.$paycode .' TGL: '.$dp->isodate2date($paydate).' KET: '.$payket;
		$sqli[] = "INSERT INTO cashbank_inoutdetail 
				(debet_curr,credit_curr,modify_id,create_id,cbiid,cbdnote,debet,credit) 
		VALUES (0,{$total_debet},".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.
				",CURRVAL('cashbank_inout_cbiid_seq'),'$desc',0,".$total_debet.")";
	}
*/	
	//print_r($sqli); die();
	//$base->kcfg['soft_error'] = true;
	//$base->db->beginTrans();
	
	foreach($sqli as $k => $v)
	{
		$ok = $base->dbQuery($v);
		if(!$ok)
		{
			$base->db->rollBackTrans();
			break;
		}
	}
	
	/*********************** DEBUG ***********************/
	if($base->db->debug)
	{
		$base->db->rollBackTrans();
		die('END OF DEBUG');
	}
	/*********************** DEBUG ***********************/
	
	if($ok)
	{
		$base->db->commitTrans();
	}
	
	$base->kcfg['soft_error'] = false;
	
	
	#$ret = $base->array_trans_execute($sqli);
    #$this->pesan = '<font color=red>'.$ret.'</font>';
	
/*	die("<script language='javascript'>window.location.replace('');</script>");*/
	
    $this->sub_list_doctor_payment($base);
	
  }/*}}}*/

	function sub_approve_input_payment_act($base) /*{{{*/
	{
		#if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;
		$cbiid= $this->get_var('cbiid',0);
		$alstatus = $this->get_var('alstatus');
		$alnote = $this->get_var('alnote');
	
		if ($cbiid == '' || $alstatus == '')
		{
		  htmldie('INPUT ERROR: No ID.');
		}

    //LOCK & CHECK========================
    $base->db->beginTrans();
    $sql = "SELECT cbistatus FROM cashbank_inout WHERE cbiid=$cbiid FOR UPDATE";
    $rs = $base->dbquery($sql);
    if ($rs->fields['cbistatus'] == 4) //sudah di approved sebelumnya ...
    {
      die("Process Cancelled. Payment in sudah pernah di approved sebelumnya.". $base->kcfg['backh']);
    }

		
		$sql=array();
		//insert ke log
		$sqlu[0] = "INSERT INTO approval_log (altype,ref_id,alstatus,alnote,alby)
		  VALUES (26,{$cbiid},{$alstatus},'{$alnote}',".$_SESSION['userdata']->pid.")";
		
		/*$gaaid = $base->dbGetOne("select ref_id from cashbank_inout where cbiid=$cbiid");
		$rs = $base->dbQuery("select myamount,ppn_amount from gl_ap_ar where gaaid=".$gaaid);
		$ppn_amount = $rs->fields['ppn_amount'];
		$myamount = $rs->fields['myamount'];
	   */
		$cbistatus = ($alstatus==0)? 1:4;
		$sqlu[] = "UPDATE cashbank_inout SET cbistatus={$cbistatus},modify_id=".$_SESSION['userdata']->pid.
		  ",modify_time='".date('Y-m-d h:i:s')."' WHERE cbiid=".$cbiid;
		  
		$apstatus = ($alstatus==0)? 0:1;
		$sqlupd = ($alstatus==0)? ",amount_paid=0":"";
		$sqlu[] = "UPDATE ap_medical_service SET status={$apstatus}{$sqlupd},modify_id=".$_SESSION['userdata']->pid.
		  ",modify_time='".date('Y-m-d h:i:s')."' WHERE amsid IN(SELECT ref_id FROM cashbank_inoutdetail WHERE cbiid=".$cbiid.")";
		
    if($alstatus==0) $sqlu[] = "UPDATE piutang_dokter SET cbiid=null WHERE cbiid=".$cbiid;
    
		$base->kcfg['soft_error'] = true;
		//$base->db->beginTrans();
		
		foreach($sqlu as $k => $v)
		{
			$ok = $base->dbQuery($v);
			if(!$ok)
			{
				$base->db->rollBackTrans();
				break;
			}
		}
		
		/*********************** DEBUG ***********************/
		if($base->db->debug)
		{
			$base->db->rollBackTrans();
			die('END OF DEBUG');
		}
		/*********************** DEBUG ***********************/
		
		if($ok)
		{
			$base->db->commitTrans();
		}
		
		$base->kcfg['soft_error'] = false;
		
		
		#$ret = $base->array_trans_execute($sqli);
		#$this->pesan = '<font color=red>'.$ret.'</font>';
		
		$this->sub_list_doctor_payment($base);
	} /*}}}*/
	
	function sub_cancel_input_act($base) /*{{{*/
	{
//		if($this->S['userdata']->pid==1)$base->db->debug = true;
		$cbiid = $this->get_var('cbiid');
		if(empty($cbiid))
			die('missing parameter : cbiid, Action aborted');
		
    //select and lock
		$sql = "SELECT * FROM cashbank_inoutdetail WHERE cbiid=".$cbiid." AND ref_id>0 FOR UPDATE";
		$rs  = $base->dbQuery($sql);

		$sqld = array();
		while(!$rs->EOF)
		{
			$sqld[] = "	UPDATE 	ap_medical_service SET amount_paid=(amount_paid-(".$rs->fields['debet'].")),status=0 WHERE amsid=".$rs->fields['ref_id']."";
			$rs->moveNext();
		}
	
    $list_settle = json_decode($base->dbGetone("SELECT data_lab FROM cashbank_inoutdetail WHERE cbiid=".$cbiid." AND cbid_type=10")); 
    if(is_array($list_settle))
    foreach ($list_settle as $key => $value) {
      if ($value != '') {
        $sqld[] = "UPDATE piutang_dokter SET cbiid=null, nominal_settle=nominal_settle - ".$value->nominal." WHERE pdid=".$value->pdid;  
      }
    }

    $sql = "SELECT * FROM piutang_dokter_list WHERE cbiid = '".$cbiid."'";
    $ra  = $base->dbQuery($sql);

  /*  if(!$ra->EOF){
      while(!$ra->EOF){
        $sqld[] = "UPDATE bill_patient_payment SET settled_amount =settled_amount-".$ra->fields['nominal']." WHERE bpayid=".$ra->fields['bpayid'];
        $ra->moveNext();
      }
    }*/

    $sqld[] = "DELETE FROM piutang_dokter_list WHERE cbiid = '".$cbiid."'";
  
		$sqld[] = "DELETE FROM cashbank_inoutdetail WHERE cbiid=".$cbiid;
		
		$sqld[] = "DELETE FROM cashbank_inout WHERE cbiid=".$cbiid;
		
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		
		foreach($sqld as $k => $v)
		{
			$ok = $base->dbQuery($v);
			if(!$ok)
			{
				$base->db->rollBackTrans();
				break;
			}
		}

    $err = $base->db->Errormsg();
		
		/*********************** DEBUG ***********************/
		if($base->db->debug)
		{
			$base->db->rollBackTrans();
			die('END OF DEBUG'. $err);
		}
		/*********************** DEBUG ***********************/
		
		if($ok)
		{
			$base->db->commitTrans();
		}
    else
    {
      $base->db->rollbackTrans();
      die("ERROR TRANS: ".$err);
    }

		
		$base->kcfg['soft_error'] = false;
				
		$this->sub_list_doctor_payment($base);
	} /*}}}*/
    
    function sub_show_potongan_cc($base)/*{{{*/
    {
        #if($_SESSION['userdata']->pid=='1')$base->db->debug = true;
        $tpl = $base->_get_tpl('show_potongan_cc.html');
        $tpl->defineDynamicBlock('row');
        $doc_id = $this->get_var('doc_id');
        $sdate = $this->get_var('sdate');
        $edate = $this->get_var('edate');
        $cbiid = $this->get_var('cbiid');
        
		if ($cbiid == 0) {
			$sql = "SELECT a.*,f.bill_type||'-'|| f.bill_no AS billno,format_rm(g.pid) AS mrno,h.name_real
					, coalesce(i.persen_pot_cc,0)*amount as pot_cc, i.cc_number, to_char(f.bill_date, 'DD Mon YYYY') as bill_date
				FROM   ap_medical_service a, bill_patient f
				JOIN (SELECT DISTINCT ON (ii.bpid) ii.bpid, 0.02 as persen_pot_cc, ii.cc_number as cc_number FROM bill_patient_payment ii WHERE ii.pay_type=2 AND ii.cc_status_done='1'
				) i ON (i.bpid=f.bpid)
				, regpatient g, person h
				WHERE  a.pid='".$doc_id."' AND a.status=0
						AND DATE(a.apdate) BETWEEN '$sdate' AND '$edate'
					   AND (CASE WHEN a.amount >= 0 THEN (a.amount_paid < a.amount) ELSE (a.amount_paid > a.amount) END)
					   AND a.bpid=f.bpid AND f.regpid=g.regpid AND g.pid=h.pid
			   ORDER BY f.bpid,a.amount";
		} else { 
			//add by teguh
			$sql = "SELECT a.*,b.debet,f.bill_type||'-'|| f.bill_no AS billno
						,format_rm(g.pid) AS mrno,h.name_real,i.cc_number
						,coalesce(i.persen_pot_cc,0)*amount as pot_cc
						,to_char(f.bill_date, 'DD Mon YYYY') as bill_date
					FROM   ap_medical_service a, cashbank_inoutdetail b
						, bill_patient f
						JOIN (
							SELECT DISTINCT ON (ii.bpid) ii.bpid, 0.02 as persen_pot_cc, ii.cc_number as cc_number 
							FROM bill_patient_payment ii 
							WHERE ii.pay_type=2 AND ii.cc_status_done='1'
						) i ON (i.bpid=f.bpid)
						, regpatient g, person h
					WHERE  a.amsid=b.ref_id
						AND b.cbiid=".$cbiid." AND b.cbid_type IS NULL
						AND a.bpid=f.bpid AND f.regpid=g.regpid AND g.pid=h.pid
						AND a.pid='".$doc_id."'
						--AND a.status=0
					ORDER BY f.bpid,a.amount";
		}
        $rs = $base->dbQuery($sql);
        
        if($rs->EOF)
            $tpl->assign('row','');
          
        while(!$rs->EOF)
        {
            $tpl->assignDynamic('row',array(
      			'VNO'		=> ++$no,
    			'mrn'	=> $rs->fields['mrno'],
      			'billno'		=> $rs->fields['billno'],
      			'tanggal'	=> $rs->fields['bill_date'],
                'name'	=> $rs->fields['name_real'],
      			'pot_cc'   => $this->format_money($base,$rs->fields['pot_cc']),
                'gross_income'  => $this->format_money($base,$rs->fields['amount_gross']),
                'cc_number'  => $rs->fields['cc_number']
      		));
            $tpl->parseConcatDynamic('row');
            $tot_gross += $rs->fields['amount_gross'];
            $tot_cc += $rs->fields['pot_cc'];
            
            $rs->moveNext();
        }
        
        $rsd = $base->dbQuery("SELECT name_real, to_char(DATE('{$sdate}'), 'DD Mon YYYY') as sdate, to_char(DATE('{$edate}'), 'DD Mon YYYY') as edate FROM person WHERE pid={$doc_id}");
        $tpl->assign(array(
            'tot_gross' => $this->format_money($base,$tot_gross),
            'tot_cc'    => $this->format_money($base,$tot_cc),
            'sdate' => $rsd->fields['sdate'],
            'edate' => $rsd->fields['edate'],
            'doctor' => $rsd->fields['name_real'],
        ));
        
        $this->tpl = $tpl;
          
    }/*}}}*/
  
    function sub_injek_opening_balance_pph($base){
        
        $base->db->debug =true;
        
        $rs = $base->dbQuery("SELECT * FROM mst_barang_temp2");
        
        $year ='2013';
        
        $opbal = array();
        
        while(!$rs->EOF){
            
            $opbal[$year]['gross'] = $rs->fields['gross_margin'];
            $opbal[$year]['tax'] = $rs->fields('tot_pajak');
            
            $base->dbQuery("UPDATE emp SET history='".serialize($opbal)."' WHERE pid=".$rs->fields['pid_dok']);    
            $rs->movenext();
        }
    }
    function sub_popup_opening_balance($base){
        
        $tpl = $base->_get_tpl('popup_opbal.html');
        
        $cbiid = $this->get_var('cbiid',0);
        
        // $year = date('Y');

        $year = $this->get_var('tahun_pajak', date('Y'));
        
        $nama_dok = $base->dbGetOne("SELECT name_real FROM person WHERE pid=".$this->get_var('doc_id'));
        
        if ($cbiid != 0)
        {
          // $sql = "SELECT date_part('year',cbidate) AS thn FROM cashbank_inout WHERE cbiid=".$cbiid;
          $sql = "SELECT tahun_pajak AS thn FROM cashbank_inout WHERE cbiid=".$cbiid;
          $year = $base->dbGetOne($sql);
        }
        
        $tpl->assign(array(
              'VDOC_ID'     => $this->get_var('doc_id'),
              'VCBIID'      => $this->get_var('cbiid'),
              'YEAR'        => $year,
              'VDOC_NAME'   => $nama_dok
        ));
        
        $this->tpl = $tpl;
    }
    
    function sub_update_opening_balance($base){
        
        $doc_id = $this->get_var('doc_id');
        
        $sql = "SELECT history FROM emp WHERE pid=$doc_id";
        $rs = $base->dbquery($sql);
        $rec = array();
        
        $cbiid = $this->get_var('cbiid',0);
        // $year = date('Y');
        $year = $this->get_var('tahun_pajak', date('Y'));
        if ($cbiid != 0)
        {
          // $sql = "SELECT date_part('year',cbidate) AS thn FROM cashbank_inout WHERE cbiid=".$cbiid;
          $sql = "SELECT tahun_pajak AS thn FROM cashbank_inout WHERE cbiid=".$cbiid;
          $year = $base->dbGetOne($sql);
        }
    
        $opbal_prev = unserialize($rs->fields['history']);
        if (!is_array($opbal_prev)) $opbal_prev = array();
        $opbal_gross = $opbal_prev[$year]['gross'];
        $opbal_tax = $opbal_prev[$year]['tax'];
    
        $opbal[$year]['gross'] = $this->get_var('opbal_gross',0) + ($opbal_gross);
        $opbal[$year]['tax'] = $this->get_var('opbal_tax',0) + ($opbal_tax);
        $rec['history'] = serialize($opbal);
        $sql = $base->db->getUpdateSQL($rs,$rec);
        $base->dbquery($sql);
        
        $hasil = array();
        $hasil['gross'] = $opbal[$year]['gross'];
        $hasil['tax']   = $opbal[$year]['tax'];
        
        die(json_encode($hasil));
    }

	function _tot_addless_ap($base,$cbiid)
	{
		$sql = "SELECT ref_id,debet,credit,cbdnote,coaid,cbid_type FROM cashbank_inoutdetail WHERE cbiid=".$cbiid." AND ref_id<0 AND cbid_type = 2";
		$rs = $base->dbQuery($sql);
		
		$db = 0; $cr = 0;
		while(!$rs->EOF)
		{ 
			$db += intval($rs->fields['debet']); 
			$cr += intval($rs->fields['credit']);
					  
			$rs->moveNext();
		}
		
		$addless_ap = $db - $cr;
		
		return $addless_ap;
	}
	
	function _tot_ap_rad($base,$cbiid,$doc_id)
	{
		$persen_komisi_pengirim = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='komisi_dok_pengirim_rad'");
		
		$sql = "SELECT b.amount
				FROM radiologi_order_mst a
				JOIN (SELECT x.romid,y.bpid, SUM(
						COALESCE(y.amount,0)+COALESCE(y.potongan,0)) as amount
					  FROM radiologi_order x, bill_patient_row y
					  WHERE y.bphid=5 and x.roid=y.bill_id
					  GROUP BY x.romid,y.bpid) b ON a.romid=b.romid
				INNER JOIN person c ON c.pid=coalesce(a.perujuk_id,0)
				JOIN regpatient d ON(d.regpid=a.regpid)
				LEFT JOIN person e ON(d.pid=e.pid)
				LEFT JOIN payment_doc_lab_rad f ON (a.romid = f.romid AND f.locid is null)
				WHERE 1=1  AND f.is_payment is not null AND f.cbiid={$cbiid} AND b.bpid is not null
				and a.perujuk_id={$doc_id}";
		$rs = $base->dbQuery($sql);
		
		$tot_rad = 0;
		if ($persen_komisi_pengirim>0)
		{
			while(!$rs->EOF)
			{
				$tot_rad += ($rs->fields['amount']*$persen_komisi_pengirim);
				$rs->moveNext();
			}
		}
		
		return $tot_rad;
	}
	
	function _tot_ap_lab($base,$cbiid,$doc_id)
	{
		$persen_komisi_pengirim = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='komisi_dok_pengirim_lab'");
		
		$sql = "SELECT b.amount
				FROM laboratory_order_chem a
				JOIN (SELECT x.locid,y.bpid, SUM(
					COALESCE(y.amount,0)+COALESCE(y.potongan,0)) as amount
				  FROM laboratory_order_chem_detail x, bill_patient_row y
				  WHERE y.bphid=4 and x.lodid=y.bill_id
				  GROUP BY x.locid,y.bpid) b ON a.locid=b.locid
				JOIN regpatient d ON(d.regpid=a.regpid)
				LEFT JOIN person e ON(d.pid=e.pid)
				LEFT JOIN payment_doc_lab_rad f ON (a.locid = f.locid AND f.romid is null)
				WHERE 1=1  AND f.is_payment is not null AND f.cbiid={$cbiid} AND b.bpid is not null
				and a.doctor_id={$doc_id}";
		$rs = $base->dbQuery($sql);
		
		$tot_lab = 0;
		if ($persen_komisi_pengirim>0)
		{
			while(!$rs->EOF)
			{
				$tot_lab += ($rs->fields['amount']*$persen_komisi_pengirim);
				$rs->moveNext();
			}
		}
		
		return $tot_lab;
	}
	
	function _tot_ap_med($base,$cbiid,$doc_id)
	{
		$sql = "(SELECT 0  as debit,(y.cost_dr::INTEGER * a.persen_share_dok_pengganti / 100) as credit
					FROM patient_alat a
					LEFT JOIN regpatient b ON (a.regpid=b.regpid) JOIN person c ON (b.pid = c.pid)
					LEFT JOIN bill_patient_row y ON (y.bphid=2 and y.bill_id=a.paid)
					LEFT JOIN payment_equipment_ap z ON (a.paid = z.paid AND z.status='CM') WHERE 1=1  AND z.is_payment is not null AND z.cbiid={$cbiid} AND
					a.doctor_id={$doc_id} and a.dokter_pengganti_id is not null AND a.persen_share_dok_pengganti <> 0 and y.cost_dr <> 0 
					AND y.bpid is not null)
					UNION ALL 
					(SELECT (y.cost_dr::INTEGER * a.persen_share_dok_pengganti / 100) as debit,0 as credit
					FROM patient_alat a
					LEFT JOIN regpatient b ON (a.regpid=b.regpid) JOIN person c ON (b.pid = c.pid)
					LEFT JOIN bill_patient_row y ON (y.bphid=2 and y.bill_id=a.paid) 
					LEFT JOIN payment_equipment_ap z ON (a.paid = z.paid AND z.status='DM') WHERE 1=1  AND z.is_payment is not null AND z.cbiid={$cbiid}
					and a.dokter_pengganti_id={$doc_id} AND a.persen_share_dok_pengganti <> 0 and y.cost_dr <> 0 AND y.bpid is not null)";
		$rs = $base->dbQuery($sql);
		
		$totpaydb_ap_med =0;
		$totpaycr_ap_med = 0;
		if ($persen_komisi_pengirim>0)
		{
			while(!$rs->EOF)
			{
				$totpaycr_ap_med += $rs->fields['credit'];
				$totpaydb_ap_med += $rs->fields['debit'];
				$rs->moveNext();
			}
		}
		
		$tot_med = $totpaydb_ap_med - $totpaycr_ap_med;
		
		return $tot_med;
	}

  function sub_print_payment_ap_doctor_new ($base) /*{{{*/
  {
//    if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

    $tpl = $base->_get_tpl('print_payment_ap_doctor_new.html');

    $d = New DateParse;
    $tpl->defineDynamicBlock(array('row','row2', 'row_addlessap', 'row_addless'));
    $doc_id = $this->get_var('doc_id', 0);
    $cbiid = $this->get_var('cbiid', 0);
    $is_rekap = $this->get_var('is_rekap', 'f');
    $is_excel = $this->get_var('is_excel', 'f');

		if($is_excel == 't') {
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=rekap_jasmed_dokter.'.xls);

			$tpl->defineDynamicBlock(array('print_function'));
			$tpl->assign('print_function', '');
			$this->no_format_money = true;
		}

    //$sql_ket = "SELECT payket, paycode, paydate, paytype, no_rek FROM cashbank_inout WHERE cbiid = ".$cbiid;
		$sql_ket = "SELECT *, COALESCE(guarantee_income, 0) as gi_amount FROM cashbank_inout WHERE cbiid = ".$cbiid;
    $rs_ket = $base->dbquery($sql_ket);

		$tahun_pajak = $rs_ket->fields['tahun_pajak'];
    $bulan_pajak = $rs_ket->fields['bulan_pajak'];
    $tgl_payment = $rs_ket->fields['cbidate'];
    $tgl_payment = date('d-m-Y', strtotime($tgl_payment));
    $pph21 = $rs_ket->fields['pph'];
    $gi = $rs_ket->fields['gi_amount'];

    $user_ap_dokter = $base->dbgetone("SELECT data FROM configs_rs WHERE confname='user_finance'");

    $tpl->assign(array(
      'vcbiid'      => $cbiid,
      'vdoc_id'     => $doc_id,
      'vis_rekap'   => $is_rekap,
      'checkedya'   => ($is_rekap == 'yes') ? 'checked="checked"' : '',
      'checkedtidak'=> ($is_rekap == 'no') ? 'checked="checked"' : '',
      'CARA_BAYAR'  => $base->getlang("Cara Pembayaran"),
      'USER'        => $user_ap_dokter,
      'NO_PAY'      => $base->getlang("No Pembayaran"),
      'NOREK'       => $base->getlang("Nomor Rekening"),
      'TGL_BAYAR'   => $base->getlang("Tanggal Pembayaran"),
      'MANAGER'     => $base->dbgetone("SELECT data FROM configs_rs WHERE confname='staff_ketua_keuangan'"),
      'KETERANGAN'  => $base->getlang("Keterangan"),
      'VCARA_BAYAR' => ($rs_ket->fields['paytype'] == 3) ? 'Transfer' : 'Lainnya',
      'VNO_PAY'     => $rs_ket->fields['paycode'],
      'VTGL_BAYAR'  => $d->dbtstamp2string($rs_ket->fields['paydate']),
      'VNOREK'      => $rs_ket->fields['no_rek'],
      'VKETERANGAN' => $rs_ket->fields['payket'],
      'DISP_REKAP'      => ($is_rekap == 'yes') ? 'display:none;' : '',
          'DISP_REKAP2'     => ($is_rekap == 'no') ? 'display:none;' : '',
    ));

		$ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");
    $ifirm_jaspel_bpjs = $base->dbGetone("SELECT data FROM configs_rs WHERE confname = 'ifirm_jaspel_bpjs'");
    $arr_ifirm_jaspel_bpjs = explode(',', $ifirm_jaspel_bpjs);

    if ($cbiid == 0) {
      $sql = "SELECT f.bill_date, a.*, f.bill_type || '-' || f.bill_no AS billno, format_rm(g.pid) AS mrno, (CASE WHEN g.pid = 0 THEN g.nama_bebas ELSE h.name_real END) as name_real, COALESCE(i.ifirm_name,'PRIBADI') as ifirm_name
              FROM ap_medical_service a, bill_patient f, regpatient g
              LEFT JOIN insurance_firm i ON (g.ifirm_id = i.ifirm_id), person h
              WHERE a.pid = $doc_id AND a.status = 0 AND a.amount_paid < a.amount AND a.bpid = f.bpid AND f.regpid = g.regpid AND g.pid = h.pid
              ORDER BY COALESCE(i.fgid,1),f.bpid, a.amount";
    } else {
        // FT-225154-TC91344-CR_2403_-_requestnya_slip_pembayaran_doctor_untuk_kelas_titipan,_kolom_kelasnya_mengikuti_tarif_sesuai_haknya._bukan_kelas_titipannya[AI] START
        $sql_not_pay = "SELECT COALESCE(k.fgname,'UMUM') as fgname,f.bill_date, a.*, b.debet, f.bill_type || '-' || f.bill_no AS billno, format_rm(g.pid) AS mrno, (CASE WHEN g.pid = 0 THEN g.nama_bebas ELSE h.name_real END) as name_real, g.no_reg,
                  (a.amount_gross) AS myamount_gross, i.ifirm_name, (CASE WHEN g.ifirm_id > 0 THEN 't' ELSE 'f' END) as is_asuransi, g.is_inpatient,
                  (SELECT x.bpayid FROM bill_patient_payment x WHERE x.bpid = a.bpid AND x.pay_type = 2 AND x.cc_status_done <> '2' LIMIT 1) AS cc,
                  bil.tanggal_input, bil.cost_dr, bil.description, bil.jkp, (CASE WHEN g.current_bed_nr IS NULL THEN 'RAWAT JALAN' WHEN hc.hcid IS NOT NULL THEN hc.class_name ELSE j.class_name END) AS kelas
                  ,(CASE WHEN a.status > 0 THEN 't' ELSE 'f' END) as is_verif
		FROM ap_medical_service a

		JOIN cashbank_inoutdetail b ON a.amsid = b.ref_id AND b.cbiid = $cbiid AND b.cbid_type IS NULL
		JOIN bill_patient f ON a.bpid = f.bpid 
		JOIN regpatient g ON f.regpid = g.regpid
		JOIN person h ON g.pid = h.pid

                JOIN (SELECT SUM(CASE WHEN a.is_gross_net = 't' THEN a.sales_rs ELSE 0 END) AS bhp_alat, a.doctor_id, a.bpid,
                    DATE(a.input_date) AS tanggal_input, a.description,
                      SUM(CASE WHEN a.is_gross_net = 't' THEN
                        a.cost_dr
                      ELSE
                        (COALESCE(a.cost_dr, 0) + COALESCE(a.cost_jp, 0) + COALESCE(a.cost_other, 0) + COALESCE(a.sales_rs, 0) - COALESCE(a.sales_bahp, 0) - COALESCE(a.cost_jp, 0) - COALESCE(a.cost_other, 0))
                      END) AS jkp, a.cost_dr
                      /* pengambilan kelas / hcid berdasarkan header billing */
                      , (CASE WHEN a.bphid = 10 THEN oo.hcid
                          WHEN a.bphid = 3 THEN ptt.hcid
                          WHEN a.bphid = 8 THEN kd.hcid
                          WHEN a.bphid = 4 THEN loc.hcid
                          WHEN a.bphid = 5 THEN ro.hcid
                      ELSE NULL END) as hcidna
                  FROM bill_patient_row a
                  JOIN regpatient c ON c.regpid = a.regpid
                  /* pengambilan kelas order */
                  LEFT JOIN or_order_dokter ood ON ood.oodid = a.bill_id AND a.bphid = 10
                  LEFT JOIN or_order oo ON oo.ooid = ood.ooid AND oo.regpid = c.regpid
                  /* pengambilan kelas tindakan */
                  LEFT JOIN patient_tindakan pt ON pt.ptid = a.bill_id AND pt.regpid = c.regpid AND a.bphid = 3
                  LEFT JOIN poly_tdk_tarif ptt ON ptt.pttid = pt.pttid
                  /* pengambilan kelas visite dokter */
                  LEFT JOIN kunjungan_dokter kd ON kd.kdid = a.bill_id AND kd.regpid = c.regpid AND a.bphid = 8
                  /* pengambilan kelas lab */
                  LEFT JOIN laboratory_order_chem_detail lod ON lod.lodid = a.bill_id AND a.bphid = 4
                  LEFT JOIN laboratory_order_chem loc ON loc.locid = lod.locid AND loc.regpid = c.regpid
                  /* pengambilan kelas rad */
                  LEFT JOIN radiologi_order ro ON ro.roid = a.bill_id AND ro.regpid = c.regpid AND a.bphid = 5
                  WHERE a.bpid NOTNULL AND a.doctor_id NOTNULL
									--AND a.cost_dr <> 0
									AND (COALESCE(a.cost_dr, 0) - COALESCE(a.selisih_dr,0) + COALESCE(a.selisih_dr_plus,0)) <> 0
AND a.doctor_id = $doc_id
                  GROUP BY a.doctor_id, a.bpid, DATE(a.input_date), a.cost_dr, a.description, hcidna
                  ORDER BY a.bpid, DATE(a.input_date), a.description) bil ON (bil.bpid = a.bpid AND a.pid = bil.doctor_id)
                LEFT JOIN hotel_class hc ON hc.hcid = bil.hcidna
                LEFT JOIN insurance_firm i ON (g.ifirm_id = i.ifirm_id)
                LEFT JOIN vhotel_allbed j ON (g.current_bed_nr = j.hbid)
								LEFT JOIN firm_group k ON (i.fgid = k.fgid)
                WHERE a.pid = $doc_id AND a.amsid NOT IN (SELECT e.ref_id FROM cashbank_inoutdetail e JOIN cashbank_inout f ON e.cbiid=f.cbiid AND f.cbitype=4 
                    WHERE e.cbid_type IS NULL)
                ORDER BY COALESCE(i.fgid,1),g.is_inpatient, f.bpid, a.amount";
        // FT-225154-TC91344-CR_2403_-_requestnya_slip_pembayaran_doctor_untuk_kelas_titipan,_kolom_kelasnya_mengikuti_tarif_sesuai_haknya._bukan_kelas_titipannya[AI] END

      if($is_rekap == 'yes'){
        // FT-225154-TC91344-CR_2403_-_requestnya_slip_pembayaran_doctor_untuk_kelas_titipan,_kolom_kelasnya_mengikuti_tarif_sesuai_haknya._bukan_kelas_titipannya[AI] START
        $sql = "SELECT x.fgname,x.bill_date,x.name_real,x.ifirm_name,x.kelas,x.description, x.no_reg,x.mrno,COUNT(x.description) as qty ,SUM(x.jkp) as jkp, SUM(x.cost_dr) as cost_dr
                FROM(
                SELECT COALESCE(k.fgname,'UMUM') as fgname,g.is_inpatient,COALESCE(i.fgid,1) as fgid,f.bill_date, a.*, b.debet, f.bill_type || '-' || f.bill_no AS billno, format_rm(g.pid) AS mrno, (CASE WHEN g.pid = 0 THEN g.nama_bebas ELSE h.name_real END) as name_real, g.no_reg,
                (a.amount_gross) AS myamount_gross, COALESCE(i.ifirm_name,'PRIBADI') as ifirm_name, (CASE WHEN g.ifirm_id > 0 THEN 't' ELSE 'f' END) as is_asuransi,
                (SELECT x.bpayid FROM bill_patient_payment x WHERE x.bpid = a.bpid AND x.pay_type = 2 AND x.cc_status_done <> '2' LIMIT 1) AS cc,
                bil.tanggal_input, bil.cost_dr, bil.description, bil.jkp, (CASE WHEN g.current_bed_nr IS NULL THEN 'RAWAT JALAN' WHEN hc.hcid IS NOT NULL THEN hc.class_name ELSE j.class_name END) AS kelas
                ,(CASE WHEN a.status > 0 THEN 't' ELSE 'f' END) as is_verif
              FROM ap_medical_service a
              JOIN (SELECT SUM(CASE WHEN a.is_gross_net = 't' THEN a.sales_rs ELSE 0 END) AS bhp_alat, a.doctor_id, a.bpid,
                  DATE(a.input_date) AS tanggal_input, a.description,
                    SUM(CASE WHEN a.is_gross_net = 't' THEN
                      (COALESCE(a.cost_dr, 0) - COALESCE(a.selisih_dr,0) + COALESCE(a.selisih_dr_plus,0))
                    WHEN a.ifirm_id IN ($ifirm_jaspel_bpjs) THEN
 	                    (COALESCE(a.cost_dr, 0) - COALESCE(a.selisih_dr,0) + COALESCE(a.selisih_dr_plus,0))
                    ELSE
                      (COALESCE(a.cost_dr, 0) + COALESCE(a.cost_jp, 0) + COALESCE(a.cost_other, 0) + COALESCE(a.sales_rs, 0) - COALESCE(a.sales_bahp, 0) - COALESCE(a.cost_jp, 0) - COALESCE(a.cost_other, 0))
                    END) AS jkp, SUM((COALESCE(a.cost_dr,0)- COALESCE(a.selisih_dr,0) + COALESCE(a.selisih_dr_plus,0))) as cost_dr
                    /* pengambilan kelas / hcid berdasarkan header billing */
                    , (CASE WHEN a.bphid = 10 THEN oo.hcid
                        WHEN a.bphid = 3 THEN ptt.hcid
                        WHEN a.bphid = 8 THEN kd.hcid
                        WHEN a.bphid = 4 THEN loc.hcid
                        WHEN a.bphid = 5 THEN ro.hcid
                    ELSE NULL END) as hcidna
                FROM bill_patient_row a
                JOIN regpatient c ON c.regpid = a.regpid
                /* pengambilan kelas order */
                LEFT JOIN or_order_dokter ood ON ood.oodid = a.bill_id AND a.bphid = 10
                LEFT JOIN or_order oo ON oo.ooid = ood.ooid AND oo.regpid = c.regpid
                /* pengambilan kelas tindakan */
                LEFT JOIN patient_tindakan pt ON pt.ptid = a.bill_id AND pt.regpid = c.regpid AND a.bphid = 3
                LEFT JOIN poly_tdk_tarif ptt ON ptt.pttid = pt.pttid
                /* pengambilan kelas visite dokter */
                LEFT JOIN kunjungan_dokter kd ON kd.kdid = a.bill_id AND kd.regpid = c.regpid AND a.bphid = 8
                /* pengambilan kelas lab */
                LEFT JOIN laboratory_order_chem_detail lod ON lod.lodid = a.bill_id AND a.bphid = 4
                LEFT JOIN laboratory_order_chem loc ON loc.locid = lod.locid AND loc.regpid = c.regpid
                /* pengambilan kelas rad */
                LEFT JOIN radiologi_order ro ON ro.roid = a.bill_id AND ro.regpid = c.regpid AND a.bphid = 5
                WHERE a.bpid NOTNULL AND a.doctor_id NOTNULL
								AND (COALESCE(a.cost_dr, 0) - COALESCE(a.selisih_dr,0) + COALESCE(a.selisih_dr_plus,0)) <> 0
AND a.doctor_id = $doc_id
								--AND a.cost_dr <> 0
                GROUP BY a.doctor_id, a.bpid, DATE(a.input_date), a.description, hcidna
                ORDER BY a.bpid, DATE(a.input_date), a.description) bil ON (bil.bpid = a.bpid AND a.pid = bil.doctor_id)
              LEFT JOIN hotel_class hc ON hc.hcid = bil.hcidna
              , cashbank_inoutdetail b, bill_patient f, regpatient g
              LEFT JOIN insurance_firm i ON (g.ifirm_id = i.ifirm_id)
              LEFT JOIN vhotel_allbed j ON (g.current_bed_nr = j.hbid)
							LEFT JOIN firm_group k ON (i.fgid = k.fgid), person h
              WHERE a.amsid = b.ref_id AND b.cbiid = ".$cbiid." AND b.cbid_type IS NULL AND a.bpid = f.bpid AND f.regpid = g.regpid AND g.pid = h.pid
              ORDER BY g.is_inpatient,COALESCE(i.fgid,1), f.bpid, a.amount
              ) x
              GROUP BY x.bill_date,x.name_real,x.ifirm_name,x.kelas,x.description, x.no_reg,x.mrno,x.is_inpatient,x.fgid,x.fgname
							ORDER BY x.fgid,x.is_inpatient ";
        // FT-225154-TC91344-CR_2403_-_requestnya_slip_pembayaran_doctor_untuk_kelas_titipan,_kolom_kelasnya_mengikuti_tarif_sesuai_haknya._bukan_kelas_titipannya[AI] END
      }else{
        // FT-225154-TC91344-CR_2403_-_requestnya_slip_pembayaran_doctor_untuk_kelas_titipan,_kolom_kelasnya_mengikuti_tarif_sesuai_haknya._bukan_kelas_titipannya[AI] START
        $sql = "SELECT COALESCE(k.fgname,'UMUM') as fgname,f.bill_date, a.*, b.debet, f.bill_type || '-' || f.bill_no AS billno, format_rm(g.pid) AS mrno, (CASE WHEN g.pid = 0 THEN g.nama_bebas ELSE h.name_real END) as name_real, g.no_reg,
                (a.amount_gross) AS myamount_gross, COALESCE(i.ifirm_name,'PRIBADI') as ifirm_name, (CASE WHEN g.ifirm_id > 0 THEN 't' ELSE 'f' END) as is_asuransi, g.is_inpatient,
                (SELECT x.bpayid FROM bill_patient_payment x WHERE x.bpid = a.bpid AND x.pay_type = 2 AND x.cc_status_done <> '2' LIMIT 1) AS cc,
                bil.tanggal_input, bil.cost_dr, bil.description, bil.jkp, (CASE WHEN g.current_bed_nr IS NULL THEN 'RAWAT JALAN' WHEN hc.hcid IS NOT NULL THEN hc.class_name ELSE j.class_name END) AS kelas
                ,(CASE WHEN a.status > 0 THEN 't' ELSE 'f' END) as is_verif
              FROM ap_medical_service a

		JOIN cashbank_inoutdetail b ON a.amsid = b.ref_id AND b.cbiid = $cbiid AND b.cbid_type IS NULL
		JOIN bill_patient f ON a.bpid = f.bpid 
		JOIN regpatient g ON f.regpid = g.regpid
		JOIN person h ON g.pid = h.pid

              JOIN (SELECT SUM(CASE WHEN a.is_gross_net = 't' THEN a.sales_rs ELSE 0 END) AS bhp_alat, a.doctor_id, a.bpid,
                  DATE(a.input_date) AS tanggal_input, a.description,
                    SUM(CASE WHEN a.is_gross_net = 't' THEN
                      (COALESCE(a.cost_dr, 0) - COALESCE(a.selisih_dr,0) + COALESCE(a.selisih_dr_plus,0))
                    WHEN a.ifirm_id IN ($ifirm_jaspel_bpjs) THEN
	                    (COALESCE(a.cost_dr, 0) - COALESCE(a.selisih_dr,0) + COALESCE(a.selisih_dr_plus,0))
                    ELSE
                      (COALESCE(a.cost_dr, 0) + COALESCE(a.cost_jp, 0) + COALESCE(a.cost_other, 0) + COALESCE(a.sales_rs, 0) - COALESCE(a.sales_bahp, 0) - COALESCE(a.cost_jp, 0) - COALESCE(a.cost_other, 0))
                    END) AS jkp, SUM((COALESCE(a.cost_dr,0)- COALESCE(a.selisih_dr,0)) + COALESCE(a.selisih_dr_plus,0))as cost_dr
                    /* pengambilan kelas / hcid berdasarkan header billing */
                    , (CASE WHEN a.bphid = 10 THEN oo.hcid
                        WHEN a.bphid = 3 THEN ptt.hcid
                        WHEN a.bphid = 8 THEN kd.hcid
                        WHEN a.bphid = 4 THEN loc.hcid
                        WHEN a.bphid = 5 THEN ro.hcid
                    ELSE NULL END) as hcidna
                FROM bill_patient_row a
                JOIN regpatient c ON c.regpid = a.regpid
                /* pengambilan kelas order */
                LEFT JOIN or_order_dokter ood ON ood.oodid = a.bill_id AND a.bphid = 10
                LEFT JOIN or_order oo ON oo.ooid = ood.ooid AND oo.regpid = c.regpid
                /* pengambilan kelas tindakan */
                LEFT JOIN patient_tindakan pt ON pt.ptid = a.bill_id AND pt.regpid = c.regpid AND a.bphid = 3
                LEFT JOIN poly_tdk_tarif ptt ON ptt.pttid = pt.pttid
                /* pengambilan kelas visite dokter */
                LEFT JOIN kunjungan_dokter kd ON kd.kdid = a.bill_id AND kd.regpid = c.regpid AND a.bphid = 8
                /* pengambilan kelas lab */
                LEFT JOIN laboratory_order_chem_detail lod ON lod.lodid = a.bill_id AND a.bphid = 4
                LEFT JOIN laboratory_order_chem loc ON loc.locid = lod.locid AND loc.regpid = c.regpid
                /* pengambilan kelas rad */
                LEFT JOIN radiologi_order ro ON ro.roid = a.bill_id AND ro.regpid = c.regpid AND a.bphid = 5
                WHERE a.bpid NOTNULL AND a.doctor_id NOTNULL
								--AND a.cost_dr <> 0
								AND (COALESCE(a.cost_dr, 0) - COALESCE(a.selisih_dr,0) + COALESCE(a.selisih_dr_plus,0)) <> 0
AND a.doctor_id = $doc_id
                GROUP BY a.doctor_id, a.bpid, DATE(a.input_date), a.description, hcidna
                ORDER BY a.bpid, DATE(a.input_date), a.description) bil ON (bil.bpid = a.bpid AND a.pid = bil.doctor_id)
              LEFT JOIN hotel_class hc ON hc.hcid = bil.hcidna
              LEFT JOIN insurance_firm i ON (g.ifirm_id = i.ifirm_id)
              LEFT JOIN vhotel_allbed j ON (g.current_bed_nr = j.hbid)
							LEFT JOIN firm_group k ON (i.fgid = k.fgid)
	      WHERE 1=1
              ORDER BY  COALESCE(i.fgid,1),g.is_inpatient, f.bpid, a.amount";
        // FT-225154-TC91344-CR_2403_-_requestnya_slip_pembayaran_doctor_untuk_kelas_titipan,_kolom_kelasnya_mengikuti_tarif_sesuai_haknya._bukan_kelas_titipannya[AI] END
      }
      
    }
    if($this->S['userdata']->pid == 1){
    	//myprint_r($sql_not_pay);
	//myprint_r($sql);
	//die('wkwkwk');
    }
    //START : BELUM Bayar
    $rs_not_pay  = $base->dbQuery($sql_not_pay);

    if ($rs_not_pay->EOF)
        $tpl->assign('row2', '');

      $total = 0;
      $vno = 1;
      $total_gross = 0;
      $total_cc = 0;
      $is_asuransi = $is_rawat = $is_verif = "";
      while (!$rs_not_pay->EOF) {
        if (floatval($rs_not_pay->fields['bpjs_real_amount']) <> 0) {
          $disc_jaspel = floatval(($rs_not_pay->fields['amount'] / $rs_not_pay->fields['bpjs_real_amount']) * 100);
          $cost_dr = floatval($rs_not_pay->fields['cost_dr'] * $disc_jaspel) / 100;
        } else
          $cost_dr = $rs_not_pay->fields['cost_dr'];

        if (floatval($rs_not_pay->fields['amount_gross_real']) <> 0) {
          $disc_jaspel_gross = floatval(($rs_not_pay->fields['amount_gross'] / $rs_not_pay->fields['amount_gross_real']) * 100);
          $jkp = floatval($rs_not_pay->fields['jkp'] * $disc_jaspel_gross) / 100;
        } else
          $jkp = $rs_not_pay->fields['jkp'];

        if($is_asuransi != $rs_not_pay->fields['is_asuransi'])
          $pelunasan = '<tr><td colspan="9" class="label td_border">'.($is_asuransi == 't' ? $base->getLang('PELUNASAN YANG BELUM DIBAYAR') : $base->getLang('PELUNASAN YANG BELUM DIBAYAR')).'</td></tr>';
        else
          $pelunasan = '';

        if ($is_rawat != $rs_not_pay->fields['is_asuransi'].$rs_not_pay->fields['is_inpatient'])        
          $typerawat = '<tr><td colspan="9" class="label td_border">'.($rs_not_pay->fields['is_inpatient'] == 't' ? $base->getLang('RAWAT INAP') : $base->getLang('RAWAT JALAN')).'</td></tr>';
        else
          $typerawat = '';

        if ($is_verif != $rs_not_pay->fields['is_asuransi'].$rs_not_pay->fields['is_inpatient'].$rs_not_pay->fields['is_verif'])        
          $pelunasan_verif = '<tr><td colspan="9" class="label td_border">'.($rs_not_pay->fields['is_verif'] == 't' ? $base->getLang('YANG SUDAH DI VERIF DAN SUDAH DIBAYAR') : $base->getLang('YANG SUDAH DI VERIF DAN BELUM DIBAYAR')).'</td></tr>';
        else
          $pelunasan_verif = '';

        $tpl->assignDynamic('row2', array(
          'VTGL_AP_DOKTER'  => $d->dbtstamp2stringina($rs_not_pay->fields['apdate']),
          'VTGL_BILL'       => $d->dbtstamp2stringina($rs_not_pay->fields['bill_date']),
          'VTGL_TDK'        => $d->dbtstamp2stringina($rs_not_pay->fields['tanggal_input']),
          'VNO'             => $vno,
          'VNO_RM'          => $rs_not_pay->fields['mrno'],
          'VNAMA_PASIEN'    => $rs_not_pay->fields['name_real'],
          'VNO_REG'         => $rs_not_pay->fields['no_reg'],
          'VPEN'            => $rs_not_pay->fields['ifirm_name'],
          'VTINDAKAN'       => $rs_not_pay->fields['description'],
          'VKELAS'          => $rs_not_pay->fields['kelas'],
          'VQTY'          	=> $rs_not_pay->fields['qty'],
          'VGROSS'          => $this->format_money($base, $jkp),
					'VSALESRS'        => $this->format_money($base, $jkp - $cost_dr),
          'VJUMLAH'         => $this->format_money($base, $cost_dr),
          'PELUNASAN'       => $pelunasan,
          'TYPERAWAT'       => $typerawat,
          'DISP_REKAP'      => ($is_rekap == 'yes') ? 'display:none;' : '',
          'DISP_REKAP2'     => ($is_rekap == 'no') ? 'display:none;' : '',
          'PELUNASAN_VERIF' => $pelunasan_verif,
          'VTB'             => ($rs_not_pay->fields['cc'] > 0) ? 'c' : '',
        ));

        $is_asuransi = $rs_not_pay->fields['is_asuransi'];
        $is_rawat = $rs_not_pay->fields['is_asuransi'].$rs_not_pay->fields['is_inpatient'];
        $is_verif = $rs_not_pay->fields['is_asuransi'].$rs_not_pay->fields['is_inpatient'].$rs_not_pay->fields['is_verif'];
        $total_cc += ($rs_not_pay->fields['cc'] > 0) ? $cost_dr : 0;
        $total_gross += $jkp;
        $total += $cost_dr;
        $vno ++;

        $tpl->parseConcatDynamic('row2');
        $rs_not_pay->moveNext();
      }
      //END   : BELUM BAYAR

    $rs  = $base->dbQuery($sql);

    if ($rs->EOF)
      $tpl->assign('row', '');

    $total = $total2 = 0;
		$nx = 1;
    $vno = 1;
    $total_gross = $total_gross2 = 0;
    $total_cc = 0;
		$first = 1;
    $is_asuransi = $subtot = $is_rawat = $is_verif = $title_kunjungan= $title_kunjungan_lama = "";
		$firstnya = true;
    while (!$rs->EOF) {
      if (floatval($rs->fields['bpjs_real_amount']) <> 0) {
        $disc_jaspel = floatval(($rs->fields['amount'] / $rs->fields['bpjs_real_amount']) * 100);
        $cost_dr = floatval($rs->fields['cost_dr'] * $disc_jaspel) / 100;
      } else
        $cost_dr = $rs->fields['cost_dr'];

      if (floatval($rs->fields['amount_gross_real']) <> 0) {
        $disc_jaspel_gross = floatval(($rs->fields['amount_gross'] / $rs->fields['amount_gross_real']) * 100);
        $jkp = floatval($rs->fields['jkp'] * $disc_jaspel_gross) / 100;
      } else
        $jkp = $rs->fields['jkp'];

//      if($is_asuransi != $rs->fields['is_asuransi'])
			if($first ==1){
        $pelunasan = '<tr><td colspan="9" class="label td_border">'.($is_asuransi == 't' ? $base->getLang('PELUNASAN PERIODE SEBELUMNYA') : $base->getLang('PELUNASAN BULAN INI')).'</td></tr>';
				$first = 2;
			}
      else
        $pelunasan = '';

      //if ($is_rawat != $rs->fields['is_asuransi'].$rs->fields['is_inpatient'])        
			if($is_rawat != $rs->fields['is_inpatient'] || $fgid != $rs->fields['fgname']){
        $typerawat = '<tr><td colspan="9" class="label td_border">'.($rs->fields['is_inpatient'] == 't' ? $base->getLang('RAWAT INAP') : $base->getLang('RAWAT JALAN')).'</td></tr>';
      }else{
        $typerawat = '';
			}

			if($is_asuransitipe != $rs->fields['is_inpatient'].$rs->fields['fgname']){
			$is_asuransitipe = $rs->fields['is_inpatient'].$rs->fields['fgname'];
			$title_kunjungan_lama = $title_kunjungan;
			switch($rs->fields['is_inpatient'])
          {
            case 't': $title_kunjungan = $base->getLang('Total Pasien') .' '. $rs->fields['fgname'] .' '. $base->getLang('Rawat Inap');break;
            case 'f': $title_kunjungan = $base->getLang('Total Pasien') .' '. $rs->fields['fgname'] .' '. $base->getLang('Rawat Jalan');break;
						default: $title_kunjungan = '';break;
          }

				if($nx!=1)
          {
            $subtot ='<tr style="font-weight:bold"><td colspan="7" align="right">'.$title_kunjungan_lama.'</td><td class="sum" align="right">'.$this->format_money($base, $total2).'</td><td class="sum" align="right">'.$this->format_money($base, $total_gross2).'</td></tr><tr><td colspan="9">&nbsp;</td></tr>';
						if($title_kunjungan_lama == 'Total Pasien UMUM Rawat Jalan'){
							$nett_umum_rajal = $total2;
							$gross_umum_rajal = $total_gross2;
						}else if ($title_kunjungan_lama == 'Total Pasien UMUM Rawat Inap'){
							$nett_umum_ranap = $total2;
              $gross_umum_ranap = $total_gross2;
						}else if ($title_kunjungan_lama == 'Total Pasien BPJS Rawat Jalan'){
              $nett_bpjs_rajal = $total2;
              $gross_bpjs_rajal = $total_gross2;
            }else if ($title_kunjungan_lama == 'Total Pasien BPJS Rawat Inap'){
              $nett_bpjs_ranap = $total2;
              $gross_bpjs_ranap = $total_gross2;
            }else if ($title_kunjungan_lama == 'Total Pasien JAMINAN Rawat Jalan'){
              $nett_jaminan_rajal = $total2;
              $gross_jaminan_rajal = $total_gross2;
            }else if ($title_kunjungan_lama == 'Total Pasien JAMINAN Rawat Inap'){
              $nett_jaminan_ranap = $total2;
              $gross_jaminan_ranap = $total_gross2;
            }else if ($title_kunjungan_lama == 'Total Pasien BPJSTK Rawat Jalan'){
              $nett_bpjstk_rajal = $total2;
              $gross_bpjstk_rajal = $total_gross2;
            } else if ($title_kunjungan_lama == 'Total Pasien BPJSTK Rawat Inap'){
              $nett_bpjstk_ranap = $total2;
              $gross_bpjstk_ranap = $total_gross2;
            }else if($title_kunjungan_lama == 'Total Pasien JAMINAN 2025 Rawat Inap'){
              $nett_jaminan25_ranap = $total2;
              $gross_jaminan25_ranap = $total_gross2;
            }else if($title_kunjungan_lama == 'Total Pasien JAMINAN 2025 Rawat Jalan'){
              $nett_jaminan25_rajal = $total2;
              $gross_jaminan25_rajal = $total_gross2;
            }
          }
          $nx++;
          $total2=$total_gross2=0;
					$vno = 1;
			}else{
			 $subtot ='';
			}

			if($fgid != $rs->fields['fgname']){
        $fgname = '<tr><td colspan="9" class="label td_border">'.$rs->fields['fgname'].'</td></tr>';
      }else
        $fgname = '';

      if ($is_verif != $rs->fields['is_asuransi'].$rs->fields['is_inpatient'].$rs->fields['is_verif'])        
        $pelunasan_verif = '<tr><td colspan="9" class="label td_border">'.($rs->fields['is_verif'] == 't' ? $base->getLang('YANG SUDAH DI VERIF DAN SUDAH DIBAYAR') : $base->getLang('YANG SUDAH DI VERIF DAN BELUM DIBAYAR')).'</td></tr>';
      else
        $pelunasan_verif = '';

      $tpl->assignDynamic('row', array(
        'VTGL_AP_DOKTER'  => $d->dbtstamp2stringina($rs->fields['apdate']),
        'VTGL_BILL'       => $d->dbtstamp2stringina($rs->fields['bill_date']),
        'VTGL_TDK'        => $d->dbtstamp2stringina($rs->fields['tanggal_input']),
        'VNO'             => $vno,
        'VNO_RM'          => $rs->fields['mrno'],
        'VNAMA_PASIEN'    => $rs->fields['name_real'],
        'VNO_REG'         => $rs->fields['no_reg'],
        'VPEN'            => $rs->fields['ifirm_name'],
        'VTINDAKAN'       => $rs->fields['description'],
        'VKELAS'          => $rs->fields['kelas'],
        'VQTY'            => $rs->fields['qty'],
				'SUBTOT'				  => $subtot,
        'VGROSS'          => $this->format_money($base, $jkp),
				'VSALESRS'        => $this->format_money($base, $jkp - $cost_dr),
        'VJUMLAH'         => $this->format_money($base, $cost_dr),
        'PELUNASAN'       => $pelunasan,
        'TYPERAWAT'       => $typerawat,
				'FGNAME'					=> $fgname,
        'DISP_REKAP'      => ($is_rekap == 'yes') ? 'display:none;' : '',
          'DISP_REKAP2'     => ($is_rekap == 'no') ? 'display:none;' : '',
        'PELUNASAN_VERIF' => $pelunasan_verif,
        'VTB'             => ($rs->fields['cc'] > 0) ? 'c' : '',
      ));

      $is_asuransi = $rs->fields['is_asuransi'];
      //$is_rawat = $rs->fields['is_asuransi'].$rs->fields['is_inpatient'];
			$is_rawat = $rs->fields['is_inpatient'];
			$fgid = $rs->fields['fgname'];
      $is_verif = $rs->fields['is_asuransi'].$rs->fields['is_inpatient'].$rs->fields['is_verif'];
      $total_cc += ($rs->fields['cc'] > 0) ? $cost_dr : 0;
      $total_gross += $jkp;
      $total_gross2 += $jkp;
      $total += $cost_dr;
      $total2 += $cost_dr;
      $vno ++;

      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }

		 $title_kunjungan_lama = $title_kunjungan;
		  $subtot ='<tr style="font-weight:bold"><td colspan="7" align="right">'.$title_kunjungan_lama.'</td><td class="sum" align="right">'.$this->format_money($base, $total2).'</td><td class="sum" align="right">'.$this->format_money($base, $total_gross2).'</td></tr><tr><td colspan="9">&nbsp;</td></tr>';
            if($title_kunjungan_lama == 'Total Pasien UMUM Rawat Jalan'){
              $nett_umum_rajal = $total2;
              $gross_umum_rajal = $total_gross2;
            }else if ($title_kunjungan_lama == 'Total Pasien UMUM Rawat Inap'){
              $nett_umum_ranap = $total2;
              $gross_umum_ranap = $total_gross2;
            }else if ($title_kunjungan_lama == 'Total Pasien BPJS Rawat Jalan'){
              $nett_bpjs_rajal = $total2;
              $gross_bpjs_rajal = $total_gross2;
            }else if ($title_kunjungan_lama == 'Total Pasien BPJS Rawat Inap'){
              $nett_bpjs_ranap = $total2;
              $gross_bpjs_ranap = $total_gross2;
            }else if ($title_kunjungan_lama == 'Total Pasien JAMINAN Rawat Jalan'){
              $nett_jaminan_rajal = $total2;
              $gross_jaminan_rajal = $total_gross2;
            }else if ($title_kunjungan_lama == 'Total Pasien JAMINAN Rawat Inap'){
              $nett_jaminan_ranap = $total2;
              $gross_jaminan_ranap = $total_gross2;
            }else if ($title_kunjungan_lama == 'Total Pasien BPJSTK Rawat Jalan'){
              $nett_bpjstk_rajal = $total2;
              $gross_bpjstk_rajal = $total_gross2;
            } else if ($title_kunjungan_lama == 'Total Pasien BPJSTK Rawat Inap'){
              $nett_bpjstk_ranap = $total2;
              $gross_bpjstk_ranap = $total_gross2;
            }else if($title_kunjungan_lama == 'Total Pasien JAMINAN 2025 Rawat Inap'){
              $nett_jaminan25_ranap = $total2;
              $gross_jaminan25_ranap = $total_gross2;
            }else if($title_kunjungan_lama == 'Total Pasien JAMINAN 2025 Rawat Jalan'){
              $nett_jaminan25_rajal = $total2;
              $gross_jaminan25_rajal = $total_gross2;
            }


		 $tpl->assign(array(
        'SUBTOT_LAST' => '<tr style="font-weight:bold"><td colspan="7" class="sum td_border" align="right" >'.$title_kunjungan.'</td><td class="sum" align="right">'. $this->format_money($base, $total2).'</td><td class="sum" align="right">'.$this->format_money($base, $total_gross2).'</td></tr>',
				'gross_jaminan_rajal'=> $this->format_money($base, $gross_jaminan_rajal + $gross_bpjstk_rajal + $gross_jaminan25_rajal),
				'nett_jaminan_rajal'=> $this->format_money($base, $nett_jaminan_rajal + $nett_bpjstk_rajal + $nett_jaminan25_rajal),
				'gross_jaminan_ranap'=> $this->format_money($base, $gross_jaminan_ranap + $gross_jaminan25_ranap),
        'nett_jaminan_ranap'=> $this->format_money($base, $nett_jaminan_ranap + $nett_jaminan25_ranap),
				'gross_umum_rajal'=> $this->format_money($base, $gross_umum_rajal),
        'nett_umum_rajal'=> $this->format_money($base, $nett_umum_rajal),
        'gross_umum_ranap'=> $this->format_money($base, $gross_umum_ranap),
        'nett_umum_ranap'=> $this->format_money($base, $nett_umum_ranap),
				'gross_bpjs_rajal'=> $this->format_money($base, $gross_bpjs_rajal),
        'nett_bpjs_rajal'=> $this->format_money($base, $nett_bpjs_rajal),
        'gross_bpjs_ranap'=> $this->format_money($base, $gross_bpjs_ranap),
        'nett_bpjs_ranap'=> $this->format_money($base, $nett_bpjs_ranap),
				'tot_gross'=> $this->format_money($base, $gross_bpjs_ranap + $gross_bpjs_rajal + $gross_umum_ranap + $gross_umum_rajal + $gross_jaminan_ranap +  $gross_jaminan_rajal + $gross_bpjstk_rajal + $gross_bpjstk_ranap  + $gross_jaminan25_ranap + $gross_jaminan25_rajal),
				'tot_nett'=>$this->format_money($base, $nett_bpjs_ranap + $nett_bpjs_rajal + $nett_umum_ranap + $nett_umum_rajal + $nett_jaminan_ranap  + $nett_jaminan_rajal + $nett_bpjstk_rajal + $nett_bpjstk_ranap + $nett_jaminan25_ranap + $nett_jaminan25_rajal),
      ));

    #add/less
    $sql = "SELECT ref_id, debet, credit, cbdnote, coaid, cbid_type FROM cashbank_inoutdetail WHERE cbiid = $cbiid AND ref_id < 0 AND cbid_type IN (1, 2)";
    $rs_min = $base->dbQuery($sql);

    if ($rs_min->EOF) {
      $tpl->assign('row_addlessap', '');
      $tpl->assign('row_addless', '');
    } else {
      $nref = 0;
      $tot_db_ap = $tot_cr_ap = 0;
      while (!$rs_min->EOF) {
        //if($cbiid == 0) $rs_min->fields['ref_id'] = --$nref;
        if ($rs_min->fields['cbid_type'] == 1) {
          $tot_db += $rs_min->fields['debet'];
          $tot_cr += $rs_min->fields['credit'];
          $db_cr = ($rs_min->fields['debet'] == 0) ? $rs_min->fields['credit'] : $rs_min->fields['debet'];

          $tpl->assignDynamic('row_addless', array(
            'keterangan'  => $rs_min->fields['cbdnote'],
            'db/cr'       => ($rs_min->fields['debet'] == 0) ? 'Cr' : 'D',
            'VADD_LESS'   => $this->format_money($base, $db_cr),
          ));

          $tpl->parseConcatDynamic('row_addless');
        } else { #add/less AP
          $tot_db_ap += $rs_min->fields['debet'];
          $tot_cr_ap += $rs_min->fields['credit'];
          $db_cr_ap = ($rs_min->fields['debet'] == 0) ? $rs_min->fields['credit'] : $rs_min->fields['debet'];

          $tpl->assignDynamic('row_addlessap', array(
            'keterangan'    => $rs_min->fields['cbdnote'],
            'db/cr'         => ($rs_min->fields['debet'] == 0) ? 'Cr' : 'D',
            'VADD_LESS_AP'  => $this->format_money($base, $db_cr_ap),
          ));

          $tpl->parseConcatDynamic('row_addlessap');
        }

        $rs_min->moveNext();
      }
    }

    if ($tot_cr == 0 && $tot_db == 0)
      $tpl->assign('row_addless', '');

    if ($tot_cr_ap == 0 && $tot_db_ap == 0)
      $tpl->assign('row_addlessap', '');

    /*
    $coaid_pot_cc = $base->dbGetOne("SELECT b.coaid FROM global_setup a, gl_coa b WHERE b.coacode = a.setup_value AND setup_name = 'potongan_cc'");
    if ($cbiid != 0)
      $tot_pot_cc = $base->dbGetOne("SELECT credit FROM cashbank_inoutdetail WHERE cbiid = ".$cbiid." AND coaid = ".$coaid_pot_cc." AND cbid_type = 3");
    */

    /*
    $coaid_keskar = $base->dbGetOne("SELECT b.coaid FROM global_setup a, gl_coa b WHERE b.coacode = a.setup_value AND setup_name = 'potongan_rs'");
    if ($cbiid != 0)
      $tot_keskar = $base->dbGetOne("SELECT COALESCE(credit, 0) AS credit FROM cashbank_inoutdetail WHERE cbiid = ".$cbiid." AND coaid = ".$coaid_keskar." AND cbid_type = 5");
    */
    $tot_keskar = 0;

    //$pph21 = $base->dbGetOne("SELECT pph FROM cashbank_inout WHERE cbiid = ".$cbiid);
    $doc_name = $base->dbGetOne("SELECT name_real FROM person WHERE pid = ".$doc_id);
    $bayar_hutang = $tot_bayar_hutang = $base->dbGetOne("SELECT credit FROM cashbank_inoutdetail WHERE cbiid = ".$cbiid." AND ref_id = ".$doc_id." AND cbdnote LIKE 'Pembayaran Hutang Pasien Dijamin Dokter%'");
    $bayar_tunai = $tot_bayar_tunai = $base->dbGetOne("SELECT credit FROM cashbank_inoutdetail WHERE cbiid = ".$cbiid." AND ref_id = ".$doc_id." AND cbdnote LIKE 'Settlement Pengambilan tunai dokter%'");
    $pot_rajal = $base->dbGetOne("SELECT credit FROM cashbank_inoutdetail WHERE cbid_type = 21 AND cbiid = ".$cbiid);
    $pot_ranap = $base->dbGetOne("SELECT credit FROM cashbank_inoutdetail WHERE cbid_type = 22 AND cbiid = ".$cbiid);
    $pot_dokter_tetap = $base->dbGetOne("SELECT credit FROM cashbank_inoutdetail WHERE cbid_type = 23 AND cbiid = ".$cbiid);
    //$gi = $base->dbGetOne("SELECT  COALESCE(guarantee_income, 0) FROM cashbank_inout WHERE cbiid = ".$cbiid);

    // total kartu kredit
    $vcc = $total_cc;

    $tpl->assign(array(
      'TANGGAL'               => $base->getLang('Tanggal Cetak'),
      'NAMA_PASIEN'           => $base->getLang('Nama Pasien'),
      'NO_REG'                => $base->getLang('No. Reg'),
      'JUMLAH'                => $base->getLang('Jumlah'),
      'SUBTOTAL_AP'           => $base->getLang('Sub Total A/P'),
      'PPH21'                 => $base->getLang('Pajak Penghasilan (PPh 21)'),
      'POT_CC'                => $base->getLang('Potongan Kartu Kredit(2%)'),
      'KESKAR'                => $base->getLang('Potongan Rumah Sakit(10%)'),
      'TOTAL_RECEIVE'         => strtoupper($base->getLang('Total yang diterima')),
      'VSUB_TOTAL_GROSS'      => $this->format_money($base, $total_gross),
      'VSUB_TOTAL_RS'         => $this->format_money($base, $total_gross - $total),
      'VSUB_TOTAL_AP'         => $this->format_money($base, $total),
      'VPPH21'                => $this->format_money($base, $pph21),
      'VPOT_CC'               => $this->format_money($base, $tot_pot_cc),
      'VKESKAR'               => ($tot_keskar > 0 ) ? "(" . $this->format_money($base, $tot_keskar) . ")" : 0 ,
      'VTOTAL_RECEIVE'        => $this->format_money($base, ($total - $pph21 - $bayar_hutang - $bayar_tunai - $tot_pot_cc - $tot_keskar + $tot_db_ap - $tot_cr_ap + $tot_db - $tot_cr - $pot_rajal - $pot_ranap - $pot_dokter_tetap+$gi)),
      'VNAMA_DOCTOR'          => $doc_name,
      'NAMA_DOCTOR'           => $base->getLang('Nama Dokter'),
      'VTANGGAL'              => $d->isodate2string(date('Y-m-d')),
      'HUTANG_DR'             => $base->getLang('Pembayaran hutang pasien dijamin dokter'),
      'HUTANG_PASIEN'         => $base->getLang('Hutang pasien dijamin dokter'),
      'VHUTANG_DR'            => $this->format_money($base, $bayar_hutang),
      'VHUTANG_PASIEN'        => $this->format_money($base, $bayar_hutang),
      'TUNAI_DR'	      => $base->getLang('Pembayaran Pengambilan Tunai Dokter'),
      'VTUNAI_DR'	      => $this->format_money($base, $bayar_tunai),
      'SUB_TOTAL_ADDLESSAP'   => $base->getLang('Sub Total Add/Less A/P'),
      'SUB_TOTAL_ADDLESS'     => $base->getLang('Sub Total Add/Less'),
      'VSUB_TOTAL_ADDLESSAP'  => $this->format_money($base, $tot_db_ap - $tot_cr_ap),
      'VGI'                   => $this->format_money($base, $gi),
      'VSUB_TOTAL_ADDLESS'    => $this->format_money($base, $tot_db - $tot_cr),
      'TOTAL A/P'             => $base->getlang('Total A/P'),
      'VTOTAL_AP'             => $this->format_money($base, $total + $tot_db_ap - $tot_cr_ap + $gi),
      'TGL_AP_DOKTER'         => $base->getlang('Tanggal AP Dokter'),
      'NO'                    => $base->getlang('No'),
      'TGL_BILL'              => $base->getlang('Tanggal Bill'),
      'TGL_TDK'               => $base->getlang('Tanggal Tindakan'),
      'NO_RM'                 => $base->getlang('No. RM'),
      'KELAS'                 => $base->getlang('Kelas'),
      'TINDAKAN'              => $base->getlang('Tindakan'),
      'TYPE BAYAR'            => $base->getlang('Type Bayar'),
      'KARTU KREDIT'          => $base->getlang('Kartu Kredit'),
      'VCC'                   => $this->format_money($base, $vcc),
      'PENJAMIN'              => $base->getlang('Penjamin'),
      'TARIFDR'               => $base->getlang('Tarif Dokter'),
      'SUBTOTAL'              => $base->getlang('Subtotal'),
      'POT_RAJAL'             => $this->format_money($base, $pot_rajal),
      'POT_RANAP'             => $this->format_money($base, $pot_ranap),
      'POT_DOKTER_TETAP'      => $this->format_money($base, $pot_dokter_tetap),
    ));

    // start: rincian pajak
    //$total_gross = 0;
    $txt_total_gross = $calpph21 = "";
    /*
    $sqa = "SELECT format_rm(g.pid) AS mrno,h.name_real, g.no_reg,(a.amount_gross - bil.bhp_alat) AS amount_gross
          FROM   ap_medical_service a
          JOIN (
                       SELECT SUM(cost_other_orig+cost_jp_orig) AS bhp_alat, doctor_id, bpid 
                       FROM bill_patient_row a 
                         WHERE a.bpid NOTNULL AND a.doctor_id NOTNULL AND a.cost_dr<>0
                         GROUP BY doctor_id, bpid
                         
                       ) bil ON(bil.bpid=a.bpid AND a.pid=bil.doctor_id)
          
          , cashbank_inoutdetail b, bill_patient f, person h, regpatient g
                  LEFT JOIN insurance_firm penjamin ON(penjamin.ifirm_id=g.ifirm_id)
          WHERE  a.amsid=b.ref_id
          AND b.cbiid={$cbiid} AND b.cbid_type IS NULL
          AND a.bpid=f.bpid AND f.regpid=g.regpid AND g.pid=h.pid       
                ORDER BY f.bpid,a.amount";
    $ra = $base->dbQuery($sqa);
    
    while(!$ra->EOF)
    {
      $txt_total_gross .= '<span style="float:right;"><b>' . $this->format_money($base, $ra->fields['amount_gross']) . '</b></span>(A/P) No.Reg: ' . $ra->fields['no_reg'] . ' - ' . $ra->fields['name_real'] . '('.$ra->fields['mrno'].')<br>';
      $total_gross += $ra->fields['amount_gross'];
      $ra->moveNext();
    }
    */

    $addless_ap = $this->_tot_addless_ap($base, $cbiid);
    $ap_rad = $this->_tot_ap_rad($base, $cbiid, $doc_id);
    $ap_lab = $this->_tot_ap_lab($base, $cbiid, $doc_id);
    $ap_med = $this->_tot_ap_med($base, $cbiid, $doc_id);

    $txt_total_gross .= '<span style="float:right;"><b>' . $this->format_money($base, $total_gross) . '</b></span>Total Gross <strong>(C)</strong>:<br>';
    $txt_total_gross .= '<span style="float:right;"><b>' . $this->format_money($base, $addless_ap) . '</b></span>Add/Less A/P <strong>(B)</strong>:<br>';
    
    /*$txt_total_gross .= '<span style="float:right;"><b>' . $this->format_money($base, $ap_rad) . '</b></span>Outstanding Radiologi:<br>';
    $txt_total_gross .= '<span style="float:right;"><b>' . $this->format_money($base, $ap_lab) . '</b></span>Outstanding Laboratorium:<br>';
    $txt_total_gross .= '<span style="float:right;"><b>' . $this->format_money($base, $ap_med) . '</b></span>Outstanding Medical Equipment:<br>';*/

    $total_addless_ap = $addless_ap + $ap_rad + $ap_lab + $ap_med;
    $total_gross += $total_addless_ap;
    #$base->db->debug = true;
    //$tahun_pajak = $base->dbGetOne("SELECT tahun_pajak FROM cashbank_inout WHERE cbiid=$cbiid");

    //$tgl_payment = $base->dbGetOne("SELECT cbidate FROM cashbank_inout WHERE cbiid = ".$cbiid);
    //$tgl_payment = date('d-m-Y', strtotime($tgl_payment));

    /*
    $sqb = "SELECT SUM(a.pph) AS pph, SUM(b.cbid_amount) AS cbid_amount
            FROM cashbank_inout a
            JOIN (SELECT cbiid, SUM(COALESCE(cbid_amount, 0)) AS cbid_amount
              FROM (SELECT cbiid, c.amount_gross AS cbid_amount 
                FROM cashbank_inoutdetail b, ap_medical_service c
                WHERE b.ref_id = c.amsid AND b.cbid_type IS NULL
                UNION ALL
                SELECT cbiid, (COALESCE(debet, 0) - COALESCE(credit, 0)) AS cbid_amount
                FROM cashbank_inoutdetail
                WHERE ref_id IN (-1, -2, -3, -4, -5,-6,-7,-8,-9,-10) AND cbid_type = 2
                UNION ALL
                SELECT cbiid, COALESCE(guarantee_income,0) - COALESCE(prev_payment,0) - COALESCE(pot_gi,0) as cbid_amount
                FROM cashbank_inout a
                WHERE tahun_pajak={$tahun_pajak} AND a.cbitype=4 AND a.ref_id={$doc_id} AND a.cbistatus<>1 AND a.cbiid <> $cbiid
                ) ax
              GROUP BY cbiid) b ON (a.cbiid = b.cbiid)
            WHERE a.cbitype = 4 AND a.ref_id = $doc_id AND a.cbistatus = 4 AND a.tahun_pajak = ".$tahun_pajak." AND a.cbiid <> $cbiid";
    */
		$addsql_filter  = '';

    if($tahun_pajak >= 2024)
      $addsql_filter .= " AND a.bulan_pajak = $bulan_pajak ";

    $sqb = "SELECT SUM(a.pph) AS pph, SUM(b.cbid_amount) AS cbid_amount
            FROM cashbank_inout a
            JOIN (
              SELECT cbiid, (CASE WHEN SUM(COALESCE(cbid_amount, 0)) > MAX(guarantee_fee) THEN SUM(COALESCE(cbid_amount, 0)) ELSE MAX(guarantee_fee) END) AS cbid_amount
              FROM (
                SELECT a.cbiid, c.amount_gross AS cbid_amount, (CASE WHEN COALESCE(a.guarantee_income, 0) > 0 THEN COALESCE(a.dasar_gi, 0) ELSE 0 END) AS guarantee_fee
                FROM cashbank_inout a
                LEFT JOIN cashbank_inoutdetail b ON a.cbiid = b.cbiid AND b.cbid_type IS NULL
                LEFT JOIN ap_medical_service c ON b.ref_id = c.amsid
                WHERE a.ref_id = $doc_id

                UNION ALL

                SELECT a.cbiid, (COALESCE(a.debet, 0) - COALESCE(a.credit, 0)) AS cbid_amount, 0 AS guarantee_fee
                FROM cashbank_inoutdetail a, cashbank_inout b
                WHERE a.ref_id IN (-1, -2, -3, -4, -5, -7, -8, -9, -10) AND a.cbid_type IN (2, 7) AND b.cbiid = a.cbiid AND b.ref_id = $doc_id AND b.cbitype = 4
                ) ax
              GROUP BY cbiid
              ) b ON a.cbiid = b.cbiid
            WHERE a.cbitype = 4 AND a.cbistatus = 4
              AND a.ref_id = $doc_id
              AND DATE(a.cbidate) <= '$tgl_payment'
              AND a.tahun_pajak = $tahun_pajak
							".$addsql_filter."
              AND a.cbiid <> ".$cbiid;
    $rb = $base->dbQuery($sqb);

    //opening balance gross income dan pph21
    //$opbal = unserialize($base->dbGetOne("SELECT history FROM emp WHERE pid = ".$doc_id));
    //if (!is_array($opbal)) $opbal = array();

    // $gross_addless_prev = $base->dbGetOne("SELECT SUM(gross_addless) FROM cashbank_inout WHERE ref_id = $doc_id AND cbiid <> $cbiid AND DATE_PART('year', paydate) = ".date('Y'));
    //$gross_addless_prev = $base->dbGetOne("SELECT SUM(gross_addless) FROM cashbank_inout WHERE ref_id = $doc_id AND DATE(cbidate) <= '$tgl_payment' AND tahun_pajak = $tahun_pajak AND cbiid <> ".$cbiid);
		$gross_addless_prev = $base->dbGetOne("SELECT SUM(gross_addless) FROM cashbank_inout a
                                            WHERE ref_id = $doc_id AND DATE(cbidate) <= '$tgl_payment' AND tahun_pajak = $tahun_pajak
                                                  ".$addsql_filter."
                                                  AND cbiid <> ".$cbiid);

//    $sql = "SELECT DATE_PART('year', cbidate) AS thn FROM cashbank_inout WHERE cbiid = ".$cbiid;
//    $thn = $base->dbGetOne($sql);
		$gross_addless_ap = $base->dbGetOne("SELECT gross_addless FROM cashbank_inout WHERE cbiid = ".$cbiid);
    $txt_total_gross .= '<span style="float:right;"><b>'.$this->format_money($base, $gross_addless_ap) . '</b></span>Gross Add/Less A/P:<br>';
    $total_gross += $gross_addless_ap;
		
		if($tahun_pajak < 2024)
    {
      //opening balance gross income dan pph21
      $opbal = unserialize($base->dbGetOne("SELECT history FROM emp WHERE pid = ".$doc_id));
      if (!is_array($opbal)) $opbal = array();


      $sql = "SELECT DATE_PART('year', cbidate) AS thn FROM cashbank_inout WHERE cbiid = ".$cbiid;
      $thn = $base->dbGetOne($sql);

      $opbal_gross = $opbal[$tahun_pajak]['gross'];
      $opbal_tax = $opbal[$tahun_pajak]['tax'];
      $prev_tax_payment = $rb->fields['pph'] + $opbal_tax;

      $txt_total_gross .= '<span style="float:right;"><b>'.$this->format_money($base, $rb->fields['cbid_amount'] + $gross_addless_prev) . '</b></span>Previous Total Gross Income:<br>';
      $txt_total_gross .= '<span style="float:right;"><b>'.$this->format_money($base, $opbal_gross) . '</b></span>Gross Income Opening Balance:<br>';
    }
    else
    {
      $txt_total_gross .= '<span style="float:right;"><b>'.$this->format_money($base, $rb->fields['cbid_amount'] + $gross_addless_prev) . '</b></span>Paid Gross Income ('.$this->bulan[$bulan_pajak].')<br>';
      $prev_tax_payment = $rb->fields['pph'];
    }
		
    $total_gross += ($rb->fields['cbid_amount'] + $opbal_gross + $gross_addless_prev);
		$total_gross += $gi;

    $cek_npwp = $base->dbGetOne('SELECT npwp FROM emp WHERE pid='.$doc_id);
    $txt_total_gross .= "<hr>";
    $taxable_income = 0.5 * $total_gross; //penghasilan kena pajak = 50%*gross income
    $calpph21 .= "50% * ". $this->format_money($base, $total_gross) ." = ". $this->format_money($base, $taxable_income) ." <br>";
    $tax = 0;

		if($tahun_pajak < 2022)
    {
      // UU LAMA
      $tax_calc = array(
        500000000 => 0.3,
        250000000 => 0.25,
        50000000  => 0.15,
        0         => 0.05
      );
    }
    else
    {
      // RUU BARU, tapi sudah ada email resmi dari client ke teramedik walaupun masih RUU
      $tax_calc = array(
        5000000000 => 0.35,
        500000000  => 0.3,
        250000000  => 0.25,
        60000000   => 0.15,
        0          => 0.05
      );
    }    

    do {
      foreach ($tax_calc as $k => $v) {
        if ($taxable_income > $k) {
          $amount = ($taxable_income - $k);
          $mytax = $v * $amount;
          $tax += $v * $amount;

          $calpph21 .= "". $this->format_money($base, $taxable_income) ." - ". $this->format_money($base, $k) ." = ". $this->format_money($base, $amount) ." <br>";
          $calpph21 .= ($v*100) . "% * ". $this->format_money($base, $amount) ." = ". $this->format_money($base, $mytax) ." <br>";
          break;
        }
      }

      $taxable_income -= $amount;
    } while ($taxable_income > 0);

    if ($cek_npwp == '') {
      $calpph21 .= "". $this->format_money($base, $tax) ." * <b style=\"color:#f00;\">120%</b> = ". $this->format_money($base, ($tax*1.2)) ." <br>";
      $tax = $tax * 1.2;
    }

		if($tahun_pajak < 2024)
    {
      $calpph21 .= "{$this->format_money($base, $tax)} - {$this->format_money($base, $prev_tax_payment)} = ".$this->format_money($base, ($tax - $prev_tax_payment))." <br>";
      $tax -= $prev_tax_payment;
    }
    else
    {
      $calpph21 .= "Total PPh 21 (".$this->bulan[$bulan_pajak].") = ".$this->format_money($base, $tax)." <br>";
      $calpph21 .= "Paid PPh 21 (".$this->bulan[$bulan_pajak].") = ".$this->format_money($base, $prev_tax_payment)." <br>";
      $calpph21 .= "Current PPh 21 = ".$this->format_money($base, $tax - $prev_tax_payment);
    }

    $tpl->assign(array(
      'RINCIAN'                             => $base->getLang('Rincian Pajak Penghasilan (PPh 21)'),
      'Current Total Gross Income'          => $base->getLang('Current Total Gross Income'),
      'Previous Total Income Tax 21'        => $base->getLang('Previous Total Income Tax 21'),
      'NPWP (Tersedia/Tidak Tersedia)'      => $base->getLang('NPWP (Tersedia / Tidak Tersedia)'),
      'Tidak Tersedia berarti naik'         => $base->getLang('Tidak Tersedia Berarti Naik'),
      'PPh21 calculation'                   => $base->getLang('PPh21 Calculation'),
      'Rincian Pajak Penghasilan (PPh 21)'  => $base->getLang('Rincian Pajak Penghasilan (PPh 21)'),
      'CURRGROSS'                           => $txt_total_gross.'<span style="text-align:right"><b>'. $this->format_money($base, $total_gross) .'</b></span>',
      'VPREVTAX21'                          => $this->format_money($base, $prev_tax_payment),
      'VDOCNPWP'                            => $cek_npwp ? "Tersedia" : "Tidak Tersedia",
      'VCALPPh21'                           => $calpph21,
			'DISP2023'                            => $tahun_pajak < 2024 ? '' : 'none',
    ));
    // end: rincian pajak

    //header
    $vlogo = $base->dbgetone("SELECT data FROM configs WHERE confname = 'logo_print'");
    $vcompanyname = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_name'");
    $vcompanyaddress = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_address'");
    $vcompanyphone = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_phone'");
    $vcompanyfax = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_fax'");
    $vcompanycity = $base->dbgetone("SELECT data FROM configs WHERE confname = 'city'");
    $vcompanyprovinsi = $base->dbgetone("SELECT data FROM configs WHERE confname = 'provinsi'");
    $vcompanynpwp = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_npwp'");

    $tpl->assign(array(
      'VLOGO'     => $vlogo,
      'VCOMPANY'  => $vcompanyname,
      'VADDRESS'  => $vcompanyaddress,
      'VPHONE'    => $vcompanyphone,
      'VFAX'      => $vcompanyfax,
      'VCITY'     => $vcompanycity,
      'VPROV'     => $vcompanyprovinsi,
      'VNPWP'     => $vcompanynpwp,
    ));

    $this->tpl = $tpl;
  } /*}}}*/

  function sub_print_payment_ap_doctor_new_26mei2018 ($base) /*{{{*/
  {
    //if ($this->S['userdata']->pid == 1) $base->db->debug = true;

    $tpl = $base->_get_tpl('print_payment_ap_doctor_new.html');

    $d = New DateParse;
    $tpl->defineDynamicBlock(array('row', 'row_addlessap', 'row_addless'));
    $doc_id = $this->get_var('doc_id', 0);
    $cbiid = $this->get_var('cbiid', 0);

    $sql_ket = "SELECT payket, paycode, paydate, paytype, no_rek FROM cashbank_inout WHERE cbiid = ".$cbiid;
    $rs_ket = $base->dbquery($sql_ket);

    $tpl->assign(array(
      'CARA_BAYAR'  => $base->getlang("Cara Pembayaran"),
      'NO_PAY'      => $base->getlang("No Pembayaran"),
      'NOREK'       => $base->getlang("Nomor Rekening"),
      'TGL_BAYAR'   => $base->getlang("Tanggal Pembayaran"),
      'KETERANGAN'  => $base->getlang("Keterangan"),
      'VCARA_BAYAR' => ($rs_ket->fields['paytype'] == 3) ? 'Transfer' : 'Lainnya',
      'VNO_PAY'     => $rs_ket->fields['paycode'],
      'VTGL_BAYAR'  => $d->dbtstamp2string($rs_ket->fields['paydate']),
      'VNOREK'      => $rs_ket->fields['no_rek'],
      'VKETERANGAN' => $rs_ket->fields['payket'],
    ));

    if ($cbiid == 0) {
      $sql = "SELECT f.bill_date, a.*, f.bill_type || '-' || f.bill_no AS billno, format_rm(g.pid) AS mrno, h.name_real, i.ifirm_name
              FROM ap_medical_service a, bill_patient f, regpatient g
              LEFT JOIN insurance_firm i ON (g.ifirm_id = i.ifirm_id), person h
              WHERE a.pid = $doc_id AND a.status = 0 AND a.amount_paid < a.amount AND a.bpid = f.bpid AND f.regpid = g.regpid AND g.pid = h.pid
              ORDER BY f.bpid, a.amount";
    } else {
      $sql = "SELECT f.bill_date, a.*, b.debet, f.bill_type || '-' || f.bill_no AS billno, format_rm(g.pid) AS mrno, h.name_real, g.no_reg,
                (a.amount_gross) AS myamount_gross, i.ifirm_name, (CASE WHEN g.ifirm_id > 0 THEN 't' ELSE 'f' END) as is_asuransi, g.is_inpatient,
                (SELECT x.bpayid FROM bill_patient_payment x WHERE x.bpid = a.bpid AND x.pay_type = 2 AND x.cc_status_done <> '2' LIMIT 1) AS cc,
                bil.tanggal_input, bil.cost_dr, bil.description, bil.jkp, (CASE WHEN g.current_bed_nr IS NULL THEN 'RAWAT JALAN' ELSE j.class_name END) AS kelas
                ,(CASE WHEN a.status > 0 THEN 't' ELSE 'f' END) as is_verif
              FROM ap_medical_service a
              JOIN (SELECT SUM(CASE WHEN a.is_gross_net = 't' THEN sales_rs ELSE 0 END) AS bhp_alat, doctor_id, bpid,
                  DATE(input_date) AS tanggal_input, a.description,
                    SUM(CASE WHEN a.is_gross_net = 't' THEN
                      a.cost_dr
                    ELSE
                      (COALESCE(a.cost_dr, 0) + COALESCE(a.cost_jp, 0) + COALESCE(a.cost_other, 0) + COALESCE(a.sales_rs, 0) - COALESCE(a.sales_bahp, 0) - COALESCE(a.cost_jp, 0) - COALESCE(a.cost_other, 0))
                    END) AS jkp, cost_dr
                FROM bill_patient_row a
                WHERE a.bpid NOTNULL AND a.doctor_id NOTNULL AND a.cost_dr <> 0
                GROUP BY doctor_id, bpid, input_date, cost_dr, a.description
                ORDER BY bpid, input_date, a.description) bil ON (bil.bpid = a.bpid AND a.pid = bil.doctor_id), cashbank_inoutdetail b, bill_patient f, regpatient g
              LEFT JOIN insurance_firm i ON (g.ifirm_id = i.ifirm_id)
              LEFT JOIN vhotel_allbed j ON (g.current_bed_nr = j.hbid), person h
              WHERE a.amsid = b.ref_id AND b.cbiid = ".$cbiid." AND b.cbid_type IS NULL AND a.bpid = f.bpid AND f.regpid = g.regpid AND g.pid = h.pid
              ORDER BY (CASE WHEN g.ifirm_id > 0 THEN 't' ELSE 'f' END) DESC, g.is_inpatient, f.bpid, a.amount";
    }

    $rs  = $base->dbQuery($sql);

    if ($rs->EOF)
      $tpl->assign('row', '');

    $total = 0;
    $vno = 1;
    $total_gross = 0;
    $total_cc = 0;
    $is_asuransi = $is_rawat = $is_verif = "";
    while (!$rs->EOF) {
      if (floatval($rs->fields['bpjs_real_amount']) <> 0) {
        $disc_jaspel = floatval(($rs->fields['amount'] / $rs->fields['bpjs_real_amount']) * 100);
        $cost_dr = floatval($rs->fields['cost_dr'] * $disc_jaspel) / 100;
      } else
        $cost_dr = $rs->fields['cost_dr'];

      if (floatval($rs->fields['amount_gross_real']) <> 0) {
        $disc_jaspel_gross = floatval(($rs->fields['amount_gross'] / $rs->fields['amount_gross_real']) * 100);
        $jkp = floatval($rs->fields['jkp'] * $disc_jaspel_gross) / 100;
      } else
        $jkp = $rs->fields['jkp'];

      if($is_asuransi != $rs->fields['is_asuransi'])
        $pelunasan = '<tr><td colspan="9" class="label td_border">'.($is_asuransi == 't' ? $base->getLang('PELUNASAN PERIODE SEBELUMNYA') : $base->getLang('PELUNASAN BULAN INI')).'</td></tr>';
      else
        $pelunasan = '';

      if ($is_rawat != $rs->fields['is_asuransi'].$rs->fields['is_inpatient'])        
        $typerawat = '<tr><td colspan="9" class="label td_border">'.($rs->fields['is_inpatient'] == 't' ? $base->getLang('RAWAT INAP') : $base->getLang('RAWAT JALAN')).'</td></tr>';
      else
        $typerawat = '';

      if ($is_verif != $rs->fields['is_asuransi'].$rs->fields['is_inpatient'].$rs->fields['is_verif'])        
        $pelunasan_verif = '<tr><td colspan="9" class="label td_border">'.($rs->fields['is_verif'] == 't' ? $base->getLang('YANG SUDAH DI VERIF DAN SUDAH DIBAYAR') : $base->getLang('YANG SUDAH DI VERIF DAN BELUM DIBAYAR')).'</td></tr>';
      else
        $pelunasan_verif = '';

      $tpl->assignDynamic('row', array(
        'VTGL_AP_DOKTER'  => $d->dbtstamp2stringina($rs->fields['apdate']),
        'VTGL_BILL'       => $d->dbtstamp2stringina($rs->fields['bill_date']),
        'VTGL_TDK'        => $d->dbtstamp2stringina($rs->fields['tanggal_input']),
        'VNO'             => $vno,
        'VNO_RM'          => $rs->fields['mrno'],
        'VNAMA_PASIEN'    => $rs->fields['name_real'],
        'VNO_REG'         => $rs->fields['no_reg'],
        'VPEN'            => $rs->fields['ifirm_name'],
        'VTINDAKAN'       => $rs->fields['description'],
        'VKELAS'          => $rs->fields['kelas'],
        'VGROSS'          => $this->format_money($base, $jkp),
  'VSALESRS'        => $this->format_money($base, $jkp - $cost_dr),
        'VJUMLAH'         => $this->format_money($base, $cost_dr),
        'PELUNASAN'       => $pelunasan,
        'TYPERAWAT'       => $typerawat,
        'PELUNASAN_VERIF'       => $pelunasan_verif,
        'VTB'             => ($rs->fields['cc'] > 0) ? 'c' : '',
      ));

      $is_asuransi = $rs->fields['is_asuransi'];
      $is_rawat = $rs->fields['is_asuransi'].$rs->fields['is_inpatient'];
      $total_cc += ($rs->fields['cc'] > 0) ? $cost_dr : 0;
      $total_gross += $jkp;
      $total += $cost_dr;
      $vno ++;

      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }

    #add/less
    $sql = "SELECT ref_id, debet, credit, cbdnote, coaid, cbid_type FROM cashbank_inoutdetail WHERE cbiid = $cbiid AND ref_id < 0 AND cbid_type IN (1, 2)";
    $rs_min = $base->dbQuery($sql);

    if ($rs_min->EOF) {
      $tpl->assign('row_addlessap', '');
      $tpl->assign('row_addless', '');
    } else {
      $nref = 0;
      $tot_db_ap = $tot_cr_ap = 0;
      while (!$rs_min->EOF) {
        //if($cbiid == 0) $rs_min->fields['ref_id'] = --$nref;
        if ($rs_min->fields['cbid_type'] == 1) {
          $tot_db += $rs_min->fields['debet'];
          $tot_cr += $rs_min->fields['credit'];
          $db_cr = ($rs_min->fields['debet'] == 0) ? $rs_min->fields['credit'] : $rs_min->fields['debet'];

          $tpl->assignDynamic('row_addless', array(
            'keterangan'  => $rs_min->fields['cbdnote'],
            'db/cr'       => ($rs_min->fields['debet'] == 0) ? 'Cr' : 'D',
            'VADD_LESS'   => $this->format_money($base, $db_cr),
          ));

          $tpl->parseConcatDynamic('row_addless');
        } else { #add/less AP
          $tot_db_ap += $rs_min->fields['debet'];
          $tot_cr_ap += $rs_min->fields['credit'];
          $db_cr_ap = ($rs_min->fields['debet'] == 0) ? $rs_min->fields['credit'] : $rs_min->fields['debet'];

          $tpl->assignDynamic('row_addlessap', array(
            'keterangan'    => $rs_min->fields['cbdnote'],
            'db/cr'         => ($rs_min->fields['debet'] == 0) ? 'Cr' : 'D',
            'VADD_LESS_AP'  => $this->format_money($base, $db_cr_ap),
          ));

          $tpl->parseConcatDynamic('row_addlessap');
        }

        $rs_min->moveNext();
      }
    }

    if ($tot_cr == 0 && $tot_db == 0)
      $tpl->assign('row_addless', '');

    if ($tot_cr_ap == 0 && $tot_db_ap == 0)
      $tpl->assign('row_addlessap', '');

    /*
    $coaid_pot_cc = $base->dbGetOne("SELECT b.coaid FROM global_setup a, gl_coa b WHERE b.coacode = a.setup_value AND setup_name = 'potongan_cc'");
    if ($cbiid != 0)
      $tot_pot_cc = $base->dbGetOne("SELECT credit FROM cashbank_inoutdetail WHERE cbiid = ".$cbiid." AND coaid = ".$coaid_pot_cc." AND cbid_type = 3");
    */

    $coaid_keskar = $base->dbGetOne("SELECT b.coaid FROM global_setup a, gl_coa b WHERE b.coacode = a.setup_value AND setup_name = 'potongan_rs'");
    if ($cbiid != 0)
      $tot_keskar = $base->dbGetOne("SELECT COALESCE(credit, 0) AS credit FROM cashbank_inoutdetail WHERE cbiid = ".$cbiid." AND coaid = ".$coaid_keskar." AND cbid_type = 5");

    $pph21 = $base->dbGetOne("SELECT pph FROM cashbank_inout WHERE cbiid = ".$cbiid);
    $doc_name = $base->dbGetOne("SELECT name_real FROM person WHERE pid = ".$doc_id);
    $bayar_hutang = $tot_bayar_hutang = $base->dbGetOne("SELECT credit FROM cashbank_inoutdetail WHERE cbiid = ".$cbiid." AND ref_id = ".$doc_id." AND cbdnote LIKE 'Pembayaran Hutang Pasien Dijamin Dokter%'");
    $pot_rajal = $base->dbGetOne("SELECT credit FROM cashbank_inoutdetail WHERE cbid_type = 21 AND cbiid = ".$cbiid);
    $pot_ranap = $base->dbGetOne("SELECT credit FROM cashbank_inoutdetail WHERE cbid_type = 22 AND cbiid = ".$cbiid);
    $pot_dokter_tetap = $base->dbGetOne("SELECT credit FROM cashbank_inoutdetail WHERE cbid_type = 23 AND cbiid = ".$cbiid);

    $gi = $base->dbGetOne("SELECT guarantee_income - prev_payment FROM cashbank_inout WHERE cbiid = ".$cbiid);

    // total kartu kredit
    $vcc = $total_cc;

    $tpl->assign(array(
      'TANGGAL'               => $base->getLang('Tanggal Cetak'),
      'NAMA_PASIEN'           => $base->getLang('Nama Pasien'),
      'NO_REG'                => $base->getLang('No. Reg'),
      'JUMLAH'                => $base->getLang('Jumlah'),
      'SUBTOTAL_AP'           => $base->getLang('Sub Total A/P'),
      'PPH21'                 => $base->getLang('Pajak Penghasilan (PPh 21)'),
      'POT_CC'                => $base->getLang('Potongan Kartu Kredit(2%)'),
      'KESKAR'                => $base->getLang('Potongan Rumah Sakit(10%)'),
      'TOTAL_RECEIVE'         => strtoupper($base->getLang('Total yang diterima')),
      'VSUB_TOTAL_GROSS'      => $this->format_money($base, $total_gross),
      'VSUB_TOTAL_RS'         => $this->format_money($base, $total_gross - $total),
      'VSUB_TOTAL_AP'         => $this->format_money($base, $total),
      'VPPH21'                => $this->format_money($base, $pph21),
      'VPOT_CC'               => $this->format_money($base, $tot_pot_cc),
      'VKESKAR'               => ($tot_keskar > 0 ) ? "(" . $this->format_money($base, $tot_keskar) . ")" : 0 ,
      'VTOTAL_RECEIVE'        => $this->format_money($base, ($total - $pph21 - $bayar_hutang - $tot_pot_cc - $tot_keskar + $tot_db_ap - $tot_cr_ap + $tot_db - $tot_cr - $pot_rajal - $pot_ranap - $pot_dokter_tetap)),
      'VNAMA_DOCTOR'          => $doc_name,
      'NAMA_DOCTOR'           => $base->getLang('Nama Dokter'),
      'VTANGGAL'              => $d->isodate2string(date('Y-m-d')),
      'HUTANG_DR'             => $base->getLang('Pembayaran hutang pasien dijamin dokter'),
      'HUTANG_PASIEN'         => $base->getLang('Hutang pasien dijamin dokter'),
      'VHUTANG_DR'            => $this->format_money($base, $bayar_hutang),
      'VHUTANG_PASIEN'        => $this->format_money($base, $bayar_hutang),
      'SUB_TOTAL_ADDLESSAP'   => $base->getLang('Sub Total Add/Less A/P'),
      'SUB_TOTAL_ADDLESS'     => $base->getLang('Sub Total Add/Less'),
      'VSUB_TOTAL_ADDLESSAP'  => $this->format_money($base, $tot_db_ap - $tot_cr_ap),
      'VGI'                   => $this->format_money($base, $gi),
      'VSUB_TOTAL_ADDLESS'    => $this->format_money($base, $tot_db - $tot_cr),
      'TOTAL A/P'             => $base->getlang('Total A/P'),
      'VTOTAL_AP'             => $this->format_money($base, $total + $tot_db_ap - $tot_cr_ap),
      'TGL_AP_DOKTER'         => $base->getlang('Tanggal AP Dokter'),
      'NO'                    => $base->getlang('No'),
      'TGL_BILL'              => $base->getlang('Tanggal Bill'),
      'TGL_TDK'               => $base->getlang('Tanggal Tindakan'),
      'NO_RM'                 => $base->getlang('No. RM'),
      'KELAS'                 => $base->getlang('Kelas'),
      'TINDAKAN'              => $base->getlang('Tindakan'),
      'TYPE BAYAR'            => $base->getlang('Type Bayar'),
      'KARTU KREDIT'          => $base->getlang('Kartu Kredit'),
      'VCC'                   => $this->format_money($base, $vcc),
      'PENJAMIN'              => $base->getlang('Penjamin'),
      'TARIFDR'               => $base->getlang('Tarif Dokter'),
      'SUBTOTAL'              => $base->getlang('Subtotal'),
      'POT_RAJAL'             => $this->format_money($base, $pot_rajal),
      'POT_RANAP'             => $this->format_money($base, $pot_ranap),
      'POT_DOKTER_TETAP'      => $this->format_money($base, $pot_dokter_tetap),
    ));

    // start: rincian pajak
    //$total_gross = 0;
    $txt_total_gross = $calpph21 = "";
    /*
    $sqa = "SELECT format_rm(g.pid) AS mrno,h.name_real, g.no_reg,(a.amount_gross - bil.bhp_alat) AS amount_gross
          FROM   ap_medical_service a
          JOIN (
                       SELECT SUM(cost_other_orig+cost_jp_orig) AS bhp_alat, doctor_id, bpid 
                       FROM bill_patient_row a 
                         WHERE a.bpid NOTNULL AND a.doctor_id NOTNULL AND a.cost_dr<>0
                         GROUP BY doctor_id, bpid
                         
                       ) bil ON(bil.bpid=a.bpid AND a.pid=bil.doctor_id)
          
          , cashbank_inoutdetail b, bill_patient f, person h, regpatient g
                  LEFT JOIN insurance_firm penjamin ON(penjamin.ifirm_id=g.ifirm_id)
          WHERE  a.amsid=b.ref_id
          AND b.cbiid={$cbiid} AND b.cbid_type IS NULL
          AND a.bpid=f.bpid AND f.regpid=g.regpid AND g.pid=h.pid       
                ORDER BY f.bpid,a.amount";
    $ra = $base->dbQuery($sqa);
    
    while(!$ra->EOF)
    {
      $txt_total_gross .= '<span style="float:right;"><b>' . $this->format_money($base, $ra->fields['amount_gross']) . '</b></span>(A/P) No.Reg: ' . $ra->fields['no_reg'] . ' - ' . $ra->fields['name_real'] . '('.$ra->fields['mrno'].')<br>';
      $total_gross += $ra->fields['amount_gross'];
      $ra->moveNext();
    }
    */

    $addless_ap = $this->_tot_addless_ap($base, $cbiid);
    $ap_rad = $this->_tot_ap_rad($base, $cbiid, $doc_id);
    $ap_lab = $this->_tot_ap_lab($base, $cbiid, $doc_id);
    $ap_med = $this->_tot_ap_med($base, $cbiid, $doc_id);

    $txt_total_gross .= '<span style="float:right;"><b>' . $this->format_money($base, $total_gross) . '</b></span>Total Gross <strong>(C)</strong>:<br>';
    $txt_total_gross .= '<span style="float:right;"><b>' . $this->format_money($base, $addless_ap) . '</b></span>Add/Less A/P <strong>(B)</strong>:<br>';
    $txt_total_gross .= '<span style="float:right;"><b>' . $this->format_money($base, $ap_rad) . '</b></span>Outstanding Radiologi:<br>';
    $txt_total_gross .= '<span style="float:right;"><b>' . $this->format_money($base, $ap_lab) . '</b></span>Outstanding Laboratorium:<br>';
    $txt_total_gross .= '<span style="float:right;"><b>' . $this->format_money($base, $ap_med) . '</b></span>Outstanding Medical Equipment:<br>';

    $total_addless_ap = $addless_ap + $ap_rad + $ap_lab + $ap_med;
    $total_gross += $total_addless_ap;

    $sqb = "SELECT SUM(a.pph) AS pph, SUM(b.cbid_amount) AS cbid_amount
            FROM cashbank_inout a
            JOIN (SELECT cbiid, SUM(COALESCE(cbid_amount, 0)) AS cbid_amount
              FROM (SELECT cbiid, c.amount_gross AS cbid_amount 
                FROM cashbank_inoutdetail b, ap_medical_service c
                WHERE b.ref_id = c.amsid AND b.cbid_type IS NULL
                UNION ALL
                SELECT cbiid, (COALESCE(debet, 0) - COALESCE(credit, 0)) AS cbid_amount
                FROM cashbank_inoutdetail
                WHERE ref_id IN (-1, -2, -3, -4, -5) AND cbid_type = 2) ax
              GROUP BY cbiid) b ON (a.cbiid = b.cbiid)
            WHERE a.cbitype = 4 AND a.ref_id = $doc_id AND a.cbistatus = 4 AND DATE_PART('year', paydate) = ".date('Y')." AND a.cbiid <> $cbiid";
    $rb = $base->dbQuery($sqb);

    //opening balance gross income dan pph21
    $opbal = unserialize($base->dbGetOne("SELECT history FROM emp WHERE pid = ".$doc_id));
    if (!is_array($opbal)) $opbal = array();

    $gross_addless_prev = $base->dbGetOne("SELECT SUM(gross_addless) FROM cashbank_inout WHERE ref_id = $doc_id AND cbiid <> $cbiid AND DATE_PART('year', paydate) = ".date('Y'));

    $sql = "SELECT DATE_PART('year', cbidate) AS thn FROM cashbank_inout WHERE cbiid = ".$cbiid;
    $thn = $base->dbGetOne($sql);

    $opbal_gross = $opbal[$thn]['gross'];
    $opbal_tax = $opbal[$thn]['tax'];
    $prev_tax_payment = $rb->fields['pph'] + $opbal_tax;

    $txt_total_gross .= '<span style="float:right;"><b>'.$this->format_money($base, $rb->fields['cbid_amount'] + $gross_addless_prev) . '</b></span>Previous Total Gross Income:<br>';
    $txt_total_gross .= '<span style="float:right;"><b>'.$this->format_money($base, $opbal_gross) . '</b></span>Gross Income Opening Balance:<br>';

    $total_gross += ($rb->fields['cbid_amount'] + $opbal_gross + $gross_addless_prev);

    $gross_addless_ap = $base->dbGetOne("SELECT gross_addless FROM cashbank_inout WHERE cbiid = ".$cbiid);
    $txt_total_gross .= '<span style="float:right;"><b>'.$this->format_money($base, $gross_addless_ap) . '</b></span>Gross Add/Less A/P:<br>';
    $total_gross += $gross_addless_ap;

    $cek_npwp = $base->dbGetOne('SELECT npwp FROM emp WHERE pid='.$doc_id);
    $txt_total_gross .= "<hr>";
    $taxable_income = 0.5 * $total_gross; //penghasilan kena pajak = 50%*gross income
    $calpph21 .= "50% * {$this->format_money($base, $total_gross)} = {$this->format_money($base, $taxable_income)} <br>";
    $tax = 0;

    $tax_calc = array(
      500000000 => 0.3,
      250000000 => 0.25,
      50000000  => 0.15,
      0         => 0.05
    );

    do {
      foreach ($tax_calc as $k => $v) {
        if ($taxable_income > $k) {
          $amount = ($taxable_income - $k);
          $mytax = $v * $amount;
          $tax += $v * $amount;

          $calpph21 .= "{$this->format_money($base, $taxable_income)} - {$this->format_money($base, $k)} = {$this->format_money($base, $amount)} <br>";
          $calpph21 .= ($v*100) . "% * {$this->format_money($base, $amount)} = {$this->format_money($base, $mytax)} <br>";
          break;
        }
      }

      $taxable_income -= $amount;
    } while ($taxable_income != 0);

    if ($cek_npwp == '') {
      $calpph21 .= "{$this->format_money($base, $tax)} * <b style=\"color:#f00;\">120%</b> = ".$this->format_money($base, ($tax*1.2))." <br>";
      $tax = $tax * 1.2;
    }

    $calpph21 .= "{$this->format_money($base, $tax)} - {$this->format_money($base, $prev_tax_payment)} = ".$this->format_money($base, ($tax - $prev_tax_payment))." <br>";
    $tax -= $prev_tax_payment;

    $tpl->assign(array(
      'RINCIAN'                             => $base->getLang('Rincian Pajak Penghasilan (PPh 21)'),
      'Current Total Gross Income'          => $base->getLang('Current Total Gross Income'),
      'Previous Total Income Tax 21'        => $base->getLang('Previous Total Income Tax 21'),
      'NPWP (Tersedia/Tidak Tersedia)'      => $base->getLang('NPWP (Tersedia / Tidak Tersedia)'),
      'Tidak Tersedia berarti naik'         => $base->getLang('Tidak Tersedia Berarti Naik'),
      'PPh21 calculation'                   => $base->getLang('PPh21 Calculation'),
      'Rincian Pajak Penghasilan (PPh 21)'  => $base->getLang('Rincian Pajak Penghasilan (PPh 21)'),
      'CURRGROSS'                           => $txt_total_gross.'<span style="text-align:right"><b>'.$this->format_money($base, $total_gross).'</b></span>',
      'VPREVTAX21'                          => $this->format_money($base, $prev_tax_payment),
      'VDOCNPWP'                            => $cek_npwp ? "Tersedia" : "Tidak Tersedia",
      'VCALPPh21'                           => $calpph21,
    ));
    // end: rincian pajak

    //header
    $vlogo = $base->dbgetone("SELECT data FROM configs WHERE confname = 'logo_print'");
    $vcompanyname = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_name'");
    $vcompanyaddress = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_address'");
    $vcompanyphone = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_phone'");
    $vcompanyfax = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_fax'");
    $vcompanycity = $base->dbgetone("SELECT data FROM configs WHERE confname = 'city'");
    $vcompanyprovinsi = $base->dbgetone("SELECT data FROM configs WHERE confname = 'provinsi'");
    $vcompanynpwp = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_npwp'");

    $tpl->assign(array(
      'VLOGO'     => $vlogo,
      'VCOMPANY'  => $vcompanyname,
      'VADDRESS'  => $vcompanyaddress,
      'VPHONE'    => $vcompanyphone,
      'VFAX'      => $vcompanyfax,
      'VCITY'     => $vcompanycity,
      'VPROV'     => $vcompanyprovinsi,
      'VNPWP'     => $vcompanynpwp,
    ));

    $this->tpl = $tpl;
  } /*}}}*/

  function sub_popup_piutang_dokter($base)
  {
      $tpl = $base->_get_tpl('popup_piutang_dokter.html');
      $tpl->defineDynamicBlock('row');
      #$base->db->debug = true;
      $pid_dokter = $this->get_var('pid_dokter');
      $nama_dokter = $base->dbGetOne("SELECT name_real FROM person WHERE pid=".$pid_dokter);
      $tpl->assign(array(
            'vnama_dokter'    => $nama_dokter
      ));
      
      $rs = $base->dbQuery("SELECT pdid, nominal, (nominal - nominal_settle) AS nominal_sisa, keterangan, tanggal FROM piutang_dokter WHERE pid_dokter=$pid_dokter AND nominal - nominal_settle > 0 AND cbiid ISNULL ORDER BY tanggal");
      
      if($rs->EOF) $tpl->assign('row','<tr><td colspan="4">Data tidak ditemukan !</td></tr>');
      while(!$rs->EOF)
      {
          $tpl->assignDynamic('row',array(
              'vtanggal'  => date('d M Y',strtotime($rs->fields['tanggal'])),
              'vketerangan' => $rs->fields['keterangan'],
              'vnominal'  => number_format($rs->fields['nominal'],0,',','.'),
              'nominal'   => $rs->fields['nominal']*1,
              'nominal_sisa' => $rs->fields['nominal_sisa']*1,
              'vnominal_sisa'  => number_format($rs->fields['nominal_sisa'],0,',','.'),
              'vpdid'     => $rs->fields['pdid']
          ));
          
          $tpl->parseConcatDynamic('row');
      
          $rs->movenext();
      }
      $this->tpl = $tpl;
  }

  function sub_popup_diskon_dokter($base)
  {
      $tpl = $base->_get_tpl('popup_diskon_dokter.html');
      $tpl->defineDynamicBlock('row');
      $base->db->debug = true;
      $pid_dokter = $this->get_var('pid_dokter');
      $nama_dokter = $base->dbGetOne("SELECT name_real FROM person WHERE pid=".$pid_dokter);
      $tgl1 = $this->get_var('tgl1',date('01-m-Y'));
      $tgl2 = $this->get_var('tgl2',date('d-m-Y'));
      $tpl->assign(array(
            'vnama_dokter'    => $nama_dokter,
            'vtgl1' => $tgl1,
            'vtgl2' => $tgl2,
            'pid_dokter' => $pid_dokter
      ));
      
      $rs = $base->dbQuery("SELECT a.bprid, a.cost_dr_orig-a.cost_dr AS diskon_dokter, b.bill_date, a.description AS keterangan, a.amount+a.potongan+a.discount AS nominal
                            FROM bill_patient_row a, bill_patient b
                            WHERE a.bpid=b.bpid AND a.doctor_id=$pid_dokter AND a.discount<> 0 AND a.bill_type='d' AND a.cost_dr_orig <>0 AND a.cost_dr_orig-a.cost_dr <>0
                                  AND DATE(b.bill_date) BETWEEN '$tgl1' AND '$tgl2'
                            ORDER BY b.bill_date");
      
      if($rs->EOF) $tpl->assign('row','<tr><td colspan="4">Data tidak ditemukan !</td></tr>');
      while(!$rs->EOF)
      {
          $tpl->assignDynamic('row',array(
              'vtanggal'  => date('d M Y',strtotime($rs->fields['bill_date'])),
              'vketerangan' => $rs->fields['keterangan'],
              'vnominal'  => number_format($rs->fields['nominal'],0,',','.'),
              'nominal'   => $rs->fields['nominal']*1,
              'diskon_dokter' => round($rs->fields['diskon_dokter']*1),
              'vdiskon_dokter'  => number_format($rs->fields['diskon_dokter'],0,',','.'),
              'vbprid'     => $rs->fields['bprid'],
          ));
          
          $tpl->parseConcatDynamic('row');
      
          $rs->movenext();
      }
      $this->tpl = $tpl;
  }

  function sub_popup_prev_payment($base)
  {
      $tpl = $base->_get_tpl('popup_prev_payment.html');
      $tpl->defineDynamicBlock('row');
      #$base->db->debug = true;
      $pid_dokter = $this->get_var('pid_dokter');
      $nama_dokter = $base->dbGetOne("SELECT name_real FROM person WHERE pid=".$pid_dokter);
      $tgl1 = $this->get_var('tgl1',date('01-m-Y'));
      $tgl2 = $this->get_var('tgl2',date('d-m-Y'));
      $tpl->assign(array(
            'vnama_dokter'    => $nama_dokter,
            'vtgl1' => $tgl1,
            'vtgl2' => $tgl2,
            'pid_dokter' => $pid_dokter
      ));
      
      $rs = $base->dbQuery("SELECT a.cbidate, a.nominal_ap, a.cbinote, a.cbiid, SUM(b.debet - b.credit) - a.pph AS cbid_amount
                            FROM cashbank_inout a
                            INNER JOIN cashbank_inoutdetail b ON a.cbiid = b.cbiid
                            WHERE a.cbitype=4 AND a.cbistatus=4 AND DATE(a.cbidate) BETWEEN '$tgl1' AND '$tgl2' AND a.ref_id=$pid_dokter
                            GROUP BY a.cbidate, a.nominal_ap, a.cbinote, a.cbiid");
      
      if($rs->EOF) $tpl->assign('row','<tr><td colspan="4">Data tidak ditemukan !</td></tr>');
      while(!$rs->EOF)
      {
          $tpl->assignDynamic('row',array(
              'vtanggal'  => date('d M Y',strtotime($rs->fields['cbidate'])),
              'vketerangan' => $rs->fields['cbinote'],
              'vnominal'  => number_format($rs->fields['cbid_amount'],0,',','.'),
              'nominal'   => $rs->fields['cbid_amount']*1,
              'vcbiid'     => $rs->fields['cbiid']
          ));
          
          $tpl->parseConcatDynamic('row');
      
          $rs->movenext();
      }
      $this->tpl = $tpl;
  }

  function sub_popup_utang_dokter($base)
    {
  $exc = $this->get_var('exc');
        if($exc =='t'){
            $tpl = $base->_get_tpl('popup_utang_dokter_excel.html');
            header('content-type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename=daftar_jaminan_dokter.'.xls);
        }
        else{
          $tpl = $base->_get_tpl('popup_utang_dokter.html');
  }
        $tpl->defineDynamicBlock('row');
//        if($this->S['userdata']->pid==1)$base->db->debug = true;
        
        $pid_dokter = $this->get_var('pid_dokter');
        $is_settle = $this->get_var('is_settle');
        if($pid_dokter!=''){
          $nama_dokter = $base->dbGetOne("SELECT name_real FROM person WHERE pid=".$pid_dokter);
        }
        else{
           die("<script language='javascript'>alert('Pilih dokter terlebih dahulu');window.close();</script>");   
        }
        // $nama_dokter = $base->dbGetOne("SELECT name_real FROM person WHERE pid=".$pid_dokter);
        $tpl->assign(array(
              'vnama_dokter'    => $nama_dokter
        ));

        if($is_settle=='f'){
            $addsql = "AND a.settled_amount = 0";
        }
    
/*        $rs_3juni2020 = $base->dbQuery("SELECT a.*, b.bill_type||'-'|| b.bill_no AS billno, c.no_reg, d.pid, d.name_real ,
                coalesce(a.settled_amount,0) as amount_sisa,(CASE WHEN a.settled_amount = 0 THEN 1 else 0 END) as tot_belum_settle--(a.amount - coalesce(a.settled_amount,0)) as amount_sisa
                FROM bill_patient_payment a
                 JOIN bill_patient b ON (a.bpid = b.bpid)
                 JOIN regpatient c ON (b.regpid = c.regpid)
                 JOIN person d ON (c.pid = d.pid)
--                 JOIN laporan_piutang_dokter z ON (a.bpayid=z.bpayid)
                LEFT JOIN (SELECT SUM(nominal) as nominal,pid,bpayid FROM piutang_dokter_list GROUP BY pid,bpayid) e ON (e.pid = '".$pid_dokter."' AND e.bpayid = a.bpayid)
                WHERE 1=1 $addsql --AND z.is_cancel IS NOT TRUE
                    AND a.pay_type=10 AND split_part(replace(description, ' Penjamin.', ''), ' ', 1)::text = '".$pid_dokter."' AND (CASE WHEN a.settled_amount = 0 THEN a.is_potong_jasmed != 't' else a.is_potong_jasmed = 't' END)
                    AND a.bpid NOT IN (SELECT x.bpid FROM ap_medical_service x,cashbank_inoutdetail z,cashbank_inout w WHERE x.amsid = z.ref_id AND w.cbiid = z.cbiid AND w.ref_id='".$pid_dokter."' AND x.bpid=a.bpid)
                    --AND ((a.amount - coalesce(a.settled_amount,0)) <> 0 OR a.amount <> settled_amount)
                ORDER BY a.settled_amount desc,pay_date");*/

  $rs = $base->dbQuery("SELECT x.* FROM (SELECT a.bpayid,a.amount,SUM(z.settled_amount) as settled_amount,a.pay_date,b.bill_type||'-'|| b.bill_no AS billno, c.no_reg, d.pid, (CASE WHEN c.pid =0 THEN c.nama_bebas else d.name_real END) as name_real ,
                coalesce(SUM(z.settled_amount),0) as amount_settle,(CASE WHEN a.settled_amount = 0 THEN 1 else 0 END) as tot_belum_settle,(a.amount - coalesce(a.settled_amount,0)) as amount_sisa,e.nominal as nominal_potong
                FROM bill_patient_payment a
                 JOIN bill_patient b ON (a.bpid = b.bpid)
                 JOIN regpatient c ON (b.regpid = c.regpid)
                 JOIN person d ON (c.pid = d.pid)
                 JOIN laporan_piutang_dokter z ON (a.bpayid=z.bpayid)
                LEFT JOIN (SELECT SUM(nominal) as nominal,pid,bpayid FROM piutang_dokter_list GROUP BY pid,bpayid) e ON (e.pid = '".$pid_dokter."' AND e.bpayid = a.bpayid)
                WHERE 1=1 $addsql AND z.is_hide IS NOT TRUE AND z.is_cancel IS NOT TRUE AND a.pay_type=10 AND split_part(replace(description, ' Penjamin.', ''), ' ', 1)::text = '".$pid_dokter."' AND a.is_potong_jasmed = 't' AND z.amount <> 0
                   -- AND (a.bpid NOT IN (SELECT x.bpid FROM ap_medical_service x,cashbank_inoutdetail z,cashbank_inout w WHERE x.amsid = z.ref_id AND w.cbiid = z.cbiid AND w.ref_id='".$pid_dokter."' AND x.bpid=a.bpid) OR a.amount <> a.settled_amount)
       AND a.settled_amount > 0 AND (e.nominal IS NULL OR e.nominal <> a.settled_amount)
    GROUP BY a.bpayid,a.amount,b.bill_type,b.bill_no, c.no_reg, d.pid,c.nama_bebas,d.name_real,c.pid,e.nominal
UNION ALL
SELECT a.bpayid,a.amount,a.settled_amount,a.pay_date, b.bill_type||'-'|| b.bill_no AS billno, c.no_reg, d.pid, (CASE WHEN c.pid =0 THEN c.nama_bebas else d.name_real END) as name_real ,
                coalesce(a.settled_amount,0) as amount_settle,(CASE WHEN a.settled_amount = 0 THEN 1 else 0 END) as tot_belum_settle,(a.amount - coalesce(a.settled_amount,0)) as amount_sisa,0 as nominal_potong
                FROM bill_patient_payment a
                 JOIN bill_patient b ON (a.bpid = b.bpid)
                 JOIN regpatient c ON (b.regpid = c.regpid)
                 JOIN person d ON (c.pid = d.pid)
                WHERE 1=1 $addsql AND a.settled_amount <> a.amount
                    AND a.pay_type=10 AND split_part(replace(description, ' Penjamin.', ''), ' ', 1)::text = '".$pid_dokter."' AND a.is_potong_jasmed != 't'
                    AND a.bpid NOT IN (SELECT x.bpid FROM ap_medical_service x,cashbank_inoutdetail z,cashbank_inout w WHERE x.amsid = z.ref_id AND w.cbiid = z.cbiid AND w.ref_id='".$pid_dokter."' AND x.bpid=a.bpid)) as x
  --              WHERE date(x.pay_date) >= date('2020-04-24')
    GROUP BY x.bpayid,x.amount,x.amount_settle,x.settled_amount,x.pay_date,x.billno,x.no_reg,x.pid,x.name_real,x.amount_sisa,x.tot_belum_settle,x.nominal_potong
                ORDER BY x.settled_amount desc,x.pay_date");



       
        if($rs->EOF) $tpl->assign('row','<tr><td colspan="4">Data tidak ditemukan !</td></tr>');
        $tot_belum_settle = 0;
        while(!$rs->EOF)
        {
       if($rs->fields['nominal_potong'] > 0){
         $amount_sisa2 = $rs->fields['amount'] - $rs->fields['nominal_potong'];
      $amount_sisa = $rs->fields['amount_settle'] - $rs->fields['nominal_potong'];
       }
       else{
      $amount_sisa =$rs->fields['amount_settle'];
      $amount_sisa2 =$rs->fields['amount_settle'];
       }
            $tpl->assignDynamic('row',array(
                'vtanggal'  => date('d M Y',strtotime($rs->fields['pay_date'])),
                'vnoreg' => $rs->fields['no_reg'],
                'vbillno' => $rs->fields['billno'],
                'vpasien' => $rs->fields['name_real'].' ['.$this->get_medical_record_id($rs->fields['pid']).'] ',
                //'vnominal'  => number_format($rs->fields['amount'],0,',','.'),
    'vnominal'  => $exc =='t' ? $rs->fields['amount'] : number_format($rs->fields['amount'],0,',','.'),
                'nominal'   => $rs->fields['amount']*1,
                'nominal_sisa'   => $amount_sisa*1,
//                'vnominal_sisa'  => number_format($rs->fields['amount_sisa'],0,',','.'),
    'vnominal_sisa'  => $exc =='t' ? $amount_sisa : number_format($amount_sisa,0,',','.'),
    'vnominal_sisa2'  => $exc =='t' ? $amount_sisa2 : number_format($amount_sisa2,0,',','.'),
    'vsisa_piutang'  => $exc =='t' ? $rs->fields['amount_sisa'] : number_format($rs->fields['amount_sisa'],0,',','.'),
                'DISP_CHK'  => $rs->fields['amount_settle'] == '0' ? 'none' : '',
                'BG_SETTLE' => $rs->fields['amount_settle'] == '0' && $is_settle!='f' ? '#1ba5ec96' : '',
                'DISP_SETTLE' => $is_settle=='f' ? 'none' : '',
      'vnominal_settle'  => $exc =='t' ? $rs->fields['amount_settle'] : number_format($rs->fields['amount_settle'],0,',','.'),
    'vnominal_potongan' =>  $exc =='t' ? $rs->fields['nominal_potong'] :  number_format($rs->fields['nominal_potong'],0,',','.'),

                'vbpayid'     => $rs->fields['bpayid']
            ));
            
            $tpl->parseConcatDynamic('row');
            $total_bill += $rs->fields['amount']*1;
            $total_sisa += $rs->fields['amount_sisa']*1;
            $tot_belum_settle += $rs->fields['tot_belum_settle']*1;
      $total_nominal += $rs->fields['amount']*1;
      $total_nominal_settle += $rs->fields['amount_settle']*1;
      $total_sisa_piutang += $rs->fields['amount_sisa']*1;
      $total_nominal_piutang += $rs->fields['nominal_potong']*1;
      $total_nominal_sisa2 += $amount_sisa2*1;
      $total_nominal_sisa += $amount_sisa*1;
            $rs->movenext();
        }

        $tpl->assign(array(
//          'VTOTAL_BILL' =>number_format($total_bill,0,',','.'),
  //        'VTOTAL_SISA' =>number_format($total_sisa,0,',','.'),
    'VTOTAL_BILL' => $exc =='t' ? $total_bill : number_format($total_bill,0,',','.'),
          'VTOTAL_SISA' => $exc =='t' ? $total_sisa : number_format($total_sisa,0,',','.'),
          'pid_dokter'  => $pid_dokter,
          'DISP_SETTLE' => $is_settle=='f' ? 'none' : '',
          'DISP_SETTLE2' => $is_settle!='f' ? 'none' : '',
          'VTOT_BELUM_SETTLE' => $tot_belum_settle,
     'vtotal_nominal' => $exc =='t' ? $total_nominal : number_format($total_nominal,0,',','.'),
'vtotal_nominal_settle' => $exc =='t' ? $total_nominal_settle : number_format($total_nominal_settle,0,',','.'),
'vtotal_sisa_piutang' => $exc =='t' ? $total_sisa_piutang : number_format($total_sisa_piutang,0,',','.'),
'vtotal_nominal_potongan' => $exc =='t' ? $total_nominal_piutang : number_format($total_nominal_piutang,0,',','.'),
'vtotal_nominal_sisa2' => $exc =='t' ? $total_nominal_sisa2 : number_format($total_nominal_sisa2,0,',','.'),
'vtotal_nominal_sisa' => $exc =='t' ? $total_nominal_sisa : number_format($total_nominal_sisa,0,',','.'),
          ));
        $this->tpl = $tpl;
    }

  function sub_popup_utang_dokter_16juli2020($base)
    {
  $exc = $this->get_var('exc');
        if($exc =='t'){
            $tpl = $base->_get_tpl('popup_utang_dokter_excel.html');
            header('content-type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename=daftar_jaminan_dokter.'.xls);
        }
        else{
          $tpl = $base->_get_tpl('popup_utang_dokter.html');
  }
        $tpl->defineDynamicBlock('row');
//        if($this->S['userdata']->pid==1)$base->db->debug = true;

        $pid_dokter = $this->get_var('pid_dokter');
        $is_settle = $this->get_var('is_settle');
        if($pid_dokter!=''){
          $nama_dokter = $base->dbGetOne("SELECT name_real FROM person WHERE pid=".$pid_dokter);
        }
        else{
           die("<script language='javascript'>alert('Pilih dokter terlebih dahulu');window.close();</script>");
        }
        // $nama_dokter = $base->dbGetOne("SELECT name_real FROM person WHERE pid=".$pid_dokter);
        $tpl->assign(array(
              'vnama_dokter'    => $nama_dokter
        ));

        if($is_settle=='f'){
            $addsql = "AND a.settled_amount = 0";
        }

        $rs = $base->dbQuery("SELECT x.* FROM (SELECT a.*, b.bill_type||'-'|| b.bill_no AS billno, c.no_reg, d.pid, d.name_real ,
                coalesce(a.settled_amount,0) as amount_sisa,(CASE WHEN a.settled_amount = 0 THEN 1 else 0 END) as tot_belum_settle--(a.amount - coalesce(a.settled_amount,0)) as amount_sisa
                FROM bill_patient_payment a
                 JOIN bill_patient b ON (a.bpid = b.bpid)
                 JOIN regpatient c ON (b.regpid = c.regpid)
                 JOIN person d ON (c.pid = d.pid)
                 JOIN laporan_piutang_dokter z ON (a.bpayid=z.bpayid)
                --LEFT JOIN (SELECT SUM(nominal) as nominal,pid,bpayid FROM piutang_dokter_list GROUP BY pid,bpayid) e ON (e.pid = '-1017' AND e.bpayid = a.bpayid)
                WHERE 1=1 $addsql AND z.is_cancel IS NOT TRUE
                    AND a.pay_type=10 AND split_part(replace(description, ' Penjamin.', ''), ' ', 1)::text = '".$pid_dokter."' AND a.is_potong_jasmed = 't'
                    AND a.bpayid NOT IN (SELECT x.bpayid FROM piutang_dokter_list x WHERE x.pid='".$pid_dokter."' AND x.bpayid=a.bpayid)
UNION ALL
SELECT a.*, b.bill_type||'-'|| b.bill_no AS billno, c.no_reg, d.pid, d.name_real ,
                coalesce(a.settled_amount,0) as amount_sisa,(CASE WHEN a.settled_amount = 0 THEN 1 else 0 END) as tot_belum_settle--(a.amount - coalesce(a.settled_amount,0)) as amount_sisa
                FROM bill_patient_payment a
                 JOIN bill_patient b ON (a.bpid = b.bpid)
                 JOIN regpatient c ON (b.regpid = c.regpid)
                 JOIN person d ON (c.pid = d.pid)
                WHERE 1=1 $addsql
                    AND a.pay_type=10 AND split_part(replace(description, ' Penjamin.', ''), ' ', 1)::text = '".$pid_dokter."' AND a.is_potong_jasmed != 't'
                     AND a.bpayid NOT IN (SELECT x.bpayid FROM piutang_dokter_list x WHERE x.pid='".$pid_dokter."' AND x.bpayid=a.bpayid)) as x
                ORDER BY x.settled_amount desc,x.pay_date");




        if($rs->EOF) $tpl->assign('row','<tr><td colspan="4">Data tidak ditemukan !</td></tr>');
        $tot_belum_settle = 0;
        while(!$rs->EOF)
        {
            $tpl->assignDynamic('row',array(
                'vtanggal'  => date('d M Y',strtotime($rs->fields['pay_date'])),
                'vnoreg' => $rs->fields['no_reg'],
                'vbillno' => $rs->fields['billno'],
                'vpasien' => $rs->fields['name_real'].' ['.$this->get_medical_record_id($rs->fields['pid']).'] ',
                //'vnominal'  => number_format($rs->fields['amount'],0,',','.'),
    'vnominal'  => $exc =='t' ? $rs->fields['amount'] : number_format($rs->fields['amount'],0,',','.'),
                'nominal'   => $rs->fields['amount']*1,
                'nominal_sisa'   => $rs->fields['amount_sisa']*1,
//                'vnominal_sisa'  => number_format($rs->fields['amount_sisa'],0,',','.'),
    'vnominal_sisa'  => $exc =='t' ? $rs->fields['amount_sisa'] : number_format($rs->fields['amount_sisa'],0,',','.'),
                'DISP_CHK'  => $rs->fields['amount_sisa'] == '0' ? 'none' : '',
                'BG_SETTLE' => $rs->fields['amount_sisa'] == '0' && $is_settle!='f' ? '#1ba5ec96' : '',
                'DISP_SETTLE' => $is_settle=='f' ? 'none' : '',

                'vbpayid'     => $rs->fields['bpayid']
            ));

            $tpl->parseConcatDynamic('row');
            $total_bill += $rs->fields['amount']*1;
            $total_sisa += $rs->fields['amount_sisa']*1;
            $tot_belum_settle += $rs->fields['tot_belum_settle'];
            $rs->movenext();
        }

        $tpl->assign(array(
//          'VTOTAL_BILL' =>number_format($total_bill,0,',','.'),
  //        'VTOTAL_SISA' =>number_format($total_sisa,0,',','.'),
    'VTOTAL_BILL' => $exc =='t' ? $total_bill : number_format($total_bill,0,',','.'),
          'VTOTAL_SISA' => $exc =='t' ? $total_sisa : number_format($total_sisa,0,',','.'),
          'pid_dokter'  => $pid_dokter,
          'DISP_SETTLE' => $is_settle=='f' ? 'none' : '',
          'DISP_SETTLE2' => $is_settle!='f' ? 'none' : '',
          'VTOT_BELUM_SETTLE' => $tot_belum_settle,
          ));
        $this->tpl = $tpl;
    }

  function sub_popup_utang_dokter_10juni2020($base)
    {
        $tpl = $base->_get_tpl('popup_utang_dokter.html');
        $tpl->defineDynamicBlock('row');
        //$base->db->debug = true;
        
        $pid_dokter = $this->get_var('pid_dokter');
        $nama_dokter = $base->dbGetOne("SELECT name_real FROM person WHERE pid=".$pid_dokter);
        $tpl->assign(array(
              'vnama_dokter'    => $nama_dokter
        ));
    
        $rs = $base->dbQuery("SELECT a.*, b.bill_type||'-'|| b.bill_no AS billno, c.no_reg, d.pid, d.name_real ,
                (a.amount - coalesce(a.settled_amount,0)) as amount_sisa
                FROM bill_patient_payment a
                 JOIN bill_patient b ON (a.bpid = b.bpid)
                 JOIN regpatient c ON (b.regpid = c.regpid)
                 JOIN person d ON (c.pid = d.pid)
                LEFT JOIN (SELECT SUM(nominal) as nominal,pid,bpayid FROM piutang_dokter_list GROUP BY pid,bpayid) e ON (e.pid = '".$pid_dokter."' AND e.bpayid = a.bpayid)
                WHERE 1=1 
                    AND a.pay_type=10 AND split_part(replace(description, ' Penjamin.', ''), ' ', 1)::text = '".$pid_dokter."'
                    AND ((a.amount - coalesce(a.settled_amount,0)) <> 0 OR a.amount <> settled_amount)
                ORDER BY pay_date");



       
        if($rs->EOF) $tpl->assign('row','<tr><td colspan="4">Data tidak ditemukan !</td></tr>');
        while(!$rs->EOF)
        {
            $tpl->assignDynamic('row',array(
                'vtanggal'  => date('d M Y',strtotime($rs->fields['pay_date'])),
                'vnoreg' => $rs->fields['no_reg'],
                'vbillno' => $rs->fields['billno'],
                'vpasien' => '['.$this->get_medical_record_id($rs->fields['pid']).'] '.$rs->fields['name_real'],
                'vnominal'  => number_format($rs->fields['amount'],0,',','.'),
                'nominal'   => $rs->fields['amount']*1,
                'nominal_sisa'   => $rs->fields['amount_sisa']*1,
                'vnominal_sisa'  => number_format($rs->fields['amount_sisa'],0,',','.'),

                'vbpayid'     => $rs->fields['bpayid']
            ));
            
            $tpl->parseConcatDynamic('row');
            $total_bill += $rs->fields['amount']*1;
            $total_sisa += $rs->fields['amount_sisa']*1;
            $rs->movenext();
        }

        $tpl->assign(array(
          'VTOTAL_BILL' =>number_format($total_bill,0,',','.'),
          'VTOTAL_SISA' =>number_format($total_sisa,0,',','.'),
          ));
        $this->tpl = $tpl;
  }

	function sub_input_payment_detail($base){
		try{
			$cbiid = $this->get_var('cbiid');
			if($cbiid == 0 || $cbiid == ''){
				throw new Exception('Data Tidak Ditemukan');
			}

			$cbid_type = $this->get_var('cbid_type',1);
			
			$rs = $base->dbQuery("
				SELECT cbidid,ref_id,debet,credit,cbdnote,coaid,cbid_type FROM cashbank_inoutdetail WHERE cbiid=".$cbiid." AND ref_id<0 AND cbid_type IN ($cbid_type) and ref_id not in (-1,-2,-3,-4,-5) 
			");

			if($rs->EOF){
				throw new Exception('Data Tidak Ditemukan');
			}
			$response = array();
			foreach($rs as $key => $r){
				$response[$r['ref_id']] = array(
					'debet' => $r['debet'],
					'credit' => $r['credit'],
					'cbdnote' => $r['cbdnote'],
					'coaid' => $r['coaid'],
					'cbid_type' => $r['cbid_type'],
				);
			}
			$data = array(
				'status' => 1,
				'message' => 'berhasil',
				'response' => $response,
			);
		}catch(Exception $e){
			$data = array(
				'status' => 0,
				'message' => $e->getMessage(),
			);
		}

		echo json_encode($data);
		die();
	}
}
// vim: sw=2 ts=2 foldmethod=marker cindent 
?>
