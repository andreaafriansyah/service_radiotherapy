<?php
/**
 * @author icep@terakorp.com
 * @last modified: 2016-01-12 10:22:42
 * grafik penerimaan medis non medis
 *
 */
loadClass('navbar.teranavbar');
loadClass('dateparse');
class dash_penerimaan extends dash_
{
	var $tpl      = "";
	var $modname  = "dash_penerimaan";
	var $namabulan = array(
	'01' => 'Jan',
	'02' => 'Feb',
	'03' => 'Mar',
	'04' => 'Apr',
	'05' => 'Mei',
	'06' => 'Jun',
	'07' => 'Jul',
	'08' => 'Ags',
	'09' => 'Sep',
	'10' => 'Okt',
	'11' => 'Nov',
	'12' => 'Des',
	);

  //berapa lama sql query di cache dlm detik
  var $second_cached = 86400;
  var $myvalue = array();

	
	function dash_penerimaan(&$base,$submenu="")/*{{{*/
	{
		if (!defined("BASE_LOADED")) die("dash_penerimaan : base class not loaded");
		//run parent's constructor
		$this->Modules();
		if (method_exists($this,"sub_$submenu"))
		{
		  $func = "sub_$submenu";
		  $this->$func($base);
		}
		else htmldie("dash_penerimaan : no submenu '$submenu' function");
		return $this;
	}/*}}}*/
	
    /** controller, sub command dari module ini dari param 'cmd',
    *  dibuat spy file xml tdk terlalu banyak
    */
    function sub_controller($base)/*{{{*/
    {
        $submenu = $this->get_var('cmd');
        if (method_exists($this,"sub_$submenu") && (!eregi('controller',$submenu)))
    	{ 
            $func = "sub_$submenu";
      		$this->$func($base);
    	}
        else return $this->sub_dash_penerimaan($base);
    }/*}}}*/

	function sub_dash_penerimaan($base)/*{{{*/
    {
		$tpl = $base->_get_tpl('dash_penerimaan.html');
		$dp = new DateParse();
		$m1 = $this->get_var('m1',date('m'));
		$m2 = $this->get_var('m2',date('m'));
    	$y  = $this->get_var('y',date('Y'));
		$bulan1 = "<select id=\"m1\" name=\"m1\" class=\"textbox\">\r\n".$dp->get_combo_option_month_long($m1)."</select>";
		$bulan2 = "<select id=\"m2\" name=\"m2\" class=\"textbox\">\r\n".$dp->get_combo_option_month_long($m2)."</select>";
   		$tahun  = "<select id=\"y\" name=\"y\" class=\"textbox\">\r\n".$dp->get_combo_option_year($y,$y-3,$y)."</select>";
		
		$tpl->assign(array(
		'title'		 => $base->getLang('Statistik Laporan Penerimaan Barang Medis / Non Medis'),
		'Jumlah Kunjungan' => $base->getLang('10 Terbesar Berdasarkan Jumlah Kunjungan'),
		'Jumlah Transaksi' => $base->getLang('10 Terbesar Berdasarkan Nilai Transaksi'),
		'No'			=> $base->getLang('No'),
		'Perusahaan'	=> $base->getLang('Perusahaan'),
		'Jumlah'		=> $base->getLang('Jumlah'),
		'vbulan1'	 => $bulan1,
		'vbulan2'	 => $bulan2,
		'vtahun'	 => $tahun,
		'm1'		 => $m1,
		'm2'		 => $m2,
		'y'			 => $y,
		'YEAR'			 => date('Y'),
		));
		$this->tpl = $tpl;
	}/*}}}*/

	function sub_generate_chart1($base)/*{{{*/
	{
		$m1 = $this->get_var('m1');
		$m2 = $this->get_var('m2');
		$y = $this->get_var('y');
		$xml_chart1 = str_replace("\\", "", $this->_get_data_penerimaan($base,$m1,$m2,$y));
		//$xml_chart1 = str_replace("\\", "", $xml_chart1);
		$dtJSON[] = array('status'=>'1');
        $dtJSON[] = array(
		'chart1' => $xml_chart1,
		);
        die(json_encode($dtJSON));
	}/*}}}*/
    
