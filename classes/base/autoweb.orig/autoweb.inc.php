<?php
/* README {{{
--------------------------------------------------------------------
Description: Automatic Page Generator
Author     : Luki R.
Version    : 0.9 , 2002-06-23
support direct parameter or through xml parse.
sample xml:
====================================================================
<?xml version="1.0"?>
<autoweb>
  <section name="view">
    <sql name="view">SELECT e.eid,e.ename,s.scode,s.svalue,s.sid FROM emp e, sal s WHERE e.sid=s.sid</sql>
    <field name="eid">IdNo</field>
    <field name="ename" id="eid">Employee Name</field>
    <field name="scode" ahref="index.php?cmd=edit">Position</field>
    <field name="svalue">Salary</field>
    <param name="TITLE">View Employee</param>
    <param name="OW_WIDTH">300</param>
    <param name="OH_HEIGHT">400</param>
    <param name="BODYBGCOL">#ffffff</param>
    <param name="PAGETITLE">View All Employee</param>
  </section>
</autoweb>
====================================================================
tag 'autoweb' is not considered
}}} */
class Autoweb extends Base
{
	var $key;      //needed parameter
	var $xattr;    //array of each $key's attributes minus 'name' attribute
	var $Q;        //http query string
	var $contents; //temporary xml values
	var $xtags;    //temporary xml tags
	var $_runtype; //if "xml" then data from xml, "direct" data from direct set
	var $me="#";   //$PHP_SELF

	//contructor
	function Autoweb()/*{{{*/
	{
		global $PHP_SELF;
		$this->me = htmlentities($PHP_SELF);
		$this->me .= "?";
		$this->Q="";
		$this->_runtype="direct";
		$this->xattr=array();
		$this->key['param']=array(
			"BODYBGCOL"  => "#ffffff",
			"OW_WIDTH"   => 300,
			"OH_HEIGHT"  => 400,
			"TITLE"      => "",
			"PREV"       => "",
			"BLANK"      => "",
			"NEXT"       => "",
			"PAGETITLE"  => "",
			"max_row"    => 20,
			"alink"      => array()
			);
		$this->get_cmd($QUERY_STRING);
	}/*}}}*/
	
	//main program
	function run()/*{{{*/
	{
		global $_POST,$HTTP_POST_FILES;

		//we depend on first 4 chars to decide which cmd to run
		//so 'view' mode can be vary
		$runmode = substr($this->Q['cmd'],0,4);
		switch ($runmode)
		{
			case "view":
				$this->_doview($this->Q['cmd']);
				break;
			case "":
				$this->Q['cmd'] = "view";
				$this->_doview($this->Q['cmd']);
				break;
			default:
				htmldie("run: I give up");
				break;
		}
	}/*}}}*/

	//parse http query string
	function get_cmd()/*{{{*/
	{
		global $QUERY_STRING;
		
		parse_str($QUERY_STRING,$this->Q);
	}/*}}}*/

	//set parameters directly, may obsolete soon
	function setkey($sname,$str)/*{{{*/
	{
		foreach ($str as $k=>$v)
		{
			if (!is_array($v))
			{
				$this->key[$sname][$k] = $v;
			}
			else
			{
				$this->key[$sname][$k] = $v['value'];
				$this->xattr[$sname][$k] = $v['attributes'];
			}
		}
	}/*}}}*/

	//parse xml file
	function getxml($fname)/*{{{*/
	{
		$fp = @fopen($fname,"rb") or htmldie("getxml: file error");
		$data = @fread($fp,filesize($fname)) or htmldie("getxml: file error");
		@fclose($fp);
		if ($data == "") return;
    $xml_parser = xml_parser_create();
    xml_set_object($xml_parser,&$this);
    xml_parser_set_option($xml_parser, XML_OPTION_CASE_FOLDING, 0);
		xml_parser_set_option($xml_parser,XML_OPTION_SKIP_WHITE,1);

    if(!xml_parse_into_struct($xml_parser,$data,&$this->contents,&$this->xtags))
			die(sprintf("XML error: %s at line %d", 
				xml_error_string(xml_get_error_code($xml_parser)), 
				xml_get_current_line_number($xml_parser)));

    xml_parser_free($xml_parser);
		unset($data);
		$this->_runtype="xml";
	}/*}}}*/

	//generate needed structure
	function get_xml_section($sname)/*{{{*/
	{
		foreach ($this->xtags as $k=>$v)
		{
			if ($k == "section")
			{
				//die("($sname)");
				//search for 'name' attr
				for ($i=0; $i<count($v); $i+=2)
				{
					if ($this->contents[$v[$i]]['attributes']['name'] == $sname)
					{
						for ($x=$v[$i]; $x < $v[$i+1]; $x++)
						{
							$this->_savexml($this->contents[$x]);
						}
						return;
					}
				}
			}
		}
		htmldie("get_xml_section: tag not found");
	}/*}}}*/

	/*====[ private functions ]====*/

