<?php 
loadClass('dateparse');

class Report_rl3 extends Report
{
	// {{{ Properties
    var $tpl = null;

    var $modname = 'Report';

    var $errmsg = '';

	var $nextRowMax = 40;

    function Report_rl3(&$base, $submenu = '')
    {
        $this->__construct($base, $submenu);
    }

    function __construct(&$base, $submenu = '')
    {
        if (!defined("BASE_LOADED")) die("report.report_rl3: base class not loaded");

        //run parent's constructor
        $this->modules();

        if (method_exists($this,"sub_$submenu"))
        {
            $func = "sub_$submenu";
            $this->$func($base);
        }
        else
        {
            htmldie("report.report_rl3: no submenu '$submenu' function");
        }

        return $this;
    }

    function sub_controller($base)/*{{{*/
    {
        $submenu = $this->get_var('cmd');
        if (method_exists($this,"sub_$submenu") &&
            (!eregi('controller',$submenu)))
        {
            $func = "sub_$submenu";
            $this->$func($base);
        } else {
            return $this->report_cara_bayar($base);
        }
    }
	
	
	function sub_report_cara_bayar($base)
	{
		$tpl=$base->_get_tpl('report_cara_bayar.html');
		
		$ynow  = $this->get_var('ryear',date('Y'));

		if($this->get_var('is_excel')=='1') {
			
		  $tpl = $base->_get_tpl('report_cara_bayar_xls.html');
		  
		  header('content-type: application/vnd.ms-excel');
		  header('Content-Disposition: attachment; filename='.$type_name.'_'.date('Y-m-d').'.xls');
		  $tpl->Assign('VNONE','none');
		}
		//$base->db->debug = 2;
		$sql = "SELECT DISTINCT to_char(gpend,'YYYY') AS thn
							FROM gl_period ORDER BY thn";
		$rs = $base->dbQuery($sql);
		$ryear = '<select name="ryear" id="ryear">';
		while (!$rs->EOF)
		{
		  $sel = '';
		  $i = $rs->fields['thn'];
		  if ($i == $ynow) $sel = 'selected';
		  $ryear .= "<option value='$i' $sel>$i</option>";
		  $rs->moveNext();
		}
		$ryear .= "</select>";
		$tpl->assign(array(
			'VKODE_RS' 		=> '-',//$base->dbGetOne("SELECT * FROM configs WHERE confname=''"),
			'VNAMA_RS'		=> $base->dbGetOne("SELECT data FROM configs WHERE confname='company_name'"),
			'VCB_YEAR'		=> $ryear,
			'VTAHUN'		=> $ynow,
		));
        
        
		$tpl->assign(array(
		'KODE_RS' 		=> $base->getLang('Kode RS'),
		'NAMA_RS'		=> $base->getLang('Nama RS'),
		'TAHUN'			=> $base->getLang('Tahun'),
		'NO' 			=> $base->getLang('No'),
		'CARA_BAYAR' 	=> $base->getLang(' Cara Bayar'),
		'PASIEN_RAWAT' 	=> $base->getLang('Pasien Rawat'),
		'JML_PAS_RAJAL' => $base->getLang('Jumlah Pasien Rawat jalan'),
		'JML_PAS_KELUAR' => $base->getLang('Jumlah Pasien keluar'),
		'JML_LAMA_DORAWAT' => $base->getLang('Jumlah Lama Rawat'),
		'LABORATORIUM' => $base->getLang('Laboratorium'),
		'RADIOLOGI' => $base->getLang('Radiologi'),
		'LAIN_LAIN' => $base->getLang('Lain-lain'),
		'MEMBAYAR' => $base->getLang('Membayar'),
		'PENUH' => $base->getLang('Penuh'),
		'KERINGANAN' => $base->getLang('Keringanan'),
		'ASURANSI' => $base->getLang('Asuransi'),
		'ASKES' => $base->getLang('Askes'),
		'ASURANSI_LAIN' => $base->getLang('Asuransi Lain'),
		'JAMKESMAS' => $base->getLang('Jamkesmas/Jamkesda'),
		'KONTRAK' => $base->getLang('Kontrak'),
		'GRATIS' => $base->getLang('Gratis'),
		'KARTU_SEHAT' => $base->getLang('Kartu Sehat'),
		'KETERANGAN_TIDAK_MAMPU' => $base->getLang('Keterangan Tidak Mampu'),
		'LAIN_LAIN' => $base->getLang('Lain-lain'),
		'TOTAL' => $base->getLang('Total'),
		'CARI'	=> $base->getLang('Cari'),
		'SID'	=> MYSID,
        'JMLBYRPNH'      => number_format($base->dbGetOne("SELECT COUNT (pid) FROM regpatient WHERE is_inpatient = true AND ifirm_id is null AND date_part('year', reg_date) =".$ynow."")),
        'JMLBYRPNHJLN'   => number_format($base->dbGetOne("SELECT COUNT (pid) FROM regpatient WHERE is_inpatient = false AND ifirm_id is null AND date_part('year', reg_date) =".$ynow."")),
        'JMLASULAIN'     => number_format($base->dbGetOne("SELECT COUNT (pid) FROM regpatient WHERE is_inpatient = true AND ifirm_id is not null AND date_part('year', reg_date) =".$ynow."")),
        'JMLASULAINJLN'  => number_format($base->dbGetOne("SELECT COUNT (pid) FROM regpatient WHERE is_inpatient = false AND ifirm_id is not null AND date_part('year', reg_date) =".$ynow."")),
		'JMLLAB'         => number_format($base->dbGetOne("SELECT count(a.pid)
                                                            FROM regpatient a JOIN laboratory_order_chem b ON (a.regpid = b.regpid)
                                                            WHERE  a.is_inpatient = 'f' AND
                                                                  a.ifirm_id is null AND
                                                                  date_part('year', a.reg_date) =".$ynow."")),

		'JMLRAD'         => number_format($base->dbGetOne("SELECT count(a.pid)
                                                            FROM regpatient a JOIN radiologi_order b ON (a.regpid = b.regpid)
                                                            WHERE  a.is_inpatient = 'f' AND
                                                                  a.ifirm_id is null AND
                                                                  date_part('year', a.reg_date) =".$ynow."")),
		
        'JMLASULAB'         => number_format($base->dbGetOne("SELECT count(a.pid)
                                                            FROM regpatient a JOIN laboratory_order_chem b ON (a.regpid = b.regpid)
                                                            WHERE  a.is_inpatient = 'f' AND
                                                                  a.ifirm_id is not null AND
                                                                  date_part('year', a.reg_date) =".$ynow."")),
                                                                  
        'JMLASURAD'         => number_format($base->dbGetOne("SELECT count(a.pid)
                                                            FROM regpatient a JOIN radiologi_order b ON (a.regpid = b.regpid)
                                                            WHERE  a.is_inpatient = 'f' AND
                                                                  a.ifirm_id is not null AND
                                                                  date_part('year', a.reg_date) =".$ynow."")),
        ));
        		
		$this->tpl = $tpl;
	}
	
	function sub_report_rujukan($base)
	{
		$tpl=$base->_get_tpl('report_rujukan_rl.html');

		if($this->get_var('is_excel')=='1') {
			
		  $tpl = $base->_get_tpl('report_rujukan_rl_xls.html');
		  
		  header('content-type: application/vnd.ms-excel');
		  header('Content-Disposition: attachment; filename='.$type_name.'_'.date('Y-m-d').'.xls');
		  $tpl->Assign('VNONE','none');
		}
		
		$ynow = $this->get_var('ryear',date('Y'));
		//$base->db->debug = 2;
		$sql = "SELECT DISTINCT to_char(gpend,'YYYY') AS thn
							FROM gl_period ORDER BY thn";
		$rs = $base->dbQuery($sql);
		$ryear = '<select name="ryear" id="ryear">';
		while (!$rs->EOF)
		{
		  $sel = '';
		  $i = $rs->fields['thn'];
		  if ($i == $ynow) $sel = 'selected';
		  $ryear .= "<option value='$i' $sel>$i</option>";
		  $rs->moveNext();
		}
		$ryear .= "</select>";
		
		$sql = "SELECT did,name_formal FROM department WHERE is_dept_list = '2'";
		$rs = $base->dbQuery($sql);
		
		$tpl->assign(array(
			'VKODE_RS' 		=> '-',//$base->dbGetOne("SELECT * FROM configs WHERE confname=''"),
			'VNAMA_RS'		=> $base->dbGetOne("SELECT data FROM configs WHERE confname='company_name'"),
			'VCB_YEAR'		=> $ryear,
			'VTAHUN'		=> $ynow,
		));
		
		$tpl->assign(array(
		'KODE_RS' 		=> $base->getLang('Kode RS'),
		'NAMA_RS'		=> $base->getLang('Nama RS'),
		'TAHUN'			=> $base->getLang('Tahun'),
		'NO' 			=> $base->getLang('No'),
		'JENIS_SPECIALIS' 	=> $base->getLang(' Jenis Spesialisasi'),
		'RUJUKAN' 	=> $base->getLang('Rujukan'),
		'DIRUJUK' => $base->getLang('Dirujuk'),
		'PUSKESMAS' => $base->getLang('Diterima Dari Puskesmas'),
		'FAS_LAIN' => $base->getLang('Diterima Dari Fasilitas Kesehatan Lain'),
		'RS_LAIN' => $base->getLang('Diterima Dari RS Lain'),
		'KMB_PUSKESMAS' => $base->getLang('Dikembalikan Ke Puskesmas'),
		'KMB_FAS_LAIN' => $base->getLang('Dikembalikan Ke Fasilitas Kesehatan Lain'),
		'KMB_RS_LAIN' => $base->getLang('Dikembalikan Ke RS Lain'),
		'PAS_RUJUKAN' => $base->getLang('Pasien Rujukan'),
		'PAS_SENDIRI' => $base->getLang('Pasien Datang Sendiri'),
		'DITERIMA_KMB' => $base->getLang('Diterima Kembali'),
		'CARI'	=> $base->getLang('Cari'),
		'SID'	=> MYSID,
        
        
//PUSKESMAS        
    	'RADPUSKE'		    => number_format($base->dbGetOne("select count(pid) as rad_dari_puskesmas from regpatient where current_dept_nr='16' and referrer_diagnosis='2' and to_char(reg_date,'yyyy') = '".$ynow."'")),
    	'PARUPUSKE'		    => number_format($base->dbGetOne("select count(pid) as rad_dari_puskesmas from regpatient where current_dept_nr='153' and referrer_diagnosis='2' and to_char(reg_date,'yyyy') = '".$ynow."'")),
    	'THTPUSKE'		    => number_format($base->dbGetOne("select count(pid) as rad_dari_puskesmas from regpatient where current_dept_nr='86' and referrer_diagnosis='2' and to_char(reg_date,'yyyy') = '".$ynow."'")),
    	'BEDAHPUSKE'		=> number_format($base->dbGetOne("select count(pid) as rad_dari_puskesmas from regpatient where current_dept_nr='20' and referrer_diagnosis='2' and to_char(reg_date,'yyyy') = '".$ynow."'")),
    	'OBGYNPUSKE'		=> number_format($base->dbGetOne("select count(pid) as rad_dari_puskesmas from regpatient where current_dept_nr='8' and referrer_diagnosis='2' and to_char(reg_date,'yyyy') = '".$ynow."'")),
    	'ANAKPUSKE'	       	=> number_format($base->dbGetOne("select count(pid) as rad_dari_puskesmas from regpatient where current_dept_nr='10' and referrer_diagnosis='2' and to_char(reg_date,'yyyy') = '".$ynow."'")),
    	'SARAFPUSKE'		=> number_format($base->dbGetOne("select count(pid) as rad_dari_puskesmas from regpatient where current_dept_nr='99' and referrer_diagnosis='2' and to_char(reg_date,'yyyy') = '".$ynow."'")),
    	'MATAPUSKE'	       	=> number_format($base->dbGetOne("select count(pid) as rad_dari_puskesmas from regpatient where current_dept_nr='9' and referrer_diagnosis='2' and to_char(reg_date,'yyyy') = '".$ynow."'")),
    	'GIMULPUSKE'		=> number_format($base->dbGetOne("select count(pid) as rad_dari_puskesmas from regpatient where current_dept_nr='4' and referrer_diagnosis='2' and to_char(reg_date,'yyyy') = '".$ynow."'")),
    	'KULAMINPUSKE'		=> number_format($base->dbGetOne("select count(pid) as rad_dari_puskesmas from regpatient where current_dept_nr='14' and referrer_diagnosis='2' and to_char(reg_date,'yyyy') = '".$ynow."'")),
    	'PUSKELAIN'	       	=> number_format($base->dbGetOne("select count(pid) as rad_dari_puskesmas from regpatient where current_dept_nr NOT IN ('16','153','86','20','8','10','99','9','4','14') and referrer_diagnosis='2' and to_char(reg_date,'yyyy') = '".$ynow."'")),
    	'TOTALPUSKE'		=> number_format($base->dbGetOne("select count(pid) as rad_dari_puskesmas from regpatient where referrer_diagnosis='2' and to_char(reg_date,'yyyy') = '".$ynow."'")),

//INISIATIP SENDIRI

    	'RADSENDIRI'		=> number_format($base->dbGetOne("select count(pid) as rad_dari_puskesmas from regpatient where current_dept_nr='16' and upper(referrer_dr) like upper('%sendiri%') and to_char(reg_date,'yyyy') = '".$ynow."'")),
    	'PARUSENDIRI'		=> number_format($base->dbGetOne("select count(pid) as rad_dari_puskesmas from regpatient where current_dept_nr='153'and upper(referrer_dr) like upper('%sendiri%') and to_char(reg_date,'yyyy') = '".$ynow."'")),
    	'THTSENDIRI'		=> number_format($base->dbGetOne("select count(pid) as rad_dari_puskesmas from regpatient where current_dept_nr='86' and upper(referrer_dr) like upper('%sendiri%') and to_char(reg_date,'yyyy') = '".$ynow."'")),
    	'SENDIRIBEDAH'		=> number_format($base->dbGetOne("select count(pid) as rad_dari_puskesmas from regpatient where current_dept_nr='20' and upper(referrer_dr) like upper('%sendiri%') and to_char(reg_date,'yyyy') = '".$ynow."'")),
    	'OBGYNSENDIRI'		=> number_format($base->dbGetOne("select count(pid) as rad_dari_puskesmas from regpatient where current_dept_nr='8' and upper(referrer_dr) like upper('%sendiri%') and to_char(reg_date,'yyyy') = '".$ynow."'")),
    	'SENDIRIANAK'		=> number_format($base->dbGetOne("select count(pid) as rad_dari_puskesmas from regpatient where current_dept_nr='10'  and upper(referrer_dr) like upper('%sendiri%') and to_char(reg_date,'yyyy') = '".$ynow."'")),
    	'SARAFSENDIRI'		=> number_format($base->dbGetOne("select count(pid) as rad_dari_puskesmas from regpatient where current_dept_nr='99' and upper(referrer_dr) like upper('%sendiri%') and to_char(reg_date,'yyyy') = '".$ynow."'")),
    	'MATASENDIRI'		=> number_format($base->dbGetOne("select count(pid) as rad_dari_puskesmas from regpatient where current_dept_nr='9' and upper(referrer_dr) like upper('%sendiri%') and to_char(reg_date,'yyyy') = '".$ynow."'")),
    	'GIMULSENDIRI'		=> number_format( $base->dbGetOne("select count(pid) as rad_dari_puskesmas from regpatient where current_dept_nr='4' and upper(referrer_dr) like upper('%sendiri%') and to_char(reg_date,'yyyy') = '".$ynow."'")),
    	'KULAMINSENDIRI'	=> number_format($base->dbGetOne("select count(pid) as rad_dari_puskesmas from regpatient where current_dept_nr='14' and upper(referrer_dr) like upper('%sendiri%') and to_char(reg_date,'yyyy') = '".$ynow."'")),
    	'SENDIRILAIN'		=> number_format($base->dbGetOne("select count(pid) as rad_dari_puskesmas from regpatient where current_dept_nr NOT IN ('16','153','86','20','8','10','99','9','4','14') and upper(referrer_dr) like upper('%sendiri%') and to_char(reg_date,'yyyy') = '".$ynow."'")),
    	'TOTALSENDIRI'		=> number_format($base->dbGetOne("select count(pid) from regpatient where upper(referrer_dr) like upper('%sendiri%') and to_char(reg_date,'yyyy') = '".$ynow."'")),

        


		));
        
        
        // sql pasien datang sendiri
        // select count(pid) from regpatient where referrer_dr like '%Keinginan Sendiri%'  and to_char(reg_date,'yyyy')='2012'
		
		$this->tpl = $tpl;
	}
	
	function sub_report_obat($base)
	{
		$tpl=$base->_get_tpl('report_obat_rl.html');
		$ynow = $this->get_var('ryear',date('Y'));

		if($this->get_var('is_excel')=='1') {
			
		  $tpl = $base->_get_tpl('report_obat_rl_xls.html');
		  
		  header('content-type: application/vnd.ms-excel');
		  header('Content-Disposition: attachment; filename='.$type_name.'_'.date('Y-m-d').'.xls');
		  $tpl->Assign('VNONE','none');
		}
		//$base->db->debug = 2;
		$sql = "SELECT DISTINCT to_char(gpend,'YYYY') AS thn
							FROM gl_period ORDER BY thn";
		$rs = $base->dbQuery($sql);
		$ryear = '<select name="ryear" id="ryear">';
		while (!$rs->EOF)
		{
		  $sel = '';
		  $i = $rs->fields['thn'];
		  if ($i == $ynow) $sel = 'selected';
		  $ryear .= "<option value='$i' $sel>$i</option>";
		  $rs->moveNext();
		}
		$ryear .= "</select>";


		$generika             = $base->dbGetOne("select count(kode_benbrg) from mst_barang where kode_benbrg='1001' and is_logistik ='f'");
        $nongefor             = $base->dbGetOne("select count(kode_benbrg) from mst_barang where kode_benbrg <> '1001' and is_logistik ='f' and kode_lokasi='11001'");
        //$nonge                = $base->dbGetOne("select count(kode_benbrg) from mst_barang where kode_benbrg <> '1001' and is_logistik ='f'");
	$nongenonfor          = $base->dbGetOne("select count(kode_brg) from mst_barang where kode_benbrg <> '1001' and is_logistik ='f' and kode_lokasi='12001'");
        $total                = $generika + $nongefor + $nongenonfor;//$generika + $nongefor + $nonge;

	//B : cv 24-03-2015
        $jmlgenerik           = $base->dbGetOne("SELECT count(x.kode_brg)
                                                FROM (
                                                                SELECT aa.kode_brg,cc.kode_lokasi,cc.kode_benbrg,SUM(aa.vol*bb.isikecil) AS stok
                                                                FROM 
                                                				    gl_transdetail aa
                                                					LEFT JOIN barang_satuan bb ON (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan)
                                                					INNER JOIN mst_barang cc ON (aa.kode_brg=cc.kode_brg)  
                                                                WHERE 1=1
                                                                    AND cc.kode_benbrg='1001'
                                                                    AND cc.is_logistik ='f' 
                                                                    AND date_part('year',aa.trans_date) <= '".$ynow."'
                                                                    AND aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL  AND aa.vol != 0
                                                                    AND aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL
                                                                    AND aa.gttid IS NOT NULL
                                                                GROUP BY aa.kode_brg,cc.kode_lokasi,cc.kode_benbrg
                                                                HAVING SUM(aa.vol*bb.isikecil) > 0
                                                ) x");
        $jmlnongefor          = $base->dbGetOne("SELECT count(x.kode_brg)
                                                FROM (
                                                                SELECT aa.kode_brg,cc.kode_lokasi,cc.kode_benbrg,SUM(aa.vol*bb.isikecil) AS stok
                                                                FROM 
                                                				    gl_transdetail aa
                                                					LEFT JOIN barang_satuan bb ON (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan)
                                                					INNER JOIN mst_barang cc ON (aa.kode_brg=cc.kode_brg)  
                                                                WHERE 1=1
                                                                    AND cc.kode_benbrg<>'1001'
                                                                    AND cc.kode_lokasi='11001'
                                                                    AND cc.is_logistik ='f' 
                                                                    AND date_part('year',aa.trans_date) <= '".$ynow."'
                                                                    AND aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL  AND aa.vol != 0
                                                                    AND aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL
                                                                    AND aa.gttid IS NOT NULL
                                                                GROUP BY aa.kode_brg,cc.kode_lokasi,cc.kode_benbrg
                                                                HAVING SUM(aa.vol*bb.isikecil) > 0
                                                ) x");
        $jmlnongenonfor       = $base->dbGetOne("SELECT count(x.kode_brg)
                                                FROM (
                                                                SELECT aa.kode_brg,cc.kode_lokasi,cc.kode_benbrg,SUM(aa.vol*bb.isikecil) AS stok
                                                                FROM 
                                                				    gl_transdetail aa
                                                					LEFT JOIN barang_satuan bb ON (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan)
                                                					INNER JOIN mst_barang cc ON (aa.kode_brg=cc.kode_brg)  
                                                                WHERE 1=1
                                                                    AND cc.kode_benbrg<>'1001'
                                                                    AND cc.kode_lokasi='12001'
                                                                    AND cc.is_logistik ='f' 
                                                                    AND date_part('year',aa.trans_date) <= '".$ynow."'
                                                                    AND aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL  AND aa.vol != 0
                                                                    AND aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL
                                                                    AND aa.gttid IS NOT NULL
                                                                GROUP BY aa.kode_brg,cc.kode_lokasi,cc.kode_benbrg
                                                                HAVING SUM(aa.vol*bb.isikecil) > 0
                                                ) x");
        $total_jml            = $jmlgenerik + $jmlnongefor + $jmlnongenonfor;
        
        $of_gen               = $base->dbGetOne("SELECT count(x.kode_brg)
                                                FROM (
                                                                SELECT aa.kode_brg,cc.kode_lokasi,cc.kode_benbrg,SUM(aa.vol*bb.isikecil) AS stok
                                                                FROM 
                                                				    gl_transdetail aa
                                                					LEFT JOIN barang_satuan bb ON (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan)
                                                					INNER JOIN mst_barang cc ON (aa.kode_brg=cc.kode_brg)  
                                                                WHERE 1=1
                                                                    AND cc.kode_benbrg='1001'
                                                                    AND cc.kode_lokasi='11001'
                                                                    AND cc.is_logistik ='f' 
                                                                    AND date_part('year',aa.trans_date) <= '".$ynow."'
                                                                    AND aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL  AND aa.vol != 0
                                                                    AND aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL
                                                                    AND aa.gttid IS NOT NULL
                                                                GROUP BY aa.kode_brg,cc.kode_lokasi,cc.kode_benbrg
                                                                HAVING SUM(aa.vol*bb.isikecil) > 0
                                                ) x");
        $of_nongefor          = $base->dbGetOne("SELECT count(x.kode_brg)
                                                FROM (
                                                                SELECT aa.kode_brg,cc.kode_lokasi,cc.kode_benbrg,SUM(aa.vol*bb.isikecil) AS stok
                                                                FROM 
                                                				    gl_transdetail aa
                                                					LEFT JOIN barang_satuan bb ON (aa.kode_brg=bb.kode_brg AND aa.kode_satuan=bb.kode_satuan)
                                                					INNER JOIN mst_barang cc ON (aa.kode_brg=cc.kode_brg)  
                                                                WHERE 1=1
                                                                    AND cc.kode_benbrg<>'1001'
                                                                    AND cc.kode_lokasi='11001'
                                                                    AND cc.is_logistik ='f' 
                                                                    AND date_part('year',aa.trans_date) <= '".$ynow."'
                                                                    AND aa.kode_brg IS NOT NULL AND aa.kode_gk IS NOT NULL AND aa.vol IS NOT NULL  AND aa.vol != 0
                                                                    AND aa.reff_date IS NOT NULL AND aa.kode_satuan IS NOT NULL
                                                                    AND aa.gttid IS NOT NULL
                                                                GROUP BY aa.kode_brg,cc.kode_lokasi,cc.kode_benbrg
                                                                HAVING SUM(aa.vol*bb.isikecil) > 0
                                                ) x");
        $of_nongenonfor       = 0;
        $total_of             = $of_gen + $of_nongefor + $of_nongenonfor;
        
        //Pelayanan Resep
        $sql_rajal          = "(SELECT DISTINCT (CASE WHEN LOWER(a.title) = 'retur' THEN i.kode_brg ELSE b.kode_brg END) as kode_brg
                        				FROM bill_patient_row a	
                        					 LEFT JOIN transaksi_d b ON a.bill_id = b.kode_trans_d 
                        					 LEFT JOIN regpatient f ON a.regpid = f.regpid
                        					 LEFT JOIN department g ON f.current_dept_nr = g.did
                        					 LEFT JOIN (
                        					 			SELECT kode_brg, kode_satuan, SUM(vol) as banyak, other_id, reff_code,gltid
                        					 			FROM gl_transdetail
                        								WHERE gttid = 55
                                                              AND date_part('year',trans_date) = '".$ynow."'
                        									  AND gttid_type = 1
                        									  
                        								GROUP BY kode_brg, kode_satuan, other_id, reff_code, gltid
                        								) i ON a.retur_bprid = i.other_id
                        										-- biar ga duplikat di filter BILL_ID nya
                                                				 AND i.gltid = a.bill_id
                        				WHERE a.bphid IN (16,29,30,40,43)
                                              AND date_part('year',a.input_date) = '".$ynow."'
                                              AND f.is_inpatient = 'f' AND f.current_dept_nr <> 18 
                                        ) a";
        $sql_igd            = "(SELECT DISTINCT (CASE WHEN LOWER(a.title) = 'retur' THEN i.kode_brg ELSE b.kode_brg END) as kode_brg
                        				FROM bill_patient_row a	
                        					 LEFT JOIN transaksi_d b ON a.bill_id = b.kode_trans_d 
                        					 LEFT JOIN regpatient f ON a.regpid = f.regpid
                        					 LEFT JOIN department g ON f.current_dept_nr = g.did
                        					 LEFT JOIN (
                        					 			SELECT kode_brg, kode_satuan, SUM(vol) as banyak, other_id, reff_code,gltid
                        					 			FROM gl_transdetail
                        								WHERE gttid = 55
                                                              AND date_part('year',trans_date) = '".$ynow."'
                        									  AND gttid_type = 1
                        									  
                        								GROUP BY kode_brg, kode_satuan, other_id, reff_code, gltid
                        								) i ON a.retur_bprid = i.other_id
                        										-- biar ga duplikat di filter BILL_ID nya
                                                				 AND i.gltid = a.bill_id
                        				WHERE a.bphid IN (16,29,30,40,43)
                                              AND date_part('year',a.input_date) = '".$ynow."'
                                              AND f.is_inpatient = 'f' AND f.current_dept_nr = 18  
                                        ) a";
        $sql_ranap          = "(SELECT DISTINCT (CASE WHEN LOWER(a.title) = 'retur' THEN i.kode_brg ELSE b.kode_brg END) as kode_brg
                        				FROM bill_patient_row a	
                        					 LEFT JOIN transaksi_d b ON a.bill_id = b.kode_trans_d 
                        					 LEFT JOIN regpatient f ON a.regpid = f.regpid
                        					 LEFT JOIN department g ON f.current_dept_nr = g.did
                        					 LEFT JOIN (
                        					 			SELECT kode_brg, kode_satuan, SUM(vol) as banyak, other_id, reff_code,gltid
                        					 			FROM gl_transdetail
                        								WHERE gttid = 55
                                                              AND date_part('year',trans_date) = '".$ynow."'
                        									  AND gttid_type = 1
                        									  
                        								GROUP BY kode_brg, kode_satuan, other_id, reff_code, gltid
                        								) i ON a.retur_bprid = i.other_id
                        										-- biar ga duplikat di filter BILL_ID nya
                                                				 AND i.gltid = a.bill_id
                        				WHERE a.bphid IN (16,29,30,40,43)
                                              AND date_part('year',a.input_date) = '".$ynow."'
                                              AND f.is_inpatient = 't' 
                                        ) a";
        //hitung rajal
        $rj_g               = $base->dbGetOne("SELECT count(a.kode_brg)	FROM ".$sql_rajal." , mst_barang b WHERE a.kode_brg = b.kode_brg AND b.is_logistik ='f' AND b.kode_benbrg='1001'");
        $rj_ngf             = $base->dbGetOne("SELECT count(a.kode_brg)	FROM ".$sql_rajal." , mst_barang b WHERE a.kode_brg = b.kode_brg AND b.is_logistik ='f' AND b.kode_benbrg<>'1001' AND b.kode_lokasi='11001'");
        $rj_ngnf            = $base->dbGetOne("SELECT count(a.kode_brg)	FROM ".$sql_rajal." , mst_barang b WHERE a.kode_brg = b.kode_brg AND b.is_logistik ='f' AND b.kode_benbrg<>'1001' AND b.kode_lokasi='12001'");
        $rj_tot             = $rj_g + $rj_ngf + $rj_ngnf;
        
        //hitung igd
        $igd_g               = $base->dbGetOne("SELECT count(a.kode_brg)	FROM ".$sql_igd." , mst_barang b WHERE a.kode_brg = b.kode_brg AND b.is_logistik ='f' AND b.kode_benbrg='1001'");
        $igd_ngf             = $base->dbGetOne("SELECT count(a.kode_brg)	FROM ".$sql_igd." , mst_barang b WHERE a.kode_brg = b.kode_brg AND b.is_logistik ='f' AND b.kode_benbrg<>'1001' AND b.kode_lokasi='11001'");
        $igd_ngnf            = $base->dbGetOne("SELECT count(a.kode_brg)	FROM ".$sql_igd." , mst_barang b WHERE a.kode_brg = b.kode_brg AND b.is_logistik ='f' AND b.kode_benbrg<>'1001' AND b.kode_lokasi='12001'");
        $igd_tot             = $igd_g + $igd_ngf + $igd_ngnf;
        
        //hitung ranap
        $ri_g               = $base->dbGetOne("SELECT count(a.kode_brg)	FROM ".$sql_ranap." , mst_barang b WHERE a.kode_brg = b.kode_brg AND b.is_logistik ='f' AND b.kode_benbrg='1001'");
        $ri_ngf             = $base->dbGetOne("SELECT count(a.kode_brg)	FROM ".$sql_ranap." , mst_barang b WHERE a.kode_brg = b.kode_brg AND b.is_logistik ='f' AND b.kode_benbrg<>'1001' AND b.kode_lokasi='11001'");
        $ri_ngnf            = $base->dbGetOne("SELECT count(a.kode_brg)	FROM ".$sql_ranap." , mst_barang b WHERE a.kode_brg = b.kode_brg AND b.is_logistik ='f' AND b.kode_benbrg<>'1001' AND b.kode_lokasi='12001'");
        $ri_tot             = $ri_g + $ri_ngf + $ri_ngnf;
        //E: cv 24-03-2015

		$tpl->assign(array(
			'VKODE_RS' 		=> '-',//$base->dbGetOne("SELECT * FROM configs WHERE confname=''"),
			'VNAMA_RS'		=> $base->dbGetOne("SELECT data FROM configs WHERE confname='company_name'"),
			'VCB_YEAR'		=> $ryear,
			'VTAHUN'		=> $ynow,
            		'GENERIKA'      => number_format($generika),
            		'NONGEFOR'      => number_format($nongefor),
            		//'NONGE'         => number_format($nonge),
			'NONGENONFOR'   => number_format($nongenonfor),
            		'TOTAL'         => number_format($total),

			//B : cv 24-03-2015
            'JML_GEN'       => number_format($jmlgenerik),
            'JML_NONGEFOR'  => number_format($jmlnongefor),
            'JML_NONGENONFOR'=>number_format($jmlnongenonfor),
            'TOTAL_JML'     => number_format($total_jml),
            
            'OF_GEN'        => number_format($of_gen),
            'OF_NONGEFOR'   => number_format($of_nongefor),
            'OF_NONGENONFOR'=> number_format($of_nongenonfor),
            'TOTAL_OF'      => number_format($total_of),
            
            'RJ_G'          => number_format($rj_g),
            'RJ_NGF'        => number_format($rj_ngf),
            'RJ_NGNF'       => number_format($rj_ngnf),
            'RJ_TOT'        => number_format($rj_tot),
                
            'IGD_G'         => number_format($igd_g),
            'IGD_NGF'       => number_format($igd_ngf),
            'IGD_NGNF'      => number_format($igd_ngnf),
            'IGD_TOT'       => number_format($igd_tot),
            
            'RI_G'          => number_format($ri_g),
            'RI_NGF'        => number_format($ri_ngf),
            'RI_NGNF'       => number_format($ri_ngnf),
            'RI_TOT'        => number_format($ri_tot),
            //E : cv 24-03-2015
		));
		
		$tpl->assign(array(
		'KODE_RS' 		=> $base->getLang('Kode RS'),
		'NAMA_RS'		=> $base->getLang('Nama RS'),
		'TAHUN'			=> $base->getLang('Tahun'),
		'NO' 			=> $base->getLang('No'),
		'GOLONGAN_OBAT' 	=> $base->getLang(' Golongan Obat'),
		'JUMLAH_GOLONGAN_OBAT' 	=> $base->getLang('Jumlah Item Obat'),
		'JUMLAH_ITEM' => $base->getLang('Jumlah Item Obat Yang Tersedia Di Rumah Sakit'),
		'JUMLAH_ITEM_FORMULATORIUM' => $base->getLang('Jumlah Item Obat Formulatorium Yang Tersedia Di Rumah Sakit'),
		'RAJAL' => $base->getLang('Rawat Jalan'),
		'IGD' => $base->getLang('IGD'),
		'RANAP' => $base->getLang('Rawat Inap'),
		'CARI'	=> $base->getLang('Cari'),
		'SID'	=> MYSID,
		));
		
		$this->tpl = $tpl;
	}
	
	function sub_report_kb($base)
	{
     if($this->get_var('Submit')=='xls') {
          $tpl=$base->_get_tpl('xls_kegiatan_kb.html');
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename='.$type_name.''.'kegiatan_kb'.'.xls');
        } else $tpl=$base->_get_tpl('kegiatan_kb.html');

		
		
		
		$ynow = $this->get_var('ryear',date('Y'));
		//$base->db->debug = 2;
		$sql = "SELECT DISTINCT to_char(gpend,'YYYY') AS thn
							FROM gl_period ORDER BY thn";
		$rs = $base->dbQuery($sql);
		$ryear = '<select name="ryear">';
		while (!$rs->EOF)
		{
		  $sel = '';
		  $i = $rs->fields['thn'];
		  if ($i == $ynow) $sel = 'selected';
		  $ryear .= "<option value='$i' $sel>$i</option>";
		  $rs->moveNext();
		}
		$ryear .= "</select>";
		
		$sql = "SELECT did,name_formal FROM department WHERE is_dept_list = '2'";
		$rs = $base->dbQuery($sql);
		
		$tpl->assign(array(
			'VKODE_RS' 		=> '-',//$base->dbGetOne("SELECT * FROM configs WHERE confname=''"),
			'VNAMA_RS'		=> $base->dbGetOne("SELECT data FROM configs WHERE confname='company_name'"),
			'VCB_YEAR'		=> $ryear,
			'VTAHUN'		=> $ynow,
		));
		
		$tpl->assign(array(
		'KODE_RS' 		=> $base->getLang('Kode RS'),
		'NAMA_RS'		=> $base->getLang('Nama RS'),
		'TAHUN'			=> $base->getLang('Tahun'),
		'NO' 			=> $base->getLang('No'),
		'METODA' 	=> $base->getLang('Metoda'),
		'KONSELING' 	=> $base->getLang('Konseling'),
		'KB_BARU_DENGAN_CARA_MASUK' => $base->getLang('KB Baru Dengan Cara Masuk'),
		'KB_BARU_DENGAN_KONDISI' => $base->getLang('KB Baru Dengan Kondisi'),
		'KUNJUNGAN_ULANG' => $base->getLang('Kunjungan Ulang'),
		'KELUHAN_EFEK_SAMPING' => $base->getLang('Keluhan Efek Samping'),
		'ANC' => $base->getLang('ANC'),
		'PASCA_PERSALINAN' 	=> $base->getLang('Pasca Persalinan'),
		'BUKAN_RUJUKAN' => $base->getLang('Bukan Rujukan'),
		'RUJUKAN_RANAP' => $base->getLang('Rujukan Rawat Inap'),
		'RUJUKAN_RAJAL' => $base->getLang('Rujukan Rawat Jalan'),
		'TOTAL' => $base->getLang('Total'),
		'PASCA_PERSALINAN_NIFAS' => $base->getLang('Pasca Persalinan / Nifas'),
		'ABORTUS' => $base->getLang('ABORTUS'),
		'LAINNYA' => $base->getLang('Lainnya'),
		'JUMLAH' => $base->getLang('Jumlah'),
		'DIRUJUK' => $base->getLang('Dirujuk'),
		'CARI'	=> $base->getLang('Cari'),
		'SID'	=> MYSID,
		));
		
		$this->tpl = $tpl;
	}
	
	function sub_kesehatan_jiwa($base)
	{
     if($this->get_var('Submit')=='xls') {
          $tpl=$base->_get_tpl('xls_report__kesehatan_jiwa.html');
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename='.$type_name.''.'kesehatan_jiwa'.'.xls');
        } else $tpl=$base->_get_tpl('report__kesehatan_jiwa.html');	

		
		
		$ynow = $this->get_var('ryear',date('Y'));
		//$base->db->debug = 2;
		$sql = "SELECT DISTINCT to_char(gpend,'YYYY') AS thn
							FROM gl_period ORDER BY thn";
		$rs = $base->dbQuery($sql);
		$ryear = '<select name="ryear">';
		while (!$rs->EOF)
		{
		  $sel = '';
		  $i = $rs->fields['thn'];
		  if ($i == $ynow) $sel = 'selected';
		  $ryear .= "<option value='$i' $sel>$i</option>";
		  $rs->moveNext();
		}
		$ryear .= "</select>";
		
		$sql = "SELECT did,name_formal FROM department WHERE is_dept_list = '2'";
		$rs = $base->dbQuery($sql);
		
		$tpl->assign(array(
			'VKODE_RS' 		=> '-',//$base->dbGetOne("SELECT * FROM configs WHERE confname=''"),
			'VNAMA_RS'		=> $base->dbGetOne("SELECT data FROM configs WHERE confname='company_name'"),
			'VCB_YEAR'		=> $ryear,
			'VTAHUN'		=> $ynow,
		));
		
		$tpl->assign(array(
		'KODE_RS' 		=> $base->getLang('Kode RS'),
		'NAMA_RS'		=> $base->getLang('Nama RS'),
		'TAHUN'			=> $base->getLang('Tahun'),
		'NO' 			=> $base->getLang('No'),
		'LAYANAN'		=> $base->getLang('Layanan'),
		'JUMLAH'		=> $base->getLang('Jumlah'),
		'CARI'			=> $base->getLang('Cari'),
		'SID'			=> MYSID,
		));
		
		$this->tpl = $tpl;
	}
	
	function sub_pelayanan_khusus($base)
	{
     if($this->get_var('Submit')=='xls') {
          $tpl=$base->_get_tpl('xls_pelayanan_khusus.html');
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename='.$type_name.''.'pelayanan_khusus'.'.xls');
        } else $tpl=$base->_get_tpl('pelayanan_khusus.html');	

		
		
		$ynow = $this->get_var('ryear',date('Y'));
		//$base->db->debug = 2;
		$sql = "SELECT DISTINCT to_char(gpend,'YYYY') AS thn
							FROM gl_period ORDER BY thn";
		$rs = $base->dbQuery($sql);
		$ryear = '<select name="ryear">';
		while (!$rs->EOF)
		{
		  $sel = '';
		  $i = $rs->fields['thn'];
		  if ($i == $ynow) $sel = 'selected';
		  $ryear .= "<option value='$i' $sel>$i</option>";
		  $rs->moveNext();
		}
		$ryear .= "</select>";
		
		$sql = "SELECT did,name_formal FROM department WHERE is_dept_list = '2'";
		$rs = $base->dbQuery($sql);
		
		$tpl->assign(array(
			'VKODE_RS' 		=> '-',//$base->dbGetOne("SELECT * FROM configs WHERE confname=''"),
			'VNAMA_RS'		=> $base->dbGetOne("SELECT data FROM configs WHERE confname='company_name'"),
			'VCB_YEAR'		=> $ryear,
			'VTAHUN'		=> $ynow,
		));
		
		$tpl->assign(array(
		'KODE_RS' 		=> $base->getLang('Kode RS'),
		'NAMA_RS'		=> $base->getLang('Nama RS'),
		'TAHUN'			=> $base->getLang('Tahun'),
		'NO' 			=> $base->getLang('No'),
		'LAYANAN'		=> $base->getLang('Layanan'),
		'JUMLAH'		=> $base->getLang('Jumlah'),
		'CARI'			=> $base->getLang('Cari'),
		'SID'			=> MYSID,
		));
		
		$this->tpl = $tpl;
	}



	function sub_rehab_medik($base)
	{
     if($this->get_var('Submit')=='xls') {
          $tpl=$base->_get_tpl('xls_rehab_medikrl.html');
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename='.$type_name.''.'rehabilitasi_medik'.'.xls');
        } else $tpl=$base->_get_tpl('rehab_medikrl.html');	

		
		
		$ynow = $this->get_var('ryear',date('Y'));
		//$base->db->debug = 2;
		$sql = "SELECT DISTINCT to_char(gpend,'YYYY') AS thn
							FROM gl_period ORDER BY thn";
		$rs = $base->dbQuery($sql);
		$ryear = '<select name="ryear">';
		while (!$rs->EOF)
		{
		  $sel = '';
		  $i = $rs->fields['thn'];
		  if ($i == $ynow) $sel = 'selected';
		  $ryear .= "<option value='$i' $sel>$i</option>";
		  $rs->moveNext();
		}
		$ryear .= "</select>";
		
		$sql = "SELECT did,name_formal FROM department WHERE is_dept_list = '2'";
		$rs = $base->dbQuery($sql);
		
		$tpl->assign(array(
			'VKODE_RS' 		=> '-',//$base->dbGetOne("SELECT * FROM configs WHERE confname=''"),
			'VNAMA_RS'		=> $base->dbGetOne("SELECT data FROM configs WHERE confname='company_name'"),
			'VCB_YEAR'		=> $ryear,
			'VTAHUN'		=> $ynow,
		));
		
		$tpl->assign(array(
		'KODE_RS' 		=> $base->getLang('Kode RS'),
		'NAMA_RS'		=> $base->getLang('Nama RS'),
		'TAHUN'			=> $base->getLang('Tahun'),
		'NO' 			=> $base->getLang('No'),
		'LAYANAN'		=> $base->getLang('Layanan'),
		'JUMLAH'		=> $base->getLang('Jumlah'),
		'CARI'			=> $base->getLang('Cari'),
		'SID'			=> MYSID,
		));
		
		$this->tpl = $tpl;
	}

	function sub_rehab_medik_new($base)
	{
		$is_excel = $this->get_var('is_excel');
		$inp = $this->get_var('inp');
		#$base->db->debug = true;
		//if($_SESSION['userdata']->pid==2) $base->db->debug = false; # debug
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=statistik_rehab_result_all.xls');
			$tpl = $base->_get_tpl('rehab_medik_lap_excel.html');
			// CSS. dadan 2006-08-31
			$filename 	= $base->kcfg['basedir']."/images/style.css";
			$fd 		= fopen ($filename, "r");
			$css 		= fread ($fd, filesize ($filename));
			fclose ($fd);
			$tpl->assign('STYLE.CSS'	, $css);
		}
		else
		{
			$tpl = $base->_get_tpl('rehab_medik_lap.html');
		}
		$tpl->defineDynamicBlock('row');
		
		$ynow = $this->get_var('ryear',date('Y'));
		//$base->db->debug = 2;
		$sql = "SELECT DISTINCT to_char(gpend,'YYYY') AS thn
							FROM gl_period ORDER BY thn";
		$rs = $base->dbQuery($sql);
		$ryear = '<select name="ryear">';
		while (!$rs->EOF)
		{
		  $sel = '';
		  $i = $rs->fields['thn'];
		  if ($i == $ynow) $sel = 'selected';
		  $ryear .= "<option value='$i' $sel>$i</option>";
		  $rs->moveNext();
		}
		$ryear .= "</select>";
		
		
		$sql = "SELECT b.subname, pt.ptiid, pt.tdkname, count(rd.ptid) as jumlah
				FROM rehab_medik_tindakan_list rd 
				INNER JOIN poly_tdk_list pt ON pt.ptiid = rd.ptiid 
				INNER JOIN poly_tdk_sub b ON ( pt.ptsid=b.ptsid AND b.did=23)
				INNER JOIN regpatient rg ON rd.regpid = rg.regpid 
				INNER JOIN person p ON rg.pid = p.pid 
				WHERE rd.is_confirmed='t' 
				  --AND date(rd.tgl_tindakan) between date('".$yy."-".$mm."-".$dd."') and date('".$yy2."-".$mm2."-".$dd2."') 
				  --AND rg.is_inpatient='{$inp}' 
				  AND TO_CHAR(rd.tgl_tindakan,'YYYY') = '$ynow'
				  AND ((rd.paket_parent_ptid IS NULL) OR 
					   (rd.jml_tdk_paket IS NOT NULL AND rd.paket_parent_ptid IS NOT NULL)) 
				GROUP BY b.subname, pt.ptiid, pt.tdkname 
				ORDER BY pt.tdkname ";
		//if($_SESSION['userdata']->pid==1) echo "<pre>$sql</pre>";
		$rs = $base->dbQuery($sql);
		if($rs->EOF) $tpl->assign('row','<tr><td>Data kosong</td></tr>');
		$no = 1;
		$no_header = 1;
		while(!$rs->EOF)
		{
			$new_group = $rs->fields['subname'];
			if($group != $new_group)
			{
				$tpl->assignDynamic('row',array(
					'VNO2'		=> $no_header,
					'VNAMA2'	=> '<strong>'.$rs->fields['subname'].'<strong>',
					'VJUMLAH2'	=> '',
				));
				$no_header++;
				$group = $new_group;
			}
			else
			{
				$no_header1 = $no_header-1;
				$total2 += $rs->fields['jumlah'];
				if($rs->fields['jumlah']==0) $jumlah = '-';
				else $jumlah = $rs->fields['jumlah'];
				$tpl->assignDynamic('row',array(
					'VNO2'		=> $no_header1.'.'.$no,
					'VNAMA2'	=> '&nbsp;&nbsp;'.$rs->fields['tdkname'],
					'VJUMLAH2'	=> $jumlah,
				));				
				$rs->movenext();
				$no++;
			}
			$tpl->parseConcatDynamic('row');
		}
		$tpl->assign(array(
		'TOTAL2'	=> $total2,
		'NAMA2'		=> $base->getlang('Jenis Tindakan'),
		'Jumlah'	=>$base->getlang('Jumlah'),
		'Total'		=>$base->getlang('Total'),
		'VCB_YEAR'	=> $ryear,
		'VKODE_RS' 		=> '-',//$base->dbGetOne("SELECT * FROM configs WHERE confname=''"),
		'VNAMA_RS'		=> $base->dbGetOne("SELECT data FROM configs WHERE confname='company_name'"),
		'VCB_YEAR'		=> $ryear,
		'VTAHUN'		=> $ynow,
		'KODE_RS' 		=> $base->getLang('Kode RS'),
		'NAMA_RS'		=> $base->getLang('Nama RS'),
		'TAHUN'			=> $base->getLang('Tahun'),
		'Lihat'			=> $base->getLang('Lihat'),
		'VYNOW'			=> $ynow,
		'Pemeriksaan'	=> $base->getLang('RL. 3.9 PELAYANAN REHABILITASI MEDIK'),
		'SID'		=> MYSID,
		));
		
		$this->tpl = $tpl;
	}

	function sub_lab($base)
	{
     if($this->get_var('Submit')=='xls') {
          $tpl=$base->_get_tpl('xls_rl_lab.html');
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename='.$type_name.''.'kegiatan_laboratorium'.'.xls');
        } else $tpl=$base->_get_tpl('rl_lab.html');
		
		
		$ynow = $this->get_var('ryear',date('Y'));
		//$base->db->debug = 2;
		$sql = "SELECT DISTINCT to_char(gpend,'YYYY') AS thn
							FROM gl_period ORDER BY thn";
		$rs = $base->dbQuery($sql);
		$ryear = '<select name="ryear">';
		while (!$rs->EOF)
		{
		  $sel = '';
		  $i = $rs->fields['thn'];
		  if ($i == $ynow) $sel = 'selected';
		  $ryear .= "<option value='$i' $sel>$i</option>";
		  $rs->moveNext();
		}
		$ryear .= "</select>";
		
		$sql = "SELECT did,name_formal FROM department WHERE is_dept_list = '2'";
		$rs = $base->dbQuery($sql);
		
		$tpl->assign(array(
			'VKODE_RS' 		=> '-',//$base->dbGetOne("SELECT * FROM configs WHERE confname=''"),
			'VNAMA_RS'		=> $base->dbGetOne("SELECT data FROM configs WHERE confname='company_name'"),
			'VCB_YEAR'		=> $ryear,
			'VTAHUN'		=> $ynow,
		));
		
		$tpl->assign(array(
		'KODE_RS' 		=> $base->getLang('Kode RS'),
		'NAMA_RS'		=> $base->getLang('Nama RS'),
		'TAHUN'			=> $base->getLang('Tahun'),
		'NO' 			=> $base->getLang('No'),
		'LAYANAN'		=> $base->getLang('Layanan'),
		'JUMLAH'		=> $base->getLang('Jumlah'),
		'CARI'			=> $base->getLang('Cari'),
		'SID'			=> MYSID,
		));
		
		$this->tpl = $tpl;
	}
    
	function sub_lab_new($base)/*{{{*/
	{
		//$base->db->debug = true;
		$exc=$this->get_var('exc');
		$tpl=$base->_get_tpl('rl_lab_new.html');
		if($exc=='t') {
			$tpl=$base->_get_tpl('rl_lab_new_excel.html');
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=laboratorium_biaya_pemeriksaan.'.xls);
		}
		
		$tpl->defineDynamicBlock('row');
		$dp = new dateparse;
		
		$ynow = $this->get_var('ryear',date('Y'));
		//$base->db->debug = 2;
		$sql = "SELECT DISTINCT to_char(gpend,'YYYY') AS thn
							FROM gl_period ORDER BY thn";
		$rs = $base->dbQuery($sql);
		$ryear = '<select name="ryear">';
		while (!$rs->EOF)
		{
		  $sel = '';
		  $i = $rs->fields['thn'];
		  if ($i == $ynow) $sel = 'selected';
		  $ryear .= "<option value='$i' $sel>$i</option>";
		  $rs->moveNext();
		}
		$ryear .= "</select>";
		
		$d=$this->get_var('d');
		if ($d) $m=$this->get_var('m');
		if (!$d) $d=date("d");
		if ($m) $y=$this->get_var('y');
		if (!$m) $m=date("m");
		if ($y) $tgl_reg=$y.'-'.$m.'-'.$d;
		if (!$y) $y=date("Y");
		if (!$tgl_reg) $tgl_reg=date("Y-m-d");
		
		$d2=$this->get_var('d2');
		if($d2) $m2=$this->get_var('m2');
		if(!$d2) $d2=date("d");
		if($m2) $y2=$this->get_var('y2');
		if(!$m2) $m2=date("m");
		if($y2) $tgl_reg2=$y2.'-'.$m2.'-'.$d2;
		if(!$y2)  $y2=date("Y");
		if(!$tgl_reg2) $tgl_reg2=date("Y-m-d");
		
		$hariini = date("Y-m-d H:i:s");
		$tstamp = mktime(date('G'),0,0,$m,$d,$y);
		$tstamp2=mktime(date('G'),0,0,$m2,$d2,$y2);
		$tgl_key = date('Y-m-d',$tstamp);
		$tgl_key2=date('Y-m-d',$tstamp2);
	
	
		$tgls .= "<select name=\"d\" >\r\n".dateparse::get_combo_option_date($d)."</select>&nbsp;-&nbsp;\r\n";
		$tgls .= "<select name=\"m\" >\r\n".dateparse::get_combo_option_month_long($m)."</select>&nbsp;-&nbsp;\r\n";
		$tgls .= "<select name=\"y\" >\r\n".dateparse::get_combo_option_year($y,date('Y')-3,date('Y'))."</select>\r\n";
	
		$tgls2 .= "<select name=\"d2\" >\r\n".dateparse::get_combo_option_date($d2)."</select>&nbsp;-&nbsp;\r\n";
		$tgls2 .= "<select name=\"m2\" >\r\n".dateparse::get_combo_option_month_long($m2)."</select>&nbsp;-&nbsp;\r\n";
		$tgls2 .= "<select name=\"y2\" >\r\n".dateparse::get_combo_option_year($y2,date('Y')-3,date('Y'))."</select>\r\n";
		
			if($exc=='t') {
				$tgls = $dp->dbtstamp2string($tgl_key);
				$tgls2 = $dp->dbtstamp2string($tgl_key2);
				$tampil = '';
				$excel = '';
			} else {
				$tampil = '<input type="button" name="login_button" value="'.$base->getLang('Tampil').'" onclick="loadSearch(this.form);" />';
				$excel = '<input name="bExcel" type="button" id="bExcel" value="Save to Excel" onclick="saveToExcel(this.form);" />';
			}
		//erik	
		$tpl->Assign(array(
		'mod'	 => $this->get_var('mod'),
		'AWAL'	 => $tgls,
		'AKHIR'	 => $tgls2,
		'TAMPIL' => $tampil,
		'EXCEL'	 => $excel,
		'VCB_YEAR'	=> $ryear,
		'VKODE_RS' 		=> '-',//$base->dbGetOne("SELECT * FROM configs WHERE confname=''"),
		'VNAMA_RS'		=> $base->dbGetOne("SELECT data FROM configs WHERE confname='company_name'"),
		'VCB_YEAR'		=> $ryear,
		'VTAHUN'		=> $ynow,
		'KODE_RS' 		=> $base->getLang('Kode RS'),
		'NAMA_RS'		=> $base->getLang('Nama RS'),
		'TAHUN'			=> $base->getLang('Tahun'),
		));
	
		if($this->get_var('cmd')=="lab_new")
		{
			$sql="SELECT count(A.lpid) AS jml, A.lpid,C.lpname 
				  FROM laboratory_order_chem_detail A
					INNER JOIN (SELECT a.lpname, a.lpid as lpid2 
								FROM laboratory_param a) C
						ON A.lpid=C.lpid2 
					INNER JOIN laboratory_order_chem D 
						ON A.locid=D.locid 
				  WHERE  date(D.order_date)>= '$tgl_key%'
					AND date(D.order_date)<='$tgl_key2%' 
					--and D.is_valid='t'
					AND A.is_billed='t'
					AND A.lpid_parent IS NULL 
				  GROUP BY A.lpid,C.lpname";
								
			$sql = "SELECT d.lpgid, d.lpgrname, a.lpid, c.lpname, count(a.lodid) AS jml ,SUM(e.amount+e.potongan) as amount
							FROM laboratory_order_chem_detail a LEFT JOIN bill_patient_row e ON e.bphid = 4 AND e.bill_id = a.lodid, laboratory_order_chem b, 
									 laboratory_param c, lab_paramgroup d
							WHERE TO_CHAR(b.order_date,'YYYY') = '$ynow'
										AND a.is_billed='t' AND a.lpid_parent IS NULL AND a.locid = b.locid 
										AND a.lpid = c.lpid AND c.lpgid = d.lpgid
							GROUP BY d.lpgid, d.lpgrname, a.lpid, c.lpname
							ORDER BY UPPER(d.lpgrname), UPPER(c.lpname)";
			#echo '<pre>'.$sql.'</pre>';
			
			if(!$exc) {
				/*foreach($this->P as $k => $v)
				{
					$add_link .= "&".$k."=".$v;
				}
				$link = "&mod=report_rl3_list&cmd=lab_new".$add_link;
				global $QUERY_STRING;
				$QUERY_STRING = $link; 
		
				$p = new TeraNavbar($base);
					  
					$rs = $p->Execute($sql,'50','50');
				$l = "";
				$links = $p->getlinks("all", "on");
				for ($y = 0; $y < count($links); $y++)
				{
					$l .= $links[$y] . "&nbsp;&nbsp;";
				}
				$tpl->assign('PREVNEXT',$l);*/
				$rs = $base->dbQuery($sql);
				$tpl->assign('PREVNEXT','');
			} else {
				$rs = $base->dbQuery($sql);
				$tpl->assign('PREVNEXT','');
			}
			$i=@intval($this->get_var('row') * 50);
		
			if($rs->EOF)
			{
				$tpl->assign(array(
					'row' 		=> '<tr align="center" bgcolor="#CCCCCC"><td colspan="19">'.$base->getLang('Data Masih Kosong').'</td></tr>',
					'PREVNEXT'  => $base->getlang(''),
					));	
		
			}
			
			$lpgid = "";
			$subTotal = 0;
			$no_header = 1;
			$no_param = 1;
			
			while(!$rs->EOF)
			{
				if($lpgid!=$rs->fields['lpgid']) {
					$no_param = 1;
					$tpl->assignDynamic('row',array(
							'VNO'				=> $no_header,
							'class'				=>	'',
							'vjenis'			=>	'<b>'.$rs->fields['lpgrname'].'</b>',
							'vsederhana'	=>	'',
							'vsedang'			=>	'',
							'vcanggih'		=>	'',
							'vtotal'			=>	'',
							'vtotal_uang'		=>	'',
						));
					
					$no_header++;
					$tpl->parseConcatDynamic('row');
					$lpgid=$rs->fields['lpgid'];
				}
				
				$jenis=$rs->fields['lpname'];
				$jml=$rs->fields['jml'];
				$jml_uang=$rs->fields['amount'];
				$no_header1 = $no_header - 1;
				$tpl->assignDynamic('row',array(
					'VNO'				=> $no_header1.".".$no_param++,
					'class'				=>	'',
					'vjenis'			=>	'&nbsp;&nbsp;&nbsp;&nbsp;' . $jenis,
					'vsederhana'	=>	'',
					'vsedang'			=>	'',
					'vcanggih'		=>	'',
					'vtotal'			=>	$jml,
					'vtotal_uang'		=>	$exc=='t' ? trim($jml_uang) : $this->format_money($base, $jml_uang),
					));
				
				$tpl->parseConcatDynamic('row');
				
				
				$lpgid=$rs->fields['lpgid'];
				$total+=$jml;	
				$total_all_uang+=$jml_uang;	
				$subTotal+=$jml;
				$sub_jml_uang +=$jml_uang; 
				$rs->MoveNext();
				
			}
		}
		else
		{
			$tpl->assign('row','<tr align="center" bgcolor="#CCCCCC"><td colspan="19">'.$base->getLang('Data Masih Kosong').'</td></tr>');
			$tpl->assign('PREVNEXT','');	
		}
		
		$tpl->assign(array(
			'LAPORAN_PEMERIKSAAN_LABORATORIUM'=>$base->getlang('RL. 3.8 PEMERIKSAAN LABORATORIUM'),
			'Jenis_Pemeriksaan'=>$base->getlang('Jenis Pemeriksaan'),
			'Periode'=>$base->getlang('Periode'),
			'Tampil'=>$base->getlang('Tampil'),
			'Sederhana'=>$base->getlang('Sederhana'),
			'Sedang'=>$base->getlang('Sedang'),
			'Total'=>$base->getlang('Total'),
			'Total_uang'=>$base->getlang('Total Uang'),
			'Tutup'=>$base->getlang('Tutup'),
			's/d'=>$base->getlang('s/d'),
			'Canggih'=>$base->getlang('Canggih'),
			'total_sederhana'=>$base->getlang(''),
			'total_sedang'=>$base->getlang(''),
			'total_canggih'=>$base->getlang(''),
			'Jumlah'		=> $base->getlang('Jumlah'),
			'Tes'			=> $base->getlang('Tes'),
			'total_all'=>$total,
			'total_all_uang'=> $exc=='t' ? $total_all_uang : $this->format_money($base, $total_all_uang),
			
			));
	
		
	
	
		$this->tpl=$tpl;
}/*}}}*/

	function sub_radiologi_old($base)
	{
     if($this->get_var('Submit')=='xls') {
          $tpl=$base->_get_tpl('xls_rl_rad.html');
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename='.$type_name.''.'kegiatan_radiologi'.'.xls');
        } else $tpl=$base->_get_tpl('rl_rad_new.html');
		
		$tpl->defineDynamicBlock(array('row','row1', 'row2', 'row3'));
		
		$ynow = $this->get_var('ryear',date('Y'));
		//$base->db->debug = 2;
		$sql = "SELECT DISTINCT to_char(gpend,'YYYY') AS thn
							FROM gl_period ORDER BY thn";
		$rs = $base->dbQuery($sql);
		$ryear = '<select name="ryear">';
		while (!$rs->EOF)
		{
		  $sel = '';
		  $i = $rs->fields['thn'];
		  if ($i == $ynow) $sel = 'selected';
		  $ryear .= "<option value='$i' $sel>$i</option>";
		  $rs->moveNext();
		}
		$ryear .= "</select>";
		
		$sql = "SELECT * FROM rad_rl37 WHERE no_urut_id = 0 order by rrlid";
		$rs = $base->dbquery($sql);
		$no = 1;
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row',array(
				'VNO'			=> $no++,
				'VDESC'			=> strtoupper($rs->fields['description']),
				'VJUM'		  	=> 0,
				'VPMSK'			=> $rs->fields['pasien_masuk'],
				
			));
			
			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
		}
		
		$sql = "SELECT * FROM rad_rl37 WHERE no_urut_id = 1 order by rrlid";
		$rs = $base->dbquery($sql);
		$no = 1;
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row1',array(
				'VNO'			=> $rs->fields['no_urut_id'].".".$no++,
				'VDESC'			=> strtoupper($rs->fields['description']),
				'VJUM'		  	=> 0,
				'VPMSK'			=> $rs->fields['pasien_masuk'],
				
			));
			
			$tpl->parseConcatDynamic('row1');
			$rs->MoveNext();
		}
		
		$sql = "SELECT * FROM rad_rl37 WHERE no_urut_id = 2 order by rrlid";
		$rs = $base->dbquery($sql);
		$no = 1;
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row2',array(
				'VNO'			=> $rs->fields['no_urut_id'].".".$no++,
				'VDESC'			=> strtoupper($rs->fields['description']),
				'VJUM'		  	=> 0,
				'VPMSK'			=> $rs->fields['pasien_masuk'],
				
			));
			
			$tpl->parseConcatDynamic('row2');
			$rs->MoveNext();
		}
		
		$sql = "SELECT * FROM rad_rl37 WHERE no_urut_id = 3 order by rrlid";
		$rs = $base->dbquery($sql);
		$no = 1;
		while(!$rs->EOF)
		{
			$tpl->assignDynamic('row3',array(
				'VNO'			=> $rs->fields['no_urut_id'].".".$no++,
				'VDESC'			=> strtoupper($rs->fields['description']),
				'VJUM'		  	=> 0,
				'VPMSK'			=> $rs->fields['pasien_masuk'],
				
			));
			
			$tpl->parseConcatDynamic('row3');
			$rs->MoveNext();
		}
		
		$sql = "SELECT did,name_formal FROM department WHERE is_dept_list = '2'";
		$rs = $base->dbQuery($sql);
		
		$tpl->assign(array(
			'VKODE_RS' 		=> '-',//$base->dbGetOne("SELECT * FROM configs WHERE confname=''"),
			'VNAMA_RS'		=> $base->dbGetOne("SELECT data FROM configs WHERE confname='company_name'"),
			'VCB_YEAR'		=> $ryear,
			'VTAHUN'		=> $ynow,
		));
		
		$tpl->assign(array(
		'KODE_RS' 		=> $base->getLang('Kode RS'),
		'NAMA_RS'		=> $base->getLang('Nama RS'),
		'TAHUN'			=> $base->getLang('Tahun'),
		'NO' 			=> $base->getLang('No'),
		'LAYANAN'		=> $base->getLang('Layanan'),
		'JUMLAH'		=> $base->getLang('Jumlah'),
		'CARI'			=> $base->getLang('Cari'),
		'SID'			=> MYSID,
		));
		
		$this->tpl = $tpl;
	}


