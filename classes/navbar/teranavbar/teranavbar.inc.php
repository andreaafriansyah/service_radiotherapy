<?php
/**
	* Navbar class with adodb
	* ver. 1
*/


class TeraNavbar extends Navbar
{
	var $row;
	var $brs;
	var $base;
	var $maxpage;
  var $show_page_num = true; //slow if true , 2 x query utk cari count()
  var $rs;
	
	function TeraNavbar(&$base,$brs='',$hal='')
	{
        global $_GET, $_POST;
		$this->base = $base;
		if($brs!='')
		{
			$this->row = $_GET[$brs] ? $_GET[$brs] : $_POST[$brs];
			$this->brs = $brs;
		}
		else
		{
			$this->row = $_GET['row'] ? $_GET['row'] : $_POST['row'];
			$this->brs = 'row';
		}

		if ($hal > 0)
      $this->row = ($hal - 1);
	}

  // The next function runs the needed queries.
  // It needs to run the first time to get the total
  // number of rows returned, and the second one to
  // get the limited number of rows.
  //
  // $sql parameter :
  //  . the actual SQL query to be performed
  //
  // $db parameter :
  //  . the database connection link
  //
  // $numtoshow parameter :
  //  . maximum row per page
	function Execute($sql,$numtoshow=10,$maxpage=10)
	{
		$this->numrowsperpage = $numtoshow;
		$this->maxpage = $maxpage;
		$start = $this->row * $numtoshow;
        if ($this->show_page_num === true)
        {
      		$rs = $this->base->dbquery($sql);
    	  	$this->total_records = $rs->recordCount();
    		  return $this->base->dbSelectLimit($sql,$numtoshow,$start);
        }
        else
        {
    	  	$this->total_records = 1;
    		  $this->rs = $this->base->dbSelectLimit($sql,$numtoshow,$start);
    		  return $this->rs;
        }

	}

	// execute ke db2
	function Execute2($sql,$numtoshow=10,$maxpage=10)
	{
		$this->numrowsperpage = $numtoshow;
		$this->maxpage = $maxpage;
		$start = $this->row * $numtoshow;
        if ($this->show_page_num === true)
        {
      		$rs = $this->base->dbquery2($sql);
    	  	$this->total_records = $rs->recordCount();
    		  return $this->base->dbSelectLimit2($sql,$numtoshow,$start);
        }
        else
        {
    	  	$this->total_records = 1;
    		  $this->rs = $this->base->dbSelectLimit2($sql,$numtoshow,$start);
    		  return $this->rs;
        }

	}

