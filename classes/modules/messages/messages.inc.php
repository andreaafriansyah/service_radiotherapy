<?php
/* vim: set expandtab tabstop=4 shiftwidth=4 softtabstop=4 foldmethod=marker */
// +----------------------------------------------------------------------+
// | PHP version 4                                                        |
// +----------------------------------------------------------------------+
// | Copyright (c) 2004 Terakorp Indonesia                                |
// | All rights reserved.                                                 |
// +----------------------------------------------------------------------+
// | Authors: Firman Wandayandi <firman@php.net>                          |
// +----------------------------------------------------------------------+
//
// $Id: messages.php, v 1.1 2004/12/17 14:31:57 firman Exp $

/**
 * Load DateParse class.
 */
Base::loadClass('dateparse');

/**
 * Load TeraNavbar class.
 */
Base::loadClass('navbar.teranavbar');

loadClass('Modules.extra_app');


// {{{ Class: messages

/**
 * Class for messages management.
 *
 * @author Firman Wandayandi <firman@php.net>
 * @package Modules
 * @subpackage Messages
 * @todo memory exchaust error handling.
 */
class messages extends Modules
{
    // {{{ Properties

    /**
     * An instance of teratemplate object.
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
    var $modname = "Pesan";

    /**
     * Error message.
     *
     * @param string
     * @access protected
     */
    var $errormsg = "";

    /**
     * Marathon employes message mark.
     *
     * @var string
     * @access private
     */
    var $_marathonMsgEmpMark = '&';

    /**
     * Marathon doctor message mark.
     *
     * @var string
     * @access private
     */
    var $_marathonMsgDocMark = '@';

    /**
     * Attachment cache size (in bytes).
     *
     * @var int
     * @access private
     * @todo increase size, error occurs when cache size extended to 1MB.
     */
    var $_attachmentCacheSize = '1000000';

    // }}}
    // {{{ Constructor

    /**
     * Constructor.
     *
     * @param object $base An instance of Base object.
     * @param string $submenu Submenu name.
     *
     * @access public
     */
    function messages(&$base, $submenu = '')
    {
        if (!defined('BASE_LOADED')) {
            die('Error in Messages Module: base class not loaded');
        }

        // Run parent constructor.
        parent::Modules();

        if ($this->get_var('isDebug', 0) == 1) {
            $this->_setDebug($base);
        }

        if (!isset($_SESSION['userdata']->pid) ||
            empty($_SESSION['userdata']->pid))
        {
            // User session timeout, go to login page!
            die('please wait ...'.
                '<script language="javascript">' .
                  'window.top.location.replace(\'' .
                   sprintf('%slogin.php?mod=mainlogin&submod=%s&%s',
                           $base->kcfg['url'], $this->Q['mod'], MYSID) .
                '</script>');
        }

        $function = 'sub_' . $submenu;
        if (method_exists($this, $function)) {
            $this->$function($base);
        } else {
            htmldie('Error in Messages Module: undefined method ' . $func . '()');
        }
    }

    // }}}
    // {{{ sub_controller()

    /**
     * Controller, sub command via HTTP GET/POST variables, for decrease xml
     * tags, on the layout file.
     *
     * @param object $base An instance of Base object.
     *
     * @access public
     */
    function sub_controller(&$base)
    {
        $submenu = $this->get_var('cmd');
        $function = 'sub_' . $submenu;
        if (method_exists($this, $function) &&
            (!eregi('controller', $submenu)))
        {
            $this->$function($base);
        } else {
            $this->sub_listMessages($base);
        }
    }

    // }}}
    // {{{ sub_showInitMenus()

    /**
     * Print out initial menu at main page to go to Messages Module.
     *
     * @param object $base An instance of Base object.
     *
     * @access public
     */
    function sub_showInitMenus(&$base)
    {
    	// s: jika asalnya dari template baru (teramedikv36)
    	$http_referrer = $_SERVER["HTTP_REFERER"];
    	$arr_referrer = explode('?mod=', $http_referrer);
    	if($arr_referrer[1]) die("<script>window.location.replace('?mod=".$arr_referrer[1]."');</script>");
    	// e: jika asalnya dari template baru (teramedikv36)

        $tpl = $base->_get_tpl('top_menu.html');
        $tpl->defineDynamicBlock('lst');

        // hide message
        /*$myMessages = $base->getLang('My Messages');

        $menus = array(
            $myMessages => '?mod=messages&' . MYSID,
        );        

        foreach ($menus as $k=>$v)
        {
            $tpl->assignDynamic('lst',array(
                    'AHREF' => $v,
                    'TITLE' => $k,
        "IMG"   => "home.png",
        "CLS"   => "",
        "ISI"   => "",
        "TOP" => '?mod=messages&' . MYSID,


                )
             );
            $tpl->parseConcatDynamic('lst');
        }*/
        
        $tpl->assign('lst', '');

        $username = $_SESSION['userdata']->pid ? $base->dbGetOne("SELECT name_real FROM person WHERE pid = ".$_SESSION['userdata']->pid) : '';
      	$tpl->assign('username', $username);

				$tpl->assign('ISI', '');
        $this->tpl =& $tpl;
    }

    // }}}
    // {{{ sub_showMenus()

    /**
     * Print out main menus for Messages module.
     *
     * @param object $base An instance of Base object.
     *
     * @access public
     */
    function sub_showMenus(&$base)
    {
        $tpl = $base->_get_tpl('top_menu.html');
        $tpl->defineDynamicBlock('lst');
        $menus = array(
            $base->getLang('Pesan Elektronik')=>array('mail.png',array(
                $base->getLang('Daftar Pesan') => '?mod=messages&cmd=listMessages&' . MYSID,
			          $base->getLang('Daftar Semua Pesan') => '?mod=messages&cmd=allmessage&' . MYSID,
                $base->getLang('Tulis Pesan')  => '?mod=messages&cmd=createMessage&isNew=1&' . MYSID
            )),
			      $base->getLang('My Notes')		=> array('mynotes.png','?mod=mynote&cmd=list&' . MYSID),
        );
        $mod = $this->get_var('mod');
        $this->set_topmenu($menus,$tpl);
        $this->tpl =& $tpl;
    }

    // }}}
    // {{{ sub_showAlert()

