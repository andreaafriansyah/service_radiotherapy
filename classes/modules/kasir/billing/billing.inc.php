<?php

/**
 * File yang berisi kelas module untuk menangani kasir.
 *
 * PHP versions 4 and 5
 *
 * Copyright (c) 2004-2005 PT. Terakorp Indonesie.
 * All rights reserved.
 *
 * Last edited: Firman Wandayandi <firman@php.net>, 2005/02/17 16:14:38
 * Last edited: dadan <developer7@gmail.com>, 2006/02/27
 *
 * @package Modules
 * @author Jaya <jaya_studiocs@yahoo.com>
 * @author Luki R <luki@terakorp.com>
 * @author Firman Wandayandi <firman@php.net>
 * @copyright Copyright (c) 2004-2005 PT. Terakorp Indonesia
 * @version CVS: $Id kasir.inc, v 1.3 2005/02/18 10:45:25 firman Exp$
 * @todo
 * <pre>
 * setiap nambah jenis bill baru yg harus dirubah:
 * - tambah trigger di db:
 * - tambah row di tbl bill_patient_header
 * </pre>
 */

/**
 * Load TeraNavbar for page navigation.
 */
loadClass('navbar.teranavbar');

/**
 * Load DateParse for date parse.
 */
loadClass('dateparse');

/**
 * Kelas untuk menangani pekerjaan kasir.
 *
 * @package Modules
 * @author Jaya <jaya_studiocs@yahoo.com>
 * @author Luki R <luki@terakorp.com>
 * @author Firman Wandayandi <firman@php.net>
 * @copyright Copyright (c) 2004-2005 PT. Terakorp Indonesia
 * @version Release: teraMedik v1.2
 */
