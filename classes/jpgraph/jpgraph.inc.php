<?php
################################
# Shortcut to jpgraph
# Luki R (luki@terakorp.com)
################################
class JPGraph
{
	var $rawdata;
	var	$sessvar;
	var $rgbcol="";
	var $tmpval = array();
  var $id = '';

	function JPGraph()/*{{{*/
	{
		global $_SESSION;
		$this->sessvar =& $_SESSION;
		$this->rawdata = new GraphData;
	}/*}}}*/

	/** add ydata */
	function add($v)/*{{{*/
	{
		$this->rawdata->ydata[] = $v;
	}/*}}}*/

	/** add with exec sql */
	function add_sql($sql, $base, $fill=true)/*{{{*/
	{
		$rs = $base->dbquery($sql);
		$val = array();
		if ($fill == true)
		{
      $leg = "";
			while (!$rs->EOF)
			{
				$val[$rs->fields[0]-1] = $rs->fields[1]  ? $rs->fields[1] : 0;
        if ($leg != $rs->fields[2])
        {
          $this->rawdata->legends[] = $rs->fields[2];
          $leg = $rs->fields[2];
        }

				$rs->moveNext();
			}
			for ($i=0; $i < 12; $i++)
			{
				if ($val[$i] == "") $val[$i] = 0;
			}
		}
		else
		{
      $leg = "";
			while (!$rs->EOF)
			{
				$val[] = $rs->fields[1]  ? $rs->fields[1] : 0;
				if ($rs->fields[2] != "")
        {
          if ($leg != $rs->fields[2])
          {
            $this->rawdata->legends[] = $rs->fields[2];
            $leg = $rs->fields[2];
          }
        }
				$rs->moveNext();
			}
		}
		//$this->rawdata->legends = array_values(array_unique($this->rawdata->legends));
		$this->add($val);
	}/*}}}*/
	
	/** print image link */
	function print_link()/*{{{*/
	{
		echo $this->get_link();
	}/*}}}*/

	function get_link()/*{{{*/
	{
		return "<div align=\"center\"><image src=\"" . $this->get_url_link() . "\"></div><br>";
	}/*}}}*/

  function get_url_link()/*{{{*/
  {
    if ($this->id != '') //processed ...
    {
      return KCFG_URL . "graph/".$this->rawdata->tipe.".php?id={$this->id}";
    }
		$id = rand(0,50000);
		if ($this->tmpval[$id] != "") $id = rand(0,50000);
    $this->id = $id;
		$this->tmpval[$id] = $this->rawdata;
		//$this->sessvar['rawdata'] = serialize($this->rawdata);
		$this->sessvar['rawdata'] = base64_encode(gzcompress(serialize($this->tmpval),9));
		#print_r($this->rawdata);
		return KCFG_URL . "graph/".$this->rawdata->tipe.".php?id=$id";
  }/*}}}*/

	/** get random color */
	function get_rcolor()/*{{{*/
	{
		if (!is_array($this->rgbcol))
		{
			$col = new RGB;
			$this->rgbcol = array();
			foreach($col->rgb_table as $k=>$v) $this->rgbcol[] = $k;
		}
		$n = rand(0,count($this->rgbcol));
		return $this->rgbcol[$n];
	}/*}}}*/

	/** load data from session var */
	function loadData()/*{{{*/
	{
		global $id;
		$rawdata = unserialize(gzuncompress(base64_decode($this->sessvar['rawdata'])));
		//print_r($rawdata);
		$this->rawdata = $rawdata[$id];
		//print_r($this->rawdata);
	}/*}}}*/

	/** print image stream to stdout */
	function print_image()/*{{{*/
	{
		switch ($this->rawdata->tipe)
		{
			case "3dbar":
				return $this->print_3dbar();
			case "line":
				return $this->print_line();
			case "linebar":
				return $this->print_linebar();
			case "3dpie":
				return $this->print_3dpie();
			default:
				return $this->print_line();
		}
	}/*}}}*/

