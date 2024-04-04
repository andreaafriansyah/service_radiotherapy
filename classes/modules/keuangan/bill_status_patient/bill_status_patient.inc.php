<?php
/* vim: set expandtab tabstop=4 shiftwidth=4 softtabstop=4 foldmethod=marker */

/**
 * File contains bill_status_patient class.
 *
 * Last edited: Firman Wandayandi <firman@php.net>, 2005/02/14 09:41:47
 *
 * @author Firman Wandayandi <firman@php.net>
 * @copyright 2005 PT. Terakorp Indonesia
 * @since $Version: 1.1 $
 * @version CVS: $Id: bill_status_patient.php, v 1.2 2005/02/23 10:10:17 firman Exp $
 */

/**
 * Class for manage bill status patient.
 *
 * @author Firman Wandayandi <firman@php.net>
 * @copyright 2005 PT. Terakorp Indonesia
 * @since $Version: 1.1 $
 */
class bill_status_patient extends keuangan
{
    // {{{ Contructor

    /**
     * PHP4 compatible constructor.
     *
     * @param object $base An instance of base object.
     * @param string $submenu Submenu.
     *
     * @access public
     * @see __construct()
     */
    function bill_status_patient(&$base, $submenu = '')
    {
        $this->__construct($base, $submenu);
    }

    /**
     * PHP5 compatible constructor.
     *
     * @param object $base An instance of base object.
     * @param string $submenu Submenu.
     *
     * @access public
     */
    function __construct(&$base, $submenu = '')
    {
        if (!defined('BASE_LOADED')) {
            die('keuangan.bill_status_patient: base class not loaded');
        }

        //run parent's constructor
        parent::modules();

        if (method_exists($this, 'sub_' . $submenu))
        {
            $func = 'sub_' . $submenu;
            $this->$func($base);
        } else {
            htmldie('keuangan.bill_status_patient: no submenu ' . $submenu . ' function');
        }
    }

    // }}}
    // {{{ sub_bill_status_patient_list()

