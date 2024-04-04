<?php
/**
 * Asep Nugraha <randdy_thea@yahoo.com>
 * Setting Golongan Obat
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class farmasi_set_golongan_obat extends Farmasi
{
  var $tpl     = "";
  var $modname = "Farmasi Set Golongan Obat";
  var $errmsg  = "";

  //parameter 'base' is a caller class that extends base class
  function farmasi_set_golongan_obat(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("Farmasi Set Golongan Obat: base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else 
	  htmldie("Farmasi Set Golongan Obat: no submenu '$submenu' function");
      
	  return $this;
	  
  }/*}}}*/
  
	function sub_farmasi_set_golongan_obat($base) /*{{{*/
	{
		$tpl  = $base->_get_tpl('farmasi_set_golongan_obat.html');
		
		$sqlGol  = "SELECT golongan,kode_golongan FROM mst_golongan WHERE is_log='f' OR is_log IS NULL 
					 ORDER BY golongan";
		
		$rsltGol =$base->dbQuery($sqlGol);
		 
		$cbGol   = $rsltGol->getMenu2('kode_gol','',true,0,true,'class="textbox" id="kode_gol"');
		
		$tpl->assign(array(
					'JUDUL'	    => $base->getLang('Set Golongan Obat'),
					'Nama Obat' => $base->getLang('Nama Obat'),
					'Label2'    => $base->getLang('Pilih Golongan Obat'),
					'pilih'    => $base->getLang('Pilih'),
					'simpan'    => $base->getLang('Simpan'),
					'COMBO_GOL' => $cbGol,
					'NO'        => "NO",
					'GOL'       => "GOLONGAN",
					'FUNGSI'    => "FUNGSI",
		));
		
		$this->tpl = $tpl;
	} /*}}}*/
	
	function sub_farmasi_get_obat($base) /*{{{*/
	{
		$tpl       = $base->_get_tpl('farmasi_get_obat.html');
		$tpl->defineDynamicBlock('row');
        
        $keySearch = $this->get_var('keySearch');
		
        $tpl->assign(array(
              'TITLE'                 => $base->getLang('Select item'),  
              'Pilih'                 => $base->getLang('Pilih'),
              'Kode Obat / Nama Obat' => $base->getLAng('Kode Obat / Nama Obat'),
              'Kode Obat'             => $base->getLang('Kode Obat'),
              'Nama Obat'             => $base->getLang('Nama Obat'),
              'VKEY'                  => $keySearch
        ));
		
        if(!empty($keySearch))
		{
		$sql = "SELECT kode_brg, nama_brg from mst_barang
			    WHERE is_aktif=true and kel_brg = 'OBAT' AND (LOWER(kode_brg) LIKE LOWER('%$keySearch%') OR LOWER(nama_brg) LIKE LOWER('%$keySearch%')) 
			    ORDER BY nama_brg";
		}
		else
		{
		$sql = "SELECT kode_brg, nama_brg from mst_barang
				WHERE is_aktif=true and kel_brg = 'OBAT'	 
				ORDER BY nama_brg";
		}
		
		if(!empty($this->P))  $arr=$this->P;
        else if(!empty($this->Q)) $arr=$this->Q;
        
        foreach($arr as $k => $v)
        {
          if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
        }
        $link .= $add_link;
    
        global $QUERY_STRING;
        $QUERY_STRING = $link;  
          
        $p = new TeraNavbar($base,'row');
        $p->show_page_num = false;
        $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
        $l= "";
        $links = $p->getlinks("all","on");
        if(count($links) > 0)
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
        
        if($rs->recordCount() < 1)
            $tpl->assign('row','<tr><td colspan="3">Data tidak ditemukan</td></tr>');

		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row',array(
						'VKODEOBAT' => $rs->fields['kode_brg'],
						'VOBAT'     => $rs->fields['nama_brg']
					));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}
						
		$this->tpl = $tpl;
	} /*}}}*/
	
	
	function sub_farmasi_list_gol_obat($base) /*{{{*/
	{
		$tpl = $base->_get_tpl('farmasi_list_gol_obat.html');
		$tpl->defineDynamicBlock('listGol');
		$tpl->assign(array(
					'VNO'     => "&nbsp;",
					'VGOL'    => "Belum/Tidak memiliki golongan",
					'VFUNGSI' => "&nbsp;",
					'NO'      => "NO",
					'GOL'     => "GOLONGAN",
					'FUNGSI'  => "FUNGSI",
				    ));
		$kodeObat=$this->get_var('kodeObat');
			
			
		if($kodeObat!=''){
			$sql_group   = "SELECT a.kode_golongan, a.golongan 
			         	    FROM mst_golongan a  
						    INNER JOIN mst_golongan_obat b ON b.kode_golongan=a.kode_golongan AND b.kode_brg = '".$kodeObat."'   
						    WHERE b.kode_golongan ISNULL  
						    ORDER BY a.golongan"; 
						  
			$groupSelect = "SELECT a.gid, b.kode_golongan, b.golongan 
							FROM mst_golongan_obat a 
							INNER JOIN mst_golongan b ON b.kode_golongan = a.kode_golongan 
							WHERE a.kode_brg = '".$kodeObat."'";
						  
			$resultGol    = $base->dbQuery($sql_group);
		 	$golSelected  = $base->dbQuery($groupSelect);
		
			$no=1;
			while(!$golSelected->EOF)
			{
			  $tpl->assignDynamic('listGol',array(
			  	  'VNO'		=> $no,	
                  'VGOL_ID' => $golSelected->fields['gid'],
				  'VGOL'    => $golSelected->fields['golongan'],
                  'VFUNGSI' => "<a href='#'><img id='delete_id' name='delete_id' border='0' src='images/mark1.gif' title='delete' /></a>"
			  ));
			  $tpl->parseConcatDynamic('listGol');
			  $golSelected->movenext();
			  $no++;
			}
			
		}
		$this->tpl = $tpl;
		
	} /*}}}*/
	
    function sub_get_gol_obat($base) /*{{{*/
    {
        $kode_obat = $this->get_var('kode_obat');
        
        $sql = "SELECT a.gid, b.golongan, a.kode_golongan
				FROM mst_golongan_obat a 
				INNER JOIN mst_golongan b ON b.kode_golongan = a.kode_golongan 
				WHERE a.kode_brg = '".$kode_obat."'";
        
        $rs = $base->dbQuery($sql);
        
        $dtJSON = array();
        if($rs->EOF)
        {
            $dtJSON[] = array('status'=>'0');
        }
        else
        {   
            $dtJSON[] = array('status'=>'1');
            while(!$rs->EOF)
            {
                $dtJSON[] = $rs->fields;
                $rs->movenext();
            }
        }
        die(json_encode($dtJSON));
        
    }/*}}}*/
    
	function sub_set_gol_exec($base)/*{{{*/
	{
		$status   = $this->get_var('act');
		$kodeObat = $this->get_var('kode_obat');
		$kodeGol  = $this->get_var('kode_gol');
		$gid	  = $this->get_var('gid');
		
			
		if($this->get_var('act')=='1')
		{
			$sql = "INSERT INTO mst_golongan_obat (kode_brg,kode_golongan,create_id,modify_id)
			        VALUES('".$kodeObat."','".$kodeGol."','".$_SESSION['userdata']->pid."','".$_SESSION['userdata']->pid."')";
			$ok = $base->dbQuery($sql);
		}
		else if($this->get_var('act')=='2')
		{
			$sql = "DELETE FROM mst_golongan_obat WHERE gid = ".$gid;
			$ok = $base->dbQuery($sql);
		}
		
        if($ok)
            die('sukses');
        else
            die('Gagal');
	} /*}}}*/
}

?>
