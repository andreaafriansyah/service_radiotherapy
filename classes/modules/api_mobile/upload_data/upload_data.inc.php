<?php

/**
 * function (api/webservice) untuk kebutuhan proses online registration
 */

class upload_data extends Modules
{
	
	var $modname = "upload_data";
	var $mst_dir = "./lab_uploaded_files/";

    // var LOG_APPO = "Insert data perjanjian";
    // var LOG_PERSON = "Insert data person";
    // var LOG_REGPATIENT = "Insert data regpatient";
    // var LOG_PERDOC = "Insert data person_dokter";
    // var LOG_SOAP  = "Insert data soap";
    
    var $LOG_TENAGA_MEDIS = "specialist";
    var $LOG_CUTI = "cuti";
    var $LOG_FIRM = "firm";
    var $LOG_DOCTOR = "doctor";
    var $LOG_SKEDUL = "schedule";
    var $LOG_POLI = "dept";
    var $LOG_LIBUR = "libur";


	function upload_data ( &$base, $submenu="" ) {
		// $this->sub_set_origin_api();

		if (!defined("BASE_LOADED")) {
            die("patient: base class not loaded");
        };
	    
	    $this->modules();

	    if (method_exists($this,"sub_$submenu")) {
	    	$func = "sub_$submenu";
	    	$this->$func($base);
	    }

	    return $this;
	}

	function sub_controller ($base) {
        $submenu = $this->get_var('cmd');

		if(method_exists($this,"sub_$submenu") && $submenu!='controller') {
			$func = "sub_$submenu";
			$this->$func($base);
		}
	}

	function sub_ApiUpload($base) {
		// die('a');
		// $check_auth = $this->check_authorization($base, $return_type);

		// if($check_auth == false) {
			$item_act = $this->get_var('item_act');
			$item_type = $this->get_var('item_type');
			$item_id = $this->get_var('item_id');

			if($item_type == 'firm'){
				$result_push = $this->_PushFirm($base, $item_id, $item_act);
			}else if($item_type == 'doctor'){
				$result_push = $this->_PushDoctor($base, $item_id, $item_act);
			}else if($item_type == 'cuti'){
				$result_push = $this->_PushCuti($base, $item_id, $item_act);
			}else if($item_type == 'libur'){
				$result_push = $this->_PushLibur($base, $item_id, $item_act);
			}else if($item_type == 'poly'){
				$result_push = $this->_PushPoli($base, $item_id, $item_act);
			}else if($item_type == 'schedule'){
				$result_push = $this->_PushSchedule($base, $item_id, $item_act);
			}else if($item_type == 'specialist'){
				$result_push = $this->_PushTenagaMedis($base, $item_id, $item_act);
			}
		// }
	}

	function sub_do_push_firm($base){
		$this->_PushFirm($base, '', 'add');
	}

	function sub_do_push_doctor($base){
		$this->_PushDoctor($base, '', 'add');
	}

	function sub_do_push_cuti($base){
		$this->_PushCuti($base, '', 'add');
	}

	function sub_do_push_libur($base){
		$this->_PushLibur($base, '', 'add');
	}

	function sub_do_push_poli($base){
		$this->_PushPoli($base, '', 'add');
	}

	function sub_do_push_tenagamedis($base){
		$this->_PushTenagaMedis($base, '', 'add');
	}

	function sub_do_push_schedule($base){
		$this->_PushSchedule($base, '', 'add');
	}

	// function _PushFirm ($base, $item_id, $item_act) /*{{{*/
		// {
		// 	// $base->db->debug=true;
		// 	$data_db = array();

	 	// $config = $this->set_config_api_upload($base);
	 	// $rsid = $config['rsid_v2'];

	 	// if($item_act == 'add' || $item_act == 'edit'){

		//       	if($item_act == 'add'){

		// 			$last_id = $base->dbgetOne("SELECT last_id FROM mobile_app_upload WHERE kode_upload='firm'");

		// 			$sql = "SELECT ".$rsid ." as rsid , ifirm_id , ifirm_name , start_date , end_date, status_aktif 
		// 					FROM insurance_firm 
		// 					WHERE is_penjamin IS TRUE AND status_aktif IS TRUE AND ifirm_id > $last_id AND mobile_sync IS NOT TRUE
		//       				AND ifirm_name IS NOT NULL AND ifirm_name != '' AND start_date IS NOT NULL AND end_date IS NOT NULL  
		// 					ORDER BY ifirm_id ASC LIMIT 100";

