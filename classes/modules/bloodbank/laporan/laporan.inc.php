<?php


loadClass('navbar.teranavbar');
loadClass('dateparse');


class laporan extends bloodbank
{

	var $tpl = "";
	var $modname = "Blood Bank";
	var $pesan = "";

	function laporan(&$base,$submenu="")/*{{{*/
	{
    	if (!defined("BASE_LOADED")) die("Blood Bank: base class not loaded");

    //run parent's constructor
    	$this->modules();

    	if (method_exists($this,"sub_$submenu"))
    	{
      		$func = "sub_$submenu";
      		$this->$func($base);
    	}
    	else htmldie("Blood Bank: no submenu '$submenu' function");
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
    		else return $this->sub_view_flow($base);
	}/*}}}*/
	
	function sub_view_flow($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('module_flow.html');
    	$tpl->assign('IMG','images/modul_mcu.png');
		$this->tpl =& $tpl;
	}/*}}}*/

	function sub_laporan_pakai($base)/*{{{*/
	{
	
		$tpl = $base->_get_tpl('Lap_Pemakaian_Darah.html');
		
		if(empty($this->P))
		{
			$d = $d2 = date('d');	
			$m = $m2 = date('m');
			$y = $y2 = date('Y');
		}
		else
		{
			$d = $this->P['d'];		$d2 = $this->P['d2'];
			$m = $this->P['m'];		$m2 = $this->P['m2'];
			$y = $this->P['y'];		$y2 = $this->P['y2'];
		}
		
		$start = $y."-".$m."-".$d;
		$end = $y2."-".$m2."-".$d2;
		
		$dp = new dateparse;
		$tpl->assign(array(
			'D'		=> $dp->get_combo_option_date($d),
			'M'		=> $dp->get_combo_option_month_long($m),
			'Y'		=> $dp->get_combo_option_year($y,$y-2,$y+1),
			'MOD'	=> $this->get_var('mod'),
			'SID'	=> MYSID
					));
					
		$this->tpl=$tpl;
		
	}/*}}}*/


	function sub_bloodbank_menu_setup($base)/*{{{*/
	{
		
		$tpl = $base->_get_tpl("top_menu_blood_lpr.html");
		$tpl->defineDynamicBlock('lst');
		$mod = $this->get_var('mod');
		$K=$this->get_var('K');
		if($K!='') $mod='darah_masuk';
		
		
		$tpl->Assign(array('SUBMODULENAME' => ''));
		$menus = array(
        $base->getLang('Pemasukan Darah')=>'?mod=darah_masuk&cmd=darah_masuk&K=A&'.MYSID,
        $base->getLang('Pemakaian Darah Lengkap')=>'?mod=darah_masuk2&cmd=pakai_darah&'.MYSID,
		$base->getLang('Pemakaian Komponen Darah')=>'?mod=darah_masuk2&cmd=komp_darah&'.MYSID,  
			
			);
	
		$onclick = "popFullScreen(this.href);return false;";	
		
		
		foreach ($menus as $k=>$v)
		{
	    $tpl->assignDynamic('lst',array(
					'HREF'    => $v,
					'TITLE'    => $k,
					'VONCLICK' => $onclick,
					));
			
			$tpl->parseConcatDynamic('lst');
		}
    	
		$this->tpl =& $tpl;
		
	}/*}}}*/


