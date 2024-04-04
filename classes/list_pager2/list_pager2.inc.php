<?php
/**
* please see: complex_page.inc.php
* @author Luki R. <luki@karet.org>
*/

require_once(KCFG_BASEDIR.'classes/adodb/adodb-pager.inc.php');

class List_Pager2 extends ADODB_Pager
{
	var $edit_img = 'images/edit_modify.gif';
	var $del_url  = '';
	var $edit_url  = '';
	var $del_img  = 'images/delete.gif';
	var $row_pkey = array();
	var $col1 = '#f3f3f3';
	var $col2 = '#ffffff';
	var $row_numbering = false;
	var $pager_id = 'pager1';
	var $row_cmds = array();
  var $gridAttributes = " class=\"normaltext\" BORDER='0' WIDTH='98%' id='normaltext' cellspacing='1' cellpadding='3'";
  var $subtotal_cols = array();
  var $_subtotal_vals = array();
  var $subtotal_titles = array();
  var $format_money_cols = array();
	
	function List_Pager2(&$db,$sql,$pager_id,$render_nav)/*{{{*/
	{
		$this->pager_id = $pager_id;
		$this->ADODB_Pager($db,$sql,$pager_id,$render_nav);
	}/*}}}*/

	//modified from rs2html
	function RenderGrid($app="")/*{{{*/
	{
		$gSQLBlockRows = $this->rows;
		$gSQLMaxRows = 1000; // max no of rows to download
    if ($gSQLBlockRows < 0)
    {
      $gSQLMaxRows = 32000*8;
      $gSQLBlockRows = $gSQLMaxRows;
    }
		//rs2html($this->rs,$this->gridAttributes,$this->gridHeader,$this->htmlSpecialChars);
		$s ='';$rows=0;$docnt = false;
		if (!$this->rs) 
		{
			printf(ADODB_BAD_RS,'RenderGrid');
			return false;
		}
	
		if (! $this->gridAttributes) $this->gridAttributes = "BORDER='1' WIDTH='98%'";
		//else $docnt = true;
		$typearr = array();
		//$ncols = $this->rs->FieldCount();
		$ncols = count($this->gridHeader);
		if ($ncols <= 0) $ncols = $this->rs->FieldCount();

		$hascmd = false;
		if (($this->del_url != '') || ($this->edit_url != '') || count($this->row_cmds)>0 )
		{
			$ncols++;
			$hascmd = true;
		}
		
		$hdr = "<div class=\"listing\"><div class=\"listwrap\">
      <TABLE $this->gridAttributes>\n\n";

		if ($this->row_numbering)
		{
			$hdr .= '<thead> <TH>No.</TH>';
		}
		
		for ($i=0; $i < $ncols; $i++) 
		{	
			$field = $this->rs->FetchField($i);
			if ($this->gridHeader) $fname = $this->gridHeader[$i];
			else $fname = htmlspecialchars($field->name);	
			$typearr[$i] = $this->rs->MetaType($field->type,$field->max_length);

      $fname = strtoupper($fname);
      
      $a1=$a2='';
      if (@$this->orderby[$field->name] != '')
      {
        //parse_str($GLOBALS['QUERY_STRING'], $tmpa);
        global $_GET;
        $tmpa = $_GET;
        if ($GLOBALS['_sorttype'] == 'DESC') 
        {
          $img = "<img src=\"images/down.gif\" border=\"0\">";
          $sorttype = 'ASC';
        }
        else
        {
          $img = "<img src=\"images/up.gif\" border=\"0\">";
          $sorttype = 'DESC';
        }
        $tmpa['_sorttype'] = $sorttype;
        $tmpa['_sortkey'] = $field->name;
        $qry = '';
        foreach ($tmpa as $k=>$v)
        {
          $qry .= "$k=$v&";
        }
        $a1 = "<a href=\"?$qry\">";
        $a2 = "</a>";
        if ($GLOBALS['_sortkey'] == $field->name)
        {
          $a1 = $a1 . "<b>";
          $a2 = "$img</b>" . $a2;
        }
      }
      
			if (strlen($fname)==0) $fname = '&nbsp;';
			//$hdr .= "<TH align=left>$fname</TH>";
      $hdr .= "<TH align=left>$a1 $fname $a2</TH>";
            
		}

		$html = $hdr . '</thead>';
		
		// smart algorithm - handles ADODB_FETCH_MODE's correctly!
		//$numoffset = isset($this->rs->fields[0]); //jisss errorrrr!!
    if (count($this->rs->fields) != $ncols) $numoffset = true;
    else $numoffset = false;

		$r = 0;
		while (!$this->rs->EOF) 
		{
			$r++;
			if ($r % 2 == 0) $col = $this->col1;
			else $col = $this->col2;
			
			$s .= "<TR valign=top bgcolor=$col>\n";

			if ($this->row_numbering)
			{
				//$pnum = (intval($app->get_var($this->pager_id.'_nextpage'),1) - 1);
				$pnum = (($this->curr_page - 1) * $this->rows) + $r;
				
				$s .= "<TD> &nbsp; $pnum</TD>";
			}
	
	
			$numcol = $ncols;
			if ($hascmd) $numcol--;
			for ($i=0, $v=($numoffset) ? $this->rs->fields[0] : reset($this->rs->fields); 
				$i < $numcol; 
				$i++, $v = ($numoffset) ? @$this->rs->fields[$i] : next($this->rs->fields)) 
			{
			
				$type = $typearr[$i];
				switch($type) 
				{
				case 'T':
					$s .= "	<TD>".$this->rs->UserTimeStamp($v,"D d, M Y, h:i:s") ."&nbsp;</TD>\n";
					break;
				case 'D':
					$s .= "	<TD>".$this->rs->UserDate($v,"d-m-Y") ."&nbsp;</TD>\n";
					break;
				case 'I':
				case 'N':
          $_val = $v;
          $algn = '';
          if ($this->format_money_cols[$i] != '')
          {
            $_val = @number_format($v,0,',','.');
            $algn = ' align=right';
          }
          //$s .= "	<TD$algn>".stripslashes((trim($_val))) ."&nbsp;</TD>\n";
          // modified by UQ biar saat masuk ke excel tidak ada &nbsp;
          $s .= "	<TD$algn>".stripslashes((trim($_val))) ."</TD>\n";
			   	
					break;
				default:
					if ($htmlspecialchars) $v = htmlspecialchars(trim($v));
					$v = trim($v);
					if (strlen($v) == 0) $v = '&nbsp;';
					$s .= "	<TD>". str_replace("\n",'<br>',stripslashes($v)) ."</TD>\n";
			  
				}

        if ($this->subtotal_cols[$i] != '')
        {
          $this->_subtotal_vals[$i] += $v;
        }
			} // for
			//print_r($this->rs->fields);

      //pkeys
			$pk = '';
      $idpk = '0';
      if (is_array($this->row_pkey))
			foreach($this->row_pkey as $k=>$v) 
			{
				$pk .= "&{$v}=".rawurlencode($this->rs->fields[$v]);
        $idpk = $this->rs->fields[$v];
			}

      
			if ($hascmd)
			{
				$s .= " <TD align='right' bgcolor='#efeffe'>";
				if ($this->del_url != '')
				{
					$url = $this->del_url . $pk;
					$s .= "&nbsp;<a href='{$url}' onClick=\"if (confirm('Delete this row ?')) {return true;} else { return false;}\"><img border=0 src='{$this->del_img}' title=\"DELETE\"></a> &nbsp; ";
				}
				//
				if ($this->edit_url != '')
				{
					$url = $this->edit_url . $pk;
					$s .= "&nbsp;<a href='{$url}'><img border=0 src='{$this->edit_img}' title='EDIT'></a>";
				}
				//
				foreach ($this->row_cmds as $kkk=>$vvv)
				{
          $lnk = str_replace('{PKID}',$idpk,str_replace('{ROWID}',$pk,$vvv));
					$s .= "&nbsp;" . $lnk;
				}
				$s .= " </TD>";
			}
			
			$s .= "</TR>\n\n";
			  
			$rows += 1;
			if ($rows >= $gSQLMaxRows) 
			{
				$rows = "<p>Truncated at $gSQLMaxRows</p>";
				break;
			} // switch

			$this->rs->MoveNext();
	
			// additional EOF check to prevent a widow header
			if (!$this->rs->EOF && $rows % $gSQLBlockRows == 0) 
			{
				//if (connection_aborted()) break;// not needed as PHP aborts script, unlike ASP
				$html .= $s ."</TABLE> </div>\n\n";
				$s = $hdr;
			}
		} // while

  if (@count($this->subtotal_cols) > 0)
    {
			$r++;
			if ($r % 2 == 0) $col = 'rowB';
			else $col = 'rowA';
			
			$ssubt = "<TR valign=top class='$col'>\n";
      if (($this->row_numbering))
      {
        $ssubt .= "<TD align='right'>&nbsp;</TD>";
        $addno = 1;
      }
      else $addno = 0;
      
		  for ($i=1,$n=0; $i <= $ncols; $i++,$n++) 
  		{
        if ($this->subtotal_titles[$n] != '')
        {
          $ssubt .= "<TD align='right'>{$this->subtotal_titles[$n]}&nbsp;</TD>";
        }
        elseif ($this->subtotal_cols[$n] != '')
        {
          //$ssubt .= "<TD align='right'>".@number_format($this->_subtotal_vals[$n],0,',','.')."&nbsp;</TD>";
          //modified by UQ biar saat masuk ke excel tidaka ada &nbsp;
          $ssubt .= "<TD align='right'>".@number_format($this->_subtotal_vals[$n],0,',','.')."</TD>";

        }
        else
        {
          $ssubt .= "<TD align='right'>&nbsp;</TD>";
        }
      }
      $ssubt .= "</TR>\r\n";
    }

		$html .= $s."</div> </div> </TABLE>\n\n";
	
		return $html;
	}/*}}}*/
}
?>