	/** print 3D bar graph */
	function print_3dbar()/*{{{*/
	{
		global $gDateLocale;
		$graph = $this->_init_graph();
		// Add some grace to the top so that the scale doesn't
		// end exactly at the max value.

		// Setup X-axis labels
    if (!is_array($this->rawdata->xlabels))
    {
  		$a = $gDateLocale->GetShortMonth();
	  	$graph->xaxis->SetTickLabels($a);
      $graph->setScale('textlin');
		  $graph->yaxis->scale->SetGrace(5);
    }
    else
    {
      $graph->xaxis->SetTickLabels($this->rawdata->xlabels);
      //$graph->setScale('textlin');
      //$graph->SetY2Scale("lin");
      $graph->xaxis->SetTextTickInterval(1);
      $graph->xaxis->SetTextLabelInterval(1);
		  $graph->yaxis->scale->SetGrace(1);
    }
    
		$graph->xaxis->SetFont(FF_FONT1);
		$graph->xaxis->SetColor('darkblue','black');

		// Stup "hidden" y-axis by given it the same color
		// as the background
		$graph->yaxis->SetColor('lightblue','darkblue');
		$graph->ygrid->SetColor('white');

		// Create a bar pot
    //if (count($this->rawdata->ydata) > 1)
    $bplot = array();
    $i = 0;
		foreach ($this->rawdata->ydata as $k=>$v)
		{
			$bplot[$i] = new BarPlot($v);
			$clr = $this->get_rcolor();
			$bplot[$i]->SetFillColor($clr);
			$bplot[$i]->SetColor($clr);
			$bplot[$i]->SetWidth(0.5);
			$bplot[$i]->SetShadow('darkgray');

			// Setup the values that are displayed on top of each bar
			$bplot[$i]->value->Show();
			// Must use TTF fonts if we want text at an arbitrary angle
			$bplot[$i]->value->SetFont(FF_ARIAL,FS_NORMAL,8);
      if (!is_array($this->rawdata->xlabels))
      {
  			$bplot[$i]->value->SetFormat('%d');
      }
      else
      {
  			$bplot[$i]->value->SetFormat('%.3f %%');
      }
			// Black color for positive values and darkred for negative values
			$bplot[$i]->value->SetColor("black","darkred");
      if ($this->rawdata->legends[$i]) $bplot[$i]->SetLegend($this->rawdata->legends[$i]);
			//$graph->Add($bplot[$i]);
			$i++;
		}
    $gbplot = new GroupBarPlot($bplot);
    $graph->Add($gbplot);

		// Finally stroke the graph
		$graph->Stroke();
	}/*}}}*/

	/** print 3d pie to stream */
	function print_3dpie()/*{{{*/
	{
		global $gDateLocale;
		$graph = new PieGraph($this->rawdata->imgsize[0], $this->rawdata->imgsize[1],"auto");
		$graph->SetShadow();

		$graph->title->Set($this->rawdata->title);
		$graph->title->SetFont(FF_FONT1,FS_BOLD);

		$p1 = new PiePlot3D($this->rawdata->ydata[0]);
		$size = $this->rawdata->size ? $this->rawdata->size : 0.5;
		$p1->SetSize($size);
		$center = $this->rawdata->center ? $this->rawdata->center : 0.45;
		if ($this->rawdata->angle != "")
    {
      $p1->SetAngle($this->rawdata->angle);
    }
		$p1->SetCenter($center);
		$p1->SetTheme($this->rawdata->theme);
		$p1->setLabelType($this->rawdata->label_type);
		$p1->value->SetFormat($this->rawdata->label_format);
		$p1->SetLegends($this->rawdata->legends);

		$graph->Add($p1);
		$graph->Stroke();
	}/*}}}*/

	/** print line graph */
	function print_line()/*{{{*/
	{
		$graph = $this->_init_graph();

		// Create the linear plot
		$lineplot =  array();
		$i = 0;
		//print_r($this->rawdata->legends);exit;
		foreach ($this->rawdata->ydata as $k=>$v)
		{
			$lineplot[$i]=new LinePlot($v);
			$lineplot[$i]->SetColor($this->get_rcolor());
			$lineplot[$i]->SetWeight(2);
			$lineplot[$i]->SetLegend($this->rawdata->legends[$i]);
			$graph->Add($lineplot[$i]);
			$i++;
		}
		$graph->legend->Pos(0.05,0.5,"right","center");

		$graph->yaxis->scale->ticks->SupressFirst();
		//$graph->y2axis->scale->ticks->SupressFirst();
		$graph->yaxis->title->Set($this->rawdata->ytitle);

		$graph->title->SetFont(FF_FONT1,FS_BOLD);
		$graph->yaxis->title->SetFont(FF_FONT1,FS_BOLD);
		$graph->xaxis->title->SetFont(FF_FONT1,FS_BOLD);
		$graph->xaxis->SetTickLabels($this->rawdata->monthname);
		$graph->xaxis->SetTextTickInterval($this->rawdata->tick);

		// Display the graph
		$graph->Stroke();
		//print_r($this);
	}/*}}}*/