	function sub_radiologi($base)
	{
     if($this->get_var('Submit')=='xls') {
          $tpl=$base->_get_tpl('xls_rl_rad.html');
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename='.$type_name.''.'kegiatan_radiologi'.'.xls');
        } else $tpl=$base->_get_tpl('rl_rad_new.html');
		
		$tpl->defineDynamicBlock(array('row'));
		
		$ynow = $this->get_var('ryear',date('Y'));
		//$base->db->debug = 2;
		$sql = "SELECT DISTINCT to_char(gpend,'YYYY') AS thn
							FROM gl_period ORDER BY thn";
		$rs = $base->dbQuery($sql);
		$ryear = '<select name="ryear">';
		while (!$rs->EOF)
		{
		  $sel = '';
		  $i = $rs->fields['thn'];
		  if ($i == $ynow) $sel = 'selected';
		  $ryear .= "<option value='$i' $sel>$i</option>";
		  $rs->moveNext();
		}
		$ryear .= "</select>";
		
		$sql = "SELECT  d.rgrid, d.rad_group_name, a.rsid, e.jenis_periksa, count(a.roid)::BIGINT AS jml ,SUM(b.amount+b.potongan) as amount
				FROM radiologi_order a 
					LEFT JOIN bill_patient_row b ON b.bphid = 5 AND b.bill_id = a.roid
					,radiologi_order_mst c ,radiologi_group d, radiologi_setup e
				WHERE TO_CHAR(a.tgl_order,'YYYY') = '$ynow' 
					AND c.is_valid = 't' 
					AND a.romid = c.romid
					AND a.rsid = e.rsid
					AND d.rgrid = e.rgrid
				GROUP BY d.rgrid, d.rad_group_name, a.rsid, e.jenis_periksa";
		$rs = $base->dbquery($sql);
		$no = 1;
		$rgrid = '';
		$no_header = 1;
		$no_param = 1;
		$no_header1 = 1;
		//$jum_tot = 0;
		while(!$rs->EOF)
		{	
			
			if($rgrid!=$rs->fields['rgrid']) {
				$no_param = 1;
				$jml = 0;
				$tpl->assignDynamic('row',array(
						'VNO'				=> $no_header,
						'class'				=>	'',
						'VDESC'			=>	'<b>'.$rs->fields['rad_group_name'].'</b>',
						'vsederhana'	=>	'',
						'vsedang'			=>	'',
						'vcanggih'		=>	'',
						'VJUM'			=>	'',
						'vtotal_uang'		=>	'',
					));
				
				$no_header++;
				$tpl->parseConcatDynamic('row');
				$rgrid=$rs->fields['rgrid'];
			}
			
			$no_header1 = $no_header - 1;
			$jml=$rs->fields['jml'];
			//echo $jml_tot;
			$tpl->assignDynamic('row',array(
				'VNO'				=> $no_header1.".".$no_param++,
				'class'				=>	'',
				'VDESC'			=>	'&nbsp;&nbsp;&nbsp;&nbsp;' . $rs->fields['jenis_periksa'],
				'vsederhana'	=>	'',
				'vsedang'			=>	'',
				'vcanggih'		=>	'',
				'VJUM'			=>	$jml,
				'vtotal_uang'		=>	$exc=='t' ? trim($jml_uang) : $this->format_money($base, $jml_uang),
			));
				
			
			$jml_tot += $jml;
			$tpl->parseConcatDynamic('row');
			$rs->MoveNext();
		}
		
		
		
		$sql = "SELECT did,name_formal FROM department WHERE is_dept_list = '2'";
		$rs = $base->dbQuery($sql);
		
		$tpl->assign(array(
			'VKODE_RS' 		=> '-',//$base->dbGetOne("SELECT * FROM configs WHERE confname=''"),
			'VNAMA_RS'		=> $base->dbGetOne("SELECT data FROM configs WHERE confname='company_name'"),
			'VCB_YEAR'		=> $ryear,
			'VTAHUN'		=> $ynow,
		));
		
		$tpl->assign(array(
		'KODE_RS' 		=> $base->getLang('Kode RS'),
		'NAMA_RS'		=> $base->getLang('Nama RS'),
		'TAHUN'			=> $base->getLang('Tahun'),
		'NO' 			=> $base->getLang('No'),
		'LAYANAN'		=> $base->getLang('Layanan'),
		'JUMLAH'		=> $base->getLang('Jumlah'),
		'CARI'			=> $base->getLang('Cari'),
		'VJUMTOT'		=> $jml_tot,
		'SID'			=> MYSID,
		));
		
		$this->tpl = $tpl;
	}
    