    function _get_data_penerimaan($base,$m1,$m2,$y)/*{{{*/
	{
		$strSQL = " SELECT 
                    	SUM(CASE WHEN (gol.is_log='f' OR gol.is_log IS NULL) THEN a.debet ELSE 0 END) AS medis,
                        SUM(CASE WHEN gol.is_log='t' THEN a.debet ELSE 0 END) AS nonmedis,
                    	to_char(a.trans_date,'mm yyyy') as bln
                    FROM gl_transdetail a
                    	INNER JOIN mst_barang b ON (a.kode_brg = b.kode_brg)
                    	INNER JOIN mst_golongan gol ON (gol.kode_golongan=b.kode_golbrg )
                    	--INNER JOIN gl_coa c ON c.coaid = a.coaid
                    	--INNER JOIN mst_kel_brg d ON d.coa_inv = a.coaid
                        INNER JOIN mst_kel_brg e ON (e.kel_brg=b.kel_brg)
                    WHERE a.gttid = 5 AND a.kode_brg NOTNULL AND a.kode_gk NOTNULL AND 
                    	a.vol NOTNULL AND a.kode_satuan NOTNULL AND a.reff_date NOTNULL AND a.vol>0
                        AND date_part('MONTH', a.trans_date) >= ".$m1." AND date_part('MONTH', a.trans_date) <= ".$m2." 
                        AND date_part('YEAR', a.trans_date) = ".$y."
                    GROUP BY to_char(a.trans_date,'mm yyyy') 
                    ORDER BY bln
                    ";
                      
		$rs = $base->dbquery($strSQL);
		if ($rs) {
			while (!$rs->EOF) {
				$jpb_medis[$rs->fields['bln']]['medis'] = $rs->fields['medis'];
				$jpb_nonmedis[$rs->fields['bln']]['nonmedis'] = $rs->fields['nonmedis'];
				$rs->moveNext();
			}
		}
		$rangewaktu = $this->_getRangewaktu($base, $m1, $m2, $y);
		$xmlHEAD = "<chart caption='Penerimaan Barang Medis / Non Medis' subcaption=' ".$rangewaktu." ' formatNumberScale='0' xAxisName='Bulan' yAxisName='Jml Penerimaan (Rp)' exportEnabled='1' >";
		$xmlCAT  = "<categories>";
		$xmlJPM  = "<dataset seriesName='Medis'>";
		$xmlJPN  = "<dataset seriesName='Non Medis'>";
		for($i=$m1;$i<=$m2;$i++)
		{
			$bulan = str_pad($i, 2, "0", STR_PAD_LEFT);
			$tgls  = $bulan." ".$y;
			$xmlCAT .= "<category label='".$this->namabulan[$bulan]."' />";
			$xmlJPM  .= "<set value='".$jpb_medis[$tgls]['medis']."' link=\\\"JavaScript:view_medis(".$bulan.",".$y.",'f');\\\" />";
			$xmlJPN  .= "<set value='".$jpb_nonmedis[$tgls]['nonmedis']."' link=\\\"JavaScript:view_nonmedis(".$bulan.",".$y.",'t');\\\" />";
			
		}
		$xmlCAT  .= "</categories>";
		$xmlJPM  .= "</dataset>";
		$xmlJPN  .= "</dataset>";
		$xmlFOOT = "</chart>";
		$strXML = $xmlHEAD.$xmlCAT.$xmlJPM.$xmlJPN.$xmlFOOT;
		return $strXML;
	}/*}}}*/
    
    function sub_generate_chart2($base)/*{{{*/
	{
        $m1 = $this->get_var('m1',date('m'));
		$m2 = $this->get_var('m2',date('m'));
		$y = $this->get_var('y',date('Y'));
		$xml_chart2 = str_replace("\\", "", $this->_get_detail_medis($base,$m1,$m2,$y));
		$dtJSON[] = array('status'=>'1');
        $dtJSON[] = array(
		'chart2' => $xml_chart2,
		);
        die(json_encode($dtJSON));
	}/*}}}*/
    
    function _get_detail_medis($base,$m1,$m2,$y)/*{{{*/
	{
		$strSQL = "SELECT 
                	e.kel_brg,sum(a.debet) as jml
                FROM gl_transdetail a
                	INNER JOIN mst_barang b ON (a.kode_brg = b.kode_brg)
                	INNER JOIN mst_golongan gol ON (gol.kode_golongan=b.kode_golbrg )
                	--INNER JOIN gl_coa c ON c.coaid = a.coaid
                	--INNER JOIN mst_kel_brg d ON (d.coa_inv = a.coaid AND d.is_log is not true)
                    INNER JOIN mst_kel_brg e ON (e.kel_brg=b.kel_brg AND e.is_log is not true)
                WHERE a.gttid = 5 AND a.kode_brg NOTNULL AND a.kode_gk NOTNULL AND 
                	a.vol NOTNULL AND a.kode_satuan NOTNULL AND a.reff_date NOTNULL AND a.vol>0
                	AND date_part('MONTH', a.trans_date) >= ".$m1." AND date_part('MONTH', a.trans_date) <= ".$m2." 
                	AND date_part('YEAR', a.trans_date) = ".$y."
                GROUP BY e.kel_brg
                ORDER BY e.kel_brg";
        //die($strSQL);        
		$rs = $base->dbquery($strSQL);
		$rangewaktu = $this->_getRangewaktu($base, $m1, $m2,$y);
		
		$xmlHEAD = "<chart caption='Penerimaan Barang Medis' subcaption='".$rangewaktu."' bgColor='FFFFFF' showBorder='0' showValues='0' decimals='0' formatNumberScale='0' exportEnabled='1'>";
		if ($rs) {
			while (!$rs->EOF) {
				$xmlSet  .= "<set label='".str_replace(",","",str_replace(".","",str_replace("'","",$rs->fields['kel_brg'])))."' value='".$rs->fields['jml']."' />";
				$rs->moveNext();
			}
		}
		$xmlFOOT = "</chart>";
		$strXML = $xmlHEAD.$xmlSet.$xmlFOOT;
		return $strXML;
	}

