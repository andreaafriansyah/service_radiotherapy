<?php
loadClass('navbar.teranavbar');
loadClass('dateparse');
loadClass('modules.report'); //add cv 090516
class jkp_rawat_inap extends dash_
{
	var $tpl      = "";
	var $modname  = "jkp_rawat_inap";
	var $namabulan = array(
	'01' => 'Jan',
	'02' => 'Feb',
	'03' => 'Mar',
	'04' => 'Apr',
	'05' => 'Mei',
	'06' => 'Jun',
	'07' => 'Jul',
	'08' => 'Ags',
	'09' => 'Sep',
	'10' => 'Okt',
	'11' => 'Nov',
	'12' => 'Des',
	);
	  //berapa lama sql query di cache dlm detik
  var $second_cached = 86400;
  var $myvalue = array();
  
	function jkp_rawat_inap(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("jkp_rawat_inap Obat: base class not loaded");
		//run parent's constructor
		$this->Modules();
		if (method_exists($this,"sub_$submenu"))
		{
		  $func = "sub_$submenu";
		  $this->$func($base);
		}
		else htmldie("jkp_rawat_inap Obat: no submenu '$submenu' function");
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
        else return $this->sub_jkp_rawat_inap($base);
    }/*}}}*/

	function sub_jkp_rawat_inap_old090516($base)/*{{{*/
    {
        $maintpl = $base->_get_tpl('dash_widget.html');
		$tpl = $base->_get_tpl('dash_jkp_ranap.html');
		$dp = new DateParse();
		$m1 = $this->get_var('m1',date('m'));
		$m2 = $this->get_var('m2',date('m'));
    	$y  = $this->get_var('y',date('Y'));
		$hcid = $this->get_var('hcid',5); //def kelas 1
		$bulan1 = "<select id=\"m1\" name=\"m1\" class=\"textbox\">\r\n".$dp->get_combo_option_month_long($m1)."</select>";
		//$bulan2 = "<select id=\"m2\" name=\"m2\" class=\"textbox\">\r\n".$dp->get_combo_option_month_long($m2)."</select>";
   		$tahun  = "<select id=\"y\" name=\"y\" class=\"textbox\">\r\n".$dp->get_combo_option_year($y,$y-3,$y)."</select>";
		
		$sql_cb = "select hc.class_name, hc.hcid
				   from hotel_class hc 
				   where hc.is_delete is not true
				   order by hc.class_name";
		$rs_cb = $base->dbquery($sql_cb);
		$kelas = $rs_cb->getmenu2('hcid',$hcid,false,false,0,'class="textbox" id="hcid"');
		
		$tpl->assign(array(
		'title'		 => 'Jumlah Kunjungan Pasien - Rawat Inap',
		'vbulan1'	 => $bulan1,
		'vtahun'	 => $tahun,
		'vkelas'	 => $kelas,
		'm1'		 => $m1,
		'y'			 => $y,
		'hcid'		 => $hcid,
		));
		$this->tpl = $tpl;

    $maintpl->assign(array(
        'top' => '',
        'low'=>  '',
      ));

      $maintpl->Assign('mid',$tpl,'template');
      $maintpl->echoParsedPage();exit;
	}/*}}}*/
    
    /**
     * function sub_jkp_rawat_inap
     * by cv 09052016
     * versi khusus YAP, dibuat seperti rajal
    */
    function sub_jkp_rawat_inap($base)/*{{{*/
    {
        $tpl = $base->_get_tpl('dash_jkp_ranap_new.html');
        
        $dp = new DateParse();
		$m1 = $this->get_var('m1',date('m'));
		$m2 = $this->get_var('m2',date('m'));
    	$y  = $this->get_var('y',date('Y'));
        $hcid = $this->get_var('hcid',-1); //def all
		$bulan1 = "<select id=\"m1\" name=\"m1\" class=\"textbox\">\r\n".$dp->get_combo_option_month_long($m1)."</select>";
		$bulan2 = "<select id=\"m2\" name=\"m2\" class=\"textbox\">\r\n".$dp->get_combo_option_month_long($m2)."</select>";
   		$tahun  = "<select id=\"y\" name=\"y\" class=\"textbox\">\r\n".$dp->get_combo_option_year($y,$y-3,$y)."</select>";
	       	
        $sql_cb = "SELECT '[ALL]', -1 UNION ALL
                   (SELECT hc.class_name, hc.hcid
                    FROM hotel_class hc 
				    WHERE hc.is_delete is not true AND hc.hcid <> 0
				    ORDER BY hc.hcid)";
		$rs_cb = $base->dbquery($sql_cb);
		$kelas = $rs_cb->getmenu2('hcid',$hcid,false,false,0,'class="textbox" id="hcid"');
        
		$tpl->assign(array(
    		'title'		 => 'Data Kunjungan Pasien - Rawat Inap',
    		'vbulan1'	 => $bulan1,
    		'vbulan2'	 => $bulan2,
    		'vtahun'	 => $tahun,
    		'm1'		 => $m1,
    		'm2'		 => $m2,
    		'y'			 => $y,
    		'poli'		 => '',
            'vkelas'	 => $kelas,
            'hcid'		 => $hcid,
		));
		$this->tpl = $tpl;
	}/*}}}*/
    
    
    /**
     * function sub_generate_chart1
     * by cv 09052016
     * generate chart1
    */
    function sub_generate_chart1($base)/*{{{*/
	{
        $m1 = $this->get_var('m1');
        $m2 = $this->get_var('m2');
        $y = $this->get_var('y');
        $hcid = $this->get_var('hcid');
        $xml_chart1 = str_replace("\\", "", $this->_getjkp_ranap($base,$m1,$m2,$y,$hcid));
        $dtJSON[] = array('status'=>'1');
        $dtJSON[] = array(
            'chart1' => $xml_chart1,
        );
        die(json_encode($dtJSON));
	}/*}}}*/
        
    /**
     * function sub_generate_chart2
     * by cv 09052016
     * generate chart2
    */
    function sub_generate_chart2($base)/*{{{*/
	{
        $m1 = $this->get_var('m1');
        $m2 = $this->get_var('m2');
        $y = $this->get_var('y');
        $hcid = $this->get_var('hcid');
        $xml_chart2 = str_replace("\\", "", $this->_getjkp_ranap_kelas($base,$m1,$m2,$y,$hcid));
        $dtJSON[] = array('status'=>'1');
        $dtJSON[] = array(
            'chart2' => $xml_chart2,
        );
        die(json_encode($dtJSON));
	}/*}}}*/
        
    /**
     * function sub_generate_chart3
     * by cv 09052016
     * generate chart3
    */
    function sub_generate_chart3($base)/*{{{*/
	{
		$m1 = $this->get_var('m1');
		$m2 = $this->get_var('m2');
		$y = $this->get_var('y');
		$hcid = $this->get_var('hcid');
		$xml_chart3 = str_replace("\\", "", $this->_getjkp_ranap_dokter($base,$m1,$m2,$y,$hcid));
		$dtJSON[] = array('status'=>'1');
        $dtJSON[] = array(
		  'chart3' => $xml_chart3,
		);
        die(json_encode($dtJSON));
	}/*}}}*/
    
    /**
     * function sub_generate_chart4
     * by cv 09052016
     * generate chart4
    */
    function sub_generate_chart4($base)/*{{{*/
	{
		$m1 = $this->get_var('m1');
		$m2 = $this->get_var('m2');
		$y = $this->get_var('y');
		$hcid = $this->get_var('hcid');
		$xml_chart4 = str_replace("\\", "", $this->_getjkp_ranap_barulama($base,$m1,$m2,$y,$hcid));
		$dtJSON[] = array('status'=>'1');
        $dtJSON[] = array(
		  'chart4' => $xml_chart4,
		);
        die(json_encode($dtJSON));
	}/*}}}*/
    
    
    /**
     * function sub_generate_grafik_barber_johnson
     * by cv 11052016
     * generate generate_grafik_barber_johnson
    */
    function sub_generate_grafik_barber_johnson($base)/*{{{*/
	{
		$m1 = $this->get_var('m1');
		$m2 = $this->get_var('m2');
		$y = $this->get_var('y');
		$hcid = $this->get_var('hcid');
		
        $data_BGJ = $this->_get_barber_johnson($base,$m1,$m2,$y,$hcid);
        
        if($data_BGJ['status']=='0'){
            $dtJSON[] = array('status'=>'0');
        }else{
            $dtJSON[] = array('status'=>'1');
            $dtJSON[] = array(
                'bor' => $data_BGJ['bor'],
                'los' => $data_BGJ['los'],
                'toi' => $data_BGJ['toi'],
                'bto' => $data_BGJ['bto'],
            );
        }
		
        die(json_encode($dtJSON));
	}/*}}}*/
    