		//       	}else if($item_act == 'edit'){

		// 			$sql = "SELECT ".$rsid ." as rsid , ifirm_id , ifirm_name , start_date , end_date, status_aktif 
		// 					FROM insurance_firm 
		// 					WHERE is_penjamin IS TRUE AND ifirm_id = $item_id --AND mobile_sync IS TRUE";

		//       	}

		// 		$data_db = $base->dbquery($sql);

		//       	if (!$data_db->EOF)
		//       	{
		// 			while(!$data_db->EOF) {

		// 				if($item_act == 'add'){	

		// 					$data['ifirm_id']	= $data_db->fields['ifirm_id'];
		// 					$data['ifirm_name']	= $data_db->fields['ifirm_name'];
		// 					$data['start_date']	= $data_db->fields['start_date'];
		// 					$data['end_date']	= $data_db->fields['end_date'];
		// 					$data['rsid']		= $data_db->fields['rsid'];

		// 					$arr_ifirm[] = $data_db->fields['ifirm_id'];

		// 				}else if($item_act == 'edit'){	

		// 					$data['ifirm_id']	= $data_db->fields['ifirm_id'];
		// 					$data['ifirm_name']	= $data_db->fields['ifirm_name'];
		// 					$data['start_date']	= $data_db->fields['start_date'];
		// 					$data['end_date']	= $data_db->fields['end_date'];
		// 					$data['rsid']		= $data_db->fields['rsid'];
		// 					$data['status_aktif']= $data_db->fields['status_aktif'];

		// 				}

		// 				$arr_data[] = $data;

		// 				$last_id = $data_db->fields['ifirm_id'];
		// 				$data_db->moveNext();
		// 			}
		// 		}
		// 	}else if($item_act == 'del'){
		// 		$data['ifirm_id']	= $item_id;
		// 		$data['rsid']		= $rsid;

		// 		$arr_data[] = $data;
		// 	}

		// 	if(is_array($arr_data['data'])){
				
		// 		$json_data = json_encode($arr_data);

		// 		$result_push = $this->sub_PushApi($base, 'api/asuransi/', $item_act, $json_data);

		// 		if($result_push['status'] == true && $item_act == 'add'){

		// 			$sql = "UPDATE mobile_app_upload SET last_try = 'NOW()', last_id=$last_id WHERE kode_upload='firm'";
		// 			$ok  = $base->dbQuery($sql);

		// 			$arr_ifirm = implode(",",$arr_ifirm);
		// 			$sql = "UPDATE insurance_firm SET mobile_sync = 't' WHERE ifirm_id IN (".$arr_ifirm.") ";
		// 			$ok  = $base->dbQuery($sql);

		// 		}

		// 		if($result_push['status'] != true && ($item_act == 'edit' || $item_act == 'del') ){

		// 	      	$sqll = "SELECT * FROM mobile_app_temp WHERE 1=2";
		// 	      	$rss = $base->dbquery($sqll);
				  
		// 		  	$record['data_json'] = $json_data;
		// 		  	$record['item_act']  = $item_act;
		// 		  	$record['item_type'] = 'firm';
		// 		  	$record['create_name'] = 'app';
		// 		  	$record['create_time'] = 'NOW()';
				  
		// 		  	$sql = $base->db->getInsertSQL($rss,$record);
		// 			$ok  = $base->dbQuery($sql);

		// 		}
		// 	}

	 //      	//echo $result_push;

	// } /*}}}*/

