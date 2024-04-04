<?php
/**
  * class untuk administrasi data koperasi
  * @author Luki R (luki@terakorp.com)
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');

class admin_koperasi extends modules
{
  var $tpl = "";
  var $modname = "Koperasi";
  var $page_msg = "";

  function admin_koperasi(&$base, $submenu='')/*{{{*/
  {
    if (!defined("BASE_LOADED")) die("Koperasi: base class not loaded");

    //run parent's constructor
    $this->Modules();
    //register blocks
    $this->register_block(array("menu","shortdesc"));

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("Admin Koperasi: no submenu '$submenu' function");
    return $this;

  }/*}}}*/

  /** controller, sub command dari module ini dari param 'cmd',
   *  dibuat spy file xml tdk terlalu banyak
  */
  function sub_controller($base)/*{{{*/
  {
    $submenu = $this->get_var('cmd');
    if ($submenu == '') $submenu = $this->get_var('submod');
    if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else
    {
      $this->tpl = $base->getMessagePage($base->getLang('Not finished yet.'));
    }
  }/*}}}*/


  /** add data baru dengan upload ciustom csv file */
  function sub_add($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('add_upload.html');
    
    $sql = "SELECT proname,proid FROM program";
    $rs = $base->dbquery($sql);
    $spro = $rs->getMenu2('proid',$proid,false,false,0,'class="input"');

    $sql = "SELECT propname,propid FROM propinsi";
    $rs = $base->dbquery($sql);
    $sprop = $rs->getMenu2('propid',$propid,false,false,'0','class="input"');


    $tpl->Assign(array(
      'SID'  => MYSID,
      'VPRO' => $spro,
      'SELP' => $sprop,
    ));
    $this->tpl = $tpl;
  }/*}}}*/
  function sub_act_addnew($base)/*{{{*/
  {
  loadClass('bs_csvutil');
    $csv = new bs_csvutil;
    $f = $this->get_user_file($base,'fdata');
    if (!is_array($f))
    {
      $this->tpl = $base->getMessagePage($base->getLang('Data file tidak ada.'));
      return;
    }
    $s = $f['content'];
	//print_r ($s);die();
    $propid = $this->get_var('propid');
    
    $sqls = array();
    $m = '';
    $okab = '';
    $i = $j = 0;
    $i = intval($base->dbGetOne("SELECT MAX(kid) FROM master_koperasi"));

	foreach ($s as $k=>$v)
    {
	 $j++;
      if ($j < 2) continue;
      $v = str_replace("\n","",$v);
      $v = str_replace("\r","",$v);
			$vv = $csv->csvStringToArray($v,',',true);
      $vv = $vv[0];
	 
	 if ($vv[11]=='')continue;
	 	 
	 $kab = $base->dbGetOne("SELECT kabid FROM kabupaten WHERE propid='$propid' AND (kabname='{$vv[11]}' OR kabname='Kota {$vv[11]}')");
     
	 if ($kab == '')//insert into kabupaten
      {
				$kbno  = $base->dbGetOne("SELECT max(kabno)+1 FROM kabupaten WHERE propid='$propid'");
				$kab   = $base->dbGetOne("SELECT max(kabid)+1 FROM kabupaten");
				$sqlkab="INSERT INTO kabupaten (kabid,kabname,propid,kabno) VALUES ($kab,'{$vv[11]}',$propid,$kbno)";
				$base->dbquery($sqlkab);
      }
	
		$tgl=array( $vv[22],//tgl berdiri
								$vv[26],//tgl nbh
								$vv[62] //tgl sehat
							);
	 
			foreach ($tgl as $a => $b) {
				list ($month, $day, $year) = split ('[/.-]', $tgl[$a]);
				if ($month != '')$tgl1[$a] = "'{$year}-{$month}-{$day}'";
			}

	 $jns_l		= $base->dbGetOne("SELECT jkid FROM jenis_koperasi WHERE jname='{$vv[17]}'");
	 $no_urut	= $base->dbGetOne("SELECT COUNT(kid)+1 FROM master_koperasi WHERE kabid=$kab");
	 $i++;
	 foreach ($vv as $kkk=>$vvv)
      {
        if ($vvv == '')
          $vv[$kkk] = "NULL";
        else
          $vv[$kkk] = "'".str_replace("'","",$vv[$kkk])."'";
      }
     //insert into master koperasi
	$sqls[0]="INSERT INTO master_koperasi (kid,kabid,kecamatan,desa,jkid,pola_pinjam,nama,tgl_berdiri,nap,nbh,tgl_nbh,alamat,kode_pos,tlp,fax,ktu_nama,manajer_nama,nilai_sehat,tgl_sehat,thn_buku,no_urut) VALUES ($i,$kab,{$vv[13]},{$vv[15]},$jns_l,{$vv[19]},{$vv[21]},$tgl1[0],{$vv[24]},{$vv[25]},$tgl1[1],{$vv[27]},{$vv[28]},{$vv[30]},{$vv[32]},{$vv[33]},{$vv[53]},{$vv[61]},$tgl1[2],{$vv[63]},$no_urut);";
     //$base->dbquery($sqlkop);

	///insert into data tahunan 2001
	$sqls[1]="INSERT INTO data_tahunan	(kid,thn,jml_agt_l_a,jml_agt_p_a,jml_agt_l_b,jml_agt_p_b,nilai_aset,sim_pok,sim_wajib,hibah,cadangan,modal_sendiri,modal_penyertaan,volume,jml_pinjam_l,jml_pinjam_p,jml_nasabah,shu_sblm_pjk,shu_stlh_pjk) VALUES($i,'2001',{$vv[67]},{$vv[68]},{$vv[71]},{$vv[72]},{$vv[91]},{$vv[93]},{$vv[95]},{$vv[97]},{$vv[99]},{$vv[103]},{$vv[118]},{$vv[120]},{$vv[155]},{$vv[156]},{$vv[201]},{$vv[228]},{$vv[230]});";
	//$base->dbquery($sql01);

	//insert into data tahunan 2002
	$sqls[2]="INSERT INTO data_tahunan	(kid,thn,jml_agt_l_a,jml_agt_p_a,jml_agt_l_b,jml_agt_p_b,nilai_aset,sim_pok,sim_wajib,hibah,cadangan,modal_sendiri,modal_penyertaan,volume,jml_pinjam_l,jml_pinjam_p,jml_nasabah,shu_sblm_pjk,shu_stlh_pjk) VALUES($i,'2002',{$vv[69]},{$vv[70]},{$vv[73]},{$vv[74]},{$vv[92]},{$vv[94]},{$vv[96]},{$vv[98]},{$vv[100]},{$vv[104]},{$vv[119]},{$vv[121]},{$vv[157]},{$vv[158]},{$vv[202]},{$vv[229]},{$vv[231]});";
	//$base->dbquery($sql02);
 
		foreach ($sqls as $a=>$b)
    {
			$ok=$base->dbquery($sqls[$a]);
			if (!$ok)echo $sqls[$a];//die();
		}
    }//end foreach row
  
  $this->tpl = $base->getMessagePage($base->getLang('Proses Pemasukan data selesai.'));
  }/*}}}*/