	/**
     * function sub_pembedahan
     * @author icep@terakorp.com 2 April 2015
     * laporan RL. 3.6 KEGIATAN PEMBEDAHAN dengan format sesuai JUKNIS SIRS
    */  
    function sub_pembedahan($base)/*{{{*/
    {
        $tpl    = $base->_get_tpl('rl_3_6_pembedahan.html');
        //$tpl->defineDynamicBlock(array('row'));
        $tpl->defineDynamicBlock(array('row','search','print'));
        $d = new dateparse;
        $excel      = $this->get_var('xls');    
        $prn        = $this->get_var('prn');
        $ynow       = $this->get_var('ryear',date('Y'));
        
        //XLS ATAU HTML ?
        if ($excel == 't')
        {
            $tpl->Assign('search','');
            $tpl->Assign('print','');
            $tableTitle = 'tableTitle';
            header('content-type: application/vnd.ms-excel');
            header('Content-Disposition: attachment; filename=rl_3_6_pembedahan.xls');
            
            $filename   = $base->kcfg['basedir']."/images/style.css";
            $fd         = fopen ($filename, "r");
            $css        = fread ($fd, filesize ($filename));
            fclose ($fd);
            $filename   = $base->kcfg['basedir']."assets/styles/reset.css";
            $fd         = fopen ($filename, "r");
            $css        .= fread ($fd, filesize ($filename));
            fclose ($fd);
            $filename   = $base->kcfg['basedir']."assets/styles/frame.css";
            $fd         = fopen ($filename, "r");
            $css        .= fread ($fd, filesize ($filename));
            fclose ($fd);
            $newtpl     = $base->_get_tpl('one_var.html');
            $newtpl->assign('ONE'  , '<html><head><style>'.$css.'</style></head><body>');
            $newtpl->parseConcat();
            $this->no_format_money = true;
        }
        else if($prn == 't')
        {
            $tpl->Assign('search','');
            $tableTitle = 'print';
        }else{
            $tpl->Assign('print','');
            $tableTitle = 'tableTitle';
        }
        
        $sql = "SELECT a.orjid, a.spesialisasi
                	,coalesce(sum(x.total),0) as total
                	,coalesce(sum(x.jml_khusus),0) as jml_khusus 
                    ,coalesce(sum(x.jml_besar),0) as jml_besar
                    ,coalesce(sum(x.jml_sedang),0) as jml_sedang
                    ,coalesce(sum(x.jml_kecil),0) as jml_kecil
                FROM
                	or_spesialisasi a 
                	LEFT JOIN (                
                                SELECT 
                                    d.orjid,e.nama as jenis_or
                                    , count(c.ootid) as total
                                    , (CASE WHEN a.or_type = 1 THEN count(c.ootid) ELSE 0 END) as jml_khusus
                                    , (CASE WHEN a.or_type = 2 THEN count(c.ootid) ELSE 0 END) as jml_besar
                                    , (CASE WHEN a.or_type = 3 THEN count(c.ootid) ELSE 0 END) as jml_sedang
                                    , (CASE WHEN a.or_type = 4 THEN count(c.ootid) ELSE 0 END) as jml_kecil
                                FROM or_order a
                                     INNER JOIN or_order_tdk c on a.ooid = c.ooid
                                     LEFT JOIN or_tindakan d on c.otdkid = d.otdkid
                                     LEFT JOIN or_jenis e on e.orjid = d.orjid
                                    , regpatient b
                                WHERE a.regpid = b.regpid
                                    AND to_char(a.tgl_operasi,'YYYY') = '".$ynow."'
                                GROUP BY d.orjid,e.nama,a.or_type
                            ) x ON a.orjid=x.orjid
                GROUP BY a.orjid, a.spesialisasi, a.urutan
                ORDER BY a.urutan ASC ";
        
        if(!empty($this->P))  $arr=$this->P;
        else if(!empty($this->Q)) $arr=$this->Q;
        
        foreach($arr as $k => $v)
        {
          if($k!='row' && $k!='mod')$add_link .= "&".$k."=".$v."&cmd=pembedahan";
        }
        $link .= $add_link;
    
        global $QUERY_STRING;
        $QUERY_STRING = $link;  
          
        $p = new TeraNavbar($base,'row');
        $p->show_page_num = false;
        if ($excel == 't' || $prn == 't')
        {
          $rs = $base->dbquery($sql); //ngga ada paging
        }
        else
        {
          $rs = $p->Execute($sql,($base->kcfg['maxnum']),($base->kcfg['maxnum']));
        }
        $l= "";
        $links = $p->getlinks("all","on");
        if(count($links) > 0)
        {
          for ($y = 0; $y < count($links); $y++)
          {
            $l .= $links[$y] ."&nbsp;&nbsp;";
          }
          $tpl->assign('PREVNEXT',$l);
        }
        else
        {
          $tpl->assign('PREVNEXT','');
        }
        
        if ($excel == 't' || $prn == 't')
            $tpl->assign('PREVNEXT','');
        
        if ($rs->recordCount()<1)
        {
          $tpl->assign('row','<tr><td colspan="11" align="center">'.$base->getLang('Data tidak ditemukan').'</td></tr>');
        }
        
        $no=1*$arr['row']*$base->kcfg['maxnum'];
    
        $all_tot = $all_khusus = $all_besar = $all_sedang = $all_kecil = 0;
        while (!$rs->EOF)
        {
            $tpl->assignDynamic('row',array(
                'VNO'         	=> ++$no,
                'VSPES'         => $rs->fields['spesialisasi'],
                'VTOT'          => $rs->fields['total'],
                'VKHUSUS'       => $rs->fields['jml_khusus'],
                'VBESAR'        => $rs->fields['jml_besar'],
                'VSEDANG'       => $rs->fields['jml_sedang'],
                'VKECIL'        => $rs->fields['jml_kecil'],
            ));
            
            $all_tot    += $rs->fields['total'];
            $all_khusus += $rs->fields['jml_khusus'];
            $all_besar  += $rs->fields['jml_besar'];
            $all_sedang += $rs->fields['jml_sedang'];
            $all_kecil  += $rs->fields['jml_kecil'];
            
            $tpl->parseConcatDynamic('row');
            $rs->movenext();
        }
        
        $sqly = "SELECT DISTINCT to_char(gpend,'YYYY') AS thn
							FROM gl_period ORDER BY thn";
		$rsy = $base->dbQuery($sqly);
		$ryear = '<select name="ryear" id="ryear">';
		while (!$rsy->EOF)
		{
		  $sel = '';
		  $i = $rsy->fields['thn'];
		  if ($i == $ynow) $sel = 'selected';
		  $ryear .= "<option value='$i' $sel>$i</option>";
		  $rsy->moveNext();
		}
		$ryear .= "</select>";
        
        $tpl->assign(array(
        	'KODE_RS' 		=> $base->getLang('Kode RS'),
    		'NAMA_RS'		=> $base->getLang('Nama RS'),
    		'TAHUN'			=> $base->getLang('Tahun'),
    		'NO' 			=> $base->getLang('No'),
    		'LAYANAN'		=> $base->getLang('Layanan'),
    		'JUMLAH'		=> $base->getLang('Jumlah'),
    		'CARI'			=> $base->getLang('Cari'),
            'listing'       => ($this->get_var('prn') == 't')? 'print' : 'listing',
            
            'VKODE_RS' 		=> '-',//$base->dbGetOne("SELECT * FROM configs WHERE confname=''"),
            'VNAMA_RS'		=> $base->dbGetOne("SELECT data FROM configs WHERE confname='company_name'"),
            'VCB_YEAR'		=> $ryear,
            'VTAHUN'		=> $ynow,
            
            'VA_TOT'        => $all_tot,
            'VA_KHUSUS'     => $all_khusus,
            'VA_BESAR'      => $all_besar,
            'VA_SEDANG'     => $all_sedang,
            'VA_KECIL'      => $all_kecil,
                
        	'ACTION'		=> '?mod=report_rl3_list&cmd=pembedahan&'.MYSID,
            'mod_excel'     => '?mod=report_rl3_list&cmd=pembedahan&',
    		'SID'			=> MYSID,
       	));
        
        $this->tpl = $tpl;
    }/*}}}*/