  /** print linebar graph */
  function print_linebar()/*{{{*/
  {
    $graph = $this->_init_graph();

    // Create the bar plot
    $bplot = new BarPlot($this->rawdata->ydata[0]);
    $bplot->SetFillColor("orange");
    $bplot->SetLegend($this->rawdata->legends[0]);
    $graph->AddY2($bplot);
    $graph->SetY2Scale("log");
    $graph->y2axis->SetColor("orange");

    // Create the linear error plot
		$lineplot =  array();
		//print_r($this->rawdata->legends);exit;
		for ($i = 1; $i < count($this->rawdata->ydata); $i++)
		{
      $v = $this->rawdata->ydata[$i];
			$lineplot[$i-1]=new LinePlot($v);
			$lineplot[$i-1]->SetColor($this->get_rcolor());
			$lineplot[$i-1]->SetWeight(2);
			$lineplot[$i-1]->SetLegend($this->rawdata->legends[$i]);
			$graph->Add($lineplot[$i-1]);
			$i++;
		}
    $graph->SetScale("textlin");
		$graph->legend->Pos(0.05,0.95,"right","bottom");
		$graph->legend->setLayout(LEGEND_HOR);

		$graph->yaxis->scale->ticks->SupressFirst();
		$graph->y2axis->scale->ticks->SupressFirst();
		$graph->yaxis->title->Set($this->rawdata->ytitle);

		$graph->xaxis->SetTextTickInterval($this->rawdata->tick);
		$graph->title->SetFont(FF_VERDANA,FS_NORMAL,8);
		//$graph->yaxis->title->SetFont(FF_VERDANA,FS_NORMAL,10);
		$graph->xaxis->SetFont(FF_ARIAL,FS_NORMAL,6);
		$graph->xaxis->SetTickLabels($this->rawdata->xdata);
    $graph->xaxis->SetLabelAngle(20);

    //$graph->xaxis->title->Set("X-title");
    //$graph->yaxis->title->Set("Y-title");

    // Display the graph
    $graph->Stroke();
  }/*}}}*/

//-------------------[PRIVATE]------------------------------

	//setup graph
	function _init_graph()/*{{{*/
	{
    $graph = new Graph($this->rawdata->imgsize[0], $this->rawdata->imgsize[1],"auto");
    $graph->img->SetMargin($this->rawdata->margin[0],$this->rawdata->margin[1],$this->rawdata->margin[2],$this->rawdata->margin[3]);
    $graph->SetScale("textlog");
    $graph->SetShadow();

    $graph->ygrid->Show(true,true);
    $graph->xgrid->Show(true,false);
		$graph->SetMarginColor('lightblue');

		$graph->title->Set($this->rawdata->title);
		$graph->title->SetFont(FF_FONT2,FS_BOLD);
		$graph->xaxis->title->Set($this->rawdata->xtitle);
		$graph->xaxis->title->SetFont(FF_FONT2,FS_BOLD);
		$graph->yaxis->title->Set($this->rawdata->ytitle);
		return $graph;
	}/*}}}*/
}

class GraphData
{
	var
		$tipe = "line",
		$ydata = array(),
    $xdata = array(),
		$monthname = array("Jan","Feb","Mar","Apr","May","Jun","Jul","Aug","Sep","Oct","Nov","Dec"),
		$imgsize = array(500,300),
		$margin = array(40,40,20,40),
    $tick = 1,
		$legends = array(),
		$label_type = "0", //for pie
		$label_format = "%.1f%%", //for pie
		$theme = "water", //for pie
    $angle = "", //for pie
		$xtitle = "Bulan",
		$ytitle = "",
		$size = "",
		$center = "",
		$title = "";
	
}
?>