    /**
     * function _get_barber_johnson
     * by cv 11052016
     * get data bor, los, bto, toi untuk grafik_barber_johnson
     * hasi bor, los, bto, toi, harus sama dengan fungsi sub_lap_rekap_bulan di report.inc.php dan sub_barberjohnson_new di graph_report.inc.php jadi rumusnya juga harus sama yah
    */ 
    function _get_barber_johnson($base,$m1,$m2,$y,$hcid)/*{{{*/
    { 
        $y1 = $y2 = $y;
        $ed=(($m2==date("m"))&&($y2==date("Y")))?date("d"):date("t", mktime (0,0,0,$m2,1,$y2));
		
        if ($m1>$m2)
		{
			//return array('msk'=>intval($mskk),'pin'=>intval($msk[1]));
            return array('status'=>'0','bor'=>'','los'=>'','toi'=>'','bto'=>'');
		}
        
        $jml_hari = date('t',mktime (0,0,0,$m1,1,$y1));
        
        $tgl_akhir = date('t',mktime (0,0,0,$m2,1,$y2));//echo $lastday."<br/>";    
        $start= date('Y-m-d',mktime (0,0,0,$m1,1,$y1));
        $end= date('Y-m-d',mktime (0,0,0,$m2,$tgl_akhir,$y2));
        
        if($hcid>0)
            $filter_hcid = "AND a.hcid=".$hcid;

		$sql="SELECT a.hcid,a.class_name,
								-- (                                   
								-- 	SELECT COUNT(c.hbid) 
								-- 	FROM hotel_bed c,hotel_room d 
								-- 	WHERE c.hrid=d.hrid 
								-- 	AND d.hcid=a.hcid 
								-- 	AND c.is_del='f' and c.status='1'
								-- ) AS jml_bed
                    COALESCE(fn_total_bed(a.hcid, NUll, $m2, $y2), 0) AS jml_bed
				  FROM hotel_class a
				  WHERE --a.hcid NOT IN (0,8) AND
						a.hcid IN (SELECT DISTINCT aa.hcid FROM hotel_class aa, hotel_room bb, hotel_bed cc
									WHERE aa.hcid=bb.hcid AND bb.hrid=cc.hrid 
									ORDER BY aa.hcid) AND a.hcid <> 61 AND
						a.is_temp_closed = 'f' 
                        ".$filter_hcid."
				  ORDER BY a.hcid";
							
		$rs = $base->dbquery($sql);
        
        $i=$jml_hari;

        $totLOS     = 0;
        $totTOI     = 0;
        $totBOR     = 0;
        $totBTO     = 0;
        $totNDR     = 0;
        $totGDR     = 0;

		loadClass('modules.report');
		$bs        = new report($base);
		while(!$rs->EOF)
        { 
            $p_masuk    = $bs->_patient_masuk_class_room($base,$rs->fields['hcid'],NULL,$start,$end);
            $p_keluar   = $bs->_patient_keluar($base,$rs->fields['hcid'],$start,$end);// di lap sensus_harian_bulan yang di pake ini, jadi biar sama, cek aja lagi, pokonya harus sama
            /*$lamadirawat = "SELECT sum(lamarawat)+0 AS jml_lamadirawat 
									FROM(
										SELECT
											(CASE WHEN (SELECT COUNT(regpid) FROM v_pbu_class x WHERE x.regpid=a.regpid)>1  THEN 0 ELSE date(exit_date) - date(start_date) END) AS lamarawat
										FROM v_pbu_class a
										WHERE a.hcid = '".$rs->fields['hcid']."' AND date (a.exit_date) >= '$start' AND date(a.start_date) <= '$end'        
									) AS a";

            $lama_dirawat = $base->dbGetOne($lamadirawat)+0;*/
            $lastday = date('t',mktime (0,0,0,$m2,1,$y2));

            $hp_dan_ld = $bs->_hari_perawatan_pasien($base, $rs->fields['hcid'], '', '', $start, $end);
            $lama_dirawat = $hp_dan_ld['ld'];
            $allpasienhari_rawat = $hp_dan_ld['hp'];
            
            #$allpasienhari_rawat = 0;
            $alltot_ps_sebelum   = 0;
            for($i=1;$i<=$lastday;$i++)
            {
                $now=date('Y-m-d H:i:s');
                $day= date('Y-m-d H:i:s',mktime (0,0,0,$m1,$i,$y1));
                $nextday=date('Y-m-d H:i:s',mktime (0,0,0,$m1,$i+1,$y1));
                
                if($day > $now)
                {
                    $p_awalx    =0;
                    $p_masukx   = 0;
                    $P_keluarx  = 0;
                    $totpasmas  = 0;
                    $totpaskel  = 0;
                    $tothari_rawat   = 0;
                    $tot_ps_sebelum = 0;
                }else{
                    $p_awalx          = $bs->_patient_sebelum($base,$rs->fields['hcid'],$day);
                    $p_masukx         = $bs->_patient_masuk($base,$rs->fields['hcid'],$day,$day);
                    $p_keluarx        = $bs->_patient_keluar($base,$rs->fields['hcid'],$day,$day);
                    $totpasmas        = $p_masukx['pin']+$p_masukx['msk'];  
                    $totpaskel        = $p_keluarx[hdp] + $p_keluarx[mtk2] + $p_keluarx[mtl2] + $p_keluarx[dpin];
                    $tothari_rawat    = ($p_awalx+$totpasmas) - $totpaskel; // (jml pasien awal + jml pasien masuk + jml pasien pindahan) - (ps keluar hidup + ps keluar mati < 24 + ps keluar mati > 24 + ps keluar dipindahkan)
                    $tot_ps_sebelum   = $p_awalx;
                }
              
                #$allpasienhari_rawat    += $tothari_rawat;
                $alltot_ps_sebelum      += $tot_ps_sebelum;
        
           }
            $jml_p_sebelum_bln      = $bs->_patient_sebelum($base,$rs->fields['hcid'],$start);//pasien awal atau sebelum itu di lihat dari jml pasien pada tanggal terakhir di bulan kemarin
            #$allpasienhari_rawat    = ($jml_p_sebelum_bln + $p_masuk['msk'] + $p_masuk['pin']) - ($p_keluar[hdp] + $p_keluar[mtk2] + $p_keluar[mtl2] + $p_keluar[dpin] + $p_keluar[rujuk]);
            /*$allpasienhari_rawat    = $base->dbGetOne("SELECT SUM(jml) as total
                                                        FROM (
                                                        SELECT regpid,
                                                               hcid,
                                                               date (start_date) as masuk,
                                                               date (exit_date) as keluar,
                                                               
                                                               (CASE WHEN date (exit_date) = date (start_date) THEN 0 ELSE date (exit_date) - date (start_date)+1 END) AS jml
                                                        FROM v_pbu_class
                                                        where
                                                              date (exit_date) between date ('".$start."') AND date ('".$end."') and
                                                               hcid = '".$rs->fields['hcid']."'
                                                        ) AS XXX");*/
            
            $jml_bed = $rs->fields['jml_bed'];;
            $jml_p_keluar = $p_keluar['hdp']+$p_keluar['mtk2']+$p_keluar['mtl2'] + $p_keluar[rujuk];
            $jml_p_keluar_hm = $p_keluar['hdp']+$p_keluar['mtk2']+$p_keluar['mtl2']+$p_keluar['dpin'] + $p_keluar[rujuk];

            $dinten     = $jml_bed * $jml_hari;
            #$bor        = ($allpasienhari_rawat)?($lama_dirawat / $dinten ) * 100 :0;
            $bor        = ($dinten) ? ($allpasienhari_rawat / $dinten ) * 100 :0;

            $los        = ($jml_p_keluar_hm !=0)? $lama_dirawat / $jml_p_keluar_hm : 0;
            $a          = ($jml_bed * $jml_hari) - $allpasienhari_rawat;
            $b          = $jml_p_keluar_hm; //$p_keluar['hdp']+$p_keluar['mtk2']+$p_keluar['mtl2'];
            $toi        = ($b!=0)?$a/$b:0;
            
            $prwthdpmt      = $jml_p_keluar_hm+$p_masuk['msk']+$jml_p_sebelum_bln;
            $bto            =  ($jml_p_keluar_hm!=0)?$jml_p_keluar_hm / $jml_bed:0;
            $ndr            = ($p_keluar['mtl2'] !=0)?($p_keluar['mtl2'] / $jml_p_keluar_hm) * 1000:0;
            $gdr            = ($p_keluar['mtl2']+$p_keluar['mtk2'] !=0)?(($p_keluar['mtl2']+$p_keluar['mtk2']) / $jml_p_keluar_hm) * 1000:0;

            $tot_dinten += $dinten;
                        
            //icep
            $VT_JTT     += round($jml_bed,2);
            $VT_JPS     += round( $jml_p_sebelum_bln,2);
            $VT_JPM     += round($p_masuk['msk'],2);
            $VT_JPP     += round($p_masuk['pin'],2);
            $VT_JP      += round($p_masuk['msk']+$p_masuk['pin']+$jml_p_sebelum_bln,2);
            $VT_PKPIN   += round($p_keluar['dpin'],2);
            $VT_PKH     += round($p_keluar['hdp'],2);
            $VT_KMK24   += round($p_keluar['mtk2'],2);
            $VT_KML24   += round($p_keluar['mtl2'],2);
            $VT_JMLK    += round($jml_p_keluar,2);
            $VT_LR      += round($lama_dirawat,2);;
            $VT_HR      += round($allpasienhari_rawat,2);
            $VT_PKRUJUK += round($p_keluar['rujuk']);
            
            $TOTjml_bed             += $jml_bed;
            $TOTjml_p_sebelum_bln   += $jml_p_sebelum_bln;
            $TOTallpasienlmrwt      += $allpasienhari_rawat;
            $TOTjml_p_keluar_hm     += $jml_p_keluar_hm;
            $TOTlama_dirawat        += $lama_dirawat;
            $TOTp_keluar_mtl2       += $p_keluar['mtl2'];
            $TOTp_keluar_mtk2       += $p_keluar['mtk2'];

			$rs->MoveNext();
        }
		
        #$totBOR        = ($TOTallpasienlmrwt)?($TOTallpasienlmrwt / ($TOTjml_bed * $jml_hari )) * 100 :0;
        $totBOR        = ($tot_dinten) ? ($TOTallpasienlmrwt / $tot_dinten) * 100 : 0;
        $totLOS        = ($TOTjml_p_keluar_hm > 0) ? $TOTlama_dirawat / $TOTjml_p_keluar_hm : 0;
        $TOTa          = ($TOTjml_bed * $jml_hari) - $TOTallpasienlmrwt;
        $TOTb          = $TOTjml_p_keluar_hm;
        $totTOI        = ($TOTb!=0)?$TOTa/$TOTb:0;
        $totBTO            =  ($TOTjml_p_keluar_hm!=0)?$TOTjml_p_keluar_hm / $TOTjml_bed:0;
        $totNDR            = ($TOTp_keluar_mtl2 !=0)?($TOTp_keluar_mtl2 / $TOTjml_p_keluar_hm) * 1000:0;
        $totPas_mati = $TOTp_keluar_mtl2 + $TOTp_keluar_mtk2;
        $totGDR            = ($totPas_mati !=0)?($totPas_mati / $TOTjml_p_keluar_hm) * 1000:0;
        
        return array('status'=>'1','bor'=>round($totBOR,2),'los'=>round($totLOS,2),'toi'=>round($totTOI,2),'bto'=>round($totBTO,2));
        
    }/*}}}*/

    /**
        * function _getjkp_ranap
        * by cv 09052016
        * hitung jumlah kunjungan pasien ranap (pasien masuk)
    */
    function _getjkp_ranap ($base, $m1, $m2, $y, $hcid) /*{{{*/
	{
        //$base->db->debug = true;

        $bs = new report($base);
        $ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");
        $end = date('t', mktime (0, 0, 0, $m2, 1, $y));

        if ($hcid == '')
            $hcid = -1;

        if ($hcid <> -1) {
			$sql = "SELECT COUNT(CASE WHEN e.ifirm_id IN ($ifirm_bpjs) THEN 1 ELSE NULL END) AS jmlmsk_bpjs,
                        COUNT(CASE WHEN e.ifirm_id IS NULL THEN 1 ELSE NULL END) AS jmlmsk_umum,
                        COUNT(CASE WHEN e.ifirm_id NOT IN ($ifirm_bpjs) THEN 1 ELSE NULL END) AS jmlmsk_asu,
                        TO_CHAR(e.reg_date, 'MM') AS bln
                    FROM person a
                    JOIN regpatient e ON e.pid = a.pid
                    LEFT JOIN insurance_firm b ON e.ifirm_id = b.ifirm_id
                    LEFT JOIN vhotel_allbed c ON e.current_bed_nr = c.hbid
                    LEFT JOIN v_pbu_class_hrid d ON e.regpid = d.regpid AND e.reg_date = d.start_date
                    WHERE e.is_inpatient = 't'
                        AND (CASE WHEN d.pbuid IS NULL THEN
                            DATE(e.reg_date) BETWEEN '$y-$m1-1' AND '$y-$m2-$end'
                        ELSE 
                            DATE(d.start_date) BETWEEN '$y-$m1-1' AND '$y-$m2-$end'
                        END)
                        AND (CASE WHEN d.pbuid IS NULL THEN c.hcid = $hcid ELSE d.hcid = $hcid END)
                    GROUP BY TO_CHAR(e.reg_date, 'MM')";
		} else {
			$sql = "SELECT COUNT(CASE WHEN e.ifirm_id IN ($ifirm_bpjs) THEN 1 ELSE NULL END) AS jmlmsk_bpjs,
                        COUNT(CASE WHEN e.ifirm_id IS NULL THEN 1 ELSE NULL END) AS jmlmsk_umum,
                        COUNT(CASE WHEN e.ifirm_id NOT IN ($ifirm_bpjs) THEN 1 ELSE NULL END) AS jmlmsk_asu,
                        TO_CHAR(e.reg_date, 'MM') AS bln
                    FROM person a
                    JOIN regpatient e ON e.pid = a.pid
                    LEFT JOIN insurance_firm b ON e.ifirm_id = b.ifirm_id
                    LEFT JOIN vhotel_allbed c ON e.current_bed_nr = c.hbid
                    LEFT JOIN v_pbu_class_hrid d ON e.regpid = d.regpid AND e.reg_date = d.start_date
                    WHERE e.is_inpatient = 't'
                        AND (CASE WHEN d.pbuid IS NULL THEN
                            DATE(e.reg_date) BETWEEN '$y-$m1-1' AND '$y-$m2-$end'
                        ELSE 
                            DATE(d.start_date) BETWEEN '$y-$m1-1' AND '$y-$m2-$end'
                        END)
                    GROUP BY TO_CHAR(e.reg_date, 'MM')";
		}

		$rs = @$base->db->CacheExecute($this->second_cached, $sql);
		$arr = array();

		if (!$rs->EOF) while (!$rs->EOF) {
			$arr['jmlmsk_bpjs'][$rs->fields['bln']] = $rs->fields['jmlmsk_bpjs'];
			$arr['jmlmsk_umum'][$rs->fields['bln']] = $rs->fields['jmlmsk_umum'];
			$arr['jmlmsk_asu'][$rs->fields['bln']] = $rs->fields['jmlmsk_asu'];

			$rs->MoveNext();
		}

        $rangewaktu = $this->_getRangewaktu($base, $m1, $m2, $y);
        $strXML = "<chart caption='Jumlah kunjungan pasien (pasien masuk)' subcaption='".$rangewaktu."' yAxisName='Jml Pasien' showValues='1' numberPrefix='' formatNumber='1' decimals='0' formatNumberScale='0' exportEnabled='1' >";
        $strXML .= "\n<categories>";

		for ($i = $m1; $i <= $m2; $i++) {
            $bulan = str_pad($i, 2, "0", STR_PAD_LEFT);
        	$tgls  = $bulan." ".$y;
			$strXML .= "<category label='".$this->namabulan[$bulan]."' />";
        }

		$strXML .= "</categories>\n";

		foreach ($arr as $k => $v) {
            switch ($k) {
                case 'jmlmsk_bpjs' : $seriesname = 'BPJS'; break;
                case 'jmlmsk_umum' : $seriesname = 'Umum'; break;
                case 'jmlmsk_asu' : $seriesname = 'Asuransi'; break;
            }

            $strXML .= "<dataset seriesname='{$seriesname}' link=\\\"JavaScript:view_bulan(".$i.",".$y.");\\\">";

            for ($i = $m1; $i <= $m2; $i++) {
                $bulan = str_pad($i, 2, "0", STR_PAD_LEFT);

                if ($arr[$k][$bulan] == "")
                    $arr[$k][$bulan] = 0;

                $strXML .= "<set value='".$arr[$k][$bulan]."' link=\\\"JavaScript:view_bulan(".$i.",".$y.");\\\"/>";
            }

            $strXML .= "</dataset>\n";
        }

        $strXML .= "</chart>";

        return $strXML;
    } /*}}}*/

