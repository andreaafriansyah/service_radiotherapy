<?php
/* readme {{{
-------------------------------------------------
A Class to parse xml configs configuration
Author: Luki R. <luki@karet.org>
-------------------------------------------------
}}}*/

class ParseConfig
{
	var $pgsub = array(); //required tag
  var $xattr = array(); //required tag's attributes minus 'name' attributes
  var $base     = "";   //base class
  var $contents;        //temporary xml values
  var $xtags;           //temporary xml tags

	//constructor, *must* be called
	function ParseConfig(&$base)/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("parseconfig class: base class not loaded");
		$this->base = $base;
	}
	/*}}}*/

	//get and parse xml
	function getcfg($modname, $subname=array())/*{{{*/
	{
		//nama section di xml layout
		//$this->pgsub = $subname;
		foreach ($subname as $k=>$v) $this->pgsub[$v] = "";
		$sql = "SELECT data FROM {$this->base->kcfg['table']['configs']} WHERE confname='$modname'";
		$rs = $this->base->dbquery($sql,"getcfg: error");
		$data = $rs->fields['data'];
    if ($data == "") htmldie("no config found");
		$rs->close();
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
		$this->_process_tag();
	}/*}}}*/

	/*-----[PRIVATE]------*/

	//prosess collected xml tag
	function _process_tag($xtag="")/*{{{*/
	{
		//if (is_array($xtag)) $this->pgsub = $xtag;
		foreach ($this->xtags as $k=>$v)
		{
			if (isset($this->pgsub[$k]))
			{
				for ($i=0; $i<count($v); $i+=2)
				{
					for($x=0; $x < ($v[count($v)-1] - $v[0]); $x++)
					{
						$this->_savexml($this->contents[$v[$i]+$x],$k);
					}	
				}
			}
		}
	}/*}}}*/
	
  //save xml tag to internal variabel
  function _savexml($val,$mykey)/*{{{*/
  {
    $sname = $val['attributes']['name'];
    //unset($val['attributes']['name']);
    if (count($val['attributes']) > 0)
		{
			if (isset($this->xattr[$mykey][$val['tag']][$sname]))
			{
				$tmp = $this->xattr[$mykey][$val['tag']][$sname];
				unset($this->xattr[$mykey][$val['tag']][$sname]);
				$this->xattr[$mykey][$val['tag']][$sname][] = $tmp;
				$this->xattr[$mykey][$val['tag']][$sname][] = $val['attributes'];
			}
			else
			{
     		$this->xattr[$mykey][$val['tag']][$sname] = $val['attributes'];
			}
      //array_push($this->xattr[$mykey][$val['tag']][$sname],$val['attributes']);
		}
  }/*}}}*/

}

/* vim: set sw=2 ts=2 foldmethod=marker cindent : */
?>
