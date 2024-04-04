<?php
/**
 * Luki R <luki@terakorp.com>
 * Last edited by luki on 2003-12-28
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
loadClass('jpgraph');

class Graph_Report extends Modules
{
  var $tpl     = "";
  var $modname = "Graph_Report";
	var $errmsg  = "";

  //parameter 'base' is a caller class that extends base class
  function graph_report(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("graph_report: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("graph_report: no submenu '$submenu' function");
    return $this;
  }/*}}}*/

  function sub_view_flow($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('module_flow.html');
    $tpl->assign('IMG','images/graph_report_flow.png');
    $this->tpl =& $tpl;
	}/*}}}*/

  function sub_graph_report_menu($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("top_menu.html");
    $tpl->defineDynamicBlock('lst');
    $menus = array(
      $base->getLang('General Ledger') => '?mod=graph_report_gl&' . MYSID,
      $base->getLang('Lap. Graph_Report') => '?mod=graph_report_report&cmd=graph_report_report_main&' . MYSID,
      $base->getLang('Setup System')=> '?mod=graph_report_setup_system&cmd=list_special_trans&' . SID,
      $base->getLang('Pembayaran Dokter') => '?mod=graph_report_doctor_payment&cmd=list_unbilled&' . MYSID,
			$base->getLang('Pembayaran Perawat') => '?mod=graph_report_doctor_payment&cmd=list_unbilled&nurse=yes&' . MYSID,
			$base->getLang('Pendapatan Lab') => '?mod=graph_report_doctor_payment&cmd=pendapatan_lab&' . MYSID,
			$base->getLang('Lap. Operasional') => '?mod=report_graph_report&' . MYSID,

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
		else return $this->sub_view_flow($base);
	}/*}}}*/

  function sub_kunjungan_poly($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('graph_kunjungan_poly.html');
    $base->kcfg['debug_level'] = 2;

	$tpl->assign(array(
		'Keterangan'=>$base->getlang('Keterangan'),
		'Tutup'=>$base->getlang('Tutup'),
		'Tampil'=>$base->getlang('Tampil'),
		'Tahun'	=> $base->getlang('Tahun'),
		'Data_Sedang_Diproses'=> $base->getlang('Data sedang Diproses'),
		));



    $y = $this->get_var('y',date('Y'));
    $m1 = $this->get_var('m1',date('m'));
    $m2 = $this->get_var('m2',date('m'));
    $did = $this->get_var('did',0);

    $sql = "SELECT name_formal,did FROM department WHERE is_sub_dept='t'";
    $rs = $base->dbquery($sql);

    
    $tpl->Assign(array(
      'OY'  => dateparse::get_combo_option_year($y,$y-5,date('Y')),
      'OM1' => dateparse::get_combo_option_month_long($m1),
      'OM2' => dateparse::get_combo_option_month_long($m2),
      'SID' => MYSID,
      'SPOLY' => $rs->getMenu2('did',$did,false,false,0,'class=textbox'),
      'MOD' => 'kunjungan_poly',
      'TITLE' => $base->getlang('Grafik Trend Kunjungan Poliklinik'),
    ));

    if ($this->get_var('do_report') == '')
    {
      $tpl->defineDynamicBlock('img');
      $tpl->assign('img','');
      return $this->tpl = $tpl;
    }

/*    
    $sql = "SELECT 
              to_char(a.reg_date,'Mon/W'),
              COUNT(a.current_dept_nr) as jumlah,
              b.name_formal
            FROM regpatient a,department b
            WHERE 
              a.current_dept_nr=b.did AND b.is_sub_dept='t' AND
              date_part('year',a.reg_date)='$y' AND
              (date_part('month',a.reg_date)='$m1' OR date_part('month',a.reg_date)='$m2') AND
              a.current_dept_nr=%s
            GROUP BY a.current_dept_nr,1,date_part('year',a.reg_date),b.name_formal
            ORDER BY 1";
*/              
    $sql= $sql . " AND did=$did";
    $rs = $base->dbquery($sql);
    $deptname = $rs->fields['name_formal'];
    
    $sql = "SELECT 
              date_part('month',a.reg_date),
              COUNT(a.current_dept_nr) as jumlah
            FROM regpatient a,department b
            WHERE 
              a.current_dept_nr=b.did AND b.is_sub_dept='t' AND b.did='$did' AND
              (date_part('year',a.reg_date)='$y') AND a.current_dept_nr=%s
            GROUP BY a.current_dept_nr,1,date_part('year',a.reg_date),b.name_formal
            ORDER BY 1";

    //begin create graph line
    $data = new JPGraph;
    $data->rawdata->tipe = "3dbar";
    $data->rawdata->title = "Trend ".$base->getLang('Kunjungan')."&nbsp;"." $deptname ".$base->getLang('tahun')." $y";
    $data->rawdata->xtitle = "";
    $data->rawdata->ytitle = "".$base->getLang('Jumlah Kunjungan')."";
    $sqld = "SELECT did FROM department WHERE is_sub_dept='t' AND did='$did'";
    $rsd = $base->dbquery($sqld);
    while (!$rsd->EOF)
    {
      $sqlc = sprintf($sql,$rsd->fields['did']);
      $data->add_sql($sqlc,$base,true);
      $rsd->moveNext();
    }
    $data->rawdata->margin = array(40,40,20,40);
    $data->rawdata->imgsize = array(680,300);
    $data->rawdata->tick = 2;
    //$tpl->Assign('IMG',$data->get_link());
    
	$tpl->Assign(array(
		'IMGURL'	=>	'<img src="'.$data->get_url_link().'" onLoad="mywait.innerHTML=\'\';return true;">'
		));
	//$tpl->Assign('IMGURL',$data->get_url_link());
 
    
	
		
		
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_pie_kunjungan_poly($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('graph_kunjungan_poly.html');

    $y = $this->get_var('y',date('Y'));
/*          
    $m1 = $this->get_var('m1',date('m'));
    $m2 = $this->get_var('m2',date('m'));
*/      

    
	$tpl->assign(array(
		'Keterangan'=>$base->getlang('Keterangan'),
		'Tutup'=>$base->getlang('Tutup'),
		'Tampil'=>$base->getlang('Tampil'),
		'Tahun'	=> $base->getlang('Tahun'),
		'Data_Sedang_Diproses'	=> $base->getlang('Data Sedang Diproses'),
		));
	
	
	
    $tpl->Assign(array(
      'OY'  => dateparse::get_combo_option_year($y,$y-5,date('Y')),
/*          
      'OM1' => dateparse::get_combo_option_month_long($m1),
      'OM2' => dateparse::get_combo_option_month_long($m2),
*/      
      'SID' => MYSID,
      'SPOLY' => '',
      'MOD' => 'pie_kunjungan_poly',
      'TITLE' => $base->getLang('Grafik Perbandingan Kunjungan Poliklinik'),
    ));

    if ($this->get_var('do_report') == '')
    {
      $tpl->defineDynamicBlock('img');
      $tpl->assign('img','');
      return $this->tpl = $tpl;
    }

    $sql = "SELECT 
      a.current_dept_nr,
              COUNT(a.current_dept_nr) as jumlah
                ,b.name_formal
            FROM regpatient a,department b
            WHERE 
              a.current_dept_nr=b.did AND b.is_sub_dept='t' AND
              (date_part('year',a.reg_date)='$y')
            GROUP BY a.current_dept_nr,b.name_formal ORDER BY b.name_formal";

	$rs_2=$base->dbquery($sql);
	
	if($rs_2->EOF)
	{
		$tpl->assign(array(
			'Data_Sedang_Diproses'=>$base->getlang('Tidak Ada Data'),
			'IMGURL'=>$base->getlang(''),
			));
			
		
	}
	else
	{
    //begin create graph line // BRAW
    $data = new JPGraph;
    $data->rawdata->tipe = "3dpie";
    $data->rawdata->title = "".$base->getLang('Perbandingan Kunjungan Poliklinik thn')." $y";
    $data->rawdata->ytitle = "";
    $data->rawdata->ydata = array();
    $data->rawdata->ytitle = "".$base->getLang('Jumlah Kunjungan')."";
    $data->add_sql($sql,$base,false); //$data->add_sql($sqlc,$base,true);
   $data->rawdata->margin = array(40,40,10,40);
    $data->rawdata->center = 0.35;
    $data->rawdata->size = 0.5;
     $data->rawdata->angle = 65;
    $data->rawdata->theme = 'earth';
    $data->rawdata->imgsize = array(780,310);
    $data->rawdata->tick = 4;
    $tpl->Assign(array(
		'IMGURL'	=>	'<img src="'.$data->get_url_link().'" onLoad="mywait.innerHTML=\'\';return true;">'
		));
    //$tpl->Assign('IMG',$data->get_link());
 	}
    
    $this->tpl = $tpl;
  }/*}}}*/

  /** grah statistik rawat inap */
  function sub_bar_stat_rawin($base)/*{{{*/
  {
  	#$base->db->debug = true;
    loadClass('modules.report');
    $tpl = $base->_get_tpl('graph_kunjungan_poly.html');
    $base->kcfg['debug_level'] = 2;


	$tpl->assign(array(
		'Keterangan'=>$base->getlang('Keterangan'),
		'Tutup'=>$base->getlang('Tutup'),
		'Tampil'=>$base->getlang('Tampil'),
		'Tahun'	=> $base->getlang('Tahun'),
		'Data_Sedang_Diproses'=> $base->getlang('Data Sedang Diproses'),
		));
	


    $y  = $this->get_var('y',date('Y'));
    $yy = $y+1;
    $m1 = $this->get_var('m1',date('m'));
    $m2 = $this->get_var('m2',date('m'));
    $did = $this->get_var('did',0);
    
    $tpl->Assign(array(
      'OY'  => dateparse::get_combo_option_year($y,$y-5,date('Y')),
      'OM1' => dateparse::get_combo_option_month_long($m1),
      'OM2' => dateparse::get_combo_option_month_long($m2),
      'SID' => MYSID,
      'SPOLY' => "",
      'MOD' => 'bar_stat_rawin',
      'TITLE' => $base->getLang('Grafik Statistik Rawat Inap'),
    ));

    if ($this->get_var('do_report') == '')
    {
      $tpl->defineDynamicBlock('img');
      $tpl->assign('img','');
      return $this->tpl = $tpl;
    }

    //begin create graph line
    $data = new JPGraph;
    $data->rawdata->tipe = "3dbar";
    $data->rawdata->title = "B.O.R Rawat Inap per Triwulan thn. $y";
    $data->rawdata->xtitle = "Triwulan";
    $data->rawdata->ytitle = "Persentase";
    $sqlc = "SELECT class_name,hcid FROM hotel_class WHERE is_temp_closed='f' ORDER BY hcid";
    $rs = $base->dbquery($sqlc);
    $rs->moveFirst();

    $arr  = array();
    $vals = array();
    $i = 0;
    while (!$rs->EOF)
    {
      $sql = "
        SELECT (SELECT COUNT(c.hbid) FROM hotel_bed c,hotel_room d
          WHERE c.is_temporary_closed='f' AND c.hrid=d.hrid AND d.hcid=a.hcid AND c.is_del='f'
          ) AS jml_bed
        FROM hotel_class a 
        WHERE a.hcid='{$rs->fields['hcid']}' AND a.is_temp_closed='f'
      ";
      $rs_tt = $base->dbquery($sql);
      $arr[$i]['jmlbed'] = $rs_tt->fields['jml_bed'];
      $arr[$i]['kelas'] = $rs->fields['class_name'];
      $arr[$i]['hcid']  = $rs->fields['hcid'];
      //utk data semester
      $vals[$rs->fields['hcid']][0] = 0;
      $vals[$rs->fields['hcid']][1] = 0;

      $rs->moveNext();
      $i++;
    }
    
    //group by quarter
    $sql = "SELECT 
              hcid,SUM(jumlah) AS jumlah,
              date_part('quarter',a.tanggal) AS mod_bln
            FROM v_rep_bor a
            WHERE
              a.tanggal >= $y AND 
              a.tanggal < $yy
            GROUP BY 1,3";
    //$rs = $base->dbquery($sql);
    #print $sql;
    $rs = $base->db->CacheExecute(1800,$sql);

    if ($rs) {
      while (!$rs->EOF)
      {
        $num = intval($rs->fields['mod_bln'])-1;
        $vals[$rs->fields['hcid']][$num] += $rs->fields['jumlah'];
        $rs->moveNext();
      }
    }

    //jumlah hari ...
    $sqlc = "SELECT 
              (date('$y-04-01')-date('$y-01-01')) AS cawu1,
              (date('$y-07-01')-date('$y-04-01')) AS cawu2,
              (date('$y-10-01')-date('$y-07-01')) AS cawu3,
              (date('$yy-01-01')-date('$y-10-01')) AS cawu4
            ";
    $rsc = $base->dbquery($sqlc);
    /*
	echo '<pre>';
    print_r($vals);
	echo '</pre>';
	
	echo '<pre>';
    print_r($arr);
	echo '</pre>';
	*/
    $arrs   = array();
    foreach ($arr as $k=>$v)
    {
      $datas  = array();
      $arrs[] = $v['kelas'];
      if ($v['jmlbed'] != 0)
      {
	  	#echo $v['hcid'].'<br>';
        //$datas[] = (@intval($vals[$v['hcid']][0]));
        //$datas[] = (@intval($vals[$v['hcid']][1]));
        $datas[] = (@intval($vals[$v['hcid']][0])/($rsc->fields['cawu1']*$v['jmlbed'])) * 100;
        $datas[] = (@intval($vals[$v['hcid']][1])/($rsc->fields['cawu2']*$v['jmlbed'])) * 100;
        $datas[] = (@intval($vals[$v['hcid']][2])/($rsc->fields['cawu3']*$v['jmlbed'])) * 100;
        $datas[] = (@intval($vals[$v['hcid']][3])/($rsc->fields['cawu4']*$v['jmlbed'])) * 100;
		#echo '(@intval('.$vals[$v['hcid']][0].')/('.$rsc->fields['cawu1'].'*'.$v['jmlbed'].')) * 100<br>';
      }
      else
      {
	  	
        $datas[] = 0;
        $datas[] = 0;
        $datas[] = 0;
        $datas[] = 0;
      }
      
      $data->add($datas);
    }

    $data->rawdata->margin = array(40,150,20,30);
    $data->rawdata->imgsize = array(780,320);
    $data->rawdata->tick = 2;
    $data->rawdata->legends = $arrs;
    //$tpl->Assign('IMG',$data->get_link());
	#echo '<pre>';
	#print_r($data->rawdata);
	#echo '</pre>';
    $tpl->Assign('IMGURL' , '<img src="'.$data->get_url_link().'" onLoad="mywait.innerHTML=\'\';return true;">');
     
    $this->tpl = $tpl;
  }/*}}}*/

  /* grah perbandingan jumlah pasien perusahaan */
  function sub_pie_patient_ifirm($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('graph_patient_ifirm.html');

    $y = $this->get_var('y',date('Y'));
/*          
    $m1 = $this->get_var('m1',date('m'));
    $m2 = $this->get_var('m2',date('m'));
*/      

	$tpl->assign(array(
		'Keterangan'=>$base->getlang('Keterangan'),
		'Tutup'=>$base->getlang('Tutup'),
		'Tampil'=>$base->getlang('Tampil'),
		'Tahun'	=> $base->getlang('Tahun'),
		'Data_Sedang_Diproses'=> $base->getlang('Data Sedang Diproses'),
		));
	

    
    $tpl->Assign(array(
      'OY'  => dateparse::get_combo_option_year($y,$y-5,date('Y')),
/*          
      'OM1' => dateparse::get_combo_option_month_long($m1),
      'OM2' => dateparse::get_combo_option_month_long($m2),
*/      
      'SID' => MYSID,
      'SPOLY' => '',
      'MOD' => 'pie_patient_ifirm',
      'TITLE' => $base->getLang('Grafik Perbandingan Kunjungan Pasien Perusahaan'),
    ));

    if ($this->get_var('do_report') == '')
    {
      $tpl->defineDynamicBlock('img');
      $tpl->assign('img','');
      return $this->tpl = $tpl;
    }

    $sql = "(SELECT a.ifirm_id, COUNT(a.ifirm_id) as jumlah, b.ifirm_name 
      FROM regpatient a,insurance_firm b 
      WHERE a.ifirm_id=b.ifirm_id AND a.firm_member IS NULL AND (date_part('year',a.reg_date)='$y')
      GROUP BY  a.ifirm_id,b.ifirm_name ORDER BY a.ifirm_id)
      UNION
      (SELECT a.ifirm_id, COUNT(a.ifirm_id) as jumlah, b.ifirm_name 
       FROM regpatient a,insurance_firm b 
       WHERE a.firm_member=b.ifirm_id AND (date_part('year',a.reg_date)='$y') 
       GROUP BY  a.ifirm_id,b.ifirm_name ORDER BY a.ifirm_id)";
    //echo $sql;
	$rs_2=$base->dbquery($sql);
	
	if($rs_2->EOF)
	{
		$tpl->assign(array(
			'Data_Sedang_Diproses'=>$base->getlang('Tidak Ada Data'),
			'IMGURL'=>$base->getlang(''),
			));
			
		
	}
	else
	{
    //begin create graph line
    $data = new JPGraph;
    $data->rawdata->tipe = "3dpie";
    $data->rawdata->title = "".$base->getLang('Grafik perbandingan Kunjungan Pasien Perusahaan').". $y";
    $data->rawdata->ytitle = "";
    $data->rawdata->ydata = array();
    //$data->rawdata->ytitle = "Jumlah Kunjungan";
    $data->add_sql($sql,$base,false);
    //$data->rawdata->margin = array(40,40,10,40);
    $data->rawdata->center = 0.35;
    $data->rawdata->size = 0.5;
    $data->rawdata->angle = 65;
    $data->rawdata->theme = 'sand';
    $data->rawdata->imgsize = array(780,310);
    $data->rawdata->tick = 4;
   	
	 $tpl->Assign(array(
		'IMGURL'	=>	'<img src="'.$data->get_url_link().'" onLoad="mywait.innerHTML=\'\';return true;">'
		));
   
   
    //$tpl->Assign('IMG',$data->get_link());
 	}
    
    $this->tpl = $tpl;
  }/*}}}*/

	//report graph sensus
	function sub_patient_comparison_chart($base)/*{{{*/
	{
	
		//$base->db->debug = true;
	
		include("graph/FusionCharts.php");		
		include 'graph/FC_Colors.php';
		
		$m=$this->get_var('m');		
		$y=$this->get_var('y');
		
		$tpl = $base->_get_tpl("patient_comparison_chart.html");
		$tpl->defineDynamicBlock('data');
		$tpl->defineDynamicBlock('data2');
		$tpl->defineDynamicBlock('data3');
		$tpl->defineDynamicBlock('data4');
		
		$dp = new dateparse;
		$dt = $this->fill_date_options($base,$tpl);		
		
		
		if (!$m) $m=date("n");
		if (!$y) $y=date("Y");
		$tpl->assign('m',$m);
	    $tpl->assign('y',$y);
		$d1=1;
		if (intval($y)%4==0) {//tahun kabisat
			if (intval($m)%2==0){
				(intval($m)==2)?($d2=29):($d2=30);
			}
			else{
				$d2=31;
			}				
		}
		else{			
			if (intval($m)%2==0){
				(intval($m)==2)?($d2=28):($d2=30);
			}
			else{
				$d2=31;
			}
		}
		
		$day = date('d',mktime(0,0,0,$m+1,0,$y));
		$month = date('F',mktime(0,0,0,$m+1,0,$y));		
		
	 	$i=1;
		for($i==1;$i<=$day;$i++){			
			$tpl->assignDynamic('data3', array(
				'name1'	=> $i,						
			));	
			$tpl->parseConcatDynamic('data3');
		}
		
		$tpl->assign(array(
			'REPORT'  	=> strtoupper($base->getLang('Laporan')),
			'TITLE' 	=> $base->getLang('Sensus Pasien'),
			'Date'  	=> $base->getLang('Tanggal'),
			'PERIODA'  => $base->getLang('Periode'),
			'MONTH'  	=> $base->getLang('Bulan'),
			'QTY'  		=> $base->getLang('Jumlah'),
			'Tampil'	=> $base->getLang('Tampil'),
		));
		
		$j=1;			
		while($j<=$day)
		{								
				$date = mktime(0, 0, 0,$m ,$j , $y);		
				$tg = date("j-n-Y",$date);
					
				//$base ->db->debug =true;
				$sql = "SELECT count(regpid) as qty FROM regpatient where current_dept_nr ='5' and   date(reg_date) = '$tg' ";
				$rs = $base->dbQuery($sql);
		
				$tpl->assignDynamic('data',array(
					'VALUE' =>$rs->fields['qty'],
					'COLOR' => $strColor[2],
				 ));
				 
				$tpl->parseConcatDynamic('data');
				
				$sql2 = "SELECT count(regpid) as qty FROM regpatient where current_dept_nr in (select did from department where dept_type = '0' and (did != '18' and did != '61') ) and  date(reg_date) = '$tg' and doctor_id is not null ";
				$rs2 = $base->dbQuery($sql2);
				//$base ->db->debug =false;
				$tpl->assignDynamic('data2',array(
					 'VALUE' => $rs2->fields['qty'],
					 'COLOR' => $strColor[1],
				 ));
				 
				$tpl->parseConcatDynamic('data2');
				
				$sql3 = "SELECT count(regpid) as qty FROM regpatient where current_dept_nr = '18' and pid > '0'  and date(reg_date) = '$tg' ";
				$rs3 = $base->dbQuery($sql3);
				//$base ->db->debug =false;
				$tpl->assignDynamic('data4',array(
					 'VALUE' => $rs3->fields['qty'],
					 'COLOR' => $strColor[3],
				 ));
				 
				$tpl->parseConcatDynamic('data4');
				$j++;
		 }
		$this->tpl = $tpl;	
	} /*}}}*/
	
	function sub_inpatient_comparison_chart($base)/*{{{*/
	{
		include("graph/FusionCharts.php");		
		include 'graph/FC_Colors.php';
		
		$m=$this->get_var('m');		
		$y=$this->get_var('y');
		
		$tpl = &$base->_get_tpl('inpatient_comparison_chart.html');
		
		$tpl->defineDynamicBlock('data');
		$tpl1 = & $tpl->defineDynamicBlock('data1');
		$tpl2 = & $tpl1->defineDynamicBlock('data2');
		
		$dp = new dateparse;
		$dt = $this->fill_date_options($base,$tpl);		
		
		
		if (!$m) $m=date("n");
		if (!$y) $y=date("Y");
		$tpl->assign('m',$m);
	    $tpl->assign('y',$y);
		$d1=1;
		if (intval($y)%4==0) {//tahun kabisat
			if (intval($m)%2==0){
				(intval($m)==2)?($d2=29):($d2=30);
			}
			else{
				$d2=31;
			}				
		}
		else{			
			if (intval($m)%2==0){
				(intval($m)==2)?($d2=28):($d2=30);
			}
			else{
				$d2=31;
			}
		}
		
		$day = date('d',mktime(0,0,0,$m+1,0,$y));
		$month = date('F',mktime(0,0,0,$m+1,0,$y));		
		
	 	$i=1;
		for($i==1;$i<=$day;$i++){			
			$tpl->assignDynamic('data', array(
				'name1'	=> $i,						
			));	
			$tpl->parseConcatDynamic('data');
		}
		
		$tpl->assign(array(
			'REPORT'  	=> strtoupper($base->getLang('Laporan')),
			'TITLE' 	=> $base->getLang('Sensus Pasien'),
			'Date'  	=> $base->getLang('Tanggal'),
			'PERIODA'  => $base->getLang('Periode'),
			'MONTH'  	=> $base->getLang('Bulan'),
			'QTY'  		=> $base->getLang('Jumlah'),
			'Tampil'	=> $base->getLang('Tampil'),
		));
		
		$sql = "SELECT b.hcid,b.class_name  FROM  hotel_class b where b.is_temp_closed  = 'f'";
		$rs = $base->dbQuery($sql);
		
		$a=1;
		while(!$rs->EOF)
		{
			 $tpl->assignDynamic('data1',array(
						 'VSNAME' => $rs->fields['class_name'],
						 'VCOLOR' => $strColor[$a],
			 )); 
			 
			 			
			$j=1;			
			while($j<=$day)
			{								
					$date = mktime(0, 0, 0,$m ,$j , $y);		
					$tg = date("j-n-Y",$date);
					
					 $sql2 = "SELECT count(regpid) as qty FROM regpatient where current_dept_nr ='5' and current_bed_nr in (select a.hbid from hotel_bed a,hotel_room b  where a.hrid = b.hrid and hcid = '".  $rs->fields['hcid'] ."') and  date(reg_date) = '$tg' ";
					$rs2 = $base->dbQuery($sql2);
					 
					 $tpl1->assignDynamic('data2',array(
						 'VVALUE' => $rs2->fields['qty'],
						 'COLOR' => $strColor[$a],
					)); 
					 
					  $tpl1->parseConcatDynamic('data2');
					 $j++;
			 }
			 
			 $tpl->parseConcatDynamic('data1');
			 $tpl2->emptyparsedpage();
			 $rs->moveNext();
			 $a++;
		}
		$this->tpl = $tpl;	
	} /*}}}*/
	
	function sub_region_comparison_chart($base)/*{{{*/
	{
		include("graph/FusionCharts.php");		
		include 'graph/FC_Colors.php';
		
		$m=$this->get_var('m');		
		$y=$this->get_var('y');
		
		$tpl = &$base->_get_tpl('patient_region_comparison_chart.html');
		
		$tpl->defineDynamicBlock('data');
		$tpl1 = & $tpl->defineDynamicBlock('data1');
		$tpl2 = & $tpl1->defineDynamicBlock('data2');
		
		$dp = new dateparse;
		$dt = $this->fill_date_options($base,$tpl);		
		
		
		if (!$m) $m=date("n");
		if (!$y) $y=date("Y");
		$tpl->assign('m',$m);
	    $tpl->assign('y',$y);
		$d1=1;
		if (intval($y)%4==0) {//tahun kabisat
			if (intval($m)%2==0){
				(intval($m)==2)?($d2=29):($d2=30);
			}
			else{
				$d2=31;
			}				
		}
		else{			
			if (intval($m)%2==0){
				(intval($m)==2)?($d2=28):($d2=30);
			}
			else{
				$d2=31;
			}
		}
		
		$day = date('d',mktime(0,0,0,$m+1,0,$y));
		$month = date('F',mktime(0,0,0,$m+1,0,$y));		
		
	 	$i=1;
		for($i==1;$i<=$day;$i++){			
			$tpl->assignDynamic('data', array(
				'name1'	=> $i,						
			));	
			$tpl->parseConcatDynamic('data');
		}
		
		$tpl->assign(array(
			'REPORT'  	=> strtoupper($base->getLang('Laporan')),
			'TITLE' 	=> $base->getLang('Sensus Pasien'),
			'Date'  	=> $base->getLang('Tanggal'),
			'PERIODA'  => $base->getLang('Periode'),
			'MONTH'  	=> $base->getLang('Bulan'),
			'QTY'  		=> $base->getLang('Jumlah'),
			'Tampil'	=> $base->getLang('Tampil'),
		));
		$sql = "
			select '".$base->getLang('Jakarta Pusat')."' as name , 'Jakarta Pusat' as id union
			select '".$base->getLang('Jakarta Utara')."' as name, 'Jakarta Utara' as id union
			select '".$base->getLang('Jakarta Barat')."' as name, 'Jakarta Barat' as id union
			select '".$base->getLang('Jakarta Selatan')."' as name, 'Jakarta Selatan' as id union
			select '".$base->getLang('Jakarta Timur')."' as name, 'Jakarta Timur' as id union
			select '".$base->getLang('Jabotabek')."' as name, 'Jabotabek' as id union
			select '".$base->getLang('Luar Jabotabek')."' as name, 'Luar Jabotabek' as id
			order by id desc
			";
		$rs = $base->dbQuery($sql);
		
		$a=1;
		while(!$rs->EOF)
		{
			 $tpl->assignDynamic('data1',array(
						 'VSNAME' => $rs->fields['name'],
						 'VCOLOR' => $strColor[$a],
			 )); 
			 
			 			
			$j=1;			
			while($j<=$day)
			{								
					$date = mktime(0, 0, 0,$m ,$j , $y);		
					$tg = date("j-n-Y",$date);
					
					
					 $sql2 = "SELECT count(regpid) as qty FROM regpatient where  pid in (select a.pid  from person a  where a.kabupaten = '".  $rs->fields['name'] ."') and  date(reg_date) = '$tg' ";
					$rs2 = $base->dbQuery($sql2);
					 $tpl1->assignDynamic('data2',array(
						 'VVALUE' => $rs2->fields['qty'],
						 'COLOR' => $strColor[$a],
					)); 
					 
					  $tpl1->parseConcatDynamic('data2');
					 $j++;
			 }
			 
			 $tpl->parseConcatDynamic('data1');
			 $tpl2->emptyparsedpage();
			 $rs->moveNext();
			 $a++;
		}
		$this->tpl = $tpl;	
	} /*}}}*/
	
	function sub_patient_OK_chart($base)/*{{{*/
	{
		//$base->db->debug = true;
		include("graph/FusionCharts.php");		
		include 'graph/FC_Colors.php';
		
		$m=$this->get_var('m');		
		$y=$this->get_var('y');
		$rekap=$this->get_var('rekap');
		
		$tpl = &$base->_get_tpl('OK_comparison_chart.html');
		
		$tpl->defineDynamicBlock('data');
		$tpl1 = & $tpl->defineDynamicBlock('data1');
		$tpl2 = & $tpl1->defineDynamicBlock('data2');
		
		$dp = new dateparse;
		$dt = $this->fill_date_options($base,$tpl);		
		
		
		if (!$m) $m=date("n");
		if (!$y) $y=date("Y");
		$tpl->assign('m',$m);
	    $tpl->assign('y',$y);
		$d1=1;
		if (intval($y)%4==0) {//tahun kabisat
			if (intval($m)%2==0){
				(intval($m)==2)?($d2=29):($d2=30);
			}
			else{
				$d2=31;
			}				
		}
		else{			
			if (intval($m)%2==0){
				(intval($m)==2)?($d2=28):($d2=30);
			}
			else{
				$d2=31;
			}
		}
		
		$day = date('d',mktime(0,0,0,$m+1,0,$y));
		$month = date('F',mktime(0,0,0,$m+1,0,$y));		
		
	 	$i=1;
		for($i==1;$i<=$day;$i++){			
			$tpl->assignDynamic('data', array(
				'name1'	=> $i,						
			));	
			$tpl->parseConcatDynamic('data');
		}
		
		$tpl->assign(array(
			'REPORT'  	=> strtoupper($base->getLang('Laporan')),
			'TITLE' 	=> $base->getLang('Sensus Pasien'),
			'Date'  	=> $base->getLang('Tanggal'),
			'PERIODA'  => $base->getLang('Periode'),
			'MONTH'  	=> $base->getLang('Bulan'),
			'QTY'  		=> $base->getLang('Jumlah'),
			'Tampil'	=> $base->getLang('Tampil'),
			'CHKREKAP'	=> ($rekap=='t') ? 'checked="checked"' : '',
		));
		
		if($rekap=='t')
			$sql = "SELECT null as otid, 'OPERASI' as ortype_name ";
		else
			$sql = "SELECT b.otid,b.ortype_name FROM  or_type b ORDER BY b.urutan";
			
		$rs = $base->dbQuery($sql);
		
		$a=1;
		while(!$rs->EOF)
		{
			 $tpl->assignDynamic('data1',array(
						 //'VSNAME' => $rs->fields['tipe'],
                         'VSNAME' => $rs->fields['ortype_name'],//edit icep 040613
						 'VCOLOR' => $strColor[$a],
			 )); 
			 
			 			
			$j=1;			
			while($j<=$day)
			{								
					$date = mktime(0, 0, 0,$m ,$j , $y);		
					$tg = date("j-n-Y",$date);
					
					if($rekap=='t')
						$sqladd = " ";
					else
						$sqladd = " or_type = ".$rs->fields['otid']." and  ";
						
					 $sql2 = "SELECT count(regpid) as qty 
					 		  FROM or_order 
							  WHERE ".$sqladd."
							  		date(tgl_operasi) = '$tg' ";
					$rs2 = $base->dbQuery($sql2);
					 
					 $tpl1->assignDynamic('data2',array(
						 'VVALUE' => $rs2->fields['qty'],
						 'COLOR' => $strColor[$a],
					)); 
					 
					  $tpl1->parseConcatDynamic('data2');
					 $j++;
			 }
			 
			 $tpl->parseConcatDynamic('data1');
			 $tpl2->emptyparsedpage();
			 $rs->moveNext();
			 $a++;
		}
		$this->tpl = $tpl;	
	} /*}}}*/
	
	function sub_patient_VK_chart($base)/*{{{*/
	{
		//$base->db->debug = true;
		include("graph/FusionCharts.php");		
		include 'graph/FC_Colors.php';
		
		$m=$this->get_var('m');		
		$y=$this->get_var('y');
		
		$rekap=$this->get_var('rekap');
				
		$tpl = &$base->_get_tpl('VK_comparison_chart.html');
		
		$tpl->defineDynamicBlock('data');
		$tpl1 = & $tpl->defineDynamicBlock('data1');
		$tpl2 = & $tpl1->defineDynamicBlock('data2');
		
		$dp = new dateparse;
		$dt = $this->fill_date_options($base,$tpl);		
		
		
		if (!$m) $m=date("n");
		if (!$y) $y=date("Y");
		$tpl->assign('m',$m);
	    $tpl->assign('y',$y);
		$d1=1;
		if (intval($y)%4==0) {//tahun kabisat
			if (intval($m)%2==0){
				(intval($m)==2)?($d2=29):($d2=30);
			}
			else{
				$d2=31;
			}				
		}
		else{			
			if (intval($m)%2==0){
				(intval($m)==2)?($d2=28):($d2=30);
			}
			else{
				$d2=31;
			}
		}
		
		$day = date('d',mktime(0,0,0,$m+1,0,$y));
		$month = date('F',mktime(0,0,0,$m+1,0,$y));		
		
	 	$i=1;
		for($i==1;$i<=$day;$i++){			
			$tpl->assignDynamic('data', array(
				'name1'	=> $i,						
			));	
			$tpl->parseConcatDynamic('data');
		}
		
		$tpl->assign(array(
			'REPORT'  	=> strtoupper($base->getLang('Laporan')),
			'TITLE' 	=> $base->getLang('Sensus Pasien'),
			'Date'  	=> $base->getLang('Tanggal'),
			'PERIODA'  => $base->getLang('Periode'),
			'MONTH'  	=> $base->getLang('Bulan'),
			'QTY'  		=> $base->getLang('Jumlah'),
			'Tampil'	=> $base->getLang('Tampil'),
			'CHKREKAP'	=> ($rekap=='t') ? 'checked="checked"' : '',
		));
		
		if($rekap=='t')
			$sqlfil = '';
		else
			$sqlfil = "UNION ALL
					   SELECT b.obrid,b.room_name FROM ob_room b WHERE type = 1 ";
		
		$sql = "SELECT 0 as obrid, 'PERSALINAN' as room_name
				".$sqlfil;
		$rs = $base->dbQuery($sql);
		
		$a=1;
		while(!$rs->EOF)
		{
			 $tpl->assignDynamic('data1',array(
						 'VSNAME' => $rs->fields['room_name'],
						 'VCOLOR' => $strColor[$a],
			 )); 
			 
			 			
			$j=1;			
			while($j<=$day)
			{								
					$date = mktime(0, 0, 0,$m ,$j , $y);		
					$tg = date("Y-n-j",$date);
					
					if($rekap=='t')
						$sqlfil2 = '';
					else
						$sqlfil2 = " obrid = ".$rs->fields['obrid']." and  ";
								   
					 $sql2 = "SELECT count(prstid) as qty 
					 		  FROM ob_order 
							  WHERE ".$sqlfil2."
							  		date(tgl_bersalin) = '$tg' ";
					$rs2 = $base->dbQuery($sql2);
					 
					 $tpl1->assignDynamic('data2',array(
						 'VVALUE' => $rs2->fields['qty'],
						 'COLOR' => $strColor[$a],
					)); 
					 
					  $tpl1->parseConcatDynamic('data2');
					 $j++;
			 }
			 
			 $tpl->parseConcatDynamic('data1');
			 $tpl2->emptyparsedpage();
			 $rs->moveNext();
			 $a++;
		}
		$this->tpl = $tpl;	
	} /*}}}*/
    
    function sub_barberjohnson_oldPertahun($base){/*{{{*/
    $tpl = $base->_get_tpl('grafik_johnson.html');
    $tahun    = $this->get_var('ryear',date('Y'));
	$sql = "SELECT DISTINCT to_char(gpend,'YYYY') AS thn
						FROM gl_period ORDER BY thn";
	$rs = $base->dbQuery($sql);
	$ynow = $this->get_var('ryear',date('Y'));
    
    $tahundrop = '<select name="ryear">';
    for($i=date('Y'); $i>=2010; $i-=1){
        if($i==$tahun){ $sel ='selected';}else{ $sel='';}
        $tahundrop  .= '<option value='.$i.' '.$sel.'> '.$i.'</option>';
    }
    $tahundrop .= '</select>';

	$ryear = '<select name="ryear">';
	while (!$rs->EOF)
	{
	  $sel = '';
	  $i = $rs->fields['thn'];
	  if ($i == $ynow) $sel = 'selected';
	  $ryear .= "<option value='$i' $sel>$i</option>";
	  $rs->moveNext();
	}
	$ryear .= "</select>";

        $sql        = "SELECT SUM(lamarawat) as lamarawat,
                               (SELECT COUNT(cc.hbid) FROM hotel_bed cc, hotel_room dd WHERE
                                cc.is_temporary_closed = 'f' AND cc.hrid = dd.hrid AND dd.hcid = hcid AND
                                 to_char(cc.create_time,'YYYY') <= '$tahun' AND cc.is_del = 'f'
                                 ) AS jml_bed,
                                (select count(bbb.pid) from v_pbu_class aaa left join regpatient bbb ON (aaa.regpid=bbb.regpid) 
                                                        where to_char(bbb.discharge_date,'YYYY')='$tahun') as jml_pasienhidupmati ,
                        (SELECT sum(lamarawat) + 0 AS jml_lamadirawat
                                    FROM  
                                    (SELECT ( CASE WHEN (date (exit_date) - date (start_date)) = 0 THEN 1 ELSE
                                     (date (exit_date) - date (start_date))END) as lamarawat 
                                     	FROM v_pbu_class a
                                            WHERE to_char(a.exit_date, 'YYYY') >= '$tahun' AND to_char(a.start_date, 'YYYY') <= '$tahun') AS a) as lamadirawat                                                          
                        FROM(
                          SELECT a.pid,
                                 e.regpid,
                                 f.start_date,
                                 f.exit_date,
                                 (CASE
                                    WHEN (date (f.exit_date) - date (f.start_date)) = 0 THEN 1
                                    ELSE (date (f.exit_date) - date (f.start_date))
                                  END) as lamarawat
                          FROM person a,
                               hotel_bed b,
                               hotel_room c,
                               hotel_class d,
                               regpatient e,
                               patient_bed_usage f
                          WHERE (a.pid = e.pid AND
                                e.current_bed_nr = b.hbid AND
                                b.hrid = c.hrid AND
                                c.hcid = d.hcid AND
                                e.is_discharged = 't' AND
                               to_char(e.discharge_date,'YYYY') >= '$tahun' AND
                               to_char(e.discharge_date,'YYYY') <= '$tahun' AND
                                e.is_inpatient = 't' AND
                                f.hbid = e.current_bed_nr AND
                                e.regpid = f.regpid)
                           ) AS xx
                        ";
                         echo '<pre>'.$sql.'</pre>';                        
    $rs = $base->dbquery($sql);

$jml_hari = $base->dbGetOne("select date('31-12-".$tahun."') - date('1-1-".$tahun."')");

    while(!$rs->EOF){
  //      echo $rs->fields['jml_bed'];
//        echo $jml_hari;
//        echo  $rs->fields['lamarawat'];
//        echo '<br>';
//        echo $jml_hari *  $rs->fields['jml_bed'] - $rs->fields['lamarawat'] / $rs->fields['jml_pasienhidupmati'];
        
        $bor        = ($rs->fields['jml_bed']!=0)?($rs->fields['lamarawat'] / ($rs->fields['jml_bed'] * $jml_hari)) * 100:0;
        $los        =  ($rs->fields['jml_pasienhidupmati']!=0)?$rs->fields['lamadirawat'] / $rs->fields['jml_pasienhidupmati']:0;
        $toi        =  ($rs->fields['jml_pasienhidupmati']!=0)?(($rs->fields['jml_bed'] * $jml_hari) - $rs->fields['lamarawat'] ) / $rs->fields['jml_pasienhidupmati']:0;
        $bto        =  ($rs->fields['jml_pasienhidupmati']!=0)?$rs->fields['jml_pasienhidupmati'] / $rs->fields['jml_bed']:0;
        
        
	$tpl->assign(array(
		'BOR'         => round($bor,2),
        'THN'         => $tahundrop,
        'LOS'         => round($los,2),      
        'TOI'         => round($toi,2),      
        'BTO'         => round($bto,2),      
        'MYSID'       => MYSID,
		));

//    echo 'Lama Hari Perawatan : '.$rs->fields['lamarawat'].'<br>';
//    echo 'Lama Dirawat       : '.$rs->fields['lamadirawat'].'<br>';
//    echo 'Jumlah Bed : '. $rs->fields['jml_bed'].'<br>';
//    echo 'Jumlah pasien hidup dan mati : '. $rs->fields['jml_pasienhidupmati'].'<br>';
//    echo  'Jumlah Hari dalam Setahun : '.$jml_hari;
      $rs->moveNext();
    }
                                                    
    $this->tpl = $tpl;	
    }/*}}}*/
    
    // new edit by icep 120613, di jadikan perbulan
    function sub_barberjohnson($base)/*{{{*/
    {    
        //$base->db->debug = true;	
        $tpl = $base->_get_tpl('grafik_johnson.html');
        $tahun    = $this->get_var('ryear',date('Y'));
        $m1=$m2=$this->get_var('m1',date("m"));
    	$sql = "SELECT DISTINCT to_char(gpend,'YYYY') AS thn
    						FROM gl_period ORDER BY thn";
    	$rs = $base->dbQuery($sql);
    	$ynow = $this->get_var('ryear',date('Y'));
        
        $tahundrop = '<select name="ryear">';
        for($i=date('Y'); $i>=2010; $i-=1){
            if($i==$tahun){ $sel ='selected';}else{ $sel='';}
            $tahundrop  .= '<option value='.$i.' '.$sel.'> '.$i.'</option>';
        }
        $tahundrop .= '</select>';
    
    	$ryear = '<select name="ryear">';
        
        $bln = "<select name=\"m1\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m1)."</select>\r\n";
    	while (!$rs->EOF)
    	{
    	  $sel = '';
    	  $i = $rs->fields['thn'];
    	  if ($i == $ynow) $sel = 'selected';
    	  $ryear .= "<option value='$i' $sel>$i</option>";
    	  $rs->moveNext();
    	}
    	$ryear .= "</select>";
        
        $m1 =  sprintf("%02d",$m1);// supaya jadi 2 digit


        $sql = "SELECT SUM(lamarawat) as lamarawat,
                       (SELECT COUNT(cc.hbid) FROM hotel_bed cc, hotel_room dd WHERE
                        cc.is_temporary_closed = 'f' AND cc.hrid = dd.hrid AND dd.hcid = hcid AND
                         to_char(cc.create_time,'MM-YYYY') <= '$m1-$tahun' AND cc.is_del = 'f'
                         ) AS jml_bed,
                        (select count(bbb.pid) from v_pbu_class aaa left join regpatient bbb ON (aaa.regpid=bbb.regpid) 
                                                where to_char(bbb.discharge_date,'MM-YYYY')='$m1-$tahun') as jml_pasienhidupmati ,
                (SELECT sum(lamarawat) + 0 AS jml_lamadirawat
                            FROM  
                            (SELECT ( CASE WHEN (date (exit_date) - date (start_date)) = 0 THEN 1 ELSE
                             (date (exit_date) - date (start_date))END) as lamarawat 
                             	FROM v_pbu_class a
                                    WHERE to_char(a.exit_date, 'MM-YYYY') >= '$m1-$tahun' AND to_char(a.start_date, 'MM-YYYY') <= '$m1-$tahun') AS a) as lamadirawat                                                          
                FROM(
                  SELECT a.pid,
                         e.regpid,
                         f.start_date,
                         f.exit_date,
                         (CASE
                            WHEN (date (f.exit_date) - date (f.start_date)) = 0 THEN 1
                            ELSE (date (f.exit_date) - date (f.start_date))
                          END) as lamarawat
                  FROM person a,
                       hotel_bed b,
                       hotel_room c,
                       hotel_class d,
                       regpatient e,
                       patient_bed_usage f
                  WHERE (a.pid = e.pid AND
                        e.current_bed_nr = b.hbid AND
                        b.hrid = c.hrid AND
                        c.hcid = d.hcid AND
                        e.is_discharged = 't' AND
                       -- to_char(e.discharge_date,'MM-YYYY') >= '$m1-$tahun' AND
                       -- to_char(e.discharge_date,'MM-YYYY') <= '$m2-$tahun' AND
                       to_char(e.discharge_date,'MM-YYYY') <= '$m1-$tahun' AND
                        e.is_inpatient = 't' AND
                        f.hbid = e.current_bed_nr AND
                        e.regpid = f.regpid)
                   ) AS xx
                ";
        //echo '<pre>'.$sql.'</pre>';                        

        $rs = $base->dbquery($sql);
        $jml_hari = cal_days_in_month(CAL_GREGORIAN, $m1, $tahun);
    
        while(!$rs->EOF){
            $bor        = ($rs->fields['jml_bed']!=0)?($rs->fields['lamarawat'] / ($rs->fields['jml_bed'] * $jml_hari)) * 100:0;
            $los        =  ($rs->fields['jml_pasienhidupmati']!=0)?$rs->fields['lamadirawat'] / $rs->fields['jml_pasienhidupmati']:0;
            $toi        =  ($rs->fields['jml_pasienhidupmati']!=0)?(($rs->fields['jml_bed'] * $jml_hari) - $rs->fields['lamarawat'] ) / $rs->fields['jml_pasienhidupmati']:0;
            $bto        =  ($rs->fields['jml_pasienhidupmati']!=0)?$rs->fields['jml_pasienhidupmati'] / $rs->fields['jml_bed']:0;
            
            
    	$tpl->assign(array(
    		'BOR'         => round($bor,2),
            'THN'         => $tahundrop,
            'LOS'         => round($los,2),      
            'TOI'         => round($toi,2),      
            'BTO'         => round($bto,2),      
            'MYSID'       => MYSID,
    		));
    
          $rs->moveNext();
        }
        
        
        $tpl->assign(array(
            'PERIODA' => $base->getlang('PERIODE'),
            'Tampil' => $base->getlang('Tampil'),
            'TITLE' => $base->getLang('Grafik Barber Johnson'),
            'BLN1' => $bln,
        ));
                                                        
        $this->tpl = $tpl;	
    }/*}}}*/
    
    /*
    Author  : icep@terakorp.com
    Date    : 24-06-2013
    Fungsi untuk menampilkan grafik laporan pasien meninggal perbulan, pertahun 
    */
    function sub_patient_died_chart($base)/*{{{*/
	{
		include("graph/FusionCharts.php");		
		include 'graph/FC_Colors.php';
		
		$m=$this->get_var('m');		
		$y=$this->get_var('y');
        $typechart = $this->get_var('typechart','2');
		
		$tpl = &$base->_get_tpl('patient_died_chart.html');
		
		$tpl->defineDynamicBlock('data');
		$tpl1 = & $tpl->defineDynamicBlock('data1');
		$tpl2 = & $tpl1->defineDynamicBlock('data2');
		
		$dp = new dateparse;
		$dt = $this->fill_date_options($base,$tpl);		
		
		
		if (!$m) $m=date("n");
		if (!$y) $y=date("Y");
		$tpl->assign('m',$m);
	    $tpl->assign('y',$y);
		$d1=1;
        /*
		if (intval($y)%4==0) {//tahun kabisat
			if (intval($m)%2==0){
				(intval($m)==2)?($d2=29):($d2=30);
			}
			else{
				$d2=31;
			}				
		}
		else{			
			if (intval($m)%2==0){
				(intval($m)==2)?($d2=28):($d2=30);
			}
			else{
				$d2=31;
			}
		}
		*/
		//$day = date('d',mktime(0,0,0,$m+1,0,$y));
        //cari jumlah hari nya pake ini ajah biar simple
        $day = cal_days_in_month(CAL_GREGORIAN, $m, $y);
		$month = date('F',mktime(0,0,0,$m+1,0,$y));		
		//echo $day;
	 	$i=1;
		for($i==1;$i<=$day;$i++){			
			$tpl->assignDynamic('data', array(
				'name1'	=> $i,						
			));	
			$tpl->parseConcatDynamic('data');
		}
        
        if($typechart =='1'){
		     $chart = "MSLine";
		}elseif($typechart =='2'){
		     $chart = "MSColumn3D";
		}else{
		     $chart = "MSBar3D";
		}
		
		$tpl->assign(array(
            'REPORT'    => $base->getLang('Grafik Periode')." ".$month." ".$y,
			'TITLE' 	=> $base->getLang('Laporan Grafik Pasien Meninggal'),
			'Date'  	=> $base->getLang('Tanggal'),
			'PERIODA'   => $base->getLang('Periode'),
			'MONTH'  	=> $base->getLang('Bulan'),
			'QTY'  		=> $base->getLang('Jumlah'),
			'Tampil'	=> $base->getLang('Tampil'),
            'Type_chart'=> $base->getlang('Type Chart'),
            'CHK1'      => ($typechart=='1') ? 'checked="checked"' : '',
            'CHK2'      => ($typechart=='2') ? 'checked="checked"' : '',
            'CHK3'      => ($typechart=='3') ? 'checked="checked"' : '',
            'CHART'     => $chart,
		));
        
        $color = array('DC95C3', 'fff600', 'fc00ff', 'E8D6BB', 'BBCFE8', 'E8BBD8', 'F32843', '684443', '0e2604', '0d1160', 'b183dc', '95B4DC', 'bc71e2', 'a69d10', 'F6586D', '000000', 'DCBF95', 'F5EDE1', 'CDDC95', 'DFE8BB', 'E1EAF5', 'F5E1EE','DC0C28', '1D8BD1', '2AD62A');
		
        $sql = "SELECT '1' as id, 'Kurang 48 Jam' as jam_meninggal UNION  SELECT '2' as id, 'Lebih 48 Jam' as jam_meninggal";
		$rs = $base->dbQuery($sql);
		
		$a=1;
		while(!$rs->EOF)
		{
			 $tpl->assignDynamic('data1',array(
                         'VSNAME' => $rs->fields['jam_meninggal'],
						 'VCOLOR' => $color[$a],
			 )); 
			 
			 //echo $a."<br/>";			
			$j=1;			
			while($j<=$day)
			{								
					$date = mktime(0, 0, 0,$m ,$j , $y);		
					$tg = date("j-n-Y",$date); //echo "<pre>".$tg."</pre>";
                    
                    if($a==1){
                        $addSql = " AND dead_time - reg_date < interval '48 hours'";
                    }else{
                        $addSql = " AND dead_time - reg_date > interval '48 hours'";
                    }
					
					$sql2 = "SELECT count(regpid) as qty FROM regpatient WHERE dead_time is not null AND date(dead_time) = '$tg' ".$addSql." ";
					$rs2 = $base->dbQuery($sql2);
					 
					 $tpl1->assignDynamic('data2',array(
						 'VVALUE' => $rs2->fields['qty'],
						 'COLOR' => $color[$a],
					)); 
					 
					  $tpl1->parseConcatDynamic('data2');
					 $j++;
			 }
			 
			 $tpl->parseConcatDynamic('data1');
			 $tpl2->emptyparsedpage();
			 $rs->moveNext();
			 $a++;
		}
		$this->tpl = $tpl;	
	} /*}}}*/


    function sub_barberjohnson_new($base)/*{{{*/
    {    
	return $this->sub_grafik_barber_johnson($base);
       // $base->db->debug = true;	
        //if($_SESSION['userdata']->pid=='1')$base->db->debug = true;  row	
		$xls = $this->get_var('xls', 'f');
		$m=$m1=$m2=$this->get_var('m1',date("m"));
    $y=$this->get_var('y',date("Y"));
		  $is_print = $this->get_var('is_print');

    $tpl = $base->_get_tpl('grafik_johnson_new.html');

    if ($is_print == 'yes')
      $tpl = $base->_get_tpl('grafik_johnson_new_prn.html');
		
		$company = $base->dbGetOne('SELECT data FROM configs WHERE confname = \'company_name_sort\'');
		$tpl->assign(array(
            'COMPANY' => strtoupper($company),
            'TAMPIL'  => $base->getLang('Tampil')
        ));
		$dt = new dateparse;
	 
	    //nirwan feb 2009 ... ini bikin salah mendefinisikan m2
        //if(date("m-d-Y")<date("m-d-Y", mktime (0,0,0,$m2,1,$y)))$m2=date("m");

        $ed=(($m2==date("m"))&&($y==date("Y")))?date("d"):date("t", mktime (0,0,0,$m2,1,$y));
		
        $tgla=date ("z", mktime (0,0,0,$m1,1,$y));
		$tglb=date ("z", mktime (0,0,0,$m2,$ed,$y));
		$jangka=($tglb-$tgla)+1;
    
        //echo 'm1: '.$m1.' m2: '.$m2.' tgl a: ' . $tgla . ' tgl b: '. $tglb.' jangka: '.$jangka.'</br>'; 
    
        if ($m1>$m2)
		{
			die("<script language='javascript'>
          alert('".$base->getLang('Bulan Ke-1 Lebih Besar dari pada bulan Ke-2')." !!!');
          window.location.replace('?mod=perb_kinerja_prof_bln&".MYSID."');</script>");
		}
    
        $tgls = "<select name=\"m1\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m1)."</select>\r\n";
		$tpl->Assign('BLN1',$tgls);
		$tgls = "<select name=\"m2\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m2)."</select>\r\n";
		$tpl->Assign('BLN2',$tgls);
        $tgls = "<select name=\"y\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";
        $tpl->Assign('THN',$tgls);


	 	//$start = $y.'-'.$m1.'-01';	
       		/* 
		if($m2==12) 
		{
			$m2 = 0;
			$y = $y+1;
		}*/
	 	//$end = $y.'-'.($m2+1).'-01';
             
        //$jml_hari = cal_days_in_month(CAL_GREGORIAN, $m, $y);
        //untuk $jml_hari, pihak RS minta $jml_hari = 8 kalau laporan yang di pilih di bulan september 2013
        if($m=='9' AND $y=='2013')
            $jml_hari = 8;
        else
            $jml_hari = date('t',mktime (0,0,0,$m,1,$y));
        
        $tgl_akhir = date('t',mktime (0,0,0,$m,1,$y));//echo $lastday."<br/>";    
        $start= date('Y-m-d',mktime (0,0,0,$m1,1,$y));
        $end= date('Y-m-d',mktime (0,0,0,$m2,$tgl_akhir,$y));
	 			
		$sql="SELECT a.hcid,a.class_name,
                                   (
                                   
SELECT COUNT(c.hbid) 
					FROM hotel_bed c,hotel_room d 
					WHERE c.hrid=d.hrid 
					AND d.hcid=a.hcid 
					AND c.is_del='f' and c.status='1'
                                     ) AS jml_bed
                            FROM hotel_class a
                            WHERE --a.hcid NOT IN (0,8) AND
                                  a.hcid IN (SELECT DISTINCT aa.hcid FROM hotel_class aa, hotel_room bb, hotel_bed cc
                                                WHERE aa.hcid=bb.hcid AND bb.hrid=cc.hrid 
                                                ORDER BY aa.hcid) AND a.hcid <>46 AND
                                  a.is_temp_closed = 'f' 
                                  ORDER BY a.hcid";
							
		$rs = $base->dbquery($sql);

        //cek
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
            $p_masuk    = $bs->_patient_masuk($base,$rs->fields['hcid'],$start,$end);
            $p_keluar   = $bs->_patient_keluar($base,$rs->fields['hcid'],$start,$end);// di lap sensus_harian_bulan yang di pake ini, jadi biar sama, cek aja lagi, pokonya harus sama
            $lamadirawat = "SELECT sum(lamarawat)+0 AS jml_lamadirawat 
                FROM(
                    SELECT
      (CASE WHEN (SELECT COUNT(regpid) FROM v_pbu_class x WHERE x.regpid=a.regpid)>1  THEN 0 ELSE date(exit_date) - date(start_date) END) AS lamarawat
                                        FROM v_pbu_class a
                                        WHERE a.hcid = '".$rs->fields['hcid']."' AND date (a.exit_date) >= '$start' AND date(a.start_date) <= '$end'        
                    ) AS a";

            $lama_dirawat = $base->dbGetOne($lamadirawat)+0;
            $lastday = date('t',mktime (0,0,0,$m,1,$y));
            
            
            $allpasienhari_rawat = 0;
            $alltot_ps_sebelum   = 0;
            for($i=1;$i<=$lastday;$i++)
            {
                $now=date('Y-m-d H:i:s');
                $day= date('Y-m-d H:i:s',mktime (0,0,0,$m1,$i,$y));
                $nextday=date('Y-m-d H:i:s',mktime (0,0,0,$m1,$i+1,$y));
                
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
              
                $allpasienhari_rawat    += $tothari_rawat;
                $alltot_ps_sebelum      += $tot_ps_sebelum;
        
           }
            $jml_p_sebelum_bln      = $bs->_patient_sebelum($base,$rs->fields['hcid'],$start);//pasien awal atau sebelum itu di lihat dari jml pasien pada tanggal terakhir di bulan kemarin
            $allpasienhari_rawat    = ($jml_p_sebelum_bln + $p_masuk['msk'] + $p_masuk['pin']) - ($p_keluar[hdp] + $p_keluar[mtk2] + $p_keluar[mtl2] + $p_keluar[dpin] + $p_keluar[rujuk]);
            $allpasienhari_rawat    = $base->dbGetOne("SELECT SUM(jml) as total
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
                                                        ) AS XXX");
            
            $jml_bed = $rs->fields['jml_bed'];;
            $jml_p_keluar = $p_keluar['hdp']+$p_keluar['mtk2']+$p_keluar['mtl2'] + $p_keluar[rujuk];
            $jml_p_keluar_hm = $p_keluar['hdp']+$p_keluar['mtk2']+$p_keluar['mtl2']+$p_keluar['dpin'] + $p_keluar[rujuk];

            $dinten     = $jml_bed * $jml_hari;
            $bor        = ($allpasienhari_rawat)?($lama_dirawat / $dinten ) * 100 :0;
            $los        = ($jml_p_keluar_hm !=0)? $lama_dirawat / $jml_p_keluar_hm : 0;
            $a          = ($jml_bed * $jml_hari) - $allpasienhari_rawat;
            $b          = $jml_p_keluar_hm; //$p_keluar['hdp']+$p_keluar['mtk2']+$p_keluar['mtl2'];
            $toi        = ($b!=0)?$a/$b:0;
            
            $prwthdpmt      = $jml_p_keluar_hm+$p_masuk['msk']+$jml_p_sebelum_bln;
            $bto            =  ($jml_p_keluar_hm!=0)?$jml_p_keluar_hm / $jml_bed:0;
            $ndr            = ($p_keluar['mtl2'] !=0)?($p_keluar['mtl2'] / $jml_p_keluar_hm) * 1000:0;
            $gdr            = ($p_keluar['mtl2']+$p_keluar['mtk2'] !=0)?(($p_keluar['mtl2']+$p_keluar['mtk2']) / $jml_p_keluar_hm) * 1000:0;

                        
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
				
	    if($this->get_var('tipe')=='2') $selectd="selected='selected'";
        $totBOR        = ($TOTallpasienlmrwt)?($TOTallpasienlmrwt / ($TOTjml_bed * $jml_hari )) * 100 :0;
        $totLOS        = ($TOTjml_p_keluar_hm !=0)? $TOTlama_dirawat / $TOTjml_p_keluar_hm : 0;
        $TOTa          = ($TOTjml_bed * $jml_hari) - $TOTallpasienlmrwt;
        $TOTb          = $TOTjml_p_keluar_hm;
        $totTOI        = ($TOTb!=0)?$TOTa/$TOTb:0;
        $totBTO            =  ($TOTjml_p_keluar_hm!=0)?$TOTjml_p_keluar_hm / $TOTjml_bed:0;
        $totNDR            = ($TOTp_keluar_mtl2 !=0)?($TOTp_keluar_mtl2 / $TOTjml_p_keluar_hm) * 1000:0;
        $totPas_mati = $TOTp_keluar_mtl2 + $TOTp_keluar_mtk2;
        $totGDR            = ($totPas_mati !=0)?($totPas_mati / $TOTjml_p_keluar_hm) * 1000:0;  
        
	    $tpl->assign(array(
            'BOR'	=> round($totBOR,2), 
            'LOS'	=> round($totLOS,2),
            'TOI'	=> round($totTOI,2),
            'BTO'	=> round($totBTO,2),
            'SELEC'	=>	$selectd, 
			'REPORT'  	=> strtoupper($base->getLang('Laporan')),
            'TITLE' => $base->getLang('Grafik Barber Johnson'),
			'Date'  	=> $base->getLang('Tanggal'),
			'PERIODA'  => $base->getLang('Periode'),
			'MONTH'  	=> $base->getLang('Bulan'),
			'QTY'  		=> $base->getLang('Jumlah'),
			'Tampil'	=> $base->getLang('Tampil'),
            'SID'       => MYSID
		));

    		
        $this->tpl = $tpl;	
    }/*}}}*/
	
	function sub_chart_bor($base) /*{{{*/
	{
		/*
			NOTE!!!
			function ini adopsi dari function sub_lap_rekap_bulan di modules/report/report.inc.php
		*/
		
		// if($_SESSION['userdata']->pid=='1')$base->db->debug = true;    
		
		loadclass('modules.report');
		$rpt = new report($base,'_dummy');		
		
		$tipe_lap = $this->get_var('tipe_lap','1');
		if($tipe_lap=='2') {
			return $this->sub_chart_bor_room($base);
		}
		
		$m=$m1=$this->get_var('m1',date("m"));
		$y=$this->get_var('y',date("Y"));
		$m2=$this->get_var('m2',date("m"));
		$y2=$this->get_var('y2',date("Y"));
		
		$tpl = $base->_get_tpl("chart_bor.html");
		
		$tpl->defineDynamicBlock('row');
		
		$company = $base->dbGetOne('SELECT data FROM configs WHERE confname = \'company_name_sort\'');
		$tpl->assign(array(
				'COMPANY' => strtoupper($company),
				'TAMPIL'  => $base->getLang('Tampil'),
				'CB_TIPE_LAPORAN'	=> $rpt->_cb_tipe_laporan_bor($base,$tipe_lap),
		));
		$dt = new dateparse;
 
		//nirwan feb 2009 ... ini bikin salah mendefinisikan m2
		//if(date("m-d-Y")<date("m-d-Y", mktime (0,0,0,$m2,1,$y)))$m2=date("m");
		
		$ed=(($m2==date("m"))&&($y==date("Y")))?date("d"):date("t", mktime (0,0,0,$m2,1,$y));
		
		$tgla=date ("z", mktime (0,0,0,$m1,1,$y));
		$tglb=date ("z", mktime (0,0,0,$m2,$ed,$y));
		$jangka=($tglb-$tgla)+1;

		//echo 'm1: '.$m1.' m2: '.$m2.' tgl a: ' . $tgla . ' tgl b: '. $tglb.' jangka: '.$jangka.'</br>'; 

		if (($m1>$m2 and $y >= $y2) || ($y > $y2))
		{
			die("<script language='javascript'>
			alert('".$base->getLang('Bulan Ke-1 Lebih Besar dari pada bulan Ke-2')." !!!');
			window.location.replace('?mod=perb_kinerja_prof_bln&".MYSID."');</script>");
		}

		$tgls = "<select name=\"m1\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m1)."</select>\r\n";
		$tpl->Assign('BLN1',$tgls);
		$tgls = "<select name=\"m2\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m2)."</select>\r\n";
		$tpl->Assign('BLN2',$tgls);
		$tgls = "<select name=\"y\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";
		$tpl->Assign('THN',$tgls);
		$tgls = "<select name=\"y2\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y2,date('Y')-3,date('Y'))."</select>\r\n";
		$tpl->Assign('THN2',$tgls);

		if($this->get_var('btn_submit') != '') {
			//$start = $y.'-'.$m1.'-01';    
					/* 
			if($m2==12) 
			{
					$m2 = 0;
					$y = $y+1;
			}*/
			//$end = $y.'-'.($m2+1).'-01';
					 
			//$jml_hari = cal_days_in_month(CAL_GREGORIAN, $m, $y);
			//untuk $jml_hari, pihak RS minta $jml_hari = 8 kalau laporan yang di pilih di bulan september 2013
			$jml_hari = 0;
			if($m<=$m2 and $y==$y2){
					for($x=$m;$x<=$m2;$x++){
							if(($m=='9' AND $y=='2013') OR ($m2=='9' AND $y2=='2013'))
							$jml_hari += 8;
					else
							$jml_hari += date('t',mktime (0,0,0,$x,1,$y));    
					}
			}
			elseif($y<$y2){
					for($x=$m;$x<=12;$x++){
							if(($m=='9' AND $y=='2013') OR ($m2=='9' AND $y2=='2013'))
							$jml_hari += 8;
					else
							$jml_hari += date('t',mktime (0,0,0,$x,1,$y));    
					}
					for($x=1;$x<=$m2;$x++){
							if(($m=='9' AND $y=='2013') OR ($m2=='9' AND $y2=='2013'))
							$jml_hari += 8;
					else
							$jml_hari += date('t',mktime (0,0,0,$x,1,$y2));    
					}
			}
			
			$tgl_akhir = date('t',mktime (0,0,0,$m2,1,$y2));//echo $lastday."<br/>";
			$start= date('Y-m-d',mktime (0,0,0,$m1,1,$y));
			$end= date('Y-m-d',mktime (0,0,0,$m2,$tgl_akhir,$y2));
			
			$sql="SELECT a.hcid,a.class_name,
								COALESCE(fn_total_bed(a.hcid,NUll,$m2,$y2),0) AS jml_bed
						FROM hotel_class a
						WHERE a.hcid NOT IN (61) AND
								a.hcid IN (SELECT DISTINCT aa.hcid FROM hotel_class aa, hotel_room bb, hotel_bed cc
															WHERE aa.hcid=bb.hcid AND bb.hrid=cc.hrid
															ORDER BY aa.hcid) AND a.hcid <>46 AND
								a.is_temp_closed = 'f' 
						ORDER BY a.hcid";
			// $this->myprint_r($sql);			
			$rs = $base->dbquery($sql);

			//cek
			$i=$jml_hari;

			if ($rs->EOF)
			$tpl->assign('row','<tr><td colspan="21" align="center" >'.$base->getLang('Data Tidak Ditemukan').' !</td></tr>');
			$no=1;

			$totLOS     = 0;
			$totTOI     = 0;
			$totBOR     = 0;
			$totBTO     = 0;
			$totNDR     = 0;
			$totGDR     = 0;
			$vcat = '';
			$vseries_bor = '';

			while(!$rs->EOF)
			{ 
					
					//$day= date('Y-m-d H:i:s',mktime (0,0,0,$m,1,$y));
					//$nextday=date('Y-m-d H:i:s',mktime (0,0,0,$m,$jml_hari,$y));
					//$day= date('Y-m-d',mktime (0,0,0,$m,1,$y));
					//$nextday=date('Y-m-d',mktime (0,0,0,$m,$jml_hari+1,$y));
					//$p_awal     = $this->_patient_sebelum($base,$rs->fields['hcid'],$start); // ini dipake kalau sensus harian
					//$p_akhir    = $this->_patient_sebelum($base,$rs->fields['hcid'],$end); // ini dipake kalau sensus harian
					$p_masuk    = $rpt->_patient_masuk($base,$rs->fields['hcid'],$start,$end);
					$p_keluar   = $rpt->_patient_keluar($base,$rs->fields['hcid'],$start,$end);// di lap sensus_harian_bulan yang di pake ini, jadi biar sama, cek aja lagi, pokonya harus sama
					
					//menghitung lama rawat --> tanggal keluar di kurangi tanggal masuk, jika tanggal keluar dan tanggal masuk di hari yang sama itu di hitung 1
					$lastday = date('t',mktime (0,0,0,$m,1,$y));
					
					
					$allpasienhari_rawat = 0;
					$alltot_ps_sebelum   = 0;
					$cek_jml_hr = 0;
						for($i=1;$i<=$lastday;$i++)
						{
								$now=date('Y-m-d H:i:s');
								$day= date('Y-m-d H:i:s',mktime (0,0,0,$m1,$i,$y));
								$nextday=date('Y-m-d H:i:s',mktime (0,0,0,$m1,$i+1,$y));
							
							//BEGIN if(1=2)
							//ga usah di pake itungan di bawah, udah di keluarin.
							// kalo mau dipake kondisi if (1=2) nya di true in aja						
							if (1==2) {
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
										$p_awalx          = $rpt->_patient_sebelum($base,$rs->fields['hcid'],$day);
										$p_masukx         = $rpt->_patient_masuk($base,$rs->fields['hcid'],$day,$day);
										$p_keluarx        = $rpt->_patient_keluar($base,$rs->fields['hcid'],$day,$day);
										$totpasmas        = $p_masukx['pin']+$p_masukx['msk'];  
										$totpaskel        = $p_keluarx[hdp] + $p_keluarx[mtk2] + $p_keluarx[mtl2] + $p_keluarx[dpin];
										$tothari_rawat    = ($p_awalx+$totpasmas) - $totpaskel; // (jml pasien awal + jml pasien masuk + jml pasien pindahan) - (ps keluar hidup + ps keluar mati < 24 + ps keluar mati > 24 + ps keluar dipindahkan)
										$tot_ps_sebelum   = $p_awalx;
								}
								//END if (1=2)
							
								$allpasienhari_rawat    += $tothari_rawat;
								$alltot_ps_sebelum      += $tot_ps_sebelum;
							}
								$cek_jml_hr = $cek_jml_hr+1;
				
					 }
					
					//echo "akhir=".$p_akhir." - awal=".$p_awal."<br/>";
					/*
					Untuk laporan  Sensus Harian Pasien Rawat Inap Per Bulan hubungannya dengan laporan bor ada pada jml pasien awal, 
					untuk pengecekan pasien awal, lihat di lap Sensus harian pasien rawat inap per bulan pada tanggal terakhir nya 
					(kalau bln September berarti tgl 30) karena itu saling berhubungan, missal pada tanggal 29 itu pasien akhirnya 3, 
					maka di tanggal 30 pasien awalnya 3, trus ada pasien masuk 4, da nada pasien keluar 1, 
					jadi pasien akhir tgl 30 adalah (3+4) ֠1 = 6. Nah nilai 6 itu nanti akan jadi acuan untuk pasien awal di bulan oktober/ pada tanggal 1 oktober.
					*/
					
					//$jml_p_sebelum_bln      = $base->dbGetOne("SELECT patient_sebelum_bulanan('".$rs->fields['hcid']."','".$start."','".$end."')");
					$jml_p_sebelum_bln      = $rpt->_patient_sebelum($base,$rs->fields['hcid'],$start);//pasien awal atau sebelum itu di lihat dari jml pasien pada tanggal terakhir di bulan kemarin
					//$jml_p_sebelum_bln = $alltot_ps_sebelum;
					// (jml pasien awal + jml pasien masuk + jml pasien pindahan) - (ps keluar hidup + ps keluar mati < 24 + ps keluar mati > 24 + ps keluar dipindahkan)
					$allpasienhari_rawat    = ($jml_p_sebelum_bln + $p_masuk['msk'] + $p_masuk['pin']) - ($p_keluar[hdp] + $p_keluar[mtk2] + $p_keluar[mtl2] + $p_keluar[dpin] + $p_keluar[rujuk]);
					//$allpasienhari_rawat = $allpasienhari_rawat;
					//$alltot_ps_sebelum      = $tot_ps_sebelum;
					
					$allpasienhari_rawat    = $base->dbGetOne("SELECT SUM(jml) as total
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
																											) AS XXX");
					
					$jml_bed = $rs->fields['jml_bed'];;
					$jml_p_keluar = $p_keluar['hdp']+$p_keluar['mtk2']+$p_keluar['mtl2'] + $p_keluar[rujuk] + $p_keluar['dpin']; # bummithere
					$jml_p_keluar_hm = $p_keluar['hdp']+$p_keluar['mtk2']+$p_keluar['mtl2']+$p_keluar['dpin'] + $p_keluar[rujuk];
									//echo $p_keluar['dpin']." - ".$rs->fields['hcid']."<br>";
					//echo $jml_p_keluar_hm." ".$rs->fields['hcid']." ".$end." ==> ".$p_keluar['hdp']." ".$p_keluar['mtk2']." ".$p_keluar['mtl2']." ".$p_keluar['dpin'] ." ". $p_keluar[rujuk]."<br>";
					/*
					Hari perawatan = total pasien yang masih dirawat (jumlah pasien sisa) --> versi RSIAGF
					Hari Perawatan (HP) = Banyaknya pasien yang dirawat dalam 1 hari periode
					Contoh : Pasien yang dirawat tgl 1 sep = 97 pasien; 2 sep = 98 pasien; 3 sep = 100 pasien; tgl 4 sep = 89 pasien. 
					Maka Jumlah Hari Perawatan dari tgl 1 ֠4 Sep adalah 384. Selama 4 hari (periode)
					Lama Hari Perawatan, dihitung dari tanggal pertama pasien tersebut masuk ruang perawatan sampai tanggal pasien tersebut check out atau keluar (hidup atau mati).
					
					Lama Dirawat = Lamanya 1 orang pasien dirawat setelah pasien tersebut keluar hidup (pulang atas izin dokter, pulang paksa, melarikan diri dan dirujuk) atau meninggal.
					Contoh : Pada tanggal 4 Sep ini ada 5 orang pasien pulang.

					Pasien A pulang dengan lama dirawat 4 hari
					Pasien B pulang paksa dengan lama dirawat 2 hari
					Pasien C meninggal dengan lama dirawat 10 hari
					Pasien D pulang dengan lama dirawat 3 hari
					Pasien E pulang dengan lama dirawat 6 hari
					
					Jadi Jumlah Lama Dirawat pada tanggal 4 sep tersebut adalah 25 hari dan pasien yang pulang (baik hidup ataupun meninggal) ada 5 orang
				
					-------------------------------------------------------------------------
					Definisi lamar rawat dan hari perawatan menurut versi RSIAGF :
					Lama Rawat = tgl keluar pasien - tgl masuk pasien
					Hari perawatan = total pasien yang masih dirawat (jumlah pasien sisa)
					-------------------------------------------------------------------------

					BOR = (Jumlah hari perawatan rumah sakit / (Jumlah tempat tidur X Jumlah hari dalam satu periode)) X 100%
					AVLOS = Jumlah lama dirawat / Jumlah pasien keluar (hidup + mati) 
					TOI = ((Jumlah tempat tidur X Periode) ֠Hari perawatan) / Jumlah pasien keluar (hidup +mati)
					
					BTO menurut Huffman (1994) adalah Ӯ..the net effect of changed in occupancy rate and length of stayԮ 
					BTO menurut Depkes RI (2005) adalah frekuensi pemakaian tempat tidur pada satu periode, berapa kali tempat tidur dipakai dalam satu satuan waktu tertentu. 
					Idealnya dalam satu tahun, satu tempat tidur rata-rata dipakai 40-50 kali
					BTO = Jumlah pasien keluar (hidup + mati) / Jumlah tempat tidur
					
					NDR = (Jumlah pasien mati > 48 jam / Jumlah pasien keluar (hidup + mati) ) X 1000 ɍ
					NDR menurut Depkes RI (2005) adalah angka kematian 48 jam setelah dirawat untuk tiap-tiap 1000 penderita keluar. Indikator ini memberikan gambaran mutu pelayanan di rumah sakit.
					
					GDR menurut Depkes RI (2005) adalah angka kematian umum untuk setiap 1000 penderita keluar.
					GDR = ( Jumlah pasien mati seluruhnya / Jumlah pasien keluar (hidup + mati)) X 1000 ɍ
					*/
											
						
					
					/******** BEGIN : HITUNG JUMLAH HARI PERAWATAN (HP)  BY CV 190916 ********/
					/*******
					
					NOTE :
					
					Lama Dirawat (LD)
					LD menunjukkan berapa hari lamanya seorang pasien dirawat inap pada satu episode perawatan. Satuan untuk LD adalah ԨariԮ 
					Cara menghitung LD yaitu dengan menghitung selisih antara tanggal keluar (keluar dari RS, hidup maupun mati) dengan tanggal masuk RS. 
					Dalam hal ini, untuk pasien yang masuk dan keluar pada hari yang sama ֠LDnya dihitung sebagai 1 hari.
					Untuk pasien yang belum keluar, belum bisa di hitung Lama Dirawat nya.

					Hari Perawatan (HP)
					HP menunjukkan banyaknya beban merawat pasien dalam suatu periode. Jadi satuan untuk HP adalah hari-pasien
					
					Hari Perawatan (= HP = Inpatient bed day = bed day = patient day = inpatient service day)
							Jumlah pasien yang ada saat sensus dilakukan ditambah pasien yang masuk dan keluar pada hari yang sama pada hari sensus  diambil. 
							Jadi sama dengan jumlah pasien yang menggunakan tempat tidur dalam periode waktu  24 jam. 
							Angka ini juga menunjukkan beban kerja unit perawatan yang bersangkutan dalam suatu periode waktu.
							
					Jumlah hari perawatan/ total patient days/  total inpatient service days
							Menunjukkan jumlah hari perawatan dari setiap hari dalam periode waktu tertentu. 
							Angka ini bisa didapatkan dari formulir sensus.
							
					Yang dimaksud dengan periode masa 24 jam yaitu periode waktu diantara waktu pelaksanaan sensus pada dua hari yang berurutan.
					Satu unit satuan dalam HP biasanya tidak memenggal periode hari penanggalan, jadi sesuai dengan periode hari penanggalan.
					Dalam perhitungan HP, tanggal masuk pasien ikut diperhitungkan tapi tanggal keluar tidak ikut diperhitungkan.
					Jika pasien "cuti" (pulang sementara, dengan ijin dokternya, dan akan masuk perawatan inap kembali pada waktu yang telah disepakati) maka hari cutinya tidak diikutkan dalam perhitungan HP (dan tidak dihitung juga dalam perhitungan lama dirawat/ LOS pasien tersebut).
					
					*******/
					
					// $lama_dirawat = $this->_patient_lamarawat($base,$rs->fields['hcid'],$start,$end);
					// $hari_perawatan = $base->dbGetOne("select hari_perawatan from fn_jml_hari_perawatan_hcid('".$start."','".$end."',".$rs->fields['hcid'].");");
					
					//function _hari_perawatan_pasien($base,$hcid,$hrid,$room_prefix,$tgl1,$tgl2)
					$hp_dan_ld = $rpt->_hari_perawatan_pasien($base,$rs->fields['hcid'],'','',$start,$end);
					$hari_perawatan = $hp_dan_ld['hp'];
					$lama_dirawat = $hp_dan_ld['ld'];
					
					//echo "jml_bed=$jml_bed jml_hari=$cek_jml_hr<br>";
					//echo "ALL LD = $allpasienhari_rawat :: HP = $hari_perawatan :: LD = $lama_dirawat :: LD2 = $lama_dirawat2 :: Ps Keluar Hidup Mati = $jml_p_keluar_hm<br>";
					/******** END : HITUNG JUMLAH HARI PERAWATAN (HP)  BY CV 190916 ********/
					
					//ngitung BOR = (Jumlah hari perawatan rumah sakit / (Jumlah tempat tidur X Jumlah hari dalam satu periode)) X 100%
					$dinten     = $jml_bed * $jml_hari;
					$bor        = ($dinten>0)?($hari_perawatan / $dinten ) * 100 :0; //edit cv 190916
					
					//ngitung los = Jumlah lama dirawat / Jumlah pasien keluar (hidup + mati)         
					$los        = ($jml_p_keluar_hm > 0)? $lama_dirawat / $jml_p_keluar_hm : 0;
					
					//ngitung toi = ((Jumlah tempat tidur X Periode) ֠Hari perawatan) / Jumlah pasien keluar (hidup +mati)
					$a          = ($jml_bed * $jml_hari) - $hari_perawatan; //edit cv 190916
					$b          = $jml_p_keluar_hm; //$p_keluar['hdp']+$p_keluar['mtk2']+$p_keluar['mtl2'];
					$toi        = ($b!=0)?$a/$b:0;
					
					$prwthdpmt      = $jml_p_keluar_hm+$p_masuk['msk']+$jml_p_sebelum_bln;
					//ngitung BTO = Jumlah pasien keluar (hidup + mati) / Jumlah tempat tidur
					$bto            =  ($jml_bed > 0)?$jml_p_keluar_hm / $jml_bed:0;
					//ngitung NDR = (Jumlah pasien mati > 48 jam / Jumlah pasien keluar (hidup + mati) ) X 1000 ɍ
					$ndr            = ($jml_p_keluar_hm > 0)?($p_keluar['mtl2'] / $jml_p_keluar_hm) * 1000:0;
					//ngitung GDR = ( Jumlah pasien mati seluruhnya / Jumlah pasien keluar (hidup + mati)) X 1000 ɍ
					$gdr            = ($jml_p_keluar_hm > 0)?(($p_keluar['mtl2']+$p_keluar['mtk2']) / $jml_p_keluar_hm) * 1000:0;
					
					$vhref_hp = "?mod=monthly_report_ri&cmd=detail_hari_perawatan&".MYSID."&hcid={$rs->fields['hcid']}&start=$start&end=$end";
					$vhref_ld = "?mod=monthly_report_ri&cmd=detail_hari_perawatan&".MYSID."&hcid={$rs->fields['hcid']}&start=$start&end=$end";
					
					$vcat .= "'{$rs->fields['class_name']}',";
					$vseries_bor .= round($bor,2).",";
					
					/*
					$tpl->assignDynamic('row',array(
							'VNO'      => $no++,
							'VCLASS'   => $rs->fields['class_name'],
							'VJTT'     => $jml_bed,
							'VJPS'     => $jml_p_sebelum_bln,
							'VJPM'     => $p_masuk['msk'],
							'VJPP'     => $p_masuk['pin'],
							'VJP'      => $p_masuk['msk']+$p_masuk['pin']+$jml_p_sebelum_bln,
							'JPKH'     => $p_keluar['hdp'],
							'JPKRUJUK' => $p_keluar['rujuk'],
							'VKMK24'   => $p_keluar['mtk2'], // mati <48
							'VKML24'   => $p_keluar['mtl2'], // mati  > 48
							'VJMLK'    => $jml_p_keluar,
							'JPKPIN'   => $p_keluar['dpin'],
							'VLD'      => $lama_dirawat, //add cv 190916 lama dirawat
							'VHP'      => $hari_perawatan, //add cv 190916 hari perawatan
							
							'VHREF_HP' => $vhref_hp,
							'VHREF_LD' => $vhref_ld,
							
							'VBOR'     => round($bor,2),
							'VLOS'     => round($los,2),
							'VTOI'     => round($toi,2),
							'VBTO'     => round($bto,2),
							'VNDR'     => round($ndr,2),
							'VGDR'     => round($gdr,2),
					));
					$tpl->parseConcatDynamic('row');
					*/
					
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
					$bor_baru += $bor;
					$VT_LD      += round($lama_dirawat,2); //add cv 190916 total lama dirawat
					$VT_HP      += round($hari_perawatan,2); //add cv 190916 total hari perawatan
					$VT_PKRUJUK += round($p_keluar['rujuk']);
					
					$TOTjml_bed             += $jml_bed;
					$TOTjml_p_sebelum_bln   += $jml_p_sebelum_bln;
					$TOTallpasienlmrwt      += $allpasienhari_rawat;
					$TOTjml_p_keluar_hm     += $jml_p_keluar_hm;
					$TOTlama_dirawat        += $lama_dirawat;
					$TOTp_keluar_mtl2       += $p_keluar['mtl2'];
					$TOTp_keluar_mtk2       += $p_keluar['mtk2'];
					
					
					$TOT_hari_perawatan += $hari_perawatan; //add cv 190916 total hari perawatan
					$rs->MoveNext();
			} 
			
			$tot_hari_perawatan = $base->dbGetOne("SELECT SUM(hari_perawatan) as jml FROM (select hari_perawatan from fn_jml_hari_perawatan('".$start."','".$end."') ) x;");
							
			if($this->get_var('tipe')=='2') $selectd="selected='selected'";
			
			//ngitung BOR = (Jumlah hari perawatan rumah sakit / (Jumlah tempat tidur X Jumlah hari dalam satu periode)) X 100%
			$totBOR        = ($TOT_hari_perawatan)?($TOT_hari_perawatan / ($TOTjml_bed * $jml_hari )) * 100 :0; //edit cv 200916
			
			//ngitung los = Jumlah lama dirawat / Jumlah pasien keluar (hidup + mati) 
			$totLOS        = ($TOTjml_p_keluar_hm !=0)? $TOTlama_dirawat / $TOTjml_p_keluar_hm : 0;
			
			//ngitung toi = ((Jumlah tempat tidur X Periode) ֠Hari perawatan) / Jumlah pasien keluar (hidup +mati)
			$TOTa          = ($TOTjml_bed * $jml_hari) - $TOT_hari_perawatan; //edit cv 200916
			$TOTb          = $TOTjml_p_keluar_hm;
			$totTOI        = ($TOTb!=0)?$TOTa/$TOTb:0;
			
			//ngitung BTO = Jumlah pasien keluar (hidup + mati) / Jumlah tempat tidur
			$totBTO            =  ($TOTjml_p_keluar_hm!=0)?$TOTjml_p_keluar_hm / $TOTjml_bed:0;
			
			//ngitung NDR = (Jumlah pasien mati > 48 jam / Jumlah pasien keluar (hidup + mati) ) X 1000
			$totNDR            = ($TOTp_keluar_mtl2 !=0)?($TOTp_keluar_mtl2 / $TOTjml_p_keluar_hm) * 1000:0;
			
			//ngitung GDR = ( Jumlah pasien mati seluruhnya / Jumlah pasien keluar (hidup + mati)) X 1000
			$totPas_mati = $TOTp_keluar_mtl2 + $TOTp_keluar_mtk2;
			$totGDR            = ($totPas_mati !=0)?($totPas_mati / $TOTjml_p_keluar_hm) * 1000:0;
			
			/*
			$tpl->assign(array(
					'XBLN1'     =>  $dt->monthname[$m1],
					'XBLN2'     =>  $dt->monthname[$m1],
					'XTHN'      =>  $y,
					
					'VT_JTT'    => $VT_JTT,
					'VT_JPS'    => $VT_JPS,
					'VT_JPM'    => $VT_JPM,
					'VT_JPP'    => $VT_JPP,
					'VT_JP'     => $VT_JP,
					'VT_PKH'    => $VT_PKH,
					'VT_PKPIN'  => $VT_PKPIN,
					'VT_KMK24'  => $VT_KMK24,
					'VT_KML24'  => $VT_KML24,
					'VT_JMLK'   => $VT_JMLK,
					'VT_PKRUJUK'=> $VT_PKRUJUK,
					'VT_LD'     => $VT_LD, //add cv 190916 total lama dirawat
					'VT_HP'     => $VT_HP, //add cv 190916 total hari perawatan
					'VT_BOR'    => round($totBOR,2), 
					'VT_LOS'    => round($totLOS,2),
					'VT_TOI'    => round($totTOI,2),
					'VT_BTO'    => round($totBTO,2),
					'VT_NDR'    => round($totNDR,2),
					'VT_GDR'    => round($totGDR,2),
										 
					'SELEC' =>  $selectd, 
			));
			*/
			
			$vcat = rtrim($vcat,",");
			$vseries_bor = "{name:'BOR', data:[" . rtrim($vseries_bor,",") . "]}";
			$vseries .= $vseries_bor;
			$hide = '';
		} else {
			$hide = 'none';			
		}
		
		$tpl->assign(array(
				'TITLE'	=> $base->getlang('Grafik Laporan BOR Per Kelas'),
				'SUBTITLE'	=> "BOR (<i>Bed Occupation Rates</i>) : 60%-85%",
				'JUMLAH'=>$base->getlang('Jumlah'),
				'PERIODA'=>$base->getlang('Periode'),
				'VCAT'	=> $vcat,
				'VSERIES'	=> $vseries,		
				'HIDE'	=> $hide,
				'SID'       => MYSID
		));
		
		$this->tpl = $tpl;
	} /*}}}*/
	
	function sub_chart_bor_room($base) /*{{{*/
	{
		/*
			NOTE!!!
			function ini adopsi dari function sub_lap_rekap_bulan_room di modules/report/report.inc.php
		*/
		
		// if($_SESSION['userdata']->pid=='1')$base->db->debug = true;    
		
		loadclass('modules.report');
		$rpt = new report($base,'_dummy');	
		
		$tipe_lap = $this->get_var('tipe_lap','1');
		if($tipe_lap=='1') {
			return $this->sub_chart_bor($base);
		}

		$tpl = $base->_get_tpl("chart_bor.html");

		$dt = new dateparse;
		$m = $m1 = $this->get_var('m1', date("m"));
		$y = $this->get_var('y', date("Y"));
		$m2=$this->get_var('m2',date("m"));
		$y2=$this->get_var('y2',date("Y"));

		// $tpl2 =& $tpl->defineDynamicBlock("row");
		// $tpl3 =& $tpl2->defineDynamicBlock("inrow");

		$ed = (($m2 == date("m")) && ($y == date("Y"))) ? date("d") : date("t", mktime(0, 0, 0, $m2, 1, $y));
		$tgla = date("z", mktime(0, 0, 0, $m1, 1, $y));
		$tglb = date("z", mktime(0, 0, 0, $m2, $ed, $y));
		$jangka = ($tglb - $tgla) + 1;

		if (($m1>$m2 and $y >= $y2) || ($y > $y2))
				die("<script language='javascript'>alert('".$base->getLang('Bulan Ke-1 Lebih Besar dari pada bulan Ke-2')." !!!');window.location.replace('?mod=perb_kinerja_prof_bln&".MYSID."');</script>");

		$tgls = "<select name=\"m1\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m1)."</select>\r\n";
		$tpl->Assign('BLN1', $tgls);
		$tgls = "<select name=\"m2\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m2)."</select>\r\n";
		$tpl->Assign('BLN2', $tgls);
		$tgls = "<select name=\"y\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";
		$tpl->Assign('THN', $tgls);
		$tgls = "<select name=\"y2\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y2,date('Y')-3,date('Y'))."</select>\r\n";
		$tpl->Assign('THN2',$tgls);

		if($this->get_var('btn_submit') != '') {
			if ($m == 9 AND $y == 2013)
					$jml_hari = 8;
			else
					$jml_hari = date('t', mktime(0, 0, 0, $m, 1, $y));

			$tgl_akhir = date('t', mktime(0, 0, 0, $m2, 1, $y2));
			$start = date('Y-m-d', mktime(0, 0, 0, $m1, 1, $y));
			$end = date('Y-m-d', mktime(0, 0, 0, $m2, $tgl_akhir, $y2));
			$jml_hari2 = strtotime($end) - strtotime($start);
			$jml_hari2 = ($jml_hari2/60/60/24) + 1 ;
			$jml_hari = $jml_hari2;

			$sql = "SELECT a.hcid, a.class_name,
									COALESCE(fn_total_bed(a.hcid,NUll,$m2,$y2),0) AS jml_bed
							FROM hotel_class a
							WHERE a.hcid IN (SELECT DISTINCT aa.hcid
											FROM hotel_class aa, hotel_room bb, hotel_bed cc
											WHERE aa.hcid = bb.hcid AND bb.hrid = cc.hrid $addSql1
											ORDER BY aa.hcid) AND a.hcid <> 61
									AND a.is_temp_closed = 'f'
							ORDER BY a.hcid";
			// $this->myprint_r($sql);
			$rs = $base->dbQuery($sql);

			//cek
			if ($rs->EOF)
					$tpl->assign('row', '<tr><td colspan="21" align="center" >'.$base->getLang('Data Tidak Ditemukan').' !</td></tr>');

			$i = $jml_hari;
			$no = 1;
			$totLOS = $totTOI = $totBOR = $totBTO = $totNDR = $totGDR = 0;
			while (!$rs->EOF) {
					$p_masuk = $rpt->_patient_masuk($base, $rs->fields['hcid'], $start, $end);
					$p_keluar = $rpt->_patient_keluar($base, $rs->fields['hcid'], $start, $end);

					$lamadirawat = "SELECT SUM(lamarawat) + 0 AS jml_lamadirawat
													FROM(SELECT (CASE WHEN (SELECT COUNT(regpid) FROM v_pbu_class x WHERE x.regpid = a.regpid) > 1 THEN 0 ELSE DATE(exit_date) - DATE(start_date) END) AS lamarawat
															FROM v_pbu_class a
															WHERE a.hcid = '".$rs->fields['hcid']."' AND date (a.exit_date) >= '$start' AND date(a.start_date) <= '$end') AS a";

					$lama_dirawat = $base->dbGetOne($lamadirawat) + 0;
					$lastday = date('t', mktime(0, 0, 0, $m, 1, $y));
					$allpasienhari_rawat = $alltot_ps_sebelum = 0;

					for ($i = 1; $i <= $lastday; $i++) {
							$now = date('Y-m-d H:i:s');
							$day = date('Y-m-d H:i:s', mktime(0, 0, 0, $m1, $i, $y));
							$nextday=date('Y-m-d H:i:s', mktime(0, 0, 0, $m1, $i + 1, $y));
							
							//BEGIN if(1=2)
							//ga usah di pake itungan di bawah, udah di keluarin.
							// kalo mau dipake kondisi if (1=2) nya di true in aja						
							if (1==2) {
								if ($day > $now)
										$p_awalx = $p_masukx = $P_keluarx = $totpasmas = $totpaskel = $tothari_rawat = $tot_ps_sebelum = 0;
								else {
										$p_awalx = $rpt->_patient_sebelum($base, $rs->fields['hcid'], $day);
										$p_masukx = $rpt->_patient_masuk($base, $rs->fields['hcid'], $day, $day);
										$p_keluarx = $rpt->_patient_keluar($base, $rs->fields['hcid'], $day, $day);
										$totpasmas = $p_masukx['pin'] + $p_masukx['msk'];
										$totpaskel = $p_keluarx[hdp] + $p_keluarx[mtk2] + $p_keluarx[mtl2] + $p_keluarx[dpin];
										$tothari_rawat = ($p_awalx + $totpasmas) - $totpaskel;
										$tot_ps_sebelum = $p_awalx;
								}

								$allpasienhari_rawat += $tothari_rawat;
								$alltot_ps_sebelum += $tot_ps_sebelum;
							}
					}

					$jml_p_sebelum_bln = $rpt->_patient_sebelum($base, $rs->fields['hcid'], $start);
					$allpasienhari_rawat = ($jml_p_sebelum_bln + $p_masuk['msk'] + $p_masuk['pin']) - ($p_keluar[hdp] + $p_keluar[mtk2] + $p_keluar[mtl2] + $p_keluar[dpin] + $p_keluar[rujuk]);

					$allpasienhari_rawat = $base->dbGetOne("SELECT SUM(jml) AS total
															FROM (SELECT regpid, hcid, DATE(start_date) AS masuk, DATE(exit_date) AS keluar,
																			(CASE WHEN DATE(exit_date) = DATE(start_date) THEN 0 ELSE DATE(exit_date) - DATE(start_date) + 1 END) AS jml
																	FROM v_pbu_class
																	WHERE DATE(exit_date) BETWEEN DATE('".$start."') AND DATE('".$end."') AND
																			hcid = '".$rs->fields['hcid']."') AS XXX");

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
					$sql2 = "SELECT a.hrid, a.room_nr, a.room_prefix, fn_total_bed($hcid_id,a.hrid,$m2,$y2) AS jml_bed
									 FROM hotel_room a WHERE a.room_prefix <> 'BAYI' $addSql2 ORDER BY a.room_prefix";
					// $this->myprint_r($sql2);
					$rs2 = $base->dbQuery($sql2);
					
					if ($rs2->EOF)
							$tpl1->assign('rownya', '');

					while (!$rs2->EOF) {
							$jml_p_sebelum_bln_hrid = $rpt->_patient_sebelum_hrid($base, $rs->fields['hcid'], $start, $rs2->fields['hrid']);
							$p_masuk_hrid = $rpt->_patient_masuk_hrid($base, $rs->fields['hcid'], $start, $end, $rs2->fields['hrid']);
							$p_keluar_hrid = $rpt->_patient_keluar_hrid($base, $rs->fields['hcid'], $start, $end, $rs2->fields['hrid']);
							$jml_p_keluar_hrid = $p_keluar_hrid['hdp'] + $p_keluar_hrid['mtk2'] + $p_keluar_hrid['mtl2'] + $p_keluar_hrid[rujuk];
							
							//function _hari_perawatan_pasien($base,$hcid,$hrid,$room_prefix,$tgl1,$tgl2)
							$hp_dan_ld = $rpt->_hari_perawatan_pasien($base,$rs->fields['hcid'],$rs2->fields['hrid'],'',$start,$end);
							$allpasienhari_rawat_hrid = $hp_dan_ld['hp'];
							$lama_dirawat_hrid = $hp_dan_ld['ld'];

							$jml_p_keluar_hrid = $p_keluar_hrid['hdp'] + $p_keluar_hrid['mtk2'] + $p_keluar_hrid['mtl2'] + $p_keluar_hrid[rujuk];
							$jml_p_keluar_hm_hrid = $p_keluar_hrid['hdp'] + $p_keluar_hrid['mtk2'] + $p_keluar_hrid['mtl2'] + $p_keluar_hrid['dpin'] + $p_keluar_hrid[rujuk];

							$dinten = $rs2->fields['jml_bed'] * $jml_hari;
							$bor_hrid = ($allpasienhari_rawat_hrid && $dinten!=0) ? ($lama_dirawat_hrid / $dinten ) * 100 : 0;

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
							
							if($rs2->fields['jml_bed'] != 0) {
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
					// $VT_PKPIN += round($p_keluar['dpin'], 2);
					$VT_PKH += round($p_keluar['hdp'], 2);
					$VT_KMK24 += round($p_keluar['mtk2'], 2);
					$VT_KML24 += round($p_keluar['mtl2'], 2);
					// $VT_JMLK += round($jml_p_keluar, 2);
					// $VT_LR += round($lama_dirawat, 2);
					// $VT_HR += round($allpasienhari_rawat, 2);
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
			$vcat = $vseries_bor = '';
			foreach ($ruangan as $data => $nilai) {
				
					$dinten2 = $nilai['jml_bed']*$jml_hari;
					$nilai['bor'] = ($nilai['hari_perawatan'] && $dinten2!=0) ? ($nilai['hari_perawatan'] / $dinten2 ) * 100 : 0;
					$nilai['bor'] = round($nilai['bor'], 2);
					$nilai['los'] = ($nilai['keluar']+$nilai['dpin'] !=0 ) ? $nilai['lama_rawat']/($nilai['keluar']+$nilai['dpin']) : 0;
					$nilai['los'] = round($nilai['los'], 2);
					$nilai['toi'] = ($nilai['keluar']+$nilai['dpin'] !=0 ) ? ($dinten2-$nilai['hari_perawatan']) / ($nilai['keluar']+$nilai['dpin']) : 0 ;
					$nilai['toi'] = round($nilai['toi'], 2);
					$nilai['bto'] = ($nilai['jml_bed'] !=0 ) ? (($nilai['keluar']+$nilai['dpin'])/$nilai['jml_bed']) : 0 ;
					$nilai['bto'] = round($nilai['bto'], 2);
					$nilai['ndr'] = ($nilai['keluar']+$nilai['dpin'] !=0 ) ? ($nilai['mtl2']/($nilai['keluar']+$nilai['dpin'])) * 1000 : 0 ;
					$nilai['ndr'] = round($nilai['ndr'], 2);
					$nilai['gdr'] = ($nilai['keluar']+$nilai['dpin'] !=0 ) ? (($nilai['mtl2']+$nilai['mtk2'])/($nilai['keluar']+$nilai['dpin'])) * 1000 : 0 ;
					$nilai['gdr'] = round($nilai['gdr'], 2);
					
					$VT_LR += $nilai['lama_rawat'];
					$VT_HR += $nilai['hari_perawatan'];
					$VT_PKPIN += round($nilai['dpin'], 2);
					$VT_JMLK += round(($nilai['keluar']+$nilai['dpin']), 2);
					$VT_KMK24_R += $nilai['mtk2']; // mati <=48 jam
					$VT_KML24_R += $nilai['mtl2']; // mati >48 jam
					
					$vhref_hp = "?mod=monthly_report_ri&cmd=detail_hari_perawatan&".MYSID."&room_prefix=$data&start=$start&end=$end";
					$vhref_ld = "?mod=monthly_report_ri&cmd=detail_hari_perawatan&".MYSID."&room_prefix=$data&start=$start&end=$end";
					
					$vcat .= "'{$data}',";
					$vseries_bor .= $nilai['bor'].",";
					
					/*
					$tpl->assignDynamic('row', array(
							'VNO'           => ++$noo,
							'VROOM'         => $data,
							'VROOM_ID'      => str_replace(" ","_",trim($data)),
							'VJTT_R'        => $nilai['jml_bed'],
							'VJPS_R'        => $nilai['before'],
							'VJPM_R'        => $nilai['masuk'],
							'VJPP_R'        => $nilai['pindah'],
							'VJP_R'         => $nilai['pasien'],
							'JPKH_R'        => $nilai['hidup'],
							'JPKRUJUK_R'    => $nilai['rujuk'],
							'VKMK24_R'      => $nilai['mtk2'],
							'VKML24_R'      => $nilai['mtl2'],
							'JPKPIN_R'      => $nilai['dpin'],
							'VJMLK_R'       => $nilai['keluar']+$nilai['dpin'],
							'VLR_R'         => $nilai['lama_rawat'],
							'VHR_R'         => $nilai['hari_perawatan'],
							'VBOR_R'        => $nilai['bor'],
							'VLOS_R'        => $nilai['los'],
							'VTOI_R'        => $nilai['toi'],
							'VBTO_R'        => $nilai['bto'],
							'VNDR_R'        => $nilai['ndr'],
							'VGDR_R'        => $nilai['gdr'],
							'VHREF_HP'      => $vhref_hp,
							'VHREF_LD'      => $vhref_ld,
							'VHREFF_BOR_ROOM' => $vhreff_bor_room,
					));
					
					foreach($kelas[$data] as $data2=>$nilai2) {
						$dinten2 = $nilai2['jml_bed']*$jml_hari;
						$nilai2['bor'] = ($nilai2['hari_perawatan'] && $dinten2!=0) ? ($nilai2['hari_perawatan'] / $dinten2 ) * 100 : 0;
						$nilai2['bor'] = round($nilai2['bor'], 2);
						$nilai2['los'] = ($nilai2['keluar']+$nilai2['dpin'] !=0 ) ? $nilai2['lama_rawat']/($nilai2['keluar']+$nilai2['dpin']) : 0;
						$nilai2['los'] = round($nilai2['los'], 2);
						$nilai2['toi'] = ($nilai2['keluar']+$nilai2['dpin'] !=0 ) ? ($dinten2-$nilai2['hari_perawatan']) / ($nilai2['keluar']+$nilai2['dpin']) : 0 ;
						$nilai2['toi'] = round($nilai2['toi'], 2);
						$nilai2['bto'] = ($nilai2['jml_bed'] !=0 ) ? (($nilai2['keluar']+$nilai2['dpin'])/$nilai2['jml_bed']) : 0 ;
						$nilai2['bto'] = round($nilai2['bto'], 2);
						$nilai2['ndr'] = ($nilai2['keluar']+$nilai2['dpin'] !=0 ) ? ($nilai2['mtl2']/($nilai2['keluar']+$nilai2['dpin'])) * 1000 : 0 ;
						$nilai2['ndr'] = round($nilai2['ndr'], 2);
						$nilai2['gdr'] = ($nilai2['keluar']+$nilai2['dpin'] !=0 ) ? (($nilai2['mtl2']+$nilai2['mtk2'])/($nilai2['keluar']+$nilai2['dpin'])) * 1000 : 0 ;
						$nilai2['gdr'] = round($nilai2['gdr'], 2);
						// $VT_LR += $nilai2['lama_rawat'];
						// $VT_HR += $nilai['hari_perawatan'];
						// $VT_PKPIN += round($nilai['dpin'], 2);
						// $VT_JMLK += round(($nilai['keluar']+$nilai['dpin']), 2);
						// $VT_KMK24_R += $nilai['mtk2']; // mati <=48 jam
						// $VT_KML24_R += $nilai['mtl2']; // mati >48 jam
						
						$vhref_hp_c = "?mod=monthly_report_ri&cmd=detail_hari_perawatan&".MYSID."&room_prefix=$data&hcid=$data2&start=$start&end=$end";
						$vhref_ld_c = "?mod=monthly_report_ri&cmd=detail_hari_perawatan&".MYSID."&room_prefix=$data&hcid=$data2&end=$end";
						
						/*
						$tpl2->assignDynamic("inrow",array(
							'VHCID'         => $data2,
							'VCLASS'        => $nilai2['class_name'],
							'VJTT_C'        => $nilai2['jml_bed'],
							'VJPS_C'        => $nilai2['before'],
							'VJPM_C'        => $nilai2['masuk'],
							'VJPP_C'        => $nilai2['pindah'],
							'VJP_C'         => $nilai2['pasien'],
							'JPKH_C'        => $nilai2['hidup'],
							'JPKRUJUK_C'    => $nilai2['rujuk'],
							'VKMK24_C'      => $nilai2['mtk2'],
							'VKML24_C'      => $nilai2['mtl2'],
							'JPKPIN_C'      => $nilai2['dpin'],
							'VJMLK_C'       => $nilai2['keluar']+$nilai2['dpin'],
							'VLR_C'         => $nilai2['lama_rawat'],
							'VHR_C'         => $nilai2['hari_perawatan'],
							'VBOR_C'        => $nilai2['bor'],
							'VLOS_C'        => $nilai2['los'],
							'VTOI_C'        => $nilai2['toi'],
							'VBTO_C'        => $nilai2['bto'],
							'VNDR_C'        => $nilai2['ndr'],
							'VGDR_C'        => $nilai2['gdr'],
							'VHREF_HP_C'    => $vhref_hp_c,
							'VHREF_LD_C'    => $vhref_ld_c,
						));
						$tpl2->parseConcatDynamic("inrow");
					}
					$tpl->parseConcatDynamic('row');
					
					$tpl3->emptyparsedpage();
					*/
			}
			
			$vcat = rtrim($vcat,",");
			$vseries_bor = "{name:'BOR', data:[" . rtrim($vseries_bor,",") . "]}";
			$vseries .= $vseries_bor;
			$hide = '';
		} else {
			$hide = 'none';			
		}
		
		$tpl->assign(array(
				'TITLE'	=> $base->getlang('Grafik Laporan BOR Per Ruangan'),
				'SUBTITLE'	=> "BOR (<i>Bed Occupation Rates</i>) : 60%-85%",
				'CB_TIPE_LAPORAN'	=> $rpt->_cb_tipe_laporan_bor($base,$tipe_lap),
				'JUMLAH'=>$base->getlang('Jumlah'),
				'PERIODA'=>$base->getlang('Periode'),
				'VCAT'	=> $vcat,
				'VSERIES'	=> $vseries,		
				'HIDE'	=> $hide,
				'SID'       => MYSID
		));
		
		if ($this->get_var('tipe') == '2')
				$selectd = "selected='selected'";
			
		$this->tpl = $tpl;
	} /*}}}*/

	function sub_grafik_barber_johnson($base) /*{{{*/
    {
      #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

      $tpl = $base->_get_tpl('grafik_barber_johnson.html');

      $dt = new dateparse;
      $is_excel = $this->get_var('is_excel');
      $is_print = $this->get_var('is_print');
      $m = $this->get_var('m', date("m"));
      $y = $this->get_var('y', date("Y"));
      $room_id = $this->get_var('room_id');
      $hcid = $this->get_var('hcid');
      $start = date('Y-m-01', strtotime('01-'.$m.'-'.$y));
      $end = date('Y-m-t', strtotime('01-'.$m.'-'.$y));
      $jml_hari = date('t', strtotime('01-'.$m.'-'.$y));

      loadClass('modules.report');
      $bs = new report($base);

      if ($is_print == 'yes')
        $tpl = $base->_get_tpl('grafik_barber_johnson_prn.html');

      if ($hcid)
        $addSQL = "AND a.hcid = ".$hcid;

      if ($room_id) {
        $addSQL2 = "AND room_prefix = '$room_id'";
        $addHCID = "AND hcid IN (SELECT hcid FROM vhotel_allbed WHERE room_prefix = '$room_id')";
      }

      $sql = "SELECT a.hcid, a.class_name,
                COALESCE(fn_total_bed(a.hcid, NUll, $m, $y), 0) AS jml_bed
              FROM hotel_class a
              WHERE a.hcid IN (SELECT DISTINCT aa.hcid
                  FROM hotel_class aa, hotel_room bb, hotel_bed cc
                  WHERE aa.hcid = bb.hcid AND bb.hrid = cc.hrid
                  ORDER BY aa.hcid) AND a.hcid <> 61
                AND a.is_temp_closed = 'f' $addSQL
              ORDER BY a.hcid";
      $rs = $base->dbQuery($sql);

      $i = $jml_hari;
      $totLOS = $totTOI = $totBOR = $totBTO = $totNDR = $totGDR = 0;
      while(!$rs->EOF)
      {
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

          // BEGIN if(1=2)
          // ga usah di pake itungan di bawah, udah di keluarin.
          // kalo mau dipake kondisi if (1=2) nya di true in aja
          if (1 == 2) {
            if ($day > $now)
              $p_awalx = $p_masukx = $P_keluarx = $totpasmas = $totpaskel = $tothari_rawat = $tot_ps_sebelum = 0;
            else {
              $p_awalx = $bs->_patient_sebelum($base, $rs->fields['hcid'], $day);
              $p_masukx = $bs->_patient_masuk($base, $rs->fields['hcid'], $day, $day);
              $p_keluarx = $bs->_patient_keluar($base, $rs->fields['hcid'], $day, $day);
              $totpasmas = $p_masukx['pin'] + $p_masukx['msk'];
              $totpaskel = $p_keluarx['hdp'] + $p_keluarx['mtk2'] + $p_keluarx['mtl2'] + $p_keluarx['dpin'];
              $tothari_rawat = ($p_awalx + $totpasmas) - $totpaskel;
              $tot_ps_sebelum = $p_awalx;
            }

            $allpasienhari_rawat += $tothari_rawat;
            $alltot_ps_sebelum += $tot_ps_sebelum;
          }
        }

        $jml_p_sebelum_bln = $bs->_patient_sebelum($base, $rs->fields['hcid'], $start);
        $allpasienhari_rawat = ($jml_p_sebelum_bln + $p_masuk['msk'] + $p_masuk['pin']) - ($p_keluar['hdp'] + $p_keluar['mtk2'] + $p_keluar['mtl2'] + $p_keluar['dpin'] + $p_keluar['rujuk']);

        $allpasienhari_rawat = $base->dbGetOne("SELECT SUM(jml) AS total
                                                FROM (SELECT regpid, hcid, DATE(start_date) AS masuk, DATE(exit_date) AS keluar,
                                                    (CASE WHEN DATE(exit_date) = DATE(start_date) THEN 0 ELSE DATE(exit_date) - DATE(start_date) + 1 END) AS jml
                                                  FROM v_pbu_class
                                                  WHERE DATE(exit_date) BETWEEN DATE('$start') AND DATE('$end') AND hcid = '".$rs->fields['hcid']."') AS XXX");

        $jml_bed = $rs->fields['jml_bed'];
        $jml_p_keluar = $p_keluar['hdp'] + $p_keluar['mtk2'] + $p_keluar['mtl2'] + $p_keluar['rujuk'];
        $jml_p_keluar_hm = $p_keluar['hdp'] + $p_keluar['mtk2'] + $p_keluar['mtl2'] + $p_keluar['dpin'] + $p_keluar['rujuk'];

        $dinten = $jml_bed * $jml_hari;
        $bor = ($allpasienhari_rawat) ? ($lama_dirawat / $dinten ) * 100 : 0;
        $los = ($jml_p_keluar_hm != 0) ? $lama_dirawat / $jml_p_keluar_hm : 0;
        $a = ($jml_bed * $jml_hari) - $allpasienhari_rawat;
        $b = $jml_p_keluar_hm;
        $toi = ($b != 0 ) ? $a / $b : 0;

        $prwthdpmt = $jml_p_keluar_hm + $p_masuk['msk'] + $jml_p_sebelum_bln;
        $bto =  ($jml_p_keluar_hm != 0) ? $jml_p_keluar_hm / $jml_bed : 0;
        $ndr = ($p_keluar['mtl2'] != 0) ? ($p_keluar['mtl2'] / $jml_p_keluar_hm) * 1000 : 0;
        $gdr = ($p_keluar['mtl2'] + $p_keluar['mtk2'] != 0) ? (($p_keluar['mtl2'] + $p_keluar['mtk2']) / $jml_p_keluar_hm) * 1000 : 0;

        // *** ADAM *** 29 Marc 16
        $hcid_id = $rs->fields['hcid'];
        $class_name = $rs->fields['class_name'];

        $sql2 = "SELECT a.hrid, a.room_nr, a.room_prefix, fn_total_bed($hcid_id, a.hrid, $m, $y) AS jml_bed
                FROM hotel_room a
                WHERE is_aktif = 't' AND a.room_prefix <> 'BAYI' $addSQL2 AND a.hcid = ".$rs->fields['hcid']."
                ORDER BY a.room_prefix";
        $rs2 = $base->dbQuery($sql2);

        while (!$rs2->EOF) {
          $jml_p_sebelum_bln_hrid = $bs->_patient_sebelum_hrid($base, $rs->fields['hcid'], $start, $rs2->fields['hrid']);
          $p_masuk_hrid = $bs->_patient_masuk_hrid($base, $rs->fields['hcid'], $start, $end, $rs2->fields['hrid']);
          $p_keluar_hrid = $bs->_patient_keluar_hrid($base, $rs->fields['hcid'], $start, $end, $rs2->fields['hrid']);
          $jml_p_keluar_hrid = $p_keluar_hrid['hdp'] + $p_keluar_hrid['mtk2'] + $p_keluar_hrid['mtl2'] + $p_keluar_hrid['rujuk'];

          $hp_dan_ld = $bs->_hari_perawatan_pasien($base, $rs->fields['hcid'], $rs2->fields['hrid'], '', $start, $end);
          $allpasienhari_rawat_hrid = $hp_dan_ld['hp'];
          $lama_dirawat_hrid = $hp_dan_ld['ld'];

          $jml_p_keluar_hrid = $p_keluar_hrid['hdp'] + $p_keluar_hrid['mtk2'] + $p_keluar_hrid['mtl2'] + $p_keluar_hrid['rujuk'];
          $jml_p_keluar_hm_hrid = $p_keluar_hrid['hdp'] + $p_keluar_hrid['mtk2'] + $p_keluar_hrid['mtl2'] + $p_keluar_hrid['dpin'] + $p_keluar_hrid['rujuk'];

          $dinten = $rs2->fields['jml_bed'] * $jml_hari;

          $bor_hrid = ($allpasienhari_rawat_hrid && $dinten != 0) ? ($lama_dirawat_hrid / $dinten ) * 100 : 0;

          $los_hrid = ($jml_p_keluar_hm_hrid != 0) ? $lama_dirawat_hrid / $jml_p_keluar_hm_hrid : 0;

          $a = ($rs2->fields['jml_bed'] * $jml_hari) - $allpasienhari_rawat_hrid;
          $b = $jml_p_keluar_hm_hrid;
          $toi_hrid = ($b != 0) ? $a / $b : 0;

          $bto_hrid =  ($jml_p_keluar_hm_hrid != 0 && $rs2->fields['jml_bed'] != 0) ? $jml_p_keluar_hm_hrid / $rs2->fields['jml_bed'] : 0;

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

      $VT_DINTEN2 = $VT_JBED = $VT_LR = $VT_HR = $VT_PKPIN = $VT_JMLK = $VT_KMK24_R = $VT_KML24_R = $VT_PAS_D = 0;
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
      }

      $totBOR = ($VT_HR && $VT_DINTEN2 != 0) ? ($VT_HR / $VT_DINTEN2) * 100 : 0;

      $totLOS = ($VT_JMLK != 0) ? $VT_LR / $VT_JMLK : 0;

      $totTOI = ($VT_JMLK != 0) ? ($VT_DINTEN2 - $VT_HR) / $VT_JMLK : 0 ;

      $totBTO = ($VT_JBED != 0) ? $VT_JMLK / $VT_JBED : 0;

      $TOTa = ($VT_JBED * $jml_hari) - $VT_HR;
      $TOTb = $VT_JMLK;

      $totNDR = ($VT_JMLK != 0) ? ($VT_KML24_R / $VT_JMLK) * 1000 : 0;

      $totGDR = ($VT_JMLK != 0) ? ($$VT_PAS_D / $VT_JMLK) * 1000 : 0;

      $sqlr = "SELECT TRIM(room_prefix) AS ruang, TRIM(room_prefix) AS room_id FROM hotel_room WHERE is_aktif = 't' GROUP BY TRIM(room_prefix) ORDER BY TRIM(room_prefix)";
      $rsr  = $base->dbQuery($sqlr);

      $sqlc = "SELECT class_name, hcid FROM hotel_class WHERE COALESCE(is_aktif, 'f') IS TRUE $addHCID AND hcid <> 0 ORDER BY hcid";
      $rsc = $base->dbQuery($sqlc);

      $tpl->assign(array(
        'BOR'     => round($totBOR, 2),
        'LOS'     => round($totLOS, 2),
        'TOI'     => round($totTOI, 2),
        'BTO'     => round($totBTO, 2),
        'TITLE'   => $base->getLang('Grafik Barber Johnson'),
        'PERIODA' => $base->getLang('Periode'),
        'BLN'     => "<select name=\"m\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m)."</select>\r\n",
        'THN'     => "<select name=\"y\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y, date('Y') - 3, date('Y'))."</select>\r\n",
        'ROOM'    => $base->getLang('Ruangan'),
        'CBROOM'  => $rsr->getMenu2('room_id', $room_id, true, false, 0, 'class="textbox" id="room_id" onchange="changeClass();"'),
        'CLASS'   => $base->getLang('Kelas'),
        'CBCLASS' => $rsc->getMenu2('hcid', $hcid, true, false, 0, 'class="textbox" id="hcid"'),
        'SID'     => MYSID
      ));

      $this->tpl = $tpl;
    } /*}}}*/
}

?>