	function sub_darah_masuk2($base)/*{{{*/
	{
		$d= new dateparse();
		$tpl=$base->_get_tpl('bloodbank_msk_drh.html');
		
		$tpl->assign(array(
			'DAYS'      => $d->get_combo_option_date(date("d")),
			'MONTHS'	=> $d->get_combo_option_month(date("m")),
			'YEARS'		=> $d->get_combo_option_year(date("y"),date('Y'),date('Y')+1),
			'DAYS2'		=> $d->get_combo_option_date(date("d")),
			'MONTHS2'	=> $d->get_combo_option_month(date("m")),
			'YEARS2'	=> $d->get_combo_option_year(date("y"),date('Y'),date('Y')+1),
				));	
			
		
		$this->tpl=$tpl;
		
	}/*}}}*/
	
	
	function sub_darah_masuk($base)/*{{{*/
	{
		//$base->db->debug=true;
		$tpl = $base->_get_tpl('lap_blood_msk.html');
		$d= new dateparse();	
		
		$tpl->assign(array(
			'DAYS'      => $d->get_combo_option_date(date("d")),
			'MONTHS'	=> $d->get_combo_option_month(date("m")),
			'YEARS'		=> $d->get_combo_option_year(date("y"),date('Y'),date('Y')+1),
			'DAYS2'		=> $d->get_combo_option_date(date("d")),
			'MONTHS2'	=> $d->get_combo_option_month(date("m")),
			'YEARS2'	=> $d->get_combo_option_year(date("y"),date('Y'),date('Y')+1),
				));	
			
    	$dl = $this->get_adv_list_form($base,$tpl);
    
    	if ($this->get_var('dolist') == '')
    	{
      		$tpl->defineDynamicBlock(array('list'));
      		$tpl->Assign('list','');
    	}
    	else
    	{		 
		
      		$tpl->Assign(array(
        		'TITLE_LIST_ORDER' => $base->getLang('List Hasil Pencarian Periode : '.$d->isodate2string($dl['start'])." &nbsp; - &nbsp; ".$d->isodate2string($dl['end'])),
      			));
		
			$tpl->defineDynamicBlock(array('row','row1','row2'));
		
			$tpl2=& $tpl->defineDynamicBlock('rowtgl');
			$tpl3=& $tpl2->defineDynamicBlock('row3');
		
			$gol=array("A ","B ","AB","O ","JML");
		
		
    		$sql="SELECT * FROM bb_paramgroup ORDER BY bbpgid";
    		$rs=$base->dbquery($sql);
   
    		$re=0;
    		$bb=array();
    		$i=1;
    		while(!$rs->EOF)
    		{
      			$sql2="SELECT * FROM bb_param WHERE bbpgid='{$rs->fields['bbpgid']}' order by bbpid";
      			$rs2=$base->dbquery($sql2);
                 
      			while(!$rs2->EOF)
      			{	
        			$tpl->assignDynamic('row1',array(
              			'VSEGAR' =>$rs2->fields['bb_name'],
              			));
        
        				$tpl->parseconcatDynamic('row1');
        			ksort($gol);
        			foreach($gol as $k=>$v)
        			{	
          				$tpl->assignDynamic('row2',array('VA' =>$v,));          
          				$tpl->parseconcatDynamic('row2');
          				$bb[$rs->fields['bbpgid']][$rs2->fields['bbpid']][$v]=$i;
          				$i++;
        			} 	
					
        				$re++;
			  			$rs2->MoveNext();
								
      			}	// End of $rs2
      
      			$tpl->assignDynamic('row',array(
            		'V_DARAH' =>$rs->fields['bbpg_name'],
            		'num' =>$re*5,
            			));      
     	 		
				$tpl->parseconcatDynamic('row');	
      			$rs->MoveNext();
      			$re=0;
			
    		} // End of $rs
			
    		$tgl=$this->get_adv_list_form($base,$tpl);
    		$sql="SELECT COUNT(b.bbodid) AS jml,c.bbpgid,c.bbpid,b.gol,DATE(a.order_date) AS order_date
      			  FROM bb_order a,bb_order_detail b,bb_param c
      			  WHERE a.bboid=b.bboid AND b.bbpid=c.bbpid AND a.bb_type='2' 
        		  AND DATE(a.order_date) BETWEEN '{$tgl['start']}' AND '{$tgl['end']}'
      			  GROUP BY c.bbpgid,c.bbpid,b.gol,DATE(a.order_date)";
    
			
    		$rs=$base->dbquery($sql);
    
    		$bbt=array();
    		while(!$rs->EOF)
    		{
      			$bbt[$rs->fields['order_date']][$rs->fields['bbpgid']][$rs->fields['bbpid']][$rs->fields['gol']]=$rs->fields['jml'];
      			$bbt[$rs->fields['order_date']][$rs->fields['bbpgid']][$rs->fields['bbpid']]['JML']+=$rs->fields['jml'];
      		
				$rs->MoveNext();
    		}
    
			$Tgl_Awal=substr($tgl['start'],7,2);
   			$Bln_Awal=substr($tgl['start'],5,1);
   			$Thn_Awal=substr($tgl['start'],0,4);
   
   			$Tgl_Akhir=substr($tgl['end'],7,2);
   			$Bln_Akhir=substr($tgl['end'],5,1);
   			$Thn_Akhir=substr($tgl['end'],0,4);
   
   			$Awal=mktime(0,0,0,$Bln_Awal,$Tgl_Awal,$Thn_Awal);
   			$Akhir=mktime(0,0,0,$Bln_Akhir,$Tgl_Akhir,$Thn_Akhir);
   
   			$Temp=intval(($Akhir-$Awal)/(60*60*24));
   
	  		for($a=0;$a<=$Temp;$a+=1)
	  		{
				$tomorrow1=date("d", mktime(0, 0, 0, $Bln_Awal, $Tgl_Awal, $Thn_Awal));
				$tomorrow2=date("m", mktime(0, 0, 0, $Bln_Awal, $Tgl_Awal, $Thn_Awal));
				$tomorrow3=date("Y", mktime(0, 0, 0, $Bln_Awal, $Tgl_Awal, $Thn_Awal));
			
				$o_date=date("Y-m-d", mktime(0, 0, 0, $Bln_Awal, $Tgl_Awal, $Thn_Awal));
			
				foreach($bb as $k=>$v)
				{
					foreach($v as $kk=>$vv)
					{
						foreach($vv as $kkk=>$vvv)
						{
							$tpl2->assignDynamic('row3',array(
								'V_GOL' => (empty($bbt[$o_date][$k][$kk][$kkk]))?'-':$bbt[$o_date][$k][$kk][$kkk],
									));
							$tpl2->parseconcatDynamic('row3');
						}
					}	
				}
		
					$tpl->assignDynamic('rowtgl',array(
		            	'V_TGL' =>$tomorrow1,
						'V_BLN' =>$tomorrow2,
						'V_THN' =>$tomorrow3,
              				));
        
        			$tpl->parseconcatDynamic('rowtgl');
					$tpl3->emptyParsedPage();
			
					$Tgl_Awal+=1;
	
	  		} // End Of for
	
		} // End Of IF
		
				$this->tpl=$tpl;
								
	}/*}}}*/