	function sub_pembedahan_old_masihtemplate($base)
	{
		
     if($this->get_var('Submit')=='xls') {
          $tpl=$base->_get_tpl('xls_pembedahan.html');
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename='.$type_name.''.'pembedahan'.'.xls');
        } else $tpl=$base->_get_tpl('pembedahan.html');
		
		$ynow = $this->get_var('ryear',date('Y'));
		//$base->db->debug = 2;
		$sql = "SELECT DISTINCT to_char(gpend,'YYYY') AS thn
							FROM gl_period ORDER BY thn";
		$rs = $base->dbQuery($sql);
		$ryear = '<select name="ryear">';
		while (!$rs->EOF)
		{
		  $sel = '';
		  $i = $rs->fields['thn'];
		  if ($i == $ynow) $sel = 'selected';
		  $ryear .= "<option value='$i' $sel>$i</option>";
		  $rs->moveNext();
		}
		$ryear .= "</select>";
		
		$sql = "SELECT did,name_formal FROM department WHERE is_dept_list = '2'";
		$rs = $base->dbQuery($sql);
		
		$tpl->assign(array(
			'VKODE_RS' 		=> '-',//$base->dbGetOne("SELECT * FROM configs WHERE confname=''"),
			'VNAMA_RS'		=> $base->dbGetOne("SELECT data FROM configs WHERE confname='company_name'"),
			'VCB_YEAR'		=> $ryear,
			'VTAHUN'		=> $ynow,
		));
		
		$tpl->assign(array(
		'KODE_RS' 		=> $base->getLang('Kode RS'),
		'NAMA_RS'		=> $base->getLang('Nama RS'),
		'TAHUN'			=> $base->getLang('Tahun'),
		'NO' 			=> $base->getLang('No'),
		'LAYANAN'		=> $base->getLang('Layanan'),
		'JUMLAH'		=> $base->getLang('Jumlah'),
		'CARI'			=> $base->getLang('Cari'),
		'SID'			=> MYSID,
		));
		
		$this->tpl = $tpl;
	}
    