	function _PushFirm ($base, $item_id, $item_act) /*{{{*/
	{
		// $base->db->debug=true;
		$data_db = array();

      	$config = $this->set_config_api_upload($base);
      	$rsid = $config['rsid_v2'];
      	$token = $config['token_v2'];

		$arr_data['rskey'] = $token;
		$arr_data['rsid'] = $rsid;

		$last_firmid = $this->_getLastId($base, $this->LOG_FIRM);

		if($item_act == 'add'){

			if(!empty($last_firmid)) {
				$sql_where = " AND ifirm_id > $last_firmid "; 
			}

			$sql = "SELECT ".$rsid." as rsid, ifirm_id, ifirm_name, status_aktif, start_date, end_date, is_del, is_askes
					FROM insurance_firm
					WHERE ifirm_name is not null  and ftid = 1
					$sql_where 
					order by ifirm_id";
		}

		$data_db = $base->dbquery($sql);

      	if (!$data_db->EOF)
      	{
			while(!$data_db->EOF) {

				$data['ifirm_id']	= $data_db->fields['ifirm_id'];
				$data['ifirm_name']	= $data_db->fields['ifirm_name'];
				$data['status_aktif']	= $data_db->fields['status_aktif'];
				$data['start_date']	= $data_db->fields['start_date'];
				$data['end_date']	= $data_db->fields['end_date'];
				$data['is_del']	= $data_db->fields['is_del'];
				$data['is_askes']		= $data_db->fields['is_askes'];
				$data['rsid']		= $data_db->fields['rsid'];

				$arr[] = $data;

				$data_db->moveNext();
			}

			$arr_data['data'] = $arr;

		}

		// die(json_encode($arr_data));

		if(is_array($arr_data['data'])){
			
			$json_data = json_encode($arr_data);

			$result_push = $this->sub_PushApi($base, '/push/asuransi/', $item_act, $json_data);

			$value = json_decode($result_push, true);

			// myprint_r($result_push);
			// die();

			if(count($value)>0){
				for($i=0;$i< count($value);$i++){
					$rx[$i] = $value[$i]; 
					if($rx[$i]['success'] > 0){
						//$res[$i] = $log->_wservices_log(conf::LOG_ASURANSI,$rx[$i]['data']['ifirmid']);
						echo $rx[$i]['success']." data : ".$i." => ".$rx[$i]['data']['pid']." : ok<br/>";
					} else {
						//$res[$i] = $log->_wservices_log(conf::LOG_ASURANSI,$rx['data']['ifirmid']);
						echo $rx[$i]['success']." data : ".$i." => ".$rx[$i]['data']['pid']." : nothing<br/>";
					}
					$lastid = $rx[$i]['data']['pid'];
				}
				echo "DATA::	".count($arr)." <br>\n\n";

				$this->_wservices_log($base, $this->LOG_FIRM, $lastid);
			} else {
				echo $status;
			}
			// myprint_r($value);
		} else {
			echo "nothing send data ";
		}

      	//echo $result_push;

	} /*}}}*/

	function _PushDoctor ($base, $item_id, $item_act) /*{{{*/
	{
		 $base->db->debug=true;
		$data_db = array();

      	$config = $this->set_config_api_upload($base);
      	$rsid = $config['rsid_v2'];
      	$token = $config['token_v2'];

		$arr_data['rskey'] = $token;
		$arr_data['rsid'] = $rsid;

		if($item_act == 'add'){

			$sql = "SELECT $rsid as rsid,  p.*, 
					--regexp_replace(e.npwp, '[^0-9]', '', 'g') 
					(-1 * p.pid)::varchar || '".$rsid."' || e.empid::varchar as nomor_dokter 
					--e.nomor_dokter
					FROM person p
					left join emp e on p.pid = e.pid
					where 
						--length(e.npwp) > 6 and
						--length(regexp_replace(e.npwp, '[^0-9]', '', 'g')) > 6 and
						p.pid < 0 and 
						p.is_doctor is true and
						p.mobile_sync_v2 is not true and
						e.is_discharged is false --and
						--e.nomor_dokter not like '' AND e.nomor_dokter is not null and
						AND p.tmid is not null --and
						--p.pid not in 
							--(select b.pid from 
								--(select count(*), regexp_replace(x.npwp, '[^0-9]', '', 'g') as npwp from emp x where 
									--length(x.npwp) > 6 and x.is_discharged is false
									--group by regexp_replace(x.npwp, '[^0-9]', '', 'g')
									--having count(*) > 1) as aa
								--join emp b on regexp_replace(aa.npwp, '[^0-9]', '', 'g') = regexp_replace(b.npwp, '[^0-9]', '', 'g')
							--)
					order by p.pid asc ";

		}

		$data_db = $base->dbquery($sql);

      	if (!$data_db->EOF)
      	{
			while(!$data_db->EOF) {

				$arr[] = $data_db->fields;

				$data_db->moveNext();
			}

			$arr_data['data'] = $arr;

		}

		//  die(json_encode($arr_data));

		if(is_array($arr_data['data'])){
			$json_data = json_encode($arr_data);
			$json_data = str_replace("'", "''", $json_data);

			$result_push = $this->sub_PushApi($base, '/push/hospital_save_person', $item_act, $json_data);

			//$value = json_decode($result_push, true);
			$value = $result_push;

			if(count($value)>0){
				//$up_regpid=$value[0]->pid;
				for($i=0;$i< count($value);$i++){
                                        $rx[$i] = $value[$i];
                                        if($rx[$i]->success > 0){
                                                //$res[$i] = $log->_wservices_log(conf::LOG_PERSON_DR,$rx[$i]['data']['pid']);
                                                $this->_update_mobilesync_v2($base, $rx[$i]->data->pid);
                                                echo $rx[$i]->success." data : ".$i." => ".$rx[$i]->data->pid." : ok<br/>";
                                                $up_regpid = ($up_regpid<$rx[$i]->data->pid)?$rx[$i]->data->pid:$up_regpid;

                                        } else {
                                                //$res[$i] = $log->_wservices_log(conf::LOG_PERSON_DR,$rx->data->pid);
                                                echo $rx[$i]->success." data : ".$i." => ".$rx[$i]->data->pid." : nothing<br/>";
                                        }
                                }
				echo "DATA::	".count($arr)." regpid:$up_regpid <br>\n\n";
			} else {
				echo "noting ";
				echo $result;
				print_r($result);

			}
		} else {
			echo "nothing send data ";
		}

      	//echo $result_push;

	} /*}}}*/

