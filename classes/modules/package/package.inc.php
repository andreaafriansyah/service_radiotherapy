<?php
/**
 * @author YADHI LHO! <yadhilho@gmail.com>
 *  09-2007
 * 
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');


class package extends modules
{
	var $tpl = "";
	var $modname = "Package";
	var $pesan = "";
	
	var $HCID = "0"; //menggunakan kelas 0 atau outpatient
	var $TTID = "1"; //tarif dokter menggunakan tarif 1 (standar) 
	var $FGID = "1"; //fgid jugan mengunakan yang 1
	
	
	//parameter 'base' is a caller class that extends base class
    function package(&$base,$submenu="")/*{{{*/
	{
    if (!defined("BASE_LOADED")) die("Package: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("Package: no submenu '$submenu' function");
    return $this;
	}/*}}}*/

	function sub_controller($base)/*{{{*/
  	{
    		$submenu = $this->get_var('cmd');
    		if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu))){
	      		$func = "sub_$submenu";
	      		$this->$func($base);
    		}
    		else return $this->sub_list_paket($base);
	}/*}}}*/
	
	
	//tampilkan picture modul master
	function sub_view_flow($base)/*{{{*/
	{
		$tpl = $base->_get_tpl('module_flow.html');
    		$tpl->assign('IMG','images/masterdata_flow.png');
		$this->tpl =& $tpl;
	}/*}}}*/


	
	//menampilkan sub menu nya
	function sub_menu_package_setup($base)/*{{{*/
  {
		$tpl = $base->_get_tpl("top_menu_sub.html");
		$tpl->defineDynamicBlock('lst');
		$tpl->Assign(array('SUBMODULENAME' => $base->getLang('Setup Paket') ));
		$menus = array(
			$base->getLang('Daftar Paket') => '?mod=package&cmd=list_paket&' . MYSID,
			$base->getLang('Tambah Paket') => '?mod=package&cmd=add_paket&' . MYSID,
			$base->getLang('Referensi PAKET') 	 => '?mod=package&cmd=paket_list&' . MYSID,
		);

		foreach ($menus as $k=>$v)
		{
			$tpl->assignDynamic('lst',array(
                    'AHREF' => $v,
                    'TITLE' => $k
                )
             );
			$tpl->parseConcatDynamic('lst');
		}
		//$this->tpl =& $tpl;
	}/*}}}*/
	
	//tampilkan form untuk menambah paket nya
  function sub_add_paket($base)/*{{{*/
  {     		

			if( $this->get_var('ptiid')=="" )
			{
    		$tpl = $base->_get_tpl("package_form.html");    	
    		$tpl ->defineDynamicBlock('row');
	    	$tpl ->defineDynamicBlock('row1');
	    	$tpl ->defineDynamicBlock('row2');
    	}
    	else
			{
				//jika edit maka hanya tampilkan data kode dan namanya saja
    		$tpl = $base->_get_tpl("package_form_edit_name.html");
    	}
		
			//parsing nilainya ke file html
    	$tpl->assign(array(
        'SID'=>MYSID,
				'Paket'=>$base->getLang('Paket Umum'),
				'Modul_Package'=>$base->getLang('modul-modul paket'),
				'Nama'=>$base->getLang('nama'),
				'Tarif_Dasar'=>$base->getLang('tarif dasar'),
				'Harga'=>$base->getLang('harga'),
				'Jumlah'=>$base->getLang('banyaknya'),
				'Simpan'=>$base->getLang('simpan'),
				'Tutup'=>$base->getLang('tutup'),
				'Nama_Paket'=>$base->getLang('Nama Paket'),
				'Kode_Paket'=>$base->getLang('Kode Paket'),
			));
    
    	
			//jika mode edit tampilkan code dan nama nya
    	if($this->get_var('edit')=='1')
			{
    		$ptiid = $this->get_var('ptiid');
    		$sql="SELECT tdkcode, tdkname FROM poly_tdk_list WHERE ptsid = 90 AND ptiid = ".$ptiid;
    		$rs_name = $base->dbQuery($sql);    		
    	}
			
    	$tpl->assign('package_code',$rs_name->fields['tdkcode']);
    	$tpl->assign('package_name',$rs_name->fields['tdkname']);
    	    	
    	$sql="SELECT d.name_short||':'||b.tdkname,d.name_short, b.tdkname,b.ptiid
						FROM poly_tdk_list b,poly_tdk_sub c,department d
						WHERE b.ptsid=c.ptsid AND c.did=d.did AND d.did <> 0
						ORDER BY d.did";

			$BPHID_SEL = " AND (bphid = 1 OR bphid = 2 OR bphid = 3 OR bphid = 4 OR bphid = 5 OR bphid = 7 OR bphid = 29) ";
			
			//tampilkan seluruh bphid nya
			$sql = "SELECT bphid, hdrname FROM bill_patient_header WHERE 1=1 {$BPHID_SEL} order by bphid";
    	$rs=$base->dbquery($sql);

			//index
    	$i=1; 
			
			//nilai dari harga total package-nya
    	$vsubtot = 0;
			
			/*digunakan sebagai penampung pendifinisan variable array (yang nanti isi dari var_r adalah var 
				var r1= new Array(); 
				var r2= new Array(); 
				var r3= new Array();  ... dst */
			$var_r = "";
			
			$list_row = "";
			
			//digunakan untuk mengetahui berap ajumlah MAXROW-nya untuk digunakan pada javascript 
			//pada file package_form.html function tarif()
			$maxrow = $rs->rowCount();
			
    	while(!$rs->EOF)
			{		
				if($this->get_var('edit')<>'1')
				{
				
						$tpl->assignDynamic('row1','DATA',"");
						$tpl->assignDynamic('row2','DATA2',"");
						$vsubtot = 0;
						$bphid = $rs->fields['bphid'];
	
						//pendefinisan apa yang dilakukan jika mengklik check boxnya
						//untuk bphid 5 atau 3 maka tampilkan lebih lebar form windownya, karena menampilkan lebih banyak data
						if ($bphid == 5 || $bphid == 3)
						{
							$head_detail = '<table width="25%"><tbody><tr><td>Cost Dr </td><td>Cost Other</td><td>Cost Jo</td><td>Sales Rs</td></tr></tbody></table>';
							$von="if(MWJ_findObj('bphid[".$rs->fields['bphid']."]',0).checked)NewWindow('?mod=package_popup&cmd=package_detail_list_page&bphid=".$rs->fields['bphid']."&".MYSID."', 
															'mcu_rad','900', '550', 'yes');else del_param_rad($bphid);";
						}
						else
						{
							$head_detail = '';
							$von="if(MWJ_findObj('bphid[".$rs->fields['bphid']."]',0).checked)NewWindow('?mod=package_popup&cmd=package_detail_list_page&bphid=".$rs->fields['bphid']."&".MYSID."', 
									'mcu_rad','700', '550', 'yes');else del_param_rad($bphid);";
						}

						//set nilai defaultnya
						$ket='';
						$hrg='<div> &nbsp;</div>';
						$qty='<div> &nbsp;</div>';
						$dis='';
						
						//tambahkan check box pada masing 2 bphid
						$chk="<input type=\"checkbox\" name=\"bphid[$bphid]\" value='".$bphid."' onClick=\"$von\" >";
						
						//pendefinisian untuk setiap baris bphid-nya
						$tpl->assignDynamic('row',array(
										'VIN'	=>$bphid,
										//'VMID'	=>$rs->fields['bphid'],
										'VNM'	=>$rs->fields['hdrname'],
										'CHECK'	=>$chk,
										'VTRF'	=>$this->format_money($base,$rs->fields['tarif']),
										'VHRG'	=>$hrg,
										'HEAD_DETAIL' => $head_detail,
										'VQTY'	=>$qty,
										'VON'	=>$von,
										'VDIS'	=>$dis,
										'vsubtot'	=>	$vsubtot,						    		            	
						));
						
						//parsing ke row
						$tpl->parseConcatDynamic('row');
						
						//kumpulkan nama2 variable array-nya berdasarkan jummlahnya bphid
						$var_r 		.= "var r".$bphid."= new Array(); \n" ;
						
						if ($list_row  == "")
						{
								$list_row =  $bphid ;
						}
						else
								$list_row .= ", $bphid " ;
						
				
				}			 // end else
		
		 		$i++;
     		$rs->moveNext();      		
    	}	//end while
		
	$tpl->assign(array(
		'vsubtot'	=> 	$vsubtot,
		'vtipe'		=>	$this->get_var('edit'),
		'ptiid'		=>	$ptiid, 
		'VAR_R' 	=>	$var_r, //kumpulan nama variable array di parsing disini
		'MAX_ROW'	=>	$maxrow,
		'LIST_ROW'	=>	$list_row  , 
	));
    	
    	$this->tpl =& $tpl;
  }/*}}}*/

	function sub_act_paket($base)/*{{{*/
	{								
			$date=array();
			$ptiid=$this->get_var('ptiid');				
			$data['tdkcode']=$this->get_var('tdkcode');
			$data['tdkname']=$this->get_var('tdkname');
			
			//set data buat pencatatan audit trail
			$skr = date('Y-m-d');
		
		
			//jika terdapat perintah hapus maka tandai data ini
			$del=$this->get_var('del');	    
			//del update is_active
			if($del=='yes'){ 
					$ptiid=$this->get_var('ptiid');
					$sql="UPDATE poly_tdk_list SET is_active=FALSE,modify_id='{$_SESSION['userdata']->pid}' WHERE ptiid='{$ptiid}'";
					$base->dbquery($sql);
					return $this->sub_list_paket($base);	      		
			}	    		    	
			
			$base->kcfg['soft_error'] = true;
			$base->db->beginTrans();
			
		
			//debug mode $base->db->debug = true;

			$sqli = array();
			$data['modify_id']=$_SESSION['userdata']->pid;
			$data['modify_time']=$skr;


			//menggenerate sql untuk memasukkan data untuk paket ke table poly_tdk_list dengan ptsid = 90 (group paket umum) 
			if ($ptiid  == '')
			{
					$data['create_id']=$_SESSION['userdata']->pid;
					$data['create_time']=$skr;
					
					$data['is_active']='t';
					
					//generate nomor id yang baru
					$data['ptiid']			=	$base->dbGetOne("SELECT nextval('poly_tdk_list_ptiid_seq')");    
					
					//ptsid = 90 yang artinya adalah paket
					$data['ptsid'] 			= 90;
					
					//abaikan nilai  gmtid , is_req_doctor, is_jasa_dokter  dan nilai2 share-nya
	
					//ambil nilai ptiid yang baru 
					$new_ptiid 					= $data['ptiid'];
					
					$sql="SELECT * FROM poly_tdk_list WHERE 1=2";
					$rs=$base->dbquery($sql);
				
					//create query untuk insert
					$sql = $base->db->getInsertSQL($rs,$data);
					if ($sql!='') 
							$sqli[] = $sql;

					
					//reset dulu array bphid
					reset($this->P['bphid']);
					
					//ambil nilai ptiid dari $new_ptiid
					$data['ptiid']=$new_ptiid;
					
					//ambil nilai bphid-nya
					$data_bphid=$this->P['bphid'];
	
					//buka query untuk digunakan dalam getInsertSQL
					$sql1="SELECT * FROM poly_tdk_cost WHERE 1=2";
					$rs1=$base->dbquery($sql1);
								
				
					//insert untuk setiap bphid (masih dalam looping pencarian item2 data yang terpilih dalam suatu bphid
					//cari data yang sudah dipilih dan ada nilainya.
					foreach($data_bphid as $k_bphid=>$v_bphid)
					{

						//masukan data tersebut ke poly tdk cost
						
						//baca data bphid-nya
						if ($v_bphid[0] > 0)
						{		
							
								$data['ptcid']=$ptcid;

								//set nilai bphid 
								$data['bphid']=$k_bphid;

								//qty otomatis diisi 1 oleh database (default value jadi ga perlu di define ulang 
								
								//set hcid, fgid dan ttid bernilai null semua								
								$data['hcid']=null;
								$data['ttid']=null;
								$data['fgid']=null;
								
								$rad_name = 'rad'.$k_bphid;
								$tar_name = 'tar_rad'.$k_bphid;
								
								ksort($this->P[$rad_name ]);
								
								//ambil data array of $rad_name dan data array of $tar_name
								$data_rad=$this->P[$rad_name];
								$tar_rad=$this->get_var($tar_name);   //print_r($tar_rad);
			
								//buat query insert data ke poly_tdk_cost, berdasarkan tiap bphid yang sama-nya
								foreach($data_rad as $k=>$v)
								{
										
										//print "<br />  \$data_rad[$k] => $v[0]  : $v[1]  : $v[2] : $v[3] : $v[4] : $v[5] : $v[6].\n";
	
										//dapatkan nilai bill_id dari rad[][]
										$data['bill_id']=$v[0];
										
										//set nilai  cost_dr, cost_other, cost_jp, dan sales_rs
										$data['cost_dr'] 		= 0;
										$data['cost_other'] = 0;
										$data['cost_jp'] 		= 0;
										$data['sales_rs'] 	= 0;
	
										//masukkan nilai quantity
										$data['qty'] 		= $v[3];
												
										if ($k_bphid == 5 || $k_bphid == 3)
										{
												//khusus untuk radiologi dan tindakan medis masuk sini

												//masukkan nilai hcid, fgid atau ttid 					
												$data['hcid']=$this->HCID;
												$data['ttid']=$this->TTID;
												$data['fgid']=$this->FGID;
								
												//masukkan nilai cost_dr, cost_other, cost_jp, dan sales_rs
												$data['cost_dr'] 		= $v[4];
												$data['cost_other'] = $v[5];
												$data['cost_jp'] 		= $v[6];
												$data['sales_rs'] 	= $v[7];

												//masukkan nilai tarif_total  ke poly_tdk_cost
												$data['tarif_tdk'] 	=  $v[4] + $v[5] + $v[6] + $v[7];
										}
										else
										{
												//registrasi, alat, lab dan obat masuk sini
		
												//masukkan nilai tarif_total  ke poly_tdk_cost
												$data['tarif_tdk']=$tar_rad[$k];
												
												$data['sales_rs']=$tar_rad[$k];
										}
										
	
										//buatkan querynya untuk masing2 item
										$sql = $base->db->getInsertSQL($rs1,$data);
										$sqli[] = $sql;
										
								}
						}			
					}
				//print_r('<br />Total ' . $this->get_var('total') . '<br /> ' . 'subtot ' . $this->get_var('subtot') . '<br /><br /><br />');
			}
			else
			{
				//update data kode dan namanya saja untuk poly_tdk_list
				$sql="UPDATE poly_tdk_list SET tdkcode='".$data['tdkcode']."', tdkname='".$data['tdkname']."' WHERE ptiid=$ptiid";
				$sqli[] = $sql;				
			}

			   
			$ok = true;
			$base->db->begintrans();
	
			foreach ($sqli as $i => $v)
			{
				//jalan seluruh query 			
				$ok = $base->dbQuery($v);
				//print_r($v. '<br /> ' );
				if (!$ok) break;
			}
			
			if (!$ok)
			{
					$errmsg = $base->db->errorMsg();
					$tpl = $base->getMessagePage($base->getLang('Error: ').$errmsg);
					$base->db->rollbackTrans();
			}
			else
			{
					$base->db->commitTrans();
			}
	    
			$base->kcfg['soft_error'] = false;  	 
			
			$this->redirect('?mod=package&cmd=list&'.MYSID, 'Package succesfully saved');

			//dibawah debug mode, tidak akan di lalui jika perintah redirect diatas tidak di comment
			die("<script language=\"javascript\">window.opener.location.reload();window.close();</script>");

  }/*}}}*/



	function sub_package_detail_list_page($base)/*{{{*/
 	{

			$tpl2 = $base->_get_tpl('package_detail_list.html');
			$tpl2->defineDynamicBlock('row');
			$bphid	= $this->get_var('bphid');
			
			//$base->db->debug = true;
			
			$sql = "SELECT hdrname, txtfldname, fldname, sql_stdprice FROM bill_patient_header WHERE bphid = ". $bphid  ;
			$rsbph = $base->dbquery($sql);
			$tpl2->Assign('TITLE', $rsbph->fields['hdrname']);
			$tpl2->Assign('VTUTUP', $base->getlang('Tutup'));
			

			//lab test group
			$sql = "SELECT rsid,jenis_periksa,stdprice,is_reserve FROM radiologi_setup ORDER BY jenis_periksa";

			//query untuk mengambil data-data pada bpdhid yang sudah dipilih
			if($bphid == 3)
			{
					$sql = "SELECT tdkname, ptiid FROM poly_tdk_list WHERE ptsid <> 90";
			}
			else
			{
					$sql = $rsbph->fields['txtfldname'];
			}
			
			
		 

			$rs = $base->dbquery($sql);
			//print_r($sql);
			//jika datanya kosong maka tanmpilkan data yang kosong
			if ($rsbph->fields['txtfldname'] == '' || $rsbph->EOF || $rs->EOF){	  	
					$tpl2->Assign('row','<br /> ' . $base->getLang('Belum Ada Data') );
					$this->tpl = $tpl2;
					return;
			}	
	
			$tpl3 = $base->_get_tpl('package_group.html');
	  	$tpl3->defineDynamicBlock('row');
			$maxelement=0;
    	while (!$rs->EOF)
			{	
				
				
				//set 0 untuk data yang tidak memerlukan detail dibawah
				$cost_dr = 0;
				$cost_other = 0;
				$cost_jp = 0;
				$sales_rs = 0;
				
				//jika tindakan medis 
				if ($bphid == 5 || $bphid == 3)
				{
		        
						$tpl3->assign('PRICE_DETAIL','
								<td align="left" bgcolor="#E5E5F5" class="garis"><strong>&nbsp;Cost Dr</strong></td>
								<td align="left" bgcolor="#E5E5F5" class="garis"><strong>&nbsp;Cost other</strong></td>
								<td align="left" bgcolor="#E5E5F5" class="garis"><strong>&nbsp;Cost Jp</strong></td>
								<td align="left" bgcolor="#E5E5F5" class="garis"><strong>&nbsp;Sales Rs</strong></td>
						');
						
						if ($bphid == 5)						
						//ptt.cost_dr + ptt.cost_other + ptt.cost_jp + ptt.sales_rs
						{
			        $sqlharga = sprintf($rsbph->fields['sql_stdprice'],  $this->HCID , $rs->fields(1),$this->FGID );
							$sql_detail =
											"SELECT cost_dr,cost_other,cost_jp,sales_rs, tarif_khusus FROM radiologi_tarif
  									  WHERE hcid=".$this->HCID." AND fgid=".$this->FGID." AND rsid=  ". $rs->fields(1);
						}
						elseif($bphid == 3)						
						//ptt.cost_dr + ptt.cost_other + ptt.cost_jp + ptt.sales_rs
						{
							$sql1 = "select get_item_price(3, %s , %s, %s, %s)";
							$sqlharga = sprintf($sql1, $rs->fields(1), $this->HCID , $this->TTID , $this->FGID );
							$sql_detail = "    
											SELECT cost_dr,cost_other,cost_jp,sales_rs FROM poly_tdk_tarif ptt
											WHERE ptt.ptiid = ". $rs->fields(1)."  AND
											ptt.hcid  = ".$this->HCID." AND ptt.ttid  = ".$this->TTID." AND ptt.fgid  = ".$this->FGID;
						}
						
						$rs_detail 	= $base->dbquery($sql_detail);
						
							//die($sql_detail);
						$cost_dr 		= $rs_detail->fields(0) == '' ? 0 : $rs_detail->fields(0);
						$cost_other = $rs_detail->fields(1) == '' ? 0 : $rs_detail->fields(1);
						$cost_jp 		= $rs_detail->fields(2) == '' ? 0 : $rs_detail->fields(2);
						$sales_rs 	= $rs_detail->fields(3) == '' ? 0 : $rs_detail->fields(3);
					//	die('cost_dr' . $cost_dr . ', cost_other  ' . $cost_other . ', cost_jp  ' . $cost_jp. ' , sales_rs ' . $sales_rs  );

				}
				elseif($bphid == 4 )
				{

		        $sqlharga = sprintf($rsbph->fields['sql_stdprice'],  $this->HCID , $rs->fields(1), $this->FGID );
						$tpl3->assign('PRICE_DETAIL','');


				}
				else
				{

	        $sqlharga = sprintf($rsbph->fields['sql_stdprice'], $rs->fields(1));
					$tpl3->assign('PRICE_DETAIL','');
				}
				//print_r($sqlharga);		

				$price = 0;
				if ($sql <> "")
				{
					$rsprice 	= $base->dbquery($sqlharga);
					$price 		= $rsprice->fields(0);
				}
				
				
				$bgcolor="#F5F5F5";
		  	$tpl3->assign('GROUP',$base->getLang('nama item'));
		  	$tpl3->assign('PRICE',$base->getLang('harga item'));
				$tpl3->assignDynamic('row',array(
						'RADIO'		=>	$rs->fields(0),
						'DISABLE' =>	$disable,
						'RSID' 		=> 	$rs->fields(1),// $rs->fields['ptiid'],
						'VHRG'		=>	$price,// $rs->fields['stdprice']
						'VHRG1'		=>	$cost_dr,
						'VHRG2'		=>	$cost_other,
						'VHRG3'		=>	$cost_jp,
						'VHRG4'		=>	$sales_rs,
						'HARGA_DETAIL'	=>	($bphid <> 5 && $bphid <> 3) ? '' : 
										'<td align="left" bgcolor="{BGCOLOR}" class="linebuttom_grey" >'.  $this->format_money($base,$cost_dr).' </td>' .
										'<td align="left" bgcolor="{BGCOLOR}" class="linebuttom_grey" >'.  $this->format_money($base,$cost_other).' </td>' .
										'<td align="left" bgcolor="{BGCOLOR}" class="linebuttom_grey" >'.  $this->format_money($base,$cost_jp).' </td>'.
										'<td align="left" bgcolor="{BGCOLOR}" class="linebuttom_grey" >'.  $this->format_money($base,$sales_rs).' </td>',
						'head_id'		=> 	$bphid,
						'bphid' 	=>  'bphid['. $bphid .']',
						'HARGA'		=> 	$price <> '' ? '<td align="left" bgcolor="{BGCOLOR}" class="linebuttom_grey" >'.  $this->format_money($base,$price).' </td>' : 0 ,
						'BGCOLOR' => 	$bgcolor,
					));
      	$tpl3->parseConcatDynamic('row');
	    	$rs->moveNext();
				$maxelement++;
    	}

			$tpl2->assign('MAXELEMENT',$maxelement);
			$tpl2->assignDynamic('row','P',$tpl3->parsedPage());    
			$this->tpl =& $tpl2;
  }/*}}}*/


	 function sub_list_paket($base)/*{{{*/
  {

    loadclass('modules.autogen');
    $tpl = $base->_get_tpl('one_var.html');
	$search	= $this->get_var('_searchkey');
	
	$OWHERE = " where tdkname like '%$search%'" ;
		
		//add query nyua		
		$urladd = "<a href=\"index.php?mod=package&cmd=list_paket_detail";
		//$sql = "select ('{$urladd}' || '&ptiid=' || ptiid || '\">'|| tdkcode) as tdkcode , ('{$urladd}' || '&ptiid=' || ptiid || '\">'|| tdkname) as tdkname,format_money(item_price),format_money(package_price),ptiid from v_package_listing WHERE 1=1 {OWHERE} " ;
		
		$sql = "select ('{$urladd}' || '&ptiid=' || ptiid || '\">'|| tdkcode) as tdkcode , ('{$urladd}' || '&ptiid=' || ptiid || '\">'|| tdkname) as tdkname,format_money(item_price),format_money(package_price),ptiid from v_package_listing $OWHERE " ;
		
	//echo $sql;
	  //hack: set global values for autogen
    $ag = new autogen($base,'dummy');
    $ag->sub_preprocess($base,'package_listing','list');
	 	//tambah header
		$ag->modval['list']['title']  = 'PACKAGE LISTING SUMMARY';
    //hack: replace sql from us
    $ag->modval['list']['sql'] = $sql;

    $ag->modval['list']['edit_url'] = "?mod=package&cmd=add_paket&edit=1";
    $ag->modval['list']['del_url']	= "?mod=package&cmd=act_paket&del=".'yes';
    $ag->modval['list']['export_xls'] = '';
		if (!$xls)
   	 $ag->modval['list']['search_fields'] = 'f[tdkname]=Package Description';
		
		
		$ag->do_list($base);
		$tpl->assign('ONE',$ag->tpl,'template');$tpl->parseConcat();

   $tpl->assign('ONE',"<br />
				<div><input type='button' name='add_package' value='Add Package' class='buttons' onclick=\"window.location.href='index.php?mod=package&cmd=add_paket&".MYSID."'\"></div>");$tpl->parseConcat();


    $this->tpl = $tpl;
  }/*}}}*/
	
	//--------------------------------------------
	
	
		 
	 function sub_list_paket_detail($base)/*{{{*/
  {
    loadclass('modules.autogen');
    $tpl = $base->_get_tpl('one_var.html');

    $key = strtolower($this->get_var('ptiid'));
		//tampilkan table untuk masternya
		$sql = "select '<b>' ||  tdkcode || '</b>', tdkname,format_money(item_price), '<b>' ||  format_money(package_price) || '</b>',ptiid from v_package_listing WHERE 1=1 {OWHERE} AND ptiid = ".  $key;

		//hack: set global values for autogen
    $ag = new autogen($base,'dummy');
    $ag->sub_preprocess($base,'package_listing','list');
    //hack: replace sql from us
    $ag->modval['list']['sql'] = $sql;
		$ag->modval['list']['search_fields'] = '';

	 	//tambah header
    $ag->modval['list']['title'] = "PACKAGE LISTING DETAIL";

		$ag->do_list($base);
    $tpl->assign('ONE',$ag->tpl,'template');$tpl->parseConcat();
		$tpl->assign('ONE','<br /> ');
		$tpl->parseConcat();

		
		//ini tampilkan table untuk detailnya
		$sql = "select item_code, item_name,format_money(item_price), qty, format_money(package_price) from v_package_listing_detail WHERE true {OWHERE} AND ptiid = ".  $key;
	//	$sql .= " ORDER by item_code";

    //hack: set global values for autogen
    $ag = new autogen($base,'dummy');
    $ag->sub_preprocess($base,'package_listing_detail','list');
    //hack: replace sql from us
    $ag->modval['list']['sql'] = $sql;
    $ag->do_list($base);

    $tpl->assign('ONE',$ag->tpl,'template');$tpl->parseConcat();

	   $tpl->assign('ONE','<br />
				<div><input name="back" type="button" class="buttons" value="Back" onClick="window.history.back();" ></div>');$tpl->parseConcat();
	 	
    $this->tpl = $tpl;
  }/*}}}*/
	
	//nirwan version
	function sub_paket_list($base)/*{{{*/
  	{	
  		$tpl = $base->_get_tpl("paket_list.html");  		
  		$tpl->defineDynamicBlock('row');	    	
  		 $this->info_rs($base, $tpl); 		 
	    //$base->db->debug = true;
	    
	   
	   $fungsi_add=	'<image src="images/icon/add.png" border="0" title="Add Package" onclick="NewWindow(/?mod=package&cmd=paket_list&'.MYSID.',/Print_Invoice_Company_Bill/,600,800,/yes/);">';    
	    
	   $tpl->assign(array(
			'SID'   			=> MYSID
		
			));
	    
	    
	    $sql = "select a.paket_name,a.description,a.paket_id
							from paket_list a where a.is_delete='f'";									
					
	    $class=="odd";
	    
	    $rec = $base->dbquery($sql);
	    
	    if (!$rec->EOF) 
	    {
				while(!$rec->EOF)
				{		  
				  
				  //$fungsi = '<img src="images/icon/detail.png" border=0 align="absmiddle" onclick="window.location.replace(\?mod=package&cmd=display_paket_detail&paket_id='.$rec->fields['paket_id'].'&'.MYSID.'\)">';
				  $fungsi_open = '<a href="?mod=package&cmd=display_paket_detail&paket_id='.$rec->fields['paket_id'].'&'.MYSID.'"><image src="images/icon/open.png" border="0" title="Edit Detail"></a>';
				  $fungsi_delete = '<a href="?mod=package&cmd=paket_delete&paket_id='.$rec->fields['paket_id'].'&'.MYSID.'" onclick = "if (! confirm(/Are you sure deleting package ->'.$rec->fields['paket_name'] .'/)) return false;" ><image src="images/icon/del.png" border="0" title="Delete Package"></a>';
				  
				  $tpl->assignDynamic('row',array(
			    				'PAKET' 			=> $rec->fields['paket_name'],
			    				'VPAKET_ID' 	=> $rec->fields['paket_id'],
			    				'DESKRIPSI' 	=> $rec->fields['description'],
			    				'OPEN_DETAIL'	=> $fungsi_open,    			
			    				'DELETE'			=> $fungsi_delete,  
			    				'CLASS' 			=> $class,
			    				'SID'   			=> MYSID
			    			));			    			
			    			
			    if($class=="odd")
		    		$class = "even";
		    	elseif($class=="even")
		    		$class = "odd";	
	    		
	    		$tpl->parseConcatDynamic('row');	  				    				    	
		      
		      $rec->moveNext();
		      $no++;		
		     }			    
		  } 
	    
	   $this->tpl = $tpl;	
  
	}/*}}}*/
  
  //-------------------------------
	 
	//------------------------------
	
	function sub_display_paket_detail($base)/*{{{*/
  	{
  		//$base->db->debug = true;
  		$tpl = $base->_get_tpl('paket_detail.html');
  		$this->info_rs($base, $tpl);
  		$paket_id=$this->get_var('paket_id');
  		$nama_paket = $base->dbGetOne("SELECT paket_name FROM paket_list WHERE paket_id=".$paket_id);
  		  		
  		$tpl->assign(array(
  			'SID' => MYSID,
  			'NAMA_PAKET' => $nama_paket,
  		));
  		
  		$tpl->assign('PAKET_OBAT', $this->sub_paket_obat($base,$paket_id), 'template');          	
  		$tpl->assign('PAKET_LAB', $this->sub_paket_lab($base,$paket_id), 'template');          	
            	
	    $this->tpl = $tpl;	    		
	}/*}}}*/
	
	//--------------------------------
	
	function sub_paket_obat($base, $paket_id='')/*{{{*/
  	{	
  		$tpl = $base->_get_tpl("paket_detail_obat.html");  		
  		$tpl->defineDynamicBlock('row');	    	
  		
  		 
	    //$base->db->debug = true;
	    
	    if($paket_id!="")
	    {			
				
				$tpl->assign(array(
  				'SID' => MYSID,
  				'VPAKET_ID' 	=> $paket_id,
  			
  			));
				
				$sql = "select b.kode_brg,b.nama_brg,a.qty
								from paket_detail_pharmacy a, mst_barang b
								where a.kode_brg = b.kode_brg and a.paket_id = $paket_id";									
			}
		
	    $class=="odd";
	    
	    $rec = $base->dbquery($sql);
	    
	    if (!$rec->EOF) 
	    {
				while(!$rec->EOF)
				{		  
				  
				  $fungsi_delete = '<a href="?mod=package&cmd=paket_delete_detail&jenis=/drugs/&paket_id='.$paket_id.'&detail_id='.$rec->fields['kode_brg'].'&'.MYSID.'" onclick = "if (! confirm(/Are you sure deleting this pharmacy ->'.$rec->fields['nama_brg'] .'/)) return false;" ><image src="images/icon/del.png" border="0" title="Delete Pharmacy"></a>';
				  
				  $tpl->assignDynamic('row',array(
			    				'KODE' 			=> $rec->fields['kode_brg'],
			    				'NAMA' 			=> $rec->fields['nama_brg'],
			    				'QTY' 			=> $rec->fields['qty'],
			    				'FUNGSI'		=> $fungsi_delete,
			    				'VPAKET_ID' => $paket_id,    			
			    				'CLASS' 		=> $class,
			    				'SID'   		=> MYSID
			    			));			    			
			    			
			    if($class=="odd")
		    		$class = "even";
		    	elseif($class=="even")
		    		$class = "odd";	
	    		
	    		$tpl->parseConcatDynamic('row');	  				    				    	
		      
		      $rec->moveNext();
		      $no++;		
		     }			    
		  } 
	    
	    return $tpl;
  
	}/*}}}*/
  
  //-------------------------------
  
  function sub_paket_lab($base, $paket_id='')/*{{{*/
  	{	
  		$tpl = $base->_get_tpl("paket_detail_lab.html");  		
  		$tpl->defineDynamicBlock('row');	    	
  		
	    //$base->db->debug = true;
	    
	    if($paket_id!="")
	    {			
				
				$tpl->assign(array(
  				'SID' => MYSID,
  				'VPAKET_ID' 	=> $paket_id,
  			
  			));
				
				
				$sql = "select b.lpid,b.lpname,a.qty
								from paket_detail_lab a, lab_param b
								where a.lpid = b.lpid and a.paket_id = $paket_id";									
			}
		  
		  $rec = $base->dbquery($sql);
		  
	    $class=="odd";
	    
	    if (!$rec->EOF) 
	    {
				while(!$rec->EOF)
				{		  
				  
				  $fungsi_delete = '<a href="?mod=package&cmd=paket_delete_detail&jenis=/lab/&paket_id='.$paket_id.'&detail_id='.$rec->fields['kode_brg'].'&'.MYSID.'" onclick = "if (! confirm(/Are you sure deleting this pharmacy ->'.$rec->fields['nama_brg'] .'/)) return false;" ><image src="images/icon/del.png" border="0" title="Delete Laboratorium"></a>';
				  
				  $tpl->assignDynamic('row',array(
			    				'KODE' 			=> $rec->fields['lpid'],
			    				'NAMA' 			=> $rec->fields['lpname'],
			    				'QTY' 			=> $rec->fields['qty'],
			    				'FUNGSI'		=> $fungsi_delete,    			
			    				'CLASS' 		=> $class,
			    				'VPAKET_ID' => $paket_id,
			    				'SID'   		=> MYSID
			    			));			    			
			    			
			    if($class=="odd")
		    		$class = "even";
		    	elseif($class=="even")
		    		$class = "odd";	
	    		
	    		$tpl->parseConcatDynamic('row');	  				    				    	
		      
		      $rec->moveNext();
		      $no++;		
		     }			    
		  } 
	    
	    return $tpl;
  
	}/*}}}*/	
	
	//---------------------------------
	
	 function sub_paket_delete_detail($base)/*{{{*/
  {
    	//$base->db->debug = true;
    	$paket_id = $this->get_var('paket_id');
    	$detail_id = $this->get_var('detail_id');
    	$jenis = $this->get_var('jenis');
    	
			if ($jenis == 'lab')
			{
				$sql = "delete from paket_detail_lab WHERE paket_id=$paket_id and lpid=$detail_id";
				$rs=$base->dbQuery($sql);
		  }
		  
		  if ($jenis == 'drugs')
			{
				$sql = "delete from paket_detail_pharmacy WHERE paket_id=$paket_id and kode_brg='$detail_id'";
				$rs=$base->dbQuery($sql);
		  }
		  
		  //echo $sql;
		  
    	//refresh tampilan
    	die("<script language=\"javascript\">window.location.replace('?mod=package&cmd=display_paket_detail&paket_id={$paket_id}&".MYSID."');</script>");
  }/*}}}*/
	
	//--------------------------------
	
	 function sub_paket_delete($base)/*{{{*/
  {
    	//$base->db->debug = true;
    	$paket_id = $this->get_var('paket_id');
    	
			$sql = "update paket_list set is_delete = 't' where paket_id = $paket_id";
			$rs=$base->dbQuery($sql);
		  
    	//refresh tampilan
    	die("<script language=\"javascript\">window.location.replace('?mod=package&cmd=paket_list&".MYSID."');</script>");
  }/*}}}*/
	
	//----------------------------------
	
	function sub_paket_add($base)/*{{{*/
  {
    	//$base->db->debug = true;
    	
    	$paket_id = $this->get_var('paket_id');
    	$simpan = $this->get_var('simpan');
    	
    	$paket_name = $this->get_var('paket_name');
    	$description = $this->get_var('description');
    	$user_id = $_SESSION['userdata']->pid;    	
    	
    	$tpl = $base->_get_tpl("paket_add.html");  
    	$tpl->assign(array(
  			'SID' => MYSID,
  			'VPAKET_NAME' => $nama_paket,
  			'VDESC' => $description,
  		));
    	
    	if ($simpan=='')
    	{
    		$this->tpl = $tpl;
    	}
    	else
    	{
				
				$sql = "insert into paket_list (paket_name,description,create_id) values ('$paket_name','$description',$user_id)";
				$rs=$base->dbQuery($sql);
			
				echo"<script language='javascript'>window.close();alert('New Package Saved');</script>";	
				echo"<script language='javascript'>location.replace('".$kcfg['url']."index.php?mod=package&cmd=paket_list&".MYSID."');</script>";
				//die("<script language=\"javascript\">window.location.replace('?mod=package&cmd=paket_list&".MYSID."');</script>");
			}
			
  }/*}}}*/
	
	
	//--------------------------------   
	
	function sub_paket_add_detail($base)/*{{{*/
  {
    	//$base->db->debug = true;
    	
    	$paket_id = $this->get_var('paket_id');
    	$detail_id = $this->get_var('detail_id');
    	$jenis = $this->get_var('jenis');
    	$qty = $this->get_var('qty');
    	$simpan = $this->get_var('simpan');
    	
    	//echo"<script language='javascript'>alert('jenis $jenis');</script>";	
    	    	
    	if ($jenis == 'lab') $jenis_detail = 'Laboratorium';
    	if ($jenis != 'lab') $jenis_detail = 'Drugs & Disposable';
    	
    	$tpl = $base->_get_tpl("paket_add_detail.html");  
    	
    	$tpl->assign(array(
  			'SID' => MYSID,
  			'DETAIL' 			=> $jenis_detail,
  			'DETAIL_NAME' => '',
  			'VPAKET_ID' 	=> $paket_id,
  			'VDESC' 			=> $description,
  			'jenis'				=> $jenis,
  		));
    	
    	if ($simpan == 'y')
    	{
    		if ($jenis=='lab') $sql = "insert into paket_detail_lab(paket_id,lpid,qty) values ($paket_id,$detail_id,$qty)";
    		if ($jenis!='lab') $sql = "insert into paket_detail_pharmacy(paket_id,kode_brg,qty) values ($paket_id,'$detail_id',$qty)";
    		
    		$rs=$base->dbQuery($sql);
    		
    		//echo"<script language='javascript'>window.close();alert('Package Detail Saved');</script>";	
    		die("<script language=\"javascript\">window.location.replace('?mod=package&cmd=display_paket_detail&paket_id={$paket_id}&".MYSID."');</script>");
    	}	
    	
    	$this->tpl = $tpl;
    	
			
  }/*}}}*/
	
	
	//--------------------------------   
	
	
	function sub_paket_pilih_detail($base)/*{{{*/
  {
    	//$base->db->debug = true;
    	
    	$jenis 		= $this->get_var('jenis');
    	$keyword 	= $this->get_var('keyword');
    	$keyword 	= strtoupper($keyword);
    	$detail 		= $this->get_var('detail');    	
    	
    	//echo"<script language='javascript'>alert('jenis $jenis');</script>";
    	
    	$tpl = $base->_get_tpl("paket_pilih_detail.html");  
    	
    		$tpl->assign(array(
  			'SID' 				=> MYSID,
  			'jenis'				=> $jenis,
  			'DETAIL'			=> $detail,
  		));
    	
    	$tpl->defineDynamicBlock('row');
    	
    	//daftar lab	    
    	if($jenis=='lab')
	    {			
				$sql = "select b.lpid as kode,upper(b.lpname) as nama
								from lab_param b ";
				
				if ($keyword !='') 
				{
					$sql.=" where upper(b.lpname) like '%$keyword%'";									
				}				
				
				$sql.=" order by b.lpname";
			}
			
			//daftar obat
			if($jenis!='lab')
	    {			
				$sql = "select b.kode_brg as kode,upper(b.nama_brg) as nama
								from mst_barang b where b.kel_brg in ('ALAT KESEHATAN','OBAT',
								'BAHAN LABORATORIUM','BAHAN RADIOLOGI') ";
				
				if ($keyword !='') 
				{
					$sql.=" and upper(b.nama_brg) like '%$keyword%'";									
				}
				
				$sql.="  order by b.nama_brg";				
			}
		  
		  //echo $sql;
		  
		  $rec = $base->dbquery($sql);
    	
    	$class=="odd";
    	
	    if (!$rec->EOF) 
	    {
				while(!$rec->EOF)
				{		  
				  
				  $tpl->assignDynamic('row',array(
			    				'KODE' 			=> $rec->fields['kode'],
			    				'NAMA' 			=> $rec->fields['nama'],
			    				'CLASS' 		=> $class,
			    				'SID'   		=> MYSID
			    			));			    			
			    			
			    if($class=="odd")
		    		$class = "even";
		    	elseif($class=="even")
		    		$class = "odd";	
	    		
	    		$tpl->parseConcatDynamic('row');	  				    				    	
		      
		      $rec->moveNext();
		      $no++;		
		     }			    
		  } 
		  
		  $this->tpl = $tpl;
			
  }/*}}}*/
	
	
	//--------------------------------   
	
}	
?>