  // This function creates an array of all the links for the
  // navigation bar. This is useful since it is completely
  // independent from the layout or design of the page.
  // The function returns the array of navigation links to the
  // caller php script, so it can build the layout with the
  // navigation links content available.
  //
  // $option parameter (default to "all") :
  //  . "all"   - return every navigation link
  //  . "pages" - return only the page numbering links
  //  . "sides" - return only the 'Next' and / or 'Previous' links
  //
  // $show_blank parameter (default to "off") :
  //  . "off" - don't show the "Next" or "Previous" when it is not needed
  //  . "on"  - show the "Next" or "Previous" strings as plain text when it is not needed
  function getlinks($option = "all", $show_blank = "off", $lang = "in") 
	{
    $extra_vars = $this->build_geturl();
    $file = $this->file;
    $number_of_pages = ceil($this->total_records / $this->numrowsperpage);
    $curpage = abs(@floor($this->row / $this->maxpage));
		//check current page num
		$startpage = $curpage * $this->maxpage;

    if ($lang == 'en') {
      $this->str_first = $this->str_first_en;
      $this->str_previous = $this->str_previous_en;
      $this->str_next = $this->str_next_en;
      $this->str_last = $this->str_last_en;
    }
		
    $subscript = 0;
    if ($this->show_page_num)
    {
    //for ($current = $startpage; $current < $number_of_pages; $current++) 
    for ($current = $startpage; $current < $number_of_pages; $current++) 
		{
      if ((($option == "all") || ($option == "sides")) && (($current == 0) || ($current == $startpage)))
			{
	$array[0] = '<A HREF="' . $file . '?'.$this->brs.'=0' . $extra_vars . '">' . $this->str_first . '</A>';

        if ($this->row > 0)
          $array[0] .= '<A HREF="' . $file . '?'.$this->brs.'=' . ($this->row - 1) . $extra_vars . '">' . $this->str_previous . '</A>';
        elseif (($this->row == 0) && ($show_blank == "on"))
          $array[0] .= '<span>' . $this->str_previous . '</span>';
      }

      if (($option == "all") || ($option == "pages")) 
			{
				if ($current == $this->maxpage + $startpage)
				{
					$array[++$subscript] = '<A HREF="' . $file . '?'.$this->brs.'=' . $current . $extra_vars . '">...</A>';
				}
				elseif ($current > $this->maxpage + $startpage)
				{
				}
				else
				{
	        if ($this->row == $current)
  	        $array[++$subscript] = ($current > 0 ? ('<span>' . ($current + 1) . '</span>') : '<span>' . 1 . '</span>');
    	    else
      	    $array[++$subscript] = '<A HREF="' . $file . '?'.$this->brs.'=' . $current . $extra_vars . '">' . ($current + 1) . '</A>';
				}
      }
	  
      if ((($option == "all") || ($option == "sides")) && ($current == ($number_of_pages - 1))) {
        if ($this->row != ($number_of_pages - 1))
          $array[++$subscript] = '<A HREF="' . $file . '?'.$this->brs.'=' . ($this->row + 1) . $extra_vars . '">' . $this->str_next . '</A>';
        elseif (($this->row == ($number_of_pages - 1)) && ($show_blank == "on"))
          $array[++$subscript] = '<span>' . $this->str_next . '</span>';

        $array[++$subscript] .= '<A HREF="' . $file . '?'.$this->brs.'=' . ($number_of_pages - 1) . $extra_vars . '">' . $this->str_last . '</A>';
      }
    }
    }
    else //show prev next aja, faster
    {
      $orig_extra_vars= $extra_vars;
      //hack fix prev ...
      global $_GET;
      if ($_GET['beda1'] == 0) $_GET['beda1'] = $_GET['beda0'];
      $_GET['no'] = $_GET['no'] - ($_GET['beda1'] + $_GET['beda0']);
      $extra_vars = $this->build_geturl();

      if ((($option == "all") || ($option == "sides")) && (($current == 0) || ($current == $startpage)))
			{
        if ($this->row > 0)
          $array[0] = '<A HREF="' . $file . '?'.$this->brs.'=' . ($this->row - 1) . $extra_vars . '">' . $this->str_previous . '</A>';
        elseif (($this->row == 0) && ($show_blank == "on"))
          $array[0] = '<span>' . $this->str_previous . '</span>';
      }

      $extra_vars = $orig_extra_vars;
      if ((($option == "all") || ($option == "sides")) && ($current == ($number_of_pages - 1))) {
        if (!$this->rs->EOF)
          $array[++$subscript] = '<A HREF="' . $file . '?'.$this->brs.'=' . ($this->row + 1) . $extra_vars . '">' . $this->str_next . '</A>';
        elseif (($this->row == ($number_of_pages - 1)) && ($show_blank == "on"))
          $array[++$subscript] = '<span>' . $this->str_next . '</span>';
      }


    }
    return $array;
  }


  // This function creates a string that is going to be
  // added to the url string for the navigation links.
  // This is specially important to have dynamic links,
  // so if you want to add extra options to the queries,
  // the class is going to add it to the navigation links
  // dynamically.
  function build_geturl()
  {
    global $REQUEST_URI, $REQUEST_METHOD, $_GET, $_POST, $QUERY_STRING,$_SERVER;

	list($fullfile, $voided) = explode("?", $REQUEST_URI);
	
  if ($REQUEST_METHOD == '')
  {
    if (count($_POST)>0) $REQUEST_METHOD = 'POST';
    else $REQUEST_METHOD = 'GET';
  }

    //$this->file = $fullfile;
	$this->file = basename($_SERVER["SCRIPT_NAME"]);
    $cgi = $REQUEST_METHOD == 'GET' ? $_GET : $_POST;
    reset ($cgi);
    while (list($key, $value) = each($cgi)) 
	{
		if (($key != $this->brs) && ($REQUEST_METHOD == 'GET'))
			$query_string .= "&" . $key . "=" . $value;		
    }
    if ($REQUEST_METHOD != 'GET')
    {
      $query_string .= "&".$QUERY_STRING;
    }
		
		if ($_GET['mod'] != '') $query_string .= "&mod={$_GET['mod']}";
	/*	if ($_GET['submod'] != '') $query_string .= "&submod={$_GET['submod']}";
		if ($_GET['sub'] != '') $query_string .= "&sub={$_GET['sub']}";
		*/
    return $query_string;
  }


}
?>