	function _PushCuti ($base, $item_id, $item_act) /*{{{*/
	{
		// $base->db->debug=true;
		$data_db = array();

      	$config = $this->set_config_api_upload($base);
      	$rsid = $config['rsid_v2'];
      	$token = $config['token_v2'];

		$arr_data['rskey'] = $token;
		$arr_data['rsid'] = $rsid;

		$last_cutiid = $this->_getLastId($base, $this->LOG_CUTI);

		if($item_act == 'add'){

			$sql_where = '';
			if(!empty($last_cutiid)) {
				$sql_where = " AND duid > $last_cutiid "; 
			}

			$sql = "SELECT duid as cuti_id, pid, ".$rsid." as rsid, pid_change as did_pengganti, mulai as start_date, akhir as end_date
				FROM doctor_unschedule
				WHERE mulai >= now() $sql_where";

		}

		$data_db = $base->dbquery($sql);

      	if (!$data_db->EOF)
      	{
			while(!$data_db->EOF) {

				$data['cuti_id']	= $data_db->fields['cuti_id'];
				$data['pid']		= $data_db->fields['pid'];
				$data['did_pengganti']	= $data_db->fields['did_pengganti'];
				$data['start_date']	= $data_db->fields['start_date'];
				$data['end_date']	= $data_db->fields['end_date'];
				$data['rsid']		= $data_db->fields['rsid'];

				$arr[] = $data;

				$data_db->moveNext();
			}

			$arr_data['data'] = $arr;

		}

		// die(json_encode($arr_data));

		if(is_array($arr_data['data'])){
			
			$json_data = json_encode($arr_data);

			$result_push = $this->sub_PushApi($base, '/push/hospital_cuti_dokter', $item_act, $json_data);

			$value = json_decode($result_push, true);

			// die($result_push);

			if(count($value)>0){
				for($i=0;$i< count($value);$i++){
					$rx[$i] = $value[$i];
					if($rx[$i]['success'] > 0) {
						echo $rx[$i]['success']." data : ".$i." => ".$rx[$i]['data']['duid']." : ok<br/>";
					} else {
						//$res[$i] = $log->_wservices_log(conf::LOG_CUTI,$rx['data']['duid']);
						echo $rx[$i]['success']." data : ".$i." => ".$rx[$i]['data']['duid']." : nothing<br/>";
					}
					$lastduid = $rx[$i]['data']['duid'];
				}	
				$this->_wservices_log($base, $this->LOG_CUTI, $lastduid);					 
				echo "DATA::	".count($arr)."<br>\n\n";
			} else {
				echo "noting";
			}
		} else {
			echo "nothing send data ";
		}

      	//echo $result_push;

	} /*}}}*/