//=======================================================================================================================================
function sub_act_addpro($base)/*{{{*/
  {
  loadClass('bs_csvutil');
    $csv = new bs_csvutil;
    $f = $this->get_user_file($base,'fdata');
    if (!is_array($f))
    {
      $this->tpl = $base->getMessagePage($base->getLang('Data file tidak ada.'));
      return;
    }
    $s = $f['content'];
	
    $proid = $this->get_var('proid');
		
		$i = $j = 0;
    $i = intval($base->dbGetOne("SELECT MAX(kid) FROM master_koperasi"));
		
		 foreach($s as $k=>$v)
		 {			
			$j++;
			if ($j < 5) continue;
      $v = str_replace("\n","",$v);
      $v = str_replace("\r","",$v);
			$vv = $csv->csvStringToArray($v,',',true);
      $vv = $vv[0];

			if ($vv[1]=='')continue;//prop ada ga
			if ($vv[2]=='')continue;//kab ada ga
			
			$prop=$base->dbGetOne("SELECT propid FROM propinsi WHERE propname='{$vv[1]}'");
			if($prop=='')continue;
			
			$kab = $base->dbGetOne("SELECT kabid FROM kabupaten WHERE propid='$prop' AND kabname='{$vv[2]}'");
			if($kab=='')continue;
						
			$tgl='NULL';
			list ($month, $day, $year) = split ('[/.-]', $vv[7]);
			if ($month != '')$tgl = "'{$year}-{$month}-{$day}'";
			
			foreach ($vv as $kkk=>$vvv)
      {
        if ($vvv == '')
          $vv[$kkk] = "NULL";
        else
          $vv[$kkk] = "'".str_replace("'","",$vv[$kkk])."'";
      }
			$kec	=strtolower($vv[3]);
			$desa	=strtolower($vv[4]);
			$name	=strtolower($vv[5]);
			$nbh	=strtolower($vv[6]);
			$kid = $base->dbGetOne("SELECT kid FROM master_koperasi WHERE kabid='$kab' AND (LOWER(nama)=$name OR LOWER(nbh)=$nbh)");
					//	echo $kid;die();
			if ($kid=='')//insert into master koperasi
			{
				$i++;
				$no_urut	= $base->dbGetOne("SELECT COUNT(kid)+1 FROM master_koperasi WHERE kabid=$kab");
				$sql ="INSERT INTO master_koperasi (kid,kabid,kecamatan,desa,nama,nbh,tgl_nbh,alamat,jkid,no_urut) VALUES ($i,$kab,{$vv[3]},{$vv[4]},{$vv[5]},{$vv[6]},$tgl,{$vv[8]},{$vv[9]},$no_urut)";
				$base->dbquery($sql);
				$kid=$i;
			}
			
			//update master_koperasi
				$sql1="UPDATE master_koperasi SET pola_pinjam={$vv[10]} WHERE kid='$kid'";
				$base->dbquery($sql1);

				$cex_pro=$base->dbGetOne("SELECT proid FROM data_program WHERE kid=$kid AND proid=$proid AND tahun={$vv[12]}");
			
			//insert into data program or Update
				$sql2=$cex_pro==''?"INSERT INTO data_program (kid,proid,dana,tahun) VALUES ($kid,$proid,{$vv[11]},{$vv[12]})":"UPDATE data_program SET dana={$vv[11]} WHERE kid=$kid AND proid=$proid AND tahun={$vv[12]}";
				$base->dbquery($sql2);
		 }
		 
		 $this->tpl = $base->getMessagePage($base->getLang('Proses Pemasukan data selesai.'));
  }/*}}}*/