	//view page
	function _doview($runmode, $printout=TRUE,$uri="")/*{{{*/
	{
		$this->me .= $uri;
		if ($this->_runtype == "xml") $this->get_xml_section($runmode);
		$this->_cleanup();
		$curr_page = $this->_get_currpage($this->Q);

		$tpl = $this->_get_tpl("autoweb_list.html");
		$tpd = $this->_get_tpl("autoweb_td.html");
		$tpl->defineDynamicBlock(array("td0","tr1"));

		//parse non-dyamic vars
		$this->_parse_nondynamic(&$tpl);

		//parse table header
		foreach($this->key['field'] as $k=>$v)
		{
			$tpl->assignDynamic("td0","THDR",$v,"literal");
			$tpl->parseConcatDynamic("td0");
		}
		
		//parse table body
		$maxrow = $this->key['param']['max_row'] ? $this->key['param']['max_row'] : $this->kcfg['max_row'];
		$rs  = $this->dbPageQuery($this->key['sql'][$runmode],$maxrow,$curr_page);

		$prevnext = $this->_do_prevnext($tpl,$rs,$curr_page);

		while(!$rs->EOF)
		{
			$tpd->emptyParsedPage();
			foreach($this->key['field'] as $k=>$v)
			{
				$alink = $this->_xml_field_function($rs,$this->xattr['field'],$k);
				$tpd->assign("TBDY",$alink,"literal");
				$tpd->parseConcat("TBDY");
			}
			$tpl->assignDynamic("tr1","td",$tpd,"template");
			$tpl->parseConcatDynamic("tr1");
			$rs->moveNext();
		}
		
		if ($printout == TRUE)
		{
			$tpl->echoParsedPage();
		}
		else
		{
			return $tpl;
		}
	}/*}}}*/

	//parse non-dynamic vars
	function _parse_nondynamic(&$tpl)/*{{{*/
	{
			$tpl->assign(array(
			"TITLE" => $this->key['param']['TITLE'],
			"PAGETITLE" => $this->key['param']['PAGETITLE'],
			"BODYBGCOL" => $this->key['param']['BODYBGCOL'],
			"OW_WIDTH" => $this->key['param']['OW_WIDTH'],
			"OH_HEIGHT" => $this->key['param']['OH_HEIGHT']
			));
	}/*}}}*/

  //return tpl class
  function _get_tpl($tname)/*{{{*/
  {
    $f = KCFG_TPL . $tname;
    if (!file_exists($f) || !is_file($f)) htmldie("_get_tpl: tpl page '$tname' not found");

    $t = new TemplateObject($f);
    return $t;
  }/*}}}*/

	//do prevnext dirty job
	function _do_prevnext(&$tpl,&$rs,$curr_page)/*{{{*/
	{
    $pprev="";
    $pnext="";
    $pblank="";

    if (!$rs->EOF && (!$rs->AtFirstPage() || !$rs->AtLastPage()))
    {
      if (!$rs->AtFirstPage())
      {
          $pprev = "<a href={$this->me}&curr_page=$curr_page&next_page=".
            ($rs->AbsolutePage() - 1).">". "Previous Page</a>";
          $pblank = " &nbsp;&nbsp;&nbsp; ";
      }
      if (!$rs->AtLastPage())
      {
          $pnext = "<a href={$this->me}&curr_page=$curr_page&next_page=".
            ($rs->AbsolutePage() + 1).">". "Next Page</a>";
      }
    }
    $tpl->assign(array(
      "PREV"=>$pprev,
      "BLANK"=>$pblank,
      "NEXT"=>$pnext));
	}/*}}}*/

	//process xml tag to internal variabel
	function _savexml($val)/*{{{*/
	{
		$this->key[$val['tag']][$val['attributes']['name']] = $val['value'];
		$sname = $val['attributes']['name'];
		unset($val['attributes']['name']);
		if (count($val['attributes']) > 0)
			$this->xattr[$val['tag']][$sname] = $val['attributes'];
	}/*}}}*/

	//do function based on xml attribute at tag 'field' in correct order
	function _xml_field_function($rs,$val,$idx)/*{{{*/
	{
		if (is_array($val[$idx]))
		foreach($val[$idx] as $k=>$v)
		{
			switch ($k)
			{
				case "id":
					return "<a href={$this->me}&subcmd=edit&$v={$rs->fields[$v]}>{$rs->fields[$idx]}</a>";
					break;
				case "ahref":
					return "<a href=$v>{$rs->fields[$idx]}</a>";
					break;
				case "function":
					return $v($rs->fields[$idx]);
					break;
			}
		}
		return $rs->fields[$idx];
	}/*}}}*/
	
	//cleanup unused variabel
	function _cleanup()/*{{{*/
	{
		//we may not need it anymore
		unset($this->content);
		unset($this->xtags);
	}/*}}}*/
}

/* vim: set sw=2 ts=2 foldmethod=marker cindent : */
?>