class billing extends kasir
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
    function billing(&$base, $submenu = '')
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
        if (!defined("BASE_LOADED")) die("kasir: base class not loaded");

        //run parent's constructor
        $this->modules();

        if (method_exists($this,"sub_$submenu"))
        {
            $func = "sub_$submenu";
            $this->$func($base);
        }
        else
        {
            htmldie("kasir: no submenu '$submenu' function");
        }

        return $this;
    }

    // }}}

    // {{{ sub_menu_kasir()

    /**
     * Build main menu for kasir page.
     *
     * @param object $base An instance of Base object.
     *
     * @access public
     */
    function sub_menu_kasir($base)
    {
        $tpl = $base->_get_tpl("top_menu.html");
        $tpl->defineDynamicBlock('lst');
        $menus = array(
            $base->getLang('Pembayaran')   => '?mod=kasir_pembayaran&' .MYSID,
            #$base->getLang('Pembatalan Registrasi')   => '?mod=kasir_regcancel&' .MYSID,
            $base->getLang('Uang Muka')   => '?mod=kasir_controller&cmd=kasir_backdepo&' .MYSID,
            $base->getLang('Setup Tarif Administrasi') => '?mod=kasir_tarif_standart&' .MYSID,
            #$base->getLang('Setup Bill Title') => '?mod=kasir_bill_title&' .MYSID,
            $base->getLang('Data Transaksi')   => '?mod=kasir_list_transaksi&' .MYSID,
            #$base->getLang('Report')   => '?mod=kasir_report&' .MYSID
			$base->getLang('Pengeluaran')   => '?mod=kasir_pengeluaran&cmd=pengeluaran_add_edit&' .MYSID,
        );

        foreach ($menus as $k => $v)
        {
            $tpl->assignDynamic('lst',array(
                'AHREF' => $v,
                'TITLE' => $k
            ));
            $tpl->parseConcatDynamic('lst');
        }

        $this->tpl =& $tpl;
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

	// fungsi untuk tambahan dari kasir (dipindah dari fungsi sub_lihat_bill) 
    function sub_act_add_komponen($base) // {{{ //
    {		
		//echo "<pre>";print_r($this->P);echo "</pre>";
		//$base->db->debug = true;
		$base->db->beginTrans();
		
		$pid    = $this->get_var('pid');
		$regpid = $this->get_var('regpid');		
		$newk = $this->get_var('newk');	
		$newk_id = $this->get_var('newk_id');			
		$newk_jml   		= $this->get_var('newk_value');
		$newk_bphid 		= $this->get_var('newk');
		$newk_doctor_id 	= $this->get_var('newk_doctor_id');
		$newk_hcid  		= $this->get_var('newk_hcid',0);
		$newk_desc  		= $this->get_var('newk_desc');
		$newk_hdrname 	= $this->get_var('hdrname');
		$note 			= $this->get_var('note');				
		$did 			= $this->get_var('did');	
		//echo 'tindakan : '.$did.' : '.$newk_id.' : '.$newk_doctor_id.' : '.$newk_hcid.' : '.$note.'<br>';
				
		// group tarif
		$sqr = "SELECT b.fgid FROM regpatient a LEFT JOIN insurance_firm b ON a.ifirm_id = b.ifirm_id WHERE a.regpid=".$regpid;
		$fgid = $base->dbGetOne($sqr);				
		if($fgid=='') $fgid = 1;
	
		$rec = array();
		
		if($newk == '1')  // UNTUK ADMINISTRASI
		{		
			$rs = $base->dbquery("SELECT * FROM tarif_statis WHERE tsid = ".$newk_id);
			
			$rec['regpid'] = $regpid;
			$rec['bphid'] = $newk;
			$rec['bill_id'] = $newk_id;
			$rec['coaid'] = $rs->fields['coaid'];
			$rec['title'] = '(Tambahan dari Kasir)';
			$rec['description'] = $rs->fields['tsname'];		
			$rec['numcount'] = $newk_jml;			
			$rec['amount'] = $newk_jml * $rs->fields['amount'];
			$rec['real_amount'] = $newk_jml * $rs->fields['amount'];
			$rec['sales_rs'] = $newk_jml * $rs->fields['amount'];
			$rec['sales_rs_orig'] = $newk_jml * $rs->fields['amount'];
			
			// handling untuk nilai jumlah NEGATIF
			if($newk_jml < 0)
			{
				if($rec['amount'] > 0) // kalau harga nilainya positif harus di-negatif-kan
				{
					$rec['amount'] 			= -1 * $rec['amount'];
					$rec['real_amount'] 	= -1 * $rec['real_amount'];
					$rec['sales_rs'] 		= -1 * $rec['sales_rs'];
					$rec['sales_rs_orig']   = -1 * $rec['sales_rs_orig'];
				}
			}			
			
			$rec['bill_type'] = 'n';
			$rec['modify_id'] = $_SESSION['userdata']->pid;
			$rec['create_id'] = $_SESSION['userdata']->pid;
			$rec['note'] = $note;
			
			$spt = "SELECT * FROM bill_patient_row WHERE 1=2";
			$rpt = $base->dbquery($spt);
			$sqli = $base->db->getInsertSQL($rpt,$rec);			
		}
		elseif($newk == '2')  // UNTUK ALAT
		{
			// cek tarif
			$etid = $base->dbgetone("SELECT etid FROM equipment_tarif WHERE eqid = ".$newk_id." AND hcid = ".$newk_hcid." AND fgid = ".$fgid." ");
		
			if($etid=='')
			{
				die('<script language="javascript">	alert(\'BELUM ADA TARIF\');	
						window.location.replace(\'?mod=kasir_lihat_bill&pid='.$pid.'&add_treatment=t&regpid='.$regpid.'&'.MYSID.'#lowest\');
					</script>');
			}
			
			$cost_dr = $base->dbgetone("SELECT cost_dr FROM equipment_tarif WHERE etid = ".$etid);
			if($newk_doctor_id >= 0) // nggga ada dokter
			{
				$cek = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'auto_cost_dr_added_to_sales_rs' ");
				if($cek == 't')
				{
					$msg = "alert('Tidak ada dokter yang dipilih. Sharing dokter akan otomatis ditambahkan pada Sharing RS.(Pada master tarif ada Share untuk dokter)');";
				}
				else
				{
					die('<script language="javascript">	alert(\'HARAP MEMILIH DOKTER\');	
							window.location.replace(\'?mod=kasir_lihat_bill&pid='.$pid.'&add_treatment=t&regpid='.$regpid.'&'.MYSID.'#lowest\');
						</script>');
				}
			}			
		
			$rec['regpid'] = $regpid;
			$rec['doctor_id'] = $newk_doctor_id;
			$rec['eqid'] = $newk_id;
			$rec['etid'] = $etid;
			$rec['numcount'] = $newk_jml;
			$rec['modify_id'] = $_SESSION['userdata']->pid;
			$rec['create_id'] = $_SESSION['userdata']->pid;
			$rec['is_tambahan_kasir'] = 't';
						
			$spt = "SELECT * FROM patient_alat WHERE 1=2";
			$rpt = $base->dbquery($spt);
			$sqli = $base->db->getInsertSQL($rpt,$rec);
		}
		elseif($newk == '3')  // UNTUK TINDAKAN
		{	
			if($newk_doctor_id != '')
			{
				$sqd = "select ttid from person where pid=".$newk_doctor_id;
				$ttid = $base->dbGetOne($sqd);
				if($ttid < 1) $ttid = 1;
			}
			else
				$ttid = 1;
				
			$sqh = "select pttid from poly_tdk_tarif where hcid=".$newk_hcid." AND ptiid=".$newk_id." AND fgid=".$fgid." and ttid=".$ttid;
			$vpttid = $base->dbGetOne($sqh);			
			
			if($vpttid == '')
			{
				die('<script language="javascript">	alert(\'BELUM ADA TARIF\');	
						window.location.replace(\'?mod=kasir_lihat_bill&pid='.$pid.'&add_treatment=t&regpid='.$regpid.'&'.MYSID.'#lowest\');
					</script>');
			}
			
			$rec['jumlah'] = $newk_jml;
			if($did == '29')  // kalau ambulance			
			{
				$sqli = array();
			
				$hcid = $base->dbgetone("SELECT hcid FROM vregpatient WHERE regpid=".$regpid);
											
				$rec['regpid'] = $regpid;
				$rec['doctor_id'] = '0';
				$rec['ptiid'] = $newk_id;
				$rec['status'] = '2';
				$rec['modify_id'] = $_SESSION['userdata']->pid;
				$rec['create_id'] = $_SESSION['userdata']->pid;
				$rec['pttid'] = $vpttid;
				$rec['is_tambahan_kasir'] = 't';			
						
				$spt = "SELECT * FROM patient_tindakan WHERE 1=2";
				$rpt = $base->dbquery($spt);
				$sqli[] = $base->db->getInsertSQL($rpt,$rec);	
				
				$pasien_rawat_inap = $base->dbgetone('SELECT is_inpatient FROM regpatient WHERE regpid = '.$regpid);
				if($pasien_rawat_inap=='t')
					$coacode = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ambulance_ip_coaid'");
				else
					$coacode = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ambulance_op_coaid'");
					
				$coaid = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE coacode='".$coacode."'");
					
				// KALO kelebihan jarak
				$jarak_lebih = $this->get_var('jrk_lbh');
				if($jarak_lebih > 0)
				{
					$km_price = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ambulance_per_kilometer'");
					$amount = $jarak_lebih * $km_price;			
					$sqli[] = "INSERT INTO bill_patient_row(regpid,coaid,bphid,bill_id,amount,sales_rs,numcount,title,description,modify_id,create_id)VALUES(".$regpid.",".$coaid.",41,-1,".$amount.", ".$amount.",".$jarak_lebih.",'(Tambahan dari Kasir)','Kelebihan Jarak Tempuh - ".$this->get_var('note')."',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.")";							
				}
				
				// Kalo Kelebihan waktu
				$waktu_lebih = $this->get_var('wkt_lbh');
				if($waktu_lebih > 0)
				{
					$wkt_price = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ambulance_per_waktu'");
					$amount = $wkt_price * $waktu_lebih;
					$sqli[] = "INSERT INTO bill_patient_row(regpid, coaid, bphid, bill_id, amount,sales_rs, numcount,title, description,modify_id,create_id) VALUES (".$regpid.",".$coaid.", 41, -1, ".$amount.", ".$amount.", ".$waktu_lebih.",'(Tambahan dari Kasir)', 'Kelebihan Waktu Tunggu',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.")";							
				}
				
				// BEGIN HAEKAL 20 Nov '07 : Kalo Ada Paramedis
				$is_paramedis = $this->get_var('jml_paramedis');
				if($is_paramedis!=NULL && $this->get_var('shift',0) > 0)
				{
					$jml_paramedis = $this->get_var('jml_paramedis');
					$shift = $this->get_var('shift');
					if($shift > 0 && $jml_paramedis > 0)
					{
						$per_paramedis = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname='ambulance_per_paramedis'");				
						$amount = $shift * $per_paramedis * $jml_paramedis;							
						$sqli[] = "INSERT INTO bill_patient_row(regpid, coaid, bphid, bill_id, amount,sales_rs, numcount,title, description,modify_id,create_id) VALUES (".$regpid.",".$coaid.", 41, -1, ".$amount.", ".$amount.", ".$jml_paramedis.",'(Tambahan dari Kasir)', 'Paramedis Ambulance',".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.")";
					}							
				}
				
				$base->db->beginTrans();
				if((is_array($sqli)) && ($sqli!='')) {
					$ok = TRUE;
					foreach($sqli as $k => $v) {
						if(!$ok) break;
						$ok = $base->dbQuery($v);
					}
				}
				
				if(!$ok || $base->db->debug) 
				{
					$base->db->rollBackTrans();	
					if( $base->db->debug )
						die('DEBUG');
						
					die('<script language="javascript">	alert(\'DATA GAGAL DISIMPAN\');	
							window.location.replace(\'?mod=kasir_lihat_bill&pid='.$pid.'&add_treatment=t&regpid='.$regpid.'&'.MYSID.'#lowest\');
						</script>');									
				} 
				else
				{		
					$base->db->commitTrans();	
					die('<script language="javascript">	alert(\'DATA SUDAH DISIMPAN\');	
							window.location.replace(\'?mod=kasir_lihat_bill&pid='.$pid.'&add_treatment=t&regpid='.$regpid.'&'.MYSID.'#lowest\');
						</script>');	
				}
				$base->kcfg['soft_error'] = false;		
				// untuk ambulance
				
			}
			else
			{								
				
				$cost_dr = $base->dbgetone("SELECT cost_dr FROM poly_tdk_tarif WHERE pttid = ".$vpttid);
				if($newk_doctor_id >= 0) // nggga ada dokter
				{
					$cek = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'auto_cost_dr_added_to_sales_rs' ");
					if($cek == 't')
					{
						$msg = "alert('Tidak ada dokter yang dipilih. Sharing dokter akan otomatis ditambahkan pada Sharing RS. (Pada master tarif ada Share untuk dokter)');";
					}
					else
					{
						die('<script language="javascript">	alert(\'HARAP MEMILIH DOKTER\');	
								window.location.replace(\'?mod=kasir_lihat_bill&pid='.$pid.'&add_treatment=t&regpid='.$regpid.'&'.MYSID.'#lowest\');
							</script>');
					}
				}			
				
				$rec['regpid'] = $regpid;
				$rec['doctor_id'] = $newk_doctor_id;
				$rec['ptiid'] = $newk_id;
				$rec['status'] = 'null';
				$rec['modify_id'] = $_SESSION['userdata']->pid;
				$rec['create_id'] = $_SESSION['userdata']->pid;
				$rec['pttid'] = $vpttid;
				$rec['is_tambahan_kasir'] = 't';
				
				//tambahan jika oncall
				$regsql = "SELECT is_phone_call 
						   FROM regpatient WHERE regpid=$regpid";
				$regres = $base->dbQuery($regsql);
				$oncall   = $regres->fields['is_phone_call'];
				if($oncall=='t'){
					$oncall_persen = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'oncall_konsul_percen'");
					if($oncall_persen=='') $oncall_persen = 0;
					$rec['is_oncall']      = 't';
					$rec['persentase_penambah_tarif'] = $oncall_persen;
				}
				
				$spt = "SELECT * FROM patient_tindakan WHERE 1=2";
				$rpt = $base->dbquery($spt);
				$sqli = $base->db->getInsertSQL($rpt,$rec);	
			}
		}
		elseif($newk == '4') // UNTUK LAB 
		{
			$sql = "select * from laboratory_order_chem where 1=2";
			$rs  = $base->dbquery($sql);
			
			$sql = "select nextval('laboratory_order_chem_locid_seq')";
			$newlocid = $base->dbGetOne($sql);
			
			//insert into laboratory_order_chem
			$record2['locid'] 			= $newlocid;
			$record2['regpid'] 			= $regpid;
			$record2['lpid'] 				= $newk_id;
			$record2['modify_id'] 	= $_SESSION['userdata']->pid;
			$record2['create_id'] 	= $_SESSION['userdata']->pid;
			$record2['order_date'] 	= date('Y-m-d H:i:s');			
				
			$sql = "select * from laboratory_order_chem where locid = -1";
			$rs = $base->dbquery($sql);
			$sqli = $base->db->getInsertSql($rs,$record2);
			$ok = $base->dbquery($sqli);
			
			$sqd = "SELECT b.tarif 
							FROM laboratory_tarif b
							WHERE b.hcid = $newk_hcid AND b.lpid = $newk_id AND fgid = $fgid";
			$rd = $base->dbquery($sqd);
			$harga = $rd->fields['tarif'];
			
			$sqli = "INSERT INTO laboratory_order_chem_detail(locid,lpid,modify_id,create_id,harga_rujukan,is_bill) 
															VALUES($newlocid,$newk_id,".$_SESSION['userdata']->pid.",".$_SESSION['userdata']->pid.", $harga, true)";	
			$ok = $base->dbquery($sqli);
			
			$recConfirm['is_valid'] = 't';
			$sql = "select * from laboratory_order_chem where locid = $newlocid";
			$rs = $base->dbquery($sql);
			$sqli = $base->db->getUpdateSql($rs,$recConfirm);				
		}
		elseif($newk == '17') // UNTUK MISCELLANEOUS
		{
			$pasien_rawat_inap = $base->dbgetone('SELECT is_inpatient FROM regpatient WHERE regpid = '.$regpid);
			if($pasien_rawat_inap=='t')
				$coaid = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account='MY_INCOME_MISC_IP'");
			else
				$coaid = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account='MY_INCOME_MISC_OP'");
				
			$rec['regpid'] = $regpid;
			$rec['bphid'] = $newk;
			$rec['bill_id'] = 0;
			$rec['coaid'] = $coaid;
			$rec['title'] = '(Tambahan dari Kasir)';
			$rec['doctor_id'] = $newk_doctor_id;
			$rec['description'] = $this->get_var('tambahan');
			
			$rec['numcount'] = $newk_jml;
			$rec['amount'] 			= $this->get_var('tambahan_harga');
			$rec['real_amount'] 	= $this->get_var('tambahan_harga');
			$rec['sales_rs'] 		= $this->get_var('tambahan_harga');
			$rec['sales_rs_orig']   = $this->get_var('tambahan_harga');
					
			// handling untuk nilai jumlah NEGATIF
			if($newk_jml < 0)
			{
				if($this->get_var('tambahan_harga') > 0) // kalau harga nilainya positif harus di-negatif-kan
				{
					$rec['amount'] 			= -1 * $rec['amount'];
					$rec['real_amount'] 	= -1 * $rec['real_amount'];
					$rec['sales_rs'] 		= -1 * $rec['sales_rs'];
					$rec['sales_rs_orig']   = -1 * $rec['sales_rs_orig'];
				}
			}
			
			$rec['bill_type'] = 'n';			
			$rec['modify_id'] = $_SESSION['userdata']->pid;
			$rec['create_id'] = $_SESSION['userdata']->pid;
			$rec['note'] = $note;
			
			$spt = "SELECT * FROM bill_patient_row WHERE 1=2";
			$rpt = $base->dbquery($spt);
			$sqli = $base->db->getInsertSQL($rpt,$rec);			
			
		}
		elseif($newk == '5') // UNTUK RADIOLOGI
		{
		
		//yahya
		///kumaha ieu teu acan aya.. hihi
		}
		
		//echo '<pre>';
		//print_r($rec);
		//echo '</pre>';
		$ok = $base->dbquery($sqli);
		
		if($base->db->debug == true)
		{
			$base->db->rollBackTrans();
			die('DEBUG');
		}
		
		if($ok)
		{
			$base->db->commitTrans();
			die('<script language="javascript">	'.$msg.'alert(\'DATA SUDAH DISIMPAN\');	
					window.location.replace(\'?mod=kasir_lihat_bill&pid='.$pid.'&add_treatment=t&regpid='.$regpid.'&'.MYSID.'#lowest\');
				</script>');
		}
		else
		{
			$base->db->rollBackTrans();
			die('<script language="javascript">	alert(\'DATA GAGAL DISIMPAN\');	
					window.location.replace(\'?mod=kasir_lihat_bill&pid='.$pid.'&add_treatment=t&regpid='.$regpid.'&'.MYSID.'#lowest\');
				</script>');
		}
	} // }}} //
	

    // {{{ sub_lihat_bill()

    /**
     * Lihat bill pasien
     *
     * @param object $base An instance of Base object.
     *
     * @access public
     */
    function sub_lihat_bill($base)
    {		
		//$base->db->debug = true;
		$pid    = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$mod = 'kasir_act_add_bill';
		$referrer = $this->get_var('referrer', 'kasir');
		$editmode = $this->get_var('editmode', 'y');
		$step = $this->get_var('step');
		
		$tpl = $base->_get_tpl('bill_rawat_jalan.html');
		
		$tpl->assign(array(
			'DISP_ADMIN'	=> ($_SESSION['userdata']->is_admin=='t')?'':'none',
			'NOMENU'		=> ($this->get_var('from')=='apotek')?'_nomenu':'',
			'FROM'			=> $this->get_var('from'),
		));	
						
		$sqr = "select b.fgid from regpatient a,insurance_firm b where a.ifirm_id = b.ifirm_id AND a.regpid=".$regpid;
		$fgid_t = $base->dbGetOne($sqr);	
		if($fgid_t=='') $fgid_t = 1;
				
		$hcid_pas = $this->get_patient_hcid($base,$regpid);
		
		$tpl->defineDynamicBlock(array(
				'list_paket',
				'row',
				'pdetail',
				'block_jaminan_kelas',
				'block_edit_step'
		));
		
		$sqllistpaket = "SELECT a.text_for_bill, a.is_processed, COUNT(b.bprid) as ada
						 FROM paket_pasien a 
						 		LEFT JOIN bill_patient_row b ON a.regpid = b.regpid AND a.ppid = b.ppid
						 WHERE a.regpid = ".$regpid." AND b.bpid IS NULL
						 GROUP BY a.text_for_bill, a.is_processed";
		$rslist_paket = $base->dbquery($sqllistpaket);
		if($rslist_paket->EOF)
			$tpl->assign(array(
					'list_paket' => '',
					'DISPLISTPAKET' => 'display:none',
			));
		$i = 1;
		$is_processed = true;
		while(!$rslist_paket->EOF)
		{
			$tpl->assignDynamic('list_paket',array(
				'VLISTPAKET' => ($i++).'. '.$rslist_paket->fields['text_for_bill'],
			));
			
			if($rslist_paket->fields['is_processed']!='t' || $rslist_paket->fields['ada'] < 1) 
				$is_processed = false;
			
			$tpl->parseConcatDynamic('list_paket');
			$rslist_paket->movenext();
		}
		
		if(!$is_processed)
			$check_paket_calc = "alert('Tidak bisa menyimpan data karena ada PAKET yang belum diproses.'); return false;";
		else
			$check_paket_calc = '';
		
		$tpl->assign(array(
			'CHECKPAKETCALCULATE'	=> $check_paket_calc,
			'ASKESKATASTROFIK'	=> ($fgid_t==3)?'<label><input type="checkbox" name="katastrofik" id="katastrofik" onchange="use_katastrofik();" value="true" />DIAGNOSA KATASTROFIK </label>':'',
		));
		
		/* dadan @ 4 mar 05 */		
		if($referrer != 'keuangan')
		{
			$cur_bphid = $this->get_var('cb_bphid');
			$sql = "(select '[".$base->getLang('Semua')."]' as hdrname,0 as bphid)
					UNION ALL
					(SELECT hdrname,bphid FROM bill_patient_header 
					 WHERE bphid in(SELECT DISTINCT bphid FROM bill_patient_row WHERE regpid = ".$regpid.")
					 ORDER BY hdrname)";
			$rs_bphid = $base->dbQuery($sql);
			$onchan = "document.location='?mod=kasir_lihat_bill&pid=".$pid."&regpid=".$regpid."&cb_bphid='+this.value+'&".MYSID."';";
			$cb_bphid = $rs_bphid->getMenu2('cb_bphid',$cur_bphid,false,false,0,'onChange="'.$onchan.'" class="textbox"');
			$ifirm_name = $this->get_firm_name_by_reg($base,$regpid);
			$tpl->assign(array(
				'SELECT_BPHID' 	=> $base->getLang("Biaya pelayanan")."&nbsp;".$cb_bphid,
				'DISP_DISC'		=> ($ifirm_name=='')?'':'none',
				//'DISP_DISC'		=> 'none',
			));
			
			// MERGE bill bayi ke ibunya.
			// dadan. 2006-07-25
			
			// FIND out mom's pid
			$sql = "SELECT 	* FROM mom_child
					WHERE 	child_regpid=".$regpid."
							OR regpid=".$regpid.";
					";
			$rsmc = $base->dbQuery($sql);
			if(!$rsmc->EOF)
			{	
				// c = child;	m = mom;				
				$mpid 		= $rsmc->fields['mompid'];
				$mregpid 	= $rsmc->fields['regpid'];
				$cpid 		= $rsmc->fields['childpid'];
				$cregpid 	= $rsmc->fields['child_regpid'];
				
				// AND mom's bill shouldn't been closed
				$sql = "SELECT DISTINCT 'open' FROM bill_patient_row WHERE regpid=".$mregpid." AND bpid IS NULL";
				$open = $base->dbGetOne($sql);
				if($open!='') // BILL ibu masih available
					$merge_butt = '<input type="button" name="Button" value="'.$base->getLang('Pindahkan Tagihan Bayi ke Tagihan Ibu').'" class="red" onClick="if(window.confirm(\''.$base->getLang('Gabung tagihan').' ?\'))window.location.replace(\'?mod=bill_merge_baby_to_mom&cregpid='.$cregpid.'&mregpid='.$mregpid.'&cpid='.$cpid.'&mpid='.$mpid.'&discharge_bayi=\'+document.getElementById(\'discharge_bayi\').checked+\''.'&'.MYSID.'\');">';
				else
					$merge_butt = '<input type="button" name="Button" value="'.$base->getLang('Pindahkan Tagihan Bayi ke Tagihan Ibu').'" class="buttons" onClick="window.alert(\''.$base->getLang('Tagihan bayi tidak bisa disatukan dengan ibu, karena tagihan ibu sudah ditutup').'.\');">';
				// AND child's bill shouldn't been closed
				$sql = "SELECT DISTINCT 'open' FROM bill_patient_row WHERE regpid=".$cregpid." AND bpid IS NULL";
				$copen = $base->dbGetOne($sql);
				if($copen=='') // BILL bayi masih available
					$merge_butt = '<input type="button" name="Button" value="'.$base->getLang('Pindahkan Tagihan Bayi ke Tagihan Ibu').'" class="buttons" onClick="window.alert(\''.$base->getLang('Tagihan bayi tidak bisa disatukan dengan ibu, karena tagihan bayi sudah ditutup').'.\');">';
					
				$tplb = $base->_get_tpl('bill_merge_baby_to_mom.html');
				
				// cancel merge bayi  ------- START
				$cek_billed = $base->dbgetone("SELECT count(bpid) FROM bill_patient_row WHERE old_regpid IS NOT NULL AND regpid=".$regpid);				
				$cek_merge = $base->dbgetone("SELECT COUNT(old_regpid) FROM bill_patient_row WHERE regpid = ".$regpid);
				
				if($cek_merge > 0 && $cek_billed == 0)
				{
					$cancel_merge_butt = '<input type="button" value="Cancel '.$base->getLang('Merge Bayi').'" class="buttons" 
									onclick="alert(\'Cancel Merge Bill?\');NewWindow(\'?mod=auth_cancel_merge_bill&bayi=yes&regpid='.$regpid.'&'.MYSID.'\',\'edit_penjamin\',800,300,\'yes\');">';
				}
				else
				{
					$cancel_merge_butt = '';
				}
				// cancel merge bayi  ------- END
				
				$tplb->assign(array(
					'CPID'			=> $cpid,
					'CREGPID'		=> $cregpid,
					'MPID'			=> $mpid,
					'MREGPID'		=> $mregpid,
					'MERGE_BUTT'	=> $merge_butt,
					'CANCELMERGEBAYI'	=> $cancel_merge_butt,
					'Bayi'			=> $base->getLang('Bayi'),
					'Ibu'			=> $base->getLang('Ibu'),
					'No.Registrasi'	=> $base->getLang('No.Registrasi'),
					'Tutup Kunjungan Bayi'=> $base->getLang('Tutup Kunjungan Bayi'),
				));
				$tpl->assign(array(
					'BABY_TO_MOM'	=> array($tplb , 'template'),
				));
			}
			else
			{
				$tpl->assign(array(
					'BABY_TO_MOM'	=> '',
				));
			}
		}
		else
		{
			$tpl->assign(array(
				'SELECT_BPHID' 	=> "",
				'DISP_DISC'		=> 'none',
			));
			
			// MERGE bill bayi ke ibunya.
			// dadan. 2006-07-25
			
			// FIND out mom's pid
			$sql = "SELECT 	* FROM mom_child
					WHERE 	child_regpid=".$regpid."
							OR regpid=".$regpid.";
					";
			$rsmc = $base->dbQuery($sql);
			if(!$rsmc->EOF)
			{	
				// c = child;	m = mom;				
				$mpid 		= $rsmc->fields['mompid'];
				$mregpid 	= $rsmc->fields['regpid'];
				$cpid 		= $rsmc->fields['childpid'];
				$cregpid 	= $rsmc->fields['child_regpid'];
				
				// AND mom's bill shouldn't been closed
				$sql = "SELECT DISTINCT 'open' FROM bill_patient_row WHERE regpid=".$mregpid." AND bpid IS NULL";
				$open = $base->dbGetOne($sql);
				if($open!='') // BILL ibu masih available
					$merge_butt = '<input type="button" name="Button" value="'.$base->getLang('Pindahkan Tagihan Bayi ke Tagihan Ibu').'" class="buttons" onClick="if(window.confirm(\''.$base->getLang('Gabung tagihan').' ?\'))window.location.replace(\'?mod=bill_merge_baby_to_mom&cregpid='.$cregpid.'&mregpid='.$mregpid.'&cpid='.$cpid.'&mpid='.$mpid.'&discharge_bayi=\'+document.getElementById(\'discharge_bayi\').checked+\''.'&'.MYSID.'\');">';
				else
					$merge_butt = '<input type="button" name="Button" value="'.$base->getLang('Pindahkan Tagihan Bayi ke Tagihan Ibu').'" class="buttons" onClick="window.alert(\''.$base->getLang('Tagihan bayi tidak bisa disatukan dengan ibu, karena tagihan ibu sudah ditutup').'.\');">';
				// AND child's bill shouldn't been closed
				$sql = "SELECT DISTINCT 'open' FROM bill_patient_row WHERE regpid=".$cregpid." AND bpid IS NULL";
				$copen = $base->dbGetOne($sql);
				if($copen=='') // BILL bayi masih available
					$merge_butt = '<input type="button" name="Button" value="'.$base->getLang('Pindahkan Tagihan Bayi ke Tagihan Ibu').'" class="buttons" onClick="window.alert(\''.$base->getLang('Tagihan bayi tidak bisa disatukan dengan ibu, karena tagihan bayi sudah ditutup').'.\');">';
					
				$tplb = $base->_get_tpl('bill_merge_baby_to_mom.html');
				
				$tplb->assign(array(
					'CPID'			=> $cpid,
					'CREGPID'		=> $cregpid,
					'MPID'			=> $mpid,
					'MREGPID'		=> $mregpid,
					'MERGE_BUTT'	=> $merge_butt,
					'Bayi'			=> $base->getLang('Bayi'),
					'Ibu'			=> $base->getLang('Ibu'),
					'No.Registrasi'	=> $base->getLang('No.Registrasi'),
					'Tutup Kunjungan Bayi'=> $base->getLang('Tutup Kunjungan Bayi'),
				));
				$tpl->assign(array(
					'BABY_TO_MOM'	=> array($tplb , 'template'),
				));
			}
			else
			{
				$tpl->assign(array(
					'BABY_TO_MOM'	=> '',
				));
			}
			
		}
		/* dadan @ 4 mar 05 */
		
		//EDIT TAGIHAN
		$edit_tgl_butt = '<input type="button" name="Button" value="Edit '.$base->getLang('Tanggal').'" class="buttons" 
						onClick="NewWindow(\'?mod=bill_list_tanggal&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'\',\'edit_tanggal\',800,600,\'yes\');">&nbsp;';
		$tpl->assign(array(
			'EDIT_TANGGAL'	=> $edit_tgl_butt,
		));
				// yahya
			$cek_merge = $base->dbgetone("SELECT COALESCE(from_regpid,0) FROM bill_patient_row WHERE regpid = ".$regpid." AND COALESCE(from_regpid,0)<>0 LIMIT 1");
			if($cek_merge > 0)
			{
				$tpl->assign(array(
				'CANCEL_MERGE_BILL' => '<input type="button" value="Cancel '.$base->getLang('Merge Bill').'" class="buttons" 
										onclick="alert(\'Cancel Merge Bill?\');NewWindow(\'?mod=auth_cancel_merge_bill&regpid='.$regpid.'&'.MYSID.'\',\'edit_penjamin\',800,300,\'yes\');">',
				));
			}
			else
			{
				$tpl->assign(array(
				'CANCEL_MERGE_BILL' => '',
				));
			}
			
        $billEditMode = 'false';
        $billSaved = 'false';
        $bill_status = $base->dbGetOne('SELECT bill_status FROM regpatient WHERE regpid = '. $regpid);
        if ($referrer == 'keuangan' && $bill_status != 2)
        {
            $step = $this->get_var('step', '');
            $is_new = $this->get_var('is_new', 'n');

            if (!isset($_SESSION['keuangan_data']['step']) || $is_new == 'y')
            {
                $_SESSION['keuangan_data']['step'] = '';
                $_SESSION['keuangan_data']['bill_status_saved'] = false;
            }

            if (!empty($step))
            {
                $_SESSION['keuangan_data']['step'] = $step;
                $billEditMode = 'true';
                $_SESSION['keuangan_data']['bill_status_saved'] = false;
            }
            else
            {
                if (!empty($_SESSION['keuangan_data']['step']) &&
                    $_SESSION['keuangan_data']['bill_status_saved'])
                {
                    $billEditMode = 'false';
                    $_SESSION['keuangan_data']['bill_status_saved'] = false;
                } elseif ($is_new != 'y') {
                    $billEditMode = 'true';
                }
            }

            $billSaved = $_SESSION['keuangan_data']['bill_status_saved'] ?
                         'true' : 'false';

            $steps = array(
						array(
							'text'  => $base->getLang('Tambah Komponen Biaya'),
							'name'  => 'tbhkom'
						),
						array(
							'text'  => $base->getLang('Jaminan Kelas Perawatan'),
							'name'  => 'jaminkelas'
						),
						array(
							'text'  => 'Edit '.$base->getLang('Tagihan'),
							'name'  => 'edittagihan'
						)
					);

            $sql = "SELECT is_inpatient, ifirm_id FROM regpatient WHERE regpid = $regpid ";
            $res = $base->dbQuery($sql);
            $row = $res->fetchRow();
            if ($row)
            {
                if ($row['is_inpatient'] == 'f' || !isset($row['ifirm_id']))
                {
                    unset($steps[1]);
                }
            }

            $vSteps = "<ol>\n";
            foreach ($steps as $kstep => $step) {
                $href = "?mod=kasir_lihat_bill&pid=$pid&regpid=$regpid&step={$step['name']}&" . MYSID;
				if($step['name']=='jaminkelas')
					$vSteps .= '<li><a href="#" onClick="window.alert(\''.$base->getLang('Jaminan Kelas Perawatan dilakukan dikasir \nsetelah pasien dikeluarkan').'\');">'.$step['text'].'</a></li>';
				else
                	$vSteps .= sprintf('<li><a href="%s" title="%s" onClick="return checkMode(this.href);">%s</a></li>'."\n",
                                   $href, $step['text'],
                                   $_SESSION['keuangan_data']['step'] == $step['name'] ?
                                   '<font color="#ff0000"><b>' . $step['text'] . '</b></font>' :
                                   $step['text']);
            }
            $vSteps .= "</ol>\n";

            $mod = 'keuangan_patient&cmd=bill_status_confirm';

            if ($_SESSION['keuangan_data']['step'] != 'jaminkelas' || $row['is_inpatient'] == 'f' || !isset($row['ifirm_id']))
            {
                $tpl->assign('block_jaminan_kelas', '<input type="hidden" name="jkid" value="">');
            }

            if ($_SESSION['keuangan_data']['step'] == 'edittagihan')
            {
                $editmode = 'y';
            }
			
			$validator = $base->getLang('Validator');
			$vvalidator = $base->dbGetOne("SELECT CASE WHEN a.validator_id IS NOT NULL THEN (SELECT ':&nbsp;'||name_real FROM person WHERE pid=a.validator_id) ELSE NULL END as validator FROM regpatient a WHERE regpid=".$regpid);
        }
        else
        {
            $tpl->assign('block_edit_step', '');
        }
		// if ($referrer == 'keuangan' && $bill_status != 2)

				$tpl->assign('V_STEPS', $vSteps);
        $tpl->assign(array(
            'EDITMODE'  => $billEditMode,
            'BILLSAVED' => $billSaved,
						'VALIDATOR'	=> $validator,
						'VVALIDATOR'	=> $vvalidator,
        ));

        //edit / not edit mode		
        if ($editmode != 'y')
        {
            $tipeisi = 'button';
            //$tpl->assign('EDITMODE', 'false');
        }
        else
        {
            $tipeisi = 'text';
        }

        /*{{{ bill biasa*/
        $id_doc = '';
        $max    = 0; //nomer
        $max_mcu= 0; //nomer mcu
        $tothrg = 0; //total harga

        $bpid = $this->get_var('bpid');

        if ($bpid == '')
        {
            $tpl->assign('JAVA','');
        }
        else
        {
            $tpl->assign("JAVA","<script language=\"javascript\">if (confirm('Print ".$base->getLang('Tagihan')." ?')) popFullScreen('?mod=kasir_preview_bill&regpid={$regpid}&pid={$pid}&bpid={$bpid}&".MYSID."');</script>");
        }

        $this->_fill_static_bill($base,$tpl,$regpid);
        $this->_fill_dynamic_bill($base,$regpid,$pid,$id_doc,$tpl);

        //cari apakah ini pasien perusahaan ...
        $sqlp = "SELECT ifirm_id,is_inpatient,ins_pay_type,is_check_paket FROM regpatient WHERE regpid=$regpid";
        $rsr = $base->dbquery($sqlp);
        $myifirm_id = $rsr->fields['ifirm_id'];
        $is_inpatient = $rsr->fields['is_inpatient'];
				$ins_pay_type = $rsr->fields['ins_pay_type'];		
		
				$apakah_paket = $base->dbGetOne("SELECT DISTINCT regpid FROM regpatient_package WHERE regpid=".$regpid);		
				if($mod=='kasir_act_add_bill' && $is_inpatient=='f' && $apakah_paket != NULL)
				{			
					$tpl->assign('is_check_paket', $rsr->fields['is_check_paket']);
				}
				else
				{
					$tpl->assign('is_check_paket', 't');
				}		
						
				if ($myifirm_id == '')
        {
            $myifirm_id = 'NULL';
            $tpl->assign('block_jaminan_kelas', '<input type="hidden" name="jkid" value="">');
        }

        $jkid = intval($this->get_var('jkid',0));
				/***** CHECK untuk patient perusahaan dan rawat inap ******/
				if($is_inpatient == 't' && $jkid == 0)
				{
					$jkid = $base->dbGetOne("	SELECT a.hcid FROM   vhotel_bed a, regpatient b
													WHERE  a.hbid = b.current_bed_nr AND b.regpid=".$regpid);
					$this->Q['jkid'] = $jkid;
				}
		
		
				// HANDLE buat billing yg lebih dari 1000 row / line
				$sql = "SELECT COUNT(*) AS jum_bpr FROM bill_patient_row WHERE regpid=".$regpid." AND bpid IS NULL";
				$jum_bpr = $base->dbGetOne($sql);
				if($jum_bpr > 3000)
				{
					$sql_limit = " LIMIT 3000";
					$msg2 = "alert('Pasien masih punya tagihan lainnya, yang akan ditampilkan setelah bill ini disimpan/submit');";
				}
				$tpl->assign('MSG2' , $msg2);
		
				// copy query from pa luki	
				$sql="SELECT
										a.*, c.ifirm_id, 
										b.hdrname, b.tblname, b.fldname, b.is_show						
										,(CASE WHEN a.numcount > 0 OR (a.numcount < 0 AND a.bphid NOT IN (16,40))  THEN  -- untuk selisih kelas jaminan
												get_bill_price_braw(a.bphid, a.bill_id, $jkid, a.title, $myifirm_id, a.bphid_type, (SELECT i.ttid FROM person i WHERE i.pid=a.doctor_id), c.fgid) 
										 ELSE
												get_bill_price_braw(a.bphid, (SELECT bill_id FROM bill_patient_row WHERE bprid = a.retur_bprid), $jkid, a.title, $myifirm_id, a.bphid_type, (SELECT i.ttid FROM person i WHERE i.pid=a.doctor_id), c.fgid) 
										 END) * a.numcount AS tarifkelas 
										, (CASE WHEN a.bphid = 16 THEN 't'
										 ELSE NULL END
										) as must_show
										, (CASE WHEN a.bphid=16 OR a.bphid=29 THEN x.is_dijamin ELSE 'f' END) AS is_dijamin
										 , (SELECT j.tarif_tdk FROM poly_tdk_tarif j WHERE j.pttid=d.pttid) AS tarif_awal,
										 d.is_subspecialist					
						FROM bill_patient_row a JOIN bill_patient_header b ON (a.bphid=b.bphid)
									JOIN regpatient c ON (a.regpid=c.regpid)
									LEFT JOIN transaksi_d x ON (x.kode_trans_d=a.bill_id)
									-- tambah
									LEFT JOIN patient_tindakan d ON (c.regpid=d.regpid AND a.bill_id=d.ptid AND a.bphid=3)
									/*LEFT JOIN poly_tdk_list e ON (d.ptiid=e.ptiid)
									LEFT JOIN poly_tdk_tarif g ON (e.ptiid=g.ptiid 
										AND g.hcid=c.req_hcid
										 and g.fgid=c.fgid and g.ttid=(SELECT h.ttid FROM person h WHERE h.pid=c.doctor_id)
										)*/
						
						WHERE a.bpid IS NULL AND a.is_billed='f' AND a.regpid='$regpid' --AND a.is_paket='f' 
									AND a.parent_bprid IS NULL
									AND COALESCE(a.is_paid,'f')='f'
						";
		
		if(!empty($cur_bphid)) $sql .= " AND b.bphid=".$cur_bphid;
		
		
		# FOR ONLY KASIR APOTEK DAN BIAYA APOTEK (NOT INCLUDING CONSUMABLE)
		if($this->get_var('from') == 'apotek')
			$sql .= "AND (SELECT z.is_apotek 
					 FROM transaksi_d x, transaksi y, mst_otoritas_d z 
					 WHERE x.kode_trans = y.kode_trans AND 
								 y.kode_gk = z.kode_otoritas_d AND 
								 x.kode_trans_d = a.bill_id) = '1'";
								 
		$sql .= " ORDER BY a.bphid, a.input_date, a.description
				";
		$sql .= $sql_limit;
        
		//echo '<pre>'. $sql."</pre><br>";
        
        $rs = $base->dbquery($sql);		
		
        $baru=true;
        if($rs->EOF) $baru=false;
		
		if(!$baru)
		{
			$tpl->assign(array(
				'EDIT_PENJAMIN' => '',
				'VDEFAULT_DISCOUNT'	=> '',
			));
		}
		else
		{
			$tpl->assign(array(
				'EDIT_PENJAMIN' => '<input type="button" value="Edit '.$base->getLang('Penjamin').'" class="buttons" 
									onclick="alert(\'Edit Penjamin?\');NewWindow(\'?mod=auth_edit_penjamin&regpid='.$regpid.'&'.MYSID.'\',\'edit_penjamin\',800,300,\'yes\');">',
				'VDEFAULT_DISCOUNT'	=> 'Discount % ',
			));
		}

        $isMcu = false;
        $sqlMcu = 'SELECT b.paket_name, b.tarif, b.mpid, b.discount_p '.
                  'FROM mcu_pasien a, mcu_paket b ' .
                  'WHERE a.mpid = b.mpid AND a.regpid = ' . $regpid;
        $rsMcu = $base->dbQuery($sqlMcu);
        $mcuPaketList = array();
        if (!$rsMcu->EOF)
        {
            $isMcu = true;
            $sqlListMcu = 'SELECT a.*,b.module_name,b.tarif as trf ' .
                          'FROM mcu_paket_d a,mcu_module b ' .
                          'WHERE a.mmid=b.mmid AND '.
                                "mpid={$rsMcu->fields['mpid']} ".
                          'ORDER BY a.mpdid';
            $resListMcu = $base->dbQuery($sqlListMcu);
            while($row = $resListMcu->fetchRow()) {
                if(($row['mmid']=='8')||($row['mmid']=='9')) {
                    $data= unserialize($row['data']);
                    //print_r($data);
                }
                $mcuPaketList[] = $row;
            }
        }

        // Tanda untuk komponen biaya yang tidak dijamin, untuk pasien perusahaan.
        $except = '<img src="images/icon/rp.gif" ' .
                       'align="absmiddle" alt="no-insurrance" ' .
                       'title="'.$base->getLang('Komponen tidak dijamin oleh perusahaan/asuransi').'">';

		$oval = '';
		$obil = '';
		$realtot = 0;
		$i = 1;
		$totax = 0;
    while (!$rs->EOF)
    {
	  $potongan = 0;
	  
        // Khusus untuk yang paket rawat, jika bukan lewat.
      if ($rs->fields['must_show'] == 'f')
      {	  		  		
         $rs->moveNext();
         continue;
      }
		#echo 'bphid : '.$oval .' != '. $rs->fields['bphid'].'<br>';
      if ($oval != $rs->fields['bphid'])
      {	  	
        // Todo: Harus dibuat juga hidden field, yang berisi detail dari paket mcu,
        // sehingga saat menyimpan bill bisa diupdate.
        //mcu/*{{{*/
        if ($rs->fields['bphid'] == 27)
        {
          $addtitle = '
            <tr align="center">
            <td align="center" bgcolor="#F5F5F5">&nbsp;</td>
            <td align="right" bgcolor="#F5F5F5">&nbsp;</td>
            <td align="left" bgcolor="#F5F5F5">'.$rsMcu->fields['paket_name'].'</td>
            <td align="center" bgcolor="#F5F5F5"><strong>1</strong></td>
            <td align="right" bgcolor="#F5F5F5">&nbsp;<strong>'.$rsMcu->fields['tarif'].'</strong></td>
			<td align="center" valign="top" bgcolor="#F5F5F5">&nbsp;</td>
            <td align="right" bgcolor="#F5F5F5"><strong>0&nbsp;</strong></td>
            <td align="right" bgcolor="#F5F5F5"><strong>'.$rsMcu->fields['tarif'].'</strong></td>
            <td align="center" bgcolor="#F5F5F5"><strong>Normal&nbsp;</strong></td>
            </tr>
            ';          

          $mcu_title='<tr><td colspan="11" align="center"><strong>(Medical Check Up)</strong></td></tr>'.
                     '<tr><td colspan="11" class="subhead_double_thin"><b>'.$base->getLang($rs->fields['hdrname']).'</b></td></tr>'.$addtitle;
					 
        }
        else/*}}}*/
          $tpl->assignDynamic('row','TRTITLE', '<tr><td colspan="11" class="subhead_double_thin"><b>'.$base->getLang($rs->fields['hdrname'])."</b></td></tr>");

        $oval = $rs->fields['bphid'];
        $sp = '';
        $obil = $rs->fields['bill_id'];

      }
      else
      {
        $tpl->assignDynamic('row','TRTITLE','');
        if ($obil != $rs->fields['bill_id'])
        {
          $obil = $rs->fields['bill_id'];
          $sp = '';
        }
        elseif ($rs->fields['is_show'] != 'f')
        {
          $sp = " &nbsp;&nbsp;&nbsp; ";
        }
        else
        {
          $sp = '';
        }
      }
      //mcu/*{{{*/
      if(($oval == 27)||((($rs->fields['bphid']==4)||($rs->fields['bphid']==5))&&($isMcu)&&$rs->fields['doctor_id']==''))
      {
        $max++;

        //bprid
        $mcu_value.='<input type="hidden" name="bprid['.$max.']" value="'.$rs->fields['bprid'].'">' . "\n";

        //bill tipe
        $mcu_value.='<input type="hidden" name="bill_type['.$max.']" value="n">' . "\n";

        //harga
        $mcu_value.='<input type="hidden" name="harga['.$max.']" value="';
        $mcu_value.=($rs->fields['numcount']>0) ? ($rs->fields['amount']/$rs->fields['numcount']) : 0;
        $mcu_value.='">' . "\n";

        //sharga
        $mcu_value.='<input type="hidden" name="sharga['.$max.']" id="sharga['.$max.']" value="';
        $mcu_value.=($rs->fields['amount']>0) ? $rs->fields['amount'] : 0;
        $mcu_value.='">' . "\n";

        //potongan
        $mcu_value.='<input type="hidden" name="potongan['.$max.']" value="0">' . "\n";

        //amount
        $mcu_value.='<input type="hidden" name="amount['.$max.']" value="'.$rs->fields['amount'].'">' . "\n";

        //jumlah
        $mcu_value.='<input type="hidden" name="jumlah['.$max.']" value="'.$rs->fields['amount'].'">' . "\n";

          $rs->moveNext();
          continue;
      }/*}}}*/
		
      $numc = $rs->fields['numcount'];
      if (($is_inpatient == 'f') && ($myifirm_id != '') && ($myifirm_id != 'NULL'))
      {	  	
        //$vpot = round($rs->fields['amount'] * $numc);
        $rs->fields['tarifkelas'] = $rs->fields['amount'];				
      }
      elseif (($is_inpatient == 't') && ($myifirm_id != '') && ($myifirm_id != 'NULL') && (floatval($rs->fields['tarifkelas']) == 0))
      {
        //$vpot = round($rs->fields['amount'] * $numc);
				if($rs->fields['bphid'] == 10 || $rs->fields['bphid'] == 11)
				{
					$rs->fields['tarifkelas'] = $this->hitung_tarif_kelas_operasi($base, $rs->fields['bphid'], $rs->fields['bill_id'], $jkid, $rs->fields['title']);								
				}
				else
				{			
							$rs->fields['tarifkelas'] = $rs->fields['amount'];					
					if($rs->fields['tarifkelas'] == 0)
						$rs->fields['tarifkelas'] = $rs->fields['real_amount'];							
					#echo $rs->fields['tarifkelas'].' => '.$rs->fields['description'].' => <br>';	
				}
      }
	  
	  //echo "bphid : ".$rs->fields['bphid']."<br>";
	  //echo "is_askes : ".$myifirm_id."<br>";
	  	$vpot = ($rs->fields['tarifkelas'] * $numc);						
		if($myifirm_id != '')
		{
			$is_askes = $this->check_firm_is_askes($base,$myifirm_id);			
			if($is_askes == 't')
				$vpot = ($rs->fields['discount'] * $numc);				
		}	

      /**
       * Bill Insurance Rules.
       *
       * Firman Wandayandi <firman@php.net>, 2005/01/28 16:39:29
       */
      $isInsuranceExcept = false;
      if ($myifirm_id !== null && !empty($myifirm_id) && $myifirm_id != 'NULL' && $ins_pay_type==0)
      {
          $isInsuranceExcept = $this->_isInsuranceException(
              $base, $myifirm_id, $rs->fields['bphid'], $rs->fields['bill_id']
          );
          if ($isInsuranceExcept || $rs->fields['ifirm_id'] <> NULL)
          {
              $vpot = 0;
          }										
      }
	  
      $sel = $rs->fields['amount'];
	  
      if ($vpot != 0 && $rs->fields['amount'] > $vpot) {
          //print $vpot ."\n";
          $sel = $rs->fields['amount'] - $vpot;														
      } elseif ($vpot != 0 && $rs->fields['amount'] <= $vpot) {
          $sel = 0;
      }

      $max++;

        $chk_billType = array(
            'f' => '',
            'd' => '',
            't' => '',
            'n' => '',
			's' => '',
        );
			
		$billTypeText = '';
		#if($_SESSION['userdata']->pid == 2) echo $bill_status . ' :: ' . $rs->fields['bill_type'].'<br>';
		if ($bill_status != 0) //&& $rs->fields['real_amount'] != 0) 
		{	
			//$sharga = $rs->fields['real_amount'];			
			#$rs->fields['numcount'] = ($rs->fields['numcount']<1)? 1 : $rs->fields['numcount']; # ikal
			$sharga = $rs->fields['amount'] + $rs->fields['potongan'] + $rs->fields['discount'];
			$harga = $rs->fields['real_amount'] / $rs->fields['numcount'];
			
			if($editmode=='y')
			{				
				$potongan = ($sharga > $vpot) ? $vpot : $sharga;
			}
			else
			{				
				if ($rs->fields['bill_type'] != 'n') {
					$potongan = $rs->fields['potongan'];					
				} else {
					$potongan = $rs->fields['discount'];					
				}
			}			
						
				switch ($rs->fields['bill_type']) {
						case 'f':
								$chk_billType['f'] = 'selected';
								$billTypeText = '[FOC]';
								$voldbilltype = 'f';
								break;
						case 'd':
								$chk_billType['d'] = 'selected';
								$billTypeText = '[Discount]';
								$voldbilltype = 'd';
								break;
						case 't':
								$chk_billType['t'] = 'selected';
								$billTypeText = '[FOC]'; // dulunya TUB karena ada permintaan ganti jadi FOC
								$voldbilltype = 't';
								break;
						case 's':
								$chk_billType['s'] = 'selected';
								$billTypeText = '[SALES RS]'; // discount rumah sakir
								$voldbilltype = 's';
								break;
						default:
								$chk_billType['n'] = 'selected';
								$voldbilltype = 'n';
								break;
				}
            #if($_SESSION['userdata']->pid == 2) echo $myifirm_id . ' > 0 && ' . $ins_pay_type . ' ==1<br>';
						
				if($myifirm_id > 0 && $ins_pay_type==1) // 1 = jaminan dgn sejumlah uang(ada di tbl regpatient)
				{					
					if($rs->fields['bill_type']!='n') {					
						$harga = $sharga = $rs->fields['amount'] + $rs->fields['potongan'];
						$potongan = 0;
						$hargatot = ($sharga-$rs->fields['discount']);
						//$realtot += ($rs->fields['amount']-$rs->fields['discount']);
						//$tothrg += ($sharga);
						//$totdisc += $rs->fields['discount'];
					} else {
						# asalny hanya ini (for save draft penjamin)
						$harga = ($rs->fields['amount']+$rs->fields['discount']);
						$sharga = ($rs->fields['amount']+$rs->fields['discount']);
						
						$potongan = 0;
						//$hargatot = $harga;
						//$realtot += $harga;
						//$tothrg += $harga;
					}
					
					//$potongan = $rs->fields['discount'];					
					#if(@intval($rs->fields['numcount']) > 0) $tothrg += $harga; # modif for retur, kembali ke awal tapi sudah pake dikurangi retur secara otomatis
					//$totpot += $potongan;
					
					# before di update (buat save to draft)
					/*$harga = ($rs->fields['amount']+$rs->fields['discount']);
					$sharga = ($rs->fields['amount']+$rs->fields['discount']);
					//$potongan = $rs->fields['discount'];
					$potongan = 0;
					$hargatot = $harga;
					$realtot += $harga;
					$tothrg += $harga;
					#if(@intval($rs->fields['numcount']) > 0) $tothrg += $harga; # modif for retur, kembali ke awal tapi sudah pake dikurangi retur secara otomatis
					$totpot += $potongan;*/
				}
				else
				{						
					if($is_askes == 't')
					{
						$harga = ($rs->fields['amount']+$rs->fields['discount']);				
						$sharga = ($rs->fields['amount']+$rs->fields['discount']);	
						
						$potongan = $rs->fields['skb_amount'];
									
						$hargatot = $rs->fields['amount'] - $rs->fields['skb_amount'];
						//$realtot += $rs->fields['amount'];
						//$tothrg += $rs->fields['amount'] - $rs->fields['skb_amount'];
						#if(@intval($rs->fields['numcount']) > 0) $tothrg += $rs->fields['amount'] - $rs->fields['skb_amount']; # modif for retur, kembali ke awal tapi sudah pake dikurangi retur secara otomatis
						//$totpot += $potongan;
					}
					else
					{
							$harga = ($rs->fields['amount']+$rs->fields['discount']);				
							$sharga = ($rs->fields['amount']+$rs->fields['discount']);									
							$vpot = ($rs->fields['amount']+$rs->fields['discount']);
							
							if($myifirm_id > 0)
								$potongan = $vpot;	// $rs->fields['amount'] 
							else
								$potongan = $rs->fields['discount'];	
							
							if($rs->fields['bphid']==16 && $rs->fields['is_dijamin']!='t')
							{
								if($vpot <> $sharga)
								{
									$potongan = $vpot;
								}
								else
								{
									$potongan = 0;	// $rs->fields['amount'] 
								}
							}	
							
							$hargatot = ($sharga - $potongan);							
							//$realtot += $sharga;	
							//$tothrg += $sharga - $potongan;
							//$totpot += $potongan;										
					}					
				}				
      		} 
			else 
			{				
            // BEGIN WITH HAEKAL			
            switch ($rs->fields['bill_type']) {
                case 'f':
                    $chk_billType['f'] = 'selected';
                    $billTypeText = '[FOC]';
                    $voldbilltype = 'f';
                    break;
                case 'd':
                    $chk_billType['d'] = 'selected';
                    $billTypeText = '[Discount]';
                    $voldbilltype = 'd';
                    break;
                case 't':
                    $chk_billType['t'] = 'selected';
                    $billTypeText = '[FOC]'; // dulunya TUB karena ada permintaan ganti jadi FOC
                    $voldbilltype = 't';
                    break;
								case 's':
                    $chk_billType['s'] = 'selected';
                    $billTypeText = '[SALES RS]'; // discount rumah sakir
                    $voldbilltype = 's';
                    break;
                default:
                    $chk_billType['n'] = 'selected';
                    $voldbilltype = 'n';
                    break;
            }
            // END WITH HAEKAL
          
			$isInsuranceExcept = false;
			if ($myifirm_id !== null && !empty($myifirm_id) && $myifirm_id != 'NULL' && $ins_pay_type==0)
			{				
				$isInsuranceExcept = $this->_isInsuranceException(
										$base, $myifirm_id, $rs->fields['bphid'], $rs->fields['bill_id']
										);							
			}
						
			if($is_askes == 't')
			{
				$harga = ($rs->fields['amount']+$rs->fields['discount']);				
				$sharga = ($rs->fields['amount']+$rs->fields['discount']);				
				
				$hargatot = $rs->fields['amount'] - $rs->fields['skb_amount'];
								
				// medan
				if($rs->fields['bphid']==16)
				{
					if($rs->fields['is_dijamin']!='t')
					{
						$potongan = 0;
						$hargatot =$rs->fields['amount'];
					}
					else
					{
						$potongan = $harga;
						$hargatot = 0;	
					}
				}
				else
				{
					 $potongan = $rs->fields['skb_amount'];
				}
				
				//$realtot += $hargatot;
				//$tothrg += $hargatot;
				#if(@intval($rs->fields['numcount']) > 0) $tothrg += $hargatot; # modif for retur, kembali ke awal tapi sudah pake dikurangi retur secara otomatis
				//$totpot += $potongan;				
			}
			else
			{						
				if($myifirm_id>0 && $ins_pay_type==1) {	
					/* if($rs->fields['real_amount'] <> 0) 
						$harga = $sharga = $rs->fields['real_amount'];
					else */ 
						$harga = $sharga = $rs->fields['amount'];
						
					$potongan = 0;
					$hargatot = $harga - $rs->fields['discount'];
					//$realtot += $hargatot;
					//$tothrg += $harga;
					//$totpot += $potongan;
					//$totdisc += $rs->fields['discount'];
				}
				elseif($myifirm_id>0 && $isInsuranceExcept==false && $ins_pay_type==0)
				{	
					$cekIfirmID = $base->dbGetOne("SELECT ifirm_id FROM bill_patient_row WHERE bprid = " . $rs->fields['bprid']);
					if($rs->fields['real_amount'] <> 0) 
						$harga = $sharga = $rs->fields['real_amount'];
					else 
						$harga = $sharga = $rs->fields['amount'];

					if(($rs->fields['potongan'] <> 0) || (($rs->fields['real_amount']==$rs->fields['discount']) && $rs->fields['real_amount'] <> 0)) {
						$potongan = $rs->fields['potongan'];
					} else {		
						$potongan = $harga;						
					}
					
					if($rs->fields['potongan'] > 0)
						$hargatot = $harga - $rs->fields['discount'] - $rs->fields['potongan'];
					else
						$hargatot = 0;
					
					//echo $rs->fields['description'].' : '.$hargatot.' = '.$sharga.' - '.$potongan.' - '.$rs->fields['discount'].'<br>';
					//$realtot += $hargatot;
					#$tothrg += $hargatot; # before
					//$tothrg += $hargatot;
					
					#if(@intval($rs->fields['numcount']) > 0) $tothrg += $hargatot; # modif for retur, kembali ke awal tapi sudah pake dikurangi retur secara otomatis
					//$totpot += $potongan;				
					//$totdisc += $rs->fields['discount'];
				}
				else
				{							
					$harga = ($rs->fields['amount']+$rs->fields['discount']);				
					$sharga = ($rs->fields['amount']+$rs->fields['discount']);				
					$potongan = $rs->fields['discount'];
					$hargatot = $rs->fields['amount'];
					//$realtot += $rs->fields['amount'];
					//$tothrg += $rs->fields['amount'] + $rs->fields['discount'];
					#if(@intval($rs->fields['numcount']) > 0) $tothrg += $rs->fields['amount'] + $rs->fields['discount']; # modif for retur, kembali ke awal tapi sudah pake dikurangi retur secara otomatis
					//$totpot += $potongan;	
				}
			}
        } // endif if ($bill_status != 0 && $rs->fields['real_amount'] != 0 )

    if($rs->fields['bill_type'] == 't') 
    {
      $vbt = ' [ FOC ] ';
    } 
    else 
    {
      $vbt = '';
    }
		
	  $vket = (
              $isInsuranceExcept ?
              $sp . '<font color="ff0000">' . $rs->fields['description'] . '</font>' . $except :
              $sp . $rs->fields['description'] 
          	  );
			  
	  $vket2 = $rs->fields['description'];
	  // bphid 8 = jasa dokter visite
	  $dp = new dateparse;
	  if($rs->fields['bphid']==8)
	  {
		$tgl_visite = explode(' ', $rs->fields['input_date']);
		$vket .= " (".$dp->isodate2string($tgl_visite[0]).")";
		$vket2 .= " (".$dp->isodate2string($tgl_visite[0]).")";
	  }
	  if($rs->fields['bphid']==14)
	  {
		$vket .= " [".$this->_get_doctor_name($base, $rs->fields['doctor_id'])."]";
		$vket2 .= " [".$this->_get_doctor_name($base, $rs->fields['doctor_id'])."]";
	  }
	  
      if($rs->fields['doc_id'] != '') {
      	$sqe = "select share_konsul,share_konsul_m from emp where pid=".$rs->fields['doc_id'];
      	#echo $sqe;
      	$re = $base->dbQuery($sqe);
      	#echo $sqe.'<br>';

      	if($rs->fields['is_malam'] == 't') 
      	{
        	$vsharedoc = (($re->fields['share_konsul_m'] / 100) * $hargatot);
        	//$vsharedoc = round($hargatot - $vdoc, -1);
      	} 
      	else
      	{
        	$vsharedoc = (($re->fields['share_konsul'] / 100) * $rs->fields['numcount']);
        	//$vsharedoc = round($hargatot - $vdoc, -1);
      	}
      } // endif jika ada dokter
		
      // untuk perubahan tub karena disimpan di tindakan medis dan tidak mau disimpan di kasir
      //$sql = "select b.is_tub from bill_patient_row a, patient_tindakan b where a.";
	  
	  
		// subspecialist    : by haekal		
		if($rs->fields['is_subspecialist'] == 't') { 
			$persen_subspecialist = $base->dbGetOne("SELECT (data::numeric) FROM configs_rs WHERE confname='sub_specialist_prosentase'");
			if(($persen_subspecialist=='') || ($persen_subspecialist<=0)) $persen_subspecialist = 0.25;				
			$rs->fields['tarif_awal'] = ($rs->fields['tarif_awal'] * (1 + $persen_subspecialist)); 				
		} else {
			$rs->fields['tarif_awal'] = $rs->fields['tarif_awal'];				
		}
				
		$vtax = 0;
		if($rs->fields['bphid']==16) 
		{
		
			//$is_tax = $this->get_var('is_tax',(($is_inpatient=='f') ? 't' : 'f'));
			if($is_tax=='t') 
			{
				$tax = $base->dbGetOne("select data from configs_rs where confname='is_tax'");
				if(@intval($myifirm_id) > 0 && $ins_pay_type==0)
				{
					$vtax = round((($tax/100) * $potongan),0);
					$potongan = $potongan + $vtax;
					$harga = $harga + $vtax;					
				}
				else
				{
					$vtax = round((($tax/100) * $hargatot),0);
					$hargatot = $hargatot + $vtax;					
				}
				
				$checked_t = 'checked';
				$checked_f = '';
			}
			else 
			{
				$vtax = 0;
				$checked_t = '';
				$checked_f = 'checked';
			}
		}
		$onclick_block = '';
		if($rs->fields['bphid']==16 || $rs->fields['bphid']==40) 
		{			 
			if($rs->fields['bphid']==16)
				$onclick_block = 'alert(\'Hubungi bagian apotik [ '.$rs->fields['title'].' ] untuk menghapus obat & consumable\');return false;';
			else
				$onclick_block = 'alert(\'Gunakan tombol fasilitas DELETE OBAT & ALKES dibawah untuk menghapus obat & consumable\');return false;';
			
			$vket .= ($rs->fields['title']!='') ? " [".$rs->fields['title']."]" : '';
		}
		
		// paket combolist
		if($rs->fields['bphid']!=34) {			
			$sqpa = "
					select '' as tdkname, 0 as ptiid 
					union all
					select a.tdkname,a.ptiid
							from poly_tdk_list a 
					where a.ptiid in (select d.ptiid from regpatient_package d where regpid=".$regpid.")";
			$rpa = $base->dbQuery($sqpa);						
			$vpaket = $rpa->getMenu2('paket_id['.$rs->fields['bprid'].']', $rs->fields['paket_id'], false, false, 0, 'class="textbox" onChange="window.location.replace(\'?mod=regpatient_package&pid='.$pid.'&regpid='.$regpid.'&bprid='.$rs->fields['bprid'].'&paket_id=\' + this.value + \'&'.MYSID.'\');"');
		}
		else {
			$vpaket = '';
		}
		
		// Use this if u want to know the item variant
		/*echo 	$rs->fields['description']."<br>
				&nbsp;&nbsp;discount : ".$billTypeText."<br>
				&nbsp;&nbsp;harga    : ".$harga."<br>
				&nbsp;&nbsp;sharga   : ".$sharga."<br>
				&nbsp;&nbsp;hargatot : ".$hargatot."<br>
				&nbsp;&nbsp;potongan : ".$potongan."<br>
				&nbsp;&nbsp;realtot : ".$realtot."<br>
				&nbsp;&nbsp;tothrg : ".$tothrg."<br>
				&nbsp;&nbsp;totpot : ".$totpot."<br>"; */
		
		$tanggal = explode(" ",$rs->fields['input_date']);
		$tgl_1 = $dp->isodate2string($tanggal[0]);
		$time = $dp->dbtstamp2stringtime($rs->fields['input_date']);
		$tanggal = $tgl_1.'<br>'.$time;
				
		$vsharedoc 	= $rs->fields['cost_dr'];
		$voldshare 	= $rs->fields['cost_dr'];
		$osalesrs	= $rs->fields['sales_rs'];	
		
		if($rs->fields['is_paket'] == 't' && $rs->fields['is_fix'] != 1)  
		{
			$sharga 	= 0;
			$harga 		= 0;
			$hargatot 	= 0;
			$potongan 	= 0;
			$vsharedoc 	= $rs->fields['cost_dr'];
			$voldshare 	= $rs->fields['cost_dr'];
			$osalesrs	= $rs->fields['sales_rs'];
		}
		
		if($rs->fields['is_fix'] == 1)  // jika hitungan fix jangan ulangi ngambil nilai yang fix
		{
			$sharga 	= $rs->fields['amount'] + $rs->fields['potongan'] + $rs->fields['discount'];
			$harga 		= $rs->fields['amount'] + $rs->fields['potongan'];
			if($ins_pay_type ==0)
			{
				$hargatot 	= $rs->fields['amount'];
				if($myifirm_id > 0)
					$potongan 	= $rs->fields['potongan'];
				else
					$potongan 	= $rs->fields['discount'];
			}
			else
			{
				$hargatot 	= $rs->fields['amount'] + $rs->fields['potongan'];
				$potongan 	= 0;
			}
			$vsharedoc 	= $rs->fields['cost_dr'];
			$voldshare 	= $rs->fields['cost_dr'];
			$osalesrs	= $rs->fields['sales_rs'];
		}
		
		// kalau sudah pernah save draft tapi masih pilih selisih kelas jaminan
		if(/*$rs->fields['is_fix'] == 1 && */ $jkid <> $hcid_pas && $ins_pay_type==0) 
		{			
			$sharga 	= $rs->fields['amount'] + $rs->fields['potongan'] + $rs->fields['discount'];
			$harga 		= $rs->fields['amount'] + $rs->fields['potongan'];
			$hargatot 	= $rs->fields['amount']	+ $rs->fields['potongan'] - $rs->fields['tarifkelas'];
			$potongan 	= $rs->fields['tarifkelas'];
		}
		
		//echo 'potongan:'.$potongan.', wajib :'.$hargatot.', cost:'.$vsharedoc.', sales:'.$osalesrs.', jkid:'.$jkid.', hcid_pas:'.$hcid_pas.' <br>';		
		//echo $rs->fields['description'].'::'.$rs->fields['sales_rs'].'::'.$rs->fields['cost_dr'].'<br>';
		
		if($vsharedoc==0 && $osalesrs==0)
		{
			$osalesrs = $potongan + $hargatot;
			$rs->fields['sales_rs'] = $potongan + $hargatot;
		}
		
		$realtot	+= $sharga;
		$tothrg		+= $hargatot;
		$totpot		+= $potongan;
		
		//echo $rs->fields['description'].'::'.$potongan.'::'.$hargatot.'::'.$osalesrs.'<br>';
		
		if($rs->fields['bphid']=='43' || $rs->fields['bphid'] == '31')
			$txt_ispaket = '['.$base->getLang('Paket').']';
		else
			$txt_ispaket = '';
				
		if($rs->fields['ppid']!='' || $rs->fields['is_paket'] == 't')
			$txt_ispaket .= '<font color="red">['.$base->getLang('Masuk Paket').']</font>';
		else
			$txt_ispaket .= '';
			
		if($rs->fields['is_confirmed']=='t')
			$chkconf = '<img src="images/icon/approved.gif"> &nbsp;&nbsp;';
		else
			$chkconf = '';
			
		$tpl->assignDynamic('row',array(
					'CHECK'           => '<input type="checkbox" checked name="bill_id['.$max.']" onClick="'.$onclick_block.'return check_line(this,'.$max.');"><input type="hidden" name="bprid['.$max.']" value="'.$rs->fields['bprid'].'">',
					'VTGL'				=> $tanggal,
					'VKET2'            	=> $vket2,
					'VKET'            	=> $chkconf.$vket.'<input type="hidden" name="is_except['.$max.']" value="'.$isInsuranceExcept.'">',
					'VPPID'				=> $rs->fields['ppid'],
					'VNOTE'				=> '',
					
					'BILL_TYPE_TEXT'  	=> $billTypeText,
					'bill_type_n'     	=> $chk_billType['n'],
					'bill_type_f'     	=> $chk_billType['f'],
					'bill_type_d'     	=> $chk_billType['d'],
					'bill_type_t'     	=> $chk_billType['t'],
					'bill_type_s'     	=> $chk_billType['s'],
					'VDISCTYPE'			=> (($billTypeText!= '') ?  '<font color="red"><strong>'.$billTypeText.'</strong></font>' : '').$txt_ispaket,
					
					'VSHARGA'         	=> @intval($sharga),  // SENIN 24 SEPTEMBER
					'VHARGA'          	=> @intval($harga),
					'VUNIT'           	=> @intval($rs->fields['numcount']),
					'VHARGATOT'       	=> @intval($hargatot),
					'VAL_DISKON'	  	=> @intval($rs->fields['discount']),
					'VHARGANORMAL'		=> @intval($harga),
					'VPOT'            	=> @intval($potongan),
					
					'TIPEISI'         	=> $tipeisi,
					'v_billtype_dsb'	=> $this->isPatientFirm($base, $regpid) ? 'disabled' : '',
					'COMP_DISC_DISP'	=> $this->isPatientFirm($base, $regpid) ? '' : 'none',
					'VSHAREDOC'       	=> $vsharedoc, // untuk TUB, dokter tidak dikasih jatah duit
					'VOLDSHARE'       	=> $voldshare,
					'VOLDCOSTDR'		=> str_replace('.00','',($rs->fields['cost_dr_orig']>0)?$rs->fields['cost_dr_orig']:$rs->fields['cost_dr']),
					'VOLDSALESRS'		=> str_replace('.00','',($rs->fields['sales_rs_orig']>0)?$rs->fields['sales_rs_orig']:$rs->fields['sales_rs']),
					'OLDBILLTYPE'     	=> $voldbilltype,
					'VPOT_READONLY'   	=> $this->isPatientFirm($base, $regpid) ? (($ins_pay_type==1)?'readonly':'') : '',
					'VTAX'				=> $vtax, // belum ada parameternya masih null
					'checked_t'			=> $checked_t, // belum ada parameternya masih null
					'checked_f'			=> $checked_f, // belum ada parameternya masih null
					'VPAKET'			=> $vpaket,
					//'VCOSTDR'			=> str_replace('.00','',($rs->fields['cost_dr_orig']>0)?$rs->fields['cost_dr_orig']:$rs->fields['cost_dr']),
					//'VSALES_RS'			=> str_replace('.00','',($rs->fields['sales_rs_orig']>0)?$rs->fields['sales_rs_orig']:$rs->fields['sales_rs']),
					'VCOSTDR'			=> str_replace('.00','',$vsharedoc),
					'VSALES_RS'			=> str_replace('.00','',$osalesrs),
					'OSALESRS'			=> $osalesrs,
					'VNO'             	=> $max,
      ));
	  	$totax += $vtax;
			
			# ikal
			#if(@intval($rs->fields['numcount']) < 0) {
				#echo $tothrg .' -= ' . @intval($hargatot);
				#$tothrg -= @intval($hargatot);				
			#}
			# ikal
			
	  //echo $hargatot.'<br>';
      //$tothrg += $rs->fields['amount'];
	
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
	  $chk_billType = array();
    }
		
		/*echo $tothrg .' -= ' . @intval($hargatot);
		echo @intval($rs->fields['numcount']) . '<br>';
		if(@intval($rs->fields['numcount']) < 0) {
			echo tothrg .' -= ' . @intval($hargatot);
			$tothrg -= @intval($hargatot);
		}*/
		#echo $tothrg . ' :; ' . $hargatot;
	
	$billTypeText == '';
	
    //print "tothrg=$tothrg\n";
    //MCU
    //if($isMcu)
	
	/*----------------------------BLOCKED BY dadan---------------------------*/
    	#$tpl->Assign('MCU',$mcu_title.$mcu_value);
		$tpl->Assign('MCU','');
	/*----------------------------BLOCKED BY dadan---------------------------*/
	
	//$tpl->Assign('MCU','');
	/*}}}*/
	
	//========biaya administrasi/*{{{*/
		$inap = $base->dbGetOne("select is_inpatient FROM regpatient WHERE regpid='".$regpid."'");
		$is_prsh = $base->dbGetOne("select 't' FROM regpatient WHERE regpid='".$regpid."' AND ifirm_id IS NOT NULL");
		#if($_SESSION['userdata']->pid==2) echo 'inap : ' . $inap . ', baru : ' . $baru . ', bill_status : ' . $bill_status;
		if(($inap == 't' && $baru && $bill_status == 2) || $inap != 't')
		{
			//$tothrg1 = round($tothrg*0.03,-2);

			//$tothrg1 = round($realtot*0.03,-2);
			//$tothrg2 = ($tothrg1>=200000)?200000:$tothrg1;
		  //$tothrg1 = $this->hitung_biaya_admin_rawin($base,$tothrg);
		  #print "realtot=$realtot\n";
			
			$sql = "SELECT bprid FROM bill_patient_row WHERE regpid=".$regpid." AND bphid=24 AND bpid IS NOT NULL";#echo $sql;
			$adm_ada = $base->dbGetOne($sql);
			if($inap=='t' && $adm_ada=='')
			{
				$max_administrasi = $base->dbgetone("SELECT data FROM configs_rs WHERE confname = 'biaya_admin_rawin_max'");
				
				$general_s = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'perhitungan_biaya_adm'");
				/* BIAYA ADMIN RANAP MENGACU KE PENJAMIN KE DUA 2024-12-18 */
				$sql_admin = "SELECT COALESCE(b.fgid,1)
					FROM regpatient a
					LEFT JOIN regpatient_insurance c ON a.regpid = c.regpid
					LEFT JOIN insurance_firm b ON COALESCE(c.ifirm_id, a.ifirm_id) = b.ifirm_id
					WHERE a.regpid='".$regpid."'";
				$fgid_admin  = $base->dbGetOne($sql_admin);
				/* BIAYA ADMIN RANAP MENGACU KE PENJAMIN KE DUA 2024-12-18 */
				
				if($general_s=='Perkelas') // kalo adm nya pake tarif flat perkelas
				{
					$hcid_pas = $this->get_patient_hcid($base,$regpid);
					$b_administrasi = $base->dbgetone('SELECT tarif_adm FROM adm_inap_tarif WHERE fgid = '.$fgid_admin.' AND hcid = '.$hcid_pas.'');
					if($b_administrasi < 1)
						$b_administrasi = $base->dbgetone('SELECT tarif_adm FROM adm_inap_tarif WHERE fgid = 1 AND hcid = '.$hcid_pas.'');		
					
					$tothrg1 = str_replace(".00","",$b_administrasi);
					$tothrg2 = $tothrg1;			
					
					if($is_prsh && $ins_pay_type==0 && $is_askes != 't')
					{						
						$vpot = $tothrg1;
						$totpot += $vpot;
						$tothrg2 = $tothrg1 - $vpot;
					}
				}
				else // kalo admnya pake tarif persentasi dari tagihan
				{
					//kalau askes hitung admin nya cuma yang di bayar pasien aja
					if($is_askes == 't')
					{
						$tothrg1 = $this->hitung_biaya_admin_rawin($base,$tothrg,'f');
						$tothrg2 = $tothrg1;
						if($max_administrasi > 0)
						{
							if($tothrg1 >  $max_administrasi) $tothrg1 = $max_administrasi;
							if($tothrg2 >  $max_administrasi) $tothrg2 = $max_administrasi;
						}
					}
					else
					{						
						#$tothrg1 = $this->hitung_biaya_admin_rawin($base,$tothrg + $totpot,$is_prsh);
						#$tothrg1 = $this->hitung_biaya_admin_rawin($base,$tothrg,$is_prsh); # before		
						/*						
						if(@intval($myifirm_id)) 
							$tothrg1 = $this->hitung_biaya_admin_rawin($base,($totpot),$is_prsh);							
						else
							$tothrg1 = $this->hitung_biaya_admin_rawin($base,($tothrg),$is_prsh);
						#$amount_bpr = $base->dbGetOne("SELECT sum(amount) FROM bill_patient_row WHERE regpid=".$regpid);
						$amount_bpr = $base->dbGetOne("SELECT sum(CASE WHEN numcount < 0 THEN 0 ELSE amount END) FROM bill_patient_row WHERE regpid=".$regpid);	# ga kepakai
						#$tothrg1 = $this->hitung_biaya_admin_rawin($base,$amount_bpr,$is_prsh);
						
						if($max_administrasi > 0)
						{
							if($tothrg1 >  $max_administrasi) $tothrg1 = $max_administrasi;
						}
						
						if($is_prsh && $ins_pay_type==0 && $is_askes != 't')
						{							
							$vpot = $tothrg1;
						}
						
						$tothrg2 = $tothrg1 - $vpot;						
						if($max_administrasi > 0)
						{
							if($tothrg2 > $max_administrasi) $tothrg2 = $max_administrasi;
						}			*/
						
							
						
						if(@intval($myifirm_id)) 
						{
							$tothrg1 = $this->hitung_biaya_admin_rawin($base,($realtot-$totpot),$is_prsh);		
							$vpot = $this->hitung_biaya_admin_rawin($base,($totpot),$is_prsh);	
						}
						else
						{
							$tothrg1 = $this->hitung_biaya_admin_rawin($base,($tothrg),$is_prsh);
							$vpot = 0;
						}
												
						if($max_administrasi > 0)
						{
							if(($tothrg1 + $vpot) >  $max_administrasi)  // kalau melebihi administrasi defaultnya di kurangi dulu dari pasien
							{
								$kelebihan_adm = ($tothrg1 + $vpot) -  $max_administrasi;
								$tothrg1 = $tothrg1 - $kelebihan_adm;	
								
								if($tothrg1 < 0)
									$vpot = $vpot + $tothrg1;	
								
								if($tothrg1 < 0)
									$tothrg1 = 0;
							}
						}								
					}										
				}
																			
				$tpl->assignDynamic('row','TRTITLE','<tr><td colspan="11" class="subhead_double_thin"><b>'.$base->getLang("Biaya Administrasi Rawat Inap").'</b></td></tr>');
				$max++;
				$tpl->assignDynamic('row',array(
							'CHECK'     =>  '<input type="checkbox" checked name="bill_id['.$max.']" onClick="return check_line(this,'.$max.');">
															<input type="hidden" name="bprid['.$max.']" id="bprid['.$max.']" value="0">
															<input type="hidden" name="bphid['.$max.']" id="bphid['.$max.']" value="'.$this->GMTID_BIAYA_ADMINISTRASI_RAWIN.'">
															<input type="hidden" name="new_desc['.$max.']" id="new_desc['.$max.']" value="'.$base->getLang('Biaya Administrasi Rawat Inap').'">
															<input type="hidden" name="new_id['.$max.']" id="new_id['.$max.']" value="0">
															<input type="hidden" name="did['.$max.']" id="did['.$max.']" value="0">
															',
							'VNO'       => $max,
							'VKET'      => $sp . $base->getLang('Biaya Administrasi').'<input type="hidden" name="is_except['.$max.']" value="">',
							'VHARGA'    => $tothrg1,
							'VSHARGA'    => $vpot+$tothrg1,
							'VUNIT'     => '1',
							'VHARGATOT' => $tothrg1,
							'VSALES_RS'		=> $tothrg1 + $vpot,
							'VPOT' => $vpot,
							'TIPEISI' => $tipeisi,
							'VPOT_READONLY' => $this->isPatientFirm($base, $regpid) ? '' : 'readonly',
							'VDISCTYPE'  	=> '',
							'bill_type_n'     => 'selected',
						  	'bill_type_f'     => 'disabled',
						  	'bill_type_d'     => 'disabled',
						  	'bill_type_t'     => 'disabled',
						  	'bill_type_s'     => 'disabled',
							'VPOT_READONLY'   	=> $this->isPatientFirm($base, $regpid) ? (($ins_pay_type==1)?'readonly':'') : 'readonly',
							'VAL_DISKON'				=> 0,
					));
				
				#$tothrg += $tothrg2; # before
								
				$tothrg += $tothrg1;
				$totpot += $vpot;
				$realtot += $tothrg1 + $vpot;
								
				$tpl->parseConcatDynamic('row');
			}	// END of Biaya Administrasi Condition
			
				// MATERAI
			// cek menggunakan materai atau tidak
			$cek_m = $base->dbgetone("SELECT data FROM configs_rs WHERE confname ='menggunakan_biaya_materai'");	
			if($cek_m == 't')
			{
				// kalau askes, dibayar pasien
				$sql = "SELECT bprid FROM bill_patient_row WHERE regpid=".$regpid." AND bphid=17 AND bill_id='-1' AND bpid IS NOT NULL";
				$ada_materai = $base->dbGetOne($sql);
				if(($tothrg+$totpot+$totax) >= 250000 && $ada_materai=='')
				{
					if(($tothrg+$totpot+$totax) >= 250000 && ($tothrg+$totpot+$totax) < 1000000)
					{
						if($is_prsh && $ins_pay_type==0 && $is_askes != 't')	$vpot = 3000;
						else $tothrg2 = 3000;
						$tothrg1 = 3000;
						$totpot += $vpot;
					}
					if(($tothrg+$totpot+$totax) >= 1000000)
					{
						if($is_prsh && $ins_pay_type==0 && $is_askes != 't')	$vpot = 6000;
						else $tothrg2 = 6000;
						$tothrg1 = 6000;
						$totpot += $vpot;
					}
							
					$max++;
					$tpl->assignDynamic('row','TRTITLE','<tr><td colspan="11" class="subhead_double_thin"><b>'.$base->getLang("Miscellaneous").'</b></td></tr>');
					$tpl->assignDynamic('row',array(
							'CHECK'     	=>  '<input type="checkbox" checked name="bill_id['.$max.']" onClick="return check_line(this,'.$max.');">
												<input type="hidden" name="bprid['.$max.']" id="bprid['.$max.']" value="0">
												<input type="hidden" name="bphid['.$max.']" id="bphid['.$max.']" value="'.$this->BPHID_BIAYA_MATERAI.'">
												<input type="hidden" name="new_desc['.$max.']" id="new_desc['.$max.']" value="'.$base->getLang("Biaya Materai").'">
												<input type="hidden" name="new_id['.$max.']" id="new_id['.$max.']" value="0">
												<input type="hidden" name="did['.$max.']" id="did['.$max.']" value="0">
												',
							'VNO'       	=> $max,
							'VKET'      	=> $sp . $base->getLang("Biaya Materai"),
							'VHARGA'    	=> $tothrg1,
							'VSHARGA'   	=> $tothrg1,
							'VUNIT'     	=> '1',
							'VHARGATOT' 	=> $tothrg2,
							'VPOT' 			=> $vpot,
							'VTAX'			=> 0,
							'TIPEISI' 		=> $tipeisi,
							'VPOT_READONLY' => $this->isPatientFirm($base, $regpid) ? '' : 'readonly',
							'VCOSTDR'		=> 0,
							'VSALES_RS'		=> $tothrg2,
							'VDISCTYPE'  	=> '',
							'bill_type_n'     => 'selected',
						  	'bill_type_f'     => 'disabled',
						  	'bill_type_d'     => 'disabled',
						  	'bill_type_t'     => 'disabled',
						  	'bill_type_s'     => 'disabled',
							
							'VPOT_READONLY'   	=> $this->isPatientFirm($base, $regpid) ? (($ins_pay_type==1)?'readonly':'') : 'readonly',
					));
					$tothrg 	+= $tothrg2;
					$realtot 	+= $tothrg2;
					
					$tpl->parseConcatDynamic('row');
				}
			}
		}
		//======end addminstrasi/*}}}*/

    if ($max == 0) $tpl->assign('row','');

    #print "potongan=$totpot\n";
    #print "tothrg=$tothrg\n";
    //jaminan kelas/*{{{*/
    $sqlk = "SELECT class_name,hcid FROM hotel_class";
    $rsk = $base->dbquery($sqlk);
    //print "realtot=$realtot, tothrg=$tothrg";
	#$totpot = 100;
	$bill_patient = '';
	if($inap=='t')
	/*$bill_patient = '<input type="button" name="Button" value="'.$base->getLang('Bill Patient').'" class="buttons" 
						onClick="NewWindow(\'?mod=kasir_lihat_tagihan&regpid='.$regpid.'&pid='.$pid.'&\',\'edit_tanggal\',800,600,\'yes\');">';*/
	/*$bill_patient = '<input type="button" name="Button" value="'.$base->getLang('Bill Patient').'" class="buttons" 
						onClick="NewWindow(\'?mod=penata_rekening_frame&cmd=load_frame&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'\',\'edit_tanggal\',800,600,\'yes\');">';*/
	$bill_patient = '<input type="button" name="Button" value="'.$base->getLang('Bill Patient').'" class="buttons" 
						onClick="NewWindow(\'?mod=kasir_lihat_tagihan&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'\',\'edit_tanggal\',800,600,\'yes\');">';
						
						
	$is_tax = $this->get_var('is_tax',(($inap=='t') ? 'f' : 't'));
	if($is_tax=='t') {
		$checked_t = 'checked';
		$checked_f = '';
	}
	else 
	{
		$checked_t = '';
		$checked_f = 'checked';
	}
	
	  // harga pembulatan : 100
		$totround = (round(($tothrg + $totax)/100)) * 100;
		
		#echo $tothrg;
		/*if($_SESSION['userdata']->pid==2) {
			echo $tothrg . ' + (( ' . $is_prsh . ' && ' . $ins_pay_type . ' ==0)?0: ' . $totax . ')<br>';
			echo $tothrg . ' + ' . $totpot;
		}*/

		#if($_SESSION['userdata']->pid==2) echo $tothrg .'+'. (($is_prsh && $ins_pay_type==0)?0:$totax) .'-'. $totpot .'-'. $totdisc . ' = '  . (round($tothrg,2) + round((($is_prsh && $ins_pay_type==0)?0:$totax),2) - round($totpot,2) - round($totdisc) . ' || ' . ($tothrg+(($is_prsh && $ins_pay_type==0)?0:$totax))  . ' || ' .(- $totpot - $totdisc);
		
		$setButtonDiscount = '<input type="button" name="bSetDisc" value="Set Discount" onClick = "NewWindow(\'?mod=set_billing_discount&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'\', \'popupSetBillingDiscount\', 500, 600, \'yes\');">';
	
    $tpl->assign(array(
		#'STOT1'     => $tothrg + $totpot,
		//'STOT1'     => $tothrg,
		//'STOT2'     => $totpot + (($is_prsh && $ins_pay_type==0)?$totax:0),
		'STOT1'     => number_format($realtot,0,"",""),    //number_format($tothrg + $totpot,0,"",""),
		'STOT2'     => number_format($totpot + (($is_prsh && $ins_pay_type==0)?$totax:0),0,"",""),
		'TOTAX'		=> $totax,
		'JKELAS'    => $rsk->getMenu2('jkid',$this->get_var('jkid'),true,false,0,'onChange="window.location.replace(\'?mod=kasir_lihat_bill&pid='.$pid.'&regpid='.$regpid.'&newk=0&jkid=\'+this.options[this.selectedIndex].value+\'&rnd='.rand(1,10000).'&referrer=' . $referrer . '&editmode=y&'.MYSID.'\');" class="textbox"'),
		'REFERRER'  => $referrer,
		'JML_LINE'  => $max,
		'MAX'       => $max,
		'KENAIKAN'  => $base->getlang('Penambahan Kenaikan Harga Khusus'),
		#'TOTHRG'    => $tothrg + (($is_prsh && $ins_pay_type==0)?0:$totax),
		//'TOTHRG'    => round($tothrg,2) + round((($is_prsh && $ins_pay_type==0)?0:$totax),2) - round($totpot,2) - round($totdisc,2),
		'TOTHRG'    => number_format($tothrg + (($is_prsh && $ins_pay_type==0)?0:$totax),0,"",""),
		'TOTROUND'	=> $totround,
		'BILL_PATIENT' => $bill_patient,
		'TAX'		=> $base->getLang('Pajak'),
		'checked_t'		=> $checked_t,
		'checked_f'		=> $checked_f,
		'vis_tax'		=> $is_tax,
		'PILIH PAJAK'	=> $base->getLang('Pilih Pajak'),
		'VPOT_READONLY'   	=> $this->isPatientFirm($base, $regpid) ? (($ins_pay_type==1)?'readonly':'') : 'readonly',
		'FROM'		=> $this->get_var('from'),
		'SET_DISCOUNT'          => $setButtonDiscount,
    ));/*}}}*/
	/*
	echo '<pre>';
	print_r($this->Q);
	echo '</pre>';
	*/
    //jenis parient
    $sql="SELECT is_inpatient,ifirm_id FROM regpatient WHERE regpid='{$regpid}'";
    $rs=$base->dbquery($sql);
    $tpl->Assign(array(
          'VISRAWIN'=>($rs->fields['is_inpatient']=='t')?'t':'f',
          'VISFIRM'=>($rs->fields['ifirm_id']=='')?'f':'t',
          'MOD'     => $mod
          ));
    if($this->get_var('from')=='apotek')
    {
		// nothing
		$tpl->Assign(array(
          'FORM_TMBKOMPBIAYA'=>'',
          ));
	}
	else
	{
		$this->_fill_tambahan_komponen_kasir($base,$tpl);
	}
	$this->tpl = $tpl;
	}
    // }}}
	
	function sub_regpatient_package($base)
	{		
		$bprid = $this->get_var('bprid');
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$paket_id = $this->get_var('paket_id');
		
		$bill_header = $base->dbGetOne("select bphid from bill_patient_row where bprid=".$bprid);
		if($paket_id!=0) 
		{						
			$rec['paket_id'] = $paket_id;
			$rec['is_paket'] = 't';										
			
			switch($bill_header)
			{
				case 2 : // biaya penggunaan alat
						 /*
						 $sqt = "
							SELECT e.cost_dr,e.cost_jp,e.cost_other,e.sales_rs
							FROM bill_patient_row a
								 LEFT JOIN patient_alat b ON (b.paid=a.bill_id)
								 LEFT JOIN regpatient c ON (c.regpid=b.regpid)
								 LEFT JOIN regpatient_package d ON (d.regpid=c.regpid)
								 LEFT JOIN poly_tdk_cost e ON (e.ptiid=d.ptiid AND e.bill_id=b.eqid 
								 								--AND e.hcid=c.req_hcid AND e.fgid=c.fgid 
																--AND e.ttid=(SELECT f.ttid FROM person f WHERE f.pid=c.doctor_id)
																)
							WHERE a.bphid=2 and a.bprid=".$bprid;
						$rt = $base->dbQuery($sqt);			
						$rec['cost_dr'] = @intval($rt->fields['cost_dr']);
						$rec['cost_jp'] = @intval($rt->fields['cost_jp']);
						$rec['cost_other'] = @intval($rt->fields['cost_other']);
						$rec['sales_rs'] = @intval($rt->fields['sales_rs']);
						$rec['amount'] = $rt->fields['sales_rs'] + $rt->fields['cost_other'] + $rt->fields['cost_jp'] + $rt->fields['cost_dr'];
						*/
						break;
				case 3 : // biaya tindakan
						 $sqt = "
							SELECT e.cost_dr,e.cost_jp,e.cost_other,e.sales_rs
							FROM bill_patient_row a
								 LEFT JOIN patient_tindakan b ON b.ptid=a.bill_id
								 LEFT JOIN regpatient c ON c.regpid=a.regpid
								 LEFT JOIN regpatient_package d ON d.regpid=c.regpid
								 LEFT JOIN poly_tdk_cost e ON (e.ptiid=d.ptiid AND e.bill_id=b.ptiid 
								 								--AND e.hcid=c.req_hcid AND e.fgid=c.fgid 
																--AND e.ttid=(SELECT f.ttid FROM person f WHERE f.pid=c.doctor_id)
																)
							WHERE a.bprid=".$bprid;
						$rt = $base->dbQuery($sqt);			
						$rec['cost_dr'] = @intval($rt->fields['cost_dr']);
						$rec['cost_jp'] = @intval($rt->fields['cost_jp']);
						$rec['cost_other'] = @intval($rt->fields['cost_other']);
						$rec['sales_rs'] = @intval($rt->fields['sales_rs']);
						$rec['amount'] = $rt->fields['sales_rs'] + $rt->fields['cost_other'] + $rt->fields['cost_jp'] + $rt->fields['cost_dr'];
						break;
				case 4 : // Biaya Laboratorium
						/*
						$sqt = "
							SELECT f.cost_dr,f.cost_jp,f.cost_other,f.sales_rs
							FROM bill_patient_row a
								 LEFT JOIN lab_order_chem_detail b ON (b.lodid=a.bill_id)
								 LEFT JOIN lab_order_chem c ON (c.locid=b.locid)
								 LEFT JOIN regpatient d ON (d.regpid=c.regpid)
								 --LEFT JOIN lab_tarif g ON (g.ltpid=b.ltpid AND g.hcid=d.req_hcid AND g.fgid=d.fgid)
								 LEFT JOIN regpatient_package e ON (e.regpid=d.regpid)
								 LEFT JOIN poly_tdk_cost f ON (f.ptiid=e.ptiid AND f.bill_id=b.ltpid 
								 								--	AND f.hcid=d.req_hcid AND f.fgid=d.fgid
																)
							WHERE a.bphid=4
								  AND a.bprid=".$bprid;
						$rt = $base->dbQuery($sqt);			
						$rec['cost_dr'] = @intval($rt->fields['cost_dr']);
						$rec['cost_jp'] = @intval($rt->fields['cost_jp']);
						$rec['cost_other'] = @intval($rt->fields['cost_other']);
						$rec['sales_rs'] = @intval($rt->fields['sales_rs']);
						$rec['amount'] = $rt->fields['sales_rs'] + $rt->fields['cost_other'] + $rt->fields['cost_jp'] + $rt->fields['cost_dr'];
						*/
						break;							
				case 5 : // Biaya Radiologi	
						$sqt = "
							SELECT f.cost_dr,f.cost_jp,f.cost_other,f.sales_rs
							FROM bill_patient_row a
								 LEFT JOIN radiologi_order b ON (b.roid=a.bill_id)
								 LEFT JOIN regpatient c ON (c.regpid=b.regpid)
								 --LEFT JOIN radiologi_tarif d ON (d.rsid=b.rsid AND d.hcid=c.req_hcid AND d.fgid=c.fgid)
								 LEFT JOIN regpatient_package e ON (e.regpid=c.regpid)
								 LEFT JOIN poly_tdk_cost f ON (f.ptiid=e.ptiid AND f.bill_id=b.rsid 
								 								--AND f.hcid=c.req_hcid AND f.fgid=c.fgid
															   )
							WHERE a.bphid=5
								  AND a.bprid=".$bprid;
						$rt = $base->dbQuery($sqt);			
						$rec['cost_dr'] = @intval($rt->fields['cost_dr']);
						$rec['cost_jp'] = @intval($rt->fields['cost_jp']);
						$rec['cost_other'] = @intval($rt->fields['cost_other']);
						$rec['sales_rs'] = @intval($rt->fields['sales_rs']);
						$rec['amount'] = $rt->fields['sales_rs'] + $rt->fields['cost_other'] + $rt->fields['cost_jp'] + $rt->fields['cost_dr'];
						break; 
				case 8 : // Biaya Jasa Visite Dokter	
							/*
						$sqt = "SELECT f.cost_dr,f.cost_jp,f.cost_other,f.sales_rs
								FROM bill_patient_row a
									 LEFT JOIN kunjungan_dokter b ON (b.kdid=a.bill_id)
									 LEFT JOIN regpatient c ON (c.regpid=b.regpid)
									 LEFT JOIN regpatient_package e ON (e.regpid=c.regpid)
									 LEFT JOIN poly_tdk_cost f ON (f.ptiid=e.ptiid AND f.bill_id=b.kdid 
									 								--AND f.hcid=c.req_hcid AND f.fgid=c.fgid
																	)
								WHERE a.bphid=8
									  AND a.bprid=".$bprid;
						$rt = $base->dbQuery($sqt);			
						$rec['cost_dr'] = @intval($rt->fields['cost_dr']);
						$rec['cost_jp'] = @intval($rt->fields['cost_jp']);
						$rec['cost_other'] = @intval($rt->fields['cost_other']);
						$rec['sales_rs'] = @intval($rt->fields['sales_rs']);
						$rec['amount'] = $rt->fields['sales_rs'] + $rt->fields['cost_other'] + $rt->fields['cost_jp'] + $rt->fields['cost_dr'];
						*/
						break; 
			}					
		} 
		else 
		{					
			$rec['paket_id'] = 'null';
			$rec['is_paket'] = 'f';
			
			switch($bill_header)
			{
				case 2 : // biaya penggunaan alat
						/*
						 $sqt = "
							SELECT g.tarif_khusus_p as amount, g.cost_dr,g.cost_jp,g.cost_other,g.sales_rs
							FROM bill_patient_row a
								 LEFT JOIN patient_alat b ON (b.paid=a.bill_id)
								 LEFT JOIN equipment_tarif g ON (g.etid=b.etid)
							WHERE a.bphid=2 and a.bprid=".$bprid;
						$rt = $base->dbQuery($sqt);			
						$rec['cost_dr'] = @intval($rt->fields['cost_dr']);
						$rec['cost_jp'] = @intval($rt->fields['cost_jp']);
						$rec['cost_other'] = @intval($rt->fields['cost_other']);
						$rec['sales_rs'] = @intval($rt->fields['sales_rs']);
						$rec['amount'] = $rt->fields['sales_rs'] + $rt->fields['cost_other'] + $rt->fields['cost_jp'] + $rt->fields['cost_dr'];
						*/
						break;
				case 3 : // biaya tindakan
						 $sqt = "
							SELECT c.tarif_tdk as amount, c.cost_dr,c.cost_jp,c.cost_other,c.sales_rs
							FROM bill_patient_row a
								 LEFT JOIN patient_tindakan b ON b.ptid=a.bill_id
								 LEFT JOIN poly_tdk_tarif c ON c.pttid=b.pttid
							WHERE a.bprid=".$bprid;
						$rt = $base->dbQuery($sqt);			
						$rec['cost_dr'] = @intval($rt->fields['cost_dr']);
						$rec['cost_jp'] = @intval($rt->fields['cost_jp']);
						$rec['cost_other'] = @intval($rt->fields['cost_other']);
						$rec['sales_rs'] = @intval($rt->fields['sales_rs']);
						$rec['amount'] = $rt->fields['sales_rs'] + $rt->fields['cost_other'] + $rt->fields['cost_jp'] + $rt->fields['cost_dr'];
						break;
				case 4 : // Biaya Laboratorium
						/*
						$sqt = "
							SELECT g.tarif as amount, g.cost_dr,g.cost_jp,g.cost_other,g.sales_rs
							FROM bill_patient_row a
								 LEFT JOIN lab_order_chem_detail b ON (b.lodid=a.bill_id)
								 LEFT JOIN lab_order_chem c ON (c.locid=b.locid)
								 LEFT JOIN regpatient d ON (d.regpid=c.regpid)
								 LEFT JOIN lab_tarif g ON (g.ltpid=b.ltpid AND g.hcid=d.req_hcid AND g.fgid=d.fgid)
							WHERE a.bphid=4
								  AND a.bprid=".$bprid;
						$rt = $base->dbQuery($sqt);			
						$rec['cost_dr'] = @intval($rt->fields['cost_dr']);
						$rec['cost_jp'] = @intval($rt->fields['cost_jp']);
						$rec['cost_other'] = @intval($rt->fields['cost_other']);
						$rec['sales_rs'] = @intval($rt->fields['sales_rs']);
						$rec['amount'] = $rt->fields['sales_rs'] + $rt->fields['cost_other'] + $rt->fields['cost_jp'] + $rt->fields['cost_dr'];
						*/
						break;							
				case 5 : // Biaya Radiologi	
						$sqt = "
							SELECT d.tarif_khusus as amount, d.cost_dr,d.cost_jp,d.cost_other,d.sales_rs
							FROM bill_patient_row a
								 LEFT JOIN radiologi_order b ON (b.roid=a.bill_id)
								 LEFT JOIN regpatient c ON (c.regpid=b.regpid)
								 LEFT JOIN radiologi_tarif d ON (d.rsid=b.rsid AND d.hcid=c.req_hcid AND d.fgid=c.fgid)
							WHERE a.bphid=5
								  AND a.bprid=".$bprid;
						$rt = $base->dbQuery($sqt);			
						$rec['cost_dr'] = @intval($rt->fields['cost_dr']);
						$rec['cost_jp'] = @intval($rt->fields['cost_jp']);
						$rec['cost_other'] = @intval($rt->fields['cost_other']);
						$rec['sales_rs'] = @intval($rt->fields['sales_rs']);
						$rec['amount'] = $rt->fields['sales_rs'] + $rt->fields['cost_other'] + $rt->fields['cost_jp'] + $rt->fields['cost_dr'];
						break; 
				case 8 : // Biaya Jasa Visite Dokter	
						 /*
						$sqt = "SELECT f.cost_dr,f.cost_jp,f.cost_other,f.sales_rs
								FROM bill_patient_row a
									 LEFT JOIN kunjungan_dokter b ON (b.kdid=a.bill_id)
									 LEFT JOIN regpatient c ON (c.regpid=b.regpid)
									 LEFT JOIN regpatient_package e ON (e.regpid=c.regpid)
									 LEFT JOIN poly_tdk_cost f ON (f.ptiid=e.ptiid AND f.bill_id=b.kdid AND f.hcid=c.req_hcid AND f.fgid=c.fgid)
								WHERE a.bphid=8
									  AND a.bprid=".$bprid;	
						$rt = $base->dbQuery($sqt);			
						$rec['cost_dr'] = @intval($rt->fields['cost_dr']);
						$rec['cost_jp'] = @intval($rt->fields['cost_jp']);
						$rec['cost_other'] = @intval($rt->fields['cost_other']);
						$rec['sales_rs'] = @intval($rt->fields['sales_rs']);
						$rec['amount'] = $rt->fields['sales_rs'] + $rt->fields['cost_other'] + $rt->fields['cost_jp'] + $rt->fields['cost_dr'];					
						*/									
						break; 
				case 9 : // Biaya Kamar Operasi
						/*
						$sqt = "SELECT d.tarif_kamar as amount
								FROM bill_patient_row a
									 LEFT JOIN or_order b ON (b.ooid=a.bill_id)
									 LEFT JOIN or_order_tdk c ON (c.ooid=b.ooid)
									 LEFT JOIN or_tarif_standard d ON (d.otdkid=c.otdkid AND d.hcid=c.hcid)
								WHERE a.bprid=".$bprid;															
						$rt = $base->dbQuery($sqt);			
						$rec['cost_dr'] = @intval($rt->fields['cost_dr']);
						$rec['cost_jp'] = @intval($rt->fields['cost_jp']);
						$rec['cost_other'] = @intval($rt->fields['cost_other']);
						$rec['sales_rs'] = @intval($rt->fields['sales_rs']);
						$rec['amount'] = $rt->fields['sales_rs'] + $rt->fields['cost_other'] + $rt->fields['cost_jp'] + $rt->fields['cost_dr'];
						*/
						break; 
			}			
		}

		$sql = "SELECT * FROM bill_patient_row WHERE bprid = " . $bprid;
		$rs  = $base->dbQuery($sql);
		$sqlu = $base->db->getUpdateSql($rs, $rec);
		/*
		echo '<pre>';
		print_r($this->Q);
		echo '</pre>';
		echo $sqlu;
		echo '<pre>';
		print_r($rec);
		echo '</pre>';
		die();
		*/
		$ok = $base->dbQuery($sqlu);
		if(!$ok) break;
		
		die('<script language="javascript">				
				window.location.replace(\'?mod=kasir_lihat_bill&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'\');
			</script>');
	}

	    // {{{ sub_act_add_bill()

    /**
     * Aksi tambah bill.
     *
     * @param object $base An instance of Base object.
     *
     * @author Firman Wandayandi <firman@php.net>
	 * Last edited dadan <developer7@gmail.com>
     */
    function sub_act_add_bill($base)
    {
        // Debugging
			//$base->db->debug = true;
			
			$regpid = $this->get_var('regpid',-1);
			$pid = $this->get_var('pid');
			$katastrofik = $this->get_var('katastrofik','false');
						
			$base->db->beginTrans();
			$lock_sql = "SELECT * FROM regpatient WHERE regpid = ".$regpid." FOR UPDATE";			
			$base->dbquery($lock_sql);
			
			$ifirm_id = $this->get_var('ifirm_id');
			$ins_pay_type = $this->get_var('ins_pay_type');
			
			$nomenu = ($this->get_var('from')=='apotek')?'_nomenu':'';
			$from = ($this->get_var('from')=='apotek')?'apotek':'';
			
			$rscek = $base->dbquery("SELECT ifirm_id,ins_pay_type FROM regpatient WHERE regpid = ".$regpid);
			
			if($rscek->fields['ifirm_id'] != $ifirm_id || $rscek->fields['ins_pay_type'] != $ins_pay_type)
			{
				die("<script>alert('Proses dibatalkan. ADA PERUBAHAN PENJAMIN. Cek kembali Tagihan Pasien.');
					 		 window.location.replace('?mod=kasir_lihat_bill".$nomenu."&pid=".$pid."&regpid=".$regpid."&from=".$from."&".MYSID."');
					 </script>");
			}
									
			//echo '</pre>';/**/
			//$base->db->debug = true;
    	
			if($this->get_var('is_debug')=='t')
			{
				$base->db->debug = true;
				$base->db->beginTrans();
			}
			$base->kcfg['soft_error'] = true;		
	
			$savedraft = $this->get_var('savedraft','f');
			
			$tagihan_pasien = array_sum($this->P['amount']);
	
			$jkid           = $this->get_var('jkid', 'NULL');
			$ifirm_id       = $this->get_var('ifirm_id', 'NULL');
			$ifirm_id				= ($ifirm_id==0)?'NULL':$ifirm_id;
			$ls_harga       = $this->P['harga'];
			$ls_amount      = (array) $this->P['amount'];
			$ls_bprid       = (array) $this->P['bprid'];
			$ls_bphid       = (array) $this->P['bphid'];
			$ls_bill_id     = (array) $this->P['new_id'];
			$ls_did         = (array) $this->P['did'];
			$regpid         = $this->get_var('regpid',-1);
			$pid            = $this->get_var('pid',-1);
			$kasir          = $_SESSION['userdata']->pid;
			$time           = $base->db->dbtimestamp(time());
			$ls_doctor_id   = (array) $this->get_var('doctor_id');
			
			$ls_company_disc		= (array) $this->P['company_disc'];
			$ls_company_cost_dr		= (array) $this->P['company_cost_dr'];
			$ls_company_sales_rs 	= (array) $this->P['company_sales_rs'];
			
			$ls_potongan    = (array) $this->P['potongan'];
			$ls_unit        = (array) $this->P['unit'];
			$ls_bill_type   = (array) $this->P['bill_type'];
			$ls_checked_bill = (array) $this->P['bill_id'];		
			$ls_description = (array) str_replace('%','@@',$this->P['new_desc']);
			$ls_note = (array) $this->P['note'];
			
			$ls_tax = (array) $this->P['tax'];
	
			$xf = array();
			$xf['nama_pegawai'] = $this->P['nama_pegawai'];
			$xf['firm_member']  = $this->P['firm_member'];
			$xf['firm_member']  = ($xf['firm_member']==0)?'NULL':$xf['firm_member'];
			$xf['hub_pegawai']  = $this->P['hub_pegawai'];
			$xf['bagian']       = $this->P['bagian'];
			$xf['subgroup']     = $this->P['subgroup'];
			$xf['nopeg']        = $this->P['nopeg'];
			$xf['ifirm_id']     = $ifirm_id;
			$xf['bill_type']    = $this->P['bill_type'];
			
			$pasien_rawat_inap = $base->dbGetOne("SELECT is_inpatient FROM regpatient WHERE regpid=".$regpid);
			
			#echo "test : ".$xf['firm_member'];
      // Cek apakah ada notes.
			if ($this->_is_note_exists($base,$regpid) && $this->get_var('from') <> 'apotek') 
			{
				$this->page_msg = $base->getLang(
						'<script language="javascript">' .
								'alert(\''.$base->getLang('Ada note untuk bill, silahkan dilihat dulu').'.\');' .
						'</script>'
				);
				
				return $this->sub_lihat_bill($base);
			}

			$sql_updateBills = $sql_newBills = $sql_deleteBills = $sql_payBills = array();
			$potongan = 0;
			$affected_bprid = array();

			$newPayments = array();
			//luki: check just before update
			if (is_array($ls_bprid))
			{
				foreach ($ls_bprid as $k => $bprid)
				{
					$cek_bprid = intval($bprid);
					break;
				}
				$sql = "SELECT bpid FROM bill_patient_row WHERE bprid={$cek_bprid}";
				$test = $base->dbGetOne($sql);
				if ($test != '')
				{
					//sudah ada bill ...
					echo "<script language=\"javascript\">window.location.replace('?mod=kasir_payment{$nomenu}&pid={$pid}&regpid={$regpid}&bpid={$test}&from={$from}".MYSID."');</script>";
					return;
				}
			}

			foreach ($ls_bprid as $k => $bprid) 
			{
				// Set bill_type.
				$bill_type = 'n';
				
				if (isset($ls_bill_type[$k])) 
				{
						$bill_type = $ls_bill_type[$k];
				}

				// Unsigned number.
				$bprid = (int) abs($bprid);
				if (!isset($ls_checked_bill[$k]) && $bprid != 0) 
				{
					$sqb = "select bphid, bill_id from bill_patient_row where bprid=$bprid";
					$rb = $base->dbQuery($sqb);
					if($rb->fields['bphid']==3)
						$sql_deleteBills[] = "DELETE FROM patient_tindakan WHERE ptid=".$rb->fields['bill_id'];
					else
           	$sql_deleteBills[] = "DELETE FROM bill_patient_row WHERE bprid=$bprid";
          continue;
        }

        if ($bprid >= 0 && isset($ls_checked_bill[$k])) // Add/Update bill.
		{
					if(@intval($ifirm_id) > 0) {
							/*if($bill_type!='n') {							
								echo 'ls : ' .	$ls_harga[$k] - $ls_potongan[$k] . '<hr>';
								$discount = (float) $ls_harga[$k] - $ls_potongan[$k];					
							} else */
							
							$discount = (float) $ls_potongan[$k];
					} else 
							$discount = (float) $ls_potongan[$k]; # before hanya ini aja (save draft untuk penjamin)
					$company_disc =(float) $ls_company_disc[$k];
					/*if (!$this->_test_nilai_minus($discount,$base)) 
					{
						return $this->sub_lihat_bill($base);
					}
	
					if (!$this->_test_nilai_minus($ls_amount[$k],$base)) 
					{
						return $this->sub_lihat_bill($base);
					}*/
	
					if ($ls_amount[$k] == 0) 
					{
          	//$amount = round((float) $ls_harga[$k], 2);
						$amount = 0;
          } 
					else 
					{
          	$amount = (float) $ls_amount[$k];
          }
					$tax = intval($ls_tax[$k]);
					if(@intval($ifirm_id) > 0)
					{	
						$discount = $discount;// + $tax;
						$real_amount = (float) $ls_harga[$k];// + $tax;
					}
					else
					{
						#$amount = $amount + $tax;
						#if($bill_type=='s' || $bill_type=='d')
						if($bill_type=='s' || $bill_type=='d' || $bill_type=='f')
							$real_amount = (float) ($ls_amount[$k] + $discount);# + $tax;
						else
							$real_amount = (float) $ls_amount[$k];
					#$real_amount = $amount - $discount;
					}
          // Insert
          if ($bprid == 0) 
			{
						$bphid = (int) $ls_bphid[$k];
						$doctor_id = (int) $ls_doctor_id[$k];
						$numcount  = (float) $ls_unit[$k];
						$description = $base->db->qstr($ls_description[$k],get_magic_quotes_gpc());
						$note = $ls_note[$k];
	
						if (!$this->_test_nilai_minus($numcount,$base)) 
						{
							return $this->sub_lihat_bill($base);
						}
	
						$bill_id = abs($ls_bill_id[$k]);
					
						$arr_stamp = array("materai", "biaya materai","stamp duty");
            if (empty($bill_id) || $bphid == 8) 
						{
							if(in_array(strtolower($ls_description[$k]),$arr_stamp))
								$bill_id = -1;
							else
               	$bill_id = 0;
            }					

						// Mencoba menemukan gmtid.
						$gmtid = 0;
						$sql = 'SELECT txtgmtid FROM bill_patient_header '.
									 "WHERE bphid=$bphid";

						$sql = $base->dbGetOne($sql);
            if (!empty($sql)) 
						{
							if (!empty($ls_did[$k]) && $ls_did[$k] > 0) 
							{
									$sql = sprintf($sql, $ls_did[$k]);
							} else {
									$sql = sprintf($sql, $bill_id);
							}

							$gmtid= (int) $base->dbGetOne($sql);
            }

						$gmtid = !empty($gmtid) ? $gmtid : 'NULL';
						$doctor_id = !empty($doctor_id) ? $doctor_id : 'NULL';

						//$real_amount = $ls_harga[$k];						
						if ($bill_type == 'f' || $bill_type == 'd' || $bill_type == 's') 
						{
							if(intval($ifirm_id) > 0)
							{
								$discount = $discount;								
								$potongan = $company_disc; #before tidak di comment								
							}
							else
							{
								$potongan = $discount;
								//$real_amount = $real_amount - $potongan;
								$discount = 0;
							}
						} else {
								$potongan = 0;
						}

						$is_billed = empty($amount) ? 't' : 'f';
          
						//untuk tindakan descripsinya diambil dari billname tabel poly_tdk_list
						if($bphid == 3)
						{
							$description = $base->dbGetOne("SELECT (CASE WHEN billname is NULL OR billname='' THEN tdkname ELSE billname END) as tindakan FROM poly_tdk_list WHERE ptiid=".$bill_id);
							$description .= " [".$this->_get_doctor_name($base,$doctor_id)."]";
							$description = "'$description'";
						}
					
						// Biaya Administrasi Rawat Inap bila lebih dari 500000, tetep dijadikan 500000
						/*if($bphid == 24)
						{
							if ($real_amount > 1500000) {
								$real_amount = $discount = 1500000;
							} else {
								$real_amount = $real_amount;
								$discount = $discount;
							}
						}*/
					
						$coaid_biaya_adm_ranap = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account='MY_ADM_INCOME_IP'");
						if($bphid == 17) 
						{
							if($pasien_rawat_inap=='t')
								$coaid_biaya_adm_ranap = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account='MY_INCOME_MISC_IP'");
							else
								$coaid_biaya_adm_ranap = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE default_account='MY_INCOME_MISC_OP'");
						}
					
					
						if($savedraft=='f' || ($savedraft=='t' && $bphid!=17 && $bphid!=24))
						{
							$sql = 'INSERT INTO bill_patient_row(' .
										'bphid, doctor_id, amount, numcount, ' .
										'discount, create_id, modify_id, ' .
										'description, bpid, bill_id, title, ' .
										'regpid, gmtid, real_amount, jkid, ' .
										'ifirm_id, bill_type, potongan, is_billed ' .
										', bphid_type' .
										', coaid' .
										', sales_rs' .
										', note' .
									 ')' .
									 'VALUES(' .
										"{$bphid}, {$doctor_id}, {$amount}, " .
										"{$numcount}, {$potongan}, " .
										"{$_SESSION['userdata']->pid}, " .
										"{$_SESSION['userdata']->pid}, " .
										"{$description}, '%s', {$bill_id}, " .
										"'(Tambahan dari Kasir)', {$regpid}, " .
										"{$gmtid}, {$real_amount}, {$jkid}, " .
										"{$ifirm_id}, '{$bill_type}', " .
										"{$discount}, '{$is_billed}'" .
										", '-1'" .
										", {$coaid_biaya_adm_ranap}" .
										", {$amount}" .
										", '{$note}'" .
									 ')';
						}
						
						if($bphid == 2)
						{
							$sqe = "
									SELECT 	a.coaid,a.coaid_inpatient, a.coaid_provision, 										
											b.cost_dr,b.cost_jp,b.sales_rs,b.cost_other										
									FROM equipment_tarif b,equipment a 
									WHERE a.eqid=b.eqid AND b.etid=$bill_id
									";
							$re = $base->dbQuery($sqe);	
							if($pasien_rawat_inap=='t') $coaid_biaya_adm_ranap = $re->fields['coaid_inpatient'];
							else $coaid_biaya_adm_ranap = $re->fields['coaid'];
							$sql = 'INSERT INTO bill_patient_row(' .
                                'bphid, doctor_id, amount, numcount, ' .
                                'discount, create_id, modify_id, ' .
                                'description, bpid, bill_id, title, ' .
                                'regpid, gmtid, real_amount, jkid, ' .
                                'ifirm_id, bill_type, potongan, is_billed ' .
																', bphid_type' .
																', coaid' .
																', sales_rs' .
																', cost_dr' .
																', cost_jp' .
																', cost_other' .
																', cost_dr_orig' .
																', cost_jp_orig' .
																', cost_other_orig' .
																', sales_rs_orig' .
																', coaid_cost' .
																', coaid_charges' .
																', note' .
                           ')' .
                           'VALUES(' .
                                "{$bphid}, {$doctor_id}, {$amount}, " .
                                "{$numcount}, {$potongan}, " .
                                "{$_SESSION['userdata']->pid}, " .
                                "{$_SESSION['userdata']->pid}, " .
                                "{$description}, %s, {$bill_id}, " .
                                "'(Tambahan dari Kasir)', {$regpid}, " .
                                "{$gmtid}, {$amount}, {$jkid}, " .
                                "{$ifirm_id}, '{$bill_type}', " .
                                "{$discount}, '{$is_billed}'" .
														", '-1'" .
														", {$coaid_biaya_adm_ranap}" .
														", ". ($re->fields['sales_rs'] - $potongan) .
														", ".$re->fields['cost_dr'] .
														", ".$re->fields['cost_jp'] .
														", ".$re->fields['cost_other'] .
														", ".$re->fields['cost_dr'] .
														", ".$re->fields['cost_jp'] .
														", ".$re->fields['cost_other'] .
														", ".$re->fields['sales_rs'] .
														", {$coaid_biaya_adm_ranap}" .
														", ".$re->fields['coaid_provision'] .
														", '{$note}'" .
																			 ')';
						}
						
					
						   //echo $sql;
						   //die();
           	$sql_newBills[] = $sql;
            if (!empty($discount) && (!empty($ifirm_id) && $ifirm_id != 'NULL')) 
						{
								$newPayments[] = count($sql_newBills) - 1;
						}
					} 
					else // end if ($bprid == 0) // brarti update
					{
						//$real_amount = $ls_harga[$k];
						if ($bill_type == 'f' || $bill_type == 'd' || $bill_type == 's') 
						{
							if(intval($ifirm_id) > 0)
							{
								$discount = $discount;
								$potongan = $company_disc; #before tidak di comment
							}
							else
							{
								$potongan = $discount;
								//$real_amount = $real_amount - $potongan;
								$discount = 0;
							}
						} else {
								$potongan = 0;
						}

						if ($amount == 0) {
								$is_billed = 't';
						} else {
								$is_billed = 'f';
						}

						if($bill_type == 't')
						{
							$real_amount = $ls_harga[$k];
						}

						switch($bill_type)
						{
							case 'n' :  $sql_costdr = "SELECT cost_dr_orig FROM bill_patient_row WHERE bprid= " . $bprid;
										$vcostdr = $base->dbGetOne($sql_costdr);
										$vcostdr = floatval($vcostdr);
										$sql_salesdr = "SELECT sales_rs_orig FROM bill_patient_row WHERE bprid= " . $bprid;
										$vsalesdr = intval($base->dbGetOne($sql_salesdr));
										if($vcostdr==0 && $vsalesdr==0) $vsalesdr = $amount + $discount;
										$sql_type = ",cost_dr=".$vcostdr.",sales_rs=".$vsalesdr." ";
										break;
							case 'f' :  $sql_costdr = "SELECT cost_dr_orig FROM bill_patient_row WHERE bprid= " . $bprid;
										$vcostdr = $base->dbGetOne($sql_costdr);
										$vcostdr = floatval($vcostdr);
										$sql_salesdr = "SELECT sales_rs_orig FROM bill_patient_row WHERE bprid= " . $bprid;
										$vsalesdr = intval($base->dbGetOne($sql_salesdr));									
										if(intval($ifirm_id)>0)
											$vcostdr = intval($vcostdr) - intval($company_disc);
										else
											$vcostdr = intval($vcostdr) - intval($potongan);
										if($vcostdr==0 && $vsalesdr==0) $vsalesdr = $amount + $discount;	
										$sql_type = ",cost_dr=".$vcostdr.",sales_rs=".$vsalesdr." ";
										break;
							case 's' : 	$sql_costdr = "SELECT cost_dr_orig FROM bill_patient_row WHERE bprid= " . $bprid;
										$vcostdr = $base->dbGetOne($sql_costdr);
										$vcostdr = floatval($vcostdr);
										$sql_salesdr = "SELECT sales_rs_orig FROM bill_patient_row WHERE bprid= " . $bprid;
										$vsalesdr = $base->dbGetOne($sql_salesdr);						
										
										if(intval($ifirm_id)>0)
											$vsalesdr = intval($vsalesdr) - intval($company_disc);
										else
											$vsalesdr = intval($vsalesdr) - intval($potongan);
										if($vcostdr==0 && $vsalesdr==0) $vsalesdr = $amount + $discount;
										$sql_type = ",cost_dr=".$vcostdr.",sales_rs=".$vsalesdr." ";
										#$amount = $amount - $potongan;
										break;
							case 'd' :	$sqlc = "SELECT cost_dr, sales_rs,cost_dr_orig, sales_rs_orig FROM bill_patient_row WHERE bprid= " . $bprid;
										$rc = $base->dbQuery($sqlc);									
										$amount_orig = $this->P['amount_normal'][$k];
										#echo $ls_company_cost_dr[$k] . ' :: ' . $ls_company_sales_rs[$k] . '<hr>';
										if(intval($ifirm_id)>0)
										{
											$vcostdr = str_replace(',','', $ls_company_cost_dr[$k]);											
											$vsalesdr = str_replace(',','', $ls_company_sales_rs[$k]);
										}
										else
										{
											$vcostdr = ($amount * $rc->fields['cost_dr_orig']) / $amount_orig;
											$vsalesdr =($amount * $rc->fields['sales_rs_orig']) / $amount_orig;
										}
										$vcostdr = floatval($vcostdr);
										if($vcostdr==0 && $vsalesdr==0) $vsalesdr = $amount + $discount;
										$sql_type = ", cost_dr=".$vcostdr.", sales_rs=".$vsalesdr." ";
										break;
							default	 :	
										$sql_type = "";
										break;
						}
						
						if($savedraft=='t')
						{
							if(intval($ifirm_id)>0)
							{
									#$amount = $discount;
							}
							
							$sql = "UPDATE bill_patient_row 
									SET amount = {$amount},
										discount = {$potongan},
										real_amount = {$real_amount},
										potongan = {$discount},
										is_fix = 1,
										modify_id = {$_SESSION['userdata']->pid},
										modify_time = NOW(), jkid = {$jkid},
										ifirm_id = {$ifirm_id},
										bill_type = '".$bill_type."',
										amount_tax = {$tax}
										$sql_type
									WHERE bprid =  $bprid";
						}
						else
						{
							//ADD PPN By cx
                            
                            $cek_obat = $base->dbQuery("SELECT bphid, bill_id, regpid, description FROM bill_patient_row WHERE bprid=".$bprid." LIMIT 1");
                            
                            if((($cek_obat->fields['bphid']=='16') OR ($cek_obat->fields['bphid']=='40')) AND (strtolower($cek_obat->fields['description'])!='retur'))
                            {
                                $cek_ppn = $base->dbQuery("SELECT persenop, persenip FROM mst_barang a, transaksi_d b WHERE b.kode_trans_d=".$cek_obat->fields['bill_id']." AND a.kode_brg=b.kode_brg LIMIT 1");
                            }
                            
                            $ppn = ($pasien_rawat_inap=='t')?$cek_ppn->fields['persenip']:$cek_ppn->fields['persenop'];
                            $ppn = ($ppn=='')?0:$ppn;
                            
							$sql = 'UPDATE bill_patient_row SET ' .
										"bpid = %d, amount = {$amount}, " .
										"discount = {$potongan}, " .
										"is_fix = 1, ".
										"modify_id = {$_SESSION['userdata']->pid}, " .
										"modify_time = NOW(), jkid = {$jkid}, " .
										"ifirm_id = {$ifirm_id}, " .
										"real_amount = {$real_amount}, " .
										"bill_type = '{$bill_type}', ".
										"potongan = {$discount}, ".
										"is_billed = '{$is_billed}' " . 
										",amount_tax = {$ppn} " . $sql_type .
									 "WHERE bprid =  $bprid";
						}
						//echo 'sql : '.$sql.'<br><br>';
						$sql_updateBills[] = $sql;					
						if (!empty($discount) && (!empty($ifirm_id) && $ifirm_id != 'NULL')) 
						{
							$affected_bprid[] = $bprid;
						}
						
						// radiologi
						$sqll = "
								SELECT a.llrid
								FROM log_lab_rad a
								WHERE a.rsid = (SELECT b.bill_id
												FROM bill_patient_row b
												WHERE b.bphid=5 AND b.regpid=".$regpid." AND b.bprid=".$bprid.")
								";
						$rll = $base->dbQuery($sqll);
						while(!$rll->EOF) 
						{
							$sql_updateBills[] = "UPDATE bill_patient_row SET bpid=%d, modify_id={$_SESSION['userdata']->pid}, modify_time = NOW()	WHERE bphid=39 AND bill_id = ". $rll->fields['llrid'];
							$rll->moveNext();
						}
						
						// laboratorium
						$sqll = "
								SELECT a.llrid
								FROM log_lab_rad a
								WHERE a.ltpid = (SELECT b.bill_id
												FROM bill_patient_row b
												WHERE b.bphid=4 AND b.regpid=".$regpid." AND b.bprid=".$bprid.")
								";
						$rll = $base->dbQuery($sqll);
						while(!$rll->EOF) 
						{
							$sql_updateBills[] = "UPDATE bill_patient_row SET bpid = %d, modify_id = {$_SESSION['userdata']->pid}, modify_time = NOW()	WHERE bphid=39 AND bill_id = ". $rll->fields['llrid'];						
							$rll->moveNext();
						}
        	}
      	}
    	}
				
			$base->kcfg['soft_error'] = true;
			$base->db->beginTrans();
			/*------------------ Dadan : Aksi SAVE DRAFT cukup sampe disini sajah ------------------*/
					if($savedraft=='t')
					{
						$sql_draft = array();
						// yg DELETE
						foreach ($sql_deleteBills as $k => $sql) 
						{
							$sql_draft[] = $sql;
						}
						// yg INSERT
						foreach ($sql_newBills as $k => $sql) 
						{
							$sql = sprintf($sql,'NULL');
							$sql_draft[] = $sql;
						}
						// yg UPDATE
						foreach ($sql_updateBills as $k => $sql) 
						{
							$sql_draft[] = $sql;
						}
						
						// EKSEKUSI
						foreach ($sql_draft as $k => $v) 
						{
							$ok = $base->dbQuery($v);
							if(!$ok)
							{
								break;
							}
						}
						// ---------- DEBUG ----------
						if($base->db->debug)
						{
							$base->db->rollbackTrans();
							die('DEBUG SAVE DRAFT');
						}
						if(!$ok)
							$base->db->rollBackTrans();
						else
							$base->db->commitTrans();
						// ---------- DEBUG ----------
						die("<script language=\"javascript\">alert('Bill Saved as Draft');window.location.replace('?mod=kasir_lihat_bill".$nomenu."&pid=".$pid."&regpid=".$regpid."&from=".$from."&".MYSID."');</script>");
					}
			/*------------------ Dadan : Aksi SAVE DRAFT cukup sampe disini sajah ------------------*/
			
			// jangan lupa kalo detail paket nya juga harus di update bpid, amount, discount dan potongan nya
			/* $sql_updateBills[] = "UPDATE bill_patient_row 
														SET real_amount = amount + discount + potongan
														WHERE ppid IS NOT NULL AND bpid IS NULL  AND regpid = ".$regpid;	*/		
														
			$sql_updateBills[] = "UPDATE bill_patient_row 
														SET bpid = %d, 
																amount = 0, 
																discount = 0, 
																potongan = 0
														WHERE ppid IS NOT NULL AND bpid IS NULL  AND regpid = ".$regpid;			
			
			$records = array(
					'regpid'    => $regpid,
					'modify_id' => $_SESSION['userdata']->pid,
					'create_id' => $_SESSION['userdata']->pid
			);
	
			$sql = "SELECT * FROM bill_patient WHERE 1=2";
			$res = $base->dbquery($sql);
			$sql = $base->db->getInsertSQL($res,$records);
			$result = $base->db->execute($sql);
			
			if ($result) 
			{
				$sql  = "SELECT currval('bill_patient_bpid_seq')";
				$bpid = (int) $base->dbGetOne($sql);
	
				foreach ($sql_deleteBills as $ksql => $sql) 
				{
					if ($result) 
					{
							$result = $base->db->execute($sql);
					}
				}
				
				foreach ($sql_newBills as $k => $sql) 
				{
					if ($result) 
					{
							$sql = sprintf($sql, $bpid);
							$result = $base->db->execute($sql);
							if ($result && in_array($k, $newPayments)) {
									$sql = "SELECT currval('bill_patient_row_bprid_seq')";
									$bprid = (int) $base->dbGetOne($sql);
									$affected_bprid[] = $bprid;
					}
				} 
				else 
				{
					break;
				}
			}
	
			foreach ($sql_updateBills as $ksql => $sql) 
			{
				if ($result) 
				{
						$sql = sprintf($sql, $bpid);
						$result = $base->db->execute($sql);
				} 
				else 
				{
						break;
				}
			}
	
    }// END OF : foreach ($ls_bprid as $k => $bprid) (jauh banget sampe sini)

		//update jumlah total bill di bill_patient
		if ($result) 
		{
			$sql = 'SELECT ' .
								'SUM(amount) AS total_amount, ' .
								'SUM(discount) AS total_discount, ' .
								'SUM(real_amount) AS total_real_amount, ' .
			'SUM(potongan) AS total_potongan ' .
						 "FROM bill_patient_row WHERE bpid=$bpid";
			# ikal
			/*$sql = 'SELECT ' .
								'sum(CASE WHEN numcount < 0 THEN -amount ELSE amount END) AS total_amount, ' .
								'SUM(discount) AS total_discount, ' .
			'SUM(potongan) AS total_potongan ' .
							 "FROM bill_patient_row WHERE bpid=$bpid";*/
	
			$result = $base->dbQuery($sql);
	
			$total_amount   = ($result->fields['total_amount']/100) * 100;
			#echo 'total amount : ' . $total_amount . ' :: round : ' . round($total_amount, -2) . '<br>';
			//$total_discount = (@round(($result->fields['total_discount']+$result->fields['total_potongan'])/100,0)) * 100;
			if(@intval($ifirm_id) > 0) {
				$total_discount = ((($result->fields['total_potongan'])/100) * 100); # before
				/*if($ins_pay_type == 0) $total_discount = ((($result->fields['total_real_amount'])/100) * 100) - $result->fields['total_discount'] - $result->fields['total_potongan'];
				else $total_discount = ((($result->fields['total_potongan'])/100) * 100) - $result->fields['total_discount'];*/
			} else
				$total_discount = 0;			
			
			# start : pembulatan harga
			/*if($total_amount > round($total_amount, -2)) { # pembulatan berkurang
				$selisih_total_pembulatan = $total_amount - round($total_amount, -2);	
				$harga_pembulatan = 50 - $selisih_total_pembulatan;
			} elseif($total_amount < round($total_amount, -2)) { # pembulatan naik
				$selisih_total_pembulatan = round($total_amount, -2) - $total_amount;				
				$harga_pembulatan = $selisih_total_pembulatan;
			}			
			
			if($selisih_total_pembulatan > 0) {				
				$coaid = $base->dbGetOne("SELECT coaid FROM gl_coa WHERE coacode='440060'");
				$create_id = $_SESSION['userdata']->pid;
				# insert into bill_patient_row untuk pembulatan harga
				$sqliBlt = "INSERT INTO bill_patient_row (
											regpid,bpid,bphid,bill_id,
											coaid,amount,numcount,title,
											description,is_billed,modify_id,create_id,
											real_amount) 
									VALUES (
											$regpid, $bpid, 17, 0,
											$coaid, $harga_pembulatan, 1, 'Pembulatan',
											'Biaya Pembulatan', 'f', $create_id, $create_id,
											$harga_pembulatan)";
				$total_amount = $total_amount + $harga_pembulatan;
			}*/						
			# end : pembulatan harga

			$sql = 'UPDATE bill_patient SET '.
								 "total_amount = $total_amount, ".
								 "total_discount = $total_discount " .
						 "WHERE bpid=$bpid";
			$result = $base->dbQuery($sql);
			
			if($result && ($selisih_total_pembulatan > 0)) $result = $base->dbQuery($sqliBlt);
    }

		//update regpatient bila ada perubahan terutama di pasien perusahaan
		if ($result && $ifirm_id != 0 && $ifirm_id != 'NULL') 
		{
			$sql = 'SELECT ' .
									'ifirm_id, firm_member, nama_pegawai, ' .
									'hub_pegawai,nopeg,bagian,subgroup '.
						 "FROM regpatient WHERE regpid=$regpid";
			$rs = $base->dbQuery($sql);
			if ($rs) 
			{
					$sql = $base->db->getUpdateSQL($rs, $xf);
					if ($sql != '') $result = $base->dbQuery($sql);
			}
		}
		$all_disc = $this->get_var('all_disc');
		if($result && $all_disc > 0)
		{
			$gmtid_discount = 1375;
			$records_disc = array(
                        'bpid'          => $bpid,
                        'gmtid'         => $gmtid_discount,
                        'amount'        => $all_disc,
                        'src'           => 'kasir',
                        'pay_type'      => 6, //discount dari keseluruhan
                        'depo_amount'   => 0,
                        'modify_id'     => $_SESSION['userdata']->pid,
                        'create_id'     => $_SESSION['userdata']->pid
              );

              $res = $base->dbQuery('SELECT * FROM bill_patient_payment WHERE 1=2');
              $sql = $base->db->getInsertSQL($res, $records_disc);
              $result = $base->db->execute($sql);
		}

		//PAU: FINAL, TIDAK BOLEH ADA PERUBAHAN LAGI DI BILL_PATIENT!!!
		if ($result)
		{
		  $sql = "UPDATE bill_patient SET is_final='t' WHERE bpid=$bpid";
		  $result = $base->dbquery($sql);
		}
		
		if($result)
		{
			$sql_backup = "INSERT INTO bill_patient_row_backup SELECT * FROM bill_patient_row WHERE bpid=".$bpid;
//			$base->db->rollBackTrans();die($sql_backup);
			$result_bak = $base->dbQuery($sql_backup);
		}
		
		// pasien keluar dan katastrofiknya
		// update db
		$check_dept = $base->dbGetOne("select b.dept_code from regpatient a, department b where a.current_dept_nr=b.did and a.regpid=".$regpid);
		$is_inp = $base->dbGetOne("select is_inpatient from regpatient where regpid=".$regpid);
		
		//erik update 10 jan 2011
		//if($check_dept!='rehab' && $is_inp=='f')
		if($is_inp=='f')
		{
			$sql = "UPDATE regpatient
					 SET	is_discharged='t',
							discharge_date=NOW(),
							modify_id = '{$_SESSION['userdata']->pid}',
							discharge_by = '{$_SESSION['userdata']->pid}',
							is_in_dept = 'f',
							reg_status = 'normal'
					 WHERE regpid='{$regpid}' OR parent_regpid='{$regpid}'";
			$base->dbQuery($sql);
		}
		
		// update katastrofik - nya	
		$sql =  "UPDATE regpatient
				 SET is_katastrofik = ".$katastrofik."
				 WHERE regpid = ".$regpid;
		$base->dbQuery($sql);
		
		// BILa pasien perusahaan maka set bpid buat detail paketnya
		// ------------- START update detail paket mcu --------------
		$sql = "SELECT current_dept_nr FROM regpatient WHERE regpid='".$regpid."'";
		$cur_dept_nr = $base->dbGetOne($sql);
		if($cur_dept_nr=='27')
		{
			$sql = "SELECT bprid,bpid FROM bill_patient_row WHERE regpid='".$regpid."' AND bphid=32 LIMIT 1"; // bphid 32=paket mcu
			$rs  = $base->dbQuery($sql);
			$bpid_paket = $rs->fields['bpid'];
			$bprid_paket = $rs->fields['bprid'];
			
			//if(@intval($ifirm_id) > 0)
			$sqlu = "UPDATE bill_patient_row SET bpid='".$bpid_paket."' WHERE regpid='".$regpid."' AND is_paket='t' AND bpid IS NULL";
			$base->dbQuery($sqlu);
			#$sqlu = "UPDATE bill_patient_row SET bpid=NULL,is_paid='t' WHERE regpid='".$regpid."' AND bprid='".$bprid_paket."'";
			#$base->dbQuery($sqlu);
		}
		//-----------------------------------------------------------
		
		// -------------------------------------- DEBUG -----------------------------------------------
		if($base->db->debug)
		{
			$base->db->rollbackTrans();
			die('DEBUG');
		}
		// -------------------------------------- DEBUG -----------------------------------------------
		
		$this->errmsg = $base->db->ErrorMsg();
		if ($result) 
		{
		#$base->db->rollbackTrans();
				$base->db->commitTrans();
		} else {
				$base->db->rollbackTrans();
		}

		// Debugging
		#$res = $base->db->rollbackTrans();die;

		if (!$result) 
		{
			echo $base->db->ErrorMsg();
            return $this->sub_lihat_bill($base);
    }
		
    $_SESSION['newcost'] = array(); //reset session
		//die();
		//die("ifirm_id : ".$ifirm_id);
		if($ifirm_id!='' && $ifirm_id!='NULL')
			$is_askes = $this->check_firm_is_askes($base,$ifirm_id);
		
		#$base->db->rollbackTrans();
		
		#echo 'ifirm_id: ' . $ifirm_id . ' && is_askes : ' . is_askes.'<br><br>';
		#echo 'tagihan pasien : ' . $tagihan_pasien;
		#die();
		if($ifirm_id>0 && is_askes!='t')
		{
			if($tagihan_pasien > 0)
			{
				//echo "1>>".$nomenu;
				die("<script language=\"javascript\">window.location.replace('?mod=kasir_payment{$nomenu}&pid={$pid}&regpid={$regpid}&bpid={$bpid}&bpidprint=".$bpid."&from=".$from."&".MYSID."');</script>");
			}
			else
			{	
				#$this->sub_autopay($base,$bpid,$total_amount);
				#$base->db->rollbackTrans();
				#die();
				//echo "2>>".$nomenu;
        		die("<script language=\"javascript\">window.location.replace('?mod=kasir_payment{$nomenu}&pid={$pid}&regpid={$regpid}&bpid={$bpid}&bpidprint=".$bpid."&from=".$from."&".MYSID."');</script>");
			}
		}
		else
		{
			// CHECKING bpid
			//$sql = "SELECT * FROM bill_patient WHERE regpid=".$regpid;
			//$cek_bpid = $base->dbGetOne($sql);
			//echo "3>>".$nomenu;
			$tgl = $this->get_var('tgl');
			$kode_gk = $this->get_var('kode_gk');
			$kode_trans = $this->get_var('kode_trans');
			$gltid = $this->get_var('gltid');
			
			die("<script language='javascript'>window.location.replace('?mod=kasir_dopay{$nomenu}&bpid=".$bpid."&pid=".$pid."&regpid=".$regpid."&from=".$from."&tgl=".$tgl."&kode_gk=".$kode_gk."&kode_trans=".$kode_trans."&gltid=".$gltid."&".MYSID."');</script>");
		}
		/*
        echo "<script language=\"javascript\">window.location.replace('?mod=kasir_payment&pid={$pid}&regpid={$regpid}&bpid={$bpid}&".MYSID."');</script>";
		*/
  } /*}}}*/
    // }}}
	
	function sub_autopay($base,$bpid,$total_amount) /*{{{*/
	{
	  	//var_dump($this->isPatientFirm($base, '49'));
		$ifirm_id	= $this->get_var('ifirm_id');
		$regpid 	= $this->get_var('regpid');
		
		// UPDATE ke bill_patient
		$record2 = array(
                'is_closed'		=> 't',
                'modify_id'     => $_SESSION['userdata']->pid,
				'modify_time'   => 'now()',
            );
		$sql = "SELECT * FROM bill_patient WHERE bpid=".$bpid;
		$rs	= $base->dbQuery($sql);
		$sqlu[] = $base->db->getUpdateSQL($rs,$record2);
		
		// UPDATE ke bill_patient_row
		$record3 = array(
                'is_billed'		=> 't',
                'modify_id'     => $_SESSION['userdata']->pid,
				'modify_time'   => 'now()',
            );
		$sql = "SELECT * FROM bill_patient_row WHERE bpid=".$bpid;
		$rs	= $base->dbQuery($sql);
		$sqlu[] = $base->db->getUpdateSQL($rs,$record3);
		
		//=================  by kel  =====================//	  	
		// didieu geuningan letak jang pasien keluar teh		
		//update db
		$check_dept = $base->dbGetOne("select b.dept_code from regpatient a, department b where a.current_dept_nr=b.did and a.regpid=".$regpid);
		if($check_dept!='rehab')
		$sqlu[] = "UPDATE regpatient
						 SET
								is_discharged='t',
								discharge_date=NOW(),
								modify_id = '{$_SESSION['userdata']->pid}',
								discharge_by = '{$_SESSION['userdata']->pid}',
								is_in_dept = 'f',
								reg_status = 'normal'
						 WHERE
								regpid='{$regpid}' OR parent_regpid='{$regpid}'";
		//=================  by kel  =====================//
		
		// START TRANSACTION
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		foreach($sqlu as $k => $v)
		{
			$ok = $base->dbQuery($v);
			if(!$ok) break;
		}
		if($ok)
		{
			$base->db->commitTrans();
		}	
		$base->kcfg['soft_error'] = false;

	} /*}}}*/

	function sub_autopay_and_auto_print($base)/*{{{*/
	{
		#$base->db->debug = true;
		#$base->db->beginTrans();
		$tpl = $base->_get_tpl("autopay_and_auto_print.html");
		$regpid = $this->get_var('regpid');
		$pid = $this->get_var('pid');
		$ifirm_id = $this->get_var('pid');
		$is_askes = $this->check_firm_is_askes($base,$ifirm_id);
		
		// FIRST STEP ------------------------------------------------------------------------------------
		// CHECKING bill, amount billed to patient must zero
		$sql = "SELECT  a.bprid,is_bill_exception(b.ifirm_id,a.bphid,a.bill_id) as bill_excepted
						,a.amount,a.discount
				FROM    bill_patient_row a, regpatient b
				WHERE   a.regpid=b.regpid
						AND b.regpid=".$regpid;
		$rs  = $base->dbQuery($sql);
		while(!$rs->EOF)
		{
			#$tot_amount 	+= $rs->fields['amount'];
			#$tot_discount 	+= $rs->fields['discount'];
			$tot_discount 	+= $rs->fields['amount'];
			
			//if($rs->fields['bill_excepted'] == 't' || $tot_amount > $tot_discount)
			if($rs->fields['bill_excepted'] == 't')
			{
				die("<script language='javascript'>window.location.replace('?mod=kasir_lihat_bill&pid=".$pid."&regpid=".$newregpid."&".MYSID."');</script>");
			}
			$rs->movenext();
		}
		
		// STEP 2 -----------------------------------------------------------------------------------------
		// CREATE bill_patient
		## $tot_real_amount = $tot_amount + $tot_discount;
		$bpid = $base->dbGetOne("SELECT nextval('public.bill_patient_bpid_seq')");
		$record1 = array(
				'regpid'		=> $regpid,
				'bpid'			=> $bpid,
                'is_closed'		=> 't',
                'modify_id'     => $_SESSION['userdata']->pid,
				'modify_time'   => 'now()',
				'total_amount'	=> $tot_amount,
				'total_discount'=> $tot_discount,
            );
		$sql = "SELECT * FROM bill_patient WHERE 1=2";
		$rs  = $base->dbQuery($sql);
		$sqli[] = $base->db->getInsertSql($rs, $record1);
		
		// CREATE bill_patient_payment
		$sql = "SELECT gmtid_payment FROM insurance_firm WHERE ifirm_id=$ifirm_id";
        $gmtid_payment = $base->dbGetOne($sql);

		$record2 = array(
				'bpid'          => $bpid,
				'gmtid'         => $gmtid_payment,
				'amount'        => $tot_discount,
				'src'           => 'tpp',
				'pay_type'      => 3, //asuransi
				'depo_amount'   => 0,
				'assurance_id'  => $ifirm_id,
				'modify_id'     => $_SESSION['userdata']->pid,
				'create_id'     => $_SESSION['userdata']->pid
		);
		$sql = "SELECT * FROM bill_patient_payment WHERE 1=2";
		$rs  = $base->dbQuery($sql);
		$sqli[] = $base->db->getInsertSql($rs, $record2);
		
		// UPDATE ke bill_patient_row
		$record3 = array(
				'bpid'			=> $bpid,
                'is_billed'		=> 't',
                'modify_id'     => $_SESSION['userdata']->pid,
				'modify_time'   => 'now()',
            );
		/*
		$sql = "SELECT * FROM bill_patient_row WHERE regpid=".$regpid;
		$rs	= $base->dbQuery($sql);
		$sqli[] = $base->db->getUpdateSQL($rs,$record3);
		*/
		$sqli[] = "	UPDATE 	bill_patient_row SET 
							bpid=".$bpid."
							,is_billed='t'
							,modify_id=".$_SESSION['userdata']->pid."
							,modify_time='now()'
							,discount=amount
							,real_amount=amount
							,amount=0
					WHERE	regpid = ".$regpid."
							";
		
		// EXECUTE Transaction
		// STEP 3 -----------------------------------------------------------------------------------------
		#print_r($sqli);
		#die();
		$base->kcfg['soft_error'] = true;
		$base->db->beginTrans();
		foreach($sqli as $k => $v)
		{
			$ok = $base->dbQuery($v);
			if(!$ok && $v!='') 
			{
				$base->db->rollBackTrans();
				break;
			}
		}
		if($ok)
		{
			#$base->db->rollBackTrans();
			$base->db->commitTrans();
		}
		
		$base->kcfg['soft_error'] = true;
		$base->db->debug = false;
		#die();
		// STEP 4 -----------------------------------------------------------------------------------------
		// PRINTING if($ok)
		## sample address :
		## cetak kwitansi 	= ?mod=kasir_preview_kwitansi_act&regpid=14&pid=5&bpid=5&pay_date=2006-03-14 10:03:42&print=yes&autoclosing=yes
		## cetak tagihan	= ?mod=kasir_preview_bill_printable&regpid=41&pid=3&bpid=42&printable=yes&tipe=a
		## cetak r2k		= ?mod=r2k_act&regpid=45&pid=14&printable=yes&cmd=print1&
		if($ok)
		{
			$url_kwitansi 	= "?mod=kasir_preview_kwitansi_act&regpid=".$regpid."&pid=".$pid."&bpid=".$bpid."&pay_date=2006-03-14 10:03:42&print=yes&autoclosing=no";
			$url_tagihan	= "?mod=kasir_preview_bill_printable&regpid=".$regpid."&pid=".$pid."&bpid=".$bpid."&printable=yes&tipe=a";
			$url_r2k		= "?mod=r2k_act&regpid=".$regpid."&pid=".$pid."&printable=yes&cmd=print1&";
			$is_inp = $base->dbGetOne("SELECT is_inpatient FROM regpatient WHERE regpid=".$regpid);
			if($is_inp=='f')
			{
				$this->print_detail_bill($base,$regpid,$pid,$bpid);
			}
		}
		else
		{
			$url_kwitansi 	= "#";
			$url_tagihan	= "#";
			$url_r2k		= "#";
		}
		$tpl->assign(array(
			//'VSRC_KWITANSI'	=> $base->kcfg['url']."index.php".$url_kwitansi,
			'VSRC_KWITANSI'	=> $url_kwitansi,
			'VSRC_TAGIHAN'	=> $url_tagihan,
			'VSRC_R2K'		=> $url_r2k,
			'VPID'			=> $pid,
			'VREGPID'		=> $regpid,
			'SID'			=> MYSID,
		));
		$this->tpl = $tpl;
	} /*}}}*//*}}}*/

	/*
	 * dadan 2006-08-05.
	 */
	function sub_merge_bill_baby_to_mom($base)/*{{{*/
	{
		// if($_SESSION['userdata']->pid==1)$base->db->debug = true;
		
		$mpid = $this->get_var('mpid');
		$mregpid = $this->get_var('mregpid');
		$discharge_bayi = $this->get_var('discharge_bayi');
		$chk_cregpid = $this->get_var('chk_cregpid');
		
		if($chk_cregpid=='')
		{
			die("<script language='javascript'>
					alert('HARAP PILH BAYI.');
					window.location.replace('?mod=kasir_lihat_bill&pid=".$mpid."&regpid=".$mregpid."&".MYSID."');
				</script>");
		}
				
		$base->db->beginTrans();
		
		$base->dbquery("SELECT * FROM regpatient WHERE regpid = ".$mregpid." FOR UPDATE");
		
		//die($chk_cregpid);
		$rs_child = $base->dbquery("SELECT * FROM mom_child WHERE child_regpid IN (".$chk_cregpid.")");
		
		while(!$rs_child->EOF)
		{
			$cregpid = $rs_child->fields['child_regpid'];
			
			$cekbayi = $base->dbgetone('SELECT is_discharged FROM regpatient WHERE regpid='.$cregpid);
					
			if($cekbayi=='t' && $discharge_bayi=='true')
			{
				die("<script language='javascript'>
						alert('Bayi sudah dikeluarkan sebelumnya. Untuk menggabungkan tagihan bayi saja, pilih TIDAK pada TUTUP KUNJUNGAN BAYI');
						window.location.replace('?mod=kasir_lihat_bill&pid=".$mpid."&regpid=".$mregpid."&".MYSID."');
					</script>");
			}
			
			$sql_peri = "SELECT hbid FROM vhotel_bed WHERE LOWER(class_name)='perinatologi'";	
				
			// cek dulu apakah registrasi bayinya sebelumnya udah discharge atau belum, kalo udah discharge jgn hitung lagi kamarnya, ntar jadi double
			$cek_discharge = $base->dbgetone("SELECT is_discharged FROM regpatient WHERE regpid=".$cregpid);
			
			if($cek_discharge!='t')		
			{					
				// kalau yang perinatologi (bayi sakit) ngga usah di pulangkan
				$sql = "SELECT * FROM patient_bed_usage WHERE regpid=".$cregpid." AND hbid NOT IN (".$sql_peri.") ";
		
				$rs  = $base->dbQuery($sql);
				$bed_usage = false;
				$addwhere = '';
				$i = 0;
				while(!$rs->EOF)
				{
					$exit_exp = explode(" ",$rs->fields['exit_date']);
					$exit_exp_date = explode("-",$exit_exp[0]);
					$exit_exp_time = explode(":",$exit_exp[1]);
					$tmp = date("Y-m-d H:i:s",mktime($exit_exp_time[0],$exit_exp_time[1],$exit_exp_time[2]+1,$exit_exp_date[1],$exit_exp_date[2],$exit_exp_date[0]));
					$rs->fields['exit_date'] = $tmp;
					
					// Jumlah hari
					$start_date = $rs->fields['start_date'];
					$exit_date = $rs->fields['exit_date'];
					
					$bed_usage = true;
					
					// FOR additional WHERE clause;
						$tanda = ($i<=0)?'':'OR';
						$addwhere .= " ".$tanda." input_date BETWEEN '".$rs->fields['start_date']."' AND '".$rs->fields['exit_date']."'
									";
						
						$i++;
						$e_date = $rs->fields['exit_date'];
					$rs->movenext();
				}
				
				// CHECK keberadaan ruang si bayi
				$sql = "SELECT 't' FROM regpatient WHERE regpid=".$cregpid." AND current_bed_nr IN(".$sql_peri.")";
				$curr_is_peri = $base->dbGetOne($sql);
				if($curr_is_peri!='t' && $bed_usage)
				{
					$addwhere .= " OR DATE(input_date) BETWEEN '".$e_date."' AND '". date("Y-m-d") ."'
										";
					#$sql_hari = "SELECT menghitung_hari(".$rs->fields['exit_date'].",". date("Y-m-d") .")";
				}
				elseif($curr_is_peri!='t' && $bed_usage===false)
				{
					$sql = "SELECT DATE(reg_date) FROM regpatient WHERE regpid=".$cregpid." ";
					$reg_date = $base->dbGetOne($sql);
					#$sql_hari = "SELECT menghitung_hari(". $reg_date .",". date("Y-m-d") .")";
				}
				elseif($curr_is_peri=='t' && $bed_usage===false)
				{
					die("".$base->getLang('Tagihan tidak bisa digabungkan dengan ibunya karena kondisi bayi adalah sakit')."");
				}
				
				//  Ngitung Biaya Perawatan Pasien ah
				$sql = "SELECT * FROM regpatient WHERE regpid=$cregpid";
				$rs_bed = $base->dbquery($sql);
				$hbid = $rs_bed->fields['current_bed_nr'];
				$sql = "SELECT a.stdprice,c.start_booked FROM hotel_class a,hotel_room b,hotel_bed c WHERE (c.hbid=$hbid AND c.hrid=b.hrid AND b.hcid=a.hcid)";
				$rs_bed = $base->dbquery($sql);
				$price = $rs_bed->fields['stdprice'];
				$start_date = $rs_bed->fields['start_booked'];
				if ($start_date == '')
				{
					$sql = "SELECT reg_date FROM regpatient WHERE regpid=$cregpid";
					$start_date = $base->dbgetOne($sql);
					$sql = "UPDATE hotel_bed SET start_booked='$start_date' WHERE hbid = $hbid";
					$base->dbquery($sql);
				}

				$exit_date = date("Y-m-d H:i:s");
				$create_id=$_SESSION['userdata']->pid;
				$sql = "INSERT INTO patient_bed_usage(regpid,hbid,price_per_day,start_date,exit_date,modify_id,create_id) 
						VALUES($cregpid,$hbid,$price,'{$start_date}','{$exit_date}',$create_id,$create_id)";
				$ok = $base->dbquery($sql);			
			}
		
			if($addwhere!='')
			{
				$addwhere = " AND (".$addwhere.")";
			}
			
			$sqlu = "	UPDATE 	bill_patient_row 
						SET 	regpid=".$mregpid."
								,description = 'Bayi-'||replace(description,'Bayi-','')
								,old_regpid=regpid
						WHERE	bpid IS NULL AND regpid=".$cregpid
								.$addwhere;
			$ok = $base->dbquery($sqlu);
								
			$sql = "SELECT 't' FROM patient_bed_usage WHERE regpid=".$cregpid." AND hbid IN (".$sql_peri.")";
			$ada_peri = $base->dbGetOne($sql);
			if($discharge_bayi=='true')
			{
				$sqlu = "	UPDATE 	regpatient 
							SET 	is_discharged='t'
									,discharge_date=now()
									,discharge_by=".$_SESSION['userdata']->pid."
									,bill_status=2
							WHERE	regpid=".$cregpid." ";
				$ok = $base->dbquery($sqlu);
			}
			
			$rs_child->moveNext();
		}
			
		if($base->db->debug == true)
		{
			$base->db->rollBackTrans();
			die('DEBUG');			
		}
		
		if($ok)
		{
			$base->db->commitTrans();
			echo "<script>alert('Proses Penggabungan sudah dilakukan.');</script>";
		}
		else
		{
			$base->db->rollBackTrans();
			echo "<script>alert('Proses Penggabungan Gagal');</script>";
		}
		
		die("<script language='javascript'>
				window.location.replace('?mod=kasir_lihat_bill&pid=".$mpid."&regpid=".$mregpid."&".MYSID."');
			</script>");
	}/*}}}*/

	function sub_edit_tanggal($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('bill_edit_tanggal.html');
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$pbuid = $this->get_var('pbuid');
		$dp = new dateparse;
		
		$sql = "SELECT * FROM patient_bed_usage WHERE pbuid=".$pbuid;
		$rs  = $base->dbQuery($sql);
		
		if($rs->EOF)
		{
			die(''.$base->getLang('Tanggal belum bisa diubah karena pasien masih menempati kamar').'');
		}
		
		while(!$rs->EOF)
		{
			$start_date = explode(" ",$rs->fields['start_date']);
			$sdate = explode("-",$start_date[0]);
			$sjam  = explode(":",$start_date[1]);
			
			$end_date = explode(" ",$rs->fields['exit_date']);
			$edate = explode("-",$end_date[0]);
			$ejam  = explode(":",$end_date[1]);
			
			$sql = "SELECT c.class_name||' '||b.room_location||' '||b.room_nr AS kamar
					FROM   hotel_bed a, hotel_room b, hotel_class c
					WHERE  hbid=".$rs->fields['hbid']."
						   AND a.hrid=b.hrid
						   AND b.hcid=c.hcid";
			$kamar = $base->dbGetOne($sql);
			
			$tpl->assign(array(
				'PID'		=> $pid,
				'REGPID'	=> $regpid,
				'PBUID'		=> $pbuid,
				
				'VKAMAR'		=> $kamar,
				
				'START_D'	=> $dp->get_combo_option_date($sdate[2]),
				'START_M'	=> $dp->get_combo_option_month_long($sdate[1]),
				'START_Y'	=> $dp->get_combo_option_year($sdate[0],$sdate[0]-5,$sdate[0]+5),
				'START_H'	=> $dp->get_combo_option_hour($sjam[0]),
				'START_I'	=> $dp->get_combo_option_minute($sjam[1]),
				
				'END_D'	=> $dp->get_combo_option_date($edate[2]),
				'END_M'	=> $dp->get_combo_option_month_long($edate[1]),
				'END_Y'	=> $dp->get_combo_option_year($edate[0],$edate[0]-5,$edate[0]+5),
				'END_H'	=> $dp->get_combo_option_hour($ejam[0]),
				'END_I'	=> $dp->get_combo_option_minute($ejam[1]),
				
				
			));
			$rs->movenext();
		}
		
		$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_list_tanggal($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('bill_list_tanggal.html');
		$tpl->defineDynamicBlock('row');
		$pid = $this->get_var('pid');
		$regpid = $this->get_var('regpid');
		$dp = new dateparse;
		
		$sql = "SELECT * FROM patient_bed_usage WHERE regpid=".$regpid;
		$rs  = $base->dbQuery($sql);
		
		if($rs->EOF)
		{
			$tpl->assign('row' , '<tr><td colspan="4">'.$base->getLang('Tanggal belum bisa diubah karena pasien masih menempati kamar').'</td></tr>');
		}
		
		while(!$rs->EOF)
		{
			$sql = "SELECT c.class_name||' '||b.room_location||' '||b.room_nr AS kamar
					FROM   hotel_bed a, hotel_room b, hotel_class c
					WHERE  hbid=".$rs->fields['hbid']."
						   AND a.hrid=b.hrid
						   AND b.hcid=c.hcid";
			$kamar = $base->dbGetOne($sql);
			$tpl->assignDynamic('row',array(
				'PID'		=> $pid,
				'REGPID'	=> $regpid,
				'PBUID'		=> $rs->fields['pbuid'],
				'VKAMAR'	=> $kamar,
				'VSTART'	=> $dp->dbtstamp2stringlong($rs->fields['start_date']),
				'VEND'	=> $dp->dbtstamp2stringlong($rs->fields['exit_date']),
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}
		$tpl->assign(array(
			'NO_RM'		=> $this->get_medical_record_id($pid),
			'NAMA'		=> $this->_get_patient_name($base,$pid),
			'NO_REG'	=> $this->add_zero($regpid,6),
			'RM.'		=> $base->getLang('No.RM'),
			'Nama Pasien'=> $base->getLang('Nama Pasien'),
			'Nomor Registrasi'=> $base->getLang('No Registrasi'),
			'KELAS'		=> $base->getLang('KELAS'),
			'MASUK'		=> $base->getLang('MASUK'),
			'KELUAR'	=> $base->getLang('KELUAR'),
			'FUNGSI'	=> $base->getLang('FUNGSI'),
			
		));
		
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_act_edit_tanggal ($base) /*{{{*/
  {
    // if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

    $base->db->BeginTrans();

    $pid = $this->get_var('pid');
    $regpid = $this->get_var('regpid');
    $pbuid = $this->get_var('pbuid');

    $record['start_date']   = $this->P['start_y']."-".$this->P['start_m']."-".$this->P['start_d']." ".$this->P['start_h'].":".$this->P['start_i'];
    $record['exit_date']  = $this->P['end_y']."-".$this->P['end_m']."-".$this->P['end_d']." ".$this->P['end_h'].":".$this->P['end_i'];
    $record['modify_time']  = 'NOW()';
    $record['modify_id']  = $_SESSION['userdata']->pid;

    $sql = "SELECT * FROM patient_bed_usage WHERE pbuid = ".$pbuid;
    $rs = $base->dbQuery($sql);
    $sqlu = $base->db->GetUpdateSQL($rs, $record);
    $update_ok = $base->dbQuery($sqlu);

    /* B: Update history_trfr_pasien */
    /*
    if ($update_ok)
    {
      $sql = "SELECT * FROM history_transfer_pasien WHERE pbuid = ".$pbuid;
      $rs  = $base->dbQuery($sql);
    }
    */
    /* E:Update history_trfr_pasien */

    if (!$update_ok)
    {
      $base->db->RollbackTrans();
      die('gagal');
    }
    else
      $base->db->CommitTrans();

    die("<script language='javascript'>
        window.opener.location.reload();
        window.location.replace('?mod=bill_list_tanggal&pid=".$pid."&regpid=".$regpid."&".MYSID."');
      </script>");
  } /*}}}*/

		function sub_note_uncheck($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('uncheck_bill_note.html');
		$bprid = $this->get_var('bprid');
		
		$tpl->assign(array(
			'VBPRID'		=> $bprid,
			'TITLE'			=> $base->getLang('Uncheck Note'),
			'VNOTE'			=> '',
			'BTN_OK'		=> $base->getLang('OK'),
			'BTN_CANCEL'	=> $base->getLang('Cancel'),
			'ERRMSG'		=> '',
		));
		$this->tpl = $tpl;	
	}	/*}}}*/
	
	function sub_act_insert_uncheck($base)/*{{{*/
	{
		$create_id = $_SESSION['userdata']->pid;
		
		$bprid = $this->get_var('bprid');
		#$base->db->debug = true;
		
		$bpridnew = split('-',$bprid);
		$sql = "SELECT insert_unchek_bill( ". $bpridnew[1].",$create_id,'". $this->P['note']."') ";
		
		$copy  = $base->db->Execute($sql);
  		
		 //die();
		die("<script language='javascript'>window.close();</script>");
		 
		
	}	/*}}}*/
	
	/*function sub_setBillingDiscount($base)
	{
				$tpl = $base->_get_tpl('billSetBillingDiscount.html');
				$tpl->defineDynamicBlock('row');
				$pid = $this->get_var('pid');
				$regpid = $this->get_var('regpid');
				$act = $this->get_var('act');
				$check = $this->get_var('check');
				
				# SAVE DRAFT
				if($act) {
						$ok = true;
						$base->kcfg['soft_error'] = true;
						$base->db->beginTrans();
			
						$sqlInfo = "SELECT is_inpatient, ifirm_id, ins_pay_type FROM regpatient WHERE regpid = $regpid";
						$rsInfo = $base->dbQuery($sqlInfo);
						$is_inpatient = $rsInfo->fields['is_inpatient'];
						$ifirm_id = $rsInfo->fields['ifirm_id'];
						$ins_pay_type = $rsInfo->fields['ins_pay_type'];
						
						if($check && is_array($check)) foreach($check as $bphid) {								
								$sql = "SELECT a.bprid, a.amount, a.discount, a.real_amount, a.potongan,
																a.cost_dr, a.sales_rs, a.cost_dr_orig, a.sales_rs_orig 
												FROM bill_patient_row a
												WHERE a.regpid = $regpid AND a.bpid IS NULL
															AND a.bphid = $bphid 
												ORDER BY a.bprid";
								$rs = $base->dbQuery($sql);
								if(!$rs->EOF) while(!$rs->EOF) {								
										$rec = "";
										$bill_type = $this->P['disctype'][$bphid];
										switch($bill_type)
										{
											case 'n' :  														
														if($ifirm_id > 0)	{															
																if($ins_pay_type == 1) {
																		# pasien asuransi dengan sejumlah uang
																		$rec['real_amount'] = ($rs->fields['real_amount'] <> 0) ? $rs->fields['real_amount'] : $rs->fields['amount'];
																		$rec['amount'] = 0;
																		$rec['discount'] = 0;
																		$rec['potongan'] = ($rs->fields['real_amount'] <> 0) ? $rs->fields['real_amount'] : $rs->fields['amount'];
																		$rec['bill_type'] = 'n';
																		$rec['cost_dr'] = $rs->fields['cost_dr_orig'];
																		$rec['sales_rs'] = $rs->fields['sales_rs_orig'];
																		
																		$squ = "SELECT * FROM bill_patient_row WHERE bprid = " . $rs->fields['bprid'];
																		$ru = $base->dbQuery($squ);
																		$sqlu = $base->db->getUpdateSql($ru, $rec);
																} else {
																		# pasien asuransi dengan semua kecuali komponen layanan yang tidak dijamin.
																		$rec['real_amount'] = $rs->fields['amount'];
																		$rec['amount'] = 0;
																		$rec['discount'] = 0;
																		$rec['potongan'] = ($rs->fields['real_amount'] <> 0) ? $rs->fields['real_amount'] : $rs->fields['amount'];
																		$rec['bill_type'] = 'n';
																		$rec['cost_dr'] = $rs->fields['cost_dr_orig'];
																		$rec['sales_rs'] = $rs->fields['sales_rs_orig'];
																		
																		$squ = "SELECT * FROM bill_patient_row WHERE bprid = " . $rs->fields['bprid'];
																		$ru = $base->dbQuery($squ);
																		$sqlu = $base->db->getUpdateSql($ru, $rec);
																}																
														} else { 
																# pasien umum
																$rec['real_amount'] = ($rs->fields['real_amount'] <> 0) ? $rs->fields['real_amount'] : $rs->fields['amount'];
																$rec['amount'] = ($rs->fields['real_amount'] <> 0) ? $rs->fields['real_amount'] : $rs->fields['amount'];
																$rec['discount'] = 0;
																$rec['potongan'] = 0;
																$rec['bill_type'] = 'n';
																$rec['cost_dr'] = $rs->fields['cost_dr_orig'];
																$rec['sales_rs'] = $rs->fields['sales_rs_orig'];
																
																$squ = "SELECT * FROM bill_patient_row WHERE bprid = " . $rs->fields['bprid'];
																$ru = $base->dbQuery($squ);
																$sqlu = $base->db->getUpdateSql($ru, $rec);
														}
														
														break;
											case 'f' :  
														if($ifirm_id > 0) {
																if($ins_pay_type == 1) {
																		# pasien asuransi dengan sejumlah uang
																		$disc_dr_persen = $this->P['disc'][$bphid];
																		$cost_dr_rp = ($disc_dr_persen / 100) * $rs->fields['cost_dr_orig'];
																		$cost_dr = $rs->fields['cost_dr_orig'] - $cost_dr_rp;
																		$amount = $cost_dr + $rs->fields['sales_rs_orig'];
																		
																		$rec['real_amount'] = ($rs->fields['real_amount'] <> 0) ? $rs->fields['real_amount'] : $rs->fields['amount'];
																		$rec['amount'] = 0;
																		$rec['discount'] = $cost_dr_rp;
																		$rec['potongan'] = $amount;
																		$rec['bill_type'] = 'f';
																		$rec['cost_dr'] = $cost_dr;																
																		
																		$squ = "SELECT * FROM bill_patient_row WHERE bprid = " . $rs->fields['bprid'];
																		$ru = $base->dbQuery($squ);
																		$sqlu = $base->db->getUpdateSql($ru, $rec);
																} else {
																		# pasien asuransi dengan semua kecuali komponen layanan yang tidak dijamin.
																		$disc_dr_persen = $this->P['disc'][$bphid];
																		$cost_dr_rp = ($disc_dr_persen / 100) * $rs->fields['cost_dr_orig'];
																		$cost_dr = $rs->fields['cost_dr_orig'] - $cost_dr_rp;
																		$amount = $cost_dr + $rs->fields['sales_rs_orig'];
																		
																		$rec['real_amount'] = ($rs->fields['real_amount'] <> 0) ? $rs->fields['real_amount'] : $rs->fields['amount'];
																		$rec['amount'] = 0;
																		$rec['discount'] = $cost_dr_rp;
																		$rec['potongan'] = $amount;
																		$rec['bill_type'] = 'f';
																		$rec['cost_dr'] = $cost_dr;																
																		
																		$squ = "SELECT * FROM bill_patient_row WHERE bprid = " . $rs->fields['bprid'];
																		$ru = $base->dbQuery($squ);
																		$sqlu = $base->db->getUpdateSql($ru, $rec);
																}																
														} else { 
																# pasien umum
																$disc_dr_persen = $this->P['disc'][$bphid];
																$cost_dr_rp = ($disc_dr_persen / 100) * $rs->fields['cost_dr_orig'];
																$cost_dr = $rs->fields['cost_dr_orig'] - $cost_dr_rp;
																$amount = $cost_dr + $rs->fields['sales_rs_orig'];
																
																$rec['real_amount'] = ($rs->fields['real_amount'] <> 0) ? $rs->fields['real_amount'] : $rs->fields['amount'];
																$rec['amount'] = $amount;
																$rec['discount'] = $cost_dr_rp;
																$rec['potongan'] = 0;
																$rec['bill_type'] = 'f';
																$rec['cost_dr'] = $cost_dr;																
																
																$squ = "SELECT * FROM bill_patient_row WHERE bprid = " . $rs->fields['bprid'];
																$ru = $base->dbQuery($squ);
																$sqlu = $base->db->getUpdateSql($ru, $rec);																
														}
														
														break;
											case 's' : 	
														if($ifirm_id > 0) {
																if($ins_pay_type == 1) {
																		# pasien asuransi dengan sejumlah uang
																		$sales_rs_persen = $this->P['disc'][$bphid];
																		$sales_rs_rp = ($sales_rs_persen / 100) * $rs->fields['sales_rs_orig'];
																		$sales_rs = $rs->fields['sales_rs_orig'] - $sales_rs_rp;
																		$amount = $sales_rs + $rs->fields['sales_rs_orig'];
																		
																		$rec['real_amount'] = ($rs->fields['real_amount'] <> 0) ? $rs->fields['real_amount'] : $rs->fields['amount'];
																		$rec['amount'] = 0;
																		$rec['discount'] = $sales_rs_rp;
																		$rec['potongan'] = $amount;
																		$rec['bill_type'] = 'f';	
																		$rec['sales_rs'] = $sales_rs;																
																		
																		$squ = "SELECT * FROM bill_patient_row WHERE bprid = " . $rs->fields['bprid'];
																		$ru = $base->dbQuery($squ);
																		$sqlu = $base->db->getUpdateSql($ru, $rec);
																} else {
																		# pasien asuransi dengan semua kecuali komponen layanan yang tidak dijamin.
																		$sales_rs_persen = $this->P['disc'][$bphid];
																		$sales_rs_rp = ($sales_rs_persen / 100) * $rs->fields['sales_rs_orig'];
																		$sales_rs = $rs->fields['sales_rs_orig'] - $sales_rs_rp;
																		$amount = $sales_rs + $rs->fields['sales_rs_orig'];
																		
																		$rec['real_amount'] = ($rs->fields['real_amount'] <> 0) ? $rs->fields['real_amount'] : $rs->fields['amount'];
																		$rec['amount'] = 0;
																		$rec['discount'] = $sales_rs_rp;
																		$rec['potongan'] = $amount;
																		$rec['bill_type'] = 'f';
																		$rec['sales_rs'] = $sales_rs;																
																		
																		$squ = "SELECT * FROM bill_patient_row WHERE bprid = " . $rs->fields['bprid'];
																		$ru = $base->dbQuery($squ);
																		$sqlu = $base->db->getUpdateSql($ru, $rec);
																}
														} else { 
																# pasien umum
																$sales_rs_persen = $this->P['disc'][$bphid];
																$sales_rs_rp = ($sales_rs_persen / 100) * $rs->fields['sales_rs_orig'];
																$sales_rs = $rs->fields['sales_rs_orig'] - $sales_rs_rp;
																$amount = $sales_rs + $rs->fields['sales_rs_orig'];
																
																$rec['real_amount'] = ($rs->fields['real_amount'] <> 0) ? $rs->fields['real_amount'] : $rs->fields['amount'];
																$rec['amount'] = $amount;
																$rec['discount'] = $sales_rs_rp;
																$rec['potongan'] = 0;
																$rec['bill_type'] = 'f';
																$rec['sales_rs'] = $sales_rs;																
																
																$squ = "SELECT * FROM bill_patient_row WHERE bprid = " . $rs->fields['bprid'];
																$ru = $base->dbQuery($squ);
																$sqlu = $base->db->getUpdateSql($ru, $rec);																
														}
														
														break;
											case 'd' :	
														if($ifirm_id > 0) {
																if($ins_pay_type == 1) {
																		# pasien asuransi dengan sejumlah uang
																		$disc_persen = $this->P['disc'][$bphid];
																		if($rs->fields['real_amount'] <> 0) {																		
																				$disc_rp = ($disc_persen / 100) * $rs->fields['real_amount'];
																				$amount = $rs->fields['real_amount'] - $disc_rp;																		
																		} else {																		
																				$disc_rp = ($disc_persen / 100) * $rs->fields['amount'];
																				$amount = $rs->fields['amount'] - $disc_rp;
																		}
																		
																		$cost_dr = $rs->fields['cost_dr_orig'] - (($disc_persen / 100) * $rs->fields['cost_dr_orig']);
																		$sales_rs = $rs->fields['sales_rs_orig'] - (($disc_persen / 100) * $rs->fields['sales_rs_orig']);
																		
																		$rec['real_amount'] = ($rs->fields['real_amount'] <> 0) ? $rs->fields['real_amount'] : $rs->fields['amount'];
																		$rec['amount'] = 0;
																		$rec['discount'] = $disc_rp;
																		$rec['potongan'] = $amount;
																		$rec['bill_type'] = 'd';
																		$rec['cost_dr'] = $cost_dr;
																		$rec['sales_rs'] = $sales_rs;
																		
																		$squ = "SELECT * FROM bill_patient_row WHERE bprid = " . $rs->fields['bprid'];
																		$ru = $base->dbQuery($squ);
																		$sqlu = $base->db->getUpdateSql($ru, $rec);
																} else {
																		# pasien asuransi dengan semua kecuali komponen layanan yang tidak dijamin.
																		$disc_persen = $this->P['disc'][$bphid];
																		if($rs->fields['real_amount'] <> 0) {																		
																				$disc_rp = ($disc_persen / 100) * $rs->fields['real_amount'];
																				$amount = $rs->fields['real_amount'] - $disc_rp;																		
																		} else {																		
																				$disc_rp = ($disc_persen / 100) * $rs->fields['amount'];
																				$amount = $rs->fields['amount'] - $disc_rp;
																		}
																		
																		$cost_dr = $rs->fields['cost_dr_orig'] - (($disc_persen / 100) * $rs->fields['cost_dr_orig']);
																		$sales_rs = $rs->fields['sales_rs_orig'] - (($disc_persen / 100) * $rs->fields['sales_rs_orig']);
																		
																		$rec['real_amount'] = ($rs->fields['real_amount'] <> 0) ? $rs->fields['real_amount'] : $rs->fields['amount'];
																		$rec['amount'] = 0;
																		$rec['discount'] = $disc_rp;
																		$rec['potongan'] = $amount;
																		$rec['bill_type'] = 'd';
																		$rec['cost_dr'] = $cost_dr;
																		$rec['sales_rs'] = $sales_rs;
																		
																		$squ = "SELECT * FROM bill_patient_row WHERE bprid = " . $rs->fields['bprid'];
																		$ru = $base->dbQuery($squ);
																		$sqlu = $base->db->getUpdateSql($ru, $rec);
																}																
														} else { 
																# pasien umum
																$disc_persen = $this->P['disc'][$bphid];
																if($rs->fields['real_amount'] <> 0) {																		
																		$disc_rp = ($disc_persen / 100) * $rs->fields['real_amount'];
																		$amount = $rs->fields['real_amount'] - $disc_rp;																		
																} else {																		
																		$disc_rp = ($disc_persen / 100) * $rs->fields['amount'];
																		$amount = $rs->fields['amount'] - $disc_rp;
																}
																
																$cost_dr = $rs->fields['cost_dr_orig'] - (($disc_persen / 100) * $rs->fields['cost_dr_orig']);
																$sales_rs = $rs->fields['sales_rs_orig'] - (($disc_persen / 100) * $rs->fields['sales_rs_orig']);
																
																$rec['real_amount'] = ($rs->fields['real_amount'] <> 0) ? $rs->fields['real_amount'] : $rs->fields['amount'];
																$rec['amount'] = $amount;
																$rec['discount'] = $disc_rp;
																$rec['potongan'] = 0;
																$rec['bill_type'] = 'd';
																$rec['cost_dr'] = $cost_dr;
																$rec['sales_rs'] = $sales_rs;
																
																$squ = "SELECT * FROM bill_patient_row WHERE bprid = " . $rs->fields['bprid'];
																$ru = $base->dbQuery($squ);
																$sqlu = $base->db->getUpdateSql($ru, $rec);																
														}
														
														break;
											default	 :	
														$sqlu = "";
														break;
										}
										
										if($ok) $ok = $base->dbQuery($sqlu);
										else break;
										
										$rs->moveNext();
								}
						}
						
						if(!$ok || $base->db->debug) 
						{
								$base->db->rollBackTrans();	
								die('DEBUG');
						} else {
								$base->db->commitTrans();
						}
						$base->kcfg['soft_error'] = false;
						
						die('<script language="javascript">
											window.opener.location.reload();
											window.close();
									</script>');
				}
	
				# info pasien
				$sqh = "SELECT b.name_real, a.no_reg,
											(CASE WHEN a.is_inpatient = false THEN
															(SELECT x.name_formal FROM department x WHERE x.did = a.current_dept_nr)
											ELSE
															(SELECT COALESCE(x.room_prefix, '') || ' - ' || COALESCE(x.bed_prefix, '') FROM vhotel_allbed x WHERE x.hbid = a.current_bed_nr)
											END) as kelas
								FROM regpatient a, person b
								WHERE a.pid = b.pid AND a.regpid = $regpid";
				$rh = $base->dbQuery($sqh);				
	
				$tpl->assign(array(
						'TITLE'                   =>  $base->getLang('Set Discount Per Header Item'),
						'Data Pasien'             =>  $base->getLang('Data Pasien'),
						'No. RM'                  =>  $base->getLang('No. RM'),
						'Nama Pasien'             =>  $base->getLang('Nama Pasien'),
						'No.Registrasi'           =>  $base->getLang('No.Registrasi'),
						'Jaminan Kelas Perawatan' =>	$base->getLang('Ruangan'),
						'Header'                  =>  $base->getLang('Header'),
						'Tipe Discount'           =>  $base->getLang('Tipe Discount'),
						'Disc'                    =>  $base->getLang('Disc'),

						'NORM'                    =>  $this->get_medical_record_id($pid),
						'NAME_REAL'               =>  $rh->fields['name_real'],
						'REGPID'                  =>  $rh->fields['no_reg'],
						'SJP'                     =>  $rh->fields['kelas'],
						'VPID'										=>	$pid,
						'VREGPID'									=>	$regpid,
						'SID'											=>	MYSID,
				));
	
			$sql = "SELECT b.bphid, b.hdrname
							FROM bill_patient_row a, bill_patient_header b
							WHERE a.regpid = $regpid AND a.bpid IS NULL AND a.bphid = b.bphid
							GROUP BY b.bphid, b.hdrname
							ORDER BY b.bphid";
			$rs = $base->dbQuery($sql);
			
			if($rs->EOF)
					$tpl->assign('row', $base->getLang('Tidak ada data'));
			else while(!$rs->EOF) {
					// COMBO disc type
					$sqc = "SELECT 'Normal/No Disc)' AS disc_text,'n' AS disc_id
									UNION ALL
									SELECT 'Disc. Dr.' AS disc_text,'f' AS disc_id
									UNION ALL
									SELECT 'Sales RS' AS disc_text,'s' AS disc_id
									UNION ALL
									SELECT 'Disc. All' AS disc_text,'d' AS disc_id";
					$rc = $base->dbQuery($sqc);
					$disc_type = $rc->getMenu2('disctype['.$rs->fields['bphid'].']','',false,false,0,"id=\"disctype\" class=\"textbox\" disabled ");
			
					$tpl->assignDynamic('row', array(
							'VBPHID'				=>	$rs->fields['bphid'],
							'vheader'				=>	$rs->fields['hdrname'],
							'VDISC_TYPE'		=>	$disc_type,
							'VDISCOUNT'			=>	'',
					));

					$tpl->parseConcatDynamic('row');
					$rs->moveNext();
			}
	
				$this->tpl = $tpl;
	}*/
	
	function sub_setBillingDiscount($base)
	{
				$tpl = $base->_get_tpl('billSetBillingDiscount.html');
				$tpl->defineDynamicBlock('row');
				$pid = $this->get_var('pid');
				$regpid = $this->get_var('regpid');
				$act = $this->get_var('act');
				$check = $this->get_var('check');
				
				# SAVE DRAFT
				if($act) {
						if($_SESSION['userdata']->pid == 2) $base->db->debug = false; # DEBUG
						$ok = true;
						$base->kcfg['soft_error'] = true;
						$base->db->beginTrans();
			
						$sqlInfo = "SELECT is_inpatient, ifirm_id, ins_pay_type FROM regpatient WHERE regpid = $regpid";
						$rsInfo = $base->dbQuery($sqlInfo);
						$is_inpatient = $rsInfo->fields['is_inpatient'];
						$ifirm_id = $rsInfo->fields['ifirm_id'];
						$ins_pay_type = $rsInfo->fields['ins_pay_type'];
						
						if($check && is_array($check)) foreach($check as $bphid) {							
								if($this->P['disctype'][$bphid] <> 'n' && $this->P['disc'][$bphid] <= 0) {
										$base->db->rollBackTrans();
										$base->kcfg['soft_error'] = false;
										die('<script language="javascript">
															alert(\'Discount nya harus terisi !\');
															window.location.replace(\'?mod=set_billing_discount&regpid='.$regpid.'&pid='.$pid.'&'.MYSID.'\');
													</script>');
								}	
								
								$sql = "SELECT a.bprid, a.amount, a.discount, a.real_amount, a.potongan,
																a.cost_dr, a.sales_rs, a.cost_dr_orig, a.sales_rs_orig 
												FROM bill_patient_row a
												WHERE a.regpid = $regpid AND a.bpid IS NULL
															AND a.bphid = $bphid 
												ORDER BY a.bprid";
								$rs = $base->dbQuery($sql);
								if(!$rs->EOF) while(!$rs->EOF) {								
										$rec = "";
										$bill_type = $this->P['disctype'][$bphid];
										switch($bill_type)
										{
											case 'n' :  														
														if($ifirm_id > 0)	{															
																if($ins_pay_type == 1) {
																		# pasien asuransi dengan sejumlah uang
																		$rec['real_amount'] = ($rs->fields['real_amount'] <> 0) ? $rs->fields['real_amount'] : $rs->fields['amount'];
																		$rec['amount'] = 0;
																		$rec['discount'] = 0;
																		$rec['potongan'] = ($rs->fields['real_amount'] <> 0) ? $rs->fields['real_amount'] : $rs->fields['amount'];
																		$rec['bill_type'] = 'n';
																		$rec['cost_dr'] = $rs->fields['cost_dr_orig'];
																		$rec['sales_rs'] = $rs->fields['sales_rs_orig'];
																		
																		$squ = "SELECT * FROM bill_patient_row WHERE bprid = " . $rs->fields['bprid'];
																		$ru = $base->dbQuery($squ);
																		$sqlu = $base->db->getUpdateSql($ru, $rec);
																} else {
																		# pasien asuransi dengan semua kecuali komponen layanan yang tidak dijamin.
																		$rec['real_amount'] = ($rs->fields['real_amount'] <> 0) ? $rs->fields['real_amount'] : $rs->fields['amount'];
																		$rec['amount'] = 0;
																		$rec['discount'] = 0;
																		$rec['potongan'] = ($rs->fields['real_amount'] <> 0) ? $rs->fields['real_amount'] : $rs->fields['amount'];
																		$rec['bill_type'] = 'n';
																		$rec['cost_dr'] = $rs->fields['cost_dr_orig'];
																		$rec['sales_rs'] = $rs->fields['sales_rs_orig'];
																		
																		$squ = "SELECT * FROM bill_patient_row WHERE bprid = " . $rs->fields['bprid'];
																		$ru = $base->dbQuery($squ);
																		$sqlu = $base->db->getUpdateSql($ru, $rec);
																}																
														} else { 
																# pasien umum
																$rec['real_amount'] = ($rs->fields['real_amount'] <> 0) ? $rs->fields['real_amount'] : $rs->fields['amount'];
																$rec['amount'] = ($rs->fields['real_amount'] <> 0) ? $rs->fields['real_amount'] : $rs->fields['amount'];
																$rec['discount'] = 0;
																$rec['potongan'] = 0;
																$rec['bill_type'] = 'n';
																$rec['cost_dr'] = $rs->fields['cost_dr_orig'];
																$rec['sales_rs'] = $rs->fields['sales_rs_orig'];
																
																$squ = "SELECT * FROM bill_patient_row WHERE bprid = " . $rs->fields['bprid'];
																$ru = $base->dbQuery($squ);
																$sqlu = $base->db->getUpdateSql($ru, $rec);
														}
														
														break;
											case 'f' :  
														if($ifirm_id > 0) {
																if($ins_pay_type == 1) {
																		# pasien asuransi dengan sejumlah uang
																		$disc_dr_persen = $this->P['disc'][$bphid];
																		$cost_dr_rp = ($disc_dr_persen / 100) * $rs->fields['cost_dr_orig'];
																		$cost_dr = $rs->fields['cost_dr_orig'] - $cost_dr_rp;
																		$amount = $cost_dr + $rs->fields['sales_rs_orig'];
																		
																		$rec['real_amount'] = ($rs->fields['real_amount'] <> 0) ? $rs->fields['real_amount'] : $rs->fields['amount'];
																		$rec['amount'] = 0;
																		$rec['discount'] = $cost_dr_rp;
																		$rec['potongan'] = $amount;
																		$rec['bill_type'] = 'f';
																		$rec['cost_dr'] = $cost_dr;																
																		
																		$squ = "SELECT * FROM bill_patient_row WHERE bprid = " . $rs->fields['bprid'];
																		$ru = $base->dbQuery($squ);
																		$sqlu = $base->db->getUpdateSql($ru, $rec);
																} else {
																		# pasien asuransi dengan semua kecuali komponen layanan yang tidak dijamin.
																		$disc_dr_persen = $this->P['disc'][$bphid];
																		$cost_dr_rp = ($disc_dr_persen / 100) * $rs->fields['cost_dr_orig'];
																		$cost_dr = $rs->fields['cost_dr_orig'] - $cost_dr_rp;
																		$amount = $cost_dr + $rs->fields['sales_rs_orig'];
																		
																		$rec['real_amount'] = ($rs->fields['real_amount'] <> 0) ? $rs->fields['real_amount'] : $rs->fields['amount'];
																		$rec['amount'] = 0;
																		$rec['discount'] = $cost_dr_rp;
																		$rec['potongan'] = $amount;
																		$rec['bill_type'] = 'f';
																		$rec['cost_dr'] = $cost_dr;																
																		
																		$squ = "SELECT * FROM bill_patient_row WHERE bprid = " . $rs->fields['bprid'];
																		$ru = $base->dbQuery($squ);
																		$sqlu = $base->db->getUpdateSql($ru, $rec);
																}																
														} else { 
																# pasien umum
																$disc_dr_persen = $this->P['disc'][$bphid];
																$cost_dr_rp = ($disc_dr_persen / 100) * $rs->fields['cost_dr_orig'];
																$cost_dr = $rs->fields['cost_dr_orig'] - $cost_dr_rp;
																$amount = $cost_dr + $rs->fields['sales_rs_orig'];
																
																$rec['real_amount'] = ($rs->fields['real_amount'] <> 0) ? $rs->fields['real_amount'] : $rs->fields['amount'];
																$rec['amount'] = $amount;
																$rec['discount'] = $cost_dr_rp;
																$rec['potongan'] = 0;
																$rec['bill_type'] = 'f';
																$rec['cost_dr'] = $cost_dr;																
																
																$squ = "SELECT * FROM bill_patient_row WHERE bprid = " . $rs->fields['bprid'];
																$ru = $base->dbQuery($squ);
																$sqlu = $base->db->getUpdateSql($ru, $rec);																
														}
														
														break;
											case 's' : 	
														if($ifirm_id > 0) {
																if($ins_pay_type == 1) {
																		# pasien asuransi dengan sejumlah uang
																		$sales_rs_persen = $this->P['disc'][$bphid];
																		$sales_rs_rp = ($sales_rs_persen / 100) * $rs->fields['sales_rs_orig'];
																		$sales_rs = $rs->fields['sales_rs_orig'] - $sales_rs_rp;
																		$amount = $sales_rs + $rs->fields['sales_rs_orig'];
																		
																		$rec['real_amount'] = ($rs->fields['real_amount'] <> 0) ? $rs->fields['real_amount'] : $rs->fields['amount'];
																		$rec['amount'] = 0;
																		$rec['discount'] = $sales_rs_rp;
																		$rec['potongan'] = $amount;
																		$rec['bill_type'] = 'f';	
																		$rec['sales_rs'] = $sales_rs;																
																		
																		$squ = "SELECT * FROM bill_patient_row WHERE bprid = " . $rs->fields['bprid'];
																		$ru = $base->dbQuery($squ);
																		$sqlu = $base->db->getUpdateSql($ru, $rec);
																} else {
																		# pasien asuransi dengan semua kecuali komponen layanan yang tidak dijamin.
																		$sales_rs_persen = $this->P['disc'][$bphid];
																		$sales_rs_rp = ($sales_rs_persen / 100) * $rs->fields['sales_rs_orig'];
																		$sales_rs = $rs->fields['sales_rs_orig'] - $sales_rs_rp;
																		$amount = $sales_rs + $rs->fields['sales_rs_orig'];
																		
																		$rec['real_amount'] = ($rs->fields['real_amount'] <> 0) ? $rs->fields['real_amount'] : $rs->fields['amount'];
																		$rec['amount'] = 0;
																		$rec['discount'] = $sales_rs_rp;
																		$rec['potongan'] = $amount;
																		$rec['bill_type'] = 'f';
																		$rec['sales_rs'] = $sales_rs;																
																		
																		$squ = "SELECT * FROM bill_patient_row WHERE bprid = " . $rs->fields['bprid'];
																		$ru = $base->dbQuery($squ);
																		$sqlu = $base->db->getUpdateSql($ru, $rec);
																}
														} else { 
																# pasien umum
																$sales_rs_persen = $this->P['disc'][$bphid];
																$sales_rs_rp = ($sales_rs_persen / 100) * $rs->fields['sales_rs_orig'];
																$sales_rs = $rs->fields['sales_rs_orig'] - $sales_rs_rp;
																$amount = $sales_rs + $rs->fields['sales_rs_orig'];
																
																$rec['real_amount'] = ($rs->fields['real_amount'] <> 0) ? $rs->fields['real_amount'] : $rs->fields['amount'];
																$rec['amount'] = $amount;
																$rec['discount'] = $sales_rs_rp;
																$rec['potongan'] = 0;
																$rec['bill_type'] = 'f';
																$rec['sales_rs'] = $sales_rs;																
																
																$squ = "SELECT * FROM bill_patient_row WHERE bprid = " . $rs->fields['bprid'];
																$ru = $base->dbQuery($squ);
																$sqlu = $base->db->getUpdateSql($ru, $rec);																
														}
														
														break;
											case 'd' :	
														if($ifirm_id > 0) {
																if($ins_pay_type == 1) {
																		# pasien asuransi dengan sejumlah uang
																		$disc_persen = $this->P['disc'][$bphid];
																		if($rs->fields['real_amount'] <> 0) {																		
																				$disc_rp = ($disc_persen / 100) * $rs->fields['real_amount'];
																				$amount = $rs->fields['real_amount'] - $disc_rp;																		
																		} else {																		
																				$disc_rp = ($disc_persen / 100) * $rs->fields['amount'];
																				$amount = $rs->fields['amount'] - $disc_rp;
																		}
																		
																		$cost_dr = $rs->fields['cost_dr_orig'] - (($disc_persen / 100) * $rs->fields['cost_dr_orig']);
																		$sales_rs = $rs->fields['sales_rs_orig'] - (($disc_persen / 100) * $rs->fields['sales_rs_orig']);
																		
																		$rec['real_amount'] = ($rs->fields['real_amount'] <> 0) ? $rs->fields['real_amount'] : $rs->fields['amount'];
																		$rec['amount'] = 0;
																		$rec['discount'] = $disc_rp;
																		$rec['potongan'] = $amount;
																		$rec['bill_type'] = 'd';
																		$rec['cost_dr'] = $cost_dr;
																		$rec['sales_rs'] = $sales_rs;
																		
																		$squ = "SELECT * FROM bill_patient_row WHERE bprid = " . $rs->fields['bprid'];
																		$ru = $base->dbQuery($squ);
																		$sqlu = $base->db->getUpdateSql($ru, $rec);
																} else {
																		# pasien asuransi dengan semua kecuali komponen layanan yang tidak dijamin.
																		$disc_persen = $this->P['disc'][$bphid];
																		if($rs->fields['real_amount'] <> 0) {																		
																				$disc_rp = ($disc_persen / 100) * $rs->fields['real_amount'];
																				$amount = $rs->fields['real_amount'] - $disc_rp;																		
																		} else {																		
																				$disc_rp = ($disc_persen / 100) * $rs->fields['amount'];
																				$amount = $rs->fields['amount'] - $disc_rp;
																		}
																		
																		$cost_dr = $rs->fields['cost_dr_orig'] - (($disc_persen / 100) * $rs->fields['cost_dr_orig']);
																		$sales_rs = $rs->fields['sales_rs_orig'] - (($disc_persen / 100) * $rs->fields['sales_rs_orig']);
																		
																		$rec['real_amount'] = ($rs->fields['real_amount'] <> 0) ? $rs->fields['real_amount'] : $rs->fields['amount'];
																		$rec['amount'] = 0;
																		$rec['discount'] = $disc_rp;
																		$rec['potongan'] = $amount;
																		$rec['bill_type'] = 'd';
																		$rec['cost_dr'] = $cost_dr;
																		$rec['sales_rs'] = $sales_rs;
																		
																		$squ = "SELECT * FROM bill_patient_row WHERE bprid = " . $rs->fields['bprid'];
																		$ru = $base->dbQuery($squ);
																		$sqlu = $base->db->getUpdateSql($ru, $rec);
																}																
														} else { 
																# pasien umum
																$disc_persen = $this->P['disc'][$bphid];
																if($rs->fields['real_amount'] <> 0) {																		
																		$disc_rp = ($disc_persen / 100) * $rs->fields['real_amount'];
																		$amount = $rs->fields['real_amount'] - $disc_rp;																		
																} else {																		
																		$disc_rp = ($disc_persen / 100) * $rs->fields['amount'];
																		$amount = $rs->fields['amount'] - $disc_rp;
																}
																
																$cost_dr = $rs->fields['cost_dr_orig'] - (($disc_persen / 100) * $rs->fields['cost_dr_orig']);
																$sales_rs = $rs->fields['sales_rs_orig'] - (($disc_persen / 100) * $rs->fields['sales_rs_orig']);
																
																$rec['real_amount'] = ($rs->fields['real_amount'] <> 0) ? $rs->fields['real_amount'] : $rs->fields['amount'];
																$rec['amount'] = $amount;
																$rec['discount'] = $disc_rp;
																$rec['potongan'] = 0;
																$rec['bill_type'] = 'd';
																$rec['cost_dr'] = $cost_dr;
																$rec['sales_rs'] = $sales_rs;
																
																$squ = "SELECT * FROM bill_patient_row WHERE bprid = " . $rs->fields['bprid'];
																$ru = $base->dbQuery($squ);
																$sqlu = $base->db->getUpdateSql($ru, $rec);																
														}
														
														break;
											default	 :	
														$sqlu = "";
														break;
										}
										
										if($ok) $ok = $base->dbQuery($sqlu);
										else break;
										
										$rs->moveNext();
								}
						}
						
						if(!$ok || $base->db->debug) 
						{
								$base->db->rollBackTrans();	
								die('DEBUG');
						} else {
								$base->db->commitTrans();
						}
						$base->kcfg['soft_error'] = false;
						
						die('<script language="javascript">
											window.opener.location.reload();
											window.close();
									</script>');
				}
	
				# info pasien
				$sqh = "SELECT b.name_real, a.no_reg,
											(CASE WHEN a.is_inpatient = false THEN
															(SELECT x.name_formal FROM department x WHERE x.did = a.current_dept_nr)
											ELSE
															(SELECT COALESCE(x.room_prefix, '') || ' - ' || COALESCE(x.bed_prefix, '') FROM vhotel_allbed x WHERE x.hbid = a.current_bed_nr)
											END) as kelas
								FROM regpatient a, person b
								WHERE a.pid = b.pid AND a.regpid = $regpid";
				$rh = $base->dbQuery($sqh);				
	
				$tpl->assign(array(
						'TITLE'                   =>  $base->getLang('Set Discount Per Header Item'),
						'Data Pasien'             =>  $base->getLang('Data Pasien'),
						'No. RM'                  =>  $base->getLang('No. RM'),
						'Nama Pasien'             =>  $base->getLang('Nama Pasien'),
						'No.Registrasi'           =>  $base->getLang('No.Registrasi'),
						'Jaminan Kelas Perawatan' =>	$base->getLang('Ruangan'),
						'Header'                  =>  $base->getLang('Header'),
						'Tipe Discount'           =>  $base->getLang('Tipe Discount'),
						'Disc'                    =>  $base->getLang('Disc'),

						'NORM'                    =>  $this->get_medical_record_id($pid),
						'NAME_REAL'               =>  $rh->fields['name_real'],
						'REGPID'                  =>  $rh->fields['no_reg'],
						'SJP'                     =>  $rh->fields['kelas'],
						'VPID'										=>	$pid,
						'VREGPID'									=>	$regpid,
						'SID'											=>	MYSID,
				));
	
			$sql = "SELECT b.bphid, b.hdrname
							FROM bill_patient_row a, bill_patient_header b
							WHERE a.regpid = $regpid AND a.bpid IS NULL AND a.bphid = b.bphid
							GROUP BY b.bphid, b.hdrname
							ORDER BY b.bphid";
			$rs = $base->dbQuery($sql);
			
			$no = 1;
			if($rs->EOF)
					$tpl->assign('row', $base->getLang('Tidak ada data'));
			else while(!$rs->EOF) {
					// COMBO disc type
					$sqc = "SELECT 'Normal/No Disc)' AS disc_text,'n' AS disc_id
									UNION ALL
									SELECT 'Disc. Dr.' AS disc_text,'f' AS disc_id
									UNION ALL
									SELECT 'Sales RS' AS disc_text,'s' AS disc_id
									UNION ALL
									SELECT 'Disc. All' AS disc_text,'d' AS disc_id";
					$rc = $base->dbQuery($sqc);
					$disc_type = $rc->getMenu2('disctype['.$rs->fields['bphid'].']','',false,false,0,"id=\"disctype\" class=\"textbox\" disabled ");
			
					$tpl->assignDynamic('row', array(
							'vno'						=>	$no++,
							'VBPHID'				=>	$rs->fields['bphid'],
							'vheader'				=>	$rs->fields['hdrname'],
							'VDISC_TYPE'		=>	$disc_type,
							'VDISCOUNT'			=>	'',
					));

					$tpl->parseConcatDynamic('row');
					$rs->moveNext();
			}
			
				$tpl->assign('eachno', --$no);
	
				$this->tpl = $tpl;
	}
	
	function sub_set_all_disc($base)/*{{{*/
	{	
		$tpl = $base->_get_tpl('set_all_disc.html');
		$tpl->defineDynamicBlock('row');
		$tpl->defineDynamicBlock('rew');
		$regpid = $this->get_var('regpid');
		
        $rs_info = $base->dbquery('SELECT bill_status,ins_pay_type,ifirm_id FROM regpatient WHERE regpid = '. $regpid);
		$bill_status = $rs_info->fields['bill_status'];			
		$ins_pay_type = $rs_info->fields['ins_pay_type'];	
		$is_dijamin = ($rs_info->fields['ifirm_id'] > 0) ? 'yes' : 'no';
		
		$tpl->assign(array(
			'TITLE'				=> $base->getLang('Set Diskon'),
			'Description'		=> $base->getLang('Deskripsi'),
			'Disctype'			=> $base->getLang('Tipe Diskon'),
			'Disc%'				=> $base->getLang('Diskon %'),
			'DiscPasien%'		=> $base->getLang('Diskon').'<br>'.$base->getLang('Pasien').'%',
			'Jamin%'			=> $base->getLang('Jamin %'),
			'ins_pay_type'		=> $ins_pay_type,
			'is_dijamin'		=> "'".$is_dijamin."'",
		));
		
		$sql = "SELECT DISTINCT CASE WHEN a.bphid <> 24 THEN 
							  1=1
						 END,b.bphid,
					   b.hdrname
				FROM bill_patient_row a,
					 bill_patient_header b
				WHERE a.bphid = b.bphid AND
					  a.regpid = ".$regpid." AND
					  a.bphid <> 24
				ORDER BY bphid";
		$rs = $base->dbquery($sql);
		
		$no = 1;
		
		if($rs->EOF)
			$tpl->assign('row','');

		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row',array(
				'VNO' => $no++,
				'BPHID' => $rs->fields['bphid'],
				'VDESK' => $rs->fields['hdrname'],
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}		
		
		$tpl->assign(array(
			'MAX'				=> $no,
		));
		
		$sql = "SELECT bphid,bprid
				FROM bill_patient_row 
				WHERE regpid = ".$regpid." AND bphid <>24
				ORDER BY bphid,bprid,description";
		$rs = $base->dbquery($sql);
		
		if($rs->EOF)
			$tpl->assign('rew','');
		
		$last = -99;
		$vno = 0;
		$vrow = 1;
		
		while(!$rs->EOF)
		{
			$define = '';
			if($last != $rs->fields['bphid'])
			{
				$vno = 0;
				$define = 'mybprid['.$rs->fields['bphid'].'] = Array();';
			}
				
			$tpl->assignDynamic('rew',array(
				'VNO'		=> $vno ++,
				'VROW'		=> $vrow++,
				'DEFINE'	=> $define,
				'MYBPHID' 	=> $rs->fields['bphid'],
				'MYBPRID' 	=> $rs->fields['bprid'],
			));
			$tpl->parseConcatDynamic('rew');
			
			$last = $rs->fields['bphid'];
			
			$rs->movenext();
		}		
		
		$this->tpl = $tpl;	
	}	/*}}}*/
	
}
?>