	function get_adv_list_form($base,&$tpl)/*{{{*/
  	{
    	$dp= new dateparse;
    	$d = $this->get_var('d',date('d'));
    	$m = $this->get_var('m',date('m'));
    	$y = $this->get_var('y',date('Y'));
    	$d2= $this->get_var('d2',date('d'));
    	$m2= $this->get_var('m2',date('m'));
    	$y2= $this->get_var('y2',date('Y'));

    	$tpl->Assign(array(
      		'DAYS'   => $dp->get_combo_option_date($d),
      		'MONTHS' => $dp->get_combo_option_month_long($m),
      		'YEARS'  => $dp->get_combo_option_year($y,date('Y')-5,date('Y')+1),
      		'DAYS2'  => $dp->get_combo_option_date($d2),
      		'MONTHS2'=> $dp->get_combo_option_month_long($m2),
      		'YEARS2' => $dp->get_combo_option_year($y2,date('Y')-5,date('Y')+1),
    			));

    	return array('start'=>"$y-$m-$d",'end'=>"$y2-$m2-$d2");
  	
	}/*}}}*/

	function sub_pakai_darah($base)/*{{{*/
	{
		//$base->db->debug=true;
		$tpl = $base->_get_tpl('Lap_Pemakaian_Darah.html');
		$d= new dateparse();	
		
		$tpl->assign(array(
			'DAYS'      => $d->get_combo_option_date(date("d")),
			'MONTHS'	=> $d->get_combo_option_month(date("m")),
			'YEARS'		=> $d->get_combo_option_year(date("y"),date('Y'),date('Y')+1),
			'DAYS2'		=> $d->get_combo_option_date(date("d")),
			'MONTHS2'	=> $d->get_combo_option_month(date("m")),
			'YEARS2'	=> $d->get_combo_option_year(date("y"),date('Y'),date('Y')+1),
				));	
			
    	$dl = $this->get_adv_list_form($base,$tpl);
		
		if ($this->get_var('dolist') == '')
    	{
      		$tpl->defineDynamicBlock(array('list'));
      		$tpl->Assign('list','');
    	}
    	else
    	{	
			$tpl->Assign(array(
        		'TITLE_LIST_ORDER' => $base->getLang('List Hasil Pencarian Periode : '.$d->isodate2string($dl['start'])." &nbsp; - &nbsp; ".$d->isodate2string($dl['end'])),
				
      			));
		$tpl->defineDynamicBlock('rowtgl');
		
			$sql="select DISTINCT A.tgl_ambil FROM bb_order_detail A where A.tgl_ambil>=date('{$dl['start']}') AND A.tgl_ambil<=date('{$dl['end']}')";
			$rs=$base->dbquery($sql);
			if($rs->EOF) 
				$tpl->assign('NONE','none');
			while(!$rs->EOF)
			{
				$Tgl=substr($rs->fields['tgl_ambil'],8,2);
				$Bln=substr($rs->fields['tgl_ambil'],5,2);
   				$Thn=substr($rs->fields['tgl_ambil'],0,4);
				
				// Gologan Darah
				$juma=0;
				$jumb=0;
				$jumab=0;
				$jumo=0;
				$JUMLAH=0;
				$JUMLAH2=0;
				
				// Ruangan
				$jumk=0;
				$jumbd=0;
				$juman=0;
				$jumdp=0;
				$jumln=0;
				$jumsta=0;
				
				// Rusak Kembali Ke UTDD
				$jumkw=0;
				$jumbcr=0;
				$jumkng=0;
				$jumvdrl=0;
				$jumhb=0;
				$jumhc=0;
				$jumhiv=0;
				$jumln2=0;
				
				// Jumlah Darah
				$sgr=0;
				$sgr2=0;
				$sgr3=0;
				
				$sql10="SELECT A.bbodid,A.bboid, A.gol,A.bbpid,A.alasan,A.status,A.tgl_ambil  FROM bb_order_detail A,bb_param B,bb_order C
						WHERE A.bbpid=B.bbpid AND B.bbpgid='1' AND A.tgl_ambil='{$rs->fields['tgl_ambil']}' 
						AND A.bboid=C.bboid  ORDER BY A.tgl_ambil";
				
				$rs10=$base->dbquery($sql10);
				
				
				// LOOPING SQL 10
				while(!$rs10->EOF)
				{
					$JUMLAH+=1;
					switch($rs10->fields['gol'])
					{
						case 'A ' : $juma+=1;
									break;
						case 'B ' :	$jumb+=1;
									break;
						case 'AB' :	$jumab+=1;
									break;
						case 'O ' : $jumo+=1;
									break;
					}
					
					switch($rs10->fields['alasan'])
					{
						case '1' :	$jumkw+=1;
									break;
						case '2' :	$jumbcr+=1;
									break;
						case '3' :  $jumkng+=1;
									break;
						case '4' :	$jumvdrl+=1;
									break;
						case '5' :  $jumhb+=1;
									break;
						case '6' :  $jumhc+=1;
									break;
						case '7' :  $jumhiv+=1;
									break;
						case '8' :	$jumln2+=1;
									break;
					}
				
					
				
						
					switch($rs10->fields['status'])
					{
						case '2' :$jumsta+=1;
								  break;
					}
					
				  $rs10->MoveNext();
				
				} // End OF $rs10
					
								
				$sql13="SELECT bboid FROM bb_order_detail A,bb_param B WHERE A.bbpid=B.bbpid AND B.bbpgid='1' 
						AND A.tgl_ambil='{$rs->fields['tgl_ambil']}' group BY A.bboid";		
				$rs13=$base->dbquery($sql13);
				
				while(!$rs13->EOF)
				{
					$JUMLAH2+=1;
					$rs13->MoveNext();
				}
				
				$sql15="SELECT A.bboid FROM bb_order A,bb_order_detail B WHERE A.bboid=B.bboid AND B.tgl_ambil='{$rs->fields['tgl_ambil']}' 
					    GROUP BY A.bboid";		
				
				$rs15=$base->dbquery($sql15);
				while(!$rs15->EOF)
				{
					$sql16="SELECT dr_bag from bb_order where bboid='{$rs15->fields['bboid']}'";
					$rs16=$base->dbquery($sql16);
					
					while(!$rs16->EOF)
					{
						switch($rs16->fields['dr_bag'])
						{
							case '1' : $jumk+=1;
									   break;
							case '2' : $jumbd+=1;
									   break;			  
							case '3' : $juman+=1;
									   break;
							case '4' : $jumdp+=1;
									   break;
							case '5' : $jumln+=1;
									   break;
						}
				
						$rs16->MoveNext();
					
					} // End Of $rs116 
					
						$rs15->MoveNext();
						
				} // End Of $rs5
				
				
				// ================================ MENCARI LAMA PENYIMPANAN ===========================//
				
				$sql18="SELECT A.bbpid FROM bb_param A,bb_order_detail B WHERE A.bbpid=B.bbpid AND tgl_ambil='{$rs->fields['tgl_ambil']}' 
				        AND A.bbpgid='1' ORDER BY B.bbpid";
				$rs18=$base->dbquery($sql18);
				while(!$rs18->EOF)
				{
				
					
					$sql19="SELECT bbpid from bb_param where bbpid='{$rs18->fields['bbpid']}'";
					$rs19=$base->dbquery($sql19);
					
					while(!$rs19->EOF)
					{
						switch($rs19->fields['bbpid'])
						{
							case '33' : $sgr+=1;
									    break;
							case '34' : $sgr2+=1;
									    break;			  
							case '39' : $sgr3+=1;
									    break;
						}
				
						$rs19->MoveNext();
					
					} // End Of $rs116 
					
						$rs18->MoveNext();		
						
				 } // End of $rs18
					
						// 'D1'	=>$Selisih_hr,
				
						$Hari_Ini = mktime(0,0,0,date("m"),date("d"),date("Y"));
						$Hari_Cetak= mktime(0,0,0,"$Bln","$Tgl","$Thn"); 
						$Selisih_hr=intval(($Hari_Ini-$Hari_Cetak)/(60*60*24));
						
						$tpl->assignDynamic('rowtgl',array(
							'T'		=>$Tgl,
							'BL'	=>$Bln,
							'TH'	=>$Thn,
							'J_Mnt' =>$JUMLAH, 
							'Ber'	=>(empty ($jumsta))?'-':$jumsta,
							'A'  	=>(empty ($juma))?'-':$juma,
							'B'	 	=>(empty ($jumb))?'-':$jumb,
							'AB' 	=>(empty ($jumab))?'-':$jumab,
							'O'  	=>(empty ($jumo))?'-':$jumo,
							'J_P'	=>$JUMLAH2,
							'Bdn'	=>(empty ($jumk))?'-':$jumk,
							'Bdh'	=>(empty ($jumbd))?'-':$jumbd,
							'Ank'	=>(empty ($juman))?'-':$juman,
							'PD'	=>(empty ($jumdp))?'-':$jumdp,
							'Ln1'	=>(empty ($jumln))?'-':$jumln,
							'D1'	=>(empty ($sgr))?'-':$sgr,
							'D2'	=>(empty ($sgr2))?'-':$sgr2,
							'D3'	=>(empty ($sgr3))?'-':$sgr3,
							'KWR'	=>(empty ($jumkw))?'-':$jumkw,
							'Bcr'	=>(empty ($jumbcr))?'-':$jumbcr,
							'Kng'	=>(empty ($jumkng))?'-':$jumkng,
							'Vdr'	=>(empty ($jumvdrl))?'-':$jumvdrl,
							'Hb'	=>(empty ($jumhb))?'-':$jumhb,
							'Hcv'	=>(empty ($jumhc))?'-':$jumhc,
							'Hiv'	=>(empty ($jumhiv))?'-':$jumhiv,
							'Ln2'	=>(empty ($jumln2))?'-':$jumln2,
							'Poli'	=>'-',
							'Wh'	=>'-',
							'Ko'	=>'-',
						));
					
						$tpl->parseconcatDynamic('rowtgl');	
					
				$rs->MoveNext();

			} // End Of $rs
		
		} // End Of If
		
		
			$this->tpl=$tpl;
	
	
	}/*}}}*/

	function sub_komp_darah($base)/*{{{*/
	{
		$tpl=$base->_get_tpl('Lap_Komponen_Darah.html');
		$d=new dateparse();
		
		$tpl->assign(array(
			'DAYS'		=>$d->get_combo_option_date(date("d")),
			'MONTHS'	=>$d->get_combo_option_month(date("m")),
			'YEARS'		=>$d->get_combo_option_year(date("y"),date('Y'),date('Y')+1),
			'DAYS2'		=>$d->get_combo_option_date(date("d")),
			'MONTHS2'	=>$d->get_combo_option_month(date("m")),
			'YEARS2'	=>$d->get_combo_option_year(date("y"),date('Y'),date('Y')+1),
				));
				
		$dl=$this->get_adv_list_form($base,$tpl);
		
		
		$this->tpl=$tpl;
			
	}/*}}}*/
}


?>