	function _get_detail_medisxx($base,$m1,$m2,$y)/*{{{*/
	{
        $strSQL = "SELECT 
                	e.kel_brg,sum(a.debet) as jml
                FROM gl_transdetail a
                	INNER JOIN mst_barang b ON (a.kode_brg = b.kode_brg)
                	INNER JOIN mst_golongan gol ON (gol.kode_golongan=b.kode_golbrg )
                	--INNER JOIN gl_coa c ON c.coaid = a.coaid
                	--INNER JOIN mst_kel_brg d ON (d.coa_inv = a.coaid AND d.is_log is not true)
                    INNER JOIN mst_kel_brg e ON (e.kel_brg=b.kel_brg AND e.is_log is not true)
                WHERE a.gttid = 5 AND a.kode_brg NOTNULL AND a.kode_gk NOTNULL AND 
                	a.vol NOTNULL AND a.kode_satuan NOTNULL AND a.reff_date NOTNULL AND a.vol>0
                	AND date_part('MONTH', a.trans_date) >= ".$m1." AND date_part('MONTH', a.trans_date) <= ".$m2."
                	AND date_part('YEAR', a.trans_date) = ".$y."
                GROUP BY e.kel_brg
                ORDER BY e.kel_brg";
        //die($strSQL);

        $rs = $base->dbquery($strSQL);
     
		$rangewaktu = $this->_getRangewaktu($base, $m1, $m2, $y);
		//showLegend='1'
		$strXML = "<chart caption='Penerimaan Barang Medis' subcaption='".$rangewaktu." Rp. (Juta)' showValues='1' numberPrefix='' formatNumber='1' decimals='0' formatNumberScale='0' manageLabelOverflow='1' useEllipsesWhenOverflow='1' showZeroPies='0'>";

        $data = array();
	    if ($rs) {
            while (!$rs->EOF)
            {
              /*
              $blns = explode(' ',$rs->fields['bln']);
              if ($blns[1] != $y)
              {
                //echo "skip ... " . $blns[1] . " , {$rs->fields['hdrname']} <br>\n";
                $rs->moveNext();
                continue;
              }
              */
              foreach ($rs->fields as $k=>$v)
              {
                if ($v<>0) $rs->fields[$k] = $v/1000000;
              }
              
                //echo "go ... " . $blns[1] . " , {$rs->fields['hdrname']} <br>\n";
              $nama = $rs->fields['kel_brg'];
              /*
              if ($bphid_gabung['bphid'][$rs->fields['hdrname']] != '')
              {
                $nama = $bphid_gabung['bphid'][$rs->fields['hdrname']];
              }
              */
              $data[$nama] += $rs->fields['jml'];
              $rs->moveNext();
            }
		}

        foreach ($data as $k=>$v)
        {
            //$strXML .= "<set label='".str_replace(array('Biaya ','Pemakaian ','Administrasi '),array('','','Adm. '),$k)."' value='".$v."' />";
            $strXML .= "<set label='".$k."' value='".$v."' />";
        }

		$strXML .= "</chart>";
		return $strXML;
	}/*}}}*/
    
    function sub_generate_chart3($base)/*{{{*/
	{
        $m1 = $this->get_var('m1',date('m'));
		$m2 = $this->get_var('m2',date('m'));
		$y = $this->get_var('y',date('Y'));
		$xml_chart3 = str_replace("\\", "", $this->_get_detail_nonmedis($base,$m1,$m2,$y));
		$dtJSON[] = array('status'=>'1');
        $dtJSON[] = array(
		'chart3' => $xml_chart3,
		);
        die(json_encode($dtJSON));
	}/*}}}*/
    