    /**
     * Show an alert message to give information about unread messages
     * for current logged user.
     *
     * @param object $base An instance of Base object.
     *
     * @access private
     */
    function sub_showAlert(&$base)
    {
    		// $base->db->debug = true;
			$this->tpl =& $base->_get_tpl('main.html');
			
			$extraapp = new Extra_App($base,"complain_it");
			
			$pid = $_SESSION['userdata']->pid;
			
			$sqladds = $this->_getDeptMessagesFilter($base);
			
			// Get record count for unread private messages and department messages
			$sqlunread = 'SELECT COUNT(1) AS unread FROM ' .
											'(SELECT meid FROM messages ' .                              // {{{
											 'WHERE ' .                                                  // Get unread private
													'(pid = ' . $pid . 'AND is_read = \'f\' AND ' .          // messages count
													'is_listed = \'t\' AND dept IS NULL) ' .                 // }}}
											 'UNION ' .                                                  // {{{ Union the result }}}
											 'SELECT meid FROM messages ' .                              // {{{
											 'WHERE ' .                                                  // Get unread department
													'(dept IS NOT NULL AND '. $sqladds . ') AND ' .          // is it for user?
													'(dept_data_deleted NOT LIKE \'%;' . $pid . ';%\' OR ' . // has deleted?
													 'dept_data_deleted IS NULL) AND ' .
													'(dept_data_read NOT LIKE \'%;' . $pid . ';%\' OR ' .    // has read?
													 'dept_data_read IS NULL) AND ' .
													'(dept_data_listed LIKE \'%;' . $pid . ';%\')' .         // has listed? }}}
									 ') AS foo';                                                     // }}}
			
			// Yet another hack to get new messages.
			
			
			
			$sqlunlisted = 'SELECT COUNT(1) AS unlisted FROM ' .
											'(SELECT meid FROM messages ' .                              // {{{
											 'WHERE ' .                                                  // Get unlisted private
													'(pid = ' . $pid . ' AND is_listed = \'f\' AND ' .       // messages count
													'dept IS NULL) ' .                                       // }}}
											 'UNION ' .                                                  // {{{ Union the result }}}
											 'SELECT meid FROM messages ' .                              // {{{
											 'WHERE ' .                                                  // Get unlisted department
													'(dept IS NOT NULL AND '. $sqladds . ') AND ' .          // is it for user?
													'(dept_data_deleted NOT LIKE \'%;' . $pid . ';%\' OR ' . // has deleted?
													 'dept_data_deleted IS NULL) AND ' .
													'(dept_data_listed NOT LIKE \'%;' . $pid . ';%\' OR ' .  // has listed?
													 'dept_data_listed IS NULL)' .                           // }}}
										 ') AS foo';
			
			$unread = (int) $base->dbGetOne($sqlunread);
			$unlisted = (int) $base->dbGetOne($sqlunlisted);
			
			$warnmsg = '';
			if ($unlisted > 0) {
				$warnmsg = ''.$base->getLang('Anda mempunyai').' <b>' . $unlisted . '</b> '.$base->getLang('pesan baru ').'';
			}
			
			if ($unread > 0)
			{
				if ($warnmsg == '') {
						$warnmsg = ''.$base->getLang('Anda mempunyai').' <b>' . $unread . '</b> '.$base->getLang('pesan yang belum dibaca').'';
				} else {
						$warnmsg .= ' '.$base->getLang('dan').' <b>' . $unread . '</b> '.$base->getLang('pesan yang belum dibaca').'';
				}
			}
			
			if ($unread == 0 && $unlisted == 0)
			{
				// User has no unread messages. Don't show an alert.
				$this->tpl->defineDynamicBlock('messages_alert');
				$this->tpl->assign('messages_alert', '');
			
				// User has unread messages.
				$this->tpl->assign(array(
					'Jangan_lupa'	=>$base->getLang('Jangan lupa'),
					'apabila_telah_selesai_menggunakan_aplikasi_ini'=>$base->getLang('apabila telah selesai menggunakan aplikasi ini'),
					'Apabila_ada_masalah_dalam_penggunaanya,silahkan_hubungi_administrator_aplikasi_ini'=>$base->getLang('Apabila ada masalah dalam penggunaanya, silahkan hub administrator aplikasi ini'),
				));
			} 
			else 
			{
				// User has unread messages.
				$this->tpl->assign(array(
					'SID'           => MYSID,
					'VWARNMSG'      => $warnmsg,
					'Jangan_lupa'	=>$base->getLang('Jangan lupa'),
					'apabila_telah_selesai_menggunakan_aplikasi_ini'=>$base->getLang('apabila telah selesai menggunakan aplikasi ini'),
					'Apabila_ada_masalah_dalam_penggunaanya,silahkan_hubungi_administrator_aplikasi_ini'=>$base->getLang('Apabila ada masalah dalam penggunaanya, silahkan hub administrator aplikasi ini'),
					'VADDITIONMSG'  => '[<a href="?mod=messages&cmd=listMessages&'.MYSID . '">'.$base->getLang('Daftar Pesan').'</a>]'
				));
			}
			
			
			// addtional string for cemplain IT request		 
			
			$sqlpiddep = "select a.pid from person_add a where a.pid = $pid and a.dept = 1";
			$it = $base -> dbQuery($sqlpiddep);	
			$reccout =  $it->recordCount();
			
			$this->tpl->defineDynamicBlock('complain_it');
			if($reccout == 1)
			{
				$sqlunreadcomplain = 'SELECT COUNT(1) AS unread FROM ' .
							'(SELECT tiid FROM temp_it ' .                             
							 'WHERE ' .                                                
								' is_read = \'f\' and is_del = \'f\'' .   
								') AS foo';                                             
				//break;
				$unreadcomplain = (int) $base->dbGetOne($sqlunreadcomplain);
				
				$errmsg = '';
				
				
				if ($unreadcomplain > 0)
				{
					if ($errmsg == '') {
						$errmsg = ''.$base->getLang('Anda mempunyai').' <b>' . $unreadcomplain . '</b> '.$base->getLang('pesan yang belum dibaca').'';
					} else {
						$errmsg .= ' '.$base->getLang('dan').' <b>' . $unread . '</b> '.$base->getLang('pesan yang belum dibaca').'';
					}
					
					 $this->tpl->assign(array(
					'SID'           => MYSID,
					'VCOMPLAINSG'      => $errmsg,
					'VCOMPLAINBTN'  => '[<a href="?mod=masterdata_admin&cmd=list_temp_it&' .
												MYSID . '">'.$base->getLang('Daftar Complain').'</a>]'
					));
				}
				else
				{
					$this->tpl->assign('complain_it', '');
				}
			}
			else
			{
				$this->tpl->assign('complain_it', '');
			}
			
			// NGE-cek untuk orang admission. apakah ada pasien yg belum disharge
			$this->tpl->defineDynamicBlock('row_discharge');
			$group = $_SESSION['userdata']->group;
			if(!in_array(35,$group))
			{
				$this->tpl->assign('row_discharge' , '');
			}
			else
			{
				$sql = "SELECT 	count(regpid) FROM regpatient 
								WHERE 	is_inpatient='f' AND current_dept_nr<>23 AND DATE(reg_date)<DATE(NOW()) AND is_discharged='f'";
				$jum = $base->dbGetOne($sql);
				if($jum <= 0)
				{
					$this->tpl->assign('row_discharge' , '');
				}
				else
				{
					$sql = "SELECT 	DATE(reg_date) AS fdate FROM regpatient 
								WHERE 	is_inpatient='f' AND current_dept_nr<>23 AND DATE(reg_date)<DATE(NOW()) AND is_discharged='f'
								ORDER BY reg_date LIMIT 1";
					$first_date = $base->dbGetOne($sql);
					$fdate = explode("-",$first_date);
					
					$sql = "SELECT 	DATE(reg_date) AS date FROM regpatient 
								WHERE 	is_inpatient='f' AND current_dept_nr<>23 AND DATE(reg_date)<DATE(NOW()) AND is_discharged='f'
								ORDER BY reg_date DESC LIMIT 1";
					$last_date = $base->dbGetOne($sql);
					$ldate = explode("-",$last_date);
					
					$msglink = '[<a href="?mod=patient_inside&is_inp=f&is_bebas=f&d='.$fdate[2].'&m='.$fdate[1].'&y='.$fdate[0].'&d2='.$ldate[2].'&m2='.$ldate[1].'&y2='.$ldate[0].'&search=yes&'.MYSID.'">'.$base->getLang('Lihat Pasien').'</a>]';
					
					$this->tpl->assignDynamic('row_discharge',array(
						'VMSG'			=> $base->getLang('Ada '.$jum.' kunjungan rawat jalan yang belum ditutup<br>(Jumlah tidak termasuk pasien rehab medik)'),
						'VMSGLINK'	=> $msglink,
					));
				}
			}
				
			//CEK PASIEN TERSEBUT SUDAH TIDAK PERNAH KEMBALI KE RS SELAMA 5 TAHUN
			$this->tpl->defineDynamicBlock('row_rm');
			$group = $_SESSION['userdata']->group;
			if(!in_array(14, $group))
			{
				$this->tpl->assign('row_rm','');
			}
			else
			{
				$sql = "select count(regpid) from regpatient where date_part('year',now()) - date_part('year', reg_date) >= 5 and is_discharged = 't'";
				$jum = $base->dbGetOne($sql);

				if($jum <=0)
				{
					$this->tpl->assign('row_rm','');
				}
				else
				{
					$sql = "SELECT 	DATE(reg_date) AS fdate FROM regpatient 
								WHERE date_part('year',now()) - date_part('year', reg_date) >= 5 and is_discharged = 't'
								ORDER BY reg_date LIMIT 1";
					$first_date = $base->dbGetOne($sql);
					$fdate = explode("-",$first_date);
					
					$sql = "SELECT 	DATE(reg_date) AS date FROM regpatient 
								WHERE date_part('year',now()) - date_part('year', reg_date) >= 5 and is_discharged = 't'
								ORDER BY reg_date DESC LIMIT 1";
					$last_date = $base->dbGetOne($sql);
					$ldate = explode("-",$last_date);
					
					$msglink = '[<a href="?mod=new_list_patient&d='.$fdate[2].'&m='.$fdate[1].'&y='.$fdate[0].'&d2='.$ldate[2].'&m2='.$ldate[1].'&y2='.$ldate[0].'&search=yes&'.MYSID.'" onclick="NewWindow(this.href,0,700,400);return false;">'.$base->getLang('Lihat Pasien').'</a>]';
					

					

					$this->tpl->assignDynamic('row_rm',array(
						'VRMSG'			=> $base->getLang('Ada '.$jum.' Pasien yang sudah tidak berkunjung ke Rumah Sakit selama 5 tahun'),
						'VRMSGLINK'	=> $msglink,
					));
				}
			}

			//NGE cek untuk orang keuangan, apakah ada penjamin yang masa expired atau jatuh tempo nya akan habis dari 3 bulan sebelum expired
			$this->tpl->defineDynamicBlock('row_ar_ap');
			$group = $_SESSION['userdata']->group;


			
			if(in_array(104,$group) or in_array(156,$group) or in_array(157,$group) or in_array(91,$group) or in_array(109,$group) or $_SESSION['userdata']->pid == 1)
			{
				$now = date('Y-m-d');

				$sql = "select count(*) from insurance_firm where (cast((to_char(end_date,'yyyy') || '-' || to_char(end_date,'mm') || '-' || to_char(end_date,'dd')) as timestamp))-(cast('".$now."' as timestamp)) <= '93 days'";
				$jml = $base->dbgetOne($sql);			
				

				
				if($jml <= 0)
				{
				
					$this->tpl->assign('row_ar_ap','');
				}
				else
				{
					$first_date = "SELECT start_date from insurance_firm where (cast((to_char(end_date,'yyyy') || '-' || to_char(end_date,'mm') || '-' || to_char(end_date,'dd')) as timestamp))-(cast('".$now."' as timestamp)) <= '93 days' order by ifirm_id limit 1";
					$first_d = $base->dbgetone($first_date);

					 $last_date = "SELECT end_date from insurance_firm where (cast((to_char(end_date,'yyyy') || '-' || to_char(end_date,'mm') || '-' || to_char(end_date,'dd')) as timestamp))-(cast('".$now."' as timestamp)) <= '93 days' order by ifirm_id desc limit 1";
                                        $last_d = $base->dbgetone($last_date);
					

					$msglink = '[<a href="?mod=list_penjamin_jatuh_tempo&tgl1='.$first_d.'&tgl2='.$last_d.'" onclick="NewWindow(this.href,0,700,400);return false;">'.$base->getLang('Lihat Penjamin').'</a>]';
				
					
					 $this->tpl->assignDynamic('row_ar_ap',array(
                                                'VARAPSG'                 => $base->getLang('<font color="red" style="font-size:14pt;" id="blink">Ada '.$jml.' Penjamin yang akan jatuh tempo dari PKS Asuransi</font>'),
                                                'VARAPSGLINK'     => $msglink,
                                        ));




				}

			}
			else
			{
				$this->tpl->assign('row_ar_ap','');
			}
		
			
			// NGE-cek untuk orang keuangan. apakah ada ar yang over duedate
			$this->tpl->defineDynamicBlock('row_ar');
			$group = $_SESSION['userdata']->group;

			if(!in_array(5,$group))
			{
				$this->tpl->assign('row_ar' , '');
			}
			else
			{
				$sql = "SELECT * FROM (SELECT f.invoice_num,f.myamount,				
        			g.ifirm_name,
        			f.coid, ROUND(SUM(e.invoice_value - COALESCE(e.dp_reversed,0))) AS sisa,
              SUM(COALESCE(e.dp_reversed,0)) as receive_payment,
              date(f.duedate) AS duedate,
              EXTRACT(DAY FROM f.duedate) - EXTRACT(DAY FROM now()) as jmlhr,
              f.gaaid
			FROM bill_patient a, person b, regpatient c, 
      gl_ap_ar f JOIN gl_ar_ap_jo e ON (e.gaaid=f.gaaid)
      JOIN insurance_firm g ON (f.coid=g.ifirm_id)
			WHERE 							
				a.regpid=c.regpid
				AND b.pid=c.pid                                
        AND a.bpid IS NOT NULL
        AND a.regpid = c.regpid
        
        AND e.bpid=a.bpid
        AND e.gaaid=f.gaaid
        AND f.coid=g.ifirm_id                     
		 GROUP BY f.invoice_num,f.myamount,f.gaaid,f.coid, g.ifirm_name,f.duedate) a WHERE a.sisa>0 AND a.jmlhr <= 4 ORDER BY a.ifirm_name";
		 //echo "<pre>$sql</pre>";
		 		$rs= $base->db->Execute($sql);
    		$jum1= $rs->RecordCount();
				
				//echo $jum1;

				if($jum1 <= 0)
				{
					$this->tpl->assign('row_ar' , '');
				}
				else
				{
					$sql = "SELECT 	DATE(reg_date) AS fdate FROM regpatient 
								WHERE 	is_inpatient='f' AND current_dept_nr<>23 AND DATE(reg_date)<DATE(NOW()) AND is_discharged='f'
								ORDER BY reg_date LIMIT 1";
					$first_date = $base->dbGetOne($sql);
					$fdate = explode("-",$first_date);
					
					$sql = "SELECT 	DATE(reg_date) AS date FROM regpatient 
								WHERE 	is_inpatient='f' AND current_dept_nr<>23 AND DATE(reg_date)<DATE(NOW()) AND is_discharged='f'
								ORDER BY reg_date DESC LIMIT 1";
					$last_date = $base->dbGetOne($sql);
					$ldate = explode("-",$last_date);
					
					$msglink = '[<a href="?mod=report_company_bill_duedate&cmd=ar_company_bill_list_duedate&doList=Lihat&'.MYSID.'">'.$base->getLang('Lihat AR').'</a>]';
					
					$this->tpl->assignDynamic('row_ar',array(
						'VARMSG'			=> $base->getLang('<b>Ada '.$jum1.' AR <= 4 hari lagi jatuh tempo</b>'),
						'VARMSGLINK'	=> $msglink,
					));
				}
			}

