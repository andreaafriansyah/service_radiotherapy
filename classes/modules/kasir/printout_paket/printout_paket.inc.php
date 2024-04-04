<?php
/**
 * File yang berisi kelas module untuk menampilkan tagihan untuk paket rawat
 */

/**
 * Load TeraNavbar for page navigation.
 */
loadClass('navbar.teranavbar');

/**
 * Load DateParse for date parse.
 */
loadClass('dateparse');

class printout_paket extends kasir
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

    //temporary
    var $tpl_tk = null;
    var $cache_rs = array();


    /**
     * GMTID untuk biaya administrasi rawat inap (hard code).
     *
     * @var int
     * @access protected
     */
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
    function printout(&$base, $submenu = '')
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
        if (!defined("BASE_LOADED")) die("kasir.printout: base class not loaded");

        //run parent's constructor
        $this->modules();

        if (method_exists($this,"sub_$submenu"))
        {
            $func = "sub_$submenu";
            $this->$func($base);
        }
        else
        {
            htmldie("kasir.printout: no submenu '$submenu' function");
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


    /**
     * Tampilkan lembar tagihan untuk paket rawat.
     */
    function sub_askes_preview_tagihan($base)/*{{{*/
    {
			if($this->get_var('tag_smtr')=='t') $base->db->debug = false;
			$d = new dateparse;
			$tpl = $base->_get_tpl('askes_preview_kwitansi.html');
			$tpl->defineDynamicBlock('row');
			
			$tag_smtr = $this->get_var('tag_smtr');
			$regpid = $this->get_var('regpid');
			$pid = $this->get_var('pid');
			$bpid = $this->get_var('bpid');
			
			$comname =  $base->dbGetOne("select data from configs where confname='company_name'");
			$comaddr =  $base->dbGetOne("select data from configs where confname='company_address'");
			$comphone   =  $base->dbGetOne("select data from configs where confname='company_phone'");
    	$city    =  $base->dbGetOne("select data from configs where confname='city'");
			$provinsi = $base->dbGetOne("select data from configs where confname='provinsi'");
    	$ka_keuangan    =  $base->dbGetOne("select data from configs_rs where confname='staff_ketua_keuangan'");
			
			if($tag_smtr=='t') 
			{
				$sql = "select c.name_real||' '||c.name_marga as nama,
											 age(date(b.discharge_date), date(c.date_birth)) as umur,
											 c.addr_str as alamat,
											 b.reg_date,
											 b.discharge_date,c.contact_person,b.nopeg,b.nama_pegawai,
											 b.contact_relation,
											 (select ifirm_name from insurance_firm where ifirm_id = b.ifirm_id) as penjamin
											 ,b.sjp as hcid_sjp
											 ,(SELECT x.class_name FROM hotel_class x WHERE x.hcid=b.sjp) AS sjp
									from   regpatient b,
											 person c
									where  b.pid = c.pid and
											 b.regpid=".$regpid;
			}
			else
			{
				$sql = "select a.bpid,
											 a.bill_date,
											 c.name_real||' '||c.name_marga as nama,
											 age(date(b.discharge_date), date(c.date_birth)) as umur,
											 c.addr_str as alamat,
											 b.reg_date, b.no_reg,
											 b.discharge_date,c.contact_person,b.nopeg,b.nama_pegawai,
											 b.contact_relation,
											 (select ifirm_name from insurance_firm where ifirm_id = b.ifirm_id) as penjamin
											,b.sjp as hcid_sjp
											,(SELECT x.class_name FROM hotel_class x WHERE x.hcid=b.sjp) AS sjp
								from bill_patient a,
										 regpatient b,
										 person c
								where a.regpid = b.regpid and
											b.pid = c.pid and
											a.regpid = ".$regpid;
			}
			
			$rs =  $base->dbquery($sql);
			$umur = str_replace(array("years","mons","days","year","mon","day"),array("Thn","Bln","Hr","Thn","Bln","Hr"),$rs->fields['umur']);
			
			$nokwi = $this->get_bill_number($base,$rs->fields['bpid']);
			
			$tpl->assign(array(
					'COMNAME' 	=> $comname,
					'COMADDR' 	=> $comaddr,
					'COMPHONE' 	=> $comphone,
					'COMCITY' 	=> $city,
					'COMPROV' 	=> $provinsi,
					'VBPID' 		=> $rs->fields('bpid'),
					'NAMA' 			=> $rs->fields('nama'),
					'NOPID' 		=> $this->get_medical_record_id($pid),
					'NOREG' 		=> $rs->fields('no_reg'),
					'UMUR' 			=> $umur,
					'ADDR' 			=> $rs->fields('alamat'),
					'REGDATE' 	=> $d->dbtstamp2string($rs->fields('reg_date')),
					'VDIS_DATE' => $d->dbtstamp2string($rs->fields('discharge_date')),
					'P_JAWAB' 	=> $rs->fields('nama_pegawai'),
					'NOPEG' 		=> $rs->fields('nopeg'),
					'VPENJAMIN' => $rs->fields('penjamin'),
					'TANGGAL'   => "Tangerang, ".$d->dbtstamp2string($rs->fields['bill_date']),
					'KA_SIE_KEUANGAN' => $ka_keuangan,
					'SJP'				=> $rs->fields['sjp'],
					'VNOTE'			=> ($tag_smtr=='t')?'Tagihan Sementara / NO. '.$rs->fields('bpid') :'BILL NO. '.$nokwi,
			));			
			
			$hcid = $this->get_patient_hcid($base,$regpid);
			$sql = "SELECT a.ppid,a.prid
											--,d.paket_nama||' '||COALESCE(a.text_for_bill,' ') AS paket_nama
											--,d.paket_nama_bill||' '||COALESCE(a.text_for_bill,' ') AS paket_nama_bill,
											,a.text_for_bill AS paket_nama
											,a.text_for_bill AS paket_nama_bill
										 ,qty
										 ,e.amount, e.potongan
										 ,is_show_detail
										 ,a.add_note
							FROM   paket_pasien a
										 LEFT JOIN paket_tarif b ON (b.prid=a.prid AND b.hcid=a.hcid AND b.fgid=1)
										 , paket_rawat d,
										 bill_patient_row e
							WHERE  a.ppid = e.bill_id AND e.bphid = 31 AND a.prid=d.prid AND a.regpid=".$regpid."
							ORDER BY d.prioritas,a.ppid";
							#echo "<pre>".$sql."</pre><br>";
			$rs  = $base->dbQuery($sql);
			if($rs->EOF)
			{
			
			}
			$no = 1;
			$total = 0;
			while(!$rs->EOF)
			{
				$imp_items_paket_iib = "";
				if($rs->fields['is_show_detail']=='t')
				{
					$sql = "SELECT 	c.description 
									FROM 		bill_patient_row c 
									WHERE 	b.ppid=".$rs->fields['ppig']." AND b.regpid=".$regpid."";
					$items_paket_iib = $base->db->getCol($sql);
					$imp_items_paket_iib = @implode(",",$items_paket_iib);
				}
				
				if($imp_items_paket_iib!='') $imp_items_paket_iib = " : ".$imp_items_paket_iib;
				
				$tk=$rs->fields['amount'] + $rs->fields['potongan'];
				$tpl->assignDynamic('row',array(
					'BSUBTITLE'	=> '',
					'BNUM'			=> $no,
					'BTITLE'		=> $rs->fields['paket_nama_bill'].$rs->fields['add_note'].$imp_items_paket_iib,
					'BJUMLAH'		=> round($rs->fields['qty'],0),
					'TARIF_K'   => $this->format_money2($base,$tk),
					'AMOUNT'		=> $this->format_money2($base, $rs->fields['amount']),
					'BAMOUNT'		=> $this->format_money2($base, $rs->fields['potongan']),
					'DISP_RP'		=> '',
					'TRDISP'		=> '',
				));
				$tpl->parseConcatDynamic('row');
				
				$total += $rs->fields['potongan'];
				$total_i += $rs->fields['amount'];
				$total_k += $tk;
				$rs->moveNext();
				$no++;
			}
			
			// YG diluar paket
				
			$sql = "SELECT * FROM bill_patient_row a 
							WHERE 	a.regpid=".$regpid." 
											AND a.item_type=2
											AND a.potongan>0";
											//echo $sql;
			$rs  = $base->dbQuery($sql);
			if($rs->EOF)
			{
				
			}
			else
			{
				// -------- SEPARATOR kalo ada yang diluar apket ---------
				
				$tpl->assignDynamic('row',array(
						'BSUBTITLE'	=> '<tr><td colspan="11"><strong> LUAR PAKET : </strong></td></tr>',
						'BNUM'			=> '',
						'BTITLE'		=> '',
						'BJUMLAH'		=> '',
						'TARIF_K'   => '',
						'AMOUNT'		=> '',
						'BAMOUNT'		=> '',
						'DISP_RP'		=> 'none',
						'TRDISP'		=> 'none',
					));
				
				$tpl->parseConcatDynamic('row');
			}
			while(!$rs->EOF)
			{
				$curr_bphid = $rs->fields['bphid'];
				if($passed_bphid != $curr_bphid && ($curr_bphid==4 || $curr_bphid==5))
				{				
					$bpheader[4] = "Laboratorium";
					$bpheader[5] = "Radiologi";
					if($curr_bphid==4 || $curr_bphid==5)
					{
						$tpl->assignDynamic('row',array(
							'BSUBTITLE'	=> '<tr><td align="right" valign="top">'.$no.'.</td><td colspan="10"><strong> '.$bpheader[$curr_bphid].' : </strong></td></tr>',
							'BNUM'			=> '',
							'BTITLE'		=> '',
							'BJUMLAH'		=> '',
							'TARIF_K'   => '',
							'AMOUNT'		=> '',
							'BAMOUNT'		=> '',
							'DISP_RP'		=> 'none',
							'TRDISP'		=> 'none',
						));
						$tpl->parseConcatDynamic('row');
						$char = "a";
						$no++;
					}
				}
				
				if($curr_bphid==4 || $curr_bphid==5)
				{
					$bnum = "";
					$char2 = $char.".";
				}
				else
				{
					$bnum = $no.".";
					$char2 = "";
				}

				$tpl->assignDynamic('row',array(
					'BSUBTITLE'	=> '',
					'BNUM'			=> $bnum,
					'BTITLE'		=> $char2." ".$rs->fields['description'],
					'BJUMLAH'		=> round($rs->fields['numcount'],0),
					'TARIF_K'       => $this->format_money2($base, $rs->fields['amount']+$rs->fields['potongan']),
					'AMOUNT'		=> $this->format_money2($base, $rs->fields['amount']),
					'BAMOUNT'		=> $this->format_money2($base, $rs->fields['potongan']),
					'DISP_RP'		=> '',
					'TRDISP'		=> '',
				));
				$tpl->parseConcatDynamic('row');
				
				$total += $rs->fields['potongan'];
				$total_i += $rs->fields['amount'];
				$total_k += $rs->fields['amount'] + $rs->fields['potongan'];
				$passed_bphid = $curr_bphid;
				$rs->moveNext();
				
				if($curr_bphid==4 || $curr_bphid==5)
					$char++;
				else
					$no++;
				
			}
			
			loadClass('nominal');
			$nml = new nominal;
			$terbilang = ucfirst($nml->money2string(round($total,0)));
			$tpl->assign(array(
				'VTOTAL'			=> $this->format_money2($base, $total),
				'VTOTALK'			=> $this->format_money2($base, $total_k),
				'VTOTALI'			=> $this->format_money2($base, $total_i),
				'VTERBILANG'	=> ucwords($terbilang." rupiah"),
			));
			$this->tpl = $tpl;
    }/*}}}*/

		/******* START ReConstruction PrintOut Functions By Dadan 2009-07-07 *******/
	function sub_printout_askes_rain($base) /*{{{*/
	{
		//$base->db->debug = true;
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$bpid = $this->get_var('bpid');
		$tag_smtr = $this->get_var('tag_smtr');
				
		/******************************* START Tahap Pengecekan *********************************/
		if($tag_smtr=='t')
			$sql = "SELECT 	COUNT(a.description)
							FROM	bill_patient_row a
									,bill_patient_header b
							WHERE 	a.regpid=".$regpid."
									AND a.bphid=b.bphid
									AND a.amount>0 AND a.discount<=0
									AND (a.bill_id<>-2)";
		else
			$sql = "SELECT 	COUNT(a.description)
							FROM	bill_patient_row a
									,bill_patient_header b
							WHERE 	a.regpid=".$regpid." AND a.bpid=".$bpid."
									AND a.bphid=b.bphid
									AND a.amount>0 AND a.discount<=0
									AND (a.bill_id<>-2)";
		$jumbill = $base->dbGetOne($sql);
		if($jumbill>0)
			$tpl = $base->_get_tpl('printout_askes_rain_kwitansi.html');
		else
			$tpl = $base->_get_tpl('printout_askes_rain_kwitansi_just_total.html');
		/******************************* START Tahap Pengecekan *********************************/
		//$tpl = $base->_get_tpl('printout_askes_rain_kwitansi.html');
	
		$tpl->defineDynamicBlock('row');
		$d = new dateparse;
		
		//** Start collecting Variables
		$regpid = $this->get_var('regpid');
		
		$printable = $this->get_var('printable');
		$tipe = $this->get_var('tipe');
		
		//** Start collecting Patient Infos
		$sql = "SELECT 	*,AGE(date_birth) AS umur
						FROM 		regpatient a
										LEFT JOIN insurance_firm c ON c.ifirm_id=a.ifirm_id
										, person b
						WHERE		a.pid=b.pid AND a.regpid=".$regpid;
		$rs_info = $base->dbQuery($sql);
		
		$cust_disp['penjamin'] = "hide";
		$cust_disp['kadiv_keu'] = "show";
		//** Static Assignment Locate Here
		$this->assign_static($base, $tpl, $rs_info, $cust_disp);
		
		//** Dynamic
		if($tag_smtr=='t')
			$sql = "SELECT 	a.description
											,SUM(a.numcount) AS numcount
											,SUM(a.amount) AS amount
											,SUM(a.potongan) AS discount
											,a.bphid,b.no_urut
							FROM	bill_patient_row a
									,bill_patient_header b
							WHERE 	a.regpid=".$regpid." 
									AND a.bphid=b.bphid
									AND a.amount>0 AND a.discount<=0
									AND (a.bill_id<> 0)
									AND a.bphid <> 31
							GROUP BY a.bphid,b.no_urut,a.description
							ORDER BY b.no_urut
							";
		else
			$sql = "SELECT 	a.description
											,SUM(a.numcount) AS numcount
											,SUM(a.amount) AS amount
											,SUM(a.potongan) AS discount
											,a.bphid,b.no_urut
							FROM	bill_patient_row a
									,bill_patient_header b
							WHERE 	a.regpid=".$regpid." AND a.bpid=".$bpid."
									AND a.bphid=b.bphid
									AND a.amount>0 AND a.discount<=0
									AND (a.bill_id<> 0)
									AND a.bphid <> 31
							GROUP BY a.bphid,b.no_urut,a.description
							ORDER BY b.no_urut
							";
		$rs  = $base->dbQuery($sql);
				
		if($rs->EOF)
		{
			$nodata = '<tr><td  colspan="6">&nbsp;</td></tr>';
			$tpl->assign('row' , $nodata);
		}
		
		$no = 1;
		while(!$rs->EOF)
		{
			$payable = $rs->fields['amount'];
			
			$tpl->assignDynamic('row',array(
				'NO'			=> $no,
				//'TGL'			=> $d->dbtstamp2string($rs->fields['input_date']),
				'TGL'			=> '',
				'ITEM'		=> $rs->fields['description'],
				'QTY'			=> round($rs->fields['numcount']),
				'PAYABLE'	=> $this->format_money2($base,$payable),
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
			$no++;
			//***** Jumlah jamleh buat total
			$subtot += $payable;	# subtotal
		}
		
		//***** ITUNG-ITUNGAN JUMLAH DIsekitar Footer
		$admins =  $base->dbgetone("SELECT amount FROM bill_patient_row WHERE regpid = ".$regpid." AND bill_id = 0 AND bphid = 24");			# biaya administrasi
		
		#** costshare
		if($tag_smtr)
			$sql = "SELECT SUM(ax.amount) AS amount,SUM(ax.amount_skb) AS amount_skb,SUM(ax.iur_bayar) AS iur_bayar
							FROM (
							SELECT SUM(COALESCE(b.tarif,0)*qty) AS amount,SUM(COALESCE(b.skb,0)*qty) AS amount_skb
										 ,(SUM(COALESCE(b.tarif,0)*qty) - SUM(COALESCE(b.skb,0)*qty)) AS iur_bayar
							FROM   paket_pasien a
									 LEFT JOIN paket_tarif b ON (b.prid=a.prid AND b.hcid=a.hcid AND b.fgid=1)
								 , paket_rawat d
							WHERE  a.prid=d.prid AND a.regpid=".$regpid."
							UNION ALL
							SELECT  SUM(amount+discount) AS amount
											,SUM(discount) AS amount_skb
											,SUM(amount) AS iur_bayar
							FROM    bill_patient_row a
							WHERE 	a.regpid=".$regpid." AND a.is_paket='f' 
									AND a.discount>0
							) ax";
		else
			$sql = "SELECT SUM(ax.amount) AS amount,SUM(ax.amount_skb) AS amount_skb,SUM(ax.iur_bayar) AS iur_bayar
							FROM (
							SELECT SUM(COALESCE(b.tarif,0)*qty) AS amount,SUM(COALESCE(b.skb,0)*qty) AS amount_skb
										 ,(SUM(COALESCE(b.tarif,0)*qty) - SUM(COALESCE(b.skb,0)*qty)) AS iur_bayar
							FROM   paket_pasien a
									 LEFT JOIN paket_tarif b ON (b.prid=a.prid AND b.hcid=a.hcid AND b.fgid=1)
								 , paket_rawat d
							WHERE  a.prid=d.prid AND a.regpid=".$regpid."
							UNION ALL
							SELECT  SUM(amount+discount) AS amount
											,SUM(discount) AS amount_skb
											,SUM(amount) AS iur_bayar
							FROM    bill_patient_row a
							WHERE 	a.regpid=".$regpid." AND a.is_paket='f' AND a.bpid=".$bpid."
									AND a.discount>0
							) ax";
		$rs_askes = $base->dbQuery($sql);
		$costshare = $rs_askes->fields['iur_bayar'];
		$total = round(($costshare+$subtot+$admins));
		loadClass('nominal');
		$nm = new nominal;
		$tpl->assign(array(
			'SUBTOT'		=> $this->format_money2($base,$subtot),
			'ADMINS'		=> $this->format_money2($base,$admins),
			'ST+ADM'		=> $this->format_money2($base,($subtot+$admins)),
			'COSTSHARE'	=> $this->format_money2($base,$costshare),
			'TOTAL'			=> $this->format_money2($base,$total),
			'TERBILANG'	=> ucwords($nm->money2string($total)." rupiah"),
		));
		$this->tpl = $tpl;
		
	} /*}}}*/

	function sub_printout_perbandingan($base) /*{{{*/
	{
			#$base->db->debug = true;
			$regpid = $this->get_var('regpid');
			$pid = $this->get_var('pid');
			$bpid = $this->get_var('bpid');
			$is_xls = $this->get_var('is_xls');
			
			if($is_xls=='t')
			{
				header('content-type: application/vnd.ms-excel');
				header('Content-Disposition: attachment; filename=" '.$pid.'-'.$regpid.'_bill_rs.xls"');
				$tpl = $base->_get_tpl('preview_kwitansi_perbandingan_xls2.html');
			}
			else
			{
				$tpl = $base->_get_tpl('preview_kwitansi_perbandingan.html');
			}
			$tpl->defineDynamicBlock('row');
			$d = new dateparse;
			
			$comname =  $base->dbGetOne("select data from configs where confname='company_name'");
			$comaddr =  $base->dbGetOne("select data from configs where confname='company_address'");
			$comphone   =  $base->dbGetOne("select data from configs where confname='company_phone'");
    	$city    =  $base->dbGetOne("select data from configs where confname='city'");
			$provinsi = $base->dbGetOne("select data from configs where confname='provinsi'");
    	$ka_keuangan    =  $base->dbGetOne("select data from configs_rs where confname='staff_ketua_keuangan'");
			
			$sql = "select a.bpid,
										 a.bill_date,
										 c.name_real||' '||c.name_marga as nama,
										 age(date(b.discharge_date), date(c.date_birth)) as umur,
										 c.addr_str as alamat,
										 b.reg_date,
										 b.discharge_date,c.contact_person,b.nopeg,b.nama_pegawai,
										 b.contact_relation,
										 (select ifirm_name from insurance_firm where ifirm_id = b.ifirm_id) as penjamin
										,b.sjp as hcid_sjp
										,(SELECT x.class_name FROM hotel_class x WHERE x.hcid=b.sjp) AS sjp
							from bill_patient a,
									 regpatient b,
									 person c
							where a.regpid = b.regpid and
										b.pid = c.pid and
										a.regpid = ".$regpid;
			
			$rs =  $base->dbquery($sql);
			$umur = str_replace(array("years","mons","days","year","mon","day"),array("Thn","Bln","Hr","Thn","Bln","Hr"),$rs->fields['umur']);
			$tpl->assign(array(
					'COMNAME' 	=> $comname,
					'COMADDR' 	=> $comaddr,
					'COMPHONE' 	=> $comphone,
					'COMCITY' 	=> $city,
					'COMPROV' 	=> $provinsi,
					'VBPID' 		=> $rs->fields('bpid'),
					'NAMA' 			=> $rs->fields('nama'),
					'NOPID' 		=> $this->get_medical_record_id($pid),
					'NOREG' 		=> $regpid,
					'UMUR' 			=> $umur,
					'ADDR' 			=> $rs->fields('alamat'),
					'REGDATE' 	=> $d->dbtstamp2string($rs->fields('reg_date')),
					'VDIS_DATE' => $d->dbtstamp2string($rs->fields('discharge_date')),
					'P_JAWAB' 	=> $rs->fields('nama_pegawai'),
					'NOPEG' 		=> $rs->fields('nopeg'),
					'VPENJAMIN' => $rs->fields('penjamin'),
					'TANGGAL'   => "Tangerang, ".$d->dbtstamp2string($rs->fields['bill_date']),
					'KA_SIE_KEUANGAN' => $ka_keuangan,
					'SJP'				=> $rs->fields['sjp'],
			));			
			
			$hcid = $this->get_patient_hcid($base,$regpid);
			$sql = "(SELECT a.bphid,a.description
												,SUM(a.numcount) AS numcount
												,COALESCE(SUM(CASE WHEN COALESCE(b.tarif,0)=0 THEN (a.amount+a.discount) ELSE b.tarif*a.numcount END),0) AS tarif_rs
												,COALESCE(SUM(a.amount+a.discount),0) AS tarif_rs_bpr
												,COALESCE(SUM(b.tarif*a.numcount),0) AS tarif_rs_view
								FROM 	bill_patient_row a
												LEFT JOIN vtarif b ON (b.base_id=a.base_id AND b.bphid=a.bphid AND b.hcid=".$hcid." AND b.fgid=1)
												,bill_patient_header c
								WHERE 	a.regpid=".$regpid." AND a.bpid=".$bpid." AND a.bphid=c.bphid
												AND LOWER(a.description)<>'administrasi'
												AND a.bphid NOT IN(16,29,30)
								GROUP BY a.bphid,a.description,a.base_id,c.no_urut
								ORDER BY c.no_urut)
								UNION ALL
								(SELECT 16 AS bphid, 'Biaya Obat/Alkes Keseluruhan' AS description
												,1 AS numcount
												,COALESCE(SUM(CASE WHEN COALESCE(b.tarif,0)=0 THEN (a.amount+a.discount) ELSE b.tarif*a.numcount END),0) AS tarif_rs
												,COALESCE(SUM(a.amount+a.discount),0) AS tarif_rs_bpr
												,COALESCE(SUM(b.tarif*a.numcount),0) AS tarif_rs_view
								FROM 	bill_patient_row a
												LEFT JOIN vtarif b ON (b.base_id=a.base_id AND b.bphid=a.bphid AND b.hcid=".$hcid." AND b.fgid=1)
								WHERE 	a.regpid=".$regpid." AND a.bpid=".$bpid."
												AND LOWER(a.description)<>'administrasi'
												AND a.bphid IN(16,29,30))";
							#echo "<pre>".$sql."</pre><br>";
			$rs  = $base->dbQuery($sql);
			if($rs->EOF)
			{
			
			}
			$no = 1;
			$total = 0;
			while(!$rs->EOF)
			{
				
				if($rs->fields['bphid']=='10' && preg_match ("/tim operasi/i", $rs->fields['description']))
				{
					$sql = "SELECT DISTINCT a.base_id
									FROM   bill_patient_row a
									WHERE  a.bphid=10 AND a.base_id>0 AND a.regpid=".$regpid;
					$otdkid = $base->dbGetOne($sql);
					
					$sql = "SELECT (a.tarif*0.15)
									FROM   vtarif a
									WHERE  a.bphid=10 AND a.fgid=1 AND a.base_id=". intval($otdkid) ." AND hcid=".$hcid;
					$tarif = $base->dbGetOne($sql);
					
					if($tarif<=0) $tarif = $rs->fields['tarif_rs'];
					$rs->fields['tarif_rs'] = $tarif;
				}
				
				if($rs->fields['bphid']=='7' && preg_match ("/paramedis/i", $rs->fields['description']))
				{
					$rs->fields['tarif_rs'] = $rs->fields['tarif_rs_bpr'];
				}
				
				$tpl->assignDynamic('row',array(
					'BSUBTITLE'	=> '',
					'BNUM'			=> $no,
					'BTITLE'		=> $rs->fields['description'],
					'BJUMLAH'		=> round($rs->fields['numcount'],0),
					'TARIF_RS'   => (($is_xls!='t')?$this->format_money2($base, $rs->fields['tarif_rs']):$rs->fields['tarif_rs']),
				));
				$tpl->parseConcatDynamic('row');
				
				$total_rs += $rs->fields['tarif_rs'];
				
				$rs->moveNext();
				$no++;
			}
			
			$biaya_admins = ($total_rs*0.05);
			$total = $total_rs + $biaya_admins;
			
			loadClass('nominal');
			$nml = new nominal;
			$terbilang = ucfirst($nml->money2string(round($total,0)));
			if($is_xls!='t')
			{
				$total_rs 		= $this->format_money2($base, $total_rs);
				$biaya_admins = $this->format_money2($base, $biaya_admins);
				$total 				= $this->format_money2($base, $total);
			}
			$tpl->assign(array(
				'VTOTALRS'		=> $total_rs,
				'VADMINS'			=> $biaya_admins,
				'VTOTAL'			=> $total,
				'VTERBILANG'	=> ucwords($terbilang." rupiah"),
				'PID'					=> $pid,
				'REGPID'			=> $regpid,
				'BPID'				=> $bpid,
				'SID'					=> MYSID,
			));
			$this->tpl = $tpl;
	} /*}}}*/
	
	function assign_static($base, &$tpl, $rs_info, $cust_disp=array()) /*{{{*/
	{
		$d = new dateparse;
		// STATIC INFO
		$umur 		= str_replace(array("years","mons","days","year","mon","day"),array("Thn","Bln","Hr","Thn","Bln","Hr"),$rs_info->fields['umur']);
		$addr 		= $rs_info->fields['addr_str'] .' '. $rs_info->fields['addr_city'] .' '. $rs_info->fields['addr_province'];
		$regdate 	= $d->dbtstamp2string($rs_info->fields['reg_date']);
		$disdate 	= $d->dbtstamp2string($rs_info->fields['discharge_date']);
		$paid_by 	= ($rs_info->fields['contact_person']!='')?$rs_info->fields['contact_person']:'';
				
		$nkw   = $this->get_bill_number($base,$this->get_var('bpid'));
		
		$staff_ketua_keuangan = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='staff_ketua_keuangan'");
		$tpl->assign(array(
			'TANGGAL'				=> $d->dbtstamp2string(date("Y-m-d")),
			'JAM'						=> date("H:i"),
			'NORM'					=> $this->get_medical_record_id($rs_info->fields['pid']),
			'NOREG'					=> $rs_info->fields['no_reg'],
			'NAMA'					=> $rs_info->fields['name_real'],
			'UMUR'					=> $umur,
			'ADDRESS'				=> $addr,
			'REGDATE'				=> $regdate,
			'DISCDATE'			=> $disdate,
			'PAID_BY'				=> $paid_by,
			'P_FIRMNAME'		=> $rs_info->fields['ifirm_name'],
			'P_ASSURANCEID'	=> $rs_info->fields['nopeg'],
			'NKW'						=> $nkw,
			'STAFF_KETUA_KEUANGAN'	=> $staff_ketua_keuangan,
		));
		
		//***** All About display Goes Here *****
		// option only : 'show' or 'hide'
		$def_disp['penjamin'] = "show"; // Blank means showed
		$def_disp['kadiv_keu'] = "show"; // Blank means showed
		
		foreach($def_disp as $k => $v)
		{
			$v = (empty($cust_disp[$k]))? $v : $cust_disp[$k];
			if($v == 'show')
				$display = "";
			else
				$display = "none";
				
			$tpl->assign('DISP_'.strtoupper($k)	, $display);
		}
		
	} /*}}}*/
}
?>
