<?php

    # load class patient
    require_once('../patient.php');

    class patient_package extends patient
    {
		
        function __construct (&$base)
        {
            parent::__construct($base);
        }

        function run (&$base)
        {
            $submenu = $this->get_var('cmd');
            if (method_exists($this, "sub_$submenu") && (!eregi('run', $submenu)))
            {
                $func = "sub_$submenu";
                $this->$func($base);
            }
            else
                $this->index($base);
        }
		
        function index (&$base)
        {
            //$jwt = create_token();

            $tpl = $base->_get_tpl('modules/patient/patient_package/patient_package.html');
            $regpid = $this->get_var('regpid');
					
			$tplgroup  		=& $tpl->defineDynamicBlock('rowgroup');
			$tplsubgroup 	=& $tplgroup->defineDynamicBlock('rowsubgroup');
			$tpldetail 		=& $tplsubgroup->defineDynamicBlock('rowdetail');
			
            $realpath = $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'];

            $tpl->assign(array(
                'RELPATH'           => $realpath,
                'PROFILE_HEADER'    => _getProfilePasientHeader ($base, $pid, $regnum, $jwt, $regpid),
                'NAV'               => _getNav($base, $pid, $regnum, $jwt, $regpid),
				'FORMPAKET'			=> $this->_getFormPackage($base, $regpid),
                'REGPID'            => $regpid,
            ));

            # set javascript variable
            echo "<script>
                    var _PATH = '".$realpath."';
                    var _JWT = '".$jwt."';
                    var _REGPID = '".$regpid."';
                    var _SID = '".MYSID."';
                </script>";

			$sql = "SELECT a.*, g.paket_nama, b.hdrname,
						  (CASE WHEN c.status_dokter = 1 THEN
								10
							  WHEN c.status_dokter = 3 THEN
								  10.1
							  WHEN c.status_dokter = 5 THEN 
								  10.2
							  WHEN c.status_dokter = 6 THEN 
								  10.3
							  WHEN c.status_dokter = 7 THEN 
								  10.4
							  WHEN c.status_dokter = 2 THEN
								  11
							  WHEN c.status_dokter = 4 THEN
								  11.1
								
							  WHEN d.ob_detail_type = 2 THEN
								  14
							  WHEN d.ob_detail_type = 4 THEN
								  14.1
							  WHEN d.ob_detail_type = 3 THEN
								  14.2
							  WHEN d.ob_detail_type = 1 THEN
								  14.3
							  WHEN d.ob_detail_type = 5 THEN
								  14.4
						   ELSE
							  a.bphid
						   END) AS mybphid,
						   h.name_real as drname
					  FROM bill_patient_row a
							 LEFT JOIN paket_pasien f ON a.is_paket IS TRUE AND a.ppid = f.ppid
							 LEFT JOIN paket_rawat g ON f.prid = g.prid
							 JOIN bill_patient_header b ON a.bphid = b.bphid
							 LEFT JOIN person h ON a.doctor_id = h.pid
							 LEFT JOIN or_order e ON a.bill_id = e.ooid AND a.bphid IN (9)
							 LEFT JOIN or_order_dokter c ON a.bill_id = c.oodid AND a.bphid IN (10,11,12)
							 LEFT JOIN ob_order_detail d ON a.bill_id = d.obodid AND a.bphid = 14
					  WHERE a.regpid = ".$regpid." AND a.bphid NOT IN (31,32) 
					  ORDER BY b.no_urut, a.input_date";
					  
			$sql = "SELECT a.*, g.paket_nama, b.hdrname,
						  (CASE WHEN c.status_dokter = 1 THEN
								10
							  WHEN c.status_dokter = 3 THEN
								  10.1
							  WHEN c.status_dokter = 5 THEN 
								  10.2
							  WHEN c.status_dokter = 6 THEN 
								  10.3
							  WHEN c.status_dokter = 7 THEN 
								  10.4
							  WHEN c.status_dokter = 2 THEN
								  11
							  WHEN c.status_dokter = 4 THEN
								  11.1
								
							  WHEN d.ob_detail_type = 2 THEN
								  14
							  WHEN d.ob_detail_type = 4 THEN
								  14.1
							  WHEN d.ob_detail_type = 3 THEN
								  14.2
							  WHEN d.ob_detail_type = 1 THEN
								  14.3
							  WHEN d.ob_detail_type = 5 THEN
								  14.4
						   ELSE
							  a.bphid
						   END) AS mybphid,
						   h.name_real as drname
					  FROM bill_patient_row a
							 LEFT JOIN paket_pasien f ON a.is_paket IS TRUE AND a.ppid = f.ppid
							 LEFT JOIN paket_rawat g ON f.prid = g.prid
							 JOIN bill_patient_header b ON a.bphid = b.bphid
							 LEFT JOIN person h ON a.doctor_id = h.pid
							 LEFT JOIN or_order e ON a.bill_id = e.ooid AND a.bphid IN (9)
							 LEFT JOIN or_order_dokter c ON a.bill_id = c.oodid AND a.bphid IN (10,11,12)
							 LEFT JOIN ob_order_detail d ON a.bill_id = d.obodid AND a.bphid = 14
					  WHERE a.regpid = ".$regpid." AND a.bphid NOT IN (31,32) 
					  ORDER BY a.ppid, b.no_urut, a.input_date";
			// $this->myprint_r($sql);
			$rs = $base->dbquery($sql);
			
			$mydata = array();
			
			while(!$rs->EOF)
			{
				$ppid = $rs->fields['ppid'];
				$bphid = $rs->fields['mybphid'];
				
				$mytemp = array();
				
				$mytemp['tgl'] = $rs->fields['input_date'];
				$mytemp['desc'] = $rs->fields['description'];
				$mytemp['qty'] = $rs->fields['numcount'];
				$mytemp['dr'] = $rs->fields['drname'];
				
				$mydata[$ppid]['name'] = ($ppid=='') ? 'Item Di Luar Paket' : $rs->fields['paket_nama'];
				$mydata[$ppid]['data'][$bphid]['name'] = ($this->_bphid_paket[$bphid]!='') ? $this->_bphid_paket[$bphid] : $rs->fields['hdrname'];
				$mydata[$ppid]['data'][$bphid]['data'][] = $mytemp;	
				
				$rs->movenext();
			}
			
			//$this->myprint_r($mydata);
			
			$no = 1;
			
			if(!empty($mydata)) // ada data
			{
				foreach($mydata as $myppid => $mypaket)
				{
					foreach($mypaket['data'] as $mybphid => $myheader)
					{
						foreach($myheader['data'] as $myrow => $mydetail)
						{
							$tplsubgroup->assignDynamic('rowdetail',array(
								'VNO'		=> $no++,
								'VTANGGAL' 	=> $mydetail['tgl'],
								'VITEMNAME' => $mydetail['desc'],
								'VQTY' 		=> $mydetail['qty'],
								'DOKTER' 	=> $mydetail['dr'],
							));
							$tplsubgroup->parseConcatDynamic('rowdetail');
						}
						
						$tplgroup->assignDynamic('rowsubgroup',array(
							'VHDRNAME' => $myheader['name'],
						));
						$tplgroup->parseConcatDynamic('rowsubgroup');
						$tpldetail->emptyparsedpage();
					}											
					
					$tpl->assignDynamic('rowgroup',array(
						'PACKAGENAME' => $mypaket['name'],
					));	
					$tpl->parseConcatDynamic('rowgroup');
					$tplsubgroup->emptyparsedpage();
				}
				
			}
			else // data kosong
			{				

				$tplsubgroup->assignDynamic('rowdetail',array(
					'VNO'		=> '',
					'VTANGGAL' 	=> '',
					'VITEMNAME' => '',
					'VQTY' 		=> '',
					'DOKTER' 	=> '',
				));
				$tplsubgroup->parseConcatDynamic('rowdetail');
								
				$tplgroup->assignDynamic('rowsubgroup',array(
					'VHDRNAME' => '',
				));
				$tplgroup->parseConcatDynamic('rowsubgroup');
				$tpldetail->emptyparsedpage();
				
				$tpl->assignDynamic('rowgroup',array(
					'PACKAGENAME' => '',
				));	
				$tpl->parseConcatDynamic('rowgroup');
				$tplsubgroup->emptyparsedpage();
			}
			
            $tpl->echoParsedPage();
        }				
				
		function _getFormPackage($base, $regpid)
		{
            $tpl = $base->_get_tpl('modules/patient/patient_package/patient_package_form.html');
			
            $realpath = $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'];
			
            $tpl->assign(array(
                'RELPATH'		=> $realpath,
            ));
										
			return $tpl->parsedpage();
		}
    }

    auto_exec(__FILE__);
?>