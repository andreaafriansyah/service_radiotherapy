<?php
/**
 * Luki R <luki@terakorp.com>
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class poly_image extends modules
{
  var $modname = "Data Gambar Poliklinik";
  var $errmsg  = "";

  //parameter 'base' is a caller class that extends base class
  function poly_image(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("poly_image: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("poly_image: no submenu '$submenu' function");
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
    else 
    {
      $this->tpl = $base->getMessagePage($base->getLang('Module Tidak Ada'));
    }
    //else return $this->sub_view_flow($base);
  }/*}}}*/

		
	function sub_list_image($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('poly_list_image.html');
		$did = $this->get_var('did',-1);
		$tpl->defineDynamicBlock('row');

		$sql= "SELECT * FROM department WHERE is_sub_dept='t' AND did='$did'";
		$rs = $base->dbquery($sql);
    $title = $base->getLang('Daftar Image Poliklinik')." ".$rs->fields['name_short'];
    //$sql1  = "SELECT name_short,did FROM poly_list ORDER BY name_short";
	$sql1 = "select * from
			(
			(SELECT name_short,did 
             FROM poly_list 
             WHERE dept_type='0'
             ORDER BY name_short)
			union all
			(select name_short,did from department where dept_code='ugd')
			) a";
	
    $rs1   = $base->dbQuery($sql1);
    $lnd   =  $rs1->getMenu2('did',$did,true,false,0, ' onchange="this.form.submit();" class="textbox"');

    $tpl->assign(array(
              'TITLE'=> $title,
              'ND'=>$base->getLang('Nama Poliklinik'),
              'LND'=>$lnd,
              'KODE'=>$base->getLang('Nama File'),
              'NAMA'=>$base->getLang('Keterangan'),
              'ADD' =>  $base->getLang('Tambah Image'),
              'DID'=>$did,
              'SID'=>SID,
              ));

    $sql = "SELECT dimgid,orig_filename,keterangan FROM dept_image WHERE did='$did'";
    $p = new TeraNavbar($base);
    $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
    $l= "";
    $links = $p->getlinks("all","on");

    if($count_row > $base->kcfg['maxnum'])
    {
      for ($y = 0; $y < count($links); $y++)
      {
          $l .= $links[$y] ."&nbsp;&nbsp;";
      }
      $tpl->assign('PREVNEXT',$l);
    }
    else
    {
      $tpl->assign('PREVNEXT','');
    }

    $kosong = ($did != -1)?
              '<tr bgcolor="#f5f5f5" height="20"><td colspan="4"><center><font color="#6A6A6A">'.$base->getLang('Tidak ada data !').'</font></center></td></tr>' :
              '<tr bgcolor="#f5f5f5" height="20"><td colspan="4"><center><font color="red">'.$base->getLang('Pilih Nama Departemen').'</font></center></td></tr>';
    
    if ($rs->EOF)
    {
      $tpl->assign('KOSONG' , $kosong);
      $tpl->assign('row','');
    }

    while (!$rs->EOF)
    {
      $tpl->assign('KOSONG' , '');
      $tpl->assignDynamic('row', array(
        'VFILE' => $rs->fields['orig_filename'],
        'VKET'  => $rs->fields['keterangan'],
        'DIMGID' => $rs->fields['dimgid'],
      ));
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }
    
    $this->tpl = $tpl;
		}/*}}}*/


	function sub_poly_image_add($base)/*{{{*/
	{
		$tpl= $base->_get_tpl('poly_image_add.html');
    $subcmd = "add";
    

		$tpl->assign(array(
									'TITLE'		=> $base->getLang('Tambah Data File Image Poliklinik'),
							  	'KET'     => $base->getLang('Keterangan'),
                  'VKET'    => '',
                  'DEPT'    => $base->getLang('Poliklinik'),
                  'SDEPT'   => $this->get_dept_select($base,$this->get_var('did'),''),
									'FILE'    => $base->getLang('File Image'),
									'DIMGID'	=> '',
									'SUBCMD'	=> $subcmd,
									'RUBAH'	=> $base->getLang('Tambah'),
									'BATAL'	=> $base->getLang('Batal'),
                  'ISEDIT'=> 'no',
											));
		$this->tpl = $tpl;
	}/*}}}*/
		
	function sub_poly_image_edit($base)/*{{{*/
	{
		$tpl= $base->_get_tpl('poly_image_add.html');
    $subcmd = "edit";
    $dimgid = $this->get_var('dimgid',-1);
    $sql = "SELECT * FROM dept_image WHERE dimgid='$dimgid'";
    $rs = $base->dbquery($sql);
    if ($rs->EOF)
    {
      $tpl = $base->getMessagePage($base->getLang('No File found.'));
      return;
    }

		$tpl->assign(array(
							'TITLE'		=> $base->getLang('Edit Data File Image Poliklinik'),
							 'KET'     => $base->getLang('Keterangan'),
                  'VKET'    => $rs->fields['keterangan'],
                  'DEPT'    => $base->getLang('Poliklinik'),
                  'SDEPT'   => $this->get_dept_select($base,$rs->fields['did'],''),
									'FILE'    => $base->getLang('File Image'),
									'DIMGID'	=> $rs->fields['dimgid'],
									'SUBCMD'	=> $subcmd,
									'RUBAH'	=> $base->getLang('Simpan'),
									'BATAL'	=> $base->getLang('Batal'),
                  'ISEDIT'=> 'yes',
											));
		$this->tpl = $tpl;
	}/*}}}*/

  function sub_poly_image_act($base)/*{{{*/
	{
    $subcmd = $this->get_var('subcmd');

    $files = $base->get_uploaded_files('img',array("jpg","png"),true);
    if ($subcmd == 'add')
    {
      if (count($files) < 1)
      {
        $this->tpl = $base->getMessagePage($base->getLang('No Files found.'));
        return;
      }
      $record = array();
      $record['orig_filename']= $files[0]['name'];
      $record['data']= $files[0]['content'];
      $record['did'] = $this->get_var('did');
      $record['keterangan'] = $this->get_var('keterangan');
      $sql = "SELECT * FROM dept_image WHERE 1=2";
      $rs = $base->dbquery($sql);
      $sql = $base->db->getInsertSQL($rs,$record);
      $base->dbquery($sql);
    }
    elseif ($subcmd == 'delete')
    {
      $dimgid = $this->get_var('dimgid',-1);
      $sql = "DELETE FROM dept_image WHERE dimgid='$dimgid'";
      $base->dbquery($sql);
      header("Location:".$_SERVER["HTTP_REFERER"]);
    }
    elseif ($subcmd == 'edit')
    {
      $dimgid = $this->get_var('dimgid',-1);
      $sql = "SELECT * FROM dept_image WHERE dimgid='$dimgid'";
      $rs = $base->dbquery($sql);
      $record = array();
      $record['keterangan'] = $this->get_var('keterangan');
      if (count($files) > 0)
      {
        $record['orig_filename']= $files[0]['name'];
        $record['data']= $files[0]['content'];
      }
      $record['did'] = $this->get_var('did');
      $sql = $base->db->getUpdateSQL($rs,$record);
      $base->dbquery($sql);
    }
    header("Location:".$_SERVER["HTTP_REFERER"]);
    $this->sub_list_image($base);
	}/*}}}*/


  function sub_show_image($base)/*{{{*/
  {
    $dimgid = $this->get_var('dimgid');
    if ($dimgid == '')
    {
      $this->tpl = $base->getMessagePage($base->getLang('File ID is required.'));
    }
    else
    {
      $this->tpl = $base->getMessagePage($base->getLang("<img border='0' src='?mod=poly_image_show&cmd=real_show_image&dimgid={$dimgid}&SID=".MYSID."'><br><br><input type='button' class='buttons' onCLick='window.close();' value='".$base->getLang('Tutup')."'>"));
    }
  }/*}}}*/

  function sub_real_show_image($base)/*{{{*/
  {
    $dimgid = $this->get_var('dimgid',-1);
    header('Content-type: image/png');
    $sql = "SELECT data FROM dept_image WHERE dimgid='$dimgid'";
    $data = $base->dbGetOne($sql);
    if ($data == '')
    {
      $im = @ImageCreate (400, 400)
        or die ("Cannot Initialize new GD image stream");
      $background_color = ImageColorAllocate ($im, 255, 255, 255);
      //$text_color = ImageColorAllocate ($im, 233, 14, 91);
      //ImageString ($im, 1, 5, 5, $base->getLang('[no image]'), $text_color);
      ImagePng ($im);
      imagedestroy($im);
      exit;
    }
    else
    {
      echo base64_decode($data);
      exit;
    }
  }/*}}}*/


//====PRIVATE=======

  
  function get_dept_select($base,$did,$onchange="return true;")/*{{{*/
  {
    //$sql1  = "SELECT name_short,did FROM poly_list ORDER BY name_short";
	$sql1 = "select * from
			(
			(SELECT name_short,did FROM poly_list ORDER BY name_short)
			union all
			(select name_short,did from department where dept_code='ugd')
			) a";	
    $rs1   = $base->dbQuery($sql1);
    $lnd   = $rs1->getMenu2('did',$did,true,false,0, " onchange=\"$onchange\" class=\"textbox\"");
    return $lnd;
  }/*}}}*/

}
?>