    /**
     * Menampilkan daftar pasien yang bill_status-nya 1, tabel referensi
     * regpatient.
     *
     * @param object $base An instance of Base object.
     *
     * @access public
     */
    function sub_bill_status_patient_list(&$base)
    {
        $searchSQL = '';
        if (isset($this->P['doSearch']))
        {
            $pid = preg_replace('/\D/', '', $this->P['pid']);
            $regpid = preg_replace('/\D/', '', $this->P['regpid']);
			$regpid = $this->get_reg_id($base,$regpid);
            $nama = $this->P['nama'];
            $status = $this->get_var('status','all');

			//echo $status;

            $searchSQL = array();
            if (!empty($pid))
            {
                $searchSQL[] = 'a.pid = ' . $pid;
            }

            if (!empty($regpid))
            {
                $searchSQL[] = 'a.regpid = '. $regpid;
            }

            if (!empty($nama))
            {
                $searchSQL[] = 'LOWER(b.name_real) LIKE LOWER(\'%' . $nama . '%\') OR ' .
                               'LOWER(b.name_marga) LIKE LOWER(\'%' . $nama . '%\')';
            }

            $searchSQL = implode(' AND ', $searchSQL);
        }

        $this->tpl =& $base->_get_tpl('bill_status_patient_list.html');
        $this->tpl->defineDynamicBlock(array('row', 'empty'));
		
		if($status=='confirmed')
			$sqlfilter = " AND a.bill_status=2 ";

        $sql = "SELECT 
                a.pid, a.regpid, a.reg_date, a.bill_status, b.name_real, b.name_marga, b.addr_str, b.sex 
				,a.bill_status
				,CASE WHEN a.validator_id IS NOT null THEN (SELECT name_real FROM person WHERE pid=a.validator_id) ELSE NULL END as validator 
				,a.ifirm_id
               FROM regpatient a LEFT JOIN person b ON b.pid = a.pid 
               WHERE  is_discharged='f'
						$sqlfilter
						AND is_inpatient='t'" .
               (!empty($searchSQL) ? ' AND (' . $searchSQL . ')' : '');
		
		$sql = $sql." ORDER BY a.reg_date";
		
        $res =& $base->dbQuery($sql);

        $navbar = new TeraNavbar($base);
        $res = $navbar->Execute($sql, $base->kcfg['maxnum'], $base->kcfg['maxnum']);
        $links = $navbar->getlinks("all", "on");
        if (is_array($links))
        {
            $this->tpl->assign('PREVNEXT', implode('&nbsp;&nbsp;', $links));
        }
        else
        {
            $this->tpl->assign('PREVNEXT', '');
        }

        if ($res->EOF)
        {
            $this->tpl->assign('row', '');
        }
        else
        {
            $this->tpl->assign('empty', '');
        }

        $dp = new DateParse;
        while($row = $res->fetchRow())
        {
			$fungsi = '';
			if($row['bill_status']==1)
			{
				$fungsi = sprintf('<a href="?mod=kasir_lihat_bill&pid=%d&regpid=%d&referrer=keuangan&is_new=y&%s" title="'.$base->getLang('Lihat Tagihan').'">'.
								  '<img src="images/data_medis.gif" align="absmiddle" border="0" alt="rp" title="'.$base->getLang('Lihat Tagihan').'">'.
								  '</a>' , $row['pid'], $row['regpid'], MYSID);
			}
			$bill_tmp = '<a title="'.$base->getLang('Tagihan Sementara').'" href="?mod=kasir_lihat_tagihan&regpid='.$row['regpid'].'&pid='.$row['pid'].'&" 
							onCLick="popFullScreen(this.href);return false;">
							<img src="images/icon/rp.gif" align="absmiddle" border="0">
						 </a>';

	
            $this->tpl->assignDynamic('row', array(
                'VNORM'     => $this->get_medical_record_id($row['pid']),
                'VNOREG'    => $this->get_admit_id($row['regpid']),
                'VTGLREG'   => $dp->dbtstamp2string($row['reg_date']),
                'VNAMA'     => $row['name_real'],
                'VNAMA2'    => $row['name_marga'],
                'VSEX'      => $this->get_sex_image($row['sex']),
                'SEX'       => $base->getLang(ucfirst($this->get_sex($row['sex']))),
				'VVALIDATOR'=> $row['validator'],
                'ALAMAT'    => $row['addr_str'],
                'VFUNGSI'   => $fungsi.$bill_tmp,
                'HREF'      => sprintf('?mod=patient_select&pid=%d&cmd=view_detail%s',
                                       $row['pid'], MYSID),
				'VFIRM'		=> $this->get_firm_name($base, $row['ifirm_id']),
            ));

            $this->tpl->parseConcatDynamic('row');
        }

        $this->tpl->assign(array(
            'SID'   => MYSID,
            'TITLE' =>strtoupper($base->getLang('Tagihan Pasien')),
			'Cari_Pasien'=>strtoupper($base->getlang('Cari Pasien')),
			'Nomor_Rekam_Medis'=>$base->getlang('No.Rekam Medis'),
			'Nomor_Registrasi'=>$base->getlang('No Registrasi'),
			'Nama_Pasien'=>$base->getlang('Nama Pasien'),
			'DIRAWAT'=>$base->getlang('Masih Dirawat'),
			'SIAPPULANG'=>$base->getlang('Siap Pulang'),
			'Cari'=>$base->getlang('Cari'),
			'Tgl.REG'=>$base->getlang('Tanggal registrasi'),
			'Nama'=>$base->getlang('Nama'),
			'Alamat'=>$base->getlang('Alamat'),
			'Penjamin'=>$base->getlang('Penjamin'),
			'Fungsi'=>$base->getlang('Fungsi'),
			'No.RM'=>$base->getlang('No.rm'),
			'No.REG'=>$base->getlang('Nomor Registrasi'),
			'Tidak_ada_data'	=> $base->getLang('Tidak ada data'),
			'status'=>$base->getlang('Status'),
			'CHKALL' => ($status=='all') ? 'checked' : '',
			'CHKCONF' => ($status=='confirmed') ? 'checked' : '',
        ));
    }

    // }}}
    // {{{ sub_bill_status_confirm()