    function _getjkp_ranap_old($base,$m1,$m2,$y,$hcid)/*{{{*/
	{
        $bs      = new report($base);
        //$company = $base->dbGetOne('SELECT data FROM configs WHERE confname = \'company_name_sort\'');
        
        if($hcid=='')$hcid = -1;
        
        $rangewaktu = $this->_getRangewaktu($base, $m1, $m2, $y);
        $strXML = "<chart caption='Jumlah kunjungan pasien (pasien masuk)' subcaption='".$rangewaktu."' yAxisName='Jml Pasien' formatNumberScale='0' exportEnabled='1' >";
        for($i=$m1;$i<=$m2;$i++)
        {
        	$start = date('Y-m-d',mktime (0,0,0,$i,1,$y));
            $tgl_akhir = date('t',mktime (0,0,0,$i,1,$y));
            $end = date('Y-m-d',mktime (0,0,0,$i,$tgl_akhir,$y));
            $p_masuk  = $bs->_patient_masuk($base,$hcid,$start,$end);//ngambil dari report.inc.php biar sama dg laporan BOR (lap_rekap_bulan)
        
            $bulan = str_pad($i, 2, "0", STR_PAD_LEFT);
        	$tgls  = $bulan." ".$y;
        	$strXML .= "<set label='".$this->namabulan[$bulan]."' value='".$p_masuk['msk']."' link=\\\"JavaScript:view_bulan(".$i.",".$y.");\\\" />";
        }
        $strXML .= "</chart>";
        return $strXML;
    }/*}}}*/
     
    
    /**
     * function _getjkp_ranap_kelas
     * by cv 09052016
     * hitung jumlah kunjungan pasien ranap (pasien masuk) per kelas
    */
    function _getjkp_ranap_kelas($base,$m1,$m2,$y,$hcid)/*{{{*/
	{
        //$base->db->debug = true;

        $bs      = new report($base);
        if($hcid!='' && $hcid != -1)
            $addSQL = " AND hc.hcid=".$hcid;
        
        $strSQL = "
                SELECT hc.class_name, hc.hcid
                FROM hotel_class hc 
				WHERE hc.is_delete is not true AND hc.hcid <> 0
                    ".$addSQL."
				ORDER BY hc.hcid
                ";
        $rs = $base->dbquery($strSQL);
        
        $rangewaktu = $this->_getRangewaktu($base, $m1, $m2, $y);
		//showLegend='1'
		$strXML = "<chart caption='Perbandingan kunjungan per kelas' subcaption='".$rangewaktu." ' formatNumberScale='0' manageLabelOverflow='1' useEllipsesWhenOverflow='1' exportEnabled='1'>";
	    if ($rs) {
			while (!$rs->EOF) {
			    $start = date('Y-m-d',mktime (0,0,0,$m1,1,$y));
                $tgl_akhir = date('t',mktime (0,0,0,$m2,1,$y));
                $end = date('Y-m-d',mktime (0,0,0,$m2,$tgl_akhir,$y));
               // $p_masuk  = $bs->_patient_masuk_class_room($base,$rs->fields['hcid'],NULL,$start,$end);//ngambil dari report.inc.php biar sama dg laporan BOR (lap_rekap_bulan)
                $p_masuk  = $bs->_patient_masuk($base,$rs->fields['hcid'],$start,$end);//ngambil dari report.inc.php biar sama dg laporan BOR (lap_rekap_bulan)
				$strXML .= "<set label='".$rs->fields['class_name']."' value='".$p_masuk['msk']."' link=\\\"JavaScript:view_kelas(".$m1.",".$m2.",".$y.",".$rs->fields['hcid'].");\\\" />";
				$rs->moveNext();
			}
		}
		$strXML .= "</chart>";
		return $strXML;
    }/*}}}*/
    
    
    /**
     * function _getjkp_ranap_dokter
     * by cv 09052016
     * hitung jumlah kunjungan pasien ranap dokter top 10
    */
    function _getjkp_ranap_dokter($base,$m1,$m2,$y,$hcid)/*{{{*/
	{        
	    if($hcid=='')$hcid = -1;
        
        if($hcid<>-1){
            $add_filter = " AND d.hcid='".$hcid."' ";
        }else{
            $add_filter = "";
        }
        
        $namakelas = ($hcid>0)? $base->dbGetOne("SELECT class_name FROM hotel_class WHERE hcid=".$hcid) : "";
                
        $strSQL = "SELECT e.doctor_id, (CASE WHEN e.doctor_id = 0 OR  e.doctor_id IS NULL THEN 'Tanpa Doctor' ELSE TRIM(ee.name_real) END) AS nama_dokter, COUNT(e.doctor_id) AS jum_pasien
                    FROM v_rekap_rain a 
                    LEFT JOIN hotel_bed b ON (b.hbid = a.current_bed_nr)
                    INNER JOIN hotel_room c ON (b.hrid = c.hrid)
                    INNER JOIN hotel_class d ON (d.hcid = c.hcid)
                    INNER JOIN regpatient e ON (a.regpid = e.regpid) 
                    LEFT JOIN (SELECT pid,name_real FROM person) ee ON ee.pid=e.doctor_id 
                    WHERE 
                        date_part('MONTH', a.reg_date) >= $m1  
					    AND date_part('MONTH', a.reg_date) <= $m2  
					    AND date_part('YEAR', a.reg_date) = $y 
                        AND a.reg_date IS NOT NULL ".$add_filter."
                    GROUP BY e.doctor_id, ee.name_real 
                    ORDER BY COUNT(e.doctor_id) DESC LIMIT 10";
		$rs = $base->dbquery($strSQL);
		$rangewaktu = $this->_getRangewaktu($base, $m1, $m2,$y);
		
		$xmlHEAD = "<chart caption='10 dokter dengan kunjungan terbesar' subcaption='".$namakelas."    ".$rangewaktu."' bgColor='FFFFFF' showBorder='0' showValues='0' decimals='0' formatNumberScale='0' exportEnabled='1'>";
		if ($rs) {
			while (!$rs->EOF) {
				$xmlSet  .= "<set label='".str_replace(",","",str_replace(".","",str_replace("'","",$rs->fields['nama_dokter'])))."' value='".$rs->fields['jum_pasien']."' />";
				$rs->moveNext();
			}
		}
		$xmlFOOT = "</chart>";
		$strXML = $xmlHEAD.$xmlSet.$xmlFOOT;
		return $strXML;
	}/*}}}*/
    
    
    /**
     * function _getjkp_ranap_barulama
     * by cv 09052016
     * hitung jumlah kunjungan pasien ranap baru lama
    */
    function _getjkp_ranap_barulama($base,$m1,$m2,$y,$hcid)/*{{{*/
	{        
        $bs      = new report($base);
        if($hcid=='')$hcid = -1;
        
        $namakelas = ($hcid>0)? $base->dbGetOne("SELECT class_name FROM hotel_class WHERE hcid=".$hcid) : "";
        
		$rangewaktu = $this->_getRangewaktu($base, $m1, $m2,$y);
		$xmlHEAD = "<chart caption='Perbandingan kunjungan pasien baru/lama' subcaption='".$namakelas."    ".$rangewaktu." ' formatNumberScale='0' xAxisName='Bulan' yAxisName='Jml Pasien' exportEnabled='1' >";
		$xmlCAT  = "<categories>";
		$xmlJPB  = "<dataset seriesName='Pasien Baru'>";
		$xmlJPL  = "<dataset seriesName='Pasien Lama'>";
		for($i=$m1;$i<=$m2;$i++)
		{
			$start = date('Y-m-d',mktime (0,0,0,$i,1,$y));
            $tgl_akhir = date('t',mktime (0,0,0,$i,1,$y));
            $end = date('Y-m-d',mktime (0,0,0,$i,$tgl_akhir,$y));
            $p_masuk  = $bs->_patient_masuk_class_room($base,$hcid,NULL,$start,$end);//ngambil dari report.inc.php biar sama dg laporan BOR (lap_rekap_bulan)
            
            $bulan = str_pad($i, 2, "0", STR_PAD_LEFT);
			$tgls  = $bulan." ".$y;
			$xmlCAT .= "<category label='".$this->namabulan[$bulan]."' />";
			$xmlJPB  .= "<set value='".$p_masuk['baru']."' />";
			$xmlJPL  .= "<set value='".$p_masuk['lama']."' />";
			
		}
		$xmlCAT  .= "</categories>";
		$xmlJPB  .= "</dataset>";
		$xmlJPL  .= "</dataset>";
		$xmlFOOT = "</chart>";
		$strXML = $xmlHEAD.$xmlCAT.$xmlJPB.$xmlJPL.$xmlFOOT;
		return $strXML;
	}/*}}}*/
    
	
	function sub_cariborlostoi($base)/*{{{*/
	{
		$m1 = $this->get_var('m1',date("m"));
		$m2 = $this->get_var('m2',date("m"));
		$y  = $this->get_var('y',date("Y"));
		$hcid = $this->get_var('hcid',5);
		
		$dt = new dateparse;
    	$ed=(($m2==date("m"))&&($y==date("Y")))?date("d"):date("t", mktime (0,0,0,$m2,1,$y));
		
    	$tgla=date ("z", mktime (0,0,0,$m1,1,$y));
		$tglb=date ("z", mktime (0,0,0,$m2,$ed,$y));
		$jangka=($tglb-$tgla)+1;
   
	 	$start = $y.'-'.$m1.'-01';
		if($m2==12) 
		{
			$m2 = 0;
			$y = $y+1;
		}
	 	$end = $y.'-'.($m2+1).'-01';
	 			
		$sql = "SELECT x.hcid,x.class_name,max(xx.kapasitas),sum(coalesce(xx.sebelum,0)) as sebelum,
								sum(coalesce(xx.masuk,0)) as masuk, sum(coalesce(xx.keluar,0)) as keluar, 
								sum(coalesce(xx.meninggal_48,0)) as meninggal_48, sum(coalesce(xx.meninggal,0)) as meninggal
				FROM (SELECT hcid,class_name FROM hotel_class WHERE hcid = $hcid) x
				LEFT JOIN (SELECT c.hcid,c.class_name, (select count(hbid) from vhotel_allbed where hcid = c.hcid) as kapasitas,
								  count(case when a.start_date < '$start' and a.exit_date > '$start' then 1 else null end) as sebelum,
								  count(case when a.start_date >= '$start' and a.start_date < '$end' then 1 else null end) as masuk,
								  count(case when a.exit_date >= '$start' and a.exit_date < '$end' then 1 else null end) as keluar,
								  count(case when a.exit_date >= '$start' and a.exit_date < '$end' and b.reg_status = 'dead' 
								  		and date_part('day',age(DATE(a.exit_date),DATE(a.start_date))) >= 2 then 1 else null end) as meninggal_48,
								  count(case when a.exit_date >= '$start' and a.exit_date < '$end' and b.reg_status = 'dead' then 1 else null end) as meninggal
						   FROM vhotel_allbed c 
						   LEFT JOIN patient_bed_usage a ON a.hbid = c.hbid 
						   LEFT JOIN regpatient b ON a.regpid = b.regpid 
						   WHERE c.hcid = $hcid
						   GROUP BY c.class_name,c.hcid
						   UNION ALL
						   SELECT c.hcid,c.class_name, 0 as kapasitas,
								  count(case when b.is_discharged is not true and b.reg_date < '$start' then 1 else null end) as sebelum,
								  count(case when b.reg_date >= '$start' and b.reg_date < '$end' then 1 else null end) as masuk,
								  0 as keluar, 0 as meninggal_48, 0 as meninggal
						   FROM regpatient b, vhotel_allbed c
						   WHERE b.current_bed_nr = c.hbid and b.is_discharged is false and b.is_inpatient is true AND c.hcid = $hcid 
						   GROUP BY c.class_name,c.hcid) xx 
						   ON x.hcid = xx.hcid
				GROUP BY x.hcid,x.class_name
				ORDER BY x.hcid";
		//$rs = $base->dbquery($sql);
		$rs = @$base->db->CacheExecute($this->second_cached,$sql);
		$jml_hari = $base->dbGetOne("select date('".$end."') - date('".$start."')");
		$no=$tot3=$tot4=$tot5=$tot6=$tot7=$tot8=$tot9=$tot10=$tot11=$tot12=$tothp=$totlos=$totkap=0;
		$totndr = $totgdr = $hariRawat = $totBor = $vthr = 0;
		if($rs->EOF){
			$dtJSON[] = array('status'=>'1');
		}else{
			while(!$rs->EOF)
			{
				$lm_rawat = $base->dbGetOne("SELECT SUM(CASE WHEN (DATE(a.exit_date) - DATE(a.start_date)) = 0 
														THEN 1 ELSE (DATE(a.exit_date) - DATE(a.start_date)) END)
											  FROM patient_bed_usage a, regpatient b, hotel_bed c, hotel_room d, hotel_nurse_station e
											  WHERE date(a.exit_date) >= '$start' AND date(a.exit_date) < '$end' 
												AND b.regpid=a.regpid $sql_add
												AND a.hbid=c.hbid AND c.hrid=d.hrid 
												AND e.hnsid=d.hnsid and d.hcid=".$rs->fields['hcid']);
				if($lm_rawat=='') $lm_rawat =0;
				$bed_tot = $base->dbGetOne("SELECT count(a.hbid) FROM hotel_room d,hotel_bed a 
											WHERE d.hrid=a.hrid $sql_add AND d.hcid='".$rs->fields['hcid']."'");
				$pasien_old = $rs->fields['sebelum'];
				$pasien_in  = $rs->fields['masuk'];
				$end_of_the_day = mktime(0, 0, 0, $m2+1, 0, $y);
				$intervalDay    = $next_of_the_day = $jmlPasien = $jmlPasienKeluar = $jmlPasienKeluarHidup = $jmlPasienMatiKurang48 = $jmlPasienMatiLebih48 = 0;
				while($next_of_the_day < $end_of_the_day)
				{
					$next_of_the_day = mktime(0, 0, 0, $m1, 1+$intervalDay, $y);
					$theDay	= date('Y-m-d', $next_of_the_day);
					$sql_pasien_lama = "SELECT SUM(x.jml) FROM (
										SELECT COUNT(a.regpid) as jml
										FROM regpatient a, hotel_bed b, hotel_room c
										WHERE a.current_bed_nr=b.hbid AND b.hrid=c.hrid AND a.is_inpatient=true AND 
											  DATE(a.reg_date) < '".$theDay."' AND DATE(a.discharge_date) > '".$theDay."' AND
											  c.hcid=".$rs->fields['hcid']."
										UNION ALL
										SELECT COUNT(a.regpid) as jml
										FROM regpatient a, hotel_bed b, hotel_room c
										WHERE a.current_bed_nr=b.hbid AND b.hrid=c.hrid AND a.is_inpatient=true AND 
											  DATE(a.reg_date) < '".$theDay."' AND a.discharge_date IS NULL AND
											  c.hcid=".$rs->fields['hcid'].") x";
					$jmlPasienLamaPerDay = $base->dbGetOne($sql_pasien_lama);
					$sql_pasien_masuk = "SELECT SUM(x.jml) FROM (
										SELECT COUNT(a.regpid) as jml
										FROM regpatient a, hotel_bed b, hotel_room c
										WHERE a.current_bed_nr=b.hbid AND b.hrid=c.hrid AND a.is_inpatient=true AND 
											  DATE(a.reg_date) >= '".$theDay."' AND DATE(a.discharge_date) < '".$theDay."' AND
											  c.hcid=".$rs->fields['hcid']."
										UNION ALL
										SELECT COUNT(a.regpid) as jml
										FROM regpatient a, hotel_bed b, hotel_room c
										WHERE a.current_bed_nr=b.hbid AND b.hrid=c.hrid AND a.is_inpatient=true AND 
											  DATE(a.reg_date) >= '".$theDay."' AND a.discharge_date IS NULL AND
											  c.hcid=".$rs->fields['hcid'].") x";
					$jmlPasienMasukPerDay = $base->dbGetOne($sql_pasien_masuk);
					
					# JUMLAH PASIEN
					$jmlPasien+=(intval($jmlPasienLamaPerDay)+intval($jmlPasienMasukPerDay));
					
					# PASIEN KELUAR HIDUP-HIDUP
					$sql_pasien_keluar_hidup = "SELECT COUNT(CASE WHEN (date_part('day',age(DATE(a.discharge_date),DATE(a.reg_date))) - 1) < 1 THEN
											 (24 + date_part('hour',age(a.discharge_date,a.reg_date)))
									   ELSE
											 (((date_part('day',age(DATE(a.discharge_date),DATE(a.reg_date))) - 1) * 24) + date_part('hour',age(a.discharge_date,a.reg_date)))
									   END) as keluar_mati_kurang_samadengan_dari_24
								FROM regpatient a, hotel_bed b, hotel_room c
								WHERE a.current_bed_nr=b.hbid AND b.hrid=c.hrid AND c.hcid=".$rs->fields['hcid']." AND
									  DATE(a.discharge_date) = '".$theDay."' AND (a.reg_status<>'dead' OR a.reg_status IS NULL) AND
									  a.is_inpatient=true AND a.is_discharged=true";				
					$vkh = $base->dbGetOne($sql_pasien_keluar_hidup);
					$jmlPasienKeluarHidup+=$vkh;
							
					# PASIEN KELUAR MATI KURANG SAMADENGAN DARI 48 JAM
					$sql_pasien_mati_kurang_samadengan_48 = "SELECT COUNT(CASE WHEN (date_part('day',age(DATE(a.discharge_date),DATE(a.reg_date))) - 1) < 1 THEN
											 (24 + date_part('hour',age(a.discharge_date,a.reg_date)))
									   ELSE
											 (((date_part('day',age(DATE(a.discharge_date),DATE(a.reg_date))) - 1) * 24) + date_part('hour',age(a.discharge_date,a.reg_date)))
									   END) as keluar_mati_kurang_samadengan_dari_24
								FROM regpatient a, hotel_bed b, hotel_room c
								WHERE a.current_bed_nr=b.hbid AND b.hrid=c.hrid AND c.hcid=".$rs->fields['hcid']." AND
									  DATE(a.discharge_date) = '".$theDay."' AND a.reg_status='dead' AND
									  a.is_inpatient=true AND a.is_discharged=true AND
									  (CASE WHEN (date_part('day',age(DATE(a.discharge_date),DATE(a.reg_date))) - 1) < 1 THEN
											 (24 + date_part('hour',age(a.discharge_date,a.reg_date)))
									   ELSE
											 (((date_part('day',age(DATE(a.discharge_date),DATE(a.reg_date))) - 1) * 24) + date_part('hour',age(a.discharge_date,a.reg_date)))
									   END) <= 48";
					$vmk48 = $base->dbGetOne($sql_pasien_mati_kurang_samadengan_48);
					$jmlPasienMatiKurang48+=$vmk48;
					
					# PASIEN KELUAR MATI LEBIH DARI 48 JAM
					$sql_pasien_mati_lebih_48 = "SELECT COUNT(CASE WHEN (date_part('day',age(DATE(a.discharge_date),DATE(a.reg_date))) - 1) < 1 THEN
											 (24 + date_part('hour',age(a.discharge_date,a.reg_date)))
									   ELSE
											 (((date_part('day',age(DATE(a.discharge_date),DATE(a.reg_date))) - 1) * 24) + date_part('hour',age(a.discharge_date,a.reg_date)))
									   END) as keluar_mati_kurang_samadengan_dari_24
								FROM regpatient a, hotel_bed b, hotel_room c
								WHERE a.current_bed_nr=b.hbid AND b.hrid=c.hrid AND c.hcid=".$rs->fields['hcid']." AND
									  DATE(a.discharge_date) = '".$theDay."' AND a.reg_status='dead' AND
									  a.is_inpatient=true AND a.is_discharged=true AND
									  (CASE WHEN (date_part('day',age(DATE(a.discharge_date),DATE(a.reg_date))) - 1) < 1 THEN
											 (24 + date_part('hour',age(a.discharge_date,a.reg_date)))
									   ELSE
											 (((date_part('day',age(DATE(a.discharge_date),DATE(a.reg_date))) - 1) * 24) + date_part('hour',age(a.discharge_date,a.reg_date)))
									   END) > 48";
					$vml48 = $base->dbGetOne($sql_pasien_mati_lebih_48);			
					$jmlPasienMatiLebih48+=$vml48;
					$intervalDay++;
				}
				# JUMLAH PASIEN KELUAR = JUMLAH PASIEN KELUAR HIDUP + JUMLAH PASIEN KELUAR MATI KURANG SAMADENGAN DARI 48 JAM + JUMLAH PASIEN KELUAR MATI LEBIH DARI 48 JAM;
				$jmlPasienKeluar+=$jmlPasienKeluarHidup+$jmlPasienMatiKurang48+$jmlPasienMatiLebih48;
				
				# HARI RAWAT 
				$hariRawat = $jmlPasien - $jmlPasienKeluar;
				
				# BOR 
				$borNewFormat = ($bed_tot==0) ? 0 : round((($hariRawat/($bed_tot * $jml_hari)) * 100),2);
				$totBor+=$borNewFormat;
				#$pasien_out=$rs->fields['keluar'];
				$pasien_out=$jmlPasienKeluarHidup+$jmlPasienMatiKurang48+$jmlPasienMatiLebih48;
				//$bed_tot=$rs->fields['bed_tot'];
				$pasien_tot=$pasien_old+$pasien_in;
				$pasien_tot_sisa=$pasien_tot-$pasien_out;
						
				if($bed_tot!=0) $bor=round(((($lm_rawat/$jml_hari)/$bed_tot)*100),2); else $bor=0;
				if($pasien_out!=0) $tol=round(((($bed_tot * $jml_hari)*(1-($bor/100)))/($pasien_out*1)),2); else $tol=0;
				if($pasien_out!=0) $los=round(($lm_rawat/($pasien_out*1)),2); else $los=0;
				if($bed_tot==0) $bto =0; else $bto=round($pasien_out/$bed_tot,2);
				if($rs->fields['keluar']==0) $ndr = 0; else	$ndr = round(($rs->fields['meninggal_48']/$rs->fields['keluar']) * 1000,2);
				if($rs->fields['keluar']==0) $gdr = 0; else	$gdr = round(($rs->fields['meninggal']/$rs->fields['keluar']) * 1000,2);
				
				$vtkh+=$jmlPasienKeluarHidup;
				$vtmk48+=$jmlPasienMatiKurang48;
				$vtml48+=$jmlPasienMatiLebih48;
				$vthr+=$hariRawat;
				$totmeninggal_48 += $rs->fields['meninggal_48'];
				$totmeninggal += $rs->fields['meninggal'];			
				$totndr = $totndr + $ndr;
				$totgdr = $totgdr + $gdr;
				$rs->MoveNext();
				$no++;
			} 
			$xml_bor = '<chart lowerLimit="0" upperLimit="100" lowerLimitDisplay="0" upperLimitDisplay="100" numberSuffix="%" showValue="1">
						  <colorRange>
							<color minValue="0" maxValue="60" code="FF654F"/>
							<color minValue="60" maxValue="85" code="F6BD0F"/>
							<color minValue="85" maxValue="100" code="8BBA00"/>
						  </colorRange>
						  <dials>
							<dial value="'.$borNewFormat.'"/>
						  </dials>
						</chart>';
			$xml_avlos = '<chart lowerLimit="0" upperLimit="10" lowerLimitDisplay="0" upperLimitDisplay="10" numberSuffix="Hari" showValue="1">
						  <colorRange>
							<color minValue="0" maxValue="6" code="FF654F"/>
							<color minValue="6" maxValue="9" code="F6BD0F"/>
							<color minValue="9" maxValue="10" code="8BBA00"/>
						  </colorRange>
						  <dials>
							<dial value="'.$los.'"/>
						  </dials>
						</chart>';
			$xml_toi = '<chart lowerLimit="0" upperLimit="10" lowerLimitDisplay="0" upperLimitDisplay="10" numberSuffix="Hari" showValue="1">
						  <colorRange>
							<color minValue="0" maxValue="1" code="FF654F"/>
							<color minValue="1" maxValue="3" code="F6BD0F"/>
							<color minValue="3" maxValue="10" code="8BBA00"/>
						  </colorRange>
						  <dials>
							<dial value="'.$tol.'"/>
						  </dials>
						</chart>';
			$xml_bto = '<chart lowerLimit="0" upperLimit="100" lowerLimitDisplay="0" upperLimitDisplay="100" numberSuffix="Kali" showValue="1">
						  <colorRange>
							<color minValue="0" maxValue="40" code="FF654F"/>
							<color minValue="40" maxValue="50" code="F6BD0F"/>
							<color minValue="50" maxValue="100" code="8BBA00"/>
						  </colorRange>
						  <dials>
							<dial value="'.$bto.'"/>
						  </dials>
						</chart>';
			$xml_ndr = '<chart lowerLimit="0" upperLimit="100" lowerLimitDisplay="0" upperLimitDisplay="100" numberSuffix="%" showValue="1">
						  <colorRange>
							<color minValue="0" maxValue="25" code="F6BD0F"/>
							<color minValue="25" maxValue="100" code="8BBA00"/>
						  </colorRange>
						  <dials>
							<dial value="'.$ndr.'"/>
						  </dials>
						</chart>';
			$xml_gdr = '<chart lowerLimit="0" upperLimit="100" lowerLimitDisplay="0" upperLimitDisplay="100" numberSuffix="%" showValue="1">
						  <colorRange>
							<color minValue="0" maxValue="45" code="F6BD0F"/>
							<color minValue="45" maxValue="100" code="8BBA00"/>
						  </colorRange>
						  <dials>
							<dial value="'.$gdr.'"/>
						  </dials>
						</chart>';
			$dtJSON[] = array('status'=>'1');
			$dtJSON[] = array(
			'bor'   => $xml_bor,
			'avlos' => $xml_avlos,
			'toi'   => $xml_toi,
			'bto'   => $xml_bto,
			'ndr'   => $xml_ndr,
			'gdr'   => $xml_gdr,
			);
		}
        die(json_encode($dtJSON));
	}/*}}}*/

    /**
        * function sub_grafik_by_room
        * by Rahmat 27012017
        * versi khusus RSDH, Data Kunjungan Pasien - Rawat Inap By Ruangan
    */
    function sub_grafik_by_room ($base) /*{{{*/
    {
        $tpl = $base->_get_tpl('dash_jkp_ranap_new_by_room.html');

        $dp = new DateParse();
        $m1 = $this->get_var('m1', date('m'));
        $m2 = $this->get_var('m2', date('m'));
        $y  = $this->get_var('y', date('Y'));
        $room_id = $this->get_var('room_id', 'ALL'); //def all

        $bulan1 = "<select id=\"m1\" name=\"m1\" class=\"textbox\">\r\n".$dp->get_combo_option_month_long($m1)."</select>";
        $bulan2 = "<select id=\"m2\" name=\"m2\" class=\"textbox\">\r\n".$dp->get_combo_option_month_long($m2)."</select>";
        $tahun  = "<select id=\"y\" name=\"y\" class=\"textbox\">\r\n".$dp->get_combo_option_year($y,$y-3,$y)."</select>";

        $sql_cb = "SELECT '[ALL]', 'ALL' UNION ALL
                   (SELECT TRIM(room_prefix) AS ruang, TRIM(room_prefix) AS room_id FROM hotel_room WHERE is_aktif = 't' GROUP BY TRIM(room_prefix) ORDER BY TRIM(room_prefix))";
        $rs_cb = $base->dbQuery($sql_cb);
        $room = $rs_cb->getMenu2('room_id', $room_id, false, false, 0, 'class="textbox" id="room_id"');

        $tpl->assign(array(
            'title'     => 'Data Kunjungan Pasien - Rawat Inap By Ruangan',
            'vbulan1'   => $bulan1,
            'vbulan2'   => $bulan2,
            'vtahun'    => $tahun,
            'm1'        => $m1,
            'm2'        => $m2,
            'y'         => $y,
            'poli'      => '',
            'vroom'     => $room,
            'room_id'   => $room_id,
        ));

        $this->tpl = $tpl;
    } /*}}}*/

    /**
        * sub_generate_chart1_by_room
        * by Rahmat 27012017
        * generate chart1 by room
    */
    function sub_generate_chart1_by_room ($base) /*{{{*/
    {
        $m1 = $this->get_var('m1');
        $m2 = $this->get_var('m2');
        $y = $this->get_var('y');
        $room_id = $this->get_var('room_id');

        $xml_chart1 = str_replace("\\", "", $this->_getjkp_ranap_by_room($base, $m1, $m2, $y, $room_id));
        $dtJSON[] = array('status' => '1');
        $dtJSON[] = array(
            'chart1' => $xml_chart1,
        );

        die(json_encode($dtJSON));
    } /*}}}*/

    /**
        * function _getjkp_ranap_by_room
        * by Rahmat 27012017
        * hitung jumlah kunjungan pasien ranap (pasien masuk)
    */
    function _getjkp_ranap_by_room ($base, $m1, $m2, $y, $room_id)/*{{{*/
    {
        //$base->db->debug = true;

        $bs = new report($base);
        $ifirm_bpjs = $base->dbGetOne("SELECT data FROM configs_rs WHERE confname = 'ifirm_bpjs'");
        $end = date('t', mktime (0, 0, 0, $m2, 1, $y));

        if ($room_id == '')
            $room_id = 'ALL';

        if ($room_id <> 'ALL') {
            $sql = "SELECT COUNT(CASE WHEN e.ifirm_id IN ($ifirm_bpjs) THEN 1 ELSE NULL END) AS jml_bpjs,
                        COUNT(CASE WHEN e.ifirm_id IS NULL THEN 1 ELSE NULL END) AS jml_umum,
                        COUNT(CASE WHEN e.ifirm_id NOT IN ($ifirm_bpjs) THEN 1 ELSE NULL END) AS jml_asu,
                        COUNT(e.regpid) AS jmlmsk,
                        TO_CHAR(e.reg_date, 'MM') AS bln
                    FROM person a
                    JOIN regpatient e ON e.pid = a.pid
                    LEFT JOIN insurance_firm b ON e.ifirm_id = b.ifirm_id
                    LEFT JOIN vhotel_allbed c ON e.current_bed_nr = c.hbid
                    LEFT JOIN v_pbu_class_hrid d ON e.reg_date = d.start_date
                    WHERE e.is_inpatient = 't'
                        AND (CASE WHEN d.pbuid IS NULL THEN
                            DATE(e.reg_date) BETWEEN '$y-$m1-1' AND '$y-$m2-$end'
                        ELSE 
                            DATE(d.start_date) BETWEEN '$y-$m1-1' AND '$y-$m2-$end'
                        END)
                        AND (CASE WHEN d.pbuid IS NULL THEN
                                c.room_prefix = '$room_id'
                            ELSE 
                                d.room_prefix = '$room_id'
                            END)
                    GROUP BY TO_CHAR(e.reg_date, 'MM')";
        } else {
            $sql = "SELECT COUNT(CASE WHEN e.ifirm_id IN ($ifirm_bpjs) THEN 1 ELSE NULL END) AS jml_bpjs,
                        COUNT(CASE WHEN e.ifirm_id IS NULL THEN 1 ELSE NULL END) AS jml_umum,
                        COUNT(CASE WHEN e.ifirm_id NOT IN ($ifirm_bpjs) THEN 1 ELSE NULL END) AS jml_asu,
                        COUNT(e.regpid) AS jmlmsk,
                        TO_CHAR(e.reg_date, 'MM') AS bln
                    FROM person a
                    JOIN regpatient e ON e.pid = a.pid
                    LEFT JOIN insurance_firm b ON e.ifirm_id = b.ifirm_id
                    LEFT JOIN vhotel_allbed c ON e.current_bed_nr = c.hbid
                    LEFT JOIN v_pbu_class_hrid d ON e.reg_date = d.start_date
                    WHERE e.is_inpatient = 't'
                        AND (CASE WHEN d.pbuid IS NULL THEN
                            DATE(e.reg_date) BETWEEN '$y-$m1-1' AND '$y-$m2-$end'
                        ELSE 
                            DATE(d.start_date) BETWEEN '$y-$m1-1' AND '$y-$m2-$end'
                        END)
                    GROUP BY TO_CHAR(e.reg_date, 'MM')";
        }

        $rs = @$base->db->CacheExecute($this->second_cached, $sql);
        $arr = array();

        if (!$rs->EOF) while (!$rs->EOF) {
            $arr['jml_bpjs'][$rs->fields['bln']] = $rs->fields['jml_bpjs'];
            $arr['jml_umum'][$rs->fields['bln']] = $rs->fields['jml_umum'];
            $arr['jml_asu'][$rs->fields['bln']] = $rs->fields['jml_asu'];

            $rs->MoveNext();
        }

        $rangewaktu = $this->_getRangewaktu($base, $m1, $m2, $y);
        $strXML = "<chart caption='Jumlah kunjungan pasien (pasien masuk)' subcaption='".$rangewaktu."' yAxisName='Jml Pasien' showValues='1' numberPrefix='' formatNumber='1' decimals='0' formatNumberScale='0' exportEnabled='1' >";
        $strXML .= "\n<categories>";

        for ($i = $m1; $i <= $m2; $i++) {
            $bulan = str_pad($i, 2, "0", STR_PAD_LEFT);
            $tgls  = $bulan." ".$y;
            $strXML .= "<category label='".$this->namabulan[$bulan]."' />";
        }

        $strXML .= "</categories>\n";

        foreach ($arr as $k => $v) {
            switch ($k) {
                case 'jml_bpjs' : $seriesname = 'BPJS'; break;
                case 'jml_umum' : $seriesname = 'Umum'; break;
                case 'jml_asu' : $seriesname = 'Asuransi'; break;
            }

            $strXML .= "<dataset seriesname='{$seriesname}' link=\\\"JavaScript:view_bulan(".$i.", ".$y.");\\\">";

            for ($i = $m1; $i <= $m2; $i++) {
                $bulan = str_pad($i, 2, "0", STR_PAD_LEFT);

                if ($arr[$k][$bulan] == "")
                    $arr[$k][$bulan] = 0;

                $strXML .= "<set value='".$arr[$k][$bulan]."' link=\\\"JavaScript:view_bulan(".$i.", ".$y.");\\\"/>";
            }

            $strXML .= "</dataset>\n";
        }

        $strXML .= "</chart>";

        return $strXML;
    } /*}}}*/

    /**
        * function sub_generate_chart2_by_room
        * by Rahmat 27012017
        * generate chart2 by room
    */
    function sub_generate_chart2_by_room ($base) /*{{{*/
    {
        $m1 = $this->get_var('m1');
        $m2 = $this->get_var('m2');
        $y = $this->get_var('y');
        $room_id = $this->get_var('room_id');

        $xml_chart2 = str_replace("\\", "", $this->_getjkp_ranap_room($base, $m1, $m2, $y, $room_id));
        $dtJSON[] = array('status' => '1');
        $dtJSON[] = array(
            'chart2' => $xml_chart2,
        );

        die(json_encode($dtJSON));
    } /*}}}*/

    /**
        * function _getjkp_ranap_room
        * by Rahmat 27012017
        * hitung jumlah kunjungan pasien ranap (pasien masuk) per ruangan
    */
    function _getjkp_ranap_room ($base, $m1, $m2, $y, $room_id) /*{{{*/
    {
        $bs = new report($base);

        if ($room_id != '' && $room_id != 'ALL')
            $addSQL = " AND room_prefix = '$room_id'";

        $strSQL = "SELECT TRIM(room_prefix) AS ruang, TRIM(room_prefix) AS room_id
                    FROM hotel_room
                    WHERE is_aktif = 't' $addSQL
                    GROUP BY TRIM(room_prefix)
                    ORDER BY TRIM(room_prefix)";
        $rs = $base->dbQuery($strSQL);

        $rangewaktu = $this->_getRangewaktu($base, $m1, $m2, $y);
        $strXML = "<chart caption='Perbandingan kunjungan per ruang' subcaption='".$rangewaktu." ' formatNumberScale='0' manageLabelOverflow='1' useEllipsesWhenOverflow='1' exportEnabled='1'>";

        if ($rs) {
            while (!$rs->EOF) {
                $start = date('Y-m-d', mktime (0, 0, 0, $m1, 1, $y));
                $tgl_akhir = date('t', mktime (0, 0, 0, $m2, 1, $y));
                $end = date('Y-m-d', mktime (0, 0, 0, $m2, $tgl_akhir, $y));
                $p_masuk = $bs->_patient_masuk_class_room($base, NULL, $rs->fields['room_id'], $start, $end, NULL, NULL); //ngambil dari report.inc.php biar sama dg laporan BOR (lap_rekap_bulan)
                $strXML .= "<set label='".$rs->fields['room_id']."' value='".$p_masuk['msk']."' link=\\\"JavaScript:view_room(".$m1.", ".$m2.", ".$y.", '".$rs->fields['room_id']."');\\\" />";

                $rs->MoveNext();
            }
        }

        $strXML .= "</chart>";

        return $strXML;
    } /*}}}*/

    /**
        * function sub_generate_chart3_by_room
        * by Rahmat 27012017
        * generate chart3 by room
    */
    function sub_generate_chart3_by_room ($base) /*{{{*/
    {
        $m1 = $this->get_var('m1');
        $m2 = $this->get_var('m2');
        $y = $this->get_var('y');
        $room_id = $this->get_var('room_id');

        $xml_chart3 = str_replace("\\", "", $this->_getjkp_ranap_dokter_by_room($base, $m1, $m2, $y, $room_id));
        $dtJSON[] = array('status' => '1');
        $dtJSON[] = array(
          'chart3' => $xml_chart3,
        );

        die(json_encode($dtJSON));
    } /*}}}*/

    /**
        * function _getjkp_ranap_dokter_by_room
        * by Rahmat 27012017
        * hitung jumlah kunjungan pasien ranap dokter by room top 10
    */
    function _getjkp_ranap_dokter_by_room ($base, $m1, $m2, $y, $room_id) /*{{{*/
    {
        if ($room_id == '')
            $room_id = 'ALL';

        if ($room_id <> 'ALL')
            $add_filter = " AND c.room_prefix = '".$room_id."'";
        else
            $add_filter = "";

        if ($room_id <> 'ALL')
            $rooom_name = $base->dbGetOne("SELECT TRIM(room_prefix) AS ruang, TRIM(room_prefix) AS room_id FROM hotel_room WHERE is_aktif = 't' AND TRIM(room_prefix) = '$room_id' GROUP BY TRIM(room_prefix)");
        else
            $rooom_name = "";

        $strSQL = "SELECT e.doctor_id, (CASE WHEN e.doctor_id = 0 OR e.doctor_id IS NULL THEN 'Tanpa Doctor' ELSE TRIM(ee.name_real) END) AS nama_dokter, COUNT(e.doctor_id) AS jum_pasien
                    FROM v_rekap_rain a
                    LEFT JOIN hotel_bed b ON b.hbid = a.current_bed_nr
                    INNER JOIN hotel_room c ON b.hrid = c.hrid
                    INNER JOIN hotel_class d ON d.hcid = c.hcid
                    INNER JOIN regpatient e ON a.regpid = e.regpid
                    LEFT JOIN (SELECT pid, name_real FROM person) ee ON ee.pid = e.doctor_id
                    WHERE DATE_PART('MONTH', a.reg_date) >= $m1 AND DATE_PART('MONTH', a.reg_date) <= $m2
                        AND DATE_PART('YEAR', a.reg_date) = $y
                        AND a.reg_date IS NOT NULL $add_filter
                    GROUP BY e.doctor_id, ee.name_real
                    ORDER BY COUNT(e.doctor_id) DESC LIMIT 10";
        $rs = $base->dbQuery($strSQL);

        $rangewaktu = $this->_getRangewaktu($base, $m1, $m2, $y);
        $xmlHEAD = "<chart caption='10 dokter dengan kunjungan terbesar' subcaption='".$rooom_name."    ".$rangewaktu."' bgColor='FFFFFF' showBorder='0' showValues='0' decimals='0' formatNumberScale='0' exportEnabled='1'>";
        if ($rs) {
            while (!$rs->EOF) {
                $xmlSet .= "<set label='".str_replace(",", "", str_replace(".", "", str_replace("'", "", $rs->fields['nama_dokter'])))."' value='".$rs->fields['jum_pasien']."' />";
                $rs->MoveNext();
            }
        }

        $xmlFOOT = "</chart>";
        $strXML = $xmlHEAD.$xmlSet.$xmlFOOT;

        return $strXML;
    } /*}}}*/

    /**
        * function sub_generate_chart4_by_room
        * by Rahmat 27012017
        * generate chart4 by room
    */
    function sub_generate_chart4_by_room ($base) /*{{{*/
    {
        $m1 = $this->get_var('m1');
        $m2 = $this->get_var('m2');
        $y = $this->get_var('y');
        $room_id = $this->get_var('room_id');

        $xml_chart4 = str_replace("\\", "", $this->_getjkp_ranap_barulama_by_room($base, $m1, $m2, $y, $room_id));
        $dtJSON[] = array('status' => '1');
        $dtJSON[] = array(
          'chart4' => $xml_chart4,
        );

        die(json_encode($dtJSON));
    } /*}}}*/

    /**
        * function _getjkp_ranap_barulama_by_room
        * by Rahmat 27012017
        * hitung jumlah kunjungan pasien ranap baru lama by room
    */
    function _getjkp_ranap_barulama_by_room ($base, $m1, $m2, $y, $room_id)/*{{{*/
    {
        $bs = new report($base);

        if ($room_id == '')
            $room_id = 'ALL';

        if ($room_id <> 'ALL')
            $rooom_name = $base->dbGetOne("SELECT TRIM(room_prefix) AS ruang, TRIM(room_prefix) AS room_id FROM hotel_room WHERE is_aktif = 't' AND TRIM(room_prefix) = '$room_id' GROUP BY TRIM(room_prefix)");
        else
            $rooom_name = "";

        $rangewaktu = $this->_getRangewaktu($base, $m1, $m2, $y);
        $xmlHEAD = "<chart caption='Perbandingan kunjungan pasien baru/lama' subcaption='".$rooom_name."    ".$rangewaktu." ' formatNumberScale='0' xAxisName='Bulan' yAxisName='Jml Pasien' exportEnabled='1' >";
        $xmlCAT  = "<categories>";
        $xmlJPB  = "<dataset seriesName='Pasien Baru'>";
        $xmlJPL  = "<dataset seriesName='Pasien Lama'>";
        for ($i = $m1; $i <= $m2; $i++)
        {
            $start = date('Y-m-d',mktime (0, 0, 0, $i, 1, $y));
            $tgl_akhir = date('t',mktime (0, 0, 0, $i, 1, $y));
            $end = date('Y-m-d',mktime (0, 0, 0,$i,$tgl_akhir,$y));
            $p_masuk  = $bs->_patient_masuk($base, $room_id, $start, $end, 'barulama_by_room');//ngambil dari report.inc.php biar sama dg laporan BOR (lap_rekap_bulan)

            $bulan = str_pad($i, 2, "0", STR_PAD_LEFT);
            $tgls  = $bulan." ".$y;
            $xmlCAT .= "<category label='".$this->namabulan[$bulan]."' />";
            $xmlJPB  .= "<set value='".$p_masuk['baru']."' />";
            $xmlJPL  .= "<set value='".$p_masuk['lama']."' />";
        }

        $xmlCAT  .= "</categories>";
        $xmlJPB  .= "</dataset>";
        $xmlJPL  .= "</dataset>";
        $xmlFOOT = "</chart>";
        $strXML = $xmlHEAD.$xmlCAT.$xmlJPB.$xmlJPL.$xmlFOOT;

        return $strXML;
    } /*}}}*/

    /**
        * function sub_generate_chart5_by_room
        * by Rahmat 27012017
        * generate chart5 by room
    */
    function sub_generate_chart5_by_room ($base) /*{{{*/
    {
        $m1 = $this->get_var('m1');
        $m2 = $this->get_var('m2');
        $y = $this->get_var('y');
        $room_id = $this->get_var('room_id');

        $xml_chart5 = str_replace("\\", "", $this->_get_jumlah_bed_room($base, $m1, $m2, $y, $room_id));
        $dtJSON[] = array('status' => '1');
        $dtJSON[] = array(
          'chart5' => $xml_chart5,
        );

        die(json_encode($dtJSON));
    } /*}}}*/

    /**
        * function _getjkp_ranap_barulama_by_room
        * by Rahmat 27012017
        * hitung jumlah kunjungan pasien ranap baru lama by room
    */
    function _get_jumlah_bed_room ($base, $m1, $m2, $y, $room_id)/*{{{*/
    {
        if ($room_id <> 'ALL')
            $filter_room = "AND room_prefix = '$room_id'";

        $sql = "SELECT a.hcid, a.class_name, COALESCE(fn_total_bed(a.hcid, NUll, $m2, $y), 0) AS jml_bed
                FROM hotel_class a
                WHERE a.hcid IN (SELECT DISTINCT aa.hcid
                                FROM hotel_class aa, hotel_room bb, hotel_bed cc
                                WHERE aa.hcid = bb.hcid AND bb.hrid = cc.hrid
                                ORDER BY aa.hcid)
                    AND a.is_temp_closed = 'f'
                ORDER BY a.hcid";
        $rs = $base->dbQuery($sql);

        while (!$rs->EOF) {
            $hcid_id = $rs->fields['hcid'];

            $sql2 = "SELECT a.hrid, a.room_nr, a.room_prefix, fn_total_bed($hcid_id, a.hrid, $m2, $y) AS jml_bed
                    FROM hotel_room a
                    WHERE 1 = 1 $filter_room
                    ORDER BY a.room_prefix";
            $rs2 = $base->dbQuery($sql2);

            while (!$rs2->EOF) {
                $ruangan[$rs2->fields['room_prefix']]['jml_bed'] += $rs2->fields['jml_bed'];

                $rs2->MoveNext();
            }

            $rs->MoveNext();
        }

        $xmlHEAD = "<chart caption='Jumlah Bed Per Ruang' subcaption='".$rooom_name."  ".$rangewaktu." ' formatNumberScale='0' xAxisName='Bulan' yAxisName='Jml Bed' >";
        $xmlCAT = "<categories>";
        $xmlDATA = "<dataset seriesName='RUANG ".$room_id."'>";

        foreach ($ruangan as $data => $nilai) {
            $xmlCAT .= "<category label='".$data."' />";

            $xmlDATA  .= "<set value='".$nilai['jml_bed']."' />";
        }

        $xmlCAT .= "</categories>";
        $xmlDATA .= "</dataset>";
        $xmlFOOT = "</chart>";
        $strXML = $xmlHEAD.$xmlCAT.$xmlDATA.$xmlFOOT;

        return $strXML;
    } /*}}}*/

    /**
        * function sub_generate_grafik_barber_johnson_by_room
        * by Rahmat 27012017
        * generate_grafik_barber_johnson_by_room 
    */
    function sub_generate_grafik_barber_johnson_by_room ($base) /*{{{*/
    {
        $m1 = $this->get_var('m1');
        $m2 = $this->get_var('m2');
        $y = $this->get_var('y');
        $room_id = $this->get_var('room_id');
        
        $data_BGJ = $this->_get_barber_johnson_by_room($base, $m1, $m2, $y, $room_id);
        
        if ($data_BGJ['status'] == '0')
            $dtJSON[] = array('status' => '0');
        else {
            $dtJSON[] = array('status' => '1');
            $dtJSON[] = array(
                'bor' => $data_BGJ['bor'],
                'los' => $data_BGJ['los'],
                'toi' => $data_BGJ['toi'],
                'bto' => $data_BGJ['bto'],
            );
        }
        
        die(json_encode($dtJSON));
    } /*}}}*/

    /**
        * function _get_barber_johnson_by_room
        * by Rahmat 27012017
        * get data bor, los, bto, toi untuk generate_grafik_barber_johnson_by_room
        * hasil bor, los, bto, toi, harus sama dengan fungsi sub_lap_rekap_bulan_room di report.inc.php dan sub_barberjohnson_new di graph_report.inc.php jadi rumusnya juga harus sama yah
    */ 
    function _get_barber_johnson_by_room ($base, $m1, $m2, $y, $room_id) /*{{{*/
    {

        //$base->db->debug = true;

        $y1 = $y2 = $y;
        $ed = (($m2 == date("m")) && ($y2 == date("Y"))) ? date("d") : date("t", mktime (0, 0, 0, $m2, 1, $y2));

        if ($m1 > $m2)
            return array('status' => '0', 'bor' => '', 'los' => '', 'toi' => '', 'bto' => '');

        $jml_hari = date('t', mktime (0, 0, 0, $m1, 1, $y1));
        $tgl_akhir = date('t', mktime (0, 0, 0, $m2, 1, $y2));
        $start = date('Y-m-d', mktime (0, 0, 0, $m1, 1, $y1));
        $end = date('Y-m-d', mktime (0, 0, 0, $m2, $tgl_akhir, $y2));

        if ($room_id <> 'ALL')
            $filter_room = "AND room_prefix = '$room_id'";

        $sql = "SELECT a.hcid, a.class_name, COALESCE(fn_total_bed(a.hcid, NUll, $m2, $y2), 0) AS jml_bed
                FROM hotel_class a
                WHERE a.hcid IN (SELECT DISTINCT aa.hcid
                                FROM hotel_class aa, hotel_room bb, hotel_bed cc
                                WHERE aa.hcid = bb.hcid AND bb.hrid = cc.hrid
                                ORDER BY aa.hcid) AND a.hcid <> 61
                    AND a.is_temp_closed = 'f'
                ORDER BY a.hcid";
        $rs = $base->dbQuery($sql);

        $i = $jml_hari;
        $no = 1;
        $totLOS = $totTOI = $totBOR = $totBTO = $totNDR = $totGDR = 0;

        loadClass('modules.report');
        $bs = new report($base);
        while (!$rs->EOF) {
            $p_masuk = $bs->_patient_masuk($base, $rs->fields['hcid'], $start, $end);
            $p_keluar = $bs->_patient_keluar($base, $rs->fields['hcid'], $start, $end);

            $lamadirawat = "SELECT SUM(lamarawat) + 0 AS jml_lamadirawat
                            FROM(SELECT (CASE WHEN (SELECT COUNT(regpid) FROM v_pbu_class x WHERE x.regpid = a.regpid) > 1 THEN 0 ELSE DATE(exit_date) - DATE(start_date) END) AS lamarawat
                            FROM v_pbu_class a
                            WHERE a.hcid = '".$rs->fields['hcid']."' AND DATE(a.exit_date) >= '$start' AND DATE(a.start_date) <= '$end') AS a";
            $lama_dirawat = $base->dbGetOne($lamadirawat) + 0;

            $lastday = date('t', mktime(0, 0, 0, $m, 1, $y));
            $allpasienhari_rawat = $alltot_ps_sebelum = 0;

            for ($i = 1; $i <= $lastday; $i++) {
                $now = date('Y-m-d H:i:s');
                $day = date('Y-m-d H:i:s', mktime(0, 0, 0, $m1, $i, $y));
                $nextday = date('Y-m-d H:i:s', mktime(0, 0, 0, $m1, $i + 1, $y));

                //BEGIN if(1=2)
                //ga usah di pake itungan di bawah, udah di keluarin.
                // kalo mau dipake kondisi if (1=2) nya di true in aja
                if (1 == 2) {
                    if ($day > $now)
                        $p_awalx = $p_masukx = $P_keluarx = $totpasmas = $totpaskel = $tothari_rawat = $tot_ps_sebelum = 0;
                    else {
                        $p_awalx = $bs->_patient_sebelum($base, $rs->fields['hcid'], $day);
                        $p_masukx = $bs->_patient_masuk($base, $rs->fields['hcid'], $day, $day);
                        $p_keluarx = $bs->_patient_keluar($base, $rs->fields['hcid'], $day, $day);
                        $totpasmas = $p_masukx['pin'] + $p_masukx['msk'];
                        $totpaskel = $p_keluarx[hdp] + $p_keluarx[mtk2] + $p_keluarx[mtl2] + $p_keluarx[dpin];
                        $tothari_rawat = ($p_awalx + $totpasmas) - $totpaskel;
                        $tot_ps_sebelum = $p_awalx;
                    }

                    $allpasienhari_rawat += $tothari_rawat;
                    $alltot_ps_sebelum += $tot_ps_sebelum;
                }
            }

            $jml_p_sebelum_bln = $bs->_patient_sebelum($base, $rs->fields['hcid'], $start);
            $allpasienhari_rawat = ($jml_p_sebelum_bln + $p_masuk['msk'] + $p_masuk['pin']) - ($p_keluar[hdp] + $p_keluar[mtk2] + $p_keluar[mtl2] + $p_keluar[dpin] + $p_keluar[rujuk]);

            $allpasienhari_rawat = $base->dbGetOne("SELECT SUM(jml) AS total
                                                    FROM (SELECT regpid, hcid, DATE(start_date) AS masuk, DATE(exit_date) AS keluar,
                                                            (CASE WHEN DATE(exit_date) = DATE(start_date) THEN 0 ELSE DATE(exit_date) - DATE(start_date) + 1 END) AS jml
                                                        FROM v_pbu_class
                                                        WHERE DATE(exit_date) BETWEEN DATE('".$start."') AND DATE('".$end."') AND hcid = '".$rs->fields['hcid']."') AS XXX");

            $jml_bed = $rs->fields['jml_bed'];
            $jml_p_keluar = $p_keluar['hdp'] + $p_keluar['mtk2'] + $p_keluar['mtl2'] + $p_keluar[rujuk];
            $jml_p_keluar_hm = $p_keluar['hdp'] + $p_keluar['mtk2'] + $p_keluar['mtl2'] + $p_keluar['dpin'] + $p_keluar[rujuk];

            $dinten = $jml_bed * $jml_hari;
            $bor = ($allpasienhari_rawat) ? ($lama_dirawat / $dinten ) * 100 : 0;
            $los = ($jml_p_keluar_hm != 0) ? $lama_dirawat / $jml_p_keluar_hm : 0;
            $a = ($jml_bed * $jml_hari) - $allpasienhari_rawat;
            $b = $jml_p_keluar_hm;
            $toi = ($b != 0 ) ? $a / $b : 0;

            $prwthdpmt = $jml_p_keluar_hm + $p_masuk['msk'] + $jml_p_sebelum_bln;
            $bto =  ($jml_p_keluar_hm != 0) ? $jml_p_keluar_hm / $jml_bed : 0;
            $ndr = ($p_keluar['mtl2'] != 0) ? ($p_keluar['mtl2'] / $jml_p_keluar_hm) * 1000 : 0;
            $gdr = ($p_keluar['mtl2'] + $p_keluar['mtk2'] !=0 ) ? (($p_keluar['mtl2'] + $p_keluar['mtk2']) / $jml_p_keluar_hm) * 1000 : 0;

            // *** ADAM *** 29 Marc 16
            $hcid_id = $rs->fields['hcid'];
            $class_name = $rs->fields['class_name'];

            $sql2 = "SELECT a.hrid, a.room_nr, a.room_prefix, fn_total_bed($hcid_id, a.hrid, $m2, $y2) AS jml_bed
                    FROM hotel_room a
                    WHERE 1 = 1 $filter_room
                    ORDER BY a.room_prefix";
            $rs2 = $base->dbQuery($sql2);

            while (!$rs2->EOF) {
                $jml_p_sebelum_bln_hrid = $bs->_patient_sebelum_hrid($base, $rs->fields['hcid'], $start, $rs2->fields['hrid']);
                $p_masuk_hrid = $bs->_patient_masuk_hrid($base, $rs->fields['hcid'], $start, $end, $rs2->fields['hrid']);
                $p_keluar_hrid = $bs->_patient_keluar_hrid($base, $rs->fields['hcid'], $start, $end, $rs2->fields['hrid']);
                $jml_p_keluar_hrid = $p_keluar_hrid['hdp'] + $p_keluar_hrid['mtk2'] + $p_keluar_hrid['mtl2'] + $p_keluar_hrid[rujuk];

                //function _hari_perawatan_pasien($base, $hcid, $hrid, $room_prefix, $tgl1, $tgl2)
                $hp_dan_ld = $bs->_hari_perawatan_pasien($base, $rs->fields['hcid'], $rs2->fields['hrid'], '', $start, $end);
                $allpasienhari_rawat_hrid = $hp_dan_ld['hp'];
                $lama_dirawat_hrid = $hp_dan_ld['ld'];

                $jml_p_keluar_hrid = $p_keluar_hrid['hdp'] + $p_keluar_hrid['mtk2'] + $p_keluar_hrid['mtl2'] + $p_keluar_hrid[rujuk];
                $jml_p_keluar_hm_hrid = $p_keluar_hrid['hdp'] + $p_keluar_hrid['mtk2'] + $p_keluar_hrid['mtl2'] + $p_keluar_hrid['dpin'] + $p_keluar_hrid[rujuk];

                $dinten = $rs2->fields['jml_bed'] * $jml_hari;

                $bor_hrid = ($allpasienhari_rawat_hrid && $dinten != 0) ? ($lama_dirawat_hrid / $dinten ) * 100 : 0;

                $los_hrid = ($jml_p_keluar_hm_hrid != 0) ? $lama_dirawat_hrid / $jml_p_keluar_hm_hrid : 0;

                $a = ($rs2->fields['jml_bed'] * $jml_hari) - $allpasienhari_rawat_hrid;
                $b = $jml_p_keluar_hm_hrid;
                $toi_hrid = ($b != 0) ? $a / $b : 0;

                $bto_hrid =  ($jml_p_keluar_hm_hrid != 0 && $rs2->fields['jml_bed']!=0) ? $jml_p_keluar_hm_hrid / $rs2->fields['jml_bed'] : 0;

                $ndr_hrid = ($p_keluar_hrid['mtl2'] != 0) ? ($p_keluar_hrid['mtl2'] / $jml_p_keluar_hm_hrid) * 1000 : 0;

                $gdr_hrid = ($p_keluar_hrid['mtl2'] + $p_keluar_hrid['mtk2'] != 0) ? (($p_keluar_hrid['mtl2'] + $p_keluar_hrid['mtk2']) / $jml_p_keluar_hm_hrid) * 1000 : 0;

                $ruangan[$rs2->fields['room_prefix']]['jml_bed'] += $rs2->fields['jml_bed'];
                $ruangan[$rs2->fields['room_prefix']]['before'] += $jml_p_sebelum_bln_hrid;
                $ruangan[$rs2->fields['room_prefix']]['masuk'] += $p_masuk_hrid['msk'];
                $ruangan[$rs2->fields['room_prefix']]['pindah'] += $p_masuk_hrid['pin'];
                $ruangan[$rs2->fields['room_prefix']]['pasien'] += $p_masuk_hrid['msk'] + $p_masuk_hrid['pin'] + $jml_p_sebelum_bln_hrid;
                $ruangan[$rs2->fields['room_prefix']]['hidup'] += $p_keluar_hrid['hdp'];
                $ruangan[$rs2->fields['room_prefix']]['rujuk'] += $p_keluar_hrid['rujuk'];
                $ruangan[$rs2->fields['room_prefix']]['mtk2'] += $p_keluar_hrid['mtk2'];
                $ruangan[$rs2->fields['room_prefix']]['mtl2'] += $p_keluar_hrid['mtl2'];
                $ruangan[$rs2->fields['room_prefix']]['dpin'] += $p_keluar_hrid['dpin'];
                $ruangan[$rs2->fields['room_prefix']]['keluar'] += $jml_p_keluar_hrid;
                $ruangan[$rs2->fields['room_prefix']]['lama_rawat'] += $lama_dirawat_hrid;
                $ruangan[$rs2->fields['room_prefix']]['hari_perawatan'] += $allpasienhari_rawat_hrid;
                $ruangan[$rs2->fields['room_prefix']]['bor'] += round($bor_hrid, 2);
                $ruangan[$rs2->fields['room_prefix']]['los'] += round($los_hrid, 2);
                $ruangan[$rs2->fields['room_prefix']]['toi'] += round($toi_hrid, 2);
                $ruangan[$rs2->fields['room_prefix']]['bto'] += round($bto_hrid, 2);
                $ruangan[$rs2->fields['room_prefix']]['ndr'] += round($ndr_hrid, 2);
                $ruangan[$rs2->fields['room_prefix']]['gdr'] += round($gdr_hrid, 2);

                if ($rs2->fields['jml_bed'] != 0) {
                    $kelas[$rs2->fields['room_prefix']][$hcid_id]['class_name'] = $class_name;
                    $kelas[$rs2->fields['room_prefix']][$hcid_id]['jml_bed'] += $rs2->fields['jml_bed'];
                    $kelas[$rs2->fields['room_prefix']][$hcid_id]['before'] += $jml_p_sebelum_bln_hrid;
                    $kelas[$rs2->fields['room_prefix']][$hcid_id]['masuk'] += $p_masuk_hrid['msk'];
                    $kelas[$rs2->fields['room_prefix']][$hcid_id]['pindah'] += $p_masuk_hrid['pin'];
                    $kelas[$rs2->fields['room_prefix']][$hcid_id]['pasien'] += $p_masuk_hrid['msk'] + $p_masuk_hrid['pin'] + $jml_p_sebelum_bln_hrid;
                    $kelas[$rs2->fields['room_prefix']][$hcid_id]['hidup'] += $p_keluar_hrid['hdp'];
                    $kelas[$rs2->fields['room_prefix']][$hcid_id]['rujuk'] += $p_keluar_hrid['rujuk'];
                    $kelas[$rs2->fields['room_prefix']][$hcid_id]['mtk2'] += $p_keluar_hrid['mtk2'];
                    $kelas[$rs2->fields['room_prefix']][$hcid_id]['mtl2'] += $p_keluar_hrid['mtl2'];
                    $kelas[$rs2->fields['room_prefix']][$hcid_id]['dpin'] += $p_keluar_hrid['dpin'];
                    $kelas[$rs2->fields['room_prefix']][$hcid_id]['keluar'] += $jml_p_keluar_hrid;
                    $kelas[$rs2->fields['room_prefix']][$hcid_id]['lama_rawat'] += $lama_dirawat_hrid;
                    $kelas[$rs2->fields['room_prefix']][$hcid_id]['hari_perawatan'] += $allpasienhari_rawat_hrid;
                    $kelas[$rs2->fields['room_prefix']][$hcid_id]['bor'] += round($bor_hrid, 2);
                    $kelas[$rs2->fields['room_prefix']][$hcid_id]['los'] += round($los_hrid, 2);
                    $kelas[$rs2->fields['room_prefix']][$hcid_id]['toi'] += round($toi_hrid, 2);
                    $kelas[$rs2->fields['room_prefix']][$hcid_id]['bto'] += round($bto_hrid, 2);
                    $kelas[$rs2->fields['room_prefix']][$hcid_id]['ndr'] += round($ndr_hrid, 2);
                    $kelas[$rs2->fields['room_prefix']][$hcid_id]['gdr'] += round($gdr_hrid, 2);
                }

                $rs2->MoveNext();
            }

            //icep
            $VT_JTT += round($jml_bed, 2);
            $VT_JPS += round($jml_p_sebelum_bln, 2);
            $VT_JPM += round($p_masuk['msk'], 2);
            $VT_JPP += round($p_masuk['pin'], 2);
            $VT_JP += round($p_masuk['msk'] + $p_masuk['pin'] + $jml_p_sebelum_bln, 2);
            $VT_PKH += round($p_keluar['hdp'], 2);
            $VT_KMK24 += round($p_keluar['mtk2'], 2);
            $VT_KML24 += round($p_keluar['mtl2'], 2);
            $VT_PKRUJUK += round($p_keluar['rujuk']);
            $TOTjml_bed += $jml_bed;
            $TOTjml_p_sebelum_bln += $jml_p_sebelum_bln;
            $TOTallpasienlmrwt += $allpasienhari_rawat;
            $TOTjml_p_keluar_hm += $jml_p_keluar_hm;
            $TOTlama_dirawat += $lama_dirawat;
            $TOTp_keluar_mtl2 += $p_keluar['mtl2'];
            $TOTp_keluar_mtk2 += $p_keluar['mtk2'];

            $rs->MoveNext();
        }

        $VT_HR = 0;
        foreach ($ruangan as $data => $nilai) {
            $dinten2 = $nilai['jml_bed'] * $jml_hari;
            $nilai['jmlk_r'] = $nilai['keluar'] + $nilai['dpin'];

            $nilai['bor'] = ($nilai['hari_perawatan'] && $dinten2 != 0) ? ($nilai['hari_perawatan'] / $dinten2 ) * 100 : 0;
            $nilai['bor'] = round($nilai['bor'], 2);
            $nilai['los'] = ($nilai['jmlk_r'] != 0) ? $nilai['lama_rawat'] / $nilai['jmlk_r'] : 0;
            $nilai['los'] = round($nilai['los'], 2);
            $nilai['toi'] = ($nilai['jmlk_r'] != 0) ? ($dinten2 - $nilai['hari_perawatan']) / $nilai['jmlk_r'] : 0;
            $nilai['toi'] = round($nilai['toi'], 2);
            $nilai['bto'] = ($nilai['jml_bed'] != 0) ? ($nilai['jmlk_r'] / $nilai['jml_bed']) : 0;
            $nilai['bto'] = round($nilai['bto'], 2);
            $nilai['ndr'] = ($nilai['jmlk_r'] != 0) ? ($nilai['mtl2'] / $nilai['jmlk_r']) * 1000 : 0;
            $nilai['ndr'] = round($nilai['ndr'], 2);
            $nilai['gdr'] = ($nilai['jmlk_r'] != 0) ? (($nilai['mtl2'] + $nilai['mtk2']) / $nilai['jmlk_r']) * 1000 : 0;
            $nilai['gdr'] = round($nilai['gdr'], 2);

            $VT_DINTEN2 += $dinten2;
            $VT_JBED += $nilai['jml_bed'];
            $VT_LR += $nilai['lama_rawat'];
            $VT_HR += $nilai['hari_perawatan'];
            $VT_PKPIN += round($nilai['dpin'], 2);
            $VT_JMLK += round($nilai['jmlk_r'], 2);
            $VT_KMK24_R += $nilai['mtk2']; // mati <=48 jam
            $VT_KML24_R += $nilai['mtl2']; // mati >48 jam
            $VT_PAS_D += $nilai['mtl2'] + $nilai['mtk2'];
                
            if(!empty($kelas[$data]))
                foreach($kelas[$data] as $data2 => $nilai2) {
                    $dinten2 = $nilai2['jml_bed'] * $jml_hari;
                    $nilai2['jmlk_r'] = $nilai2['keluar'] + $nilai2['dpin'];

                    $nilai2['bor'] = ($nilai2['hari_perawatan'] && $dinten2 != 0) ? ($nilai2['hari_perawatan'] / $dinten2) * 100 : 0;
                    $nilai2['bor'] = round($nilai2['bor'], 2);
                    $nilai2['los'] = ( $nilai2['jmlk_r'] != 0) ? $nilai2['lama_rawat'] / $nilai2['jmlk_r'] : 0;
                    $nilai2['los'] = round($nilai2['los'], 2);
                    $nilai2['toi'] = ( $nilai2['jmlk_r'] != 0) ? ($dinten2 - $nilai2['hari_perawatan']) /  $nilai2['jmlk_r'] : 0;
                    $nilai2['toi'] = round($nilai2['toi'], 2);
                    $nilai2['bto'] = ($nilai2['jml_bed'] != 0) ? $nilai2['jmlk_r'] / $nilai2['jml_bed'] : 0;
                    $nilai2['bto'] = round($nilai2['bto'], 2);
                    $nilai2['ndr'] = ( $nilai2['jmlk_r'] != 0) ? ($nilai2['mtl2'] / $nilai2['jmlk_r']) * 1000 : 0;
                    $nilai2['ndr'] = round($nilai2['ndr'], 2);
                    $nilai2['gdr'] = ( $nilai2['jmlk_r'] != 0) ? (($nilai2['mtl2'] + $nilai2['mtk2']) / $nilai2['jmlk_r']) * 1000 : 0;
                    $nilai2['gdr'] = round($nilai2['gdr'], 2);
                }
        }

        $totBOR = ($VT_HR && $VT_DINTEN2 != 0) ? ($VT_HR / $VT_DINTEN2) * 100 : 0;

        $totLOS = ($VT_JMLK != 0) ? $VT_LR / $VT_JMLK : 0;

        $totTOI = ($VT_JMLK != 0) ? ($VT_DINTEN2 - $VT_HR) / $VT_JMLK : 0 ;

        $totBTO = ($VT_JBED != 0) ? $VT_JMLK / $VT_JBED : 0;

        $TOTa = ($VT_JBED * $jml_hari) - $VT_HR;
        $TOTb = $VT_JMLK;

        $totNDR = ($VT_JMLK != 0) ? ($VT_KML24_R / $VT_JMLK) * 1000 : 0;

        $totGDR = ($VT_JMLK != 0) ? ($$VT_PAS_D / $VT_JMLK) * 1000 : 0;

        return array('status' => '1', 'bor' => round($totBOR, 2), 'los' => round($totLOS, 2), 'toi' => round($totTOI, 2), 'bto' => round($totBTO, 2));
    } /*}}}*/
}
?>