	function _PushLibur ($base, $item_id, $item_act) /*{{{*/
	{
		// $base->db->debug=true;
		$data_db = array();

      	$config = $this->set_config_api_upload($base);
      	$rsid = $config['rsid_v2'];
      	$token = $config['token_v2'];

		$arr_data['rskey'] = $token;
		$arr_data['rsid'] = $rsid;

		$last_liburid = $this->_getLastId($base, $this->LOG_LIBUR);

		if($item_act == 'add'){

			if(!empty($last_liburid)) {
				$sql_where = " where tmid > $last_liburid "; 
			}

			$sql = "SELECT $rsid as rsid, tmid , tanggal, event
                    FROM perjanjian_tanggal_merah
                    $sql_where
                    order by tmid";
            }

            $data_db = $base->dbquery($sql);

	        if (!$data_db->EOF)
	        {
	            while(!$data_db->EOF) {

	                    $data['idlibur']        = $data_db->fields['tmid'];
	                    $data['start_date']     = $data_db->fields['tanggal'];
	                    $data['end_date']       = $data_db->fields['tanggal'];
	                    $data['event']          = $data_db->fields['event'];

	                    $arr[] = $data;

	                    $data_db->moveNext();
	            }
				$arr_data['data'] = $arr;
			}

		// die(json_encode($arr_data));

		if(is_array($arr_data['data'])){
			
			$json_data = json_encode($arr_data);

			$result_push = $this->sub_PushApi($base, '/push/hospital_save_libur', $item_act, $json_data);

			$value = json_decode($result_push, true);

			// die($result_push);

			if(count($value)>0){
				for($i=0;$i< count($value);$i++){
					$rx[$i] = $value[$i]; 
						if($rx[$i]['success'] > 0){
							//$res[$i] = $log->_wservices_log(conf::LOG_POLI,$rx[$i]['data']['did']);
							echo $rx[$i]['success']." data : ".$i." => ".$rx[$i]['data']['ididlibur']." : ok<br/>";
							$up_regpid = ($up_regpid<$rx[$i]['data']['ididlibur'])?$rx[$i]['data']['ididlibur']:$up_regpid;
						} else {
							//$res[$i] = $log->_wservices_log(conf::LOG_POLI,$rx['data']['did']);
							echo $rx[$i]['success']." data : ".$i." => ".$rx[$i]['data']['ididlibur']." : nothing<br/>";
						}
						$lastid = $rx[$i]['data']['ididlibur'];
					}
					$this->_wservices_log($base, $this->LOG_LIBUR, $lastid);
					echo "DATA::	".count($arr)." libur id :$up_regpid <br>\n\n";
			} else {
					echo $status;
					//echo "nothing!<pre> data=".count($data)." :::\n";
					//print_r($value);print_r($result);
			}
		} else {
			echo "nothing send data ";
		}

      	//echo $result_push;

	} /*}}}*/

	function _PushPoli ($base, $item_id, $item_act) /*{{{*/
	{
//		 $base->db->debug=true;
		$data_db = array();

      	$config = $this->set_config_api_upload($base);
      	$rsid = $config['rsid_v2'];
      	$token = $config['token_v2'];

		$arr_data['rskey'] = $token;
		$arr_data['rsid'] = $rsid;

		$last_poliid = $this->_getLastId($base, $this->LOG_POLI);

		if($item_act == 'add'){

			if(!empty($last_poliid)) {
//				$sql_where = " and did > $last_poliid "; 
			}

			$sql = "SELECT $rsid as rsid, did, name_short 
				FROM department 
				where dept_type='0' and is_mobile = 't'
				$sql_where 
				order by did";

		}

		$data_db = $base->dbquery($sql);

      	if (!$data_db->EOF)
      	{
			while(!$data_db->EOF) {

				$data['did']	= $data_db->fields['did'];
				$data['name_short']		= $data_db->fields['name_short'];
				$data['rsid']		= $data_db->fields['rsid'];

				$arr[] = $data;

				$data_db->moveNext();
			}

			$arr_data['data'] = $arr;

		}

		// die(json_encode($arr_data));

		if(is_array($arr_data['data'])){
			
			$json_data = json_encode($arr_data);

			$result_push = $this->sub_PushApi($base, '/push/hospital_save_poli', $item_act, $json_data);

			$value = json_decode($result_push, true);

			// die($result_push);

			if(count($value)>0){
				for($i=0;$i< count($value);$i++){
					$rx[$i] = $value[$i]; 
						if($rx[$i]['success'] > 0){
							//$res[$i] = $log->_wservices_log(conf::LOG_POLI,$rx[$i]['data']['did']);
							echo $rx[$i]['success']." data : ".$i." => ".$rx[$i]['data']['did']." : ok<br/>";
							$up_regpid = ($up_regpid<$rx[$i]['data']['did'])?$rx[$i]['data']['did']:$up_regpid;
						} else {
							//$res[$i] = $log->_wservices_log(conf::LOG_POLI,$rx['data']['did']);
							echo $rx[$i]['success']." data : ".$i." => ".$rx[$i]['data']['did']." : nothing<br/>";
						}
						$lastid = $rx[$i]['data']['did'];
					}
					$this->_wservices_log($base, $this->LOG_POLI, $lastid);
					echo "DATA::	".count($arr)." regpid:$up_regpid <br>\n\n";
			} else {
					echo $status;
					//echo "nothing!<pre> data=".count($data)." :::\n";
					//print_r($value);print_r($result);
			}
		} else {
			echo "nothing send data ";
		}

      	//echo $result_push;

	} /*}}}*/

