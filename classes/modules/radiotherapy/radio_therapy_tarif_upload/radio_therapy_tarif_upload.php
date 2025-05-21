<?php
/**
 * Luki R <luki@terakorp.com>
	Update by ary 3/23/2004
*/
loadClass('navbar.teranavbar');
loadClass('dateparse');
class radio_therapy_tarif_upload extends radiotherapy
{
    var $tpl;
    var $title = 'Upload Tarif Radiologi';
    var $menu = array(
        'mainmenu' => 'Upload Tarif Radiologi',
        'submenu'  => array(
            'upload_tarif_rad' => 'Upload Tarif Radiologi',
        ),
    );
    
    function __construct($base)/*{{{*/
    {
        parent::__construct($base);
    }/*}}}*/
    
    function controller($base)/*{{{*/
    {
        if ($this->get_var('cmd') == '') $this->set_var('cmd','upload_tarif_rad');
        return $this->sub_controller($base);
    }/*}}}*/
    
    function sub_controller_menu($base)/*{{{*/
    {
        return $this->sub_controller($base);
    }/*}}}*/
    
    function sub_controller_main($base)/*{{{*/
    {
        return $this->sub_controller($base);
    }/*}}}*/
    
    function sub_controller_sub($base)/*{{{*/
    {
        return $this->sub_controller($base);
    }/*}}}*/
{
	function sub_controller($base)/*{{{*/
	{
		$submenu = $this->get_var('cmd');
		if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
		{
		  $func = "sub_$submenu";
		  $this->$func($base);
		}
			else return $this->sub_rad_tarif_upload($base);
	}/*}}}*/
		
	function sub_rad_tarif_upload($base,$romid="")/*{{{*/
	{
		loadclass('Bs_CsvUtil');
		$tpl = $base->_get_tpl('setup_tarif_rad.html');
		$mode = $this->get_var('mode');
		$tpl->defineDynamicBlock('row');
		//$ttid = $this->get_var('ttid',0);
		$fgid = $this->get_var('fgid',0);
		//$fgname = ereg_replace('[[:space:]]','_',$base->dbGetOne("SELECT fgname FROM firm_group WHERE fgid=$fgid"));
		$did = 16;
		
		/*-- download : to file csv --*/
		if ($mode=='download')
		{
			$periode_id = $this->get_var('periode_id');
			$csv = new Bs_CsvUtil;
			$deptname = $base->dbGetOne("SELECT name_short FROM department WHERE did=".intval($did));
			$fgname = $base->dbGetOne("SELECT fgname FROM firm_group WHERE fgid=".intval($fgid));
			//$ttname = $base->dbGetOne("SELECT ttname,ttid FROM tariff_type WHERE ttid=".intval($ttid));
			
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename="Tariff '.$fgname.' '.$deptname.'.csv"');
			
			$separator = "\t";
			//line1=header
			$hdr = array("FGID","FIRM GROUP","DID","RUANGAN");
			echo $csv->arrayToCsvString($hdr,$separator)."\r\n";
			$hdr = array($fgid,$fgname,$did,$deptname);
			echo $csv->arrayToCsvString($hdr,$separator)."\r\n\r\n";
		
			//kelas
			$hdr = $hdr2 = array();
			$hdr[] = "ID#";
			$hdr[] = "ID KONSOL";
			$hdr[] = "GROUP";
			$hdr[] = "NAME";
			$hdr2 = array("","","","");
			$sql = "SELECT hcid,class_name FROM hotel_class  WHERE is_delete IS NOT TRUE ORDER BY urutan, class_name";
			$rs = $base->dbquery($sql);
			$kelas = array();
			while (!$rs->EOF)
			{
				$hdr[] = $rs->fields['class_name'].':'.$rs->fields['hcid'];
				$hdr[] = '';
				$hdr[] = '';
				$hdr[] = '';
				$hdr[] = '';
				$hdr[] = '';
				$hdr[] = '';
				
				$hdr2[] = 'DR';
				$hdr2[] = 'RS';
				$hdr2[] = 'JP';
				$hdr2[] = 'BAHP';
				$hdr2[] = 'OTHER';
				$hdr2[] = 'TOTAL';
				$hdr2[] = 'KSO';
				$rs->moveNext();
			}
			echo $csv->arrayToCsvString($hdr,$separator)."\r\n";
			echo $csv->arrayToCsvString($hdr2,$separator)."\r\n";
			
			$sql = "SELECT a.rsid, b.rad_group_name, a.jenis_periksa,a.id_konsol
					FROM radio_therapy
{
    var $tpl;
    var $title = 'Upload Tarif Radiologi';
    var $menu = array(
        'mainmenu' => 'Upload Tarif Radiologi',
        'submenu'  => array(
            'upload_tarif_rad' => 'Upload Tarif Radiologi',
        ),
    );
    
    function __construct($base)/*{{{*/
    {
        parent::__construct($base);
    }/*}}}*/
    
    function controller($base)/*{{{*/
    {
        if ($this->get_var('cmd') == '') $this->set_var('cmd','upload_tarif_rad');
        return $this->sub_controller($base);
    }/*}}}*/
    
    function sub_controller_menu($base)/*{{{*/
    {
        return $this->sub_controller($base);
    }/*}}}*/
    
    function sub_controller_main($base)/*{{{*/
    {
        return $this->sub_controller($base);
    }/*}}}*/
    
    function sub_controller_sub($base)/*{{{*/
    {
        return $this->sub_controller($base);
    }/*}}}*/_setup a 
							LEFT JOIN radio_therapy
{
    var $tpl;
    var $title = 'Upload Tarif Radiologi';
    var $menu = array(
        'mainmenu' => 'Upload Tarif Radiologi',
        'submenu'  => array(
            'upload_tarif_rad' => 'Upload Tarif Radiologi',
        ),
    );
    
    function __construct($base)/*{{{*/
    {
        parent::__construct($base);
    }/*}}}*/
    
    function controller($base)/*{{{*/
    {
        if ($this->get_var('cmd') == '') $this->set_var('cmd','upload_tarif_rad');
        return $this->sub_controller($base);
    }/*}}}*/
    
    function sub_controller_menu($base)/*{{{*/
    {
        return $this->sub_controller($base);
    }/*}}}*/
    
    function sub_controller_main($base)/*{{{*/
    {
        return $this->sub_controller($base);
    }/*}}}*/
    
    function sub_controller_sub($base)/*{{{*/
    {
        return $this->sub_controller($base);
    }/*}}}*/_group b ON a.rgrid = b.rgrid 
					ORDER BY b.no_urut, b.rad_group_name, a.jenis_periksa";
			$rs = $base->dbQuery($sql);
			$arr = array();
			while (!$rs->EOF)
			{
				$arr = array($rs->fields['rsid'],$rs->fields['id_konsol'],str_replace(",","",$rs->fields['rad_group_name']),str_replace(",","",$rs->fields['jenis_periksa']));
				//cari detail harga yg sdh ada per kalas
				$sql = "SELECT b.tarif_khusus,b.cost_dr,b.cost_jp,b.sales_bahp,b.cost_other,b.sales_rs,(b.cost_dr + b.sales_rs) as tarif, b.kso
						FROM hotel_class a
							 LEFT JOIN radio_therapy
{
    var $tpl;
    var $title = 'Upload Tarif Radiologi';
    var $menu = array(
        'mainmenu' => 'Upload Tarif Radiologi',
        'submenu'  => array(
            'upload_tarif_rad' => 'Upload Tarif Radiologi',
        ),
    );
    
    function __construct($base)/*{{{*/
    {
        parent::__construct($base);
    }/*}}}*/
    
    function controller($base)/*{{{*/
    {
        if ($this->get_var('cmd') == '') $this->set_var('cmd','upload_tarif_rad');
        return $this->sub_controller($base);
    }/*}}}*/
    
    function sub_controller_menu($base)/*{{{*/
    {
        return $this->sub_controller($base);
    }/*}}}*/
    
    function sub_controller_main($base)/*{{{*/
    {
        return $this->sub_controller($base);
    }/*}}}*/
    
    function sub_controller_sub($base)/*{{{*/
    {
        return $this->sub_controller($base);
    }/*}}}*/_tarif b ON (b.hcid=a.hcid
							 AND b.rsid={$rs->fields['rsid']} AND b.fgid={$fgid} AND b.periode_id={$periode_id}) 
						ORDER BY a.urutan, a.class_name";
				$rs2 = $base->dbquery($sql);
				while (!$rs2->EOF)
				{
					$sales_rs = $rs2->fields['sales_rs'] - $rs2->fields['cost_jp'] - $rs2->fields['sales_bahp'] - $rs2->fields['cost_other'];
					
					$arr[] = floatval($rs2->fields['cost_dr']);
					$arr[] = floatval($sales_rs);
					$arr[] = floatval($rs2->fields['cost_jp']);
					$arr[] = floatval($rs2->fields['sales_bahp']);
					$arr[] = floatval($rs2->fields['cost_other']);
					$arr[] = floatval($rs2->fields['tarif']);
					$arr[] = floatval($rs2->fields['kso']);
					
					$rs2->moveNext();
				}
				echo $csv->arrayToCsvString($arr,$separator)."\r\n";
				$rs->moveNext();
			}
			exit;
		}
		/*-- download : to file csv --*/
		/*-- upload : to database --*/
		elseif ($mode == 'upload')
		{
			//$base->db->debug = true;
			
			$periode_id = $this->get_var('periode_id_upload');
			$periode_start = $base->dbgetone("SELECT periode_start FROM periode_tarif WHERE periode_id = ".$periode_id);
			$is_active = $base->dbgetone("SELECT is_active FROM periode_tarif WHERE periode_id = ".$periode_id);
			
			$bs = new Bs_CsvUtil;
			$files = $base->get_uploaded_files('file',array('csv','xls'),false,true);
			$fp = @fopen($files[0]['tmp_name'],'r');
			if(!$fp){
				return $this->sub_error_page($base,'Can not open '.htmlentities($files[0]['tmp_name']));
			}
			$base->kcfg['soft_error'] = true;
			$base->db->BeginTrans();
			$sep = "\t";//default, tp bisa disesuaikan, lihat code dibawah
			$i = 0;
			$kelas = array();
			$ok = true;
			$loggingerror = "";
			
			while (!feof($fp))
			{
				$str = rtrim(fgets($fp,16384));				
				$csv = $bs->csvArrayToArray(array($str),$sep);
				
				if ($i == 0) //check for separator first and other rewuirement
				{
					if (count($csv[0]) < 6)//separatornya salah
					{
						$old_csv = $csv;
						$sep = ';';
						$csv = $bs->csvArrayToArray(array($str),$sep);
						//check again
						if (count($csv[0]) < 6)
						{
							$old_csv = $csv;
							$sep = ',';
							$csv = $bs->csvArrayToArray(array($str),$sep);
							//check again
							if (count($csv[0]) < 6)
							{
								return $this->sub_error_page($base,$base->getLang('CSV File ERROR.'));
							}
						}
					}
					//valid?
					//if (strtoupper(rtrim($csv[0][0]))!='TTID') return $this->sub_error_page($base,$base->getLang("1st colimn must 'TTID'"));
					if (strtoupper(rtrim($csv[0][0]))!='FGID') return $this->sub_error_page($base,$base->getLang("1st colimn must 'FGID'"));
					$i++;continue;//skip header
	
				}
				elseif ($i==1) //header content
				{
					
					$cekfgid  = $base->dbGetOne("SELECT count(fgid) FROM firm_group WHERE fgid = ".@intval($csv[0][0]));
					if($cekfgid == 0 ){
						$sqfgid = "INSERT INTO firm_group (fgname,create_id) VALUES ('".$csv[0][1]."','".$_SESSION['userdata']->pid."')";
						$ok = $base->dbquery($sqfgid);
						$fgid  = $base->dbGetOne("SELECT fgid FROM firm_group WHERE trim(lower(fgname)) = '".trim(strtolower($csv[0][1]))."'");
					}else{
						$fgid = $csv[0][0];
					}
					
					$did = $csv[0][2];
					$i++;continue;//skip header
				}
				elseif ($i==2)//blank
				{
					$i++;continue;//skip header
				}
				elseif ($i==3)//detail header 
				{				
					//cari ID hcid
					for ($n=4;;$n+=7)
					{			  		
						if ($csv[0][$n]=='') break;
						$_kelas = explode(':',$csv[0][$n]);
						$kelas[$n] = $_kelas[1];
											
					}
					$i++;continue;//skip header
				}
				elseif ($i==4)//detail header2
				{
					$i++;continue;//skip header
				}
				
				//cek ID di csv
				if(($csv[0][0]=='')&&($csv[0][3]!=''))
				{
					//get grupna heula kmh tina $csv[0][1] 
					if($csv[0][2])
						$rgrid = $base->dbGetOne("SELECT rgrid FROM radio_therapy
{
    var $tpl;
    var $title = 'Upload Tarif Radiologi';
    var $menu = array(
        'mainmenu' => 'Upload Tarif Radiologi',
        'submenu'  => array(
            'upload_tarif_rad' => 'Upload Tarif Radiologi',
        ),
    );
    
    function __construct($base)/*{{{*/
    {
        parent::__construct($base);
    }/*}}}*/
    
    function controller($base)/*{{{*/
    {
        if ($this->get_var('cmd') == '') $this->set_var('cmd','upload_tarif_rad');
        return $this->sub_controller($base);
    }/*}}}*/
    
    function sub_controller_menu($base)/*{{{*/
    {
        return $this->sub_controller($base);
    }/*}}}*/
    
    function sub_controller_main($base)/*{{{*/
    {
        return $this->sub_controller($base);
    }/*}}}*/
    
    function sub_controller_sub($base)/*{{{*/
    {
        return $this->sub_controller($base);
    }/*}}}*/_group WHERE trim(lower(rad_group_name)) = '".trim(strtolower($csv[0][2]))."' LIMIT 1");
					else
						return $this->rollback_and_error_page($base,"GRUP RAD invalid");
					//insert polytdklist jika ptsidnya ga ada insert dulu sama kaya polinya
					if(!$rgrid)
					{	
						$sqlsub = "INSERT INTO radio_therapy
{
    var $tpl;
    var $title = 'Upload Tarif Radiologi';
    var $menu = array(
        'mainmenu' => 'Upload Tarif Radiologi',
        'submenu'  => array(
            'upload_tarif_rad' => 'Upload Tarif Radiologi',
        ),
    );
    
    function __construct($base)/*{{{*/
    {
        parent::__construct($base);
    }/*}}}*/
    
    function controller($base)/*{{{*/
    {
        if ($this->get_var('cmd') == '') $this->set_var('cmd','upload_tarif_rad');
        return $this->sub_controller($base);
    }/*}}}*/
    
    function sub_controller_menu($base)/*{{{*/
    {
        return $this->sub_controller($base);
    }/*}}}*/
    
    function sub_controller_main($base)/*{{{*/
    {
        return $this->sub_controller($base);
    }/*}}}*/
    
    function sub_controller_sub($base)/*{{{*/
    {
        return $this->sub_controller($base);
    }/*}}}*/_group (rad_group_name) VALUES ('".$csv[0][2]."')";
						$ok = $base->dbquery($sqlsub);
						if(!$ok) return $this->rollback_and_error_page($base,"INSERT ERROR $sqlsub");
						$rgrid = $base->dbGetOne("SELECT CURRVAL('radio_therapy
{
    var $tpl;
    var $title = 'Upload Tarif Radiologi';
    var $menu = array(
        'mainmenu' => 'Upload Tarif Radiologi',
        'submenu'  => array(
            'upload_tarif_rad' => 'Upload Tarif Radiologi',
        ),
    );
    
    function __construct($base)/*{{{*/
    {
        parent::__construct($base);
    }/*}}}*/
    
    function controller($base)/*{{{*/
    {
        if ($this->get_var('cmd') == '') $this->set_var('cmd','upload_tarif_rad');
        return $this->sub_controller($base);
    }/*}}}*/
    
    function sub_controller_menu($base)/*{{{*/
    {
        return $this->sub_controller($base);
    }/*}}}*/
    
    function sub_controller_main($base)/*{{{*/
    {
        return $this->sub_controller($base);
    }/*}}}*/
    
    function sub_controller_sub($base)/*{{{*/
    {
        return $this->sub_controller($base);
    }/*}}}*/_group_rgrid_seq')");
					}
					
	   
					$sqltdk = "INSERT INTO radio_therapy
{
    var $tpl;
    var $title = 'Upload Tarif Radiologi';
    var $menu = array(
        'mainmenu' => 'Upload Tarif Radiologi',
        'submenu'  => array(
            'upload_tarif_rad' => 'Upload Tarif Radiologi',
        ),
    );
    
    function __construct($base)/*{{{*/
    {
        parent::__construct($base);
    }/*}}}*/
    
    function controller($base)/*{{{*/
    {
        if ($this->get_var('cmd') == '') $this->set_var('cmd','upload_tarif_rad');
        return $this->sub_controller($base);
    }/*}}}*/
    
    function sub_controller_menu($base)/*{{{*/
    {
        return $this->sub_controller($base);
    }/*}}}*/
    
    function sub_controller_main($base)/*{{{*/
    {
        return $this->sub_controller($base);
    }/*}}}*/
    
    function sub_controller_sub($base)/*{{{*/
    {
        return $this->sub_controller($base);
    }/*}}}*/_setup (rgrid,jenis_periksa,id_konsol) VALUES ($rgrid,'".$csv[0][3]."','".$csv[0][1]."')";
					$ok = $base->dbquery($sqltdk);
					if(!$ok) return $this->rollback_and_error_page($base,"INSERT ERROR $sqltdk");
					$csv[0][0] = $base->dbGetOne("SELECT CURRVAL('radio_therapy
{
    var $tpl;
    var $title = 'Upload Tarif Radiologi';
    var $menu = array(
        'mainmenu' => 'Upload Tarif Radiologi',
        'submenu'  => array(
            'upload_tarif_rad' => 'Upload Tarif Radiologi',
        ),
    );
    
    function __construct($base)/*{{{*/
    {
        parent::__construct($base);
    }/*}}}*/
    
    function controller($base)/*{{{*/
    {
        if ($this->get_var('cmd') == '') $this->set_var('cmd','upload_tarif_rad');
        return $this->sub_controller($base);
    }/*}}}*/
    
    function sub_controller_menu($base)/*{{{*/
    {
        return $this->sub_controller($base);
    }/*}}}*/
    
    function sub_controller_main($base)/*{{{*/
    {
        return $this->sub_controller($base);
    }/*}}}*/
    
    function sub_controller_sub($base)/*{{{*/
    {
        return $this->sub_controller($base);
    }/*}}}*/_setup_rsid_seq')");
					
				}
				elseif($csv[0][0]!='')
				{
					// non aktif
					if(trim(strtolower($csv[0][2]))=='hapus'){ 
						$sqltdk = "UPDATE radio_therapy
{
    var $tpl;
    var $title = 'Upload Tarif Radiologi';
    var $menu = array(
        'mainmenu' => 'Upload Tarif Radiologi',
        'submenu'  => array(
            'upload_tarif_rad' => 'Upload Tarif Radiologi',
        ),
    );
    
    function __construct($base)/*{{{*/
    {
        parent::__construct($base);
    }/*}}}*/
    
    function controller($base)/*{{{*/
    {
        if ($this->get_var('cmd') == '') $this->set_var('cmd','upload_tarif_rad');
        return $this->sub_controller($base);
    }/*}}}*/
    
    function sub_controller_menu($base)/*{{{*/
    {
        return $this->sub_controller($base);
    }/*}}}*/
    
    function sub_controller_main($base)/*{{{*/
    {
        return $this->sub_controller($base);
    }/*}}}*/
    
    function sub_controller_sub($base)/*{{{*/
    {
        return $this->sub_controller($base);
    }/*}}}*/_setup SET is_active ='f' WHERE rsid = ".$csv[0][0];
						$ok = $base->dbquery($sqltdk);
						if(!$ok) return $this->rollback_and_error_page($base,"HAPUS ERROR $sqltdk");
						$i++;continue;
					}
				}
				else
				{
					$i++;continue;
				}
				
				//cek id ptiid na aya teu
				$cek_rsid = $base->dbGetOne("SELECT count(rsid) FROM radio_therapy
{
    var $tpl;
    var $title = 'Upload Tarif Radiologi';
    var $menu = array(
        'mainmenu' => 'Upload Tarif Radiologi',
        'submenu'  => array(
            'upload_tarif_rad' => 'Upload Tarif Radiologi',
        ),
    );
    
    function __construct($base)/*{{{*/
    {
        parent::__construct($base);
    }/*}}}*/
    
    function controller($base)/*{{{*/
    {
        if ($this->get_var('cmd') == '') $this->set_var('cmd','upload_tarif_rad');
        return $this->sub_controller($base);
    }/*}}}*/
    
    function sub_controller_menu($base)/*{{{*/
    {
        return $this->sub_controller($base);
    }/*}}}*/
    
    function sub_controller_main($base)/*{{{*/
    {
        return $this->sub_controller($base);
    }/*}}}*/
    
    function sub_controller_sub($base)/*{{{*/
    {
        return $this->sub_controller($base);
    }/*}}}*/_setup WHERE rsid = ".@intval($csv[0][0]));
				if($cek_rsid==0){
					$loggingerror[] = "Data > ".$csv[0][0]. " : ".$csv[0][2]." : ".$csv[0][3]." > tidak ada ditabase";
					$i++;continue;
				}
				//tataripanna didieu
				if((!empty($kelas)) && $cek_rsid>0 )
				{
					foreach($kelas as $n=>$hcid)
					{
						$cost_dr 	= floatval($csv[0][$n]);
						$sales_rs 	= floatval($csv[0][$n+1]);
						$cost_jp 	= floatval($csv[0][$n+2]);
						$sales_bahp = floatval($csv[0][$n+3]);
						$cost_other = floatval($csv[0][$n+4]);
						
						$kso 		= floatval($csv[0][$n+6]);
						
						$sales_rs	= $sales_rs + $cost_jp + $sales_bahp + $cost_other;
						$total		= $cost_dr + $sales_rs;
												
						$cek_rtid = $base->dbGetOne("SELECT count(rtid) 
													  FROM radio_therapy
{
    var $tpl;
    var $title = 'Upload Tarif Radiologi';
    var $menu = array(
        'mainmenu' => 'Upload Tarif Radiologi',
        'submenu'  => array(
            'upload_tarif_rad' => 'Upload Tarif Radiologi',
        ),
    );
    
    function __construct($base)/*{{{*/
    {
        parent::__construct($base);
    }/*}}}*/
    
    function controller($base)/*{{{*/
    {
        if ($this->get_var('cmd') == '') $this->set_var('cmd','upload_tarif_rad');
        return $this->sub_controller($base);
    }/*}}}*/
    
    function sub_controller_menu($base)/*{{{*/
    {
        return $this->sub_controller($base);
    }/*}}}*/
    
    function sub_controller_main($base)/*{{{*/
    {
        return $this->sub_controller($base);
    }/*}}}*/
    
    function sub_controller_sub($base)/*{{{*/
    {
        return $this->sub_controller($base);
    }/*}}}*/_tarif a 
													  WHERE a.fgid=$fgid AND 
													  		a.rsid = ".$csv[0][0]." AND 
															hcid=".$hcid." AND 
															periode_id = ".$periode_id);
						
						//cek id pttid na aya teu
						if($cek_rtid==0)
						{
							$sql = "INSERT INTO radio_therapy
{
    var $tpl;
    var $title = 'Upload Tarif Radiologi';
    var $menu = array(
        'mainmenu' => 'Upload Tarif Radiologi',
        'submenu'  => array(
            'upload_tarif_rad' => 'Upload Tarif Radiologi',
        ),
    );
    
    function __construct($base)/*{{{*/
    {
        parent::__construct($base);
    }/*}}}*/
    
    function controller($base)/*{{{*/
    {
        if ($this->get_var('cmd') == '') $this->set_var('cmd','upload_tarif_rad');
        return $this->sub_controller($base);
    }/*}}}*/
    
    function sub_controller_menu($base)/*{{{*/
    {
        return $this->sub_controller($base);
    }/*}}}*/
    
    function sub_controller_main($base)/*{{{*/
    {
        return $this->sub_controller($base);
    }/*}}}*/
    
    function sub_controller_sub($base)/*{{{*/
    {
        return $this->sub_controller($base);
    }/*}}}*/_tarif 
									(rsid, hcid, fgid, 
									 create_id, modify_id, tarif_khusus,
									 cost_dr, cost_jp, sales_bahp, cost_other, sales_rs, kso,
									 periode_id, periode_start, is_active) 
									 VALUES 
									({$csv[0][0]}, $hcid, $fgid,".
									 $_SESSION['userdata']->pid.", ".$_SESSION['userdata']->pid.", $total,
									 ".$cost_dr.", ".$cost_jp.", ".$sales_bahp.", ".$cost_other.", ".$sales_rs.", ".$kso.",
									 ".$periode_id.", '".$periode_start."', '".$is_active."')";
						}
						elseif($cek_rtid==1)
						{							
							$sql = "UPDATE radio_therapy
{
    var $tpl;
    var $title = 'Upload Tarif Radiologi';
    var $menu = array(
        'mainmenu' => 'Upload Tarif Radiologi',
        'submenu'  => array(
            'upload_tarif_rad' => 'Upload Tarif Radiologi',
        ),
    );
    
    function __construct($base)/*{{{*/
    {
        parent::__construct($base);
    }/*}}}*/
    
    function controller($base)/*{{{*/
    {
        if ($this->get_var('cmd') == '') $this->set_var('cmd','upload_tarif_rad');
        return $this->sub_controller($base);
    }/*}}}*/
    
    function sub_controller_menu($base)/*{{{*/
    {
        return $this->sub_controller($base);
    }/*}}}*/
    
    function sub_controller_main($base)/*{{{*/
    {
        return $this->sub_controller($base);
    }/*}}}*/
    
    function sub_controller_sub($base)/*{{{*/
    {
        return $this->sub_controller($base);
    }/*}}}*/_tarif
									SET modify_id		= ".$_SESSION['userdata']->pid.", 
										modify_time		= NOW(), 
										tarif_khusus	= ".$total.", 
										cost_dr			= ".$cost_dr.", 
										cost_jp			= ".$cost_jp.", 
										sales_bahp		= ".$sales_bahp.",
										cost_other		= ".$cost_other.",
										sales_rs		= ".$sales_rs.",
										kso				= ".$kso." 
									WHERE fgid=$fgid AND rsid = ".$csv[0][0]." AND hcid=".$hcid." AND periode_id = ".$periode_id;
						}elseif($cek_rtid>1){
							$loggingerror[] = "Data sub > ".$csv[0][0]. " : ".$csv[0][1]." : ".$csv[0][2].
											  " : fgid(".$fgid.") hcid(".$hcid.") > duplicate count tarif";
							continue;
						}else{
							$loggingerror[] = "Data sub > ".$csv[0][0]. " : ".$csv[0][1]." : ".$csv[0][2].
											  " : fgid(".$fgid.") hcid(".$hcid.") > minus count tarif";
							continue;
						}
						$ok = $base->dbquery($sql);
						if(!$ok) return $this->rollback_and_error_page($base,"INSERT ERROR $sql");
					}//end looping kelas
				}
			}//end while
			
	
			if(!empty($loggingerror)){ 
				$alertnya = 'alert("Tapi terdapat beberapa invalid data';
				foreach($loggingerror as $kl=>$kv){
					$alertnya .= '\n'.$kv;
				}
				$alertnya .= '");';
			}
			
			if($base->db->debug==true){
				$base->db->rollBackTrans();
				die('DEBUG');
			}
			
			if($ok){
				$urlbalik = "?mod=upload_tarif_rad&".MYSID;
				$base->db->commitTrans();
				die("<script>alert('Upload berhasil');$loggingerror
					 window.location.replace('$urlbalik');</script>");
			}
			else
			{
				return $this->rollback_and_error_page($base,"UPDATE ERROR");
			}
			
		}
		/*-- upload : to database --*/
	
		//periode tarif 
		$curr_periode_id = $base->dbgetone("select MAX(periode_id) FROM periode_tarif WHERE periode_start <= now()"); 
		$periode_id = $this->get_var('periode_id',$curr_periode_id);  
		$sql4 = "SELECT periode_name||' [Start : '||to_char(periode_start,'dd-Mon-yyyy hh24:mi:ss')||']',periode_id FROM periode_tarif ORDER BY periode_start DESC";
		$rs4  = $base->dbQuery($sql4);
		$cmb_periode =  $rs4->getMenu2('periode_id',$periode_id,false,false,0, 'id="periode_id" class="textbox"');
		$rs4  = $base->dbQuery($sql4);
		$cmb_periode2 =  $rs4->getMenu2('periode_id_upload',$periode_id,false,false,0, 'id="periode_id" class="textbox"');
		
		//company
		$sql = "SELECT fgname,fgid FROM firm_group ORDER BY fgid";
		$rs = $base->dbQuery($sql);
		$ctipe = $rs->getMenu2('fgid',$fgid,false,0);
		$tpl->assign(array(
			'Periode'   => $base->getLang('Periode tarif'),
			'CMBPERIODE'  => $cmb_periode,
			'CMBPERIODEUPLOAD'  => $cmb_periode2,
			'CTIPE'   => $ctipe,
			'Company Type' => $base->getLang('Tarif Group Perusahaan'),
		));
		//list lab group
		//$tpl->defineDynamicBlock('row');
		$sql_list = "SELECT rgrid,rad_group_name FROM radio_therapy
{
    var $tpl;
    var $title = 'Upload Tarif Radiologi';
    var $menu = array(
        'mainmenu' => 'Upload Tarif Radiologi',
        'submenu'  => array(
            'upload_tarif_rad' => 'Upload Tarif Radiologi',
        ),
    );
    
    function __construct($base)/*{{{*/
    {
        parent::__construct($base);
    }/*}}}*/
    
    function controller($base)/*{{{*/
    {
        if ($this->get_var('cmd') == '') $this->set_var('cmd','upload_tarif_rad');
        return $this->sub_controller($base);
    }/*}}}*/
    
    function sub_controller_menu($base)/*{{{*/
    {
        return $this->sub_controller($base);
    }/*}}}*/
    
    function sub_controller_main($base)/*{{{*/
    {
        return $this->sub_controller($base);
    }/*}}}*/
    
    function sub_controller_sub($base)/*{{{*/
    {
        return $this->sub_controller($base);
    }/*}}}*/_group ORDER BY rgrid";
		$rs_list = $base->dbQuery($sql_list);
		if($rs_list->EOF) {
			$tpl->assign('row' , '<tr align="center"><td colspan="3">tidak ada data</td></tr>');
			//$tpl->assign('PREVNEXT','');
		}
		$no = 1;
		while (!$rs_list->EOF){
			$tpl->assignDynamic('row',array(
				'no'    => $no++,
				'rgrid' => $rs_list->fields['rgrid'],
				'rad_group_name'=> $rs_list->fields['rad_group_name'],
			));
			$tpl->parseConcatDynamic('row');
			$rs_list->moveNext();
		}
		$this->tpl = $tpl;
	}/*}}}*/


}

?>