	function sub_perinatologi($base)
	{
     if($this->get_var('Submit')=='xls') {
          $tpl=$base->_get_tpl('xls_perinatologi.html');
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename='.$type_name.''.'perinatologi'.'.xls');
        } else $tpl=$base->_get_tpl('perinatologi.html');
		
		
		$ynow = $this->get_var('ryear',date('Y'));
		//$base->db->debug = 2;
		$sql = "SELECT DISTINCT to_char(gpend,'YYYY') AS thn
							FROM gl_period ORDER BY thn";
		$rs = $base->dbQuery($sql);
		$ryear = '<select name="ryear">';
		while (!$rs->EOF)
		{
		  $sel = '';
		  $i = $rs->fields['thn'];
		  if ($i == $ynow) $sel = 'selected';
		  $ryear .= "<option value='$i' $sel>$i</option>";
		  $rs->moveNext();
		}
		$ryear .= "</select>";
		
		$sql = "SELECT did,name_formal FROM department WHERE is_dept_list = '2'";
		$rs = $base->dbQuery($sql);
		
		$tpl->assign(array(
			'VKODE_RS' 		=> '-',//$base->dbGetOne("SELECT * FROM configs WHERE confname=''"),
			'VNAMA_RS'		=> $base->dbGetOne("SELECT data FROM configs WHERE confname='company_name'"),
			'VCB_YEAR'		=> $ryear,
			'VTAHUN'		=> $ynow,
		));
		
		$tpl->assign(array(
		'KODE_RS' 		=> $base->getLang('Kode RS'),
		'NAMA_RS'		=> $base->getLang('Nama RS'),
		'TAHUN'			=> $base->getLang('Tahun'),
		'NO' 			=> $base->getLang('No'),
		'LAYANAN'		=> $base->getLang('Layanan'),
		'JUMLAH'		=> $base->getLang('Jumlah'),
		'CARI'			=> $base->getLang('Cari'),
		'SID'			=> MYSID,
		));
		
		$this->tpl = $tpl;
	}
    