	function _PushTenagaMedis ($base, $item_id, $item_act) /*{{{*/
	{
		$base->db->debug=true;
		$data_db = array();

      	$config = $this->set_config_api_upload($base);
      	$rsid = $config['rsid_v2'];
      	$token = $config['token_v2'];

		$arr_data['rskey'] = $token;
		$arr_data['rsid'] = $rsid;

		$last_tmiid = $this->_getLastId($base, $this->LOG_TENAGA_MEDIS);

		if($item_act == 'add'){

			if(!empty($last_tmiid)) {
	//			$sql_where = " AND tmid > $last_tmiid "; 
			}

			$sql = "SELECT $rsid as rsid, tmid, title, description, true as status
				FROM tenaga_medis
				WHERE status = 1 $sql_where 
				order by tmid";

		}

		$data_db = $base->dbquery($sql);

      	if (!$data_db->EOF)
      	{
			while(!$data_db->EOF) {

				$data['tmid']	= $data_db->fields['tmid'];
				$data['title']		= $data_db->fields['title'];
				$data['description']		= $data_db->fields['description'];
				$data['status']		= $data_db->fields['status'];
				$data['rsid']		= $data_db->fields['rsid'];

				$arr[] = $data;

				$data_db->moveNext();
			}

			$arr_data['data'] = $arr;

		}

		// die(json_encode($arr_data));

		if(is_array($arr_data['data'])){
			
			$json_data = json_encode($arr_data, JSON_UNESCAPED_UNICODE);

			// die($json_data);

			$result_push = $this->sub_PushApi($base, '/push/hospital_save_tenagamedis', $item_act, $json_data);

			$value = json_decode($result_push, true);

			// die($result_push);

			if(count($value)>0){
				for($i=0;$i< count($value);$i++){
					$rx[$i] = $value[$i]; 
					if($rx[$i]['success'] > 0){
						//$res[$i] = $log->_wservices_log(conf::LOG_TENAGA_MEDIS,$rx[$i]['data']['tmid']);
						echo $rx[$i]['success']." data : ".$i." => ".$rx[$i]['data']['tmid']." : ok<br/>";
					} else {
						//$res[$i] = $log->_wservices_log(conf::LOG_TENAGA_MEDIS,$rx['data']['tmid']);
						echo $rx[$i]['success']." data : ".$i." => ".$rx[$i]['data']['tmid']." : nothing<br/>";
					}
					$lastid = $rx[$i]['data']['tmid'];
				}
				$this->_wservices_log($base, $this->LOG_TENAGA_MEDIS, $lastid);
				echo "DATA::	".count($data)." <br>\n\n";
			} else {
				echo $status;
			}
		} else {
			echo "nothing send data ";
		}

      	//echo $result_push;

	} /*}}}*/

