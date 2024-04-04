<?php
/**
 * @author luki@terakorp.com
 * @last modified: 2006-11-10 12:47:26
 * Showing main App credit_note
 *
*/

loadClass('dateparse');
class credit_note extends modules
{
  var $tpl = "";
  var $modname = "KASIR";
  var $pesan = "";

	var $msg = '';

  //parameter 'base' is a caller class that extends base class
function credit_note(&$base,$submenu="")/*{{{*/
{
    if (!defined("BASE_LOADED")) die("credit_note: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("credit_note: no submenu '$submenu' function");
    return $this;
  }/*}}}*/

  function sub_controller($base)/*{{{*/
  {
    $submenu = $this->get_var('cmd');
    if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else $this->sub_list_cn($base);
  }/*}}}*/

  function sub_credit_note_menu($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("sub_menu.html");
    $tpl->defineDynamicBlock('lst');

    $tpl->Assign('SUBMODULE',$base->getLang($this->modname));
    $menus = array(
      $base->getLang('List C/N') => '?mod=credit_note&' . MYSID,
      $base->getLang('Inventory C/N') => '?mod=credit_note&cmd=list_inventory_cn&' . MYSID,
      //$base->getLang('Kode Transaksi') => '?mod=credit_note&cmd=master_transaction&' . MYSID,
    );

    foreach ($menus as $k=>$v)
    {
      $tpl->assignDynamic('lst',array(
        'AHREF' => $v,
        'TITLE' => $k));
      $tpl->parseConcatDynamic('lst');
    }
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_search ($base)/*{{{*/
  {
  $tpl = $base->_get_tpl('credit_note_search.html');

  $is_inpatient = $this->get_var('is_inpatient');
    if(empty($is_inpatient)) $check_ji = 'CHECKED';
    if($is_inpatient=='f') $check_j = 'CHECKED';
    if($is_inpatient=='t') $check_i = 'CHECKED';
    //assign static
    $tpl->assign(array(
          'TITLE' =>  $base->getLang('Credit Note'),
          'NAMA'  =>  $base->getLang('Nama Pasien'),
          'ALAMAT'  =>  $base->getLang('Alamat Pasien'),
          'FIND'  =>  $base->getLang('Cari'),
          'REGID' =>  $base->getLang('Nomer Registrasi'),
          'MRID'  =>  $base->getLang('Nomer Rekam Medis'),
          'VREGPID' =>  $this->get_var('regpid'),
          'VNAMA' =>  $this->get_var('nama'),
          'VPID'  =>  $this->get_var('pid'),
          'LASTREG' => $base->getLang('Cari Registrasi Terakhir Saja'),
          'LASTCHECKED' =>  $this->get_var(lastreg),
          'IS_BEBAS'  => $base->getLang('Adalah Pasien Bebas'),
          'VCHECK_BEBAS1' => ($this->get_var('is_bebas')=='t')?'checked':'',
          'VCHECK_BEBAS2' => ($this->get_var('is_bebas')=='f' || $this->get_var('is_bebas')=='')?'checked':'',

          'CHECK_JI'  => $check_ji,
          'CHECK_J' => $check_j,
          'CHECK_I' => $check_i,
          'Jenis_Rawat'=>$base->getlang('Jenis Rawat'),
          'Ya'=>$base->getlang('Ya'),
          'Tidak'=>$base->getlang('Tidak'),
          'Jalan'=>$base->getlang('Rawat Jalan'),
          'Inap'=>$base->getlang('Inap'),
          'Jalan&amp;Inap'=>$base->getlang('JalIn'),
          'Harap isi'=> $base->getLang('Harap isi'),
          ));

    $this->tpl = $tpl;
  }/*}}}*/


    function sub_act_search_patient($base)/*{{{*/
    {
		//$base->db->debug = true;
        $tplx = $base->_get_tpl('one_var.html');
		
        $this->sub_search($base);
        $tpl0 = $this->tpl;
        $tplx->assign('ONE',$tpl0,'template');
        $tplx->parseConcat();
    
        $tpl = $base->_get_tpl('patient_list_kasir.html');
        $tpl->defineDynamicBlock('row');

    	$d = new dateparse;
		//key search
		$pid = @intval(str_replace('-','',$this->get_var('pid')));
		$regpid = preg_replace("/\D/","",$this->get_var('regpid'));
		$regpid = $this->get_reg_id($base,$regpid);				
		$nama = strtolower($this->get_var('nama'));
        $lastreg = $this->get_var('lastreg');
		$is_bebas = $this->get_var('is_bebas');
		$sortby = $this->get_var('sortby','tgl');
		$is_inpatient = $this->get_var('is_inpatient');
		$bill_no				=	$this->get_var('bill_no');
	    $bill_amount		=	$this->get_var('bill_amount');
	  
        //----nirwan 2009--- edit serach bukan dari regpidnya
        $regpid = $this->get_var('regpid');
	  
	  
	  //echo "regpid '$regpid'";  
		
		//pencarian nama minimal 3 huruf
		if ($pid == '' && $regpid == '' && $bill_no == '' && $bill_amount == '' &&strlen($nama)<3)
		{
		  $pid = -9999999;
		  $serrmsg = "<br>ERROR: ".$base->getLang('Pencarian berdasar nama minimal harus3 huruf').".<br>";		  
		  die('<script language="javascript">
		  			alert(\''.$base->getLang('Pencarian berdasar nama minimal harus3 huruf').'.\');
					window.location.replace(\'?mod=credit_note&cmd=search&'.MYSID.'\');
		  		</script>');		  
		}
		
		unset($this->Q['sortby']);
		$i = 0;
		foreach($this->Q as $k => $v)
		{
			$tanda = ($i<1)?"?":"&";
			$qs .= $tanda.$k."=".$v;
			$i++;
		}
		$href_by_tgl = $qs."&sortby=tgl";
		$tpl->assign(array(
					'TITLE'	=>	$base->getLang('Hasil Pencarian Pasien'),
					'SID'	=>	SID,
					'No.Reg'=>	$base->getLang('No. Reg'),
					'SORT_TGL'	=> $href_by_tgl,
					'Nama'=>$base->getLang('nama'),
					'Tipe_Kunjungan'=>$base->getLang('tipe kunjungan'),
					'Alamat'=>$base->getLang('alamat'),
					'Penjamin'=>$base->getLang('penjamin'),
					'Fungsi'=>$base->getLang('fungsi'),
					'Tgl. REG'=>$base->getLang('tgl.registrasi'),					
					));

		$sql_search='';
		if ($regpid):
			$sql_search="b.no_reg='$regpid' AND ";
		elseif ($pid):
			$sql_search="a.pid='$pid' AND ";
		elseif ($is_bebas=='t'):
			$sql_search="(LOWER(b.nama_bebas) LIKE '%%$nama%%') AND ";
		elseif ($is_bebas=='f'):
			$sql_search="(LOWER(a.name_real) LIKE '%%$nama%%' OR LOWER(a.name_marga) LIKE '%%$nama%%') AND ";
        endif;

	if (!empty($is_inpatient))
		$sql_search2 = " AND b.is_inpatient='".$is_inpatient."'";
		
    $wheresql = '';
    if ($lastreg == 'checked')
    {
      	$wheresql = ' AND b.regpid=(SELECT MAX(d.regpid) FROM regpatient d WHERE d.pid=a.pid)';
    }

		//sql select
    $sql = "SELECT *,(CASE WHEN (((x.total_tagihan + x.total_tagihan2)=0 AND x.total_bayar=0 AND x.ifirm_id IS NULL)
						   OR ((x.total_tagihan + x.total_tagihan2)=0 AND x.total_bayar=0 AND x.ifirm_id IS NOT NULL AND x.ins_pay_type=1)
						   OR ((x.total_tagihan + x.total_tagihan2)>x.total_bayar)) AND (x.jum_bpr>0) THEN 
						    x.regpid
					  ELSE 
					  		NULL 
					  END) AS ada_hutang
			FROM (
			SELECT
						  a.pid,a.name_real,a.name_marga,a.addr_str,a.sex,
						  b.nama_bebas,b.alamat_bebas,b.sex_bebas,
						  b.regpid,b.is_in_dept,b.is_inpatient,b.reg_date
						  ,b.ins_pay_type
			
						  ,(SELECT COALESCE(SUM(x.total_amount),0) FROM bill_patient x WHERE x.regpid=b.regpid)::NUMERIC AS total_tagihan
						  ,(SELECT COALESCE(SUM(x.amount),0) FROM bill_patient_row x WHERE x.regpid=b.regpid AND x.bpid IS NULL AND x.is_paket='f')::NUMERIC AS total_tagihan2
						  ,(SELECT COALESCE(SUM(y.amount),0) FROM bill_patient x,bill_patient_payment y WHERE x.regpid=b.regpid AND x.bpid=y.bpid)::NUMERIC AS total_bayar
						  ,(SELECT COUNT(x.bprid) FROM bill_patient_row x WHERE x.regpid=b.regpid)::INTEGER AS jum_bpr
			
							,(SELECT c.name_short FROM department c WHERE c.did=b.current_dept_nr) as dept
							,b.ifirm_id
							, (SELECT count(bpid) FROM bill_patient WHERE regpid=b.regpid AND is_closed IS NOT TRUE) as is_closed 
						FROM
						  person a
						  JOIN regpatient b ON
							(
							  $sql_search
							  a.pid=b.pid AND a.is_doctor='f' AND
							  a.is_nurse='f' AND (a.is_emp='f' OR a.is_emp='t') AND
							  b.parent_regpid IS NULL
							  $sql_search2
							)";
						
						//jika ada parameter bill number maka join kan aja
						if ($bill_no!='') 
						{
							$sql .=" INNER JOIN (select x.regpid, x.is_closed from bill_patient x where x.bill_no=$bill_no)
							         as tb3 on tb3.regpid=b.regpid ";
						}
												
						$sql.= " WHERE 1=1 ".$wheresql;
						
	if($sortby!='' && $sortby=='tgl')
		$sql .=" ORDER BY b.reg_date DESC,LOWER(a.name_real),b.regpid DESC";
	else
		$sql .=" ORDER BY LOWER(a.name_real),b.regpid";
	
	$sql .= ")x";
	// for PREVNEXT
    $p = new TeraNavbar($base);
    $rs2 = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
		$rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
    $l = "";
    $links = $p->getlinks("all", "on");
		#print_r($links);
		for ($y = 0; $y < count($links); $y++)
		{
				$l .= $links[$y] . "&nbsp;&nbsp;";
		}
		$tpl->assign('PREVNEXT',$l);

		if ($rs->EOF)
		{
				$tpl->Assign('row','');
		}

    /*if ($rs->recordCount() == 1)
    {
      die("<script>window.location.replace('?mod=kasir_lihat_bill&pid={$rs->fields['pid']}&regpid={$rs->fields['regpid']}&".MYSID."')</script>");
    }*/
	
	# Check Apakah cuman 1 orang (No. RM) yang terdeteksinya ? 
	# jika iya maka ada pilihan eksekusi untuk penggabungan registrasi 
	# dengan tergantung kepada daripada dimana ada beberapa kondisi yaitu :
	# 1. dicari registrasi paling akhir kemudian dibandingkan dengan registrasi sebelumnya apakah belum 24 jam jarak antara kedua registrasinya
	# 2. jika kondisi no. 1 terpenuhi kemudian cek apakah diantaranya ada bill yang sudah dibuat, kalau ada maka kondisi ini tidak bisa dilanjutkan,
	#    terlebih dahulu harus cancel bill dulu
	# 3. jika dan hanya jika no. 1 dan no. 2 terpenuhi maka kondisi dilanjutkan ke berikutnya yaitu no 4.
	# 4. cek jikalau ada perbedaan tarif maka muncul terlebih dahulu konfirmasi mengenai tarif nya mo ngikut kemana nih..gitu loch
	$IdentifikasiJumlahMerge = 0;
	$dispNoneCheck = 'none';
	$Statuspertama = false;
	$LastDate = $rs->fields['reg_date'];		
	$sqC = "SELECT DISTINCT x.pid FROM ($sql) x";
	$rC = $base->dbQuery($sqC);
	if($rC->recordCount()==1) {
		$cPid = $rC->fields['pid'];
		$dispNoneCheck = '';
		$Statuspertama = true;
	}	
    
    $color[0] = "#E2EDEF";//toogle group color0
    $color[1] = "#FCFBDC";//toogle group color1
    $color[2] = "#F5F5F5";//normal color
    $no=1;$noc=0;
	$noisi=0;
    while (!$rs->EOF)
    {
        // setting colour
        if($no==1)$rs2->movenext();
        if(!$rs2->EOF)
        {
            $date_rs = explode(" ",$rs->fields['reg_date']);
            $date_rs2 = explode(" ",$rs2->fields['reg_date']);
            if(($date_rs[0] == $date_rs2[0]) && ($rs->fields['pid'] == $rs2->fields['pid']))
            {
                $bgcolor = $color[$nc%2];
                $hold = true;
            }
            else
            {
                if(!$hold)$bgcolor = $color[2];
                if($hold)$nc++;
                $hold = false;
            }
            $rs2->movenext();
        }
        else
        {
            $bgcolor = ($hold)? $color[$nc%2] : $color[2];
        }
        				
        if ($rs->fields['regpid']):
            $regpid=$this->get_admit_id($rs->fields['regpid']);
        else:
            $regpid='---';
        endif;
        
		//echo 'TEST'.$rs->fields['ada_hutang'];
		
        if ($rs->fields['ada_hutang'] == '') //tambah biaya oleh kasir pd bill yg sudah lunas
        {
			//die('x'.$rs->fields['is_closed']);
			if($rs->fields['is_closed']>0){
				$fungsi = '<a href="?mod=kasir_payment&cmd=add&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&'.MYSID.'"><img src="images/icon/rp.gif" alt="'.$base->getLang('Lihat Bill Pasien').'" border=0></a>';
			}else{
				$fungsi = '<a href="?mod=credit_note&cmd=add&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&'.MYSID.'"><img src="images/icon/warn.gif" alt="'.$base->getLang('Tambah Bill Pasien').'" border=0></a>';
			}
        }
        elseif (($rs->fields['is_inpatient']!='t')) //rawat jalan, belum lunas
        {
            $fungsi = '<a href="?mod=kasir_payment&cmd=add&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&'.MYSID.'"><img src="images/icon/rp.gif" alt="'.$base->getLang('Lihat Bill Pasien').'" border=0></a>';
        }
        elseif ($rs->fields['is_inpatient']=='t') //rawat inap
        {
			$fungsi = '<a href="?mod=kasir_payment&cmd=add&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&'.MYSID.'"><img src="images/icon/rp.gif" alt="'.$base->getLang('Lihat Bill Pasien').'" border=0></a>';
            //$fungsi = '<a href="?mod=credit_note&cmd=add&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&'.MYSID.'"><img src="images/icon/rp.gif" alt="'.$base->getLang('Lihat Bill Pasien').'" border=0></a>';
        }
        else
        {
            $fungsi = '';
        }
			
        // keterangan
        if($rs->fields['is_inpatient']=='t')
        {
             $vdept = 'Rawat Inap';
        }
        else
        { 	
            $vdept = $rs->fields['dept'];
        }
                
        //informasi bill
        
        $sql_bill = "Select x.bill_type || '-' || x.bill_no as bill_number,
                     x.total_amount+x.total_discount as total_bill 
                     from bill_patient x where x.regpid = ". $rs->fields['regpid'];
        //echo $sql_bill;
        $rs_bill = $base->dbquery($sql_bill);
        
        $bill_info='';
        if(!$rs_bill->EOF) while (!$rs_bill->EOF)
		{
			$bill_info .=  '<a href="?mod=kasir_payment&regpid='.$rs->fields['regpid'].'&pid='.$rs->fields['pid'].'&'.MYSID.'">'.$rs_bill->fields['bill_number'] . '= Rp. ' . $this->format_money($base,$rs_bill->fields['total_bill']) . '</a><br>';
			$rs_bill->moveNext();
		}
    			
		# Cek Untuk Merge Regpid		
		if($Statuspertama) {
			$jam = strtotime(str_replace("-","/", $LastDate)) - strtotime(str_replace("-","/", $rs->fields['reg_date']));
			$val = round($jam/3600).' Jam';						
			if($val > 24) $dispNoneCheck = 'none';
			else $IdentifikasiJumlahMerge++;
		}
		if($bill_info!=''){
                $tpl->assignDynamic('row', array(
                    'BGCOLOR'   => $bgcolor,
                    'VNORM'     => $this->get_medical_record_id($rs->fields['pid']),
                    'VNOREG'    => $regpid,
                    'VDEPT'     => $vdept,
                    'VTGLREG'   => $d->dbtstamp2stringlong($rs->fields['reg_date']),
                    'HREF'      => "?mod=patient_select&pid={$rs->fields['pid']}&cmd=view_detail&".MYSID."",
                    'VSEX'      => $this->get_sex_image($rs->fields['sex']),
                    'NAMA'      => ucwords($rs->fields['name_real']),
                    'NAMA2'     => ucwords($rs->fields['name_marga']),
                    'SEX'       => $base->getLang($this->get_sex($rs->fields['sex'])),
                    'ALAMAT'    => "&nbsp;". $rs->fields['addr_str'],
                    'BILL_INFO' => $bill_info,
                    //'BGCOLOR'  =>if($d->dbtstamp2string($rs->fields['reg_date']))
        			'VFIRM'		=> $this->get_firm_name($base, $rs->fields['ifirm_id']),
                    'VFUNGSI'	=>	$fungsi,			
        			'noneMergeCheck'	=> $dispNoneCheck,
        			'NOC'		=>	$noc++,
        				));
        
              if($rs->fields['pid']=='0')
              {
                $tpl->assignDynamic('row', array(
                      'VSEX'    => $this->get_sex_image($rs->fields['sex_bebas']),
                      'NAMA'     => ucwords($rs->fields['nama_bebas']),
                      'SEX'      => $base->getLang($this->get_sex($rs->fields['sex_bebas'])),
                      'ALAMAT'   => "&nbsp;". $rs->fields['alamat_bebas'],
        			  'HREF'      => "?mod=patient_view_admit&pid={$rs->fields['pid']}&regpid={$rs->fields['regpid']}&".MYSID."",
                      ));
              }
              $tpl->parseConcatDynamic('row');
			  $noisi++;
      }
      $rs->moveNext();
      $no++;
    }
	
	if($noisi==0){
		$tpl->assign(array(
		'row' => '<tr><td colspan=12>'.$base->getLang('Data tidak ditemukan').'</td></tr>',
		'PREVNEXT' => '',
		));
	}
	
	if($IdentifikasiJumlahMerge>1) {
		$noneMerge='none';
		$buttonSaveMerge = '';//'<td align="center"><input type="button" name="bSavemerge" id="bSavemerge" value="'.$base->getlang('Save Merge').'" onClick="SaveMerge();"></td>';
	} else {
		$noneMerge='none';
		$buttonSaveMerge='';
	}
    //$tpl->assign('TITLE','TEST: '.$sql);
	
		$alertmerge = $base->getLang('Terlebih dahulu pilih registrasi yang mau digabungkan.');
		
		$tpl->assign(array(
				'Bergabung'			=> $base->getLang('Merge'),
				'Simpan Gabungan'	=> $buttonSaveMerge,	
				'noneMerge'			=> $noneMerge,
				'tester'			=> $noc,
				'ALERTMERGE'		=> $alertmerge,
				'sid'				=> MYSID
			));

		$tplx->assign('ONE',$tpl,'template');
    $tplx->parseConcat();

    $this->tpl = $tplx;

	}/*}}}*/


  function sub_act_search_patient_old($base)/*{{{*/
  {
    $tplx = $base->_get_tpl('one_var.html');
    
    $this->sub_search($base);
    $tpl0 = $this->tpl;
    $tplx->assign('ONE',$tpl0,'template');
    $tplx->parseConcat();

    $tpl = $base->_get_tpl('patient_list_kasir.html');
    $tpl->defineDynamicBlock('row');

      $d = new dateparse;
    //key search
    $pid = @intval(str_replace('-','',$this->get_var('pid')));
    $regpid = preg_replace("/\D/","",$this->get_var('regpid'));
    $regpid = $this->get_reg_id($base,$regpid);
    $nama = strtolower($this->get_var('nama'));
      $lastreg = $this->get_var('lastreg');
    $is_bebas = $this->get_var('is_bebas');
    $sortby = $this->get_var('sortby','tgl');
    $is_inpatient = $this->get_var('is_inpatient');

    //pencarian nama minimal 3 huruf
    if ($pid == '' && $regpid == '' && strlen($nama)<3)
    {
      $pid = -9999999;
      $serrmsg = "<br>ERROR: ".$base->getLang('Pencarian berdasar nama minimal harus3 huruf').".<br>";
      die('<script language="javascript">
            alert(\''.$base->getLang('Pencarian berdasar nama minimal harus3 huruf').'.\');
          window.location.replace(\'?mod=kasir_pembayaran&'.MYSID.'\');
          </script>');
    }

    unset($this->Q['sortby']);
    $i = 0;
    foreach($this->Q as $k => $v)
    {
      $tanda = ($i<1)?"?":"&";
      $qs .= $tanda.$k."=".$v;
      $i++;
    }
    $href_by_tgl = $qs."&sortby=tgl";
    $tpl->assign(array(
          'TITLE' =>  $base->getLang('Hasil Pencarian Pasien'),
          'SID' =>  SID,
          'SORT_TGL'  => $href_by_tgl,
          'Nama'=>$base->getLang('nama'),
          'Tipe_Kunjungan'=>$base->getLang('tipe kunjungan'),
          'Alamat'=>$base->getLang('alamat'),
          'Penjamin'=>$base->getLang('penjamin'),
          'Fungsi'=>$base->getLang('fungsi'),
          'Tgl. REG'=>$base->getLang('tgl.registrasi'),
		  'Bergabung'		=> '',
			'noneMerge'		=> 'none',
			'Simpan Gabungan'=>'',
			'No.Reg'	=>$base->getLang('No. Reg'),
          ));

    $sql_search='';
    if ($regpid):
      $sql_search="b.regpid='$regpid' AND ";
    elseif ($pid):
      $sql_search="a.pid='$pid' AND ";
    elseif ($is_bebas=='t'):
      $sql_search="(LOWER(b.nama_bebas) LIKE '%%$nama%%') AND ";
    elseif ($is_bebas=='f'):
      $sql_search="(LOWER(a.name_real) LIKE '%%$nama%%' OR LOWER(a.name_marga) LIKE '%%$nama%%') AND ";
/*    elseif ($nama):
      if($is_bebas=='t')
      {
        $sql_search="(LOWER(b.nama_bebas) LIKE '%%$nama%%') AND ";
      }
      else
      {
        $sql_search="(LOWER(a.name_real) LIKE '%%$nama%%' OR LOWER(a.name_marga) LIKE '%%$nama%%') AND ";
      }
*/    endif;

  if (!empty($is_inpatient))
    $sql_search2 = " AND b.is_inpatient='".$is_inpatient."'";

  //pau: what ???
  /*
  // kel
  if($_SESSION['userdata']->is_admin == 'f')
  {
    $ok = FALSE;
    foreach($_SESSION['userdata']->group as $k => $v)
    {
      if($v == 98) $ok = TRUE;
    }

    if($ok) {
      $sql_search2 = " AND b.ifirm_id is not null";
    } else {
      $sql_search2 = " AND b.ifirm_id is null";
    }
  //    die($regpid."  HUHUY ".$sql_search2);
  }
  // kel
  */

    $wheresql = "WHERE (SELECT c.regpid FROM bill_patient_row c WHERE (c.bpid IS NOT NULL And c.is_billed='t') AND c.regpid=b.regpid LIMIT 1) IS NOT NULL ";
    if ($lastreg == 'checked')
    {
        $wheresql .= 'AND b.regpid=(SELECT MAX(d.regpid) FROM regpatient d WHERE d.pid=a.pid)';
    }

    $sql_old= "SELECT
              a.pid,a.name_real,a.name_marga,a.addr_str,a.sex,
              b.regpid,b.is_in_dept,b.is_inpatient,b.reg_date
        ,b.ifirm_id
            FROM person a,regpatient b
            WHERE
              $sql_search
              a.pid=b.pid AND
              a.is_doctor='f' AND a.is_nurse='f' AND
              a.is_emp='f' AND b.parent_regpid IS NULL AND
              b.regpid IN (SELECT c.regpid FROM bill_patient_row c WHERE c.bpid IS NULL OR c.is_billed='f' GROUP BY c.regpid)
            ORDER BY LOWER(a.name_real),b.regpid";

    //sql select
    $sql = "SELECT
              a.pid,a.name_real,a.name_marga,a.addr_str,a.sex,h.bpid,
              b.nama_bebas,b.alamat_bebas,b.sex_bebas,
              b.regpid,b.is_in_dept,b.is_inpatient,b.reg_date
              --,tb2.regpid AS ada_hutang
        ,(SELECT c.regpid FROM bill_patient_row c
                  WHERE (c.bpid IS NULL OR c.is_billed='f') AND c.regpid=b.regpid LIMIT 1
          ) AS ada_hutang
        ,(SELECT c.name_short FROM department c WHERE c.did=b.current_dept_nr) as dept
        ,b.ifirm_id
            FROM
              person a
              JOIN regpatient b ON
                (
                  $sql_search
                  a.pid=b.pid AND a.is_doctor='f' AND
                  a.is_nurse='f' AND (a.is_emp='f' OR a.is_emp='t') AND
                  b.parent_regpid IS NULL
          $sql_search2
                )
            JOIN bill_patient h ON (b.regpid=h.regpid)
      /* LEFT join below has been replaced by dadan 2006-08-10. check ada_hutang!
              JOIN
                (
                  SELECT c.regpid FROM bill_patient_row c
                  WHERE c.bpid IS NOT NULL AND c.is_billed='t'
                  GROUP BY c.regpid
                ) AS tb2 ON
                  b.regpid=tb2.regpid
      */
            $wheresql AND (SELECT is_billed FROM bill_patient_row m WHERE m.bpid=h.bpid LIMIT 1)='t'";#echo $sql;
  if($sortby!='' && $sortby=='tgl')
    $sql .=" ORDER BY b.reg_date DESC,LOWER(a.name_real),b.regpid DESC";
  else
    $sql .=" ORDER BY LOWER(a.name_real),b.regpid";

  //echo $sql;
  #$base->db->debug = true;
  // for PREVNEXT
    $p = new TeraNavbar($base);
    $rs2 = $rs = $p->Execute($sql,$base->kcfg['maxnum'],$base->kcfg['maxnum']);
    $l = "";
    $links = $p->getlinks("all", "on");
    #print_r($links);
    for ($y = 0; $y < count($links); $y++)
    {
        $l .= $links[$y] . "&nbsp;&nbsp;";
    }
    $tpl->assign('PREVNEXT',$l);

    if ($rs->EOF)
    {
        $tpl->Assign('row','');
    }

    if ($rs->recordCount() == 1)
    {
      die("<script>window.location.replace('?mod=credit_note&cmd=add&pid={$rs->fields['pid']}&regpid={$rs->fields['regpid']}&bpid=".$rs->fields['bpid']."&".MYSID."')</script>");
    }

    $color[0] = "#E2EDEF";//toogle group color0
    $color[1] = "#FCFBDC";//toogle group color1
    $color[2] = "#F5F5F5";//normal color
    $no=1;
    while (!$rs->EOF)
    {
        // setting colour
        if($no==1)$rs2->movenext();
        if(!$rs2->EOF)
        {
            $date_rs = explode(" ",$rs->fields['reg_date']);
            $date_rs2 = explode(" ",$rs2->fields['reg_date']);
            if(($date_rs[0] == $date_rs2[0]) && ($rs->fields['pid'] == $rs2->fields['pid']))
            {
                $bgcolor = $color[$nc%2];
                $hold = true;
            }
            else
            {
                if(!$hold)$bgcolor = $color[2];
                if($hold)$nc++;
                $hold = false;
            }
            $rs2->movenext();
        }
        else
        {
            $bgcolor = ($hold)? $color[$nc%2] : $color[2];
        }

        if ($rs->fields['regpid']):
            $regpid=$this->get_admit_id($rs->fields['regpid']);
        else:
            $regpid='---';
        endif;
        if ($rs->fields['ada_hutang'] == '') //tambah biaya oleh kasir pd bill yg sudah lunas
        {
            $fungsi = '<a href="?mod=credit_note&cmd=add&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&bpid='.$rs->fields['bpid'].'&'.MYSID.'"><img src="images/icon/warn.gif" alt="'.$base->getLang('Tambah Bill Pasien').'" border=0></a>';
        }
        elseif (($rs->fields['is_inpatient']!='t')) //rawat jalan, belum lunas
        {
            $fungsi = '<a href="?mod=credit_note&cmd=add&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&bpid='.$rs->fields['bpid'].'&'.MYSID.'"><img src="images/icon/rp.gif" alt="'.$base->getLang('Lihat Bill Pasien').'" border=0></a>';
        }
        elseif ($rs->fields['is_inpatient']=='t') //rawat inap
        {
            $fungsi = '<a href="?mod=credit_note&cmd=add&pid='.$rs->fields['pid'].'&regpid='.$rs->fields['regpid'].'&bpid='.$rs->fields['bpid'].'&'.MYSID.'"><img src="images/icon/rp.gif" alt="'.$base->getLang('Lihat Bill Pasien').'" border=0></a>';
        }
        else
        {
            $fungsi = '';
        }

        // keterangan
        if($rs->fields['is_inpatient']=='t')
        {
             $vdept = 'Rawat Inap';
        }
        else
        {
            $vdept = $rs->fields['dept'];
        }

        $tpl->assignDynamic('row', array(
            'BGCOLOR'   => $bgcolor,
            'VNORM'     => $this->get_medical_record_id($rs->fields['pid']),
            'VNOREG'    => $regpid,
            'VDEPT'     => $vdept,
            'VTGLREG'   => $d->dbtstamp2string($rs->fields['reg_date']),
            'HREF'      => "?mod=patient_select&pid={$rs->fields['pid']}&cmd=view_detail&".MYSID."",
            'VSEX'      => $this->get_sex_image($rs->fields['sex']),
            'NAMA'      => ucwords($rs->fields['name_real']),
            'NAMA2'     => ucwords($rs->fields['name_marga']),
            'SEX'       => $base->getLang($this->get_sex($rs->fields['sex'])),
            'ALAMAT'    => "&nbsp;". $rs->fields['addr_str'],
            //'BGCOLOR'  =>if($d->dbtstamp2string($rs->fields['reg_date']))
      'VFIRM'   => $this->get_firm_name($base, $rs->fields['ifirm_id']),
            'VFUNGSI' =>  $fungsi
        ));

      if($rs->fields['pid']=='0')
      {
        $tpl->assignDynamic('row', array(
              'VSEX'    => $this->get_sex_image($rs->fields['sex_bebas']),
              'NAMA'     => ucwords($rs->fields['nama_bebas']),
              'SEX'      => $base->getLang($this->get_sex($rs->fields['sex_bebas'])),
              'ALAMAT'   => "&nbsp;". $rs->fields['alamat_bebas'],
              ));
      }
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
      $no++;
    }

    $tplx->assign('ONE',$tpl,'template');
    $tplx->parseConcat();

    $this->tpl = $tplx;
  }/*}}}*/

  function sub_add ($base)/*{{{*/
  {
    //$base->db->debug = true;
    $tpl = $base->_get_tpl('credit_note_add.html');
    $tipe = $this->get_var('tipe');
	loadclass('dateparse');
    $dp = new dateparse;
      
    $tpl->defineDynamicBlock(array('row'));
    
    $regpid = $this->get_var('regpid',0);
    $bpid = $this->get_var('bpid',0);
    if ($bpid != 0)
    {
      //$addsql = " AND bpid=$bpid ";
    }

   // cek kalau ada promo dan billing sudah simpan bill atau sudah bayar, tidak boleh retur	    
  $cek_promo = $base->dbgetone("SELECT a.plid 
                  FROM
                    ((SELECT plid 
                    FROM bill_patient_row 
                    WHERE regpid=".$regpid." AND COALESCE(plid,0) > 0
                    LIMIT 1)
                    UNION ALL
                    (SELECT b.plid 
                    FROM bill_patient a, bill_patient_payment b 
                    WHERE a.bpid = b.bpid AND a.regpid=".$regpid." AND COALESCE(plid,0) > 0
                    LIMIT 1)) a
                  LIMIT 1");
	if($cek_promo > 0)
	{
		die("<script>alert('Ada Promo yang sudah simpan bill atau bayar, Tidak bisa retur.'); window.location.replace('?mod=credit_note&cmd=search&".MYSID."');</script>");
	}
   
    $sql = "SELECT a.name_real,b.no_reg FROM person a, regpatient b WHERE a.pid=b.pid
      AND b.regpid=$regpid";
    $rsa = $base->dbquery($sql);
	
    $sql = "SELECT DATE(a.input_date) as tglinput, a.*, b.bill_type||'-'||b.bill_no as nomerbil, x.retur
			FROM bill_patient_row a 
			INNER JOIN bill_patient b ON a.bpid = b.bpid  
			LEFT JOIN (SELECT retur_bprid, SUM(numcount) as retur FROM bill_patient_row a 
					   WHERE a.regpid=$regpid AND a.is_paket='f' AND 
							 a.bphid NOT IN (16,40) AND
							 a.bpid IS NOT NULL AND a.is_billed='t' AND
							 a.retur_bprid IS NOT NULL 
					   GROUP BY retur_bprid
					  ) x ON x.retur_bprid = a.bprid 
      		WHERE 	a.regpid=$regpid AND a.is_paket='f' AND 
					a.bphid NOT IN (16,40) AND -- (9,10,11,12,14,16,40) AND 
      				a.bpid IS NOT NULL AND a.is_billed='t' -- $addsql
      		ORDER BY b.bill_type||'-'||b.bill_no, bphid";
	//echo $sql;
    $rs = $base->dbquery($sql);
    if ($rs->EOF)
    {
      $tpl->Assign('row','<tr><td colspan=11>Bill not created or not paid</td></tr>');
    }
	$nomerbill = '';
    while (!$rs->EOF)
    {
	  $bpid = $rs->fields['bpid'];
	  //yg negatif kaga dimunculin kebawah, yg negatif ke kanan
      if ($rs->fields['numcount'] > 0)
      {
	  	$header = "";
	  	if($nomerbill != $rs->fields['nomerbil']){
			$header = "<tr><td colspan=8 style='background: #CCCCCC'><strong>Nomor Tagihan : ".$rs->fields['nomerbil']."</strong></td></tr>"; 
		}
		//tampilkan detaill diskon jika ada diskon 
		if($rs->fields['discount'] > 0) 
		{
			$disc = "disc [".$this->format_money($base, $rs->fields['discount'], false, 2, true)."]";
		} 
		else 
		{
			$disc="";
		}
		$totaleach = @intval(($rs->fields['amount']+$rs->fields['potongan'])/$rs->fields['numcount']);
		$tpl->assignDynamic('row',array(
		'HEADER'	=> $header,
		'BILLNO'	=> $rs->fields['nomerbil'],
		'CNBEFORE'	=> ($rs->fields['retur']==0)? '' : @abs($rs->fields['retur']),
		'CN_ANGKA'	=> @abs($rs->fields['retur']),
		'DESC'  	=> $rs->fields['description']." ".$disc,
		'JML'   	=> round($rs->fields['numcount']),
		'BPRID'   => $rs->fields['bprid'],
		'VPRICE' 	=> $totaleach,
		'VPRICETEX'  => $this->format_money($base, $totaleach),
		'VTGL_INPUT' => $dp->dbtstamp2string($rs->fields['tglinput']),
		'VAMOUNT'	 => $this->format_money($base, $rs->fields['amount']),
		'VPOTONGAN'	 => $this->format_money($base, $rs->fields['potongan']),
		'VDISCOUNT'	 => $this->format_money($base, $rs->fields['discount']),
		));
		$tpl->parseConcatDynamic('row');
		$nomerbill = $rs->fields['nomerbil'];
      }
      $rs->moveNext();
    }

	$sq_transfer = "SELECT 	a.coacode||' - '||a.coaname, a.coaid FROM gl_coa a 
				WHERE	(a.coacode LIKE '4%' OR a.coacode LIKE '5%' OR a.coacode LIKE '6%') AND
	  a.allow_post='t'
				ORDER BY a.coacode
				";
	//permintaan ibu evi sementara
/*	$sq_transfer = "SELECT 	a.coacode||' - '||a.coaname, a.coaid FROM gl_coa a 
				WHERE	(a.coacode LIKE '41%' OR a.coacode LIKE '42%') AND
	  a.allow_post='t'
				ORDER BY a.coacode
";*/
	$rb_transfer = $base->dbQuery($sq_transfer);
	$rb = $base->dbQuery($sq_transfer);

	
    //assign static
    $tpl->assign(array(
	'TITLE' 		=>  $base->getLang('Add Credit Note'),
	'NAMA'  		=>  $base->getLang('Nama Pasien'),
	'ALAMAT'  	=>  $base->getLang('Alamat Pasien'),
	'FIND'  		=>  $base->getLang('Cari'),
	'REGID' 		=>  $base->getLang('Nomer Registrasi'),
	'MRID'  		=>  $base->getLang('Nomer Rekam Medis'),
	'NOREG' 	=>  $rsa->fields['no_reg'],
	'VREGPID' 	=>  $this->get_var('regpid'),
	'BPID' 		=>  $bpid,
	'VNAMA' 		=>  $rsa->fields['name_real'],
	'VPID'  		=>  $this->get_var('pid'),
	'LASTREG' 	=> $base->getLang('Cari Registrasi Terakhir Saja'),
	'LASTCHECKED' =>  $this->get_var(lastreg),
	'IS_BEBAS'  	=> $base->getLang('Adalah Pasien Bebas'),
	'VCHECK_BEBAS1' => ($this->get_var('is_bebas')=='t')?'checked':'',
	'VCHECK_BEBAS2' => ($this->get_var('is_bebas')=='f' || $this->get_var('is_bebas')=='')?'checked':'',
	'BANK_TRANSFER' => $rb_transfer->getMenu2('coaid_action', '', true, false, 'class="textbox"'),
	
	'CHECK_JI'  	=> $check_ji,
	'CHECK_J' 	=> $check_j,
	'CHECK_I' 	=> $check_i,
	'Jenis_Rawat'	=> $base->getlang('Jenis Rawat'),
	'Ya'			=> $base->getlang('Ya'),
	'Tidak'		=> $base->getlang('Tidak'),
	'Jalan'		=> $base->getlang('Rawat Jalan'),
	'Inap'		=> $base->getlang('Inap'),
	'Jalan&amp;Inap'=>$base->getlang('JalIn'),
	'Harap isi'	=> $base->getLang('Harap isi'),
	'PAYTYPE'		=> $base->getLang('Payment Type'),
	'COA'			=> $base->getLang('Source Of Payment'),
	'PAYCODE'		=> $base->getLang('Kode Bayar'),
	'DESC'		=> $base->getLang('Deskripsi'),
	'MYSID'		=> MYSID,
    'COA' => $rb->getMenu2('coaid','',true, false, 'class="textbox" id="coaid" '),
	'VTYPECN'	=> $this->get_var('tipe'),
    ));

    if ($tipe == '')
    {
      $tpl->defineDynamicBlock(array('cnall'));
      $tpl->Assign('cnall','');
    }
    else
    {
      $tpl->defineDynamicBlock(array('cnbill'));
      $tpl->Assign('cnbill','');
    }
    $this->tpl = $tpl;
  }/*}}}*/

  function sub_act_add ($base)/*{{{*/
  {
    #if ($_SESSION['userdata']->pid == 1) $base->db->debug = true;

	loadClass('modules.kasir.view_bill');
	$base->db->beginTrans();
	
	$bpid   = $this->get_var('bpid');
	$regpid = $this->get_var('regpid');
	$pid = $this->get_var('pid');
    $cn_amount=floatval($this->get_var('cn_amount',0));
    if ($cn_amount <= 0)
    {
		//check
		$jml = $this->get_var('jml',array());
		$cek = '-1';
		foreach ($jml as $k=>$v)
		{
			if ($v <= 0) continue;
			$cek .= ','.$k;
		}
		$sql = "SELECT * FROM bill_patient_row a WHERE bprid in ($cek)";
		$rs = $base->dbquery($sql);
		if($rs->EOF) // Nothings change. No action. Dismiss
		die("<script language='javascript'>alert('No Changes!');window.location.replace();</script>");
    }
	
    if ($cn_amount > 0)
    {
      $rec2 = array();
	  
	  	$urlbalik = "?mod=credit_note&cmd=add&tipe=amount&pid=$pid&regpid=$regpid&bpid=$bpid&".MYSID;
	  	$ar_bprid = "-1";
		//ngisnert miscelonius
		
		if($regpid=='') die("<script language=\"javascript\">alert('Registrasi id null, save CN gagal!!');
							window.location.replace('$urlbalik');
							</script>");
		
		$bill_amount_ori = $base->dbGetOne("SELECT SUM(amount) FROM bill_patient_row WHERE regpid = $regpid AND bpid IS NOT NULL");
		$amountalus = $this->format_money($base,$bill_amount_ori);
		if($cn_amount>$bill_amount_ori) die("<script language=\"javascript\">alert('Amount tidak boleh lebih besar dari [ $amountalus ], save CN gagal!!');
							window.location.replace('$urlbalik');
							</script>");
	  			
		$this->Q['pid']		= $pid;
		$this->Q['regpid']	= $regpid;
    $this->Q['tgl1']  = date('d-m-Y');
		$this->P['jkid']		= '';
		$this->P['referrer']	= 'kasir';
		$this->P['aks']			= 'akses_tambah_tindakan';
		$this->P['hdrname']		= 'Biaya Lain lain';
		$this->P['newk']		= 17;
		$this->P['tambahan_harga'] =  $cn_amount*-1;
		$this->P['tambahan']	   = $this->get_var('cn_note');
		$this->P['newk_value'] 	= -1;
		$this->P['newk_doctor_id'] = '';
		$this->P['note']		=  $this->get_var('cn_note');
		$this->P['newk_desc']	= '';
		$this->P['from_cn']		= 'true';

		$vb = new view_bill($base, '_dummy');
		$vb->Q =  $this->Q;
		$vb->P =  $this->P;
		$vb->sub_act_add_komponen($base);
		$bprid_ins = $base->dbGetOne("select currval('bill_patient_row_bprid_seq')");
				
		$arcn['bprid']  = NULL;
		unset($arcn['bprid']);
		$arcn['bpid'] = NULL;
		unset($arcn['bpid']);
		$arcn['modify_time'] = NULL;
		unset($arcn['modify_time']);
		$arcn['modify_id'] 	= NULL;
		unset($arcn['modify_id']);
		$arcn['create_time'] = date('Y-m-d H:i:s');
		$arcn['create_id'] 	= $_SESSION['userdata']->pid;
		$arcn['retur_bprid'] = NULL;
		$arcn['input_date']  = date('Y-m-d H:i:s');
		$arcn['title']			= 'cn';
		
		$ar_bprid .= ",".$bprid_ins;
		$sqlxx  = "SELECT * FROM bill_patient_row WHERE bprid=$bprid_ins";
		$rsxx   = $base->dbQuery($sqlxx);
		$sqlicn =  $base->db->getUpdateSQL($rsxx, $arcn);
		$rscn   = $base->dbQuery($sqlicn);
		
		$total_amountx = $cn_amount*-1;
        $total_dijamin = 0;
    }
    else
    {
		$ar_bprid = "-1";
		$total_amountx = $total_dijamin = 0;
		while (!$rs->EOF)
		{
			$bprid = $rs->fields['bprid'];
			$rec2 = array();
		
			 $jml_cn = $this->P['jml'][$bprid]*-1;
			 $arcn = array();
			 $arcn = $rs->fields;
			 
			 $arcn['bpid'] = NULL;
			 unset($arcn['bpid']);
			 $arcn['modify_time'] = NULL;
			 unset($arcn['modify_time']);
			 $arcn['modify_id'] 	= NULL;
			 unset($arcn['modify_id']);
			 $arcn['create_time'] = date('Y-m-d H:i:s');
			 $arcn['create_id'] 	= $_SESSION['userdata']->pid;
			 $arcn['retur_bprid'] = $rs->fields['bprid'];
			 $arcn['input_date']  = date('Y-m-d H:i:s');
			 
			 $amount 		= ($rs->fields['amount']/$rs->fields['numcount'])*$jml_cn;
			 $real_amount 	= ($rs->fields['real_amount']/$rs->fields['numcount'])*$jml_cn;
			 $discount 		= ($rs->fields['discount']/$rs->fields['numcount'])*$jml_cn;
			 $potongan 		= ($rs->fields['potongan']/$rs->fields['numcount'])*$jml_cn;
			 $skb_amount	= ($rs->fields['skb_amount']/$rs->fields['numcount'])*$jml_cn;
			 $cost_dr 		= ($rs->fields['cost_dr']/$rs->fields['numcount'])*$jml_cn;
			 $cost_jp 		= ($rs->fields['cost_jp']/$rs->fields['numcount'])*$jml_cn;
			 $sales_bahp 	= ($rs->fields['sales_bahp']/$rs->fields['numcount'])*$jml_cn;
			 $cost_other	= ($rs->fields['cost_other']/$rs->fields['numcount'])*$jml_cn;
			 $kso			= ($rs->fields['kso']/$rs->fields['numcount'])*$jml_cn;
			 $kso_orig		= ($rs->fields['kso_orig']/$rs->fields['numcount'])*$jml_cn;
			 $sales_rs		= ($rs->fields['sales_rs']/$rs->fields['numcount'])*$jml_cn;
			 $cost_dr_orig 		= ($rs->fields['cost_dr_orig']/$rs->fields['numcount'])*$jml_cn;
			 $cost_jp_orig 		= ($rs->fields['cost_jp_orig']/$rs->fields['numcount'])*$jml_cn;
			 $sales_bahp_orig 	= ($rs->fields['sales_bahp_orig']/$rs->fields['numcount'])*$jml_cn;
			 $cost_other_orig	= ($rs->fields['cost_other_orig']/$rs->fields['numcount'])*$jml_cn;
			 $sales_rs_orig		= ($rs->fields['sales_rs_orig']/$rs->fields['numcount'])*$jml_cn;
			 
			 $arcn['amount']		= $amount;
			 $arcn['real_amount']	= $real_amount;
			 $arcn['discount']		= $discount;
			 $arcn['potongan']		= $potongan;
			 $arcn['skb_amount']	= $skb_amount;
			 $arcn['cost_dr']		= $cost_dr;
			 $arcn['cost_jp']		= $cost_jp;
			 $arcn['sales_bahp']	= $sales_bahp;
			 $arcn['cost_other']	= $cost_other;
			 $arcn['kso']			= $kso;
			 $arcn['kso_orig']		= $kso_orig;
			 $arcn['sales_rs']		= $sales_rs;
			 $arcn['cost_dr_orig']	= $cost_dr_orig;
			 $arcn['cost_jp_orig']	= $cost_jp_orig;
			 $arcn['sales_bahp_orig']	= $sales_bahp_orig;
			 $arcn['cost_other_orig']	= $cost_other_orig;
			 $arcn['sales_rs_orig']		= $sales_rs_orig; 
			 $arcn['numcount']			= $jml_cn;
			 $arcn['title']				= 'cn';
			 $arcn['bprid'] 			= $base->dbGetOne("select nextval('bill_patient_row_bprid_seq')");
			 
			 $ar_bprid .= ",".$arcn['bprid'];
			 $sqlxx  = "SELECT * FROM bill_patient_row WHERE 1=2";
			 $rsxx   = $base->dbQuery($sqlxx);
			 $sqlicn = $base->db->getInsertSql($rsxx, $arcn);
			 $rscn   = $base->dbQuery($sqlicn);
				 
			//}
			$total_amountx += $amount;
			$total_dijamin += $potongan;
			
			$rs->moveNext();
		}
    }
	
	//Erik nambah insert minus ke billpatient row terkait CN ini 9 5 2012 : INSER bill_patient
	$regpidx = $base->dbGetOne("SELECT regpid FROM bill_patient WHERE bpid = $bpid ");
	$bpidx = $base->dbGetOne("SELECT nextval('bill_patient_bpid_seq')");
	$kasir          = $_SESSION['userdata']->pid;
	$bill_type = $base->dbGetOne("SELECT CASE WHEN is_inpatient='t' THEN 'IP' ELSE 'OP' END FROM regpatient WHERE regpid=".$regpidx."");
	$recx = array(
	'regpid' => $regpidx,
	'bpid'  => $bpidx,
	'create_id' => $kasir,
	'modify_id' => $kasir,
	'bill_type' => $bill_type,
	'notes'		=> 'cn',
    );
	$sqlxx2  = "SELECT * FROM bill_patient WHERE 1=2";
	$rsxx2   = $base->dbQuery($sqlxx2);
	$sqlicn2 = $base->db->getInsertSql($rsxx2, $recx);
	$rscn2   = $base->dbQuery($sqlicn2);
	//update is final
	$sqlxx3  = "UPDATE bill_patient SET 
					total_amount = ".$total_amountx.",
					total_discount = ".$total_dijamin.",
					is_final = 't'
				WHERE bpid={$bpidx}";
	$rsxx3   = $base->dbQuery($sqlxx3);
	//update bpid di bill_patient_row
	$sqlxx3  = "UPDATE bill_patient_row SET 
					bpid = ".$bpidx." 
				WHERE bprid IN ({$ar_bprid})";
	$rsxx3   = $base->dbQuery($sqlxx3);
	
	if($base->db->debug == true){
		$base->db->rollbacktrans();
		die('DEBUG');
	}
	
	if($ret=='') {
		$base->db->committrans();
	}else{ 
		$base->db->rollbacktrans();
	}
			
	die("<script language=\"javascript\">
				window.location.replace('?mod=credit_note&cmd=list_cn');
				</script>");
	
  }/*}}}*/

  function sub_print ($base,$mycbiid = 0,$html = 'credit_note_prev.html')/*{{{*/
  {
    
		$tpl = $base->_get_tpl($html);
		if($this->get_var('printable')=='yes')
			$tpl = $base->_get_tpl('credit_note_print2.html');
		
    #$tpl->defineDynamicBlock(array('row'));
    
    if ($mycbiid == 0)
    {
      $mycbiid = $this->get_var('cbiid',0);
    }

    $sql = "SELECT a.cbinote,a.cbiauth_note,COALESCE(c.bill_type||'-'||c.bill_no,'-') AS bill,e.name_real,a.cbidate,d.pid,b.*,f.name_real AS inputby,a.form_id 
      FROM cashbank_inout a,
      cashbank_inoutdetail b , bill_patient c, regpatient d, person e, person f
      WHERE a.cbiid=$mycbiid AND a.cbiid=b.cbiid AND a.cbitype=5 AND b.debet>0
      AND a.ref_id=c.bpid AND c.regpid=d.regpid AND d.pid=e.pid AND a.create_id=f.pid";
    $rs = $base->dbquery($sql);

    loadclass('dateparse');
    $dp = new dateparse;
    $tpl->Assign(array(
      'DATE'    => $dp->dbtstamp2europedatelong($rs->fields['cbidate']),
      'MRN'     => $this->get_medical_record_id($rs->fields['pid']),
      'NAME'    => $rs->fields['name_real'],
      'BILL'    => $rs->fields['bill'],
      'CN'    => $rs->fields['form_id'],
      'BY'    => $rs->fields['inputby'],
      'TGL'    => date('d-m-Y'),
      'REC'    => $rs->fields['name_real'],
    ));

    if ($html == 'credit_note_receipt.html')
    {
      $tpl->defineDynamicBlock(array('row'));
    }
	$this->info_rs($base, $tpl);
    $tot = 0;
    while (!$rs->EOF)
    {
			$qty = ' ('.$rs->fields['biaya_lain'].')';
      if ($html == 'credit_note_receipt.html')
      {
        $item = '';
      }
      if ($item != '') $item .= ',&nbsp;';
			$item .= ($rs->fields['cbiauth_note']=='') ? $rs->fields['cbdnote'].$qty : $rs->fields['cbinote'].$qty;
			
			$amount = $this->format_money($base,$rs->fields['debet']);
      if ($html == 'credit_note_receipt.html')
      {
        $tpl->assignDynamic('row',array(
          'QTY'    => $qty,
          'AMOUNT' => $amount,
          'ITEM'   => $item
        ));
        $tpl->parseConcatDynamic('row');
      }
	  
      $tot += $rs->fields['debet'];
			$rs->moveNext();
    }
	$this->info_rs($base, $tpl);
    $tpl->Assign(array(
			'ITEM'	=>	$item,
      'TOT'   => $this->format_money($base,$tot),
			'Sudah terima dari'	=>	$base->getLang('Sudah terima dari'),
			'Banyaknya uang'		=>	$base->getLang('Banyaknya uang'),
			'Untuk pembayaran'	=>	$base->getLang('Untuk pembayaran'),
			'Jumlah'						=>	$base->getLang('Jumlah'),
			'VTERBILANG'		=> "(".$base->money2string(intval($tot),$_SESSION['language'])." RUPIAH)",
			'DATE_PRINT'				=> $dp->dbtstamp2string(date('Y-m-d')),
			'VLOGIN'			=> $_SESSION['userdata']->real_name,
			'Cetak'				=>	$base->getLang('Cetak'),
			'Tutup'				=>	$base->getLang('Tutup'),
			'CBIID'				=>	$mycbiid,
    ));
	
	$vlogo = $base->dbgetone("SELECT data FROM configs WHERE confname = 'logo_print' ");
	$vcompanyname = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_name' ");
	$vcompanyaddress = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_address' ");
	$vcompanyphone = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_phone' ");
	$vcompanyfax = $base->dbgetone("SELECT data FROM configs WHERE confname = 'company_fax' ");
	$vcompanycity = $base->dbgetone("SELECT data FROM configs WHERE confname = 'city' ");
	$vcompanyprovinsi = $base->dbgetone("SELECT data FROM configs WHERE confname = 'provinsi' ");

	$tpl->assign(array(
			'VLOGO' => $vlogo,
			'VCOMPANY' => $vcompanyname,
			'VADDRESS' => $vcompanyaddress,
			'VPHONE' => $vcompanyphone,
			'VFAX' => $vcompanyfax,
			'VCITY' => $vcompanycity,
			'VPROV' => $vcompanyprovinsi,
	));

	$this->tpl = $tpl;
    #$tpl->echoParsedPage();exit;
  }/*}}}*/
 
  function sub_list_cn($base)/*{{{*/
  {
  	loadclass('modules.kasir');
	$ksr = new kasir($base, '_dummy');
				
  	$is_excel = $this->get_var('is_excel');
	if ($is_excel == 1) 
	{
		header('content-type: application/vnd.ms-excel');
		header('Content-Disposition: attachment; filename=list_cn'.$row.'.xls');
		$tpl = $base->_get_tpl('list_cn_excel.html');
		$filename 	= $base->kcfg['basedir']."/images/style.css";
		$fd 		= fopen ($filename, "r");
		$css 		= fread ($fd, filesize ($filename));
		fclose ($fd);
		$tpl->assign('STYLE.CSS', $css);
		$this->no_format_money =true;
	}else{
		$tpl = $base->_get_tpl('list_cn.html');
	}
	$tpl->defineDynamicBlock('row');
	$dp = new dateparse;
	
	$start	= $this->get_var('tgl1');
	$end	= $this->get_var('tgl2');
	$notagihan = $this->get_var('notagihan');
	$normnama  = $this->get_var('normnama');
	$link_excel = "print_no_style.php?mod=credit_note_nh&cmd=list_cn";
	if(!empty($this->P))
	{
		$arr = $this->P;
		foreach($arr as $k => $v)
		{
			$add_linkexcel .= "&".$k."=".$v;
		}
	}
	$save_to_excel = '<input type="button" name="Button" value="'.$base->getLang('sIMPAN Ke Excel').'" class="btn btn-default" 
	onClick="window.location.replace(\''.$link_excel.'&is_excel=1\');">';
	$tpl->assign(array(
	'tgl1' 		=> $start,
	'tgl2' 		=> $end,
	'notagihan'	=> $notagihan,
	'normnama'  => $normnama,
	'SAVE_TO_EXCEL'	=> $save_to_excel,
	'SID'		=> MYSID,
	));
	//filterquery
	$addsql = '';
	if($start!=''){		$addsql .= " AND DATE(a.bill_date) >= DATE('$start') "; }
	if($end!=''){		$addsql .= " AND DATE(a.bill_date) <= DATE('$end') "; }
	if($notagihan!=''){	$addsql .= " AND (a.bill_type||'-'||a.bill_no) LIKE  '%$notagihan%' "; }
	if($normnama!=''){	$addsql .= " AND UPPER(rp.pid||rp.name_real) LIKE  '%".strtoupper($normnama)."%' "; }
	
	$sql = "SELECT  (SELECT SUM(x.amount) FROM bill_patient_payment x WHERE x.bpid = a.bpid AND x.pay_type = 3) as total_disc, 
					a.*, k.name_real AS user_tunda
					,DATE(a.bill_date) as tgl_bill
					,(SELECT MAX(ifirm_id) FROM bill_patient_row WHERE regpid=a.regpid) AS ifirm
					,(COALESCE(a.total_amount,0) -   COALESCE((SELECT SUM(COALESCE(b.amount,0))
                        FROM bill_patient_payment b WHERE b.bpid=a.bpid),0)
                             - COALESCE((SELECT coalesce(SUM((CASE WHEN COALESCE(k.is_closed,'f')='f' THEN j.credit ELSE 0 END)) ,0)
                               FROM  cashbank_inout k, cashbank_inoutdetail j WHERE k.cbiid=j.cbiid AND k.cbitype=5 AND j.credit>0 AND k.ref_id=a.bpid),0)
                  ) AS sisa,(a.total_amount + a.total_discount) AS total_bill
				  ,(SELECT SUM(d.amount) FROM bill_patient_payment d WHERE d.bpid=a.bpid AND d.pay_type <> 3) AS total_payment,
				  (select max(y.name_real)  from bill_patient_payment x,person y where x.bpid = a.bpid and x.create_id=y.pid) as createby,
				  (select max(y.name_real)  from person y where a.create_id=y.pid) as bill_by,
				  a.bill_type || '-' || a.bill_no as bill_number, rp.name_real, rp.pid, get_name(a.create_id) AS user
			FROM  bill_patient a 
			INNER JOIN (SELECT r.pid, regpid, name_real FROM regpatient r INNER JOIN person p ON r.pid=p.pid) rp ON rp.regpid = a.regpid 
			LEFT JOIN person k ON a.tunda_id = k.pid 
			WHERE  a.notes = 'cn' $addsql 
			ORDER BY a.bill_date DESC, a.bpid";
	if ($is_excel == 1){
		$rs = $base->dbQuery($sql);
		$tpl->assign('PREVNEXT','');
	}else{
		if(!empty($this->P)) $arr=$this->P;
		else if(!empty($this->Q)) $arr=$this->Q;
		$p = new TeraNavbar($base,'row');
		$p->show_page_num = false;
		$rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
		$l  = "";
		$links = $p->getlinks("all","on");
		if(count($links) > 0){
			for ($y = 0; $y < count($links); $y++){
				$l .= $links[$y] ."&nbsp;&nbsp;"; 
			}
			$tpl->assign('PREVNEXT',$l);
		}else{
		  $tpl->assign('PREVNEXT','');
		}
	}
	if($rs->EOF){
	  $tpl->assign('row',"<tr><td colspan='9'>".$base->getLang('Data tidak ditemukan')."</td></tr>");
	}else{
		$no = ($this->get_var('row')*$base->kcfg['maxnum'])+1;
		while (!$rs->EOF)
		{
			$regpid	= $rs->fields['regpid'];
			$pid 	= $rs->fields['pid'];
			$status = $view_payment = $cancel = '';
			$cekpayment = $base->dbgetone('SELECT COUNT(bpid) FROM bill_patient_payment WHERE bpid = '.$rs->fields['bpid']);
			if($cekpayment>0)
			{
				$cancel =  "<input class=\"btn btn-default btn-small\" onClick=\"if (confirm('Cancel Bayar ?')){  
				NewWindow('?mod=cancel_payment&regpid=$regpid&pid=$pid&from_cn=true&bpid=".$rs->fields['bpid']."&".MYSID."','kwitansi',700,220,'yes');return false; }\" 
				name=\"cancel_payment\" type=\"button\" class=\"btn btn-default btn-small\"  value=\"".$base->getLang('Cancel Bayar')."\"><br>";
			}
			if ($rs->fields['is_closed'] != 't' || $rs->fields['sisa'] > 0)
			{	  					
				$status = '<input name="submit" class="btn btn-default btn-small" type="button" 
				value="'.$base->getLang('Bayar').'" 
				onClick="window.location.replace(\'?mod=kasir_dopay&from_cn=true&bpid='.$rs->fields['bpid'].'&pid='.$pid.'&regpid='.$regpid.'&'.MYSID.'\');">';
	 			if(intval($rs->fields['total_payment'])>0)
					$view_payment = "";
				else
				{
					$view_payment = "<input onClick=\"if (confirm('Hapus Bill ?')){
						 NewWindow('?mod=cancel_kasir_bill&regpid=$regpid&pid=$pid&from_cn=true&bpid={$rs->fields['bpid']}&".MYSID."','kwitansi',700,220,'yes');
						 return false;}\" name=\"cancel_bill\" type=\"button\" class=\"btn btn-default btn-small\"  value=\"".$base->getLang('Hapus')."\"><br>";
				}
			}
			else
			{
				$status = "<strong>[".$base->getLang("lunas")."]<strong>";
				if($ksr->isPatientFirm($base, $regpid) && $ins_pay_type==0 && $cekpayment < 1)
				{
					$view_payment = "<input onClick=\"if (confirm('Hapus Bill ?')) {
						 NewWindow('?mod=cancel_kasir_bill&regpid=$regpid&pid=$pid&from_cn=true&bpid={$rs->fields['bpid']}&".MYSID."','kwitansi',700,220,'yes');
						 return false;}\" name=\"cancel_bill\" type=\"button\" class=\"btn btn-default btn-small\"  value=\"".$base->getLang('Hapus')."\"><br>";
				}
				else
				{
					$view_payment = "";
					if($rs->fields['total_payment'] == NULL && $rs->fields['total_amount'] == 0) 
						$view_payment = "<input onClick=\"if (confirm('Hapus Bill ?')) {
						 NewWindow('?mod=cancel_kasir_bill&regpid=$regpid&pid=$pid&from_cn=true&bpid={$rs->fields['bpid']}&".MYSID."','kwitansi',700,220,'yes');
						 return false;}\" name=\"cancel_bill\" type=\"button\" class=\"btn btn-default btn-small\"  value=\"".$base->getLang('Hapus')."\"><br>";
				}
					
			}
			
			$bayar = intval($rs->fields['total_payment']);
			if($bayar==0) {
				$disabled_receipt = 'disabled';
			}else{
				$disabled_receipt = '';
			}
			
			$tpl->AssignDynamic('row', array(
			'vno'	   	=> $no++,
			'vtgl_tag' 	=> $dp->isodate2string($rs->fields['tgl_bill']),
			'vno_tag' 	=> $rs->fields['bill_number'],
			'vnm_pas'   => $rs->fields['name_real'],
			'vtotb' 	=> $this->format_money($base, $rs->fields['total_bill']),
			'vjmljamin' => $this->format_money($base, $rs->fields['total_discount']),
      'vtagpas'   => $this->format_money($base, $rs->fields['total_payment']),
			'vuser'     => $rs->fields['user'],
			'vstatus' 	=> $status.$view_payment.$cancel,
			'disabled_receipt'	=> $disabled_receipt,
			
			'BPID'   	=> $rs->fields['bpid'],
			'PID'    	=> $pid,
			'REGPID' 	=> $regpid,
			'PAY_DATE'	=>	'',
			'SID'  		=> MYSID,
			));
			$tpl->parseConcatDynamic('row');
			$rs->moveNext();
		}
	}
	$this->tpl = $tpl;
  }
  
  function sub_list_cn_autogen ($base)/*{{{*/
  {
    //$base->db->debug = true;
    $tpl = $base->_get_tpl('one_var.html');    
    loadclass('modules.autogen');
    $urladd = "?mod=credit_note&cmd=list_cn";
    $key = strtolower($this->get_var('key'));
	$_export_xls = $this->get_var('_export_xls');

    $sql = "SELECT 	DATE(a.cbidate) AS cbidate,
					COALESCE(c.bill_type||'-'||c.bill_no,'-') AS bill
					,CASE WHEN d.pid=0 THEN 'Px Bebas' ELSE format_rm(d.pid) END AS mrno
					,CASE WHEN d.pid=0 THEN d.nama_bebas ELSE e.name_real END AS name_real
					,b.credit,f.name_real AS inputby
					,a.cbinote,
					DATE(a.paydate) AS paydate,
					g.name_real AS paidby,
					a.form_id,
					(CASE WHEN COALESCE(a.is_closed,'f') THEN 'YES' ELSE 'NO' END) AS status, a.cbiid
			FROM 	cashbank_inout a,
					cashbank_inoutdetail b , bill_patient c, regpatient d, person e, person f, person g
			WHERE 	a.cbiid=b.cbiid AND a.cbitype=5 AND b.credit>0
					AND a.ref_id=c.bpid AND c.regpid=d.regpid AND d.pid=e.pid AND a.create_id=f.pid AND a.modify_id=g.pid
			{OWHERE}";

    $ag = new autogen($base,'dummy');
    $ag->sub_preprocess($base,'list_ap','list');
    //hack: replace sql from us 
   /* if(empty($_export_xls)) $ag->modval['list']['row_cmds'] = 'f[print]=<input type=button class=buttons value="Payment" onClick="popFullScreen(\'print.php?mod=credit_note_popup\&cmd=pay\&cbiid={ROWID}\&{SID}\',\'cnpay\',800,600)">&f[payment]=<input type=button class=buttons value=Print onClick="popFullScreen(\'\?mod=credit_note_popup\&cmd=print\&cbiid={ROWID}\&{SID}\')">&f[delete]=<input type=button class=buttons value=Delete onClick="if(confirm(\'Delete Credit Note ?\')) {popFullScreen(\'\?mod=credit_note_popup\&cmd=delete\&cbiid={ROWID}\&{SID}\')} else return false;">';*/
   if(empty($_export_xls)) $ag->modval['list']['row_cmds'] = 'f[print]=<input type=button class=buttons value=Payment onClick="window.location.replace(\'index.php?mod=kasir_dopay\&bpid={BPID}\&pid={PID}\&regpid={REGPID}\&{SID}\')" >&f[payment]=<input type=button class=buttons value=Print onClick="popFullScreen(\'\?mod=credit_note_popup\&cmd=print\&cbiid={ROWID}\&{SID}\')">&f[delete]=<input type=button class=buttons value=Delete onClick="if(confirm(\'Delete Credit Note ?\')) {popFullScreen(\'\?mod=credit_note_popup\&cmd=delete\&cbiid={ROWID}\&{SID}\')} else return false;">';
    $ag->modval['list']['title'] = 'List Credit Note';
    $ag->modval['list']['export_xls'] = 'y';
    $ag->modval['list']['search_fields'] = 'f[d.pid]=MRN&f[format_rm(d.pid)]=MRN (formatted)&f[f.name_real]=Input By&f[form_id]=CN#';#&f[a.cbinote]=Note
    $ag->modval['list']['sql'] = $sql;
    $ag->modval['list']['row_pkey'] = 'f[]=cbiid';
    if(empty($_export_xls))$ag->modval['list']['orderby'] = "f[cbidate]=y&f[e.name_real]=y&f[bill]=y&f[credit]=y&f[inputby]=y";
    $ag->modval['list']['gridHeader'] = "f[]=Date&f[]=BILL#&f[]=MRN&f[]=Patient&f[]=Amount&f[]=Input By&f[]=Note&f[]=Pay Date&f[]=Paid By&f[]=CN#&f[]=Paid?";
    //$ag->modval['list']['filter_fields'] = "f[mystatus@eq@2]=Not Processed&f[mystatus@eq@3]=Tobe Approved by Manajer&f[mystatus@eq@1]=Rejected&f[mystatus@eq@4]=Tobe Approved by VP/PresDir&f[mystatus@neq@-1]=ALL";


    $ag->do_list($base);
    $tpl->assign('ONE',$ag->tpl,'template');$tpl->parseConcat();

    /*

    $tpl->Assign('ONE','<br><table border="0" cellpadding="0" cellspacing="0" width="100%"><tr>
        <td width="100%" align="left" valign="middle" style="border: none;" ><div style="padding: 5px; border: 1px solid #ccc;">Legend :
        <img src="images/mark2.gif" width="16" height="16" align="absmiddle"> Not Processed&nbsp;&nbsp;
        <img src="images/mark3.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Tobe Approved by Manajer&nbsp;&nbsp;
        <img src="images/mark1.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Rejected&nbsp;&nbsp;
        <img src="images/mark4.gif" width="16" height="16" align="absmiddle"> &nbsp;&nbsp;Tobe Approved by VP/PresDir&nbsp;&nbsp;
        </td></tr></table>');
    $tpl->parseConcat();
    */

	$tpl->Assign('ONE',"</div><form id=x name=x><input type=button class=buttons onClick=\"location.replace('?mod=credit_note&cmd=search&".MYSID."')\" value=\"Add Credit Note\"></form>");
    $tpl->parseConcat();

    $this->tpl = $tpl;
  }/*}}}*/

  function sub_pay ($base)/*{{{*/
  {
    $tpl = $base->_get_tpl('credit_note_pay.html');
    $tpl->defineDynamicBlock(array('blockPayback'));
    $cbiid = $this->get_var('cbiid',0);

    $sql = "SELECT d.name_real ,a.is_closed,
      (SELECT SUM(e.debet) FROM cashbank_inoutdetail e WHERE e.cbiid=a.cbiid) AS jml
      FROM cashbank_inout a, 
      bill_patient b, regpatient c,person d
      WHERE 
            --a.cbiid=b.bpid 
            a.ref_id=b.bpid
            AND b.regpid=c.regpid AND c.pid=d.pid AND
      a.cbiid=$cbiid";
    $rs = $base->dbquery($sql);

    if ($rs->fields['is_closed'] == 't')
    {
      return $this->sub_print_payment($base,$cbiid);
      /*
      $tpl = $base->_get_tpl('one_var.html');
      $tpl->assign('ONE','<script language="javascript">alert(\'Credit Note has Been paid.\');window.close();</script>');
      */
    }

    // CREDIT card
    $sql = "SELECT a.ifirm_name, a.ifirm_id FROM insurance_firm a, firm_type b
        WHERE a.ftid=b.ftid AND b.is_cc=TRUE";
    $rs2 = $base->dbQuery($sql);


    $tpl->assign(array(
      'CBIID' => $cbiid,
      'RETURN_TYPE' => 'Payment Type',
      'ALERT' => $alert,
      'VPAS'  => $rs->fields['name_real'],
      'VBAYAR'=> $this->get_var('dr_bayar'),
      'TOTAL' => $rs->fields['jml'],
      'TOTALUM' => $rs->fields['jml'],
      'TOTUM' => modules::format_money($base, $rs->fields['jml']),
      'TGL'   => date('d M Y',time()),
      'VPET'  => $_SESSION['userdata']->real_name,
      'SID'   => MYSID,
      'PID'   => $pid,
      'REGPID'=> $regpid,
      'INIT_RET_TYPE' => $this->get_var('ret_type','cash'),

      'Pengembalian Uang Muka Pasien' => $base->getLang('CN Payment'),
      'Pasien'=> $base->getLang('Pasien'),
      'Sisa Uang Muka'  => $base->getLang('CN Amount'),
      'Tanggal'     => $base->getLang('Tanggal'),
      'Keterangan'    => $base->getLang('Keterangan'),
      'Petugas'     => $base->getLang('Petugas'),
      'Jumlah Pengembalian'=> $base->getLang('Jumlah Pengembalian'),
      'Simpan'      => $base->getLang('simpan'),
      'Tutup'       => $base->getLang('tutup'),
      'Kembalikan Uang Muka'=> $base->getLang('Pay Credit Note?'),
      'CC'          => $rs2->getMenu2('cc_id','',false,false,0, 'class="textbox"'),
      'Nomor Kartu'   => $base->getLang('No Kartu'),
        'Origin'      => $base->getLang('origin'),

        ));
    

    $this->tpl = $tpl;
  }/*}}}*/

  function sub_act_pay ($base)/*{{{*/
  {
    //$base->db->debug = true;
    $cbiid = $this->get_var('cbiid',0);
    $pass = $this->get_var('pass','');
    $amount = $this->get_var('jml',0);
    $ket = $this->get_var('ket');

    //cek password
    $sql = "SELECT b.pid,b.name_real,b.name_marga 
      FROM {$base->kcfg['table']['web_users']} a,person b 
      WHERE a.pid=b.pid AND a.pid='{$_SESSION['userdata']->pid}' 
      AND a.login_pass='".md5("{$pass}") ."'";
    $rsu = $base->dbquery($sql);
    if ($rsu->EOF)
    {
      die("<b><font color='red'>ERROR: ".$base->getLang('Anda salah memasukkan password').".</font><br><input type='button' class='buttons' value='".$base->getLang('Kembali')."' onClick=\"history.go(-1);\">");
    }
    $sqls = array();

    $add_sql = '';
    $paytype = 1;
    // PAU: jika pengembalian uang ke pasien dgn kartu kredit
    if($this->P['return_option']=='cc')
    {
      $paytype = 4;
      $bpayid = $base->dbGetOne("SELECT NEXTVAL('bill_patient_payment_bpayid_seq')");
      $reco['bpayid']   = $bpayid;
      $reco['pid']    = $pid;
      $reco['amount']   = $amount - ($amount * 2); // biar nilainya jadi minus
      $reco['pay_type']   = '9'; // 8=balikin dgn kartu kredit
      $reco['assurance_id']= $this->P['cc_id'];
      $reco['cc_number']  = $this->P['cc_number'];
      $reco['src']    = 'kasir';
      $reco['create_id']  = $_SESSION['userdata']->pid;
      $reco['modify_id']  = $_SESSION['userdata']->pid;
      $reco['paid_by']  = $_SESSION['userdata']->name_real;
      $reco['description']= $this->P['ket'];
      $sql = "SELECT * FROM bill_patient_payment WHERE 1=2";
      $rs  = $base->dbQuery($sql);
      $sqls[] = $base->db->getInsertSQL($rs,$reco);
      $add_sql = ',bpayid='.$bpayid;
    }


    $sql = "UPDATE cashbank_inout SET is_closed='t',paydate=NOW(),pay_amount=$amount,paytype=$paytype,modify_id=".$_SESSION['userdata']->pid.",modify_time=NOW() $add_sql WHERE cbiid=$cbiid";
    $sqls[] = $sql;

    $ret = $base->array_trans_execute($sqls);
    
    $tpl = $base->_get_tpl('one_var.html');
    if ($ret == '')
    {
      $num = rand(0,10000);
      $tpl->assign('ONE','<script>window.opener.location.replace(\'?mod=credit_note&rand='.$num.'&'.MYSID.'\');window.location.replace(\'print.php?mod=credit_note&cmd=print_payment&cbiid='.$cbiid.'&'.MYSID.'\');</script>');
      $tpl->parseConcat();
    }
    else
    {
      $tpl->assign('ONE','ERROR INSERT.'.$ret);
    }

    $this->tpl = $tpl;

    

    
  }/*}}}*/
  
  function sub_print_payment ($base,$mycbiid = 0)/*{{{*/
  {
    $html = "credit_note_receipt.html";
    return $this->sub_print($base,$mycbiid,$html);
  }/*}}}*/

  function sub_list_inventory_cn ($base)/*{{{*/
  {
    //$base->db->debug = true;
    $tpl = $base->_get_tpl('one_var.html');
    $no_reg = $this->get_var('no_reg');

    $tpls = $base->_get_tpl('search_by_date.html');
    $tpls->defineDynamicBlock(array('addtr','addh'));
    /*
    $tpls->assignDynamic('addh',array('ADDHIDDEN'=>'<input type="hidden" name="reptype" value="'.$reptype.'">'));
    $tpls->parseConcatDynamic('addh');
    */
    $trad = "<tr><td>Reg.No : </td><td colspan=3><input type=text name='no_reg' value='$no_reg'></td></tr>\r\n";
    $tpls->assignDynamic('addtr',array('VADDTR'=>$trad));
    $tpls->parseConcatDynamic('addtr');

    $tpls->assign(array(
      'VSTGL'    => $this->get_var('startdate',date('d-m-Y')),
      'VETGL'    => $this->get_var('enddate',date('d-m-Y')),
      'CMD'      => 'list_inventory_cn',
      'CTRL'     => 'credit_note',
      'RSID'     => session_id(),
      'ADDHIDDEN'=> '',
      'SESSNAME' => session_name(),
      'VADDTR' => '',
    ));

    $tpl->assign('ONE',$tpls,'template');
    $tpl->parseConcat();


    
    loadclass('modules.autogen');
    $urladd = "?mod=credit_note&cmd=list_cn";
    $key = strtolower($this->get_var('key'));

    $startdate = $this->get_var('startdate');
    $enddate = $this->get_var('enddate');
    if ($startdate && $enddate)
    {
      $wsql = " AND DATE(a.cbidate) BETWEEN '$startdate' AND '$enddate'";
    }

    if ($no_reg != '')
    {
      $wsql .= " AND d.no_reg LIKE '%$no_reg'";
    }

    $sql = "SELECT 	DATE(a.cbidate) AS cbidate,
					COALESCE(c.bill_type||'-'||c.bill_no,'-') AS bill
					,CASE WHEN d.pid=0 THEN 'Px Bebas' ELSE format_rm(d.pid) END AS mrno
          ,d.no_reg
					,CASE WHEN d.pid=0 THEN d.nama_bebas ELSE e.name_real END AS name_real
					,f.name_real AS inputby
					--,a.cbinote,
					--,b.ref_id,
					,g.description AS cbinote
					,a.form_id
          ,b.biaya_lain,b.denda,b.debet
            , a.cbiid
			FROM 	cashbank_inout a,
					cashbank_inoutdetail b , bill_patient c, regpatient d, person e, person f
            , bill_patient_row g
			WHERE 	a.cbiid=b.cbiid AND a.cbitype=5 AND b.debet>0
					AND a.ref_id=c.bpid AND c.regpid=d.regpid AND d.pid=e.pid AND a.create_id=f.pid 
          AND b.ref_id IS NOT NULL
          AND b.ref_id=g.bprid AND g.bphid IN (16,40)
			$wsql";

    $ag = new autogen($base,'dummy');
    $ag->sub_preprocess($base,'list_ap','list');
    //hack: replace sql from us
    //$ag->modval['list']['row_cmds'] = 'f[print]=<input type=button class=buttons value="Payment" onClick="popFullScreen(\'print.php?mod=credit_note\&cmd=pay\&cbiid={ROWID}\&{SID}\',\'cnpay\',800,600)">&f[payment]=<input type=button class=buttons value=Print onClick="popFullScreen(\'\?mod=credit_note\&cmd=print\&cbiid={ROWID}\&{SID}\')">';
    $ag->modval['list']['title'] = 'List Inventory Related C/N';
    $ag->modval['list']['export_xls'] = 'y';
    //$ag->modval['list']['search_fields'] = 'f[d.pid]=MRN&f[format_rm(d.pid)]=MRN (formatted)&f[f.name_real]=Input By&f[form_id]=CN#';#&f[a.cbinote]=Note
    $ag->modval['list']['search_fields'] = '';
    $ag->modval['list']['sql'] = $sql;
    $ag->modval['list']['row_pkey'] = 'f[]=cbiid';
    $ag->modval['list']['orderby'] = "f[cbidate]=y&f[e.name_real]=y&f[bill]=y&f[credit]=y&f[inputby]=y";
    $ag->modval['list']['gridHeader'] = "f[]=Date&f[]=BILL#&f[]=MRN&f[]=Reg.No&f[]=Patient&f[]=Input By&f[]=Note&f[]=CN#&f[]=Qty&f[]=Price@&f[]=Total";

    $ag->do_list($base);
    $tpl->assign('ONE',$ag->tpl,'template');$tpl->parseConcat();

    $this->tpl = $tpl;
  }/*}}}*/

  function sub_delete ($base)/*{{{*/
  {
    $cbiid = intval($this->get_var('cbiid',0));
    $sql = "SELECT * FROM cashbank_inout WHERE cbiid=$cbiid";
    $rs = $base->dbquery($sql);
    if (!$rs)
    {
      die('TIDAK ADA ID CN !');
    }
    $sql = "DELETE FROM cashbank_inout WHERE cbiid=$cbiid";
    $rs = $base->dbquery($sql);
    $tpl = $base->_get_tpl('one_var.html');
    $tpl->Assign("ONE","DELETE OK. <script>alert('C/N DELETED');window.opener.location.replace(window.opener.location);window.close();</script>");
    $this->tpl = $tpl;

  }/*}}}*/

}

// vim: sw=2 ts=2 foldmethod=marker cindent 
?>