    /**
     * Kon
	 asi tagihan pasien rawat inap.
     *
     * @param object $base An instance of Base object.
     *
     * @access public
     */
    function sub_bill_status_confirm(&$base)
    {
        // Debugging
		#$base->db->debug = true;
		#die('test');
		#echo '<pre>';
        #print_r($_POST);
		#echo '</pre>';
        #$base->kcfg['soft_error'] = true;
		#$base->db->beginTrans();
        $base->db->debug = false;
		
		$bill_status    = $this->get_var('bill_status', 1);
        $regpid         = $this->P['regpid'];
        $pid            = $this->P['pid'];
        $ls_bprid       = $this->P['bprid'];
        $ls_unit        = $this->P['unit'];
        $ls_harga       = $this->P['harga'];
        $ls_potongan    = $this->P['potongan'];
        $ls_amount      = $this->P['amount'];
        $ls_billtype    = $this->P['bill_type'];
        $ls_bphid       = $this->P['bphid'];
        $ls_newdesc     = $this->P['new_desc'];
        $ls_newid       = $this->P['new_id'];
        $ls_did         = $this->P['did'];
        $ls_doctor_id   = $this->P['doctor_id'];
        $ls_check_bill  = $this->P['bill_id'];
        $time           = $base->db->dbtimestamp(time());
        $ifirm_id       = $this->get_var('ifirm_id', null);
		
		// patient Info
			$sqlfo = "SELECT * FROM regpatient WHERE regpid=".$regpid;
			$rs_info = $base->dbQuery($sqlfo);
		// --------------------
        
        // Cek apakah ada notes.
        if ($this->_is_note_exists($base, $regpid)) {
            print($base->getLang(
                '<script language="javascript">' .
                    'alert(\'Ada note untuk bill, silahkan dilihat dulu.\');' .
                    '//window.location.replace(\'p?mod=kasir_lihat_bill&pid='.$pid.'&regpid='.$regpid.'&referrer=keuangan&is_new=y&'. MYSID .');'.
                '</script>'
            ));
           
            //return $this->sub_lihat_bill($base);
        }

        $old_bill_status = $rs_info->fields['bill_status'];
        if ($old_bill_status == 2)
        {
            die(sprintf('<script language="javascript" type="text/javascript">'.
                        'window.location.replace(\'?mod=keuangan_patient&cmd=show_confirmed&regpid=%s&%s\');'.
                        '</script>', $regpid, MYSID));
        }

        defined('ADODB_FORCE_NULLS') or define('ADODB_FORCE_NULLS',1);

        //persiapan, cukup sekali aja bila hanya untuk query getinsertsql()
        $resin = $base->dbQuery('SELECT * FROM bill_patient_row LIMIT 1');
		#echo '<pre>';
        #print_r($ls_billtype);
		#echo '</pre>';
        $base->db->beginTrans();
        $sqls = array();
		#echo '<pre>';
		#print_r($ls_bprid);
		#echo '</pre>';						
		#die();
        foreach ($ls_bprid as $i => $bprid)
        {			
            if (!isset($ls_check_bill[$i]))
            {
                if (!empty($bprid))
                {
                    $sql = 'DELETE FROM bill_patient_row WHERE bprid = ' . abs($bprid);
                    //$res = $base->db->execute($sql);
					$sqls[] = $sql;
                }
                continue;
            }

            $discount = $potongan = 0;
            if (!empty($ifirm_id) || $ifirm_id === null)
            {
                $discount = $ls_potongan[$i];
                $ls_billtype[$i] = 'n';
            }
            else
            {
                if ($ls_billtype[$i] != 'n')
                {
                    $potongan = $ls_potongan[$i];
                } else {
                    $discount = $ls_potongan[$i];
                }
            }

            #print_r($ls_billtype);
			
			if($rs_info->fields['is_inpatient'] == 't' && $rs_info->fields['ifirm_id'] != '' && $bill_status!=2)
			{
				$records = array(
					'regpid'        => $regpid,
					'amount'        => $ls_harga[$i],
					'numcount'      => $ls_unit[$i],
					//'discount'      => $discount,
					//'potongan'      => $potongan,
					//'real_amount'   => $ls_amount[$i] + $ls_potongan[$i],
					'bill_type'     => $ls_billtype[$i],
					'modify_id'     => $_SESSION['userdata']->pid,
					//'modify_time'   => $time,
					//'ifirm_id'      => $ifirm_id
				);
			}
			else
			{
				$records = array(
					'regpid'        => $regpid,
					'amount'        => $ls_amount[$i],
					'numcount'      => $ls_unit[$i],
					'discount'      => $discount,
					'potongan'      => $potongan,
					'real_amount'   => $ls_amount[$i] + $ls_potongan[$i],
					'bill_type'     => $ls_billtype[$i],
					'modify_id'     => $_SESSION['userdata']->pid,
					//'modify_time'   => $time,
					'ifirm_id'      => $ifirm_id
				);
			}

            #print_r($ls_did);
            if ($bprid == 0)
            {
                $bill_id = (empty($ls_newid[$i]) || $ls_bphid == 8) ? -1 : abs($ls_newid[$i]);
                $doctor_id = !empty($ls_doctor_id[$i]) ? $ls_doctor_id[$i] : null;

                // Mencoba menemukan gmtid.
                $gmtid = '';
                $sql = 'SELECT txtgmtid FROM bill_patient_header '.
                       'WHERE bphid = ' . $ls_bphid[$i];
                $sql = $base->dbGetOne($sql);

                if (!empty($sql))
                {
                    if (!empty($ls_did[$i]) && $ls_did[$i] > 0)
                    {
                        $sql = sprintf($sql, $ls_did[$i]);
                    }
                    else
                    {
                        $sql = sprintf($sql, $bill_id);
                    }
                    $gmtid= (int) $base->dbGetOne($sql);
                }

                $gmtid = !empty($gmtid) ? $gmtid : null;

                $records['bphid'] = $ls_bphid[$i];
                $records['bill_id'] = $bill_id;
                $records['description'] = $ls_newdesc[$i];
                $records['create_id'] = $records['modify_id'];
                //$records['create_time'] = $records['modify_time'];
                $records['gmtid'] = $gmtid;
                $records['doctor_id'] = $doctor_id;
				$records['bphid_type'] = '-1';

                //ga usah di dalam loop, kelamaan ... sekali aja di atas
                //$res = $base->dbQuery('SELECT * FROM bill_patient_row LIMIT 1');
                $sql = $base->db->getInsertSQL($resin, $records);
            }
            elseif($bprid!=0 && $bill_status==1)
            {
                $res = $base->dbQuery('SELECT amount,discount FROM bill_patient_row WHERE bprid = ' . $bprid . ' LIMIT 1');
				$records['amount'] = $ls_amount[$i];
				#echo $ls_potongan[$i];
				$records['discount'] = $ls_potongan[$i];
				$sql = $base->db->getUpdateSQL($res, $records);
				/*
				if($ifirm_id != '')
				{
					
				  	$records['amount'] = $ls_amount[$i] + $ls_potongan[$i];
					$records['discount'] = $ls_potongan[$i];
                  	$sql = $base->db->getUpdateSQL($res, $records);
				}
				else
				{
					if ($res->fields['amount'] != $record['amount'])
					{
                    	$sql = $base->db->getUpdateSQL($res, $records);
					}
					else
					{
					  $sql = '';
					}
				}
				*/
            }			
            elseif($bprid!=0 && $bill_status==2)
            {
              /** kelamaan ...
              */
                $res = $base->dbQuery('SELECT bprid,amount,numcount,discount,real_amount,potongan FROM bill_patient_row WHERE bprid = ' . $bprid . ' LIMIT 1');
                //$res = $base->dbQuery('SELECT * FROM bill_patient_row WHERE bprid = ' . $bprid . ' LIMIT 1');
                if ($res->fields['amount'] != $records['amount'] ||
                    $res->fields['numcount'] != $records['numcount'] ||
                    $res->fields['discount'] != $records['discount'] ||
                    $res->fields['real_amount'] != $records['real_amount'] ||
                    $res->fields['potongan'] != $records['potongan'])
                {
                  $sql = $base->db->getUpdateSQL($res, $records);
                }
                else
                {
                  $sql = '';
                }
                  //$sql = "UPDATE bill_patient_row SET amount = {$records['amount']}, numcount = {$records['numcount']}, discount = {$records['discount']}, real_amount = {$records['real_amount']}, potongan = {$records['potongan']} WHERE bprid = $bprid";
            }
            //echo "($sql)<br>\r\n";
            if ($sql != '') $sqls[] = $sql;
            //$res = $base->db->execute($sql);
            //if ($res === false) break;
			
        }

#$base->db->rollbackTrans();	
#echo '<pre>';
#print_r($sqls);
#echo '</pre>';
#die;

		#$base->db->debug = true;
        foreach ($sqls as $kkk=>$sqlact)
        {
          $res = $base->db->execute($sqlact);		  
          if ($res === false) break;
        }

        // Debugging
        #$base->db->rollbackTrans();
        #die;

        if ($res === false) {
            $base->db->rollbackTrans();
        } else {

            $base->db->commitTrans();
			$res = $base->db->execute(	'UPDATE regpatient '.
            		                   	'SET 	bill_status = ' . $bill_status . ' ' .
                               			'WHERE 	regpid = ' . $regpid . ' AND ' .
                                     			'bill_status != ' . $bill_status);
        }
		#$base->db->rollbackTrans();
		#die();
        if ($bill_status == 2)
        {
            $url = sprintf('mod=keuangan_patient&cmd=show_confirmed&regpid=%s',
                           $regpid);
        }
        else
        {
            $_SESSION['keuangan_data']['bill_status_saved'] = true;
            $url = sprintf('mod=kasir_lihat_bill&pid=%d&regpid=%d&referrer=keuangan',
                           $pid, $regpid);
        }
        #die('ok here ...');

        die(sprintf('<script language="javascript" type="text/javascript">'.
                    'window.location.replace(\'?%s&%s\');'.
                    '</script>', $url, MYSID));
    }

