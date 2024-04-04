<?php
/**
 * @author ary andriansyah 
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');

class mcu_printed extends mcu
{
	var $tpl = "";
	var $modname = "Medical Check Up Print";
	var $pesan = "";
	//utk laporan laboratotium
  var $max_prow = 41; //max line print
	var $_curline = 0;
	var $specialist = "dr. Puti Sri Harjati";
	var $is_multi = 'f';

	
	//parameter 'base' is a caller class that extends base class
    function mcu_print(&$base,$submenu="")/*{{{*/
		{
    if (!defined("BASE_LOADED")) die("Medical Check Up Print: base class not loaded");

    //run parent's constructor
    $this->modules();

    if (method_exists($this,"sub_$submenu"))
    {
      $func = "sub_$submenu";
      $this->$func($base);
    }
    else htmldie("Medical Check Up Print: no submenu '$submenu' function");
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
	
	function sub_mcu_person_print($base)/*{{{*/
  {	
    $tpl = $base->_get_tpl("mcu_person_print2.html");
    $d=new Dateparse();
    $regpid=$this->get_var('regpid');
	$pid=$this->get_var('pid');
    $sql = "SELECT a.*,b.*, AGE(a.date_birth) AS umur
			FROM person a,regpatient b 
			WHERE a.pid=b.pid AND b.regpid={$regpid}";
    $rs = $base->dbquery($sql);
    	
	$umur = $rs->fields['umur'];
	$pos = strpos($umur,'years');
	$umur = substr_replace($umur,' tahun', $pos);
	
	if($rs->fields['pid']==0)
	{
	   	$nama=$this->_get_patient_bebas_name($base,$regpid);
		$alamat= $rs->fields['alamat_bebas'];
	}
	else
	{
		$nama=$this->_get_patient_name($base,$pid);
    	$alamat= $rs->fields['addr_str'];
	}
	$norm=$this->get_medical_record_id($rs->fields['pid']);
	$tpl->assign(array(
          'VREG_DATE'     => $d->dbtstamp2string($rs->fields['reg_date']),
          'VNAMA_PASIEN'  => $nama,
          'VNAMA_KELUARGA'=> "{$rs->fields['name_family']}&nbsp;",
          'NAMA_MARGA'    => $rs->fields['name_marga'] ? ", {$rs->fields['name_marga']}" : "&nbsp;",
          'VTP_LAHIR'     => "{$rs->fields['birth_place']} &nbsp;",
          'VTGL_LAHIR'    => $d->isodate2string($rs->fields['date_birth'])." &nbsp;",
		  'VAGE'			=> $umur,
          'VJK'           => $this->get_sex($rs->fields['sex']) . "&nbsp;",
          'VJLN_RUMAH'    => $alamat." &nbsp;",
          'SID'           => MYSID,
          ));
    $this->tpl =& $tpl;
  }/*}}}*/

  
	function sub_mcu_obg_print($base)/*{{{*/
  	{	//$base->db->debug = true;
   		$tpl = $base->_get_tpl("mcu_obg_print.html");
		$this->info_rs($base, $tpl);
		$mpaid=$this->get_var('mpaid');
   		$jns=$this->get_var('jenis');  
   		$data_rec=unserialize($base->dbGetOne("SELECT data FROM mcu_pasien WHERE mpaid='{$mpaid}'"));  
   		$data=$data_rec[$jns];

   		for($i=0;$i<=40;$i++){
     			$tpl->Assign('VCOL['.$i.']',$this->_get_print($data[$i]));
   		}
		$sql = "SELECT  e.nama
			FROM   mcu_paket_d a, mcu_module b, mcu_dokter c, mcu_pasien d, list_dokter e
			WHERE  a.mmid=b.mmid AND a.mpid=d.mpid AND b.is_form ='t' AND b.mmid=1
				   AND c.regpid=d.regpid AND c.mpdid=a.mpdid
				   AND d.mpaid=".$mpaid." AND e.pid=c.doctor_id";
		$nama_dok = $base->dbGetOne($sql);
   		$tpl->Assign(array(
         		'VNOREKMED' =>$this->_get_rm($base,$mpaid),
         		'VMPAID'=>$mpaid,
         		'VJNS'=>$jns,
			'VNMDOK'=>$nama_dok,
         		'SID'  =>MYSID,
		));
   		$this->tpl =& $tpl;
  	}/*}}}*/
  	
  function sub_mcu_fisik_print($base)/*{{{*/
  {
   	$tpl = $base->_get_tpl("mcu_fisik_print2.html");
	$mpaid=$this->get_var('mpaid');
   	$jns=$this->get_var('jenis');
   
   	$data_rec=unserialize($base->dbGetOne("SELECT data FROM mcu_pasien WHERE mpaid='{$mpaid}'"));  
   	$data=$data_rec[$jns];

   	for($i=0;$i<=40;$i++){
     		$tpl->Assign('VCOL['.$i.']',$this->_get_print($data[$i]));
   	}
	$sql = "SELECT  e.nama
			FROM   mcu_paket_d a, mcu_module b, mcu_dokter c, mcu_pasien d, list_dokter e
			WHERE  a.mmid=b.mmid AND a.mpid=d.mpid AND b.is_form ='t' AND b.mmid=1
				   AND c.regpid=d.regpid AND c.mpdid=a.mpdid
				   AND d.mpaid=".$mpaid." AND e.pid=c.doctor_id";
	$nama_dok = $base->dbGetOne($sql);
   	$tpl->Assign(array(
         	'VNOREKMED' =>$this->_get_rm($base,$mpaid),
         	'VMPAID'=>$mpaid,
         	'VJNS'=>$jns,
		'VNMDOK'=>$nama_dok,
         	'SID'  =>MYSID,
	));
   	$this->tpl =& $tpl;
  }/*}}}*/
  
  //iwenk:
  function sub_mcu_obgyn_print($base)/*{{{*/
  {
   	$tpl = $base->_get_tpl("mcu_obgyn_print.html");
	$mpaid=$this->get_var('mpaid');
   	$jns=$this->get_var('jenis');
   
   	$data_rec=unserialize($base->dbGetOne("SELECT data FROM mcu_pasien WHERE mpaid='{$mpaid}'"));  
   	$data=$data_rec[$jns];

   	for($i=0;$i<=40;$i++){
     		$tpl->Assign('VCOL['.$i.']',$this->_get_print($data[$i]));
   	}
	$sql = "SELECT  e.nama
			FROM   mcu_paket_d a, mcu_module b, mcu_dokter c, mcu_pasien d, list_dokter e
			WHERE  a.mmid=b.mmid AND a.mpid=d.mpid AND b.is_form ='t' AND b.mmid=1
				   AND c.regpid=d.regpid AND c.mpdid=a.mpdid
				   AND d.mpaid=".$mpaid." AND e.pid=c.doctor_id";
	$nama_dok = $base->dbGetOne($sql);
   	$tpl->Assign(array(
         	'VNOREKMED' =>$this->_get_rm($base,$mpaid),
         	'VMPAID'=>$mpaid,
         	'VJNS'=>$jns,
		'VNMDOK'=>$nama_dok,
         	'SID'  =>MYSID,
	));
   	$this->tpl =& $tpl;
  }/*}}}*/ // end iwenk

  function sub_mcu_inter_print($base)/*{{{*/
  {
   $tpl = $base->_get_tpl("mcu_inter_print.html");
   $mpaid=$this->get_var('mpaid');
   $jns=$this->get_var('jenis');
   
   $data_rec=unserialize($base->dbGetOne("SELECT data FROM mcu_pasien WHERE mpaid='{$mpaid}'"));
   
   $data=$data_rec[$jns];
   
   for($i=0;$i<=17;$i++)
   {
     $tpl->Assign('VCOL['.$i.']',$this->_get_print($data[$i]));
   }
   $tpl->Assign(array(
         'VNOREKMED' =>$this->_get_rm($base,$mpaid),
         'VMPAID'=>$mpaid,
         'VJNS'=>$jns,
         'SID'  =>MYSID,
         ));
   $this->tpl =& $tpl;
  }/*}}}*/
  
  function sub_mcu_mata_print($base)/*{{{*/
  {
   $tpl = $base->_get_tpl("mcu_mata_print2.html");
   
   $mpaid=$this->get_var('mpaid');
   $jns=$this->get_var('jenis');
   
   $data_rec=unserialize($base->dbGetOne("SELECT data FROM mcu_pasien WHERE mpaid='{$mpaid}'"));
  
   $data=$data_rec[$jns];
   
   for($i=0;$i<=7;$i++)
   {
     $tpl->Assign('VCOL['.$i.']',$this->_get_print($data[$i]));
     for($j=0;$j<2;$j++)
     {
       $tpl->Assign('VCOL['.$i.']['.$j.']',$this->_get_print($data[$i][$j]));
     }
   }
   $tpl->Assign(array(
         'VNOREKMED' =>$this->_get_rm($base,$mpaid),
         'VMPAID'=>$mpaid,
         'VJNS'=>$jns,
         'SID'  =>MYSID,
         ));
   $this->tpl =& $tpl;
  }/*}}}*/

  function sub_mcu_tht_print($base)/*{{{*/
  {
   $tpl = $base->_get_tpl("mcu_tht_print.html");
   $mpaid=$this->get_var('mpaid');
   $jns=$this->get_var('jenis');
   
   $data_rec=unserialize($base->dbGetOne("SELECT data FROM mcu_pasien WHERE mpaid='{$mpaid}'"));
   
   $data=$data_rec[$jns];
   
   for($i=0;$i<=4;$i++)
   {
     $tpl->Assign('VCOL['.$i.']',$this->_get_print($data[$i]));
   }
   $tpl->Assign(array(
         'VNOREKMED' =>$this->_get_rm($base,$mpaid),
         'VMPAID'=>$mpaid,
         'VJNS'=>$jns,
         'SID'  =>MYSID,
         ));
   $this->tpl =& $tpl;
  }/*}}}*/
  
  function sub_mcu_neu_print($base)/*{{{*/
  {
   $tpl = $base->_get_tpl("mcu_neu_print.html");
   $mpaid=$this->get_var('mpaid');
   $jns=$this->get_var('jenis');
   
   $data_rec=unserialize($base->dbGetOne("SELECT data FROM mcu_pasien WHERE mpaid='{$mpaid}'"));
   
   $data=$data_rec[$jns];
   
   for($i=0;$i<=4;$i++)
   {
     $tpl->Assign('VCOL['.$i.']',$this->_get_print($data[$i]));
   }
   $tpl->Assign(array(
         'VNOREKMED' =>$this->_get_rm($base,$mpaid),
         'VMPAID'=>$mpaid,
         'VJNS'=>$jns,
         'SID'  =>MYSID,
         ));
   $this->tpl =& $tpl;
  }/*}}}*/
  
  function sub_mcu_ekg_print($base)/*{{{*/
  {
   $tpl = $base->_get_tpl("mcu_ekg_print.html");
   $mpaid=$this->get_var('mpaid');
   $jns=$this->get_var('jenis');
   
   $data_rec=unserialize($base->dbGetOne("SELECT data FROM mcu_pasien WHERE mpaid='{$mpaid}'"));
   
   $data=$data_rec[$jns];
   
   for($i=0;$i<=4;$i++)
   {
     $tpl->Assign('VCOL['.$i.']',$this->_get_print($data[$i]));
   }
   $tpl->Assign(array(
         'VNOREKMED' =>$this->_get_rm($base,$mpaid),
         'VMPAID'=>$mpaid,
         'VJNS'=>$jns,
         'SID'  =>MYSID,
         ));
   $this->tpl =& $tpl;
  }/*}}}*/

  function sub_mcu_simpul_print($base)/*{{{*/
  {
   	$tpl = $base->_get_tpl("mcu_simpul_print2.html");
	$tpl->defineDynamicBlock(array('row','rod'));
   	$mpaid=$this->get_var('mpaid');
   	$regpid=$this->get_var('regpid');  
   	
   	$sql="SELECT a.data,a.doc_id FROM mcu_pasien a WHERE a.mpaid='{$mpaid}'";
   	$rs=$base->dbquery($sql);   	   	   
   	$data_rec=unserialize($rs->fields['data']);   
   	$data=$data_rec['simpul'];
   
   	for($i=0;$i<=3;$i++){
     		$tpl->Assign('VCOL['.$i.']',$this->_get_print($data[$i]));
   	}
   	$tpl->Assign(array(
         	'VNOREKMED' =>$this->_get_rm($base,$mpaid),
         	'VMPAID'=>$mpaid,
         	'VDATE'=>date("d F Y"),
         	'VKOOR'=>$this->_get_doctor_name($base,$rs->fields['doc_id']),
         	'SID'  =>MYSID,
	));
      
   
   	
   	$sql="SELECT a.doctor_id FROM mcu_dokter a WHERE a.regpid='{$regpid}'";
   	$rs=$base->dbquery($sql);
   
   	if($rs->EOF)$tpl->Assign('row','');
   	while(!$rs->EOF){   		   		
     		if($rs->fields['doctor_id']!=''){
       			$tpl->AssignDynamic('row','VNMDOK',$this->_get_doctor_name($base,$rs->fields['doctor_id']));
       			$tpl->parseConcatDynamic('row');
     		}
     		$rs->moveNext();
   	}   
   	$sql="SELECT b.name_real, d.module_name
		FROM mcu_dokter a
			 INNER JOIN person b ON (a.doctor_id=b.pid)
			 LEFT JOIN mcu_paket_d c ON (a.mpdid=c.mpdid)
			 LEFT JOIN mcu_module d ON (d.mmid=c.mmid)
		WHERE a.doctor_id is not null
		and a.regpid=".$regpid
	;   
   	$rd=$base->dbquery($sql);
   	$jml = count($rd->fields);   
   	if($rd->EOF) $tpl->assign('rod','');
   	else {
   		$no=1;
   		while(!$rd->EOF) {
			$tpl->assignDynamic('rod',array(
				'NO'	=>	$no++.'.',
				'NAME'	=>	$rd->fields['name_real'],
				'KET'	=>	'('.$rd->fields['module_name'].')',
			));
			
			$tpl->parseConcatDynamic('rod');
			$rd->moveNext();
		}
   	}
   	
   	$sql = "SELECT a.mmid FROM mcu_paket_d a, mcu_pasien b WHERE b.mpaid=$mpaid AND b.regpid=$regpid AND a.mpid=b.mpid AND a.mmid IN(8,9)";
   	$rs_rad_lab = $base->dbQuery($sql);
   	if(!$rs_rad_lab->EOF){
	   	while(!$rs_rad_lab->EOF){
	   		//echo "<pre>";
	   		//print_r($rs_rad_lab->fields);
	   		//echo "</pre>";
		   	// start iwenk:   	   	
		   	// ngambil data dokter dari radiologi_order untuk module RADIOLOGI   	
		   	$mmid = $rs_lab_rad->fields['mmid'];
		   	if($rs_rad_lab->fields['mmid']==9){   		
			   	$sql = "SELECT DISTINCT tester_id FROM radiologi_order WHERE regpid=".$regpid." GROUP BY tester_id";   
			   	$doc_rad = $base->dbQuery($sql);   
			   	if($doc_rad!=""){
				   	$sql="SELECT b.name_real
						FROM radiologi_order a, person b
						WHERE 
						a.tester_id = b.pid
						AND b.pid =  ".@intval($doc_rad->fields['tester_id'])."
						AND a.regpid=".$regpid		
				   	;   
				   	$doc_rad_name = $base->dbGetOne($sql);	   	
				   	$sql="SELECT module_name FROM mcu_module WHERE mmid=9";   
				   	$mod_rad = $base->dbGetOne($sql);
				   	$tpl->assign(array(
				   		'NO_RAD' => $jml+1,
				   		'NAME_RAD' => $doc_rad_name,
				   		'KET_RAD' => "(".$mod_rad.")",
				   	));
				  }else{
				  	$tpl->assign(array(
				   		'NO_RAD' => '',
				   		'NAME_RAD' => '',
				   		'KET_RAD' => '',
				   	));
				  }   
			 }
			 else{
				// ngambil data dokter dari lab_order_chem untuk module LABORATORIUM	
				$sql = "SELECT DISTINCT tester_id FROM lab_order_chem WHERE regpid=".$regpid;   
				#echo $sql;
				$doc_lab = $base->dbGetOne($sql);	
				
				$sql="SELECT module_name FROM mcu_module WHERE mmid=8";   
				$mod_lab = $base->dbGetOne($sql);
				if($rad_doc=="")
					$jml2 = $jml+2;	
				else
					$jml2=$jml+1;				
				
				if($doc_lab!=""){
					$sql="SELECT b.name_real
						FROM lab_order_chem a, person b
						WHERE a.tester_id = b.pid
						AND b.pid =  $doc_lab
						and a.regpid=".$regpid		
					;   		
					$doc_lab_name = $base->dbGetOne($sql);
										
					$tpl->assign(array(
						'NO_LAB' 	=> $jml2.".",
					   	'NAME_LAB' 	=> $doc_lab_name,
					   	'KET_LAB' 	=> "(".$mod_lab.")",
					));
				}
				/**/
				else{							
					$tpl->assign(array(		   				   	
						'NO_LAB' 	=> $jml2.".",
					   	'NAME_LAB' 	=> '',
					   	'KET_LAB' 	=> "(".$mod_lab.")",
					));
				} 
				  
			}
			$rs_rad_lab->moveNext();
		}
	}
	else{
		$tpl->assign(array(
	   		'NO_RAD' 	=> '',
	   		'NAME_RAD' 	=> '',
	   		'KET_RAD' 	=> '',		   	
			'NO_LAB' 	=> '',
		   	'NAME_LAB' 	=> '',
		   	'KET_LAB' 	=> '',
		));								   			   	
	}   
	//end of iwenk
	
   $this->tpl =& $tpl;
  }/*}}}*/

  function sub_mcu_bedah_print($base)/*{{{*/
  {
   $tpl = $base->_get_tpl("mcu_bedah_print.html");
   $mpaid=$this->get_var('mpaid');
   $jns=$this->get_var('jenis');
   $this->info_rs($base, $tpl);
   $data_rec=unserialize($base->dbGetOne("SELECT data FROM mcu_pasien WHERE mpaid='{$mpaid}'"));
   
   $data=$data_rec[$jns];
   
   for($i=0;$i<=18;$i++)
   {
     $tpl->Assign('VCOL['.$i.']',$this->_get_print($data[$i]));
   }
   $tpl->Assign(array(
         'VNOREKMED' =>$this->_get_rm($base,$mpaid),
         'VMPAID'=>$mpaid,
         'VJNS'=>$jns,
         'SID'  =>MYSID,
         ));
   $this->tpl =& $tpl;
  }/*}}}*/
  
  function sub_mcu_obs_print($base)/*{{{*/
  {
   $tpl = $base->_get_tpl("mcu_obs_print.html");
   $mpaid=$this->get_var('mpaid');
   $jns=$this->get_var('jenis');
   
   $data_rec=unserialize($base->dbGetOne("SELECT data FROM mcu_pasien WHERE mpaid='{$mpaid}'"));
   
   $data=$data_rec[$jns];
   
   for($i=0;$i<=3;$i++)
   {
     $tpl->Assign('VCOL['.$i.']',$this->_get_print($data[$i]));
   }
   $tpl->Assign(array(
         'VNOREKMED' =>$this->_get_rm($base,$mpaid),
         'VMPAID'=>$mpaid,
         'VJNS'=>$jns,
         'SID'  =>MYSID,
         ));
   $this->tpl =& $tpl;
  }/*}}}*/

  function sub_mcu_gigi_print($base)/*{{{*/
  {
   $tpl = $base->_get_tpl("mcu_gigi_print.html");
   $mpaid=$this->get_var('mpaid');
   $jns=$this->get_var('jenis');
   
   $data_rec=unserialize($base->dbGetOne("SELECT data FROM mcu_pasien WHERE mpaid='{$mpaid}'"));
   
   $data=$data_rec[$jns];
   
   for($i=0;$i<=8;$i++)
   {
     $tpl->Assign('VCOL['.$i.']',$this->_get_print($data[$i]));
   }
   
   $img="<img border='0' src='?mod=mcu1&cmd=show_image_gigi&mpaid={$mpaid}&".MYSID."'>";
   
   $tpl->Assign(array(
         'VNOREKMED' =>$this->_get_rm($base,$mpaid),
         'VMPAID' => $mpaid,
         'VJNS'   => $jns,
         'SID'    => MYSID,
         'VIMG'   => ($data['is_img']=='t')?$img:'',
         ));
   $this->tpl =& $tpl;
  }/*}}}*/

  function sub_mcu_kar_print_old($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("mcu_kar_print.html");
    $tpl ->defineDynamicBlock(array('umur','choles','smoke','hdl','sys','risk'));
    $mpaid=$this->get_var('mpaid');
    $jns=$this->get_var('jenis');
    $this->info_rs($base, $tpl);
    $sql="SELECT data,regpid FROM mcu_pasien WHERE mpaid='{$mpaid}'";
    $rs=$base->dbquery($sql);
    
    $regpid=$rs->fields['regpid'];
    $data_rec=unserialize($rs->fields['data']);
    $data=$data_rec[$jns];
    
    $sql="SELECT EXTRACT(YEAR FROM age(b.reg_date, a.date_birth)) as umur,a.sex 
      FROM person a,regpatient b 
      WHERE a.pid=b.pid AND b.regpid='{$regpid}'"; 
    $rs=$base->dbquery($sql);

    $sex=$rs->fields['sex'];
    $age=$rs->fields['umur'];
    $point=0;

    // data base kardiologi  /*{{{*/
    //UMUR/*{{{*/
    $umur=array(
        'f'=>array(
          '20-34'=>-7,
          '35-39'=>-3,
          '40-44'=>0,
          '45-49'=>3,
          '50-54'=>6,
          '55-59'=>8,
          '60-64'=>10,
          '65-69'=>12,
          '70-74'=>14,
          '75-79'=>16,
          ),
        'm'=>array(
          '20-34'=>-9,
          '35-39'=>-4,
          '40-44'=>0,
          '45-49'=>3,
          '50-54'=>6,
          '55-59'=>8,
          '60-64'=>10,
          '65-69'=>11,
          '70-74'=>12,
          '75-79'=>13,
          )
        );/*}}}*/
    //CHOLESTEROL/*{{{*/
    $choles=array(
        'f' => array(
          '<160' => array(
            '20-39' => 0,
            '40-49' => 0,
            '50-59' => 0,
            '60-69' => 0,
            '70-79' => 0,
            ),
          '160-199' => array(
            '20-39' => 4,
            '40-49' => 3,
            '50-59' => 2,                  
            '60-69' => 1,
            '70-79' => 1,
            ),
          '200-239' => array(
            '20-39' => 8,
            '40-49' => 6,
            '50-59' => 4,
            '60-69' => 2,
            '70-79' => 1,
            ),
          '240-279' => array(
            '20-39' => 11,
            '40-49' => 8,
            '50-59' => 5,
            '60-69' => 3,
            '70-79' => 2,
            ),        
          '>280' => array(
            '20-39' => 13,
            '40-49' => 10,
            '50-59' => 7,
            '60-69' => 4,
            '70-79' => 2,
            ),
          ),
        'm' => array(
          '<160' => array(
            '20-39' => 0,
            '40-49' => 0,
            '50-59' => 0,
            '60-69' => 0,
            '70-79' => 0,
            ),
          '160-199' => array(
            '20-39' => 4,
            '40-49' => 3,
            '50-59' => 2,
            '60-69' => 1,
            '70-79' => 1,
            ),
          '200-239' => array(
            '20-39' => 7,
            '40-49' => 5,
            '50-59' => 3,
            '60-69' => 3,
            '70-79' => 0,
            ),
          '240-279' => array(
            '20-39' => 9,                 
            '40-49' => 6,
            '50-59' => 4,
            '60-69' => 2,
            '70-79' => 1,
            ),
          '>280' => array(
            '20-39' => 11,
            '40-49' => 8,
            '50-59' => 5,
            '60-69' => 3,
            '70-79' => 1,
            ),
          )
        );/*}}}*/
    //SMOKE/*{{{*/
    $smoke=array(
        'f' => array(
          'f' => array(
            '20-39' => 0,
            '40-49' => 0,
            '50-59' => 0,
            '60-69' => 0,
            '70-79' => 0,
            ),        
          't' => array(
            '20-39' => 9,
            '40-49' => 7,
            '50-59' => 4,
            '60-69' => 2,
            '70-79' => 1,
            ),
          ),        
        'm' => array(
          'f' => array(
            '20-39' => 0,
            '40-49' => 0,
            '50-59' => 0,
            '60-69' => 0,
            '70-79' => 0,
            ),
          't' => array(
            '20-39' => 8,
            '40-49' => 5,
            '50-59' => 3,
            '60-69' => 1,
            '70-79' => 1,
            ),                  
          )
        );/*}}}*/
    //HDL /*{{{*/
    $hdl=array(
        'f'=>array(
          '>60'   =>-1,
          '50-59' =>0,
          '40-49' =>1,
          '<40'   =>2,
          ),
        'm'=>array(
          '>60'   =>-1,
          '50-59' =>0,
          '40-49' =>1,
          '<40'   =>2,
          )
        );/*}}}*/
    //SYSTOLIC/*{{{*/
    $sys=array(
        'f'=>array(
          '<120'=>array(
            'untrea'=>0,
            'trea'=>0,
            ), 
          '120-129'=>array(
            'untrea'=>1,
            'trea'=>3,
            ), 
          '130-139'=>array(
            'untrea'=>2,
            'trea'=>4,
            ),
          '140-159'=>array(
            'untrea'=>3,
            'trea'=>5,
            ),
          '>160'=>array(
            'untrea'=>4,
            'trea'=>6,
            )
          ),
        'm'=>array(
          '<120'=>array(
            'untrea'=>0,
            'trea'=>0,
            ), 
          '120-129'=>array(
            'untrea'=>0,
            'trea'=>1,
            ), 
          '130-139'=>array(
            'untrea'=>1,
            'trea'=>2,
            ),
          '140-159'=>array(
            'untrea'=>1,
            'trea'=>2,
            ),
          '>160'=>array(
            'untrea'=>2,
            'trea'=>3,
            )
          )
        );/*}}}*/
    //RISK/*{{{*/
    $risk=array(
        'f'=>array(
          '<9'=>'<1',
          '9' =>'1',
          '10'=>'1',
          '11'=>'1',
          '12'=>'1',
          '13'=>'2',
          '14'=>'2',
          '15'=>'3',
          '16'=>'4',
          '17'=>'5',
          '18'=>'6',
          '19'=>'8',
          '20'=>'11',
          '21'=>'14',
          '22'=>'17',
          '23'=>'22',
          '24'=>'27',
          '25'=>'30',
          '>25'=>'>30'
          ),
        'm'=>array(
          '<0'=>'<1',
          '0' =>'1',
          '1'=>'1',
          '2'=>'1',
          '3'=>'1',
          '4'=>'1',
          '5'=>'2',
          '6'=>'2',
          '7'=>'3',
          '8'=>'4',
          '9'=>'5',
          '10'=>'6',
          '11'=>'8',
          '12'=>'10',
          '13'=>'12',
          '14'=>'16',
          '15'=>'20',
          '16'=>'25',
          '>17'=>'>30'
          )
        );/*}}}*/
    /*}}}*/

    //perhitungan kardiologi/*{{{*/
    //umur/*{{{*/
    $is_age=false;
    foreach($umur[$sex] as $k=>$v)
    {
      $bg="#E6E6E6";
      $prm=explode("-",$k);
      
      if(($age>=$prm[0])&&($age<=$prm[1]))
      {
        $is_age=true;
        $bg="#FF9999";
        $point += $v;
      }
      $tpl->assignDynamic('umur',array(
            'VBG'  =>$bg,
            'VUMUR'=>$k,
            'VPOUM'=>$v,
            ));
      $tpl->parseConcatDynamic('umur');
    }
    /*}}}*/ 
    //choles/*{{{*/
    foreach($choles[$sex] as $k=>$v)
    {
      $i=1;
      $is_choles=false;
      
      $prm=explode("-",$k);
      
      if(count($prm)==1)
      {
        if(substr($k,0,1)=='<')
        {
          if($data[0]<intval(str_replace('<','',$k)))$is_choles=true;
        }
        else
          if($data[0]>=intval(str_replace('>','',$k)))$is_choles=true;
      }
      else
        if(($data[0]>=$prm[0])&&($data[0]<=$prm[1]))$is_choles=true;
      
      foreach($v as $kk=>$vv)
      {
        $bg="#E6E6E6";
        
        if(($is_choles)&&(!empty($data[0])))
        {
          $prm_age=explode("-",$kk);
          if(($age>=$prm_age[0])&&($age<=$prm_age[1]))
          {
            $bg="#FF9999";
            $point+=$vv;
          }
        }
        
        $tpl->assignDynamic('choles',array(
              'VBG'=>$bg,
              'VBG'.$i=>$bg,
              'V'.$i  =>$vv
              ));
        $i++;
      }
      $tpl->assignDynamic('choles','VPARAM',$k);
      $tpl->parseConcatDynamic('choles');
    }/*}}}*/
    //smoke/*{{{*/
    foreach($smoke[$sex] as $k=>$v)
    {
      $i=1;
      $is_smoke=false;
      
      if(($data[1]=='Ya')&&($k=='t'))
        $is_smoke=true;
      elseif(($data[1]=='Tidak')&&($k=='f'))
        $is_smoke=true;
      
      foreach($v as $kk=>$vv)
      {
        $bg='#E6E6E6';
        if($is_smoke)
        {
          $prm_age=explode("-",$kk);
          if(($age>=$prm_age[0])&&($age<=$prm_age[1]))
          {
            $bg="#FF9999";
            $point+=$vv;
          }
        }
        
        $tpl->assignDynamic('smoke',array(
              'VBG'.$i=>$bg,
              'V'.$i=>$vv,
              ));
        $i++;
      }
      
      $tpl->assignDynamic('smoke','VPARAM',($k=='t')?'Smoke':'Non Smoke');
      $tpl->parseConcatDynamic('smoke');
    }/*}}}*/
    //hdl/*{{{*/
    foreach($hdl[$sex] as $k=>$v)
    {
      $bg="#E6E6E6";
      $prm=explode("-",$k);
      if(count($prm)==1)
      {
        if(substr($k,0,1)=='<')
        {
          if($data[2]<intval(str_replace('<','',$k)))
          {
            $bg="#FF9999";
            $point+=$v;
          }
        }
        else
        {
          if($data[2]>=intval(str_replace('>','',$k)))
          {
            $bg="#FF9999";
            $point+=$v;
          }
        }
      }
      else
      {
        if(($data[2]>=$prm[0])&&($data[2]<=$prm[1]))
        {
          $bg="#FF9999";
          $point+=$v;
        }
      }

      if(empty($data[2]))$bg="#E6E6E6";
      
      $tpl->assignDynamic('hdl',array(
            'VBG'   =>$bg,
            'VPARAM'=>$k,
            'V1'    =>$v,
            ));
      $tpl->parseConcatDynamic('hdl');
    }/*}}}*/ 
    //sys/*{{{*/
    foreach($sys[$sex] as $k=>$v)
    {
      $is_sys[1]=$is_sys[2]=false;
      $prm=explode("-",$k);
       
      if(count($prm)==1)
      {
        if(substr($k,0,1)=='<')
        {
          if($data[3]<intval(str_replace('<','',$k)))$is_sys[1]=true;
          if($data[4]<intval(str_replace('<','',$k)))$is_sys[2]=true;
        }
        else
        {
          if($data[3]>=intval(str_replace('>','',$k)))$is_sys[1]=true;
          if($data[4]>=intval(str_replace('>','',$k)))$is_sys[2]=true;
        }
      }
      else
      {
        if(($data[3]>=$prm[0])&&($data[3]<=$prm[1]))$is_sys[1]=true;
        if(($data[4]>=$prm[0])&&($data[4]<=$prm[1]))$is_sys[2]=true;
      }

      $i=1;
      foreach($v as $kk=>$vv)
      {
        $bg="#E6E6E6";
        if((($is_sys[1])&&(!empty($data[3])))||(($is_sys[2])&&(!empty($data[4]))))
        {
          $bg="#FF9999";
          $point+=$vv;
        }
        $tpl->assignDynamic('sys',array(
              'VBG'.$i=>$bg,
              'V'.$i  =>$vv,
              ));
        $i++;
      }
      $tpl->assignDynamic('sys','VPARAM',$k);
      $tpl->parseConcatDynamic('sys');
    }/*}}}*/
    //risk/*{{{*/
    foreach($risk[$sex] as $k=>$v)
    {
      $bg="#E6E6E6";
      if(substr($k,0,1)=='<')
      {
        if($point<intval(str_replace('<','',$k)))$bg="#FF9999";
      }
      elseif(substr($k,0,1)=='>')
      {
        if($point>=intval(str_replace('>','',$k)))$bg="#FF9999";
      }
      else
      {
        if($point==$k)$bg="#FF9999";
      }
      if(empty($data))$bg="#E6E6E6";
      $tpl->assignDynamic('risk',array(
            'VBG'   =>$bg,
            'VPARAM'=>$k,
            'V1'    =>$v,
            ));
      $tpl->parseConcatDynamic('risk');
    }/*}}}*/
     /*}}}*/
    
    if(!$is_age)$tpl->Assign(array(
          "umur"  =>"<tr><td colspan='2' align='center'>Data Tidak di Temukan</td></tr>",
          "choles"=>"<tr><td colspan='6' align='center'>Data Tidak di Temukan</td></tr>",
          "smoke" =>"<tr><td colspan='6' align='center'>Data Tidak di Temukan</td></tr>",
          ));
    
    for($j=0;$j<=9;$j++)
    {
      for($l=0;$l<=3;$l++)
      {
        $tpl->assign('VCOL['.$j.']['.$l.']',$this->_get_print($data[$j][$l]));
      }
      $tpl->assign('VCOL['.$j.']',$this->_get_print($data[$j]));
    }
    
    $srpt='';
    if($data[5][0]!='Ya')$srpt.="darting.innerHTML = \"\";";
    if($data[6][0]!='Ya')$srpt.="obat.innerHTML = \"\";";
    if($data[8][0]!='Ya')$srpt.="fisik.innerHTML = \"\";";
    $tpl->Assign(array(
         'VNOREKMED' =>$this->_get_rm($base,$mpaid),
          'VSRPT'=>$srpt,
          'VSEX'=>$this->get_sex($sex),
          'VUMR'=>$age,
          'VPOINT'=>(!empty($data))?$point:'',
          ));
    
    $this->tpl =& $tpl;
  }/*}}}*/
  
  function sub_mcu_kar_print($base)/*{{{*/
  {
   $tpl = $base->_get_tpl("mcu_kar_new_print.html");
   $mpaid=$this->get_var('mpaid');
   $jns=$this->get_var('jenis');
   /*
   $data_rec=unserialize($base->dbGetOne("SELECT data FROM mcu_pasien WHERE mpaid='{$mpaid}'"));
   $data_rec=unserialize($base->dbGetOne("SELECT data_cardiologist FROM mcu_pasien WHERE mpaid='{$mpaid}'"));
   
   $data=$data_rec[$jns];
   
   for($i=0;$i<=3;$i++)
   {
     $tpl->Assign('VCOL['.$i.']',$this->_get_print($data[$i]));
   }
   $tpl->Assign(array(
         'VNOREKMED' =>$this->_get_rm($base,$mpaid),
         'VMPAID'=>$mpaid,
         'VJNS'=>$jns,
         'SID'  =>MYSID,
         ));
	*/
   $data_rec=$base->dbGetOne("SELECT data_cardiologist FROM mcu_pasien WHERE mpaid='{$mpaid}'");
   $tpl->Assign(array(
         'VNOREKMED' =>$this->_get_rm($base,$mpaid),
         'VMPAID'=>$mpaid,
         'VJNS'=>$jns,
		 'DATA'=>str_replace('border="1"', 'border="0"', $data_rec),
		 //'DATA'=>$data_rec,
         'SID'  =>MYSID,
         ));
	
   $this->tpl =& $tpl;
  }/*}}}*/
  
  function sub_mcu_rad_print($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("mcu_rad_print2.html");
    $tpl ->defineDynamicBlock('rad');
    $regpid=$this->get_var('regpid');
    
    $sql="select b.jenis_periksa,a.diagnosa FROM radiologi_order a,radiologi_setup b
      WHERE a.rsid=b.rsid AND a.regpid='{$regpid}'";
    $rs=$base->dbquery($sql); 
    while(!$rs->EOF)
    {
      $tpl->assignDynamic('rad',array(
            'VJNS'=>$this->_get_print($rs->fields['jenis_periksa']),
            'VDIAG'=>$this->_get_print($rs->fields['diagnosa']),
            ));
      $rs->moveNext();
      $tpl->parseConcatDynamic('rad');
    }
    $mpaid=$this->get_var('mpaid');
    $tpl->Assign('VNOREKMED',$this->_get_rm($base,$mpaid));
    $this->tpl =& $tpl;
  }/*}}}*/
  
	function sub_mcu_lab_print($base)/*{{{*/
	{
      $mpaid=$this->get_var('mpaid');     
      $max_row = $this->max_prow;
      $mytpl = $base->_get_tpl('print_tpl.html');
      $mytpl->defineDynamicBlock('page');

      $tpl = $base->_get_tpl('mcu_lab_print2.html');
     // $tpl = $base->_get_tpl('laboratorium_list_order_detail_printable.html');
      $regpid=$this->get_var('regpid');
      $d = new DateParse;
      //$locid = @intval($this->Q['locid']);
			$locid=$base->dbGetOne("SELECT locid FROM lab_order_chem WHERE regpid='{$regpid}'");
      $tpl1 =& $tpl->defineDynamicBlock('row_group');
      $tpl2 =& $tpl1->defineDynamicBlock('row_kat');
      $tpl->defineDynamicBlock('bawah');

      $sql_group = "SELECT e.lpgid,e.lpgrname FROM lab_order_chem_detail a,lab_order_chem b,lab_test_param
                           c,lab_paramgroup e
                    WHERE a.locid=b.locid AND a.ltpid=c.ltpid AND c.lpgid=e.lpgid AND a.locid='$locid' group by e.lpgid,e.lpgrname ";
      $rs = $base->dbQuery($sql_group);

      $sql_param = "SELECT a.lodid,a.locid,b.finish_date,b.finish_note,c.median,c.lo_critical,c.hi_critical,c.ltpid,e.lpgrname,d.lpname,a.result,d.lpsatuan ,d.data,d.nreff,a.subdata
        FROM lab_order_chem_detail a,lab_order_chem b,lab_test_param c,lab_param d,lab_paramgroup e
        WHERE a.locid=b.locid AND a.ltpid=c.ltpid AND c.lpid=d.lpid AND c.lpgid=e.lpgid AND a.locid='$locid' and c.lpgid='%d'
        ORDER BY c.urutan,LOWER(d.lpname)";

      if($rs->EOF)
      {
        $tpl->assign('row_group','');
      }

      $no_res = '1';

			$z = 0;
      while(!$rs->EOF)
      {
        $sqly = sprintf($sql_param,@intval($rs->fields['lpgid']));
        $rs1 = $base->dbquery($sqly);
        $note = nl2br($rs1->fields['finish_note']);
        $tpl->Assign('VNOTE',$note);

        $tpl->assignDynamic('row_group',array(
              'VNAMA_GROUP' =>  $rs->fields['lpgrname'],
              'TOP'     =>$top,
              'BETWEEN'=>$between
              ));

        if($rs1->EOF)
        {
            $tpl1->assign('row_kat','');
        }

        while(!$rs1->EOF)
        {
            $rowsub = '';
            $dat = @unserialize($rs1->fields['data']);
            $res = @unserialize($rs1->fields['subdata']);
            if (is_array($dat)) // punya sub param
            {
              $jml_baris = 0;
              if (is_array($data['txttitle']))
              {
                $jml_baris = count($data['txttitle']);
              }
              $rowsub = $this->_mcu_process_sub_param($base,$rs1->fields['lodid'],$dat,$res,true,$no_res);
            }

            $tobe = $rowsub;
            if (is_array($tobe))
            {
              $rowsub = $tobe['ret'];
            }

//die($tobe);
            if (($no_res >= $this->max_prow) && is_array($tobe))
            {
            $tpl1->assignDynamic('row_kat',array(
              'VRESULT'     => '',
              'VNO_PARAM'   => '',
              'VFINISH'     => '',
              'VNORMAL'     => '',
              'VNAMA_PARAM' => '(lihat halaman berikutnya) ',
              'VSATUAN'     => '',
              'VNAMA_KAT'   => '',
              'VLODID'      => '',
              'VNO'         => $no_res,
              'TOP'         => $top,
              'BETWEEN'     => $between,
              'ROWSUB'      => $rowsub,
                              ));

            }
            else
            {

            $tpl1->assignDynamic('row_kat',array(
              'VRESULT'     => nl2br($rs1->fields['result']),
              'VNO_PARAM'   =>$rs1->fields['ltpid'],
              'VFINISH'     =>$finish,
              'VNORMAL'     =>$rs1->fields['nreff'],
              'VNAMA_PARAM' =>$rs1->fields['lpname'],
              'VSATUAN'     =>$rs1->fields['lpsatuan'],
              'VNAMA_KAT'   =>$rs1->fields['lpgrname'],
              'VLODID'      =>$rs1->fields['lodid'],
              'VNO'         =>$no_res,
              'TOP'         =>$top,
              'BETWEEN'   =>$between,
              'ROWSUB'    =>$rowsub,
                              ));

            }
            $tpl1->parseConcatDynamic('row_kat');
//echo($no_res);
            //======TODO: try to make function on this ...
            if (($no_res >= $this->max_prow) && is_array($tobe))
            {
//							die("TEST: yes .$no_res");
              $this->_curline = 0;
          $tpl->parseConcatDynamic('row_group');
          $tpl2->emptyparsedpage();
          $tpl->assignDynamic('bawah',array('TES'=>''));
          $tpl->parseConcatDynamic('bawah');
          $tpl->assign('PINHAL','<br class="pbreak">&nbsp;<br>');
          //$tpl->parseConcatDynamic('row_group');
          //$tpl2->emptyparsedpage();
          $mytpl->assignDynamic('page','HALAMAN',$tpl->parsedPage());
          $mytpl->parseConcatDynamic('page');

					$tpl = '';
          $tpl = $base->_get_tpl('mcu_lab_print2.html');
          //$tpl = $base->_get_tpl('laboratorium_list_order_detail_printable.html');


          $tpl1 =& $tpl->defineDynamicBlock('row_group');
          $tpl2 =& $tpl1->defineDynamicBlock('row_kat');
          $tpl->defineDynamicBlock('bawah');

          $no_res='1';

          $tpl->Assign('VNOTE',$note);
          $tpl->assignDynamic('row_group',array(
            'VNAMA_GROUP' =>  $rs->fields['lpgrname'],
            'TOP'     =>$top,
            'BETWEEN'=>$between
            ));

//====loop 2
              $rowsub = $this->_mcu_process_sub_param($base,$rs1->fields['lodid'],$dat,$res,true,$no_res,$tobe['offset1'],$tobe['offset2']);

              $tobe = $rowsub;
              if (is_array($tobe))
              {
                $rowsub = $tobe['ret'];
              }
              if (is_array($tobe))
              {
                $rowsub = $tobe['ret'];
              }
              $tpl1->assignDynamic('row_kat',array(
                'VRESULT'     => nl2br($rs1->fields['result']),
                'VNO_PARAM'   =>$rs1->fields['ltpid'],
                'VFINISH'     =>$finish,
                //'VNORMAL'     =>$rs1->fields['lo_critical']." - ".$rs1->fields['hi_critical'],
                //'VNORMAL'     =>$rs1->fields['median'],
                'VNORMAL'     =>$rs1->fields['nreff'],
                'VNAMA_PARAM' =>$rs1->fields['lpname'],
                'VSATUAN'     =>$rs1->fields['lpsatuan'] ,
                'VNAMA_KAT'   =>$rs1->fields['lpgrname'],
                'VLODID'      =>$rs1->fields['lodid'],
                'VNO'         =>$no_res,
                'TOP'         =>$top,
                'BETWEEN'   =>$between,
                'ROWSUB'    =>$rowsub,
                              ));
              $tpl1->parseConcatDynamic('row_kat');



            }


            $rs1->moveNext();
            $no_res++;
          }//end while row_kat
				$no_res++;

				$z++;

          $tpl->parseConcatDynamic('row_group');
        $tpl2->emptyparsedpage();
        $rs->moveNext();
		$tpl->Assign('VNOREKMED',$this->_get_rm($base,$mpaid));
        if (($no_res==$max_row) && (!$rs->EOF))//pindah hal
        {
          //$tpl->assignDynamic('bawah',array('X'=>''));
          $tpl->assignDynamic('bawah',array('TES'=>''));
          $tpl->parseConcatDynamic('bawah');
          $tpl->assign('PINHAL','<br class="pbreak"><br>');
          //$tpl->parseConcatDynamic('row_group');
          //$tpl2->emptyparsedpage();
          $mytpl->assignDynamic('page','HALAMAN',$tpl->parsedPage());
          $mytpl->parseConcatDynamic('page');

          $tpl = $base->_get_tpl('mcu_lab_print2.html');
          //$tpl = $base->_get_tpl('laboratorium_list_order_detail_printable.html');


          $tpl1 =& $tpl->defineDynamicBlock('row_group');
          $tpl2 =& $tpl1->defineDynamicBlock('row_kat');
          $tpl->defineDynamicBlock('bawah');

          $no_res='1';
        }//end pindah hal

        $no_res++;
      } //end while row_group

      if ($no_res < $max_row)
      {
        $sisa = $max_row - $no_res + $z;
        $sisa=$sisa - 5;//echo $sisa;echo $no_res;
				if ($this->is_multi == 't')
				{
					$sisa = $sisa + 3;
				}
        for($n=0;$n<=$sisa;$n++)
        {
          $tpl->assignDynamic('bawah',array('TES'=>""));
          $tpl->parseConcatDynamic('bawah');
        }//end for
      }
			else
			{
          $tpl->assign('bawah',"");
			}
      $tpl->assign('PINHAL','');
      $tpl->Assign('VNOREKMED',$this->_get_rm($base,$mpaid));

      $mytpl->assignDynamic('page','HALAMAN',$tpl->parsedPage());
      $mytpl->parseConcatDynamic('page');
      $this->tpl = $mytpl;

    }/*}}}*/

 function _mcu_process_sub_param($base,$lodid,$data,$result,$is_printable,&$no_res,$offset1=0,$offset2=0)/*{{{*/
    {
      //echo "TEST: awal $no_res <br>\r\n";
      if (!is_array($data)) return;
      if (!is_array($result)) $result = array();
      //if (!$is_printable) $tpl =& $base->_get_tpl('row_lab_result_view.html');
      //else $tpl =& $base->_get_tpl('row_lab_result_printable.html');
      $tpl =& $base->_get_tpl('mcu_row_lab_result.html');
      $tpl->defineDynamicBlock(array('row'));
      $jml_col = $data['jml_col'];
      $rows = $data['rowtitle'];
      $txts = $data['txttitle'];
      $cols = $data['coltitle'];
      $refs = $data['reftitle'];

      $old_offset1 = $offset1;
      $old_offset2 = $offset2;
      $old_nores = $no_res;
      $loop1 = 0;
      $no_res++;

      //itung dulu jumlah total baris nya ...
      foreach ($rows as $k=>$v)
      {
        $loop1++;
        if ($offset1 > 0)
        {
          if ($loop1 < $offset1) continue;
        }

        $loop2 = 0;
        $inp = '';
        for ($j=1;$j<=($jml_col);$j++)
        {
          $loop2++;
          if ($offset2 > 0)
          {
            if ($loop2 < $offset2) continue;
            else $offset2 = 0;
          }

          if ($jml_col < 2) $ket == '';
          else $ket = $cols[$j];

          $sat = $txts[$k];
          $ref = $refs[$k];

          //quick hack
          if ($j>1 && $j==$jml_col) continue;

          if($no_res % 2 != '0'){
              $top = ($no_res % 2 == '0')? 'top2' : 'top1';
              $between = ($no_res % 2 == '0')? 'between22' : 'between1';
          }else{
              $top = ($no_res % 2 == '0')? 'top2' : 'top1';
              $between = ($no_res % 2 == '0')? 'between22' : 'between1';
          }

          $no_res++;
          if ($no_res >= $this->max_prow) break;
        }
        if ($no_res >= $this->max_prow) break;
      }

      if ($no_res >= $this->max_prow) // ga cukup ...
      {
        //isi kosong ..
        for ($x = 0;$x <= ($this->max_prow - $old_nores);$x++)
        {
					$this->is_multi = 't';
//        echo("GA CUKUP $x : $no_res : $old_nores <br>\r\n");
          if($x % 2 != '0'){
              $top = ($x % 2 == '0')? 'top2' : 'top1';
              $between = ($x % 2 == '0')? 'between22' : 'between1';
          }else{
              $top = ($x % 2 == '0')? 'top2' : 'top1';
              $between = ($x % 2 == '0')? 'between22' : 'between1';
          }

          $tpl->AssignDynamic('row', array(
                      'VDIS'=>'display:none',
                      'INP' => $inp,
                      'VRESULT'       => '&nbsp;',
                      'VCAT_RESULT'   =>'',
                      'VNO_PARAM'     =>'',
                      'VNAMA_PARAM'   =>'&nbsp;',
                      'VNAMA_KAT'=>'',
                      'VNORMAL'=>'',
                      'VSATUAN'=>'',
                      'VLODID'    =>'',
                      'VNO'       =>'',
                      'NO'        => '',
                      'TOP'         =>$top,
                      'BETWEEN'   =>$between,
                            ));
          $tpl->parseConcatDynamic('row');
          $this->_curline++;
        }
        $offset1 = $old_offset1;
        $offset2 = $old_offset2;
        $ret = $tpl->parsedPage();
        $ret = array('ret'=>$ret,'offset1'=>0,'offset2'=>0);
        return $ret;
      }

      //sampai sini baru parse templatenya

      $offset1 = $old_offset1;
      $offset2 = $old_offset2;
      $no_res = $old_nores;
      $loop1 = 0;
      $no_res++;

      foreach ($rows as $k=>$v)
      {
        $loop1++;
        if ($offset1 > 0)
        {
          if ($loop1 < $offset1) continue;
        }

        $loop2 = 0;
        $inp = '';
        for ($j=1;$j<=($jml_col);$j++)
        {
          $loop2++;
          if ($offset2 > 0)
          {
            if ($loop2 < $offset2) continue;
            else $offset2 = 0;
          }

          if ($jml_col < 2) $ket == '';
          else $ket = $cols[$j];

          $sat = $txts[$k];
          $ref = $refs[$k];

          //quick hack
          if ($j>1 && $j==$jml_col) continue;

          if($no_res % 2 != '0'){
              $top = ($no_res % 2 == '0')? 'top2' : 'top1';
              $between = ($no_res % 2 == '0')? 'between22' : 'between1';
          }else{
              $top = ($no_res % 2 == '0')? 'top2' : 'top1';
              $between = ($no_res % 2 == '0')? 'between22' : 'between1';
          }


          $inp = "&nbsp;{$result[$k][$j]}";
          $tpl->AssignDynamic('row', array(
                      'VDIS'=>'',
                      'INP' => $inp,
                      'VRESULT'       => nl2br($result[$k]),
                      'VCAT_RESULT'   =>'',
                      'VNO_PARAM'     =>'',
                      'VNAMA_PARAM'   =>" &nbsp; &nbsp; &nbsp;&nbsp; $v : $ket",
                      'VNAMA_KAT'=>'',
                      'VNORMAL'=>$ref,
                      'VSATUAN'=>$sat,
                      'VLODID'    =>$lodid,
                      'VNO'       =>$k,
                      'NO'        => $k,
                      'TOP'         =>$top,
                      'BETWEEN'   =>$between,
                            ));
          $tpl->parseConcatDynamic('row');
          $this->_curline++;
          $no_res++;
          if ($no_res >= $this->max_prow) break;
        }
        if ($no_res >= $this->max_prow) break;
      }

      $no_res++;
      $ret = $tpl->parsedPage();
//      echo "TEST: akhir $no_res <br>\r\n";

      if ($no_res >= $this->max_prow) //mungkin ga ya ?
      {
        $ret = array('ret'=>$ret,'offset1'=>$loop1,'offset2'=>$loop2);
      }
      return $ret;

		}/*}}}*/
	
  function sub_mcu_print_all($base)/*{{{*/
  {
		#$base->db->debug = true;
    	$tpl = $base->_get_tpl("mcu_print_all2.html");
    	$tpl ->defineDynamicBlock('row');
    	$mpaid=$this->get_var('mpaid');
    	$regpid=$this->get_var('regpid');
    
    	$sql="SELECT a.mmid FROM mcu_paket_d a,mcu_paket b,mcu_pasien c,mcu_module d 
      		WHERE a.mpid=b.mpid AND b.mpid=c.mpid AND a.mmid = d.mmid AND d.is_form='t' AND c.mpaid='{$mpaid}'
		ORDER BY mmid";
    	$rs=$base->dbquery($sql);
	#echo $sql;
    	/*sub_mcu_riwayat_print dan sub_mcu_cover tidak ditampilkan*/
    	//$a=array('sub_mcu_cover','sub_mcu_person_print','sub_mcu_riwayat_print');
	
	$a=array('sub_mcu_person_print');
    	foreach($a as $k=>$v){
      		$this->$v($base);
      		$tplx = $this->tpl;
      		$tpl->assignDynamic('row','VMOD',$tplx->parsedPage());
      		$tpl->parseConcatDynamic('row');
    	}

    while(!$rs->EOF)
    {
      $this->P['jenis']=$rs->fields['mmid'];
  
      switch($rs->fields['mmid'])
      {
			/*
			case 0:$sub="sub_mcu_obgyn_print";break;
			case 1:$sub="sub_mcu_fisik_print";break;
			case 2:$sub="sub_mcu_gigi_print";break;
			#case 3:$sub="sub_mcu_mata_print";break; // gizi
			#case 4:$sub="sub_mcu_tht_print";break; 
			case 4:$sub="sub_mcu_inter_print";break; // internist view
			#case 5:$sub="sub_mcu_kar_print";break;
			case 5:$sub="sub_mcu_inter_print";break; // internist view
			#case 6:$sub="sub_mcu_neu_print";break;
			case 6:$sub="sub_mcu_obs_print";break; // obsgyn
			#case 7:$sub="sub_mcu_bedah_print";break;
			case 7:$sub="sub_mcu_obs_print";break; // obsgyn -> gigi
			case 8:$sub="sub_mcu_lab_print";break;
			case 9:$sub="sub_mcu_rad_print";break;
			#case 10:$sub="sub_mcu_ekg_print";break;
			case 10:$sub="sub_mcu_obs_print";break; // obsgyn
			#case 11:$sub="sub_mcu_obs_print";break;
			case 11:$sub="sub_mcu_kar_print";break; // kardiologi <- obsgyn
			//case 14:$sub="sub_mcu_inter_print";break;
			*/
			case 0:$sub="sub_mcu_obgyn_print";break;
			case 1:$sub="sub_mcu_fisik_print";break;
			//
			//
			case 4:$sub="sub_mcu_inter_print";break;
			case 5:$sub="sub_mcu_inter_print";break;
			//case 6:$sub="sub_mcu_obs_print";break;
			case 6:$sub="sub_mcu_kar_print";break;
			case 7:$sub="sub_mcu_gigi_print";break;
			case 8:$sub="sub_mcu_lab_print";break;
			case 9:$sub="sub_mcu_rad_print";break;
			case 10:$sub="sub_mcu_kar_print";break;
			case 11:$sub="sub_mcu_gigi_print";break;
			//
			//
			//
			//
			//
      }
	 # echo $rs->fields['mmid'].' == '.$sub.'<br><br>';
      $this->$sub($base);
      $tplx = $this->tpl;
      $tpl->assignDynamic('row','VMOD',$tplx->parsedPage());
      $tpl->parseConcatDynamic('row');
      $rs->moveNext();
    }
	
	// fasilitas other
	$this->sub_mcu_other_print($base);
    	$tplx = $this->tpl;
    	$tpl->assignDynamic('row','VMOD',$tplx->parsedPage());
    	$tpl->parseConcatDynamic('row');
    
	// UNTUK kesimpulan dan saran
   	$this->sub_mcu_simpul_print($base);
    	$tplx = $this->tpl;
    	$tpl->assignDynamic('row','VMOD',$tplx->parsedPage());
    	$tpl->parseConcatDynamic('row');

    $this->tpl =& $tpl;
  }/*}}}*/
  
  function sub_mcu_other_print($base)
  {
  	$tpl = $base->_get_tpl('mcu_other_print.html');
	$mpaid=$this->get_var('mpaid');
   	$sql = "SELECT data_ekg, treadmill_test, other_h, other_d FROM mcu_pasien WHERE mpaid=".$mpaid;
	$rs = $base->dbQuery($sql);
	
	$tpl->Assign(array(
	 'VMPAID'	=>	$mpaid,
	 'VJNS'		=>	$jns,
	 'EKG'		=>	$rs->fields['data_ekg'],
	 'TREAD'	=>	$rs->fields['treadmill_test'],
	 'OTHER_H'	=>	$rs->fields['other_h'],
	 'OTHER_D'	=>	$rs->fields['other_d'],
	 'SID'  	=>	MYSID,
	 ));
  	$this->tpl =& $tpl;
  }

  function sub_mcu_buttons_print($base)/*{{{*/
  {
    $tpl = $base->_get_tpl("mcu_buttons_print.html");
	$tpl->assign('Tutup', $base->getLang('Tutup'));
    $this->tpl =& $tpl;
  }/*}}}*/

/* sub_mcu_cover tidak dipakai*/
  function sub_mcu_cover($base)/*{{{*/ 
  {
    $tpl = $base->_get_tpl("mcu_cover.html");
    
    $regpid=$this->get_var('regpid');
    $sql = "SELECT a.pid,a.name_real,a.name_marga FROM person a,regpatient b WHERE a.pid=b.pid AND b.regpid={$regpid}";
    $rs = $base->dbquery($sql);
    
    $tpl->assign(array(
          'VNOREKMED'     => $this->get_medical_record_id($rs->fields['pid']),
          'VNAMA_PASIEN'  => ucwords($rs->fields['name_real']),
          'NAMA_MARGA'    => $rs->fields['name_marga'] ? ", {$rs->fields['name_marga']}" : "&nbsp;",
          ));
    $this->tpl =& $tpl;
  }/*}}}*/

  function _get_print($str)/*{{{*/
  {
    $str1=nl2br($str);
    return $str1;
  }/*}}}*/

  function _get_rm($base,$mpaid)/*{{{*/
  {
    $sql="SELECT a.pid FROM regpatient a,mcu_pasien b WHERE a.regpid=b.regpid AND b.mpaid='{$mpaid}'";
    $rm=$this->get_medical_record_id($base->dbGetOne($sql));
    
    return $rm;
  }/*}}}*/
  
  // oedjang....................
   function sub_mcu_ltk($base)/*{{{*/
  {
	$tpl = $base->_get_tpl("lap_ltk_mcu.html");
	$mpid=$this->get_var('mpid');
	$dp=new dateparse;

	$sql="select '[All]' as paket_name,-1 as mpid UNION select paket_name as paket_name,mpid as mpid from mcu_paket order by mpid";
	$rscombo=$base->db->Execute($sql);
	$tpl->assign(array(
				    	'MPID'	=> $rscombo->GetMenu2('mpid',$mpid,false,0,''),
					));
	
	$tpl->defineDynamicBlock('row');
	$tgl=$this->fill_date_options($base,$tpl);
	$tpl->assign(array(
					'D'           => $tgl['prd']['optd'],
					'M'           => $tgl['prd']['optm'],
					'Y'           => $tgl['prd']['opty'],
					'D2'          => $tgl['prd']['optd2'],
					'M2'          => $tgl['prd']['optm2'],
					'Y2'          => $tgl['prd']['opty2']
					));
					
	if ($mpid==''){
		$tpl->assign('row',"<tr><td colspan='5'></td></tr>");
		$tpl->assign(array(
						 'VDATE'=>"<tr><td colspan='5'></td></tr>",
						 'VJUDUL'=>"<tr><td colspan='5'></td></tr>",
						 'VJML'=>"<tr><td colspan='5'></td></tr>",
						 ));
	 }
		
	else{	
			$start=$tgl['start'];
			$end=$tgl['end'];
			$mpid_d=$this->get_var('mpid');
			if ($mpid_d <>-1){
					$sql="select a.pid,a.reg_date,b.name_real,c.mpid,c.paket_name,c.tarif from regpatient a,person b ,mcu_paket c,mcu_pasien d where 
							a.pid=b.pid  and a.regpid=d.regpid and  c.mpid='{$mpid_d}' and c.mpid=d.mpid AND date(a.reg_date) >= '{$start}' AND date(a.reg_date) <= '{$end}' order by a.reg_date";
				}				
			else{
					$sql="select a.pid,a.reg_date,b.name_real,c.mpid,c.paket_name,c.tarif from regpatient a,person b ,mcu_paket c,mcu_pasien d where 
						a.pid=b.pid  and a.regpid=d.regpid and c.mpid=d.mpid AND date(a.reg_date) >= '{$start}' AND date(a.reg_date) <= '{$end}' order by a.reg_date";
				}
		
			$rs=$base->db->Execute($sql);
			
			if ($rs->EOF)
				{
					$tpl->assign('row',"<tr><td colspan='5'></td></tr>");
					$tpl->assign(array(
						 'VDATE'=>"<tr><td colspan='5'></td></tr>",
						 'VJUDUL'=>"<tr><td colspan='5'></td></tr>",
						 'VJML'=>"<tr><td colspan='5'></td></tr>",
						 ));
				}
			else
			{  $i=1;
				if ($mpid_d==-1) {
				$tpl->assign(array(
						 'VDATE'=>$dp ->dbtstamp2string($start).'   -   '.$dp ->dbtstamp2string($end),
						 'VJUDUL'=>"Nama Paket : All " ));
				}
				else {
				$tpl->assign(array(
						 'VDATE'=>$dp ->dbtstamp2string($start).'   -   '.$dp ->dbtstamp2string($end),
						 'VJUDUL'=>"Nama Paket :  ".$base->dbgetone("select paket_name from mcu_paket where mpid='$mpid_d'"),
						 ));}
						 
				
				while (!$rs->EOF){
					$tpl->assignDynamic('row',array(
						'VNO'			=>  $i,
						'VTGL'			=> $dp ->dbtstamp2string($rs->fields['reg_date']),
						'VNORM'			=> $this-> get_medical_record_id($rs->fields['pid']),
						'VNAMA'			=> ucwords($rs->fields['name_real']),
						'VNAMAP'		=> $rs->fields['paket_name'],
						'VPAKET'		=> $this->format_money($base,$rs->fields['tarif']),
						));
					$tpl->parseConcatDynamic('row');
					$JML=$JML + $rs->fields['tarif'];
					$i++;
					$rs->MoveNext();
					}
					$tpl->assign(array(
					   'VJML'			=>$this->format_money($base,$JML) ));
			}
				
		}		
	$this->tpl =& $tpl;	
  } /*}}}*/ 
    ///===========date prinvate===============
function fill_date_options($base,&$tpl)/*{{{*/
  {
    $dp = new dateparse;
    $d2= $this->get_var('d2',date('d'));
    $m2= $this->get_var('m2',date('m'));
    $y2= $this->get_var('y2',date('Y'));
    $d = $this->get_var('d',$d2);
    $m = $this->get_var('m',$m2);
    $y = $this->safe_get_date_var('y',$y2);

	$prd = array();
	
    $prd['optd'] = $optd  = $dp->get_combo_option_date($d);
    $prd['optm'] = $optm  = $dp->get_combo_option_month($m);
    $prd['opty'] = $opty  = $dp->get_combo_option_year($y,date('Y')-5,date('Y')+1);
    $prd['optd2'] = $optd2 = $dp->get_combo_option_date($d2);
    $prd['optm2'] = $optm2 = $dp->get_combo_option_month($m2);
    $prd['opty2'] = $opty2 = $dp->get_combo_option_year($y2,date('Y')-5,date('Y')+1);

		$a=date ("z", mktime (0,0,0,$m,$d,$y));
		$b=date ("z", mktime (0,0,0,$m2,$d2,$y2));

		$diff = mktime (0,0,0,$m2,$d2,$y2) - mktime (0,0,0,$m,$d,$y); 
		
		$week = intval(strftime("%U",$diff));  

		if($y2!=$y){
			$c=(((365-$a)+$b)+(($y2-$y-1)*365))+1;
		}else{
			$c=($b-$a)+1;
		}
    return array('start'=>"$y-$m-$d",'end'=>"$y2-$m2-$d2",'wkt'=>$c,'week'=>$week,'prd'=>$prd);
  }/*}}}*/

	//luthfi try  
	function sub_tag_mcu($base)/*{{{*/
  	{  
	    $cetak = $this->get_var('cetak');
		if ($cetak!='')
		{
			$tpl = $base->_get_tpl("print_lap_tag_mcu.html");
		}
		else
		{
			$tpl = $base->_get_tpl("lap_tag_mcu.html");
		}
		$tpl->defineDynamicBlock('row');
		$ifirm_id = $this->get_var('ifirm_id');
		$dp = new dateparse;
		
		$d	= $this->get_var('d',1);				
		$m	= $this->get_var('m',date("m"));		
		$y	= $this->get_var('y',date("Y"));		
		$dd	= $this->get_var('dd',date("d",mktime(0,0,0,$m+1,$d-1,$y)));
		$mm	= $this->get_var('mm',date("m"));
		$yy	= $this->get_var('yy',date("Y"));
		
		// CEK tanggal di kanan
		$check_range = date("d",mktime(0,0,0,$mm,$dd,$yy));
		if($dd != $check_range) // jika tanggal tidak ada
		{
			$dd = date("d",mktime(0,0,0,$m+1,$d-1,$y)); // UBAH value $dd ke tanggal yg mungkin
		}
		$start = $y."-".$m."-".$d;
		$end = $yy."-".$mm."-".$dd;
		
		// SQL below by dadan
		$sql = "SELECT 	date(b.reg_date) as reg_date, e.ifirm_name
						, f.mpid, g.tarif, g.paket_name
						,(SELECT COUNT(x.regpid)
						FROM   regpatient x,mcu_pasien y, mcu_paket z
						WHERE  x.regpid=y.regpid
							   AND x.ifirm_id=e.ifirm_id
							   AND date(x.reg_date)=date(b.reg_date)
							   AND z.mpid=g.mpid) as total_patient
						,(SELECT SUM(z.tarif)
						FROM   regpatient x,mcu_pasien y, mcu_paket z
						WHERE  x.regpid=y.regpid
							   AND x.ifirm_id=e.ifirm_id
							   AND date(x.reg_date)=date(b.reg_date)
							   AND z.mpid=g.mpid) as total_bill_firm
				FROM 	regpatient b, mcu_firm_d c, mcu_firm d,insurance_firm e
					   ,mcu_pasien f,mcu_paket g
				WHERE	c.regpid=b.regpid AND d.mcfid=c.mcfid AND e.ifirm_id=d.ifirm_id
						AND f.regpid=b.regpid AND f.mpid=g.mpid
						AND date(b.reg_date) BETWEEN '".$start."' AND '".$end."'";
		if($ifirm_id != '')
			$sql .= " AND e.ifirm_id=".$ifirm_id."
					";
			
		$sql .= " GROUP BY e.ifirm_id,e.ifirm_name,date(b.reg_date),f.mpid,g.tarif,g.paket_name,total_bill_firm,total_patient
				";
				#echo $sql;
		$rs = $rs2 = $base->dbQuery($sql);
		if($rs->EOF)
		{
			$tpl->assign('row' , '<tr align="center"><td colspan="10">Data Tidak Ditemukan</td></tr>');
		}
		
		$no = 1;
		while(!$rs->EOF)
		{
			if($firm_name != $rs->fields['ifirm_name'])
			{
				$firm_name = $rs->fields['ifirm_name'];
				$sum_firm = 0;
			}
			else
				$firm_name = '';
				
			$rs2->movenext();
			$sum_firm += $rs->fields['total_bill_firm'];
			if($rs2->fields['ifirm_name'] != $rs->fields['ifirm_name'])
			{
				$total_firm = '	<tr bgcolor="#E6E6E6">
									<td>&nbsp;</td>
									<td colspan="5" align="right"><strong>Total '.$rs->fields['ifirm_name'].'</strong></td>
									<td align="right"><strong>'.$this->format_money2($base,$sum_firm).'</strong></td>
								</tr>';
				$total_all += $sum_firm;
			}
			else
				$total_firm = '';
				
			$tgl_reg = explode(" ",$rs->fields['reg_date']);
			$tpl->assignDynamic('row',array(
				'VNO'				=> $no,
				'VPRSHN'			=> $firm_name,
				'VTGL'				=> $dp->isodate2string($tgl_reg[0]),
				'VJUMPASIEN'		=> $rs->fields['total_patient'],
				'VNAMAP'			=> $rs->fields['paket_name'],
				'VTARIF_PAKET'		=> $this->format_money2($base,$rs->fields['tarif']),
				'VJUM_TARIF_PAKET'	=> $this->format_money2($base,$rs->fields['total_bill_firm']),
				'VTOTAL_FIRM'		=> $total_firm,
				
			));				
			$tpl->parseConcatDynamic('row');
			$rs->movenext();
			$no++;
		}
		
		$sql = "SELECT 	a.ifirm_name,a.ifirm_id
				FROM 	insurance_firm a, mcu_firm b
				WHERE 	a.ifirm_id=b.ifirm_id";
		$rs  = $base->dbQuery($sql);
		$cb_firm = $rs->GetMenu2('ifirm_id',$ifirm_id,$blank1stItem=true,$multiple=false,$size=0, $selectAttr='class="textbox"');
		$tpl->assign(array(
			'VIFIRM_ID'	=> $cb_firm,
			'D'			=> $dp->get_combo_option_date($date1[0]),
			'M'			=> $dp->get_combo_option_month_long($m),
			'Y'			=> $dp->get_combo_option_year($y,$y-5,$y+5),
			'DD'		=> $dp->get_combo_option_date($dd),
			'MM'		=> $dp->get_combo_option_month_long($mm),
			'YY'		=> $dp->get_combo_option_year($yy,$yy-5,$yy+5),
			'VJML'		=> $this->format_money($base,$total_all),
		));
		
		$this->tpl =& $tpl;	
  	}/*}}}*/
	
    function safe_get_date_var($what,$def)/*{{{*/
  {
    $d = $this->get_var($what,$def);
    if ($d > $def) $d = $def;
    return $d;
  }/*}}}*/
  // oedjang^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^
}
?>