			$tgl1 = $tgl2 = date('Y-m-d');
			$ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");
	        $sql_upj = "SELECT count(*) AS jml FROM (
        		SELECT bb.regpid
                    FROM (
                        SELECT a.regpid, 15 AS did, a.order_date AS tgl_tindakan, b.lodid AS bill_id
                        FROM laboratory_order_chem a
                        LEFT JOIN laboratory_order_chem_detail b ON a.locid = b.locid
                        WHERE DATE(a.order_date) BETWEEN '$tgl1' and '$tgl2' AND b.is_bill IS TRUE

                        UNION ALL

                        SELECT a.regpid, 16 AS did, a.tgl_order AS tgl_tindakan, b.roid AS bill_id
                        FROM radiologi_order_mst a
                        LEFT JOIN radiologi_order b ON a.romid = b.romid
                        WHERE DATE(a.tgl_order) BETWEEN '$tgl1' and '$tgl2'

                        UNION ALL

                        SELECT a.regpid, 23 AS did, a.tgl_tindakan AS tgl_tindakan, a.ptid AS bill_id
                        FROM rehab_medik_tindakan_list a
                        WHERE DATE(a.tgl_tindakan) BETWEEN '$tgl1' and '$tgl2'

                        UNION ALL

                        SELECT a.regpid, 81 AS did, a.tgl_tindakan AS tgl_tindakan, a.ptid AS bill_id
                        FROM hemodialisa_tindakan_list a
                        WHERE DATE(a.tgl_tindakan) BETWEEN '$tgl1' and '$tgl2'

                        UNION ALL

                        SELECT a.regpid, a.did, a.tgl_tindakan AS tgl_tindakan, a.ptid AS bill_id
                        FROM patient_tindakan a
                        WHERE DATE(a.tgl_tindakan) BETWEEN '$tgl1' and '$tgl2'
                            AND a.did IN (SELECT did FROM department WHERE dept_type = '1' AND is_dept_list = '3')
                    ) aa
                    LEFT JOIN bill_patient_row gg ON aa.bill_id = gg.bill_id
                    	AND COALESCE(gg.confirm_pid, 0) <> 0
                    	AND gg.bphid = (CASE WHEN aa.did = 15 THEN 4
                            WHEN aa.did = 16 THEN 5
                            WHEN aa.did = 23 THEN 48
                            WHEN aa.did = 81 THEN 42
                            ELSE 3
                        END)
                    JOIN regpatient bb ON bb.regpid = aa.regpid
                    LEFT JOIN vhotel_allbed ee ON bb.current_bed_nr = ee.hbid
                    JOIN department ff ON ff.did = bb.current_dept_nr
                    JOIN person cc ON cc.pid = bb.pid
                    JOIN insurance_firm dd ON dd.ifirm_id = bb.ifirm_id
                    WHERE gg.bpid IS NULL AND bb.ifirm_id IS NOT NULL AND bb.current_dept_nr NOT IN (27)
                        AND bb.is_discharged IS NOT TRUE AND COALESCE(bb.bill_status, 0) = 0
                        {addsql}
                    GROUP BY bb.regpid, bb.pid, bb.no_reg, bb.reg_date, cc.name_real, dd.ifirm_name,
                        bb.is_inpatient, ee.class_name, ff.name_short
                    ORDER BY bb.reg_date
				) x ";

			$sql_upj = " SELECT COUNT(x.regpid) FROM (SELECT bb.regpid, bb.pid, bb.no_reg, bb.reg_date, cc.name_real, dd.ifirm_name,
                        bb.is_inpatient, ee.class_name, ff.name_short AS dept_name,
                        --MAX(COALESCE(gg.confirm_pid, 0)) AS confirm_pid,
												--MAX(COALESCE((CASE WHEN aa.did = 46 THEN aa.bill_id ELSE gg.confirm_pid END), 0)) as confirm_pid,
												MAX(COALESCE((CASE WHEN aa.did = 46 THEN aa.bill_id  WHEN aa.did = 81 AND aa.bill_id = -1 THEN aa.bill_id ELSE gg.confirm_pid END), 0)) as confirm_pid,	
												bb.no_sep
                    FROM (
                        SELECT a.regpid, 15 AS did, a.order_date AS tgl_tindakan, b.lodid AS bill_id
                        FROM laboratory_order_chem a
                        LEFT JOIN laboratory_order_chem_detail b ON a.locid = b.locid
                        WHERE DATE(a.order_date) BETWEEN '$tgl1' and '$tgl2' AND b.is_bill IS TRUE

                        UNION ALL

                        SELECT a.regpid, 16 AS did, a.tgl_order AS tgl_tindakan, b.roid AS bill_id
                        FROM radiologi_order_mst a
                        LEFT JOIN radiologi_order b ON a.romid = b.romid
                        WHERE DATE(a.tgl_order) BETWEEN '$tgl1' and '$tgl2'

                        UNION ALL

                        SELECT a.regpid, 23 AS did, a.tgl_tindakan AS tgl_tindakan, a.ptid AS bill_id
                        FROM rehab_medik_tindakan_list a
                        WHERE DATE(a.tgl_tindakan) BETWEEN '$tgl1' and '$tgl2'

                        UNION ALL

                        SELECT a.regpid, 81 AS did, a.tgl_tindakan AS tgl_tindakan, (CASE WHEN b.is_inpatient IS TRUE THEN (CASE WHEN a.is_verif_upj IS TRUE THEN -1 ELSE a.ptid END) ELSE -1 END)--, a.ptid AS bill_id
                        FROM hemodialisa_tindakan_list a
												JOIN regpatient b ON (a.regpid = b.regpid)	
                        WHERE DATE(a.tgl_tindakan) BETWEEN '$tgl1' and '$tgl2'

                        UNION ALL

                        SELECT a.regpid, a.did, a.tgl_tindakan AS tgl_tindakan, a.ptid AS bill_id
                        FROM patient_tindakan a
                        WHERE DATE(a.tgl_tindakan) BETWEEN '$tgl1' and '$tgl2'
                            AND a.did IN (SELECT did FROM department WHERE dept_type = '1' AND is_dept_list = '3')

                        UNION ALL

                        SELECT a.regpid , 46 as did , a.tgl_order as tgl_tindakan, (CASE WHEN a.is_verif IS TRUE THEN 1 ELSE 0 END) as bill_id
                        FROM bank_darah_order a
                        WHERE DATE(a.tgl_order) BETWEEN '$tgl1' and '$tgl2'

                    ) aa
                    LEFT JOIN bill_patient_row gg ON aa.bill_id = gg.bill_id AND gg.bphid = (CASE WHEN aa.did = 15 THEN 4
                                                                                                WHEN aa.did = 16 THEN 5
                                                                                                WHEN aa.did = 23 THEN 48
                                                                                                WHEN aa.did = 81 THEN 42
                                                                                                ELSE 3
                                                                                            END)
                    JOIN regpatient bb ON bb.regpid = aa.regpid
                    LEFT JOIN vhotel_allbed ee ON bb.current_bed_nr = ee.hbid
                    JOIN department ff ON ff.did = bb.current_dept_nr
                    JOIN person cc ON cc.pid = bb.pid
                    JOIN insurance_firm dd ON dd.ifirm_id = bb.ifirm_id
                    WHERE gg.bpid IS NULL AND bb.ifirm_id IS NOT NULL AND bb.current_dept_nr NOT IN (27)
                        AND bb.is_discharged IS NOT TRUE AND COALESCE(bb.bill_status, 0) = 0
                        {addsql}
                    GROUP BY bb.regpid, bb.pid, bb.no_reg, bb.reg_date, cc.name_real, dd.ifirm_name,
                        bb.is_inpatient, ee.class_name, ff.name_short,bb.no_sep
                    ORDER BY bb.reg_date
									) x WHERE x.confirm_pid = 0";

	
			$this->tpl->defineDynamicBlock('row_notif_upj_bpjs');
			$notif_access = $_SESSION['userdata']->notif_access;
			if ($notif_access == '') $notif_access = array();

			if (in_array('upj_bpjs', $notif_access) || $_SESSION['userdata']->is_admin == 't')
			{
	            $addsql = " AND COALESCE(bb.ifirm_id, 0) IN ($ifirm_bpjs)";

		        $sql = str_replace('{addsql}', $addsql, $sql_upj); 
		        $jml = $base->dbGetOne($sql);

				if ($jml <= 0) {
					$this->tpl->assign('row_notif_upj_bpjs', '');
				} else {
					$msglink = '<br /><a href="?mod=pelayanan_jaminan_kasir&cmd=konfirmasi_penunjang_medis&'.MYSID.'">[ Lihat Data ]</a>';

					$this->tpl->assignDynamic('row_notif_upj_bpjs', array(
						'VNOTIF_UPJ_BPJS_MSG' 	=> $base->getLang('<font color="red" style="font-size: 10pt;" id="blink">Ada '.$jml.' tagihan jaminan BPJS yang belum di konfirmasi hari ini</font>'),
						'VNOTIF_UPJ_BPJS_GLINK'	=> $msglink,
					));
				}
			} else {
				$this->tpl->assign('row_notif_upj_bpjs' , '');
			}

			$this->tpl->defineDynamicBlock('row_notif_upj_non_bpjs');
			$notif_access = $_SESSION['userdata']->notif_access;
			if ($notif_access == '') $notif_access = array();

			if (in_array('upj_non_bpjs', $notif_access) || $_SESSION['userdata']->is_admin == 't')
			{
	            $addsql = " AND COALESCE(bb.ifirm_id, 0) NOT IN (0, $ifirm_bpjs)";

		        $sql = str_replace('{addsql}', $addsql, $sql_upj); 
		        $jml = $base->dbGetOne($sql);

				if ($jml <= 0) {
					$this->tpl->assign('row_notif_upj_non_bpjs', '');
				} else {
					$msglink = '<br /><a href="?mod=kasir_controller&cmd=konfirmasi_penunjang_medis&'.MYSID.'">[ Lihat Data ]</a>';

					$this->tpl->assignDynamic('row_notif_upj_non_bpjs', array(
						'VNOTIF_UPJ_NON_BPJS_MSG' 	=> $base->getLang('<font color="red" style="font-size: 10pt;" id="blink">Ada '.$jml.' tagihan jaminan Non BPJS yang belum di konfirmasi hari ini</font>'),
						'VNOTIF_UPJ_NON_BPJS_GLINK'	=> $msglink,
					));
				}
			} else {
				$this->tpl->assign('row_notif_upj_non_bpjs' , '');
			}

			$this->tpl->assign(array(
				'RS_NAME_LONG' => $base->dbGetOne("SELECT data FROM configs WHERE confname='company_name'"),
				'RS ADDRESS' => $base->dbGetOne("SELECT data FROM configs WHERE confname='company_address'"),
				'RS CITY' => $base->dbGetOne("SELECT data FROM configs WHERE confname='city'"),
				'RS PROVINSI' => $base->dbGetOne("SELECT data FROM configs WHERE confname='provinsi'"),
				'RS PHONE' => $base->dbGetOne("SELECT data FROM configs WHERE confname='company_phone'"),
			));
	}
	
	function sub_allmessage($base)
	{
		// Find out the action what to do, do it before then show the list.
        // So the list is always updated with the changing.
        $act = $this->get_var('act', null);
        switch (strtolower($act)) {
            case 'read':
                // Action is read, does need to set is_read or dept_data_read?
                $meid = $this->get_var('meid', null);
                if ($meid !== null) {
                    //$this->_setIsRead($base, $meid); di cancel
                }
                break;
            case 'reply':
                // Action is reply, does we need to set is_replied or
                // dept_data_replied?
                $meid = $this->get_var('meid', null);

                // attachment submitted.
                if (isset($_POST['doAttachmentAdd'])) {
                    $this->_addAttachment($base);
                    return;
                }

                // attachment deleted.
                if (isset($_POST['doAttachmentDelete'])) {
                    $this->_removeAttachment($base);
                    return;
                }

                // Action is create, we need to insert first before listing
                // the messages.
                $this->sub_sendMessage($base);
                if ($meid !== null) {
                    $this->_setIsReplied($base, $meid);
                }
                break;
            case 'delete':
                // Action is delete, does we need to delete the row or
                // set the dept_data_deleted?
                $vMeid = $this->get_var('vMeid', null);
                if ($vMeid !== null) {
                    $this->_deleteMessages($base, $vMeid);
                }
                break;
            case 'mark_read':
                // Action is marking the messages with read.
                $vMeid = $this->get_var('vMeid', null);
                if ($vMeid !== null) {
                    $this->_markMessagesRead($base, $vMeid);
                }
                break;
            case 'create':
                // attachment submitted.
                if (isset($_POST['doAttachmentAdd'])) {
                    $this->_addAttachment($base);
                    return;
                }

                // attachment deleted.
                if (isset($_POST['doAttachmentDelete'])) {
                    $this->_removeAttachment($base);
                    return;
                }

                // Action is create, we need to insert first before listing
                // the messages.
                $this->sub_sendMessage($base);
                break;
        }

        $this->tpl =& $base->_get_tpl('message_list_all.html');
        $this->tpl->defineDynamicBlock('row_message');

        // User must logged in, so get the pid from session.
        $pid = $_SESSION['userdata']->pid;

        // We need the message count, is a relative count, not records count,
        // specially for department messages, this value done with the code.
        $msgCount = 0;

        if (!empty($pid)) {
            // User was logged in.

            $sqladds = $this->_getDeptMessagesFilter($base);
			
			/*
			LoadClass('modules.user');
			$user = new User($base,'_dummy');
			if($user->check_perm($base) == false) 
			{
			}
			*/			
			
            $sql = 'SELECT * ' .                                                 // {{{
                   'FROM messages ' .                                            // Get all private messages.
                   'WHERE ' .
                        'pid = ' . $pid . ' AND ' .
                        'dept IS NULL ' .                                        // }}}
                   'UNION ' .                                                    // {{{ Union the result. }}}
                   'SELECT * ' .                                                 // {{{
                   'FROM messages ' .                                            // Get all department messages.
                   'WHERE ' .
                        ' (dept IS NOT NULL AND '. $sqladds . ') AND ' .          // is it for user?
                        ' (dept_data_deleted NOT LIKE \'%;' . $pid . ';%\' OR ' . // has deleted?
                         ' dept_data_deleted IS NULL) ' .                         // }}}
                   'ORDER BY ' .
                        'create_time DESC';
            $res = $base->dbQuery($sql);//echo $sql;
            
            // Build navigation page links.
            $navbar = new TeraNavBar($base);
            $org_maxnum = $base->kcfg['maxnum'];
            $base->kcfg['maxnum'] = 8;
            $res = $navbar->Execute($sql, $base->kcfg['maxnum'], $base->kcfg['maxnum']);
            $links = $navbar->getLinks('all', 'on');
            $nav = '';

            $vchkstart = $vchkend = 0;
            if (!$res->EOF) {
                // Build navigation page.
                foreach ($links as $link) {
                    $nav .= $link . '&nbsp;&nbsp;';
                }

                $dtp = new DateParse;

                $no = 1 + ($base->kcfg['maxnum'] * ((int)$this->get_var('row', 0)));
                while($row = $res->fetchrow()) {
                    $isRead = false;
                    $isReplied = false;
                    $isListed = false;
                    $vBgColor = '#f5f5f5';
                    if ($this->_isDeptMessage($base, $row['meid'])) {
                        $vBgColor = '#CAEEFF';
                        $isRead = $this->_isDeptMessageRead($base, $row['meid']);
                        $isReplied = $this->_isDeptMessageReplied($base, $row['meid']);
                        $isListed = $this->_isDeptMessageListed($base, $row['meid']);
                    } else {
                        if ($row['is_read'] == 't') {
                            $isRead = true;
                        }

                        if ($row['is_replied'] == 't') {
                            $isReplied = true;
                        }

                        if ($row['is_listed'] == 't') {
                            $isListed = true;
                        }
                    }

                    $imgMsgStatus = 'msg-new.gif';
                    if ($isListed) {
                        $imgMsgStatus = 'msg-unread.gif';
                        if ($isRead) {
                            $imgMsgStatus = 'msg-read.gif';
                            if ($isReplied) {
                                $imgMsgStatus = 'msg-replied.gif';
                            }
                        }
                    } else {
                        $vFrom = '<b>' . $vFrom . '</b>';
                        $vSubyek = '<b>' . $vSubyek . '</b>';
                        $vDate = '<b>' .  $vDate . '</b>';
                    }

                    $attachment = '';
                    if (!empty($row['attachments'])) {
                        $attachment = '<img src="images/icon/msg-attachment.gif" width="18" height="17">';
                    }

                    $vFrom = Modules::_get_doctor_name($base, $row['frompid']);
                    $vSubyek = $row['judul'];
                    $vDate = $dtp->dbtstamp2stringlong($row['create_time']);
                    $this->_setIsListed($base, $row['meid']);

                    $this->tpl->assignDynamic('row_message', array(
                        'VBGCOLOR'          => $vBgColor,
                        'VMEID'             => $row['meid'],
                        'VCHKNUM'           => $vchkend,
                        'VIMG_MSGSTATUS'    => $imgMsgStatus,
                        'VATTACH'           => $attachment,
                        'VFROM'             => $vFrom,
                        'VSUBYEK'           => $vSubyek,
                        'VDATE'             => $vDate
                    ));

                    $this->tpl->parseConcatDynamic('row_message');
                    $vchkend++;
                    $msgCount++;
                }
            }
        }

        if ($msgCount == 0) {
            $this->tpl->assign(array(
                'row_message'   => '',
                'VMSGEMPTY'     => 1,
            ));
        } else {
            $this->tpl->defineDynamicBlock('row_empty');
            $this->tpl->assign(array(
                'row_empty' => '',
                'VMSGEMPTY' => 0
            ));
        }

        $this->tpl->assign(array(
            'SID'       => MYSID,
            'NAVBAR'    => $nav,
            'NO'        => 'No.',
            'VCHKSTART' => $vchkstart,
            'VCHKEND'   => $vchkend,
            'DARI'      => $base->getLang('Dari'),
            'SUBYEK'    => $base->getLang('Subyek'),
            'TANGGAL'   => $base->getLang('Tanggal'),
			'Tidak_ada_pesan'	=> $base->getLang('Tidak ada pesan'),
			'NONE'		=>	'none',
			'YES'		=>	'yes',
        ));

        $base->kcfg['maxnum'] = $org_maxnum;
	}

    // }}}
    // {{{ sub_listMessages()

    /**
     * Print out list of messages.
     *
     * @param object $base An intance of Base object.
     *
     * @access public
     */
    function sub_listMessages(&$base)
    {
        // Find out the action what to do, do it before then show the list.
        // So the list is always updated with the changing.
        $act = $this->get_var('act', null);
        switch (strtolower($act)) {
            case 'read':
                // Action is read, does need to set is_read or dept_data_read?
                $meid = $this->get_var('meid', null);
                if ($meid !== null) {
                    $this->_setIsRead($base, $meid);
                }
                break;
            case 'reply':
                // Action is reply, does we need to set is_replied or
                // dept_data_replied?
                $meid = $this->get_var('meid', null);

                // attachment submitted.
                if (isset($_POST['doAttachmentAdd'])) {
                    $this->_addAttachment($base);
                    return;
                }

                // attachment deleted.
                if (isset($_POST['doAttachmentDelete'])) {
                    $this->_removeAttachment($base);
                    return;
                }

                // Action is create, we need to insert first before listing
                // the messages.
                $this->sub_sendMessage($base);
                if ($meid !== null) {
                    $this->_setIsReplied($base, $meid);
                }
                break;
            case 'delete':
                // Action is delete, does we need to delete the row or
                // set the dept_data_deleted?
                $vMeid = $this->get_var('vMeid', null);
                if ($vMeid !== null) {
                    $this->_deleteMessages($base, $vMeid);
                }
                break;
            case 'mark_read':
                // Action is marking the messages with read.
                $vMeid = $this->get_var('vMeid', null);
                if ($vMeid !== null) {
                    $this->_markMessagesRead($base, $vMeid);
                }
                break;
            case 'create':
                // attachment submitted.
                if (isset($_POST['doAttachmentAdd'])) {
                    $this->_addAttachment($base);
                    return;
                }

                // attachment deleted.
                if (isset($_POST['doAttachmentDelete'])) {
                    $this->_removeAttachment($base);
                    return;
                }

                // Action is create, we need to insert first before listing
                // the messages.
                $this->sub_sendMessage($base);
                break;
        }
        if($_SESSION['template']=='mobile')
          $this->tpl =& $base->_get_tpl('messages_list.html'); 
        else
          $this->tpl =& $base->_get_tpl('message_list.html');
        $this->tpl->defineDynamicBlock('row_message');

        // User must logged in, so get the pid from session.
        $pid = $_SESSION['userdata']->pid;

        // We need the message count, is a relative count, not records count,
        // specially for department messages, this value done with the code.
        $msgCount = 0;

        if (!empty($pid)) {
            // User was logged in.

            $sqladds = $this->_getDeptMessagesFilter($base);

            $sql = 'SELECT * ' .                                                 // {{{
                   'FROM messages ' .                                            // Get all private messages.
                   'WHERE ' .
                        'pid = ' . $pid . ' AND ' .
                        'dept IS NULL ' .                                        // }}}
                   'UNION ' .                                                    // {{{ Union the result. }}}
                   'SELECT * ' .                                                 // {{{
                   'FROM messages ' .                                            // Get all department messages.
                   'WHERE ' .
                        '(dept IS NOT NULL AND '. $sqladds . ') AND ' .          // is it for user?
                        '(dept_data_deleted NOT LIKE \'%;' . $pid . ';%\' OR ' . // has deleted?
                         'dept_data_deleted IS NULL) ' .                         // }}}
                   'ORDER BY ' .
                        'create_time DESC';
            $res = $base->dbQuery($sql);//echo $sql;
            
            // Build navigation page links.
            $navbar = new TeraNavBar($base);
            $org_maxnum = $base->kcfg['maxnum'];
            $base->kcfg['maxnum'] = 8;
            $res = $navbar->Execute($sql, $base->kcfg['maxnum'], $base->kcfg['maxnum']);
            $links = $navbar->getLinks('all', 'on');
            $nav = '';

            $vchkstart = $vchkend = 0;
            if (!$res->EOF) {
                // Build navigation page.
                foreach ($links as $link) {
                    $nav .= $link . '&nbsp;&nbsp;';
                }

                $dtp = new DateParse;

                $no = 1 + ($base->kcfg['maxnum'] * ((int)$this->get_var('row', 0)));
                while($row = $res->fetchrow()) {
                    $isRead = false;
                    $isReplied = false;
                    $isListed = false;
                    $vBgColor = '#f5f5f5';
                    if ($this->_isDeptMessage($base, $row['meid'])) {
                        $vBgColor = '#CAEEFF';
                        $isRead = $this->_isDeptMessageRead($base, $row['meid']);
                        $isReplied = $this->_isDeptMessageReplied($base, $row['meid']);
                        $isListed = $this->_isDeptMessageListed($base, $row['meid']);
                    } else {
                        if ($row['is_read'] == 't') {
                            $isRead = true;
                        }

                        if ($row['is_replied'] == 't') {
                            $isReplied = true;
                        }

                        if ($row['is_listed'] == 't') {
                            $isListed = true;
                        }
                    }

                    $imgMsgStatus = 'msg-new.gif';
                    if ($isListed) {
                        $imgMsgStatus = 'msg-unread.gif';
                        if ($isRead) {
                            $imgMsgStatus = 'msg-read.gif';
                            if ($isReplied) {
                                $imgMsgStatus = 'msg-replied.gif';
                            }
                        }
                    } else {
                        $vFrom = '<b>' . $vFrom . '</b>';
                        $vSubyek = '<b>' . $vSubyek . '</b>';
                        $vDate = '<b>' .  $vDate . '</b>';
                    }

                    $attachment = '';
                    if (!empty($row['attachments'])) {
                        $attachment = '<img src="images/icon/msg-attachment.gif" width="18" height="17">';
                    }

                    $vFrom = Modules::_get_doctor_name($base, $row['frompid']);
                    $vSubyek = $row['judul'];
                    $vDate = $dtp->dbtstamp2stringlong($row['create_time']);
                    $vDateshort = $dtp->dbtstamp2string($row['create_time']);
                    $this->_setIsListed($base, $row['meid']);

                    $this->tpl->assignDynamic('row_message', array(
                        'VBGCOLOR'          => $vBgColor,
                        'VMEID'             => $row['meid'],
                        'VCHKNUM'           => $vchkend,
                        'VIMG_MSGSTATUS'    => $imgMsgStatus,
                        'VATTACH'           => $attachment,
                        'VFROM'             => $vFrom,
                        'VSUBYEK'           => $vSubyek,
                        'VDATE'             => $vDate,
                        'VDATE_SHORT'             => $vDateshort
                    ));

                    $this->tpl->parseConcatDynamic('row_message');
                    $vchkend++;
                    $msgCount++;
                }
            }
        }

        if ($msgCount == 0) {
            $this->tpl->assign(array(
                'row_message'   => '',
                'VMSGEMPTY'     => 1,
            ));
        } else {
            $this->tpl->defineDynamicBlock('row_empty');
            $this->tpl->assign(array(
                'row_empty' => '',
                'VMSGEMPTY' => 0
            ));
        }

        $this->tpl->assign(array(
            'SID'       => MYSID,
            'NAVBAR'    => $nav,
            'NO'        => 'No.',
            'VCHKSTART' => $vchkstart,
            'VCHKEND'   => $vchkend,
            'DARI'      => $base->getLang('Dari'),
            'SUBYEK'    => $base->getLang('Subyek'),
            'TANGGAL'   => $base->getLang('Tanggal'),
			'Tidak_ada_pesan'=>$base->getLang('Tidak ada pesan'),
			'Hapus_Pilihan'=>$base->getLang('Hapus Pilihan'),
			'Hapus_ Semua' => $base->getLang('Hapus Semua'),
			'Pesan_ke/dari_Departemen'=>$base->getLang('Pesan ke/dari Departemen'),
			'Anda yakin akan menandai pesan terpilih'=>$base->getLang('Anda yakin akan menandai pesan terpilih'),
			'Anda yakin akan menghapus semua pesan'	=>$base->getLang('Anda yakin akan menghapus semua pesan'),
			'Anda yakin akan menghapus pesan terpilih'=>$base->getLang('Anda yakin akan menghapus pesan terpilih'),
			));

        $base->kcfg['maxnum'] = $org_maxnum;
    }

    // }}}

  function sub_shortlistMessages($base)
  {
    //die ("HUHUYYYY");
    //$base->db->debug=true;
    $tpl = $base->_get_tpl('short_message_list.html');
    $tpl->defineDynamicBlock('row_message');
    $sql = "SELECT * FROM messages WHERE pid ={$_SESSION['userdata']->pid} AND dept IS NULL ORDER BY create_time DESC LIMIT 5";
    $rs = $base->dbquery($sql);
    $dtp = new DateParse;
    if($rs->EOF){
        $tpl->assignDynamic('row_message',array(
            'VMEID'     => '',
            'VSENDER'   => $base->getLang('Tidak ada pesan'),
            'VSUBJECT'  => '',
            'VTGL'      => '',
            'VISI'    => nl2br(str_replace(" "," ",$rs->fields['isi'])),
            'IMAGE'     => $image,
            'SID'       => MYSID,
          ));
          $tpl->parseConcatDynamic('row_message');
    }
    while(!$rs->EOF)
    {
      if($rs->fields['is_read']=='t') $image="msg-read.gif";
      else $image="msg-new.gif";
      $tpl->assignDynamic('row_message',array(
        'VMEID'  => ($rs->fields['meid']),
        'VSENDER'   =>  $this->_get_patient_name($base,$rs->fields['frompid']),
        'VSUBJECT'  => trim($rs->fields['judul']),
        'VTGL'   =>  $dtp->dbtstamp2stringlong($rs->fields['create_time']),
        //'VISI'    => nl2br(str_replace(" "," ",$rs->fields['isi'])),
        'IMAGE'   => $image,
        'SID'   => MYSID,
      ));
      $tpl->parseConcatDynamic('row_message');
      $rs->movenext();
    }

    $this->tpl = $tpl;
  }
  
  function sub_notif_jml($base)
  {
    $tpl = $base->_get_tpl('notif_jml.html');
    $sql = "SELECT COUNT(meid) AS jml FROM messages WHERE pid ={$_SESSION['userdata']->pid} AND is_read='f' AND dept IS NULL ";
    $rs = $base->dbquery($sql);
    if($rs->fields['jml']==0) $jml = "";
    else $jml = "<div>".$rs->fields['jml']."</div>";
    //else $jml = "<div>500</div>";
    //$jml=30;
    $tpl->assign('JML_NOTIF', $jml);
    $this->tpl = $tpl;
  }

    // {{{ sub_createMessage() 

    /**
     * Show the message form.
     *
     * @param object $base An instance of Base object.
     *
     * @access public
     */
    function sub_createMessage(&$base)
    {
        $pidList = $this->get_var('vToPid', array());
        $didList = $this->get_var('vToDid', array());
        $vSubject = $this->get_var('vSubject', '');
        $vBody = isset($_POST['vBody']) ? $_POST['vBody'] : '';
        $vIsNew = $this->get_var('isNew', 0);

        if (!isset($_POST['doAttachmentAdd']) && $vIsNew == 1) {
            unset($_SESSION['msgdata']['attachments']);
        }

        // From is current person in session.
        $vFrom = trim(preg_replace('/\s+/', ' ',
                      $this->_get_doctor_name($base, $_SESSION['userdata']->pid)));

        // Generating person recepient options.
        $vToPid = '';
        foreach ($pidList as $pid) {
            $text = trim(preg_replace('/\s+/', ' ', $this->_get_doctor_name($base, $pid)));
            $vToPid .= sprintf('<option value="%s" selected>%s</option>' . "\n",
                              $pid, $text);
        }

        // Generating departement recepient options.
        $vToDid = '';
        foreach ($didList as $did) {
            switch ($did) {
                case 'allemployes':
                    $text =  $base->getLang('Semua Karyawan');
                    break;
                case 'alldoctors':
                    $text = $base->getLang('Semua Dokter');
                    break;
                default:
                    $text = trim(preg_replace('/\s+/', ' ', $this->_get_dept_name($base, $did)));
                    break;
            }
            $vToDid .= sprintf('<option value="%s" selected>%s</option>' . "\n",
                              $did, $text);
        }

        // Generating attachments options.
        $vAttachments = '';
        if (isset($_SESSION['msgdata']['attachments'])) {
            foreach ($_SESSION['msgdata']['attachments'] as $i => $attachment) {
                $oAttachment = unserialize($attachment);
                $vAttachments .= sprintf('<option value="%d">%s</option>' . "\n",
                                         $i, $oAttachment->getFilename() . ' [' .
                                         round($oAttachment->getSize() / 1000, 2) . ' KB]');
            }
        }

        $this->tpl =& $base->_get_tpl('message_form.html');
        $this->tpl->assign(array(
            'ERRMSG'            => $errmsg,
            'VMOD'              => $base->getLang('messages'),
            'VACT'              => $base->getLang('create'),
			'Hapus_Lampiran'	=> $base->getLang('Hapus Lampiran'),
            'SID'               => MYSID,
            'VNO_MESSAGE'       => '',
            'MESSAGEFORM'       => $base->getLang('TULIS_PESAN'),
            'VISNEW'            => $vIsNew,
            'FROM'              => $base->getLang('Dari'),
            'TO'                => $base->getLang('Untuk'),
            'CC'                => $base->getLang('CC'),
            'SUBJECT'           => $base->getLang('Subyek'),
            'ATTACHMENTS'       => $base->getLang('Lampiran'),
			'Tambah_Lampiran'=>$base->getLang('tambah lampiran'),
			'dari'				=> $base->getLang('dari '),
            'VFROM'             => $vFrom,
            'VTOPID'            => $vToPid,
            'VTODID'            => $vToDid,
            'VSUBJECT'          => $vSubject,
            'VBODY'             => $vBody,
            'VATTACHMENTS'      => $vAttachments,
            'VATTACH_TOTALSIZE' => round($this->_getTotalAttachmentsSize() / 1000000, 2) . ' MB',
            'VATTACH_CACHESIZE' => round($this->_attachmentCacheSize / 1000000, 2) . ' MB',
			'Kirim'=> $base->getLang('Kirim'),
			'Batal'=> $base->getLang('Batal'),
			'Hapus'=> $base->getLang('Hapus'),
			'Tidak_ada_pesan'=>$base->getLang('tidak ada pesan'),
			'Ukuran_file_maksimal1MB'=>$base->getLang('Ukuran file maksimal 1 mb'),
			'Anda yakin akan mengirim pesan tanpa subyek'	=> $base->getLang('Anda yakin akan mengirim pesan tanpa subyek'),
        ));

        if (empty($vAttachments)) {
            $this->tpl->defineDynamicBlock('row_attachments');
            $this->tpl->assign('row_attachments', '');
        }
    }

    // }}} 
    // {{{ sub_browseRecepients()

    /**
     * Show recepients browser.
     *
     * @param object $base An instance of Base object.
     *
     * @access public
     */
    function sub_browseRecipients(&$base)
    {
        $type = $this->get_var('type', 'pid');
        $this->tpl =& $base->_get_tpl('message_browse_recipients.html');
        $this->tpl->defineDynamicBlock(array('row_marathon', 'row_empty', 'row_name'));
        $pattern = $this->get_var('searchPattern', '');
        $grouped = $this->get_var('grouped', '');

        $linkalpha = array();
        if ($type == 'did') {
            $sql = 'SELECT '.
                        'did as id, name_formal as name, ' .
                        'LOWER(TRIM(both name_formal)) AS lowname ' .
                   'FROM '.
                        'department '.
                   'WHERE ' .
                        "dept_type='1' AND is_inactive='f' AND is_del='f' " .
                        (($pattern != '') ? "AND LOWER(name_formal) LIKE LOWER('%%$pattern%%') " : '') .
                        (($grouped != '') ? "AND substring(LOWER(TRIM(both name_formal)) from 1 for 1) = '$grouped' " : '') .
                   'ORDER BY '.
                        'lowname';

            $title = $base->getLang('Nama Departemen');

            // SQL for extract first string.
            $sqlalpha = 'SELECT DISTINCT '.
                            "substring(LOWER(TRIM(both name_formal)) from 1 for 1) AS alpha ".
                        'FROM department '.
                        "WHERE dept_type='1' AND is_inactive='f' AND is_del='f' ".
                        'GROUP BY alpha ' .
                        'ORDER BY alpha';
        } else {
            $loggedPid = $_SESSION['userdata']->pid;
            $sql = 'SELECT DISTINCT ' .
                        '(a.pid) as id, a.name_real, ' .
                        "b.short_id ||' '|| a.name_real ||' '|| ir_code AS name, " .
                        "LOWER(trim(both b.short_id ||' '|| a.name_real ||' '|| b.ir_code)) AS lowname " .
                   'FROM ' .
                        'person a, emp b, web_users c ' .
                   'WHERE ' .
                        "a.pid=b.pid AND a.is_dead='f' AND a.pid != $loggedPid " .
                        'AND a.pid = c.pid ' .
                        (($pattern != '') ? "AND LOWER(name_real) LIKE LOWER('%%$pattern%%') " : '') .
                        (($grouped != '') ? "AND substring(LOWER(TRIM(both b.short_id ||' '|| a.name_real ||' '|| b.ir_code)) from 1 for 1) = '$grouped' " : '') .
                   'ORDER BY '.
                        'lowname';

            $title = $base->getLang('Nama User');

            // SQL for extract first string.
            $sqlalpha = 'SELECT DISTINCT ' .
                            "substring(LOWER(TRIM(both b.short_id ||' '|| a.name_real ||' '|| b.ir_code)) from 1 for 1) AS alpha ".
                        'FROM person a, emp b, web_users c  '.
                        'WHERE ' .
                            "a.pid=b.pid AND a.is_dead='f' AND a.pid != -28 AND " .
                            'a.pid = c.pid ' .
                        'GROUP BY alpha ' .
                        'ORDER BY alpha';
        }

        // Build navigation by alphabetic.
        $resalpha = $base->dbQuery($sqlalpha);
        while ($row = $resalpha->fetchRow()) {
            $linkalpha[] = sprintf('<a href="?mod=messages_popup&'.
                                        'cmd=browseRecipients&type=%s&grouped=%s&%s">'.
                                   '<font color="blue">%s</font>'.
                                   '</a>',
                                   $type, $row['alpha'], MYSID, strtoupper($row['alpha']));
        }
        $alphanav = implode("\n | \n", $linkalpha);

        // Build navigation page links.
        $navbar = new TeraNavBar($base);
        $res = $navbar->Execute($sql, $base->kcfg['maxnum'], $base->kcfg['maxnum']);
        $links = $navbar->getLinks('all', 'on');
        $nav = '';

        $vchkstart = $vchkend = 0;
        if (!$res->EOF) {
            $this->tpl->assign('row_empty', '');
            foreach ($links as $link) {
                $nav .= $link . '&nbsp;&nbsp;';
            }

            $no = 1 + ($base->kcfg['maxnum'] * ((int)$this->get_var('row', 0)));

            while($row = $res->fetchRow()) {
                $this->tpl->assignDynamic('row_name', array(
                    'VID'       => $row['id'],
                    'VCHKNUM'   => $vchkend,
                    'VNAME'     => trim($row['name'])
                ));

                $this->tpl->parseConcatDynamic('row_name');
                $vchkend++;
            }
        } else {
            $this->tpl->assign('row_name', '');
        }

        if ($type == 'pid') {
            $this->tpl->assign('row_marathon', '');
        } else {
            $this->tpl->assignDynamic('row_marathon', array(
                'VALL_EMPLOYES' => $base->getLang('Semua Karyawan'),
                'VALL_DOCTORS'  => $base->getLang('Semua Dokter')
            ));
            $this->tpl->parseConcatDynamic('row_marathon');
        }

        $this->tpl->assign(array(
            'SID'               => MYSID,
            'ALPHANAV'          => $alphanav,
            'SEARCH_CAPTION'    => $type == 'did' ? $base->getLang('Nama Departemen') : $base->getLang('Nama User'),
            'NAVBAR'            => $nav,
            'VTITLE'            => $title,
            'VCHKSTART'         => $vchkstart,
            'VCHKEND'           => $vchkend,
            'VTYPE'             => $type,
			'Tutup'				=> $base->getLang('Tutup'),
			'Cari'				=> $base->getLang('Cari'),
        ));
    }
	
	function sub_readMessageall(&$base)
    {
        $meid = $this->get_var('meid', null);
        $this->tpl =& $base->_get_tpl('message_view_all.html');

        if ($meid === null) {
            $this->tpl->defineDynamicBlock('table_message');
            $this->tpl->assign(array(
                'VNO_MESSAGE'   => '<img src="images/warn2.gif" width="16" height="16" border="0" align="absmiddle" />&nbsp;<strong><font color="#FF0000">Pesan tidak ditemukan</font></strong>',
                'table_message' => ''
            ));
            return;
        }

        $sql = "SELECT * FROM messages WHERE meid = $meid";
        $res = $base->dbQuery($sql);

        if ($res->EOF) {
            $this->tpl->defineDynamicBlock('table_message');
            $this->tpl->assign(array(
                'VNO_MESSAGE'   => '<img src="images/warn2.gif" width="16" height="16" border="0" align="absmiddle" />&nbsp;<strong><font color="#FF0000">Pesan tidak ditemukan</font></strong>',
                'table_message' => ''
            ));
            return;
        }

        if (!empty($res->fields['pid'])) {
            $vTo = $this->_get_doctor_name($base, $res->fields['pid']);
        } else {
            $depts = explode(';', $res->fields['dept']);
            $vTo = !empty($depts) ? "<ol>\n" : '';
            $marathonEmp = false;
            $marathonDoc = false;
            foreach ($depts as $dept) {
                if (trim($dept) == '') {
                    continue;
                }

                switch (substr(trim($dept), 0, 1)) {
                    case $this->_marathonMsgEmpMark:
                        if ($marathonEmp) {
                            continue 2;
                        }
                        $text = 'Semua Karyawan';
                        $marathonEmp = true;
                        break;
                    case $this->_marathonMsgDocMark:
                        if ($marathonDoc) {
                            continue 2;
                        }
                        $text = 'Semua Dokter';
                        $marathonDoc = true;
                        break;
                    default:
                        $text = $this->_get_dept_name($base, $dept);
                        break;
                }

                $vTo .= '<li>' . $text . "</li>\n";
            }
            $vTo .= !empty($vTo) ? "</ol>\n" : '';
        }

        $vAttachments = '';
        if (!empty($res->fields['attachments'])) {
            $attachments = unserialize($res->fields['attachments']);
            $vAttachments .= "<ol>\n";
            foreach ($attachments as $i => $attachment) {
                $oAttach = unserialize($attachment);
                $vAttachments .= sprintf(
                    "<li>( %s (%s KB)\n" .
                    ' - <a href="%s"> Download </a>' .
                    ' )</li>'. "\n",
                    $oAttach->getFilename(),
                    round($oAttach->getSize() / 1000, 2),
                    "?mod=messages&cmd=downloadAttachment&meid=$meid&num=$i&" . MYSID
                 );
            }
            $vAttachments .= "</ol>\n";
        }

        $this->tpl->assign(array(
            'VMEID'         => $meid,
            'SID'           => MYSID,
            'VNO_MESSAGE'   => '',
            'MESSAGEVIEW'   => $base->getLang('Baca Pesan'),
            'FROM'          => $base->getLang('Dari'),
            'TO'            => $base->getLang('Untuk'),
            'SUBJECT'       => $base->getLang('Subyek'),
            'ATTACHMENTS'   => $base->getLang('Lampiran'),
            'VFROM'         => $this->_get_doctor_name($base, $res->fields['frompid']),
            'VTO'           => $vTo,
            'VSUBJECT'      => htmlspecialchars($res->fields['judul']),
            'VATTACHMENTS'  => $vAttachments,
            'VBODY'         => nl2br(str_replace(' ', '&nbsp;', htmlspecialchars($res->fields['isi'])))
        ));
    }

    // }}}
    // {{{ sub_readMessage()

    /**
     * Show the message for read.
     *
     * @param object $base An instance of Base object.
     *
     * @access public
     */
    function sub_readMessage(&$base)
    {
        $meid = $this->get_var('meid', null);
        $this->tpl =& $base->_get_tpl('message_view.html');

        if ($meid === null) {
            $this->tpl->defineDynamicBlock('table_message');
            $this->tpl->assign(array(
                'VNO_MESSAGE'   => '<img src="images/warn2.gif" width="16" height="16" border="0" align="absmiddle" />&nbsp;<strong><font color="#FF0000">'.$base->getLang('Pesan tidak ditemukan').'</font></strong>',
                'table_message' => ''
            ));
            return;
        }

        $sql = "SELECT * FROM messages WHERE meid = $meid";
        $res = $base->dbQuery($sql);

        if ($res->EOF) {
            $this->tpl->defineDynamicBlock('table_message');
            $this->tpl->assign(array(
                'VNO_MESSAGE'   => '<img src="images/warn2.gif" width="16" height="16" border="0" align="absmiddle" />&nbsp;<strong><font color="#FF0000">'.$base->getLang('Pesan tidak ditemukan').'</font></strong>',
                'table_message' => ''
            ));
            return;
        }

        if (!empty($res->fields['pid'])) {
            $vTo = $this->_get_doctor_name($base, $res->fields['pid']);
        } else {
            $depts = explode(';', $res->fields['dept']);
            $vTo = !empty($depts) ? "<ol>\n" : '';
            $marathonEmp = false;
            $marathonDoc = false;
            foreach ($depts as $dept) {
                if (trim($dept) == '') {
                    continue;
                }

                switch (substr(trim($dept), 0, 1)) {
                    case $this->_marathonMsgEmpMark:
                        if ($marathonEmp) {
                            continue 2;
                        }
                        $text = 'Semua Karyawan';
                        $marathonEmp = true;
                        break;
                    case $this->_marathonMsgDocMark:
                        if ($marathonDoc) {
                            continue 2;
                        }
                        $text = 'Semua Dokter';
                        $marathonDoc = true;
                        break;
                    default:
                        $text = $this->_get_dept_name($base, $dept);
                        break;
                }

                $vTo .= '<li>' . $text . "</li>\n";
            }
            $vTo .= !empty($vTo) ? "</ol>\n" : '';
        }

        $vAttachments = '';
        if (!empty($res->fields['attachments'])) {
            $attachments = unserialize($res->fields['attachments']);
            $vAttachments .= "<ol>\n";
            foreach ($attachments as $i => $attachment) {
                $oAttach = unserialize($attachment);
                $vAttachments .= sprintf(
                    "<li>( %s (%s KB)\n" .
                    ' - <a href="%s">Download</a>' .
                    ' )</li>'. "\n",
                    $oAttach->getFilename(),
                    round($oAttach->getSize() / 1000, 2),
                    "?mod=messages&cmd=downloadAttachment&meid=$meid&num=$i&" . MYSID
                 );
            }
            $vAttachments .= "</ol>\n";
        }

        $this->tpl->assign(array(
            'VMEID'         => $meid,
            'SID'           => MYSID,
            'VNO_MESSAGE'   => '',
            'MESSAGEVIEW'   => $base->getLang('Baca Pesan'),
            'FROM'          => $base->getLang('Dari'),
            'TO'            => $base->getLang('Untuk'),
            'SUBJECT'       => $base->getLang('Subyek'),
            'ATTACHMENTS'   => $base->getLang('Lampiran'),
			'Balas'			=> $base->getLang('Balas'),
			'Hapus'			=> $base->getLang('Hapus'),
			'Selesai'		=> $base->getLang('Selesai '),
			'Anda yakin akan menghapus pesan ini'	=> $base->getLang('Anda yakin akan menghapus pesan ini'),
            'VFROM'         => $this->_get_doctor_name($base, $res->fields['frompid']),
            'VTO'           => $vTo,
            'VSUBJECT'      => htmlspecialchars($res->fields['judul']),
            'VATTACHMENTS'  => $vAttachments,
            'VBODY'         => nl2br(str_replace(' ', '&nbsp;', htmlspecialchars($res->fields['isi'])))
        ));
    }

    // }}}
    // {{{ sub_openAttachment()

    /**
     * Open the message attachment.
     *
     * @param object $base An instance of Base object.
     *
     * @access public
     */
    function sub_openAttachment(&$base)
    {
        $meid = $this->get_var('meid', null);
        $num = $this->get_var('num', null);

        $attachment =& $this->_getAttachment($base, $meid, $num);
        if (is_object($attachment) && is_a($attachment, 'message_attachment')) {
            header('Content-Type: '. $attachment->getType);
            print $attachment->getContents();
        }
        exit;
    }

    // }}}
    // {{{ sub_downloadAttachment()

    /**
     * Download the message attachment.
     *
     * @param object $base An instance of Base object.
     *
     * @access public
     */
    function sub_downloadAttachment(&$base)
    {
        $meid = $this->get_var('meid', null);
        $num = $this->get_var('num', null);
        $zipped = $this->get_var('zipped', 0);

        $attachment =& $this->_getAttachment($base, $meid, $num);
        if (is_object($attachment) && is_a($attachment, 'message_attachment')) {
            $browser = $this->getBrowser();

            header('Content-Type: application/force-download');
            header('Content-Length: ' . $attachment->getSize());
            header('Content-Disposition: attachment; filename="'. $attachment->getFilename() . '"');
            if ($browser['agent'] == 'IE') {
                //header('Content-Disposition: inline; filename="' . $filename . '"');
                header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
                header('Pragma: public');
            } else {
                header('Pragma: no-cache');
            }
            header("Content-Transfer-Encoding: binary");
            header("Connection: close");

            print $attachment->getContents();
            exit;
        }
    }

    // }}}
    // {{{ sub_replyMessage()

    /**
     * Show the reply message form.
     *
     * @param object $base An instance of Base object.
     *
     * @access public
     */
    function sub_replyMessage(&$base)
    {
        $meid = $this->get_var('meid', null);
        $this->tpl =& $base->_get_tpl('message_form.html');
        $this->tpl->defineDynamicBlock('row_attachments');

        if (empty($_SESSION['messagedata']['attachments'])) {
            $this->tpl->assign('row_attachments', '');
        }

        if ($meid === null) {
            $this->tpl->defineDynamicBlock('table_message');
            $this->tpl->assign(array(
                'VNO_MESSAGE'   => '<img src="images/warn2.gif" width="16" height="16" border="0" align="absmiddle" />&nbsp;<strong><font color="#FF0000">'.$base->getLang('Pesan tidak ditemukan').'</font></strong>',
                'table_message' => ''
            ));
            return;
        }

        $sql = "SELECT * FROM messages WHERE meid = $meid";
        $res = $base->dbQuery($sql);

        if ($res->EOF) {
            $this->tpl->defineDynamicBlock('table_message');
            $this->tpl->assign(array(
                'VNO_MESSAGE'   => '<img src="images/warn2.gif" width="16" height="16" border="0" align="absmiddle" />&nbsp;<strong><font color="#FF0000">'.$base->getLang('Pesan tidak ditemukan').'</font></strong>',
                'table_message' => ''
            ));
            return;
        }

        $from = preg_replace('/\s+/', ' ', $this->_get_doctor_name($base, $_SESSION['userdata']->pid));
        $toPid = '';
        $toDid = '';
        $vDidList = null;
        $vPidList = null;
        $vTo = '';

        if ($res->fields['frompid'] == $_SESSION['userdata']->pid) {
            print('<script language="javascript">' .
                    "if (!confirm('".$base->getLang('Anda akan membalas pesan anda sendiri, teruskan?')."')) {" .
                       "window.location.replace('?mod=messages_read&meid=$meid&act=read&" . MYSID ."');".
                    '}'.
                  '</script>');
        }

        $vPidList = $res->fields['frompid'];
        $user = preg_replace('/\s+/', ' ', $this->_get_doctor_name($base, $res->fields['frompid']));
        $toPid = sprintf('<option value="%d" selected>%s</option>',
                         $res->fields['frompid'], $user);
        $vTo .= trim($user);

        if (!empty($res->fields['dept'])) {
            $vDidList = $res->fields['dept'];
            $depts = explode(';', $res->fields['dept']);
            $vTo .= ';';
            foreach ($depts as $dept) {
                if (trim($dept) == '') {
                    continue;
                }

                switch (substr(trim($dept), 0, 1)) {
                    case $this->_marathonMsgEmpMark:
                    case $this->_marathonMsgDocMark:
                        // Ignore marathon messages.
                        continue 2;
                        break;
                    default:
                        $text = $this->_get_dept_name($base, $dept);
                        break;
                }

                $toDid .= sprintf('<option value="%d" selected>%s</option>',
                                  $dept, $text);
                $vTo .= $text . ';';
            }
        }

        $dtp = new DateParse;

        $body = "\n\n";
        $body .= ''.$base->getLang('Pada ').' ' . $dtp->dbtstamp2stringlong($res->fields['create_time']) .
                 ', ' . $vTo . " ".$base->getLang('menulis').":\n";
        $lines = explode("\n", $res->fields['isi']);
        foreach ($lines as $line) {
            $body .= '&gt; ' . $line ."\n";
        }

        if (substr($res->fields['judul'], 0, 4) !== 'Re: ') {
            $judul = 'Re: '. $res->fields['judul'];
        } else {
            $judul = $res->fields['judul'];
        }

        $this->tpl->assign(array(
            'ERRMSG'        => '',
            'VMOD'          => $base->getLang('messages'),
            'VACT'          => $base->getLang('reply'),
            'VMEID'         => $meid,
            'SID'           => MYSID,
            'VISNEW'        => 1,
            'VNO_MESSAGE'   => '',
            'MESSAGEFORM'   => $base->getLang('Balas Pesan'),
            'FROM'          => $base->getLang('Dari'),
            'TO'            => $base->getLang('Untuk'),
            'SUBJECT'       => $base->getLang('Subyek'),
            'ATTACHMENTS'   => $base->getLang('Lampiran'),
			'Hapus'			=> $base->getLang('Hapus'),
			'Ukuran_file_maksimal1MB'	=> $base->getLang('Ukuran file maksimal 1 MB'),
			'Tambah_Lampiran'			=> $base->getLang('Tambah Lampiran'),
			'Kirim'			=> $base->getLang('Kirim'),
			'Batal'			=> $base->getLang('Batal'),
			'Hapus_Lampiran'=> $base->getLang('Hapus Lampiran'),
            'VFROM'         => $from,
            'VTOPID'        => $toPid,
            'VTODID'        => $toDid,
            'VSUBJECT'      => htmlspecialchars($judul),
            'VLAMPIRAN'     => '',
            'VBODY'         => $body
        ));
    }

    // }}}
    // {{{ sub_sendMessage()

    /**
     * Send a message to recepient(s).
     *
     * @param object $base An instance of Base object.
     *
     * @access public
     */
    function sub_sendMessage(&$base)
    {
        $attachments = null;
        if (isset($_SESSION['msgdata']['attachments'])) {
            $attachments = serialize($_SESSION['msgdata']['attachments']);
            unset($_SESSION['msgdata']['attachments']);
        }

        $pidList = $this->get_var('vToPid', array());
        $didList = $this->get_var('vToDid', array());
        $subject = $this->get_var('vSubject', '');
        $body = $this->get_var('vBody', '');
        //die($this->get_var('vToPid'));
        //die();

        // {{{ Marathon message handling
        /**
         * Now handling for marathon message.
         * Fetch all pid from table, and insert it into pid list array
         * if necessary.
         */

        $toAllEmployes = $toAllDoctors = false;
        if (($key = array_search('allemployes', $didList)) !== false)
        {
            $toAllEmployes = true;
            unset($didList[$key]);

            // Get all list of pid for all employes.
            $sql = 'SELECT a.pid FROM person a, web_users b ' .
                   'WHERE ' .
                        "a.is_emp = 't' AND a.is_doctor = 'f' AND " .
                        "a.is_nurse = 'f' AND a.is_dead='f' AND " .
                        "b.is_admin = 'f' AND a.pid = b.pid";

            $res = $base->dbQuery($sql);
            while($row = $res->fetchRow()) {
                if (array_search($row['pid'], $didList) !== false) {
                    continue;
                }
                $didList[] = $this->_marathonMsgEmpMark . $row['pid'];
            }
        }

        if (($key = array_search('alldoctors', $didList)) !== false)
        {
            $toAllDoctors = true;
            unset($didList[$key]);

            // Get list of pid for all doctors.
            $sql = 'SELECT a.pid FROM person a, web_users b ' .
                   'WHERE '.
                        "a.is_doctor = 't' AND a.is_dead='f' AND " .
                        'a.pid = b.pid';

            $res = $base->dbQuery($sql);
            while($row = $res->fetchRow()) {
                if (array_search($row['pid'], $didList) !== false) {
                    continue;
                }
                $didList[] = $this->_marathonMsgDocMark . $row['pid'];
            }
        }

        // }}}

        // {{{ Own send restricted mode.

        // Remove current logged in user pid.

        /*
        if (($key = array_search($_SESSION['userdata']->pid, $pidList)) !== false) {
            unset($pidList[$key]);
        }

        if (($key = array_search($_SESSION['userdata']->pid, $didList)) !== false) {
            unset($didList[$key]);
        }
        */

        // }}}

        $this->_insertMessage($base, $pidList, $didList, $subject,
                              $body, $attachments);
    }

    // }}}
    // {{{ sub_deleteMessage()

    /**
     * Delete the message(s)
     *
     * @param object $base An instance of Base object.
     *
     * @access public
     */
    function sub_deleteMessage(&$base)
    {
        $this->_deleteMessages($base, $this->get_var('meid', null));
        $this->sub_listMessages($base);
    }

    // }}}
    // {{{ sub_deleteAllMessages()

    /**
     * Delete all messages for current logged in user.
     *
     * @param object $base An instance of Base object.
     *
     * @access public
     */
    function sub_deleteAllMessages(&$base)
    {
        $pid = $_SESSION['userdata']->pid;
        $sql = "DELETE FROM messages WHERE pid = $pid AND dept IS NULL";
        $base->dbQuery($sql);

        $sql = 'SELECT meid ' .
               'FROM messages '.
               'WHERE '.
                    'dept IS NOT NULL AND '.
                    "(dept_data_deleted NOT LIKE '%;$pid;%' OR ".
                    'dept_data_deleted IS NULL)';

        $res = $base->dbQuery($sql);
        while($row = $res->fetchRow()) {
            $this->_deleteDeptMessage($base, $row['meid']);
        }

        $this->sub_listMessages($base);
    }

    // }}}
    // {{{ getBrowser()

    /**
     * Get specified user browser.
     *
     * @return array An assoc array contains 'agent' and 'version'.
     * @access public
     */
    function getBrowser()
    {
        if (preg_match('@Opera(/| )([0-9].[0-9]{1,2})@',
            $_SERVER['HTTP_USER_AGENT'], $log_version))
        {
            $version = $log_version[2];
            $agent = 'OPERA';
        } else if (preg_match('@MSIE ([0-9].[0-9]{1,2})@',
                   $_SERVER['HTTP_USER_AGENT'], $log_version)) {
            $version = $log_version[1];
            $agent = 'IE';
        } else if (preg_match('@OmniWeb/([0-9].[0-9]{1,2})@',
                   $_SERVER['HTTP_USER_AGENT'], $log_version))
        {
            $version = $log_version[1];
            $agent = 'OMNIWEB';
        } else if (preg_match('@(Konqueror/)(.*)(;)@',
                   $_SERVER['HTTP_USER_AGENT'], $log_version)) {
            $version = $log_version[2];
            $agent = 'KONQUEROR';
        } else if (preg_match('@Mozilla/([0-9].[0-9]{1,2})@',
                   $_SERVER['HTTP_USER_AGENT'], $log_version)
                   && preg_match('@Safari/([0-9]*)@',
                   $_SERVER['HTTP_USER_AGENT'], $log_version2))
        {
            $version = $log_version[1] . '.' . $log_version2[1];
            $agent = 'SAFARI';
        } else if (preg_match('@Mozilla/([0-9].[0-9]{1,2})@',
                   $_SERVER['HTTP_USER_AGENT'], $log_version)) {
            $version = $log_version[1];
            $agent = 'MOZILLA';
        } else {
            $version =  0;
            $agent = 'OTHER';
        }

        return array(
            'agent'     => $agent,
            'version'   => $version
        );
    }

    // }}}
    // {{{ _setDebug()

    /**
     * Set this object to ebug mode.
     *
     * @param object $base An instance of Base object.
     *
     * @access private
     */
    function _setDebug(&$base)
    {
        $base->kcfg['soft_error'] = true;
        $base->db->debug = true;
    }

    // }}}
    // {{{ _isDeptMessage()

    /**
     * Find out the whether messages is the department message or private.
     *
     * @param object $base An instance of Base object.
     * @param int $meid Message ID.
     *
     * @return bool TRUE if message is the department message, otherwise FALSE.
     * @access private
     */
    function _isDeptMessage(&$base, $meid)
    {
        if (empty($meid)) {
            return false;
        }

        $meid = (int) $meid;
        $sql = "SELECT dept FROM messages WHERE meid = $meid";
        $dept = $base->dbGetOne($sql);
        if (!empty($dept)) {
            return true;
        }
        return false;
    }

    // }}}
    // {{{ _insertMessage()

    /**
     * Insert the message(s) to database table.
     *
     * @param object $base An instance of Base object.
     * @param array $pidList List of recepients person id.
     * @param array $didList List of recepients department id.
     * @param string $subject Message subject.
     * @param string $body Message body.
     * @param array $attachments Message attachments.
     *
     * @access private
     */
    function _insertMessage(&$base, $pidList, $didList, $subject,
                            $body, $attachments)
    {
      //$base->db->debug=true;
        $records['judul'] = $subject;
        $records['isi'] = $body;
        $records['create_id'] = $records['frompid'] = 
        $records['modify_id'] = $_SESSION['userdata']->pid;
//print_r($pidList);
      //die($pidList);
      $pidList=array(1,2);
        $res = $base->dbQuery('SELECT * FROM messages where 1=2');

        if (!empty($attachments)) {
            $records['attachments'] = $attachments;
        }

        if (!empty($pidList)) {
            foreach ($pidList as $pid) {
                $records['pid'] = $pid;
                $sql = $base->db->GetInsertSQL($res, $records);
                $base->dbQuery($sql);
            }
        }

        if (!empty($didList)) {
            $records['dept'] = ';' . implode(';', $didList) . ';';
            $sql = $base->db->GetInsertSQL($res, $records);
            $base->dbQuery($sql);
        }
    }

    // }}}
    // {{{ _deleteMessages()

    /**
     * Delete single or multiple messages.
     *
     * @param object $base An instance of Base object.
     * @param int $meid Message ID.
     *
     * @access private
     */
    function _deleteMessages(&$base, $meid)
    {
        $sql = '';
		
        if (is_array($meid)) {
            $meids = array();
            foreach ($meid as $i => $id) {
                if ($this->_isDeptMessage($base, $id)) {
                    $this->_deleteDeptMessage($base, $id);
                    continue;
                }

                $meids[] = "meid = $id";
            }
            $sql = implode(' OR ', $meids);
			//die($sql);
        } elseif (!empty($meid)) {
            if ($this->_isDeptMessage($base, $meid)) {
                $this->_deleteDeptMessage($base, $meid);
            } else {
                $meid = (int) $meid;
                $sql .= "meid = $meid";
            }
        }

        
        if (!empty($sql)) {
            $sql = 'DELETE FROM messages WHERE ' . $sql;
            $base->dbQuery($sql);
        }
    }

    // }}}
    // {{{ _getDeptMessageDataRead()

    /**
     * Get dept_data_read value for specified message id.
     *
     * @param object &$base An instance of Base object.
     * @param int $meid Message ID.
     *
     * @return string|bool Value of dept_data_read column or FALSE if message id
     *                     not found.
     * @access private
     */
    function _getDeptMessageDataRead(&$base, $meid)
    {
        $meid = (int) $meid;
        if ($this->_isDeptMessage($base, $meid)) {
            $pid = $_SESSION['userdata']->pid;
            $res = $base->dbQuery('SELECT dept_data_read ' .
                                  'FROM messages ' .
                                  "WHERE meid = $meid");

            if (isset($res->fields['dept_data_read'])) {
                return $res->fields['dept_data_read'];
            }
        }
        return false;
    }

    // }}}
    // {{{ _isDeptMessageRead()

    /**
     * Find out the whether a department message is read.
     *
     * @param object $base An instance of Base object.
     * @param int $meid Message ID.
     *
     * @return bool TRUE if the message was read or FALSE if unread.
     * @access private
     */
    function _isDeptMessageRead(&$base, $meid)
    {
        $meid = (int) $meid;
        if ($this->_isDeptMessage($base, $meid)) {
            $pid = $_SESSION['userdata']->pid;
            $res = $base->dbQuery('SELECT dept_data_read ' .
                                  'FROM messages ' .
                                  "WHERE meid = $meid AND " .
                                  "dept_data_read LIKE '%;$pid;%'");
            
            if (!$res->EOF) {
                return true;
            }
        }
        return false;
    }

    // }}}
    // {{{ _setIsRead()

    /**
     * Mark the message to read status.
     *
     * @param object $base An instance of Base object.
     * @param int $meid Message ID.
     *
     * @access private
     */
    function _setIsRead(&$base, $meid)
    {
		//$base->db->debug=true;
        $meid = (int) $meid;
        if ($this->_isDeptMessage($base, $meid) &&
            !$this->_isDeptMessageRead($base, $meid))
        {
                $data_read = $this->_getDeptMessageDataRead($base, $meid);
                if (empty($data_read)) {
                    $data_read = ';';
                }

                $data_read .= $_SESSION['userdata']->pid . ';';
                $base->dbQuery('UPDATE messages ' .
                               "SET dept_data_read = '$data_read' " .
                               "WHERE meid = $meid");
        } else {
            $is_read = 't';
            $base->dbQuery('UPDATE messages ' .
                           "SET is_read = '$is_read' " .
                           "WHERE meid = $meid");
        }
    }

    // }}}
    // {{{ _markMessagesRead()

    /**
     * Mark the messageas as read.
     *
     * @param object $base An instance of Base object.
     * @param array $meids List of message id.
     *
     * @access private
     */
    function _markMessagesRead(&$base, $meids)
    {
        if (is_array($meids)) {
            foreach ($meids as $i => $id) {
                $this->_setIsRead($base, $id);
            }
        }
    }

    // }}}
    // {{{ _getDeptMessageDataReplied()

    /**
     * Get dept_data_replied column value for specified message.
     *
     * @param object $base An instance of Base object.
     * @param int $meid Message ID.
     *
     * @return string|bool Value of the column or FALSE if message not found.
     * @access private
     */
    function _getDeptMessageDataReplied(&$base, $meid)
    {
        $meid = (int) $meid;
        if ($this->_isDeptMessage($base, $meid)) {
            $pid = $_SESSION['userdata']->pid;
            $res = $base->dbQuery('SELECT dept_data_replied ' .
                                  'FROM messages ' .
                                  "WHERE meid = $meid");

            if (isset($res->fields['dept_data_replied'])) {
                return $res->fields['dept_data_replied'];
            }
        }
        return false;
    }

    // }}}
    // {{{ _isDeptMessageReplied()

    /**
     * Find out the whether message was replied or not.
     *
     * @param object $base An instance of Base object.
     * @param int $meid Message ID.
     *
     * @return bool TRUE if replied, otherwise FALSE.
     * @access private
     */
    function _isDeptMessageReplied(&$base, $meid)
    {
        $meid = (int) $meid;
        if ($this->_isDeptMessage($base, $meid)) {
            $pid = $_SESSION['userdata']->pid;
            $res = $base->dbQuery('SELECT dept_data_read ' .
                                  'FROM messages ' .
                                  "WHERE meid = $meid AND " .
                                  "dept_data_replied LIKE '%;$pid;%'");
            
            if (!$res->EOF) {
                return true;
            }
        }
        return false;
    }

    // }}}
    // {{{ _setIsReplied()

    /**
     * Mark the message as replied message.
     *
     * @param object $base An instance of Base object.
     * @param int $meid Message ID.
     *
     * @access private
     */
    function _setIsReplied(&$base, $meid)
    {
        $meid = (int) $meid;
        if ($this->_isDeptMessage($base, $meid) &&
            !$this->_isDeptMessageReplied($base, $meid))
        {
            $data_replied = $this->_getDeptMessageDataReplied($base, $meid);
            if (empty($data_replied)) {
                $data_replied = ';';
            }

                $data_replied .= $_SESSION['userdata']->pid . ';';
                $base->dbQuery('UPDATE messages ' .
                               "SET dept_data_replied = '$data_replied' ".
                               "WHERE meid = $meid");
        } elseif (!$this->_isDeptMessage($base, $meid)) {
            $is_replied = 't';
            $base->dbQuery('UPDATE messages ' .
                           "SET is_replied = '$is_replied' ".
                           "WHERE meid = $meid");
        }
    }

    // }}}
    // {{{ _getDeptMessageDataDeleted()

    /**
     * Get dept_data_deleted column value for specified message.
     *
     * @param object $base An instance of Base object.
     * @param int $meid Message ID.
     *
     * @return string|bool Value of the column or FALSE if message not found.
     * @access private
     */
    function _getDeptMessageDataDeleted(&$base, $meid)
    {
        $meid = (int) $meid;
        if ($this->_isDeptMessage($base, $meid)) {
            $pid = $_SESSION['userdata']->pid;
            $res = $base->dbQuery('SELECT dept_data_deleted ' .
                                  'FROM messages ' .
                                  "WHERE meid = $meid");

            if (isset($res->fields['dept_data_deleted'])) {
                return $res->fields['dept_data_deleted'];
            }
        }
        return false;
    }

    // }}}
    // {{{ _isDeptMessageDeleted()

    /**
     * Find out the message was deleted message or not.
     *
     * @param object $base An instance of Base object.
     * @param int $meid Message ID.
     *
     * @return bool TRUE if the message was replied, otherwise FALSE.
     * @access private
     */
    function _isDeptMessageDeleted(&$base, $meid)
    {
        $meid = (int) $meid;
        if ($this->_isDeptMessage($base, $meid)) {
            $pid = $_SESSION['userdata']->pid;
            $res = $base->dbQuery('SELECT dept_data_deleted ' .
                                  'FROM messages ' .
                                  "WHERE meid = $meid AND " .
                                  "dept_data_deleted LIKE '%;$pid;%'");
            
            if (!$res->EOF) {
                return true;
            }
        }
        return false;
    }

    // }}}
    // {{{ _deleteDeptMessage()

    /**
     * Delete a department message.
     * This special function for deleting message, specified for department
     * message only. The message is not deleting from database table, but
     * just set with some flag. There other problem with this logic, that is
     * space, the space might be big and bigger.
     *
     * @param object $base An instance of Base object.
     * @param int $meid Message ID.
     *
     * @access private
     */
    function _deleteDeptMessage(&$base, $meid)
    {
        $meid = (int) $meid;
        if ($this->_isDeptMessage($base, $meid) &&
            !$this->_isDeptMessageDeleted($base, $meid))
        {
            $data_deleted = $this->_getDeptMessageDataDeleted($base, $meid);
            if (empty($data_deleted)) {
                $data_deleted = ';';
            }

                $data_deleted .= $_SESSION['userdata']->pid . ';';
                $base->dbQuery('UPDATE messages ' .
                               "SET dept_data_deleted = '$data_deleted' " .
                               "WHERE meid = $meid");
        }
    }

    // }}}
    // {{{ _getAttachment()

    /**
     * Get the attachment object instance for specified message id an number.
     *
     * @param object $base An instance of Base object.
     * @param int $meid Message ID.
     * @param int $num Number of attachment.
     *
     * @access private
     */
    function &_getAttachment(&$base, $meid, $num)
    {
        if ($meid !== null && $num !== null) {
            $meid = (int) $meid;
            $attachments = $base->dbGetOne("SELECT attachments FROM messages WHERE meid = $meid");

            if (!empty($attachments)) {
                $attachments = unserialize($attachments);

                if (isset($attachments[$num])) {
                    $attachment = unserialize($attachments[$num]);
                    return $attachment;
                }
            }
        }
        return false;
    }

    // }}}
    // {{{ _getTotalAttachmentsSize()

    /**
     * Get all total size of attachments.
     *
     * @return float Total size.
     * @access private
     */
    function _getTotalAttachmentsSize()
    {
        $total = 0;
        if (isset($_SESSION['msgdata']['attachments'])) {
            foreach ($_SESSION['msgdata']['attachments'] as $attachment) {
                $vAttach = unserialize($attachment);
                $total += $vAttach->getSize();
            }
        }
        return $total;
    }

    // }}}
    // {{{ _addAttachment()

    /**
     * Add attachment into the message.
     *
     * @param object $base An instance of Base object.
     *
     * @access private
     */
    function _addAttachment(&$base)
    {
        $vIsNew = $this->get_var('isNew', 0);
        if ($vIsNew == 1) {
            unset($_SESSION['msgdata']['attachments']);
        }

        $msgAttach = new message_attachment;
        $msgAttach->upload($base, 'vAttachmentFile');

        /*
        if (!isset($_SESSION['msgdata']['attachments']) ||
            $this->get_var('isNew', 0) == 1)
        {
            $_SESSION['msgdata']['attachments'] = array();
        }
        */

        $errmsg = '';
        if ($msgAttach->isUploaded()) {
            $total = $this->_getTotalAttachmentsSize() + $msgAttach->getSize();
            if ($total > $this->_attachmentCacheSize) {
                $errmsg = ''.$base->getLang('Ruang untuk lampiran tidak mencukupi').'';
            } else {
                $_SESSION['msgdata']['attachments'][] = serialize($msgAttach);
            }
        } else {
            $errmsg = $msgAttach->getUploadErrMsg();
        }

        $this->sub_createMessage($base);
        $this->tpl->assign(array(
            'VISNEW'            => 0,
            'ERRMSG'            => $errmsg,
        ));
    }

    // }}}
    // {{{ _removeAttachment()

    /**
     * Remove attachment from the message.
     *
     * @param object $base An instance of Base object.
     *
     * @access private
     */
    function _removeAttachment(&$base)
    {
        $msgAttach = new message_attachment;
        $msgAttach->upload($base, 'vAttachmentFile');

        $vAttachments = $this->get_var('vAttachments', array());
        if (isset($_SESSION['msgdata']['attachments'])) {
            foreach ($vAttachments as $num) {
                if (isset($_SESSION['msgdata']['attachments'][$num])) {
                    unset($_SESSION['msgdata']['attachments'][$num]);
                }
            }
        }

        $this->sub_createMessage($base);
        $this->tpl->assign('VISNEW', 0);
    }

    // }}}
    // {{{ _getDeptMessageDataListed()

    /**
     * Get dept_data_listed value for specified message id.
     *
     * @param object &$base An instance of Base object.
     * @param int $meid Message ID.
     *
     * @return string|bool Value of dept_data_read column or FALSE if message id
     *                     not found.
     * @access private
     */
    function _getDeptMessageDataListed(&$base, $meid)
    {
        $meid = (int) $meid;
        if ($this->_isDeptMessage($base, $meid)) {
            $pid = $_SESSION['userdata']->pid;
            $res = $base->dbQuery('SELECT dept_data_listed ' .
                                  'FROM messages ' .
                                  "WHERE meid = $meid");

            if (isset($res->fields['dept_data_listed'])) {
                return $res->fields['dept_data_listed'];
            }
        }
        return false;
    }

    // }}}
    // {{{ _isDeptMessageListed()

    /**
     * Find out the whether a department message is listed.
     *
     * @param object $base An instance of Base object.
     * @param int $meid Message ID.
     *
     * @return bool TRUE if the message was read or FALSE if unread.
     * @access private
     */
    function _isDeptMessageListed(&$base, $meid)
    {
        $meid = (int) $meid;
        if ($this->_isDeptMessage($base, $meid)) {
            $pid = $_SESSION['userdata']->pid;
            $res = $base->dbQuery('SELECT dept_data_listed ' .
                                  'FROM messages ' .
                                  "WHERE meid = $meid AND " .
                                  "dept_data_listed LIKE '%;$pid;%'");
            
            if (!$res->EOF) {
                return true;
            }
        }
        return false;
    }

    // }}}
    // {{{ _setIsListed()

    /**
     * Mark the message as listed.
     *
     * @param object $base An instance of Base object.
     * @param int $meid Message ID.
     *
     * @access private
     */
    function _setIsListed(&$base, $meid)
    {
        $meid = (int) $meid;
        if ($this->_isDeptMessage($base, $meid) &&
            !$this->_isDeptMessageListed($base, $meid))
        {
                $data_listed = $this->_getDeptMessageDataListed($base, $meid);
                if (empty($data_listed)) {
                    $data_listed = ';';
                }

                $data_listed .= $_SESSION['userdata']->pid . ';';
                $base->dbQuery('UPDATE messages ' .
                               "SET dept_data_listed = '$data_listed' " .
                               "WHERE meid = $meid");
        } elseif (!$this->_isDeptMessage($base, $meid)) {
            $base->dbQuery('UPDATE messages ' .
                           "SET is_listed = 't' " .
                           "WHERE meid = $meid AND is_listed = 'f'");
        }
    }

    // }}}
    // {{{ _getPersonPos()

    /**
     * Get person position.
     *
     * @param object $base An instance of Base object.
     * @param int $pid Person ID.
     *
     * @return string Person's position.
     * @access private
     */
    function _getPersonPos(&$base, $pid)
    {
        $sql = 'SELECT a.pid, a.is_doctor, a.is_emp FROM person a ' .
               'WHERE ' .
                    "a.is_nurse = 'f' AND a.is_dead='f' AND " .
                    "a.pid = $pid";
        $res = $base->dbQuery($sql);
        if ($res->EOF) {
            return false;
        }

        if ($res->fields['is_doctor'] == 't') {
            return 'doctor';
        } elseif ($res->fields['is_emp'] == 't') {
            return 'employe';
        } else {
            return false;
        }
    }

    // }}}
    // {{{ _getDeptMessagesFilter()

    /**
     * Build the filter for departement message.
     *
     * @param object $base An instance of Base object.
     *
     * @return string SQL filter only.
     * @access private
     */
    function _getDeptMessagesFilter(&$base)
    {
        $mark = '';
        $personPos = $this->_getPersonPos($base, $pid = $_SESSION['userdata']->pid);
        if ($personPos == 'doctor') {
            $mark = $this->_marathonMsgDocMark;
        } elseif ($personPos == 'employe') {
            $mark = $this->_marathonMsgEmpMark;
        }

        // Filter to allow dept messages.
        $sql = 'SELECT '.
                 'did ' .
               'FROM '.
                 'department '.
               'WHERE ' .
                 "dept_type='1' AND is_inactive='f' AND is_del='f' ";

       $res = $base->dbQuery($sql);//echo $sql;
       $depts = array();
       while($row = $res->fetchRow()) {
        $depts[] = "dept LIKE '%%;{$row['did']};%%'";
       }
       $sqldepts = implode(' OR ', $depts);

       // Now filter broadcast messages and dept messages.
       $sqladds = "dept LIKE '%%;". $mark . $pid . ";%%'" .
                  (($sqldepts != '') ? ' OR ' . $sqldepts : '');

       return $sqladds;
    }

    // }}}
}

