<?php

LoadClass("treemenu");

class TreeLayout
{
	var $tree;
	var $parser = NULL;
	var $data   = "";
	var $result = array();
	var $level  = 0;
	var $_level = array();
	var $_urladd = "";
	var $_urlparam = "";
	var $_lasttag = "";
	var $_modblocks = array();
	var $base;
	var $_numblock = 0;

	function TreeLayout(&$base,$str="",$otype="file",$urladd="",$urlparam="")/*{{{*/
	{
		$this->_urladd = $urladd;
		$this->_urlparam = $urlparam;
		$this->base = $base;
		if ($otype == "file")
			$this->_dofile($str);
		else
			$this->_dostring($str);
	}/*}}}*/

	function parse()/*{{{*/
	{
		global $PHP_SELF;
		if (!$this->parser) die("failed");
		xml_parse($this->parser,$this->data);
		$this->tree = TreeGenerateMenu($this->level,$this->result, "$PHP_SELF?mod=admin&sub=setlayout&{$this->_urladd}","","x",$this->_urlparam ? $this->_urlparam : "all");
	}/*}}}*/

	function tag_open($parser,$tag,$attributes)
	{
		global $PHP_SELF;
		$newurl = "$PHP_SELF?mod=admin&pos={$this->_lasttag}&loc={$attributes['name']}:{$attributes['sub']}";
		$this->_level[$parser]++;
		if ($this->level < $this->_level[$parser]) $this->level = $this->_level[$parser];
		if ($this->_level[$parser] <= 2)
		{
			$this->_numblock = 0;
			$this->_lasttag = $tag;
			$this->result[] = array($this->_level[$parser],$tag,"","","","","","");
		}
		else
		{
			$this->_generate_blocks($attributes['name']);
			$strs = "<select name={$this->_lasttag}[{$this->_numblock}]>";
			foreach ($this->_modblocks[$attributes['name']] as $k=>$v)
			{
				if ($attributes['sub'] == $v) $sel = "selected";
				else $sel = "";
				$strs .= "<option value='{$attributes['name']}:$v' $sel>$v</option>";
			}
			$strs .= "</select>";
			$this->result[] = array($this->_level[$parser],$attributes['name'] . "--> $strs","","0","","","","","");
			//$this->result[] = array($this->_level[$parser],$attributes['name'] . "->" . $attributes['sub'],"$newurl&sub=chlayout","0","","$strs","$newurl&sub=remlayout","","");
			$this->_numblock++;
		}
	}

	function tag_close($parser,$tag)
	{
		$this->_level[$parser]--;
	}

//-------[PRIVATE]------------
	function _setup_xml()/*{{{*/
	{
		$this->parser = xml_parser_create() or die("null");
		xml_set_object($this->parser,&$this);
		xml_parser_set_option($this->parser, XML_OPTION_CASE_FOLDING, false);
		xml_set_element_handler($this->parser,"tag_open","tag_close");
	}/*}}}*/

	function _dofile($fname)/*{{{*/
	{
		if ((!$this->parser) && ($fname != "") && (file_exists($fname)))
		{
			$this->_setup_xml();
			//xml_set_character_data_handler($this->parser,"cdata");
			$this->data = @implode("",@file($fname));
			return TRUE;
		}
		elseif ($this->parser)
		{
			return TRUE;
		}

		return FALSE;
	}/*}}}*/

	function _dostring($str)/*{{{*/
	{
		if ((!$this->parser) && ($str != ""))
		{
			$this->_setup_xml();
			$this->data = $str;
			return TRUE;
		}
		elseif ($this->parser)
		{
			return TRUE;
		}

		return FALSE;
	}/*}}}*/

	function _generate_blocks($modname)
	{
		if (!isset($this->_modblocks[$modname]))
		{
			LoadClass("modules.$modname");
			$dummy = new $modname($this->base,"_dummy");
			$a = array("default","*remove*");
			foreach($dummy->BLOCKS as $k=>$v)
				array_push($a,$v);
			$this->_modblocks[$modname] = $a;
		}
	}

	
	
}
?>
