<?php
/**
 * 01/07/2007
 * Iwan Supratman
*/
/* vim: set expandtab tabstop=4 shiftwidth=4 softtabstop=4 foldmethod=marker */
loadClass('navbar.teranavbar');
loadClass('dateparse');
loadClass("calendar_jl");
loadClass('jpgraph');
class crm extends Modules
{
	var $tpl = "";
	var $modname = "CRM";
	var $page_msg = "";
  var $_sqlku = "";
	
	//parameter 'base' is a caller class that extends base class
	function crm($base,$submenu="")/*{{{*/
	{
    		if (!defined("BASE_LOADED")) die("CRM : base class not loaded");
    			//run parent's constructor
    			$this->Modules();

    		if (method_exists($this,"sub_$submenu")){
      			$func = "sub_$submenu";
      			$this->$func($base);
    		}
    		else htmldie("CRM: no submenu '$submenu' function");
    		return $this;
	}/*}}}*/

	/** controller, sub command dari module ini dari param 'cmd',
   	*  dibuat spy file xml tdk terlalu banyak
  	*/
  	function sub_controller($base)/*{{{*/
  	{
	    	$submenu = $this->get_var('cmd');
	    	if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
	    	{
	      		$func = "sub_$submenu";
	      		$this->$func($base);
	    	}
	    	else return $this->sub_crm_list($base);
  	}/*}}}*/
  	
function sub_menu_crm($base)/*{{{*/
  	{
		$tpl = $base->_get_tpl("top_menu.html");
		 //$tpl = $base->_get_tpl("top_menu.html");
		$tpl->defineDynamicBlock('lst');
				$menus = array(
			$base->getLang('Home') => array('home.png','index.php?mod=crm_home&' . MYSID),
			$base->getLang('Mesin Pencari') => array('cari_hasil.png','index.php?mod=crm_patient_search&cmd=form_search_patient&' . MYSID),
			$base->getLang('Informasi') => array('informasi.png', array(
							$base->getLang('Kegiatan') => '?mod=crm_new&cmd=event_calendar&' . MYSID,
							$base->getLang('Daftar Harga Kamar') => '?mod=crm_harga_bed&' . MYSID,
							$base->getLang('Daftar Harga Operasi') => '?mod=crm_harga_operasi&' . MYSID,
							$base->getLang('Daftar Harga Peralatan') => '?mod=crm_harga_peralatan&from=crm&' . MYSID,
							//$base->getLang('Daftar Harga Non Medis') => '?mod=crm_harga_nonmedis&from=crm&' . MYSID,
							$base->getLang('Daftar Harga Poliklinik') => '?mod=crm_new&cmd=pricelist&from=crm&' . MYSID,
							$base->getLang('Daftar Harga MCU') => '?mod=crm_harga_mcu&cmd=list_paket_mcu&from=crm&' . MYSID,
							$base->getLang('Daftar Menu') => '?mod=crm_food_menu&crm=yes&' . MYSID,
							$base->getLang('Daftar Pasien Aktif Rawat Inap') => '?mod=crm_pasien_aktif_rawat_inap&'.MYSID,		
							#$base->getLang('Data Dokter') => '?mod=crm_new&cmd=doctor_search&' . MYSID,
							//$base->getLang('Data Pasien Rawat Inap') => '?mod=crm_pasien_rawat_inap&cmd=act&'.MYSID,
							$base->getLang('Data Pasien Rawat Inap Masuk / Keluar') => '#" onclick="popFullScreen(\'?mod=latest_rain2&cmd=act&from=crm&'.MYSID.'\');',
							$base->getLang('Informasi Ruangan') => '?mod=crm_ward_information&' . MYSID,
							$base->getLang('Status Hunian Kamar') => '#" onclick="popFullScreen(\'?mod=hotelservice_ruang_info_struktur_all&blankfirst=t&\');',
							$base->getLang('Penjamin') => '?mod=crm_penjamin&cmd=penjamin_list&' . MYSID,
							$base->getLang('Laporan Kontrol Pasien') => '?mod=crm_new&cmd=crm_laporan_kontrol_pasien&' .MYSID,
			)),
			/*$base->getLang('SMS') => array('sms.png', array( //'index.php?mod=sms_menu&' . MYSID,
							$base->getLang('USSD') => '?mod=crm_new&cmd=ussd&' . MYSID,
							$base->getLang('Outbox') => '?mod=crm_new&cmd=outbox&' . MYSID,
							$base->getLang('Free SMS') => '?mod=crm_new&cmd=add_sms&' . MYSID,
                            $base->getLang('SMS Thanks') => '?mod=crm_new&cmd=sms_thanks&' . MYSID,
							$base->getLang('SMS Blast') => '?mod=crm_new&cmd=sms_all_patient&' . MYSID,
							$base->getLang('SMS Vaccine Reminder') => '?mod=crm_new&cmd=sms_vacc&' . MYSID,
							$base->getLang('Setup Message')						 => '?mod=crm.autogen&cmd=list&tblname=sms_msg&' . MYSID,	
			)),*/
			$base->getLang('Laporan') => array('laporan.png', array( //'index.php?mod=crm&cmd=report_index&' .MYSID,
							//$base->getLang('Laporan Grafik') => 'index.php?mod=crm&cmd=crm_report&' .MYSID,
                           // $base->getLang('Laporan Grafik') => '?mod=crm_new&cmd=crm_report_grafik&' .MY SID,
                            /*$base->getLang('Laporan Grafik ') =>array('ap.png',
								array(
									$base->getLang('Concern Trend By Type') => "?mod=crm_new&cmd=crm_report_type&".MYSID,
									$base->getLang('Concern Trend By Category') => "?mod=crm_new&cmd=crm_report_category&".MYSID,
									$base->getLang('Concern Trend By Month') => "?mod=crm_new&cmd=crm_report_month&".MYSID,
								)),*/
							$base->getLang('Laporan Concern') => '?mod=crm_new&cmd=crm_concern&' .MYSID,
			)),
			$base->getLang('Setup') => array('setup.png', array( //'index.php?mod=crm_menu_setup&cmd=menu_setup&' . MYSID,
							/*$base->getLang('Concern Category') => 'index.php?mod=crm.autogen&cmd=list&tblname=concern_type_detail&' . MYSID,
							$base->getLang('Concern Type')		 => 'index.php?mod=crm.autogen&cmd=list&tblname=concern_type&' . MYSID,			
							$base->getLang('Event')						 => 'index.php?mod=crm.autogen&cmd=list&tblname=event&' . MYSID,
                            */
                            //new by icep 
                            $base->getLang('Concern Category') => 'index.php?mod=crm_new&cmd=concern_category&' . MYSID,
							$base->getLang('Concern Type')		 => 'index.php?mod=crm_new&cmd=concern_type&' . MYSID,			
							$base->getLang('Event')						 => 'index.php?mod=crm_new&cmd=concern_event&' . MYSID,
			)),
			
	
		);

	$mod = $this->get_var('mod');
	$this->set_topmenu($menus,$tpl);
	$tpl->assign(array(
    'SID' 	=> 	MYSID,
    ));
    $this->tpl =& $tpl;
	}/*}}}*/

  	function sub_menu_crm_Lama($base)/*{{{*/
  	{
		$tpl = $base->_get_tpl("top_menu.html");
		 //$tpl = $base->_get_tpl("top_menu.html");
		$tpl->defineDynamicBlock('lst');
		$menus = array(
			$base->getLang('Home') => array('home.png','index.php?mod=crm_home&' . MYSID),
			$base->getLang('Mesin Pencari') => array('cari_hasil.png','index.php?mod=crm_patient_search&cmd=form_search_patient&' . MYSID),
			$base->getLang('Informasi') => array('informasi.png', array(
							$base->getLang('Kegiatan') => 'index.php?mod=crm&cmd=event_calendar&' . MYSID,
							$base->getLang('Daftar Harga Kamar') => 'index.php?mod=crm_harga_bed&' . MYSID,
							$base->getLang('Daftar Harga Operasi') => 'index.php?mod=crm_harga_operasi&' . MYSID,
							$base->getLang('Daftar Harga Peralatan') => 'index.php?mod=crm_harga_peralatan&from=crm&' . MYSID,
							$base->getLang('Daftar Harga Non Medis') => 'index.php?mod=crm_harga_nonmedis&from=crm&' . MYSID,
							$base->getLang('Daftar Harga Poliklinik') => 'index.php?mod=crm&cmd=pricelist&from=crm&' . MYSID,
							$base->getLang('Daftar Menu') => 'index.php?mod=crm_food_menu&crm=yes&' . MYSID,
							$base->getLang('Daftar Pasien Aktif Rawat Inap') => '?mod=crm_pasien_aktif_rawat_inap&'.MYSID,		
							$base->getLang('Data Dokter') => 'index.php?mod=crm&cmd=doctor_search&' . MYSID,
							//$base->getLang('Data Pasien Rawat Inap') => '?mod=crm_pasien_rawat_inap&cmd=act&'.MYSID,
							$base->getLang('Data Pasien Rawat Inap Masuk / Keluar') => '#" onclick="popFullScreen(\'?mod=latest_rain2&cmd=act&'.MYSID.'\');',
							$base->getLang('Status Hunian Kamar') => '#" onclick="popFullScreen(\'?mod=hotelservice_ruang_info_struktur_all&blankfirst=t&\');',
							$base->getLang('Penjamin') => 'index.php?mod=crm_penjamin&cmd=penjamin_list&' . MYSID,
			)),
			$base->getLang('SMS') => array('sms.png', array( //'index.php?mod=sms_menu&' . MYSID,
							$base->getLang('Free SMS') => 'index.php?mod=crm&cmd=add_sms&' . MYSID,
	      			$base->getLang('SMS Thanks') => 'index.php?mod=crm&cmd=sms_thanks&' . MYSID,
							$base->getLang('SMS Blast') => 'index.php?mod=crm&cmd=sms_all_patient&' . MYSID,
							$base->getLang('SMS Vaccine Reminder') => 'index.php?mod=crm&cmd=sms_vacc&' . MYSID,
							$base->getLang('Setup Message')						 => 'index.php?mod=crm.autogen&cmd=list&tblname=sms_msg&' . MYSID,	
			)),
			$base->getLang('Laporan') => array('laporan.png', array( //'index.php?mod=crm&cmd=report_index&' .MYSID,
							//$base->getLang('Laporan Grafik') => 'index.php?mod=crm&cmd=crm_report&' .MYSID,
                            $base->getLang('Laporan Grafik') => 'index.php?mod=crm&cmd=crm_report_grafik&' .MYSID,
                            $base->getLang('Laporan Grafik 2') =>array('ap.png',
								array(
									$base->getLang('Concern Trend By Type') => "index.php?mod=crm&cmd=crm_report_type&".MYSID,
									$base->getLang('Concern Trend By Category') => "index.php?mod=crm&cmd=crm_report_category&".MYSID,
									$base->getLang('Concern Trend By Month') => "index.php?mod=crm&cmd=crm_report_month&".MYSID,
								)),
							$base->getLang('Laporan Concern') => 'index.php?mod=crm&cmd=crm_concern&' .MYSID,
			)),
			$base->getLang('Setup') => array('setup.png', array( //'index.php?mod=crm_menu_setup&cmd=menu_setup&' . MYSID,
							/*$base->getLang('Concern Category') => 'index.php?mod=crm.autogen&cmd=list&tblname=concern_type_detail&' . MYSID,
							$base->getLang('Concern Type')		 => 'index.php?mod=crm.autogen&cmd=list&tblname=concern_type&' . MYSID,			
							$base->getLang('Event')						 => 'index.php?mod=crm.autogen&cmd=list&tblname=event&' . MYSID,
                            */
                            //new by icep 
                            $base->getLang('Concern Category') => 'index.php?mod=crm&cmd=concern_category&' . MYSID,
							$base->getLang('Concern Type')		 => 'index.php?mod=crm&cmd=concern_type&' . MYSID,			
							$base->getLang('Event')						 => 'index.php?mod=crm&cmd=concern_event&' . MYSID,
			)),
			
	
		);

		$mod = $this->get_var('mod');
		$this->set_topmenu($menus,$tpl);
		$this->tpl =& $tpl;
	}/*}}}*/

	function sub_sms_menu($base)/*{{{*/
  	{
		 $tpl = $base->_get_tpl("top_menu_sub.html");
		$tpl->Assign('SUBMODULENAME',$base->getLang('SMS Menu'));
		$tpl->defineDynamicBlock('lst');
	
			$menus = array(
	      		$base->getLang('Free SMS') => 'index.php?mod=crm&cmd=add_sms&' . MYSID,
	      		$base->getLang('SMS Thanks') => 'index.php?mod=crm&cmd=sms_thanks&' . MYSID,
				$base->getLang('SMS Blast') => 'index.php?mod=crm&cmd=sms_all_patient&' . MYSID,
				$base->getLang('SMS Vaccine Reminder') => 'index.php?mod=crm&cmd=sms_vacc&' . MYSID,
	      	);
    
    		foreach ($menus as $k=>$v){
	      		$tpl->assignDynamic('lst',array(
			        'AHREF' => $v,
		        	'TITLE' => $k));
	      		$tpl->parseConcatDynamic('lst');
    		}
    		$this->tpl =& $tpl;
   	}/*}}}*/
   function sub_view_flow($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('module_flow.html');
    $tpl->assign('IMG','images/crm_flow_Copy.png');
    $this->tpl =& $tpl;
  }/*}}}*/  
	
	function sub_report_index($base)/*{{{*/
	{
		$tpl = $base->_get_tpl("top_menu_sub2.html");
    $tpl->defineDynamicBlock('lst');
    $menus = array(
       /* $base->getLang('By type of Concern') => '?mod=crm_report_index&cmd=crm_type_report&' . MYSID,
        $base->getLang('Daftar Pasien Perjanjian Rawat Jalan') => '?mod=patient_perjanjian&is_inpatient=f&' . MYSID,
        $base->getLang(' Daftar Pasien Perjanjian Rawat Inap') => '?mod=patient_perjanjian&is_inpatient=t&' . MYSID,*/
		
        );
    foreach ($menus as $k=>$v)
    {
      $tpl->assignDynamic('lst',array(
        'AHREF' => $v,
        'TITLE' => $k));
      $tpl->parseConcatDynamic('lst');
    }
  	$this->tpl =& $tpl;	
	}/*}}}*/

  function sub_menu_setup($base)/*{{{*/
  	{
		$tpl = $base->_get_tpl("crm.menu_setup.html");
		$tpl->defineDynamicBlock('lst');
    
		$menus = array(
			$base->getLang('Concern Category') => 'index.php?mod=crm.autogen&cmd=list&tblname=concern_type_detail&' . MYSID,
			$base->getLang('Concern Type')		 => 'index.php?mod=crm.autogen&cmd=list&tblname=concern_type&' . MYSID,			
			$base->getLang('Event')						 => 'index.php?mod=crm.autogen&cmd=list&tblname=event&' . MYSID,
			$base->getLang('SMS Message')						 => 'index.php?mod=crm.autogen&cmd=list&tblname=sms_msg&' . MYSID,						
		);

		foreach ($menus as $k=>$v){
			$tpl->assignDynamic('lst',array(
                    		'AHREF' => $v,
                    		'TITLE' => $k
                	));
			$tpl->parseConcatDynamic('lst');
		}          
		$this->tpl =& $tpl;
	}/*}}}*/
  	
  	function sub_crm_list($base)/*{{{*/
  	{
  		//$base->db->debug = true;
  		$tpl = $base->_get_tpl('crm.reminder.html');
  		// close by icep, 15-05-12, supaya di pengingat harian pasien perjanjian nila $date2 nya ='', sehingga di alihkan ke query default [tanggal+1 hari berikutnya]
  		$month = $this->get_var('month',date("m"));
    	$year  = $this->get_var('year',date("Y"));
    	$day   = $this->get_var('day',date("d"));
        /*
        $month = $this->get_var('month','');
    	$year  = $this->get_var('year','');
    	$day   = $this->get_var('day','');*/
		
		switch($month)
		{
			case 1  : $mth2 = "Januari";   break;
			case 2  : $mth2 = "Febuari";  break;
			case 3  : $mth2 = "Maret"; break;
			case 4  : $mth2 = "April";  break;
			case 5  : $mth2 = "Mei";   break;
			case 6  : $mth2 = "Juni";  break;
			case 7  : $mth2 = "Juli"; break;
			case 8  : $mth2 = "Agustus";break;
			case 9  : $mth2 = "September";  break;
			case 10 : $mth2 = "Oktober";   break;
			case 11 : $mth2 = "November";  break;
			case 12 : $mth2 = "Desember"; break;								
		} 
		if(($month<10) && (strlen($month)==1))
			$month="0".$month;
			
	    //$dp = new DateParse;
  		if($day!="" && $month!="" && $year!="" ){  			
  			$date = "&date=".$year."-".$month."-".$day;  		
  			$date3 = "&day=$day&month=$month&year=$year";  		
  			$date2 = $year."-".$month."-".$day;  		
  		}
  		else{
  			$date2 = "";
  			$date = "";
  		}   
			
  		$tpl->assign(array(
  			'SID' => MYSID,
  			'DATE' => $date,
  			'DATE3' => $date3,
  			'REMINDER_OF_THE_DAY' 	=> strtoupper($base->getLang('Pengingat Harian')),
  			'Birthday_Reminder'  	=> $base->getLang('Pengingat Hari Jadi'),
  			'Appointment_Patient'   => $base->getLang('Perjanjian Pasien'),
  			'UPCOMING_EVENTS'   	=> $base->getLang('Acara yang akan datang'),
  			'INFORMATION_TITLE'   	=> $base->getLang('Informasi'),
  			'CALENDAR_TITLE'   	    => $base->getLang('Kalender'),
			'NAMA_BLN'   	        => $mth2,
			'TAHUN'   	            => $year,
  			
  		));
  		//cek icep
  		$tpl->assign('REMINDER_REGISTRATION', $this->_reminder_registration($base,$date2), 'template');          	
  		$tpl->assign('REMINDER_BIRTH_DATE', $this->_reminder_birth_date($base,$date2), 'template');          	
         	$tpl->assign('CALENDAR', $this->_home_calender($base));
         	$tpl->assign('TODAY_DOCTOR_SCHEDULE', $this->_today_doctor_schedule($base,$date2), 'template');
         	$tpl->assign('EVENT', $this->_event($base), 'template');
         	$tpl->assign('INFORMATION', $this->_information($base), 'template');
            	
	    	$this->tpl = $tpl;	    		
	}/*}}}*/
  	
  	function time2date($base,$time)/*{{{*/
  	{
  		$wkt = explode(" ", $time);
	    	$tgl = $wkt[0];	    		    		    		    	
	    	return $tgl;
  	}/*}}}*/

    function time2hours($base,$time)/*{{{*/
  	{
  		$wkt = explode(" ", $time);	    	
	    	$jam = $wkt[1];	    		    		    	
	    	return $jam;
  	}/*}}}*/

    function time2second($base,$time)/*{{{*/
  	{
  		$wkt = explode(" ", $time);
	    	$tgl = $wkt[0];
	    	$jam = $wkt[1];
	    	
	    	$pecah_jam = explode(":", $jam);
	    	$h = $pecah_jam[0]*3600;
	    	$m = $pecah_jam[1]*60;
	    	$s = $pecah_jam[2];
	    	$total_s = $h+$m+$s;
	    	
	    	return $total_s;
  	}/*}}}*/
  	
  function upperCaseField($array_of_data)/*{{{*/
	{
		$good_data = array();
		if (!empty($array_of_data)) {
			foreach($array_of_data as $row => $data_item) {
				foreach($data_item as $key => $data) {
					$ukey = strtoupper($key);
					$good_data[$row][$ukey] = $data;
				}
			}
		}
		return $good_data;
		
	}/*}}}*/
  	
    //last modify by icep 15-05-12
  	function _reminder_registration($base, $date2="")/*{{{*/
  	{	
  		$tpl = $base->_get_tpl("crm.reminder_registration.html");  		
  		$tpl->defineDynamicBlock('row');	    	
        //add icep 16-05-12
        $tgl = split('-',$date2);
        //$x = $tgl[0]."-".$tgl[1]."-".$tgl[2];echo $x;
        $y = $tgl[0];
        $m = $tgl[1];
        $d = $tgl[2];
        //end
  		$tpl->assign(array(
  			'DATE'     => $base->getLang('Tanggal'),
  			'HOUR'     => $base->getLang('Jam'),
  			'PATIENT_NAME' => $base->getLang('nama pasien'),
  			'DOCTOR'   => $base->getLang('Dokter'),
            //add icep
            'Send SMS' => $base->getLang('Send SMS'),
            'd'        => $d,
            'm'        => $m,
            'y'        => $y, 
            'dd'       => $d,
            'mm'       => $d,
            'yy'       => $d,
            'SID'      => MYSID
  		));
	    //$base->db->debug = true;
        
	    if($date2!=""){	
	    	  /*
			$sqlxxx = "SELECT 	to_char(tgl_janji,'DD Mon YYYY') as tgl,
		    			to_char(tgl_janji,'HH24:MI') AS jam,
		    			perjanjian.nama,
		    			person.name_real AS doctor_name,
		    			person.pid AS doctor_id
		    		FROM perjanjian
		    		INNER JOIN person ON person.pid = perjanjian.doctor_id
		    		WHERE date(perjanjian.tgl_janji)='$date2'
				ORDER BY perjanjian.tgl_janji";	*/
             $sql = "SELECT 	to_char(tgl_janji,'DD Mon YYYY') as tgl,
		    			to_char(tgl_janji,'HH24:MI') AS jam,
		    			perjanjian.nama,
                        perjanjian.pid,
		    			person.name_real AS doctor_name,
		    			person.pid AS doctor_id,
                        --icep
                        (CASE WHEN perjanjian.pid!='0' AND (perjanjian.telp='' OR perjanjian.telp IS NULL) THEN 
                            (SELECT mobile_nr FROM person a WHERE a.pid=perjanjian.pid)
                    	ELSE perjanjian.telp END)AS nope
		    		FROM perjanjian
		    		INNER JOIN person ON person.pid = perjanjian.doctor_id
		    		WHERE date(perjanjian.tgl_janji)='$date2'
				ORDER BY perjanjian.tgl_janji";									
				// AND date_part('hours',perjanjian.tgl_janji) >= date_part('hour',now())
				// AND date_part('minutes',perjanjian.tgl_janji)< date_part('minutes',perjanjian.tgl_janji)+15 
		}else{
	    	/*$sql = "SELECT to_char(tgl_janji,'DD Mon YYYY') as tgl,
	    			to_char(tgl_janji,'HH24:MI') AS jam,
	    			perjanjian.nama,
	    			person.name_real	
	    		FROM perjanjian
	    		INNER JOIN person ON person.pid = perjanjian.doctor_id
	    		WHERE date(perjanjian.tgl_janji) = date(now())	    		
			AND date_part('hours',perjanjian.tgl_janji) >= date_part('hour',now())
			AND date_part('minutes',perjanjian.tgl_janji)< date_part('minutes',perjanjian.tgl_janji)+15 	    		
			ORDER BY perjanjian.tgl_janji";	    		
		*/
			//B : icep
            $n = 0;// 1 hari berikutnya
            $nextN = mktime(0, 0, 0, date("m"), date("d") + $n, date("Y"));
            $now   = date("Y-m-d", $nextN);// tanggal setelah 1 hari berikutnya
            //E : icep
            $sql = "SELECT 	to_char(perjanjian.tgl_janji,'DD Mon YYYY') as tgl,
	    			to_char(perjanjian.tgl_janji,'HH24:MI') AS jam,
	    			perjanjian.nama,	    			
	    			perjanjian.pid,
	    			person.name_real AS doctor_name,
                    --icep
                    (CASE WHEN perjanjian.pid!='0' AND (perjanjian.telp='' OR perjanjian.telp IS NULL) THEN 
                        (SELECT mobile_nr FROM person a WHERE a.pid=perjanjian.pid)
                    	ELSE perjanjian.telp END)AS nope,
	    			person.pid AS doctor_id
	    		FROM perjanjian
	    		INNER JOIN person ON person.pid = perjanjian.doctor_id	    		
	    		WHERE date(perjanjian.tgl_janji) = '$now' AND person.pid < 0 	
			ORDER BY perjanjian.tgl_janji";	    		
		}
   //echo "<pre>$sql</pre>"; 
	    	$navbar = new TeraNavBar($base);
        	$res = $navbar->Execute($sql, $base->kcfg['maxnum2'], $base->kcfg['maxnum2']);
        	$links = $navbar->getLinks('all', 'on');
        	$nav = '';
	    	$class=="odd";
	    	if (!$res->EOF) {
			foreach ($links as $link) {
	                	$nav .= $link . '&nbsp;&nbsp;';
	        	}	
	        	
	        	$no = 1 + ($base->kcfg['maxnum2'] * ((int)$this->get_var('row', 0)));
		    	while(!$res->EOF){		  
				//$base->db->debug = true;
		    		if($res->fields['pid']==""){
		    			$sql = "SELECT name_real,pid FROM person WHERE 1=2";
		    			$res_chk = $base->dbQuery($sql);
		    		}else{
		    			$id=$res->fields['pid'];
		    			$sql = "SELECT name_real,pid FROM person WHERE pid=$id";
		    			$res_chk = $base->dbQuery($sql);
		    		}
		    		$namanya = $res_chk->fields['name_real'];
					
					if($res->fields['pid']==0){
		    			$namanya = $res->fields['nama'];
		    		}
					
		    		//if($res_chk->fields['pid']!="")
                    if($res_chk->fields['pid']!="0")//edit by icep
		    			$linkss = "<a href='?mod=crm&cmd=patient_search_result&pid=".$res_chk->fields['pid']."&".MYSID."' >".$namanya."</a>";
		    		else
		    			//$linkss = "<font color=\"red\" >Not registered Patient for </font>".$res->fields['nama'] ;
		    			$linkss = "<font color=\"red\" >".$res->fields['nama']."</font>" ;
		    		//add icep
                    if(str_replace('-','',$res->fields['nope'])=='')
            			  {
            			    //$vopt="<input type=\"checkbox\" name=\"pilih\" value=\"checkbox\" disabled=\"disabled\"/>";	
            			    $vopt="";	
            			  }
                          else
                          {
                            $vopt="<input type=\"checkbox\" name=\"pilih_janji[]\" id=\"pilih_janji[]\" value=\"".$rs->fields['pid']."\"  onclick=\"checkAllFields_janji(2);\" />";
                          }	
    		    	$tpl->assignDynamic('row',array(
			    				'DATE' 		=> $res->fields['tgl'],
			    				'HOUR' 		=> $res->fields['jam'],
			    				'PATIENT_NAME' 	=> $linkss,
			    				'DOCTOR' 	=> $res->fields['doctor_name'],    			
			    				'CLASS'         => $class,
                                //add icep
                                'INPUT_HIDDEN'  => "<input type=\"hidden\" name=\"nohp[".$rs->fields['pid']."]\" id=\"nohp[".$rs->fields['pid']."]\" value=\"".$res->fields['nope']."\" />",
			    				'VOPT'         => $vopt,
                                'SID'           => MYSID
			    			));			    			
			    			
			    	if($class=="odd")
		    			$class = "even";
		    		elseif($class=="even")
		    			$class = "odd";	
	    			$tpl->parseConcatDynamic('row');	  				    				    	
		                $res->moveNext();
		                $no++;		
		        }			    
		} 
		else {
            		$tpl->assign('row', '');
            	}
            	$tpl->assign('PREVNEXT', $nav);
            	return $tpl;
            	//$this->tpl = $tpl;
	}/*}}}*/
  	
  		//************************** REMINDER BIRTH DATE *****************************
      //****************************************************************************            	
    
  	function _reminder_birth_date($base, $date2='')/*{{{*/
  	{
     	$tpl = $base->_get_tpl("crm.reminder_birth_date.html");
  		$tpl->defineDynamicBlock('row2');
  		$tpl->assign(array(
  			'DATE' => $base->getLang('Tanggal'),  			
  			'PATIENT_NAME' => $base->getLang('nama pasien'),
  			'PHONE' => $base->getLang('Telepon'),
  			'MOBILE' => $base->getLang('No Hp'),
  			'STATUS' => $base->getLang('Sms')
  		));
  		if($date2!=""){  		
  			//$date3 = $this->convertDateToDB($date2);
		    $tanggal = $date2;	
  			$sql = "SELECT 	to_char(date_birth,'DD Mon YYYY') as date,
	    			      name_real,
	    			      mobile_nr,
                  pid,
	    			      ph_nr,
                  (SELECT COUNT(z.pid) FROM send_sms z WHERE z.pid=person.pid AND DATE_PART('year',z.tanggal)=DATE_PART('year',DATE('$date2'))
                   AND z.sms_type='1') AS status
	    		      FROM person
	    		      WHERE
	    		        date_part('day',date_birth) = date_part('day',date('$date2'))
			            AND date_part('month',date_birth) = date_part('month',date('$date2'))
	    		        AND pid > 0
	    		        AND pid NOT IN (SELECT pid FROM regpatient WHERE dead_time IS NOT NULL GROUP BY pid)
			          ORDER BY name_real";	    		
  		}
  		else{
        $tanggal = date('Y-m-d');
        $sql = "SELECT 	to_char(date_birth,'DD Mon YYYY') as date,
	    			      name_real,
	    			      mobile_nr,
	    			      pid,
	    			      ph_nr,
                  (SELECT COUNT(z.pid) FROM send_sms z WHERE z.pid=person.pid AND DATE_PART('year',z.tanggal)=DATE_PART('year',NOW())
                    AND z.sms_type='1') AS status
		    		    FROM person
		    		    WHERE
				          date_part('day',date_birth) = date_part('day',now())
				          AND date_part('month',date_birth) = date_part('month',now())
				          AND pid > 0
				          AND pid NOT IN (SELECT pid FROM regpatient WHERE dead_time IS NOT NULL GROUP BY pid)
				        ORDER BY name_real";	    		
		  }
          
          //echo "<pre>".$sql."</pre>";
		  $rs = $base->dbQuery($sql);
          $tpl->assign('VDATE',$tanggal);
          $class=="odd";
          if (!$rs->EOF) 
          {
		    while(!$rs->EOF)
            {	
    		    		//echo'<pre>';	 
    		    		//print_r($rs->fields);   		
    		    		//echo'</pre>';	 
			  if(str_replace('-','',$rs->fields['mobile_nr'])=='')
			  {
			    //$vopt="<input type=\"checkbox\" name=\"pilih\" value=\"checkbox\" disabled=\"disabled\"/>";	
			    $vopt="";	
			  }
              else
              {
                $vopt="<input type=\"checkbox\" name=\"pilih[]\" id=\"pilih[]\" value=\"".$rs->fields['pid']."\"  onclick=\"checkAllFields(2);\" />";
              }
              if($rs->fields['status']>0)
              {
                $status="SENT";
              }
              else
              {
                $status="-";
              }
    		    		$tpl->assignDynamic('row2',array(
    			    				'DATE' 		=> $rs->fields['date'],
    			    				'PATIENT_NAME' 	=> "<a href='?mod=crm&cmd=patient_search_result&pid=".$rs->fields['pid']."&".MYSID."' >".$rs->fields['name_real']."</a>",
    			    				'VPHONE' 	=> $rs->fields['ph_nr'],
    			    				'VMOBILE' 	=> $rs->fields['mobile_nr'],
    			    				'CLASS'         => $class,
    			    				'VOPT'         => $vopt,
    			    				'VPID'         => $rs->fields['pid'],
    			    				'VSTATUS'         => $status,
                      'INPUT_HIDDEN'  => "<input type=\"hidden\" name=\"nohp[".$rs->fields['pid']."]\" id=\"nohp[".$rs->fields['pid']."]\" value=\"".$rs->fields['mobile_nr']."\" />",
    			    				'SID'           => MYSID
    			    			));
    			    	if($class=="odd")
    		    			$class = "even";
    		    		elseif($class=="even")
    		    			$class = "odd";			    			
    	    			$tpl->parseConcatDynamic('row2');	  				    				    	
    		        $rs->moveNext();
    		    }			    
		  } 
          else 
          {
        	  $tpl->assign('row2', '');
          }
     	return $tpl;
  	}/*}}}*/


    //==========================Begin Ridwan==============================
    
    
    // Update 15 April 2014
    
    function _home_calender($base)/*{{{*/
	{
	    $month = $this->get_var('month',date("m"));
    	$year  = $this->get_var('year',date("Y"));
    	$day   = $this->get_var('day',date("d"));
	    $waktu = mktime(0,0,0,$month,$day,$year);
		loadClass('modules.calendar');
		return calendar::calendar_display($base,'mod=crm_home&cmd=',$waktu);
	}/*}}}*/

  	function _home_calender_15April2014($base)/*{{{*/
	{
	    $month = $this->get_var('month',date("m"));
    	$year  = $this->get_var('year',date("Y"));
    	$day   = $this->get_var('day',date("d"));
	    $waktu = mktime(0,0,0,$month,$day,$year);
		loadClass('modules.calendar');
		return calendar::calendar_display($base,'mod=crm&cmd=',$waktu);
	}/*}}}*/	
	
//==========================Begin Ridwan==============================
    
    
    // Update 15 Agustus 2016
    	
	function _today_doctor_schedule($base, $date2='')/*{{{*/
	{	
		//$base->db->debug = true;
		$tpl = $base->_get_tpl("crm.today_doctor_schedule.html");  		
  		$tpl->defineDynamicBlock('row3');	    	
  		$tpl->assign(array(
  			'TIME' => $base->getLang('Jam Masuk'),
  			'DOCTOR' => $base->getLang('Dokter'),
  			'DOCTOR_SCHEDULE' => $base->getLang('Jadwal Dokter'),
  			'POLYCLINIC'  => $base->getLang('Poliklinik'),
  			'ROOM'  => $base->getLang('Ruang')  			
  		));	    	
  		$tm = explode("-",$date2);
  		$day = $tm[2];
  		$month = $tm[1];
  		$year = $tm[0];
		//echo $date2;
  		if($date2!=""){
  			$tpl->assign('DATE',$date2);  		
  			$week =date('w',mktime(0,0,0,$month,$day,$year));
  			$d = $day;
  			$m = $month;
  			$y = $year;
  		}else{
  			$date6  = date('d-m-Y');  		  		  			  			
  			$week =date('w'); 
  			$d = date('d');
  			$m = date('m');
  			$y = date('Y');  			
  		}
        //B : by icep 16/05/12
        $did = $this->get_var('did', -1);
        $dok = $this->get_var('dok');
        $waktu = $this->get_var('waktu');
        $day = $this->get_var('day');
        $month = $this->get_var('month');
        $year = $this->get_var('year');
        $adddate = "&waktu=$waktu&day=$day&month=$month&year=$year";
        $rnd = rand(1,10000);
        $chk = $this->get_var('chk');

  		$onclick = " onChange=\"window.location.replace('?mod=crm_home&cmd=_today_doctor_schedule&rnd={$rnd}{$adddate}&did='+ this.options[this.selectedIndex].value +'&dok={$dok}&chk={$chk}&".MYSID."');message('Please Wait...');\"";
        $sqd = "SELECT * 
    						FROM
    							 ((SELECT '--".$base->getLang('Pilih Departemen')."--' as name_formal,-1 as did,1 as vall) 
    							 UNION 
    							 (SELECT name_formal,did, 0 as vall FROM department where is_dept_list IN ('2','3') AND  is_del = FALSE AND is_inactive = FALSE)) a
    						ORDER BY vall DESC, name_formal ASC";
        $rd = $base->dbQuery($sqd);
        $dept = $rd->getMenu2('did',$did,false,0,0,"class=\"textbox\" $onclick");
        $tpl->assign('VDEPT',$dept);


        $onclick_dok = " onChange=\"window.location.replace('?mod=crm_home&cmd=_today_doctor_schedule&rnd={$rnd}{$adddate}&dok='+ this.options[this.selectedIndex].value +'&did={$did}&chk={$chk}&".MYSID."');message('Please Wait...');\"";
        $sqdok = "SELECT * 
    						FROM
    							 ((SELECT '--".$base->getLang('Pilih Dokter')."--' as name_formal,0 as pid,1 as vall) 
    							 UNION 
    							 (SELECT nama,pid, 0 as vall FROM list_dokter where is_discharged IS FALSE AND is_dead IS FALSE)) a
    						ORDER BY vall DESC, name_formal ASC";
        $rdok = $base->dbQuery($sqdok);
        $vdok = $rdok->getMenu2('dok',$dok,false,0,0,"class=\"textbox\" $onclick_dok");
        $tpl->assign('VDOK',$vdok);

        if($chk){$checked="checked";}
        $vchktgl = "<input type='checkbox' name='abaikan' id='abaikan' onclick='abaikan_tgl()' value='1' $checked></input> Abaikan Tanggal";
        $tpl->assign('CHECKTGL',$vchktgl);
        $tpl->assign('VAL_DID',$did);
        $tpl->assign('VAL_DOK',$dok);
        $tpl->assign('VAL_CHK',$chk);
        $tpl->assign('RND',$rnd);
        $tpl->assign('ADDDATE',$adddate);
        

        if ($did!=''){
            if($did!=-1){
                $addDid = " AND department.did=".$did;
            }else{
                $addDid = " ";
            }
        }
        
        if($dok!='' AND $dok!='0'){
            $addDok = " AND person.pid=".$dok;
        }else{
            $addDok = " ";
        }
        
        if($chk==''){
        	$addWeek = " AND doctor_schedule.weekday=$week";
        }

        //E : by icep 16/05/12
	    $sql = "SELECT 	doctor_schedule.start_hour,
	    			doctor_schedule.end_hour,
	    			doctor_schedule.start_minute,
	    			doctor_schedule.end_minute,
	    			doctor_schedule.daily_room,
	    			person.name_real,
	    			person.name_real,
	    			department.name_short,
	    			department.name_formal,
				person.pid,
	    			(SELECT --COALESCE(aa.dsid_change::text,'0')||':'||COALESCE(aa.pid_change,'0') AS mychange
	    					'<b>' || aa.alasan_cuti || '</b>' || ' ' || ( CASE WHEN pid_change = 0 THEN ' <br>Dokter Pengganti (Semua Dokter Dengan Departemen Yang Sama)' ELSE '<br>' || p.name_real END ) AS mychange
			          FROM   doctor_unschedule aa
			          LEFT JOIN person p ON (aa.pid_change = p.pid)
			          WHERE  aa.pid=person.pid
			               AND DATE_PART('hour',aa.mulai)::int <= doctor_schedule.start_hour::int
			               AND DATE_PART('hour',aa.akhir)::int >= doctor_schedule.start_hour::int
			               AND DATE('".str_pad($d,2,'0',STR_PAD_LEFT)."-".str_pad($m,2,'0',STR_PAD_LEFT)."-".$y."') BETWEEN DATE(aa.mulai) AND DATE(aa.akhir)
			          LIMIT 1) AS mychange
	    		FROM doctor_schedule
	    		INNER JOIN person ON person.pid = doctor_schedule.pid
	    		INNER JOIN department ON department.did = doctor_schedule.did
	    		WHERE person.pid < 0 
	    		$addWeek
                $addDid $addDok
                GROUP BY doctor_schedule.start_hour,
	    			doctor_schedule.end_hour,
	    			doctor_schedule.start_minute,
	    			doctor_schedule.end_minute,
	    			doctor_schedule.daily_room,
	    			person.name_real,
	    			person.name_real,
	    			department.name_short,
	    			department.name_formal,
	    			person.pid, department.did
			ORDER BY department.did,doctor_schedule.start_hour
		";	    		
		$dp = new dateparse;
		$tanggalnya = $y.'-'.$m.'-'.$d; 
		$datenya = $dp->isodate2stringina($tanggalnya);
		
		$tpl->assign('DATE',$datenya);				
		$rs_t = $base->dbQuery($sql);
	    	$class="odd";
	    	if (!$rs_t->EOF) {			
		    	while(!$rs_t->EOF){			    		
		    		$jam1 = date("H:i", mktime($rs_t->fields['start_hour'],$rs_t->fields['start_minute'],0,$m,$d,$y));
		    		$jam2 = date("H:i", mktime($rs_t->fields['end_hour'],$rs_t->fields['end_minute'],0,$m,$d,$y));		    		
		    		$tpl->assignDynamic('row3',array(
			    				'DOCTOR' 	=> $rs_t->fields['name_real'],
			    				'TIME' 		=> $jam1.' - '. $jam2,
			    				'ROOM' 		=> $rs_t->fields['daily_room'],
			    				'POLICLINIC' 	=> $rs_t->fields['name_short'],
			    				'CLASS' 	=> $class,
							'PID' 	=> $rs_t->fields['pid'],
			    				'VKETERANGAN' 	=> $rs_t->fields['mychange'],
			    				'SID'           => MYSID
			    			));	
			    	if($class=="odd")
		    			$class = "even";
		    		elseif($class=="even")
		    			$class = "odd";	
		    			    			
	    			$tpl->parseConcatDynamic('row3');	  				    				    	
		                $rs_t->moveNext();		
		        }			    
		} 
		else {
            		$tpl->assign('row3', '');
            	}
            	return $tpl;
            	//$this->tpl  = $tpl;
	}/*}}}*/

	//Pop Up detail jadwal dokter 
	function sub_detail_jadwal_dokter($base)/*{{{*/
	{
		$pid = $this->get_var('pid');
		$tpl = $base->_get_tpl("detail_jadwal_dokter.html");
		$sql = "SELECT * FROM doctor_schedule WHERE pid = ".$pid." ";
		$rs = $base->dbQuery($sql);
		$isi = "";
		$heade = "";
		for($x=1;$x<=7;$x++){$check[$x]=0;}
		while(!$rs->EOF)
		{
			if($rs->fields['weekday'] == 1){
				$check[1] = $base->dbGetOne("SELECT count(weekday) FROM doctor_schedule WHERE pid = ".$pid." AND weekday = ".$rs->fields['weekday']."");
				$jam[1] .= "<td>".date("H:i", mktime($rs->fields['start_hour'],$rs->fields['start_minute'],0,0,0,0))." s/d ".date("H:i", mktime($rs->fields['end_hour'],$rs->fields['end_minute'],0,0,0,0))."</td>";
			}
			if($rs->fields['weekday'] == 2){
				$check[2] = $base->dbGetOne("SELECT count(weekday) FROM doctor_schedule WHERE pid = ".$pid." AND weekday = ".$rs->fields['weekday']."");
				$jam[2] .= "<td>".date("H:i", mktime($rs->fields['start_hour'],$rs->fields['start_minute'],0,0,0,0))." s/d ".date("H:i", mktime($rs->fields['end_hour'],$rs->fields['end_minute'],0,0,0,0))."</td>";
			}
			if($rs->fields['weekday'] == 3){
				$check[3] = $base->dbGetOne("SELECT count(weekday) FROM doctor_schedule WHERE pid = ".$pid." AND weekday = ".$rs->fields['weekday']."");
				$jam[3] .= "<td>".date("H:i", mktime($rs->fields['start_hour'],$rs->fields['start_minute'],0,0,0,0))." s/d ".date("H:i", mktime($rs->fields['end_hour'],$rs->fields['end_minute'],0,0,0,0))."</td>";
			}
			if($rs->fields['weekday'] == 4){
				$check[4] = $base->dbGetOne("SELECT count(weekday) FROM doctor_schedule WHERE pid = ".$pid." AND weekday = ".$rs->fields['weekday']."");
				$jam[4] .= "<td>".date("H:i", mktime($rs->fields['start_hour'],$rs->fields['start_minute'],0,0,0,0))." s/d ".date("H:i", mktime($rs->fields['end_hour'],$rs->fields['end_minute'],0,0,0,0))."</td>";
			}
			if($rs->fields['weekday'] == 5){
				$check[5] = $base->dbGetOne("SELECT count(weekday) FROM doctor_schedule WHERE pid = ".$pid." AND weekday = ".$rs->fields['weekday']."");
				$jam[5] .= "<td>".date("H:i", mktime($rs->fields['start_hour'],$rs->fields['start_minute'],0,0,0,0))." s/d ".date("H:i", mktime($rs->fields['end_hour'],$rs->fields['end_minute'],0,0,0,0))."</td>";
			}
			if($rs->fields['weekday'] == 6){
				$check[6] = $base->dbGetOne("SELECT count(weekday) FROM doctor_schedule WHERE pid = ".$pid." AND weekday = ".$rs->fields['weekday']."");
				$jam[6] .= "<td>".date("H:i", mktime($rs->fields['start_hour'],$rs->fields['start_minute'],0,0,0,0))." s/d ".date("H:i", mktime($rs->fields['end_hour'],$rs->fields['end_minute'],0,0,0,0))."</td>";
			}
			if($rs->fields['weekday'] == 7){
				$check[7] = $base->dbGetOne("SELECT count(weekday) FROM doctor_schedule WHERE pid = ".$pid." AND weekday = ".$rs->fields['weekday']."");
				$jam[7] .= "<td>".date("H:i", mktime($rs->fields['start_hour'],$rs->fields['start_minute'],0,0,0,0))." s/d ".date("H:i", mktime($rs->fields['end_hour'],$rs->fields['end_minute'],0,0,0,0))."</td>";
			}
			$rs->movenext();
		}
		$th = "";
		for($x=1;$x<=max($check);$x++){
			$th .= "<th>Jam Praktek ".$x."</th>";
		}
		max($check);

		$isi .= "<tr>
					<td class='label'>1</td>
					<td class='label'>Senin</td>
					".$jam[1]."
				</tr>
				<tr>
					<td class='label'>2</td>
					<td class='label'>Selasa</td>
					".$jam[2]."
				</tr>
				<tr>
					<td class='label'>3</td>
					<td class='label'>Rabu</td>
					".$jam[3]."
				</tr>
				<tr>
					<td class='label'>4</td>
					<td class='label'>Kamis</td>
					".$jam[4]."
				</tr>
				<tr>
					<td class='label'>5</td>
					<td class='label'>Jum'at</td>
					".$jam[5]."
				</tr>
				<tr>
					<td class='label'>6</td>
					<td class='label'>Sabtu</td>
					".$jam[6]."
				</tr>
				<tr>
					<td class='label'>7</td>
					<td class='label'>Minggu</td>
					".$jam[7]."
				</tr>";

		$header .= "<tr>
			<th width='3%'>No</th>
			<th width='100px'>Hari</th>
			$th
		</tr>";

		$tpl->assign(array(
			'ISI'			=> $isi,
			'HEADER'		=> $header,
			'cols'			=> 2 + max($check),
		));

		$this->tpl = $tpl;
	}/*}}}*/

	function _today_doctor_schedule_old($base, $date2='')/*{{{*/
	{	
		//$base->db->debug = true;
		$tpl = $base->_get_tpl("crm.today_doctor_schedule.html");  		
  		$tpl->defineDynamicBlock('row3');	    	
  		$tpl->assign(array(
  			'TIME' => $base->getLang('Jam Masuk'),
  			'DOCTOR' => $base->getLang('Dokter'),
  			'DOCTOR_SCHEDULE' => $base->getLang('Jadwal Dokter'),
  			'POLYCLINIC'  => $base->getLang('Poliklinik'),
  			'ROOM'  => $base->getLang('Ruang')  			
  		));	    	
  		$tm = explode("-",$date2);
  		$day = $tm[2];
  		$month = $tm[1];
  		$year = $tm[0];
		//echo $date2;
  		if($date2!=""){
  			$tpl->assign('DATE',$date2);  		
  			$week =date('w',mktime(0,0,0,$month,$day,$year));
  			$d = $day;
  			$m = $month;
  			$y = $year;
  		}else{
  			$date6  = date('d-m-Y');  		  		  			  			
  			$week =date('w'); 
  			$d = date('d');
  			$m = date('m');
  			$y = date('Y');  			
  		}
        //B : by icep 16/05/12
        $did = $this->get_var('did', -1);
        $waktu = $this->get_var('waktu');
        $day = $this->get_var('day');
        $month = $this->get_var('month');
        $year = $this->get_var('year');
        $adddate = "&waktu=$waktu&day=$day&month=$month&year=$year";
        $rnd = rand(1,10000);
        
  		$onclick = " onChange=\"window.location.replace('?mod=crm_home&cmd=_today_doctor_schedule&rnd={$rnd}{$adddate}&did='+ this.options[this.selectedIndex].value +'&".MYSID."');message('Please Wait...');\"";
        $sqd = "SELECT * 
    						FROM
    							 ((SELECT '--".$base->getLang('Pilih Departemen')."--' as name_formal,-1 as did,1 as vall) 
    							 UNION 
    							 (SELECT name_formal,did, 0 as vall FROM department where is_dept_list IN ('2','3') AND  is_del = FALSE AND is_inactive = FALSE)) a
    						ORDER BY vall DESC, name_formal ASC";
        $rd = $base->dbQuery($sqd);
        $dept = $rd->getMenu2('did',$did,false,0,0,"class=\"textbox\" $onclick");
        $tpl->assign('VDEPT',$dept);
        if ($did!=''){
            if($did!=-1){
                $addDid = " AND department.did=".$did;
            }else{
                $addDid = " ";
            }
        }
        //E : by icep 16/05/12
	    $sql = "SELECT 	doctor_schedule.start_hour,
	    			doctor_schedule.end_hour,
	    			doctor_schedule.start_minute,
	    			doctor_schedule.end_minute,
	    			doctor_schedule.daily_room,
	    			person.name_real,
	    			person.name_real,
	    			department.name_short,
	    			department.name_formal
	    			
	    		FROM doctor_schedule
	    		INNER JOIN person ON person.pid = doctor_schedule.pid
	    		INNER JOIN department ON department.did = doctor_schedule.did
	    		WHERE person.pid < 0 
	    		AND doctor_schedule.weekday=$week
                $addDid
			ORDER BY department.did,doctor_schedule.start_hour
		";	    		
		$dp = new dateparse;
		$tanggalnya = $y.'-'.$m.'-'.$d; 
		$datenya = $dp->isodate2stringina($tanggalnya);
		
		$tpl->assign('DATE',$datenya);				
		$rs_t = $base->dbQuery($sql);
	    	$class="odd";
	    	if (!$rs_t->EOF) {			
		    	while(!$rs_t->EOF){			    		
		    		$jam1 = date("H:i", mktime($rs_t->fields['start_hour'],$rs_t->fields['start_minute'],0,$m,$d,$y));
		    		$jam2 = date("H:i", mktime($rs_t->fields['end_hour'],$rs_t->fields['end_minute'],0,$m,$d,$y));		    		
		    		$tpl->assignDynamic('row3',array(
			    				'DOCTOR' 	=> $rs_t->fields['name_real'],
			    				'TIME' 		=> $jam1.' - '. $jam2,
			    				'ROOM' 		=> $rs_t->fields['daily_room'],
			    				'POLICLINIC' 	=> $rs_t->fields['name_short'],
			    				'CLASS' 	=> $class,
			    				'SID'           => MYSID
			    			));	
			    	if($class=="odd")
		    			$class = "even";
		    		elseif($class=="even")
		    			$class = "odd";	
		    			    			
	    			$tpl->parseConcatDynamic('row3');	  				    				    	
		                $rs_t->moveNext();		
		        }			    
		} 
		else {
            		$tpl->assign('row3', '');
            	}
            	return $tpl;
            	//$this->tpl  = $tpl;
	}/*}}}*/
	//==========================================================================

	function _today_doctor_schedule_15April2014($base, $date2='')/*{{{*/
	{	
		//$base->db->debug = true;
		$tpl = $base->_get_tpl("crm.today_doctor_schedule.html");  		
  		$tpl->defineDynamicBlock('row3');	    	
  		$tpl->assign(array(
  			'TIME' => $base->getLang('Jam Masuk'),
  			'DOCTOR' => $base->getLang('Dokter'),
  			'DOCTOR_SCHEDULE' => $base->getLang('Jadwal Dokter'),
  			'POLYCLINIC'  => $base->getLang('Poliklinik'),
  			'ROOM'  => $base->getLang('Ruang')  			
  		));	    	
  		$tm = explode("-",$date2);
  		$day = $tm[2];
  		$month = $tm[1];
  		$year = $tm[0];
		//echo $date2;
  		if($date2!=""){
  			$tpl->assign('DATE',$date2);  		
  			$week =date('w',mktime(0,0,0,$month,$day,$year));
  			$d = $day;
  			$m = $month;
  			$y = $year;
  		}else{
  			$date6  = date('d-m-Y');  		  		  			  			
  			$week =date('w'); 
  			$d = date('d');
  			$m = date('m');
  			$y = date('Y');  			
  		}
        //B : by icep 16/05/12
        $did = $this->get_var('did', -1);
        $waktu = $this->get_var('waktu');
        $day = $this->get_var('day');
        $month = $this->get_var('month');
        $year = $this->get_var('year');
        $adddate = "&waktu=$waktu&day=$day&month=$month&year=$year";
        $rnd = rand(1,10000);
  		$onclick = " onChange=\"window.location.replace('?mod=crm&cmd=_today_doctor_schedule&rnd={$rnd}{$adddate}&did='+ this.options[this.selectedIndex].value +'&".MYSID."');message('Please Wait...');\"";
        $sqd = "SELECT * 
    						FROM
    							 ((SELECT '--".$base->getLang('Pilih Departemen')."--' as name_formal,-1 as did,1 as vall) 
    							 UNION 
    							 (SELECT name_formal,did, 0 as vall FROM department where is_dept_list IN ('2','3') AND  is_del = FALSE AND is_inactive = FALSE)) a
    						ORDER BY vall DESC, name_formal ASC";
        $rd = $base->dbQuery($sqd);
        $dept = $rd->getMenu2('did',$did,false,0,0,"class=\"textbox\" $onclick");
        $tpl->assign('VDEPT',$dept);
        if ($did!=''){
            if($did!=-1){
                $addDid = " AND department.did=".$did;
            }else{
                $addDid = " ";
            }
        }
        //E : by icep 16/05/12
	    $sql = "SELECT 	doctor_schedule.start_hour,
	    			doctor_schedule.end_hour,
	    			doctor_schedule.start_minute,
	    			doctor_schedule.end_minute,
	    			doctor_schedule.daily_room,
	    			person.name_real,
	    			person.name_real,
	    			department.name_short,
	    			department.name_formal
	    			
	    		FROM doctor_schedule
	    		INNER JOIN person ON person.pid = doctor_schedule.pid
	    		INNER JOIN department ON department.did = doctor_schedule.did
	    		WHERE person.pid < 0 
	    		AND doctor_schedule.weekday=$week
                $addDid
			ORDER BY department.did,doctor_schedule.start_hour
		";	    		
		$dp = new dateparse;
		$tanggalnya = $y.'-'.$m.'-'.$d; 
		$datenya = $dp->isodate2stringina($tanggalnya);
		
		$tpl->assign('DATE',$datenya);				
		$rs_t = $base->dbQuery($sql);
	    	$class="odd";
	    	if (!$rs_t->EOF) {			
		    	while(!$rs_t->EOF){			    		
		    		$jam1 = date("H:i", mktime($rs_t->fields['start_hour'],$rs_t->fields['start_minute'],0,$m,$d,$y));
		    		$jam2 = date("H:i", mktime($rs_t->fields['end_hour'],$rs_t->fields['end_minute'],0,$m,$d,$y));		    		
		    		$tpl->assignDynamic('row3',array(
			    				'DOCTOR' 	=> $rs_t->fields['name_real'],
			    				'TIME' 		=> $jam1.' - '. $jam2,
			    				'ROOM' 		=> $rs_t->fields['daily_room'],
			    				'POLICLINIC' 	=> $rs_t->fields['name_short'],
			    				'CLASS' 	=> $class,
			    				'SID'           => MYSID
			    			));	
			    	if($class=="odd")
		    			$class = "even";
		    		elseif($class=="even")
		    			$class = "odd";	
		    			    			
	    			$tpl->parseConcatDynamic('row3');	  				    				    	
		                $rs_t->moveNext();		
		        }			    
		} 
		else {
            		$tpl->assign('row3', '');
            	}
            	return $tpl;
            	//$this->tpl  = $tpl;
	}/*}}}*/
	
	function _event($base)/*{{{*/
	{
		$tpl = $base->_get_tpl("crm.event.html");  		
  		$tpl->defineDynamicBlock('row3');
  		$tpl->assign(array(
  			'DATE' => $base->getLang('Tanggal'),
  			'EVENT_NAME' => $base->getLang('Event\'s Name'),
  			'REGISTERED_USER' => $base->getLang('Yang Terdaftar')
  			
  		));
		
		/*erfin
  		if($date2!=""){
  			$sql = "SELECT 	to_char(event.start_date,'DD Mon YYYY') as start_date,
	    			to_char(event.finish_date,'DD Mon YYYY') as finish_date,
	    			event.title,
	    			event.eid	    			
	    		FROM event	    		
	    		ORDER BY event.title";	    	
  		}
  		else
  		{
	    		$sql = "SELECT 	to_char(event.start_date,'DD Mon YYYY') as start_date,
	    			to_char(event.finish_date,'DD Mon YYYY') as finish_date,
	    			event.title,
	    			event.eid	    			
	    		FROM event	    		
	    		ORDER BY event.title";	    		
	    	}
		*/
		//edit erfin
		$date_now = date('Y-m-d');
		if($date2!=""){
  			$sql = "SELECT 	to_char(event.start_date,'DD Mon YYYY') as start_date,
	    			to_char(event.finish_date,'DD Mon YYYY') as finish_date,
	    			event.title,
	    			event.eid	    			
	    		FROM event
			WHERE start_date >= '$date_now' OR finish_date > '$date_now'
	    		ORDER BY event.title";	    	
  		}
  		else
  		{
	    		$sql = "SELECT 	to_char(event.start_date,'DD Mon YYYY') as start_date,
	    			to_char(event.finish_date,'DD Mon YYYY') as finish_date,
	    			event.title,
	    			event.eid	    			
	    		FROM event
			WHERE start_date >= '$date_now' OR finish_date > '$date_now'
	    		ORDER BY event.title";	    		
	    	}
	    	
        	$res3 = $base->dbQuery($sql);
	    	$rs = $base->dbQuery($sql);
	    	$class="odd";
	    	if (!$res3->EOF) {
		    	while(!$res3->EOF){
		    		$sql2 = "SELECT count(name) AS qty FROM event_registration WHERE eid=".$res3->fields['eid'];
		    		$rs = $base->dbQuery($sql2);
		    		$tpl->assignDynamic('row3',array(
			    				'DATE' 		=> $res3->fields['start_date'].' - ' . $res3->fields['finish_date'],
			    				'TITLE' 	=> "<a href=?mod=event_detail&cmd=event_detail&eid=".$res3->fields['eid']."&".MYSID.">".$res3->fields['title']."</a>",
			    				'QTY' 		=> $rs->fields['qty'],
			    				'CLASS'         => $class,
			    				'SID'           => MYSID
			    			));			    			
				if($class=="odd")
		    			$class = "even";
		    		elseif($class=="even")
		    			$class = "odd";	
	    			$tpl->parseConcatDynamic('row3');	  				    				    	
		                $res3->moveNext();		
		        }			    
		} 
		else {
            		$tpl->assign('row3', '');
            	}
            	return $tpl;
	}/*}}}*/
	
	function _information($base)/*{{{*/
	{
		$tpl = $base->_get_tpl("crm.information.html");  		
  		$tpl->defineDynamicBlock('row');	    	
	    	$sql = "SELECT 	subject
	    		FROM information	
	    		ORDER BY created_date";	    		
	    	
        	$res3 = $base->dbQuery($sql);	    	
	    	$class="type2";
	    	if (!$res3->EOF) {
				while(!$res3->EOF){
		    		$tpl->assignDynamic('row',array(
			    				'SUBJECT' 	=> $res3->fields['subject'],			    				
			    				'CLASS'           => $class,
			    				'SID'           => MYSID
			    			));			    			
				if($class=="type2")
		    			$class = "type4";
		    		elseif($class=="type4")
		    			$class = "type2";	
	    			$tpl->parseConcatDynamic('row');
		                $res3->moveNext();
		                //$no++;		
		        }			    
		} 
		else {
            		$tpl->assign('row', '');
            	}
            	
  		return $tpl;	
	}/*}}}*/

	function sub_form_search_patient($base)/*{{{*/
	{
		$tpl = $base->_get_tpl("crm.form_search_patient.html");  		
  		if($this->get_var('tipe')=="pasien")
		{
		  $class="subhead";
		  $class2="";
		  $class3="subhead";
		  $disp ="none";
		  $disp2="";
		  $disp3="none";
		}
		else  if($this->get_var('tipe')=="header")
		{
		  $class="subhead";
		  $class2="subhead";
		  $class3="";
		  $disp ="none";
		  $disp2="none";
		  $disp3 ="";
		}
		else
		{
		  $class="";
		  $class2="subhead";
		  $class3="subhead";
		  $disp = "";
		  $disp2 = "none"; 
		  $disp3= "none";
		}
    // CONCERN TYPE
    $sql_type = "SELECT name,ct_id FROM concern_type ORDER BY name";
    $rs_type = $base->dbQuery($sql_type);
    $ct_name = $rs_type->getmenu2('ct_id',$this->get_var('ct_id'),TRUE,FALSE,0,"style=\"font-size: 11px;\" onchange=\"window.location.replace('?mod=crm_patient_search&cmd=form_search_patient&ct_id='+this.value+'&tipe=pasien&type=1&".MYSID."');\"");

    // CONCERN TYPE DETAIL
    if($this->get_var('type')==1){
      if($this->get_var('ct_id')=="")
      {
        $ct_id=-1;
      }
      else
      {
        $ct_id=$this->get_var('ct_id');
      }
      $sql_type_detail = "SELECT name,ctd_id FROM concern_type_detail WHERE ct_id=".$ct_id ."ORDER BY name";
      $rs_type_detail = $base->dbQuery($sql_type_detail);
      $ctd_name = $rs_type_detail->getmenu2('ctd_id',$this->get_var('ctd_id'),TRUE,FALSE,0,"style=\"font-size: 11px;\" ");
    }
    else{
      $ctd_name="";
    }
   	 $awal  = $this->get_var('start_date', '');
    $akhir  = $this->get_var('finish_date', '');
    $desc  = $this->get_var('desc', '');
  		$tpl->assign(array(
	          'AHREF'   => '?' . MYSID,
	          'TYPE'   => $this->get_var('type'),
            'VCON_TYPE' => $ct_name,
            'VCON_CAT' => $ctd_name,
            'VMULAI'    => $awal,
            'VAKHIR'    => $akhir,
            'VDESC'    => $desc,
	          'SID'   => MYSID,
	         'SUBHEAD'    => $class,
			'SUBHEAD2'    => $class2,
			'SUBHEAD3'    => $class3,
			'TBL_DISP'  => $disp,
			'TBL_DISP2'  => $disp2,
			'TBL_DISP3'  => $disp3,
	          'RECIEVED_DATE'    => $base->getLang('Recieved Date'),
	          'CONCERN_TYPE'    => $base->getLang('Concern Type'),
	          'CONCERN_CAT'    => $base->getLang('Concern Category'),
	          'CONCERN_DET'    => $base->getLang('Concern Detail'),
	          'NAMA'    => $base->getLang('Nama'),
	          'ALAMAT'  => $base->getLang('Alamat'),
		        'PASIEN_BEBAS'	=> $base->getLang('Pasien Bebas'),
	          'FIND'    => '&nbsp;'.$base->getLang('Cari').'&nbsp;',
	          'HIDDEN'  => "<input type=hidden name=mod value='crm_patient_search_result'>",
	          'TITLE'   => $base->getLang('Cari Pasien'),
	          'TITLE2'   => $base->getLang('Search concern'),
			  'TITLE3'   => $base->getLang('Search concern header'),
			      'NO_RM'	=>	$this->get_var('pid'),
			      'VNAMA'	=>	$this->get_var('keyword1'),			  
			      'VALM'	=>	$this->get_var('keyword2'),
		        ));
	    	//<input type='hidden' name='cmd' value='admission'>
            	$this->tpl = $tpl;	
	}/*}}}*/
	
    //last modify by icep 14-05-12
	function sub_form_registration($base)/*{{{*/
	{
		$tpl = $base->_get_tpl("crm.form_registration.html");
		$tpl->assign(array(
  			'TITLE'     => $base->getLang('Form Registrasi Acara'),
  			'NAME'      => $base->getLang('Nama Pasien'),
  			'ADDRESS'   => $base->getLang('Alamat'),
  			'GENDER'    => $base->getLang('Jenis Kelamin'),
  			'PHONE'     => $base->getLang('Telepon'),
  			'MOBILE'    => $base->getLang('Nomor Hp'),
  			'REMARKS'   => $base->getLang('Keterangan'),
  			'SUBMIT'    => $base->getLang('Simpan'),
  			'CANCEL'    => $base->getLang('Batal'),
            'REMARK'    => $base->getLang('Remark'),
  		));
		$tpl->assign(array(
				'EID' => $this->get_var('eid'),
				'SID' => MYSID
		));
            	$this->tpl = $tpl;	
	}/*}}}*/
	
	function sub_form_concern_history($base)/*{{{*/
	{
		//$base->db->debug = true;
		$tpl = $base->_get_tpl("crm.form_add_concern_history.html");
		$chid = $this->get_var('chid',$chid);
		$tpl->assign(array(
			'TITLE_TITLE'		=> strtoupper($base->getLang('Form Penambahan Catatan Perhatian Utama')),
			'MRN_T' 		=> ($base->getLang('No. Rm')),			
			'NAME_T' 		=> ($base->getLang('Nama')),
			'CONCERN_ID_T' 		=> ($base->getLang('Id Perihal Utama')),
			'DETAIL_DESCRIPTION_T'	=> ($base->getLang('Rincian Gambaran')),
			'ACTION_TAKEN' 		=> ($base->getLang('Action Taken')),
			'TYPE_T' 		=> ($base->getLang('Tipe')),
			'CATEGORY_T'		=> ($base->getLang('Kategori')),
			'ORIGINATOR_T'		=> ($base->getLang('Originator')),
			'DATE_RECEIVED_T' 	=> ($base->getLang('Tanggal Diterima')),
			'TIME_RECEIVED_T'	=> ($base->getLang('Waktu Diterima')),
			'DUE_DATE_T'		=> ($base->getLang('Tanggal Jatuh Tempo ')),
			'DUE_DAY_T'		=> ($base->getLang('Hari Jatuh Tempo')),
			'CLOSED_DATE_T'		=> ($base->getLang('Tanggal Ditutup')),
			'ACTUAL_DAY_T'		=> ($base->getLang('Hari Sebenarnya')),
			'PRIORITY_T'		=> ($base->getLang('Kepentingan')),
			'CANCEL'		=> ($base->getLang('Batal')),
			'FURTHER_FOLLOW_UP'	=> ($base->getLang('Further Follow Up')),
			'SUGGESTION'	=> ($base->getLang('Saran')),
			'Status'	=> ($base->getLang('Status')),
			'SUBMIT'		=> ($base->getLang('Simpan'))
			
		));
		$mrn = $this->get_var('pid');
		$sql = "SELECT nextval('cid_seq')";
		$rs_seq = $base->dbGetOne($sql);
		
		$time = date('H:i:s');
		$date = date('d/m/Y');
		$sql = "SELECT cid FROM concern ORDER by cid DESC";
		$rs_id = $base->dbGetOne($sql);
		
		
		if(!isset($rs_id)){
			$concern_id = "CNC001";
		}
		else	{
			//print("RS ID = ". $rs_id."<br>");
			
			$rs_id2 = substr($rs_id,3,3);			
			//print("ID = " . $rs_id2."<br>");
			$rs_id3 = $rs_id2 + 1;
			if($rs_id3<10)
				$concern_id = 'CNC00'.$rs_id3;
			elseif($rs_id3>=10 && $rs_id3<100)
				$concern_id = 'CNC0'.$rs_id3;
			else
				$concern_id = 'CNC'.$rs_id3;
			
			//print("CID = ". $concern_id."<br>");
		}
		// ORIGINATOR
		$mrn_log = $_SESSION['userdata']->pid;
		$sql = "SELECT name_real FROM person WHERE pid = $mrn_log";
		$rs_org = $base->dbGetOne($sql);
		
		// CONCERN TYPE
		$sql_type = "SELECT name,ct_id FROM concern_type ORDER BY name";
		$rs_type = $base->dbQuery($sql_type);
		$ct_name = $rs_type->getmenu2('ct_id',$this->get_var('ct_id'),TRUE,FALSE,0,"style=\"width:100%;font-size: 11px;\" onchange=\"window.location.replace('?mod=form_add_concern_history&cmd=form_concern_history&chid=$chid&ct_id='+this.value+'&type=1&pid=$mrn&MYSID');\"");
		
		// CONCERN TYPE DETAIL
		if($this->get_var('type')==1){
			$sql_type_detail = "SELECT name,ctd_id FROM concern_type_detail WHERE ct_id=".$this->get_var('ct_id') ."ORDER BY name";
			$rs_type_detail = $base->dbQuery($sql_type_detail);
			$ctd_name = $rs_type_detail->getmenu2('ctd_id','',FALSE,FALSE,0,"style=\"width:100%;font-size: 11px;\" ");			
		}
		else{
			$ctd_name="";
		}		
		
		// DEPARTMENT
		//$sql_d  = "SELECT name_short,did FROM department ORDER BY name_short";
		//$rs_d 	 = $base->dbQuery($sql_d);
		//$d_name = $rs_d->getmenu2('did',$this->get_var('did'),FALSE,FALSE,0,"style=\"width:100%;font-size: 11px;\" ");
		
		// PRIORITY
		$sql_pr  = "SELECT name,pr_id FROM priority ORDER BY pr_id";
		$rs_pr 	 = $base->dbQuery($sql_pr);
		$pr_name = $rs_pr->getmenu2('pr_id',$this->get_var('pr_id'),FALSE,FALSE,0,"style=\"width:100%;font-size: 11px;\" ");
		
		
		
		$tpl->assign(array(
				'CT_NAME' 	  => $ct_name,
				'CTD_NAME'  	=> $ctd_name,
				'ORIGINATOR'  => $rs_org,
				'DO'  	      => "add",
				'PRIORITY'  	=> $pr_name,
				'TIME'  	    => $time,
        'VCLOSED_DATE' => "",
				//'DATE_RECEIVED' => $date
				'DATE_RECEIVED' => ""
		));
		
		$sql = "SELECT 	person.pid,
				person.name_real 
			FROM person 			
			WHERE person.pid=$mrn";
		$rs = $base->dbQuery($sql);
		
		$tpl->assign(array(		
				'MRN' 		=> $this->get_medical_record_id($rs->fields['pid']),		
				'NAME' 		=> $rs->fields['name_real'],
				'CONCERN_ID' 	=> $concern_id,		
				'DETAIL_DESC' 	=> "",		
				'vactiontaken' 	=> "",	
				'vffollowup'	=>"",
				'vsuggestion'	=>"",
				'vrrtf'			=>"",
				'vrf'			=> "",
				'vron'			=> "checked",	
				'SID' 		=> MYSID,
				'chid'			=> $chid ,
				'PID' 		=> $this->get_var('pid')));
            	$this->tpl = $tpl;	
	}/*}}}*/

	function sub_edit_concern_history($base)/*{{{*/
	{
		//$base->db->debug = true;
		$tpl = $base->_get_tpl("crm.form_add_concern_history.html");
		$tpl->assign(array(
			'TITLE_TITLE'		=> strtoupper($base->getLang('Edit Concern History')),
			'MRN_T' 		=> ($base->getLang('No. Rm')),			
			'NAME_T' 		=> ($base->getLang('Nama')),
			'CONCERN_ID_T' 		=> ($base->getLang('Id Perihal Utama')),
			'DETAIL_DESCRIPTION_T'	=> ($base->getLang('Rincian Gambaran')),
			'ACTION_TAKEN' 		=> ($base->getLang('Action Taken')),
			'TYPE_T' 		=> ($base->getLang('Tipe')),
			'CATEGORY_T'		=> ($base->getLang('Kategori')),
			'ORIGINATOR_T'		=> ($base->getLang('Originator')),
			'DATE_RECEIVED_T' 	=> ($base->getLang('Tanggal Diterima')),
			'TIME_RECEIVED_T'	=> ($base->getLang('Waktu Diterima')),
			'DUE_DATE_T'		=> ($base->getLang('Tanggal Jatuh Tempo ')),
			'DUE_DAY_T'		=> ($base->getLang('Hari Jatuh Tempo')),
			'CLOSED_DATE_T'		=> ($base->getLang('Tanggal Ditutup')),
			'ACTUAL_DAY_T'		=> ($base->getLang('Hari Sebenarnya')),
			'PRIORITY_T'		=> ($base->getLang('Kepentingan')),
			'CANCEL'		=> ($base->getLang('Batal')),
			'FURTHER_FOLLOW_UP'	=> ($base->getLang('Further Follow Up')),
			'SUGGESTION'	=> ($base->getLang('Saran')),
			'Status'	=> ($base->getLang('Status')),
			'SUBMIT'		=> ($base->getLang('Simpan'))
			
		));
			
			 
		$mrn = $this->get_var('pid');
		$cid = $this->get_var('cid');
		$chid = $this->get_var('chid');
		$time = date('H:i:s');
		$date = date('d/m/Y');
		$sql_c = "SELECT * FROM concern WHERE cid='{$cid}'";
		$rs_c = $base->dbQuery($sql_c);
		// ORIGINATOR
		$rs_org = $rs_c->fields['originator'];
		// CONCERN TYPE
		$sql_type = "SELECT name,ct_id FROM concern_type ORDER BY name";
		$rs_type = $base->dbQuery($sql_type);
    
		if($this->get_var('type')==1)
		{
			  $ct_name = $rs_type->getmenu2('ct_id',$this->get_var('ct_id'),TRUE,FALSE,0,"style=\"width:100%;font-size: 11px;\" onchange=\"window.location.replace('?mod=form_edit_concern_history&chid=$chid&ct_id='+this.value+'&type=1&cid=$cid&pid=$mrn&MYSID');\"");
		}
		else
		{
			  $ct_name = $rs_type->getmenu2('ct_id',$rs_c->fields['ct_id'],TRUE,FALSE,0,"style=\"width:100%;font-size: 11px;\" onchange=\"window.location.replace('?mod=form_edit_concern_history&chid=$chid&ct_id='+this.value+'&type=1&cid=$cid&pid=$mrn&MYSID');\"");
		}
		
		// CONCERN TYPE DETAIL
		if($this->get_var('type')==1){
			$sql_type_detail = "SELECT name,ctd_id FROM concern_type_detail WHERE ct_id=".$this->get_var('ct_id') ."ORDER BY name";
			$rs_type_detail = $base->dbQuery($sql_type_detail);
			$ctd_name = $rs_type_detail->getmenu2('ctd_id','',FALSE,FALSE,0,"style=\"width:100%;font-size: 11px;\" ");			
		}
		else{
      $sql_type_detail = "SELECT name,ctd_id FROM concern_type_detail WHERE ct_id=".$rs_c->fields['ct_id'] ."ORDER BY name";
			$rs_type_detail = $base->dbQuery($sql_type_detail);
		  $ctd_name = $rs_type_detail->getmenu2('ctd_id',$rs_c->fields['ctd_id'],FALSE,FALSE,0,"style=\"width:100%;font-size: 11px;\" ");
		}		
		
		// PRIORITY
		$sql_pr  = "SELECT name,pr_id FROM priority ORDER BY pr_id";
		$rs_pr 	 = $base->dbQuery($sql_pr);
		$pr_name = $rs_pr->getmenu2('pr_id',$rs_c->fields['pr_id'],FALSE,FALSE,0,"style=\"width:100%;font-size: 11px;\" ");
		
		$tpl->assign(array(
				'CT_NAME' 	=> $ct_name,
				'CTD_NAME'  	=> $ctd_name,
				'ORIGINATOR'  	=> $rs_org,
				'DO'  	      => "edit",
				'PRIORITY'  	=> $pr_name,
				'TIME'  	=> $rs_c->fields['time_received'],		
				'DATE_RECEIVED' => $this->convertDBToDate($rs_c->fields['date_received']),
				'VCLOSED_DATE' => $this->convertDBToDate($rs_c->fields['close_date'])
		));
		
		$sql = "SELECT 	person.pid,
				person.name_real 
			FROM person 			
			WHERE person.pid=$mrn";
		$rs = $base->dbQuery($sql);
		
		$tpl->assign(array(		
				'MRN' 		=> $this->get_medical_record_id($rs->fields['pid']),		
				'NAME' 		=> $rs->fields['name_real'],
				'CONCERN_ID' => $cid,
        		'DETAIL_DESC' => $rs_c->fields['detai_desc'],
        		'vactiontaken' => $rs_c->fields['resolution'],
				'vffollowup' => $rs_c->fields['follow_up'],
				'vsuggestion' => $rs_c->fields['suggestion'],
				'vron'		=> ($rs_c->fields['status'] == 1)? 'checked':'',
				'vrrtf'		=> ($rs_c->fields['status'] == 2)? 'checked':'',
				'vrf'		=> ($rs_c->fields['status'] == 3)? 'checked':'',
				'SID' 		=> MYSID,
				'chid'		=> $chid,
				'PID' 		=> $this->get_var('pid')));
   	$this->tpl = $tpl;	
	}/*}}}*/
  
	function sub_patient_search_result($base)/*{{{*/
	{
		//$base->db->debug = true;
		//$tpl = $base->_get_tpl("patient_list.crm.html");  		
  		//$tpl->assign('PERSONAL_IDENTITY', $this->_personal_identity($base), 'template');          	
  		
  		$d = new DateParse;
	    	$tpl = $base->_get_tpl('crm.patient_list.html');
	    	$tpl->defineDynamicBlock('row');
		
		$keyw = strtolower($this->Q['keyword']);
			
		//from admission search	
		if (isset($this->Q['pid']))
		{			
			$pid = preg_replace("/\D/","",$this->Q['pid']); //change this to reflect medrec numbering format
			$keyword1 =  rtrim(strtolower($this->Q['keyword1']));
			$keyword2 =  rtrim(strtolower($this->Q['keyword2']));
			$keyword3 =  rtrim(strtolower($this->Q['keyword3']));
		  
			$dbirth =  explode("-",$this->Q['date_birth']);
			$date_birth = @intval($dbirth[2])."-".@intval($dbirth[1])."-".@intval($dbirth[0]);
			
			$sql = "SELECT pid,name_real,name_marga, date_birth,birth_place,sex,addr_str,ifirm_id FROM person WHERE";
			$sql.= " is_doctor='f' AND is_nurse='f' AND is_emp='f' AND pid<>'0' AND pid > 0";
	      
			if($pid !='')
			{
				$chars = preg_split('//', $pid, -1, PREG_SPLIT_NO_EMPTY);
				foreach($chars as $k=>$v)
				{
				  if($v>0)
				  {
					$pid=substr($pid,$k);
					break;
				  }
				}
				$sql.=" AND pid='$pid'";
			}
			else
			{			
				if (strlen($this->Q['keyword1'])<3)
				{
				  $pid = -9999999;
				  $serrmsg = "<br>ERROR: ".$base->getLang('Pencarian berdasar nama minimal harus 3 huruf').".<br>";		  
				  die('<script language="javascript">
							alert(\''.$base->getLang('Pencarian berdasar nama minimal harus 3 huruf').'\');
							window.location.replace(\'?mod=crm_patient_search&'.MYSID.'\');
						</script>');		  
				}
			}
		
			if($keyword1 != '')
				$sql.=" AND ((LOWER(name_real) LIKE '{$keyword1}%%') OR (LOWER(name_marga) LIKE '{$keyword1}%%'))";
				/*$ortu = strtolower($this->get_var('ortu'));
				$sql .= ($ortu!='')?" AND ((lower(ayah) like '%%".$ortu."%%') or (lower(ibu) like '%%".$ortu."%%'))":"";*/
			if ($keyword2 != '')
				$sql.=" AND (LOWER(addr_str) LIKE '{$keyword2}%%')";
			/*if ($keyword3 != '')
				$sql.=" AND ((LOWER(mobile_nr) LIKE '%%{$keyword3}%%') OR (LOWER(ph_nr) LIKE '%%{$keyword3}%%'))";
			if (!empty($this->Q['date_birth']))
				$sql .=" AND (date(date_birth)='".$date_birth."')";     */
		}
		else{		
			if (strlen($this->Q['keyword'])<3){
				$pid = -9999999;
			  	$serrmsg = "<br>ERROR: ".$base->getLang('Pencarian berdasar nama minimal harus 3 huruf').".<br>";		  
			  	die('<script language="javascript">
						alert(\''.$base->getLang('Pencarian berdasar nama minimal harus 3 huruf').'\');
						window.location.replace(\'?mod=patient_admission&'.MYSID.'\');
					</script>');		  
			}
	        	//TODO: please check no. rekmed standard
			$mypid = preg_replace("/\D/","",$keyw);
			$chars = preg_split('//', $mypid, -1, PREG_SPLIT_NO_EMPTY);
			foreach($chars as $k=>$v)
			{
				if($v>0)
				{
				  $mypid=substr($mypid,$k);
				  break;
				}
			}
	
			$sql = 'SELECT pid,name_real,name_marga,addr_str,date_birth,birth_place,sex,ifirm_id
				  FROM person
				  WHERE
				  (';
			
			$sql .= (!empty($mypid)) ? "pid = $mypid OR " : '';
			$sql .= "LOWER(name_real) LIKE '{$keyw}%%')
					 AND is_doctor='f' AND is_nurse='f' AND is_emp='f' AND pid <> '0' AND pid > 0";
			//$ortu = strtolower($this->get_var('ortu'));
			//$sql .= ($ortu!='')?" AND ((lower(ayah) like '%%".$ortu."%%') or (lower(ibu) like '%%".$ortu."%%'))":"";
		}
		$sql .=($sortby=$this->get_var('sortby')!='')?" ORDER BY ".$this->get_var('sortby'):" ORDER BY pid";
	
		// to get incoming url
		$link = "?";
	    	foreach($this->Q as $k => $v){
			$link .= $k."=".$v."&";
		}
	
	    	$tpl->Assign(array(
				'No.RM'			=>$base->getlang('No. RM'),
				'Nama'			=>$base->getlang('Nama'),
				'Alamat'		=>$base->getlang('Alamat'),
				'Tempat,Tgl_Lahir'	=>$base->getlang('Tempat, Tgl Lahir'),
				'Penjamin'		=>$base->getlang('Penjamin'),
				'TITLE'			=>$base->getLang('Hasil pencarian pasien'),
				'ACT_BYNAMA'		=>$link."sortby=LOWER(name_real)",
				'ACT_BYNORM'		=>$link."sortby=pid",
				'VTIT'  		=>'Lihat Data Lengkap',));
	
	        // for PREVNEXT
	        $rss= $base->db->Execute($sql);
	        $count_row= $rss->RecordCount();
	
	        $p = new TeraNavbar($base);
	        $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
	        $l= "";
	        $links = $p->getlinks("all","on");
		if($rs->fields['pid']!='')
			$curr_inp = $base->dbGetOne("SELECT DISTINCT is_inpatient FROM regpatient WHERE pid=".$rs->fields['pid']." AND is_inpatient='t'");
	
	    	if ($rs->recordCount() == 1) // by pass ke data user
	    	{
			// LANGSUNG KE DETAIL PERSON
			die("<script language=\"javascript\">window.location.replace('?mod=patient_detail&pid=".$rs->fields['pid']."&".MYSID."');</script>");
			return $this->sub_patient_detail($base);
	    	}
	
	        if($count_row > $base->kcfg['maxnum'])
	        {
	            for ($y = 0; $y < count($links); $y++)
	                {
	                    $l .= $links[$y] ."&nbsp;&nbsp;";
	                }
	                $tpl->assign('PREVNEXT',$l);
	            }else{
	            $tpl->assign('PREVNEXT','');
	        }
	
	    	if ($rs->EOF) $tpl->Assign('row','<tr align="center" bgcolor="#F5F5F5"><td colspan="4">
	                                        <font color ="maroon"><em>Data Tidak Ditemukan</em></font></td></tr>');
		while (!$rs->EOF)
	    	{
			$hrefx = "?mod=patient_detail&pid={$rs->fields['pid']}&tipe=1&pop_jadwal=yes&is_janji=".$is_janji."&".MYSID."";
			
			// KALO PERJANJIAN
			$sd = $ed = date("Y-m-d");
			$sql = "SELECT 	a.*,date(a.tgl_janji) as hari,b.start_hour,b.end_hour
					FROM 	perjanjian a,doctor_schedule b
					WHERE 	a.dsid=b.dsid AND a.hcid is NULL
							AND date(a.tgl_janji) BETWEEN '".$sd."' AND '".$ed."'
							AND a.pid=".$rs->fields['pid'];
			$rsj = $base->dbQuery($sql);
			#echo $sql."<br><br><br>";
			if(!$rsj->EOF)
			{
				$tgl_janji = explode(" ",$rsj->fields['tgl_janji']);
				$date_janji = explode("-",$tgl_janji[0]);
				$wkt_janji = explode(":",$tgl_janji[1]);
				$is_janji = ($this->get_var('is_janji')!='')?$this->get_var('is_janji'):'f';
				$hrefx 	= "?mod=patient_admit&tipe=1&pid=".$rsj->fields['pid']."&dsid=".$rsj->fields['dsid']."&did=".$rsj->fields['did']."&doctor_id=".$rsj->fields['doctor_id']
						. "&d=".$date_janji[2]."&m=".$date_janji[1]."&y=".$date_janji[0]."&h=".$wkt_janji[0]."&i=".$wkt_janji[1]."&peid=".$rsj->fields['peid']."&is_janji=".$is_janji."";
			}
			
	      		$tpl->assignDynamic('row', array(
	        	'VNORM'   => $this->get_medical_record_id($rs->fields['pid']),
	                //'HREF'    => "?mod=patient_select&pid={$rs->fields['pid']}&cmd=view_detail&".MYSID."",
					'HREF'    => $hrefx,
	                'VSEX'    => $this->get_sex_image($rs->fields['sex']),
		        'NAMA'     => ucwords($rs->fields['name_real']),
		        'NAMA2'     => ucwords($rs->fields['name_marga']),
		        'SEX'      => $base->getLang($this->get_sex($rs->fields['sex'])),
		        'ALAMAT'   => "&nbsp;". $rs->fields['addr_str'],
		        'BPLACE'   => "&nbsp;". $rs->fields['birth_place'],
		        'BIRTH'    => "&nbsp;". $d->isodate2date($rs->fields['date_birth']),
			'PILIH'    => "<a href='?mod=patient_select&pid={$rs->fields['pid']}&cmd=view_detail&".MYSID."'>".$base->getLang('Pilih')."</a>"));
			
			//'PENJAMIN' => $this->get_firm_name($base,$rs->fields['ifirm_id']),
	      		
	      		$tpl->parseConcatDynamic('row');
	      		$rs->moveNext();
	    	}
  		$this->tpl = $tpl;	
	}/*}}}*/

  #Function Name    : sub_concern_search_result($base)
  #Author           : rio@terakorp.com
  #Create Date      : Wed Dec 26 17:51:00 WIT 2007
  #Description      : Fungsi untuk menampilkan hasil pencarian concern 
  function sub_concern_search_result($base)/*{{{*/
  {
		//$base->db->debug = true;
    $d = new DateParse;
    $tpl = $base->_get_tpl('crm.concern_search_result.html');
    $tpl->defineDynamicBlock('row');
    $tpl->Assign(array(
        'CID'     =>$base->getlang('Concern #'),
        'Nama'      =>$base->getlang('Patient\'s Name'),
        'TYPE'    =>$base->getlang('Concern Type'),
        'CATEGORY'  =>$base->getlang('Concern Category'),
        'RECIEVED_DATE'    =>$base->getlang('Recieved Date'),
        'TITLE'     =>$base->getLang('Search Result'),
    ));
    if($this->get_var('ct_id')!="")//Jika keyword concern type diisi
    {
      $addsql = "AND a.ct_id=".$this->get_var('ct_id');
    }
    if($this->get_var('ctd_id')!="") // Jika keyword concern category dipilih
    {
      $addsql .= " AND a.ctd_id=".$this->get_var('ctd_id');
    }
    if($this->get_var('desc')!="")// Jika keyword concern detail diisi
    {
      $desc = strtolower($this->get_var('desc'));
      $addsql .= " AND LOWER(a.detai_desc) LIKE '%".$desc."%'";
    }
    $sql = "SELECT a.* FROM concern a,concern_type_detail b WHERE a.ctd_id=b.ctd_id AND a.date_received BETWEEN '".$this->get_var('start_date')."' AND '".$this->get_var('finish_date')."' {$addsql} ORDER BY a.date_received DESC";
    $rss= $base->db->Execute($sql);
    $count_row= $rss->RecordCount();
    $p = new TeraNavbar($base);
    $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
    $l= "";
    $links = $p->getlinks("all","on");

    if($count_row > $base->kcfg['maxnum']){
      for ($y = 0; $y < count($links); $y++)
        {
          $l .= $links[$y] ."&nbsp;&nbsp;";
        }
        $tpl->assign('PREVNEXT',$l);
      }else{
      $tpl->assign('PREVNEXT','');
    }
    if ($rs->EOF) $tpl->Assign('row','<tr align="center" bgcolor="#F5F5F5"><td colspan="7">
                                      <font color ="maroon"><em>No data faund</em></font></td></tr>');
    $no=1;
    while (!$rs->EOF){
      $sex=$base->dbGetOne("SELECT sex FROM person WHERE pid={$rs->fields['pid']}");        
      $tpl->AssignDynamic('row', array(
            'VNO'=> $no,
            'SID'=> MYSID,
            'VCID'   => $rs->fields['cid'],
            'VPID'   => $rs->fields['pid'],
            'VSEX'    => $this->get_sex_image($sex),
            'NAME'   => $base->dbGetOne("SELECT name_real FROM person WHERE pid={$rs->fields['pid']}"),
            'VTYPE'    =>$base->dbGetOne("SELECT name FROM concern_type WHERE ct_id={$rs->fields['ct_id']}"),
            'SEX'      => $base->getLang($this->get_sex($sex)),
            'VCATEGORY' => $base->dbGetOne("SELECT name FROM concern_type_detail WHERE ctd_id={$rs->fields['ctd_id']}"),
            'DATE_RECIEVED' =>  $d->isodate2string($rs->fields['date_received']),
            'HREF' => "?mod=patient_detail&pid=".$rs->fields['pid']."&tipe=1&".MYSID.""
      ));
            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
      $no++;
    }
    $this->tpl = $tpl;
  }/*}}}*/
	
	function sub_patient_detail($base)/*{{{*/
  	{
#$base->db->debug = true;  		
  		$tpl = $base->_get_tpl('crm.patient_detail.html');
  		$tpl->Assign(array(
				'PERSONAL_IDENTITY_TITLE'	=>strtoupper($base->getlang('Identitas Pribadi')),
				'PATIENTS_REMINDER_TITLE'  	=>strtoupper($base->getlang('Pengingat Pasien')),
				'SPECIAL_NOTES_TITLE'		=>strtoupper($base->getlang('Catatan Spesial')),
				'TREATMENT_HISTORY_TITLE'	=>strtoupper($base->getlang('Kunjungan Pasien')),
				'CONCERN_HISTORY_TITLE'		=>strtoupper($base->getlang('Catatan Perhatian Utama'))				
		));
  		$tpl->assign('SID',MYSID);
  		$tpl->assign('PERSONAL_IDENTITY', $this->_personal_identity($base), 'template');          	
  		$tpl->assign('PATIENT_REMINDER', $this->_patient_reminder($base), 'template');
         	$tpl->assign('SPECIAL_NOTES', $this->_special_notes($base), 'template');
         	$tpl->assign('TREATMENT_HISTORY', $this->_treatment_history($base), 'template');
         	$tpl->assign('CONCERN_HISTORY', $this->_concern_history($base), 'template');         	            	
	    	$this->tpl = $tpl;	    		
	}/*}}}*/
	
	//last edit by icep 140512
    function _personal_identity($base)/*{{{*/
	{
		//$base->db->debug = true;
		$tpl = $base->_get_tpl("crm.personal_identity.html");  
		$tpl->Assign(array(
				'MRN_T'		=>$base->getlang('No.Rm'),
				'NAME_T'  	=>$base->getlang('Nama'),
				'ADDRESS_T'	=>$base->getlang('Alamat'),
				'PHONE_T'	=>$base->getlang('Telepon'),
				'MOBILE_T'	=>$base->getlang('No Hp'),
				'BIRTHDAY_T'	=>$base->getlang('Kelahiran'),
                'VITAL_T'	=>$base->getlang('Catatan penting')
		));
		$mrn = $this->get_var('pid');
        
		$date_now = DATE('Y-m-d');		
		if($mrn!=""){
		  //modify icep
			$sql = "SELECT photo, 
					pid, 
					name_real,
					addr_str,addr_str1,
					ph_nr,
					mobile_nr,vip_position,
					TO_CHAR(date_birth ,'DD mon YYYY') as date_birth 
			FROM person WHERE pid = '".$mrn."'";			
			$rs = $base->dbQuery($sql);
			
			$sql2="SELECT 	date_birth
	    				FROM person
			WHERE			
			date_part('day',date_birth) = date_part('day',now())
			AND date_part('month',date_birth) = date_part('month',now())
			AND pid = '".$mrn."'";
            //echo "<pre>".$sql."</pre>";
			$rs2 = $base->dbQuery($sql2);
			$name = $rs->fields['name_real'];
			if($rs2->fields['date_birth']!=""){
					echo"<script language='javascript'>alert('".$base->getLang('Hari ini adalah') ." ". $base->getLang('kelahiran untuk')." ". $name . ", ". $base->getLang('mohon ucapkan selamat ulang tahun ...')." ');</script>";
			}
	  		$tpl->assign(array(
	  				'PHOTO' 	=> $this->show_person_photo($rs->fields['pid'],$rs->fields['photo'],120,150),
	  				//'PHOTO' 	=> $rs->fields['photo'],
	  				'MRN' 		=> $this->get_medical_record_id($rs->fields['pid']),
	  				'NAME' 		=> $rs->fields['name_real'],
	  				'ADDRESS' 	=> ($rs->fields['addr_str']=='')? $rs->fields['addr_str1'] : $rs->fields['addr_str'],
	  				'PHONE' 	=> $rs->fields['ph_nr'],
	  				'MOBILE' 	=> $rs->fields['mobile_nr'],
	  				'BIRTH_DATE' 	=> $rs->fields['date_birth'],
                    'VITALREC' 	=> $rs->fields['vip_position'],
                    'PID'       => $rs->fields['pid'],
                    'SID'       => MYSID
	  		));
  		}
  		else{
		}
            	return $tpl;	
	}/*}}}*/
	
	function _patient_reminder($base)/*{{{*/
	{		
		$tpl = $base->_get_tpl("crm.patient_reminder.html");  
		$tpl->defineDynamicBlock('row');
		
		$tpl->Assign(array(
				'DATE'		=>$base->getlang('Tanggal'),
				'DESCRIPTION'  	=>$base->getlang('Keterangan'),
                'send_sms'  => $base->getlang('Send SMS'),
                'send_mail'  => $base->getlang('Send Email'), 			
		));
		
		$mrn = $this->get_var('pid');
		$date_now = DATE('Y-m-d');		
		if($mrn!=""){
			
			$date = date('Y-m-d');
			$sql = "SELECT  person.pid, 
						person.name_real,
						TO_CHAR(perjanjian.tgl_janji ,'DD mon YYYY') as tgl_janji
				FROM perjanjian 
				INNER JOIN person ON perjanjian.doctor_id = person.pid
				WHERE perjanjian.pid = ".$mrn." AND person.is_doctor=TRUE 
                --add icep
                AND perjanjian.tgl_janji >= '$date'";			
			/*
            $navbar = new TeraNavBar($base);
        	$rs = $navbar->Execute($sql, $base->kcfg['maxnum2'], $base->kcfg['maxnum2']);
        	$links = $navbar->getLinks('all', 'on');
        	$nav = '';
            */
            $class ="odd";
			$rs = $base->dbQuery($sql);	
            //echo "<pre>".$sql."</pre>";	
			if(!$rs->EOF)	{
                /*
                foreach ($links as $link) {
               	    $nav .= $link . '&nbsp;&nbsp;';
	        	}
                $no = 1 + ($base->kcfg['maxnum2'] * ((int)$this->get_var('row', 0)));
                */
                $no=1;
				while(!$rs->EOF){
					//print_r($rs->fields);
	  				$tpl->assignDynamic('row',array(
	  					'NO' 		=> $no,
	  					'DATE' 		=> $rs->fields['tgl_janji'],
	  					'DESCRIPTION'	=> "Have an appoinment with ". $rs->fields['name_real'],
	  					'CLASS'		=> $class,
	  					'SID' 		=> MYSID,
                        
	  					));
	  					
	  				if($class=="odd")
	  					$class="even";
	  				elseif($class=="even")
	  					$class="odd";
	  				$tpl->parseConcatDynamic('row');
		                	$rs->moveNext();	  				
	  				$no++;
	  			}
	  		}
	  		else{
	  			$tpl->assign('row','');
	  		}
  		}
  		else{
  			$tpl->assign('row','');
		}					    	
            	$tpl->assign('PREVNEXT', '');//$tpl->assign('PREVNEXT', $nav);
                return $tpl;	
	}/*}}}*/
	
	function sub_form_add_special_notes($base)/*{{{*/
	{
		$tpl = $base->_get_tpl("crm.form_add_special_notes.html");
		$tpl->assign(array(
			'SID'	=>MYSID,
			'TITLE' => $base->getLang('Form Penambahan Catatan Spesial'),
			'NOTES' => $base->getLang('Catatan'),
			'CANCEL' => $base->getLang('Batal'),
			'SUBMIT' => $base->getLang('Simpan'),
			'PID' 	=>$this->get_var("pid"),
            'isi_kolom_catatan' => $base->getLang('Isi kolom catatan !'),///icep
			));
		
		$this->tpl = $tpl;
		
	}/*}}}*/

  function _special_notes($base)/*{{{*/
	{
		//$base->db->debug = true;
		$dp = new dateparse;
        $tpl = $base->_get_tpl("crm.special_notes.html");  
		$tpl->defineDynamicBlock('row');
		$mrn = $this->get_var('pid');		
		$tpl->assign('SID',MYSID);
		$tpl->assign('PID',$mrn);	
        //add icep
        $tpl->assign(array(
			'NO'		=> strtoupper($base->getLang('No.')),
            'DATE'		=> strtoupper($base->getLang('Tanggal')),
			'NOTE' 	    => strtoupper($base->getLang('Catatan')),
			'Add_Note' 	=> $base->getLang('Add Note'),
		));
        
		if($mrn!=""){
			$sql = "SELECT pid, notes,created_date
			FROM special_notes WHERE pid = '".$mrn."'";
			$class="type4";	
			$rs = $base->dbQuery($sql);
            $navbar = new TeraNavBar($base);
        	$rs = $navbar->Execute($sql, $base->kcfg['maxnum2'], $base->kcfg['maxnum2']);
        	$links = $navbar->getLinks('all', 'on');
        	$nav = '';
	    	$class=="odd";
            
			if(!$rs->EOF){
			    foreach ($links as $link) {
      	             $nav .= $link . '&nbsp;&nbsp;';
      	        } 
                $no = 1 + ($base->kcfg['maxnum2'] * ((int)$this->get_var('row', 0)));
				while(!$rs->EOF){
					$tpl->assignDynamic('row',array(
			  				'VNOTES' 	=> $rs->fields['notes'],
                            'VDATE'     => $dp->dbtstamp2stringlong($rs->fields['created_date']),	
                            'VNO'       => $no++,			
			  				'CLASS' 	=> $class,
			  				'SID' 		=> MYSID
			  		));
			  		
			  		if($class=="type2")
			  			$class="type4";		
			  		elseif($class=="type4")
			  			$class="type2";		
			  		$tpl->parseConcatDynamic('row');
			  		$rs->moveNext();
			  	}
		  	}
		  	else{
  				$tpl->assign('row','');
			}	  		
  		}
  		else{
  			$tpl->assign('row','');
		}				    	
            	$tpl->assign('PREVNEXT', $nav);
                return $tpl;	
	}/*}}}*/
	
 	function _treatment_history($base)/*{{{*/
	{
		//$base->db->debug = true;
		$tpl = $base->_get_tpl("crm.treatment_history.html");  
		$tpl->defineDynamicBlock('row');
		$tpl->assign(array(
			'DATE'		=> strtoupper($base->getLang('Tanggal')),
			'DOCTOR' 	=> strtoupper($base->getLang('Dokter')),
			'DEPARTMENT'=> strtoupper($base->getLang('Departemen')),
			'DIAGNOSE' 	=> strtoupper($base->getLang('Diagnosa')),
            'NOKUNJ'    => strtoupper($base->getLang('No.Reg')),
		));
		$mrn = $this->get_var('pid');
		$date_now = DATE('Y-m-d');		
# SQL iwenk, salah masih salah, edited by rio@terakorp.com
# Edit Date : Tue Nov 13 12:18:48 WIT 2007 
		/* 
       
    $sql = "SELECT TO_CHAR(perjanjian.tgl_janji,'DD mon YYYY') as tgl_janji,
				person.name_real,				
				icd10.nama
			FROM perjanjian
			INNER JOIN (person LEFT JOIN (regpatient LEFT JOIN 
			(patient_icd LEFT JOIN icd10 ON icd10.icdid = patient_icd.icdid)
			ON patient_icd.regpid = regpatient.regpid) ON person.pid = regpatient.pid)
	    ON person.pid = perjanjian.doctor_id			
			WHERE perjanjian.pid = '".$mrn."' AND person.is_doctor = TRUE
			ORDER BY perjanjian.tgl_janji";			
		*/
    // rem dulu query untuk nampilin ICD nya, 
    $sql2 = "SELECT date(a.reg_date) as tgl_janji,(SELECT b.name_short FROM department b WHERE b.did=a.current_dept_nr) as name_formal
                ,(SELECT (CASE WHEN c.name_nick IS NULL THEN c.name_real ELSE c.name_nick END ) FROM person c WHERE c.pid=a.doctor_id) as name_real
 --               ,(SELECT (CASE WHEN d.nama_lokal='' THEN d.kode ||' - '|| d.nama ELSE d.kode_lokal ||' - '||d.nama_lokal END)
--                    FROM icd10 d, patient_icd e WHERE d.icdid=e.icdid AND e.regpid=a.regpid) as icd
            FROM regpatient a
            WHERE a.pid={$mrn} ORDER BY a.reg_date DESC";
    //new query by icep 16-05-12        
    $sql = "SELECT date(a.reg_date) as tgl, (SELECT b.name_short FROM department b WHERE b.did=a.current_dept_nr) AS dept
                ,(SELECT z.name_real||' '||y.ir_code FROM person z,emp y WHERE z.pid=a.doctor_id AND z.pid=y.pid) AS doctor
                , a.create_id as pid_user, a.referrer_notes as diag_awal, a.v_counter 
                ,(SELECT i.nama FROM patient_icd pi, icd10 i WHERE i.icdid=pi.icdid AND pi.regpid=a.regpid ORDER BY pi.paid DESC LIMIT 1)as diag_akhir
                ,a.regpid,a.pid,a.discharge_date,is_discharged
		    FROM regpatient a
            WHERE pid='{$mrn}' 
                AND parent_regpid IS NULL 
               -- AND is_discharged='f'
            order by a.regpid DESC";
		$rs = $base->dbQuery($sql);	
        //echo "<pre>".$sql."</pre>";	
		$class="odd";		
	  if (!$rs->EOF) 
    {			
		    	while(!$rs->EOF){
		    	     //add icep 16-05-12
                    $tipe_2=$this->get_admit_type_name($base,$rs->fields['regpid']);	  
                    if($tipe_2=='Rawat Jalan')
                    {
                        $nilai_2='OP' . $rs->fields['v_counter'];
                        $no+=1;
                    }
                    else
                    {
                        $nilai_2='IP' . $rs->fields['v_counter'];
                        $ni+=1;
                    }
		    		$tpl->assignDynamic('row',array(
			    				'DATE' 		    => $rs->fields['tgl'],
			    				'DEPARTMENT' 	=> $rs->fields['dept'],
			    				'DOCTOR' 	    => $rs->fields['doctor'],
			    				'DIAGNOSE'      => $rs->fields['diag_akhir'],
			    				'CLASS'       	=> $class,
                                //add icep 16-05-12
                                'VNOREG'        => $s1.$this->get_admit_id($rs->fields['regpid']).$s2,
                                'PID'           => $rs->fields['pid'],
                                'REGPID'        => $rs->fields['regpid'],
                                'VTIPE'  => $nilai_2,
			    				'SID'           => MYSID
			    			));
			    	if($class=="odd")
		    			$class = "even";
		    		elseif($class=="even")
		    			$class = "odd";			    			
	    			$tpl->parseConcatDynamic('row');
		                $rs->moveNext();		               
		        }			    
		} 
		else 
    {
     		$tpl->assign('row', '');
    }	    	
  return $tpl;	
	}/*}}}*/
	
    /*
    * fungsi _concern_history [new version]
    * author icep@terakorp.com 16-05-12
    * fungsi versi baru untuk _concer_history dengan konsep lebih simple, karena untuk membuat concern tidak perlu membuat headernya dulu [rekomendasi dari pa rio]
    * jadi langsung pada intinya sehingga tidak kerja 2 kali, gitu katanya
    */
    function _concern_history($base)/*{{{*/
	{
	   
	   //$base->db->debug = true;
	   $tpl = $base->_get_tpl("crm.concern_header_history.html"); 
       $dp = new dateparse; 
	   $mrn = $this->get_var('pid');
	   $tpl->defineDynamicBlock('row');
       
       $tpl->assign(array(
            'PID'       => $mrn,
            'ID'		=> strtoupper($base->getLang('no.id')),
            'DATE_RECEIVED' => strtoupper($base->getLang('Tanggal Diterima')),
            'STATUS' 	=> strtoupper($base->getLang('Status')),
            'TYPE' 		=> strtoupper($base->getLang('Tipe')),
            'CATEGORY' 	=> strtoupper($base->getLang('Kategori')),
            'DOCTOR'	=> strtoupper($base->getLang('Doctor')),
            'FUNCTION'	=> strtoupper($base->getLang('Fungsi')),
            'Add_Concern'=> $base->getLang('Add Concern'),
            'Edit'      => ($base->getLang('Edit')),
	   ));
        
       if($mrn!=""){
            $sql = "SELECT a.cid,a.date_received,b.name AS type_name,d.name AS type_detail_name,c.name AS stc_name,a.detai_desc AS detail,e.regpid
                            ,(CASE WHEN a.status='1' THEN 'In progress' 
                    			   WHEN a.status='2' THEN 'Ready To Appove'        	
                            ELSE 'Done' END) AS status
                    FROM concern a 
                    	INNER JOIN concern_type b ON b.ct_id = a.ct_id
                        INNER JOIN concern_status c ON c.stc_id = a.stc_id
                        INNER JOIN concern_type_detail d ON d.ctd_id = a.ctd_id
                        LEFT JOIN concern_header e ON e.ch_id=a.ch_id
                    WHERE a.pid=$mrn ORDER BY a.cid DESC";
            $rs = $base->dbQuery($sql);
            if(!empty($this->P))	$arr=$this->P;
            	else if(!empty($this->Q))	$arr=$this->Q;
        	foreach($arr as $k => $v){
        		if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
        	} 
            
            $p = new TeraNavbar($base,'row');
        	$maxnum = 5;
        	$rs = $p->Execute($sql,$maxnum,$maxnum);
        	$l = "";
        	$links = $p->getlinks("all", "on");
        	for ($y = 0; $y < count($links); $y++)
        	{
        		$l .= $links[$y] . "&nbsp;&nbsp;";
        	}
        	$tpl->assign('PREVNEXT',$l);
            if($rs->EOF){
                $tpl ->assign("row","");
            }else{
                while(!$rs->EOF){
                    /*
                    $tipe_2=$this->get_admit_type_name($base,$rs->fields['regpid']);	echo $tipe_2;
                    if($tipe_2=='Rawat Jalan'){
                        $visit = 'OP'.$base->dbGetOne("SELECT v_counter FROM regpatient WHERE pid = ".$rs->fields['regpid']."");
                    }else{
                        $visit = 'IP'.$base->dbGetOne("SELECT a_counter FROM regpatient WHERE pid = ".$rs->fields['regpid']."");
                    }*/
                    $tpl->assignDynamic('row',array(
                        'VID'			=> $rs->fields['cid'],
                        'DATE'          => $dp->isodate2stringina($rs->fields['date_received']),
                        'VTYPE'         => $rs->fields['type_name'],
                        'VCATEGORY'     => $rs->fields['type_detail_name'],
                        'VSTATUS'       => $rs->fields['status'],//$rs->fields['stc_name'],
                        'VCID'          => $rs->fields['cid'],
                    ));
                    $tpl->parseConcatDynamic('row');
                    $rs->movenext();
                }
            }
       }else{
            $tpl->assign('row','');
       }
       return $tpl;
    }/*}}}*/
    
	function _concern_history_old_16_05_12($base)/*{{{*/
	{
		//$base->db->debug = true;
		$tpl = $base->_get_tpl("crm.concern_header_history.html");  
		$mrn = $this->get_var('pid');
		$tpl->defineDynamicBlock('row');
		$tpl->defineDynamicBlock('row');
		$tpl->assign(array(
			'ID'		=> strtoupper($base->getLang('no.id')),
			'DATE_RECEIVED' => strtoupper($base->getLang('Tanggal Diterima')),
			'STATUS' 	=> strtoupper($base->getLang('Status')),
			'TYPE' 		=> strtoupper($base->getLang('Tipe')),
			'CATEGORY' 	=> strtoupper($base->getLang('Kategori')),
			'VISIT'		=> strtoupper($base->getLang('Visit')),
			'DOCTOR'	=> strtoupper($base->getLang('Doctor')),
            'Add_Concern_Header'=> $base->getLang('Add Concern Header'),
		));
		
		if($mrn!=""){
			$tpl->assign(array('SID' => MYSID,
					   'PID' =>  $mrn
			));
			//$base->db->debug = true;
			$sql = "SELECT 	a.ch_id AS ch_id, 
						a.pid AS mrn, 
						get_doctor_name(regpatient.doctor_id) AS doctor, 
						regpatient.v_counter,
						regpatient.a_counter,
						regpatient.reg_type,
						date(a.date_received) as date_received
				FROM concern_header	 a		
			  INNER JOIN regpatient ON regpatient.regpid = a.regpid 
			 WHERE a.pid = ".$mrn." ORDER BY a.date_received DESC";
			
			$class="even";
			$rs = $base->dbQuery($sql);
			if(!$rs->EOF){
				while(!$rs->EOF)	{
					$visit = '';
					if($class=="odd"){
			  			$class=="even";	}
			  		elseif($class=="even"){
			  			$class=="odd";	
			  		}
					if($rs->fields['reg_type'] == 'A')
					{
						$visit = $rs->fields['reg_type'].$rs->fields['a_counter'];
					}
					else
					{
						$visit = $rs->fields['reg_type'].$rs->fields['v_counter'];
					}
			  		$tpl->assignDynamic('row',array(
			  				'ID' 		=> $rs->fields['ch_id'],
			  				'DATE' 		=> $rs->fields['date_received'],			  				
			  				'VVDOCTOR' 	=> $rs->fields['doctor'],
			  				'VVISIT' 	=> $visit,
			  				'SID' 		=> MYSID,
			  				'CLASS' 	=> $class
			  		));
			  		
			  		$tpl->parseConcatDynamic('row');
			  		$rs->movenext();
			  	}
			  }
	  		else{
	  			$tpl->assign('row','');
			}
  		}
  		else{
  			$tpl->assign('row','');
		}
							    	
            	return $tpl;	
	}/*}}}*/
	
	function _concern_history_old($base)/*{{{*/
	{
		//$base->db->debug = true;
		$tpl = $base->_get_tpl("crm.concern_history.html");  
		$mrn = $this->get_var('pid');
		$tpl->defineDynamicBlock('row');
		$tpl->defineDynamicBlock('row');
		$tpl->assign(array(
			'ID'		=> strtoupper($base->getLang('no.id')),
			'DATE_RECEIVED' => strtoupper($base->getLang('Tanggal Diterima')),
			'STATUS' 	=> strtoupper($base->getLang('Status')),
			'TYPE' 		=> strtoupper($base->getLang('Tipe')),
			'CATEGORY' 	=> strtoupper($base->getLang('Kategori'))
		));
		
		if($mrn!=""){
			$tpl->assign(array('SID' => MYSID,
					   'PID' =>  $mrn
			));
			//$base->db->debug = true;
			$sql = "SELECT 	concern.cid AS cid, 
					TO_CHAR(concern.date_received ,'DD mon YYYY') as date_received,
					concern.date_received AS date_received2,
					concern.due_date AS due_date,
					concern.due_day AS due_day,
					concern.actual_day AS actual_day,
					concern.close_date AS close_date,
					concern_type.name AS type_name,
					concern_type_detail.name AS type_detail_name,
					concern.stc_id AS stc_id,
					concern_status.name AS stc_name
			FROM concern			
			INNER JOIN concern_type ON concern_type.ct_id = concern.ct_id 
			INNER JOIN concern_status ON concern_status.stc_id = concern.stc_id 
			INNER JOIN concern_type_detail ON concern_type_detail.ctd_id = concern.ctd_id 
			WHERE concern.pid = ".$mrn." ORDER BY concern.date_received DESC";
			
			$class="even";
			$rs = $base->dbQuery($sql);
			if(!$rs->EOF){
				while(!$rs->EOF)	{
					if($class=="odd"){
			  			$class=="even";	}
			  		elseif($class=="even"){
			  			$class=="odd";	
			  		}
			  		$tpl->assignDynamic('row',array(
			  				'ID' 		=> $rs->fields['cid'],
			  				'DATE' 		=> $rs->fields['date_received'],			  				
			  				'STATUS' 	=> $rs->fields['stc_name'],
			  				'TYPE' 		=> $rs->fields['type_name'],
			  				'CATEGORY' 	=> $rs->fields['type_detail_name'],
			  				'SID' 		=> MYSID,
			  				'CLASS' 	=> $class
			  		));
			  		
			  		$tpl->parseConcatDynamic('row');
			  		$rs->movenext();
			  	}
			  }
	  		else{
	  			$tpl->assign('row','');
			}
  		}
  		else{
  			$tpl->assign('row','');
		}
							    	
            	return $tpl;	
	}/*}}}*/
	
    // modify by icep 14-05-12
	function sub_event_detail($base)/*{{{*/
	{
        $tpl = $base->_get_tpl("crm.event_detail.html");  
		$tpl->defineDynamicBlock('row');		
		$tpl->assign(array(
			'EVENT_T'	=> ($base->getLang('Nama Acara')),
			'DATE_T' 	=> ($base->getLang('Tanggal')),
			'DESCRIPTION_T'	=> ($base->getLang('Keterangan')),
			'NAME' 		=> ($base->getLang('Nama')),
			'ADDRESS' 	=> ($base->getLang('ALamat')),
			'PHONE' 	=> ($base->getLang('Telepon')),
			'REMARKS' 	=> ($base->getLang('No Hp')),
			'EVENT_DETAIL'	=> strtoupper($base->getLang('Rincian Acara')),
			'ADD_REGISTER'	=> ($base->getLang('Tambah Pendaftar')),
			'BACK' 		=> ($base->getLang('Kembali')),
			'REGISTERED_USERS'=> ($base->getLang('User Yang Terdaftar'))
		));
		
  		$eid = $this->get_var('eid');
  		$sql = "SELECT 	to_char(event.start_date,'DD Mon YYYY') as start_date,
	    			to_char(event.finish_date,'DD Mon YYYY') as finish_date,
	    			event.title,
	    			event.description,
	    			event.eid	    			
	    		FROM event	
	    		WHERE event.eid=$eid
	    	";	    		
	    	$rs = $base->dbQuery($sql);
	    	$tpl->assign(array(
	    		'TITLE' 	=> $rs->fields['title'],
	    		'DATE' 		=> $rs->fields['start_date']." - ". $rs->fields['finish_date'],
	    		'DESCRIPTION' 	=> $rs->fields['description'],
	    		'EID' 	=> $rs->fields['eid'],
	    		'SID' 		=> MYSID
	    	));
	    	
	    	$sql = "SELECT 	event_registration.name,
	    			event_registration.phone,
	    			event_registration.address,
	    			event_registration.remarks
	    			
	    		FROM event_registration 
	    		WHERE event_registration.eid=$eid
	    	";
	    	$rs2 = $base->dbQuery($sql);
	    	$no=1;
	    	$class="odd";
	    	if(!$rs2->EOF){
	    		while(!$rs2->EOF){
	    			$tpl->assignDynamic('row',array(
	    					'NO' 		=> $no,
	    					'NAME' 		=> $rs2->fields['name'],
	    					'ADDRESS' 	=> $rs2->fields['address'],
	    					'PHONE' 	=> $rs2->fields['phone'],
	    					'REMARKS' 	=> $rs2->fields['remarks'],
	    					'CLASS' 	=> $class,
	    					'SID' 		=> MYSID
	    			));
	    		if($class=="odd")
		    			$class = "even";
		    		elseif($class=="even")
		    			$class = "odd";	
	    		$tpl->parseConcatDynamic('row');
	    		$rs2->movenext();
	    		$no++;
	    		}
		}
		else{
			$tpl->assign('row', '');
		}
	    	
            	$this->tpl = $tpl;	
	}/*}}}*/
	
	//-----cetak event detail
	function sub_print_event_detail($base)/*{{{*/
	{
	
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=report_event.xls');
		$tpl=$base->_get_tpl('crm.print_event_detail.html');
		
		$filename 	= $base->kcfg['basedir']."/images/style.css";
		$fd 		= fopen ($filename, "r");
		$css 		= fread ($fd, filesize ($filename));
		fclose ($fd);
		
		$tpl->assign('STYLE.CSS'	, $css);
		$rs = $base->dbquery($sql);
		
		$eid = $this->get_var('eid');
  		$sql = "SELECT 	event.title,event.eid	    			
	    		FROM event	
	    		WHERE event.eid=$eid
	    	";	    		
	    	$rs = $base->dbQuery($sql);
	    	$tpl->assign(array(
	    		'TITLE' 	=> $rs->fields['title'],
	    		'EID' 	=> $rs->fields['eid'],
	    		'SID' 		=> MYSID
	    	));
			
		$tpl->defineDynamicBlock('row');		
		$tpl->assign(array(
			'NAME' 		=> ($base->getLang('Nama')),
			'ADDRESS' 	=> ($base->getLang('ALamat')),
			'PHONE' 	=> ($base->getLang('Telepon')),
			'REMARKS' 	=> ($base->getLang('No Hp')),
			'REGISTERED_USERS'=> ($base->getLang('User Yang Terdaftar')),
            'EVENT_DETAIL'	=> strtoupper($base->getLang('Rincian Acara')),
		));
		
  		$eid = $this->get_var('eid');
  	
	    	$sql = "SELECT 	event_registration.name,
	    			event_registration.phone,
	    			event_registration.address,
	    			event_registration.remarks
	    			
	    		FROM event_registration 
	    		WHERE event_registration.eid=$eid
	    	";
	    	$rs2 = $base->dbQuery($sql);
	    	$no=1;
	    	$class="odd";
	    	if(!$rs2->EOF){
	    		while(!$rs2->EOF){
	    			$tpl->assignDynamic('row',array(
	    					'NO' 		=> $no,
	    					'NAME' 		=> $rs2->fields['name'],
	    					'ADDRESS' 	=> $rs2->fields['address'],
	    					'PHONE' 	=> $rs2->fields['phone'],
	    					'REMARKS' 	=> $rs2->fields['remarks'],
	    					'CLASS' 	=> $class,
	    					'SID' 		=> MYSID
	    			));
	    		if($class=="odd")
		    			$class = "even";
		    		elseif($class=="even")
		    			$class = "odd";	
	    		$tpl->parseConcatDynamic('row');
	    		$rs2->movenext();
	    		$no++;
	    		}
		}
		else{
			$tpl->assign('row', '');
		}
	    	
            	$this->tpl = $tpl;	
	}/*}}}*/
	
	//------------
    
    //last modify by icep 14-05-12
	function sub_popup_patient($base)/*{{{*/
	{	
		//$base->db->debug = true;
		$tpl = $base->_get_tpl("crm.popup_patient.html");  		
  		$tpl->defineDynamicBlock('row');
  		$nm = trim($this->get_var('nm'));
  		$tpl->assign(array(
  			'TITLE_TITLE' 	=> strtoupper($base->getLang('Daftar Pasien Yang Bisa Digunakan')),
	    		'MRN' 		=> $base->getLang('No. Rm'),
	    		'NAME' 		=> $base->getLang('Nama'),
	    		'GENDER' 	=> $base->getLang('Jenis Kelamin'),
	    		'ADDRESS' 	=> $base->getLang('Alamat'),
	    		'PHONE' 	=> $base->getLang('Telepon'),
	    		'MOBILE' 	=> $base->getLang('No Hp'),
	    		'ADD' 		=> $base->getLang('Gunakan'),
	    		'SELECT' 	=> $base->getLang('Pilih'),
	    		'FILTER' 	=> $base->getLang('Search'),
	    		'CLOSE' 	=> $base->getLang('Tutup'),
                'Search_Name' => $base->getLang('Name'),
	    		'SID' 		=> MYSID
	    	));
  		$navbar = new TeraNavBar($base);
        	
        	if($nm==""){
  			$sql ="SELECT pid,name_real, addr_str, ph_nr, mobile_nr,sex 
  				FROM person WHERE is_doctor=FALSE and pid > 1
  			";
  			$a=100;
  			$b=5;
  			$rs = $navbar->Execute($sql, $a, $b);
  			$links = $navbar->getLinks('all', 'on');
        		$nav = '';
  		}
  		else{
  			$a='';
  			$b='';
  			/*$sql ="SELECT pid,name_real, addr_str, ph_nr, mobile_nr,sex 
  				FROM person WHERE is_doctor=FALSE AND name_real LIKE '%$nm%'
  			";*/
            //by icep
            $sql ="SELECT pid,name_real, addr_str, ph_nr, mobile_nr,sex 
  				FROM person WHERE is_doctor=FALSE AND lower(name_real) LIKE lower('%$nm%')
  			";
  			$rs = $base->dbQuery($sql);
  		}
  		
  		if(!$rs->EOF){ 
  			if($nm==""){
  				foreach ($links as $link) {
	                		$nav .= $link . '&nbsp;&nbsp;';
	        		}	
	        		$no = 1 + ($a * ((int)$this->get_var('row', 0))); 			
	        	}
	        	$class="odd";
	        	
  			while(!$rs->EOF){
  				if($rs->fields['sex']=="m")
	        			$img = "<img src=\"images/male.gif\" border=\"0\">";
	        		else
	        			$img = "<img src=\"images/female.gif\" border=\"0\">";
  				$tpl->assignDynamic('row',array(
  						'MRN' 		=> $rs->fields['pid'],
  						'GENDER' 	=> $img,
  						'SEX' 		=> $rs->fields['sex'],
  						'NAME' 		=> $rs->fields['name_real'],
		  				'ADDRESS' 	=> $rs->fields['addr_str'],
		  				'PHONE' 	=> $rs->fields['ph_nr'],
		  				'MOBILE' 	=> $rs->fields['mobile_nr'],
		  				'CLASS' 	=> $class,
		  				'SID' 		=> MYSID
  				));
  				if($class=="odd")
		    			$class = "even";
		    		elseif($class=="even")
		    			$class = "odd";
  				$tpl->parseConcatDynamic('row'); 				
  				$rs->movenext();
  				if($nm=="")
  					$no++;
  			}
  			if($nm==""){
  				$tpl->assign('PREVNEXT', $nav);
            }else{
                $tpl->assign('PREVNEXT', '');    
            }
  		}
  		else{
  			$tpl->assign('row', '');
  			$tpl->assign('PREVNEXT', '');
  		}
  		
  		$this->tpl = $tpl;	
	}/*}}}*/
	
	function sub_event_registration_add($base)/*{{{*/
	{	
		$eid = $this->get_var('eid');
		$mrn = $this->get_var('mrn');
		$name = $this->get_var('name');
		$gender = $this->get_var('gender');
		$addr = $this->get_var('addr');
		$phone = $this->get_var('phone');
		$mobile = $this->get_var('mobile');
		$remarks = $this->get_var('remarks');
		$created_id = $_SESSION['userdata']->pid;
		$created_date = date('Y-m-d H:i:s');
		//$base->db->debug = true;
		
		$rec["eid"]=$eid;
		if($mrn==''){						
			$rec["is_patient"]="FALSE";			
		}
		else{			
			$rec["is_patient"]="TRUE";			
		}
		
		$rec["name"]=$name;
		$rec["sex"]=$gender;
		$rec["address"]=$addr;
		$rec["phone"]=$phone;
		$rec["mobile"]=$mobile;
		$rec["remarks"]=$remarks;
		$rec["created_id"]=$created_id;
		$rec["created_date"]=$created_date;
				
		$sql = "SELECT * FROM event_registration WHERE 1=2";
		$rs  = $base->dbQuery($sql);
		$sql = $base->db->GetInsertSQL($rs, $rec);
		$rs2 = $base->dbQuery($sql);
		
		//die();
		die("<script language>alert('".$base->getLang('Data sudah disimpan')."');window.location.replace('?mod=crm&cmd=event_detail&eid=$eid&SID=MYSID');</script>");
		//header('location: ?mod=crm&cmd=event_detail&eid='.$eid.'&SID='.MYSID);
		
            	$this->tpl = $tpl;	
	}/*}}}*/
	
	function sub_special_notes_add($base)/*{{{*/
	{			
		//$base->db->debug = true;
		$mrn = $this->get_var('pid');
		$notes = $this->get_var('notes');
		$created_id = $_SESSION['userdata']->pid;
		$created_date = date('Y-m-d H:i:s');		
		$sql = "SELECT nextval('snid_seq')";
		$rs_seq = $base->dbGetOne($sql);
		
		$rec["snid"]=$rs_seq;
		$rec["pid"]=$mrn;
		$rec["notes"]=$notes;
		$rec["created_id"]=$created_id;
		$rec["created_date"]=$created_date;
				
		$sql = "SELECT * FROM special_notes WHERE 1=2";
		$rs  = $base->dbQuery($sql);
		$sql = $base->db->GetInsertSQL($rs, $rec);
		$rs2 = $base->dbQuery($sql);
		
		//die();
		//die("<script language>alert('Data has been saved');window.location.replace('?mod=patient_detail&cmd=patient_detail&pid=$mrn&SID=MYSID');  /script>");
		die("<script language>alert('".$base->getLang('Data sudah disimpan')."');window.opener.location.reload('?mod=patient_detail&pid=$mrn&SID=MYSID');window.close();</script>");
		//header('location: ?mod=crm&cmd=event_detail&eid='.$eid.'&SID='.MYSID);		
            	$this->tpl = $tpl;	
	}/*}}}*/
	
	function convertDateToDB($dt)/*{{{*/
	{
		if (empty($dt)) {
			return '';
		} else {
			$tgl = explode('/', $dt);
			$tanggal = $tgl[2].'-'.$tgl[1].'-'.$tgl[0];
			return $tanggal;
		}
	}/*}}}*/
	
	function convertDBToDate($dt)/*{{{*/
	{
		if (empty($dt)) {
			return '';
		} else {
			$tgl = explode('-', $dt);
			$tanggal = $tgl[2].'/'.$tgl[1].'/'.$tgl[0];
			return $tanggal;
		}
	}/*}}}*/
	
	function sub_concern_history_add($base)/*{{{*/
	{	
		//$base->db->debug = true;		
		$mrn = $this->get_var('pid');
		$cid = $this->get_var('cid');
		$did = $this->get_var('did');
		$description = $this->get_var('description');
		$resolution = $this->get_var('actiontaken');
		$ffolowup = $this->get_var('ffollowup');
		$suggestion = $this->get_var('suggestion');
		$status = $this->get_var('status');
		$ct_id = $this->get_var('ct_id');
		$ctd_id = $this->get_var('ctd_id');
		$originator = $this->get_var('originator');
		$date_received = $this->get_var('date_received12');//$this->convertDateToDB($this->get_var('date_received12'));//edit icep
		$due_date = $this->convertDateToDB($this->get_var('due_date'));
		$close_date = $this->get_var('close_date');//$this->convertDateToDB($this->get_var('close_date'));//edit icep
		$time_received = $this->get_var('time_recevied');
		$due_day = $this->get_var('due_day');
		$actual_day = $this->get_var('actual_day');
		$pr_id = $this->get_var('pr_id');
		$stc_id = "1";
		$created_id = $_SESSION['userdata']->pid;
		$created_date = date('Y-m-d H:i:s');
		$chid = $this->get_var('chid');
		
		if($ct_id=="" && $ctd_id="" && $did=="" && $pr_id=="" && $contact=="" && $originator=="" 
			&& $date_received=="" && $close_date=="" && $due_date=="" && $time_received=="" 
			&& $due_day=="" && $actual_day=="" && $pr_id=="" && $description=="" && $resolution=="")			
		{
				die("<script language>alert('".$base->getLang('Data harus lengkap')."');window.location.replace('?mod=form_add_concern_history&cmd=form_concern_history&eid=$eid&SID=MYSID');</script>");
		}
		
		$rec["cid"]=$cid;
		$rec["pid"]=$mrn;
		$rec["did"]=$did;
		$rec["stc_id"]=$stc_id;
		$rec["detai_desc"]=$description;
		$rec["resolution"]=$resolution;
		$rec["ct_id"]=$ct_id;
		$rec["ctd_id"]=$ctd_id;
		$rec["originator"]=$originator;
		$rec["date_received"]=$date_received;
		$rec["due_date"]=$due_date;
		$rec["close_date"]=$close_date;
		$rec["time_received"]=$time_received;
		$rec["due_day"]=$due_day;
		$rec["actual_day"]=$actual_day;
		$rec["pr_id"]=$pr_id;
		$rec["ch_id"]=$chid;
		$rec["follow_up"]=$ffolowup;
		$rec["suggestion"]=$suggestion;
		$rec["status"]=$status;
		
		if($this->get_var('do')=="edit")
		{
			$rec["modified_id"]=$created_id;
			$rec["modified_date"]=$created_date;
		  $sql = "SELECT * FROM concern WHERE cid='{$cid}'";
		  $rs  = $base->dbQuery($sql);
		  $sql = $base->db->GetUpdateSQL($rs, $rec); 
		}
		else
		{
			$rec["created_id"]=$created_id;
			$rec["created_date"]=$created_date;
			  $sql = "SELECT * FROM concern WHERE 1=2";
			  $rs  = $base->dbQuery($sql);
			  $sql = $base->db->GetInsertSQL($rs, $rec);
		}
		$rs2 = $base->dbQuery($sql);
		
		if($this->get_var('do')=="add")
		{
			$sql = "SELECT 	person.pid,	person.name_real FROM person WhERE person.pid=$mrn";
			$rs = $base->dbQuery($sql);
			
			$sqlctype = "SELECT a.name as detailname,b.name as typename FROM concern_type_detail a,concern_type b WHERE a.ct_id = b.ct_id and ctd_id=$ctd_id";
			$rsctype = $base->dbQuery($sqlctype);
		
			$sqlheader = "select a.detai_desc,resolution ,get_department_name(b.current_dept_nr) as department,b.current_dept_nr,b.a_counter as acounter,b.v_counter as 				
						  vcounter, b.reg_type as regtype,get_doctor_name(b.doctor_id) as doctor,b.reg_date as regdate,b.discharge_date as dischargedate, b.current_bed_nr,  a.date_received
						from concern_header a, regpatient b where a.regpid = b.regpid and ch_id = $chid";
			$rsheadr = $base->dbQuery($sqlheader);

			if($rsheadr->fields['current_dept_nr'] == '5')
			{
				$sqlroom = "select a.bed_prefix as bed, b.room_location as kelas, b.room_prefix as kamar
						from hotel_bed a, hotel_room b where a.hrid = b.hrid and hbid = ".$rsheadr->fields['current_bed_nr'];
				$rshroom = $base->dbQuery($sqlroom);
				
				$room = $rshroom->fields['bed'].'/'.$rshroom->fields['kamar'].'/'.$rshroom->fields['kelas'];
			}
			else
			{	
				$room = '-';
			}
			if($rsheadr->fields['regtype'] == 'A')
			{
				$visit = $rsheadr->fields['regtype'].$rsheadr->fields['acounter'];
			}
			else
			{	
				$visit = $rsheadr->fields['regtype'].$rsheadr->fields['vcounter'];
			}
			//cek icep, file swift.php nya gak ada, itu buat library mailnya
			//-------------------------- Swift Mailer
			//Load in the files we'll need
			//on server
			require_once "/var/www/teramedik/classes/Swift/Swift.php";
			require_once "/var/www/teramedik/classes/Swift/Swift/Connection/SMTP.php";
			// on lokal
			//require_once "D:\Shared\Mailer\Swift-3.3.3-php4\lib\Swift.php";
			//require_once "D:\Shared\Mailer\Swift-3.3.3-php4\lib\Swift\Connection\SMTP.php";
			 
			//Start Swift
			$swift =& new Swift(new Swift_Connection_SMTP("192.168.1.4"));
			 
			//Create the message
			/*$body = "Dear All <br>
			At " .$date_received ." Customer Service Received complain From ".$rs->fields['name_real']. " (".$mrn."), With Detail : <br><br>Detail Registration : <br>1. Visit	: ".$visit." <br>2. Department 	: ". $rsheadr->fields['department']."<br>3. Room	: ".$room."<br><br>Complain : <br>'". $description ."' <br> <br> Detail Complain : <br>'".$rsheadr->fields['detai_desc']."'<br><br> Detail Resolution : <br>'".$rsheadr->fields['resolution']."'<br><br>
			
			$resolution
			Thanks <br>
			Marketing
			"; */
			
			$body = "Dear All <br>
			At " .$date_received ." Customer Service Received complain From ".$rs->fields['name_real']. " (".$mrn."), With Detail : <br><br>Detail Registration : <br>1. Visit	: ".$visit." <br>2. Department 	: ". $rsheadr->fields['department']."<br>3. Room	: ".$room."<br><br>Complain : <br>'". $description ."' <br> <br> Detail Complain : <br>'".$rsheadr->fields['detai_desc']."'<br><br> Detail Resolution : <br>'".$resolution."'<br><br>
			
			
			Thanks <br>
			Marketing
			"; 
			
			$message =& new Swift_Message("Patient Complain '".$rsctype->fields['typename']."' about '".$rsctype->fields['detailname']."'", $body, "text/html");
			$priority = array(1,3,5);
			$message->setPriority($priority[$pr_id-1]);
	
			
			//Start a new list
			$recipients =& new Swift_RecipientList();
			//$base->db->debug=true;
			/*$sqlemail = "SELECT * FROM email_list 			
				WHERE rid=$ctd_id and rable='concern_type_detail' and rcolumn ='ctd_id'";
			$rsemail = $base->dbQuery($sqlemail);
			//$base->db->debug=false;
			if(!$rsemail->EOF)
			{
				if($rsemail->fields['toemail'] != '-')
				{
					$toemail = unserialize($rsemail->fields['toemail']);
					foreach($toemail as $v => $k)
					{
						$recipients->addTo($k);
					}
				}
				if($rsemail->fields['toid'] != '-')
				{
					$toid = unserialize($rsemail->fields['toid']);
					foreach($toid as $a => $b)
					{
						$sqltoid = "SELECT email,name_real FROM person WHERE pid=$b ";
						$rstoid = $base->dbQuery($sqltoid);
						$recipients->addTo($rstoid->fields['email'],$rstoid->fields['name_real']);
					}
				}
				if($rsemail->fields['ccemail'] != '-')
				{
					
					$ccemail = unserialize($rsemail->fields['ccemail']);
					foreach($ccemail as $c => $d)
					{
						echo $d." / ".$rsemail->fields['ccemail'];
						$recipients->addCc($d);
					}
					//break;
				}
				
					
				if($rsemail->fields['ccid'] != '-')
				{
					$ccid = unserialize($rsemail->fields['ccid']);
					foreach($ccid as $e => $f)
					{
						$sqlccid = "SELECT email,name_real FROM person WHERE pid=$f ";
						$rsccid = $base->dbQuery($sqlccid);
						$recipients->addCc($rsccid->fields['email'],$rsccid->fields['name_real']);
					}
				}
			}*/
			$recipients->addTo("fida@brawijaya.com");
			//$recipients->addTo("guswinda@brawijaya.com");
			//$recipients->addTo("safalina@brawijaya.com");
			$recipients->addBcc("kris@brawijaya.com");
			$recipients->addCc("marketing@brawijaya.com");
			$recipients->addCc("rima@brawijaya.com");
			if(!$recipients->null)
			{
				if ($swift->send($message, $recipients, "marketing@brawijaya.com")) echo "Sent";
				else echo "Failed";
			}
			//--------------------------*/
		}
		else if($this->get_var('do')=="edit" && $this->get_var('status')=="3")
		{
			//$base -> db -> debug = true;
			$sql = "SELECT 	person.pid,	person.name_real FROM person WhERE person.pid=$mrn";
			$rs = $base->dbQuery($sql);
			
			$sqlctype = "SELECT a.name as detailname,b.name as typename FROM concern_type_detail a,concern_type b WHERE a.ct_id = b.ct_id and ctd_id=$ctd_id";
			$rsctype = $base->dbQuery($sqlctype);
		
			$sqlheader = "select a.detai_desc,resolution ,get_department_name(b.current_dept_nr) as department,b.current_dept_nr,b.a_counter as acounter,b.v_counter as 				 vcounter, b.reg_type as regtype,get_doctor_name(b.doctor_id) as doctor,b.reg_date as regdate,b.discharge_date as dischargedate, b.current_bed_nr,  a.date_received from concern_header a, regpatient b where a.regpid = b.regpid and ch_id = $chid";
			$rsheadr = $base->dbQuery($sqlheader);

			if($rsheadr->fields['current_dept_nr'] == '5')
			{
				$sqlroom = "select a.bed_prefix as bed, b.room_location as kelas, b.room_prefix as kamar
						from hotel_bed a, hotel_room b where a.hrid = b.hrid and hbid = ".$rsheadr->fields['current_bed_nr'];
				$rshroom = $base->dbQuery($sqlroom);
				
				$room = $rshroom->fields['bed'].'/'.$rshroom->fields['kamar'].'/'.$rshroom->fields['kelas'];
			}
			else
			{	
				$room = '-';
			}
			if($rsheadr->fields['regtype'] == 'A')
			{
				$visit = $rsheadr->fields['regtype'].$rsheadr->fields['acounter'];
			}
			else
			{	
				$visit = $rsheadr->fields['regtype'].$rsheadr->fields['vcounter'];
			}
			//$base -> db -> debug = false;
			//-------------------------- Swift Mailer
			//Load in the files we'll need
			//on server
			 require_once "/var/www/teramedik/classes/Swift/Swift.php";
			 require_once "/var/www/teramedik/classes/Swift/Swift/Connection/SMTP.php";
			// on lokal
			//require_once "D:\Shared\Mailer\Swift-3.3.3-php4\lib\Swift.php";
			//require_once "D:\Shared\Mailer\Swift-3.3.3-php4\lib\Swift\Connection\SMTP.php";
			 
			//Start Swift
			$swift =& new Swift(new Swift_Connection_SMTP("192.168.1.4"));
			 
			//Create the message
			//$body = "Dear All <br>
			//At " .$date_received ." Customer Service Received complain From ".$rs->fields['name_real']. " (".$mrn."), With Detail : <br><br>Detail Registration : <br>1. Visit	: ".$visit." <br>2. Department 	: ". $rsheadr->fields['department']."<br>3. Room	: ".$room."<br><br>Complain : <br>'". $description ."' <br> <br> Detail Complain : <br>'".$rsheadr->fields['detai_desc']."'<br><br> Detail Resolution : <br>'".$rsheadr->fields['resolution']."'<br><br>
			
			 /*$body = "Dear All <br>
			 Status Complain From ".$rs->fields['name_real']. " (".$mrn."), With Detail : <br><br>Detail Registration : <br>1. Visit	: ".$visit." <br>2. Department 	: ". $rsheadr->fields['department']."<br>3. Room	: ".$room."<br><br>Complain : <br>'". $description ."' <br> <br> Detail Complain : <br>'".$rsheadr->fields['detai_desc']."'<br><br> Detail Resolution : <br>'".$rsheadr->fields['resolution']."'<br><br>Detail Follow Up : <br>'".$ffolowup."'<br><br>Detail Suggestion : <br>'".$suggestion."'<br><br> Status Complain Done (With Authorization  : ".$base->dbGetOne("select Name_real from person where pid = $created_id")."). <br><br>
			
			Thanks <br>
			Marketing
			"; */
			
			 $body = "Dear All <br>
			 Status Complain From ".$rs->fields['name_real']. " (".$mrn."), With Detail : <br><br>Detail Registration : <br>1. Visit	: ".$visit." <br>2. Department 	: ". $rsheadr->fields['department']."<br>3. Room	: ".$room."<br><br>Complain : <br>'". $description ."' <br> <br> Detail Complain : <br>'".$rsheadr->fields['detai_desc']."'<br><br> Detail Resolution : <br>'".$resolution."'<br><br>Detail Follow Up : <br>'".$ffolowup."'<br><br>Detail Suggestion : <br>'".$suggestion."'<br><br> Status Complain Done (With Authorization  : ".$base->dbGetOne("select Name_real from person where pid = $created_id")."). <br><br>
			
			Thanks <br>
			Marketing
			"; 
			
			//$message =& new Swift_Message("Another Complain", "My body");
			$message =& new Swift_Message("Complain '".$rsctype->fields['typename']."' about '".$rsctype->fields['detailname']."' Status", $body, "text/html");
			$priority = array(1,3,5);
			$message->setPriority($priority[$pr_id-1]);
	
			
			//Start a new list
			$recipients =& new Swift_RecipientList();
			//$base->db->debug=true;
			/*$sqlemail = "SELECT * FROM email_list 			
				WHERE rid=$ctd_id and rable='concern_type_detail' and rcolumn ='ctd_id'";
			$rsemail = $base->dbQuery($sqlemail);
			//$base->db->debug=false;
			if(!$rsemail->EOF)
			{
				if($rsemail->fields['toemail'] != '-')
				{
					$toemail = unserialize($rsemail->fields['toemail']);
					foreach($toemail as $v => $k)
					{
						$recipients->addTo($k);
					}
				}
				if($rsemail->fields['toid'] != '-')
				{
					$toid = unserialize($rsemail->fields['toid']);
					foreach($toid as $a => $b)
					{
						$sqltoid = "SELECT email,name_real FROM person WHERE pid=$b ";
						$rstoid = $base->dbQuery($sqltoid);
						$recipients->addTo($rstoid->fields['email'],$rstoid->fields['name_real']);
					}
				}
				if($rsemail->fields['ccemail'] != '-')
				{
					
					$ccemail = unserialize($rsemail->fields['ccemail']);
					foreach($ccemail as $c => $d)
					{
						echo $d." / ".$rsemail->fields['ccemail'];
						$recipients->addCc($d);
					}
					//break;
				}
				
					
				if($rsemail->fields['ccid'] != '-')
				{
					$ccid = unserialize($rsemail->fields['ccid']);
					foreach($ccid as $e => $f)
					{
						$sqlccid = "SELECT email,name_real FROM person WHERE pid=$f ";
						$rsccid = $base->dbQuery($sqlccid);
						$recipients->addCc($rsccid->fields['email'],$rsccid->fields['name_real']);
					}
				}
			}*/
			$recipients->addTo("fida@brawijaya.com");
			//$recipients->addTo("guswinda@brawijaya.com");
			//$recipients->addTo("safalina@brawijaya.com");
			$recipients->addBcc("kris@brawijaya.com");
			$recipients->addCc("marketing@brawijaya.com");
			$recipients->addCc("rima@brawijaya.com");
			if(!$recipients->null)
			{
				if ($swift->send($message, $recipients, "marketing@brawijaya.com")) echo "Sent";
				else echo "Failed";
			}
			//--------------------------*/
		}
			
		die("<script language>alert('".$base->getLang('Data sudah disimpan')."');window.opener.location.reload('?mod=patient_detail&pid=$mrn&SID=MYSID');window.close();</script>");
		//header('location: ?mod=crm&cmd=event_detail&eid='.$eid.'&SID='.MYSID);
		
        $this->tpl = $tpl;	
	}/*}}}*/

	function sub_crm_report_old230512($base)/*{{{*/
	{
		//$tpl = $base->_get_tpl("crm.report_list.html");  		
  		//$tpl->defineDynamicBlock('row');  		
  				
		//$tpl = $base->_get_tpl("crm.report_by_type.html");
		$tpl = $base->_get_tpl("crm.report_list.html");
		$tpl->defineDynamicBlock('data1');
		$tpl->defineDynamicBlock('data2');
		$tpl->defineDynamicBlock('data3');
		$tpl->defineDynamicBlock('data4');
		$tpl->defineDynamicBlock('data5');
		$tpl->defineDynamicBlock('data6');
		include("graph/FusionCharts.php");		
		include 'graph/FC_Colors.php';
		$dp = new dateparse;
		$dt = $this->fill_date_options($base,$tpl);		
		
		$tpl->assign(array(
			'REPORT'  	=> strtoupper($base->getLang('Laporan')),
			'TITLE1' 	=> $base->getLang('Laporan Berdasarkan Tipe'),
			'TITLE2' 	=> $base->getLang('Laporan Berdasarkan Bulan'),
			'TITLE3' 	=> $base->getLang('Laporan Berdasarkan Kategori'),
			'TYPE'  	=> $base->getLang('Tipe'),
			'SERVICES'  	=> $base->getLang('Pelayanan'),
			'TYPE1'  	=> $base->getLang('Tipe'),
			'TYPE2'  	=> $base->getLang('Tipe'),
			'TYPE3'  	=> $base->getLang('Tipe'),
			'CATEGORY'  	=> $base->getLang('Kategori'),
			'MONTH'  	=> $base->getLang('Bulan'),
			'QTY1'  	=> $base->getLang('Jumlah'),
			'QTY2'  	=> $base->getLang('Jumlah'),
			'QTY3'  	=> $base->getLang('Jumlah'),
			'QTY4'  	=> $base->getLang('Jumlah'),
			'PERIODA'	=> $base->getLang('Perioda'),
			'Tampil'	=> $base->getLang('Tampil'),
			
		));
		// TYPE ******************************************************************************
		// TYPE ******************************************************************************
		$sql = "SELECT ct_id,name FROM concern_type ORDER BY name";
		$rs = $base->dbQuery($sql);
		$no=0;		
		$strXML  = "";
		$strXML .= "<chart caption='Report By Type' xAxisName='TYPE' yAxisName='QTY' showValues='0' formatNumberScale='0' showBorder='1'>";
		while(!$rs->EOF){
			$sql2 = "SELECT COUNT(a.ct_id) AS qty
					FROM concern a,concern_type_detail b 
					WHERE a.ctd_id=b.ctd_id AND a.ct_id = ".$rs->fields['ct_id']."
					and date(a.date_received) between '{$dt['start']}' and '{$dt['end']}'
					and a.is_approve = 't'
			";
			echo "<pre>".$sql2."</pre>";
			$rs2 = $base->dbGetOne($sql2);
				if(!$rs2 == 0)
				{
					$ct_id = $rs->fields['ct_id'];
					/*$tpl->assignDynamic('data1',array(
						'NAME' => $rs->fields['name'],
						'VALUE' => $rs2,
						'COLOR' => $strColor[$no],
						'LINK' 	=> "jump.php?concern_type_id=$ct_id"
					));*/
					//$tpl->parseConcatDynamic('data1');
					$tpl->assignDynamic('data2',array(
						'NAME' 	=> $rs->fields['name'],
						'VALUE' => $rs2,
						'COLOR' => $strColor[$no],
						//'LINK' 	=> "jump.php?concern_type_id=$ct_id",
						'LINK' 	=> "jump.php?concern_type_id=$ct_id%26d=".$this->get_var('d')."%26m=".$this->get_var('m')."%26y=".$this->get_var('y')."%26d2=".$this->get_var('d2')."%26m2=".$this->get_var('m2')."%26y2=".$this->get_var('y2'),
					));
					$tpl->parseConcatDynamic('data2');
					//$strXML .= "<set label='".$rs->fields['name']."'value='".$rs2."' />";
				
					$strXML .= "<set label='".$rs->fields['name']."' value='".$rs2."' link='jump.php?concern_type_id=$ct_id'&d='".$this->get_var('d')."'&m='".$this->get_var('m')."'&y='".$this->get_var('y')."'&d2='".$this->get_var('d2')."'&m2='".$this->get_var('m2')."'&y2='".$this->get_var('y2')."' />";
					$tpl->assign('vhidden', '');
				}	
				else
				{
					$tpl->assign('vhidden', 'hidden');
				}
				$rs->movenext();
				$no++;				
					
		}
		$strXML .= "</chart>";
		//echo renderChartHTML("style/Column3D.swf", "", $strXML, "myNext", 300, 250, false);
		//$graph_by_type = renderChartHTML("charts/Column3D.swf", "", $strXML, "myNext", 450, 375, false);
		//$graph_by_type = renderChartHTML("style/Column3D.swf", "", $strXML, "myNext", 450, 375, false);
		$tpl->assign('GRAPH_BY_TYPE', $graph_by_type);
		
		// CATEGORY DETAIL ******************************************************************
		// CATEGORY DETAIL ******************************************************************
		if($this->get_var('concern_type_id')=="")
		{
				$ct_id =20; // hardcoded supaya tidak kosong
		}
		else
		{
				$ct_id = $this->get_var('concern_type_id');
		}
			$sql_2 = "SELECT ctd_id,name 
					FROM concern_type_detail 
					WHERE ct_id=$ct_id 
					ORDER BY name
				";
			$rs_2 = $base->dbQuery($sql_2);			
			$no=0;								
			
			$strXML  = "";
			$strXML .= "<chart caption='Report By Category' xAxisName='TYPE' yAxisName='QTY' showValues='1' formatNumberScale='1' showBorder='0'>";
			$i=0;
      $tpl->assign('VCAT', $base->dbGetOne("SELECT name FROM concern_type WHERE ct_id={$ct_id}"));
      //if($rs_2==EOF)
      //{
      //  $tpl->assign('NAME2', "");
      //}
			while(!$rs_2->EOF){				
				$sql3 = "SELECT b.name,COUNT(a.ctd_id) AS qty
						FROM concern a,concern_type_detail b 
						WHERE a.ctd_id=b.ctd_id AND a.ctd_id = ".$rs_2->fields['ctd_id']."
						and date(a.date_received) between '{$dt['start']}' and '{$dt['end']}'
						and a.is_approve = 't'
            GROUP BY b.name";
				$rs_3 = $base->dbQuery($sql3);				
				$tpl->assignDynamic('data3',array(
					'NAME' => str_replace("&", "%26", $rs_3->fields['name']),
					'VALUE' => $rs_3->fields['qty'],
					'NAME2' => str_replace("&", "%26", $rs_2->fields['name']),
					'COLOR' => $strColor[$i]
				));
				$tpl->parseConcatDynamic('data3');
				$tpl->assignDynamic('data4',array(
					'NAME' 	=> str_replace("&", "%26", $rs_3->fields['name']),
					'VALUE' => $rs_3->fields['qty'],
					'COLOR' => $strColor[$i]
				));
				$tpl->parseConcatDynamic('data4');
				$strXML .= "<set label='".$rs_3->fields['name']."' value='".$rs_3->fields['qty']."' />";
				$rs_2->movenext();
				$i++;						
			}
			$strXML .= "</chart>";
			$graph_by_category = renderChartHTML("charts/FC_2_3_Pie3D.swf", "", $strXML, "myNext", 350, 240, false);
			$tpl->assign('GRAPH_BY_CATEGORY', $graph_by_category);
		//}
		//else{
		//	$tpl->assign('GRAPH_BY_CATEGORY', "");	
		//}
		// BY MONTH ******************************************************************
		// BY MONTH ******************************************************************
		
		$strXML  = "";
		$strXML .= "<chart caption='Report By Type' xAxisName='Month' yAxisName='QTY' showValues='0' formatNumberScale='0' showBorder='1'>";
		//$bln = Array;
		$bln[0]="Jan";
		$bln[1]="Feb";
		$bln[2]="Mar";
		$bln[3]="Apr";
		$bln[4]="Mei";
		$bln[5]="Jun";
		$bln[6]="Jul";
		$bln[7]="Aug";
		$bln[8]="Sep";
		$bln[9]="Oct";
		$bln[10]="Nov";
		$bln[11]="Dec";
		
		//$bln2 = array;
		$bln2[0]="1";
		$bln2[1]="2";
		$bln2[2]="3";
		$bln2[3]="4";
		$bln2[4]="5";
		$bln2[5]="6";
		$bln2[6]="7";
		$bln2[7]="8";
		$bln2[8]="9";
		$bln2[9]="10";
		$bln2[10]="11";
		$bln2[11]="12";
		$i=0;
		$j=5;
				
		foreach($bln2 as $k => $v){			
			$sql = "SELECT count(a.cid) FROM concern a,concern_type_detail b 
				WHERE a.ctd_id=b.ctd_id AND date_part('mon',a.date_received)='$bln2[$i]'
				and a.is_approve = 't'";
			$rs = $base->dbgetOne($sql);			
			$tpl->assignDynamic('data5',array(
					'NAME' => $bln[$i],
					'VALUE' => $rs,
					'COLOR' => $strColor[$j]
					
				));
				$tpl->parseConcatDynamic('data5');
				$tpl->assignDynamic('data6',array(
					'NAME' => $bln[$i],
					'VALUE' => $rs,
					'COLOR' => $strColor[$j]
			));
			$tpl->parseConcatDynamic('data6');
			$strXML .= "<set label='".$bln[$i]."' value='".$rs."' link='' />";
			$i++;$j++;
		}
		$strXML .= "</chart>";
		//echo renderChartHTML("style/Column3D.swf", "", $strXML, "myNext", 300, 250, false);
		$graph_by_month = renderChartHTML("charts/Column2D.swf", "", $strXML, "myNext", 450, 375, false);
		//$graph_by_type = renderChartHTML("style/Column3D.swf", "", $strXML, "myNext", 450, 375, false);
		//$tpl->assign('GRAPH_BY_MONTH', $graph_by_month);
		
		$this->tpl = $tpl;	
	}/*}}}*/
    
    /*
    * sub_crm_report_category 
    * @author icep 24-05-12
    */
    function sub_crm_report_category($base)/*{{{*/
	{
	    //$base->db->debug = true;
		$tpl = $base->_get_tpl('crm.report_chart_category.html');
		include("graph/FusionCharts.php");
		include 'graph/FC_Colors.php';
        
        $dp = new dateparse;
		$m1 = $this->get_var('m1',date('m'));
		$y1 = $this->get_var('y1',date('Y'));		
		$date_start = date('Y-m-d', mktime(0,0,0,$m1, 1, $y1));		
		$m2 = $this->get_var('m2',date('m'));
		$y2 = $this->get_var('y2',date('Y'));
		$date_finish = date('Y-m-d', mktime(0,0,0,$m2+1, 0, $y2));
        $do_report = $this->get_var('do_report');
        $typechart = $this->get_var('typechart','2');
        $ct_id = $this->get_var('ct_id','');
        $ctd_id = $this->get_var('ctd_id','');
        
        //Type
		$sqltype = "select name, ct_id from concern_type ";
		$ti = $base->dbQuery($sqltype);
		$cb_type = $ti->getMenu2('ct_id', $this->get_var('ct_id'), true, false, 0, "id='ct_id' class='textbox' onchange=\"window.location.replace('?mod=crm&cmd=crm_report_category&ct_id='+this.value+'&MYSID');\"");
		
        // CONCERN TYPE DETAIL
		if($this->get_var('ct_id')!=''){
			$sql_type_detail = "SELECT name,ctd_id FROM concern_type_detail WHERE ct_id=".$this->get_var('ct_id') ."ORDER BY name";
			$rs_type_detail = $base->dbQuery($sql_type_detail);
			$ctd_name = $rs_type_detail->getmenu2('ctd_id',$this->get_var('ctd_id'),TRUE,FALSE,0,"style=\"width:100%;font-size: 11px;\" ");			
		}
		else{
			$ctd_name="";
		}
        if($ct_id) $category_name = $base->dbGetOne("select name from concern_type where ct_id=$ct_id");
        $title = $base->getlang('Trend Graph Patient Concern By Type ').$category_name;		
		if($do_report) {			
			$strxml = "<chart imageSave='1' imageSaveURL='".$base->kcfg['url']."charts/ImageSaving/FusionChartsSave.php' caption='".$title."' subCaption='Periode ".$dp->monthnamelong[intval($m1)]." ".$y1." s/d ".$dp->monthnamelong[intval($m2)]." ".$y2."' lineThickness='1' showValues='1' formatNumberScale='0' anchorRadius='1' divLineAlpha='20' divLineColor='CC3300' divLineIsDashed='1' showAlternateHGridColor='1' alternateHGridAlpha='5' alternateHGridColor='CC3300' shadowAlpha='40' labelStep='1' numvdivlines='10' chartRightMargin='35' bgColor='FFFFFF,95B4DB' bgAngle='270' bgAlpha='10,10'>";
			$strxml .= "<categories>";
			
			$next_month = 0;
			$add_month = 0;
			$fDate = mktime(0,0,0,$m2, 1, $y2);
			while($next_month < $fDate) {				
				$next_month = mktime(0,0,0,$m1+$add_month,1,$y1);
				$nMonth = date('m', $next_month);
				$nYear = date('Y', $next_month);
				$nDate = date('Y-m', $next_month);
                
                $addSql = "";
                if($ct_id){
                    $addSql .= " AND a.ct_id='".$ct_id."'";
                }
                if($ctd_id){
                    $addSql .= " AND a.ctd_id='".$ctd_id."'";
                }
                $sql = "SELECT count(a.ctd_id) AS jumlah, b.name AS ket
                        FROM concern a, concern_type_detail b
                        WHERE a.ctd_id = b.ctd_id
                        AND date_part('month',a.date_received) = '".$nMonth."'
                        AND date_part('year',a.date_received) = '".$nYear."'
                        AND a.is_approve = 't'  ".$addSql."
                        GROUP BY b.name";
                
				$rs = $base->dbQuery($sql);
				while(!$rs->EOF) {
                    $ket = str_replace('&','',$rs->fields['ket']);
                    $ket = preg_replace("/[ ]/", "_", $ket);
					$data[$nDate][$ket] = $rs->fields['jumlah'];
					//echo $nDate . ' :: ' . $rs->fields['ket'] . ' => ' . $data[$nDate][$rs->fields['ket']] . '<br>';						
					$rs->moveNext();
				}
				#echo $nDate . '<br>';
				$strxml .= "<category label='".($dp->monthname[intval($nMonth)] . ' ' . $nYear)."'/>";
				$add_month++;
			}
			$strxml .= "</categories>";
			#echo '<hr>';
			/*echo '<pre>';
			print_r($data);
			echo '</pre>';*/
			
			$color = array('1D8BD1', 'DC0C28', '2AD62A', 'DC95C3', 'fff600', 'fc00ff', 'E8D6BB', 'BBCFE8', 'E8BBD8', 'F32843', '684443', '0e2604', '0d1160', 'b183dc', '95B4DC', 'bc71e2', 'a69d10', 'F6586D', '000000', 'DCBF95', 'F5EDE1', 'CDDC95', 'DFE8BB', 'E1EAF5', 'F5E1EE');
			
            $sql = "SELECT name AS ket FROM concern_type_detail WHERE ct_id='".$ct_id."'";
			$rs = $base->dbQuery($sql);
			
			$k = 0;
			$strxmlTemp = '';
			while(!$rs->EOF) {
				$ket = str_replace('&','',$rs->fields['ket']);
				$ket = preg_replace("/[ ]/", "_", $ket);
                
				$strxmlTemp = "<dataset seriesName='".$ket."' color='".$color[$k]."' anchorBorderColor='".$color[$k]."' anchorBgColor='".$color[$k]."'>";
				
				$next_month = 0;
				$add_month = 0;
				$fDate = mktime(0,0,0,$m2, 1, $y2);
				$AdaNilaikah = 0;
				while($next_month < $fDate) {				
					$next_month = mktime(0,0,0,$m1+$add_month,1,$y1);
					$nMonth = date('m', $next_month);
					$nYear = date('Y', $next_month);
					$nDate = date('Y-m', $next_month);
					
					#if($data[$nDate][$rs->fields['ket']]=='') $data[$nDate][$rs->fields['ket']] = 0;
					#echo $nDate . ' :: ' . $rs->fields['ket'] . ' => ' . $data[$nDate][$rs->fields['ket']] . '<br>';												
					if($data[$nDate][$ket]>0) $AdaNilaikah++;
                    $link = "index.php?mod=crm%26cmd=crm_report_category";
					$strxmlTemp .= "<set link='$link' value='".$data[$nDate][$ket]."'/>";
					$add_month++;
				}
				
				$strxmlTemp .= "</dataset>";
				if($AdaNilaikah>0) $strxml .= $strxmlTemp;
				
				$k++;
				$rs->moveNext();
			}
			
			$strxml .= "<styles><definition><style name='Anim1' type='animation' param='_xscale' start='0' duration='1'/><style name='Anim2' type='animation' param='_alpha' start='0' duration='0.6'/><style name='DataShadow' type='Shadow' alpha='40'/></definition><application><apply toObject='DIVLINES' styles='Anim1'/><apply toObject='HGRID' styles='Anim2'/><apply toObject='DATALABELS' styles='DataShadow,Anim2'/></application></styles>";
	
			$strxml .= "</chart>";
			if($typechart =='1'){
			     $chart = "MSLine";
			}elseif($typechart =='2'){
			     $chart = "MSColumn3D";
			}else{
			     $chart = "MSBar3D";
			}
			$one = renderChart("charts/{$chart}.swf", "chid", $strxml, "chid", 700, 350, false, false);
		}//end do_report
        
        
        $tpl->assign(array(
			'TITLE' 	=> $base->getlang('Concern Trend By Category'),
            'REPORT' 	=> $base->getlang('Laporan Grafik'),
			'Tutup'		=> $base->getlang('Tutup'),
			'Tampil'	=> $base->getlang('Tampil'),
			'Tahun'		=> $base->getlang('Periode'),
            'Type'      => $base->getlang('Type'),
            'Type_chart'=> $base->getlang('Type Chart'),
            'Category'  => $base->getlang('Category'),
			'Data_Sedang_Diproses'=> $base->getlang('Data sedang Diproses'),
			'OY1'  		=> dateparse::get_combo_option_year($y1,$y1-5,date('Y')),
			'OY2'  		=> dateparse::get_combo_option_year($y2,$y2-5,date('Y')),
			'OM1' 		=> dateparse::get_combo_option_month_long($m1),
			'OM2' 		=> dateparse::get_combo_option_month_long($m2),
            'cb_type'   => $cb_type,
            'cb_ctd'    => $ctd_name,
			'ONE'		=> $one,
			'vtipe'		=> $tipeuting,
            'CHK1'      => ($typechart=='1') ? 'checked="checked"' : '',
            'CHK2'      => ($typechart=='2') ? 'checked="checked"' : '',
            'CHK3'      => ($typechart=='3') ? 'checked="checked"' : '',
            'DISP'      => ($do_report) ? '' : 'none',
			'SID' 		=> MYSID					
		));
		
		$this->tpl = $tpl;
    }/*}}}*/
    
    
    /*
    * sub_crm_report_type 
    * @author icep 24-05-12
    */
    function sub_crm_report_type($base)/*{{{*/
	{
	    //$base->db->debug = true;
		$tpl = $base->_get_tpl('crm.report_chart_type.html');
		include("graph/FusionCharts.php");
		include 'graph/FC_Colors.php';
        
        $dp = new dateparse;
		$m1 = $this->get_var('m1',date('m'));
		$y1 = $this->get_var('y1',date('Y'));		
		$date_start = date('Y-m-d', mktime(0,0,0,$m1, 1, $y1));		
		$m2 = $this->get_var('m2',date('m'));
		$y2 = $this->get_var('y2',date('Y'));
		$date_finish = date('Y-m-d', mktime(0,0,0,$m2+1, 0, $y2));
        $do_report = $this->get_var('do_report');
        $typechart = $this->get_var('typechart','2');
        $type = $this->get_var('ct_id','');
        
        //Type
		$sqltype = "select name, ct_id from concern_type ";
		$ti = $base->dbQuery($sqltype);
		$cb_type = $ti->getMenu2('ct_id', $this->get_var('ct_id'), true, false, 0, 'class="textbox"');	
		
        
        $title = $base->getlang('Trend Graph Patient Concern By Type');		
		if($do_report) {			
			$strxml = "<chart imageSave='1' imageSaveURL='".$base->kcfg['url']."charts/ImageSaving/FusionChartsSave.php' caption='".$title."' subCaption='Periode ".$dp->monthnamelong[intval($m1)]." ".$y1." s/d ".$dp->monthnamelong[intval($m2)]." ".$y2."' lineThickness='1' showValues='1' formatNumberScale='0' anchorRadius='1' divLineAlpha='20' divLineColor='CC3300' divLineIsDashed='1' showAlternateHGridColor='1' alternateHGridAlpha='5' alternateHGridColor='CC3300' shadowAlpha='40' labelStep='1' numvdivlines='10' chartRightMargin='35' bgColor='FFFFFF,95B4DB' bgAngle='270' bgAlpha='10,10'>";
			$strxml .= "<categories>";
			
			$next_month = 0;
			$add_month = 0;
			$fDate = mktime(0,0,0,$m2, 1, $y2);
			while($next_month < $fDate) {				
				$next_month = mktime(0,0,0,$m1+$add_month,1,$y1);
				$nMonth = date('m', $next_month);
				$nYear = date('Y', $next_month);
				$nDate = date('Y-m', $next_month);
                
                if($type){
                    $addSql = " AND a.ct_id='".$type."'";
                }
                
                $sql = "SELECT count(a.ct_id) AS jumlah, b.name AS ket
                        FROM concern a, concern_type b
                        WHERE a.ct_id = b.ct_id
                        AND date_part('month',a.date_received) = '".$nMonth."'
                        AND date_part('year',a.date_received) = '".$nYear."'
                        AND a.is_approve = 't' ".$addSql."
                        GROUP BY b.name";
				$rs = $base->dbQuery($sql);
				while(!$rs->EOF) {
                    $ket = str_replace('&','',$rs->fields['ket']);
                    $ket = preg_replace("/[ ]/", "_", $ket);
					$data[$nDate][$ket] = $rs->fields['jumlah'];
					//echo $nDate . ' :: ' . $rs->fields['ket'] . ' => ' . $data[$nDate][$rs->fields['ket']] . '<br>';						
					$rs->moveNext();
				}
				#echo $nDate . '<br>';
				$strxml .= "<category label='".($dp->monthname[intval($nMonth)] . ' ' . $nYear)."'/>";
				$add_month++;
			}
			$strxml .= "</categories>";
			#echo '<hr>';
			/*echo '<pre>';
			print_r($data);
			echo '</pre>';*/
			
			$color = array('1D8BD1', 'DC0C28', '2AD62A', 'DC95C3', 'fff600', 'fc00ff', 'E8D6BB', 'BBCFE8', 'E8BBD8', 'F32843', '684443', '0e2604', '0d1160', 'b183dc', '95B4DC', 'bc71e2', 'a69d10', 'F6586D', '000000', 'DCBF95', 'F5EDE1', 'CDDC95', 'DFE8BB', 'E1EAF5', 'F5E1EE');
			
            $sql = "SELECT name AS ket FROM concern_type";
			$rs = $base->dbQuery($sql);
			
			$k = 0;
			$strxmlTemp = '';
			while(!$rs->EOF) {
				$ket = str_replace('&','',$rs->fields['ket']);
				$ket = preg_replace("/[ ]/", "_", $ket);
                
				$strxmlTemp = "<dataset id='test' seriesName='".$ket."' color='".$color[$k]."' anchorBorderColor='".$color[$k]."' anchorBgColor='".$color[$k]."'>";
				
				$next_month = 0;
				$add_month = 0;
				$fDate = mktime(0,0,0,$m2, 1, $y2);
				$AdaNilaikah = 0;
				while($next_month < $fDate) {				
					$next_month = mktime(0,0,0,$m1+$add_month,1,$y1);
					$nMonth = date('m', $next_month);
					$nYear = date('Y', $next_month);
					$nDate = date('Y-m', $next_month);
					
					#if($data[$nDate][$rs->fields['ket']]=='') $data[$nDate][$rs->fields['ket']] = 0;
					#echo $nDate . ' :: ' . $rs->fields['ket'] . ' => ' . $data[$nDate][$rs->fields['ket']] . '<br>';												
					if($data[$nDate][$ket]>0) $AdaNilaikah++;
					$strxmlTemp .= "<set link='#' value='".$data[$nDate][$ket]."'/>";
					$add_month++;
				}
				
				$strxmlTemp .= "</dataset>";
				if($AdaNilaikah>0) $strxml .= $strxmlTemp;
				
				$k++;
				$rs->moveNext();
			}
			
			$strxml .= "<styles><definition><style name='Anim1' type='animation' param='_xscale' start='0' duration='1'/><style name='Anim2' type='animation' param='_alpha' start='0' duration='0.6'/><style name='DataShadow' type='Shadow' alpha='40'/></definition><application><apply toObject='DIVLINES' styles='Anim1'/><apply toObject='HGRID' styles='Anim2'/><apply toObject='DATALABELS' styles='DataShadow,Anim2'/></application></styles>";
	
			$strxml .= "</chart>";
			if($typechart =='1'){
			     $chart = "MSLine";
			}elseif($typechart =='2'){
			     $chart = "MSColumn3D";
			}else{
			     $chart = "MSBar3D";
			}
			$one = renderChart("charts/{$chart}.swf", "chid", $strxml, "chid", 700, 350, false, false);
		}//end do_report
        
        
        $tpl->assign(array(
			'TITLE' 	=> $base->getlang('Concern Trend By Type'),
            'REPORT' 	=> $base->getlang('Laporan Grafik'),
			'Tutup'		=> $base->getlang('Tutup'),
			'Tampil'	=> $base->getlang('Tampil'),
			'Tahun'		=> $base->getlang('Periode'),
            'Type'      => $base->getlang('Type'),
            'Type_chart'=> $base->getlang('Type Chart'),
			'Data_Sedang_Diproses'=> $base->getlang('Data sedang Diproses'),
			'OY1'  		=> dateparse::get_combo_option_year($y1,$y1-5,date('Y')),
			'OY2'  		=> dateparse::get_combo_option_year($y2,$y2-5,date('Y')),
			'OM1' 		=> dateparse::get_combo_option_month_long($m1),
			'OM2' 		=> dateparse::get_combo_option_month_long($m2),
            'cb_type'   => $cb_type,
			'ONE'		=> $one,
			'vtipe'		=> $tipeuting,
            'CHK1'      => ($typechart=='1') ? 'checked="checked"' : '',
            'CHK2'      => ($typechart=='2') ? 'checked="checked"' : '',
            'CHK3'      => ($typechart=='3') ? 'checked="checked"' : '',
            'DISP'      => ($do_report) ? '' : 'none',
			'SID' 		=> MYSID					
		));
		
		$this->tpl = $tpl;
    }/*}}}*/
    
        
    /*
    * sub_crm_report_month 
    * @author icep 23-05-12
    */
    function sub_crm_report_month($base)/*{{{*/
	{
	    //$base->db->debug = true;
		$tpl = $base->_get_tpl('crm.report_chart_month.html');
		include("graph/FusionCharts.php");
		include 'graph/FC_Colors.php';
        
        $dp = new dateparse;
		$m1 = $this->get_var('m1',date('m'));
		$y1 = $this->get_var('y1',date('Y'));		
		$date_start = date('Y-m-d', mktime(0,0,0,$m1, 1, $y1));		
		$m2 = $this->get_var('m2',date('m'));
		$y2 = $this->get_var('y2',date('Y'));
		$date_finish = date('Y-m-d', mktime(0,0,0,$m2+1, 0, $y2));
        $do_report = $this->get_var('do_report');
        $typechart = $this->get_var('typechart','2');
        
        $title = $base->getlang('Trend Graph Patient Concern By Month');		
		if($do_report) {			
			$strxml = "<chart imageSave='1' imageSaveURL='".$base->kcfg['url']."charts/ImageSaving/FusionChartsSave.php' caption='".$title."' subCaption='Periode ".$dp->monthnamelong[intval($m1)]." ".$y1." s/d ".$dp->monthnamelong[intval($m2)]." ".$y2."' lineThickness='1' showValues='1' formatNumberScale='0' anchorRadius='1' divLineAlpha='20' divLineColor='CC3300' divLineIsDashed='1' showAlternateHGridColor='1' alternateHGridAlpha='5' alternateHGridColor='CC3300' shadowAlpha='40' labelStep='1' numvdivlines='10' chartRightMargin='35' bgColor='FFFFFF,95B4DB' bgAngle='270' bgAlpha='10,10'>";
			$strxml .= "<categories>";
			
			$next_month = 0;
			$add_month = 0;
			$fDate = mktime(0,0,0,$m2, 1, $y2);
			while($next_month < $fDate) {				
				$next_month = mktime(0,0,0,$m1+$add_month,1,$y1);
				$nMonth = date('m', $next_month);
				$nYear = date('Y', $next_month);
				$nDate = date('Y-m', $next_month);
				
                $sql = "SELECT COUNT(a.ct_id) AS jumlah,'BY MONTH' as ket
				FROM concern a
				WHERE date_part('month',a.date_received) = '".$nMonth."'
                AND date_part('year',a.date_received) = '".$nYear."'
				AND a.is_approve = 't'";
				$rs = $base->dbQuery($sql);
				while(!$rs->EOF) {
                                        $ket = str_replace('&','',$rs->fields['ket']);
                                        $ket = preg_replace("/[ ]/", "_", $ket);
					$data[$nDate][$ket] = $rs->fields['jumlah'];
					//echo $nDate . ' :: ' . $rs->fields['ket'] . ' => ' . $data[$nDate][$rs->fields['ket']] . '<br>';						
					$rs->moveNext();
				}
				#echo $nDate . '<br>';
				$strxml .= "<category label='".($dp->monthname[intval($nMonth)] . ' ' . $nYear)."'/>";
				$add_month++;
			}
			$strxml .= "</categories>";
			#echo '<hr>';
			/*echo '<pre>';
			print_r($data);
			echo '</pre>';*/
			
			$color = array('1D8BD1', 'DC0C28', '2AD62A', 'DC95C3', 'fff600', 'fc00ff', 'E8D6BB', 'BBCFE8', 'E8BBD8', 'F32843', '684443', '0e2604', '0d1160', 'b183dc', '95B4DC', 'bc71e2', 'a69d10', 'F6586D', '000000', 'DCBF95', 'F5EDE1', 'CDDC95', 'DFE8BB', 'E1EAF5', 'F5E1EE');
			
            $sql = "SELECT 'BY MONTH' as ket";
			$rs = $base->dbQuery($sql);
			
			$k = 0;
			$strxmlTemp = '';
			while(!$rs->EOF) {
				$ket = str_replace('&','',$rs->fields['ket']);
				$ket = preg_replace("/[ ]/", "_", $ket);
				$strxmlTemp = "<dataset seriesName='".$ket."' color='".$color[$k]."' anchorBorderColor='".$color[$k]."' anchorBgColor='".$color[$k]."'>";
				
				$next_month = 0;
				$add_month = 0;
				$fDate = mktime(0,0,0,$m2, 1, $y2);
				$AdaNilaikah = 0;
				while($next_month < $fDate) {				
					$next_month = mktime(0,0,0,$m1+$add_month,1,$y1);
					$nMonth = date('m', $next_month);
					$nYear = date('Y', $next_month);
					$nDate = date('Y-m', $next_month);
					
					#if($data[$nDate][$rs->fields['ket']]=='') $data[$nDate][$rs->fields['ket']] = 0;
					#echo $nDate . ' :: ' . $rs->fields['ket'] . ' => ' . $data[$nDate][$rs->fields['ket']] . '<br>';												
					if($data[$nDate][$ket]>0) $AdaNilaikah++;
					$strxmlTemp .= "<set value='".$data[$nDate][$ket]."'/>";
					$add_month++;
				}
				
				$strxmlTemp .= "</dataset>";
				if($AdaNilaikah>0) $strxml .= $strxmlTemp;
				
				$k++;
				$rs->moveNext();
			}
			
			$strxml .= "<styles><definition><style name='Anim1' type='animation' param='_xscale' start='0' duration='1'/><style name='Anim2' type='animation' param='_alpha' start='0' duration='0.6'/><style name='DataShadow' type='Shadow' alpha='40'/></definition><application><apply toObject='DIVLINES' styles='Anim1'/><apply toObject='HGRID' styles='Anim2'/><apply toObject='DATALABELS' styles='DataShadow,Anim2'/></application></styles>";
	
			$strxml .= "</chart>";
			if($typechart =='1'){
			     $chart = "MSLine";
			}elseif($typechart =='2'){
			     $chart = "MSColumn3D";
			}else{
			     $chart = "MSBar3D";
			}
			$one = renderChart("charts/{$chart}.swf", "chid", $strxml, "chid", 700, 350, false, false);
		}//end do_report
        
        
        $tpl->assign(array(
			'TITLE' 	=> $base->getlang('Concern Trend By Month'),
            'REPORT' 	=> $base->getlang('Laporan Grafik'),
			'Tutup'		=> $base->getlang('Tutup'),
			'Tampil'	=> $base->getlang('Tampil'),
			'Tahun'		=> $base->getlang('Periode'),
            'Type_chart'=> $base->getlang('Type Chart'),
			'Data_Sedang_Diproses'=> $base->getlang('Data sedang Diproses'),
			'OY1'  		=> dateparse::get_combo_option_year($y1,$y1-5,date('Y')),
			'OY2'  		=> dateparse::get_combo_option_year($y2,$y2-5,date('Y')),
			'OM1' 		=> dateparse::get_combo_option_month_long($m1),
			'OM2' 		=> dateparse::get_combo_option_month_long($m2),
			'ONE'		=> $one,
			'vtipe'		=> $tipeuting,
            'CHK1'      => ($typechart=='1') ? 'checked="checked"' : '',
            'CHK2'      => ($typechart=='2') ? 'checked="checked"' : '',
            'CHK3'      => ($typechart=='3') ? 'checked="checked"' : '',
            'DISP'      => ($do_report) ? '' : 'none',
			'SID' 		=> MYSID					
		));
		
		$this->tpl = $tpl;
    }/*}}}*/
    
    
    /*
    * sub_crm_report_month 
    * @author icep 23-05-12
    */
    function sub_crm_report_grafik($base)/*{{{*/
	{
	    //$base->db->debug = true;
		$tpl = $base->_get_tpl('crm.report_chart_grafik.html');
		//include("graph/FusionCharts.php");
		//include 'graph/FC_Colors.php';
        $dp = new dateparse;
		$tpl->defineDynamicBlock('data1');
		$tpl->defineDynamicBlock('data2');
		$tpl->defineDynamicBlock('data3');
		$tpl->defineDynamicBlock('data4');
		$tpl->defineDynamicBlock('data5');
		$tpl->defineDynamicBlock('data6');
		include("graph/FusionCharts.php");		
		include 'graph/FC_Colors.php';
		$dp = new dateparse;
		$dt = $this->fill_date_options($base,$tpl);		
		
		$tpl->assign(array(
			'REPORT'  	=> strtoupper($base->getLang('Laporan')),
			'TITLE1' 	=> $base->getLang('Laporan Berdasarkan Tipe'),
			'TITLE2' 	=> $base->getLang('Laporan Berdasarkan Bulan'),
			'TITLE3' 	=> $base->getLang('Laporan Berdasarkan Kategori'),
			'TYPE'  	=> $base->getLang('Tipe'),
			'SERVICES'  	=> $base->getLang('Pelayanan'),
			'TYPE1'  	=> $base->getLang('Tipe'),
			'TYPE2'  	=> $base->getLang('Tipe'),
			'TYPE3'  	=> $base->getLang('Tipe'),
			'CATEGORY'  	=> $base->getLang('Kategori'),
			'MONTH'  	=> $base->getLang('Bulan'),
			'QTY1'  	=> $base->getLang('Jumlah'),
			'QTY2'  	=> $base->getLang('Jumlah'),
			'QTY3'  	=> $base->getLang('Jumlah'),
			'QTY4'  	=> $base->getLang('Jumlah'),
			'PERIODA'	=> $base->getLang('Perioda'),
			'Tampil'	=> $base->getLang('Tampil'),
			
		));
		// TYPE ******************************************************************************
		$sql = "SELECT ct_id,name FROM concern_type ORDER BY name";
		$rs = $base->dbQuery($sql);
		$no=0;	
        //$addXML = "<chart imageSave='1' imageSaveURL='".$base->kcfg['url']."charts/ImageSaving/FusionChartsSave.php' caption='".$title."' subCaption='Periode ".$dp->monthnamelong[intval($m1)]." ".$y1." s/d ".$dp->monthnamelong[intval($m2)]." ".$y2."' lineThickness='1' showValues='1' formatNumberScale='0' anchorRadius='1' divLineAlpha='20' divLineColor='CC3300' divLineIsDashed='1' showAlternateHGridColor='1' alternateHGridAlpha='5' alternateHGridColor='CC3300' shadowAlpha='40' labelStep='1' numvdivlines='10' chartRightMargin='35' bgColor='FFFFFF,95B4DB' bgAngle='270' bgAlpha='10,10'>";	
		//$tpl->assign('addXML', $addXML);
        //$strXML  = "";
        
		$strXML .= "<chart caption='Report By Type' xAxisName='TYPE' yAxisName='QTY' showValues='0' formatNumberScale='0' showBorder='1'>";
		while(!$rs->EOF){
			$sql2 = "SELECT COUNT(a.ct_id) AS qty
					FROM concern a,concern_type_detail b 
					WHERE a.ctd_id=b.ctd_id AND a.ct_id = ".$rs->fields['ct_id']."
					and date(a.date_received) between '{$dt['start']}' and '{$dt['end']}'
					and a.is_approve = 't'
			";
			//echo "<pre>".$sql2."</pre>";
			$rs2 = $base->dbGetOne($sql2);
				if(!$rs2 == 0)
				{
					$ct_id = $rs->fields['ct_id'];
					/*$tpl->assignDynamic('data1',array(
						'NAME' => $rs->fields['name'],
						'VALUE' => $rs2,
						'COLOR' => $strColor[$no],
						'LINK' 	=> "jump.php?concern_type_id=$ct_id"
					));*/
					//$tpl->parseConcatDynamic('data1');
					$tpl->assignDynamic('data2',array(
						'NAME' 	=> $rs->fields['name'],
						'VALUE' => $rs2,
						'COLOR' => $strColor[$no],
						//'LINK' 	=> "jump.php?concern_type_id=$ct_id",
						'LINK' 	=> "jump.php?concern_type_id=$ct_id%26d=".$this->get_var('d')."%26m=".$this->get_var('m')."%26y=".$this->get_var('y')."%26d2=".$this->get_var('d2')."%26m2=".$this->get_var('m2')."%26y2=".$this->get_var('y2'),
					));
					$tpl->parseConcatDynamic('data2');
					//$strXML .= "<set label='".$rs->fields['name']."'value='".$rs2."' />";
				
					//$strXML .= "<set label='".$rs->fields['name']."' value='".$rs2."' link='jump.php?concern_type_id=$ct_id'&d='".$this->get_var('d')."'&m='".$this->get_var('m')."'&y='".$this->get_var('y')."'&d2='".$this->get_var('d2')."'&m2='".$this->get_var('m2')."'&y2='".$this->get_var('y2')."' />";
					$tpl->assign('vhidden', '');
				}	
				else
				{
					$tpl->assign('vhidden', '');
				}
				$rs->movenext();
				$no++;				
					
		}
		//$strXML .= "</chart>";
		//echo renderChartHTML("style/Column3D.swf", "", $strXML, "myNext", 300, 250, false);
		//$graph_by_type = renderChartHTML("charts/Column3D.swf", "", $strXML, "myNext", 450, 375, false);
		//$graph_by_type = renderChartHTML("style/Column3D.swf", "", $strXML, "myNext", 450, 375, false);
		//$tpl->assign('GRAPH_BY_TYPE', $graph_by_type);
		
		// CATEGORY DETAIL ******************************************************************
		// CATEGORY DETAIL ******************************************************************
		if($this->get_var('concern_type_id')=="")
		{
				$ct_id =20; // hardcoded supaya tidak kosong
		}
		else
		{
				$ct_id = $this->get_var('concern_type_id');
		}
			$sql_2 = "SELECT ctd_id,name 
					FROM concern_type_detail 
					WHERE ct_id=$ct_id 
					ORDER BY name
				";
			$rs_2 = $base->dbQuery($sql_2);			
			$no=0;								
			
			//$strXML  = "";
			//$strXML .= "<chart caption='Report By Category' xAxisName='TYPE' yAxisName='QTY' showValues='1' formatNumberScale='1' showBorder='0'>";
			$i=0;
      $tpl->assign('VCAT', $base->dbGetOne("SELECT name FROM concern_type WHERE ct_id={$ct_id}"));
      //if($rs_2==EOF)
      //{
      //  $tpl->assign('NAME2', "");
      //}
			while(!$rs_2->EOF){				
				$sql3 = "SELECT b.name,COUNT(a.ctd_id) AS qty
						FROM concern a,concern_type_detail b 
						WHERE a.ctd_id=b.ctd_id AND a.ctd_id = ".$rs_2->fields['ctd_id']."
						and date(a.date_received) between '{$dt['start']}' and '{$dt['end']}'
						and a.is_approve = 't'
            GROUP BY b.name";
				$rs_3 = $base->dbQuery($sql3);				
				$tpl->assignDynamic('data3',array(
					'NAME' => str_replace("&", "%26", $rs_3->fields['name']),
					'VALUE' => $rs_3->fields['qty'],
					'NAME2' => str_replace("&", "%26", $rs_2->fields['name']),
					'COLOR' => $strColor[$i]
				));
				$tpl->parseConcatDynamic('data3');
				$tpl->assignDynamic('data4',array(
					'NAME' 	=> str_replace("&", "%26", $rs_3->fields['name']),
					'VALUE' => $rs_3->fields['qty'],
					'COLOR' => $strColor[$i]
				));
				$tpl->parseConcatDynamic('data4');
				//$strXML .= "<set label='".$rs_3->fields['name']."' value='".$rs_3->fields['qty']."' />";
				$rs_2->movenext();
				$i++;						
			}
			//$strXML .= "</chart>";
			//$graph_by_category = renderChartHTML("charts/FC_2_3_Pie3D.swf", "", $strXML, "myNext", 350, 240, false);
			//$tpl->assign('GRAPH_BY_CATEGORY', $graph_by_category);
		//}
		//else{
		//	$tpl->assign('GRAPH_BY_CATEGORY', "");	
		//}
		// BY MONTH ******************************************************************
		// BY MONTH ******************************************************************
		
		//$strXML  = "";
		//$strXML .= "<chart caption='Report By Type' xAxisName='Month' yAxisName='QTY' showValues='0' formatNumberScale='0' showBorder='1'>";
		//$bln = Array;
		$bln[0]="Jan";
		$bln[1]="Feb";
		$bln[2]="Mar";
		$bln[3]="Apr";
		$bln[4]="Mei";
		$bln[5]="Jun";
		$bln[6]="Jul";
		$bln[7]="Aug";
		$bln[8]="Sep";
		$bln[9]="Oct";
		$bln[10]="Nov";
		$bln[11]="Dec";
		
		//$bln2 = array;
		$bln2[0]="1";
		$bln2[1]="2";
		$bln2[2]="3";
		$bln2[3]="4";
		$bln2[4]="5";
		$bln2[5]="6";
		$bln2[6]="7";
		$bln2[7]="8";
		$bln2[8]="9";
		$bln2[9]="10";
		$bln2[10]="11";
		$bln2[11]="12";
		$i=0;
		$j=5;
				
		foreach($bln2 as $k => $v){			
			$sql = "SELECT count(a.cid) FROM concern a,concern_type_detail b 
				WHERE a.ctd_id=b.ctd_id AND date_part('mon',a.date_received)='$bln2[$i]'
				and a.is_approve = 't'";
			$rs = $base->dbgetOne($sql);			
			$tpl->assignDynamic('data5',array(
					'NAME' => $bln[$i],
					'VALUE' => $rs,
					'COLOR' => $strColor[$j]
					
				));
				$tpl->parseConcatDynamic('data5');
				$tpl->assignDynamic('data6',array(
					'NAME' => $bln[$i],
					'VALUE' => $rs,
					'COLOR' => $strColor[$j]
			));
			$tpl->parseConcatDynamic('data6');
			//$strXML .= "<set label='".$bln[$i]."' value='".$rs."' link='' />";
			$i++;$j++;
		}
		//$strXML .= "</chart>";
		//echo renderChartHTML("style/Column3D.swf", "", $strXML, "myNext", 300, 250, false);
		//$graph_by_month = renderChartHTML("charts/Column2D.swf", "", $strXML, "myNext", 450, 375, false);
        //$graph_by_month = renderChartHTML("charts/MSLine.swf", "", $strXML, "myNext", 450, 375, false);
		//$graph_by_type = renderChartHTML("style/Column3D.swf", "", $strXML, "myNext", 450, 375, false);
		//$tpl->assign('GRAPH_BY_MONTH', $graph_by_month);
		
		$this->tpl = $tpl;	
    }/*}}}*/
    
    //modif icep laporan chart 23-05-12
    function sub_crm_report($base)/*{{{*/
	{
		//$tpl = $base->_get_tpl("crm.report_list.html");  		
  		//$tpl->defineDynamicBlock('row');  		
  				
		//$tpl = $base->_get_tpl("crm.report_by_type.html");
		$tpl = $base->_get_tpl("crm.report_list.html");
		$tpl->defineDynamicBlock('data1');
		$tpl->defineDynamicBlock('data2');
		$tpl->defineDynamicBlock('data3');
		$tpl->defineDynamicBlock('data4');
		$tpl->defineDynamicBlock('data5');
		$tpl->defineDynamicBlock('data6');
		include("graph/FusionCharts.php");		
		include 'graph/FC_Colors.php';
		$dp = new dateparse;
		$dt = $this->fill_date_options($base,$tpl);		
		
		$tpl->assign(array(
			'REPORT'  	=> strtoupper($base->getLang('Laporan')),
			'TITLE1' 	=> $base->getLang('Laporan Berdasarkan Tipe'),
			'TITLE2' 	=> $base->getLang('Laporan Berdasarkan Bulan'),
			'TITLE3' 	=> $base->getLang('Laporan Berdasarkan Kategori'),
			'TYPE'  	=> $base->getLang('Tipe'),
			'SERVICES'  	=> $base->getLang('Pelayanan'),
			'TYPE1'  	=> $base->getLang('Tipe'),
			'TYPE2'  	=> $base->getLang('Tipe'),
			'TYPE3'  	=> $base->getLang('Tipe'),
			'CATEGORY'  	=> $base->getLang('Kategori'),
			'MONTH'  	=> $base->getLang('Bulan'),
			'QTY1'  	=> $base->getLang('Jumlah'),
			'QTY2'  	=> $base->getLang('Jumlah'),
			'QTY3'  	=> $base->getLang('Jumlah'),
			'QTY4'  	=> $base->getLang('Jumlah'),
			'PERIODA'	=> $base->getLang('Perioda'),
			'Tampil'	=> $base->getLang('Tampil'),
			
		));
		// TYPE ******************************************************************************
		$sql = "SELECT ct_id,name FROM concern_type ORDER BY name";
		$rs = $base->dbQuery($sql);
		$no=0;	
        //$addXML = "<chart imageSave='1' imageSaveURL='".$base->kcfg['url']."charts/ImageSaving/FusionChartsSave.php' caption='".$title."' subCaption='Periode ".$dp->monthnamelong[intval($m1)]." ".$y1." s/d ".$dp->monthnamelong[intval($m2)]." ".$y2."' lineThickness='1' showValues='1' formatNumberScale='0' anchorRadius='1' divLineAlpha='20' divLineColor='CC3300' divLineIsDashed='1' showAlternateHGridColor='1' alternateHGridAlpha='5' alternateHGridColor='CC3300' shadowAlpha='40' labelStep='1' numvdivlines='10' chartRightMargin='35' bgColor='FFFFFF,95B4DB' bgAngle='270' bgAlpha='10,10'>";	
		//$tpl->assign('addXML', $addXML);
        //$strXML  = "";
        
		$strXML .= "<chart caption='Report By Type' xAxisName='TYPE' yAxisName='QTY' showValues='0' formatNumberScale='0' showBorder='1'>";
		while(!$rs->EOF){
			$sql2 = "SELECT COUNT(a.ct_id) AS qty
					FROM concern a,concern_type_detail b 
					WHERE a.ctd_id=b.ctd_id AND a.ct_id = ".$rs->fields['ct_id']."
					and date(a.date_received) between '{$dt['start']}' and '{$dt['end']}'
					and a.is_approve = 't'
			";
			//echo "<pre>".$sql2."</pre>";
			$rs2 = $base->dbGetOne($sql2);
				if(!$rs2 == 0)
				{
					$ct_id = $rs->fields['ct_id'];
					/*$tpl->assignDynamic('data1',array(
						'NAME' => $rs->fields['name'],
						'VALUE' => $rs2,
						'COLOR' => $strColor[$no],
						'LINK' 	=> "jump.php?concern_type_id=$ct_id"
					));*/
					//$tpl->parseConcatDynamic('data1');
					$tpl->assignDynamic('data2',array(
						'NAME' 	=> $rs->fields['name'],
						'VALUE' => $rs2,
						'COLOR' => $strColor[$no],
						//'LINK' 	=> "jump.php?concern_type_id=$ct_id",
						'LINK' 	=> "jump.php?concern_type_id=$ct_id%26d=".$this->get_var('d')."%26m=".$this->get_var('m')."%26y=".$this->get_var('y')."%26d2=".$this->get_var('d2')."%26m2=".$this->get_var('m2')."%26y2=".$this->get_var('y2'),
					));
					$tpl->parseConcatDynamic('data2');
					//$strXML .= "<set label='".$rs->fields['name']."'value='".$rs2."' />";
				
					$strXML .= "<set label='".$rs->fields['name']."' value='".$rs2."' link='jump.php?concern_type_id=$ct_id'&d='".$this->get_var('d')."'&m='".$this->get_var('m')."'&y='".$this->get_var('y')."'&d2='".$this->get_var('d2')."'&m2='".$this->get_var('m2')."'&y2='".$this->get_var('y2')."' />";
					$tpl->assign('vhidden', '');
				}	
				else
				{
					$tpl->assign('vhidden', '');
				}
				$rs->movenext();
				$no++;				
					
		}
		//$strXML .= "</chart>";
		//echo renderChartHTML("style/Column3D.swf", "", $strXML, "myNext", 300, 250, false);
		//$graph_by_type = renderChartHTML("charts/Column3D.swf", "", $strXML, "myNext", 450, 375, false);
		//$graph_by_type = renderChartHTML("style/Column3D.swf", "", $strXML, "myNext", 450, 375, false);
		//$tpl->assign('GRAPH_BY_TYPE', $graph_by_type);
		
		// CATEGORY DETAIL ******************************************************************
		// CATEGORY DETAIL ******************************************************************
		if($this->get_var('concern_type_id')=="")
		{
				$ct_id =20; // hardcoded supaya tidak kosong
		}
		else
		{
				$ct_id = $this->get_var('concern_type_id');
		}
			$sql_2 = "SELECT ctd_id,name 
					FROM concern_type_detail 
					WHERE ct_id=$ct_id 
					ORDER BY name
				";
			$rs_2 = $base->dbQuery($sql_2);			
			$no=0;								
			
			//$strXML  = "";
			//$strXML .= "<chart caption='Report By Category' xAxisName='TYPE' yAxisName='QTY' showValues='1' formatNumberScale='1' showBorder='0'>";
			$i=0;
      $tpl->assign('VCAT', $base->dbGetOne("SELECT name FROM concern_type WHERE ct_id={$ct_id}"));
      //if($rs_2==EOF)
      //{
      //  $tpl->assign('NAME2', "");
      //}
			while(!$rs_2->EOF){				
				$sql3 = "SELECT b.name,COUNT(a.ctd_id) AS qty
						FROM concern a,concern_type_detail b 
						WHERE a.ctd_id=b.ctd_id AND a.ctd_id = ".$rs_2->fields['ctd_id']."
						and date(a.date_received) between '{$dt['start']}' and '{$dt['end']}'
						and a.is_approve = 't'
            GROUP BY b.name";
				$rs_3 = $base->dbQuery($sql3);				
				$tpl->assignDynamic('data3',array(
					'NAME' => str_replace("&", "%26", $rs_3->fields['name']),
					'VALUE' => $rs_3->fields['qty'],
					'NAME2' => str_replace("&", "%26", $rs_2->fields['name']),
					'COLOR' => $strColor[$i]
				));
				$tpl->parseConcatDynamic('data3');
				$tpl->assignDynamic('data4',array(
					'NAME' 	=> str_replace("&", "%26", $rs_3->fields['name']),
					'VALUE' => $rs_3->fields['qty'],
					'COLOR' => $strColor[$i]
				));
				$tpl->parseConcatDynamic('data4');
				//$strXML .= "<set label='".$rs_3->fields['name']."' value='".$rs_3->fields['qty']."' />";
				$rs_2->movenext();
				$i++;						
			}
			//$strXML .= "</chart>";
			//$graph_by_category = renderChartHTML("charts/FC_2_3_Pie3D.swf", "", $strXML, "myNext", 350, 240, false);
			//$tpl->assign('GRAPH_BY_CATEGORY', $graph_by_category);
		//}
		//else{
		//	$tpl->assign('GRAPH_BY_CATEGORY', "");	
		//}
		// BY MONTH ******************************************************************
		// BY MONTH ******************************************************************
		
		//$strXML  = "";
		//$strXML .= "<chart caption='Report By Type' xAxisName='Month' yAxisName='QTY' showValues='0' formatNumberScale='0' showBorder='1'>";
		//$bln = Array;
		$bln[0]="Jan";
		$bln[1]="Feb";
		$bln[2]="Mar";
		$bln[3]="Apr";
		$bln[4]="Mei";
		$bln[5]="Jun";
		$bln[6]="Jul";
		$bln[7]="Aug";
		$bln[8]="Sep";
		$bln[9]="Oct";
		$bln[10]="Nov";
		$bln[11]="Dec";
		
		//$bln2 = array;
		$bln2[0]="1";
		$bln2[1]="2";
		$bln2[2]="3";
		$bln2[3]="4";
		$bln2[4]="5";
		$bln2[5]="6";
		$bln2[6]="7";
		$bln2[7]="8";
		$bln2[8]="9";
		$bln2[9]="10";
		$bln2[10]="11";
		$bln2[11]="12";
		$i=0;
		$j=5;
				
		foreach($bln2 as $k => $v){			
			$sql = "SELECT count(a.cid) FROM concern a,concern_type_detail b 
				WHERE a.ctd_id=b.ctd_id AND date_part('mon',a.date_received)='$bln2[$i]'
				and a.is_approve = 't'";
			$rs = $base->dbgetOne($sql);			
			$tpl->assignDynamic('data5',array(
					'NAME' => $bln[$i],
					'VALUE' => $rs,
					'COLOR' => $strColor[$j]
					
				));
				$tpl->parseConcatDynamic('data5');
				$tpl->assignDynamic('data6',array(
					'NAME' => $bln[$i],
					'VALUE' => $rs,
					'COLOR' => $strColor[$j]
			));
			$tpl->parseConcatDynamic('data6');
			//$strXML .= "<set label='".$bln[$i]."' value='".$rs."' link='' />";
			$i++;$j++;
		}
		//$strXML .= "</chart>";
		//echo renderChartHTML("style/Column3D.swf", "", $strXML, "myNext", 300, 250, false);
		//$graph_by_month = renderChartHTML("charts/Column2D.swf", "", $strXML, "myNext", 450, 375, false);
        //$graph_by_month = renderChartHTML("charts/MSLine.swf", "", $strXML, "myNext", 450, 375, false);
		//$graph_by_type = renderChartHTML("style/Column3D.swf", "", $strXML, "myNext", 450, 375, false);
		//$tpl->assign('GRAPH_BY_MONTH', $graph_by_month);
		
		$this->tpl = $tpl;	
	}/*}}}*/
	
	function sub_doctor_search($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('crm.doctor_search.html');
		$nam_dok = $this->Q['nama_dokter'];
	
		($nam_dok != '' )? $tpl->assign('VNAMA_DOKTER', $nam_dok) : $tpl->assign('VNAMA_DOKTER', '');
		//$sql_dept = $sql = "(SELECT '--".$base->getLang('Semua Departemen')."--' as name_formal,-1 as did) UNION SELECT name_formal,did FROM department where did NOT IN(17,5) ORDER BY name_formal ASC";
		//icep, disamain sama di doctor.inc.php->sub_doctor_search [master data->setup->dokter->data dokter]
        $sql_dept = $sql = "SELECT * 
						FROM
							 ((SELECT '--".$base->getLang('Semua Departemen')."--' as name_formal,-1 as did,1 as vall) 
							 UNION 
							 (SELECT name_formal,did, 0 as vall FROM department where is_dept_list IN ('2','3') AND  
                            --dept_type = '0' AND
                            is_del = FALSE AND is_inactive = FALSE)) a
						ORDER BY vall DESC, name_formal ASC";
        $rs = $base->dbquery($sql_dept);
	
		//assign static
		$tpl->assign(array(
			'AHREF' => '?',
			'TITLE' => $base->getLang('Search Doctor'),
			'CARI_DOKTER' => $base->getLang('Nama Dokter'),
			'HIDDEN' => "<input type=hidden name=\"mod\" value=\"crm_doctor_search_result\">",
			'FIND' => $base->getLang('CARI'),
			'DEPT' => $base->getLang('Departemen'),
			'VDEPT'=>$rs->getmenu2('did',$this->get_var('did'),false,false,0,'class="textbox"')
		));
	
			$this->tpl = $tpl;
	}/*}}}*/
	
	function sub_doctor_list($base)/*{{{*/
  	{
    		$tpl = $base->_get_tpl('crm.doctor_list.html');
		$nam_dok = $this->Q['nama_dokter'];
		$nam_dok = strtolower($nam_dok);
		$d = new dateParse();
		$did = $this->get_var('did');
		
	    	$tpl->defineDynamicBlock('row');
	    	$tpl->assign('LIST',$base->getLang('List of Doctor'));

    		$sql = "SELECT 
              		DISTINCT(a.pid),a.name_real,a.pid,b.short_id,a.ph_code,a.ph_nr,a.mobile_nr, 
              		a.sex,b.job_function_title,b.ir_code,b.date_join,b.is_discharged
            		FROM person a,emp b
            		WHERE a.pid=b.pid AND a.is_dead='f' AND a.is_doctor='t'";

		if($nam_dok != ''){
			$sql .= " AND ((LOWER(a.name_real) LIKE '%%{$nam_dok}%%') or (LOWER(a.name_marga) LIKE '%%{$nam_dok}%%'))";
		}
		
		$nama_dept ="";
		if($did != '-1')
		{
			$nama_dept = $base->dbquery("select name_formal from department where did='$did'");
			$nama_dept = "".$base->getLang('untuk departemen')." ".$nama_dept->fields['name_formal'];
			$sql .= "  AND (SELECT c.did FROM doctor_dept c WHERE c.empid=b.empid AND c.did='$did') ='$did'";
		}
			
		$sql .= " ORDER BY a.name_real";
		
    		$rss= $base->db->Execute($sql);
		$count_row= $rss->RecordCount();

		$p = new TeraNavbar($base);
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$l= "";
		$links = $p->getlinks("all","on");

		if($count_row > $base->kcfg['maxnum']){
			for ($y = 0; $y < count($links); $y++)
				{
					$l .= $links[$y] ."&nbsp;&nbsp;";
				}
				$tpl->assign('PREVNEXT',$l);
			}else{
			$tpl->assign('PREVNEXT','');
		}
		
		$nama_dok = ($nam_dok !="" )? ucfirst($nam_dok) :""; 
		if ($rs->EOF){
			$tpl->assign('KOSONG',"<tr align='center'><td colspan='7' bgcolor=\"#EEEEEE\">".$base->getLang('Tidak ada dokter')." $nama_dok $nama_dept </td></tr>");
      			$tpl->assign('row','');
    		}
		$num=(@intval($this->Q['row']))*15;
		$no = 1;
    		while (!$rs->EOF){
			$tpl->assign('KOSONG', '');
			$status = ($rs->fields['is_discharged'] == 'f')? $base->getLang('Aktif') : $base->getLang('Non aktif') ;
			$tpl->AssignDynamic('row', array(
						'VNO'=>$no+$num,
			            		'TITEL'   => '&nbsp;' . $rs->fields['short_id'],
			            		'NAMA'    => "<a href='?mod=crm_doctor_detail&pid={$rs->fields['pid']}'>".$this->_get_doctor_name($base,$rs->fields['pid'])." </a>",
						'VSEX'    =>$this->get_sex_image($rs->fields['sex']),
						'SEX'      => $base->getLang($this->get_sex($rs->fields['sex'])),
            					'JABATAN' => '&nbsp;' . $rs->fields['job_function_title'],
						'TELEPON' => '&nbsp;' . $rs->fields['ph_code'].'-'. $rs->fields['ph_nr'],
						'MOBILE' => '&nbsp;' . $rs->fields['mobile_nr'],
						'JOIN' =>  '&nbsp;' . $d->isodate2string($rs->fields['date_join']),
						'VSTATUS' =>$status
			));
      			$tpl->parseConcatDynamic('row');
      			$rs->moveNext();
			$no++;
    		}
		$tpl->assign(array(
			'Nama'=>$base->getlang('Nama'),
			'Jabatan'=>$base->getlang('Jabatan'),
			'Telepon'=>$base->getlang('Telepon'),
			'Mobile'=>$base->getlang('Mobile'),
			'Tanggal Masuk'=>$base->getlang('Tanggal Masuk'),
			'Status'=>$base->getlang('Status'),
			));

	    	$this->tpl = $tpl;
	    	
  	}/*}}}*/
  	
  	function _get_doctor_empid( &$base,$pid)/*{{{*/ 
	{
		if ($pid == '') $pid = @intval($this->get_var('pid'));
		$sql = "SELECT b.empid from person a,emp b WHERE a.pid=b.pid AND a.pid='$pid' ";
		return $base->dbgetOne($sql);
	}/*}}}*/
  
  	function _get_doctor_is_true( &$base,$pid)/*{{{*/ 
	{
		$sql = "SELECT a.ddid from doctor_dept a,emp b,person c where a.empid=b.empid and b.pid=c.pid and c.pid='$pid'";
		$rs  = $base->dbQuery($sql);
		if(!$rs->EOF){
			return true;
		}else{
			return false;
		}
	}/*}}}*/	
	
	function _fill_tpl_static_vars($base,&$d,&$tpl) /*{{{*/
	{
		$tpl->assign(array(
			'(Ayah/Ibu/Suami/Istri)'=> $base->getlang('(Ayah/Ibu/Suami/Istri)'),
			'Person registration'  => $base->getLang('Form Identitas Dokter'),
			'REG_DATE' => $base->getLang('Tanggal Registrasi'),
			'REG_TIME' => $base->getLang('Waktu Registrasi'),
			'DATENOW' => date('d M Y',time()),
			'TIMENOW' => date('H:m',time()),					
			'TITLE_P' => $base->getLang('DATA DOKTER'),
			'TITLE' => $base->getLang('FORM DATA DOKTER'),
			'TITLE_DETAIL' => $base->getLang('Data Pribadi'),
			'ID_DOKTER'  => $base->getLang('No ID Dokter'),
			'DOCTOR_ID'	=> $base->getLang('No.ID dokter'),
			'DOCTOR_TARIF'	=> $base->getLang('Tarif Konsultasi Dokter'),
			'RS_TARIF'	=> $base->getLang('Jasa Rumah Sakit'),
			'DOCTOR_TARIF_P'	=> $base->getLang('Tarif Konsultasi Dokter'),
			'DOCTOR_TARIF_NITE'	=> $base->getLang('Tarif Konsultasi Dokter'),
			'DOCTOR_TARIF_ASKES'	=> $base->getLang('Tarif Konsultasi Dokter'),
			'RS_NITE_TARIF'	=> $base->getLang('Jasa Rumah Sakit'),
			'DOCTOR_TARIF_NITE_P'	=> $base->getLang('Tarif(Perusahaan) Poli malam'),
			'DOCTOR_TARIF_KHUSUS'	=> $base->getLang('Tarif Visite '),
			'Poliklinik_Sore'	=>$base->getLang('Poliklinik Sore'),
			'Poliklinik_Pagi'	=>$base->getLang('Poliklinik Pagi'),
			'Pasien_Umum'		=>$base->getLang('Pasien Umum'),
			'Pasien_Perusahaan'	=>$base->getLang('Pasien Perusahaan'),
			'Askes'				=>$base->getLang('Askes'),
			'Tarif_Kesepakatan'	=>$base->getLang('Tarif kesepakatan'),
			'Tarif_Skb'			=>$base->getLang('Tarif SKB'),
			'NAME'=> $base->getLang('Nama'),
			'NAME_DESC'      => $base->getLang('Nama Depan'),
			'NAME_FAMILY' => $base->getLang('Nama Belakang'),
			'NAME_MARGA' => $base->getLang('Nama Marga'),
			'NAME_REAL' => $base->getLang('Nama Asli'),
			'WORKPLACE' => $base->getLang('Tempat Kerja'),
			'TIPE_TARIF'=>$base->getLang('Tipe Tarif'),
			'JOB' => $base->getLang('Pekerjaan'),
			'BIRTH_PLACE' => $base->getLang('Tempat Lahir'),
			'DATE_BIRTH' => $base->getLang('tanggal Lahir'),
			'SEX' => $base->getLang('Jenis Kelamin'),
			'MALE' => $base->getLang('Laki-laki'),
			'FEMALE' => $base->getLang('Perempuan'),
			'BLOOD_GROUP' => $base->getLang('Golongan Darah'),
			'ADDR_DESC'  => $base->getLang('Alamat Rumah'),
			'ADDR_STR' => $base->getLang('Jalan'),
			'ADDR_CITY' => $base->getLang('Kota'),
			'ADDR_ZIP' => $base->getLang('Kode POS'),
			'KELURAHAN' => $base->getLang('Kelurahan'),
			'KECAMATAN' => $base->getLang('Kecamatan'),
			'KABUPATEN' => $base->getLang('Kabupaten'),
			'RELIGION'		=> $base->getLang('Agama'),
			'ADDR_PROV' => $base->getLang('Propinsi'),
			'CITIZENSHIP' => $base->getLang('Kewarganegaraan'),
			'PH_CODE' => $base->getLang('Kode Telepon'),
			'PH_NR' => $base->getLang('Telepon'),
			'OPH_CODE' => $base->getLang('Kode Telepon Kantor'),
			'OPH_NR' => $base->getLang('Telepon'),
			'MOBILE_NR' => $base->getLang('Handphone'),
			'OFF_ADDRESS' => $base->getLang('Alamat Kantor'),
			'OFF_ADDR' => $base->getLang('Alamat'),
			'FAX_CODE' => $base->getLang('Kode FAX'),
			'FAX_NR' => $base->getLang('Nomor FAX'),
			'EMAIL' => $base->getLang('Email'),
			'CIVIL_STATUS' => $base->getLang('Status'),
			'SINGLE' => $base->getLang('Belum Menikah'),
			'MARRIED' => $base->getLang('Nikah'),
			'DIVORCED' => $base->getLang('Divorced'),
			'WIDOWED' => $base->getLang('Widowed'),
			'SEPARATED' => $base->getLang('Separated'),
			'LAST_EDU' => $base->getLang('Pendidikan Terakhir'),
			'ETHNIC' => $base->getLang('Suku'),
			'OTHER_ID' => $base->getLang('ID Lain'),
			'OTHER_IDNR' => $base->getLang('Nomor ID Lain'),
			'NAT_IDNR' => $base->getLang('Nomor KTP'),
			'JOB_DESC' => $base->getLang('Keterangan Pekerjaan'),
			'SHORT_ID' => $base->getLang('Title'),
			'IR_CODE' => $base->getLang('Title Spesialis'),
			'CONTRACT_CLASS' => $base->getLang('Jenis Kontrak'),
			'JOB_FUNCTION_TITLE' =>$base->getLang('Jabatan'),
			'DOCTOR_TARIF_VISITE' =>$base->getLang('Tarif Dokter Visite'),
			'DATE_JOIN' => $base->getLang('Tanggal masuk'),  
			'DATE_EXIT' => $base->getLang('Tanggal keluar'),
			'CONTRACT_START' => $base->getLang('Tanggal awal kontrak'),    
			'CONTRACT_END' => $base->getLang('Tanggal akhir kontrak'),
			'DOC_TAMU'    => $base->getLang('Dokter Tamu'),
			'DEPT_TUJUAN' => $base->getLang('Departemen'),
			'EDIT'		=>$base->getLang('Edit'),
			'SUBMIT' => $base->getLang('Simpan'),
			'DELETE' => $base->getLang('Delete'),
			'BACK'   => $base->getLang('Kembali'),
			'LOGIN_ID'=> $base->getLang('Login ID'),
			'PASS'		=>$base->getLang('Password'),
			'CONF_PASS' =>$base->getLang('Confirm Password'),
			'SID'			=>MYSID,
			'CANCEL' => $base->getLang('Batal'),
			'VACTIVE'=> $base->getLang('Aktivasi'),
			'SHARE_KONSUL'=>$base->getLang('Sharing Konsultasi'),
			'SHARE_VISITE'=>$base->getLang('Sharing Visite'),
			'checklist_jika_dokter_tamu'=>$base->getLang('checklist jika dokter tamu'),
			'GROUP_TARIF'				=>$base->getLang('Kelompok Dokter'),
			'IMAGE_TITLE'			=>$base->getLang('Foto Dokter'),
			'PHOTONAME'				=>$base->getLang('Foto'),
		));
		
	}/*}}}*/
	
	function _fill_dynamic_vars($base,&$d,&$tpl,&$rs) /*{{{*/
	{
		$d = new DateParse;
		($rs->fields['contract_end'] != '')? $vcontract_end = $d->isodate2string($rs->fields['contract_end']): $vcontract_end = "-";
		($rs->fields['contract_start'] != '')? $vcontract_start = $d->isodate2string($rs->fields['contract_start']): $vcontract_start = "-";
		($rs->fields['date_join'] != '')? $date_join = $d->isodate2string($rs->fields['date_join']) : $date_join = "-";
		($rs->fields['date_exit'] != '')? $date_exit = $d->isodate2string($rs->fields['date_exit']) : $date_exit = "-";
		($rs->fields['stdrate'] != '')? $vdoctor_tarif = $this->format_money($base,$rs->fields['stdrate']): $vdoctor_tarif = "";
		($rs->fields['stdrate_p'] != '')? $vdoctor_tarif_p = $this->format_money($base,$rs->fields['stdrate_p']): $vdoctor_tarif_p = "";
		($rs->fields['stdrate_malam'] != '')? $vdoctor_tarif_nite = $this->format_money($base,$rs->fields['stdrate_malam']): $vdoctor_tarif_nite = "";
		($rs->fields['stdrate_p_malam'] != '')? $vdoctor_tarif_nite_p = $this->format_money($base,$rs->fields['stdrate_p_malam']): $vdoctor_tarif_nite_p = "";
		($rs->fields['tarif_rs'] != '')? $vtarif_rs = $this->format_money($base,$rs->fields['tarif_rs']): $vtarif_rs = "";
		($rs->fields['tarif_rs_malam'] != '')? $vtarif_rs_nite = $this->format_money($base,$rs->fields['tarif_rs_malam']): $vtarif_rs_nite = "";
		($rs->fields['tarif_rs_p'] != '')? $vtarif_rs_p = $this->format_money($base,$rs->fields['tarif_rs_p']): $vtarif_rs = "";
		($rs->fields['tarif_rs_p_malam'] != '')? $vtarif_rs_p_nite = $this->format_money($base,$rs->fields['tarif_rs_p_malam']): $vtarif_rs_p_nite = "";
		
		($rs->fields['stdrate_kesepakatan'] != '')? $vtarif_kesepakatan = $this->format_money($base,$rs->fields['stdrate_kesepakatan']): $vtarif_kesepakatan = "";
		($rs->fields['stdrate_skb'] != '')? $vtarif_skb = $this->format_money($base,$rs->fields['stdrate_skb']): $vtarif_skb = "";
		
		$ttid_1=$rs->fields['ttid'];
		if(empty($ttid_1))
			$ttid_2=0;
		else
		{
			$cek_tipe="SELECT A.ttname FROM tariff_type A WHERE A.ttid='$ttid_1'";
			$ttname=$base->dbGetOne($cek_tipe);
		}
		
		$tpl->assign(array(
					'VTIPE_TARIF'			=> $ttname,
					'VNAME_REAL' 			=> $rs->fields['name_real'],
					'VNAME_MARGA' 			=> $rs->fields['name_marga'],
					'VNAME_FAMILY' 			=> $rs->fields['name_family'],
					'MALE_CHECKED' 			=> ($rs->fields['sex']=='m') ? 'checked':'',
					'FEMALE_CHECKED' 		=> ($rs->fields['sex']=='f') ? 'checked':'',
					'VSEX' 					=> $this->get_sex($rs->fields['sex']) . "&nbsp;",
					'VNAT_IDNR' 			=> $rs->fields['nat_id_nr '],
					'VBIRTH_PLACE' 			=> $rs->fields['birth_place'],
					'VBIRTH_DATE'			=> $d->isodate2string($rs->fields['date_birth'])." &nbsp;",
					'OPT_DATE' 				=> $d->get_combo_option_date($rs->fields['bday']),
					'OPT_MONTH'  			=> $d->get_combo_option_month($rs->fields['bmonth']),
					'BYEAR'					=> $rs->fields['byear'],
					'VCITIZENSHIP' 			=> $rs->fields['citizenship'],
					'VRELIGION' 			=> $rs->fields['religion'],
					'VLAST_EDU' 			=> $rs->fields['last_education'],
					'VJOB'					=> $rs->fields['job'],
					'VLOGIN_ID'				=> $rs->fields['login_name'],
					'VPASS'					=> $rs->fields['login_pass'],
					'VADDR_STR' 			=> $rs->fields['addr_str'],
					'VKELURAHAN' 			=> $rs->fields['kelurahan'],
					'VKECAMATAN' 			=> $rs->fields['kecamatan'],
					'VKABUPATEN' 			=> $rs->fields['kabupaten'],
					'VADDR_PROV' 			=> $rs->fields['addr_province'],
					'VADDR_ZIP' 			=> $rs->fields['addr_zip'],
					'VMOBILE_NR'			=> $rs->fields['mobile_nr'],
					'VOFF_ADDR' 			=> $rs->fields['office_addr'],
					'VPH_CODE' 				=> $rs->fields['ph_code'],
					'VPH_NR' 				=> $rs->fields['ph_nr'],
					'VOPH_CODE' 			=> $rs->fields['office_ph_code'],
					'VOPH_NR' 				=> $rs->fields['office_ph_nr'],
					'VDATE_JOIN' 			=> $date_join ." &nbsp;",
					'VDATE_EXIT'		 	=> $date_exit ." &nbsp;",
					'VCONTRACT_START' 		=> $vcontract_start." &nbsp;", 
					'VCONTRACT_END' 		=> $vcontract_end." &nbsp;", 					
					'VSHORT_ID' 			=> $rs->fields['short_id'],
					'VIR_CODE' 				=> $rs->fields['ir_code'],
					'VDOCTOR_ID' 			=> $rs->fields['nomor_dokter'],
					'VDOCTOR_TARIF' 		=> $vdoctor_tarif ,
					'VDOCTOR_TARIF_P' 		=> $vdoctor_tarif_p ,
					'VDOCTOR_TARIF_NITE' 	=> $vdoctor_tarif_nite ,
					'VDOCTOR_TARIF_NITE_P' 	=> $vdoctor_tarif_nite_p ,
					'VTARIF_RS'				=> $vtarif_rs,
					'VTARIF_RS_NITE'		=> $vtarif_rs_nite,
					'VTARIF_RS_P'			=> $vtarif_rs_p,
					'VTARIF_RS_P_NITE'		=> $vtarif_rs_p_nite,
					'VTARIF_KESEPAKATAN'	=> $vtarif_kesepakatan,
					'VTARIF_SKB'			=> $vtarif_skb,
					'VCONTRACT_CLASS' 		=> $rs->fields['contract_class'],
					'VJOIN_BDATE'  			=> $d->get_combo_option_date($rs->fields['join_bdate']),
					'VJOIN_BMONTH'  		=> $d->get_combo_option_month($rs->fields['join_bmonth']),
					'VJOIN_BYEAR'			=> $rs->fields['join_byear'],
					'VEXIT_BDATE'  			=> $d->get_combo_option_date($rs->fields['exit_bdate']),
					'VEXIT_BMONTH'  		=> $d->get_combo_option_month($rs->fields['exit_bmonth']),
					'VEXIT_BYEAR'			=> $rs->fields['exit_byear'],
					'VCON_START_BDATE'  	=> $d->get_combo_option_date($rs->fields['con_start_bdate']),
					'VCON_START_BMONTH'  	=> $d->get_combo_option_month($rs->fields['con_start_bmonth']),
					'VCON_START_BYEAR'		=> $rs->fields['con_start_byear'],
					'VCON_END_BDATE'  		=> $d->get_combo_option_date($rs->fields['con_end_bdate']),
					'VCON_END_BMONTH'  		=> $d->get_combo_option_month($rs->fields['con_end_bmonth']),
					'VCON_END_BYEAR'		=> $rs->fields['con_end_byear'],
					'CHECKLIST'         	=> ($rs->fields['is_doc_tamu'] == 't')?'checked':'',
					'VDOC_TAMU'         	=> ($rs->fields['is_doc_tamu'] == 't')?'Dokter Tamu':'Dokter Tetap',
					'VJOB_FUNCTION_TITLE' 	=> $rs->fields['job_function_title'],
					//'VWHOAMI' => $_SESSION['userdata']->login_name,
					'VWHOAMI' 				=> $this->P['user_id'],
					'VPID' 					=> $rs->fields['pid'],
					'VSHARE_KONSUL'			=> round($rs->fields['share_konsul'],3),
					'VSHARE_KONSUL_M'		=> round($rs->fields['share_konsul_m'],3),
					'VSHARE_VISITE'			=> round($rs->fields['share_visite'],3),
					//'egname'				=> ($rs->fields['egid']!='')?$base->dbGetOne('select egname from emp_group where egid='.$rs->fields['egname']):'',
					'egid'					=> ($rs->fields['egid']!='')?$rs->fields['egid']:'',
					'VIMAGE'						=> 	$rs->fields['photo'] == ''? $base->getLang('Belum Ada Data') : 
																	(
																					 is_file('images/photo/'.$rs->fields['photo']) ? 
																						'<img src="images/photo/'.$rs->fields['photo']. '" width="150" border="1" />'
																					: $base->getLang('File tidak dapat ditemukan')
																	),

        	));		 		  			
	}/*}}}*/
	
  	function sub_doctor_detail($base)/*{{{*/
	{		
		$tpl = $base->_get_tpl('crm.doctor_detail.html'); // PENGAMBILAN DATA 
		$d = new DateParse;
		$pid =@intval($this->get_var('pid'));
		if($pid == '')
		{
		$this->sub_view_flow($base);
		return ;
		}

		$tpl->defineDynamicBlock(array('dept','doc_class'));

		$empid = $this->_get_doctor_empid($base,$pid);
		$cek_doctor = $this->_get_doctor_is_true($base,$pid);
		
		if ($cek_doctor)
		{
			$sql_dept = "select a.did,a.name_short,a.dept_code,b.did as isi from department a,doctor_dept b WHERE a.did=b.did AND 
									 b.empid='$empid' order by a.did";
			$rs				= $base->dbQuery($sql_dept);
			
			while(!$rs->EOF)
				{	
						for($a=0;$a<4;$a++)
						{	
							($rs->fields['isi'] != '')? $field .= "<td width=\"25%\" bgcolor=\"#EAEAEA\"> - ".$rs->fields['name_short']."</td>" : $field .= "<td bgcolor=\"#EAEAEA\">&nbsp;</td>" ;
							
							$tpl->assignDynamic('dept',array(
														'VDEPT_TARGET' =>$field
														));
							$rs->moveNext();
						}
							$tpl->parseConcatDynamic('dept');
							$field = '';
				}
		}else{
				$tpl->assign('dept',"<div align=\"right\"><a href=\"?mod=doctor_add_dept&pid=".$pid."&empid=".$empid."\" OnClick=\"NewWindow(this.href,'add_doctor_dept','700','425','yes');return false;\">[".$base->getLang('Data Departemen')."]</a></div>");
		}

		$sql = "SELECT a.*,b.* FROM person a,emp b 
						WHERE a.is_doctor='t' AND a.pid='$pid' AND b.pid=a.pid" ;

		$rs = $base->dbquery($sql);
		
		if ($rs->EOF)
		{
			$tpl = $base->getMessagePage('Data tidak ada');
			$this->tpl = $tpl;
			return;
		}else{
			$tpl->assign('VEMPID',$empid);
		}
			
		$tpl->assign('VPID',$pid);
		$this->_fill_tpl_static_vars($base,$d,$tpl);
		$this->_fill_dynamic_vars($base,$d,$tpl,$rs);

		$mod = $this->get_var('mod');
		$link = "<a href=\"?mod=doctor_harga_khusus&pid=".$pid."&".MYSID."\" OnClick=\"NewWindow(this.href,'doctor_harga_khusus','400','500','yes');return false;\">[".$base->getLang('Setup Tarif Visite')."]</a>";
		
		$vlogin_id = "&nbsp;[<a href=\"?mod=doctor_login&pid=".$pid."&".MYSID."\" OnClick=\"NewWindow(this.href,'login','450','230','no');return false;\">".$base->getLang('Informasi Login')."</a>]";

		// start doctor tarif detail 
		$tpl ->assign(array(
					'TITLE'				=>$base->getLang('List Harga Khusus Dokter'),
					'VACTION' => $action,
					'NAMA_DOKTER' =>$base->getLang('Nama Dokter'),
					'SID'=>MYSID
						));

		$sql_hcid="SELECT a.hcid,a.class_name,b.tarif_khusus, b.tarif_khusus_p,b.pid,b.dtvid FROM hotel_class a ,doctor_tarif_visite b WHERE b.hcid=a.hcid AND b.pid='$pid' AND b.tarif_khusus !='0' ORDER BY hcid";
		$rs = $base->dbquery($sql_hcid);

        //print $sql_hcid;
		
		if($rs->EOF)
		{
		$tpl->assign('doc_class','');
		$tpl->assign(array(
								'NAMA_CLASS' =>'',
								'HARGA' =>'',
                                'HARGA_UMUM' => '',
                                'HARGA_PERU' => '',
							));
		}else{
		$tpl->assign(array(
								'NAMA_CLASS' =>$base->getLang('Nama Class'),
								'HARGA' =>$base->getLang('Tarif Dokter'),
                                'HARGA_UMUM' => $base->getLang('Umum'),
                                'HARGA_PERU' => $base->getLang('Perusahaan')
								));
		}

		while(!$rs->EOF)
		{
			if($rs->fields['tarif_khusus'] == '0'){
			  $tarif = "";
			  $delete = '';
			}else{
				$delete = "[<a href=\"?mod=doctor_harga_khusus_act&dtvid=".$rs->fields['dtvid']."&pid=$pid&action=delete\">delete</a>]";
				$tarif = $this->format_money($base,$rs->fields['tarif_khusus']);
                $tarif_p = $this->format_money($base,$rs->fields['tarif_khusus_p']);
			}
				$tpl->assignDynamic('doc_class',array(
														'VNAMA_CLASS' =>$rs->fields['class_name'],
														'VPID' =>$pid,
														'VDELETE' => $delete,
														'VHARGA_UMUM' => $tarif,
                                                        'VHARGA_PERU' => $tarif_p
														));
			$tpl->ParseConcatDynamic('doc_class');
			$rs->moveNext();
		}

		// end doctor tarif detail 
				
		$tpl->assign(array (
							'VLOGIN_IDD'=>$vlogin_id,
							'VHARGA_DOKTER'=>$link,
							'SID'=>MYSID
							));
					
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_event_calendar_old($base)/*{{{*/
	{
			//loadclass('dateparse');
    	$d = new dateparse;
			//get html file
			$tpl = $base->_get_tpl("crm.event_calendar.html");  		

			//define row3
  		$tpl->defineDynamicBlock('row3');
  		
			$awal  = $this->get_var('start_date', '');
			$akhir  = $this->get_var('finish_date', '');

			//assign header-name
			$tpl->assign(array(
  			'DATE' 			 => $base->getLang('Tanggal'),
  			'EVENT_NAME' => $base->getLang('Event\'s Name'),
  			'EVEN_DESC'	 => $base->getLang('Keterangan'),
  			'MULAI'	 => $base->getLang('Tanggal Mulai'),
  			'AKHIR'	 => $base->getLang('Tanggal Akhir'),
  		));	    	


			//cari apakah benar penulisan tanggal awal
			if (ereg ("([0-9]{1,2})-([0-9]{1,2})-([0-9]{4})", $awal, $regs)) 
			{
				$sawal 	= $regs[3].'-'.$regs[2].'-'.$regs[1];
			}
			else
			{
					$sawal = '';
					$awal = '';
			}
			
			if (ereg ("([0-9]{1,2})-([0-9]{1,2})-([0-9]{4})", $akhir, $regs))
			{
				$sakhir 	= $regs[3].'-'.$regs[2].'-'.$regs[1];
			}
			else
			{
				$akhir = '';
				$sakhir = '';
			}

			if (($awal != '') && ($akhir != ''))
			{
				//cek apakah tgl awal > tanggal akhir 
				if ($sawal > $sakhir)
				{
					print_r('<script language="javascript">
							alert(\''.$base->getLang('Tanggal awal harus lebih kecil dari tanggal akhir').'\');
						</script>');
					$awal = $akhir = $sawal = $sakhir = '';
				}
			}


			if ($sawal!='' && $sakhir!='')
			{
				$add_sql .= " AND TO_DATE(finish_date, 'YYYY-MM-DD') <= '{$sakhir}'  AND TO_DATE(start_date, 'YYYY-MM-DD') >= '{$sawal}' "; //'YYYY-MM-DD'
			}
			elseif ($sawal=='' && $sakhir!='')
			{
				$add_sql .= " AND TO_DATE(finish_date, 'YYYY-MM-DD') <= '{$sakhir}'"; //'YYYY-MM-DD'
			}
			elseif ($sawal!='' && $sakhir=='')
			{
				$add_sql .= " AND TO_DATE(start_date, 'YYYY-MM-DD') >= '{$sawal}'"; //'YYYY-MM-DD'
			}
		
			//get data from table event 
 			$sql = "SELECT 	to_char(event.start_date,'DD Mon YYYY') as st_date,
	    			to_char(event.finish_date,'DD Mon YYYY') as fi_date,
						start_date,finish_date,
	    			event.title,
						event.description,
	    			event.eid	    			
	    		FROM event	    
					WHERE 1=1 {$add_sql}
	    		ORDER BY event.start_date";	    	
  	//print_r($sql);
			$res3 = $base->dbQuery($sql);
	    $class="odd";
	    if (!$res3->EOF) 
			{
		    	while(!$res3->EOF)
					{
		    		$tpl->assignDynamic('row3',array(
			    				'DATE' 		=> $res3->fields['st_date'].' - ' . $res3->fields['fi_date'],
			    				'TITLE' 	=> "<a href=?mod=event_detail&cmd=event_detail&eid=".$res3->fields['eid']."&".MYSID.">".$res3->fields['title']."</a>",
			    				'DESC' 		=> stripslashes($res3->fields['description']),
			    				'CLASS'         => $class,
			    				'SID'           => MYSID
			    			));			    
											
						if($class=="odd")
		    			$class = "even";
		    		elseif($class=="even")
		    			$class = "odd";	
							
	    			$tpl->parseConcatDynamic('row3');	  				    				    	
		        $res3->moveNext();		
		      }			    
			} 
			else 
			{
				$tpl->assign('row3', '');
			}
            	
			$tpl->assign(array(
				'VMULAI' 		=> $awal,
				'VAKHIR'		=> $akhir, 
			));
		
			$this->tpl = $tpl;
	}/*}}}*/
	
	/*edit erfin*/
	function sub_event_calendar($base)/*{{{*/
	{
			//loadclass('dateparse');
		$d = new dateparse;
			//get html file
			$tpl = $base->_get_tpl("crm.event_calendar.html");  		

			//define row3
  		$tpl->defineDynamicBlock('row3');
  		
			$awal  = $this->get_var('start_date', '');
			$akhir  = $this->get_var('finish_date', '');

			//menu filter
		  
			$sql=	"SELECT '".$base->getLang('Yang Akan Datang')."' AS VT ,1 AS trtype UNION
				 SELECT '".$base->getLang('Yang Sudah Lewat')."' AS VT,2 AS trtype ORDER BY trtype";
			$menu_filter = $base->dbQuery($sql);
			//$cbFilter = $menu_filter->getMenu2('filter_kegiatan',$this ->get_var('filter_kegiatan'),true,false,0,'id="filter_kegiatan" class="textbox" style="width:100%"'); // onchange="javascript:(this).form.submit();"
			
			$cbFilter = "<select name='filter_kegiatan' id='filter_kegiatan' class='textbox' style='width:100%' onchange='javascript:(this).form.submit();'><option selected></option><option value='1'>Yang Akan Datang</option><option value='2'>Yang Sudah Lewat</option></select>";
			//assign header-name
			$tpl->assign(array(
  			'DATE' 			 => $base->getLang('Tanggal'),
  			'EVENT_NAME' => $base->getLang('Event\'s Name'),
  			'EVEN_DESC'	 => $base->getLang('Keterangan'),
  			'MULAI'	 => $base->getLang('Tanggal Mulai'),
  			'AKHIR'	 => $base->getLang('Tanggal Akhir'),
			'VFILTER' => $cbFilter,
  		));	    	

		if(strpos($this->get_var('search'),'yes') !== false)
		{
			$filter_result = $this->get_var('filter_kegiatan');
			$date_now = date('Y-m-d');
			if($filter_result > 0)
			{
				if($filter_result == 1){
					$add_sql .= "AND start_date >= '$date_now'";
				}
				else{
					$add_sql .= "AND finish_date <= '$date_now'";
				}
				$awal = '';
				$akhir = '';
			}
			else
			{
				//cari apakah benar penulisan tanggal awal
				if (ereg ("([0-9]{1,2})-([0-9]{1,2})-([0-9]{4})", $awal, $regs)) 
				{
					$sawal 	= $regs[3].'-'.$regs[2].'-'.$regs[1];
				}
				else
				{
						$sawal = '';
						$awal = '';
				}
				
				if (ereg ("([0-9]{1,2})-([0-9]{1,2})-([0-9]{4})", $akhir, $regs))
				{
					$sakhir 	= $regs[3].'-'.$regs[2].'-'.$regs[1];
				}
				else
				{
					$akhir = '';
					$sakhir = '';
				}
	
				if (($awal != '') && ($akhir != ''))
				{
					//cek apakah tgl awal > tanggal akhir 
					if ($sawal > $sakhir)
					{
						print_r('<script language="javascript">
								alert(\''.$base->getLang('Tanggal awal harus lebih kecil dari tanggal akhir').'\');
							</script>');
						$awal = $akhir = $sawal = $sakhir = '';
					}
				}
	
	
				if ($sawal!='' && $sakhir!='')
				{
					$add_sql .= " AND start_date >= TO_DATE('$sawal', 'YYYY-MM-DD') AND finish_date <= TO_DATE('$sakhir', 'YYYY-MM-DD')"; //'YYYY-MM-DD'
				}
				elseif ($sawal=='' && $sakhir!='')
				{
					$add_sql .= " AND finish_date >= TO_DATE('$sakhir','YYYY-MM-DD')"; //'YYYY-MM-DD'
				}
				elseif ($sawal!='' && $sakhir=='')
				{
					$add_sql .= " AND start_date <= TO_DATE('$sawal', 'YYYY-MM-DD')"; //'YYYY-MM-DD'
				}
			}
			
		}	
		
			//get data from table event 
 			$sql = "SELECT 	to_char(event.start_date,'DD Mon YYYY') as st_date,
	    			to_char(event.finish_date,'DD Mon YYYY') as fi_date,
						start_date,finish_date,
	    			event.title,
						event.description,
	    			event.eid	    			
	    		FROM event	    
					WHERE 1=1 {$add_sql}
	    		ORDER BY event.start_date";	    	
  	//print_r($sql);
			$res3 = $base->dbQuery($sql);
	    $class="odd";
	    if (!$res3->EOF) 
			{
		    	while(!$res3->EOF)
					{
		    		$tpl->assignDynamic('row3',array(
			    				'DATE' 		=> $res3->fields['st_date'].' - ' . $res3->fields['fi_date'],
			    				'TITLE' 	=> "<a href=?mod=event_detail&cmd=event_detail&eid=".$res3->fields['eid']."&".MYSID.">".$res3->fields['title']."</a>",
			    				'DESC' 		=> stripslashes($res3->fields['description']),
			    				'CLASS'         => $class,
			    				'SID'           => MYSID
			    			));			    
											
						if($class=="odd")
		    			$class = "even";
		    		elseif($class=="even")
		    			$class = "odd";	
							
	    			$tpl->parseConcatDynamic('row3');	  				    				    	
		        $res3->moveNext();		
		      }			    
			} 
			else 
			{
				$tpl->assign('row3', '');
			}
            	
			$tpl->assign(array(
				'VMULAI' 		=> $awal,
				'VAKHIR'		=> $akhir, 
			));
		
			$this->tpl = $tpl;
	}/*}}}*/
	
		function sub_pricelist_old10Nov2010($base)/*{{{*/
	{
		#$base->db->debug=true;
		$ptiid=$this->get_var('ptiid');
		$did = $this->get_var('did');		
		$vmod = $this->get_var('mod');
				
		if($this->get_var('fgid')=="")
			$fgid=1;
		else
			$fgid=$this->get_var('fgid',0);		
		
		if($this->get_var('ttid')=="")
			$ttid=1;
		else
			$ttid = $this->get_var('ttid');		
		
		if ($ptiid)
		{
			$did=$base->dbGetOne("SELECT b.did FROM poly_tdk_list a,poly_tdk_sub b WHERE a.ptiid=$ptiid AND a.ptsid=b.ptsid"); 
		}
		else $did = $this->get_var('did');
		
//		print_r("did nulainya $did");		
		if ($did == 16) // this for radiologi
		{
				$this->_price_list_radiologi($base);
				return;
				$tpl = $base->_get_tpl('list_pemeriksaan.html');
				$tpl->defineDynamicBlock('row1');
				$key = $this->get_var('key');
				$rgrid = $this->get_var('rgrid', 0);
				
				$sqg = "select rad_group_name, rgrid from radiologi_group order by rad_group_name";
				$rg = $base->dbQuery($sqg);
				$mkat = $rg->getMenu2('rgrid', $rgrid, true, false, 0, 'class="textbox" onChange="frm_search.submit();"');
				$tpl->assign('kat', $mkat);
				$tpl->assign('key', $this->get_var('key'));
				$tpl->assign('SID', MYSID);
				//assign static
				$tpl->assign(array(
					'TITLE'	=>	$base->getLang('Setup Jenis Pemeriksaan'),
					'ADD'	=>	$base->getLang('Tambah'),
					'NO'	=>	$base->getLang('No'),
					'JENIS'	=>	$base->getLang('Jenis'),
					'JML_FILM'	=>	$base->getLang('Jml. Film'),
					'TARIF_STD'	=>	$base->getLang('Tarif Std.'),
					'TARIF_PRSH'	=>	$base->getLang('Tarif Perusahaan'),
					'FUNGSI'	=>	$base->getLang('Fungsi'),
					'EDIT'	=>	$base->getLang('Edit Jenis Pemeriksaan'),
					'DELETE'	=>	'Delete '."".$base->getLang('Jenis Pemeriksaan')."",
					'TRF_KHS'	=>	$base->getLang('Lihat Harga Khusus'),
					'Kategori'=>$base->getLang('Kategori'),
					'Cari_Jenis_Pemeriksaan'=>$base->getLang('Cari jenis pemeriksaan'),
					'Bahan_Kontras'=>$base->getLang('BAHAN KONTRAS'),
					'Cari_Jenis_Pemeriksaan'=>$base->getLang('Cari Jenis Pemeriksaan'),
					'Anda yakin akan menghapus Data Radiologi ini'=>$base->getLang('Anda yakin akan menghapus Data Radiologi ini'),
					'IMG1'	=> "<img src=\"images/icon/rp.gif\" alt=\"".$base->getLang('Lihat Harga Khusus')."\" border=\"0\" align=\"absmiddle\">",
					'ALT1'	=>	$base->getLang('Lihat Harga Khusus'),
					'IMG2'	=> "<img src=\"images/icon/waiting.gif\" alt=\"".$base->getLang('Edit Jenis Pemeriksaan')."\" border=\"0\" align=\"absmiddle\">",
					'ALT2'	=>	$base->getLang('Edit Jenis Pemeriksaan'),
					'IMG3'	=> "<img src=\"images/icon/cancel_admission.gif\" alt=\"Delete ".$base->getLang('Jenis Pemeriksaan')."\" width=\"15\" height=\"15\" border=\"0\" align=\"absmiddle\">",
					'ALT3'=>	'Delete'." ".$base->getLang('Jenis Pemeriksaan')."",										
					'SID'	=>	MYSID
				));		
				
				$kat = ($rgrid!=0)?" and a.rgrid=".$rgrid:"";
				$key = ($key!='')?" and lower(a.jenis_periksa) like '%%".strtolower($key)."%%' ":"";
				//sql select
				$sql = "SELECT a.rsid, a.rgrid, a.jenis_periksa, is_kontras, rad_group_name, jenis_periksa
								--, (SELECT tarif_khusus FROM  radiologi_tarif rt WHERE rt.hcid=0 AND rt.rsid=a.rsid) as tarif_khusus
								FROM 	radiologi_setup a,radiologi_group b
								WHERE	a.rgrid=b.rgrid $kat $key
								ORDER BY a.jenis_periksa";
				$rs = $base->dbquery($sql);
		
				$rss= $base->db->Execute($sql);
				$count_row= $rss->RecordCount();
		
				$p = new TeraNavbar($base);
				$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
				$l= "";
				$links = $p->getlinks("all","on");
		
				if($count_row > 15)
				{
					for ($y = 0; $y < count($links); $y++)
						{
							$l .= $links[$y] ."&nbsp;&nbsp;";
						}
						$tpl->assign('PREVNEXT',$l);
					}else{
					$tpl->assign('PREVNEXT','');
				}
		
				if ($rs->EOF)
				{
					$tpl->assign('row1','');
					$tpl->assign('KET',''.$base->getLang('Data Radiologi Masih Kosong').'!');
				}
				else
				{
					$tpl->assign('KET','');
				}
				$no = 1;
				$color[1]='#DEE0E0';
				$color[2]='#F3F3F8';
				$num =(@intval($this->Q['row']))*15;
				$n=1;
				while (!$rs->EOF)
				{
					if($rs->fields['is_kontras']=='t') $kontras="".$base->getLang('Ya')."";
					else $kontras="".$base->getLang('Tidak')."";
		
					($n==1)?$n=2:$n=1;
					$tpl->assignDynamic('row1',array(
								'VNO'	=>	$no+$num,
								'BGCOLOR'	=>	$color[$n],
								'VGROUP'	=> $rs->fields['rad_group_name'],
								'VJNS'	=>	$rs->fields['jenis_periksa'],
								'VBHN_KON'	=> $kontras,
							//	'VJML_FILM'	=>	$rs->fields['jml_film'],
								'VTARIF_STD'	=>	$this->format_money($base,$rs->fields['tarif_khusus']),
						//		'VTARIF_PRSH'	=>	$this->format_money($base,$rs->fields['stdprice_p']),
								'RSID'	=>	$rs->fields['rsid'],	
								'SID'	=>	MYSID
								));
					$tpl->parseConcatDynamic('row1');
					$rs->MoveNext();
					$no++;
				}		
				
				$this->tpl = $tpl;
			
		}
		elseif($did == 15) // this for lab
		{
			$this->_price_list_lab($base);
			return;
		}
		else
		{
				$tpl = $base->_get_tpl('crm_pricelist.html');				
				$tpl->defineDynamicBlock('row');
							
							$tpl->defineDynamicBlock('type');
							$tpl->defineDynamicBlock('subtype');
							$tpl1 = & $tpl->defineDynamicBlock('poly');
							$tpl2 = & $tpl1->defineDynamicBlock('subpoly');
				
				$act= $this->get_var('act');		
				
				$sql1 = "SELECT name_short,did FROM department WHERE (did = 15 or did = 16 or did = 14)
								 UNION 
								 SELECT name_short,did FROM poly_list ORDER BY did";
				$rs1  = $base->dbQuery($sql1);
				$lnd =  $rs1->getMenu2('did',$did,true,false,0, ' onchange="this.form.submit();" class="textbox"');
				
				
				$sql2 = "SELECT fgname,fgid FROM firm_group ORDER BY fgid";
				$rs2  = $base->dbQuery($sql2);
				$data =  $rs2->getMenu2('fgid',$fgid,false,false,0, '  onchange="this.form.submit();" class="textbox"');
				
				$sql3 = "SELECT ttname,ttid FROM tariff_type ORDER BY ttid";
				$rs3  = $base->dbQuery($sql3);
				$data2 =  $rs3->getMenu2('ttid',$ttid,false,false,0, ' onchange="this.form.submit();" class="textbox"');		
				
				$cols=0;
				$ccols=0;		
				/*$subtype[0] = $base->getLang('Dokter');
				$subtype[1] = $base->getLang('RS');
				$subtype[2] = $base->getLang('JP');
				$subtype[3] = $base->getLang('Other');
				$subtype[4] = $base->getLang('Total');*/
				$subtype[0] = $base->getLang('Total');
					
				$cols=count($subtype);
				$ccols = $ccols+$cols;
				
				$sql = "SELECT ttname,ttid FROM tariff_type WHERE ttid=".$ttid;				
				$rs_type_name = $base->dbGetOne($sql);
				
				
				$tpl->assign(array(
					'TYPE' => $rs_type_name,
					'COLS' => $cols,
				));
				
				
				$i=0;
				for($i==0;$i<$cols;$i++){
					$tpl->assignDynamic('subtype',array(
						'SUBTYPE' => $subtype[$i],					
						));	
					$tpl->parseConcatDynamic('subtype');
				}												
								
				$tpl->assign(array(
					'TITLE'=>$base->getLang('Daftar Harga'),
					'ND'=>$base->getLang('Nama Poliklinik'),
					'LND'=>$lnd,
					'FIRM'=>$base->getLang('Tipe Perusahaan'),
					'VFIRM'=>$data,
					'TTYPE'=>$base->getLang('Tipe Tarif'),
					'VTTYPE'=>$data2,
					'KODE'=>$base->getLang('KODE'),
					'NAMA'=>$base->getLang('Nama Tindakan'),
					'TARIF'=>$base->getLang('Tarif Umum'),
					'TARIF_KHUSUS'=>$base->getLang('Tarif Khusus'),
					'ADD'	=>	$base->getLang('Tambah Tindakan'),
					'Tarif_RJ'=>$base->getLang('Tarif RJ'),
					'Umum'=>$base->getLang('Umum'),
					'Perusahaan'=>$base->getLang('Perusahaan'),
					'Tarif_Ra-In'=>$base->getLang('Tarif Ra-In'),
					'DID'=>$did,
					'NO'=>"No",
					'SID'=>SID,
					'FUNGSI'	=>	$base->getLang('Fungsi'),
					'mod'		=>	$vmod,
					'vnone'		=>	'none',
				));
				
				$sql="SELECT did, name_short FROM department WHERE (did = 15 or did = 16 or did = 14)
								 UNION SELECT did, name_short FROM poly_list";
				if($did!=""){
					$sql="SELECT * FROM (SELECT did, name_short FROM department WHERE (did = 15 or did = 16 or did = 14)
								 UNION SELECT did,name_short FROM poly_list ) plist ";
					$sql.=" WHERE did=".$did;
				}
				$rsd = $base->dbQuery($sql);
				$no=1;		
				while(!$rsd->EOF){			
					$tpl->assignDynamic('poly',array(
							'POLY_NAME' => $rsd->fields['name_short'],
							'COLS2' => $ccols+4,
					));
					
					$sql = "SELECT 	DISTINCT 
							b.subname,
							b.ptsid,
							c.tdkcode,
							c.tdkname,  
							c.ptiid,
							d.cost_dr,d.sales_rs,
							d.cost_jp,d.cost_other,
							d.tarif_tdk,
							d.pttid  					
						FROM department a
						INNER JOIN (poly_tdk_sub b INNER JOIN 
							(poly_tdk_list c INNER JOIN poly_tdk_tarif d 
							ON c.ptiid=d.ptiid)
							ON b.ptsid=c.ptsid) 
						ON b.did = a.did
						WHERE b.did =".$rsd->fields['did']."
						AND d.hcid=0 "
					;	
										
					//if($fgid!="")
						$sql.=" AND d.fgid=".$fgid;
					//else
					//	$sql.=" AND d.fgid=1";				
					//if($ttid!="")
						$sql.=" AND d.ttid=".$ttid;
					//else
					//	$sql.=" AND d.ttid=1";
					$sql.=" GROUP BY b.subname,b.ptsid,c.tdkcode,c.tdkname,d.cost_dr,d.sales_rs,d.cost_jp,d.cost_other,d.tarif_tdk,d.pttid,c.ptiid";
					$rst = $base->dbQuery($sql);						
					if($rst->EOF)
						$tpl1->assignDynamic('subpoly',array(
							'VNO' 		=> '',
							'VKODE' 	=> '',
							'VNAMATDK' 	=> '',
							'VDOKTER' 	=> '',
							'VRS' 		=> '',
							'VJP' 		=> '',
							'VOTHER' 	=> '',
							'VTOTAL' 	=> '',
							'VFUNGSI'	=> '',
						));
					while(!$rst->EOF){					
						$tpl1->assignDynamic('subpoly',array(
							'VNO' 		=> $no,
							'VKODE' 	=> $rst->fields['tdkcode'],
							'VNAMATDK' 	=> "<a href='#' onClick=\"NewWindow('?mod=inpatient_tarif&cmd=inpatient_tarif&ttid=".$ttid."&fgid=".$fgid."&ptiid=".$rst->fields['ptiid']."&pttid=".$rst->fields['pttid']."&tdkname=".$rst->fields['tdkname']."&ptsid=".$rst->fields['ptsid']."&".MYSID."','detail_coa',600,400,'auto')\">".$rst->fields['tdkname']."</a>",
							'VDOKTER' 	=> $this->format_money($base,$rst->fields['cost_dr']),
							'VRS' 		=> $this->format_money($base,$rst->fields['sales_rs']),
							'VJP' 		=> $this->format_money($base,$rst->fields['cost_jp']),
							'VOTHER' 	=> $this->format_money($base,$rst->fields['cost_other']),															
							'VTOTAL' 	=> $this->format_money($base,$rst->fields['tarif_tdk']),
							'VFUNGSI'	=> '<img src="images/icon/rp.gif" onClick="NewWindow(\'?mod=inpatient_tarif&cmd=inpatient_tarif&ttid='.$ttid.'&fgid='.$fgid.'&ptiid='.$rst->fields['ptiid'].'&pttid='.$rst->fields['pttid'].'&tdkname='.$rst->fields['tdkname'].'&ptsid='.$rst->fields['ptsid'].'&'.MYSID.'\',\'TarifDept\',\'650\',\'650\',\'yes\');return false;" alt="{TRF_KHS}!" border=0>',
						));
						$tpl1->parseConcatDynamic('subpoly');
						$rst->moveNext();
						$no++;
					}
					
					$tpl->parseConcatDynamic('poly');
					$tpl2->emptyparsedpage();
					$rsd->moveNext();			
				}
		}
		$this->tpl=$tpl;

	}/*}}}*/
	
	
	function sub_pricelist($base)/*{{{*/
	{
		return $this->sub_laporan_daftar_harga($base);

		//if($this->S['userdata']->pid) $base->db->debug=true;
		$ptiid = $this->get_var('ptiid');
		$did   = $this->get_var('did');		
		$vmod  = $this->get_var('mod');
				
		$fgid  = $this->get_var('fgid',1);		
		$ttid  = $this->get_var('ttid',1);		
		$nama_tdk  = $this->get_var('vtdk');

		$periode_id = $base->dbGetOne("SELECT MAX(periode_id) FROM periode_tarif WHERE periode_start <= NOW()");
		
		if ($ptiid) $did=$base->dbGetOne("SELECT b.did FROM poly_tdk_list a,poly_tdk_sub b WHERE a.ptiid=$ptiid AND a.ptsid=b.ptsid"); 
		else $did = $this->get_var('did');
        $from  =  $this->get_var('from');
        
        //erik rev 29 0kt 10
        if($from=='crm')
		{
            if($this->get_var('is_excel') == 't')
			{
				$tpl = $base->_get_tpl('crm_pricelist_new_excel.html');
				header('content-type: application/vnd.ms-excel');
				header('Content-Disposition: attachment; filename=crm_pricelist_new_excel.xls');
            }
			else
			{
				$tpl = $base->_get_tpl('crm_pricelist_new.html');
			}
			
            $tpl->defineDynamicBlock('subtype');
            $tpl1 = & $tpl->defineDynamicBlock('poly');
			$tpl2 = & $tpl1->defineDynamicBlock('subpoly');
			
			$sql1 = "SELECT x.name_formal, x.did FROM department x
                    WHERE did IN (select did from poly_tdk_sub) or did IN (15,16)
                     ORDER BY x.name_formal"; 
			$rs1  = $base->dbQuery($sql1);
			$lnd  =  $rs1->getMenu2('did',$did,true,false,0, ' onchange="this.form.submit();" class="textbox"');
			
			$sql2 = "SELECT fgname,fgid FROM firm_group ORDER BY fgid";
			$rs2  = $base->dbQuery($sql2);
			$data =  $rs2->getMenu2('fgid',$fgid,false,false,0, '  onchange="this.form.submit();" class="textbox"');
			
			$sql3 = "SELECT ttname,ttid FROM tariff_type ORDER BY ttid";
			$rs3  = $base->dbQuery($sql3);
			$data2 =  $rs3->getMenu2('ttid',$ttid,false,false,0, ' onchange="this.form.submit();" class="textbox"');		
			
			$cols  = 0;
			$ccols = 0;		
			$subtype[0] = $base->getLang('Total');
				
			$cols  = count($subtype);
			$ccols = $ccols+$cols;
			
			$sql = "SELECT ttname,ttid FROM tariff_type WHERE ttid=".$ttid;				
			$rs_type_name = $base->dbGetOne($sql);
			
            $tpl->assign(array(
            'TYPE' => $rs_type_name,
            'COLS' => $cols,
            ));

			$i=0;
			for($i==0;$i<$cols;$i++){
				$tpl->assignDynamic('subtype',array(
				'SUBTYPE' => $subtype[$i],					
				));	
				$tpl->parseConcatDynamic('subtype');
			}												
								
            $tpl->assign(array(
			'VTDK'		=> $nama_tdk,
			'CARI'		=> $base->getLang('Cari'),
			'TDK'		=> $base->getLang('Tindakan'),
			'KLINIK'	=> $base->getLang('Klinik'),
            'TITLE'     => $base->getLang('Tarif'),
            'ND'        => $base->getLang('Nama Poliklinik'),
            'LND'       => $lnd,
            'FIRM'      => $base->getLang('Tipe Perusahaan'),
            'VFIRM'     => $data,
            'TTYPE'     => $base->getLang('Tipe Tarif'),
            'VTTYPE'    => $data2,
            'KODE'      => $base->getLang('KODE'),
            'NAMA'      => $base->getLang('Nama Tindakan'),
            'TARIF'     => $base->getLang('Tarif Umum'),
            'TARIF_KHUSUS'=>$base->getLang('Tarif Khusus'),
            'ADD'	    => $base->getLang('Tambah Tindakan'),
            'Tarif_RJ'  => $base->getLang('Tarif RJ'),
            'Umum'      => $base->getLang('Umum'),
            'Perusahaan'=> $base->getLang('Perusahaan'),
            'Tarif_Ra-In'=>$base->getLang('Tarif Ra-In'),
            'DID'       => $did,
            'NO'        => "No",
            'SID'       => MYSID,
            'FUNGSI'    => $base->getLang('Fungsi'),
            'mod'       => $vmod,
            'from'      => $from,
            'vnone'     => 'none',
            ));
            
            if($did!=""){ 
                $sqladd = " x.did=$did "; 
            }else{ 
                $sqladd = " did IN (select did from poly_tdk_sub) or did IN (15,16)"; 
            }
			$sql = "SELECT * FROM department x
                    WHERE  $sqladd 
                    ORDER BY x.name_formal";
			$rsd = $base->dbQuery($sql);
			$no=1;
            
			while(!$rsd->EOF){			
                $tpl->assignDynamic('poly',array(
                'POLY_NAME' => $rsd->fields['name_formal'],
                'COLS2' => $ccols+5,
                ));
                $did = $rsd->fields['did'];
                //if($did==15){
                    
                //}else
                //if($did==16){
                    
                //}else{
				$addsql_name1 = " AND lower(c.tdkname) like lower('%".strtolower($nama_tdk)."%') ";
				$addsql_name2 = " AND lower(COALESCE(aa.lpgrname,'')||' - '||COALESCE(bb.lpname,'')) like lower('%".strtolower($nama_tdk)."%') ";
				$addsql_name3 = " AND lower(bbb.jenis_periksa) like lower('%".strtolower($nama_tdk)."%') ";
				
                $sql = "(SELECT DISTINCT b.subname, b.ptsid, c.tdkcode, c.tdkname, c.ptiid, d.cost_dr,d.sales_rs,
								d.cost_jp,d.cost_other, d.tarif_tdk, d.pttid  					
						FROM department a, poly_tdk_sub b,  poly_tdk_list_sub xx, poly_tdk_list c LEFT JOIN poly_tdk_tarif d 
							 ON c.ptiid=d.ptiid AND d.hcid = 0
							 AND d.fgid=$fgid
							 AND d.ttid=$ttid
							 AND d.periode_id = $periode_id
						WHERE b.did = a.did and 
							  b.did =$did AND 
							  b.ptsid = xx.ptsid AND
							  xx.ptiid=c.ptiid
							  AND c.is_del <> 't'
							  $addsql_name1 
						GROUP BY b.subname,b.ptsid,c.tdkcode,c.tdkname,d.cost_dr,d.sales_rs,d.cost_jp,d.cost_other,d.tarif_tdk,d.pttid,c.ptiid)
						UNION ALL
						(SELECT aa.lpgrname as sub_name, aa.lpgid as ptsid, to_char(bb.lpid,'0000') as tdkcode, 
								COALESCE(aa.lpgrname,'')||' - '||COALESCE(bb.lpname,'') as tdkname, bb.lpid as ptiid,
								cc.cost_dr,cc.sales_rs, cc.cost_jp,cc.cost_other, 
								(cc.cost_dr + cc.sales_rs + cc.cost_jp + cc.cost_other) as tarif_tdk, cc.ltid as pttid  				
						FROM lab_paramgroup aa, laboratory_param bb 
								LEFT JOIN laboratory_tarif cc ON bb.lpid = cc.lpid AND cc.hcid = 0 AND cc.fgid = $fgid AND cc.periode_id = $periode_id
						WHERE aa.lpgid = bb.lpgid AND
							  bb.is_test = 't' AND
							  15 = $did
							  $addsql_name2 
						ORDER BY bb.lpgid, bb.urutan)
						UNION ALL
						(SELECT aaa.rad_group_name as sub_name, aaa.rgrid as ptsid, to_char(bbb.rsid,'0000') as tdkcode, 
								bbb.jenis_periksa as tdkname, bbb.rsid as ptiid,
								ccc.cost_dr,ccc.sales_rs, ccc.cost_jp,ccc.cost_other, 
								(ccc.cost_dr + ccc.sales_rs + ccc.cost_jp + ccc.cost_other) as tarif_tdk, ccc.rtid as pttid  		
						FROM radiologi_group aaa, radiologi_setup bbb 
								LEFT JOIN radiologi_tarif ccc ON bbb.rsid = ccc.rsid AND ccc.hcid = 0 AND ccc.fgid = $fgid AND ccc.periode_id = $periode_id
						WHERE aaa.rgrid = bbb.rgrid AND
							  16 = $did 
							  $addsql_name3 
						ORDER BY aaa.rgrid )";
					$rst = $base->dbQuery($sql);						
					if($rst->EOF){
					   $tpl1->assignDynamic('subpoly',array(
						'VNO' 		=> '',
						'VKODE' 	=> '',
						'VNAMATDK' 	=> $base->getLang('Tidak ada data'),
						'VKLINIK' 	=> '',
						'VDOKTER' 	=> '',
						'VRS' 		=> '',
						'VJP' 		=> '',
						'VOTHER' 	=> '',															
						'VTOTAL' 	=> '',
						'VFUNGSI'	=> '',
						));
                    }else{
    					while(!$rst->EOF){				
						
							if($did == 15)
							{
								$fungsi = '<img src="images/icon/rp.gif" style="cursor: pointer;" onClick="NewWindow(\'?mod=laboratory_noheader&cmd=list_tarif&lpid='.$rst->fields['ptiid'].'&fgid='.$fgid.'&tdkname='.$rst->fields['tdkname'].'&from=crm&'.MYSID.'\',\'TarifDept\',\'650\',\'650\',\'yes\');return false;" alt="{TRF_KHS}!" border=0>';
							}
							elseif($did == 16)
							{
								$fungsi = '<img src="images/icon/rp.gif" style="cursor: pointer;" onClick="NewWindow(\'?mod=tarif_khusus_radiologi&rsid='.$rst->fields['ptiid'].'&fgid='.$fgid.'&from=crm&'.MYSID.'\',\'TarifDept\',\'650\',\'650\',\'yes\');return false;" alt="{TRF_KHS}!" border=0>';
							}
							else
							{
								$fungsi = '<img src="images/icon/rp.gif" style="cursor: pointer;" onClick="NewWindow(\'?mod=inpatient_tarif&cmd=inpatient_tarif&from=crm&ttid='.$ttid.'&fgid='.$fgid.'&ptiid='.$rst->fields['ptiid'].'&pttid='.$rst->fields['pttid'].'&tdkname='.$rst->fields['tdkname'].'&ptsid='.$rst->fields['ptsid'].'&'.MYSID.'\',\'TarifDept\',\'650\',\'650\',\'yes\');return false;" alt="{TRF_KHS}!" border=0>';
							}
							
    						$tpl1->assignDynamic('subpoly',array(
    						'VNO' 		=> $no,
    						'VKODE' 	=> $rst->fields['tdkcode'],
    						'VNAMATDK' 	=> "<a href='#' onClick=\"NewWindow('?mod=inpatient_tarif&cmd=inpatient_tarif&from=crm&ttid=".$ttid."&fgid=".$fgid."&ptiid=".$rst->fields['ptiid']."&pttid=".$rst->fields['pttid']."&tdkname=".$rst->fields['tdkname']."&ptsid=".$rst->fields['ptsid']."&".MYSID."','detail_coa',650,650,'yes')\">".$rst->fields['tdkname']."</a>",
							'VKLINIK' 	=> $rsd->fields['name_formal'],
    						'VDOKTER' 	=> $this->format_money($base,$rst->fields['cost_dr']),
    						'VRS' 		=> $this->format_money($base,$rst->fields['sales_rs']),
    						'VJP' 		=> $this->format_money($base,$rst->fields['cost_jp']),
    						'VOTHER' 	=> $this->format_money($base,$rst->fields['cost_other']),															
    						'VTOTAL' 	=> $this->format_money($base,$rst->fields['tarif_tdk']),
    						'VFUNGSI'	=> $fungsi,
    						));
    						$tpl1->parseConcatDynamic('subpoly');
    						$rst->moveNext();
    						$no++;
    					}
					}
                //}
				$tpl->parseConcatDynamic('poly');
				$tpl2->emptyparsedpage();
				$rsd->moveNext();			
			}
            
            
        }
		$this->tpl=$tpl;

	}/*}}}*/ 
	
	
	
	/* ------------------ Terdakwa : Haekal ------------------- */
	/* ------------------     Radiologi     ------------------- */
	function _price_list_radiologi($base)
	{
		$tpl = $base->_get_tpl('price_list_radiologi.html');
		$tpl->defineDynamicBlock('row');
		$did = $this->get_var('did');
		$fgid = $this->get_var('fgid', 1);		
		$hcid = 0; // outpatient
		$vmod = $this->get_var('mod');
		$sql = "SELECT a.rsid, c.rad_group_name, a.jenis_periksa, a.is_kontras
					   , b.cost_dr, b.sales_rs, b.cost_jp, b.cost_other
					   , b.tarif_khusus
				FROM radiologi_setup a
					 LEFT JOIN radiologi_tarif b ON b.rsid=a.rsid AND b.hcid=$hcid AND b.fgid=$fgid 
					 LEFT JOIN radiologi_group c ON c.rgrid=a.rgrid				
				ORDER BY a.rgrid, UPPER(a.jenis_periksa)";
		$rs = $base->dbQuery($sql);		
		if($rs->EOF)
		{
			$tpl->assign('row', '');
		}
		else
		{
			$no = 0;
			while(!$rs->EOF)
			{
				$tpl->assignDynamic('row', array(
					'VNO'		=>	++$no,
					'VGR'		=>	$rs->fields['rad_group_name'],
					'VNA'		=>	$rs->fields['jenis_periksa'],
					'VBH'		=>	($rs->fields['is_kontras']=='t')?$base->getLang('Ya'):$base->getLang('Tidak'),
					'VDOC'		=>	$this->format_money($base, $rs->fields['cost_dr']),
					'VRS'		=>	$this->format_money($base, $rs->fields['sales_rs']),
					'VSERV'		=>	$this->format_money($base, $rs->fields['cost_jp']),
					'VLAIN'		=>	$this->format_money($base, $rs->fields['cost_other']),
					'VTOT'		=>	$this->format_money($base, $rs->fields['tarif_khusus']),
					'RSID'		=>	$rs->fields['rsid'],
					'FGID'		=>	$fgid,
					'SID'		=>	MYSID,
					'radiologi' => 'radiologi',
				));
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		
		// department		
		$sql1 = "SELECT name_short,did FROM department WHERE (did = 15 or did = 16 or did = 14)
						 UNION 
						 SELECT name_short,did FROM poly_list ORDER BY did";
		$rs1  = $base->dbQuery($sql1);
		$vdept =  $rs1->getMenu2('did', $did,true,false,0, ' onchange="this.form.submit();" class="textbox"');
		// firm group
		$sql2 = "SELECT fgname,fgid FROM firm_group ORDER BY fgid";
		$rs2  = $base->dbQuery($sql2);
		$data =  $rs2->getMenu2('fgid',$fgid,false,false,0, '  onchange="this.form.submit();" class="textbox"');		
		
		$tpl->assign(array(
			'DEPT'			=>	$base->getLang('Departemen'),
			'FG'			=>	$base->getLang('Tipe Perusahaan'),
			'NO'			=>	$base->getLang('No.'),
			'GROUP'			=>	$base->getLang('Kategori'),
			'NAMA'			=>	$base->getLang('Jenis'),
			'BH'			=>	$base->getLang('BAHAN KONTRAS'),
			'STANDAR'		=>	$base->getLang('Standar'),
			'Doctor' 		=> 	$base->getLang('Dokter'),
			'RS' 			=> 	$base->getLang('RS'),
			'SERVICE' 		=> 	$base->getLang('JP'),
			'LAIN' 			=> 	$base->getLang('Other'),
			'TOTAL' 		=> 	$base->getLang('Total'),
			'FUNGSI'		=>	$base->getLang('Fungsi'),
			'VDEPT'			=>	$vdept,
			'VFG'			=>	$data,
			'TITLE'			=>	$base->getLang('Radiologi'),
			'mod'			=>	$vmod,
		));
		
		$this->tpl = $tpl;
	}
	
	function sub_price_list_radiologi_popup($base)
	{		
		$tpl = $base->_get_tpl('price_list_radiologi_popup.html');	
		$tpl->defineDynamicBlock('row');
		$rsid = $this->get_var('rsid');
		$fgid = $this->get_var('fgid');
				
		$sql = "SELECT a.hcid, a.class_name
				FROM hotel_class a
				WHERE a.is_temp_closed='f'
				ORDER BY a.hcid";	
		$rs = $base->dbQuery($sql);
		if($rs->EOF)
		{
			$tpl->assign('row', '');
		}
		else
		{
			while(!$rs->EOF)
			{
				$sqd = "SELECT b.cost_dr, b.sales_rs, b.cost_jp, b.cost_other, b.tarif_khusus
						FROM radiologi_setup a
							JOIN radiologi_tarif b ON b.rsid=a.rsid
						WHERE b.hcid=".$rs->fields['hcid']." AND b.fgid=$fgid AND a.rsid=".$rsid;
				$rd = $base->dbQuery($sqd);		
				$tpl->assignDynamic('row', array(
					'VKelas'	=>	$rs->fields['class_name'],
					'VDOC'		=>	$this->format_money($base, $rd->fields['cost_dr']),
					'VRS'		=>	$this->format_money($base, $rd->fields['sales_rs']),
					'VSERV'		=>	$this->format_money($base, $rd->fields['cost_jp']),
					'VLAIN'		=>	$this->format_money($base, $rd->fields['cost_other']),
					'VTOT'		=>	$this->format_money($base, $rd->fields['tarif_khusus']),
				));
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		
		$tpl->assign(array(
			'TITLE'			=>	$base->getLang('Rawat Inap'),
			'Nama_Tes'		=>	$base->getLang('Departemen'),
			'NM_TEST'		=>	$base->dbGetOne('SELECT name_formal FROm department WHERE did=16'),
			'Kelas'			=>	$base->getLang('Ruangan'),
			'STANDAR'		=>	$base->getLang('Standar'),
			'Doctor' 		=> 	$base->getLang('Dokter'),
			'RS' 			=> 	$base->getLang('RS'),
			'SERVICE' 		=> 	$base->getLang('JP'),
			'LAIN' 			=> 	$base->getLang('Other'),
			'TOTAL' 		=> 	$base->getLang('Total'),
			'Tutup'			=>	$base->getLang('Tutup'),			
		));
		
		$this->tpl = $tpl;
	}
		
	/* ------------------     Lab     ------------------- */
	function _price_list_lab($base)
	{
		$tpl = $base->_get_tpl('price_list_radiologi.html');
		$tpl->defineDynamicBlock('row');
		$did = $this->get_var('did');
		$fgid = $this->get_var('fgid', 1);
		$hcid = 0; // outpatient
		$vmod = $this->get_var('mod');
		
		$sql = "SELECT a.ltpid as rsid, b.lpgrname, c.lpname, d.cost_dr
					   , d.sales_rs, d.cost_jp, d.cost_other
					   , d.tarif as tarif_khusus
				FROM lab_test_param a
					 JOIN lab_paramgroup b ON b.lpgid=a.lpgid
					 JOIN lab_param c ON c.lpid=a.lpid
					 LEFT JOIN lab_tarif d ON d.ltpid=a.ltpid AND hcid=$hcid AND fgid=$fgid 
				ORDER BY b.no_urut, UPPER(b.lpgrname)";
		$rs = $base->dbQuery($sql);		
		if($rs->EOF)
		{
			$tpl->assign('row', '');
		}
		else
		{
			$no = 0;
			while(!$rs->EOF)
			{
				$tpl->assignDynamic('row', array(
					'VNO'		=>	++$no,
					'VGR'		=>	$rs->fields['lpgrname'],
					'VNA'		=>	$rs->fields['lpname'],
					'VBH'		=>	($rs->fields['is_kontras']=='t')?$base->getLang('Ya'):$base->getLang('Tidak'),
					'VDOC'		=>	$this->format_money($base, $rs->fields['cost_dr']),
					'VRS'		=>	$this->format_money($base, $rs->fields['sales_rs']),
					'VSERV'		=>	$this->format_money($base, $rs->fields['cost_jp']),
					'VLAIN'		=>	$this->format_money($base, $rs->fields['cost_other']),
					'VTOT'		=>	$this->format_money($base, $rs->fields['tarif_khusus']),
					'RSID'		=>	$rs->fields['rsid'],
					'FGID'		=>	$fgid,
					'SID'		=>	MYSID,
					'none'		=>	'none',
					'radiologi' => 'lab',
				));
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		
		// department		
		$sql1 = "SELECT name_short,did FROM department WHERE (did = 15 or did = 16 or did = 14)
						 UNION 
						 SELECT name_short,did FROM poly_list ORDER BY did";
		$rs1  = $base->dbQuery($sql1);
		$vdept =  $rs1->getMenu2('did', $did,true,false,0, ' onchange="this.form.submit();" class="textbox"');
		// firm group
		$sql2 = "SELECT fgname,fgid FROM firm_group ORDER BY fgid";
		$rs2  = $base->dbQuery($sql2);
		$data =  $rs2->getMenu2('fgid',$fgid,false,false,0, '  onchange="this.form.submit();" class="textbox"');		
		
		$tpl->assign(array(
			'DEPT'			=>	$base->getLang('Departemen'),
			'FG'			=>	$base->getLang('Tipe Perusahaan'),
			'NO'			=>	$base->getLang('No.'),
			'GROUP'			=>	$base->getLang('Kategori'),
			'NAMA'			=>	$base->getLang('Jenis'),
			'BH'			=>	$base->getLang('BAHAN KONTRAS'),
			'STANDAR'		=>	$base->getLang('Standar'),
			'Doctor' 		=> 	$base->getLang('Dokter'),
			'RS' 			=> 	$base->getLang('RS'),
			'SERVICE' 		=> 	$base->getLang('JP'),
			'LAIN' 			=> 	$base->getLang('Other'),
			'TOTAL' 		=> 	$base->getLang('Total'),
			'FUNGSI'		=>	$base->getLang('Fungsi'),
			'VDEPT'			=>	$vdept,
			'VFG'			=>	$data,
			'none'			=>	'none',
			'TITLE'			=>	$base->getLang('Laboratorium'),
			'mod'			=>	$vmod,
		));
		
		$this->tpl = $tpl;
	}
	
	function sub_price_list_lab_popup($base)
	{		
		$tpl = $base->_get_tpl('price_list_radiologi_popup.html');	
		$tpl->defineDynamicBlock('row');
		$rsid = $this->get_var('rsid');
		$fgid = $this->get_var('fgid');
				
		$sql = "SELECT a.hcid, a.class_name
				FROM hotel_class a
				WHERE a.is_temp_closed='f'
				ORDER BY a.hcid";	
		$rs = $base->dbQuery($sql);
		if($rs->EOF)
		{
			$tpl->assign('row', '');
		}
		else
		{
			while(!$rs->EOF)
			{
				$sqd = "SELECT b.cost_dr, b.sales_rs, b.cost_jp, b.cost_other, b.tarif as tarif_khusus
						FROM lab_test_param a
							JOIN lab_tarif b ON b.ltpid=a.ltpid
						WHERE b.hcid=".$rs->fields['hcid']." AND b.fgid=$fgid AND a.ltpid=".$rsid;
				$rd = $base->dbQuery($sqd);				
				$tpl->assignDynamic('row', array(
					'VKelas'	=>	$rs->fields['class_name'],
					'VDOC'		=>	$this->format_money($base, $rd->fields['cost_dr']),
					'VRS'		=>	$this->format_money($base, $rd->fields['sales_rs']),
					'VSERV'		=>	$this->format_money($base, $rd->fields['cost_jp']),
					'VLAIN'		=>	$this->format_money($base, $rd->fields['cost_other']),
					'VTOT'		=>	$this->format_money($base, $rd->fields['tarif_khusus']),
				));
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		
		$tpl->assign(array(
			'TITLE'			=>	$base->getLang('Rawat Inap'),
			'Nama_Tes'		=>	$base->getLang('Departemen'),
			'NM_TEST'		=>	$base->dbGetOne('SELECT name_formal FROm department WHERE did=15'),
			'Kelas'			=>	$base->getLang('Ruangan'),
			'STANDAR'		=>	$base->getLang('Standar'),
			'Doctor' 		=> 	$base->getLang('Dokter'),
			'RS' 			=> 	$base->getLang('RS'),
			'SERVICE' 		=> 	$base->getLang('JP'),
			'LAIN' 			=> 	$base->getLang('Other'),
			'TOTAL' 		=> 	$base->getLang('Total'),
			'Tutup'			=>	$base->getLang('Tutup'),
		));
		
		$this->tpl = $tpl;
	}
	/* ------------------ Terdakwa : Haekal ------------------- */
	
	/*------------------- Yahya -------------------------------*/
	function _sms_box($base, $msg="")/*{{{*/
	{
    // sms box, same like sms box on main page
		$tpl = $base->_get_tpl("add_sms.html");
		
		//if($_SESSION['userdata']->is_admin=='t') $dis = '';
		//else $dis = 'readonly';
		
		$tpl->assign(array(
			'MSG'		=> $msg,
			'NOHP'		=> '<input name="nomor" size="40" type="text" '.$dis.' class="textbox">',
			'VCURUSER'	=> $_SESSION['cusername'],
			'SID'           => MYSID,
			//'AHREF'		=> 'index.php?mod=crm&cmd=add_act_sms'		
			
		));
		
		return $tpl;
	}/*}}}*/
	
	function sub_add_sms($base, $msg="")/*{{{*/
  {
		$tpl = $base->_get_tpl('sms.html');
		
		$tpl->assign('VSMSFORM', $this->_sms_box($base, $msg), 'template');
		
		global $hp_gagal, $hp_berhasil;
		
		$sts = (isset($hp_berhasil) ? '<font color=blue><b>Berhasil Terkirim : '.$hp_berhasil.'</b></font><br>' : '');
		$sts .= (isset($hp_gagal) ? '<font color=red><b>Gagal Terkirim : '.$hp_gagal.'</b></font>' : '');
		
		$tpl->assign('VSMSSTATUS', $sts);
		$this->tpl = $tpl;
		return $tpl;
  }/*}}}*/
  
  function sub_add_act_sms($base)
  {
  	$rsw = $base->dbQuery("SELECT login_name FROM web_users WHERE pid=".$_SESSION['cuserid']);
  	$sql = "SELECT nama FROM tbl_pegawai WHERE LOWER(nip) = LOWER('".$rsw->fields['login_name']."')";
	$rsn = $base->dbQuery($sql);
	
	$nomor = str_replace(" ","",$this->get_var('nomor'));
	$pesan = $this->get_var('pesan');
	//$pesan = $pesan.' <Pengirim: '.$_SESSION['cusername'].'>';
	$pesan = $pesan.' <Pengirim: '.trim($rsn->fields['nama']).'>';
	
	
	$no_arr = explode(",", $nomor);
	foreach($no_arr as $k => $v)
	{
		$vnom = substr($v, 0, 1);
		$vnome = substr($v, 1);
		if($vnom == 0) $vnomor = '62'.$vnome;
		else $vnomor = $v;
		
		$vno_arr[$k] = $v; 
		$qry = str_replace('{NOHP}', $vnomor, $base->kcfg["sms_url"]);
		$qry = str_replace('{MSG}', urlencode($pesan), $qry);
	
		//print('<!--'.$qry.'-->'."\n");
		//die();
		$f = fopen($qry, "r");
    //$f = false;
    if(!$f) {
			$msg = 'Gagal Terkirim';
			return $this->sub_add_sms($base, $msg);
		}
		
		while($f!=false && !feof($f)) $hsl .= fread($f, 1024);
		if ($f) fclose($f);
		
		$msg = 'Pesan Terkirim';	
	}
	
	return $this->sub_add_sms($base, $msg);
	//below is old script
		if(($pesan <> "") and ($nomor <> ""))
		{
			$this->_parsing_hp($base,$pesan,$nomor);
		}
		return $this->sub_add_sms($base);
  }
  
  function _parsing_hp($base,$pesan,$nomor)
  {
		global $cnama;
		global $cuserid;
		global $clevel;
		global $hp_gagal;
		global $hp_berhasil;
		
		//$check_hp = $this->_check_hp($base,$arr_hp);

		$arr_hp=split(",",$nomor);	
		$kirim_pesan = "From ".trim($cnama)." $pesan Delivered From Wika SMS Server";
		print_r($arr_hp);
		while (list ($key, $val) = each ($arr_hp)) 
		{
			//if(($clevel=="1") or ($clevel=="4")) // I don't know what for is this? <dedi_h>
			//{
			//	$this->kirim_sms($kirim_pesan,$var);
			//	$hp_berhasil = $hp_berhasil + 1;
			//}
			//else
			//{
				if($this->_check_hp($val)==true){
					$this->kirim_sms($kirim_pesan,$val);
					$hp_berhasil = $hp_berhasil + 1;
				}
				else
				{
					$hp_gagal= $hp_gagal + 1;
				}
			//}
		}
  }
	
	function sub_contact_braw($base)
    {
				#$base->db->debug = true;
				print("&nbsp;");
        $type = $this->get_var('type', 'pid');
        $this->tpl =& $base->_get_tpl('sms_browse_recipients.html');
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
                        '(a.pid) as id, a.mobile_nr, trim(both a.name_real) AS name_real ' .
                   'FROM ' .
                        'person a ' .
                   'WHERE ' .
                        "1=1 AND a.is_dead='f' AND a.pid != $loggedPid " .
                        "AND coalesce(a.mobile_nr,'-') not in ('-','') " .
                        (($pattern != '') ? "AND LOWER(name_real) LIKE LOWER('%%$pattern%%') " : '') .
                        (($grouped != '') ? "AND substring(LOWER(TRIM(both a.name_real)) from 1 for 1) = '$grouped' " : '') .
                   'ORDER BY '.
                        'name_real';
												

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
            $linkalpha[] = sprintf('<a href="?mod=crm_noheader&'.
                                        'cmd=contact&type=%s&grouped=%s&%s">'.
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
                    'VNOMOR'     => trim($row['mobile_nr']),
										'VNAME'     => trim($row['name_real'])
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
	
	function sub_contact($base)
	{
		print("&nbsp;");
    
		$tpl = $base->_get_tpl("sms_contact.html");
    
		$tpl->defineDynamicBlock('row');
		$bmc= $this->get_var('bmc');
		
		$snama = strtolower($this->get_var('nama'));
		$tpl->assign('VSRCNAMA', $snama);
		$tpl->assign('vbmc', $bmc);
		
		/*$addsql = $snama == '' ? "" : " AND (LOWER(name_real) LIKE '%%{$snama}%%' OR LOWER(mobile_nr) LIKE '%%{$snama}%%')";
    $sql = "SELECT 	name_real,
	    			      mobile_nr,
                  pid
				FROM 	person 
				WHERE 	mobile_nr IS NOT NULL AND mobile_nr <>'' {$addsql} 
				ORDER BY name_real ASC";*/
		if($bmc == 'true')
		{
			$sql = 'SELECT DISTINCT ' .
									'(a.pid) as pid, a.mobile_nr, trim(both a.name_real) AS name_real ' .
						 'FROM ' .
									'person a ' .
						 'WHERE ' .
									"1=1 AND a.member_id is not null and a.is_dead='f' " .
									"AND coalesce(a.mobile_nr,'-') not in ('-','') " .
									(($snama != '') ? " AND (LOWER(name_real) LIKE '%%{$snama}%%' OR LOWER(mobile_nr) LIKE '%%{$snama}%%')" : '') .
						 'ORDER BY '.
									'name_real';
		}
		else
		{
			$sql = 'SELECT DISTINCT ' .
									'(a.pid) as pid, a.mobile_nr, trim(both a.name_real) AS name_real ' .
						 'FROM ' .
									'person a ' .
						 'WHERE ' .
									"1=1 AND a.is_dead='f' " .
									"AND coalesce(a.mobile_nr,'-') not in ('-','') " .
									(($snama != '') ? " AND (LOWER(name_real) LIKE '%%{$snama}%%' OR LOWER(mobile_nr) LIKE '%%{$snama}%%')" : '') .
						 'ORDER BY '.
									'name_real';
		}
		foreach($this->P as $k => $v){
	      		$add_link .= "&".$k."=".$v;
	  }  
    $link .= "mod=crm_noheader&cmd=contact".$add_link;
	  //$link_excel .= $add_link;
	  global $QUERY_STRING;
	  $QUERY_STRING = $link; 
		
		$p = new TeraNavbar($base);
    $rs = $p->Execute($sql,10,10);
    $l= "";
    $links = $p->getlinks("all","on");
		//print_r ($links);
    if(!$rs->EOF)
		{
			for ($y = 0; $y < count($links); $y++)
			{
				$l .= $links[$y] ."&nbsp;&nbsp;";
			}
			$tpl->assign('PREVNEXT',$l);
		}
    else
    {
			$tpl->assign('PREVNEXT','No data found.');
			$tpl->assign('row', '');
    }
		$i = 0;
		while (!$rs->EOF)
		{
			$tpl->assignDynamic('row', array(
				'VCLASS'	=> ($i++&1)==1 ? 'daftarGarisGenap' : 'daftarGarisGanjil',
				'VNOMOR'	=> trim(str_replace(" ","",$rs->fields['mobile_nr'])),
				'VNAMA'		=> $rs->fields['name_real'],
				'VPID'		=> trim(str_replace(" ","",$rs->fields['pid'])),
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
		$this->tpl = $tpl;
	}
	/*-------------------End Yahya ----------------------------*/
	
	//------------ SMS untuk IP yg sudah pulang----------
	function sub_sms_thanks($base, $date2='')/*{{{*/
  	{
		
		$tpl = $base->_get_tpl("sms_discharge_list.html");
		$tpl->defineDynamicBlock('row2');
		$dp = new dateparse;
		$dt = $this->fill_date_options($base,$tpl);	
		
  		$tpl->assign(array(
  			'DATE' 				=> $base->getLang('Tanggal'),  			
  			'PATIENT_NAME' 		=> $base->getLang('nama pasien'),
  			'PHONE' 			=> $base->getLang('Telepon'),
  			'MOBILE' 			=> $base->getLang('No Hp'),
  			'STATUS' 			=> $base->getLang('Sms'),
			'DISCHARGE_DATE'	=> $base->getLang('Discharge Date'),  
			'VISIT_NUMBER'		=> $base->getLang('Visit'),  
			'DOCTOR'			=> $base->getLang('Doctor') ,
			'Patient_Discharge_List' => $base->getLang('Patient Discharge List'), 
			'PERIODA'			=> $base->getLang('Periode')
  		));
  	
		
        $sql = "SELECT 	to_char(date_birth,'DD Mon YYYY') as date,
	    			      name_real,
	    			      mobile_nr,
	    			      a.pid,
	    			      ph_nr,
						  date(discharge_date) as discharge_date,
						  get_doctor_name(doctor_id) as doctor,
						  b.a_counter as vnumber,
                  (SELECT COUNT(z.pid) FROM send_sms z WHERE z.pid=a.pid 
                    AND z.sms_type='5') AS status
		    		    FROM person a, regpatient b
		    		    WHERE
				        	a.pid > 0
						  and a.pid = b.pid
						  and  date(b.discharge_date) between '{$dt['start']}' and '{$dt['end']}'
						  and b.current_dept_nr = '5'
				        ORDER BY name_real";	    		
		
	//echo $sql;
		$rs = $base->dbQuery($sql);
		$class=="odd";
		if (!$rs->EOF) 
		{
			while(!$rs->EOF)
			{	
					if(str_replace('-','',$rs->fields['mobile_nr'])=='')
					{
						$vopt="";	
					}
					else
					{
						$vopt="<input type=\"checkbox\" name=\"pilih[]\" id=\"pilih[]\" value=\"".$rs->fields['pid']."\"  onclick=\"checkAllFields(2);\" />";
					 
					}
					if($rs->fields['status']>0)
					{
						$status="SENT";
					}
					else
					{
						$status="-";
					}
					$tpl->assignDynamic('row2',array(
								'DATE' 				=> $rs->fields['date'],
								'PATIENT_NAME' 		=> "<a href='?mod=crm&cmd=patient_search_result&pid=".$rs->fields['pid']."&".MYSID."' >".$rs->fields['name_real']."</a>",
								'VPHONE' 			=> $rs->fields['ph_nr'],
								'VMOBILE' 			=> $rs->fields['mobile_nr'],
								'VDISCHARGE_DATE'	=> $rs->fields['discharge_date'],
								'VVISIT'			=> 'A' . $rs->fields['vnumber'],
								'VDOCTOR'			=> $rs->fields['doctor'],
								'CLASS'        	 	=> $class,
								'VOPT'         		=> $vopt,
								'VPID'         		=> $rs->fields['pid'],
								'VSTATUS'         	=> $status,
								'INPUT_HIDDEN'  	=> "<input type=\"hidden\" name=\"nohp[".$rs->fields['pid']."]\" id=\"nohp[".$rs->fields['pid']."]\" value=\"".$rs->fields['mobile_nr']."\" />",
								'SID'           	=> MYSID
					));
			    	if($class=="odd")
		    			$class = "even";
		    		elseif($class=="even")
		    			$class = "odd";			    			
	    			$tpl->parseConcatDynamic('row2');	  				    				    	
		        $rs->moveNext();
			}			    
		} 
	  	else 
		{
		  $tpl->assign('row2', '');
		}
     	$this->tpl = $tpl;
  	}/*}}}*/
	
    /*
    * fungsi sub_form_concern_add
    * author icep@terakorp.com 16-05-12
    * fungsi untuk menampilkan form add concern
    */
    function sub_form_concern_add($base)/*{{{*/
    {
        //$base->db->debug = true;
		$tpl = $base->_get_tpl("crm.form_add_concern_new.html");
        $mrn = $this->get_var('pid');
        $do  = $this->get_var('do');
        $cid = $this->get_var('cid');
        $time = date('H:i:s');
        
        $tpl->assign(array(
			'TITLE_TITLE'		=> ($do=="add")? strtoupper($base->getLang('Form Penambahan Catatan Perhatian Utama')):strtoupper($base->getLang('Form Edit Catatan Perhatian Utama')),
			'MRN_T' 		    => ($base->getLang('No. Rm')),			
			'NAME_T' 		    => ($base->getLang('Nama')),
			'CONCERN_ID_T' 		=> ($base->getLang('Id Perihal Utama')),
			'DETAIL_DESCRIPTION_T'	=> ($base->getLang('Details Description')),
            'FURTHER_FOLLOW_UP'	=> ($base->getLang('Further Follow Up')),
			'SUGGESTION'	    => ($base->getLang('Suggestion')),
			'ACTION_TAKEN' 	    => ($base->getLang('Action Taken')),
            'VISIT'             => ($base->getLang('Kunjungan')),
			'TYPE_T' 		    => ($base->getLang('Tipe')),
			'CATEGORY_T'		=> ($base->getLang('Kategori')),
			'ORIGINATOR_T'		=> ($base->getLang('Originator')),
			'DATE_RECEIVED_T' 	=> ($base->getLang('Tanggal Diterima')),
			'TIME_RECEIVED_T'	=> ($base->getLang('Waktu Diterima')),
			'DUE_DATE_T'		=> ($base->getLang('Tanggal Jatuh Tempo ')),
			'DUE_DAY_T'		    => ($base->getLang('Hari Jatuh Tempo')),
			'CLOSED_DATE_T'		=> ($base->getLang('Tanggal Ditutup')),
			'ACTUAL_DAY_T'		=> ($base->getLang('Hari Sebenarnya')),
			'PRIORITY_T'		=> ($base->getLang('Kepentingan')),
			'CANCEL'		    => ($base->getLang('Batal')),
			'Status'	        => ($base->getLang('Status')),
            'Close'             => ($base->getLang('Tutup')),
			'SUBMIT'		    => ($base->getLang('Simpan')),
            'DO'  	            => $do,
			
		));
        
        // MENENTUKAN cid nya concern
        if($do=="add"){
            $rs_id = $base->dbGetOne("SELECT cid FROM concern ORDER by cid DESC");
            if(!isset($rs_id)){
                $concern_id = "CNC001";
            }else{
                //echo ("RS ID = ". $rs_id."<br>");
    			
    			$rs_id2 = substr($rs_id,3,3);			
    			//echo ("ID = " . $rs_id2."<br>");
    			$rs_id3 = $rs_id2 + 1;
    			if($rs_id3<10)
    				$concern_id = 'CNC00'.$rs_id3;
    			elseif($rs_id3>=10 && $rs_id3<100)
    				$concern_id = 'CNC0'.$rs_id3;
    			else
    				$concern_id = 'CNC'.$rs_id3;
    			
    			//echo ("CID = ". $concern_id."<br>");
            }
            
            // CONCERN TYPE
    		$sql_type = "SELECT name,ct_id FROM concern_type ORDER BY name";
    		$rs_type = $base->dbQuery($sql_type);
    		$ct_name = $rs_type->getmenu2('ct_id',$this->get_var('ct_id'),TRUE,FALSE,0,"style=\"width:100%;font-size: 11px;\" onchange=\"window.location.replace('?mod=crm_concern_header&cmd=form_concern_add&chid=$chid&ct_id='+this.value+'&type=1&pid=$mrn&do=$do&cid=$cid&MYSID');\"");
    		
            // CONCERN TYPE DETAIL
    		if($this->get_var('type')==1 && $this->get_var('ct_id')!=''){
    			$sql_type_detail = "SELECT name,ctd_id FROM concern_type_detail WHERE ct_id=".$this->get_var('ct_id') ."ORDER BY name";
    			$rs_type_detail = $base->dbQuery($sql_type_detail);
    			$ctd_name = $rs_type_detail->getmenu2('ctd_id','',FALSE,FALSE,0,"style=\"width:100%;font-size: 11px;\" ");			
    		}
    		else{
    			$ctd_name="";
    		}
            
            // PRIORITY
    		$sql_pr  = "SELECT name,pr_id FROM priority ORDER BY pr_id";
    		$rs_pr 	 = $base->dbQuery($sql_pr);
    		$pr_name = $rs_pr->getmenu2('pr_id',$this->get_var('pr_id'),FALSE,FALSE,0,"style=\"width:100%;font-size: 11px;\" ");
            
            // Visit 
		    $sql_visit  = "SELECT get_department_name(current_dept_nr),regpid FROM regpatient where pid = $mrn order by reg_date asc";
            $rs_visit 	 = $base->dbQuery($sql_visit);
	        $vvisit = $rs_visit->getmenu2('regpid',$this->get_var('regpid'),FALSE,FALSE,0,"style=\"width:100%;font-size: 11px;\" ");
            
            $tpl->assign(array(
				'TIME'  	    => $time,
                'VCLOSED_DATE'  => "",
				'DATE_RECEIVED' => "",
                'DETAIL_DESC' 	=> "",
                'vactiontaken' 	=> "",	
				'vffollowup'	=> "",
                'vsuggestion'	=> "",
                'v1'			=> "checked",
                'v2'			=> "",
				'v3'			=> "",
		    ));
    		
        }else{ //jika edit
            $sql_c = "SELECT * FROM concern WHERE cid='{$cid}'";
		    $rs_c = $base->dbQuery($sql_c);
            // CONCERN TYPE
    		$sql_type = "SELECT name,ct_id FROM concern_type ORDER BY name";
    		$rs_type = $base->dbQuery($sql_type);
            if($this->get_var('type')==1){
                $ct_name = $rs_type->getmenu2('ct_id',$this->get_var('ct_id'),TRUE,FALSE,0,"style=\"width:100%;font-size: 11px;\" onchange=\"window.location.replace('?mod=crm_concern_header&cmd=form_concern_add&chid=$chid&ct_id='+this.value+'&type=1&pid=$mrn&do=$do&cid=$cid&MYSID');\"");
            }else{
                $ct_name = $rs_type->getmenu2('ct_id',$rs_c->fields['ct_id'],TRUE,FALSE,0,"style=\"width:100%;font-size: 11px;\" onchange=\"window.location.replace('?mod=crm_concern_header&cmd=form_concern_add&chid=$chid&ct_id='+this.value+'&type=1&pid=$mrn&do=$do&cid=$cid&MYSID');\"");
            }
    		
            // CONCERN TYPE DETAIL
    		if($this->get_var('type')==1 && $this->get_var('ct_id')!=''){
    			$sql_type_detail = "SELECT name,ctd_id FROM concern_type_detail WHERE ct_id=".$this->get_var('ct_id') ."ORDER BY name";
    			$rs_type_detail  = $base->dbQuery($sql_type_detail);
    			$ctd_name        = $rs_type_detail->getmenu2('ctd_id','',FALSE,FALSE,0,"style=\"width:100%;font-size: 11px;\" ");			
    		}
    		else{
    			$sql_type_detail = "SELECT name,ctd_id FROM concern_type_detail WHERE ct_id=".$rs_c->fields['ct_id'] ."ORDER BY name";
			    $rs_type_detail  = $base->dbQuery($sql_type_detail);
		        $ctd_name        = $rs_type_detail->getmenu2('ctd_id',$rs_c->fields['ctd_id'],FALSE,FALSE,0,"style=\"width:100%;font-size: 11px;\" ");
    		}
            
            // PRIORITY
    		$sql_pr  = "SELECT name,pr_id FROM priority ORDER BY pr_id";
    		$rs_pr 	 = $base->dbQuery($sql_pr);
    		$pr_name = $rs_pr->getmenu2('pr_id',$rs_c->fields['pr_id'],FALSE,FALSE,0,"style=\"width:100%;font-size: 11px;\" ");
            
            // Visit 
		    $sql_visit  = "SELECT get_department_name(current_dept_nr),regpid FROM regpatient where pid = $mrn order by reg_date asc";
            $rs_visit 	 = $base->dbQuery($sql_visit);
            if($this->get_var('type')==1){
                $vvisit = $rs_visit->getmenu2('regpid',$this->get_var('regpid'),FALSE,FALSE,0,"style=\"width:100%;font-size: 11px;\" ");
            }else{
                $vvisit = $rs_visit->getmenu2('regpid',$rs_c->fields['regpid'],FALSE,FALSE,0,"style=\"width:100%;font-size: 11px;\" ");
            }
	        
            
            //CONVERT tanggal
            $tgl_rec = explode('-', $rs_c->fields['date_received']);
			$tgl_rec = $tgl_rec[2].'-'.$tgl_rec[1].'-'.$tgl_rec[0];
            $tgl_cl = explode('-', $rs_c->fields['close_date']);
			$tgl_cl = $tgl_cl[2].'-'.$tgl_cl[1].'-'.$tgl_cl[0];
            
            $tpl->assign(array(
				'TIME'  	    => $rs_c->fields['time_received'],
                'VCLOSED_DATE'  => $tgl_cl,
				'DATE_RECEIVED' => $tgl_rec,
                'DETAIL_DESC' 	=> $rs_c->fields['detai_desc'],
                'vactiontaken' 	=> $rs_c->fields['resolution'],	
				'vffollowup'	=> $rs_c->fields['follow_up'],
                'vsuggestion'	=> $rs_c->fields['suggestion'],
                'v1'			=> ($rs_c->fields['status'] == 1)? 'checked':'',
                'v2'			=> ($rs_c->fields['status'] == 2)? 'checked':'',
				'v3'			=> ($rs_c->fields['status'] == 3)? 'checked':'',
		    ));
    		
        }
        
        // CREATE NAME / ORGINATOR
        $mrn_log = $_SESSION['userdata']->pid;
        $rs_org = $base->dbGetOne("SELECT name_real FROM person WHERE pid = $mrn_log");
        
        //DATA PASIEN
        $sql = "SELECT 	pid,name_real 
			FROM person WHERE pid=$mrn";
		$rs = $base->dbQuery($sql);
        	
		$tpl->assign(array(
				'CT_NAME' 	    => $ct_name,
				'CTD_NAME'  	=> $ctd_name,
                'VCID' 	        => $cid,	
                'CONCERN_ID' 	=> $concern_id,	
				'ORIGINATOR'    => $rs_org,
				'PRIORITY'  	=> $pr_name,
				'MRN' 		    => $this->get_medical_record_id($rs->fields['pid']),
                'NAME' 		    => $rs->fields['name_real'],
                'VVISIT'        => $vvisit,
                'PID'           => $mrn,
                'VID'           => ($do=='add')? $concern_id : $cid,
                'SID'           => MYSID,
		));
        
        $this->tpl = $tpl;
    }/*}}}*/    
    
    /* 
    * fungsi sub_act_concern_history
    * fungsi untuk aksi add dan edit concern history
    * author icep@terakorp.com [16-05-12]
    */
    function sub_act_concern_history($base)/*{{{*/
	{
        //var_dump($this->P);
        $mrn         = $this->get_var('pid');
        $regpid      = $this->get_var('regpid');
        $cid         = $this->get_var('cid');
        $cidedit     = $this->get_var('cidedit');
        $ct_id       = $this->get_var('ct_id');
        $ctd_id      = $this->get_var('ctd_id');
        $originator  = $this->get_var('originator');
        $date_received = $this->get_var('date_received12');
        $time_received = $this->get_var('time_recevied');
        $close_date  = $this->get_var('date_closed');
        $pr_id       = $this->get_var('pr_id');
        $ffolowup    = $this->get_var('ffollowup');
        $suggestion  = $this->get_var('suggestion');
        $description = $this->get_var('description');
        $resolution  = $this->get_var('actiontaken');
        $status      = $this->get_var('status');
        $stc_id      = "1";
        $due_day     = $this->get_var('due_day');
        $due_date    = $this->convertDateToDB($this->get_var('due_date'));
		$actual_day  = $this->get_var('actual_day');
        $created_id  = $_SESSION['userdata']->pid;
		$created_date= date('Y-m-d H:i:s');
        $chid        = $this->get_var('chid');
        
        $rec["pid"]=$mrn;
        $rec["stc_id"]=$stc_id;
        $rec["detai_desc"]=$description;
        $rec["resolution"]=$resolution;
        $rec["ct_id"]=$ct_id;
        $rec["ctd_id"]=$ctd_id;
        $rec["originator"]=$originator;
        $rec["date_received"]=$date_received;
        $rec["due_date"]=$due_date;
        $rec["close_date"]=$close_date;
        $rec["time_received"]=$time_received;
        $rec["due_day"]=$due_day;
        $rec["actual_day"]=$actual_day;
        $rec["pr_id"]=$pr_id;
        $rec["ch_id"]=$chid;
        $rec["follow_up"]=$ffolowup;
        $rec["suggestion"]=$suggestion;
        $rec["status"]=$status;
        $rec["regpid"]=$regpid;
        
        if($this->get_var('do')=="edit")
		{
			$rec["cid"]=$cidedit;
            $rec["modified_id"]=$created_id;
			$rec["modified_date"]=$created_date;
            $sql = "SELECT * FROM concern WHERE cid='".$cidedit."' AND pid='".$mrn."'";
		    $rs  = $base->dbQuery($sql);
		    $newsql = $base->db->GetUpdateSQL($rs, $rec); //die($newsql);
		}else{
            $rec["cid"]=$cid;
            $rec["created_id"]=$created_id;
			$rec["created_date"]=$created_date;
			$sql = "SELECT * FROM concern WHERE 1=2";
			$rs  = $base->dbQuery($sql);
			$newsql = $base->db->GetInsertSQL($rs, $rec); //die($newsql);
		}
        
        //tidk usah langsung die()
    	$base->kcfg['soft_error'] = true;
    	$rs = $base->dbquery($newsql);
    	$base->kcfg['soft_error'] = false;
    		
    	if($base->db->query == true)
    	{
    		//echo $newsql;
    		$base->db->rollbackTrans();
    		die('D E B U G');
    	}
    	
    	if($base->db->debug == true)
    	{
    		$base->db->rollbackTrans();
    		die('D E B U G');
    	}
    		
    	//if error ...
    	if ($rs == FALSE)
    	{			
    		$base->db->rollbackTrans();
    		$this->page_msg = $base->getLang('Kesalahan sistem: ') . $base->db->errormsg();
    		$this->sub_form_concern_add($base);
    		return;
    	}
    	else
    	{
    		$base->db->commitTrans();	
            echo "<script>alert('Data Saved.');window.opener.location.reload('?mod=patient_detail&pid=".$mrn."&".MYSID."');window.close();</script>";
            return;
    	}
        
    }/*}}}*/  
    
    /*
    * fungsi sub_form_detail_concern
    * author icep@terakorp.com 21-05-12
    * fungsi untuk menampilkan detail dari concern
    */
    function sub_form_detail_concern($base)/*{{{*/
    {
        //$base->db->debug = true;
		$tpl = $base->_get_tpl("crm.form_detail_concern.html");
        $mrn = $this->get_var('pid');
        $cid = $this->get_var('cid');
        $dp = new dateparse; 
        
         $tpl->assign(array(
			'TITLE_TITLE'		=> strtoupper($base->getLang('Catatan Perhatian Utama')),
			'MRN_T' 		    => ($base->getLang('No. Rm')),			
			'NAME_T' 		    => ($base->getLang('Nama')),
            'NOREG_T'           => ($base->getLang('No. Reg')),
			'CONCERN_ID_T' 		=> ($base->getLang('Id Perihal Utama')),
			'DETAIL_DESCRIPTION_T'	=> ($base->getLang('Details Description')),
            'FURTHER_FOLLOW_UP_T'	=> ($base->getLang('Further Follow Up')),
			'SUGGESTION_T'	    => ($base->getLang('Suggestion')),
			'ACTION_TAKEN_T' 	=> ($base->getLang('Action Taken')),
            'VISIT_T'           => ($base->getLang('Kunjungan')),
			'TYPE_T' 		    => ($base->getLang('Tipe')),
			'CATEGORY_T'		=> ($base->getLang('Kategori')),
			'ORIGINATOR_T'		=> ($base->getLang('Originator')),
			'DATE_RECEIVED_T' 	=> ($base->getLang('Tanggal Diterima')),
			'TIME_RECEIVED_T'	=> ($base->getLang('Waktu Diterima')),
			'DUE_DATE_T'		=> ($base->getLang('Tanggal Jatuh Tempo ')),
			'DUE_DAY_T'		    => ($base->getLang('Hari Jatuh Tempo')),
			'CLOSED_DATE_T'		=> ($base->getLang('Tanggal Ditutup')),
			'ACTUAL_DAY_T'		=> ($base->getLang('Hari Sebenarnya')),
			'PRIORITY_T'		=> ($base->getLang('Kepentingan')),
			'STATUS_T'	        => ($base->getLang('Status')),
            'DOKTER_T'	        => ($base->getLang('Dokter')),
            'CNC_T' 	        => ($base->getLang('Concern')),
            'Tutup' 	        => ($base->getLang('Tutup')),
		));
        
        $sql    = "SELECT a.pid, a.regpid, a.cid,b.name AS type_name, c.name AS type_detail_name, 
                    		a.date_received, a.time_received,a.close_date,a.originator,
                            a.follow_up,a.suggestion,a.detai_desc, a.resolution,
                            (CASE WHEN a.status='1' THEN 'In progress' 
                    			   WHEN a.status='2' THEN 'Ready To Appove'        	
                            ELSE 'Done' END) AS status,
                            (SELECT aa.name_real FROM person aa WHERE aa.pid=a.pid) AS nama_pasien,
                            (SELECT bb.name_real FROM person bb,regpatient br WHERE br.doctor_id=bb.pid AND br.regpid=a.regpid) AS dokter,
                            (SELECT get_department_name(cc.current_dept_nr) FROM regpatient cc WHERE cc.regpid=a.regpid) AS visit,
                            (SELECT xx.name FROM priority xx WHERE xx.pr_id=a.pr_id) AS prioritas
                    FROM concern a
                    	INNER JOIN concern_type b ON b.ct_id = a.ct_id
                        INNER JOIN concern_type_detail c ON c.ctd_id = a.ctd_id
                    WHERE a.pid='".$mrn."' AND a.cid='".$cid."'";
                    
                    $rs     = $base->dbQuery($sql);
                    if(!$rs->EOF){
                        $tpl->assign(array(
                            'VMRN'          => $this->get_medical_record_id($rs->fields['pid']),
                            'VNAME'         => $rs->fields['nama_pasien'],
                            'VDOKTER'       => $rs->fields['dokter'],
                            'VNOREG'        => $this->get_admit_id($rs->fields['regpid']),
                            'VVISIT'        => $rs->fields['visit'],
                            'VCNC'          => $rs->fields['cid'],
                            'VCT_NAME'      => $rs->fields['type_name'],
                            'VCTD_NAME'     => $rs->fields['type_detail_name'],
                            'VORIGINATOR'   => $rs->fields['originator'],
                            'VPRIORITY'     => $rs->fields['prioritas'],
                            'VDATE_RECEIVED'=> $dp->isodate2stringina($rs->fields['date_received']),
                            'VTIME'         => $rs->fields['time_received'],
                            'VCLOSED_DATE'  => $dp->isodate2stringina($rs->fields['close_date']),
                            'VSTATUS'       => $rs->fields['status'],
                            'VFOLLOWUP'     => $rs->fields['follow_up'],
                            'VSUGGESTION'   => $rs->fields['suggestion'],
                            'VDETAIL_DESC'  => $rs->fields['detai_desc'],
                            'VACTION_TAKEN' => $rs->fields['resolution'],
                        ));
                    }
        $this->tpl = $tpl;
    }/*}}}*/  
    
	//----------------------- concern header add
	function sub_form_concern_header($base)/*{{{*/
	{
		//$base->db->debug = true;
		$tpl = $base->_get_tpl("crm.form_add_concern_header.html");
        $start       = $this->get_var('date_received12',date('d-m-Y')); 
        $finish      = $this->get_var('date_closed',date('d-m-Y')); 
		$tpl->assign(array(
			'TITLE_TITLE'		=> strtoupper($base->getLang('Form Penambahan Catatan Perhatian Utama')),
			'MRN_T' 		=> ($base->getLang('No. Rm')),			
			'NAME_T' 		=> ($base->getLang('Nama')),
			'SARAN' 		=> ($base->getLang('Saran')),
			'DETAIL_DESCRIPTION_T'	=> ($base->getLang('Rincian Gambaran')),
			'ACTION_TAKEN' 		=> ($base->getLang('Action Taken')),
			'VISIT' 		=> ($base->getLang('Visit')),
			'REKOMENDASI'		=> ($base->getLang('Rekomendasi')),
			'ORIGINATOR_T'		=> ($base->getLang('Originator')),
			'DATE_RECEIVED_T' 	=> ($base->getLang('Tanggal Diterima')),
			'TIME_RECEIVED_T'	=> ($base->getLang('Waktu Diterima')),
			'DUE_DATE_T'		=> ($base->getLang('Tanggal Jatuh Tempo ')),
			'DUE_DAY_T'		=> ($base->getLang('Hari Jatuh Tempo')),
			'CLOSED_DATE_T'		=> ($base->getLang('Tanggal Ditutup')),
			'ACTUAL_DAY_T'		=> ($base->getLang('Hari Sebenarnya')),
			'PRIORITY_T'		=> ($base->getLang('Kepentingan')),
			'CANCEL'		=> ($base->getLang('Batal')),
			'SUBMIT'		=> ($base->getLang('Simpan')),
            'DATE_RECEIVED' => $start,
            'VCLOSED_DATE'  => $finish,
		));
		$mrn = $this->get_var('pid');
		$mode = $this->get_var('mode');
		$chid = $this->get_var('chid');
		$time = date('H:i:s');
		$date = date('d/m/Y');
        
	
		if($mode == 'edit')
		{
			$sql  = "SELECT *  FROM concern_header where ch_id = $chid";
			$rs 	 = $base->dbQuery($sql);
			
			// ORIGINATOR
			$sqlo = "SELECT name_real FROM person WHERE pid =". $rs->fields['created_id'];
			$rs_org = $base->dbGetOne($sqlo);
			
			
			// PRIORITY
			$sql_pr  = "SELECT name,pr_id FROM priority ORDER BY pr_id";
			$rs_pr 	 = $base->dbQuery($sql_pr);
			$pr_name = $rs_pr->getmenu2('pr_id',$rs->fields['pr_id'],FALSE,FALSE,0,"style=\"width:100%;font-size: 11px;\" ");
			
			// Visit 
				$sql_visit  = "SELECT get_department_name(current_dept_nr),regpid FROM regpatient where pid = $mrn order by reg_date asc";
			$rs_visit 	 = $base->dbQuery($sql_visit);
			$vvisit = $rs_visit->getmenu2('regpid',$rs->fields['regpid'],FALSE,FALSE,0,"style=\"width:100%;font-size: 11px;\" ");
			
			$tpl->assign(array(
					'ORIGINATOR'  	=> $rs_org,
					'DO'  	      	=> "edit",
					'PRIORITY'  	=> $pr_name,
					'TIME'  	    => date('H:i:s',$rs->fields['time_received']),
					'VVISIT'		=> $vvisit ,
					'VCLOSED_DATE'  =>  $this->convertDBToDate($rs->fields['close_date']),
					'DATE_RECEIVED' =>  $this->convertDBToDate($rs->fields['date_received']),
					'DETAIL_DESC' 	=> $rs->fields['detai_desc'],		
					'vactiontaken'	=> $rs->fields['resolution'],
					'VSARAN'		=> $rs->fields['saran'],	
					'SID' 			=> MYSID,
					'vryes'			=> ($rs->fields['rekomen'] == 't')? 'checked':'',
					'vrno'			=> ($rs->fields['rekomen'] == 'f')? 'checked':'',
					'PID' 			=> $this->get_var('pid')
					
			));
	 
		}
		else
		{
			// ORIGINATOR
			$mrn_log = $_SESSION['userdata']->pid;
			$sql = "SELECT name_real FROM person WHERE pid = $mrn_log";
			$rs_org = $base->dbGetOne($sql);
			
			
			// PRIORITY
			$sql_pr  = "SELECT name,pr_id FROM priority ORDER BY pr_id";
			$rs_pr 	 = $base->dbQuery($sql_pr);
			$pr_name = $rs_pr->getmenu2('pr_id',$this->get_var('pr_id'),FALSE,FALSE,0,"style=\"width:100%;font-size: 11px;\" ");
			
			// Visit 
			$sql_visit  = "SELECT get_department_name(current_dept_nr),regpid FROM regpatient where pid = $mrn order by reg_date asc";
			$rs_visit 	 = $base->dbQuery($sql_visit);
			$vvisit = $rs_visit->getmenu2('regpid',$this->get_var('regpid'),FALSE,FALSE,0,"style=\"width:100%;font-size: 11px;\" ");
			
			$tpl->assign(array(
					'ORIGINATOR'  	=> $rs_org,
					'DO'  	      	=> "add",
					'PRIORITY'  	=> $pr_name,
					'TIME'  	    => $time,
					'VVISIT'		=> $vvisit ,
					'VCLOSED_DATE' => "",
					'DATE_RECEIVED' => "",
					'DETAIL_DESC' 	=> "",		
					'VSARAN'		=> "",	
					'vactiontaken'	=> "",
			));
	 	}
			$sql = "SELECT 	person.pid,
					person.name_real 
				FROM person 			
				WHERE person.pid=$mrn";
			$rs = $base->dbQuery($sql);
			
			$tpl->assign(array(		
					'MRN' 		=> $this->get_medical_record_id($rs->fields['pid']),		
					'NAME' 		=> $rs->fields['name_real'],
				 	'SID' 		=> MYSID,
					'PID' 		=> $this->get_var('pid'),
					'chid'		=>	$chid 
			));
		$this->tpl = $tpl;	
		
	}/*}}}*/
	
	function sub_concern_header_add($base)/*{{{*/
	{	
		//$base->db->debug = true;		
		$mrn			= $this->get_var('pid');
		$regpid 		= $this->get_var('regpid');
		$description 	= $this->get_var('description');
		$resolution 	= $this->get_var('actiontaken');
		$saran 			= $this->get_var('saran');
		$rekomendasi 	= $this->get_var('recomend');
		$originator 	= $this->get_var('originator');
		$date_received 	= $this->get_var('date_received12');//$this->convertDateToDB($this->get_var('date_received12'));
		$due_date 		= $this->convertDateToDB($this->get_var('due_date'));
		$close_date 	= $this->get_var('date_closed');//$this->convertDateToDB($this->get_var('date_closed'));
		$time_received 	= $this->get_var('time_recevied');
		$due_day 		= $this->get_var('due_day');
		$actual_day 	= $this->get_var('actual_day');
		$pr_id 			= $this->get_var('pr_id');
		$stc_id 		= "1";
		$created_id 	= $_SESSION['userdata']->pid;
		$created_date 	= date('Y-m-d H:i:s');
		$ch_id			= $this->get_var('chid');
	
		if( $pr_id=="" && $contact=="" && $originator=="" 
			&& $date_received=="" && $close_date=="" && $due_date=="" && $time_received=="" 
			&& $due_day=="" && $actual_day=="" && $pr_id=="" && $description=="" && $resolution=="")			
		{
				die("<script language>alert('".$base->getLang('Data harus lengkap')."');window.location.replace('?mod=form_add_concern_history&cmd=form_concern_history&eid=$eid&SID=MYSID');</script>");
		}
		
		$rec["pid"]				= $mrn;
		$rec["regpid"] 			= $regpid;
		$rec["detai_desc"]		= $description;
		$rec["resolution"]		= $resolution;
		$rec["saran"] 			= $saran;
 		$rec["rekomen"] 		= $rekomendasi;
		$rec["originator"]		= $originator;
		$rec["date_received"]	= $date_received;
		$rec["due_date"]		= $due_date;
		$rec["close_date"]		= $close_date;
		$rec["time_received"]	= $time_received;
		$rec["due_day"]			= $due_day;
		$rec["actual_day"]		= $actual_day;
		$rec["pr_id"]			= $pr_id;
		$rec["is_del"] 			= 'false';
        //die($due_date);
 		
		if($this->get_var('do')=="edit")
		{
			$rec["modified_id"]=$created_id;
			$rec["modified_date"]=$created_date;
			$sql = "SELECT * FROM concern_header WHERE ch_id=$ch_id";
			$rs  = $base->dbQuery($sql);
			$sql = $base->db->GetUpdateSQL($rs, $rec); 
		}
		else
		{
			  $rec["created_id"]=$created_id;
			  $rec["created_date"]=$created_date;
			  $sql = "SELECT * FROM concern_header WHERE 1=2";
			  $rs  = $base->dbQuery($sql);
			  $sql = $base->db->GetInsertSQL($rs, $rec);//die('cekicep'.$sql);
		}
		$rs2 = $base->dbQuery($sql);
		
		die("<script language>alert('".$base->getLang('Data sudah disimpan')."');window.opener.location.reload('?mod=patient_detail&pid=$mrn&SID=MYSID');window.close();</script>");
		//header('location: ?mod=crm&cmd=event_detail&eid='.$eid.'&SID='.MYSID);
		
            	$this->tpl = $tpl;	
	}/*}}}*/
	
	function sub_form_detail_concern_header($base)/*{{{*/
	{
		//$base->db->debug = true;
		$tpl = $base->_get_tpl("crm.concern_history.html");  
		$mrn = $this->get_var('pid');
		$chid =  $this->get_var('chid');
		$tpl->defineDynamicBlock('row');
		$tpl->defineDynamicBlock('row');
		$tpl->assign(array(
			'ID'		=> strtoupper($base->getLang('no.id')),
			'DATE_RECEIVED' => strtoupper($base->getLang('Tanggal Diterima')),
			'STATUS' 	=> strtoupper($base->getLang('Status')),
			'TYPE' 		=> strtoupper($base->getLang('Tipe')),
			'CATEGORY' 	=> strtoupper($base->getLang('Kategori')),
			'NOTE' 		=> strtoupper($base->getLang('Note')),
			'LIST' 		=> strtoupper($base->getLang('Detail Concern')),
			'VISIT' 		=> strtoupper($base->getLang('Kunjungan')),
			'DOCTOR' 		=> strtoupper($base->getLang('Dokter')),
			'DEPARTMENT' 		=> strtoupper($base->getLang('Department')),
			'ROOM' 		=> strtoupper($base->getLang('Kamar')),
			'DETAIL_COMPLAIN' 		=> strtoupper($base->getLang('Detail')),
			'COMPLAIN LIST BY CATAGORY'	=> strtoupper($base->getLang('Concern List by Catagory')),
			'TGL' 		=> strtoupper($base->getLang('Tanggal'))
		));
		
		if($mrn!="" && $chid !="")
		{
			
		
			$sqlheader = "select a.detai_desc as detail,get_department_name(b.current_dept_nr) as department,b.current_dept_nr,b.a_counter as acounter,b.v_counter as 				
						  vcounter, b.reg_type as regtype,get_doctor_name(b.doctor_id) as doctor,b.reg_date as regdate,b.discharge_date as dischargedate, b.current_bed_nr,  a.date_received
						from concern_header a, regpatient b where a.regpid = b.regpid and ch_id = $chid";
			$rsheader = $base->dbQuery($sqlheader);

			if($rsheader->fields['current_dept_nr'] == '5')
			{
				$sqlroom = "select a.bed_prefix as bed, b.room_location as kelas, b.room_prefix as kamar
						from hotel_bed a, hotel_room b where a.hrid = b.hrid and hbid = ".$rsheader->fields['current_bed_nr'];
				$rshroom = $base->dbQuery($sqlroom);
				
				$room = $rshroom->fields['bed'].'/'.$rshroom->fields['kamar'].'/'.$rshroom->fields['kelas'];
			}
			else
			{	
				$room = '';
			}
			if($rsheader->fields['regtype'] == 'A')
			{
				$visit = $rsheader->fields['regtype'].$rsheader->fields['acounter'];
			}
			else
			{	
				$visit = $rsheader->fields['regtype'].$rsheader->fields['vcounter'];
			}
			$tpl->assign(array(
					   'SID' 		=> MYSID,
					   'PID' 		=>  $mrn,
					   'VROOM' 		=> $room,
					   'VDETAIL' 	=> $rsheader->fields['detail'],
					   'VVISIT'		=> $visit,
					   'VDOCTOR'	=> $rsheader->fields['doctor'],
					   'VDEPARTMENT'=> $rsheader->fields['department'],
					   'VDATE'		=> $rsheader->fields['date_received'],
			));
			
			//$base->db->debug = true;
			$sql = "SELECT 	concern.cid AS cid, 
					TO_CHAR(concern.date_received ,'DD mon YYYY') as date_received,
					concern.date_received AS date_received2,
					concern.due_date AS due_date,
					concern.due_day AS due_day,
					concern.actual_day AS actual_day,
					concern.close_date AS close_date,
					concern_type.name AS type_name,
					concern_type_detail.name AS type_detail_name,
					concern.stc_id AS stc_id,
					concern_status.name AS stc_name,
					concern.detai_desc AS detail_desc
			FROM concern			
			INNER JOIN concern_type ON concern_type.ct_id = concern.ct_id 
			INNER JOIN concern_status ON concern_status.stc_id = concern.stc_id 
			INNER JOIN concern_type_detail ON concern_type_detail.ctd_id = concern.ctd_id 
			WHERE concern.pid = ".$mrn." and  concern.ch_id = ".$chid ." ORDER BY concern.date_received DESC";
			
			$class="even";
			$rs = $base->dbQuery($sql);
			if(!$rs->EOF){
				while(!$rs->EOF)	{
					if($class=="odd"){
			  			$class=="even";	}
			  		elseif($class=="even"){
			  			$class=="odd";	
			  		}
			  		$tpl->assignDynamic('row',array(
			  				'ID' 		=> $rs->fields['cid'],
			  				'DATE' 		=> $rs->fields['date_received'],			  				
			  				'STATUS' 	=> $rs->fields['stc_name'],
			  				'TYPE' 		=> $rs->fields['type_name'],
			  				'CATEGORY' 	=> $rs->fields['type_detail_name'],
							'VNOTE' 	=> $rs->fields['detail_desc'],
			  				'SID' 		=> MYSID,
							'chid' 		=> $chid,
			  				'CLASS' 	=> $class
			  		));
			  		
			  		$tpl->parseConcatDynamic('row');
			  		$rs->movenext();
			  	}
			  }
	  		else{
	  			$tpl->assign('row','');
			}
  		}
  		else{
  			$tpl->assign('row','');
		}
							    	
            	$this->tpl = $tpl;	
	}/*}}}*/
	
	function sub_concern_search_result_header($base)/*{{{*/
  	{
		//$base->db->debug = true;
		$d = new DateParse;
		$tpl = $base->_get_tpl('crm.concern_header_search_result.html');
		$tpl->defineDynamicBlock('row');
		$tpl->Assign(array(
			'Nama'      =>$base->getlang('Patient\'s Name'),
			'VISIT'    =>$base->getlang('Concern Type'),
			'DOCTOR'  =>$base->getlang('Concern Category'),
			'RECIEVED_DATE'    =>$base->getlang('Recieved Date'),
			'TITLE'     =>$base->getLang('Search Result'),
		));
		
		if($this->get_var('desc')!="")// Jika keyword concern detail diisi
		{
		  $desc = strtolower($this->get_var('desc'));
		  $addsql .= " AND LOWER(a.detai_desc) LIKE '%".$desc."%'";
		}
		
		$sql = "SELECT a.* FROM concern_header a  WHERE  a.date_received BETWEEN '".$this->get_var('start_dateh')."' AND '".$this->get_var('finish_dateh')."' ORDER BY a.date_received DESC";
		$rss= $base->db->Execute($sql);
		$count_row= $rss->RecordCount();
		$p = new TeraNavbar($base);
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$l= "";
		$links = $p->getlinks("all","on");

		if($count_row > $base->kcfg['maxnum']){
		  for ($y = 0; $y < count($links); $y++)
			{
			  $l .= $links[$y] ."&nbsp;&nbsp;";
			}
			$tpl->assign('PREVNEXT',$l);
		  }else{
		  $tpl->assign('PREVNEXT','');
		}
		if ($rs->EOF) $tpl->Assign('row','<tr align="center" bgcolor="#F5F5F5"><td colspan="7">
										  <font color ="maroon"><em>No data faund</em></font></td></tr>');
		$no=1;
		while (!$rs->EOF)
		{
			$sqlreg = "select b.a_counter as acounter,b.v_counter as 				
						  vcounter, b.reg_type as regtype,get_doctor_name(b.doctor_id) as doctor
						from regpatient b where b.regpid = ".$rs->fields['regpid'];
			$rsreg = $base->dbQuery($sqlreg);

			
			if($rsreg->fields['regtype'] == 'A')
			{
				$visit = $rsreg->fields['regtype'].$rsreg->fields['acounter'];
			}
			else
			{	
				$visit = $rsreg->fields['regtype'].$rsreg->fields['vcounter'];
			}
			$sex=$base->dbGetOne("SELECT sex FROM person WHERE pid={$rs->fields['pid']}");        
			$tpl->AssignDynamic('row', array(
				'VNO'		=> $no,
				'SID'		=> MYSID,
				'VPID'   	=> $rs->fields['pid'],
				'VSEX'    	=> $this->get_sex_image($sex),
				'NAME'   	=> $base->dbGetOne("SELECT name_real FROM person WHERE pid={$rs->fields['pid']}"),
				'VVISIT'    => $visit ,
				'SEX'      	=> $base->getLang($this->get_sex($sex)),
				'VDOCTOR' 	=> $rsreg->fields['doctor'],
				'DATE_RECIEVED' =>  $d->isodate2string($rs->fields['date_received']),
				'VCHID'			=> $rs->fields['ch_id'],
				'HREF' 		=> "?mod=patient_detail&pid=".$rs->fields['pid']."&tipe=1&".MYSID.""
				
			));
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			$no++;
    }
    $this->tpl = $tpl;
  }/*}}}*/
 	//-------------------- 
	function sub_concern_edit_auth($base)
	{
		//$print = $this->get_var('print');
		$cid = $this->get_var('cid');
        $pid = $this->get_var('pid'); //add icep
		if($this->get_var('print')=='yes') {
			$user = $this->get_var('user');
			$pass = $this->get_var('pass');
			$login =  $_SESSION['userdata']->pid;

			$sql = "select pid from web_users where login_name='".$user."' and login_pass='".md5($pass)."'";			
			$rs = $base->dbQuery($sql);
			if($rs->EOF) {
				die('<script language="javascript">
					alert(\'Password Salah\');
					window.location.replace(\'?mod=popup_confirm_auth_concern&cid='.$cid.'&pid='.$pid.'&'.MYSID.'\');					
				</script>');
                
			} else {
			
				$sql = "update concern set is_approve = '".$this->get_var('approve')."' where cid = '".$cid."'";
				$base->dbquery($sql);
				//die('asup');
				$tpl = $base->_get_tpl('one_var.html');		
				/*
                $tpl->assign('ONE','<script language="javascript">													
									window.opener.document.addform.status[2].checked="checked";									
									window.close();
									</script>
									');		
                */
                //edit by icep, karena pilihannya jadi 2, "In Progress" dan "Done", jadi variabelnya di ganti
                $tpl->assign('ONE','<script language="javascript">													
									window.opener.document.addform.status[1].checked="checked";									
									window.close();
									</script>
									');	
				$this->tpl = $tpl;
			}
		} else {			
			$tpl = $base->_get_tpl('concern_edit_auth.html');
			$dp = new dateparse;
			$name_real = $base->dbGetOne('select name_real from person where pid='.$_SESSION['userdata']->pid);			
			$approveval = $base->dbGetOne('select is_approve from concern where cid=\''.$cid.'\' AND pid=\''.$pid.'\' ');
			$tpl->assign(array(
				'HEADER'	=>	$base->getLang('Konfirmasi'),
				'TGL'		=>	$base->getLang('Tanggal'),
				'PETUGAS'	=>	$base->getLang('Petugas'),
				'PASSWORD'	=>	$base->getLang('Password'),
				'SUBMIT'	=>	$base->getLang('Submit'),
				'TUTUP'		=>	$base->getLang('Tutup'),
				'VTGL'		=>	$dp->dbtstamp2string(date('Y-m-d')),
				'VPETUGAS'	=>	$name_real,
				'user'		=>	$base->dbGetOne('select login_name from web_users where pid='.$_SESSION['userdata']->pid),
				'cid'		=>	$this->get_var('cid'),
				'yes_cheked' => ($approveval == 't')? 'checked':'',
				'no_cheked' => ($approveval == 'f')? 'checked':'',
				'CONCERN_ID'=> 	$this->get_var('cid'),
			));
			
			$this->tpl = $tpl;
		}
	}
	//-------------------- 
    // new version by icep 22-05-12
	function sub_crm_concern($base)/*{{{*/
  	{
  		$status = $this->get_var('status');
		$is_excel = $this->get_var('is_excel');
		$ct_id = $this->get_var('ct_id');
		$start = $this->get_var('startdate', date('d-m-Y'));
		$end   = $this->get_var('enddate', date('d-m-Y'));
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_concern.xls');
			$tpl=$base->_get_tpl('monthly_report_concern_excel.html');
			
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
		{
			$tpl=$base->_get_tpl('monthly_report_concern.html');
		}
		$this->info_rs($base, $tpl);
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		$dt = $this->fill_date_options($base,$tpl);	
		
        //Status
		$sql2  = "SELECT name,pr_id FROM priority ORDER BY pr_id";
        $sql       = "SELECT DISTINCT  
                    		(CASE WHEN status='1' THEN 'On Progress'
                            	  WHEN status='2' THEN 'Ready To Approve'
                                  WHEN status='3' THEN 'Closed' END) AS ket,status
                    FROM concern ORDER BY status ASC";
		$rs_st 	   = $base->dbQuery($sql);
		$cb_status = $rs_st->getmenu2('status',$this->get_var('status'),TRUE,FALSE,0,"style=\"font-size: 11px;\" ");
        
        //Type
		$sqltype = "select name, ct_id from concern_type ";
		$ti = $base->dbQuery($sqltype);
		$type = $ti->getMenu2('ct_id', $this->get_var('ct_id'), true, false, 0, 'class="textbox"');	
		
		if($status == '0' || $status=='')
		{
			$sqlstatus = "";
		}
		else
		{
			$sqlstatus =" and a.status = '$status'";
		}	
		if($ct_id== '' )
		{
			$sqlctid = "";
		}
		else
		{
			$sqlctid =" and a.ct_id = $ct_id ";
		}
	
        $sql    ="SELECT get_name(a.pid) AS name, format_rm(a.pid) AS mrn,a.date_received,to_char(a.date_received,'Day') as day,a.created_date,
                		a.time_received,a.close_date,a.originator,a.detai_desc,a.follow_up,a.suggestion,a.resolution,a.status,
                		get_doctor_name(b.doctor_id) AS dokter,
                        (CASE WHEN b.current_dept_nr='5' THEN
                        	(SELECT cc.bed_prefix FROM hotel_bed cc WHERE cc.hbid=b.current_bed_nr) || ' / ' ||
                            (SELECT cb.room_prefix FROM hotel_bed ca,hotel_room cb WHERE cb.hrid=ca.hrid AND ca.hbid=b.current_bed_nr)
                        ELSE get_department_name(b.current_dept_nr) END)AS visit,
                        (SELECT aa.name FROM concern_type aa WHERE aa.ct_id=a.ct_id) AS type,
                        (SELECT bb.name FROM concern_type_detail bb WHERE bb.ctd_id=a.ctd_id) AS catagory,
                        (SELECT dd.name FROM priority dd WHERE dd.pr_id=a.pr_id) AS interest
                FROM concern a
                	 LEFT JOIN regpatient b ON a.regpid=b.regpid
                WHERE date(a.date_received) between '{$start}' and '{$end}' $sqlstatus  $sqlctid
                ORDER BY a.date_received DESC";
   
        $p = new TeraNavbar($base,'row');
        $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
        if ($this->get_var('xls') == 'yes')
        {
          $rs = $base->dbquery($sql); //ngga ada paging
        }
        else
        {
          $rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
        }
        foreach($this->P as $k => $v)
		{
			if($k!='row') $add_link .= "&".$k."=".$v."&cmd=crm_concern";
		}
		$link = $add_link;
		global $QUERY_STRING;
		$QUERY_STRING = $link;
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
        
        if($rs->EOF){
            $tpl->assign('row','<tr><td colspan=13>'.$base->getLang('Data Tidak Ada').'<td></tr>');
        }
        //echo "<pre>".$sql."</pre>";
        $vtotal = 0;
        $num =(@intval($this->Q['row']))*($base->kcfg['maxnum']);
		$i = 1;
		while(!$rs->EOF) 
		{
	
			$date = explode(' ', $rs->fields['created_date']);				
			$date_received = $dp->dbtstamp2string($date[0]);
		 	$statusnote = array("On progres","Ready for Approve","Closed");
			 
		 	$tpl->assignDynamic('row', array(
				'VNO'			=>	$i+$num,
				'VMRN'			=>	$rs->fields['mrn'],
				'VNAMA'			=>	$rs->fields['name'],
				'VDOCTOR'		=>	$rs->fields['dokter'],
				'VVISIT'		=>	$rs->fields['visit'],
				'VDAYDATE'		=>	$rs->fields['day'] ." / ".$date_received,
				'VTYPE'			=>  $rs->fields['type'],
				'VCATAGORY'		=>  $rs->fields['catagory'],
				'VFFOLLOWUP'	=>  $rs->fields['follow_up'],
                'VSUGGESTION'	=>  $rs->fields['suggestion'],
                'VDETAILS_DESC'	=>  $rs->fields['detai_desc'],
                'VACTION_TAKEN'	=>  $rs->fields['resolution'],
                'VINTEREST'     =>  $rs->fields['interest'],
				'VSTATUS'		=>  $statusnote[$rs->fields['status']-1],
		 	));
			
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
            $i++;
		}
        
				
		$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'print_no_style.php?mod=crm_noheader&cmd=crm_concern&startdate='.$start.'&enddate='.$end.'&ct_id='.$ct_id.'&status='.$status.'&is_excel=1&'.MYSID.'\');"  class="buttons">';
				
		$tpl->assign(array(
			'TITLE'		    =>	$base->getLang('LIST PATIENT CONCERN'),
            'PERIODA'		=>	$base->getLang('Periode'),
			'Tampil'		=>	$base->getLang('Tampil'),
            'DAY/DATE' 		=>	$base->getLang('Day/Date'),
			'MRN'			=>	$base->getLang('No.RM'),
			'NAME'			=>	$base->getLang('Name'),
            'VISIT'			=>	$base->getLang('Visit'),
            'DOCTOR'		=>	$base->getLang('Doctor'),
            'TYPE'			=>	$base->getLang('Type'), 
            'CATAGORY'      =>  $base->getLang('Category'),
            'FURTHER_FOLLOW_UP'=> $base->getLang('Futher Follow Up'), 
            'SUGGESTION'	=>	$base->getLang('Suggestion'),
            'DETAILS_DESCRIPTION'	=>	$base->getLang('Details Description'),
            'ACTION_TAKEN'			=>	$base->getLang('Action Taken'),
            'INTEREST'		=>	$base->getLang('Interest'),                                                
			'Tutup'			=>	$base->getLang('Closed'), 
			'STATUS'		=>	$base->getLang('Status'), 
			
			'VSTART'	=> $start,
			'VEND'		=> $end, 
			'SAVE_TO_EXCEL'	=>	$save_to_excel,
			'CB_STATUS'     =>  $cb_status, 
			'VTYPE'			=>  $type ,
			));
		
		$this->tpl=$tpl;
	}/*}}}*/
	
    
    //-------------------- 
    // versi jadul
	function sub_crm_concern_old($base)/*{{{*/
  	{
  		$status = $this->get_var('status');
		$is_excel = $this->get_var('is_excel');
		$ct_id = $this->get_var('ct_id');
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_concern.xls');
			$tpl=$base->_get_tpl('monthly_report_concern_excel.html');
			
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
		{
			$tpl=$base->_get_tpl('monthly_report_concern.html');
		}
		$this->info_rs($base, $tpl);
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		$dt = $this->fill_date_options($base,$tpl);	
		
        //Type
		$sqltype = "select name, ct_id from concern_type ";
		$ti = $base->dbQuery($sqltype);
		$type = $ti->getMenu2('ct_id', $this->get_var('ct_id'), true, false, 0, 'class="textbox"');	
		
		if($status == '0' || $status=='')
		{
			$sqlstatus = "";
		}
		else
		{
			$sqlstatus =" and a.status = '$status'";
		}	
		if($ct_id== '' )
		{
			$sqlctid = "";
		}
		else
		{
			$sqlctid =" and a.ct_id = $ct_id ";
		}
		$sql = "select get_name(c.pid) as name,format_rm(c.pid) as mrn,a.date_received as datereceived,
			   get_doctor_name(c.doctor_id) as doctor,
			   get_department_name(c.current_dept_nr) as department,
			   (select d.name from concern_type d where d.ct_id = a.ct_id) as type,
			   (select e.name from concern_type_detail e where e.ctd_id = a.ctd_id) as catagory,
			   a.detai_desc as concerndetail,
			   a.follow_up AS followup,
			   a.status as status,
			   b.rekomen as rekomendasi,
			   to_char(a.date_received,'Day') as date,
			   (select f.bed_prefix from hotel_bed f where f.hbid = c.current_bed_nr) as bed,
			   (select h.room_prefix from hotel_bed g,hotel_room h where h.hrid = g.hrid and g.hbid = c.current_bed_nr) as room
				from concern a, concern_header b,  regpatient c
				where a.ch_id = b.ch_id
				and b.regpid = c.regpid
				and date(a.date_received) between '{$dt['start']}' and '{$dt['end']}' 
				$sqlstatus  $sqlctid
							order by a.date_received	 ";

		$rs = $base->dbQuery($sql);
		
		//echo $sql;
		
		if($rs->EOF) $tpl->assign('row','<tr><td colspan=11>'.$base->getLang('Data Tidak Ada').'<td></tr>');
		else {
			$vtotal = 0;
			$i = 1;
			while(!$rs->EOF) 
			{
		
				$date = explode(' ', $rs->fields['datereceived']);				
				$date_received = $dp->dbtstamp2string($date[0]);
			 	$statusnote = array("On progres","Ready for Approve","Closed");
				 
			 	$tpl->assignDynamic('row', array(
					'VNO'			=>	$i++,
					'VMRN'			=>	$rs->fields['mrn'],
					'VNAMA'			=>	$rs->fields['name'],
					'VDOCTOR'		=>	$rs->fields['doctor'],
					'VVISIT'		=>	($rs->fields['department'] == 'INPATIENT')? $rs->fields['bed'] .'/<br>'.$rs->fields['room']: $rs->fields['department'],
					'VDAYDATE'		=>	$rs->fields['date'] ." / ".$date_received,
					'VTYPE'			=>  $rs->fields['type'],
					'VCATAGORY'		=>  $rs->fields['catagory'],
					'VCONCERN'		=>  $rs->fields['concerndetail'],
					'VFFOLLOWUP'	=>  $rs->fields['followup'],
					'VSTATUS'		=>  $statusnote[$rs->fields['status']-1],
					'VRECOM'		=>  ($rs->fields['rekomendasi'] == 't')? "Yes": "No",
			 	));
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}
		
		$save_to_excel = '<input type="button" value = "Excel" onClick="window.location.replace(\'print_no_style.php?mod=crm_noheader&cmd=crm_concern&d='.$this->get_var('d').'&m='.$this->get_var('m').'&y='.$this->get_var('y').'&d2='.$this->get_var('d2').'&m2='.$this->get_var('m2').'&y2='.$this->get_var('y2').'&is_excel=1&'.MYSID.'\');"  class="buttons">';
				
		$tpl->assign(array(
			'TITLE'		    =>	$base->getLang('LIST PATIENT CONCERN'),
            'PERIODA'		=>	$base->getLang('Periode'),
			'Tampil'		=>	$base->getLang('Tampil'),
            'DAY/DATE' 		=>	$base->getLang('Day/Date'),
			'MRN'			=>	$base->getLang('No.RM'),
			'NAME'			=>	$base->getLang('Name'),
            'VISIT'			=>	$base->getLang('Visit'),
            'DOCTOR'		=>	$base->getLang('Doctor'),
            'TYPE'			=>	$base->getLang('Type'), 
            'CATAGORY'      =>  $base->getLang('Category'),
            'FURTHER_FOLLOW_UP'=> $base->getLang('Futher Follow Up'), 
            'SUGGESTION'	=>	$base->getLang('Suggestion'),
            'DETAILS_DESCRIPTION'	=>	$base->getLang('Details Description'),
            'ACTION_TAKEN'			=>	$base->getLang('Action Taken'),
            'INTEREST'		=>	$base->getLang('Interest'),                                                
			'Tutup'			=>	$base->getLang('Closed'), 
			'STATUS'		=>	$base->getLang('Status'), 
			
			'VSTART'	=> $start,
			'VEND'		=> $end, 
			'SAVE_TO_EXCEL'	=>	$save_to_excel,
			'CB_STATUS'     =>  $cb_status, 
			'VTYPE'			=>  $type ,
			));
		
		$this->tpl=$tpl;
	}/*}}}*/
    
	//------------ SMS untuk All Patient base on doctor----------
	function sub_sms_all_patient($base, $date2='')/*{{{*/
  	{
		
		$tpl = $base->_get_tpl("sms_doctor_list.html");
		$tpl->defineDynamicBlock('row2');
		$dp = new dateparse;
		$dt = $this->fill_date_options($base,$tpl);	
		$msg = $this->get_var('message');
		$piddoc = $this->get_var('piddoc','0');
		
		$sqldoc = "select get_doctor_name(a.pid), a.pid as piddoc from person a where a.is_doctor = 't' and is_del = 'f' ";
		$doc = $base->dbQuery($sqldoc);
		$docname = $doc->getMenu2('piddoc', $piddoc, true, false, 0, 'class="textbox" ');	
		
		
  		$tpl->assign(array(
  			'MESSAGE' 			=> $base->getLang('Message'),  			
  			'PATIENT_NAME' 		=> $base->getLang('nama pasien'),
  			'PHONE' 			=> $base->getLang('Telepon'),
  			'MOBILE' 			=> $base->getLang('No Hp'),
  			'STATUS' 			=> $base->getLang('Sms'),
			'LAST_VISIT_DATE'	=> $base->getLang('Last visit  Date'),  
			'LAST_VISIT_NUMBER'		=> $base->getLang('Last Visit Number'),  
			'DOCTOR'			=> $base->getLang('Doctor') ,
			'Blast_For_Doctor' => $base->getLang('Blast SMS for Doctor'), 
			'vdoctor'			=> $docname ,
			'vmessage'			=> $msg,
			'Tampil' 			=> $base->getLang('Tampil'),
			'vlastmessage'		=> $msg ,
  		));
  	
		
        $sql = "SELECT 	 to_char(date_birth,'DD Mon YYYY') as date,
	    			      name_real,
	    			      mobile_nr,
	    			      a.pid,
	    			      ph_nr,
                  (SELECT COUNT(z.pid) FROM send_sms z WHERE z.pid=a.pid 
                    AND z.sms_type='6' and z.msg = '$msg') AS status
		    		    FROM person a 
		    		    WHERE  a.pid > 0
						  and a.pid in (select distinct(b.pid) from regpatient b where b.doctor_id = $piddoc)
					    ORDER BY name_real";	    		
		
		 //$base->db->debug =true;
		$rs = $base->dbQuery($sql);
		 //$base->db->debug =false;
		$class=="odd";
		if (!$rs->EOF) 
		{
			while(!$rs->EOF)
			{	
			
					$sqlreg = "SELECT distinct(regpid), reg_date ,reg_type, a_counter,v_counter FROM regpatient  
		    		    WHERE   pid = ".$rs->fields['pid']."
					    ORDER BY reg_date desc limit 1";	
					//$base->db->debug =true;	    		
				   	$rsreg = $base->dbQuery($sqlreg);
					//$base->db->debug =false;
					if(str_replace('-','',$rs->fields['mobile_nr'])=='')
					{
						$vopt="";	
					}
					else
					{
						$vopt="<input type=\"checkbox\" name=\"pilih[]\" id=\"pilih[]\" value=\"".$rs->fields['pid']."\"  onclick=\"checkAllFields(2);\" />";
					 
					}
					if($rs->fields['status']>0)
					{
						$status="SENT";
					}
					else
					{
						$status="-";
					}
					$tpl->assignDynamic('row2',array(
								'DATE' 				=> $rs->fields['date'],
								'PATIENT_NAME' 		=> "<a href='?mod=crm&cmd=patient_search_result&pid=".$rs->fields['pid']."&".MYSID."' >".$rs->fields['name_real']."</a>",
								'VPHONE' 			=> $rs->fields['ph_nr'],
								'VMOBILE' 			=> $rs->fields['mobile_nr'],
								'VLAST_VISIT_DATE'	=> $rsreg->fields['reg_date'],
								'VLAST_VISIT'		=> ($rsreg->fields['reg_type'] == 'V')? $rsreg->fields['reg_type'].$rsreg->fields['v_counter']: $rsreg->fields['reg_type'].$rsreg->fields['a_counter'],
							 	'CLASS'        	 	=> $class,
								'VOPT'         		=> $vopt,
								'VPID'         		=> $rs->fields['pid'],
								'VSTATUS'         	=> $status,
								'INPUT_HIDDEN'  	=> "<input type=\"hidden\" name=\"nohp[".$rs->fields['pid']."]\" id=\"nohp[".$rs->fields['pid']."]\" value=\"".$rs->fields['mobile_nr']."\" />",
								'SID'           	=> MYSID
								
					));
			    	if($class=="odd")
		    			$class = "even";
		    		elseif($class=="even")
		    			$class = "odd";			    			
	    			$tpl->parseConcatDynamic('row2');	  				    				    	
		        $rs->moveNext();
			}			    
		} 
	  	else 
		{
		  $tpl->assign('row2', '');
		}
     	$this->tpl = $tpl;
  	}/*}}}*/
	
	//------------ SMS untuk rencana Vaksinasi----------
	function sub_sms_vacc($base, $date2='')/*{{{*/
  	{
		//$base->db->debug = true;
		$tpl = $base->_get_tpl("sms_vacc_list.html");
		$tpl->defineDynamicBlock('row2');
		$dp = new dateparse;
		$dt = $this->fill_date_options($base,$tpl);	
		
  		$tpl->assign(array(
  			'DATE' 				=> $base->getLang('Tanggal'),  			
  			'PATIENT_NAME' 		=> $base->getLang('nama pasien'),
  			'PHONE' 			=> $base->getLang('Telepon'),
  			'MOBILE' 			=> $base->getLang('No Hp'),
  			'STATUS' 			=> $base->getLang('Sms'),
			'VACC_DATE'			=> $base->getLang('Next Vaccination Date'),  
			'VACC_TYPE'			=> $base->getLang('Next Vaccination Type'),  
			'DOCTOR'			=> $base->getLang('Doctor') ,
			'Patient_Vacc_List' => $base->getLang('Patient Vaccination List'), 
			'PERIODA'			=> $base->getLang('Periode'),
			'Tampil'			=> $base->getLang('Show')
  		));
  	
		
		$sql = "SELECT 	 to_char(date_birth,'DD Mon YYYY') as date, name_real,
	    			      mobile_nr,
	    			      b.pid,
	    			      ph_nr,next_vaccination,vaccination,  
						  get_doctor_name(b.doctor_id) as doctor,
						  a.regpid,
						   (SELECT COUNT(z.pid) FROM send_sms z WHERE z.pid=b.pid 
                    AND z.sms_type='7' and keyword = b.regpid::text) AS status
						  FROM general a, regpatient b, person c
		    		    WHERE a.regpid = b.regpid
						  and b.pid = c.pid
						  and  date(a.next_vaccination) between '{$dt['start']}' and '{$dt['end']}'
				          ORDER BY name_real";	     		
		
		// echo $sql;
		$rs = $base->dbQuery($sql);
		$class=="odd";
		if (!$rs->EOF) 
		{
			while(!$rs->EOF)
			{	
					if(str_replace('-','',$rs->fields['mobile_nr'])=='')
					{
						$vopt="";	
					}
					else
					{
						$vopt="<input type=\"checkbox\" name=\"pilih[]\" id=\"pilih[]\" value=\"".$rs->fields['pid']."\"  onclick=\"checkAllFields(2);\" />";
					 
					}
					if($rs->fields['status']>0)
					{
						$status="SENT";
					}
					else
					{
						$status="-";
					}
					$tpl->assignDynamic('row2',array(
								'DATE' 				=> $rs->fields['date'],
								'PATIENT_NAME' 		=> "<a href='?mod=crm&cmd=patient_search_result&pid=".$rs->fields['pid']."&".MYSID."' >".$rs->fields['name_real']."</a>",
								'VPHONE' 			=> $rs->fields['ph_nr'],
								'VMOBILE' 			=> $rs->fields['mobile_nr'],
								'VVACC_DATE'	    => $rs->fields['next_vaccination'],
								'VVACC_TYPE'		=> $rs->fields['vaccination'],
								'VDOCTOR'			=> $rs->fields['doctor'],
								'CLASS'        	 	=> $class,
								'VOPT'         		=> $vopt,
								'VPID'         		=> $rs->fields['pid'],
								'VSTATUS'         	=> $status,
								'REGPID'			=> $rs->fields['regpid'],
								'INPUT_HIDDEN'  	=> "<input type=\"hidden\" name=\"nohp[".$rs->fields['pid']."]\" id=\"nohp[".$rs->fields['pid']."]\" value=\"".$rs->fields['mobile_nr']."\" />",
								'SID'           	=> MYSID
					));
			    	if($class=="odd")
		    			$class = "even";
		    		elseif($class=="even")
		    			$class = "odd";			    			
	    			$tpl->parseConcatDynamic('row2');	  				    				    	
		        $rs->moveNext();
			}			    
		} 
	  	else 
		{
		  $tpl->assign('row2', '');
		}
     	$this->tpl = $tpl;
  	}/*}}}*/
    
    /*
     * fungsi concern_category
     * author icep@terakorp.com [250412]
     * di midifikasi dari autogen SELECT * FROM app_subautogen WHERE modname='concern_type_detail' AND cmdname='list'
    */
    function sub_concern_category($base)/*{{{*/
  	{
		#$base->db->debug = true;
    	$tpl = $base->_get_tpl("crm.concern_category.html");
    	$tpl->defineDynamicBlock('row');
        $dp  = new dateparse;

        $url        = "?mod=crm&cmd=concern_category&".MYSID."";
        $urladd     = "?mod=crm&cmd=add_edit_concern_category&".MYSID."";
        $urledit    = "?mod=crm&cmd=add_edit_concern_category&".MYSID."";
        $urldel     = "?mod=crm&cmd=act_add_edit_concern_category&del=t&".MYSID."";
        $name       = trim($this->get_var('src_name',''));
    	
        $tpl->assign(array(
    		'TITLE'		        => $base->getLang('Concern Category'),
            'NAME'		        => $base->getLang('Name'),
            'SRC'               => $base->getLang('Cari'),
            'ADD'               => $base->getLang('Add New Concern Category'),
    		'NO'				=> $base->getLang('No.'),
            'TYPE'			    => $base->getLang('Type'),
            'CREATED_BY'		=> $base->getLang('Created BY'),
            'CREATED_DATE'		=> $base->getLang('Created Date'),
            'MODIFIED_BY'		=> $base->getLang('Modified By'),
            'MODIFIED_DATE'		=> $base->getLang('Modified Date'),
    		'FUNGSI'			=> $base->getLang('Fungsi'),
            'VSRCNAME'          => $this->get_var('src_name',''),
            'HREF'              => $url,
            'HREFADD'           => $urladd,
    	));
    	if($name!='')
            $addSQL = " AND LOWER(name) LIKE LOWER('%".$name."%') ";
             
        $sql = "SELECT 
                	(SELECT name FROM concern_type ct WHERE ct.ct_id = ctd.ct_id) as type, name,  
                    (select name_real from person where pid = created_id) as create_id, created_date, 
                    (select name_real from person where pid = modified_id) as modified_id, modified_date,ct_id,ctd_id,
                    '<a href=\"{$urledit}&ctd_id='||ctd_id||'\"><img border=\"0\" src=\"images/edit_modify.gif\" title=\"edit\"></a>' 
                    || ' &nbsp; ' ||
                    '<a href=\"#\" onClick=\"if (confirm(''Delete this Category ?''))location.replace(''{$urldel}&ctd_id='||ctd_id||'''); \"><img border=\"0\" src=\"images/delete.gif\" title=\"delete\"></a>' 
                    as stat 
                FROM concern_type_detail ctd WHERE 1=1 {$addSQL} ORDER BY created_date DESC";
    	//var_dump("<pre>".$sql."</pre>");
    	
    	if(!empty($this->P))	$arr=$this->P;
    	else if(!empty($this->Q))	$arr=$this->Q;
    	foreach($arr as $k => $v){
    		if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
    	}  
    	//var_dump($add_link);	
    	$link .= $add_link;
    	global $QUERY_STRING;
    	$QUERY_STRING = $link; 
    		
    	$p = new TeraNavbar($base,'row');
    	$maxnum = 20;
    	$rs = $p->Execute($sql,$maxnum,$maxnum);
    	$l = "";
    	$links = $p->getlinks("all", "on");
    	for ($y = 0; $y < count($links); $y++)
    	{
    		$l .= $links[$y] . "&nbsp;&nbsp;";
    	}
    	$tpl->assign('PREVNEXT',$l);
    	if($rs->EOF)
    	{
    		$tpl->assign('row','tidak ada data');
    	}
    	$no = 1+$arr['row']*$maxnum;
    	
    	if($rs->EOF){
    			$tpl ->assign("row","<tr><td colspan='9'>tidak ada data</td></tr>");
    	} else {
    		while (!$rs->EOF) {
                $tpl->assignDynamic('row',array(
    				'VNO'			=> $no,
    				'VTYPE'	        => $rs->fields['type'],
                    'VNAME'	        => $rs->fields['name'],
                    'VCREATED_BY'	=> $rs->fields['create_id'],
                    'VCREATED_DATE'	=> $dp->dbtstamp2stringlong($rs->fields['created_date']),
    				'VMODIFIED_BY'	=> $rs->fields['modified_id'],
                    'VMODIFIED_DATE'=> ($rs->fields['modified_date']!='') ? $dp->dbtstamp2stringlong($rs->fields['modified_date']) : '',//$dp->dbtstamp2stringlong($rs->fields['created_date']),
                    'VFUNGSI'		=> $rs->fields['stat'],
    			));
    			$tpl->parseConcatDynamic('row');
    			$rs->movenext();
                $no++;
    		}
    	}
    	$this->tpl = $tpl;
  	}/*}}}*/
    
   /*
   * fungsi sub_add_edit_concern_category
   * author icep@terakorp.com [250412]
   * di midifikasi dari autogen SELECT * FROM app_subautogen WHERE modname='concern_type_detail' AND cmdname='add'
   * di midifikasi dari autogen SELECT * FROM app_subautogen WHERE modname='concern_type_detail' AND cmdname='edit'
   */
  function sub_add_edit_concern_category ($base)/*{{{*/
  {
    $ctd_id  = $this->get_var('ctd_id','');
    $tpl    = $base->_get_tpl('crm.concern_category_add_edit.html');
    $url    = "?mod=crm&cmd=concern_category&".MYSID."";
    $url_act_add = "?mod=crm&cmd=act_add_edit_concern_category&".MYSID."";
    if ($ctd_id!=''){
        $sql    = "SELECT ct_id, name FROM concern_type_detail WHERE  ctd_id='".$ctd_id."'";
        $rs     = $base->dbQuery($sql);
    }
    //combo box
    if($ctd_id!='') 
        $ct_id   = $rs->fields['ct_id'] ;
    else 
        $ct_id   = $this->get_var('ct_id') ;
	$rscb    = $base->dbQuery("SELECT name,ct_id FROM concern_type ORDER BY ct_id");
	$cbtype  = $rscb->GetMenu2('ct_id',$ct_id,false,false,'', '');
    

    $tpl->assign(array(
		'TITLE'		    => ($ctd_id!='') ? $base->getLang('Edit Concern Category') : $base->getLang('Add Concern Category'),
        'TYPE'		    => $base->getLang('Category Type'),
        'NAME'		    => $base->getLang('Name'),
        'SAVE'		    => $base->getLang('Save'),
        'CANCEL'	    => $base->getLang('Cancel'),
        'HREF'          => $url,
        'HREFADD_ACT'   => $url_act_add,
	));
    
    if(!$rs->EOF){
        $tpl->assign(array(
            'CB_TYPE'       => $cbtype,
            'VNAME'         => $rs->fields['name'],
            'VCTD_ID'       => $ctd_id,    
        ));
    }
    
    $this->tpl = $tpl;

  }/*}}}*/
  
  /*
   * fungsi sub_act_add_edit_concern_category
   * author icep@terakorp.com [250412]
   * di midifikasi dari autogen SELECT * FROM app_subautogen WHERE modname='concern_type_detail' AND cmdname='act_add'
   * di midifikasi dari autogen SELECT * FROM app_subautogen WHERE modname='concern_type_detail' AND cmdname='act_edit'
   * di midifikasi dari autogen SELECT * FROM app_subautogen WHERE modname='concern_type_detail' AND cmdname='del'
   */
  function sub_act_add_edit_concern_category ($base)/*{{{*/
  {
    $ctd_id  = $this->get_var('ctd_id','');
    $ct_id   = $this->get_var('ct_id');
    $name    = $this->get_var('name','');
    $user_id = $_SESSION['userdata']->pid;
    $del     = $this->get_var('del','');
    //die($del);
    $rec = $this->P;
    $rec['ct_id'] = $ct_id;
    $rec['name'] = $name;
    $rec['modified_id'] = $user_id;
    $rec['modified_date'] = date('Y-m-d h:i:s');
    
    if ($ctd_id !='' && $del!='t'){
        $rec['ctd_id'] = $ctd_id;
        $sql = "SELECT * FROM concern_type_detail WHERE ctd_id = $ctd_id";
        //var_dump($sql); die();
		$rs = $base->db->Execute($sql);
		$newsql = $base->db->GetUpdateSQL($rs, $rec);
        //var_dump($newsql); die();
    }else if($ctd_id =='' && $del!='t'){
        //$rec['ctd_id'] = @intval($base->dbgetone('SELECT MAX(ctd_id) FROM concern_type_detail')) + 1;
        $rec['created_id'] = $user_id;
        $rec['created_date'] = date('Y-m-d h:i:s');
        $sql = "SELECT ct_id,name,created_id,created_date,modified_id,modified_date FROM concern_type_detail WHERE 1=2";
        //var_dump($sql); die();
		$rs = $base->db->Execute($sql);
		$newsql = $base->db->GetInsertSQL($rs, $rec);
        //var_dump($newsql); die();
    }else{
        $sql = "DELETE FROM concern_type_detail WHERE ctd_id = $ctd_id";
        $ret = $base->dbquery($sql);
        if (!$ret)
        {
            echo "<font color=red>ERROR: $ret</font>";
            $base->db->rollbackTrans();
            $this->sub_concern_category($base);
            return;
        }else{
          $base->db->commitTrans();
          echo "<script>alert('Data Deleted.');location.replace('?mod=crm&cmd=concern_category&".MYSID."');</script>";
          return;
        }
    }
    
    //tidk usah langsung die()
	$base->kcfg['soft_error'] = true;
	$rs = $base->dbquery($newsql);
	$base->kcfg['soft_error'] = false;
		
	if($base->db->query == true)
	{
		//echo $newsql;
		$base->db->rollbackTrans();
		die('D E B U G');
	}
	
	if($base->db->debug == true)
	{
		$base->db->rollbackTrans();
		die('D E B U G');
	}
		
	//if error ...
	if ($rs == FALSE)
	{			
		$base->db->rollbackTrans();
		$this->page_msg = $base->getLang('Kesalahan sistem: ') . $base->db->errormsg();
		$this->sub_add_edit_concern_category($base);
		return;
	}
	else
	{
		$base->db->commitTrans();	
        echo "<script>alert('Data Saved.');location.replace('?mod=crm&cmd=concern_category&".MYSID."');</script>";
        return;
	}

  }/*}}}*/
  
  
   /*
     * fungsi concern_type
     * author icep@terakorp.com [260412]
     * di midifikasi dari autogen SELECT * FROM app_subautogen WHERE modname='concern_type' AND cmdname='list'
    */
    function sub_concern_type($base)/*{{{*/
  	{
		//$base->db->debug = true;
    	$tpl = $base->_get_tpl("crm.concern_type.html");
    	$tpl->defineDynamicBlock('row');
        $dp  = new dateparse;

        $url        = "?mod=crm&cmd=concern_type&".MYSID."";
        $urladd     = "?mod=crm&cmd=add_edit_concern_type&".MYSID."";
        $urledit    = "?mod=crm&cmd=add_edit_concern_type&".MYSID."";
        $urldel     = "?mod=crm&cmd=act_add_edit_concern_type&del=t&".MYSID."";
        $name       = trim($this->get_var('src_name',''));
    	
        $tpl->assign(array(
    		'TITLE'		        => $base->getLang('Concern Type'),
            'NAME'		        => $base->getLang('Name'),
            'SRC'               => $base->getLang('Cari'),
            'ADD'               => $base->getLang('Add New Concern Type'),
    		'NO'				=> $base->getLang('No.'),
            'CREATED_BY'		=> $base->getLang('Created BY'),
            'CREATED_DATE'		=> $base->getLang('Created Date'),
            'MODIFIED_BY'		=> $base->getLang('Modified By'),
            'MODIFIED_DATE'		=> $base->getLang('Modified Date'),
    		'FUNGSI'			=> $base->getLang('Fungsi'),
            'VSRCNAME'          => $this->get_var('src_name',''),
            'HREF'              => $url,
            'HREFADD'           => $urladd,
    	));
    	if($name!='')
            $addSQL = " AND LOWER(name) LIKE LOWER('%".$name."%') ";
             
        $sql = "SELECT name, 
                    (select name_real from person where pid = created_id) as create_id, created_date, 
                    (select name_real from person where pid = modified_id) as modified_id, modified_date,ct_id,
                    '<a href=\"{$urledit}&ct_id='||ct_id||'\"><img border=\"0\" src=\"images/edit_modify.gif\" title=\"edit\"></a>' 
                    || ' &nbsp; ' ||
                    '<a href=\"#\" onClick=\"if (confirm(''Delete this Type ?''))location.replace(''{$urldel}&ct_id='||ct_id||'''); \"><img border=\"0\" src=\"images/delete.gif\" title=\"delete\"></a>' 
                    as stat 
                FROM concern_type WHERE 1=1 {$addSQL} ORDER BY created_date DESC";
    	//var_dump("<pre>".$sql."</pre>");
    	
    	if(!empty($this->P))	$arr=$this->P;
    	else if(!empty($this->Q))	$arr=$this->Q;
    	foreach($arr as $k => $v){
    		if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
    	}  
    	//var_dump($add_link);	
    	$link .= $add_link;
    	global $QUERY_STRING;
    	$QUERY_STRING = $link; 
    		
    	$p = new TeraNavbar($base,'row');
    	$maxnum = 20;
    	$rs = $p->Execute($sql,$maxnum,$maxnum);
    	$l = "";
    	$links = $p->getlinks("all", "on");
    	for ($y = 0; $y < count($links); $y++)
    	{
    		$l .= $links[$y] . "&nbsp;&nbsp;";
    	}
    	$tpl->assign('PREVNEXT',$l);
    	if($rs->EOF)
    	{
    		$tpl->assign('row','tidak ada data');
    	}
    	$no = 1+$arr['row']*$maxnum;
    	
    	if($rs->EOF){
    			$tpl ->assign("row","<tr><td colspan='9'>tidak ada data</td></tr>");
    	} else {
    		while (!$rs->EOF) {
                $tpl->assignDynamic('row',array(
    				'VNO'			=> $no,
                    'VNAME'	        => $rs->fields['name'],
                    'VCREATED_BY'	=> $rs->fields['create_id'],
                    'VCREATED_DATE'	=> $dp->dbtstamp2stringlong($rs->fields['created_date']),
    				'VMODIFIED_BY'	=> $rs->fields['modified_id'],
                    'VMODIFIED_DATE'=> ($rs->fields['modified_date']!='') ? $dp->dbtstamp2stringlong($rs->fields['modified_date']) : '',//$dp->dbtstamp2stringlong($rs->fields['created_date']),
                    'VFUNGSI'		=> $rs->fields['stat'],
    			));
    			$tpl->parseConcatDynamic('row');
    			$rs->movenext();
                $no++;
    		}
    	}
    	$this->tpl = $tpl;
  	}/*}}}*/
    
   /*
   * fungsi sub_add_edit_concern_type
   * author icep@terakorp.com [260412]
   * di midifikasi dari autogen SELECT * FROM app_subautogen WHERE modname='concern_type' AND cmdname='add'
   * di midifikasi dari autogen SELECT * FROM app_subautogen WHERE modname='concern_type' AND cmdname='edit'
   */
  function sub_add_edit_concern_type ($base)/*{{{*/
  {
    $ct_id  = $this->get_var('ct_id','');
    $tpl    = $base->_get_tpl('crm.concern_type_add_edit.html');
    $url    = "?mod=crm&cmd=concern_type&".MYSID."";
    $url_act_add = "?mod=crm&cmd=act_add_edit_concern_type&".MYSID."";
    if ($ct_id!=''){
        $sql    = "SELECT ct_id, name FROM concern_type WHERE  ct_id='".$ct_id."'";
        $rs     = $base->dbQuery($sql);
    } 

    $tpl->assign(array(
		'TITLE'		    => ($ct_id!='') ? $base->getLang('Edit Concern Type') : $base->getLang('Add Concern Type'),
        'NAME'		    => $base->getLang('Name'),
        'SAVE'		    => $base->getLang('Save'),
        'CANCEL'	    => $base->getLang('Cancel'),
        'HREF'          => $url,
        'HREFADD_ACT'   => $url_act_add,
	));
    
    if(!$rs->EOF){
        $tpl->assign(array(
            'VNAME'         => $rs->fields['name'],
            'VCT_ID'       => $ct_id,    
        ));
    }
    
    $this->tpl = $tpl;

  }/*}}}*/
  
  /*
   * fungsi sub_act_add_edit_concern_type
   * author icep@terakorp.com [260412]
   * di midifikasi dari autogen SELECT * FROM app_subautogen WHERE modname='concern_type' AND cmdname='act_add'
   * di midifikasi dari autogen SELECT * FROM app_subautogen WHERE modname='concern_type' AND cmdname='act_edit'
   * di midifikasi dari autogen SELECT * FROM app_subautogen WHERE modname='concern_type' AND cmdname='del'
   */
  function sub_act_add_edit_concern_type ($base)/*{{{*/
  {
    $ct_id   = $this->get_var('ct_id');
    $name    = $this->get_var('name','');
    $user_id = $_SESSION['userdata']->pid;
    $del     = $this->get_var('del','');
    //die($del);
    $rec = $this->P;
    $rec['ct_id'] = $ct_id;
    $rec['name'] = $name;
    $rec['modified_id'] = $user_id;
    $rec['modified_date'] = date('Y-m-d h:i:s');
    
    if ($ct_id !='' && $del!='t'){
        $sql = "SELECT * FROM concern_type WHERE ct_id = $ct_id";
        //var_dump($sql); die();
		$rs = $base->db->Execute($sql);
		$newsql = $base->db->GetUpdateSQL($rs, $rec);
        //var_dump($newsql); die();
    }else if($ct_id =='' && $del!='t'){
        //$rec['ctd_id'] = @intval($base->dbgetone('SELECT MAX(ctd_id) FROM concern_type_detail')) + 1;
        $rec['created_id'] = $user_id;
        $rec['created_date'] = date('Y-m-d h:i:s');
        $sql = "SELECT name,created_id,created_date,modified_id,modified_date FROM concern_type WHERE 1=2";
        //var_dump($sql); die();
		$rs = $base->db->Execute($sql);
		$newsql = $base->db->GetInsertSQL($rs, $rec);
        //var_dump($newsql); die();
    }else{
        $sql = "DELETE FROM concern_type WHERE ct_id = $ct_id";
        $ret = $base->dbquery($sql);
        if (!$ret)
        {
            echo "<font color=red>ERROR: $ret</font>";
            $base->db->rollbackTrans();
            $this->sub_concern_type($base);
            return;
        }else{
          $base->db->commitTrans();
          echo "<script>alert('Data Deleted.');location.replace('?mod=crm&cmd=concern_type&".MYSID."');</script>";
          return;
        }
    }
    
    //tidk usah langsung die()
	$base->kcfg['soft_error'] = true;
	$rs = $base->dbquery($newsql);
	$base->kcfg['soft_error'] = false;
		
	if($base->db->query == true)
	{
		//echo $newsql;
		$base->db->rollbackTrans();
		die('D E B U G');
	}
	
	if($base->db->debug == true)
	{
		$base->db->rollbackTrans();
		die('D E B U G');
	}
		
	//if error ...
	if ($rs == FALSE)
	{			
		$base->db->rollbackTrans();
		$this->page_msg = $base->getLang('Kesalahan sistem: ') . $base->db->errormsg();
		$this->sub_add_edit_concern_type($base);
		return;
	}
	else
	{
		$base->db->commitTrans();	
        echo "<script>alert('Data Saved.');location.replace('?mod=crm&cmd=concern_type&".MYSID."');</script>";
        return;
	}

  }/*}}}*/
  
  /*
     * fungsi concern_event
     * author icep@terakorp.com [260412]
     * di midifikasi dari autogen SELECT * FROM app_subautogen WHERE modname='event' AND cmdname='list'
    */
    function sub_concern_event($base)/*{{{*/
  	{
		//$base->db->debug = true;
    	$tpl = $base->_get_tpl("crm.concern_event.html");
    	$tpl->defineDynamicBlock('row');
        $dp  = new dateparse;

        $url        = "?mod=crm&cmd=concern_event&".MYSID."";
        $urladd     = "?mod=crm&cmd=add_edit_concern_event&".MYSID."";
        $urledit    = "?mod=crm&cmd=add_edit_concern_event&".MYSID."";
        $urldel     = "?mod=crm&cmd=act_add_edit_concern_event&del=t&".MYSID."";
        $title      = trim($this->get_var('src_title',''));
        $desc       = trim($this->get_var('src_desc',''));
    	
        $tpl->assign(array(
    		'TITLE'		        => $base->getLang('Event'),
            'TITLE_EVENT'		=> $base->getLang('Title'),
            'DESCRIPTION'		=> $base->getLang('Description'),
            'START'		        => $base->getLang('Start Date'),
            'FINISH'    		=> $base->getLang('Finish Date'),
            'SRC'               => $base->getLang('Cari'),
            'ADD'               => $base->getLang('Add New Event'),
    		'NO'				=> $base->getLang('No.'),
    		'FUNGSI'			=> $base->getLang('Fungsi'),
            'VSRCTITLE'         => $this->get_var('src_title',''),
            'VSRCDESC'          => $this->get_var('src_desc',''),
            'HREF'              => $url,
            'HREFADD'           => $urladd,
    	));
        
    	if($title!='')
            $addSQL = " AND LOWER(title) LIKE LOWER('%".$title."%') ";
        if($desc!='')
            $addSQL = " AND LOWER(description) LIKE LOWER('%".$desc."%') ";
             
        $sql = "SELECT title, description, start_date, finish_date, eid,
                    '<a href=\"{$urledit}&eid='||eid||'\"><img border=\"0\" src=\"images/edit_modify.gif\" title=\"edit\"></a>' 
                    || ' &nbsp; ' ||
                    '<a href=\"#\" onClick=\"if (confirm(''Delete this Event ?''))location.replace(''{$urldel}&eid='||eid||'''); \"><img border=\"0\" src=\"images/delete.gif\" title=\"delete\"></a>' 
                    as stat 
                FROM event WHERE 1=1 {$addSQL} ORDER BY eid DESC";
    	//var_dump("<pre>".$sql."</pre>");
    	
    	if(!empty($this->P))	$arr=$this->P;
    	else if(!empty($this->Q))	$arr=$this->Q;
    	foreach($arr as $k => $v){
    		if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
    	}  
    	//var_dump($add_link);	
    	$link .= $add_link;
    	global $QUERY_STRING;
    	$QUERY_STRING = $link; 
    		
    	$p = new TeraNavbar($base,'row');
    	$maxnum = 20;
    	$rs = $p->Execute($sql,$maxnum,$maxnum);
    	$l = "";
    	$links = $p->getlinks("all", "on");
    	for ($y = 0; $y < count($links); $y++)
    	{
    		$l .= $links[$y] . "&nbsp;&nbsp;";
    	}
    	$tpl->assign('PREVNEXT',$l);
    	if($rs->EOF)
    	{
    		$tpl->assign('row','tidak ada data');
    	}
    	$no = 1+$arr['row']*$maxnum;
    	
    	if($rs->EOF){
    			$tpl ->assign("row","<tr><td colspan='6'>tidak ada data</td></tr>");
    	} else {
    		while (!$rs->EOF) {
                $tpl->assignDynamic('row',array(
    				'VNO'			=> $no,
                    'VTITLE_EVENT'	=> $rs->fields['title'],
                    'VDESCRIPTION'	=> $rs->fields['description'],
                    'VSTART'	    => $dp->iddate2isodate($rs->fields['start_date']),
    				'VFINISH'	    => $dp->iddate2isodate($rs->fields['finish_date']),
                    'VFUNGSI'		=> $rs->fields['stat'],
    			));
    			$tpl->parseConcatDynamic('row');
    			$rs->movenext();
                $no++;
    		}
    	}
    	$this->tpl = $tpl;
  	}/*}}}*/
    
   /*
   * fungsi sub_add_edit_concern_event
   * author icep@terakorp.com [260412]
   * di midifikasi dari autogen SELECT * FROM app_subautogen WHERE modname='event' AND cmdname='add'
   * di midifikasi dari autogen SELECT * FROM app_subautogen WHERE modname='event' AND cmdname='edit'
   */
  function sub_add_edit_concern_event ($base)/*{{{*/
  {
    $tpl         = $base->_get_tpl('crm.concern_event_add_edit.html');
    $url         = "?mod=crm&cmd=concern_event&".MYSID."";
    $url_act_add = "?mod=crm&cmd=act_add_edit_concern_event&".MYSID."";
    $eid         = $this->get_var('eid','');
    $title_event = $this->get_var('title_event','');
    $desc        = $this->get_var('desc','');
    $start       = $this->get_var('startdate',date('d-m-Y')); 
    $finish      = $this->get_var('finishdate',date('d-m-Y')); 
    $dp          = new dateparse;
    if ($eid!=''){
        $sql    = "SELECT eid, title, description, start_date, finish_date FROM event WHERE  eid='".$eid."'";
        $rs     = $base->dbQuery($sql);
    } 

    $tpl->assign(array(
		'TITLE'		    => ($eid!='') ? $base->getLang('Edit Event') : $base->getLang('Add Event'),
        'TITLE_EVENT'	=> $base->getLang('Title'),
        'DESCRIPTION'	=> $base->getLang('Description'),
        'START_DATE'    => $base->getlang('Start Date'),
        'FINISH_DATE'   => $base->getlang('Finish Date'),
        'SAVE'          => $base->getlang('Save'),
        'CANCEL'	    => $base->getLang('Cancel'),
        'HREF'          => $url,
        'HREFADD_ACT'   => $url_act_add,
        'VSTART'        => $start,
        'VFINISH'       => $finish,
	));
    
    if(!$rs->EOF){
        $tpl->assign(array(
            'VEID'          => $rs->fields['eid'],  
            'VTITLE_EVENT'  => $rs->fields['title'],
            'VDESCRIPTION'  => $rs->fields['description'],
            'VSTART'        => date('d-m-Y',strtotime($rs->fields['start_date'].' 00:00:00')),
            'VFINISH'       => date('d-m-Y',strtotime($rs->fields['finish_date'].' 00:00:00')),  
        ));
    }
    
    $this->tpl = $tpl;

  }/*}}}*/
  
  /*
   * fungsi sub_act_add_edit_concern_event
   * author icep@terakorp.com [260412]
   * di midifikasi dari autogen SELECT * FROM app_subautogen WHERE modname='event' AND cmdname='act_add'
   * di midifikasi dari autogen SELECT * FROM app_subautogen WHERE modname='event' AND cmdname='act_edit'
   * di midifikasi dari autogen SELECT * FROM app_subautogen WHERE modname='event' AND cmdname='del'
   */
  function sub_act_add_edit_concern_event ($base)/*{{{*/
  {
    $eid         = $this->get_var('eid');
    $title_event = $this->get_var('title_event','');
    $desc        = $this->get_var('desc','');
    $start       = $this->get_var('startdate',date('d-m-Y')); 
    $finish      = $this->get_var('finishdate',date('d-m-Y')); 
    $user_id     = $_SESSION['userdata']->pid;
    $del         = $this->get_var('del','');
    //var_dump($this->P);
    //die($del);
    $rec = $this->P;
    $rec['title']         = $title_event;
    $rec['description']   = $desc;
    $rec['start_date']    = $start;
    $rec['finish_date']   = $finish;
    $rec['modified_id']   = $user_id;
    $rec['modified_date'] = date('Y-m-d h:i:s');
    
    if ($eid !='' && $del!='t'){
        $sql = "SELECT * FROM event WHERE eid = $eid";
        //var_dump($sql); die();
		$rs = $base->db->Execute($sql);
		$newsql = $base->db->GetUpdateSQL($rs, $rec);
        //var_dump($newsql); die();
    }else if($eid =='' && $del!='t'){
        //$rec['ctd_id'] = @intval($base->dbgetone('SELECT MAX(ctd_id) FROM concern_type_detail')) + 1;
        $rec['created_id'] = $user_id;
        $rec['created_date'] = date('Y-m-d h:i:s');
        $sql = "SELECT title, description, start_date, finish_date,created_id,created_date,modified_id,modified_date FROM event WHERE 1=2";
        //var_dump($sql); die();
		$rs = $base->db->Execute($sql);
		$newsql = $base->db->GetInsertSQL($rs, $rec);
        //var_dump($newsql); die();
    }else{
        $sql = "DELETE FROM event WHERE eid = $eid";
        $ret = $base->dbquery($sql);
        if (!$ret)
        {
            echo "<font color=red>ERROR: $ret</font>";
            $base->db->rollbackTrans();
            $this->sub_concern_event($base);
            return;
        }else{
          $base->db->commitTrans();
          echo "<script>alert('Data Deleted.');location.replace('?mod=crm&cmd=concern_event&".MYSID."');</script>";
          return;
        }
    }
    
    //tidk usah langsung die()
	$base->kcfg['soft_error'] = true;
	$rs = $base->dbquery($newsql);
	$base->kcfg['soft_error'] = false;
		
	if($base->db->query == true)
	{
		//echo $newsql;
		$base->db->rollbackTrans();
		die('D E B U G');
	}
	
	if($base->db->debug == true)
	{
		$base->db->rollbackTrans();
		die('D E B U G');
	}
		
	//if error ...
	if ($rs == FALSE)
	{			
		$base->db->rollbackTrans();
		$this->page_msg = $base->getLang('Kesalahan sistem: ') . $base->db->errormsg();
		$this->sub_add_edit_concern_event($base);
		return;
	}
	else
	{
		$base->db->commitTrans();	
        echo "<script>alert('Data Saved.');location.replace('?mod=crm&cmd=concern_event&".MYSID."');</script>";
        return;
	}

  }/*}}}*/

  function sub_outbox($base){
//  	$base->db->debug =true;
	$tpl = $base->_get_tpl('crm.outbox.html');
	$telp 	= $this->get_var('telp');
	$tpl->defineDynamicBlock('row');
	if($telp !=''){
		$add =  'AND "DestinationNumber" = \''.$telp.'\'';
	}
	$sql 		= 'SELECT * FROM sentitems where 1=1 '.$add.' order by "SendingDateTime" DESC';

		$p = new TeraNavbar($base);
		$maxnum = 30;
		$rs = $p->Execute($sql,$maxnum,$base->kcfg['maxnum']);
		$l = "";
		$links = $p->getlinks("all", "on");
		// count total pages
		$tr = $p->total_records;
		$mod_tr = $tr % $maxnum;
		$sisa = ($mod_tr!=0)?1:0;
		$pages = (($tr-$mod_tr) / $maxnum) + $sisa;
		$row = $this->get_var('row');//=='' ? 1 : $this->get_var('row')+1;
		$start = ($row * $maxnum) + 1;
		
		for ($y = 0; $y < count($links); $y++)
		{
		  $l .= $links[$y] . "&nbsp;&nbsp;";
		}
		$tpl->assign('PREVNEXT',$l);
	
		if ($rs->EOF)
		{
		  $tpl->Assign('row','');
		}


	$no 	= 1;
    while(!$rs->EOF)
    {	
      $tpl->AssignDynamic('row', array(
            'VNO'			=> $no++,
            'NOTELP'		=> $rs->fields['DestinationNumber'],
            'ISI'			=> $rs->fields['TextDecoded'],
            'STATUS'		=> ($rs->fields['Status']=='SendingOKNoReport')?'Terkirim':'Gagal',
            ));

		$tpl->parseConcatDynamic('row');
		$rs->moveNext();
	    }			    
        $tpl->assign(array(
            'TELP'			=> $telp,
        ));

	$this->tpl = $tpl;	
  }

  function sub_ussd($base){

        $ussd   = $this->get_var('ussd');
        $cmd            = 'gammu --getussd *'.$ussd.'#';
        $text           = '#!/bin/bash \n';
        $text           .= " sudo ".$cmd;
        if ($ussd!=''){
        $stop = shell_exec("sudo /etc/init.d/gammu-smsd stop");
//      $exe    = shell_exec("echo '".$text."' > /var/www/teramedik/bash_sms.sh");
//      $output = shell_exec('bash /var/www/teramedik/bash_sms.sh');
        $output = shell_exec('sudo /usr/bin/gammu --getussd *'.$ussd.'#');
        }


        $tpl = $base->_get_tpl("ussd.html");
                $tpl->assign(array(
                        'STATUS' => $base->getLang('Sms'),
                        'USSD'          => $this->get_var('ussd'),
                        'OUTPUT'        => $output,
                ));
        if ($ussd!=''){
                $start = shell_exec("sudo /etc/init.d/gammu-smsd start");
        }
        $this->tpl = $tpl;

  }

  function sub_ussd_240316($base){

        $ussd   = $this->get_var('ussd');
        $cmd            = 'gammu --getussd *'.$ussd.'#';
        $text           = '#!/bin/bash \n';
        $text           .= " sudo ".$cmd;
        if ($ussd!=''){
//      $exe    = shell_exec("echo '".$text."' > /var/www/teramedik/bash_sms.sh");
//      $output = shell_exec('bash /var/www/teramedik/bash_sms.sh');
        $output = shell_exec('sudo /usr/bin/gammu --getussd *'.$ussd.'#');
        }


        $tpl = $base->_get_tpl("ussd.html");
                $tpl->assign(array(
                        'STATUS' => $base->getLang('Sms'),
                        'USSD'          => $this->get_var('ussd'),
                        'OUTPUT'        => $output,
                ));
        $this->tpl = $tpl;

  }

	function sub_crm_laporan_kontrol_pasien ($base) {
  		#$base->db->debug = false;

  		$is_excel = $this->get_var('is_excel');
		$start = $this->get_var('startdate', date('d-m-Y'));
		$end   = $this->get_var('enddate', date('d-m-Y'));

		if ($is_excel == 1) {
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=crm_laporan_kontrol_pasien.xls');
			$tpl = $base->_get_tpl('crm_laporan_kontrol_pasien_xls.html');

			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);

			$tpl->assign('STYLE.CSS' , $css);
		} else
			$tpl = $base->_get_tpl("crm_laporan_kontrol_pasien.html");

		$this->info_rs($base, $tpl);
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		$dt = $this->fill_date_options($base,$tpl);

        $sql = "SELECT get_name(a.pid) AS name, format_rm(a.pid) AS mrn, c.addr_str1 AS alamat, c.mobile_nr1 AS no_telp, b.tgl_kontrol, a.doctor_id, get_department_name(a.current_dept_nr) AS poli
                FROM regpatient a
                JOIN person c ON a.pid = c.pid
                JOIN patient_inap_resum_medis_pengkajian b ON a.regpid = b.regpid
                WHERE b.tindak_lanjut = 'kontrol' AND DATE(b.tgl_kontrol) BETWEEN '{$start}' AND '{$end}'";

        $no_rm = str_replace("-", "", $this->get_var('no_rm'));
		$sql .= ($no_rm) ? " AND a.pid = ".$no_rm : "";
		$nama = strtolower($this->get_var('nama'));

		if ($nama) {
			if (strlen($nama) < 3) {
			  die('<script language="javascript">
						alert(\''.$base->getLang('Pencarian berdasar nama minimal harus 3 huruf').'.\');
						window.location.replace(\'?mod=crm_new&cmd=crm_laporan_kontrol_pasien&'.MYSID.'\');
					</script>');
			}
		}

		$sql .= ($nama) ? " AND ((LOWER(c.name_real) LIKE '%%".$nama."%%') OR (LOWER(c.name_family) LIKE '%%".$nama."%%') OR (LOWER(a.nama_bebas) LIKE '%%".$nama."%%'))" : "";
		$sql .= " ORDER BY b.tgl_kontrol DESC";

        $p = new TeraNavbar($base,'row');
        $p->show_page_num = false; //ngga ada nomor halaman biar querynya cepat ...
        if ($is_excel == 1)
          	$rs = $base->dbQuery($sql); //ngga ada paging
        else
          	$rs = $p->Execute($sql, ($base->kcfg['maxnum']), ($base->kcfg['maxnum']));

        foreach ($this->P as $k => $v) {
			if ($k!='row')
				$add_link .= "&".$k."=".$v."&cmd=crm_laporan_kontrol_pasien";
		}

		$link = $add_link;
		global $QUERY_STRING;
		$QUERY_STRING = $link;
        $l = "";
        $links = $p->getlinks("all","on");

        if (count($links) > 0) {
          	for ($y = 0; $y < count($links); $y++)
            	$l .= $links[$y] ."&nbsp;&nbsp;";

          	$tpl->assign('PREVNEXT', $l);
        } else
          	$tpl->assign('PREVNEXT', '');

        if ($rs->EOF)
            $tpl->assign('row', '<tr><td colspan="8" align="center">Data Tidak Ditemukan</td></tr>');

        $vtotal = 0;
        $num = (@intval($this->Q['row'])) * ($base->kcfg['maxnum']);
		$i = 1;
		while (!$rs->EOF) {
		 	$tpl->assignDynamic('row', array(
				'VNO'			=> $i + $num,
				'VNAMA'			=> $rs->fields['name'],
				'VNORM'			=> $rs->fields['mrn'],
				'VALAMAT'		=> $rs->fields['alamat'],
				'VNOTLP'		=> $rs->fields['no_telp'],
				'VTGL_KONTROL'	=> date('d-m-Y', strtotime($rs->fields['tgl_kontrol'])),
				'VPOLI'			=> $rs->fields['poli'],
				'VDOK'			=> $this->_get_doctor_name($base, $rs->fields['doctor_id']),
		 	));

			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
            $i++;
		}

		$save_to_excel = '<input type="button" class="btn btn-primary" value = "Excel" onClick="window.location.replace(\'print_no_style.php?mod=crm_noheader&cmd=crm_laporan_kontrol_pasien&startdate='.$start.'&enddate='.$end.'&no_rm='.$no_rm.'&nama='.$nama.'&is_excel=1&'.MYSID.'\');"  class="buttons">';

		$tpl->assign(array(			
			'NORM'			=> $this->get_var('no_rm'),
			'NAMA'			=> $this->get_var('nama'),
			'VSTART'		=> $start,
			'VEND'			=> $end, 
			'SAVE_TO_EXCEL'	=> $save_to_excel,
			'CB_STATUS'     => $cb_status, 
			'VTYPE'			=> $type,
		));

		$this->tpl = $tpl;
  	}

	function sub_laporan_daftar_harga ($base) /*{{{*/
  	{
	    #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

	    $tpl = $base->_get_tpl('laporan_daftar_harga_crm.html');

	    $is_excel = $this->get_var('is_excel');
	    $is_print = $this->get_var('is_print');
	    if ($is_excel == 'yes') {
		    header('content-type: application/vnd.ms-excel');
	      	header('Content-Disposition: attachment; filename=laporan_daftar_harga.xls');
	      	$tpl = $base->_get_tpl('laporan_daftar_harga_prn.html');

	      	// CSS. dadan 2006-08-31
	      	$filename   = $base->kcfg['basedir']."/images/style.css";
	      	$fd         = fopen ($filename, "r");
	      	$css        = fread ($fd, filesize ($filename));
	      	fclose ($fd);

	      	$tpl->assign('STYLE.CSS', $css);

	      	$tpl->defineDynamicBlock('XLSHIDE');
	      	$tpl->assign('XLSHIDE', '');

	      	$this->no_format_money = true;
	    } elseif ($is_print == 'yes')
	      	$tpl = $base->_get_tpl('laporan_daftar_harga_prn.html');

	    $dp = New Dateparse;
	    $tpl->defineDynamicBlock(array('row1', 'row2'));

	    $curr_periode_id = $base->dbGetOne("SELECT MAX(periode_id) FROM periode_tarif WHERE periode_start <= NOW()");
		$periode_id = $this->get_var('periode_id', $curr_periode_id);
	    $did = $this->get_var('did');
	    $fgid = $this->get_var('fgid', 1);
	    $nama_tindakan = $this->get_var('nama_tindakan');
	    $ttid = $this->get_var('ttid', 1);

	    $sqlp = "SELECT periode_name || ' [Start : ' || TO_CHAR(periode_start, 'dd-Mon-yyyy hh24:mi:ss') || ']', periode_id
	    		FROM periode_tarif
	    		ORDER BY periode_start DESC";
		$rsp  = $base->dbQuery($sqlp);

	    $sqld = "/*(SELECT 'ALL' AS name_formal, '' AS did)
			UNION*/
			(SELECT '' AS name_formal, '' AS did)
                        UNION
	    		(SELECT 'PERALATAN' AS name_formal, '-3' AS did)
	    		UNION
	    		(SELECT 'KAMAR' AS name_formal, '-2' AS did)
	    		UNION
	    		(SELECT 'OK' AS name_formal, '-1' AS did)
	    		UNION
	    		(SELECT x.name_formal, x.did::VARCHAR
	    		FROM department x
                WHERE did IN (SELECT did FROM poly_tdk_sub) OR did IN (15, 16))
                ORDER BY name_formal";
		$rsd  = $base->dbQuery($sqld);

		$sqlf = "SELECT fgname, fgid FROM firm_group ORDER BY fgid";
		$rsf  = $base->dbQuery($sqlf);

		$sqlt = "SELECT ttname, ttid FROM tariff_type ORDER BY ttid";
		$rst  = $base->dbQuery($sqlt);

		$addSQL = $addSQL2 = "";
		$addsqlIsAktif = " AND bb.is_aktif = 't'";
		if ($periode_id)
			$addSQL .= " AND aa.periode_id = ".$periode_id;

		if ($did)
			$addSQL .= " AND aa.did = ".$did;

		if ($fgid)
			$addSQL .= " AND aa.fgid = ".$fgid;

		if ($nama_tindakan)
			$addSQL .= " AND LOWER(aa.tdkname) LIKE LOWER('%$nama_tindakan%')";

		if ($ttid)
			$addSQL2 = " AND e.ttid = ".$ttid;

		if($this->get_var('hcid') != "")
		{
			$addSQL .= " AND aa.hcid = ".$this->get_var('hcid');
		
			
			if($this->get_var('hcid') == '0'){

				$addsqlIsAktif = "";
			}

		}

		if($this->get_var('view') == "" && $this->get_var('is_excel') == "" && $this->get_var('is_print') == "") {
			$addSQL .= " AND 1=2";
		}

		$sql = "SELECT aa.did, aa.name_formal, bb.class_name, aa.tdkcode, aa.tdkname,
					aa.tarif, aa.tarif_bayi
				FROM (SELECT a.did, a.name_formal, e.hcid, d.tdkcode, d.tdkname,
						e.tarif_tdk AS tarif, 0 AS tarif_bayi, e.periode_id, e.fgid
					FROM department a
					INNER JOIN poly_tdk_sub b ON b.did = a.did
					INNER JOIN poly_tdk_list_sub c ON c.ptsid = b.ptsid
					INNER JOIN poly_tdk_list d ON d.ptiid = c.ptiid
					INNER JOIN poly_tdk_tarif e ON e.ptiid = d.ptiid
					WHERE d.is_del <> 't' $addSQL2

					UNION ALL

					SELECT 15 AS did, get_department_name(15) AS name_formal, c.hcid,
						TO_CHAR(a.lpid, '0000') AS tdkcode,
						COALESCE(b.lpgrname, '') || ' - ' || COALESCE(a.lpname, '') AS tdkname,
					    c.tarif, 0 AS tarif_bayi, c.periode_id, c.fgid
					FROM laboratory_param a
					INNER JOIN lab_paramgroup b ON b.lpgid = a.lpgid
					INNER JOIN laboratory_tarif c ON c.lpid = a.lpid
					WHERE a.is_test = 't' AND a.is_active = 't'

					UNION ALL

					SELECT 16 AS did, get_department_name(16) AS name_formal, c.hcid,
						TO_CHAR(a.rsid, '0000') AS tdkcode, a.jenis_periksa AS tdkname,
					    c.tarif_khusus, 0 AS tarif_bayi, c.periode_id, c.fgid
					FROM radiologi_setup a
					INNER JOIN radiologi_group b ON b.rgrid = a.rgrid
					INNER JOIN radiologi_tarif c ON c.rsid = a.rsid
					WHERE a.is_active = 't'

					UNION ALL

					SELECT -1 AS did, 'OK' AS name_formal, e.hcid,
						TO_CHAR(a.otdkid, '0000') AS tdkcode, a.tdkname,
					    ((e.cost_dr + e.sales_rs) + (e.cost_dr_ass + e.sales_rs_ass)
					    	+ (e.cost_dr_anas + e.sales_rs_anas) + (e.cost_dr_ass_anas + e.sales_rs_ass_anas)
					    	+ (e.cost_dr_res + e.sales_rs_res) + (e.cost_dr_alat + e.sales_rs_alat)
					    	+ e.tarif_kamar + (e.cost_dr1 + e.sales_rs1) + (e.cost_dr2 + e.sales_rs2)
					    	+ (e.cost_dr3 + e.sales_rs3) + (e.cost_dr4 + e.sales_rs4) + (e.cost_dr5 + e.sales_rs5)) AS tarif,
					    0 AS tarif_bayi, e.periode_id, e.fgid
					FROM or_tindakan a
					INNER JOIN or_tarif_standard e ON e.otdkid = a.otdkid
					WHERE a.is_active = 't' $addSQL2

					UNION ALL

					SELECT -2 AS did, 'KAMAR' AS name_formal, a.hcid, TO_CHAR(a.hcid, '0000') AS tdkcode,
					    a.class_name AS tdkname, b.tarif, b.tarif_bayi, b.periode_id, b.fgid
					FROM hotel_class a
					LEFT JOIN hotel_tarif b ON a.hcid = b.hcid
					WHERE a.hcid <> 0

					UNION ALL

					SELECT -3 AS did, 'PERALATAN' AS name_formal, b.hcid, TO_CHAR(a.eqid, '0000') AS tdkcode,
					    a.longname AS tdkname, b.tarif_khusus AS tarif, 0 AS tarif_bayi, b.periode_id, b.fgid
					FROM equipment a
					INNER JOIN equipment_tarif b ON b.eqid = a.eqid) aa
				INNER JOIN hotel_class bb ON bb.hcid = aa.hcid
				WHERE 1=1 $addsqlIsAktif $addSQL
				ORDER BY aa.name_formal, (CASE WHEN aa.did = -2 THEN aa.hcid END), aa.tdkname, aa.hcid";
		$rs  = $base->dbQuery($sql);

		$empty_treatment = false;
		$empty_class = false;
		while (!$rs->EOF) {
			if ($poli != $rs->fields['name_formal'])
				$tr_poli = '<tr><td colspan="5"><b>'.$rs->fields['name_formal'].'</b></td></tr>';
			else
				$tr_poli = '';

			if ($rs->fields['did'] == -2) {
				$empty_class = true;

				$tpl->assignDynamic('row2', array(
					'VNO'			=> ++$no1,
					'VKELAS'		=> $rs->fields['class_name'],
					'VTARIF'		=> $this->format_money($base, $rs->fields['tarif']),
					'VTARIF_BAYI'	=> $this->format_money($base, $rs->fields['tarif_bayi']),
				));

				$tpl->parseConcatDynamic('row2');
			} else {
				$empty_treatment = true;

				$tpl->assignDynamic('row1', array(
					'VTR_POLI'	=> $tr_poli,
					'VNO'		=> ++$no2,
					'VKODE'		=> $rs->fields['tdkcode'],
					'VTDK'		=> $rs->fields['tdkname'],
					'VKELAS'	=> $rs->fields['class_name'],
					'VTARIF'	=> $this->format_money($base, $rs->fields['tarif']),
				));

				$tpl->parseConcatDynamic('row1');
			}

			$poli = $rs->fields['name_formal'];

			$rs->MoveNext();
		}

		if (!$empty_treatment)
			$tpl->assign('row1', '<tr><td colspan="5" align="center">Data Tarif Tindakan Kosong</td></tr>');

		if (!$empty_class)
			$tpl->assign('row2', '<tr><td colspan="4" align="center">Data Tarif Kamar Kosong</td></tr>');

	    $this->_infors($base, $tpl);

	    $sql_kelas = "SELECT class_name,hcid FROM hotel_class ORDER BY hcid";
	    $rs_kelas  = $base->dbQuery($sql_kelas);
	    $combo_kelas = $rs_kelas->getMenu2('hcid',$this->get_var('hcid'),true,false,0,"class='textbox' id='hcid'");

	    $tpl->assign(array(
	      	'TITLE'     	=> $base->getLang('Daftar Tarif'),
	      	'VCOMBO_KELAS'  => $combo_kelas,
	      	'SUBTITLE1'		=> $base->getLang('Daftar Tarif Tindakan'),
	      	'SUBTITLE2'		=> $base->getLang('Daftar Tarif Kamar'),
	      	'PERIODE'		=> $base->getLang('Periode'),
	      	'CBPERIODE'		=> $rsp->getMenu2('periode_id', $periode_id, false, false, 0, 'class="textbox" id="periode_id"'),
	      	'POLI'     		=> $base->getLang('Daftar Tarif'),
	      	'CBPOLI'		=> $rsd->getMenu2('did', $did, false, false, 0, 'class="textbox" id="did"'),
	      	'GROUP'     	=> $base->getLang('Group Tarif'),
	      	'CBGROUP'		=> $rsf->getMenu2('fgid', $fgid, false, false, 0, 'class="textbox" id="fgid"'),
	      	'TDK'     		=> $base->getLang('Nama Tindakan'),
	      	'VTDK'     		=> $nama_tindakan,
	      	'TIPE'     		=> $base->getLang('Tipe Tarif'),
	      	'CBTIPE'		=> $rst->getMenu2('ttid', $ttid, false, false, 0, 'class="textbox" id="ttid"'),
	      	'KODE'			=> $base->getLang('Kode Tindakan'),
	      	'KELAS'			=> $base->getLang('Nama Kelas'),
	      	'TARIF'			=> $base->getLang('Tarif'),
	      	'TARIF_BAYI'	=> $base->getLang('Tarif Bayi Rawat Gabung'),
	      	'SID'       	=> MYSID,
	    ));

	    $this->tpl = $tpl;
  	} /*}}}*/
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