// }}}
// {{{ Class: message_attachment

/**
 * Message attachment class. This class provide easy way for save attachment
 * into database.
 *
 * @author Firman Wandayandi <firman@php.net>
 * @package Modules
 * @subpackage Messages
 */
class message_attachment
{
    // {{{ Properties

    /**
     * Filename.
     *
     * @var string
     * @access private
     */
    var $_filename = '';

    /**
     * Filesize in bytes.
     *
     * @var integer
     * @access private
     */
    var $_size = 0;

    /**
     * File contents.
     *
     * @var string
     * @access private
     */
    var $_contents = null;

    /**
     * Uploade error code.
     *
     * @var int
     * @access private
     */
    var $_error = 0;

    /**
     * Mime type.
     *
     * @var string
     * @access private
     */
    var $_type = '';

    // }}}
    // {{{ upload()

    /**
     * Function for handling uploading file.
     *
     * @param object $base An instance of Base object.
     * @param string $postvarname form object file fieldname.
     *
     * @return bool TRUE on succeed or FALSE on failure.
     * @access public
     */
    function upload(&$base, $postvarname)
    {
        if (isset($_FILES[$postvarname]) && !empty($_FILES[$postvarname])) {
            $this->_setError($_FILES[$postvarname]['error']);
            if ($this->_error != 0) {
                return false;
            }

            $uploadfile = dirname(__FILE__) . '/tmp/' . $_FILES[$postvarname]['name'];
            $this->_filename = $_FILES[$postvarname]['name'];
            $this->_size = $_FILES[$postvarname]['size'];
            $this->_type = $_FILES[$postvarname]['type'];
            $this->_contents  =  base64_encode($base->ReadFile($_FILES[$postvarname]['tmp_name']));
        }
        return true;
    }