	function _PushSchedule ($base, $item_id, $item_act) /*{{{*/
	{
		// $base->db->debug=true;
		$data_db = array();

      	$config = $this->set_config_api_upload($base);
      	$rsid = $config['rsid_v2'];
      	$token = $config['token_v2'];

		$arr_data['rskey'] = $token;
		$arr_data['rsid'] = $rsid;

		$last_dsid = $this->_getLastId($base, $this->LOG_SKEDUL);

		if($item_act == 'add'){

			if( (!empty($last_dsid)) or ($last_dsid > 0) ) {
				$sql_where = " AND (ds.dsid > $last_dsid)";
			}

			$sql = 
				"SELECT $rsid as rsid, ds.pid, ds.did, ds.weekday::integer, 
					ds.start_hour::integer, ds.end_hour::integer, coalesce(ds.status, 't') as status, 
					ds.create_time::timestamp, 
					(
						select COALESCE(max(p.dsid),0) 
						from perjanjian p where p.dsid=ds.dsid
					) as jumlah_antrian, 
					(
						select COALESCE(max(p.dsid),0)+1 
						from perjanjian p 
						where p.dsid=ds.dsid
					) as current_antrian,
					ds.dsid,ds.create_id, ds.modify_id,ds.modify_time::timestamp
					, ds.start_minute, ds.end_minute, coalesce(ds.tipe, 1)
				FROM doctor_schedule ds 
				where ds.daily_room <> 'operasi'
				$sql_where ";

		}

		$data_db = $base->dbquery($sql);

      	if (!$data_db->EOF)
      	{
			while(!$data_db->EOF) {

				$data['dsid']	= $data_db->fields['dsid'];
				$data['pid']		= $data_db->fields['pid'];
				$data['did']		= $data_db->fields['did'];
				$data['weekday']	= $data_db->fields['weekday'];
				$data['start_hour']		= $data_db->fields['start_hour'];
				$data['end_hour']		= $data_db->fields['end_hour'];
				$data['start_minute']	= $data_db->fields['start_minute'];
				$data['end_minute']		= $data_db->fields['end_minute'];
				$data['created_id']		= $data_db->fields['created_id'];
				$data['create_time']		= $data_db->fields['create_time'];
				$data['status']		= $data_db->fields['status'];
				$data['rsid']		= $data_db->fields['rsid'];
				$data['tipe']		= $data_db->fields['tipe'];

				$arr[] = $data;

				$data_db->moveNext();
			}

			$arr_data['data'] = $arr;

		}

		// die(json_encode($arr_data));

		if(is_array($arr_data['data'])){
			
			$json_data = json_encode($arr_data);

			$result_push = $this->sub_PushApi($base, '/push/hospital_save_skedul_dokter', $item_act, $json_data);

			$value = json_decode($result_push, true);

			// die($result_push);

			if(count($value)>0){
				for($i=0;$i< count($value);$i++){
					$rx[$i] = $value[$i]; 
					if($rx[$i]['success'] > 0){
						//$res[$i] = $log->_wservices_log(conf::LOG_SKEDUL,$rx[$i]['data']['dsid']);
						echo $rx[$i]['success']." data : ".$i." => ".$rx[$i]['data']['dsid']." : ok<br/>";
						$up_regpid = ($up_regpid<$rx[$i]['data']['dsid'])?$rx[$i]['data']['dsid']:$up_regpid;
					} else {
						//$res[$i] = $log->_wservices_log(conf::LOG_SKEDUL,$rx['data']['dsid']);
						echo $rx[$i]['success']." data : ".$i." => ".$rx[$i]['data']['dsid']." : nothing<br/>";
					}
					$lastid = $rx[$i]['data']['dsid'];
				}				
				$this->_wservices_log($base, $this->LOG_SKEDUL, $lastid);		
			} else {
				echo "nothing!";
				print_r($result);
			}
		} else {
			echo "nothing send data ";
		}

      	//echo $result_push;

	} /*}}}*/

	function _getLastId($base, $subject)
	{
		// $base->db->debug=true;

	  	$sql  = "SELECT last_id from mobile_app_upload_v2 where kode_upload = '".$subject."';";

	  	$rs = $base->dbquery($sql);
		$last_id = intval($rs->fields['last_id']);

		return $last_id;
	}

	function _wservices_log($base, $subject, $last_id){
		$rs  = $base->dbquery("SELECT * FROM mobile_app_upload_v2 where kode_upload = '$subject'");
		$cnt = $rs->RecordCount();

		if($cnt > 0) {
			$base->dbquery("UPDATE mobile_app_upload_v2 set last_id=$last_id, last_try=now()
				where kode_upload='$subject'");
		} else {
			$base->dbquery("INSERT into mobile_app_upload_v2 (kode_upload, last_try, last_id)
				values ('$subject', now(), $last_id)");
		}
	}

	function _update_mobilesync_v2($base, $pid) {
		$base->dbquery(
			"UPDATE person set mobile_sync_v2='t' where pid=$pid"
		);
	}
}

?>
