<?php

	# load class patient
	require_once('../patient.php');

	class past_visite extends patient
	{
		function __construct (&$base)
		{
			parent::__construct($base);
		}

		function run (&$base)
		{
            check_login($base);

			$submenu = $this->get_var('cmd');
	        if (method_exists($this, "sub_{$submenu}") && (!eregi('run', $submenu)))
	        {
	            $func = "sub_{$submenu}";
	            $this->$func($base);
	        }
	        else
                $this->index($base);
		}

		function index (&$base)
		{
            $tpl = $base->_get_tpl('modules/patient/past_visite/past_visite.html');

            $relpath = $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'];
            $jwt = create_token(null, 600);
            $pid = $this->get_var('pid');
            $regnum = $this->get_var('regnum');
            $regpid = $this->get_var('regpid');

            $site_initial = $base->dbGetOne("SELECT data from configs_rs WHERE confname = 'inisial_site'");
            $use_konsol  = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'use_konsol'");
            $pid_primary = $base->dbGetOne("SELECT coalesce(primary_pid,0) as primary_pid FROM person WHERE pid = ".$pid);

            $tpl->assign(array(
                'RELPATH'           => $relpath,
                'PROFILE_HEADER'    => _getProfilePasientHeader ($base, $pid, $regnum, $jwt, $regpid),
                'NAV'               => _getNav($base, $pid, $regnum, $jwt),
                'CLASS_OTC'         => $pid,
                'sdate'             => date('d-m-Y', strtotime('-1 month')),
                'edate'             => date('d-m-Y'),
                'randomId'          => uniqid('',true),
                'use_konsol'        => $use_konsol == 't' ? '' : 'hidden',
                'col_konsol'        => $use_konsol == 't' ? 'col-4' : 'col-5',
            ));

            # set javascript variable
            echo "<script>
                    var _PATH = '".$relpath."';
                    var _JWT = '".$jwt."';
                    var _PID = '".$pid."';
                    var _REGPID = '".$regpid."';
                    var _REGNUM = '".$regnum."';
                    var site_initial = '".$site_initial."';
                    var _PRIMARY_PID = '".$pid_primary."';
                </script>";

            $tpl->echoParsedPage();
		}

		function sub_apiGetHistoryPatient (&$base) /*{{{*/
		{
            // validate_token();

            // $base->db->debug = 1;

            $pid = $this->get_var('pid');
            $sdate = $this->get_var('sdate', date('d-m-Y', strtotime('-1 month')));
            $edate = $this->get_var('edate', date('d-m-Y'));
            $branch = $this->get_var('branch'); // 1 = SITE INI SAJA , 2 = SEMUA SITE
            
            $pid_primary = $base->dbGetOne("SELECT coalesce(primary_pid,0) as primary_pid FROM person WHERE pid = ".$pid);
            $use_konsol  = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'use_konsol'");

            if($use_konsol == 't' && $pid_primary != 0 && $branch != 1){
                LoadClass('modules.konsolidasi');
                $console = new konsolidasi($base);
                $console->Q['pid'] = $pid;
                $console->Q['pid_primary'] = $pid_primary;
                $console->Q['periode_dari'] = date('Y-m-d',strtotime($sdate));
                $console->Q['periode_sampai'] = date('Y-m-d',strtotime($edate));
                $dataKunjunganPatient = $console->sub_searchPastVisit($base);
                $returnConsole = json_decode($dataKunjunganPatient, true);
            }else{
                $returnConsole['error'] = 'Not Console';
            } 

            if(isset($returnConsole['error']) && $returnConsole['error'] || $branch == 1 || $use_konsol == 'f'){
                $sql = "SELECT a.pid, (CASE WHEN b.pid = 0 THEN b.nama_bebas ELSE a.name_real END) AS nama_pasien, b.regpid, b.no_reg,
                            (CASE WHEN b.is_inpatient = 't' THEN COALESCE(d.class_name, '') || COALESCE(d.room_prefix, '') ELSE c.name_formal END) AS unit,
                            dr.name_real AS dokter, TO_CHAR(b.reg_date, 'Month DD, YYYY') AS tgl_reg, TO_CHAR(b.reg_date, 'HH24:MI') AS jam_reg,
                            TO_CHAR(b.discharge_date, 'Month DD, YYYY') AS tgl_dis, TO_CHAR(b.discharge_date, 'HH24:MI') AS jam_dis, b.is_inpatient AS is_inp,
                                                    preg.name_real AS user_reg, pdis.name_real AS user_dis
                        FROM person a, regpatient b
                        INNER JOIN department c ON c.did = b.current_dept_nr
                        LEFT JOIN person dr ON dr.pid = b.doctor_id
                        LEFT JOIN vhotel_allbed d ON b.current_bed_nr = d.hbid
                        LEFT JOIN person preg ON b.create_id = preg.pid
                        LEFT JOIN person pdis ON b.discharge_by = pdis.pid
                        WHERE a.pid = b.pid AND a.pid = ? AND date(b.reg_date) BETWEEN ? AND ?
                        ORDER BY b.reg_date DESC";
    
                // supaya ga terlalu besar return nya krn default adalah numeric (fields[0]='nama') dan assoc (fields['name_real'] = 'nama')
                $base->dbsetMode(ADODB_FETCH_ASSOC);
    
                $rs = $base->db->Execute($sql, array($pid, $sdate, $edate));

		        $rs_name=$base->dbGetOne("select data from configs where confname='company_name_sort'");
                $site_initial = $base->dbGetOne("SELECT data from configs_rs WHERE confname = 'inisial_site'");
    
                $data = array();
                $no = 1;
                while ( !$rs->EOF )
                {
                    $data[] = array(
                        $rs->fields['pid'],
                        $rs->fields['nama_pasien'],
                        $rs_name,
                        $rs->fields['regpid'] .'|'. $rs->fields['no_reg'] .'|'. $rs->fields['is_inp'],
                        $rs->fields['unit'],
                        $rs->fields['dokter'],
                        $rs->fields['user_reg'],
                        $rs->fields['tgl_reg'] .'|'. $rs->fields['jam_reg'],
                        $rs->fields['user_dis'],
                        $rs->fields['tgl_dis'] .'|'. $rs->fields['jam_dis'],
                        '',
                        $site_initial
                    );
    
                    $rs->MoveNext();
                }
            }else{
                $dataKunjungan = $returnConsole['response']['data'];
			    $errMsg = $returnConsole['response']['error'];
                
                $data = array();
                foreach($dataKunjungan as $row){
                    $data[] = array(
                        $row['pid'],
                        $row['nama_pasien'],
                        $row['source'],
                        $row['regpid'] .'|'. $row['no_reg'] .'|'. $row['is_inp'],
                        $row['unit'],
                        $row['dokter'],
                        $row['petugas_daftar'],
                        $row['tgl_reg'] .'|'. $row['jam_reg'],
                        $row['petugas_keluar'] ? $row['petugas_keluar'] : '',
                        $row['tgl_dis'] .'|'. $row['jam_dis'],
                        '',
                        $row['initial']
                    );
                }
            }

            die(json_encode($data));
		} /*}}}*/
	}

	auto_exec(__FILE__);