    // }}}
    // {{{ sub_do_confirm()

    /**
     * Menampilkan konfirmasi window, ketika menyimpan tagihan,
     * selesai/belum?
     *
     * @param object $base An instance of Base object.
     *
     * @access public
     */
    function sub_do_confirm(&$base)
    {
        $this->tpl =& $base->_get_tpl('keuangan_pasien_bill_status_confirm.html');
    }

    // }}}
    // {{{ sub_show_confirmed()

    function sub_show_confirmed(&$base)
    {
        $regpid = $this->get_var('regpid', false);
        if (empty($regpid)) {
            die('Halaman ini tidak dapat ditampilkan');
        }
		//NAME REAL
        $sql = 'SELECT myconcats(a.name_real,a.name_marga) AS name FROM person a ' .
               'LEFT JOIN regpatient b ON b.pid = a.pid ' .
               'WHERE regpid = ' . $regpid . ' AND bill_status = 2';
        $name = $base->dbGetOne($sql);
		
		// PID
		$sql = "SELECT pid FROM regpatient WHERE regpid=".$regpid;
		$pid = $base->dbGetOne($sql);
		
        if ($name !== null)
        {
            $this->tpl =& $base->_get_tpl('keuangan_pasien_bill_status_confirmed.html');
            $this->tpl->assign(array(
                'NAME'  => ucwords(trim($name)),
				'PID'	=> $pid,
				'REGPID'=> $regpid,
                'SID'   => MYSID
            ));
        }
    }