	function sub_kebidanan($base)
	{
     if($this->get_var('Submit')=='xls') {
          $tpl=$base->_get_tpl('xls_kebidanan.html');
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename='.$type_name.''.'kebidanan'.'.xls');
        } else $tpl=$base->_get_tpl('kebidanan.html');

		
		
		$ynow = $this->get_var('ryear',date('Y'));
		//$base->db->debug = 2;
		$sql = "SELECT DISTINCT to_char(gpend,'YYYY') AS thn
							FROM gl_period ORDER BY thn";
		$rs = $base->dbQuery($sql);
		$ryear = '<select name="ryear">';
		while (!$rs->EOF)
		{
		  $sel = '';
		  $i = $rs->fields['thn'];
		  if ($i == $ynow) $sel = 'selected';
		  $ryear .= "<option value='$i' $sel>$i</option>";
		  $rs->moveNext();
		}
		$ryear .= "</select>";
		
		$sql = "SELECT did,name_formal FROM department WHERE is_dept_list = '2'";
		$rs = $base->dbQuery($sql);
		
		$tpl->assign(array(
			'VKODE_RS' 		=> '-',//$base->dbGetOne("SELECT * FROM configs WHERE confname=''"),
			'VNAMA_RS'		=> $base->dbGetOne("SELECT data FROM configs WHERE confname='company_name'"),
			'VCB_YEAR'		=> $ryear,
			'VTAHUN'		=> $ynow,
		));
		
		$tpl->assign(array(
		'KODE_RS' 		=> $base->getLang('Kode RS'),
		'NAMA_RS'		=> $base->getLang('Nama RS'),
		'TAHUN'			=> $base->getLang('Tahun'),
		'NO' 			=> $base->getLang('No'),
		'LAYANAN'		=> $base->getLang('Layanan'),
		'JUMLAH'		=> $base->getLang('Jumlah'),
		'CARI'			=> $base->getLang('Cari'),
		'SID'			=> MYSID,
		));
		
		$this->tpl = $tpl;
	}