//=======================================================================================================================================
	function sub_act_add($base)/*{{{*/
  {
    loadClass('bs_csvutil');
    $csv = new bs_csvutil;
    $f = $this->get_user_file($base,'fdata');
    if (!is_array($f))
    {
      $this->tpl = $base->getMessagePage($base->getLang('Data file tidak ada.'));
      return;
    }
    $s = $f['content'];
	//print_r ($s);die();
    $propid = $this->get_var('propid');
    $jkid = $this->get_var('jkid');

    $sqls = array();
    $m = '';
    $okab = '';
    $i = $j = $n = 0;
    $i = intval($base->dbGetOne("SELECT MAX(kid) FROM koperasi"));


   
    foreach ($s as $k=>$v)
    {
      $j++;
      if ($j < 8) continue;
      $v = str_replace("\n","",$v);
      $v = str_replace("\r","",$v);
      //$vv = explode("~",$v);
      $vv = $csv->csvStringToArray($v,',',true);
      $vv = $vv[0];
      $kabname = str_replace("'","",$vv[8]);
      //print_r($vv);
      //$sqlz = "SELECT kabid FROM kabupaten WHERE propid='$propid' AND (kabname={$vv[1]} OR kabname='Kota $kabname')";
      //echo $sqlz;
      $kab = $base->dbGetOne("SELECT kabid FROM kabupaten WHERE propid='$propid' AND (kabname='{$vv[1]}' OR kabname='Kota $kabname')");
      if ($kab == '')
      {
        $m .= "<br>Data Koperasi {$vv[3]} Kabupaten {$vv[1]} tidak ditemukan!\r\n";
        continue;
      }
      if ($okab != $kab)
      {
        $okab = $kab;
        $n = intval($base->dbGetOne("SELECT MAX(no_urut) FROM koperasi WHERE kabid=$kab"));
      }
      $n++;
      $tgl = 'NULL';
      list ($month, $day, $year) = split ('[/.-]', $vv[8]);
      if ($month != '')
      {
        $tgl = "'{$year}-{$month}-{$day}'";
      }
      $i++;
      foreach ($vv as $kkk=>$vvv)
      {
        if ($vvv == '')
          $vv[$kkk] = "NULL";
        else
          $vv[$kkk] = "'".str_replace("'","",$vv[$kkk])."'";
      }
      $sqli = "INSERT INTO koperasi (kid,jkid, kabid, kecamatan  , nama_lembaga   , alamat  , desa  , telepon  , nomor_bh  , tgl_bh , male  , female  , nilai_aset  , m_sendiri  , m_serta  , vol_usaha  , shu  , predikat  , thn_buku,no_urut) VALUES ($i,$jkid,{$kab},{$vv[2]},{$vv[3]},{$vv[4]},{$vv[5]},{$vv[6]},{$vv[7]},{$tgl},{$vv[9]},{$vv[10]},{$vv[11]},{$vv[12]},{$vv[13]},{$vv[14]},{$vv[15]},{$vv[16]},{$vv[17]},$n);";
      //echo "\r\n<br>$sqli\r\n";
      $base->dbquery($sqli);
      
    }
    $this->tpl = $base->getMessagePage($base->getLang('Proses Pemasukan data selesai.'));
   
  }/*}}}*/

  function sub_act_add_old($base)/*{{{*/
  {
    $f = $this->get_user_file($base,'fdata');
    if (!is_array($f))
    {
      $this->tpl = $base->getMessagePage($base->getLang('Data file tidak ada.'));
      return;
    }
    $s = $f['content'];

    $propid = $this->get_var('propid');
    $jkid = $this->get_var('jkid');

    $sqls = array();
    $m = '';
    $okab = '';
    $i = $j = $n = 0;
    $i = intval($base->dbGetOne("SELECT MAX(kid) FROM koperasi"));
    foreach ($s as $k=>$v)
    {
      $j++;
      if ($j < 8) continue;
      $v = str_replace("\n","",$v);
      $v = str_replace("\r","",$v);
      $vv = explode("~",$v);
      $kabname = str_replace("'","",$vv[8]);
      $kab = $base->dbGetOne("SELECT kabid FROM kabupaten WHERE propid='$propid' AND (kabname={$vv[1]} OR kabname='Kota $kabname')");
      if ($kab == '')
      {
        $m .= "<br>Data Koperasi {$vv[3]} Kabupaten {$vv[1]} tidak ditemukan!\r\n";
        continue;
      }
      if ($okab != $kab)
      {
        $okab = $kab;
        $n = intval($base->dbGetOne("SELECT MAX(no_urut) FROM koperasi WHERE kabid=$kab"));
      }
      $n++;
      $tgl = 'NULL';
      list ($month, $day, $year) = split ('[/.-]', $vv[8]);
      if ($month != '')
      {
        $tgl = "'{$year}-{$month}-{$day}'";
      }
      $i++;
      foreach ($vv as $kkk=>$vvv)
      {
        if ($vvv == '')
          $vv[$kkk] = "NULL";
      }
      $sqli = "INSERT INTO koperasi (kid,jkid, kabid, kecamatan  , nama_lembaga   , alamat  , desa  , telepon  , nomor_bh  , tgl_bh , male  , female  , nilai_aset  , m_sendiri  , m_serta  , vol_usaha  , shu  , predikat  , thn_buku,no_urut) VALUES ($i,$jkid,{$kab},{$vv[2]},{$vv[3]},{$vv[4]},{$vv[5]},{$vv[6]},{$vv[7]},{$tgl},{$vv[9]},{$vv[10]},{$vv[11]},{$vv[12]},{$vv[13]},{$vv[14]},{$vv[15]},{$vv[16]},{$vv[17]},$n);";
      $base->dbquery($sqli);
      
    }
    $this->tpl = $base->getMessagePage($base->getLang('Proses Pemasukan data selesai.'));
  }/*}}}*/

  /** edit data koperasi */
  function sub_edit($base)/*{{{*/
  {
    $x = $this->_init_autoweb($base,"modules/admin_koperasi/admin_koperasi.xml.php");
    $tpl = $x->_doedit("edit",FALSE);
    $tpl->Assign(array(
      'SID'  => MYSID,
      'MOD'  => 'admin_koperasi',
      'CMD'  => 'act_edit',
    ));

    $this->tpl = $tpl;
  }/*}}}*/

  function sub_act_edit($base)
  {
    $kid = $this->get_var('kid');
    define('ADODB_FORCE_NULLS',1);
    $x = $this->_init_autoweb($base,"modules/admin_koperasi/admin_koperasi.xml.php");
    $tpl = $x->_dosave("saveedit",FALSE,"cmd=edit&kid=$kid");
    $tpl->Assign(array(
      'SID'  => MYSID,
      'MOD'  => 'admin_koperasi',
      'CMD'  => 'edit',
    ));

    $this->tpl = $tpl;

  }

  function get_user_file($base,$varname)/*{{{*/
  {
    global $_FILES; 
    if ($_FILES[$varname]['tmp_name'] == '')
    {
	  //echo "HTTP_POST_FILES[\$varname]['tmp_name'] = kosong.";
      return;
    }

    //if (!$base->_is_uploaded_file($_FILES[$varname]['tmp_name']))
    //{
	  //echo "bukan uploaded files";
      //return;
    //}
    
	//print_r($_FILES);exit;
    $ret = array();
    $ret['content'] = file($_FILES[$varname]['tmp_name']);
    $ret['name']    = $_FILES[$varname]['name'];
    return $ret;
  }/*}}}*/
 //============================================================================================================================
 // function sub_act_ary($base)/*{{{*/
  /*{
    loadClass('bs_csvutil');
    $csv = new bs_csvutil;
    $f = $this->get_user_file($base,'fdata');
    if (!is_array($f))
    {
      $this->tpl = $base->getMessagePage($base->getLang('Data file tidak ada.'));
      return;
    }
    $s = $f['content'];
	//print_r ($s);die();
    
    $sqls = array();
    $m = '';
    $okab = '';
    $i = $j = $n = 0;
    $i = intval($base->dbGetOne("SELECT MAX(id) FROM ary_coba"));
   
    foreach ($s as $k=>$v)
    {
      $j++;
      if ($j < 6) continue;
      $v = str_replace("\n","",$v);
      $v = str_replace("\r","",$v);
      
      $vv = $csv->csvStringToArray($v,',',true);
      $vv = $vv[0];
      
        //print_r($vv);die(); 
   
      
      $i++;
      foreach ($vv as $kkk=>$vvv)
      {
        if ($vvv == '')
          $vv[$kkk] = "'XXX'";
        else
          $vv[$kkk] = "'".str_replace("'","",$vv[$kkk])."'";
      }
      
      
      $sqli = "INSERT INTO ary_coba (id,no,huruf,genap,ganjil) VALUES ({$i},{$vv[0]},{$vv[1]},{$vv[2]},{$vv[3]});";
    // echo $sqli;die();
      $base->dbquery($sqli);
      
    }
    $this->tpl = $base->getMessagePage($base->getLang('Proses Pemasukan data selesai.'));
   
  }/*}}}*/

}