    // }}}
    // {{{ _is_note_exists()

    /**
     * check apakah ada note utk kasir.
     *
     * @param object $base Objek Base.
     * @param int $regpid regpid.
     *
     * @return bool
     * @access private
     */
    function _is_note_exists($base,$regpid)
    {
        $sql = "SELECT COUNT(npid) FROM note_patient WHERE regpid=$regpid AND is_closed='f'";
        $cek = $base->dbGetOne($sql);
        if ($cek > 0) return true;
        return false;
    }

    // }}}
	/*	dadan
	 * 	unfinished function	
	 *	UNDERCONSTRUCTION
	 *	todo : to see unpaid created bill
	 *
	 */
	function sub_unpaid_bill_patient_list($base)
	{
		$tpl = $base->_get_tpl('unpaid_bill_patient_list.html');
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		
		$sql = "SELECT a.bpid,b.regpid,b.reg_date,b.pid,c.sex,
				FROM   bill_patient_row a, regpatient b, person c
				WHERE  a.bpid IS NOT NULL AND a.is_paid='f' AND a.regpid=b.regpid AND b.pid=c.pid
				GROUP BY a.bpid,b.regpid,b.reg_date,b.pid,c.sex
				LIMIT 100";
		$rs  = $base->dbQuery($sql);
		if($rs->EOF)
		{
			$tpl->assign('row' , '<tr align="center" bgcolor="#CCCCCC"><td colspan="10"></td></tr>');
		}
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row',array(
                'VNORM'     => $this->get_medical_record_id($rs->fields['pid']),
                'VNOREG'    => $rs->fields['regpid'],
                'VTGLREG'   => $dp->dbtstamp2string($rs->fields['reg_date']),
                'VNAMA'     => $this->_get_patient_name($base, $rs->fields['pid']),
                'VNAMA2'    => $rs->fields['name_marga'],
                'VSEX'      => $this->get_sex_image($rs->fields['sex']),
                'SEX'       => $base->getLang(ucfirst($this->get_sex($rs->fieldsw['sex']))),
				'VVALIDATOR'=> $rs->fields['validator'],
                'ALAMAT'    => $rs->fields['addr_str'],
                'VFUNGSI'   => $fungsi,
                'HREF'      => sprintf('?mod=patient_select&pid=%d&cmd=view_detail%s',
                                       $rs->fields['pid'], MYSID)
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}
		$this->tpl = $tpl;
	}
}

/*
 * Local variables:
 * mode: php
 * tab-width: 4
 * c-basic-offset: 4
 * c-hanging-comment-ender-p: nil
 * End:
 */
?>