	function sub_gigimulut($base)
	{
		#if ($_SESSION['userdata']->pid==1) $base->db->debug = true;

		$tpl = $base->_get_tpl('gigimulut_new.html');

		$ynow = $this->get_var('ryear',date('Y'));
     	if($this->get_var('excel')=='yes') {
          	header('content-type: application/vnd.ms-excel');
          	header('Content-Disposition: attachment; filename=RL_3_3_Kesehatan_Gigi_Dan_Mulut_Tahun_'.$ynow.'.xls');

          	$tpl->defineDynamicBlock('XLSHIDE');
          	$tpl->assign('XLSHIDE', '');
        }

        $tpl->defineDynamicBlock('row');

		$sql = "SELECT DISTINCT to_char(gpend,'YYYY') AS thn FROM gl_period ORDER BY thn";
		$rs = $base->dbQuery($sql);

		$ryear = '<select name="ryear">';
		while (!$rs->EOF){
		  	$sel = '';
		  	$i = $rs->fields['thn'];
		  	if ($i == $ynow) $sel = 'selected';
		  	$ryear .= "<option value='$i' $sel>$i</option>";
		  	$rs->moveNext();
		}
		$ryear .= "</select>";

		$sql = "SELECT b.subname, a.ptiid, a.tdkname
				FROM poly_tdk_list a, poly_tdk_sub b
				WHERE b.ptsid=a.ptsid AND b.did IN (SELECT did FROM department WHERE dept_code='Gigi dan Mulut')
				ORDER BY b.subname, a.tdkname";
		$rs = $base->dbQuery($sql);

		if ($rs->EOF) {
			$tpl->assign('row', '<tr><td align="center" colspan="3">Data Kosong</td></tr>');
		}else{
			$no = 1;
			$subtdk = "";
			while (!$rs->EOF) {
				if ($subtdk!=$rs->fields['subname']) 
					$subtdk = '<tr>
								<td colspan="3"><strong>'.strtoupper($rs->fields['subname']).'</strong></td>
								</tr>';
				else
					$subtdk = "";

				$jml = $base->dbGetOne("SELECT COUNT(b.numcount) AS jml
										FROM patient_tindakan a, bill_patient_row b
										WHERE b.bill_id=a.ptid AND b.bphid=3 AND TO_CHAR(a.tgl_tindakan,'YYYY') = '$ynow' AND a.ptiid=".$rs->fields['ptiid']);

				$tpl->assignDynamic('row', array(
					'SUBMANE'	=> $subtdk,
					'VNO'		=> $no++,
					'VTDKNAME'	=> ucfirst(strtolower($rs->fields['tdkname'])),
					'VJML'		=> $jml,
				));

				$subtdk = $rs->fields['subname'];
				$total += $jml;

				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
			}
		}

		$tpl->assign(array(
			'VKODE_RS' 		=> $base->dbGetOne("SELECT data FROM configs WHERE confname='kode_rs'"),
			'VNAMA_RS'		=> $base->dbGetOne("SELECT data FROM configs WHERE confname='company_name'"),
			'VCB_YEAR'		=> $ryear,
			'VTAHUN'		=> $ynow,
		));

		$tpl->assign(array(
			'KODE_RS' 		=> $base->getLang('Kode RS'),
			'NAMA_RS'		=> $base->getLang('Nama RS'),
			'TAHUN'			=> $base->getLang('Tahun'),
			'NO' 			=> $base->getLang('No'),
			'LAYANAN'		=> $base->getLang('Layanan'),
			'JUMLAH'		=> $base->getLang('Jumlah'),
			'CARI'			=> $base->getLang('Cari'),
			'VTOTAL'		=> $total,
			'SID'			=> MYSID,
		));

		$this->tpl = $tpl;
	}

	function sub_gigimulut_old($base)
	{
     if($this->get_var('Submit')=='xls') {
          $tpl=$base->_get_tpl('xls_gigimulut.html');
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename='.$type_name.''.'kesehatan_gigi_dan_mulut'.'.xls');
        } else $tpl=$base->_get_tpl('gigimulut.html');

		
		
		$ynow = $this->get_var('ryear',date('Y'));
		//$base->db->debug = 2;
		$sql = "SELECT DISTINCT to_char(gpend,'YYYY') AS thn
							FROM gl_period ORDER BY thn";
		$rs = $base->dbQuery($sql);
		$ryear = '<select name="ryear">';
		while (!$rs->EOF)
		{
		  $sel = '';
		  $i = $rs->fields['thn'];
		  if ($i == $ynow) $sel = 'selected';
		  $ryear .= "<option value='$i' $sel>$i</option>";
		  $rs->moveNext();
		}
		$ryear .= "</select>";
		
		$sql = "SELECT did,name_formal FROM department WHERE is_dept_list = '2'";
		$rs = $base->dbQuery($sql);
		
		$tpl->assign(array(
			'VKODE_RS' 		=> '-',//$base->dbGetOne("SELECT * FROM configs WHERE confname=''"),
			'VNAMA_RS'		=> $base->dbGetOne("SELECT data FROM configs WHERE confname='company_name'"),
			'VCB_YEAR'		=> $ryear,
			'VTAHUN'		=> $ynow,
		));
		
		$tpl->assign(array(
		'KODE_RS' 		=> $base->getLang('Kode RS'),
		'NAMA_RS'		=> $base->getLang('Nama RS'),
		'TAHUN'			=> $base->getLang('Tahun'),
		'NO' 			=> $base->getLang('No'),
		'LAYANAN'		=> $base->getLang('Layanan'),
		'JUMLAH'		=> $base->getLang('Jumlah'),
		'CARI'			=> $base->getLang('Cari'),
		'SID'			=> MYSID,
		));
		
		$this->tpl = $tpl;
	}


	function sub_rawatdarurat($base)
	{
     if($this->get_var('Submit')=='xls') {
          $tpl=$base->_get_tpl('rawatdarurat_baru_xls.html');
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename='.$type_name.''.'rawat_darurat'.'.xls');
     } else if ($this->get_var('Submit')=='XLS Upload'){
		  $tpl=$base->_get_tpl('rawatdarurat_baru_xls_up.html');
          header('content-type: application/vnd.ms-excel');
          header('Content-Disposition: attachment; filename='.$type_name.''.'rawat_darurat'.'.xls');
	}else $tpl=$base->_get_tpl('rawatdarurat_baru.html');

		$tpl->defineDynamicBlock(array('row'));
		
		$ynow = $this->get_var('ryear',date('Y'));
		//$base->db->debug = 2;
		$sql = "SELECT DISTINCT to_char(gpend,'YYYY') AS thn
							FROM gl_period ORDER BY thn";
		$rs = $base->dbQuery($sql);
		$ryear = '<select name="ryear">';
		while (!$rs->EOF)
		{
		  $sel = '';
		  $i = $rs->fields['thn'];
		  if ($i == $ynow) $sel = 'selected';
		  $ryear .= "<option value='$i' $sel>$i</option>";
		  $rs->moveNext();
		}
		$ryear .= "</select>";
		
		
		//kategori hardcode dulu :D by rino
		// illnes category
		$sql = "SELECT 'Bedah' as illnes_category, 1 as id UNION ALL
				SELECT 'Non Bedah' as illnes_category, 2 as id UNION ALL
				SELECT 'Kebidanan' as illnes_category, 3 as id UNION ALL
				SELECT 'Anak' as illnes_category, 4 as id UNION ALL
				SELECT 'Psikiatrik' as illnes_category, 5 as id
				";
		$rs = $base->dbQuery($sql);
		if ($rs->EOF) $tpl->assign('row', $base->getLang('Tidak ada data'));
		else 
			$no = 1;
			while(!$rs->EOF){
				$sql_d = "SELECT count(regpid),
								SUM(CASE WHEN referrer_dr = 'Keinginan Sendiri' then 1 ELSE 0 END) as non_rujukan,
								SUM(CASE WHEN referrer_dr <> 'Keinginan Sendiri' then 1 ELSE 0 END) as rujukan,
								SUM(CASE WHEN reg_status='dead' then 1 ELSE 0 END) as matidiugd,
								SUM(CASE WHEN reg_status='rujuk' then 1 ELSE 0 END) as dirujuk,
								SUM(CASE WHEN reg_status='sembuh' OR reg_status='pulang_paksa' then 1 ELSE 0 END) as pulang,
								SUM(CASE WHEN reg_status='inpatient' then 1 ELSE 0 END) as dirawat,
								SUM(CASE WHEN reg_status='doa' then 1 ELSE 0 END) as doa
							FROM regpatient WHERE illnes_category = ".$rs->fields['id']." AND current_dept_nr = 18 AND TO_CHAR(reg_date,'YYYY')='$ynow'";
					
				//echo "<pre>$sql_d</pre>";
				$rsd = $base->dbquery($sql_d);
				
				$tot_rujukan 		+= $rsd->fields['rujukan'];
				$tot_non_rujukan 	+= $rsd->fields['non_rujukan'];
				$tot_dirawat 		+= $rsd->fields['dirawat'];
				$tot_dirujuk 		+= $rsd->fields['dirujuk'];
				$tot_pulang 		+= $rsd->fields['pulang'];
				$tot_matidiugd 		+= $rsd->fields['matidiugd'];
				$tot_doa 			+= $rsd->fields['doa'];
				
				$tpl->assignDynamic('row', array(
					'VNO' 		=> $no++,
					'VDESCRIPTION'	=> $rs->fields['illnes_category'],
					'vrujukan'	=> ($rsd->fields['rujukan']!='')?$rsd->fields['rujukan']:0,
					'vnonrujukan'	=> ($rsd->fields['non_rujukan']!='')?$rsd->fields['non_rujukan']:0,
					'dirawat'	=> ($rsd->fields['dirawat']!='')?$rsd->fields['dirawat']:0,
					'dirujuk'	=> ($rsd->fields['dirujuk'])?$rsd->fields['dirujuk']:0,
					'pulang'	=> ($rsd->fields['pulang']!='')?$rsd->fields['pulang']:0,
					'matidiigd'	=> ($rsd->fields['matidiugd']!='')?$rsd->fields['matidiugd']:0,
					'doa'		=> ($rsd->fields['doa']!='')?$rsd->fields['doa']:0,
				));
				
				$tpl->parseConcatDynamic('row');
				$rs->moveNext();
				
					
			}
		
		$sql = "SELECT did,name_formal FROM department WHERE is_dept_list = '2'";
		$rs = $base->dbQuery($sql);
		
		$tpl->assign(array(
			'vtot_rujukan'		=> $tot_rujukan,
			'vtot_non_rujukan'	=> $tot_non_rujukan,
			'vtot_dirawat'		=> $tot_dirawat,
			'vtot_dirujuk'		=> $tot_dirujuk,
			'vtot_pulang'		=> $tot_pulang,
			'vtot_rujukan'		=> $tot_rujukan,
			'vtot_matidiigd'	=> $tot_matidiugd,
			'vtot_doa'			=> $tot_doa,
			'VKODE_RS' 		=> '-',//$base->dbGetOne("SELECT * FROM configs WHERE confname=''"),
			'VNAMA_RS'		=> $base->dbGetOne("SELECT data FROM configs WHERE confname='company_name'"),
			'VCB_YEAR'		=> $ryear,
			'VTAHUN'		=> $ynow,
			'VNO'			=> $no,
		));
		
		$kode_rs = $base->dbgetone("SELECT data FROM configs WHERE confname = 'kode_rs'");
		$kode_prov = $base->dbgetone("SELECT data FROM configs WHERE confname = 'kode_prov'");
		$kota_rs = $base->dbgetone("SELECT data FROM configs WHERE confname = 'kota_rs'");
		$company =  $base->dbGetOne("select data from configs where confname='company_name'");
		
		$tpl->assign(array(
		'KODE_RS' 		=> $base->getLang('Kode RS'),
		'NAMA_RS'		=> $base->getLang('Nama RS'),
		'TAHUN'			=> $base->getLang('Tahun'),
		'NO' 			=> $base->getLang('No'),
		'LAYANAN'		=> $base->getLang('Layanan'),
		'JUMLAH'		=> $base->getLang('Jumlah'),
		'CARI'			=> $base->getLang('Cari'),
		'VKODERS'		=> $kode_rs,
		'VNAMARS'		=> $company,
		'SID'			=> MYSID,
		));
		
		$this->tpl = $tpl;
	}        
	
	function sub_rawat_inap ($base) /*{{{*/
	{	
              // $base->db->debug=true;	
		$dp = new dateparse;
		$mod = $this->get_var('mod');
		$cmd = $this->get_var('cmd');
		$is_excel = $this->get_var('is_excel');
		$submit = $this->get_var('submit');
		$y = $this->get_var('y',date('Y'));
		
		if ($is_excel == 1) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=rl31_rawat_inap.xls');
			$tpl=$base->_get_tpl('rl31_rawat_inap_excel.html');
		}
		else if ($is_excel == 2) 
		{
			header('content-type: application/vnd.ms-excel');
			header('Content-Disposition: attachment; filename=rl31_rawat_inap.xls');
			$tpl=$base->_get_tpl('rl31_rawat_inap_excel_up.html');
		}
		else
		{
			$tpl=$base->_get_tpl('rl31_rawat_inap.html');
		}
		
		$tpl->defineDynamicBlock(array('row','row1', 'hclass', 'noclass'));
		$dp = new dateparse;
		$start	= $this->get_var('tgl1',date('d-m-Y'));		
    	$end	= $this->get_var('tgl2',date('d-m-Y'));	
        $tpl->assign(array(
						'tgl1' => $start,
						'tgl2' => $end,
						'vtgl1' => $dp->dbtstamp2string($start),
						'vtgl2' => $dp->dbtstamp2string($end),
        ));	
				
		$ynow = $this->get_var('ryear',date('Y'));
		//$base->db->debug = 2;
		$sql = "SELECT DISTINCT to_char(gpend,'YYYY') AS thn
							FROM gl_period ORDER BY thn";
		$rs = $base->dbQuery($sql);
		$ryear = '<select name="ryear" id="ryear">';
		while (!$rs->EOF)
		{
		  $sel = '';
		  $i = $rs->fields['thn'];
		  if ($i == $ynow) $sel = 'selected';
		  $ryear .= "<option value='$i' $sel>$i</option>";
		  $rs->moveNext();
		}
		$ryear .= "</select>";		
		
		# start : array kelas perawatan
		/*$sqlKelas = "SELECT a.hcid, a.class_name
								FROM hotel_class a 
								WHERE a.is_temp_closed = false AND a.is_delete = false AND a.hcid NOT IN (0,13)
								ORDER BY a.urutan";*/
		$sqlKelas = "SELECT kcrlid as hcid, description as class_name FROM kel_class_rl1 ORDER by kcrlid";
		$rsKelas = $base->dbQuery($sqlKelas);
		if(!$rsKelas->EOF) while(!$rsKelas->EOF) {
				$arrClass[$rsKelas->fields['hcid']] = $rsKelas->fields['class_name'];
				$rsKelas->moveNext();
		}
		
		$countClass = 0;
		$nClass = 11;
		if($arrClass && is_array($arrClass) ) foreach($arrClass as $hcid => $className) {
				$tpl->assignDynamic('hclass', array(
						'header_kelas'		=>	$className,
				));				
				$tpl->parseConcatDynamic('hclass');
				if ($is_excel == 2){
					$tpl->assignDynamic('noclass', array(
							'nClass'		=>	"",
					));
				}else {
					$tpl->assignDynamic('noclass', array(
							'nClass'		=>	$nClass,
					));
				}
				$countClass++;
				$nClass++;
				$tpl->parseConcatDynamic('noclass');
		}
		
		$tpl->assign(array(
			'colspanKelas'	=> $countClass,
			'lNo'						=> $nClass,
			));
		# end : array kelas perawatan
		
		$tahun_awal = $ynow - 1;
		$awal_tahun = "01-01-".$ynow;
		$tahun_sekarang = "31-12-".$ynow;
		if($submit || $is_excel || $prn)
		{
				//$sql = "SELECT did,name_formal FROM department ORDER BY did";
				$sql = "SELECT y.did, y.description as name_short, y.urutan, y.krlrid,--p.did, p.name_short, 
							(SELECT count(r.regpid)
							FROM regpatient r, list_dokter l 
							INNER JOIN doctor_dept d 
								 ON (l.empid = d.empid AND d.did in (SELECT x.did FROM doctor_dept x WHERE x.empid = l.empid ))
							WHERE r.doctor_id = l.pid AND r.current_dept_nr = 5
								AND r.is_inpatient = 't'
								--AND DATE(r.reg_date) < ('$start') AND DATE(r.discharge_date) >= ('$start') 
								AND TO_CHAR(r.reg_date,'YYYY') = '$tahun_awal'
								AND r.is_discharged = 'f'
								AND d.did = y.did) as pasien_awal,
							(SELECT count(r.regpid)
							FROM regpatient r, list_dokter l 
							INNER JOIN doctor_dept d 
								 ON (l.empid = d.empid AND d.did in (SELECT x.did FROM doctor_dept x WHERE x.empid = l.empid ))
							WHERE r.doctor_id = l.pid AND r.current_dept_nr = 5
								AND r.is_inpatient = 't'
								--AND DATE(r.reg_date) BETWEEN DATE('$start') AND DATE('$end') 
								AND TO_CHAR(r.reg_date,'YYYY') = '$ynow'
								AND d.did = y.did) as pasien_masuk,
							(SELECT count(r.regpid)
							FROM regpatient r, list_dokter l 
							INNER JOIN doctor_dept d 
								 ON (l.empid = d.empid AND d.did in (SELECT x.did FROM doctor_dept x WHERE x.empid = l.empid ))
							WHERE r.doctor_id = l.pid AND r.current_dept_nr = 5
								AND r.is_inpatient = 't'
								AND r.is_discharged = 'f'
								AND DATE(r.reg_date) >= date('$awal_tahun') AND date(r.reg_date) <= date('$tahun_sekarang')
								AND d.did = y.did) as pasien_akhir,
							(SELECT count(r.regpid)
							FROM regpatient r, list_dokter l 
							INNER JOIN doctor_dept d 
								 ON (l.empid = d.empid AND d.did in (SELECT x.did FROM doctor_dept x WHERE x.empid = l.empid ))
							WHERE r.doctor_id = l.pid AND r.current_dept_nr = 5
								AND r.is_inpatient = 't'
								AND r.reg_status not LIKE 'dead'
								--AND DATE(r.reg_date) BETWEEN DATE('$start') AND DATE('$end') 
								AND TO_CHAR(r.reg_date,'YYYY') = '$ynow'
								AND d.did = y.did) as pasien_keluar_hidup,
							(SELECT count(r.regpid)
							FROM regpatient r, list_dokter l 
							INNER JOIN doctor_dept d 
								 ON  (l.empid = d.empid AND d.did in (SELECT x.did FROM doctor_dept x WHERE x.empid = l.empid ))
							WHERE r.doctor_id = l.pid AND r.current_dept_nr = 5
								AND r.is_inpatient = 't'
								AND r.reg_status LIKE 'dead'
								--AND DATE(r.reg_date) BETWEEN DATE('$start') AND DATE('$end') 
								AND TO_CHAR(r.reg_date,'YYYY') = '$ynow'
								AND (SELECT (date_part('year',age(r.discharge_date,r.reg_date))*8640)::integer
													+ (date_part('month',age(r.discharge_date,r.reg_date))*720)::integer
													+ (date_part('day',age(r.discharge_date,r.reg_date))*24)::integer 
											+ (date_part('hour',age(r.discharge_date,r.reg_date)))::integer) <= 48 
								AND d.did = y.did) as pasien_keluar_mati1,
							(SELECT count(r.regpid)
							FROM regpatient r, list_dokter l 
							INNER JOIN doctor_dept d 
								 ON  (l.empid = d.empid AND d.did in (SELECT x.did FROM doctor_dept x WHERE x.empid = l.empid ))
							WHERE r.doctor_id = l.pid AND r.current_dept_nr = 5
								AND r.is_inpatient = 't'
								AND r.reg_status LIKE 'dead'
								--AND DATE(r.reg_date) BETWEEN DATE('$start') AND DATE('$end') 
								AND TO_CHAR(r.reg_date,'YYYY') = '$ynow'
								AND (SELECT (date_part('year',age(r.discharge_date,r.reg_date))*8640)::integer
													+ (date_part('month',age(r.discharge_date,r.reg_date))*720)::integer
													+ (date_part('day',age(r.discharge_date,r.reg_date))*24)::integer 
											+ (date_part('hour',age(r.discharge_date,r.reg_date)))::integer) > 48 
								AND d.did = y.did) as pasien_keluar_mati2
							
						FROM rl_ranap y LEFT JOIN poly_list p on y.did = p.did
						WHERE y.rl31 is true
							--p.did IN (select did from poly_tdk_sub)AND p.admit_inpatient='t'
						ORDER BY y.urutan ";
							
					$rs_cek = $base->dbquery($sqlcek);
					if (!$rs_cek->EOF){
						$awal_date  = $rs_cek->fields['start_date'];
						$akhir_date = $rs_cek->fields['exit_date'];
					}else{
						$awal_date  = $rs->fields['reg_date'];
						$akhir_date = $rs->fields['discharge_date'];
					}
						
				//if($_SESSION['userdata']->pid==1) echo "<pre>$sql</pre>";
				$rs  = $base->dbquery($sql);
				$no  = 1;
				$totalValClass = 0;
				while(!$rs->EOF)
				{
					$did=$rs->fields['did'];
					//cek pasien mati di didnya
					$pasien_kecil = $rs->fields['pasien_keluar_mati1'];
					$pasien_besar = $rs->fields['pasien_keluar_mati2'];
					$pasien_mati  = $pasien_kecil + $pasien_besar;
					//$pasien_akhir = ($rs->fields['pasien_awal']+$rs->fields['pasien_masuk']) - ($rs->fields['pasien_keluar_hidup']+$pasien_mati);
					
					$tpl->assignDynamic('row',array(
						'VNO'			=> $rs->fields['urutan'],
						'VJNS_LAYANAN'	=> strtoupper($rs->fields['name_short']),
						'VPAWAL'	  	=> $rs->fields['pasien_awal'],
						'VPMSK'			=> $rs->fields['pasien_masuk'],
						'VKHDP' 		=> $rs->fields['pasien_keluar_hidup'],
						'VMATI1'		=> $pasien_kecil,
						'VMATI2'		=> $pasien_besar,
						'VAKHIR'	  	=> $rs->fields['pasien_akhir'],//$pasien_akhir,
					));					
					
					# start : array kelas perawatan
					$valClass = "";
					$totValClass = 0;
					$tot_lama_rawat = 0;
					if($arrClass && is_array($arrClass)) 
						foreach($arrClass as $hcid => $className) {	
						 
							$sqdClass = "SELECT SUM(lama_rawat)+0 as lama_rawat,SUM(hari_rawat)+0 as hari_rawat
										FROM 
											( SELECT (CASE WHEN (date(a.discharge_date) - date(a.reg_date) ) = 0 THEN 1 ELSE (date(a.discharge_date) - date(a.reg_date))- 1 END) as lama_rawat
											,(CASE WHEN (date(a.discharge_date) - date(a.reg_date) ) <= 1 THEN 1 ELSE (date(a.discharge_date) - date(a.reg_date)) END) as hari_rawat
											FROM regpatient a
												, hotel_room c, hotel_bed d
												,hotel_class f,
												list_dokter g INNER JOIN doctor_dept h ON g.empid = h.empid AND h.did = ".$rs->fields['did']."
											WHERE a.is_inpatient='t' 
												and a.is_discharged='t' 
												and TO_CHAR(a.discharge_date,'YYYY')='$ynow'
												AND d.hbid = a.current_bed_nr
												AND c.hrid = d.hrid 
												AND c.hcid=f.hcid 
												AND f.kcrlid = ".$hcid." 
												AND a.doctor_id = g.pid --and b.hnsid='".$hnsid."'
												
											) AS a";
							//echo "<pre>$sqdClass</pre>" . '<hr>';
							$vClass = $base->dbquery($sqdClass);
							//$vClass = intval($vClass);
							$totValClass += $vClass->fields['hari_rawat'];
							$tot_lama_rawat += $vClass->fields['lama_rawat'];
							if($vClass->fields['lama_rawat']!=''){
								$valClass .= '<td align="right">'.$vClass->fields['hari_rawat'].'&nbsp</td>';
							}else{
								$valClass .= '<td align="right">0&nbsp</td>';
							}
						}
					
					$tpl->assignDynamic('row',array(
						'valClass'	=>	$valClass,
						'VJML_HR_RWT'	 	=>  $totValClass,
						'VLMRWT'	  	=> $tot_lama_rawat,
					));
					
					$jml[3] +=  $rs->fields['pasien_awal'];
					$jml[4] +=  $rs->fields['pasien_masuk'];
					$jml[5] +=  $rs->fields['pasien_keluar_hidup'];
					$jml[6] +=  $pasien_kecil;
					$jml[7] +=  $pasien_besar;
					$jml[8] +=  $rs->fields['lama_rawat'];
					$jml[9] +=  $pasien_akhir;
					$jml[10] += $totValClass;
					# end : array kelas perawatan
					
					$tpl->parseConcatDynamic('row');
					$no++;
					$rs->MoveNext();
				};		
				#echo $totalValClass;
		} else {
			$tpl->assign(array(
				'row'		=> '',						
			));
		}
		
		for($i=3;$i<=10;$i++) {
			$tpl->assign("VJML$i", $jml[$i]);
		}
		
		$kode_rs = $base->dbgetone("SELECT data FROM configs WHERE confname = 'kode_rs'");
		$kode_prov = $base->dbgetone("SELECT data FROM configs WHERE confname = 'kode_prov'");
		$kota_rs = $base->dbgetone("SELECT data FROM configs WHERE confname = 'kota_rs'");
		$company =  $base->dbGetOne("select data from configs where confname='company_name'");
		
		$tpl->assign(array(
			'PERIODA'			=> $base->getLang('Awal Periode'),
			'YEAR'				=> dateparse::get_combo_option_year($y,date('Y')-3,date('Y')),
			'RAWAT_INAP'		=> $base->getLang('KEGIATAN PELAYANAN RAWAT INAP'),
			'JNS_PAYANAN'		=> $base->getLang('JENIS PELAYANAN'),
			'AWAL'				=> $base->getLang('PASIEN AWAL TAHUN'),
			'MASUK'				=> $base->getLang('PASIEN MASUK'),
			'KLR_HIDUP'			=> $base->getLang('PASIEN KELUAR HIDUP'),
			'MENINGGAL'			=> $base->getLang('PASIEN KELUAR MATI'),
			'JAM'				=> $base->getLang(' JAM'),
			'JML_LAMA_RAWAT'	=> $base->getLang('JUMLAH LAMA DIRAWAT'),
			'AKHIR'				=> $base->getLang('PASIEN AKHIR TAUN'),
			'JML_HARI_RAWAT'	=> $base->getLang('JUMLAH HARI PERAWATAN'),
			'RINCI_PER_KELAS'	=> $base->getLang('RINCIAN HARI PERAWATAN PER KELAS'),
			'Kelas_Khusus'		=> $base->getLang('Kelas Khusus'),
			'Tampil'			=> $base->getLang('Tampil'),
			
			'mod'				=> $mod,
			'cmd'				=> $cmd,
			'CTAHUN'			=> $ryear,
			'VKODERS'			=> $kode_rs,
			'KODE_PROF'			=> $kode_prov,
			'VKOTA'				=> $kota_rs,
			'VNAMA_RS'			=> $company,
			'VTAHUN'			=> $ynow,
			'SID'				=> MYSID,
		));
		
		$this->tpl = $tpl;
		
	} /*}}}*/
	
  }	
?>