    function _get_detail_nonmedis($base,$m1,$m2,$y)/*{{{*/
	{
		$strSQL = "SELECT 
                	e.kel_brg,sum(a.debet) as jml
                FROM gl_transdetail a
                	INNER JOIN mst_barang b ON (a.kode_brg = b.kode_brg)
                	INNER JOIN mst_golongan gol ON (gol.kode_golongan=b.kode_golbrg )
                	--INNER JOIN gl_coa c ON c.coaid = a.coaid
                	--INNER JOIN mst_kel_brg d ON (d.coa_inv = a.coaid AND d.is_log is true)
                    INNER JOIN mst_kel_brg e ON (e.kel_brg=b.kel_brg AND e.is_log is true)
                WHERE a.gttid = 5 AND a.kode_brg NOTNULL AND a.kode_gk NOTNULL AND 
                	a.vol NOTNULL AND a.kode_satuan NOTNULL AND a.reff_date NOTNULL AND a.vol>0
                	AND date_part('MONTH', a.trans_date) >= ".$m1." AND date_part('MONTH', a.trans_date) <= ".$m2." 
                	AND date_part('YEAR', a.trans_date) = ".$y."
                GROUP BY e.kel_brg
                ORDER BY e.kel_brg";
                
		$rs = $base->dbquery($strSQL);
		$rangewaktu = $this->_getRangewaktu($base, $m1, $m2,$y);
		
		$xmlHEAD = "<chart caption='Penerimaan Barang Non Medis' subcaption='".$rangewaktu."' bgColor='FFFFFF' showBorder='0' showValues='0' decimals='0' formatNumberScale='0' exportEnabled='1'>";
		if ($rs) {
			while (!$rs->EOF) {
				$xmlSet  .= "<set label='".str_replace(",","",str_replace(".","",str_replace("'","",$rs->fields['kel_brg'])))."' value='".$rs->fields['jml']."' />";
				$rs->moveNext();
			}
		}

		if($rs->EOF)
			$xmlSet  .= "<set label='' value='0' />";

		$xmlFOOT = "</chart>";
		$strXML = $xmlHEAD.$xmlSet.$xmlFOOT;
		return $strXML;
	}
    
    
    function sub_total_penerimaan($base)/*{{{*/
	{
		$m1 = $this->get_var('m1');
		$m2 = $this->get_var('m2');
		$y  = $this->get_var('y');
		$sql = "SELECT 
                	SUM(CASE WHEN (gol.is_log='f' OR gol.is_log IS NULL) THEN a.debet ELSE 0 END) AS medis,
                    SUM(CASE WHEN gol.is_log='t' THEN a.debet ELSE 0 END) AS nonmedis,
                	SUM(a.debet) as penerimaan_all
                FROM gl_transdetail a
                	INNER JOIN mst_barang b ON (a.kode_brg = b.kode_brg)
                	INNER JOIN mst_golongan gol ON (gol.kode_golongan=b.kode_golbrg )
                	--INNER JOIN gl_coa c ON c.coaid = a.coaid
                	--INNER JOIN mst_kel_brg d ON d.coa_inv = a.coaid
                    INNER JOIN mst_kel_brg e ON (e.kel_brg=b.kel_brg)
                WHERE a.gttid = 5 AND a.kode_brg NOTNULL AND a.kode_gk NOTNULL AND 
                	a.vol NOTNULL AND a.kode_satuan NOTNULL AND a.reff_date NOTNULL AND a.vol>0
                	AND date_part('MONTH', a.trans_date) >= ".$m1." AND date_part('MONTH', a.trans_date) <= ".$m2." 
                	AND date_part('YEAR', a.trans_date) = ".$y."
                ";
		//$rs = $base->dbQuery($sql);
		$rs = $base->db->CacheExecute($this->second_cached, $sql);
		//die($sql);
		if($rs->EOF) {
		  $dtJSON['status'] = 0;
		  $dtJSON['row'] = '0';
		} else {
		  $dtJSON['status'] = 1;
		  $data = "";
		  while(!$rs->EOF) {
			$data[0] = "Rp. ".$this->format_money($base,$rs->fields['medis']);
            $data[1] = "Rp. ".$this->format_money($base,$rs->fields['nonmedis']);
            $data[2] = "Rp. ".$this->format_money($base,$rs->fields['penerimaan_all']);
            $rs->moveNext();
		  }
		}
        //$data[1] = $this->format_money($base,$data[1]). ' juta';
        
		$dtJSON['row'] = $data;
    	die(json_encode($dtJSON));		
	}/*}}}*/
	
    
}
?>
