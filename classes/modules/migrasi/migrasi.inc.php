<?php
/**
 * @author luki@terakorp.com
 * @last modified: 2006-11-10 12:47:26
 * Showing main App Migrasi 
 *
*/

class migrasi extends modules
{
  var $tpl = "";
  var $modname = "Migrasi";
  var $pesan = "";

	var $msg = '';

  //parameter 'base' is a caller class that extends base class
    function migrasi(&$base,$submenu="")/*{{{*/
    {
    if (!defined("BASE_LOADED")) die("Migrasi: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("Migrasi: no submenu '$submenu' function");
    return $this;
  }/*}}}*/

  function sub_view_flow($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('module_flow.html');
    $tpl->assign('IMG','images/finance_flow.png');
    $this->tpl =& $tpl;
  }/*}}}*/
    
  function sub_controller($base)/*{{{*/
  {
    $submenu = $this->get_var('cmd');
    if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else return $this->sub_migrasi_add($base);
  }/*}}}*/

  function sub_view_module_name($base)/*{{{*/
  {
    $this->tpl = $base->_get_tpl('one_var.html');
    $this->tpl->assign('ONE','<h1 class="CTitle">'.$this->modname.' </h1>');
  }/*}}}*/

  function sub_migrasi_menu($base)/*{{{*/
  {
    loadclass('modules.masterdata');
    $app = new masterdata($base,'masterdata_menu');
    $this->tpl = $app->tpl;
  }/*}}}*/

  function sub_migrasi_add($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("migrasi.html");
    $rs  = $base->dbQuery("select setup_name,setup_value from global_setup where setup_group='migrasi'");
    $tpl->Assign(array(
      'migrasi' => $rs->getMenu2('gsid', '', false, false, 0,'class="box" style="width:105px"'),
      ));
    $this->tpl = $tpl;
  }/*}}}*/

  
  function sub_migrasi_add_act($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("one_var.html");

    //$file   = $this->get_var('file');
    $class  = $this->get_var('gsid');
    
    $files = $base->get_uploaded_files('file',array('csv'), false, true);//4'th param: only return filenames
    //print_r($files);return;
    
    if(count($files) > 0)
		{
			$file = $files[0]['name'];
    }

    
    $ok =true;
    if (count($files) > 0)
    {
      $path = $base->kcfg['basedir']."images/migrasi";

      if (is_file($path.'/'.$file)) 
        $ok = @unlink($path.'/'.$file);

      $err = $ok ? '' : 'Failed while deleting old file.';
      
      $echo = $err;

      if ($ok && $fp = @fopen($path.'/'.$file, 'w'))
      {
				$ok = @fwrite($fp, $files[0]['content']);
        fclose($fp);
      }
      else 
      {
        $ok = false;
        $err = 'Failed while saving file.';
        $echo = $err;
      }
    }


    $echo  .= "Class Name :".$class;     
    $echo  .= "<br> File Name :".$path.'/'.$file; 
    
    loadclass('modules.'.$class);
    $app = new $class($base,'migrasi_data');

    $tpl -> assign(array(
      'ONE' => $echo,
      ));
    
    $this->tpl = $tpl;
  }/*}}}*/
}

// vim: sw=2 ts=2 foldmethod=marker cindent 
?>
