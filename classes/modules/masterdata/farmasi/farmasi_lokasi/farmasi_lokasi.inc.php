<?php
/**
 * cxcxcxcxcx
 * setup master lokasi/rak
*/
loadClass('navbar.teranavbar');

class farmasi_lokasi extends Farmasi
{
  var $tpl     = "";
  var $modname = "farmasi_lokasi";
	var $errmsg  = "";

  //parameter 'base' is a caller class that extends base class
  function farmasi_lokasi(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("Farmasi Lokasi : base class not loaded");

    //run parent's constructor
    $this->Modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("farmasi Lokais: no submenu '$submenu' function");
    return $this;
  }/*}}}*/
  
  
  
	function sub_list_master_rak($base) /*{{{*/
	{
		$tpl = $base->_get_tpl('list_master_rak.html');
        if ($this->get_var('xls') == 'yes')
        {
	      $tpl->defineDynamicBlock(array('row','xlshide'));
		  $tpl->Assign('xlshide','');
		  header('content-type: application/vnd.ms-excel');
		  header('Content-Disposition: attachment; filename=PBF.xls');
	
		  $filename = $base->kcfg['basedir']."/images/style.css";
		  $fd       = fopen ($filename, "r");
		  $css      = fread ($fd, filesize ($filename));
		  fclose ($fd);
		  $filename = $base->kcfg['basedir']."assets/styles/reset.css";
		  $fd       = fopen ($filename, "r");
		  $css     .= fread ($fd, filesize ($filename));
		  fclose ($fd);
		  $filename = $base->kcfg['basedir']."assets/styles/frame.css";
		  $fd       = fopen ($filename, "r");
		  $css     .= fread ($fd, filesize ($filename));
		  fclose ($fd);
		  $newtpl   = $base->_get_tpl('one_var.html');
		  $newtpl->assign('ONE'  , '<html><head><style>'.$css.'</style></head><body>');
		  $newtpl->parseConcat();
		}
		else
		{
		  $tpl->defineDynamicBlock(array('row'));
		}						
		
        $nama_rak = $this->get_var('nama_rak');
        $kode_gk = $this->get_var('kode_gk');
        
        $rs_gudang = $base->dbQuery("SELECT otoritas_d, kode_otoritas_d FROM mst_otoritas_d ORDER BY otoritas_d");
		$tpl->assign(array(
			'TITLE'		=> $base->getLang('List Master Rak/Lokasi Penyimpanan'),
            'Cari'      => $base->getLang('Cari'),
            'Tambah Rak'=> $base->getLang('Tambah Rak'),
            'VGUDANG'   => $rs_gudang->getMenu2('kode_gk',$kode_gk,true,false,0,'id="kode_gk"'),
            'VNAMA_RAK' => $nama_rak
		));
        
        if($nama_rak!='')
            $addsql = " AND lower(a.nama_rak) LIKE lower('%$nama_rak%')";
        
        if($kode_gk!='')
            $addsql .= " AND a.kode_gk=$kode_gk";
            
		$sql = "SELECT a.mrpid, a.nama_rak, a.kode_gk, b.otoritas_d FROM mst_rak_penyimpanan a
                INNER JOIN mst_otoritas_d b ON(a.kode_gk=b.kode_otoritas_d) 
                WHERE 1=1 $addsql ";
	
		if(!empty($this->P))	$arr=$this->P;
		else if(!empty($this->Q))	$arr=$this->Q;
		foreach($arr as $k => $v){
	      		if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
	  	}  
    		$link .= $add_link;
	 	global $QUERY_STRING;
	 	$QUERY_STRING = $link; 
		
		$p = new TeraNavbar($base,'row');
	  	$maxnum = 30;
		//$rs = $p->Execute($sql,$maxnum,$maxnum);
		
            if ($this->get_var('xls') == 'yes')
            {
                 $rs = $base->dbquery($sql); //ngga ada paging
				 
            }
         	else
			{
			  $rs = $p->Execute($sql,($base->kcfg['maxnum']*3),($base->kcfg['maxnum']*3));
			  //$rs = $p->Execute($sql,$maxnum,$maxnum);
			}
            		
		
		$l = "";
		$links = $p->getlinks("all", "on");
		for ($y = 0; $y < count($links); $y++)
		{
			$l .= $links[$y] . "&nbsp;&nbsp;";
		}
		$tpl->assign('PREVNEXT',$l);
		if($rs->EOF)
		{
			$tpl->assign('row','<tr><td colspan="4">Tidak ada data</td></tr>');
		}
		
		
		//select coaname from gl_coa a where a.allow_post='t' and a.coacode like '21%' order by a.coacode
		
		$no=1*$arr['row']*30;
		$det=0;
		while(!$rs->EOF)
		{	
			$no++;
			$tpl->assignDynamic('row',array(
				'VNO'		    => $no,
				'VDET'		    => $det,
				'VNAMA_RAK'	    => $rs->fields['nama_rak'],
				'VNAMA_GUDANG'	=> $rs->fields['otoritas_d'],
                'VMRPID'        => $rs->fields['mrpid'],
                'VKODE_GK'      => $rs->fields['kode_gk'],
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}
    if ($this->get_var('xls') == 'yes')
    {
        $tpl->assign("PREVNEXT"," ");  
      $newtpl->assign("PREVNEXT"," ");  
      $newtpl->assign('ONE',$tpl,'template');
      $newtpl->parseConcat();
      $newtpl->assign('ONE','</body></html>');
      $newtpl->parseConcat();
      $newtpl->echoParsedPage();
      exit;
    }
     
		$tpl->assign('JUM',$det);
		$this->tpl = $tpl;
	} /*}}}*/
	
    function sub_detail_rak($base) /*{{{*/
    {
        $tpl = $base->_get_tpl('farmasi_detail_mstrak.html');
        
        $mrpid = $this->get_var('mrpid');
        $kode_gk = $this->get_var('kode_gk');
        $nama_rak = ($mrpid!='')?$base->dbGetOne('SELECT nama_rak FROM mst_rak_penyimpanan WHERE mrpid='.$mrpid):'';
        
        $rs_gudang = $base->dbQuery('SELECT otoritas_d, kode_otoritas_d FROM mst_otoritas_d ORDER BY otoritas_d');
        
        $tpl->assign(array(
              'TITLE' => ($mrpid=='')?$base->getLang('Tambah Rak Penyimpanan'):$base->getLang('Edit Rak Penyimpanan'),
              'VNAMA_RAK' => $nama_rak,
              'VGUDANG'   => $rs_gudang->getMenu2('kode_gk',$kode_gk,true,false,0,'id="kode_gk"'),
              'VCMD'      => ($mrpid=='')?'act_add_rak':'act_edit_rak',
              'VMRPID'    => $mrpid
              ));
        $this->tpl = $tpl;
    }/*}}}*/
    
    function sub_act_add_rak($base) /*{{{*/
    {
        $nama_rak = $this->get_var('nama_rak');
        $kode_gk = $this->get_var('kode_gk');
        
        $ok = $base->dbQuery("INSERT INTO mst_rak_penyimpanan (nama_rak, kode_gk) VALUES('$nama_rak',$kode_gk)");
        
        if($ok)
        {
            echo"<script type='text/javascript'>
                    alert('Data berhasil diinput !');
                    window.location.replace('?mod=farmasi_mst_rak&cmd=list_master_rak');
                </script>";
        }
        else
        {
            echo "<script type='text/javascript'>
                    alert('Data gagal disimpan !');
                 window.location.replace('?mod=farmasi_mst_rak&cmd=detail_rak');
                 </script>   
                ";
        }
    }/*}}}*/
    
    function sub_act_edit_rak($base) /*{{{*/
    {
        $nama_rak = $this->get_var('nama_rak');
        $kode_gk = $this->get_var('kode_gk');
        $mrpid    = $this->get_var('mrpid');
        
        $ok = $base->dbQuery("UPDATE mst_rak_penyimpanan SET nama_rak='$nama_rak', kode_gk=$kode_gk WHERE mrpid=$mrpid");
        
        if($ok)
        {
            echo"<script type='text/javascript'>
                    alert('Data berhasil diupdate !');
                    window.location.replace('?mod=farmasi_mst_rak&cmd=list_master_rak');
                </script>";
        }
        else
        {
            echo "<script type='text/javascript'>
                    alert('Data gagal disimpan !');
                 window.location.replace('?mod=farmasi_mst_rak&cmd=detail_rak');
                 </script>   
                ";
        }
    }/*}}}*/
    
    function sub_act_delete_rak($base) /*{{{*/
    {
        $mrpid    = $this->get_var('mrpid');
        
        $cek = $base->dbGetOne("SELECT * FROM mst_setup_minimal WHERE mrpid=$mrpid");
        
        if($cek!='')
        echo"<script type='text/javascript'>
                alert('Data tidak bisa dihapus. Data rak telah digunakan !');
                window.location.replace('?mod=farmasi_mst_rak&cmd=list_master_rak');
            </script>";
            
        $ok = $base->dbQuery("DELETE FROM mst_rak_penyimpanan WHERE mrpid=$mrpid");
        
        if($ok)
        {
            echo"<script type='text/javascript'>
                    alert('Data berhasil dihapus !');
                    window.location.replace('?mod=farmasi_mst_rak&cmd=list_master_rak');
                </script>";
        }
        else
        {
            echo "<script type='text/javascript'>
                    alert('Data gagal dihapus !');
                 window.location.replace('?mod=farmasi_mst_rak&cmd=list_master_rak');
                 </script>   
                ";
        }
    }/*}}}*/
}
?>
