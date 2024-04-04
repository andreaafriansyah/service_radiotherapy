<?php
/****************************************************
  @author  Yuniar Kurniawan  <yuniar@terakorp.com>
  Hari/Tanggal : Senin 10 Sep 2007
****************************************************/
/* edit by dede, 07 Juli 2009 --- > function sub_sensus_rawatjln_new */

loadClass('dateparse');
class graph_reportv5 extends graph_report
{
	var $tpl = "";
	var $modname = "graph_reportv5";
	var $errormsg="";
	
	function graph_reportv5(&$base,$submenu="")/*{{{*/
	{
    	if (!defined("BASE_LOADED")) die("graph_reportv5: base class not loaded");

    
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("graph_reportv5: no submenu '$submenu' function");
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
		else return $this->sub_view_flow($base);
	}/*}}}*/

	function sub_poliklinik_periode_bulan($base)
	{	
		$tpl = $base->_get_tpl('graph_report.poliklinik_periode_bulan.html');
		
		$y = $this->get_var('y',date('Y'));
		$m1 = $this->get_var('m1',date('m'));
		$m2 = $this->get_var('m2',date('m'));
		$do_report = $this->get_var('do_report');
				
		$imgurl = "";
		if($do_report) $imgurl = '?mod=graph_report_v5&cmd=poliklinik_periode_bulan_show&m1='.$m1.'&m2='.$m2.'&y='.$y.'&'.MYSID;
		
		$tpl->assign(array(
			'TITLE' 	=> $base->getlang('Grafik Trend Kunjungan Poliklinik'),
			'Tutup'		=> $base->getlang('Tutup'),
			'Tampil'	=> $base->getlang('Tampil'),
			'Tahun'		=> $base->getlang('Perioda'),
			'Data_Sedang_Diproses'=> $base->getlang('Data sedang Diproses'),
			'OY'  		=> dateparse::get_combo_option_year($y,$y-5,date('Y')),
			'OM1' 		=> dateparse::get_combo_option_month_long($m1),
			'OM2' 		=> dateparse::get_combo_option_month_long($m2),
			'IMGURL'	=> $imgurl,
			'SID' 		=> MYSID					
		));
		
		$this->tpl = $tpl;
	}	
	
	function sub_poliklinik_periode_bulan_show($base)
	{		
		require_once ("jpgraph-3.0.6/jpgraph.php");
		require_once ("jpgraph-3.0.6/jpgraph_bar.php");
		$dp = new dateparse;
		
		$y = $this->get_var('y',date('Y'));
		$m1 = $this->get_var('m1',date('m'));
		$m2 = $this->get_var('m2',date('m'));
		 
		// Some data
		$sql = "SELECT date_part('month',r.reg_date) as mon, COUNT(r.regpid) as jumlah
				FROM regpatient r, department d
				WHERE r.current_dept_nr=d.did AND d.is_del=false AND d.is_sub_dept=true
					  AND d.dept_type='0' AND d.dept_code NOT IN ('igd')
					  AND date_part('month',r.reg_date) BETWEEN '".$m1."' AND '".$m2."'
					  AND date_part('year',r.reg_date) = '".$y."'
				GROUP BY date_part('month',r.reg_date)
				ORDER BY date_part('month',r.reg_date)";
		$rs = $base->dbQuery($sql);
		while(!$rs->EOF) {
			$temp_databary[$rs->fields['mon']-1] = $rs->fields['jumlah'];
			#$databary[$rs->fields['mon']-1] = $rs->fields['jumlah'];
			#$months[$rs->fields['mon']-1] = $dp->monthname[$rs->fields['mon']];
			$rs->moveNext();
		}
		
		#echo '<pre>';
		#print_r($months);
		#echo '</pre>';
		
		for($i=0;$i<12;$i++) $databary[$i] = ($temp_databary[$i])?$temp_databary[$i]:0;		
		#$databary=array(120,7,16,6,7,14,9,76,33,8,35,65);
		
		$months=$gDateLocale->GetShortMonth();
		#echo '<pre>';
		#print_r($months);
		#echo '</pre>';
		#echo '<pre>';
		#print_r($months);
		#echo '</pre>';
		 
		// New graph with a drop shadow
		$graph = new Graph(800,450,'auto');
		$graph->SetShadow();
		 
		// Use a "text" X-scale
		$graph->SetScale("textlin");
		 
		// Specify X-labels
		$graph->xaxis->SetTickLabels($months);
		 
		// Set title and subtitle
		$periode = $base->getlang('Grafik Trend Kunjungan Poliklinik');
		$periode .= "\n";
		$periode .= "Periode " .$dp->monthname[$m1] . ' - ' . $dp->monthname[$m2] . ' ' . $y;
		$graph->title->Set($periode);
		 
		// Use built in font
		$graph->title->SetFont(FF_FONT1,FS_BOLD);
		 
		// Create the bar plot
		$b1 = new BarPlot($databary);
		#$b1->SetLegend("Jumlah Pasien");
		
		// Adjust fill color
		$b1->SetFillColor('blue');
		$b1->value->Show();
		#$b1->value->SetFont(FF_ARIAL,FS_BOLD,10);
		#$b1->value->SetAngle(45);
		$b1->value->SetFormat('%0.0f');
		 
		$b1->SetAbsWidth(30);
		#$b1->SetShadow();
		 
		// The order the plots are added determines who's ontop
		$graph->Add($b1);
		 
		 
		// Finally output the  image
		$graph->Stroke();
	}
	
	function yScaleCallback($val) {
		return number_format($val, 0, "", ".");
	}
	
}
?>
