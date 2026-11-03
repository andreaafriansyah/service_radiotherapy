<?php

    # load class patient
    require_once('../patient.php');

    class patient_medical_document extends patient
    {
    var $upload_dir = "medical_documents/uploads/";
    //var $scan_dir = "medical_documents/scans/";

        function __construct (&$base)
        {
            parent::__construct($base);
        }

        function run (&$base)
        {
            if($this->get_var('ext') != 't'){
                check_login($base);
              }

                  $submenu = $this->get_var('cmd');
            if (method_exists($this, "sub_{$submenu}") && (!eregi('run', $submenu)))
            {
                $func = "sub_{$submenu}";
                $this->$func($base);
            }
            else
            {
              global $_FILES;
              if (($this->get_var('alid') != '') && (count($this->get_var('_FILES'))>0))
              {
                $this->sub_apiSaveUploadDocument($base);
              }
              else
                $this->index($base);
            }
        }

        function index (&$base)
        {
            $tpl = $base->_get_tpl('modules/patient/patient_medical_document/patient_medical_document.html');

            $pid = $this->get_var('pid');
            $regnum = $this->get_var('regnum');
            $regpid = $this->get_var('regpid');
            $relpath = $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'];
            $jwt = create_token();

            $tpl->assign(array(
                'RND'               => uniqid('', true),
                'RELPATH'           => $relpath,
                'PROFILE_HEADER'    => _getProfilePasientHeader($base, $pid, $regnum, $jwt, $regpid),
                'NAV'               => _getNav($base, $pid, $regnum, $jwt, $regpid),
            ));

            # set javascript variable
            echo "<script>
                    var _PATH = '".$relpath."';
                    var _JWT = '".$jwt."';
                    var _PID = '".$pid."';
                    var _MYPID = '".$this->S['userdata']->pid."';
                    var _REGPID = '".$regpid."';
                    var _REGNUM = '".$regnum."';
                    var _URL = window.location.href;
                    var _AURL = _URL.split('#');
                </script>";

            $tpl->echoParsedPage();
        }

        function sub_apiGetPatientDocs (&$base) /*{{{*/
	{
	//	if($this->S['userdata']->pid==1) $base->db->debug=true;
            $pid = intval($this->get_var('pid'));
            $regpid = intval($this->get_var('regpid'));
            $regnum = $this->get_var('regnum');
            $alid = $this->get_var('alid', '');
	    $tipe = $this->get_var('tipe', 'regpid', 'txt');
	    $from = $this->get_var('from');
	    $did = $base->db->GetOne("SELECT current_dept_nr FROM regpatient WHERE regpid = $regpid");

      $login_pid = $this->S['userdata']->pid;

     /* $has_resume_access = $base->dbGetOne("
          SELECT 1
          FROM doctor_dept b
          JOIN emp e ON b.empid = e.empid
          JOIN person p ON e.pid = p.pid
          WHERE p.pid = {$login_pid}
            AND b.did = 101
          LIMIT 1
      ");*/

      $send_resume_pids = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'send_resume_authorized_pids'");
      $send_resume_pid_array = array_map('intval', array_map('trim', explode(',', $send_resume_pids ?: '')));
      $has_resume_access = in_array($login_pid, $send_resume_pid_array) ? 1 : 0;

            $addCond = '';
	    $arrParam = [];

	    if ($tipe == 'regpid') {
	       $addCond .= " AND a.regpid = ? ";
	       array_push($arrParam, $regpid);
	    } elseif ($tipe == 'pid') {
	       $addCond .= " AND a.pid = ? ";
	       array_push($arrParam, $pid);
	    } elseif ($tipe == 'dept') {
	       $addCond .= " AND a.pid = ? AND c.current_dept_nr = ? ";
	       array_push($arrParam, $pid, $did);
	    }

            if ( $alid && $from != 'tab-resume' ) {
                $addCond .= " AND b.alid = ? ";
                array_push($arrParam, $alid);
	    }else if($alid && $from == 'tab-resume'){
		$addCond .= " AND b.alid IN(880, 882, 883, 903, 904)";
	    }

            $sql = "SELECT a.adlid, a.alid, a.tanggal, b.listname, get_name(a.modify_id) AS input_by, b.link_print
                        ,a.data_askep, b.is_scan, b.is_upload,
                        (CASE
                            WHEN b.is_upload = 't' THEN b.link_upload
                            WHEN b.is_scan = 't' THEN b.link_scan 
                            ELSE b.link_askep 
                        END) AS link, 
                        (CASE
                            WHEN b.is_upload = 't' THEN a.data_json
                            WHEN b.is_scan = 't' THEN a.data_json 
                            ELSE NULL 
                        END) AS data_json, 
                        b.is_form_builder
                        , a.is_final
                        , b.is_old_templates, b.iform,a.butuh_verif,a.is_verif,c.doctor_id,c.no_reg,f.name_short AS dept
                        , (CASE
                          WHEN bool_and(e.signer_status = 1) THEN 2
                          WHEN bool_or(e.signer_status = 1) THEN 1
                          WHEN d.edid IS NOT NULL THEN 0
                          ELSE -1
                        END) AS esign_status
			,TO_CHAR(a.tanggal, 'DD Month YYYY') as doc_date
                   	,TO_CHAR(a.tanggal, 'HH24:MI:SS') as doc_time
                    , c.ifirm_id
                    FROM askep_data_list a
                    INNER JOIN askep_list b ON b.alid = a.alid
		    JOIN regpatient c ON (a.regpid = c.regpid)
		    JOIN department f ON c.current_dept_nr = f.did
                    LEFT JOIN esign_document d ON a.adlid = d.reff_id AND d.source = 'form_builder'
                    LEFT JOIN esign_document_signer e ON d.edid = e.edid
                    WHERE 1=1 $addCond
                    GROUP BY f.name_short, a.adlid, b.alid, c.regpid, d.edid
                    ORDER BY a.tanggal";

            // supaya ga terlalu besar return nya krn default adalah numeric (fields[0]='nama') dan assoc (fields['name_real'] = 'nama')
            $base->dbsetMode(ADODB_FETCH_ASSOC);

            $rs = $base->db->Execute($sql, $arrParam);

            $doc_need_access_raw = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'alid_resume_medis'");
            $doc_need_access = array_map('intval', array_map('trim', explode(',', $doc_need_access_raw)));

            $data = array();
	    $resume_medis_indices = array();
            $no = 1;
            loadClass('modules.e_sign');
            $es = new e_sign($base, '_dummy');

            $resume_base_path = $base->kcfg['basedir'];
            $resume_folder = $resume_base_path . '/hasil_penunjang/resume/';

            while (!$rs->EOF)
            {
								$regnum = $rs->fields['no_reg'];
								$judul_file = '';
                if ($rs->fields['is_scan'] == 't') {
                    $file_loc = $rs->fields['data_askep'];
		    $data_json = json_decode($rs->fields['data_json'], true);
		    $judul_file = $data_json['file_title'];
                } elseif ($rs->fields['is_form_builder']=='t') {
                    $file_loc = $base->kcfg['relpath'].'templates/'.$_SESSION['template']."/modules/patient/patient_medical_document/?cmd=viewAskepForm&pid=$pid&regnum=$regnum&regpid=$regpid&adlid={$rs->fields['adlid']}";
		}

                if ($rs->fields['is_cancel'] == 't')
                {
                  $isfinal = "<font color='grey'>cancel</font>";
                } elseif ($rs->fields['is_cancel'] == 'f')
                {
                  $isfinal = "<font color='green'>lanjutan</font>";
                }
                elseif ($rs->fields['is_final'] == 't')
                {
                  $isfinal = "<font color='green'>final</font>";
                }
                elseif ($rs->fields['is_final'] == 'f')
                {
                  $isfinal = "<font color='red'>draft</font>";
                }
                else
                {
                  $isfinal = "<font color='red'>draft</font>";
                }

                $esign_status = $es->status_req_disp[$rs->fields['esign_status']];

                $is_doc_need_access = in_array((int)$rs->fields['alid'],$doc_need_access,true) ? 't' : 'f';

		$resume_filename = $rs->fields['no_reg'] . "_" . $rs->fields['adlid'] . ".pdf";
		$resume_filepath = $resume_folder . $resume_filename;
		clearstatcache();
		$resume_sent = file_exists($resume_filepath) ? 't' : 'f';


                $data[] = array(
                    $rs->fields['adlid'].'|'.$rs->fields['alid'].'|'.$pid.'|'.$regnum.'|'.$regpid.'|'.$rs->fields['is_scan'].'|'.$rs->fields['is_upload'].'|'.$rs->fields['link'].'|'.$rs->fields['link_print'].'|'.$rs->fields['is_form_builder'].'|'.$file_loc.'|'.$rs->fields['is_old_templates'].'|'.$rs->fields['is_final'].'|'.$is_doc_need_access,
                    //date('F d, Y', strtotime($rs->fields['tanggal'])),
                   	date('F d, Y', strtotime($rs->fields['tanggal'])).' | '.$rs->fields['doc_time'] ,
                    $rs->fields['listname'],
                    $judul_file,
                    ($rs->fields['iform'] == '' ? '-' : $rs->fields['iform']),
                    $rs->fields['input_by'],
                    $rs->fields['adlid'].'|'.$rs->fields['butuh_verif'].'|'.$rs->fields['is_verif'].'|'.$this->S['userdata']->pid.'|'.$rs->fields['doctor_id'],
                    $isfinal,
                    $esign_status,
                    $rs->fields['esign_status'],
                    $rs->fields['dept'],
		                $rs->fields['no_reg'],
                    $has_resume_access ? 1 : 0,
                    $rs->fields['ifirm_id'],
                    $login_pid,
                    $resume_sent,
                );

		if ($is_doc_need_access == 't') {
                    $resume_medis_indices[] = count($data) - 1;
                }
				
                $rs->MoveNext();
            }
				/*	if($this->S['userdata']->pid==1){
					$tes = explode('|',$data[0][0]);
					foreach($tes as $key => $value){
						echo $key.' - '.$value.'<br>';
					}
					die();	
				}*/

	     if ($login_pid != 1 && count($resume_medis_indices) > 1) {
                $keep_index = end($resume_medis_indices);
                foreach ($resume_medis_indices as $idx) {
                    if ($idx !== $keep_index) {
                        unset($data[$idx]);
                    }
                }
                $data = array_values($data);
            }
			
            header('Content-Type: application/json');
            die(json_encode($data));
        } /*}}}*/

        function sub_apiGetGroupProvider($base)/*{{{*/
        {
          $alid = intval($this->get_var('alid'));
          if($this->S['userdata']->pid!=1){
                // $user_dept = implode(',', $this->S['userdata']->dept);
                $user_dept = implode(',', array_map(function($dept) {
                                    return "'" . $dept . "'";
                                }, $this->S['userdata']->dept));;
                //if($asmidlist) $addCond .= " AND c.asmid IN ($asmidlist) ";
                if($user_dept) {
                    $user_dept = $user_dept;
                }else{
                    $user_dept = '';
                }
              $sql = "SELECT a.apgid, a.apgname 
                        FROM askep_provider_group a 
                        CROSS JOIN LATERAL jsonb_array_elements(a.did_detail) as did_element
                        WHERE a.is_active IS true
                        AND did_element->>'did' IN (".$user_dept.")
												group by a.apgid, a.apgname
                        ORDER BY a.apgname";
            }else{
                 $sql = "SELECT x.apgid,x.apgname
                        from (
                            SELECT a.apgid, a.apgname, a.apg_detail, did_element->>'did' as did
                            FROM askep_provider_group a 
                            CROSS JOIN LATERAL jsonb_array_elements(a.did_detail) as did_element
                            WHERE a.is_active IS TRUE 
                            ORDER BY a.apgname
                        ) x
                        group by x.apgid,x.apgname
                        ORDER BY x.apgname";
            }
          // $sql = "SELECT a.apgid, a.apgname FROM askep_provider_group a WHERE a.is_active IS TRUE ORDER BY a.apgname";
          $rs = $base->db->Execute($sql);

          $data = array();

          while (! $rs->EOF )
          {
              $data[] = $rs->fields;

              $rs->MoveNext();
          }

          header("Content-type:application/json");
          die(json_encode($data));
        }/*}}}*/

        function sub_apiGetDocs (&$base) /*{{{*/
        {
            $pid    = @intval($this->get_var('pid'));
            $regpid = @intval($this->get_var('regpid'));
            $regnum = $this->get_var('regnum');
            $provider = @intval($this->get_var('provider',0));

             // B : add cv 05102020
            $addCond='';
            if($this->S['userdata']->pid!=1){
                // $user_dept = implode(',', $this->S['userdata']->dept);
                $user_dept = implode(',', array_map(function($dept) {
                                    return "'" . $dept . "'";
                                }, $this->S['userdata']->dept));;
								$asmid_askep = $base->dbGetOne("SELECT string_agg(asmid::TEXT, ',') FROM appsubmodule a WHERE amid = 34");
								$asmid_perm = $this->S['userdata']->permission[34] ?: [];
								$asmid_group = [];
								foreach((array) $this->S['userdata']->group_permission as $key => $val) {
									foreach((array) $val as $vval) {
										if (in_array($vval, explode(',', $asmid_askep))) $asmid_group[] = $vval;
									}
								}
								$asmid = array_merge($asmid_perm, $asmid_group);
								$asmidlist = implode(',', $asmid);
                if(!$asmidlist) $asmidlist = 0;
								$addCond .= " AND b.asmid IN ($asmidlist) ";
                if($user_dept) {
                    $user_dept = $user_dept;
                }else{
                    $user_dept = '';
                }
                $sql = "SELECT x.apgid,x.apgname,x.apg_detail
                        from (
                            SELECT a.apgid, a.apgname, a.apg_detail, did_element->>'did' as did
                            FROM askep_provider_group a 
                            CROSS JOIN LATERAL jsonb_array_elements(a.did_detail) as did_element
                            WHERE a.is_active IS TRUE 
                            AND did_element->>'did' IN (".$user_dept.")
                            ORDER BY a.apgname
                        ) x
                        group by x.apgid,x.apgname,x.apg_detail";
            }else{
                $sql = "SELECT x.apgid,x.apgname,x.apg_detail
                        from (
                            SELECT a.apgid, a.apgname, a.apg_detail, did_element->>'did' as did
                            FROM askep_provider_group a 
                            CROSS JOIN LATERAL jsonb_array_elements(a.did_detail) as did_element
                            WHERE a.is_active IS TRUE 
                            ORDER BY a.apgname
                        ) x
                        group by x.apgid,x.apgname,x.apg_detail";
            }
            // E : add cv 05102020
            //$this->myprint_r($this->S['userdata']);
            //$this->myprint_r($this->S['userdata']->group_permission);

            //new qry by cv 280421
            // $sql = "SELECT a.apgid, a.apgname, a.apg_detail FROM askep_provider_group a WHERE a.is_active IS TRUE ORDER BY a.apgname";

            // supaya ga terlalu besar return nya krn default adalah numeric (fields[0]='nama') dan assoc (fields['name_real'] = 'nama')
            $base->dbsetMode(ADODB_FETCH_ASSOC);

            $rs = $base->db->Execute($sql);
            // $this->myprint_r($rs);
            // die();

            $doc_need_access_raw = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'alid_resume_medis'");
            $doc_need_access = array_map('intval', array_map('trim', explode(',', $doc_need_access_raw)));

            $no = 1;
						$listcode_arr = [];
            while (!$rs->EOF)
            {
                $apg_detail = unserialize($rs->fields['apg_detail']);

                if (is_array($apg_detail)) {
                    foreach($apg_detail as $k => $v){
                        $v = explode('^^^', $v); // asmid = $v[0], listcode = $v[1]
                        $listcode_arr[$v[1]] = array_unique(array_merge((array) $listcode_arr[$v[1]], array($rs->fields['apgname'])));
                    }
                }

                $rs->MoveNext();
            }

            //die($is_doc_need_access);

            $listcode_list = implode("','", array_keys($listcode_arr));

            // SQL yang digabung hasil per alid
            $sql = "
            SELECT 
                a.alid,
                STRING_AGG(a.asmid::text, '|') AS asmid_list,
                STRING_AGG(b.description, ' | ') AS nama_provider_list,
                MAX(c.listcode) AS listcode,
                MAX(c.listname) AS listname,
                MAX(d.nama_kategori) AS nama_kategori,
                MAX(c.urutan) AS urutan,
                MAX(
                    CASE 
                        WHEN c.is_upload = 't' THEN c.link_upload
                        WHEN c.is_scan = 't' THEN c.link_scan
                        ELSE c.link_askep 
                    END
                ) AS link,
                MAX(c.is_scan::int)::boolean AS is_scan,
                MAX(c.is_old_templates::int)::boolean AS is_old_templates,
                MAX(
                    CASE 
                        WHEN c.is_scan = 't' THEN 'Upload / Scan' 
                        WHEN c.is_form_builder = 't' THEN 'Form' 
                        ELSE 'System' 
                    END
                ) AS jenis_askep,
                MAX(e.total) AS use_count
            FROM askep_provider_module a
            INNER JOIN appsubmodule b 
                ON a.asmid = b.asmid {$addCond}
            INNER JOIN askep_list c 
                ON a.alid = c.alid
            INNER JOIN askep_kategori d 
                ON d.akid = c.akid
            LEFT JOIN (
                SELECT alid, regpid, COUNT(1) as total 
                FROM askep_data_list
                WHERE regpid = '$regpid'
                GROUP BY alid, regpid
            ) e 
                ON e.alid = c.alid
            WHERE 
                c.is_active = 't' 
                AND b.amid = 34  
                AND c.listcode NOT IN ('TAB-PAKR','TAB-PAMR') 
                AND a.listcode IN ('$listcode_list')
            GROUP BY a.alid
            ";

            $apm = $base->dbQuery($sql);
            $data = [];

            while (!$apm->EOF) {
                $listcode = $apm->fields['listcode'];

                $alid = (int)$apm->fields['alid'];
               $is_doc_need_access = in_array($alid,$doc_need_access,true) ? 't' : 'f';

                $data[] = array(
                    $apm->fields['alid'].'|'.$pid.'|'.$regnum.'|'.$regpid.'|'.$apm->fields['is_scan'].'|'.$apm->fields['is_old_templates'].'|'.$apm->fields['link'].'|'.$is_doc_need_access,
                    $listcode,
                    $apm->fields['listname'],
                    '',
                    $apm->fields['nama_kategori'],
                    $apm->fields['jenis_askep'],
                    $apm->fields['nama_provider_list'],
                    implode('<br>', $listcode_arr[$listcode]),
                    '',
                    implode(' | ', $listcode_arr[$listcode]),
                    $apm->fields['urutan'],
                    $apm->fields['use_count'],
                );
                $apm->moveNext();
            }

            header('Content-Type: application/json');
            die(json_encode($data));
        } /*}}}*/
        
        function sub_apiGetDocs_hide_dulu (&$base) /*{{{*/
        {
            // if($this->S['userdata']->pid==1) $base->db->debug=true;
            $pid    = @intval($this->get_var('pid'));
            $regpid = @intval($this->get_var('regpid'));
            $regnum = $this->get_var('regnum');
            $provider = @intval($this->get_var('provider',0));

             // B : add cv 05102020
            $addCond='';
            if($this->S['userdata']->pid!=1){
                // $user_dept = implode(',', $this->S['userdata']->dept);
                $user_dept = implode(',', array_map(function($dept) {
                                    return "'" . $dept . "'";
                                }, $this->S['userdata']->dept));;
                //if($asmidlist) $addCond .= " AND c.asmid IN ($asmidlist) ";
                if($user_dept) {
                    $user_dept = $user_dept;
                }else{
                    $user_dept = '';
                }
                $sql = "SELECT x.apgid,x.apgname,x.apg_detail
                        from (
                            SELECT a.apgid, a.apgname, a.apg_detail, did_element->>'did' as did
                            FROM askep_provider_group a 
                            CROSS JOIN LATERAL jsonb_array_elements(a.did_detail) as did_element
                            WHERE a.is_active IS TRUE 
                            AND did_element->>'did' IN (".$user_dept.")
                            ORDER BY a.apgname
                        ) x
                        group by x.apgid,x.apgname,x.apg_detail";
            }else{
                $sql = "SELECT x.apgid,x.apgname,x.apg_detail
                        from (
                            SELECT a.apgid, a.apgname, a.apg_detail, did_element->>'did' as did
                            FROM askep_provider_group a 
                            CROSS JOIN LATERAL jsonb_array_elements(a.did_detail) as did_element
                            WHERE a.is_active IS TRUE 
                            ORDER BY a.apgname
                        ) x
                        group by x.apgid,x.apgname,x.apg_detail";
            }
            // E : add cv 05102020
            //$this->myprint_r($this->S['userdata']);
            //$this->myprint_r($this->S['userdata']->group_permission);

            //new qry by cv 280421
            // $sql = "SELECT a.apgid, a.apgname, a.apg_detail FROM askep_provider_group a WHERE a.is_active IS TRUE ORDER BY a.apgname";

            // supaya ga terlalu besar return nya krn default adalah numeric (fields[0]='nama') dan assoc (fields['name_real'] = 'nama')
            $base->dbsetMode(ADODB_FETCH_ASSOC);

            $rs = $base->db->Execute($sql);
            // $this->myprint_r($rs);
            // die();
            $data = array();
            $no = 1;
            while (!$rs->EOF)
            {
                $apg_detail = unserialize($rs->fields['apg_detail']);

                if (is_array($apg_detail)){
                    foreach($apg_detail as $k =>$v){
                        //echo "\n>>>>".$rs->fields['apgname']." | $v";
                        $v =explode('^^^',$v); // asmid = $v[0], listcode = $v[1]
                        $sqld = "SELECT a.alid, a.asmid, b.description AS nama_provider, c.listcode, c.listname, d.nama_kategori, c.urutan,
                                (case when c.is_upload = 't'
                                    then c.link_upload
                                    WHEN c.is_scan = 't' 
                                    THEN c.link_scan
                                    ELSE c.link_askep 
                                END) AS link, c.is_scan, c.is_old_templates,
                                (CASE WHEN c.is_scan = 't' THEN 'Upload / Scan' WHEN c.is_form_builder='t' THEN 'Form' ELSE 'System' END) AS jenis_askep,
                                e.total as use_count
                                FROM askep_provider_module a
                                INNER JOIN appsubmodule b ON (a.asmid=b.asmid {$addCond})
                                INNER JOIN askep_list c ON (a.alid=c.alid)
                                INNER JOIN askep_kategori d ON d.akid = c.akid
                                LEFT JOIN (
                                    SELECT alid, regpid, COUNT(1) as total FROM askep_data_list
                                    WHERE regpid = '$regpid'
                                    GROUP BY alid, regpid
                                ) e ON e.alid = c.alid
                                WHERE c.is_active = 't' AND b.amid=34  AND c.listcode NOT IN ('TAB-PAKR','TAB-PAMR') 
                                AND a.asmid=".$v[0]." AND a.listcode='".$v[1]."'
                                ORDER BY b.description, c.listname";
                        $apm = $base->dbquery($sqld);
                        //echo "\n asmid=".$v[0]." | listcode=".$v[1]; $this->myprint_r($sqld);

                        //update cv 030821 antisipasi untuk data kosong
                        if($apm->EOF){ continue;}

                        $data[] = array(
                            $apm->fields['alid'].'|'.$pid.'|'.$regnum.'|'.$regpid.'|'.$apm->fields['is_scan'].'|'.$apm->fields['is_old_templates'].'|'.$apm->fields['link'],
                            $apm->fields['listcode'],
                            $apm->fields['listname'],
                            '',
                            $apm->fields['nama_kategori'],
                            $apm->fields['jenis_askep'],
                            $apm->fields['nama_provider'],
                            $rs->fields['apgname'],
                            '',
                            $rs->fields['apgid'],
                            $apm->fields['urutan'],
                            $apm->fields['use_count'],
                        );
                    }
                }

                $rs->MoveNext();
            }

            header('Content-Type: application/json');
            die(json_encode($data));
        } /*}}}*/

        function sub_apiGetDocs_old (&$base) /*{{{*/
        {
          # $base->db->debug = true;
            $pid    = @intval($this->get_var('pid'));
            $regpid = @intval($this->get_var('regpid'));
            $regnum = $this->get_var('regnum');

            $provider = @intval($this->get_var('provider',0));

            /**
            # id provider list :
            # 1 = Perawat, 2 = Dokter, 3 = Fisioterapis, 4 = Farmasi Klinis
            $apids         = $base->dbGetOne("SELECT array_to_string(array(SELECT apid FROM askep_provider), ',')");;
            $provider_list = explode(',', $apids);

            $addCond = '';

            if ( $regpid )
            {
              $is_inp = $base->dbGetOne("SELECT CASE WHEN is_inpatient = 't' THEN 't' ELSE 'f' END FROM regpatient WHERE regpid = $regpid");
              $addCond .= " AND (a.is_inpatient = '$is_inp' OR a.is_inpatient is NULL) ";
            }

            if ( $provider && in_array($provider, $provider_list) )
            {
              $addCond .= " AND c.apid = $provider ";
            }
            **/

            //provider sama dengan akses web_group
            if (($provider != 0) && ($provider != -1))
            {
              $mygroups = $base->dbGetOne("SELECT webgroups FROM web_users a WHERE pid=$provider");
              if ($mygroups != '') $mygroups = unserialize($mygroups);
              else $mygroups = array();

              if (count($mygroups) > 0)
              {
                $mygroups = implode(',', $mygroups);
              }
              else
              {
                $mygroups = '-999999';
              }

              $addCond = " AND (CASE WHEN c.wgid IS NOT NULL THEN (c.wgid IN ($mygroups)) ELSE true END)";
            }
            //$base->db->debug = true;

            $sql = "SELECT a.alid, a.listcode, a.listname, a.iform,
                        (CASE 
                            WHEN a.is_upload = 't' THEN a.link_upload
                            WHEN a.is_scan = 't' THEN a.link_scan 
                            ELSE a.link_askep 
                        END) AS link, 
                        a.is_scan, a.is_upload,
                        (SELECT ARRAY(SELECT bb.unitname FROM askep_list_relations aa, askep_unit bb WHERE bb.auid = aa.auid AND aa.alid = a.alid)) AS unit,
                        (CASE WHEN a.is_scan = 't' THEN 'Upload / Scan' WHEN a.is_form_builder='t' THEN 'Form' ELSE 'System' END) AS jenis_askep, b.nama_kategori,
                        (COALESCE(c.wgname,'All')) AS nama_provider, a.is_old_templates
                    FROM askep_list a
                    INNER JOIN askep_kategori b ON b.akid = a.akid
                    LEFT JOIN web_group c ON (c.wgid = a.apid)
                    WHERE a.is_active = 't' AND b.is_aktif = 't' $addCond
                    ORDER BY a.listname";

            // supaya ga terlalu besar return nya krn default adalah numeric (fields[0]='nama') dan assoc (fields['name_real'] = 'nama')
            $base->dbsetMode(ADODB_FETCH_ASSOC);

            $rs = $base->db->Execute($sql);

            $data = array();
            $no = 1;
            while (!$rs->EOF)
            {
                $rs->fields['unit'] = str_replace('"', "", str_replace("}", "", str_replace("{", "", str_replace(',', ", ", $rs->fields['unit']))));

                $data[] = array(
                    $rs->fields['alid'].'|'.$pid.'|'.$regnum.'|'.$regpid.'|'.$rs->fields['is_scan'].'|'.$rs->fields['is_old_templates'].'|'.$rs->fields['link'],
                    $rs->fields['listcode'],
                    $rs->fields['listname'],
                    $rs->fields['iform'],
                    $rs->fields['unit'],
                    $rs->fields['nama_kategori'],
                    $rs->fields['jenis_askep'],
                    $rs->fields['nama_provider'],
                    ''
                );

                $rs->MoveNext();
            }

            header('Content-Type: application/json');
            die(json_encode($data));
        } /*}}}*/

        function sub_form_askep_scan (&$base)
        {
            $tpl = $base->_get_tpl('modules/patient/patient_medical_document/patient_form_askep_scan.html');

            $pid = $this->get_var('pid');
            $regpid = intval($this->get_var('regpid'));
            $regnum = $this->get_var('regnum');
            $alid = intval($this->get_var('alid'));
            $jwt = create_token();

            $tpl->assign(array(
                'RND'               => rand(999,999999),
                'RELPATH'           => $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'],
                'PROFILE_HEADER'    => _getProfilePasientHeader($base, $pid, $regnum, $jwt, $regpid),
                'NAV'               => _getNav($base, $pid, $regnum, $jwt, $regpid),

                'PID'               => $pid,
                'REGPID'            => $regpid,
                'REGNUM'            => $regnum,
                'ALID'              => $alid,
                'DISP_ADMIN'        => $this->S['userdata']->pid == 1 ? '' : 'none',
            ));

            # set javascript variable
            echo "<script>
                    var _PATH = '".$base->kcfg['relpath'] . 'templates/' . $_SESSION['template']."';
                    var _JWT = '".$jwt."';
                    var _PID = '".$pid."';
                    var _MYPID = '".$this->S['userdata']->pid."';
                    var _REGPID = '".$regpid."';
                    var _REGNUM = '".$regnum."';
                    var _ALID = '".$alid."';
                </script>";

            $tpl->echoParsedPage();
        }

        function sub_form_askep_upload (&$base)
        {
            $pid = $this->get_var('pid');
            $regpid = $this->get_var('regpid');
            $regnum = $this->get_var('regnum');
            $alid = $this->get_var('alid');
            $adlid = $this->get_var('adlid');
            $userId = $this->S['userdata']->pid;
            $jwt = create_token();

            $tpl = $base->_get_tpl('modules/patient/patient_medical_document/patient_form_askep_upload.html');

            $askepConfig = $base->dbQuery("SELECT data FROM configs_rs WHERE confname LIKE '%ip_askep_pdf_client%'");
            
            $tpl->assign([
                'RELPATH'           => $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'],
                'PROFILE_HEADER' => _getProfilePasientHeader($base, $pid, $regnum, $jwt, $regpid),
                'NAV' => _getNav($base, $pid, $regnum, $jwt, $regpid),
                'PID' => $pid,
                'ASKEP_URL' => $askepConfig->fields['data'] . "/view/askep/{$alid}?pid={$pid}&regpid={$regpid}&user_id={$userId}",
                'REGPID' => $regpid,
                'USER_ID' => $userId,
                'ALID' => $alid,
            ]);

            $tpl->echoParsedPage();
        }

        
        function sub_viewAskepPdf (&$base)
        {
            $pid = $this->get_var('pid');
            $regpid = $this->get_var('regpid');
            $regnum = $this->get_var('regnum');
            $alid = $this->get_var('alid');
            $adlid = $this->get_var('adlid');
            $userId = $this->S['userdata']->pid;
            $jwt = create_token();

            $tpl = $base->_get_tpl('modules/patient/patient_medical_document/patient_form_askep_upload.html');
      
            $askepConfig = $base->dbQuery("SELECT data FROM configs_rs WHERE confname LIKE '%ip_askep_pdf_client%'");
            
            $tpl->assign([
                'RELPATH'           => $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'],
                'PROFILE_HEADER' => _getProfilePasientHeader($base, $pid, $regnum, $jwt, $regpid),
                'NAV' => _getNav($base, $pid, $regnum, $jwt, $regpid),
                'PID' => $pid,
                'ASKEP_URL' => $askepConfig->fields['data'] . "/view/askep/data/{$adlid}",
                'REGPID' => $regpid,
                'USER_ID' => $userId,
                'ALID' => $alid,
            ]);

            $tpl->echoParsedPage();
        }

        function sub_apiSaveUploadDocument (&$base) /*{{{*/
        {
						global $_FILES;
            $pid = intval($this->get_var('pid'));
            $regpid = intval($this->get_var('regpid'));
            $alid = intval($this->get_var('alid'));
            $file_title = $this->get_var('file_title');
            //$file = $this->get_var('uploadFile');

            /**

            echo "DATA POST";
            $this->myprint_r($this->P);
            echo "<br />DATA GET";
            $this->myprint_r($this->Q);
            echo "<br />DATA FILE ";
            $this->myprint_r($_FILES);
            **/

            $pid_folder0 = $this->resize_string_width($pid,$dstDigit=10,$replace="0");
            //KEBUTUHAN DEMO_2021 KARENA DEMO_2021 HASIL CLONING TIDAK BISA DIRUBAH CODE ANTARA DEMO DENGAN MASTER HARUS SAMA
            $url = $_SERVER[REQUEST_URI];
            if (preg_match('/demo_2021/', $url)) {
                $pid_folder = '/var/www/php56/demo_2021/' . $this->upload_dir . $pid_folder0;
            }else{
                $pid_folder = KCFG_BASEDIR . $this->upload_dir . $pid_folder0;
            }
            //KEBUTUHAN DEMO_2021 KARENA DEMO_2021 HASIL CLONING TIDAK BISA DIRUBAH CODE ANTARA DEMO DENGAN MASTER HARUS SAMA
            // $pid_folder = KCFG_BASEDIR . $this->upload_dir . $pid_folder0;

    if(!is_dir($pid_folder)) //Cek apakah direktorinya sudah ada, kalau belum ada buat direktori baru
    {
      //  echo $pid_folder;
      mkdir($pid_folder,0777);
    }


    //Start Upload
    $ok = false;
    $files = $base->get_uploaded_files('myfile',array("jpg","png","bmp","tif","jpeg","pdf"),false);
    if (count($files) > 0)
    {
      $sql = "SELECT * FROM askep_data_list WHERE 1=2";
      $rs = $base->dbquery($sql);
      $rec = array();
      $rec['pid'] = $pid;
      $rec['regpid'] = $regpid;
      $rec['alid'] = $alid;
      $rec['data_json'] = json_encode(array(
				'file_title' => $file_title,
			));
      $rec['create_id'] = $rec['modify_id'] = $_SESSION['userdata']->pid;

      $base->db->beginTrans();
      $ok = true;

      foreach ($files as $k=>$v)
      {
        $rec['data_askep'] = $v['name'];
        $sql = $base->db->getInsertSQL($rs, $rec);
        if ($ok) $ok = $base->dbquery($sql);
        $adlid = $base->dbGetOne("SELECT currval('askep_data_list_adlid_seq')");
        $names = explode('.', $v['name']);
        $ext = $names[count($names)-1];
        $namafile = 'md_'.$pid.'_'.$regpid.'_'.$alid.'_'.$adlid.'.'.$ext;
        $fp = fopen($pid_folder.'/'.$namafile,'w');
        $ret = fwrite($fp,$v['content']);
        if ($ret == FALSE) $ok = false;
        $sql = "SELECT * FROM askep_data_list WHERE adlid=$adlid";
        $rs = $base->dbquery($sql);
        $rec = array();
        $rec['data_askep'] = $this->upload_dir .$pid_folder0.'/'.$namafile;
        $sql = $base->db->getUpdateSQL($rs, $rec);
        if ($ok) $ok = $base->dbquery($sql);
        fclose($fp);
      }

      if ($ok)
      {
        $base->db->commitTrans();
      }
      else
      {
        $base->db->rollbackTrans();
      }
    }

            if ( $ok )
            {
                $data['success']    = true;
                $data['msg']        = 'Dokumen Berhasil Disimpan';
            }
            else
            {
                $data['success']    = false;
                $data['msg']        = 'Dokumen Gagal Disimpan';
            }

            header('Content-Type: application/json');
            die(json_encode($data));
        } /*}}}*/

        function sub_apiDeleteDocument (&$base) /*{{{*/
        {
            // if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

            $pid = $this->get_var('pid');
            $regpid = $this->get_var('regpid');
            $regnum = $this->get_var('regnum');
            $alid = $this->get_var('alid');
            $adlid = $this->get_var('adlid');
            $note = $this->get_var('note');
            $userid = $_SESSION['userdata']->pid;
            $dataJson = array();
            $ok = true;

            $sql = "SELECT *
                    FROM askep_data_list a, askep_list b
                    WHERE b.alid = a.alid AND a.regpid = ? AND a.adlid = ?";
            $base->dbsetMode(ADODB_FETCH_ASSOC);
            $rs = $base->db->Execute($sql, array($regpid, $adlid));

            $base->kcfg['soft_error'] = true;
            $base->db->BeginTrans();

            $tblname = $rs->fields['tblname'];
            if ($rs->fields['is_old_templates'] == 't' && $tblname != '')
            {
                $document_table = explode(';', $tblname);

                if (is_array($document_table))
                {
                    foreach ($document_table as $k => $table)
                    {
                        if ($table != '')
                        {
                            $sqlu = "DELETE FROM $table WHERE adlid = ".$adlid;
                            $base->dbsetMode(ADODB_FETCH_ASSOC);
                            $ok = $base->db->Execute($sqlu);
                        }
                    }
                }
                elseif ($tblname != '')
                {
                    $sqlu = "DELETE FROM $tblname WHERE adlid = ".$adlid;
                    $base->dbsetMode(ADODB_FETCH_ASSOC);
                    $ok = $base->db->Execute($sqlu);
                }
            }

            $sqlu = "INSERT INTO askep_data_list_backup SELECT *, '$note' AS delete_note, $userid AS delete_id, 'NOW()' AS delete_time FROM askep_data_list WHERE regpid = ? AND adlid = ?";
            $base->dbsetMode(ADODB_FETCH_ASSOC);
            $ok = $base->db->Execute($sqlu, array($regpid, $adlid));

            $sqlu = "DELETE FROM askep_data_list WHERE regpid = ? AND adlid = ?";
            $base->dbsetMode(ADODB_FETCH_ASSOC);
            $ok = $base->db->Execute($sqlu, array($regpid, $adlid));

            if ($base->db->debug)
            {
                $base->db->RollbackTrans();

                $dataJson['title']      = 'Peringatan';
                $dataJson['success']    = false;
                $dataJson['msg']        = 'Hapus Dokumen Sedang Didebug';
                $dataJson['status']     = 'Debug';
            }
            else
            {
                if (!$ok)
                {
                    $errmsg = $base->getLang('Kesalahan Delete.');

                    $base->db->RollbackTrans();

                    $dataJson['title']      = 'Peringatan';
                    $dataJson['success']    = false;
                    $dataJson['msg']        = 'Dokumen Gagal Dihapus' . $errmsg;
                    $dataJson['status']     = 'failed';
                }
                else
                {
                  //hapus file kalau ada
                  if (strstr($rs->fields['data_askep'], $this->upload_dir) !== FALSE)
                  {
                    @unlink(KCFG_BASEDIR . $rs->fields['data_askep']);
                  }

                    $base->db->CommitTrans();

                    // FT-226236-Melakukan_penyesuaian_terhadap_jadwal_imunisasi_pada_tabbing_medical_notes[AI] START
                    if ($rs->fields['listcode'] === '9808-958747') {
                        $base->dbQuery("DELETE FROM imunisasi_pasien WHERE regpid = " . intval($regpid));
                    }
                    // FT-226236-Melakukan_penyesuaian_terhadap_jadwal_imunisasi_pada_tabbing_medical_notes[AI] END

                    $dataJson['title']      = 'Informasi';
                    $dataJson['success']    = true;
                    $dataJson['msg']        = 'Dokumen Berhasil Dihapus';
                    $dataJson['status']     = 'success';
                }
            }

            $base->kcfg['soft_error'] = false;

            header('Content-Type: application/json');
            die(json_encode($dataJson));
        } /*}}}*/


        function sub_apiCopyDocument(&$base) /*{{{*/
        {
	    //if($this->S['userdata']->pid==1) $base->db->debug=true;
            $adlid = intval($this->get_var('adlid'));
            $isCancel = $this->get_var('isCancel', '', 'txt') === 'true';
        
            if ($adlid != 0) {
                $sql = "SELECT * FROM askep_data_list WHERE adlid = " . $adlid;
                $rs = $base->dbQuery($sql);
        
                if (!$rs->EOF) {
                    $original_data = $rs->fields;
                    $new_adlid = $base->dbGetOne("SELECT nextval('askep_data_list_adlid_seq') as adlid");

                    $original_data['adlid'] = $new_adlid;
                    $original_data['is_final'] = 'f';

                    // FT-230094-Melakukan_penyesuain_terhadap_fitur_untuk_melakukan_perbaikan_data_medis_pasien[AI] START
                    $rs_cfg_batal_final = $base->dbQuery("SELECT confname, data FROM configs_rs WHERE confname IN ('enable_batal_final_document', 'pid_batal_final_document')");
                    $enable_batal_final_document = 'f';
                    $pid_batal_final_document = '';
                    while (!$rs_cfg_batal_final->EOF)
                    {
                        if ($rs_cfg_batal_final->fields['confname'] == 'enable_batal_final_document') $enable_batal_final_document = $rs_cfg_batal_final->fields['data'];
                        if ($rs_cfg_batal_final->fields['confname'] == 'pid_batal_final_document') $pid_batal_final_document = $rs_cfg_batal_final->fields['data'];
                        $rs_cfg_batal_final->moveNext();
                    }
                    $pid_batal_final_document_array = array_map('intval', array_map('trim', explode(',', $pid_batal_final_document)));
                    $keep_original_date_on_copy = ($enable_batal_final_document == 't' && in_array($this->S['userdata']->pid, $pid_batal_final_document_array));

                    if (!$keep_original_date_on_copy) {
                        $original_data['modify_id'] = $this->S['userdata']->pid;
                        $original_data['tanggal'] = "NOW()";
                        unset($original_data['modify_time']);
                    }
                    // FT-230094-Melakukan_penyesuain_terhadap_fitur_untuk_melakukan_perbaikan_data_medis_pasien[AI] END
        
                    $base->db->BeginTrans();
        
                    // Update status is_cancel untuk dokumen lama
                    if ($isCancel) {
                        $updateSql = "UPDATE askep_data_list SET is_cancel = 't' WHERE adlid = " . $adlid;
                        $base->dbQuery($updateSql);
                    } else {
                        $updateSql = "UPDATE askep_data_list SET is_cancel = 'f' WHERE adlid = " . $adlid;
                        $base->dbQuery($updateSql);
                    }
        
                    $sql = $base->db->GetInsertSQL($rs, $original_data);
                    $ok = $base->dbQuery($sql);
        
                    if ($ok) {
                        $base->db->CommitTrans();
                        $ret = array('result' => 'ok', 'message' => 'Askep berhasil disalin.');
                    } else {
                        $base->db->RollbackTrans();
                        $ret = array('result' => 'DB error', 'message' => 'Gagal menyalin askep.');
                    }
                } else {
                    $ret = array('result' => 'error', 'message' => 'Askep asli tidak ditemukan.');
                }
            } else {
                $ret = array('result' => 'error', 'message' => 'ID askep tidak valid.');
            }
        
            echo json_encode($ret);
        } /*}}}*/

        function sub_ringkasan_pasien_pulang (&$base)/*{{{*/
        {
            $tpl = $base->_get_tpl('modules/patient/patient_medical_document/patient_ringkasan_pasien_pulang.html');

            $pid = $this->get_var('pid');
            $regpid = $this->get_var('regpid');
            $regnum = $this->get_var('regnum');
            $alid = $this->get_var('alid');
            $adlid = $this->get_var('adlid');
            $jwt = create_token();

            $sqc = "SELECT UPPER(listname) FROM askep_list WHERE alid = ?";
            $title = $base->db->GetOne($sqc, array($alid));

            $tpl->assign(array(
                'RELPATH'           => $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'],
                'PROFILE_HEADER'    => _getProfilePasientHeader($base, $pid, $regnum, $jwt, $regpid),
                'NAV'               => _getNav($base, $pid, $regnum, $jwt, $regpid),

                'TITLE'               => $base->getLang($title),
            ));

            # set javascript variable
            echo "<script>
                    var _PATH = '".$base->kcfg['relpath'] . 'templates/' . $_SESSION['template']."';
                    var _JWT = '".$jwt."';
                    var _PID = '".$pid."';
                    var _MYPID = '".$this->S['userdata']->pid."';
                    var _REGPID = '".$regpid."';
                    var _REGNUM = '".$regnum."';
                    var _ALID = '".$alid."';
                    var _ADLID = '".$adlid."';
                </script>";

            $tpl->echoParsedPage();
        }/*}}}*/

        // add by man
        function askep_ppa($base, &$tpl)/*{{{*/
        {
            //combo buat tenaga medis by rino 
            $sql_tenaga = "SELECT title,tmid FROM tenaga_medis WHERE status<>1";
            $rs_tenaga = $base->dbquery($sql_tenaga);
            $rs_tenaga2 = "";
            while(!$rs_tenaga->EOF){
                    $rs_tenaga2 .= '<option value="'.$rs_tenaga->fields['title'].'">'
                        .$rs_tenaga->fields['title'].
                    '</option>';
                $rs_tenaga->movenext();
            }
            $rs_tenaga2 .= '<option value="dokter">Dokter</option>';
                
            // khusus
            $slt_tegmed = "";
            $sql_tegmed = "SELECT a.pid, a.name_real, b.title
                        FROM person a 
                        JOIN tenaga_medis b ON a.tmid = b.tmid
                        WHERE a.tmid IN (15,16,17,18,20)
                        UNION
                        SELECT a.pid, a.nama AS name_real, 'dokter'
                        FROM list_dokter_perawat a
                        where a.is_doctor IS TRUE
                        ORDER BY pid ASC;";
            $rs_tegmed = $base->dbquery($sql_tegmed);
            
            while(!$rs_tegmed->EOF){
                $slt_tegmed .= '<option value="'.$rs_tegmed->fields['pid'].'" 
                            data-title="'.$rs_tegmed->fields['title'].'">'
                            .$rs_tegmed->fields['name_real'].
                        '</option>';	
            $rs_tegmed->movenext();
            }
        

            $tpl->Assign(array(
                'opt_khusus_new' => $slt_tegmed,
                'COM_TENAGA_MEDIS' => $rs_tenaga2,
            ));

            return $tpl;
        }/*}}}*/

        /**
         * ## Hook
         * - askep_list.hook_module - module path (menggunakan LoadClass)
         * - askep_list.hook_fn_load - nama fungsi yang akan dipanggil sebelum diload
         * - askep_list.hook_fn_save - nama fungsi yang akan dipanggil sebelum disimpan
         */
        public function _use_askep_hook(&$base, $askeplist, $cycle)
        {
          if (!isset($askeplist->hook_module))
            return false;

          $mod_name = $askeplist->hook_module;

          if ($cycle == "load" && isset($askeplist->hook_fn_load))
            $fn_name = $askeplist->hook_fn_load;
          else if ($cycle == "save" && isset($askeplist->hook_fn_save))
            $fn_name = $askeplist->hook_fn_save;

          if (!isset($fn_name))
            return false;

          LoadClass($mod_name);

          $index = strrpos($mod_name, ".");
          if ($index === false) {
            $class_name = $mod_name;
          }
          else {
            $class_name = substr($mod_name, $index+1);
          }

          $cls = new $class_name($base);
          if (!method_exists($cls, $fn_name)) {
            return false;
          }

          return [$cls, $fn_name];
        }

        private function exec_askep_load_hook(&$base, $askeplist, &$tpl)
        {
          $load_hook = $this->_use_askep_hook($base, $askeplist, "load");
          if ($load_hook === false) return;

          $load_hook($base, $tpl);
        }

        private function exec_askep_save_hook(&$base, $askeplist, $isnew, &$data_json)
        {
          $save_hook = $this->_use_askep_hook($base, $askeplist, "save");
          if ($save_hook === false) return;

          $save_hook($base, $isnew, $data_json);
        }

        function sub_askep_form (&$base)/*{{{*/
        {
		//if($this->S['userdata']->pid==1) $base->db->debug=true;
            $tpl = $base->_get_tpl('modules/patient/patient_medical_document/askep_form_builder.html');
	    //if ($this->S['userdata']->pid == 1) $base->db->debug = true;
            loadClass('dateparse');
            $dp = New DateParse;
	    $alid = intval($this->get_var('alid'));
	    $pid = intval($this->get_var('pid'));
	    $pid2 = intval($this->get_var('pid'));
	                if($this->S['userdata']->pid == 1){
	//	echo 'here pid 1'. $pid . "pid2".$pid2;       
				//echo $this->get_var('regnum');
            }
            $regnum = $this->get_var('regnum');
            $regpid = intval($this->get_var('regpid'));
            $kode_askep_satusehat = $this->get_var('kode_askep_satusehat', '', 'txt');

            $sql = $alid ? 
                "SELECT * FROM askep_list WHERE alid = $alid": 
                "SELECT * FROM askep_list WHERE kode_askep_satusehat = '$kode_askep_satusehat'";
            $rs = $base->dbQuery($sql);
            $results = [];
            $results_404 = '';

	    $login_pid = $this->S['userdata']->pid;

            $has_rm_access = $base->dbGetOne("
                SELECT 1
                FROM doctor_dept b
                JOIN emp e ON b.empid = e.empid
                JOIN person p ON e.pid = p.pid
                WHERE p.pid = {$login_pid}
                  AND b.did = 77
                LIMIT 1
            ");

            $doc_need_access_raw = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'alid_resume_medis'");
            $doc_need_access = array_map('intval', explode(',', $doc_need_access_raw));

            $alid = (int)$rs->fields['alid'];
            $is_doc_need_access = in_array($alid, $doc_need_access, true);

	     $isDoc = $base->dbGetOne("SELECT is_doctor FROM person WHERE pid =". $this->S['userdata']->pid);

            // PF-223790-TC91204-CR_2400_-_Penyederhanaan_Fitur_Resume_Medis_Rawat_Jalan[AI] START
            $my_alid = (int)$base->dbGetOne("SELECT alid FROM askep_list WHERE listcode = 'RESUME_RAJAL_FIX'");
            $is_superadmin = $this->S['userdata']->pid == 1;
            // PF-223790-TC91204-CR_2400_-_Penyederhanaan_Fitur_Resume_Medis_Rawat_Jalan[AI] END

            $dom = new DomDocument();
            @$dom->loadHTML($rs->fields['form_data']);
            $xpath = new DOMXpath($dom);
            $val= $xpath->query('//input[@type="hidden" and @name = "iform_list"]/@value');
            $list_iform = $val[0]->value;
            $iform_arr = explode(',', $list_iform);
            if (isset($list_iform)) {
                foreach ($iform_arr as $iform) {
                    $iform = trim($iform);
                    $query = "SELECT alid from askep_list WHERE iform = '$iform' and is_active is true limit 1";
                    $rsiform = $base->dbGetOne($query);
                    if($rsiform){
                        $query = "SELECT data_json from askep_data_list WHERE alid = $rsiform and regpid = $regpid and is_final is true order by create_time desc limit 1";
                        $result = $base->dbGetOne($query);
                        $result = json_decode($result);
                        if ($result) {
                            $result->iform = $iform;
                            $results[] = $result;
                        }
                    }else{
                        $results_404 .= $iform.",";
                    }
                }
            }


            $results = htmlspecialchars(json_encode($results));
            $results_404 = substr($results_404, 0,-1);
            if($results_404){
                $results_404 = 'Inisial Form ('.$results_404.') tidak dapat ditemukan. Periksa kembali form anda.';
            }else{
                $results_404 = '';
            }

            $regData = $regpid ? $base->dbQuery("SELECT *, get_name(doctor_id) as dpjp FROM regpatient WHERE regpid = $regpid") : '';

            $religion = trim($base->dbGetOne("SELECT (CASE WHEN religion IN ('kepercayaan', 'konghucu', 'lain2') THEN 'lainnya' ELSE religion END) FROM person WHERE pid = ".$pid));
            $last_education = trim($base->dbGetOne("SELECT last_education FROM person WHERE pid = ".$pid));

	    // B: FT-144819-Impresi_klinik_satusehat
            $sql_impresi_klinik = "SELECT code_hl7, display_en
                FROM mst_prognosis_term
                ORDER BY mptid";
            $rs_impresi = $base->dbQuery($sql_impresi_klinik);

            $opt_prognosis_term = '';
            while (!$rs_impresi->EOF)
            {
                $opt_prognosis_term .= '<option value="'.$rs_impresi->fields['code_hl7'].'">'.$rs_impresi->fields['display_en'].'</option>';
                $rs_impresi->MoveNext();
            }

        $sqld = "SELECT a.nama,a.pid FROM list_dokter a";
        $rsd = $base->dbquery($sqld);
	$sqlp = "SELECT nama, pid FROM list_perawat ORDER BY LOWER(nama)";
	$rsp = $base->dbquery($sqlp);
        
	$m = array(
	    1 => 'Januari',
	    2 => 'Februari',
	    3 => 'Maret',
	    4 => 'April',
	    5 => 'Mei',
	    6 => 'Juni',
	    7 => 'Juli',
	    8 => 'Agustus',
	    9 => 'September',
	    10 => 'Oktober',
	    11 => 'November',
	    12 => 'Desember'
    	);

    	$h = array(
	    0 => 'Minggu',
	    1 => 'Senin',
	    2 => 'Selasa',
	    3 => 'Rabu',
	    4 => 'Kamis',
	    5 => 'Jum`at',
	    6 => 'Sabtu',
    	);

        $birth = $base->dbGetOne("SELECT date_birth FROM person WHERE pid = ".$pid);
        $roomname = $base->dbGetOne("SELECT (CASE WHEN r.current_bed_nr IS NOT NULL THEN (SELECT (
                                            SELECT hr.room_prefix
                                                FROM hotel_room hr WHERE hb.hrid = hr.hrid
                                            ) FROM hotel_bed hb WHERE hbid = r.current_bed_nr ) ELSE 'Poliklinik' END) as roomname
                                        from regpatient r
					where regpid = $regpid");

        $sql = "SELECT (CASE WHEN a.pid = 0 THEN a.nama_bebas ELSE b.name_real END) AS name_real, b.addr_str1,
                        (CASE WHEN a.pid = 0 THEN a.sex_bebas ELSE b.sex END) AS sex, a.no_reg, a.reg_date,
                        AGE(DATE(a.reg_date), DATE(CASE WHEN a.pid = 0 THEN a.lahir_bebas ELSE b.date_birth END)) AS age,
                        (CASE WHEN a.is_inpatient = 'f' THEN 'OP' ELSE 'IP' END) as code_inpatient, c.name_formal,d.room_prefix,
                        (COALESCE(d.class_name, '') || ' - ' || COALESCE(d.room_prefix, '')) AS class_name,d.bed_prefix,
                        e.name_real AS doctor, f.weight, f.height, f.bmi, b.blood_group, b.photo, format_rm(b.pid) AS norm,
                        b.pid, a.regpid, (CASE WHEN a.pid = 0 THEN a.lahir_bebas ELSE b.date_birth END) AS date_of_birth,
                        a.referrer_dr, a.referrer_internal_dr, a.referrer_name, a.referrer_individu_perujuk, a.referrer_address,
                        a.kode_provider, a.nama_provider, a.alamat_provider, b.birth_place, a.ifirm_id,
			COALESCE(g.ifirm_name,'Pribadi') as penjamin, b.nat_id_nr, TO_CHAR(a.discharge_date, 'DD-MM-YYYY') as discharge_date, a.doctor_id as dpjp,
			b.ihs_pasien, c.did
                    FROM person b
                    LEFT JOIN regpatient a ON b.pid = a.pid
                    LEFT JOIN department c ON a.current_dept_nr = c.did
                    LEFT JOIN vhotel_allbed d ON a.current_bed_nr = d.hbid
                    LEFT JOIN person e ON a.doctor_id = e.pid
                    LEFT JOIN general f ON a.regpid = f.regpid
                    LEFT JOIN insurance_firm g ON a.ifirm_id = g.ifirm_id
                    WHERE a.regpid = ".$regpid;
            $rs_header = $base->dbQuery($sql);

            $sql_drDPJP = "SELECT a.name_real as nm_dpjp, a.pid as pid_dpjp, a.ihs_nakes as ihs_dpjp
                FROM regpatient r
                LEFT JOIN person a ON a.pid = r.doctor_id
                WHERE r.regpid = $regpid";
            $drDPJP = $base->dbQuery($sql_drDPJP); 

	    $rsi = $base->dbQuery("SELECT b.reg_date,a.name_real,b.reg_date,a.date_birth,a.ethnic_orig,a.religion,a.last_education,a.title,
		    			                    b.no_reg, b.is_inpatient, a.ihs_pasien,
                                            a.mobile_nr1,a.kecamatan,a.kelurahan,a.kabupaten,a.job,a.addr_str1,a.kerja_ayah, a.nat_id_nr, 
                                            a.birth_place, a.addr_province, a.citizenship 
                                    FROM person a JOIN regpatient b ON a.pid = b.pid WHERE b.regpid = '".$regpid."'");
	    $s_diff = date_diff(date_create($rsi->fields['date_birth']) ,date_create(date('Y-m-d')));

	    $ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");
	    $arr_ifirm_bpjs = array_map('trim', explode(",", $ifirm_bpjs));
	    $is_bpjs = 0;
	    if(in_array($rs_header->fields['ifirm_id'], $arr_ifirm_bpjs)){
		$is_bpjs = 1;
	    }	

            if($s_diff->y > 0){
                    if($s_diff->m > 0){
                            if($s_diff->d >0){
                                    $umur = $s_diff->y.' Tahun '.$s_diff->m.' Bulan '.$s_diff->d.' Hari';
                            }else{
                                    $umur = $s_diff->y.' Tahun '.$s_diff->m.' Bulan';
                            }
                    }else{
                            if($s_diff->d >0){
                                    $umur = $s_diff->y.' Tahun '.$s_diff->d.' Hari';
                            }else{
                                    $umur = $s_diff->y.' Tahun ';
                            }
                    }
            }else{
                    if($s_diff->m > 0){
                            if($s_diff->d >0){
                                    $umur = $s_diff->m.' Bulan'.$s_diff->d.' Hari';
                            }else{
                                    $umur = $s_diff->m.' Bulan';
                            }
                    }else{

                        $umur = $s_diff->d.' Hari';

                    }
            }

            $last_education2 = $rsi->fields['last_education'];
                if ($last_education2 == 'D3') $last_education2 = 'Diploma';
                    elseif ($last_education2 == 'S1') $last_education2 = 'Sarjana';
                    elseif ($last_education2 == 'S2' || $last_education2 == 'S3') $last_education2 = 'P. Sarjana';
                    elseif ($last_education == 'SLA') $last_education2 = 'SMA';
                    elseif ($last_education2 == 'SLP') $last_education2 = 'SMP';
			   
		    else $last_education2 = strtoupper($last_education2);

	    $ns_ttv = $base->dbGetOne("SELECT entry_by FROM patient_vital_signs where regpid = $regpid ORDER BY pvsid DESC");
	    $opt_nurse2 = "";
            $opt_doctor = $opt_doctor_dpjp = $opt_nurse = $opt_nurse_login = $opt_emp = '';
            $sql_emp = $this->_comboDoctorNurse($base);
            $rs_emp = $base->dbQuery($sql_emp);
            while (!$rs_emp->EOF)
            {
                if ($rs_emp->fields['is_doctor'] == 't'){
                    $opt_doctor .= '<option value="'.$rs_emp->fields['pid'].'" data-ttd="'.$rs_emp->fields['ttd_master'].'">'.$rs_emp->fields['nama'].'</option>';
		    $selected = ($rs_emp->fields['pid'] == $rs_header->fields['dpjp']) ? "selected" : "";
                    $opt_doctor_dpjp .= '<option value="'.$rs_emp->fields['pid'].'" data-ttd="'.$rs_emp->fields['ttd_master'].'" '.$selected.'>'.$rs_emp->fields['nama'].'</option>';
		}

                if ($rs_emp->fields['is_nurse'] == 't') {
			if($ns_ttv && $rs->fields['kode_askep_satusehat'] != '' && ($rs_emp->fields['pid'] == $ns_ttv))	
				$selected_ns = 'selected';
			else
				$selected_ns = '';

		    $opt_nurse .= '<option value="'.$rs_emp->fields['pid'].'" data-ttd="'.$rs_emp->fields['ttd_master'].'" '.$selected_ns.'>'.$rs_emp->fields['nama'].'</option>';
		    $selected = ($rs_emp->fields['pid'] == $this->S['userdata']->pid) ? "selected" : "";
		    $opt_nurse_login .= '<option value="'.$rs_emp->fields['pid'].'" data-ttd="'.$rs_emp->fields['ttd_master'].'" '.$selected.'>'.$rs_emp->fields['nama'].'</option>';

                    // Escape backtick dan karakter HTML
		    $nama = htmlspecialchars($rs_emp->fields['nama'], ENT_QUOTES);

		    // Ganti backtick agar aman untuk JS template literal
		    $nama = str_replace('`', '&#96;', $nama);

		    $ttd  = htmlspecialchars($rs_emp->fields['ttd_master'], ENT_QUOTES);
		    $pid_emp  = htmlspecialchars($rs_emp->fields['pid'], ENT_QUOTES);

		    $opt_nurse2 .= '<option value="'.$pid_emp.'" data-ttd="'.$ttd.'">'.$nama.'</option>';
		}

                $opt_emp .= '<option value="'.$rs_emp->fields['pid'].'" data-ttd="'.$rs_emp->fields['ttd_master'].'">'.$rs_emp->fields['nama'].'</option>';

                $rs_emp->MoveNext();
	    }
	    $sql_emp2 = "SELECT b.name_real as nama, a.ttd AS ttd_master, a.*
		    	FROM emp a
			JOIN person b ON a.pid = b.pid";
	    $rs_emp2 = $base->dbQuery($sql_emp2);
	    $opt_emp2 = '';
	    while (!$rs_emp2->EOF) {
		    $opt_emp2 .= '<option value="'.$rs_emp2->fields['pid'].'" data-ttd="'.$rs_emp2->fields['ttd_master'].'">'.$rs_emp2->fields['nama'].'</option>';
		    $rs_emp2->MoveNext();
	    }

            $rs_tipean  = $base->dbquery("SELECT oa_name, oaid FROM or_anastesi ORDER BY oa_name");
            $opt_jenisanes = '';
            while (!$rs_tipean->EOF)
            {
                $opt_jenisanes .= '<option value="'.$rs_tipean->fields['oaid'].'"">'.$rs_tipean->fields['oa_name'].'</option>';

                $rs_tipean->MoveNext();
            }

            $rs_antibiotik = $base->dbQuery("SELECT t.nama_pasien,t.noreg , td2.kode_brg as kode_brg, m.nama_brg as nama_barang
                    FROM transaksi t
                    LEFT JOIN transaksi_d td2 ON td2.kode_trans = t.kode_trans
                    LEFT JOIN mst_barang m ON td2.kode_brg = m.kode_brg
                   	WHERE m.kode_benbrg ='M002' AND t.noreg = $regpid");

            $opt_antibiotik = '';
            while (!$rs_antibiotik->EOF)
            {
                $opt_antibiotik .= '<option value="'.$rs_antibiotik->fields['kode_brg'].' - '.$rs_antibiotik->fields['nama_barang'].'">'
                     . $rs_antibiotik->fields['nama_barang']
                     . '</option>';

                $rs_antibiotik->MoveNext();
	    }

	    $is_ranap = $base->dbGetOne("select is_inpatient from regpatient where regpid=".$regpid);
            $tgl_regisnya = $base->dbGetOne("select to_char(reg_date,'dd-mm-yyyy') from regpatient where regpid=".$regpid);
            if($is_ranap == 't'){
                $sql_soap = "SELECT * FROM kunjungan_dokter WHERE regpid = $regpid ORDER BY tgl_kunjungan DESC LIMIT 1";
                $rs_soap = $base->dbQuery($sql_soap);
            } else {
                $sql_soap = "SELECT * FROM ops_diagnosa WHERE regpid = $regpid ORDER BY diag_date DESC LIMIT 1";
                $rs_soap = $base->dbQuery($sql_soap);
            }

            $keluhan_utamanya = "";
            $penyakit_dahulunya = "";
	    $terapinya = "";
	    while(!$rs_soap->EOF){
    		$rs_soap->fields['subjective'] = htmlentities($rs_soap->fields['subjective']);
                $rs_soap->fields['objective'] = htmlentities($rs_soap->fields['objective']);
            	$rs_soap->fields['assesment'] = htmlentities($rs_soap->fields['assesment']);
            	$rs_soap->fields['planning'] = htmlentities($rs_soap->fields['planning']);
           	$rs_soap->fields['intruksi'] = htmlentities($rs_soap->fields['intruksi']);

    	        $s_cchpi= $this->getContents($rs_soap->fields['subjective'],'[CCHPI]','[/CCHPI]');
                if ( isset($s_cchpi[0]) )
                {
                    $keluhan_utamanya = trim($s_cchpi[0]);
                }

                $p_terapi= $this->getContents($rs_soap->fields['planning'],'[ADVICE]','[/ADVICE]');
                if ( isset($p_terapi[0]) )
                {
                    $terapinya = $p_terapi[0];
                }

                $s_pmh = $this->getContents($subjective,'[PMH]','[/PMH]');
                $riwayat_penyakit_dahulu = isset($s_pmh[0]) ? $s_pmh[0] : "";

                $s_psh = $this->getContents($subjective,'[PSH]','[/PSH]');
                $riwayat_operasi_sebelumnya = isset($s_psh[0]) ? $s_psh[0] : "";

                $s_alergi = $this->getContents($subjective,'[ALERGI]','[/ALERGI]');
                $riwayat_alergi = isset($s_alergi[0]) ? $s_alergi[0] : "";

                $s_other = $this->getContents($subjective,'[OTHER]','[/OTHER]');
                $lainnya = isset($s_other[0]) ? $s_other[0] : "";

                $summary_subjective  = "Keluhan Utama : $keluhan_utamanya\n";
                $summary_subjective .= "Riwayat Penyakit Dahulu : $riwayat_penyakit_dahulu\n";
                $summary_subjective .= "Riwayat Operasi Sebelumnya : $riwayat_operasi_sebelumnya\n";
                $summary_subjective .= "Riwayat Alergi : $riwayat_alergi\n";
                $summary_subjective .= "Lainnya : $lainnya\n";

                $objective = $rs_soap->fields['objective'];

                $s_vital = $this->getContents($objective,'[VITAL]','[/VITAL]');
                $tanda_vital = isset($s_vital[0]) ? $s_vital[0] : "";

                $s_pexam = $this->getContents($objective,'[PEXAM]','[/PEXAM]');
                $keadaan_umum = isset($s_pexam[0]) ? $s_pexam[0] : "";

                $s_sexam = $this->getContents($objective,'[SEXAM]','[/SEXAM]');
                $kesadaran = isset($s_sexam[0]) ? $s_sexam[0] : "";

                $s_obser = $this->getContents($objective,'[OBSER]','[/OBSER]');
                $status_generalis = isset($s_obser[0]) ? $s_obser[0] : "";

                $s_other_o = $this->getContents($objective,'[OTHER]','[/OTHER]');
                $status_lokalis = isset($s_other_o[0]) ? $s_other_o[0] : "";

                $s_lainnya_o = $this->getContents($objective,'[O_LAINNYA]','[/O_LAINNYA]');
                $lainnya_o = isset($s_lainnya_o[0]) ? $s_lainnya_o[0] : "";
                $summary_objective  = "Tanda Vital : $tanda_vital\n";
            
                $assesment = $rs_soap->fields['assesment'];

                $s_diag_ft = $this->getContents($assesment,'[DIAGNOSIS_FREETEXT]','[/DIAGNOSIS_FREETEXT]');
                $diagnosis_freetext = isset($s_diag_ft[0]) ? $s_diag_ft[0] : "";

                $s_diag_icd = $this->getContents($assesment,'[DIAGNOSIS]','[/DIAGNOSIS]');
                $diagnosis_icd10 = isset($s_diag_icd[0]) ? $s_diag_icd[0] : "";

                $s_db = $this->getContents($assesment,'[OTHER]','[/OTHER]');
                $diagnosis_banding = isset($s_db[0]) ? $s_db[0] : "";

                $s_lainnya = $this->getContents($assesment,'[A_LAINNYA]','[/A_LAINNYA]');
                $lainnya_ass = isset($s_lainnya[0]) ? $s_lainnya[0] : "";

                $summary_assesment  = "DIAGNOSIS (FREE TEXT) : $diagnosis_freetext\n";
                $summary_assesment .= "DIAGNOSIS (ICD 10) : $diagnosis_icd10\n";
                $summary_assesment .= "Diagnosis Banding : $diagnosis_banding\n";
                $summary_assesment .= "Lainnya : $lainnya_ass\n";

                $planning = $rs_soap->fields['planning'];

                $s_advice = $this->getContents($planning, '[ADVICE]', '[/ADVICE]');
                $rencana_terapi = isset($s_advice[0]) ? trim($s_advice[0]) : "";

                $s_konsul = $this->getContents($planning, '[KONSUL]', '[/KONSUL]');
                $konsul_internal = isset($s_konsul[0]) ? trim($s_konsul[0]) : "";

                $s_okvk = $this->getContents($planning, '[ORDEROKVK]', '[/ORDEROKVK]');
                $order_okvk = isset($s_okvk[0]) ? trim($s_okvk[0]) : "";

                $s_prescrip = $this->getContents($planning, '[PRESCRIP]', '[/PRESCRIP]');
                $peresepan = isset($s_prescrip[0]) ? trim($s_prescrip[0]) : "";

                $s_tgl = $this->getContents($planning, '[TGL_KONTROL]', '[/TGL_KONTROL]');
                $tanggal_kontrol = isset($s_tgl[0]) ? trim($s_tgl[0]) : "";

                $s_other = $this->getContents($planning, '[OTHER]', '[/OTHER]');
                $lainnya_plan = isset($s_other[0]) ? trim($s_other[0]) : "";

                $summary_planning  = "Rencana Terapi :  $rencana_terapi\n";
                $summary_planning .= "Peresepan Obat :  $peresepan\n";
                $summary_planning .= "KONSUL INTERNAL :  $konsul_internal\n";
                $summary_planning .= "ORDER OK, VK, Penunjang :  $order_okvk\n";
                $summary_planning .= "Tanggal Kontrol :  $tanggal_kontrol\n";
                $summary_planning .= "Lainnya :  $lainnya_plan\n";

                $rs_soap->moveNext();
	    }

	    $html_form_data = $rs->fields['form_data'];
	    $html_form_data = $this->renderForeach($html_form_data, []);

	    $ifirm_icd10 = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'insurance_mandatory_for_icd10'");
	    $ifirm_icd10 = explode(',', $ifirm_icd10);
	    $show_icd10_admedika = 'f';
	    if(in_array($regData->fields['ifirm_id'], $ifirm_icd10)){
	    	$show_icd10_admedika = 't';
	    }

	    $mandatory_for_icd10 = 'f';
	    if($regpid){
		if($show_icd10_admedika == 't'){
			$mandatory_for_icd10 = 't';
		}
	    }

	    $diag_u = $base->dbgetone("SELECT string_agg(b.kode || ' ' || b.nama|| ' - ('|| (CASE WHEN a.is_utama = 't' THEN 'Utama' ELSE 'Tambahan' END) ||') ','\n ') as nama
                  FROM patient_icd a
                      INNER JOIN icd10 b ON b.icdid = a.icdid
                      INNER JOIN regpatient c ON c.regpid=a.regpid
                      INNER JOIN person d ON d.pid=a.create_id
                  WHERE a.regpid = ".$regpid." AND a.is_utama = 't'");

            $diag_t = $base->dbgetone("SELECT string_agg(b.kode || ' ' || b.nama|| ' - ('|| (CASE WHEN a.is_utama = 't' THEN 'Utama' ELSE 'Tambahan' END) ||') ','\n ') as nama
                  FROM patient_icd a
                      INNER JOIN icd10 b ON b.icdid = a.icdid
                      INNER JOIN regpatient c ON c.regpid=a.regpid
                      INNER JOIN person d ON d.pid=a.create_id
                  WHERE a.regpid = ".$regpid." AND a.is_utama <> 't'");
        
	    $data_px_sebelum = $base->dbQuery("SELECT regpid, is_inpatient FROM regpatient WHERE pid = $pid AND regpid < $regpid ORDER BY regpid DESC LIMIT 1");
	    if(!$data_px_sebelum->EOF){
		    $regpid_sebelum = $data_px_sebelum->fields['regpid'];
		    if($data_px_sebelum == 't'){
        	        $sql_soap = "SELECT * FROM kunjungan_dokter WHERE regpid = $regpid_sebelum ORDER BY tgl_kunjungan DESC LIMIT 1";
                	$rs_soap = $base->dbQuery($sql_soap);
	            } else {
        	        $sql_soap = "SELECT * FROM ops_diagnosa WHERE regpid = $regpid_sebelum ORDER BY diag_date DESC LIMIT 1";
                	$rs_soap = $base->dbQuery($sql_soap);
		    }

		    while(!$rs_soap->EOF){
	                $rs_soap->fields['subjective'] = htmlentities($rs_soap->fields['subjective']);
        	        $rs_soap->fields['objective'] = htmlentities($rs_soap->fields['objective']);
                	$rs_soap->fields['assesment'] = htmlentities($rs_soap->fields['assesment']);
                	$rs_soap->fields['planning'] = htmlentities($rs_soap->fields['planning']);
                	$rs_soap->fields['intruksi'] = htmlentities($rs_soap->fields['intruksi']);

			$s_cchpi= $this->getContents($rs_soap->fields['subjective'],'[CCHPI]','[/CCHPI]');
	                if ( isset($s_cchpi[0]) )
        	        {
                	    $penyakit_dahulunya = trim($s_cchpi[0]);
                	}

			$rs_soap->moveNext();
		    }
	    }

	    $tpl->Assign(array(
                'RELPATH'           => $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'],
                'ASLINA'           => $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'],
                'RND'               => rand(999, 999999),

		'REGNUM'	    => $rs_header->fields['no_reg'],						
                'DATA'              => $html_form_data,
                'RESULTS'           => $results,
                'MSG_ERR'           => $results_404,
                // 'DATA'              => $dom->saveHTML(),
		'PID_NEW'	    => $pid2,
                'ALID'              => $alid ?: $rs->fields['alid'],
		'IFORM'		    => $rs->fields['iform'],
		'MANDATORY_FOR_ICD10' => $mandatory_for_icd10,
		'SHOW_ICD10_ADMEDIKA' => $show_icd10_admedika == 't' ? '' : 'display:none;',
		'HIDE_ICD10_ADMEDIKA' => $show_icd10_admedika == 't' ? 'display:none;' : '',
                'PID'               => $pid,
                'REGPID'            => $regpid,
                'DPJP'              => $regData ? $regData->fields['dpjp'] : '',
		'DOC_ID'	    => $regData->fields['doctor_id'],
		'VTGL_MASUK'        => '',
		'VTGL_PULANG'       => '',   
	       'DEPT' => $rs_header->fields['name_formal'],
                // 'PROFILE_HEADER'    => $this->get_var('only_form_askep', false) ? '' : _getProfilePasientHeader($base, $pid, $regnum, $jwt, $regpid),
                'PROFILE_HEADER'    => ($this->get_var('only_form_askep', false) && $this->get_var('allow_profile') != 't') 
									? ''
									: _getProfilePasientHeader($base, $pid, $regnum, $jwt, $regpid),
                'NAV'               => $this->get_var('only_form_askep', false) ? '' : _getNav($base, $pid, $regnum, $jwt, $regpid),
                'class_hide'        => $this->get_var('only_form_askep', false) ? 'hidden' : '',
                'class_nav'         => $this->get_var('only_form_askep', false) ? 'col-xs-12 col-sm-1 no-padding' : 'col-xs-12 col-sm-2 no-padding',
                'class_nav_col'     => $this->get_var('only_form_askep', false) ? 'col-sm-12' : 'col-sm-10',
                'caller'            => $this->get_var('caller', false),
		'regnum'            => $regnum,
		'NO_REG'	    => $rsi->fields['no_reg'],
		'IHS_PASIEN' 	    => $rsi->fields['ihs_pasien'],
                'VTGL_REGIS'        => $regpid ? $base->dbGetOne("SELECT TO_CHAR(reg_date, 'DD-MM-YYYY') FROM regpatient WHERE regpid = ".$regpid) : '',
                'VWKT_REGIS'        => $regpid ? $base->dbGetOne("SELECT TO_CHAR(reg_date, 'HH24:MI') FROM regpatient WHERE regpid = ".$regpid) : '',
                'VDIAG_AWAL'        => $regpid ? $base->dbGetOne("SELECT referrer_notes FROM regpatient WHERE regpid = ".$regpid):'',
                'USERLOGIN'         => $base->dbGetOne("SELECT a.name_real FROM person a WHERE a.pid = ".$this->S['userdata']->pid),
                'RELIGION'          => $religion,
                'DISPDPJP'          => ($regData->fields['dpjp'] == $this->S['userdata']->pid || $this->S['userdata']->pid == 1) ? '' : 'none',
                'LAST_EDUCATION'    => $last_education,
		'opt_prognosis_term' => $opt_prognosis_term,
                'OPT_DAY'           => $dp->get_combo_option_date(date('d')),
                'OPT_MONTH'         => $dp->get_combo_option_month(date('m')),
                'OPT_YEAR'          => $dp->get_combo_option_year(date('Y'), date('Y') - 2, date('Y')),
                'DOCTOR_LIST' => str_replace(array('<select name="def_doc_id" >', '</select>'), array('',''), $rsd->getMenu2('def_doc_id','',true,false,0,'')),
                'NURSE_LIST' => str_replace(array('<select name="def_nurse_id" >', '</select>'), array('',''), $rsp->getMenu2('def_nurse_id','',true,false,0,'')),
                'FORMCODE' => $base->dbGetone("SELECT listcode FROM askep_list WHERE alid = '$alid'"),
                'FULL_DATE_INDO' => date('d') .' ' .$m[ltrim(date('m'),'0')]. ' '.date('Y'),
                'RSNAME'        => $base->dbGetOne("SELECT data FROM configs WHERE confname = 'company_name'"),
                'RSCITY'        => $base->dbGetOne("SELECT data FROM configs WHERE confname = 'city'"),
                'TTD_USER'      => $base->dbGetone("SELECT ttd FROM emp WHERE pid = '{$_SESSION['userdata']->pid}'"),
                'NAME_USER'     => $base->dbGetone("SELECT name_real FROM person WHERE pid = '{$_SESSION['userdata']->pid}'"),
		'HEADER'        => '',
		'opt_nurse2' => $opt_nurse2,
                'opt_doctor'    => $opt_doctor,
                'opt_nurse'     => $opt_nurse,
                'opt_emp'       => $opt_emp,
                'opt_doctor_dpjp'=> $opt_doctor_dpjp,
                'opt_nurse_login'=> $opt_nurse_login,
		'opt_emp2' => $opt_emp2,
                'DROBG'            => $dr_obg, #khusus form informasi bayi FMR
                'DIAG_LAHIR'            => $diagnosa_lahir, #khusus form informasi bayi FMR
                'HARI_LAHIR'            => $hari_lahir, #khusus form informasi bayi FMR
                'TGL_LAHIR1'            => $tgl_lahir, #khusus form informasi bayi FMR
                'JAM_LAHIR'            => $jam_lahir, #khusus form informasi bayi FMR
                'JK_LAHIR'            => $jk, #khusus form informasi bayi FMR
                'ANAK_KE'            => $anak_ke, #khusus form informasi bayi FMR
                'BB_LAHIR'            => $bb_lahir, #khusus form informasi bayi FMR
                'PANJANG_LAHIR'            => $panjang_lahir, #khusus form informasi bayi FMR
                'LK_LAHIR'            => $lk_lahir, #khusus form informasi bayi FMR
                // 'LP_LAHIR'            => $lp_lahir, #khusus form informasi bayi FMR
                'LD_LAHIR'            => $ld_lahir, #khusus form informasi bayi FMR
                'PREG_A'            => $preg_a, #khusus form informasi bayi FMR
                'PREG_P'            => $preg_p, #khusus form informasi bayi FMR
                'KAMAR_BAYI'            => $kamar_bayi, #khusus form informasi bayi FMR
                'GOLDAR'                => $goldar, #khusus form informasi bayi FMR
                'MELAHIRKAN'                => $lahir, #khusus form informasi bayi FMR

                'UMUR'          => $umur,//." Tahun",
                'VUMUR'          => $umur,//." Tahun",
                'ALAMAT'    => $rsi->fields['addr_str1'],
                'ADDR_STR'  => $rsi->fields['addr_str1'],
                'NO_HP'        => $rsi->fields['mobile_nr1'],
                'KECAMATAN'        => $rsi->fields['kecamatan'],
                'KELURAHAN'        => $rsi->fields['kelurahan'],
                'KABUPATEN'        => $rsi->fields['kabupaten'],
                'SEX'              => $rs_header->fields['sex'] == 'f' ? 'Perempuan' : 'Laki - Laki',
                'MALE_FEMALE'       => $rs_header->fields['sex'] == 'f' ? 'Perempuan' : 'Laki - Laki',
                'VNO_KAMAR' => $rs_header->fields['room_prefix'],
                'PENDIDIKAN'    => $last_education2,
                'PEKERJAAN'     => ($rsi->fields['title'] == 'Tn.' || $rsi->fields['title'] == 'Ny.' || $rsi->fields['title'] == 'Nn.') ? $rsi->fields['job'] : $rsi->fields['kerja_ayah'] ,
                'VJOB'     => ($rsi->fields['title'] == 'Tn.' || $rsi->fields['title'] == 'Ny.' || $rsi->fields['title'] == 'Nn.') ? $rsi->fields['job'] : $rsi->fields['kerja_ayah'] ,
                'JOB'     => ($rsi->fields['title'] == 'Tn.' || $rsi->fields['title'] == 'Ny.' || $rsi->fields['title'] == 'Nn.') ? $rsi->fields['job'] : $rsi->fields['kerja_ayah'] ,

		'NO_KTP' => $rsi->fields['nat_id_nr'],
		'KELUHAN_UTAMA'   => $keluhan_utamanya,
		'PENYAKIT_DAHULU' => $penyakit_dahulunya != '' ? $penyakit_dahulunya : '',
                'RENCANA_TERAPI' => $terapinya != '' ? $terapinya : '',
                        'AGAMA'         => $rsi->fields['religion'],
                'SUKU'          => $rsi->fields['ethnic_orig'],
                'NAME_REAL' => $rsi->fields['name_real'],
                'BASEURL' => $base->kcfg['url'],
                'NO_RM'             => $this->get_medical_record_id($pid),
                'TGL_LAHIR'             => date('d-m-Y',strtotime($birth)),

                'ROOM_NAME'             => ($rs_header->fields['code_inpatient'] == 'IP' ? $rs_header->fields['class_name'].' - '.$rs_header->fields['bed_prefix'] : $rs_header->fields['name_formal']),
                'V_PETH'            => ' ',
                'RELPATH2'         => $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'],
                'TEMPAT_LAHIR' => $rsi->fields['birth_place'],
                'PROVINSI'  => $rsi->fields['addr_province'],
                'WNI'   => $rsi->fields['citizenship'],
                 # B: Data konsul internal
                'KONS_DR_TUJU'      => ($dk_dr_tuju !='')? $dk_dr_tuju : '-',
                'KONS_DR_DARI'      => ($dr_dari !='')? $dr_dari : '-',
                'KONS_KONSUL'       => ($dk_konsul !='')? $dk_konsul : '-',
                'KONS_DIAG'         => ($dk_diag !='')? $dk_diag : '-',
                'KONS_RENCANA'      => ($dk_rencana !='')? $dk_rencana : '-',	
                #checkbox
                'KONS_LAB'          => ($dk_lab !='')? $dk_lab : '',
                'KONS_USG'          => ($dk_usg !='')? $dk_usg : '',
                'KONS_EKG'          => ($dk_ekg !='')? $dk_ekg : '',
                'KONS_THORAX'       => ($dk_foto !='')? $dk_foto : '',
                'KONS_CT'           => ($dk_scan !='')? $dk_scan : '',
                'KONS_LAIN'         => ($dk_ll !='')? $dk_ll : '',
                #checkbox

                'KONS_HASIL_LAIN'   => ($dk_hasil_lain !='')? $dk_hasil_lain : '-',
		'KELUHAN_UTAMA' => $keluhan_utamanya != '' ? $keluhan_utamanya : '',
                'PENYAKIT_DAHULU' => $penyakit_dahulunya != '' ? $penyakit_dahulunya : '',
                'DIAG_TEXT'              => $diagnosis_freetext,
                'STATUS_GENERALIS'      => $status_generalis,
                'SUBJECTIVE_DOKTER' => $summary_subjective,
                'OBJECTIVE_DOKTER' => $summary_objective,
                'ASSESMENT_DOKTER' => $summary_assesment,
                'PLANNING_DOKTER' => $summary_planning,
                'TERAPI_TXT'            => $rencana_terapi,
                #checkbox
                'KONS_KONS1'        => ($dk_kons1 !='')? $dk_kons1 : '',
                'KONS_KONS2'        => ($dk_kons2 !='')? $dk_kons2 : '',
                'KONS_KONS3'        => ($dk_kons3 !='')? $dk_kons3 : '',
                #checkbox
                # E: Data konsul internal
		'KTL_SS' 	=> ($rs_header->fields['did'] == 5 OR $rs_header->fields['did'] == 18) ? '736372004' : '736271009',
                'R_RAWAT'       => $rs_header->fields['class_name'],
                'NAMA_DOKTER'   => $drDPJP->fields['nm_dpjp'], 
		'PATIENT_NAME'      => $base->dbGetOne("SELECT name_real FROM person WHERE pid = $pid"),
		'PATIENT_NAME_SATUSEHAT'      => $base->dbGetOne("SELECT satusehat_nama FROM person WHERE pid = $pid"),
		'DPJP' => $drDPJP->fields['nm_dpjp'],
		'IHS_DPJP' => $drDPJP->fields['ihs_dpjp'],
                'JENIS_KELAMIN'              => $rs_header->fields['sex'] == 'f' ? 'Perempuan' : 'Laki - Laki',
                'VDATE_NOW' => date('d-m-Y'),
                'VTIME_NOW' => date('H:i'),
								'PATH_ASSETS'               => '',
								'IS_USE_ESIGN_CONFIGS' => (!empty($this->S['userdata']->esign_configs)) ? 't' : 'f',
                'VKETPAS' => $rs_header->fields['name_formal'],
		'VDIAG_ICD10' => $diagnosis_icd10,
		'opt_antibiotik' => $opt_antibiotik,
		'VUSER_ID' => $this->S['userdata']->pid,
		'DPJP_ID'   => $rs_header->fields['dpjp'],
                'IS_DOK_NEED_ACCESS' => $is_doc_need_access ? 't' : 'f',
		'IS_DOC' => $isDoc,
		'VDIAG_U'       => ($diag_u == '')? '&nbsp;' : $diag_u,
                'VDIAG_T'       => ($diag_t == '') ? '&nbsp;' : $diag_t,
		'DISP_BPJS' => $is_bpjs == 1 ? 'display: none;' : '',
                // PF-223790-TC91204-CR_2400_-_Penyederhanaan_Fitur_Resume_Medis_Rawat_Jalan[AI] START
                'MY_ALID'       => $my_alid,
                'IS_SUPERADMIN' => $is_superadmin ? 't' : 'f',
		// PF-223790-TC91204-CR_2400_-_Penyederhanaan_Fitur_Resume_Medis_Rawat_Jalan[AI] END
		'MYJSON' => 'null',
            ));

	      if ($kode_askep_satusehat == 'FSMIX00028') {

                        // default output
                        $tgl_masuk_ss = '';
                        $doc_ss       = 0;
                        $ltl          = '';
                        $ltl_text     = '';

                        $regpid = (int) $regpid;

                        // tentukan registrasi mana yang dibaca SPRI-nya
                        if ($is_ranap == 't') {
                                $pid = (int) $pid;
                                $regpid_spri = (int) $base->dbGetOne(
                                        "SELECT regpid FROM regpatient
                                        WHERE pid = $pid AND regpid < $regpid AND current_dept_nr <> 5
                                        ORDER BY regpid DESC LIMIT 1"
                                );
                        } else {
                                $regpid_spri = $regpid;
                        }

                        // baca SPRI (alid 481)
                        $data_raw = null;
                        if ($regpid_spri > 0) {
                                $rs_spri = $base->dbQuery("SELECT adlid, data_json FROM askep_data_list WHERE regpid = $regpid_spri AND alid = 481");
                                if ($rs_spri && !$rs_spri->EOF) {
                                        $decoded = json_decode($rs_spri->fields['data_json'], true);
                                        if (is_array($decoded)) {
                                                $data_raw = $decoded;
                                        }
                                }
                        }

                        if ($data_raw !== null) {
                                // --- ada SPRI: Rujukan Internal Rawat Inap ---
                                $tgl_masuk_ss = isset($data_raw['tanggalmasuk']) ? $data_raw['tanggalmasuk'] : '';
                                $dokter       = isset($data_raw['dokter_rawat']) ? (int) $data_raw['dokter_rawat'] : 0;
                                $doc_ss       = $dokter ? $base->dbGetOne("SELECT ihs_nakes FROM person WHERE pid = $dokter") : 0;
                                $ltl          = '737481003';
                                $ltl_text     = 'Rujukan Internal Rawat Inap';
                        } elseif ($is_ranap != 't') {
                                // --- non-ranap & tidak ada SPRI: cari rujukan konsultasi ---
                                $rs_kontrol = $base->dbQuery(
                                        "SELECT a.* FROM (
                                                SELECT TO_CHAR(reg_date, 'DD-MM-YYYY') AS tgl_kontrol, b.ihs_nakes AS doctor_id
                                                FROM regpatient a
                                                JOIN person b ON a.doctor_id = b.pid
                                                WHERE referral_registration = $regpid AND current_dept_nr <> 5
                                                UNION ALL
                                                SELECT TO_CHAR(tgl_janji, 'DD-MM-YYYY') AS tgl_kontrol, b.ihs_nakes AS doctor_id
                                                FROM perjanjian a
                                                JOIN person b ON a.doctor_id = b.pid
                                                WHERE regpid = $regpid
                                        ) a"
                                );

                                if ($rs_kontrol && !$rs_kontrol->EOF) {
                                        $tgl_masuk_ss = $rs_kontrol->fields['tgl_kontrol'];
                                        $doc_ss       = $rs_kontrol->fields['doctor_id'];
                                        $ltl          = '11429006';
                                        $ltl_text     = 'Rujukan Internal Konsultasi';
                                } else {
                                        // --- kontrol ulang: BPJS vs non-BPJS ---
                                        if ($is_bpjs == 1) {
                                                $rs_kontrol = $base->dbQuery(
                                                        "SELECT TO_CHAR(tgl_kontrol, 'DD-MM-YYYY') AS tgl_kontrol, d.ihs_nakes AS doctor_id
                                                FROM regpatient a
                                                JOIN vclaim_rencana_kontrol_inap b ON a.no_sep = b.sep
                                                JOIN emp c ON b.kode_dpjp::integer = c.kd_dpjp
                                                JOIN person d ON c.pid = d.pid
                                                WHERE a.regpid = $regpid"
                                                );
                                        } else {
                                                $rs_kontrol = $base->dbQuery(
                                                        "SELECT TO_CHAR(tgl_janji, 'DD-MM-YYYY') AS tgl_kontrol, b.ihs_nakes AS doctor_id
                                                FROM perjanjian a
                                                JOIN person b ON a.doctor_id = b.pid
                                                WHERE a.notes LIKE '% dari regpid $regpid%'"
                                                );
                                        }

                                        if ($rs_kontrol && !$rs_kontrol->EOF) {
                                                $tgl_masuk_ss = $rs_kontrol->fields['tgl_kontrol'];
                                                $doc_ss       = $rs_kontrol->fields['doctor_id'];
                                                $ltl          = '185389009';
                                                $ltl_text     = 'Rujukan Internal Kontrol Ulang';
                                        }
                                }
                        }

                        $tpl->Assign(array(
                                'TGL_MASUK_SS' => $tgl_masuk_ss,
                                'DOC_SS'       => $doc_ss ? $doc_ss : 0,
                                'NS_TTV'       => (isset($ns_ttv) && $ns_ttv) ? $ns_ttv : 0,
                                'LTL_TEXT'     => $ltl_text,
                                'LTL1'         => ($ltl == '737481003') ? 'selected' : '',
                                'LTL2'         => ($ltl == '185389009') ? 'selected' : '',
                                'LTL3'         => ($ltl == '11429006')  ? 'selected' : '',
                                'LTL4'         => ($ltl == '737481004') ? 'selected' : '',
                                'LTL5'         => ($ltl == '737492002') ? 'selected' : '',
                        ));
                }

        //combo buat tenaga medis by rino 
        $sql_tenaga = "SELECT title,tmid FROM tenaga_medis WHERE status<>1";
        $rs_tenaga = $base->dbquery($sql_tenaga);
        $rs_tenaga2 = "";
		while(!$rs_tenaga->EOF){
        		$rs_tenaga2 .= '<option value="'.$rs_tenaga->fields['title'].'">'
            		.$rs_tenaga->fields['title'].
         		'</option>';
    		$rs_tenaga->movenext();
		}
		$rs_tenaga2 .= '<option value="dokter">Dokter</option>';
               
        $tpl->assign('COM_TENAGA_MEDIS',$rs_tenaga2);
		// khusus
		$slt_tegmed = "";
		$sql_tegmed = "SELECT a.pid, a.name_real, b.title
                    FROM person a 
                    JOIN tenaga_medis b ON a.tmid = b.tmid
                    WHERE a.tmid IN (15,16,17,18,20)
                    UNION
                    SELECT a.pid, a.nama AS name_real, 'dokter'
                    FROM list_dokter_perawat a
                    where a.is_doctor IS TRUE
                    ORDER BY pid ASC;";
		$rs_tegmed = $base->dbquery($sql_tegmed);
		
		while(!$rs_tegmed->EOF){
	           $slt_tegmed .= '<option value="'.$rs_tegmed->fields['pid'].'" 
                        data-title="'.$rs_tegmed->fields['title'].'">'
                        .$rs_tegmed->fields['name_real'].
                     '</option>';	
		   $rs_tegmed->movenext();
		}
		$tpl->assign('opt_khusus_new', $slt_tegmed);           

		$alids_resume_str = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'alids_resume'");
		$alids_resume_arr = explode(',', $alids_resume_str);
		$alids_resume_arr = array_map('trim', $alids_resume_arr);

	   if (in_array($alid, $alids_resume_arr) ) 
            {
                $reg_date = $regpid ? $base->dbGetOne("SELECT TO_CHAR(COALESCE(b.reg_date, a.reg_date), 'DD-MM-YYYY') AS tgl_masuk
                                                        FROM regpatient a
                                                        LEFT JOIN regpatient b ON a.referral_registration = b.regpid
							WHERE a.regpid = ".$regpid) : '';

		if (in_array($alid, $alids_resume_arr) && $rs_header->fields['ifirm_id'] == 1000) {
			$reg_date_new = $base->dbGetOne("SELECT TO_CHAR(tgl_sep, 'DD-MM-YYYY') FROM regpatient WHERE regpid = " . $regpid);
		} else {
			$reg_date_new = $base->dbGetOne("select TO_CHAR(a.reg_date, 'DD-MM-YYYY') from regpatient a where a.regpid = " . $regpid);
		}
		
		$discharge_date = $regpid ? $base->dbGetOne("SELECT TO_CHAR(discharge_date, 'DD-MM-YYYY') FROM regpatient WHERE regpid = ".$regpid) : '';

								$data_pemeriksaan_fisik = $base->dbQuery("
                SELECT * FROM
	                (SELECT objective,regpid,create_time
	                  FROM ops_diagnosa
	                UNION ALL
	                  SELECT objective,regpid,create_time
	                  FROM kunjungan_dokter
	                ) x
	              WHERE x.regpid = ".$regpid."
	              ORDER BY x.create_time DESC
	              LIMIT 1
	              ");
								
								if($rs_header->fields['code_inpatient'] == 'IP'){
									$data_pem = getContents($data_pemeriksaan_fisik->fields['objective'],'[OBSER]','[/OBSER]');

								}else{
									$data_pem = '';
									$diag_u = '';
									$diag_t = '';
								}
								
		// add by man
		$sql_cek_procedure = $base->dbGetOne("SELECT a.reg_procedure FROM regpatient a WHERE a.regpid = $regpid");
		$sql = "SELECT b.name_formal, c.name_real AS doctor, TO_CHAR(a.discharge_date, 'DD-MM-YYYY') as discharge_date, b.did
                    FROM regpatient a
                    LEFT JOIN department b ON a.current_dept_nr = b.did
                    LEFT JOIN person c ON a.doctor_id = c.pid
		    WHERE a.pid = $pid ORDER BY reg_date DESC";
		
		$rs_alid5 = $base->dbQuery($sql);

		$tgldocumentnya = $base->dbGetOne("SELECT  TO_CHAR(tanggal, 'DD-MM-YYYY')  FROM askep_data_list a WHERE a.regpid = " . $regpid);

		$json_khusus = $base->dbGetOne("SELECT data_json FROM askep_data_list a WHERE a.pid = $pid AND a.alid = 893 ORDER BY a.adlid DESC LIMIT 1");
		
		$data_khusus = json_decode($json_khusus, true);
		$json_khusus = str_replace('`', '\`', $json_khusus);

		// cek apakah ada IGD
		$cek_igd = $base->dbGetOne("SELECT count(*) FROM regpatient WHERE pid = $pid AND current_dept_nr = 18");
		
		// keluhan utma khusus IGD
		$txt_keluhan = '';

		if($cek_igd > 0 && $sql_cek_procedure == 'Unit darurat'){
			$txt_keluhan .= 'Keluhan Utama : ' . $data_khusus['Inputan3'] . '\n';
			$txt_keluhan .= 'Riwayat Penyakit Sekarang : ' . $data_khusus['Inputan4'] . '\n';
			$txt_keluhan .= 'Riwayat Kesehatan Pasien : ' . $data_khusus['Inputan6'];

		}

		// get all poli
		if($sql_cek_procedure == 'Unit darurat'){
                $dt_poli_man = $base->dbGetOne("SELECT regpid
                                        FROM regpatient
                                WHERE pid = $pid
                                AND (
                                        current_dept_nr = 18
                                OR current_dept_nr IN (
                                        2,3,4,6,7,8,9,10,11,12,13,14,17,19,20,21,22,24,25,28,
                                        30,31,32,34,35,36,37,38,66,112,119,120,121,122,123,125,
                                        126,127,128,129,130,131,132,133,134,135,136,138,147,154,
                                        158,160,162,163,164,165,166,172,185,186,187,188,201)
                                 )
                                ORDER BY reg_date DESC;
                ");

		
		}else if($sql_cek_procedure == 'Unit Rawat Jalan'){
		$sql_query_man_poli = "SELECT 
  (
    CASE WHEN a.is_discharged = 't' THEN to_char(a.discharge_date, 'DD Mon YYYY') ELSE 'Pasien masih dalam perawatan' END
  ) AS discharge_date, 
  (
    CASE WHEN a.is_inpatient = 'f' THEN (
      CASE WHEN a.current_dept_nr = 26 THEN c.name_formal || a.history ELSE c.name_formal END
    ) ELSE COALESCE(d.class_name, '') || ' - ' || COALESCE(d.room_prefix, '') || ' ' || COALESCE(d.room_nr, '') || ' - ' || COALESCE(d.bed_nr :: VARCHAR, '') END
  ) AS ruang, 
  e.name_real AS docname, 
  f.ifirm_name, 
  g.ifirm_name AS ifirm_member, 
  a.nopeg, 
  a.no_sep, 
  a.nama_pegawai, 
  a.bagian, 
  a.subgroup, 
  a.hub_pegawai, 
  a.referrer_notes AS diag, 
  h.name_real AS usercreate, 
  (
    CASE WHEN a.req_hcid = NULL THEN '' ELSE i.class_name END
  ) detail_reqclass, 
  f.ifirm_id, 
  j.plname, 
  k.pmcode, 
  (
    CASE WHEN a.referrer_dr = 'Keinginan Sendiri' THEN 'Keinginan Sendiri' WHEN a.referrer_dr = 'Dalam R.S.' THEN get_doctor_name(a.referrer_internal_dr) --(SELECT name_real FROM person where pid = a.referrer_internal_dr)
    WHEN a.referrer_dr = 'Dari Luar' THEN a.referrer_name ELSE a.referrer_dr END
  ) AS detail_rujuk, 
  (
    CASE WHEN b.title = 'By.' THEN (
      SELECT 
        mompid 
      FROM 
        mom_child 
      WHERE 
        childpid = b.pid 
        AND child_regpid = a.regpid
    ) END
  ) AS detail_mom_child, 
  a.doctor_id AS dpjp_id, 
  a.reg_procedure AS prosedur_masuk, 
  COALESCE(
    'OP#' || l.no_reg || '<br>' || m.name_formal || '<br>' || n.name_real, 
    '-'
  ) AS prosedur_reg,
l.regpid as asal_regpid 
FROM 
  regpatient a 
  INNER JOIN person b ON b.pid = a.pid 
  INNER JOIN department c ON c.did = a.current_dept_nr 
  LEFT JOIN vhotel_allbed d ON d.hbid = a.current_bed_nr 
  LEFT JOIN person e ON e.pid = a.doctor_id 
  LEFT JOIN insurance_firm f ON f.ifirm_id = a.ifirm_id 
  LEFT JOIN insurance_firm g ON g.ifirm_id = a.firm_member 
  INNER JOIN person h ON h.pid = a.create_id 
  LEFT JOIN hotel_class i ON i.hcid = a.req_hcid 
  LEFT JOIN promo_list j ON a.plid = j.plid 
  LEFT JOIN promo_member k ON a.pmid = k.pmid 
  LEFT JOIN regpatient l ON a.referral_registration = l.regpid 
  LEFT JOIN department m ON l.current_dept_nr = m.did 
  LEFT JOIN person n ON l.doctor_id = n.pid 
WHERE 
  a.regpid = $regpid";
		$dt_poli_man_2 = $base->dbQuery($sql_query_man_poli); 
			$dt_poli_man = $dt_poli_man_2->fields['asal_regpid'];	
		}else{
		
		}

		/*if($this->S['userdata']->pid == 1){
			echo $sql_cek_procedure;
			echo $dt_poli_man_2->fields['asal_regpid'];
		//	echo $dt_poli_man;exit;
		//echo $data_khusus['Inputan3'];exit;
		
		}*/

		if (in_array($alid, array(880, 883, 903, 904))) {
                  $tgl_plng = $regpid ? $base->dbGetOne("SELECT TO_CHAR(validator_date, 'DD-MM-YYYY') FROM regpatient WHERE regpid = ".$regpid) : '';
                } else {

		$tgl_plng = $base->dbGetOne("
   			 SELECT
       	 			TO_CHAR(
            			COALESCE(r.discharge_date, CURRENT_DATE),
            			'DD-MM-YYYY'
        		) AS tgl_plng
    			FROM regpatient r
    			WHERE r.regpid = $regpid
			");
		}
				
                $tpl->Assign(array(
                    'VTGL_MASUK'    => $regpid ? $base->dbGetOne("SELECT TO_CHAR(reg_date, 'DD-MM-YYYY') FROM regpatient WHERE regpid = ".$regpid) : '',
                    'VTGL_PULANG'   => date('d-m-Y'),
                    'VTGL_MASUK2'   => $reg_date_new,
                    'VTGL_PULANG2'  => $discharge_date == '' ? date('d-m-Y') : $discharge_date,
		    'VPEMFISIK'	    => ($data_pem == '')? '&nbsp;' : $data_pem,
		    'VDIAG_U'	    => ($diag_u == '')? '&nbsp;' : $diag_u,
		    'VDIAG_T'	    => ($diag_t == '') ? '&nbsp;' : $diag_t,
		    'VTGL_DOKUMEN' => $tgl_plng == '' ? date('d-m-Y') : $tgl_plng,
		    'VDIDNYA' => $rs_alid5->fields['did'],
		    'VTXT_KELUHAN_IGD' => str_replace('`', '\`', json_encode($txt_keluhan)),
		    'VDATA_KHUSUS' => $json_khusus ,
		    'VCEK_IGD' => $cek_igd,
		    'VIGD_ROW' => $dt_poli_man,
		    'VCEK_PROCEDURE_PATIENT' => $sql_cek_procedure,
		    'KELUHAN_UTAMA' => $keluhan_utamanya != '' ? $keluhan_utamanya : '',
                    'PENYAKIT_DAHULU' => $penyakit_dahulunya != '' ? $penyakit_dahulunya : '',
                    'RENCANA_TERAPI' => $terapinya != '' ? $terapinya : '',
                ));
            }
            $this->askep_ppa($base,$tpl);
            $this->exec_askep_load_hook($base, (object) $rs->fields, $tpl);
            $tpl->echoParsedPage();

            // FT-226236-Melakukan_penyesuaian_terhadap_jadwal_imunisasi_pada_tabbing_medical_notes[AI] START
            if ($rs->fields['listcode'] === '9808-958747') {
                $rs_imu = $base->dbQuery("SELECT data_json FROM imunisasi_pasien WHERE pid = $pid");
                if (!$rs_imu->EOF && $rs_imu->fields['data_json']) {
                    echo '<script>(function(){var _d=' . $rs_imu->fields['data_json'] . ';if(!_d)return;$("td[data-namespace]").each(function(){var ns=this.dataset.namespace.replace(/\./g,"_"),$c=$(this);$c.find("input[data-namespace-field]").each(function(){var key=ns+"_"+this.dataset.namespaceField;if(!_d.hasOwnProperty(key)||_d[key]==null)return;var v=_d[key];$(this).val(v);if(this.dataset.namespaceField==="filled"){$c.find("button.btn.trigger").attr("data-filled",String(v==="t"));}});});})();</script>';
                }
            }
            // FT-226236-Melakukan_penyesuaian_terhadap_jadwal_imunisasi_pada_tabbing_medical_notes[AI] END

        } /*}}}*/

        function sub_apiSaveAskepForm (&$base) /*{{{*/
        {
            //myprint_r($this->Q);
            $adlid = intval($this->get_var('adlid'));
            $final = $this->get_var('final') == 'yes' ? 't' : 'f';
            $butuh_verif = $this->get_var('butuh_verif','f');
            //if($this->S['userdata']->pid == 1) $base->db->debug = true;

            // FT-230094-Melakukan_penyesuain_terhadap_fitur_untuk_melakukan_perbaikan_data_medis_pasien[AI] START
            $rs_cfg_batal_final = $base->dbQuery("SELECT confname, data FROM configs_rs WHERE confname IN ('enable_batal_final_document', 'pid_batal_final_document')");
            $enable_batal_final_document = 'f';
            $pid_batal_final_document = '';
            while (!$rs_cfg_batal_final->EOF)
            {
                if ($rs_cfg_batal_final->fields['confname'] == 'enable_batal_final_document') $enable_batal_final_document = $rs_cfg_batal_final->fields['data'];
                if ($rs_cfg_batal_final->fields['confname'] == 'pid_batal_final_document') $pid_batal_final_document = $rs_cfg_batal_final->fields['data'];
                $rs_cfg_batal_final->moveNext();
            }
            $pid_batal_final_document_array = array_map('intval', array_map('trim', explode(',', $pid_batal_final_document)));
            $skip_modify_id_on_save = ($enable_batal_final_document == 't' && in_array($this->S['userdata']->pid, $pid_batal_final_document_array));
            // FT-230094-Melakukan_penyesuain_terhadap_fitur_untuk_melakukan_perbaikan_data_medis_pasien[AI] END

            if ($adlid != 0)
                $sql = "SELECT * FROM askep_data_list WHERE adlid = ".$adlid;
            else
                $sql = "SELECT * FROM askep_data_list WHERE 1 = 2";

            $rs = $base->dbQuery($sql);

            //B: Coba save file gambar
            
            //E: Coba save file gambar

            $data_askep = $this->P;
            
            $id_askep = $this->get_var('alid', '', 'int');
	    $data_regpid = $this->get_var('regpid', '', 'int');

	   $kode_askep_satusehat = $base->dbGetOne("SELECT kode_askep_satusehat FROM askep_list where alid = $id_askep");
       $rsaskepmeta = $base->dbQuery("SELECT hook_module, hook_fn_save, hook_fn_load FROM askep_list WHERE alid = $id_askep");
           // FT-226236-Melakukan_penyesuaian_terhadap_jadwal_imunisasi_pada_tabbing_medical_notes[AI] START
           $listcode_imu = $base->dbGetOne("SELECT listcode FROM askep_list WHERE alid = $id_askep");
           // FT-226236-Melakukan_penyesuaian_terhadap_jadwal_imunisasi_pada_tabbing_medical_notes[AI] END

            if($kode_askep_satusehat == 'FSMIX00028') //hardcode karena id askep RESUME MEDIS DI MASTER V5 ADALAH 5
            { 
                if($data_askep['diet_compo'] != ''){
                    $update_reg = $base->dbQuery("UPDATE regpatient SET instruksi_pulang = '{$data_askep['diet_compo']}' WHERE regpid = ".$data_regpid);
                }
            }

            if($id_askep == '922' && $final == 't') //hardcode karena id askep surat rujukan external
            {
                $dok_id = $data_askep['doctor_ttd'];
                $tujuan_pelayanan = '';
                $diag_perujuk = $data_askep['diagnosa'];
                $alasan_perujuk = $data_askep['alasan_dirujuk1'];
                $create_id = $this->S['userdata']->pid;

                $q_i = "INSERT INTO history_re(regpid, doctor_id, tujuan_pelayanan, diag_perujuk, alasan_perujuk, create_id, create_time) 
                                    VALUES($data_regpid, $dok_id, '$tujuan_pelayanan', '$diag_perujuk', '$alasan_perujuk', $create_id, 'NOW()')";
                $ins_history = $base->dbQuery($q_i);
            }

						// $base->db->debug = true;
						//B: Coba save file gambar

						//      $get_rand_number = $this->UniqueRandomNumbersWithinRange(0,25,5);
						//      echo implode('',$get_rand_number);
						//      die();

						//    $this->myprint_r($this->P);
						//   die();

						//$this->myprint_r($this->P['paraf_4']);
						if($adlid != 0){
								$data_adlid = $adlid;
						}else{
								$data_adlid = $base->dbGetOne("SELECT nextval('askep_data_list_adlid_seq') as adlid");
						}

						foreach($this->P as $k=>$v){
								if(is_array($v)){
										$this->P[$k] = $this->sub_get_array_image($base, $data_adlid, $this->get_var('regpid'), $v, $k);
								}else{
										$cek_data_64 = $this->is_base64_encoded($v);
										if ( $cek_data_64 == true ) {
												$this->P[$k] = ($this->P[$k] == '') ? '' :  $this->convert_base64_to_jpeg($base, $data_adlid, $this->get_var('regpid'), $v, $k);
										}
								}
						}

						// $this->P['paraf_4'] = ($this->P['paraf_4'] == '') ? '' :  $this->convert_base64_to_jpeg($base, $data_adlid, $this->get_var('regpid'), $this->P['paraf_4'], 'paraf4');
						//$this->P['paraf_3'] = ($this->P['paraf_3'] == '') ? '' :  $this->convert_base64_to_jpeg($base, $data_adlid, $this->get_var('regpid'), $this->P['paraf_3'], 'paraf3');
						//$this->myprint_r($this->P['paraf_4']);
						//die("test");

						//E: Coba save file gambar

            $signature_name_arr = $this->get_var('signature_name_arr', array());
            $signer_id_arr = $this->get_var('signer_id_arr', array());
            $signer_name_arr = $this->get_var('signer_name_arr', array());
            $data_signer = array();
            for ($i = 0; $i < count($signature_name_arr); $i++) {
              $data_signer[$signature_name_arr[$i]] = array(
                'signer_id' => $signer_id_arr[$i],
                'signer_name' => $signer_name_arr[$i],
              );
            }

						 $data_json = $this->P;
						 unset($data_json['adlid']);
                         $this->exec_askep_save_hook($base, (object) $rsaskepmeta->fields, ($adlid == 0), $data_json);
						 $data_json = json_encode($data_json, JSON_UNESCAPED_UNICODE);
						 $rec = array(
								'adlid'     => $data_adlid, // Coba save file gambar
								'alid'          => $this->get_var('alid'),
								'regpid'        => $this->get_var('regpid'),
								'pid'           => $this->get_var('pid'),
								'data_json'     => $data_json,
								'tanggal'       => 'NOW()',
								'modify_id'     => $this->S['userdata']->pid,
								'is_final'      => $final,
								'butuh_verif'   => $butuh_verif,
								'data_signer'   => json_encode($data_signer),
						);

						if ($final == 't') {
							$rec['final_id'] = $this->S['userdata']->pid;
							$rec['final_time'] = 'now()';
						}

            //myprint_r($rec);

            if ($adlid != 0)
            {
                $sqlb = "SELECT * FROM askep_data_list_backup WHERE 1 = 2";
                $rsb = $base->dbQuery($sqlb);

                $recb = $rs->fields;
                $recb['delete_id']      = $this->S['userdata']->pid;
                $recb['delete_note']    = 'Update';


		$recb['data_terbaru_json'] = $data_json;
                $recb['ip_address'] = $this->get_var('ip_address_user');
                $sqlb = $base->db->GetInsertSQL($rsb, $recb);
                $ok = $base->dbQuery($sqlb);

                if ($ok)
                {
                    // FT-230094-Melakukan_penyesuain_terhadap_fitur_untuk_melakukan_perbaikan_data_medis_pasien[AI] START
                    if ($skip_modify_id_on_save) {
                        unset($rec['modify_id']);
                        unset($rec['tanggal']);
                    } else {
                        $rec['modify_id'] = $this->S['userdata']->pid;
                        $rec['modify_time'] = 'NOW()';
                    }
                    // FT-230094-Melakukan_penyesuain_terhadap_fitur_untuk_melakukan_perbaikan_data_medis_pasien[AI] END

                    $sql = $base->db->GetUpdateSQL($rs, $rec);
                    $ok = $base->dbQuery($sql);
                }

                // dibuat untuk kebutuhan history dokumen
                if($final == 't'){
                    $sqlb = "SELECT * FROM askep_data_list_backup WHERE 1 = 2";
                    $rsb = $base->dbQuery($sqlb);

                    $recb = $rec;
		    $recb['create_id']      = $this->S['userdata']->pid;
                    $recb['delete_id']      = $this->S['userdata']->pid;
                    $recb['delete_note']    = 'Update';

                    $recb['ip_address'] = $this->get_var('ip_address_user');
                    $sqlb = $base->db->GetInsertSQL($rsb, $recb);
                    $ok = $base->dbQuery($sqlb);
                }
            }
            else
            {
                $rec['create_id']   = $this->S['userdata']->pid;

                $sql = $base->db->GetInsertSQL($rs, $rec);
                $ok = $base->dbQuery($sql);
            }

            if ($ok)
                // PF-223790-TC91204-CR_2400_-_Penyederhanaan_Fitur_Resume_Medis_Rawat_Jalan[AI] START
                $ret = array('result' => 'ok', 'adlid' => isset($data_adlid) ? $data_adlid : 0);
                // PF-223790-TC91204-CR_2400_-_Penyederhanaan_Fitur_Resume_Medis_Rawat_Jalan[AI] END
            else
                $ret = array('result'   => 'DB error');

            // FT-226236-Melakukan_penyesuaian_terhadap_jadwal_imunisasi_pada_tabbing_medical_notes[AI] START
            if ($ok && $listcode_imu === '9808-958747' && $final == 't') {
                $pid_save = intval($this->get_var('pid'));
                $uid      = $this->S['userdata']->pid;
                $imu_data = json_decode($data_json, true);
                foreach (array('regpid','pid','regnum','alid','adlid','final','butuh_verif') as $_sf) {
                    unset($imu_data[$_sf]);
                }
                $imu_json = json_encode($imu_data, JSON_UNESCAPED_UNICODE);
                $q_upsert = "INSERT INTO imunisasi_pasien (pid, regpid, data_json, create_id, create_time, modify_id, modify_time)
                    VALUES ($pid_save, $data_regpid, " . $base->db->qstr($imu_json) . ", $uid, NOW(), $uid, NOW())
                    ON CONFLICT (pid) DO UPDATE SET
                        regpid      = EXCLUDED.regpid,
                        data_json   = EXCLUDED.data_json,
                        modify_id   = EXCLUDED.modify_id,
                        modify_time = EXCLUDED.modify_time";
                $base->dbQuery($q_upsert);
            }
            // FT-226236-Melakukan_penyesuaian_terhadap_jadwal_imunisasi_pada_tabbing_medical_notes[AI] END

            echo json_encode($ret);
        } /*}}}*/

        function sub_apiSaveAskepForm_old (&$base) /*{{{*/
        {
            $adlid = intval($this->get_var('adlid'));
            $final = $this->get_var('final') == 'yes' ? 't' : 'f';
//            if($_SESSION['userdata']->pid == 1) $base->db->debug = true;
            if ($adlid != 0)
                $sql = "SELECT * FROM askep_data_list WHERE adlid = ".$adlid;
            else
                $sql = "SELECT * FROM askep_data_list WHERE 1 = 2";

            $rs = $base->dbQuery($sql);

            $rec = array(
                'alid'      => $this->get_var('alid'),
                'regpid'    => $this->get_var('regpid'),
                'pid'       => $this->get_var('pid'),
                'data_json' => json_encode($this->P, JSON_UNESCAPED_UNICODE),
                'tanggal'   => 'NOW()',
                'modify_id' => $this->S['userdata']->pid,
                'is_final'  => $final,
            );

            if ($adlid != 0)
            {
                $sqlb = "SELECT * FROM askep_data_list_backup WHERE 1 = 2";
                $rsb = $base->dbQuery($sqlb);

                $recb = $rs->fields;
                $recb['delete_id']      = $this->S['userdata']->pid;
                $recb['delete_note']    = 'Update';

                $sqlb = $base->db->GetInsertSQL($rsb, $recb);
                $ok = $base->dbQuery($sqlb);

                if ($ok)
                {
                    $rec['modify_id']   = $this->S['userdata']->pid;
                    $rec['modify_time'] = 'NOW()';

                    $sql = $base->db->GetUpdateSQL($rs, $rec);
                    $ok = $base->dbQuery($sql);
                }
            }
            else
            {
                $rec['create_id']   = $this->S['userdata']->pid;

                $sql = $base->db->GetInsertSQL($rs, $rec);
                $ok = $base->dbQuery($sql);
            }

            if ($ok)
                $ret = array('result'   => 'ok');
            else
                $ret = array('result'   => 'DB error');

            echo json_encode($ret);
        } /*}}}*/

        function html_to_obj($html) {
            $dom = new DOMDocument();
            $dom->loadHTML($html);
            return $this->element_to_obj($dom->documentElement);
        }

        function element_to_obj($element) {
            $obj = array( "tag" => $element->tagName );
            foreach ($element->attributes as $attribute) {
                $obj[$attribute->name] = $attribute->value;
            }
            foreach ($element->childNodes as $subElement) {
                if ($subElement->nodeType == XML_TEXT_NODE) {
                    $obj["html"] = $subElement->wholeText;
                }
                else {
                    $obj["children"][] = element_to_obj($subElement);
                }
            }
            return $obj;
    }

    function sub_printAskepForm (&$base) /*{{{*/
		{
			// if ($this->S['userdata']->pid == 1) $base->db->debug = true;
			$regpid = intval($this->get_var('regpid', '', 'int'));

            // $tpl = $base->_get_tpl('one_var.html');
						//INI VERSI LAMA:   $tpl = $base->_get_tpl('modules/patient/patient_medical_document/printAskepForm.html');
						if($this->get_var("ext") == 't'){
                $tpl = $base->_get_tpl('modules/patient/patient_medical_document/printAskepFormPlain_forMerge.html');
            }else{
                $tpl = $base->_get_tpl('modules/patient/patient_medical_document/printAskepFormPlain.html');
            }

            loadClass('dateparse');
            $dp = New DateParse;

            $adlid = intval($this->get_var('adlid'));

            $sql = "SELECT *, d.name_real AS nama_lengkap
                    FROM askep_data_list a, askep_list b, regpatient c, person d
                    WHERE b.alid = a.alid AND c.regpid = a.regpid AND d.pid = c.pid AND a.adlid = $adlid";
            $rs = $base->dbQuery($sql);
            // $rs = $base->db->Execute($sql, array($adlid));

            $data_raw = json_decode($rs->fields['data_json'], true);
            // Flatten nested format triase: {"key": {"value": "...", "label": "...", "type": "..."}} → {"key": "..."}

	    if (is_array($data_raw)) {

                // Flatten nested format: {"key": {"value": "...", "label": "...", "type": "..."}} → {"key": "..."}
                $data_raw = array_map(function($val) {
                    if (is_array($val) && isset($val['value'])) {
                        return $val['value'];
                    }
                    return $val;
                }, $data_raw);

                array_walk_recursive($data_raw, function(&$item, $key) {
                    if (is_string($item)) {
                        $item = str_replace(array("'", '"'), '', $item);
                        $item = str_replace('\\', '/', $item);
                    }
                });

            } else {
                $data_raw = array();
            }

            $data = json_encode($data_raw);

            $t = $rs->fields['form_data'];
	    $t = $this->renderForeach($t, $data_raw);
            $judul = $rs->fields['listname'];

            /*
            $frm = $rs->fields['form_data'];
            print_r(@$this->html_to_obj($frm));
            */

            $udah = array();
            foreach ($data as $k => $v)
            {
                $udah[$k] = 1;

                if (is_array($v))
                {
                    $s = '';
                    foreach ($v as $kk => $vv)
                    {
                        if ($s != '') $s .= ", ";

                        if(strpos($vv, 'askep_image/') !== FALSE){
                            //$vv = KCFG_BASEDIR.$vv;
                        }

                        $s .= $vv;
                    }

                    $t = str_replace('{'.strtolower($k).'}', $s, $t);
                    $t = str_replace('{'.strtoupper($k).'}', $s, $t);

                }
                else
                {
                    if(strpos($v, 'askep_image/') !== FALSE){
                        //$v = KCFG_BASEDIR.$v;
                        if($k=='paraf_doctor')
                        $t = str_replace('<img id="image_paraf_doctor" src="">', '<img id="image_paraf_doctor" src="../../../../../'.$v.'" style="margin-left: 50px; width: 100px; height: 100px;">', $t);

                        if($k=='paraf_pasien')
                        $t = str_replace('<img id="image_paraf_pasien" src="">', '<img id="image_paraf_pasien" src="../../../../../'.$v.'" style="margin-left: 50px; width: 100px; height: 100px;">', $t);
                    }

                    // Gambar TTD petugas triase (base64 data URL)
                    if ($k == 'paraf_employee' && !empty($v)) {
                        $t = str_replace('id="image_paraf_0" src=""', 'id="image_paraf_0" src="'.$v.'"', $t);
                        $t = str_replace('"display:none; width:100%; height:100%; object-fit:contain;"', '"display:block; width:100%; height:100%; object-fit:contain;"', $t);
                        continue;
                    }
                    // Tanggal & waktu TTD
                    if ($k == 'tanggal_ttd' && !empty($v)) {
                        $t = str_replace('name="tanggal_ttd" id="tanggal_ttd"', 'name="tanggal_ttd" id="tanggal_ttd" value="'.$v.'"', $t);
                        continue;
                    }
                    if ($k == 'waktu_ttd' && !empty($v)) {
                        $t = str_replace('name="waktu_ttd" id="waktu_ttd"', 'name="waktu_ttd" id="waktu_ttd" value="'.$v.'"', $t);
                        continue;
                    }

                    $data_txt = nl2br($v);

                    $t = str_replace('{'.strtolower($k).'}', $data_txt, $t);
                    $t = str_replace('{'.strtoupper($k).'}', $data_txt, $t);
                }
            }

            // Replace variabel template triase yang tidak ada di data_json
            $alid_triase_cfg = (int)($base->dbGetOne("SELECT data FROM configs_rs WHERE confname='alid_triase' LIMIT 1") ?: 629);
            if ((int)$rs->fields['alid'] == $alid_triase_cfg) {
                $base->dbsetMode(ADODB_FETCH_ASSOC);
                $pt = $base->dbQuery("SELECT pt.tahun_lahir, get_name(pt.doctor_id) AS nama_dokter,
                                      pt.name_real AS nama_pasien,
                                      TO_CHAR(pt.waktu_kedatangan, 'DD-MM-YYYY HH24:MI') AS waktu_datang
				      , adl.create_id, pt.doctor_id
                                      FROM patient_triase pt
                                      JOIN askep_data_list adl ON adl.adlid = pt.adlid::int
				      WHERE adl.regpid = $regpid
				      ORDER BY adl.create_time DESC
				      LIMIT 1");
                $petugas_triase = $base->dbGetOne("SELECT name_real FROM person WHERE pid = " . (int)$pt->fields['doctor_id']);
                if (!$pt->EOF) {
                    $t = str_replace('{VTAHUN_LAHIR}',   $pt->fields['tahun_lahir'],  $t);
                    $t = str_replace('{VNAMA_DOKTER}',   $pt->fields['nama_dokter'],  $t);
                    $t = str_replace('{VPETUGAS_TRIASE}',$petugas_triase,              $t);
                    $t = str_replace('{VNAMA_PASIEN}',   $pt->fields['nama_pasien'],  $t);
                    $t = str_replace('{VWAKTU_DATANG}',  $pt->fields['waktu_datang'], $t);
                    $t = str_replace('{VDOCTOR_ID}',     '',                          $t);
                }
            }

            /*
            $tpl->Assign('ONE', $t);
            $tpl->parsedPage();
            $tpl->setParsedAsTemplate();
            */

            //std values
	    $sql = "SELECT (CASE WHEN COALESCE(a.title_bebas, b.title) IS NULL THEN '' ELSE COALESCE(a.title_bebas, b.title) END)||' '||(CASE WHEN a.pid = 0 THEN a.nama_bebas ELSE b.name_real END) AS name_real,
                        (CASE WHEN a.pid = 0 THEN a.sex_bebas ELSE b.sex END) AS sex, a.no_reg, a.reg_date,
                        AGE(DATE(a.reg_date), DATE(CASE WHEN a.pid = 0 THEN a.lahir_bebas ELSE b.date_birth END)) AS age,
                        (CASE WHEN a.is_inpatient = 'f' THEN 'OP' ELSE 'IP' END) as code_inpatient, c.name_formal,
                        (COALESCE(d.class_name, '') || ' - ' || COALESCE(d.room_prefix, '')||' '|| COALESCE(d.room_nr, '') || ' - ' ||COALESCE(d.bed_nr,0)) AS class_name,
                        e.name_real AS doctor, f.weight, f.height, f.bmi, b.blood_group, b.photo, format_rm(b.pid) AS norm,
                        b.pid, a.regpid, (CASE WHEN a.pid = 0 THEN a.lahir_bebas ELSE b.date_birth END) AS date_of_birth,
                        a.referrer_dr, a.referrer_internal_dr, a.referrer_name, a.referrer_individu_perujuk, a.referrer_address,
                        a.kode_provider, a.nama_provider, a.alamat_provider, b.birth_place,COALESCE(g.ifirm_name, 'UMUM') as penjamin, b.nat_id_nr
                    FROM person b
                    LEFT JOIN regpatient a ON b.pid = a.pid
                    LEFT JOIN department c ON a.current_dept_nr = c.did
                    LEFT JOIN vhotel_allbed d ON a.current_bed_nr = d.hbid
                    LEFT JOIN person e ON a.doctor_id = e.pid
                    LEFT JOIN general f ON a.regpid = f.regpid
                    LEFT JOIN insurance_firm g ON a.ifirm_id = g.ifirm_id
                    WHERE a.regpid = ".$rs->fields['regpid'];
            $rs_header = $base->dbQuery($sql);

            $form_data = json_decode($rs->fields['data_json'], true);
            // Flatten nested format triase sebelum sanitize dan encode ke MYJSON
            if (is_array($form_data)) {
                $form_data = array_map(function($val) {
                    return (is_array($val) && isset($val['value'])) ? $val['value'] : $val;
                }, $form_data);
            } else {
                $form_data = array();
            }

	    handleAskepValues($form_data); // diganti biar recursive - ihsan
            $data_json = json_encode($form_data);

            $tpl->assign('DATA_BODY', $t);
        
        $sqld = "SELECT a.nama,a.pid FROM list_dokter a";
            $rsd = $base->dbquery($sqld);
$sqlp = "SELECT nama, pid FROM list_perawat ORDER BY LOWER(nama)";
            $rsp = $base->dbquery($sqlp);
	    
	        $origin = (isset($_SERVER['HTTPS']) ? "https" : "http") . "://".$_SERVER['HTTP_HOST'];


                $sqlb = "SELECT * FROM askep_data_list_backup WHERE 1 = 2";
                $rsb = $base->dbQuery($sqlb);

                // $recb = $rs->fields;
                $recb['adlid']      = $rs->fields['adlid'];

                $recb['alid'] = $rs->fields['alid'];

                $recb['regpid'] = $rs->fields['regpid'];

                $recb['pid'] = $rs->fields['pid'];

                $recb['modify_id'] = $this->S['userdata']->pid;

                $recb['is_final'] = 'f';

                $recb['create_id']      = $this->S['userdata']->pid;

                $recb['delete_id']      = $this->S['userdata']->pid;
                $recb['delete_note']    = 'Print';

                $recb['ip_address'] = $origin;

                $sqlb = $base->db->GetInsertSQL($rsb, $recb);
                $ok = $base->dbQuery($sqlb);

        $dataHeaderPatient = array(
            'PID'               => $pid,
                'IS_FINAL'          => $rs->fields['is_final'],
                'REGPID'            => $regpid,
                'MYJSON'            => $data_json,
                'RELPATH'           => $this->get_var("ext") == 't' ? $base->kcfg['relpath'] . 'templates/v5' : $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'],
                'RND'               => rand(999,999999),

                'PATH_ASSETS'               => '../../../../../',
                'no_rm'                     => $rs_header->fields['norm'],
                'nama_lengkap'               => $rs_header->fields['name_real'],
                'GENDER'                    => $rs_header->fields['sex'] == 'f' ? 'Female' : 'Male',
                'gender'                       => $rs_header->fields['sex'] == 'f' ? 'Perempuan' : 'Laki - Laki',
                'UMUR'                      => str_replace('years', 'Th.', str_replace('mon', 'bln.', str_replace('mons', 'bln.', str_replace('days', 'hr.', $rs_header->fields['age'])))),
                'NOREG'                     => $rs_header->fields['code_inpatient'].'#'.$rs->fields['no_reg'],
                'reg_date'                  => date('d F, Y', strtotime($rs_header->fields['reg_date'])),
                'kelas'               => $rs_header->fields['name_formal'] .' / '. ($rs_header->fields['code_inpatient'] == 'IP' ? ', ' . $rs_header->fields['class_name'] : ''),
                'dokter_pemeriksa'          => $rs_header->fields['doctor'],
                'weight'                    => $rs_header->fields['weight'] ? $rs_header->fields['weight'] : '-',
                'height'                    => $rs->fields['height'] ? $rs->fields['height'] : '-',
                'bmi'                       => $rs->fields['bmi'] ? $rs->fields['bmi'] : '-',
                'blood_group'               => $rs->fields['blood_group'] ? $rs->fields['blood_group'] : '-',
                'photo'                     => _show_person_photo($pid, $regpid, $rs->fields['sex'], $rs->fields['photo']),
                'PLACE_LAHIR'               => $rs_header->fields['birth_place'],
                'tgl_lahir'                 => $dp->dbtstamp2stringina($rs_header->fields['date_of_birth']),
                'referrer_dr'               => $rs->fields['referrer_dr'],
                'referrer_internal_dr'      => $rs->fields['referrer_internal_dr'] < 0 ? $this->_get_doctor_name($base, $rs->fields['referrer_internal_dr']) : '',
                'referrer_name'             => $rs->fields['kode_provider'] ? $rs->fields['kode_provider'] : $rs->fields['referrer_name'],
                'referrer_individu_perujuk' => $rs->fields['kode_provider'] ? $rs->fields['nama_provider'] : $rs->fields['referrer_individu_perujuk'],
                'referrer_address'          => $rs->fields['kode_provider'] ? $rs->fields['alamat_provider'] : $rs->fields['referrer_address'],
                'VNOW'                      => date('d-m-Y'),
                'perusahaan_penjamin'       => $rs_header->fields['penjamin'],
                'nik' 											=> $rs_header->fields['nat_id_nr'],
                'judul'                     => $judul,
								'RS_LOGO_PRINT_NOTXT' => $base->dbGetOne("select data from configs where confname='logo_print_notxt'"),
    );

				$opt_doctor = $opt_doctor_dpjp = $opt_nurse = $opt_nurse_login = $opt_emp = '';
        $sql_emp = $this->_comboDoctorNurse($base);
        $rs_emp = $base->dbQuery($sql_emp);
        while (!$rs_emp->EOF)
        {
            if ($rs_emp->fields['is_doctor'] == 't')
                $opt_doctor .= '<option value="'.$rs_emp->fields['pid'].'" data-ttd="'.$rs_emp->fields['ttd_master'].'">'.$rs_emp->fields['nama'].'</option>';

						if ($rs_emp->fields['is_nurse'] == 't') {
								$opt_nurse .= '<option value="'.$rs_emp->fields['pid'].'" data-ttd="'.$rs_emp->fields['ttd_master'].'">'.$rs_emp->fields['nama'].'</option>';
								$selected = ($rs_emp->fields['pid'] == $this->S['userdata']->pid) ? "selected" : "";
								$opt_nurse_login .= '<option value="'.$rs_emp->fields['pid'].'" data-ttd="'.$rs_emp->fields['ttd_master'].'" '.$selected.'>'.$rs_emp->fields['nama'].'</option>';
						}

            $opt_emp .= '<option value="'.$rs_emp->fields['pid'].'" data-ttd="'.$rs_emp->fields['ttd_master'].'">'.$rs_emp->fields['nama'].'</option>';

            $rs_emp->MoveNext();
        }

          $rs_antibiotik = $base->dbQuery("SELECT t.nama_pasien,t.noreg , td2.kode_brg as kode_brg, m.nama_brg as nama_barang
                    FROM transaksi t
                    LEFT JOIN transaksi_d td2 ON td2.kode_trans = t.kode_trans
                    LEFT JOIN mst_barang m ON td2.kode_brg = m.kode_brg
                   	WHERE m.kode_benbrg ='M002' AND t.noreg = $regpid");

          $opt_antibiotik = '';
          while (!$rs_antibiotik->EOF)
            {
                $opt_antibiotik .= '<option value="'.$rs_antibiotik->fields['kode_brg'].' - '.$rs_antibiotik->fields['nama_barang'].'">'
                     . $rs_antibiotik->fields['nama_barang']
                     . '</option>';

                $rs_antibiotik->MoveNext();
            }

	  $ifirm_id = $base->dbGetOne("SELECT ifirm_id FROM regpatient WHERE regpid = $regpid");
	  $ifirm_icd10 = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'insurance_mandatory_for_icd10'");
            $ifirm_icd10 = explode(',', $ifirm_icd10);
            $show_icd10_admedika = 'f';
            if(in_array($ifirm_id, $ifirm_icd10)){
                $show_icd10_admedika = 't';
            }

        $tpl->assign(array(
		'IFORM'       => $rs->fields['iform'],
		'SHOW_ICD10_ADMEDIKA' => $show_icd10_admedika == 't' ? '' : 'display:none;',
                'HIDE_ICD10_ADMEDIKA' => $show_icd10_admedika == 't' ? 'display:none;' : '',
                'PRINT'             => 't',
                'opt_doctor'               => $opt_doctor,
                'opt_nurse'                => $opt_nurse,
                'opt_emp'                  => $opt_emp,
                'opt_doctor_dpjp'					 => $opt_doctor_dpjp,
                'opt_nurse_login' 				 => $opt_nurse_login,
                'PID'               => $pid,
                'ALID'              => $rs->fields['alid'],
                'ADLID'             => $rs->fields['adlid'],
                'IS_FINAL'          => $rs->fields['is_final'],
                'REGPID'            => $regpid,
                'MYJSON'            => $data_json,
                'RELPATH'           => $this->get_var("ext") == 't' ? $base->kcfg['relpath'] . 'templates/v5' : $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'],
                'RND'               => rand(999,999999),
								'IS_CONVERT_PDF'    => $this->get_var('from', '', 'txt') == 'convert_pdf' ? 't' : 'f',

                'PATH_ASSETS'               => '../../../../../',
                'no_rm'                     => $rs_header->fields['norm'],
                'nama_lengkap'               => $rs_header->fields['name_real'],
                'GENDER'                    => $rs_header->fields['sex'] == 'f' ? 'Female' : 'Male',
                'gender'                       => $rs_header->fields['sex'] == 'f' ? 'Perempuan' : 'Laki - Laki',
                'UMUR'                      => str_replace('years', 'Th.', str_replace('mon', 'bln.', str_replace('mons', 'bln.', str_replace('days', 'hr.', $rs_header->fields['age'])))),
                'NOREG'                     => $rs_header->fields['code_inpatient'].'#'.$rs->fields['no_reg'],
                'reg_date'                  => date('d F, Y', strtotime($rs_header->fields['reg_date'])),
                'kelas'               => $rs_header->fields['name_formal'] .' / '. ($rs_header->fields['code_inpatient'] == 'IP' ? ', ' . $rs_header->fields['class_name'] : ''),
                'dokter_pemeriksa'                    => $rs_header->fields['doctor'],
                'weight'                    => $rs_header->fields['weight'] ? $rs_header->fields['weight'] : '-',
                'height'                    => $rs->fields['height'] ? $rs->fields['height'] : '-',
                'bmi'                       => $rs->fields['bmi'] ? $rs->fields['bmi'] : '-',
                'blood_group'               => $rs->fields['blood_group'] ? $rs->fields['blood_group'] : '-',
                'photo'                     => _show_person_photo($pid, $regpid, $rs->fields['sex'], $rs->fields['photo']),
                'PLACE_LAHIR'               => $rs_header->fields['birth_place'],
                'tgl_lahir'                 => $dp->dbtstamp2stringina($rs_header->fields['date_of_birth']),
                'referrer_dr'               => $rs->fields['referrer_dr'],
                'referrer_internal_dr'      => $rs->fields['referrer_internal_dr'] < 0 ? $this->_get_doctor_name($base, $rs->fields['referrer_internal_dr']) : '',
                'referrer_name'             => $rs->fields['kode_provider'] ? $rs->fields['kode_provider'] : $rs->fields['referrer_name'],
                'referrer_individu_perujuk' => $rs->fields['kode_provider'] ? $rs->fields['nama_provider'] : $rs->fields['referrer_individu_perujuk'],
                'referrer_address'          => $rs->fields['kode_provider'] ? $rs->fields['alamat_provider'] : $rs->fields['referrer_address'],
                'VNOW'                      => date('d-m-Y'),
                'perusahaan_penjamin'       => $rs_header->fields['penjamin'],
                'nik' 											=> $rs_header->fields['nat_id_nr'],
                'judul'                     => $judul,
								'DOCTOR_LIST' => str_replace(array('<select name="def_doc_id" >', '</select>'), array('',''), $rsd->getMenu2('def_doc_id','',true,false,0,'')),
												'NURSE_LIST' => str_replace(array('<select name="def_nurse_id" >', '</select>'), array('',''), $rsp->getMenu2('def_nurse_id','',true,false,0,'')),
								'HEADER'    => $this->printHeader($base, $dataHeaderPatient),
								'TTD_USER'      => $this->get_var("ext") == 't' ? '' : $base->dbGetone("SELECT ttd FROM emp WHERE pid = '{$_SESSION['userdata']->pid}'"),
								'NAME_USER'     => $this->get_var("ext") == 't' ? '' : $base->dbGetone("SELECT name_real FROM person WHERE pid = '{$_SESSION['userdata']->pid}'"),
								'VPEMFISIK'			=> '&nbsp;',
								'VDIAG_AWAL'		=> '&nbsp;',
								'VTGL_REGIS'        => $regpid ? $base->dbGetOne("SELECT TO_CHAR(reg_date, 'DD-MM-YYYY') FROM regpatient WHERE regpid = ".$regpid) : '',

                'opt_antibiotik' => $opt_antibiotik,
    ));

            $this->_infors($base, $tpl);
            $this->info_rs($base, $tpl);
            //combo buat tenaga medis by rino 
            $sql_tenaga = "SELECT title,tmid FROM tenaga_medis WHERE status<>1";
            $rs_tenaga = $base->dbquery($sql_tenaga);
            $rs_tenaga2 = "";
            while(!$rs_tenaga->EOF){
                        $rs_tenaga2 .= '<option value="'.$rs_tenaga->fields['title'].'">'
                        .$rs_tenaga->fields['title'].
                        '</option>';
            $rs_tenaga->movenext();
            }
            $rs_tenaga2 .= '<option value="dokter">Dokter</option>';
            $tpl->assign('COM_TENAGA_MEDIS',$rs_tenaga2);
            // khusus
            $slt_tegmed = "";
            $sql_tegmed = "SELECT a.pid, a.name_real, b.title
                    FROM person a 
                    JOIN tenaga_medis b ON a.tmid = b.tmid
                    WHERE a.tmid IN (15,16,17,18, 20)
                    UNION
                    SELECT a.pid, a.nama AS name_real, 'dokter'
                    FROM list_dokter_perawat a
                    where a.is_doctor IS TRUE
                    ORDER BY pid ASC;";
            $rs_tegmed = $base->dbquery($sql_tegmed);
            while(!$rs_tegmed->EOF){
                   $slt_tegmed .= '<option value="'.$rs_tegmed->fields['pid'].'" 
                        data-title="'.$rs_tegmed->fields['title'].'">'
                        .$rs_tegmed->fields['name_real'].
                     '</option>';
                   $rs_tegmed->movenext();
            }
            $tpl->assign('opt_khusus_new', $slt_tegmed);
            $tpl->echoParsedPage();
        
        } /*}}}*/

         function sub_printAskepForm_NoData (&$base) /*{{{*/
        {
            // $base->db->debug = true;
            // $tpl = $base->_get_tpl('one_var.html');
            //INI VERSI LAMA:   $tpl = $base->_get_tpl('modules/patient/patient_medical_document/printAskepForm.html');
            $tpl = $base->_get_tpl('modules/patient/patient_medical_document/printAskepFormPlain.html');
            loadClass('dateparse');
            $dp = New DateParse;
            $alid = intval($this->get_var('alid'));
            $sql = "SELECT *
                    FROM askep_list b
                    WHERE b.alid = $alid";
            $rs = $base->dbQuery($sql);
            $t = $rs->fields['form_data'];
            $judul = $rs->fields['listname'];
            $tpl->assign('DATA_BODY', $t);

            $dataHeaderPatient = array(
                'PID'               => $pid,
                'IS_FINAL'          => $rs->fields['is_final'],
                'REGPID'            => $regpid,
                'MYJSON'            => $data_json,
                'RELPATH'           => $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'],
                'RND'               => rand(999,999999),
                'PATH_ASSETS'               => '../../../../../',
                'no_rm'                     => $rs_header->fields['norm'],
                'nama_lengkap'               => $rs_header->fields['name_real'],
                'GENDER'                    => $rs_header->fields['sex'] == 'f' ? 'Female' : 'Male',
                'gender'                       => $rs_header->fields['sex'] == 'f' ? 'Perempuan' : 'Laki - Laki',
                'UMUR'                      => str_replace('years', 'Th.', str_replace('mon', 'bln.', str_replace('mons', 'bln.', str_replace('days', 'hr.', $rs_header->fields['age'])))),
                'NOREG'                     => $rs_header->fields['code_inpatient'].'#'.$rs->fields['no_reg'],
                'reg_date'                  => date('d F, Y', strtotime($rs_header->fields['reg_date'])),
                'kelas'               => $rs_header->fields['name_formal'] .' / '. ($rs_header->fields['code_inpatient'] == 'IP' ? ', ' . $rs_header->fields['class_name'] : ''),
                'dokter_pemeriksa'                    => $rs_header->fields['doctor'],
                'weight'                    => $rs_header->fields['weight'] ? $rs_header->fields['weight'] : '-',
                'height'                    => $rs->fields['height'] ? $rs->fields['height'] : '-',
                'bmi'                       => $rs->fields['bmi'] ? $rs->fields['bmi'] : '-',
                'blood_group'               => $rs->fields['blood_group'] ? $rs->fields['blood_group'] : '-',
                'photo'                     => _show_person_photo($pid, $regpid, $rs->fields['sex'], $rs->fields['photo']),
                'PLACE_LAHIR'               => $rs_header->fields['birth_place'],
                'tgl_lahir'                 => $dp->dbtstamp2stringina($rs_header->fields['date_of_birth']),
                'referrer_dr'               => $rs->fields['referrer_dr'],
                'referrer_internal_dr'      => $rs->fields['referrer_internal_dr'] < 0 ? $this->_get_doctor_name($base, $rs->fields['referrer_internal_dr']) : '',
                'referrer_name'             => $rs->fields['kode_provider'] ? $rs->fields['kode_provider'] : $rs->fields['referrer_name'],
                'referrer_individu_perujuk' => $rs->fields['kode_provider'] ? $rs->fields['nama_provider'] : $rs->fields['referrer_individu_perujuk'],
                'referrer_address'          => $rs->fields['kode_provider'] ? $rs->fields['alamat_provider'] : $rs->fields['referrer_address'],
                'VNOW'                      => date('d-m-Y'),
                'perusahaan_penjamin'       => $rs_header->fields['penjamin'],
                'judul'                     => $judul,
								'RS_LOGO_PRINT_NOTXT' => $base->dbGetOne("select data from configs where confname='logo_print_notxt'"),
            );

            $tpl->assign(array(
                'opt_doctor'               => $opt_doctor,
                'PID'               => $pid,
                'IS_FINAL'          => $rs->fields['is_final'],
                'REGPID'            => $regpid,
                'MYJSON'            => $data_json,
                'RELPATH'           => $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'],
                'RND'               => rand(999,999999),

                'PATH_ASSETS'               => '../../../../../',
                'no_rm'                     => $rs_header->fields['norm'],
                'nama_lengkap'               => $rs_header->fields['name_real'],
                'GENDER'                    => $rs_header->fields['sex'] == 'f' ? 'Female' : 'Male',
                'gender'                       => $rs_header->fields['sex'] == 'f' ? 'Perempuan' : 'Laki - Laki',
                'UMUR'                      => str_replace('years', 'Th.', str_replace('mon', 'bln.', str_replace('mons', 'bln.', str_replace('days', 'hr.', $rs_header->fields['age'])))),
                'NOREG'                     => $rs_header->fields['code_inpatient'].'#'.$rs->fields['no_reg'],
                'reg_date'                  => date('d F, Y', strtotime($rs_header->fields['reg_date'])),
                'kelas'               => $rs_header->fields['name_formal'] .' / '. ($rs_header->fields['code_inpatient'] == 'IP' ? ', ' . $rs_header->fields['class_name'] : ''),
                'dokter_pemeriksa'                    => $rs_header->fields['doctor'],
                'weight'                    => $rs_header->fields['weight'] ? $rs_header->fields['weight'] : '-',
                'height'                    => $rs->fields['height'] ? $rs->fields['height'] : '-',
                'bmi'                       => $rs->fields['bmi'] ? $rs->fields['bmi'] : '-',
                'blood_group'               => $rs->fields['blood_group'] ? $rs->fields['blood_group'] : '-',
                'photo'                     => _show_person_photo($pid, $regpid, $rs->fields['sex'], $rs->fields['photo']),
                'PLACE_LAHIR'               => $rs_header->fields['birth_place'],
                'tgl_lahir'                 => $dp->dbtstamp2stringina($rs_header->fields['date_of_birth']),
                'referrer_dr'               => $rs->fields['referrer_dr'],
                'referrer_internal_dr'      => $rs->fields['referrer_internal_dr'] < 0 ? $this->_get_doctor_name($base, $rs->fields['referrer_internal_dr']) : '',
                'referrer_name'             => $rs->fields['kode_provider'] ? $rs->fields['kode_provider'] : $rs->fields['referrer_name'],
                'referrer_individu_perujuk' => $rs->fields['kode_provider'] ? $rs->fields['nama_provider'] : $rs->fields['referrer_individu_perujuk'],
                'referrer_address'          => $rs->fields['kode_provider'] ? $rs->fields['alamat_provider'] : $rs->fields['referrer_address'],
                'VNOW'                      => date('d-m-Y'),
                'perusahaan_penjamin'       => $rs_header->fields['penjamin'],
                'judul'                     => $judul,
                'DOCTOR_LIST' => '',
                'NURSE_LIST' => '',
                'HEADER'    => $this->printHeader($base, $dataHeaderPatient),
                'TTD_USER'      => $base->dbGetone("SELECT ttd FROM emp WHERE pid = '{$_SESSION['userdata']->pid}'"),
                'NAME_USER'     => $base->dbGetone("SELECT name_real FROM person WHERE pid = '{$_SESSION['userdata']->pid}'"),
            ));

            $this->_infors($base, $tpl);

            $tpl->echoParsedPage();
        
        } /*}}}*/


        function printHeader($base, $data) 
        {
            $elem = '<div class="thead-printxxx">
                        <table class="table" width="100%" style="border:1px solid black ; border-collapse: collapse;">

                          <tr>
                            <td style="background: unset; padding:2px ; text-align:center ; width:10% ; ">
                                <div style="width: 100%; font-size: 8px; display: inline-block;vertical-align:unset;">
                                <img src="{PATH_ASSETS}{RS_LOGO_PRINT_NOTXT}" style="width: 55px;height: auto;"></div>


                            <td width="35%">
                              <table class="table" width="100%" style="font-size: 6px; border-collapse: collapse; text-align:left; vertical-align: to">
                                <tr>
                                  <td style="font-size: 12px;">
																		<b> {RSNAME}</b>
																	</td>
                                </tr>
																	<td style="font-size: 6px;">
																		{RSADDR}</br>
																		{RSCITY} - {RSPROV}</br>
																		Phone : {RSPHONE}</br>
																	</td>
                                </tr>
                              </table>
                            </td>

                            <th style="vertical-align: top;background: unset;border-top: 0px solid black;">
                                <table width="100%" style="border:0px; border-collapse: collapse; bordermargin: 0px; padding: 0px; background: unset; font-size: 12px; display: none;" class="identity" >
                                  <tbody>
                                    <tr>
                                      <td width="20%" style="border: 0px;padding: 0px"><label class="input"> Nama</label></td>
                                      <td style="border: 0px;padding: 0px"> : {nama_lengkap}&nbsp;</td>
                                    </tr>
                                    <tr>
                                      <td style="border: 0px;padding: 0px"><label class="input"> Tanggal Lahir</label></td>
                                      <td style="border: 0px;padding: 0px"> : {tgl_lahir} / {UMUR}&nbsp;</td>
                                    </tr>

                                    <tr>
                                      <td style="border: 0px;padding: 0px"><label class="input"> No RM</label></td>
                                      <td style="border: 0px;padding: 0px"> : {no_rm}&nbsp;</td>
                                    </tr>

                                    <tr>
                                      <td style="border: 0px;padding: 0px"><label class="input"> Ruang / Kelas</label></td>
                                      <td style="border: 0px;padding: 0px"> : {kelas}&nbsp;</td>
                                    </tr>
                                    <tr>
                                      <td style="border: 0px;padding: 0px;"><label class="input"> DPJP</label></td>
                                      <td style="border: 0px;padding: 0px"> : {dokter_pemeriksa}&nbsp;</td>
                                    </tr>
                                    <tr>
                                      <td style="border: 0px;padding: 0px;"><label class="input"> Penjamin</label></td>
                                      <td style="border: 0px;padding: 0px"> : '.$data['perusahaan_penjamin'].'&nbsp;</td>
                                    </tr>
                                    </tbody>
                                </table>
                            </th>
													</tr>
													<tr>
                            <th colspan="3" style="text-align: center;">
															{judul}
                            </th>
													</tr>
                        </table>
                    </div>';

            preg_match_all('/{(\w+)}/', $elem, $matches);
            $afterStr = $elem;
            foreach ($matches[0] as $index => $var_name) {
              if (isset($data[$matches[1][$index]])) {
                $afterStr = str_replace($var_name, $data[$matches[1][$index]], $afterStr);
              }
            }
            return $afterStr;
        }
        
	function sub_printAskepForm_8juni2020 (&$base) /*{{{*/
        {
          // $base->db->debug = true;

            // $tpl = $base->_get_tpl('one_var.html');
            $tpl = $base->_get_tpl('modules/patient/patient_medical_document/printAskepForm.html');

            loadClass('dateparse');
            $dp = New DateParse;

            $adlid = intval($this->get_var('adlid'));

            $sql = "SELECT *, d.name_real AS nama_lengkap
                    FROM askep_data_list a, askep_list b, regpatient c, person d
                    WHERE b.alid = a.alid AND c.regpid = a.regpid AND d.pid = c.pid AND a.adlid = ?";
            $rs = $base->db->Execute($sql, array($adlid));

            $data = json_decode($rs->fields['data_json']);
            $t = $rs->fields['print_data'];
            $judul = $rs->fields['listname'];

            /*
            $frm = $rs->fields['form_data'];
            print_r(@$this->html_to_obj($frm));
            */

            $udah = array();
            foreach ($data as $k => $v)
            {
                $udah[$k] = 1;

                if (is_array($v))
                {
                    $s = '';
                    foreach ($v as $kk => $vv)
                    {
                        if ($s != '') $s .= ", ";

                        $s .= $vv;
                    }

                    $t = str_replace('{'.strtolower($k).'}', $s, $t);
                    $t = str_replace('{'.strtoupper($k).'}', $s, $t);

                }
                else
                {
                    $data_txt = nl2br($v);

                    $t = str_replace('{'.strtolower($k).'}', $data_txt, $t);
                    $t = str_replace('{'.strtoupper($k).'}', $data_txt, $t);
                }
            }

            /*
            $tpl->Assign('ONE', $t);
            $tpl->parsedPage();
            $tpl->setParsedAsTemplate();
            */

            //std values
            $sql = "SELECT (CASE WHEN a.pid = 0 THEN a.nama_bebas ELSE b.name_real END) AS name_real,
                        (CASE WHEN a.pid = 0 THEN a.sex_bebas ELSE b.sex END) AS sex, a.no_reg, a.reg_date,
                        AGE(DATE(a.reg_date), DATE(CASE WHEN a.pid = 0 THEN a.lahir_bebas ELSE b.date_birth END)) AS age,
                        (CASE WHEN a.is_inpatient = 'f' THEN 'OP' ELSE 'IP' END) as code_inpatient, c.name_formal,
                        (COALESCE(d.class_name, '') || ' - ' || COALESCE(d.room_prefix, '')) AS class_name,
                        e.name_real AS doctor, f.weight, f.height, f.bmi, b.blood_group, b.photo, format_rm(b.pid) AS norm,
                        b.pid, a.regpid, (CASE WHEN a.pid = 0 THEN a.lahir_bebas ELSE b.date_birth END) AS date_of_birth,
                        a.referrer_dr, a.referrer_internal_dr, a.referrer_name, a.referrer_individu_perujuk, a.referrer_address,
                        a.kode_provider, a.nama_provider, a.alamat_provider, b.birth_place,g.ifirm_name as penjamin
                    FROM person b
                    LEFT JOIN regpatient a ON b.pid = a.pid
                    LEFT JOIN department c ON a.current_dept_nr = c.did
                    LEFT JOIN vhotel_allbed d ON a.current_bed_nr = d.hbid
                    LEFT JOIN person e ON a.doctor_id = e.pid
                    LEFT JOIN general f ON a.regpid = f.regpid
                    LEFT JOIN insurance_firm g ON a.ifirm_id = g.ifirm_id
                    WHERE a.regpid = ".$rs->fields['regpid'];
            $rs = $base->dbQuery($sql);

            // assign yg std dulu
            /**
            $arr = array();
            $ada = preg_match_all('/{(.*)}/', $t, $arr);
            if ($ada > 0)
            {
                foreach ($arr[1] as $k => $v)
                {
                    if (strstr($v, "\n") == '' && $udah[$v] == '')
                    {
                        $t = str_replace('{'.$v.'}', '', $t);
                    }
                }
            }
            **/

            // echo $this->myprint_r($t);

            $tpl->assign('DATA_BODY', $t);

            $tpl->assign(array(
                'PATH_ASSETS'               => '../../../../../',
                'no_rm'                     => $rs->fields['norm'],
                'nama_lengkap'               => $rs->fields['name_real'],
                'GENDER'                    => $rs->fields['sex'] == 'f' ? 'Female' : 'Male',
                'gender'                       => $rs->fields['sex'] == 'f' ? 'Perempuan' : 'Laki - Laki',
                'UMUR'                      => str_replace('years', 'Th.', str_replace('mon', 'bln.', str_replace('mons', 'bln.', str_replace('days', 'hr.', $rs->fields['age'])))),
                'NOREG'                     => $rs->fields['code_inpatient'].'#'.$rs->fields['no_reg'],
                'reg_date'                  => date('d F, Y', strtotime($rs->fields['reg_date'])),
                'kelas'               => $rs->fields['name_formal'] .' / '. ($rs->fields['code_inpatient'] == 'IP' ? ', ' . $rs->fields['class_name'] : ''),
                'dokter_pemeriksa'                    => $rs->fields['doctor'],
                'weight'                    => $rs->fields['weight'] ? $rs->fields['weight'] : '-',
                'height'                    => $rs->fields['height'] ? $rs->fields['height'] : '-',
                'bmi'                       => $rs->fields['bmi'] ? $rs->fields['bmi'] : '-',
                'blood_group'               => $rs->fields['blood_group'] ? $rs->fields['blood_group'] : '-',
                'photo'                     => _show_person_photo($pid, $regpid, $rs->fields['sex'], $rs->fields['photo']),
                'PLACE_LAHIR'               => $rs->fields['birth_place'],
                'tgl_lahir'                 => $dp->dbtstamp2stringina($rs->fields['date_of_birth']),
                'referrer_dr'               => $rs->fields['referrer_dr'],
                'referrer_internal_dr'      => $rs->fields['referrer_internal_dr'] < 0 ? $this->_get_doctor_name($base, $rs->fields['referrer_internal_dr']) : '',
                'referrer_name'             => $rs->fields['kode_provider'] ? $rs->fields['kode_provider'] : $rs->fields['referrer_name'],
                'referrer_individu_perujuk' => $rs->fields['kode_provider'] ? $rs->fields['nama_provider'] : $rs->fields['referrer_individu_perujuk'],
                'referrer_address'          => $rs->fields['kode_provider'] ? $rs->fields['alamat_provider'] : $rs->fields['referrer_address'],
                'VNOW'                      => date('d-m-Y'),
                'perusahaan_penjamin'       => $rs->fields['penjamin'],
                'judul'                     => $judul,
            ));

            $this->_infors($base, $tpl);

            $tpl->echoParsedPage();
        } /*}}}*/

        function sub_printAskepForm_3juni2020 (&$base) /*{{{*/
        {
          // $base->db->debug = true;

            // $tpl = $base->_get_tpl('one_var.html');
            $tpl = $base->_get_tpl('modules/patient/patient_medical_document/printAskepForm.html');

            loadClass('dateparse');
            $dp = New DateParse;

            $adlid = intval($this->get_var('adlid'));

            $sql = "SELECT *, d.name_real AS NAMA_PASIEN
                    FROM askep_data_list a, askep_list b, regpatient c, person d
                    WHERE b.alid = a.alid AND c.regpid = a.regpid AND d.pid = c.pid AND a.adlid = ?";
            $rs = $base->db->Execute($sql, array($adlid));

            $data = json_decode($rs->fields['data_json']);
            $t = $rs->fields['print_data'];

            /*
            $frm = $rs->fields['form_data'];
            print_r(@$this->html_to_obj($frm));
            */

            $udah = array();
            foreach ($data as $k => $v)
            {
                $udah[$k] = 1;

                if (is_array($v))
                {
                    $s = '';
                    foreach ($v as $kk => $vv)
                    {
                        if ($s != '') $s .= ", ";

                        $s .= $vv;
                    }

                    $t = str_replace('{'.strtolower($k).'}', $s, $t);
                    $t = str_replace('{'.strtoupper($k).'}', $s, $t);

                }
                else
                {
                    $data_txt = nl2br($v);

                    $t = str_replace('{'.strtolower($k).'}', $data_txt, $t);
                    $t = str_replace('{'.strtoupper($k).'}', $data_txt, $t);
                }
            }

            /*
            $tpl->Assign('ONE', $t);
            $tpl->parsedPage();
            $tpl->setParsedAsTemplate();
            */

            //std values
            $sql = "SELECT (CASE WHEN a.pid = 0 THEN a.nama_bebas ELSE b.name_real END) AS name_real,
                        (CASE WHEN a.pid = 0 THEN a.sex_bebas ELSE b.sex END) AS sex, a.no_reg, a.reg_date,
                        AGE(DATE(a.reg_date), DATE(CASE WHEN a.pid = 0 THEN a.lahir_bebas ELSE b.date_birth END)) AS age,
                        (CASE WHEN a.is_inpatient = 'f' THEN 'OP' ELSE 'IP' END) as code_inpatient, c.name_formal,
                        (COALESCE(d.class_name, '') || ' - ' || COALESCE(d.room_prefix, '')) AS class_name,
                        e.name_real AS doctor, f.weight, f.height, f.bmi, b.blood_group, b.photo, format_rm(b.pid) AS norm,
                        b.pid, a.regpid, (CASE WHEN a.pid = 0 THEN a.lahir_bebas ELSE b.date_birth END) AS date_of_birth,
                        a.referrer_dr, a.referrer_internal_dr, a.referrer_name, a.referrer_individu_perujuk, a.referrer_address,
                        a.kode_provider, a.nama_provider, a.alamat_provider, b.birth_place
                    FROM person b
                    LEFT JOIN regpatient a ON b.pid = a.pid
                    LEFT JOIN department c ON a.current_dept_nr = c.did
                    LEFT JOIN vhotel_allbed d ON a.current_bed_nr = d.hbid
                    LEFT JOIN person e ON a.doctor_id = e.pid
                    LEFT JOIN general f ON a.regpid = f.regpid
                    WHERE a.regpid = ".$rs->fields['regpid'];
            $rs = $base->dbQuery($sql);

            // assign yg std dulu
            /**
            $arr = array();
            $ada = preg_match_all('/{(.*)}/', $t, $arr);
            if ($ada > 0)
            {
                foreach ($arr[1] as $k => $v)
                {
                    if (strstr($v, "\n") == '' && $udah[$v] == '')
                    {
                        $t = str_replace('{'.$v.'}', '', $t);
                    }
                }
            }
            **/

            $tpl->assign('DATA_BODY', $t);

            $tpl->assign(array(
                'PATH_ASSETS'               => '../../../../../',
                'NO_RM'                     => $rs->fields['norm'],
                'NAMA_PASIEN'               => $rs->fields['name_real'],
                'GENDER'                    => $rs->fields['sex'] == 'f' ? 'Female' : 'Male',
                'SEX'                       => $rs->fields['sex'] == 'f' ? 'Perempuan' : 'Laki - Laki',
                'UMUR'                      => str_replace('years', 'Th.', str_replace('mon', 'bln.', str_replace('mons', 'bln.', str_replace('days', 'hr.', $rs->fields['age'])))),
                'NOREG'                     => $rs->fields['code_inpatient'].'#'.$rs->fields['no_reg'],      
                'reg_date'                  => date('d F, Y', strtotime($rs->fields['reg_date'])),
                'name_formal'               => $rs->fields['name_formal'] . ($rs->fields['code_inpatient'] == 'IP' ? ', ' . $rs->fields['class_name'] : ''),
                'doctor'                    => $rs->fields['doctor'],
                'weight'                    => $rs->fields['weight'] ? $rs->fields['weight'] : '-',
                'height'                    => $rs->fields['height'] ? $rs->fields['height'] : '-',
                'bmi'                       => $rs->fields['bmi'] ? $rs->fields['bmi'] : '-',
                'blood_group'               => $rs->fields['blood_group'] ? $rs->fields['blood_group'] : '-',
                'photo'                     => _show_person_photo($pid, $regpid, $rs->fields['sex'], $rs->fields['photo']),
                'PLACE_LAHIR'               => $rs->fields['birth_place'],
                'TGL_LAHIR'                 => $dp->dbtstamp2string($rs->fields['date_of_birth']),
                'referrer_dr'               => $rs->fields['referrer_dr'],
                'referrer_internal_dr'      => $rs->fields['referrer_internal_dr'] < 0 ? $this->_get_doctor_name($base, $rs->fields['referrer_internal_dr']) : '',
                'referrer_name'             => $rs->fields['kode_provider'] ? $rs->fields['kode_provider'] : $rs->fields['referrer_name'],
                'referrer_individu_perujuk' => $rs->fields['kode_provider'] ? $rs->fields['nama_provider'] : $rs->fields['referrer_individu_perujuk'],
                'referrer_address'          => $rs->fields['kode_provider'] ? $rs->fields['alamat_provider'] : $rs->fields['referrer_address'],
                'VNOW'                      => date('d-m-Y'),
            ));

            $this->_infors($base, $tpl);

            $tpl->echoParsedPage();
        } /*}}}*/

        function sub_viewAskepForm (&$base) /*{{{*/
	{
	    // if($this->S['userdata']->pid == 1) $base->db->debug = true;
            $tpl = $base->_get_tpl('modules/patient/patient_medical_document/view_askep_form_builder.html');
            loadClass('dateparse');
            $dp = New DateParse;
            $adlid = intval($this->get_var('adlid'));
            $pid = intval($this->get_var('pid'));
            $regnum = $this->get_var('regnum');
            $regpid = intval($this->get_var('regpid'));

            // FT-230094-Melakukan_penyesuain_terhadap_fitur_untuk_melakukan_perbaikan_data_medis_pasien[AI] START
            $enable_batal_final_document = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'enable_batal_final_document'");

            if ($enable_batal_final_document == 't') {
                // auto-final H+2 dinonaktifkan, is_final murni mengikuti kolom aslinya
                $is_final_case = "b.is_final";
            } else {
                $is_final_case = "(CASE WHEN b.is_final IS TRUE OR age(now(), c.discharge_date) > INTERVAL '48 hours'
                            THEN TRUE ELSE FALSE END)"; // untuk 2x24 jam setelah discharged, dianggap final
            }
            // FT-230094-Melakukan_penyesuain_terhadap_fitur_untuk_melakukan_perbaikan_data_medis_pasien[AI] END

            $sql = "SELECT a.form_data, a.print_data, a.iform, b.*
                        -- , (CASE WHEN b.is_final IS TRUE AND age(now(), b.tanggal) > INTERVAL '2 hours'
                        --     THEN TRUE ELSE FALSE END) AS is_final -- untuk last update <= 2 jam masih boleh edit
                        , $is_final_case AS is_final
                        , age(now(), b.tanggal) as umur, c.doctor_id as dpjp
	            		, c.pid as pid_pat
                        , a.hook_module
                        , a.hook_fn_load
                        , a.hook_fn_save
                    FROM askep_list a, askep_data_list b, regpatient c
                    WHERE a.alid = b.alid AND b.regpid = c.regpid AND b.adlid = $adlid";
            $rs = $base->dbQuery($sql);

            $login_pid = $this->S['userdata']->pid;

            $has_rm_access = $base->dbGetOne("
                SELECT 1
                FROM doctor_dept b
                JOIN emp e ON b.empid = e.empid
                JOIN person p ON e.pid = p.pid
                WHERE p.pid = {$login_pid}
                  AND b.did = 77
                LIMIT 1
            ");

            $doc_need_access_raw = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'alid_resume_medis'");
            $doc_need_access = array_map('intval', explode(',', $doc_need_access_raw));

            $alid = (int)$rs->fields['alid'];
            $is_doc_need_access = in_array($alid, $doc_need_access, true);

            $isDoc = $base->dbGetOne("SELECT is_doctor FROM person WHERE pid =". $this->S['userdata']->pid);

            // PF-223790-TC91204-CR_2400_-_Penyederhanaan_Fitur_Resume_Medis_Rawat_Jalan[AI] START
            $my_alid = (int)$base->dbGetOne("SELECT alid FROM askep_list WHERE listcode = 'RESUME_RAJAL_FIX'");
            $is_superadmin = $this->S['userdata']->pid == 1;
            // PF-223790-TC91204-CR_2400_-_Penyederhanaan_Fitur_Resume_Medis_Rawat_Jalan[AI] END

            if ($is_doc_need_access) {
              if ($has_rm_access) { 
                      $button_print = '<input class="btn" type="button"
                          onClick="printDoc(\'templates/v5/modules/patient/patient_medical_document/?cmd=printAskepForm&pid=\' 
                              + $(\'[name=pid]\').val() 
                              + \'&regpid=\' + $(\'[name=regpid]\').val() 
                              + \'&adlid=\' + $(\'[name=adlid]\').val()
                          )"
                          value="Print" />';
              } else {
                $button_print = '<input class="btn btn-default" type="button" disabled
                          title="Hanya petugas Rekam Medis yang dapat melakukan print"
                          value="Print" />';
              }

            } else {
              $button_print = '<input class="btn" type="button"
                          onClick="printDoc(\'templates/v5/modules/patient/patient_medical_document/?cmd=printAskepForm&pid=\' 
                              + $(\'[name=pid]\').val() 
                              + \'&regpid=\' + $(\'[name=regpid]\').val() 
                              + \'&adlid=\' + $(\'[name=adlid]\').val()
                          )"
                          value="Print" />';
            }
          
	    $alid_triase_cfg = (int)($base->dbGetOne("SELECT data FROM configs_rs WHERE confname='alid_triase' LIMIT 1") ?: 629);
	    if ((int)$rs->fields['alid'] == $alid_triase_cfg) {

		    $form_data = json_decode($rs->fields['data_json'], true);

		    if (is_array($form_data)) {

			    // Flatten nested format: {"key": {"value": "...", "label": "...", "type": "..."}} → {"key": "..."}
			    $form_data = array_map(function($val) {
				    if (is_array($val) && isset($val['value'])) {
					    return $val['value'];
				    }
				    return $val;
			    }, $form_data);

			    array_walk_recursive($form_data, function(&$item, $key) {
				    if ($item === null) { $item = ''; return; }
				    if (is_string($item)) {
					    $item = str_replace(array("'", '"'), '', $item);
					    $item = str_replace('\\', '/', $item);
				    }
			    });

		    } else {
			    $form_data = array();
		    }

		    $data_json = json_encode($form_data);
	
	    } else {
		    $form_data = json_decode($rs->fields['data_json'], true);
		    $html_form_data = $rs->fields['form_data'];
		    $html_form_data = $this->renderForeach($html_form_data, $form_data);

		    $data_form = array();
		    foreach ($form_data as $k => $v)
		    {
			    $data_form[$k] = str_replace(array("'", '"'), '', $v);
			    $data_form[$k] = str_replace('\\', '/', $data_form[$k]);
		    }

		    $data_json = json_encode($data_form);
	    }

            $sqld = "SELECT a.nama,a.pid FROM list_dokter a";
            $rsd = $base->dbquery($sqld);
            $sqlp = "SELECT nama, pid FROM list_perawat ORDER BY LOWER(nama)";
            $rsp = $base->dbquery($sqlp);
	    $opt_nurse2 = "";
            $opt_doctor = $opt_doctor_dpjp = $opt_nurse = $opt_nurse_login = $opt_emp = '';
            $sql_emp = $this->_comboDoctorNurse($base);
            $rs_emp = $base->dbQuery($sql_emp);
            while (!$rs_emp->EOF)
            {
                if ($rs_emp->fields['is_doctor'] == 't') {
                    $opt_doctor .= '<option value="'.$rs_emp->fields['pid'].'" data-ttd="'.$rs_emp->fields['ttd_master'].'">'.$rs_emp->fields['nama'].'</option>';
										$selected = ($rs_emp->fields['pid'] == $rs_header->fields['doctor_id']) ? "selected" : "";
                    $opt_doctor_dpjp .= '<option value="'.$rs_emp->fields['pid'].'" data-ttd="'.$rs_emp->fields['ttd_master'].'" '.$selected.'>'.$rs_emp->fields['nama'].'</option>';
								}

                if ($rs_emp->fields['is_nurse'] == 't') {
                    $opt_nurse .= '<option value="'.$rs_emp->fields['pid'].'" data-ttd="'.$rs_emp->fields['ttd_master'].'">'.$rs_emp->fields['nama'].'</option>';
										$selected = ($rs_emp->fields['pid'] == $this->S['userdata']->pid) ? "selected" : "";
                    $opt_nurse_login .= '<option value="'.$rs_emp->fields['pid'].'" data-ttd="'.$rs_emp->fields['ttd_master'].'" '.$selected.'>'.$rs_emp->fields['nama'].'</option>';
                    // Escape backtick dan karakter HTML
$nama = htmlspecialchars($rs_emp->fields['nama'], ENT_QUOTES);

// Ganti backtick agar aman untuk JS template literal
$nama = str_replace('`', '&#96;', $nama);

$ttd  = htmlspecialchars($rs_emp->fields['ttd_master'], ENT_QUOTES);
$pid  = htmlspecialchars($rs_emp->fields['pid'], ENT_QUOTES);

$opt_nurse2 .= '<option value="'.$pid.'" data-ttd="'.$ttd.'">'.$nama.'</option>';

		}

                $opt_emp .= '<option value="'.$rs_emp->fields['pid'].'" data-ttd="'.$rs_emp->fields['ttd_master'].'">'.$rs_emp->fields['nama'].'</option>';

                $rs_emp->MoveNext();
            }

            $is_use_esign_configs = (!empty($this->S['userdata']->esign_configs)) ? 't' : 'f';
            if (!empty(json_decode($rs->fields['data_signer'], true))) {
              $base->db->SetFetchMode(ADODB_FETCH_ASSOC);
              $data_signer = $base->dbQuery("SELECT x.*, COALESCE(e.name_real,b.name_real) AS signer_name_real, d.signer_status, c.edid, d.sign_url,
                  (CASE
                    WHEN d.signer_status = 0 THEN 'Waiting'
                    WHEN d.signer_status = 1 THEN 'Signed'
                    WHEN c.edid IS NULL THEN 'Belum Dilakukan Pengajuan'
                    ELSE ''
                  END) AS signer_status_text
                FROM (
                  SELECT signature, a.adlid, NULLIF(signer->>'signer_id', '')::int4 AS signer_id, signer->>'signer_name' AS signer_name
                  FROM askep_data_list a, jsonb_each(a.data_signer) AS _(signature, signer)
                  WHERE a.adlid = $adlid
                ) x
                LEFT JOIN person b ON x.signer_id = b.pid
                LEFT JOIN esign_document c ON x.adlid = c.reff_id AND c.source = 'form_builder'
		LEFT JOIN esign_document_signer d ON c.edid = d.edid AND x.signature = d.signature_text
		LEFT JOIN esign_relations e ON x.signer_id = e.pid AND e.esign_name = x.signer_name");
              $base->db->SetFetchMode(ADODB_FETCH_DEFAULT);
              $data_signer = $data_signer->GetAssoc();
            }

                        $rs_antibiotik = $base->dbQuery("SELECT t.nama_pasien,t.noreg , td2.kode_brg as kode_brg, m.nama_brg as nama_barang
                    FROM transaksi t
                    LEFT JOIN transaksi_d td2 ON td2.kode_trans = t.kode_trans
                    LEFT JOIN mst_barang m ON td2.kode_brg = m.kode_brg
                   	WHERE m.kode_benbrg ='M002' AND t.noreg = $regpid");

            $opt_antibiotik = '';
            while (!$rs_antibiotik->EOF)
            {
                $opt_antibiotik .= '<option value="'.$rs_antibiotik->fields['kode_brg'].' - '.$rs_antibiotik->fields['nama_barang'].'">'
                     . $rs_antibiotik->fields['nama_barang']
                     . '</option>';

                $rs_antibiotik->MoveNext();
	    }

	    // B: FT-144819-Impresi_klinik_satusehat
        $sql_impresi_klinik = "SELECT code_hl7, display_en
            FROM mst_prognosis_term
            ORDER BY mptid";
        $rs_impresi = $base->dbQuery($sql_impresi_klinik);

        $opt_prognosis_term = '';
        while (!$rs_impresi->EOF)
        {
            $opt_prognosis_term .= '<option value="'.$rs_impresi->fields['code_hl7'].'">'.$rs_impresi->fields['display_en'].'</option>';
            $rs_impresi->MoveNext();
        }

            // Pre-replace variabel template triase yang tidak ada di data_json
            $form_data_html = $rs->fields['form_data'];
            $alid_triase_cfg = (int)($base->dbGetOne("SELECT data FROM configs_rs WHERE confname='alid_triase' LIMIT 1") ?: 629);
            if ((int)$rs->fields['alid'] == $alid_triase_cfg) {
                $base->dbsetMode(ADODB_FETCH_ASSOC);
                $pt = $base->dbQuery("SELECT pt.tahun_lahir, get_name(pt.doctor_id) AS nama_dokter,
                                      pt.name_real AS nama_pasien,
                                      TO_CHAR(pt.waktu_kedatangan, 'DD-MM-YYYY HH24:MI') AS waktu_datang
				      , adl.create_id, pt.doctor_id
                                      FROM patient_triase pt
                                      JOIN askep_data_list adl ON adl.adlid = pt.adlid::int
				      WHERE adl.regpid = $regpid
				      ORDER BY adl.create_time DESC
				      LIMIT 1");
                $petugas_triase = $base->dbGetOne("SELECT name_real FROM person WHERE pid = " . (int)$pt->fields['doctor_id']);
                if (!$pt->EOF) {
                    $form_data_html = str_replace('{VTAHUN_LAHIR}',   $pt->fields['tahun_lahir'],  $form_data_html);
                    $form_data_html = str_replace('{VNAMA_DOKTER}',   $pt->fields['nama_dokter'],  $form_data_html);
                    $form_data_html = str_replace('{VPETUGAS_TRIASE}',$petugas_triase,              $form_data_html);
                    $form_data_html = str_replace('{VNAMA_PASIEN}',   $pt->fields['nama_pasien'],  $form_data_html);
                    $form_data_html = str_replace('{VWAKTU_DATANG}',  $pt->fields['waktu_datang'], $form_data_html);
                    $form_data_html = str_replace('{VDOCTOR_ID}',     '',                          $form_data_html);
                }
                // Scope switchTab agar tidak mempengaruhi .tab-pane di outer template (mencegah blank page)
                $form_data_html = str_replace(
                    "document.querySelectorAll('.tab-pane').forEach",
                    "(document.getElementById('form_triase_main') || document).querySelectorAll('.tab-pane').forEach",
                    $form_data_html
                );
                $form_data_html = str_replace(
                    "document.querySelectorAll('.tab-btn').forEach",
                    "(document.getElementById('form_triase_main') || document).querySelectorAll('.tab-btn').forEach",
                    $form_data_html
                );

		$html_form_data = $form_data_html;

	}
	$ifirm_id = $base->dbGetOne("SELECT ifirm_id FROM regpatient WHERE regpid = $regpid");
	$ifirm_icd10 = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'insurance_mandatory_for_icd10'");
            $ifirm_icd10 = explode(',', $ifirm_icd10);
            $show_icd10_admedika = 'f';
            if(in_array($ifirm_id, $ifirm_icd10)){
                $show_icd10_admedika = 't';
            }

            $mandatory_for_icd10 = 'f';
            if($regpid){
                if($show_icd10_admedika == 't'){
                        $mandatory_for_icd10 = 't';
                }
            }

	    $darimana = $this->get_var('darimana');

            $close_after_save = $print_after_save = "";
            if($darimana == 'info_regis'){
              $close_after_save = "yes";
            }

            // PF-223790-TC91204-CR_2400_-_Penyederhanaan_Fitur_Resume_Medis_Rawat_Jalan[AI] START
            if ($alid === $my_alid) {
                $disp_request_esign = $rs->fields['is_final'] == 't' && $is_use_esign_configs == 't'
                    && ($isDoc == 't' || $is_superadmin) ? '' : 'hidden';
            } else {
                $disp_request_esign = $rs->fields['is_final'] == 't' && $is_use_esign_configs == 't' ? '' : 'hidden';
            }
            // PF-223790-TC91204-CR_2400_-_Penyederhanaan_Fitur_Resume_Medis_Rawat_Jalan[AI] END

            $tpl->Assign(array(
                'RELPATH'           => $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'],
                'RND'               => rand(999,999999),
		//'DATA'              => $form_data_html,
		'DATA'              => $html_form_data,
                'ADLID'             => $adlid,
                'ALID'              => $rs->fields['alid'],
		'IFORM'		    => $rs->fields['iform'],
		'MANDATORY_FOR_ICD10' => $mandatory_for_icd10,
		'SHOW_ICD10_ADMEDIKA' => $show_icd10_admedika == 't' ? '' : 'display:none;',
                'HIDE_ICD10_ADMEDIKA' => $show_icd10_admedika == 't' ? 'display:none;' : '',
                'PID'               => $rs->fields['pid_pat'],
                'IS_FINAL'          => $rs->fields['is_final'],
                'chk_butuh_verif'   => ($rs->fields['butuh_verif'] == 't') ? 'checked="checked"' : '',
                'disable_verif'     => ($rs->fields['is_verif'] == 't') ? 'style="pointer-events:none"' : '',
                'REGPID'            => $regpid,
                'MYJSON'            => $data_json,
								'VTGL_REGIS'        => $regpid ? $base->dbGetOne("SELECT TO_CHAR(reg_date, 'DD-MM-YYYY') FROM regpatient WHERE regpid = ".$regpid) : '',
                'PROFILE_HEADER'    => $this->get_var('only_form_askep', false) ? '' : _getProfilePasientHeader($base, $pid, $regnum, $jwt, $regpid),
                'NAV'               => $this->get_var('only_form_askep', false) ? '' : _getNav($base, $pid, $regnum, $jwt, $regpid),
                'class_nav'         => $this->get_var('only_form_askep', false) ? 'col-xs-12 col-sm-1 no-padding' : 'col-xs-12 col-sm-2 no-padding',
                'class_nav_col'    => $this->get_var('only_form_askep', false) ? 'col-sm-12' : 'col-sm-10',
                'caller'         => $this->get_var('caller', false),
                'regnum'         => $regnum,
                'class_hide'        => $this->get_var('only_form_askep', false) ? 'hidden' : '',
                'VSHOWPRINT'        => $rs->fields['print_data'] == '' ? 'none':'',
                'opt_nurse2'        => $opt_nurse2, 
                'opt_doctor'        => $opt_doctor,
                'opt_nurse'         => $opt_nurse,
		'opt_emp'           => $opt_emp,
		'opt_prognosis_term' => $opt_prognosis_term,
                'opt_doctor_dpjp'		=> $opt_doctor_dpjp,
                'opt_nurse_login' 	=> $opt_nurse_login,
		'PATIENT_NAME_SATUSEHAT'      => $base->dbGetOne("SELECT satusehat_nama FROM person WHERE pid = $pid"),
		'IHS_PASIEN'        => $base->dbGetOne("SELECT ihs_pasien FROM person WHERE pid = $pid"),
                'OPT_DAY'           => $dp->get_combo_option_date(date('d')),
                'OPT_MONTH'         => $dp->get_combo_option_month(date('m')),
                'OPT_YEAR'          => $dp->get_combo_option_year(date('Y'), date('Y') - 2, date('Y')),
                'DOCTOR_LIST' => str_replace(array('<select name="def_doc_id" >', '</select>'), array('',''), $rsd->getMenu2('def_doc_id','',true,false,0,'')),
                'NURSE_LIST' => str_replace(array('<select name="def_nurse_id" >', '</select>'), array('',''), $rsp->getMenu2('def_nurse_id','',true,false,0,'')),
                'HEADER'    => ' ',
                'TTD_USER'  => $base->dbGetone("SELECT ttd FROM emp WHERE pid = '{$_SESSION['userdata']->pid}'"),
                'NAME_USER'     => $base->dbGetone("SELECT name_real FROM person WHERE pid = '{$_SESSION['userdata']->pid}'"),
								'PATH_ASSETS'               => '',
								'VPEMFISIK'     => '&nbsp;',
								'VDIAG_AWAL'    => '&nbsp;',

                'DISP_REQUEST_ESIGN' => $disp_request_esign,
                'IS_USE_ESIGN_CONFIGS' => $is_use_esign_configs,
                'ESIGN_DRIVER' => $this->S['userdata']->esign_configs->driver,
                'IS_REQUEST_ESIGN' => $base->dbGetOne("SELECT 't' FROM esign_document WHERE source = 'form_builder' AND reff_id = {$adlid}"),
                'DATA_SIGNER' => json_encode($data_signer),
                'VUSER_ID' => $this->S['userdata']->pid,
                'BUTTON_PRINT' => $button_print,
                'DPJP_ID'   => $rs->fields['dpjp'],
                'IS_DOK_NEED_ACCESS' => $is_doc_need_access ? 't' : 'f',
                'IS_DOC' => $isDoc,
		'BASEURL' => $base->kcfg['url'],
                'opt_antibiotik' => $opt_antibiotik,

		'DARIMANA' => $darimana,
		'close_after_save' => $close_after_save,
                'print_after_save' => $print_after_save,
                // PF-223790-TC91204-CR_2400_-_Penyederhanaan_Fitur_Resume_Medis_Rawat_Jalan[AI] START
                'MY_ALID'       => $my_alid,
                'IS_SUPERADMIN' => $is_superadmin ? 't' : 'f',
                // PF-223790-TC91204-CR_2400_-_Penyederhanaan_Fitur_Resume_Medis_Rawat_Jalan[AI] END
    ));
            $this->askep_ppa($base,$tpl);
            $this->exec_askep_load_hook($base, (object) $rs->fields, $tpl);
            $tpl->echoParsedPage();
        } /*}}}*/

function compareJsonSeparated($old, $new, $excludeFields = [])
{
    $result = [
        'modified' => [],
        'added'    => []
    ];

    foreach ($new as $key => $value) {

        // Exclude field tertentu
        if (in_array($key, $excludeFields)) {
            continue;
        }

        // Skip field diawali underscore
        if (substr($key, 0, 1) === '_') {
            continue;
        }

        $oldVal = isset($old[$key]) ? $old[$key] : null;

        $isOldEmpty = ($oldVal === null || trim((string)$oldVal) === '' || $oldVal === []);
        $isNewEmpty = ($value === null || trim((string)$value) === '' || $value === []);

        // ===== PENAMBAHAN =====
        if ($isOldEmpty && !$isNewEmpty) {
            $result['added'][$key] = $value;
        }

        // ===== PERUBAHAN =====
        elseif (!$isOldEmpty && !$isNewEmpty && $oldVal != $value) {
            $result['modified'][$key] = [
                'old' => $oldVal,
                'new' => $value
            ];
        }
    }

    return $result;
}


function sub_historyAskepForm (&$base) /*{{{*/
{
    $tpl = $base->_get_tpl('modules/patient/patient_medical_document/history_askep_form.html');
    $tpl->defineDynamicBlock('row');

    $adlid  = intval($this->get_var('adlid'));
    $pid    = intval($this->get_var('pid'));
    $regnum = $this->get_var('regnum');
    $regpid = intval($this->get_var('regpid'));

    $exclude = [
        'signature_name_arr',
        'final',
        'signer_id_arr',
        'signer_name_arr'
    ];

    $addSQL = ($adlid != 0)
        ? "AND b.adlid = ".$adlid
        : "AND b.regpid = ".$regpid;

    $sql = "
        SELECT 
            b.data_json,
            b.data_terbaru_json,
            b.is_final,
            b.ip_address,
            b.adlib,
            b.tanggal,
            b.delete_note,
            a.name_real AS delby,
            c.name_real AS createby,
            z.listname,
            b.delete_time
        FROM askep_data_list_backup b
        LEFT JOIN person a ON b.delete_id = a.pid
        LEFT JOIN person c ON b.create_id = c.pid
        LEFT JOIN askep_list z ON b.alid = z.alid
        WHERE 1 = 1 $addSQL
        ORDER BY b.delete_time ASC
    ";

    $rs = $base->dbQuery($sql);

    if ($rs->EOF) {

        $tpl->assignDynamic('row', [
            'listname'   => '',
            'tanggal'    => '',
            'delby'      => '',
            'createby'   => '',
            'note'       => '&nbsp;',
            'button'     => '',
            'no'         => '',
            'ip_address' => '',
            'status'     => '',
            'PERUBAHAN'  => '',
            'PENAMBAHAN' => ''
        ]);

        $tpl->parseConcatDynamic('row');
    }

    $no = 1;

    while (!$rs->EOF) {

        $status = '';

        if ($rs->fields['is_final'] == 't') {
            $status = 'Save Final';
        } elseif ($rs->fields['is_final'] == 'f' && $rs->fields['delete_note'] == 'Print') {
            $status = 'Print';
        } elseif ($rs->fields['is_final'] == 'f') {
            $status = 'Save Draft';
        }

        $oldJson = json_decode($rs->fields['data_json'], true);
        $newJson = json_decode($rs->fields['data_terbaru_json'], true);

        if (!is_array($oldJson)) $oldJson = [];
        if (!is_array($newJson)) $newJson = [];

        $diff = $this->compareJsonSeparated($oldJson, $newJson, $exclude);

        $htmlModified = '';
        $htmlAdded    = '';

        // ===== PERUBAHAN =====
        if (!empty($diff['modified'])) {

            foreach ($diff['modified'] as $field => $val) {

                $old = htmlspecialchars($val['old']);
                $new = htmlspecialchars($val['new']);

                $htmlModified .= "
                    <div style='margin-bottom:6px;padding:6px;background:#fff3cd;border-left:4px solid orange'>
                        <b>$field</b><br>
                        <span style='color:red'>$old</span>
                        →
                        <span style='color:green'>$new</span>
                    </div>
                ";
            }

        } else {

            $htmlModified = "<span style='color:gray'>Tidak ada perubahan</span>";
        }

        // ===== PENAMBAHAN =====
        if (!empty($diff['added'])) {

            foreach ($diff['added'] as $field => $val) {

                $val = htmlspecialchars($val);

                $htmlAdded .= "
                    <div style='margin-bottom:6px;padding:6px;background:#d4edda;border-left:4px solid green'>
                        <b>$field</b><br>
                        $val
                    </div>
                ";
            }

        } else {

            $htmlAdded = "<span style='color:gray'>Tidak ada penambahan</span>";
        }

        $tpl->assignDynamic('row', [

            'no'        => $no++,

            'tanggal'   => date('d-M-Y H:i', strtotime($rs->fields['delete_time'])),

            'delby'     => ($rs->fields['delete_note'] != 'Print')
                ? $rs->fields['delby']
                : '',

            'createby'  => $rs->fields['createby'],

            'note'      => $rs->fields['delete_note'],

            'listname'  => $rs->fields['listname'],

            'button'    => ($rs->fields['delete_note'] != 'Print')
                ? '<input class="btn" type="button" value="View"
                    onclick="openAskepPopup('.(int)$rs->fields['adlib'].')"
                />'
                : '',

            'ip_address' => $rs->fields['ip_address'],

            'status'     => $status,

            'PERUBAHAN'  => $htmlModified,

            'PENAMBAHAN' => $htmlAdded
        ]);

        $tpl->parseConcatDynamic('row');

        // PENTING: HARUS SELALU DIPANGGIL
        $rs->MoveNext();
    }

    $tpl->Assign([

        'PATH_ASSETS' => '../../../../../',

        'RELPATH' => $base->kcfg['relpath'].'templates/'.$_SESSION['template'],

        'RND' => rand(999,999999),

        'ADLID'  => $adlid,
        'PID'    => $pid,
        'REGPID' => $regpid,

        'PROFILE_HEADER' => _getProfilePasientHeader($base,$pid,$regnum,$jwt,$regpid),

        'NAV' => _getNav($base,$pid,$regnum,$jwt,$regpid),

        'NAMA_PASIEN' => $base->dbgetone("SELECT get_name($pid)"),

        'no_rm' => $base->dbgetone("SELECT format_rm($pid)"),

        'nama_dokumen' => $base->dbgetone("
            SELECT b.listname
            FROM askep_data_list_backup a
            JOIN askep_list b ON a.alid = b.alid
            WHERE adlid = $adlid
        ")
    ]);

    $tpl->echoParsedPage();
}
	function sub_viewHistoryAskepForm (&$base)
	{
    // if ($this->S['userdata']->pid == 1) $base->db->debug = true;
			$regpid = intval($this->get_var('regpid', '', 'int'));
      
      $tpl = $base->_get_tpl('modules/patient/patient_medical_document/view_askep_form_builder_history.html');

            loadClass('dateparse');
            $dp = New DateParse;

            $adlib = intval($this->get_var('adlib'));

            $sql = "SELECT *, d.name_real AS nama_lengkap
                    FROM askep_data_list_backup a, askep_list b, regpatient c, person d
                    WHERE b.alid = a.alid AND c.regpid = a.regpid AND d.pid = c.pid AND a.adlib = $adlib";
            $rs = $base->dbQuery($sql);

            $data = json_decode($rs->fields['data_json']);
            $t = $rs->fields['form_data'];
            $judul = $rs->fields['listname'];

            $udah = array();
            foreach ($data as $k => $v)
            {
                $udah[$k] = 1;

                if (is_array($v))
                {
                    $s = '';
                    foreach ($v as $kk => $vv)
                    {
                        if ($s != '') $s .= ", ";

                        if(strpos($vv, 'askep_image/') !== FALSE){
                            //$vv = KCFG_BASEDIR.$vv;
                        }

                        $s .= $vv;
                    }

                    $t = str_replace('{'.strtolower($k).'}', $s, $t);
                    $t = str_replace('{'.strtoupper($k).'}', $s, $t);

                }
                else
                {
                    if(strpos($v, 'askep_image/') !== FALSE){
                        //$v = KCFG_BASEDIR.$v;
                        if($k=='paraf_doctor')
                        $t = str_replace('<img id="image_paraf_doctor" src="">', '<img id="image_paraf_doctor" src="../../../../../'.$v.'" style="margin-left: 50px; width: 100px; height: 100px;">', $t);

                        if($k=='paraf_pasien')
                        $t = str_replace('<img id="image_paraf_pasien" src="">', '<img id="image_paraf_pasien" src="../../../../../'.$v.'" style="margin-left: 50px; width: 100px; height: 100px;">', $t);
                    }
                    $data_txt = nl2br($v);

                    $t = str_replace('{'.strtolower($k).'}', $data_txt, $t);
                    $t = str_replace('{'.strtoupper($k).'}', $data_txt, $t);
                }
            }

            //std values
            $sql = "SELECT COALESCE(a.title_bebas, b.title)||' '||(CASE WHEN a.pid = 0 THEN a.nama_bebas ELSE b.name_real END) AS name_real,
                        (CASE WHEN a.pid = 0 THEN a.sex_bebas ELSE b.sex END) AS sex, a.no_reg, a.reg_date,
                        AGE(DATE(a.reg_date), DATE(CASE WHEN a.pid = 0 THEN a.lahir_bebas ELSE b.date_birth END)) AS age,
                        (CASE WHEN a.is_inpatient = 'f' THEN 'OP' ELSE 'IP' END) as code_inpatient, c.name_formal,
                        (COALESCE(d.class_name, '') || ' - ' || COALESCE(d.room_prefix, '')||' '|| COALESCE(d.room_nr, '') || ' - ' ||COALESCE(d.bed_nr,0)) AS class_name,
                        e.name_real AS doctor, f.weight, f.height, f.bmi, b.blood_group, b.photo, format_rm(b.pid) AS norm,
                        b.pid, a.regpid, (CASE WHEN a.pid = 0 THEN a.lahir_bebas ELSE b.date_birth END) AS date_of_birth,
                        a.referrer_dr, a.referrer_internal_dr, a.referrer_name, a.referrer_individu_perujuk, a.referrer_address,
                        a.kode_provider, a.nama_provider, a.alamat_provider, b.birth_place,COALESCE(g.ifirm_name, 'UMUM') as penjamin, b.nat_id_nr
                    FROM person b
                    LEFT JOIN regpatient a ON b.pid = a.pid
                    LEFT JOIN department c ON a.current_dept_nr = c.did
                    LEFT JOIN vhotel_allbed d ON a.current_bed_nr = d.hbid
                    LEFT JOIN person e ON a.doctor_id = e.pid
                    LEFT JOIN general f ON a.regpid = f.regpid
                    LEFT JOIN insurance_firm g ON a.ifirm_id = g.ifirm_id
                    WHERE a.regpid = ".$rs->fields['regpid'];
            $rs_header = $base->dbQuery($sql);

            $form_data = json_decode($rs->fields['data_json']);

						handleAskepValues($form_data); // diganti biar recursive - ihsan
            $data_json = json_encode($form_data);

            $tpl->assign('DATA_BODY', $t);
        
        $sqld = "SELECT a.nama,a.pid FROM list_dokter a";
        $rsd = $base->dbquery($sqld);

        $sqlp = "SELECT nama, pid FROM list_perawat ORDER BY LOWER(nama)";
        $rsp = $base->dbquery($sqlp);

        $dataHeaderPatient = array(
            'PID'               => $pid,
                'IS_FINAL'          => $rs->fields['is_final'],
                'REGPID'            => $regpid,
                'MYJSON'            => $data_json,
                'RELPATH'           => $this->get_var("ext") == 't' ? $base->kcfg['relpath'] . 'templates/v5' : $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'],
                'RND'               => rand(999,999999),

                'PATH_ASSETS'               => '../../../../../',
                'no_rm'                     => $rs_header->fields['norm'],
                'nama_lengkap'               => $rs_header->fields['name_real'],
                'GENDER'                    => $rs_header->fields['sex'] == 'f' ? 'Female' : 'Male',
                'gender'                       => $rs_header->fields['sex'] == 'f' ? 'Perempuan' : 'Laki - Laki',
                'UMUR'                      => str_replace('years', 'Th.', str_replace('mon', 'bln.', str_replace('mons', 'bln.', str_replace('days', 'hr.', $rs_header->fields['age'])))),
                'NOREG'                     => $rs_header->fields['code_inpatient'].'#'.$rs->fields['no_reg'],
                'reg_date'                  => date('d F, Y', strtotime($rs_header->fields['reg_date'])),
                'kelas'               => $rs_header->fields['name_formal'] .' / '. ($rs_header->fields['code_inpatient'] == 'IP' ? ', ' . $rs_header->fields['class_name'] : ''),
                'dokter_pemeriksa'          => $rs_header->fields['doctor'],
                'weight'                    => $rs_header->fields['weight'] ? $rs_header->fields['weight'] : '-',
                'height'                    => $rs->fields['height'] ? $rs->fields['height'] : '-',
                'bmi'                       => $rs->fields['bmi'] ? $rs->fields['bmi'] : '-',
                'blood_group'               => $rs->fields['blood_group'] ? $rs->fields['blood_group'] : '-',
                'photo'                     => _show_person_photo($pid, $regpid, $rs->fields['sex'], $rs->fields['photo']),
                'PLACE_LAHIR'               => $rs_header->fields['birth_place'],
                'tgl_lahir'                 => $dp->dbtstamp2stringina($rs_header->fields['date_of_birth']),
                'referrer_dr'               => $rs->fields['referrer_dr'],
                'referrer_internal_dr'      => $rs->fields['referrer_internal_dr'] < 0 ? $this->_get_doctor_name($base, $rs->fields['referrer_internal_dr']) : '',
                'referrer_name'             => $rs->fields['kode_provider'] ? $rs->fields['kode_provider'] : $rs->fields['referrer_name'],
                'referrer_individu_perujuk' => $rs->fields['kode_provider'] ? $rs->fields['nama_provider'] : $rs->fields['referrer_individu_perujuk'],
                'referrer_address'          => $rs->fields['kode_provider'] ? $rs->fields['alamat_provider'] : $rs->fields['referrer_address'],
                'VNOW'                      => date('d-m-Y'),
                'perusahaan_penjamin'       => $rs_header->fields['penjamin'],
                'nik' 											=> $rs_header->fields['nat_id_nr'],
                'judul'                     => $judul,
								'RS_LOGO_PRINT_NOTXT' => $base->dbGetOne("select data from configs where confname='logo_print_notxt'"),
    );

				$opt_doctor = $opt_doctor_dpjp = $opt_nurse = $opt_nurse_login = $opt_emp = '';
        $sql_emp = $this->_comboDoctorNurse($base);
        $rs_emp = $base->dbQuery($sql_emp);
        while (!$rs_emp->EOF)
        {
            if ($rs_emp->fields['is_doctor'] == 't')
                $opt_doctor .= '<option value="'.$rs_emp->fields['pid'].'" data-ttd="'.$rs_emp->fields['ttd_master'].'">'.$rs_emp->fields['nama'].'</option>';

						if ($rs_emp->fields['is_nurse'] == 't') {
								$opt_nurse .= '<option value="'.$rs_emp->fields['pid'].'" data-ttd="'.$rs_emp->fields['ttd_master'].'">'.$rs_emp->fields['nama'].'</option>';
								$selected = ($rs_emp->fields['pid'] == $this->S['userdata']->pid) ? "selected" : "";
								$opt_nurse_login .= '<option value="'.$rs_emp->fields['pid'].'" data-ttd="'.$rs_emp->fields['ttd_master'].'" '.$selected.'>'.$rs_emp->fields['nama'].'</option>';
						}

            $opt_emp .= '<option value="'.$rs_emp->fields['pid'].'" data-ttd="'.$rs_emp->fields['ttd_master'].'">'.$rs_emp->fields['nama'].'</option>';

            $rs_emp->MoveNext();
        }

        $tpl->assign(array(
                'PRINT'        => 't',
                'opt_doctor'               => $opt_doctor,
                'opt_nurse'                => $opt_nurse,
                'opt_emp'                  => $opt_emp,
                'opt_doctor_dpjp'					 => $opt_doctor_dpjp,
                'opt_nurse_login' 				 => $opt_nurse_login,
                'PID'               => $pid,
                'ALID'              => $rs->fields['alid'],
                'ADLID'             => $rs->fields['adlid'],
                'IS_FINAL'          => $rs->fields['is_final'],
                'REGPID'            => $regpid,
                'MYJSON'            => $data_json,
                'RELPATH'           => $this->get_var("ext") == 't' ? $base->kcfg['relpath'] . 'templates/v5' : $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'],
                'RND'               => rand(999,999999),
								'IS_CONVERT_PDF'    => $this->get_var('from', '', 'txt') == 'convert_pdf' ? 't' : 'f',

                'PATH_ASSETS'               => '../../../../../',
                'no_rm'                     => $rs_header->fields['norm'],
                'nama_lengkap'               => $rs_header->fields['name_real'],
                'GENDER'                    => $rs_header->fields['sex'] == 'f' ? 'Female' : 'Male',
                'gender'                       => $rs_header->fields['sex'] == 'f' ? 'Perempuan' : 'Laki - Laki',
                'UMUR'                      => str_replace('years', 'Th.', str_replace('mon', 'bln.', str_replace('mons', 'bln.', str_replace('days', 'hr.', $rs_header->fields['age'])))),
                'NOREG'                     => $rs_header->fields['code_inpatient'].'#'.$rs->fields['no_reg'],
                'reg_date'                  => date('d F, Y', strtotime($rs_header->fields['reg_date'])),
                'kelas'               => $rs_header->fields['name_formal'] .' / '. ($rs_header->fields['code_inpatient'] == 'IP' ? ', ' . $rs_header->fields['class_name'] : ''),
                'dokter_pemeriksa'                    => $rs_header->fields['doctor'],
                'weight'                    => $rs_header->fields['weight'] ? $rs_header->fields['weight'] : '-',
                'height'                    => $rs->fields['height'] ? $rs->fields['height'] : '-',
                'bmi'                       => $rs->fields['bmi'] ? $rs->fields['bmi'] : '-',
                'blood_group'               => $rs->fields['blood_group'] ? $rs->fields['blood_group'] : '-',
                'photo'                     => _show_person_photo($pid, $regpid, $rs->fields['sex'], $rs->fields['photo']),
                'PLACE_LAHIR'               => $rs_header->fields['birth_place'],
                'tgl_lahir'                 => $dp->dbtstamp2stringina($rs_header->fields['date_of_birth']),
                'referrer_dr'               => $rs->fields['referrer_dr'],
                'referrer_internal_dr'      => $rs->fields['referrer_internal_dr'] < 0 ? $this->_get_doctor_name($base, $rs->fields['referrer_internal_dr']) : '',
                'referrer_name'             => $rs->fields['kode_provider'] ? $rs->fields['kode_provider'] : $rs->fields['referrer_name'],
                'referrer_individu_perujuk' => $rs->fields['kode_provider'] ? $rs->fields['nama_provider'] : $rs->fields['referrer_individu_perujuk'],
                'referrer_address'          => $rs->fields['kode_provider'] ? $rs->fields['alamat_provider'] : $rs->fields['referrer_address'],
                'VNOW'                      => date('d-m-Y'),
                'perusahaan_penjamin'       => $rs_header->fields['penjamin'],
                'nik' 											=> $rs_header->fields['nat_id_nr'],
                'judul'                     => $judul,
								'DOCTOR_LIST' => str_replace(array('<select name="def_doc_id" >', '</select>'), array('',''), $rsd->getMenu2('def_doc_id','',true,false,0,'')),
												'NURSE_LIST' => str_replace(array('<select name="def_nurse_id" >', '</select>'), array('',''), $rsp->getMenu2('def_nurse_id','',true,false,0,'')),
								'HEADER'    => $this->printHeader($base, $dataHeaderPatient),
								'TTD_USER'      => $this->get_var("ext") == 't' ? '' : $base->dbGetone("SELECT ttd FROM emp WHERE pid = '{$_SESSION['userdata']->pid}'"),
								'NAME_USER'     => $this->get_var("ext") == 't' ? '' : $base->dbGetone("SELECT name_real FROM person WHERE pid = '{$_SESSION['userdata']->pid}'"),
								'VPEMFISIK'			=> '&nbsp;',
								'VDIAG_AWAL'		=> '&nbsp;',
								'VTGL_REGIS'        => $regpid ? $base->dbGetOne("SELECT TO_CHAR(reg_date, 'DD-MM-YYYY') FROM regpatient WHERE regpid = ".$regpid) : '',
    ));

            $this->_infors($base, $tpl);
            $this->info_rs($base, $tpl);
            //combo buat tenaga medis by rino
            $sql_tenaga = "SELECT title,tmid FROM tenaga_medis WHERE status<>1";
            $rs_tenaga = $base->dbquery($sql_tenaga);

            $rs_tenaga2 = "";

            while(!$rs_tenaga->EOF){
                        $rs_tenaga2 .= '<option value="'.$rs_tenaga->fields['title'].'">'
                        .$rs_tenaga->fields['title'].
                        '</option>';
                $rs_tenaga->movenext();
            }

            $rs_tenaga2 .= '<option value="dokter">Dokter</option>';

            $tpl->assign('COM_TENAGA_MEDIS',$rs_tenaga2);

            // khusus
            $slt_tegmed = "";
            $sql_tegmed = "SELECT a.pid, a.name_real, b.title
                FROM person a
                JOIN tenaga_medis b ON a.tmid = b.tmid
                WHERE a.tmid IN (15,16,17,18,20)

                UNION

                SELECT a.pid, a.nama AS name_real, 'dokter'
                FROM list_dokter_perawat a
                where a.is_doctor IS TRUE
                ORDER BY pid ASC;";
            $rs_tegmed = $base->dbquery($sql_tegmed);

            while(!$rs_tegmed->EOF){
                   $slt_tegmed .= '<option value="'.$rs_tegmed->fields['pid'].'"
                        data-title="'.$rs_tegmed->fields['title'].'">'
                        .$rs_tegmed->fields['name_real'].
                     '</option>';
                   $rs_tegmed->movenext();
            }
            $tpl->assign('opt_khusus_new', $slt_tegmed);
            $tpl->echoParsedPage();
			
  }


        function _comboDoctorNurse ($base, $param = '') /*{{{*/
        {
            $addSQL = "";
            $addJOIN = "";

            if ($param == 'nurse') $addSQL .= " AND is_nurse = 't'";
            elseif ($param == 'doctor') $addSQL .= " AND is_doctor = 't'";
            elseif ($param == 'doctor_op')
            {
                $addJOIN .= "INNER JOIN emp b ON b.pid = a.pid
                            INNER JOIN doctor_dept c ON c.empid = b.empid AND c.did IN (9, 20, 54, 250, 261, 298, 307, 310)";
                $addSQL .= " AND is_doctor = 't'";
            }
            elseif ($param == 'doctor_anas')
            {
                $addJOIN .= "INNER JOIN emp b ON b.pid = a.pid
                            INNER JOIN doctor_dept c ON c.empid = b.empid AND c.did = 66";
                $addSQL .= " AND is_doctor = 't'";
            }
            elseif ($param == 'nurse_ok')
            {
                $addJOIN .= "INNER JOIN emp b ON b.pid = a.pid
                            INNER JOIN doctor_dept c ON c.empid = b.empid AND c.did = 471";
                $addSQL .= " AND is_nurse = 't'";
            }

            $key = $this->get_var("q");

            if ($key != '')
                $addSQL .= " AND LOWER(TRIM(a.nama)) ILIKE LOWER('%$key%')";

            $sql = "SELECT DISTINCT TRIM(a.nama) AS nama, a.pid, b.ttd AS ttd_master, a.is_doctor, a.is_nurse
                    FROM list_dokter_perawat a
                    -- LEFT JOIN ttd_master b ON a.pid = b.pid
                    LEFT JOIN emp b ON a.empid = b.empid
                    $addJOIN
                    WHERE a.is_dead = 'f' AND a.is_discharged = 'f' $addSQL
                    ORDER BY nama";

            return $sql;
        } /*}}}*/

        function _comboDoctorNurse_old($base,$param)/*{{{*/
        {
            $addSQL = "";
            if ($param == 'nurse') $addSQL .= " AND is_nurse = 't'";
            elseif ($param == 'doctor') $addSQL .= " AND is_doctor = 't'";

            $sql = "SELECT TRIM(nama) AS nama, pid
                    FROM list_dokter_perawat
                    WHERE is_dead = 'f' AND is_discharged = 'f' $addSQL
                    ORDER BY UPPER(nama)";

            return $sql;
        }/*}}}*/

        function _comboMesin($base,$param)/*{{{*/
        {
            $sql = "SELECT nama_alat as nama, mapid as pid
                    FROM mst_alat_penunjang
                    WHERE type_alat = 5
                    ORDER by nama_alat ";

            return $sql;
	}/*}}}*/

	function _comboSatusehat($type = '', $regpid = '')
        {
            $pidArg = null;
            if (is_array($regpid)) {
                $pidArg = isset($regpid['pid']) ? $regpid['pid'] : null;
                $regpidArg = isset($regpid['regpid']) ? $regpid['regpid'] : '';
            } else {
                $regpidArg = $regpid;
            }

            $type = $type ?: strtolower($this->get_var('type', '', 'txt'));
            $regpid = $regpidArg !== '' ? $regpidArg : $this->get_var('regpid', '', 'txt');

            switch ($type) {
                case 'lokasi_luka':
                    $sql = "SELECT code AS pid,
                                concat(code, ' - ', display) AS nama,
                                display
                                FROM mst_lokasi_luka_zn
                                ORDER BY code
                            ";
                    break;

                case 'jenis_vaksin':
                    $sql = "SELECT mb.kfa_poa pid,
                                concat(mb.kfa_poa, ' - ', mb.nama_brg) nama,
                                t.tanggal,
                                mb.nama_brg display,
                                mb.route
                                from transaksi t
                                join transaksi_d td ON td.kode_trans = t.kode_trans
                                join mst_barang mb on mb.kode_brg = td.kode_brg
                                where t.noreg = '$regpid'
                                and mb.is_obat_var is true
                                group by mb.kfa_poa, mb.nama_brg, t.kode_trans, mb.route
                                order by t.tanggal
                            ";
                    break;

                case 'medication':
                    $sql = "SELECT mb.kfa_poa pid,
                                        concat(mb.kfa_poa, ' - ', mb.nama_brg) nama,
                                        td.medis_type med_type,
                                        mb.dosis dosis, split_part(td.signa, 'DD', 1) frekuensi,
                                        td.lama_penggunaan periode,
                                        td.waktu_minum || ' - ' || td.waktu_minum_tambahan maksimal,
                                        td.kode_satuan unit
                                from transaksi t
                                join transaksi_d td ON td.kode_trans = t.kode_trans
                                join mst_barang mb on mb.kode_brg = td.kode_brg
                                where t.noreg = '$regpid'
                                group by mb.kfa_poa, mb.nama_brg, t.kode_trans, mb.route, td.medis_type,mb.dosis, td.lama_penggunaan,
                                        td.waktu_minum, td.waktu_minum_tambahan, td.kode_satuan, td.kode_satuan, td.signa
                                order by t.tanggal
                            ";
                    break;

                case 'lokasi_vaksin':
                    $sql = "SELECT code AS pid,
                                concat(code, ' - ', display) AS nama,
                                display
                                FROM mst_lokasi_vaksin_zn
                                ORDER BY code
                            ";
                    break;

                case 'keluhan':
                    $sql = "SELECT code AS pid,
                                concat(code, ' - ', ket_keluhan) AS nama,
                                ket_keluhan display
                                FROM mst_keluhan
                                -- FT-249309-Melakukan_penambahan_master_data_keluhan_utama_snomed_CT[AI] START
                                WHERE COALESCE(is_aktif, TRUE) IS TRUE
                                -- FT-249309-Melakukan_penambahan_master_data_keluhan_utama_snomed_CT[AI] END
                                ORDER BY code
                            ";
                    break;

                case 'hewan':
                    $sql = "SELECT code AS pid,
                                concat(code, ' - ', display_id) AS nama,
                                display_id display
                                FROM mst_hewan_zn
                                ORDER BY code
                            ";
                    break;

                case 'lab_order':
                    $sql = "SELECT lp.lpname AS nama, FALSE AS utama, NULL AS dept, locd.lodid AS kode
                                FROM laboratory_order_chem loc
                                JOIN laboratory_order_chem_detail locd ON loc.locid = locd.locid
                                JOIN laboratory_param lp ON lp.lpid = locd.lpid
                                WHERE locd.lpid_parent IS NULL AND locd.is_billed = 't'
                            AND loc.regpid = $regpid";
                    break;

                case 'prosedur':
                    $sql = "SELECT ir.code pid,
                                concat(ir.code , ' - ', ir.str) nama,
                                ir.str display
                                from patient_icd9 pi
                                join icd9_rel ir on pi.aui = ir.aui
                                where regpid = '$regpid'
                            ";
                    break;

                case 'ucum':
                    $sql = "select kode_satuan pid, satuan nama, display_hl7 display 
				from mst_satuan
				order by kode_satuan asc
                            ";
                    break;

                case 'visit_history':
                    $pid = $pidArg !== null ? (int) $pidArg : (int) $this->get_var('pid', 0, 'int');
                    $regpidFilter = is_numeric($regpid) ? (int) $regpid : (int) $this->get_var('regpid', 0, 'int');
                    $sql = "SELECT r.regpid pid, logs.id_satusehat resource_id,
                                r.no_reg || ' ' || d.name_short || ' - ' || p.name_real nama,
                                COALESCE(meds.is_medication, false) AS is_medication,
                                COALESCE(meds.medication_list, '') AS previous_medication,
                                COALESCE(logs.sent_medication, false) AS sent_medication
                                from regpatient r
                                join department d on d.did = r.current_dept_nr
                                join person p on p.pid = r.doctor_id
                                left join regpatient r_filter on r_filter.regpid = $regpidFilter
                                left join (
                                    SELECT rsub.regpid,
                                           bool_or(true) AS is_medication,
                                           string_agg(DISTINCT concat(mb.kfa_poa, ' - ', mb.nama_brg), ', ') AS medication_list
                                    FROM regpatient rsub
                                    JOIN transaksi t ON t.noreg = rsub.regpid
                                    JOIN transaksi_d td ON td.kode_trans = t.kode_trans
                                    JOIN mst_barang mb ON mb.kode_brg = td.kode_brg
                                    WHERE rsub.pid = $pid
                                    GROUP BY rsub.regpid
                                ) meds ON meds.regpid = r.regpid
                                left join (
                                    SELECT regpid,
                                           id_satusehat,
                                           bool_or(true) AS sent_medication
                                    FROM logsatusehat
                                    WHERE satusehat_resp::text LIKE '%\"resourceType\":\"Medication\"%'
                                    GROUP BY regpid, id_satusehat
                                ) logs ON logs.regpid::int = r.regpid
                                where r.pid = $pid
                                and r.regpid <> $regpidFilter
                                and (r_filter.reg_date is null or r.reg_date < r_filter.reg_date)
                                order by r.regpid desc";
                    break;
                case 'careplan_status':
                    $sql = static::sqlSatusehatTerminology("= 'CarePlan.status'");
                    break;
                case 'careplan_intent':
                    $sql = static::sqlSatusehatTerminology("= 'CarePlan.intent'");
                    break;
                case 'careplan_category':
                    $sql = static::sqlSatusehatTerminology("= 'CarePlan.category'");
                    break;
                case 'careplan_activity_kind':
                    $sql = static::sqlSatusehatTerminology("= 'CarePlan.activity.detail.kind'");
                    break;
                case 'careplan_activity_status':
                    $sql = static::sqlSatusehatTerminology("= 'CarePlan.activity.detail.status'");
                    break;
                case 'careplan_activity_outcome':
                    $sql = static::sqlSatusehatTerminology("= 'CarePlan.activity.outcomeCodableConcept'");
                    break;
                case 'doctor_dept':
                    $sql = "SELECT
                                p.ihs_nakes pid,
                                p.name_real || ' - ' || d.name_short nama,
                                p.name_real display,
                                coalesce(d.ihs_location, '') department,
                                d.name_short department_display
                                from doctor_dept dd
                                join emp e on e.empid = dd.empid
                                join person p on p.pid = e.pid
                                join department d on d.did = dd.did
                                where nullif(p.ihs_nakes, '') is not null";
                    break;
                case 'nurse':
                    $sql = $this->_comboDoctorNurse($this, 'nurse', 'ihs_nakes');
                    break;
                default:
                    $sql = "";
                    break;
            }

            return $sql;
        }
        // E: FT-165513-Development_fitur_satuseshat_Zoonosis_rabies

        function _comboLocation()
        {
            $type = strtolower($this->get_var('type', '', 'txt'));
            $parent = strtolower($this->get_var('parent', '', 'txt'));

            switch ($type) {
                case 'provinsi':
                    $table = "mst_wilayah_provinsi";
                    break;

                case 'kota':
                    $table = "mst_wilayah_kota";
                    break;

                case 'kecamatan':
                    $table = "mst_wilayah_kecamatan";
                    break;

                case 'kelurahan':
                    $table = "mst_wilayah_kelurahan";
                    break;

                default:
                    $table = "";
                    break;
            }

            $filter = $parent ? "WHERE id LIKE '$parent%'" : "";

            return $table ? "SELECT id AS pid, nama
                FROM $table
                $filter
                ORDER BY id
            " : "";
        }

        static function sqlSatusehatTerminology($module = '')
        {
            $sql = "SELECT msh_display nama,
                        msh_code pid,
                        msh_code_system code_system
                    FROM mst_snomed_hl7_global
                    WHERE msh_module $module";

            return $sql;
        }

        function sub_getKeluhanUtama($base)
        {
            $regpid = strtolower($this->get_var('regpid', '', 'txt'));

            $rsconfig = $base->dbQuery("SELECT data,confname FROM configs_rs WHERE cgid=4 AND confname='askep_rekam_medis'");
            if (!$rsconfig->EOF) {
              $alid = $rsconfig->fields['data'];
            } else {
              $rsalid = $base->dbQuery("SELECT alid FROM askep_list where listcode = 'RM000005'");
              if ($rsalid->EOF) {
                $alid = 5;
              } else {
                $alid = $rsconfig->fields['alid'];
              }
            }

            $sql  = "SELECT
                        data_json::jsonb->>'mst_keluhan' as value
                        from askep_data_list adl
                        where adl.regpid = '$regpid'
                        and adl.alid  = '$alid'";

            $rs = $base->db->Execute($sql);

            header("Content-type:application/json");

            die($rs->fields['value']);
        }

        function sub_getCombo (&$base) /*{{{*/
        {
            //if($this->S['userdata']->pid == 1) $base->db->debug = true;

            $param = strtolower($this->get_var('param'));


            switch ($param) {
                case 'barang':
                    $sql = $this->_comboMesin($base,$param);
		    break;
		case 'satusehat':
                    $sql = $this->_comboSatusehat();
                    break;
                case 'location':
                    $sql = $this->_comboLocation();
                    break;
                default: #doctor atau nurse
                    $sql = $this->_comboDoctorNurse($base,$param);
                    break;
            }
           

            $rs = $base->db->Execute($sql);

            $data = array();
            while ( !$rs->EOF )
            {
                $data[] = $rs->fields;

                $rs->MoveNext();
            }

            header("Content-type:application/json");
            die(json_encode($data));
        } /*}}}*/

        function sub_apiUpdateStatusDocument (&$base) /*{{{*/
        {
            // if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

            $pid = $this->get_var('pid');
            $regpid = $this->get_var('regpid');
            $alid = $this->get_var('alid');
            $adlid = $this->get_var('adlid');
            $note = $this->get_var('note');
            $userid = $_SESSION['userdata']->pid;
            $dataJson = array();
            $ok = true;

            $base->kcfg['soft_error'] = true;
            $base->db->BeginTrans();

            $sqlu = "UPDATE askep_data_list SET modify_id = $userid, modify_time = 'NOW()' WHERE regpid = ? AND adlid = ?";
            $base->dbsetMode(ADODB_FETCH_ASSOC);
            $ok = $base->db->Execute($sqlu, array($regpid, $adlid));

            $sqlu = "INSERT INTO askep_data_list_backup SELECT *, '$note' AS delete_note, $userid AS delete_id, 'NOW()' AS delete_time FROM askep_data_list WHERE regpid = ? AND adlid = ?";
            $base->dbsetMode(ADODB_FETCH_ASSOC);
            if ($ok) $ok = $base->db->Execute($sqlu, array($regpid, $adlid));

            $sqlu = "UPDATE askep_data_list SET is_final = 'f' WHERE regpid = ? AND adlid = ?";
            $base->dbsetMode(ADODB_FETCH_ASSOC);
            if ($ok) $ok = $base->db->Execute($sqlu, array($regpid, $adlid));

            if ($base->db->debug)
            {
                $base->db->RollbackTrans();

                $dataJson['title']      = 'Peringatan';
                $dataJson['success']    = false;
                $dataJson['msg']        = 'Status Dokumen Sedang Didebug';
                $dataJson['status']     = 'Debug';
            }
            else
            {
                if (!$ok)
                {
                    $base->db->RollbackTrans();

                    $dataJson['title']      = 'Peringatan';
                    $dataJson['success']    = false;
                    $dataJson['msg']        = 'Status Dokumen Gagal Dirubah Kesalahan Status.';
                    $dataJson['status']     = 'failed';
                }
                else
                {
                    $base->db->CommitTrans();

                    $dataJson['title']      = 'Informasi';
                    $dataJson['success']    = true;
                    $dataJson['msg']        = 'Status Dokumen Berhasil Dirubah';
                    $dataJson['status']     = 'success';
                }
            }

            $base->kcfg['soft_error'] = false;

            header('Content-Type: application/json');
            die(json_encode($dataJson));
    } /*}}}*/

        // FT-230094-Melakukan_penyesuain_terhadap_fitur_untuk_melakukan_perbaikan_data_medis_pasien[AI] START
        function sub_apiCancelFinalDocument (&$base) /*{{{*/
        {
            $adlid = $this->get_var('adlid', '', 'int');
            $userid = $_SESSION['userdata']->pid;
            $dataJson = array();

            $rs_cfg = $base->dbQuery("SELECT confname, data FROM configs_rs WHERE confname IN ('enable_batal_final_document', 'pid_batal_final_document')");
            $enable_batal_final_document = 'f';
            $pid_batal_final_document = '';
            while (!$rs_cfg->EOF)
            {
                if ($rs_cfg->fields['confname'] == 'enable_batal_final_document') $enable_batal_final_document = $rs_cfg->fields['data'];
                if ($rs_cfg->fields['confname'] == 'pid_batal_final_document') $pid_batal_final_document = $rs_cfg->fields['data'];
                $rs_cfg->moveNext();
            }
            $pid_batal_final_document_array = array_map('intval', array_map('trim', explode(',', $pid_batal_final_document)));
            $is_allowed = ($enable_batal_final_document == 't' && in_array($userid, $pid_batal_final_document_array));

            if (!$is_allowed)
            {
                $dataJson['title']   = 'Peringatan';
                $dataJson['success'] = false;
                $dataJson['msg']     = 'Anda tidak memiliki akses untuk membatalkan final dokumen ini.';

                header('Content-Type: application/json');
                die(json_encode($dataJson));
            }

            $sql = "SELECT * FROM askep_data_list WHERE adlid = ".$adlid;
            $rs  = $base->dbQuery($sql);

            if ($rs->EOF)
            {
                $dataJson['title']   = 'Peringatan';
                $dataJson['success'] = false;
                $dataJson['msg']     = 'Dokumen tidak ditemukan.';

                header('Content-Type: application/json');
                die(json_encode($dataJson));
            }

            if ($rs->fields['is_final'] != 't')
            {
                $dataJson['title']   = 'Peringatan';
                $dataJson['success'] = false;
                $dataJson['msg']     = 'Dokumen ini belum berstatus final.';

                header('Content-Type: application/json');
                die(json_encode($dataJson));
            }

            $rs_esign = $base->dbQuery("SELECT * FROM esign_document WHERE source = 'form_builder' AND reff_id = ".$adlid);
            if (!$rs_esign->EOF)
            {
                $dataJson['title']   = 'Peringatan';
                $dataJson['success'] = false;
                $dataJson['msg']     = 'Dokumen ini sudah memiliki E-Sign, batal final tidak bisa dilakukan.';

                header('Content-Type: application/json');
                die(json_encode($dataJson));
            }

            $base->kcfg['soft_error'] = true;
            $base->db->BeginTrans();

            $rec = array('is_final' => 'f');
            $sqlu = $base->db->GetUpdateSQL($rs, $rec);
            $ok = $base->dbQuery($sqlu);

            if ($base->db->debug)
            {
                $base->db->RollbackTrans();

                $dataJson['title']   = 'Peringatan';
                $dataJson['success'] = false;
                $dataJson['msg']     = 'Batal Final Sedang Didebug';
            }
            elseif (!$ok)
            {
                $base->db->RollbackTrans();

                $dataJson['title']   = 'Peringatan';
                $dataJson['success'] = false;
                $dataJson['msg']     = 'Batal Final Dokumen Gagal.';
            }
            else
            {
                $base->db->CommitTrans();

                $dataJson['title']   = 'Informasi';
                $dataJson['success'] = true;
                $dataJson['msg']     = 'Dokumen Berhasil Dibatalkan Final';
            }

            $base->kcfg['soft_error'] = false;

            header('Content-Type: application/json');
            die(json_encode($dataJson));
        } /*}}}*/
        // FT-230094-Melakukan_penyesuain_terhadap_fitur_untuk_melakukan_perbaikan_data_medis_pasien[AI] END

     function sub_dokumen_askep (&$base) /*{{{*/
        {
            $tpl = $base->_get_tpl('modules/patient/patient_medical_document/dokumen_askep.html');

            $tpl->defineDynamicBlock('row');
            $adlid = intval($this->get_var('adlid'));
            $pid = intval($this->get_var('pid'));
            $regnum = $this->get_var('regnum');
            $regpid = intval($this->get_var('regpid'));
            loadClass('dateparse');
            $dp = new dateparse;

            $sql = "SELECT a.adlid, a.alid, a.tanggal, b.listname, e.name_real AS input_by, b.link_print,a.data_askep,
                        b.is_scan, (CASE WHEN b.is_scan = 't' THEN b.link_scan ELSE b.link_askep END) AS link, b.is_form_builder
                        ,a.is_final, b.is_old_templates,c.no_reg,d.name_formal,a.pid,a.regpid
                    FROM askep_data_list a
                    INNER JOIN askep_list b ON b.alid = a.alid
                    INNER JOIN regpatient c ON a.regpid = c.regpid
                    INNER JOIN department d ON d.did = c.current_dept_nr
										LEFT JOIN person e ON a.create_id = e.pid
                    WHERE a.pid = $pid
                    ORDER BY a.tanggal";
        $rs = $base->dbQuery($sql);

        $is_latihan = $base->dbGetOne("SELECT data from configs_rs where confname='app_latihan'");

            if($is_latihan =='t'){
                $disp_training = '';
                $disp_real = 'none';
            }
            else{
                $disp_training = 'none';
                $disp_real = '';
            }

            if ($rs->EOF)
            {
                $tpl->assignDynamic('row', array(
                    'listname'  => '',
                    'tanggal'   => '',
                    'delby'     => '',
                    'createby'  => '',
                    'note'      => '&nbsp;',
                ));

                $tpl->parseConcatDynamic('row');
            }

            while (!$rs->EOF)
            {
                $tpl->assignDynamic('row', array(
                    'tanggal'   => $dp->dbtstamp2stringlong($rs->fields['tanggal']),
                    'status'    => $rs->fields['is_final'] =='t' ? 'Final' : 'Draft',
                    'input_by'  => $rs->fields['input_by'],
                    'note'      => $rs->fields['delete_note'],
                    'listname'  => $rs->fields['listname'],
                    'no_reg'    => $rs->fields['no_reg'],
                    'vdept'     => $rs->fields['name_formal'],
                    'pid'       => $rs->fields['pid'],
                    'regpid'    => $rs->fields['regpid'],
                    'alid'      => $rs->fields['alid'],
            'adlid'      => $rs->fields['adlid'],
            'disp_training' => $disp_training,
                    'disp_real' => $disp_real,
                ));

                $tpl->parseConcatDynamic('row');
                $rs->MoveNext();
            }

            $tpl->Assign(array(
                'URL'               => $base->kcfg['url'],
                'RELPATH'           => $base->kcfg['relpath'] . 'templates/' . $_SESSION['template'],
                'RND'               => rand(999,999999),
                'ADLID'             => $adlid,
                'ALID'              => $rs->fields['alid'],
                'PID'               => $pid,
                'REGPID'            => $regpid,
                'PROFILE_HEADER'    => _getProfilePasientHeader($base, $pid, $regnum, $jwt, $regpid),
                'NAV'               => _getNav($base, $pid, $regnum, $jwt, $regpid),
          ));

          $tpl->echoParsedPage();
        } /*}}}*/


        function UniqueRandomNumbersWithinRange($min, $max, $quantity) {
            $numbers = range($min, $max);
            shuffle($numbers);
            return array_slice($numbers, 0, $quantity);
        }

        function convert_base64_to_jpeg($base, $data_adlid, $regpid, $base64_string, $nm)
        {
            $folder_name = "gambar_".$regpid;
            $source_dir = "askep_image/";
            //$get_rand_number = UniqueRandomNumbersWithinRange(0,25,5);
            $get_rand_number = $this->UniqueRandomNumbersWithinRange(0,50,3);
            $row_rand_number = implode('',$get_rand_number);
            $dir = $base->kcfg['basedir'].$source_dir . $folder_name . '/';

            if(!is_dir($dir)) //Cek apakah direktorinya sudah ada, kalau belum ada buat direktori baru
            {
                mkdir($dir,0777);
            }
            $file_name = $source_dir.$folder_name."/adlid_".$data_adlid."_".$nm."_".$row_rand_number.".png";

            $ifp = fopen( $base->kcfg['basedir'].$file_name, 'wb' );
            $data = explode( ',', $base64_string );
            fwrite( $ifp, base64_decode( $data[ 1 ] ) );
            fclose( $ifp );

            return $file_name;
        }

        function is_base64_encoded($str) {
            $cek_match = "data:image/png;base64";
            if(strpos($str, $cek_match) !== false){
                return true;
            } else{
                return false;
             }
        }

        function sub_get_array_image($base,$data_adlid,$data_regpid,$value,$key, $kk=''){
            if(is_array($value)){
                foreach($value as $k => $v){
                    if(is_array($v)){
                        $ret[$k] = $this->sub_get_array_image($base,$data_adlid,$data_regpid,$v,$k, $key);
                    }else{
                        if($this->is_base64_encoded($v)){
                            $ret[$k] = $this->convert_base64_to_jpeg($base,$data_adlid,$data_regpid,$v,($key.$k));
                        }else{
                            $ret[$k] = $v;
                        }
                        
                    }
                }
            }else{
                if($this->is_base64_encoded($value)){
                    $ret = $this->convert_base64_to_jpeg($base, $data_adlid, $this->get_var('regpid'), $value, $key);
                }else{
                    $ret = $value;
                }
            }
            return $ret;
        }

		function sub_apiGetDataSOAPByRegpid_hide(&$base) /*{{{*/
		{
			$regpid = intval($this->get_var('regpid'));

      if ( !$regpid ) { die(json_encode(array('success'=>false, 'msg'=>'REGPID kosong'))); }

      $condition = " AND regpid = $regpid";

      if ( $is_inp == 't' )
      {
        $q = "SELECT pid as doctor_id, subjective, objective, assesment, planning, intruksi, is_verif -- readback
						, NULL AS verif_date
						, NULL AS verif_time
						, get_name(verif_by) AS verif_by -- readback
						, tgl_kunjungan as diagnosa_date
						, TO_CHAR(tgl_kunjungan, 'DD Month YYYY') as diag_date
						, TO_CHAR(tgl_kunjungan, 'HH24:MI:SS') as diag_time
						, kdid as id, get_name(pid) as doctor
						, 'Dokter' as source
						, null as gambar
						, verif_by as verif_id -- readback
						, rev
						, TO_CHAR(modify_time, 'DD Month YYYY') as diag_date_ori
						, TO_CHAR(modify_time, 'HH24:MI:SS') as diag_time_ori
						, (CASE WHEN modify_id <> 0 THEN get_name(modify_id) ELSE '' END) as modified_by
						, regpid AS regpid_from -- hapus_soap_dokter
					FROM kunjungan_dokter
					WHERE 1 = 1 AND status IS NULL $condition
					ORDER BY diagnosa_date DESC";
      }
      else
      {
        $q = "SELECT doctor_id, subjective, objective, assesment, planning, intruksi, is_verif -- readback
						, TO_CHAR(verif_time, 'DD Month YYYY') as verif_date
						, TO_CHAR(verif_time, 'HH24:MI') as verif_time
						, get_name(verif_by) as verif_by
						, diag_date as diagnosa_date
						, TO_CHAR(diag_date, 'DD Month YYYY') as diag_date
						, TO_CHAR(diag_date, 'HH24:MI:SS') as diag_time
						, odid as id, get_name(doctor_id) as doctor
						, 'Dokter' as source
						, odid as gambar
						, verif_by as verif_id -- readback
						, rev
						, TO_CHAR(modify_time, 'DD Month YYYY') as diag_date_ori
						, TO_CHAR(modify_time, 'HH24:MI:SS') as diag_time_ori
						, (CASE WHEN modify_id <> 0 THEN get_name(modify_id) ELSE '' END) as modified_by
						, regpid AS regpid_from -- hapus_soap_dokter
					FROM ops_diagnosa
					WHERE 1 = 1 $condition
						AND is_perawat is false
					ORDER BY diagnosa_date DESC";
      }

      $r = $base->dbQuery($q);

      $inc = 1;
      $data = array();

      while( !$r->EOF )
      {

        $sub = $obj = $ass = $pla = $int = array();

        ### PARSING SUBJECTIVE
        # GET CONTENT BETWEEN CERTAIN TAGS

        # myTask : soap perawat dept
        if ( $r->fields['source'] != 'Dokter' )
        {
          $r->fields['subjective'] = htmlentities($r->fields['subjective']);
          $r->fields['objective'] = htmlentities($r->fields['objective']);
          $r->fields['assesment'] = htmlentities($r->fields['assesment']);
          $r->fields['planning'] = htmlentities($r->fields['planning']);
          $r->fields['intruksi'] = htmlentities($r->fields['intruksi']);
        }

        $cchpi  = getContents($r->fields['subjective'],'[CCHPI]','[/CCHPI]');
        $pmh    = getContents($r->fields['subjective'],'[PMH]','[/PMH]');
        $psh    = getContents($r->fields['subjective'],'[PSH]','[/PSH]');
        $alergi = getContents($r->fields['subjective'],'[ALERGI]','[/ALERGI]');
        $s_other= getContents($r->fields['subjective'],'[OTHER]','[/OTHER]');
        $exist  = false;
        
        # ADD TO ARRAY IF DATA EXIST
        if ( isset($cchpi[0]) )
        {
          $exist = true;
          $sub['cc_hpi'] = array('data_cc_hpi' => trim($cchpi[0]));
        }

        if ( isset($pmh[0]) )
        {
          $exist = true;
          $sub['pmh'] = array('data_pmh' => trim($pmh[0]));
        }
        
        if ( isset($psh[0]) )
        {
          $exist = true;
          $sub['psh'] = array('data_psh' => trim($psh[0]));
        }

        if ( isset($alergi[0]) )
        {
          $exist = true;
          $sub['alergi'] = array('data_alergi' => trim($alergi[0]));
        }

        # fix_other
        if ( isset($s_other[0]) )
        {
          $exist = true;
          $sub['other'] = array('data_other' => trim($s_other[0]));
        }

        if ( !$exist )
				{
          $sub['data_subjective'] = trim($r->fields['subjective']);
        }

        if($r->fields['source'] == 'Gizi'){
					$sub['sub_text'] = 'ASSESMENT';
        }else{
					$sub['sub_text'] = 'SUBJECTIVE';
        }
        ### END SUBJECTIVE

        ### PARSING OBJECTIVE
        # GET CONTENT BETWEEN CERTAIN TAGS
        $vital  = getContents($r->fields['objective'],'[VITAL]','[/VITAL]');
        $pexam  = getContents($r->fields['objective'],'[PEXAM]','[/PEXAM]');
        $sexam  = getContents($r->fields['objective'],'[SEXAM]','[/SEXAM]');
        $obser  = getContents($r->fields['objective'],'[OBSER]','[/OBSER]');
				$o_other= getContents($r->fields['objective'],'[OTHER]','[/OTHER]');
			  $refraksi = getContents($r->fields['objective'],'[REFRAKSI]','[/REFRAKSI]');
      	$o_lainnya= getContents($r->fields['objective'],'[O_LAINNYA]','[/O_LAINNYA]');
      	$imgs   = $r->fields['gambar'];

        $exist  = false;

				# ADD TO ARRAY IF DATA EXIST

				/* [TID: 56618]> JPR: NEW ASSESMENT */
        if ( isset($o_lainnya[0]) )
        {
          $exist = true;
          $obj['O_LAINNYA'] = array('o_lainnya' => trim($o_lainnya[0]));
        }
				/* [TID: 56618]< JPR: NEW ASSESMENT */
	
        if ( isset($vital[0]) )
        {
          $exist = true;
          $obj['vital'] = array('data_vital' => trim($vital[0]));
        }

        if ( isset($pexam[0]) )
        {
          $exist = true;
          /*if($imgs)
          {
            $data_img = $base->dbGetOne("SELECT image FROM ops_diagnosa WHERE odid = " . $imgs);
            if ( $data_img != 'null' || strlen($data_img) > 4 )
              $obj['pexam'] = array('data_pexam' => trim($pexam[0]),'img'=>"Lihat Gambar","odids"=>$r->fields['gambar']);
            else
              $obj['pexam'] = array('data_pexam' => trim($pexam[0]),'img'=>"","odids"=>0);

          }
          else
          {*/
             $obj['pexam'] = array('data_pexam' => trim($pexam[0]),'img'=>"","odids"=>0);
          #}
        }

        if ( $imgs )
        {
          $data_img = $base->dbGetOne("SELECT image FROM ops_diagnosa WHERE odid = " . $imgs);
          if ( $data_img != 'null' || strlen($data_img) > 4 )
          {
            $obj['data_gambar'] = array('img' => 'Lihat Gambar', 'odids' => $r->fields['gambar']);
          }
        }
        
        if ( isset($sexam[0]) )
        {
          $exist = true;
          $obj['sexam'] = array('data_sexam' => trim($sexam[0]));
        }

        if ( isset($obser[0]) )
        {
          $exist = true;
          $obj['obser'] = array('data_obser' => trim($obser[0]));
        }

        # fix_other
        if ( isset($o_other[0]) )
        {
          $exist = true;
          $obj['other'] = array('data_other' => trim($o_other[0]));
        }

				if ( isset($refraksi[0]) )
        {
          $exist = true;
          $obj['refraksi'] = array('data_refraksi' => trim($refraksi[0]));
        }

        if ( !$exist )
				{
					$obj['data_objective'] = trim($r->fields['objective']);
        }

				if($r->fields['source'] == 'Gizi'){
					$obj['obj_text'] = 'DIAGNOSIS';
				}else{
					$obj['obj_text'] = 'OBJECTIVE';
				}
        ### END OBJECTIVE

        ### PARSING ASSESMENT
        # GET CONTENT BETWEEN CERTAIN TAGS
        $diagnosis  = getContents($r->fields['assesment'],'[DIAGNOSIS]','[/DIAGNOSIS]');
        $problem    = getContents($r->fields['assesment'],'[DIAGNOSIS_FREETEXT]','[/DIAGNOSIS_FREETEXT]');
        $pnote      = getContents($r->fields['assesment'],'[PNOTE]','[/PNOTE]');
        $a_other    = getContents($r->fields['assesment'],'[OTHER]','[/OTHER]');
				$diagnosis_freetext  = getContents($r->fields['assesment'],'[DIAGNOSIS_FREETEXT]','[/DIAGNOSIS_FREETEXT]'); //[TID: 56518]
        $a_lainnya = getContents($r->fields['assesment'],'[A_LAINNYA]','[/A_LAINNYA]');
				$exist  = false;
        
        # ADD TO ARRAY IF DATA EXIST
				/* [TID: 56518]> JPR: NEW DIAGNOSIS FREE TEXT */
        if ( isset($diagnosis_freetext[0]) )
        {
          $exist = true;
          $ass['diagnosis_freetext'] = array('diagnosis_freetext' => trim($diagnosis_freetext[0]));
        }
        /* [TID: 56518]< JPR: NEW DIAGNOSIS FREE TEXT */

        /* [TID: 56618]> JPR: NEW ASSESMENT */
        if ( isset($a_lainnya[0]) )
        {
          $exist = true;
          $ass['A_LAINNYA'] = array('a_lainnya' => trim($a_lainnya[0]));
        }
        /* [TID: 56618]< JPR: NEW ASSESMENT */

				if ( isset($diagnosis[0]) )
        {
          $exist = true;
          $ass['diagnosis'] = array('data_diagnosis' => trim($diagnosis[0]));
        }

        if ( isset($problem[0]) )
        {
          $exist = true;
          $ass['problem'] = array('data_problem' => trim($problem[0]));
        }
        
        if ( isset($pnote[0]) )
        {
          $exist = true;
          $ass['pnote'] = array('data_pnote' => trim($pnote[0]));
        }

        # fix_other
        if ( isset($a_other[0]) )
        {
          $exist = true;
          $ass['other'] = array('data_other' => trim($a_other[0]));
        }

        if ( !$exist ){
          $ass['data_assesment'] = trim($r->fields['assesment']);
        }

        if($r->fields['source'] == 'Gizi'){
					$ass['ass_text'] = 'INTERVENSI';
				}else{
					$ass['ass_text'] = 'ASSESMENT';
				}
        ### END ASSESMENT

        ### PARSING PLANNING
        # GET CONTENT BETWEEN CERTAIN TAGS
        $order      = getContents($r->fields['planning'],'[ORDER]','[/ORDER]');
        $advice     = getContents($r->fields['planning'],'[ADVICE]','[/ADVICE]');
        $konsul     = getContents($r->fields['planning'],'[KONSUL]','[/KONSUL]');
        $orderokvk  = getContents($r->fields['planning'],'[ORDEROKVK]','[/ORDEROKVK]');
        $prescrip   = getContents($r->fields['planning'],'[PRESCRIP]','[/PRESCRIP]');
        $p_other    = getContents($r->fields['planning'],'[OTHER]','[/OTHER]');
        $exist      = false;
        
        # ADD TO ARRAY IF DATA EXIST
        if ( isset($order[0]) )
        {
          $exist = true;
          $pla['order'] = array('data_order' => trim($order[0]));
        }

        if ( isset($advice[0]) )
        {
          $exist = true;
          $pla['advice'] = array('data_advice' => trim($advice[0]));
        }
        
        if ( isset($konsul[0]) )
        {
          $exist = true;
          $pla['konsul'] = array('data_konsul' => trim($konsul[0]));
        }

        if ( isset($orderokvk[0]) )
        {
          $exist = true;
          $pla['orderokvk'] = array('data_orderokvk' => trim($orderokvk[0]));
        }

        if ( isset($prescrip[0]) )
        {
          $exist = true;
          $pla['prescrip'] = array('data_prescrip' => trim($prescrip[0]));
        }

        # fix_other
        if ( isset($p_other[0]) )
        {
          $exist = true;
          $pla['other'] = array('data_other' => trim($p_other[0]));
        }

        if ( !$exist )
				{
					$pla['data_planning'] = trim($r->fields['planning']);
        }

        if($r->fields['source'] == 'Gizi'){
					$pla['pla_text'] = 'EVALUASI';
        }else{
					$pla['pla_text'] = 'INSTRUKSI';
        }
        ### END ASSESMENT

        if($r->fields['source'] == 'Gizi'){
					$int['int_text'] = 'MONITORING';
        }else{
					$int['int_text'] = 'PLANNING (TARGET TERUKUR)';
        }

        $i_target    = getContents($r->fields['intruksi'],'[TARGET]','[/TARGET]');
        $exist      = false;
        //myprint_r($r->fields['intruksi']);
        # ADD TO ARRAY IF DATA EXIST
        if ( isset($i_target[0]) )
        {
          $exist = true;
          $int['target'] = array('data_target' => trim($i_target[0]));
        }

        if ( !$exist ){
          $int['data_intruksi'] = trim($r->fields['intruksi']);
        }

        $exist = false;
				$block_verif = '';
        /* s: limitasi revisi SOAP, max 2 x 24 jam sesuai peraturan PMK. 24 2022 */
				$authUserRev = false;
        /* e: limitasi revisi SOAP, max 2 x 24 jam sesuai peraturan PMK. 24 2022 */

				if ( $r->fields['is_verif'] == 't' )
				{
					$ctn_verif = array('ctn_verif_true' => true);
				}

				if($r->fields['revision_by'] != NULL) {
					$revision = array(
						'rev_date'=> $r->fields['rev_date'],
						'rev_time'=> $r->fields['rev_time'],
						'rev_by' => $r->fields['revision_by']
					);
				} else {
					$revision = FALSE;
				}

				## ADD TO DATA
				$data['DataSOAP'][] = array_merge(
					array(
						'id'          => $r->fields['id'],
						'regpid_from' => $r->fields['regpid_from'], // hapus_soap_dokter
						'inc'         => $inc++,
						'source'      => $r->fields['source'],
						'diag_date'   => $r->fields['diag_date'],
						'diag_time'   => $r->fields['diag_time'],
						'doctor'      => $r->fields['doctor'],
						'doctor_id'		=> $r->fields['doctor_id'],
						'is_verif'    => $r->fields['is_verif'],
						'verif_date'  => $r->fields['verif_date'],
						'verif_time'  => $r->fields['verif_time'],
						'verif_by'    => $r->fields['verif_by'],
						'is_inp'      => $is_inp,
						'disp_hapus'  => $is_admin && strtolower($r->fields['source']) == 'perawat' ? true : false,
						'disp_hapus_dok' => $user == 1 && strtolower($r->fields['source']) == 'dokter' ? true : false,
						'Data_Rev'    => $revision,
						'is_granted'  => $is_granted,
						'authUserRev' => $authUserRev,
						'isExp'       => $isExp,
						'maxx'			  => $maxx,
						'showLogRev'  => $r->fields['rev'] > 0 ? TRUE : FALSE,
						'rev'         => $r->fields['rev'],
						'diag_date_ori'         => $r->fields['diag_date_ori'],
						'diag_time_ori'         => $r->fields['diag_time_ori'],
						'modified_by'         => $r->fields['modified_by'],
						'nomor_class' => '12'
					),

					array('DataSubjective'     => $sub),
					array('DataObjective'      => $obj),
					array('DataAssesment'      => $ass),
					array('DataPlanning'       => $pla),
					array('DataIntruksi'       => $int)
				);

        $r->moveNext();
      }

			header('Content-Type: application/json');
			die(json_encode(array('success'=>true, 'data'=>json_encode($data))));
		} /*}}}*/

    function sub_apiConvertAskepToPDF ($base) /*{{{*/
    {
      $regpid = $this->get_var('regpid', '', 'int');
      $pid = $this->get_var('pid', '', 'int');
      $adlid = $this->get_var('adlid', '', 'int');
      $ok = true;

      $esign_is_use_basedir = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'esign_is_use_basedir'");
      $dir = $base->kcfg['basedir'];
      $filename = "esign/unsigned/".$pid.'-'.$regpid.'-'.$adlid.".pdf";

      if (!file_exists($dir.$filename)) {
        $ok = $this->_convertAskepToPDF($base, $pid, $regpid, $adlid, (($esign_is_use_basedir == 't') ? $dir : 'source/').$filename);
        $ok = $ok['response']['status'];
      }

      echo json_encode(array(
        'success' => (bool) $ok,
        'message' => $ok ? 'Ok' : 'Error',
      ));
      die();
    } /*}}}*/

    function _convertAskepToPDF ($base, $pid, $regpid, $adlid, $pdf_location) /*{{{*/
    {

      $alid = $base->dbGetOne("SELECT alid FROM askep_data_list WHERE adlid = $adlid");

      if($alid == 652) {
		$complete_url = $base->kcfg['url'].'index.php?mod=patient_notes_noauth&cmd=printAskepForm&pid='.$pid.'&regpid='.$regpid.'&adlid='.$adlid.'&ext=t&from=convert_pdf&landscape=yes';
	} else {
		$complete_url = $base->kcfg['url'].'index.php?mod=patient_notes_noauth&cmd=printAskepForm&pid='.$pid.'&regpid='.$regpid.'&adlid='.$adlid.'&ext=t&from=convert_pdf';
	}
      // $complete_url = $base->kcfg['url'].'templates/v5/modules/patient/patient_medical_document/?cmd=printAskepForm&pid='.$pid.'&regpid='.$regpid.'&adlid='.$adlid.'&from=convert_pdf';
      /*
      $data_pdf = array(
        'files'     => array(
          'x0' => array(
            "type"  => 'html',
            "url"   => $complete_url,
          ),
        ),
        'filename'  => $pdf_location,
      );
      */
      $data_pdf = array(
        'filename'  => $pdf_location,
        'url'  => $complete_url,
      );

      loadClass('pdf_utility');
      $pdf_utility = new pdf_utility;
      $res = $pdf_utility->ConvertToPDF($base, $data_pdf);

      return $res;
    } /*}}}*/

    function sub_apiRequestEsignAskep ($base) /*{{{*/
    {
      $regpid = $this->get_var('regpid', '', 'int');
      $pid = $this->get_var('pid', '', 'int');
      $adlid = $this->get_var('adlid', '', 'int');
      $ok = true;

      $act = $this->_editSignerAskep($base);
      $ok = $act['success'];
      if (!$ok) {
        die('Failed on Updating E-Sign Signer Data!');
      }

    //  if ($this->S['userdata']->pid == 1) $base->db->debug = true;
      $base->db->beginTrans();

      $dir = "esign/unsigned/";
      $filename = $pid.'-'.$regpid.'-'.$adlid.".pdf";

      if (!file_exists($base->kcfg['basedir'].$dir.$filename)) {
        die('File PDF Not Exists!');
      }

      $rs = $base->dbQuery("SELECT a.data_signer, b.listname FROM askep_data_list a INNER JOIN askep_list b ON a.alid = b.alid WHERE a.adlid = {$adlid}");
      $data_signer = $rs->fields['data_signer'];
      $listname = $rs->fields['listname'];
      $data_signer = json_decode($data_signer, true);

      $edid = $base->dbGetOne("SELECT nextval('esign_document_edid_seq')");
      $record = array(
        'edid' => $edid,
        'reff_id' => $adlid,
        'regpid' => $regpid,
        'title' => $listname,
        'filename' => $filename,
        'pdf_location_original' => $dir.$filename,
        'source' => 'form_builder',
        'status' => 1,
        'create_id' => $this->S['userdata']->pid,
        'create_time' => 'now()',
      );

      $rs = $base->dbQuery("SELECT * FROM esign_document WHERE source = 'form_builder' AND reff_id = {$adlid}");

      if (!$rs->EOF) {
        die('Dokumen Sudah Pernah Dilakukan Request E-Sign dan Tidak Bisa Dilakukan Request E-Sign Ulang!');
      }

      $sql = $base->db->GetInsertSQL($rs, $record);
      if ($ok) $ok = $base->dbQuery($sql);

      $user_data = array();
      loadClass('pdf_utility');
      $pdf_utility = new pdf_utility;
      foreach ($data_signer as $signature => $signer) {
        if (!$ok) break;

        $ok = $pdf_utility->findCoordinate($base, $base->kcfg['url'].$dir.$filename, $adlid.':'.$signature, $this->S['userdata']->esign_configs->driver);
        $xy['x'] = intval($ok['response']['coordinate'][0]['x']);
        $xy['y'] = intval($ok['response']['coordinate'][0]['y']);
        $xy['page'] = intval($ok['response']['coordinate'][0]['page']);
        if (!$xy['x'] && !$xy['y'] && !$xy['page']) {
          die($signature.' : PDF Coordinate Not Found!');
        }

        $coordinate = array(
          'isVisualSign' => 'YES',
          'coordinateX' => (string) $xy['x'],
          'coordinateY' => (string) $xy['y'],
          'lowerLeftX' => (string) ($xy['x'] - 24),
          'lowerLeftY' => (string) ($xy['y'] + 40),
          'upperRightX' => (string) ($xy['x'] + 104),
          'upperRightY' => (string) ($xy['y'] - 24),
          'page' => (string) $xy['page'],
          'certificateLevel' => 'NOT_CERTIFIED',
          'varLocation' => 'Bandung',
          'varReason' => $this->S['userdata']->esign_configs->esign_reason,
        );

        if ($ok) {
          $user_data[] = array(
            'data' => $coordinate,
            'user_id' => $signer['signer_name'],
	    'autosign' => 0,
	  );
        } else {
          $ok = false;
        }
      }

      if ($ok) {
        loadClass('esign');
        $es = new esign($this->S['userdata']->esign_configs->driver, $this->S['userdata']->esign_configs);
        $upload_result = $es->upload_and_set($filename, $base->kcfg['basedir'].$dir.$filename, $user_data);
	
	if ($upload_result['status'] != 'ok') {
          die('Gagal Mengirim Dokumen ke Provider!');
        }
      }

      $rs = $base->dbQuery("SELECT * FROM esign_document_signer WHERE 1=2");
      $i = 0;
      foreach ($data_signer as $signature => $signer) {
        if (!$ok) break;

        $record = array(
          'edid' => $edid,
          'pid' => $signer['signer_id'],
          'esign_name' => $signer['signer_name'],
          'signature_text' => $signature,
          'signature_data' => json_encode(compact(array('signature', 'signer'))),
          'coordinate' => json_encode($user_data[$i]),
          'order_id' => $upload_result['user_file_map'][$i]['file_id'],
          'signer_status' => 0,
          'sign_url' => $upload_result['user_file_map'][$i]['sign_url'],
        );

        $sql = $base->db->GetInsertSQL($rs, $record);
        if ($ok) $ok = $base->dbQuery($sql);

        $i++;
      }

      if ($ok) $ok = $base->db->Execute("UPDATE esign_document SET data = ? WHERE edid = ?", array(json_encode($upload_result), $edid));

      if ($base->db->debug) {
        $base->db->rollbackTrans();
        die('D.E.B.U.G');
      } else if (!$ok) {
        $base->db->rollbackTrans();
      } else {
        $base->db->commitTrans();
      }

      echo json_encode(array(
        'success' => (bool) $ok,
        'message' => $ok ? 'Ok' : 'Error',
      ));
      die();
    } /*}}}*/

    function sub_apiEditSignerAskep ($base) /*{{{*/
    {
      // if ($this->S['userdata']->pid == 1) $base->db->debug = true;
      $act = $this->_editSignerAskep($base);
      $ok = $act['success'];

      if ($base->db->debug) {
        $base->db->rollbackTrans();
        die('D.E.B.U.G');
      } else if (!$ok) {
        $base->db->rollbackTrans();
      } else {
        $base->db->commitTrans();
      }

      echo json_encode(array(
        'success' => (bool) $ok,
        'message' => $ok ? 'Ok' : 'Error',
      ));

      die();
    } /*}}}*/

    function _editSignerAskep ($base, $data_signer = null) /*{{{*/
    {
      // if ($this->S['userdata']->pid == 1) $base->db->debug = true;
      if (!$data_signer) {
        $signature_name_arr = $this->get_var('signature_name_arr', array());
        $signer_id_arr = $this->get_var('signer_id_arr', array());
        $signer_name_arr = $this->get_var('signer_name_arr', array());
        $data_signer = array();
        for ($i = 0; $i < count($signature_name_arr); $i++) {
          $data_signer[$signature_name_arr[$i]] = array(
            'signer_id' => $signer_id_arr[$i],
            'signer_name' => $signer_name_arr[$i],
          );
        }
      }
      $data_signer = json_encode($data_signer);

      $base->db->beginTrans();

      $ok = $base->db->Execute("UPDATE askep_data_list SET data_signer = ? WHERE adlid = ?", array($data_signer, $this->get_var('adlid', '', 'int')));

      if ($base->db->debug) {
        $base->db->rollbackTrans();
        echo 'D.E.B.U.G _editSignerAskep';
      } else if (!$ok) {
        $base->db->rollbackTrans();
      } else {
        $base->db->commitTrans();
      }

      return array(
        'success' => (bool) $ok,
        'message' => $ok ? 'Ok' : 'Error',
      );
    } /*}}}*/

    function sub_apiGetDataSoapByRegpid(&$base) /*{{{*/
		{
			$regpid = intval($this->get_var('regpid'));

      if ( !$regpid ) { die(json_encode(array('success'=>false, 'msg'=>'REGPID kosong'))); }

			$data = $this->_getDoctorSoapByRegpid($base);

			header('Content-Type: application/json');
			die(json_encode(array('success'=>true, 'data'=>json_encode($data))));
		} /*}}}*/

		function _getDoctorSoapByRegpid(&$base) /*{{{*/
		{
			$regpid = intval($this->get_var('regpid'));
			$ascending = $this->get_var('ascending', 'f') == 't';
			$orderbySQL = ($ascending) ? 'ASC' : 'DESC';
			$limit = $this->get_var('limit', 0, 'int');
			if (intval($limit) > 0) $limitSQL = "LIMIT $limit";

      if ( !$regpid ) { die(json_encode(array('success'=>false, 'msg'=>'REGPID kosong'))); }

      $condition = " AND regpid = $regpid";

			$is_inp = $base->dbGetOne("SELECT is_inpatient FROM regpatient WHERE 1=1 $condition");

      if ( $is_inp == 't' )
      {
        $q = "SELECT pid as doctor_id, subjective, objective, assesment, planning, intruksi, is_verif -- readback
						, TO_CHAR(verif_time, 'DD Month YYYY') as verif_date
						, TO_CHAR(verif_time, 'HH24:MI') as verif_time
						, get_name(verif_by) AS verif_by -- readback
						, tgl_kunjungan as diagnosa_date
						, TO_CHAR(tgl_kunjungan, 'DD Month YYYY') as diag_date
						, TO_CHAR(tgl_kunjungan, 'HH24:MI:SS') as diag_time
						, kdid as id, get_name(pid) as doctor
						, 'Dokter' as source
						, null as gambar
						, verif_by as verif_id -- readback
						, rev
						, TO_CHAR(modify_time, 'DD Month YYYY') as diag_date_ori
						, TO_CHAR(modify_time, 'HH24:MI:SS') as diag_time_ori
						, (CASE WHEN modify_id <> 0 THEN get_name(modify_id) ELSE '' END) as modified_by
						, regpid AS regpid_from -- hapus_soap_dokter
					FROM kunjungan_dokter
					WHERE 1 = 1 AND status IS NULL $condition
					ORDER BY diagnosa_date $orderbySQL $limitSQL";
      }
      else
      {
        $q = "SELECT doctor_id, subjective, objective, assesment, planning, intruksi, is_verif -- readback
						, TO_CHAR(verif_time, 'DD Month YYYY') as verif_date
						, TO_CHAR(verif_time, 'HH24:MI') as verif_time
						, get_name(verif_by) as verif_by
						, diag_date as diagnosa_date
						, TO_CHAR(diag_date, 'DD Month YYYY') as diag_date
						, TO_CHAR(diag_date, 'HH24:MI:SS') as diag_time
						, odid as id, get_name(doctor_id) as doctor
						, 'Dokter' as source
						, odid as gambar
						, verif_by as verif_id -- readback
						, rev
						, TO_CHAR(modify_time, 'DD Month YYYY') as diag_date_ori
						, TO_CHAR(modify_time, 'HH24:MI:SS') as diag_time_ori
						, (CASE WHEN modify_id <> 0 THEN get_name(modify_id) ELSE '' END) as modified_by
						, regpid AS regpid_from -- hapus_soap_dokter
					FROM ops_diagnosa
					WHERE 1 = 1 $condition
						AND is_perawat is false
					ORDER BY diagnosa_date $orderbySQL $limitSQL";
      }

      $r = $base->dbQuery($q);

      $inc = 1;
      $data = array();

      while( !$r->EOF )
      {

        $sub = $obj = $ass = $pla = $int = array();

        ### PARSING SUBJECTIVE
        # GET CONTENT BETWEEN CERTAIN TAGS

        $cchpi  = getContents($r->fields['subjective'],'[CCHPI]','[/CCHPI]');
        $pmh    = getContents($r->fields['subjective'],'[PMH]','[/PMH]');
        $psh    = getContents($r->fields['subjective'],'[PSH]','[/PSH]');
        $alergi = getContents($r->fields['subjective'],'[ALERGI]','[/ALERGI]');
        $s_other= getContents($r->fields['subjective'],'[OTHER]','[/OTHER]');
        $exist  = false;

        # ADD TO ARRAY IF DATA EXIST
        if ( isset($cchpi[0]) )
        {
          $exist = true;
          $sub['cc_hpi'] = array('data_cc_hpi' => trim($cchpi[0]));
        }

        if ( isset($pmh[0]) )
        {
          $exist = true;
          $sub['pmh'] = array('data_pmh' => trim($pmh[0]));
        }

        if ( isset($psh[0]) )
        {
          $exist = true;
          $sub['psh'] = array('data_psh' => trim($psh[0]));
        }

        if ( isset($alergi[0]) )
        {
          $exist = true;
          $sub['alergi'] = array('data_alergi' => trim($alergi[0]));
        }

        # fix_other
        if ( isset($s_other[0]) )
        {
          $exist = true;
          $sub['other'] = array('data_other' => trim($s_other[0]));
        }

        if ( !$exist )
				{
          $sub['data_subjective'] = trim($r->fields['subjective']);
        }

        if($r->fields['source'] == 'Gizi'){
					$sub['sub_text'] = 'ASSESMENT';
        }else{
					$sub['sub_text'] = 'SUBJECTIVE';
        }
        ### END SUBJECTIVE

        ### PARSING OBJECTIVE
        # GET CONTENT BETWEEN CERTAIN TAGS
        $vital  = getContents($r->fields['objective'],'[VITAL]','[/VITAL]');
        $pexam  = getContents($r->fields['objective'],'[PEXAM]','[/PEXAM]');
        $sexam  = getContents($r->fields['objective'],'[SEXAM]','[/SEXAM]');
        $obser  = getContents($r->fields['objective'],'[OBSER]','[/OBSER]');
				$o_other= getContents($r->fields['objective'],'[OTHER]','[/OTHER]');
			  $refraksi = getContents($r->fields['objective'],'[REFRAKSI]','[/REFRAKSI]');
      	$o_lainnya= getContents($r->fields['objective'],'[O_LAINNYA]','[/O_LAINNYA]');
      	$imgs   = $r->fields['gambar'];

        $exist  = false;

				# ADD TO ARRAY IF DATA EXIST

				/* [TID: 56618]> JPR: NEW ASSESMENT */
        if ( isset($o_lainnya[0]) )
        {
          $exist = true;
          $obj['O_LAINNYA'] = array('o_lainnya' => trim($o_lainnya[0]));
        }
				/* [TID: 56618]< JPR: NEW ASSESMENT */

        if ( isset($vital[0]) )
        {
          $exist = true;
          $obj['vital'] = array('data_vital' => trim($vital[0]));
        }

        if ( isset($pexam[0]) )
        {
          $exist = true;
          /*if($imgs)
          {
            $data_img = $base->dbGetOne("SELECT image FROM ops_diagnosa WHERE odid = " . $imgs);
            if ( $data_img != 'null' || strlen($data_img) > 4 )
              $obj['pexam'] = array('data_pexam' => trim($pexam[0]),'img'=>"Lihat Gambar","odids"=>$r->fields['gambar']);
            else
              $obj['pexam'] = array('data_pexam' => trim($pexam[0]),'img'=>"","odids"=>0);

          }
          else
          {*/
             $obj['pexam'] = array('data_pexam' => trim($pexam[0]),'img'=>"","odids"=>0);
          #}
        }

        if ( $imgs )
        {
          $data_img = $base->dbGetOne("SELECT image FROM ops_diagnosa WHERE odid = " . $imgs);
          if ( $data_img != 'null' || strlen($data_img) > 4 )
          {
            $obj['data_gambar'] = array('img' => 'Lihat Gambar', 'odids' => $r->fields['gambar']);
          }
        }

        if ( isset($sexam[0]) )
        {
          $exist = true;
          $obj['sexam'] = array('data_sexam' => trim($sexam[0]));
        }

        if ( isset($obser[0]) )
        {
          $exist = true;
          $obj['obser'] = array('data_obser' => trim($obser[0]));
        }

        # fix_other
        if ( isset($o_other[0]) )
        {
          $exist = true;
          $obj['other'] = array('data_other' => trim($o_other[0]));
        }

				if ( isset($refraksi[0]) )
        {
          $exist = true;
          $obj['refraksi'] = array('data_refraksi' => trim($refraksi[0]));
        }

        if ( !$exist )
				{
					$obj['data_objective'] = trim($r->fields['objective']);
        }

				if($r->fields['source'] == 'Gizi'){
					$obj['obj_text'] = 'DIAGNOSIS';
				}else{
					$obj['obj_text'] = 'OBJECTIVE';
				}
        ### END OBJECTIVE

        ### PARSING ASSESMENT
        # GET CONTENT BETWEEN CERTAIN TAGS
        $diagnosis  = getContents($r->fields['assesment'],'[DIAGNOSIS]','[/DIAGNOSIS]');
        $problem    = getContents($r->fields['assesment'],'[DIAGNOSIS_FREETEXT]','[/DIAGNOSIS_FREETEXT]');
        $pnote      = getContents($r->fields['assesment'],'[PNOTE]','[/PNOTE]');
        $a_other    = getContents($r->fields['assesment'],'[OTHER]','[/OTHER]');
				$diagnosis_freetext  = getContents($r->fields['assesment'],'[DIAGNOSIS_FREETEXT]','[/DIAGNOSIS_FREETEXT]'); //[TID: 56518]
        $a_lainnya = getContents($r->fields['assesment'],'[A_LAINNYA]','[/A_LAINNYA]');
				$exist  = false;

        # ADD TO ARRAY IF DATA EXIST
				/* [TID: 56518]> JPR: NEW DIAGNOSIS FREE TEXT */
        if ( isset($diagnosis_freetext[0]) )
        {
          $exist = true;
          $ass['diagnosis_freetext'] = array('diagnosis_freetext' => trim($diagnosis_freetext[0]));
        }
        /* [TID: 56518]< JPR: NEW DIAGNOSIS FREE TEXT */

        /* [TID: 56618]> JPR: NEW ASSESMENT */
        if ( isset($a_lainnya[0]) )
        {
          $exist = true;
          $ass['A_LAINNYA'] = array('a_lainnya' => trim($a_lainnya[0]));
        }
        /* [TID: 56618]< JPR: NEW ASSESMENT */

				if ( isset($diagnosis[0]) )
        {
          $exist = true;
          $ass['diagnosis'] = array('data_diagnosis' => trim($diagnosis[0]));
        }

        if ( isset($problem[0]) )
        {
          $exist = true;
          $ass['problem'] = array('data_problem' => trim($problem[0]));
        }

        if ( isset($pnote[0]) )
        {
          $exist = true;
          $ass['pnote'] = array('data_pnote' => trim($pnote[0]));
        }

        # fix_other
        if ( isset($a_other[0]) )
        {
          $exist = true;
          $ass['other'] = array('data_other' => trim($a_other[0]));
        }

        if ( !$exist ){
          $ass['data_assesment'] = trim($r->fields['assesment']);
        }

        if($r->fields['source'] == 'Gizi'){
					$ass['ass_text'] = 'INTERVENSI';
				}else{
					$ass['ass_text'] = 'ASSESMENT';
				}
        ### END ASSESMENT

        ### PARSING PLANNING
        # GET CONTENT BETWEEN CERTAIN TAGS
        $order      = getContents($r->fields['planning'],'[ORDER]','[/ORDER]');
        $advice     = getContents($r->fields['planning'],'[ADVICE]','[/ADVICE]');
        $konsul     = getContents($r->fields['planning'],'[KONSUL]','[/KONSUL]');
        $orderokvk  = getContents($r->fields['planning'],'[ORDEROKVK]','[/ORDEROKVK]');
        $prescrip   = getContents($r->fields['planning'],'[PRESCRIP]','[/PRESCRIP]');
        $p_other    = getContents($r->fields['planning'],'[OTHER]','[/OTHER]');
        $exist      = false;

        # ADD TO ARRAY IF DATA EXIST
        if ( isset($order[0]) )
        {
          $exist = true;
          $pla['order'] = array('data_order' => trim($order[0]));

					if ($this->S['userdata']->pid == 1) {
						$order_arr = explode("# ", $order[0]);  // split on '# ' and discard the empty first element
						array_shift($order_arr);  // remove the empty first element

						$order_res = array();
						foreach ($order_arr as $order_d) {
								list($key, $val) = explode("\n", $order_d, 2);  // split on the first newline character
								$key = trim(str_replace("# ", "", $key));  // remove the '# ' prefix and trim
								$key = strtolower(trim(str_replace(":", "", $key)));  // remove the colon
								$order_res[$key] = $val;
						}

						$pla['order']['detail_order'] = $order_res;
					}
        }

        if ( isset($advice[0]) )
        {
          $exist = true;
          $pla['advice'] = array('data_advice' => trim($advice[0]));
        }

        if ( isset($konsul[0]) )
        {
          $exist = true;
          $pla['konsul'] = array('data_konsul' => trim($konsul[0]));
        }

        if ( isset($orderokvk[0]) )
        {
          $exist = true;
          $pla['orderokvk'] = array('data_orderokvk' => trim($orderokvk[0]));
        }

        if ( isset($prescrip[0]) )
        {
          $exist = true;
          $pla['prescrip'] = array('data_prescrip' => trim($prescrip[0]));
        }

        # fix_other
        if ( isset($p_other[0]) )
        {
          $exist = true;
          $pla['other'] = array('data_other' => trim($p_other[0]));
        }

        if ( !$exist )
				{
					$pla['data_planning'] = trim($r->fields['planning']);
        }

        if($r->fields['source'] == 'Gizi'){
					$pla['pla_text'] = 'EVALUASI';
        }else{
					$pla['pla_text'] = 'INSTRUKSI';
        }
        ### END ASSESMENT

        if($r->fields['source'] == 'Gizi'){
					$int['int_text'] = 'MONITORING';
        }else{
					$int['int_text'] = 'PLANNING (TARGET TERUKUR)';
        }

        $i_target    = getContents($r->fields['intruksi'],'[TARGET]','[/TARGET]');
        $exist      = false;
        //myprint_r($r->fields['intruksi']);
        # ADD TO ARRAY IF DATA EXIST
        if ( isset($i_target[0]) )
        {
          $exist = true;
          $int['target'] = array('data_target' => trim($i_target[0]));
        }

        if ( !$exist ){
          $int['data_intruksi'] = trim($r->fields['intruksi']);
        }

        $exist = false;
				$block_verif = '';
        /* s: limitasi revisi SOAP, max 2 x 24 jam sesuai peraturan PMK. 24 2022 */
				$authUserRev = false;
        /* e: limitasi revisi SOAP, max 2 x 24 jam sesuai peraturan PMK. 24 2022 */

				$ctn_verif = array();
				if ( $r->fields['is_verif'] == 't') {
					$ctn_verif = array('ctn_verif_true' => true);
				} else {
					if ($r->fields['verif_id'] != '')
						$ctn_verif = array('ctn_verif_false' => true);
					else
						$ctn_verif = array('ctn_verif_false' => false);
				}

				if($r->fields['revision_by'] != NULL) {
					$revision = array(
						'rev_date'=> $r->fields['rev_date'],
						'rev_time'=> $r->fields['rev_time'],
						'rev_by' => $r->fields['revision_by']
					);
				} else {
					$revision = FALSE;
				}

				## ADD TO DATA
				$data['DataSOAP'][] = array_merge(
					array(
						'id'          => $r->fields['id'],
						'regpid_from' => $r->fields['regpid_from'], // hapus_soap_dokter
						'inc'         => $inc++,
						'source'      => $r->fields['source'],
						'diag_date'   => $r->fields['diag_date'],
						'diag_time'   => $r->fields['diag_time'],
						'doctor'      => $r->fields['doctor'],
						'doctor_id'		=> $r->fields['doctor_id'],
						'is_verif'    => $r->fields['is_verif'],
						'verif_date'  => $r->fields['verif_date'],
						'verif_time'  => $r->fields['verif_time'],
						'verif_by'    => $r->fields['verif_by'],
						'is_inp'      => $is_inp,
						'disp_hapus'  => $is_admin && strtolower($r->fields['source']) == 'perawat' ? true : false,
						'disp_hapus_dok' => $user == 1 && strtolower($r->fields['source']) == 'dokter' ? true : false,
						'Data_Rev'    => $revision,
						'is_granted'  => $is_granted,
						'authUserRev' => $authUserRev,
						'isExp'       => $isExp,
						'maxx'			  => $maxx,
						'showLogRev'  => $r->fields['rev'] > 0 ? TRUE : FALSE,
						'rev'         => $r->fields['rev'],
						'diag_date_ori'         => $r->fields['diag_date_ori'],
						'diag_time_ori'         => $r->fields['diag_time_ori'],
						'modified_by'         => $r->fields['modified_by'],
						'nomor_class' => '12'
					),

					array('BlockVerifPerawat'  => $ctn_verif),
					array('DataSubjective'     => $sub),
					array('DataObjective'      => $obj),
					array('DataAssesment'      => $ass),
					array('DataPlanning'       => $pla),
					array('DataIntruksi'       => $int)
				);

        $r->moveNext();
      }

			return $data;
		} /*}}}*/

		function sub_document_select_soap(&$base) /*{{{*/
		{
			$tpl = $base->_get_tpl('modules/patient/patient_medical_document/patient_document_select_soap.html');

			$regpid = $this->get_var('regpid');

			$data = $this->_getDoctorSoapByRegpid($base);

			foreach ($data['DataSOAP'] as $i => $d) {
				$data['DataSOAP'][$i]['json'] = json_encode($d);
			}

			$tpl->assign(array(
				'TPL_DATA' => json_encode($data),
				'SHOW_DATA' => $this->get_var('show_data'),
				'VIDX' => $this->get_var('idx'),
			));

			$tpl->echoParsedPage();
		} /*}}}*/

    function sub_apiSendResumeMedis(&$base)
    {
        // if($this->S['userdata']->pid==1) $base->db->debug=true;

        $adlid = intval($this->get_var('adlid'));

        if (empty($adlid)) {
            die(json_encode([
                'success'=>false,
                'message'=>'adlid kosong'
            ]));
        }

        // Ambil data dokumen
        $sql = "
            SELECT 
                a.regpid,
                b.no_reg,
                c.pdf_location_final,
                c.title
            FROM askep_data_list a
            JOIN regpatient b ON a.regpid = b.regpid
            JOIN esign_document c ON c.reff_id = a.adlid AND c.source = 'form_builder'
            WHERE a.adlid = {$adlid}
            LIMIT 1
        ";

        $rs = $base->dbQuery($sql);

        if ($rs->EOF) {
            die(json_encode([
                'success'=>false,
                'message'=>'Dokumen tidak ditemukan'
            ]));
        }

        $no_reg = $rs->fields['no_reg'];
        $pdf_location_final = $rs->fields['pdf_location_final'];
        $title = $rs->fields['title'];

        if (empty($pdf_location_final)) {
            die(json_encode([
                'success'=>false,
                'message'=>'File signed belum tersedia'
            ]));
        }

        // Hanya dokumen resume medis yang dikirim
        if (stripos($title,'resume medis') === false) {
            die(json_encode([
                'success'=>false,
                'message'=>'Dokumen bukan resume medis'
            ]));
        }

        $basedir = $base->kcfg['basedir'];

        $source_file = $basedir . $pdf_location_final;

        if (!file_exists($source_file)) {
            die(json_encode([
                'success'=>false,
                'message'=>'File tidak ditemukan'
            ]));
        }

        // lokasi tujuan
        $target_file = "hasil_penunjang/resume/".$no_reg."_".$adlid.".pdf";

        $target_dir = dirname($basedir.$target_file);

        if (!is_dir($target_dir)) {
            mkdir($target_dir,0777,true);
        }

        $target_full = $basedir.$target_file;

	clearstatcache();

	//Block jika sudah ada filenya
	 if (file_exists($target_full)) {
               echo json_encode([
                       'success' => false,
                       'message' => 'Dokumen tersebut sudah ada di portal.'
               ]);
               die();
       }

        if (!copy($source_file,$target_full)) {
            die(json_encode([
                'success'=>false,
                'message'=>'Gagal kirim file'
            ]));
        }

        echo json_encode([
            'success'=>true,
            'message'=>'Resume berhasil dikirim'
        ]);

        die();
    }

    function sub_apiInsertIcdPatient($base){
    	$id = $this->get_var('id', null, 'txt');
	$regpid = $this->get_var('regpid', null, 'txt');

	if($id == null || $regpid == null){
		die(json_encode(array('success'=>false,'message'=>'Missing required paramter')));
	}

	$icd = $base->dbQuery("SELECT icdid FROM icd10 WHERE icdid = '$id'");
	if($icd->EOF){
		die(json_encode(array('success'=>false,'message'=>'Kode ICD tidak ditemukan')));
	}
	$icdid = $icd->fields['icdid'];

	$regis = $base->dbQuery("SELECT pid FROM regpatient WHERE regpid = $regpid");
	if($regis->EOF){
		die(json_encode(array('success'=>false,'message'=>'Registrasi tidak ditemukan')));
	}
	$pid = $regis->fields['pid'];

        $check_exist = $base->dbQuery("SELECT paid FROM patient_icd WHERE regpid = $regpid AND icdid = $icdid");
        // kalo udah ada gak perlu insert lagi, return success true saja biar insert ke resume medis nya
        if(!$check_exist->EOF){
                die(json_encode(array('success'=>true,'message'=>'ICD 10 sudah ada di patient ICD')));
        }

	$sqp = "SELECT DATE_PART('year', AGE(a.date_birth)) as umur
                    , DATE_PART('month', AGE(a.date_birth)) as umur_bln
                    , DATE_PART('day', AGE(a.date_birth)) as umur_hari
              FROM person a
              WHERE a.pid = $pid";
	$rp = $base->dbQuery($sqp);

	$umur       = ($rp->fields['umur']) ? $rp->fields['umur'] : 0;
      	$umur_bln   = ($rp->fields['umur_bln']) ? $rp->fields['umur_bln'] : date('m');
      	$umur_hari  = ($rp->fields['umur_hari']) ? $rp->fields['umur_hari'] : date('d');

	$rec['umur'] = $umur;
	$rec['umur_bln'] = $umur_bln;
	$rec['umur_hari'] = $umur_hari;
	$rec['icdid'] = $icdid;
	$rec['regpid'] = $regpid;
	$rec['create_id'] = $this->S['userdata']->pid;
	$rec['modify_id'] = $this->S['userdata']->pid;

	$base->db->beginTrans();

	$rs = $base->dbQuery("SELECT * FROM patient_icd WHERE 1=2");
	$sqli = $base->db->getInsertSQL($rs, $rec);
	$ok = $base->dbQuery($sqli);

	if($base->db->debug == true){
		$base->db->rollbackTrans();
		die('DEBUG');
	}

	if($ok){
		$base->db->commitTrans();
		die(json_encode(array('success'=>true,'message'=>'Berhasil')));
	} else {
		$base->db->rollbackTrans();
		die(json_encode(array('success'=>false, 'message'=>'Server internal error')));
	}
    }

    function sub_apiHapusIcdPatient($base){
	$id = $this->get_var('id', null, 'txt');
        $regpid = $this->get_var('regpid', null, 'txt');
	$bycode = $this->get_var('bycode');
	if($bycode == 'false') $bycode = false;
        else if($bycode == 'trye') $bycode = true;

	# sebenernya kondisi ini dibuat untuk data sebelumnya yang pas fitur nya masih ngebugs
	# dimana icdid nya tidak tersimpan karena tidak ada myid="check_cara" nya
	if($bycode == true){
		$id = $base->dbGetOne("SELECT icdid FROM icd10 WHERE kode = '$id' AND is_aktif IS TRUE");
	}

        if($id == null || $regpid == null){
                die(json_encode(array('success'=>false,'message'=>'Missing required paramter')));
        }

        $icd = $base->dbQuery("SELECT icdid FROM icd10 WHERE icdid = '$id'");
        if($icd->EOF){
                die(json_encode(array('success'=>false,'message'=>'Kode ICD tidak ditemukan')));
        }
        $icdid = $icd->fields['icdid'];

        $regis = $base->dbQuery("SELECT pid FROM regpatient WHERE regpid = $regpid");
        if($regis->EOF){
                die(json_encode(array('success'=>false,'message'=>'Registrasi tidak ditemukan')));
	}

	$base->db->beginTrans();
	$ok = $base->dbQuery("DELETE FROM patient_icd WHERE icdid = $icdid AND regpid = $regpid");

	if($base->db->debug == true){
                $base->db->rollbackTrans();
                die('DEBUG');
        }

        if($ok){
                $base->db->commitTrans();
                die(json_encode(array('success'=>true,'message'=>'Berhasil')));
        } else {
                $base->db->rollbackTrans();
                die(json_encode(array('success'=>false, 'message'=>'Server internal error')));
        }
    }

	}

	# thanks to raina77ow from stackoverflow who did this pretty function
  function getContents($str, $startDelimiter, $endDelimiter)
  {
    $contents = array();
    $startDelimiterLength = strlen($startDelimiter);
    $endDelimiterLength = strlen($endDelimiter);
    $startFrom = $contentStart = $contentEnd = 0;

    while (false !== ($contentStart = strpos($str, $startDelimiter, $startFrom))) {
      $contentStart += $startDelimiterLength;
      $contentEnd = strpos($str, $endDelimiter, $contentStart);
      if (false === $contentEnd) {
        break;
      }
      $contents[] = substr($str, $contentStart, $contentEnd - $contentStart);
      $startFrom = $contentEnd + $endDelimiterLength;
    }

    return $contents;
  }

	function handleAskepValues(&$data) {
			foreach ($data as &$value) {
					if (is_array($value)) {
							handleAskepValues($value);
					} else {
						$value = str_replace(array("'", '"'), '', $value);
						$value = str_replace('\\', '/', $value);
						if (strpos($value, 'askep_image/') !== false) {
							$value = '../../../../../' . $value;
						}
					}
			}
	}

    auto_exec(__FILE__);
?>