    // }}}
    // {{{ isUploded()

    /**
     * Find out the whether uploading file is succeed or not.
     *
     * @return bool TRUE if succeed or FALSE on error.
     * @access public
     */
    function isUploaded()
    {
        if ($this->_error == 0) {
            return true;
        }
        return false;
    }

    // }}}
    // {{{ _setError()

    /**
     * Set an error.
     *
     * @param int $code Error code.
     *
     * @access private
     */
    function _setError($code)
    {
        if ($code >= 0 || $code <= 4) {
            $this->_error = $code;
        } else {
            $this->_error = -1;
        }
    }

    // }}}
    // {{{ getError()

    /**
     * Get the error.
     *
     * @return int Error code.
     * @access public
     */
    function getError()
    {
        return $this->_error;
    }

    // }}}
    // {{{ getUploadMsg()

    /**
     * Get error description.
     *
     * @return string An error message.
     * @access public
     */
    function getUploadErrMsg()
    {
        $errmsg = array(
            0 => $base->getLang('Upload sukses'),
            1 => $base->getLang('Ukuran upload file melebihi batas maksimal'),
            2 => $base->getLang('Ukuran upload file melebihi batas maksimal'),
            3 => $base->getLang('upload file hanya sebagian saja'),
            4 => $base->getLang('Tidak ada file yang diupload'),
			'Ukuran file maksimal 1 MB'=>$base->getLang('Ukuran file maksimal 1 MB')

        );

        if (isset($errmsg[$this->_error])) {
            return $errmsg[$this->_error];
        }
        return $base->getLang('Kode error tidak dikenal');
    }

    // }}}
    // {{{ getContents()

    /**
     * Get the contents of file.
     *
     * @return string|bool String of contents or FALSE on failure
     * @access public
     */
    function getContents()
    {
        if (!empty($this->_contents)) {
            return base64_decode($this->_contents);
        }
        return false;
    }

    // }}}
    // {{{ getFilename()

    /**
     * Get attachment filename.
     *
     * @return string Filename.
     * @access public
     */
    function getFilename() {
        return $this->_filename;
    }

    // }}}
    // {{{ getSize()

    /**
     * Get attachment filesize.
     *
     * @return int Filesize.
     * @access public
     */
    function getSize()
    {
        return $this->_size;
    }

    // }}}
    // {{{ getType()

    /**
     * Get mime type of attacment file.
     *
     * @return string Mime type.
     * @access public
     */
    function getType()
    {
        return $this->_type;
    }

    // }}}
}

// }}}

/*
 * Local variables:
 * mode: php
 * tab-width: 4
 * c-basic-offset: 4
 * c-hanging-comment-ender-p: nil
 * End:
 */
?>
