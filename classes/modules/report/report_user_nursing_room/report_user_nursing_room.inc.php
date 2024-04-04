<?php
/** 
  * @author Iwan S <deon_tom@yahoo.com>
  * September 2007
*/
loadClass('dateparse');
class report_user_nursing_room extends modules
{
	var $tpl = "";
	var $modname = "Report Per Day";
	var $errormsg="";
	
	function report_user_nursing_room(&$base,$submenu="")/*{{{*/
	{
    		if (!defined("BASE_LOADED")) die("report: base class not loaded");
            //run parent's constructor
    		$this->modules();

    		if (method_exists($this,"sub_$submenu")){
      			$func = "sub_$submenu";
      			$this->$func($base);
    		}
    		else htmldie("report: no submenu '$submenu' function");
    		return $this;
	}/*}}}*/
  
  	function sub_controller($base)/*{{{*/
  	{
    		$submenu = $this->get_var('cmd');
    		if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu))){
	      		$func = "sub_$submenu";
	      		$this->$func($base);
    		}
    		else return $this->sub_report_per_date($base);
	}/*}}}*/
    
	function sub_report_per_date($base, $tpl="")/*{{{*/
	{ 
    //$base->db->debug = true;
    $is_excel = $this->get_var('is_excel');
  	if($is_excel=="1")
    {        		
	    header('content-type: application/vnd.ms-excel');
    	header('Content-Disposition: attachment; filename=report_user_nursing_room_per_date.xls');
    	$tpl= &$base->_get_tpl('report_user_nursing_room_per_date.html');			
    	$tpl->assign('DISPLAY2', "none");
    	$tpl->assign('DISPLAY', "none");
		
      $filename   = $base->kcfg['basedir']."/images/style.css";
      $fd     = fopen ($filename, "r");
      $css    = fread ($fd, filesize ($filename));
      fclose ($fd);
      $filename   = $base->kcfg['basedir']."assets/styles/reset.css";
      $fd     = fopen ($filename, "r");
      $css    .= fread ($fd, filesize ($filename));
      fclose ($fd);
      $filename   = $base->kcfg['basedir']."assets/styles/frame.css";
      $fd     = fopen ($filename, "r");
      $css    .= fread ($fd, filesize ($filename));
      fclose ($fd);
      $newtpl = $base->_get_tpl('one_var.html');
      $newtpl->assign('ONE'  , '<html><head><style>'.$css.'</style></head><body>');
      $newtpl->parseConcat();	
            		
		}else{
			$tpl=&$base->_get_tpl('report_user_nursing_room_per_date.html');
			$tpl->assign('DISPLAY', "");			
			$tpl->assign('DISPLAY2', "");			
		}  		
  		$start	= $this->get_var('tgl1',date('d-m-Y'));		
	    $tpl->assign(array(
            'tgl1' => $start,
        ));
        
		$tpl->assign(array(
		'TITLE1'	=> 'Laporan Penggunaan Ruang Perawatan',
		'TITLE2'  	=> '',
		'TITLE3'  	=> 'TANGGAL,'. $start,
		'Tampil'	=> $base->getLang('Tampil'),
		'BULAN'		=> $base->getLang('Tanggal'),
		));
                
		$tpl->assign(array(
        'DOKTER'    => $base->getLang('Tutup'),
		'CLOSE'		=> $base->getLang('Tutup'),
		'COLS'		=> $day+1,		
		'COLS2'		=> $day+2,		
		'TOTAL'		=> $base->getLang('Total'),
		'RUANG'		=> $base->getLang('Ruang'),
		'NOKAMAR'	=> $base->getLang('No Kamar'),
		'NOURUT'	=> $base->getLang('No Urut'),
		'MRN'		=> $base->getLang('MRN'),
		'NAMA'		=> $base->getLang('Nama'),
		'USIA'		=> $base->getLang('Usia'),
		'DIAGNOSA'	=> $base->getLang('Diagnosa'),
		'KET'		=> $base->getLang('Keterangan'),
		'TEMPAT TIDUR'	=> $base->getLang('Tempat Tidur'),
		'JUMLAH' 	=> $base->getLang('Jumlah'),
		'BAGIAN' 	=> $base->getLang('Bagian'),
		'TANGGAL' 	=> $base->getLang('Tanggal'),
		));		
		
        $tpl1 =& $tpl->defineDynamicBlock('row');
   	    $tpl2 =& $tpl1->defineDynamicBlock('row1'); 
        $tpl3 =& $tpl2->defineDynamicBlock('row2');
        $tpl4 =& $tpl3->defineDynamicBlock('row3');  
        
        //row 1==================        
        $sql = "SELECT * FROM hotel_nurse_station ORDER BY hnsid";
    	$rs  = $base->dbQuery($sql);
    	while(!$rs->EOF){
            $floor = $rs->fields['hnsid'];
            $tpl->assignDynamic('row',array('VLANTAI' => $rs->fields['nurse_station_name']));
            //row 2======================
            $sql2 = "SELECT DISTINCT hotel_room.hcid,hotel_class.class_name,
			(SELECT COUNT(c.hbid) FROM hotel_bed c,hotel_room d  WHERE c.hrid=d.hrid 
			 AND d.hcid=hotel_room.hcid AND c.is_del='f' AND d.is_del='f' AND d.hnsid=$floor) AS jml_bed
		    FROM hotel_room
            INNER JOIN hotel_class ON hotel_class.hcid = hotel_room.hcid
            WHERE hotel_room.hnsid=$floor AND hotel_room.is_del=FALSE AND hotel_room.is_del IS NOT NULL
            AND hotel_room.hnsid IS NOT NULL
            GROUP BY hotel_room.hcid,hotel_class.class_name, jml_bed";        			 	
            $rs2 = $base->dbQuery($sql2);        			
            $no=1;
            while(!$rs2->EOF){ 
                //row 3=====================
                $sql3 = "SELECT hotel_room.room_nr,
					hotel_room.hnsid,
					hotel_room.hrid
				FROM hotel_room						
				WHERE 	hotel_room.hcid=".$rs2->fields['hcid']."
					AND hotel_room.hcid<>0
					AND hotel_room.is_del=FALSE
					AND hotel_room.hnsid=$floor";
				$rs3 = $base->dbQuery($sql3);
                $k = 1;  
                $totrow3 = $rs3->numRows();
                if($totrow3>0){
                    while(!$rs3->EOF){ 
                        $hrid= $rs3->fields['hrid'];     
                        //row 4=============================
                        $sql4 = "SELECT a.regpid, a.referrer_diagnosis, a.urutan, b.name_real as patient_name, b.pid as mrn,
            							b.pid as sex, /*AGE(b.date_birth) as um,*/ date_part('year',age(date(now()), b.date_birth)) AS um,
            							c.name_real as doctor_name, d.bed_nr
        						FROM hotel_bed  d
        						INNER JOIN (regpatient a INNER JOIN person b ON b.pid = a.pid INNER JOIN person c ON c.pid=a.doctor_id)
        						ON a.regpid=d.regpid
        						WHERE d.hrid=".$hrid."
        						AND d.is_del=FALSE
        						AND a.req_hcid=".$rs2->fields['hcid'];
                        $rs4 = $base->dbQuery($sql4);
                        $totrow4 = $rs4->numRows();
                        if($totrow4>0){
                            while(!$rs4->EOF){ 
                                $tpl3->assignDynamic('row3',array(
        						'VNOURUT'	=> $rs4->fields['urutan'],
        						'VMRN' 		=> $this->get_medical_record_id($rs2->fields['room_nr']),
        						'VNAMA' 	=> $rs4->fields['patient_name'],
        						'VUSIAM'	=> $usia_m,
        						'VUSIAP'	=> $usia_p,
        						'VDOKTER'	=> $rs4->fields['doctor_name'],
        						'VDIAGNOSA'	=> $rs4->fields['referrer_diagnosis'],
        						'VKET'		=> "",
            					));  	        					
           						$tpl3->parseConcatDynamic('row3');
        		        		$rs4->moveNext();
                            }
                        }else{
                            $tpl3->assignDynamic('row3',array(
    						'VNOURUT'	=> "-",
    						'VMRN' 		=> "-",
    						'VNAMA' 	=> "-",
    						'VUSIAM'	=> "-",
    						'VUSIAP'	=> "-",
    						'VDOKTER'	=> "-",
    						'VDIAGNOSA'	=> "-",
    						'VKET'		=> "-",
        					));  	        					
       						$tpl3->parseConcatDynamic('row3');
                        }
                        if($k==1)$trnya=""; else $trnya="<tr>";
                        if($rs3->fields['room_nr']=="") $roomnr="-"; else $roomnr=$rs3->fields['room_nr']; 
                        $tpl2->assignDynamic('row2',array(
                        'TR3'      => $trnya,
                        'VNOKAMAR' => $roomnr,  
                        'VJR3'     => "rowspan='".$totrow4."'",
                        ));
                        $tpl2->parseConcatDynamic('row2');
                        $tpl4->emptyparsedpage();
                        $rs3->moveNext(); 
                        $k++;
                    }
                }else{
                    $tpl3->assignDynamic('row3',array(
					'VNOURUT'	=> "-",
					'VMRN' 		=> "-",
					'VNAMA' 	=> "-",
					'VUSIAM'	=> "-",
					'VUSIAP'	=> "-",
					'VDOKTER'	=> "-",
					'VDIAGNOSA'	=> "-",
					'VKET'		=> "-",
					));  	        					
					$tpl3->parseConcatDynamic('row3');
                    $trnya="";
                    $roomnr="-";
                    $tpl2->assignDynamic('row2',array(
                    'TR3'      => $trnya,
                    'VNOKAMAR' => $roomnr,  
                    'VJR3'     => "",
                    ));
                    $tpl2->parseConcatDynamic('row2');
                    $tpl4->emptyparsedpage();
                }
                $totalrowspan = $totrow3+$totrow4;
                $tpl1->assignDynamic('row1',array(
                'VNO'  		=> $no,
                'VRUANG' 	=> $rs2->fields['class_name'],
                'VJML'		=> $rs2->fields['jml_bed'],
                'VJR2'      => "rowspan='".$totalrowspan."'",
                ));
                $tpl1->parseConcatDynamic('row1');  
                $tpl3->emptyparsedpage();
                $rs2->moveNext();
                $no++;
            }
            $tpl->parseConcatDynamic('row');
            $rs->moveNext();
            
      	}	   
        $this->tpl=$tpl;  
	}/*}}}*/
    
  	//function sub_report_per_date($base)/*{{{*/
  	/*{
  		$is_excel = $this->get_var('is_excel');
  		$d = $this->get_var('d');		
   	    $m = $this->get_var('m');		
		$y = $this->get_var('y');
		if (!$d) $d=date("d");
		if (!$m) $m=date("m");
		if (!$y) $y=date("Y");
		if($is_excel=="1"){        		
		    header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=report_user_nursing_room_per_date.xls');
			$tpl = $base->_get_tpl('report_user_nursing_room_per_date.html');			
			$tpl->assign('DISPLAY2', "none");
			$tpl->assign('DISPLAY', "none");
			$filename = $base->kcfg['basedir']."/images/style.css";
			$fd = fopen ($filename, "r");
			$css = fread ($fd, filesize ($filename));
			fclose ($fd);		
			$tpl->assign('STYLE.CSS' , $css);			
		}
		else{
			$tpl=&$base->_get_tpl('report_user_nursing_room_per_date.html');
			$tpl->assign('DISPLAY', "");			
			$tpl->assign('DISPLAY2', "");			
		}  		
  		$tpl->assign(array(
        'd' => $d,
        'm' => $m, 
        'y' => $y,
        ));  
		$d1 = 1;
		if (intval($y)%4==0) {//tahun kabisat
			if (intval($m)%2==0){
				(intval($m)==2)?($d2=29):($d2=30);
			}else{
				$d2=31;
			}				
		}else{			
			if (intval($m)%2==0){
				(intval($m)==2)?($d2=28):($d2=30);
			}else{
				$d2=31;
			}
		}
    	//aldo
    	$hariini = date("Y-m-d H:i:s");		
		//bulan&tahun
		$tgls .= "<select name=\"d\" class=\"textbox\">\r\n".dateparse::get_combo_option_date($d)."</select>&nbsp;-&nbsp;\r\n";
		$tgls .= "<select name=\"m\" class=\"textbox\">\r\n".dateparse::get_combo_option_month_long($m)."</select>&nbsp;-&nbsp;\r\n";
    	$tgls .= "<select name=\"y\" class=\"textbox\">\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";
    	$tpl->Assign('BLN',$tgls);			    	
		$tstamp = mktime(date('G'),0,0,$m,$d1,$y);
	   	$tgl_key1 = date('Y-m-d',$tstamp);
  		
  		// GET LENGTH DAY
		//$day = date('d',mktime(0,0,0,$m+1,0,$y));
		$tgl = $d."-".$m."-".$y;
		$tgl2 = $y."-".$m."-".$d;
		$tpl->assign(array(
		'TITLE1'	=> 'Laporan Penggunaan Ruang Perawatan',
		//'TITLE2'  	=> 'BRAWIJAYA WOMEN AND CHILDREN HOSPITAL',
		'TITLE2'  	=> '',
		'TITLE3'  	=> 'TANGGAL,'. $tgl,
		'Tampil'	=> $base->getLang('Tampil'),
		'BULAN'		=> $base->getLang('Bulan'),
		));
                
		$tpl->assign(array(
		'CLOSE'		=> $base->getLang('Tutup'),
		'COLS'		=> $day+1,		
		'COLS2'		=> $day+2,		
		'TOTAL'		=> $base->getLang('Total'),
		'RUANG'		=> $base->getLang('Ruang'),
		'NOKAMAR'	=> $base->getLang('No Kamar'),
		'NOURUT'	=> $base->getLang('No Urut'),
		'MRN'		=> $base->getLang('MRN'),
		'NAMA'		=> $base->getLang('Nama'),
		'USIA'		=> $base->getLang('Usia'),
		'DIAGNOSA'	=> $base->getLang('Diagnosa'),
		'KET'		=> $base->getLang('Keterangan'),
		'TEMPAT TIDUR'	=> $base->getLang('Tempat Tidur'),
		'JUMLAH' 	=> $base->getLang('Jumlah'),
		'BAGIAN' 	=> $base->getLang('Bagian'),
		'TANGGAL' 	=> $base->getLang('Tanggal'),
		));		
		
		
		$tpl1 = & $tpl->defineDynamicBlock('row');
    	$tpl2 = & $tpl1->defineDynamicBlock('row1');        	        	
    	$tpl3 = & $tpl2->defineDynamicBlock('row2');        	
    	$tpl4 = & $tpl3->defineDynamicBlock('row3');        	
    	
        	$sql = "SELECT * FROM hotel_nurse_station ORDER BY hnsid";
        	$rs = $base->dbQuery($sql);
        	$no=1;
        	while(!$rs->EOF){
        		$floor = $rs->fields['hnsid'];
        		$tpl->assignDynamic('row',array(
        			'VLANTAI' => $rs->fields['nurse_station_name']
			));        		
			//$base->db->debug = true;
        		$sql2 = "SELECT DISTINCT
        				hotel_room.hcid, 
        				hotel_class.class_name,
        				(SELECT COUNT(c.hbid) 
					FROM hotel_bed c,hotel_room d 
					WHERE c.hrid=d.hrid 
					AND d.hcid=hotel_room.hcid 
					AND c.is_del='f' 
					AND d.is_del='f' 
					AND d.hnsid=$floor) AS jml_bed
        			FROM hotel_room
        			INNER JOIN hotel_class ON hotel_class.hcid = hotel_room.hcid
        			WHERE hotel_room.hnsid=$floor AND hotel_room.is_del=FALSE AND hotel_room.is_del IS NOT NULL
        			AND hotel_room.hnsid IS NOT NULL
        			GROUP BY hotel_room.hcid,hotel_class.class_name, jml_bed        			
			";        			 	
        			$rs2 = $base->dbQuery($sql2);        			
			        //$base->db->debug =true;
        			while(!$rs2->EOF){        				
        				//echo $rs2->fields['hcid']."<br>";
        				if($rs2->fields['jml_bed']<=1){	        					
        					$rows = "";	        					
        					$tr1 = "";
        					$tr2 = "";
        					$rowspan = "";
        				}
        				else{	        					
        					$rows = 2+@intval($rs2->fields['jml_bed']);
        					$tpl->assign('VJML_ROWS',"rowspan=".$rows);
        					$tr1 = "<tr>";
        					$tr2 = "</tr>";
        					$rowspan = "rowspan=".$rows;
        				}
        				
        				$tpl1->assignDynamic('row1',array(
        					'VNO'  		=> $no,
        					'VRUANG' 	=> $rs2->fields['class_name'],
        					//'VJML'		=> (0+@intval($rs2->fields['jml_bed'])),
        					//'VJML_ROWS'	=> (1+@intval($rs2->fields['jml_bed'])),
        					'VJML'		=> $rs2->fields['jml_bed'],
        					'VJML_ROWS'	=> $rowspan,
        					'TR1'		=> $tr1,
        				));        				
        				$sql3 = "SELECT hotel_room.room_nr,
        					hotel_room.hnsid,
        					hotel_room.hrid
						FROM hotel_room						
						WHERE 	hotel_room.hcid=".$rs2->fields['hcid']."
							AND hotel_room.hcid<>0
							AND hotel_room.is_del=FALSE
							AND hotel_room.hnsid=$floor"						
					;
					$rs3 = $base->dbQuery($sql3);
					if($rs3->EOF){
						$tpl2->assign('row2',"");
					}
					
					//$base->db->debug = true;
        				while(!$rs3->EOF){      
        					$hrid= $rs3->fields['hrid'];        					
        					$tpl2->assignDynamic('row2',array(
        						'VNOKAMAR' 	=> $rs3->fields['room_nr'],        						
        						'TR2' 	=> $tr2,
        					));    
        					if($rows>1)    					
        						$tpl2->parseConcatDynamic('row2');
        						
        					$sql = "SELECT a.regpid, 
        							a.referrer_diagnosis,
        							a.urutan,
        							b.name_real as patient_name,
        							b.pid as mrn,
        							b.pid as sex,
        							--AGE(b.date_birth) as um,
        							date_part('year',age(date(now()), b.date_birth)) AS um,
        							c.name_real as doctor_name,
        							d.bed_nr
        						FROM hotel_bed  d
        						INNER JOIN (regpatient a INNER JOIN person b ON b.pid = a.pid INNER JOIN person c ON c.pid=a.doctor_id)
        						ON a.regpid=d.regpid
        						WHERE d.hrid=".$hrid."
        						AND d.is_del=FALSE
        						AND a.req_hcid=".$rs2->fields['hcid']
        					;
        					$rs4 = $base->dbQuery($sql);
        					
        					if($rs4->EOF){
        						$tpl3->assignDynamic('row3',array(
        							//'VNOURUT'	=> $noo,
        							'VNOURUT'	=> "",
	        						'VMRN' 		=> "",
	        						'VNAMA' 	=> "",
	        						'VUSIAM'	=> "",
	        						'VUSIAP'	=> "",
	        						'VDOKTER'	=> "",
	        						'VDIAGNOSA'	=> "",
	        						'VKET'		=> "",
	        					));
        					}
        					else{
	        					$noo = 1;
	        					if($rs4->EOF){
		        					$tpl3->assignDynamic('row3',array(
		        						//'VNOURUT'	=> $noo,
		        						'VNOURUT'	=> "",
			        					'VMRN' 		=> "",
			        					'VNAMA' 	=> "",
			        					'VUSIAM'	=> "",
			        					'VUSIAP'	=> "",
			        					'VDOKTER'	=> "",
			        					'VDIAGNOSA'	=> "",
			        					'VKET'		=> "",
			        				));			        			
		        				}
	        					while(!$rs4->EOF){        						
								if($rs4->fields['sex']=='m'){
									$usia_m = $rs4->fields['um'];
									$usia_p = "";
								}
								else{
									$usia_p = $rs4->fields['um'];
									$usia_m = "";
								}							
								
	        						$tpl3->assignDynamic('row3',array(
	        							//'VNOURUT'	=> $noo,
	        							'VNOURUT'	=> $rs4->fields['urutan'],
		        						'VMRN' 		=> $this->get_medical_record_id($rs2->fields['room_nr']),
		        						'VNAMA' 	=> $rs4->fields['patient_name'],
		        						'VUSIAM'	=> $usia_m,
		        						'VUSIAP'	=> $usia_p,
		        						'VDOKTER'	=> $rs4->fields['doctor_name'],
		        						'VDIAGNOSA'	=> $rs4->fields['referrer_diagnosis'],
		        						'VKET'		=> "",
		        					));  	        					
	        						$tpl3->parseConcatDynamic('row3');
		        					
		        					
		        					$rs4->moveNext();
	        						$noo++;
	        					}	        					
	        				}
        					$rs3->moveNext();
        					$nr = $rs3->fields['room_nr'];
	        				
        				}             				          				
        				$tpl1->parseConcatDynamic('row1');        				        				        				
        				$rs2->moveNext();        				        				        				
        				$no++;        				
     			   }        		        			
        		$tpl->parseConcatDynamic('row');
        		$tpl4->emptyparsedpage();
        		$tpl3->emptyparsedpage();
        		$tpl2->emptyparsedpage();
        		$rs->moveNext();
        		
        		
        	}        		
  		$this->tpl=$tpl;  
	}/*}}}*/

}
?>
