<?php
/**
**/  

class barcode_obat extends modules
{
  var $tpl = '';

  function barcode_obat(&$base,$submenu="")/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("barcode_obat: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("barcode_obat: no submenu '$submenu' function");
    return $this;
  }/*}}}*/

  function sub_controller($base)/*{{{*/
  {
    $submenu = $this->get_var('cmd');
    //echo( "HERE submenu=$submenu <br>\r\n");
    if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else return;
  }/*}}}*/
  
	function sub_list_barang($base)/*{{{*/
	{
		//$base->db->debug = true;
		$tpl = $base->_get_tpl('farmasi_list_obat_barang_barcode.html');
		$tpl->defineDynamicBlock('row');
		$key_name=$this->get_var('key_name');
		$gol=$this->get_var('gol');
		$is_log=$this->get_var('is_log');
		$cmd=$this->get_var('cmd');
		$row=$this->get_var('row',0);
		$sqladd='';
		if($is_log=='t') {
			$sqladdme =" AND b.is_log = 't' ";
			$sql_gol_obat = "select distinct golongan as name,kode_golongan as id,is_log from mst_golongan where is_log='t'  ORDER BY golongan";
			$dt_bt=$base->getLang('Data Logistik');
			$ae_bt=$base->getLang('Logistik');
			$nm_bt=$base->getLang('Nama Logistik');
			$gol_bt=$base->getLang('Golongan Logistik');
		}
		else{
			$is_log='f';
			$sqladdme =" AND ((b.is_log is Null) or (b.is_log = 'f')) ";
			$sql_gol_obat = "select distinct golongan as name,kode_golongan as id,is_log from mst_golongan where is_log is Null or is_log='f'  ORDER BY golongan";
			$dt_bt= $base->getLang('Data Obat dan Barang');
			$ae_bt= $base->getLang('Obat dan Barang');
			$nm_bt= $base->getLang('Nama Obat/Alkes');
			$gol_bt= $base->getLang('Golongan Obat/Alkes');
		}
		$rs_gol_obat=$base->dbQuery($sql_gol_obat); 
    		$comb_gol=$rs_gol_obat->getMenu2('gol',$gol,true,0,true,'class="textbox"');
		$tpl->assign(array(
			'CARI'		=> $base->getLang('CARI'),
			'Data Obat dan Barang' => $dt_bt,
			'Obat dan Barang'	   => $ae_bt,
			'Nama Obat/Alkes'	   => $nm_bt,
			'Golongan Obat/Alkes'  => $gol_bt,
			'Kode'		           => $base->getLang('Kode'),
			'Satuan'		       => $base->getLang('Satuan'),
			'Harga Standar'		   => $base->getLang('Harga<br>Standar'),
			'Jumlah Di Print'		       => $base->getLang('Jumlah Di Print'),
			'Nama'		           => $base->getLang('Nama Barang'),//$base->getLang('Key Search'),
			'LOG'		           => $is_log,
			'TAMBAH'		       => $base->getLang('Print'),
			'Golongan Barang'	   => $base->getLang('Kategori'),//$base->getLang('Golongan Barang'),
			'VKEY'		           => $key_name,
			'VGOL'		           => $comb_gol,
			'ROWNYA'				=>$row,
		));
        
        $sql_add  = "";
		$sql_add2 = "";
        
        if($gol!="")
			$sql_add=" AND a.kode_golbrg='".$gol."'";
        
        if($key_name!="")    
		    $sql_add2 = " AND (upper(a.nama_brg) LIKE upper('%".$key_name."%') OR upper(trim(a.kode_brg)) LIKE upper('%".$key_name."%') )";
        
        $sql = "SELECT a.kode_brg,a.nama_brg,b.golongan,c.satuan,a.hna,d.nama_pabrik as principal, a.is_aktif,a.mbid
                FROM mst_barang a
                INNER JOIN mst_golongan b ON a.kode_golbrg=b.kode_golongan
                INNER JOIN mst_satuan c ON a.kode_satuan=c.kode_satuan
                LEFT JOIN mst_pabrik d ON a.kode_pabrik=d.kode_pabrik  
			    WHERE 1=1 $sqladdme $sql_add2 $sql_add
			    ORDER BY a.nama_brg";
		//$this->myPrint_r($sql);
		//$rs  = $base->dbQuery($sql);
		//echo $sql;
		if(!empty($this->P))	$arr=$this->P;
		else if(!empty($this->Q))	$arr=$this->Q;
		
		#print_r ($arr);
		
		foreach($arr as $k => $v){
	      		if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v;
	  	}  
		
    	$link .= $add_link ."&cmd=".$cmd;
	 	global $QUERY_STRING;
	 	$QUERY_STRING = $link; 
		if ($this->get_var('xls') == 'yes')
        {
			$rs  = $base->dbQuery($sql);
			}
		else
		{
		
			$p = new TeraNavbar($base,'row');
			$maxnum = 30;
			$rs = $p->Execute($sql,$maxnum,$maxnum);
			$l = "";
			$links = $p->getlinks("all", "on");
			for ($y = 0; $y < count($links); $y++)
			{
				$l .= $links[$y] . "&nbsp;&nbsp;";
			}
			$tpl->assign('PREVNEXT',$l);
		}
		
		if($rs->EOF)
		{
			$tpl->assign('row','<tr><td align="left" colspan="8">Tidak ada data</td></tr>');
		}
		
		$no=1*$arr['row']*30;
		while(!$rs->EOF)
		{
		#	$fungsi="<img border='0' src='images/icns/edit.gif' style='cursor: pointer;' onClick=\"confirm_fungtion('?is_log=".$is_log."&mod=farmasi_add_obat_barang&id=".$rs->fields['kode_brg']."&act=2','2');\">";
		#	$fungsi.=" &nbsp;<img border='0' src='images/icns/delete.gif' style='cursor: pointer;' onClick=\"removeObat('?is_log=".$is_log."&mod=farmasi_add_obat_barang&id=".$rs->fields['kode_brg']."&act=3&main=t','".$rs->fields['nama_brg']."');\">";
			$no++;
			
			//cek apakah kode barang ini sudah pernah ada pada transakasi test
			//$ceksql="select count(trans_id) from transaksi_test where kode_brg='".$rs->fields['kode_brg']."'";
			//$ada=$base->dbGetOne($ceksql);
			//if($ada>0) $fungsi='';

            if($rs->fields['is_aktif']=='f')
                $tpl->assignDynamic('row',array('VLEGEND'=>"style='color: red;'"));
            else
                $tpl->assignDynamic('row',array('VLEGEND'=>""));
    
			$tpl->assignDynamic('row',array(
				'VNO'		=> $no,
				
				'VKODE'		=> $rs->fields['kode_brg'],
				'VNAME'		=> $rs->fields['nama_brg'],
				'VGOLONGAN'	=> $rs->fields['golongan'],
				'VSATUAN'	=> $rs->fields['satuan'],
				'VHARGAS'	=> $this->format_money($base,$rs->fields['hna']),
				'VPRINCIPAL'=> $rs->fields['principal'],
				'FUNGSI'	=> $fungsi,
                
			));
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
		}
		$this->tpl = $tpl;
	}/*}}}*/
	
function sub_print_barcode($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('barcode_obat.html');
	$tpl->defineDynamicBlock('row');
	$autoprint = $this->get_var('autoprint');
    $pid = $this->get_var('kode');
	$data=split(':',$pid);
	#print_r($data);
	//$dp = new dateparse;
	//int mktime ( [int hour [, int minute [, int second [, int month [, int day [, int year [, int is_dst]]]]]]] )

	//$tm= date('d F Y h:i:s').' by '.$_SESSION['userdata']->real_name;
	$tm=date('d/m/y');

	foreach ($data as $k=>$v)
	{
		$isi=split(';',$v);
		if (strlen($isi[0])>0)
		{
			srand(time());
			$rnd = rand(0,1000);
			//$isi[0]=1045;
			for ($i=1;$i<=$isi[1];$i++)
			{
				$idnya=$base->dbGetOne("select mbid from mst_barang where kode_brg='".$isi[0]."'");
				$tpl->assignDynamic('row',array(
					'SID' => MYSID,
					'RND' => $rnd,
					'MBID' =>$idnya,
					'KODE'=>$isi[0],
					'NAMA'=>$base->dbGetOne("select nama_brg from mst_barang where kode_brg='".$isi[0]."'"),
					'VUSER'=>$tm,
					));
				$tpl->parseConcatDynamic('row');
			}
		}
		
		
	}
	//$tpl->echoParsedPage();
	$this->tpl = $tpl;
	/*if($autoprint=='t')
	{
		$htm = "<html><body>" . $tpl->parsedPage() . "</body></html>";
		$this->sub_autoprint_id_card($base,$htm);
	}
    exit;
	*/
  }/*}}}*/
  
	function sub_autoprint_id_card($base,$htm) /*{{{*/
  {
		//$fname = $base->kcfg['tmp_dir'] . "/tm_" . time() . "_" . rand(1,10).".txt";
		$fname = @tempnam($base->kcfg['tmp_dir'],"tm");
		$fp = @fopen($fname,"w");
		if (!$fp) return;
		@fwrite($fp,$txt,strlen($txt));
		@fclose($fp);
		$cmd = sprintf($base->kcfg['print_tracer_cmd'],$fname);
		$a = array();
		$ret = 0;
		@exec($cmd,$a,$ret);
		@unlink($fname);
  } /*}}}*/
	
}
?>
